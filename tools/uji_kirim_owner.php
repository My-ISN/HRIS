<?php
/**
 * Uji kirim SATU pesan ke nomor Owner lewat JALUR BARU (WaGateway + WaOutbox),
 * memakai basis data produksi sungguhan dan jembatan WA sungguhan.
 *
 * Tidak menyentuh pelanggan. Token dibaca dari setelan, tidak pernah dicetak.
 * Pakai: php tools/uji_kirim_owner.php
 */
$akar = dirname(__DIR__);
require $akar . '/app/Libraries/WaOutbox.php';
require $akar . '/app/Libraries/WaGateway.php';

use App\Libraries\WaGateway;
use App\Libraries\WaOutbox;

$NOMOR_OWNER = '62895384314416';

// Kredensial basis data dibaca dari berkas berizin 600, tidak pernah dicetak.
$berkas = '/home/ridwan404/agent-dashboard/.env';
$env = [];
foreach (file($berkas, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
    if (strpos($baris, '=') === false) continue;
    [$k, $v] = explode('=', $baris, 2);
    $env[trim($k)] = trim(trim($v), "\"'");
}
$pdo = new PDO(
    'mysql:host=' . ($env['ISKOM_DB_HOST'] ?? '127.0.0.1') . ';port=' . ($env['ISKOM_DB_PORT'] ?? '3306')
    . ';dbname=' . ($env['ISKOM_DB_NAME'] ?? '') . ';charset=utf8mb4',
    $env['ISKOM_DB_USER'] ?? '', $env['ISKOM_DB_PASS'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
WaOutbox::setPdoProvider(fn () => $pdo);
WaOutbox::ensureSchema($pdo);

// Setelan yang dipakai aplikasi HRIS di hosting (bot_config.json -> ci_bot_wa_config).
$cfgJson = $pdo->query('SELECT config_json FROM ci_bot_wa_config ORDER BY id LIMIT 1')->fetchColumn();
$cfg = json_decode((string) $cfgJson, true) ?: [];
$tokenSetelanLama = (string) ($cfg['wablas_token'] ?? '');   // token yang dipakai jalur lama

$pesan = "Uji jalur kirim HRIS (WaGateway lewat jembatan WA sendiri). Bila pesan ini sampai, "
       . "jalur tindak lanjut otomatis sudah pindah dari pengirim lama yang perangkatnya terputus. "
       . "Balas apa saja tidak perlu — pesan ini hanya uji teknis, bukan promosi.";

echo "== Uji kirim ke Owner ($NOMOR_OWNER) lewat WaGateway ==\n";
echo "  setelan lama : " . ($tokenSetelanLama !== '' ? 'ada (panjang ' . strlen($tokenSetelanLama) . ', tidak dicetak)' : 'KOSONG') . "\n";

$hasil = WaGateway::kirim($NOMOR_OWNER, $pesan, [
    'url'     => 'https://sby.wablas.com',   // persis setelan lama -> harus dialihkan ke jembatan
    'token'   => $tokenSetelanLama,
    'asal'    => 'uji_teknis_owner',
    'nama'    => 'Owner',
    'timeout' => 20,
]);

echo "  alamat dipakai      : " . $hasil['url'] . "\n";
echo "  dialihkan ke jembatan: " . ($hasil['dialihkan'] ? 'YA' : 'TIDAK') . "\n";
echo "  HTTP                : " . $hasil['http'] . "\n";
echo "  ok                  : " . ($hasil['ok'] ? 'true' : 'false') . "\n";
echo "  error               : " . ($hasil['error'] !== '' ? $hasil['error'] : '(tidak ada)') . "\n";
echo "  dilewati            : " . ($hasil['dilewati'] !== '' ? $hasil['dilewati'] : '(tidak)') . "\n";
echo "  antre_id            : " . ($hasil['antre_id'] === null ? '(tidak diantrekan)' : $hasil['antre_id']) . "\n";
echo "  badan balasan       : " . substr(WaGateway::pesanRingkas($hasil['body']), 0, 200) . "\n";
echo "  token tersedia      : " . ($hasil['token_ada'] ? 'ada' : 'TIDAK ADA') . "\n";
echo "  ringkas antrean     : " . json_encode(WaOutbox::ringkas()) . "\n";

exit($hasil['ok'] ? 0 : 2);
