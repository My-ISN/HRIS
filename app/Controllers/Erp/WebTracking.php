<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use CodeIgniter\API\ResponseTrait;

class WebTracking extends BaseController
{
    use ResponseTrait;

    public function index()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $usession = $session->get('sup_username');
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            return redirect()->to(site_url('erp/desk'));
        }

        if ($user_info['user_type'] != 'company') {
            if (!in_array('web_tracking1', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        // Auto Setup/Verify Database Tables
        $this->initDatabase();

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'Web Tracking & Telemetri | ' . $xin_system['application_name'];
        $data['path_url'] = 'web_tracking';
        $data['breadcrumbs'] = 'Web Tracking & Telemetri';

        $db = \Config\Database::connect();

        // Auto clean up data older than 30 days to prevent table growth
        $cleanup_date = date('Y-m-d H:i:s', strtotime('-30 days'));
        $db->table('ci_web_sessions')->where('created_at <', $cleanup_date)->delete();

        // Realtime window: 3 minutes ago
        $three_mins_ago = date('Y-m-d H:i:s', time() - 180);

        // 1. ONLINE USERS COUNT
        $data['online_users'] = $db->table('ci_web_sessions')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->countAllResults();

        // 2. TOTAL SESSIONS
        $data['total_sessions'] = $db->table('ci_web_sessions')->countAllResults();

        // 3. AVERAGE SESSION DURATION
        $duration_query = $db->query("SELECT AVG(TIMESTAMPDIFF(SECOND, session_start, last_ping)) as avg_sec FROM ci_web_sessions");
        $avg_dur = $duration_query->getRowArray();
        $data['avg_session_duration_min'] = isset($avg_dur['avg_sec']) ? round($avg_dur['avg_sec'] / 60, 2) : 0;

        // 4. AVERAGE PAGE LOAD SPEED
        $load_query = $db->table('ci_web_health_logs')
            ->select('AVG(page_load_time_ms) as avg_load')
            ->where('log_type', 'performance')
            ->where('page_load_time_ms IS NOT NULL')
            ->get()
            ->getRowArray();
        $data['avg_page_load_ms'] = isset($load_query['avg_load']) ? round($load_query['avg_load'], 0) : 0;

        // 5. TOTAL JS ERRORS
        $data['total_errors'] = $db->table('ci_web_health_logs')
            ->where('log_type', 'js_error')
            ->countAllResults();

        // 6. ONLINE USERS LIST
        $data['online_users_list'] = $db->table('ci_web_sessions')
            ->select('ci_web_sessions.*, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users.username, ci_erp_users.user_type, ci_erp_users.profile_photo')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_web_sessions.user_id', 'left')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->orderBy('last_ping', 'DESC')
            ->get()
            ->getResultArray();

        // 7. POPULAR PAGES/ROUTES CURRENTLY ACCESSED LIVE
        $data['current_features'] = $db->table('ci_web_sessions')
            ->select('current_url, COUNT(session_id) as count')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->where('current_url IS NOT NULL')
            ->groupBy('current_url')
            ->orderBy('count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // 8. ACTIVE LOCATIONS
        $data['current_locations'] = $db->table('ci_web_sessions')
            ->select('location_city, location_country, COUNT(session_id) as count')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->where('location_city IS NOT NULL')
            ->groupBy('location_city, location_country')
            ->orderBy('count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // 9. DAU TREND (Last 7 Days)
        $seven_days_ago = date('Y-m-d H:i:s', strtotime('-7 days'));
        $data['dau_trend'] = $db->table('ci_web_sessions')
            ->select('DATE(created_at) as date, COUNT(DISTINCT user_id) as total')
            ->where('created_at >=', $seven_days_ago)
            ->groupBy('DATE(created_at)')
            ->orderBy('date', 'ASC')
            ->get()
            ->getResultArray();

        // 10. PAGE LOAD SPEED TREND (Last 7 Days)
        $data['speed_trend'] = $db->table('ci_web_health_logs')
            ->select('DATE(created_at) as date, AVG(page_load_time_ms) as avg_load')
            ->where('log_type', 'performance')
            ->where('created_at >=', $seven_days_ago)
            ->groupBy('DATE(created_at)')
            ->orderBy('date', 'ASC')
            ->get()
            ->getResultArray();

        // 11. SLOWEST PAGES LIST (Top 10)
        $data['slowest_pages'] = $db->table('ci_web_health_logs')
            ->select('current_url, AVG(page_load_time_ms) as avg_load, COUNT(id) as load_count')
            ->where('log_type', 'performance')
            ->where('page_load_time_ms IS NOT NULL')
            ->groupBy('current_url')
            ->orderBy('avg_load', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        // 12. RECENT JS ERRORS (Top 15)
        $data['recent_errors'] = $db->table('ci_web_health_logs')
            ->select('ci_web_health_logs.*, ci_web_sessions.browser_name, ci_web_sessions.browser_version, ci_web_sessions.os_name, ci_web_sessions.os_version, ci_erp_users.first_name, ci_erp_users.last_name')
            ->join('ci_web_sessions', 'ci_web_sessions.session_id = ci_web_health_logs.session_id')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_web_sessions.user_id', 'left')
            ->where('log_type', 'js_error')
            ->orderBy('created_at', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();

        $data['subview'] = view('erp/telemetry/web_tracking', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function get_realtime_data()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Unauthorized'], 401);
        }

        $db = \Config\Database::connect();
        $three_mins_ago = date('Y-m-d H:i:s', time() - 180);

        // Online Users Count
        $online_users = $db->table('ci_web_sessions')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->countAllResults();

        // Popular Features/URLs
        $current_features = $db->table('ci_web_sessions')
            ->select('current_url, COUNT(session_id) as count')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->where('current_url IS NOT NULL')
            ->groupBy('current_url')
            ->orderBy('count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // Active Locations
        $current_locations = $db->table('ci_web_sessions')
            ->select('location_city, location_country, COUNT(session_id) as count')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->where('location_city IS NOT NULL')
            ->groupBy('location_city, location_country')
            ->orderBy('count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // Online Users List
        $online_users_list = $db->table('ci_web_sessions')
            ->select('ci_web_sessions.*, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users.username, ci_erp_users.user_type, ci_erp_users.profile_photo')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_web_sessions.user_id', 'left')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->orderBy('last_ping', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($online_users_list as &$u) {
            $u['name'] = $u['first_name'] ? ($u['first_name'] . ' ' . $u['last_name']) : 'Guest';
            $u['time_ago'] = timeago(strtotime($u['last_ping']));
            $u['user_role_label'] = empty($u['user_id']) ? 'Guest' : (($u['user_type'] === 'customer') ? 'Client' : 'Staff');
        }

        return $this->response->setJSON([
            'online_users' => $online_users,
            'current_features' => $current_features,
            'current_locations' => $current_locations,
            'online_users_list' => $online_users_list
        ]);
    }

    public function ping()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $usession = $session->get('sup_username');
        $user_id = $usession['sup_user_id'];

        $session_id = $this->request->getPost('session_id');
        if (empty($session_id)) {
            return $this->response->setJSON(['status' => false, 'message' => 'session_id is required'], 400);
        }

        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $ip_address = $this->request->getIPAddress();

        // Get user type
        $user_info = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        $user_type = $user_info ? $user_info['user_type'] : null;

        try {
            $existing = $db->table('ci_web_sessions')->where('session_id', $session_id)->get()->getRowArray();

            $update_data = [
                'user_id' => $user_id,
                'user_type' => $user_type,
                'last_ping' => $now,
                'updated_at' => $now
            ];

            $current_url = $this->request->getPost('current_url');
            if ($current_url !== null) {
                $update_data['current_url'] = $current_url;
            }

            if ($existing) {
                $db->table('ci_web_sessions')->where('session_id', $session_id)->update($update_data);
            } else {
                // Get Geolocation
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
                        log_message('error', 'Web GeopIP error: ' . $e->getMessage());
                        $city = 'Error';
                        $country = 'Error';
                    }
                }

                $insert_data = [
                    'session_id' => $session_id,
                    'user_id' => $user_id,
                    'browser_name' => $this->request->getPost('browser_name') ?: 'Unknown',
                    'browser_version' => $this->request->getPost('browser_version') ?: 'Unknown',
                    'os_name' => $this->request->getPost('os_name') ?: 'Unknown',
                    'os_version' => $this->request->getPost('os_version') ?: 'Unknown',
                    'user_type' => $user_type,
                    'ip_address' => $ip_address,
                    'location_city' => $city,
                    'location_country' => $country,
                    'current_url' => $current_url ?: '/',
                    'session_start' => $now,
                    'last_ping' => $now,
                    'created_at' => $now,
                    'updated_at' => $now
                ];

                $db->table('ci_web_sessions')->insert($insert_data);
            }

            return $this->response->setJSON(['status' => true, 'message' => 'Ping recorded successfully']);
        } catch (\Exception $e) {
            return $this->response->setJSON(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function log_health()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $session_id = $this->request->getPost('session_id');
        $log_type = $this->request->getPost('log_type') ?: 'performance';

        if (empty($session_id)) {
            return $this->response->setJSON(['status' => false, 'message' => 'session_id is required'], 400);
        }

        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        try {
            $log_data = [
                'session_id' => $session_id,
                'log_type' => $log_type,
                'message' => $this->request->getPost('message') ?: '',
                'stack_trace' => $this->request->getPost('stack_trace') ?: null,
                'page_load_time_ms' => $this->request->getPost('page_load_time_ms') !== null ? (int)$this->request->getPost('page_load_time_ms') : null,
                'current_url' => $this->request->getPost('current_url') ?: '/',
                'created_at' => $now
            ];

            $db->table('ci_web_health_logs')->insert($log_data);

            return $this->response->setJSON(['status' => true, 'message' => 'Health log recorded successfully']);
        } catch (\Exception $e) {
            return $this->response->setJSON(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function initDatabase()
    {
        if (cache()->get('ci_web_tracking_tables_init')) {
            return;
        }

        try {
            $db = \Config\Database::connect();
            
            $db->query("CREATE TABLE IF NOT EXISTS `ci_web_sessions` (
              `session_id` VARCHAR(50) NOT NULL PRIMARY KEY,
              `user_id` INT(11) NULL,
              `browser_name` VARCHAR(50) NOT NULL,
              `browser_version` VARCHAR(50) NOT NULL,
              `os_name` VARCHAR(50) NOT NULL,
              `os_version` VARCHAR(50) NOT NULL,
              `user_type` VARCHAR(50) NULL,
              `ip_address` VARCHAR(45) NOT NULL,
              `location_city` VARCHAR(100) NULL,
              `location_country` VARCHAR(100) NULL,
              `current_url` VARCHAR(255) NULL,
              `session_start` DATETIME NOT NULL,
              `last_ping` DATETIME NOT NULL,
              `session_end` DATETIME NULL,
              `created_at` DATETIME NOT NULL,
              `updated_at` DATETIME NOT NULL,
              INDEX (`user_id`),
              INDEX (`last_ping`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $db->query("CREATE TABLE IF NOT EXISTS `ci_web_health_logs` (
              `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
              `session_id` VARCHAR(50) NOT NULL,
              `log_type` VARCHAR(50) NOT NULL,
              `message` TEXT NOT NULL,
              `stack_trace` TEXT NULL,
              `page_load_time_ms` INT(11) NULL,
              `current_url` VARCHAR(255) NOT NULL,
              `created_at` DATETIME NOT NULL,
              `updated_at` DATETIME NULL,
              INDEX (`session_id`),
              INDEX (`log_type`),
              FOREIGN KEY (`session_id`) REFERENCES `ci_web_sessions`(`session_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            cache()->save('ci_web_tracking_tables_init', 1, 86400);
        } catch (\Throwable $e) {
            log_message('error', 'initDatabase WebTracking error: ' . $e->getMessage());
        }
    }
}
