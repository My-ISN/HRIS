<?php

namespace App\Models;

use CodeIgniter\Model;

class BonusPointRateModel extends Model
{
    protected $table = 'ci_bonus_point_rates';
    protected $primaryKey = 'rate_id';

    protected $allowedFields = [
        'company_id',
        'department_id',
        'bonus_year',
        'point_rate',
        'created_at',
        'updated_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
