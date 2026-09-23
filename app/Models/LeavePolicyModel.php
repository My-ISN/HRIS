<?php

namespace App\Models;

use CodeIgniter\Model;

class LeavePolicyModel extends Model
{
    protected $table      = 'leave_policy';
    protected $primaryKey = 'policy_id';

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'leave_type_id',
        'company_id',
        'min_masa_kerja_bulan',
        'default_kuota_per_tahun',
        'prorate_tahun_pertama',
        'reset_method',
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
