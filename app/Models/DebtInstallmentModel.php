<?php

namespace App\Models;

use CodeIgniter\Model;

class DebtInstallmentModel extends Model
{
    protected $table         = 'ci_debt_installments';
    protected $primaryKey    = 'installment_id';
    protected $allowedFields = [
        'debt_id', 'installment_no', 'amount', 'paid_amount', 'remaining_amount',
        'due_date', 'paid_date', 'payment_proof', 'paid_by', 'catatan', 'status', 'created_at',
    ];
    protected $useTimestamps  = false;
    protected $skipValidation = true;

    public function getByDebt(int $debtId): array
    {
        return $this->where('debt_id', $debtId)
                    ->orderBy('installment_no', 'ASC')
                    ->findAll();
    }

    /**
     * Generate jadwal cicilan.
     * 
     * Jika $cicilanPerBulan diisi → cicilan 1 s/d (n-1) = $cicilanPerBulan, cicilan terakhir = sisa.
     * Jika $cicilanPerBulan null  → bagi rata (total ÷ jumlahBulan), selisih ke cicilan terakhir.
     */
    public function generateSchedule(int $debtId, float $totalAmount, int $jumlahBulan, string $tanggalMulai, int $dayOfMonth, ?float $cicilanPerBulan = null): void
    {
        if ($cicilanPerBulan !== null && $cicilanPerBulan > 0) {
            // Mode baru: nominal per bulan tetap, cicilan terakhir dapat sisa
            $perCicilan = $cicilanPerBulan;
            $sisaAkhir  = round($totalAmount - ($cicilanPerBulan * ($jumlahBulan - 1)), 2);
        } else {
            // Mode lama: bagi rata, selisih ke cicilan terakhir
            $perCicilan = round($totalAmount / $jumlahBulan, 2);
            $sisaBeda   = round($totalAmount - ($perCicilan * $jumlahBulan), 2);
            $sisaAkhir  = $perCicilan + $sisaBeda;
        }

        $startDate = new \DateTime($tanggalMulai);

        for ($i = 1; $i <= $jumlahBulan; $i++) {
            $due = clone $startDate;
            $due->modify('+' . ($i - 1) . ' month');
            $due->setDate((int)$due->format('Y'), (int)$due->format('m'), min($dayOfMonth, (int)$due->format('t')));
            $amount = ($i === $jumlahBulan) ? $sisaAkhir : $perCicilan;

            $this->insert([
                'debt_id'          => $debtId,
                'installment_no'   => $i,
                'amount'           => $amount,
                'paid_amount'      => 0,
                'remaining_amount' => $amount,
                'due_date'         => $due->format('Y-m-d'),
                'status'           => 'belum',
                'created_at'       => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * Proses pembayaran — bisa lunas sekaligus atau sebagian.
     * Jika bayar < sisa → status jadi "sebagian" + auto buat cicilan baru untuk sisa.
     */
    public function processPayment(int $installmentId, float $bayarAmount, int $paidBy, string $catatan = '', ?string $proofFile = null, ?string $paidDate = null): array
    {
        $installment = $this->find($installmentId);
        if (!$installment) return ['error' => 'Cicilan tidak ditemukan.'];
        if ($installment['status'] === 'lunas') return ['error' => 'Cicilan ini sudah lunas.'];

        $remaining = (float)$installment['remaining_amount'];

        if ($bayarAmount > $remaining + 0.01) {
            return ['error' => 'Nominal bayar (Rp ' . number_format($bayarAmount, 0, ',', '.') . ') melebihi sisa cicilan (Rp ' . number_format($remaining, 0, ',', '.') . ').'];
        }

        $newPaid      = (float)$installment['paid_amount'] + $bayarAmount;
        $newRemaining = round($remaining - $bayarAmount, 2);
        $isLunas      = $newRemaining <= 0;

        $resolvedPaidDate = !empty($paidDate) ? $paidDate : date('Y-m-d');

        $updateData = [
            'paid_amount'      => $newPaid,
            'remaining_amount' => max(0, $newRemaining),
            'status'           => $isLunas ? 'lunas' : 'sebagian',
            'paid_date'        => $resolvedPaidDate,
            'paid_by'          => $paidBy,
            'catatan'          => $catatan,
        ];
        if ($proofFile) $updateData['payment_proof'] = $proofFile;
        $this->update($installmentId, $updateData);

        return [
            'status'             => $isLunas ? 'lunas' : 'sebagian',
            'bayar'              => $bayarAmount,
            'sisa'               => max(0, $newRemaining),
            'new_installment_id' => null,
        ];
    }

    public function updateOverdue(): void
    {
        $this->db->query(
            "UPDATE ci_debt_installments 
             SET status = 'terlambat' 
             WHERE status IN ('belum','sebagian') AND due_date < CURDATE()"
        );
    }

    public function getDueTodayWithRental(): array
    {
        return $this->db->table('ci_debt_installments i')
            ->select('i.*, d.rental_id, d.reason, r.invoice_number, r.nama_pribadi, r.nama_perusahaan, r.jenis_sewa, r.whatsapp')
            ->join('ci_rental_debts d', 'd.debt_id = i.debt_id', 'left')
            ->join('ci_rentals r', 'r.rental_id = d.rental_id', 'left')
            ->where('i.due_date', date('Y-m-d'))
            ->whereIn('i.status', ['belum', 'sebagian', 'terlambat'])
            ->get()->getResultArray();
    }
}
