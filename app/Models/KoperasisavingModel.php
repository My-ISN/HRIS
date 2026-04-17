<?php

namespace App\Models;

use CodeIgniter\Model;

class KoperasisavingModel extends Model
{
    protected $table = 'ci_koperasi_savings';
    protected $primaryKey = 'saving_id';

    protected $allowedFields = [
        'saving_id',
        'request_id',
        'staff_id',
        'company_id',
        'amount',
        'saving_date',
        'notes',
        'created_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
