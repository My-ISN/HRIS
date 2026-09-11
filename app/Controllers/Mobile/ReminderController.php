<?php

namespace App\Controllers\Mobile;

use CodeIgniter\API\ResponseTrait;

/**
 * ReminderController - Foxgeen Mobile API Module
 * Handles CRUD and FCM Push Notifications for Reminders (All Staff).
 */
class ReminderController extends BaseMobileController
{
    use ResponseTrait;

    /**
     * Ensure ci_reminders table exists with correct schema
     */
    private function initDatabase()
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

    /**
     * Get reminders list with stats
     * Scoped specifically to the logged-in user creator
     */
    public function get_reminders()
    {
        $this->initDatabase();

        $user_id = $this->request->getGet('user_id');
        $filter  = $this->request->getGet('filter') ?? 'all';
        $search  = $this->request->getGet('search');

        try {
            $db = \Config\Database::connect();
            $builder = $db->table('ci_reminders r')
                ->select('r.*, u.first_name, u.last_name, u.profile_photo')
                ->join('ci_erp_users u', 'r.user_id = u.user_id', 'left');

            // Filter by creator user_id
            if (!empty($user_id)) {
                $builder->where('r.user_id', (int)$user_id);
            }

            $today = date('Y-m-d');

            if ($filter === 'today') {
                $builder->where('r.reminder_date', $today);
            } elseif ($filter === 'upcoming') {
                $builder->where('r.reminder_date >=', $today)
                        ->where('r.is_done', 0);
            } elseif ($filter === 'completed') {
                $builder->where('r.is_done', 1);
            } elseif ($filter === 'active') {
                $builder->where('r.is_done', 0);
            }

            if (!empty($search)) {
                $builder->like('r.title', $search);
            }

            // Order by is_done ASC, reminder_date ASC, reminder_time ASC, created_at DESC
            $builder->orderBy('r.is_done', 'ASC');
            $builder->orderBy('r.reminder_date', 'ASC');
            $builder->orderBy('r.reminder_time', 'ASC');
            $builder->orderBy('r.created_at', 'DESC');

            $reminders = $builder->get()->getResultArray();

            // Calculate user-specific statistics
            $statsBuilder = $db->table('ci_reminders');
            if (!empty($user_id)) {
                $statsBuilder->where('user_id', (int)$user_id);
            }
            $totalCount = $statsBuilder->countAllResults();

            $completedBuilder = $db->table('ci_reminders')->where('is_done', 1);
            if (!empty($user_id)) {
                $completedBuilder->where('user_id', (int)$user_id);
            }
            $completedCount = $completedBuilder->countAllResults();

            $todayBuilder = $db->table('ci_reminders')->where(['reminder_date' => $today, 'is_done' => 0]);
            if (!empty($user_id)) {
                $todayBuilder->where('user_id', (int)$user_id);
            }
            $todayCount = $todayBuilder->countAllResults();

            $upcomingBuilder = $db->table('ci_reminders')->where('reminder_date >', $today)->where('is_done', 0);
            if (!empty($user_id)) {
                $upcomingBuilder->where('user_id', (int)$user_id);
            }
            $upcomingCount = $upcomingBuilder->countAllResults();

            return $this->respond([
                'status' => true,
                'data' => $reminders,
                'stats' => [
                    'total' => $totalCount,
                    'completed' => $completedCount,
                    'today' => $todayCount,
                    'upcoming' => $upcomingCount,
                    'active' => $totalCount - $completedCount
                ]
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Add a new reminder and send FCM push notification to the creator's devices
     */
    public function add_reminder()
    {
        $this->initDatabase();

        try {
            $user_id = $this->request->getPost('user_id');
            $title = trim((string)$this->request->getPost('title'));
            $reminder_date = $this->request->getPost('reminder_date');
            $reminder_time = $this->request->getPost('reminder_time');
            $zoom_url = trim((string)($this->request->getPost('zoom_url') ?: $this->request->getPost('url')));

            if (!$user_id || empty($title) || empty($reminder_date)) {
                return $this->respond([
                    'status' => false,
                    'message' => 'User ID, Nama Reminder, dan Tanggal wajib diisi.'
                ], 400);
            }

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user && isset($user['company_id']) && $user['company_id']) ? $user['company_id'] : 1;

            // Format time if provided
            $formatted_time = null;
            if (!empty($reminder_time)) {
                $timeParts = explode(':', $reminder_time);
                if (count($timeParts) >= 2) {
                    $formatted_time = sprintf('%02d:%02d:00', (int)$timeParts[0], (int)$timeParts[1]);
                }
            }

            $insertData = [
                'company_id'    => $company_id,
                'user_id'       => (int)$user_id,
                'title'         => $title,
                'reminder_date' => $reminder_date,
                'reminder_time' => $formatted_time,
                'zoom_url'      => !empty($zoom_url) ? $zoom_url : null,
                'is_done'       => 0,
                'is_notified'   => 0,
                'created_at'    => date('Y-m-d H:i:s')
            ];

            $db->table('ci_reminders')->insert($insertData);
            $reminder_id = $db->insertID();

            // SEND FCM CONFIRMATION TO THE CREATOR'S DEVICES ONLY
            $tokens = $db->table('ci_user_fcm_tokens')
                ->select('fcm_token')
                ->where('user_id', (int)$user_id)
                ->where('fcm_token IS NOT NULL')
                ->where('fcm_token !=', '')
                ->get()
                ->getResultArray();

            $fcmSentCount = 0;
            if (!empty($tokens)) {
                $fcmTokens = array_values(array_unique(array_filter(array_column($tokens, 'fcm_token'))));
                if (!empty($fcmTokens)) {
                    $timeStr = !empty($formatted_time) ? ' jam ' . substr($formatted_time, 0, 5) : '';
                    $dateFormatted = date('d M Y', strtotime($reminder_date));

                    $notifTitle = "⏰ Pengingat Disimpan: $title";
                    $notifBody = "Pengingat berhasil dibuat untuk $dateFormatted$timeStr: \"$title\"";

                    self::send_push($fcmTokens, $notifTitle, $notifBody, [
                        'type' => 'reminder',
                        'reminder_id' => (string)$reminder_id,
                        'title' => (string)$title,
                        'zoom_url' => (string)$zoom_url
                    ]);
                    $fcmSentCount = count($fcmTokens);
                }
            }

            return $this->respond([
                'status' => true,
                'message' => 'Reminder berhasil disimpan.',
                'reminder_id' => $reminder_id,
                'fcm_recipients' => $fcmSentCount
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update an existing reminder
     */
    public function update_reminder()
    {
        $this->initDatabase();

        try {
            $reminder_id = $this->request->getPost('reminder_id');
            $user_id = $this->request->getPost('user_id');
            $title = trim((string)$this->request->getPost('title'));
            $reminder_date = $this->request->getPost('reminder_date');
            $reminder_time = $this->request->getPost('reminder_time');
            $zoom_url = trim((string)($this->request->getPost('zoom_url') ?: $this->request->getPost('url')));

            if (!$reminder_id || empty($title) || empty($reminder_date)) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Reminder ID, Nama Reminder, dan Tanggal wajib diisi.'
                ], 400);
            }

            $db = \Config\Database::connect();
            $builder = $db->table('ci_reminders')->where('reminder_id', $reminder_id);
            if (!empty($user_id)) {
                $builder->where('user_id', (int)$user_id);
            }
            $existing = $builder->get()->getRowArray();

            if (!$existing) {
                return $this->respond(['status' => false, 'message' => 'Reminder tidak ditemukan atau tidak memiliki akses.'], 404);
            }

            $formatted_time = null;
            if (!empty($reminder_time)) {
                $timeParts = explode(':', $reminder_time);
                if (count($timeParts) >= 2) {
                    $formatted_time = sprintf('%02d:%02d:00', (int)$timeParts[0], (int)$timeParts[1]);
                }
            }

            $updateData = [
                'title'         => $title,
                'reminder_date' => $reminder_date,
                'reminder_time' => $formatted_time,
                'zoom_url'      => !empty($zoom_url) ? $zoom_url : null,
                'is_notified'   => 0 // Reset notification state if time/date changes
            ];

            $db->table('ci_reminders')->where('reminder_id', $reminder_id)->update($updateData);

            return $this->respond([
                'status' => true,
                'message' => 'Reminder berhasil diperbarui.'
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Toggle Done status of a reminder
     */
    public function toggle_reminder()
    {
        $this->initDatabase();

        try {
            $reminder_id = $this->request->getPost('reminder_id');
            $user_id = $this->request->getPost('user_id');

            if (!$reminder_id) {
                return $this->respond(['status' => false, 'message' => 'Reminder ID is required.'], 400);
            }

            $db = \Config\Database::connect();
            $builder = $db->table('ci_reminders')->where('reminder_id', $reminder_id);
            if (!empty($user_id)) {
                $builder->where('user_id', (int)$user_id);
            }
            $existing = $builder->get()->getRowArray();

            if (!$existing) {
                return $this->respond(['status' => false, 'message' => 'Reminder tidak ditemukan.'], 404);
            }

            $new_status = ($existing['is_done'] == 1) ? 0 : 1;
            $completed_at = ($new_status == 1) ? date('Y-m-d H:i:s') : null;

            $db->table('ci_reminders')
                ->where('reminder_id', $reminder_id)
                ->update([
                    'is_done' => $new_status,
                    'completed_at' => $completed_at
                ]);

            return $this->respond([
                'status' => true,
                'message' => $new_status == 1 ? 'Reminder ditandai selesai.' : 'Reminder diaktifkan kembali.',
                'is_done' => $new_status
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete a reminder
     */
    public function delete_reminder()
    {
        $this->initDatabase();

        try {
            $reminder_id = $this->request->getPost('reminder_id');
            $user_id = $this->request->getPost('user_id');

            if (!$reminder_id) {
                return $this->respond(['status' => false, 'message' => 'Reminder ID is required.'], 400);
            }

            $db = \Config\Database::connect();
            $builder = $db->table('ci_reminders')->where('reminder_id', $reminder_id);
            if (!empty($user_id)) {
                $builder->where('user_id', (int)$user_id);
            }
            $existing = $builder->get()->getRowArray();

            if (!$existing) {
                return $this->respond(['status' => false, 'message' => 'Reminder tidak ditemukan atau tidak memiliki akses.'], 404);
            }

            $db->table('ci_reminders')->where('reminder_id', $reminder_id)->delete();

            return $this->respond(['status' => true, 'message' => 'Reminder berhasil dihapus.'], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Check and process due reminders to send FCM push notifications
     */
    public function check_due_reminders()
    {
        $result = $this->processDueRemindersInternal();
        
        if ($this->response === null) {
            $this->response = \Config\Services::response();
        }

        $statusCode = ($result['status'] ?? false) ? 200 : 500;
        return $this->respond($result, $statusCode);
    }

    /**
     * Internal processor for due reminders (called by Spark command or HTTP endpoint)
     * Sends notification specifically to each reminder's creator
     */
    public function processDueRemindersInternal()
    {
        $this->initDatabase();
        date_default_timezone_set('Asia/Jakarta');

        try {
            $db = \Config\Database::connect();
            $today = date('Y-m-d');
            $nowTime = date('H:i:s');

            // Find due reminders that are not done and not notified yet
            $sql = "SELECT r.*, u.first_name, u.last_name
                    FROM ci_reminders r
                    LEFT JOIN ci_erp_users u ON r.user_id = u.user_id
                    WHERE r.is_done = 0
                    AND r.is_notified = 0
                    AND (
                        r.reminder_date < ?
                        OR (r.reminder_date = ? AND (r.reminder_time IS NULL OR r.reminder_time <= ?))
                    )";

            $dueReminders = $db->query($sql, [$today, $today, $nowTime])->getResultArray();

            $sentCount = 0;
            foreach ($dueReminders as $reminder) {
                // Fetch FCM tokens specifically for the reminder owner
                $tokens = $db->table('ci_user_fcm_tokens')
                    ->select('fcm_token')
                    ->where('user_id', (int)$reminder['user_id'])
                    ->where('fcm_token IS NOT NULL')
                    ->where('fcm_token !=', '')
                    ->get()
                    ->getResultArray();

                $fcmTokens = !empty($tokens) ? array_values(array_unique(array_filter(array_column($tokens, 'fcm_token')))) : [];

                if (!empty($fcmTokens)) {
                    $timeStr = !empty($reminder['reminder_time']) ? ' (' . substr($reminder['reminder_time'], 0, 5) . ')' : '';
                    $title = "⏰ Waktunya Pengingat: " . $reminder['title'];
                    $body = "Pengingat untuk hari ini" . $timeStr . ": " . $reminder['title'];

                    self::send_push($fcmTokens, $title, $body, [
                        'type' => 'reminder',
                        'reminder_id' => (string)$reminder['reminder_id'],
                        'title' => (string)$reminder['title']
                    ]);
                    $sentCount++;
                }

                // Mark as notified so it won't send multiple times
                $db->table('ci_reminders')
                    ->where('reminder_id', $reminder['reminder_id'])
                    ->update(['is_notified' => 1]);
            }

            return [
                'status' => true,
                'message' => "Processed " . count($dueReminders) . " due reminders, sent notifications to $sentCount reminders.",
                'total_due' => count($dueReminders),
                'notifications_sent' => $sentCount
            ];

        } catch (\Exception $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }
}
