<?php

namespace App\Libraries;

/**
 * Pengaturan jadwal terbit tagihan bulanan sewa (tabel ci_rental_billing_settings, key-value).
 *
 *  billing_day  : tanggal terbit tiap bulan (1-31). Bila bulan tsb tidak punya tanggal itu
 *                 (mis. 31 di bulan 30 hari / Februari) dipakai hari terakhir bulan tsb.
 *  billing_time : jam terbit (HH:MM, WIB).
 *  due_day      : tanggal JATUH TEMPO (1-31): tanggal tsb yang pertama kali jatuh pada / setelah tanggal terbit.
 *                 Contoh terbit tgl 1 + jatuh tempo tgl 15 -> invoice terbit 1 Okt, jatuh tempo 15 Okt.
 *
 * Diatur dari menu "Pengaturan Tagihan" (erp/rental-billing-settings).
 */
class RentalBillingConfig
{
    public const DEFAULT_DAY  = 1;
    public const DEFAULT_TIME = '08:00';
    public const DEFAULT_DUE_DAY = 15;

    private static ?array $cache = null;

    public static function ensureTable(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;
        try {
            \Config\Database::connect()->query("CREATE TABLE IF NOT EXISTS ci_rental_billing_settings (
                setting_key   VARCHAR(50)  NOT NULL,
                setting_value VARCHAR(100) NOT NULL,
                updated_at    DATETIME NULL,
                updated_by    INT NULL,
                PRIMARY KEY (setting_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (\Throwable $e) {
            log_message('error', 'RentalBillingConfig::ensureTable: ' . $e->getMessage());
        }
    }

    public static function normalizeDay($value): int
    {
        $d = (int) $value;
        return ($d >= 1 && $d <= 31) ? $d : self::DEFAULT_DAY;
    }

    public static function isValidTime($value): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', trim((string) $value));
    }

    /** @return array{billing_day:int, billing_time:string, due_day:int, updated_at:?string} */
    public static function get(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $out = ['billing_day' => self::DEFAULT_DAY, 'billing_time' => self::DEFAULT_TIME, 'due_day' => self::DEFAULT_DUE_DAY, 'updated_at' => null];
        try {
            self::ensureTable();
            $rows = \Config\Database::connect()->table('ci_rental_billing_settings')->get()->getResultArray();
            foreach ($rows as $r) {
                if ($r['setting_key'] === 'billing_day') {
                    $out['billing_day'] = self::normalizeDay($r['setting_value']);
                    $out['updated_at']  = $r['updated_at'] ?? $out['updated_at'];
                } elseif ($r['setting_key'] === 'billing_time' && self::isValidTime($r['setting_value'])) {
                    $out['billing_time'] = trim($r['setting_value']);
                } elseif ($r['setting_key'] === 'due_day') {
                    $d = (int) $r['setting_value'];
                    $out['due_day'] = ($d >= 1 && $d <= 31) ? $d : self::DEFAULT_DUE_DAY;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'RentalBillingConfig::get: ' . $e->getMessage());
        }

        return self::$cache = $out;
    }

    public static function save(int $day, string $time, int $dueDay, ?int $userId = null): bool
    {
        if ($day < 1 || $day > 31 || $dueDay < 1 || $dueDay > 31 || !self::isValidTime($time)) {
            return false;
        }
        try {
            self::ensureTable();
            $db  = \Config\Database::connect();
            $now = date('Y-m-d H:i:s');
            $sql = "INSERT INTO ci_rental_billing_settings (setting_key, setting_value, updated_at, updated_by)
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value),
                                            updated_at    = VALUES(updated_at),
                                            updated_by    = VALUES(updated_by)";
            $db->query($sql, ['billing_day', (string) $day, $now, $userId]);
            $db->query($sql, ['billing_time', trim($time), $now, $userId]);
            $db->query($sql, ['due_day', (string) $dueDay, $now, $userId]);
            self::$cache = null;
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'RentalBillingConfig::save: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Tanggal terbit tagihan untuk periode yang dimulai pada $periodStart:
     * tanggal "billing_day" TERAKHIR yang jatuh pada / sebelum awal periode (= jatuh tempo).
     *  - billing_day <= tanggal mulai periode  -> bulan yang sama (mis. mulai 19 Okt, hari 1 -> 1 Okt)
     *  - billing_day >  tanggal mulai periode  -> bulan sebelumnya (mis. mulai 19 Okt, hari 25 -> 25 Sep)
     */
    public static function issueDateForPeriodStart(\DateTime $periodStart): string
    {
        $day = self::get()['billing_day'];
        $y   = (int) $periodStart->format('Y');
        $m   = (int) $periodStart->format('n');

        $cand = self::clampedDate($y, $m, $day);
        if ($cand > new \DateTime($periodStart->format('Y-m-d'))) {
            $m--;
            if ($m < 1) {
                $m = 12;
                $y--;
            }
            $cand = self::clampedDate($y, $m, $day);
        }
        return $cand->format('Y-m-d');
    }

    /**
     * Tanggal jatuh tempo untuk tagihan yang terbit pada $issueDate:
     * tanggal "due_day" yang pertama kali jatuh pada / setelah tanggal terbit.
     *  - due_day >= tanggal terbit -> bulan yang sama (terbit 1 Okt, due_day 15 -> 15 Okt)
     *  - due_day <  tanggal terbit -> bulan berikutnya (terbit 25 Okt, due_day 5 -> 5 Nov)
     */
    public static function dueDateForIssue(string $issueDate): string
    {
        $due   = self::get()['due_day'];
        $issue = new \DateTime($issueDate);
        $y     = (int) $issue->format('Y');
        $m     = (int) $issue->format('n');

        $cand = self::clampedDate($y, $m, $due);
        if ($cand < $issue) {
            $m++;
            if ($m > 12) {
                $m = 1;
                $y++;
            }
            $cand = self::clampedDate($y, $m, $due);
        }
        return $cand->format('Y-m-d');
    }

    private static function clampedDate(int $year, int $month, int $day): \DateTime
    {
        $last = (int) (new \DateTime(sprintf('%04d-%02d-01', $year, $month)))->format('t');
        return new \DateTime(sprintf('%04d-%02d-%02d', $year, $month, min($day, $last)));
    }
}
