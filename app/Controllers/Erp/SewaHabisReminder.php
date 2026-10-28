<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Libraries\SewaHabisH1Reminder;
use App\Models\SystemModel;
use App\Models\UsersModel;
use PDO;
use Throwable;

/**
 * SewaHabisReminder — pemantik + mode UJI pengingat "masa sewa berakhir H-1".
 *
 * Modul BARU (tidak menimpa modul broadcast/jatuh tempo yang sudah jalan).
 * Logika pengambilan data + penyusunan pesan ada di
 * App\Libraries\SewaHabisH1Reminder supaya bisa diuji tanpa database.
 *
 * Pintu masuk:
 *   GET /erp/rentalcron/remind_sewa_h1?cron=1     <- pemicu berjadwal (pola Debt.php)
 *   GET /erp/rentalcron/remind_sewa_h1?mode=dry&tanggal=2026-10-17&tampil=text
 *   GET /erp/reminder-sewa-h1                     <- halaman admin (mode uji + flag)
 *
 * Pengiriman nyata HANYA jalan kalau TIGA syarat terpenuhi sekaligus:
 *   mode=live/auto  +  flag enabled=1  +  flag dry_run=0  +  is_active=1,
 *   di dalam jam kirim wajar, dan nomornya belum tercatat di ci_broadcast_log.
 */
class SewaHabisReminder extends BaseController
{
    /** Lokasi bot_config.json (token WA di server, tidak pernah dicetak) */
    private const BOT_CONFIG = [
        FCPATH . '../../bot/bot_config.json',
        FCPATH . '../bot/bot_config.json',
        FCPATH . 'bot/bot_config.json',
    ];

    // ─────────────────────────────────────────────────────────────
    // Pintu masuk cron / uji manual
    // ─────────────────────────────────────────────────────────────
    public function run()
    {
        $session = \Config\Services::session();
        $isCron  = $this->request->getGet('cron') === '1';

        if (!$isCron && !$session->has('sup_username')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $mode      = strtolower((string) ($this->request->getGet('mode') ?? $this->request->getPost('mode') ?? ''));
        $mode      = $mode !== '' ? $mode : ($isCron ? 'auto' : 'dry');
        $tanggal   = $this->request->getGet('tanggal') ?? $this->request->getPost('tanggal');
        $pratinjau = (int) ($this->request->getGet('pratinjau') ?? $this->request->getPost('pratinjau') ?? 0);
        $paksaJam  = $this->request->getGet('paksa_jam') === '1';
        $tampil    = strtolower((string) ($this->request->getGet('tampil') ?? ($isCron ? 'text' : 'json')));

        $pdo = $this->pdo();
        if (!$pdo) {
            return $this->balas($isCron, $tampil, ['success' => false, 'message' => 'Koneksi database tidak tersedia.']);
        }

        $rem     = new SewaHabisH1Reminder($pdo);
        $setelan = $rem->muatSetelan();                    // hanya membaca, tidak menulis
        $template = $rem->templateAktif($setelan);

        // Mode uji: paksa aman (tidak mungkin memanggil WAHA).
        if ($mode === 'dry') $rem->setConfig(['enabled' => false, 'dry_run' => true]);
        $cobaKirim = in_array($mode, ['auto', 'live'], true);

        // ── Pratinjau satu sewa (QA/Owner melihat isi pesan) ──
        if ($pratinjau > 0) {
            $hasil = $rem->pratinjau($pratinjau, $template);
            if (empty($hasil['ada'])) {
                return $this->balas($isCron, $tampil, ['success' => false, 'message' => "Sewa rental_id={$pratinjau} tidak ditemukan."]);
            }
            return $this->balas($isCron, $tampil, ['success' => true, 'mode' => 'pratinjau'] + $hasil);
        }

        $tanggalTarget = $rem->tanggalTarget($tanggal);
        $rencana = $rem->rencana($tanggalTarget, $template, $cobaKirim ? 'live' : 'dry');

        $kirim = null;
        if ($cobaKirim && !empty($rencana['siap'])) {
            $wa = $this->waConfig();
            $kirim = $rem->kirim(
                $rencana['siap'],
                $this->pengirimWA($wa),
                $setelan,
                null,
                $paksaJam,
                static function (int $detik) { sleep($detik); }
            );

            // Kirim Push Notification ke aplikasi Android (My-ISN) untuk setiap sewa yang siap / diproses
            $pushResults = [];
            foreach ($rencana['siap'] as $penerima) {
                $pushResults[$penerima['rental_id']] = $this->kirimPushAndroid($penerima, $rencana['target_indo']);
            }
            $kirim['push_android'] = $pushResults;
        } elseif ($cobaKirim) {
            $kirim = ['terkirim' => 0, 'gagal' => 0, 'dilewati' => 0, 'rinci' => [],
                      'ditahan' => $rem->alasanTidakKirim($setelan, null, $paksaJam)];
        }

        $ringkas = [
            'success'          => true,
            'mode'             => $cobaKirim ? 'kirim' : 'uji',
            'target_date'      => $rencana['target_date'],
            'target_indo'      => $rencana['target_indo'],
            'jam_sekarang'     => date('H:i'),
            'dalam_jam_kirim'  => $rem->dalamJamKirim(),
            'setelan'          => [
                'ada'       => $setelan['ada'],
                'is_active' => $setelan['is_active'],
                'enabled'   => !empty($setelan['cfg']['enabled']) ? 1 : 0,
                'dry_run'   => !empty($setelan['cfg']['dry_run']) ? 1 : 0,
                'jam_kirim' => $setelan['jam_mulai'] ?? '',
            ],
            'jumlah_siap'      => $rencana['jumlah_siap'],
            'jumlah_dilewati'  => $rencana['jumlah_dilewati'],
            'jumlah_terkirim'  => $rencana['jumlah_terkirim'],
            'ditahan'          => $kirim['ditahan'] ?? ($cobaKirim ? '' : 'mode uji: tidak ada pengiriman'),
            'penerima'         => $rencana['siap'],
            'dilewati'         => $rencana['dilewati'],
            'sudah_terkirim'   => $rencana['sudah_terkirim'],
            'pengiriman'       => $kirim,
        ];

        if ($isCron) {
            log_message('info', '[sewa_habis_h1] cron dijalankan: siap=' . $rencana['jumlah_siap']
                . ' dilewati=' . $rencana['jumlah_dilewati'] . ' ditahan=' . $ringkas['ditahan']);
        }

        return $this->balas($isCron, $tampil, $ringkas);
    }

    // ─────────────────────────────────────────────────────────────
    // Halaman admin: flag + mode uji
    // ─────────────────────────────────────────────────────────────
    public function index()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) return redirect()->to(site_url('erp/login'));

        [$user_info, $companyId] = $this->adminInfo();

        $pdo = $this->pdo();
        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();
        $wa_config   = $this->waConfig();

        $setelan = ['ada' => false, 'is_active' => 0, 'template' => '', 'cfg' => []];
        $rencana = ['target_date' => '', 'target_indo' => '', 'siap' => [], 'dilewati' => [], 'sudah_terkirim' => [],
                    'jumlah_siap' => 0, 'jumlah_dilewati' => 0, 'jumlah_terkirim' => 0];
        $log     = [];

        if ($pdo) {
            $rem = new SewaHabisH1Reminder($pdo);
            $rem->pastikanSetelan($companyId ?: 1);       // dibuat MATI (is_active=0, dry_run=1)
            $setelan  = $rem->muatSetelan();
            $template = $rem->templateAktif($setelan);
            $tanggal  = $this->request->getGet('tanggal') ?: $rem->tanggalTarget();
            $rencana  = $rem->rencana($tanggal, $template, 'dry');
            $log      = $rem->logTerakhir(15);
        }

        return view('erp/layout/layout_main', [
            'title'       => 'Pengingat Sewa Berakhir H-1 | ' . ($xin_system['application_name'] ?? 'HRIS'),
            'breadcrumbs' => 'Pengingat Sewa H-1',
            'path_url'    => 'reminder-sewa-h1',
            'wa_config'   => $wa_config,
            'setelan'     => $setelan,
            'rencana'     => $rencana,
            'log'         => $log,
            'csrf_hash'   => csrf_hash(),
            'subview'     => view('erp/rental_reminder/sewa_habis_h1', [
                'setelan'   => $setelan,
                'rencana'   => $rencana,
                'log'       => $log,
                'wa_config' => $wa_config,
                'csrf_hash' => csrf_hash(),
                'user_info' => $user_info,
            ]),
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // Simpan flag (dinyalakan/dimatikan) — hanya admin yang login
    // ─────────────────────────────────────────────────────────────
    public function setelan()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $pdo = $this->pdo();
        if (!$pdo) return $this->response->setJSON(['success' => false, 'message' => 'Koneksi database tidak tersedia.']);

        $rem   = new SewaHabisH1Reminder($pdo);
        $patch = [];
        foreach (['enabled', 'dry_run', 'wajib_disetujui', 'pakai_tanggal_kirim', 'lewati_pelanggan_masalah', 'simpan_opsi_balasan', 'tulis_riwayat_bot', 'coba_ulang_gagal'] as $flag) {
            if ($this->request->getPost($flag) !== null) $patch[$flag] = (bool) (int) $this->request->getPost($flag);
        }
        foreach (['jam_mulai', 'jam_selesai'] as $jam) {
            $nilai = (string) $this->request->getPost($jam);
            if (preg_match('/^\d{2}:\d{2}$/', $nilai)) $patch[$jam] = $nilai;
        }
        foreach (['maks_kirim_per_run' => 1, 'jeda_detik' => 0, 'jeda_jitter_detik' => 0] as $kunci => $min) {
            if ($this->request->getPost($kunci) !== null) {
                $patch[$kunci] = max($min, (int) $this->request->getPost($kunci));
            }
        }
        $rem->setConfig($patch);

        $template = $this->request->getPost('template');
        $ok = $rem->simpanSetelan($patch, $template !== null ? (string) $template : null);

        // is_active pada baris setelan ikut saklar induk: nyala hanya kalau enabled=1
        if (!empty($patch)) {
            $aktif = !empty($rem->config()['enabled']) ? 1 : 0;
            try {
                $st = $pdo->prepare("UPDATE ci_broadcast_config SET is_active = ? WHERE broadcast_key = ?");
                $st->execute([$aktif, SewaHabisH1Reminder::KEY]);
            } catch (Throwable $e) {
                log_message('error', '[sewa_habis_h1] gagal set is_active: ' . $e->getMessage());
            }
        }

        return $this->response->setJSON([
            'success' => (bool) $ok,
            'enabled' => !empty($rem->config()['enabled']) ? 1 : 0,
            'dry_run' => !empty($rem->config()['dry_run']) ? 1 : 0,
            'message' => $ok ? 'Setelan disimpan.' : 'Gagal menyimpan setelan.',
        ]);
    }

    // ═════════════════════════════════════════════════════════════
    //  Bagian dalam
    // ═════════════════════════════════════════════════════════════

    /** Keluarkan hasil: teks (cron) atau JSON. */
    private function balas(bool $isCron, string $tampil, array $ringkas)
    {
        if ($tampil === 'text' || $isCron) {
            $baris = [];
            $baris[] = ($isCron ? '[CRON] ' : '') . 'Pengingat Sewa H-1 — ' . date('Y-m-d H:i:s');
            if (isset($ringkas['target_date'])) $baris[] = 'Target tanggal selesai: ' . $ringkas['target_date'] . ' (' . ($ringkas['target_indo'] ?? '') . ')';
            if (isset($ringkas['message'])) $baris[] = 'Catatan: ' . $ringkas['message'];
            if (isset($ringkas['jumlah_siap'])) {
                $baris[] = 'Mode: ' . ($ringkas['mode'] ?? '-') . ' | dalam jam kirim: ' . (!empty($ringkas['dalam_jam_kirim']) ? 'ya' : 'tidak');
                $baris[] = 'Penerima siap: ' . $ringkas['jumlah_siap'] . ' | dilewati: ' . $ringkas['jumlah_dilewati'] . ' | sudah terkirim: ' . $ringkas['jumlah_terkirim'];
                $baris[] = 'Ditahan: ' . ($ringkas['ditahan'] !== '' ? $ringkas['ditahan'] : 'tidak ada');
                foreach ($ringkas['penerima'] as $p) {
                    $baris[] = '- ' . $p['nama'] . ' (' . $p['jenis_sewa'] . ', ' . $p['jumlah_unit'] . ', rental_id=' . $p['rental_id'] . ') selesai ' . $p['tanggal_selesai'];
                }
                foreach ($ringkas['dilewati'] as $p) {
                    $baris[] = '  LEWAT ' . $p['nama'] . ': ' . $p['alasan'];
                }
            }
            return $this->response->setHeader('Content-Type', 'text/plain; charset=utf-8')
                                  ->setBody(implode("\n", $baris) . "\n");
        }

        if (isset($ringkas['pesan']) && isset($ringkas['sapaan'])) {  // pratinjau satu sewa
            return $this->response->setJSON($ringkas);
        }
        return $this->response->setJSON($ringkas);
    }

    /** PDO dari konfigurasi database CodeIgniter (kredensial tidak pernah dicetak). */
    private function pdo(): ?PDO
    {
        try {
            $cfg = config('Database')->default;
            return new PDO(
                'mysql:host=' . $cfg['hostname'] . ';port=' . ($cfg['port'] ?? 3306)
                . ';dbname=' . $cfg['database'] . ';charset=utf8mb4',
                $cfg['username'],
                $cfg['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        } catch (Throwable $e) {
            log_message('error', '[sewa_habis_h1] koneksi database gagal: ' . $e->getMessage());
            return null;
        }
    }

    /** Token + URL penyedia WA dari bot_config.json (isi tidak pernah dicetak). */
    private function waConfig(): array
    {
        $defaults = ['provider' => 'wablas', 'token' => '', 'url' => 'https://sby.wablas.com/api/send-message'];
        foreach (self::BOT_CONFIG as $path) {
            if (!is_readable($path)) continue;
            $cfg = json_decode((string) file_get_contents($path), true) ?? [];
            $provider = $cfg['wa_provider'] ?? 'wablas';
            if ($provider === 'fonnte') {
                return ['provider' => 'fonnte', 'token' => $cfg['fonnte_token'] ?? '', 'url' => 'https://api.fonnte.com/send'];
            }
            if ($provider === 'whatsapp_cloud') {
                return ['provider' => 'whatsapp_cloud', 'token' => $cfg['wa_cloud_token'] ?? '',
                        'url' => 'https://graph.facebook.com/v17.0/' . ($cfg['wa_phone_number_id'] ?? '') . '/messages'];
            }
            return ['provider' => 'wablas', 'token' => $cfg['wablas_token'] ?? '',
                    'url' => rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/') . '/api/send-message'];
        }
        return $defaults;
    }

    /**
     * Callback pengirim: satu-satunya tempat yang menyentuh penyedia WA.
     * Mengembalikan '' kalau gagal (tanpa token, tanpa nomor, respons error).
     */
    private function pengirimWA(array $wa): callable
    {
        return static function (array $penerima) use ($wa): string {
            $token = (string) ($wa['token'] ?? '');
            $phone = (string) ($penerima['phone'] ?? '');
            if ($token === '' || $phone === '') return '';

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL            => $wa['url'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query(['phone' => $phone, 'message' => $penerima['pesan'] ?? '']),
                CURLOPT_HTTPHEADER     => ['Authorization: ' . $token],
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
            ]);
            $respons = (string) curl_exec($curl);
            $err     = curl_error($curl);
            curl_close($curl);
            if ($err !== '') return '';

            $json = json_decode($respons, true);
            if (is_array($json)) {
                if (($json['status'] ?? null) === false || isset($json['error'])) return '';
            }
            return $respons !== '' ? $respons : '';
        };
    }

    /** info user login + company_id (mengikuti pola Broadcast.php) */
    private function adminInfo(): array
    {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $companyId  = ($user_info['user_type'] ?? '') === 'company'
            ? (int) $user_info['user_id']
            : (int) ($user_info['company_id'] ?? 0);
        return [$user_info, $companyId];
    }

    /**
     * Kirim Push Notification ke aplikasi Android (My-ISN):
     * 1. Ke Pelanggan/Penyewa (jika akun terdaftar di My-ISN & memiliki FCM token)
     * 2. Ke Tim Rental / Staff / Admin yang mengelola rental di My-ISN
     */
    private function kirimPushAndroid(array $penerima, string $targetIndo): array
    {
        $hasil = ['customer_sent' => 0, 'staff_sent' => 0, 'errors' => []];
        $rentalId = (int) ($penerima['rental_id'] ?? 0);
        $renterId = (int) ($penerima['renter_id'] ?? 0);
        $invoiceNo = (string) ($penerima['invoice_number'] ?? '-');
        $nama = (string) ($penerima['nama'] ?? 'Pelanggan');
        $sapaan = (string) ($penerima['sapaan'] ?? 'Kak');
        $jumlahUnit = (string) ($penerima['jumlah_unit'] ?? 'unit');

        try {
            $db = \Config\Database::connect();

            // 1. Kirim Push Notification ke Pelanggan/Penyewa (jika ada token FCM)
            if ($renterId > 0) {
                $custTokens = $db->table('ci_user_fcm_tokens')
                    ->where('user_id', $renterId)
                    ->get()->getResultArray();

                if (!empty($custTokens)) {
                    $tokens = array_column($custTokens, 'fcm_token');
                    $title = "Pengingat Masa Sewa Berakhir";
                    $body = "Halo {$sapaan}, masa sewa unit rental Anda (#{$invoiceNo}) akan berakhir besok ({$targetIndo}). Silakan lakukan perpanjangan atau konfirmasi pengembalian.";
                    $data = [
                        'type' => 'rental_expiry_reminder',
                        'rental_id' => (string) $rentalId,
                        'invoice_number' => $invoiceNo,
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK'
                    ];

                    \App\Controllers\MobileApi::send_push($tokens, $title, $body, $data);
                    $hasil['customer_sent'] = count($tokens);
                }
            }

            // 2. Kirim Push Notification ke Admin / Staf Rental di aplikasi Android My-ISN
            // Ambil semua token staff & admin aktif yang terdaftar di ci_user_fcm_tokens
            $staffTokens = $db->table('ci_user_fcm_tokens t')
                ->select('t.fcm_token')
                ->join('ci_erp_users u', 'u.user_id = t.user_id', 'inner')
                ->whereIn('u.user_type', ['company', 'super_user', 'staff'])
                ->where('u.is_active', 1)
                ->get()->getResultArray();

            if (!empty($staffTokens)) {
                $tokens = array_unique(array_column($staffTokens, 'fcm_token'));
                $title = "Sewa Berakhir Besok: #{$invoiceNo}";
                $body = "Sewa oleh {$nama} ({$jumlahUnit}) akan berakhir besok ({$targetIndo}). Harap follow-up penyewa atau jadwalkan penjemputan unit.";
                $data = [
                    'type' => 'rental_expiry_staff_alert',
                    'rental_id' => (string) $rentalId,
                    'invoice_number' => $invoiceNo,
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK'
                ];

                \App\Controllers\MobileApi::send_push($tokens, $title, $body, $data);
                $hasil['staff_sent'] = count($tokens);
            }

            // Tandai reminder_expiry_sent = 1 pada ci_rentals
            if ($rentalId > 0) {
                $db->table('ci_rentals')
                    ->where('rental_id', $rentalId)
                    ->update(['reminder_expiry_sent' => 1]);
            }
        } catch (\Throwable $e) {
            $hasil['errors'][] = $e->getMessage();
            log_message('error', '[sewa_habis_h1] Gagal kirim push android: ' . $e->getMessage());
        }

        return $hasil;
    }
}
