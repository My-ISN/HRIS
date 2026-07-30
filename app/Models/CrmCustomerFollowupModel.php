<?php
namespace App\Models;

use CodeIgniter\Model;

class CrmCustomerFollowupModel extends Model {
    protected $table = 'ci_crm_customer_followup';
    protected $primaryKey = 'followup_id';
    
    protected $allowedFields = [
        'followup_id',
        'customer_id',
        'company_id',
        'notes',
        'followup_date',
        'next_followup',
        'created_by',
        'created_at'
    ];
}
