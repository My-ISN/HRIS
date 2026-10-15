<?php

/**
 * Uji jalur "balasan bot gagal terkirim" — payload TIRUAN, transport TIRUAN,
 * SQLite sementara. Tidak ada WA nyata, tidak menyentuh basis data produksi.
 *
 * Sebab nyata (15 Okt 2026 19:24): dua balasan ke 62895384314416 (`SEND HTTP 0`)
 * hanya ditulis ke `bot/wa_gagal_antrean.jsonl` — berkas TANPA PEMBACA — sehingga
 * tidak pernah dikirim ulang dan tidak ada satu pun peringatan ke manusia. Uji ini
 * membuktikan yang menggantikannya:
 *
 *   1. balasan gagal masuk `ci_wa_outbox` (antrean yang punya pembaca);
 *   2. dua balasan BERBEDA ke satu nomor = dua baris (pesan kedua tidak hilang);
 *   3. balasan yang sama gagal lagi tidak digandakan (attempts naik);
 *   4. folder jejak yang tidak ada tidak lagi membuat kegagalan hilang tanpa suara;
 *   5. `SEND HTTP 0` dua kali lalu jalur sembuh -> pesan DICOBA ULANG lewat perintah
 *      `wa:outbox` dan akhirnya terkirim (tercatat 'success');
 *   6. gagal terus -> berhenti setelah batas percobaan + TEPAT SATU peringatan,
 *      dan tidak ada kiriman lagi sesudahnya.
 *
 * Kode yang diuji diekstrak dari app/Controllers/Erp/BotWA.php dengan token_get_all(),
 * jadi yang dijalankan benar-benar kode di berkas itu (tidak bisa basi seperti salinan).
 *
 * Pakai: php tools/uji_antrean_balasan_bot.php
 */

require_once __DIR__ . '/../app/Libraries/WaOutbox.php';
require_once __DIR__ . '/../app/Libraries/WaGateway.php';

use App\Libraries\WaGateway;
use App\Libraries\WaOutbox;

$BOTWA = getenv('WA_UJI_BOTWA') ?: __DIR__ . '/../app/Controllers/Erp/BotWA.php';
$tmp   = getenv('WA_UJI_TMP') ?: sys_get_temp_dir();
if (!is_dir($tmp)) {
    @mkdir($tmp, 0770, true);
}

$GLOBALS['_log'] = [];
function logIt($m)
{
    $GLOBALS['_log'][] = (string) $m;
}

$folderJejak = $tmp . '/uji_jejak_' . getmypid();
@mkdir($folderJejak, 0770, true);
define('ANTREAN_GAGAL_FILE', $folderJejak . '/wa_gagal_antrean.jsonl');

// ── 1. Ekstraksi fungsi NYATA dari BotWA.php ────────────────────────────────
$tokens = token_get_all(file_get_contents($BOTWA));
$n = count($tokens);
$hasil = "<?php\n";
foreach (['antrekanBalasanGagal'] as $nama) {
    for ($i = 0; $i < $n; $i++) {
        $t = $tokens[$i];
        if (!is_array($t) || $t[0] !== T_FUNCTION) {
            continue;
        }
        $j = $i + 1;
        while ($j < $n && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
            $j++;
        }
        if ($j >= $n || !is_array($tokens[$j]) || $tokens[$j][0] !== T_STRING || $tokens[$j][1] !== $nama) {
            continue;
        }
        $k = $i; $depth = 0; $kena = false;
        while ($k < $n) {
            $tk = $tokens[$k]; $id = is_array($tk) ? $tk[0] : null; $tx = is_array($tk) ? $tk[1] : $tk;
            if ($id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) {
                $depth++;
            } elseif ($tx === '{') {
                $depth++; $kena = true;
            } elseif ($tx === '}') {
                $depth--;
                if ($kena && $depth === 0) {
                    break;
                }
            }
            $k++;
        }
        $potong = '';
        for ($x = $i; $x <= $k; $x++) {
            $potong .= is_array($tokens[$x]) ? $tokens[$x][1] : $tokens[$x];
        }
        $hasil .= "\n// ==== $nama() — $BOTWA baris " . $t[2] . " ====\n" . $potong . "\n";
        break;
    }
}
$berkasFungsi = $tmp . '/uji_fungsi_balasan_' . getmypid() . '.php';
file_put_contents($berkasFungsi, $hasil);
require $berkasFungsi;

if (!function_exists('antrekanBalasanGagal')) {
    echo "GAGAL: fungsi antrekanBalasanGagal() tidak ditemukan di $BOTWA\n";
    exit(1);
}

// ── 2. Antrean tiruan (SQLite) ──────────────────────────────────────────────
$berkasDb = tempnam($tmp, 'uji_balasan_bot_') . '.sqlite';
$pdo = new PDO('sqlite:' . $berkasDb);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
WaOutbox::setPdoProvider(function () use ($pdo) {
    return $pdo;
});
WaOutbox::ensureSchema($pdo);
// Tabel yang ditulis penguras antrean saat kiriman berhasil.
$pdo->exec('CREATE TABLE IF NOT EXISTS ci_broadcast_log (id INTEGER PRIMARY KEY AUTOINCREMENT, broadcast_key TEXT, phone TEXT, nama TEXT, status TEXT, response TEXT)');
$pdo->exec('CREATE TABLE IF NOT EXISTS bot_wa_history (id INTEGER PRIMARY KEY AUTOINCREMENT, phone TEXT, role TEXT, content TEXT)');

$GLOBALS['_bot_wa_pdo'] = $pdo;      // PDO milik webhook (connectDB())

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

function barisPertama(PDO $pdo): array
{
    $r = $pdo->query('SELECT * FROM ' . WaOutbox::TABLE . ' ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    return $r === false ? [] : $r;
}

$pesanA = 'Halo, stok unit ready. Mau diantar atau ambil di toko?';
$pesanB = 'Ongkir ke alamat itu 25 ribu ya, Pak.';

echo "== 1. Balasan bot gagal (SEND HTTP 0) -> masuk antrean, bukan cuma berkas ==\n";
$id1 = antrekanBalasanGagal('62895384314416', $pesanA, 0, 'http://jembatan-contoh.local/api/send-message');
cek('id antrean dikembalikan (antrean tertulis)', $id1 > 0, 'id=' . $id1);
$b = barisPertama($pdo);
cek('isi pesan disimpan apa adanya', ($b['message_text'] ?? '') === $pesanA, substr((string) ($b['message_text'] ?? ''), 0, 60));
cek('asal ditandai bot_balasan', ($b['asal'] ?? '') === 'bot_balasan', (string) ($b['asal'] ?? ''));
cek('sebab SEND HTTP 0 tercatat', strpos((string) ($b['last_error'] ?? ''), 'SEND HTTP 0') !== false, (string) ($b['last_error'] ?? ''));
cek('status pending + jatah percobaan utuh', ($b['status'] ?? '') === 'pending' && (int) $b['attempts'] === 1 && (int) $b['max_attempts'] === 3,
    json_encode([$b['status'] ?? '', $b['attempts'] ?? '', $b['max_attempts'] ?? '']));
cek('antrean berisi 1 baris pending', (int) (WaOutbox::ringkas()['pending'] ?? 0) === 1, json_encode(WaOutbox::ringkas()));
cek('jejak berkas ikut ditulis (folder ada)', strpos((string) @file_get_contents(ANTREAN_GAGAL_FILE), '"antrean":' . $id1) !== false);

echo "\n== 2. Dua balasan BERBEDA ke satu nomor = dua baris (pesan kedua tidak hilang) ==\n";
$id2 = antrekanBalasanGagal('62895384314416', $pesanB, 0, 'http://jembatan-contoh.local/api/send-message');
cek('baris kedua dibuat', $id2 > 0 && $id2 !== $id1, "id1=$id1 id2=$id2");
$teks = $pdo->query('SELECT message_text FROM ' . WaOutbox::TABLE . ' ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
cek('kedua teks tersimpan berurutan', $teks === [$pesanA, $pesanB], json_encode($teks));
cek('antrean berisi 2 baris pending', (int) (WaOutbox::ringkas()['pending'] ?? 0) === 2, json_encode(WaOutbox::ringkas()));

echo "\n== 3. Balasan yang SAMA gagal lagi: tidak digandakan, attempts naik ==\n";
$id1Lagi = antrekanBalasanGagal('62895384314416', $pesanA, 0, 'http://jembatan-contoh.local/api/send-message');
$b = barisPertama($pdo);
cek('kembalian menunjuk baris yang sama', $id1Lagi === $id1, "id=$id1Lagi");
cek('attempts naik jadi 2', (int) ($b['attempts'] ?? 0) === 2, (string) ($b['attempts'] ?? ''));
cek('jumlah baris tetap 2 (antrean tidak membengkak)', count($teks) === 2 && (int) $pdo->query('SELECT COUNT(*) FROM ' . WaOutbox::TABLE)->fetchColumn() === 2);

echo "\n== 4. Folder jejak tidak ada -> tetap masuk antrean, tanpa galat ==\n";
$GLOBALS['_log'] = [];
@unlink(ANTREAN_GAGAL_FILE);
@rmdir($folderJejak);
$id4 = antrekanBalasanGagal('6280000000009', 'pesan tanpa folder jejak', 0, 'http://jembatan-contoh.local/api/send-message');
cek('antrean tetap terisi walau folder jejak tidak ada', $id4 > 0, 'id=' . $id4);
cek('tidak ada berkas jejak yang dibuat', !file_exists(ANTREAN_GAGAL_FILE));
cek('tidak ada galat fatal yang tercatat', count($GLOBALS['_log']) === 0, implode(' | ', $GLOBALS['_log']));

echo "\n== 4b. Tanpa sambungan basis data: pemanggil TAHU (tidak diam-diam 'seolah tersimpan') ==\n";
$pdoGlobal = $GLOBALS['_bot_wa_pdo'];
unset($GLOBALS['_bot_wa_pdo']);                   // PDO webhook hilang
WaOutbox::setPdoProvider(null);                   // dan tidak ada CI4 di lingkungan uji
$id5 = antrekanBalasanGagal('6280000000010', 'pesan tanpa basis data', 0, 'http://jembatan-contoh.local/api/send-message');
cek('kembalian 0 (pemanggil mencatat kegagalan antrean, bukan mengaku tersimpan)', $id5 === 0, 'id=' . $id5);
cek('fungsi tidak melempar galat (webhook tetap aman)', count($GLOBALS['_log']) === 0, implode(' | ', $GLOBALS['_log']));
cek('pemanggil memang mencatatnya di log', strpos((string) file_get_contents($BOTWA), 'GAGAL masuk antrean') !== false);
$GLOBALS['_bot_wa_pdo'] = $pdoGlobal;
WaOutbox::setPdoProvider(function () use ($pdo) {
    return $pdo;
});

// ── 3. Perintah penguras NYATA (wa:outbox) + transport tiruan ───────────────
// Stub CLI CodeIgniter ada di berkas terpisah: blok `namespace {}` harus berdiri
// sendiri, tidak boleh bercampur dengan kode global berkas ini.
$berkasCli = $tmp . '/uji_cli_' . getmypid() . '.php';
$jalurPerintah = realpath(__DIR__ . '/../app/Commands/WaOutboxDrain.php');
file_put_contents($berkasCli, "<?php\n"
    . "namespace CodeIgniter\\CLI {\n"
    . "    class BaseCommand { protected \$group = ''; protected \$name = ''; protected \$description = ''; protected \$usage = ''; }\n"
    . "    class CLI {\n"
    . "        public static \$out = [];\n"
    . "        public static function write(\$teks, \$warna = null) { self::\$out[] = (string) \$teks; }\n"
    . "        public static function error(\$teks, \$warna = null) { self::\$out[] = 'ERROR: ' . (string) \$teks; }\n"
    . "        public static function newLine(\$n = 1) {}\n"
    . "    }\n"
    . "}\n"
    . "namespace { require_once " . var_export($jalurPerintah, true) . "; }\n");
require $berkasCli;

echo "\n== 5. SEND HTTP 0 dua kali lalu berhasil -> dicoba ulang, akhirnya terkirim ==\n";
$pdo->exec('DELETE FROM ' . WaOutbox::TABLE);
$pdo->exec('DELETE FROM ' . WaOutbox::ALERT_TABLE);
$pdo->exec('DELETE FROM ci_broadcast_log');
putenv('WA_GATEWAY_SEND_TOKEN=token-tiruan');
WaGateway::reset();
WaGateway::setTransport(function (string $url, string $token, string $phone, string $pesan, int $timeout) {
    if (strpos($url, '/health') !== false) {
        return ['http' => 200, 'body' => '{"ok":true}', 'err' => ''];
    }
    $GLOBALS['_panggilan'] = ($GLOBALS['_panggilan'] ?? 0) + 1;
    if (strpos($url, '/api/send-message') !== false) {
        if (strpos((string) $pesan, '[PERINGATAN HRIS]') === 0) {
            $GLOBALS['_dmPeringatan'] = ($GLOBALS['_dmPeringatan'] ?? 0) + 1;   // DM peringatan ke Owner
        } else {
            $GLOBALS['_kirim'] = ($GLOBALS['_kirim'] ?? 0) + 1;                 // kiriman ke pelanggan
        }
    }
    $skrip = $GLOBALS['_balasan'] ?? [];
    if ($skrip) {
        return array_shift($GLOBALS['_balasan']);
    }
    return ['http' => 200, 'body' => '{"status":true,"message":"Message is pending and waiting to be processed"}', 'err' => ''];
});

/** Jalankan perintah nyata `php spark wa:outbox --limit=5` (tanpa CI4 CLI). */
$kuras = function () {
    $cmd = new \App\Commands\WaOutboxDrain();
    $cmd->run(['--limit=5']);
};

$idBot = antrekanBalasanGagal('62895384314416', $pesanA, 0, 'http://jembatan-contoh.local/api/send-message');
$GLOBALS['_panggilan'] = 0; $GLOBALS['_kirim'] = 0;
$GLOBALS['_balasan'] = [['http' => 0, 'body' => '', 'err' => 'Connection refused']];   // SEND HTTP 0
echo "  -- jalan 1 (HTTP 0) --\n";
$kuras();
$b = barisPertama($pdo);
cek('percobaan ke-2 tercatat, masih pending', (int) ($b['attempts'] ?? 0) === 2 && ($b['status'] ?? '') === 'pending',
    json_encode([$b['attempts'] ?? '', $b['status'] ?? '']));
cek('kesalahan terakhir = HTTP 0', (int) ($b['last_http'] ?? -1) === 0, (string) ($b['last_http'] ?? ''));
cek('belum ada peringatan gagal permanen', (int) $pdo->query('SELECT COUNT(*) FROM ' . WaOutbox::ALERT_TABLE)->fetchColumn() === 0);

echo "  -- jalan 2 (jembatan sembuh) --\n";
$GLOBALS['_balasan'] = [];
$kuras();
$b = barisPertama($pdo);
cek('baris antrean ditandai terkirim', ($b['status'] ?? '') === 'sent' && ($b['sent_at'] ?? null) !== null,
    json_encode([$b['status'] ?? '', $b['sent_at'] ?? '']));
cek('tidak ada lagi baris pending', (int) (WaOutbox::ringkas()['pending'] ?? 0) === 0, json_encode(WaOutbox::ringkas()));
$logKirim = $pdo->query('SELECT status, response FROM ci_broadcast_log ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
cek('kiriman tercatat success', ($logKirim['status'] ?? '') === 'success', json_encode($logKirim));
$riwayat = $pdo->query('SELECT content FROM bot_wa_history ORDER BY id DESC LIMIT 1')->fetchColumn();
cek('isi pesan saat dikirim ulang TIDAK berubah', $riwayat === $pesanA, substr((string) $riwayat, 0, 60));
cek('percobaan nyata ke jembatan = 2 (sekali saat HTTP 0 + sekali saat sembuh), tidak dihajar berulang',
    $GLOBALS['_kirim'] === 2, 'kirim=' . $GLOBALS['_kirim']);

echo "\n== 6. Gagal terus -> berhenti setelah batas percobaan + TEPAT SATU peringatan ==\n";
$pdo->exec('DELETE FROM ' . WaOutbox::TABLE);
$pdo->exec('DELETE FROM ' . WaOutbox::ALERT_TABLE);
$idMacet = WaOutbox::simpan('bot_balasan', '6280000000011', '', 'pesan yang tidak mau terkirim', 0, 'SEND HTTP 0',
    'bot_balasan:6280000000011:' . date('Ymd') . ':ujigagal');
WaGateway::reset();
$GLOBALS['_panggilan'] = 0; $GLOBALS['_kirim'] = 0; $GLOBALS['_dmPeringatan'] = 0;
$GLOBALS['_balasan'] = [
    ['http' => 0, 'body' => '', 'err' => 'Connection refused'],
    ['http' => 0, 'body' => '', 'err' => 'Connection refused'],
    ['http' => 0, 'body' => '', 'err' => 'Connection refused'],
];
echo "  -- jalan 1 (gagal ke-2) --\n";
$kuras();
echo "  -- jalan 2 (gagal ke-3 = batas) --\n";
$kuras();
$b = barisPertama($pdo);
cek('berhenti sebagai dropped tepat di percobaan ke-3', ($b['status'] ?? '') === 'dropped' && (int) $b['attempts'] === 3,
    json_encode([$b['status'] ?? '', $b['attempts'] ?? '']));
$alerts = $pdo->query("SELECT COUNT(*) FROM " . WaOutbox::ALERT_TABLE . " WHERE alert_key LIKE 'outbox_gagal_permanen:%'")->fetchColumn();
cek('TEPAT SATU peringatan gagal permanen', (int) $alerts === 1, 'peringatan=' . $alerts);
$isiPeringatan = $pdo->query("SELECT message, context FROM " . WaOutbox::ALERT_TABLE . " WHERE alert_key LIKE 'outbox_gagal_permanen:%' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
cek('peringatan memuat nomor + asal (bisa ditindaklanjuti manusia)',
    strpos((string) $isiPeringatan['message'], '6280000000011') !== false && strpos((string) $isiPeringatan['context'], 'bot_balasan') !== false,
    (string) $isiPeringatan['message']);

$panggilanSebelum = (int) $GLOBALS['_panggilan'];
$kirimSebelum = (int) $GLOBALS['_kirim'];
echo "  -- jalan 3 (sesudah dropped) --\n";
$kuras();
$alerts2 = (int) $pdo->query("SELECT COUNT(*) FROM " . WaOutbox::ALERT_TABLE . " WHERE alert_key LIKE 'outbox_gagal_permanen:%'")->fetchColumn();
cek('tidak ada kiriman ulang untuk baris dropped', (int) $GLOBALS['_kirim'] === $kirimSebelum, 'kirim=' . $GLOBALS['_kirim']);
cek('peringatan tidak digandakan pada jam yang sama', $alerts2 === 1, 'peringatan=' . $alerts2);
cek('percobaan nyata ke jembatan = 2 (sebelum batas), bukan berulang', $kirimSebelum === 2, 'kirim=' . $kirimSebelum);
cek('peringatan benar-benar DIKIRIM ke Owner (kanal yang sudah ada), tepat satu',
    (int) ($GLOBALS['_dmPeringatan'] ?? 0) === 1, 'dm=' . ($GLOBALS['_dmPeringatan'] ?? 0));
echo "  catatan: baris dropped id=$idMacet, peringatan baris="
    . (int) $pdo->query('SELECT COUNT(*) FROM ' . WaOutbox::ALERT_TABLE)->fetchColumn() . "\n";

echo "\nRingkasan: $lulus lulus, $gagal gagal\n";
@unlink($berkasDb);
@unlink($berkasFungsi);
exit($gagal === 0 ? 0 : 1);
