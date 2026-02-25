<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\NotificationsModel;
use App\Models\NotificationReadsModel;
use App\Models\UsersModel;

class Notifications extends BaseController
{
	public function fetch_notifications()
	{
		$notifications_model = new NotificationsModel(); // ✅ Notification model
		$UsersModel = new UsersModel();
		$usession = session()->get('sup_username');

		// Get logged-in user info
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$user_info) {
			return $this->response->setJSON([]);
		}

		// ✅ Fetch notifications based on user type
		if ($user_info['user_type'] === 'staff') {
			$notifications = $notifications_model
				->groupStart()
				->where('employee_id', null)
				->orLike('employee_id', $usession['sup_user_id']) // ✅ matches employee_id or is global
				->groupEnd()
				->orderBy('created_at', 'DESC')
				->findAll(5);
		} else {
			$notifications = $notifications_model
				->where('company_id', $usession['sup_user_id'])
				->orderBy('created_at', 'DESC')
				->findAll(5);
		}

		$formatted = [];

		foreach ($notifications as $notification) {
			// ✅ Get creator's name (not the recipient)
			// $employee = $UsersModel->where('user_id', $notification['created_by'])->first();
			$subject = $notification['subject'];

			// ✅ Format priority
			if ($notification['notification_priority'] == 1) {
				$priority = '<span class="text-warning">' . lang('Projects.xin_low') . '</span>';
			} elseif ($notification['notification_priority'] == 2) {
				$priority = '<span class="text-success">' . lang('Main.xin_medium') . '</span>';
			} elseif ($notification['notification_priority'] == 3) {
				$priority = '<span class="text-danger">' . lang('Projects.xin_high') . '</span>';
			} elseif ($notification['notification_priority'] == 4) {
				$priority = '<span class="text-danger">' . lang('Main.xin_critical') . '</span>';
			} else {
				$priority = '-';
			}

			$formatted[] = [
				'subject'     => esc($subject),
				'message'     => esc(strip_tags($notification['description'])),
				'ticketCode'  => esc(strip_tags($notification['notification_code'])),
				'date'        => date('d M', strtotime($notification['created_at'])),
				'priority'    => $priority,
				'viewUrl'     => '#', //site_url('erp/notification-view') . '/' . uencode($notification['notification_id'])
			];
		}

		return $this->response->setJSON($formatted);
	}

	public function mark_notifications_read()
	{
		$NotificationReadsModel = new NotificationReadsModel();
		$NotificationsModel = new NotificationsModel();
		$UsersModel = new UsersModel();

		$usession = session()->get('sup_username');
		$user_id = $usession['sup_user_id'];
		$user_info = $UsersModel->where('user_id', $user_id)->first();

		if (!$user_info) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'User not found']);
		}

		// Ambil notifikasi yang harusnya ditandai terbaca
		$notifQuery = $NotificationsModel
			->select('notification_id')
			->where('company_id', $user_info['company_id']);

		if ($user_info['user_type'] === 'staff') {
			$notifQuery->groupStart()
				->where('employee_id', null)
				->orLike('employee_id', $user_id)
				->groupEnd();
		}

		$notifications = $notifQuery->findAll();

		$now = date('Y-m-d H:i:s');
		foreach ($notifications as $notif) {
			// Cek apakah user udah punya read record
			$exists = $NotificationReadsModel
				->where('notification_id', $notif['notification_id'])
				->where('user_id', $user_id)
				->first();

			if (!$exists) {
				$NotificationReadsModel->insert([
					'notification_id' => $notif['notification_id'],
					'user_id' => $user_id,
					'read_at' => $now
				]);
			}
		}

		return $this->response->setJSON(['status' => 'success']);
	}

	public function total_notification_count()
	{
		$NotificationsModel = new \App\Models\NotificationsModel();
		$UsersModel = new UsersModel();
		$usession = session()->get('sup_username');

		if (!$usession) {
			return $this->response->setBody("0");
		}

		$user_id = $usession['sup_user_id'];
		$user_info = $UsersModel->where('user_id', $user_id)->first();

		if (!$user_info) {
			return $this->response->setBody("0");
		}

		$count = $NotificationsModel
			->where('company_id', $user_info['company_id'])
			->groupStart()
			->where('employee_id', null)
			->orWhere('employee_id', $user_id)
			->groupEnd()
			->countAllResults();

		return $this->response->setBody((string) $count);
	}

	public function count_unread_notifications()
	{
		$user_id = session('sup_username')['sup_user_id'] ?? null;

		log_message('info', 'User ID untuk unread count: ' . $user_id);

		if (!$user_id) {
			return $this->response->setJSON(['count' => 0]);
		}

		$db = \Config\Database::connect();

		// Query yang benar-benar menghitung notifikasi yang belum dibaca
		$sql = "
        SELECT COUNT(*) AS unread_count
        FROM ci_notifications n
        LEFT JOIN ci_notification_reads r 
          ON n.notification_id = r.notification_id AND r.user_id = ?
        WHERE r.notification_id IS NULL
          AND (n.employee_id IS NULL OR n.employee_id = ?)
    ";

		try {
			$query = $db->query($sql, [$user_id, $user_id]);
			$row = $query->getRow();

			return $this->response->setJSON(['count' => (int)$row->unread_count]);
		} catch (\Exception $e) {
			log_message('error', 'Count unread notif error: ' . $e->getMessage());
			return $this->response->setJSON(['count' => 0]);
		}
	}
}
