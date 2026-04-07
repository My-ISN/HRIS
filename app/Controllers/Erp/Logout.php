<?php
 /**
 * NOTICE OF LICENSE
 *
 * This source file is subject to the TimeHRM License
 * that is bundled with this package in the file license.txt.
 * It is also available through the world-wide-web at this URL:
 * http://www.timehrm.com/license.txt
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to timehrm.official@gmail.com so we can send you a copy immediately.
 *
 * @author   TimeHRM
 * @author-email  timehrm.official@gmail.com
 * @copyright  Copyright © timehrm.com All Rights Reserved
 */
namespace App\Controllers\Erp;
use App\Controllers\BaseController;
use App\Models\TimesheetModel;
use App\Models\UsersModel;

class Logout extends BaseController
{
	public function index()
	{
		$UsersModel = new UsersModel();
		$TimesheetModel = new TimesheetModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		if ($usession) {
			$user_id = $usession['sup_user_id'];
			$today = date('Y-m-d');

			// Update jam keluar (clock_out) jika belum dicatat
			$attendance = $TimesheetModel
				->where('employee_id', $user_id)
				->where('attendance_date', $today)
				->first();

			if ($attendance && empty($attendance['clock_out'])) {
				$TimesheetModel->update($attendance['time_attendance_id'], [
					'clock_out' => date('H:i:s'),
					'clock_out_ip_address' => $this->request->getIPAddress()
				]);
			}

			// Update users table: is_logged_in dan last_logout_date
			$UsersModel->update($user_id, [
				'is_logged_in' => '0',
				'last_logout_date' => date('Y-m-d H:i:s')
			]);

			// Hapus session
			$session->destroy();
		}

		return redirect()->to(site_url('erp/login'));
	}
} 
?>