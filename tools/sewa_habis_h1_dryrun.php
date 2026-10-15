<?php
/**
 * Jalankan MODE UJI pengingat "masa sewa berakhir H-1" dari terminal.
 *
 * Aman: hanya SELECT ke database (mendaftar penerima + menampilkan pesan hasil
 * render). TIDAK memanggil WAHA/Wablas/Fonnte, TIDAK menulis ci_broadcast_log,
 * dan TIDAK pernah menampilkan sandi/token.
 *
 * Contoh:
 *   php tools/sewa_habis_h1_dryrun.php                          # H-1 = besok
 *   php tools/sewa_habis_h1_dryrun.php --tanggal=2026-10-17     # H-1 tanggal tertentu
 *   php tools/sewa_habis_h1_dryrun.php --pratinjau=855          # lihat pesan 1 sewa
 *   php tools/sewa_habis_h1_dryrun.php --json                    # keluaran JSON
 *
 * Sumber kredensial database (tidak dicetak ke layar):
 *   1. --env-file=/path/.env  dengan kunci ISKOM_DB_HOST/PORT/USER/PASS/NAME
 *   2. variabel lingkungan ISKOM_DB_* yang sudah ada
 */

require_once __DIR__ . '/../app/Libraries/SewaHabisH1Reminder.php';

use App\Libraries\SewaHabisH1Reminder;

$arg = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z_\-]+)(?:=(.*))?$/', $a, $m)) $arg[$m[1]] = $m[2] ?? '1';
}
$targetDate = $arg['tanggal'] ?? null;
$pratinjau  = isset($arg['pratinjau']) ? (int) $arg['pratinjau'] : 0;
$sebagaiJson = isset($arg['json']);

// ── Baca kredensial DB dari berkas .env (tidak pernah dicetak) ────────────────
function env_iskom(array $arg): array
{
    $env = [];
    $path = $arg['env-file'] ?? getenv('ISKOM_DB_ENV_FILE') ?: '/home/ridwan404/agent-dashboard/.env';
    if (is_readable($path)) {
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
            $baris = trim($baris);
            if ($baris === '' || $baris[0] === '#' || !str_contains($baris, '=')) continue;
            [$k, $v] = explode('=', $baris, 2);
            $env[trim($k)] = trim(trim($v), "\"'");
        }
    }
    foreach (['ISKOM_DB_HOST', 'ISKOM_DB_PORT', 'ISKOM_DB_USER', 'ISKOM_DB_PASS', 'ISKOM_DB_NAME'] as $k) {
        $v = getenv($k);
        if ($v !== false && $v !== '') $env[$k] = $v;
    }
    return $env;
}

$env = env_iskom($arg);
foreach (['ISKOM_DB_HOST', 'ISKOM_DB_USER', 'ISKOM_DB_NAME'] as $k) {
    if (empty($env[$k])) {
        fwrite(STDERR, "Kredensial database tidak lengkap ({$k} kosong). Pakai --env-file=/path/.env\n");
        exit(2);
    }
}

try {
    $pdo = new PDO(
        'mysql:host=' . $env['ISKOM_DB_HOST'] . ';port=' . ($env['ISKOM_DB_PORT'] ?? '3306')
        . ';dbname=' . $env['ISKOM_DB_NAME'] . ';charset=utf8mb4',
        $env['ISKOM_DB_USER'],
        $env['ISKOM_DB_PASS'] ?? '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 15]
    );
} catch (Throwable $e) {
    fwrite(STDERR, "Gagal konek database: " . $e->getMessage() . "\n");
    exit(2);
}

// Mode uji: flag enabled/dry_run dipaksa ke keadaan aman (tidak bisa kirim).
$rem = new SewaHabisH1Reminder($pdo, ['enabled' => false, 'dry_run' => true]);
$setelan = $rem->muatSetelan();
$template = $rem->templateAktif($setelan);
$tanggal = $rem->tanggalTarget($targetDate);

if ($pratinjau > 0) {
    $hasil = $rem->pratinjau($pratinjau, $template);
    if (!$hasil['ada']) {
        fwrite(STDERR, "Sewa rental_id={$pratinjau} tidak ditemukan.\n");
        exit(3);
    }
    if ($sebagaiJson) {
        echo json_encode($hasil, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
        exit(0);
    }
    echo "=== PRATINJAU rental_id={$pratinjau} ===\n";
    echo "Nama        : {$hasil['nama']}\n";
    echo "Sapaan      : {$hasil['sapaan']}\n";
    echo "Jenis sewa  : {$hasil['jenis_sewa']}\n";
    echo "Unit        : {$hasil['jumlah_unit']}\n";
    echo "Nomor       : " . substr($hasil['phone'], 0, 4) . '****' . substr($hasil['phone'], -3) . "\n";
    echo "Selesai     : {$hasil['tanggal_selesai']} (sumber: {$hasil['sumber_tanggal']})\n";
    echo "Status      : {$hasil['status']} / approve {$hasil['status_approve']}\n";
    if (!empty($hasil['peringatan'])) echo "Peringatan  : {$hasil['peringatan']}\n";
    echo "--- PESAN ---\n{$hasil['pesan']}\n-------------\n";
    exit(0);
}

$rencana = $rem->rencana($tanggal, $template);

if ($sebagaiJson) {
    echo json_encode($rencana, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
    exit(0);
}

echo "=== MODE UJI: pengingat masa sewa berakhir H-1 ===\n";
echo "Waktu sekarang   : " . date('Y-m-d H:i:s') . " (dalam jam kirim: " . ($rem->dalamJamKirim() ? 'ya' : 'tidak') . ")\n";
echo "Target (H-1 dari): " . $rencana['target_date'] . " (" . $rencana['hari'] . ", " . $rencana['target_indo'] . ")\n";
echo "Setelan baris    : " . ($setelan['ada'] ? 'ada' : 'BELUM ADA (pakai bawaan, is_active=0)')
   . " | is_active=" . $setelan['is_active']
   . " | enabled=" . (!empty($setelan['cfg']['enabled']) ? '1' : '0')
   . " | dry_run=" . (!empty($setelan['cfg']['dry_run']) ? '1' : '0') . "\n";
echo "Penerima siap    : {$rencana['jumlah_siap']}\n";
echo "Dilewati         : {$rencana['jumlah_dilewati']}\n";
echo "Sudah dicoba      : {$rencana['jumlah_terkirim']} (ada percobaan kirim hari ini di ci_broadcast_log)\n\n";

foreach ($rencana['siap'] as $i => $p) {
    $n = $i + 1;
    echo "─────────────────────────────────────────────\n";
    echo "#{$n} {$p['nama']}  [{$p['jenis_sewa']}, {$p['jumlah_unit']}]\n";
    echo "    rental_id={$p['rental_id']} kunci_log={$p['kunci']}\n";
    echo "    selesai {$p['tanggal_selesai']} (sumber: {$p['sumber_tanggal']})\n";
    echo "    nomor " . substr($p['phone'], 0, 4) . '****' . substr($p['phone'], -3) . "\n";
    echo "    --- pesan terkirim nanti ---\n";
    foreach (explode("\n", $p['pesan']) as $baris) echo '    ' . $baris . "\n";
}

foreach ($rencana['sudah_terkirim'] as $p) {
    echo "⏭️  DILEWATI (anti-dobel) {$p['nama']} — {$p['alasan']}\n";
}
foreach ($rencana['dilewati'] as $p) {
    echo "⏭️  DILEWATI {$p['nama']} (rental_id={$p['rental_id']}) — {$p['alasan']}\n";
}
echo "\nCatatan: mode uji tidak memanggil WAHA dan tidak menulis ci_broadcast_log.\n";
echo "Pengiriman nyata hanya jalan kalau flag enabled=1 DAN dry_run=0 DAN is_active=1 (ACC Owner).\n";
