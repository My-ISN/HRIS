<?php

namespace App\Models;

use CodeIgniter\Model;

class LaptopUnitsModel extends Model
{
    protected $table = 'ci_laptop_units';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'laptop_id',
        'barcode',
        'verified',
        'serial_number',
        'kondisi',
        'status',
        'tanggal_masuk',
        'catatan',
        'company_id',
        'added_by',
        'created_at',
        'updated_at'
    ];

    protected $useTimestamps = false; // We can set manually on insert/update or let CI4 handle it if we define protected $useTimestamps = true; but set type to datetime. Let's do manual or let CI handle it. Let's use manual to prevent timezone and formatting issues.
    
    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
