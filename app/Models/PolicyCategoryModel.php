<?php
namespace App\Models;

use CodeIgniter\Model;

class PolicyCategoryModel extends Model
{
    protected $table      = 'ci_policy_categories';
    protected $primaryKey = 'category_id';
    protected $allowedFields = ['company_id','name','color','created_at'];
    protected $validationRules    = [];
    protected $validationMessages = [];
    protected $skipValidation     = false;

    public function getByCompany(int $company_id): array
    {
        return $this->where('company_id', $company_id)
                    ->orderBy('name', 'ASC')
                    ->findAll();
    }
}
