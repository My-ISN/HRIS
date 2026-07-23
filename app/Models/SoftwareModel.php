<?php

namespace App\Models;

use CodeIgniter\Model;

class SoftwareModel extends Model
{
    protected $table      = 'ci_erp_software';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'company_id',
        'name',
        'description',
        'category',
        'version',
        'download_link',
        'icon',
        'is_active',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
