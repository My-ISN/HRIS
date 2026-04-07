<?php

namespace App\Models;

use CodeIgniter\Model;

class RakModel extends Model
{
    protected $table         = 'ci_rak_dokumen';
    protected $primaryKey    = 'rak_id';
    protected $allowedFields = [
        'company_id', 'nama_rak', 'warna',
        'created_by', 'created_at', 'updated_at',
    ];
    protected $useTimestamps  = false;
    protected $skipValidation = true;
}
