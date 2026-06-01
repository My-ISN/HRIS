<?php

namespace App\Models;

use CodeIgniter\Model;

class BudgetCategoryModel extends Model
{
    protected $table            = 'ci_erp_budget_categories';
    protected $primaryKey       = 'category_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'company_id', 'name', 'color'
    ];

    protected bool $allowEmptyInserts = false;

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    /**
     * Get categories for a company (includes global defaults company_id=0)
     */
    public function getForCompany(int $company_id): array
    {
        return $this->where('company_id', 0)
                    ->orWhere('company_id', $company_id)
                    ->orderBy('category_id', 'ASC')
                    ->findAll();
    }
}
