<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeContractModel extends Model
{
    protected $table = 'ci_employee_contracts_signed';
    protected $primaryKey = 'contract_id';
    protected $allowedFields = ['user_id', 'contract_text', 'signature_base64', 'signed_at', 'ip_address'];
    protected $useTimestamps = false;
}
