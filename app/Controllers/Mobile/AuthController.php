<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class AuthController extends BaseMobileController
{
    /**
     * Daftar izin lengkap untuk Administrator (user_role_id = 0).
     *
     * Dulu dikirim string 'all'. Aplikasi Android memeriksa izin dengan cara
     * `role_resources.split(',').contains('<nama izin>')`, sehingga nilai 'all' TIDAK
     * PERNAH cocok dan seluruh menu ber-izin (mis. Unit Laptop + Scan Barcode) hilang
     * untuk Administrator — padahal Administrator harus bisa membuka semua menu
     * (arahan Owner 15 Okt 2026: "super admin bisa akses semua menu").
     *
     * Karena itu sekarang dikirim daftar nama izin yang NYATA: gabungan seluruh
     * role_resources dari semua jabatan di halaman Set Roles.
     */
    private function _semuaResource($db): string
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $kumpulan = [];
        try {
            foreach ($db->table('ci_staff_roles')->select('role_resources')->get()->getResultArray() as $r) {
                foreach (explode(',', (string) ($r['role_resources'] ?? '')) as $izin) {
                    $izin = trim($izin);
                    if ($izin !== '') {
                        $kumpulan[$izin] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', '[mobile-auth] gagal menyusun daftar izin Administrator: ' . $e->getMessage());
        }
        // Izin inti aplikasi selalu disertakan supaya Administrator tidak kehilangan
        // menu saat belum ada jabatan yang mencentangnya di halaman Set Roles.
        foreach (['mobile_laptop_unit_enable', 'mobile_laptop_unit_view', 'mobile_laptop_unit_add'] as $inti) {
            $kumpulan[$inti] = true;
        }
        $cache = implode(',', array_keys($kumpulan));
        return $cache;
    }

    public function login()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        try {
            $identifier = trim($this->request->getPost('identifier')); // email, username, or phone
            $password = trim($this->request->getPost('password'));

            // Phone normalization for login
            $normalized_phone = preg_replace('/\D/', '', $identifier);
            if (!empty($normalized_phone)) {
                if (substr($normalized_phone, 0, 1) === '0') {
                    $normalized_phone = '62' . substr($normalized_phone, 1);
                } elseif (substr($normalized_phone, 0, 2) !== '62' && strlen($normalized_phone) >= 9) {
                    $normalized_phone = '62' . $normalized_phone;
                }
            }

            $db = \Config\Database::connect();

            $builder = $db->table('ci_erp_users u')
                ->select('u.*, r.role_name, ud.department_id, ud.designation_id')
                ->join('ci_staff_roles r', 'u.user_role_id = r.role_id', 'left')
                ->join('ci_erp_users_details ud', 'u.user_id = ud.user_id', 'left')
                ->groupStart()
                ->where('u.email', $identifier)
                ->orWhere('u.username', $identifier)
                ->orWhere('u.contact_number', $identifier);

            if (!empty($normalized_phone)) {
                $builder->orWhere('u.contact_number', $normalized_phone);
            }

            $user = $builder->groupEnd()
                ->get()
                ->getRowArray();

            if ($user) {
                if (password_verify($password, $user['password'])) {
                    $role_resources = '';
                    if ($user['user_role_id'] == 0) {
                        // Admin has all permissions. 
                        // You might want to define a special string or a full list of known resources.
                        // For now, let's just use 'all' or let the app handle it.
                        $role_resources = $this->_semuaResource($db); // Administrator: daftar izin nyata, bukan 'all' (lihat _semuaResource)
                    } else {
                        $role = $db->table('ci_staff_roles')
                            ->where('role_id', $user['user_role_id'])
                            ->get()
                            ->getRowArray();
                        $role_resources = ($role) ? ($role['role_resources'] ?? '') : '';
                    }

                    $now = time();
                    $db->table('ci_erp_users')->where('user_id', $user['user_id'])->update([
                        'last_mobile_activity_timestamp' => $now,
                        'last_login_date' => date('d-m-Y H:i:s'),
                        'is_logged_in' => 1,
                    ]);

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
                            'user_type' => $user['user_type'],
                            'user_role_id' => (int)$user['user_role_id'],
                            'role_name' => ($user['user_role_id'] == 0) ? 'Administrator' : ($user['role_name'] ?? 'Staff'),
                            'role_resources' => $role_resources,
                            'biometric_enabled' => (int)($user['biometric_enabled'] ?? 0),
                            'profile_photo' => $user['profile_photo'],
                            'department_id' => $user['department_id'] ?? 0,
                            'designation_id' => $user['designation_id'] ?? 0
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
        error_reporting(0);
        ini_set('display_errors', '0');

        try {
            $validation = \Config\Services::validation();
            $db = \Config\Database::connect();

            $regMethod = $this->request->getPost('registration_method') ?? 'phone';

            $rules = [
                'full_name'  => 'required',
                'username'   => 'required|is_unique[ci_erp_users.username]',
                'email'      => 'required|valid_email|is_unique[ci_erp_users.email]',
                'password'   => 'required|min_length[6]',
                'gender'     => 'required'
            ];

            // Contact number is required only for phone registration
            if ($regMethod === 'phone') {
                $rules['contact_number'] = 'required';
            }

            if (!$this->validate($rules)) {
                return $this->respond([
                    'status' => false,
                    'message' => strip_tags($validation->listErrors())
                ], 400);
            }

            $contact = trim($this->request->getPost('contact_number') ?? '');
            if (!empty($contact)) {
                $contact = preg_replace('/\D/', '', $contact);
                if (substr($contact, 0, 1) === '0') {
                    $contact = '62' . substr($contact, 1);
                } elseif (substr($contact, 0, 2) !== '62' && strlen($contact) >= 9) {
                    $contact = '62' . $contact;
                }
            }

            // Check OTP only if registration method is 'phone'
            if ($regMethod === 'phone') {
                $otpCheck = $db->table('ci_mobile_otp')
                    ->where('phone_number', $contact)
                    ->where('is_verified', 1)
                    ->get()->getRowArray();

                if (!$otpCheck) {
                    return $this->respond([
                        'status' => false,
                        'message' => 'Nomor telepon belum diverifikasi.'
                    ], 403);
                }
            }

            $fullName = trim($this->request->getPost('full_name'));
            $nameParts = explode(' ', $fullName, 2);
            $firstName = strtoupper($nameParts[0]);
            $lastName = strtoupper($nameParts[1] ?? $nameParts[0]);

            $username  = $this->request->getPost('username');
            $password  = password_hash($this->request->getPost('password'), PASSWORD_BCRYPT);
            $gender    = $this->request->getPost('gender');
            $email     = $this->request->getPost('email');

            $photoName = 'default/default_formal.webp';
            $file = $this->request->getFile('profile_photo');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $photoName = $file->getRandomName();
                $file->move(FCPATH . 'uploads/users/thumb/', $photoName);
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
                'profile_photo'  => $photoName,
                'is_active'      => 1,
                'created_at'     => date('Y-m-d H:i:s')
            ];

            if ($db->table('ci_erp_users')->insert($data)) {
                $insertID = $db->insertID();
                
                // Clean up OTP if used
                if ($regMethod === 'phone' && !empty($contact)) {
                    $db->table('ci_mobile_otp')->where('phone_number', $contact)->delete();
                }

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
                        'role_name' => 'Customer',
                        'profile_photo' => $photoName
                    ]
                ], 200);
            } else {
                return $this->respond(['status' => false, 'message' => 'Gagal simpan ke database'], 500);
            }
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }


    public function send_otp()
    {
        try {
            $phone = trim($this->request->getPost('phone') ?? '');
            if (empty($phone)) {
                return $this->respond(['status' => false, 'message' => 'Nomor HP wajib diisi'], 400);
            }

            // Normalize phone to format 628...
            $phone = preg_replace('/\D/', '', $phone);
            if (substr($phone, 0, 1) === '0') {
                $phone = '62' . substr($phone, 1);
            } elseif (substr($phone, 0, 2) !== '62') {
                $phone = '62' . $phone;
            }

            $db = \Config\Database::connect();

            // Auto-migrate: ensure table exists
            try {
                $db->query("CREATE TABLE IF NOT EXISTS ci_mobile_otp (
                    otp_id INT(11) NOT NULL AUTO_INCREMENT,
                    phone_number VARCHAR(20) NOT NULL,
                    otp_code VARCHAR(6) NOT NULL,
                    is_verified TINYINT(1) DEFAULT 0,
                    expires_at DATETIME NOT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (otp_id),
                    INDEX (phone_number),
                    INDEX (otp_code)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8;");
            } catch (\Throwable $e) {
                // Ignore table creation errors if it already exists or other issues
            }

            // Check if phone already registered
            $existing = $db->table('ci_erp_users')->where('contact_number', $phone)->get()->getRow();
            if ($existing) {
                return $this->respond(['status' => false, 'message' => 'Nomor ini sudah terdaftar. Silakan login.'], 400);
            }

            // Generate 6 digit OTP
            $otp = (string)rand(100000, 999999);
            $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));

            // Save OTP
            $db->table('ci_mobile_otp')->where('phone_number', $phone)->delete(); // Clear old ones
            $db->table('ci_mobile_otp')->insert([
                'phone_number' => $phone,
                'otp_code' => $otp,
                'expires_at' => $expires,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            $message = "*$otp* adalah kode OTP pendaftaran My ISN Anda. Jangan berikan kode ini kepada siapapun.";
            $result = $this->_send_otp_wa($phone, $message);

            if ($result === true) {
                return $this->respond(['status' => true, 'message' => 'OTP berhasil dikirim via WhatsApp'], 200);
            } else {
                return $this->respond(['status' => false, 'message' => 'Gagal kirim OTP: ' . $result], 500);
            }
        } catch (\Throwable $e) {
            return $this->respond([
                'status' => false, 
                'message' => 'Error: ' . $e->getMessage(),
                'file' => basename($e->getFile()),
                'line' => $e->getLine()
            ], 500);
        }
    }


    public function verify_otp()
    {
        try {
            $phone = trim($this->request->getPost('phone') ?? '');
            $code  = trim($this->request->getPost('otp')   ?? '');

            if (empty($phone) || empty($code)) {
                return $this->respond(['status' => false, 'message' => 'Data tidak lengkap'], 400);
            }

            // Normalize phone
            $phone = preg_replace('/\D/', '', $phone);
            if (substr($phone, 0, 1) === '0') {
                $phone = '62' . substr($phone, 1);
            } elseif (substr($phone, 0, 2) !== '62') {
                $phone = '62' . $phone;
            }

            $db = \Config\Database::connect();
            $record = $db->table('ci_mobile_otp')
                ->where('phone_number', $phone)
                ->where('otp_code', $code)
                ->where('expires_at >=', date('Y-m-d H:i:s'))
                ->get()->getRowArray();

            if ($record) {
                $db->table('ci_mobile_otp')
                    ->where('otp_id', $record['otp_id'])
                    ->update(['is_verified' => 1]);

                return $this->respond(['status' => true, 'message' => 'Verifikasi berhasil'], 200);
            } else {
                return $this->respond(['status' => false, 'message' => 'Kode OTP salah atau sudah kedaluwarsa'], 400);
            }
        } catch (\Throwable $e) {
            return $this->respond([
                'status' => false, 
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }


    private function _send_otp_wa($phone, $message)
    {
        try {
            $configPath = FCPATH . '../../bot/bot_config.json';
            $cfg = [];
            if (file_exists($configPath)) {
                $content = file_get_contents($configPath);
                $cfg = json_decode($content, true) ?: [];
            }

            $token = trim($cfg['wablas_token'] ?? '');
            $baseUrl = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
            $url = $baseUrl . '/api/send-message';

            if (empty($token)) {
                return 'Konfigurasi WhatsApp Gateway belum tersedia.';
            }

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL            => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query(['phone' => $phone, 'message' => $message]),
                CURLOPT_HTTPHEADER     => ["Authorization: $token"],
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_SSL_VERIFYPEER => 0,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT        => 15,
            ]);

            $result    = curl_exec($curl);
            $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curl_err  = curl_error($curl);
            curl_close($curl);

            if ($curl_err) return 'CURL Error: ' . $curl_err;
            if ($http_code != 200) return 'Error Gateway (' . $http_code . ')';

            $json = json_decode($result, true);
            if (isset($json['status']) && $json['status'] === false) {
                return $json['message'] ?? 'Gagal kirim';
            }

            return true;
        } catch (\Throwable $e) {
            return 'Helper Error: ' . $e->getMessage();
        }
    }


    public function register_biometric()
    {
        $identifier = trim($this->request->getPost('identifier'));
        $password   = trim($this->request->getPost('password'));
        $user_id    = $this->request->getPost('user_id');
        $token      = $this->request->getPost('biometric_token');
        $device     = $this->request->getPost('device_info');

        $db = \Config\Database::connect();

        if ($user_id) {
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
        } else {
            $user = $db->table('ci_erp_users')
                ->groupStart()
                ->where('email', $identifier)
                ->orWhere('username', $identifier)
                ->groupEnd()
                ->get()
                ->getRowArray();

            if (!$user || !password_verify($password, $user['password'])) {
                $reason = !$user ? 'User not found' : 'Password mismatch';
                log_message('error', "Biometric registration failed for identifier: $identifier ($reason)");
                return $this->respond(['status' => false, 'message' => 'Credential tidak valid'], 401);
            }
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
        try {
            $token = $this->request->getPost('biometric_token');

            if (!$token) {
                return $this->respond(['status' => false, 'message' => 'Token tidak ditemukan'], 400);
            }

            $db = \Config\Database::connect();

            $user = $db->table('ci_erp_users u')
                ->select('u.*, r.role_name, ud.department_id, ud.designation_id')
                ->join('ci_staff_roles r', 'u.user_role_id = r.role_id', 'left')
                ->join('ci_erp_users_details ud', 'u.user_id = ud.user_id', 'left')
                ->where('u.biometric_token', $token)
                ->where('u.biometric_enabled', 1)
                ->get()
                ->getRowArray();

            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'Fingerprint tidak aktif atau token tidak valid. Silakan daftarkan ulang sidik jari Anda.'], 401);
            }

            $role_resources = '';
            if ($user['user_role_id'] == 0) {
                $role_resources = $this->_semuaResource($db); // Administrator: daftar izin nyata, bukan 'all' (lihat _semuaResource)
            } else {
                $role = $db->table('ci_staff_roles')
                    ->where('role_id', $user['user_role_id'])
                    ->get()
                    ->getRowArray();
                $role_resources = ($role) ? ($role['role_resources'] ?? '') : '';
            }

            $now = time();
            $db->table('ci_erp_users')->where('user_id', $user['user_id'])->update([
                'last_mobile_activity_timestamp' => $now,
                'last_login_date' => date('d-m-Y H:i:s'),
                'is_logged_in' => 1,
            ]);

            return $this->respond([
                'status' => true,
                'message' => 'Login Fingerprint Berhasil',
                'data' => [
                    'id'             => $user['user_id'],
                    'nama'           => $user['first_name'] . ' ' . $user['last_name'],
                    'email'          => $user['email'],
                    'username'       => $user['username'],
                    'hp'             => $user['contact_number'],
                    'level'          => $user['user_type'],
                    'user_type'      => $user['user_type'],
                    'user_role_id'   => (int)$user['user_role_id'],
                    'role_name'      => ($user['user_role_id'] == 0) ? 'Administrator' : ($user['role_name'] ?? 'Staff'),
                    'role_resources' => $role_resources,
                    'biometric_enabled' => (int)($user['biometric_enabled'] ?? 0),
                    'profile_photo'  => $user['profile_photo'] ?? null,
                    'department_id'  => $user['department_id'] ?? 0,
                    'designation_id' => $user['designation_id'] ?? 0,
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


    public function google_login()
    {

        try {
            $email = strtolower(trim($this->request->getPost('email')));
            $firstName = $this->request->getPost('first_name');
            $lastName = $this->request->getPost('last_name');
            $picture = $this->request->getPost('profile_photo');

            if (empty($email)) {
                return $this->respond(['status' => false, 'message' => 'Email tidak ditemukan'], 400);
            }

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users u')
                ->select('u.*, r.role_name, ud.department_id, ud.designation_id')
                ->join('ci_staff_roles r', 'u.user_role_id = r.role_id', 'left')
                ->join('ci_erp_users_details ud', 'u.user_id = ud.user_id', 'left')
                ->where('u.email', $email)
                ->where('u.is_active', 1)
                ->get()->getRowArray();

            if (!$user) {
                // Auto-register (Copy logic from Auth.php)
                $username = 'g_' . preg_replace('/[^a-z0-9]/', '', strtolower($firstName)) . rand(100, 999);
                $data = [
                    'first_name'      => $firstName,
                    'last_name'       => $lastName,
                    'email'           => $email,
                    'username'        => $username,
                    'password'        => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
                    'user_type'       => 'customer',
                    'profile_photo'   => $picture ?? 'default/perbaiki_profilmu2.jpg',
                    'company_id'      => 2,
                    'company_name'    => 'Default Company 2',
                    'user_role_id'    => 21,
                    'is_active'       => 1,
                    'created_at'      => date('Y-m-d H:i:s'),
                    'last_login_date' => date('d-m-Y H:i:s'),
                    'last_mobile_activity_timestamp' => time(),
                    'is_logged_in'    => 1,
                ];

                $db->table('ci_erp_users')->insert($data);
                $user_id = $db->insertID();
                $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            } else {
                // Update last login
                $db->table('ci_erp_users')->where('user_id', $user['user_id'])->update([
                    'last_mobile_activity_timestamp' => time(),
                    'last_login_date' => date('d-m-Y H:i:s'),
                    'is_logged_in'    => 1,
                ]);
            }

            $role_resources = '';
            if ($user['user_role_id'] == 0) {
                $role_resources = $this->_semuaResource($db); // Administrator: daftar izin nyata, bukan 'all' (lihat _semuaResource)
            } else {
                $role = $db->table('ci_staff_roles')
                    ->where('role_id', $user['user_role_id'])
                    ->get()
                    ->getRowArray();
                $role_resources = $role['role_resources'] ?? '';
            }

            return $this->respond([
                'status' => true,
                'message' => 'Login Google Berhasil',
                'data' => [
                    'id'                => $user['user_id'],
                    'nama'              => $user['first_name'] . ' ' . $user['last_name'],
                    'email'             => $user['email'],
                    'username'          => $user['username'],
                    'hp'                => $user['contact_number'],
                    'level'             => $user['user_type'],
                    'role_resources'    => $role_resources,
                    'biometric_enabled' => (int)($user['biometric_enabled'] ?? 0),
                    'profile_photo'     => $user['profile_photo'],
                    'department_id'     => $user['department_id'] ?? 0,
                    'designation_id'    => $user['designation_id'] ?? 0
                ]
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Server Error: ' . $e->getMessage()], 500);
        }
    }

    public function delete_account()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');

            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found.'], 404);
            }

            // Only allow customers (user_role_id = 21) to delete their account
            if ((int)$user['user_role_id'] !== 21) {
                return $this->respond(['status' => false, 'message' => 'Aksi tidak diizinkan. Hanya akun customer yang dapat dihapus.'], 403);
            }

            // Hard delete from all related tables
            $db->table('ci_user_fcm_tokens')->where('user_id', $user_id)->delete();
            $db->table('ci_erp_users_details')->where('user_id', $user_id)->delete();
            $db->table('ci_erp_users')->where('user_id', $user_id)->delete();

            return $this->respond(['status' => true, 'message' => 'Akun berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }

    public function logout()
    {
        try {
            $user_id = $this->request->getVar('user_id');
            if ($user_id) {
                $db = \Config\Database::connect();
                $db->table('ci_erp_users')->where('user_id', (int)$user_id)->update([
                    'last_mobile_activity_timestamp' => 0,
                    'last_logout_date' => date('Y-m-d H:i:s')
                ]);
            }
            return $this->respond(['status' => true, 'message' => 'Logout successful'], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}