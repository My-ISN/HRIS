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
 * Satu inti, dua pintu
 * --------------------
 * Inti pengurasnya ada di {@see self::kuras()} (statis) dan dipakai DUA pintu:
 *   - CLI:        `php spark wa:outbox` (metode {@see self::run()});
 *   - berjadwal:  `GET /erp/rentalcron/outbox?k=...` (dipanggil RentalCron::outbox()).
 * Jadi antrean tidak pernah punya dua aturan berbeda antara perintah dan cron —
 * dan uji `tools/uji_antrean_balasan_bot.php` menguji inti ini langsung.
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
        self::kuras(
            (int) $this->nilai($params, 'limit', '10'),
            in_array('--dry-run', $params, true),
            in_array('--laporan', $params, true),
            static function (string $teks, string $warna = ''): void {
                if ($warna === 'error') {
                    CLI::error($teks);
                    return;
                }
                CLI::write($teks, $warna !== '' ? $warna : null);
            }
        );
    }

    /**
     * Inti penguras. TIDAK menyentuh mesin CLI CodeIgniter sama sekali, supaya
     * bisa dipanggil dari permintaan web (lihat catatan panjang di
     * `app/Controllers/Erp/RentalCron.php::outbox()` — memakai pendaftar perintah
     * CI4 dari web menjawab HTTP 500 di hosting ini).
     *
     * @param int           $limit   jumlah baris per jalan (bukan borongan)
     * @param bool          $kering  true = `--dry-run`: tidak mengirim apa pun
     * @param bool          $laporan true = `--laporan`: ringkasan saja, tidak mengirim
     * @param callable|null $cetak   fn(string $teks, string $warna); $warna =
     *                               'green'|'yellow'|'red' untuk tulisan biasa,
     *                               'error' untuk baris galat
     *
     * @return array terkirim, gagal, ditahan, gagal_permanen, alasan, ringkas
     */
    public static function kuras(int $limit = 10, bool $kering = false, bool $laporan = false, ?callable $cetak = null): array
    {
        $tulis = $cetak ?? static function (string $teks, string $warna = ''): void {
        };

        $hasil = [
            'terkirim'       => 0,
            'gagal'          => 0,
            'ditahan'        => 0,
            'gagal_permanen' => 0,
            'alasan'         => '',
            'ringkas'        => [],
        ];

        $pdo = WaOutbox::pdo();
        if ($pdo === null) {
            $tulis('Tidak bisa terhubung ke database — antrean tidak dibaca.', 'error');
            $hasil['alasan'] = 'tanpa database';

            return $hasil;
        }
        WaOutbox::ensureSchema($pdo);

        $ringkas        = WaOutbox::ringkas();
        $hasil['ringkas'] = $ringkas;
        $tulis('Antrean tindak lanjut (ci_wa_outbox): ' . json_encode($ringkas), 'yellow');

        if ($laporan) {
            self::cetakLaporan($limit, $tulis);
            $hasil['alasan'] = 'mode laporan';

            return $hasil;
        }

        $url   = WaGateway::gatewayBaseUrl();
        $token = WaGateway::token();
        $tulis('Jalur kirim: ' . $url . ' (token: ' . ($token !== '' ? 'ada' : 'TIDAK ADA') . ')', 'yellow');

        if ($token === '') {
            $tulis('Token kirim tidak ada di setelan — tidak ada yang dikirim, antrean dibiarkan utuh.', 'error');
            $hasil['alasan'] = 'token kirim tidak ada';

            return $hasil;
        }
        if (! WaGateway::sehat(true)) {
            $tulis('Jembatan WA tidak sehat — tidak ada yang dikirim, antrean dibiarkan utuh.', 'error');
            $hasil['alasan'] = 'jembatan WA tidak sehat';

            return $hasil;
        }

        $baris = WaOutbox::ambil($limit);
        if (! $baris) {
            $tulis('Tidak ada baris antrean yang perlu dikirim.', 'green');
            $hasil['alasan'] = 'antrean kosong';

            return $hasil;
        }

        $terkirim = 0;
        $gagal    = 0;
        $ditahan  = 0;
        $gagalPermanen = 0;
        foreach ($baris as $b) {
            if (WaGateway::pemutusArus()) {
                $ditahan++;
                continue;
            }
            $phone = (string) $b['phone'];
            if ($kering) {
                $tulis('  [dry-run] akan dikirim ke ' . $phone . ' (asal=' . $b['asal'] . ', percobaan ' . $b['attempts'] . '/' . $b['max_attempts'] . ')', 'yellow');
                continue;
            }
            $kirim = WaGateway::kirim($phone, (string) $b['message_text'], [
                'asal'      => (string) $b['asal'],
                'nama'      => (string) ($b['nama'] ?? ''),
                'cooldown'  => false,     // baris ini memang sudah menunggu lama
                'cek_sehat' => false,     // sudah diperiksa sekali di atas
                // Baris yang sedang diproses INI adalah catatan antreannya; kegagalannya
                // ditangani tandaiGagal() di bawah. Kalau kirim() ikut mengantrekan lagi,
                // satu pesan gagal berubah jadi dua baris (kunci dedupe-nya berbeda).
                'antre'     => false,
            ]);
            if ($kirim['ok']) {
                WaOutbox::tandaiTerkirim((int) $b['id']);
                self::catatTerkirim($b);
                $terkirim++;
                $tulis('  terkirim -> ' . $phone . ' (HTTP ' . $kirim['http'] . ')', 'green');
            } else {
                $habisPercobaan = WaOutbox::tandaiGagal((int) $b['id'], (int) $kirim['http'], (string) $kirim['error']);
                $gagal++;
                $tulis('  GAGAL -> ' . $phone . ' (' . $kirim['error'] . ')', 'red');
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
                            'http'   => (int) $kirim['http'],
                            'error'  => substr((string) $kirim['error'], 0, 180),
                        ]
                    );
                }
            }
        }

        $tulis('Selesai: terkirim=' . $terkirim . ' gagal=' . $gagal . ' ditahan=' . $ditahan
            . ' gagal_permanen=' . $gagalPermanen, ($gagal > 0 || $gagalPermanen > 0) ? 'yellow' : 'green');
        $ringkasAkhir     = WaOutbox::ringkas();
        $hasil['ringkas'] = $ringkasAkhir;
        $tulis('Sisa antrean: ' . json_encode($ringkasAkhir), 'yellow');
        if ((int) ($ringkasAkhir['pending'] ?? 0) >= WaOutbox::ALERT_BACKLOG_LIMIT) {
            WaGateway::peringatan(
                'antrean_tindak_lanjut_menumpuk',
                'Antrean tindak lanjut tertunggak ' . (int) $ringkasAkhir['pending'] . ' pesan.',
                $ringkasAkhir
            );
        }

        $hasil['terkirim']       = $terkirim;
        $hasil['gagal']          = $gagal;
        $hasil['ditahan']        = $ditahan;
        $hasil['gagal_permanen'] = $gagalPermanen;
        $hasil['alasan']         = 'dijalankan';

        return $hasil;
    }

    /** Catat kiriman yang berhasil ke ci_broadcast_log + riwayat bot (pola lama). */
    private static function catatTerkirim(array $b): void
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
    private static function cetakLaporan(int $limit, callable $tulis): void
    {
        $ringkas = WaOutbox::ringkas();
        $pending = (int) ($ringkas['pending'] ?? 0);
        $tulis('Tertunggak (pending): ' . $pending, $pending > 0 ? 'yellow' : 'green');
        $tulis('Gagal permanen (dropped): ' . (int) ($ringkas['dropped'] ?? 0), 'yellow');
        $tulis('Sudah terkirim dari antrean: ' . (int) ($ringkas['sent'] ?? 0), 'green');
        $jalan = $limit > 0 ? (int) ceil(max(1, $pending) / $limit) : 0;
        $tulis('Usul: kirim bertahap ' . $limit . ' pesan per jalan (butuh ~' . $jalan . ' jalan).', 'yellow');

        $pdo = WaOutbox::pdo();
        if ($pdo === null) {
            return;
        }
        try {
            $stmt = $pdo->query(
                'SELECT asal, COUNT(*) n FROM ' . WaOutbox::TABLE . " WHERE status = 'pending' GROUP BY asal ORDER BY n DESC"
            );
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                $tulis('  - ' . $r['asal'] . ': ' . $r['n'] . ' pesan tertunggak', 'yellow');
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
