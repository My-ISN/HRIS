<?php

namespace App\Models;

use CodeIgniter\Model;

class ExperienceModel extends Model
{
    protected $table      = 'ci_erp_employee_experience';
    protected $primaryKey = 'experience_id';

    protected $allowedFields = [
        'user_id',
        'company_name',
        'from_date',
        'to_date',
        'post',
        'description',
        'created_at'
    ];

    protected $useTimestamps = false; // Using default current_timestamp in DB
}
