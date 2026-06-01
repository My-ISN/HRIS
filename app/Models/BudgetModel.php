<?php

namespace App\Models;

use CodeIgniter\Model;

class BudgetModel extends Model
{
    protected $table            = 'ci_erp_budgets';
    protected $primaryKey       = 'budget_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'company_id', 'project_id', 'title', 'total_budget',
        'period_type', 'start_date', 'end_date', 'description',
        'category', 'status', 'added_by'
    ];

    protected bool $allowEmptyInserts = false;

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get budgets with project name joined
     */
    public function getBudgetsWithProject(int $company_id, ?string $search = null): array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('ci_erp_budgets b')
            ->select('b.*, p.title AS project_name')
            ->join('ci_projectss p', 'p.project_id = b.project_id', 'left')
            ->where('b.company_id', $company_id)
            ->orderBy('b.budget_id', 'DESC');

        if (!empty($search)) {
            $builder->groupStart()
                ->like('b.title', $search)
                ->orLike('p.title', $search)
                ->orLike('b.category', $search)
                ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Get total spent on a budget (sum of approved expenses)
     */
    public function getTotalSpent(int $budget_id): float
    {
        $db = \Config\Database::connect();
        $result = $db->table('ci_erp_expenses')
            ->selectSum('amount')
            ->where('budget_id', $budget_id)
            ->where('status', 'approved')
            ->get()->getRowArray();
        return (float)($result['amount'] ?? 0);
    }

    /**
     * Summary stats for dashboard
     */
    public function getDashboardStats(int $company_id): array
    {
        $db = \Config\Database::connect();

        $budgets = $db->table('ci_erp_budgets')
            ->where('company_id', $company_id)
            ->get()->getResultArray();

        $totalBudget   = 0;
        $totalSpent    = 0;
        $activeBudgets = 0;

        foreach ($budgets as $b) {
            $totalBudget += (float)$b['total_budget'];
            $spent = $this->getTotalSpent((int)$b['budget_id']);
            $totalSpent += $spent;
            if ($b['status'] == 1) $activeBudgets++;
        }

        $remaining   = $totalBudget - $totalSpent;
        $utilization = $totalBudget > 0 ? round(($totalSpent / $totalBudget) * 100, 1) : 0;

        // Pending approvals
        $pending = $db->table('ci_erp_expenses')
            ->where('company_id', $company_id)
            ->where('status', 'pending')
            ->countAllResults();

        return [
            'total_budget'    => $totalBudget,
            'total_spent'     => $totalSpent,
            'remaining'       => $remaining,
            'utilization'     => $utilization,
            'active_budgets'  => $activeBudgets,
            'pending_approvals' => $pending,
        ];
    }

    /**
     * Get top categories by approved spend
     */
    public function getTopCategories(int $company_id, int $limit = 6): array
    {
        $db = \Config\Database::connect();
        return $db->table('ci_erp_expenses e')
            ->select('c.name, c.color, SUM(e.amount) AS spent, b.total_budget AS budget_total')
            ->join('ci_erp_budget_categories c', 'c.category_id = e.category_id', 'left')
            ->join('ci_erp_budgets b', 'b.budget_id = e.budget_id', 'left')
            ->where('e.company_id', $company_id)
            ->where('e.status', 'approved')
            ->groupBy('e.category_id')
            ->orderBy('spent', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }
}
