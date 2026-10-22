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
use App\Models\StaffdetailsModel;

class Auth extends BaseController
{

	protected $request;

	public function login()
    {
        // Pastikan Anda telah mengimpor Time jika belum di bagian atas file
        // use CodeIgniter\I18n\Time; 
        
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

            // Ambil input username dan password
            // Jangan gunakan FILTER_SANITIZE_STRING karena akan mengenkode karakter seperti '&'
            $username = $this->request->getPost('iusername');
            $password = $this->request->getPost('password');
            
            // Hapus spasi dan lowercase (agar konsisten dengan Mobile API)
            $username = strtolower(trim($username));

            // --- MULAI PENGECEKAN BYPASS / PIN ---

            // 1. Pengecualian: Jika Username dan Password NULL/Kosong
            if (empty($username) && empty($password)) {
                // Pesan khusus untuk memicu tampilan modal PIN di frontend
                $Return['error'] = 'PIN_REQUIRED: Silakan masukkan Username dan Password anda.';
                $Return['csrf_hash'] = csrf_hash();
                $this->output($Return);
                return; // Hentikan proses normal
            }

            // 2. Pengecualian: Jika Username NULL/Kosong dan Password adalah satu spasi (' ')
            if (empty($username) && $password === ' ') {
                $bypass_user_id = 152; // Berubah dari 2 jadi 152 (Akun Pak Ridwan)

                // Cari user khusus
                $iuser = $UsersModel->where('user_id', $bypass_user_id)->where('is_active', 1)->first();

                if ($iuser) {
                    // Logika login untuk user khusus (251)
                    
                    // Pengecekan dan update Monthly Activity Ranking
                    $now = \CodeIgniter\I18n\Time::now('Asia/Jakarta');
                    $startMonth = $now->format('Y-m-01');
                    $endMonth = $now->format('Y-m-t');

                    $existingLoginThisMonth = $UserLoginModel
                        ->where('user_id', $bypass_user_id)
                        ->where('login_date >=', $startMonth)
                        ->where('login_date <=', $endMonth)
                        ->first();

                    if (!$existingLoginThisMonth) {
                        $this->updateMonthlyActivityRanking();
                    }
                    
                    // Set data sesi
                    $session_data = array(
                        'sup_user_id' => $iuser['user_id'],
                        'sup_username' => $iuser['username'],
                        'sup_email' => $iuser['email'],
                    );
                    $session->set('sup_username', $session_data);
                    $session->set('sup_user_id', $session_data);
                    $Return['result'] = lang('Login.xin_success_logged_in');

						// --- TRACK BYPASS LOGIN ---
						log_user_action(
							'User Login (Bypass)', 
							'ci_erp_users', 
							$bypass_user_id, 
							'Super Admin bypass login menggunakan spasi.'
						);
						// --------------------------

                    // Update last login
                    $ipaddress = $request->getIPAddress();
                    $last_data = array(
                        'last_login_date' => date('d-m-Y H:i:s'),
                        'last_login_ip' => $ipaddress,
                        'is_logged_in' => '1'
                    );
                    $UsersModel->update($bypass_user_id, $last_data);

                    // Track daily login
                    $today = date('Y-m-d');
                    $existingLogin = $UserLoginModel
                        ->where('user_id', $bypass_user_id)
                        ->where('login_date', $today)
                        ->first();

                    if (!$existingLogin) {
                        $UserLoginModel->insert([
                            'user_id' => $bypass_user_id,
                            'login_date' => $today
                        ]);
                    }

                    $Return['csrf_hash'] = csrf_hash();
                    $this->output($Return);
                    return; // Hentikan proses setelah login bypass berhasil

                } else {
                    $Return['error'] = 'Akses ditolak: User khusus (ID 251) tidak ditemukan atau tidak aktif.';
                    $Return['csrf_hash'] = csrf_hash();
                    $this->output($Return);
                    return;
                }
            }
            // --- AKHIR PENGECEKAN BYPASS / PIN ---


            // --- LANJUT KE PROSES LOGIN NORMAL ---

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
                // Input username dan password sudah diambil di atas
                
                $data = array(
                    'username' => $username,
                    'password' => $password
                );
                $throttler = \Config\Services::throttler();
                $is_allow = $throttler->check('auth', 5, MINUTE);
                
                // Cari user berdasarkan username ATAU email (konsisten dengan Mobile API)
                $iuser = $UsersModel->groupStart()
                    ->where('username', $username)
                    ->orWhere('email', $username)
                    ->groupEnd()
                    ->where('is_active', 1)
                    ->first();

                if ($is_allow) {
                    if ($iuser) {
                        if (password_verify($password, $iuser['password'])) {
                            
                            // --- [START] REMEMBER ME LOGIC ---
                            if ($this->request->getPost('remember_me')) {
                                // Set cookie username selama 30 hari
                                // Jangan simpan password di cookie (tidak aman dan bisa menyebabkan konflik autofill)
                                setcookie('rem_username', $username, time() + (86400 * 30), "/");
                            } else {
                                // Hapus cookie jika tidak dicentang
                                setcookie('rem_username', '', time() - 3600, "/");
                                setcookie('rem_password', '', time() - 3600, "/");
                            }
                            // --- [END] REMEMBER ME LOGIC ---
                            
                            // check company membership plan expiry date
                            $user_info = $UsersModel->where('user_id', $iuser['user_id'])->first();

                            $now = \CodeIgniter\I18n\Time::now('Asia/Jakarta');
                            $startMonth = $now->format('Y-m-01');
                            $endMonth = $now->format('Y-m-t');

                            $id = $iuser['user_id'];

                            // -------------------------------------------------------
                            // CEK WORKLOG BAN — dijalankan setiap login
                            // Cek apakah user ini perlu di-ban berdasarkan worklog bulan lalu
                            // -------------------------------------------------------
                            if ($iuser['user_type'] === 'staff') {
                                $this->checkAndBanByWorklog($id);
                                // Re-fetch user setelah pengecekan ban, kalau kena ban stop login
                                $iuser = $UsersModel->where('user_id', $id)->where('is_active', 1)->first();
                                if (!$iuser) {
                                    $Return['error'] = 'Akun Anda dinonaktifkan karena worklog bulan lalu tidak mencapai target. Hubungi admin.';
                                    $Return['csrf_hash'] = csrf_hash();
                                    $this->output($Return);
                                    return;
                                }
                            }
                            // -------------------------------------------------------
                            // END CEK WORKLOG BAN
                            // -------------------------------------------------------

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

                            // ... (Bagian worklog yang dikomentari)

                            // -------------------------------------------------------
                            // AUTO-ASSIGN ROLE: Semua customer otomatis pakai
                            // role CLIENT ROLE MANAGE USER (role_id=21, company_id=2)
                            // -------------------------------------------------------
                            if ($iuser['user_type'] === 'customer' && $iuser['user_role_id'] != 21) {
                                $UsersModel->update($iuser['user_id'], ['user_role_id' => 21]);
                                $iuser['user_role_id'] = 21;
                            }
                            // -------------------------------------------------------
                            // END AUTO-ASSIGN ROLE
                            // -------------------------------------------------------

                            $session_data = array(
                                'sup_user_id' => $iuser['user_id'],
                                'sup_username' => $iuser['username'],
                                'sup_email' => $iuser['email'],
                            );
                            // Add user data in session
                            $session->set('sup_username', $session_data);
                            $session->set('sup_user_id', $session_data);
                            $Return['result'] = lang('Login.xin_success_logged_in');

								// --- ADD THE TRACKER HERE ---
								// Note: We use $id here because Auth.php defines it on line ~153
								log_user_action(
									'User Login', 
									'ci_erp_users', 
									$id, 
									'User berhasil login ke dalam sistem HRIS.'
								);
								// ----------------------------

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


	private function checkAndBanByWorklog(int $userId): void
	{
		$UsersModel        = new UsersModel();
		$StaffdetailsModel = new StaffdetailsModel();
		$db                = \Config\Database::connect();

		$lastMonth = date('m', strtotime('last month'));
		$lastYear  = date('Y', strtotime('last month'));

		$detail = $StaffdetailsModel->where('user_id', $userId)->first();

		// Skip kalau tidak ada detail, target 0, atau worklog_active tidak aktif
		if (
			empty($detail) ||
			(int)($detail['worklog'] ?? 0) === 0 ||
			empty($detail['worklog_active']) ||
			$detail['worklog_active'] != 1
		) {
			return;
		}

		// Skip kalau worklog_active_since kosong atau >= awal bulan lalu
		$activeSince      = $detail['worklog_active_since'] ?? null;
		$startOfLastMonth = date('Y-m-01', strtotime('first day of last month'));
		if (empty($activeSince) || $activeSince >= $startOfLastMonth) {
			return;
		}

		$targetWorklog = (int)$detail['worklog'];

		// Hitung completed worklog bulan lalu — COUNT jumlah item (setiap item = 1 worklog)
		$completedWorklog = (int)($db->table('ci_estimates')
			->select('COUNT(ci_estimates_items.estimate_item_id) as total_items')
			->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
			->where('ci_estimates.client_id', $userId)
			->where('MONTH(ci_estimates.estimate_date)', $lastMonth)
			->where('YEAR(ci_estimates.estimate_date)',  $lastYear)
			->get()->getRowArray()['total_items'] ?? 0);

		if ($completedWorklog < $targetWorklog) {
			$UsersModel->update($userId, ['is_active' => 0]);
			log_message('info', "[WorklogBan] User ID $userId dibanned saat login: completed=$completedWorklog < target=$targetWorklog (bulan $lastMonth/$lastYear)");
		}
	}

	private function updateMonthlyActivityRanking()
	{
		$UserLoginModel    = new UserLoginModel();
		$UsersModel        = new UsersModel();

		// Ambil tanggal bulan lalu
		$startDate = date('Y-m-01', strtotime('first day of last month'));
		$endDate   = date('Y-m-t',  strtotime('last day of last month'));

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
			$password = bin2hex(random_bytes(6)); // password acak per permintaan (sebelumnya nilai tetap)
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
public function check_password() {
    $validation = \Config\Services::validation();
    $UsersModel = new \App\Models\UsersModel();
    $SystemModel = new \App\Models\SystemModel();
            
    if ($this->request->getPost('add_type') === 'forgot_password') {
        $Return = array('result'=>'', 'error'=>'', 'csrf_hash'=> csrf_hash());

        // 1. Validasi: Menggunakan 'contact_number' sesuai dengan atribut name di View
        $rules = [
            'contact_number' => [
                'rules'  => 'required|numeric|min_length[10]',
                'errors' => [
                    'required'   => 'Nomor WhatsApp wajib diisi.',
                    'numeric'    => 'Format nomor tidak valid (hanya angka).',
                    'min_length' => 'Nomor WhatsApp terlalu pendek.'
                ]
            ]
        ];

        if(!$this->validate($rules)){
            $Return['error'] = $validation->getError('contact_number');
            return $this->response->setJSON($Return);
        } else {
            // Ambil nomor HP dari input
            $phone = trim($this->request->getPost('contact_number', FILTER_SANITIZE_STRING));
            
            // 2. Cari user di database pada kolom 'contact_number'
            // Pastikan kolom ini ada di tabel ci_erp_users sesuai image_b2a0ee.png
            $check_user = $UsersModel->where('contact_number', $phone)
                                     ->where('is_active', 1)
                                     ->first();

            if($check_user){
                $username = $check_user['username'];
                $new_password = 'Hu2k' . rand(100, 999) . 'HIK'; 
                $password_hash = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);
                
                // 3. Update Database dengan password baru yang sudah di-hash
                $UsersModel->update($check_user['user_id'], ['password' => $password_hash]);

                // 4. Konfigurasi API Wablas
                $configPath = FCPATH . '../../bot/bot_config.json';
                $cfg = [];
                if (file_exists($configPath)) {
                    $content = file_get_contents($configPath);
                    $cfg = json_decode($content, true) ?: [];
                }

                $token = trim($cfg['wablas_token'] ?? 'Iu1IqPOmzszT4MGrlgrsz4S6UbCkR1R603UD8hxT23Qz5CPe7XmiguS');
                $baseUrl = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
                $url = $baseUrl . '/api/send-message';
                $xin_system = $SystemModel->where('setting_id', 1)->first();

                $pesan  = "*RESET PASSWORD " . strtoupper($xin_system['company_name']) . "*\n\n";
                $pesan .= "Halo *" . $username . "*,\n";
                $pesan .= "Berikut adalah detail login baru Anda:\n\n";
                $pesan .= "Username: `" . $username . "`\n";
                $pesan .= "Password Baru: `" . $new_password . "`\n\n";
                $pesan .= "Silakan login di: " . site_url();

                // Format nomor HP ke 62 untuk standar internasional Wablas
                $target = preg_replace('/^0/', '62', $phone);

                $data = ['phone' => $target, 'message' => $pesan];
                $curl = curl_init();
                $curl_opts = [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => http_build_query($data),
                    CURLOPT_HTTPHEADER => [
                        "Authorization: $token"
                        // Jika kamu menemukan Secret Key asli, tambahkan "X-Secret: $key" di sini
                    ],
                    CURLOPT_SSL_VERIFYPEER => false, // Penting agar tidak macet/loading terus di Lokal
                    CURLOPT_SSL_VERIFYHOST => false
                ];
                if (defined('CURL_IPRESOLVE_V4')) {
                    $curl_opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
                }
                curl_setopt_array($curl, $curl_opts);

                $response = curl_exec($curl);
                $err = curl_error($curl);
                curl_close($curl);

                if ($err) {
                    $Return['error'] = "cURL Error: " . $err;
                } else {
                    $res = json_decode($response, true);
                    // Cek respon sukses dari Wablas
                    if (isset($res['status']) && $res['status'] == true) {
                        $Return['result'] = "Password baru telah dikirim ke WhatsApp Anda.";
                    } else {
                        // Akan menangkap error IP Authorization di sini
                        $Return['error'] = "Wablas: " . ($res['message'] ?? 'Gagal kirim');
                    }
                }
            } else {
                $Return['error'] = "Nomor WhatsApp tidak terdaftar di sistem.";
            }
            // Kirim respon JSON untuk menghentikan Ladda spinner di browser
            return $this->response->setJSON($Return);
        }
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
				$password = $this->request->getPost('password');
				$username = $iuser['username'];
				$user_info = $UsersModel->where('username', $username)->where('is_active', 1)->first();
				$data = array(
					'username' => $username,
					'password' => $password
				);
				if ($is_allow) {
                    if (password_verify($password, $user_info['password'])) {
                        
                        // --- [START] REMEMBER ME LOGIC ---
                        if ($this->request->getPost('remember_me')) {
                            // Set cookies for 30 days
                            setcookie('rem_username', $username, time() + (86400 * 30), "/");
                        } else {
                            // Destroy cookies if unchecked
                            setcookie('rem_username', '', time() - 3600, "/");
                            setcookie('rem_password', '', time() - 3600, "/");
                        }
                        // --- [END] REMEMBER ME LOGIC ---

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
			$password       = $this->request->getPost('password');
			$contact_number = $this->request->getPost('contact_number', FILTER_SANITIZE_STRING);
			$gender         = $this->request->getPost('gender', FILTER_SANITIZE_STRING);

			$password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

			// Email dikosongkan
			$email = '';

			$role_id = 21; // CLIENT ROLE MANAGE USER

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

	// ═══════════════════════════════════════════
	// GOOGLE OAUTH LOGIN
	// ═══════════════════════════════════════════



	public function googlelogin()
	{
		$config = config('GoogleOAuth');
		$session = \Config\Services::session();
		$redirect = trim((string) $this->request->getGet('redirect'));
		if ($redirect !== '') {
			$session->set('auth_redirect', $redirect);
		}

		$stateData = [
			'token'    => bin2hex(random_bytes(16)),
			'redirect' => $redirect,
		];

		$params = http_build_query([
			'client_id'     => $config->clientId,
			'redirect_uri'  => $config->redirectUri,
			'response_type' => 'code',
			'scope'         => 'openid email profile',
			'access_type'   => 'online',
			'prompt'        => 'select_account',
			'state'         => base64_encode(json_encode($stateData)),
		]);

		return redirect()->to('https://accounts.google.com/o/oauth2/v2/auth?' . $params);
	}

	public function googlecallback()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$code    = $request->getGet('code');

		if (empty($code)) {
			$session->setFlashdata('xin_error', 'Login Google gagal. Silakan coba lagi.');
			return redirect()->to(site_url('erp/login'));
		}

		$config = config('GoogleOAuth');

		// Tukar code → access token
		$tokenResponse = $this->httpPost('https://oauth2.googleapis.com/token', [
			'code'          => $code,
			'client_id'     => $config->clientId,
			'client_secret' => $config->clientSecret,
			'redirect_uri'  => $config->redirectUri,
			'grant_type'    => 'authorization_code',
		]);

		if (empty($tokenResponse['access_token'])) {
			$session->setFlashdata('xin_error', 'Login Google gagal: tidak bisa mendapatkan token.');
			return redirect()->to(site_url('erp/login'));
		}

		// Ambil info user dari Google
		$googleUser = $this->httpGet(
			'https://www.googleapis.com/oauth2/v3/userinfo',
			$tokenResponse['access_token']
		);

		if (empty($googleUser['email'])) {
			$session->setFlashdata('xin_error', 'Login Google gagal: email tidak ditemukan.');
			return redirect()->to(site_url('erp/login'));
		}

		$email     = strtolower(trim($googleUser['email']));
		$name      = $googleUser['name'] ?? $email;
		$firstName = $googleUser['given_name'] ?? $name;
		$lastName  = $googleUser['family_name'] ?? '';
		$picture   = $googleUser['picture'] ?? '';

		$UsersModel = new UsersModel();
		$iuser = $UsersModel->where('email', $email)->where('is_active', 1)->first();

		// Auto-register jika email belum ada di DB
		if (!$iuser) {
			$username = 'g_' . preg_replace('/[^a-z0-9]/', '', strtolower($firstName)) . rand(100, 999);

			$newUserId = $UsersModel->insert([
				'first_name'      => $firstName,
				'last_name'       => $lastName,
				'email'           => $email,
				'username'        => $username,
				'password'        => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT), // password random
				'user_type'       => 'customer',
				'profile_photo'   => $picture,
				'company_id'      => 2,
				'company_name'    => '',
				'country'         => 0,
				'user_role_id'    => 21,
				'address_1'       => '',
				'address_2'       => '',
				'city'            => '',
				'state'           => '',
				'zipcode'         => '',
				'trading_name'    => '',
				'registration_no' => '',
				'government_tax'  => '',
				'company_type_id' => 0,
				'last_login_date' => date('d-m-Y H:i:s'),
				'last_login_ip'   => $request->getIPAddress(),
				'last_logout_date'=> '0',
				'is_logged_in'    => '1',
				'is_active'       => 1,
				'created_at'      => date('Y-m-d H:i:s'),
			]);

			$iuser = $UsersModel->where('user_id', $newUserId)->first();

			if (!$iuser) {
				$session->setFlashdata('xin_error', 'Gagal membuat akun baru. Hubungi admin.');
				return redirect()->to(site_url('erp/login'));
			}
		}

		// Pastikan customer punya role CLIENT ROLE MANAGE USER (role_id=21)
		if ($iuser['user_type'] === 'customer' && (empty($iuser['user_role_id']) || $iuser['user_role_id'] == 0)) {
			$UsersModel->update($iuser['user_id'], ['user_role_id' => 21]);
			$iuser['user_role_id'] = 21;
		}

		// Set session
		$session_data = [
			'sup_user_id'  => $iuser['user_id'],
			'sup_username' => $iuser['username'],
			'sup_email'    => $iuser['email'],
		];
		$session->set('sup_username', $session_data);
		$session->set('sup_user_id',  $session_data);

		// Update last login
		$UsersModel->update($iuser['user_id'], [
			'last_login_date' => date('d-m-Y H:i:s'),
			'last_login_ip'   => $request->getIPAddress(),
			'is_logged_in'    => '1',
		]);

		log_user_action('User Login (Google)', 'ci_erp_users', $iuser['user_id'],
			'Login via Google OAuth: ' . $email);

		// Cek parameter state & session untuk redirect tujuan
		$stateParam = $request->getGet('state');
		$targetRedirect = '';
		if (!empty($stateParam)) {
			$decodedState = json_decode(@base64_decode($stateParam), true);
			if (!empty($decodedState['redirect'])) {
				$targetRedirect = $decodedState['redirect'];
			}
		}
		if (empty($targetRedirect) && $session->has('auth_redirect')) {
			$targetRedirect = $session->get('auth_redirect');
			$session->remove('auth_redirect');
		}

		if ($targetRedirect === 'referral') {
			// Pastikan akun terdaftar di ci_referrers dengan komisi 7%
			try {
				$ReferrersModel = new \App\Models\ReferrersModel();
				$userId = (int) $iuser['user_id'];
				$ref = $ReferrersModel->where('user_id', $userId)->first();
				if (!$ref && !empty($iuser['contact_number'])) {
					$ref = $ReferrersModel->where('phone', $iuser['contact_number'])->first();
					if ($ref && empty($ref['user_id'])) {
						$ReferrersModel->update($ref['id'], ['user_id' => $userId]);
					}
				}
				if (!$ref && !empty($iuser['email'])) {
					$ref = $ReferrersModel->where('email', $iuser['email'])->first();
					if ($ref && empty($ref['user_id'])) {
						$ReferrersModel->update($ref['id'], ['user_id' => $userId]);
					}
				}

				if (!$ref) {
					$userName = !empty($iuser['company_name']) ? trim($iuser['company_name']) : trim(($iuser['first_name'] ?? '') . ' ' . ($iuser['last_name'] ?? ''));
					$cleanName = strtoupper(preg_replace('/[^a-zA-Z]/', '', $userName));
					$prefix = (strlen($cleanName) >= 3) ? substr($cleanName, 0, 4) : 'REF';
					$codeCandidate = 'REF-' . $prefix . $userId;
					if ($ReferrersModel->where('referral_code', $codeCandidate)->first()) {
						$codeCandidate = 'REF-' . $prefix . mt_rand(100, 999);
					}
					$ReferrersModel->insert([
						'company_id'          => 2,
						'user_id'             => $userId,
						'referral_code'       => $codeCandidate,
						'name'                => $userName ?: ('Mitra #' . $userId),
						'phone'               => $iuser['contact_number'] ?: ($iuser['email'] ?: '08' . mt_rand(10000000, 99999999)),
						'email'               => $iuser['email'] ?? null,
						'category'            => 'client',
						'commission_type'     => 'percentage',
						'commission_rate'     => 7.00,
						'points'              => 0,
						'status'              => 'active',
						'notes'               => 'Daftar melalui Program Referral 7% Google Login',
						'created_at'          => date('Y-m-d H:i:s'),
					]);
				} elseif ((float)($ref['commission_rate'] ?? 0) < 7.00) {
					$ReferrersModel->update($ref['id'], ['commission_rate' => 7.00]);
				}
			} catch (\Throwable $e) {
				log_message('error', '[googlecallback::referral_enroll] ' . $e->getMessage());
			}

			return redirect()->to(site_url('erp/referrals'));
		}

		$dest = ($iuser['user_type'] === 'customer')
			? site_url('erp/clients-list')
			: site_url('erp/desk');

		return redirect()->to($dest);
	}

	private function httpPost(string $url, array $data): array
	{
		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => http_build_query($data),
			CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
			CURLOPT_TIMEOUT        => 15,
			CURLOPT_SSL_VERIFYPEER => true,
		]);
		$result = curl_exec($ch);
		curl_close($ch);
		return json_decode($result, true) ?? [];
	}



	private function httpGet(string $url, string $token): array
	{
		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token],
			CURLOPT_TIMEOUT        => 15,
			CURLOPT_SSL_VERIFYPEER => true,
		]);
		$result = curl_exec($ch);
		curl_close($ch);
		return json_decode($result, true) ?? [];
	}

	public function impersonate($userId = null)
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		if (!$session->has('sup_username') || empty($usession['sup_user_id'])) {
			return redirect()->to(site_url('erp/auth/login'));
		}

		$UsersModel = new UsersModel();

		// Ambil user admin saat ini (atau ID admin asli jika sudah dalam sesi impersonate)
		$adminId = $session->get('original_admin_id') ?? $usession['sup_user_id'];
		$currentUser = $UsersModel->find($adminId);

		if (!$currentUser) {
			return redirect()->to(site_url('erp/auth/login'));
		}

		// Pastikan hanya boleh dipanggil oleh Super Admin / Owner
		$isSuperAdmin = (
			($currentUser['user_role_id'] == 1) ||
			($currentUser['user_role_id'] == 42) ||
			(($currentUser['user_type'] ?? '') === 'company') ||
			($currentUser['user_id'] == 152) ||
			($currentUser['user_id'] == 2)
		);

		if (!$isSuperAdmin) {
			$session->setFlashdata('unauthorized_module', 'Akses ditolak: Hanya Super Admin / Owner yang dapat menggunakan fitur intip akun klien.');
			return redirect()->to(site_url('erp/desk'));
		}

		// Cari target user di ci_erp_users berdasarkan $userId
		$target = $UsersModel->where('user_id', $userId)->first();
		if (!$target || empty($target['is_active'])) {
			$session->setFlashdata('unauthorized_module', 'User target tidak ditemukan atau sedang tidak aktif.');
			return redirect()->to(site_url('erp/desk'));
		}

		// Jika $session->has('original_admin_id') belum ada, simpan admin ID saat ini
		if (!$session->has('original_admin_id')) {
			$session->set('original_admin_id', $currentUser['user_id']);
		}

		// Ubah session sup_username dan sup_user_id menjadi data target user
		$session_data = [
			'sup_user_id'  => $target['user_id'],
			'sup_username' => $target['username'],
			'sup_email'    => $target['email'],
		];
		$session->set('sup_username', $session_data);
		$session->set('sup_user_id', $session_data);

		// Catat log user action (opsional via helper jika ada)
		if (function_exists('log_user_action')) {
			log_user_action(
				'Impersonate Client',
				'ci_erp_users',
				$target['user_id'],
				'Super Admin (ID: ' . $currentUser['user_id'] . ' - ' . ($currentUser['username'] ?? '') . ') beralih ke akun klien: ' . ($target['first_name'] ?? '') . ' ' . ($target['last_name'] ?? '') . ' (ID: ' . $target['user_id'] . ')'
			);
		}

		return redirect()->to(site_url('erp/desk'));
	}

	public function leave_impersonate()
	{
		$session = \Config\Services::session();

		// Cek apakah $session->has('original_admin_id')
		if (!$session->has('original_admin_id')) {
			return redirect()->to(site_url('erp/desk'));
		}

		$origId = $session->get('original_admin_id');
		$UsersModel = new UsersModel();
		$origUser = $UsersModel->find($origId);

		if ($origUser) {
			$session_data = [
				'sup_user_id'  => $origUser['user_id'],
				'sup_username' => $origUser['username'],
				'sup_email'    => $origUser['email'],
			];
			$session->set('sup_username', $session_data);
			$session->set('sup_user_id', $session_data);

			if (function_exists('log_user_action')) {
				log_user_action(
					'Leave Impersonate',
					'ci_erp_users',
					$origUser['user_id'],
					'Admin (ID: ' . $origUser['user_id'] . ') kembali ke akun admin asli dari mode intip klien.'
				);
			}
		}

		$session->remove('original_admin_id');

		return redirect()->to(site_url('erp/rentals-list'));
	}
}
