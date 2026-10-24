<?php

/**
 * Uji pagar ketat penolakan nego harga dan pengecualian handoff pengantaran
 * (kasus nyata 24 Okt 2026: "Ga bs ka 100rb yg i3 udah anter jmpt?").
 *
 * Jalankan: php tests/unit/bot_nego_harga_test.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../app/Libraries/BotHandoffAntrean.php';

use App\Libraries\BotHandoffAntrean;

$lulus = 0;
$gagal = 0;

function cek(string $label, $harapan, $kenyataan): void
{
    global $lulus, $gagal;
    if ($harapan === $kenyataan) {
        $lulus++;
        echo "  LULUS  {$label}\n";
    } else {
        $gagal++;
        $exp = var_export($harapan, true);
        $act = var_export($kenyataan, true);
        echo "  GAGAL  {$label} (harapan: {$exp}, didapat: {$act})\n";
    }
}

echo "1. Deteksi Pesan Nego / Tawar Menawar (isNego)\n";

$kasusNego = [
    // Kasus nyata komplain Owner 24 Okt 2026
    "Ga bs ka 100rb yg i3 udah anter jmpt?" => true,
    "ga bs ka 100rb" => true,
    "ga bisa 100rb kak?" => true,
    "gak bs 100rb ya" => true,
    "nggak bisa 100rb?" => true,
    "bisa kurang gak ya?" => true,
    "boleh nego gak?" => true,
    "bisa di nego?" => true,
    "harganya bisa nego?" => true,
    "bisa ditawar?" => true,
    "harga pasnya berapa?" => true,
    "harga nett berapa ya?" => true,
    "kurang dikit bisa gak?" => true,
    "kurangin dong kak harganya" => true,
    "100rb dapet ga kak buat 2 hari?" => true,
    "100rb boleh gak mas?" => true,
    "bisa 100rb udah sama ongkir?" => true,
    "bisa gratis ongkir gak?" => true,
    "bisa free ongkir?" => true,
    "minta potongan harga dong" => true,
    "ga bisa 50rb aja kak?" => true,
    "boleh kurangin dikit?" => true,
    "antar jemput bisa free?" => true,
    "ongkirnya bisa kurang?" => true,
];

foreach ($kasusNego as $teks => $harapan) {
    cek("Deteksi nego: \"{$teks}\"", $harapan, BotHandoffAntrean::isNego($teks));
}

echo "\n2. Pagar Ketat: Pesan Non-Nego TIDAK Terkena (isNego = false)\n";

$kasusBukanNego = [
    "Kak, laptopnya bisa diantar besok jam 08.30 pagi? Anak saya harus sudah di sekolah jam 9." => false,
    "kapan antar ke alamat saya? alamat saya di Jl Melati Raya No. 10, Bekasi" => false,
    "barangnya harus sudah sampai di kantor saya paling lambat jam 8 pagi, buat meeting" => false,
    "harga sewa laptop i5 berapa kak?" => false,
    "ongkir ke bekasi berapa ya?" => false,
    "alamat toko istana komputer dimana ya kak?" => false,
    "bisa bayar di tempat?" => false,
    "mau perpanjang sewa 1 bulan" => false,
    "sewa saya sudah selesai, tolong dijemput laptopnya" => false,
    "saya mau sewa laptop core i3" => false,
    "unit core i3 ready gak kak?" => false,
    "alamat saya jl melati no 100 rt 01" => false,
    "apakah ada promo atau diskon?" => false,
    "info promo bisa dicek dimana?" => false,
    "saya sudah transfer uang sewa" => false,
    "jam 10 bisa diantar?" => false,
    "bisa sewa 3 hari?" => false,
    "saya mau sewa 100 unit untuk kantor" => false,
    "bisa kirim 2 laptop?" => false,
    "bisa sewa bulanan?" => false,
    "kalau 2 hari berapa ya kak?" => false,
    "bisa jemput laptop hari ini?" => false,
    "ongkir ke cililitan berapa?" => false,
    "bisa sewa 1 hari?" => false,
    "unit i3 ready?" => false,
];

foreach ($kasusBukanNego as $teks => $harapan) {
    cek("Non-nego aman: \"{$teks}\"", $harapan, BotHandoffAntrean::isNego($teks));
}

echo "\n3. Pagar Pengantaran: Pesan Nego DITOLAK dari Handoff Antrean\n";

// Kasus nyata yang sebelumnya keliru masuk ke handoff pengantaran
$pesanNyata = "Ga bs ka 100rb yg i3 udah anter jmpt?";
cek("Kasus nyata '{$pesanNyata}' BUKAN alasanJadwalPengantaran", null, BotHandoffAntrean::alasanJadwalPengantaran($pesanNyata));
cek("Kasus nyata '{$pesanNyata}' BUKAN alasanPengantaran", null, BotHandoffAntrean::alasanPengantaran($pesanNyata));
cek("Kasus nyata '{$pesanNyata}' BUKAN pesanSoalPengantaran", false, BotHandoffAntrean::pesanSoalPengantaran($pesanNyata));

// Pesan jadwal murni tetap dikenali
$pesanJadwalMurni = "Kak, laptopnya bisa diantar besok jam 08.30 pagi? Anak saya harus sudah di sekolah jam 9.";
cek("Pesan jadwal murni TETAP dikenali", true, BotHandoffAntrean::alasanJadwalPengantaran($pesanJadwalMurni) !== null);

echo "\n4. Teks Balasan Penolakan Nego (SOP Nett / Pas)\n";

$balasanNego = BotHandoffAntrean::balasanTolakNego();
cek("Balasan nego memuat 'tidak bisa dinego'", true, strpos($balasanNego, 'tidak bisa dinego') !== false);
cek("Balasan nego memuat 'nett/pas'", true, strpos($balasanNego, 'nett/pas') !== false);

echo "\n5. Struktur Kode di BotWA.php\n";

$berkasBot = __DIR__ . '/../../app/Controllers/Erp/BotWA.php';
$isiBot    = file_get_contents($berkasBot);

cek("Ada blok GERBANG NEGO di BotWA.php", true, strpos($isiBot, 'GERBANG NEGO / PENAWARAN HARGA') !== false);
cek("Gerbang nego memanggil BotHandoffAntrean::isNego", true, strpos($isiBot, 'BotHandoffAntrean::isNego') !== false);
cek("Gerbang nego memanggil BotHandoffAntrean::balasanTolakNego", true, strpos($isiBot, 'BotHandoffAntrean::balasanTolakNego') !== false);
cek("System prompt AI memuat instruksi SOP HARGA NETT / TIDAK BISA NEGO", true, strpos($isiBot, 'SOP HARGA NETT / TIDAK BISA NEGO') !== false);

echo "\n------------------------------------------------------------\n";
echo "LULUS: {$lulus}  |  GAGAL: {$gagal}\n";

if ($gagal > 0) {
    exit(1);
}
