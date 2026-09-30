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

use App\Models\SystemModel;
use App\Models\TimesheetModel;
use App\Models\UsersModel;

class Login extends BaseController {

	protected $session;
	protected $usersModel;
	protected $timesheetModel;

	public function __construct()
	{
		$this->session = \Config\Services::session();
		$this->usersModel = new UsersModel();
		$this->timesheetModel = new TimesheetModel();
	}

	public function index()
	{		
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();
		if($session->has('sup_username')){ 
			return redirect()->to(site_url('erp/desk?module=dashboard'));
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = $xin_system['application_name'].' | '.lang('Login.xin_login_title');
		return view('erp/auth/erp_login',$data);
	}

	public function processLogin()
	{
		$email = $this->request->getPost('email');
		$password = md5($this->request->getPost('password'));

		$user = $this->usersModel
			->where('email', $email)
			->where('password', $password)
			->first();

		if ($user) {
			// Simpan ke session
			$this->session->set('sup_username', [
				'sup_user_id' => $user['user_id'],
				'sup_user_name' => $user['username']
			]);

			// ==== ⏰ Clock In Otomatis ====
			$today = date('Y-m-d');
			$alreadyClockedIn = $this->timesheetModel
				->where('employee_id', $user['user_id'])
				->where('attendance_date', $today)
				->first();

			// ✅ Cek jika sudah clock-in tapi belum clock-out, kita anggap sesi sebelumnya berakhir karena idle
			if ($alreadyClockedIn && empty($alreadyClockedIn['clock_out'])) {
				$this->timesheetModel->update($alreadyClockedIn['time_attendance_id'], [
					'clock_out'            => date('H:i:s'),
					'clock_out_ip_address' => $this->request->getIPAddress(),
				]);
			}

			if (!$alreadyClockedIn) {
				$this->timesheetModel->insert([
					'company_id'          => $user['company_id'],
					'employee_id'         => $user['user_id'],
					'attendance_date'     => $today,
					'clock_in'            => date('Y-m-d H:i:s'),
					'clock_in_ip_address' => $this->request->getIPAddress(),
					'attendance_status'   => 'Present'
				]);
			}

			// Cek redirect ke referral
			$redirect = $this->request->getPost('redirect') ?: ($this->request->getGet('redirect') ?: ($this->session->get('auth_redirect') ?: ''));
			if ($redirect === 'referral') {
				$this->session->remove('auth_redirect');
				return redirect()->to(site_url('erp/referrals'));
			}

			return redirect()->to(site_url('erp/desk?module=dashboard'));
		} else {
			// Login gagal
			return redirect()->back()->with('error', 'Login gagal. Cek email/password Anda.');
		}
	}
}
