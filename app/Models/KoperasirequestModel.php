<?php

namespace App\Models;

use CodeIgniter\Model;

class KoperasirequestModel extends Model
{
    protected $table = 'ci_koperasi_requests';
    protected $primaryKey = 'request_id';

    protected $allowedFields = [
        'request_id',
        'company_id',
        'staff_id',
        'monthly_amount',
        'duration_months',
        'start_date',
        'reason',
        'is_approved',
        'created_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
