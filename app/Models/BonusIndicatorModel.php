<?php

namespace App\Models;

use CodeIgniter\Model;

class BonusIndicatorModel extends Model
{
    protected $table = 'ci_bonus_indicators';
    protected $primaryKey = 'indicator_id';

    protected $allowedFields = [
        'company_id',
        'department_id',
        'designation_id',
        'staff_id',
        'indicator_name',
        'description',
        'source_type',
        'attendance_mode',
        'target_value',
        'unit',
        'weight',
        'is_active',
        'created_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
