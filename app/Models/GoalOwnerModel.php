<?php

namespace App\Models;

use CodeIgniter\Model;

class GoalOwnerModel extends Model
{
    protected $table      = 'ci_goal_owner';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'tracking_id',
        'owner_id',
        'frequency',
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
