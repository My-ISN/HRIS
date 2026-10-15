<?php
/**
 * UJI LOGIKA — geocoding dibatasi wilayah layanan Jabodetabek (repo HRIS).
 *
 * Tanpa PHPUnit, tanpa database, tanpa jaringan untuk bagian 1-4:
 *     php tests/unit/geocode_wilayah_test.php
 * Bagian 5 (uji lapangan) memanggil Nominatim/Photon/OSRM seperti produksi:
 *     php tests/unit/geocode_wilayah_test.php --live
 * Keluar 0 kalau lulus, 1 kalau ada yang gagal.
 *
 * Kasus yang diperbaiki (produksi 15 Okt 2026, laporan IT Manager):
 *   calculate-shipping?address=Cikarang  -> 121,5 km, tier '29 - 35 km'
 *   padahal Cikarang (Kab. Bekasi) hanya ~35-40 km dari Kp. Makasar.
 */

require_once __DIR__ . '/../../app/Libraries/GeocoderAlamat.php';

use App\Libraries\GeocoderAlamat as G;

$lulus = 0;
$gagal = [];

function cek(string $judul, $harapan, $dapat): void
{
    global $lulus, $gagal;
    if ($harapan === $dapat) {
        $lulus++;
        echo "  LULUS  {$judul}\n";
        return;
    }
    $gagal[] = $judul;
    echo "  GAGAL  {$judul}\n         harap: " . var_export($harapan, true) . "\n         dapat: " . var_export($dapat, true) . "\n";
}

// ── 1. Kotak wilayah layanan ────────────────────────────────────────────────
echo "1. Kotak wilayah layanan (Jabodetabek)\n";
cek('Jakarta Timur di dalam wilayah',   true,  G::dalamWilayahLayanan(-6.2250, 106.9004));
cek('Kota Bekasi di dalam wilayah',     true,  G::dalamWilayahLayanan(-6.2383, 106.9756));
cek('Cikarang (Kab. Bekasi) di dalam',  true,  G::dalamWilayahLayanan(-6.2553, 107.1451));
cek('Depok di dalam wilayah',           true,  G::dalamWilayahLayanan(-6.4025, 106.7942));
cek('Tangerang di dalam wilayah',       true,  G::dalamWilayahLayanan(-6.1783, 106.6319));
cek('Bogor di dalam wilayah',           true,  G::dalamWilayahLayanan(-6.5971, 106.8060));
cek('Bandung di LUAR wilayah',          false, G::dalamWilayahLayanan(-6.9218, 107.6071));
cek('Surabaya di LUAR wilayah',         false, G::dalamWilayahLayanan(-7.2575, 112.7521));

// ── 2. Kueri yang menyebut wilayah lain secara eksplisit ────────────────────
echo "\n2. Pengenalan wilayah lain (eksplisit)\n";
cek("'Cikarang' tidak eksplisit",                    false, G::menyebutWilayahLuar('Cikarang'));
cek("'Bekasi' tidak eksplisit",                      false, G::menyebutWilayahLuar('Bekasi'));
cek("'Depok' tidak eksplisit",                       false, G::menyebutWilayahLuar('Depok'));
cek("'Tangerang' tidak eksplisit",                   false, G::menyebutWilayahLuar('Tangerang'));
cek("'Cibubur, Jakarta Timur' tidak eksplisit",      false, G::menyebutWilayahLuar('Cibubur, Jakarta Timur'));
cek("'Bekasi, Jawa Barat' tidak eksplisit",          false, G::menyebutWilayahLuar('Bekasi, Jawa Barat'));
cek("'Bandung' eksplisit",                           true,  G::menyebutWilayahLuar('Bandung'));
cek("'Bandung, Jawa Barat' eksplisit",               true,  G::menyebutWilayahLuar('Bandung, Jawa Barat'));
cek("'Medan' eksplisit",                             true,  G::menyebutWilayahLuar('Medan'));
cek("'Jawa Timur' eksplisit",                        true,  G::menyebutWilayahLuar('Sidoarjo, Jawa Timur'));
cek("'Kabandungan' bukan 'bandung'",                  false, G::menyebutWilayahLuar('Kabandungan'));

// ── 3. Bentuk kueri untuk nama tempat pendek ───────────────────────────────
echo "\n3. Bentuk kueri nama tempat pendek (>= 4 huruf)\n";
foreach (['Cikarang', 'Bekasi', 'Depok', 'Bandung', 'Tangerang'] as $nama) {
    $kueri = array_map('mb_strtolower', G::kandidatKueri($nama));
    cek("kueri '{$nama}' diteruskan", true, in_array(mb_strtolower($nama), $kueri, true));
}
cek("kueri kosong tidak menghasilkan apa pun", 0, count(G::kandidatKueri('  ')));

// ── 4. Pemilihan kandidat (tanpa jaringan) ──────────────────────────────────
echo "\n4. Pemilihan kandidat: wilayah dahulu, lalu terdekat\n";
$kandidat = static function (float $lat, float $lng, string $nama, array $address = []): array {
    return ['lat' => $lat, 'lng' => $lng, 'display_name' => $nama, 'sumber' => 'uji', 'address' => $address];
};

// (a) kandidat jauh di luar wilayah berskor tinggi TIDAK boleh menang atas yang di wilayah
$hasil = G::pilih([
    $kandidat(-8.2003, 110.9542, 'Cikarang, Kabupaten Pacitan, Jawa Timur',
              ['village' => 'Cikarang', 'state' => 'Jawa Timur']),                  // skor 9, ~560 km
    $kandidat(-6.2553, 107.1451, 'Cikarang, Cikarang Kota, Kab Bekasi, Jawa Barat',
              ['village' => 'Cikarang', 'county' => 'Kabupaten Bekasi']),           // skor 8, di wilayah
], 'Cikarang');
cek('kandidat luar wilayah ditolak walau skornya lebih tinggi',
    'Cikarang, Cikarang Kota, Kab Bekasi, Jawa Barat', $hasil['display_name'] ?? null);
cek('kandidat luar wilayah -> luar_wilayah=false', false, $hasil['luar_wilayah'] ?? null);

// (b) kueri tanpa wilayah + tidak ada kandidat di wilayah -> GAGAL (bukan angka jauh)
$kosong = G::pilih([
    $kandidat(-8.2003, 110.9542, 'Cikarang, Kabupaten Pacitan, Jawa Timur',
              ['village' => 'Cikarang', 'state' => 'Jawa Timur']),
], 'Cikarang');
cek('tidak ada kandidat wajar -> null (bukan dipaksa)', null, $kosong);

// (c) kueri wilayah lain eksplisit -> kandidat luar wilayah diterima
$bandung = G::pilih([
    $kandidat(-7.0613, 107.6343, 'Kabupaten Bandung, Jawa Barat', ['county' => 'Kabupaten Bandung']),
    $kandidat(-6.9218, 107.6071, 'Kota Bandung, Jawa Barat', ['city' => 'Bandung', 'state' => 'Jawa Barat']),
], 'Bandung');
cek('wilayah eksplisit -> kandidat luar diterima', true, $bandung !== null && $bandung['luar_wilayah'] === true);

// (d) skor terlalu lemah (obrolan, bukan alamat) -> ditolak
$obrolan = G::pilih([
    $kandidat(-9.8466, 124.2817, 'Atap seng, dinding gedeg, lantai semen No. 124, Tema Tana', ['village' => 'Tema Tana']),
], 'indomart lantai 1');
cek('kecocokan lemah -> ditolak', null, $obrolan);

// (e) skor sepadan (selisih <= 2) -> yang TERDEKAT dipilih (kasus 'Bekasi':
//     poligon "Kab Bekasi" skor 6 @32,7 km vs kota "Bekasi" skor 4 @13,6 km)
$bekasi = G::pilih([
    $kandidat(-6.2028, 107.1649, 'Kab Bekasi, Jawa Barat, Indonesia', ['county' => 'Kabupaten Bekasi']),
    $kandidat(-6.2350, 106.9945, 'Bekasi, Jawa Barat, Indonesia', ['city' => 'Bekasi']),
], 'Bekasi');
cek('seri skor sepadan -> kandidat terdekat menang', 'Bekasi, Jawa Barat, Indonesia', $bekasi['display_name'] ?? '');

// (f) kueri kosong -> gagal dengan alasan yang jelas
$k = G::geocode('');
cek('alamat kosong -> ok=false', false, $k['ok']);
cek('alamat kosong -> alasan=alamat_kosong', 'alamat_kosong', $k['alasan']);

// ── 5. Uji lapangan (jaringan: Nominatim/Photon/OSRM) ───────────────────────
if (in_array('--live', $argv ?? [], true)) {
    echo "\n5. Uji lapangan (jarak = rute OSRM dari kantor, seperti calculate-shipping)\n";
    $daftar = ['Cibubur, Jakarta Timur', 'Cikarang', 'Bekasi', 'Depok', 'Tangerang',
               'Bandung', 'indomart lantai 1', ''];
    printf("  %-24s %-8s %-26s %-10s %-6s %s\n", 'alamat', 'jarak', 'kandidat terpilih', 'skor/akur', 'luar', 'status');
    foreach ($daftar as $alamat) {
        $r = G::geocode($alamat);
        if (empty($r['ok'])) {
            printf("  %-24s %-8s %-26s %-10s %-6s GAGAL (%s)\n", "'$alamat'", '-', '-', '-', '-', $r['alasan']);
            continue;
        }
        $jarak = jarakRuteOsrm($r['lat'], $r['lng']);
        printf("  %-24s %-8s %-26s %-10s %-6s OK\n", "'$alamat'", $jarak . ' km',
            mb_substr($r['nama'], 0, 25), $r['skor'] . '/' . $r['akurasi'],
            $r['luar_wilayah'] ? 'ya' : 'tidak');
    }
}

/** Jarak rute OSRM ke kantor (km); gagal -> Haversine x1,35 (sama seperti produksi). */
function jarakRuteOsrm(float $lat, float $lng): string
{
    $url = 'https://router.project-osrm.org/route/v1/driving/'
         . G::TOKO_LNG . ',' . G::TOKO_LAT . ';' . $lng . ',' . $lat . '?overview=false';
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5,
                            CURLOPT_USERAGENT => 'IskomShippingCalc/1.0']);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code === 200 && is_string($body)) {
        $j = json_decode($body, true);
        if (!empty($j['routes'][0]['distance'])) {
            return (string) round(((float) $j['routes'][0]['distance']) / 1000, 1);
        }
    }
    return (string) round(G::jarakKeToko($lat, $lng) * 1.35, 1) . ' (perkiraan)';
}

// ── Ringkasan ──────────────────────────────────────────────────────────────
echo "\n" . str_repeat('─', 60) . "\n";
if (empty($gagal)) {
    echo "SEMUA LULUS: {$lulus} pemeriksaan.\n";
    exit(0);
}
echo "GAGAL " . count($gagal) . " dari " . ($lulus + count($gagal)) . ":\n";
foreach ($gagal as $g) echo "  - {$g}\n";
exit(1);
