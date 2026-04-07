<?php

namespace App\Models;

use CodeIgniter\Model;

class DebtModel extends Model
{
    protected $table         = 'ci_rental_debts';
    protected $primaryKey    = 'debt_id';
    protected $allowedFields = [
        'rental_id', 'company_id', 'total_amount', 'paid_amount',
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
        return $this->where('rental_id', $rentalId)->first();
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
