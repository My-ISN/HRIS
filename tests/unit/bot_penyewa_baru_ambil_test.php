<?php
/**
 * tests/unit/bot_penyewa_baru_ambil_test.php
 *
 * Menguji kepatuhan SOP bahwa penyewa baru WAJIB pengantaran dan TIDAK BISA ambil di tempat/toko:
 * 1. System prompt AI menegaskan larangan ambil di toko bagi penyewa baru.
 * 2. Status jarak > 35 km melarang menawarkan opsi ambil langsung di toko.
 * 3. Fallback balasan jarak di luar jangkauan menolak dengan sopan tanpa menyuruh ambil ke toko.
 * 4. Pengecekan sewa selesai minta diambil tetap berfungsi normal (tidak rusak).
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

echo "=== 1. Pagar System Prompt di BotWA.php ===\n";
cek(
    "Ada larangan tegas ambil di toko untuk penyewa baru",
    strpos($botWaCode, 'Penyewa baru TIDAK BISA / DILARANG mengambil unit di toko/tempat') !== false,
    "Tidak menemukan klausul larangan ambil di toko"
);

cek(
    "Ada larangan menawarkan ambil di toko jika pelanggan bertanya",
    strpos($botWaCode, 'JANGAN PERNAH menawarkan atau menyuruh calon penyewa baru datang mengambil unit di toko') !== false,
    "Tidak menemukan instruksi larangan menyuruh ambil di toko"
);

cek(
    "Instruksi jawaban sopan saat pelanggan tanya ambil di toko",
    strpos($botWaCode, 'Jawab sopan dan tegas bahwa untuk penyewa baru belum bisa ambil di tempat/toko') !== false,
    "Tidak menemukan panduan jawaban ketika ditanya ambil sendiri"
);

echo "\n=== 2. Pagar Jarak > 35 km (Di Luar Jangkauan) ===\n";
cek(
    "Prompt jarak > 35 km melarang tawarkan ambil di toko",
    strpos($botWaCode, 'JANGAN PERNAH menawarkan ambil langsung di toko (karena untuk penyewa baru WAJIB pengantaran dan TIDAK BISA ambil di tempat)') !== false,
    "Klausul prompt jarak > 35 km belum diperbarui"
);

cek(
    "Status lokasi pengantaran tidak menyarankan ambil di toko",
    strpos($botWaCode, 'sampaikan permohonan maaf terus terang dan JANGAN tawarkan ambil langsung di toko') !== false,
    "Status antar jarak melebihi batas masih menyarankan ambil di toko"
);

cek(
    "Klausul lama 'Tawarkan opsi untuk ambil langsung di toko' SUDAH HILANG",
    strpos($botWaCode, 'Tawarkan opsi untuk ambil langsung di toko') === false,
    "Klausul lama masih ditemukan di kode"
);

echo "\n=== 3. Helper responJarakJenisSewaInti & responJarakJenisBelumDiketahuiInti ===\n";
cek(
    "Fallback balasan jenis sewa menegaskan penyewa baru wajib pengantaran",
    strpos($botWaCode, 'Sesuai SOP, untuk penyewa baru seluruh unit wajib diantar langsung oleh kurir ke alamat domisili untuk verifikasi dan belum bisa ambil sendiri ke toko') !== false,
    "Teks responJarakJenisSewaInti belum memuat penegasan penyewa baru wajib pengantaran"
);

cek(
    "Fallback jarak belum diketahui menegaskan penyewa baru wajib pengantaran",
    strpos($botWaCode, 'Sesuai SOP, untuk penyewa baru seluruh unit wajib diantar oleh tim kurir ke alamat domisili untuk verifikasi, sehingga saat ini belum bisa ambil langsung di tempat') !== false,
    "Teks responJarakJenisBelumDiketahuiInti belum memuat penegasan penyewa baru wajib pengantaran"
);

echo "\n=== 4. Pengecualian Alur Selesai Sewa (Retrival) Tetap Utuh ===\n";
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
