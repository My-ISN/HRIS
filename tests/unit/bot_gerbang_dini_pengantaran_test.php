<?php
/**
 * UJI GERBANG DINI PENGANTARAN — celah "alamat + niat jadwal" ditutup.
 *
 *     php tests/unit/bot_gerbang_dini_pengantaran_test.php
 * Keluar dengan kode 0 kalau semua lulus, 1 kalau ada yang gagal.
 *
 * Yang dibuktikan:
 *   1. BENTUK kode: gerbang dini benar-benar berada SEBELUM blok alamat/geocode
 *      dan SEBELUM blok retrieval di app/Controllers/Erp/BotWA.php.
 *   2. Gerbang dini hanya memakai BotHandoffAntrean::alasanJadwalPengantaran()
 *      (niat jadwal) — bukan alasanPengantaran() yang lebih luas.
 *   3. TIGA kalimat GABUNGAN alamat lengkap + niat jadwal: dulu pasti direbut
 *      blok alamat (looksLikeFullAddress() = true — fungsi produksi yang sama
 *      diekstrak dari BotWA.php), sekarang dialihkan sejak pesan PERTAMA.
 *   4. SATU alamat MURNI: tetap jalur ongkir lama (gerbang dini TIDAK mengklaim).
 *   5. Niat "ambil/jemput setelah sewa selesai" TIDAK tercuri dari blok retrieval
 *      lama.
 */

require_once __DIR__ . '/../../app/Libraries/BotHandoffAntrean.php';

use App\Libraries\BotHandoffAntrean;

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

$berkasBot = __DIR__ . '/../../app/Controllers/Erp/BotWA.php';

/** Nomor baris (1-basis) baris pertama yang memuat penanda; 0 = tidak ada. */
function barisPenanda(string $berkas, string $penanda): int
{
    foreach (file($berkas, FILE_IGNORE_NEW_LINES) as $i => $baris) {
        if (strpos($baris, $penanda) !== false) {
            return $i + 1;
        }
    }

    return 0;
}

/** Ambil teks sebuah fungsi top-level dari BotWA.php agar diuji APA ADANYA. */
function ekstrakFungsi(string $berkas, string $nama): string
{
    $src = (string) file_get_contents($berkas);
    $pos = strpos($src, "function {$nama}(");
    if ($pos === false) {
        throw new RuntimeException("fungsi {$nama}() tidak ditemukan di {$berkas}");
    }
    $akhir = strpos($src, "\n}\n", $pos);
    if ($akhir === false) {
        throw new RuntimeException("penutup fungsi {$nama}() tidak ditemukan");
    }

    return substr($src, $pos, $akhir - $pos + 3);
}

echo "1. Bentuk kode: urutan gerbang di BotWA.php\n";
$barisDini      = barisPenanda($berkasBot, 'GERBANG DINI PENGANTARAN ADDRESS-BLOCK');
$barisAlamat    = barisPenanda($berkasBot, '// -- Handle alamat TEKS baru -- geocode, lalu minta konfirmasi --');
$barisKonfirmasi = barisPenanda($berkasBot, '// -- Handle KONFIRMASI alamat teks yang baru di-geocode --');
$barisRetrieval = barisPenanda($berkasBot, 'Handle jika sewa selesai & minta diambil/dijemput');
$barisAkhir     = barisPenanda($berkasBot, 'GERBANG AKHIR — yang ini');

cek('gerbang dini ada di BotWA.php', true, $barisDini > 0);
cek('blok alamat/geocode lama masih ada', true, $barisAlamat > 0);
cek('blok retrieval lama masih ada', true, $barisRetrieval > 0);
cek('gerbang akhir (sebelum AI) masih ada', true, $barisAkhir > 0);
cek('gerbang dini SEBELUM gerbang konfirmasi alamat', true, $barisDini < $barisKonfirmasi);
cek('gerbang dini SEBELUM blok alamat/geocode', true, $barisDini < $barisAlamat);
cek('gerbang dini SEBELUM blok retrieval (karena itu ada pengecualiannya)', true, $barisDini < $barisRetrieval);
cek('urutan lama tetap: alamat < retrieval < gerbang akhir', true,
    $barisAlamat < $barisRetrieval && $barisRetrieval < $barisAkhir);

// Isi blok gerbang dini (dari penanda sampai baris penutup `}` di kolom 0).
$isiDini = implode("\n", array_slice(file($berkasBot, FILE_IGNORE_NEW_LINES), $barisDini - 1, 35));
cek('gerbang dini memakai alasanJadwalPengantaran()', true, strpos($isiDini, 'alasanJadwalPengantaran(') !== false);
cek('gerbang dini TIDAK memakai alasanPengantaran() yang lebih luas', false, strpos($isiDini, 'alasanPengantaran(') !== false);
cek('gerbang dini memakai jalur admin yang sama (alihkanPengantaranKeAdmin)', true, strpos($isiDini, 'alihkanPengantaranKeAdmin(') !== false);

echo "\n2. Pengenalan NIAT JADWAL vs ALAMAT MURNI (kalimat campuran)\n";
// looksLikeFullAddress() diuji APA ADANYA — diekstrak dari BotWA.php.
eval(ekstrakFungsi($berkasBot, 'looksLikeFullAddress'));

$campuran = [
    'kapan antar ke alamat saya? alamat saya di Jl Melati Raya No. 10, Bekasi',
    'bisa diantar hari ini ke Jl Melati Raya No. 10, Bekasi? saya tunggu ya kak',
    'alamat saya di Jl Melati Raya No. 10, Bekasi, tolong diantar jam 08.30 pagi',
];
foreach ($campuran as $pesan) {
    cek('DULU direbut blok alamat: "' . mb_substr($pesan, 0, 38) . '…"', true, looksLikeFullAddress($pesan));
    cek('SEKARANG dialihkan gerbang dini', true, BotHandoffAntrean::alasanJadwalPengantaran($pesan) !== null);
}

echo "\n3. Alamat MURNI tanpa niat jadwal → jalur ongkir lama TIDAK berubah\n";
$alamatMurni = [
    'alamat saya di Jl Melati Raya No. 10, Bekasi',
    'domisili saya Jl. Cempaka Putih No. 5 RT 02 RW 03, Jakarta Pusat',
];
foreach ($alamatMurni as $pesan) {
    cek('tetap alamat penuh: "' . mb_substr($pesan, 0, 38) . '…"', true, looksLikeFullAddress($pesan));
    cek('gerbang dini TIDAK mengklaimnya', false, BotHandoffAntrean::alasanJadwalPengantaran($pesan) !== null);
}

echo "\n4. Niat ambil/jemput setelah sewa selesai tetap milik blok retrieval lama\n";
$retrieval = [
    'sewa saya sudah selesai, tolong dijemput laptopnya',
    'mau diambil unitnya hari ini bisa?',
    'laptopnya tolong diambil ya kak, kontraknya habis',
    'selesai sewa, minta dijemput',
];
foreach ($retrieval as $pesan) {
    cek('tidak diklaim gerbang dini: "' . mb_substr($pesan, 0, 34) . '…"', false,
        BotHandoffAntrean::alasanJadwalPengantaran($pesan) !== null);
}

echo "\n5. Niat jadwal tanpa alamat lengkap → tetap diklaim gerbang dini\n";
$jadwal = [
    'Kak, laptopnya bisa diantar besok jam 08.30 pagi? Anak saya harus sudah di sekolah jam 9.' => 'antar/jemput',
    'barangnya harus sudah sampai di kantor saya paling lambat jam 8 pagi, buat meeting'        => 'batas waktu kedatangan',
];
foreach ($jadwal as $pesan => $label) {
    cek('label niat jadwal: ' . $label, $label, BotHandoffAntrean::alasanJadwalPengantaran($pesan));
}

echo "\n6. Pertanyaan alamat TOKO kita tetap bukan urusan pengantaran\n";
foreach ([
    'alamat toko istana komputer dimana ya kak?',
    'kapan buka tokonya?',
    'alamat kantor kita di jakarta mana?',
] as $pesan) {
    cek('dikecualikan: "' . mb_substr($pesan, 0, 34) . '"', null, BotHandoffAntrean::alasanJadwalPengantaran($pesan));
}

echo "\n" . str_repeat('-', 60) . "\n";
echo "LULUS: {$lulus}" . (empty($gagal) ? '  |  GAGAL: 0' : '  |  GAGAL: ' . count($gagal)) . "\n";
if (!empty($gagal)) {
    echo 'Yang gagal: ' . implode('; ', $gagal) . "\n";
    exit(1);
}
exit(0);
