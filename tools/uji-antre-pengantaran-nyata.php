<?php
/**
 * UJI NYATA — antrean "ada pesan yang harus dibalas" untuk pengantaran.
 *
 *     php tools/uji-antre-pengantaran-nyata.php
 *
 * Sifat uji (sengaja dibuat aman):
 *   - Data produksi hanya DIBACA (SELECT). Tidak ada INSERT/UPDATE/DELETE ke
 *     database produksi.
 *   - Antrean + penandaan "sudah dibalas" dijalankan di SQLite LOKAL, memakai
 *     kode yang sama dengan webhook (App\Libraries\BotHandoffAntrean).
 *   - TIDAK ADA pesan WhatsApp dikirim: pengiriman WA hanya dilakukan webhook.
 *   - Kata sandi/kunci tidak pernah dicetak.
 *
 * Isi laporan: 3 variasi kalimat pengantaran + balasan bot, isi antrean untuk
 * pelanggan nyata 6289654561849 (status belum dibalas), dan daftar staff
 * penerima berdasarkan hak akses menu Rent Plan.
 */

require_once __DIR__ . '/../app/Libraries/BotHandoffAntrean.php';

use App\Libraries\BotHandoffAntrean;

$nomorBukti = '6289654561849';

// ── Kredensial database produksi (dibaca dari berkas env yang sudah ada) ──────
$envFile = getenv('ISKOM_ENV_FILE') ?: '/home/ridwan404/agent-dashboard/.env';
$env = [];
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
        if (strpos($baris, 'ISKOM_DB_') === 0 && strpos($baris, '=') !== false) {
            [$k, $v] = explode('=', $baris, 2);
            $env[trim($k)] = trim(trim($v), "\"'");
        }
    }
}
if (empty($env['ISKOM_DB_HOST'])) {
    fwrite(STDERR, "Kredensial DB tidak ditemukan (berkas: {$envFile}). Uji dilewati.\n");
    exit(2);
}

$prod = new PDO(
    "mysql:host={$env['ISKOM_DB_HOST']};dbname={$env['ISKOM_DB_NAME']};charset=utf8mb4",
    $env['ISKOM_DB_USER'],
    $env['ISKOM_DB_PASS'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// SQLite lokal: seluruh penulisan uji terjadi di sini, bukan di produksi.
$lokal = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
BotHandoffAntrean::ensureSchema($lokal);

// Tabel pendukung disalin lebih dulu (read-only dari produksi) supaya kolom
// "nama" pada antrean dan kolom "penangan" memakai aturan yang sama dengan
// produksi, bukan tebakan.
$lokal->exec("CREATE TABLE ci_staff_roles (role_id INTEGER, role_name TEXT, role_access TEXT, role_resources TEXT)");
$lokal->exec("CREATE TABLE ci_erp_users (user_id INTEGER, username TEXT, first_name TEXT, last_name TEXT,
                                         user_type TEXT, user_role_id INTEGER, contact_number TEXT)");
$lokal->exec("CREATE TABLE ci_rentals (rental_id INTEGER, nama_pribadi TEXT, nama_perusahaan TEXT, invoice_number TEXT, whatsapp TEXT)");
foreach ($prod->query("SELECT role_id, role_name, role_access, role_resources FROM ci_staff_roles")->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $lokal->prepare("INSERT INTO ci_staff_roles (role_id, role_name, role_access, role_resources) VALUES (?,?,?,?)")
        ->execute([$r['role_id'], $r['role_name'], $r['role_access'], $r['role_resources']]);
}
foreach ($prod->query("SELECT user_id, username, first_name, last_name, user_type, user_role_id, contact_number
                       FROM ci_erp_users")->fetchAll(PDO::FETCH_ASSOC) as $u) {
    $lokal->prepare("INSERT INTO ci_erp_users (user_id, username, first_name, last_name, user_type, user_role_id, contact_number)
                     VALUES (?,?,?,?,?,?,?)")
        ->execute([$u['user_id'], $u['username'], $u['first_name'], $u['last_name'], $u['user_type'], $u['user_role_id'], $u['contact_number']]);
}
$stmt = $prod->prepare("SELECT nama_pribadi, nama_perusahaan, invoice_number, whatsapp FROM ci_rentals
                        WHERE REPLACE(REPLACE(COALESCE(whatsapp,''),'+',''),' ','') LIKE ? LIMIT 5");
$stmt->execute(['%' . substr(preg_replace('/\D/', '', $nomorBukti), -9)]);
$pesanan = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($pesanan as $i => $p) {
    $lokal->prepare("INSERT INTO ci_rentals (rental_id, nama_pribadi, nama_perusahaan, invoice_number, whatsapp) VALUES (?,?,?,?,?)")
        ->execute([$i + 1, $p['nama_pribadi'], $p['nama_perusahaan'], $p['invoice_number'], $p['whatsapp']]);
}

echo "MODE: produksi = BACA-SAJA (SELECT) | antrean diuji di SQLite lokal | tidak ada WA terkirim\n";
echo str_repeat('=', 78) . "\n\n";

// ── 1. Tiga variasi kalimat pengantaran + balasan bot ────────────────────────
$variasi = [
    'data nyata 15 Okt 2026 17:34 WIB (nomor ' . $nomorBukti . ')'
        => "Tapi anak saya butuh laptopnya jam 9 pagi sdh di sekolah apakah bisa ya kak \nBerarti jam 08.30 sdh diantar ke rmh saya baru saya bisa keburu waktunya antar ke sekolah anak saya",
    'permintaan jadwal antar (bisa diantar besok pagi?)'
        => "Kak, laptopnya bisa diantar besok pagi jam 08.30?",
    'alamat + pertanyaan kapan antar'
        => "kapan antar ke alamat saya? alamat saya di Jl Melati Raya No. 10, Bekasi",
];

echo "1. BALASAN BOT UNTUK PESAN PENGANTARAN (bot tidak menyebut jadwal sendiri)\n";
foreach ($variasi as $judul => $pesan) {
    $sebab = BotHandoffAntrean::alasanPengantaran($pesan);
    echo "\n  - {$judul}\n";
    echo "    pelanggan : " . str_replace("\n", ' / ', $pesan) . "\n";
    echo "    sebab     : " . ($sebab ?? '(TIDAK TERDETEKSI — PERIKSA!)') . "\n";
    echo "    balasan   : " . str_replace("\n", ' / ', BotHandoffAntrean::balasanPengantaran()) . "\n";
    if ($sebab === null) {
        fwrite(STDERR, "GAGAL: pesan pengantaran tidak terdeteksi.\n");
        exit(1);
    }
}

// ── 2. Riwayat nyata pelanggan, lalu antrean di SQLite lokal ────────────────
echo "\n" . str_repeat('=', 78) . "\n\n2. ANTREAN UNTUK NOMOR NYATA {$nomorBukti}\n";
$stmt = $prod->prepare("SELECT role, content, created_at FROM bot_wa_history WHERE phone = ? ORDER BY id");
$stmt->execute([$nomorBukti]);
$seluruhRiwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pesan pengantaran NYATA milik pelanggan ini (bukan contoh karangan): pesan
// 15 Okt 2026 10:34 UTC = 17:34 WIB yang meminta laptop diantar jam 08.30.
$pesanPengantaranNyata = '';
foreach ($seluruhRiwayat as $r) {
    if ($r['role'] === 'user' && strpos((string) $r['content'], '08.30') !== false) {
        $pesanPengantaranNyata = (string) $r['content'];
    }
}
if ($pesanPengantaranNyata === '') {
    fwrite(STDERR, "GAGAL: pesan pengantaran nyata nomor {$nomorBukti} tidak ditemukan di bot_wa_history.\n");
    exit(1);
}
echo "  Pesan pengantaran nyata pelanggan (dari bot_wa_history produksi):\n";
echo "    \"" . str_replace("\n", ' / ', $pesanPengantaranNyata) . "\"\n";
echo "  Terdeteksi sebagai soal pengantaran: " . BotHandoffAntrean::alasanPengantaran($pesanPengantaranNyata) . "\n";
echo "  Balasan bot yang akan dikirim (bukan janji jadwal):\n";
echo "    \"" . str_replace("\n", ' / ', BotHandoffAntrean::balasanPengantaran()) . "\"\n\n";
echo "  Catatan: baris ci_rentals untuk nomor ini = " . count($pesanan) . " (kosong = pelanggan belum terdaftar di sistem)\n";
$pesanTerakhirPelanggan = '';
foreach ($seluruhRiwayat as $r) {
    if ($r['role'] === 'user') {
        $pesanTerakhirPelanggan = (string) $r['content'];
    }
}
echo "  Pesan terakhir dari PELANGGAN di riwayat: \"" . str_replace("\n", ' / ', $pesanTerakhirPelanggan) . "\"\n\n";

$idPelanggan = BotHandoffAntrean::catat($lokal, $nomorBukti, $pesanPengantaranNyata, BotHandoffAntrean::JENIS_PENGANTARAN);
echo "  antrean dibuat: id #{$idPelanggan} untuk " . $nomorBukti . "\n\n";
echo "  ISI ANTREAN (seperti jawaban GET /mobileapi/get_handoff_antrean?status=belum):\n";
echo json_encode(BotHandoffAntrean::daftar($lokal, 'belum'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";

// Pesan pengantaran berikutnya dari nomor yang sama TIDAK menumpuk baris baru.
$idKedua = BotHandoffAntrean::catat($lokal, $nomorBukti, 'Biar pasti kak', BotHandoffAntrean::JENIS_PENGANTARAN);
echo "\n  Pesan lanjutan nyata \"Biar pasti kak\" memperbarui baris yang sama: id #{$idKedua} ("
    . ($idKedua === $idPelanggan ? 'benar — tidak menumpuk' : 'SALAH — baris menumpuk') . ")\n";
echo json_encode(BotHandoffAntrean::daftar($lokal, 'belum'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";

// ── 3. Penandaan "sudah dibalas" oleh staff ber-hak-akses ──────────────────
echo "\n  SETELAH DITANDAI DIBALAS (POST /mobileapi/tandai_handoff_dibalas):\n";
BotHandoffAntrean::tandaiSudahDibalas($lokal, $idPelanggan, 152, 'Sudah ditelepon & jadwal disepakati 08.30');
echo json_encode(BotHandoffAntrean::daftar($lokal, 'semua'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";

// ── 4. Daftar staff penerima dari hak akses nyata ───────────────────────────
echo "\n" . str_repeat('=', 78) . "\n\n3. STAFF PENERIMA (hak akses menu Rent Plan dibaca dari ci_staff_roles produksi)\n";
$penerima = BotHandoffAntrean::staffPenerima($lokal);
foreach ($penerima as $p) {
    echo "  " . str_pad((string) $p['user_id'], 4) . " " . str_pad($p['nama'], 24) . " " . str_pad($p['role_nama'], 14)
        . " → " . $p['alasan'] . "\n";
}
echo "\n  Jumlah penerima: " . count($penerima) . "\n";

echo "\n  UJI PENOLAKAN (yang TIDAK boleh melihat antrean):\n";
$ujiTolak = [233 => 'I KOMANG (BL PROJECT)', 132 => 'BAGAS (IT STAFF)', 0 => 'tanpa user_id'];
foreach ($ujiTolak as $uid => $label) {
    $boleh = BotHandoffAntrean::punyaAksesRentPlan($lokal, $uid);
    echo "  " . str_pad($label, 26) . " → " . ($boleh ? 'BOLEH (SALAH!)' : 'ditolak 403 (benar)') . "\n";
    if ($boleh) {
        fwrite(STDERR, "GAGAL: {$label} seharusnya ditolak.\n");
        exit(1);
    }
}

echo "\nSELESAI — tidak ada data produksi yang diubah dan tidak ada pesan WA terkirim.\n";
exit(0);
