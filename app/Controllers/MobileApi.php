<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;

class MobileApi extends ResourceController
{
    use ResponseTrait;

    public function ping()
    {
        return $this->respond(['status' => true, 'message' => 'pong'], 200);
    }

    public function login()
    {
        $identifier = $this->request->getPost('identifier'); // email or username
        $password = $this->request->getPost('password');

        $db = \Config\Database::connect();

        $user = $db->table('ci_erp_users')
            ->groupStart()
            ->where('email', $identifier)
            ->orWhere('username', $identifier)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if ($user) {
            if (password_verify($password, $user['password'])) {
                return $this->respond([
                    'status' => true,
                    'message' => 'Login successful',
                    'data' => [
                        'id' => $user['user_id'],
                        'nama' => $user['first_name'] . ' ' . $user['last_name'],
                        'email' => $user['email'],
                        'username' => $user['username'],
                        'hp' => $user['contact_number'],
                        'level' => $user['user_type'],
                        'profile_photo' => $user['profile_photo']
                    ]
                ], 200);
            } else {
                return $this->respond(['status' => false, 'message' => 'Wrong password'], 401);
            }
        } else {
            return $this->respond(['status' => false, 'message' => 'User not found'], 404);
        }
    }

    public function register()
    {
        // Prevent PHP errors from polluting the JSON output
        error_reporting(0);
        ini_set('display_errors', '0');

        try {
            $validation = \Config\Services::validation();
            $db = \Config\Database::connect();

            $rules = [
                'first_name' => 'required',
                'last_name'  => 'required',
                'username'   => 'required|is_unique[ci_erp_users.username]',
                'email'      => 'required|valid_email|is_unique[ci_erp_users.email]',
                'password'   => 'required|min_length[6]',
                'contact_number' => 'required',
                'gender'     => 'required'
            ];

            if (!$this->validate($rules)) {
                return $this->respond([
                    'status' => false,
                    'message' => strip_tags($validation->listErrors())
                ], 400);
            }

            $firstName = strtoupper($this->request->getPost('first_name'));
            $lastName  = strtoupper($this->request->getPost('last_name'));
            $username  = $this->request->getPost('username');
            $password  = password_hash($this->request->getPost('password'), PASSWORD_BCRYPT);
            $contact   = $this->request->getPost('contact_number');
            $gender    = $this->request->getPost('gender');
            $email     = $this->request->getPost('email');

            // Handle Profile Photo Upload
            $photoName = 'default/perbaiki_profilmu2.jpg';
            $file = $this->request->getFile('profile_photo');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $photoName = $file->getRandomName();
                $file->move(FCPATH . 'public/uploads/users/thumb/', $photoName);
            }

            $data = [
                'first_name'     => $firstName,
                'last_name'      => $lastName,
                'username'       => $username,
                'password'       => $password,
                'email'          => $email,
                'contact_number' => $contact,
                'gender'         => $gender,
                'user_type'      => 'customer',
                'company_id'     => 2,
                'profile_photo'   => $photoName,
                'is_active'      => 1,
                'created_at'     => date('Y-m-d H:i:s')
            ];

            if ($db->table('ci_erp_users')->insert($data)) {
                return $this->respond([
                    'status' => true,
                    'message' => 'Registrasi berhasil! Silakan login.',
                    'user_id' => $db->insertID()
                ], 200);
            } else {
                $error = $db->error();
                return $this->respond([
                    'status' => false,
                    'message' => 'Gagal simpan ke database: ' . $error['message']
                ], 500);
            }
        } catch (\Exception $e) {
            return $this->respond([
                'status' => false,
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function register_biometric()
    {
        $identifier = $this->request->getPost('identifier');
        $password   = $this->request->getPost('password');
        $token      = $this->request->getPost('biometric_token');
        $device     = $this->request->getPost('device_info');

        $db = \Config\Database::connect();

        $user = $db->table('ci_erp_users')
            ->groupStart()
            ->where('email', $identifier)
            ->orWhere('username', $identifier)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if (!$user || !password_verify($password, $user['password'])) {
            return $this->respond(['status' => false, 'message' => 'Credential tidak valid'], 401);
        }

        $user_id = $user['user_id'];
        $exist = $db->table('ci_erp_user_biometrics')->where('user_id', $user_id)->get()->getRowArray();

        if ($exist) {
            $db->table('ci_erp_user_biometrics')->where('user_id', $user_id)->update([
                'biometric_token' => $token,
                'device_info'     => $device,
                'created_at'      => date('Y-m-d H:i:s')
            ]);
        } else {
            $db->table('ci_erp_user_biometrics')->insert([
                'user_id'         => $user_id,
                'biometric_token' => $token,
                'device_info'     => $device
            ]);
        }

        return $this->respond(['status' => true, 'message' => 'Fingerprint berhasil didaftarkan'], 200);
    }

    public function login_biometric()
    {
        $token = $this->request->getPost('biometric_token');
        $db = \Config\Database::connect();

        $biometric = $db->table('ci_erp_user_biometrics')->where('biometric_token', $token)->get()->getRowArray();

        if (!$biometric) {
            return $this->respond(['status' => false, 'message' => 'Fingerprint belum terdaftar atau tidak valid'], 401);
        }

        $user = $db->table('ci_erp_users')->where('user_id', $biometric['user_id'])->get()->getRowArray();

        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);
        }

        return $this->respond([
            'status' => true,
            'message' => 'Login Fingerprint Berhasil',
            'data' => [
                'id'       => $user['user_id'],
                'nama'     => $user['first_name'] . ' ' . $user['last_name'],
                'email'    => $user['email'],
                'username' => $user['username'],
                'hp'       => $user['contact_number'],
                'level'    => $user['user_type']
            ]
        ], 200);
    }

    public function get_dashboard_data()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        // 1. Get User Basic Info
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'User not found'], 404);
        }

        $company_id = $user['company_id'];

        // 2. Get Employee Details (Shift, Join Date)
        $details = $db->table('ci_erp_users_details')->where('user_id', $user_id)->get()->getRowArray();

        // 3. Calculate Working Duration
        $working_duration = '0 Hari';
        if ($details && !empty($details['date_of_joining'])) {
            $join_date = new \DateTime($details['date_of_joining']);
            $today = new \DateTime();
            $diff = $join_date->diff($today);
            $parts = [];
            if ($diff->y > 0) $parts[] = $diff->y . ' Thn';
            if ($diff->m > 0) $parts[] = $diff->m . ' Bln';
            if ($diff->d > 0) $parts[] = $diff->d . ' Hari';
            $working_duration = !empty($parts) ? implode(' ', $parts) : '0 Hari';
        }

        // 4. Get Shift Info
        $shift_val = 'No Shift';
        if ($details && $details['office_shift_id']) {
            $shift = $db->table('ci_office_shifts')->where('office_shift_id', $details['office_shift_id'])->get()->getRowArray();
            if ($shift) {
                $day = date('l');
                $in_key = strtolower($day) . '_in_time';
                $out_key = strtolower($day) . '_out_time';
                if (!empty($shift[$in_key])) {
                    $in = date("h:i a", strtotime($shift[$in_key]));
                    $out = date("h:i a", strtotime($shift[$out_key]));
                    $shift_val = "$in - $out";
                } else {
                    $shift_val = 'Holiday';
                }
            }
        }

        // 5. Counts (Leave, Overtime, Travel)
        $leave_count = $db->table('ci_leave_applications')->where('employee_id', $user_id)->countAllResults();
        $overtime_count = $db->table('ci_overtime_request')->where('staff_id', $user_id)->countAllResults();
        $travel_count = $db->table('ci_travel_request')->where('employee_id', $user_id)->countAllResults();

        // 6. Payroll (Mocking logic for now based on helper)
        $payroll_total = 0;
        $v_payroll = $db->table('ci_payroll_payslips')->where('staff_id', $user_id)->get()->getResultArray();
        foreach ($v_payroll as $p) {
            $payroll_total += $p['net_salary'];
        }

        $payroll_this_month = 0;
        $v_payroll_month = $db->table('ci_payroll_payslips')
            ->where('staff_id', $user_id)
            ->where('salary_month', date('Y-m'))
            ->get()->getRowArray();
        if ($v_payroll_month) {
            $payroll_this_month = $v_payroll_month['net_salary'];
        }

        return $this->respond([
            'status' => true,
            'data' => [
                'user' => [
                    'nama' => $user['first_name'] . ' ' . $user['last_name'],
                    'username' => '@' . $user['username'],
                    'profile_photo' => $user['profile_photo'],
                ],
                'stats' => [
                    'working_duration' => $working_duration,
                    'leave_count' => $leave_count,
                    'overtime_count' => $overtime_count,
                    'travel_count' => $travel_count,
                    'shift' => $shift_val,
                ],
                'payroll' => [
                    'total' => $payroll_total,
                    'this_month' => $payroll_this_month
                ]
            ]
        ], 200);
    }
}
