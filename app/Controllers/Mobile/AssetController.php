<?php

namespace App\Controllers\Mobile;

use App\Libraries\AssetHandoverLogger;
use App\Libraries\AssetMaintenanceScheduler;

/**
 * Modul Aset, Inventaris & Maintenance untuk Mobile API.
 *
 * Endpoint:
 * - GET  /mobileapi/get_my_assets
 * - POST /mobileapi/report_asset_damage
 * - POST /mobileapi/handover_asset
 * - GET  /mobileapi/get_asset_handover_history
 */
class AssetController extends BaseMobileController
{
    /**
     * Pastikan tabel laporan kerusakan aset tersedia.
     */
    private function ensureDamageTable($db): void
    {
        try {
            $db->query("CREATE TABLE IF NOT EXISTS `ci_asset_damage_reports` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT(11) NOT NULL DEFAULT 0,
                `employee_id` INT(11) NOT NULL DEFAULT 0,
                `asset_id` INT(11) NOT NULL DEFAULT 0,
                `unit_id` INT(11) NOT NULL DEFAULT 0,
                `barcode` VARCHAR(100) NULL DEFAULT NULL,
                `asset_name` VARCHAR(255) NULL DEFAULT NULL,
                `damage_type` VARCHAR(30) NOT NULL DEFAULT 'hardware',
                `severity` VARCHAR(20) NOT NULL DEFAULT 'medium',
                `title` VARCHAR(255) NULL DEFAULT NULL,
                `description` TEXT NULL DEFAULT NULL,
                `photo` VARCHAR(255) NULL DEFAULT NULL,
                `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
                `reported_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `resolved_at` DATETIME NULL DEFAULT NULL,
                `resolved_by` INT(11) NOT NULL DEFAULT 0,
                `resolution_note` TEXT NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                INDEX `idx_company` (`company_id`),
                INDEX `idx_employee` (`employee_id`),
                INDEX `idx_asset` (`asset_id`),
                INDEX `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (\Throwable $e) {
            log_message('error', 'AssetController::ensureDamageTable - ' . $e->getMessage());
        }
    }

    /**
     * GET /mobileapi/get_my_assets
     * Daftar unit/perangkat yang sedang dipegang staff beserta nilai buku aset.
     */
    public function get_my_assets()
    {
        try {
            $userId = (int) ($this->request->getGet('user_id') ?? $this->request->getPost('user_id') ?? 0);
            if ($userId <= 0) {
                return $this->respond(['status' => false, 'message' => 'user_id wajib diisi'], 400);
            }

            $db   = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);
            }

            helper('asset_depreciation');

            $isCompany  = in_array(($user['user_type'] ?? ''), ['company', 'super_user', 'superadmin'], true);
            $companyId  = $isCompany ? $userId : (int) ($user['company_id'] ?? 0);

            $builder = $db->table('ci_assets a')
                ->select('a.*, c.category_name AS category_name, b.category_name AS brand_name')
                ->join('ci_erp_constants c', 'a.assets_category_id = c.constants_id', 'left')
                ->join('ci_erp_constants b', 'a.brand_id = b.constants_id', 'left');

            if ($isCompany) {
                $builder->where('a.company_id', $companyId);
            } else {
                $builder->where('a.employee_id', $userId);
            }

            $query  = $builder->orderBy('a.assets_id', 'DESC')->get();
            if ($query === false) {
                $error = $db->error();
                return $this->respond([
                    'status'  => false,
                    'message' => 'Gagal mengambil daftar aset: ' . ($error['message'] ?? 'query error'),
                ], 500);
            }

            $assets = AssetMaintenanceScheduler::decorateAssets($query->getResultArray());

            $items = [];
            foreach ($assets as $asset) {
                $depreciation = asset_depreciation_snapshot($asset);
                $items[]      = [
                    'assets_id'           => (int) $asset['assets_id'],
                    'name'                => $asset['name'] ?? '',
                    'company_asset_code'  => $asset['company_asset_code'] ?? '',
                    'category'            => $asset['category_name'] ?? '',
                    'brand'               => $asset['brand_name'] ?? '',
                    'manufacturer'        => $asset['manufacturer'] ?? '',
                    'serial_number'       => $asset['serial_number'] ?? '',
                    'quantity'            => (int) ($asset['quantity'] ?? 1),
                    'purchase_date'       => $asset['purchase_date'] ?? null,
                    'warranty_end_date'   => $asset['warranty_end_date'] ?? null,
                    'price'               => (float) ($asset['price'] ?? 0),
                    'is_working'          => (int) ($asset['is_working'] ?? 0),
                    'condition_label'     => ((int) ($asset['is_working'] ?? 0) === 1) ? 'Baik' : 'Rusak',
                    'asset_note'          => $asset['asset_note'] ?? '',
                    'asset_image'         => $asset['asset_image'] ?? '',
                    'last_service_date'   => $asset['last_service_date'] ?? null,
                    'next_service_date'   => $asset['next_service_date'] ?? null,
                    'maintenance_status'  => $asset['maintenance_status'] ?? 'unknown',
                    'days_until_service'  => $asset['days_until_service'] ?? null,
                    'warranty_status'     => $asset['warranty_status'] ?? 'unknown',
                    'depreciation'        => $depreciation,
                ];
            }

            // Aset pinjaman aktif (bila tabel borrowing tersedia).
            $borrowedAssets = $this->getActiveBorrowedAssets($db, $userId);

            $summary = asset_depreciation_summary($assets);

            return $this->respond([
                'status'  => true,
                'message' => 'Daftar aset berhasil diambil',
                'data'    => [
                    'assets'          => $items,
                    'borrowed_assets' => $borrowedAssets,
                    'summary'         => [
                        'total_assets'           => count($items),
                        'total_borrowed'         => count($borrowedAssets),
                        'total_quantity'         => array_sum(array_column($items, 'quantity')),
                        'broken_assets'          => count(array_filter($items, static fn ($item) => (int) $item['is_working'] === 0)),
                        'due_for_service'        => count(array_filter($items, static fn ($item) => in_array($item['maintenance_status'], ['overdue', 'due_soon'], true))),
                        'total_acquisition_cost' => $summary['total_acquisition_cost'],
                        'total_book_value'       => $summary['total_book_value'],
                        'total_depreciation'     => $summary['total_depreciation'],
                    ],
                ],
            ], 200);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * POST /mobileapi/report_asset_damage
     * Pengajuan perbaikan hardware/software untuk aset yang dipegang staff.
     */
    public function report_asset_damage()
    {
        try {
            $userId = (int) ($this->request->getPost('user_id') ?? $this->request->getVar('user_id') ?? 0);
            if ($userId <= 0) {
                return $this->respond(['status' => false, 'message' => 'user_id wajib diisi'], 400);
            }

            $db   = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);
            }

            $this->ensureDamageTable($db);

            $assetId    = (int) ($this->request->getPost('asset_id') ?? 0);
            $unitId     = (int) ($this->request->getPost('unit_id') ?? 0);
            $barcode    = trim((string) ($this->request->getPost('barcode') ?? ''));
            $damageType = strtolower(trim((string) ($this->request->getPost('damage_type') ?? 'hardware')));
            $severity   = strtolower(trim((string) ($this->request->getPost('severity') ?? 'medium')));
            $title      = trim((string) ($this->request->getPost('title') ?? ''));
            $description = trim((string) ($this->request->getPost('description') ?? $this->request->getPost('issue') ?? ''));

            if (!in_array($damageType, ['hardware', 'software', 'other'], true)) {
                $damageType = 'hardware';
            }
            if (!in_array($severity, ['low', 'medium', 'high', 'critical'], true)) {
                $severity = 'medium';
            }
            if ($description === '') {
                return $this->respond(['status' => false, 'message' => 'Deskripsi kerusakan wajib diisi'], 400);
            }

            $isCompany = in_array(($user['user_type'] ?? ''), ['company', 'super_user', 'superadmin'], true);
            $companyId = $isCompany ? $userId : (int) ($user['company_id'] ?? 0);

            $asset   = null;
            $unit    = null;
            $assetName = '';

            if ($assetId > 0) {
                $asset = $db->table('ci_assets')->where('assets_id', $assetId)->get()->getRowArray();
                if (!$asset) {
                    return $this->respond(['status' => false, 'message' => 'Aset tidak ditemukan'], 404);
                }
                if ($companyId > 0 && (int) ($asset['company_id'] ?? 0) > 0 && (int) $asset['company_id'] !== $companyId) {
                    return $this->respond(['status' => false, 'message' => 'Aset bukan milik perusahaan Anda'], 403);
                }
                $assetName = (string) ($asset['name'] ?? '');
            }

            if ($unitId > 0 || $barcode !== '') {
                $unitBuilder = $db->table('ci_laptop_units');
                if ($unitId > 0) {
                    $unitBuilder->where('id', $unitId);
                } else {
                    $unitBuilder->where('barcode', $barcode);
                }
                $unit = $unitBuilder->get()->getRowArray();

                if (!$unit) {
                    return $this->respond(['status' => false, 'message' => 'Unit laptop tidak ditemukan'], 404);
                }
                if ($companyId > 0 && (int) ($unit['company_id'] ?? 0) > 0 && (int) $unit['company_id'] !== $companyId) {
                    return $this->respond(['status' => false, 'message' => 'Unit bukan milik perusahaan Anda'], 403);
                }

                $unitId  = (int) $unit['id'];
                $barcode = (string) $unit['barcode'];

                if ($assetName === '' && !empty($unit['laptop_id'])) {
                    $laptop = $db->table('mas_laptop')->select('nama_laptop')->where('id', $unit['laptop_id'])->get()->getRowArray();
                    $assetName = $laptop['nama_laptop'] ?? ('Unit ' . $barcode);
                }
            }

            if ($assetId <= 0 && $unitId <= 0) {
                return $this->respond([
                    'status'  => false,
                    'message' => 'Sertakan asset_id atau barcode/unit_id perangkat yang rusak',
                ], 400);
            }

            $photo = $this->uploadDamagePhoto();

            $row = [
                'company_id'  => $companyId,
                'employee_id' => $userId,
                'asset_id'    => $assetId,
                'unit_id'     => $unitId,
                'barcode'     => $barcode !== '' ? $barcode : null,
                'asset_name'  => $assetName !== '' ? $assetName : ($barcode !== '' ? 'Unit ' . $barcode : null),
                'damage_type' => $damageType,
                'severity'    => $severity,
                'title'       => $title !== '' ? $title : ucfirst($damageType) . ' damage report',
                'description' => $description,
                'photo'       => $photo,
                'status'      => 'pending',
                'reported_at' => date('Y-m-d H:i:s'),
                'created_at'  => date('Y-m-d H:i:s'),
            ];

            $db->transStart();
            $db->table('ci_asset_damage_reports')->insert($row);
            $reportId = (int) $db->insertID();

            // Tandai aset tidak siap pakai agar tidak bisa dipilih pada sewa baru.
            if ($assetId > 0) {
                $db->table('ci_assets')
                    ->where('assets_id', $assetId)
                    ->update(['is_working' => 0]);
            }

            if ($unitId > 0) {
                $note = '[' . date('d/m/Y H:i') . '] Laporan kerusakan #' . $reportId . ': ' . $description;
                $db->table('ci_laptop_units')
                    ->where('id', $unitId)
                    ->update([
                        'status'     => 'Rusak',
                        'catatan'    => $note,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Gagal menyimpan laporan kerusakan'], 500);
            }

            return $this->respond([
                'status'  => true,
                'message' => 'Laporan kerusakan berhasil dikirim. Tim maintenance akan menindaklanjuti.',
                'data'    => [
                    'report_id'     => $reportId,
                    'asset_id'      => $assetId,
                    'unit_id'       => $unitId,
                    'barcode'       => $barcode,
                    'damage_type'   => $damageType,
                    'severity'      => $severity,
                    'status'        => 'pending',
                    'reported_at'   => $row['reported_at'],
                    'photo'         => $photo,
                ],
            ], 201);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * POST /mobileapi/handover_asset
     * Catat serah terima pemegang aset antar karyawan (#5996).
     */
    public function handover_asset()
    {
        try {
            $userId = (int) ($this->request->getPost('user_id') ?? $this->request->getVar('user_id') ?? 0);
            if ($userId <= 0) {
                return $this->respond(['status' => false, 'message' => 'user_id wajib diisi'], 400);
            }

            $db   = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);
            }

            $isCompany = in_array(($user['user_type'] ?? ''), ['company', 'super_user', 'superadmin'], true);
            if (!$isCompany
                && !$this->has_permission($userId, 'asset3')
                && !$this->has_permission($userId, 'asset_handover2')) {
                return $this->respond(['status' => false, 'message' => 'Akses ditolak untuk mencatat serah terima aset'], 403);
            }

            $assetId      = (int) ($this->request->getPost('asset_id') ?? 0);
            $toEmployee   = (int) ($this->request->getPost('to_employee_id') ?? 0);
            $fromEmployee = (int) ($this->request->getPost('from_employee_id') ?? 0);

            $result = AssetHandoverLogger::record([
                'company_id'       => $isCompany ? $userId : (int) ($user['company_id'] ?? 0),
                'asset_id'         => $assetId,
                'unit_id'          => (int) ($this->request->getPost('unit_id') ?? 0),
                'barcode'          => $this->request->getPost('barcode'),
                'from_employee_id' => $fromEmployee,
                'to_employee_id'   => $toEmployee,
                'handover_date'    => $this->request->getPost('handover_date'),
                'condition_note'   => $this->request->getPost('condition_note'),
                'notes'            => $this->request->getPost('notes'),
                'handled_by'       => $userId,
            ]);

            return $this->respond($result, !empty($result['status']) ? 201 : 400);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * GET /mobileapi/get_asset_handover_history
     */
    public function get_asset_handover_history()
    {
        try {
            $userId  = (int) ($this->request->getGet('user_id') ?? 0);
            $assetId = (int) ($this->request->getGet('asset_id') ?? 0);

            if ($userId <= 0) {
                return $this->respond(['status' => false, 'message' => 'user_id wajib diisi'], 400);
            }
            if ($assetId <= 0) {
                return $this->respond(['status' => false, 'message' => 'asset_id wajib diisi'], 400);
            }

            $result = [
                'status'  => true,
                'message' => 'Riwayat serah terima aset berhasil diambil',
                'data'    => AssetHandoverLogger::history($assetId),
            ];

            return $this->respond($result, 200);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Ambil aset pinjaman aktif milik user (opsional, bila tabel tersedia).
     */
    private function getActiveBorrowedAssets($db, int $userId): array
    {
        try {
            if (!$db->tableExists('ci_erp_asset_borrowing')) {
                return [];
            }

            $rows = $db->table('ci_erp_asset_borrowing b')
                ->select('b.borrowing_id, b.start_date, b.end_date, b.description, b.status,
                          a.assets_id, a.name, a.company_asset_code, a.serial_number, a.price,
                          a.purchase_date, a.warranty_end_date, a.quantity, a.is_working')
                ->join('ci_assets a', 'b.asset_id = a.assets_id', 'left')
                ->where('b.employee_id', $userId)
                ->orderBy('b.start_date', 'DESC')
                ->get()
                ->getResultArray();

            $active = [];
            $today  = date('Y-m-d');

            foreach ($rows as $row) {
                $status = strtolower((string) ($row['status'] ?? ''));
                if (in_array($status, ['rejected', 'cancelled', 'returned'], true)) {
                    continue;
                }
                if (!empty($row['end_date']) && $row['end_date'] < $today) {
                    continue;
                }

                helper('asset_depreciation');
                $row['depreciation'] = asset_depreciation_snapshot($row);
                $active[] = $row;
            }

            return $active;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Simpan foto bukti kerusakan (opsional).
     */
    private function uploadDamagePhoto(): ?string
    {
        foreach (['photo', 'foto', 'evidence', 'attachment'] as $field) {
            $file = $this->request->getFile($field);
            if (!$file || !$file->isValid() || $file->hasMoved()) {
                continue;
            }

            if ($file->getSize() > 5 * 1024 * 1024) {
                continue;
            }

            $extension = strtolower($file->getExtension());
            if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
                continue;
            }

            $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'asset_damage' . DIRECTORY_SEPARATOR;
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }

            $newName = $file->getRandomName();
            $file->move($uploadDir, $newName);

            return 'uploads/asset_damage/' . $newName;
        }

        return null;
    }
}
