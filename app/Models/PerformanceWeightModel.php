<?php

namespace App\Models;

use CodeIgniter\Model;

class PerformanceWeightModel extends Model
{
    protected $table      = 'performance_weight_setting';
    protected $primaryKey = 'setting_id';

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'company_id',
        'year',
        'performance_weight',
        'competency_weight',
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
