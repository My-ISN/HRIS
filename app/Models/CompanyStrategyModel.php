<?php

namespace App\Models;

use CodeIgniter\Model;

class CompanyStrategyModel extends Model
{
    protected $table      = 'ci_company_strategy';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'company_id',
        'vision',
        'mission',
        'culture',
        'vision_updated_at',
        'mission_updated_at',
        'culture_updated_at',
        'updated_by',
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
