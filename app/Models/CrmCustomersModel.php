<?php
namespace App\Models;

use CodeIgniter\Model;

class CrmCustomersModel extends Model {
    protected $table = 'ci_crm_customers';
    protected $primaryKey = 'customer_id';
    
    protected $allowedFields = [
        'customer_id',
        'company_id',
        'customer_type',
        'client_name',
        'company_name',
        'category_id',
        'contact_number',
        'email',
        'city',
        'address',
        'notes',
        'followup_period_months',
        'last_followup',
        'next_followup',
        'status',
        'created_by',
        'created_at',
        'updated_at'
    ];
}
