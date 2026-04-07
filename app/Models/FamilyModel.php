<?php

namespace App\Models;

use CodeIgniter\Model;

class FamilyModel extends Model
{
    protected $table = 'ci_erp_employee_family';
    protected $primaryKey = 'family_id';
    protected $allowedFields = ['family_id', 'user_id', 'member_name', 'relation', 'date_of_birth', 'occupation', 'phone_number', 'created_at'];
}
