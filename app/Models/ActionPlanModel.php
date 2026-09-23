<?php

namespace App\Models;

use CodeIgniter\Model;

class ActionPlanModel extends Model
{
    protected $table      = 'action_plan';
    protected $primaryKey = 'action_id';

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'company_id',
        'goal_id',
        'title',
        'assignee_id',
        'due_date',
        'status',
        'progress',
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
