<?php
/**
 * tests/unit/bot_ambil_di_toko_test.php
 *
 * Arahan Owner 2 Nov 2026: kalau masa sewa lebih pendek dari minimal (21–28 km wajib
 * 2 minggu, 29–35 km wajib 1 bulan) bot WAJIB menawarkan ALTERNATIF ambil langsung di
 * toko (Gratis ongkir) — bukan cuma menolak "belum bisa kami antar".
 * Menggantikan uji SOP lama (larangan ambil di toko) yang sudah dibatalkan Owner.
 *
 * Yang diuji (semua berupa teks aturan yang dibaca otak bot):
 * 1. Prompt tier minimal masa sewa menawarkan alternatif ambil di toko.
 * 2. Sisa kalimat lama "wajib pengantaran / tidak bisa ambil di tempat" sudah hilang.
 * 3. Status jarak (locationToText) & pengetahuan ongkir memuat alternatif ambil di toko.
 * 4. Balasan siap-pakai (responJarakJenisSewaInti + ketentuanSewaJarak) menyebut ambil di toko.
 * 5. Daftar pilihan pengambilan tetap memuat "Ambil di toko: Gratis (Rp0)".
 * 6. Kata kunci alur selesai sewa (retrieval) tetap utuh.
 */

$fileBotWA = __DIR__ . '/../../app/Controllers/Erp/BotWA.php';
$botWaCode = file_get_contents($fileBotWA);

$total = 0;
$lulus = 0;
$gagal = 0;

function cek($nama, $kondisi, $pesanGagal = '') {
    global $total, $lulus, $gagal;
    $total++;
    if ($kondisi) {
        $lulus++;
        echo "  LULUS  $nama\n";
    } else {
        $gagal++;
        echo "  GAGAL  $nama: $pesanGagal\n";
    }
}

echo "=== 1. Prompt tier minimal masa sewa: tawarkan ambil di toko ===\n";
cek(
    "Prompt sistem tier 2 minggu & 1 bulan menyuruh TAWARKAN ambil di toko",
    substr_count($botWaCode, 'TAWARKAN ALTERNATIF ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur — Gratis ongkir') === 2,
    "Klausul 'TAWARKAN ALTERNATIF ambil langsung di toko' tidak ada di kedua tier"
);

cek(
    "Pengetahuan ongkir (buildFullKnowledge) juga menawarkan alternatif ambil di toko",
    substr_count($botWaCode, 'tawarkan ALTERNATIF ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur — Gratis ongkir') === 2,
    "Ketentuan 5/6 di buildFullKnowledge belum menawarkan ambil di toko"
);

cek(
    "Jarak di luar jangkauan pribadi: tawarkan opsi ambil di toko (bukan dilarang)",
    strpos($botWaCode, 'TAWARKAN opsi ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur (Gratis ongkir/Rp0)') !== false,
    "Prompt jarak > batas pribadi belum menawarkan ambil di toko"
);

echo "\n=== 2. Sisa larangan lama harus hilang ===\n";
foreach ([
    'tidak bisa ambil di tempat'                           => 'kalimat "tidak bisa ambil di tempat" masih ada',
    'wajib pengantaran dan TIDAK BISA'                     => 'kalimat "wajib pengantaran dan TIDAK BISA" masih ada',
    'JANGAN PERNAH menawarkan ambil langsung di toko'      => 'larangan menawarkan ambil di toko masih ada',
    'Sesuai SOP, untuk penyewa baru seluruh unit wajib'    => 'SOP lama wajib antar masih ada',
    'Penyewa baru TIDAK BISA / DILARANG mengambil unit'    => 'SOP larangan ambil di toko masih ada',
    'JANGAN tawarkan ambil langsung di toko'               => 'larangan menawarkan ambil di toko (status antar) masih ada',
] as $frasa => $pesan) {
    cek('Tidak ada frasa lama: "' . $frasa . '"', strpos($botWaCode, $frasa) === false, $pesan);
}

echo "\n=== 3. Status jarak & balasan siap-pakai ===\n";
cek(
    "Status antar tier 21–28 km: tawarkan ambil di toko",
    strpos($botWaCode, 'tawarkan ambil langsung di toko (gratis ongkir) atau sewa minimal 2 minggu') !== false,
    "Status antar tier 2 minggu belum menawarkan ambil di toko"
);

cek(
    "Status antar tier 29–35 km: tawarkan ambil di toko",
    strpos($botWaCode, 'tawarkan ambil langsung di toko (gratis ongkir) atau sewa minimal 1 bulan') !== false,
    "Status antar tier 1 bulan belum menawarkan ambil di toko"
);

cek(
    "Status jarak > batas pribadi: tawarkan ambil di toko",
    strpos($botWaCode, 'sampaikan permohonan maaf terus terang dan TAWARKAN opsi ambil langsung di toko kami (Gratis ongkir/Rp0)') !== false,
    "Status antar di luar jangkauan belum menawarkan ambil di toko"
);

cek(
    "Balasan siap-pakai tier 2 minggu menyebut ambil di toko",
    strpos($botWaCode, 'Kalau rencananya sewa lebih pendek dari 2 minggu, laptopnya tetap bisa kakak *ambil langsung di toko kami*') !== false,
    "Template responJarakJenisSewaInti tier 2 minggu belum menyebut ambil di toko"
);

cek(
    "Balasan siap-pakai tier 1 bulan menyebut ambil di toko",
    strpos($botWaCode, 'Kalau rencananya sewa lebih pendek dari 1 bulan, laptopnya tetap bisa kakak *ambil langsung di toko kami*') !== false,
    "Template responJarakJenisSewaInti tier 1 bulan belum menyebut ambil di toko"
);

cek(
    "Ketentuan singkat (ketentuanSewaJarak) menyertakan catatan ambil di toko",
    substr_count($botWaCode, 'laptopnya bisa diambil langsung di toko kami — Gratis ongkir') === 2,
    "ketentuanSewaJarak belum menyertakan catatan ambil di toko"
);

echo "\n=== 4. Daftar pilihan pengambilan tetap utuh ===\n";
cek(
    "Daftar ongkir memuat baris 'Ambil di toko: Gratis (Rp0)'",
    strpos($botWaCode, 'Ambil di toko: Gratis (Rp0)') !== false,
    "Baris ambil di toko hilang dari daftar ongkir"
);

cek(
    "Balasan jarak di luar jangkauan kurir tetap menawarkan ambil ke toko",
    strpos($botWaCode, 'Namun kakak tetap bisa menyewa dengan memilih opsi *ambil langsung ke toko kami*') !== false,
    "Balasan di luar jangkauan kurir tidak menawarkan ambil ke toko"
);

echo "\n=== 5. Pengecualian alur selesai sewa (retrieval) tetap utuh ===\n";
cek(
    "Kata kunci retrieval selesai sewa tetap ada",
    strpos($botWaCode, "\$retrievalKeywords = ['ambil', 'jemput', 'kembalikan', 'kembali', 'selesai'];") !== false,
    "Array retrievalKeywords berubah"
);

cek(
    "Penyaring ambil sendiri/di toko pada blok retrieval tetap ada",
    strpos($botWaCode, "strpos(\$textLower, 'ambil di toko') === false") !== false,
    "Penyaring ambil di toko hilang dari retrieval"
);

echo "\n------------------------------------------------------------\n";
echo "HASIL: $lulus lulus, $gagal gagal (total $total pengujian)\n";

if ($gagal > 0) {
    exit(1);
}
exit(0);
