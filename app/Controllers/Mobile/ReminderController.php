<?php

namespace App\Controllers\Mobile;

use App\Models\ReminderModel;

class ReminderController extends BaseMobileController
{
    private function initDatabase()
    {
        $db = \Config\Database::connect();
        $db->query("CREATE TABLE IF NOT EXISTS `ci_reminders` (
          `reminder_id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
          `company_id` INT(11) NOT NULL DEFAULT 1,
          `user_id` INT(11) NOT NULL,
          `title` VARCHAR(255) NOT NULL,
          `reminder_date` DATE NOT NULL,
          `reminder_time` TIME NULL,
          `is_done` TINYINT(1) NOT NULL DEFAULT 0,
          `is_notified` TINYINT(1) NOT NULL DEFAULT 0,
          `completed_at` DATETIME NULL,
          `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
          INDEX (`user_id`),
          INDEX (`reminder_date`),
          INDEX (`is_done`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }

    /**
     * Get list of reminders for a user
     * Query parameters:
     * - user_id (required)
     * - filter ('all', 'today', 'upcoming', 'completed', 'active')
     * - search (optional)
     */
    public function get_reminders()
    {
        $this->initDatabase();
        $user_id = $this->request->getGet('user_id');
        $filter = $this->request->getGet('filter') ?? 'all';
        $search = $this->request->getGet('search');

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);
        }

        try {
            $db = \Config\Database::connect();
            $builder = $db->table('ci_reminders')
                ->where('user_id', (int)$user_id);

            $today = date('Y-m-d');

            if ($filter === 'today') {
                $builder->where('reminder_date', $today);
            } elseif ($filter === 'upcoming') {
                $builder->where('reminder_date >=', $today)
                        ->where('is_done', 0);
            } elseif ($filter === 'completed') {
                $builder->where('is_done', 1);
            } elseif ($filter === 'active') {
                $builder->where('is_done', 0);
            }

            if (!empty($search)) {
                $builder->like('title', $search);
            }

            // Order by is_done ASC, reminder_date ASC, reminder_time ASC, created_at DESC
            $builder->orderBy('is_done', 'ASC');
            $builder->orderBy('reminder_date', 'ASC');
            $builder->orderBy('reminder_time', 'ASC');
            $builder->orderBy('created_at', 'DESC');

            $reminders = $builder->get()->getResultArray();

            // Calculate statistics
            $totalCount = $db->table('ci_reminders')->where('user_id', (int)$user_id)->countAllResults();
            $completedCount = $db->table('ci_reminders')->where(['user_id' => (int)$user_id, 'is_done' => 1])->countAllResults();
            $todayCount = $db->table('ci_reminders')->where(['user_id' => (int)$user_id, 'reminder_date' => $today, 'is_done' => 0])->countAllResults();
            $upcomingCount = $db->table('ci_reminders')->where('user_id', (int)$user_id)->where('reminder_date >', $today)->where('is_done', 0)->countAllResults();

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
     * Add a new reminder
     * Post parameters:
     * - user_id (required)
     * - title (required)
     * - reminder_date (required, YYYY-MM-DD)
     * - reminder_time (optional, HH:MM / HH:MM:SS)
     */
    public function add_reminder()
    {
        $this->initDatabase();

        try {
            $user_id = $this->request->getPost('user_id');
            $title = trim((string)$this->request->getPost('title'));
            $reminder_date = $this->request->getPost('reminder_date');
            $reminder_time = $this->request->getPost('reminder_time');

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
                'is_done'       => 0,
                'is_notified'   => 0,
                'created_at'    => date('Y-m-d H:i:s')
            ];

            $db->table('ci_reminders')->insert($insertData);
            $reminder_id = $db->insertID();

            return $this->respond([
                'status' => true,
                'message' => 'Reminder berhasil disimpan.',
                'reminder_id' => $reminder_id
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

            if (!$reminder_id || !$user_id || empty($title) || empty($reminder_date)) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Reminder ID, User ID, Nama Reminder, dan Tanggal wajib diisi.'
                ], 400);
            }

            $db = \Config\Database::connect();
            $existing = $db->table('ci_reminders')
                ->where('reminder_id', $reminder_id)
                ->where('user_id', $user_id)
                ->get()->getRowArray();

            if (!$existing) {
                return $this->respond(['status' => false, 'message' => 'Reminder tidak ditemukan.'], 404);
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

            if (!$reminder_id || !$user_id) {
                return $this->respond(['status' => false, 'message' => 'Reminder ID and User ID are required.'], 400);
            }

            $db = \Config\Database::connect();
            $existing = $db->table('ci_reminders')
                ->where('reminder_id', $reminder_id)
                ->where('user_id', $user_id)
                ->get()->getRowArray();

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

            if (!$reminder_id || !$user_id) {
                return $this->respond(['status' => false, 'message' => 'Reminder ID and User ID are required.'], 400);
            }

            $db = \Config\Database::connect();
            $existing = $db->table('ci_reminders')
                ->where('reminder_id', $reminder_id)
                ->where('user_id', $user_id)
                ->get()->getRowArray();

            if (!$existing) {
                return $this->respond(['status' => false, 'message' => 'Reminder tidak ditemukan.'], 404);
            }

            $db->table('ci_reminders')->where('reminder_id', $reminder_id)->delete();

            return $this->respond(['status' => true, 'message' => 'Reminder berhasil dihapus.'], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Check and process due reminders to send FCM push notifications
     * Can be invoked via HTTP Cron or CLI command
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
     * Internal processor for due reminders
     */
    public function processDueRemindersInternal()
    {
        $this->initDatabase();

        try {
            $db = \Config\Database::connect();
            $today = date('Y-m-d');
            $nowTime = date('H:i:s');

            // Find due reminders that are not done and not notified yet
            $sql = "SELECT r.*, u.first_name, u.last_name
                    FROM ci_reminders r
                    JOIN ci_erp_users u ON r.user_id = u.user_id
                    WHERE r.is_done = 0
                    AND r.is_notified = 0
                    AND (
                        r.reminder_date < ?
                        OR (r.reminder_date = ? AND (r.reminder_time IS NULL OR r.reminder_time <= ?))
                    )";

            $dueReminders = $db->query($sql, [$today, $today, $nowTime])->getResultArray();

            $sentCount = 0;
            foreach ($dueReminders as $reminder) {
                $user_id = $reminder['user_id'];
                $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $user_id)->get()->getResultArray();

                if (!empty($tokens)) {
                    $fcmTokens = array_column($tokens, 'fcm_token');
                    $timeStr = !empty($reminder['reminder_time']) ? ' (' . substr($reminder['reminder_time'], 0, 5) . ')' : '';
                    $title = "⏰ Pengingat: " . $reminder['title'];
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
                'message' => "Processed " . count($dueReminders) . " due reminders, sent notifications to $sentCount users.",
                'total_due' => count($dueReminders),
                'notifications_sent' => $sentCount
            ];

        } catch (\Exception $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }
}
