<?php

namespace App\Libraries;

/**
 * Backend Log Handover Aset (#5996)
 *
 * Mencatat riwayat serah terima pemegang aset antar karyawan. Setiap perubahan
 * pemegang aset pada modul Assets otomatis menghasilkan satu baris log.
 * Tabel dibuat otomatis agar aman dipakai tanpa migrasi manual.
 */
class AssetHandoverLogger
{
    /**
     * Pastikan tabel riwayat handover aset tersedia.
     */
    public static function ensureTable($db = null): void
    {
        $db = $db ?: \Config\Database::connect();

        try {
            $db->query("CREATE TABLE IF NOT EXISTS `ci_asset_handovers` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT(11) NOT NULL DEFAULT 0,
                `asset_id` INT(11) NOT NULL DEFAULT 0,
                `unit_id` INT(11) NOT NULL DEFAULT 0,
                `barcode` VARCHAR(100) NULL DEFAULT NULL,
                `from_employee_id` INT(11) NOT NULL DEFAULT 0,
                `to_employee_id` INT(11) NOT NULL DEFAULT 0,
                `handover_date` DATE NOT NULL,
                `condition_note` TEXT NULL DEFAULT NULL,
                `notes` TEXT NULL DEFAULT NULL,
                `status` VARCHAR(30) NOT NULL DEFAULT 'completed',
                `handled_by` INT(11) NOT NULL DEFAULT 0,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                INDEX `idx_asset` (`asset_id`),
                INDEX `idx_company` (`company_id`),
                INDEX `idx_from_employee` (`from_employee_id`),
                INDEX `idx_to_employee` (`to_employee_id`),
                INDEX `idx_handover_date` (`handover_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (\Throwable $e) {
            log_message('error', 'AssetHandoverLogger::ensureTable - ' . $e->getMessage());
        }
    }

    /**
     * Catat satu transaksi serah terima aset.
     *
     * @param array $data asset_id, to_employee_id, from_employee_id, handover_date,
     *                    condition_note, notes, unit_id, barcode, handled_by, company_id
     * @return array{status: bool, id?: int, message: string}
     */
    public static function record(array $data): array
    {
        $db = \Config\Database::connect();
        self::ensureTable($db);

        $assetId     = (int) ($data['asset_id'] ?? 0);
        $toEmployee  = (int) ($data['to_employee_id'] ?? 0);
        $fromEmployee = (int) ($data['from_employee_id'] ?? 0);

        if ($assetId <= 0) {
            return ['status' => false, 'message' => 'asset_id wajib diisi.'];
        }
        if ($toEmployee <= 0) {
            return ['status' => false, 'message' => 'Penerima aset (to_employee_id) wajib diisi.'];
        }
        if ($toEmployee === $fromEmployee) {
            return ['status' => false, 'message' => 'Penerima aset tidak boleh sama dengan pemegang sebelumnya.'];
        }

        $asset = $db->table('ci_assets')->where('assets_id', $assetId)->get()->getRowArray();
        if (!$asset) {
            return ['status' => false, 'message' => 'Aset tidak ditemukan.'];
        }

        // Ambil pemegang terakhir dari log bila parameter from kosong.
        if ($fromEmployee <= 0) {
            $last = $db->table('ci_asset_handovers')
                ->select('to_employee_id')
                ->where('asset_id', $assetId)
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            if (!empty($last['to_employee_id'])) {
                $fromEmployee = (int) $last['to_employee_id'];
            } elseif (!empty($asset['employee_id'])) {
                $fromEmployee = (int) $asset['employee_id'];
            }
        }

        $handoverDate = !empty($data['handover_date'])
            ? date('Y-m-d', strtotime($data['handover_date']))
            : date('Y-m-d');

        $row = [
            'company_id'       => (int) ($data['company_id'] ?? $asset['company_id'] ?? 0),
            'asset_id'         => $assetId,
            'unit_id'          => (int) ($data['unit_id'] ?? 0),
            'barcode'          => $data['barcode'] ?? null,
            'from_employee_id' => $fromEmployee,
            'to_employee_id'   => $toEmployee,
            'handover_date'    => $handoverDate,
            'condition_note'   => $data['condition_note'] ?? null,
            'notes'            => $data['notes'] ?? null,
            'status'           => $data['status'] ?? 'completed',
            'handled_by'       => (int) ($data['handled_by'] ?? 0),
            'created_at'       => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s'),
        ];

        $db->transStart();
        $db->table('ci_asset_handovers')->insert($row);
        $handoverId = (int) $db->insertID();

        // Sinkronkan pemegang aset pada master aset.
        if (($data['sync_holder'] ?? true) !== false) {
            $db->table('ci_assets')
                ->where('assets_id', $assetId)
                ->update(['employee_id' => $toEmployee]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['status' => false, 'message' => 'Gagal menyimpan riwayat serah terima aset.'];
        }

        return [
            'status'  => true,
            'id'      => $handoverId,
            'message' => 'Riwayat serah terima aset berhasil dicatat.',
        ];
    }

    /**
     * Deteksi perubahan pemegang aset lalu catat log secara otomatis.
     * Dipanggil dari controller saat data aset diubah.
     */
    public static function logEmployeeChange(
        int $assetId,
        ?int $previousEmployeeId,
        ?int $newEmployeeId,
        array $context = []
    ): ?int {
        $previousEmployeeId = (int) ($previousEmployeeId ?? 0);
        $newEmployeeId      = (int) ($newEmployeeId ?? 0);

        if ($assetId <= 0 || $newEmployeeId <= 0 || $previousEmployeeId === $newEmployeeId) {
            return null;
        }

        try {
            $result = self::record(array_merge($context, [
                'asset_id'         => $assetId,
                'from_employee_id' => $previousEmployeeId,
                'to_employee_id'   => $newEmployeeId,
            ]));

            return !empty($result['status']) ? (int) $result['id'] : null;
        } catch (\Throwable $e) {
            // Jangan sampai kegagalan pencatatan log membatalkan perubahan data aset.
            log_message('error', 'AssetHandoverLogger::logEmployeeChange - ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Riwayat serah terima aset beserta nama pemegang lama/baru.
     */
    public static function history(int $assetId, int $limit = 50): array
    {
        $db = \Config\Database::connect();
        self::ensureTable($db);

        if ($assetId <= 0) {
            return [];
        }

        $rows = $db->table('ci_asset_handovers h')
            ->select('h.*, a.name AS asset_name, a.company_asset_code,
                      fu.first_name AS from_first_name, fu.last_name AS from_last_name,
                      tu.first_name AS to_first_name, tu.last_name AS to_last_name')
            ->join('ci_assets a', 'h.asset_id = a.assets_id', 'left')
            ->join('ci_erp_users fu', 'h.from_employee_id = fu.user_id', 'left')
            ->join('ci_erp_users tu', 'h.to_employee_id = tu.user_id', 'left')
            ->where('h.asset_id', $assetId)
            ->orderBy('h.handover_date', 'DESC')
            ->orderBy('h.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['from_employee_name'] = trim(($row['from_first_name'] ?? '') . ' ' . ($row['from_last_name'] ?? ''));
            $row['to_employee_name']   = trim(($row['to_first_name'] ?? '') . ' ' . ($row['to_last_name'] ?? ''));
        }
        unset($row);

        return $rows;
    }

    /**
     * Pemegang aset saat ini berdasarkan log terakhir (fallback ke master aset).
     */
    public static function currentHolder(int $assetId): ?array
    {
        $db = \Config\Database::connect();
        self::ensureTable($db);

        if ($assetId <= 0) {
            return null;
        }

        $last = $db->table('ci_asset_handovers')
            ->where('asset_id', $assetId)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $employeeId = (int) ($last['to_employee_id'] ?? 0);
        if ($employeeId <= 0) {
            $asset = $db->table('ci_assets')->select('employee_id')->where('assets_id', $assetId)->get()->getRowArray();
            $employeeId = (int) ($asset['employee_id'] ?? 0);
        }

        if ($employeeId <= 0) {
            return null;
        }

        $user = $db->table('ci_erp_users')
            ->select('user_id, first_name, last_name, username, contact_number')
            ->where('user_id', $employeeId)
            ->get()
            ->getRowArray();

        if ($user) {
            $user['full_name'] = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        }

        return $user;
    }
}
