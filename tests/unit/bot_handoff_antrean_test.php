<?php
/**
 * UJI LOGIKA — antrean "ada pesan yang harus dibalas" untuk pengantaran (repo HRIS).
 *
 * Dijalankan tanpa PHPUnit, tanpa database MySQL (memakai SQLite di memori):
 *     php tests/unit/bot_handoff_antrean_test.php
 * Keluar dengan kode 0 kalau semua lulus, 1 kalau ada yang gagal.
 *
 * Yang diuji:
 *   1. pengenalan pesan pengantaran (3 variasi kalimat, kasus nyata 15 Okt 2026)
 *   2. pesan lain TIDAK ikut dialihkan (harga, ongkir, alamat toko, katalog)
 *   3. antrean: satu baris terbuka per nomor, diperbarui — bukan menumpuk
 *   4. tandai "sudah dibalas" + pesan baru setelahnya membuat baris baru
 *   5. penyaring hak akses menu Rent Plan (memakai nilai nyata dari DB produksi)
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

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
BotHandoffAntrean::ensureSchema($pdo);
BotHandoffAntrean::ensureSchema($pdo); // idempoten: dipanggil ulang tiap request

$pdo->exec("CREATE TABLE ci_erp_users (
    user_id INTEGER PRIMARY KEY, username TEXT, first_name TEXT, last_name TEXT,
    user_type TEXT, user_role_id INTEGER, contact_number TEXT)");
$pdo->exec("CREATE TABLE ci_staff_roles (
    role_id INTEGER PRIMARY KEY, role_name TEXT, role_access TEXT, role_resources TEXT)");

echo "1. Pesan pengantaran dikenali (variasi 1-3)\n";
$variasi = [
    'Kak, laptopnya bisa diantar besok jam 08.30 pagi? Anak saya harus sudah di sekolah jam 9.' => 'antar/jemput',
    'kapan antar ke alamat saya? alamat saya di Jl Melati Raya No. 10, Bekasi'                   => 'antar/jemput',
    'barangnya harus sudah sampai di kantor saya paling lambat jam 8 pagi, buat meeting'         => 'batas waktu kedatangan',
];
foreach ($variasi as $pesan => $label) {
    cek('kenali: "' . mb_substr($pesan, 0, 42) . '..."', true, BotHandoffAntrean::pesanSoalPengantaran($pesan));
    cek('label pertama cocok', $label, BotHandoffAntrean::alasanPengantaran($pesan));
}

echo "\n2. Pesan lain tidak ikut dialihkan\n";
$bukanPengantaran = [
    'harga sewa laptop i5 berapa kak?',
    'ongkir ke bekasi berapa ya?',
    'alamat toko istana komputer dimana ya kak?',
    'bisa bayar di tempat?',
    'mau perpanjang sewa 1 bulan',
    '[Lokasi]',
    '[dari Andi] tolong cek orderan INV-2026-001 ya',
    'bisa kirim invoice bulan ini kak',
];
foreach ($bukanPengantaran as $pesan) {
    cek('abaikan: "' . mb_substr($pesan, 0, 42) . '"', false, BotHandoffAntrean::pesanSoalPengantaran($pesan));
}

echo "\n3. Antrean: satu baris per nomor, diperbarui bukan menumpuk\n";
$telepon = '6289654561849';
$id1 = BotHandoffAntrean::catat($pdo, $telepon, 'Kak, laptopnya bisa diantar besok jam 08.30 pagi?');
cek('catat pertama membuat baris', true, $id1 > 0);
$id2 = BotHandoffAntrean::catat($pdo, $telepon, 'Biar pasti kak');
cek('pesan berikutnya memperbarui baris yang sama', $id1, $id2);
$antrean = BotHandoffAntrean::daftar($pdo, 'belum');
cek('isi antrean 1 baris', 1, count($antrean));
cek('kutipan terbaru yang tersimpan', 'Biar pasti kak', $antrean[0]['kutipan']);
cek('status awal belum dibalas', 'belum', $antrean[0]['status']);
cek('penanda sudah_dibalas', false, $antrean[0]['sudah_dibalas']);
cek('nomor pelanggan benar', $telepon, $antrean[0]['phone']);
cek('tautan WA tersedia', 'https://wa.me/' . $telepon, $antrean[0]['wa']);
cek('jam terisi', true, $antrean[0]['jam'] !== '');

echo "\n4. Tandai sudah dibalas + pesan baru setelahnya\n";
cek('tandai baris terbuka', true, BotHandoffAntrean::tandaiSudahDibalas($pdo, $id1, 152, 'sudah ditelepon'));
$antrean = BotHandoffAntrean::daftar($pdo, 'belum');
cek('antrean belum-dibalas jadi kosong', 0, count($antrean));
$sudah = BotHandoffAntrean::daftar($pdo, 'sudah');
cek('tercatat sebagai sudah dibalas', 'sudah', $sudah[0]['status']);
cek('siapa yang menangani', 152, $sudah[0]['ditangani_oleh']);
cek('catatan penanganan tersimpan', 'sudah ditelepon', $sudah[0]['catatan']);
cek('tandai ulang ditolak (bukti penanganan tidak tertimpa)', false, BotHandoffAntrean::tandaiSudahDibalas($pdo, $id1, 999));
cek('tandai id tak dikenal ditolak', false, BotHandoffAntrean::tandaiSudahDibalas($pdo, 99999, 152));

$id3 = BotHandoffAntrean::catat($pdo, $telepon, 'jadwalnya jadi jam 8 ya kak, kapan dikirim?');
cek('pesan baru setelah ditangani membuat baris baru', true, $id3 > $id1);
cek('antrean belum-dibalas terisi lagi', 1, count(BotHandoffAntrean::daftar($pdo, 'belum')));

echo "\n5. Penyaring hak akses menu Rent Plan (nilai race status di DB produksi)\n";
// Nilai role_resources/role_access diambil apa adanya dari ci_staff_roles produksi
// (15 Okt 2026) — lihat docs/bot-handoff-antrean.md.
$peran = [
    [40, 'SUPER ADMIN', '1', ''],
    [41, 'ADMIN', '2', 'dashboard,rental1,rent_plan,rental2,rental_stats'],
    [42, 'STRATEGIC', '2', 'dashboard,rent_plan,mobile_rent_plan_enable,rental1'],
    [43, 'COURIER', '2', 'dashboard,rent_plan,mobile_rent_plan_enable,rental1,rental_unit_laptop'],
    [25, 'BL PROJECT', '2', 'dashboard,projects,attendance'],
    [32, 'IT STAFF', '2', 'dashboard,attendance,tickets'],
];
foreach ($peran as $r) {
    $pdo->prepare("INSERT INTO ci_staff_roles (role_id, role_name, role_access, role_resources) VALUES (?,?,?,?)")
        ->execute($r);
}
$staf = [
    [276, 'fabian', 'FABIAN RIZKY PRATAMA', '', 'staff', 40],
    [272, 'khoiri', 'KHOIRI RAFI', '', 'staff', 41],
    [152, 'RIDWAN', 'RIDWAN', '', 'staff', 42],
    [184, 'faisal', 'FAISHAL FAKHRY', '', 'staff', 43],
    [239, 'rias', 'RIAS', '', 'staff', 43],
    [233, 'ikomang', 'I KOMANG', '', 'staff', 25],
    [132, 'bagas', 'BAGAS CATUR', '', 'staff', 32],
    [900, 'pelanggan', 'Pelanggan', '', 'customer', 21],
];
foreach ($staf as $s) {
    $pdo->prepare("INSERT INTO ci_erp_users (user_id, username, first_name, last_name, user_type, user_role_id) VALUES (?,?,?,?,?,?)")
        ->execute($s);
}

foreach ([276, 272, 152, 184, 239] as $id) {
    cek("user_id {$id} boleh menerima notifikasi", true, BotHandoffAntrean::punyaAksesRentPlan($pdo, $id));
}
foreach ([233, 132, 900] as $id) {
    cek("user_id {$id} TIDAK boleh menerima notifikasi", false, BotHandoffAntrean::punyaAksesRentPlan($pdo, $id));
}
cek('user_id 0 ditolak', false, BotHandoffAntrean::punyaAksesRentPlan($pdo, 0));

$penerima = BotHandoffAntrean::staffPenerima($pdo);
cek('jumlah staff penerima', 5, count($penerima));
cek('user_id penerima berurutan (per role, lalu user_id)', [276, 272, 152, 184, 239], array_column($penerima, 'user_id'));
cek('pelanggan tidak pernah masuk daftar', false, in_array(900, array_column($penerima, 'user_id'), true));
cek('alasan hak akses terisi', true, strpos($penerima[3]['alasan'], 'rent_plan') !== false);

echo "\n" . str_repeat('-', 60) . "\n";
echo "LULUS: {$lulus}" . (empty($gagal) ? '  |  GAGAL: 0' : '  |  GAGAL: ' . count($gagal)) . "\n";
if (!empty($gagal)) {
    echo 'Yang gagal: ' . implode('; ', $gagal) . "\n";
    exit(1);
}
exit(0);
