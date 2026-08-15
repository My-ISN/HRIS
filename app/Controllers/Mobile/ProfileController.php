<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class ProfileController extends BaseMobileController
{
    public function get_profile_details()
    {
        // Absolute silence for PHP errors
        error_reporting(0);
        ini_set('display_errors', '0');

        // Clear anything in the buffer
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        try {
            $user_id = $this->request->getGet('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $db = \Config\Database::connect();

            // Query exactly as web Staff details + designation & shift & religion & personal
            $sql = "SELECT
                        u.user_id, u.first_name, u.last_name, u.email, u.username, u.gender,
                        u.contact_number, u.profile_photo, u.address_1, u.address_2,
                        u.city, u.state, u.zipcode, u.user_role_id, u.user_type,
                        ud.employee_id, ud.department_id, ud.designation_id, ud.office_shift_id,
                        ud.date_of_joining, ud.date_of_leaving, ud.date_of_birth,
                        ud.marital_status, ud.religion_id, ud.blood_group, ud.basic_salary, ud.hourly_rate,
                        ud.salay_type, ud.role_description,
                        ud.bio, ud.experience, ud.fb_profile, ud.linkedin_profile,
                        ud.account_title, ud.account_number, ud.bank_name, ud.iban, ud.swift_code, ud.bank_branch,
                        d.department_name, d.department_head,
                        dg.designation_name,
                        s.shift_name,
                        rl.category_name as religion_name,
                        m.first_name as manager_first_name,
                        m.last_name as manager_last_name,
                        r.role_name
                    FROM ci_erp_users u
                    LEFT JOIN ci_erp_users_details ud ON u.user_id = ud.user_id
                    LEFT JOIN ci_departments d ON ud.department_id = d.department_id
                    LEFT JOIN ci_designations dg ON ud.designation_id = dg.designation_id
                    LEFT JOIN ci_office_shifts s ON ud.office_shift_id = s.office_shift_id
                    LEFT JOIN ci_erp_constants rl ON ud.religion_id = rl.constants_id AND rl.type = 'religion'
                    LEFT JOIN ci_erp_users m ON d.department_head = m.user_id
                    LEFT JOIN ci_staff_roles r ON u.user_role_id = r.role_id
                    WHERE u.user_id = ?";

            $user = $db->query($sql, [$user_id])->getRowArray();

            if (!$user_id || !$user) {
                return $this->respond([
                    'status' => false,
                    'message' => 'User ID: ' . ($user_id ?? 'Unknown') . ' not found in DB',
                ], 404);
            }

            // Bypassing erp_company_settings for safety
            $currency = 'Rp';

            // Manual Manager Check if JOIN failed but head_id exists
            $mgr_first_name = $user['manager_first_name'];
            $mgr_last_name = $user['manager_last_name'];

            if (empty($mgr_first_name) && !empty($user['department_head'])) {
                $head_id = $user['department_head'];
                $mgr = $db->table('ci_erp_users')->where('user_id', $head_id)->get()->getRowArray();
                if ($mgr) {
                    $mgr_first_name = $mgr['first_name'];
                    $mgr_last_name = $mgr['last_name'];
                }
            }

            $manager_name = trim(($mgr_first_name ?? '') . ' ' . ($mgr_last_name ?? ''));
            if (empty($manager_name) && !empty($user['department_head'])) {
                $manager_name = "ID: " . $user['department_head'];
            }

            $role_name = $user['role_name'];
            if ($user['user_role_id'] == 0) {
                $role_name = 'Administrator';
            } elseif (empty($role_name)) {
                $role_name = 'Staff';
            }

            $response_data = [
                'status' => true,
                'data' => [
                    'basic_info' => [
                        'first_name' => $user['first_name'] ?? '',
                        'last_name' => $user['last_name'] ?? '',
                        'username' => $user['username'] ?? '',
                        'email' => $user['email'] ?? '',
                        'contact_number' => $user['contact_number'] ?? '',
                        'gender' => (string)($user['gender'] ?? '1'),
                        'employee_id' => $user['employee_id'] ?? '-',
                        'date_of_birth' => $user['date_of_birth'] ?? '-',
                        'marital_status' => (string)($user['marital_status'] ?? '0'),
                        'religion_name' => $user['religion_name'] ?? '-',
                        'religion_id' => $user['religion_id'] ?? '',
                        'blood_group' => $user['blood_group'] ?? '-',
                        'state' => $user['state'] ?? '',
                        'city' => $user['city'] ?? '',
                        'zipcode' => $user['zipcode'] ?? '',
                        'address_1' => $user['address_1'] ?? '',
                        'address_2' => $user['address_2'] ?? '',
                        'profile_photo' => $user['profile_photo'] ?? '',
                        'role_name' => $role_name,
                        'user_type' => $user['user_type'],
                    ],
                    'contract' => [
                        'date_of_joining' => $user['date_of_joining'] ?? '-',
                        'department_name' => $user['department_name'] ?? '-',
                        'designation_name' => $user['designation_name'] ?? '-',
                        'shift_name' => $user['shift_name'] ?? '-',
                        'manager_name' => !empty($manager_name) ? $manager_name : '-',
                        'manager_id' => $user['department_head'] ?? '-',
                        'basic_salary' => (string)($user['basic_salary'] ?? '0'),
                        'hourly_rate' => (string)($user['hourly_rate'] ?? '0'),
                        'salary_type' => (string)($user['salay_type'] ?? '1'),
                        'date_of_leaving' => $user['date_of_leaving'] ?? '-',
                        'role_description' => $user['role_description'] ?? '',
                        'currency' => $currency,
                    ],
                    'personal_info' => [
                        'bio' => $user['bio'] ?? '',
                        'experience' => (string)($user['experience'] ?? '0'),
                        'fb_profile' => $user['fb_profile'] ?? '',
                        'linkedin_profile' => $user['linkedin_profile'] ?? '',
                    ],
                    'bank_info' => [
                        'account_title' => $user['account_title'] ?? '',
                        'account_number' => $user['account_number'] ?? '',
                        'bank_name' => $user['bank_name'] ?? '',
                        'iban' => $user['iban'] ?? '',
                        'swift_code' => $user['swift_code'] ?? '',
                        'bank_branch' => $user['bank_branch'] ?? '',
                    ],
                    'debug_raw' => [
                        'user_id' => $user_id,
                        'dept_id' => $user['department_id'] ?? 'NULL',
                        'head_id' => $user['department_head'] ?? 'NULL',
                    ]
                ]
            ];

            return $this->respond($response_data, 200);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => false,
                'message' => 'Global Exception: ' . $e->getMessage(),
                'line' => $e->getLine()
            ], 500);
        }
    }


    public function update_profile()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        $section = $this->request->getPost('section');

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $usersModel = new \App\Models\UsersModel();
        $staffDetailsModel = new \App\Models\StaffdetailsModel();

        $userData = [];
        $staffData = [];

        // Fields for ci_erp_users
        $userFields = ['first_name', 'last_name', 'email', 'contact_number', 'address_1', 'gender', 'city', 'state', 'country', 'zipcode'];
        foreach ($userFields as $field) {
            $val = $this->request->getPost($field);
            if ($val !== null) {
                // Normalize name capitalization
                if ($field == 'first_name' || $field == 'last_name') {
                    $val = strtoupper($val);
                }
                $userData[$field] = $val;
            }
        }

        // Support 'nationality' as alias for 'country' from mobile
        if ($this->request->getPost('nationality') !== null) {
            $userData['country'] = $this->request->getPost('nationality');
        }

        // Handle Profile Photo Upload (if section is header)
        if ($section == 'header') {
            $file = $this->request->getFile('profile_photo');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $photoName = $file->getRandomName();
                $targetPath = FCPATH . 'uploads/users/thumb/';
                if ($file->move($targetPath, $photoName)) {
                    $userData['profile_photo'] = $photoName;
                }
            }
        }

        // Fields for ci_erp_users_details
        $staffFields = [
            'date_of_birth',
            'marital_status',
            'religion_id',
            'blood_group',
            'bio',
            'experience',
            'fb_profile',
            'linkedin_profile',
            'account_title',
            'account_number',
            'bank_name',
            'iban',
            'swift_code',
            'bank_branch'
        ];
        foreach ($staffFields as $field) {
            $val = $this->request->getPost($field);
            if ($val !== null) {
                $staffData[$field] = $val;
            }
        }

        $success = true;
        $message = 'Profile updated successfully';

        if (!empty($userData)) {
            if (!$usersModel->update($user_id, $userData)) {
                $success = false;
                $message = 'Failed to update user basic info';
            }
        }

        if ($success && !empty($staffData)) {
            // Check if details exist
            $details = $staffDetailsModel->where('user_id', $user_id)->first();
            if ($details) {
                if (!$staffDetailsModel->update($details['staff_details_id'], $staffData)) {
                    $success = false;
                    $message = 'Failed to update staff details';
                }
            } else {
                $staffData['user_id'] = $user_id;
                if (!$staffDetailsModel->insert($staffData)) {
                    $success = false;
                    $message = 'Failed to insert staff details';
                }
            }
        }

        return $this->respond(['status' => $success, 'message' => $message], $success ? 200 : 500);
    }


    public function update_employee()
    {
        if (ob_get_length()) {
            ob_end_clean();
        }

        try {
            $user_id = $this->request->getPost('user_id');
            $section = $this->request->getPost('section'); // profil, kontrak, pekerjaan, pribadi

            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $usersModel = new \App\Models\UsersModel();
            $staffDetailsModel = new \App\Models\StaffdetailsModel();

            $userData = [];
            $staffData = [];

            // Fields for ci_erp_users (Profil Section)
            if ($section == 'profil') {
                $userFields = ['first_name', 'last_name', 'email', 'contact_number', 'address_1', 'city', 'state', 'zipcode', 'gender'];
                foreach ($userFields as $field) {
                    $val = $this->request->getPost($field);
                    if ($val !== null) {
                        if ($field == 'first_name' || $field == 'last_name') {
                            $userData[$field] = strtoupper($val);
                        } else {
                            $userData[$field] = $val;
                        }
                    }
                }
                if ($this->request->getPost('nationality') !== null) {
                    $userData['country'] = $this->request->getPost('nationality');
                }
            }

            // Fields for ci_erp_users_details
            if ($section == 'pribadi') {
                $staffFields = [
                    'date_of_birth',
                    'marital_status',
                    'religion_id',
                    'blood_group',
                    'account_title',
                    'account_number',
                    'bank_name',
                    'iban',
                    'swift_code',
                    'bank_branch'
                ];
                foreach ($staffFields as $field) {
                    $val = $this->request->getPost($field);
                    if ($val !== null) $staffData[$field] = $val;
                }
                // Gender is in users table but often edited in personal section
                $gender = $this->request->getPost('gender');
                if ($gender !== null) $userData['gender'] = $gender;
            }

            if ($section == 'kontrak') {
                $staffFields = ['basic_salary', 'hourly_rate', 'salay_type', 'worklog', 'worklog_active', 'date_of_joining', 'date_of_leaving', 'leave_categories'];
                foreach ($staffFields as $field) {
                    $val = $this->request->getPost($field);
                    if ($val !== null) $staffData[$field] = $val;
                }
            }

            if ($section == 'pekerjaan') {
                $staffFields = ['department_id', 'designation_id', 'office_shift_id', 'status_work'];
                foreach ($staffFields as $field) {
                    $val = $this->request->getPost($field);
                    if ($val !== null) $staffData[$field] = $val;
                }
            }

            $success = true;
            $message = 'Employee updated successfully';

            $db = \Config\Database::connect();
            $db->transStart();

            if (!empty($userData)) {
                if (!$usersModel->update($user_id, $userData)) {
                    $success = false;
                    $message = 'Failed to update user basic info';
                }
            }

            if ($success && !empty($staffData)) {
                $details = $staffDetailsModel->where('user_id', $user_id)->first();
                if ($details) {
                    if (!$staffDetailsModel->update($details['staff_details_id'], $staffData)) {
                        $success = false;
                        $message = 'Failed to update staff details';
                    }
                } else {
                    $staffData['user_id'] = $user_id;
                    if (!$staffDetailsModel->insert($staffData)) {
                        $success = false;
                        $message = 'Failed to insert staff details';
                    }
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Transaction failed'], 500);
            }

            return $this->respond(['status' => $success, 'message' => $message], 200);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => 'Server Error: ' . $e->getMessage()], 500);
        }
    }


    public function get_departments()
    {
        $model = new \App\Models\DepartmentModel();
        return $this->respond(['status' => true, 'data' => $model->findAll()], 200);
    }


    public function get_clients()
    {
        $db = \Config\Database::connect();
        $clients = $db->table('ci_erp_users')->where('user_type', 'customer')->get()->getResultArray();
        foreach ($clients as &$c) {
            $c['name'] = $c['first_name'] . ' ' . $c['last_name'];
        }
        return $this->respond(['status' => true, 'data' => $clients]);
    }


    public function get_designations()
    {
        $model = new \App\Models\DesignationModel();
        return $this->respond(['status' => true, 'data' => $model->findAll()], 200);
    }


    public function get_shifts()
    {
        $model = new \App\Models\ShiftModel();
        return $this->respond(['status' => true, 'data' => $model->findAll()], 200);
    }


    public function get_religions()
    {
        $model = new \App\Models\ConstantsModel();
        $data = $model->where('type', 'religion')->findAll();
        return $this->respond(['status' => true, 'data' => $data], 200);
    }


    public function get_provinces()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $client = \Config\Services::curlrequest();
        $url = "https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json";

        try {
            /** @var \CodeIgniter\HTTP\Response $response */
            $response = $client->get($url, [
                'verify' => false,
                'timeout' => 5,
                'connect_timeout' => 3
            ]);
            $data = json_decode($response->getBody(), true);
            return $this->respond(['status' => true, 'data' => $data], 200);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}