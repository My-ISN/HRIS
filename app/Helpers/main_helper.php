<?php
//Process String
if (!function_exists('super_user_role_resource')) {

	function super_user_role_resource()
	{

		// get session
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		$UsersModel = new \App\Models\UsersModel();
		$SuperroleModel = new \App\Models\SuperroleModel();

		$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$role_user = $SuperroleModel->where('role_id', $user['user_role_id'])->first();
		if ($role_user == null) {
			return [];
		}
		$role_resources_ids = explode(',', $role_user['role_resources']);
		return $role_resources_ids;
	}
}
if (!function_exists('set_date_format')) {
	//set currency sign
	function set_date_format($date)
	{

		if (empty($date)) {
			return '';
		}

		// Normalisasi sederhana
		$date = trim($date);

		// Jika format mirip tanggal tapi tahunnya 0 atau negatif, anggap tidak valid
		if (preg_match('/^(-?\d{1,4})-\d{2}-\d{2}$/', $date, $m)) {
			$year = (int) $m[1];
			if ($year < 1900) {
				return '';
			}
		}

		// get session
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		$UsersModel = new \App\Models\UsersModel();
		$SystemModel = new \App\Models\SystemModel();

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$com_xin_system = erp_company_settings();
		if ($user_info['user_type'] == 'super_user') {

			$xin_system = $SystemModel->where('setting_id', 1)->first();
			// date format
			if ($xin_system['date_format_xi'] == 'Y-m-d') {
				$d_format = date("Y-m-d", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'Y-d-m') {
				$d_format = date("Y-d-m", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'd-m-Y') {
				$d_format = date("d-m-Y", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'm-d-Y') {
				$d_format = date("m-d-Y", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'Y/m/d') {
				$d_format = date("Y/m/d", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'Y/d/m') {
				$d_format = date("Y/d/m", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'd/m/Y') {
				$d_format = date("d/m/Y", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'm/d/Y') {
				$d_format = date("m/d/Y", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'Y.m.d') {
				$d_format = date("Y.m.d", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'Y.d.m') {
				$d_format = date("Y.d.m", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'd.m.Y') {
				$d_format = date("d.m.Y", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'm.d.Y') {
				$d_format = date("m.d.Y", strtotime($date));
			} else if ($xin_system['date_format_xi'] == 'F j, Y') {
				$d_format = date("F j, Y", strtotime($date));
			} else {
				$d_format = date('Y-m-d');
			}
		} else {
			$xin_system = erp_company_settings();
			if ($com_xin_system['datepicker_locale'] == 'ar-sa') {
				$d_format = $date;
			} else if ($com_xin_system['datepicker_locale'] == 'ar') {
				$d_format = $date;
			} else if ($com_xin_system['datepicker_locale'] == 'fa') {
				$d_format = $date;
			} else if ($com_xin_system['datepicker_locale'] == 'hi') {
				$d_format = $date;
			} else if ($com_xin_system['datepicker_locale'] == 'ne') {
				$d_format = $date;
			} else if ($com_xin_system['datepicker_locale'] == 'ta-in') {
				$d_format = $date;
			} else {
				// date format
				if ($date != '') {
					if ($xin_system['date_format_xi'] == 'Y-m-d') {
						$d_format = date("Y-m-d", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'Y-d-m') {
						$d_format = date("Y-d-m", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'd-m-Y') {
						$d_format = date("d-m-Y", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'm-d-Y') {
						$d_format = date("m-d-Y", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'Y/m/d') {
						$d_format = date("Y/m/d", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'Y/d/m') {
						$d_format = date("Y/d/m", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'd/m/Y') {
						$d_format = date("d/m/Y", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'm/d/Y') {
						$d_format = date("m/d/Y", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'Y.m.d') {
						$d_format = date("Y.m.d", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'Y.d.m') {
						$d_format = date("Y.d.m", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'd.m.Y') {
						$d_format = date("d.m.Y", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'm.d.Y') {
						$d_format = date("m.d.Y", strtotime($date));
					} else if ($xin_system['date_format_xi'] == 'F j, Y') {
						$d_format = date("F j, Y", strtotime($date));
					} else {
						$d_format = date('Y-m-d');
					}
				} else {
					$d_format = '--';
				}
			}
		}

		return $d_format;
	}
}
if (!function_exists('js_set_date_format')) {
	//set currency sign
	function js_set_date_format()
	{

		// get session
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		$UsersModel = new \App\Models\UsersModel();
		$SystemModel = new \App\Models\SystemModel();

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		$xin_system = erp_company_settings();
		// date format
		if ($xin_system['date_format_xi'] == 'Y-m-d') {
			$d_format = 'YYYY-MM-DD';
		} else if ($xin_system['date_format_xi'] == 'Y-d-m') {
			$d_format = 'YYYY-DD-MM';
		} else if ($xin_system['date_format_xi'] == 'd-m-Y') {
			$d_format = 'DD-MM-YYYY';
		} else if ($xin_system['date_format_xi'] == 'm-d-Y') {
			$d_format = 'MM-DD-YYYY';
		} else if ($xin_system['date_format_xi'] == 'Y/m/d') {
			$d_format = 'YYYY/MM/DD';
		} else if ($xin_system['date_format_xi'] == 'Y/d/m') {
			$d_format = 'YYYY/DD/MM';
		} else if ($xin_system['date_format_xi'] == 'd/m/Y') {
			$d_format = 'DD/MM/YYYY';
		} else if ($xin_system['date_format_xi'] == 'm/d/Y') {
			$d_format = 'MM/DD/YYYY';
		} else if ($xin_system['date_format_xi'] == 'Y.m.d') {
			$d_format = 'YYYY.MM.DD';
		} else if ($xin_system['date_format_xi'] == 'Y.d.m') {
			$d_format = 'YYYY.DD.MM';
		} else if ($xin_system['date_format_xi'] == 'd.m.Y') {
			$d_format = 'DD.MM.YYYY';
		} else if ($xin_system['date_format_xi'] == 'm.d.Y') {
			$d_format = 'MM.DD.YYYY';
		} else {
			$d_format = 'YYYY-MM-DD';
		}

		return $d_format;
	}
}
if (! function_exists('normalize_date_to_db')) {
	/**
	 * Konversi string tanggal dari format tampilan ke format DB (Y-m-d).
	 *
	 * Catatan:
	 * - Dibuat lebih defensif supaya tidak lagi menghasilkan tahun aneh
	 *   seperti "-0001-11-30" ketika parsing gagal.
	 * - Mendukung input umum: Y-m-d, d-m-Y, d/m/Y, m/d/Y, dll.
	 */
	function normalize_date_to_db($date)
	{
		if (empty($date)) {
			return null;
		}

		$date = trim($date);

		// === Kasus khusus: format dengan '/' (datepicker mm/dd/YYYY atau dd/mm/YYYY) ===
		// Contoh yang kamu pakai di modal: 02/28/2026
		if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $date, $mSlash)) {
			$part1 = (int) $mSlash[1];
			$part2 = (int) $mSlash[2];
			$year  = (int) $mSlash[3];

			// Heuristik:
			// - Jika part1 > 12 → jelas dd/mm/YYYY
			// - Jika part2 > 12 → jelas mm/dd/YYYY
			// - Kalau dua‑duanya <= 12, asumsikan mm/dd/YYYY (umum di datepicker JS)
			if ($part1 > 12 && $part2 >= 1 && $part2 <= 12) {
				$day   = $part1;
				$month = $part2;
			} else {
				$month = $part1;
				$day   = $part2;
			}

			if ($year >= 1900 && $month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
				return sprintf('%04d-%02d-%02d', $year, $month, $day);
			}
		}

		// Jika sudah persis format DB, cek dulu tahunnya.
		// Hindari nilai seperti 0000-11-30 atau 0000-00-00 yang nanti bikin output aneh.
		if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $ymdMatch)) {
			$y = (int) $ymdMatch[1];
			$m = (int) $ymdMatch[2];
			$d = (int) $ymdMatch[3];

			if ($y >= 1900 && $m >= 1 && $m <= 12 && $d >= 1 && $d <= 31) {
				return sprintf('%04d-%02d-%02d', $y, $m, $d);
			}

			// Jika tahun < 1900, anggap tidak valid → biarkan lanjut ke parsing lain / null
		}

		// Samakan pemisah jadi '-'
		$normalized = str_replace(['/', '.'], '-', $date);

		// Pola umum 1: d-m-Y atau m-d-Y (hari/bulan 1–2 digit, tahun 4 digit di belakang)
		if (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $normalized, $m)) {
			$day   = (int) $m[1];
			$month = (int) $m[2];
			$year  = (int) $m[3];

			// Validasi sederhana untuk menghindari tanggal "aneh"
			if ($year >= 1900 && $month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
				return sprintf('%04d-%02d-%02d', $year, $month, $day);
			}
		}

		// Pola umum 2: Y-m-d tapi tanpa leading zero di bulan/hari
		if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $normalized, $m)) {
			$year  = (int) $m[1];
			$month = (int) $m[2];
			$day   = (int) $m[3];
			if ($year >= 1900 && $month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
				return sprintf('%04d-%02d-%02d', $year, $month, $day);
			}
		}

		// Coba pakai format sistem (misalnya d-m-Y, m/d/Y, dll) kalau diset
		$xin_system = erp_company_settings();
		$sys_format = $xin_system['date_format_xi'] ?? 'Y-m-d';

		$dt = \DateTime::createFromFormat($sys_format, $date);
		if ($dt instanceof \DateTime) {
			$year = (int) $dt->format('Y');
			// Hindari tahun tidak masuk akal
			if ($year >= 1900) {
				return $dt->format('Y-m-d');
			}
		}

		// Fallback terakhir: strtotime terhadap versi yang sudah dinormalisasi
		$ts = strtotime($normalized);
		if ($ts !== false) {
			$year = (int) date('Y', $ts);
			if ($year >= 1900) {
				return date('Y-m-d', $ts);
			}
		}

		// Kalau semua cara gagal (contoh: "0000-00-00"), anggap tidak valid
		// dan kembalikan null supaya tidak pernah tersimpan sebagai tanggal aneh.
		return null;
	}
}
if (! function_exists('leave_halfday_cal')) {
	function leave_halfday_cal($employee_id, $leave_type_id)
	{

		// get session
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$LeaveModel = new \App\Models\LeaveModel();
		$leave_halfday_cal = $LeaveModel->where('employee_id', $employee_id)->where('leave_type_id', $leave_type_id)->where('is_half_day', 1)->where('status', 2)->findAll();
		$hlfcount = 0;
		foreach ($leave_halfday_cal as $lhalfday):
			$hlfcount += 0.5;
		endforeach;
		return $hlfcount;
	}
}
if (! function_exists('count_employee_leave')) {
	function count_employee_leave($employee_id, $leave_type_id)
	{

		// get session
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$LeaveModel = new \App\Models\LeaveModel();
		$res_leave = $LeaveModel->where('employee_id', $employee_id)->where('leave_type_id', $leave_type_id)->where('status', 2)->findAll();
		$tinc = 0;
		foreach ($res_leave as $ires_leave):
			$no_of_days = erp_date_difference($ires_leave['from_date'], $ires_leave['to_date'], $employee_id);
			if ($no_of_days < 2) {
				$tinc += 1;
			} else {
				$tinc += $no_of_days;
			}
		endforeach;
		return $tinc;
	}
}
// generate employee id
if (!function_exists('generate_random_employeeid')) {
	function generate_random_employeeid($length = 6)
	{
		$characters = '0123456789';
		$charactersLength = strlen($characters);
		$randomString = '';
		for ($i = 0; $i < $length; $i++) {
			$randomString .= $characters[rand(0, $charactersLength - 1)];
		}
		return $randomString;
	}
}
// generate subscription id
if (!function_exists('generate_subscription_id')) {
	function generate_subscription_id($length = 10)
	{
		$characters = '0123456789';
		$charactersLength = strlen($characters);
		$randomString = '';
		for ($i = 0; $i < $length; $i++) {
			$randomString .= $characters[rand(0, $charactersLength - 1)];
		}
		return $randomString;
	}
}
// generate code
if (!function_exists('generate_random_code')) {
	function generate_random_code($length = 6)
	{
		$characters = '01Ikro23JKW2ElOK32IKlqwe902LOK789';
		$charactersLength = strlen($characters);
		$randomString = '';
		for ($i = 0; $i < $length; $i++) {
			$randomString .= $characters[rand(0, $charactersLength - 1)];
		}
		return $randomString;
	}
}
// generate employee id
if (!function_exists('erp_date_difference')) {
	function erp_date_difference($datetime1, $datetime2, $employee_id = null)
	{
		if (empty($datetime1) || empty($datetime2)) {
			return 0;
		}

		$start = date_create($datetime1);
		$end   = date_create($datetime2);
		if (!$start || !$end) {
			return 0;
		}

		if ($start > $end) {
			$tmp   = $start;
			$start = $end;
			$end   = $tmp;
		}

		// Cache shift dan libur nasional di level static memory untuk efisiensi
		static $shift_cache = [];
		static $holiday_cache = null;

		$shift = null;
		if (!empty($employee_id)) {
			if (!array_key_exists($employee_id, $shift_cache)) {
				try {
					$db = \Config\Database::connect();
					$staffDetail = $db->table('ci_erp_users_details')
						->where('user_id', $employee_id)
						->get()
						->getRowArray();
					if ($staffDetail && !empty($staffDetail['office_shift_id'])) {
						$shift_cache[$employee_id] = $db->table('ci_office_shifts')
							->where('office_shift_id', $staffDetail['office_shift_id'])
							->get()
							->getRowArray();
					} else {
						$shift_cache[$employee_id] = null;
					}
				} catch (\Throwable $e) {
					$shift_cache[$employee_id] = null;
				}
			}
			$shift = $shift_cache[$employee_id];
		}

		if ($holiday_cache === null) {
			$holiday_cache = [];
			try {
				$db = \Config\Database::connect();
				$holidays = $db->table('ci_holidays')
					->where('is_publish', 1)
					->get()
					->getResultArray();
				foreach ($holidays as $h) {
					if (!empty($h['start_date']) && !empty($h['end_date'])) {
						$h_start = date_create($h['start_date']);
						$h_end   = date_create($h['end_date']);
						if ($h_start && $h_end) {
							$curr_h = clone $h_start;
							while ($curr_h <= $h_end) {
								$holiday_cache[$curr_h->format('Y-m-d')] = true;
								date_modify($curr_h, '+1 day');
							}
						}
					}
				}
			} catch (\Throwable $e) {
				// Abaikan jika ada issue koneksi
			}
		}

		$no_of_days = 0;
		$current = clone $start;
		while ($current <= $end) {
			$day_str  = $current->format('Y-m-d');
			$day_name = strtolower($current->format('l'));

			$is_working_day = true;

			// 1. Cek Libur Nasional
			if (isset($holiday_cache[$day_str])) {
				$is_working_day = false;
			}
			// 2. Cek Jadwal Shift Karyawan (jika ada)
			elseif ($shift) {
				$in_time_col = $day_name . '_in_time';
				if (array_key_exists($in_time_col, $shift) && (empty($shift[$in_time_col]) || $shift[$in_time_col] == '00:00:00')) {
					$is_working_day = false;
				}
			}
			// 3. Fallback jika shift tidak dispesifikasikan: Hari Minggu selalu hari libur
			elseif ($day_name === 'sunday') {
				$is_working_day = false;
			}

			if ($is_working_day) {
				$no_of_days++;
			}
			date_modify($current, '+1 day');
		}

		return max(0, $no_of_days);
	}
}
if (!function_exists('staff_role_resource')) {
	// get user role > links > all
	function staff_role_resource()
	{

		// get session
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		$UsersModel = new \App\Models\UsersModel();
		$RolesModel = new \App\Models\RolesModel();

		// get userinfo and role
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$role_user = $RolesModel->where('role_id', $user_info['user_role_id'])->first();
		if ($user_info['user_type'] == 'staff' || $user_info['user_type'] == 'customer' || $user_info['user_type'] == 'company') {
			$role_resources_ids = explode(',', ($role_user != null) ? $role_user['role_resources'] : "0,0");
		} else {
			$role_resources_ids = array(0, 0);
		}
		return $role_resources_ids;
	}
}
// get selected module
if (!function_exists('select_module_class')) {
	function select_module_class($mClass, $mMethod)
	{
		$arr = array();
		// dashboard
		if ($mClass == '\App\Controllers\Erp\Dashboard') {
			$arr['desk_active'] = 'active';
			$arr['super_open'] = '';
			return $arr;
		} else if ($mMethod == 'constants' || $mMethod == 'email_templates' || $mClass == '\App\Controllers\Erp\Languages') {
			$arr['constants_active'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Companies' && $mMethod == 'company_details') {
			$arr['companies_active'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Membership' && $mMethod == 'membership_details') {
			$arr['membership_active'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Users' && $mMethod == 'user_details') {
			$arr['users_active'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Membershipinvoices' && $mMethod == 'billing_details') {
			$arr['billing_details_active'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Projects' && $mMethod == 'client_project_details') {
			$arr['client_project_active'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Tasks' && $mMethod == 'client_task_details') {
			$arr['client_task_active'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Invoices' && $mMethod == 'invoice_details') {
			$arr['invoice_details_active'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Department' && $mMethod == 'index') {
			$arr['department_active'] = 'active';
			$arr['core_style_ul'] = 'style="display: block;"';
			$arr['corehr_open'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Designation' && $mMethod == 'index') {
			$arr['designation_active'] = 'active';
			$arr['core_style_ul'] = 'style="display: block;"';
			$arr['corehr_open'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Announcements' && $mMethod == 'index') {
			$arr['announcements_active'] = 'active';
			$arr['core_style_ul'] = 'style="display: block;"';
			$arr['corehr_open'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Policies' && $mMethod == 'index') {
			$arr['policies_active'] = 'active';
			$arr['core_style_ul'] = 'style="display: block;"';
			$arr['corehr_open'] = 'active';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Timesheet' && $mMethod == 'attendance') {
			$arr['attnd_active'] = 'active';
			$arr['attendance_open'] = 'active';
			$arr['attendance_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Timesheet' && $mMethod == 'update_attendance') {
			$arr['upd_attnd_active'] = 'active';
			$arr['attendance_open'] = 'active';
			$arr['attendance_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Timesheet' && $mMethod == 'monthly_timesheet') {
			$arr['timesheet_active'] = 'active';
			$arr['attendance_open'] = 'active';
			$arr['attendance_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Timesheet' && $mMethod == 'overtime_request') {
			$arr['overtime_request_act'] = 'active';
			$arr['attendance_open'] = 'active';
			$arr['attendance_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Talent' && $mMethod == 'performance_indicator') {
			$arr['indicator_active'] = 'active';
			$arr['talent_open'] = 'active';
			$arr['talent_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Talent' && $mMethod == 'performance_appraisal') {
			$arr['appraisal_active'] = 'active';
			$arr['talent_open'] = 'active';
			$arr['talent_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Trackgoals' && $mMethod == 'index') {
			$arr['goal_track_active'] = 'active';
			$arr['talent_open'] = 'active';
			$arr['talent_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Trackgoals' && $mMethod == 'goals_calendar') {
			$arr['goals_calendar_active'] = 'active';
			$arr['talent_open'] = 'active';
			$arr['talent_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Types' && $mMethod == 'competencies') {
			$arr['competencies_active'] = 'active';
			$arr['talent_open'] = 'active';
			$arr['talent_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Types' && $mMethod == 'goal_type') {
			$arr['tracking_type_active'] = 'active';
			$arr['talent_open'] = 'active';
			$arr['talent_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\AIAssistant') {
			$arr['ai_assistant_active'] = 'active';
			$arr['ai_bots_open'] = 'active';
			$arr['ai_bots_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\BotWa') {
			$arr['bot_wa_active'] = 'active';
			$arr['ai_bots_open'] = 'active';
			$arr['ai_bots_style_ul'] = 'style="display: block;"';
			return $arr;
		} else if ($mClass == '\App\Controllers\Erp\Software') {
			$arr['software_active'] = 'active';
			return $arr;
		}
	}
}
// get timezone
if (!function_exists('all_timezones')) {
	function all_timezones()
	{
		$timezones = array(
			'Pacific/Midway'       => "(GMT-11:00) Midway Island",
			'US/Samoa'             => "(GMT-11:00) Samoa",
			'US/Hawaii'            => "(GMT-10:00) Hawaii",
			'US/Alaska'            => "(GMT-09:00) Alaska",
			'US/Pacific'           => "(GMT-08:00) Pacific Time (US &amp; Canada)",
			'America/Tijuana'      => "(GMT-08:00) Tijuana",
			'US/Arizona'           => "(GMT-07:00) Arizona",
			'US/Mountain'          => "(GMT-07:00) Mountain Time (US &amp; Canada)",
			'America/Chihuahua'    => "(GMT-07:00) Chihuahua",
			'America/Mazatlan'     => "(GMT-07:00) Mazatlan",
			'America/Mexico_City'  => "(GMT-06:00) Mexico City",
			'America/Monterrey'    => "(GMT-06:00) Monterrey",
			'Canada/Saskatchewan'  => "(GMT-06:00) Saskatchewan",
			'US/Central'           => "(GMT-06:00) Central Time (US &amp; Canada)",
			'US/Eastern'           => "(GMT-05:00) Eastern Time (US &amp; Canada)",
			'US/East-Indiana'      => "(GMT-05:00) Indiana (East)",
			'America/Bogota'       => "(GMT-05:00) Bogota",
			'America/Lima'         => "(GMT-05:00) Lima",
			'America/Caracas'      => "(GMT-04:30) Caracas",
			'Canada/Atlantic'      => "(GMT-04:00) Atlantic Time (Canada)",
			'America/La_Paz'       => "(GMT-04:00) La Paz",
			'America/Santiago'     => "(GMT-04:00) Santiago",
			'Canada/Newfoundland'  => "(GMT-03:30) Newfoundland",
			'America/Buenos_Aires' => "(GMT-03:00) Buenos Aires",
			'Greenland'            => "(GMT-03:00) Greenland",
			'Atlantic/Stanley'     => "(GMT-02:00) Stanley",
			'Atlantic/Azores'      => "(GMT-01:00) Azores",
			'Atlantic/Cape_Verde'  => "(GMT-01:00) Cape Verde Is.",
			'Africa/Casablanca'    => "(GMT) Casablanca",
			'Europe/Dublin'        => "(GMT) Dublin",
			'Europe/Lisbon'        => "(GMT) Lisbon",
			'Europe/London'        => "(GMT) London",
			'Africa/Monrovia'      => "(GMT) Monrovia",
			'Europe/Amsterdam'     => "(GMT+01:00) Amsterdam",
			'Europe/Belgrade'      => "(GMT+01:00) Belgrade",
			'Europe/Berlin'        => "(GMT+01:00) Berlin",
			'Europe/Bratislava'    => "(GMT+01:00) Bratislava",
			'Europe/Brussels'      => "(GMT+01:00) Brussels",
			'Europe/Budapest'      => "(GMT+01:00) Budapest",
			'Europe/Copenhagen'    => "(GMT+01:00) Copenhagen",
			'Europe/Ljubljana'     => "(GMT+01:00) Ljubljana",
			'Europe/Madrid'        => "(GMT+01:00) Madrid",
			'Europe/Paris'         => "(GMT+01:00) Paris",
			'Europe/Prague'        => "(GMT+01:00) Prague",
			'Europe/Rome'          => "(GMT+01:00) Rome",
			'Europe/Sarajevo'      => "(GMT+01:00) Sarajevo",
			'Europe/Skopje'        => "(GMT+01:00) Skopje",
			'Europe/Stockholm'     => "(GMT+01:00) Stockholm",
			'Europe/Vienna'        => "(GMT+01:00) Vienna",
			'Europe/Warsaw'        => "(GMT+01:00) Warsaw",
			'Europe/Zagreb'        => "(GMT+01:00) Zagreb",
			'Europe/Athens'        => "(GMT+02:00) Athens",
			'Europe/Bucharest'     => "(GMT+02:00) Bucharest",
			'Africa/Cairo'         => "(GMT+02:00) Cairo",
			'Africa/Harare'        => "(GMT+02:00) Harare",
			'Europe/Helsinki'      => "(GMT+02:00) Helsinki",
			'Europe/Istanbul'      => "(GMT+02:00) Istanbul",
			'Asia/Jerusalem'       => "(GMT+02:00) Jerusalem",
			'Europe/Kiev'          => "(GMT+02:00) Kyiv",
			'Europe/Minsk'         => "(GMT+02:00) Minsk",
			'Europe/Riga'          => "(GMT+02:00) Riga",
			'Europe/Sofia'         => "(GMT+02:00) Sofia",
			'Europe/Tallinn'       => "(GMT+02:00) Tallinn",
			'Europe/Vilnius'       => "(GMT+02:00) Vilnius",
			'Asia/Baghdad'         => "(GMT+03:00) Baghdad",
			'Asia/Kuwait'          => "(GMT+03:00) Kuwait",
			'Africa/Nairobi'       => "(GMT+03:00) Nairobi",
			'Asia/Riyadh'          => "(GMT+03:00) Riyadh",
			'Europe/Moscow'        => "(GMT+03:00) Moscow",
			'Asia/Tehran'          => "(GMT+03:30) Tehran",
			'Asia/Baku'            => "(GMT+04:00) Baku",
			'Europe/Volgograd'     => "(GMT+04:00) Volgograd",
			'Asia/Muscat'          => "(GMT+04:00) Muscat",
			'Asia/Tbilisi'         => "(GMT+04:00) Tbilisi",
			'Asia/Yerevan'         => "(GMT+04:00) Yerevan",
			'Asia/Kabul'           => "(GMT+04:30) Kabul",
			'Asia/Karachi'         => "(GMT+05:00) Karachi",
			'Asia/Tashkent'        => "(GMT+05:00) Tashkent",
			'Asia/Kolkata'         => "(GMT+05:30) Kolkata",
			'Asia/Kathmandu'       => "(GMT+05:45) Kathmandu",
			'Asia/Yekaterinburg'   => "(GMT+06:00) Ekaterinburg",
			'Asia/Almaty'          => "(GMT+06:00) Almaty",
			'Asia/Dhaka'           => "(GMT+06:00) Dhaka",
			'Asia/Novosibirsk'     => "(GMT+07:00) Novosibirsk",
			'Asia/Bangkok'         => "(GMT+07:00) Bangkok",
			'Asia/Jakarta'         => "(GMT+07:00) Jakarta",
			'Asia/Krasnoyarsk'     => "(GMT+08:00) Krasnoyarsk",
			'Asia/Chongqing'       => "(GMT+08:00) Chongqing",
			'Asia/Hong_Kong'       => "(GMT+08:00) Hong Kong",
			'Asia/Kuala_Lumpur'    => "(GMT+08:00) Kuala Lumpur",
			'Australia/Perth'      => "(GMT+08:00) Perth",
			'Asia/Singapore'       => "(GMT+08:00) Singapore",
			'Asia/Taipei'          => "(GMT+08:00) Taipei",
			'Asia/Ulaanbaatar'     => "(GMT+08:00) Ulaan Bataar",
			'Asia/Urumqi'          => "(GMT+08:00) Urumqi",
			'Asia/Irkutsk'         => "(GMT+09:00) Irkutsk",
			'Asia/Seoul'           => "(GMT+09:00) Seoul",
			'Asia/Tokyo'           => "(GMT+09:00) Tokyo",
			'Australia/Adelaide'   => "(GMT+09:30) Adelaide",
			'Australia/Darwin'     => "(GMT+09:30) Darwin",
			'Asia/Yakutsk'         => "(GMT+10:00) Yakutsk",
			'Australia/Brisbane'   => "(GMT+10:00) Brisbane",
			'Australia/Canberra'   => "(GMT+10:00) Canberra",
			'Pacific/Guam'         => "(GMT+10:00) Guam",
			'Australia/Hobart'     => "(GMT+10:00) Hobart",
			'Australia/Melbourne'  => "(GMT+10:00) Melbourne",
			'Pacific/Port_Moresby' => "(GMT+10:00) Port Moresby",
			'Australia/Sydney'     => "(GMT+10:00) Sydney",
			'Asia/Vladivostok'     => "(GMT+11:00) Vladivostok",
			'Asia/Magadan'         => "(GMT+12:00) Magadan",
			'Pacific/Auckland'     => "(GMT+12:00) Auckland",
			'Pacific/Fiji'         => "(GMT+12:00) Fiji",
		);
		return $timezones;
	}
	if (!function_exists('secret_key')) {
		function secret_key($string = '')
		{
			$data = 'J87JUHYTG5623GHrhej789kjhyrRe34k';
			$data = str_replace(['+', '/', '='], ['-', '_', ''], $data);
			return $data;
		}
	}
	if (!function_exists('safe_b64encode')) {
		function safe_b64encode($string = '')
		{
			$data = base64_encode($string);
			$data = str_replace(['+', '/', '='], ['-', '_', ''], $data);
			return $data;
		}
	}
	if (!function_exists('safe_b64decode')) {
		function safe_b64decode($string = '')
		{
			$data = str_replace(['-', '_'], ['+', '/'], $string);
			$mod4 = strlen($data) % 4;
			if ($mod4) {
				$data .= substr('====', $mod4);
			}
			return base64_decode($data);
		}
	}
	if (!function_exists('uencode')) {
		function uencode($value = false)
		{
			if (!$value) return false;
			$iv_size = openssl_cipher_iv_length('aes-256-cbc');
			$iv = openssl_random_pseudo_bytes($iv_size);
			$crypttext = openssl_encrypt($value, 'aes-256-cbc', secret_key(), OPENSSL_RAW_DATA, $iv);
			return safe_b64encode($iv . $crypttext);
		}
	}
	if (!function_exists('udecode')) {
		function udecode($value = false)
		{
			if (!$value) return false;
			$crypttext = safe_b64decode($value);
			$iv_size = openssl_cipher_iv_length('aes-256-cbc');
			$iv = substr($crypttext, 0, $iv_size);
			$crypttext = substr($crypttext, $iv_size);
			if (!$crypttext) return false;
			$decrypttext = openssl_decrypt($crypttext, 'aes-256-cbc', secret_key(), OPENSSL_RAW_DATA, $iv);
			return rtrim($decrypttext);
		}
	}

	//// file helper
	if (!function_exists('filesrc')) {
		function filesrc($fileName, $type = 'full')
		{

			$path = './uploads/users/';
			if ($type != 'full')
				$path .= $type . '/';
			return $path . $fileName;
		}
	}
	if (!function_exists('filecsrc')) {
		function filecsrc($fileName, $type = 'full')
		{

			$path = './uploads/clients/';
			if ($type != 'full')
				$path .= $type . '/';
			return $path . $fileName;
		}
	}
	if (!function_exists('langfilesrc')) {
		function langfilesrc($fileName, $type = 'full')
		{

			$path = './uploads/languages_flag/temp/';
			if ($type != 'full')
				$path .= $type . '/';
			return $path . $fileName;
		}
	}
	if (!function_exists('convertNumberToWord')) {
		function convertNumberToWord($num = false)
		{
			$num = str_replace(array(',', ' '), '', trim($num));
			if (! $num) {
				return false;
			}
			$num = (int) $num;
			$words = array();
			$list1 = array(
				'',
				'one',
				'two',
				'three',
				'four',
				'five',
				'six',
				'seven',
				'eight',
				'nine',
				'ten',
				'eleven',
				'twelve',
				'thirteen',
				'fourteen',
				'fifteen',
				'sixteen',
				'seventeen',
				'eighteen',
				'nineteen'
			);
			$list2 = array('', 'ten', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety', 'hundred');
			$list3 = array(
				'',
				'thousand',
				'million',
				'billion',
				'trillion',
				'quadrillion',
				'quintillion',
				'sextillion',
				'septillion',
				'octillion',
				'nonillion',
				'decillion',
				'undecillion',
				'duodecillion',
				'tredecillion',
				'quattuordecillion',
				'quindecillion',
				'sexdecillion',
				'septendecillion',
				'octodecillion',
				'novemdecillion',
				'vigintillion'
			);
			$num_length = strlen($num);
			$levels = (int) (($num_length + 2) / 3);
			$max_length = $levels * 3;
			$num = substr('00' . $num, -$max_length);
			$num_levels = str_split($num, 3);
			for ($i = 0; $i < count($num_levels); $i++) {
				$levels--;
				$hundreds = (int) ($num_levels[$i] / 100);
				$hundreds = ($hundreds ? ' ' . $list1[$hundreds] . ' hundred' . ' ' : '');
				$tens = (int) ($num_levels[$i] % 100);
				$singles = '';
				if ($tens < 20) {
					$tens = ($tens ? ' ' . $list1[$tens] . ' ' : '');
				} else {
					$tens = (int)($tens / 10);
					$tens = ' ' . $list2[$tens] . ' ';
					$singles = (int) ($num_levels[$i] % 10);
					$singles = ' ' . $list1[$singles] . ' ';
				}
				$words[] = $hundreds . $tens . $singles . (($levels && (int) ($num_levels[$i])) ? ' ' . $list3[$levels] . ' ' : '');
			} //end for loop
			$commas = count($words);
			if ($commas > 1) {
				$commas = $commas - 1;
			}
			return implode(' ', $words);
		}
	}
	if (!function_exists('erp_paid_invoices')) {

		function erp_paid_invoices($invoice_month)
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$InvoicesModel = new \App\Models\InvoicesModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$paid_invoice = $InvoicesModel->where('company_id', $company_id)->where('invoice_month', $invoice_month)->where('status', 1)->findAll();
			$pinc = 0;
			foreach ($paid_invoice as $pinvoice) {
				$pinc += $pinvoice['grand_total'];
			}

			return $pinc;
		}
	}
	if (!function_exists('company_paid_invoices')) {

		function company_paid_invoices($invoice_month)
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$InvoicepaymentsModel = new \App\Models\InvoicepaymentsModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$paid_invoice = $InvoicepaymentsModel->where('invoice_month', $invoice_month)->findAll();
			$pinc = 0;
			foreach ($paid_invoice as $pinvoice) {
				$pinc += $pinvoice['membership_price'];
			}

			return $pinc;
		}
	}
	if (!function_exists('client_paid_invoices')) {

		function client_paid_invoices($invoice_month)
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$InvoicesModel = new \App\Models\InvoicesModel();
			$paid_invoice = $InvoicesModel->where('client_id', $usession['sup_user_id'])->where('invoice_month', $invoice_month)->where('status', 1)->findAll();
			$pinc = 0;
			foreach ($paid_invoice as $pinvoice) {
				$pinc += $pinvoice['grand_total'];
			}

			return $pinc;
		}
	}
	if (!function_exists('erp_unpaid_invoices')) {

		function erp_unpaid_invoices($invoice_month)
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$InvoicesModel = new \App\Models\InvoicesModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$paid_invoice = $InvoicesModel->where('company_id', $company_id)->where('invoice_month', $invoice_month)->where('status', 0)->findAll();
			$pinc = 0;
			foreach ($paid_invoice as $pinvoice) {
				$pinc += $pinvoice['grand_total'];
			}

			return $pinc;
		}
	}
	if (!function_exists('client_unpaid_invoices')) {

		function client_unpaid_invoices($invoice_month)
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$InvoicesModel = new \App\Models\InvoicesModel();
			$paid_invoice = $InvoicesModel->where('client_id', $usession['sup_user_id'])->where('invoice_month', $invoice_month)->where('status', 0)->findAll();
			$pinc = 0;
			foreach ($paid_invoice as $pinvoice) {
				$pinc += $pinvoice['grand_total'];
			}

			return $pinc;
		}
	}
	if (!function_exists('erp_payroll')) {

		function erp_payroll($salary_month)
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$PayrollModel = new \App\Models\PayrollModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$paid_amount = $PayrollModel->where('company_id', $company_id)->where('salary_month', $salary_month)->findAll();
			$pinc = 0;
			$pamn = 0;
			foreach ($paid_amount as $pamount) {
				$pamn += $pamount['net_salary'];
			}

			return $pamn;
		}
	}
	if (!function_exists('staff_payroll')) {

		function staff_payroll($salary_month, $staff_id)
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$PayrollModel = new \App\Models\PayrollModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$paid_amount = $PayrollModel->where('company_id', $company_id)->where('salary_month', $salary_month)->where('staff_id', $staff_id)->findAll();
			$pinc = 0;
			$pamn = 0;
			foreach ($paid_amount as $pamount) {
				$pamn += $pamount['net_salary'];
			}

			return $pamn;
		}
	}
	if (!function_exists('total_expense')) {

		function total_expense()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$TransactionsModel = new \App\Models\TransactionsModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$expense = $TransactionsModel->where('company_id', $company_id)->where('transaction_type', 'expense')->findAll();
			$exp_amn = 0;
			foreach ($expense as $pamount) {
				$exp_amn += $pamount['amount'];
			}

			return $exp_amn;
		}
	}
	if (!function_exists('total_deposit')) {

		function total_deposit()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$TransactionsModel = new \App\Models\TransactionsModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$expense = $TransactionsModel->where('company_id', $company_id)->where('transaction_type', 'income')->findAll();
			$exp_amn = 0;
			foreach ($expense as $pamount) {
				$exp_amn += $pamount['amount'];
			}

			return $exp_amn;
		}
	}
	if (!function_exists('total_payroll')) {

		function total_payroll()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$PayrollModel = new \App\Models\PayrollModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$paid_amount = $PayrollModel->where('company_id', $company_id)->findAll();
			$pinc = 0;
			$pamn = 0;
			foreach ($paid_amount as $pamount) {
				$pamn += $pamount['net_salary'];
			}
			if ($pamn > 0) {
				$pamn = $pamn;
			} else {
				$pamn = 0;
			}
			return $pamn;
		}
	}
	if (!function_exists('payroll_this_month')) {
		function payroll_this_month()
		{
			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$PayrollModel = new \App\Models\PayrollModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$paid_amount = $PayrollModel->where('company_id', $company_id)->where('salary_month', date('Y-m'))->findAll();
			$pinc = 0;
			$pamn = 0;
			foreach ($paid_amount as $pamount) {
				$pamn += $pamount['net_salary'];
			}
			if ($pamn > 0) {
				$pamn = $pamn;
			} else {
				$pamn = 0;
			}
			return $pamn;
		}
	}
	if (!function_exists('staff_total_payroll')) {

		function staff_total_payroll()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$PayrollModel = new \App\Models\PayrollModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$paid_amount = $PayrollModel->where('company_id', $company_id)->where('staff_id', $usession['sup_user_id'])->findAll();
			$pinc = 0;
			$pamn = 0;
			foreach ($paid_amount as $pamount) {
				$pamn += $pamount['net_salary'];
			}
			if ($pamn > 0) {
				$pamn = $pamn;
			} else {
				$pamn = 0;
			}
			return $pamn;
		}
	}
	if (!function_exists('staff_payroll_this_month')) {
		function staff_payroll_this_month()
		{
			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$PayrollModel = new \App\Models\PayrollModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$paid_amount = $PayrollModel->where('company_id', $company_id)->where('salary_month', date('Y-m'))->where('staff_id', $usession['sup_user_id'])->findAll();
			$pinc = 0;
			$pamn = 0;
			foreach ($paid_amount as $pamount) {
				$pamn += $pamount['net_salary'];
			}
			if ($pamn > 0) {
				$pamn = $pamn;
			} else {
				$pamn = 0;
			}
			return $pamn;
		}
	}
	if (!function_exists('erp_total_paid_invoices')) {

		function erp_total_paid_invoices()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$InvoicesModel = new \App\Models\InvoicesModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$paid_invoice = $InvoicesModel->where('company_id', $company_id)->where('status', 1)->findAll();
			$pinc = 0;
			foreach ($paid_invoice as $pinvoice) {
				$pinc += $pinvoice['grand_total'];
			}

			return $pinc;
		}
	}
	if (!function_exists('erp_total_unpaid_invoices')) {

		function erp_total_unpaid_invoices()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$InvoicesModel = new \App\Models\InvoicesModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$paid_invoice = $InvoicesModel->where('company_id', $company_id)->where('status', 0)->findAll();
			$pinc = 0;
			foreach ($paid_invoice as $pinvoice) {
				$pinc += $pinvoice['grand_total'];
			}

			return $pinc;
		}
	}
	if (!function_exists('client_total_unpaid_invoices')) {

		function client_total_unpaid_invoices()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$InvoicesModel = new \App\Models\InvoicesModel();
			$paid_invoice = $InvoicesModel->where('client_id', $usession['sup_user_id'])->where('status', 0)->findAll();
			$pinc = 0;
			foreach ($paid_invoice as $pinvoice) {
				$pinc += $pinvoice['grand_total'];
			}

			return $pinc;
		}
	}
	if (!function_exists('client_total_paid_invoices')) {

		function client_total_paid_invoices()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$InvoicesModel = new \App\Models\InvoicesModel();
			$paid_invoice = $InvoicesModel->where('client_id', $usession['sup_user_id'])->where('status', 1)->findAll();
			$pinc = 0;
			foreach ($paid_invoice as $pinvoice) {
				$pinc += $pinvoice['grand_total'];
			}

			return $pinc;
		}
	}
	if (!function_exists('total_membership_payments')) {

		function total_membership_payments()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$InvoicepaymentsModel = new \App\Models\InvoicepaymentsModel();
			$paid_invoice = $InvoicepaymentsModel->orderBy('membership_invoice_id', 'ASC')->findAll();
			$pinc = 0;
			foreach ($paid_invoice as $pinvoice) {
				$pinc += $pinvoice['membership_price'];
			}

			return $pinc;
		}
	}
	if (!function_exists('staff_total_expense')) {

		function staff_total_expense()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$TransactionsModel = new \App\Models\TransactionsModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$expense = $TransactionsModel->where('company_id', $company_id)->where('transaction_type', 'expense')->where('staff_id', $usession['sup_user_id'])->findAll();
			$exp_amn = 0;
			foreach ($expense as $pamount) {
				$exp_amn += $pamount['amount'];
			}

			return $exp_amn;
		}
	}
	if (!function_exists('staff_leave')) {

		function staff_leave()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$LeaveModel = new \App\Models\LeaveModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$leave = $LeaveModel->where('company_id', $company_id)->where('employee_id', $usession['sup_user_id'])->countAllResults();
			return $leave;
		}
	}
	if (!function_exists('staff_overtime_request')) {

		function staff_overtime_request()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$OvertimerequestModel = new \App\Models\OvertimerequestModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$overtime_req = $OvertimerequestModel->where('company_id', $company_id)->where('staff_id', $usession['sup_user_id'])->countAllResults();
			return $overtime_req;
		}
	}
	if (!function_exists('staff_travel_request')) {

		function staff_travel_request()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$TravelModel = new \App\Models\TravelModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$travel_req = $TravelModel->where('company_id', $company_id)->where('employee_id', $usession['sup_user_id'])->countAllResults();
			return $travel_req;
		}
	}
	if (!function_exists('staff_awards')) {

		function staff_awards()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$AwardsModel = new \App\Models\AwardsModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$awards = $AwardsModel->where('company_id', $company_id)->where('employee_id', $usession['sup_user_id'])->countAllResults();
			return $awards;
		}
	}
	if (!function_exists('staff_assets')) {

		function staff_assets()
		{

			// get session
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');

			$UsersModel = new \App\Models\UsersModel();
			$AssetsModel = new \App\Models\AssetsModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$assets = $AssetsModel->where('company_id', $company_id)->where('employee_id', $usession['sup_user_id'])->countAllResults();
			return $assets;
		}
	}
	if (!function_exists('time_ago')) {
		function time_ago($time_ago)
		{
			$time_ago = strtotime($time_ago);
			$cur_time   = time();
			$time_elapsed   = $cur_time - $time_ago;
			$seconds    = $time_elapsed;
			$minutes    = round($time_elapsed / 60);
			$hours      = round($time_elapsed / 3600);
			$days       = round($time_elapsed / 86400);
			$weeks      = round($time_elapsed / 604800);
			$months     = round($time_elapsed / 2600640);
			$years      = round($time_elapsed / 31207680);
			// Seconds
			if ($seconds <= 60) {
				return lang('Main.xin_just_now');
			}
			//Minutes
			else if ($minutes <= 60) {
				if ($minutes == 1) {
					return lang('Main.xin_one_minute_ago');
				} else {
					return "$minutes " . lang('Main.xin_minutes_ago');
				}
			}
			//Hours
			else if ($hours <= 24) {
				if ($hours == 1) {
					return lang('Main.xin_an_hour_ago');
				} else {
					return "$hours " . lang('Main.xin_hours_ago');
				}
			}
			//Days
			else if ($days <= 7) {
				if ($days == 1) {
					return lang('Main.xin_yesterday');
				} else {
					return "$days " . lang('Main.xin_days_ago');
				}
			}
			//Weeks
			else if ($weeks <= 4.3) {
				if ($weeks == 1) {
					return lang('Main.xin_a_week_ago');
				} else {
					return "$weeks " . lang('Main.xin_weeks_ago');
				}
			}
			//Months
			else if ($months <= 12) {
				if ($months == 1) {
					return lang('Main.xin_a_month_ago');
				} else {
					return "$months " . lang('Main.xin_months_ago');
				}
			}
			//Years
			else {
				if ($years == 1) {
					return lang('Main.xin_one_year_ago');
				} else {
					return "$years " . lang('Main.xin_years_go');
				}
			}
		}
	}
	if (!function_exists('get_profile_photo')) {
		function get_profile_photo($user_id)
		{
			$db = \Config\Database::connect();
			$builder = $db->table('ci_erp_users');
			$builder->select('profile_photo, user_type');
			$builder->where('user_id', $user_id);
			$user = $builder->get()->getRow();

			// Jika data user tidak ditemukan, pakai default
			if (!$user) {
				return base_url('uploads/users/default/perbaiki_profilmu2.jpg');
			}

			$photo_name = $user->profile_photo ?: '';
			$user_type  = $user->user_type;

			// Set path berdasarkan user type
			if ($user_type === 'customer') {
				$folder = 'clients';
				$default = base_url('uploads/clients/default/default_formal.png');
			} else {
				$folder = 'users';
				$default = base_url('uploads/users/default/perbaiki_profilmu2.jpg');
			}

			// Coba gunakan versi thumbnail terlebih dahulu jika ada
			$thumbPath = FCPATH . "uploads/{$folder}/thumb/{$photo_name}";
			$thumbUrl  = base_url("uploads/{$folder}/thumb/{$photo_name}");

			$originalPath = FCPATH . "uploads/{$folder}/{$photo_name}";
			$originalUrl  = base_url("uploads/{$folder}/{$photo_name}");

			if (!empty($photo_name)) {
				if (file_exists($thumbPath)) {
					return $thumbUrl;
				} elseif (file_exists($originalPath)) {
					return $originalUrl;
				}
			}

			// Fallback ke default jika file tidak ada
			return $default;
		}
	}
}

if (!function_exists('timeago')) {
	function timeago($time) {
		$diff = time() - $time;
		if ($diff < 5) {
			return lang('Telemetry.time_just_now');
		}
		$sec = array(
			12 * 30 * 24 * 60 * 60 => lang('Telemetry.year'),
			30 * 24 * 60 * 60 => lang('Telemetry.month'),
			24 * 60 * 60 => lang('Telemetry.day'),
			60 * 60 => lang('Telemetry.hour'),
			60 => lang('Telemetry.minute'),
			1 => lang('Telemetry.second')
		);
		foreach ($sec as $secs => $str) {
			$d = $diff / $secs;
			if ($d >= 1) {
				$r = round($d);
				$suffix = lang('Telemetry.time_suffix_ago');
				if (service('request')->getLocale() === 'en' && $r > 1) {
					$str .= 's';
				}
				return $r . ' ' . $str . ' ' . $suffix;
			}
		}
		return date('d-m-Y', $time);
	}
}

if (!function_exists('auto_check_overtime_from_attendance')) {
	/**
	 * Cek otomatis apakah absensi berada di luar jam operasional (shift kerja staff).
	 * Jika iya, buat/update data pengajuan lembur di ci_timesheet_request dengan status is_approved = 0 (perlu ACC admin).
	 */
	function auto_check_overtime_from_attendance($staff_id, $attendance_date, $clock_in, $clock_out) {
		if (empty($staff_id) || empty($attendance_date) || empty($clock_in) || empty($clock_out)) {
			return false;
		}

		$db = \Config\Database::connect();

		// Ambil data user & company_id
		$user = $db->table('ci_erp_users')->where('user_id', $staff_id)->get()->getRowArray();
		if (!$user) {
			return false;
		}
		$company_id = ($user['user_type'] == 'staff') ? ($user['company_id'] ?? $staff_id) : $staff_id;

		// Ambil office_shift_id staff
		$staff_details = $db->table('ci_staff_details')->where('user_id', $staff_id)->get()->getRowArray();
		if (!$staff_details) {
			$staff_details = $db->table('ci_erp_users_details')->where('user_id', $staff_id)->get()->getRowArray();
		}
		$office_shift_id = $staff_details['office_shift_id'] ?? null;

		$shift = null;
		if (!empty($office_shift_id)) {
			$shift = $db->table('ci_office_shifts')->where('office_shift_id', $office_shift_id)->get()->getRowArray();
		}
		if (!$shift) {
			$shift = $db->table('ci_office_shifts')->where('company_id', $company_id)->get()->getRowArray();
		}
		if (!$shift) {
			$shift = $db->table('ci_office_shifts')->get()->getRowArray();
		}
		if (!$shift) {
			return false;
		}

		// Normalisasi format datetime
		$attendance_date = date('Y-m-d', strtotime($attendance_date));
		$cin_full  = (strlen($clock_in)  <= 8) ? $attendance_date . ' ' . $clock_in  : $clock_in;
		$cout_full = (strlen($clock_out) <= 8) ? $attendance_date . ' ' . $clock_out : $clock_out;

		$cin_ts  = strtotime($cin_full);
		$cout_ts = strtotime($cout_full);
		if (!$cin_ts || !$cout_ts || $cout_ts <= $cin_ts) {
			return false;
		}

		// Tentukan jam operasional berdasarkan hari
		$day_name  = strtolower(date('l', strtotime($attendance_date))); // monday, tuesday, etc.
		$in_field  = $day_name . '_in_time';
		$out_field = $day_name . '_out_time';

		$shift_in_raw  = $shift[$in_field]  ?? '';
		$shift_out_raw = $shift[$out_field] ?? '';

		$shift_in_str  = (!empty($shift_in_raw)  && $shift_in_raw  !== '00:00:00') ? substr($shift_in_raw, 0, 5)  : '';
		$shift_out_str = (!empty($shift_out_raw) && $shift_out_raw !== '00:00:00') ? substr($shift_out_raw, 0, 5) : '';

		$is_off_day = (empty($shift_in_str) || empty($shift_out_str));

		$ot_seconds = 0;
		$ot_start_str = '';
		$ot_end_str   = '';
		$reason = '';

		if ($is_off_day) {
			// Kasus A: Kerja di Hari Libur Shift (Off-Day / Non-working day)
			$ot_seconds   = $cout_ts - $cin_ts;
			$ot_start_str = date('Y-m-d H:i:s', $cin_ts);
			$ot_end_str   = date('Y-m-d H:i:s', $cout_ts);
			$reason       = 'Otomatis Lembur: Absensi di luar jam kerja operasional (Hari Libur Shift)';
		} else {
			// Kasus B: Hari Kerja Biasa — Cek apakah jam pulang melebihi jam operasional shift
			$shift_out_ts = strtotime($attendance_date . ' ' . $shift_out_str . ':00');
			if ($cout_ts > $shift_out_ts) {
				$ot_seconds   = $cout_ts - $shift_out_ts;
				$ot_start_str = date('Y-m-d H:i:s', $shift_out_ts);
				$ot_end_str   = date('Y-m-d H:i:s', $cout_ts);
				$reason       = 'Otomatis Lembur: Pulang melebihi jam operasional shift (' . $shift_out_str . ' - ' . date('H:i', $cout_ts) . ')';
			}
		}

		// Batas minimal lembur: minimal 15 menit (900 detik)
		if ($ot_seconds < 900) {
			return false;
		}

		// Format jam lembur
		$hours   = floor($ot_seconds / 3600);
		$minutes = floor(($ot_seconds % 3600) / 60);
		$total_hours_str = sprintf('%02d:%02d', $hours, $minutes);

		// Cek apakah data pengajuan lembur untuk staff_id & tanggal ini sudah ada
		$existing_ot = $db->table('ci_timesheet_request')
			->where('staff_id', $staff_id)
			->where('request_date', $attendance_date)
			->get()->getRowArray();

		if ($existing_ot) {
			// Update hanya jika status masih Pending (is_approved = 0)
			if ((int)$existing_ot['is_approved'] === 0) {
				$db->table('ci_timesheet_request')
					->where('time_request_id', $existing_ot['time_request_id'])
					->update([
						'clock_in'       => $ot_start_str,
						'clock_out'      => $ot_end_str,
						'total_hours'    => $total_hours_str,
						'request_reason' => $reason,
						'is_approved'    => 0, // PERLU ACC ADMIN
					]);
			}
			return true;
		} else {
			// Insert data lembur baru ke ci_timesheet_request (is_approved = 0 -> Perlu ACC Admin)
			$data_ot = [
				'company_id'     => $company_id,
				'staff_id'       => $staff_id,
				'request_date'   => $attendance_date,
				'request_month'  => date('Y-m', strtotime($attendance_date)),
				'clock_in'       => $ot_start_str,
				'clock_out'      => $ot_end_str,
				'total_hours'    => $total_hours_str,
				'overtime_amount'=> 0,
				'request_reason' => $reason,
				'is_approved'    => 0, // PERLU ACC ADMIN
				'created_at'     => date('d-m-Y H:i:s')
			];
			$db->table('ci_timesheet_request')->insert($data_ot);
			return true;
		}
	}
}

if (!function_exists('get_rental_admin_fee')) {
	/**
	 * Mengambil biaya administrasi rental dinamis dari ci_erp_company_settings.
	 * Default fallback: 7000.
	 */
	function get_rental_admin_fee($company_id = null): int
	{
		try {
			$db = \Config\Database::connect();
			if (!$company_id) {
				$session = \Config\Services::session();
				$usession = $session ? $session->get('sup_username') : null;
				if ($usession && isset($usession['sup_user_id'])) {
					$user = $db->table('ci_erp_users')->where('user_id', $usession['sup_user_id'])->get()->getRowArray();
					$company_id = ($user && $user['user_type'] === 'staff') ? (int)$user['company_id'] : (int)$usession['sup_user_id'];
				} else {
					$company_id = 2; // Default main company ID
				}
			}

			// 1. Cek berdasarkan company_id
			$setting = $db->table('ci_erp_company_settings')->where('company_id', $company_id)->get()->getRowArray();
			if ($setting && isset($setting['rental_admin_fee']) && $setting['rental_admin_fee'] !== null) {
				return (int)$setting['rental_admin_fee'];
			}

			// 2. Fallback ke setting_id 1
			$setting1 = $db->table('ci_erp_company_settings')->where('setting_id', 1)->get()->getRowArray();
			if ($setting1 && isset($setting1['rental_admin_fee']) && $setting1['rental_admin_fee'] !== null) {
				return (int)$setting1['rental_admin_fee'];
			}
		} catch (\Throwable $e) {
			log_message('error', 'get_rental_admin_fee error: ' . $e->getMessage());
		}

		return 7000;
	}
}

if (!function_exists('get_rental_deposit_ktp')) {
	/**
	 * Mengambil nominal uang deposit skema KTP saja (praktis) dari ci_erp_company_settings.
	 * Default fallback: 2500000.
	 */
	function get_rental_deposit_ktp($company_id = null): int
	{
		try {
			$db = \Config\Database::connect();
			if (!$company_id) {
				$session = \Config\Services::session();
				$usession = $session ? $session->get('sup_username') : null;
				if ($usession && isset($usession['sup_user_id'])) {
					$user = $db->table('ci_erp_users')->where('user_id', $usession['sup_user_id'])->get()->getRowArray();
					$company_id = ($user && $user['user_type'] === 'staff') ? (int)$user['company_id'] : (int)$usession['sup_user_id'];
				} else {
					$company_id = 2; // Default main company ID
				}
			}

			// 1. Cek berdasarkan company_id
			$setting = $db->table('ci_erp_company_settings')->where('company_id', $company_id)->get()->getRowArray();
			if ($setting && isset($setting['rental_deposit_ktp']) && $setting['rental_deposit_ktp'] !== null) {
				return (int)$setting['rental_deposit_ktp'];
			}

			// 2. Fallback ke setting_id 1
			$setting1 = $db->table('ci_erp_company_settings')->where('setting_id', 1)->get()->getRowArray();
			if ($setting1 && isset($setting1['rental_deposit_ktp']) && $setting1['rental_deposit_ktp'] !== null) {
				return (int)$setting1['rental_deposit_ktp'];
			}
		} catch (\Throwable $e) {
			log_message('error', 'get_rental_deposit_ktp error: ' . $e->getMessage());
		}

		return 2500000;
	}
}

if (!function_exists('get_rental_deposit_standar')) {
	/**
	 * Mengambil nominal uang deposit skema standar (deposit + 2 dokumen) dari ci_erp_company_settings.
	 * Default fallback: 700000.
	 */
	function get_rental_deposit_standar($company_id = null): int
	{
		try {
			$db = \Config\Database::connect();
			if (!$company_id) {
				$session = \Config\Services::session();
				$usession = $session ? $session->get('sup_username') : null;
				if ($usession && isset($usession['sup_user_id'])) {
					$user = $db->table('ci_erp_users')->where('user_id', $usession['sup_user_id'])->get()->getRowArray();
					$company_id = ($user && $user['user_type'] === 'staff') ? (int)$user['company_id'] : (int)$usession['sup_user_id'];
				} else {
					$company_id = 2; // Default main company ID
				}
			}

			// 1. Cek berdasarkan company_id
			$setting = $db->table('ci_erp_company_settings')->where('company_id', $company_id)->get()->getRowArray();
			if ($setting && isset($setting['rental_deposit_standar']) && $setting['rental_deposit_standar'] !== null) {
				return (int)$setting['rental_deposit_standar'];
			}

			// 2. Fallback ke setting_id 1
			$setting1 = $db->table('ci_erp_company_settings')->where('setting_id', 1)->get()->getRowArray();
			if ($setting1 && isset($setting1['rental_deposit_standar']) && $setting1['rental_deposit_standar'] !== null) {
				return (int)$setting1['rental_deposit_standar'];
			}
		} catch (\Throwable $e) {
			log_message('error', 'get_rental_deposit_standar error: ' . $e->getMessage());
		}

		return 700000;
	}
}
