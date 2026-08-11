<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class MobileApi extends ResourceController
{
    use ResponseTrait;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Blokade dicabut untuk menerapkan Role Based Access Control (RBAC)
        parent::initController($request, $response, $logger);

        // CORS Support for Flutter Web & API Clients
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: X-Requested-With, Content-Type, Accept, Origin, Authorization');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            exit(0);
        }
    }

    private function check_mobile_resource($user_id, $resource)
    {
        if (!$user_id) return false;
        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) return false;
        if ($user['user_type'] == 'super_user') return true;
        
        $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRowArray();
        if ($role && isset($role['role_resources'])) {
            $role_resources = explode(',', $role['role_resources']);
            if (in_array($resource, $role_resources) || $role['role_resources'] == 'all' || ($role['role_access'] ?? '') == '1') {
                return true;
            }
        }
        
        if ($user['user_role_id'] == 0 && !$role) return true;
        return false;
    }

    public function ping()
    {
        return $this->respond(['status' => true, 'message' => 'pong', 'time' => date('Y-m-d H:i:s')], 200);
    }

    public function track_session()
    {
        $session_id = $this->request->getPost('session_id');
        if (empty($session_id)) {
            return $this->respond(['status' => false, 'message' => 'session_id is required'], 400);
        }

        $ip_address = $this->request->getIPAddress();
        $city = 'Localhost';
        $country = 'Localhost';

        if ($ip_address !== '127.0.0.1' && $ip_address !== '::1' && !empty($ip_address)) {
            try {
                $client = \Config\Services::curlrequest();
                $response = $client->request('GET', "http://ip-api.com/json/{$ip_address}", [
                    'timeout' => 2,
                    'http_errors' => false
                ]);
                if ($response->getStatusCode() === 200) {
                    $geo = json_decode($response->getBody(), true);
                    if ($geo && isset($geo['status']) && $geo['status'] === 'success') {
                        $city = $geo['city'] ?? 'Unknown';
                        $country = $geo['country'] ?? 'Unknown';
                    }
                }
            } catch (\Exception $e) {
                log_message('error', 'GeoIP error: ' . $e->getMessage());
                $city = 'Error';
                $country = 'Error';
            }
        }

        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $session_data = [
            'session_id' => $session_id,
            'user_id' => $this->request->getPost('user_id') ?: null,
            'device_id' => $this->request->getPost('device_id') ?: 'Unknown',
            'device_model' => $this->request->getPost('device_model') ?: 'Unknown',
            'os_name' => $this->request->getPost('os_name') ?: 'Unknown',
            'os_version' => $this->request->getPost('os_version') ?: 'Unknown',
            'app_version' => $this->request->getPost('app_version') ?: 'Unknown',
            'ip_address' => $ip_address,
            'location_city' => $city,
            'location_country' => $country,
            'session_start' => $now,
            'last_ping' => $now,
            'battery_start' => $this->request->getPost('battery_start') !== null ? (int)$this->request->getPost('battery_start') : null,
            'created_at' => $now,
            'updated_at' => $now
        ];

        try {
            $existing = $db->table('ci_app_sessions')->where('session_id', $session_id)->get()->getRowArray();
            if ($existing) {
                unset($session_data['created_at']);
                unset($session_data['session_start']);
                $db->table('ci_app_sessions')->where('session_id', $session_id)->update($session_data);
            } else {
                $db->table('ci_app_sessions')->insert($session_data);
            }
            return $this->respond(['status' => true, 'message' => 'Session tracked successfully'], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
        }
    }

    public function track_events_batch()
    {
        $session_id = $this->request->getPost('session_id');
        if (empty($session_id)) {
            return $this->respond(['status' => false, 'message' => 'session_id is required'], 400);
        }

        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $update_data = [
            'last_ping' => $now,
            'updated_at' => $now
        ];

        $current_feature = $this->request->getPost('current_feature');
        if ($current_feature !== null) {
            $update_data['current_feature'] = $current_feature;
        }

        $battery_level = $this->request->getPost('battery_level');
        if ($battery_level !== null) {
            $update_data['battery_end'] = (int)$battery_level;
        }

        try {
            $db->table('ci_app_sessions')->where('session_id', $session_id)->update($update_data);
        } catch (\Exception $e) {
            log_message('error', 'Session ping update failed: ' . $e->getMessage());
        }

        // Process Events
        $events_raw = $this->request->getPost('events');
        if (!empty($events_raw)) {
            $events = json_decode($events_raw, true);
            if (is_array($events)) {
                $events_to_insert = [];
                foreach ($events as $evt) {
                    $events_to_insert[] = [
                        'session_id' => $session_id,
                        'event_name' => $evt['event_name'] ?? 'Unknown',
                        'event_metadata' => isset($evt['event_metadata']) ? (is_array($evt['event_metadata']) ? json_encode($evt['event_metadata']) : $evt['event_metadata']) : null,
                        'created_at' => $evt['created_at'] ?? $now
                    ];
                }
                if (!empty($events_to_insert)) {
                    try {
                        $db->table('ci_app_events')->insertBatch($events_to_insert);
                    } catch (\Exception $e) {
                        log_message('error', 'Batch events insert failed: ' . $e->getMessage());
                    }
                }
            }
        }

        // Process Health Logs
        $logs_raw = $this->request->getPost('health_logs');
        if (!empty($logs_raw)) {
            $logs = json_decode($logs_raw, true);
            if (is_array($logs)) {
                $logs_to_insert = [];
                foreach ($logs as $log) {
                    $logs_to_insert[] = [
                        'session_id' => $session_id,
                        'log_type' => $log['log_type'] ?? 'info',
                        'message' => $log['message'] ?? '',
                        'stack_trace' => $log['stack_trace'] ?? null,
                        'loading_time_ms' => isset($log['loading_time_ms']) ? (int)$log['loading_time_ms'] : null,
                        'memory_used_mb' => isset($log['memory_used_mb']) ? (float)$log['memory_used_mb'] : null,
                        'battery_level' => isset($log['battery_level']) ? (int)$log['battery_level'] : null,
                        'created_at' => $log['created_at'] ?? $now
                    ];
                }
                if (!empty($logs_to_insert)) {
                    try {
                        $db->table('ci_app_health_logs')->insertBatch($logs_to_insert);
                    } catch (\Exception $e) {
                        log_message('error', 'Batch health logs insert failed: ' . $e->getMessage());
                    }
                }
            }
        }

        return $this->respond(['status' => true, 'message' => 'Batch tracked successfully'], 200);
    }

    public function status()
    {
        try {
            $appVersionModel = new \App\Models\AppVersionModel();
            $now = date('Y-m-d H:i:s');
            $latest = $appVersionModel->groupStart()
                                          ->where('scheduled_at <=', $now)
                                          ->orWhere('scheduled_at', null)
                                          ->orWhere('scheduled_at', '')
                                          ->orWhere('scheduled_at', '0000-00-00 00:00:00')
                                      ->groupEnd()
                                      ->orderBy('id', 'DESC')
                                      ->first();

            $data = [
                'status' => true,
                'message' => 'API is running',
            ];

            if ($latest) {
                $notes = $latest['notes'] ?? '';
                $notes = mb_convert_encoding($notes, 'UTF-8', 'UTF-8');
                $data['version_info'] = [
                    'version' => $latest['version'],
                    'link'    => $latest['link'],
                    'force'   => (bool)$latest['force_update'],
                    'notes'   => $notes,
                    'size'    => $latest['app_size']
                ];
            }

            return $this->respond($data);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => true,
                'message' => 'API is running (Version check failed)',
                'error' => $e->getMessage()
            ]);
        }
    }

    public function heartbeat()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID required'], 400);
        }

        $usersModel = new \App\Models\UsersModel();
        $now = time();

        $usersModel->update($user_id, [
            'last_mobile_activity_timestamp' => $now
        ]);

        return $this->respond([
            'status' => true,
            'timestamp' => $now
        ], 200);
    }

    public function app_version()
    {
        try {
            $appVersionModel = new \App\Models\AppVersionModel();
            $latest = $appVersionModel->orderBy('id', 'DESC')->first();

            if ($latest) {
                // Ensure notes is clean of characters that might break JSON
                $notes = $latest['notes'] ?? '';
                // Simple cleanup of common problematic characters if needed
                $notes = mb_convert_encoding($notes, 'UTF-8', 'UTF-8');

                return $this->respond([
                    'version' => $latest['version'],
                    'link'    => $latest['link'],
                    'force'   => (bool)$latest['force_update'],
                    'notes'   => $notes,
                    'size'    => $latest['app_size']
                ]);
            }

            return $this->respond([
                'version' => '0.4.0',
                'link'    => 'https://istanakomputer.com/HRIS/erp/download',
                'force'   => false,
                'notes'   => 'Belum ada data di database.'
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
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
                        $role_resources = 'all';
                    } else {
                        $role = $db->table('ci_staff_roles')
                            ->where('role_id', $user['user_role_id'])
                            ->get()
                            ->getRowArray();
                        $role_resources = ($role) ? ($role['role_resources'] ?? '') : '';
                    }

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

            $user = $db->table('ci_erp_users')
                ->where('biometric_token', $token)
                ->where('biometric_enabled', 1)
                ->get()
                ->getRowArray();

            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'Fingerprint tidak aktif atau token tidak valid. Silakan daftarkan ulang sidik jari Anda.'], 401);
            }

            $role_resources = '';
            if ($user['user_role_id'] == 0) {
                $role_resources = 'all';
            } else {
                $role = $db->table('ci_staff_roles')
                    ->where('role_id', $user['user_role_id'])
                    ->get()
                    ->getRowArray();
                $role_resources = ($role) ? ($role['role_resources'] ?? '') : '';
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
                    'role_resources' => $role_resources,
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

    public function get_reports_data()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        try {
            $db = \Config\Database::connect();
            $TransactionsModel = new \App\Models\TransactionsModel();
            $UsersModel = new \App\Models\UsersModel();

            $user = $UsersModel->where('user_id', $user_id)->first();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            // Check primary permission
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_enable')) {
                return $this->respond(['status' => false, 'message' => 'You do not have permission to access reports'], 403);
            }

            $company_id = $user['company_id'];

            // 1. Core Financials
            $monthlyDeposit = $TransactionsModel->monthlyDeposit($company_id);
            $monthlyExpense = $TransactionsModel->monthlyExpense($company_id);
            $monthlyNetIncome = $monthlyDeposit - $monthlyExpense;

            // Yearly Net Income (excluding shipping cost)
            $current_year = date('Y');
            $y_inc_row = $db->query(
                "SELECT COALESCE(SUM(t.amount - COALESCE(r.biaya_kirim, 0)), 0) as total
                 FROM ci_finance_transactions t
                 LEFT JOIN ci_rentals r ON t.reference = r.invoice_number
                 WHERE t.company_id = ?
                   AND t.transaction_type = 'income'
                   AND YEAR(t.transaction_date) = ?",
                [$company_id, $current_year]
            )->getRowArray();
            $y_inc = ['total' => $y_inc_row['total'] ?? 0];

            $y_exp = $TransactionsModel->where('company_id', $company_id)
                ->where('transaction_type', 'expense')
                ->where('YEAR(transaction_date)', $current_year)
                ->selectSum('amount', 'total')->first();
            $yearlyNetIncome = ($y_inc['total'] ?? 0) - ($y_exp['total'] ?? 0);

            // 2. Categorized Income (Penjualan Online, Sewa Pribadi, Perusahaan) (excluding shipping cost)
            $categories = ['Penjualan Online', 'Sewa Pribadi', 'Perusahaan'];
            $cat_data = [];
            foreach ($categories as $cat_name) {
                $row = $db->query(
                    "SELECT COALESCE(SUM(t.amount - COALESCE(r.biaya_kirim, 0)), 0) as total 
                     FROM ci_finance_transactions t
                     JOIN ci_erp_constants c ON t.entity_category_id = c.constants_id
                     LEFT JOIN ci_rentals r ON t.reference = r.invoice_number
                     WHERE t.company_id = ? AND t.transaction_type = 'income'
                     AND c.category_name = ? AND MONTH(t.transaction_date) = ? AND YEAR(t.transaction_date) = ?",
                    [$company_id, $cat_name, date('m'), date('Y')]
                )->getRow();
                $cat_data[$cat_name] = (float)($row->total ?? 0);
            }

            // 3. Payroll Data
            $payroll_this_month = (float)($db->table('ci_payslips')
                ->where('company_id', $company_id)
                ->where('salary_month', date('Y-m'))
                ->selectSum('net_salary', 'total')
                ->get()->getRowArray()['total'] ?? 0);

            // Payroll History (6 months)
            $payroll_history = [];
            for ($i = 5; $i >= 0; $i--) {
                $m = date('Y-m', strtotime("-$i months"));
                $label = date('M', strtotime("-$i months"));
                $val = (float)($db->table('ci_payslips')
                    ->where('company_id', $company_id)
                    ->where('salary_month', $m)
                    ->selectSum('net_salary', 'total')
                    ->get()->getRowArray()['total'] ?? 0);
                $payroll_history[] = ['month' => $label, 'amount' => $val];
            }

            // 4. Permission-based Filtering (Server Side Protection)
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_income')) {
                $monthlyNetIncome = 0;
                $yearlyNetIncome = 0;
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_expense')) {
                $monthlyExpense = 0;
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_deposit')) {
                $monthlyDeposit = 0;
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_payroll')) {
                $payroll_this_month = 0;
                $payroll_history = [];
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_online_sales')) {
                $cat_data['Penjualan Online'] = 0;
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_personal_rent')) {
                $cat_data['Sewa Pribadi'] = 0;
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_company_rent')) {
                $cat_data['Perusahaan'] = 0;
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'cards' => [
                        'monthly_net_income' => $monthlyNetIncome,
                        'yearly_net_income'  => $yearlyNetIncome,
                        'monthly_expense'    => $monthlyExpense,
                        'monthly_deposit'    => $monthlyDeposit,
                        'cat_online'         => $cat_data['Penjualan Online'],
                        'cat_personal'       => $cat_data['Sewa Pribadi'],
                        'cat_company'        => $cat_data['Perusahaan'],
                        'payroll_this_month' => $payroll_this_month,
                    ],
                    'payroll_history' => $payroll_history,
                    'currency' => 'IDR'
                ]
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_dashboard_data()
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

            // 1. Get User Basic Info with Role
            $user = $db->table('ci_erp_users u')
                ->select('u.*, r.role_name, ud.department_id, ud.designation_id')
                ->join('ci_staff_roles r', 'u.user_role_id = r.role_id', 'left')
                ->join('ci_erp_users_details ud', 'u.user_id = ud.user_id', 'left')
                ->where('u.user_id', $user_id)
                ->get()->getRowArray();

            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $role_name = $user['role_name'];
            $role_resources = '';
            if ($user['user_role_id'] == 0) {
                $role_name = 'Administrator';
                $role_resources = 'all';
            } else {
                if (empty($role_name)) {
                    $role_name = 'Staff';
                }
                $role = $db->table('ci_staff_roles')
                    ->where('role_id', $user['user_role_id'])
                    ->get()
                    ->getRowArray();
                $role_resources = $role['role_resources'] ?? '';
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

            // 4. Get Shift Info & Today Status
            $shift_val = 'No Shift';
            $shift_in_time = null;
            $shift_out_time = null;
            if ($details && $details['office_shift_id']) {
                $shift = $db->table('ci_office_shifts')->where('office_shift_id', $details['office_shift_id'])->get()->getRowArray();
                if ($shift) {
                    $day = date('l');
                    $in_key = strtolower($day) . '_in_time';
                    $out_key = strtolower($day) . '_out_time';
                    if (!empty($shift[$in_key])) {
                        $shift_in_time = $shift[$in_key];
                        $shift_out_time = $shift[$out_key];
                        $in = date("h:i a", strtotime($shift_in_time));
                        $out = date("h:i a", strtotime($shift_out_time));
                        $shift_val = "$in - $out";
                    } else {
                        $shift_val = 'Holiday';
                    }
                }
            }

            // 5. Check Active Attendance (Open record or today's record)
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $today_date = date('Y-m-d');

            $active_attendance = $db->table('ci_timesheet')
                ->where('employee_id', $user_id)
                ->groupStart()
                ->where('attendance_date', $today_date)
                ->orWhere('attendance_date', $yesterday)
                ->groupEnd()
                ->where('clock_out', '')
                ->orderBy('attendance_date', 'DESC')
                ->get()->getRowArray();

            // If no open record, check if they already clocked in and out today
            if (!$active_attendance) {
                $today_record = $db->table('ci_timesheet')
                    ->where('employee_id', $user_id)
                    ->where('attendance_date', $today_date)
                    ->get()->getRowArray();
                if ($today_record) {
                    $active_attendance = $today_record;
                }
            }

            // 6. Counts (Leave, Overtime, Travel)
            $leave_count = $db->table('ci_leave_applications')->where('employee_id', $user_id)->countAllResults();
            $overtime_count = $db->table('ci_timesheet_request')->where('staff_id', $user_id)->countAllResults();
            $travel_count = $db->table('ci_travels')->where('employee_id', $user_id)->countAllResults();

            // 7. Payroll - optimized to single query
            $payroll_q = $db->table('ci_payslips')->select('SUM(net_salary) as total, 
                         SUM(CASE WHEN salary_month = "' . date('Y-m') . '" THEN net_salary ELSE 0 END) as this_month');

            if ($user['user_role_id'] == 0 || $user['user_type'] == 'super_user') {
                $payroll_q->where('company_id', $company_id);
            } else {
                $payroll_q->where('staff_id', $user_id);
            }

            $payroll_query = $payroll_q->get()->getRowArray();

            $payroll_total  = (float)($payroll_query['total'] ?? 0);
            $payroll_this_month = (float)($payroll_query['this_month'] ?? 0);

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
                        'role_name' => $role_name,
                        'role_resources' => $role_resources,
                        'department_id' => $user['department_id'] ?? 0,
                        'designation_id' => $user['designation_id'] ?? 0,
                        'company_id' => $user['company_id'],
                        'user_type' => $user['user_type'],
                        'user_role_id' => (int)$user['user_role_id'],
                    ],
                    'stats' => [
                        'working_duration' => $working_duration,
                        'leave_count' => $leave_count,
                        'overtime_count' => $overtime_count,
                        'travel_count' => $travel_count,
                        'shift' => $shift_val,
                        'shift_in' => $shift_in_time,
                        'shift_out' => $shift_out_time,
                    ],
                    'attendance' => $active_attendance ? [
                        'id' => $active_attendance['time_attendance_id'],
                        'date' => $active_attendance['attendance_date'],
                        'clock_in' => ($active_attendance['clock_in'] && $active_attendance['clock_in'] != '-') ? date('H:i', strtotime($active_attendance['clock_in'])) : '-',
                        'clock_out' => ($active_attendance['clock_out'] && $active_attendance['clock_out'] != '-') ? date('H:i', strtotime($active_attendance['clock_out'])) : '-',
                        'status' => $active_attendance['attendance_status'],
                        'is_late' => (!empty($active_attendance['time_late']) && $active_attendance['time_late'] != '00:00'),
                        'late_time' => $active_attendance['time_late'],
                        'is_early' => (!empty($active_attendance['early_leaving']) && $active_attendance['early_leaving'] != '00:00'),
                        'early_time' => $active_attendance['early_leaving'],
                        'break_in' => ($active_attendance['break_in'] && $active_attendance['break_in'] != '-') ? date('H:i', strtotime($active_attendance['break_in'])) : '-',
                        'break_out' => ($active_attendance['break_out'] && $active_attendance['break_out'] != '-') ? date('H:i', strtotime($active_attendance['break_out'])) : '-',
                    ] : null,
                    'payroll' => [
                        'total' => $payroll_total,
                        'this_month' => $payroll_this_month
                    ]
                ]
            ], 200);
        } catch (\Exception $e) {
            while (ob_get_level() > 0) ob_end_clean();
            return $this->respond([
                'status'  => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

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

    public function get_creative_leaderboard()
    {
        $db = \Config\Database::connect();
        $user_id = $this->request->getGet('user_id');

        // 1. Top 5 Global (based on count of approved ideas)
        // Group by user, count their approved ideas
        $top5 = $db->table('ci_complaints c')
            ->select('c.complaint_from as user_id, COUNT(c.complaint_id) as total_approved, u.first_name, u.last_name, u.profile_photo')
            ->join('ci_erp_users u', 'c.complaint_from = u.user_id')
            ->where('c.status', 1) // Approved
            ->groupBy('c.complaint_from')
            ->orderBy('total_approved', 'DESC')
            ->limit(5)
            ->get()->getResultArray();

        // 2. User's Rank
        // Get user's own approved count
        $user_approved_count = $db->table('ci_complaints')
            ->where('complaint_from', $user_id)
            ->where('status', 1)
            ->countAllResults();

        // Count how many users have MORE approved ideas than this user
        $rank_query = $db->table('ci_complaints')
            ->select('complaint_from, COUNT(complaint_id) as total')
            ->where('status', 1)
            ->groupBy('complaint_from')
            ->having('total >', $user_approved_count)
            ->countAllResults();

        $user_rank = $rank_query + 1;

        return $this->respond([
            'status' => true,
            'top5' => $top5,
            'user_rank' => [
                'rank' => $user_rank,
                'total_approved' => $user_approved_count
            ]
        ], 200);
    }

    public function get_creative_ideas()
    {
        $db = \Config\Database::connect();
        $user_id = $this->request->getGet('user_id');

        // Check permission: Creative Idea Module
        if (!$this->check_mobile_resource($user_id, 'creative_idea')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk melihat ide kreatif.'], 403);
        }

        $type = $this->request->getGet('type'); // 'all' or 'mine'
        $limit = (int)($this->request->getGet('limit') ?? 10);
        $page = (int)($this->request->getGet('page') ?? 1);
        $offset = ($page - 1) * $limit;

        $builder = $db->table('ci_complaints c')
            ->select('c.*, u.first_name, u.last_name, u.profile_photo')
            ->join('ci_erp_users u', 'c.complaint_from = u.user_id');

        if ($type == 'mine') {
            $builder->where('c.complaint_from', $user_id);
        } else {
            // Tampilkan semua status agar ide yang baru diajukan (pending) juga terlihat
        }

        // Hitung total untuk paginasi
        $totalBuilder = clone $builder;
        $total_count = $totalBuilder->countAllResults();

        $ideas = $builder->orderBy('c.complaint_id', 'DESC')
            ->limit($limit, $offset)
            ->get()->getResultArray();

        return $this->respond([
            'status' => true,
            'data' => $ideas,
            'total_count' => $total_count,
            'total_pages' => ceil($total_count / $limit),
            'current_page' => $page,
            'limit' => $limit
        ], 200);
    }

    public function submit_creative_idea()
    {
        $user_id = $this->request->getPost('user_id');

        // Check permission: Add Idea (idea2)
        if (!$this->check_mobile_resource($user_id, 'idea2')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk menambah ide kreatif.'], 403);
        }

        $title = $this->request->getPost('title');
        $description = $this->request->getPost('description');

        if (!$user_id || !$title) {
            return $this->respond(['status' => false, 'message' => 'Judul ide wajib diisi.'], 400);
        }

        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();

        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);
        }

        $data = [
            'company_id' => $user['company_id'],
            'complaint_from' => $user_id,
            'title' => $title,
            'description' => $description,
            'status' => 0, // Pending
            'created_at' => date('d-m-Y h:i:s')
        ];

        if ($db->table('ci_complaints')->insert($data)) {
            return $this->respond(['status' => true, 'message' => 'Ide kreatif berhasil diajukan!'], 200);
        } else {
            return $this->respond(['status' => false, 'message' => 'Gagal menyimpan ide kreatif'], 500);
        }
    }

    public function update_creative_idea()
    {
        $user_id = $this->request->getPost('user_id');
        $idea_id = $this->request->getPost('idea_id');

        // Check permission: Edit Idea (idea3)
        if (!$this->check_mobile_resource($user_id, 'idea3')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk mengedit ide kreatif.'], 403);
        }

        $title = $this->request->getPost('title');
        $description = $this->request->getPost('description');
        $status = $this->request->getPost('status');

        if (!$idea_id) {
            return $this->respond(['status' => false, 'message' => 'Idea ID is required'], 400);
        }

        $db = \Config\Database::connect();
        $data = [];
        if ($title !== null) $data['title'] = $title;
        if ($description !== null) $data['description'] = $description;
        if ($status !== null) $data['status'] = (int)$status;

        if (empty($data)) {
            return $this->respond(['status' => false, 'message' => 'No data to update'], 400);
        }

        if ($db->table('ci_complaints')->where('complaint_id', $idea_id)->update($data)) {
            return $this->respond(['status' => true, 'message' => 'Ide kreatif berhasil diperbarui!'], 200);
        } else {
            return $this->respond(['status' => false, 'message' => 'Gagal memperbarui ide kreatif'], 500);
        }
    }

    public function delete_creative_idea()
    {
        $user_id = $this->request->getPost('user_id');
        $idea_id = $this->request->getPost('idea_id');

        // Check permission: Delete Idea (idea4)
        if (!$this->check_mobile_resource($user_id, 'idea4')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk menghapus ide kreatif.'], 403);
        }

        if (!$idea_id) {
            return $this->respond(['status' => false, 'message' => 'Idea ID is required'], 400);
        }

        $db = \Config\Database::connect();
        if ($db->table('ci_complaints')->where('complaint_id', $idea_id)->delete()) {
            return $this->respond(['status' => true, 'message' => 'Ide kreatif berhasil dihapus!'], 200);
        } else {
            return $this->respond(['status' => false, 'message' => 'Gagal menghapus ide kreatif'], 500);
        }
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
                    'is_logged_in'    => 1,
                ];

                $db->table('ci_erp_users')->insert($data);
                $user_id = $db->insertID();
                $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            } else {
                // Update last login
                $db->table('ci_erp_users')->where('user_id', $user['user_id'])->update([
                    'last_login_date' => date('d-m-Y H:i:s'),
                    'is_logged_in'    => 1,
                ]);
            }

            $role_resources = '';
            if ($user['user_role_id'] == 0) {
                $role_resources = 'all';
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

    public function get_announcements()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        // Clear any accidental output or warnings
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $user_id = $this->request->getGet('user_id');
        $department_id = (int)($this->request->getGet('department_id') ?? 0);
        $designation_id = (int)($this->request->getGet('designation_id') ?? 0);

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        // Use FIND_IN_SET since IDs are stored as comma-separated strings
        // Re-added date filter for better performance and relevance
        // Optimized selectivity: avoid large text fields in list view
        $sql = "SELECT a.announcement_id, a.title, a.summary, a.created_at, 
                       (CASE WHEN s.announcement_id IS NULL THEN 0 ELSE 1 END) as is_seen
                FROM ci_announcements a
                LEFT JOIN ci_announcements_seen s ON a.announcement_id = s.announcement_id AND s.user_id = ?
                WHERE a.is_active = 1
                AND (a.department_id = '0' OR a.department_id = '' OR FIND_IN_SET(?, a.department_id))
                AND (a.designation_id = '0' OR a.designation_id = '' OR FIND_IN_SET(?, a.designation_id))
                AND (s.is_deleted IS NULL OR s.is_deleted = 0)
                ORDER BY a.announcement_id DESC 
                LIMIT 50";

        try {
            $announcements = $db->query($sql, [(int)$user_id, (int)$department_id, (int)$designation_id])->getResultArray();
            return $this->respond([
                'status' => true,
                'data' => $announcements,
                'debug' => [
                    'user_id' => $user_id,
                    'dept_id' => $department_id,
                    'desig_id' => $designation_id
                ]
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
        }
    }

    public function get_unread_announcements_count()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $user_id = $this->request->getGet('user_id');
        $department_id = (int)($this->request->getGet('department_id') ?? 0);
        $designation_id = (int)($this->request->getGet('designation_id') ?? 0);

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        $sql = "SELECT COUNT(*) as unread_count, MAX(a.announcement_id) as latest_id
                FROM ci_announcements a
                LEFT JOIN ci_announcements_seen s ON a.announcement_id = s.announcement_id AND s.user_id = ?
                WHERE a.is_active = 1
                AND (a.department_id = '0' OR a.department_id = '' OR FIND_IN_SET(?, a.department_id))
                AND (a.designation_id = '0' OR a.designation_id = '' OR FIND_IN_SET(?, a.designation_id))
                AND (s.is_deleted IS NULL OR s.is_deleted = 0)
                AND s.announcement_id IS NULL";

        try {
            $row = $db->query($sql, [(int)$user_id, (int)$department_id, (int)$designation_id])->getRow();

            $unread_count = (int)($row->unread_count ?? 0);
            $latest_id = (int)($row->latest_id ?? 0);
            $latest_title = '';
            $latest_summary = '';

            if ($latest_id > 0) {
                $latest = $db->table('ci_announcements')
                    ->select('title, summary')
                    ->where('announcement_id', $latest_id)
                    ->get()->getRow();
                if ($latest) {
                    $latest_title = $latest->title;
                    $latest_summary = $latest->summary;
                }
            }

            return $this->respond([
                'status' => true,
                'unread_count' => $unread_count,
                'latest_announcement_id' => $latest_id,
                'latest_title' => $latest_title,
                'latest_summary' => $latest_summary
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'DB Error'], 500);
        }
    }

    public function mark_announcement_seen()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        $announcement_id = $this->request->getPost('announcement_id');

        if (!$user_id || !$announcement_id) {
            return $this->respond(['status' => false, 'message' => 'User ID and Announcement ID are required'], 400);
        }

        $db = \Config\Database::connect();

        // Check if already seen
        $check = $db->table('ci_announcements_seen')
            ->where('user_id', $user_id)
            ->where('announcement_id', $announcement_id)
            ->get()->getRow();

        if (!$check) {
            $db->table('ci_announcements_seen')->insert([
                'user_id' => $user_id,
                'announcement_id' => $announcement_id,
                'viewed_at' => date('Y-m-d H:i:s')
            ]);
        }

        return $this->respond(['status' => true, 'message' => 'Announcement marked as seen'], 200);
    }

    public function mark_all_announcements_seen()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        $department_id = (int)$this->request->getPost('department_id');
        $designation_id = (int)$this->request->getPost('designation_id');

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        $sql = "SELECT a.announcement_id 
                FROM ci_announcements a
                LEFT JOIN ci_announcements_seen s ON a.announcement_id = s.announcement_id AND s.user_id = ?
                WHERE a.is_active = 1
                AND (a.department_id = '0' OR a.department_id = '' OR FIND_IN_SET(?, a.department_id))
                AND (a.designation_id = '0' OR a.designation_id = '' OR FIND_IN_SET(?, a.designation_id))
                AND s.announcement_id IS NULL";

        $unread = $db->query($sql, [(int)$user_id, (int)$department_id, (int)$designation_id])->getResultArray();

        foreach ($unread as $row) {
            $db->table('ci_announcements_seen')->insert([
                'user_id' => $user_id,
                'announcement_id' => $row['announcement_id'],
                'viewed_at' => date('Y-m-d H:i:s')
            ]);
        }

        return $this->respond(['status' => true, 'message' => 'All announcements marked as seen'], 200);
    }

    public function clear_seen_announcements()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        try {
            $db->query("ALTER TABLE ci_announcements_seen ADD COLUMN is_deleted TINYINT(1) DEFAULT 0");
        } catch (\Exception $e) {
        }

        $db->table('ci_announcements_seen')
            ->where('user_id', $user_id)
            ->update(['is_deleted' => 1]);

        return $this->respond(['status' => true, 'message' => 'Seen announcements cleared from view'], 200);
    }

    public function get_announcement_details()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $announcement_id = $this->request->getGet('announcement_id');

        if (!$announcement_id) {
            return $this->respond(['status' => false, 'message' => 'Announcement ID is required'], 400);
        }

        $db = \Config\Database::connect();
        $announcement = $db->table('ci_announcements')
            ->where('announcement_id', $announcement_id)
            ->get()->getRowArray();

        if ($announcement) {
            return $this->respond([
                'status' => true,
                'data' => $announcement
            ], 200);
        }

        return $this->respond(['status' => false, 'message' => 'Announcement not found'], 404);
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


    public function get_unread_todos_count()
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

        $db = \Config\Database::connect();

        // Unread todos: is_done = 0 AND not in ci_todos_seen
        $sql = "SELECT COUNT(*) as unread_count, MAX(t.todo_item_id) as latest_id
                FROM ci_todo_items t
                LEFT JOIN ci_todos_seen s ON t.todo_item_id = s.todo_id AND s.user_id = ? AND s.is_deleted = 0
                WHERE t.user_id = ?
                AND t.is_done = 0
                AND t.yeeted_at IS NULL
                AND s.seen_id IS NULL";

        try {
            $row = $db->query($sql, [(int)$user_id, (int)$user_id])->getRow();

            $unread_count = (int)($row->unread_count ?? 0);
            $latest_id = (int)($row->latest_id ?? 0);
            $latest_description = '';

            if ($latest_id > 0) {
                $latest = $db->table('ci_todo_items')
                    ->select('description')
                    ->where('todo_item_id', $latest_id)
                    ->get()->getRow();
                if ($latest) {
                    $latest_description = $latest->description;
                }
            }

            return $this->respond([
                'status' => true,
                'unread_count' => $unread_count,
                'latest_todo_id' => $latest_id,
                'latest_description' => $latest_description
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'DB Error'], 500);
        }
    }

    public function mark_todo_seen()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        // Get all unread todos for this user
        $sql = "SELECT t.todo_item_id
                FROM ci_todo_items t
                LEFT JOIN ci_todos_seen s ON t.todo_item_id = s.todo_id AND s.user_id = ? AND s.is_deleted = 0
                WHERE t.user_id = ?
                AND t.is_done = 0
                AND t.yeeted_at IS NULL
                AND s.seen_id IS NULL";

        $unread = $db->query($sql, [(int)$user_id, (int)$user_id])->getResultArray();

        foreach ($unread as $row) {
            $db->table('ci_todos_seen')->insert([
                'user_id' => $user_id,
                'todo_id' => $row['todo_item_id'],
                'viewed_at' => date('Y-m-d H:i:s')
            ]);
        }

        return $this->respond(['status' => true, 'message' => 'Todos marked as seen'], 200);
    }

    public function save_fcm_token()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        $fcm_token = $this->request->getPost('fcm_token');
        $device_id = $this->request->getPost('device_id');
        $device_name = $this->request->getPost('device_name');
        $notification_channel = $this->request->getPost('notification_channel') ?: 'myisn_push_channel';

        if (!$user_id || !$fcm_token) {
            return $this->respond(['status' => false, 'message' => 'User ID and FCM Token are required'], 400);
        }

        $db = \Config\Database::connect();

        $data = [
            'user_id' => $user_id,
            'fcm_token' => $fcm_token,
            'device_id' => $device_id,
            'device_name' => $device_name,
            'notification_channel' => $notification_channel,
            'last_updated' => date('Y-m-d H:i:s')
        ];

        try {
            // Check if token exists
            $existing = $db->table('ci_user_fcm_tokens')->where('fcm_token', $fcm_token)->get()->getRow();

            if ($existing) {
                $db->table('ci_user_fcm_tokens')
                    ->where('fcm_token', $fcm_token)
                    ->update($data);
                log_message('info', "FCM Token Updated for User ID: $user_id");
            } else {
                $db->table('ci_user_fcm_tokens')->insert($data);
                log_message('info', "FCM Token Saved for User ID: $user_id");
            }
            return $this->respond(['status' => true, 'message' => 'FCM Token saved successfully'], 200);
        } catch (\Exception $e) {
            log_message('error', "FCM Token Save Error: " . $e->getMessage());
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public static function send_push($tokens, $title, $body, $data = [])
    {
        $accessToken = self::get_google_access_token();
        if (!$accessToken) return ['status' => false, 'message' => 'Failed to get access token'];

        $project_id = 'my-isn'; // From service account
        $url = "https://fcm.googleapis.com/v1/projects/{$project_id}/messages:send";

        $client = \Config\Services::curlrequest([], null, null, false);
        // Explicitly clear any previous state if the instance is somehow reused
        $client->setBody('');

        $results = [];

        foreach ((array)$tokens as $token) {
            // Get channel ID for this token
            $db = \Config\Database::connect();
            $channel_row = $db->table('ci_user_fcm_tokens')
                ->select('notification_channel')
                ->where('fcm_token', $token)
                ->get()->getRow();
            $channel_id = ($channel_row && $channel_row->notification_channel) ? $channel_row->notification_channel : 'myisn_push_channel_notification_tone_swift_gesture';

            $payload = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => array_map('strval', $data),
                    'android' => [
                        'priority' => 'HIGH',
                        'notification' => [
                            'icon' => 'ic_notification',
                            'channel_id' => $channel_id,
                            'notification_priority' => 'PRIORITY_MAX'
                        ]
                    ]
                ]
            ];

            try {
                $response = $client->post($url, [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $accessToken,
                    ],
                    'json' => $payload,
                    'verify' => false,
                    'http_errors' => false,
                    'timeout' => 5,
                    'connect_timeout' => 3
                ]);

                $status = $response->getStatusCode();
                $resBody = json_decode($response->getBody(), true);

                if ($status >= 200 && $status < 300) {
                    $results[] = [
                        'token' => substr($token, 0, 10) . '...',
                        'success' => true,
                        'response' => $resBody
                    ];
                } else {
                    $results[] = [
                        'token' => substr($token, 0, 10) . '...',
                        'success' => false,
                        'error' => "HTTP $status",
                        'error_body' => $resBody
                    ];
                }
            } catch (\Exception $e) {
                $results[] = [
                    'token' => substr($token, 0, 10) . '...',
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }
        return $results;
    }

    public static function send_push_to_topic($topic, $title, $body, $data = [])
    {
        $accessToken = self::get_google_access_token();
        if (!$accessToken) return ['status' => false, 'message' => 'Failed to get access token'];

        $project_id = 'my-isn'; // From service account
        $url = "https://fcm.googleapis.com/v1/projects/{$project_id}/messages:send";

        $client = \Config\Services::curlrequest([], null, null, false);
        $client->setBody('');

        $payload = [
            'message' => [
                'topic' => $topic,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => array_map('strval', $data),
                'android' => [
                    'priority' => 'HIGH',
                    'notification' => [
                        'icon' => 'ic_notification',
                        'channel_id' => 'myisn_push_channel',
                        'notification_priority' => 'PRIORITY_MAX'
                    ]
                ]
            ]
        ];

        try {
            $response = $client->post($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                ],
                'json' => $payload,
                'verify' => false,
                'http_errors' => false,
                'timeout' => 5,
                'connect_timeout' => 3
            ]);

            $status = $response->getStatusCode();
            $resBody = json_decode($response->getBody(), true);

            if ($status >= 200 && $status < 300) {
                return [
                    'success' => true,
                    'response' => $resBody
                ];
            } else {
                return [
                    'success' => false,
                    'error' => "HTTP $status",
                    'error_body' => $resBody
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    private static function get_google_access_token()
    {
        $file = APPPATH . 'Config/myisn-firebase.json';
        if (!file_exists($file)) {
            log_message('error', "Firebase JSON file not found at: $file");
            return false;
        }

        $key = json_decode(file_get_contents($file), true);
        $now = time();
        $payload = [
            'iss' => $key['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600
        ];

        $header = ['alg' => 'RS256', 'typ' => 'JWT'];

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($header)));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($payload)));
        $signatureInput = $base64UrlHeader . "." . $base64UrlPayload;

        openssl_sign($signatureInput, $signature, $key['private_key'], 'SHA256');
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        $jwt = $signatureInput . "." . $base64UrlSignature;

        $client = \Config\Services::curlrequest([], null, null, false);
        $client->setBody('');
        try {
            $response = $client->post('https://oauth2.googleapis.com/token', [
                'form_params' => [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt
                ],
                'verify' => false,
                'timeout' => 5,
                'connect_timeout' => 3
            ]);
            $resData = json_decode($response->getBody(), true);
            if (isset($resData['access_token'])) {
                log_message('info', 'Google Auth Success.');
                return $resData['access_token'];
            } else {
                log_message('error', 'Google Auth Fail. Response: ' . $response->getBody());
                return false;
            }
        } catch (\Exception $e) {
            log_message('error', 'Google Auth Exception: ' . $e->getMessage());
            return false;
        }
    }

    public function fcm_diagnostics()
    {
        $file = APPPATH . 'Config/myisn-firebase.json';
        $exists = file_exists($file);
        $readable = $exists ? is_readable($file) : false;

        $token = "Not Attempted";
        if ($readable) {
            $token = self::get_google_access_token() ? "Success (Hidden for security)" : "Failed to get token";
        }

        return $this->respond([
            'status' => true,
            'data' => [
                'file_path' => $file,
                'file_exists' => $exists,
                'file_is_readable' => $readable,
                'google_access_token_status' => $token,
                'server_time' => date('Y-m-d H:i:s'),
                'php_version' => PHP_VERSION,
                'openssl_enabled' => extension_loaded('openssl')
            ]
        ]);
    }

    public function test_push_direct()
    {
        $token = $this->request->getGet('token');
        if (!$token) {
            return $this->respond(['status' => false, 'message' => 'Token required via ?token=...'], 400);
        }
        $results = self::send_push($token, "Test Foxgeen", "Ini adalah pesan tes push notification.", ['type' => 'test']);
        return $this->respond([
            'status' => true,
            'message' => 'Tes push notification telah dikirim ke perangkat Anda.',
        ], 200);
    }

    public function get_attendance()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        try {
            $userId = (int)$this->request->getGet('user_id');
            $month = (int)$this->request->getGet('month'); // 1-12
            $year = (int)$this->request->getGet('year'); // e.g., 2026

            if (!$userId || !$month || !$year) {
                return $this->respond(['status' => false, 'message' => 'Parameter tidak lengkap'], 400);
            }

            $db = \Config\Database::connect();

            // Format month for SQL check: '2026-03-%'
            $monthStr = str_pad($month, 2, '0', STR_PAD_LEFT);
            $datePattern = "{$year}-{$monthStr}-%";

            $records = $db->table('ci_timesheet')
                ->where('employee_id', $userId)
                ->like('attendance_date', $datePattern, 'after')
                ->orderBy('attendance_date', 'ASC')
                ->get()
                ->getResultArray();

            $summary = [
                'present' => 0,
                'absent' => 0,
                'late' => 0,
                'leave' => 0,
                'early_leave' => 0,
                'total_days' => cal_days_in_month(CAL_GREGORIAN, $month, $year)
            ];

            $totalRestSeconds = 0;
            $attendanceList = [];
            foreach ($records as $row) {
                $status = $row['attendance_status'];

                if ($status == 'Present') $summary['present']++;
                else if ($status == 'Absent') $summary['absent']++;
                else if ($status == 'Leave') $summary['leave']++;

                $isLate = (!empty($row['time_late']) && $row['time_late'] != '00:00');
                if ($isLate) {
                    $summary['late']++;
                }

                $isEarly = (!empty($row['early_leaving']) && $row['early_leaving'] != '00:00');
                if ($isEarly) {
                    $summary['early_leave']++;
                }

                // Sum total rest
                if (!empty($row['total_rest']) && $row['total_rest'] != '00:00') {
                    $rest_parts = explode(':', $row['total_rest']);
                    if (count($rest_parts) >= 2) {
                        $totalRestSeconds += ($rest_parts[0] * 3600) + ($rest_parts[1] * 60);
                    }
                }

                $attendanceList[] = [
                    'date' => $row['attendance_date'],
                    'clock_in' => ($row['clock_in'] && $row['clock_in'] != '-') ? date('H:i', strtotime($row['clock_in'])) : '-',
                    'clock_out' => ($row['clock_out'] && $row['clock_out'] != '-') ? date('H:i', strtotime($row['clock_out'])) : '-',
                    'attendance_status' => $status,
                    'status' => $status,
                    'is_late' => $isLate,
                    'late_time' => $row['time_late'],
                    'is_early' => (!empty($row['early_leaving']) && $row['early_leaving'] != '00:00'),
                    'early_time' => $row['early_leaving'],
                    'total_work' => $row['total_work'],
                    'total_rest' => $row['total_rest']
                ];
            }
            $h = floor($totalRestSeconds / 3600);
            $m = floor(($totalRestSeconds % 3600) / 60);
            if ($totalRestSeconds == 0) {
                $summary['total_rest'] = "0 jam";
            } else {
                $res = [];
                if ($h > 0) $res[] = "$h jam";
                if ($m > 0) $res[] = "$m menit";
                $summary['total_rest'] = implode(' ', $res);
            }

            // Get Holidays from JSON
            $holidays = [];
            $holiday_path = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'holidays.json';

            if (file_exists($holiday_path)) {
                $holiday_json = file_get_contents($holiday_path);
                $holidays = json_decode($holiday_json, true) ?: [];
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'summary' => $summary,
                    'records' => $attendanceList,
                    'holidays' => $holidays
                ]
            ], 200);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => false,
                'message' => 'Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function clock_in()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        // Clear anything in the buffer
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        try {
            $userId = (int)$this->request->getPost('user_id');
            $companyId = (int)$this->request->getPost('company_id');

            if (!$userId || !$companyId) {
                return $this->respond(['status' => false, 'message' => 'Parameter tidak lengkap'], 400);
            }

            $db = \Config\Database::connect();
            $now = date('Y-m-d H:i:s');
            $today = date('Y-m-d');
            $time = date('H:i');

            // Find staff details and shift
            $staff = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRow();
            if (!$staff) return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);

            // Fetch company_id from staff if not provided from mobile
            if (!$companyId && isset($staff->company_id)) {
                $companyId = $staff->company_id;
            }

            if (!$companyId) {
                return $this->respond(['status' => false, 'message' => 'Gagal mendapatkan data perusahaan. Silakan login kembali.'], 400);
            }

            $staffDetails = $db->table('ci_erp_users_details')->where('user_id', $userId)->get()->getRow();
            $shiftId = $staffDetails ? $staffDetails->office_shift_id : 0;
            $shift = $db->table('ci_office_shifts')->where('office_shift_id', $shiftId)->get()->getRow();

            if (!$shift) return $this->respond(['status' => false, 'message' => 'Shift tidak ditemukan'], 404);

            // Calculate lateness
            $lateTime = '00:00';
            $dayName = strtolower(date('l'));
            $field = "{$dayName}_in_time";
            $shiftIn = $shift->$field ?? $shift->monday_in_time;

            if ($time > $shiftIn) {
                $lateSeconds = strtotime($time) - strtotime($shiftIn);
                $lateTime = gmdate('H:i', $lateSeconds);
            }

            $timesheetModel = new \App\Models\TimesheetModel();
            $data = [
                'company_id' => $companyId,
                'employee_id' => $userId,
                'attendance_date' => $today,
                'clock_in' => $now,
                'clock_in_ip_address' => $this->request->getIPAddress(),
                'clock_out' => '',
                'clock_out_ip_address' => '',
                'clock_in_out' => '0',
                'clock_in_latitude' => '1', // Default or from request if available
                'clock_in_longitude' => '1',
                'clock_out_latitude' => '',
                'clock_out_longitude' => '',
                'attendance_status' => 'Present',
                'time_late' => $lateTime,
                'early_leaving' => '00:00',
                'overtime' => '00:00',
                'total_work' => '00:00',
                'total_rest' => '00:00'
            ];

            $timesheetModel->insert($data);

            // SEND PUSH NOTIFICATION
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $userId)->get()->getResultArray();
            if (!empty($tokens)) {
                $fcmTokens = array_column($tokens, 'fcm_token');
                $title = "Absensi Berhasil";
                $body = "Telah masuk pukul $time. Selamat bekerja!";
                self::send_push($fcmTokens, $title, $body, ['type' => 'attendance_in']);
            }

            return $this->respond([
                'status' => true,
                'message' => "Berhasil absen masuk pada pukul $time."
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function clock_break()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        // Clear anything in the buffer
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        try {
            $userId = (int)$this->request->getPost('user_id');

            if (!$userId) {
                return $this->respond(['status' => false, 'message' => 'Parameter tidak lengkap'], 400);
            }

            $db = \Config\Database::connect();
            $now = date('Y-m-d H:i:s');
            $time = date('H:i');

            // Find active attendance for today
            $today = date('Y-m-d');
            $record = $db->table('ci_timesheet')
                ->where('employee_id', $userId)
                ->where('attendance_date', $today)
                ->orderBy('time_attendance_id', 'DESC')
                ->get()
                ->getRow();

            if (!$record) {
                return $this->respond(['status' => false, 'message' => 'Anda belum melakukan absen masuk hari ini.'], 404);
            }

            if ($record->clock_out != '' && $record->clock_out != NULL) {
                return $this->respond(['status' => false, 'message' => 'Anda sudah melakukan absen pulang.'], 400);
            }

            $timesheetModel = new \App\Models\TimesheetModel();

            // Logic: Start Break if break_out is empty
            if (empty($record->break_out)) {
                $timesheetModel->update($record->time_attendance_id, [
                    'break_out' => $now
                ]);
                return $this->respond([
                    'status' => true,
                    'message' => "Selamat istirahat! Istirahat dimulai pukul $time."
                ], 200);
            }
            // End Break if break_in is empty
            else if (empty($record->break_in)) {
                $breakIn = $now;
                $breakOut = $record->break_out;

                $diff = strtotime($breakIn) - strtotime($breakOut);
                $totalRest = gmdate('H:i', max(0, $diff));

                $timesheetModel->update($record->time_attendance_id, [
                    'break_in' => $breakIn,
                    'total_rest' => $totalRest
                ]);

                return $this->respond([
                    'status' => true,
                    'message' => "Istirahat selesai pukul $time. Total istirahat: $totalRest."
                ], 200);
            } else {
                return $this->respond(['status' => false, 'message' => 'Anda sudah menyelesaikan istirahat hari ini.'], 400);
            }
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function clock_out()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        // Clear anything in the buffer
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        try {
            $userId = (int)$this->request->getPost('user_id');

            if (!$userId) {
                return $this->respond(['status' => false, 'message' => 'Parameter tidak lengkap'], 400);
            }

            $db = \Config\Database::connect();
            $now = date('Y-m-d H:i:s');
            $time = date('H:i');

            // Find the most recent open record (Empty clock_out) within last 24 hours
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $record = $db->table('ci_timesheet')
                ->where('employee_id', $userId)
                ->where("(clock_out = '' OR clock_out IS NULL)")
                ->where("attendance_date >=", $yesterday)
                ->orderBy('time_attendance_id', 'DESC')
                ->get()
                ->getRow();

            if (!$record) {
                return $this->respond(['status' => false, 'message' => 'Tidak ada rekaman absen masuk yang aktif.'], 404);
            }

            // Calculate total rest time
            $totalRestSeconds = 0;
            $breakOut = $record->break_out;
            $breakIn = $record->break_in;
            $earlyLeaving = '00:00';

            // Get Shift Info to check if it's early leaving
            $staffDetails = $db->table('ci_erp_users_details')->where('user_id', $userId)->get()->getRow();
            if ($staffDetails && $staffDetails->office_shift_id) {
                $shift = $db->table('ci_office_shifts')->where('office_shift_id', $staffDetails->office_shift_id)->get()->getRow();
                if ($shift) {
                    $dayName = strtolower(date('l'));
                    $outField = "{$dayName}_out_time";
                    $shiftOutTime = $shift->$outField ?? $shift->monday_out_time;

                    $currentTimeOnly = date('H:i');
                    if ($currentTimeOnly < $shiftOutTime) {
                        $earlyDiff = strtotime($shiftOutTime) - strtotime($currentTimeOnly);
                        $earlyLeaving = gmdate('H:i', max(0, $earlyDiff));
                    }
                }
            }

            $updateData = [
                'clock_out' => $now,
                'clock_out_ip_address' => $this->request->getIPAddress(),
                'clock_out_latitude' => '1',
                'clock_out_longitude' => '1',
                'early_leaving' => $earlyLeaving
            ];

            if (!empty($breakOut)) {
                if (empty($breakIn)) {
                    // Auto-close break if forgotten
                    $breakIn = $now;
                    $totalRestSeconds = strtotime($breakIn) - strtotime($breakOut);
                    $updateData['break_in'] = $breakIn;
                    $updateData['total_rest'] = gmdate('H:i', max(0, $totalRestSeconds));
                } else {
                    $totalRestSeconds = strtotime($breakIn) - strtotime($breakOut);
                }
            }

            // Calculate net working hours (Total - Rest)
            $clockInTs = strtotime($record->clock_in);
            $clockOutTs = strtotime($now);
            $totalDurationSeconds = $clockOutTs - $clockInTs;
            $netWorkSeconds = max(0, $totalDurationSeconds - $totalRestSeconds);
            $totalWork = gmdate('H:i', $netWorkSeconds);

            $updateData['total_work'] = $totalWork;

            $timesheetModel = new \App\Models\TimesheetModel();
            $timesheetModel->update($record->time_attendance_id, $updateData);

            // Cek & buat pengajuan lembur otomatis jika di luar jam operasional (Perlu ACC Admin)
            auto_check_overtime_from_attendance($userId, $record->attendance_date, $record->clock_in, $now);

            // SEND PUSH NOTIFICATION
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $userId)->get()->getResultArray();
            if (!empty($tokens)) {
                $fcmTokens = array_column($tokens, 'fcm_token');
                $title = "Absensi Berhasil";
                $body = "Telah pulang pukul $time. Total kerja: $totalWork jam.";
                self::send_push($fcmTokens, $title, $body, ['type' => 'attendance_out']);
            }

            return $this->respond([
                'status' => true,
                'message' => "Berhasil absen pulang pada pukul $time. Total kerja: $totalWork jam."
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function get_employees()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        try {
            $db = \Config\Database::connect();
            $company_id = $this->request->getGet('company_id') ?? 2;
            $limit = $this->request->getGet('limit') ?? 50;
            $offset = $this->request->getGet('offset') ?? 0;

            // Count total staff
            $sql_total = "SELECT COUNT(*) as total 
                          FROM ci_erp_users 
                          WHERE user_type = 'staff' 
                          AND is_active = 1 
                          AND company_id = ?";
            $total_count = $db->query($sql_total, [$company_id])->getRow()->total;

            // Get staff list
            $sql = "SELECT 
                        u.user_id, u.first_name, u.last_name, u.email, u.profile_photo,
                        r.role_name,
                        d.department_name,
                        dg.designation_name
                    FROM ci_erp_users u
                    LEFT JOIN ci_staff_roles r ON u.user_role_id = r.role_id
                    LEFT JOIN ci_erp_users_details ud ON u.user_id = ud.user_id
                    LEFT JOIN ci_departments d ON ud.department_id = d.department_id
                    LEFT JOIN ci_designations dg ON ud.designation_id = dg.designation_id
                    WHERE u.user_type = 'staff' 
                    AND u.is_active = 1
                    AND u.company_id = ?
                    ORDER BY u.first_name ASC
                    LIMIT ? OFFSET ?";

            $employees = $db->query($sql, [$company_id, (int)$limit, (int)$offset])->getResultArray();

            return $this->respond([
                'status' => true,
                'total_count' => (int)$total_count,
                'data' => $employees
            ], 200);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => false,
                'message' => 'DB Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function get_employee_detail()
    {
        if (ob_get_length()) {
            ob_end_clean();
        }

        try {
            helper(['timehr', 'url']);
            $user_id = $this->request->getPost('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $usersModel = new \App\Models\UsersModel();
            $staffDetailsModel = new \App\Models\StaffdetailsModel();
            $rolesModel = new \App\Models\RolesModel();
            $departmentModel = new \App\Models\DepartmentModel();
            $designationModel = new \App\Models\DesignationModel();
            $shiftModel = new \App\Models\ShiftModel();
            $contractModel = new \App\Models\ContractModel();
            $experienceModel = new \App\Models\ExperienceModel();
            $educationModel = new \App\Models\EducationModel();
            $userDocumentsModel = new \App\Models\UserdocumentsModel();
            $constantsModel = new \App\Models\ConstantsModel();

            $user = $usersModel->where('user_id', $user_id)->first();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $details = $staffDetailsModel->where('user_id', $user_id)->first();

            // Format Basic Info
            $data = [
                'status' => true,
                'user_info' => [
                    'user_id' => $user['user_id'],
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name'],
                    'full_name' => trim($user['first_name'] . ' ' . $user['last_name']),
                    'email' => $user['email'],
                    'username' => $user['username'],
                    'profile_photo' => staff_profile_photo($user['user_id']),
                    'gender' => $user['gender'] == 1 ? 'Laki-laki' : 'Perempuan',
                    'contact_number' => $user['contact_number'],
                    'address_1' => $user['address_1'],
                    'address_2' => $user['address_2'],
                    'city' => $user['city'],
                    'state' => $user['state'],
                    'zipcode' => $user['zipcode'],
                    'is_active' => $user['is_active'],
                ],
            ];

            // Role
            $role = $rolesModel->find($user['user_role_id']);
            $data['user_info']['role_name'] = $role['role_name'] ?? '--';

            // Initialize default blocks to avoid Flutter issues if missing
            $data['employment'] = [
                'employee_id' => '--',
                'department_name' => '--',
                'designation_name' => '--',
                'shift_name' => '--',
                'date_of_joining' => '--',
                'manager' => '--',
                'basic_salary' => 0.0,
                'hourly_rate' => 0.0,
                'salay_type' => 'None',
                'worklog' => 0,
                'worklog_active' => 0,
                'status_work' => 0,
                'role_description' => '',
            ];

            $data['personal'] = [
                'date_of_birth' => '',
                'marital_status' => '--',
                'religion' => '--',
                'blood_group' => '--',
            ];

            $data['bank_account'] = [
                'account_title' => '',
                'account_number' => '',
                'bank_name' => '',
                'iban' => '',
                'swift_code' => '',
                'bank_branch' => '',
            ];

            // Employment & Personal Details
            if ($details) {
                $dept = $departmentModel->find($details['department_id']);
                $desig = $designationModel->find($details['designation_id']);
                $shift = $shiftModel->find($details['office_shift_id']);

                // Religion
                $religion = $constantsModel->where('type', 'religion')->where('constants_id', $details['religion_id'])->first();

                // Manager (Dept Head)
                $manager = null;
                if ($dept && !empty($dept['department_head'])) {
                    $mgr_user = $usersModel->find($dept['department_head']);
                    if ($mgr_user) {
                        $manager = trim($mgr_user['first_name'] . ' ' . $mgr_user['last_name']);
                        $data['user_info']['manager_id'] = $mgr_user['user_id'];
                    }
                }

                $data['user_info']['gender_raw'] = $user['gender'];

                $data['employment'] = [
                    'employee_id' => $details['employee_id'],
                    'department_id' => $details['department_id'],
                    'department_name' => $dept['department_name'] ?? '--',
                    'designation_id' => $details['designation_id'],
                    'designation_name' => $desig['designation_name'] ?? '--',
                    'office_shift_id' => $details['office_shift_id'],
                    'shift_name' => $shift['shift_name'] ?? '--',
                    'date_of_joining' => $details['date_of_joining'],
                    'contract_date' => $details['date_of_joining'],
                    'contract_end' => $details['date_of_leaving'],
                    'leave_categories' => $details['leave_categories'],
                    'manager' => $manager ?? '--',
                    'basic_salary' => (float)$details['basic_salary'],
                    'hourly_rate' => (float)$details['hourly_rate'],
                    'salay_type' => $details['salay_type'] == 1 ? 'Per Month' : 'None',
                    'worklog' => $details['worklog'],
                    'worklog_active' => (int)$details['worklog_active'],
                    'status_work' => (int)$details['status_work'],
                    'role_description' => $details['role_description'],
                ];

                $data['personal'] = [
                    'date_of_birth' => $details['date_of_birth'],
                    'marital_status' => $details['marital_status'],
                    'religion_id' => $details['religion_id'],
                    'religion' => $religion['category_name'] ?? '--',
                    'blood_group' => $details['blood_group'],
                ];

                // Bank Account Info
                $data['bank_account'] = [
                    'account_title' => $details['account_title'],
                    'account_number' => $details['account_number'],
                    'bank_name' => $details['bank_name'],
                    'iban' => $details['iban'],
                    'swift_code' => $details['swift_code'],
                    'bank_branch' => $details['bank_branch'],
                ];
            }

            // Salary Options (Allowances, Commissions, etc.)
            $salary_options = $contractModel->where('user_id', $user_id)->findAll();
            $data['salary_options'] = [
                'allowances' => [],
                'commissions' => [],
                'statutory' => [],
                'other_payments' => [],
            ];
            foreach ($salary_options as $option) {
                $item = [
                    'id' => $option['contract_option_id'],
                    'title' => $option['option_title'],
                    'amount' => (float)$option['contract_amount'],
                    'month_year' => $option['month_year'],
                    'is_fixed' => $option['is_fixed'] == 1 ? 'Fixed' : 'Percentage',
                ];
                if ($option['salay_type'] == 'allowances') $data['salary_options']['allowances'][] = $item;
                elseif ($option['salay_type'] == 'commissions') $data['salary_options']['commissions'][] = $item;
                elseif ($option['salay_type'] == 'statutory') $data['salary_options']['statutory'][] = $item;
                elseif ($option['salay_type'] == 'other_payments') $data['salary_options']['other_payments'][] = $item;
            }

            // Experience
            $data['experience'] = $experienceModel->where('user_id', $user_id)->orderBy('experience_id', 'DESC')->findAll();

            // Education
            $data['education'] = $educationModel->where('user_id', $user_id)->orderBy('education_id', 'DESC')->findAll();

            // Documents
            $documents = $userDocumentsModel->where('user_id', $user_id)->findAll();
            $data['documents'] = [];
            foreach ($documents as $doc) {
                $data['documents'][] = [
                    'id' => $doc['document_id'],
                    'name' => $doc['document_name'],
                    'type' => $doc['document_type'],
                    'file' => $doc['document_file'] ? base_url('uploads/documents/' . $doc['document_file']) : '',
                    'file_name' => $doc['document_file'] ?? '',
                ];
            }

            return $this->respond($data);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_employee()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        try {
            $user_id = $this->request->getPost('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $db = \Config\Database::connect();
            $db->transStart();

            // Soft delete: set is_active to 0
            $db->table('ci_erp_users')
                ->where('user_id', $user_id)
                ->update(['is_active' => 0]);

            $db->transComplete();

            if ($db->transStatus() === FALSE) {
                return $this->respond(['status' => false, 'message' => 'Gagal menghapus karyawan'], 500);
            }

            return $this->respond([
                'status' => true,
                'message' => 'Karyawan berhasil dinonaktifkan'
            ], 200);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => false,
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    // List Management Methods
    public function add_experience()
    {
        $db = \Config\Database::connect();
        $data = [
            'user_id' => $this->request->getPost('user_id'),
            'company_name' => $this->request->getPost('company_name'),
            'from_year' => $this->request->getPost('from_year'),
            'to_year' => $this->request->getPost('to_year'),
            'post' => $this->request->getPost('post'),
            'description' => $this->request->getPost('description'),
            'created_at' => date('Y-m-d H:i:s')
        ];
        if ($db->table('ci_erp_users_experience')->insert($data)) {
            return $this->respond(['status' => true, 'message' => 'Experience added'], 200);
        }
        return $this->respond(['status' => false, 'message' => 'Failed to add experience'], 500);
    }

    public function delete_experience()
    {
        $db = \Config\Database::connect();
        $id = $this->request->getPost('experience_id');
        if ($db->table('ci_erp_users_experience')->where('experience_id', $id)->delete()) {
            return $this->respond(['status' => true, 'message' => 'Experience deleted'], 200);
        }
        return $this->respond(['status' => false, 'message' => 'Failed to delete experience'], 500);
    }

    public function add_education()
    {
        $db = \Config\Database::connect();
        $data = [
            'user_id' => $this->request->getPost('user_id'),
            'school_university' => $this->request->getPost('school_university'),
            'education_level' => $this->request->getPost('education_level'),
            'from_year' => $this->request->getPost('from_year'),
            'to_year' => $this->request->getPost('to_year'),
            'language' => $this->request->getPost('language') ?? '',
            'description' => $this->request->getPost('description') ?? '',
            'created_at' => date('Y-m-d H:i:s')
        ];
        if ($db->table('ci_erp_users_education')->insert($data)) {
            return $this->respond(['status' => true, 'message' => 'Education added'], 200);
        }
        return $this->respond(['status' => false, 'message' => 'Failed to add education'], 500);
    }

    public function delete_education()
    {
        $db = \Config\Database::connect();
        $id = $this->request->getPost('education_id');
        if ($db->table('ci_erp_users_education')->where('education_id', $id)->delete()) {
            return $this->respond(['status' => true, 'message' => 'Education deleted'], 200);
        }
        return $this->respond(['status' => false, 'message' => 'Failed to delete education'], 500);
    }

    public function add_user_document()
    {
        $user_id = $this->request->getPost('user_id');
        $file = $this->request->getFile('document_file');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $newName = $file->getRandomName();
            $file->move(FCPATH . 'uploads/documents/', $newName);

            $db = \Config\Database::connect();
            $data = [
                'user_id' => $user_id,
                'document_name' => $this->request->getPost('document_name'),
                'document_type' => $this->request->getPost('document_type'),
                'document_file' => $newName,
                'created_at' => date('Y-m-d H:i:s')
            ];
            if ($db->table('ci_erp_users_documents')->insert($data)) {
                return $this->respond(['status' => true, 'message' => 'Document uploaded'], 200);
            }
        }
        return $this->respond(['status' => false, 'message' => 'Failed to upload document'], 500);
    }

    public function delete_user_document()
    {
        $db = \Config\Database::connect();
        $id = $this->request->getPost('document_id');
        $doc = $db->table('ci_erp_users_documents')->where('document_id', $id)->get()->getRow();
        if ($doc) {
            @unlink(FCPATH . 'uploads/documents/' . $doc->document_file);
            if ($db->table('ci_erp_users_documents')->where('document_id', $id)->delete()) {
                return $this->respond(['status' => true, 'message' => 'Document deleted'], 200);
            }
        }
        return $this->respond(['status' => false, 'message' => 'Failed to delete document'], 500);
    }

    public function get_employee_form_data()
    {
        try {
            $user_id = $this->request->getPost('user_id'); // super admin or company id
            $db = \Config\Database::connect();

            // Generate Employee ID
            $employee_id = rand(100000, 999999);

            // Get Roles
            $roles = $db->table('ci_staff_roles')->select('role_id, role_name')->get()->getResultArray();

            // Get Departments 
            $departments = $db->table('ci_departments')->select('department_id, department_name')->get()->getResultArray();

            // Get Designations
            $designations = $db->table('ci_designations')->select('designation_id, designation_name')->get()->getResultArray();

            // Get Office Shifts
            $office_shifts = $db->table('ci_office_shifts')->select('office_shift_id, shift_name')->get()->getResultArray();

            $data = [
                'status' => true,
                'generated_employee_id' => $employee_id,
                'roles' => $roles,
                'departments' => $departments,
                'designations' => $designations,
                'office_shifts' => $office_shifts
            ];

            return $this->respond($data);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function add_employee()
    {
        try {
            $db = \Config\Database::connect();

            $company_id = $this->request->getPost('company_id'); // Get from current user info
            if (!$company_id) {
                // Determine company from provided user_id
                $creator_id = $this->request->getPost('user_id');
                $creator = $db->table('ci_erp_users')->where('user_id', $creator_id)->get()->getRowArray();
                if ($creator) {
                    $company_id = ($creator['user_type'] == 'company') ? $creator['user_id'] : $creator['company_id'];
                }
            }

            $first_name = $this->request->getPost('first_name', FILTER_SANITIZE_STRING);
            $last_name = $this->request->getPost('last_name', FILTER_SANITIZE_STRING);
            $email = $this->request->getPost('email', FILTER_SANITIZE_STRING);
            $username = $this->request->getPost('username', FILTER_SANITIZE_STRING);
            $password = $this->request->getPost('password', FILTER_SANITIZE_STRING);
            $contact_number = $this->request->getPost('contact_number', FILTER_SANITIZE_STRING);
            $gender = $this->request->getPost('gender', FILTER_SANITIZE_STRING); // 1 = Male, 2 = Female
            $role_id = $this->request->getPost('role', FILTER_SANITIZE_STRING);

            $employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
            $status_work = $this->request->getPost('status_work', FILTER_SANITIZE_STRING);
            $office_shift_id = $this->request->getPost('office_shift_id', FILTER_SANITIZE_STRING);
            $department_id = $this->request->getPost('department_id', FILTER_SANITIZE_STRING);
            $designation_id = $this->request->getPost('designation_id', FILTER_SANITIZE_STRING);
            $basic_salary = $this->request->getPost('basic_salary', FILTER_SANITIZE_STRING);
            $hourly_rate = $this->request->getPost('hourly_rate', FILTER_SANITIZE_STRING);
            $salay_type = $this->request->getPost('salay_type', FILTER_SANITIZE_STRING);
            $worklog = $this->request->getPost('worklog', FILTER_SANITIZE_NUMBER_INT) ?? 0;
            $worklog_active = $this->request->getPost('worklog_active') == '1' ? 1 : 0;

            // Check email and username unique
            $checkEmail = $db->table('ci_erp_users')->where('email', $email)->countAllResults();
            if ($checkEmail > 0) return $this->respond(['status' => false, 'message' => 'Email already exists.'], 400);

            $checkUsername = $db->table('ci_erp_users')->where('username', $username)->countAllResults();
            if ($checkUsername > 0) return $this->respond(['status' => false, 'message' => 'Username already exists.'], 400);

            // Handle Profile Picture
            $fileName = 'default.jpg';
            $file = $this->request->getFile('file');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $fileName = $file->getRandomName();
                $file->move(FCPATH . 'uploads/users/', $fileName);
                $image = \Config\Services::image();
                $image->withFile(FCPATH . 'uploads/users/' . $fileName)
                    ->fit(100, 100, 'center')
                    ->save(FCPATH . 'uploads/users/thumb/' . $fileName);
            }

            // Add user
            $options = array('cost' => 12);
            $password_hash = password_hash($password, PASSWORD_BCRYPT, $options);

            $company_info = $db->table('ci_erp_users')->where('user_id', $company_id)->get()->getRowArray();
            $company_name = $company_info['company_name'] ?? '';

            $userData = [
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'user_type' => 'staff',
                'username' => $username,
                'password' => $password_hash,
                'contact_number' => $contact_number,
                'country' => 0,
                'user_role_id' => $role_id,
                'gender' => $gender,
                'profile_photo' => $fileName,
                'company_id' => $company_id,
                'company_name' => $company_name,
                'is_active' => 1,
                'created_at' => date('d-m-Y h:i:s')
            ];

            $db->table('ci_erp_users')->insert($userData);
            $inserted_user_id = $db->insertID();

            // Add staff details
            $detailsData = [
                'user_id' => $inserted_user_id,
                'employee_id' => $employee_id,
                'department_id' => $department_id,
                'designation_id' => $designation_id,
                'office_shift_id' => $office_shift_id,
                'status_work' => $status_work,
                'date_of_joining' => date('d-m-Y'),
                'basic_salary' => $basic_salary,
                'hourly_rate' => $hourly_rate,
                'salay_type' => $salay_type,
                'worklog' => $worklog,
                'worklog_active' => $worklog_active,
                'worklog_active_since' => $worklog_active == 1 ? date('Y-m-d') : null,
                'created_at' => date('d-m-Y h:i:s')
            ];

            $db->table('ci_erp_users_details')->insert($detailsData);

            return $this->respond(['status' => true, 'message' => 'Karyawan berhasil ditambahkan.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }

    public function get_todos()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $date    = $this->request->getVar('date'); // Format: YYYY-MM-DD (tanggal dari date picker)

            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);

            // Base builder for stats and data
            $base_builder = $db->table('ci_todo_items')
                ->where('user_id', $user_id)
                ->where('yeeted_at', null);

            // Get stats for the dashboard (always calculated based on all active todos)
            $total_count = (clone $base_builder)->countAllResults();
            $completed_count = (clone $base_builder)->where('is_done', 1)->countAllResults();
            $pending_count = $total_count - $completed_count;
            $completed_today_count = (clone $base_builder)
                ->where('is_done', 1)
                ->where('DATE(done_at)', date('Y-m-d'))
                ->countAllResults();

            // Select data
            $builder = $db->table('ci_todo_items')
                ->select('todo_item_id, user_id, description, description as item_name, is_done, is_done as status, is_recurring, created_at, done_at as completed_at, priority')
                ->where('user_id', $user_id)
                ->where('yeeted_at', null);

            if ($date) {
                // Filter for Worklog: completed at specific date
                $builder->where('is_done', 1)
                    ->where('DATE(done_at)', $date)
                    ->orderBy('done_at', 'DESC');
            } else {
                // Default for Todo List Page
                $builder->orderBy('is_done', 'ASC')
                    ->orderBy('todo_item_id', 'DESC');
            }

            $todos = $builder->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data'   => $todos,
                'total_count' => $total_count,
                'completed_count' => $completed_count,
                'pending_count' => $pending_count,
                'completed_today_count' => $completed_today_count,
                'date'   => $date ?? null,
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }

    public function get_jobdesks()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $f_designation_id = $this->request->getVar('designation_id'); // Optional filter

            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);
            
            // Access Control
            if (!$this->check_mobile_resource($user_id, 'mobile_jobdesk_view')) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to view Job Desk items.'], 403);
            }

            // Get user info and company_id
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            // Automatically filter by user's designation if not provided
            if (!$f_designation_id || $f_designation_id == 0) {
                $userDetails = $db->table('ci_erp_users_details')
                    ->where('user_id', $user_id)
                    ->get()->getRowArray();
                if ($userDetails) {
                    $f_designation_id = $userDetails['designation_id'];
                }
            }

            // Get all designations for this company
            $designations = $db->table('ci_designations')
                ->select('designation_id, designation_name')
                ->where('company_id', $company_id)
                ->get()->getResultArray();

            // Count events per designation
            $counts = $db->table('ci_events')
                ->select('designation_id, count(*) as total')
                ->where('company_id', $company_id)
                ->groupBy('designation_id')
                ->get()->getResultArray();
            
            $count_map = [];
            foreach ($counts as $c) {
                $count_map[$c['designation_id']] = $c['total'];
            }

            // Enhance designations with count
            foreach ($designations as &$d) {
                $d['total_count'] = $count_map[$d['designation_id']] ?? 0;
            }

            // Get actual jobdesks
            $builder = $db->table('ci_events')
                ->select('event_id, event_title as item_name, event_note as item_note, event_color as item_color, designation_id')
                ->where('company_id', $company_id);

            if ($f_designation_id && $f_designation_id != 0) {
                $builder->where('designation_id', $f_designation_id);
            }

            $jobdesks = $builder->orderBy('event_id', 'DESC')->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data'   => $jobdesks,
                'designations' => $designations
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function save_jobdesk()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $title = $this->request->getPost('title');
            $note = $this->request->getPost('note');
            $color = $this->request->getPost('color');
            $designation_id = $this->request->getPost('designation_id');

            if (!$user_id || !$title || !$designation_id) {
                return $this->respond(['status' => false, 'message' => 'Missing required fields (user_id, title, designation_id).'], 400);
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);

            // Access Control
            if (!$this->check_mobile_resource($user_id, 'mobile_jobdesk_add')) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to add Job Desk items.'], 403);
            }

            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $data = [
                'company_id'     => $company_id,
                'event_title'    => $title,
                'event_note'     => $note,
                'event_color'    => $color ?: '#673AB7', // Default purple
                'designation_id' => $designation_id,
                'event_date'     => date('Y-m-d'),
                'event_time'     => date('H:i:s'),
                'created_at'     => date('Y-m-d H:i:s')
            ];

            $db->table('ci_events')->insert($data);
            
            return $this->respond([
                'status' => true,
                'message' => 'Job Desk successfully saved.'
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_jobdesk()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $jobdesk_id = $this->request->getPost('jobdesk_id');

            if (!$user_id || !$jobdesk_id) {
                return $this->respond(['status' => false, 'message' => 'Missing required fields (user_id, jobdesk_id).'], 400);
            }

            // Access Control
            if (!$this->check_mobile_resource($user_id, 'mobile_jobdesk_delete')) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to delete Job Desk items.'], 403);
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            // Verify ownership
            $check = $db->table('ci_events')->where(['event_id' => $jobdesk_id, 'company_id' => $company_id])->countAllResults();
            if ($check == 0) {
                return $this->respond(['status' => false, 'message' => 'Job desk not found or access denied.'], 404);
            }

            $db->table('ci_events')->where('event_id', $jobdesk_id)->delete();
            
            return $this->respond(['status' => true, 'message' => 'Job Desk successfully deleted.'], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function add_todo_mobile()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id'); // assignee ID
            $logged_in_user_id = $this->request->getPost('logged_in_user_id') ?: $user_id; // requester ID
            $description = $this->request->getPost('description', FILTER_SANITIZE_STRING);

            if (!$user_id || !$description) return $this->respond(['status' => false, 'message' => 'User ID and Description are required.'], 400);

            // Access Control: check if requester has permission to add Todo items
            if (!$this->check_mobile_resource($logged_in_user_id, 'mobile_todo_add')) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to add Todo items.'], 403);
            }

            // If assigning task to someone else, check if requester has permission to manage team todos
            if ($user_id != $logged_in_user_id) {
                if (!$this->check_mobile_resource($logged_in_user_id, 'mobile_todo_team')) {
                    return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to add Todo items for other team members.'], 403);
                }
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $data = [
                'company_id'  => $company_id,
                'user_id'     => $user_id,
                'description' => $description,
                'is_done'     => 0,
                'created_at'  => date('Y-m-d H:i:s'),
                'is_recurring' => 0
            ];

            $db->table('ci_todo_items')->insert($data);
            $todo_id = $db->insertID();

            // SEND PUSH NOTIFICATION (Always send for now to verify)
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $user_id)->get()->getResultArray();
            if (!empty($tokens)) {
                $fcmTokens = array_column($tokens, 'fcm_token');
                $title = "Tugas To-Do Baru";
                $body = "Anda telah ditugaskan tugas baru: \"$description\"";
                self::send_push($fcmTokens, $title, $body, [
                    'type' => 'todo',
                    'todo_id' => (string)$todo_id
                ]);
            }

            return $this->respond(['status' => true, 'message' => 'Tugas berhasil ditambahkan.', 'todo_id' => $todo_id]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }

    public function toggle_todo()
    {
        try {
            $db = \Config\Database::connect();
            $todo_id = $this->request->getPost('todo_item_id');

            if (!$todo_id) return $this->respond(['status' => false, 'message' => 'Todo Item ID is required.'], 400);

            $todo = $db->table('ci_todo_items')->where('todo_item_id', $todo_id)->get()->getRowArray();
            if (!$todo) return $this->respond(['status' => false, 'message' => 'Todo item not found.'], 404);

            $new_status = $todo['is_done'] == 1 ? 0 : 1;
            $update_data = ['is_done' => $new_status];
            if ($new_status == 1) {
                $update_data['done_at'] = date('Y-m-d H:i:s');
                $update_data['completed_at'] = date('Y-m-d H:i:s'); // Keep synced if column exists
            } else {
                $update_data['done_at'] = null;
                $update_data['completed_at'] = null;
            }
            $db->table('ci_todo_items')->where('todo_item_id', $todo_id)->update($update_data);

            return $this->respond(['status' => true, 'message' => 'Status tugas berhasil diperbarui.', 'is_done' => $new_status]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }

    public function delete_todo_mobile()
    {
        try {
            $db = \Config\Database::connect();
            $todo_id = $this->request->getPost('todo_item_id');
            $user_id = $this->request->getPost('user_id');

            if (!$todo_id || !$user_id) return $this->respond(['status' => false, 'message' => 'Todo Item ID and User ID are required.'], 400);

            // Access Control
            if (!$this->check_mobile_resource($user_id, 'mobile_todo_delete')) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to delete Todo items.'], 403);
            }

            $db->table('ci_todo_items')->where('todo_item_id', $todo_id)->update(['yeeted_at' => date('Y-m-d H:i:s')]);

            return $this->respond(['status' => true, 'message' => 'Tugas berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }

    public function edit_todo_mobile()
    {
        try {
            $db = \Config\Database::connect();
            $todo_id = $this->request->getPost('todo_item_id');
            $new_user_id = $this->request->getPost('user_id'); // Handle reassignment
            $logged_in_user_id = $this->request->getPost('logged_in_user_id');
            $description = $this->request->getPost('description'); // Removed deprecated FILTER

            if (!$todo_id) {
                return $this->respond(['status' => false, 'message' => 'Todo Item ID is required.'], 400);
            }

            $todo = $db->table('ci_todo_items')->where('todo_item_id', $todo_id)->get()->getRowArray();
            if (!$todo) return $this->respond(['status' => false, 'message' => 'Todo item not found.'], 404);

            // Access Control: check if requester has permission to edit/reassign
            if ($logged_in_user_id) {
                $is_editing_others = ($todo['user_id'] != $logged_in_user_id);
                $is_reassigning_to_others = ($new_user_id && $new_user_id != $logged_in_user_id);
                if ($is_editing_others || $is_reassigning_to_others) {
                    if (!$this->check_mobile_resource($logged_in_user_id, 'mobile_todo_team')) {
                        return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to edit/reassign team member todos.'], 403);
                    }
                }
            }

            $update_data = [];
            if ($description !== null) {
                $update_data['description'] = $description;
            }
            if ($new_user_id) {
                $update_data['user_id'] = $new_user_id;
            }
            $priority = $this->request->getPost('priority');
            if ($priority !== null) {
                $update_data['priority'] = $priority;
            }

            if (empty($update_data)) {
                return $this->respond(['status' => true, 'message' => 'Tidak ada perubahan.']);
            }

            $db->table('ci_todo_items')
                ->where('todo_item_id', $todo_id)
                ->update($update_data);

            // SEND PUSH NOTIFICATION (Notify the current assignee)
            $notif_user_id = $new_user_id ?: $todo['user_id'];
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $notif_user_id)->get()->getResultArray();
            if (!empty($tokens)) {
                $fcmTokens = array_column($tokens, 'fcm_token');
                $title = ($new_user_id && $new_user_id != $todo['user_id']) ? "Pindahan Tugas Baru" : "Tugas To-Do Diperbarui";
                $actual_description = $description ?: $todo['description'];
                $body = "Tugas: \"$actual_description\"";
                self::send_push($fcmTokens, $title, $body, [
                    'type' => 'todo',
                    'todo_id' => (string)$todo_id
                ]);
            }

            return $this->respond(['status' => true, 'message' => 'Tugas berhasil diperbarui.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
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

    public function get_worklog_stats()
    {
        $user_id = $this->request->getGet('user_id');
        $month = $this->request->getGet('month') ?? date('m');
        $year = $this->request->getGet('year') ?? date('Y');

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        // Count total items of estimates for this user this month
        $completed = (int)($db->table('ci_estimates')
            ->select('COUNT(ci_estimates_items.estimate_item_id) as total_items')
            ->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
            ->where('ci_estimates.client_id', $user_id)
            ->where('MONTH(ci_estimates.estimate_date)', (int)$month)
            ->where('YEAR(ci_estimates.estimate_date)', (int)$year)
            ->get()->getRowArray()['total_items'] ?? 0);

        // Get target from user details
        $target_query = $db->table('ci_erp_users_details')
            ->select('worklog')
            ->where('user_id', $user_id)
            ->get()->getRowArray();
        $target = (int)($target_query['worklog'] ?? 0);

        $month_names = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember'
        ];

        $ina_month = $month_names[str_pad($month, 2, '0', STR_PAD_LEFT)] ?? date('F', mktime(0, 0, 0, $month, 1));

        return $this->respond([
            'status' => true,
            'data' => [
                'completed' => $completed,
                'target' => $target,
                'month_name' => $ina_month,
                'year' => $year
            ]
        ]);
    }

    public function get_worklog_list()
    {
        $user_id = $this->request->getGet('user_id');
        $page = $this->request->getGet('page') ?? 1;
        $limit = $this->request->getGet('limit') ?? 10;
        $month = $this->request->getGet('month');
        $year = $this->request->getGet('year');
        $offset = ($page - 1) * $limit;

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        $builder = $db->table('ci_estimates')
            ->select('estimate_id, estimate_number, estimate_date, created_at')
            ->where('client_id', $user_id);

        if ($month) $builder->where('MONTH(estimate_date)', (int)$month);
        if ($year) $builder->where('YEAR(estimate_date)', (int)$year);

        $list = $builder->orderBy('estimate_date', 'DESC')
            ->orderBy('estimate_id', 'DESC')
            ->limit($limit, $offset)
            ->get()->getResultArray();

        // Get total count for pagination with same filters
        $count_builder = $db->table('ci_estimates')->where('client_id', $user_id);
        if ($month) $count_builder->where('MONTH(estimate_date)', (int)$month);
        if ($year) $count_builder->where('YEAR(estimate_date)', (int)$year);
        $total = $count_builder->countAllResults();

        // For each estimate, get count of items
        foreach ($list as &$item) {
            $item['item_count'] = $db->table('ci_estimates_items')
                ->where('estimate_id', $item['estimate_id'])
                ->countAllResults();
        }

        return $this->respond([
            'status' => true,
            'data' => $list,
            'pagination' => [
                'total' => $total,
                'page' => (int)$page,
                'limit' => (int)$limit,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
    }

    public function get_worklog_details()
    {
        $estimate_id = $this->request->getGet('estimate_id');
        if (!$estimate_id) {
            return $this->respond(['status' => false, 'message' => 'Estimate ID is required'], 400);
        }

        $db = \Config\Database::connect();

        $estimate = $db->table('ci_estimates')
            ->where('estimate_id', $estimate_id)
            ->get()->getRowArray();

        if (!$estimate) {
            return $this->respond(['status' => false, 'message' => 'Worklog not found'], 404);
        }

        $items = $db->table('ci_estimates_items')
            ->where('estimate_id', $estimate_id)
            ->get()->getResultArray();

        return $this->respond([
            'status' => true,
            'data' => [
                'estimate' => $estimate,
                'items' => $items
            ]
        ]);
    }

    public function get_job_desk_list()
    {
        $designation_id = $this->request->getGet('designation_id');
        if (!$designation_id) {
            return $this->respond(['status' => false, 'message' => 'Designation ID is required'], 400);
        }

        $db = \Config\Database::connect();
        $job_desks = $db->table('ci_events')
            ->where('designation_id', $designation_id)
            ->get()->getResultArray();

        return $this->respond([
            'status' => true,
            'data' => $job_desks
        ]);
    }

    public function save_worklog()
    {
        $user_id = $this->request->getPost('user_id');
        $estimate_id = $this->request->getPost('estimate_id'); // Optional for update
        $date = $this->request->getPost('date'); // Format YYYY-MM-DD
        $items = $this->request->getPost('items'); // JSON Array of strings

        if (!$user_id || !$date || empty($items)) {
            return $this->respond(['status' => false, 'message' => 'Missing required fields'], 400);
        }

        $items = is_array($items) ? $items : json_decode($items, true);

        $db = \Config\Database::connect();

        // 1. Check one log per day (excluding current record if update)
        $builder = $db->table('ci_estimates')
            ->where('client_id', $user_id)
            ->where('estimate_date', $date);

        if ($estimate_id) {
            $builder->where('estimate_id !=', $estimate_id);
        }

        $exists = $builder->countAllResults();

        if ($exists > 0) {
            return $this->respond(['status' => false, 'message' => 'Anda sudah membuat Work Log untuk tanggal ini.'], 400);
        }

        // 2. Get User Info for company_id
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'User not found'], 404);
        }

        $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user_id;

        // 3. Generate Estimate Number: WLOG-YYYYMMDD-USERID
        $number = "WLOG-" . date('Ymd', strtotime($date)) . "-" . $user_id;

        $db->transStart();

        if ($estimate_id) {
            // Check ownership
            $check = $db->table('ci_estimates')->where(['estimate_id' => $estimate_id, 'client_id' => $user_id])->countAllResults();
            if ($check == 0) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized'], 403);
            }

            // Update
            $db->table('ci_estimates')->where('estimate_id', $estimate_id)->update([
                'estimate_date' => $date,
                'estimate_number' => $number // Update number too if date changed
            ]);

            // Re-sync items: delete old ones and insert new ones
            $db->table('ci_estimates_items')->where('estimate_id', $estimate_id)->delete();
        } else {
            // Insert
            $data = [
                'estimate_number' => $number,
                'company_id'      => $company_id,
                'client_id'       => $user_id,
                'estimate_date'   => $date,
                'created_at'      => date('Y-m-d H:i:s')
            ];
            $db->table('ci_estimates')->insert($data);
            $estimate_id = $db->insertID();
        }

        foreach ($items as $iname) {
            if (trim($iname) != '') {
                $item_data = [
                    'estimate_id' => $estimate_id,
                    'item_name'   => $iname,
                    'created_at'  => date('Y-m-d H:i:s')
                ];
                $db->table('ci_estimates_items')->insert($item_data);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === FALSE) {
            return $this->respond(['status' => false, 'message' => 'Gagal menyimpan data'], 500);
        }

        return $this->respond([
            'status' => true,
            'message' => $estimate_id && $this->request->getPost('estimate_id') ? 'Work Log berhasil diperbarui' : 'Work Log berhasil disimpan',
            'estimate_id' => $estimate_id
        ]);
    }

    public function delete_worklog()
    {
        $estimate_id = $this->request->getPost('estimate_id');
        if (!$estimate_id) {
            return $this->respond(['status' => false, 'message' => 'Estimate ID is required'], 400);
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $db->table('ci_estimates_items')->where('estimate_id', $estimate_id)->delete();
        $db->table('ci_estimates')->where('estimate_id', $estimate_id)->delete();
        $db->transComplete();

        if ($db->transStatus() === FALSE) {
            return $this->respond(['status' => false, 'message' => 'Gagal menghapus data'], 500);
        }

        return $this->respond(['status' => true, 'message' => 'Work Log berhasil dihapus']);
    }
    public function get_payroll_staff_list()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            $user_id = $this->request->getVar('user_id');
            if (!$this->check_mobile_resource($user_id, 'mobile_payroll_enable') || !$this->check_mobile_resource($user_id, 'mobile_payroll_add')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk memproses payroll.'], 403);
            }
            $db = \Config\Database::connect();
            $user_id = $this->request->getGet('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $creator = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$creator) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $company_id = ($creator['user_type'] == 'company') ? $creator['user_id'] : $creator['company_id'];

            $staff = $db->table('ci_erp_users')
                ->select('ci_erp_users.user_id, ci_erp_users.first_name, ci_erp_users.last_name')
                ->where('ci_erp_users.company_id', $company_id)
                ->where('ci_erp_users.user_type', 'staff')
                ->where('ci_erp_users.is_active', 1)
                ->get()
                ->getResultArray();

            $data = [];
            foreach ($staff as $s) {
                $data[] = [
                    'user_id' => $s['user_id'],
                    'full_name' => $s['first_name'] . ' ' . $s['last_name']
                ];
            }

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_payroll_accounts()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            $user_id = $this->request->getVar('user_id');
            if (!$this->check_mobile_resource($user_id, 'mobile_payroll_enable') || !$this->check_mobile_resource($user_id, 'mobile_payroll_add')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk memproses payroll.'], 403);
            }
            $db = \Config\Database::connect();
            $user_id = $this->request->getGet('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $creator = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$creator) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $company_id = ($creator['user_type'] == 'company') ? $creator['user_id'] : $creator['company_id'];

            $accounts = $db->table('ci_finance_accounts')
                ->where('company_id', $company_id)
                ->get()
                ->getResultArray();

            return $this->respond(['status' => true, 'data' => $accounts]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_payroll_preview()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            $staff_id = $this->request->getGet('staff_id');
            $salary_month = $this->request->getGet('salary_month'); // YYYY-MM

            if (!$staff_id || !$salary_month) {
                return $this->respond(['status' => false, 'message' => 'Staff ID and Month are required'], 400);
            }

            $preview = $this->get_payroll_preview_internal($staff_id, $salary_month);
            if (!$preview['status']) {
                return $this->respond(['status' => false, 'message' => 'Failed to load preview'], 500);
            }

            return $this->respond(['status' => true, 'breakdown' => $preview['breakdown']]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function execute_payroll_payment()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            helper(['timehr', 'url', 'finance', 'main']);
            $db = \Config\Database::connect();
            $staff_id = $this->request->getPost('staff_id');
            $salary_month = $this->request->getPost('salary_month');
            $account_id = $this->request->getPost('account_id');
            $creator_id = $this->request->getPost('user_id');
            $comments = $this->request->getPost('comments');

            // Fetch Creator Info for Company ID
            $creator = $db->table('ci_erp_users')->where('user_id', $creator_id)->get()->getRowArray();
            if (!$creator) {
                return $this->respond(['status' => false, 'message' => 'User ID pengirim tidak valid'], 400);
            }
            $target_company_id = $creator['company_id'];

            $preview_response = $this->get_payroll_preview_internal($staff_id, $salary_month);
            if (!$preview_response['status']) {
                return $this->respond(['status' => false, 'message' => 'Gagal menghitung gaji'], 400);
            }
            $preview = $preview_response['breakdown'];
            $net_salary = $preview['net_salary'];

            // Fetch Staff Details for Flip & WA
            $user_info = $db->table('ci_erp_users')->where('user_id', $staff_id)->get()->getRowArray();
            $details = $db->table('ci_erp_users_details')->where('user_id', $staff_id)->get()->getRowArray();

            if (!$user_info || !$details) {
                return $this->respond(['status' => false, 'message' => 'Detail karyawan tidak ditemukan'], 404);
            }

            // --------------------------------------------------------
            // FLIP INTEGRATION
            // --------------------------------------------------------
            $FlipService = new \App\Libraries\FlipService();
            $bank_code = $FlipService->getBankCode($details['bank_name']);

            if (!$bank_code) {
                return $this->respond(['status' => false, 'message' => 'Bank tidak dikenali Flip: ' . $details['bank_name']], 400);
            }

            $account_number = preg_replace('/[^0-9]/', '', $details['account_number']);
            $remark = 'Gaji ' . $salary_month;

            $flipResponse = $FlipService->createDisbursement($bank_code, $account_number, $net_salary, $remark);

            if (!$flipResponse || !isset($flipResponse->id)) {
                $msg = 'Gagal koneksi ke Flip.';
                if (isset($flipResponse->errors)) {
                    $msg .= ' ' . json_encode($flipResponse->errors);
                }
                return $this->respond(['status' => false, 'message' => $msg], 500);
            }
            $flip_transaction_id = $flipResponse->id;

            // --- DATA SAVING ---
            // Standardize company_id: admin 152 in company 2 should save as 2
            $final_company_id = ($creator['user_role_id'] == 0 && $creator['company_id'] != 0) ? $creator['company_id'] : $target_company_id;

            $data = [
                'payslip_key'                => uencode(rand(100000, 999999)),
                'company_id'                 => $final_company_id,
                'staff_id'                   => $staff_id,
                'salary_month'               => $salary_month,
                'wages_type'                 => 1,
                'payslip_type'               => 'full_monthly',
                'basic_salary'               => $preview['basic_salary'],
                'total_allowances'           => array_reduce($preview['allowances'], fn($carry, $item) => $carry + $item['amount'], 0),
                'total_commissions'          => array_reduce($preview['commissions'], fn($carry, $item) => $carry + $item['amount'], 0),
                'total_statutory_deductions' => array_reduce($preview['statutory_deductions'], fn($carry, $item) => $carry + $item['amount'], 0),
                'total_other_payments'       => array_reduce($preview['other_payments'], fn($carry, $item) => $carry + $item['amount'], 0),
                'net_salary'                 => $net_salary,
                'payment_method'             => 1, // matches old records
                'pay_comments'               => $comments . " [Flip ID: $flip_transaction_id]",
                'is_payment'                 => 1,
                'year_to_date'               => date('d-m-Y'), // added for consistency
                'is_advance_salary_deduct'   => ($preview['advance_salary_deduct'] > 0) ? 1 : 0,
                'advance_salary_amount'      => $preview['advance_salary_deduct'],
                'is_loan_deduct'             => ($preview['loan_deduct'] > 0) ? 1 : 0,
                'loan_amount'                => $preview['loan_deduct'],
                'status'                     => 0, // matches old records
                'account_id'                 => 22, // matches old records
                'created_at'                 => date('d-m-Y') // matches old records
            ];
            $db->table('ci_payslips')->insert($data);
            $payslip_id = $db->insertID();

            // Insert Details
            foreach ($preview['allowances'] as $a) {
                $db->table('ci_payslip_allowances')->insert([
                    'payslip_id' => $payslip_id,
                    'staff_id' => $staff_id,
                    'salary_month' => $salary_month,
                    'pay_title' => $a['title'],
                    'pay_amount' => $a['amount'],
                    'is_taxable' => 0,
                    'is_fixed' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
            foreach ($preview['commissions'] as $c) {
                $db->table('ci_payslip_commissions')->insert([
                    'payslip_id' => $payslip_id,
                    'staff_id' => $staff_id,
                    'salary_month' => $salary_month,
                    'pay_title' => $c['title'],
                    'pay_amount' => $c['amount'],
                    'is_taxable' => 0,
                    'is_fixed' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
            foreach ($preview['statutory_deductions'] as $s) {
                $db->table('ci_payslip_statutory_deductions')->insert([
                    'payslip_id' => $payslip_id,
                    'staff_id' => $staff_id,
                    'salary_month' => $salary_month,
                    'pay_title' => $s['title'],
                    'pay_amount' => $s['amount'],
                    'is_fixed' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }

            // -----------------------------------------------------------
            // WHATSAPP NOTIFICATION
            // -----------------------------------------------------------
            try {
                $staff_phone = $user_info['contact_number'] ?? '';
                if (!empty($staff_phone)) {
                    $staff_name = $user_info['first_name'] ?? 'Karyawan';
                    $wa_message  = "Halo *" . $staff_name . "*,\n\n";
                    $wa_message .= "Info pembayaran gaji bulan *" . $salary_month . "* telah berhasil dibuat dan dikirim.\n\n";
                    $wa_message .= "Bank Tujuan: " . $details['bank_name'] . "\n";
                    $wa_message .= "No. Ref: " . $flip_transaction_id . "\n\n";
                    $wa_message .= "Mohon cek rekening Anda. Terima kasih!";

                    $this->sendWablasMessage($staff_phone, $wa_message);

                    // Kirim PDF bukti pembayaran
                    $documentUrl = base_url('payroll/pdf/' . uencode($payslip_id));
                    $this->sendWablasDocument($staff_phone, $documentUrl);
                }
            } catch (\Throwable $e) {
                log_message('error', 'Mobile WA Failed: ' . $e->getMessage());
            }

            return $this->respond(['status' => true, 'message' => 'Payment processed successfully via Flip', 'payslip_id' => $payslip_id, 'flip_id' => $flip_transaction_id]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function get_payroll_preview_internal($staff_id, $salary_month)
    {
        try {
            helper(['timehr', 'finance']);
            $db = \Config\Database::connect();

            $user_info = $db->table('ci_erp_users')->where('user_id', $staff_id)->get()->getRowArray();
            $details = $db->table('ci_erp_users_details')->where('user_id', $staff_id)->get()->getRowArray();

            if (!$user_info || !$details) {
                return ['status' => false];
            }

            $ContractModel = new \App\Models\ContractModel();
            $AdvanceSalaryModel = new \App\Models\AdvancesalaryModel();
            $OptionalDeductionsModel = new \App\Models\EmployeeOptionalDeductionsModel();

            $basic_salary = $details['basic_salary'];
            $allowances = $ContractModel->where(['user_id' => $staff_id, 'salay_type' => 'allowances'])->findAll();
            $commissions = $ContractModel->where(['user_id' => $staff_id, 'salay_type' => 'commissions'])->findAll();
            $others = $ContractModel->where(['user_id' => $staff_id, 'salay_type' => 'other_payments'])->findAll();
            $statutory = $ContractModel->where(['user_id' => $staff_id, 'salay_type' => 'statutory'])->findAll();

            // [Office Shift & Attendance & Uang Makan & Potongan Absensi]
            $UANG_MAKAN_PER_HARI = 20000;
            $POTONGAN_PER_HARI_ALPHA = 70000;

            $meal_month_start = $salary_month . '-01';
            $meal_month_end   = date('Y-m-t', strtotime($meal_month_start));

            $day_field_map = [
                'Monday'    => ['monday_in_time', 'monday_out_time'],
                'Tuesday'   => ['tuesday_in_time', 'tuesday_out_time'],
                'Wednesday' => ['wednesday_in_time', 'wednesday_out_time'],
                'Thursday'  => ['thursday_in_time', 'thursday_out_time'],
                'Friday'    => ['friday_in_time', 'friday_out_time'],
                'Saturday'  => ['saturday_in_time', 'saturday_out_time'],
                'Sunday'    => ['sunday_in_time', 'sunday_out_time'],
            ];

            // 1. Get holidays
            $holidays = $db->table('ci_holidays')
                ->where('company_id', $user_info['company_id'])
                ->where('is_publish', 1)
                ->where('start_date <=', $meal_month_end)
                ->where('end_date >=', $meal_month_start)
                ->get()->getResultArray();
            $holiday_dates = [];
            foreach ($holidays as $h) {
                $h_period = new \DatePeriod(
                    new \DateTime($h['start_date']),
                    new \DateInterval('P1D'),
                    (new \DateTime($h['end_date']))->modify('+1 day')
                );
                foreach ($h_period as $h_dt) {
                    $holiday_dates[] = $h_dt->format('Y-m-d');
                }
            }

            // 2. Fetch office shift details
            $office_shift_id = $details['office_shift_id'] ?? null;
            $hari_kerja_wajib = 0;
            $hari_hadir = 0;
            $potongan_absensi_total = 0;
            $jadwal_per_tanggal = [];

            if (!empty($office_shift_id)) {
                $shift_row = $db->table('ci_office_shifts')
                    ->where('office_shift_id', $office_shift_id)
                    ->get()->getRowArray();

                if ($shift_row) {
                    $period = new \DatePeriod(
                        new \DateTime($meal_month_start),
                        new \DateInterval('P1D'),
                        (new \DateTime($meal_month_end))->modify('+1 day')
                    );
                    foreach ($period as $dt) {
                        $day_name = $dt->format('l');
                        [$in_field, $out_field] = $day_field_map[$day_name];
                        if (!empty($shift_row[$in_field]) && !empty($shift_row[$out_field])) {
                            $date_str = $dt->format('Y-m-d');
                            if (in_array($date_str, $holiday_dates)) {
                                continue;
                            }
                            $hari_kerja_wajib++;
                            $jadwal_per_tanggal[$date_str] = true;
                        }
                    }

                    // 3. Count days present matching scheduled dates
                    $att_rows = $db->table('ci_timesheet')
                        ->where('employee_id', $staff_id)
                        ->where('attendance_date >=', $meal_month_start)
                        ->where('attendance_date <=', $meal_month_end)
                        ->get()->getResultArray();

                    $present_dates = [];
                    foreach ($att_rows as $att) {
                        $tgl = $att['attendance_date'];
                        if (isset($jadwal_per_tanggal[$tgl])) {
                            if (!empty($att['clock_in']) || !empty($att['clock_out'])) {
                                $hari_hadir++;
                                $present_dates[] = $tgl;
                            }
                        }
                    }

                    if ($hari_kerja_wajib > 0) {
                        $hari_tidak_masuk = max(0, $hari_kerja_wajib - $hari_hadir);
                        $potongan_absensi_total = $hari_tidak_masuk * $POTONGAN_PER_HARI_ALPHA;
                    }
                }
            }

            $total_uang_makan = $hari_hadir * $UANG_MAKAN_PER_HARI;

            $total_allowance = 0;
            foreach ($allowances as $a) $total_allowance += $a['contract_amount'];
            $total_allowance += $total_uang_makan;

            $total_commission = 0;
            foreach ($commissions as $c) $total_commission += $c['contract_amount'];

            $total_others = 0;
            foreach ($others as $o) $total_others += $o['contract_amount'];

            $total_statutory = 0;
            foreach ($statutory as $s) $total_statutory += $s['contract_amount'];

            // Advance Salary Deductions
            $deduct_salary = 0;
            $advance_salary_check = $AdvanceSalaryModel->where(['employee_id' => $staff_id, 'status' => 1, 'salary_type' => 'advance'])->first();
            if ($advance_salary_check && $advance_salary_check['advance_amount'] != $advance_salary_check['total_paid']) {
                $re_amount = $advance_salary_check['advance_amount'] - $advance_salary_check['total_paid'];
                $deduct_salary = ($advance_salary_check['one_time_deduct'] == 1) ? $re_amount : min($advance_salary_check['monthly_installment'], $re_amount);
            }

            // Loan Deductions
            $lo_deduct_salary = 0;
            $loan_salary_check = $AdvanceSalaryModel->where(['employee_id' => $staff_id, 'status' => 1, 'salary_type' => 'loan'])->first();
            if ($loan_salary_check && $loan_salary_check['advance_amount'] != $loan_salary_check['total_paid']) {
                $lo_re_amount = $loan_salary_check['advance_amount'] - $loan_salary_check['total_paid'];
                $lo_deduct_salary = ($loan_salary_check['one_time_deduct'] == 1) ? $lo_re_amount : min($loan_salary_check['monthly_installment'], $lo_re_amount);
            }

            $optional_deductions = $OptionalDeductionsModel->where(['user_id' => $staff_id, 'month' => $salary_month])->findAll();
            $total_optional = 0;
            foreach ($optional_deductions as $od) $total_optional += $od['contract_amount'];

            $net_salary = ($basic_salary + $total_allowance + $total_commission + $total_others) - ($total_statutory + $deduct_salary + $lo_deduct_salary + $total_optional + $potongan_absensi_total);

            $breakdown = [
                'basic_salary' => $basic_salary,
                'allowances' => array_merge(array_map(fn($a) => ['title' => $a['option_title'], 'amount' => $a['contract_amount']], $allowances), [['title' => "Uang Makan ($hari_hadir hari)", 'amount' => $total_uang_makan]]),
                'commissions' => array_map(fn($c) => ['title' => $c['option_title'], 'amount' => $c['contract_amount']], $commissions),
                'other_payments' => array_map(fn($o) => ['title' => $o['option_title'], 'amount' => $o['contract_amount']], $others),
                'statutory_deductions' => array_map(fn($s) => ['title' => $s['option_title'], 'amount' => $s['contract_amount']], $statutory),
                'optional_deductions' => array_map(fn($od) => ['title' => $od['option_title'], 'amount' => $od['contract_amount']], $optional_deductions),
                'advance_salary_deduct' => $deduct_salary,
                'loan_deduct' => $lo_deduct_salary,
                'potongan_absensi' => $potongan_absensi_total,
                'net_salary' => $net_salary
            ];

            return ['status' => true, 'breakdown' => $breakdown];
        } catch (\Throwable $e) {
            return ['status' => false];
        }
    }
    public function get_payroll_history()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            $user_id = $this->request->getVar('user_id');
            if (!$this->check_mobile_resource($user_id, 'mobile_payroll_enable') || !$this->check_mobile_resource($user_id, 'mobile_payroll_view')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk melihat riwayat payroll.'], 403);
            }
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');

            // Get User Info
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found: ' . $user_id], 404);
            }

            $query = $db->table('ci_payslips p')
                ->select('p.*, u.first_name, u.last_name, u.profile_photo, u.email')
                ->join('ci_erp_users u', 'p.staff_id = u.user_id');

            // Broad Admin Check
            if ($user['user_type'] == 'super_user' || $user['user_role_id'] == 0) {
                // If super_user, they might need to see records with company_id 0 or their own company_id
                $query->groupStart()
                    ->where('p.company_id', $user['company_id'])
                    ->orWhere('p.company_id', 0)
                    ->orWhere('p.company_id', null)
                    ->groupEnd();
            } else {
                $query->where('p.staff_id', $user_id);
            }

            $history = $query->orderBy('p.payslip_id', 'DESC')
                ->get()
                ->getResultArray();

            return $this->respond(['status' => true, 'data' => $history]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_payslip_details()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            $user_id = $this->request->getVar('user_id');
            if (!$this->check_mobile_resource($user_id, 'mobile_payroll_enable') || !$this->check_mobile_resource($user_id, 'mobile_payroll_view')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk melihat rincian slip gaji.'], 403);
            }
            $db = \Config\Database::connect();
            $payslip_id = $this->request->getVar('payslip_id');

            $payslip = $db->table('ci_payslips')->where('payslip_id', $payslip_id)->get()->getRowArray();
            if (!$payslip) {
                return $this->respond(['status' => false, 'message' => 'Payslip not found'], 404);
            }

            $allowances = $db->table('ci_payslip_allowances')->where('payslip_id', $payslip_id)->get()->getResultArray();
            $commissions = $db->table('ci_payslip_commissions')->where('payslip_id', $payslip_id)->get()->getResultArray();
            $statutory_deductions = $db->table('ci_payslip_statutory_deductions')->where('payslip_id', $payslip_id)->get()->getResultArray();
            $other_payments = $db->table('ci_payslip_other_payments')->where('payslip_id', $payslip_id)->get()->getResultArray();

            $data = [
                'payslip' => $payslip,
                'allowances' => array_map(fn($a) => ['allowance_label' => $a['pay_title'], 'allowance_amount' => $a['pay_amount']], $allowances),
                'commissions' => array_map(fn($c) => ['commission_label' => $c['pay_title'], 'commission_amount' => $c['pay_amount']], $commissions),
                'statutory_deductions' => array_map(fn($s) => ['statutory_deduction_label' => $s['pay_title'], 'statutory_deduction_amount' => $s['pay_amount']], $statutory_deductions),
                'other_payments' => array_map(fn($o) => ['other_payment_label' => $o['pay_title'], 'other_payment_amount' => $o['pay_amount']], $other_payments),
            ];

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_rent_plans()
    {
        try {
            $user_id = $this->request->getGet('user_id');
            $status_filter = $this->request->getGet('status') ?? 'all';
            $search = $this->request->getGet('search');
            $limit = $this->request->getGet('limit') ?? 10;
            $offset = $this->request->getGet('offset') ?? 0;

            $db = \Config\Database::connect();

            // Check user type for data isolation
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $is_customer = ($user && $user['user_type'] === 'customer');

            $builder = $db->table('ci_rentals r');
            $builder->select('r.*, u.first_name, u.last_name');
            $builder->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left');

            // Data Isolation: If customer, only show their own rentals
            if ($is_customer) {
                $builder->where('r.renter_id', $user_id);
            }

            if ($status_filter !== 'all') {
                $builder->where('r.status', $status_filter);
            }

            if ($search) {
                $builder->groupStart()
                    ->like('r.invoice_number', $search)
                    ->orLike('r.nama_pribadi', $search)
                    ->orLike('r.nama_perusahaan', $search)
                    ->orLike('u.first_name', $search)
                    ->orLike('u.last_name', $search)
                    ->groupEnd();
            }

            // Clone to count total before pagination
            $total_count = $builder->countAllResults(false);

            $builder->orderBy('r.rental_id', 'DESC');
            $list = $builder->get((int)$limit, (int)$offset)->getResultArray();

            foreach ($list as &$rental) {
                $rental_id = $rental['rental_id'];
                $tanggal_sewa = !empty($rental['invoice_date']) ? $rental['invoice_date'] : date('Y-m-d');
                $lama_sewa = (int)($rental['lama_sewa'] ?? 0);

                if ($lama_sewa <= 0 && !empty($rental['invoice_due_date'])) {
                    $d1 = new \DateTime($tanggal_sewa);
                    $d2 = new \DateTime($rental['invoice_due_date']);
                    $lama_sewa = max(1, (int)$d1->diff($d2)->days);
                }

                $total_harga = 0;
                $items = $db->table('ci_rental_items')->where('rental_id', $rental_id)->get()->getResultArray();
                foreach ($items as $it) {
                    if (!empty($it['total_price']) && $it['total_price'] > 0) {
                        $total_harga += (int)$it['total_price'];
                    } elseif (!empty($it['unit_price']) && $it['unit_price'] > 0) {
                        $total_harga += ($it['unit_price'] * ($it['quantity'] ?? 1) * $lama_sewa);
                    }
                }

                // Fallback to ci_invoices
                if ($total_harga <= 0) {
                    $inv = $db->table('ci_invoices')->where('rental_id', $rental_id)->get()->getRowArray();
                    if ($inv && !empty($inv['grand_total'])) $total_harga = (int)$inv['grand_total'];
                }

                // Secondary Fallback: Calculation from ci_rentals columns
                if ($total_harga <= 0) {
                    $total_harga = (int)($rental['harga_harian'] ?? 0) * (int)($rental['total_laptop'] ?? 1) * $lama_sewa;
                }

                $biaya_kirim = (int)($rental['biaya_kirim'] ?? 0);
                $admin_fee = ($total_harga % 10000 === 7000 || $total_harga % 1000 === 700) ? 0 : 7000;
                $rental['grand_total'] = $total_harga + $biaya_kirim + $admin_fee;
            }

            // Calculate stats with data isolation
            $total_masuk_q = $db->table('ci_rentals');
            $new_q = $db->table('ci_rentals')->where('status', 'new');
            $pending_q = $db->table('ci_rentals')->where('status', 'pending');
            $masalah_q = $db->table('ci_rentals')->where('status', 'masalah');
            $completed_q = $db->table('ci_rentals')->where('status', 'completed');

            if ($is_customer) {
                $total_masuk_q->where('renter_id', $user_id);
                $new_q->where('renter_id', $user_id);
                $pending_q->where('renter_id', $user_id);
                $masalah_q->where('renter_id', $user_id);
                $completed_q->where('renter_id', $user_id);
            }

            $stats = [
                'total_masuk' => $total_masuk_q->countAllResults(),
                'new' => $new_q->countAllResults(),
                'pending' => $pending_q->countAllResults(),
                'masalah' => $masalah_q->countAllResults(),
                'completed' => $completed_q->countAllResults(),
            ];

            return $this->respond([
                'status' => true,
                'data' => $list,
                'total_count' => $total_count,
                'stats' => $stats
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_order_history()
    {
        try {
            $user_id = $this->request->getGet('user_id');
            $filter = $this->request->getGet('filter') ?? 'all';
            
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $db = \Config\Database::connect();
            
            $builder = $db->table('ci_app_orders');
            $builder->where('user_id', $user_id);
            
            if ($filter !== 'all') {
                if ($filter == 'unpaid') {
                    $builder->where('payment_status', 'unpaid');
                } else if ($filter == 'waiting') {
                    // Assuming waiting means 'pending' order status and COD/paid
                    $builder->where('order_status', 'pending');
                    $builder->where('payment_status !=', 'unpaid');
                } else {
                    $builder->where('order_status', $filter);
                }
            }
            
            $builder->orderBy('created_at', 'DESC');
            $orders = $builder->get()->getResultArray();
            
            // Format order for flutter app
            foreach ($orders as &$order) {
                // Map columns to match flutter expectations
                $order['invoice_number'] = $order['order_number'];
                $order['status'] = $order['order_status'];
                $order['status_pembayaran'] = ($order['payment_status'] == 'unpaid' && $order['payment_method'] != 'COD') ? 'belum' : 'sudah';
                
                // Fetch items
                $items = $db->table('ci_app_order_items')->where('order_id', $order['id'])->get()->getResultArray();
                
                // Enhance items with image
                foreach ($items as &$item) {
                    $item['nama_laptop'] = $item['product_name'];
                    $item['image_url'] = null; // Default null
                    
                    // Try to get image from mas_laptop
                    $laptop = $db->table('mas_laptop')->where('kode_laptop', $item['product_id'])->orWhere('id', $item['product_id'])->get()->getRowArray();
                    if ($laptop && !empty($laptop['gambar'])) {
                        // Fix URL encoding for spaces and special characters
                        $imagePath = 'uploads/laptop/' . $laptop['gambar'];
                        $item['image_url'] = base_url(str_replace(' ', '%20', $imagePath));
                    } else {
                        // Try from ci_stock_products
                        $stock = $db->table('ci_stock_products')->where('product_sku', $item['product_id'])->orWhere('product_id', $item['product_id'])->get()->getRowArray();
                        if ($stock && !empty($stock['product_image'])) {
                            // Fix URL encoding for spaces and special characters
                            $imagePath = 'uploads/products/' . $stock['product_image'];
                            $item['image_url'] = base_url(str_replace(' ', '%20', $imagePath));
                        }
                    }
                    
                    // Add fallback image if still null
                    if (empty($item['image_url'])) {
                        $item['image_url'] = base_url('uploads/laptop/default-laptop.jpg');
                    }
                }
                
                $order['items'] = $items;
            }
            
            return $this->respond([
                'status' => true,
                'data' => $orders
            ]);
            
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_rent_plan_detail()
    {
        try {
            $rental_id = $this->request->getGet('rental_id');
            if (!$rental_id) {
                return $this->respond(['status' => false, 'message' => 'Rental ID is required'], 400);
            }

            $db = \Config\Database::connect();
            $rental = $db->table('ci_rentals r')
                ->select('r.*, u.first_name, u.last_name, u.email as renter_email, u.contact_number as renter_contact')
                ->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left')
                ->where('r.rental_id', $rental_id)
                ->get()->getRowArray();

            if (!$rental) {
                return $this->respond(['status' => false, 'message' => 'Rental not found'], 404);
            }

            // Fetch Laptop Info separately to avoid collation issues with JOIN
            if (!empty($rental['laptop_id'])) {
                $laptop = $db->table('mas_laptop')
                    ->where('kode_laptop', $rental['laptop_id'])
                    ->orWhere('id', $rental['laptop_id'])
                    ->get()->getRowArray();

                if ($laptop) {
                    $rental['nama_laptop'] = $laptop['nama_laptop'];
                    $rental['price_group'] = $laptop['price_group'];
                } else {
                    // Fallback to ci_erp_products
                    $product = $db->table('ci_erp_products')->where('product_id', $rental['laptop_id'])->get()->getRowArray();
                    if ($product) $rental['nama_laptop'] = $product['product_name'];
                    $rental['price_group'] = '';
                }
            } else {
                $rental['price_group'] = '';
            }

            // Format Addresses (with deduplication)
            $addr_ktp = [
                $rental['desa_ktp'] ?? '',
                $rental['kecamatan_ktp'] ?? '',
                $rental['kabupaten_ktp'] ?? '',
                $rental['provinsi_ktp'] ?? ''
            ];
            $rental['alamat_ktp_formatted'] = implode(', ', array_unique(array_filter(array_map('trim', $addr_ktp))));

            $addr_curr = [
                $rental['desa_current'] ?? '',
                $rental['kecamatan_current'] ?? '',
                $rental['kabupaten_current'] ?? '',
                $rental['provinsi_current'] ?? ''
            ];
            $rental['alamat_current_formatted'] = implode(', ', array_unique(array_filter(array_map('trim', $addr_curr))));

            // Calculate progress_day
            $tanggal_sewa = !empty($rental['invoice_date']) ? $rental['invoice_date'] : date('Y-m-d');
            $lama_sewa = (int)($rental['lama_sewa'] ?? 0);

            if ($lama_sewa <= 0 && !empty($rental['invoice_due_date'])) {
                $d1 = new \DateTime($tanggal_sewa);
                $d2 = new \DateTime($rental['invoice_due_date']);
                $lama_sewa = max(1, (int)$d1->diff($d2)->days);
            }

            // JOIN WITH TRACKING TABLE IF EXISTS
            $tracking = $db->table('ci_mobile_orders')->where('rental_id', $rental_id)->get()->getRowArray();
            $rental['tracking_status'] = $tracking['order_status'] ?? ($rental['status_pembayaran'] == 'belum' ? 'unpaid' : 'waiting');
            $rental['tracking_number'] = $tracking['tracking_number'] ?? null;
            $rental['courier_name'] = $tracking['courier_name'] ?? null;

            $tanggal_berakhir = date('Y-m-d', strtotime($tanggal_sewa . ' + ' . $lama_sewa . ' days'));
            $today = date('Y-m-d');

            $start = strtotime($tanggal_sewa);
            $end = strtotime($tanggal_berakhir);
            $now = strtotime($today);

            if ($now < $start) {
                $progress_day = 0;
            } elseif ($now > $end) {
                $progress_day = 100;
            } else {
                $total_days = ($end - $start) / (60 * 60 * 24);
                $elapsed_days = ($now - $start) / (60 * 60 * 24);
                $progress_day = $total_days > 0 ? ($elapsed_days / $total_days) * 100 : 0;
            }

            $rental['progress_day_calc'] = round($progress_day, 2);
            $rental['tanggal_berakhir'] = $tanggal_berakhir;

            // Calculate Total Biaya (Grand Total)
            $app_order = $db->table('ci_app_orders')->where('rental_id', $rental_id)->get()->getRowArray();
            if ($app_order) {
                $items = $db->table('ci_app_order_items')->where('order_id', $app_order['id'])->get()->getResultArray();
                // Map keys for visibility in mobile app calculation
                foreach ($items as &$it) {
                    $it['nama_laptop'] = $it['product_name'];
                    $it['total_price'] = $it['subtotal'];
                }
            } else {
                $items = $db->table('ci_rental_items')->where('rental_id', $rental_id)->get()->getResultArray();
            }
            
            $total_harga = 0;
            foreach ($items as $it) {
                if (!empty($it['total_price']) && $it['total_price'] > 0) {
                    $total_harga += (int)$it['total_price'];
                } elseif (!empty($it['unit_price']) && $it['unit_price'] > 0) {
                    $total_harga += ($it['unit_price'] * ($it['quantity'] ?? 1) * $lama_sewa);
                }
            }
            // Fallback to ci_invoices
            if ($total_harga <= 0) {
                $inv = $db->table('ci_invoices')->where('rental_id', $rental_id)->get()->getRowArray();
                if ($inv && !empty($inv['grand_total'])) $total_harga = (int)$inv['grand_total'];
            }
            // Secondary Fallback: Calculation from ci_rentals columns
            if ($total_harga <= 0) {
                $total_harga = (int)($rental['harga_harian'] ?? 0) * (int)($rental['total_laptop'] ?? 1) * $lama_sewa;
            }

            $biaya_kirim = (int)($rental['biaya_kirim'] ?? 0);
            $admin_fee = ($total_harga % 10000 === 7000 || $total_harga % 1000 === 700) ? 0 : 7000;
            $rental['grand_total'] = $total_harga + $biaya_kirim + $admin_fee;

            // Get Debt Info
            $debt = $db->table('ci_rental_debts')->where('rental_id', $rental_id)->get()->getRowArray();
            $installments = [];
            if ($debt) {
                $installments = $db->table('ci_debt_installments')
                    ->where('debt_id', $debt['debt_id'])
                    ->orderBy('installment_no', 'ASC')
                    ->get()->getResultArray();
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'rental' => $rental,
                    'debt' => $debt,
                    'installments' => $installments
                ]
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update_rent_plan_status()
    {
        try {
            $rental_id = $this->request->getPost('rental_id');
            $field = $this->request->getPost('field'); // status_pembayaran, status_denda, status_approve
            $value = $this->request->getPost('value');

            if (!$rental_id || !$field) {
                return $this->respond(['status' => false, 'message' => 'Missing required fields'], 400);
            }

            $allowed_fields = ['status_pembayaran', 'status_denda', 'status_approve', 'status'];
            if (!in_array($field, $allowed_fields)) {
                return $this->respond(['status' => false, 'message' => 'Invalid field'], 400);
            }

            $db = \Config\Database::connect();
            $updated = $db->table('ci_rentals')->where('rental_id', $rental_id)->update([
                $field => $value,
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            if ($updated) {
                // Sync laptop unit status
                $this->syncLaptopUnitStatus($rental_id);
                return $this->respond(['status' => true, 'message' => 'Status updated successfully']);
            } else {
                return $this->respond(['status' => false, 'message' => 'Failed to update status'], 500);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update_rent_plan_detail()
    {
        try {
            $db = \Config\Database::connect();
            $rentalModel = new \App\Models\RentalModel();

            $rental_id = $this->request->getPost('rental_id');
            $data_raw = $this->request->getPost('data');

            if (!$rental_id) {
                return $this->respond(['status' => false, 'message' => 'Missing rental_id'], 400);
            }

            $updateData = [];
            if ($data_raw) {
                $decoded = json_decode($data_raw, true);
                if ($decoded) {
                    // Mapping fields from Add Form to Database Columns
                    $mapping = [
                        'nama_lengkap' => 'nama_pribadi',
                        'nik' => 'nik_pribadi',
                        'whatsapp' => 'whatsapp',
                        'lama_sewa' => 'lama_sewa',
                        'notes' => 'notes',
                        'province_ktp_name' => 'provinsi_ktp',
                        'regency_ktp_name' => 'kabupaten_ktp',
                        'district_ktp_name' => 'kecamatan_ktp',
                        'village_ktp_name' => 'desa_ktp',
                        'province_current_name' => 'provinsi_current',
                        'regency_current_name' => 'kabupaten_current',
                        'district_current_name' => 'kecamatan_current',
                        'village_current_name' => 'desa_current',
                        'jenis_sewa' => 'jenis_sewa',
                        'nama_perusahaan' => 'nama_perusahaan',
                        'npwp' => 'npwp',
                        'tipe_pengiriman' => 'tipe_pengiriman',
                        'biaya_kirim' => 'biaya_kirim',
                        'invoice_date' => 'invoice_date',
                        'jaminan_ids' => 'jaminan_tambahan',
                        'emergency_contact_number' => 'emergency_contact_number'
                    ];

                    $allowed = $rentalModel->allowedFields;

                    foreach ($decoded as $key => $value) {
                        if (isset($mapping[$key])) {
                            $mappedKey = $mapping[$key];
                            if ($mappedKey == 'jaminan_tambahan') {
                                $updateData[$mappedKey] = is_array($value) ? json_encode($value) : $value;
                            } else {
                                $updateData[$mappedKey] = $value;
                            }
                        } elseif (in_array($key, $allowed)) {
                            // Also allow direct column names if sent AND allowed
                            $updateData[$key] = $value;
                        }
                    }

                    // Special handling for invoice_due_date calculation
                    if (isset($updateData['invoice_date']) && isset($updateData['lama_sewa'])) {
                        $updateData['invoice_due_date'] = date('Y-m-d', strtotime($updateData['invoice_date'] . ' + ' . $updateData['lama_sewa'] . ' days'));
                    }
                }
            }

            // Handle File Uploads (Same logic as store_rent_plan)
            $uploadPath = FCPATH . 'uploads/rentals/';
            $files = [
                'file_ktp' => $this->request->getFile('file_ktp'),
                'file_jaminan_1' => $this->request->getFile('file_jaminan_1'),
                'file_jaminan_2' => $this->request->getFile('file_jaminan_2'),
                'file_jaminan_3' => $this->request->getFile('file_jaminan_3'),
                'file_npwp' => $this->request->getFile('file_npwp'),
                'file_po' => $this->request->getFile('file_po'),
                'file_ktp_pimpinan' => $this->request->getFile('file_ktp_pimpinan'),
                'file_domisili_perusahaan' => $this->request->getFile('file_domisili_perusahaan'),
            ];

            foreach ($files as $key => $file) {
                if ($file && $file->isValid()) {
                    $newName = $file->getRandomName();
                    $file->move($uploadPath, $newName);

                    if ($key == 'file_jaminan_1') $updateData['foto_jaminan1'] = $newName;
                    elseif ($key == 'file_jaminan_2') $updateData['foto_jaminan2'] = $newName;
                    elseif ($key == 'file_jaminan_3') $updateData['foto_jaminan3'] = $newName;
                    elseif ($key == 'file_domisili_perusahaan') $updateData['domisili'] = $newName;
                    else $updateData[$key] = $newName;
                }
            }

            if (empty($updateData)) {
                return $this->respond(['status' => false, 'message' => 'No data to update'], 400);
            }

            // Get old barcode first
            $oldRental = $db->table('ci_rentals')->where('rental_id', $rental_id)->get()->getRowArray();
            $oldBarcode = $oldRental['barcode'] ?? null;

            $updateData['updated_at'] = date('Y-m-d H:i:s');
            $db->table('ci_rentals')->where('rental_id', $rental_id)->update($updateData);

            // Sync laptop unit status
            $this->syncLaptopUnitStatus($rental_id, $oldBarcode);

            // SINKRONISASI GDRIVE
            $this->syncRentalFilesToGDrive($rental_id, $updateData);

            return $this->respond(['status' => true, 'message' => 'Detail updated successfully']);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_rent_plan()
    {
        try {
            $rental_id = $this->request->getPost('rental_id');
            if (!$rental_id) {
                return $this->respond(['status' => false, 'message' => 'Missing rental_id'], 400);
            }

            $db = \Config\Database::connect();

            // 1. Get Debt Info to delete installments
            $debt = $db->table('ci_rental_debts')->where('rental_id', $rental_id)->get()->getRowArray();
            if ($debt) {
                $db->table('ci_debt_installments')->where('debt_id', $debt['debt_id'])->delete();
                $db->table('ci_rental_debts')->where('rental_id', $rental_id)->delete();
            }

            // Release laptop unit status
            $rental = $db->table('ci_rentals')->where('rental_id', $rental_id)->get()->getRowArray();
            if ($rental && !empty($rental['barcode'])) {
                $barcodes = array_filter(array_map('trim', explode(',', $rental['barcode'])));
                if (!empty($barcodes)) {
                    $activeRentals = $db->table('ci_rentals')
                        ->whereIn('status', ['confirmed', 'aktif', 'pengembalian'])
                        ->where('rental_id !=', $rental_id)
                        ->where('barcode IS NOT NULL')
                        ->where('barcode !=', '')
                        ->get()
                        ->getResultArray();
                    
                    $rentedBarcodes = [];
                    foreach ($activeRentals as $ar) {
                        $bList = array_filter(array_map('trim', explode(',', $ar['barcode'])));
                        foreach ($bList as $b) {
                            $rentedBarcodes[$b] = true;
                        }
                    }
                    
                    $toRelease = [];
                    foreach ($barcodes as $b) {
                        if (!isset($rentedBarcodes[$b])) {
                            $toRelease[] = $b;
                        }
                    }
                    if (!empty($toRelease)) {
                        $db->table('ci_laptop_units')
                            ->whereIn('barcode', $toRelease)
                            ->update(['status' => 'Tersedia']);
                    }
                }
            }

            // 2. Delete Items
            $db->table('ci_rental_items')->where('rental_id', $rental_id)->delete();

            // 3. Delete Invoices
            $db->table('ci_invoices')->where('rental_id', $rental_id)->delete();

            // 4. Delete Main Record
            $deleted = $db->table('ci_rentals')->where('rental_id', $rental_id)->delete();

            if ($deleted) {
                return $this->respond(['status' => true, 'message' => 'Rental deleted successfully']);
            } else {
                return $this->respond(['status' => false, 'message' => 'Failed to delete rental or data not found'], 404);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function sendWablasMessage($phone, $message)
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 2) != '62') {
            $phone = '62' . ltrim($phone, '0');
        }

        // Load config from bot_config.json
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
            log_message('error', 'Wablas: Token is empty');
            return false;
        }

        $curl = curl_init();
        $curl_opts = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'phone' => $phone,
                'message' => $message
            ]),
            CURLOPT_HTTPHEADER => ["Authorization: $token"],
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 15
        ];
        if (defined('CURL_IPRESOLVE_V4')) {
            $curl_opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }
        curl_setopt_array($curl, $curl_opts);

        $result = curl_exec($curl);
        curl_close($curl);
        return $result;
    }

    private function sendWablasDocument($phone, $documentUrl)
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 2) != '62') {
            $phone = '62' . ltrim($phone, '0');
        }

        // Load config from bot_config.json
        $configPath = FCPATH . '../../bot/bot_config.json';
        $cfg = [];
        if (file_exists($configPath)) {
            $content = file_get_contents($configPath);
            $cfg = json_decode($content, true) ?: [];
        }

        $token = trim($cfg['wablas_token'] ?? '');
        $baseUrl = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        $url = $baseUrl . '/api/send-document';

        if (empty($token)) {
            log_message('error', 'Wablas: Token is empty');
            return false;
        }

        $curl = curl_init();
        $curl_opts = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'phone' => $phone,
                'document' => $documentUrl
            ]),
            CURLOPT_HTTPHEADER => ["Authorization: $token"],
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 15
        ];
        if (defined('CURL_IPRESOLVE_V4')) {
            $curl_opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }
        curl_setopt_array($curl, $curl_opts);

        $result = curl_exec($curl);
        curl_close($curl);
        return $result;
    }

    public function get_customer_dashboard()
    {
        try {
            $user_id = $this->request->getGet('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $rental_offset = (int)($this->request->getGet('rental_offset') ?? 0);
            $purchase_offset = (int)($this->request->getGet('purchase_offset') ?? 0);
            $limit = 10;
            $is_initial = ($rental_offset == 0 && $purchase_offset == 0);

            $db = \Config\Database::connect();

            $data = [];

            if ($is_initial) {
                // 1. Stats
                $active_rentals = $db->table('ci_rentals')
                    ->where('renter_id', $user_id)
                    ->where('status', 'confirmed')
                    ->countAllResults();

                $total_invoice = $db->table('ci_rentals')
                    ->where('renter_id', $user_id)
                    ->countAllResults();

                // Sum paid/unpaid from ci_invoices linked to user's rentals
                $rentals = $db->table('ci_rentals')
                    ->select('rental_id')
                    ->where('renter_id', $user_id)
                    ->get()->getResultArray();

                $rental_ids = array_column($rentals, 'rental_id');

                $total_paid = 0;
                $total_unpaid = 0;

                if (!empty($rental_ids)) {
                    $paid_res = $db->table('ci_invoices')
                        ->selectSum('grand_total')
                        ->whereIn('rental_id', $rental_ids)
                        ->where('status', 1)
                        ->get()->getRowArray();
                    $total_paid = (int)($paid_res['grand_total'] ?? 0);

                    $unpaid_res = $db->table('ci_invoices')
                        ->selectSum('grand_total')
                        ->whereIn('rental_id', $rental_ids)
                        ->where('status', 0)
                        ->get()->getRowArray();
                    $total_unpaid = (int)($unpaid_res['grand_total'] ?? 0);
                }

                $data['stats'] = [
                    'active_rentals' => $active_rentals,
                    'total_paid' => $total_paid,
                    'total_unpaid' => $total_unpaid,
                    'total_invoice' => $total_invoice,
                ];

                // 2. Rental History
                $history = $db->table('ci_rentals r')
                    ->select('r.rental_id, r.invoice_number, r.status, r.invoice_date, r.invoice_due_date, r.laptop_id')
                    ->where('r.renter_id', $user_id)
                    ->orderBy('r.rental_id', 'DESC')
                    ->limit(5)
                    ->get()->getResultArray();

                foreach ($history as &$h) {
                    if (!empty($h['laptop_id'])) {
                        $laptop = $db->table('mas_laptop')
                            ->where('kode_laptop', $h['laptop_id'])
                            ->orWhere('id', $h['laptop_id'])
                            ->get()->getRowArray();
                        $h['nama_laptop'] = $laptop['nama_laptop'] ?? 'Laptop';
                    } else {
                        $h['nama_laptop'] = '-';
                    }
                }
                $data['rental_history'] = $history;

                // 4. Contact Help
                $data['contact'] = [
                    'company_name' => 'PT. ISKOM SARANA NUSANTARA',
                    'address' => 'Jl. Bukti No 29 B, Kp. Makasar, Jakarta Timur',
                    'whatsapp' => '628123456789'
                ];
            }

            // 3. Products Available (Rental)
            $products_query = $db->table('mas_laptop')->orderBy('id', 'DESC');
            $rental_products = $products_query->get($limit, $rental_offset)->getResultArray();
            
            // Map default rental price
            foreach ($rental_products as &$rp) {
                $rp['harga_sewa_ke_1'] = 100000;
                $rp['is_purchase'] = false;
            }
            $data['products'] = $rental_products;
            $data['has_more_rental'] = count($data['products']) == $limit;

            // 3b. Products Available (Purchase)
            $purchase_query = $db->table('ci_stock_products')->orderBy('product_id', 'DESC');
            $purchase_products_raw = $purchase_query->get($limit, $purchase_offset)->getResultArray();
            
            $purchase_products = [];
            foreach ($purchase_products_raw as $p) {
                $purchase_products[] = [
                    'id'            => $p['product_id'],
                    'nama_laptop'   => $p['product_name'],
                    'gambar'        => $p['product_image'],
                    'harga_beli'    => $p['reference_price'] ?? 0,
                    'harga_jual'    => $p['reference_price'] ?? 0, // Added for consistency
                    'harga_sewa_ke_1' => 0, // Not for rent
                    'product_sku'   => $p['product_sku'],
                    'product_rating' => (float)($p['product_rating'] ?? 0),
                    'total_sold'    => (int)($p['total_sold'] ?? 0),
                    'is_purchase'   => true
                ];
            }
            $data['purchase_products'] = $purchase_products;
            $data['has_more_purchase'] = count($purchase_products) == $limit;

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_rent_form_data()
    {
        try {
            helper('invoice');
            $db = \Config\Database::connect();

            $user_id = $this->request->getGet('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            // 1. Order Number
            $order_number = generate_random_transaction_id();

            // 2. Customers
            $customers = $db->table('ci_erp_users')
                ->select('user_id, first_name, last_name, contact_number')
                ->where('user_type', 'customer')
                ->where('is_active', 1)
                ->get()->getResultArray();

            // 3. Laptops
            $laptops = $db->table('mas_laptop')
                ->select('id, kode_laptop, nama_laptop, procesor, ram, hardisk, gambar, price_group')
                ->get()->getResultArray();

            // 4. Jaminan (Flexible lookup like ERP)
            $all_constants = $db->table('ci_erp_constants')->get()->getResultArray();
            $jaminan_pribadi = [];
            $jaminan_perusahaan = [];

            foreach ($all_constants as $jam) {
                $type = strtolower($jam['type'] ?? '');
                if ($type === 'guarantee' || $type === 'jaminan_pribadi' || $type === 'jaminan_perusahaan') {
                    $field_one = strtolower($jam['field_one'] ?? '');
                    $cat_name = strtolower($jam['category_name'] ?? '');

                    if ($type === 'jaminan_pribadi' || $field_one === 'pribadi' || strpos($cat_name, 'pribadi') !== false) {
                        $jaminan_pribadi[] = $jam;
                    } elseif ($type === 'jaminan_perusahaan' || $field_one === 'perusahaan' || strpos($cat_name, 'perusahaan') !== false) {
                        $jaminan_perusahaan[] = $jam;
                    } else {
                        // If ambiguous, add to both like ERP
                        $jaminan_pribadi[] = $jam;
                        $jaminan_perusahaan[] = $jam;
                    }
                }
            }

            // 5. Shipping Costs
            $shipping_costs = $db->table('ci_erp_constants')
                ->where('type', 'biaya_kirim')
                ->get()->getResultArray();

            // 5b. Pricing Tiers (from mas_harga)
            $pricing_tiers = $db->table('mas_harga')
                ->orderBy('nama_harga + 0', 'ASC', false)
                ->get()->getResultArray();

            // 6. Provinces (Fallback to external API if table empty)
            $provinces = $db->table('ci_provinces')->orderBy('name', 'ASC')->get()->getResultArray();
            if (empty($provinces)) {
                $client = \Config\Services::curlrequest();
                try {
                    $response = $client->get('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json', ['timeout' => 5]);
                    $provinces = json_decode($response->getBody(), true);
                } catch (\Exception $e) {
                    $provinces = [];
                }
            }

            // 7. Rental Agreements
            $agreements = $db->table('ci_rental_agreement')
                ->select('agreement_id, title, description')
                ->where('company_id', $user['company_id'])
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data' => [
                    'order_number' => $order_number,
                    'customers' => $customers,
                    'laptops' => $laptops,
                    'jaminan_pribadi' => $jaminan_pribadi,
                    'jaminan_perusahaan' => $jaminan_perusahaan,
                    'shipping_costs' => $shipping_costs,
                    'pricing_tiers' => $pricing_tiers,
                    'provinces' => $provinces,
                    'agreements' => $agreements
                ]
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_regencies()
    {
        $province_id = $this->request->getGet('province_id');
        if (!$province_id) return $this->respond(['status' => false, 'message' => 'Province ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $data = $db->table('ci_regencies')->where('province_id', $province_id)->orderBy('name', 'ASC')->get()->getResultArray();

            if (empty($data)) {
                $client = \Config\Services::curlrequest();
                try {
                    $response = $client->get("https://www.emsifa.com/api-wilayah-indonesia/api/regencies/{$province_id}.json", ['timeout' => 5]);
                    $data = json_decode($response->getBody(), true);
                } catch (\Exception $e) {
                    $data = [];
                }
            }

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_districts()
    {
        $regency_id = $this->request->getGet('regency_id');
        if (!$regency_id) return $this->respond(['status' => false, 'message' => 'Regency ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $data = $db->table('ci_districts')->where('regency_id', $regency_id)->orderBy('name', 'ASC')->get()->getResultArray();

            if (empty($data)) {
                $client = \Config\Services::curlrequest();
                try {
                    $response = $client->get("https://www.emsifa.com/api-wilayah-indonesia/api/districts/{$regency_id}.json", ['timeout' => 5]);
                    $data = json_decode($response->getBody(), true);
                } catch (\Exception $e) {
                    $data = [];
                }
            }

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_customer_info()
    {
        try {
            $user_id = $this->request->getGet('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')
                ->select('contact_number, emergency_contact_number')
                ->where('user_id', $user_id)
                ->get()->getRowArray();

            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'whatsapp' => $user['contact_number'] ?? '',
                    'emergency_contact_number' => $user['emergency_contact_number'] ?? ''
                ]
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_villages()
    {
        $district_id = $this->request->getGet('district_id');
        if (!$district_id) return $this->respond(['status' => false, 'message' => 'District ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $data = $db->table('ci_villages')->where('district_id', $district_id)->orderBy('name', 'ASC')->get()->getResultArray();

            if (empty($data)) {
                $client = \Config\Services::curlrequest();
                try {
                    $response = $client->get("https://www.emsifa.com/api-wilayah-indonesia/api/villages/{$district_id}.json", ['timeout' => 5]);
                    $data = json_decode($response->getBody(), true);
                } catch (\Exception $e) {
                    $data = [];
                }
            }

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store_rent_plan()
    {
        try {
            $db = \Config\Database::connect();
            $InvoicesModel    = new \App\Models\InvoicesModel();
            $UsersModel       = new \App\Models\UsersModel();

            $uploadPath = FCPATH . 'uploads/rentals/';
            $post = $this->request->getPost();
            $order_number = $post['order_number'] ?? '';

            // CEK APAKAH ORDER SUDAH ADA
            $existingOrder = $db->table('ci_app_orders')->where('order_number', $order_number)->get()->getRowArray();
            if ($existingOrder) {
                if ($existingOrder['rental_id']) {
                    $this->syncRentalFilesToGDrive($existingOrder['rental_id'], $post);
                }
                return $this->respond([
                    'status' => true,
                    'message' => 'Pesanan sudah terdaftar (Retry Success)',
                    'order_id' => $existingOrder['id']
                ]);
            }
            
            $laptop_codes = json_decode($post['laptop_codes'] ?? '[]', true);
            $quantities   = json_decode($post['quantities'] ?? '[]', true);
            $unit_prices  = json_decode($post['unit_prices'] ?? '[]', true);
            $is_rentals   = json_decode($post['is_rentals'] ?? '[]', true);

            $lama_sewa    = (int)($post['lama_sewa'] ?? 0);
            $is_sale      = ($post['is_sale'] ?? '0') === '1' || ($post['jenis_sewa'] ?? '') === 'beli';
            $payment_method = $post['payment_method'] ?? 'transfer';

            if (!$is_sale && $lama_sewa <= 0) {
                return $this->respond(['status' => false, 'message' => 'Lama sewa harus lebih dari 0'], 400);
            }
            if ($is_sale && $lama_sewa <= 0) $lama_sewa = 1;

            $total_all_laptops = array_sum($quantities);
            
            // Calculate rental-specific quantities for ci_rentals
            $rental_qty_count = 0;
            for ($i = 0; $i < count($laptop_codes); $i++) {
                if (isset($is_rentals[$i]) && $is_rentals[$i] == 1) {
                    $rental_qty_count += (int)($quantities[$i] ?? 0);
                }
            }

            $sub_total_price = array_sum($unit_prices);
            $biaya_kirim = (int)($post['biaya_kirim'] ?? 0);
            $admin_fee = (int)($post['admin_fee'] ?? 0);
            $grand_total = $sub_total_price + $biaya_kirim + $admin_fee;
            
            // 1. UPDATE USER PROFILE ADDRESS IF PROVIDED
            if (!empty($post['address_1'])) {
                $userDataToUpdate = [
                    'address_1' => $post['address_1'],
                    'address_2' => $post['address_2'] ?? '',
                    'city'      => $post['city'] ?? '',
                    'state'     => $post['state'] ?? '',
                    'zipcode'   => $post['zipcode'] ?? '',
                ];
                $UsersModel->update($post['customer_id'], $userDataToUpdate);
            }

            // 2. CREATE APP ORDER HEADER (Master)
            $orderStatus = 'pending';
            $paymentStatus = 'unpaid';
            if ($payment_method == 'cash') {
                $payment_method = 'COD';
                $orderStatus = 'pending'; // Cash order needs validation/processing
            }

            $orderData = [
                'order_number'      => $order_number,
                'user_id'           => $post['customer_id'],
                'order_type'        => $is_sale ? 'purchase' : 'rental',
                'subtotal_amount'   => $sub_total_price,
                'shipping_amount'   => $biaya_kirim,
                'admin_fee'         => $admin_fee,
                'grand_total'       => $grand_total,
                'payment_method'    => $payment_method,
                'payment_status'    => $paymentStatus,
                'order_status'      => $orderStatus,
                'shipping_address'  => $post['address_1'] ?? ($post['village_current_name'] ?? ''),
                'shipping_village'  => $post['village_current_name'] ?? '',
                'shipping_district' => $post['district_current_name'] ?? '',
                'shipping_city'     => $post['regency_current_name'] ?? $post['city'] ?? '',
                'shipping_state'    => $post['province_current_name'] ?? $post['state'] ?? '',
                'shipping_zipcode'  => $post['zipcode'] ?? '',
                'notes'             => $post['notes'] ?? '',
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s')
            ];
            $db->table('ci_app_orders')->insert($orderData);
            $orderId = $db->insertID();

            // 3. IF RENTAL, CREATE RENTAL RECORD FOR DOCS
            $rentalId = null;
            if (!$is_sale) {
                $harga_harian = ($total_all_laptops > 0) ? (int)($sub_total_price / $total_all_laptops) : 0;
                $primary_laptop = null;
                if (!empty($laptop_codes)) {
                    $laptop = $db->table('mas_laptop')->where('id', $laptop_codes[0])->get()->getRowArray();
                    $primary_laptop = $laptop['kode_laptop'] ?? $laptop_codes[0];
                }
                $jaminan_ids = json_decode($post['jaminan_ids'] ?? '[]', true);

                $rentalData = [
                    'renter_id'         => $post['customer_id'],
                    'invoice_number'    => $order_number,
                    'invoice_date'      => $post['invoice_date'],
                    'invoice_due_date'  => date('Y-m-d', strtotime($post['invoice_date'] . ' + ' . $lama_sewa . ' days')),
                    'notes'             => $post['notes'] ?? '',
                    'whatsapp'          => $post['whatsapp'] ?? '',
                    'jenis_sewa'        => $post['jenis_sewa'],
                    'nama_pribadi'      => $post['nama_lengkap'] ?? null,
                    'nik_pribadi'       => $post['nik'] ?? null,
                    'nama_perusahaan'   => $post['nama_perusahaan'] ?? null,
                    'npwp'              => $post['npwp'] ?? null,
                    'provinsi_ktp'      => $post['province_ktp_name'] ?? '',
                    'kabupaten_ktp'     => $post['regency_ktp_name'] ?? '',
                    'kecamatan_ktp'     => $post['district_ktp_name'] ?? '',
                    'desa_ktp'          => $post['village_ktp_name'] ?? '',
                    'desa_current'      => $post['village_current_name'] ?? $post['address_1'] ?? '',
                    'provinsi_current'  => $post['province_current_name'] ?? $post['state'] ?? '',
                    'kabupaten_current' => $post['regency_current_name'] ?? $post['city'] ?? '',
                    'kecamatan_current' => $post['district_current_name'] ?? '',
                    'total_laptop'      => $rental_qty_count,
                    'laptop_id'         => $primary_laptop,
                    'jaminan_tambahan'  => json_encode($jaminan_ids),
                    'lama_sewa'         => $lama_sewa,
                    'harga_harian'      => $harga_harian,
                    'biaya_kirim'       => $biaya_kirim,
                    'tipe_pengiriman'   => $post['tipe_pengiriman'] ?? '',
                    'emergency_contact_number' => $post['emergency_contact_number'] ?? null,
                    'status'            => 'new',
                    'status_pembayaran' => ($payment_method == 'COD') ? 'sudah' : 'belum',
                    'created_at'        => date('Y-m-d H:i:s')
                ];

                $files = ['file_ktp', 'file_jaminan_1', 'file_jaminan_2', 'file_jaminan_3', 'file_npwp', 'file_po', 'file_ktp_pimpinan', 'file_domisili_perusahaan'];
                foreach ($files as $key) {
                    $file = $this->request->getFile($key);
                    if ($file && $file->isValid()) {
                        $newName = $file->getRandomName();
                        $file->move($uploadPath, $newName);
                        if ($key == 'file_jaminan_1') $rentalData['foto_jaminan1'] = $newName;
                        elseif ($key == 'file_jaminan_2') $rentalData['foto_jaminan2'] = $newName;
                        elseif ($key == 'file_jaminan_3') $rentalData['foto_jaminan3'] = $newName;
                        elseif ($key == 'file_domisili_perusahaan') $rentalData['domisili'] = $newName;
                        else $rentalData[$key] = $newName;
                    }
                }

                $rentalModel = new \App\Models\RentalModel();
                $rentalModel->insert($rentalData);
                $rentalId = $rentalModel->getInsertID();

                // Update Order with rental_id
                $db->table('ci_app_orders')->where('id', $orderId)->update(['rental_id' => $rentalId]);

                // Sync GDrive
                $this->syncRentalFilesToGDrive($rentalId, $rentalData);
                
                // Save to ci_rental_items just for backward compatibility on ERP Detail
                $rentalItemModel  = new \App\Models\RentalItemModel();
            }

            // 4. SAVE ORDER ITEMS
            $invoiceItemModel = new \App\Models\InvoiceitemsModel();
            for ($i = 0; $i < count($laptop_codes); $i++) {
                $qty = (int)($quantities[$i] ?? 1);
                $row_total = (int)($unit_prices[$i] ?? 0);
                $laptop = $db->table('mas_laptop')->where('id', $laptop_codes[$i])->get()->getRowArray();
                $kode_laptop = $laptop['kode_laptop'] ?? $laptop_codes[$i];
                $nama_laptop = $laptop['nama_laptop'] ?? 'Produk';
                $is_item_rental = isset($is_rentals[$i]) ? (int)$is_rentals[$i] : (!$is_sale ? 1 : 0);
                
                // Real unit price (without duration multiplication if rental)
                $unit_price = ($is_item_rental == 1) 
                    ? (($lama_sewa > 0 && $qty > 0) ? (int)($row_total / ($lama_sewa * $qty)) : 0)
                    : (($qty > 0) ? (int)($row_total / $qty) : 0);

                // Insert to unified items array
                $db->table('ci_app_order_items')->insert([
                    'order_id'     => $orderId,
                    'product_id'   => $kode_laptop,
                    'product_name' => $nama_laptop,
                    'is_rental'    => $is_item_rental,
                    'quantity'     => $qty,
                    'unit_price'   => $unit_price,
                    'subtotal'     => $row_total
                ]);

                // Insert to ERP Invoice Items for compatibility with billing views
                $invoiceItemModel->insert([
                    'invoice_id'      => $invoiceId,
                    'project_id'      => 0, // Not project-based
                    'item_name'       => $nama_laptop . ($is_item_rental == 1 ? " (Sewa $lama_sewa Hari)" : " (Beli)"),
                    'item_qty'        => $qty,
                    'item_unit_price' => ($is_item_rental == 1) ? $unit_price * $lama_sewa : $unit_price,
                    'item_sub_total'  => $row_total,
                    'created_at'      => date('d-m-Y H:i:s')
                ]);
                
                // Insert to ci_rental_items specifically for rental tracking
                if ($is_item_rental == 1 && $rentalId && isset($rentalItemModel)) {
                    $rentalItemModel->insert([
                        'rental_id'  => $rentalId,
                        'product_id' => $kode_laptop,
                        'quantity'   => $qty,
                        'unit_price' => $unit_price, // Stores daily rate
                    ]);
                }
            }

            // 5. CREATE INVOICE
            $renterInfo = $UsersModel->find($post['customer_id']);
            $companyId  = $renterInfo['company_id'] ?? 2;

            $InvoicesModel->insert([
                'invoice_number'   => $order_number,
                'company_id'       => $companyId,
                'client_id'        => $post['customer_id'],
                'rental_id'        => $rentalId, // Bisa null untuk purchase
                'order_id'         => $orderId, // Link ke unified order
                'invoice_date'     => $post['invoice_date'],
                'invoice_due_date' => date('Y-m-d', strtotime($post['invoice_date'] . ' + ' . $lama_sewa . ' days')),
                'grand_total'      => $grand_total,
                'sub_total_amount' => $sub_total_price,
                'total_tax'        => $admin_fee,
                'status'           => ($payment_method == 'COD') ? 'paid' : 'unpaid',
                'created_at'       => date('Y-m-d H:i:s'),
            ]);

            // 5a. GENERATE FLIP PAYMENT IF TRANSFER
            $paymentUrl = null;
            if ($payment_method == 'transfer' && $grand_total >= 10000) {
                $flipService = new FlipService();
                $title = 'Pembayaran Pesanan #' . $order_number;
                $sender = [
                    'name'  => $post['nama_lengkap'] ?? $post['nama_perusahaan'] ?? $renterInfo['first_name'] ?? 'Penyewa',
                    'phone' => $post['whatsapp'] ?? $renterInfo['contact_number'] ?? ''
                ];
                $bill = $flipService->createBill($title, $grand_total, $sender);
                if ($bill && ($bill->link_url ?? $bill->payment_url ?? null)) {
                    $paymentUrl = $bill->link_url ?? $bill->payment_url;
                    if (!empty($paymentUrl) && !preg_match("~^(?:f|ht)tps?://~i", $paymentUrl)) {
                        $paymentUrl = "https://" . $paymentUrl;
                    }
                }
            }

            // 6. Push Notification to User
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $post['customer_id'])->get()->getResultArray();
            if (!empty($tokens)) {
                $fcmTokens = array_column($tokens, 'fcm_token');
                $title = $is_sale ? "Pesanan Pembelian Berhasil" : "Pesanan Rental Dibuat";
                $body = "Pesanan #{$order_number} telah berhasil diterbitkan.";
                self::send_push($fcmTokens, $title, $body, [
                    'type' => 'unified_order',
                    'order_id' => $orderId
                ]);
            }

            return $this->respond([
                'status' => true,
                'message' => 'Pesanan berhasil dibuat',
                'rental_id' => $rentalId,
                'order_id' => $orderId,
                'payment_url' => $paymentUrl
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function save_debt()
    {
        try {
            $db = \Config\Database::connect();
            $debtModel = new \App\Models\DebtModel();
            $installmentModel = new \App\Models\DebtInstallmentModel();
            $rentalModel = new \App\Models\RentalModel();

            $rental_id = $this->request->getPost('rental_id');
            $reason = $this->request->getPost('reason');
            $total_amount = $this->request->getPost('total_amount');
            $jumlah_cicilan = $this->request->getPost('jumlah_cicilan');
            $jatuh_tempo_tgl = $this->request->getPost('jatuh_tempo_tgl'); // 1-31
            $mulai_cicilan = $this->request->getPost('mulai_cicilan'); // date
            $keterangan = $this->request->getPost('keterangan');
            $created_by = $this->request->getPost('user_id');

            if (!$rental_id || !$total_amount || !$jumlah_cicilan) {
                return $this->respond(['status' => false, 'message' => 'Missing required fields'], 400);
            }

            $rental = $rentalModel->find($rental_id);
            if (!$rental) {
                return $this->respond(['status' => false, 'message' => 'Rental not found'], 404);
            }

            // check if debt already exists
            $existing = $debtModel->where('rental_id', $rental_id)->first();
            if ($existing) {
                return $this->respond(['status' => false, 'message' => 'Data hutang sudah ada untuk rental ini'], 400);
            }

            $debtData = [
                'rental_id'    => $rental_id,
                'company_id'   => $rental['company_id'] ?? 2,
                'total_amount' => (float)$total_amount,
                'paid_amount'  => 0,
                'reason'       => $reason,
                'keterangan'   => $keterangan,
                'status'       => 'aktif',
                'created_by'   => $created_by,
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ];

            $debtId = $debtModel->insert($debtData);
            if (!$debtId) {
                return $this->respond(['status' => false, 'message' => 'Gagal membuat data hutang'], 500);
            }

            // Generate Schedule
            $installmentModel->generateSchedule(
                (int)$debtId,
                (float)$total_amount,
                (int)$jumlah_cicilan,
                $mulai_cicilan ?: date('Y-m-d'),
                (int)$jatuh_tempo_tgl ?: 1
            );

            return $this->respond(['status' => true, 'message' => 'Data hutang berhasil dibuat', 'debt_id' => $debtId]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function pay_installment()
    {
        try {
            $installmentModel = new \App\Models\DebtInstallmentModel();
            $debtModel = new \App\Models\DebtModel();

            $installment_id = $this->request->getPost('installment_id');
            $amount = $this->request->getPost('amount');
            $catatan = $this->request->getPost('catatan');
            $user_id = $this->request->getPost('user_id');

            if (!$installment_id || !$amount) {
                return $this->respond(['status' => false, 'message' => 'Missing required fields'], 400);
            }

            $proofFile = null;
            $file = $this->request->getFile('payment_proof');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $newName = $file->getRandomName();
                $file->move('uploads/finance/debt_proof/', $newName);
                $proofFile = $newName;
            }

            if (!$proofFile) {
                return $this->respond(['status' => false, 'message' => 'Bukti pembayaran wajib diunggah'], 400);
            }

            $result = $installmentModel->processPayment(
                (int)$installment_id,
                (float)$amount,
                (int)$user_id,
                $catatan ?: 'Pembayaran via Mobile',
                $proofFile
            );

            if (isset($result['error'])) {
                return $this->respond(['status' => false, 'message' => $result['error']], 400);
            }

            // Sync debt total
            $installment = $installmentModel->find($installment_id);
            $debtModel->syncPaidAmount($installment['debt_id']);

            return $this->respond(['status' => true, 'message' => 'Pembayaran berhasil dicatat', 'result' => $result]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
    public function delete_debt()
    {
        try {
            $debt_id = $this->request->getPost('debt_id');
            if (!$debt_id) {
                return $this->respond(['status' => false, 'message' => 'Debt ID is required'], 400);
            }

            $debtModel = new \App\Models\DebtModel();
            $installmentModel = new \App\Models\DebtInstallmentModel();

            // Delete installments first (FK constraint safety)
            $installmentModel->where('debt_id', $debt_id)->delete();

            // Delete debt
            $debtModel->delete($debt_id);

            return $this->respond(['status' => true, 'message' => 'Hutang berhasil dihapus']);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function extend_rental()
    {
        try {
            $db = \Config\Database::connect();
            $rentalModel = new \App\Models\RentalModel();
            $rentalItemModel = new \App\Models\RentalItemModel();
            $invoicesModel = new \App\Models\InvoicesModel();
            $usersModel = new \App\Models\UsersModel();

            $original_id = $this->request->getPost('rental_id');
            $extend_days = (int)$this->request->getPost('lama_sewa');
            $jaminan_ids = json_decode($this->request->getPost('jaminan_ids') ?? '[]', true);
            $notes = $this->request->getPost('notes');
            // $discount_code = $this->request->getPost('discount_code'); // Placeholder for future logic

            if (!$original_id || $extend_days <= 0) {
                return $this->respond(['status' => false, 'message' => 'Invalid parameters'], 400);
            }

            // 1. Fetch Original Rental
            $original = $rentalModel->find($original_id);
            if (!$original) {
                return $this->respond(['status' => false, 'message' => 'Original rental not found'], 404);
            }

            // 2. Generate New Invoice Number
            helper('invoice');
            do {
                $newInvoiceNumber = generate_random_transaction_id();
                $exists = $rentalModel->where('invoice_number', $newInvoiceNumber)->first();
            } while ($exists);

            // 3. Calculate New Dates
            // Default to start from current due date if in future, else from today
            $current_due_date = new \DateTime($original['invoice_due_date']);
            $today = new \DateTime();

            $startDate = ($current_due_date > $today) ? $current_due_date : $today;
            $invoiceDate = $startDate->format('Y-m-d');
            $invoiceDueDate = date('Y-m-d', strtotime($invoiceDate . ' + ' . $extend_days . ' days'));

            // 4. Calculate Price from ci_laptop_prices
            $hargaPerHari = 0;
            $priceRow = $db->table('ci_laptop_prices')
                ->where('min_qty <=', $extend_days)
                ->groupStart()->where('max_qty >=', $extend_days)->orWhere('max_qty IS NULL')->groupEnd()
                ->orderBy('min_qty', 'DESC')
                ->get(1)->getRow();

            if ($priceRow) {
                $hargaPerHari = (int)$priceRow->price_per_unit;
            } else {
                $hargaPerHari = (int)($original['harga_harian'] ?? 0);
            }

            $qty = (int)($original['total_laptop'] ?? 1);
            $totalPrice = $hargaPerHari * $extend_days * $qty;

            // 5. Prepare New Rental Data (Copy from Original)
            $newRentalData = $original;
            unset($newRentalData['rental_id']);

            $newRentalData['invoice_number'] = $newInvoiceNumber;
            $newRentalData['invoice_date'] = $invoiceDate;
            $newRentalData['invoice_due_date'] = $invoiceDueDate;
            $newRentalData['lama_sewa'] = $extend_days;
            $newRentalData['harga_harian'] = $hargaPerHari;
            $newRentalData['jaminan_tambahan'] = json_encode($jaminan_ids);
            $newRentalData['notes'] = $notes ?: ($original['notes'] . " (Extension of " . $original['invoice_number'] . ")");
            $newRentalData['status'] = 'new';
            $newRentalData['status_pembayaran'] = 'belum';
            $newRentalData['created_at'] = date('Y-m-d H:i:s');
            $newRentalData['updated_at'] = date('Y-m-d H:i:s');

            // Handle Guarantee Files
            for ($i = 1; $i <= 3; $i++) {
                $file = $this->request->getFile("file_jaminan_$i");
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $newName = $file->getRandomName();
                    $file->move(FCPATH . 'uploads/guaranty', $newName);
                    $newRentalData["foto_jaminan$i"] = $newName;
                } else {
                    // Optional: decide if we want to copy old files or leave blank
                    // Since it's a new extension period, we usually want new uploads
                    // $newRentalData["foto_jaminan$i"] = null; 
                }
            }

            // 6. Save New Rental
            $newId = $rentalModel->insert($newRentalData, true);
            if (!$newId) {
                return $this->respond(['status' => false, 'message' => 'Failed to create extension record'], 500);
            }

            // SINKRONISASI GDRIVE
            $this->syncRentalFilesToGDrive($newId, $newRentalData);

            // 7. Save Rental Item
            $rentalItemModel->insert([
                'rental_id' => $newId,
                'product_id' => $original['laptop_id'],
                'quantity' => $qty,
                'unit_price' => $hargaPerHari,
                'total_price' => $totalPrice
            ]);

            // 8. Save Invoice
            $renterInfo = $usersModel->find($original['renter_id']);
            $companyId = $renterInfo['company_id'] ?? 2;

            $invoicesModel->insert([
                'invoice_number' => $newInvoiceNumber,
                'company_id' => $companyId,
                'client_id' => $original['renter_id'],
                'rental_id' => $newId,
                'invoice_date' => $invoiceDate,
                'invoice_due_date' => $invoiceDueDate,
                'grand_total' => $totalPrice,
                'sub_total_amount' => $totalPrice,
                'status' => 0, // Unpaid
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            return $this->respond([
                'status' => true,
                'message' => 'Perpanjangan sewa berhasil diajukan',
                'rental_id' => $newId,
                'invoice_number' => $newInvoiceNumber
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function has_permission($user_id, $resource)
    {
        if (empty($user_id)) return false;
        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) return false;
        if ($user['user_role_id'] == 0) return true; // Admin

        $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRowArray();
        if (!$role) return false;

        $role_resources = explode(',', $role['role_resources'] ?? '');
        return in_array($resource, $role_resources);
    }

    public function get_finance_meta()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        if (!$this->has_permission($user_id, 'hr_finance') && !$this->has_permission($user_id, 'mobile_finance_enable')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized access'], 401);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = $user['company_id'];

            // 1. Get Income Categories
            $income_categories = $db->table('ci_erp_constants')
                ->where('type', 'income_type')
                ->get()->getResultArray();

            // 2. Get Expense Categories
            $expense_categories = $db->table('ci_erp_constants')
                ->where('type', 'expense_type')
                ->get()->getResultArray();

            // 3. Get Payers/Staff
            $employees = $db->table('ci_erp_users')
                ->select('user_id, first_name, last_name')
                ->where('user_type', 'staff')
                ->where('is_active', 1)
                ->where('company_id', $company_id)
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data' => [
                    'income_categories' => $income_categories,
                    'expense_categories' => $expense_categories,
                    'employees' => $employees,
                    'payment_methods' => ['Cash', 'Paypal', 'Bank', 'Stripe', 'Paystack', 'Cheque']
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_finance_dashboard()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (!$this->has_permission($user_id, 'finance6') && !$this->has_permission($user_id, 'mobile_finance_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized access to dashboard'], 401);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $company_id = $user['company_id'];

            $accountsModel = new \App\Models\AccountsModel();
            $transactionsModel = new \App\Models\TransactionsModel();

            $row = $accountsModel->where('company_id', $company_id)->selectSum('account_balance', 'total')->get()->getRowArray();
            $total_balance = $row['total'] ?? 0;

            $monthly_expense = $transactionsModel->monthlyExpense($company_id);
            $monthly_deposit = $transactionsModel->monthlyDeposit($company_id);

            return $this->respond([
                'status' => true,
                'data' => [
                    'total_balance' => (float)$total_balance,
                    'monthly_expense' => (float)$monthly_expense,
                    'monthly_deposit' => (float)$monthly_deposit,
                    'currency' => 'IDR'
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_finance_accounts()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (!$this->has_permission($user_id, 'finance5') && !$this->has_permission($user_id, 'mobile_finance_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized access to accounts'], 401);
        }

        helper('main');
        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $company_id = $user['company_id'];
            $limit = $this->request->getGet('limit') ?? 10;
            $offset = $this->request->getGet('offset') ?? 0;

            $builder = $db->table('ci_finance_accounts');
            $builder->where('company_id', $company_id);

            // Get total count for pagination
            $total_count = $builder->countAllResults(false);

            $builder->orderBy('account_name', 'ASC');
            $builder->limit($limit, $offset);

            $accounts = $builder->get()->getResultArray();

            foreach ($accounts as &$a) {
                $a['encoded_account_id'] = uencode($a['account_id']);
            }

            return $this->respond([
                'status' => true,
                'data' => $accounts,
                'pagination' => [
                    'total' => $total_count,
                    'limit' => (int)$limit,
                    'offset' => (int)$offset
                ]
            ]);
        } catch (\Exception $e) {
        }
    }

    public function get_finance_transactions()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (!$this->has_permission($user_id, 'finance1') && !$this->has_permission($user_id, 'mobile_finance_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized access to transactions'], 401);
        }

        helper('main');
        try {
            $db = \Config\Database::connect();

            // Auto-fix missing column 'deposit_attachment'
            $fields = $db->getFieldNames('ci_finance_transactions');
            if (!in_array('deposit_attachment', $fields)) {
                $db->simpleQuery("ALTER TABLE ci_finance_transactions ADD COLUMN deposit_attachment VARCHAR(255) DEFAULT NULL AFTER description");
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $company_id = $user['company_id'];
            $type = $this->request->getGet('type'); // income / expense / all
            $month_year = $this->request->getGet('month_year'); // YYYY-MM
            $limit = $this->request->getGet('limit') ?? 10;
            $offset = $this->request->getGet('offset') ?? 0;

            $builder = $db->table('ci_finance_transactions t');
            $builder->select('t.*, a.account_name, u.first_name as payer_first_name, u.last_name as payer_last_name, c.category_name');
            $builder->join('ci_finance_accounts a', 't.account_id = a.account_id', 'left');
            $builder->join('ci_erp_users u', 't.entity_id = u.user_id', 'left');
            $builder->join('ci_erp_constants c', 't.entity_category_id = c.constants_id', 'left');
            $builder->where('t.company_id', $company_id);

            if ($type && $type !== 'all') {
                $builder->where('t.transaction_type', $type);
            }

            if ($month_year) {
                $builder->where("DATE_FORMAT(t.transaction_date, '%Y-%m')", $month_year);
            }

            // Get total count for pagination
            $total_count = $builder->countAllResults(false);

            $builder->orderBy('t.transaction_date', 'DESC');
            $builder->orderBy('t.transaction_id', 'DESC');
            $builder->limit($limit, $offset);

            $transactions = $builder->get()->getResultArray();

            foreach ($transactions as &$t) {
                $t['encoded_transaction_id'] = uencode($t['transaction_id']);
                $t['attachment_url'] = $t['deposit_attachment'] ? base_url('public/uploads/finance/' . $t['deposit_attachment']) : null;
            }

            return $this->respond([
                'status' => true,
                'data' => $transactions,
                'pagination' => [
                    'total' => $total_count,
                    'limit' => (int)$limit,
                    'offset' => (int)$offset
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store_finance_account()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        if (!$this->has_permission($user_id, 'finance5') && !$this->has_permission($user_id, 'mobile_finance_add')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to add account'], 401);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = $user['company_id'];
            $accountsModel = new \App\Models\AccountsModel();

            $data = [
                'company_id'              => $company_id,
                'account_name'            => $this->request->getPost('account_name'),
                'nama_rekening'           => $this->request->getPost('nama_rekening'),
                'account_opening_balance' => (float)$this->request->getPost('initial_balance'),
                'account_balance'         => (float)$this->request->getPost('initial_balance'),
                'nomor_rekening'          => $this->request->getPost('nomor_rekening'),
                'nomor_kartu'             => $this->request->getPost('nomor_kartu'),
                'bank'                    => $this->request->getPost('bank'),
                'branch_code'             => $this->request->getPost('branch_code'),
                'bank_branch'             => $this->request->getPost('bank_branch'),
                'created_at'              => date('Y-m-d H:i:s')
            ];

            if ($accountsModel->insert($data)) {
                return $this->respond(['status' => true, 'message' => 'Account created successfully']);
            }
            return $this->respond(['status' => false, 'message' => 'Failed to create account'], 500);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store_finance_transaction()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        if (!$this->has_permission($user_id, 'finance2') && !$this->has_permission($user_id, 'mobile_finance_add')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to add transaction'], 401);
        }

        try {
            $db = \Config\Database::connect();

            // Auto-fix missing column 'deposit_attachment'
            $fields = $db->getFieldNames('ci_finance_transactions');
            if (!in_array('deposit_attachment', $fields)) {
                $db->simpleQuery("ALTER TABLE ci_finance_transactions ADD COLUMN deposit_attachment VARCHAR(255) DEFAULT NULL AFTER description");
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = $user['company_id'];
            $transactionsModel = new \App\Models\TransactionsModel();
            $accountsModel = new \App\Models\AccountsModel();

            $account_id       = $this->request->getPost('account_id');
            $type             = $this->request->getPost('type'); // income / expense
            $amount           = (float)$this->request->getPost('amount');
            $transaction_date = $this->request->getPost('date') ?? date('Y-m-d');

            $attachment = $this->request->getFile('attachment');
            $attachment_name = '';
            if ($attachment && $attachment->isValid() && !$attachment->hasMoved()) {
                $attachment_name = $attachment->getRandomName();
                $attachment->move('public/uploads/finance/', $attachment_name);
            }

            $data = [
                'company_id'         => $company_id,
                'account_id'         => $account_id,
                'transaction_type'   => $type,
                'entity_category_id' => $this->request->getPost('category_id'),
                'entity_id'          => $this->request->getPost('payer_id'),
                'payment_method_id'  => $this->request->getPost('payment_method'),
                'amount'             => $amount,
                'transaction_date'   => $transaction_date,
                'description'        => $this->request->getPost('description'),
                'deposit_attachment' => $attachment_name,
                'dr_cr'              => ($type == 'income') ? 'cr' : 'dr',
                'created_at'         => date('Y-m-d H:i:s')
            ];

            $db->transStart();

            $transactionsModel->insert($data);

            if ($type == 'income') {
                $accountsModel->addDeposit($company_id, $account_id, $amount);
            } else {
                $accountsModel->addExpense($company_id, $account_id, $amount);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Transaction failed'], 500);
            }

            return $this->respond(['status' => true, 'message' => 'Transaction recorded successfully']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_finance_account()
    {
        $userId = $this->request->getPost('user_id');
        $accountId = $this->request->getPost('account_id');

        if (empty($userId) || empty($accountId)) {
            return $this->respond(['status' => false, 'message' => 'User ID and Account ID are required'], 400);
        }

        if (!$this->has_permission($userId, 'finance5') && !$this->has_permission($userId, 'mobile_finance_delete')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to delete account'], 401);
        }

        try {
            $db = \Config\Database::connect();

            // Get user's company_id first
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $companyId = $user['company_id'];

            $builder = $db->table('ci_finance_accounts');

            // Check if account exists and belongs to the same company
            $account = $builder->where(['account_id' => $accountId, 'company_id' => $companyId])->get()->getRow();

            if (!$account) {
                return $this->respond(['status' => false, 'message' => 'Account not found or unauthorized'], 404);
            }

            // Delete the account
            $builder->where(['account_id' => $accountId, 'company_id' => $companyId])->delete();

            return $this->respond(['status' => true, 'message' => 'Account deleted successfully']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Database Error: ' . $e->getMessage()], 500);
        }
    }

    public function delete_finance_transaction()
    {
        $userId = $this->request->getPost('user_id');
        $transactionId = $this->request->getPost('transaction_id');

        if (empty($userId) || empty($transactionId)) {
            return $this->respond(['status' => false, 'message' => 'User ID and Transaction ID are required'], 400);
        }

        if (!$this->has_permission($userId, 'finance4') && !$this->has_permission($userId, 'mobile_finance_delete')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to delete transaction'], 401);
        }

        try {
            $db = \Config\Database::connect();

            // 1. Get transaction and account info
            $transaction = $db->table('ci_finance_transactions')->where('transaction_id', $transactionId)->get()->getRowArray();
            if (!$transaction) {
                return $this->respond(['status' => false, 'message' => 'Transaction not found'], 404);
            }

            $accountId = $transaction['account_id'];
            $amount = (float)$transaction['amount'];
            $type = $transaction['transaction_type']; // income / expense
            $companyId = $transaction['company_id'];

            $db->transStart();

            // 2. Reverse account balance
            $accountsModel = new \App\Models\AccountsModel();
            if ($type == 'income') {
                // If income deleted, subtract from balance
                $accountsModel->subDeposit($companyId, $accountId, $amount);
            } else {
                // If expense deleted, add back to balance
                $accountsModel->subExpense($companyId, $accountId, $amount);
            }

            // 3. Delete transaction
            $db->table('ci_finance_transactions')->where('transaction_id', $transactionId)->delete();

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Failed to delete transaction'], 500);
            }

            return $this->respond(['status' => true, 'message' => 'Transaction deleted and balance updated successfully']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Database Error: ' . $e->getMessage()], 500);
        }
    }

    public function update_finance_account()
    {
        $userId = $this->request->getPost('user_id');
        $accountId = $this->request->getPost('account_id');
        if (!$userId || !$accountId) return $this->respond(['status' => false, 'message' => 'User ID and Account ID are required'], 400);

        if (!$this->has_permission($userId, 'finance5') && !$this->has_permission($userId, 'mobile_finance_add')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to update account'], 401);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = $user['company_id'];
            $accountsModel = new \App\Models\AccountsModel();

            $data = [
                'account_name'  => $this->request->getPost('account_name'),
                'nama_rekening' => $this->request->getPost('nama_rekening'),
                'nomor_rekening' => $this->request->getPost('nomor_rekening'),
                'nomor_kartu'   => $this->request->getPost('nomor_kartu'),
                'bank'          => $this->request->getPost('bank'),
                'branch_code'   => $this->request->getPost('branch_code'),
                'bank_branch'   => $this->request->getPost('bank_branch'),
            ];

            if ($accountsModel->update($accountId, $data)) {
                return $this->respond(['status' => true, 'message' => 'Account updated successfully']);
            }
            return $this->respond(['status' => false, 'message' => 'Failed to update account'], 500);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update_finance_transaction()
    {
        $userId = $this->request->getPost('user_id');
        $transactionId = $this->request->getPost('transaction_id');
        if (!$userId || !$transactionId) return $this->respond(['status' => false, 'message' => 'User ID and Transaction ID are required'], 400);

        if (!$this->has_permission($userId, 'finance2') && !$this->has_permission($userId, 'mobile_finance_add')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to update transaction'], 401);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = $user['company_id'];
            $oldTx = $db->table('ci_finance_transactions')->where('transaction_id', $transactionId)->get()->getRowArray();
            if (!$oldTx) return $this->respond(['status' => false, 'message' => 'Transaction not found'], 404);

            $type = $this->request->getPost('type') ?? $oldTx['transaction_type'];
            $amount = (float)$this->request->getPost('amount');
            $account_id = $this->request->getPost('account_id');
            $transaction_date = $this->request->getPost('date') ?? date('Y-m-d');

            // Handle Attachment
            $attachment = $this->request->getFile('attachment');
            $attachment_name = $oldTx['deposit_attachment'];
            if ($attachment && $attachment->isValid() && !$attachment->hasMoved()) {
                $attachment_name = $attachment->getRandomName();
                $attachment->move('public/uploads/finance/', $attachment_name);
            }

            $data = [
                'account_id'         => $account_id,
                'transaction_type'   => $type,
                'entity_category_id' => $this->request->getPost('category_id'),
                'entity_id'          => $this->request->getPost('payer_id'),
                'payment_method_id'  => $this->request->getPost('payment_method'),
                'amount'             => $amount,
                'transaction_date'   => $transaction_date,
                'description'        => $this->request->getPost('description'),
                'deposit_attachment' => $attachment_name,
                'dr_cr'              => ($type == 'income') ? 'cr' : 'dr',
            ];

            $db->transStart();

            $accountsModel = new \App\Models\AccountsModel();

            // 1. REVERSE OLD BALANCE
            if ($oldTx['transaction_type'] == 'income') {
                $accountsModel->subDeposit($company_id, $oldTx['account_id'], $oldTx['amount']);
            } else {
                $accountsModel->subExpense($company_id, $oldTx['account_id'], $oldTx['amount']);
            }

            // 2. UPDATE TRANSACTION
            $db->table('ci_finance_transactions')->where('transaction_id', $transactionId)->update($data);

            // 3. APPLY NEW BALANCE
            if ($type == 'income') {
                $accountsModel->addDeposit($company_id, $account_id, $amount);
            } else {
                $accountsModel->addExpense($company_id, $account_id, $amount);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Update failed'], 500);
            }

            return $this->respond(['status' => true, 'message' => 'Transaction updated successfully']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function display_gdrive_file($fileId)
    {
        if (!$fileId) {
            return $this->response->setStatusCode(404);
        }

        try {
            helper('gdrive_helper');
            $service = gdrive_init();
            if (!$service) {
                return $this->response->setStatusCode(500);
            }

            // Get file metadata for mimeType
            $file = $service->files->get($fileId, [
                'fields'            => 'mimeType, name',
                'supportsAllDrives' => true,
            ]);

            // Get file content (media)
            $response = $service->files->get($fileId, [
                'alt'               => 'media',
                'supportsAllDrives' => true,
            ]);

            // Robust stream handling
            if ($response instanceof \Psr\Http\Message\ResponseInterface) {
                $content = $response->getBody()->getContents();
            } else {
                $content = (string)$response;
            }

            if (empty($content)) {
                return $this->response->setStatusCode(404);
            }

            $mimeType = $file->mimeType ?? 'image/jpeg';
            if (empty($mimeType) || $mimeType === 'application/octet-stream') {
                // Try to guess from file name
                $ext = pathinfo($file->name, PATHINFO_EXTENSION);
                if (in_array(strtolower($ext), ['jpg', 'jpeg'])) $mimeType = 'image/jpeg';
                else if (strtolower($ext) === 'png') $mimeType = 'image/png';
                else if (strtolower($ext) === 'pdf') $mimeType = 'application/pdf';
            }

            return $this->response
                ->setHeader('Content-Type', $mimeType)
                ->setHeader('Cache-Control', 'max-age=3600, public')
                ->setBody($content);
        } catch (\Throwable $e) {
            log_message('error', "[GDrive-Proxy] Error fetching $fileId: " . $e->getMessage());
            return $this->response->setStatusCode(404);
        }
    }

    private function syncRentalFilesToGDrive($rentalId, $data = [])
    {
        set_time_limit(0);
        try {
            helper('gdrive_helper');
            $rentalModel = new \App\Models\RentalModel();
            $rental = $rentalModel->find($rentalId);
            if (!$rental) return;

            $folderName = $rental['invoice_number'];
            $folderId = $rental['gdrive_folder_id'] ?: gdrive_get_or_create_folder($folderName);

            if (!$folderId) {
                log_message('error', "[GDrive-Mobile] Gagal mendapatkan folder ID untuk rental_id=$rentalId");
                return;
            }

            $gdriveUpdate = ['gdrive_folder_id' => $folderId];
            $basePath = FCPATH . 'uploads/rentals/';

            // Pemetaan Internal/DB Column => Suffix GDrive
            $columnMap = [
                'file_ktp'      => 'ktp',
                'file_npwp'     => 'npwp',
                'file_po'       => 'po',
                'domisili'      => 'domisili',
                'foto_jaminan1' => 'jaminan1',
                'foto_jaminan2' => 'jaminan2',
                'foto_jaminan3' => 'jaminan3',
            ];

            // Mapping dari key POST/UpdateData (jika berbeda dari nama kolom DB)
            $aliasMap = [
                'file_jaminan_1'           => 'foto_jaminan1',
                'file_jaminan_2'           => 'foto_jaminan2',
                'file_jaminan_3'           => 'foto_jaminan3',
                'file_domisili_perusahaan' => 'domisili',
            ];

            foreach ($columnMap as $col => $suffix) {
                $gdriveCol = 'gdrive_' . $suffix . '_id';

                // Cari nama file (bisa dari $data atau dari record $rental di DB)
                $fileName = $rental[$col] ?? '';

                // [KHUSUS KTP] Jika tipe sewa perusahaan, gunakan file_ktp_pimpinan
                if ($suffix === 'ktp' && ($rental['jenis_sewa'] ?? '') === 'perusahaan') {
                    $fileName = $rental['file_ktp_pimpinan'] ?? '';
                    if (isset($data['file_ktp_pimpinan']) && is_string($data['file_ktp_pimpinan'])) {
                        $fileName = $data['file_ktp_pimpinan'];
                    }
                }

                if (isset($data[$col]) && is_string($data[$col])) {
                    $fileName = $data[$col];
                }
                // Cek alias (misal file_jaminan_1 dari POST)
                else {
                    $aliasKey = array_search($col, $aliasMap);
                    if ($aliasKey !== false && isset($data[$aliasKey]) && is_string($data[$aliasKey])) {
                        $fileName = $data[$aliasKey];
                    }
                }

                if (empty($fileName)) continue;

                // Jika file ini SUDAH punya GDrive ID, dan kita TIDAK sedang melakukan update (fileName sama), skip
                if (!empty($rental[$gdriveCol]) && $rental[$col] === $fileName) {
                    continue;
                }

                // Hapus file lama di GDrive jika ada dan kita mengganti file
                if (!empty($rental[$gdriveCol]) && $rental[$col] !== $fileName) {
                    gdrive_delete_file($rental[$gdriveCol]);
                }

                // Tentukan path
                $filePath = $basePath . $fileName;
                if (!file_exists($filePath)) {
                    $altPath = FCPATH . 'uploads/guaranty/' . $fileName;
                    if (file_exists($altPath)) $filePath = $altPath;
                }

                if (!file_exists($filePath)) continue;

                // Upload
                $remoteName = strtoupper($suffix) . ' - ' . $folderName . '.' . pathinfo($fileName, PATHINFO_EXTENSION);
                $newId = gdrive_upload_file($filePath, $remoteName, $folderId);

                if ($newId) {
                    $gdriveUpdate[$gdriveCol] = $newId;
                    log_message('info', "[GDrive-Mobile] Sukses sinkronisasi $suffix untuk rental_id=$rentalId");
                }
            }

            if (count($gdriveUpdate) > 1) {
                $rentalModel->update($rentalId, $gdriveUpdate);
            }
        } catch (\Throwable $e) {
            log_message('error', "[GDrive-Mobile] Error: " . $e->getMessage());
        }
    }

    // ── Helpdesk Methods ──────────────────────────────────────────

    public function get_tickets()
    {
        $user_id = $this->request->getPost('user_id');
        $limit   = $this->request->getPost('limit');
        $offset  = $this->request->getPost('offset');

        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to view tickets.'], 403);
        }

        $db = \Config\Database::connect();

        // Count Total for Pagination
        $total_count = $db->table('ci_support_tickets')
            ->where('employee_id', $user_id)
            ->countAllResults();

        $builder = $db->table('ci_support_tickets t')
            ->select('t.*, d.department_name, u.first_name, u.last_name')
            ->join('ci_departments d', 't.department_id = d.department_id', 'left')
            ->join('ci_erp_users u', 't.employee_id = u.user_id', 'left')
            ->where('t.employee_id', $user_id)
            ->orderBy('t.ticket_id', 'DESC');

        if ($limit) {
            $builder->limit($limit, $offset ?: 0);
        }

        $tickets = $builder->get()->getResultArray();
        return $this->respond([
            'status' => true,
            'data' => $tickets,
            'total_count' => $total_count
        ]);
    }

    public function get_helpdesk_stats()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Access to stats denied.'], 403);
        }

        $db = \Config\Database::connect();

        // Stats by Priority
        $priority_stats = $db->table('ci_support_tickets')
            ->select('ticket_priority, COUNT(*) as count')
            ->where('employee_id', $user_id)
            ->groupBy('ticket_priority')
            ->get()->getResultArray();

        // Stats by Status
        $status_stats = $db->table('ci_support_tickets')
            ->select('ticket_status, COUNT(*) as count')
            ->where('employee_id', $user_id)
            ->groupBy('ticket_status')
            ->get()->getResultArray();

        return $this->respond([
            'status' => true,
            'data' => [
                'priority' => $priority_stats,
                'status' => $status_stats
            ]
        ]);
    }

    public function create_ticket()
    {
        $user_id = $this->request->getPost('user_id');
        $subject = $this->request->getPost('subject');
        $priority = $this->request->getPost('priority'); // 1=Low, 2=Med, 3=High, 4=Critical
        $description = $this->request->getPost('description');
        $department_id = $this->request->getPost('department_id') ?: 1;

        if (!$user_id || !$subject || !$priority || !$description) {
            return $this->respond(['status' => false, 'message' => 'Semua field wajib diisi'], 400);
        }

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_add')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to create tickets.'], 403);
        }

        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);

        // Helper function for random code usually exists in CI app or I can just generate one
        $ticket_code = strtoupper(substr(md5(time() . $user_id), 0, 8));

        $data = [
            'company_id'      => $user['company_id'] ?: 2,
            'ticket_code'     => $ticket_code,
            'subject'         => $subject,
            'employee_id'     => $user_id,
            'ticket_priority' => $priority,
            'department_id'   => $department_id,
            'description'     => $description,
            'ticket_status'   => 1, // 1=Open, 2=Closed
            'ticket_remarks'  => '',
            'created_by'      => $user_id,
            'created_at'      => date('d-m-Y H:i:s')
        ];

        if ($db->table('ci_support_tickets')->insert($data)) {
            $ticket_id = $db->insertID();

            // Tambahkan balasan pertama sebagai isi tiket
            $db->table('ci_support_ticket_reply')->insert([
                'company_id' => $data['company_id'],
                'ticket_id'  => $ticket_id,
                'sent_by'    => $user_id,
                'reply_text' => $description,
                'created_at' => date('d-m-Y H:i:s')
            ]);

            return $this->respond([
                'status' => true,
                'message' => 'Tiket berhasil dibuat',
                'ticket_id' => $ticket_id,
                'ticket_code' => $ticket_code
            ]);
        }

        return $this->respond(['status' => false, 'message' => 'Gagal membuat tiket'], 500);
    }

    public function get_ticket_details()
    {
        $ticket_id = $this->request->getGet('ticket_id');
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');

        if (!$ticket_id) return $this->respond(['status' => false, 'message' => 'Ticket ID is required'], 400);
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Access to ticket details denied.'], 403);
        }

        $db = \Config\Database::connect();

        $ticket = $db->table('ci_support_tickets t')
            ->select('t.*, d.department_name, u.first_name, u.last_name, u.profile_photo')
            ->join('ci_departments d', 't.department_id = d.department_id', 'left')
            ->join('ci_erp_users u', 't.employee_id = u.user_id', 'left')
            ->where('t.ticket_id', $ticket_id)
            ->get()->getRowArray();

        if (!$ticket) return $this->respond(['status' => false, 'message' => 'Tiket tidak ditemukan'], 404);

        $replies = $db->table('ci_support_ticket_reply r')
            ->select('r.*, u.first_name, u.last_name, u.profile_photo, u.user_type')
            ->join('ci_erp_users u', 'r.sent_by = u.user_id', 'left')
            ->where('r.ticket_id', $ticket_id)
            ->orderBy('r.ticket_reply_id', 'ASC')
            ->get()->getResultArray();

        return $this->respond([
            'status' => true,
            'data' => [
                'ticket' => $ticket,
                'replies' => $replies
            ]
        ]);
    }

    public function add_ticket_reply()
    {
        $ticket_id = $this->request->getPost('ticket_id');
        $user_id = $this->request->getPost('user_id');
        $message = $this->request->getPost('message');

        if (!$ticket_id || !$user_id || !$message) {
            return $this->respond(['status' => false, 'message' => 'Pesan tidak boleh kosong'], 400);
        }

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_answer')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to reply to tickets.'], 403);
        }

        $db = \Config\Database::connect();
        $ticket = $db->table('ci_support_tickets')->where('ticket_id', $ticket_id)->get()->getRowArray();
        if (!$ticket) return $this->respond(['status' => false, 'message' => 'Tiket tidak ditemukan'], 404);

        $data = [
            'company_id' => $ticket['company_id'],
            'ticket_id'  => $ticket_id,
            'sent_by'    => $user_id,
            'reply_text' => $message,
            'created_at' => date('d-m-Y H:i:s')
        ];

        if ($db->table('ci_support_ticket_reply')->insert($data)) {
            // Update status ke Open jika sebelumnya Closed (opsional, tergantung alur bisnis)
            if ($ticket['ticket_status'] == 2) {
                $db->table('ci_support_tickets')->where('ticket_id', $ticket_id)->update(['ticket_status' => 1]);
            }

            return $this->respond(['status' => true, 'message' => 'Balasan berhasil dikirim']);
        }

        return $this->respond(['status' => false, 'message' => 'Gagal mengirim balasan'], 500);
    }

    public function delete_ticket()
    {
        $ticket_id = $this->request->getPost('ticket_id');
        $user_id = $this->request->getPost('user_id');

        if (!$ticket_id || !$user_id) return $this->respond(['status' => false, 'message' => 'Ticket ID and User ID are required'], 400);

        // Access Control
        if (!$this->check_mobile_resource($user_id, 'mobile_helpdesk_delete')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to delete tickets.'], 403);
        }

        $db = \Config\Database::connect();

        // Optional: verify ownership
        if ($user_id) {
            $ticket = $db->table('ci_support_tickets')->where('ticket_id', $ticket_id)->get()->getRowArray();
            if (!$ticket || $ticket['employee_id'] != $user_id) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized or ticket not found'], 401);
            }
        }

        $db->transStart();
        $db->table('ci_support_tickets')->where('ticket_id', $ticket_id)->delete();
        $db->table('ci_support_ticket_reply')->where('ticket_id', $ticket_id)->delete();
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->respond(['status' => false, 'message' => 'Failed to delete ticket'], 500);
        }

        return $this->respond(['status' => true, 'message' => 'Ticket deleted successfully']);
    }

    public function ai_bot()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $message = $this->request->getPost('message');
        $user_id = $this->request->getPost('user_id');

        if (!$message) {
            return $this->respond(['status' => false, 'message' => 'Message is required'], 400);
        }

        try {
            $db = \Config\Database::connect();

            // 1. Get Knowledge Base (Only active)
            $knowledge_rows = $db->table('ai_knowledge')
                ->select('kategori, judul, isi')
                ->where('aktif', 1)
                ->get()
                ->getResultArray();

            $knowledge_context = "KNOWLEDGE BASE FOXGEEN:\n";
            foreach ($knowledge_rows as $row) {
                $knowledge_context .= "- [{$row['kategori']}] {$row['judul']}: {$row['isi']}\n";
            }

            // 2. Get Laptop Availability
            $laptop_rows = $db->table('data_laptop')
                ->select('merek, tipe, harga_per_hari, status')
                ->where('status', 'tersedia')
                ->limit(20)
                ->get()
                ->getResultArray();

            $laptop_context = "STOK LAPTOP TERSEDIA:\n";
            foreach ($laptop_rows as $row) {
                $laptop_context .= "- {$row['merek']} {$row['tipe']} - Harga: Rp " . number_format($row['harga_per_hari'], 0, ',', '.') . "/hari\n";
            }

            // 3. Construct System Prompt
            $system_prompt = "Kamu adalah Foxia, Asisten AI Pintar dari Foxgeen (Platform Rental Laptop). 
Jawablah pertanyaan pengguna dengan ramah, profesional, dan informatif berdasarkan data berikut:

$knowledge_context

$laptop_context

INSTRUKSI PENTING:
- Gunakan bahasa Indonesia yang sopan.
- Jika ditanya stok laptop, berikan pilihan dari daftar stok tersedia di atas.
- Jika data tidak ada di knowledge base, jawab sesuai kemampuan umum namun tetap arahkan untuk menghubungi Admin Foxgeen jika perlu.
- Jangan sebutkan 'berdasarkan data yang saya terima' atau hal teknis lainnya. Langsung jawab seperti asisten manusia.";

            $apiKey = getenv('GEMINI_API_KEY');
            if (!$apiKey || $apiKey == 'GEMINI_API_KEY') {
                $apiKey = "AIzaSyBULDfaPYa7CR5xOe5CB7lLL0Q6CCWC5Zg";
            }

            $url = "https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash:generateContent?key=" . $apiKey;

            $payload = [
                "contents" => [
                    [
                        "role" => "user",
                        "parts" => [["text" => "INSTRUKSI SISTEM: $system_prompt"]]
                    ],
                    [
                        "role" => "model",
                        "parts" => [["text" => "Saya adalah FoxBot, asisten cerdas Foxgeen. Saya siap membantu Anda sesuai instruksi."]]
                    ],
                    [
                        "role" => "user",
                        "parts" => [["text" => $message]]
                    ]
                ],
                "generationConfig" => [
                    "temperature" => 0.7,
                    "maxOutputTokens" => 800,
                ]
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

            $raw_response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200) {
                // Try v1beta if v1 fails (404)
                if ($httpCode === 404) {
                    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $apiKey;
                    // ... (Minimal retry logic or just error out)
                }

                $err_data = json_decode($raw_response, true);
                $err_msg = $err_data['error']['message'] ?? "HTTP $httpCode";
                return $this->respond([
                    'status' => false,
                    'message' => 'AI Service unavailable (Gemini): ' . $err_msg
                ], 500);
            }

            $result = json_decode($raw_response, true);
            $ai_text = $result['candidates'][0]['content']['parts'][0]['text'] ?? "Maaf, saya sedang tidak bisa merespon.";

            return $this->respond([
                'status' => true,
                'data' => [
                    'reply' => $ai_text
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_personal_finance_dashboard()
    {
        try {
            $month   = $this->request->getVar('month_year'); // YYYY-MM
            if (!$month) $month = date('Y-m');

            $IncomeModel  = new \App\Models\PersonalIncomeModel();
            $ExpenseModel = new \App\Models\PersonalExpenseModel();
            $BudgetModel  = new \App\Models\PersonalBudgetModel();

            // 1. Summary
            $total_income = $IncomeModel
                ->where("DATE_FORMAT(income_date, '%Y-%m')", $month)
                ->selectSum('amount')
                ->get()->getRow()->amount ?? 0;

            $total_expense = $ExpenseModel
                ->where("DATE_FORMAT(expense_date, '%Y-%m')", $month)
                ->selectSum('amount')
                ->get()->getRow()->amount ?? 0;

            // 2. Trends (Last 6 Months)
            $trends = [];
            for ($i = 5; $i >= 0; $i--) {
                $m = date('Y-m', strtotime("-$i month", strtotime($month . "-01")));
                $m_label = date('M', strtotime($m . "-01"));

                $inc = $IncomeModel
                    ->where("DATE_FORMAT(income_date, '%Y-%m')", $m)
                    ->selectSum('amount')->get()->getRow()->amount ?? 0;
                $exp = $ExpenseModel
                    ->where("DATE_FORMAT(expense_date, '%Y-%m')", $m)
                    ->selectSum('amount')->get()->getRow()->amount ?? 0;

                $trends[] = [
                    'month_short' => $m_label,
                    'income' => (float)$inc,
                    'expense' => (float)$exp
                ];
            }

            // 3. Categories (Expenses for Donut Chart)
            $categories_raw = $ExpenseModel->select('category, SUM(amount) as amount')
                ->where("DATE_FORMAT(expense_date, '%Y-%m')", $month)
                ->groupBy('category')
                ->findAll();

            $categories = [];
            foreach ($categories_raw as $c) {
                $categories[] = [
                    'category' => $c['category'] ?? 'General',
                    'amount' => (float)$c['amount'],
                    'percentage' => $total_expense > 0 ? round(($c['amount'] / $total_expense) * 100, 1) : 0
                ];
            }

            // 4. Budgets vs Realization
            $budgets_raw = $BudgetModel->select('category, SUM(amount) as amount')
                ->where("DATE_FORMAT(budget_month, '%Y-%m')", $month)
                ->groupBy('category')
                ->findAll();

            $budgets = [];
            foreach ($budgets_raw as $b) {
                $actual = $ExpenseModel
                    ->where('category', $b['category'])
                    ->where("DATE_FORMAT(expense_date, '%Y-%m')", $month)
                    ->selectSum('amount')->get()->getRow()->amount ?? 0;

                $budgets[] = [
                    'category_name' => $b['category'],
                    'budget_amount' => (float)$b['amount'],
                    'actual_amount' => (float)$actual
                ];
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'summary' => [
                        'total_income' => (float)$total_income,
                        'total_expense' => (float)$total_expense,
                        'net_balance' => (float)($total_income - $total_expense),
                        'expense_ratio' => ($total_income > 0 ? round(($total_expense / $total_income) * 100, 1) : 0) . '%'
                    ],
                    'trends' => $trends,
                    'categories' => $categories,
                    'budgets' => $budgets
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_personal_finance_transactions()
    {
        try {
            $type    = $this->request->getVar('type'); // income/expense
            $month   = $this->request->getVar('month_year');
            $limit   = $this->request->getVar('limit') ?? 10;
            $offset  = $this->request->getVar('offset') ?? 0;

            if ($type == 'income') {
                $Model = new \App\Models\PersonalIncomeModel();
                $date_field = 'income_date';
            } else {
                $Model = new \App\Models\PersonalExpenseModel();
                $date_field = 'expense_date';
            }

            $query = $Model;
            if ($month) {
                $query->where("DATE_FORMAT($date_field, '%Y-%m')", $month);
            }

            $total = $query->countAllResults(false);
            $data = $query->orderBy($date_field, 'DESC')->findAll($limit, $offset);

            return $this->respond(['status' => true, 'total' => $total, 'data' => $data]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store_personal_finance_transaction()
    {
        try {
            $type = $this->request->getVar('transaction_type');
            $data = [
                'user_id' => 2, // Universal Default ID
                'category' => $this->request->getVar('category'),
                'amount' => $this->request->getVar('amount'),
                'description' => $this->request->getVar('description'),
                'payment_method' => $this->request->getVar('payment_method'),
            ];

            if ($type == 'income') {
                $Model = new \App\Models\PersonalIncomeModel();
                $data['income_date'] = $this->request->getVar('transaction_date') ?: date('Y-m-d');
            } else {
                $Model = new \App\Models\PersonalExpenseModel();
                $data['expense_date'] = $this->request->getVar('transaction_date') ?: date('Y-m-d');
            }

            if ($Model->insert($data)) {
                return $this->respond(['status' => true, 'message' => 'Transaksi berhasil disimpan']);
            }
            return $this->respond(['status' => false, 'message' => 'Gagal menyimpan transaksi'], 500);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update_personal_finance_transaction()
    {
        try {
            $id = $this->request->getVar('id');
            $type = $this->request->getVar('transaction_type');
            $data = [
                'category' => $this->request->getVar('category'),
                'amount' => $this->request->getVar('amount'),
                'description' => $this->request->getVar('description'),
                'payment_method' => $this->request->getVar('payment_method'),
            ];

            if ($type == 'income') {
                $Model = new \App\Models\PersonalIncomeModel();
                $data['income_date'] = $this->request->getVar('transaction_date');
            } else {
                $Model = new \App\Models\PersonalExpenseModel();
                $data['expense_date'] = $this->request->getVar('transaction_date');
            }

            if ($Model->update($id, $data)) {
                return $this->respond(['status' => true, 'message' => 'Transaksi berhasil diperbarui']);
            }
            return $this->respond(['status' => false, 'message' => 'Gagal memperbarui transaksi'], 500);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_personal_finance_transaction()
    {
        try {
            $id = $this->request->getVar('id');
            $type = $this->request->getVar('transaction_type');

            if ($type == 'income') {
                $Model = new \App\Models\PersonalIncomeModel();
            } else {
                $Model = new \App\Models\PersonalExpenseModel();
            }

            if ($Model->delete($id)) {
                return $this->respond(['status' => true, 'message' => 'Transaksi berhasil dihapus']);
            }
            return $this->respond(['status' => false, 'message' => 'Gagal menghapus transaksi'], 500);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store_personal_budget()
    {
        try {
            $category = $this->request->getVar('category');
            $amount = $this->request->getVar('amount');
            $month = $this->request->getVar('budget_month'); // YYYY-MM

            if (!$category || !$amount || !$month) {
                return $this->respond(['status' => 'error', 'message' => 'Data tidak lengkap'], 400);
            }

            $BudgetModel = new \App\Models\PersonalBudgetModel();

            // Format month YYYY-MM-01
            $budget_date = $month . "-01";

            // Check if already exists for this category and month (Global/Universal)
            $existing = $BudgetModel
                ->where('category', $category)
                ->where("DATE_FORMAT(budget_month, '%Y-%m')", $month)
                ->first();

            if ($existing) {
                // ATOMIC UPDATE: amount = amount + new_amount
                $BudgetModel->set('amount', 'amount + ' . (float)$amount, false)
                    ->where('id', $existing['id'])
                    ->update();
                $msg = 'Anggaran berhasil ditambahkan (akumulasi)';
            } else {
                $BudgetModel->insert([
                    'user_id' => 2, // Universal Default ID
                    'category' => $category,
                    'amount' => $amount,
                    'budget_month' => $budget_date
                ]);
                $msg = 'Anggaran berhasil diset';
            }

            return $this->respond(['status' => 'success', 'message' => $msg]);
        } catch (\Exception $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_personal_budget()
    {
        try {
            $category = $this->request->getVar('category');
            $month    = $this->request->getVar('budget_month'); // YYYY-MM

            if (!$category || !$month) {
                return $this->respond(['status' => 'error', 'message' => 'Data tidak lengkap'], 400);
            }

            $BudgetModel = new \App\Models\PersonalBudgetModel();

            $BudgetModel
                ->where('category', $category)
                ->where("DATE_FORMAT(budget_month, '%Y-%m')", $month)
                ->delete();

            return $this->respond(['status' => 'success', 'message' => 'Anggaran berhasil dihapus']);
        } catch (\Exception $e) {
            return $this->respond(['status' => 'error', 'message' => 'Gagal menghapus anggaran'], 500);
        }
    }

    public function update_personal_budget()
    {
        try {
            $category = $this->request->getVar('category');
            $amount   = $this->request->getVar('amount');
            $month    = $this->request->getVar('budget_month'); // YYYY-MM

            if (!$category || !$amount || !$month) {
                return $this->respond(['status' => 'error', 'message' => 'Data tidak lengkap'], 400);
            }

            $BudgetModel = new \App\Models\PersonalBudgetModel();

            // Format month YYYY-MM-01
            $budget_date = $month . "-01";

            // Update existing budget for this category and month (Universal)
            $BudgetModel
                ->where('category', $category)
                ->where("DATE_FORMAT(budget_month, '%Y-%m')", $month)
                ->set(['amount' => $amount, 'budget_month' => $budget_date])
                ->update();

            return $this->respond(['status' => 'success', 'message' => 'Anggaran berhasil diperbarui']);
        } catch (\Exception $e) {
            return $this->respond(['status' => 'error', 'message' => 'Gagal memperbarui anggaran'], 500);
        }
    }

    public function get_personal_finance_report()
    {
        try {
            $year = $this->request->getVar('year') ?: date('Y');

            $IncomeModel  = new \App\Models\PersonalIncomeModel();
            $ExpenseModel = new \App\Models\PersonalExpenseModel();

            // 1. Monthly Summary for the Year (Universal: no user_id filter)
            $monthly = [];
            for ($i = 1; $i <= 12; $i++) {
                $m = $year . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);
                $m_label = date('M', mktime(0, 0, 0, $i, 1));

                $inc = $IncomeModel
                    ->where("DATE_FORMAT(income_date, '%Y-%m')", $m)
                    ->selectSum('amount')->get()->getRow()->amount ?? 0;
                $exp = $ExpenseModel
                    ->where("DATE_FORMAT(expense_date, '%Y-%m')", $m)
                    ->selectSum('amount')->get()->getRow()->amount ?? 0;

                $monthly[] = [
                    'month_short' => $m_label,
                    'income' => (float)$inc,
                    'expense' => (float)$exp,
                    'net' => (float)($inc - $exp)
                ];
            }

            // 2. Yearly Totals
            $total_income = array_sum(array_column($monthly, 'income'));
            $total_expense = array_sum(array_column($monthly, 'expense'));

            // 3. Yearly Category Breakdown (Bypass Model methods to avoid TypeError & filter)
            $income_by_cat = $IncomeModel->select('category, SUM(amount) as total')
                ->where("YEAR(income_date)", $year)
                ->groupBy('category')
                ->orderBy('total', 'DESC')
                ->findAll();

            $expense_by_cat = $ExpenseModel->select('category, SUM(amount) as total')
                ->where("YEAR(expense_date)", $year)
                ->groupBy('category')
                ->orderBy('total', 'DESC')
                ->findAll();

            return $this->respond([
                'status' => true,
                'data' => [
                    'year' => $year,
                    'summary' => [
                        'total_income' => (float)$total_income,
                        'total_expense' => (float)$total_expense,
                        'net_balance' => (float)($total_income - $total_expense),
                    ],
                    'monthly' => $monthly,
                    'income_by_cat' => $income_by_cat,
                    'expense_by_cat' => $expense_by_cat
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function export_personal_finance()
    {
        try {
            $year = $this->request->getVar('year') ?: date('Y');
            $format = $this->request->getVar('format') ?: 'excel';

            $IncomeModel  = new \App\Models\PersonalIncomeModel();
            $ExpenseModel = new \App\Models\PersonalExpenseModel();

            // Fetch Data (Universal)
            $monthly = [];
            for ($i = 1; $i <= 12; $i++) {
                $m = $year . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);
                $m_label = date('M', mktime(0, 0, 0, $i, 1));
                $inc = $IncomeModel->where("DATE_FORMAT(income_date, '%Y-%m')", $m)->selectSum('amount')->get()->getRow()->amount ?? 0;
                $exp = $ExpenseModel->where("DATE_FORMAT(expense_date, '%Y-%m')", $m)->selectSum('amount')->get()->getRow()->amount ?? 0;
                $monthly[] = ['label' => $m_label, 'income' => (float)$inc, 'expense' => (float)$exp, 'net' => (float)($inc - $exp)];
            }

            $income_by_cat = $IncomeModel->select('category, SUM(amount) as total')->where("YEAR(income_date)", $year)->groupBy('category')->orderBy('total', 'DESC')->findAll();
            $expense_by_cat = $ExpenseModel->select('category, SUM(amount) as total')->where("YEAR(expense_date)", $year)->groupBy('category')->orderBy('total', 'DESC')->findAll();

            $total_income = array_sum(array_column($monthly, 'income'));
            $total_expense = array_sum(array_column($monthly, 'expense'));

            // Build HTML
            $html = '
            <html>
            <head>
                <style>
                    body { font-family: sans-serif; color: #333; }
                    .header { text-align: center; margin-bottom: 30px; }
                    .header h1 { margin: 0; color: #1a73e8; }
                    .header p { margin: 5px 0; color: #666; }
                    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                    th, td { border: 1px solid #ddd; padding: 12px 8px; text-align: left; }
                    th { background-color: #f8f9fa; font-weight: bold; }
                    .text-right { text-align: right; }
                    .income { color: #28a745; }
                    .expense { color: #dc3545; }
                    .total-row { font-weight: bold; background-color: #f1f3f4; }
                    .section-title { font-size: 18px; font-weight: bold; margin: 20px 0 10px 0; border-bottom: 2px solid #1a73e8; padding-bottom: 5px; }
                </style>
            </head>
            <body>
                <div class="header">
                    <h1>Laporan Keuangan Pribadi</h1>
                    <p>Tahun Anggaran: ' . $year . '</p>
                    <p>Dicetak pada: ' . date('d M Y H:i') . '</p>
                </div>

                <div class="section-title">Ringkasan Tahunan</div>
                <table>
                    <tr>
                        <th>Deskripsi</th>
                        <th class="text-right">Jumlah</th>
                    </tr>
                    <tr>
                        <td>Total Pemasukan</td>
                        <td class="text-right income">Rp ' . number_format($total_income, 0, ',', '.') . '</td>
                    </tr>
                    <tr>
                        <td>Total Pengeluaran</td>
                        <td class="text-right expense">Rp ' . number_format($total_expense, 0, ',', '.') . '</td>
                    </tr>
                    <tr class="total-row">
                        <td>Saldo Bersih</td>
                        <td class="text-right ' . ($total_income >= $total_expense ? 'income' : 'expense') . '">Rp ' . number_format($total_income - $total_expense, 0, ',', '.') . '</td>
                    </tr>
                </table>

                <div class="section-title">Rincian Bulanan</div>
                <table>
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th class="text-right">Pemasukan</th>
                            <th class="text-right">Pengeluaran</th>
                            <th class="text-right">Saldo</th>
                        </tr>
                    </thead>
                    <tbody>';
            foreach ($monthly as $row) {
                $html .= '
                        <tr>
                            <td>' . $row['label'] . '</td>
                            <td class="text-right income">Rp ' . number_format($row['income'], 0, ',', '.') . '</td>
                            <td class="text-right expense">Rp ' . number_format($row['expense'], 0, ',', '.') . '</td>
                            <td class="text-right">Rp ' . number_format($row['net'], 0, ',', '.') . '</td>
                        </tr>';
            }
            $html .= '
                    </tbody>
                </table>

                <div style="page-break-before: always;"></div>

                <div class="section-title">Pemasukan Per Kategori</div>
                <table>
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>';
            foreach ($income_by_cat as $cat) {
                $html .= '
                        <tr>
                            <td>' . ($cat['category'] ?: 'Lainnya') . '</td>
                            <td class="text-right income">Rp ' . number_format($cat['total'], 0, ',', '.') . '</td>
                        </tr>';
            }
            $html .= '
                    </tbody>
                </table>

                <div class="section-title">Pengeluaran Per Kategori</div>
                <table>
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>';
            foreach ($expense_by_cat as $cat) {
                $html .= '
                        <tr>
                            <td>' . ($cat['category'] ?: 'Lainnya') . '</td>
                            <td class="text-right expense">Rp ' . number_format($cat['total'], 0, ',', '.') . '</td>
                        </tr>';
            }
            $html .= '
                    </tbody>
                </table>
            </body>
            </html>';

            $filename = "Laporan_Keuangan_Pribadi_" . $year . "_" . date('YmdHis');

            if ($format == 'pdf') {
                $options = new Options();
                $options->set('isHtml5ParserEnabled', true);
                $options->set('isRemoteEnabled', true);
                
                $dompdf = new Dompdf($options);
                $dompdf->loadHtml($html);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();
                
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
                echo $dompdf->output();
                exit;
            } else {
                // Excel Mode (HTML table approach)
                header("Content-type: application/vnd.ms-excel");
                header("Content-Disposition: attachment; filename=" . $filename . ".xls");
                header("Pragma: no-cache");
                header("Expires: 0");
                echo $html;
                exit;
            }

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_personal_finance_metadata()
    {
        try {

            // Basic categories
            $categories = [
                'Food' => ['icon' => 'fastfood', 'color' => '#FF7043'],
                'Shopping' => ['icon' => 'shopping_bag', 'color' => '#EC407A'],
                'Transport' => ['icon' => 'directions_car', 'color' => '#42A5F5'],
                'Bills' => ['icon' => 'receipt_long', 'color' => '#FFA726'],
                'Entertainment' => ['icon' => 'confirmation_number', 'color' => '#AB47BC'],
                'Education' => ['icon' => 'school', 'color' => '#26A69A'],
                'Health' => ['icon' => 'medical_services', 'color' => '#66BB6A'],
                'Other' => ['icon' => 'more_horiz', 'color' => '#78909C'],
            ];

            return $this->respond([
                'status' => true,
                'data' => [
                    'categories' => $categories,
                    'payment_methods' => ['Cash', 'Bank Transfer', 'E-Wallet', 'Credit Card']
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function intercom_get_company()
    {
        try {
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            return $this->respond([
                'status' => true,
                'company_id' => $company_id
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function intercom_send()
    {
        try {
            $user_id    = $this->request->getPost('user_id');
            $message    = $this->request->getPost('message');
            $company_id = $this->request->getPost('company_id');

            if (!$user_id || !$message) {
                return $this->respond(['status' => false, 'message' => 'User ID and Message are required'], 400);
            }

            if (!$this->check_mobile_resource($user_id, 'mobile_intercom_send')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk mengirim pesan intercom'], 403);
            }

            if (!$company_id) {
                $db = \Config\Database::connect();
                $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
                $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;
            }

            $db = \Config\Database::connect();
            $db->table('intercom_messages')->insert([
                'company_id' => $company_id,
                'sender_id'  => $user_id, // user_id dari params adalah sender_id di tabel
                'message'    => $message,
                'is_played'  => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            return $this->respond(['status' => true, 'message' => 'Pesan terkirim ke speaker rumah']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function intercom_history()
    {
        try {
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

            if (!$this->check_mobile_resource($user_id, 'mobile_intercom_view')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki akses untuk melihat riwayat intercom'], 403);
            }

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            $history = $db->table('intercom_messages m')
                ->select('m.*, u.first_name, u.last_name')
                ->join('ci_erp_users u', 'm.sender_id = u.user_id', 'left')
                ->where('m.company_id', $company_id)
                ->orderBy('m.created_at', 'DESC')
                ->limit(30)
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data' => $history
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function intercom_presets()
    {
        try {
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            $presets = $db->table('intercom_presets')
                ->select('id, company_id, icon, message, message as name, created_at')
                ->where('company_id', $company_id)
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data' => $presets
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function intercom_add_preset()
    {
        try {
            $user_id = $this->request->getPost('user_id');
            $message = trim((string) $this->request->getPost('message'));
            $icon = trim((string) $this->request->getPost('icon')) ?: '💬';

            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            if ($message === '') {
                return $this->respond(['status' => false, 'message' => 'Preset message is required'], 400);
            }

            if (!$this->check_mobile_resource($user_id, 'mobile_intercom_send')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk menambah preset intercom'], 403);
            }

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            $db->table('intercom_presets')->insert([
                'company_id' => $company_id,
                'icon' => $icon,
                'message' => $message,
            ]);

            return $this->respond([
                'status' => true,
                'message' => 'Preset berhasil ditambahkan',
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Get dynamic maintenance settings (Admin Only)
     */
    public function get_maintenance_settings()
    {
        try {
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

            // Basic role check (Role 40 = Admin)
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user || (int)$user['user_role_id'] !== 40) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized'], 403);
            }

            $settingsModel = new \App\Models\MobileSettingsModel();
            
            return $this->respond([
                'status' => true,
                'data' => [
                    'is_maintenance'      => (int)$settingsModel->getSetting('is_maintenance', 0),
                    'whitelist_role_ids'  => $settingsModel->getSetting('whitelist_role_ids', '40'),
                    'maintenance_message' => $settingsModel->getSetting('maintenance_message', 'Aplikasi sedang dalam pemeliharaan.')
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update dynamic maintenance settings (Admin Only)
     */
    public function update_maintenance_settings()
    {
        try {
            $user_id = $this->request->getPost('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

            // Basic role check
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user || (int)$user['user_role_id'] !== 40) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized'], 403);
            }

            $settingsModel = new \App\Models\MobileSettingsModel();
            
            $is_maintenance = $this->request->getPost('is_maintenance');
            $whitelist      = $this->request->getPost('whitelist_role_ids');
            $message        = $this->request->getPost('maintenance_message');

            if ($is_maintenance !== null) {
                $settingsModel->updateSetting('is_maintenance', $is_maintenance);
            }
            if ($whitelist !== null) {
                $settingsModel->updateSetting('whitelist_role_ids', $whitelist);
            }
            if ($message !== null) {
                $settingsModel->updateSetting('maintenance_message', $message);
            }

            return $this->respond(['status' => true, 'message' => 'Pengaturan maintenance berhasil diperbarui']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_ai_knowledge()
    {
        try {
            $limit = $this->request->getGet('limit') ?: 10;
            $page  = $this->request->getGet('page') ?: 1;
            $offset = ($page - 1) * $limit;
            $search = $this->request->getGet('search');

            $knowledgeModel = new \App\Models\AIKnowledgeModel();
            
            $builder = $knowledgeModel->where('aktif', 1);

            if ($search) {
                $builder->groupStart()
                        ->like('judul', $search)
                        ->orLike('isi', $search)
                        ->orLike('kategori', $search)
                        ->groupEnd();
            }

            $total = $builder->countAllResults(false);
            $list  = $builder->orderBy('kategori', 'ASC')
                             ->orderBy('judul', 'ASC')
                             ->limit($limit, $offset)
                             ->findAll();

            return $this->respond([
                'status' => true,
                'data'   => $list,
                'pagination' => [
                    'total' => $total,
                    'limit' => (int)$limit,
                    'page'  => (int)$page
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond([
                'status'  => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function save_ai_knowledge()
    {
        try {
            $id       = $this->request->getPost('id');
            $kategori = $this->request->getPost('kategori');
            $judul    = $this->request->getPost('judul');
            $isi      = $this->request->getPost('isi');
            $user_id  = $this->request->getPost('user_id');

            if (!$kategori || !$judul || !$isi) {
                return $this->respond([
                    'status'  => false,
                    'message' => 'Kategori, Judul, dan Isi wajib diisi'
                ], 400);
            }

            $knowledgeModel = new \App\Models\AIKnowledgeModel();
            
            $data = [
                'kategori'   => $kategori,
                'judul'      => $judul,
                'isi'        => $isi,
                'user_id'    => $user_id,
                'aktif'      => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            if ($id) {
                $knowledgeModel->update($id, $data);
                $message = 'Knowledge berhasil diperbarui';
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                $knowledgeModel->insert($data);
                $message = 'Knowledge berhasil ditambahkan';
            }

            return $this->respond([
                'status'  => true,
                'message' => $message
            ]);
        } catch (\Exception $e) {
            return $this->respond([
                'status'  => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function delete_ai_knowledge()
    {
        try {
            $id = $this->request->getPost('id');
            if (!$id) {
                return $this->respond([
                    'status'  => false,
                    'message' => 'ID required'
                ], 400);
            }

            $knowledgeModel = new \App\Models\AIKnowledgeModel();
            $knowledgeModel->update($id, ['aktif' => 0]);

            return $this->respond([
                'status'  => true,
                'message' => 'Knowledge berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return $this->respond([
                'status'  => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function get_quicksend_data()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID required'], 400);
        }

        if (!$this->check_mobile_resource($user_id, 'mobile_quicksend_view')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk melihat modul ini.'], 200);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $company_id = $user['company_id'];

            $contacts = $db->table('ci_qs_contacts')
                ->where('company_id', $company_id)
                ->where('is_active', 1)
                ->orderBy('urutan', 'ASC')
                ->get()->getResultArray();

            foreach ($contacts as &$con) {
                $con['items'] = $db->table('ci_qs_items')
                    ->where('contact_id', $con['id'])
                    ->orderBy('urutan', 'ASC')
                    ->get()->getResultArray();
            }

            return $this->respond([
                'status' => true,
                'data' => $contacts
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function send_quicksend_wa()
    {
        $user_id    = $this->request->getPost('user_id');
        $contact_id = $this->request->getPost('contact_id');
        $phone      = $this->request->getPost('phone');
        $message    = $this->request->getPost('message');

        if (!$user_id || !$phone || !$message) {
            return $this->respond(['status' => false, 'message' => 'Missing required fields'], 400);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            
            // Re-use _send_otp_wa helper for general messaging
            $result = $this->_send_otp_wa($phone, $message);

            if ($result === true) {
                $db->table('ci_qs_history')->insert([
                    'company_id' => $user['company_id'] ?? 0,
                    'contact_id' => $contact_id,
                    'user_id'    => $user_id,
                    'no_hp'      => $phone,
                    'isi_pesan'  => $message,
                    'status'     => 'success',
                    'created_at' => date('Y-m-d H:i:s')
                ]);

                return $this->respond(['status' => true, 'message' => 'Message sent'], 200);
            } else {
                $db->table('ci_qs_history')->insert([
                    'company_id' => $user['company_id'] ?? 0,
                    'contact_id' => $contact_id,
                    'user_id'    => $user_id,
                    'no_hp'      => $phone,
                    'isi_pesan'  => $message,
                    'status'     => 'failed',
                    'error_msg'  => (string)$result,
                    'created_at' => date('Y-m-d H:i:s')
                ]);

                return $this->respond(['status' => false, 'message' => 'Failed to send: ' . $result], 500);
            }
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function save_quicksend_contact()
    {
        try {
            $userId = $this->request->getPost('user_id');
            if (!$userId) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $UsersModel = new \App\Models\UsersModel();
            $user = $UsersModel->where('user_id', $userId)->first();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            if (!$this->check_mobile_resource($userId, 'mobile_quicksend_add')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk menambah kontak.'], 200);
            }

            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user['user_id'];

            $nama     = $this->request->getPost('nama');
            $no_hp    = $this->request->getPost('no_hp');
            $greeting = $this->request->getPost('greeting') ?: 'Halo';
            $icon     = $this->request->getPost('icon_emoji') ?: '💬';
            $color    = $this->request->getPost('color') ?: '#7E57C2';
            $template = $this->request->getPost('msg_template') ?: '';

            $itemsJson = $this->request->getPost('items');
            $items     = json_decode($itemsJson, true) ?? [];

            if (empty($nama) || empty($no_hp)) {
                return $this->respond(['status' => false, 'message' => 'Nama dan No HP wajib diisi.'], 400);
            }

            $db = \Config\Database::connect();
            $db->transStart();

            $max = $db->table('ci_qs_contacts')->where('company_id', $company_id)->selectMax('urutan')->get()->getRow();

            $db->table('ci_qs_contacts')->insert([
                'company_id'   => $company_id,
                'nama'         => $nama,
                'no_hp'        => $no_hp,
                'greeting'     => $greeting,
                'icon_emoji'   => $icon,
                'color'        => $color,
                'msg_template' => $template,
                'is_active'    => 1,
                'urutan'       => ($max->urutan ?? 0) + 1,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
            $contactId = $db->insertID();

            foreach ($items as $idx => $item) {
                if (!empty($item['nama_item'])) {
                    $db->table('ci_qs_items')->insert([
                        'contact_id' => $contactId,
                        'nama_item'  => $item['nama_item'],
                        'satuan'     => isset($item['satuan']) ? trim(strval($item['satuan'])) : '',
                        'urutan'     => $idx + 1,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Gagal menyimpan data.'], 500);
            }
            
            return $this->respond([
                'status' => true, 
                'message' => 'Kontak dan pesanan berhasil disimpan.',
                'contact_id' => $contactId
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
    public function delete_quicksend_contact()
    {
        $contactId = $this->request->getPost('contact_id');
        $userId    = $this->request->getPost('user_id');
        if (!$contactId || !$userId) {
            return $this->respond(['status' => false, 'message' => 'ID kontak dan User ID wajib diisi'], 400);
        }

        if (!$this->check_mobile_resource($userId, 'mobile_quicksend_delete')) {
            return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk menghapus kontak.'], 200);
        }

        try {
            $db = \Config\Database::connect();
            $db->transStart();
            
            // Delete items first
            $db->table('ci_qs_items')->where('contact_id', $contactId)->delete();
            
            // Delete contact
            $db->table('ci_qs_contacts')->where('id', $contactId)->delete();
            
            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Gagal menghapus data dari database.'], 500);
            }

            return $this->respond(['status' => true, 'message' => 'Kontak berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_projects()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);


            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);

            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];
            
            $builder = $db->table('ci_projectss as p')
                ->select('p.*, d.department_name')
                ->join('ci_departments as d', 'd.department_id = p.department_id', 'left');

            // Basic filtering by company/client
            if ($user['user_type'] == 'staff') {
                $builder->where('p.company_id', $user['company_id']);
            } else if ($user['user_type'] == 'company') {
                $builder->where('p.company_id', $user['user_id']);
            } else if ($user['user_type'] == 'customer') {
                $builder->where('p.client_id', $user_id);
            }

            // Role Access Control for Projects
            if (!$this->check_mobile_resource($user_id, 'mobile_projects_view')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki akses ke modul Project.'], 403);
            }

            $view_all = false;
            if ($user['user_type'] == 'super_user') {
                $view_all = true;
            } else {
                $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRowArray();
                if ($role) {
                    $resources = explode(',', $role['role_resources'] ?? '');
                    $view_all = (($role['role_access'] ?? '') == '1' || ($role['role_resources'] ?? '') == 'all' || in_array('mobile_projects_view_all', $resources));
                } else if ($user['user_role_id'] == 0) {
                    $view_all = true;
                }
            }

            if (!$view_all) {
                $user_detail = $db->table('ci_erp_users_details')->where('user_id', $user_id)->get()->getRowArray();
                $user_department_id = $user_detail['department_id'] ?? 0;
                
                if ($user_department_id > 0) {
                    $builder->where('p.department_id', $user_department_id);
                } else {
                    $builder->where('p.project_id', -1);
                }
            }

            // Search filter
            $search = $this->request->getVar('search');
            if (!empty($search)) {
                $builder->like('p.title', $search);
            }

            // Department filter
            $department_id = $this->request->getVar('department_id');
            if (!empty($department_id)) {
                $builder->where('p.department_id', $department_id);
            }

            // Pagination
            $limit = $this->request->getVar('limit') ?? 10;
            $page = $this->request->getVar('page') ?? 1;
            $offset = ($page - 1) * $limit;

            $total_count = $builder->countAllResults(false);
            $projects = $builder->orderBy('p.project_id', 'DESC')->limit($limit, $offset)->get()->getResultArray();

            // Resolve assigned_to IDs to usernames
            foreach ($projects as &$p) {
                $p['assigned_to_ids'] = $p['assigned_to'];
                if (!empty($p['assigned_to'])) {
                    $ids = explode(',', $p['assigned_to']);
                    $users = $db->table('ci_erp_users')
                        ->select('username, first_name, last_name')
                        ->whereIn('user_id', $ids)
                        ->get()
                        ->getResultArray();
                    
                    $names = [];
                    foreach ($users as $u) {
                        $names[] = $u['username'] ?? ($u['first_name'] . ' ' . $u['last_name']);
                    }
                    $p['assigned_to'] = implode(', ', $names);
                } else {
                    $p['assigned_to'] = '-';
                }
            }

            return $this->respond(['status' => true, 'data' => $projects, 'total_count' => $total_count]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_project_details()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $project_id = $this->request->getVar('project_id');

            if (!$user_id || !$project_id) return $this->respond(['status' => false, 'message' => 'User ID and Project ID are required.'], 400);

            $project = $db->table('ci_projectss p')
                ->select('p.*, d.department_name, u.first_name as client_name, u.last_name as client_last_name')
                ->join('ci_departments as d', 'd.department_id = p.department_id', 'left')
                ->join('ci_erp_users as u', 'u.user_id = p.client_id', 'left')
                ->where('p.project_id', $project_id)
                ->get()->getRowArray();

            if (!$project) return $this->respond(['status' => false, 'message' => 'Project not found.'], 404);

            // Resolve member names
            $assigned_ids = explode(',', $project['assigned_to'] ?? '');
            $members = [];
            foreach ($assigned_ids as $uid) {
                $uid = trim($uid);
                if (empty($uid)) continue;
                $u = $db->table('ci_erp_users')->where('user_id', $uid)->get()->getRowArray();
                if ($u) {
                    $members[] = [
                        'user_id' => $u['user_id'],
                        'name' => $u['first_name'] . ' ' . $u['last_name'],
                        'profile_photo' => $u['profile_photo'] ? base_url('public/uploads/users/' . $u['profile_photo']) : null
                    ];
                }
            }
            $project['members'] = $members;
            $project['summary'] = html_entity_decode($project['summary'] ?? '');
            $project['description'] = html_entity_decode($project['description'] ?? '');

            return $this->respond(['status' => true, 'data' => $project]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update_project_details()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $project_id = $this->request->getPost('project_id');

            if (!$user_id || !$project_id) return $this->respond(['status' => false, 'message' => 'User ID and Project ID are required.'], 400);

            if (!$this->check_mobile_resource($user_id, 'mobile_projects_edit')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk mengubah Proyek.'], 403);
            }

            $update = [
                'title'            => $this->request->getPost('title'),
                'department_id'    => $this->request->getPost('department_id'),
                'start_date'       => $this->request->getPost('start_date'),
                'end_date'         => $this->request->getPost('end_date'),
                'summary'          => $this->request->getPost('summary'),
                'description'      => $this->request->getPost('description'),
                'priority'         => $this->request->getPost('priority'),
                'status'           => $this->request->getPost('status'),
                'assigned_to'      => $this->request->getPost('assigned_to'),
                'project_progress' => $this->request->getPost('project_progress'),
                'budget_hours'     => $this->request->getPost('estimated_hour'),
            ];

            // Filter out nulls
            $update = array_filter($update, function($val) { return $val !== null; });

            if (empty($update)) return $this->respond(['status' => false, 'message' => 'No data to update.'], 400);

            $db->table('ci_projectss')->where('project_id', $project_id)->update($update);

            return $this->respond(['status' => true, 'message' => 'Proyek berhasil diperbarui.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_project_stats()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);

            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];
            
            $builder = $db->table('ci_projectss');

            if ($user['user_type'] == 'staff') {
                $builder->where('company_id', $user['company_id']);
            } else if ($user['user_type'] == 'company') {
                $builder->where('company_id', $user['user_id']);
            } else if ($user['user_type'] == 'customer') {
                $builder->where('client_id', $user_id);
            }

            // Search filter
            $search = $this->request->getVar('search');
            if (!empty($search)) {
                $builder->like('title', $search);
            }

            // Department filter
            $department_id = $this->request->getVar('department_id');
            if (!empty($department_id)) {
                $builder->where('department_id', $department_id);
            }

            $projects = $builder->get()->getResultArray();

            $not_started = 0;
            $in_progress = 0;
            $completed = 0;
            $hold = 0;

            foreach ($projects as $r) {
                if ($r['status'] == 0) {
                    $not_started++;
                } else if ($r['status'] == 1) {
                    $in_progress++;
                } else if ($r['status'] == 2) {
                    $completed++;
                } else if ($r['status'] == 4) {
                    $hold++;
                }
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'not_started' => $not_started,
                    'in_progress' => $in_progress,
                    'completed'   => $completed,
                    'hold'        => $hold,
                    'total'       => count($projects)
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_tasks()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $project_id = $this->request->getVar('project_id');
            $department_id = $this->request->getVar('department_id');
            
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);


            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);

            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $limit = $this->request->getVar('limit') ?? 10;
            $page = $this->request->getVar('page') ?? 1;
            $offset = ($page - 1) * $limit;

            $builder = $db->table('ci_tasks t')
                ->select('t.*, p.title as project_name')
                ->join('ci_projectss p', 't.project_id = p.project_id', 'left')
                ->where('t.company_id', $company_id);

            if ($project_id) {
                $builder->where('t.project_id', $project_id);
            }

            if (!empty($department_id)) {
                $builder->where('p.department_id', $department_id);
            }

            // Search filter
            $search = $this->request->getVar('search');
            if (!empty($search)) {
                $builder->like('t.task_name', $search);
            }

            // Role Access Control for Tasks
            $view_all = false;
            if ($user['user_type'] == 'super_user') {
                $view_all = true;
            } else {
                $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRowArray();
                if ($role) {
                    $resources = explode(',', $role['role_resources'] ?? '');
                    $view_all = (($role['role_access'] ?? '') == '1' || ($role['role_resources'] ?? '') == 'all' || in_array('mobile_tasks_view_all', $resources));
                } else if ($user['user_role_id'] == 0) {
                    $view_all = true;
                }
            }

            if (!$view_all) {
                // Get user department
                $user_detail = $db->table('ci_erp_users_details')->where('user_id', $user_id)->get()->getRowArray();
                $user_department_id = $user_detail['department_id'] ?? 0;

                if ($user_department_id > 0) {
                    $builder->where('p.department_id', $user_department_id);
                } else {
                    // If no department assigned to user, show nothing
                    $builder->where('t.task_id', -1);
                }
            }

            // Get total count before applying limit
            $total_count = $builder->countAllResults(false);

            // Calculate status counts (from the filtered set but without pagination)
            $counts_builder = $db->table('ci_tasks t')
                ->join('ci_projectss p', 't.project_id = p.project_id', 'left')
                ->where('t.company_id', $company_id);
            
            if ($project_id) {
                $counts_builder->where('t.project_id', $project_id);
            }
            if (!empty($department_id)) {
                $counts_builder->where('p.department_id', $department_id);
            }

            // Apply same permission filter to counts
            if (!$view_all) {
                if (isset($user_department_id) && $user_department_id > 0) {
                    $counts_builder->where('p.department_id', $user_department_id);
                } else {
                    $counts_builder->where('t.task_id', -1);
                }
            }

            $all_status = $counts_builder->select('task_status, COUNT(*) as count')->groupBy('task_status')->get()->getResultArray();
            
            $status_counts = [
                'completed' => 0,
                'in_progress' => 0,
                'not_started' => 0,
                'on_hold' => 0
            ];
            foreach ($all_status as $row) {
                if ($row['task_status'] == '2') $status_counts['completed'] = (int)$row['count'];
                if ($row['task_status'] == '1') $status_counts['in_progress'] = (int)$row['count'];
                if ($row['task_status'] == '0') $status_counts['not_started'] = (int)$row['count'];
                if ($row['task_status'] == '4') $status_counts['on_hold'] = (int)$row['count'];
            }

            $tasks = $builder->orderBy('t.task_id', 'DESC')
                ->limit($limit, $offset)
                ->get()
                ->getResultArray();

            // Resolve IDs to Names in batch
            $all_user_ids = [];
            foreach ($tasks as $t) {
                if (!empty($t['task_assignees'])) $all_user_ids = array_merge($all_user_ids, explode(',', $t['task_assignees']));
                if (!empty($t['assigned_to'])) $all_user_ids = array_merge($all_user_ids, explode(',', $t['assigned_to']));
            }
            $all_user_ids = array_unique(array_filter($all_user_ids));
            
            $user_map = [];
            if (!empty($all_user_ids)) {
                $users = $db->table('ci_erp_users')->select('user_id, username')
                    ->whereIn('user_id', $all_user_ids)->get()->getResultArray();
                foreach ($users as $u) {
                    $user_map[$u['user_id']] = $u['username'];
                }
            }

            foreach ($tasks as &$t) {
                $t['task_assignees_ids'] = $t['task_assignees'] ?? '';
                if (!empty($t['task_assignees'])) {
                    $ids = explode(',', $t['task_assignees']);
                    $names = [];
                    foreach ($ids as $id) { if (isset($user_map[$id])) $names[] = $user_map[$id]; }
                    $t['task_assignees'] = !empty($names) ? implode(', ', $names) : 'Semua Staff';
                } else {
                    $t['task_assignees'] = 'Semua Staff';
                }

                $t['assigned_to_ids'] = $t['assigned_to'] ?? '';
                if (!empty($t['assigned_to'])) {
                    $ids = explode(',', $t['assigned_to']);
                    $names = [];
                    foreach ($ids as $id) { if (isset($user_map[$id])) $names[] = $user_map[$id]; }
                    $t['assigned_to'] = implode(', ', $names);
                }
            }

            return $this->respond([
                'status' => true, 
                'data' => $tasks,
                'total_count' => $total_count,
                'status_counts' => $status_counts,
                'limit' => (int)$limit,
                'page' => (int)$page
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_task_details()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $task_id = $this->request->getVar('task_id');

            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            $task = $db->table('ci_tasks t')
                ->select('t.*, p.title as project_name')
                ->join('ci_projectss p', 't.project_id = p.project_id', 'left')
                ->where('t.task_id', $task_id)
                ->get()->getRowArray();

            if (!$task) return $this->respond(['status' => false, 'message' => 'Task not found.'], 404);

            // Resolve IDs to Names
            $task['task_assignees_ids'] = $task['task_assignees'] ?? '';
            if (!empty($task['task_assignees'])) {
                $assignee_ids = explode(',', $task['task_assignees']);
                $assignees = $db->table('ci_erp_users')->select('username')
                    ->whereIn('user_id', $assignee_ids)->get()->getResultArray();
                $assignee_names = [];
                foreach ($assignees as $u) { $assignee_names[] = $u['username']; }
                $task['task_assignees'] = implode(', ', $assignee_names);
            } else {
                $task['task_assignees'] = 'Semua Staff';
            }

            $task['assigned_to_ids'] = $task['assigned_to'] ?? '';
            if (!empty($task['assigned_to'])) {
                $team_ids = explode(',', $task['assigned_to']);
                $teams = $db->table('ci_erp_users')->select('username')
                    ->whereIn('user_id', $team_ids)->get()->getResultArray();
                $team_names = [];
                foreach ($teams as $u) { $team_names[] = $u['username']; }
                $task['assigned_to'] = implode(', ', $team_names);
            }

            return $this->respond(['status' => true, 'data' => $task]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function add_task()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);

            // Permission check
            if (!$this->check_mobile_resource($user_id, 'mobile_tasks_add')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk menambah tugas.'], 403);
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $data = [
                'company_id'     => $company_id,
                'project_id'     => $this->request->getPost('project_id'),
                'task_name'      => $this->request->getPost('task_name'),
                'assigned_to'    => $this->request->getPost('assigned_to') ?: $user_id, // Default to creator
                'task_assignees' => $this->request->getPost('task_assignees'),
                'task_hour'      => $this->request->getPost('task_hour'),
                'summary'        => $this->request->getPost('summary'),
                'start_date'     => $this->request->getPost('start_date') ?: date('Y-m-d'),
                'end_date'       => $this->request->getPost('end_date'),
                'description'    => $this->request->getPost('description'),
                'task_status'    => 0, // Not Started
                'task_progress'  => 0,
                'created_by'     => $user_id,
                'created_at'     => date('Y-m-d H:i:s')
            ];

            if (empty($data['project_id']) || empty($data['task_name'])) {
                return $this->respond(['status' => false, 'message' => 'Project and Task Name are required.'], 400);
            }

            $db->table('ci_tasks')->insert($data);
            $new_id = $db->insertID();

            return $this->respond(['status' => true, 'message' => 'Tugas berhasil ditambahkan.', 'task_id' => $new_id]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update_task_status()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');
            $status  = $this->request->getPost('status');
            $progress = $this->request->getPost('progress');

            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            // Permission check
            if (!$this->check_mobile_resource($user_id, 'mobile_tasks_edit')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk mengubah status tugas.'], 403);
            }

            // Update data
            $update = [];
            if ($status !== null) $update['task_status'] = $status;
            if ($progress !== null) $update['task_progress'] = $progress;

            if (empty($update)) return $this->respond(['status' => false, 'message' => 'No data to update.'], 400);

            $db->table('ci_tasks')->where('task_id', $task_id)->update($update);
            
            // Sync project progress
            $task = $db->table('ci_tasks')->where('task_id', $task_id)->get()->getRowArray();
            if ($task && isset($task['project_id'])) {
                $this->_sync_progress($task_id);
            }

            return $this->respond(['status' => true, 'message' => 'Status tugas berhasil diperbarui.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_all_projects()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $projects = $db->table('ci_projectss')
                ->select('project_id, title')
                ->where('company_id', $company_id)
                ->orderBy('title', 'ASC')
                ->get()->getResultArray();

            return $this->respond(['status' => true, 'data' => $projects]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // TASK EDIT TAB
    // =========================================================================
    public function update_task_details()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');

            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            // Permission check
            if (!$this->check_mobile_resource($user_id, 'mobile_tasks_edit')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk mengubah detail tugas.'], 403);
            }

            $update = [
                'task_name'        => $this->request->getPost('task_name'),
                'start_date'       => $this->request->getPost('start_date'),
                'end_date'         => $this->request->getPost('end_date'),
                'task_hour'        => $this->request->getPost('task_hour'),
                'project_id'       => $this->request->getPost('project_id'),
                'task_assignees'   => $this->request->getPost('task_assignees'),
                'assigned_to'      => $this->request->getPost('assigned_to'),
                'associated_goals' => $this->request->getPost('associated_goals'),
                'summary'          => $this->request->getPost('summary'),
                'description'      => $this->request->getPost('description'),
            ];

            // Remove null values if partial update
            $update = array_filter($update, function($val) { return $val !== null; });

            if (empty($update)) return $this->respond(['status' => false, 'message' => 'No data to update.'], 400);

            $db->table('ci_tasks')->where('task_id', $task_id)->update($update);
            
            // Sync project progress
            $task = $db->table('ci_tasks')->where('task_id', $task_id)->get()->getRowArray();
            if ($task && isset($task['project_id'])) {
                $this->_sync_progress($task_id);
            }

            return $this->respond(['status' => true, 'message' => 'Detail tugas berhasil diperbarui.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // TASK DISCUSSION TAB
    // =========================================================================
    public function get_task_discussions()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $task_id = $this->request->getVar('task_id');
            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            $discussions = $db->table('ci_tasks_discussion td')
                ->select('td.*, u.first_name, u.last_name, u.profile_photo')
                ->join('ci_erp_users u', 'u.user_id = td.employee_id', 'left')
                ->where('td.task_id', $task_id)
                ->orderBy('td.task_discussion_id', 'ASC')
                ->get()->getResultArray();

            foreach ($discussions as &$d) {
                $d['profile_photo_url'] = base_url('public/uploads/users/' . ($d['profile_photo'] ?: 'default_avatar.jpg'));
                $d['discussion_text'] = html_entity_decode($d['discussion_text'] ?? '');
            }

            return $this->respond(['status' => true, 'data' => $discussions]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function add_task_discussion()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');
            $description = $this->request->getPost('description');

            if (!$user_id || !$task_id || !$description) return $this->respond(['status' => false, 'message' => 'Missing required fields.'], 400);

            $data = [
                'task_id'         => $task_id,
                'employee_id'     => $user_id,
                'discussion_text' => htmlspecialchars($description),
                'created_at'      => date('Y-m-d H:i:s')
            ];

            $db->table('ci_tasks_discussion')->insert($data);
            return $this->respond(['status' => true, 'message' => 'Diskusi berhasil ditambahkan.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_task_discussion()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $id = $this->request->getPost('discussion_id');
            if (!$user_id || !$id) return $this->respond(['status' => false, 'message' => 'Missing ID.'], 400);

            $db->table('ci_tasks_discussion')->where('task_discussion_id', $id)->delete();
            return $this->respond(['status' => true, 'message' => 'Diskusi berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // TASK NOTES TAB
    // =========================================================================
    public function get_task_notes()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $task_id = $this->request->getVar('task_id');
            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            $notes = $db->table('ci_tasks_notes tn')
                ->select('tn.*, u.first_name, u.last_name, u.profile_photo')
                ->join('ci_erp_users u', 'u.user_id = tn.employee_id', 'left')
                ->where('tn.task_id', $task_id)
                ->orderBy('tn.task_note_id', 'ASC')
                ->get()->getResultArray();

            foreach ($notes as &$n) {
                $n['profile_photo_url'] = base_url('public/uploads/users/' . ($n['profile_photo'] ?: 'default_avatar.jpg'));
            }

            return $this->respond(['status' => true, 'data' => $notes]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function add_task_note()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');
            $description = $this->request->getPost('description');

            if (!$user_id || !$task_id || !$description) return $this->respond(['status' => false, 'message' => 'Missing required fields.'], 400);

            $data = [
                'task_id'     => $task_id,
                'employee_id' => $user_id,
                'task_note'   => htmlspecialchars($description),
                'created_at'  => date('Y-m-d H:i:s')
            ];

            $db->table('ci_tasks_notes')->insert($data);
            return $this->respond(['status' => true, 'message' => 'Catatan berhasil ditambahkan.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_task_note()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $id = $this->request->getPost('note_id');
            if (!$user_id || !$id) return $this->respond(['status' => false, 'message' => 'Missing ID.'], 400);

            $db->table('ci_tasks_notes')->where('task_note_id', $id)->delete();
            return $this->respond(['status' => true, 'message' => 'Catatan berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // TASK FILES TAB
    // =========================================================================
    public function get_task_files()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $task_id = $this->request->getVar('task_id');
            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            $files = $db->table('ci_tasks_files tf')
                ->select('tf.*, u.first_name, u.last_name, u.profile_photo')
                ->join('ci_erp_users u', 'u.user_id = tf.employee_id', 'left')
                ->where('tf.task_id', $task_id)
                ->orderBy('tf.task_file_id', 'ASC')
                ->get()->getResultArray();

            foreach ($files as &$f) {
                $f['profile_photo_url'] = base_url('public/uploads/users/' . ($f['profile_photo'] ?: 'default_avatar.jpg'));
                $f['file_url'] = base_url('public/uploads/task_files/' . $f['attachment_file']);
            }

            return $this->respond(['status' => true, 'data' => $files]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function upload_task_file()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');
            $file_title = $this->request->getPost('file_name');
            $file = $this->request->getFile('attachment_file');

            if (!$user_id || !$task_id || !$file || !$file->isValid()) {
                return $this->respond(['status' => false, 'message' => 'File and required fields missing.'], 400);
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $newName = $file->getRandomName();
            $file->move(ROOTPATH . 'public/uploads/task_files/', $newName);

            $data = [
                'task_id'         => $task_id,
                'company_id'      => $company_id,
                'employee_id'     => $user_id,
                'file_title'      => $file_title ?: 'Attached File',
                'file_size'       => $file->getSize(),
                'file_extension'  => $file->getClientExtension(),
                'attachment_file' => $newName,
                'created_at'      => date('Y-m-d H:i:s')
            ];

            $db->table('ci_tasks_files')->insert($data);
            return $this->respond(['status' => true, 'message' => 'File berhasil diunggah.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_task_file()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $id = $this->request->getPost('file_id');
            if (!$user_id || !$id) return $this->respond(['status' => false, 'message' => 'Missing ID.'], 400);

            $fileInfo = $db->table('ci_tasks_files')->where('task_file_id', $id)->get()->getRowArray();
            if ($fileInfo && file_exists(ROOTPATH . 'public/uploads/task_files/' . $fileInfo['attachment_file'])) {
                unlink(ROOTPATH . 'public/uploads/task_files/' . $fileInfo['attachment_file']);
            }

            $db->table('ci_tasks_files')->where('task_file_id', $id)->delete();
            return $this->respond(['status' => true, 'message' => 'File berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // TASK TODO TAB
    // =========================================================================
    public function add_project()
    {
        $validation = \Config\Services::validation();
        $Return = array('status' => false, 'message' => '', 'data' => []);

        $rules = [
            'title' => 'required',
            'department_id' => 'required',
            'priority' => 'required',
            'start_date' => 'required',
            'end_date' => 'required',
            'summary' => 'required',
            'assigned_to' => 'required', // String of user IDs separated by comma
        ];

        if (!$this->validate($rules)) {
            $Return['message'] = $validation->getErrors() ? implode(', ', $validation->getErrors()) : 'Validation error';
            return $this->response->setJSON($Return);
        }

        $UsersModel = new UsersModel();
        $ProjectssModel = new ProjectssModel();

        $user_id = $this->request->getPost('user_id');
        $user_info = $UsersModel->where('user_id', $user_id)->first();

        if (!$user_info) {
            $Return['message'] = 'User not found';
            return $this->response->setJSON($Return);
        }

        if (!$this->check_mobile_resource($user_id, 'mobile_projects_add')) {
            $Return['message'] = 'Anda tidak memiliki izin untuk menambah Proyek.';
            return $this->response->setJSON($Return);
        }

        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $user_id;

        $data = [
            'title' => $this->request->getPost('title'),
            'department_id' => $this->request->getPost('department_id'),
            'budget_hours' => $this->request->getPost('estimated_hour') ?? 0,
            'priority' => $this->request->getPost('priority'),
            'start_date' => $this->request->getPost('start_date'),
            'end_date' => $this->request->getPost('end_date'),
            'summary' => $this->request->getPost('summary'),
            'description' => $this->request->getPost('description') ?? '',
            'assigned_to' => $this->request->getPost('assigned_to'),
            'project_no' => 'PRJ-' . strtoupper(substr(uniqid(), -5)),
            'project_progress' => 0,
            'status' => 0,
            'project_note' => '',
            'added_by' => $user_id,
            'company_id' => $company_id,
            'created_at' => date('Y-m-d H:i:s')
        ];

        if ($ProjectssModel->insert($data)) {
            $Return['status'] = true;
            $Return['message'] = 'Proyek berhasil ditambahkan';
            $Return['data'] = ['project_id' => $ProjectssModel->insertID()];
        } else {
            $Return['message'] = 'Gagal menambahkan proyek ke database';
        }

        return $this->response->setJSON($Return);
    }

    public function get_project_todos()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $task_id = $this->request->getVar('task_id');
            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            $todos = $db->table('ci_projects_todo_items t')
                ->select('t.*, u.first_name, u.last_name')
                ->join('ci_erp_users u', 'u.user_id = t.completed_by', 'left')
                ->where('t.task_id', $task_id)
                ->orderBy('t.project_todo_id', 'ASC')
                ->get()->getResultArray();

            return $this->respond(['status' => true, 'data' => $todos]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function add_project_todo()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');
            $todo_text = $this->request->getPost('todo_text');

            if (!$user_id || !$task_id || !$todo_text) return $this->respond(['status' => false, 'message' => 'Missing required fields.'], 400);

            $task = $db->table('ci_tasks')->where('task_id', $task_id)->get()->getRowArray();
            $company_id = $task['company_id'] ?? 0;
            $project_id = $task['project_id'] ?? 0;

            $data = [
                'task_id'      => $task_id,
                'project_id'   => $project_id,
                'company_id'   => $company_id,
                'employee_id'  => $user_id,
                'todo_text'    => htmlspecialchars($todo_text),
                'is_completed' => 0,
                'created_at'   => date('Y-m-d H:i:s')
            ];

            $db->table('ci_projects_todo_items')->insert($data);
            $this->_sync_progress($task_id);
            return $this->respond(['status' => true, 'message' => 'Todo berhasil ditambahkan.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function edit_project_todo()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $todo_id = $this->request->getPost('todo_id');
            $todo_text = $this->request->getPost('todo_text');

            if (!$user_id || !$todo_id || !$todo_text) return $this->respond(['status' => false, 'message' => 'Missing required fields.'], 400);

            $db->table('ci_projects_todo_items')->where('project_todo_id', $todo_id)->update(['todo_text' => htmlspecialchars($todo_text)]);
            return $this->respond(['status' => true, 'message' => 'Todo berhasil diubah.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function toggle_project_todo()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $todo_id = $this->request->getPost('todo_id');

            if (!$user_id || !$todo_id) return $this->respond(['status' => false, 'message' => 'Missing ID.'], 400);

            $todo = $db->table('ci_projects_todo_items')->where('project_todo_id', $todo_id)->get()->getRowArray();
            $newStatus = $todo['is_completed'] ? 0 : 1;

            $updateData = ['is_completed' => $newStatus];
            if ($newStatus == 1) {
                $updateData['completed_by'] = $user_id;
                $updateData['completed_at'] = date('Y-m-d H:i:s');
            } else {
                $updateData['completed_by'] = 0;
                $updateData['completed_at'] = null;
            }

            $db->table('ci_projects_todo_items')->where('project_todo_id', $todo_id)->update($updateData);
            $this->_sync_progress($todo['task_id']);
            return $this->respond(['status' => true, 'message' => 'Status Todo berhasil diubah.', 'is_completed' => $newStatus]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_project_todo()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $todo_id = $this->request->getPost('todo_id');

            if (!$user_id || !$todo_id) return $this->respond(['status' => false, 'message' => 'Missing ID.'], 400);

            $todo = $db->table('ci_projects_todo_items')->where('project_todo_id', $todo_id)->get()->getRowArray();
            $task_id = $todo['task_id'] ?? 0;
            
            $db->table('ci_projects_todo_items')->where('project_todo_id', $todo_id)->delete();
            
            if ($task_id > 0) {
                $this->_sync_progress($task_id);
            }
            
            return $this->respond(['status' => true, 'message' => 'Todo berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_task()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');

            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            // Permission check
            if (!$this->check_mobile_resource($user_id, 'mobile_tasks_delete')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk menghapus tugas.'], 403);
            }

            $task = $db->table('ci_tasks')->where('task_id', $task_id)->get()->getRowArray();
            if (!$task) return $this->respond(['status' => false, 'message' => 'Tugas tidak ditemukan.'], 404);

            // Cleanup related todos
            $db->table('ci_projects_todo_items')->where('task_id', $task_id)->delete();
            // Delete task
            $db->table('ci_tasks')->where('task_id', $task_id)->delete();
            
            // Sync project progress after deletion
            if (isset($task['project_id']) && $task['project_id'] > 0) {
                $this->_sync_project_progress($task['project_id']);
            }

            return $this->respond(['status' => true, 'message' => 'Tugas berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_project()
    {
        try {
            $db = \Config\Database::connect();
            $user_id    = $this->request->getPost('user_id');
            $project_id = $this->request->getPost('project_id');

            if (!$user_id || !$project_id) return $this->respond(['status' => false, 'message' => 'User ID and Project ID are required.'], 400);

            // Permission check
            if (!$this->check_mobile_resource($user_id, 'mobile_projects_delete')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk menghapus proyek.'], 403);
            }

            $project = $db->table('ci_projectss')->where('project_id', $project_id)->get()->getRowArray();
            if (!$project) return $this->respond(['status' => false, 'message' => 'Proyek tidak ditemukan.'], 404);

            // Cleanup related tasks and todos
            $db->table('ci_projects_todo_items')->where('project_id', $project_id)->delete();
            $db->table('ci_tasks')->where('project_id', $project_id)->delete();
            // Delete project
            $db->table('ci_projectss')->where('project_id', $project_id)->delete();

            return $this->respond(['status' => true, 'message' => 'Proyek berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function _sync_progress($task_id)
    {
        $db = \Config\Database::connect();
        
        // 1. Recalculate Task Progress
        $total_todos = $db->table('ci_projects_todo_items')->where('task_id', $task_id)->countAllResults();
        $completed_todos = $db->table('ci_projects_todo_items')->where('task_id', $task_id)->where('is_completed', 1)->countAllResults();
        
        $task_progress = ($total_todos > 0) ? round(($completed_todos / $total_todos) * 100) : 0;
        $db->table('ci_tasks')->where('task_id', $task_id)->update(['task_progress' => $task_progress]);
        
        // 2. Get Project ID
        $task = $db->table('ci_tasks')->where('task_id', $task_id)->get()->getRowArray();
        $project_id = $task['project_id'] ?? 0;
        
        if ($project_id > 0) {
            $this->_sync_project_progress($project_id);
        }
    }

    private function _sync_project_progress($project_id)
    {
        if (!$project_id || $project_id == 0) return;
        $db = \Config\Database::connect();
        
        // Recalculate Project Progress based on all tasks' todos in that project
        $total_p_todos = $db->table('ci_projects_todo_items')->where('project_id', $project_id)->countAllResults();
        $completed_p_todos = $db->table('ci_projects_todo_items')->where('project_id', $project_id)->where('is_completed', 1)->countAllResults();
        
        $project_progress = ($total_p_todos > 0) ? round(($completed_p_todos / $total_p_todos) * 100) : 0;
        $db->table('ci_projectss')->where('project_id', $project_id)->update(['project_progress' => $project_progress]);
    }

    private function check_super_admin($user_id)
    {
        if (!$user_id) return false;
        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) return false;
        if ($user['user_type'] === 'super_user' || $user['user_type'] === 'company') {
            return true;
        }
        if ($user['user_type'] === 'staff') {
            $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRow();
            if ($role && strtolower($role->role_name) === 'super admin') {
                return true;
            }
        }
        return false;
    }

    public function ai_chat_isn_history()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getVar('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (!$this->check_super_admin($user_id)) {
            return $this->respond(['status' => false, 'message' => 'Akses ditolak. Hanya Super Admin yang bisa mengakses.'], 403);
        }

        $chatModel = new \App\Models\AIAssistantModel();
        $sessionId = 'isn_ai_user_' . $user_id;

        $history = array_reverse(
            $chatModel->getHistory($sessionId, 20, 'isn_ai')
        );

        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();

        return $this->respond([
            'status' => true,
            'history' => $history,
            'user_info' => [
                'first_name' => $user['first_name'] ?? 'Super Admin',
                'last_name' => $user['last_name'] ?? '',
            ]
        ], 200);
    }

    public function ai_chat_isn_clear()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (!$this->check_super_admin($user_id)) {
            return $this->respond(['status' => false, 'message' => 'Akses ditolak. Hanya Super Admin yang bisa mengakses.'], 403);
        }

        $sessionId = 'isn_ai_user_' . $user_id;
        $db = \Config\Database::connect();
        $db->query("DELETE FROM ai_chat_history WHERE session_id = ? AND source = 'isn_ai'", [$sessionId]);

        return $this->respond([
            'status' => true,
            'message' => 'Riwayat chat berhasil dikosongkan.'
        ], 200);
    }

    public function ai_chat_isn_send()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        $message = trim($this->request->getPost('message') ?? '');

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (empty($message)) {
            return $this->respond(['status' => false, 'message' => 'Pesan tidak boleh kosong'], 400);
        }

        if (!$this->check_super_admin($user_id)) {
            return $this->respond(['status' => false, 'message' => 'Akses ditolak. Hanya Super Admin yang bisa mengakses.'], 403);
        }

        $chatModel = new \App\Models\AIAssistantModel();
        $sessionId = 'isn_ai_user_' . $user_id;

        // Simpan pesan user
        $chatModel->saveMessage($sessionId, 'user', $message, 'isn_ai');

        // Load config dynamically
        $aiKey = '';
        $modelName = '';
        $endpointUrl = '';
        $useConfigApi = false;

        $configFile = ROOTPATH . '../bot/bot_config.json';
        if (!file_exists($configFile)) {
            $configFile = 'c:/laragon/www/ISKOM/bot/bot_config.json';
        }

        if (file_exists($configFile)) {
            $content = file_get_contents($configFile);
            $cfg = json_decode($content, true);
            if ($cfg && isset($cfg['provider'])) {
                $provider = $cfg['provider'];
                $provCfg  = $cfg['providers'][$provider] ?? [];
                $aiKey       = $provCfg['api_key'] ?? '';
                $modelName   = $provCfg['model'] ?? '';
                $endpointUrl = $provCfg['endpoint'] ?? '';
                if (!empty($aiKey) && !empty($endpointUrl)) {
                    $useConfigApi = true;
                }
            }
        }

        if (!$useConfigApi) {
            $aiKey = env('GEMINI_API_KEY', '');
        }

        if (empty($aiKey)) {
            $reply = 'Konfigurasi Gemini API Key tidak ditemukan.';
            $chatModel->saveMessage($sessionId, 'ai', $reply, 'isn_ai');
            return $this->respond([
                'status' => true,
                'data' => ['reply' => $reply]
            ], 200);
        }

        $db = \Config\Database::connect();
        $sqlQuery = "";
        $queryResult = null;
        $errorMsg = "";
        $attempt = 0;

        while ($attempt < 2) {
            $sqlQuery = $this->_mobileGenerateSQL($message, $errorMsg, $aiKey, $modelName, $endpointUrl, $useConfigApi);
            if (empty($sqlQuery)) {
                break;
            }

            // Validasi keamanan query
            $cleanedSql = trim($sqlQuery);
            if (preg_match('/^```sql\s*(.+?)\s*```$/is', $cleanedSql, $matches)) {
                $cleanedSql = trim($matches[1]);
            } else if (preg_match('/^```\s*(.+?)\s*```$/is', $cleanedSql, $matches)) {
                $cleanedSql = trim($matches[1]);
            }
            $cleanedSql = rtrim($cleanedSql, ';');

            $checkSql = preg_replace('!/\*.*?\*/!s', '', $cleanedSql);
            $checkSql = preg_replace('/(--|#).*$/m', '', $checkSql);
            $checkSql = trim($checkSql);

            $isSelect = preg_match('/^\s*SELECT\b/i', $checkSql);
            $hasWrite = preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|TRUNCATE|REPLACE|CREATE|GRANT|REVOKE)\b/i', $checkSql);

            if (!$isSelect || $hasWrite) {
                $errorMsg = "Kueri harus diawali dengan SELECT dan tidak boleh melakukan modifikasi data (INSERT, UPDATE, DELETE, dll).";
                $attempt++;
                continue;
            }

            try {
                $query = $db->query($cleanedSql);
                $queryResult = $query->getResultArray();
                $sqlQuery = $cleanedSql; // Simpan query sukses
                break; // Keluar dari loop jika sukses
            } catch (\Throwable $e) {
                $errorMsg = $e->getMessage();
                $attempt++;
            }
        }

        if ($queryResult === null) {
            $reply = "Maaf, saya tidak dapat membuat query database yang valid untuk pertanyaan Anda.\n"
                   . "Detail kesalahan: " . ($errorMsg ?: 'Forbidden query pattern');
            if (!empty($sqlQuery)) {
                $reply .= "\nQuery dicoba: `" . $sqlQuery . "`";
            }
            $chatModel->saveMessage($sessionId, 'ai', $reply, 'isn_ai');
            return $this->respond([
                'status' => true,
                'data' => ['reply' => $reply]
            ], 200);
        }

        // Formulasikan balasan
        $reply = $this->_mobileFormulateResponse($message, $sqlQuery, $queryResult, $aiKey, $modelName, $endpointUrl, $useConfigApi);

        // Simpan balasan AI
        $chatModel->saveMessage($sessionId, 'ai', $reply, 'isn_ai');

        return $this->respond([
            'status' => true,
            'data' => [
                'reply' => $reply,
                'session' => $sessionId
            ]
        ], 200);
    }

    private function _mobileGenerateSQL(string $userMsg, string $previousError, string $aiKey, string $modelName, string $endpointUrl, bool $useConfigApi): string
    {
        $schemaInstruction = "Kamu adalah Database Expert untuk aplikasi HRIS & ERP. Tugasmu adalah menulis satu query SQL SELECT MySQL yang valid untuk menjawab pertanyaan user.\n\n"
            . "DAFTAR TABEL & KOLOM UTAMA:\n"
            . "1. ci_erp_users (Semua pengguna/karyawan/klien/perusahaan):\n"
            . "   - user_id (primary key)\n"
            . "   - user_role_id (role ID, 0 untuk super admin, atau joins dengan ci_user_roles.role_id)\n"
            . "   - user_type ('staff', 'customer', 'company', 'super_user')\n"
            . "   - company_id (company ID, atau user_id dari company)\n"
            . "   - first_name, last_name, email, username, gender, is_active, created_at\n"
            . "2. ci_erp_users_details (Detail karyawan):\n"
            . "   - user_id (joins dengan ci_erp_users.user_id)\n"
            . "   - employee_id (text ID/NIK karyawan)\n"
            . "   - department_id (joins dengan ci_departments.department_id)\n"
            . "   - designation_id (joins dengan ci_designations.designation_id)\n"
            . "   - basic_salary, date_of_joining, date_of_birth, marital_status\n"
            . "3. ci_departments (Departemen):\n"
            . "   - department_id, department_name, company_id\n"
            . "4. ci_designations (Designation/Jabatan):\n"
            . "   - designation_id, designation_name, department_id\n"
            . "5. ci_timesheet (Presensi/Kehadiran):\n"
            . "   - employee_id (joins dengan ci_erp_users.user_id)\n"
            . "   - attendance_date, clock_in, clock_out, total_work\n"
            . "6. ci_projects_timelogs (Work log/Timelog proyek):\n"
            . "   - project_id, employee_id, start_date, end_date, total_hours, timelogs_memo\n"
            . "7. ci_projects (Proyek):\n"
            . "   - project_id, title, client_id, start_date, end_date, status\n"
            . "8. ci_tasks (Tugas):\n"
            . "   - task_id, project_id, task_name, start_date, end_date, task_status\n"
            . "9. ci_finance_transactions (Transaksi keuangan):\n"
            . "   - transaction_id, entity_category_id, transaction_date, amount, transaction_type ('income', 'expense'), reference\n"
            . "10. ci_rentals (Sewa laptop):\n"
            . "    - rental_id, invoice_number, jenis_sewa ('pribadi', 'perusahaan'), total_laptop, grand_total, biaya_kirim, status_pembayaran\n\n"
            . "ATURAN KUERI:\n"
            . "- HANYA hasilkan raw SQL query SELECT yang valid untuk MySQL.\n"
            . "- Jangan menulis penjelasan, jangan menggunakan markdown block (```sql ... ```), cukup mulai dengan kata SELECT.\n"
            . "- Selalu gunakan JOIN yang tepat antara ci_erp_users dan ci_erp_users_details menggunakan user_id jika menanyakan nama karyawan sekaligus detail gaji/departemen/jabatan.\n"
            . "- Batasi hasil query maksimal 50 baris dengan 'LIMIT 50' untuk menghindari ukuran data berlebih.\n";

        if (!empty($previousError)) {
            $schemaInstruction .= "\n\nPENTING: Query sebelumnya menghasilkan error database berikut: '{$previousError}'. Tolong koreksi query Anda agar tidak menghasilkan error tersebut.";
        }

        return $this->_mobileRequestAI($schemaInstruction, "Pertanyaan User: " . $userMsg, 0.1, 300, $aiKey, $modelName, $endpointUrl, $useConfigApi);
    }

    private function _mobileFormulateResponse(string $userMsg, string $sqlQuery, array $results, string $aiKey, string $modelName, string $endpointUrl, bool $useConfigApi): string
    {
        $resultJson = json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $systemPrompt = "Kamu adalah Chat AI ISN, asisten AI database HRIS & ERP ISN. Tugasmu adalah menyajikan data hasil query SQL kepada Super Admin dengan format HTML yang sangat bersih, profesional, dan to-the-point.\n\n"
            . "Pertanyaan User: {$userMsg}\n"
            . "Query SQL: {$sqlQuery}\n"
            . "Hasil Database (JSON):\n"
            . "{$resultJson}\n\n"
            . "ATURAN FORMAT JAWABAN (WAJIB DIIKUTI):\n"
            . "1. FORMAT HTML WAJIB: Seluruh jawaban wajib menggunakan format HTML standar. DILARANG menggunakan markdown (seperti '**' untuk bold, atau '-' untuk list, atau '\\n' untuk line break). Gunakan tag HTML berikut:\n"
            . "   - Gunakan <b>teks</b> untuk menebalkan teks.\n"
            . "   - Gunakan <br> untuk baris baru (newline).\n"
            . "   - Gunakan <ul> dan <li> untuk daftar poin/bullet list.\n"
            . "   - Gunakan <ol> dan <li> untuk daftar angka/numbered list.\n"
            . "2. JAWAB LANGSUNG & ALAMI: Jangan gunakan kalimat pembuka klise/robotik seperti 'Berdasarkan hasil query...' atau 'Berikut adalah jawaban Anda...'. Jawab langsung ke inti pertanyaan user secara ramah dan natural dalam Bahasa Indonesia.\n"
            . "3. SAPAAN & TES: Jika pertanyaan hanya berupa sapaan/tes (seperti 'tes', 'test', 'halo', 'hi', dll), balas dengan sapaan ramah dan tawarkan bantuan mencari data database secara langsung.\n"
            . "4. DATA TIDAK DITEMUKAN: Jika hasil database kosong (empty array []), sampaikan secara singkat dan sopan bahwa data tidak ditemukan/kosong (contoh: 'Tidak ada data karyawan yang berulang tahun pada bulan ini.'). Jangan memberikan penjelasan teknis database yang rumit kepada user.\n"
            . "5. DILARANG KERAS MENGGUNAKAN TABEL: Jangan gunakan tabel HTML atau tabel markdown (karakter '|' atau '---'). Gantilah dengan menyajikan data dalam bentuk daftar HTML (<ol> atau <ul>) yang bersih, berjarak, dan mudah dibaca.\n"
            . "6. FORMAT DATA INDIVIDUAL: Untuk setiap item data dalam list, tulis secara jelas berurutan menggunakan tag <li>. Gunakan cetak tebal (seperti '<b>Nama</b>: ...') pada label informasi agar mudah dipindai mata.\n"
            . "7. FORMAT NOMINAL: Konversikan setiap angka nominal uang atau gaji menjadi format Rupiah yang rapi (contoh: Rp 5.000.000).\n"
            . "8. DETAIL QUERY DI SEMBUNYIKAN (HTML DETAILS): Sembunyikan kueri SQL di bagian paling bawah menggunakan tag HTML <details> dengan format berikut:\n"
            . "   <details class=\"mt-3 text-muted\" style=\"font-size: 0.8rem; cursor: pointer;\">\n"
            . "     <summary>Lihat Detail SQL Query</summary>\n"
            . "     <pre class=\"mt-2 bg-light p-2 rounded border text-secondary\" style=\"font-family: monospace; font-size: 0.75rem; white-space: pre-wrap;\">" . esc($sqlQuery) . "</pre>\n"
            . "   </details>\n"
            . "   Dilarang menulis teks kueri SQL di luar tag <details> tersebut.";

        return $this->_mobileRequestAI($systemPrompt, "Formulasikan jawaban berdasarkan data query", 0.5, 1500, $aiKey, $modelName, $endpointUrl, $useConfigApi);
    }

    private function _mobileRequestAI(string $systemPrompt, string $userPrompt, float $temperature, int $maxTokens, string $aiKey, string $modelName, string $endpointUrl, bool $useConfigApi): string
    {
        if ($useConfigApi) {
            // Call OpenAI-compatible API
            $payload = [
                'model'       => $modelName,
                'messages'    => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt]
                ],
                'temperature' => $temperature,
                'max_tokens'  => $maxTokens
            ];

            $ch = curl_init($endpointUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $aiKey
                ],
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0
            ]);

            $raw  = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code !== 200) {
                $err = json_decode($raw, true);
                $msg = $err['error']['message'] ?? $raw ?? "HTTP $code";
                return "Terjadi kesalahan koneksi AI: $msg";
            }

            $res = json_decode($raw, true);
            return $res['choices'][0]['message']['content'] ?? '';
        } else {
            // Direct Gemini fallback
            $payload = [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $systemPrompt . "\n\nPertanyaan/Permintaan: " . $userPrompt]]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => $temperature,
                    'maxOutputTokens' => $maxTokens,
                ]
            ];

            $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $aiKey;

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_TIMEOUT        => 25,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0
            ]);

            $raw  = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code !== 200) {
                $err = json_decode($raw, true);
                $msg = $err['error']['message'] ?? $raw ?? "HTTP $code";
                return "Terjadi kesalahan koneksi AI Fallback: $msg";
            }

            $res  = json_decode($raw, true);
            $text = $res['candidates'][0]['content']['parts'][0]['text'] ?? null;
            return $text ? trim($text) : '';
        }
    }

    public function update_rental_barcode()
    {
        try {
            $rental_id = $this->request->getPost('rental_id');
            $barcode = $this->request->getPost('barcode');

            if (!$rental_id || !$barcode) {
                return $this->respond(['status' => false, 'message' => 'Missing rental_id or barcode'], 400);
            }

            $db = \Config\Database::connect();
            
            // 1. Verify if barcode is valid
            $unit = $db->table('ci_laptop_units u')
                ->select('u.barcode, p.kode_laptop')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.barcode', $barcode)
                ->get()->getRowArray();

            if (!$unit) {
                return $this->respond(['status' => false, 'message' => 'Barcode laptop tidak terdaftar di sistem.']);
            }

            // Get old barcode first
            $oldRental = $db->table('ci_rentals')->where('rental_id', $rental_id)->get()->getRowArray();
            $oldBarcode = $oldRental['barcode'] ?? null;

            // 2. Update rental table: barcode and laptop_id (matching the barcode's product)
            $updateData = [
                'barcode' => $unit['barcode'],
                'laptop_id' => $unit['kode_laptop'],
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $updated = $db->table('ci_rentals')->where('rental_id', $rental_id)->update($updateData);

            if ($updated) {
                // Sync laptop unit status
                $this->syncLaptopUnitStatus($rental_id, $oldBarcode);

                return $this->respond([
                    'status' => true,
                    'message' => 'Barcode laptop berhasil dipasang.',
                    'data' => [
                        'barcode' => $unit['barcode'],
                        'kode_laptop' => $unit['kode_laptop']
                    ]
                ]);
            } else {
                return $this->respond(['status' => false, 'message' => 'Gagal memperbarui barcode rental.'], 500);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_laptop_unit_by_barcode()
    {
        try {
            $barcode = $this->request->getVar('barcode');
            if (!$barcode) {
                return $this->respond(['status' => false, 'message' => 'Missing barcode'], 400);
            }

            $db = \Config\Database::connect();
            $unit = $db->table('ci_laptop_units u')
                ->select('u.barcode, u.serial_number, u.kondisi, u.status, p.nama_laptop, p.kode_laptop')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.barcode', $barcode)
                ->get()->getRowArray();

            if ($unit) {
                return $this->respond(['status' => true, 'data' => $unit]);
            } else {
                return $this->respond(['status' => false, 'message' => 'Laptop tidak ditemukan']);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_active_rental_by_barcode()
    {
        try {
            $barcode = $this->request->getVar('barcode');
            if (!$barcode) {
                return $this->respond(['status' => false, 'message' => 'Missing barcode'], 400);
            }

            $db = \Config\Database::connect();
            
            // 1. Fetch laptop unit info
            $unit = $db->table('ci_laptop_units u')
                ->select('u.barcode, u.serial_number, u.kondisi, u.status, p.nama_laptop, p.kode_laptop')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.barcode', $barcode)
                ->get()->getRowArray();

            if (!$unit) {
                return $this->respond(['status' => false, 'message' => 'Laptop unit tidak ditemukan'], 404);
            }

            // 2. Fetch active rental info for this barcode
            // Rental is active if status is 'active', 'pengembalian', or 'problem'
            $activeRental = $db->table('ci_rentals r')
                ->select('r.rental_id, r.invoice_number, r.status as rental_status, r.jenis_sewa, r.nama_pribadi, r.nama_perusahaan, u.first_name, u.last_name, u.contact_number')
                ->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left')
                ->where('r.barcode', $barcode)
                ->whereIn('r.status', ['active', 'pengembalian', 'problem'])
                ->orderBy('r.rental_id', 'DESC')
                ->get()->getRowArray();

            if ($activeRental) {
                $renterName = '';
                if ($activeRental['jenis_sewa'] === 'pribadi') {
                    $renterName = !empty($activeRental['nama_pribadi']) ? $activeRental['nama_pribadi'] : trim($activeRental['first_name'] . ' ' . $activeRental['last_name']);
                } else {
                    $renterName = !empty($activeRental['nama_perusahaan']) ? $activeRental['nama_perusahaan'] : trim($activeRental['first_name'] . ' ' . $activeRental['last_name']);
                }
                
                $unit['active_rental'] = [
                    'rental_id' => $activeRental['rental_id'],
                    'invoice_number' => $activeRental['invoice_number'],
                    'rental_status' => $activeRental['rental_status'],
                    'renter_name' => $renterName,
                    'contact_number' => $activeRental['contact_number'] ?? '-'
                ];
            } else {
                $unit['active_rental'] = null;
            }

            return $this->respond(['status' => true, 'data' => $unit]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function receive_rental_laptop()
    {
        try {
            $barcode = $this->request->getPost('barcode');
            $rental_id = $this->request->getPost('rental_id');
            $kondisi = $this->request->getPost('kondisi'); // optional

            if (!$barcode) {
                return $this->respond(['status' => false, 'message' => 'Missing barcode'], 400);
            }

            $db = \Config\Database::connect();
            $db->transStart();

            // 1. Verify laptop unit exists
            $unit = $db->table('ci_laptop_units')
                ->where('barcode', $barcode)
                ->get()->getRowArray();

            if (!$unit) {
                return $this->respond(['status' => false, 'message' => 'Laptop unit tidak ditemukan'], 404);
            }

            // 2. Identify the rental record
            if ($rental_id) {
                $rental = $db->table('ci_rentals')
                    ->where('rental_id', $rental_id)
                    ->get()->getRowArray();
            } else {
                // Find latest active rental
                $rental = $db->table('ci_rentals')
                    ->where('barcode', $barcode)
                    ->whereIn('status', ['active', 'pengembalian', 'problem'])
                    ->orderBy('rental_id', 'DESC')
                    ->get()->getRowArray();
            }

            if (!$rental) {
                return $this->respond(['status' => false, 'message' => 'Tidak ada rental aktif untuk laptop ini.'], 400);
            }

            // 3. Update rental status to completed
            $db->table('ci_rentals')
                ->where('rental_id', $rental['rental_id'])
                ->update([
                    'status' => 'completed',
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            // 4. Update laptop unit status to Tersedia (Ready) and optionally condition
            $unitUpdate = [
                'status' => 'Tersedia',
                'updated_at' => date('Y-m-d H:i:s')
            ];
            if ($kondisi) {
                $unitUpdate['kondisi'] = $kondisi;
            }
            $db->table('ci_laptop_units')
                ->where('barcode', $barcode)
                ->update($unitUpdate);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Gagal memproses penerimaan laptop.'], 500);
            }

            return $this->respond([
                'status' => true, 
                'message' => 'Laptop berhasil diterima. Status laptop ready kembali dan status rental selesai.'
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ── Laptop Unit Management (Mobile) ───────────────────────────────────────

    public function mobile_laptop_units()
    {
        try {
            $user_id  = $this->request->getVar('user_id');
            $search   = $this->request->getVar('search');
            $limit    = (int) ($this->request->getVar('limit') ?? 20);
            $offset   = (int) ($this->request->getVar('offset') ?? 0);

            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'Missing user_id'], 400);
            }

            $db = \Config\Database::connect();

            // Resolve company_id
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            $builder = $db->table('ci_laptop_units u')
                ->select('u.id, u.barcode, u.verified, u.serial_number, u.kondisi, u.status, u.tanggal_masuk, u.catatan, p.nama_laptop, p.kode_laptop, p.id as laptop_id')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.company_id', $company_id)
                ->orderBy('u.id', 'DESC');

            if ($search) {
                $builder->groupStart()
                    ->like('u.barcode', $search)
                    ->orLike('u.serial_number', $search)
                    ->orLike('p.nama_laptop', $search)
                    ->groupEnd();
            }

            $total   = (clone $builder)->countAllResults(false);
            $results = $builder->limit($limit, $offset)->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'total'  => $total,
                'data'   => $results,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function verify_laptop_barcode()
    {
        try {
            $barcode = $this->request->getPost('barcode');
            $user_id = $this->request->getPost('user_id');

            if (!$barcode || !$user_id) {
                return $this->respond(['status' => false, 'message' => 'Missing barcode or user_id'], 400);
            }

            $db = \Config\Database::connect();

            // Resolve company_id
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            $unit = $db->table('ci_laptop_units u')
                ->select('u.id, u.barcode, u.verified, u.serial_number, u.kondisi, u.status, u.tanggal_masuk, u.catatan, p.nama_laptop, p.kode_laptop, p.id as laptop_id')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.barcode', $barcode)
                ->where('u.company_id', $company_id)
                ->get()->getRowArray();

            if ($unit) {
                // Mark as verified
                $db->table('ci_laptop_units')
                    ->where('id', $unit['id'])
                    ->update(['verified' => 1, 'updated_at' => date('Y-m-d H:i:s')]);

                $unit['verified'] = 1;

                return $this->respond([
                    'status' => true,
                    'action' => 'verified',
                    'message' => 'Barcode ditemukan dan status telah diverifikasi.',
                    'data'   => $unit,
                ]);
            } else {
                return $this->respond([
                    'status' => true,
                    'action' => 'not_found',
                    'message' => 'Barcode belum terdaftar di database.',
                    'barcode' => $barcode,
                ]);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function create_laptop_unit_from_scan()
    {
        try {
            $user_id       = $this->request->getPost('user_id');
            $barcode       = $this->request->getPost('barcode');
            $laptop_id     = $this->request->getPost('laptop_id');
            $serial_number = $this->request->getPost('serial_number');
            $kondisi       = $this->request->getPost('kondisi');
            $status        = $this->request->getPost('status') ?? 'Tersedia';
            $tanggal_masuk = $this->request->getPost('tanggal_masuk');
            $catatan       = $this->request->getPost('catatan') ?? '';

            if (!$user_id || !$barcode || !$laptop_id || !$serial_number || !$kondisi || !$tanggal_masuk) {
                return $this->respond(['status' => false, 'message' => 'Data tidak lengkap. Harap isi semua field yang wajib.'], 400);
            }

            $db = \Config\Database::connect();

            // Resolve company_id
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            // Cek duplikat barcode
            $existing = $db->table('ci_laptop_units')->where('barcode', $barcode)->get()->getRowArray();
            if ($existing) {
                return $this->respond(['status' => false, 'message' => 'Barcode sudah terdaftar untuk unit lain.']);
            }

            // Validasi laptop_id
            $laptop = $db->table('mas_laptop')->where('id', $laptop_id)->get()->getRowArray();
            if (!$laptop) {
                return $this->respond(['status' => false, 'message' => 'Model laptop tidak ditemukan.'], 404);
            }

            $data = [
                'laptop_id'     => $laptop_id,
                'barcode'       => $barcode,
                'verified'      => 1,
                'serial_number' => $serial_number,
                'kondisi'       => $kondisi,
                'status'        => $status,
                'tanggal_masuk' => $tanggal_masuk,
                'catatan'       => $catatan,
                'company_id'    => $company_id,
                'added_by'      => $user_id,
                'created_at'    => date('Y-m-d H:i:s'),
            ];

            $db->table('ci_laptop_units')->insert($data);
            $new_id = $db->insertID();

            if (!$new_id) {
                return $this->respond(['status' => false, 'message' => 'Gagal menyimpan unit laptop.'], 500);
            }

            // Sync stok mas_laptop
            $count = $db->table('ci_laptop_units')
                ->where('laptop_id', $laptop_id)
                ->where('status', 'Tersedia')
                ->countAllResults();
            $db->table('mas_laptop')->where('id', $laptop_id)->update(['stok' => $count]);

            return $this->respond([
                'status'  => true,
                'message' => 'Unit laptop berhasil didaftarkan dan diverifikasi.',
                'data'    => array_merge($data, ['id' => $new_id, 'nama_laptop' => $laptop['nama_laptop']]),
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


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

    private function syncLaptopUnitStatus($rentalId, $oldBarcode = null)
    {
        $db = \Config\Database::connect();
        
        $rental = $db->table('ci_rentals')->where('rental_id', $rentalId)->get()->getRowArray();
        if (!$rental) {
            return;
        }
        
        $rentalStatus = $rental['status'] ?? 'new';
        $newBarcode = $rental['barcode'] ?? null;
        
        $newBarcodes = !empty($newBarcode) ? array_filter(array_map('trim', explode(',', $newBarcode))) : [];
        $oldBarcodes = !empty($oldBarcode) ? array_filter(array_map('trim', explode(',', $oldBarcode))) : [];
        
        // Temukan semua barcode yang disewa oleh rental aktif lainnya
        $activeRentals = $db->table('ci_rentals')
            ->whereIn('status', ['new', 'confirmed', 'aktif', 'pengembalian', 'pending'])
            ->where('rental_id !=', $rentalId)
            ->where('barcode IS NOT NULL')
            ->where('barcode !=', '')
            ->get()
            ->getResultArray();
        
        $rentedBarcodes = [];
        foreach ($activeRentals as $ar) {
            $bList = array_filter(array_map('trim', explode(',', $ar['barcode'])));
            foreach ($bList as $b) {
                $rentedBarcodes[$b] = true;
            }
        }
        
        if (in_array($rentalStatus, ['new', 'confirmed', 'aktif', 'pengembalian', 'pending'])) {
            // Tandai barcode baru sebagai 'Disewa'
            if (!empty($newBarcodes)) {
                $db->table('ci_laptop_units')
                    ->whereIn('barcode', $newBarcodes)
                    ->update(['status' => 'Disewa']);
            }
            
            // Kembalikan barcode lama yang sudah tidak dipakai dan tidak disewa oleh rental aktif lainnya
            $toRelease = [];
            foreach ($oldBarcodes as $ob) {
                if (!in_array($ob, $newBarcodes) && !isset($rentedBarcodes[$ob])) {
                    $toRelease[] = $ob;
                }
            }
            if (!empty($toRelease)) {
                $db->table('ci_laptop_units')
                    ->whereIn('barcode', $toRelease)
                    ->update(['status' => 'Tersedia']);
            }
        } else {
            // Jika rental bertatus selain aktif (misal completed, new, dll.), kembalikan semua barcode (jika tidak disewa rental aktif lain)
            $toRelease = [];
            foreach (array_unique(array_merge($newBarcodes, $oldBarcodes)) as $b) {
                if (!isset($rentedBarcodes[$b])) {
                    $toRelease[] = $b;
                }
            }
            if (!empty($toRelease)) {
                $db->table('ci_laptop_units')
                    ->whereIn('barcode', $toRelease)
                    ->update(['status' => 'Tersedia']);
            }
        }
    }

    // -----------------------------------------------------------------------
    // MOBILE CRM API ENDPOINTS (Leads, Customers, Competitors)
    // -----------------------------------------------------------------------

    // Get CRM Categories
    public function get_crm_categories()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = ($user['user_type'] == 'company') ? $user['user_id'] : ($user['company_id'] ?? 1);

            $categories = $db->table('ci_crm_categories')
                ->where('company_id', $company_id)
                ->orWhere('company_id', 0)
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();

            return $this->respond(['status' => true, 'data' => $categories]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 1. CRM LEADS: LIST & STATS
    public function get_crm_leads()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = ($user['user_type'] == 'company') ? $user['user_id'] : ($user['company_id'] ?? 1);

            $page = (int)($this->request->getGet('page') ?: 1);
            $limit = (int)($this->request->getGet('limit') ?: 10);
            $search = $this->request->getGet('search');
            $category_id = $this->request->getGet('category_id');
            $status = $this->request->getGet('status');

            // Stats
            $total_leads = $db->table('ci_crm_leads')->where('company_id', $company_id)->countAllResults();
            $new_leads = $db->table('ci_crm_leads')->where('company_id', $company_id)->where('status', 'Lead Baru')->countAllResults();
            $uncontacted = $db->table('ci_crm_leads')->where('company_id', $company_id)->where('status', 'Lead Baru')->countAllResults();
            $today = date('Y-m-d');
            $today_followups = $db->table('ci_crm_leads')->where('company_id', $company_id)->where('next_followup', $today)->countAllResults();
            $deal_leads = $db->table('ci_crm_leads')->where('company_id', $company_id)->where('status', 'Deal')->countAllResults();

            $builder = $db->table('ci_crm_leads l')
                ->select('l.*, c.name as category_name')
                ->join('ci_crm_categories c', 'c.category_id = l.category_id', 'left')
                ->where('l.company_id', $company_id);

            if ($search) {
                $builder->groupStart()
                    ->like('l.client_name', $search)
                    ->orLike('l.company_name', $search)
                    ->orLike('l.contact_number', $search)
                    ->orLike('l.email', $search)
                    ->orLike('l.city', $search)
                    ->groupEnd();
            }

            if ($category_id && $category_id != 'all') {
                $builder->where('l.category_id', $category_id);
            }

            if ($status && $status != 'all') {
                $builder->where('l.status', $status);
            }

            $total_records = $builder->countAllResults(false);
            $total_pages = ceil($total_records / $limit);
            $offset = ($page - 1) * $limit;

            $data = $builder->orderBy('l.lead_id', 'DESC')->limit($limit, $offset)->get()->getResultArray();

            $categories = $db->table('ci_crm_categories')
                ->where('company_id', $company_id)
                ->orWhere('company_id', 0)
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'stats' => [
                    'total_leads' => $total_leads,
                    'new_leads' => $new_leads,
                    'uncontacted' => $uncontacted,
                    'today_followups' => $today_followups,
                    'deal_leads' => $deal_leads
                ],
                'categories' => $categories,
                'data' => $data,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total_records,
                    'total_pages' => $total_pages
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 1. CRM LEADS: DETAIL
    public function get_crm_lead_detail()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        $lead_id = $this->request->getGet('lead_id') ?: $this->request->getPost('lead_id');
        if (!$user_id || !$lead_id) return $this->respond(['status' => false, 'message' => 'User ID and Lead ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $lead = $db->table('ci_crm_leads l')
                ->select('l.*, c.name as category_name')
                ->join('ci_crm_categories c', 'c.category_id = l.category_id', 'left')
                ->where('l.lead_id', $lead_id)
                ->get()->getRowArray();

            if (!$lead) return $this->respond(['status' => false, 'message' => 'Lead not found'], 404);

            $followups = $db->table('ci_crm_leads_followup f')
                ->select('f.*, u.first_name, u.last_name')
                ->join('ci_erp_users u', 'u.user_id = f.staff_user_id', 'left')
                ->where('f.lead_id', $lead_id)
                ->orderBy('f.followup_id', 'DESC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'lead' => $lead,
                'followups' => $followups
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 1. CRM LEADS: SAVE (ADD / EDIT)
    public function save_crm_lead()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = ($user['user_type'] == 'company') ? $user['user_id'] : ($user['company_id'] ?? 1);

            $lead_id = $this->request->getPost('lead_id');
            $data = [
                'company_id' => $company_id,
                'client_name' => $this->request->getPost('client_name') ?: '',
                'company_name' => $this->request->getPost('company_name') ?: '',
                'category_id' => (int)($this->request->getPost('category_id') ?: 0),
                'address' => $this->request->getPost('address') ?: '',
                'city' => $this->request->getPost('city') ?: '',
                'contact_number' => $this->request->getPost('contact_number') ?: '',
                'email' => $this->request->getPost('email') ?: '',
                'website' => $this->request->getPost('website') ?: '',
                'notes' => $this->request->getPost('notes') ?: '',
                'status' => $this->request->getPost('status') ?: 'Lead Baru',
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($this->request->getPost('next_followup')) {
                $data['next_followup'] = $this->request->getPost('next_followup');
            }

            if ($lead_id) {
                $db->table('ci_crm_leads')->where('lead_id', $lead_id)->where('company_id', $company_id)->update($data);
                return $this->respond(['status' => true, 'message' => 'Lead berhasil diperbarui']);
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->table('ci_crm_leads')->insert($data);
                return $this->respond(['status' => true, 'message' => 'Lead berhasil ditambahkan']);
            }
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 1. CRM LEADS: DELETE
    public function delete_crm_lead()
    {
        $user_id = $this->request->getPost('user_id');
        $lead_id = $this->request->getPost('lead_id');
        if (!$user_id || !$lead_id) return $this->respond(['status' => false, 'message' => 'Missing parameter'], 400);

        try {
            $db = \Config\Database::connect();
            $db->table('ci_crm_leads_followup')->where('lead_id', $lead_id)->delete();
            $db->table('ci_crm_leads')->where('lead_id', $lead_id)->delete();

            return $this->respond(['status' => true, 'message' => 'Lead berhasil dihapus']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 1. CRM LEADS: ADD FOLLOWUP
    public function add_crm_lead_followup()
    {
        $user_id = $this->request->getPost('user_id');
        $lead_id = $this->request->getPost('lead_id');
        $notes = $this->request->getPost('followup_notes');
        $next_followup = $this->request->getPost('next_followup');
        $new_status = $this->request->getPost('new_status');

        if (!$user_id || !$lead_id || !$notes) return $this->respond(['status' => false, 'message' => 'User ID, Lead ID, and notes required'], 400);

        try {
            $db = \Config\Database::connect();
            $today = date('Y-m-d H:i:s');

            $db->table('ci_crm_leads_followup')->insert([
                'lead_id' => $lead_id,
                'staff_user_id' => $user_id,
                'followup_date' => date('Y-m-d'),
                'followup_notes' => $notes,
                'created_at' => $today
            ]);

            $lead_update = ['last_followup' => date('Y-m-d')];
            if ($next_followup) $lead_update['next_followup'] = $next_followup;
            if ($new_status) $lead_update['status'] = $new_status;

            $db->table('ci_crm_leads')->where('lead_id', $lead_id)->update($lead_update);

            return $this->respond(['status' => true, 'message' => 'Follow up berhasil ditambahkan']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 2. CRM CUSTOMERS: LIST
    public function get_crm_customers()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = ($user['user_type'] == 'company') ? $user['user_id'] : ($user['company_id'] ?? 1);

            $page = (int)($this->request->getGet('page') ?: 1);
            $limit = (int)($this->request->getGet('limit') ?: 10);
            $search = $this->request->getGet('search');
            $category_id = $this->request->getGet('category_id');
            $status = $this->request->getGet('status');
            $customer_type = $this->request->getGet('customer_type');

            $builder = $db->table('ci_crm_customers cu')
                ->select('cu.*, c.name as category_name')
                ->join('ci_crm_categories c', 'c.category_id = cu.category_id', 'left')
                ->where('cu.company_id', $company_id);

            if ($search) {
                $builder->groupStart()
                    ->like('cu.client_name', $search)
                    ->orLike('cu.company_name', $search)
                    ->orLike('cu.contact_number', $search)
                    ->orLike('cu.email', $search)
                    ->orLike('cu.city', $search)
                    ->groupEnd();
            }

            if ($category_id && $category_id != 'all') {
                $builder->where('cu.category_id', $category_id);
            }

            if ($status && $status != 'all') {
                $builder->where('cu.status', $status);
            }

            if ($customer_type && $customer_type != 'all') {
                $builder->where('cu.customer_type', $customer_type);
            }

            $total_records = $builder->countAllResults(false);
            $total_pages = ceil($total_records / $limit);
            $offset = ($page - 1) * $limit;

            $data = $builder->orderBy('cu.customer_id', 'DESC')->limit($limit, $offset)->get()->getResultArray();

            $categories = $db->table('ci_crm_categories')
                ->where('company_id', $company_id)
                ->orWhere('company_id', 0)
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'categories' => $categories,
                'data' => $data,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total_records,
                    'total_pages' => $total_pages
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 2. CRM CUSTOMERS: DETAIL
    public function get_crm_customer_detail()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        $customer_id = $this->request->getGet('customer_id') ?: $this->request->getPost('customer_id');
        if (!$user_id || !$customer_id) return $this->respond(['status' => false, 'message' => 'User ID and Customer ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $customer = $db->table('ci_crm_customers cu')
                ->select('cu.*, c.name as category_name')
                ->join('ci_crm_categories c', 'c.category_id = cu.category_id', 'left')
                ->where('cu.customer_id', $customer_id)
                ->get()->getRowArray();

            if (!$customer) return $this->respond(['status' => false, 'message' => 'Customer not found'], 404);

            $followups = $db->table('ci_crm_customer_followup f')
                ->select('f.*, u.first_name, u.last_name')
                ->join('ci_erp_users u', 'u.user_id = f.staff_user_id', 'left')
                ->where('f.customer_id', $customer_id)
                ->orderBy('f.followup_id', 'DESC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'customer' => $customer,
                'followups' => $followups
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 2. CRM CUSTOMERS: SAVE (ADD / EDIT)
    public function save_crm_customer()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = ($user['user_type'] == 'company') ? $user['user_id'] : ($user['company_id'] ?? 1);

            $customer_id = $this->request->getPost('customer_id');
            $data = [
                'company_id' => $company_id,
                'customer_type' => $this->request->getPost('customer_type') ?: 'Customer Baru',
                'client_name' => $this->request->getPost('client_name') ?: '',
                'company_name' => $this->request->getPost('company_name') ?: '',
                'category_id' => (int)($this->request->getPost('category_id') ?: 0),
                'contact_number' => $this->request->getPost('contact_number') ?: '',
                'email' => $this->request->getPost('email') ?: '',
                'city' => $this->request->getPost('city') ?: '',
                'address' => $this->request->getPost('address') ?: '',
                'notes' => $this->request->getPost('notes') ?: '',
                'followup_period_months' => (int)($this->request->getPost('followup_period_months') ?: 1),
                'status' => $this->request->getPost('status') ?: 'Active',
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($this->request->getPost('next_followup')) {
                $data['next_followup'] = $this->request->getPost('next_followup');
            }

            if ($customer_id) {
                $db->table('ci_crm_customers')->where('customer_id', $customer_id)->where('company_id', $company_id)->update($data);
                return $this->respond(['status' => true, 'message' => 'Customer berhasil diperbarui']);
            } else {
                $data['created_by'] = $user_id;
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->table('ci_crm_customers')->insert($data);
                return $this->respond(['status' => true, 'message' => 'Customer berhasil ditambahkan']);
            }
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 2. CRM CUSTOMERS: DELETE
    public function delete_crm_customer()
    {
        $user_id = $this->request->getPost('user_id');
        $customer_id = $this->request->getPost('customer_id');
        if (!$user_id || !$customer_id) return $this->respond(['status' => false, 'message' => 'Missing parameter'], 400);

        try {
            $db = \Config\Database::connect();
            $db->table('ci_crm_customer_followup')->where('customer_id', $customer_id)->delete();
            $db->table('ci_crm_customers')->where('customer_id', $customer_id)->delete();

            return $this->respond(['status' => true, 'message' => 'Customer berhasil dihapus']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 2. CRM CUSTOMERS: ADD FOLLOWUP
    public function add_crm_customer_followup()
    {
        $user_id = $this->request->getPost('user_id');
        $customer_id = $this->request->getPost('customer_id');
        $notes = $this->request->getPost('followup_notes');
        $next_followup = $this->request->getPost('next_followup');
        $new_status = $this->request->getPost('new_status');

        if (!$user_id || !$customer_id || !$notes) return $this->respond(['status' => false, 'message' => 'User ID, Customer ID, and notes required'], 400);

        try {
            $db = \Config\Database::connect();
            $today = date('Y-m-d H:i:s');

            $db->table('ci_crm_customer_followup')->insert([
                'customer_id' => $customer_id,
                'staff_user_id' => $user_id,
                'followup_date' => date('Y-m-d'),
                'followup_notes' => $notes,
                'created_at' => $today
            ]);

            $cust_update = ['last_followup' => date('Y-m-d')];
            if ($next_followup) $cust_update['next_followup'] = $next_followup;
            if ($new_status) $cust_update['status'] = $new_status;

            $db->table('ci_crm_customers')->where('customer_id', $customer_id)->update($cust_update);

            return $this->respond(['status' => true, 'message' => 'Follow up customer berhasil ditambahkan']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 3. CRM COMPETITORS: LIST
    public function get_crm_competitors()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = ($user['user_type'] == 'company') ? $user['user_id'] : ($user['company_id'] ?? 1);

            $page = (int)($this->request->getGet('page') ?: 1);
            $limit = (int)($this->request->getGet('limit') ?: 10);
            $search = $this->request->getGet('search');
            $type_category = $this->request->getGet('type_category');
            $status = $this->request->getGet('status');

            $builder = $db->table('ci_crm_competitors c')
                ->where('c.company_id', $company_id);

            if ($search) {
                $builder->groupStart()
                    ->like('c.name', $search)
                    ->orLike('c.business_category', $search)
                    ->orLike('c.city', $search)
                    ->orLike('c.address', $search)
                    ->groupEnd();
            }

            if ($type_category && $type_category != 'all') {
                $builder->where('c.type_category', $type_category);
            }

            if ($status && $status != 'all') {
                $builder->where('c.status', $status);
            }

            $total_records = $builder->countAllResults(false);
            $total_pages = ceil($total_records / $limit);
            $offset = ($page - 1) * $limit;

            $data = $builder->orderBy('c.competitor_id', 'DESC')->limit($limit, $offset)->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data' => $data,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total_records,
                    'total_pages' => $total_pages
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 3. CRM COMPETITORS: DETAIL
    public function get_crm_competitor_detail()
    {
        $user_id = $this->request->getGet('user_id') ?: $this->request->getPost('user_id');
        $competitor_id = $this->request->getGet('competitor_id') ?: $this->request->getPost('competitor_id');
        if (!$user_id || !$competitor_id) return $this->respond(['status' => false, 'message' => 'User ID and Competitor ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $competitor = $db->table('ci_crm_competitors c')
                ->where('c.competitor_id', $competitor_id)
                ->get()->getRowArray();

            if (!$competitor) return $this->respond(['status' => false, 'message' => 'Competitor not found'], 404);

            $logs = $db->table('ci_crm_competitor_logs l')
                ->select('l.*, u.first_name, u.last_name')
                ->join('ci_erp_users u', 'u.user_id = l.user_id', 'left')
                ->where('l.competitor_id', $competitor_id)
                ->orderBy('l.log_id', 'DESC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'competitor' => $competitor,
                'logs' => $logs
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 3. CRM COMPETITORS: SAVE
    public function save_crm_competitor()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 440);
            $company_id = ($user['user_type'] == 'company') ? $user['user_id'] : ($user['company_id'] ?? 1);

            $competitor_id = $this->request->getPost('competitor_id');
            $data = [
                'company_id' => $company_id,
                'name' => $this->request->getPost('name') ?: '',
                'type_category' => $this->request->getPost('type_category') ?: 'kompetitor',
                'business_category' => $this->request->getPost('business_category') ?: '',
                'address' => $this->request->getPost('address') ?: '',
                'city' => $this->request->getPost('city') ?: '',
                'latitude' => (float)($this->request->getPost('latitude') ?: 0),
                'longitude' => (float)($this->request->getPost('longitude') ?: 0),
                'google_rating' => (float)($this->request->getPost('google_rating') ?: 0),
                'google_reviews_count' => (int)($this->request->getPost('google_reviews_count') ?: 0),
                'operating_hours' => $this->request->getPost('operating_hours') ?: '',
                'photo_url' => $this->request->getPost('photo_url') ?: '',
                'description' => $this->request->getPost('description') ?: '',
                'status' => $this->request->getPost('status') ?: 'Active',
                'website' => $this->request->getPost('website') ?: '',
                'google_maps_url' => $this->request->getPost('google_maps_url') ?: '',
                'whatsapp' => $this->request->getPost('whatsapp') ?: '',
                'instagram' => $this->request->getPost('instagram') ?: '',
                'facebook' => $this->request->getPost('facebook') ?: '',
                'tiktok' => $this->request->getPost('tiktok') ?: '',
                'shopee' => $this->request->getPost('shopee') ?: '',
                'tokopedia' => $this->request->getPost('tokopedia') ?: '',
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($competitor_id) {
                $db->table('ci_crm_competitors')->where('competitor_id', $competitor_id)->where('company_id', $company_id)->update($data);
                $db->table('ci_crm_competitor_logs')->insert([
                    'competitor_id' => $competitor_id,
                    'user_id' => $user_id,
                    'action_type' => 'Update Info',
                    'notes' => 'Memperbarui data kompetitor dari mobile app',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                return $this->respond(['status' => true, 'message' => 'Data kompetitor berhasil diperbarui']);
            } else {
                $data['pic_user_id'] = $user_id;
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->table('ci_crm_competitors')->insert($data);
                $new_id = $db->insertID();
                $db->table('ci_crm_competitor_logs')->insert([
                    'competitor_id' => $new_id,
                    'user_id' => $user_id,
                    'action_type' => 'Kunjungan/Observasi',
                    'notes' => 'Menambahkan data kompetitor baru dari mobile app',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                return $this->respond(['status' => true, 'message' => 'Data kompetitor berhasil ditambahkan']);
            }
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // 3. CRM COMPETITORS: DELETE
    public function delete_crm_competitor()
    {
        $user_id = $this->request->getPost('user_id');
        $competitor_id = $this->request->getPost('competitor_id');
        if (!$user_id || !$competitor_id) return $this->respond(['status' => false, 'message' => 'Missing parameter'], 400);

        try {
            $db = \Config\Database::connect();
            $db->table('ci_crm_competitor_logs')->where('competitor_id', $competitor_id)->delete();
            $db->table('ci_crm_competitors')->where('competitor_id', $competitor_id)->delete();

            return $this->respond(['status' => true, 'message' => 'Data kompetitor berhasil dihapus']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
