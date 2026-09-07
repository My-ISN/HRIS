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

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\TasksModel;
use App\Models\ProjectsModel;
use App\Models\TasknotesModel;
use App\Models\TaskfilesModel;
use App\Models\SmstemplatesModel;
use App\Models\TaskdiscussionModel;
use App\Models\EmailtemplatesModel;
use App\Models\UsersDetailsModel;
use App\Models\DepartmentModel;
use App\Models\ProjectssModel;
use App\Models\NotificationsModel;
use App\Models\ProjecttodosModel;

class Tasks extends BaseController
{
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

			$avatars[] = ['src' => $src, 'name' => $name];
		}

		if (empty($avatars)) return '<span class="text-muted">-</span>';

		$visible = array_slice($avatars, 0, 3);
		$hidden  = array_slice($avatars, 3);
		$uid_key = 'tg_' . uniqid();

		$html = '<div class="team-grid">';
		foreach ($visible as $a) {
			$html .= '<img src="' . $a['src'] . '" title="' . htmlspecialchars($a['name'], ENT_QUOTES) . '" '
				. 'onerror="this.src=\'https://ui-avatars.com/api/?name=' . urlencode($a['name']) . '&background=random&color=fff&rounded=true&size=36\'" '
				. 'class="team-grid-avatar">';
		}
		if (!empty($hidden)) {
			$html .= '<span class="team-hidden" id="' . $uid_key . '">';
			foreach ($hidden as $a) {
				$html .= '<img src="' . $a['src'] . '" title="' . htmlspecialchars($a['name'], ENT_QUOTES) . '" '
					. 'onerror="this.src=\'https://ui-avatars.com/api/?name=' . urlencode($a['name']) . '&background=random&color=fff&rounded=true&size=36\'" '
					. 'class="team-grid-avatar">';
			}
			$html .= '</span>';
			$count = count($hidden);
			$html .= '<span class="team-toggle-btn" data-target="' . $uid_key . '" data-count="+' . $count . '">+' . $count . '</span>';
		}
		$html .= '</div>';
		return $html;
	}

	private function teamNameBadges(array $userIds, int $task_id = 0): string
	{
		$UsersModel = new \App\Models\UsersModel();
		$names = [];

		$colors = [
			['bg' => '#ede9fe', 'text' => '#5b21b6'],
			['bg' => '#dcfce7', 'text' => '#166534'],
			['bg' => '#dbeafe', 'text' => '#1e40af'],
			['bg' => '#fce7f3', 'text' => '#9d174d'],
			['bg' => '#fef3c7', 'text' => '#92400e'],
			['bg' => '#f0f9ff', 'text' => '#0369a1'],
			['bg' => '#fdf4ff', 'text' => '#7e22ce'],
			['bg' => '#ecfdf5', 'text' => '#065f46'],
			['bg' => '#fff1f2', 'text' => '#9f1239'],
			['bg' => '#fff7ed', 'text' => '#9a3412'],
			['bg' => '#f0fdf4', 'text' => '#14532d'],
			['bg' => '#eef2ff', 'text' => '#3730a3'],
		];

		// Ambil todo per user kalau ada task_id
		$todo_stats = [];
		if ($task_id > 0) {
			$ProjecttodosModel = new ProjecttodosModel();
			$all_todos = $ProjecttodosModel->where('task_id', $task_id)->findAll();
			foreach ($all_todos as $todo) {
				$uid = trim($todo['assigned_to'] ?? '');
				if (empty($uid)) continue;
				if (!isset($todo_stats[$uid])) $todo_stats[$uid] = ['total' => 0, 'done' => 0];
				$todo_stats[$uid]['total']++;
				if ($todo['is_completed']) $todo_stats[$uid]['done']++;
			}
		}

		foreach ($userIds as $uid) {
			$uid = trim($uid);
			if (empty($uid)) continue;
			$u = $UsersModel->find($uid);
			if (!$u) continue;
			$name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));
			if ($name) $names[] = ['name' => $name, 'uid' => $uid];
		}

		if (empty($names)) return '<span class="text-muted">-</span>';

		$html = '<div style="display:flex;flex-wrap:wrap;gap:4px;">';
		foreach ($names as $item) {
			$hash = 0;
			$uidStr = (string)$item['uid'];
			for ($j = 0; $j < strlen($uidStr); $j++) {
				$hash = ($hash * 31 + ord($uidStr[$j])) % 999983;
			}
			$idx = $hash % count($colors);
			$c   = $colors[$idx];

			// Todo percentage for this user
			$pct_html = '';
			if (isset($todo_stats[$item['uid']]) && $todo_stats[$item['uid']]['total'] > 0) {
				$done  = $todo_stats[$item['uid']]['done'];
				$total = $todo_stats[$item['uid']]['total'];
				$pct   = round(($done / $total) * 100);
				$pct_color = $pct == 100 ? '#00b894' : ($pct > 0 ? '#4680ff' : '#94a3b8');
				$pct_html = ' <span style="font-size:9px;font-weight:700;color:'.$pct_color.';">'.$done.'/'.$total.'</span>';
			}

			$html .= '<span style="background:'.$c['bg'].';color:'.$c['text'].';border-radius:20px;padding:2px 10px;font-size:11px;font-weight:600;white-space:nowrap;">'
				. htmlspecialchars($item['name'], ENT_QUOTES) . $pct_html . '</span>';
		}
		$html .= '</div>';
		return $html;
	}
	private function ensure_schema()
	{
		$db = \Config\Database::connect();
		if (!$db->fieldExists('is_pinned', 'ci_tasks')) {
			$db->query("ALTER TABLE `ci_tasks` ADD COLUMN `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `task_status`");
		}
		if (!$db->fieldExists('pinned_at', 'ci_tasks')) {
			$db->query("ALTER TABLE `ci_tasks` ADD COLUMN `pinned_at` DATETIME NULL DEFAULT NULL AFTER `is_pinned`");
		}
	}

	public function index()
	{
		$this->ensure_schema();
		$RolesModel  = new RolesModel();
		$UsersModel  = new UsersModel();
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
			if (!in_array('task1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.left_tasks') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'tasks';
		$data['breadcrumbs'] = lang('Dashboard.left_tasks');

		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		$DepartmentModel = new DepartmentModel();
		$ProjectssModel = new ProjectssModel();
		$TasksModel = new TasksModel();

		$data['all_departments'] = $DepartmentModel->where('company_id', $company_id)->findAll();
		$data['projects'] = $ProjectssModel->where('company_id', $company_id)->findAll();
		$data['staff_info'] = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->findAll();

		// Initial stats — akan di-override oleh AJAX tasks_stats segera setelah load
		$data['not_started'] = 0;
		$data['in_progress'] = 0;
		$data['completed']   = 0;
		$data['hold']        = 0;

		$data['subview'] = view('erp/projects/projects_tasks', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function tasks_grid()
	{
		$this->ensure_schema();
		helper(['url', 'file', 'form', 'main', 'erp']);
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
			if (!in_array('task1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.left_tasks') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'tasks_grid';
		$data['breadcrumbs'] = lang('Dashboard.left_tasks');

		$data['subview'] = view('erp/projects/projects_tasks_grid', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function task_client()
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
		if ($user_info['user_type'] != 'customer') {
			return redirect()->to(site_url('erp/desk'));
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.left_tasks') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'task_client';
		$data['breadcrumbs'] = lang('Dashboard.left_tasks');

		$data['subview'] = view('erp/projects/projects_task_client', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function task_details()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TasksModel = new TasksModel();
		$request = \Config\Services::request();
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
		$segment_id = $request->uri->getSegment(3);
		$ifield_id = udecode($segment_id);
		$isegment_val = $TasksModel->where('task_id', $ifield_id)->first();
		if (!$isegment_val) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] == 'staff') {
			$task_data = $TasksModel->where('company_id', $user_info['company_id'])->where('task_id', $ifield_id)->first();
		} else {
			$task_data = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_id', $ifield_id)->first();
		}
		$data['progress'] = $task_data['task_progress'];
		$data['title'] = lang('Projects.xin_task_details') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'task_details';
		$data['breadcrumbs'] = lang('Projects.xin_task_details');

		$data['subview'] = view('erp/projects/task_details', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function client_task_details()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TasksModel = new TasksModel();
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
		$isegment_val = $TasksModel->where('task_id', $ifield_id)->first();
		if (!$isegment_val) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}

		//$data['progress'] = $task_data['task_progress'];
		$data['title'] = lang('Projects.xin_task_details') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'task_details';
		$data['breadcrumbs'] = lang('Projects.xin_task_details');

		$data['subview'] = view('erp/projects/client_task_details', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function tasks_summary()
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
		$data['path_url'] = 'tasks';
		$data['breadcrumbs'] = lang('Dashboard.dashboard_employees');

		$data['subview'] = view('erp/projects/tasks_summary', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function tasks_calendar()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));

		}

		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$TasksModel = new TasksModel();
		$SystemModel = new SystemModel();
		$DepartmentModel = new DepartmentModel();
		$UsersDetailsModel = new UsersDetailsModel();

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();

		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}

		if ($user_info['user_type'] != 'company') {
			if (!in_array('tasks_calendar', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}

		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$ProjectssModel = new \App\Models\ProjectssModel();

		$dept_filter = $this->request->getVar('department_filter');
		$project_filter = $this->request->getVar('project_filter');

		$cid = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];
		
		// Base Query for tasks
		$tasks_query = $TasksModel->where('company_id', $cid);
		if (!empty($project_filter)) {
			$tasks_query->where('project_id', $project_filter);
		}
		if (!empty($dept_filter)) {
			$projects_in_dept = $ProjectssModel->where('department_id', $dept_filter)->findAll();
			$project_ids = array_column($projects_in_dept, 'project_id');
			if (!empty($project_ids)) {
				$tasks_query->whereIn('project_id', $project_ids);
			} else {
				$tasks_query->where('task_id', -1);
			}
		}

		$all_tasks = $tasks_query->findAll();
		$filtered_tasks = [];
		$staff_filter = $this->request->getVar('staff_filter');

		if ($user_info['user_type'] == 'staff') {
			$department_id    = $user_detail['department_id'] ?? 0;
			$has_task9_access = in_array('task9', staff_role_resource());

			if ($has_task9_access && $department_id != 0) {
				$dept_users_details = $UsersDetailsModel->where('department_id', $department_id)->findAll();
				$staff_user_ids     = array_column($dept_users_details, 'user_id');
			} else {
				$staff_user_ids = [$user_info['user_id']];
			}

			$dept_project_ids = [];
			if ($department_id != 0) {
				$dept_projs       = $ProjectssModel->where('company_id', $cid)->where('department_id', $department_id)->findAll();
				$dept_project_ids = array_column($dept_projs, 'project_id');
			}

			foreach ($all_tasks as $task) {
				$assigned_ids = array_map('trim', explode(',', $task['assigned_to'] ?? ''));

				if ($has_task9_access && $department_id != 0) {
					if (!in_array($task['project_id'], $dept_project_ids)) continue;
					if (!array_intersect($assigned_ids, $staff_user_ids)) continue;
				} else {
					if ($department_id != 0 && !empty($dept_project_ids)) {
						if (!in_array($task['project_id'], $dept_project_ids)) continue;
					}
					if (!in_array((string)$user_info['user_id'], $assigned_ids)) continue;
				}
				$filtered_tasks[] = $task;
			}
		} else {
			// Company — filter by staff jika ada
			foreach ($all_tasks as $task) {
				if (!empty($staff_filter)) {
					$assigned_ids = array_map('trim', explode(',', $task['assigned_to'] ?? ''));
					if (!in_array((string)$staff_filter, $assigned_ids)) continue;
				}
				$filtered_tasks[] = $task;
			}
		}

		// Fetch Filter Data
		$data['projects'] = $ProjectssModel->where('company_id', $cid)->orderBy('project_id', 'DESC')->findAll();
		if ($user_info['user_type'] == 'company') {
			$data['departments'] = $DepartmentModel->where('company_id', $cid)->orderBy('department_id', 'ASC')->findAll();
			$data['staff_info']  = $UsersModel->where('company_id', $cid)->where('user_type', 'staff')->findAll();
		} else {
			$data['departments'] = [];
			$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
			$data['staff_info']  = [];
			$department_id = $user_detail['department_id'] ?? 0;
			if ($department_id != 0) {
				$department = $DepartmentModel->where('department_id', $department_id)->first();
				if ($department) $data['departments'][] = $department;
			}
		}

		$data['title'] = lang('Dashboard.xin_acc_calendar') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'employees';
		$data['breadcrumbs'] = lang('Dashboard.xin_acc_calendar');
		$data['tasks'] = $filtered_tasks;
		$data['user_info'] = $user_info;
		$data['dept_filter'] = $dept_filter;
		$data['project_filter'] = $project_filter;

		$data['subview'] = view('erp/projects/calendar_tasks', $data);
		return view('erp/layout/layout_main', $data);
	}

	public function tasks_scrum_board()
	{
		// FIX: Load the common helpers. 
		// 'main' and 'erp' are the most likely names for your project's custom helpers.
		helper(['url', 'file', 'form', 'main', 'erp']);
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TasksModel = new TasksModel();
		$UsersDetailsModel = new UsersDetailsModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$ProjectssModel = new \App\Models\ProjectssModel();
		$DepartmentModel = new \App\Models\DepartmentModel();

		$dept_filter = $this->request->getGet('department_filter');
		$project_filter = $this->request->getGet('project_filter');
		$staff_filter = $this->request->getGet('staff_filter');

		$cid = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

		// Base Query for tasks
		$tasks_query = $TasksModel->where('company_id', $cid);
		if (!empty($project_filter)) {
			$tasks_query->where('project_id', $project_filter);
		}
		if (!empty($dept_filter)) {
			$projects_in_dept = $ProjectssModel->where('department_id', $dept_filter)->findAll();
			$project_ids = array_column($projects_in_dept, 'project_id');
			if (!empty($project_ids)) {
				$tasks_query->whereIn('project_id', $project_ids);
			} else {
				$tasks_query->where('task_id', -1);
			}
		}

		$all_tasks = $tasks_query->findAll();
		$not_started_tasks = [];
		$inprogress_tasks  = [];
		$completed_tasks   = [];
		$cancelled_tasks   = [];
		$hold_tasks        = [];

		if ($user_info['user_type'] == 'staff') {
			$user_detail      = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
			$department_id    = $user_detail['department_id'] ?? 0;
			$has_task9_access = in_array('task9', staff_role_resource());

			if ($has_task9_access && $department_id != 0) {
				$dept_users_details = $UsersDetailsModel->where('department_id', $department_id)->findAll();
				$staff_user_ids     = array_column($dept_users_details, 'user_id');
			} else {
				$staff_user_ids = [$user_info['user_id']];
			}

			$dept_project_ids = [];
			if ($department_id != 0) {
				$dept_projs       = $ProjectssModel->where('company_id', $cid)->where('department_id', $department_id)->findAll();
				$dept_project_ids = array_column($dept_projs, 'project_id');
			}

			foreach ($all_tasks as $task) {
				$assigned_ids = array_map('trim', explode(',', $task['assigned_to'] ?? ''));

				if ($has_task9_access && $department_id != 0) {
					if (!in_array($task['project_id'], $dept_project_ids)) continue;
					if (!array_intersect($assigned_ids, $staff_user_ids)) continue;
				} else {
					// Tanpa task9 — filter by dept project AND assigned to self
					if ($department_id != 0 && !empty($dept_project_ids)) {
						if (!in_array($task['project_id'], $dept_project_ids)) continue;
					}
					if (!in_array((string)$user_info['user_id'], $assigned_ids)) continue;
				}

				switch ($task['task_status']) {
					case 0: $not_started_tasks[] = $task; break;
					case 1: $inprogress_tasks[]  = $task; break;
					case 2: $completed_tasks[]   = $task; break;
					case 3: $cancelled_tasks[]   = $task; break;
					case 4: $hold_tasks[]        = $task; break;
				}
			}
		} else {
			foreach ($all_tasks as $task) {
				// Filter by staff jika ada
				if (!empty($staff_filter)) {
					$assigned_ids = array_map('trim', explode(',', $task['assigned_to'] ?? ''));
					if (!in_array((string)$staff_filter, $assigned_ids)) continue;
				}
				switch ($task['task_status']) {
					case 0: $not_started_tasks[] = $task; break;
					case 1: $inprogress_tasks[]  = $task; break;
					case 2: $completed_tasks[]   = $task; break;
					case 3: $cancelled_tasks[]   = $task; break;
					case 4: $hold_tasks[]        = $task; break;
				}
			}
		}
		// Fetch Filter Data
		$data['projects'] = $ProjectssModel->where('company_id', $cid)->orderBy('project_id', 'DESC')->findAll();
		if ($user_info['user_type'] == 'company') {
			$data['departments'] = $DepartmentModel->where('company_id', $cid)->orderBy('department_id', 'ASC')->findAll();
		} else {
			$data['departments'] = [];
			$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
			$department_id = $user_detail['department_id'] ?? 0;
			if ($department_id != 0) {
				$department = $DepartmentModel->where('department_id', $department_id)->first();
				if ($department) $data['departments'][] = $department;
			}
		}

		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_projects_scrm_board') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'tasks_scrum_board';
		$data['breadcrumbs'] = lang('Dashboard.xin_projects_scrm_board');

		$data['not_started_tasks'] = $not_started_tasks;
		$data['inprogress_tasks'] = $inprogress_tasks;
		$data['completed_tasks'] = $completed_tasks;
		$data['cancelled_tasks'] = $cancelled_tasks;
		$data['hold_tasks'] = $hold_tasks;
		$data['user_info'] = $user_info;
		$data['dept_filter'] = $dept_filter;
		$data['project_filter'] = $project_filter;
		$data['staff_filter'] = $staff_filter;
		$data['staff_info'] = $UsersModel->where('company_id', $cid)->where('user_type', 'staff')->findAll();

		$data['subview'] = view('erp/projects/projects_tasks_scrum_board', $data);
		return view('erp/layout/layout_main', $data);
	}

	// record list
	public function tasks_list()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}

		$UsersModel = new UsersModel();
		$UsersDetailsModel = new UsersDetailsModel();
		$TasksModel = new TasksModel();
		$ProjectssModel = new ProjectssModel();

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$dept_filter = $this->request->getVar('department_filter');
		$project_filter = $this->request->getVar('project_filter');
		$staff_filter   = $this->request->getVar('staff_filter');

		if ($user_info['user_type'] == 'staff') {
			// Ambil detail user dan departemennya
			$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
			$department_id = $user_detail['department_id'] ?? 0;

			// Cek apakah user memiliki akses task9
			$has_task9_access = in_array('task9', staff_role_resource());

			// Jika punya akses task9 → ambil semua user di departemennya
			// Jika tidak → hanya ambil ID user itu sendiri
			if ($has_task9_access && $department_id != 0) {
				$dept_users_details = $UsersDetailsModel->where('department_id', $department_id)->findAll();
				$staff_user_ids = array_column($dept_users_details, 'user_id');
			} else {
				$staff_user_ids = [$user_info['user_id']];
			}


			// Build query for all tasks
			$tasks_query = $TasksModel->orderBy('is_pinned', 'DESC')->orderBy('pinned_at', 'DESC')->orderBy('task_progress', 'DESC')->orderBy('task_id', 'ASC');
			
			if (!empty($project_filter)) {
				$tasks_query->where('project_id', $project_filter);
			}

			// Ambil project ID yang ada di department staff
			$dept_project_ids = [];
			if ($department_id != 0) {
				$dept_projs = $ProjectssModel->where('company_id', $user_info['company_id'])->where('department_id', $department_id)->findAll();
				$dept_project_ids = array_column($dept_projs, 'project_id');
			}

			$all_tasks = $tasks_query->findAll();
			$get_data = [];

			foreach ($all_tasks as $task) {
				$assigned_ids = array_map('trim', explode(',', $task['assigned_to'] ?? ''));
				$task_in_dept = in_array($task['project_id'], $dept_project_ids);

				if ($has_task9_access && $department_id != 0) {
					// task9: lihat task se-dept, tapi hanya jika projectnya di dept sendiri
					// DAN minimal ada 1 anggota dept yang di-assign
					if (!$task_in_dept) continue;
					if (!array_intersect($assigned_ids, $staff_user_ids)) continue;
				} else {
					// Tanpa task9: hanya task yang user sendiri di-assign
					if (!in_array((string)$user_info['user_id'], $assigned_ids)) continue;
				}

				$get_data[] = $task;
			}
		} else {
			// Jika company, tampilkan semua task milik company
			$query = $TasksModel->where('company_id', $user_info['user_id'])->orderBy('is_pinned', 'DESC')->orderBy('pinned_at', 'DESC')->orderBy('task_progress', 'DESC')->orderBy('task_id', 'ASC');
			
			// Apply project filter
			if (!empty($project_filter)) {
				$query->where('project_id', $project_filter);
			}
			
			// Apply department filter via Project ID
			if (!empty($dept_filter)) {
				$projects = $ProjectssModel->where('department_id', $dept_filter)->findAll();
				$project_ids = array_column($projects, 'project_id');
				if (!empty($project_ids)) {
					$query->whereIn('project_id', $project_ids);
				} else {
					$query->where('task_id', -1);
				}
			}
			
			$get_data_raw = $query->findAll();

			// Apply staff filter
			if (!empty($staff_filter)) {
				$get_data = array_filter($get_data_raw, function($t) use ($staff_filter) {
					$aids = array_map('trim', explode(',', $t['assigned_to'] ?? ''));
					return in_array((string)$staff_filter, $aids);
				});
				$get_data = array_values($get_data);
			} else {
				$get_data = $get_data_raw;
			}
		}

		$data = [];
		foreach ($get_data as $r) {
			$is_pinned = !empty($r['is_pinned']) && $r['is_pinned'] == 1;

			// Tombol Pin
			if ($is_pinned) {
				$pin_btn = '<span data-toggle="tooltip" title="Lepas Pin (Unpin)"><button type="button" class="btn btn-sm btn-warning toggle-task-pin active" data-task-id="' . uencode($r['task_id']) . '" style="margin-right:2px;"><i class="fas fa-thumbtack"></i></button></span> ';
				$pin_icon = '<button type="button" class="btn btn-xs toggle-task-pin p-0 mr-1 border-0 bg-transparent" data-task-id="' . uencode($r['task_id']) . '" title="Lepas Pin" style="cursor:pointer; color:#f59e0b; vertical-align:middle;"><i class="fas fa-thumbtack"></i></button> <span class="badge badge-warning text-dark font-weight-bold mr-1" style="font-size:10px; border-radius:4px; padding:2px 5px;" title="Task ini di-pin ke paling atas"><i class="fas fa-thumbtack mr-1"></i>PIN</span> ';
			} else {
				$pin_btn = '<span data-toggle="tooltip" title="Pin ke Paling Atas"><button type="button" class="btn btn-sm btn-light-secondary toggle-task-pin" data-task-id="' . uencode($r['task_id']) . '" style="margin-right:2px;"><i class="fas fa-thumbtack" style="opacity:0.6;"></i></button></span> ';
				$pin_icon = '<button type="button" class="btn btn-xs toggle-task-pin p-0 mr-1 border-0 bg-transparent text-muted" data-task-id="' . uencode($r['task_id']) . '" title="Pin ke Paling Atas" style="cursor:pointer; opacity:0.35; vertical-align:middle;" onmouseover="this.style.opacity=1;this.style.color=\'#f59e0b\'" onmouseout="this.style.opacity=0.35;this.style.color=\'\'"><i class="fas fa-thumbtack"></i></button> ';
			}

			// Tombol aksi
			$delete = (in_array('task4', staff_role_resource()) || $user_info['user_type'] == 'company') ?
				'<span data-toggle="tooltip" title="Hapus"><button type="button" class="btn btn-sm btn-light-danger delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['task_id']) . '"><i class="feather icon-trash-2"></i></button></span>' :
				'';

			$view = '<span data-toggle="tooltip" title="Detail"><a href="' . site_url('erp/task-detail') . '/' . uencode($r['task_id']) . '" target="_blank"><button type="button" class="btn btn-sm btn-light-primary"><i class="feather icon-arrow-right"></i></button></a></span>';

			// Assigned to
			$assigned_to = explode(',', $r['assigned_to']);
			$multi_users = $this->teamAvatarGrid($assigned_to);

			// Progress bar
			$progress = (int)$r['task_progress'];
			if ($progress <= 20) $progress_class = 'bg-danger';
			else if ($progress <= 50) $progress_class = 'bg-warning';
			else if ($progress <= 75) $progress_class = 'bg-info';
			else $progress_class = 'bg-success';

			$progress_bar = '<div class="progress" style="height: 10px;"><div class="progress-bar ' . $progress_class . '" role="progressbar" style="width: ' . $progress . '%;" aria-valuenow="' . $progress . '" aria-valuemin="0" aria-valuemax="100">' . $progress . '%</div></div>';

			// Status
			$status_labels = [
				'0' => '<span class="badge badge-light-warning">Not Started</span>',
				'1' => '<span class="badge badge-light-primary">In Progress</span>',
				'2' => '<span class="badge badge-light-success">Completed</span>',
				'3' => '<span class="badge badge-light-danger">Cancelled</span>',
				'4' => '<span class="badge badge-light-danger">On Hold</span>'
			];
			$status = $status_labels[(string)$r['task_status']] ?? '-';

			// Tampilkan data ke table
			$_badges = '';
			if (empty(trim($r['assigned_to'] ?? ''))) {
				$_badges .= ' <span style="background:#fff3cd;color:#856404;border-radius:10px;padding:1px 7px;font-size:10px;font-weight:700;">⚠ Unassigned</span>';
			}
			$_end_ts = strtotime($r['end_date'] ?? '');
			if ($_end_ts && $_end_ts < strtotime(date('Y-m-d')) && $r['task_status'] != 2) {
				$_badges .= ' <span style="background:#f8d7da;color:#842029;border-radius:10px;padding:1px 7px;font-size:10px;font-weight:700;">🔴 Overdue</span>';
			}
			$itask_name = '
				' . $pin_icon . $r['task_name'] . $_badges . '
				<div class="overlay-edit">' . $pin_btn . $view . $delete . '</div>
			';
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

			$assign_member = explode(',', $r['task_assignees']);
			$assign_member_user = $this->teamNameBadges($assign_member, $r['task_id']);

			// Todo progress
			$ProjecttodosModel = new ProjecttodosModel();
			$total_todos     = $ProjecttodosModel->where('task_id', $r['task_id'])->countAllResults();
			$completed_todos = $ProjecttodosModel->where('task_id', $r['task_id'])->where('is_completed', 1)->countAllResults();
			if ($total_todos > 0) {
				$todo_pct = round(($completed_todos / $total_todos) * 100);
				$todo_progress = '<span style="font-size:12px;font-weight:700;color:' . ($todo_pct == 100 ? '#00b894' : ($todo_pct > 0 ? '#4680ff' : '#94a3b8')) . ';">'
					. $completed_todos . '/' . $total_todos . '</span>'
					. ' <small style="color:#94a3b8;font-size:10px;">(' . $todo_pct . '%)</small>';
			} else {
				$todo_progress = '<span style="color:#94a3b8;font-size:12px;">-</span>';
			}

			$data[] = [
				$itask_name,
				$assign_member_user,
				$todo_progress,
				$progress_bar,
				$status,
				set_date_format($r['start_date']),
				$remaining_text,
			];
		}

		header('Content-Type: application/json');
		echo json_encode([
			'data' => $data
		]);
		exit();
	}

	public function toggle_pin()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Silakan login terlebih dahulu'])->setStatusCode(401);
		}
		$this->ensure_schema();

		$raw_task_id = $this->request->getPost('task_id');
		$task_id = udecode($raw_task_id);
		if (!$task_id || !is_numeric($task_id)) {
			$task_id = (int)$raw_task_id;
		}

		$TasksModel = new TasksModel();
		$task = $TasksModel->find($task_id);
		if (!$task) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Task tidak ditemukan'])->setStatusCode(404);
		}

		$new_pin = (!empty($task['is_pinned']) && $task['is_pinned'] == 1) ? 0 : 1;
		$update_data = [
			'is_pinned' => $new_pin,
			'pinned_at' => $new_pin ? date('Y-m-d H:i:s') : null,
		];

		$TasksModel->update($task_id, $update_data);

		return $this->response->setJSON([
			'status'    => 'ok',
			'is_pinned' => $new_pin,
			'message'   => $new_pin ? 'Task berhasil di-pin ke paling atas.' : 'Pin task berhasil dilepas.',
			'csrf_hash' => csrf_hash()
		]);
	}
	public function tasks_stats()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}

		$UsersModel = new UsersModel();
		$UsersDetailsModel = new UsersDetailsModel();
		$TasksModel = new TasksModel();
		$ProjectssModel = new ProjectssModel();

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$dept_filter = $this->request->getVar('department_filter');
		$project_filter = $this->request->getVar('project_filter');

		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

		if ($user_info['user_type'] == 'staff') {
			// Sama persis dengan logika tasks_list
			$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
			$department_id = $user_detail['department_id'] ?? 0;
			$has_task9_access = in_array('task9', staff_role_resource());

			if ($has_task9_access && $department_id != 0) {
				$dept_users_details = $UsersDetailsModel->where('department_id', $department_id)->findAll();
				$staff_user_ids = array_column($dept_users_details, 'user_id');
			} else {
				$staff_user_ids = [$user_info['user_id']];
			}

			// Project ID di dept staff
			$dept_project_ids = [];
			if ($department_id != 0) {
				$dept_projs = $ProjectssModel->where('company_id', $company_id)->where('department_id', $department_id)->findAll();
				$dept_project_ids = array_column($dept_projs, 'project_id');
			}

			$query = $TasksModel->where('company_id', $company_id);
			if (!empty($project_filter)) {
				$query->where('project_id', $project_filter);
			}
			$all_tasks = $query->findAll();

			$not_started = 0; $in_progress = 0; $completed = 0; $hold = 0;
			foreach ($all_tasks as $task) {
				$assigned_ids = array_map('trim', explode(',', $task['assigned_to'] ?? ''));
				$task_in_dept = in_array($task['project_id'], $dept_project_ids);

				if ($has_task9_access && $department_id != 0) {
					if (!$task_in_dept) continue;
					if (!array_intersect($assigned_ids, $staff_user_ids)) continue;
				} else {
					if (!in_array((string)$user_info['user_id'], $assigned_ids)) continue;
				}

				switch ((string)$task['task_status']) {
					case '0': $not_started++; break;
					case '1': $in_progress++; break;
					case '2': $completed++; break;
					case '4': $hold++; break;
				}
			}
		} else {
			// Company: bisa filter by dept
			$query = $TasksModel->where('company_id', $company_id);
			if (!empty($project_filter)) {
				$query->where('project_id', $project_filter);
			}
			if (!empty($dept_filter)) {
				$projects = $ProjectssModel->where('department_id', $dept_filter)->findAll();
				$project_ids = array_column($projects, 'project_id');
				if (!empty($project_ids)) {
					$query->whereIn('project_id', $project_ids);
				} else {
					$query->where('task_id', -1);
				}
			}
			$all_tasks = $query->findAll();

			$not_started = 0; $in_progress = 0; $completed = 0; $hold = 0;
			foreach ($all_tasks as $task) {
				switch ((string)$task['task_status']) {
					case '0': $not_started++; break;
					case '1': $in_progress++; break;
					case '2': $completed++; break;
					case '4': $hold++; break;
				}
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
	public function client_tasks_list()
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
		$TasksModel = new TasksModel();
		$MainModel = new MainModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$get_data = $MainModel->get_client_tasks($usession['sup_user_id']);
		//->where('project_id',$project_data['project_id']
		$data = array();

		foreach ($get_data as $r) {

			$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r->task_id) . '"><i class="feather icon-trash-2"></i></button></span>';

			$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '"><a href="' . site_url('erp/task-details') . '/' . uencode($r->task_id) . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-arrow-right"></i></button></a></span>';
			//assigned user
			$assigned_to = explode(',', $r->assigned_to);
			$multi_users = $this->teamAvatarGrid($assigned_to);

			$start_date = set_date_format($r->start_date);
			$end_date = set_date_format($r->end_date);
			// get project
			$_project = $ProjectsModel->where('project_id', $r->project_id)->first();
			if ($_project) {
				$ptitle = $_project['title'];
			} else {
				$ptitle = '--';
			}
			// task progress
			if ($r->task_progress <= 20) {
				$progress_class = 'bg-danger';
			} else if ($r->task_progress > 20 && $r->task_progress <= 50) {
				$progress_class = 'bg-warning';
			} else if ($r->task_progress > 50 && $r->task_progress <= 75) {
				$progress_class = 'bg-info';
			} else {
				$progress_class = 'bg-success';
			}

			$progress_bar = '<div class="progress" style="height: 10px;"><div class="progress-bar ' . $progress_class . ' progress-bar-striped" role="progressbar" style="width: ' . $r->task_progress . '%;" aria-valuenow="' . $r->task_progress . '" aria-valuemin="0" aria-valuemax="100">' . $r->task_progress . '%</div></div>';

			// task status			
			if ($r->task_status == 0) {
				$status = '<span class="badge badge-light-warning">' . lang('Projects.xin_not_started') . '</span>';
			} else if ($r->task_status == 1) {
				$status = '<span class="badge badge-light-primary">' . lang('Projects.xin_in_progress') . '</span>';
			} else if ($r->task_status == 2) {
				$status = '<span class="badge badge-light-success">' . lang('Projects.xin_completed') . '</span>';
			} else if ($r->task_status == 3) {
				$status = '<span class="badge badge-light-danger">' . lang('Projects.xin_project_cancelled') . '</span>';
			} else {
				$status = '<span class="badge badge-light-danger">' . lang('Projects.xin_project_hold') . '</span>';
			}
			$overall_progress = $progress_bar . $status;
			$combhr = $view . $delete;
			$itask_name = '
				' . $r->task_name . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>';
			$end_date_raw = $r->end_date;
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
				$multi_users,
				$start_date,
				$remaining_text,
				$ptitle,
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
	public function client_profile_tasks_list()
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
		$ProjectsModel = new ProjectsModel();
		$MainModel = new MainModel();
		$TasksModel = new TasksModel();
		$client_id = udecode($this->request->getVar('client_id', FILTER_SANITIZE_STRING));
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$company_id = $user_info['company_id'];
		} else {
			$company_id = $usession['sup_user_id'];
		}
		//	$project_data = $ProjectsModel->where('company_id',$company_id)->where('client_id',$client_id)->first();
		$get_data = $MainModel->get_client_tasks($client_id);
		//$get_data = $TasksModel->where('company_id',$company_id)->where('project_id',$project_data['project_id'])->orderBy('task_progress', 'DESC')->orderBy('task_id', 'ASC')->findAll();

		$data = array();

		foreach ($get_data as $r) {

			$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r->task_id) . '"><i class="feather icon-trash-2"></i></button></span>';

			$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '"><a href="' . site_url('erp/task-detail') . '/' . uencode($r->task_id) . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-arrow-right"></i></button></a></span>';
			//assigned user
			$assigned_to = explode(',', $r->assigned_to);
			$multi_users = $this->teamAvatarGrid($assigned_to);

			$start_date = set_date_format($r->start_date);
			$end_date = set_date_format($r->end_date);
			// get project
			$_project = $ProjectsModel->where('project_id', $r->project_id)->first();

			// task progress
			if ($r->task_progress <= 20) {
				$progress_class = 'bg-danger';
			} else if ($r->task_progress > 20 && $r->task_progress <= 50) {
				$progress_class = 'bg-warning';
			} else if ($r->task_progress > 50 && $r->task_progress <= 75) {
				$progress_class = 'bg-info';
			} else {
				$progress_class = 'bg-success';
			}

			$progress_bar = '<div class="progress" style="height: 10px;"><div class="progress-bar ' . $progress_class . ' progress-bar-striped" role="progressbar" style="width: ' . $r->task_progress . '%;" aria-valuenow="' . $r->task_progress . '" aria-valuemin="0" aria-valuemax="100">' . $r->task_progress . '%</div></div>';

			// task status			
			if ($r->task_status == 0) {
				$status = '<span class="badge badge-light-warning">' . lang('Projects.xin_not_started') . '</span>';
			} else if ($r->task_status == 1) {
				$status = '<span class="badge badge-light-primary">' . lang('Projects.xin_in_progress') . '</span>';
			} else if ($r->task_status == 2) {
				$status = '<span class="badge badge-light-success">' . lang('Projects.xin_completed') . '</span>';
			} else if ($r->task_status == 3) {
				$status = '<span class="badge badge-light-danger">' . lang('Projects.xin_project_cancelled') . '</span>';
			} else {
				$status = '<span class="badge badge-light-danger">' . lang('Projects.xin_project_hold') . '</span>';
			}
			$overall_progress = $progress_bar . $status;
			$combhr = $view . $delete;
			$itask_name = '
				' . $r->task_name . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>';
			$data[] = array(
				$itask_name,
				$_project['title'],
				$multi_users,
				$overall_progress,
				$end_date,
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
	public function add_task()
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
				'task_name' => [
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
				'project_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_project_field_error')
					]
				],
				'summary' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"task_name" => $validation->getError('task_name'),
					"start_date" => $validation->getError('start_date'),
					"end_date" => $validation->getError('end_date'),
					"project_id" => $validation->getError('project_id'),
					"summary" => $validation->getError('summary')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$task_name = $this->request->getPost('task_name', FILTER_SANITIZE_STRING);
				$start_date = $this->request->getPost('start_date', FILTER_SANITIZE_STRING);
				$end_date = $this->request->getPost('end_date', FILTER_SANITIZE_STRING);
				$project_id = $this->request->getPost('project_id', FILTER_SANITIZE_STRING);
				$task_hour = $this->request->getPost('task_hour', FILTER_SANITIZE_STRING);
				$summary = $this->request->getPost('summary', FILTER_SANITIZE_STRING);
				$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
				$assigned_to = $this->request->getPost('assigned_to');
				if($assigned_to) {
					$employee_ids = implode(',', $assigned_to);
				} else {
					$employee_ids = '';
				}
				
				$task_assignees = $this->request->getPost('task_assignees');
				if($task_assignees) {
					$assign_ids = implode(',', $task_assignees);
				} else {
					$assign_ids = '';
				}

				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else if ($user_info['user_type'] == 'customer') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'task_name' => $task_name,
					'start_date'  => $start_date,
					'end_date'  => $end_date,
					'project_id'  => $project_id,
					'summary'  => $summary,
					'task_hour'  => $task_hour,
					'description'  => $description,
					'assigned_to' => $employee_ids,
					'task_assignees' => $assign_ids,
					'task_progress'  => 0,
					'task_status'  => 0,
					'task_note'  => '',
					'created_by'  => $usession['sup_user_id'],
					'created_at' => date('Y-m-d H:i:s'),
					'assigned_to'  => $employee_ids,
				];
				$TasksModel = new TasksModel();
				$result = $TasksModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_task_added_msg');
					// --- Recalculate Project Progress ---
					if ($project_id > 0) {
						$this->recalculate_project_progress($project_id);
					}

					// --- NOTIFICATION ---
					try {
						$NotificationsModel = new NotificationsModel();
						$assigned_staff_ids = explode(',', $employee_ids);
						foreach ($assigned_staff_ids as $staff_id) {
							if (empty($staff_id)) continue;

							$notif_data = [
								'company_id'            => $company_id,
								'subject'               => 'Tugas Baru',
								'notification_code'     => generate_random_code(),
								'department_id'         => null,
								'employee_id'           => $staff_id,
								'notification_priority' => 3, // High
								'description'           => 'Anda telah ditugaskan task baru: "' . $task_name . '"',
								'notification_status'   => 1,
								'created_by'            => $usession['sup_user_id'],
								'created_at'            => date('Y-m-d H:i:s')
							];
							$NotificationsModel->insert($notif_data);
						}
					} catch (\Exception $e) {
						log_message('error', 'Notification Error (Task): ' . $e->getMessage());
					}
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
	public function update_task()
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
				'task_name' => [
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
				'project_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_project_field_error')
					]
				],
				'summary' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"task_name" => $validation->getError('task_name'),
					"start_date" => $validation->getError('start_date'),
					"end_date" => $validation->getError('end_date'),
					"project_id" => $validation->getError('project_id'),
					"summary" => $validation->getError('summary')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$task_name = $this->request->getPost('task_name', FILTER_SANITIZE_STRING);
				$start_date = $this->request->getPost('start_date', FILTER_SANITIZE_STRING);
				$end_date = $this->request->getPost('end_date', FILTER_SANITIZE_STRING);
				$project_id = $this->request->getPost('project_id', FILTER_SANITIZE_STRING);
				$task_hour = $this->request->getPost('task_hour', FILTER_SANITIZE_STRING);
				$summary = $this->request->getPost('summary', FILTER_SANITIZE_STRING);
				$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$assigned_ids = implode(',', $this->request->getPost('assigned_to', FILTER_SANITIZE_STRING));
				$task_assign_ids = implode(',', $this->request->getPost('task_assignees', FILTER_SANITIZE_STRING));
				$associated_goals = implode(',', $this->request->getPost('associated_goals', FILTER_SANITIZE_STRING));
				$employee_ids = $assigned_ids;
				$data = [
					'task_name' => $task_name,
					'start_date'  => $start_date,
					'end_date'  => $end_date,
					'project_id'  => $project_id,
					'task_hour'  => $task_hour,
					'summary'  => $summary,
					'description'  => $description,
					'assigned_to'  => $employee_ids,
					'task_assignees'  => $task_assign_ids,
					'associated_goals'  => $associated_goals
				];
				$TasksModel = new TasksModel();
				$UsersModel = new UsersModel();
				$SystemModel = new SystemModel();
				$SmstemplatesModel = new SmstemplatesModel();
				$EmailtemplatesModel = new EmailtemplatesModel();
				$xin_system = $SystemModel->where('setting_id', 1)->first();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'company') {
					$company_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				} else {
					$company_info = $UsersModel->where('company_id', $user_info['company_id'])->first();
				}
				$result = $TasksModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_task_updated_msg');
					// --- Recalculate Project Progress ---
					if ($project_id > 0) {
						$this->recalculate_project_progress($project_id);
					}
					if ($xin_system['enable_email_notification'] == 1) {
						// Send mail start
						$itemplate = $EmailtemplatesModel->where('template_id', 10)->first();
						$isubject = $itemplate['subject'];
						$ibody = html_entity_decode($itemplate['message']);
						$fbody = str_replace(array("{site_name}", "{task_name}", "{task_due_date}"), array($company_info['company_name'], $task_name, $end_date), $ibody);
						foreach ($this->request->getPost('assigned_to', FILTER_SANITIZE_STRING) as $_staff_id) {
							$staff_info = $UsersModel->where('user_id', $_staff_id)->first();
							if ($staff_info != null) {
								timehrm_mail_data($company_info['email'], $company_info['company_name'], $staff_info['email'], $isubject, $fbody);
							}
						}
						// Send mail end
					}
					if ($xin_system['enable_sms_notification'] == 1) {
						$stemplate = $SmstemplatesModel->where('template_id', 2)->first();
						$sbody = html_entity_decode($stemplate['message']);
						foreach ($this->request->getPost('assigned_to', FILTER_SANITIZE_STRING) as $_staff_id) {
							$staff_info = $UsersModel->where('user_id', $_staff_id)->first();
							$fbody = str_replace(array("{firstname}", "{task_name}"), array($staff_info['first_name'], $task_name), $sbody);
							timehrm_sms_data($staff_info['contact_number'], $fbody);
						}
					}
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
	public function update_task_progress()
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
				'progres_val' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_progress_field_error')
					]
				],
				'status' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"progres_val" => $validation->getError('progres_val'),
					"status" => $validation->getError('status'),
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$progres_val = $this->request->getPost('progres_val', FILTER_SANITIZE_STRING);
				$status = $this->request->getPost('status', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$data = [
					'task_progress' => $progres_val,
					'task_status'  => $status
				];
				$TasksModel = new TasksModel();
				$result = $TasksModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_task_status_updated_msg');
					// --- Recalculate Project Progress ---
					$task_info = $TasksModel->find($id);
					if ($task_info && $task_info['project_id'] > 0) {
						$this->recalculate_project_progress($task_info['project_id']);
					}
					// --- TRACKER ---
					log_user_action('Update Task Progress', 'ci_tasks', $id, 'Mengubah progress task menjadi: ' . $progres_val . '%');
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
					'task_id' => $id,
					'employee_id'  => $usession['sup_user_id'],
					'task_note'  => $description,
					'created_at' => date('d-m-Y h:i:s')
				];
				$TasknotesModel = new TasknotesModel();
				$result = $TasknotesModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_task_note_added_msg');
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
	public function update_task_status()
	{
		if ($this->request->getVar('xfieldid')) {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');
			$task_id = $this->request->getVar('xfieldid', FILTER_SANITIZE_STRING);
			$task_status = $this->request->getVar('xfieldst', FILTER_SANITIZE_STRING);
			$Return['csrf_hash'] = csrf_hash();

			$userId = $usession['sup_user_id'] ?? null;

			$TasksModel = new TasksModel();
			$task = $TasksModel->find($task_id);

			if (!$task) {
				$Return['error'] = lang('Main.xin_error_msg'); // task not found
				$this->output($Return);
				return;
			}

			// siapkan data update
			$data = ['task_status' => $task_status];

			$result = $TasksModel->update($task_id, $data);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_task_status_updated_msg');
				// --- TRACKER ---
				$status_names = ['0' => 'Not Started', '1' => 'In Progress', '2' => 'Completed', '3' => 'Cancelled', '4' => 'On Hold'];
				$status_text = $status_names[$task_status] ?? 'Unknown';
				log_user_action('Change Task Status', 'ci_tasks', $task_id, 'Mengubah status task menjadi: ' . $status_text);
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}

			$this->output($Return);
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
					'task_id' => $id,
					'employee_id'  => $usession['sup_user_id'],
					'discussion_text'  => $description,
					'created_at' => date('d-m-Y h:i:s')
				];
				$TaskdiscussionModel = new TaskdiscussionModel();
				$result = $TaskdiscussionModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_task_discussion_added_msg');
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
						'uploaded' => lang('Success.xin_attachment_field_error'),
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
				$attachment->move('uploads/task_files/');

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
					'task_id'  => $id,
					'employee_id'  => $usession['sup_user_id'],
					'file_title'  => $file_title,
					'attachment_file'  => $file_name,
					'created_at' => date('d-m-Y h:i:s')
				];
				$TaskfilesModel = new TaskfilesModel();
				$result = $TaskfilesModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_task_file_added_msg');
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
	public function task_status_chart()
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
		$TasksModel = new TasksModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$get_tasks = $TasksModel->where('company_id', $user_info['company_id'])->countAllResults();
			$not_started = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 0)->countAllResults();
			$in_progress = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 1)->countAllResults();
			$completed = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 2)->countAllResults();
			$cancelled = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 3)->countAllResults();
			$hold = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 4)->countAllResults();
		} else {
			$get_tasks = $TasksModel->where('company_id', $usession['sup_user_id'])->countAllResults();
			$not_started = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_status', 0)->countAllResults();
			$in_progress = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_status', 1)->countAllResults();
			$completed = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_status', 2)->countAllResults();
			$cancelled = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_status', 3)->countAllResults();
			$hold = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_status', 4)->countAllResults();
		}
		/* Define return | here result is used to return user data and error for error message */
		$Return = array('not_started' => '', 'in_progress' => '', 'completed' => '', 'cancelled' => '', 'hold' => '', 'not_started_lb' => '', 'in_progress_lb' => '', 'completed_lb' => '', 'cancelled_lb' => '', 'hold_lb' => '',);
		$total = $not_started + $in_progress + $completed + $cancelled + $hold;;
		if ($not_started > 0) {
			$not_started = $not_started / $get_tasks * 100;
			$not_started = number_format((float)$not_started, 1, '.', '');
		} else {
			$not_started = $not_started;
		}
		if ($in_progress > 0) {
			$in_progress = $in_progress / $get_tasks * 100;
			$in_progress = number_format((float)$in_progress, 1, '.', '');
		} else {
			$in_progress = $in_progress;
		}
		if ($completed > 0) {
			$completed = $completed / $get_tasks * 100;
			$completed = number_format((float)$completed, 1, '.', '');
		} else {
			$completed = $completed;
		}
		if ($cancelled > 0) {
			$cancelled = $cancelled / $get_tasks * 100;
			$cancelled = number_format((float)$cancelled, 1, '.', '');
		} else {
			$cancelled = $cancelled;
		}
		if ($hold > 0) {
			$hold = $hold / $get_tasks * 100;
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
		$this->output($Return);
		exit;
	}
	public function staff_task_status_chart()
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
		$TasksModel = new TasksModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$get_tasks = $TasksModel->where('company_id', $user_info['company_id'])->countAllResults();
			$not_started = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 0)->countAllResults();
			$in_progress = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 1)->countAllResults();
			$completed = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 2)->countAllResults();
			$cancelled = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 3)->countAllResults();
			$hold = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 4)->countAllResults();
		} else {
			$get_tasks = $TasksModel->where('company_id', $usession['sup_user_id'])->countAllResults();
			$not_started = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_status', 0)->countAllResults();
			$in_progress = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_status', 1)->countAllResults();
			$completed = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_status', 2)->countAllResults();
			$cancelled = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_status', 3)->countAllResults();
			$hold = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_status', 4)->countAllResults();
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
		//$Return['total'] = $total;
		$this->output($Return);
		exit;
	}
	public function client_task_status_chart()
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
		$TasksModel = new TasksModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$_project = $ProjectsModel->where('client_id', $usession['sup_user_id'])->first();

		$not_started = $in_progress = $completed = $cancelled = $hold = 0;
		if ($_project != null) {
			$not_started = $TasksModel->where('project_id', $_project['project_id'])->where('task_status', 0)->countAllResults();
			$in_progress = $TasksModel->where('project_id', $_project['project_id'])->where('task_status', 1)->countAllResults();
			$completed = $TasksModel->where('project_id', $_project['project_id'])->where('task_status', 2)->countAllResults();
			$cancelled = $TasksModel->where('project_id', $_project['project_id'])->where('task_status', 3)->countAllResults();
			$hold = $TasksModel->where('project_id', $_project['project_id'])->where('task_status', 4)->countAllResults();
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
		//$Return['total'] = $total;
		$this->output($Return);
		exit;
	}
	public function tasks_by_projects_chart()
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
		$TasksModel = new TasksModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$get_projects = $ProjectsModel->where('company_id', $user_info['company_id'])->orderBy('project_id', 'ASC')->findAll();
		} else {
			$get_projects = $ProjectsModel->where('company_id', $usession['sup_user_id'])->orderBy('project_id', 'ASC')->findAll();
		}
		$data = array();
		$Return = array('iseries' => '', 'ilabels' => '');
		$title_info = array();
		$series_info = array();
		foreach ($get_projects as $r) {
			$task_info = $TasksModel->where('project_id', $r['project_id'])->first();
			$task_count = $TasksModel->where('project_id', $r['project_id'])->countAllResults();
			if ($task_count > 0) {
				$title_info[] = $r['title'];
				$series_info[] = $task_count;
			}
		}
		$Return['iseries'] = $series_info;
		$Return['ilabels'] = $title_info;
		$Return['total_label'] = lang('Main.xin_total');
		$this->output($Return);
		exit;
	}
	// delete record
	public function delete_task()
	{

		if ($this->request->getPost('type') == 'delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$TasksModel = new TasksModel();
			$task_info = $TasksModel->find($id);
			$result = $TasksModel->where('task_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_task_deleted_msg');
				// --- Recalculate Project Progress ---
				if ($task_info && $task_info['project_id'] > 0) {
					$this->recalculate_project_progress($task_info['project_id']);
				}
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
	public function delete_task_note()
	{

		if ($this->request->getVar('field_id')) {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = $this->request->getVar('field_id', FILTER_SANITIZE_STRING);
			$Return['csrf_hash'] = csrf_hash();
			$TasknotesModel = new TasknotesModel();
			$result = $TasknotesModel->where('task_note_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_task_note_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
	public function delete_task_discussion()
	{

		if ($this->request->getVar('field_id')) {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = $this->request->getVar('field_id', FILTER_SANITIZE_STRING);
			$Return['csrf_hash'] = csrf_hash();
			$TaskdiscussionModel = new TaskdiscussionModel();
			$result = $TaskdiscussionModel->where('task_discussion_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_task_discussion_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
	public function delete_task_file()
	{

		if ($this->request->getVar('field_id')) {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = $this->request->getVar('field_id', FILTER_SANITIZE_STRING);
			$Return['csrf_hash'] = csrf_hash();
			$TaskfilesModel = new TaskfilesModel();
			$result = $TaskfilesModel->where('task_file_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_task_file_deleted_msg');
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
				
				$todo_text  = $this->request->getPost('todo_text', FILTER_SANITIZE_SPECIAL_CHARS);
				$project_id = udecode($this->request->getPost('token'));
				$task_id    = udecode($this->request->getPost('task_token'));
				$assigned_to = $this->request->getPost('todo_assigned_to') ?: null;
				
				if (!$task_id) {
					$Return['error'] = 'Invalid Task ID.';
					$this->output($Return);
					return;
				}
				
				$data = [
					'project_id'  => $project_id,
					'task_id'     => $task_id,
					'company_id'  => $company_id,
					'employee_id' => $usession['sup_user_id'],
					'todo_text'   => $todo_text,
					'assigned_to' => $assigned_to,
					'is_completed' => 0,
					'created_at'  => date('Y-m-d H:i:s')
				];
				$ProjecttodosModel = new ProjecttodosModel();
				$result = $ProjecttodosModel->insert($data);
				if ($result) {
					$new_progress = $this->recalculate_task_progress($task_id);
					$Return['result'] = 'Todo added successfully.';
					$Return['new_progress'] = $new_progress;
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
		
		$todo_id = $this->request->getPost('todo_id');
		$is_completed = $this->request->getPost('is_completed');
		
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
		$todo_info = $ProjecttodosModel->where('project_todo_id', $todo_id)->first();
		$result = $ProjecttodosModel->update($todo_id, $data);
		if ($result) {
			$Return['result'] = 'Todo updated successfully.';
			if ($todo_info) {
				$new_progress = $this->recalculate_task_progress($todo_info['task_id']);
				$Return['new_progress'] = $new_progress;
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
		}
		$this->output($Return);
	}

	private function recalculate_task_progress($task_id)
	{
		if (!$task_id) return 0;
		$ProjecttodosModel = new ProjecttodosModel();
		$TasksModel = new \App\Models\TasksModel();
		
		$task_info = $TasksModel->find($task_id);
		$total_todos = $ProjecttodosModel->where('task_id', $task_id)->countAllResults();

		$update_data = [];

		if ($total_todos > 0) {
			$completed_todos = $ProjecttodosModel->where('task_id', $task_id)->where('is_completed', 1)->countAllResults();
			$progress = round(($completed_todos / $total_todos) * 100);

			// Auto status berdasarkan todo
			if ($completed_todos == $total_todos) {
				$update_data['task_status'] = 2; // Completed
			} elseif ($completed_todos > 0) {
				$update_data['task_status'] = 1; // In Progress
			} else {
				$update_data['task_status'] = 0; // Not Started
			}
		} else {
			$progress = 0;
		}
		
		$update_data['task_progress'] = $progress;
		$TasksModel->update($task_id, $update_data);

		if ($task_info && $task_info['project_id'] > 0) {
			$this->recalculate_project_progress($task_info['project_id']);
		}
		return $progress;
	}
	private function recalculate_project_progress($project_id)
	{
		if (!$project_id || $project_id == 0) return 0;
		$TasksModel = new \App\Models\TasksModel();
		$ProjectssModel = new \App\Models\ProjectssModel();
		
		$tasks = $TasksModel->where('project_id', $project_id)->findAll();
		$total_tasks = count($tasks);
		if ($total_tasks > 0) {
			$total_progress = 0;
			foreach ($tasks as $task) {
				$total_progress += $task['task_progress'];
			}
			$progress = round($total_progress / $total_tasks);
		} else {
			$progress = 0;
		}
		
		$ProjectssModel->update($project_id, ['project_progress' => $progress]);
		return $progress;
	}
	public function delete_project_todo()
	{
		if($this->request->getVar('field_id')) {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			$todo_id = $this->request->getVar('field_id', FILTER_SANITIZE_STRING);
			$ProjecttodosModel = new ProjecttodosModel();
			$todo_info = $ProjecttodosModel->where('project_todo_id', $todo_id)->first();
			$result = $ProjecttodosModel->delete($todo_id);
			if ($result) {
				$Return['result'] = 'Todo deleted successfully.';
				if ($todo_info) {
					$new_progress = $this->recalculate_task_progress($todo_info['task_id']);
					$Return['new_progress'] = $new_progress;
				}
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
				$todo_text   = $this->request->getPost('todo_text', FILTER_SANITIZE_SPECIAL_CHARS);
				$todo_id     = $this->request->getPost('todo_id');
				$assigned_to = $this->request->getPost('todo_assigned_to') ?: null;
				
				$ProjecttodosModel = new ProjecttodosModel();
				$data = [
					'todo_text'   => $todo_text,
					'assigned_to' => $assigned_to,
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

	public function get_project_members()
	{
		$project_id = $this->request->getGet('project_id');
		if (!$project_id) {
			return $this->response->setJSON(['member_ids' => []]);
		}
		$ProjectssModel = new \App\Models\ProjectssModel();
		$project = $ProjectssModel->find($project_id);
		if (!$project) {
			return $this->response->setJSON(['member_ids' => []]);
		}
		$member_ids = array_values(array_filter(array_map('trim', explode(',', $project['assigned_to'] ?? ''))));
		return $this->response->setJSON(['member_ids' => $member_ids]);
	}
}
