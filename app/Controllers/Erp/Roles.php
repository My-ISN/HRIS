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

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;

class Roles extends BaseController
{

	public function index()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$can_access_roles = ($user_info['user_type'] == 'company' || in_array("role1", staff_role_resource()) || in_array("profile_completeness", staff_role_resource()));
		if (!$can_access_roles && !empty($user_info['user_role_id'])) {
			$role_row = $RolesModel->where('role_id', $user_info['user_role_id'])->first();
			if ($role_row && ((string)($role_row['role_access'] ?? '') === '1' || stripos($role_row['role_name'] ?? '', 'super admin') !== false || stripos($role_row['role_name'] ?? '', 'superadmin') !== false)) {
				$can_access_roles = true;
			}
		}
		if (!$can_access_roles) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Users.xin_staff_roles') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'staff_roles';
		$data['breadcrumbs'] = lang('Users.xin_staff_roles');

		$data['subview'] = view('erp/staff_roles/staff_role_list', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	// |||add record|||
	public function add_role()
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
				'role_name' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Users.xin_role_error_role_name')]
				],
				'role_access' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Users.xin_role_error_access')]
				]
			];

			if (!$this->validate($rules)) {
				$ruleErrors = [
					"role_name" => $validation->getError('role_name'),
					"role_access" => $validation->getError('role_access')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				// FIX: Use Safe Filter
				$role_name = $this->request->getPost('role_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
				$role_access = $this->request->getPost('role_access', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

				// Handle Resources Array
				$resources = $this->request->getPost('role_resources');
				$role_resources = '';
				if (!empty($resources) && is_array($resources)) {
					$rentalKeys = ['rental1','rental_client','rental2','rental3','rental4','rental_stats','rental_unit_laptop','rental_clients','rental_checking','rental_agreement','rental_guarantees','rental_prices','rental_shipping','rental_reviews','rental_sources','rental_invoice_paid','rental_invoice_unpaid'];
					if (!in_array('rent_plan', $resources) && array_intersect($resources, $rentalKeys)) {
						$resources[] = 'rent_plan';
					}
					// Kurir auto-sync
					if (in_array('hr_kurir', $resources) && !in_array('kurir1', $resources)) {
						$resources[] = 'kurir1';
					}
					if (in_array('kurir1', $resources) && !in_array('hr_kurir', $resources)) {
						$resources[] = 'hr_kurir';
					}
					// Hutang auto-sync
					if (in_array('hr_hutang', $resources) && !in_array('hutang1', $resources)) {
						$resources[] = 'hutang1';
					}
					if (in_array('hutang1', $resources) && !in_array('hr_hutang', $resources)) {
						$resources[] = 'hr_hutang';
					}
					// Mobile Notes auto-sync
					if (in_array('mobile_notes_enable', $resources) && !in_array('mobile_notes_view', $resources)) {
						$resources[] = 'mobile_notes_view';
					}
					if (in_array('mobile_notes_view', $resources) && !in_array('mobile_notes_enable', $resources)) {
						$resources[] = 'mobile_notes_enable';
					}
					// Autopay auto-sync
					if (in_array('autopay1_cat', $resources) && !in_array('autopay1', $resources)) {
						$resources[] = 'autopay1';
					}
					if (in_array('autopay1', $resources) && !in_array('autopay1_cat', $resources)) {
						$resources[] = 'autopay1_cat';
					}
					// Auto include header widgets for Super Admin / All Menu Access
					if ((string)$role_access === '1' || stripos($role_name, 'admin') !== false) {
						if (!in_array('employee_search', $resources)) $resources[] = 'employee_search';
						if (!in_array('profile_completeness', $resources)) $resources[] = 'profile_completeness';
						if (!in_array('quick_access', $resources)) $resources[] = 'quick_access';
					}
					$role_resources = implode(',', $resources);
				}

				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

				$data = [
					'role_name' => $role_name,
					'company_id'  => $company_id,
					'role_access'  => $role_access,
					'role_resources'  => $role_resources,
					'created_at' => date('d-m-Y h:i:s')
				];

				$RolesModel = new RolesModel();
				$result = $RolesModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Users.xin_strole_success_added');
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
	public function update_role()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');

		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();

			$rules = [
				'role_name' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Users.xin_role_error_role_name')]
				],
				'role_access' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Users.xin_role_error_access')]
				]
			];

			if (!$this->validate($rules)) {
				$ruleErrors = [
					"role_name" => $validation->getError('role_name'),
					"role_access" => $validation->getError('role_access')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				// FIX: Use Safe Filter & Resilient ID Resolution
				$role_name = $this->request->getPost('role_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
				$role_access = $this->request->getPost('role_access', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
				$token = $this->request->getPost('token', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
				$plain_id = $this->request->getPost('role_id_plain');

				$id = 0;
				if (!empty($plain_id) && is_numeric($plain_id)) {
					$id = (int)$plain_id;
				} elseif (is_numeric($token)) {
					$id = (int)$token;
				} else {
					$decoded = udecode($token);
					if (empty($decoded)) {
						$decoded = udecode(str_replace(' ', '+', $token));
					}
					if (!empty($decoded) && is_numeric($decoded)) {
						$id = (int)$decoded;
					}
				}

				// Handle Resources Array
				$resources = $this->request->getPost('role_resources');
				$role_resources = '';
				if (!empty($resources) && is_array($resources)) {
					$rentalKeys = ['rental1','rental_client','rental2','rental3','rental4','rental_stats','rental_unit_laptop','rental_clients','rental_checking','rental_agreement','rental_guarantees','rental_prices','rental_shipping','rental_reviews','rental_sources','rental_invoice_paid','rental_invoice_unpaid'];
					if (!in_array('rent_plan', $resources) && array_intersect($resources, $rentalKeys)) {
						$resources[] = 'rent_plan';
					}
					// Kurir auto-sync
					if (in_array('hr_kurir', $resources) && !in_array('kurir1', $resources)) {
						$resources[] = 'kurir1';
					}
					if (in_array('kurir1', $resources) && !in_array('hr_kurir', $resources)) {
						$resources[] = 'hr_kurir';
					}
					// Hutang auto-sync
					if (in_array('hr_hutang', $resources) && !in_array('hutang1', $resources)) {
						$resources[] = 'hutang1';
					}
					if (in_array('hutang1', $resources) && !in_array('hr_hutang', $resources)) {
						$resources[] = 'hr_hutang';
					}
					// Mobile Notes auto-sync
					if (in_array('mobile_notes_enable', $resources) && !in_array('mobile_notes_view', $resources)) {
						$resources[] = 'mobile_notes_view';
					}
					if (in_array('mobile_notes_view', $resources) && !in_array('mobile_notes_enable', $resources)) {
						$resources[] = 'mobile_notes_enable';
					}
					// Autopay auto-sync
					if (in_array('autopay1_cat', $resources) && !in_array('autopay1', $resources)) {
						$resources[] = 'autopay1';
					}
					if (in_array('autopay1', $resources) && !in_array('autopay1_cat', $resources)) {
						$resources[] = 'autopay1_cat';
					}
					// Auto include header widgets for Super Admin / All Menu Access
					if ((string)$role_access === '1' || stripos($role_name, 'admin') !== false) {
						if (!in_array('employee_search', $resources)) $resources[] = 'employee_search';
						if (!in_array('profile_completeness', $resources)) $resources[] = 'profile_completeness';
						if (!in_array('quick_access', $resources)) $resources[] = 'quick_access';
					}
					$role_resources = implode(',', $resources);
				}

				$data = [
					'role_name' => $role_name,
					'role_access'  => $role_access,
					'role_resources'  => $role_resources
				];

				$RolesModel = new RolesModel();
				$result = $RolesModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Users.xin_strole_success_updated');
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

	// read record
	public function read_role()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();

		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}

		// Support both: encrypted token (field_id) and plain role_id (role_id_plain)
		$field_id   = $request->getGet('field_id');
		$plain_id   = $request->getGet('role_id_plain');

		$RolesModel = new \App\Models\RolesModel();
		$usession   = $session->get('sup_username');
		$UsersModel = new \App\Models\UsersModel();
		$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		$role_id = 0;
		if (!empty($plain_id) && is_numeric($plain_id)) {
			$role_id = (int)$plain_id;
		} elseif (!empty($field_id)) {
			if (is_numeric($field_id)) {
				$role_id = (int)$field_id;
			} else {
				$decoded = udecode($field_id);
				if (empty($decoded)) {
					$decoded = udecode(str_replace(' ', '+', $field_id));
				}
				if (!empty($decoded) && is_numeric($decoded)) {
					$role_id = (int)$decoded;
				}
			}
		}

		if ($role_id > 0) {
			$role = $RolesModel->where('role_id', $role_id)->first();
			if (!empty($role)) {
				$data = [
					'field_id' => uencode($role_id),
					'role_id_plain' => $role_id,
					'result' => $role
				];
				return view('erp/staff_roles/dialog_role', $data);
			}
		}

		return $this->response->setBody('<div class="modal-header"><h5 class="modal-title">Error</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body"><div class="alert alert-danger">Role tidak ditemukan.</div></div>');
	}


	// record list
	public function staff_roles_list()
	{
		$session    = \Config\Services::session();
		$usession   = $session->get('sup_username');
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] === 'staff') {
			$roles = $RolesModel
				->where('company_id', $user_info['company_id'])
				->orderBy('role_id', 'ASC')
				->findAll();
		} elseif ($user_info['user_type'] === 'company') {
			$roles = $RolesModel
				->where('company_id', $usession['sup_user_id'])
				->orderBy('role_id', 'ASC')
				->findAll();
		} else {
			// super_user — tampilkan semua
			$roles = $RolesModel->orderBy('role_id', 'ASC')->findAll();
		}

		$main_resources = [
			'attendance'           => lang('Dashboard.left_attendance'),
			'hr_projects'          => lang('Dashboard.left_projects'),
			'projects_calendar'    => lang('Projects.xin_projects_calendar'),
			'projects_sboard'      => lang('Projects.xin_projects_kanban_board'),
			'hr_tasks'             => lang('Dashboard.left_tasks'),
			'tasks_calendar'       => lang('Dashboard.xin_tasks_calendar'),
			'tasks_sboard'         => lang('Dashboard.xin_tasks_sboard'),
			'hr_payroll'           => lang('Dashboard.left_payroll'),
			'hr_bonus'             => 'Bonus',
			'bonus1'               => 'Bonus',
			'bonus_indicators'     => 'Bonus Indicators',
			'bonus_monthly'        => 'Bonus Monthly Evaluation',
			'bonus_yearly'         => 'Bonus Yearly Recap & Payment',
			'hr_helpdesk'          => lang('Dashboard.dashboard_helpdesk'),
			'hr_training'          => lang('Dashboard.left_training'),
			'hr_assets'            => lang('Dashboard.xin_assets'),
			'asset_borrow1'        => lang('Employees.xin_borrowing_goods'),
			'hr_awards'            => lang('Dashboard.left_awards'),
			'hr_travel'            => lang('Dashboard.left_travels'),
			'hr_leave'             => 'Pengajuan & Sisa Cuti',
			'overtime_req1'        => lang('Dashboard.xin_overtime_request'),
			'hr_complaints'        => lang('Dashboard.left_complaints'),
			'hr_resignations'      => lang('Dashboard.left_resignations'),
			'hr_disciplinary'      => lang('Dashboard.left_warnings'),
			'hr_transfers'         => lang('Dashboard.left_transfers'),
			'hr_settings'          => lang('Main.left_settings'),
			'hr_inventory_control' => lang('Inventory.xin_inventory_control'),
			'custom_fields'        => lang('Main.xin_custom_fields'),
			'inventory'            => lang('Inventory.xin_inventory_aja'),
			'profile_completeness' => lang('Dashboard.dashboard_profile_complete'),
			'hr_staff'             => lang('Dashboard.dashboard_employees'),
			'hr_ats'               => lang('Recruitment.xin_recruitment_ats'),
			'core_hr'              => lang('Dashboard.dashboard_core_hr'),
			'attendance'           => lang('Dashboard.left_attendance'),
			'all_employee_monthly_report' => 'Report All Employee',
			'hr_finance'           => lang('Dashboard.xin_hr_finance'),
			'hr_talent'            => lang('Dashboard.left_talent_management'),
			'hr_clients'           => lang('Projects.xin_manage_clients'),
			'hr_leads'             => lang('Dashboard.xin_leads'),
			'hr_invoices'          => 'Personal Invoice',
			'estimate1'            => lang('Dashboard.xin_estimates'),
			'estimate8'            => 'Work Log: Lihat Se-Departemen',
			'hr_events'            => lang('Dashboard.xin_hr_events'),
			'hr_conference'        => lang('Dashboard.xin_hr_meetings'),
			'hr_holidays'          => lang('Dashboard.left_holidays'),
			'hr_visitors'          => lang('Main.xin_visitor_book'),
			'hr_files'             => lang('Dashboard.xin_upload_files'),
			'todo_ist'             => lang('Main.xin_todo_ist'),
			'system_calendar'      => lang('Dashboard.xin_system_calendar'),
			'system_reports'       => lang('Dashboard.xin_system_reports'),
			'chat'                 => lang('Chat'),
			'notif' 			   => lang('Dashboard.left_notif'),
			'coin' 				   => lang('Dashboard.left_coin'),
			'user_login' 		   => lang('Dashboard.left_login'),
			'hr_bugs'              => 'Bugs',
			'bug1'                 => 'Bugs: Enable Module',
			'bug2'                 => 'Bugs: Create',
			'bug3'                 => 'Bugs: Edit',
			'bug4'                 => 'Bugs: Delete',
			'hr_hutang'            => 'Piutang & Hutang Perusahaan',
			'hutang1'              => 'Piutang & Hutang: Enable',
			'hutang2'              => 'Piutang & Hutang: Tambah',
			'hutang3'              => 'Piutang & Hutang: Edit',
			'hutang4'              => 'Piutang & Hutang: Hapus',
			'hr_budget_expense'    => 'Budget & Expenses',
			'bgt_dash'              => 'Budget & Expenses: Dashboard Enable',
			'bgt1'                  => 'Budget & Expenses: Budgets View',
			'bgt2'                  => 'Budget & Expenses: Budgets Add',
			'bgt3'                  => 'Budget & Expenses: Budgets Edit',
			'bgt4'                  => 'Budget & Expenses: Budgets Delete',
			'exp1'                  => 'Budget & Expenses: Expenses View',
			'exp2'                  => 'Budget & Expenses: Expenses Add',
			'exp3'                  => 'Budget & Expenses: Expenses Edit',
			'exp4'                  => 'Budget & Expenses: Expenses Delete',
			'employee_search'      => 'Pencarian Karyawan (Header)',
			'quick_access'         => 'Quick Access (Header)',
			'exp_app'               => 'Budget & Expenses: Expense Approvals',
			'rent_plan'            => lang('Dashboard.rent_plan'),
			'mobile_rent_plan_enable' => 'Mobile: Rent Plan (Enable)',
			'mobile_rent_plan_view'   => 'Mobile: Rent Plan (View)',
			'mobile_rent_plan_add'    => 'Mobile: Rent Plan (Add)',
			'mobile_rent_plan_delete' => 'Mobile: Rent Plan (Delete)',
			'mobile_app1'             => 'Mobile: Mobile App (Enable)',
			'mobile_app2'             => 'Mobile: Mobile App (Add)',
			'mobile_app3'             => 'Mobile: Mobile App (Delete)',
			'rental1'              => 'Laptop Rental: View All (Admin/Staff)',
			'rental_client'        => 'Laptop Rental: View Client (Data Sendiri)',
			'rental2'              => 'Laptop Rental: Tambah Rental',
			'rental3'              => 'Laptop Rental: Edit Rental',
			'rental4'              => 'Laptop Rental: Hapus Rental',
			'rental_stats'         => 'Laptop Rental: Lihat Pendapatan & Deposit (Income)',
			'rental_unit_laptop'   => 'Laptop Rental: Lihat Status & Unit Laptop',
			'rental_tab_new'       => 'Laptop Rental: Tab New Client',
			'rental_tab_pending'   => 'Laptop Rental: Tab Pending',
			'rental_tab_masalah'   => 'Laptop Rental: Tab Client Masalah',
			'rental_tab_completed' => 'Laptop Rental: Tab Old Client',
			'rental_det_dokumen'   => 'Laptop Rental: Detail View Dokumen',
			'rental_det_invoice'   => 'Laptop Rental: Detail Lihat Invoice',
			'rental_det_handover'  => 'Laptop Rental: Detail Handover',
			'rental_det_perjanjian'=> 'Laptop Rental: Detail Perjanjian Sewa',
			'rental_det_bayar'     => 'Laptop Rental: Detail Ubah Status Pembayaran',
			'rental_det_denda'     => 'Laptop Rental: Detail Ubah Status Denda',
			'rental_det_approve'   => 'Laptop Rental: Detail Ubah Status Approve',
			'rental_det_status'    => 'Laptop Rental: Detail Ubah Status Rental',
			'rental_det_foto_pengembalian' => 'Laptop Rental: Detail Foto Pengembalian',
			'my_invoices'          => 'Laptop Rental: Billing Invoice',
			'rental_clients'       => 'Laptop Rental: Manage Clients',
			'rental_checking'      => 'Laptop Rental: Checking',
			'rental_agreement'     => 'Laptop Rental: Rental Agreement',
			'rental_guarantees'    => 'Laptop Rental: Guarantees',
			'rental_prices'        => 'Laptop Rental: Rental Prices',
			'rental_invoice_paid'  => 'Laptop Rental: Invoice Paid',
			'rental_invoice_unpaid'=> 'Laptop Rental: Invoice Unpaid',
			'rental_shipping'      => 'Laptop Rental: Shipping Cost',
			'laptop_unit1'         => 'Unit Laptop: Enable',
			'laptop_unit2'         => 'Unit Laptop: Add',
			'laptop_unit3'         => 'Unit Laptop: Edit',
			'laptop_unit4'         => 'Unit Laptop: Delete',
			'creative_status'      => 'Creative Ideas: Status Field', // Added this so it shows in list!
			'creative_ideas_widget'=> 'Creative Ideas: Widget Dashboard',
			'pass_account'         => 'Password: Account Tab',
			'pass_services'         => 'Password: Services Tab',
			'mobile_pass_account'  => 'Mobile: Password Manager',
			'all_employee_monthly_report' => 'Report All Employee',
			'individual_attendance' => 'Attendance: Individual Only',
			'mindmap'              => 'Mind Map',
			'mindmap_view'         => 'Mind Map: Lihat',
			'mindmap_add'          => 'Mind Map: Tambah',
			'mindmap_edit'         => 'Mind Map: Edit',
			'mindmap_delete'       => 'Mind Map: Hapus',
			'quicksend'            => 'QuickSend',
			'quicksend_manage'     => 'QuickSend: Kelola Kontak',
			'hr_kurir'             => 'Laporan Kurir',
			'kurir1'               => 'Laporan Kurir: Enable',
			'notes'                => 'Notes',
			'mobile_notes_enable'  => 'Mobile: Notes (Enable)',
			'mobile_notes_view'    => 'Mobile: Notes (View)',
			'mobile_notes_add'     => 'Mobile: Notes (Add)',
			'mobile_notes_delete'  => 'Mobile: Notes (Delete)',
			'autopay1_cat'         => 'Pembayaran Otomatis',
			'autopay1'             => 'Pembayaran Otomatis: View',
			'autopay2'             => 'Pembayaran Otomatis: Tambah',
			'autopay3'             => 'Pembayaran Otomatis: Edit',
			'autopay4'             => 'Pembayaran Otomatis: Hapus',
			'autopay5'             => 'Pembayaran Otomatis: Eksekusi',
		];

		$data = [];
		foreach ($roles as $r) {
			$isProtected = in_array(strtoupper(trim($r['role_name'])), ['MANAGE USER', 'CLIENT ROLE', 'CLIENT ROLE MANAGE USER']);

			$edit = '<span data-toggle="tooltip" title="' . lang('Main.xin_edit') . '">'
				. '<button class="btn btn-sm btn-light-primary" data-toggle="modal" '
				. 'data-target=".edit-modal-data" data-field_id="' . uencode($r['role_id']) . '" data-role-id-plain="' . (int)$r['role_id'] . '">'
				. '<i class="feather icon-edit"></i></button></span>';
			$delete = $isProtected
				? '<span data-toggle="tooltip" title="Role ini dilindungi, tidak bisa dihapus">'
					. '<button class="btn btn-sm btn-light-secondary" disabled style="opacity:0.4;cursor:not-allowed;">'
					. '<i class="feather icon-lock"></i></button></span>'
				: '<span data-toggle="tooltip" title="' . lang('Main.xin_delete') . '">'
					. '<button class="btn btn-sm btn-light-danger delete" data-toggle="modal" '
					. 'data-target=".delete-modal" data-record-id="' . uencode($r['role_id']) . '">'
					. '<i class="feather icon-trash-2"></i></button></span>';
			$preview = '<span data-toggle="tooltip" title="Preview Role — buka di tab baru">'
				. '<button type="button" class="btn btn-sm btn-light-success btn-preview-role" data-role-id="' . (int)$r['role_id'] . '">'
				. '<i class="feather icon-eye"></i></button></span> ';
			$combhr = $preview . $edit . $delete;

			$role_access = ($r['role_access'] == 1) ? lang('Users.xin_role_all_menu') : lang('Users.xin_role_cmenu');

			$resources_display = '';
			if (!empty($r['role_resources'])) {
				$keys = explode(',', $r['role_resources']);
				$labels = [];
				foreach ($keys as $key) {
					if (isset($main_resources[$key])) {
						$labels[] = $main_resources[$key];
					}
				}
				sort($labels);
				// Tampilkan sebagai grid rata dengan container bertinggi seragam
				$cells = '';
				foreach ($labels as $label) {
					$cells .= '<div style="width:19%;min-width:85px;box-sizing:border-box;padding:2px 3px">'
						. '<span style="display:block;background:#EEF2FF;color:#3730A3;border:1px solid #C7D2FE;border-radius:4px;font-size:10.5px;padding:3px 5px;text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="' . htmlspecialchars($label) . '">'
						. htmlspecialchars($label)
						. '</span></div>';
				}
				$resources_display = '<div class="role-badges-container">' . $cells . '</div>';
			} else {
				$resources_display = '<div class="role-badges-container text-muted small" style="align-items:center;justify-content:center;">Semua Menu Akses</div>';
			}

			$role_name = '
                ' . $r['role_name'] . '
                <div class="overlay-edit">' . $combhr . '</div>
            ';
			$data[] = [
				$role_name,
				$role_access,
				$resources_display
			];
		}

		return $this->response->setJSON(['data' => $data]);
	}


	// ── PREVIEW LOGIN ─────────────────────────────────────────────────────────
	// Dipanggil dari admin — buat token, simpan di DB, buka tab baru
	public function preview_login($role_id = 0)
	{
		$session  = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}

		$UsersModel = new UsersModel();
		$RolesModel = new RolesModel();
		$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		if ($user_info['user_type'] !== 'company') {
			die('Hanya admin perusahaan yang bisa preview role.');
		}

		$company_id = $usession['sup_user_id'];
		$role       = $RolesModel->where('role_id', (int)$role_id)->where('company_id', $company_id)->first();
		if (!$role) { die('Role tidak ditemukan.'); }

		// Cari staff aktif dengan role ini, fallback ke staff pertama
		$preview_user = $UsersModel
			->where('company_id', $company_id)->where('user_type', 'staff')
			->where('user_role_id', (int)$role_id)->where('is_active', 1)->first();
		if (!$preview_user) {
			$preview_user = $UsersModel
				->where('company_id', $company_id)->where('user_type', 'staff')
				->where('is_active', 1)->first();
		}
		if (!$preview_user) {
			die('Tidak ada staff aktif untuk preview. Tambahkan minimal 1 staff terlebih dahulu.');
		}

		// Buat token — simpan di ci_erp_settings sebagai JSON sementara (tidak ganggu session)
		$token = bin2hex(random_bytes(24));
		$payload = json_encode([
			'role_id'          => (int)$role_id,
			'role_name'        => $role['role_name'],
			'user_id'          => $preview_user['user_id'],
			'original_role_id' => $preview_user['user_role_id'],
			'company_id'       => $company_id,
			'expires_at'       => time() + 300,
		]);

		// Simpan token di writable/cache — TIDAK menyentuh session sama sekali
		$cache_file = WRITEPATH . 'cache/preview_token_' . $token . '.json';
		$write_ok = @file_put_contents($cache_file, $payload);

		if ($write_ok === false) {
			// Fallback: simpan di session admin (aman karena preview_enter di tab baru
			// akan tetap baca dari session yang sama sebelum admin refresh)
			$session->set('preview_token_' . $token, $data ?? json_decode($payload, true));
		}

		// Bersihkan output buffer agar tidak ada HTML/warning yang corrupt JSON
		if (ob_get_level()) { ob_clean(); }

		return $this->response->setJSON([
			'url' => site_url('erp/roles/preview_enter/' . $token),
		]);
	}

	// ── PREVIEW ENTER ─────────────────────────────────────────────────────────
	// Di tab baru: baca token dari URL, set cookie preview, redirect ke desk
	public function preview_enter($token = '')
	{
		if (empty($token)) {
			die('<div style="font-family:sans-serif;text-align:center;padding:60px">Token tidak valid.</div>');
		}

		$cache_file = WRITEPATH . 'cache/preview_token_' . $token . '.json';
		$data = null;

		if (file_exists($cache_file)) {
			$data = json_decode(file_get_contents($cache_file), true);
			@unlink($cache_file);
		} else {
			// Fallback: baca dari CI4 session (jika file cache gagal tulis)
			$sess_admin = \Config\Services::session();
			$data = $sess_admin->get('preview_token_' . $token);
			$sess_admin->remove('preview_token_' . $token);
		}

		if (!$data || time() > ($data['expires_at'] ?? 0)) {
			die('<div style="font-family:sans-serif;text-align:center;padding:60px;color:#e53e3e;font-size:18px">⚠️ Token preview tidak valid atau kadaluarsa.<br><br><a href="javascript:window.close()" style="color:#4f46e5">Tutup tab ini</a></div>');
		}

		$UsersModel = new UsersModel();
		$RolesModel = new RolesModel();
		$preview_user = $UsersModel->where('user_id', $data['user_id'])->first();
		$role         = $RolesModel->where('role_id',  $data['role_id'])->first();
		if (!$preview_user || !$role) {
			die('Data user/role tidak ditemukan.');
		}

		// Override role di DB
		$UsersModel->update($preview_user['user_id'], ['user_role_id' => $data['role_id']]);

		// Simpan data preview ke file cache baru (pakai session_id sebagai key)
		$preview_id    = bin2hex(random_bytes(16));
		$preview_cache = WRITEPATH . 'cache/preview_sess_' . $preview_id . '.json';
		$preview_payload = json_encode([
			'active'           => true,
			'role_name'        => $role['role_name'],
			'role_id'          => $data['role_id'],
			'user_id'          => $preview_user['user_id'],
			'original_role_id' => $data['original_role_id'],
			'sup_user_id'      => $preview_user['user_id'],
			'sup_username'     => $preview_user['username'],
			'sup_email'        => $preview_user['email'],
			'expires_at'       => time() + 1800,
		]);
		file_put_contents($preview_cache, $preview_payload);

		// Set cookie 'ci_preview_id' — cookie ini TERPISAH dari ci_session
		// Hanya tab ini yang akan kirim cookie ini di setiap request
		setcookie('ci_preview_id', $preview_id, [
			'expires'  => time() + 1800,
			'path'     => '/',
			'httponly' => true,
			'samesite' => 'Lax',
		]);

		// Set juga CI4 session untuk tab ini agar bisa akses halaman
		// Ini AMAN karena tab baru dari window.open mendapat session CI4 kosong
		// (browser kirim cookie ci_session yang sama, tapi data session admin
		//  tidak akan tertimpa karena kita hanya SET, tidak DESTROY)
		$session = \Config\Services::session();
		$session->set('sup_username', [
			'sup_user_id'  => $preview_user['user_id'],
			'sup_username' => $preview_user['username'],
			'sup_email'    => $preview_user['email'],
		]);
		$session->set('sup_user_id', [
			'sup_user_id'  => $preview_user['user_id'],
			'sup_username' => $preview_user['username'],
			'sup_email'    => $preview_user['email'],
		]);
		$session->set('preview_mode', [
			'active'           => true,
			'role_name'        => $role['role_name'],
			'role_id'          => $data['role_id'],
			'user_id'          => $preview_user['user_id'],
			'original_role_id' => $data['original_role_id'],
			'preview_id'       => $preview_id,
		]);

		return redirect()->to(site_url('erp/desk'));
	}


	// ── PREVIEW EXIT ──────────────────────────────────────────────────────────
	public function preview_exit()
	{
		$session      = \Config\Services::session();
		$preview_mode = $session->get('preview_mode');

		if (!empty($preview_mode['active'])) {
			// Restore role asli staff di DB
			$UsersModel = new UsersModel();
			$UsersModel->update($preview_mode['user_id'], [
				'user_role_id' => $preview_mode['original_role_id'],
			]);

			// Hapus file cache preview
			if (!empty($preview_mode['preview_id'])) {
				$pfile = WRITEPATH . 'cache/preview_sess_' . $preview_mode['preview_id'] . '.json';
				@unlink($pfile);
			}
		}

		// Hapus cookie preview
		setcookie('ci_preview_id', '', time() - 3600, '/');

		// Hapus data session preview — TANPA destroy()
		$session->remove('preview_mode');
		$session->remove('sup_username');
		$session->remove('sup_user_id');

		// Tutup tab ini saja
		$html = '<!DOCTYPE html><html><head><title>Keluar Preview</title></head><body>';
		$html .= '<script>';
		$html .= 'window.close();';
		$html .= 'setTimeout(function(){';
		$html .= 'document.body.innerHTML = "<div style=\'font-family:sans-serif;text-align:center;padding:80px;color:#374151\'><h2 style=\'color:#10b981\'>&#10003; Preview Selesai</h2><p>Role sudah dikembalikan ke semula.</p><p style=\'color:#6b7280;font-size:13px\'>Silakan tutup tab ini secara manual.</p></div>";';
		$html .= '}, 300);';
		$html .= '</script></body></html>';
		echo $html;
		exit;
	}

	// delete record
	public function delete_role()
	{
		if ($this->request->getPost('type') == 'delete_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			// FIX: Replaced FILTER_SANITIZE_STRING
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
			$Return['csrf_hash'] = csrf_hash();
			$RolesModel = new RolesModel();
			$UsersModel = new UsersModel();
			$SystemModel = new SystemModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$system_info = $SystemModel->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}

			// Cek role yang akan dihapus
			$roleToDelete = $RolesModel->find($id);
			$protectedRoles = ['MANAGE USER', 'CLIENT ROLE', 'CLIENT ROLE MANAGE USER'];
			if ($roleToDelete && in_array(strtoupper(trim($roleToDelete['role_name'])), $protectedRoles)) {
				$Return['error'] = 'Role "' . $roleToDelete['role_name'] . '" dilindungi dan tidak dapat dihapus.';
			} elseif ($id == $system_info["default_user_role"]) {
				$Return['error'] = "nuh uh";
			} else {
				$result = $RolesModel->where('role_id', $id)->where('company_id', $company_id)->delete($id);
				if ($result == TRUE) {
					$Return['result'] = lang('Users.xin_strole_success_deleted');
				} else {
					$Return['error'] = lang('Membership.xin_error_msg');
				}
			}
			$this->output($Return);
		}
	}

	// ---- PRESET METHODS ----

	public function save_preset()
	{
		$usession = session()->get('sup_username');
		$db = \Config\Database::connect();

		// Buat tabel jika belum ada
		$db->query("CREATE TABLE IF NOT EXISTS `role_presets` (
			`id` int(11) NOT NULL AUTO_INCREMENT,
			`company_id` int(11) NOT NULL,
			`preset_name` varchar(100) NOT NULL,
			`resources` text NOT NULL,
			`created_at` datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (`id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

		$name = trim($this->request->getPost('preset_name'));
		$resources = $this->request->getPost('resources');
		$company_id = $usession['sup_user_id'];

		if (empty($name) || empty($resources)) {
			return $this->response->setJSON(['success' => false, 'message' => 'Nama preset dan resources wajib diisi']);
		}

		// Update jika nama sudah ada, insert jika baru
		$existing = $db->query("SELECT id FROM role_presets WHERE company_id = ? AND preset_name = ?", [$company_id, $name])->getRow();
		if ($existing) {
			$db->query("UPDATE role_presets SET resources = ? WHERE id = ?", [$resources, $existing->id]);
		} else {
			$db->query("INSERT INTO role_presets (company_id, preset_name, resources) VALUES (?, ?, ?)", [$company_id, $name, $resources]);
		}

		return $this->response->setJSON(['success' => true, 'message' => 'Preset disimpan']);
	}

	public function get_presets()
	{
		$usession = session()->get('sup_username');
		$db = \Config\Database::connect();

		$db->query("CREATE TABLE IF NOT EXISTS `role_presets` (
			`id` int(11) NOT NULL AUTO_INCREMENT,
			`company_id` int(11) NOT NULL,
			`preset_name` varchar(100) NOT NULL,
			`resources` text NOT NULL,
			`created_at` datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (`id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

		$company_id = $usession['sup_user_id'];
		$presets = $db->query("SELECT id, preset_name, resources FROM role_presets WHERE company_id = ? ORDER BY preset_name", [$company_id])->getResultArray();
		return $this->response->setJSON($presets);
	}

	public function delete_preset()
	{
		$usession = session()->get('sup_username');
		$db = \Config\Database::connect();
		$id = $this->request->getPost('id');
		$company_id = $usession['sup_user_id'];
		$db->query("DELETE FROM role_presets WHERE id = ? AND company_id = ?", [$id, $company_id]);
		return $this->response->setJSON(['success' => true]);
	}








}
