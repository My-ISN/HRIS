<?php

namespace App\Models;

use CodeIgniter\Model;

class BonusMonthlyRecordModel extends Model
{
    protected $table = 'ci_bonus_monthly_records';
    protected $primaryKey = 'record_id';

    protected $allowedFields = [
        'company_id',
        'staff_id',
        'department_id',
        'indicator_id',
        'period_month',
        'period_year',
        'actual_value',
        'is_achieved',
        'points_earned',
        'notes',
        'input_by',
        'created_at',
        'updated_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
