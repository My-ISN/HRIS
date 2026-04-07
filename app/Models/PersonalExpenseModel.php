<?php

namespace App\Models;

use CodeIgniter\Model;

class PersonalExpenseModel extends Model
{
    protected $table      = 'ci_personal_expenses';
    protected $primaryKey = 'expense_id';

    protected $allowedFields = [
        'expense_id',
        'user_id',
        'amount',
        'expense_date',
        'category',
        'description',
        'payment_method',
        'is_recurring',
        'created_at',
    ];

    protected $validationRules    = [];
    protected $validationMessages = [];
    protected $skipValidation     = false;

    /**
     * Total pengeluaran bulan tertentu untuk satu user.
     */
    public function monthlyTotal(int $user_id, string $month): float
    {
        $row = $this->db->table($this->table)
            ->selectSum('amount', 'total')
            ->where('user_id', $user_id)
            ->where("DATE_FORMAT(expense_date, '%Y-%m')", $month)
            ->get()->getRow();

        return (float)($row->total ?? 0);
    }

    /**
     * Total pengeluaran kategori tertentu di bulan tertentu.
     */
    public function categoryTotal(int $user_id, string $category, string $month): float
    {
        $row = $this->db->table($this->table)
            ->selectSum('amount', 'total')
            ->where('user_id', $user_id)
            ->where('category', $category)
            ->where("DATE_FORMAT(expense_date, '%Y-%m')", $month)
            ->get()->getRow();

        return (float)($row->total ?? 0);
    }

    /**
     * Pengeluaran per kategori untuk bulan tertentu.
     */
    public function monthlyByCategory(int $user_id, string $month): array
    {
        return $this->db->table($this->table)
            ->select('category, SUM(amount) as total')
            ->where('user_id', $user_id)
            ->where("DATE_FORMAT(expense_date, '%Y-%m')", $month)
            ->groupBy('category')
            ->orderBy('total', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Pengeluaran per kategori untuk satu tahun.
     */
    public function yearlyByCategory(int $user_id, string $year): array
    {
        return $this->db->table($this->table)
            ->select('category, SUM(amount) as total')
            ->where('user_id', $user_id)
            ->where("YEAR(expense_date)", $year)
            ->groupBy('category')
            ->orderBy('total', 'DESC')
            ->get()->getResultArray();
    }
}
