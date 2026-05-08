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
use CodeIgniter\HTTP\Files\UploadedFile;

use App\Models\MainModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\TasksModel;
use App\Models\SystemModel;
use App\Models\RentalModel;
use App\Models\ProductsModel;
use App\Models\ActivityModel;
use App\Models\ProjectsModel;
use App\Models\ConstantsModel;
use App\Models\ProjectssModel;
use App\Models\DepartmentModel;
use App\Models\UsersDetailsModel;
use App\Models\ProjectbugsModel;
use App\Models\SmstemplatesModel;
use App\Models\ProjectnotesModel;
use App\Models\ProjectfilesModel;
use App\Models\EmailtemplatesModel;
use App\Models\ProjecttimelogsModel;
use App\Models\ProjectdiscussionModel;
use App\Models\ProjecttodosModel;


class Projects extends BaseController
{

	/**
	 * Render avatar tim — tampil 3 dulu, sisanya hide/show toggle
	 */
	private function teamAvatarGrid(array $userIds): string
	{
		$UsersModel = new \App\Models\UsersModel();
		$base_url   = base_url();
		$avatars    = [];

		foreach ($userIds as $uid) {
			$uid = trim($uid);
			if (empty($uid)) continue;
			$u = $UsersModel->find($uid);
			if (!$u) continue;

			$photo = $u['profile_photo'] ?? '';
			$name  = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));

			if (empty($photo) || in_array($photo, ['default.png', 'default/perbaiki_profilmu2.jpg'])) {
				$src = 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random&color=fff&rounded=true&size=36';
			} elseif (strpos($photo, 'http') === 0) {
				$src = $photo;
			} else {
				$src = $base_url . '/uploads/users/thumb/' . $photo;
			}

			$avatars[] = [
				'src'  => $src,
				'name' => $name,
			];
		}

		if (empty($avatars)) return '<span class="text-muted">-</span>';

		$visible = array_slice($avatars, 0, 3);
		$hidden  = array_slice($avatars, 3);
		$uid_key = 'tg_' . uniqid();

		$html = '<div class="team-grid">';

		// 3 avatar pertama selalu tampil
		foreach ($visible as $a) {
			$html .= '<img src="' . $a['src'] . '" title="' . htmlspecialchars($a['name'], ENT_QUOTES) . '" '
				. 'onerror="this.src=\'https://ui-avatars.com/api/?name=' . urlencode($a['name']) . '&background=random&color=fff&rounded=true&size=36\'" '
				. 'class="team-grid-avatar">';
		}

		// Sisanya hide dulu
		if (!empty($hidden)) {
			$html .= '<span class="team-hidden" id="' . $uid_key . '">';
			foreach ($hidden as $a) {
				$html .= '<img src="' . $a['src'] . '" title="' . htmlspecialchars($a['name'], ENT_QUOTES) . '" '
					. 'onerror="this.src=\'https://ui-avatars.com/api/?name=' . urlencode($a['name']) . '&background=random&color=fff&rounded=true&size=36\'" '
					. 'class="team-grid-avatar">';
			}
			$html .= '</span>';

			$count = count($hidden);
			$html .= '<span class="team-toggle-btn" onclick="toggleTeam(\'' . $uid_key . '\', this)" data-count="+' . $count . '">+' . $count . '</span>';
		}

		$html .= '</div>';
		return $html;
	}

	public function projects_dashboard()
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

		$data['subview'] = view('erp/projects/projects_dashboard', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	public function projects()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$UsersDetailsModel = new \App\Models\UsersDetailsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		// Cek login
		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		// Cek hak akses global
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}

		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.projects') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'projectss';
		$data['breadcrumbs'] = lang('Dashboard.projects');

		// Default: company bisa lihat semua
		$data['project_user_ids'] = 'all';

		// Staff selalu hanya lihat project yang assigned ke dirinya sendiri
		if ($user_info['user_type'] != 'company') {
			$data['project_user_ids'] = [(string)$user_info['user_id']];
		}

		// Tampilkan view
		$data['subview'] = view('erp/projects/projects_list', $data);
		return view('erp/layout/layout_main', $data);
	}

	public function projects_grid()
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
			if (!in_array('project1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.left_projects') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'projects_grid';
		$data['breadcrumbs'] = lang('Dashboard.left_projects');

		$data['subview'] = view('erp/projects/projects_grid', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function projects_client()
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
		if ($user_info['user_type'] !== 'customer') {
			return redirect()->to(site_url('erp/desk'));
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.left_projects') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'projects_client';
		$data['breadcrumbs'] = lang('Dashboard.left_projects');

		$data['subview'] = view('erp/projects/clients_projects_list', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	public function project_details()
	{
		$RolesModel      = new RolesModel();
		$UsersModel      = new UsersModel();
		$SystemModel     = new SystemModel();
		$ProjectssModel  = new ProjectssModel();
		$DepartmentsModel = new DepartmentModel();

		$request         = \Config\Services::request();
		$session         = \Config\Services::session();
		$usession        = $session->get('sup_username');

		// 1. Check Login
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		// 2. Check Access
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			return redirect()->to(site_url('erp/desk'));
		}

		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$segment_id = $request->uri->getSegment(3);
		$ifield_id  = udecode($segment_id);

		// 3. Get the correct Company ID
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

		// 4. Fetch Project Data
		$project_data = $ProjectssModel
			->where('company_id', $company_id)
			->where('project_id', $ifield_id)
			->first();

		// [FIX] SAFETY CHECK: If project is not found, don't crash! Redirect back.
		if (!$project_data) {
			$session->setFlashdata('error', 'Project not found or access denied.');
			return redirect()->to(site_url('erp/projects-list'));
		}

		// 5. Safely get Department Name
		$department_name = '-';
		if (!empty($project_data['department_id'])) {
			$department = $DepartmentsModel->where('department_id', $project_data['department_id'])->first();
			if ($department) {
				$department_name = $department['department_name'];
			}
		}

		// 6. Send data to view
		$data['progress']        = $project_data['project_progress'];
		$data['project_data']    = $project_data;
		$data['department_name'] = $department_name;
		$data['title']           = lang('Projects.xin_project_details') . ' | ' . $xin_system['application_name'];
		$data['path_url']        = 'project_details';
		$data['breadcrumbs']     = lang('Projects.xin_project_details');
		
		// Fetch data for Add Task form
		$data['staff_info'] = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->findAll();
		$data['projects'] = $ProjectssModel->where('company_id', $company_id)->findAll();

		$data['subview'] = view('erp/projects/project_details', $data);
		return view('erp/layout/layout_main', $data);
	}

	public function client_project_details()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ProjectsModel = new ProjectsModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'customer') {
			return redirect()->to(site_url('erp/desk'));
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$segment_id = $request->uri->getSegment(3);
		$ifield_id = udecode($segment_id);
		$isegment_val = $ProjectsModel->where('project_id', $ifield_id)->first();
		if (!$isegment_val) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		//$data['progress'] = $project_data['project_progress'];
		$data['title'] = lang('Projects.xin_project_details') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'project_details';
		$data['breadcrumbs'] = lang('Projects.xin_project_details');

		$data['subview'] = view('erp/projects/client_project_details', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function projects_calendar()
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
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff' && $user_info['user_type'] != 'customer') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company') {
			if (!in_array('projects_calendar', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_acc_calendar') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'projects';
		$data['breadcrumbs'] = lang('Dashboard.xin_acc_calendar');

		$data['subview'] = view('erp/projects/calendar_projects', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function project_timelogs()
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

		$data['subview'] = view('erp/projects/projects_timelogs', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function projects_scrum_board()
	{
		$ProjectssModel = new \App\Models\ProjectssModel();
		$UsersModel = new UsersModel();
		$SystemModel = new \App\Models\SystemModel();
		$UsersDetailsModel = new \App\Models\UsersDetailsModel();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		
		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff' && $user_info['user_type'] != 'customer') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company') {
			if (!in_array('projects_sboard', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}

		$perPage = 10;
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		$dept_filter = (int)$this->request->getVar('dept_id');

		// Base query function
		$getQuery = function($status) use ($ProjectssModel, $company_id, $user_info, $dept_filter, $UsersDetailsModel) {
			$q = $ProjectssModel->where('company_id', $company_id)->where('status', $status);
			
			if ($dept_filter > 0) {
				$q->where('department_id', $dept_filter);
			}

			if ($user_info['user_type'] == 'staff') {
				if (in_array('projects_department', staff_role_resource())) {
					$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
					$q->where('department_id', $user_detail['department_id'] ?? 0);
				} else {
					$q->where("FIND_IN_SET('".$user_info['user_id']."', assigned_to)");
				}
			} elseif ($user_info['user_type'] == 'customer') {
				$q->where('client_id', $user_info['user_id']);
			}
			return $q;
		};

		// 0: Not Started
		$q1 = $getQuery(0);
		$data['pending_projects'] = $q1->orderBy('project_id', 'DESC')->paginate($perPage, 'pending_group');
		$data['pending_pager'] = $q1->pager;

		// 1: In Progress
		$q2 = $getQuery(1);
		$data['inprogress_projects'] = $q2->orderBy('project_id', 'DESC')->paginate($perPage, 'inprogress_group');
		$data['inprogress_pager'] = $q2->pager;

		// 2: Completed
		$q3 = $getQuery(2);
		$data['completed_projects'] = $q3->orderBy('project_id', 'DESC')->paginate($perPage, 'completed_group');
		$data['completed_pager'] = $q3->pager;

		// For department pills (similar to grid/list)
		$DepartmentModel = new \App\Models\DepartmentModel();
		if ($user_info['user_type'] == 'company') {
			$data['departments'] = $DepartmentModel->where('company_id', $company_id)->orderBy('department_id', 'ASC')->findAll();
		} else {
			$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
			$dept_id = $user_detail['department_id'] ?? 0;
			$data['departments'] = $DepartmentModel->where('department_id', $dept_id)->findAll();
		}
		$data['dept_filter'] = $dept_filter;

		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_projects_scrm_board') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'projects_scrum_board';
		$data['breadcrumbs'] = lang('Dashboard.xin_projects_scrm_board');

		$data['subview'] = view('erp/projects/projects_scrum_board', $data);
		return view('erp/layout/layout_main', $data);
	}
	public function invoices()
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

		$data['subview'] = view('erp/projects/projects_invoices', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function payments_history()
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

		$data['subview'] = view('erp/projects/projects_payments_history', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function invoice_taxes()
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

		$data['subview'] = view('erp/projects/projects_invoice_taxes', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function quotes()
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

		$data['subview'] = view('erp/projects/projects_quotes', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	// record list

	public function projects_list()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}

		$RolesModel         = new RolesModel();
		$UsersModel         = new UsersModel();
		$SystemModel        = new SystemModel();
		$ProjectssModel     = new ProjectssModel();
		$DepartmentsModel   = new DepartmentModel();
		$UsersDetailsModel  = new UsersDetailsModel();

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$user_dept = $UsersDetailsModel->where('user_id', $usession['sup_user_id'])->first();

		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		$dept_filter = $this->request->getPost('department_filter');

		// Ambil data project berdasarkan company_id
		$query = $ProjectssModel->where('company_id', $company_id)->orderBy('project_id', 'ASC');
		
		// Jika ada filter department dari AJAX
		if (!empty($dept_filter)) {
			$query->where('department_id', $dept_filter);
		}
		
		$get_data = $query->findAll();

		// Siapkan variabel data akhir
		$filtered_data = [];

		if ($user_info['user_type'] == 'company') {
			// Jika user adalah company, tampilkan hasil query (sudah terfilter dept jika ada)
			$filtered_data = $get_data;
		} else {
			foreach ($get_data as $r) {
				// Cek apakah user punya akses ke proyek berdasarkan department
				if (in_array('projects_department', staff_role_resource())) {
					// Filter berdasarkan department user (untuk staff yang hanya boleh lihat deptnya)
					if ($r['department_id'] == ($user_dept['department_id'] ?? 0)) {
						$filtered_data[] = $r;
					}
				} else {
					// Jika tidak punya akses department, filter berdasarkan 'assigned_to'
					$assigned_ids = explode(',', $r['assigned_to']);
					if (in_array($user_info['user_id'], $assigned_ids)) {
						$filtered_data[] = $r;
					}
				}
			}
		}

		// Proses tampilan tabel
		$data = array();
		foreach ($filtered_data as $r) {
			$department = $DepartmentsModel->where('department_id', $r['department_id'])->first();
			$department_name = $department ? $department['department_name'] : '-';

			if (in_array('project4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['project_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '"><a href="' . site_url('erp/project-detail') . '/' . uencode($r['project_id']) . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-arrow-right"></i></button></a></span>';

			$assigned_to = explode(',', $r['assigned_to']);
			$multi_users = $this->teamAvatarGrid($assigned_to);

			$start_date = set_date_format($r['start_date']);
			$end_date = set_date_format($r['end_date']);

			if ($r['project_progress'] <= 20) {
				$progress_class = 'bg-danger';
			} else if ($r['project_progress'] > 20 && $r['project_progress'] <= 50) {
				$progress_class = 'bg-warning';
			} else if ($r['project_progress'] > 50 && $r['project_progress'] <= 75) {
				$progress_class = 'bg-info';
			} else {
				$progress_class = 'bg-success';
			}

			$progress_bar = '<div class="progress" style="height: 10px;"><div class="progress-bar ' . $progress_class . ' progress-bar-striped" role="progressbar" style="width: ' . $r['project_progress'] . '%;" aria-valuenow="' . $r['project_progress'] . '" aria-valuemin="0" aria-valuemax="100">' . $r['project_progress'] . '%</div></div>';

			if ($r['status'] == 0) {
				$status = '<span class="label label-warning">' . lang('Projects.xin_not_started') . '</span>';
			} else if ($r['status'] == 1) {
				$status = '<span class="label label-primary">' . lang('Projects.xin_in_progress') . '</span>';
			} else if ($r['status'] == 2) {
				$status = '<span class="label label-success">' . lang('Projects.xin_completed') . '</span>';
			} else if ($r['status'] == 3) {
				$status = '<span class="label label-danger">' . lang('Projects.xin_project_cancelled') . '</span>';
			} else {
				$status = '<span class="label label-danger">' . lang('Projects.xin_project_hold') . '</span>';
			}

			if ($r['priority'] == 1) {
				$priority = '<span class="badge badge-light-danger">' . lang('Projects.xin_highest') . '</span>';
			} else if ($r['priority'] == 2) {
				$priority = '<span class="badge badge-light-danger">' . lang('Projects.xin_high') . '</span>';
			} else if ($r['priority'] == 3) {
				$priority = '<span class="badge badge-light-primary">' . lang('Projects.xin_normal') . '</span>';
			} else {
				$priority = '<span class="badge badge-light-success">' . lang('Projects.xin_low') . '</span>';
			}

			$project_summary = $r['title'];
			$created_by = $UsersModel->where('user_id', $r['added_by'])->first();
			$u_name = $created_by ? $created_by['first_name'] . ' ' . $created_by['last_name'] : '--';

			$combhr = $view . $delete;
			$ititle = '
				' . $project_summary . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>';

			$data[] = array(
				$ititle,
				$department_name,
				$start_date,
				$end_date,
				$multi_users,
				$priority,
				$progress_bar
			);
		}

		$output = array(
			"data" => $data
		);

		echo json_encode($output);
		exit();
	}

	public function projects_stats()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}

		$UsersModel = new UsersModel();
		$ProjectssModel = new ProjectssModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		$dept_id = $this->request->getPost('department_filter');

		$query = $ProjectssModel->where('company_id', $company_id);
		if (!empty($dept_id)) {
			$query->where('department_id', $dept_id);
		}

		$get_data = $query->findAll();

		$not_started = 0;
		$in_progress = 0;
		$completed = 0;
		$hold = 0;

		foreach ($get_data as $r) {
			if ($r['status'] == 0) {
				$not_started++;
			} else if ($r['status'] == 1) {
				$in_progress++;
			} else if ($r['status'] == 2) {
				$completed++;
			} else if ($r['status'] == 4) {
				$hold++;
			}
		}

		return $this->response->setJSON([
			'not_started' => $not_started,
			'in_progress' => $in_progress,
			'completed'   => $completed,
			'hold'        => $hold
		]);
	}


	// record list
	public function timelogs_list()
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
		$ProjecttimelogsModel = new ProjecttimelogsModel();
		$segment_id = $this->request->getVar('project_val', FILTER_SANITIZE_STRING);
		$ifield_id = udecode($segment_id);
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$get_data = $ProjecttimelogsModel->where('company_id', $user_info['company_id'])->where('project_id', $ifield_id)->orderBy('timelogs_id', 'ASC')->findAll();
		} else {
			$get_data = $ProjecttimelogsModel->where('company_id', $usession['sup_user_id'])->where('project_id', $ifield_id)->orderBy('timelogs_id', 'ASC')->findAll();
		}
		$data = array();

		foreach ($get_data as $r) {

			if (in_array('hr_event3', staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="' . uencode($r['timelogs_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('hr_event4', staff_role_resource()) || $user_info['user_type'] == 'company') { //delete
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete_timelog" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['timelogs_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			//assigned user
			$iuser = $UsersModel->where('user_id', $r['employee_id'])->first();
			if ($iuser) {
				$employee_name = $iuser['first_name'] . ' ' . $iuser['last_name'];
				$combhr = $edit . $delete;
			} else {
				$employee_name = lang('Users.xin_user_data_removed');
				$combhr = $delete;
			}

			$start_date = set_date_format($r['start_date']);
			$end_date = set_date_format($r['end_date']);
			$total_hours = $r['total_hours'];

			if (in_array('hr_event3', staff_role_resource()) || in_array('hr_event4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$iemployee_name = '
				' . $employee_name . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>';
			} else {
				$iemployee_name = $employee_name;
			}
			$data[] = array(
				$iemployee_name,
				$start_date,
				$end_date,
				$total_hours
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
	public function project_tasks_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$request = \Config\Services::request();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TasksModel = new TasksModel();
		$segment_id = $this->request->getVar('project_val', FILTER_SANITIZE_STRING);
		$ifield_id = udecode($segment_id);

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$get_data = $TasksModel->where('company_id', $user_info['company_id'])->where('project_id', $ifield_id)->orderBy('task_id', 'ASC')->findAll();
		} else if ($user_info['user_type'] == 'customer') {
			$get_data = $TasksModel->where('company_id', $user_info['company_id'])->where('project_id', $ifield_id)->orderBy('task_id', 'ASC')->findAll();
		} else {
			$get_data = $TasksModel->where('company_id', $usession['sup_user_id'])->where('project_id', $ifield_id)->orderBy('task_id', 'ASC')->findAll();
		}
		$data = array();

		foreach ($get_data as $r) {

			if (in_array('task4', staff_role_resource()) || $user_info['user_type'] == 'company') { //delete
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete-task" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['task_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '"><a target="_blank" href="' . site_url('erp/task-detail') . '/' . uencode($r['task_id']) . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-arrow-right"></i></button></a></span>';
			//assigned user
			$assigned_to = explode(',', $r['assigned_to']);
			$multi_users = $this->teamAvatarGrid($assigned_to);
			
			// task assignees
			$task_assignees = explode(',', $r['task_assignees']);
			$multi_assignees = $this->teamAvatarGrid($task_assignees);

			$start_date = set_date_format($r['start_date']);
			$end_date = set_date_format($r['end_date']);

			// task progress
			if ($r['task_progress'] <= 20) {
				$progress_class = 'bg-danger';
			} else if ($r['task_progress'] > 20 && $r['task_progress'] <= 50) {
				$progress_class = 'bg-warning';
			} else if ($r['task_progress'] > 50 && $r['task_progress'] <= 75) {
				$progress_class = 'bg-info';
			} else {
				$progress_class = 'bg-success';
			}

			$progress_bar = '<div class="progress" style="height: 10px;"><div class="progress-bar ' . $progress_class . ' progress-bar-striped" role="progressbar" style="width: ' . $r['task_progress'] . '%;" aria-valuenow="' . $r['task_progress'] . '" aria-valuemin="0" aria-valuemax="100">' . $r['task_progress'] . '%</div></div>';
			// task status			
			if ($r['task_status'] == 0) {
				$status = '<span class="badge badge-light-warning">' . lang('Projects.xin_not_started') . '</span>';
			} else if ($r['task_status'] == 1) {
				$status = '<span class="badge badge-light-primary">' . lang('Projects.xin_in_progress') . '</span>';
			} else if ($r['task_status'] == 2) {
				$status = '<span class="badge badge-light-success">' . lang('Projects.xin_completed') . '</span>';
			} else if ($r['task_status'] == 3) {
				$status = '<span class="badge badge-light-danger">' . lang('Projects.xin_project_cancelled') . '</span>';
			} else {
				$status = '<span class="badge badge-light-danger">' . lang('Projects.xin_project_hold') . '</span>';
			}
			$created_by = $UsersModel->where('user_id', $r['created_by'])->first();
			$u_name = $created_by['first_name'] . ' ' . $created_by['last_name'];
			$ttask_date = lang('xin_start_date') . ': ' . $start_date . '<br>' . lang('xin_end_date') . ': ' . $end_date;
			$combhr = $view . $delete;
			$overall_progress = $progress_bar . $status;
			if (in_array('task1', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$itask_name = '
				' . $r['task_name'] . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>';
			} else {
				$itask_name = $r['task_name'];
			}
			$end_date_raw = $r['end_date'];
			$now = strtotime(date('Y-m-d'));
			$end = strtotime($end_date_raw);
			$diff = $end - $now;
			$days_remaining = floor($diff / (60 * 60 * 24));
			
			if ($days_remaining < 0) {
				$remaining_text = '<span class="text-danger">Terlambat ' . abs($days_remaining) . ' hari</span>';
			} else if ($days_remaining == 0) {
				$remaining_text = '<span class="text-danger">Hari ini</span>';
			} else {
				$remaining_text = '<span class="text-danger">' . $days_remaining . ' hari lagi</span>';
			}

			$data[] = array(
				$itask_name,
				$multi_assignees,
				$multi_users,
				$start_date,
				$remaining_text,
				$overall_progress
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
	public function client_projects_list()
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
		$ProjectsModel = new ProjectsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$get_data = $ProjectsModel->where('company_id', $user_info['company_id'])->where('client_id', $usession['sup_user_id'])->orderBy('project_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {

			$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['project_id']) . '"><i class="feather icon-trash-2"></i></button></span>';

			$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '"><a href="' . site_url('erp/project-details') . '/' . uencode($r['project_id']) . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-arrow-right"></i></button></a></span>';

			//assigned user
			$assigned_to = explode(',', $r['assigned_to']);
			$multi_users = $this->teamAvatarGrid($assigned_to);

			$start_date = set_date_format($r['start_date']);
			$end_date = set_date_format($r['end_date']);

			// project progress
			if ($r['project_progress'] <= 20) {
				$progress_class = 'bg-danger';
			} else if ($r['project_progress'] > 20 && $r['project_progress'] <= 50) {
				$progress_class = 'bg-warning';
			} else if ($r['project_progress'] > 50 && $r['project_progress'] <= 75) {
				$progress_class = 'bg-info';
			} else {
				$progress_class = 'bg-success';
			}

			$progress_bar = '<div class="progress" style="height: 10px;"><div class="progress-bar ' . $progress_class . ' progress-bar-striped" role="progressbar" style="width: ' . $r['project_progress'] . '%;" aria-valuenow="' . $r['project_progress'] . '" aria-valuemin="0" aria-valuemax="100">' . $r['project_progress'] . '%</div></div>';
			// project status			
			if ($r['status'] == 0) {
				$status = '<span class="label bg-warning">' . lang('xin_not_started') . '</span>';
			} else if ($r['status'] == 1) {
				$status = '<span class="label bg-primary">' . lang('xin_in_progress') . '</span>';
			} else if ($r['status'] == 2) {
				$status = '<span class="label bg-success">' . lang('xin_completed') . '</span>';
			} else if ($r['status'] == 3) {
				$status = '<span class="label bg-danger">' . lang('xin_project_cancelled') . '</span>';
			} else {
				$status = '<span class="label bg-danger">' . lang('xin_project_hold') . '</span>';
			}
			// priority
			if ($r['priority'] == 1) {
				$priority = '<span class="badge badge-light-danger">' . lang('Projects.xin_highest') . '</span>';
			} else if ($r['priority'] == 2) {
				$priority = '<span class="badge badge-light-danger">' . lang('Projects.xin_high') . '</span>';
			} else if ($r['priority'] == 3) {
				$priority = '<span class="badge badge-light-primary">' . lang('Projects.xin_normal') . '</span>';
			} else {
				$priority = '<span class="badge badge-light-success">' . lang('Projects.xin_low') . '</span>';
			}

			$created_by = $UsersModel->where('user_id', $r['added_by'])->first();
			$u_name = $created_by['first_name'] . ' ' . $created_by['last_name'];
			$combhr = $view . $delete;

			$ititle = '
			' . $r['title'] . '
			<div class="overlay-edit">
				' . $combhr . '
			</div>';
			$data[] = array(
				$ititle,
				$start_date,
				$end_date,
				$multi_users,
				$priority,
				$progress_bar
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
	public function client_profile_projects_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$request = \Config\Services::request();
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$DepartmentsModel = new DepartmentsModel();
		//$AssetsModel = new AssetsModel();
		$ProjectsModel = new ProjectsModel();
		$client_id = udecode($this->request->getVar('client_id', FILTER_SANITIZE_STRING));
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$company_id = $user_info['company_id'];
		} else {
			$company_id = $usession['sup_user_id'];
		}
		$get_data = $ProjectsModel->where('company_id', $company_id)->where('client_id', $client_id)->orderBy('project_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {

			$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '"><a href="' . site_url('erp/project-detail') . '/' . uencode($r['project_id']) . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-arrow-right"></i></button></a></span>';

			//assigned user
			$assigned_to = explode(',', $r['assigned_to']);
			$multi_users = $this->teamAvatarGrid($assigned_to);

			$start_date = set_date_format($r['start_date']);
			$end_date = set_date_format($r['end_date']);

			// project progress
			if ($r['project_progress'] <= 20) {
				$progress_class = 'bg-danger';
			} else if ($r['project_progress'] > 20 && $r['project_progress'] <= 50) {
				$progress_class = 'bg-warning';
			} else if ($r['project_progress'] > 50 && $r['project_progress'] <= 75) {
				$progress_class = 'bg-info';
			} else {
				$progress_class = 'bg-success';
			}

			$progress_bar = '<div class="progress" style="height: 10px;"><div class="progress-bar ' . $progress_class . ' progress-bar-striped" role="progressbar" style="width: ' . $r['project_progress'] . '%;" aria-valuenow="' . $r['project_progress'] . '" aria-valuemin="0" aria-valuemax="100">' . $r['project_progress'] . '%</div></div>';
			// project status			
			if ($r['status'] == 0) {
				$status = '<span class="label bg-warning">' . lang('xin_not_started') . '</span>';
			} else if ($r['status'] == 1) {
				$status = '<span class="label bg-primary">' . lang('xin_in_progress') . '</span>';
			} else if ($r['status'] == 2) {
				$status = '<span class="label bg-success">' . lang('xin_completed') . '</span>';
			} else if ($r['status'] == 3) {
				$status = '<span class="label bg-danger">' . lang('xin_project_cancelled') . '</span>';
			} else {
				$status = '<span class="label bg-danger">' . lang('xin_project_hold') . '</span>';
			}
			// priority
			if ($r['priority'] == 1) {
				$priority = '<span class="badge badge-light-danger">' . lang('Projects.xin_highest') . '</span>';
			} else if ($r['priority'] == 2) {
				$priority = '<span class="badge badge-light-danger">' . lang('Projects.xin_high') . '</span>';
			} else if ($r['priority'] == 3) {
				$priority = '<span class="badge badge-light-primary">' . lang('Projects.xin_normal') . '</span>';
			} else {
				$priority = '<span class="badge badge-light-success">' . lang('Projects.xin_low') . '</span>';
			}

			$created_by = $UsersModel->where('user_id', $r['added_by'])->first();
			$u_name = $created_by['first_name'] . ' ' . $created_by['last_name'];
			$combhr = $view;

			$ititle = '
				' . $r['title'] . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>';
			$data[] = array(
				$ititle,
				$priority,
				$multi_users,
				$start_date,
				$end_date,
				$progress_bar
			);
		}
		$output = array(
			//"draw" => $draw,
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}

	public function add_project()
	{
		$validation = \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');

		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());

			// Validasi
			$rules = [
				'title' => 'required',
				'department_id' => 'required',
				'budget_hours' => 'permit_empty|numeric',
				'priority' => 'required',
				'start_date' => 'required',
				'end_date' => 'required',
				'summary' => 'required',
				'assigned_to' => 'required',
			];

			if (!$this->validate($rules)) {
				foreach ($rules as $field => $rule) {
					$error = $validation->getError($field);
					if ($error) {
						$Return['error'] = $error;
						return $this->output($Return);
					}
				}
			} else {
				// Ambil data dari POST
				$title = $this->request->getPost('title');
				$department_id = $this->request->getPost('department_id');
				$budget_hours = $this->request->getPost('budget_hours');
				$priority = $this->request->getPost('priority');
				$start_date = $this->request->getPost('start_date');
				$end_date = $this->request->getPost('end_date');
				$summary = $this->request->getPost('summary');
				$assigned_to = $this->request->getPost('assigned_to'); // array
				$description = $this->request->getPost('description');

				$assigned_to_string = implode(',', $assigned_to);

				$UsersModel = new UsersModel();
				$SystemModel = new SystemModel();
				$SmstemplatesModel = new SmstemplatesModel();
				$EmailtemplatesModel = new EmailtemplatesModel();
				$ProjectssModel = new ProjectssModel();

				$xin_system = $SystemModel->where('setting_id', 1)->first();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
					$company_info = $UsersModel->where('user_id', $company_id)->first();
				} else {
					$company_id = $usession['sup_user_id'];
					$company_info = $UsersModel->where('user_id', $company_id)->first();
				}

				$data = [
					'title' => $title,
					'department_id' => $department_id,
					'budget_hours' => $budget_hours,
					'priority' => $priority,
					'start_date' => $start_date,
					'end_date' => $end_date,
					'summary' => $summary,
					'assigned_to' => $assigned_to_string,
					'description' => $description,

					'client_id' => $user_info['user_id'], // opsional, sesuaikan
					'project_no' => '',
					'project_progress' => 0,
					'status' => 0,
					'project_note' => '',
					'added_by' => $usession['sup_user_id'],
					'company_id' => $company_id,
					'created_at' => date('Y-m-d H:i:s')
				];

				$result = $ProjectssModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();

				if ($result) {
					$Return['result'] = lang('Success.ci_project_added_msg');
					// --- TRACKER ---
					// Note: If you want the ID, you can use $ProjectssModel->insertID()
					log_user_action('Add Project', 'ci_projects', null, 'Membuat project baru: ' . $title);

					// Kirim email notifikasi
					if ($xin_system['enable_email_notification'] == 1) {
						$itemplate = $EmailtemplatesModel->where('template_id', 9)->first();
						$isubject = $itemplate['subject'];
						$ibody = html_entity_decode($itemplate['message']);
						$fbody = str_replace(["{site_name}", "{project_name}", "{project_due_date}"], [$company_info['company_name'], $title, $end_date], $ibody);

						foreach ($assigned_to as $staff_id) {
							$staff_info = $UsersModel->where('user_id', $staff_id)->first();
							if ($staff_info) {
								timehrm_mail_data($company_info['email'], $company_info['company_name'], $staff_info['email'], $isubject, $fbody);
							}
						}
					}

					// Kirim SMS notifikasi
					if ($xin_system['enable_sms_notification'] == 1) {
						$stemplate = $SmstemplatesModel->where('template_id', 1)->first();
						$sbody = html_entity_decode($stemplate['message']);

						foreach ($assigned_to as $staff_id) {
							$staff_info = $UsersModel->where('user_id', $staff_id)->first();
							if ($staff_info) {
								$fbody = str_replace(["{firstname}", "{project_name}"], [$staff_info['first_name'], $title], $sbody);
								timehrm_sms_data($staff_info['contact_number'], $fbody);
							}
						}
					}
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}

				return $this->output($Return);
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			return $this->output($Return);
		}
	}
	// |||add record|||
	public function update_project()
	{
		$validation = \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');

		if ($this->request->getPost('type') === 'edit_record') {
			// Validasi form
			$rules = [
				'title' => [
					'rules' => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				// 'client_id' => [
				// 	'rules' => 'required',
				// 	'errors' => [
				// 		'required' => lang('Success.xin_client_field_error')
				// 	]
				// ],
				'start_date' => [
					'rules' => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'end_date' => [
					'rules' => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'summary' => [
					'rules' => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];

			if (!$this->validate($rules)) {
				return redirect()->back()->withInput()->with('errors', $validation->getErrors());
			}

			// Ambil data dari POST
			$title = $this->request->getPost('title', FILTER_SANITIZE_STRING);
			$start_date = $this->request->getPost('start_date', FILTER_SANITIZE_STRING);
			$end_date = $this->request->getPost('end_date', FILTER_SANITIZE_STRING);
			$client_id = $this->request->getPost('client_id', FILTER_SANITIZE_STRING);
			$summary = $this->request->getPost('summary', FILTER_SANITIZE_STRING);
			$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
			$budget_hours = $this->request->getPost('budget_hours', FILTER_SANITIZE_STRING);

			$assigned_ids = implode(',', $this->request->getPost('assigned_to', FILTER_SANITIZE_STRING));
			$associated_goals = implode(',', $this->request->getPost('associated_goals', FILTER_SANITIZE_STRING));
			$employee_ids = $assigned_ids;

			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$token = $this->request->getPost('token'); // untuk redirect balik pakai token

			// Ambil company_id
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

			// Simpan ke DB
			$data = [
				// 'client_id' => $client_id,
				'title' => $title,
				'start_date' => $start_date,
				'end_date' => $end_date,
				'assigned_to' => $employee_ids,
				'associated_goals' => $associated_goals,
				'summary' => $summary,
				'budget_hours' => $budget_hours,
				'description' => $description
			];

			$ProjectssModel = new ProjectssModel();
			$result = $ProjectssModel->update($id, $data);

			if ($result === true) {
				// --- TRACKER ---
    			log_user_action('Update Project', 'ci_projects', $id, 'Memperbarui data project: ' . $title);
				return redirect()->to(site_url('erp/project-detail/' . $token))
					->with('success', lang('Success.ci_project_updated_msg'));
			} else {
				return redirect()->back()->with('error', lang('Main.xin_error_msg'));
			}
		}

		return redirect()->back()->with('error', lang('Main.xin_error_msg'));
	}


	// |||update record|||
	public function update_project_progress()
	{
		$validation = \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();

		if ($this->request->getPost('type') === 'edit_record') {
			// Validasi
			$rules = [
				'progres_val' => [
					'rules'  => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[100]',
					'errors' => [
						'required' => lang('Success.xin_progress_field_error'),
						'integer' => 'Progress harus berupa angka.',
						'greater_than_equal_to' => 'Progress minimal 0.',
						'less_than_equal_to' => 'Progress maksimal 100.'
					]
				],
				'status' => [
					'rules'  => 'required|in_list[0,1,2,3,4]',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'priority' => [
					'rules'  => 'required|in_list[1,2,3,4]',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];

			if (!$this->validate($rules)) {
				// Simpan error ke session flashdata lalu redirect kembali
				return redirect()->back()->withInput()->with('errors', $validation->getErrors());
			} else {
				$progres_val = $this->request->getPost('progres_val', FILTER_SANITIZE_STRING);
				$status = $this->request->getPost('status', FILTER_SANITIZE_STRING);
				$priority = $this->request->getPost('priority', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING)); // ambil ID project

				$data = [
					'project_progress' => $progres_val,
					'status'  => $status,
					'priority'  => $priority
				];

				$ProjectssModel = new ProjectssModel();
				$result = $ProjectssModel->update($id, $data);

				if ($result === true) {
					$token = $this->request->getPost('token');
					return redirect()->to(site_url('erp/project-detail/' . $token))
						->with('success', lang('Success.ci_project_status_updated_msg'));
				} else {
					return redirect()->back()->with('error', lang('Main.xin_error_msg'));
				}
			}
		}

		return redirect()->back()->with('error', lang('Main.xin_error_msg'));
	}

	// |||add record|||
	public function add_note()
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
				'description' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_note_field_error')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"description" => $validation->getError('description')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$data = [
					'company_id' => $company_id,
					'project_id' => $id,
					'employee_id'  => $usession['sup_user_id'],
					'project_note'  => $description,
					'created_at' => date('d-m-Y h:i:s')
				];
				$ProjectnotesModel = new ProjectnotesModel();
				$result = $ProjectnotesModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_project_note_added_msg');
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
	public function add_bug()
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
				'description' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_bug_field_error')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"description" => $validation->getError('description')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING)); // <-- perbaiki di sini
				$data = [
					'company_id' => $company_id,
					'project_id' => $id,
					'employee_id'  => $usession['sup_user_id'],
					'bug_note'  => $description,
					'created_at' => date('d-m-Y h:i:s')
				];
				$ProjectbugsModel = new ProjectbugsModel();
				$result = $ProjectbugsModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_project_bug_added_msg');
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
	public function add_timelogs()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('type') === 'add_timelogs') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'start_time' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'end_time' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'start_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'end_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'memo' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"start_time" => $validation->getError('start_time'),
					"end_time" => $validation->getError('end_time'),
					"start_date" => $validation->getError('start_date'),
					"end_date" => $validation->getError('end_date'),
					"memo" => $validation->getError('memo')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
					$employee_id = $usession['sup_user_id'];
				} else {
					$company_id = $usession['sup_user_id'];
					$employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
				}
				$start_time = $this->request->getPost('start_time', FILTER_SANITIZE_STRING);
				$end_time = $this->request->getPost('end_time', FILTER_SANITIZE_STRING);
				$start_date = $this->request->getPost('start_date', FILTER_SANITIZE_STRING);
				$end_date = $this->request->getPost('end_date', FILTER_SANITIZE_STRING);
				$memo = $this->request->getPost('memo', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				// total hours
				$start_time_opt = Time::parse($start_date . ' ' . $start_time);
				$end_time_opt    = Time::parse($end_date . ' ' . $end_time);
				$diff = $start_time_opt->difference($end_time_opt);
				$getHours = $diff->getHours();
				$getMinutes = $diff->getMinutes();
				$hours = floor($getMinutes / 60);
				$min = $getMinutes - ($hours * 60);
				$total_hours = $hours . ":" . $min;
				$data = [
					'company_id' => $company_id,
					'project_id' => $id,
					'employee_id'  => $employee_id,
					'start_time'  => $start_time,
					'end_time'  => $end_time,
					'start_date'  => $start_date,
					'end_date'  => $end_date,
					'total_hours'  => $total_hours,
					'timelogs_memo'  => $memo,
					'created_at' => date('d-m-Y h:i:s')
				];
				$ProjecttimelogsModel = new ProjecttimelogsModel();
				$result = $ProjecttimelogsModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_timelog_added_msg');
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
	public function update_timelog()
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
				'start_time' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'end_time' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'start_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'end_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'memo' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"start_time" => $validation->getError('start_time'),
					"end_time" => $validation->getError('end_time'),
					"start_date" => $validation->getError('start_date'),
					"end_date" => $validation->getError('end_date'),
					"memo" => $validation->getError('memo')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
					$employee_id = $usession['sup_user_id'];
				} else {
					$company_id = $usession['sup_user_id'];
					$employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
				}
				$start_time = $this->request->getPost('start_time', FILTER_SANITIZE_STRING);
				$end_time = $this->request->getPost('end_time', FILTER_SANITIZE_STRING);
				$start_date = $this->request->getPost('start_date', FILTER_SANITIZE_STRING);
				$end_date = $this->request->getPost('end_date', FILTER_SANITIZE_STRING);
				$memo = $this->request->getPost('memo', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				// total hours
				$start_time_opt = Time::parse($start_date . ' ' . $start_time);
				$end_time_opt    = Time::parse($end_date . ' ' . $end_time);
				$diff = $start_time_opt->difference($end_time_opt);
				$getHours = $diff->getHours();
				$getMinutes = $diff->getMinutes();
				$hours = floor($getMinutes / 60);
				$min = $getMinutes - ($hours * 60);
				$total_hours = $hours . ":" . $min;
				$data = [
					'employee_id'  => $employee_id,
					'start_time'  => $start_time,
					'end_time'  => $end_time,
					'start_date'  => $start_date,
					'end_date'  => $end_date,
					'total_hours'  => $total_hours,
					'timelogs_memo'  => $memo
				];
				$ProjecttimelogsModel = new ProjecttimelogsModel();
				$result = $ProjecttimelogsModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_timelog_updated_msg');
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
	public function add_discussion()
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
				'description' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_discussion_field_error')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"description" => $validation->getError('description')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}	
				$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$data = [
					'company_id' => $company_id,
					'project_id' => $id,
					'employee_id'  => $usession['sup_user_id'],
					'discussion_text'  => $description,
					'created_at' => date('d-m-Y h:i:s')
				];
				$ProjectdiscussionModel = new ProjectdiscussionModel();
				$result = $ProjectdiscussionModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_project_discussion_added_msg');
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
	public function add_attachment()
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
				'file_name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'attachment_file' => [
					'rules'  => 'uploaded[attachment_file]|mime_in[attachment_file,image/jpg,image/jpeg,image/gif,image/png]|max_size[attachment_file,3072]',
					'errors' => [
						'uploaded' => lang('Success.xin_file_field_error'),
						'mime_in' => 'wrong size'
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"file_name" => $validation->getError('file_name'),
					"attachment_file" => $validation->getError('attachment_file')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				// upload file
				$attachment = $this->request->getFile('attachment_file');
				$file_name = $attachment->getName();
				$attachment->move('uploads/project_files/');

				$file_title = $this->request->getPost('file_name', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'project_id'  => $id,
					'employee_id'  => $usession['sup_user_id'],
					'file_title'  => $file_title,
					'attachment_file'  => $file_name,
					'created_at' => date('d-m-Y h:i:s')
				];
				$ProjectfilesModel = new ProjectfilesModel();
				$result = $ProjectfilesModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_project_file_added_msg');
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
	// update record
	public function update_project_status()
	{

		if ($this->request->getVar('xfieldid')) {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = $this->request->getVar('xfieldid', FILTER_SANITIZE_STRING);
			$status = $this->request->getVar('xfieldst', FILTER_SANITIZE_STRING);
			$Return['csrf_hash'] = csrf_hash();
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$data = [
				'status' => $status,
			];
			$ProjectsModel = new ProjectsModel();
			$result = $ProjectsModel->update($id, $data);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_project_status_updated_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	public function project_status_chart()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$ConstantsModel = new ConstantsModel();
		$ProjectsModel = new ProjectsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$get_projects = $ProjectsModel->where('company_id', $user_info['company_id'])->countAllResults();
			$not_started = $ProjectsModel->where('company_id', $user_info['company_id'])->where('status', 0)->countAllResults();
			$in_progress = $ProjectsModel->where('company_id', $user_info['company_id'])->where('status', 1)->countAllResults();
			$completed = $ProjectsModel->where('company_id', $user_info['company_id'])->where('status', 2)->countAllResults();
			$cancelled = $ProjectsModel->where('company_id', $user_info['company_id'])->where('status', 3)->countAllResults();
			$hold = $ProjectsModel->where('company_id', $user_info['company_id'])->where('status', 4)->countAllResults();
		} else {
			$get_projects = $ProjectsModel->where('company_id', $usession['sup_user_id'])->countAllResults();
			$not_started = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('status', 0)->countAllResults();
			$in_progress = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('status', 1)->countAllResults();
			$completed = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('status', 2)->countAllResults();
			$cancelled = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('status', 3)->countAllResults();
			$hold = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('status', 4)->countAllResults();
		}
		/* Define return | here result is used to return user data and error for error message */
		$Return = array('not_started' => '', 'in_progress' => '', 'completed' => '', 'cancelled' => '', 'hold' => '', 'not_started_lb' => '', 'in_progress_lb' => '', 'completed_lb' => '', 'cancelled_lb' => '', 'hold_lb' => '',);
		$total = $not_started + $in_progress + $completed + $cancelled + $hold;;
		if ($not_started > 0) {
			$not_started = $not_started / $get_projects * 100;
			$not_started = number_format((float)$not_started, 1, '.', '');
		} else {
			$not_started = $not_started;
		}
		if ($in_progress > 0) {
			$in_progress = $in_progress / $get_projects * 100;
			$in_progress = number_format((float)$in_progress, 1, '.', '');
		} else {
			$in_progress = $in_progress;
		}
		if ($completed > 0) {
			$completed = $completed / $get_projects * 100;
			$completed = number_format((float)$completed, 1, '.', '');
		} else {
			$completed = $completed;
		}
		if ($cancelled > 0) {
			$cancelled = $cancelled / $get_projects * 100;
			$cancelled = number_format((float)$cancelled, 1, '.', '');
		} else {
			$cancelled = $cancelled;
		}
		if ($hold > 0) {
			$hold = $hold / $get_projects * 100;
			$hold = number_format((float)$hold, 1, '.', '');
		} else {
			$hold = $hold;
		}
		// not_started
		$Return['not_started_lb'] = lang('Projects.xin_not_started');
		$Return['not_started'] = $not_started;
		// in_progress
		$Return['in_progress_lb'] = lang('Projects.xin_in_progress');
		$Return['in_progress'] = $in_progress;
		// completed
		$Return['completed_lb'] = lang('Projects.xin_completed');
		$Return['completed'] = $completed;
		// cancelled
		$Return['cancelled_lb'] = lang('Projects.xin_project_cancelled');
		$Return['cancelled'] = $cancelled;
		// hold
		$Return['hold_lb'] = lang('Projects.xin_project_hold');
		$Return['hold'] = $hold;
		$Return['total'] = $total;
		$Return['total_label'] = lang('Main.xin_total');
		$this->output($Return);
		exit;
	}
	public function staff_project_status_chart()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$ConstantsModel = new ConstantsModel();
		$ProjectsModel = new ProjectsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$get_projects = $ProjectsModel->where('company_id', $user_info['company_id'])->countAllResults();
			$not_started = $ProjectsModel->where('company_id', $user_info['company_id'])->where('status', 0)->countAllResults();
			$in_progress = $ProjectsModel->where('company_id', $user_info['company_id'])->where('status', 1)->countAllResults();
			$completed = $ProjectsModel->where('company_id', $user_info['company_id'])->where('status', 2)->countAllResults();
			$cancelled = $ProjectsModel->where('company_id', $user_info['company_id'])->where('status', 3)->countAllResults();
			$hold = $ProjectsModel->where('company_id', $user_info['company_id'])->where('status', 4)->countAllResults();
		} else {
			$get_projects = $ProjectsModel->where('company_id', $usession['sup_user_id'])->countAllResults();
			$not_started = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('status', 0)->countAllResults();
			$in_progress = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('status', 1)->countAllResults();
			$completed = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('status', 2)->countAllResults();
			$cancelled = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('status', 3)->countAllResults();
			$hold = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('status', 4)->countAllResults();
		}
		/* Define return | here result is used to return user data and error for error message */
		$Return = array('not_started' => '', 'in_progress' => '', 'completed' => '', 'cancelled' => '', 'hold' => '', 'not_started_lb' => '', 'in_progress_lb' => '', 'completed_lb' => '', 'cancelled_lb' => '', 'hold_lb' => '',);
		// not_started
		$Return['not_started_lb'] = lang('Projects.xin_not_started');
		$Return['not_started'] = $not_started;
		// in_progress
		$Return['in_progress_lb'] = lang('Projects.xin_in_progress');
		$Return['in_progress'] = $in_progress;
		// completed
		$Return['completed_lb'] = lang('Projects.xin_completed');
		$Return['completed'] = $completed;
		// cancelled
		$Return['cancelled_lb'] = lang('Projects.xin_project_cancelled');
		$Return['cancelled'] = $cancelled;
		// hold
		$Return['hold_lb'] = lang('Projects.xin_project_hold');
		$Return['hold'] = $hold;
		$Return['total_label'] = lang('Main.xin_total');
		$this->output($Return);
		exit;
	}
	public function client_project_status_chart()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$ConstantsModel = new ConstantsModel();
		$ProjectsModel = new ProjectsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$get_projects = $ProjectsModel->where('client_id', $usession['sup_user_id'])->countAllResults();
		$not_started = $ProjectsModel->where('client_id', $usession['sup_user_id'])->where('status', 0)->countAllResults();
		$in_progress = $ProjectsModel->where('client_id', $usession['sup_user_id'])->where('status', 1)->countAllResults();
		$completed = $ProjectsModel->where('client_id', $usession['sup_user_id'])->where('status', 2)->countAllResults();
		$cancelled = $ProjectsModel->where('client_id', $usession['sup_user_id'])->where('status', 3)->countAllResults();
		$hold = $ProjectsModel->where('client_id', $usession['sup_user_id'])->where('status', 4)->countAllResults();
		/* Define return | here result is used to return user data and error for error message */
		$Return = array('not_started' => '', 'in_progress' => '', 'completed' => '', 'cancelled' => '', 'hold' => '', 'not_started_lb' => '', 'in_progress_lb' => '', 'completed_lb' => '', 'cancelled_lb' => '', 'hold_lb' => '',);
		// not_started
		$Return['not_started_lb'] = lang('Projects.xin_not_started');
		$Return['not_started'] = $not_started;
		// in_progress
		$Return['in_progress_lb'] = lang('Projects.xin_in_progress');
		$Return['in_progress'] = $in_progress;
		// completed
		$Return['completed_lb'] = lang('Projects.xin_completed');
		$Return['completed'] = $completed;
		// cancelled
		$Return['cancelled_lb'] = lang('Projects.xin_project_cancelled');
		$Return['cancelled'] = $cancelled;
		// hold
		$Return['hold_lb'] = lang('Projects.xin_project_hold');
		$Return['hold'] = $hold;
		$Return['total_label'] = lang('Main.xin_total');
		$this->output($Return);
		exit;
	}
	public function projects_priority_chart()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ProjectsModel = new ProjectsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$highest = $ProjectsModel->where('company_id', $user_info['company_id'])->where('priority', 1)->countAllResults();
			$high = $ProjectsModel->where('company_id', $user_info['company_id'])->where('priority', 2)->countAllResults();
			$normal = $ProjectsModel->where('company_id', $user_info['company_id'])->where('priority', 3)->countAllResults();
			$low = $ProjectsModel->where('company_id', $user_info['company_id'])->where('priority', 4)->countAllResults();
		} else {
			$highest = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('priority', 1)->countAllResults();
			$high = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('priority', 2)->countAllResults();
			$normal = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('priority', 3)->countAllResults();
			$low = $ProjectsModel->where('company_id', $usession['sup_user_id'])->where('priority', 4)->countAllResults();
		}
		/* Define return | here result is used to return user data and error for error message */
		$Return = array('highest' => '', 'high' => '', 'normal' => '', 'low' => '', 'highest_lb' => '', 'high_lb' => '', 'normal_lb' => '', 'low_lb' => '');

		// highest
		$Return['highest_lb'] = lang('Projects.xin_highest');
		$Return['highest'] = $highest;
		// high
		$Return['high_lb'] = lang('Projects.xin_high');
		$Return['high'] = $high;
		// normal
		$Return['normal_lb'] = lang('Projects.xin_normal');
		$Return['normal'] = $normal;
		// low
		$Return['low_lb'] = lang('Projects.xin_low');
		$Return['low'] = $low;
		$this->output($Return);
		exit;
	}
	// read record||read_timelog
	public function read_timelog()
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
			return view('erp/projects/dialog_timelog', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// delete record
	public function delete_project()
	{

		if ($this->request->getPost('type') == 'delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$ProjectssModel = new ProjectssModel();
			$result = $ProjectssModel->where('project_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_project_deleted_msg');
				// --- TRACKER ---
    			log_user_action('Delete Project', 'ci_projects', $id, 'Menghapus project secara permanen.');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
	public function delete_project_note()
	{

		if ($this->request->getVar('field_id')) {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = $this->request->getVar('field_id', FILTER_SANITIZE_STRING);
			$Return['csrf_hash'] = csrf_hash();
			$ProjectnotesModel = new ProjectnotesModel();
			$result = $ProjectnotesModel->where('project_note_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_project_note_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
	public function delete_project_bug()
	{

		if ($this->request->getVar('field_id')) {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = $this->request->getVar('field_id', FILTER_SANITIZE_STRING);
			$Return['csrf_hash'] = csrf_hash();
			$ProjectbugsModel = new ProjectbugsModel();
			$result = $ProjectbugsModel->where('project_bug_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_project_bug_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
	public function delete_project_discussion()
	{

		if ($this->request->getVar('field_id')) {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = $this->request->getVar('field_id', FILTER_SANITIZE_STRING);
			$Return['csrf_hash'] = csrf_hash();
			$ProjectdiscussionModel = new ProjectdiscussionModel();
			$result = $ProjectdiscussionModel->where('project_discussion_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_project_discussion_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
	public function delete_timelog()
	{

		if ($this->request->getPost('type') == 'delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$ProjecttimelogsModel = new ProjecttimelogsModel();
			$result = $ProjecttimelogsModel->where('timelogs_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_timelog_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
	public function delete_project_file()
	{

		if ($this->request->getVar('field_id')) {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = $this->request->getVar('field_id', FILTER_SANITIZE_STRING);
			$Return['csrf_hash'] = csrf_hash();
			$ProjectfilesModel = new ProjectfilesModel();
			$result = $ProjectfilesModel->where('project_file_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_project_file_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	public function add_project_todo()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		
		// Check if this is an AJAX request
		$is_ajax = $this->request->getPost('is_ajax') || $request->isAJAX();
		
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			$rules = [
				'todo_text' => [
					'rules'  => 'required',
					'errors' => [
						'required' => 'The todo field is required.'
					]
				]
			];
			if (!$this->validate($rules)) {
				$Return['error'] = $validation->getError('todo_text');
				if ($is_ajax) {
					$this->output($Return);
				} else {
					$session->setFlashdata('error', $Return['error']);
					return redirect()->back();
				}
			} else {
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
				
				$todo_text = $this->request->getPost('todo_text', FILTER_SANITIZE_STRING);
				$project_id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$task_id = udecode($this->request->getPost('task_token', FILTER_SANITIZE_STRING));
				$assigned_to = $this->request->getPost('todo_assigned_to') ?: null;
				
				$data = [
					'project_id' => $project_id,
					'task_id' => $task_id,
					'company_id' => $company_id,
					'employee_id' => $usession['sup_user_id'],
					'todo_text' => $todo_text,
					'assigned_to' => $assigned_to,
					'is_completed' => 0,
					'created_at' => date('Y-m-d H:i:s')
				];
				$ProjecttodosModel = new ProjecttodosModel();
				$result = $ProjecttodosModel->insert($data);
				if ($result) {
					$Return['result'] = 'Todo added successfully.';
					if ($is_ajax) {
						$this->output($Return);
					} else {
						$session->setFlashdata('success', $Return['result']);
						return redirect()->back();
					}
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
					if ($is_ajax) {
						$this->output($Return);
					} else {
						$session->setFlashdata('error', $Return['error']);
						return redirect()->back();
					}
				}
			}
		}
		
		// If not an AJAX request and no form submission, redirect back
		if (!$is_ajax) {
			return redirect()->back();
		}
	}
	public function toggle_project_todo()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
		$Return['csrf_hash'] = csrf_hash();
		
		$todo_id = $this->request->getPost('todo_id', FILTER_SANITIZE_STRING);
		$is_completed = $this->request->getPost('is_completed', FILTER_SANITIZE_STRING);
		
		$ProjecttodosModel = new ProjecttodosModel();
		$data = [
			'is_completed' => $is_completed
		];
		if ($is_completed == 1) {
			$data['completed_by'] = $usession['sup_user_id'];
			$data['completed_at'] = date('Y-m-d H:i:s');
		} else {
			$data['completed_by'] = 0;
			$data['completed_at'] = null;
		}
		$result = $ProjecttodosModel->update($todo_id, $data);
		if ($result) {
			$Return['result'] = 'Todo updated successfully.';
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
		}
		$this->output($Return);
	}
	public function delete_project_todo()
	{
		if($this->request->getVar('field_id')) {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			$todo_id = $this->request->getVar('field_id', FILTER_SANITIZE_STRING);
			$ProjecttodosModel = new ProjecttodosModel();
			$result = $ProjecttodosModel->delete($todo_id);
			if ($result) {
				$Return['result'] = 'Todo deleted successfully.';
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	public function edit_project_todo()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			$rules = [
				'todo_text' => [
					'rules'  => 'required',
					'errors' => [
						'required' => 'The todo field is required.'
					]
				]
			];
			if (!$this->validate($rules)) {
				$Return['error'] = $validation->getError('todo_text');
				$this->output($Return);
			} else {
				$todo_text = $this->request->getPost('todo_text', FILTER_SANITIZE_STRING);
				$todo_id = $this->request->getPost('todo_id', FILTER_SANITIZE_STRING);
				
				$ProjecttodosModel = new ProjecttodosModel();
				$data = [
					'todo_text' => $todo_text,
					'assigned_to' => $this->request->getPost('todo_assigned_to') ?: null
				];
				$result = $ProjecttodosModel->update($todo_id, $data);
				if ($result) {
					$Return['result'] = 'Todo updated successfully.';
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$this->output($Return);
			}
		}
	}
}
