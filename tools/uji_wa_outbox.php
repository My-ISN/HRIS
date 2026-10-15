<?php

/**
 * Uji batas tolak-ulang & antrean WaGateway/WaOutbox — payload TIRUAN, transport TIRUAN.
 *
 * Tidak menyentuh pelanggan, tidak memanggil jembatan, tidak menyentuh database
 * produksi: PDO dialihkan ke SQLite sementara dan "penyedia" digantikan skrip
 * balasan. Yang diuji justru pagar-pagar yang mencegah kejadian 15 Okt 2026
 * (4.543 percobaan gagal karena jalur lama menunjuk penyedia yang perangkatnya
 * tidak tersambung, sementara cron jalan tiap menit).
 *
 * Pakai:
 *   php tools/uji_wa_outbox.php
 *   WA_UJI_TMP=/tmp php tools/uji_wa_outbox.php      # lokasi berkas sqlite uji
 */

require_once __DIR__ . '/../app/Libraries/WaOutbox.php';
require_once __DIR__ . '/../app/Libraries/WaGateway.php';

use App\Libraries\WaGateway;
use App\Libraries\WaOutbox;

$tmp = getenv('WA_UJI_TMP') ?: sys_get_temp_dir();
if (!is_dir($tmp)) {
    @mkdir($tmp, 0770, true);
}
$berkasDb = tempnam($tmp, 'uji_wa_outbox_') . '.sqlite';
$pdo = new PDO('sqlite:' . $berkasDb);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
WaOutbox::setPdoProvider(function () use ($pdo) { return $pdo; });
WaOutbox::ensureSchema($pdo);

$lulus = 0;
$gagal = 0;

function cek(string $nama, bool $syarat, string $catatan = ''): void
{
    global $lulus, $gagal;
    if ($syarat) {
        $lulus++;
        echo "  LULUS  $nama\n";
    } else {
        $gagal++;
        echo "  GAGAL  $nama" . ($catatan !== '' ? " — $catatan" : '') . "\n";
    }
}

/** Jumlah panggilan transport; dipakai untuk membuktikan sesuatu TIDAK dikirim. */
$panggilan = 0;
/** Skrip balasan penyedia berikutnya: ['http'=>..,'body'=>..,'err'=>..]. */
$balasan = [];
$transport = function (string $url, string $token, string $phone, string $pesan, int $timeout) use (&$panggilan, &$balasan) {
    if (strpos($url, '/health') !== false) {
        return ['http' => 200, 'body' => '{"ok":true}', 'err' => ''];   // cek kesehatan tidak memakai skrip
    }
    $panggilan++;
    if ($balasan) {
        return array_shift($balasan);
    }
    return ['http' => 200, 'body' => '{"status":true,"message":"Message is pending and waiting to be processed"}', 'err' => ''];
};
WaGateway::setTransport($transport);

/** Balasan khas penyedia lama yang perangkatnya tidak tersambung. */
function balasanGagalPenyedia(): array
{
    return [
        'http' => 500,
        'body' => '{"status":false,"message":"device disconnected, need to scan qr code before using this device"}',
        'err'  => '',
    ];
}

echo "== 1. Klasifikasi balasan penyedia ==\n";
cek('status:false dianggap GAGAL', WaGateway::jawabanBerhasil(500, '{"status":false,"message":"device disconnected"}') === false);
cek('HTTP 200 + status:true dianggap BERHASIL', WaGateway::jawabanBerhasil(200, '{"status":true}') === true);
cek('HTTP 200 dengan error dianggap GAGAL', WaGateway::jawabanBerhasil(200, '{"error":"token salah"}') === false);
cek('balasan bukan JSON HTTP 200 dianggap BERHASIL', WaGateway::jawabanBerhasil(200, 'ok') === true);
cek('curl error dianggap GAGAL', WaGateway::jawabanBerhasil(0, '', 'Connection refused') === false);

echo "\n== 2. Jalur kirim dialihkan ke jembatan (setelan lama tetap dihormati) ==\n";
cek('sby.wablas.com -> jembatan kita', WaGateway::gatewayBaseUrl('https://sby.wablas.com') === WaGateway::GATEWAY_DEFAULT,
    WaGateway::gatewayBaseUrl('https://sby.wablas.com'));
cek('alamat yang dipindah manual dipakai apa adanya',
    WaGateway::gatewayBaseUrl('https://wa-contoh.contoh') === 'https://wa-contoh.contoh');
cek('alamat kosong -> jembatan kita', WaGateway::gatewayBaseUrl(null) === WaGateway::GATEWAY_DEFAULT);

echo "\n== 3. Kirim berhasil: tidak ada baris antrean ==\n";
WaGateway::reset();
$panggilan = 0; $balasan = [];
$hasil = WaGateway::kirim('6281234567890', 'pesan tiruan', ['asal' => 'uji_sukses', 'token' => 'token-tiruan']);
cek('ok = true', $hasil['ok'] === true, json_encode($hasil));
cek('HTTP 200 tercatat', $hasil['http'] === 200);
cek('tidak diantrekan', $hasil['antre_id'] === null);
cek('antrean tetap kosong', (WaOutbox::ringkas()['pending'] ?? 0) === 0);

echo "\n== 4. Kirim gagal: TIDAK dianggap berhasil + masuk antrean ==\n";
WaGateway::reset();
$panggilan = 0; $balasan = [balasanGagalPenyedia()];
$hasil = WaGateway::kirim('6281234567891', 'pesan tiruan gagal', ['asal' => 'uji_gagal', 'token' => 'token-tiruan']);
cek('ok = false', $hasil['ok'] === false);
cek('HTTP 500 tercatat', $hasil['http'] === 500);
cek('pesan masuk antrean', (int) ($hasil['antre_id'] ?? 0) > 0);
cek('penyebab tersimpan apa adanya', stripos((string) $hasil['error'], 'device disconnected') !== false, (string) $hasil['error']);
cek('antrean berisi 1 baris pending', (WaOutbox::ringkas()['pending'] ?? 0) === 1);

echo "\n== 5. Batas tolak-ulang: nomor yang sama tidak dihajar tiap menit ==\n";
WaGateway::reset();
$panggilan = 0; $balasan = [];
$hasil = WaGateway::kirim('6281234567891', 'pesan tiruan gagal', [
    'asal' => 'uji_gagal', 'token' => 'token-tiruan', 'cooldown_detik' => 1800,
]);
cek('percobaan kedua DILEWATI (jeda belum habis)', $hasil['dilewati'] !== '' && $hasil['ok'] === false, json_encode($hasil));
cek('transport TIDAK dipanggil lagi', $panggilan === 0, 'panggilan=' . $panggilan);

echo "\n== 6. Batas percobaan per pesan: habis -> 'dropped', tidak diulang selamanya ==\n";
$pdo->exec('DELETE FROM ' . WaOutbox::TABLE);
WaOutbox::simpan('uji_dropped', '6281234567892', 'Uji', 'pesan tiruan', 500, 'gagal pertama');
for ($i = 0; $i < 5; $i++) {
    $baris = WaOutbox::ambil(5, 0);
    if (!$baris) {
        break;
    }
    WaOutbox::tandaiGagal((int) $baris[0]['id'], 500, 'device disconnected');
}
$ringkas = WaOutbox::ringkas();
cek('baris berhenti sebagai dropped (bukan menumpuk)', (int) ($ringkas['dropped'] ?? 0) === 1, json_encode($ringkas));
cek('tidak ada lagi baris pending untuk diulang', (int) ($ringkas['pending'] ?? 0) === 0);
$baris = WaOutbox::ambil(5, 0);
cek('antrean kosong setelah habis batas -> tidak dikirim lagi', $baris === []);

echo "\n== 7. Pemutus arus: gagal beruntun menghentikan jalan ==\n";
$pdo->exec('DELETE FROM ' . WaOutbox::TABLE);
$pdo->exec('DELETE FROM ' . WaOutbox::ALERT_TABLE);
WaGateway::reset();
$panggilan = 0;
$balasan = [balasanGagalPenyedia(), balasanGagalPenyedia(), balasanGagalPenyedia(), balasanGagalPenyedia()];
foreach ([1, 2, 3, 4] as $n) {
    // cooldown dimatikan supaya tiap nomor memang dicoba
    WaGateway::kirim('62812345678' . $n . '', 'pesan tiruan ' . $n, [
        'asal' => 'uji_pemutus', 'token' => 'token-tiruan', 'cooldown' => false,
    ]);
}
cek('pemutus arus terbuka setelah 3 kegagalan beruntun', WaGateway::pemutusArus() === true);
// Setelah jalur terbukti gagal, sisa jalan TIDAK menghajar jembatan lagi:
// 4 pesan = 1 percobaan sungguhan + 3 dilewati (inilah yang mencegah 4.543
// percobaan gagal pada 15 Okt 2026).
cek('sisa pesan tidak menembak jalur kirim lagi', $panggilan === 1, 'panggilan=' . $panggilan);
cek('semua pesan tetap masuk antrean', (int) (WaOutbox::ringkas()['pending'] ?? 0) === 4, json_encode(WaOutbox::ringkas()));

echo "\n== 7b. Penolakan SATU penerima (4xx) tidak menghentikan seluruh jalan ==\n";
$pdo->exec('DELETE FROM ' . WaOutbox::TABLE);
WaGateway::reset();
$panggilan = 0;
$tolak = ['http' => 400, 'body' => '{"status":false,"message":"phone number not registered"}', 'err' => ''];
$balasan = [$tolak, $tolak, $tolak];
foreach ([1, 2, 3] as $n) {
    WaGateway::kirim('62877000000' . $n . '', 'pesan tiruan ' . $n, [
        'asal' => 'uji_4xx', 'token' => 'token-tiruan', 'cooldown' => false,
    ]);
}
cek('tiga percobaan tetap dikirim ke penyedia', $panggilan === 3, 'panggilan=' . $panggilan);
cek('pemutus arus TIDAK terbuka', WaGateway::pemutusArus() === false);
cek('semua tetap dicatat di antrean', (int) (WaOutbox::ringkas()['pending'] ?? 0) === 3, json_encode(WaOutbox::ringkas()));

echo "\n== 8. Peringatan dinaikkan sekali per jam ==\n";
$jumlah = (int) $pdo->query('SELECT COUNT(*) FROM ' . WaOutbox::ALERT_TABLE)->fetchColumn();
cek('peringatan tercatat di ci_wa_alert_log', $jumlah >= 1, 'baris=' . $jumlah);
WaGateway::peringatan('kirim_gagal_beruntun', 'uji ulang peringatan', []);
$jumlah2 = (int) $pdo->query('SELECT COUNT(*) FROM ' . WaOutbox::ALERT_TABLE)->fetchColumn();
cek('peringatan kedua pada jam yang sama tidak digandakan', $jumlah2 === $jumlah, 'baris=' . $jumlah2);

echo "\n== 9. Kuras antrean bertahap (--limit) tidak mengirim borongan ==\n";
$pdo->exec('DELETE FROM ' . WaOutbox::TABLE);
for ($n = 0; $n < 12; $n++) {
    WaOutbox::simpan('uji_kuras', '62899000000' . str_pad((string) $n, 2, '0', STR_PAD_LEFT), 'Uji', 'pesan ' . $n);
}
$diambil = WaOutbox::ambil(10, 0);
cek('sekumpulan dibatasi 10 per jalan', count($diambil) === 10, 'diambil=' . count($diambil));
$sisa = WaOutbox::ringkas();
cek('sisanya tetap menunggu di antrean', (int) ($sisa['pending'] ?? 0) === 12);

echo "\n== 10. Jembatan mati: kirim tidak menembak dan tidak menandai sukses ==\n";
$pdo->exec('DELETE FROM ' . WaOutbox::TABLE);
WaGateway::reset();
$panggilan = 0;
$balasan = [];
// transport menjawab 503 untuk /health -> jalur dianggap tidak sehat
WaGateway::setTransport(function (string $url, string $token, string $phone, string $pesan, int $timeout) use (&$panggilan, &$balasan) {
    $panggilan++;
    if (strpos($url, '/health') !== false) {
        return ['http' => 503, 'body' => '{"ok":false}', 'err' => ''];
    }
    return ['http' => 200, 'body' => '{"status":true}', 'err' => ''];
});
$hasil = WaGateway::kirim('6281234567899', 'pesan tiruan', ['asal' => 'uji_mati', 'token' => 'token-tiruan']);
cek('ok = false saat jembatan mati', $hasil['ok'] === false, json_encode($hasil));
cek('hanya /health yang dipanggil (tanpa kirim)', $panggilan === 1, 'panggilan=' . $panggilan);
cek('pesan tetap tersimpan di antrean', (int) (WaOutbox::ringkas()['pending'] ?? 0) === 1);

echo "\n== 11. Tanpa token: tidak ada kiriman sukses yang dipalsukan ==\n";
WaGateway::reset();
$panggilan = 0;
$hasil = WaGateway::kirim('6281234567898', 'pesan tiruan', ['asal' => 'uji_tanpa_token', 'token' => '', 'url' => 'https://gateway.contoh']);
cek('ok = false', $hasil['ok'] === false);
cek('transport tidak dipanggil', $panggilan === 0);

echo "\n== 12. Jeda tolak-ulang MAKIN PANJANG tiap percobaan ==\n";
$jangka = [];
foreach ([1, 2, 3, 4, 5, 6] as $n) {
    $jangka[$n] = WaOutbox::jedaTolakUlang($n, WaOutbox::COOLDOWN_SECONDS);
}
echo "  jeda (detik) percobaan 1..6: " . implode(', ', $jangka) . "\n";
cek('percobaan ke-1 = 30 menit', $jangka[1] === 1800, (string) $jangka[1]);
cek('percobaan ke-2 = 1 jam', $jangka[2] === 3600, (string) $jangka[2]);
cek('percobaan ke-3 = 2 jam', $jangka[3] === 7200, (string) $jangka[3]);
cek('jeda benar-benar makin panjang (monoton naik)',
    $jangka[1] < $jangka[2] && $jangka[2] < $jangka[3] && $jangka[3] < $jangka[4] && $jangka[4] < $jangka[5]);
cek('jeda mentok 6 jam, tidak tumbuh tanpa batas', $jangka[6] === WaOutbox::BACKOFF_MAX_SECONDS, (string) $jangka[6]);

echo "\n== 13. Skala kejadian 15 Okt 2026: 13 kandidat, jalur mati, cron tiap menit ==\n";
$pdo->exec('DELETE FROM ' . WaOutbox::TABLE);
$pdo->exec('DELETE FROM ' . WaOutbox::ALERT_TABLE);

/** Kandidat tindak lanjut seperti kenyataan (13 nomor yang benar-benar dihubungi). */
$kandidat = [];
for ($n = 1; $n <= 13; $n++) {
    $kandidat[] = '6285700' . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
}

/** Transport tiruan: /health sehat, jalur kirim menjawab 'device disconnected'. */
$panggilanSim = 0;
WaGateway::setTransport(function (string $url, string $token, string $phone, string $pesan, int $timeout) use (&$panggilanSim) {
    if (strpos($url, '/health') !== false) {
        return ['http' => 200, 'body' => '{"ok":true}', 'err' => ''];
    }
    $panggilanSim++;
    return ['http' => 500, 'body' => '{"status":false,"message":"device disconnected, need to scan qr code again"}', 'err' => ''];
});

/** Meniru doFollowUpSewa(): pemutus run + kirim lewat jembatan. */
$jalanTindakLanjut = function () use ($kandidat) {
    $dihentikan = false;
    foreach ($kandidat as $phone) {
        if (WaGateway::pemutusArus()) {
            WaOutbox::simpan('follow_up_sewa', $phone, 'Pelanggan', 'pesan tindak lanjut tiruan', 0, 'pemutus run');
            if (!$dihentikan) {
                $dihentikan = true;
                // Satu baris log saja; peringatan berjenjang sudah dinaikkan
                // SEKALI oleh WaGateway::catatGagal() (ci_wa_alert_log).
                WaOutbox::log('critical', 'FOLLOWUP_PEMUTUS_RUN: sisa ' . count($kandidat) . ' kandidat masuk antrean.');
            }
            continue;
        }
        WaGateway::kirim($phone, 'pesan tindak lanjut tiruan', ['asal' => 'follow_up_sewa', 'token' => 'token-tiruan']);
    }
};

$sebelum = 20 * count($kandidat);          // jalur lama: tiap jalan menembak SEMUA kandidat
$percobaanNyata = 0;
for ($jalan = 0; $jalan < 20; $jalan++) {
    WaGateway::reset();                     // tiap panggilan cron = proses baru
    $panggilanSim = 0;
    $jalanTindakLanjut();
    $percobaanNyata += $panggilanSim;
}
$ringkasSim = WaOutbox::ringkas();
$alertSim   = (int) $pdo->query('SELECT COUNT(*) FROM ' . WaOutbox::ALERT_TABLE)->fetchColumn();
echo "  jalur lama : $sebelum percobaan gagal -> $sebelum baris gagal\n";
echo "  jalur baru : $percobaanNyata percobaan nyata -> "
   . (int) ($ringkasSim['pending'] ?? 0) . " baris antrean + $alertSim peringatan\n";
cek('percobaan nyata turun drastis (20 jalan x 13 kandidat)', $percobaanNyata <= 2, 'percobaan=' . $percobaanNyata);
cek('sisanya mengendap satu baris per nomor di antrean', (int) ($ringkasSim['pending'] ?? 0) === 13, json_encode($ringkasSim));
cek('peringatan hanya SATU, bukan ribuan baris', $alertSim === 1, 'alert=' . $alertSim);

echo "\nRingkasan: $lulus lulus, $gagal gagal\n";
@unlink($berkasDb);
exit($gagal === 0 ? 0 : 1);
