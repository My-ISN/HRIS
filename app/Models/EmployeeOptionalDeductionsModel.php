<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeOptionalDeductionsModel extends Model
{
    protected $table = 'ci_employee_optional_deductions';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'user_id',
        'option_title',
        'month',
        'contract_amount',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Kalau perlu validasi bisa ditambahin di sini
    protected $validationRules = [
        'user_id' => 'required|integer',
        'option_title' => 'required|string|max_length[255]',
        'month' => 'required',
        'contract_amount' => 'required|integer',
    ];

    protected $validationMessages = [];
    protected $skipValidation = false;
}
