<?php
/**
 * UJI LOGIKA — pembulatan jarak untuk memilih tier ongkir (repo HRIS).
 *
 * Tanpa PHPUnit, tanpa database, tanpa jaringan:
 *     php tests/unit/ongkir_pembulatan_test.php
 * Keluar 0 kalau lulus, 1 kalau ada yang gagal.
 *
 * Aturan Owner (15 Okt 2026): "20,9 masih ke hitung 20 km" — jarak dibulatkan KE
 * BAWAH ke bilangan bulat km SEBELUM mencocokkan tier ongkir.
 *
 * Kasus produksi yang diperbaiki (bukti endpoint produksi 15 Okt 2026,
 * rental-public/calculate-shipping):
 *   ?address=Depok  -> 20,6 km: SEBELUM tier 421 '29 - 35 km' + luar_jangkauan=true
 *                     + tarif cadangan 45000/90000 (padahal tier 1-20 km = 25000/50000).
 *   ?lat=-6.498736&lng=106.844161 -> 28,9 km: SEBELUM ikut jatuh ke luar jangkauan
 *                     (lubang 28,9 > 28 dan < 29); SESUDAH tier 364 '21 - 28 km'.
 *   Titik 35,9 km: SEBELUM luar jangkauan; SESUDAH tier 421 '29 - 35 km'.
 *   Titik 36,0 km / Cikarang 37,1 km / Tangerang 39,0 km: TETAP luar jangkauan.
 *
 * Rentang + tarif di bawah diambil apa adanya dari jawaban produksi (tabel Biaya
 * Kirim Owner): 363 '1 - 20 km' 25000/50000 | 364 '21 - 28 km' 35000/70000 |
 * 421 '29 - 35 km' 45000/90000. Uji ini tidak pernah mengubahnya.
 */

require_once __DIR__ . '/../../app/Libraries/OngkirTier.php';

use App\Libraries\OngkirTier as T;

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

/** Tier sesuai tabel Biaya Kirim Owner (angka dari jawaban produksi, tidak diubah). */
$tiers = [
    ['constants_id' => 363, 'category_name' => '1 - 20 km',  'min_km' => 1,  'max_km' => 20, 'field_one' => '25000', 'field_two' => '50000'],
    ['constants_id' => 364, 'category_name' => '21 - 28 km', 'min_km' => 21, 'max_km' => 28, 'field_one' => '35000', 'field_two' => '70000'],
    ['constants_id' => 421, 'category_name' => '29 - 35 km', 'min_km' => 29, 'max_km' => 35, 'field_one' => '45000', 'field_two' => '90000'],
];

// ── 1. Pembulatan ke bawah ──────────────────────────────────────────────────
echo "1. Jarak untuk memilih tier = dibulatkan ke bawah\n";
cek('20,6 -> 20', 20, T::jarakTier(20.6));
cek('20,9 -> 20', 20, T::jarakTier(20.9));
cek('21,0 -> 21', 21, T::jarakTier(21.0));
cek('21,9 -> 21', 21, T::jarakTier(21.9));
cek('28,9 -> 28', 28, T::jarakTier(28.9));
cek('35,9 -> 35', 35, T::jarakTier(35.9));
cek('36,0 -> 36', 36, T::jarakTier(36.0));
cek('0,4 -> 0',    0, T::jarakTier(0.4));
cek('angka bulat tidak bergeser (20,0)', 20, T::jarakTier(20.0));

// ── 2. Pencocokan tier ─────────────────────────────────────────────────────
echo "\n2. Pencocokan tier (id + di luar jangkauan)\n";
$kasus = [
    // jarak,  harap tier_id, harap luar jangkauan, keterangan
    [0.4,   363, false, 'di bawah tier pertama tetap tier pertama'],
    [19.5,  363, false, 'Bekasi'],
    [20.0,  363, false, 'titik 20,0 km (batas atas tier 1-20)'],
    [20.6,  363, false, 'Depok — dulu 421 + luar jangkauan'],
    [20.9,  363, false, 'aturan Owner: 20,9 masih 20 km'],
    [21.0,  364, false, 'titik 21,0 km'],
    [21.9,  364, false, 'ujung bawah tier 21-28'],
    [22.0,  364, false, 'titik 22,0 km'],
    [28.0,  364, false, 'batas atas tier 21-28'],
    [28.9,  364, false, 'dulu jatuh ke luar jangkauan (lubang 28,9)'],
    [29.0,  421, false, 'titik 29,0 km'],
    [35.0,  421, false, 'batas atas tier 29-35'],
    [35.9,  421, false, 'dulu luar jangkauan'],
    [36.0,  421, true,  'titik 36,0 km — benar-benar di luar jangkauan'],
    [37.1,  421, true,  'Cikarang tetap luar jangkauan'],
    [39.0,  421, true,  'Tangerang tetap luar jangkauan'],
];
foreach ($kasus as [$km, $tid, $luar, $ket]) {
    $r = T::cocok($tiers, $km);
    $dapatId   = isset($r['tier']['constants_id']) ? (int) $r['tier']['constants_id'] : null;
    $dapatLuar = (bool) $r['out_of_range'];
    cek(sprintf('%5.1f km -> tier %s, luar=%s (%s)', $km, $tid, $luar ? 'ya' : 'tidak', $ket),
        [$tid, $luar], [$dapatId, $dapatLuar]);
}

// ── 3. Nominal tarif tidak berubah untuk tier yang sama ────────────────────
echo "\n3. Nominal tarif per tier (tidak boleh berubah oleh pembulatan)\n";
$harapTarif = [363 => [25000, 50000], 364 => [35000, 70000], 421 => [45000, 90000]];
foreach ([20.6, 20.9, 21.9, 28.9, 35.9] as $km) {
    $t = T::cocok($tiers, $km)['tier'];
    $id = (int) $t['constants_id'];
    cek(sprintf('%.1f km: tier %d tarif %d/%d', $km, $id, $harapTarif[$id][0], $harapTarif[$id][1]),
        $harapTarif[$id], [(int) $t['field_one'], (int) $t['field_two']]);
}

// ── 4. Kedua jalur memakai logika yang SAMA ────────────────────────────────
echo "\n4. Form publik & bot WA memakai satu logika (OngkirTier)\n";
$akar      = __DIR__ . '/../..';
$pub       = file_get_contents($akar . '/app/Controllers/Erp/RentalPublic.php');
$bot       = file_get_contents($akar . '/app/Controllers/Erp/BotWA.php');
cek('RentalPublic memakai OngkirTier::cocok', true, str_contains($pub, 'OngkirTier::cocok'));
cek('BotWA memakai OngkirTier::cocok',        true, str_contains($bot, 'OngkirTier::cocok'));
cek('BotWA memakai OngkirTier::jarakTier',    true, str_contains($bot, 'OngkirTier::jarakTier'));

// Penjaga: tidak boleh ada perbandingan jarak MENTAH ke batas tier lagi.
$mentah = [];
foreach (['RentalPublic.php' => $pub, 'BotWA.php' => $bot] as $nama => $isi) {
    foreach (explode("\n", $isi) as $no => $baris) {
        if (preg_match('/\$jarak\s*(<=|>=|<|>)\s*\$batas/', $baris)
            || preg_match('/\$jarak\s*(<=|>=|<|>)\s*\$jarakTier/', $baris)
            || preg_match('/\$distance\s*(<=|>=|<|>)\s*\(float\)\(\$first/', $baris)) {
            $mentah[] = "{$nama}:" . ($no + 1);
        }
    }
}
cek('tidak ada perbandingan jarak mentah ke batas tier', [], $mentah);

// ── 5. Tampilan ke pelanggan = bilangan bulat hasil pembulatan ke bawah ────
echo "\n5. Teks jarak yang DILIHAT pelanggan (Owner: \"dibulatkan saja 20 km\")\n";
$tampilKasus = [
    // jarak, harap teks,     keterangan
    [20.6, '20 km', 'Depok (rute 20,6 km) — dulu ditampilkan 20.6 km'],
    [20.9, '20 km', 'aturan Owner: 20,9 masih 20 km'],
    [21.0, '21 km', 'tepat batas bawah tier 21-28'],
    [28.9, '28 km', 'batas atas tier 21-28'],
    [35.9, '35 km', 'batas atas tier 29-35'],
    [37.1, '37 km', 'Cikarang — tetap di luar jangkauan, teks 37 km'],
    [20.0, '20 km', 'angka bulat tidak bergeser'],
];
foreach ($tampilKasus as [$km, $harap, $ket]) {
    cek(sprintf('teksTampil(%.1f) = %s (%s)', $km, $harap, $ket), $harap, T::teksTampil($km));
}
// Tepi: jarak SAH di bawah 1 km tidak boleh berbunyi "0 km" (selama ini artinya
// koordinat tak terbaca), jadi dipakai 1 desimal — bukan pembulatan ke atas.
cek('teksTampil(0,4) = "0.4 km" (bukan "0 km")', '0.4 km', T::teksTampil(0.4));

// Angka yang DITAMPILKAN harus sama dengan angka yang dipakai memilih tier.
$tampilBeda = [];
foreach ([20.6, 20.9, 21.0, 21.9, 28.9, 35.9, 37.1] as $km) {
    if (T::teksTampil($km) !== T::jarakTier($km) . ' km') $tampilBeda[] = (string) $km;
}
cek('teks tampil == angka pemilihan tier (semua kasus)', [], $tampilBeda);

// ── 6. Jalur tampilan sudah memakai jarak bulat (penjaga regresi) ──────────
echo "\n6. Teks ke pelanggan tidak lagi memakai desimal\n";
$form = file_get_contents($akar . '/app/Views/public/rental_form.php');
$erp  = file_get_contents($akar . '/app/Views/erp/rent_plan/create_rental.php');

cek('calculate-shipping mengirim kolom jarak_tampil',      true, (bool) preg_match("/'jarak_tampil'\s*=>/", $pub));
cek('calculate-shipping mengirim kolom jarak_tampil_teks', true, (bool) preg_match("/'jarak_tampil_teks'\s*=>/", $pub));
cek('distance_km TETAP ada di respons (pemakai lama tak rusak)', true, (bool) preg_match("/'distance_km'\s*=>\s*\\\$distance/", $pub));
cek('RentalPublic memakai OngkirTier::teksTampil',         true, str_contains($pub, 'OngkirTier::teksTampil'));
cek('RentalPublic mencatat presisi 1 desimal ke log',      true, str_contains($pub, 'jarak presisi='));
cek('BotWA punya pembungkus jarakTampilTeks()',            true, str_contains($bot, 'function jarakTampilTeks('));
cek('BotWA memakai OngkirTier::teksTampil',                true, str_contains($bot, 'OngkirTier::teksTampil'));
cek('BotWA mencatat presisi 1 desimal ke log',             true, str_contains($bot, 'jarak presisi='));
cek('BotWA tidak lagi menyusun teks jarak 1 desimal',      false, (bool) preg_match('/\$jarakTeks\s*=\s*number_format\(/', $bot));
cek('form publik tidak lagi menampilkan desimal ke pelanggan', false, str_contains($form, '${data.distance_km} km'));
cek('form ERP tidak lagi menampilkan desimal ke pelanggan',    false, str_contains($erp, '${res.distance_km} km'));
cek('form publik memakai jarak_tampil_teks',                true, str_contains($form, 'data.jarak_tampil_teks'));
cek('form ERP memakai jarak_tampil_teks',                   true, str_contains($erp, 'res.jarak_tampil_teks'));

// ── Ringkasan ──────────────────────────────────────────────────────────────
echo "\n" . str_repeat('─', 60) . "\n";
if (empty($gagal)) {
    echo "SEMUA LULUS: {$lulus} pemeriksaan.\n";
    exit(0);
}
echo "GAGAL " . count($gagal) . " dari " . ($lulus + count($gagal)) . ":\n";
foreach ($gagal as $g) echo "  - {$g}\n";
exit(1);
