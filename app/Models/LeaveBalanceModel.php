<?php

namespace App\Models;

use CodeIgniter\Model;

class LeaveBalanceModel extends Model
{
    protected $table      = 'leave_balance';
    protected $primaryKey = 'balance_id';

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = false;

    protected $allowedFields = [
        'employee_id',
        'leave_type_id',
        'company_id',
        'tahun',
        'kuota',
        'generated_at',
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
