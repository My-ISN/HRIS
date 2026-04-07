<?php

namespace App\Models;

use CodeIgniter\Model;

class PersonalBudgetModel extends Model
{
    protected $table      = 'ci_personal_budgets';
    protected $primaryKey = 'budget_id';

    protected $allowedFields = [
        'budget_id',
        'user_id',
        'category',
        'amount',
        'budget_month',
        'created_at',
    ];

    protected $validationRules    = [];
    protected $validationMessages = [];
    protected $skipValidation     = false;
}
