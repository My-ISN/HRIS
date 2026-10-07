<?php

namespace App\Models;

use CodeIgniter\Model;

class GoalDailyActualModel extends Model
{
    protected $table      = 'ci_goal_daily_actual';
    protected $primaryKey = 'id';

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tracking_id',
        'owner_id',
        'actual_date',
        'target_value',
        'actual_value',
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
