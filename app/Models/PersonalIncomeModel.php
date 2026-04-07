<?php

namespace App\Models;

use CodeIgniter\Model;

class PersonalIncomeModel extends Model
{
    protected $table      = 'ci_personal_income';
    protected $primaryKey = 'income_id';

    protected $allowedFields = [
        'income_id',
        'user_id',
        'amount',
        'income_date',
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
     * Total pemasukan bulan tertentu untuk satu user.
     * @param int    $user_id
     * @param string $month  format: 'Y-m'
     */
    public function monthlyTotal(int $user_id, string $month): float
    {
        $row = $this->db->table($this->table)
            ->selectSum('amount', 'total')
            ->where('user_id', $user_id)
            ->where("DATE_FORMAT(income_date, '%Y-%m')", $month)
            ->get()->getRow();

        return (float)($row->total ?? 0);
    }

    /**
     * Total pemasukan per kategori untuk bulan tertentu.
     */
    public function monthlyByCategory(int $user_id, string $month): array
    {
        return $this->db->table($this->table)
            ->select('category, SUM(amount) as total')
            ->where('user_id', $user_id)
            ->where("DATE_FORMAT(income_date, '%Y-%m')", $month)
            ->groupBy('category')
            ->orderBy('total', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Total pemasukan per kategori untuk satu tahun.
     */
    public function yearlyByCategory(int $user_id, string $year): array
    {
        return $this->db->table($this->table)
            ->select('category, SUM(amount) as total')
            ->where('user_id', $user_id)
            ->where("YEAR(income_date)", $year)
            ->groupBy('category')
            ->orderBy('total', 'DESC')
            ->get()->getResultArray();
    }
}
