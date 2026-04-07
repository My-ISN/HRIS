<?php
namespace App\Models;

use CodeIgniter\Model;

class PolicyModel extends Model
{
    protected $table      = 'ci_policies';
    protected $primaryKey = 'policy_id';
    protected $allowedFields = [
        'policy_id','company_id','title','category','category_id',
        'description','attachment','attachment_type','added_by','created_at'
    ];
    protected $validationRules    = [];
    protected $validationMessages = [];
    protected $skipValidation     = false;
}
