<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\AccountModel;
use App\Models\AccountShareModel;
use App\Models\ServicesModel;
use App\Models\SystemModel;
use App\Models\UsersModel;

class PasswordManager extends BaseController    
{
    protected $SystemModel;
    protected $UsersModel;
    protected $AccountModel;
    protected $ServicesModel;
    protected $AccountShareModel;
    protected $session;
    protected $usession;

    public function __construct()
    {
        $this->SystemModel = new SystemModel();
        $this->UsersModel = new UsersModel();
        $this->AccountModel = new AccountModel();
        $this->ServicesModel = new ServicesModel();
        $this->AccountShareModel = new AccountShareModel();
        $this->session = \Config\Services::session();
        $this->usession = $this->session->get('sup_username');
    }

    // ===========================
    // PAGE 1: ACCOUNTS LIST
    // ===========================
    public function accounts_index()
    {
        // Standard Checks (Login & Permissions)
        if(!$this->session->has('sup_username')){ return redirect()->to(site_url('erp/login')); }

        // --- ADD SECURITY CHECK ---
        $user_info = $this->UsersModel->where('user_id', $this->usession['sup_user_id'])->first();
        if($user_info['user_type'] != 'company'){
            if(!in_array('pass_account', staff_role_resource())) {
                $this->session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }
        // --------------------------
        
        // Basic setup data
        $xin_system = $this->SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'Accounts List | ' . $xin_system['application_name'];
        $data['breadcrumbs'] = 'Accounts';
        $data['path_url'] = 'accounts_list'; // Used by JS for active menu highlights

        // Fetch Accounts Data filtered by company
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];
        $data['all_accounts'] = $this->AccountModel->where('company_id', $company_id)->orderBy('id_acc', 'ASC')->findAll();

        $data['subview'] = view('erp/passwords/account_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ===========================
    // PAGE 2: SERVICES LIST
    // ===========================
    public function services_index()
    {
        if(!$this->session->has('sup_username')){ return redirect()->to(site_url('erp/login')); }

        // --- ADD SECURITY CHECK ---
        $user_info = $this->UsersModel->where('user_id', $this->usession['sup_user_id'])->first();
        if($user_info['user_type'] != 'company'){
            if(!in_array('pass_services', staff_role_resource())) {
                $this->session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }
        // --------------------------   

        $xin_system = $this->SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'Services List | ' . $xin_system['application_name'];
        $data['breadcrumbs'] = 'Services';
        $data['path_url'] = 'services_list';

        // Fetch Services Data WITH Account Name (JOIN)
        // We join 'account' so we can show the account Name instead of just id_acc
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

        $data['all_services'] = $this->ServicesModel
            ->select('services.*, account.name as account_name')
            ->join('account', 'account.id_acc = services.id_acc', 'left')
            ->where('account.company_id', $company_id)
            ->orderBy('services.id_service', 'ASC')
            ->findAll();

        $data['all_accounts'] = $this->AccountModel->where('company_id', $company_id)->orderBy('name', 'ASC')->findAll();

        $data['subview'] = view('erp/passwords/services_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ===========================
    // FORM PROCESSING
    // ===========================
    public function add_account()
    {
        $name = $this->request->getPost('name');
        $user_info = $this->UsersModel->where('user_id', $this->usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];
        if (!empty($name)) {
            $this->AccountModel->insert(['name' => $name, 'company_id' => $company_id]);
        }
        return redirect()->to(site_url('erp/password-account-list'));
    }

    public function add_service()
    {
        $id_acc = $this->request->getPost('id_acc');
        $names = $this->request->getPost('service_name'); // This captures the array of names
        $types = $this->request->getPost('service_type'); // This captures the array of types

        // Check if data exists and loop through the dynamic fields
        if (!empty($id_acc) && !empty($names) && is_array($names)) {
            foreach ($names as $index => $name) {
                if (!empty($name)) {
                    $this->ServicesModel->insert([
                        'id_acc' => $id_acc,
                        'name'   => $name,
                        'type'   => $types[$index] ?? 'text' // Matches the dropdown type to the correct name
                    ]);
                }
            }
        }
        return redirect()->to(site_url('erp/services-list'));
    }

    // ===========================
    // UPDATE PROCESSING
    // ===========================
    public function update_account()
    {
        $id_acc = $this->request->getPost('id_acc');
        $name = $this->request->getPost('name');

        if (!empty($id_acc) && !empty($name)) {
            $this->AccountModel->update($id_acc, ['name' => $name]);
        }
        return redirect()->to(site_url('erp/password-account-list'));
    }

    public function update_service()
    {
        $id_service = $this->request->getPost('id_service');
        $id_acc = $this->request->getPost('id_acc');
        $name = $this->request->getPost('service_name');
        $type = $this->request->getPost('service_type');

        if (!empty($id_service) && !empty($name)) {
            $this->ServicesModel->update($id_service, [
                'id_acc' => $id_acc,
                'name'   => $name,
                'type'   => $type
            ]);
        }
        return redirect()->to(site_url('erp/services-list'));
    }

    // ===========================
    // DELETE PROCESSING
    // ===========================
    public function delete_account()
    {
        $id_acc = $this->request->getPost('id_acc');
        if (!empty($id_acc)) {
            $this->AccountModel->delete($id_acc);
        }
        return redirect()->to(site_url('erp/password-account-list'));
    }

    public function delete_service()
    {
        $id_service = $this->request->getPost('id_service');
        if (!empty($id_service)) {
            $this->ServicesModel->delete($id_service);
        }
        return redirect()->to(site_url('erp/services-list'));
    }
    

    // ===========================
    // DYNAMIC FORM & SAVING PASSWORDS
    // ===========================

    // This gets called by AJAX when the dropdown changes
    public function get_service_fields($id_acc)
    {
        $services = $this->ServicesModel->where('id_acc', $id_acc)->orderBy('id_service', 'ASC')->findAll();
        return $this->response->setJSON($services);
    }

    // This handles the form submission
    public function save_password_entry()
    {
        $id_acc = $this->request->getPost('id_acc');
        $description = $this->request->getPost('description');
        $fields = $this->request->getPost('field'); // This is an array of the dynamic inputs

        if (!empty($id_acc)) {
            $db = \Config\Database::connect();
            
            // 1. Insert the main record
            $db->table('saved_passwords')->insert([
                'id_acc' => $id_acc,
                'description' => $description
            ]);
            
            // Get the ID of the record we just created
            $id_pass = $db->insertID();

            // 2. Insert the dynamic field values
            if (!empty($fields) && is_array($fields)) {
                $valuesToInsert = [];
                foreach ($fields as $id_service => $field_value) {
                    $valuesToInsert[] = [
                        'id_pass' => $id_pass,
                        'id_service' => $id_service,
                        'field_value' => $field_value
                    ];
                }
                // Insert them all at once
                if (count($valuesToInsert) > 0) {
                    $db->table('saved_password_values')->insertBatch($valuesToInsert);
                }
            }
        }
        
        return redirect()->to(site_url('erp/password-detail/'.$id_acc));
    }


    // ===========================
    // PASSWORD DETAILS PAGE
    // ===========================
    public function password_detail($id_acc)
    {
        if(!$this->session->has('sup_username')){ return redirect()->to(site_url('erp/login')); }

        $xin_system = $this->SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'Password Details | ' . $xin_system['application_name'];
        $data['breadcrumbs'] = 'Password Details';
        $data['path_url'] = 'leads'; // Keeps the left menu highlighted

        // 1. Get the Account Info
        $data['account'] = $this->AccountModel->where('id_acc', $id_acc)->first();
        
        // 2. Get the Columns (Services) for this account
        $data['services'] = $this->ServicesModel->where('id_acc', $id_acc)->orderBy('id_service', 'ASC')->findAll();

        // 3. Get all Password Entries (Rows)
        $db = \Config\Database::connect();
        $entries = $db->table('saved_passwords')->where('id_acc', $id_acc)->get()->getResultArray();
        
        // 4. Attach the dynamic values to each row
        foreach ($entries as &$entry) {
            $values = $db->table('saved_password_values')->where('id_pass', $entry['id_pass'])->get()->getResultArray();
            
            // Map values by id_service so we can easily display them under the right column
            $mapped_values = [];
            foreach ($values as $val) {
                $mapped_values[$val['id_service']] = $val['field_value'];
            }
            $entry['fields'] = $mapped_values;
        }
        $data['entries'] = $entries;

        // Fetch shared staff names
        $shared_users = $this->AccountShareModel->getSharedUsers($id_acc);
        $staff_names = [];
        foreach ($shared_users as $su) {
            $staff_names[] = $su['first_name'] . ' ' . $su['last_name'];
        }
        $data['shared_staff'] = $staff_names;
        $data['shared_users'] = $shared_users;

        $data['subview'] = view('erp/clients/password_detail', $data);
        return view('erp/layout/layout_main', $data);
    }


    // ===========================
    // UPDATE & DELETE PASSWORDS DETAILS
    // ===========================
    public function update_password_entry()
    {
        $id_pass = $this->request->getPost('id_pass');
        $id_acc = $this->request->getPost('id_acc');
        $description = $this->request->getPost('description');
        $fields = $this->request->getPost('field'); // Array of dynamic fields

        if (!empty($id_pass)) {
            $db = \Config\Database::connect();
            
            // 1. Update the main description
            $db->table('saved_passwords')->where('id_pass', $id_pass)->update(['description' => $description]);

            // 2. Update or Insert the dynamic field values
            if (!empty($fields) && is_array($fields)) {
                foreach ($fields as $id_service => $field_value) {
                    // Check if a value already exists for this specific field & password
                    $existing = $db->table('saved_password_values')
                                   ->where('id_pass', $id_pass)
                                   ->where('id_service', $id_service)
                                   ->get()->getRow();
                                   
                    if ($existing) {
                        // Update it
                        $db->table('saved_password_values')
                           ->where('id_val', $existing->id_val)
                           ->update(['field_value' => $field_value]);
                    } else {
                        // Insert it (happens if a new service was added to the account later)
                        $db->table('saved_password_values')->insert([
                            'id_pass' => $id_pass,
                            'id_service' => $id_service,
                            'field_value' => $field_value
                        ]);
                    }
                }
            }
        }
        // Redirect back to the specific account's detail page
        return redirect()->to(site_url('erp/password-detail/'.$id_acc));
    }

    public function delete_password_entry()
    {
        $id_pass = $this->request->getPost('id_pass');
        $id_acc = $this->request->getPost('id_acc');

        if (!empty($id_pass)) {
            $db = \Config\Database::connect();
            // Delete dynamic values first, then the main entry
            $db->table('saved_password_values')->where('id_pass', $id_pass)->delete();
            $db->table('saved_passwords')->where('id_pass', $id_pass)->delete();
        }
        return redirect()->to(site_url('erp/password-detail/'.$id_acc));
    }


    // ===========================
    // SHARE ACCOUNT TO STAFF
    // ===========================

    /**
     * GET AJAX: ambil daftar staff yang sudah di-share untuk akun tertentu
     */
    public function get_share_list($id_acc)
    {
        if (!$this->session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        $user_info = $this->UsersModel->where('user_id', $this->usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company') {
            return $this->response->setJSON(['error' => 'Forbidden']);
        }

        // Shared user IDs for this account
        $shared = $this->AccountShareModel->getSharedUsers($id_acc);
        $shared_ids = array_column($shared, 'user_id');

        // All active staff for this company
        $company_id = $user_info['user_id'];
        $all_staff = $this->UsersModel
            ->where('company_id', $company_id)
            ->where('user_type', 'staff')
            ->where('is_active', 1)
            ->orderBy('first_name', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'all_staff'  => $all_staff,
            'shared_ids' => $shared_ids,
        ]);
    }

    /**
     * POST: simpan share akun ke staff (replace existing)
     */
    public function share_account()
    {
        if (!$this->session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        $user_info = $this->UsersModel->where('user_id', $this->usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company') {
            return $this->response->setJSON(['error' => 'Forbidden']);
        }

        $id_acc    = (int) $this->request->getPost('id_acc');
        $user_ids  = $this->request->getPost('user_ids'); // array or null
        $shared_by = $user_info['user_id'];

        $db = \Config\Database::connect();

        // Hapus semua share lama untuk akun ini
        $db->table('account_shares')->where('id_acc', $id_acc)->delete();

        // Insert share baru
        if (!empty($user_ids) && is_array($user_ids)) {
            $rows = [];
            foreach ($user_ids as $uid) {
                $rows[] = [
                    'id_acc'    => $id_acc,
                    'user_id'   => (int) $uid,
                    'shared_by' => $shared_by,
                    'created_at'=> date('Y-m-d H:i:s'),
                ];
            }
            $db->table('account_shares')->insertBatch($rows);
        }

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * POST/AJAX: Hapus share akun ke staff tertentu
     */
    public function revoke_share($id_acc, $user_id)
    {
        if (!$this->session->has('sup_username')) {
            return $this->response->setJSON(['success' => false, 'error' => 'Unauthorized']);
        }
        $user_info = $this->UsersModel->where('user_id', $this->usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company') {
            return $this->response->setJSON(['success' => false, 'error' => 'Forbidden']);
        }

        $db = \Config\Database::connect();
        $db->table('account_shares')
            ->where('id_acc', (int) $id_acc)
            ->where('user_id', (int) $user_id)
            ->delete();

        return $this->response->setJSON([
            'success'   => true,
            'csrf_hash' => csrf_hash()
        ]);
    }
}