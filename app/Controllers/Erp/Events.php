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
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\ConstantsModel;
use App\Models\EventsModel;
use App\Models\DesignationModel;

class Events extends BaseController {
	
	public function index()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		
		// [LOAD MODELS FOR STATS]
		$EventsModel = new EventsModel();
		$DesignationModel = new DesignationModel();

		$request = \Config\Services::request();
		$session = \Config\Services::session();
		
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] != 'company'){
			if(!in_array('hr_event1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}

		// --- [CALCULATE HEADER STATS] ---
		if($user_info['user_type'] == 'staff'){
			$company_id = $user_info['company_id'];
		} else {
			$company_id = $usession['sup_user_id'];
		}

		// 1. Get all events & designations
		$all_events = $EventsModel->where('company_id', $company_id)->findAll();
		$all_designations = $DesignationModel->where('company_id', $company_id)->findAll();

		// 2. Map ID to Name
		$desig_map = [];
		foreach($all_designations as $d) {
			$desig_map[$d['designation_id']] = strtoupper($d['designation_name']);
		}

		// 3. Count Events per Designation
		$counts = [];
		foreach($all_events as $ev) {
			$did = $ev['designation_id'];
			if(isset($desig_map[$did])) {
				$name = $desig_map[$did];
				if(!isset($counts[$name])) $counts[$name] = 0;
				$counts[$name]++;
			}
		}

		// 4. Format String (e.g., "ADMIN (20), STAFF (5)")
		$stats_parts = [];
		foreach($counts as $name => $count) {
			$stats_parts[] = $name . ' ( ' . $count . ' )';
		}
		
		$header_stats_text = implode(' , ', $stats_parts);
		
		// Fallback if empty
		if(empty($header_stats_text)) {
			$header_stats_text = lang('Dashboard.xin_hr_events');
		}
		
		$data['header_stats'] = $header_stats_text;
		// --------------------------------

		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_hr_events').' | '.$xin_system['application_name'];
		$data['path_url'] = 'events';
		$data['breadcrumbs'] = lang('Dashboard.xin_hr_events');
		$data['subview'] = view('erp/events/staff_events', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	public function events_calendar()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();
		
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] != 'company'){
			if(!in_array('events_calendar',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_acc_calendar').' | '.$xin_system['application_name'];
		$data['path_url'] = 'events';
		$data['breadcrumbs'] = lang('Dashboard.xin_acc_calendar');

		$data['subview'] = view('erp/events/calendar_events', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
// record list
	public function events_list()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}

		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$EventsModel = new EventsModel();
		$DesignationModel = new DesignationModel();

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		// --- [1] DETERMINE IF USER IS SUPER ADMIN / CAN SEE ALL ---
		$can_see_all = false;

		// Rule A: If User Type is 'company', they are the owner -> See All
		if ($user_info['user_type'] == 'company') {
			$can_see_all = true;
		} 
		// Rule B: If Staff has 'Super Admin' role -> See All
		else if ($user_info['user_type'] == 'staff' && !empty($user_info['user_role_id'])) {
			$user_role = $RolesModel->where('role_id', $user_info['user_role_id'])->first();
			// Check if role exists and contains 'Super Admin' (Case Insensitive)
			if ($user_role && stripos($user_role['role_name'], 'Super Admin') !== false) {
				$can_see_all = true;
			}
		}

		// --- [2] GET JOB DESK DATA ---
		if ($can_see_all) {
			// Show EVERYTHING for this company
			$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
			
			$get_data = $EventsModel
				->where('company_id', $company_id)
				->orderBy('event_id', 'ASC')
				->findAll();
		} else {
			// Show only assigned tasks
			$get_data = assigned_staff_events($usession['sup_user_id']);
		}

		// --- [3] GET DESIGNATIONS ---
		if ($can_see_all) {
			$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
			
			$desig_data = $DesignationModel
				->where('company_id', $company_id)
				->orderBy('designation_id', 'ASC')
				->findAll();
		} else {
			$desig_data = $DesignationModel
				->where('company_id', $user_info['company_id'])
				->orderBy('designation_id', 'ASC')
				->findAll();
		}

		$data = [];
		$all_employee_ids = [];

		// Mapping designation_id ke nama
		$designation_map = [];
		foreach ($desig_data as $d) {
			$designation_map[$d['designation_id']] = $d['designation_name'];
		}

		// Kumpulkan semua employee_id yang digunakan di events
		foreach ($get_data as $r) {
			if (!empty($r['employee_id']) && $r['employee_id'] != '0') {
				$ids = explode(',', $r['employee_id']);
				$all_employee_ids = array_merge($all_employee_ids, $ids);
			}
		}

		$all_employee_ids = array_unique($all_employee_ids);

		// Ambil nama semua employee yang digunakan
		$employee_names = [];
		if (!empty($all_employee_ids)) {
			$users = $UsersModel->whereIn('user_id', $all_employee_ids)->findAll();
			foreach ($users as $user) {
				$employee_names[$user['user_id']] = $user['first_name'] . ' ' . $user['last_name'];
			}
		}

		// --- SAFE PERMISSION CHECK ---
		// We get resources ONLY if we need them, preventing crashes
		$role_resources = [];
		if (!$can_see_all) {
			$role_resources = staff_role_resource();
			if(!is_array($role_resources)) $role_resources = []; // Safety net
		}

		// Bangun data untuk setiap event
		foreach ($get_data as $r) {
			$designation_name = isset($designation_map[$r['designation_id']]) ? $designation_map[$r['designation_id']] : '--';

			// Tombol edit
			// CRITICAL FIX: Check $can_see_all FIRST to avoid calling in_array() on null
			if ($can_see_all || in_array('hr_event3', $role_resources)) {
				$edit = '<span data-toggle="tooltip" title="' . lang('Main.xin_edit') . '">
					<button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"
						data-toggle="modal" data-target=".edit-modal-data"
						data-field_id="' . uencode($r['event_id']) . '">
						<i class="feather icon-edit"></i>
					</button></span>';
			} else {
				$edit = '';
			}

			// Tombol delete
			if ($can_see_all || in_array('hr_event4', $role_resources)) {
				$delete = '<span data-toggle="tooltip" title="' . lang('Main.xin_delete') . '">
					<button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete"
						data-toggle="modal" data-target=".delete-modal"
						data-record-id="' . uencode($r['event_id']) . '">
						<i class="feather icon-trash-2"></i>
					</button></span>';
			} else {
				$delete = '';
			}

			// Nama karyawan yang ditugaskan
			if (!empty($r['employee_id']) && $r['employee_id'] != '0') {
				$assigned_to = explode(',', $r['employee_id']);
				$names = [];
				foreach ($assigned_to as $eid) {
					if (isset($employee_names[$eid])) {
						$names[] = $employee_names[$eid];
					}
				}
				$multi_users = implode(', ', $names);
			} else {
				$multi_users = '--';
			}

			// Event title + badge warna
			$event_title = '<span class="badge wid-15 hei-15" style="background:' . $r['event_color'] . '">&nbsp;</span> ' . $r['event_title'];
			$combhr = $edit . $delete;

			// Tambah tombol edit/delete jika punya izin
			if ($can_see_all || in_array('hr_event3', $role_resources) || in_array('hr_event4', $role_resources)) {
				$ievent_title = '
				' . $event_title . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>';
			} else {
				$ievent_title = $event_title;
			}

			// Build staff names kolom ke-3
			$staff_display = '';
			if (!empty($r['employee_id']) && $r['employee_id'] != '0') {
				$emp_ids = array_filter(array_map('trim', explode(',', $r['employee_id'])));
				$names = [];
				foreach ($emp_ids as $eid) {
					if (isset($employee_names[$eid])) {
						$names[] = '<span class="badge badge-light-primary" style="margin:1px;font-size:11px">'
							. htmlspecialchars($employee_names[$eid]) . '</span>';
					}
				}
				if (!empty($names)) $staff_display = implode(' ', $names);
			}

			$data[] = array(
				$ievent_title,
				$designation_name,
				$staff_display
			);
		}

		$output = array(
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}

	// |||add record|||
	public function add_event() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'event_title' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'event_note' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'designation_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "event_title" => $validation->getError('event_title'),
					"event_note" => $validation->getError('event_note'),
					"designation_id" => $validation->getError('designation_id')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$event_title = $this->request->getPost('event_title',FILTER_SANITIZE_STRING);
				$event_color = $this->request->getPost('event_color',FILTER_SANITIZE_STRING);
				$event_note = $this->request->getPost('event_note',FILTER_SANITIZE_STRING);
				// designation_id sekarang array (multiple select)
				$designation_ids = $this->request->getPost('designation_id');
				if (empty($designation_ids) || !is_array($designation_ids)) {
					$Return['error'] = lang('Main.xin_error_field_text');
					$this->output($Return); exit;
				}

				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$staff_id = $usession['sup_user_id'];
					$company_id = $user_info['company_id'];
				} else {
					$post_employees = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
					if(!empty($post_employees) && is_array($post_employees)) {
						$staff_id = implode(',', $post_employees);
					} else {
						$staff_id = 0;
					}
					$company_id = $usession['sup_user_id'];
				}

				$EventsModel = new EventsModel();
				$result = false;
				// Insert satu row per designation yang dipilih
				foreach ($designation_ids as $did) {
					$data = [
						'company_id'     => $company_id,
						'employee_id'    => $staff_id,
						'event_title'    => $event_title,
						'event_color'    => $event_color,
						'event_note'     => $event_note,
						'designation_id' => (int)$did,
						'created_at'     => date('d-m-Y h:i:s')
					];
					$result = $EventsModel->insert($data);
				}
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_event_added_msg');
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
	public function update_event() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'event_title' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				// 'event_date' => [
				// 	'rules'  => 'required',
				// 	'errors' => [
				// 		'required' => lang('Main.xin_error_field_text')
				// 	]
				// ],
				// 'event_time' => [
				// 	'rules'  => 'required',
				// 	'errors' => [
				// 		'required' => lang('Main.xin_error_field_text')
				// 	]
				// ],
				'event_note' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'designation_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "event_title" => $validation->getError('event_title'),
					// "event_date" => $validation->getError('event_date'),
					// "event_time" => $validation->getError('event_time'),
					"event_note" => $validation->getError('event_note'),
					"designation_id" => $validation->getError('designation_id')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$event_title = $this->request->getPost('event_title',FILTER_SANITIZE_STRING);
				// $event_date = $this->request->getPost('event_date',FILTER_SANITIZE_STRING);
				// $event_time = $this->request->getPost('event_time',FILTER_SANITIZE_STRING);
				$event_color = $this->request->getPost('event_color',FILTER_SANITIZE_STRING);
				$event_note = $this->request->getPost('event_note',FILTER_SANITIZE_STRING);
				$designation_id = $this->request->getPost('designation_id',FILTER_SANITIZE_STRING);

				$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
				$data = [
					'event_title'  => $event_title,
					// 'event_date'  => $event_date,
					// 'event_time'  => $event_time,
					'event_color'  => $event_color,
					'event_note'  => $event_note,
					'designation_id'  => $designation_id,
				];

				$EventsModel = new EventsModel();
				$result = $EventsModel->update($id, $data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_event_updated_msg');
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
	public function read_event_record()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}
		$id = $request->getGet('field_id');
		$data = [
				'field_id' => $id,
			];
		if($session->has('sup_username')){
			return view('erp/events/dialog_events', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// delete record
	public function delete_event() {
		
		if($this->request->getPost('type')=='delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token',FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$EventsModel = new EventsModel();
			$result = $EventsModel->where('event_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_event_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
}
