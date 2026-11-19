<?php

namespace App\Libraries;

/**
 * Service Pengingat Servis Aset (#5991)
 *
 * Melakukan pengecekan berkala jadwal maintenance laptop/PC operasional.
 * Jadwal servis berikutnya dihitung dari servis terakhir (bila ada) atau
 * tanggal perolehan aset, ditambah interval bulan yang dapat dikonfigurasi.
 *
 * Tabel riwayat servis dibuat otomatis (CREATE TABLE IF NOT EXISTS) agar
 * service ini langsung berjalan tanpa migrasi manual di hosting.
 */
class AssetMaintenanceScheduler
{
    /** Interval servis rutin default (bulan). */
    public const DEFAULT_INTERVAL_MONTHS = 6;

    /** Ambang batas pengingat jatuh tempo (hari). */
    public const DEFAULT_DUE_SOON_DAYS = 30;

    /** Ambang batas pengingat habisnya garansi (hari). */
    public const WARRANTY_REMINDER_DAYS = 30;

    /**
     * Pastikan tabel riwayat servis aset tersedia.
     */
    public static function ensureTable($db = null): void
    {
        $db = $db ?: \Config\Database::connect();

        try {
            $db->query("CREATE TABLE IF NOT EXISTS `ci_asset_maintenance_logs` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT(11) NOT NULL DEFAULT 0,
                `asset_id` INT(11) NOT NULL DEFAULT 0,
                `unit_id` INT(11) NOT NULL DEFAULT 0,
                `barcode` VARCHAR(100) NULL DEFAULT NULL,
                `service_date` DATE NOT NULL,
                `service_type` VARCHAR(50) NOT NULL DEFAULT 'rutin',
                `notes` TEXT NULL DEFAULT NULL,
                `cost` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `performed_by` VARCHAR(150) NULL DEFAULT NULL,
                `next_service_date` DATE NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                INDEX `idx_asset` (`asset_id`),
                INDEX `idx_company` (`company_id`),
                INDEX `idx_next_service` (`next_service_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (\Throwable $e) {
            log_message('error', 'AssetMaintenanceScheduler::ensureTable - ' . $e->getMessage());
        }
    }

    /**
     * Hitung tanggal servis berikutnya dari basis tanggal + interval bulan.
     */
    public static function nextServiceDate(?string $baseDate, int $intervalMonths = self::DEFAULT_INTERVAL_MONTHS): ?string
    {
        if (empty($baseDate)) {
            return null;
        }

        $timestamp = strtotime($baseDate);
        if (!$timestamp) {
            return null;
        }

        $intervalMonths = max(1, $intervalMonths);

        return date('Y-m-d', strtotime('+' . $intervalMonths . ' month', $timestamp));
    }

    /**
     * Ambil aset yang sudah jatuh tempo servis atau akan jatuh tempo.
     *
     * @param int $companyId     Filter perusahaan (0 = semua).
     * @param int $daysAhead     Rentang hari untuk kategori "segera servis".
     * @param int $intervalMonths Interval servis rutin dalam bulan.
     * @return array
     */
    public static function getDueAssets(
        int $companyId = 0,
        int $daysAhead = self::DEFAULT_DUE_SOON_DAYS,
        int $intervalMonths = self::DEFAULT_INTERVAL_MONTHS
    ): array {
        $db = \Config\Database::connect();
        self::ensureTable($db);

        $builder = $db->table('ci_assets a')
            ->select('a.*, c.category_name AS category_name, b.category_name AS brand_name')
            ->join('ci_erp_constants c', 'a.assets_category_id = c.constants_id', 'left')
            ->join('ci_erp_constants b', 'a.brand_id = b.constants_id', 'left');

        if ($companyId > 0) {
            $builder->where('a.company_id', $companyId);
        }

        $assets = $builder->orderBy('a.assets_id', 'ASC')->get()->getResultArray();

        return self::decorateAssets($assets, $intervalMonths, $daysAhead);
    }

    /**
     * Lengkapi baris aset dengan jadwal servis & status pengingat.
     */
    public static function decorateAssets(
        array $assets,
        int $intervalMonths = self::DEFAULT_INTERVAL_MONTHS,
        int $daysAhead = self::DEFAULT_DUE_SOON_DAYS
    ): array {
        if (empty($assets)) {
            return [];
        }

        $db = \Config\Database::connect();
        self::ensureTable($db);

        $assetIds = [];
        foreach ($assets as $asset) {
            $id = (int) ($asset['assets_id'] ?? $asset['id'] ?? 0);
            if ($id > 0) {
                $assetIds[] = $id;
            }
        }

        $lastServices = [];
        if (!empty($assetIds)) {
            try {
                $logs = $db->table('ci_asset_maintenance_logs')
                    ->select('asset_id, MAX(service_date) AS last_service_date')
                    ->whereIn('asset_id', $assetIds)
                    ->groupBy('asset_id')
                    ->get()
                    ->getResultArray();

                foreach ($logs as $log) {
                    $lastServices[(int) $log['asset_id']] = $log['last_service_date'];
                }
            } catch (\Throwable $e) {
                // Tanpa tabel log servis, jadwal tetap dihitung dari tanggal perolehan.
                log_message('error', 'AssetMaintenanceScheduler::decorateAssets - ' . $e->getMessage());
            }
        }

        $today      = new \DateTime(date('Y-m-d'));
        $decorated  = [];

        foreach ($assets as $asset) {
            $assetId      = (int) ($asset['assets_id'] ?? $asset['id'] ?? 0);
            $lastService  = $lastServices[$assetId] ?? null;
            $baseDate     = $lastService ?: ($asset['purchase_date'] ?? $asset['created_at'] ?? null);
            $nextService  = self::nextServiceDate($baseDate, $intervalMonths);

            $daysRemaining = null;
            $maintenanceStatus = 'unknown';

            if ($nextService) {
                $nextDate      = new \DateTime($nextService);
                $daysRemaining = (int) $today->diff($nextDate)->format('%r%a');

                if ($daysRemaining < 0) {
                    $maintenanceStatus = 'overdue';
                } elseif ($daysRemaining <= $daysAhead) {
                    $maintenanceStatus = 'due_soon';
                } else {
                    $maintenanceStatus = 'scheduled';
                }
            }

            $warrantyStatus = 'unknown';
            $warrantyDays   = null;
            if (!empty($asset['warranty_end_date'])) {
                $warrantyDate = new \DateTime(date('Y-m-d', strtotime($asset['warranty_end_date'])));
                $warrantyDays = (int) $today->diff($warrantyDate)->format('%r%a');

                if ($warrantyDays < 0) {
                    $warrantyStatus = 'expired';
                } elseif ($warrantyDays <= self::WARRANTY_REMINDER_DAYS) {
                    $warrantyStatus = 'expiring';
                } else {
                    $warrantyStatus = 'active';
                }
            }

            $asset['last_service_date']    = $lastService;
            $asset['next_service_date']    = $nextService;
            $asset['maintenance_status']   = $maintenanceStatus;
            $asset['days_until_service']   = $daysRemaining;
            $asset['warranty_status']      = $warrantyStatus;
            $asset['days_until_warranty']  = $warrantyDays;
            $asset['reminder_message']     = self::buildReminderMessage($asset);

            $decorated[] = $asset;
        }

        return $decorated;
    }

    /**
     * Susun teks pengingat servis dalam bahasa Indonesia.
     */
    public static function buildReminderMessage(array $asset): ?string
    {
        $name = trim((string) ($asset['name'] ?? 'Aset'));
        $code = trim((string) ($asset['company_asset_code'] ?? ''));
        $label = $code !== '' ? $name . ' (' . $code . ')' : $name;

        if (($asset['maintenance_status'] ?? '') === 'overdue') {
            $late = abs((int) ($asset['days_until_service'] ?? 0));

            return 'Servis rutin ' . $label . ' sudah terlambat ' . $late . ' hari. Segera jadwalkan maintenance.';
        }

        if (($asset['maintenance_status'] ?? '') === 'due_soon') {
            $days = (int) ($asset['days_until_service'] ?? 0);

            return 'Servis rutin ' . $label . ' jatuh tempo dalam ' . $days . ' hari (' . ($asset['next_service_date'] ?? '-') . ').';
        }

        if (($asset['warranty_status'] ?? '') === 'expiring') {
            return 'Garansi ' . $label . ' akan berakhir dalam ' . (int) ($asset['days_until_warranty'] ?? 0) . ' hari.';
        }

        return null;
    }

    /**
     * Ringkasan jumlah aset yang perlu diservis.
     */
    public static function summarize(array $decoratedAssets): array
    {
        $summary = [
            'total_assets'   => count($decoratedAssets),
            'overdue'        => 0,
            'due_soon'       => 0,
            'scheduled'      => 0,
            'warranty_expiring' => 0,
            'warranty_expired'  => 0,
        ];

        foreach ($decoratedAssets as $asset) {
            $status = $asset['maintenance_status'] ?? 'unknown';
            if (isset($summary[$status])) {
                $summary[$status]++;
            }

            $warranty = $asset['warranty_status'] ?? 'unknown';
            if ($warranty === 'expiring') {
                $summary['warranty_expiring']++;
            } elseif ($warranty === 'expired') {
                $summary['warranty_expired']++;
            }
        }

        return $summary;
    }

    /**
     * Jalankan pengecekan harian dan kembalikan daftar pengingat.
     * Cocok dipanggil dari cron/command tanpa mengirim notifikasi langsung.
     */
    public static function runDailyCheck(int $companyId = 0): array
    {
        $assets   = self::getDueAssets($companyId);
        $reminders = [];

        foreach ($assets as $asset) {
            if (($asset['maintenance_status'] ?? '') === 'overdue'
                || ($asset['maintenance_status'] ?? '') === 'due_soon'
                || ($asset['warranty_status'] ?? '') === 'expiring') {
                $reminders[] = [
                    'asset_id'           => (int) ($asset['assets_id'] ?? $asset['id'] ?? 0),
                    'name'               => $asset['name'] ?? '',
                    'company_asset_code' => $asset['company_asset_code'] ?? '',
                    'maintenance_status' => $asset['maintenance_status'] ?? 'unknown',
                    'warranty_status'    => $asset['warranty_status'] ?? 'unknown',
                    'next_service_date'  => $asset['next_service_date'] ?? null,
                    'message'            => $asset['reminder_message'] ?? '',
                ];
            }
        }

        return [
            'status'    => true,
            'summary'   => self::summarize($assets),
            'reminders' => $reminders,
        ];
    }

    /**
     * Kirim pengingat servis ke pemegang aset melalui tabel notifikasi internal.
     * Aman dipanggil berulang: notifikasi dengan kode + tanggal yang sama dilewati.
     */
    public static function sendDueReminders(int $companyId = 0): array
    {
        $db      = \Config\Database::connect();
        $check   = self::runDailyCheck($companyId);
        $sent    = 0;
        $skipped = 0;
        $details = [];

        foreach ($check['reminders'] as $reminder) {
            $assetId = (int) ($reminder['asset_id'] ?? 0);
            if ($assetId <= 0) {
                $skipped++;
                continue;
            }

            $asset = $db->table('ci_assets')
                ->select('assets_id, company_id, employee_id, name, company_asset_code')
                ->where('assets_id', $assetId)
                ->get()
                ->getRowArray();

            $employeeId = (int) ($asset['employee_id'] ?? 0);
            if ($employeeId <= 0) {
                $skipped++;
                continue;
            }

            $notificationCode = 'ASSET-SVC-' . $assetId . '-' . date('Ymd');

            try {
                $exists = $db->table('ci_notifications')
                    ->where('notification_code', $notificationCode)
                    ->where('employee_id', $employeeId)
                    ->countAllResults();

                if ($exists > 0) {
                    $skipped++;
                    continue;
                }

                $db->table('ci_notifications')->insert([
                    'company_id'            => (int) ($asset['company_id'] ?? $companyId),
                    'subject'               => 'Pengingat Servis Aset',
                    'notification_code'     => $notificationCode,
                    'department_id'         => 0,
                    'employee_id'           => $employeeId,
                    'notification_priority' => 2,
                    'description'           => $reminder['message'],
                    'notification_status'   => 1,
                    'created_by'            => 0,
                    'created_at'            => date('Y-m-d H:i:s'),
                ]);

                $sent++;
                $details[] = [
                    'asset_id' => $assetId,
                    'employee_id' => $employeeId,
                    'message' => $reminder['message'],
                ];
            } catch (\Throwable $e) {
                log_message('error', 'AssetMaintenanceScheduler::sendDueReminders - ' . $e->getMessage());
                $skipped++;
            }
        }

        return [
            'status'    => true,
            'summary'   => $check['summary'],
            'sent'      => $sent,
            'skipped'   => $skipped,
            'details'   => $details,
            'reminders' => $check['reminders'],
        ];
    }

    /**
     * Catat servis yang sudah dilakukan dan hitung jadwal servis berikutnya.
     */
    public static function markServiced(int $assetId, array $data = []): array
    {
        $db = \Config\Database::connect();
        self::ensureTable($db);

        if ($assetId <= 0) {
            return ['status' => false, 'message' => 'asset_id tidak valid'];
        }

        $asset = $db->table('ci_assets')->where('assets_id', $assetId)->get()->getRowArray();
        if (!$asset) {
            return ['status' => false, 'message' => 'Aset tidak ditemukan'];
        }

        $serviceDate    = !empty($data['service_date']) ? date('Y-m-d', strtotime($data['service_date'])) : date('Y-m-d');
        $intervalMonths = max(1, (int) ($data['interval_months'] ?? self::DEFAULT_INTERVAL_MONTHS));
        $nextService    = self::nextServiceDate($serviceDate, $intervalMonths);

        $row = [
            'company_id'        => (int) ($data['company_id'] ?? $asset['company_id'] ?? 0),
            'asset_id'          => $assetId,
            'unit_id'           => (int) ($data['unit_id'] ?? 0),
            'barcode'           => $data['barcode'] ?? null,
            'service_date'      => $serviceDate,
            'service_type'      => $data['service_type'] ?? 'rutin',
            'notes'             => $data['notes'] ?? null,
            'cost'              => (float) ($data['cost'] ?? 0),
            'performed_by'      => $data['performed_by'] ?? null,
            'next_service_date' => $nextService,
            'created_at'        => date('Y-m-d H:i:s'),
        ];

        $db->table('ci_asset_maintenance_logs')->insert($row);

        return [
            'status'            => true,
            'message'           => 'Riwayat servis berhasil dicatat.',
            'id'                => (int) $db->insertID(),
            'next_service_date' => $nextService,
        ];
    }

    /**
     * Riwayat servis satu aset.
     */
    public static function getHistory(int $assetId, int $limit = 30): array
    {
        $db = \Config\Database::connect();
        self::ensureTable($db);

        if ($assetId <= 0) {
            return [];
        }

        return $db->table('ci_asset_maintenance_logs')
            ->where('asset_id', $assetId)
            ->orderBy('service_date', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
