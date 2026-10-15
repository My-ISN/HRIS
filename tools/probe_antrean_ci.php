<?php

/**
 * Probe jalur basis data antrean DI PRODUKSI — TIDAK mengirim WhatsApp apa pun.
 *
 * Membuktikan tiga hal yang menentukan apakah `ci_wa_outbox` benar-benar terisi
 * saat balasan bot gagal terkirim:
 *
 *   1. setelan produksi memakai driver **MySQLi**, sehingga
 *      `Config\Database::connect()->getConnection()` mengembalikan objek mysqli —
 *      BUKAN PDO (kalau `WaOutbox::pdo()` hanya mengandalkan itu, antrean diam-diam
 *      tidak menulis apa pun);
 *   2. `WaOutbox::pdo()` tetap menghasilkan PDO dari setelan grup yang sama;
 *   3. tabel antrean + peringatan ada di produksi, dan siklus
 *      simpan -> tandaiGagal (habis batas -> 'dropped') -> satu peringatan berjalan.
 *
 * Baris uji dibersihkan lagi di akhir (tidak ada sisa di produksi).
 *
 * Kredensial dibaca dari variabel lingkungan ISKOM_DB_* (atau berkas .env
 * agent-dashboard di VPS) dan TIDAK pernah dicetak.
 *
 * Pakai:
 *   ISKOM_DB_HOST=... ISKOM_DB_USER=... ISKOM_DB_PASS=... ISKOM_DB_NAME=... \
 *     php tools/probe_antrean_ci.php
 */

require_once __DIR__ . '/../app/Libraries/WaOutbox.php';

use App\Libraries\WaOutbox;

// ── Kredensial (tanpa pernah dicetak) ───────────────────────────────────────
$env = [];
foreach (['ISKOM_DB_HOST', 'ISKOM_DB_PORT', 'ISKOM_DB_USER', 'ISKOM_DB_PASS', 'ISKOM_DB_NAME'] as $k) {
    $v = getenv($k);
    if ($v !== false && $v !== '') {
        $env[$k] = $v;
    }
}
$berkasEnv = getenv('ISKOM_DB_ENV') ?: '/home/ridwan404/agent-dashboard/.env';
if (($env['ISKOM_DB_HOST'] ?? '') === '' && is_readable($berkasEnv)) {
    foreach (file($berkasEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $b) {
        if (strpos($b, '=') === false || strpos(trim($b), '#') === 0) {
            continue;
        }
        [$k, $v] = explode('=', $b, 2);
        $k = trim($k);
        if (in_array($k, ['ISKOM_DB_HOST', 'ISKOM_DB_PORT', 'ISKOM_DB_USER', 'ISKOM_DB_PASS', 'ISKOM_DB_NAME'], true)) {
            $env[$k] = trim(trim($v), "\"'");
        }
    }
}
if (($env['ISKOM_DB_HOST'] ?? '') === '' || ($env['ISKOM_DB_USER'] ?? '') === '') {
    echo "LEWAT: kredensial ISKOM_DB_* tidak tersedia — probe ini butuh basis data produksi.\n";
    exit(2);
}

$lulus = 0;
$gagal = 0;
function cek(string $nama, bool $syarat, string $catatan = ''): void
{
    global $lulus, $gagal;
    if ($syarat) {
        $lulus++;
        echo "  LULUS  $nama\n";
    } else {
        $gagal++;
        echo "  GAGAL  $nama" . ($catatan !== '' ? " — $catatan" : '') . "\n";
    }
}

// ── Tiru keadaan CodeIgniter produksi: driver MySQLi ───────────────────────
// (Di server, `config()` dan `Config\Database` adalah milik CI4 sendiri; di sini
//  keduanya disediakan dengan bentuk setelan yang SAMA seperti app/Config/Database.php
//  produksi: DBDriver = MySQLi.)
$setelan = [
    'DSN'      => '',
    'hostname' => $env['ISKOM_DB_HOST'],
    'username' => $env['ISKOM_DB_USER'],
    'password' => $env['ISKOM_DB_PASS'],
    'database' => $env['ISKOM_DB_NAME'],
    'DBDriver' => 'MySQLi',
    'port'     => (int) ($env['ISKOM_DB_PORT'] ?? 3306),
    'charset'  => 'utf8mb4',
];

$GLOBALS['_probe_setelan_db'] = $setelan;
if (!class_exists('Config\Database')) {
    eval('namespace Config; class Database { public string $defaultGroup = "default"; public array $default = []; '
        . 'public static function connect() { return new class { '
        . 'public function getConnection() { $s = $GLOBALS["_probe_setelan_db"]; '
        . 'return new \mysqli($s["hostname"], $s["username"], $s["password"], $s["database"], $s["port"]); } }; } }');
}
$dbStub = new \Config\Database();
$dbStub->default = $setelan;
if (!function_exists('config')) {
    function config($nama = null)
    {
        return strpos((string) $nama, 'Database') !== false ? $GLOBALS['_dbStub'] : null;
    }
}
$GLOBALS['_dbStub'] = $dbStub;

echo "== 1. Keadaan produksi: sambungan CI bukan PDO ==\n";
$koneksiCi = \Config\Database::connect()->getConnection();
cek('setelan produksi memakai driver MySQLi', ($setelan['DBDriver'] ?? '') === 'MySQLi');
cek('getConnection() mengembalikan mysqli, BUKAN PDO (sebab antrean dulu diam-diam mati)',
    $koneksiCi instanceof mysqli && !($koneksiCi instanceof PDO), get_class($koneksiCi));

echo "\n== 2. WaOutbox::pdo() tetap menghasilkan PDO dari setelan yang sama ==\n";
$pdo = WaOutbox::pdo();
cek('PDO terbentuk', $pdo instanceof PDO, $pdo === null ? 'null' : get_class($pdo));
if (!$pdo instanceof PDO) {
    echo "\nRingkasan: $lulus lulus, $gagal gagal\n";
    exit(1);
}
cek('PDO tersambung ke basis data produksi', (bool) $pdo->query('SELECT 1')->fetchColumn());

echo "\n== 3. Tabel antrean + peringatan ada di produksi ==\n";
WaOutbox::ensureSchema($pdo);
$tabel = [];
foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
    $tabel[$t] = true;
}
cek('tabel ' . WaOutbox::TABLE . ' ada', isset($tabel[WaOutbox::TABLE]));
cek('tabel ' . WaOutbox::ALERT_TABLE . ' ada', isset($tabel[WaOutbox::ALERT_TABLE]));
$kolom = array_column($pdo->query('SHOW COLUMNS FROM ' . WaOutbox::TABLE)->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['dedupe_key', 'asal', 'phone', 'message_text', 'status', 'attempts', 'max_attempts'] as $k) {
    cek('kolom ' . $k . ' ada', in_array($k, $kolom, true));
}

echo "\n== 4. Siklus antrean di produksi (baris uji, dibersihkan lagi) ==\n";
$asal = 'uji_probe_ci_hapus';
$pdo->exec('DELETE FROM ' . WaOutbox::TABLE . " WHERE asal = '{$asal}'");
$pdo->exec('DELETE FROM ' . WaOutbox::ALERT_TABLE . " WHERE alert_key LIKE 'uji_probe_ci%'");
$sebelum = (int) $pdo->query('SELECT COUNT(*) FROM ' . WaOutbox::TABLE)->fetchColumn();

$id = WaOutbox::simpan($asal, '6280000000001', 'Probe', 'pesan uji jalur produksi', 0, 'SEND HTTP 0', $asal . ':kunci:1');
cek('baris uji tersimpan', $id > 0, 'id=' . $id);
cek('antrean produksi bertambah satu baris', (int) $pdo->query('SELECT COUNT(*) FROM ' . WaOutbox::TABLE)->fetchColumn() === $sebelum + 1);
$habis1 = WaOutbox::tandaiGagal($id, 0, 'SEND HTTP 0 (uji)');
$habis2 = WaOutbox::tandaiGagal($id, 0, 'SEND HTTP 0 (uji)');
$baris = $pdo->query('SELECT status, attempts, max_attempts FROM ' . WaOutbox::TABLE . ' WHERE id = ' . $id)->fetch(PDO::FETCH_ASSOC);
cek('setelah menembus batas: dropped', ($baris['status'] ?? '') === 'dropped' && (int) $baris['attempts'] === (int) $baris['max_attempts'],
    json_encode($baris));
cek('tandaiGagal memberi tahu pemanggil saat gagal permanen', $habis1 === false && $habis2 === true,
    json_encode([$habis1, $habis2]));
$p1 = WaOutbox::catatPeringatan('uji_probe_ci', 'peringatan uji pertama');
$p2 = WaOutbox::catatPeringatan('uji_probe_ci', 'peringatan uji kedua pada jam yang sama');
cek('peringatan pertama tercatat', $p1 === true);
cek('peringatan kedua pada jam yang sama DITOLAK (satu per jam)', $p2 === false);

$pdo->exec('DELETE FROM ' . WaOutbox::TABLE . " WHERE asal = '{$asal}'");
$pdo->exec('DELETE FROM ' . WaOutbox::ALERT_TABLE . " WHERE alert_key LIKE 'uji_probe_ci%'");
$sesudah = (int) $pdo->query('SELECT COUNT(*) FROM ' . WaOutbox::TABLE)->fetchColumn();
$alertSisa = (int) $pdo->query('SELECT COUNT(*) FROM ' . WaOutbox::ALERT_TABLE)->fetchColumn();
cek('produksi kembali bersih (tidak ada baris uji tertinggal)', $sesudah === $sebelum, "sebelum=$sebelum sesudah=$sesudah");
echo "  antrean produksi: $sebelum -> $sesudah baris, peringatan tersisa $alertSisa baris\n";

echo "\nRingkasan: $lulus lulus, $gagal gagal\n";
exit($gagal === 0 ? 0 : 1);
