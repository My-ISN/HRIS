<?php

namespace App\Commands;

use App\Libraries\WaGateway;
use App\Libraries\WaOutbox;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Kirim ulang antrean tindak lanjut (ci_wa_outbox) — BERTAHAP, bukan borongan.
 *
 * Jalur kirim lama menjawab gagal 100% (`device disconnected, need to scan qr
 * code again`) dan cron yang jalan tiap menit mengulang nomor yang sama terus
 * menerus (4.543 percobaan gagal, 15 Okt 2026). Perintah ini menguras antrean
 * dengan tiga pagar:
 *
 *   1. sekumpulan kecil per jalan (`--limit`, bawaan 10) — sisanya menunggu jalan
 *      berikutnya, jadi tidak ada ledakan kirim begitu jalur sembuh;
 *   2. tiap baris dihitung percobaannya (`attempts`); habis batas -> 'dropped',
 *      tidak pernah diulang lagi;
 *   3. pemutus arus: begitu beberapa kirim beruntun gagal, jalan ini berhenti dan
 *      sisanya tetap menunggu (bukan ribuan percobaan gagal).
 *
 * Contoh:
 *   php spark wa:outbox                     # 10 baris, kirim sungguhan
 *   php spark wa:outbox --limit=25          # 25 baris
 *   php spark wa:outbox --dry-run           # lihat saja, tidak mengirim
 *   php spark wa:outbox --laporan           # ringkasan antrean, tidak mengirim
 */
class WaOutboxDrain extends BaseCommand
{
    protected $group       = 'WhatsApp';
    protected $name        = 'wa:outbox';
    protected $description = 'Kirim ulang pesan tindak lanjut yang gagal, bertahap dari antrean ci_wa_outbox.';
    protected $usage       = 'wa:outbox [--limit=10] [--dry-run] [--laporan]';

    public function run(array $params)
    {
        $limit   = (int) $this->nilai($params, 'limit', '10');
        $kering  = in_array('--dry-run', $params, true);
        $laporan = in_array('--laporan', $params, true);

        $pdo = WaOutbox::pdo();
        if ($pdo === null) {
            CLI::error('Tidak bisa terhubung ke database — antrean tidak dibaca.');
            return;
        }
        WaOutbox::ensureSchema($pdo);

        $ringkas = WaOutbox::ringkas();
        CLI::write('Antrean tindak lanjut (ci_wa_outbox): ' . json_encode($ringkas), 'yellow');

        if ($laporan) {
            $this->cetakLaporan($limit);
            return;
        }

        $url   = WaGateway::gatewayBaseUrl();
        $token = WaGateway::token();
        CLI::write('Jalur kirim: ' . $url . ' (token: ' . ($token !== '' ? 'ada' : 'TIDAK ADA') . ')', 'yellow');

        if ($token === '') {
            CLI::error('Token kirim tidak ada di setelan — tidak ada yang dikirim, antrean dibiarkan utuh.');
            return;
        }
        if (!WaGateway::sehat(true)) {
            CLI::error('Jembatan WA tidak sehat — tidak ada yang dikirim, antrean dibiarkan utuh.');
            return;
        }

        $baris = WaOutbox::ambil($limit);
        if (!$baris) {
            CLI::write('Tidak ada baris antrean yang perlu dikirim.', 'green');
            return;
        }

        $terkirim = 0; $gagal = 0; $ditahan = 0; $gagalPermanen = 0;
        foreach ($baris as $b) {
            if (WaGateway::pemutusArus()) {
                $ditahan++;
                continue;
            }
            $phone = (string) $b['phone'];
            if ($kering) {
                CLI::write('  [dry-run] akan dikirim ke ' . $phone . ' (asal=' . $b['asal'] . ', percobaan ' . $b['attempts'] . '/' . $b['max_attempts'] . ')', 'yellow');
                continue;
            }
            $hasil = WaGateway::kirim($phone, (string) $b['message_text'], [
                'asal'      => (string) $b['asal'],
                'nama'      => (string) ($b['nama'] ?? ''),
                'cooldown'  => false,     // baris ini memang sudah menunggu lama
                'cek_sehat' => false,     // sudah diperiksa sekali di atas
                // Baris yang sedang diproses INI adalah catatan antreannya; kegagalannya
                // ditangani tandaiGagal() di bawah. Kalau kirim() ikut mengantrekan lagi,
                // satu pesan gagal berubah jadi dua baris (kunci dedupe-nya berbeda).
                'antre'     => false,
            ]);
            if ($hasil['ok']) {
                WaOutbox::tandaiTerkirim((int) $b['id']);
                $this->catatTerkirim($b);
                $terkirim++;
                CLI::write('  terkirim -> ' . $phone . ' (HTTP ' . $hasil['http'] . ')', 'green');
            } else {
                $habisPercobaan = WaOutbox::tandaiGagal((int) $b['id'], (int) $hasil['http'], (string) $hasil['error']);
                $gagal++;
                CLI::write('  GAGAL -> ' . $phone . ' (' . $hasil['error'] . ')', 'red');
                if ($habisPercobaan) {
                    // GAGAL PERMANEN: pemilik antrean ini harus tahu, bukan sekadar
                    // baris 'dropped' di basis data. Satu peringatan untuk semua baris
                    // yang menembus batas pada jam yang sama (`catatPeringatan()`
                    // menyimpan satu baris per jenis:YYYYMMDDHH di ci_wa_alert_log),
                    // jadi log tidak dibanjiri walau antreannya panjang.
                    $gagalPermanen++;
                    WaGateway::peringatan(
                        'outbox_gagal_permanen',
                        'Pesan antrean gagal permanen setelah ' . (int) $b['max_attempts'] . ' percobaan: ' . $phone
                            . ' (asal ' . $b['asal'] . ') — tidak dikirim ulang lagi, perlu tindakan manusia.',
                        [
                            'asal'   => (string) $b['asal'],
                            'phone'  => $phone,
                            'http'   => (int) $hasil['http'],
                            'error'  => substr((string) $hasil['error'], 0, 180),
                        ]
                    );
                }
            }
        }

        CLI::write('Selesai: terkirim=' . $terkirim . ' gagal=' . $gagal . ' ditahan=' . $ditahan
            . ' gagal_permanen=' . $gagalPermanen, ($gagal > 0 || $gagalPermanen > 0) ? 'yellow' : 'green');
        $ringkasAkhir = WaOutbox::ringkas();
        CLI::write('Sisa antrean: ' . json_encode($ringkasAkhir), 'yellow');
        if ((int) ($ringkasAkhir['pending'] ?? 0) >= WaOutbox::ALERT_BACKLOG_LIMIT) {
            WaGateway::peringatan(
                'antrean_tindak_lanjut_menumpuk',
                'Antrean tindak lanjut tertunggak ' . (int) $ringkasAkhir['pending'] . ' pesan.',
                $ringkasAkhir
            );
        }
    }

    /** Catat kiriman yang berhasil ke ci_broadcast_log + riwayat bot (pola lama). */
    private function catatTerkirim(array $b): void
    {
        try {
            $pdo = WaOutbox::pdo();
            if ($pdo === null) {
                return;
            }
            $stmt = $pdo->prepare(
                'INSERT INTO ci_broadcast_log (broadcast_key, phone, nama, status, response) VALUES (?,?,?,?,?)'
            );
            $stmt->execute([(string) $b['asal'], (string) $b['phone'], (string) ($b['nama'] ?? 'Pelanggan'), 'success', 'dikirim ulang dari antrean']);
            $stmt = $pdo->prepare("INSERT INTO bot_wa_history (phone, role, content) VALUES (?, 'assistant', ?)");
            $stmt->execute([(string) $b['phone'], (string) $b['message_text']]);
        } catch (\Throwable $e) {
            WaOutbox::log('warning', 'gagal mencatat kiriman ulang: ' . $e->getMessage());
        }
    }

    /** Ringkasan tertunggak + usul pengiriman bertahap. */
    private function cetakLaporan(int $limit): void
    {
        $ringkas = WaOutbox::ringkas();
        $pending = (int) ($ringkas['pending'] ?? 0);
        CLI::write('Tertunggak (pending): ' . $pending, $pending > 0 ? 'yellow' : 'green');
        CLI::write('Gagal permanen (dropped): ' . (int) ($ringkas['dropped'] ?? 0), 'yellow');
        CLI::write('Sudah terkirim dari antrean: ' . (int) ($ringkas['sent'] ?? 0), 'green');
        $jalan = $limit > 0 ? (int) ceil(max(1, $pending) / $limit) : 0;
        CLI::write('Usul: kirim bertahap ' . $limit . ' pesan per jalan (butuh ~' . $jalan . ' jalan).', 'yellow');

        $pdo = WaOutbox::pdo();
        if ($pdo === null) {
            return;
        }
        try {
            $stmt = $pdo->query(
                'SELECT asal, COUNT(*) n FROM ' . WaOutbox::TABLE . " WHERE status = 'pending' GROUP BY asal ORDER BY n DESC"
            );
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                CLI::write('  - ' . $r['asal'] . ': ' . $r['n'] . ' pesan tertunggak', 'yellow');
            }
        } catch (\Throwable $e) {
        }
    }

    private function nilai(array $params, string $nama, string $bawaan): string
    {
        foreach ($params as $p) {
            if (strpos($p, '--' . $nama . '=') === 0) {
                return substr($p, strlen($nama) + 3);
            }
        }
        return $bawaan;
    }
}
