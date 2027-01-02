<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Libraries\WaGateway;
use App\Libraries\WaOutbox;
use App\Libraries\WhatsAppConversationState;
use App\Models\SystemModel;
use App\Models\UsersModel;

/**
 * Broadcast Controller — HRIS ERP
 * Data client dari tabel ci_rentals (rentals-list)
 * Token WA otomatis dari bot/bot_config.json
 */
class Broadcast extends BaseController
{
    private string $botConfigPath;

    public function __construct()
    {
        $this->botConfigPath = FCPATH . '../../bot/bot_config.json';
    }

    // ─────────────────────────────────────────────────────────────────
    // Helper: baca token & URL dari bot_config.json
    // ─────────────────────────────────────────────────────────────────
    private function getWaConfig(): array
    {
        $defaults = ['provider' => 'wablas', 'token' => '', 'url' => 'https://sby.wablas.com/api/send-message'];
        if (!file_exists($this->botConfigPath)) return $defaults;

        $cfg      = json_decode(file_get_contents($this->botConfigPath), true) ?? [];
        $provider = $cfg['wa_provider'] ?? 'wablas';

        if ($provider === 'fonnte') {
            return ['provider' => 'fonnte', 'token' => $cfg['fonnte_token'] ?? '', 'url' => 'https://api.fonnte.com/send'];
        }
        if ($provider === 'whatsapp_cloud') {
            return ['provider' => 'whatsapp_cloud', 'token' => $cfg['wa_cloud_token'] ?? '',
                    'url' => 'https://graph.facebook.com/v17.0/' . ($cfg['wa_phone_number_id'] ?? '') . '/messages'];
        }
        return ['provider' => 'wablas', 'token' => $cfg['wablas_token'] ?? '',
                'url' => $this->pintuJembatan(rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/') . '/api/send-message')];
    }

    /**
     * Satu pintu jalur kirim: alamat setelan yang masih menunjuk penyedia lama
     * dialihkan ke jembatan WA sendiri ({@see WaGateway}). Setelan yang sudah
     * dipindah manual dipakai apa adanya, jadi pilihan Owner tidak dilawan.
     *
     * Sebabnya nyata: 15 Okt 2026 seluruh kiriman tindak lanjut dijawab
     * `{"status":false,"message":"device disconnected, need to scan qr code again"}`
     * (4.517 baris `follow_up_sewa` gagal hari itu) sementara jembatan kita
     * (`/health` ok, sesi WAHA WORKING) sehat.
     */
    private function pintuJembatan(string $url): string
    {
        return WaGateway::gatewayBaseUrl($url) . '/api/send-message';
    }

    // ─────────────────────────────────────────────────────────────────
    // Ambil nama client dari ci_rentals (nama_perusahaan prioritas, fallback nama_pribadi)
    // ─────────────────────────────────────────────────────────────────
    private function getNamaClient(array $row): string
    {
        $nama = trim($row['nama_perusahaan'] ?? '');
        if (!$nama) $nama = trim($row['nama_pribadi'] ?? '');
        return $nama ?: 'Client';
    }

    // ─────────────────────────────────────────────────────────────────
    // Halaman menu broadcast
    // ─────────────────────────────────────────────────────────────────
    public function index()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) return redirect()->to(site_url('erp/login'));

        $UsersModel  = new UsersModel();
        $SystemModel = new SystemModel();
        $user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] != 'company') {
            $session->setFlashdata('unauthorized_module', 'Unauthorized');
            return redirect()->to(site_url('erp/desk'));
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $wa_config  = $this->getWaConfig();

        return view('erp/layout/layout_main', [
            'title'       => 'Broadcast WA | ' . $xin_system['application_name'],
            'breadcrumbs' => 'Broadcast WA',
            'path_url'    => 'broadcast',
            'wa_config'   => $wa_config,
            'subview'     => view('erp/broadcast/broadcast_list', ['wa_config' => $wa_config]),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────
    // API: list semua broadcast config
    // ─────────────────────────────────────────────────────────────────
    public function list()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

        $db   = \Config\Database::connect();
        $rows = $db->query("SELECT * FROM ci_broadcast_config WHERE company_id = ? ORDER BY id ASC", [$company_id])->getResultArray();
        return $this->response->setJSON($rows);
    }

    // ─────────────────────────────────────────────────────────────────
    // API: toggle aktif/nonaktif
    // ─────────────────────────────────────────────────────────────────
    public function toggle()
    {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

        $db  = \Config\Database::connect();
        $id  = (int) $this->request->getPost('id');
        $val = (int) $this->request->getPost('is_active');
        $db->query("UPDATE ci_broadcast_config SET is_active = ? WHERE id = ? AND company_id = ?", [$val, $id, $company_id]);
        return $this->response->setJSON(['success' => true]);
    }

    public function update()
    {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

        $db              = \Config\Database::connect();
        $id              = (int) $this->request->getPost('id');
        $template        = $this->request->getPost('template');
        $jam_kirim       = $this->request->getPost('jam_kirim');
        $penerima_type   = $this->request->getPost('penerima_type');
        $penerima_custom = $this->request->getPost('penerima_custom');
        $extra_raw       = $this->request->getPost('extra_config');

        $extra = null;
        if (!empty(trim($extra_raw ?? ''))) {
            $decoded = json_decode($extra_raw, true);
            $extra   = ($decoded !== null) ? $extra_raw : null;
        }

        $db->query(
            "UPDATE ci_broadcast_config SET template=?, jam_kirim=?, penerima_type=?, penerima_custom=?, extra_config=? WHERE id=? AND company_id=?",
            [$template, $jam_kirim, $penerima_type, $penerima_custom, $extra, $id, $company_id]
        );
        return $this->response->setJSON(['success' => true]);
    }

    // ─────────────────────────────────────────────────────────────────
    // API: log pengiriman
    // ─────────────────────────────────────────────────────────────────
    public function logs()
    {
        $db  = \Config\Database::connect();
        $key = $this->request->getGet('key');
        $sql = "SELECT * FROM ci_broadcast_log" . ($key ? " WHERE broadcast_key = ?" : "") . " ORDER BY sent_at DESC LIMIT 200";
        $rows = $key ? $db->query($sql, [$key])->getResultArray() : $db->query($sql)->getResultArray();

        return $this->response->setJSON(['data' => array_map(fn($r) => [
            $r['broadcast_key'],
            $r['nama'] ?? '-',
            $r['phone'],
            $r['status'] === 'success'
                ? '<span class="badge badge-success">✅ Sukses</span>'
                : '<span class="badge badge-danger">❌ Gagal</span>',
            date('d/m/Y H:i', strtotime($r['sent_at'])),
        ], $rows)]);
    }

    // ─────────────────────────────────────────────────────────────────
    // API: kirim manual sekarang
    // ─────────────────────────────────────────────────────────────────
    public function send_now()
    {
        $id  = (int) $this->request->getPost('id');
        $db  = \Config\Database::connect();
        $cfg = $db->query("SELECT * FROM ci_broadcast_config WHERE id = ?", [$id])->getRowArray();
        if (!$cfg) return $this->response->setJSON(['success' => false, 'message' => 'Config tidak ditemukan']);

        $wa   = $this->getWaConfig();
        $sent = $this->runBroadcast($cfg, $wa, $db);
        return $this->response->setJSON(['success' => true, 'sent' => $sent]);
    }

    // ─────────────────────────────────────────────────────────────────
    // Core: dispatch ke handler masing-masing
    // ─────────────────────────────────────────────────────────────────
    private function runBroadcast(array $cfg, array $wa, $db): int
    {
        $extra = !empty($cfg['extra_config']) ? json_decode($cfg['extra_config'], true) : [];
        return match ($cfg['broadcast_key']) {
            'ultah'         => $this->doUltah($cfg, $wa, $db),
            'jatuh_tempo'   => $this->doJatuhTempo($cfg, $wa, $db),
            'pengambilan'   => $this->doPengambilan($cfg, $wa, $db, $extra),
            'review'        => $this->doReview($cfg, $wa, $db),
            'denda'         => $this->doDenda($cfg, $wa, $db, $extra),
            'rekap_tagihan' => $this->doRekapTagihan($cfg, $wa, $db),
            'hutang'        => $this->doHutang($cfg, $wa, $db),
            'laptop_kembali'=> $this->doLaptopKembali($cfg, $wa, $db),
            default         => 0,
        };
    }

    // ─────────────────────────────────────────────────────────────────
    // Helper: kirim 1 pesan WA + log ke DB
    // ─────────────────────────────────────────────────────────────────
    private function kirimWA(array $wa, string $phone, string $pesan, string $key, string $nama, $db): bool
    {
        if (!$this->canSendAutomatedMessage($db, $phone, $key)) {
            return false;
        }

        // ── Anti duplikat: cek sudah terkirim sukses hari ini ke nomor ini ──
        $cek = $db->query(
            "SELECT id FROM ci_broadcast_log
             WHERE broadcast_key = ? AND phone = ? AND status = 'success'
               AND DATE(sent_at) = CURDATE()
             LIMIT 1",
            [$key, $phone]
        )->getRowArray();

        if ($cek) return true; // sudah terkirim hari ini, skip

        $hasil = $this->kirimLewatJembatan($wa, $phone, $pesan, $key, $nama);
        if ($hasil['dilewati'] !== '') {
            // Bukan percobaan baru (nomor ini sudah dicoba belum lama ini). Baris
            // gagal TIDAK ditulis supaya laporan tidak membengkak seperti 15 Okt
            // 2026 dan jalur kirim tidak dihajar berulang.
            log_message('notice', "BROADCAST_DILEWATI: phone={$phone} key={$key} — {$hasil['dilewati']}");
            return false;
        }

        $db->query(
            "INSERT INTO ci_broadcast_log (broadcast_key, phone, nama, status, response) VALUES (?,?,?,?,?)",
            [$key, $phone, $nama, $hasil['ok'] ? 'success' : 'failed',
             $hasil['ok'] ? (string) $hasil['body'] : (string) ($hasil['error'] !== '' ? $hasil['error'] : $hasil['body'])]
        );
        return (bool) $hasil['ok'];
    }

    /**
     * Kirim lewat jalur sehat + antrean; kembalian apa adanya dari {@see WaGateway::kirim()}.
     * Pesan yang gagal sudah otomatis masuk `ci_wa_outbox` dan TIDAK pernah ditandai
     * berhasil — pemanggil hanya boleh mencatat sukses bila `ok` bernilai true.
     */
    private function kirimLewatJembatan(array $wa, string $phone, string $pesan, string $key, string $nama): array
    {
        return WaGateway::kirim($phone, $pesan, [
            'url'     => (string) ($wa['url'] ?? ''),
            'token'   => (string) ($wa['token'] ?? ''),
            'asal'    => $key,
            'nama'    => $nama,
            'timeout' => 15,
        ]);
    }

    private function normalizePhone(string $raw): string
    {
        $no = preg_replace('/\D/', '', $raw);
        if (!$no) return '';
        return substr($no, 0, 2) === '62' ? $no : '62' . ltrim($no, '0');
    }

    private function canSendAutomatedMessage($db, string $phone, string $key): bool
    {
        try {
            if (WhatsAppConversationState::allowsBroadcast($db, $phone)) {
                return true;
            }

            log_message('info', "BROADCAST_SKIPPED: phone={$phone} key={$key} due to conversation state");
            return false;
        } catch (\Throwable $e) {
            log_message('error', "BROADCAST_BLOCKED: unable to verify conversation state for {$phone} ({$key}): " . $e->getMessage());
            return false;
        }
    }

    private function render(string $tpl, array $vars): string
    {
        foreach ($vars as $k => $v) $tpl = str_replace('{' . $k . '}', $v, $tpl);
        return $tpl;
    }

    // ═══════════════════════════════════════════════════════════════
    //  BROADCAST HANDLERS — semua query dari ci_rentals
    // ═══════════════════════════════════════════════════════════════

    /**
     * Ultah: ambil dari nik_pribadi digit 6-9 (sama logika NIK Indonesia)
     * tgl > 40 = perempuan
     */
    private function doUltah(array $cfg, array $wa, $db): int
    {
        $today = date('d-m');
        $rows  = $db->query(
            "SELECT rental_id, nama_pribadi, nama_perusahaan, nik_pribadi, whatsapp
             FROM ci_rentals
             WHERE nik_pribadi IS NOT NULL AND nik_pribadi != ''
             ORDER BY nama_pribadi ASC"
        )->getResultArray();

        $sent = []; $count = 0;
        foreach ($rows as $row) {
            $nik = $row['nik_pribadi'] ?? '';
            if (strlen($nik) < 8) continue;

            $tgl = (int)substr($nik, 6, 2);
            $bln = substr($nik, 8, 2);
            if ($tgl > 40) $tgl -= 40;
            if (str_pad($tgl, 2, '0', STR_PAD_LEFT) . '-' . $bln !== $today) continue;

            $phone = $this->normalizePhone($row['whatsapp'] ?? '');
            if (!$phone || in_array($phone, $sent)) continue;
            $sent[] = $phone;

            $nama  = $this->getNamaClient($row);
            $pesan = $this->render($cfg['template'], ['nama' => $nama]);
            if ($this->kirimWA($wa, $phone, $pesan, $cfg['broadcast_key'], $nama, $db)) $count++;
        }
        return $count;
    }

    /**
     * Jatuh Tempo: invoice_due_date = besok (H-1) (format Y-m-d)
     */
    private function doJatuhTempo(array $cfg, array $wa, $db): int
    {
        $targetDate = date('Y-m-d', strtotime('+1 day'));
        $rows  = $db->query(
            "SELECT rental_id, nama_pribadi, nama_perusahaan, whatsapp, invoice_due_date
             FROM ci_rentals
             WHERE LOWER(status_approve) = 'disetujui'
               AND status != 'cancelled'
               AND DATE(invoice_due_date) = ?"
        , [$targetDate])->getResultArray();

        $sent = []; $count = 0;
        foreach ($rows as $row) {
            $phone = $this->normalizePhone($row['whatsapp'] ?? '');
            if (!$phone || in_array($phone, $sent)) continue;
            $sent[] = $phone;

            $nama  = $this->getNamaClient($row);
            $pesan = $this->render($cfg['template'], [
                'nama'    => $nama,
                'tanggal' => date('d/m/Y', strtotime($targetDate)),
                'jam'     => date('H:i', strtotime($row['invoice_due_date'])),
            ]);
            if ($this->kirimWA($wa, $phone, $pesan, $cfg['broadcast_key'], $nama, $db)) $count++;
        }
        return $count;
    }

    /**
     * Pengambilan: ke kurir, daftar yang selesai hari ini & besok
     */
    private function doPengambilan(array $cfg, array $wa, $db, array $extra): int
    {
        $nomorKurir = $extra['nomor_kurir'] ?? '6289508202771';
        $baseUrl    = 'https://istanakomputer.com/new_apps/selesai.php?id=';
        $today      = date('Y-m-d');
        $tomorrow   = date('Y-m-d', strtotime('+1 day'));

        $rows = $db->query(
            "SELECT rental_id, nama_pribadi, nama_perusahaan, whatsapp, invoice_due_date
             FROM ci_rentals
             WHERE LOWER(status_approve) = 'disetujui'
               AND DATE(invoice_due_date) IN (?, ?)"
        , [$today, $tomorrow])->getResultArray();

        $hi = []; $bsk = [];
        foreach ($rows as $r) {
            $tgl = date('Y-m-d', strtotime($r['invoice_due_date']));
            if ($tgl === $today)    $hi[]  = $r;
            if ($tgl === $tomorrow) $bsk[] = $r;
        }

        if (empty($hi) && empty($bsk)) return 0;

        $list_hi = '';
        foreach ($hi as $r) {
            $nama     = $this->getNamaClient($r);
            $list_hi .= "- {$nama} ({$r['whatsapp']})\n";
            $list_hi .= " Klik link ini jika sudah di ambil {$baseUrl}{$r['rental_id']}\n";
        }
        $list_bsk = '';
        foreach ($bsk as $r) {
            $nama      = $this->getNamaClient($r);
            $list_bsk .= "- {$nama} ({$r['whatsapp']})\n";
            $list_bsk .= " Klik link ini jika sudah di ambil {$baseUrl}{$r['rental_id']}\n";
        }

        $pesan = $this->render($cfg['template'], [
            'tanggal_hari_ini' => date('d/m/Y'),
            'tanggal_besok'    => date('d/m/Y', strtotime('+1 day')),
            'list_hari_ini'    => $list_hi ?: "- Tidak ada\n",
            'list_besok'       => $list_bsk ?: "- Tidak ada\n",
        ]);

        return $this->kirimWA($wa, $nomorKurir, $pesan, $cfg['broadcast_key'], 'Kurir', $db) ? 1 : 0;
    }

    /**
     * Review: kirim ke client yang invoice_due_date = hari ini
     */
    private function doReview(array $cfg, array $wa, $db): int
    {
        $today = date('Y-m-d');
        $rows  = $db->query(
            "SELECT rental_id, nama_pribadi, nama_perusahaan, whatsapp
             FROM ci_rentals
             WHERE LOWER(status_approve) = 'disetujui'
               AND DATE(invoice_due_date) = ?"
        , [$today])->getResultArray();

        $sent = []; $count = 0;
        foreach ($rows as $row) {
            $phone = $this->normalizePhone($row['whatsapp'] ?? '');
            if (!$phone || in_array($phone, $sent)) continue;
            $sent[] = $phone;

            $nama  = $this->getNamaClient($row);
            $pesan = $this->render($cfg['template'], ['nama' => $nama]);
            if ($this->kirimWA($wa, $phone, $pesan, $cfg['broadcast_key'], $nama, $db)) $count++;
        }
        return $count;
    }

    /**
     * Denda: status_denda = 'yes', invoice_due_date sudah lewat
     */
    private function doDenda(array $cfg, array $wa, $db, array $extra): int
    {
        $dendaPerHari = (int)($extra['denda_per_hari'] ?? 50000);
        $today        = new \DateTime('today');

        $rows = $db->query(
            "SELECT rental_id, nama_pribadi, nama_perusahaan, whatsapp, invoice_due_date
             FROM ci_rentals
             WHERE LOWER(status_denda) = 'yes'
               AND DATE(invoice_due_date) < CURDATE()"
        )->getResultArray();

        $sent = []; $count = 0;
        foreach ($rows as $row) {
            $phone = $this->normalizePhone($row['whatsapp'] ?? '');
            if (!$phone || in_array($phone, $sent)) continue;
            $sent[] = $phone;

            $tgl_obj    = new \DateTime($row['invoice_due_date']);
            $hari_telat = $today->diff($tgl_obj)->days;
            $total_denda = $hari_telat * $dendaPerHari;
            $tgl_fmt     = date('d/m/Y', strtotime($row['invoice_due_date']));

            $nama  = $this->getNamaClient($row);
            $pesan = $this->render($cfg['template'], [
                'nama'            => $nama,
                'tanggal_selesai' => $tgl_fmt,
                'hari_telat'      => $hari_telat,
                'total_denda'     => number_format($total_denda, 0, ',', '.'),
                'link_perpanjang' => 'https://istanakomputer.com/new_apps/client/perpanjangsewa.php?no_hp=' . urlencode($row['whatsapp']),
            ]);
            if ($this->kirimWA($wa, $phone, $pesan, $cfg['broadcast_key'], $nama, $db)) $count++;
        }
        return $count;
    }

    /**
     * Rekap Tagihan: status_pembayaran = 'belum' & disetujui → ke manajemen
     */
    private function doRekapTagihan(array $cfg, array $wa, $db): int
    {
        $baseUrl = 'https://istanakomputer.com/new_apps/selesai_pembayaran.php?id=';
        $rows    = $db->query(
            "SELECT rental_id, nama_pribadi, nama_perusahaan, whatsapp
             FROM ci_rentals
             WHERE LOWER(status_pembayaran) = 'belum'
               AND LOWER(status_approve) = 'disetujui'
             ORDER BY nama_pribadi ASC"
        )->getResultArray();

        if (empty($rows)) return 0;

        $list = ''; $i = 1;
        foreach ($rows as $r) {
            $nama  = $this->getNamaClient($r);
            $list .= "$i. Client: *{$nama}* ({$r['whatsapp']})\n";
            $list .= "Link Konfirmasi: {$baseUrl}{$r['rental_id']}\n\n";
            $i++;
        }

        $pesan    = $this->render($cfg['template'], [
            'tanggal_sekarang' => date('d/m/Y H:i:s'),
            'total_client'     => count($rows),
            'list_tagihan'     => $list,
        ]);
        $penerima = array_filter(array_map('trim', explode(',', $cfg['penerima_custom'] ?? '')));

        $count = 0;
        foreach ($penerima as $nomor) {
            if ($this->kirimWA($wa, $nomor, $pesan, $cfg['broadcast_key'], 'Manajemen', $db)) $count++;
        }
        return $count;
    }

    /**
     * Hutang: dari tabel hutang (tetap sama, tidak berubah)
     */
    private function doHutang(array $cfg, array $wa, $db): int
    {
        $today_day = date('j');
        $rows      = $db->query(
            "SELECT id, nama, no_hp, total_hutang, sisa_hutang, tanggal_janji_bayar
             FROM hutang
             WHERE sisa_hutang > 0
               AND FIND_IN_SET('{$today_day}', tanggal_janji_bayar) > 0
             ORDER BY nama ASC"
        )->getResultArray();

        $sent = []; $count = 0;
        foreach ($rows as $row) {
            $phone = $this->normalizePhone($row['no_hp'] ?? '');
            if (!$phone || in_array($phone, $sent)) continue;
            $sent[] = $phone;

            $pesan = $this->render($cfg['template'], [
                'nama'        => $row['nama'],
                'total_hutang'=> number_format($row['total_hutang'], 0, ',', '.'),
                'sisa_hutang' => number_format($row['sisa_hutang'], 0, ',', '.'),
                'tgl_janji'   => $row['tanggal_janji_bayar'],
                'link_bukti'  => 'https://istanakomputer.com/new_apps/client/upload_bukti.php?no_hp=' . urlencode($row['no_hp']),
            ]);
            if ($this->kirimWA($wa, $phone, $pesan, $cfg['broadcast_key'], $row['nama'], $db)) $count++;
        }
        return $count;
    }

    /**
     * Pengembalian Laptop: Kirim terima kasih ke client yang laptopnya kembali/selesai hari ini
     */
    private function doLaptopKembali(array $cfg, array $wa, $db): int
    {
        $today = date('Y-m-d');
        $rows  = $db->query(
            "SELECT rental_id, invoice_number, barcode, laptop_id, nama_pribadi, nama_perusahaan, whatsapp, updated_at
             FROM ci_rentals
             WHERE status = 'completed'
               AND DATE(updated_at) = ?
             ORDER BY rental_id DESC",
            [$today]
        )->getResultArray();

        $sent = []; $count = 0;
        foreach ($rows as $row) {
            $phone = $this->normalizePhone($row['whatsapp'] ?? '');
            if (!$phone || in_array($phone, $sent)) continue;
            $sent[] = $phone;

            $nama = $this->getNamaClient($row);

            // Ambil nama laptop
            $laptopName = 'Laptop';
            if (!empty($row['laptop_id'])) {
                $lRow = $db->query("SELECT nama_laptop FROM mas_laptop WHERE id = ? LIMIT 1", [$row['laptop_id']])->getRowArray();
                if (!empty($lRow['nama_laptop'])) {
                    $laptopName = $lRow['nama_laptop'];
                }
            }

            $pesan = $this->render($cfg['template'], [
                'nama'            => $nama,
                'invoice_number'  => $row['invoice_number'] ?? '-',
                'barcode'         => $row['barcode'] ?? '-',
                'nama_laptop'     => $laptopName,
                'tanggal_kembali' => date('d/m/Y', strtotime($row['updated_at'] ?? 'now')),
                'jam_kembali'     => date('H:i', strtotime($row['updated_at'] ?? 'now')),
            ]);

            if ($this->kirimWA($wa, $phone, $pesan, $cfg['broadcast_key'], $nama, $db)) {
                $count++;
            }
        }
        return $count;
    }

    // ─────────────────────────────────────────────────────────────────
    // Cron Job: dijalankan otomatis via CLI atau URL (e.g. setiap jam)
    // ─────────────────────────────────────────────────────────────────
    public function cron()
    {
        // 1. SET TIMEZONE
        date_default_timezone_set('Asia/Jakarta');
        
        $db = \Config\Database::connect();
        $wa = $this->getWaConfig();
        $results = [];
        $current_hour = date('H');
        $force = $this->request->getGet('force') === '1';
        
        // Ambil semua config broadcast yang aktif
        $cfgs = $db->query("SELECT * FROM ci_broadcast_config WHERE is_active = 1")->getResultArray();
        
        if (!empty($cfgs)) {
            foreach ($cfgs as $cfg) {
                // Untuk broadcast event-driven seperti laptop_kembali, jangan jalankan di hourly cron kecuali force=1
                if ($cfg['broadcast_key'] === 'laptop_kembali' && !$force) {
                    continue;
                }

                $scheduled_hour = date('H', strtotime($cfg['jam_kirim']));
                
                // Jalankan jika jam kirim cocok dengan jam sekarang atau jika di-force
                if ($force || $scheduled_hour === $current_hour) {
                    $sent = $this->runBroadcast($cfg, $wa, $db);
                    $results[$cfg['broadcast_key']] = [
                        'name' => $cfg['broadcast_name'],
                        'sent' => $sent
                    ];
                }
            }
        }
        
        // Jalankan automatic follow-up sewa
        try {
            $followup_count = $this->doFollowUpSewa($wa, $db);
            $results['follow_up_sewa'] = [
                'name' => 'Follow Up Sewa (Keberatan Harga/Jaminan)',
                'sent' => $followup_count
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Cron Follow Up Sewa Error: ' . $e->getMessage());
            $results['follow_up_sewa'] = [
                'name' => 'Follow Up Sewa (Keberatan Harga/Jaminan)',
                'error' => $e->getMessage()
            ];
        }
        
        return $this->response->setJSON([
            'success' => true,
            'time'    => date('Y-m-d H:i:s'),
            'run'     => $results
        ]);
    }

    // ─────────────────────────────────────────────────────────────────
    // Follow Up Sewa: Hubungi pengguna jika tidak balas setelah 2 jam
    // ─────────────────────────────────────────────────────────────────
    private function doFollowUpSewa(array $wa, $db): int
    {
        // Pastikan kolom created_at di bot_wa_history ada jika belum dibuat
        if (!$db->fieldExists('created_at', 'bot_wa_history')) {
            try {
                $db->query("ALTER TABLE bot_wa_history ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            } catch (\Throwable $e) {}
        }

        // Query nomor yang memenuhi syarat follow-up
        $sql = "
            SELECT h1.phone, h1.content
            FROM bot_wa_history h1
            JOIN (
                SELECT phone, MAX(id) as max_id
                FROM bot_wa_history
                GROUP BY phone
            ) h2 ON h1.id = h2.max_id
            WHERE h1.role = 'assistant'
              AND h1.created_at <= DATE_SUB(NOW(), INTERVAL 2 HOUR)
              AND h1.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
              AND h1.content NOT LIKE '%keberatan dengan harga atau jaminan%'
              AND h1.content NOT LIKE '%tanyain dulu%'
              AND h1.content NOT LIKE '%tanya bos%'
              AND h1.content NOT LIKE '%admin kami%'
              AND h1.content NOT LIKE '%hubungi kakak%'
              AND h1.content NOT LIKE '%konfirmasi jadwal%'
              AND h1.content NOT LIKE '%salah kirim%'
              AND h1.content NOT LIKE '%berubah pikiran%'
              AND h1.content NOT LIKE '%kabarin aja%'
              AND h1.content NOT LIKE '%chat sini aja%'
              AND h1.content NOT LIKE '%butuh dibantu lagi%'
              AND h1.content NOT LIKE '%makasih udah nanya%'
              AND h1.content NOT LIKE '%di luar jangkauan%'
              AND h1.content NOT LIKE '%luar jangkauan%'
              AND h1.content NOT LIKE '%belum sampai sana%'
              AND h1.content NOT LIKE '%tinggal chat kami%'
              AND h1.content NOT LIKE '%belum bisa kami layani%'
              AND h1.content NOT LIKE '%tidak bisa kami layani%'
              AND h1.content NOT LIKE '%belum bisa antar%'
              AND h1.content NOT LIKE '%tidak bisa antar%'
              AND h1.content NOT LIKE '%cuma sampai%'
              AND h1.content NOT LIKE '%hanya sampai%'
              AND h1.content NOT LIKE '%di luar area%'
              AND h1.content NOT LIKE '%di luar radius%'
              AND h1.content NOT LIKE '%belum bisa kami jangkau%'
              AND h1.content NOT LIKE '%lokasinya jauh%'
              AND h1.content NOT LIKE '%belum bisa kami proses%'
              AND NOT EXISTS (
                  -- Jika bot sudah menyatakan di luar jangkauan / tidak bisa melayani
                  -- dalam percakapan ini, jangan follow up lagi.
                  SELECT 1 FROM bot_wa_history h4
                  WHERE h4.phone = h1.phone
                    AND h4.role = 'assistant'
                    -- Jendela waktu, bukan h4.id >= h1.id - 40: follow-up harian
                    -- menambah baris assistant sehingga pesan di luar jangkauan
                    -- tergeser keluar jendela 40 id lalu nomor tetap dikejar tiap hari.
                    AND h4.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    AND (h4.content LIKE '%di luar jangkauan%'
                      OR h4.content LIKE '%luar jangkauan%'
                      OR h4.content LIKE '%belum bisa kami layani%'
                      OR h4.content LIKE '%tidak bisa kami layani%'
                      OR h4.content LIKE '%belum bisa antar%'
                      OR h4.content LIKE '%tidak bisa antar%'
                      OR h4.content LIKE '%cuma sampai%'
                      OR h4.content LIKE '%hanya sampai%'
                      OR h4.content LIKE '%belum sampai sana%'
                      OR h4.content LIKE '%di luar area%'
                      OR h4.content LIKE '%di luar radius%'
                      OR h4.content LIKE '%lokasinya jauh%'
                      OR h4.content LIKE '%tinggal chat kami%')
              )
              AND NOT EXISTS (
                  -- Pelanggan yang sudah menyatakan TIDAK JADI sewa tidak boleh
                  -- ditindaklanjuti lagi. Tanpa pagar ini, pelanggan yang sudah
                  -- menyatakan tidak jadi tetap menerima pesan tindak lanjut
                  -- (kejadian nyata: 10 Okt pelanggan menyatakan batal, lalu
                  -- 11 Okt tetap dikejar dengan pesan tanya keberatan).
                  SELECT 1 FROM bot_wa_history h5
                  WHERE h5.phone = h1.phone
                    AND h5.role = 'user'
                    AND h5.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    AND (h5.content LIKE '%tdk jadi%'
                      OR h5.content LIKE '%tidak jadi%'
                      OR h5.content LIKE '%gak jadi%'
                      OR h5.content LIKE '%ga jadi%'
                      OR h5.content LIKE '%nggak jadi%'
                      OR h5.content LIKE '%gajadi%'
                      OR h5.content LIKE '%ngga deh%'
                      OR h5.content LIKE '%nga deh%'
                      OR h5.content LIKE '%ga deh%'
                      OR h5.content LIKE '%gak deh%'
                      OR h5.content LIKE '%enggak deh%'
                      OR h5.content LIKE '%tidak deh%'
                      OR h5.content LIKE '%nggak dulu%'
                      OR h5.content LIKE '%ngga dulu%'
                      OR h5.content LIKE '%ga dulu%'
                      OR h5.content LIKE '%gak dulu%'
                      OR h5.content LIKE '%enggak dulu%'
                      OR h5.content LIKE '%tidak dulu%'
                      OR h5.content LIKE '%belum dulu%'
                      OR h5.content LIKE '%skip dulu%'
                      OR h5.content LIKE '%tidak perlu%'
                      OR h5.content LIKE '%batal%'
                      OR h5.content LIKE '%cancel%'
                      OR h5.content LIKE '%makasih info%'
                      OR h5.content LIKE '%terima kasih info%'
                      OR h5.content LIKE '%sudah sewa%'
                      OR h5.content LIKE '%sudah dapat%'
                      OR h5.content LIKE '%sudah punya%'
                      OR h5.content LIKE '%lain kali%'
                      OR h5.content LIKE '%nanti saja%'
                      OR h5.content LIKE '%jangan dihubungi%'
                      OR h5.content LIKE '%jangan chat%'
                      OR h5.content LIKE '%yaudah makasih%'
                      OR h5.content LIKE '%ya sudah makasih%'
                      OR h5.content LIKE '%tempatnya yang jauh%'
                      OR h5.content LIKE '%karena jauh%'
                      OR h5.content LIKE '%lokasinya jauh%'
                      OR h5.content LIKE '%terlalu jauh%')
              )
              AND h1.phone NOT IN (
                  SELECT phone FROM bot_paused_phones WHERE status = 'paused'
              )
              AND (
                  -- Batas keras 3 follow-up per nomor (aturan H+1/H+3/H+7, 11 Des 2026).
                  -- Tanpa batas, follow-up sendiri menjadi pesan assistant terakhir
                  -- sehingga jendela 24 jam terbuka lagi dan nomor dikejar tiap hari.
                  SELECT COUNT(*) FROM ci_broadcast_log cl
                  WHERE cl.broadcast_key = 'follow_up_sewa'
                    AND cl.phone = h1.phone
                    AND cl.status = 'success'
                    AND cl.sent_at > (
                        SELECT COALESCE(MAX(h6.created_at), '2000-01-01 00:00:00')
                        FROM bot_wa_history h6
                        WHERE h6.phone = h1.phone AND h6.role = 'user'
                    )
              ) < 3
              AND EXISTS (
                  -- Cukup ADA pesan dari pelanggan (bukan pesan kosong).
                  -- Syarat kata kunci ('sewa'/'laptop'/'harga'…) DIHAPUS 25 Nov 2026:
                  -- lead yang hanya menyapa (Halo, selamat malam, pribadi ka,
                  -- cari yg budget pelajar) tetap prospek nyata tetapi dibuang filter
                  -- ini. Bukti 24 Nov: 13 dari 21 kandidat dibuang, termasuk lead
                  -- serius 6285213201223 (i5 gen 12 MX330) dan 6285972526407
                  -- (perlu besok pagi). Pagar tidak jadi / paused di atas tetap
                  -- berlaku, jadi yang sudah menolak tidak ikut dikejar.
                  SELECT 1 FROM bot_wa_history h3
                  WHERE h3.phone = h1.phone
                    AND h3.role = 'user'
                    AND TRIM(COALESCE(h3.content, '')) <> ''
              )
        ";
        $rows = $db->query($sql)->getResultArray();

        $key = 'follow_up_sewa';
        $count = 0;
        $dihentikan = false;
        foreach ($rows as $r) {
            $phone = $this->normalizePhone($r['phone']);
            if (!$phone) continue;
            // Hanya nomor HP Indonesia yang sah (628…, 10-14 digit). Riwayat bot
            // kadang menyimpan ID internal WhatsApp (mis. 62122763805241520) yang
            // bukan nomor: dulu ini ditembak ke jembatan dan dijawab HTTP 500
            // berulang, lalu menggantung 'pending' selamanya di ci_wa_outbox.
            if (!preg_match('/^628\d{7,11}$/', $phone)) {
                log_message('info', 'FOLLOWUP_SKIP_NOMOR_TIDAK_SAH: ' . substr((string) $r['phone'], 0, 20));
                continue;
            }

            // Variasi kalimat follow-up (Owner 11 Des 2026): satu kalimat template yang
            // sama untuk semua orang membuat bot gampang ditebak. Isi pesan tetap sopan
            // dan tidak menekan; hanya bentuk kalimatnya yang berbeda per nomor.
            $variasiFollowUp = [
                "Halo kak, rencana sewa laptopnya bagaimana ya? Apakah ada keberatan dengan harga atau jaminannya? Barangkali ada yang bisa kami bantu sesuaikan 😊",
                "Pagi/siang kak, mau lanjut sewa laptopnya? Kalau soal harga atau jaminan masih bikin ragu, boleh cerita ke kami ya kak.",
                "Kak, unit laptopnya masih tersedia. Kalau jadi sewa, boleh kabari kami ya — kalau ada yang perlu disesuaikan soal harga atau jaminan, tinggal bilang.",
            ];
            $pesan = $variasiFollowUp[crc32($phone) % count($variasiFollowUp)];

            // PEMUTUS RUN: jalur kirim sudah gagal beruntun, jadi sisa kandidat
            // TIDAK ditembak lagi. Cukup dimasukkan antrean `ci_wa_outbox` SEKALI
            // (supaya tetap terlihat di laporan), lalu SATU baris log — peringatan
            // berjenjangnya sudah dinaikkan sekali oleh {@see WaGateway::catatGagal()}
            // (`ci_wa_alert_log`, satu per jam). Jadi tidak ada ribuan baris gagal
            // seperti 15 Okt 2026, dan tidak ada peringatan berganda.
            if (WaGateway::pemutusArus()) {
                WaOutbox::simpan($key, $phone, 'Pelanggan', $pesan, 0, 'pemutus run: jalur kirim gagal beruntun');
                if (!$dihentikan) {
                    $dihentikan = true;
                    log_message('critical', 'FOLLOWUP_PEMUTUS_RUN: jalur kirim gagal ' . WaGateway::gagalBeruntun()
                        . ' kali beruntun — sisa ' . count($rows) . ' kandidat dimasukkan antrean, tidak dikirim ulang otomatis.');
                }
                continue;
            }

            // Kirim WA
            $success = $this->kirimWA_followup($wa, $phone, $pesan, $db);
            if ($success) {
                $count++;
            }
        }
        return $count;
    }

    private function kirimWA_followup(array $wa, string $phone, string $pesan, $db): bool
    {
        $key = 'follow_up_sewa';

        if (!$this->canSendAutomatedMessage($db, $phone, $key)) {
            return false;
        }
        
        // Cek apakah sudah terkirim hari ini (mencegah double kirim jika cron dijalankan berulang)
        $cek = $db->query(
            "SELECT id FROM ci_broadcast_log
             WHERE broadcast_key = ? AND phone = ? AND status = 'success'
               AND DATE(sent_at) = CURDATE()
             LIMIT 1",
            [$key, $phone]
        )->getRowArray();

        if ($cek) return true;

        // Jalur kirim sehat + ANTREAN + batas tolak-ulang (WaGateway/WaOutbox).
        //
        // Sebab nyata: jalur lama (`sby.wablas.com`, perangkat terputus) menjawab
        // `{"status":false,"message":"device disconnected, need to scan qr code again"}`
        // dan cron yang jalan tiap menit mengulang nomor yang sama tanpa jeda
        // maupun batas — 15 Okt 2026 tercatat 4.545 baris `follow_up_sewa` gagal
        // padahal penerimanya hanya 13 orang. Jalur ini sekarang memakai jembatan
        // WA sendiri, dan kegagalannya mengendap di `ci_wa_outbox`.
        $hasil = WaGateway::kirim($phone, $pesan, [
            'url'     => (string) ($wa['url'] ?? ''),
            'token'   => (string) ($wa['token'] ?? ''),
            'asal'    => $key,
            'nama'    => 'Pelanggan',
            'timeout' => 15,
        ]);

        if ($hasil['dilewati'] !== '') {
            // Sudah dicoba belum lama ini atau jalur sedang diputus: ini BUKAN
            // percobaan baru. Baris gagal tidak ditulis lagi dan jalur kirim tidak
            // dihajar ulang — pagar inilah yang menahan laporan gagal membengkak.
            log_message('notice', "FOLLOWUP_DILEWATI: phone={$phone} key={$key} — {$hasil['dilewati']}");
            return false;
        }

        $db->query(
            "INSERT INTO ci_broadcast_log (broadcast_key, phone, nama, status, response) VALUES (?,?,?,?,?)",
            [$key, $phone, 'Pelanggan', $hasil['ok'] ? 'success' : 'failed',
             $hasil['ok'] ? (string) $hasil['body'] : (string) ($hasil['error'] !== '' ? $hasil['error'] : $hasil['body'])]
        );

        if ($hasil['ok']) {
            // Catat ke riwayat chat bot agar bot tahu follow-up ini dikirim
            $db->query(
                "INSERT INTO bot_wa_history (phone, role, content) VALUES (?, 'assistant', ?)",
                [$phone, $pesan]
            );
            return true;
        }
        return false;
    }

    public function debug_response()
    {
        $db = \Config\Database::connect();
        
        $configs = $db->query("SELECT id, broadcast_key, broadcast_name, is_active, jam_kirim FROM ci_broadcast_config")->getResultArray();
        
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        
        $rentals_today = $db->query("SELECT rental_id, nama_pribadi, nama_perusahaan, whatsapp, status_approve, invoice_due_date, status FROM ci_rentals WHERE DATE(invoice_due_date) = ?", [$today])->getResultArray();
        $rentals_tomorrow = $db->query("SELECT rental_id, nama_pribadi, nama_perusahaan, whatsapp, status_approve, invoice_due_date, status FROM ci_rentals WHERE DATE(invoice_due_date) = ?", [$tomorrow])->getResultArray();
        
        $logs = $db->query("SELECT id, broadcast_key, phone, nama, status, sent_at, response FROM ci_broadcast_log ORDER BY id DESC LIMIT 10")->getResultArray();
        
        return $this->response->setJSON([
            'server_time' => date('Y-m-d H:i:s'),
            'configs' => $configs,
            'rentals_today' => $rentals_today,
            'rentals_tomorrow' => $rentals_tomorrow,
            'logs' => $logs
        ]);
    }
}
