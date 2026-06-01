<?php

namespace App\Models;

use CodeIgniter\Model;

class ExpenseModel extends Model
{
    protected $table            = 'ci_erp_expenses';
    protected $primaryKey       = 'expense_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'company_id', 'project_id', 'budget_id', 'task_id', 'category_id',
        'title', 'amount', 'expense_date', 'description', 'status',
        'added_by', 'approved_by', 'approved_at', 'rejection_note'
    ];

    protected bool $allowEmptyInserts = false;

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get expenses with full join details
     */
    public function getExpensesWithDetails(int $company_id, ?string $search = null, ?string $status = null): array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('ci_erp_expenses e')
            ->select('e.*, p.title AS project_name, c.name AS category_name, c.color AS category_color,
                      u.first_name, u.last_name, t.task_name AS task_title')
            ->join('ci_projectss p',          'p.project_id = e.project_id',         'left')
            ->join('ci_erp_budget_categories c',  'c.category_id = e.category_id',       'left')
            ->join('ci_erp_users u',              'u.user_id = e.added_by',               'left')
            ->join('ci_tasks t',              't.task_id = e.task_id',               'left')
            ->where('e.company_id', $company_id)
            ->orderBy('e.expense_id', 'DESC');

        if (!empty($search)) {
            $builder->groupStart()
                ->like('e.title', $search)
                ->orLike('p.title', $search)
                ->orLike('c.name', $search)
                ->groupEnd();
        }

        if (!empty($status)) {
            $builder->where('e.status', $status);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Get status counts for a company
     */
    public function getStatsByCompany(int $company_id): array
    {
        $db = \Config\Database::connect();
        $rows = $db->table('ci_erp_expenses')
            ->select('status, COUNT(*) AS cnt, SUM(amount) AS total')
            ->where('company_id', $company_id)
            ->groupBy('status')
            ->get()->getResultArray();

        $stats = [
            'total'    => 0,
            'pending'  => 0,
            'approved' => 0,
            'rejected' => 0,
            'total_amount' => 0,
        ];

        foreach ($rows as $r) {
            $stats['total']        += (int)$r['cnt'];
            $stats['total_amount'] += (float)$r['total'];
            $stats[$r['status']]    = (int)$r['cnt'];
        }

        return $stats;
    }

    /**
     * Get recent expenses for dashboard
     */
    public function getRecentExpenses(int $company_id, int $limit = 8): array
    {
        $db = \Config\Database::connect();
        return $db->table('ci_erp_expenses e')
            ->select('e.*, p.title AS project_name, c.name AS category_name, c.color AS category_color,
                      u.first_name, u.last_name')
            ->join('ci_projectss p',         'p.project_id = e.project_id',   'left')
            ->join('ci_erp_budget_categories c', 'c.category_id = e.category_id', 'left')
            ->join('ci_erp_users u',             'u.user_id = e.added_by',         'left')
            ->where('e.company_id', $company_id)
            ->orderBy('e.expense_id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }
}
