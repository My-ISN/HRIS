<?php

namespace App\Models;

use CodeIgniter\Model;

class ThrModel extends Model
{
    protected $table = 'ci_erp_thr_payments';
    protected $primaryKey = 'thr_id';

    protected $allowedFields = [
        'thr_id',
        'company_id',
        'staff_id',
        'thr_year',
        'thr_month',
        'basic_salary',
        'allowances_amount',
        'masa_kerja_bulan',
        'thr_amount',
        'payment_method',
        'status',
        'created_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
