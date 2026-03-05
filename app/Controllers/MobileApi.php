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
        error_reporting(0);
        ini_set('display_errors', '0');

        try {
            $identifier = trim($this->request->getPost('identifier')); // email or username
            $password = trim($this->request->getPost('password'));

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
                            'biometric_enabled' => (int)($user['biometric_enabled'] ?? 0),
                            'profile_photo' => $user['profile_photo']
                        ]
                    ], 200);
                } else {
                    return $this->respond(['status' => false, 'message' => 'Password salah'], 401);
                }
            } else {
                return $this->respond(['status' => false, 'message' => 'Pengguna tidak ditemukan'], 404);
            }
        } catch (\Exception $e) {
            return $this->respond([
                'status' => false,
                'message' => 'Server Error: ' . $e->getMessage()
            ], 500);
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
                'user_role_id'   => 21,
                'company_id'     => 2,
                'company_name'   => 'Default Company 2',
                'profile_photo'   => $photoName,
                'is_active'      => 1,
                'created_at'     => date('Y-m-d H:i:s')
            ];

            if ($db->table('ci_erp_users')->insert($data)) {
                $insertID = $db->insertID();
                return $this->respond([
                    'status' => true,
                    'message' => 'Registrasi berhasil!',
                    'data' => [
                        'id' => $insertID,
                        'nama' => $firstName . ' ' . $lastName,
                        'email' => $email,
                        'username' => $username,
                        'hp' => $contact,
                        'level' => 'customer',
                        'profile_photo' => $photoName
                    ]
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
        $identifier = trim($this->request->getPost('identifier'));
        if (str_starts_with($identifier, '@')) {
            $identifier = substr($identifier, 1);
        }
        $password   = trim($this->request->getPost('password'));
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

        $db->table('ci_erp_users')->where('user_id', $user['user_id'])->update([
            'biometric_token'   => $token,
            'device_info'       => $device,
            'biometric_enabled' => 1
        ]);

        return $this->respond(['status' => true, 'message' => 'Fingerprint berhasil didaftarkan'], 200);
    }

    public function login_biometric()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        try {
            $token = $this->request->getPost('biometric_token');

            if (!$token) {
                return $this->respond(['status' => false, 'message' => 'Token tidak ditemukan'], 400);
            }

            $db = \Config\Database::connect();

            $user = $db->table('ci_erp_users')
                ->where('biometric_token', $token)
                ->where('biometric_enabled', 1)
                ->get()
                ->getRowArray();

            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'Fingerprint tidak aktif atau token tidak valid. Silakan daftarkan ulang sidik jari Anda.'], 401);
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
                    'level'    => $user['user_type'],
                    'biometric_enabled' => (int)($user['biometric_enabled'] ?? 0)
                ]
            ], 200);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => false,
                'message' => 'Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function delete_biometric()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();
        $updated = $db->table('ci_erp_users')->where('user_id', $user_id)->update([
            'biometric_token'   => null,
            'biometric_enabled' => 0
        ]);

        if (!$updated) {
            return $this->respond(['status' => false, 'message' => 'Gagal menghapus data dari database'], 500);
        }

        return $this->respond(['status' => true, 'message' => 'Data fingerprint berhasil dihapus'], 200);
    }

    public function update_biometric_status()
    {
        $user_id = $this->request->getPost('user_id');
        $status  = $this->request->getPost('status'); // 1 or 0

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();
        $updated = $db->table('ci_erp_users')->where('user_id', $user_id)->update([
            'biometric_enabled' => $status
        ]);

        if (!$updated) {
            return $this->respond(['status' => false, 'message' => 'Gagal memperbarui status di database'], 500);
        }

        return $this->respond(['status' => true, 'message' => 'Status fingerprint diperbarui'], 200);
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
        $overtime_count = $db->table('ci_timesheet_request')->where('staff_id', $user_id)->countAllResults();
        $travel_count = $db->table('ci_travels')->where('employee_id', $user_id)->countAllResults();

        // 6. Payroll
        $payroll_total = 0;
        $v_payroll = $db->table('ci_payslips')->where('staff_id', $user_id)->get()->getResultArray();
        foreach ($v_payroll as $p) {
            $payroll_total += $p['net_salary'];
        }

        $payroll_this_month = 0;
        $v_payroll_month = $db->table('ci_payslips')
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
                    'id'   => $user['user_id'],
                    'nama' => $user['first_name'] . ' ' . $user['last_name'],
                    'username' => $user['username'],
                    'email'    => $user['email'],
                    'biometric_enabled' => (int)$user['biometric_enabled'],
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
