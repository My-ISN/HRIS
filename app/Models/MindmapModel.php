<?php

namespace App\Models;

use CodeIgniter\Model;

class MindmapModel extends Model
{
    protected $table         = 'ci_mindmaps';
    protected $primaryKey    = 'map_id';
    protected $allowedFields = [
        'company_id', 'user_id', 'title', 'description',
        'color_theme', 'map_data', 'is_shared', 'created_at', 'updated_at',
    ];
    protected $useTimestamps  = false;
    protected $skipValidation = true;

    /**
     * Ambil mind map MILIK user sendiri saja (per-user isolation)
     * Company bisa lihat semua milik semua staff di company-nya
     */
    public function getByUser(int $userId, int $companyId, bool $isCompany = false): array
    {
        if ($isCompany) {
            // Company owner lihat semua mind map di company-nya
            return $this->where('company_id', $companyId)
                        ->orderBy('updated_at', 'DESC')
                        ->findAll();
        }
        // Staff/employee: hanya lihat punya sendiri
        return $this->where('user_id', $userId)
                    ->orderBy('updated_at', 'DESC')
                    ->findAll();
    }

    /**
     * Cek apakah user boleh akses map ini
     */
    public function canAccess(int $mapId, int $userId, int $companyId, bool $isCompany = false): bool
    {
        $map = $this->find($mapId);
        if (!$map) return false;
        if ($isCompany && (int)$map['company_id'] === $companyId) return true;
        return (int)$map['user_id'] === $userId;
    }
}
