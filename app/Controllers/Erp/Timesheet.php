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
 * @copyright  Copyright � timehrm.com All Rights Reserved
 */

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\I18n\Time;

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\ShiftModel;
use App\Models\TimesheetModel;
use App\Models\StaffdetailsModel;
use App\Models\OvertimerequestModel;
use App\Models\ContractModel;

class Timesheet extends BaseController
{

	public function timesheet_dashboard()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			return redirect()->to(site_url('erp/desk'));
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.dashboard_employees') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'employees';
		$data['breadcrumbs'] = lang('Dashboard.dashboard_employees');

		$data['subview'] = view('erp/timesheet/timesheet_dashboard', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function attendance()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company') {
			if (!in_array('attendance', staff_role_resource()) && !in_array('timesheet', staff_role_resource()) && !in_array('upattendance1', staff_role_resource()) && !in_array('monthly_time', staff_role_resource()) && !in_array('overtime_req1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.left_attendance') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'timesheet_attendance';
		$data['breadcrumbs'] = lang('Dashboard.left_attendance');

		// Ambil list staff sesuai hak akses
		if ($user_info['user_type'] == 'staff') {
			$role_res = staff_role_resource();
			if (in_array('all_employee_monthly_report', $role_res)) {
				$staff_list = $UsersModel
					->where('company_id', $user_info['company_id'])
					->where('user_type', 'staff')
					->where('is_active', 1)
					->findAll();
			} else {
				$staff_list = $UsersModel
					->where('user_id', $usession['sup_user_id'])
					->where('is_active', 1)
					->findAll();
			}
		} else {
			$staff_list = $UsersModel
				->where('company_id', $usession['sup_user_id'])
				->where('user_type', 'staff')
				->where('is_active', 1)
				->findAll();
		}

		$db = \Config\Database::connect();
		$current_month = date('m');
		$current_year = date('Y');
		$today_day = date('j');

		// Hitung target hari kerja (Senin - Jumat) di bulan berjalan s.d. hari ini
		$target_days = 0;
		for ($d = 1; $d <= $today_day; $d++) {
			$time = mktime(0, 0, 0, (int)$current_month, $d, (int)$current_year);
			$day_of_week = date('N', $time);
			if ($day_of_week >= 1 && $day_of_week <= 5) {
				$target_days++;
			}
		}
		if ($target_days == 0) {
			$target_days = 1;
		}

		$staff_attendances = [];
		foreach ($staff_list as $staff) {
			// Hitung hari hadir (clock_in terisi)
			$done = (int)($db->table('ci_timesheet')
				->where('employee_id', $staff['user_id'])
				->where('MONTH(attendance_date)', $current_month)
				->where('YEAR(attendance_date)', $current_year)
				->where('clock_in !=', '')
				->where('clock_in IS NOT NULL')
				->countAllResults());

			$pct = ($target_days > 0) ? min(100, round(($done / $target_days) * 100)) : 0;

			// Ambil nama departemen karyawan
			$dept = $db->table('ci_erp_users_details')
				->select('ci_departments.department_name')
				->join('ci_departments', 'ci_departments.department_id = ci_erp_users_details.department_id', 'left')
				->where('ci_erp_users_details.user_id', $staff['user_id'])
				->get()
				->getRowArray();
			$dept_name = $dept['department_name'] ?? '';

			$staff_attendances[] = [
				'user_id' => $staff['user_id'],
				'name'    => trim($staff['first_name'] . ' ' . $staff['last_name']),
				'photo'   => $staff['profile_photo'] ?? '',
				'done'    => $done,
				'target'  => $target_days,
				'percent' => $pct,
				'department' => $dept_name,
			];
		}

		// Urutkan dari persentase terbesar ke terkecil (agar tau staff siapa yang absensinya bagus)
		usort($staff_attendances, function($a, $b) {
			if ($b['percent'] === $a['percent']) {
				return strcasecmp($a['name'], $b['name']);
			}
			return $b['percent'] <=> $a['percent'];
		});

		$data['staff_attendances'] = $staff_attendances;

		// Ambil departemen user login untuk default dropdown
		$user_dept = $db->table('ci_erp_users_details')
			->select('ci_departments.department_name')
			->join('ci_departments', 'ci_departments.department_id = ci_erp_users_details.department_id', 'left')
			->where('ci_erp_users_details.user_id', $usession['sup_user_id'])
			->get()
			->getRowArray();
		$default_dept = $user_dept['department_name'] ?? '';

		$default_select = 'all';
		if (!empty($default_dept)) {
			if (stripos($default_dept, 'ISKOM') !== false) {
				$default_select = 'ISKOM SARANA NUSANTARA';
			} elseif (stripos($default_dept, 'BUDI LUHUR') !== false) {
				$default_select = 'BUDI LUHUR';
			}
		}
		$data['default_department'] = $default_select;

		$data['subview'] = view('erp/timesheet/timesheet_attendance', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	// ── Quick Clock In/Out dari attendance-list ────────────────────
	public function quick_clock()
	{
		$Return = ['result'=>'','error'=>'','csrf_hash'=>csrf_hash()];
		$session  = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			$Return['error'] = 'Not logged in';
			echo json_encode($Return); exit;
		}
		$UsersModel     = new UsersModel();
		$TimesheetModel = new TimesheetModel();
		$ShiftModel     = new ShiftModel();
		$StaffdetailsModel = new StaffdetailsModel();

		$user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$company_id  = ($user_info['user_type'] === 'company') ? $usession['sup_user_id'] : $user_info['company_id'];

		// Hanya company/admin boleh
		if ($user_info['user_type'] !== 'company' && !in_array('upattendance1', staff_role_resource())) {
			$Return['error'] = 'Tidak diizinkan';
			echo json_encode($Return); exit;
		}

		$emp_id  = $this->request->getPost('employee_id');
		$date    = $this->request->getPost('attendance_date');
		$time    = $this->request->getPost('time');   // H:i
		$type    = $this->request->getPost('type');   // in | out
		$datetime = $date . ' ' . $time . ':00';

		if (!$emp_id || !$date || !$time) {
			$Return['error'] = 'Data tidak lengkap';
			echo json_encode($Return); exit;
		}

		// Cek apakah sudah ada record hari itu
		$existing = $TimesheetModel
			->where('company_id', $company_id)
			->where('employee_id', $emp_id)
			->where('attendance_date', $date)
			->first();

		if ($type === 'in') {
			// Hitung telat
			$udetail = $StaffdetailsModel->where('user_id', $emp_id)->first();
			$shift   = $udetail ? $ShiftModel->where('office_shift_id', $udetail['office_shift_id'])->first() : null;
			$day_key = strtolower(date('l', strtotime($date)));
			$in_time = $shift ? ($shift[$day_key . '_in_time'] ?? '00:00:00') : '00:00:00';
			$late = '00:00';
			if ($in_time && $in_time !== '00:00:00') {
				$office_ts = strtotime($date . ' ' . $in_time);
				$in_ts     = strtotime($datetime);
				if ($in_ts > $office_ts) {
					$diff = $in_ts - $office_ts;
					$late = floor($diff/3600).'h '.floor(($diff%3600)/60).'m';
				}
			}
			if ($existing) {
				$TimesheetModel->update($existing['time_attendance_id'], [
					'clock_in'  => $datetime,
					'time_late' => $late,
					'attendance_status' => $late !== '00:00' ? 'Present (Late)' : 'Present',
				]);
			} else {
				$TimesheetModel->insert([
					'company_id'       => $company_id,
					'employee_id'      => $emp_id,
					'attendance_date'  => $date,
					'clock_in'         => $datetime,
					'clock_in_ip_address' => 'manual',
					'time_late'        => $late,
					'attendance_status' => $late !== '00:00' ? 'Present (Late)' : 'Present',
				]);
			}
			$Return['result'] = 'Clock In berhasil disimpan';
		} else {
			// Clock Out
			if ($existing) {
				// Hitung total_work
				$ci_ts = strtotime($existing['clock_in']);
				$co_ts = strtotime($datetime);
				$diff  = max(0, $co_ts - $ci_ts);
				$tw    = floor($diff/3600).':'.str_pad(floor(($diff%3600)/60),2,'0',STR_PAD_LEFT);
				// Hitung pulang awal
				$udetail = $StaffdetailsModel->where('user_id', $emp_id)->first();
				$shift   = $udetail ? $ShiftModel->where('office_shift_id', $udetail['office_shift_id'])->first() : null;
				$day_key = strtolower(date('l', strtotime($date)));
				$out_time = $shift ? ($shift[$day_key . '_out_time'] ?? '00:00:00') : '00:00:00';
				$early = '00:00';
				if ($out_time && $out_time !== '00:00:00') {
					$office_out_ts = strtotime($date . ' ' . $out_time);
					if ($co_ts < $office_out_ts) {
						$ediff = $office_out_ts - $co_ts;
						$early = floor($ediff/3600).'h '.floor(($ediff%3600)/60).'m';
					}
				}
				$TimesheetModel->update($existing['time_attendance_id'], [
					'clock_out'          => $datetime,
					'clock_out_ip_address' => 'manual',
					'total_work'         => $tw,
					'early_leaving'      => $early,
				]);
				auto_check_overtime_from_attendance($emp_id, $date, $existing['clock_in'], $datetime);
				$Return['result'] = 'Clock Out berhasil disimpan';
			} else {
				$Return['error'] = 'Clock In belum ada, tidak bisa Clock Out';
			}
		}
		$Return['csrf_hash'] = csrf_hash();
		echo json_encode($Return); exit;
	}

	public function attendance_view()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		$TimesheetModel = new TimesheetModel();
		$request = \Config\Services::request();
		$ifield_id = udecode($request->uri->getSegment(3));
		$date_info = $request->uri->getSegment(4);
		$attendance_date = udecode($date_info);

		$isegment_val = $TimesheetModel->where('employee_id', $ifield_id)->first();
		$isegment_date = $TimesheetModel->where('attendance_date', $attendance_date)->first();
		if (!$isegment_val || !$isegment_date) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			return redirect()->to(site_url('erp/desk'));
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_hrm_dashboard') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'timesheet_attendance';
		$data['breadcrumbs'] = lang('Dashboard.xin_hrm_dashboard');

		$data['subview'] = view('erp/timesheet/timesheet_attendance_view', $data);
		return view('erp/layout/pre_layout_main', $data); //page load
	}
	public function update_attendance()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company') {
			if (!in_array('attendance', staff_role_resource()) && !in_array('timesheet', staff_role_resource()) && !in_array('upattendance1', staff_role_resource()) && !in_array('monthly_time', staff_role_resource()) && !in_array('overtime_req1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.left_update_attendance') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'timesheet_update';
		$data['breadcrumbs'] = lang('Dashboard.left_update_attendance');

		$data['subview'] = view('erp/timesheet/timesheet_update', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function monthly_timesheet()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company') {
			if (!in_array('attendance', staff_role_resource()) && !in_array('timesheet', staff_role_resource()) && !in_array('upattendance1', staff_role_resource()) && !in_array('monthly_time', staff_role_resource()) && !in_array('overtime_req1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_month_timesheet_title') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'empty';
		$data['breadcrumbs'] = lang('Dashboard.xin_month_timesheet_title');

		$data['subview'] = view('erp/reports/attendance_report', $data);
		return view('erp/layout/pre_layout_main', $data); //page load
	}
	public function monthly_timesheet_filter()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company') {
			if (!in_array('attendance', staff_role_resource()) && !in_array('timesheet', staff_role_resource()) && !in_array('upattendance1', staff_role_resource()) && !in_array('monthly_time', staff_role_resource()) && !in_array('overtime_req1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_month_timesheet_title') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'timesheet_monthly';
		$data['breadcrumbs'] = lang('Dashboard.xin_month_timesheet_title');

		$data['subview'] = view('erp/timesheet/timesheet_monthly', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function timesheet_calendar()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Employees.xin_employee_details') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'employee_details';
		$data['breadcrumbs'] = lang('Employees.xin_employee_details');

		$data['subview'] = view('erp/timesheet/timesheet_calendar', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function overtime_request()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company') {
			if (!in_array('attendance', staff_role_resource()) && !in_array('timesheet', staff_role_resource()) && !in_array('upattendance1', staff_role_resource()) && !in_array('monthly_time', staff_role_resource()) && !in_array('overtime_req1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_overtime_request') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'overtime_request';
		$data['breadcrumbs'] = lang('Dashboard.xin_overtime_request');

		$data['subview'] = view('erp/timesheet/timesheet_overtime_request', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	// record list
	public function attendance_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TimesheetModel = new TimesheetModel();
		$ShiftModel = new ShiftModel();
		$MainModel = new MainModel();
		$StaffdetailsModel = new StaffdetailsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$role_res = staff_role_resource();
			// Hanya admin/HRD dengan role all_employee_monthly_report yang bisa lihat semua
			if (in_array('all_employee_monthly_report', $role_res)) {
				$get_data = $UsersModel
					->where('company_id', $user_info['company_id'])
					->where('user_type', 'staff')
					->where('is_active', 1)
					->findAll();
			} else {
				// Staff biasa hanya lihat absensi dirinya sendiri
				$get_data = $UsersModel
					->where('user_id', $usession['sup_user_id'])
					->where('is_active', 1)
					->findAll();
			}
		} elseif ($user_info['user_type'] == 'super_user') {
			$get_data = $UsersModel
				->where('user_type', 'staff')
				->where('is_active', 1)
				->findAll();
		} else {
			$get_data = $UsersModel
				->where('company_id', $usession['sup_user_id'])
				->where('user_type', 'staff')
				->where('is_active', 1)
				->findAll();
		}
		
		// CUSTOM SORT: Urutkan Karyawan yang Hadir hari ini di paling atas
		$today_attendance_date = date('Y-m-d');
		$present_ids = $TimesheetModel->where('attendance_date', $today_attendance_date)->findColumn('employee_id') ?: [];
		
		usort($get_data, function($a, $b) use ($present_ids) {
			$a_is_present = in_array($a['user_id'], $present_ids) ? 1 : 0;
			$b_is_present = in_array($b['user_id'], $present_ids) ? 1 : 0;
			
			if ($a_is_present != $b_is_present) {
				return $b_is_present <=> $a_is_present; // Prioritaskan 1 (Present)
			}
			// Urutan sekunder berdasarkan Nama
			return strcasecmp($a['first_name'], $b['first_name']);
		});

		$data = array();
		$format_time = function($val) {
			if (empty($val) || $val === '00:00' || $val === '00:00:00' || $val === '00:00:00.000' || str_contains($val, '0000-00-00')) {
				return '00:00';
			}
			$ts = strtotime($val);
			if (!$ts) {
				return '00:00';
			}
			return date("h:i a", $ts);
		};
		//$attendance_date = date('Y-m-d');
		foreach ($get_data as $r) {
			// Inisialisasi variabel default di setiap baris
			$view_info = '';
			$edit = '';
			$delete = '';
			$fclock_in = '00:00';
			$fclock_out = '00:00';
			$fbreak_out = '00:00';
			$fbreak_in = '00:00';
			$total_time_l = '00:00';
			$total_time_e = '00:00';
			$total_work = '00:00';
			$status = '';
			$attendance_date = date('Y-m-d'); // Default ke hari ini jika tidak ada data

			//
			$get_day = strtotime($attendance_date);
			$day = date('l', $get_day);
			// get user info
			//$iuser_info = $UsersModel->where('user_id', $r['user_id'])->first();
			$user_detail = $StaffdetailsModel->where('user_id', $r['user_id'])->first();
			// shift info
			$office_shift = $ShiftModel->where('office_shift_id', $user_detail['office_shift_id'])->first();
			if ($office_shift) {

				if ($day == 'Monday') {
					if ($office_shift['monday_in_time'] == '') {
						$in_time = '00:00:00';
						$out_time = '00:00:00';
					} else {
						$in_time = $office_shift['monday_in_time'];
						$out_time = $office_shift['monday_out_time'];
					}
				} else if ($day == 'Tuesday') {
					if ($office_shift['tuesday_in_time'] == '') {
						$in_time = '00:00:00';
						$out_time = '00:00:00';
					} else {
						$in_time = $office_shift['tuesday_in_time'];
						$out_time = $office_shift['tuesday_out_time'];
					}
				} else if ($day == 'Wednesday') {
					if ($office_shift['wednesday_in_time'] == '') {
						$in_time = '00:00:00';
						$out_time = '00:00:00';
					} else {
						$in_time = $office_shift['wednesday_in_time'];
						$out_time = $office_shift['wednesday_out_time'];
					}
				} else if ($day == 'Thursday') {
					if ($office_shift['thursday_in_time'] == '') {
						$in_time = '00:00:00';
						$out_time = '00:00:00';
					} else {
						$in_time = $office_shift['thursday_in_time'];
						$out_time = $office_shift['thursday_out_time'];
					}
				} else if ($day == 'Friday') {
					if ($office_shift['friday_in_time'] == '') {
						$in_time = '00:00:00';
						$out_time = '00:00:00';
					} else {
						$in_time = $office_shift['friday_in_time'];
						$out_time = $office_shift['friday_out_time'];
					}
				} else if ($day == 'Saturday') {
					if ($office_shift['saturday_in_time'] == '') {
						$in_time = '00:00:00';
						$out_time = '00:00:00';
					} else {
						$in_time = $office_shift['saturday_in_time'];
						$out_time = $office_shift['saturday_out_time'];
					}
				} else if ($day == 'Sunday') {
					if ($office_shift['sunday_in_time'] == '') {
						$in_time = '00:00:00';
						$out_time = '00:00:00';
					} else {
						$in_time = $office_shift['sunday_in_time'];
						$out_time = $office_shift['sunday_out_time'];
					}
				}
			} else {
				$in_time = '00:00:00';
				$out_time = '00:00:00';
			}
			// check clock_in
			$check_in_row = $MainModel->attendance_first_in_check($r['user_id'], $attendance_date);
			if ($check_in_row > 0) {
				// for clock-in
				$attendance = $TimesheetModel->where('employee_id', $r['user_id'])->where('attendance_date', $attendance_date)->first();
				if ($attendance) {
					// clock in time
					$fclock_in = $format_time($attendance['clock_in']);
					//time diff > total time late
					if (!empty($attendance['clock_in']) && $attendance['clock_in'] !== '00:00' && $attendance['clock_in'] !== '00:00:00' && !empty($in_time) && $in_time !== '00:00:00') {
						$office_time_new = strtotime($in_time . ' ' . $attendance_date);
						$clock_in_time_new = strtotime($attendance['clock_in']);
						$ioffice_time_new = date_create($in_time . ' ' . $attendance_date);
						$iclock_in_time = date_create($attendance['clock_in']);
						if ($clock_in_time_new <= $office_time_new) {
							$total_time_l = '00:00';
						} else {
							if ($iclock_in_time && $ioffice_time_new) {
								$interval_late = date_diff($iclock_in_time, $ioffice_time_new);
								$hours_l   = $interval_late->format('%h');
								$minutes_l = $interval_late->format('%i');
								$total_time_l = $hours_l . "h " . $minutes_l . "m";
							} else {
								$total_time_l = '00:00';
							}
						}
					} else {
						$total_time_l = '00:00';
					}
					if ($total_time_l == '') {
						$total_time_l = '00:00';
					}
				}
				// total hours worked
				$total_hrs = $TimesheetModel->where('employee_id', $r['user_id'])->where('attendance_date', $attendance_date)->where('total_work !=', '')->findAll();
				$hrs_old_int1 = 0;
				$Total = '';
				$Trest = '';
				$total_time_rs = '';
				$hrs_old_int_res1 = '';
				foreach ($total_hrs as $hour_work) {
					// total work			
					$timee = $hour_work['total_work'] . ':00';
					$str_time = $timee;

					$str_time = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time);

					sscanf($str_time, "%d:%d:%d", $hours, $minutes, $seconds);

					$hrs_old_seconds = $hours * 3600 + $minutes * 60 + $seconds;

					$hrs_old_int1 += $hrs_old_seconds;

					$Total = gmdate("H:i", $hrs_old_int1);
				}
				if ($Total == '') {
					$total_work = '00:00';
				} else {
					$total_work = $Total;
				}

				// total rest > 
				$total_rest = $TimesheetModel->where('employee_id', $r['user_id'])->where('attendance_date', $attendance_date)->where('total_rest !=', '')->findAll();
				foreach ($total_rest as $rest) {
					// total rest
					$str_time_rs = $rest['total_rest'] . ':00';
					//$str_time_rs =$timee_rs;

					$str_time_rs = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_rs);

					sscanf($str_time_rs, "%d:%d:%d", $hours_rs, $minutes_rs, $seconds_rs);

					$hrs_old_seconds_rs = $hours_rs * 3600 + $minutes_rs * 60 + $seconds_rs;

					$hrs_old_int_res1 = $hrs_old_seconds_rs;

					$total_time_rs = gmdate("H:i", $hrs_old_int_res1);
				}

				// check attendance status
				$status = '<span class="badge badge-light-success">' . $attendance['attendance_status'] . '</span>';
				$fbreak_out = $format_time($attendance['break_out']);
				$fbreak_in = $format_time($attendance['break_in']);
				if ($total_time_rs == '') {
					$Trest = '00:00';
				} else {
					$Trest = $total_time_rs;
				}
				// Tombol View Detail
				$view_info = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Attendance.xin_attendance_details') . '"><a href="' . site_url('erp/attendance-info') . '/' . uencode($r['user_id']) . '/' . uencode($attendance_date) . '" target="_blank"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-eye"></i></button></a></span>';

				// Tombol Edit
				if (in_array('upattendance3', staff_role_resource()) || $user_info['user_type'] == 'company') {
					$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="' . uencode($attendance['time_attendance_id']) . '"><i class="feather icon-edit"></i></button></span>';
				} else {
					$edit = '';
				}
				// Tombol Delete
				if (in_array('upattendance4', staff_role_resource()) || $user_info['user_type'] == 'company') {
					$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($attendance['time_attendance_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
				} else {
					$delete = '';
				}
			} else {
				$fclock_in = '00:00';
				$fbreak_out = '00:00';
				$fbreak_in = '00:00';
				$total_time_l = '00:00';
				$total_work = '00:00';
				$Trest = '00:00';
				$view_info = '';
				$fclock_in_ip = $fclock_in;
				// ||leave check
				$leave_date_chck = $MainModel->leave_date_check($r['user_id'], $attendance_date);
				// ||holiday check
				$holiday_date_check = $MainModel->holiday_date_check($attendance_date);
				if ($office_shift) {
					if ($office_shift['monday_in_time'] == '' && $day == 'Monday') {
						$status = '<span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
					} else if ($office_shift['tuesday_in_time'] == '' && $day == 'Tuesday') {
						$status = '<span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
					} else if ($office_shift['wednesday_in_time'] == '' && $day == 'Wednesday') {
						$status = '<span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
					} else if ($office_shift['thursday_in_time'] == '' && $day == 'Thursday') {
						$status = '<span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
					} else if ($office_shift['friday_in_time'] == '' && $day == 'Friday') {
						$status = '<span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
					} else if ($office_shift['saturday_in_time'] == '' && $day == 'Saturday') {
						$status = '<span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
					} else if ($office_shift['sunday_in_time'] == '' && $day == 'Sunday') {
						$status = '<span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
					} else if ($holiday_date_check['holiday_count'] > 0) { // holiday
						$status = '<span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
					} else if ($leave_date_chck['leave_count'] > 0) { // on leave
						$status = '<span class="badge badge-light-info">' . lang('Leave.left_on_leave') . '</span>';
					} else {
						$status = '<span class="badge badge-light-danger">' . lang('Attendance.attendance_absent') . '</span>';
					}
				} else {
					$status = '<span class="badge badge-light-danger">' . lang('Users.xin_no_shift_assigned') . '</span>';
				}
			}
			// if checkout||| limit-1
			$check_out_row = $MainModel->attendance_first_out_check($r['user_id'], $attendance_date);
			if ($check_out_row > 0) {
				/* early time */
				$early_time = strtotime($out_time . ' ' . $attendance_date);
				// check clock in time
				$first_out = $MainModel->attendance_first_out($r['user_id'], $attendance_date);
				//$first_out = $TimesheetModel->where('employee_id', $r['user_id'])->where('attendance_date', $attendance_date)->orderBy('time_attendance_id', 'DESC')->limit(1)->first();
				if (!empty($first_out) && !empty($first_out[0]->clock_out) && $first_out[0]->clock_out != '00:00:00' && $first_out[0]->clock_out != '00:00') {
					$clock_out = strtotime($first_out[0]->clock_out);
					$fclock_out = $format_time($first_out[0]->clock_out);
					//time diff > // early leaving
					if (!empty($out_time) && $out_time !== '00:00:00') {
						$early_new_time = strtotime($out_time . ' ' . $attendance_date);
						$clock_out_time_new = strtotime($first_out[0]->clock_out);
						$ioffice_time_new = date_create($out_time . ' ' . $attendance_date);
						$iclock_in_time = date_create($first_out[0]->clock_out);
						if ($early_new_time <= $clock_out_time_new) {
							$total_time_e = '00:00';
						} else {
							if ($ioffice_time_new && $iclock_in_time) {
								$interval_lateo = date_diff($ioffice_time_new, $iclock_in_time);
								$hours_e   = $interval_lateo->format('%h');
								$minutes_e = $interval_lateo->format('%i');
								$total_time_e = $hours_e . "h " . $minutes_e . "m";
							} else {
								$total_time_e = '00:00';
							}
						}
					} else {
						$total_time_e = '00:00';
					}
				} else {
					$clock_out2 =  '00:00';
					$total_time_e = '00:00';
					//$overtime2 = '00:00';
				}
			}
			$employee_name = $r['first_name'] . ' ' . $r['last_name'];


			$staff_name = '<div class="d-inline-block align-middle">
				<img src="' . base_url() . '/uploads/users/thumb/' . $r['profile_photo'] . '" alt="user image" class="img-radius align-top m-r-15" style="width:40px;">
				<div class="d-inline-block">
					<h6 class="m-b-0">' . $employee_name . '</h6>
					<p class="m-b-0">' . $r['email'] . '</p>
				</div>
			</div>';
			$links = '
				' . $staff_name . '
				<div class="overlay-edit">
					' . $view_info . $edit . $delete . '
				</div>
			';
			$Trest = '';
			$data[] = array(
				$links,
				$attendance_date,
				$status,
				$fclock_in,
				$fclock_out,
				$fbreak_out,
				$fbreak_in,
				$total_time_l,
				$total_time_e,
				$total_work,
			);
		}

		$output = array(
			//"draw" => $draw,
			"csrf_hash" => csrf_hash(),
			"data" => $data
		);
		$this->output($output);
		exit();
	}
	// record list
	public function update_attendance_list()
	{

		$request = \Config\Services::request();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TimesheetModel = new TimesheetModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$staff_param = $this->request->getGet('user') ?? $this->request->getGet('staff');
		$date_param  = $this->request->getGet('date');
		$start_date  = $this->request->getGet('start_date');
		$end_date    = $this->request->getGet('end_date');
		$search_name = trim((string)($this->request->getGet('search_name') ?? ''));

		if ($user_info['user_type'] == 'staff' && !in_array('all_employee_monthly_report', staff_role_resource())) {
			$builder = $TimesheetModel->where('employee_id', $usession['sup_user_id']);
		} else {
			if (!empty($staff_param) && $staff_param !== 'all') {
				$builder = $TimesheetModel->where('employee_id', $staff_param);
			} else {
				if ($user_info['user_type'] == 'super_user') {
					$builder = $TimesheetModel;
				} else {
					$comp_id = ($user_info['user_type'] == 'staff' ? $user_info['company_id'] : $usession['sup_user_id']);
					$staff_ids_co = array_column(
						$UsersModel->where('company_id', $comp_id)->where('user_type', 'staff')->findAll(),
						'user_id'
					);
					$builder = !empty($staff_ids_co) ? $TimesheetModel->whereIn('employee_id', $staff_ids_co) : null;
				}
			}
		}

		// Pencarian nama karyawan (Task #5960)
		if (!empty($search_name) && $builder) {
			$userSearchBuilder = $UsersModel->groupStart()
				->like('first_name', $search_name)
				->orLike('last_name', $search_name)
				->groupEnd();
			$matched_users = $userSearchBuilder->findAll();
			$matched_ids   = array_column($matched_users, 'user_id');
			if (!empty($matched_ids)) {
				$builder->whereIn('employee_id', $matched_ids);
			} else {
				$builder->where('employee_id', -1); // Tidak ada karyawan yang cocok
			}
		}

		if ($builder) {
			// Filter rentang tanggal atau tanggal tunggal (Task #5960)
			if (!empty($start_date) && !empty($end_date)) {
				$builder->where('attendance_date >=', $start_date)
				        ->where('attendance_date <=', $end_date);
			} elseif (!empty($start_date)) {
				$builder->where('attendance_date >=', $start_date);
			} elseif (!empty($end_date)) {
				$builder->where('attendance_date <=', $end_date);
			} elseif (!empty($date_param)) {
				$builder->where('attendance_date', $date_param);
			}
			$get_data = $builder->orderBy('attendance_date', 'DESC')->orderBy('time_attendance_id', 'DESC')->findAll();
		} else {
			$get_data = [];
		}

		// CUSTOM SORT: Urutkan yang absen hari ini (atau tanggal terpilih) di paling atas
		$target_date = !empty($date_param) ? $date_param : date('Y-m-d');
		usort($get_data, function($a, $b) use ($target_date) {
			$a_clocked = ($a['attendance_date'] == $target_date && !empty($a['clock_in']) && $a['clock_in'] !== '00:00:00' && $a['clock_in'] !== '00:00') ? 1 : 0;
			$b_clocked = ($b['attendance_date'] == $target_date && !empty($b['clock_in']) && $b['clock_in'] !== '00:00:00' && $b['clock_in'] !== '00:00') ? 1 : 0;

			if ($a_clocked !== $b_clocked) {
				return $b_clocked <=> $a_clocked; // 1 (clocked in) first
			}

			// If both clocked in on target date, order by clock_in DESC (most recent clock-in first)
			if ($a_clocked && $b_clocked) {
				$time_cmp = strcmp($b['clock_in'], $a['clock_in']);
				if ($time_cmp !== 0) {
					return $time_cmp;
				}
			}

			// Secondary sort by attendance_date DESC, then time_attendance_id DESC
			$date_cmp = strcmp($b['attendance_date'], $a['attendance_date']);
			if ($date_cmp !== 0) {
				return $date_cmp;
			}
			return ($b['time_attendance_id'] <=> $a['time_attendance_id']);
		});
		$data = array();
		$format_time = function($val) {
			if (empty($val) || $val === '00:00' || $val === '00:00:00' || $val === '00:00:00.000' || str_contains($val, '0000-00-00')) {
				return '00:00';
			}
			$ts = strtotime($val);
			if (!$ts) {
				return '00:00';
			}
			return date("h:i a", $ts);
		};

		// Pre-fetch all employee users at once to eliminate N+1 queries (Task #5962)
		$employee_ids = array_unique(array_filter(array_column($get_data, 'employee_id')));
		$employees_map = [];
		if (!empty($employee_ids)) {
			$emp_users = $UsersModel->whereIn('user_id', $employee_ids)->findAll();
			foreach ($emp_users as $eu) {
				$employees_map[$eu['user_id']] = $eu;
			}
		}

		foreach ($get_data as $r) {
			// Inisialisasi variabel default
			$view_info = '';
			$edit = '';
			$delete = '';
			$status = '';
			$fclckIn = '00:00';
			$fclckOut = '00:00';
			$fbreak_out = '00:00';
			$fbreak_in = '00:00';
			$total_time_l = '00:00';
			$total_time_e = '00:00';
			$total_work = '00:00';

			// Tombol View Detail
			$view_info = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Attendance.xin_attendance_details') . '"><a href="' . site_url('erp/attendance-info') . '/' . uencode($r['employee_id']) . '/' . uencode($r['attendance_date']) . '" target="_blank"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-eye"></i></button></a></span>';

			// Tombol Edit
			if (in_array('upattendance3', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="' . uencode($r['time_attendance_id']) . '"><i class="feather icon-edit"></i></button></span>';
			}
			// Tombol Delete
			if (in_array('upattendance4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['time_attendance_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			}

			// User Info (Employee Column - Optimized from pre-fetched map)
			$iuser = $employees_map[$r['employee_id']] ?? null;
			if ($iuser) {
				$uname = $iuser['first_name'] . ' ' . $iuser['last_name'];
				$profile_photo = $iuser['profile_photo'];
				$email = $iuser['email'];
				$fname = '<div class="d-inline-block align-middle">
					<img src="' . base_url() . '/uploads/users/thumb/' . $profile_photo . '" alt="user image" class="img-radius align-top m-r-15" style="width:40px;">
					<div class="d-inline-block">
						<h6 class="m-b-0">' . $uname . '</h6>
						<p class="m-b-0">' . $email . '</p>
					</div>
				</div>';
			} else {
				$fname = lang('Users.xin_user_data_removed');
			}

			// Format Data Tampilan
			$fclckIn = $format_time($r['clock_in']);
			$fclckOut = $format_time($r['clock_out']);
			$attendance_date_fmt = set_date_format($r['attendance_date']);
			$fbreak_out = $format_time($r['break_out']);
			$fbreak_in = $format_time($r['break_in']);
			$total_work = $r['total_work'] ?: '00:00';
			$total_time_l = $r['time_late'] ?: '00:00';
			$total_time_e = $r['early_leaving'] ?: '00:00';

			$approval_badge = '';
			$rec_status = isset($r['status']) ? (int)$r['status'] : 1;
			if ($rec_status == 0) {
				$approval_badge = '<div class="mt-1"><span class="badge badge-warning text-dark"><i class="feather icon-clock mr-1"></i>Menunggu ACC</span></div>';
			} elseif ($rec_status == 2) {
				$approval_badge = '<div class="mt-1"><span class="badge badge-danger"><i class="feather icon-x mr-1"></i>Ditolak</span></div>';
			} elseif ($rec_status == 1 && !empty($r['keterangan'])) {
				$approval_badge = '<div class="mt-1"><span class="badge badge-light-success"><i class="feather icon-check mr-1"></i>Approved</span></div>';
			}

			$ket_text = '';
			if (!empty($r['keterangan'])) {
				$ket_text = '<div class="mt-1 small text-muted text-wrap" style="max-width: 220px;" title="' . htmlspecialchars($r['keterangan']) . '"><i class="feather icon-file-text mr-1"></i>' . htmlspecialchars(mb_strimwidth($r['keterangan'], 0, 50, '...')) . '</div>';
			}

			$status = '<span class="badge badge-light-success">' . $r['attendance_status'] . '</span>' . $approval_badge . $ket_text;

			$acc_buttons = '';
			if ($user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user') {
				if ($rec_status == 0) {
					$acc_buttons = '
					<span data-toggle="tooltip" data-placement="top" data-state="success" title="ACC / Setujui Absensi">
						<button type="button" class="btn icon-btn btn-sm btn-success waves-effect waves-light btn-acc-attendance" data-id="' . uencode($r['time_attendance_id']) . '" data-action="approve"><i class="feather icon-check"></i></button>
					</span>
					<span data-toggle="tooltip" data-placement="top" data-state="danger" title="Tolak Absensi">
						<button type="button" class="btn icon-btn btn-sm btn-danger waves-effect waves-light btn-acc-attendance" data-id="' . uencode($r['time_attendance_id']) . '" data-action="reject"><i class="feather icon-x"></i></button>
					</span>';
				}
			}

			$links = '
				' . $fname . '
				<div class="overlay-edit">
					' . $view_info . $acc_buttons . $edit . $delete . '
				</div>';

			$data[] = array(
				$links,
				$attendance_date_fmt,
				$status,
				$fclckIn,
				$fclckOut,
				$fbreak_out,
				$fbreak_in,
				$total_time_l,
				$total_time_e,
				$total_work,
			);
		}
		$output = array(
			"csrf_hash" => csrf_hash(),
			"data" => $data
		);
		//  $output['csrf_hash'] = csrf_hash();	
		$this->output($output);
		// echo json_encode($output);
		exit();
	}
	// record list
	public function overtime_request_list()
	{

		$request = \Config\Services::request();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$OvertimerequestModel = new OvertimerequestModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$get_data = $OvertimerequestModel->where('staff_id', $usession['sup_user_id'])->orderBy('time_request_id', 'ASC')->findAll();
		} else {
			$get_data = $OvertimerequestModel->where('company_id', $usession['sup_user_id'])->orderBy('time_request_id', 'ASC')->findAll();
		}
		$data = array();

		// Pre-fetch staff info to eliminate N+1 query (Task #5962)
		$staff_ids = array_unique(array_filter(array_column($get_data, 'staff_id')));
		$staff_map = [];
		if (!empty($staff_ids)) {
			$s_users = $UsersModel->whereIn('user_id', $staff_ids)->findAll();
			foreach ($s_users as $su) {
				$staff_map[$su['user_id']] = $su;
			}
		}

		foreach ($get_data as $r) {

			if (in_array('overtime_req3', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="' . uencode($r['time_request_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('overtime_req4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['time_request_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			//get user info (Optimized from pre-fetched map)
			$iuser = $staff_map[$r['staff_id']] ?? null;
			if ($iuser) {
				$uname = $iuser['first_name'] . ' ' . $iuser['last_name'];
				$fname = '<div class="d-inline-block align-middle">
						<img src="' . base_url() . '/uploads/users/thumb/' . $iuser['profile_photo'] . '" alt="user image" class="img-radius align-top m-r-15" style="width:40px;">
						<div class="d-inline-block">
							<h6 class="m-b-0">' . $uname . '</h6>
							<p class="m-b-0">' . $iuser['email'] . '</p>
						</div>
					</div>';
				$combhr = $edit . $delete;
			} else {
				$combhr = $delete;
				$fname = lang('Users.xin_user_data_removed');
			}
			$clock_in_time = strtotime($r['clock_in']);
			$fclckIn = date("h:i a", $clock_in_time);

			$clock_out_time = strtotime($r['clock_out']);
			$fclckOut = date("h:i a", $clock_out_time);
			$attendance_date = set_date_format($r['request_date']);
			// status
			if ($r['is_approved'] == 0) {
				$status = '<span class="badge badge-light-warning">' . lang('Main.xin_pending') . '</span>';
			} else if ($r['is_approved'] == 1) {
				$status = '<span class="badge badge-light-success">' . lang('Main.xin_accepted') . '</span>';
			} else {
				$status = '<span class="badge badge-light-danger">' . lang('Main.xin_rejected') . '</span>';
			}
			$ifname = '
					' . $fname . '
					<div class="overlay-edit">
						' . $combhr . '
					</div>';
			// nominal lembur — hanya tampil untuk company (admin)
			$nominal = '';
			if ($user_info['user_type'] == 'company') {
				$nominal = $r['overtime_amount'] > 0
					? '<span class="badge badge-light-primary">Rp ' . number_format((int)$r['overtime_amount'], 0, ',', '.') . '</span>'
					: '<span class="text-muted">-</span>';
			}
			$row = [$ifname, $attendance_date, $fclckIn, $fclckOut, $r['total_hours']];
			if ($user_info['user_type'] == 'company') {
				$row[] = $nominal;
			}
			$row[] = $status;
			$data[] = $row;
		}
		$output = array(
			"csrf_hash" => csrf_hash(),
			"data" => $data
		);
		//  $output['csrf_hash'] = csrf_hash();	
		$this->output($output);
		// echo json_encode($output);
		exit();
	}
	// |||add record|||
	public function add_attendance()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();

			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$is_staff = ($user_info && $user_info['user_type'] == 'staff');

			// set rules
			// Catatan: clock_in_m SENGAJA tidak diwajibkan lagi — staff/admin boleh input
			// sebagian jam saja (misal cuma Break Out/Break In, atau cuma Out Time).
			$rules = [
				'attendance_date_m' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_attendance_date_field_error')
					]
				],
			];

			if (!$is_staff) {
				$rules['employee_id'] = [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_employee_id_field_error')
					]
				];
			} else {
				$rules['keterangan'] = [
					'rules'  => 'required',
					'errors' => [
						'required' => 'Keterangan pengajuan absensi manual wajib diisi.'
					]
				];
			}

			if (!$this->validate($rules)) {
				$ruleErrors = [
					"employee_id" => $validation->getError('employee_id'),
					"attendance_date_m" => $validation->getError('attendance_date_m'),
					"keterangan" => $validation->getError('keterangan'),
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$attendance_date = $this->request->getPost('attendance_date_m', FILTER_SANITIZE_STRING);
				$clock_in = $this->request->getPost('clock_in_m', FILTER_SANITIZE_STRING);
				$clock_out = $this->request->getPost('clock_out_m', FILTER_SANITIZE_STRING);
				$break_out = $this->request->getPost('break_out_m', FILTER_SANITIZE_STRING);
				$break_in = $this->request->getPost('break_in_m', FILTER_SANITIZE_STRING);
				$keterangan = $this->request->getPost('keterangan', FILTER_SANITIZE_STRING) ?: null;

				if ($is_staff) {
					$company_id = $user_info['company_id'];
					$employee_id = $usession['sup_user_id'];
					$status = 0; // pending super admin approval
				} else {
					$company_id = $usession['sup_user_id'];
					$employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
					$status = 1; // approved langsung oleh admin
				}
				// clock_in_m opsional — kalau kosong, clock_in2 dikosongkan juga (bukan "YYYY-MM-DD :00").
				$clock_in2 = !empty($clock_in) ? $attendance_date . ' ' . $clock_in . ':00' : '';
				if (!empty($clock_out)) {
					$clock_out2 = $attendance_date . ' ' . $clock_out . ':00';

					if (!empty($clock_in2)) {
						$total_work_cin = date_create($clock_in2);
						$total_work_cout = date_create($clock_out2);
						$interval_cin = date_diff($total_work_cin, $total_work_cout);
						$hours_in   = $interval_cin->format('%h');
						$minutes_in = $interval_cin->format('%i');
						$total_work = $hours_in . ":" . $minutes_in;
					} else {
						// Tidak ada jam masuk — total jam kerja tidak bisa dihitung.
						$total_work = '00:00';
					}
				} else {
					$clock_out2 = '';
					$total_work = '00:00';
				}

				$break_out2 = !empty($break_out) ? $attendance_date . ' ' . $break_out . ':00' : '';
				$break_in2 = !empty($break_in) ? $attendance_date . ' ' . $break_in . ':00' : '';
				$total_rest = '00:00';
				if (!empty($break_out) && !empty($break_in)) {
					$tb_out = date_create($break_out2);
					$tb_in = date_create($break_in2);
					$interval_rest = date_diff($tb_out, $tb_in);
					$hours_rs = $interval_rest->format('%h');
					$minutes_rs = $interval_rest->format('%i');
					$total_rest = $hours_rs . ":" . $minutes_rs;
				}

				$StaffdetailsModel = new \App\Models\StaffdetailsModel();
				$ShiftModel = new \App\Models\ShiftModel();
				$udetail = $StaffdetailsModel->where('user_id', $employee_id)->first();
				$shift = $udetail ? $ShiftModel->where('office_shift_id', $udetail['office_shift_id'])->first() : null;
				$day_key = strtolower(date('l', strtotime($attendance_date)));
				
				$late = '00:00';
				if ($shift && !empty($clock_in2)) {
					$in_time = $shift[$day_key . '_in_time'] ?? null;
					if ($in_time && $in_time !== '00:00:00') {
						$office_ts = strtotime($attendance_date . ' ' . $in_time);
						$in_ts     = strtotime($clock_in2);
						if ($in_ts > $office_ts) {
							$diff = $in_ts - $office_ts;
							$late = floor($diff/3600).'h '.floor(($diff%3600)/60).'m';
						}
					}
				}

				$early = '00:00';
				$overtime = '00:00';
				if ($shift && !empty($clock_out)) {
					$out_time = $shift[$day_key . '_out_time'] ?? null;
					if ($out_time && $out_time !== '00:00:00') {
						$office_ts = strtotime($attendance_date . ' ' . $out_time);
						$out_ts    = strtotime($clock_out2);
						if ($out_ts < $office_ts) {
							$diff = $office_ts - $out_ts;
							$early = floor($diff/3600).'h '.floor(($diff%3600)/60).'m';
						} elseif ($out_ts > $office_ts) {
							$diff = $out_ts - $office_ts;
							$overtime = floor($diff/3600).'h '.floor(($diff%3600)/60).'m';
						}
					}
				}

				$data = [
					'company_id' => $company_id,
					'employee_id'  => $employee_id,
					'attendance_date'  => $attendance_date,
					'clock_in'  => $clock_in2,
					'clock_in_ip_address' => 1,
					'clock_out'  => $clock_out2,
					'clock_out_ip_address'  => 1,
					'clock_in_out'  => 0,
					'clock_in_latitude' => 1,
					'clock_in_longitude'  => 1,
					'clock_out_latitude'  => 1,
					'clock_out_longitude'  => 1,
					'time_late'  => $late,
					'early_leaving'  => $early,
					'overtime' => $overtime,
					'total_work'  => $total_work,
					'break_out' => $break_out2,
					'break_in'  => $break_in2,
					'total_rest'  => $total_rest,
					'attendance_status'  => $late !== '00:00' ? 'Present (Late)' : 'Present',
					'keterangan' => $keterangan,
					'status' => $status,
				];
				if ($status == 1) {
					$data['approved_by'] = $usession['sup_user_id'];
					$data['approved_at'] = date('Y-m-d H:i:s');
				}
				$TimesheetModel = new TimesheetModel();

				// Kalau employee ini sudah pernah punya baris absensi (manual atau fingerprint)
				// untuk tanggal yang sama, UPDATE baris itu dengan input TERBARU — bukan bikin
				// baris duplikat. Kalau baris lama sudah di-ACC admin (status=1), $status di atas
				// tetap dihitung ulang (0 lagi untuk staff, 1 untuk admin), jadi koreksi dari staff
				// otomatis balik ke pending dan perlu di-ACC ulang oleh admin.
				$existing = $TimesheetModel
					->where('company_id', $company_id)
					->where('employee_id', $employee_id)
					->where('attendance_date', $attendance_date)
					->orderBy('time_attendance_id', 'DESC')
					->first();

				$isUpdate = !empty($existing);
				if ($isUpdate) {
					if ($status == 0) {
						// Balik ke pending — approval lama sudah tidak relevan lagi.
						$data['approved_by'] = null;
						$data['approved_at'] = null;
					}
					$result = $TimesheetModel->update($existing['time_attendance_id'], $data);
				} else {
					$result = $TimesheetModel->insert($data);
				}

				if ($result == TRUE && !empty($clock_out2) && !empty($clock_in2) && $status == 1) {
					auto_check_overtime_from_attendance($employee_id, $attendance_date, $clock_in2, $clock_out2);
				}
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					if ($is_staff) {
						$Return['result'] = $isUpdate
							? 'Pengajuan absensi manual berhasil diperbarui (menggantikan input sebelumnya). Menunggu persetujuan (ACC) Super Admin.'
							: 'Pengajuan absensi manual berhasil dikirim. Menunggu persetujuan (ACC) Super Admin.';
						log_user_action($isUpdate ? 'Update Manual Attendance' : 'Submit Manual Attendance', 'ci_timesheet', null, 'Staff ID: ' . $employee_id . ' ' . ($isUpdate ? 'memperbarui' : 'mengajukan') . ' absensi manual');
					} else {
						$Return['result'] = lang('Success.ci_attendance_added_msg');
						// --- TRACKER ---
						log_user_action($isUpdate ? 'Update Manual Attendance' : 'Add Manual Attendance', 'ci_timesheet', null, ($isUpdate ? 'Memperbarui' : 'Menambahkan') . ' absensi manual untuk staff ID: ' . $employee_id);
					}
				} else {
					$Return['error'] = lang('Main.xin_error_msg') . ' Error';
				}
				$this->output($Return);
				exit;
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// |||add record|||
	public function add_overtime()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'attendance_date_m' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_attendance_date_field_error')
					]
				],
				'clock_in_m' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_clock_in_field_error')
					]
				],
				'clock_out_m' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_clock_out_field_error')
					]
				],
				'reason' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];

			if (!$this->validate($rules)) {
				$ruleErrors = [
					"attendance_date_m" => $validation->getError('attendance_date_m'),
					"clock_in_m" => $validation->getError('clock_in_m'),
					"clock_out_m" => $validation->getError('clock_out_m'),
					"reason" => $validation->getError('reason')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$attendance_date = $this->request->getPost('attendance_date_m', FILTER_SANITIZE_STRING);
				$clock_in = $this->request->getPost('clock_in_m', FILTER_SANITIZE_STRING);
				$clock_out = $this->request->getPost('clock_out_m', FILTER_SANITIZE_STRING);
				$reason = $this->request->getPost('reason', FILTER_SANITIZE_STRING);

				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
					$employee_id = $usession['sup_user_id'];
				} else {
					$company_id = $usession['sup_user_id'];
					$employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
				}
				$clock_in2 = $attendance_date . ' ' . $clock_in . ':00';
				$clock_out2 = $attendance_date . ' ' . $clock_out . ':00';

				$total_work_cin = date_create($clock_in2);
				$total_work_cout = date_create($clock_out2);
				$interval_cin = date_diff($total_work_cin, $total_work_cout);
				$hours_in   = $interval_cin->format('%h');
				$minutes_in = $interval_cin->format('%i');
				$total_work = $hours_in . ":" . $minutes_in;

				$overtime_amount = (int) str_replace(['.', ','], ['', ''], $this->request->getPost('overtime_amount', FILTER_SANITIZE_STRING) ?? '0');

				$data = [
					'company_id' => $company_id,
					'staff_id'  => $employee_id,
					'request_date'  => $attendance_date,
					'clock_in'  => $clock_in2,
					'request_month' => date('Y-m', strtotime($attendance_date)),
					'clock_out'  => $clock_out2,
					'total_hours'  => $total_work,
					'overtime_amount' => $overtime_amount,
					'request_reason'  => $reason,
					'is_approved'  => 0,
					'created_at'  => date('d-m-Y h:i:s')
				];
				$OvertimerequestModel = new OvertimerequestModel();
				$result = $OvertimerequestModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_overtime_added_msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg') . ' Error';
				}
				$this->output($Return);
				exit;
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// |||edit record|||
	public function update_attendance_record()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'attendance_date_m' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_attendance_date_field_error')
					]
				],
				'clock_in_m' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_clock_in_field_error')
					]
				],
			];

			if (!$this->validate($rules)) {
				$ruleErrors = [
					"attendance_date_m" => $validation->getError('attendance_date_m'),
					"clock_in_m" => $validation->getError('clock_in_m')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$attendance_date = $this->request->getPost('attendance_date_m', FILTER_SANITIZE_STRING);
				$clock_in = $this->request->getPost('clock_in_m', FILTER_SANITIZE_STRING);
				$clock_out = $this->request->getPost('clock_out_m', FILTER_SANITIZE_STRING);
				$break_out = $this->request->getPost('break_out_m', FILTER_SANITIZE_STRING);
				$break_in = $this->request->getPost('break_in_m', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
					$employee_id = $usession['sup_user_id'];
				} else {
					$company_id = $usession['sup_user_id'];
					$employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
				}
				$clock_in2 = $attendance_date . ' ' . $clock_in . ':00';
				if(!empty($clock_out)) {
					$clock_out2 = $attendance_date . ' ' . $clock_out . ':00';
	
					$total_work_cin = date_create($clock_in2);
					$total_work_cout = date_create($clock_out2);
					$interval_cin = date_diff($total_work_cin, $total_work_cout);
					$hours_in   = $interval_cin->format('%h');
					$minutes_in = $interval_cin->format('%i');
					$total_work = $hours_in . ":" . $minutes_in;
				} else {
					$clock_out2 = '';
					$total_work = '00:00';
				}

				$break_out2 = !empty($break_out) ? $attendance_date . ' ' . $break_out . ':00' : '';
				$break_in2 = !empty($break_in) ? $attendance_date . ' ' . $break_in . ':00' : '';
				$total_rest = '00:00';
				if (!empty($break_out) && !empty($break_in)) {
					$tb_out = date_create($break_out2);
					$tb_in = date_create($break_in2);
					$interval_rest = date_diff($tb_out, $tb_in);
					$hours_rs = $interval_rest->format('%h');
					$minutes_rs = $interval_rest->format('%i');
					$total_rest = $hours_rs . ":" . $minutes_rs;
				}

				$StaffdetailsModel = new \App\Models\StaffdetailsModel();
				$ShiftModel = new \App\Models\ShiftModel();
				$udetail = $StaffdetailsModel->where('user_id', $employee_id)->first();
				$shift = $udetail ? $ShiftModel->where('office_shift_id', $udetail['office_shift_id'])->first() : null;
				$day_key = strtolower(date('l', strtotime($attendance_date)));
				
				$late = '00:00';
				if ($shift) {
					$in_time = $shift[$day_key . '_in_time'] ?? null;
					if ($in_time && $in_time !== '00:00:00') {
						$office_ts = strtotime($attendance_date . ' ' . $in_time);
						$in_ts     = strtotime($clock_in2);
						if ($in_ts > $office_ts) {
							$diff = $in_ts - $office_ts;
							$late = floor($diff/3600).'h '.floor(($diff%3600)/60).'m';
						}
					}
				}

				$early = '00:00';
				$overtime = '00:00';
				if ($shift && !empty($clock_out)) {
					$out_time = $shift[$day_key . '_out_time'] ?? null;
					if ($out_time && $out_time !== '00:00:00') {
						$office_ts = strtotime($attendance_date . ' ' . $out_time);
						$out_ts    = strtotime($clock_out2);
						if ($out_ts < $office_ts) {
							$diff = $office_ts - $out_ts;
							$early = floor($diff/3600).'h '.floor(($diff%3600)/60).'m';
						} elseif ($out_ts > $office_ts) {
							$diff = $out_ts - $office_ts;
							$overtime = floor($diff/3600).'h '.floor(($diff%3600)/60).'m';
						}
					}
				}

				$keterangan = $this->request->getPost('keterangan', FILTER_SANITIZE_STRING) ?: null;

				$data = [
					'company_id' => $company_id,
					'employee_id'  => $employee_id,
					'attendance_date'  => $attendance_date,
					'clock_in'  => $clock_in2,
					'clock_out'  => $clock_out2,
					'break_out' => $break_out2,
					'break_in'  => $break_in2,
					'total_rest'  => $total_rest,
					'time_late'  => $late,
					'early_leaving'  => $early,
					'overtime' => $overtime,
					'total_work'  => $total_work,
					'attendance_status'  => $late !== '00:00' ? 'Present (Late)' : 'Present',
					'keterangan' => $keterangan,
				];

				if ($user_info['user_type'] != 'staff') {
					$approval_status = $this->request->getPost('status', FILTER_SANITIZE_STRING);
					if ($approval_status !== null && in_array($approval_status, ['0', '1', '2'])) {
						$data['status'] = (int)$approval_status;
						if ($data['status'] == 1) {
							$data['approved_by'] = $usession['sup_user_id'];
							$data['approved_at'] = date('Y-m-d H:i:s');
						}
					}
				}

				$TimesheetModel = new TimesheetModel();
				$result = $TimesheetModel->update($id, $data);
				if ($result == TRUE && !empty($clock_out2) && (!isset($data['status']) || $data['status'] == 1)) {
					auto_check_overtime_from_attendance($employee_id, $attendance_date, $clock_in2, $clock_out2);
				}
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_attendance_updated_msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg') . ' Error';
				}
				$this->output($Return);
				exit;
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// Approve or Reject Manual Attendance
	public function approve_attendance()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$UsersModel = new UsersModel();
		$TimesheetModel = new TimesheetModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		if (!$user_info || ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'super_user')) {
			$Return = array('result' => '', 'error' => 'Akses ditolak. Hanya Super Admin / Perusahaan yang dapat menyetujui absensi.', 'csrf_hash' => csrf_hash());
			$this->output($Return);
			exit;
		}

		$raw_id = $this->request->getPost('id', FILTER_SANITIZE_STRING);
		$action = $this->request->getPost('action', FILTER_SANITIZE_STRING);
		$id = udecode($raw_id);
		if (!$id || !is_numeric($id)) {
			$id = $raw_id;
		}

		$record = $TimesheetModel->where('time_attendance_id', $id)->first();
		if (!$record) {
			$Return = array('result' => '', 'error' => 'Data absensi tidak ditemukan.', 'csrf_hash' => csrf_hash());
			$this->output($Return);
			exit;
		}

		$status = ($action === 'approve') ? 1 : 2;
		$update_data = [
			'status' => $status,
			'approved_by' => $usession['sup_user_id'],
			'approved_at' => date('Y-m-d H:i:s'),
		];

		$result = $TimesheetModel->update($id, $update_data);
		if ($result) {
			if ($status == 1 && !empty($record['clock_out'])) {
				auto_check_overtime_from_attendance($record['employee_id'], $record['attendance_date'], $record['clock_in'], $record['clock_out']);
			}
			$msg = ($status == 1) ? 'Absensi manual berhasil disetujui (ACC).' : 'Absensi manual telah ditolak.';
			log_user_action('Approve Attendance', 'ci_timesheet', $id, $msg . ' (ID: ' . $id . ')');
			$Return = array('result' => $msg, 'error' => '', 'csrf_hash' => csrf_hash());
		} else {
			$Return = array('result' => '', 'error' => 'Gagal memperbarui status absensi.', 'csrf_hash' => csrf_hash());
		}
		$this->output($Return);
		exit;
	}
	// |||edit record|||
	public function update_overtime_record()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'attendance_date_m' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_attendance_date_field_error')
					]
				],
				'clock_in_m' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_clock_in_field_error')
					]
				],
				'clock_out_m' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_clock_out_field_error')
					]
				],
				'reason' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];

			if (!$this->validate($rules)) {
				$ruleErrors = [
					"attendance_date_m" => $validation->getError('attendance_date_m'),
					"clock_in_m" => $validation->getError('clock_in_m'),
					"clock_out_m" => $validation->getError('clock_out_m'),
					"reason" => $validation->getError('reason')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$attendance_date = $this->request->getPost('attendance_date_m', FILTER_SANITIZE_STRING);
				$clock_in = $this->request->getPost('clock_in_m', FILTER_SANITIZE_STRING);
				$clock_out = $this->request->getPost('clock_out_m', FILTER_SANITIZE_STRING);
				$reason = $this->request->getPost('reason', FILTER_SANITIZE_STRING);
				$status = $this->request->getPost('status', FILTER_SANITIZE_STRING);
				$overtime_amount = (int) str_replace(['.', ','], ['', ''], $this->request->getPost('overtime_amount', FILTER_SANITIZE_STRING) ?? '0');
				if ((int)$status === 1 && $overtime_amount <= 0) {
					$overtime_amount = 80000;
				}
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
					$employee_id = $usession['sup_user_id'];
				} else {
					$company_id = $usession['sup_user_id'];
					$employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
				}
				$clock_in2 = $attendance_date . ' ' . $clock_in . ':00';
				$clock_out2 = $attendance_date . ' ' . $clock_out . ':00';

				$total_work_cin = date_create($clock_in2);
				$total_work_cout = date_create($clock_out2);
				$interval_cin = date_diff($total_work_cin, $total_work_cout);
				$hours_in   = $interval_cin->format('%h');
				$minutes_in = $interval_cin->format('%i');
				$total_work = $hours_in . ":" . $minutes_in;
				$data = [
					'company_id' => $company_id,
					'staff_id'  => $employee_id,
					'request_date'  => $attendance_date,
					'request_month' => date('Y-m', strtotime($attendance_date)),
					'clock_in'  => $clock_in2,
					'clock_out'  => $clock_out2,
					'total_hours'  => $total_work,
					'overtime_amount' => $overtime_amount,
					'request_reason'  => $reason,
					'is_approved'  => $status
				];
				$OvertimerequestModel = new OvertimerequestModel();
				$result = $OvertimerequestModel->update($id, $data);
				// ---------------------------------------------------------------
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_overtime_updated_msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg') . ' Error';
				}
				$this->output($Return);
				exit;
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// read record
	public function update_attendance_add()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$id = $request->getGet('field_id');
		$data = [
			'field_id' => $id,
		];
		if ($session->has('sup_username')) {
			return view('erp/timesheet/dialog_attendance', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_overtime_request()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$id = $request->getGet('field_id');
		$data = [
			'field_id' => $id,
		];
		if ($session->has('sup_username')) {
			return view('erp/timesheet/dialog_overtime_request', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// delete record
	public function delete_overtime()
	{

		if ($this->request->getPost('type') == 'delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$OvertimerequestModel = new OvertimerequestModel();
			$overtime_info = $OvertimerequestModel->where('time_request_id', $id)->first();
			$result = $OvertimerequestModel->where('time_request_id', $id)->delete($id);
			if ($result == TRUE) {
				if ($overtime_info) {
					$ContractModel = new ContractModel();
					$allowance_title = 'Uang Lembur (' . $overtime_info['request_date'] . ')';
					$ContractModel->where('user_id', $overtime_info['staff_id'])
						->where('salay_type', 'allowances')
						->where('option_title', $allowance_title)
						->delete();
				}
				$Return['result'] = lang('Success.ci_overtime_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	public function staff_working_status_chart()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TimesheetModel = new TimesheetModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$current_date = date('Y-m-d');
		if ($user_info['user_type'] == 'staff') {
			$total_staff = $UsersModel->where('company_id', $user_info['company_id'])->where('user_type', 'staff')->countAllResults();
			$working = $TimesheetModel->where('company_id', $user_info['company_id'])->where('attendance_date', $current_date)->countAllResults();
		} else {
			$total_staff = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type', 'staff')->countAllResults();
			$working = $TimesheetModel->where('company_id', $usession['sup_user_id'])->where('attendance_date', $current_date)->countAllResults();
		}
		/* Define return | here result is used to return user data and error for error message */
		$Return = array('absent' => '', 'working' => '', 'absent_label' => '', 'working_label' => '');

		// get actual data
		//$employee_w = $working / $total_staff * 100;
		// absent
		$abs = $total_staff - $working;
		//$employee_ab = $abs / $total * 100;
		$Return['absent'] = $abs;
		$Return['absent_label'] = lang('xin_absent');
		$Return['total'] = $total_staff;
		$Return['total_label'] = lang('Employees');
		// working
		$Return['working_label'] = lang('xin_emp_working');
		$Return['working'] = $working;
		$this->output($Return);
		exit;
	}
	// delete record
	public function delete_attendance()
	{

		if ($this->request->getPost('type') == 'delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$TimesheetModel = new TimesheetModel();
			$result = $TimesheetModel->where('time_attendance_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_attendance_deleted_msg');
				// --- TRACKER ---
				log_user_action('Delete Attendance', 'ci_timesheet', $id, 'Menghapus data absensi.');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// set clock in - clock out > attendance
	public function set_clocking()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('type') === 'set_clocking') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$company_id = $user_info['company_id'];
			$employee_id = $usession['sup_user_id'];

			$clock_state = $this->request->getPost('clock_state', FILTER_SANITIZE_STRING);
			$latitude = $this->request->getPost('latitude', FILTER_SANITIZE_STRING);
			$longitude = $this->request->getPost('longitude', FILTER_SANITIZE_STRING);
			$time_id = $this->request->getPost('time_id', FILTER_SANITIZE_STRING);
			$ip_address = $request->getIPAddress();
			//time|today
			$nowtime = date("Y-m-d H:i:s");
			$today_date = date('Y-m-d');
			// set rules
			if ($clock_state == 'clock_in') {
				$check_user_attendance = check_user_attendance();
				if ($check_user_attendance < 1) {
					$total_rest = '';
				} else {
					$check_user_attendance_value = check_user_attendance_value();
					$cout = date_create($check_user_attendance_value[0]->clock_out);
					$cin = date_create($nowtime);

					$interval_cin = date_diff($cin, $cout);
					$hours_in   = $interval_cin->format('%h');
					$minutes_in = $interval_cin->format('%i');
					$total_rest = $hours_in . ":" . $minutes_in;
				}
				$data = [
					'company_id' => $company_id,
					'employee_id'  => $employee_id,
					'attendance_date'  => $today_date,
					'clock_in'  => $nowtime,
					'clock_in_ip_address' => $ip_address,
					'clock_out'  => '',
					'clock_out_ip_address'  => 1,
					'clock_in_out'  => 0,
					'clock_in_latitude' => $latitude,
					'clock_in_longitude'  => $longitude,
					'clock_out_latitude'  => 1,
					'clock_out_longitude'  => 1,
					'time_late'  => $nowtime,
					'early_leaving'  => $nowtime,
					'overtime' => $nowtime,
					'total_work'  => '00:00',
					'total_rest'  => $total_rest,
					'attendance_status'  => 'Present',
				];
				$TimesheetModel = new TimesheetModel();
				$result = $TimesheetModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Users.xin_strole_success_added');
					// --- TRACKER ---
					log_user_action('Clock In', 'ci_timesheet', null, 'User melakukan Clock In (Attendance).');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
			} else if ($clock_state == 'clock_out') {
				$clockout_value = check_user_attendance_clockout_value();
				$cout = date_create($clockout_value[0]->clock_in);
				$cin = date_create($nowtime);

				$interval_cin = date_diff($cout, $cin);
				$hours_in   = $interval_cin->format('%h');
				$minutes_in = $interval_cin->format('%i');
				$total_work = $hours_in . ":" . $minutes_in;

				$data = array(
					'employee_id' => $employee_id,
					'clock_out' => $nowtime,
					'clock_out_ip_address' => $ip_address,
					'clock_out_latitude' => $latitude,
					'clock_out_longitude' => $longitude,
					'clock_in_out' => '0',
					'early_leaving' => $nowtime,
					'overtime' => $nowtime,
					'total_work' => $total_work
				);
				$id = udecode($this->request->getPost('time_id'));
				$TimesheetModel = new TimesheetModel();
				$result = $TimesheetModel->update($id, $data);
				if ($result == TRUE) {
					$Return['result'] = lang('Users.xin_strole_success_added');
					// --- TRACKER ---
					log_user_action('Clock Out', 'ci_timesheet', $id, 'User melakukan Clock Out (Attendance).');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
			}
			$Return['csrf_hash'] = csrf_hash();
			$this->output($Return);
			exit;
		}
	}
	// record list for monthly attendance
	public function monthly_attendance_list()
	{
		$request = \Config\Services::request();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TimesheetModel = new TimesheetModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		$staff_id = $this->request->getGet('staff_id');
		$month_year = $this->request->getGet('month_year');
		if (empty($month_year)) $month_year = date('Y-m');

		$query = $TimesheetModel;
		if ($user_info['user_type'] == 'staff') {
			$query = $query->where('company_id', $user_info['company_id']);
		} else {
			$query = $query->where('company_id', $usession['sup_user_id']);
		}

		if ($staff_id && $staff_id != 'all') {
			$query = $query->where('employee_id', udecode($staff_id));
		} else if ($staff_id == 'all') {
			// Check permission for "All Employees"
			if ($user_info['user_type'] == 'staff' && !in_array('all_employee_monthly_report', staff_role_resource())) {
				$query = $query->where('employee_id', $usession['sup_user_id']);
			}
		} else if ($user_info['user_type'] == 'staff') {
			$query = $query->where('employee_id', $usession['sup_user_id']);
		}
		$query = $query->like('attendance_date', $month_year, 'after');
		$get_data = $query->orderBy('attendance_date', 'ASC')->findAll();

		$data = array();

		// Pre-fetch employee users to eliminate N+1 query (Task #5962)
		$emp_ids = array_unique(array_filter(array_column($get_data, 'employee_id')));
		$emp_map = [];
		if (!empty($emp_ids)) {
			$emp_users = $UsersModel->whereIn('user_id', $emp_ids)->findAll();
			foreach ($emp_users as $eu) {
				$emp_map[$eu['user_id']] = $eu;
			}
		}

		foreach ($get_data as $r) {
			//get user info (Optimized from pre-fetched map)
			$iuser = $emp_map[$r['employee_id']] ?? null;
			if ($iuser) {
				$uname = $iuser['first_name'] . ' ' . $iuser['last_name'];
				$profile_photo = $iuser['profile_photo'];
				$email = $iuser['email'];
				$fname = '<div class="d-inline-block align-middle">
					<img src="' . base_url() . '/uploads/users/thumb/' . $profile_photo . '" alt="user image" class="img-radius align-top m-r-15" style="width:40px;">
					<div class="d-inline-block">
						<h6 class="m-b-0">' . $uname . '</h6>
						<p class="m-b-0">' . $email . '</p>
					</div>
				</div>';
			} else {
				$uname = '';
				$email = '';
				$fname = lang('Users.xin_user_data_removed');
				$profile_photo = '';
			}
			$clock_in_time = strtotime($r['clock_in']);
			$fclckIn = date("h:i a", $clock_in_time);

			if ($r['clock_out'] != '') {
				$clock_out_time = strtotime($r['clock_out']);
				$fclckOut = date("h:i a", $clock_out_time);
			} else {
				$fclckOut = '00:00';
			}
			$attendance_date = set_date_format($r['attendance_date']);

			// Get Day
			$get_day = strtotime($r['attendance_date']);
			$day = date('l', $get_day);

			$status = '<span class="badge badge-light-success">' . $r['attendance_status'] . '</span>';

			$data[] = array(
				$attendance_date,
				$day,
				$fname,
				$fclckIn,
				$fclckOut,
				$r['time_late'],
				$r['early_leaving']
			);
		}
		$output = array(
			"csrf_hash" => csrf_hash(),
			"data" => $data
		);
		$this->output($output);
		exit();
	}
}
