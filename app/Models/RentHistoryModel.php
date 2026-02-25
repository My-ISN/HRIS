<?php

namespace App\Models;

use CodeIgniter\Model;

class RentHistoryModel extends Model
{
    protected $table            = 'ci_rent_history';
    protected $primaryKey       = 'rent_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'account_id',
        'kode_laptop',
        'rent_date',
        'return_date',
        'status',
        'note',
        'created_at'
    ];

    protected $useTimestamps = false;

    // Optional validation (jika diperlukan)
    protected $validationRules = [
        'account_id'  => 'required|integer',
        'kode_laptop' => 'required|string',
        'rent_date'   => 'required|valid_date'
    ];
}
