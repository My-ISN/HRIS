<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ReminderModel;
use App\Controllers\Mobile\BaseMobileController;
use App\Libraries\GoogleCalendarService;

class Reminders extends BaseController
{
    private function _ensureTable()
    {
        $db = \Config\Database::connect();
        $db->query("
            CREATE TABLE IF NOT EXISTS `ci_reminders` (
                `reminder_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT(11) NOT NULL DEFAULT 1,
                `user_id` INT(11) NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `reminder_date` DATE NOT NULL,
                `reminder_time` TIME NULL DEFAULT NULL,
                `zoom_url` TEXT NULL DEFAULT NULL,
                `google_event_id` VARCHAR(255) NULL DEFAULT NULL,
                `sync_source` VARCHAR(30) NOT NULL DEFAULT 'hris',
                `google_synced_at` DATETIME NULL DEFAULT NULL,
                `is_done` TINYINT(1) NOT NULL DEFAULT 0,
                `is_notified` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `completed_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`reminder_id`),
                INDEX `idx_user_date` (`user_id`, `reminder_date`),
                INDEX `idx_date_time` (`reminder_date`, `reminder_time`, `is_done`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (!$db->fieldExists('zoom_url', 'ci_reminders')) {
            $db->query("ALTER TABLE `ci_reminders` ADD COLUMN `zoom_url` TEXT NULL DEFAULT NULL AFTER `reminder_time`;");
        }
        if (!$db->fieldExists('google_event_id', 'ci_reminders')) {
            $db->query("ALTER TABLE `ci_reminders` ADD COLUMN `google_event_id` VARCHAR(255) NULL DEFAULT NULL AFTER `zoom_url`;");
            $db->query("ALTER TABLE `ci_reminders` ADD INDEX `idx_google_event` (`google_event_id`);");
        }
        if (!$db->fieldExists('sync_source', 'ci_reminders')) {
            $db->query("ALTER TABLE `ci_reminders` ADD COLUMN `sync_source` VARCHAR(30) NOT NULL DEFAULT 'hris' AFTER `google_event_id`;");
        }
        if (!$db->fieldExists('google_synced_at', 'ci_reminders')) {
            $db->query("ALTER TABLE `ci_reminders` ADD COLUMN `google_synced_at` DATETIME NULL DEFAULT NULL AFTER `sync_source`;");
        }

        // Tabel penyimpan token OAuth Akun Google per user
        $db->query("
            CREATE TABLE IF NOT EXISTS `ci_user_google_accounts` (
                `account_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT(11) NOT NULL,
                `google_email` VARCHAR(191) NOT NULL,
                `google_name` VARCHAR(191) NULL DEFAULT NULL,
                `google_picture` TEXT NULL DEFAULT NULL,
                `access_token` TEXT NOT NULL,
                `refresh_token` TEXT NULL DEFAULT NULL,
                `token_expires_at` INT(11) NULL DEFAULT NULL,
                `calendar_id` VARCHAR(191) NOT NULL DEFAULT 'primary',
                `auto_sync` TINYINT(1) NOT NULL DEFAULT 1,
                `last_sync_at` DATETIME NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`account_id`),
                UNIQUE KEY `idx_user_google` (`user_id`),
                INDEX `idx_google_email` (`google_email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    private function _getUser()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession || !isset($usession['sup_user_id'])) {
            return null;
        }

        $UsersModel = new UsersModel();
        return $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    }

    /**
     * Halaman Utama Pengingat (Reminders)
     */
    public function index()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $this->_getUser();
        if (!$user_info) {
            return redirect()->to(site_url('erp/login'));
        }

        $this->_ensureTable();

        $SystemModel = new SystemModel();
        $sys = $SystemModel->where('setting_id', 1)->first();

        $db = \Config\Database::connect();
        $google_account = $db->table('ci_user_google_accounts')->where('user_id', $user_info['user_id'])->get()->getRowArray();
        $google_service = new GoogleCalendarService();
        $google_configured = $google_service->isConfigured();

        $data = [
            'title'             => 'Pengingat (Reminder) | ' . ($sys['application_name'] ?? 'HRIS'),
            'path_url'          => 'reminders',
            'breadcrumbs'       => 'Pengingat (Reminder)',
            'user_info'         => $user_info,
            'google_account'    => $google_account,
            'google_configured' => $google_configured,
        ];

        $data['subview'] = view('erp/reminders/index', $data);
        return view('erp/layout/layout_main', $data);
    }

    /**
     * API Fetch Reminders List & Statistics
     */
    public function get_reminders()
    {
        $user_info = $this->_getUser();
        if (!$user_info) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $this->_ensureTable();

        $uid    = (int)$user_info['user_id'];
        $filter = $this->request->getGet('filter') ?? 'all';
        $search = trim((string)$this->request->getGet('search'));
        $today  = date('Y-m-d');
        $now    = date('H:i:s');

        try {
            $db = \Config\Database::connect();
            $builder = $db->table('ci_reminders r')
                ->select('r.*, u.first_name, u.last_name, u.profile_photo')
                ->join('ci_erp_users u', 'r.user_id = u.user_id', 'left')
                ->where('r.user_id', $uid);

            if ($filter === 'today') {
                $builder->where('r.reminder_date', $today);
            } elseif ($filter === 'upcoming') {
                $builder->where('r.reminder_date >', $today)->where('r.is_done', 0);
            } elseif ($filter === 'overdue') {
                $builder->where('r.reminder_date <', $today)->where('r.is_done', 0);
            } elseif ($filter === 'completed') {
                $builder->where('r.is_done', 1);
            } elseif ($filter === 'active') {
                $builder->where('r.is_done', 0);
            }

            if (!empty($search)) {
                $builder->like('r.title', $search);
            }

            // Urutkan: yang belum selesai di atas, lalu tanggal terdekat
            $builder->orderBy('r.is_done', 'ASC');
            $builder->orderBy('r.reminder_date', 'ASC');
            $builder->orderBy('r.reminder_time', 'ASC');
            $builder->orderBy('r.created_at', 'DESC');

            $rows = $builder->get()->getResultArray();

            // Format tanggal & status helper
            $items = [];
            foreach ($rows as $row) {
                $remDate = $row['reminder_date'];
                $isDone  = (int)$row['is_done'] === 1;

                if ($isDone) {
                    $statusType = 'completed';
                    $statusLabel = 'Selesai';
                    $statusBadge = 'badge-success';
                } elseif ($remDate === $today) {
                    $statusType = 'today';
                    $statusLabel = 'Hari Ini';
                    $statusBadge = 'badge-warning';
                } elseif ($remDate < $today) {
                    $statusType = 'overdue';
                    $statusLabel = 'Terlewat';
                    $statusBadge = 'badge-danger';
                } else {
                    $statusType = 'upcoming';
                    $statusLabel = 'Mendatang';
                    $statusBadge = 'badge-info';
                }

                $timeFormatted = !empty($row['reminder_time']) ? substr($row['reminder_time'], 0, 5) : '';

                // Indonesian date label
                $ts = strtotime($remDate);
                $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                $monthNames = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                $dateFormatted = $dayNames[date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $monthNames[(int)date('n', $ts)] . ' ' . date('Y', $ts);

                $items[] = array_merge($row, [
                    'date_formatted' => $dateFormatted,
                    'time_formatted' => $timeFormatted,
                    'status_type'    => $statusType,
                    'status_label'   => $statusLabel,
                    'status_badge'   => $statusBadge,
                ]);
            }

            // Calculate user statistics
            $totalCount = $db->table('ci_reminders')->where('user_id', $uid)->countAllResults();
            $completedCount = $db->table('ci_reminders')->where(['user_id' => $uid, 'is_done' => 1])->countAllResults();
            $todayCount = $db->table('ci_reminders')->where(['user_id' => $uid, 'reminder_date' => $today, 'is_done' => 0])->countAllResults();
            $overdueCount = $db->table('ci_reminders')->where(['user_id' => $uid, 'reminder_date <' => $today, 'is_done' => 0])->countAllResults();
            $upcomingCount = $db->table('ci_reminders')->where(['user_id' => $uid, 'reminder_date >' => $today, 'is_done' => 0])->countAllResults();

            return $this->response->setJSON([
                'status' => true,
                'data'   => $items,
                'stats'  => [
                    'total'     => $totalCount,
                    'active'    => $totalCount - $completedCount,
                    'today'     => $todayCount,
                    'overdue'   => $overdueCount,
                    'upcoming'  => $upcomingCount,
                    'completed' => $completedCount,
                ]
            ]);

        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => false, 'message' => $e->getMessage()])->setStatusCode(500);
        }
    }

    /**
     * Tambah Pengingat Baru
     */
    public function add_reminder()
    {
        $user_info = $this->_getUser();
        if (!$user_info) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $this->_ensureTable();

        $uid          = (int)$user_info['user_id'];
        $title        = trim((string)$this->request->getPost('title'));
        $reminderDate = trim((string)$this->request->getPost('reminder_date'));
        $reminderTime = trim((string)$this->request->getPost('reminder_time'));
        $zoomUrl      = trim((string)($this->request->getPost('zoom_url') ?: $this->request->getPost('url')));

        if (empty($title)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Nama pengingat tidak boleh kosong.'])->setStatusCode(400);
        }

        if (empty($reminderDate)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Tanggal pengingat wajib ditentukan.'])->setStatusCode(400);
        }

        $formattedTime = null;
        if (!empty($reminderTime)) {
            $parts = explode(':', $reminderTime);
            if (count($parts) >= 2) {
                $formattedTime = sprintf('%02d:%02d:00', (int)$parts[0], (int)$parts[1]);
            }
        }

        try {
            $db = \Config\Database::connect();
            $companyId = !empty($user_info['company_id']) ? (int)$user_info['company_id'] : 1;

            $insertData = [
                'company_id'    => $companyId,
                'user_id'       => $uid,
                'title'         => $title,
                'reminder_date' => $reminderDate,
                'reminder_time' => $formattedTime,
                'zoom_url'      => !empty($zoomUrl) ? $zoomUrl : null,
                'is_done'       => 0,
                'is_notified'   => 0,
                'created_at'    => date('Y-m-d H:i:s'),
            ];

            $db->table('ci_reminders')->insert($insertData);
            $reminderId = $db->insertID();

            // Push ke Google Calendar jika akun Google terhubung dan sync_google aktif
            $syncGoogle = $this->request->getPost('sync_google');
            if ($syncGoogle !== '0') {
                try {
                    $gService = new GoogleCalendarService();
                    $googleEventId = $gService->createCalendarEvent($uid, [
                        'title'         => $title,
                        'reminder_date' => $reminderDate,
                        'reminder_time' => $formattedTime,
                        'zoom_url'      => $zoomUrl,
                    ]);
                    if (!empty($googleEventId)) {
                        $db->table('ci_reminders')->where('reminder_id', $reminderId)->update([
                            'google_event_id'  => $googleEventId,
                            'google_synced_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                } catch (\Throwable $gErr) {
                    log_message('error', '[Reminder Google Push] ' . $gErr->getMessage());
                }
            }

            // Send FCM Push Notification to user's mobile devices (MyISN app)
            try {
                $tokens = $db->table('ci_user_fcm_tokens')
                    ->select('fcm_token')
                    ->where('user_id', $uid)
                    ->where('fcm_token IS NOT NULL')
                    ->where('fcm_token !=', '')
                    ->get()
                    ->getResultArray();

                if (!empty($tokens)) {
                    $fcmTokens = array_values(array_unique(array_filter(array_column($tokens, 'fcm_token'))));
                    if (!empty($fcmTokens)) {
                        $timeStr = !empty($formattedTime) ? ' jam ' . substr($formattedTime, 0, 5) : '';
                        $dateStr = date('d M Y', strtotime($reminderDate));
                        $notifTitle = "⏰ Pengingat Disimpan: $title";
                        $notifBody = "Pengingat untuk $dateStr$timeStr: \"$title\"";

                        BaseMobileController::send_push($fcmTokens, $notifTitle, $notifBody, [
                            'type'        => 'reminder',
                            'reminder_id' => (string)$reminderId,
                            'title'       => (string)$title,
                            'zoom_url'    => (string)$zoomUrl,
                        ]);
                    }
                }
            } catch (\Throwable $fcmErr) {
                log_message('error', '[Reminder FCM] ' . $fcmErr->getMessage());
            }

            return $this->response->setJSON([
                'status'      => true,
                'message'     => 'Pengingat berhasil disimpan.',
                'reminder_id' => $reminderId,
            ]);

        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => false, 'message' => $e->getMessage()])->setStatusCode(500);
        }
    }

    /**
     * Update Pengingat
     */
    public function update_reminder($id = null)
    {
        $user_info = $this->_getUser();
        if (!$user_info) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $id = (int)($id ?: $this->request->getPost('reminder_id'));
        if ($id <= 0) {
            return $this->response->setJSON(['status' => false, 'message' => 'ID pengingat tidak valid.'])->setStatusCode(400);
        }

        $uid          = (int)$user_info['user_id'];
        $title        = trim((string)$this->request->getPost('title'));
        $reminderDate = trim((string)$this->request->getPost('reminder_date'));
        $reminderTime = trim((string)$this->request->getPost('reminder_time'));
        $zoomUrl      = trim((string)($this->request->getPost('zoom_url') ?: $this->request->getPost('url')));

        if (empty($title) || empty($reminderDate)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Nama pengingat dan tanggal wajib diisi.'])->setStatusCode(400);
        }

        $formattedTime = null;
        if (!empty($reminderTime)) {
            $parts = explode(':', $reminderTime);
            if (count($parts) >= 2) {
                $formattedTime = sprintf('%02d:%02d:00', (int)$parts[0], (int)$parts[1]);
            }
        }

        try {
            $db = \Config\Database::connect();
            $existing = $db->table('ci_reminders')
                ->where(['reminder_id' => $id, 'user_id' => $uid])
                ->get()->getRowArray();

            if (!$existing) {
                return $this->response->setJSON(['status' => false, 'message' => 'Pengingat tidak ditemukan.'])->setStatusCode(404);
            }

            $updateData = [
                'title'         => $title,
                'reminder_date' => $reminderDate,
                'reminder_time' => $formattedTime,
                'zoom_url'      => !empty($zoomUrl) ? $zoomUrl : null,
                'is_notified'   => 0, // Reset status notifikasi agar dapat berbunyi lagi jika waktu diubah
            ];

            $db->table('ci_reminders')->where('reminder_id', $id)->update($updateData);

            // Update juga di Google Calendar jika ada ID event atau dicentang sync
            try {
                $gService = new GoogleCalendarService();
                if (!empty($existing['google_event_id'])) {
                    $gService->updateCalendarEvent($uid, $existing['google_event_id'], [
                        'title'         => $title,
                        'reminder_date' => $reminderDate,
                        'reminder_time' => $formattedTime,
                        'zoom_url'      => $zoomUrl,
                        'is_done'       => $existing['is_done'],
                    ]);
                } elseif ($this->request->getPost('sync_google') === '1') {
                    $eventId = $gService->createCalendarEvent($uid, [
                        'title'         => $title,
                        'reminder_date' => $reminderDate,
                        'reminder_time' => $formattedTime,
                        'zoom_url'      => $zoomUrl,
                    ]);
                    if ($eventId) {
                        $db->table('ci_reminders')->where('reminder_id', $id)->update([
                            'google_event_id'  => $eventId,
                            'google_synced_at' => date('Y-m-d H:i:s')
                        ]);
                    }
                }
            } catch (\Throwable $gErr) {
                log_message('error', '[Reminder Google Update] ' . $gErr->getMessage());
            }

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Pengingat berhasil diperbarui.',
            ]);

        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => false, 'message' => $e->getMessage()])->setStatusCode(500);
        }
    }

    /**
     * Toggle Selesai / Belum
     */
    public function toggle_reminder($id = null)
    {
        $user_info = $this->_getUser();
        if (!$user_info) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $id = (int)($id ?: $this->request->getPost('reminder_id'));
        if ($id <= 0) {
            return $this->response->setJSON(['status' => false, 'message' => 'ID pengingat tidak valid.'])->setStatusCode(400);
        }

        $uid = (int)$user_info['user_id'];

        try {
            $db = \Config\Database::connect();
            $existing = $db->table('ci_reminders')
                ->where(['reminder_id' => $id, 'user_id' => $uid])
                ->get()->getRowArray();

            if (!$existing) {
                return $this->response->setJSON(['status' => false, 'message' => 'Pengingat tidak ditemukan.'])->setStatusCode(404);
            }

            $newStatus = ((int)$existing['is_done'] === 1) ? 0 : 1;
            $completedAt = ($newStatus === 1) ? date('Y-m-d H:i:s') : null;

            $db->table('ci_reminders')->where('reminder_id', $id)->update([
                'is_done'      => $newStatus,
                'completed_at' => $completedAt,
            ]);

            // Update status ke Google Calendar jika ada
            if (!empty($existing['google_event_id'])) {
                try {
                    $gService = new GoogleCalendarService();
                    $gService->updateCalendarEvent($uid, $existing['google_event_id'], [
                        'title'         => $existing['title'],
                        'reminder_date' => $existing['reminder_date'],
                        'reminder_time' => $existing['reminder_time'],
                        'zoom_url'      => $existing['zoom_url'],
                        'is_done'       => $newStatus,
                    ]);
                } catch (\Throwable $gErr) {
                    log_message('error', '[Reminder Google Toggle] ' . $gErr->getMessage());
                }
            }

            return $this->response->setJSON([
                'status'  => true,
                'message' => $newStatus === 1 ? 'Pengingat ditandai selesai.' : 'Pengingat diaktifkan kembali.',
                'is_done' => $newStatus,
            ]);

        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => false, 'message' => $e->getMessage()])->setStatusCode(500);
        }
    }

    /**
     * Hapus Pengingat
     */
    public function delete_reminder($id = null)
    {
        $user_info = $this->_getUser();
        if (!$user_info) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $id = (int)($id ?: $this->request->getPost('reminder_id'));
        if ($id <= 0) {
            return $this->response->setJSON(['status' => false, 'message' => 'ID pengingat tidak valid.'])->setStatusCode(400);
        }

        $uid = (int)$user_info['user_id'];

        try {
            $db = \Config\Database::connect();
            $existing = $db->table('ci_reminders')
                ->where(['reminder_id' => $id, 'user_id' => $uid])
                ->get()->getRowArray();

            if (!$existing) {
                return $this->response->setJSON(['status' => false, 'message' => 'Pengingat tidak ditemukan.'])->setStatusCode(404);
            }

            // Hapus juga di Google Calendar jika ada ID event
            if (!empty($existing['google_event_id'])) {
                try {
                    $gService = new GoogleCalendarService();
                    $gService->deleteCalendarEvent($uid, $existing['google_event_id']);
                } catch (\Throwable $gErr) {
                    log_message('error', '[Reminder Google Delete] ' . $gErr->getMessage());
                }
            }

            $db->table('ci_reminders')->where('reminder_id', $id)->delete();

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Pengingat berhasil dihapus.',
            ]);

        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => false, 'message' => $e->getMessage()])->setStatusCode(500);
        }
    }

    /**
     * Redirect User ke Halaman Login Google OAuth
     */
    public function google_auth()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $this->_getUser();
        if (!$user_info) {
            return redirect()->to(site_url('erp/login'));
        }

        $this->_ensureTable();
        $service = new GoogleCalendarService();

        if (!$service->isConfigured()) {
            return redirect()->to(site_url('erp/reminders'))->with('error', 'Kredensial Google OAuth belum dikonfigurasi di file .env server.');
        }

        $redirectUri = site_url('erp/reminders/google_callback');
        $state = bin2hex(random_bytes(16));
        $session->set('google_oauth_state', $state);

        $authUrl = $service->getAuthUrl($redirectUri, $state);
        return redirect()->to($authUrl);
    }

    /**
     * Tangani Redirect Balik dari Google OAuth (Callback)
     */
    public function google_callback()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $this->_getUser();
        if (!$user_info) {
            return redirect()->to(site_url('erp/login'));
        }

        $this->_ensureTable();
        $code  = $this->request->getGet('code');
        $error = $this->request->getGet('error');

        if (!empty($error)) {
            return redirect()->to(site_url('erp/reminders'))->with('error', 'Otorisasi Google dibatalkan: ' . esc($error));
        }

        if (empty($code)) {
            return redirect()->to(site_url('erp/reminders'))->with('error', 'Kode otorisasi Google tidak ditemukan.');
        }

        $redirectUri = site_url('erp/reminders/google_callback');
        $service = new GoogleCalendarService();
        $res = $service->authenticateWithCode($code, $redirectUri, (int)$user_info['user_id']);

        if (!$res['status']) {
            return redirect()->to(site_url('erp/reminders'))->with('error', $res['message']);
        }

        // Jalankan auto-sync awal
        try {
            $service->fullTwoWaySync((int)$user_info['user_id'], (int)($user_info['company_id'] ?? 1));
        } catch (\Throwable $syncErr) {
            log_message('error', '[Google Initial Sync] ' . $syncErr->getMessage());
        }

        return redirect()->to(site_url('erp/reminders'))->with('message', 'Akun Google (' . esc($res['google_email']) . ') berhasil dihubungkan! Pengingat otomatis disinkronkan.');
    }

    /**
     * Putuskan Sambungan Akun Google
     */
    public function google_disconnect()
    {
        $user_info = $this->_getUser();
        if (!$user_info) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $this->_ensureTable();
        $db = \Config\Database::connect();
        $db->table('ci_user_google_accounts')->where('user_id', $user_info['user_id'])->delete();

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Koneksi akun Google berhasil diputuskan.'
        ]);
    }

    /**
     * Ambil Status Akun Google Terkini (AJAX)
     */
    public function google_status()
    {
        $user_info = $this->_getUser();
        if (!$user_info) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $this->_ensureTable();
        $db = \Config\Database::connect();
        $account = $db->table('ci_user_google_accounts')->where('user_id', $user_info['user_id'])->get()->getRowArray();

        return $this->response->setJSON([
            'status'     => true,
            'connected'  => !empty($account),
            'account'    => $account ? [
                'email'        => $account['google_email'],
                'name'         => $account['google_name'],
                'picture'      => $account['google_picture'],
                'last_sync_at' => $account['last_sync_at'] ? date('d M Y, H:i', strtotime($account['last_sync_at'])) : null,
            ] : null
        ]);
    }

    /**
     * Jalankan Sinkronisasi 2-Arah Sekarang (AJAX)
     */
    public function sync_google()
    {
        $user_info = $this->_getUser();
        if (!$user_info) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $this->_ensureTable();
        $service = new GoogleCalendarService();
        $uid = (int)$user_info['user_id'];
        $cid = (int)($user_info['company_id'] ?? 1);

        $result = $service->fullTwoWaySync($uid, $cid);
        return $this->response->setJSON($result);
    }
}
