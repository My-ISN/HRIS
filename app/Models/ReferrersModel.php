<?php
namespace App\Models;

use CodeIgniter\Model;

class ReferrersModel extends Model {
    protected $table = 'ci_referrers';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'company_id',
        'user_id',
        'referral_code',
        'name',
        'phone',
        'email',
        'category',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'commission_type',
        'commission_rate',
        'points',
        'status',
        'notes',
        'created_at',
        'updated_at'
    ];
}
