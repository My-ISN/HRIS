<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class PasswordManagerController extends BaseMobileController
{
    public function get_passwords()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $company_id = ($user['user_type'] == 'company') ? $user['user_id'] : $user['company_id'];

            if ($user['user_type'] == 'company') {
                // Company: tampilkan semua akun miliknya
                $accounts = $db->table('account')
                    ->where('company_id', $company_id)
                    ->orderBy('name', 'ASC')
                    ->get()->getResultArray();
            } else {
                // Staff: hanya tampilkan akun yang di-share ke dia
                $shared_ids = $db->table('account_shares')
                    ->select('id_acc')
                    ->where('user_id', $user['user_id'])
                    ->get()->getResultArray();
                $shared_ids = array_column($shared_ids, 'id_acc');

                if (!empty($shared_ids)) {
                    $accounts = $db->table('account')
                        ->whereIn('id_acc', $shared_ids)
                        ->orderBy('name', 'ASC')
                        ->get()->getResultArray();
                } else {
                    $accounts = [];
                }
            }

            // Fetch details count & shared users
            foreach ($accounts as &$acc) {
                $count = $db->table('saved_passwords')->where('id_acc', $acc['id_acc'])->countAllResults();
                $acc['total_passwords'] = $count;

                // Fetch shared staff names
                $shared_users = $db->table('account_shares')
                    ->select('account_shares.*, ci_erp_users.first_name, ci_erp_users.last_name')
                    ->join('ci_erp_users', 'ci_erp_users.user_id = account_shares.user_id', 'left')
                    ->where('id_acc', $acc['id_acc'])
                    ->get()->getResultArray();
                
                $staff_names = [];
                foreach ($shared_users as $su) {
                    $staff_names[] = $su['first_name'] . ' ' . $su['last_name'];
                }
                $acc['shared_to_staff'] = $staff_names;
                $acc['shared_users'] = $shared_users;
            }

            return $this->respond(['status' => true, 'data' => $accounts]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_password_details()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $user_id = $this->request->getGet('user_id');
        $id_acc = $this->request->getGet('id_acc');
        if (!$user_id || !$id_acc) {
            return $this->respond(['status' => false, 'message' => 'User ID and Account ID are required'], 400);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            // Check Access
            $company_id = ($user['user_type'] == 'company') ? $user['user_id'] : $user['company_id'];
            $account = $db->table('account')->where('id_acc', $id_acc)->get()->getRowArray();
            if (!$account) {
                return $this->respond(['status' => false, 'message' => 'Account not found'], 404);
            }

            if ($user['user_type'] != 'company') {
                // Must be shared to this staff
                $shared = $db->table('account_shares')
                    ->where('id_acc', $id_acc)
                    ->where('user_id', $user['user_id'])
                    ->get()->getRowArray();
                if (!$shared) {
                    return $this->respond(['status' => false, 'message' => 'Access Denied'], 403);
                }
            } else {
                // Company: must own the account
                if ($account['company_id'] != $company_id) {
                    return $this->respond(['status' => false, 'message' => 'Access Denied'], 403);
                }
            }

            // 1. Get the Columns (Services) for this account
            $services = $db->table('services')->where('id_acc', $id_acc)->orderBy('id_service', 'ASC')->get()->getResultArray();

            // 2. Get all Password Entries (Rows)
            $entries = $db->table('saved_passwords')->where('id_acc', $id_acc)->get()->getResultArray();
            
            // 3. Attach values
            foreach ($entries as &$entry) {
                $values = $db->table('saved_password_values')->where('id_pass', $entry['id_pass'])->get()->getResultArray();
                $mapped_values = [];
                foreach ($values as $val) {
                    $mapped_values[$val['id_service']] = $val['field_value'];
                }
                $entry['fields'] = $mapped_values;
            }

            return $this->respond([
                'status' => true,
                'account' => $account,
                'services' => $services,
                'entries' => $entries
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_password_share_list()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $user_id = $this->request->getGet('user_id');
        $id_acc = $this->request->getGet('id_acc');
        if (!$user_id || !$id_acc) {
            return $this->respond(['status' => false, 'message' => 'User ID and Account ID are required'], 400);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user || $user['user_type'] != 'company') {
                return $this->respond(['status' => false, 'message' => 'Unauthorized or Forbidden'], 403);
            }

            // Shared user IDs for this account
            $shared = $db->table('account_shares')
                ->select('user_id')
                ->where('id_acc', $id_acc)
                ->get()->getResultArray();
            $shared_ids = array_map(function($val) { return (int)$val['user_id']; }, $shared);

            // All active staff for this company
            $company_id = $user['user_id'];
            $all_staff = $db->table('ci_erp_users')
                ->select('user_id, first_name, last_name, email, profile_photo')
                ->where('company_id', $company_id)
                ->where('user_type', 'staff')
                ->where('is_active', 1)
                ->orderBy('first_name', 'ASC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'all_staff'  => $all_staff,
                'shared_ids' => $shared_ids,
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function share_password_account()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $user_id = $this->request->getPost('user_id');
        $id_acc = $this->request->getPost('id_acc');
        $target_user_ids = $this->request->getPost('user_ids');
        
        if (!$user_id || !$id_acc) {
            return $this->respond(['status' => false, 'message' => 'User ID and Account ID are required'], 400);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user || $user['user_type'] != 'company') {
                return $this->respond(['status' => false, 'message' => 'Unauthorized or Forbidden'], 403);
            }

            // Hapus semua share lama untuk akun ini
            $db->table('account_shares')->where('id_acc', $id_acc)->delete();

            // Parse user IDs
            if (!empty($target_user_ids)) {
                if (is_string($target_user_ids)) {
                    $uids = explode(',', $target_user_ids);
                } else if (is_array($target_user_ids)) {
                    $uids = $target_user_ids;
                } else {
                    $uids = [$target_user_ids];
                }

                $rows = [];
                foreach ($uids as $uid) {
                    $uid = trim($uid);
                    if ($uid !== '') {
                        $rows[] = [
                            'id_acc'    => (int)$id_acc,
                            'user_id'   => (int)$uid,
                            'shared_by' => (int)$user['user_id'],
                            'created_at'=> date('Y-m-d H:i:s'),
                        ];
                    }
                }
                if (!empty($rows)) {
                    $db->table('account_shares')->insertBatch($rows);
                }
            }

            return $this->respond(['status' => true, 'message' => 'Share updated successfully']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function revoke_password_share()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $user_id = $this->request->getPost('user_id');
        $id_acc = $this->request->getPost('id_acc');
        $target_user_id = $this->request->getPost('target_user_id');

        if (!$user_id || !$id_acc || !$target_user_id) {
            return $this->respond(['status' => false, 'message' => 'Missing parameter'], 400);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user || $user['user_type'] != 'company') {
                return $this->respond(['status' => false, 'message' => 'Unauthorized or Forbidden'], 403);
            }

            $db->table('account_shares')
                ->where('id_acc', (int)$id_acc)
                ->where('user_id', (int)$target_user_id)
                ->delete();

            return $this->respond(['status' => true, 'message' => 'Share revoked successfully']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // -----------------------------------------------------------------------
    // MOBILE PASSWORD ENTRY: SAVE
    // -----------------------------------------------------------------------

    public function save_password_entry()
    {
        $user_id     = $this->request->getPost('user_id');
        $id_acc      = $this->request->getPost('id_acc');
        $description = $this->request->getPost('description');
        // fields is a JSON string: {"id_service": "value", ...}
        $fields_json = $this->request->getPost('fields');

        if (!$user_id || !$id_acc) {
            return $this->respond(['status' => false, 'message' => 'Missing parameter'], 400);
        }

        try {
            $db   = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            // Verify ownership: company user must own the account
            if ($user['user_type'] == 'company') {
                $account = $db->table('account')->where('id_acc', (int)$id_acc)->where('company_id', $user['user_id'])->get()->getRowArray();
            } else {
                // Staff can only add entry to accounts shared with them
                $shared = $db->table('account_shares')->where('id_acc', (int)$id_acc)->where('user_id', $user_id)->get()->getRowArray();
                $account = $shared ? $db->table('account')->where('id_acc', (int)$id_acc)->get()->getRowArray() : null;
            }
            if (!$account) {
                return $this->respond(['status' => false, 'message' => 'Account not found or access denied'], 403);
            }

            // Insert main password row
            $db->table('saved_passwords')->insert([
                'id_acc'      => (int)$id_acc,
                'description' => $description ?? ''
            ]);
            $id_pass = $db->insertID();

            // Insert dynamic field values
            $fields = $fields_json ? json_decode($fields_json, true) : [];
            if (!empty($fields) && is_array($fields)) {
                $rows = [];
                foreach ($fields as $id_service => $field_value) {
                    if ($field_value !== null && $field_value !== '') {
                        $rows[] = [
                            'id_pass'     => $id_pass,
                            'id_service'  => (int)$id_service,
                            'field_value' => $field_value
                        ];
                    }
                }
                if (!empty($rows)) {
                    $db->table('saved_password_values')->insertBatch($rows);
                }
            }

            return $this->respond(['status' => true, 'message' => 'Password entry saved', 'id_pass' => $id_pass]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // -----------------------------------------------------------------------
    // MOBILE PASSWORD ENTRY: DELETE
    // -----------------------------------------------------------------------

    public function delete_password_entry()
    {
        $user_id = $this->request->getPost('user_id');
        $id_pass = $this->request->getPost('id_pass');
        $id_acc  = $this->request->getPost('id_acc');

        if (!$user_id || !$id_pass) {
            return $this->respond(['status' => false, 'message' => 'Missing parameter'], 400);
        }

        try {
            $db   = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            // Verify ownership
            if ($user['user_type'] == 'company') {
                $account = $db->table('account')->where('id_acc', (int)$id_acc)->where('company_id', $user['user_id'])->get()->getRowArray();
            } else {
                $shared  = $db->table('account_shares')->where('id_acc', (int)$id_acc)->where('user_id', $user_id)->get()->getRowArray();
                $account = $shared ? $db->table('account')->where('id_acc', (int)$id_acc)->get()->getRowArray() : null;
            }
            if (!$account) {
                return $this->respond(['status' => false, 'message' => 'Account not found or access denied'], 403);
            }

            // Delete values first, then the entry
            $db->table('saved_password_values')->where('id_pass', (int)$id_pass)->delete();
            $db->table('saved_passwords')->where('id_pass', (int)$id_pass)->delete();

            return $this->respond(['status' => true, 'message' => 'Password entry deleted']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}