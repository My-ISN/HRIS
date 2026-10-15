<?php
/** Bukti antrean baru benar-benar jalan di MySQL produksi (tanpa mengirim WA apa pun). */
$akar = '/home/ridwan404/HRIS-wt-wa-followup';
require $akar . '/app/Libraries/WaOutbox.php';
use App\Libraries\WaOutbox;

$env = [];
foreach (file('/home/ridwan404/agent-dashboard/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $b) {
    if (strpos($b, '=') === false) continue;
    [$k, $v] = explode('=', $b, 2);
    $env[trim($k)] = trim(trim($v), "\"'");
}
$pdo = new PDO('mysql:host=' . ($env['ISKOM_DB_HOST'] ?? '') . ';dbname=' . ($env['ISKOM_DB_NAME'] ?? '') . ';charset=utf8mb4',
    $env['ISKOM_DB_USER'] ?? '', $env['ISKOM_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
WaOutbox::setPdoProvider(fn () => $pdo);
WaOutbox::ensureSchema($pdo);

$asal = 'uji_probe_hapus';
$pdo->exec("DELETE FROM " . WaOutbox::TABLE . " WHERE asal = '$asal'");
$pdo->exec("DELETE FROM " . WaOutbox::ALERT_TABLE . " WHERE alert_key LIKE 'uji_probe%'");

$id = WaOutbox::simpan($asal, '628000000001', 'Probe', 'pesan uji antrean', 500, 'uji: jalur tiruan');
echo "1. simpan -> id=$id, attempts=" . WaOutbox::percobaanSebelumnya($asal, '628000000001') . "\n";
echo "2. bolehDicoba segera setelah simpan -> " . (WaOutbox::bolehDicoba($asal, '628000000001') ? 'BOLEH (salah)' : 'DITOLAK (benar, jeda belum habis)') . "\n";
echo "3. jeda bertambah: percobaan1=" . WaOutbox::jedaTolakUlang(1) . "s percobaan2=" . WaOutbox::jedaTolakUlang(2)
   . "s percobaan3=" . WaOutbox::jedaTolakUlang(3) . "s\n";

WaOutbox::tandaiGagal($id, 500, 'gagal ke-1');
echo "4. setelah gagal ke-1 -> status=" . $pdo->query("SELECT status FROM " . WaOutbox::TABLE . " WHERE id=$id")->fetchColumn() . "\n";
$ambil = WaOutbox::ambil(5, 0);
echo "5. ambil(5) -> " . count($ambil) . " baris siap dikirim (batas percobaan belum habis)\n";
WaOutbox::tandaiGagal($id, 500, 'gagal ke-2');
$st = $pdo->query("SELECT status,attempts FROM " . WaOutbox::TABLE . " WHERE id=$id")->fetch(PDO::FETCH_ASSOC);
echo "6. setelah gagal ke-2 (max 3) -> status={$st['status']} attempts={$st['attempts']}\n";
echo "7. ambil(5) setelah dropped -> " . count(WaOutbox::ambil(5, 0)) . " baris (tidak diulang selamanya)\n";

$p1 = WaOutbox::catatPeringatan('uji_probe', 'peringatan uji pertama');
$p2 = WaOutbox::catatPeringatan('uji_probe', 'peringatan uji kedua pada jam yang sama');
echo "8. peringatan pertama=" . ($p1 ? 'tercatat' : 'gagal') . ", kedua=" . ($p2 ? 'tercatat (salah)' : 'DITOLAK (benar, satu per jam)') . "\n";

$pdo->exec("DELETE FROM " . WaOutbox::TABLE . " WHERE asal = '$asal'");
$pdo->exec("DELETE FROM " . WaOutbox::ALERT_TABLE . " WHERE alert_key LIKE 'uji_probe%'");
echo "9. bersih: antrean=" . $pdo->query("SELECT COUNT(*) FROM " . WaOutbox::TABLE)->fetchColumn()
   . " baris, peringatan=" . $pdo->query("SELECT COUNT(*) FROM " . WaOutbox::ALERT_TABLE)->fetchColumn() . " baris\n";
