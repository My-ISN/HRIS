<?php

namespace App\Models;

use CodeIgniter\Model;

class EducationModel extends Model
{
    protected $table = 'ci_erp_employee_education';
    protected $primaryKey = 'education_id';
    protected $allowedFields = ['user_id', 'school_university', 'degree', 'from_year', 'to_year', 'description', 'created_at'];

    protected $useTimestamps = false;
    protected $validationRules    = [];
    protected $validationMessages = [];
    protected $skipValidation     = false;
}
