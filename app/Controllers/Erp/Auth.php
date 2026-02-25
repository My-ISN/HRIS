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

use CodeIgniter\I18n\Time;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services; // <-- Tambahkan ini

use App\Models\UsersModel;
use App\Models\UserLoginModel;
use App\Models\SystemModel;
use App\Models\MembershipModel;
use App\Models\EmailtemplatesModel;
use App\Models\CompanymembershipModel;
use App\Models\EstimatesModel;

class Auth extends BaseController
{

	protected $request;

	public function login()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();

		$UsersModel = new UsersModel();
		$EstimatesModel = new EstimatesModel();
		$UserLoginModel = new UserLoginModel();
		$MembershipModel = new MembershipModel();
		$CompanymembershipModel = new CompanymembershipModel();

		if ($this->request->getMethod() === 'post') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'iusername' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Login.xin_employee_error_username')
					]
				],
				'password' => [
					'rules'  => 'required|min_length[6]',
					'errors' => [
						'required' => lang('Main.xin_employee_error_password'),
						'min_length' => lang('Login.xin_min_error_password')
					]
				]
			];

			if (!$this->validate($rules)) {
				$ruleErrors = [
					"iusername" => $validation->getError('iusername'),
					"password" => $validation->getError('password'),
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$username = $this->request->getPost('iusername', FILTER_SANITIZE_STRING);
				$password = $this->request->getPost('password', FILTER_SANITIZE_STRING);

				$data = array(
					'username' => $username,
					'password' => $password
				);
				$throttler = \Config\Services::throttler();
				$is_allow = $throttler->check('auth', 5, MINUTE);
				$iuser = $UsersModel->where('username', $username)->where('is_active', 1)->first();
				if ($is_allow) {
					if ($iuser) {
						if (password_verify($password, $iuser['password'])) {
							// check company membership plan expiry date
							$user_info = $UsersModel->where('user_id', $iuser['user_id'])->first();


							$now = Time::now('Asia/Jakarta');
							$startMonth = $now->format('Y-m-01');  // Tanggal 1 bulan ini
							$endMonth = $now->format('Y-m-t');     // Tanggal terakhir bulan ini

							$id = $iuser['user_id'];

							// Cek apakah user sudah login di bulan ini
							$existingLoginThisMonth = $UserLoginModel
								->where('user_id', $id)
								->where('login_date >=', $startMonth)
								->where('login_date <=', $endMonth)
								->first();

							if (!$existingLoginThisMonth) {
								// User ini login pertama kali di bulan ini, update ranking
								$this->updateMonthlyActivityRanking();
							}


							// if ($user_info['user_type'] === 'staff') {
							// 	$today = new \DateTime();
							// 	$threeDaysAgo = (clone $today)->modify('-2 days');

							// 	$worklogs = $EstimatesModel
							// 		->where('client_id', $iuser['user_id'])
							// 		->where('estimate_date >=', $threeDaysAgo->format('Y-m-d'))
							// 		->where('estimate_date <=', $today->format('Y-m-d'))
							// 		->findAll();

							// 	if (count($worklogs) < 1) {
							// 		$Return['error'] = 'Anda tidak dapat login karena tidak mengumpulkan worklog selama 3 hari terakhir.';
							// 		$Return['csrf_hash'] = csrf_hash();
							// 		return $this->response->setJSON($Return);
							// 	}
							// }

							$session_data = array(
								'sup_user_id' => $iuser['user_id'],
								'sup_username' => $iuser['username'],
								'sup_email' => $iuser['email'],
							);
							// Add user data in session
							$session->set('sup_username', $session_data);
							$session->set('sup_user_id', $session_data);
							$Return['result'] = lang('Login.xin_success_logged_in');

							// get user session record
							$ipaddress = $request->getIPAddress();
							$last_data = array(
								'last_login_date' => date('d-m-Y H:i:s'),
								'last_login_ip' => $ipaddress,
								'is_logged_in' => '1'
							);

							$UsersModel->update($id, $last_data);

							// Track daily login
							$today = date('Y-m-d');
							$existingLogin = $UserLoginModel
								->where('user_id', $id)
								->where('login_date', $today)
								->first();

							if (!$existingLogin) {
								$UserLoginModel->insert([
									'user_id' => $id,
									'login_date' => $today
								]);
							}

							$Return['csrf_hash'] = csrf_hash();
							$this->output($Return);
						} else {
							$Return['error'] = lang('Login.xin_error_invalid_credentials');
							/*Return*/
							$Return['csrf_hash'] = csrf_hash();
							$this->output($Return);
						}
					} else {
						$Return['error'] = lang('Login.xin_error_invalid_credentials');
						/*Return*/
						$Return['csrf_hash'] = csrf_hash();
						$this->output($Return);
					}
				} else {
					$session->setFlashdata('err_not_logged_in', lang('Login.xin_error_max_attempts'));
					$Return['error'] = lang('Login.xin_error_max_attempts');
					/*Return*/
					$Return['csrf_hash'] = csrf_hash();
					$this->output($Return);
				}
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// unlock user.	

	// public function demoRanking()
	// {
	// 	$this->updateMonthlyActivityRanking(); // Panggil fungsi ranking-nya
	// 	return "Ranking updated. Cek hasilnya di halaman user sekarang ya 🔥";
	// }


	private function updateMonthlyActivityRanking()
	{
		$UserLoginModel = new UserLoginModel();
		$UsersModel = new UsersModel();

		// Ambil tanggal bulan lalu
		$startDate = date('Y-m-01', strtotime('first day of last month'));
		$endDate   = date('Y-m-t', strtotime('last day of last month'));

		// Ambil user dan jumlah hari login bulan lalu
		$results = $UserLoginModel->select('user_id, COUNT(DISTINCT login_date) AS login_days')
			->where('login_date >=', $startDate)
			->where('login_date <=', $endDate)
			->groupBy('user_id')
			->orderBy('login_days', 'DESC')
			->orderBy('user_id', 'ASC') // buat stabil urutan kalau login_days sama
			->findAll();

		// Reset semua user ke rank 5 dulu (bintang paling rendah)
		$UsersModel->set('activity_ranking', 5)->update();

		$currentRank = 1;
		$lastLoginDays = null;
		$rankCounter = 0;

		foreach ($results as $row) {
			$userId = $row['user_id'];
			$loginDays = (int)$row['login_days'];

			// Kalau login_days beda dari sebelumnya, naikkan rank
			if ($loginDays !== $lastLoginDays) {
				$rankCounter++;
				$currentRank = $rankCounter;
				$lastLoginDays = $loginDays;
			}

			// Maksimal rank adalah 5
			$finalRank = ($currentRank > 4) ? 5 : $currentRank;

			$UsersModel->update($userId, ['activity_ranking' => $finalRank]);

			// log_message('info', "User ID: $userId | Login Days: $loginDays | Rank: $finalRank");
		}
	}

	public function forgot_password()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$session->remove('sup_username');
		$data['title'] = lang('xin_lock_user');
		$Return['result'] = 'Locked User.';
		return view('erp/auth/forgot_password', $data);
	}
	// verified_password
	public function verified_password()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$EmailtemplatesModel = new EmailtemplatesModel();
		$email = udecode($_GET['v']);
		$data['title'] = lang('Verified');

		$check_user = $UsersModel->where('email', $email)->countAllResults();
		if ($check_user > 0) {
			$iuser = $UsersModel->where('email', $email, 'is_active', 1)->first();
			$username = $iuser['username'];
			$options = array('cost' => 12);
			$password = 'Hu2k4JHik42ol4hH32';
			$password_hash = password_hash($password, PASSWORD_BCRYPT, $options);

			$xin_system = $SystemModel->where('setting_id', 1)->first();
			$data = [
				'password' => $password_hash,
			];
			$UsersModel->update($iuser['user_id'], $data);
			// Send mail start
			$template = $EmailtemplatesModel->where('template_id', 2)->first();
			$subject = $template['subject'];
			$body = html_entity_decode($template['message']);
			$body = str_replace(array("{site_name}", "{password}", "{username}"), array($xin_system['company_name'], $password, $username), $body);
			timehrm_mail_data($xin_system['email'], $xin_system['company_name'], $email, $subject, $body);
			// Send mail end
		}


		return view('erp/auth/verified_password', $data);
	}

	//forgot password
	public function check_password()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_user_id');
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$EmailtemplatesModel = new EmailtemplatesModel();

		if ($this->request->getPost('add_type') === 'forgot_password') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'email' => [
					'rules'  => 'required|valid_email',
					'errors' => [
						'required' => lang('Main.xin_employee_error_email'),
						'valid_email' => lang('Main.xin_employee_error_invalid_email')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"email" => $validation->getError('email'),
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$email = $this->request->getPost('email', FILTER_SANITIZE_STRING);
				$check_user = $UsersModel->where('email', $email, 'is_active', 1)->countAllResults();
				if ($check_user > 0) {
					$Return['result'] = lang('Main.xin_error_msg__available');
					$iuser = $UsersModel->where('email', $email, 'is_active', 1)->first();
					$username = $iuser['username'];
					$password = $iuser['password'];

					$xin_system = $SystemModel->where('setting_id', 1)->first();
					$template = $EmailtemplatesModel->where('template_id', 1)->first();

					$subject = $template['subject'];
					$body = html_entity_decode($template['message']);
					$body = str_replace(array("{site_name}", "{site_url}", "{user_id}"), array($xin_system['company_name'], site_url(), uencode($email)), $body);
					timehrm_mail_data($xin_system['email'], $xin_system['company_name'], $email, $subject, $body);
					$this->output($Return);
					exit;
				} else {
					$Return['error'] = lang('Main.xin_error_msg_not');
					$this->output($Return);
					exit;
				}
				/*$username = $iuser['username'];
				$user_info = $UsersModel->where('username', $username)->where('is_active',1)->first();
				$data = array(
					'username' => $username,
					'password' => $password
				);*/
				//$Return['error'] = lang('Main.xin_error_msg');

			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	//unlock user.
	public function unlock()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_user_id');
		$UsersModel = new UsersModel();

		if ($this->request->getPost('type') === 'unlock_user') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'password' => [
					'rules'  => 'required|min_length[6]',
					'errors' => [
						'required' => lang('Main.xin_employee_error_password'),
						'min_length' => lang('Login.xin_min_error_password')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"password" => $validation->getError('password'),
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$throttler = \Config\Services::throttler();
				$is_allow = $throttler->check('auth', 5, MINUTE);
				$iuser = $UsersModel->where('user_id', $usession['sup_user_id'], 'is_active', 1)->first();
				$password = $this->request->getPost('password', FILTER_SANITIZE_STRING);
				$username = $iuser['username'];
				$user_info = $UsersModel->where('username', $username)->where('is_active', 1)->first();
				$data = array(
					'username' => $username,
					'password' => $password
				);
				if ($is_allow) {
					if (password_verify($password, $user_info['password'])) {
						$session_data = array(
							'sup_user_id' => $user_info['user_id'],
							'sup_username' => $iuser['username'],
							'sup_email' => $user_info['email'],
						);
						// Add user data in session
						$session->set('sup_username', $session_data);
						$session->set('sup_user_id', $session_data);
						$Return['result'] = lang('Login.xin_success_logged_in');

						// get user session record
						$ipaddress = $request->getIPAddress();
						$last_data = array(
							'last_login_date' => date('d-m-Y H:i:s'),
							'last_login_ip' => $ipaddress,
							'is_logged_in' => '1'
						);

						$id = $user_info['user_id']; // user id
						// update last login record
						$UsersModel->update($id, $last_data);
						$Return['csrf_hash'] = csrf_hash();
						//$this->session->set_flashdata('expire_official_document', 'expire_official_document');
						$this->output($Return);
					} else {
						$Return['error'] = lang('Login.xin_error_invalid_credentials');
						/*Return*/
						$Return['csrf_hash'] = csrf_hash();
						$this->output($Return);
					}
				} else {
					$session->setFlashdata('xin_error_max_attempts', lang('Login.xin_error_max_attempts'));
					$Return['error'] = lang('Login.xin_error_max_attempts');
					/*Return*/
					$Return['csrf_hash'] = csrf_hash();
					$this->output($Return);
				}
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	public function register()
	{
		$session    = Services::session();
		$validation = Services::validation();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();

		// Tetapkan company_id dan company_name secara langsung
		$company_id   = 2;
		$company_name = 'Default Company 2';

		if ($this->request->getMethod() === 'post') {

			$rules = [
				'first_name'     => 'required',
				'last_name'      => 'required',
				'username'       => 'required|min_length[4]|is_unique[ci_erp_users.username]',
				'password'       => 'required|min_length[6]',
				'contact_number' => 'required',
				'gender'         => 'required',
				'file'           => 'ext_in[file,png,jpg,jpeg]|max_size[file,2048]'
			];
			$errorMessages = [
				'first_name' => ['required' => 'First Name wajib diisi.'],
				'last_name'  => ['required' => 'Last Name wajib diisi.'],
				'username'   => [
					'required'   => 'Username wajib diisi.',
					'min_length' => 'Username minimal 6 karakter.',
					'is_unique'  => 'Username sudah terdaftar.'
				],
				'password'   => [
					'required'   => 'Password wajib diisi.',
					'min_length' => 'Password minimal 6 karakter.'
				],
				'contact_number' => ['required' => 'Nomor Telepon wajib diisi.'],
				'gender'         => ['required' => 'Gender wajib dipilih.'],
				'file'           => [
					'ext_in'   => 'File harus berekstensi png, jpg, atau jpeg.',
					'max_size' => 'Ukuran file maksimal 2MB.'
				]
			];
			$validation->setRules($rules, $errorMessages);

			if (!$this->validate($rules)) {
				return view('erp/auth/erp_register_page1', ['validation' => $this->validator]);
			}

			// Gunakan folder "public/uploads/clients/" agar dapat diakses melalui URL
			$file = $this->request->getFile('file');
			$profile_photo = '';
			if ($file && $file->isValid() && !$file->hasMoved()) {
				$newName    = $file->getRandomName();
				$uploadPath = FCPATH . 'uploads/clients/'; // FCPATH mengacu ke folder public
				$thumbPath  = $uploadPath . 'thumb/';

				if (!is_dir($uploadPath)) {
					mkdir($uploadPath, 0755, true);
				}
				if (!is_dir($thumbPath)) {
					mkdir($thumbPath, 0755, true);
				}

				$file->move($uploadPath, $newName);
				$profile_photo = $newName;

				$image = Services::image();
				$image->withFile($uploadPath . $newName)
					->fit(100, 100, 'center')
					->save($thumbPath . $newName);
			} else {
				// Jika tidak ada file diupload, gunakan default profile picture dari Imgflip
				$profile_photo = "uploads/clients/default/default_formal.png";
			}

			// Ambil input dan sanitasi
			$first_name = strtoupper($this->request->getPost('first_name', FILTER_SANITIZE_STRING));
			$last_name  = strtoupper($this->request->getPost('last_name', FILTER_SANITIZE_STRING));
			$username       = $this->request->getPost('username', FILTER_SANITIZE_STRING);
			$password       = $this->request->getPost('password', FILTER_SANITIZE_STRING);
			$contact_number = $this->request->getPost('contact_number', FILTER_SANITIZE_STRING);
			$gender         = $this->request->getPost('gender', FILTER_SANITIZE_STRING);

			$password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

			// Email dikosongkan
			$email = '';

			$role_id = $SystemModel->first()['default_user_role'] ?? 0;

			$dataInsert = [
				'first_name'      => $first_name,
				'last_name'       => $last_name,
				'email'           => $email,
				'user_type'       => 'customer',
				'username'        => $username,
				'password'        => $password_hash,
				'contact_number'  => $contact_number,
				'gender'          => $gender,
				'profile_photo'   => $profile_photo,
				'company_id'      => $company_id,
				'company_name'    => $company_name,
				'country'         => 0,
				'user_role_id'    => $role_id,
				'address_1'       => '',
				'address_2'       => '',
				'city'            => '',
				'state'           => '',
				'zipcode'         => '',
				'trading_name'    => '',
				'registration_no' => '',
				'government_tax'  => '',
				'company_type_id' => 0,
				'last_login_date' => '0',
				'last_logout_date' => '0',
				'last_login_ip'   => '0',
				'is_logged_in'    => '0',
				'is_active'       => 1,
				'created_at'      => date('Y-m-d H:i:s')
			];

			$UsersModel->insert($dataInsert);
			$session->setFlashdata('success_msg', 'Registrasi berhasil, silakan login.');
			return redirect()->to(site_url('erp/login'));
		} else {
			return view('erp/auth/erp_register_page1');
		}
	}
}
