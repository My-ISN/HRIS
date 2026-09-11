<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ReminderModel;
use App\Controllers\Mobile\BaseMobileController;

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

        $data = [
            'title'       => 'Pengingat (Reminder) | ' . ($sys['application_name'] ?? 'HRIS'),
            'path_url'    => 'reminders',
            'breadcrumbs' => 'Pengingat (Reminder)',
            'user_info'   => $user_info,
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

            $db->table('ci_reminders')->where('reminder_id', $id)->delete();

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Pengingat berhasil dihapus.',
            ]);

        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => false, 'message' => $e->getMessage()])->setStatusCode(500);
        }
    }
}
