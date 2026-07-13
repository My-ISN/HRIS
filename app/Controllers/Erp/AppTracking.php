<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use CodeIgniter\API\ResponseTrait;

class AppTracking extends BaseController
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
            if (!in_array('mobile_app4', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        // Auto Setup/Verify Database Tables
        $this->initDatabase();

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'App Tracking & Telemetri | ' . $xin_system['application_name'];
        $data['path_url'] = 'app_tracking';
        $data['breadcrumbs'] = 'App Tracking & Telemetri';

        $db = \Config\Database::connect();

        // Auto clean up data older than 30 days to prevent table growth
        $cleanup_date = date('Y-m-d H:i:s', strtotime('-30 days'));
        $db->table('ci_app_sessions')->where('created_at <', $cleanup_date)->delete();

        // ── 1. REALTIME METRICS ──
        $three_mins_ago = date('Y-m-d H:i:s', time() - 180);
        
        // Online users count
        $data['online_users'] = $db->table('ci_app_sessions')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->countAllResults();

        // Active screens/features currently
        $data['current_features'] = $db->table('ci_app_sessions')
            ->select('current_feature, COUNT(session_id) as count')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->where('current_feature IS NOT NULL')
            ->groupBy('current_feature')
            ->orderBy('count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // Online Users List
        $data['online_users_list'] = $db->table('ci_app_sessions')
            ->select('ci_app_sessions.*, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users.username')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_app_sessions.user_id', 'left')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->orderBy('last_ping', 'DESC')
            ->get()
            ->getResultArray();

        // Active locations
        $data['current_locations'] = $db->table('ci_app_sessions')
            ->select('location_city, location_country, COUNT(session_id) as count')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->where('location_city IS NOT NULL')
            ->groupBy('location_city, location_country')
            ->orderBy('count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // ── 2. DOWNLOAD STATISTICS ──
        // Downloads per version
        $data['version_downloads'] = $db->table('ci_app_downloads')
            ->select('ci_app_versions.version, COUNT(ci_app_downloads.id) as total')
            ->join('ci_app_versions', 'ci_app_versions.id = ci_app_downloads.version_id')
            ->groupBy('ci_app_downloads.version_id')
            ->orderBy('total', 'DESC')
            ->get()
            ->getResultArray();

        // Downloads trend last 14 days
        $fourteen_days_ago = date('Y-m-d H:i:s', strtotime('-14 days'));
        $data['download_trend'] = $db->table('ci_app_downloads')
            ->select('DATE(created_at) as date, COUNT(id) as total')
            ->where('created_at >=', $fourteen_days_ago)
            ->groupBy('DATE(created_at)')
            ->orderBy('date', 'ASC')
            ->get()
            ->getResultArray();

        // ── 3. ENGAGEMENT METRICS ──
        // Average session duration (in minutes)
        $duration_query = $db->query("SELECT AVG(TIMESTAMPDIFF(SECOND, session_start, last_ping)) as avg_sec FROM ci_app_sessions");
        $avg_dur = $duration_query->getRowArray();
        $data['avg_session_duration_min'] = isset($avg_dur['avg_sec']) ? round($avg_dur['avg_sec'] / 60, 2) : 0;

        // Total Sessions
        $data['total_sessions'] = $db->table('ci_app_sessions')->countAllResults();

        // Favorite features based on custom events
        $data['favorite_features'] = $db->table('ci_app_events')
            ->select('event_name, COUNT(id) as count')
            ->groupBy('event_name')
            ->orderBy('count', 'DESC')
            ->limit(6)
            ->get()
            ->getResultArray();

        // DAU (Daily Active Users) last 7 days
        $seven_days_ago = date('Y-m-d H:i:s', strtotime('-7 days'));
        $data['dau_trend'] = $db->table('ci_app_sessions')
            ->select('DATE(created_at) as date, COUNT(DISTINCT device_id) as total')
            ->where('created_at >=', $seven_days_ago)
            ->groupBy('DATE(created_at)')
            ->orderBy('date', 'ASC')
            ->get()
            ->getResultArray();

        // ── 4. APP HEALTH METRICS ──
        // Crash count
        $data['total_crashes'] = $db->table('ci_app_health_logs')
            ->where('log_type', 'crash')
            ->countAllResults();

        // Crash rate calculation (sessions with crashes / total sessions)
        $sessions_with_crashes = $db->table('ci_app_health_logs')
            ->select('COUNT(DISTINCT session_id) as count')
            ->where('log_type', 'crash')
            ->get()
            ->getRowArray();
        $total_sessions = $data['total_sessions'] ?: 1;
        $data['crash_rate'] = round(($sessions_with_crashes['count'] / $total_sessions) * 100, 2);

        // Average Loading Time (boot/speed)
        $load_query = $db->table('ci_app_health_logs')
            ->select('AVG(loading_time_ms) as avg_load')
            ->where('log_type', 'performance')
            ->where('loading_time_ms IS NOT NULL')
            ->get()
            ->getRowArray();
        $data['avg_loading_time_ms'] = isset($load_query['avg_load']) ? round($load_query['avg_load'], 0) : 0;

        // Average Memory Used (RSS)
        $mem_query = $db->table('ci_app_health_logs')
            ->select('AVG(memory_used_mb) as avg_mem')
            ->where('log_type', 'memory')
            ->where('memory_used_mb IS NOT NULL')
            ->get()
            ->getRowArray();
        $data['avg_memory_used_mb'] = isset($mem_query['avg_mem']) ? round($mem_query['avg_mem'], 2) : 0;

        // Recent Crash Logs
        $data['recent_crashes'] = $db->table('ci_app_health_logs')
            ->select('ci_app_health_logs.*, ci_app_sessions.device_model, ci_app_sessions.os_name, ci_app_sessions.os_version, ci_erp_users.first_name, ci_erp_users.last_name')
            ->join('ci_app_sessions', 'ci_app_sessions.session_id = ci_app_health_logs.session_id')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_app_sessions.user_id', 'left')
            ->where('log_type', 'crash')
            ->orderBy('created_at', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        $data['subview'] = view('erp/telemetry/app_tracking', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function get_realtime_data()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Unauthorized'], 401);
        }

        $UsersModel = new UsersModel();
        $usession = $session->get('sup_username');
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] != 'company') {
            if (!in_array('mobile_app4', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Unauthorized'], 403);
            }
        }

        $db = \Config\Database::connect();
        $three_mins_ago = date('Y-m-d H:i:s', time() - 180);

        // Online Users Count
        $online_users = $db->table('ci_app_sessions')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->countAllResults();

        // Popular Features
        $current_features = $db->table('ci_app_sessions')
            ->select('current_feature, COUNT(session_id) as count')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->where('current_feature IS NOT NULL')
            ->groupBy('current_feature')
            ->orderBy('count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // Online Users List
        $online_users_list = $db->table('ci_app_sessions')
            ->select('ci_app_sessions.*, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users.username')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_app_sessions.user_id', 'left')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->orderBy('last_ping', 'DESC')
            ->get()
            ->getResultArray();

        // Active locations
        $current_locations = $db->table('ci_app_sessions')
            ->select('location_city, location_country, COUNT(session_id) as count')
            ->where('last_ping >=', $three_mins_ago)
            ->where('session_end IS NULL')
            ->where('location_city IS NOT NULL')
            ->groupBy('location_city, location_country')
            ->orderBy('count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // Format times and details nicely for dashboard JS
        foreach ($online_users_list as &$u) {
            $u['name'] = $u['first_name'] ? ($u['first_name'] . ' ' . $u['last_name']) : 'Guest';
            $u['time_ago'] = timeago(strtotime($u['last_ping']));
        }

        return $this->response->setJSON([
            'online_users' => $online_users,
            'current_features' => $current_features,
            'current_locations' => $current_locations,
            'online_users_list' => $online_users_list
        ]);
    }

    private function initDatabase()
    {
        $db = \Config\Database::connect();
        
        // ci_app_sessions
        $db->query("CREATE TABLE IF NOT EXISTS `ci_app_sessions` (
          `session_id` VARCHAR(50) NOT NULL PRIMARY KEY,
          `user_id` INT(11) NULL,
          `device_id` VARCHAR(100) NOT NULL,
          `device_model` VARCHAR(100) NOT NULL,
          `os_name` VARCHAR(50) NOT NULL,
          `os_version` VARCHAR(50) NOT NULL,
          `app_version` VARCHAR(50) NOT NULL,
          `ip_address` VARCHAR(45) NOT NULL,
          `location_city` VARCHAR(100) NULL,
          `location_country` VARCHAR(100) NULL,
          `current_feature` VARCHAR(100) NULL,
          `session_start` DATETIME NOT NULL,
          `last_ping` DATETIME NOT NULL,
          `session_end` DATETIME NULL,
          `battery_start` INT(3) NULL,
          `battery_end` INT(3) NULL,
          `created_at` DATETIME NOT NULL,
          `updated_at` DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // ci_app_events
        $db->query("CREATE TABLE IF NOT EXISTS `ci_app_events` (
          `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `session_id` VARCHAR(50) NOT NULL,
          `event_name` VARCHAR(100) NOT NULL,
          `event_metadata` TEXT NULL,
          `created_at` DATETIME NOT NULL,
          FOREIGN KEY (`session_id`) REFERENCES `ci_app_sessions`(`session_id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // ci_app_health_logs
        $db->query("CREATE TABLE IF NOT EXISTS `ci_app_health_logs` (
          `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `session_id` VARCHAR(50) NOT NULL,
          `log_type` VARCHAR(50) NOT NULL,
          `message` TEXT NOT NULL,
          `stack_trace` TEXT NULL,
          `loading_time_ms` INT(11) NULL,
          `memory_used_mb` DOUBLE NULL,
          `battery_level` INT(3) NULL,
          `created_at` DATETIME NOT NULL,
          FOREIGN KEY (`session_id`) REFERENCES `ci_app_sessions`(`session_id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // ci_app_downloads
        $db->query("CREATE TABLE IF NOT EXISTS `ci_app_downloads` (
          `id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `version_id` INT(11) NOT NULL,
          `user_id` INT(11) NULL,
          `ip_address` VARCHAR(45) NOT NULL,
          `user_agent` VARCHAR(255) NOT NULL,
          `created_at` DATETIME NOT NULL,
          FOREIGN KEY (`version_id`) REFERENCES `ci_app_versions`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }
}

// Simple timeago helper locally if not loaded globally
if (!function_exists('timeago')) {
    function timeago($time) {
        $diff = time() - $time;
        if ($diff < 1) { return 'Baru saja'; }
        $sec = array(
            12 * 30 * 24 * 60 * 60 => 'tahun',
            30 * 24 * 60 * 60 => 'bulan',
            24 * 60 * 60 => 'hari',
            60 * 60 => 'jam',
            60 => 'menit',
            1 => 'detik'
        );
        foreach ($sec as $secs => $str) {
            $d = $diff / $secs;
            if ($d >= 1) {
                $r = round($d);
                return $r . ' ' . $str . ' yang lalu';
            }
        }
        return date('d-m-Y', $time);
    }
}
