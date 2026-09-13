<?php 
namespace App\Models;

use CodeIgniter\Model;

class UserStatusModel extends Model
{
    protected $table      = 'ci_erp_users';
    protected $primaryKey = 'user_id';
    
    // Jika diperlukan, daftarkan field yang boleh diisi
    protected $allowedFields = [
        'user_role_id', 'user_type', 'company_id', 'first_name', 'last_name', 'email', 
        'username', 'password', 'company_name', 'trading_name', 'registration_no', 
        'government_tax', 'company_type_id', 'profile_photo', 'contact_number', 'gender', 
        'address_1', 'address_2', 'city', 'state', 'zipcode', 'country', 'last_login_date', 
        'last_logout_date', 'last_login_ip', 'is_logged_in', 'is_active', 'created_at',
        'last_activity_timestamp', 'last_mobile_activity_timestamp', 'activity_length', 'activity_ranking'
    ];

    public function getUsersWithStatus()
    {
        return $this->db->table($this->table)
            ->select("user_id, username, profile_photo, first_name, last_name, last_activity_timestamp, last_mobile_activity_timestamp, activity_length")
            ->orderBy('activity_length DESC')
            ->get()
            ->getResultArray();
    }
}
