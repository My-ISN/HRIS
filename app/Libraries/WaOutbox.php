<?php

namespace App\Libraries;

use PDO;
use Throwable;

/**
 * WaOutbox — antrean kirim WhatsApp yang aman (cadangan bila jalur kirim gagal).
 *
 * Kenapa ada
 * ----------
 * Jalur kirim lama (penyedia `sby.wablas.com`) menjawab gagal 100% selama
 * perangkatnya tidak tersambung, dan karena kegagalan itu tidak pernah
 * "mengendap" di mana pun, cron yang jalan tiap menit mengulang nomor yang sama
 * terus-menerus: 4.543 percobaan gagal pada 15 Okt 2026 (4.517 di antaranya
 * `follow_up_sewa`), padahal penerimanya hanya belasan orang.
 *
 * Kelas ini menyimpan setiap pesan yang gagal ke tabel `ci_wa_outbox`, membatasi
 * tolak-ulang per (asal, nomor), dan menyediakan peringatan berjenjang. Kirim
 * yang bernasib buruk tidak pernah ditandai berhasil — pemanggilnya menerima
 * `ok = false` dari {@see WaGateway::kirim()}.
 *
 * Kelas ini murni PDO supaya bisa diuji lepas aplikasi: `tools/uji_wa_outbox.php`
 * menyuntikkan SQLite + transport palsu (tanpa jaringan, tanpa pelanggan).
 */
final class WaOutbox
{
    public const TABLE       = 'ci_wa_outbox';
    public const ALERT_TABLE = 'ci_wa_alert_log';

    /** Batas tolak-ulang per pesan sebelum dinyatakan gagal permanen ('dropped'). */
    public const MAX_ATTEMPTS = 3;
    /** Jeda minimum antar percobaan untuk (asal, nomor) yang sama, dalam detik. */
    public const COOLDOWN_SECONDS = 1800;
    /** Antrean tertunggak melewati ini -> peringatan. */
    public const ALERT_BACKLOG_LIMIT = 25;
    /** Jeda tolak-ulang mentok di sini (6 jam) walau percobaan terus bertambah. */
    public const BACKOFF_MAX_SECONDS = 21600;

    /** @var callable|null */
    private static $pdoProvider = null;
    private static ?PDO $pdoCache = null;

    // ───────────────────────── pengaturan (untuk uji) ───────────────────────

    /** Sumber PDO: diuji lepas aplikasi dengan SQLite; di produksi dari CI4. */
    public static function setPdoProvider(?callable $provider): void
    {
        self::$pdoProvider = $provider;
        self::$pdoCache = null;
    }

    public static function pdo(): ?PDO
    {
        if (self::$pdoProvider !== null) {
            try {
                $pdo = (self::$pdoProvider)();
                if ($pdo instanceof PDO) {
                    return $pdo;
                }
                // Penyedia hadir tapi tidak memberi PDO (mis. PDO webhook sudah mati):
                // jangan langsung menyerah — coba sambungan dari setelan CodeIgniter.
            } catch (Throwable $e) {
                self::log('error', 'antrean: penyedia PDO gagal — ' . $e->getMessage());
            }
        }
        if (self::$pdoCache instanceof PDO) {
            return self::$pdoCache;
        }
        try {
            $koneksi = \Config\Database::connect()->getConnection();
            if ($koneksi instanceof PDO) {
                self::$pdoCache = $koneksi;
                return $koneksi;
            }
            // Produksi memakai driver **MySQLi** (`app/Config/Database.php` di server),
            // jadi getConnection() mengembalikan objek mysqli — bukan PDO. Tanpa cabang
            // di bawah, pdo() SELALU null di produksi dan antrean diam-diam tidak
            // menulis apa pun (gejala: `ci_wa_outbox` kosong walau ada kiriman gagal,
            // tidak ada baris peringatan). Ditemukan 15 Okt 2026.
            $pdo = self::pdoDariSetelanCi();
            if ($pdo instanceof PDO) {
                self::$pdoCache = $pdo;
                return $pdo;
            }
            self::log('error', 'antrean: sambungan basis data bukan PDO dan PDO cadangan tidak bisa dibangun — antrean tidak menulis.');
            return null;
        } catch (Throwable $e) {
            self::log('error', 'antrean: koneksi database gagal — ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Bangun PDO dari setelan basis data CodeIgniter yang SEDANG dipakai.
     *
     * Dipakai hanya bila `Config\Database::connect()->getConnection()` bukan PDO
     * (driver MySQLi di produksi). Setelannya dibaca dari grup yang sama
     * (`defaultGroup`), bukan setelan kedua — jadi tidak ada alamat/kredensial baru
     * yang perlu dijaga dan `app/Config/Database.php` di server tidak disentuh.
     */
    private static function pdoDariSetelanCi(): ?PDO
    {
        if (! function_exists('config') || ! class_exists('\\Config\\Database')) {
            return null;
        }
        try {
            $setelan  = config(\Config\Database::class);
            $namaGrup = (string) ($setelan->defaultGroup ?? 'default');
            $grup     = (array) ($setelan->{$namaGrup} ?? []);
        } catch (Throwable $e) {
            return null;
        }
        $driver = strtolower((string) ($grup['DBDriver'] ?? ''));
        if ($driver !== 'mysqli' && $driver !== 'mariadb') {
            return null;                       // selain MySQL/MariaDB: jangan menebak DSN
        }
        if (! in_array('mysql', PDO::getAvailableDrivers(), true)) {
            return null;                       // ekstensi pdo_mysql tidak tersedia
        }
        $host = (string) ($grup['hostname'] ?? '');
        $nama = (string) ($grup['database'] ?? '');
        if ($host === '' || $nama === '') {
            return null;
        }
        try {
            $pdo = new PDO(
                'mysql:host=' . $host . ';port=' . (int) ($grup['port'] ?? 3306)
                . ';dbname=' . $nama . ';charset=' . (string) ($grup['charset'] ?? 'utf8mb4'),
                (string) ($grup['username'] ?? ''),
                (string) ($grup['password'] ?? '')
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $pdo;
        } catch (Throwable $e) {
            self::log('error', 'antrean: PDO cadangan dari setelan CI gagal — ' . $e->getMessage());
            return null;
        }
    }

    public static function env(string $nama, string $bawaan = ''): string
    {
        $nilai = $_ENV[$nama] ?? $_SERVER[$nama] ?? getenv($nama);
        if ($nilai === false || $nilai === null || $nilai === '') {
            return $bawaan;
        }
        return trim((string) $nilai);
    }

    public static function log(string $level, string $pesan): void
    {
        if (function_exists('log_message')) {
            log_message($level, '[wa-gateway] ' . $pesan);
            return;
        }
        @file_put_contents('php://stderr', '[wa-gateway][' . $level . '] ' . $pesan . PHP_EOL);
    }

    // ───────────────────────── antrean ──────────────────────────────────────

    /**
     * Simpan pesan gagal ke antrean. Kembalian: id baris (0 bila gagal simpan).
     *
     * Tanpa `$kunci`, baris yang sama pada hari yang sama dinaikkan `attempts`-nya,
     * bukan digandakan — supaya antrean tidak membengkak oleh satu nomor.
     *
     * `$kunci` dipakai pemanggil yang mengirim BEBERAPA pesan berbeda ke satu nomor
     * (balasan bot): tiap isi pesan harus jadi barisnya sendiri, sebab baris yang
     * digabung hanya menyimpan `message_text` yang PERTAMA — pesan kedua ikut hilang
     * (kejadian nyata 15 Okt 2026 19:24: dua balasan ke 62895384314416 sama-sama
     * `SEND HTTP 0`). Untuk balasan bot kuncinya karena itu memuat sidik isi pesan.
     */
    public static function simpan(string $asal, string $phone, string $nama, string $pesan, int $http = 0, string $error = '', ?string $kunci = null): int
    {
        $pdo = self::pdo();
        if ($pdo === null) {
            return 0;
        }
        self::ensureSchema($pdo);
        $kini   = date('Y-m-d H:i:s');
        $dedupe = ($kunci !== null && $kunci !== '')
            ? substr($kunci, 0, 190)
            : substr($asal . ':' . $phone . ':' . date('Ymd'), 0, 190);
        try {
            $cari = $pdo->prepare('SELECT id, attempts, max_attempts FROM ' . self::TABLE . ' WHERE dedupe_key = ? LIMIT 1');
            $cari->execute([$dedupe]);
            $baris = $cari->fetch(PDO::FETCH_ASSOC);
            if ($baris) {
                // Jatah percobaan DIHORMATI juga di jalur dedupe ini. Dulu attempts
                // naik tanpa batas sementara status tetap 'pending', jadi baris
                // seperti (attempts 6 / max 3) tak pernah dipilih penguras dan
                // menggantung selamanya — 23 baris sejak 18 Okt 2026. Sekarang
                // habis jatah = 'dropped' (gagal permanen, tidak diulang).
                $habis = (((int) $baris['attempts']) + 1) >= ((int) $baris['max_attempts']);
                $stmt = $pdo->prepare(
                    'UPDATE ' . self::TABLE . ' SET attempts = attempts + 1, status = ?, last_http = ?, last_error = ?, updated_at = ? WHERE id = ?'
                );
                $stmt->execute([$habis ? 'dropped' : 'pending', $http, substr($error, 0, 500), $kini, $baris['id']]);
                return (int) $baris['id'];
            }
            $stmt = $pdo->prepare(
                'INSERT INTO ' . self::TABLE
                . ' (dedupe_key, asal, phone, nama, message_text, status, attempts, max_attempts, last_http, last_error, created_at, updated_at)'
                . ' VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([$dedupe, $asal, $phone, $nama, $pesan, 'pending', 1, self::MAX_ATTEMPTS, $http, substr($error, 0, 500), $kini, $kini]);
            return (int) $pdo->lastInsertId();
        } catch (Throwable $e) {
            self::log('error', 'antrean: gagal menyimpan pesan (' . $e->getMessage() . ')');
            return 0;
        }
    }

    /** Baris antrean yang siap dicoba (belum habis batas percobaan). */
    public static function ambil(int $limit = 20, int $jedaDetik = 0): array
    {
        $pdo = self::pdo();
        if ($pdo === null) {
            return [];
        }
        self::ensureSchema($pdo);
        $limit = max(1, min(200, $limit));
        $sejak = date('Y-m-d H:i:s', time() - max(0, $jedaDetik));
        try {
            // Sapu baris mati: 'pending' yang jatah percobaannya sudah habis tak
            // akan pernah dipilih SELECT di bawah, jadi dulu mereka menumpuk
            // sebagai antrean palsu (23 baris, 18 Okt-23 Nov 2026) dan laporan
            // "pending" tidak pernah turun. Sekarang dinyatakan gagal permanen.
            $pdo->prepare(
                'UPDATE ' . self::TABLE . " SET status = 'dropped', updated_at = ?"
                . " WHERE status = 'pending' AND attempts >= max_attempts"
            )->execute([date('Y-m-d H:i:s')]);
            $stmt = $pdo->prepare(
                'SELECT * FROM ' . self::TABLE . " WHERE status = 'pending' AND attempts < max_attempts AND updated_at <= ?"
                . ' ORDER BY updated_at ASC, id ASC LIMIT ' . $limit
            );
            $stmt->execute([$sejak]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            self::log('error', 'antrean: gagal membaca baris (' . $e->getMessage() . ')');
            return [];
        }
    }

    public static function tandaiTerkirim(int $id): void
    {
        $pdo = self::pdo();
        if ($pdo === null || $id <= 0) {
            return;
        }
        try {
            $kini = date('Y-m-d H:i:s');
            $stmt = $pdo->prepare('UPDATE ' . self::TABLE . " SET status = 'sent', sent_at = ?, updated_at = ?, last_error = NULL WHERE id = ?");
            $stmt->execute([$kini, $kini, $id]);
        } catch (Throwable $e) {
        }
    }

    /**
     * Naikkan percobaan; habis batas -> 'dropped' (gagal permanen, tidak diulang lagi).
     *
     * Kembalian `true` = baris ini BARU SAJA menjadi gagal permanen. Dipakai pemanggil
     * (penguras antrean) untuk menaikkan peringatan ke manusia TEPAT SEKALI.
     */
    public static function tandaiGagal(int $id, int $http, string $error): bool
    {
        $pdo = self::pdo();
        if ($pdo === null || $id <= 0) {
            return false;
        }
        try {
            $stmt = $pdo->prepare('SELECT attempts, max_attempts FROM ' . self::TABLE . ' WHERE id = ?');
            $stmt->execute([$id]);
            $baris = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$baris) {
                return false;
            }
            // habis = setelah kegagalan ini, jatah percobaan (max_attempts) terpakai
            $habis = (((int) $baris['attempts']) + 1) >= ((int) $baris['max_attempts']);
            $stmt = $pdo->prepare(
                'UPDATE ' . self::TABLE . ' SET attempts = attempts + 1, status = ?, last_http = ?, last_error = ?, updated_at = ? WHERE id = ?'
            );
            $stmt->execute([$habis ? 'dropped' : 'pending', $http, substr($error, 0, 500), date('Y-m-d H:i:s'), $id]);
            return $habis;
        } catch (Throwable $e) {
            return false;
        }
    }

    /** Ringkasan antrean per status: ['pending'=>n, 'sent'=>n, 'dropped'=>n]. */
    public static function ringkas(): array
    {
        $pdo = self::pdo();
        if ($pdo === null) {
            return [];
        }
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->query('SELECT status, COUNT(*) n FROM ' . self::TABLE . ' GROUP BY status');
            $keluar = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $keluar[$r['status']] = (int) $r['n'];
            }
            return $keluar;
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Jeda tolak-ulang yang MAKIN PANJANG tiap percobaan: 30 mnt, 1 jam, 2 jam,
     * 4 jam, lalu mentok 6 jam ({@see BACKOFF_MAX_SECONDS}). Inilah sisi "jeda
     * makin panjang" pada jalur kirim — bukan hanya batas jumlah percobaan.
     */
    public static function jedaTolakUlang(int $percobaan, int $dasar = self::COOLDOWN_SECONDS): int
    {
        $percobaan = max(1, $percobaan);
        $dasar     = max(1, $dasar);
        return (int) min($dasar * (2 ** ($percobaan - 1)), self::BACKOFF_MAX_SECONDS);
    }

    /** Berapa kali (asal, nomor) ini sudah dicoba — dasar panjangnya jeda. */
    public static function percobaanSebelumnya(string $asal, string $phone): int
    {
        if ($asal === '' || $phone === '') {
            return 0;
        }
        $pdo = self::pdo();
        if ($pdo === null) {
            return 0;
        }
        try {
            $stmt = $pdo->prepare('SELECT MAX(attempts) FROM ' . self::TABLE . ' WHERE asal = ? AND phone = ?');
            $stmt->execute([$asal, $phone]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Boleh mencoba mengirim sekarang? Menolak bila (asal, nomor) yang sama sudah
     * dicoba/diantre dalam jeda terakhir — dan jeda itu bertambah panjang seiring
     * percobaan sebelumnya. Inilah pagar yang mencegah puluhan percobaan per menit
     * untuk nomor yang sama seperti 15 Okt 2026.
     */
    public static function bolehDicoba(string $asal, string $phone, int $cooldown = self::COOLDOWN_SECONDS): bool
    {
        if ($asal === '' || $phone === '') {
            return true;
        }
        $pdo = self::pdo();
        if ($pdo === null) {
            return true;
        }
        $jeda  = self::jedaTolakUlang(max(1, self::percobaanSebelumnya($asal, $phone)), $cooldown);
        $batas = date('Y-m-d H:i:s', time() - $jeda);
        try {
            $stmt = $pdo->prepare('SELECT 1 FROM ' . self::TABLE . ' WHERE asal = ? AND phone = ? AND updated_at >= ? LIMIT 1');
            $stmt->execute([$asal, $phone, $batas]);
            if ($stmt->fetchColumn() !== false) {
                return false;
            }
        } catch (Throwable $e) {
            // tabel belum ada -> jangan menghalangi
        }
        try {
            $stmt = $pdo->prepare(
                "SELECT 1 FROM ci_broadcast_log WHERE broadcast_key = ? AND phone = ? AND status = 'failed' AND sent_at >= ? LIMIT 1"
            );
            $stmt->execute([$asal, $phone, $batas]);
            if ($stmt->fetchColumn() !== false) {
                return false;
            }
        } catch (Throwable $e) {
        }
        return true;
    }

    // ───────────────────────── peringatan ───────────────────────────────────

    /**
     * Catat peringatan sekali per jam per jenis. Kembalian false bila baris untuk
     * jam itu sudah ada (pemanggil tidak boleh mengirim ulang DM).
     */
    public static function catatPeringatan(string $jenis, string $pesan, array $konteks = [], string $level = 'critical'): bool
    {
        $pdo = self::pdo();
        if ($pdo === null) {
            return true;   // tanpa DB: tetap naikkan lewat log
        }
        self::ensureSchema($pdo);
        $kunci = substr($jenis . ':' . date('YmdH'), 0, 190);
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO ' . self::ALERT_TABLE . ' (alert_key, level, message, context, created_at) VALUES (?,?,?,?,?)'
            );
            $stmt->execute([$kunci, $level, substr($pesan, 0, 500), json_encode($konteks, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s')]);
            return true;
        } catch (Throwable $e) {
            return false;  // sudah ada untuk jam ini
        }
    }

    // ───────────────────────── skema ────────────────────────────────────────

    /** Buat tabel antrean + peringatan bila belum ada (MySQL maupun SQLite). */
    public static function ensureSchema(?PDO $pdo = null): bool
    {
        $pdo = $pdo ?: self::pdo();
        if ($pdo === null) {
            return false;
        }
        try {
            $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        } catch (Throwable $e) {
            $driver = '';
        }
        if ($driver === 'sqlite') {
            try {
                $pdo->exec('CREATE TABLE IF NOT EXISTS ' . self::TABLE . ' (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    dedupe_key TEXT UNIQUE NOT NULL,
                    asal TEXT NOT NULL DEFAULT "",
                    phone TEXT NOT NULL,
                    nama TEXT,
                    message_text TEXT NOT NULL,
                    status TEXT NOT NULL DEFAULT "pending",
                    attempts INTEGER NOT NULL DEFAULT 0,
                    max_attempts INTEGER NOT NULL DEFAULT 3,
                    last_http INTEGER,
                    last_error TEXT,
                    created_at TEXT,
                    updated_at TEXT,
                    sent_at TEXT
                )');
                $pdo->exec('CREATE TABLE IF NOT EXISTS ' . self::ALERT_TABLE . ' (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    alert_key TEXT UNIQUE NOT NULL,
                    level TEXT,
                    message TEXT,
                    context TEXT,
                    created_at TEXT
                )');
                return true;
            } catch (Throwable $e) {
                self::log('error', 'skema antrean (sqlite) gagal dibuat — ' . $e->getMessage());
                return false;
            }
        }
        try {
            $pdo->exec('CREATE TABLE IF NOT EXISTS ' . self::TABLE . ' (
                id INT AUTO_INCREMENT PRIMARY KEY,
                dedupe_key VARCHAR(191) NOT NULL,
                asal VARCHAR(64) NOT NULL DEFAULT "",
                phone VARCHAR(30) NOT NULL,
                nama VARCHAR(120) DEFAULT NULL,
                message_text TEXT NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT "pending",
                attempts INT NOT NULL DEFAULT 0,
                max_attempts INT NOT NULL DEFAULT 3,
                last_http INT DEFAULT NULL,
                last_error VARCHAR(500) DEFAULT NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                sent_at DATETIME DEFAULT NULL,
                UNIQUE KEY uq_wa_outbox_dedupe (dedupe_key),
                KEY idx_wa_outbox_status (status, attempts, updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            $pdo->exec('CREATE TABLE IF NOT EXISTS ' . self::ALERT_TABLE . ' (
                id INT AUTO_INCREMENT PRIMARY KEY,
                alert_key VARCHAR(191) NOT NULL,
                level VARCHAR(20) DEFAULT NULL,
                message VARCHAR(500) DEFAULT NULL,
                context TEXT,
                created_at DATETIME NULL,
                UNIQUE KEY uq_wa_alert_key (alert_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            return true;
        } catch (Throwable $e) {
            self::log('error', 'skema antrean gagal dibuat — ' . $e->getMessage());
            return false;
        }
    }
}
