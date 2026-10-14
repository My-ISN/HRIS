<?php
/**
 * Uji manual (tanpa bootstrap CodeIgniter) untuk logika endpoint versi aplikasi.
 *
 * Jalankan:
 *   php tests/manual/app_versi_json_test.php
 *
 * Yang diuji: App\Libraries\AppVersi — deteksi permintaan mesin, pemetaan baris
 * tabel -> payload JSON, dan nilai bawaan saat tabel kosong/belum ada.
 * Logika ini dipakai persis oleh App_version::index() (cabang JSON).
 */

require __DIR__ . '/../../app/Libraries/AppVersi.php';

use App\Libraries\AppVersi;

$gagal = 0;
$lulus = 0;

function cek(string $nama, $harus, $dapat): void
{
    global $gagal, $lulus;
    if ($harus === $dapat) {
        $lulus++;
        echo "  OK   {$nama}\n";
    } else {
        $gagal++;
        echo "  GAGAL {$nama}\n        harus : " . var_export($harus, true) . "\n        dapat : " . var_export($dapat, true) . "\n";
    }
}

echo "\n== 1. Deteksi permintaan mesin (aplikasi Android) ==\n";
cek('?format=json', true, AppVersi::isMachineRequest(['format' => 'json'], 'text/html'));
cek('?format=JSON (beda huruf besar)', true, AppVersi::isMachineRequest(['format' => 'JSON'], null));
cek('Accept: application/json', true, AppVersi::isMachineRequest([], 'application/json'));
cek('Accept: application/json; q=0.9', true, AppVersi::isMachineRequest([], 'application/json; q=0.9'));
cek('browser biasa (harus halaman admin)', false, AppVersi::isMachineRequest([], 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'));
cek('tanpa header sama sekali', false, AppVersi::isMachineRequest(null, null));

echo "\n== 2. Tabel kosong / belum ada -> nilai bawaan aman ==\n";
$bawaan = AppVersi::payload(null);
cek('versi bawaan', '1.3.1', $bawaan['versi']);
cek('build bawaan', 26, $bawaan['build']);
cek('wajib bawaan', false, $bawaan['wajib']);
cek('catatan bawaan', '', $bawaan['catatan']);
cek('tautan bawaan', '', $bawaan['tautan']);
echo "  JSON: " . AppVersi::toJson(null) . "\n";
cek('urutan kunci JSON', '{"versi":"1.3.1","build":26,"wajib":false,"catatan":"","tautan":""}', AppVersi::toJson(null));

echo "\n== 3. Data tiruan dari tabel app_versi ==\n";
$row_wajib = [
    'id'      => 12,
    'versi'   => '1.4.0',
    'build'   => '27',          // MySQL sering mengirim string
    'wajib'   => 1,             // TINYINT
    'catatan' => "Perbaikan absensi fingerprint\nTombol logout lebih jelas",
    'tautan'  => 'https://istanakomputer.com/HRIS/uploads/apk/app-release-v1.4.0.apk',
    'diubah'  => '2026-10-14 09:30:00',
    'oleh'    => 'admin',
];
cek('versi', '1.4.0', AppVersi::payload($row_wajib)['versi']);
cek('build jadi int', 27, AppVersi::payload($row_wajib)['build']);
cek('wajib jadi true', true, AppVersi::payload($row_wajib)['wajib']);
cek('tautan utuh (slash tidak di-escape)', 'https://istanakomputer.com/HRIS/uploads/apk/app-release-v1.4.0.apk', AppVersi::payload($row_wajib)['tautan']);
echo "  JSON: " . AppVersi::toJson($row_wajib) . "\n";

$row_opsional = [
    'id' => 13, 'versi' => '1.4.1', 'build' => 28, 'wajib' => 0,
    'catatan' => 'Perbaikan kecil', 'tautan' => '',
];
cek('wajib 0 -> false', false, AppVersi::payload($row_opsional)['wajib']);
echo "  JSON: " . AppVersi::toJson($row_opsional) . "\n";

echo "\n== 4. Nilai rusak tetap aman ==\n";
cek('build 0 -> bawaan', 26, AppVersi::payload(['versi' => '2.0.0', 'build' => 0])['build']);
cek('build bukan angka -> bawaan', 26, AppVersi::payload(['versi' => '2.0.0', 'build' => 'abc'])['build']);
cek('versi kosong -> bawaan', '1.3.1', AppVersi::payload(['versi' => '   ', 'build' => 30])['versi']);
cek('wajib "ya" -> true', true, AppVersi::payload(['wajib' => 'ya'])['wajib']);
cek('wajib "0" -> false', false, AppVersi::payload(['wajib' => '0'])['wajib']);

echo "\n== 5. Kunci payload persis yang dibaca aplikasi ==\n";
cek('daftar kunci', ['versi', 'build', 'wajib', 'catatan', 'tautan'], array_keys(AppVersi::payload($row_wajib)));
echo "  JSON valid? " . (json_decode(AppVersi::toJson($row_wajib), true) !== null ? 'ya' : 'tidak') . "\n";

echo "\n== 6. DDL tabel app_versi ==\n";
echo AppVersi::ddl() . "\n";

echo "\n----------------------------------------\n";
echo "LULUS: {$lulus}  GAGAL: {$gagal}\n";
exit($gagal === 0 ? 0 : 1);
