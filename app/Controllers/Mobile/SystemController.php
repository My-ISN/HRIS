<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class SystemController extends BaseMobileController
{
    public function ping()
    {
        return $this->respond(['status' => true, 'message' => 'pong', 'time' => date('Y-m-d H:i:s')], 200);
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


    public function track_session()
    {
        $session_id = $this->request->getPost('session_id');
        if (empty($session_id)) {
            return $this->respond(['status' => false, 'message' => 'session_id is required'], 400);
        }

        $ip_address = $this->request->getIPAddress();
        $city = 'Indonesia';
        $country = 'Indonesia';

        // Cache GeoIP selama 24 jam per IP agar tidak memanggil ip-api berulang kali
        if ($ip_address !== '127.0.0.1' && $ip_address !== '::1' && !empty($ip_address)) {
            $geoCacheKey = 'geoip_' . md5($ip_address);
            $cachedGeo = cache($geoCacheKey);

            if ($cachedGeo !== null) {
                $city = $cachedGeo['city'] ?? 'Indonesia';
                $country = $cachedGeo['country'] ?? 'Indonesia';
            } else {
                try {
                    $client = \Config\Services::curlrequest();
                    $response = $client->request('GET', "http://ip-api.com/json/{$ip_address}", [
                        'timeout' => 1,
                        'connect_timeout' => 1,
                        'http_errors' => false
                    ]);
                    if ($response->getStatusCode() === 200) {
                        $geo = json_decode($response->getBody(), true);
                        if ($geo && isset($geo['status']) && $geo['status'] === 'success') {
                            $city = $geo['city'] ?? 'Indonesia';
                            $country = $geo['country'] ?? 'Indonesia';
                        }
                    }
                    cache()->save($geoCacheKey, ['city' => $city, 'country' => $country], 86400);
                } catch (\Throwable $e) {
                    cache()->save($geoCacheKey, ['city' => $city, 'country' => $country], 3600);
                }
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
        
        $sessionExists = $db->table('ci_app_sessions')->where('session_id', $session_id)->countAllResults() > 0;
        if (!$sessionExists) {
            return $this->respond(['status' => false, 'message' => 'Session not found'], 404);
        }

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
}