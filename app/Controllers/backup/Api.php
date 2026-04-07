<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;

class Api extends ResourceController
{
    use ResponseTrait;

    public function login()
    {
        $identifier = $this->request->getPost('identifier'); // email or username
        $password = $this->request->getPost('password');

        $db = \Config\Database::connect();

        // Find the user by email OR username
        $user = $db->table('ci_erp_users')
            ->groupStart()
            ->where('email', $identifier)
            ->orWhere('username', $identifier)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if ($user) {
            // Verify the hashed password
            if (password_verify($password, $user['password'])) {

                // Package the user data to send back to your local app
                return $this->respond([
                    'status' => true,
                    'message' => 'Login successful',
                    'data' => [
                        'id' => $user['user_id'],
                        'nama' => $user['first_name'] . ' ' . $user['last_name'],
                        'email' => $user['email'],
                        'username' => $user['username'],
                        'hp' => $user['contact_number'],
                        'level' => $user['user_type'] // e.g., 'super_user', 'staff', 'company'
                    ]
                ], 200);
            } else {
                return $this->respond(['status' => false, 'message' => 'Wrong password'], 401);
            }
        } else {
            return $this->respond(['status' => false, 'message' => 'User not found'], 404);
        }
    }

    // ==========================================
    // API: RECEIVE FINGERPRINT/QR SCAN
    // ==========================================
    public function scan()
    {
        $scanned_id = $this->request->getPost('qrcode');
        $db = \Config\Database::connect();

        $hari_ini = date("Y-m-d");
        $waktu_full = date("Y-m-d H:i:s");

        // 1. Find Employee in Live HRIS
        $user = $db->table('ci_erp_users')->where('user_id', $scanned_id)->orWhere('username', $scanned_id)->get()->getRowArray();

        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'Data Karyawan tidak ditemukan di HRIS!'], 404);
        }

        $employee_id = $user['user_id'];
        $company_id  = $user['company_id'];
        $nama        = $user['first_name'] . ' ' . $user['last_name'];

        // 2. Check if they already scanned today
        $cek_absensi = $db->table('ci_timesheet')->where(['employee_id' => $employee_id, 'attendance_date' => $hari_ini])->get()->getRowArray();

        if (!$cek_absensi) {
            // --- CLOCK IN ---
            $data = [
                'company_id'          => $company_id,
                'employee_id'         => $employee_id,
                'attendance_date'     => $hari_ini,
                'clock_in'            => $waktu_full,
                'clock_out'           => '',
                'total_work'          => '00:00',
                'attendance_status'   => 'Present',
            ];
            $db->table('ci_timesheet')->insert($data);

            return $this->respond(['status' => true, 'message' => 'Berhasil Absen Masuk: ' . $nama], 200);
        } else {
            // --- CLOCK OUT ---
            if (empty($cek_absensi['clock_out']) || $cek_absensi['clock_out'] == '0000-00-00 00:00:00') {

                $cin  = date_create($cek_absensi['clock_in']);
                $cout = date_create($waktu_full);
                $interval = date_diff($cin, $cout);
                $total_work = $interval->format('%h:%i');

                $db->table('ci_timesheet')->where('time_attendance_id', $cek_absensi['time_attendance_id'])->update([
                    'clock_out'  => $waktu_full,
                    'total_work' => $total_work
                ]);

                return $this->respond(['status' => true, 'message' => 'Berhasil Absen Pulang: ' . $nama], 200);
            } else {
                // Already clocked in and out
                return $this->respond(['status' => false, 'message' => $nama . ' sudah absen Masuk & Pulang hari ini.'], 200);
            }
        }
    }

    // ==========================================
    // API: GET DASHBOARD STATS
    // ==========================================
    public function stats()
    {
        $db = \Config\Database::connect();
        $hari_ini = date("Y-m-d");

        $total_staff = $db->table('ci_erp_users')->where('user_type', 'staff')->get()->getNumRows();
        $total_hadir = $db->table('ci_timesheet')->where('attendance_date', $hari_ini)->get()->getNumRows();

        return $this->respond([
            'status' => true,
            'data' => [
                'total_staff' => $total_staff,
                'total_hadir' => $total_hadir
            ]
        ], 200);
    }

    // ==========================================
    // API: GET RECENT SCANS FOR DASHBOARD
    // ==========================================
    // ==========================================
    // API: MOBILE DASHBOARD & BIOMETRICS (FALLBACK)
    // ==========================================
    public function register_biometric()
    {
        $identifier = $this->request->getPost('identifier');
        $password   = $this->request->getPost('password');
        $token      = $this->request->getPost('biometric_token');
        $device     = $this->request->getPost('device_info');

        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->groupStart()->where('email', $identifier)->orWhere('username', $identifier)->groupEnd()->get()->getRowArray();

        if (!$user || !password_verify($password, $user['password'])) {
            return $this->respond(['status' => false, 'message' => 'Credential tidak valid'], 401);
        }

        $user_id = $user['user_id'];
        $exist = $db->table('ci_erp_user_biometrics')->where('user_id', $user_id)->get()->getRowArray();

        if ($exist) {
            $db->table('ci_erp_user_biometrics')->where('user_id', $user_id)->update(['biometric_token' => $token, 'device_info' => $device, 'created_at' => date('Y-m-d H:i:s')]);
        } else {
            $db->table('ci_erp_user_biometrics')->insert(['user_id' => $user_id, 'biometric_token' => $token, 'device_info' => $device]);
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
        return $this->respond(['status' => true, 'message' => 'Login Fingerprint Berhasil', 'data' => ['id' => $user['user_id'], 'nama' => $user['first_name'] . ' ' . $user['last_name'], 'email' => $user['email'], 'username' => $user['username'], 'hp' => $user['contact_number'], 'level' => $user['user_type']]], 200);
    }

    public function get_dashboard_data()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

        $details = $db->table('ci_erp_users_details')->where('user_id', $user_id)->get()->getRowArray();
        $working_duration = '0 Hari';
        if ($details && !empty($details['date_of_joining'])) {
            $join_date = new \DateTime($details['date_of_joining']);
            $diff = $join_date->diff(new \DateTime());
            $parts = [];
            if ($diff->y > 0) $parts[] = $diff->y . ' Thn';
            if ($diff->m > 0) $parts[] = $diff->m . ' Bln';
            if ($diff->d > 0) $parts[] = $diff->d . ' Hari';
            $working_duration = !empty($parts) ? implode(' ', $parts) : '0 Hari';
        }

        $shift_val = 'No Shift';
        if ($details && $details['office_shift_id']) {
            $shift = $db->table('ci_office_shifts')->where('office_shift_id', $details['office_shift_id'])->get()->getRowArray();
            if ($shift) {
                $day = strtolower(date('l'));
                if (!empty($shift[$day . '_in_time'])) {
                    $shift_val = date("h:i a", strtotime($shift[$day . '_in_time'])) . ' - ' . date("h:i a", strtotime($shift[$day . '_out_time']));
                } else {
                    $shift_val = 'Holiday';
                }
            }
        }

        $leave_count = $db->table('ci_leave_applications')->where('employee_id', $user_id)->countAllResults();
        $overtime_count = $db->table('ci_overtime_request')->where('staff_id', $user_id)->countAllResults();
        $travel_count = $db->table('ci_travel_request')->where('employee_id', $user_id)->countAllResults();

        $payroll_total = 0;
        foreach ($db->table('ci_payroll_payslips')->where('staff_id', $user_id)->get()->getResultArray() as $p) $payroll_total += $p['net_salary'];

        $v_payroll_month = $db->table('ci_payroll_payslips')->where(['staff_id' => $user_id, 'salary_month' => date('Y-m')])->get()->getRowArray();
        $payroll_this_month = $v_payroll_month ? $v_payroll_month['net_salary'] : 0;

        return $this->respond(['status' => true, 'data' => ['user' => ['nama' => $user['first_name'] . ' ' . $user['last_name'], 'username' => '@' . $user['username'], 'profile_photo' => $user['profile_photo']], 'stats' => ['working_duration' => $working_duration, 'leave_count' => $leave_count, 'overtime_count' => $overtime_count, 'travel_count' => $travel_count, 'shift' => $shift_val], 'payroll' => ['total' => $payroll_total, 'this_month' => $payroll_this_month]]], 200);
    }
    // ==========================================
    // API: GET RECENT SCANS FOR DASHBOARD
    // ==========================================
    public function dashboard_qrcode()
    {
        $db = \Config\Database::connect();
        $hari_ini = date("Y-m-d");

        // We use AS to translate HRIS columns into the words your local View expects!
        $riwayat = $db->table('ci_timesheet')
            ->select('ci_timesheet.*, 
                      ci_erp_users.first_name AS nama, 
                      ci_timesheet.clock_in AS jam, 
                      ci_timesheet.attendance_status AS status,
                      ci_erp_users.profile_photo AS foto,
                      ci_erp_users.user_id AS nisn,
                      ci_erp_users.user_type AS kelas,
                      ci_timesheet.attendance_date AS tanggal')
            ->where('attendance_date', $hari_ini)
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_timesheet.employee_id')
            ->orderBy('ci_timesheet.time_attendance_id', 'desc')
            ->limit(10)
            ->get()->getResult();

        $total_staff = $db->table('ci_erp_users')->where('user_type', 'staff')->get()->getNumRows();
        $total_hadir = $db->table('ci_timesheet')->where('attendance_date', $hari_ini)->get()->getNumRows();

        return $this->respond([
            'status' => true,
            'data' => [
                'riwayat' => $riwayat,
                'count_siswa' => $total_staff,
                'count_absensi' => $total_hadir
            ]
        ], 200);
    }
}
