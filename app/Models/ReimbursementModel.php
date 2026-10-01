<?php
namespace App\Models;

use CodeIgniter\Model;

class ReimbursementModel extends Model {

    protected $table = 'ci_reimbursement_requests';
    protected $primaryKey = 'reimbursement_id';

    protected $allowedFields = [
        'company_id',
        'employee_id',
        'contract_tax_option',
        'is_fixed',
        'option_title',
        'contract_amount',
        'month_year',
        'reason',
        'attachment',
        'status',
        'approved_by',
        'approved_at',
        'contract_option_id',
        'created_at',
        'updated_at'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
