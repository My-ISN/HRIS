<?php

namespace App\Models;

use CodeIgniter\Model;

class GoalMonthlyModel extends Model
{
    protected $table      = 'ci_goal_monthly_actual';
    protected $primaryKey = 'id';

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tracking_id',
        'owner_id',
        'year',
        'month',
        'target_value',
        'actual_value',
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
