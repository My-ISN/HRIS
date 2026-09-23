<?php

namespace App\Models;

use CodeIgniter\Model;

class KpiTemplateModel extends Model
{
    protected $table      = 'ci_kpi_template';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'function_name',
        'kpi_name',
        'suggested_unit',
        'suggested_direction',
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
