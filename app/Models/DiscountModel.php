<?php

namespace App\Models;

use CodeIgniter\Model;

class DiscountModel extends Model
{
    protected $table         = 'ci_rental_discounts';
    protected $primaryKey    = 'discount_id';
    protected $allowedFields = [
        'company_id', 'name', 'type', 'value', 'min_sewa',
        'max_diskon', 'expired_date', 'status', 'keterangan',
        'created_by', 'created_at', 'updated_at',
    ];
    protected $useTimestamps  = false;
    protected $skipValidation = true;

    /** Semua diskon aktif + belum expired untuk company */
    public function getActiveByCompany(int $companyId): array
    {
        return $this->where('company_id', $companyId)
                    ->where('status', 'aktif')
                    ->groupStart()
                        ->where('expired_date IS NULL')
                        ->orWhere('expired_date >=', date('Y-m-d'))
                    ->groupEnd()
                    ->orderBy('discount_id', 'DESC')
                    ->findAll();
    }

    /** Hitung nilai potongan berdasarkan total_sewa */
    public static function hitungPotongan(array $diskon, float $totalSewa): float
    {
        if ($diskon['type'] === 'persen') {
            $potongan = $totalSewa * ((float)$diskon['value'] / 100);
        } else {
            $potongan = (float)$diskon['value'];
        }
        // Batasi dengan max_diskon jika diset
        if ((float)$diskon['max_diskon'] > 0) {
            $potongan = min($potongan, (float)$diskon['max_diskon']);
        }
        return round($potongan, 2);
    }
}
