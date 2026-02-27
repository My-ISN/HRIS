<?php

namespace App\Models;

use CodeIgniter\Model;

class UsersModel extends Model
{
    protected $table = 'ci_erp_users';
    protected $primaryKey = 'user_id';

    protected $allowedFields = [
        'user_id',
        'user_role_id',
        'user_type',
        'company_id',
        'first_name',
        'last_name',
        'email',
        'username',
        'password',
        'company_name',
        'trading_name',
        'registration_no',
        'government_tax',
        'company_type_id',
        'profile_photo',
        'contact_number',
        'gender',
        'address_1',
        'address_2',
        'city',
        'state',
        'zipcode',
        'country',
        'last_login_date',
        'last_logout_date',
        'last_activity_timestamp',
        'activity_ranking',
        'activity_length',
        'last_login_ip',
        'is_logged_in',
        'is_active',
        'coins',
        'created_at'
    ];

    public function getActiveEmployees()
    {
        return $this->where('is_active', 1)
            ->where('user_type', 'staff')
            ->findAll();
    }

    public function getUserActivityRanking($userId)
    {
        // Ambil tanggal awal bulan sekarang
        $startOfMonth = strtotime(date('Y-m-01 00:00:00'));
        $endOfMonth = strtotime(date('Y-m-t 23:59:59'));

        $users = $this->select('user_id, activity_length')
            ->where('user_type', 'staff')
            ->where('is_active', 1)
            ->where('last_activity_timestamp >=', $startOfMonth)
            ->where('last_activity_timestamp <=', $endOfMonth)
            ->orderBy('activity_length', 'DESC')
            ->findAll();

        $rank = 1;
        foreach ($users as $user) {
            if ($user['user_id'] == $userId) {
                return $rank;
            }
            $rank++;
        }

        return null; // tidak ditemukan
    }

    public function getAllowedChatUsers($current_user_id, $user_role_id)
    {
        // Get the current user to check their true user_type
        $user = $this->find($current_user_id);

        // If they are a 'company' (like isn1234) OR 'super_user' (like adminmin)
        if ($user['user_type'] == 'super_user' || $user['user_type'] == 'company' || $user_role_id == 1) {
            // Admin: Sees everyone except themselves
            return $this->where('user_id !=', $current_user_id)
                        ->where('is_active', 1)
                        ->findAll();
        } else {
            // Regular Staff: Sees only people with the SAME role except themselves
            return $this->where('user_role_id', $user_role_id)
                        ->where('user_id !=', $current_user_id)
                        ->where('is_active', 1)
                        ->findAll();
        }
    }

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
