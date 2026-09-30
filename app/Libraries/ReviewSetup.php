<?php

namespace App\Libraries;

/**
 * Setup modul Kuesioner / Review Pelanggan.
 *  - ensure()  : migrasi skema otomatis (kolom/tabel baru) — dijalankan sekali, ditandai schema_version
 *  - get/set   : pengaturan (tabel rental_review_settings)
 *  - defaultQuestions()/seedDefaults() : 10 pertanyaan bawaan (skala 1-5)
 *
 * Tabel lama (rental_review_questions, rental_reviews, rental_review_answers) tidak dihapus / diubah datanya.
 */
class ReviewSetup
{
    public const SCHEMA_VERSION = 1;

    public const CATEGORIES = [
        'data_diri' => 'Data Diri',
        'kurir'     => 'Kurir / Pengiriman',
        'laptop'    => 'Laptop / Unit',
        'layanan'   => 'Layanan',
        'proses'    => 'Proses & Pembayaran',
        'saran'     => 'Saran',
    ];

    public const RETURNED_STATUSES = ['pengembalian', 'completed', 'selesai'];

    // ─────────────────────────────────────────────────────────────
    // Migrasi skema
    // ─────────────────────────────────────────────────────────────

    public static function ensure(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            $db = \Config\Database::connect();
            $db->query("CREATE TABLE IF NOT EXISTS rental_review_settings (
                setting_key   VARCHAR(50)  NOT NULL,
                setting_value VARCHAR(255) NOT NULL DEFAULT '',
                updated_at    DATETIME NULL,
                PRIMARY KEY (setting_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $row = $db->table('rental_review_settings')->where('setting_key', 'schema_version')->get()->getRowArray();
            if ($row && (int) $row['setting_value'] >= self::SCHEMA_VERSION) {
                return;
            }

            if (self::migrate($db)) {
                self::set('schema_version', (string) self::SCHEMA_VERSION);
            }
        } catch (\Throwable $e) {
            log_message('error', 'ReviewSetup::ensure: ' . $e->getMessage());
        }
    }

    private static function migrate($db): bool
    {
        $ok = true;
        $run = function (string $sql) use ($db, &$ok) {
            try {
                $db->query($sql);
            } catch (\Throwable $e) {
                $ok = false;
                log_message('error', 'ReviewSetup::migrate [' . $sql . '] ' . $e->getMessage());
            }
        };

        // 1. Kolom baru pada rental_review_questions
        $addedActiveCols = false;
        $cols = [
            'sort_order'  => "INT NOT NULL DEFAULT 0",
            'is_active'   => "TINYINT(1) NOT NULL DEFAULT 1",
            'is_required' => "TINYINT(1) NOT NULL DEFAULT 1",
            'label_min'   => "VARCHAR(60) NULL",
            'label_max'   => "VARCHAR(60) NULL",
        ];
        foreach ($cols as $name => $ddl) {
            if (!$db->fieldExists($name, 'rental_review_questions')) {
                $run("ALTER TABLE rental_review_questions ADD COLUMN {$name} {$ddl}");
                if ($name === 'is_required') {
                    $addedActiveCols = true;
                }
            }
        }
        // Urutan awal = id; perilaku lama: rating wajib, teks opsional
        $run("UPDATE rental_review_questions SET sort_order = id WHERE sort_order = 0");
        if ($addedActiveCols) {
            $run("UPDATE rental_review_questions SET is_required = IF(question_type = 'rating', 1, 0)");
        }

        // 2. category: bila ENUM ubah ke VARCHAR agar kategori baru (layanan, proses) bisa dipakai
        try {
            $col = $db->query("SHOW COLUMNS FROM rental_review_questions LIKE 'category'")->getRowArray();
            if ($col && stripos((string) ($col['Type'] ?? ''), 'enum') === 0) {
                $run("ALTER TABLE rental_review_questions MODIFY category VARCHAR(30) NOT NULL DEFAULT 'laptop'");
            }
        } catch (\Throwable $e) {
            $ok = false;
        }

        // 3. Review terhubung ke rental & evaluasi admin/bot
        foreach ([
            'rental_id'        => 'INT UNSIGNED NULL',
            'renter_id'        => 'INT UNSIGNED NULL',
            'kesesuaian_admin' => "VARCHAR(50) NULL DEFAULT 'sudah_sesuai'",
            'masukan_admin'    => 'TEXT NULL',
        ] as $name => $ddl) {
            if (!$db->fieldExists($name, 'rental_reviews')) {
                $run("ALTER TABLE rental_reviews ADD COLUMN {$name} {$ddl}");
            }
        }
        try {
            $idx = $db->query("SHOW INDEX FROM rental_reviews WHERE Key_name = 'uq_review_rental'")->getResultArray();
            if (empty($idx)) {
                $run("ALTER TABLE rental_reviews ADD UNIQUE KEY uq_review_rental (rental_id)");
            }
        } catch (\Throwable $e) {
            $ok = false;
        }

        // 4. Permintaan kuesioner (link WA per rental)
        $run("CREATE TABLE IF NOT EXISTS ci_rental_review_requests (
            request_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
            rental_id   INT UNSIGNED NOT NULL,
            token       VARCHAR(64) NOT NULL,
            created_at  DATETIME NULL,
            sent_at     DATETIME NULL,
            reminder_at DATETIME NULL,
            review_id   INT UNSIGNED NULL,
            PRIMARY KEY (request_id),
            UNIQUE KEY uq_req_rental (rental_id),
            UNIQUE KEY uq_req_token (token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        return $ok;
    }

    // ─────────────────────────────────────────────────────────────
    // Pengaturan
    // ─────────────────────────────────────────────────────────────

    private const DEFAULTS = [
        'auto_send'       => '1',   // kirim link otomatis setelah rental dikembalikan
        'reminder_days'   => '2',   // pengingat bila belum diisi setelah N hari
        'alert_phone'     => '',    // no WA admin untuk notifikasi nilai rendah
        'alert_threshold' => '2',   // nilai <= ini dianggap rendah
        'live_since'      => '',    // diisi otomatis saat cron pertama; rental dikembalikan sebelum ini tidak dikirimi
    ];

    public static function get(string $key, ?string $default = null): string
    {
        self::ensure();
        try {
            $row = \Config\Database::connect()->table('rental_review_settings')->where('setting_key', $key)->get()->getRowArray();
            if ($row) {
                return (string) $row['setting_value'];
            }
        } catch (\Throwable $e) {
        }
        return $default ?? (self::DEFAULTS[$key] ?? '');
    }

    public static function set(string $key, string $value): void
    {
        try {
            \Config\Database::connect()->query(
                "INSERT INTO rental_review_settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)",
                [$key, $value, date('Y-m-d H:i:s')]
            );
        } catch (\Throwable $e) {
            log_message('error', 'ReviewSetup::set: ' . $e->getMessage());
        }
    }

    // ─────────────────────────────────────────────────────────────
    // 10 pertanyaan bawaan (skala 1-5)
    // ─────────────────────────────────────────────────────────────

    public static function defaultQuestions(): array
    {
        return [
            ['kurir',   'Ketepatan waktu pengantaran unit'],
            ['kurir',   'Keramahan dan kesopanan kurir'],
            ['kurir',   'Kondisi unit dan kelengkapan saat diterima'],
            ['laptop',  'Kebersihan dan kondisi fisik laptop'],
            ['laptop',  'Performa dan kecepatan laptop'],
            ['laptop',  'Kelengkapan aksesori (charger, tas, dll)'],
            ['layanan', 'Kecepatan respon admin / customer service'],
            ['layanan', 'Kejelasan informasi harga, invoice, dan perjanjian sewa'],
            ['proses',  'Kemudahan proses pembayaran'],
            ['proses',  'Kemungkinan Anda menyewa lagi atau merekomendasikan kami'],
        ];
    }

    /** @return int jumlah pertanyaan yang ditambahkan (yang teksnya sudah ada dilewati) */
    public static function seedDefaults(): int
    {
        self::ensure();
        $db    = \Config\Database::connect();
        $added = 0;
        $max   = (int) (($db->query("SELECT COALESCE(MAX(sort_order),0) AS m FROM rental_review_questions")->getRowArray()['m']) ?? 0);

        foreach (self::defaultQuestions() as [$cat, $text]) {
            $exists = $db->table('rental_review_questions')->where('question_text', $text)->countAllResults();
            if ($exists > 0) {
                continue;
            }
            $db->table('rental_review_questions')->insert([
                'category'      => $cat,
                'question_type' => 'rating',
                'question_text' => $text,
                'placeholder'   => null,
                'sort_order'    => ++$max,
                'is_active'     => 1,
                'is_required'   => 1,
                'label_min'     => 'Sangat buruk',
                'label_max'     => 'Sangat baik',
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            $added++;
        }
        return $added;
    }

    /** Pertanyaan aktif, berurutan. */
    public static function activeQuestions(): array
    {
        self::ensure();
        return \Config\Database::connect()->table('rental_review_questions')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }
}
