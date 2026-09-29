<?php
namespace App\Models;

use CodeIgniter\Model;

class ClientReferralsModel extends Model {
    protected $table = 'ci_client_referrals';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'company_id',
        'referrer_phone',
        'referrer_name',
        'referrer_user_id',
        'referrer_id',
        'referral_code',
        'referred_rental_id',
        'referred_client_name',
        'lead_phone',
        'order_number',
        'deal_amount',
        'commission_amount',
        'commission_status',
        'stage',
        'channel',
        'points',
        'status',
        'created_at',
        'updated_at'
    ];
}
