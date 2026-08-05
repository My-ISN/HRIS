<?php

namespace App\Models;

use CodeIgniter\Model;

class DebtModel extends Model
{
    protected $table         = 'ci_rental_debts';
    protected $primaryKey    = 'debt_id';
    protected $allowedFields = [
        'rental_id', 'company_id', 'total_amount', 'ganti_rugi', 'paid_amount',
        'reason', 'keterangan', 'status', 'created_by', 'created_at', 'updated_at',
    ];
    protected $useTimestamps     = false;
    protected $validationRules   = [];
    protected $skipValidation    = true;

    /**
     * Ambil hutang beserta info cicilan ringkas untuk satu rental.
     */
    public function getByRental(int $rentalId): ?array
    {
        $this->_ensureGantiRugiColumn();
        return $this->where('rental_id', $rentalId)->first();
    }

    public function _ensureGantiRugiColumn(): void
    {
        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('ganti_rugi', 'ci_rental_debts')) {
                $db->query("ALTER TABLE ci_rental_debts ADD COLUMN ganti_rugi DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER total_amount");
            }
        } catch (\Throwable $e) {}
    }


    /**
     * Rekap: berapa yang sudah dibayar dari tabel installments.
     * Dipanggil setelah konfirmasi cicilan untuk sync paid_amount.
     */
    public function syncPaidAmount(int $debtId): void
    {
        $db   = \Config\Database::connect();
        $paid = $db->table('ci_debt_installments')
                   ->selectSum('paid_amount', 'total_paid')
                   ->where('debt_id', $debtId)
                   ->get()->getRow()->total_paid ?? 0;

        $debt = $this->find($debtId);
        if (!$debt) return;

        $status = 'aktif';
        if ((float)$paid >= (float)$debt['total_amount']) {
            $status = 'lunas';
        }

        $this->update($debtId, [
            'paid_amount' => (float)$paid,
            'status'      => $status,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
