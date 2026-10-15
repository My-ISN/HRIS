<?php
/**
 * DRY-RUN: ke gerbang mana pesan pengantaran pergi? (tanpa basis data, tanpa kirim WA)
 *
 *     php tools/uji-gerbang-dini-pengantaran.php
 *
 * Membuktikan celah yang ditutup 15 Okt 2026: pesan yang MENGGABUNGKAN alamat
 * lengkap + niat jadwal dulu direbut blok alamat/geocode ("Kami deteksi lokasi
 * kakak di sekitar…") dan baru dialihkan ke admin pada pesan berikutnya.
 * Sekarang gerbang dini (di atas blok alamat) mengalihkannya sejak PESAN PERTAMA,
 * sementara ALAMAT MURNI tetap jalur ongkir lama.
 *
 * Fungsi penilai yang dipakai di sini adalah fungsi PRODUKSI yang diekstrak
 * dari app/Controllers/Erp/BotWA.php (looksLikeFullAddress) dan dari
 * app/Libraries/BotHandoffAntrean.php (alasanJadwalPengantaran) — bukan salinan.
 */

require_once __DIR__ . '/../app/Libraries/BotHandoffAntrean.php';

use App\Libraries\BotHandoffAntrean;

$berkasBot = __DIR__ . '/../app/Controllers/Erp/BotWA.php';

function barisPenanda(string $berkas, string $penanda): int
{
    foreach (file($berkas, FILE_IGNORE_NEW_LINES) as $i => $baris) {
        if (strpos($baris, $penanda) !== false) {
            return $i + 1;
        }
    }

    return 0;
}

function ekstrakFungsi(string $berkas, string $nama): string
{
    $src = (string) file_get_contents($berkas);
    $pos = strpos($src, "function {$nama}(");
    $akhir = strpos($src, "\n}\n", $pos);

    return substr($src, $pos, $akhir - $pos + 3);
}

eval(ekstrakFungsi($berkasBot, 'looksLikeFullAddress'));

$b = [
    'gerbang DINI (niat jadwal)'          => barisPenanda($berkasBot, 'GERBANG DINI PENGANTARAN ADDRESS-BLOCK'),
    'gerbang KONFIRMASI alamat'           => barisPenanda($berkasBot, '// -- Handle KONFIRMASI alamat teks yang baru di-geocode --'),
    'blok ALAMAT/geocode lama'            => barisPenanda($berkasBot, '// -- Handle alamat TEKS baru -- geocode, lalu minta konfirmasi --'),
    'blok RETRIEVAL (ambil/jemput)'       => barisPenanda($berkasBot, 'Handle jika sewa selesai & minta diambil/dijemput'),
    'gerbang AKHIR (sebelum AI)'          => barisPenanda($berkasBot, 'GERBANG AKHIR — yang ini'),
];

echo "URUTAN GERBANG di app/Controllers/Erp/BotWA.php\n";
$urut = $b;
asort($urut);
$n = 1;
foreach ($urut as $nama => $baris) {
    printf("  %d. baris %-5d %s\n", $n++, $baris, $nama);
}
$okUrut = $b['gerbang DINI (niat jadwal)'] < $b['blok ALAMAT/geocode lama']
    && $b['blok ALAMAT/geocode lama'] < $b['blok RETRIEVAL (ambil/jemput)']
    && $b['blok RETRIEVAL (ambil/jemput)'] < $b['gerbang AKHIR (sebelum AI)'];
echo '  → gerbang dini sebelum blok alamat: ' . ($okUrut ? 'YA' : 'TIDAK') . "\n\n";

$kasus = [
    ['CAMPURAN 1 (contoh Owner)', 'kapan antar ke alamat saya? alamat saya di Jl Melati Raya No. 10, Bekasi', 'admin sejak pesan pertama'],
    ['CAMPURAN 2', 'bisa diantar hari ini ke Jl Melati Raya No. 10, Bekasi? saya tunggu ya kak', 'admin sejak pesan pertama'],
    ['CAMPURAN 3', 'alamat saya di Jl Melati Raya No. 10, Bekasi, tolong diantar jam 08.30 pagi', 'admin sejak pesan pertama'],
    ['ALAMAT MURNI', 'alamat saya di Jl Melati Raya No. 10, Bekasi', 'jalur ongkir lama (TIDAK berubah)'],
    ['ALAMAT MURNI + no.', 'domisili saya Jl. Cempaka Putih No. 5 RT 02 RW 03, Jakarta Pusat', 'jalur ongkir lama (TIDAK berubah)'],
    ['RETRIEVAL', 'sewa saya sudah selesai, tolong dijemput laptopnya', 'blok retrieval lama (TIDAK berubah)'],
    ['JADWAL tanpa alamat', 'Kak, laptopnya bisa diantar besok jam 08.30 pagi?', 'admin (gerbang dini)'],
    ['ALAMAT TOKO', 'alamat toko istana komputer dimana ya kak?', 'jalur lokasi/toko biasa'],
];

echo "PENILAIAN PER PESAN\n";
$lebar = 46;
printf("  %-{$lebar}s %-14s %-12s %s\n", 'PESAN', 'niatJadwal', 'alamatPenuh', 'JALUR SEKARANG');
echo '  ' . str_repeat('-', 110) . "\n";
$hasil = [];
foreach ($kasus as [$label, $pesan, $harap]) {
    $jadwal = BotHandoffAntrean::alasanJadwalPengantaran($pesan);
    $alamat = looksLikeFullAddress($pesan);
    $jalur = $jadwal !== null
        ? 'GERBANG DINI → admin (sejak pesan pertama)'
        : ($alamat ? 'blok alamat/geocode lama → jalur ongkir' : 'gerbang lanjutan/AI (tak berubah)');
    printf("  %-{$lebar}s %-14s %-12s %s\n",
        mb_substr($label . ': ' . $pesan, 0, $lebar),
        $jadwal === null ? '-' : $jadwal,
        $alamat ? 'ya' : 'tidak',
        $jalur);
    $hasil[] = [$label, $jadwal, $alamat, $harap, $jalur];
}

echo "\nKESIMPULAN\n";
$campuranJadi = 0;
foreach ($hasil as [$label, $jadwal, $alamat, $harap, $jalur]) {
    if (strpos($label, 'CAMPURAN') === 0) {
        $benar = $jadwal !== null && $alamat === true;
        $campuranJadi += $benar ? 1 : 0;
        printf("  %-14s dulu=blok alamat/geocode, sekarang=%s → %s\n",
            $label, $jadwal ?? '-', $benar ? 'BENAR (dialihkan sejak pesan pertama)' : 'SALAH');
    }
    if (strpos($label, 'ALAMAT MURNI') === 0) {
        printf("  %-14s niatJadwal=%s → %s\n", $label, $jadwal ?? '-',
            $jadwal === null ? 'BENAR (tetap jalur ongkir lama)' : 'SALAH (tercuri!)');
    }
    if ($label === 'RETRIEVAL') {
        printf("  %-14s niatJadwal=%s → %s\n", $label, $jadwal ?? '-',
            $jadwal === null ? 'BENAR (tetap blok retrieval lama)' : 'SALAH (tercuri!)');
    }
}

$gagal = 0;
if ($campuranJadi !== 3) { $gagal++; echo "  GAGAL: kalimat campuran yang dialihkan = {$campuranJadi}, harusnya 3\n"; }
if (!$okUrut) { $gagal++; echo "  GAGAL: urutan gerbang tidak sesuai\n"; }

echo "\nHASIL: " . ($gagal === 0 ? 'SEMUA BENAR' : "{$gagal} MASALAH") . "\n";
exit($gagal === 0 ? 0 : 1);
