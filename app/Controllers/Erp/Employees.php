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
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\I18n\Time;

use App\Models\SystemModel;
use App\Models\EmployeeContractModel;
use App\Models\RolesModel;
use App\Models\FamilyModel;
use App\Models\AssetsModel;
use App\Models\AssetBorrowingModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\ConstantsModel;
use App\Models\CountryModel;
use App\Models\StaffdetailsModel;
use App\Models\ContractModel;
use App\Models\MembershipModel;
use App\Models\UserdocumentsModel;
use App\Models\EmailtemplatesModel;
use App\Models\CompanymembershipModel;
use App\Models\Moduleattributes;
use App\Models\Moduleattributesval;
use App\Models\Moduleattributesvalsel;
use App\Models\ExperienceModel;
use App\Models\EducationModel;

class Employees extends BaseController
{

	public function index()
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
			if (!in_array('staff2', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.dashboard_employees') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'employees';
		$data['breadcrumbs'] = lang('Dashboard.dashboard_employees');

		// Ambil designations untuk filter
		$DesignationModel = new \App\Models\DesignationModel();
		if ($user_info['user_type'] === 'staff') {
			$data['designations'] = $DesignationModel->where('company_id', $user_info['company_id'])->orderBy('designation_name', 'ASC')->findAll();
		} else {
			$data['designations'] = $DesignationModel->where('company_id', $usession['sup_user_id'])->orderBy('designation_name', 'ASC')->findAll();
		}




		// Keterangan "virtual" pada halaman daftar staf: agen AI yang memakai nama staf.
		// Hanya baca; tidak mengubah data kepegawaian.
		$db = \Config\Database::connect();
		try {
			$data['agen_virtual'] = $db->table('ci_agent_roster r')
				->select("r.agent_id, r.name, r.short_name, r.role, r.keterangan,
				          TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) AS nama_staf")
				->join('ci_erp_users u', 'u.user_id = r.staff_id', 'inner')
				->orderBy('r.sort_order', 'ASC')
				->get()->getResultArray();
		} catch (\Throwable $e) {
			$data['agen_virtual'] = [];
		}

		$data['subview'] = view('erp/employees/staff_list', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	public function staff_grid()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$pager = \Config\Services::pager();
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
			if (!in_array('staff2', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.dashboard_employees') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'employees_grid';
		$data['breadcrumbs'] = lang('Dashboard.dashboard_employees');
		$data['subview'] = view('erp/employees/staff_grid', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function staff_dashboard()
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
		$data['title'] = lang('Dashboard.xin_hrm_dashboard') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'assets';
		$data['breadcrumbs'] = lang('Dashboard.xin_hrm_dashboard');

		$data['subview'] = view('erp/employees/staff_dashboard', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function staff_details()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$EmployeeContractModel = new EmployeeContractModel();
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
			if (!in_array('staff4', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$iuser_id = udecode($request->uri->getSegment(3));
		$user_val = $UsersModel->where('user_id', $iuser_id)->first();
		if (!$user_val) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}

		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$AssetsModel = new AssetsModel();
		$data['all_assets'] = $AssetsModel->where('company_id', $user_info['company_id'])->findAll();

		$data['title'] = lang('Employees.xin_employee_details') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'employee_details';
		$data['breadcrumbs'] = lang('Employees.xin_employee_details');
		$data['signed_contract'] = $EmployeeContractModel->where('user_id', $iuser_id)->first();

		$data['subview'] = view('erp/employees/staff_details', $data);
		return view('erp/layout/layout_main', $data); //page load
	}


	// Quick Search JSON - header search widget
	public function search_json()
	{
		$session  = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) { echo json_encode(['data'=>[]]); exit; }

		$UsersModel        = new UsersModel();
		$DesignationModel  = new DesignationModel();
		$DepartmentModel   = new DepartmentModel();
		$StaffdetailsModel = new StaffdetailsModel();

		$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$is_admin   = in_array($user_info['user_type'], ['company', 'super_user']);
		$can_detail = $is_admin || in_array('staff4', staff_role_resource());

		if ($user_info['user_type'] === 'staff') {
			$staff = $UsersModel->where('company_id', $user_info['company_id'])->where('user_type','staff')->where('is_active',1)->orderBy('first_name','ASC')->findAll();
		} elseif ($user_info['user_type'] === 'super_user') {
			$staff = $UsersModel->where('user_type','staff')->where('is_active',1)->orderBy('first_name','ASC')->findAll();
		} else {
			$staff = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type','staff')->where('is_active',1)->orderBy('first_name','ASC')->findAll();
		}

		$data = [];
		foreach ($staff as $r) {
			$detail = $StaffdetailsModel->where('user_id', $r['user_id'])->first();
			$desig  = ''; $dept = '';
			if ($detail) {
				if (!empty($detail['designation_id'])) { $d = $DesignationModel->find($detail['designation_id']); if ($d) $desig = $d['designation_name']; }
				if (!empty($detail['department_id']))  { $d = $DepartmentModel->find($detail['department_id']);  if ($d) $dept  = $d['department_name']; }
			}
			$data[] = [
				'name'  => trim($r['first_name'].' '.$r['last_name']),
				'email' => $r['email'],
				'photo' => staff_profile_photo($r['user_id']),
				'desig' => $desig,
				'dept'  => $dept,
				'url'   => $can_detail ? site_url('erp/employee-details/'.uencode($r['user_id'])) : '',
			];
		}
		header('Content-Type: application/json');
		echo json_encode(['data' => $data]);
		exit;
	}

	// list
	public function employees_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}

		$UsersModel        = new UsersModel();
		$RolesModel        = new RolesModel();
		$SystemModel       = new SystemModel();
		$CountryModel      = new CountryModel();
		$DesignationModel  = new DesignationModel();
		$DepartmentModel   = new DepartmentModel();
		$StaffdetailsModel = new StaffdetailsModel();

		// Encrypter config (jika diperlukan di bagian lain)
		$config         = new \Config\Encryption();
		$config->key    = 'aBigsecret_ofAtleast32Characters';
		$config->driver = 'OpenSSL';
		$encrypter      = \Config\Services::encrypter($config);

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		// Ambil daftar staff sesuai hak akses
		if ($user_info['user_type'] === 'staff') {
			$staff = $UsersModel
				->where('company_id', $user_info['company_id'])
				->where('user_type', 'staff')
				->orderBy('user_id', 'ASC')
				->findAll();
		} else {
			$staff = $UsersModel
				->where('company_id', $usession['sup_user_id'])
				->where('user_type', 'staff')
				->orderBy('user_id', 'ASC')
				->findAll();
		}

		// Filter designation
		$filter_designation = $this->request->getGet('filter_designation');
		if (!empty($filter_designation)) {
			$filtered_ids = $StaffdetailsModel
				->where('designation_id', (int)$filter_designation)
				->findAll();
			$allowed_ids = array_column($filtered_ids, 'user_id');
			$staff = array_filter($staff, function ($r) use ($allowed_ids) {
				return in_array($r['user_id'], $allowed_ids);
			});
		}

		$xin_system = $SystemModel->where('setting_id', 1)->first();

		$data = [];

		foreach ($staff as $r) {

			// Tombol aksi berdasarkan role
			$can_view   = in_array('staff4', staff_role_resource()) || $user_info['user_type'] === 'company';
			$can_delete = in_array('staff5', staff_role_resource()) || $user_info['user_type'] === 'company';

			$edit   = $can_view   ? '<a href="' . site_url('erp/employee-details') . '/' . uencode($r['user_id']) . '" class="btn icon-btn btn-sm btn-light-primary" data-toggle="tooltip" title="' . lang('Main.xin_view_details') . '"><i class="feather icon-arrow-right"></i></a>' : '';
			$delete = $can_delete ? '<button class="btn icon-btn btn-sm btn-light-danger delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['user_id']) . '" data-toggle="tooltip" title="' . lang('Main.xin_delete') . '"> <i class="feather icon-trash-2"></i></button>' : '';

			// Role name
			$role = $RolesModel->find($r['user_role_id']);
			$role_name = $role['role_name'] ?? '--';

			// Status & Gender
			$status = $r['is_active'] ? '<span class="badge badge-light-success">' . lang('Main.xin_employees_active') . '</span>' : '<span class="badge badge-light-danger">' . lang('Main.xin_employees_inactive') . '</span>';
			$gender = $r['gender'] == 1 ? lang('Main.xin_gender_male') : lang('Main.xin_gender_female');

			// Country
			$country_info = $CountryModel->find($r['country']);
			$name = $r['first_name'] . ' ' . $r['last_name'];

			// Ambil detail staff sekali dan cek null
			$employee_detail = $StaffdetailsModel->where('user_id', $r['user_id'])->first();
			// Profile image & name block
			$uname = '<div class="d-inline-block align-middle">'
				. '<img src="' . staff_profile_photo($r['user_id']) . '" class="img-radius align-top m-r-15" style="width:40px;">'
				. '<div class="d-inline-block"><h6 class="m-b-0">' . $name . ' <span class="text-muted">(' . $r['user_id'] . ')</span></h6><p class="m-b-0">' . $r['email'] . '</p></div>'
				. '</div>';

			$designation_name = '--';
			$department_name  = '--';
			$lama_kerja = '--'; // Default value

			if ($employee_detail) {
				// Designation
				if (!empty($employee_detail['designation_id'])) {
					$idesign = $DesignationModel->find($employee_detail['designation_id']);
					if ($idesign) $designation_name = $idesign['designation_name'];
				}
				// Department
				if (!empty($employee_detail['department_id'])) {
					$idept = $DepartmentModel->find($employee_detail['department_id']);
					if ($idept) $department_name = $idept['department_name'];
				}
				// --- NEW LOGIC: Calculate Lama Kerja ---
				if (!empty($employee_detail['date_of_joining'])) {
					$join_date = new \DateTime($employee_detail['date_of_joining']);
					$today     = new \DateTime();
					$diff      = $today->diff($join_date);

					// Format: "1 Tahun 2 Bulan"
					$years_text = $diff->y > 0 ? $diff->y . ' Thn ' : '';
					$months_text = $diff->m . ' Bln';
					$lama_kerja = $years_text . $months_text;
				}
			}

			// Gabungkan tombol
			$actions = '<div class="overlay-edit">' . $edit . ' ' . $delete . '</div>';
			$links   = $uname . ' ' . $actions;

			// Badge status banned / aktif / target
			$worklog_active = (int)($employee_detail['worklog_active'] ?? 0);
			if ($r['is_active'] == 0 && $worklog_active == 1) {
				$status_badge = '<span class="badge badge-danger"><i class="feather icon-slash" style="font-size:11px;"></i> Banned</span>';
			} elseif ($r['is_active'] == 0) {
				$status_badge = '<span class="badge badge-light-danger">Nonaktif</span>';
			} elseif ($worklog_active == 1) {
				$status_badge = '<span class="badge badge-light-success">Aktif</span>&nbsp;<span class="badge badge-warning" title="Target worklog aktif" style="font-size:10px;">🎯 Target</span>';
			} else {
				$status_badge = '<span class="badge badge-light-success">Aktif</span>';
			}

			$checkbox = '<input type="checkbox" class="row-check" value="' . htmlspecialchars($r['user_id'], ENT_QUOTES) . '">';
			$data[] = [
				$checkbox,
				$links,
				$designation_name,
				$lama_kerja,
				$department_name,
				$role_name,
				$gender,
				$status_badge,
			];
		}

		$output = ['data' => $data];
		echo json_encode($output);
		exit;
	}
	// ── BULK UPDATE ────────────────────────────────────────────
	public function bulk_update()
	{
		$sess     = \Config\Services::session();
		$usession = $sess->get('sup_username');
		if (!$sess->has('sup_username')) {
			echo json_encode(['error' => 'Unauthorized']); exit;
		}
		$UsersModel         = new UsersModel();
		$StaffdetailsModel  = new StaffdetailsModel();
		$user_info          = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] !== 'company') {
			echo json_encode(['error' => 'Hanya admin perusahaan yang bisa melakukan bulk update']); exit;
		}
		$company_id = $usession['sup_user_id'];
		$user_ids   = $this->request->getPost('user_ids');
		$field      = $this->request->getPost('field');
		$value      = $this->request->getPost('value');

		if (empty($user_ids) || !is_array($user_ids) || empty($field) || $value === null || $value === '') {
			echo json_encode(['error' => 'Data tidak valid']); exit;
		}

		// Verifikasi semua user_id milik company ini
		$valid_ids = [];
		foreach ($user_ids as $uid) {
			$u = $UsersModel->where('user_id', $uid)->where('company_id', $company_id)->first();
			if ($u) $valid_ids[] = $uid;
		}
		if (empty($valid_ids)) {
			echo json_encode(['error' => 'Staff tidak ditemukan atau bukan milik perusahaan ini']); exit;
		}

		$updated = 0;
		foreach ($valid_ids as $uid) {
			switch ($field) {
				case 'role':
					$UsersModel->update($uid, ['user_role_id' => (int)$value]);
					$updated++;
					break;
				case 'status':
					$UsersModel->update($uid, ['is_active' => (int)$value]);
					$updated++;
					break;
				case 'designation':
					$det = $StaffdetailsModel->where('user_id', $uid)->first();
					if ($det) $StaffdetailsModel->update($det['staff_details_id'], ['designation_id' => (int)$value]);
					else      $StaffdetailsModel->insert(['user_id' => $uid, 'designation_id' => (int)$value]);
					$updated++;
					break;
				case 'department':
					$det = $StaffdetailsModel->where('user_id', $uid)->first();
					if ($det) $StaffdetailsModel->update($det['staff_details_id'], ['department_id' => (int)$value]);
					else      $StaffdetailsModel->insert(['user_id' => $uid, 'department_id' => (int)$value]);
					$updated++;
					break;
				case 'shift':
					$det = $StaffdetailsModel->where('user_id', $uid)->first();
					if ($det) $StaffdetailsModel->update($det['staff_details_id'], ['office_shift_id' => (int)$value]);
					else      $StaffdetailsModel->insert(['user_id' => $uid, 'office_shift_id' => (int)$value]);
					$updated++;
					break;
				default:
					echo json_encode(['error' => 'Field tidak dikenal']); exit;
			}
		}

		echo json_encode([
			'error'     => '',
			'result'    => $updated . ' staff berhasil diperbarui',
			'csrf_hash' => csrf_hash(),
		]);
		exit;
	}

	// record list
	public function allowances_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$ContractModel = new ContractModel();
		$request = \Config\Services::request();
		$id = $request->uri->getSegment(4);
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$get_data = $ContractModel->where('user_id', $id)->where('salay_type', 'allowances')->orderBy('contract_option_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {

			$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_type="allowances" data-field_id="' . uencode($r['contract_option_id']) . '"><i class="feather icon-edit"></i></button></span>';
			$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-field_type="all_allowances" data-record-id="' . uencode($r['contract_option_id']) . '"><i class="feather icon-trash-2"></i></button></span>';

			if ($r['is_fixed'] == 1) {
				$is_fixed = lang('Employees.xin_title_tax_fixed');
			} else {
				$is_fixed = lang('Employees.xin_title_tax_percent');
			}
			if ($r['contract_tax_option'] == 1) {
				$contract_tax_option = lang('Employees.xin_salary_allowance_non_taxable');
			} else if ($r['contract_tax_option'] == 2) {
				$contract_tax_option = lang('Employees.xin_fully_taxable');
			} else {
				$contract_tax_option = lang('Employees.xin_partially_taxable');
			}

			$combhr = $edit . $delete;
			$salary_option = '
				' . $r['option_title'] . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>
			';
			$data[] = array(
				$salary_option,
				number_format($r['contract_amount'], 0, '', '.'),
				$contract_tax_option,
				$is_fixed,
				ucfirst($r['month_year'] ?: '-'),
			);
		}
		$output = array(
			//"draw" => $draw,
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	// record list
	public function commissions_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$id = $request->uri->getSegment(4);
		$ContractModel = new ContractModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$get_data = $ContractModel->where('user_id', $id)->where('salay_type', 'commissions')->orderBy('contract_option_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {

			$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_type="commissions" data-field_id="' . uencode($r['contract_option_id']) . '"><i class="feather icon-edit"></i></button></span>';
			$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-field_type="all_commissions" data-record-id="' . uencode($r['contract_option_id']) . '"><i class="feather icon-trash-2"></i></button></span>';

			if ($r['is_fixed'] == 0) {
				$is_fixed = lang('Employees.xin_title_tax_fixed');
			} else {
				$is_fixed = lang('Employees.xin_title_tax_percent');
			}
			if ($r['contract_tax_option'] == 0) {
				$contract_tax_option = lang('Employees.xin_salary_allowance_non_taxable');
			} else if ($r['contract_tax_option'] == 1) {
				$contract_tax_option = lang('Employees.xin_fully_taxable');
			} else {
				$contract_tax_option = lang('Employees.xin_partially_taxable');
			}

			$combhr = $edit . $delete;
			$salary_option = '
				' . $r['option_title'] . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>
			';
			$data[] = array(
				$salary_option,
				number_format($r['contract_amount'], 0, '', '.'),
				$contract_tax_option,
				$is_fixed,
				$r['month_year'] ? (strlen($r['month_year']) > 7 ? date('d-m-Y', strtotime($r['month_year'])) : $r['month_year']) : (isset($r['created_at']) ? date('d-m-Y', strtotime($r['created_at'])) : '-'),
			);
		}
		$output = array(
			//"draw" => $draw,
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	// record list
	public function statutory_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$id = $request->uri->getSegment(4);
		$ContractModel = new ContractModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$get_data = $ContractModel->where('user_id', $id)->where('salay_type', 'statutory')->orderBy('contract_option_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {

			$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_type="statutory" data-field_id="' . uencode($r['contract_option_id']) . '"><i class="feather icon-edit"></i></button></span>';
			$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-field_type="all_statutory_deductions" data-record-id="' . uencode($r['contract_option_id']) . '"><i class="feather icon-trash-2"></i></button></span>';

			if ($r['is_fixed'] == 0) {
				$is_fixed = lang('Employees.xin_title_tax_fixed');
			} else {
				$is_fixed = lang('Employees.xin_title_tax_percent');
			}
			$combhr = $edit . $delete;
			$salary_option = '
				' . $r['option_title'] . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>
			';
			$data[] = array(
				$salary_option,
				$r['contract_amount'],
				$is_fixed
			);
		}
		$output = array(
			//"draw" => $draw,
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	// record list
	public function other_payments_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$id = $request->uri->getSegment(4);
		$ContractModel = new ContractModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$get_data = $ContractModel->where('user_id', $id)->where('salay_type', 'other_payments')->orderBy('contract_option_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {

			$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_type="other_payments" data-field_id="' . uencode($r['contract_option_id']) . '"><i class="feather icon-edit"></i></button></span>';
			$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-field_type="all_other_payments" data-record-id="' . uencode($r['contract_option_id']) . '"><i class="feather icon-trash-2"></i></button></span>';

			if ($r['is_fixed'] == 0) {
				$is_fixed = lang('Employees.xin_title_tax_fixed');
			} else {
				$is_fixed = lang('Employees.xin_title_tax_percent');
			}
			if ($r['contract_tax_option'] == 0) {
				$contract_tax_option = lang('Employees.xin_salary_allowance_non_taxable');
			} else if ($r['contract_tax_option'] == 1) {
				$contract_tax_option = lang('Employees.xin_fully_taxable');
			} else {
				$contract_tax_option = lang('Employees.xin_partially_taxable');
			}

			$combhr = $edit . $delete;
			$salary_option = '
				' . $r['option_title'] . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>
			';
			$data[] = array(
				$salary_option,
				number_format($r['contract_amount'], 0, '', '.'),
				$contract_tax_option,
				$is_fixed,
				ucfirst($r['month_year'] ?: '-'),
			);
		}
		$output = array(
			//"draw" => $draw,
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	// record list
	public function user_documents_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$id = $request->uri->getSegment(4);
		$UserdocumentsModel = new UserdocumentsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$get_data = $UserdocumentsModel->where('user_id', $id)->orderBy('document_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {

			$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_type="document" data-field_id="' . uencode($r['document_id']) . '"><i class="feather icon-edit"></i></button></span>';
			$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-field_type="document" data-record-id="' . uencode($r['document_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			$download_link = '<a class="btn btn-sm btn-primary" href="' . site_url() . 'download?type=documents&filename=' . uencode($r['document_file']) . '">' . lang('Main.xin_download') . '</a>';

			$file_ext = pathinfo($r['document_file'], PATHINFO_EXTENSION);
			$doctype = in_array($file_ext, ['png', 'jpg', 'jpeg', 'gif']) ? "img" : "doc";
			$view_link = '<button type="button" class="btn btn-sm btn-primary ml-1" data-toggle="modal" data-target=".view-modal-data" data-field_type="docview" data-doctype="' . $doctype . '" data-docurl="' . site_url("uploads/documents/") . $r["document_file"] . '">' . lang("Main.xin_view") . '</button>';

			$combhr = $edit . $delete;
			$salary_option = '
				' . $r['document_name'] . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>
			';
			$data[] = array(
				$salary_option,
				$r['document_type'],
				$download_link . $view_link
			);
		}
		$output = array(
			//"draw" => $draw,
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	// |||add record|||
	public function add_employee()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			$UsersModel = new UsersModel();
			$SystemModel = new SystemModel();
			$MembershipModel = new MembershipModel();
			$CompanymembershipModel = new CompanymembershipModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
				$company_info = $UsersModel->where('company_id', $company_id)->first();
			} else {
				$company_id = $usession['sup_user_id'];
				$company_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			}
			// set rules
			$validation->setRules(
				[
					'first_name' => 'required',
					'employee_id' => 'required',
					'office_shift_id' => 'required',
					'email' => 'required|valid_email|is_unique[ci_erp_users.email]',
					'department_id' => 'required',
					'designation_id' => 'required',
					'username' => 'required|min_length[3]|is_unique[ci_erp_users.username]',
					'password' => 'required|min_length[3]',
					//'contact_number' => 'required',
					'role' => 'required',
					'basic_salary' => 'required',
					'salay_type' => 'required',
					'worklog' => 'required',
				],
				[   // Errors
					'first_name' => [
						'required' => lang('Main.xin_employee_error_first_name'),
					],
					'last_name' => [
						'required' => lang('Main.xin_employee_error_last_name'),
					],
					'employee_id' => [
						'required' => lang('Employees.xin_employee_error_employee_id'),
					],
					'office_shift_id' => [
						'required' => lang('Employees.xin_office_shift_field_error'),
					],
					'email' => [
						'required' => lang('Main.xin_employee_error_email'),
						'valid_email' => lang('Main.xin_employee_error_invalid_email'),
						'is_unique' => lang('Main.xin_already_exist_error_email'),
					],
					'username' => [
						'required' => lang('Main.xin_employee_error_username'),
						'min_length' => lang('Main.xin_min_error_username'),
						'is_unique' => lang('Main.xin_already_exist_error_username')
					],
					'password' => [
						'required' => lang('Main.xin_employee_error_password'),
						'min_length' => lang('Login.xin_min_error_password')
					],
					//'contact_number' => [
					//	'required' => lang('Main.xin_error_contact_field'),
					//],
					'role' => [
						'required' => lang('Employees.xin_employee_error_staff_role'),
					],
					'department_id' => [
						'required' => lang('Employees.xin_employee_error_department'),
					],
					'designation_id' => [
						'required' => lang('Employees.xin_employee_error_designation'),
					],
					'basic_salary' => [
						'required' => lang('Main.xin_employee_error_username'),
					],
					'salay_type' => [
						'required' => lang('Main.xin_employee_error_username'),
					],
					'worklog' => [
						'required' => lang('Main.xin_error_field_text'),
					],
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('first_name')) {
				$Return['error'] = $validation->getError('first_name');
			} elseif ($validation->hasError('last_name')) {
				$Return['error'] = $validation->getError('last_name');
			} elseif ($validation->hasError('employee_id')) {
				$Return['error'] = $validation->getError('employee_id');
			} elseif ($validation->hasError('office_shift_id')) {
				$Return['error'] = $validation->getError('office_shift_id');
			} elseif ($validation->hasError('email')) {
				$Return['error'] = $validation->getError('email');
			} elseif ($validation->hasError('department_id')) {
				$Return['error'] = $validation->getError('department_id');
			} elseif ($validation->hasError('designation_id')) {
				$Return['error'] = $validation->getError('designation_id');
			} elseif ($validation->hasError('username')) {
				$Return['error'] = $validation->getError('username');
			} elseif ($validation->hasError('password')) {
				$Return['error'] = $validation->getError('password');
				//} elseif($validation->hasError('contact_number')){
				//	$Return['error'] = $validation->getError('contact_number');
			} elseif ($validation->hasError('role')) {
				$Return['error'] = $validation->getError('role');
			} elseif ($validation->hasError('basic_salary')) {
				$Return['error'] = $validation->getError('basic_salary');
			} elseif ($validation->hasError('salay_type')) {
				$Return['error'] = $validation->getError('salay_type');
			} elseif ($validation->hasError('worklog')) {
				$Return['error'] = $validation->getError('worklog');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}
			$image = \Config\Services::image();
			$validated = $this->validate([
				'file' => [
					'uploaded[file]',
					'mime_in[file,image/jpg,image/jpeg,image/gif,image/png]',
					'max_size[file,4096]',
				],
			]);
			if (!$validated) {
				$Return['error'] = lang('Employees.xin_staff_picture_field_error');
			} else {

				$user_image = $this->request->getFile('file');
				$file_name = $user_image->getName();
				$user_image->move('uploads/users/');
				$image->withFile(filesrc($file_name))
					->fit(100, 100, 'center')
					->save('uploads/users/thumb/' . $file_name);
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}
			$first_name = $this->request->getPost('first_name', FILTER_SANITIZE_STRING);
			$last_name = $this->request->getPost('last_name', FILTER_SANITIZE_STRING);
			$email = $this->request->getPost('email', FILTER_SANITIZE_STRING);
			$username = $this->request->getPost('username', FILTER_SANITIZE_STRING);
			$password = $this->request->getPost('password', FILTER_SANITIZE_STRING);
			$contact_number = $this->request->getPost('contact_number', FILTER_SANITIZE_STRING);
			$employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
			$role = $this->request->getPost('role', FILTER_SANITIZE_STRING);
			$gender = $this->request->getPost('gender', FILTER_SANITIZE_STRING);
			$office_shift_id = $this->request->getPost('office_shift_id', FILTER_SANITIZE_STRING);
			$department_id = $this->request->getPost('department_id', FILTER_SANITIZE_STRING);
			$designation_id = $this->request->getPost('designation_id', FILTER_SANITIZE_STRING);
			$basic_salary = str_replace('.', '', $this->request->getPost('basic_salary', FILTER_SANITIZE_STRING));
			$hourly_rate = str_replace('.', '', $this->request->getPost('hourly_rate', FILTER_SANITIZE_STRING));
			$salay_type = $this->request->getPost('salay_type', FILTER_SANITIZE_STRING);
			$options = array('cost' => 12);
			$password_hash = password_hash($password, PASSWORD_BCRYPT, $options);
			$worklog = $this->request->getPost('worklog', FILTER_SANITIZE_NUMBER_INT);
			$worklog_active = $this->request->getPost('worklog_active') == '1' ? 1 : 0;
			// Ambil tanggal dari input admin, fallback ke hari ini jika aktif tapi tanggal kosong
			$worklog_active_since = null;
			if ($worklog_active == 1) {
				$since_input = $this->request->getPost('worklog_active_since', FILTER_SANITIZE_STRING);
				$worklog_active_since = !empty($since_input) ? $since_input : date('Y-m-d');
			}

			$status_work    = $this->request->getPost('status_work', FILTER_SANITIZE_STRING);



			$EmailtemplatesModel = new EmailtemplatesModel();
			$xin_system = $SystemModel->where('setting_id', 1)->first();
			$data = [
				'first_name' => $first_name,
				'last_name'  => $last_name,
				'email'  => $email,
				'user_type'  => 'staff',
				'username'  => $username,
				'password'  => $password_hash,
				'contact_number'  => $contact_number,
				'country'  => 0,
				'user_role_id' => $role,
				'address_1'  => '',
				'address_2'  => '',
				'city'  => '',
				'profile_photo'  => $file_name,
				'state'  => '',
				'zipcode' => '',
				'gender' => $gender,
				'company_name' => $user_info['company_name'],
				'trading_name' => '',
				'registration_no' => '',
				'government_tax' => '',
				'company_type_id'  => 0,
				'last_login_date' => '0',
				'last_logout_date' => '0',
				'last_login_ip' => '0',
				'is_logged_in' => '0',
				'is_active'  => 1,
				'company_id'  => $company_id,
				'created_at' => date('d-m-Y h:i:s')
			];
			$StaffdetailsModel = new StaffdetailsModel();
			$result = $UsersModel->insert($data);
			$user_id = $UsersModel->insertID();
			// employee details
			$data2 = [
				'user_id' => $user_id,
				'employee_id'  => $employee_id,
				'department_id'  => $department_id,
				'designation_id'  => $designation_id,
				'office_shift_id' => $office_shift_id,
				'status_work' => $status_work,
				'date_of_joining' => date('d-m-Y'),
				'date_of_leaving' => '',
				'date_of_birth' => '',
				'marital_status' => 0,
				'religion_id' => 0,
				'blood_group' => '',
				'citizenship_id' => 0,
				'basic_salary'  => $basic_salary,
				'hourly_rate'  => $hourly_rate,
				'salay_type' => $salay_type,
				'leave_categories' => all,
				'role_description' => 'Enter role description here..',
				'bio' => 'Enter staff bio here..',
				'experience' => 0,
				'fb_profile' => '',
				'twitter_profile' => '',
				'gplus_profile' => '',
				'linkedin_profile' => '',
				'account_title' => '',
				'account_number' => '',
				'bank_name' => '',
				'iban' => '',
				'swift_code' => '',
				'bank_branch' => '',
				'contact_full_name' => '',
				'contact_phone_no' => '',
				'contact_email' => '',
				'contact_address' => '',
				'worklog' => $worklog,
				'worklog_active' => $worklog_active,
				'worklog_active_since' => $worklog_active_since,
				'created_at' => date('d-m-Y h:i:s')
			];
			$StaffdetailsModel->insert($data2);

			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {
				$Return['result'] = lang('Employees.xin_success_add_employee');
				if ($xin_system['enable_email_notification'] == 1) {
					// Send mail start
					$itemplate = $EmailtemplatesModel->where('template_id', 5)->first();
					$isubject = $itemplate['subject'];
					$ibody = html_entity_decode($itemplate['message']);
					$fbody = str_replace(array("{site_name}", "{user_password}", "{user_username}", "{site_url}"), array($company_info['company_name'], $password, $username, site_url()), $ibody);
					timehrm_mail_data($company_info['email'], $company_info['company_name'], $email, $isubject, $fbody);
					// Send mail end
				}
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// contract options
	// |||add record|||
	public function add_allowance()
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
				'contract_tax_option' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'is_fixed' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'option_title' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'contract_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"contract_tax_option" => $validation->getError('contract_tax_option'),
					"is_fixed" => $validation->getError('is_fixed'),
					"option_title" => $validation->getError('option_title'),
					"contract_amount" => $validation->getError('contract_amount')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$contract_tax_option = $this->request->getPost('contract_tax_option', FILTER_SANITIZE_STRING);
				$is_fixed = $this->request->getPost('is_fixed', FILTER_SANITIZE_STRING);
				$option_title = $this->request->getPost('option_title', FILTER_SANITIZE_STRING);
				$contract_amount = $this->request->getPost('contract_amount', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$ContractModel = new ContractModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'user_id'  => $id,
					'salay_type'  => 'allowances',
					'contract_tax_option' => $contract_tax_option,
					'is_fixed'  => $is_fixed,
					'option_title'  => $option_title,
					'month_year' => $this->request->getPost('month_year', FILTER_SANITIZE_STRING),
					'contract_amount'  => str_replace('.', '', $contract_amount)
				];
				$result = $ContractModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.employee_set_allowance_success');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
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
	public function update_allowance()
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
				'contract_tax_option' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'is_fixed' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'option_title' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'contract_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"contract_tax_option" => $validation->getError('contract_tax_option'),
					"is_fixed" => $validation->getError('is_fixed'),
					"option_title" => $validation->getError('option_title'),
					"contract_amount" => $validation->getError('contract_amount')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$contract_tax_option = $this->request->getPost('contract_tax_option', FILTER_SANITIZE_STRING);
				$is_fixed = $this->request->getPost('is_fixed', FILTER_SANITIZE_STRING);
				$option_title = $this->request->getPost('option_title', FILTER_SANITIZE_STRING);
				$contract_amount = $this->request->getPost('contract_amount', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$ContractModel = new ContractModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'salay_type'  => 'allowances',
					'contract_tax_option' => $contract_tax_option,
					'is_fixed'  => $is_fixed,
					'option_title'  => $option_title,
					'month_year' => $this->request->getPost('month_year', FILTER_SANITIZE_STRING),
					'contract_amount'  => str_replace('.', '', $contract_amount)
				];
				$result = $ContractModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.employee_updated_allowance_success');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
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
	public function add_commissions()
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
				'contract_tax_option' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'is_fixed' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'option_title' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'contract_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"contract_tax_option" => $validation->getError('contract_tax_option'),
					"is_fixed" => $validation->getError('is_fixed'),
					"option_title" => $validation->getError('option_title'),
					"contract_amount" => $validation->getError('contract_amount')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$contract_tax_option = $this->request->getPost('contract_tax_option', FILTER_SANITIZE_STRING);
				$is_fixed = $this->request->getPost('is_fixed', FILTER_SANITIZE_STRING);
				$option_title = $this->request->getPost('option_title', FILTER_SANITIZE_STRING);
				$month_year = $this->request->getPost('month_year', FILTER_SANITIZE_STRING);
				$contract_amount_raw = $this->request->getPost('contract_amount', FILTER_SANITIZE_STRING);
				$contract_amount = str_replace('.', '', $contract_amount_raw);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$ContractModel = new ContractModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'user_id'  => $id,
					'salay_type'  => 'commissions',
					'contract_tax_option' => $contract_tax_option,
					'is_fixed'  => $is_fixed,
					'option_title'  => $option_title,
					'month_year' => $month_year,
					'contract_amount'  => $contract_amount
				];
				$result = $ContractModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.employee_set_commission_success');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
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
	public function update_commission()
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
				'contract_tax_option' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'is_fixed' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'option_title' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'contract_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"contract_tax_option" => $validation->getError('contract_tax_option'),
					"is_fixed" => $validation->getError('is_fixed'),
					"option_title" => $validation->getError('option_title'),
					"contract_amount" => $validation->getError('contract_amount')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$contract_tax_option = $this->request->getPost('contract_tax_option', FILTER_SANITIZE_STRING);
				$is_fixed = $this->request->getPost('is_fixed', FILTER_SANITIZE_STRING);
				$option_title = $this->request->getPost('option_title', FILTER_SANITIZE_STRING);
				$month_year = $this->request->getPost('month_year', FILTER_SANITIZE_STRING);
				$contract_amount_raw = $this->request->getPost('contract_amount', FILTER_SANITIZE_STRING);
				$contract_amount = str_replace('.', '', $contract_amount_raw);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$ContractModel = new ContractModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'salay_type'  => 'commissions',
					'contract_tax_option' => $contract_tax_option,
					'is_fixed'  => $is_fixed,
					'option_title'  => $option_title,
					'month_year' => $month_year,
					'contract_amount'  => $contract_amount
				];
				$result = $ContractModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.employee_update_commission_success');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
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
	public function add_statutory()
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
				'is_fixed' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'option_title' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'contract_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"is_fixed" => $validation->getError('is_fixed'),
					"option_title" => $validation->getError('option_title'),
					"contract_amount" => $validation->getError('contract_amount')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$is_fixed = $this->request->getPost('is_fixed', FILTER_SANITIZE_STRING);
				$option_title = $this->request->getPost('option_title', FILTER_SANITIZE_STRING);
				$contract_amount_raw = $this->request->getPost('contract_amount', FILTER_SANITIZE_STRING);
				$contract_amount = str_replace('.', '', $contract_amount_raw);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$ContractModel = new ContractModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'user_id'  => $id,
					'salay_type'  => 'statutory',
					'contract_tax_option' => 0,
					'is_fixed'  => $is_fixed,
					'option_title'  => $option_title,
					'contract_amount'  => $contract_amount
				];
				$result = $ContractModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.employee_set_statutory_deduction_success');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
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
	public function update_statutory()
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
				'is_fixed' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'option_title' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'contract_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"is_fixed" => $validation->getError('is_fixed'),
					"option_title" => $validation->getError('option_title'),
					"contract_amount" => $validation->getError('contract_amount')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$is_fixed = $this->request->getPost('is_fixed', FILTER_SANITIZE_STRING);
				$option_title = $this->request->getPost('option_title', FILTER_SANITIZE_STRING);
				$contract_amount_raw = $this->request->getPost('contract_amount', FILTER_SANITIZE_STRING);
				$contract_amount = str_replace('.', '', $contract_amount_raw);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$ContractModel = new ContractModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'salay_type'  => 'statutory',
					'is_fixed'  => $is_fixed,
					'option_title'  => $option_title,
					'contract_amount'  => $contract_amount
				];
				$result = $ContractModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.employee_update_statutory_deduction_success');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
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

	public function optional_deductions_list($user_id = null)
	{
		if (!$user_id) {
			return $this->response->setJSON(['data' => []]);
		}

		$model = new \App\Models\EmployeeOptionalDeductionsModel();
		$data = $model->where('user_id', $user_id)->findAll();

		// Load language helper
		$lang = \Config\Services::language();
		$lang->setLocale(service('request')->getLocale()); // pastikan locale sesuai request, atau pakai yang kamu simpan di session

		$result = [];
		foreach ($data as $row) {
			// asumsi bulan di DB lowercase bahasa Inggris, misal 'january'
			$monthKey = strtolower($row['month']);
			$monthTranslated = lang('potongan.' . $monthKey);

			$result[] = [
				'option_title' => $row['option_title'],
				'month' => $monthTranslated, // terjemahan bulan
				'contract_amount' => number_format($row['contract_amount'], 0, ',', '.'),
				'option' => $row['id'], // wajib ada
			];
		}

		return $this->response->setJSON(['data' => $result]);
	}

	public function add_optional_deduction()
	{
		$validation = \Config\Services::validation();

		if ($this->request->getPost('type') === 'add_record') {
			$Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

			$rules = [
				'optional_title'  => 'required|max_length[255]',
				'optional_month'  => 'required',
				'optional_amount' => 'required|numeric',
			];

			if (!$this->validate($rules)) {
				foreach ($rules as $field => $rule) {
					$error = $validation->getError($field);
					if ($error) {
						$Return['error'] = $error;
						$this->output($Return);
						exit;
					}
				}
			}

			$user_id = udecode($this->request->getPost('token'));
			if (!$user_id) {
				$Return['error'] = lang('potongan.user_id_invalid');
				$this->output($Return);
				exit;
			}

			$data = [
				'user_id'         => $user_id,
				'option_title'    => $this->request->getPost('optional_title'),
				'month'           => $this->request->getPost('optional_month'),
				'contract_amount' => $this->request->getPost('optional_amount'),
			];

			$model = new \App\Models\EmployeeOptionalDeductionsModel();

			if ($model->insert($data) === false) {
				$errors = $model->errors();
				$Return['error'] = lang('potongan.gagal_simpan') . ' ' . implode(' ', $errors);
				$this->output($Return);
				exit;
			}

			$Return['result'] = lang('potongan.berhasil_tambah');
			$this->output($Return);
			exit;
		}

		$Return = ['error' => lang('potongan.type_post_invalid')];
		$this->output($Return);
		exit;
	}

	public function delete_optional_deduction()
	{
		$request = \Config\Services::request();

		if ($request->getPost('is_ajax') != 1) {
			$Return['error'] = lang('potongan.permintaan_invalid');
			return $this->response->setJSON($Return);
		}

		$id = $request->getPost('id');
		$return = [
			'result' => '',
			'error' => '',
			'csrf_hash' => csrf_hash()
		];

		if (!$id) {
			$return['error'] = lang('potongan.id_tidak_ditemukan');
			return $this->response->setJSON($return);
		}

		$model = new \App\Models\EmployeeOptionalDeductionsModel();

		if ($model->delete($id)) {
			$return['result'] = lang('potongan.berhasil_hapus');
		} else {
			$return['error'] = lang('potongan.hapus_gagal');
		}

		return $this->response->setJSON($return);
	}

	public function edit_optional_deduction()
	{
		$id = $this->request->getGet('id');
		if (!$id) {
			return 'ID tidak valid';
		}

		$data['field_id'] = $id; // langsung aja, ga perlu decode
		$data['segment_id'] = $this->request->getGet('data') ?? '';

		return view('erp/employees/modal_edit_optional', $data);
	}

	public function update_optional_deduction()
	{
		$request = \Config\Services::request();
		$ContractModel = new \App\Models\EmployeeOptionalDeductionsModel();

		$id = $request->getPost('contract_option_id');

		$return = [
			'result' => '',
			'error' => '',
			'csrf_name' => csrf_token(),
			'csrf_hash' => csrf_hash()
		];

		if (!$id) {
			$return['error'] = lang('potongan.id_tidak_ditemukan');
			return $this->response->setJSON($return);
		}

		$data = [
			'option_title'     => $request->getPost('optional_title', FILTER_SANITIZE_STRING),
			'month'            => $request->getPost('optional_month', FILTER_SANITIZE_STRING),
			'contract_amount'  => $request->getPost('optional_amount', FILTER_SANITIZE_NUMBER_INT),
		];

		if (!$data['option_title'] || !$data['month'] || !$data['contract_amount']) {
			$return['error'] = lang('potongan.kolom_harus_isi');
			return $this->response->setJSON($return);
		}

		$update = $ContractModel->update($id, $data);

		if ($update) {
			$return['result'] = lang('potongan.berhasil_edit');
		} else {
			$return['error'] = lang('potongan.gagal_update');
		}

		return $this->response->setJSON($return);
	}

	// |||add record|||
	public function add_otherpayment()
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
				'contract_tax_option' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'is_fixed' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'option_title' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'contract_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"contract_tax_option" => $validation->getError('contract_tax_option'),
					"is_fixed" => $validation->getError('is_fixed'),
					"option_title" => $validation->getError('option_title'),
					"contract_amount" => $validation->getError('contract_amount')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$contract_tax_option = $this->request->getPost('contract_tax_option', FILTER_SANITIZE_STRING);
				$is_fixed = $this->request->getPost('is_fixed', FILTER_SANITIZE_STRING);
				$option_title = $this->request->getPost('option_title', FILTER_SANITIZE_STRING);
				$contract_amount_raw = $this->request->getPost('contract_amount', FILTER_SANITIZE_STRING);
				$contract_amount = str_replace('.', '', $contract_amount_raw);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$ContractModel = new ContractModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'user_id'  => $id,
					'salay_type'  => 'other_payments',
					'contract_tax_option' => $contract_tax_option,
					'is_fixed'  => $is_fixed,
					'option_title'  => $option_title,
					'month_year' => $this->request->getPost('month_year', FILTER_SANITIZE_STRING),
					'contract_amount'  => $contract_amount
				];
				$result = $ContractModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.employee_set_reimbursement_success');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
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
	public function update_other_payments()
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
				'contract_tax_option' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'is_fixed' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'option_title' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'contract_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"contract_tax_option" => $validation->getError('contract_tax_option'),
					"is_fixed" => $validation->getError('is_fixed'),
					"option_title" => $validation->getError('option_title'),
					"contract_amount" => $validation->getError('contract_amount')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$contract_tax_option = $this->request->getPost('contract_tax_option', FILTER_SANITIZE_STRING);
				$is_fixed = $this->request->getPost('is_fixed', FILTER_SANITIZE_STRING);
				$option_title = $this->request->getPost('option_title', FILTER_SANITIZE_STRING);
				$contract_amount_raw = $this->request->getPost('contract_amount', FILTER_SANITIZE_STRING);
				$contract_amount = str_replace('.', '', $contract_amount_raw);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$ContractModel = new ContractModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'salay_type'  => 'other_payments',
					'contract_tax_option' => $contract_tax_option,
					'is_fixed'  => $is_fixed,
					'option_title'  => $option_title,
					'month_year' => $this->request->getPost('month_year', FILTER_SANITIZE_STRING),
					'contract_amount'  => $contract_amount
				];
				$result = $ContractModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.employee_update_reimbursement_success');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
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
	public function add_document()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'document_name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'document_type' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'document_file' => [
					'rules'  => 'uploaded[document_file]|mime_in[document_file,image/jpg,image/jpeg,image/gif,image/png]|max_size[document_file,5120]',
					'errors' => [
						'uploaded' => lang('Main.xin_error_field_text'),
						'mime_in' => 'wrong size'
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"document_name" => $validation->getError('document_name'),
					"document_type" => $validation->getError('document_type'),
					"document_file" => $validation->getError('document_file')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				// upload file
				$document_file = $this->request->getFile('document_file');
				$file_name = $document_file->getName();
				$document_file->move('uploads/documents/');

				$document_name = $this->request->getPost('document_name', FILTER_SANITIZE_STRING);
				$document_type = $this->request->getPost('document_type', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));

				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id' => $company_id,
					'user_id' => $id,
					'document_name'  => $document_name,
					'document_type'  => $document_type,
					'document_file'  => $file_name,
					'created_at' => date('d-m-Y h:i:s')
				];
				$UserdocumentsModel = new UserdocumentsModel();
				$result = $UserdocumentsModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.employee_set_document_success');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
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
	public function update_document()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'document_name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'document_type' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"document_name" => $validation->getError('document_name'),
					"document_type" => $validation->getError('document_type')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				// upload file
				$validated = $this->validate([
					'document_file' => [
						'rules'  => 'uploaded[document_file]|mime_in[document_file,image/jpg,image/jpeg,image/gif,image/png]|max_size[document_file,5120]',
						'errors' => [
							'uploaded' => lang('Asset.xin_error_asset_image_field'),
							'mime_in' => 'wrong size'
						]
					]
				]);
				if ($validated) {
					$document_file = $this->request->getFile('document_file');
					$file_name = $document_file->getName();
					$document_file->move('uploads/documents/');
				}

				$document_name = $this->request->getPost('document_name', FILTER_SANITIZE_STRING);
				$document_type = $this->request->getPost('document_type', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));

				if ($validated) {
					$data = [
						'document_name'  => $document_name,
						'document_type'  => $document_type,
						'document_file'  => $file_name,
					];
				} else {
					$data = [
						'document_name'  => $document_name,
						'document_type'  => $document_type,
					];
				}
				$UserdocumentsModel = new UserdocumentsModel();
				$result = $UserdocumentsModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.employee_update_document_success');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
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
	// |||update record|||
	public function update_basic_info()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules(
				[
					'first_name' => 'required',
					//'last_name' => 'required',
					//'contact_number' => 'required',		
					'employee_id' => 'required',
					'role' => 'required',
				],
				[   // Errors
					'first_name' => [
						'required' => lang('Main.xin_employee_error_first_name'),
					],
					//'last_name' => [
					//	'required' => lang('Main.xin_employee_error_last_name'),
					//],
					//'contact_number' => [
					//	'required' => lang('Main.xin_error_contact_field'),
					//],
					'employee_id' => [
						'required' => lang('Employees.xin_employee_error_employee_id'),
					],
					'role' => [
						'required' => lang('Employees.xin_employee_error_staff_role'),
					]
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('first_name')) {
				$Return['error'] = $validation->getError('first_name');
				//} elseif($validation->hasError('last_name')){
				//	$Return['error'] = $validation->getError('last_name');
				//} elseif($validation->hasError('contact_number')){
				//	$Return['error'] = $validation->getError('contact_number');
			} elseif ($validation->hasError('employee_id')) {
				$Return['error'] = $validation->getError('employee_id');
			} elseif ($validation->hasError('role')) {
				$Return['error'] = $validation->getError('role');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}
			//staff
			$first_name = $this->request->getPost('first_name', FILTER_SANITIZE_STRING);
			$last_name = $this->request->getPost('last_name', FILTER_SANITIZE_STRING);
			$contact_number = $this->request->getPost('contact_number', FILTER_SANITIZE_STRING);
			$role = $this->request->getPost('role', FILTER_SANITIZE_STRING);
			$gender = $this->request->getPost('gender', FILTER_SANITIZE_STRING);
			$state = $this->request->getPost('state', FILTER_SANITIZE_STRING);
			$zipcode = $this->request->getPost('zipcode', FILTER_SANITIZE_STRING);
			$city = $this->request->getPost('city', FILTER_SANITIZE_STRING);
			$status = $this->request->getPost('status', FILTER_SANITIZE_STRING);
			$address_1 = $this->request->getPost('address_1', FILTER_SANITIZE_STRING);
			$address_2 = $this->request->getPost('address_2', FILTER_SANITIZE_STRING);
			$country = $this->request->getPost('country', FILTER_SANITIZE_STRING);

			// staff details
			$date_of_birth = $this->request->getPost('date_of_birth', FILTER_SANITIZE_STRING);
			$marital_status = $this->request->getPost('marital_status', FILTER_SANITIZE_STRING);
			$religion = $this->request->getPost('religion', FILTER_SANITIZE_STRING);
			$blood_group = $this->request->getPost('blood_group', FILTER_SANITIZE_STRING);
			$citizenship_id = $this->request->getPost('citizenship_id', FILTER_SANITIZE_STRING);
			$employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);

			if (empty($country)) {
				$country = 0;
			}
			if (empty($religion)) {
				$religion = 0;
			}
			if (empty($citizenship_id)) {
				$citizenship_id = 0;
			}
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$UsersModel = new UsersModel();
			$Moduleattributes = new Moduleattributes();
			$Moduleattributesval = new Moduleattributesval();
			$Moduleattributesvalsel = new Moduleattributesvalsel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
				$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 8)->orderBy('custom_field_id', 'ASC')->countAllResults();
				$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 8)->orderBy('custom_field_id', 'ASC')->findAll();
			} else {
				$company_id = $usession['sup_user_id'];
				$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 8)->orderBy('custom_field_id', 'ASC')->countAllResults();
				$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 8)->orderBy('custom_field_id', 'ASC')->findAll();
			}
			$i = 1;
			if ($count_module_attributes > 0) {
				foreach ($module_attributes as $mattribute) {
					if ($mattribute['validation'] == 1) {
						if ($this->request->getPost($mattribute['attribute']) == '') {
							$Return['error'] = $mattribute['attribute_label'] . ' ' . lang('Main.xin_field_is_required');
						}
					}
					$i++;
				}
				if ($Return['error'] != '') {
					$this->output($Return);
				}
			}
			$data = [
				'first_name' => $first_name,
				'last_name'  => $last_name,
				'contact_number'  => $contact_number,
				'country'  => $country,
				'user_role_id' => $role,
				'address_1'  => $address_1,
				'address_2'  => $address_2,
				'city'  => $city,
				'state'  => $state,
				'zipcode' => $zipcode,
				'gender' => $gender,
				'is_active'  => $status
			];
			$result = $UsersModel->update($id, $data);
			// employee details
			$data2 = [
				'employee_id' => $employee_id,
				'date_of_birth' => $date_of_birth,
				'marital_status' => $marital_status,
				'religion_id' => $religion,
				'blood_group' => $blood_group,
				'citizenship_id' => $citizenship_id
			];

			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {
				$MainModel = new MainModel();
				$MainModel->update_employee_record($data2, $id);
				$Return['result'] = lang('Employees.xin_success_update_employee');
				if ($count_module_attributes > 0) {
					foreach ($module_attributes as $mattribute) {

						// update value
						$count_exist_values = $Moduleattributesval->where('user_id', $id)->where('module_attributes_id', $mattribute['custom_field_id'])->countAllResults();
						if ($count_exist_values > 0) {
							$attr_data = array(
								'attribute_value' => $this->request->getPost($mattribute['attribute']),
							);
							$MainModel->update_attributes_value_record($mattribute['custom_field_id'], $attr_data);
						} else {
							// add value
							if ($this->request->getPost($mattribute['attribute']) == '') {
								$file_val = '';
							} else {
								$file_val = $this->request->getPost($mattribute['attribute']);
							}
							$iattr_data = array(
								'company_id' => $company_id,
								'user_id' => $id,
								'module_attributes_id' => $mattribute['custom_field_id'],
								'attribute_value' => $file_val,
								'created_at' => date('Y-m-d h:i:s')
							);
							$Moduleattributesval->insert($iattr_data);
						}
					}
				}
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// |||update record|||
	public function update_bio()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			//staff details
			$bio = $this->request->getPost('bio', FILTER_SANITIZE_STRING);
			$experience = $this->request->getPost('experience', FILTER_SANITIZE_STRING);
			// set rules
			$validation->setRules(
				[
					'bio' => 'required'
				],
				[   // Errors
					'bio' => [
						'required' => lang('Main.xin_error_field_text'),
					]
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('bio')) {
				$Return['error'] = $validation->getError('bio');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}

			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$UsersModel = new UsersModel();
			$Moduleattributes = new Moduleattributes();
			$Moduleattributesval = new Moduleattributesval();
			$Moduleattributesvalsel = new Moduleattributesvalsel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
				$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 9)->orderBy('custom_field_id', 'ASC')->countAllResults();
				$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 9)->orderBy('custom_field_id', 'ASC')->findAll();
			} else {
				$company_id = $usession['sup_user_id'];
				$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 9)->orderBy('custom_field_id', 'ASC')->countAllResults();
				$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 9)->orderBy('custom_field_id', 'ASC')->findAll();
			}
			$i = 1;
			if ($count_module_attributes > 0) {
				foreach ($module_attributes as $mattribute) {
					if ($mattribute['validation'] == 1) {
						if ($this->request->getPost($mattribute['attribute']) == '') {
							$Return['error'] = $mattribute['attribute_label'] . ' ' . lang('Main.xin_field_is_required');
						}
					}
					$i++;
				}
				if ($Return['error'] != '') {
					$this->output($Return);
				}
			}
			// employee details
			$data = [
				'bio' => $bio,
				'experience' => $experience,
			];
			$MainModel = new MainModel();
			$result = $MainModel->update_employee_record($data, $id);
			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {
				$Return['result'] = lang('Success.employee_update_bio_success');
				if ($count_module_attributes > 0) {
					foreach ($module_attributes as $mattribute) {
						// update value
						$count_exist_values = $Moduleattributesval->where('user_id', $id)->where('module_attributes_id', $mattribute['custom_field_id'])->countAllResults();
						if ($count_exist_values > 0) {
							$attr_data = array(
								'attribute_value' => $this->request->getPost($mattribute['attribute']),
							);
							$MainModel->update_attributes_value_record($mattribute['custom_field_id'], $attr_data);
						} else {
							// add value
							if ($this->request->getPost($mattribute['attribute']) == '') {
								$file_val = '';
							} else {
								$file_val = $this->request->getPost($mattribute['attribute']);
							}
							$iattr_data = array(
								'company_id' => $company_id,
								'user_id' => $id,
								'module_attributes_id' => $mattribute['custom_field_id'],
								'attribute_value' => $file_val,
								'created_at' => date('Y-m-d h:i:s')
							);
							$Moduleattributesval->insert($iattr_data);
						}
					}
				}
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// |||update record|||
	public function update_social()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			//staff details
			$fb_profile = $this->request->getPost('fb_profile', FILTER_SANITIZE_STRING);
			$twitter_profile = $this->request->getPost('twitter_profile', FILTER_SANITIZE_STRING);
			$gplus_profile = $this->request->getPost('gplus_profile', FILTER_SANITIZE_STRING);
			$linkedin_profile = $this->request->getPost('linkedin_profile', FILTER_SANITIZE_STRING);

			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$UsersModel = new UsersModel();
			// employee details
			$data = [
				'fb_profile' => $fb_profile,
				'twitter_profile' => $twitter_profile,
				'gplus_profile' => $gplus_profile,
				'linkedin_profile' => $linkedin_profile,
			];
			$MainModel = new MainModel();
			$result = $MainModel->update_employee_record($data, $id);
			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {

				$Return['result'] = lang('Success.employee_update_social_success');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// |||update record|||
	public function update_bankinfo()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			//staff details
			$account_title = $this->request->getPost('account_title', FILTER_SANITIZE_STRING);
			$account_number = $this->request->getPost('account_number', FILTER_SANITIZE_STRING);
			$bank_name = $this->request->getPost('bank_name', FILTER_SANITIZE_STRING);
			$iban = $this->request->getPost('iban', FILTER_SANITIZE_STRING);
			$swift_code = $this->request->getPost('swift_code', FILTER_SANITIZE_STRING);
			$bank_branch = $this->request->getPost('bank_branch', FILTER_SANITIZE_STRING);

			// set rules
			$validation->setRules(
				[
					'account_title' => 'required',
					'account_number' => 'required',
					'bank_name' => 'required',
					'bank_branch' => 'required'
				],
				[   // Errors
					'account_title' => [
						'required' => lang('Main.xin_error_field_text'),
					],
					'account_number' => [
						'required' => lang('Main.xin_error_field_text'),
					],
					'bank_name' => [
						'required' => lang('Main.xin_error_field_text'),
					],
					'iban' => [
						'' => lang('Main.xin_error_field_text'),
					],
					'swift_code' => [
						'' => lang('Main.xin_error_field_text'),
					],
					'bank_branch' => [
						'required' => lang('Main.xin_error_field_text'),
					]
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('account_title')) {
				$Return['error'] = $validation->getError('account_title');
			} else if ($validation->hasError('account_number')) {
				$Return['error'] = $validation->getError('account_number');
			} else if ($validation->hasError('bank_name')) {
				$Return['error'] = $validation->getError('bank_name');
			} else if ($validation->hasError('iban')) {
				$Return['error'] = $validation->getError('iban');
			} else if ($validation->hasError('swift_code')) {
				$Return['error'] = $validation->getError('swift_code');
			} else if ($validation->hasError('bank_branch')) {
				$Return['error'] = $validation->getError('bank_branch');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}

			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$UsersModel = new UsersModel();
			// employee details
			$data = [
				'account_title' => $account_title,
				'account_number' => $account_number,
				'bank_name' => $bank_name,
				'iban' => $iban,
				'swift_code' => $swift_code,
				'bank_branch' => $bank_branch,
			];
			$MainModel = new MainModel();
			$result = $MainModel->update_employee_record($data, $id);
			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {

				$Return['result'] = lang('Success.employee_update_bankinfo_success');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// |||update record|||
	public function update_contact_info()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			//staff details
			$contact_full_name = $this->request->getPost('contact_full_name', FILTER_SANITIZE_STRING);
			$contact_phone_no = $this->request->getPost('contact_phone_no', FILTER_SANITIZE_STRING);
			$contact_email = $this->request->getPost('contact_email', FILTER_SANITIZE_STRING);
			$contact_address = $this->request->getPost('contact_address', FILTER_SANITIZE_STRING);
			// set rules
			$validation->setRules(
				[
					'contact_full_name' => 'required',
					'contact_phone_no' => 'required',
					'contact_email' => 'required',
					'contact_address' => 'required'
				],
				[   // Errors
					'contact_full_name' => [
						'required' => lang('Main.xin_error_field_text'),
					],
					'contact_phone_no' => [
						'required' => lang('Main.xin_error_contact_field'),
					],
					'contact_email' => [
						'required' => lang('Main.xin_error_field_text'),
					],
					'contact_address' => [
						'required' => lang('Main.xin_error_field_text'),
					]
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('contact_full_name')) {
				$Return['error'] = $validation->getError('contact_full_name');
			} else if ($validation->hasError('contact_phone_no')) {
				$Return['error'] = $validation->getError('contact_phone_no');
			} else if ($validation->hasError('contact_email')) {
				$Return['error'] = $validation->getError('contact_email');
			} else if ($validation->hasError('contact_address')) {
				$Return['error'] = $validation->getError('contact_address');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$UsersModel = new UsersModel();
			// employee details
			$data = [
				'contact_full_name' => $contact_full_name,
				'contact_phone_no' => $contact_phone_no,
				'contact_email' => $contact_email,
				'contact_address' => $contact_address,
			];
			$MainModel = new MainModel();
			$result = $MainModel->update_employee_record($data, $id);
			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {

				$Return['result'] = lang('Success.employee_update_emergency_contact_success');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// |||update record|||
	public function update_company_info()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules(
				[
					'first_name' => 'required',
					'last_name' => 'required',
					'email' => 'required|valid_email',
					'username' => 'required|min_length[6]',
					'department_id' => 'required',
					'designation_id' => 'required',
					'employee_id' => 'required',
					'contact_number' => 'required',
					'office_shift_id' => 'required',
					'role' => 'required'
				],
				[   // Errors
					'first_name' => [
						'required' => lang('Main.xin_employee_error_first_name'),
					],
					'last_name' => [
						'required' => lang('Main.xin_employee_error_last_name'),
					],
					'employee_id' => [
						'required' => lang('Employees.xin_employee_error_employee_id'),
					],
					'office_shift_id' => [
						'required' => lang('Employees.xin_office_shift_field_error'),
					],
					'email' => [
						'required' => lang('Main.xin_employee_error_email'),
						'valid_email' => lang('Main.xin_employee_error_invalid_email')
					],
					'department_id' => [
						'required' => lang('Employees.xin_employee_error_department'),
					],
					'designation_id' => [
						'required' => lang('Employees.xin_employee_error_designation'),
					],
					'username' => [
						'required' => lang('Main.xin_employee_error_username'),
						'min_length' => lang('Main.xin_min_error_username')
					],
					'contact_number' => [
						'required' => lang('Main.xin_error_contact_field'),
					],
					'role' => [
						'required' => lang('Employees.xin_employee_error_staff_role'),
					]
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('first_name')) {
				$Return['error'] = $validation->getError('first_name');
			} elseif ($validation->hasError('last_name')) {
				$Return['error'] = $validation->getError('last_name');
			} elseif ($validation->hasError('email')) {
				$Return['error'] = $validation->getError('email');
			} elseif ($validation->hasError('username')) {
				$Return['error'] = $validation->getError('username');
			} elseif ($validation->hasError('department_id')) {
				$Return['error'] = $validation->getError('department_id');
			} elseif ($validation->hasError('designation_id')) {
				$Return['error'] = $validation->getError('designation_id');
			} elseif ($validation->hasError('employee_id')) {
				$Return['error'] = $validation->getError('employee_id');
			} elseif ($validation->hasError('contact_number')) {
				$Return['error'] = $validation->getError('contact_number');
			} elseif ($validation->hasError('office_shift_id')) {
				$Return['error'] = $validation->getError('office_shift_id');
			} elseif ($validation->hasError('role')) {
				$Return['error'] = $validation->getError('role');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}
			//staff
			$first_name = $this->request->getPost('first_name', FILTER_SANITIZE_STRING);
			$last_name = $this->request->getPost('last_name', FILTER_SANITIZE_STRING);
			$email = $this->request->getPost('email', FILTER_SANITIZE_STRING);
			$username = $this->request->getPost('username', FILTER_SANITIZE_STRING);
			$contact_number = $this->request->getPost('contact_number', FILTER_SANITIZE_STRING);
			$role = $this->request->getPost('role', FILTER_SANITIZE_STRING);
			$gender = $this->request->getPost('gender', FILTER_SANITIZE_STRING);
			$state = $this->request->getPost('state', FILTER_SANITIZE_STRING);
			$zipcode = $this->request->getPost('zipcode', FILTER_SANITIZE_STRING);
			$city = $this->request->getPost('city', FILTER_SANITIZE_STRING);
			$status = $this->request->getPost('status', FILTER_SANITIZE_STRING);
			$address_1 = $this->request->getPost('address_1', FILTER_SANITIZE_STRING);
			$address_2 = $this->request->getPost('address_2', FILTER_SANITIZE_STRING);
			$country_id = $this->request->getPost('country', FILTER_SANITIZE_STRING);

			// staff details
			$cat_ids = implode(',', $this->request->getPost('leave_categories', FILTER_SANITIZE_STRING));
			$employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
			$office_shift_id = $this->request->getPost('office_shift_id', FILTER_SANITIZE_STRING);
			$department_id = $this->request->getPost('department_id', FILTER_SANITIZE_STRING);
			$designation_id = $this->request->getPost('designation_id', FILTER_SANITIZE_STRING);
			$date_of_joining = $this->request->getPost('date_of_joining', FILTER_SANITIZE_STRING);
			$date_of_leaving = $this->request->getPost('date_of_leaving', FILTER_SANITIZE_STRING);
			$date_of_birth = $this->request->getPost('date_of_birth', FILTER_SANITIZE_STRING);
			$marital_status = $this->request->getPost('marital_status', FILTER_SANITIZE_STRING);
			$religion = $this->request->getPost('religion', FILTER_SANITIZE_STRING);
			$blood_group = $this->request->getPost('blood_group', FILTER_SANITIZE_STRING);
			$citizenship_id = $this->request->getPost('citizenship_id', FILTER_SANITIZE_STRING);

			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$UsersModel = new UsersModel();
			$data = [
				'first_name' => $first_name,
				'last_name'  => $last_name,
				'email'  => $email,
				'username'  => $username,
				'contact_number'  => $contact_number,
				'country'  => $country_id,
				'user_role_id' => $role,
				'address_1'  => $address_1,
				'address_2'  => $address_2,
				'city'  => $city,
				'state'  => $state,
				'zipcode' => $zipcode,
				'gender' => $gender,
				'is_active'  => $status
			];
			$result = $UsersModel->update($id, $data);
			// employee details
			$data2 = [
				'employee_id'  => $employee_id,
				'department_id'  => $department_id,
				'designation_id'  => $designation_id,
				'office_shift_id' => $office_shift_id,
				'leave_categories'  => $cat_ids,
				'date_of_joining' => $date_of_joining,
				'date_of_leaving' => $date_of_leaving,
				'date_of_birth' => $date_of_birth,
				'marital_status' => $marital_status,
				'religion_id' => $religion,
				'blood_group' => $blood_group,
				'citizenship_id' => $citizenship_id
			];

			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {
				$MainModel = new MainModel();
				$MainModel->update_employee_record($data2, $id);
				$Return['result'] = lang('Employees.xin_success_update_employee');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// |||update record|||
	public function update_contract_info()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');

		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}

		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();

			// Validation Rules
			$validation->setRules([
				'contract_start' => 'required',
				'contract_end' => 'required',
				'department_id' => 'required',
				'designation_id' => 'required',
				'basic_salary' => 'required',
				'salay_type' => 'required',
				'office_shift_id' => 'required',
				'role_description' => 'required',
				'status_work' => 'required|in_list[1,2,3]',
				'worklog' => 'required'
			], [
				'contract_start' => [
					'required' => lang('Main.xin_error_field_text'),
				],
				'contract_end' => [
					'required' => lang('Main.xin_error_field_text'),
				],
				'department_id' => [
					'required' => lang('Employees.xin_employee_error_department'),
				],
				'designation_id' => [
					'required' => lang('Employees.xin_employee_error_designation'),
				],
				'basic_salary' => [
					'required' => lang('Main.xin_error_field_text'),
				],
				'salay_type' => [
					'required' => lang('Main.xin_error_field_text'),
				],
				'office_shift_id' => [
					'required' => lang('Employees.xin_office_shift_field_error'),
				],
				'role_description' => [
					'required' => lang('Main.xin_error_field_text'),
				],
				'status_work' => [
					'required' => lang('Main.xin_error_field_text'),
					'in_list' => lang('Main.xin_error_field_text')
				],
				'worklog' => [
					'required' => lang('Main.xin_error_field_text'),
				]
			]);

			if (!$validation->withRequest($this->request)->run()) {
				$errors = $validation->getErrors();
				foreach ($errors as $field => $error) {
					$Return['error'] = $error;
					break;
				}
			} else {
				// Process Data
				$date_of_joining = $this->request->getPost('contract_start', FILTER_SANITIZE_STRING);
				$date_of_leaving = $this->request->getPost('contract_end', FILTER_SANITIZE_STRING);

				$new_worklog_active = $this->request->getPost('worklog_active') == '1' ? 1 : 0;
				$id = udecode($this->request->getPost('token'));

				// Ambil data lama untuk cek apakah worklog_active baru saja diaktifkan
				$StaffdetailsModel = new StaffdetailsModel();
				$existing_detail = $StaffdetailsModel->where('user_id', $id)->first();
				$old_worklog_active = (int)($existing_detail['worklog_active'] ?? 0);

				// Ambil tanggal dari input admin, admin bebas ubah kapanpun
				if ($new_worklog_active == 1) {
					$since_input = $this->request->getPost('worklog_active_since', FILTER_SANITIZE_STRING);
					$worklog_active_since = !empty($since_input) ? $since_input : ($existing_detail['worklog_active_since'] ?? date('Y-m-d'));
				} else {
					$worklog_active_since = null; // di-nonaktifkan, reset
				}
				$data2 = [
					'department_id' => $this->request->getPost('department_id', FILTER_SANITIZE_NUMBER_INT),
					'designation_id' => $this->request->getPost('designation_id', FILTER_SANITIZE_NUMBER_INT),
					'office_shift_id' => $this->request->getPost('office_shift_id', FILTER_SANITIZE_NUMBER_INT),
					'basic_salary' => str_replace('.', '', $this->request->getPost('basic_salary')),
					'hourly_rate' => str_replace('.', '', $this->request->getPost('hourly_rate')),
					'salay_type' => $this->request->getPost('salay_type', FILTER_SANITIZE_NUMBER_INT),
					'leave_categories' => implode(',', $this->request->getPost('leave_categories') ?? []),
					'date_of_joining' => $date_of_joining,
					'date_of_leaving' => $date_of_leaving,
					'role_description' => $this->request->getPost('role_description', FILTER_SANITIZE_STRING),
					'status_work' => $this->request->getPost('status_work', FILTER_SANITIZE_NUMBER_INT),
					'worklog' => $this->request->getPost('worklog', FILTER_SANITIZE_NUMBER_INT),
					'worklog_active' => $new_worklog_active,
					'worklog_active_since' => $worklog_active_since,
				];

				$MainModel = new MainModel();

				// Custom Field Handling
				$Moduleattributes = new Moduleattributes();
				$Moduleattributesval = new Moduleattributesval();

				// ... [Kode handling custom field tetap sama]

				$result = $MainModel->update_employee_record($data2, $id);

				if ($result) {
					$Return['result'] = lang('Success.employee_update_contract_success');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
			}

			return $this->response->setJSON($Return);
		}
	}
	// |||update record|||
	public function update_account_info()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules(
				[
					'email' => 'required|valid_email',
					'username' => 'required|min_length[3]',
				],
				[   // Errors
					'email' => [
						'required' => lang('Main.xin_employee_error_email'),
						'valid_email' => lang('Main.xin_employee_error_invalid_email')
					],
					'username' => [
						'required' => lang('Main.xin_employee_error_username'),
						'min_length' => lang('Main.xin_min_error_username')
					],
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('email')) {
				$Return['error'] = $validation->getError('email');
			} elseif ($validation->hasError('username')) {
				$Return['error'] = $validation->getError('username');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}
			//staff
			$email = $this->request->getPost('email', FILTER_SANITIZE_STRING);
			$username = $this->request->getPost('username', FILTER_SANITIZE_STRING);
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$UsersModel = new UsersModel();
			$data = [
				'email'  => $email,
				'username'  => $username,
			];
			$result = $UsersModel->update($id, $data);
			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {
				$Return['result'] = lang('Success.employee_update_accountinfo_success');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// update record
	public function update_profile_photo()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			$image = service('image');
			// set rules
			$validated = $this->validate([
				'file' => [
					'uploaded[file]',
					'mime_in[file,image/jpg,image/jpeg,image/gif,image/png]',
					'max_size[file,4096]',
				],
			]);
			if (!$validated) {
				$Return['error'] = lang('Main.xin_error_profile_picture_field');
			} else {
				$avatar = $this->request->getFile('file');
				$file_name = $avatar->getName();
				$avatar->move('uploads/users/');
				$image->withFile(filesrc($file_name))
					->fit(100, 100, 'center')
					->save('uploads/users/thumb/' . $file_name);
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			if ($validated) {
				$UsersModel = new UsersModel();
				$Return['result'] = lang('Main.xin_profile_picture_success_updated');
				$data = [
					'profile_photo'  => $file_name
				];
				$result = $UsersModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// update record
	public function update_password()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules(
				[
					//'current_password' => 'required|is_not_unique[xin_users.password]',
					'new_password' => 'required|min_length[6]',
					'confirm_password' => 'required|matches[new_password]',
				],
				[   // Errors
					'new_password' => [
						'required' => lang('Main.xin_error_new_password_field'),
						'min_length' => lang('Main.xin_error_new_password_short_field'),
					],
					'confirm_password' => [
						'required' => lang('Main.xin_error_confirm_password_field'),
						'matches' => lang('Main.xin_error_confirm_password_matches_field'),
					]
				]
			);
			$UsersModel = new UsersModel();
			$validation->withRequest($this->request)->run();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			//check error
			$new_password = $this->request->getPost('new_password', FILTER_SANITIZE_STRING);
			if ($validation->hasError('new_password')) {
				$Return['error'] = $validation->getError('new_password');
			} elseif ($validation->hasError('confirm_password')) {
				$Return['error'] = $validation->getError('confirm_password');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}


			$options = array('cost' => 12);
			$password_hash = password_hash($new_password, PASSWORD_BCRYPT, $options);
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$data = [
				'password' => $password_hash,
			];

			$result = $UsersModel->update($id, $data);
			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {
				$Return['result'] = lang('Main.xin_success_new_password_field');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	public function is_designation()
	{

		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$id = $request->uri->getSegment(4);

		$data = array(
			'department_id' => $id
		);
		if ($session->has('sup_username')) {
			return view('erp/employees/get_designations', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function dialog_user_data()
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
			return view('erp/employees/dialog_employee_details', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	public function dialog_user_docs()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$doctype = $request->getGet('doctype');
		$docurl = $request->getGet('docurl');
		$data = [
			'doctype' => $doctype,
			'docurl' => $docurl,
		];
		if ($session->has('sup_username')) {
			return view('erp/employees/dialog_employee_docs', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// delete record
	public function delete_all_allowances()
	{

		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('_method') == 'DELETE') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');

			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$ContractModel = new ContractModel();
			$result = $ContractModel->where('contract_option_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.employee_delete_allowance_success');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// delete record
	public function delete_all_commissions()
	{

		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('_method') == 'DELETE') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');

			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$ContractModel = new ContractModel();
			$result = $ContractModel->where('contract_option_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.employee_delete_commission_success');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// delete record
	public function delete_all_statutory_deductions()
	{

		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('_method') == 'DELETE') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');

			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$ContractModel = new ContractModel();
			$result = $ContractModel->where('contract_option_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.employee_delete_statutory_deduction_success');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// delete record
	public function delete_all_other_payments()
	{

		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('_method') == 'DELETE') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');

			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$ContractModel = new ContractModel();
			$result = $ContractModel->where('contract_option_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.employee_delete_reimbursement_success');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// delete record
	public function delete_document()
	{

		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('_method') == 'DELETE') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');

			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$UserdocumentsModel = new UserdocumentsModel();
			$result = $UserdocumentsModel->where('document_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.employee_delete_document_success');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// delete record
	public function delete_staff()
	{
		$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') == 'delete_record') {

			// 1. PREVENT TIMEOUTS (Fixes the "Loading Continuously" issue)
			set_time_limit(0);
			ini_set('memory_limit', '-1');

			// Get User ID
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));

			if (!$id) {
				$Return['error'] = lang('Main.xin_error_msg');
				$this->output($Return);
				exit;
			}

			$Return['csrf_hash'] = csrf_hash();
			$UsersModel = new UsersModel();
			$db = \Config\Database::connect();

			// ---------------------------------------------------------
			// 2. DISABLE CONSTRAINTS (Allow Nuclear Delete)
			// ---------------------------------------------------------
			$db->query('SET FOREIGN_KEY_CHECKS=0');

			// ---------------------------------------------------------
			// 3. DYNAMIC SEARCH & DESTROY
			// ---------------------------------------------------------
			$tables = $db->listTables();
			$target_columns = [
				'user_id',
				'staff_id',
				'employee_id',
				'assigned_to',    // Tasks/Projects
				'client_id',      // Sometimes used for staff in estimates
				'record_id',      // Documents often use this
				'uid',            // Generic User ID
				'project_head',   // Project Leader
				'warning_to',     // Warnings
				'added_by',       // Activity, Suppliers, Transfers, Travel, etc
				'created_by',     // Tasks, Tickets, Notes, Visitors
				'current_worker', // Tasks
				'interviewer_id', // Job Interviews
				'shared_by',      // Note Share
				'updated_by',     // Notes
				'department_head',// Department
				'between_users',  // Chat — handled separately below
			];

			// Hapus chat history yang melibatkan user ini (kolom between_users berisi string "userId1_userId2")
			$db->query("DELETE FROM ci_chat WHERE between_users LIKE '%_{$id}' OR between_users LIKE '{$id}_%'");

			// Hapus WA bot history berdasarkan phone (ambil dari users table dulu)
			$deletedUser = $UsersModel->where('user_id', $id)->first();
			if (!empty($deletedUser['phone_number'])) {
				$phone = preg_replace('/\D/', '', $deletedUser['phone_number']);
				if (substr($phone, 0, 1) === '0') $phone = '62' . substr($phone, 1);
				$db->query("DELETE FROM bot_wa_history WHERE phone = '{$phone}'");
			}

			// Hapus KPI values (performance appraisal details) — pakai performance_appraisal_id
			$db->query("DELETE kv FROM ci_kpa_values kv
						INNER JOIN ci_erp_kpa k ON kv.performance_appraisal_id = k.performance_appraisal_id
						WHERE k.employee_id = {$id}");

			// Hapus attendance/timesheet log
			$db->query("DELETE FROM ci_erp_attendance WHERE user_id = {$id}");
			$db->query("DELETE FROM ci_erp_staff_details WHERE user_id = {$id}");

			foreach ($tables as $table) {
				if ($table === 'ci_erp_users' || $table === 'ci_users') {
					continue;
				}
				$fields = $db->getFieldNames($table);
				foreach ($target_columns as $col) {
					if (in_array($col, $fields)) {
						try {
							$db->table($table)->where($col, $id)->delete();
						} catch (\Exception $e) {
						}
					}
				}
			}

			// ---------------------------------------------------------
			// 4. FINALLY, DELETE THE USER ACCOUNT
			// ---------------------------------------------------------
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

			// Delete from main users table
			$result = $UsersModel->where('user_id', $id)->where('company_id', $company_id)->delete($id);

			// ---------------------------------------------------------
			// 5. RE-ENABLE CONSTRAINTS
			// ---------------------------------------------------------
			$db->query('SET FOREIGN_KEY_CHECKS=1');

			if ($result == TRUE) {
				$Return['result'] = 'Employee and ALL related data permanently deleted.';
				// --- TRACK ACTION ---
				/*log_user_action(
					'Delete Employee',
					'ci_erp_users',
					$id,
					'Menghapus staff secara permanen dari database.'
				);*/
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// record list
	public function experience_list($id = null)
	{
		if (empty($id)) {
			$id = udecode($this->request->getVar('token', FILTER_SANITIZE_STRING));
		}

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ExperienceModel = new ExperienceModel();
		$request = \Config\Services::request();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$get_data = $ExperienceModel->where('user_id', $id)->orderBy('experience_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {

			if (in_array('staff_exp3', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_type="experience" data-field_id="' . uencode($r['experience_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('staff_exp4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete-experience" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['experience_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			$combhr = $edit . $delete;
			$company_name = '
				' . $r['company_name'] . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>
			';
			$data[] = array(
				$company_name,
				$r['post'],
				set_date_format($r['from_date']),
				set_date_format($r['to_date']),
			);
		}
		$output = array(
			//"draw" => $draw,
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	// |||add record|||
	public function add_experience()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'add_record') {
			if (!in_array('staff_exp2', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules(
				[
					'company_name' => 'required',
					'from_date' => 'required',
					'to_date' => 'required',
					'post' => 'required',
				],
				[   // Errors
					'company_name' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_company_name')]),
					],
					'from_date' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_from_date')]),
					],
					'to_date' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_to_date')]),
					],
					'post' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_post')]),
					],
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('company_name')) {
				$Return['error'] = $validation->getError('company_name');
			} elseif ($validation->hasError('from_date')) {
				$Return['error'] = $validation->getError('from_date');
			} elseif ($validation->hasError('to_date')) {
				$Return['error'] = $validation->getError('to_date');
			} elseif ($validation->hasError('post')) {
				$Return['error'] = $validation->getError('post');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}

			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$data = [
				'user_id' => $id,
				'company_name' => $this->request->getPost('company_name', FILTER_SANITIZE_STRING),
				'from_date' => $this->request->getPost('from_date', FILTER_SANITIZE_STRING),
				'to_date' => $this->request->getPost('to_date', FILTER_SANITIZE_STRING),
				'post' => $this->request->getPost('post', FILTER_SANITIZE_STRING),
				'description' => $this->request->getPost('description', FILTER_SANITIZE_STRING),
				'created_at' => date('Y-m-d H:i:s')
			];
			$ExperienceModel = new ExperienceModel();
			$result = $ExperienceModel->insert($data);
			if ($result == true) {
				$Return['result'] = lang('Employees.xin_experience_added');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// |||update record|||
	public function update_experience()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			if (!in_array('staff_exp3', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules(
				[
					'company_name' => 'required',
					'from_date' => 'required',
					'to_date' => 'required',
					'post' => 'required',
				],
				[   // Errors
					'company_name' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_company_name')]),
					],
					'from_date' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_from_date')]),
					],
					'to_date' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_to_date')]),
					],
					'post' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_post')]),
					],
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('company_name')) {
				$Return['error'] = $validation->getError('company_name');
			} elseif ($validation->hasError('from_date')) {
				$Return['error'] = $validation->getError('from_date');
			} elseif ($validation->hasError('to_date')) {
				$Return['error'] = $validation->getError('to_date');
			} elseif ($validation->hasError('post')) {
				$Return['error'] = $validation->getError('post');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}

			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$data = [
				'company_name' => $this->request->getPost('company_name', FILTER_SANITIZE_STRING),
				'from_date' => normalize_date_to_db($this->request->getPost('from_date', FILTER_SANITIZE_STRING)),
				'to_date' => normalize_date_to_db($this->request->getPost('to_date', FILTER_SANITIZE_STRING)),
				'post' => $this->request->getPost('post', FILTER_SANITIZE_STRING),
				'description' => $this->request->getPost('description', FILTER_SANITIZE_STRING),
			];
			$ExperienceModel = new ExperienceModel();
			$result = $ExperienceModel->update($id, $data);
			if ($result == true) {
				$Return['result'] = lang('Employees.xin_experience_updated');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// |||delete record|||
	public function delete_experience()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
		if ($this->request->getPost('type') == 'delete_record') {
			if (!in_array('staff_exp4', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('_token'));
			if (!$id) {
				$Return['error'] = 'Invalid token or ID.';
			} else {
				$ExperienceModel = new ExperienceModel();
				$result = $ExperienceModel->delete($id);
				if ($result == true) {
					$Return['result'] = lang('Employees.xin_experience_deleted');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
			}
		} else {
			$Return['error'] = 'Invalid request type.';
		}
		$this->output($Return);
	}
	// education list
	public function education_list($id = null)
	{
		if (empty($id)) {
			$id = udecode($this->request->getVar('token', FILTER_SANITIZE_STRING));
		}

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$EducationModel = new EducationModel();
		$request = \Config\Services::request();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$get_data = $EducationModel->where('user_id', $id)->orderBy('education_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {

			if (in_array('staff_edu3', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_type="education" data-field_id="' . uencode($r['education_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('staff_edu4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete-education" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['education_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			$combhr = $edit . $delete;
			$school_university = '
				' . $r['school_university'] . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>
			';
			$data[] = array(
				$school_university,
				$r['degree'],
				set_date_format($r['from_year']),
				set_date_format($r['to_year']),
			);
		}
		$output = array(
			//"draw" => $draw,
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	// |||add record|||
	// family list
	public function family_list($id = null)
	{
		if (empty($id)) {
			$id = udecode($this->request->getVar('token', FILTER_SANITIZE_STRING));
		}

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$FamilyModel = new FamilyModel();
		$request = \Config\Services::request();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$get_data = $FamilyModel->where('user_id', $id)->orderBy('family_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {
			if (in_array('staff_fam3', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_type="family" data-field_id="' . uencode($r['family_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('staff_fam4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete-family" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['family_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			$combhr = $edit . $delete;

			$rel_type = $r['relation'];
			if ($rel_type == 1) {
				$relation = lang('Employees.xin_husband');
			} else if ($rel_type == 2) {
				$relation = lang('Employees.xin_wife');
			} else if ($rel_type == 3) {
				$relation = lang('Employees.xin_child');
			} else if ($rel_type == 4) {
				$relation = lang('Employees.xin_parent');
			} else if ($rel_type == 5) {
				$relation = lang('Employees.xin_sibling');
			} else {
				$relation = lang('Employees.xin_not_specified');
			}

			$member_name = '
				' . $r['member_name'] . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>
			';
			$data[] = array(
				$member_name,
				$relation,
				set_date_format($r['date_of_birth']),
				$r['occupation'],
				$r['phone_number'],
			);
		}
		$output = array(
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	// add family record
	public function add_family()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($request->getPost('type') === 'add_record') {
			if (!in_array('staff_fam2', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules(
				[
					'member_name' => 'required',
					'relation' => 'required',
					'date_of_birth' => 'required',
				],
				[   // Errors
					'member_name' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_member_name')]),
					],
					'relation' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_relation')]),
					],
					'date_of_birth' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_from_date')]),
					],
				]
			);

			$validation->withRequest($request)->run();
			//check error
			if ($validation->hasError('member_name')) {
				$Return['error'] = $validation->getError('member_name');
			} elseif ($validation->hasError('relation')) {
				$Return['error'] = $validation->getError('relation');
			} elseif ($validation->hasError('date_of_birth')) {
				$Return['error'] = $validation->getError('date_of_birth');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}

			$id = udecode($request->getPost('token', FILTER_SANITIZE_STRING));
			if (empty($id)) {
				// Coba ambil dari segment jika token kosong (untuk berjaga-jaga)
				$id = $request->getPost('user_id', FILTER_SANITIZE_NUMBER_INT);
			}

			$data = [
				'user_id' => $id,
				'member_name' => $request->getPost('member_name', FILTER_SANITIZE_STRING),
				'relation' => $request->getPost('relation', FILTER_SANITIZE_STRING),
				'date_of_birth' => normalize_date_to_db($request->getPost('date_of_birth', FILTER_SANITIZE_STRING)),
				'occupation' => $request->getPost('occupation', FILTER_SANITIZE_STRING),
				'phone_number' => $request->getPost('phone_number', FILTER_SANITIZE_STRING),
				'created_at' => date('Y-m-d H:i:s')
			];
			$FamilyModel = new FamilyModel();
			$result = $FamilyModel->insert($data);
			if ($result == true) {
				$Return['result'] = lang('Employees.xin_family_added');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// delete family record
	public function delete_family()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
		if ($this->request->getPost('type') == 'delete_record') {
			if (!in_array('staff_fam4', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('_token'));
			if (!$id) {
				$Return['error'] = 'Invalid token or ID.';
			} else {
				$FamilyModel = new FamilyModel();
				$result = $FamilyModel->delete($id);
				if ($result == true) {
					$Return['result'] = lang('Employees.xin_family_deleted');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
			}
		} else {
			$Return['error'] = 'Invalid request type.';
		}
		$this->output($Return);
	}
	// update education record
	public function update_education()
	{
		$validation = \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			if (!in_array('staff_edu3', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			if (!in_array('staff_edu3', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			$validation->setRules(
				[
					'school_university' => 'required',
					'degree'            => 'required',
					'from_year'         => 'required',
					'to_year'           => 'required',
				],
				[
					'school_university' => ['required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_school_university')])],
					'degree'            => ['required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_degree')])],
					'from_year'         => ['required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_from_year')])],
					'to_year'           => ['required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_to_year')])],
				]
			);
			$validation->withRequest($this->request)->run();
			if ($validation->hasError('school_university')) {
				$Return['error'] = $validation->getError('school_university');
			} elseif ($validation->hasError('degree')) {
				$Return['error'] = $validation->getError('degree');
			} elseif ($validation->hasError('from_year')) {
				$Return['error'] = $validation->getError('from_year');
			} elseif ($validation->hasError('to_year')) {
				$Return['error'] = $validation->getError('to_year');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$data = [
				'school_university' => $this->request->getPost('school_university', FILTER_SANITIZE_STRING),
				'degree'            => $this->request->getPost('degree', FILTER_SANITIZE_STRING),
				'from_year'         => normalize_date_to_db($this->request->getPost('from_year', FILTER_SANITIZE_STRING)),
				'to_year'           => normalize_date_to_db($this->request->getPost('to_year', FILTER_SANITIZE_STRING)),
				'description'       => $this->request->getPost('description', FILTER_SANITIZE_STRING),
			];
			$EducationModel = new EducationModel();
			$result = $EducationModel->update($id, $data);
			if ($result == true) {
				$Return['result'] = lang('Employees.xin_education_updated');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// update family record
	public function update_family()
	{
		$validation = \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			if (!in_array('staff_fam3', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			$validation->setRules(
				[
					'member_name'   => 'required',
					'relation'      => 'required',
					'date_of_birth' => 'required',
				],
				[
					'member_name'   => ['required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_member_name')])],
					'relation'      => ['required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_relation')])],
					'date_of_birth' => ['required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_date_of_birth')])],
				]
			);
			$validation->withRequest($this->request)->run();
			if ($validation->hasError('member_name')) {
				$Return['error'] = $validation->getError('member_name');
			} elseif ($validation->hasError('relation')) {
				$Return['error'] = $validation->getError('relation');
			} elseif ($validation->hasError('date_of_birth')) {
				$Return['error'] = $validation->getError('date_of_birth');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$data = [
				'member_name'   => $this->request->getPost('member_name', FILTER_SANITIZE_STRING),
				'relation'      => $this->request->getPost('relation', FILTER_SANITIZE_STRING),
				'date_of_birth' => normalize_date_to_db($this->request->getPost('date_of_birth', FILTER_SANITIZE_STRING)),
				'occupation'    => $this->request->getPost('occupation', FILTER_SANITIZE_STRING),
				'phone_number'  => $this->request->getPost('phone_number', FILTER_SANITIZE_STRING),
			];
			$FamilyModel = new FamilyModel();
			$result = $FamilyModel->update($id, $data);
			if ($result == true) {
				$Return['result'] = lang('Employees.xin_family_updated');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}

	// borrowed assets list
	public function borrowed_assets_list($id = null)
	{
		if (empty($id)) {
			if ($this->request->getVar('token', FILTER_SANITIZE_STRING) != null) {
				$id = udecode($this->request->getVar('token', FILTER_SANITIZE_STRING));
			} else {
				$id = $this->request->getVar('user_id', FILTER_SANITIZE_NUMBER_INT);
			}
		}

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$AssetBorrowingModel = new AssetBorrowingModel();
		$AssetsModel = new AssetsModel();
		$UsersModel = new UsersModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		$get_data = $AssetBorrowingModel->where('employee_id', $id)->orderBy('borrowing_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {
			$asset_info = $AssetsModel->where('assets_id', $r['asset_id'])->first();
			if ($asset_info) {
				$asset_name = $asset_info['name'];
			} else {
				$asset_name = '--';
			}

			if (in_array('staff_borrow3', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_type="borrowing" data-field_id="' . uencode($r['borrowing_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('staff_borrow4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$del = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger delete-borrowing" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['borrowing_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$del = '';
			}

			$asset_name_cell = '
				' . $asset_name . '
				<div class="overlay-edit">
					' . $edit . $del . '
				</div>
			';

			// Normalisasi tampilan tanggal:
			// - Jika di DB masih "0000-00-00" atau NULL, tampilkan kosong.
			// - Kalau valid, format pakai set_date_format() supaya konsisten dengan tab Education, dll.
			$start_date = (!empty($r['start_date']) && $r['start_date'] !== '0000-00-00')
				? set_date_format($r['start_date'])
				: '';

			$end_date = (!empty($r['end_date']) && $r['end_date'] !== '0000-00-00')
				? set_date_format($r['end_date'])
				: '';

			$data[] = array(
				$asset_name_cell,
				$start_date,
				$end_date,
			);
		}
		$output = array(
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	public function add_borrowing_asset()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'add_record') {
			if (!in_array('staff_borrow2', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules(
				[
					'asset_id' => 'required',
					'start_date' => 'required',
					'end_date' => 'required',
				],
				[   // Errors
					'asset_id' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_asset_name')]),
					],
					'start_date' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_start_date')]),
					],
					'end_date' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_end_date')]),
					],
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('asset_id')) {
				$Return['error'] = $validation->getError('asset_id');
			} elseif ($validation->hasError('start_date')) {
				$Return['error'] = $validation->getError('start_date');
			} elseif ($validation->hasError('end_date')) {
				$Return['error'] = $validation->getError('end_date');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}

			$asset_id = $this->request->getPost('asset_id');
			$start_date = normalize_date_to_db($this->request->getPost('start_date'));
			$end_date = normalize_date_to_db($this->request->getPost('end_date'));
			$description = $this->request->getPost('description');
			$id = udecode($this->request->getPost('token'));

			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}

			$data = [
				'company_id' => $company_id,
				'employee_id'  => $id,
				'asset_id'  => $asset_id,
				'start_date'  => $start_date,
				'end_date'  => $end_date,
				'description'  => $description,
				'created_at' => date('Y-m-d H:i:s')
			];
			$AssetBorrowingModel = new AssetBorrowingModel();
			$result = $AssetBorrowingModel->insert($data);
			if ($result == TRUE) {
				$Return['result'] = lang('Employees.xin_borrowing_added');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// delete borrowing asset
	public function delete_borrowing_asset()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
		if ($this->request->getPost('type') == 'delete_record') {
			if (!in_array('asset_borrow4', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('_token'));
			if (!$id) {
				$Return['error'] = 'Invalid token or ID.';
			} else {
				$AssetBorrowingModel = new AssetBorrowingModel();
				$result = $AssetBorrowingModel->delete($id);
				if ($result == TRUE) {
					$Return['result'] = lang('Employees.xin_borrowing_deleted');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
			}
		} else {
			$Return['error'] = 'Invalid request type.';
		}
		$this->output($Return);
	}
	public function add_education()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'add_record') {
			if (!in_array('staff_edu2', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules(
				[
					'school_university' => 'required',
					'from_year' => 'required',
					'to_year' => 'required',
					'degree' => 'required',
				],
				[   // Errors
					'school_university' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_school_university')]),
					],
					'from_year' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_from_year')]),
					],
					'to_year' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_to_year')]),
					],
					'degree' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_degree')]),
					],
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('school_university')) {
				$Return['error'] = $validation->getError('school_university');
			} elseif ($validation->hasError('from_year')) {
				$Return['error'] = $validation->getError('from_year');
			} elseif ($validation->hasError('to_year')) {
				$Return['error'] = $validation->getError('to_year');
			} elseif ($validation->hasError('degree')) {
				$Return['error'] = $validation->getError('degree');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}

			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$data = [
				'user_id' => $id,
				'school_university' => $this->request->getPost('school_university', FILTER_SANITIZE_STRING),
				'from_year' => normalize_date_to_db($this->request->getPost('from_year', FILTER_SANITIZE_STRING)),
				'to_year' => normalize_date_to_db($this->request->getPost('to_year', FILTER_SANITIZE_STRING)),
				'degree' => $this->request->getPost('degree', FILTER_SANITIZE_STRING),
				'description' => $this->request->getPost('description', FILTER_SANITIZE_STRING),
				'created_at' => date('Y-m-d H:i:s')
			];
			$EducationModel = new EducationModel();
			$result = $EducationModel->insert($data);
			if ($result == true) {
				$Return['result'] = lang('Employees.xin_education_added');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// |||delete record|||
	public function delete_education()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
		if ($this->request->getPost('type') == 'delete_record') {
			if (!in_array('staff_edu4', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('_token'));
			if (!$id) {
				$Return['error'] = 'Invalid token or ID.';
			} else {
				$EducationModel = new EducationModel();
				$result = $EducationModel->delete($id);
				if ($result == true) {
					$Return['result'] = lang('Employees.xin_education_deleted');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
			}
		} else {
			$Return['error'] = 'Invalid request type.';
		}

		// Kembalikan response JSON ke frontend agar AJAX tidak memicu "Server Error"
		$this->output($Return);
	}
	public function update_borrowing_asset()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($this->request->getPost('type') === 'edit_record') {
			if (!in_array('staff_borrow3', staff_role_resource()) && $usession['user_type'] != 'company') {
				$Return = array('result' => '', 'error' => lang('Main.xin_error_no_permission'), 'csrf_hash' => csrf_hash());
				$this->output($Return);
			}
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules(
				[
					'asset_id' => 'required',
					'start_date' => 'required',
					'end_date' => 'required',
				],
				[   // Errors
					'asset_id' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_asset_name')]),
					],
					'start_date' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_start_date')]),
					],
					'end_date' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_end_date')]),
					],
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('asset_id')) {
				$Return['error'] = $validation->getError('asset_id');
			} elseif ($validation->hasError('start_date')) {
				$Return['error'] = $validation->getError('start_date');
			} elseif ($validation->hasError('end_date')) {
				$Return['error'] = $validation->getError('end_date');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}

			$asset_id = $this->request->getPost('asset_id');
			$start_date = normalize_date_to_db($this->request->getPost('start_date'));
			$end_date = normalize_date_to_db($this->request->getPost('end_date'));
			$description = $this->request->getPost('description');
			$id = udecode($this->request->getPost('token'));

			$data = [
				'asset_id'  => $asset_id,
				'start_date'  => $start_date,
				'end_date'  => $end_date,
				'description'  => $description,
			];
			$AssetBorrowingModel = new AssetBorrowingModel();
			$result = $AssetBorrowingModel->update($id, $data);
			if ($result == TRUE) {
				$Return['result'] = lang('Employees.xin_borrowing_updated');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}

	// sign_contract
	public function sign_contract()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$EmployeeContractModel = new EmployeeContractModel();
		$UsersModel = new UsersModel();

		if ($this->request->getPost('type') === 'sign_contract') {
			$user_id = udecode($this->request->getPost('token'));
			$signature_base64 = $this->request->getPost('signature');
			$contract_text = $this->request->getPost('contract_text');

			if (empty($signature_base64)) {
				$Return['error'] = "Tanda tangan tidak boleh kosong.";
			} else {
				$data = [
					'user_id' => $user_id,
					'contract_text' => $contract_text,
					'signature_base64' => $signature_base64,
					'signed_at' => date('Y-m-d H:i:s'),
					'ip_address' => $request->getIPAddress(),
				];
				$result = $EmployeeContractModel->insert($data);
				if ($result) {
					$Return['result'] = "Kontrak berhasil ditandatangani secara digital.";
				} else {
					$Return['error'] = "Gagal menyimpan tanda tangan.";
				}
			}
			$Return['csrf_hash'] = csrf_hash();
			echo json_encode($Return);
			exit;
		}
	}

	public function print_contract()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$EmployeeContractModel = new EmployeeContractModel();
		$UsersModel = new UsersModel();
		$StaffdetailsModel = new StaffdetailsModel();
		$SystemModel = new SystemModel();

		$user_id = udecode($this->request->uri->getSegment(4));
		$signed_contract = $EmployeeContractModel->where('user_id', $user_id)->first();

		if (!$signed_contract) {
			return redirect()->to(site_url('erp/staff-list'));
		}

		$user_info = $UsersModel->where('user_id', $user_id)->first();
		$employee_detail = $StaffdetailsModel->where('user_id', $user_id)->first();
		$xin_system = $SystemModel->where('setting_id', 1)->first();

		$data = [
			'title' => 'Print Kontrak - ' . $user_info['first_name'] . ' ' . $user_info['last_name'],
			'signed_contract' => $signed_contract,
			'user_info' => $user_info,
			'employee_detail' => $employee_detail,
			'xin_system' => $xin_system
		];

		return view('erp/employees/print_contract', $data);
	}

	/**
	 * Hapus data pengiriman laptop dari list kurir (superadmin only)
	 * Endpoint: POST erp/employees/delete_courier_delivery
	 */
	public function delete_courier_delivery()
	{
		$Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

		$session  = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			$Return['error'] = 'Unauthorized';
			return $this->response->setJSON($Return);
		}

		$UsersModel = new UsersModel();
		$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		// Hanya admin / company / superadmin
		if (!$user_info || ($user_info['user_type'] === 'staff' && ($user_info['user_role_id'] ?? 0) != 1)) {
			$Return['error'] = 'Hanya admin / superadmin yang dapat menghapus data ini.';
			return $this->response->setJSON($Return);
		}

		$rental_id = (int) $this->request->getPost('rental_id');
		if (!$rental_id) {
			$Return['error'] = 'ID tidak valid.';
			return $this->response->setJSON($Return);
		}

		$db = \Config\Database::connect();

		// Hapus kurir_id dari record rental (unlink kurir, bukan hapus rental)
		$updated = $db->table('ci_rentals')
			->where('rental_id', $rental_id)
			->update(['kurir_id' => null]);

		if ($updated) {
			$Return['result'] = 'success';
		} else {
			$Return['error'] = 'Gagal menghapus data atau data tidak ditemukan.';
		}

		return $this->response->setJSON($Return);
	}
}
