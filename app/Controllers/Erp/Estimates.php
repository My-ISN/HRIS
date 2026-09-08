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

use App\Models\EventsModel;
use App\Models\DesignationModel;
use App\Controllers\BaseController;

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\ConstantsModel;
use App\Models\UsersModel;
use App\Models\ProjectsModel;
use App\Models\EstimatesModel;
use App\Models\InvoicesModel;
use App\Models\InvoiceitemsModel;
use App\Models\EstimatesitemsModel;
use App\Models\UsersDetailsModel;
use App\Models\TodoModel;

class Estimates extends BaseController
{

	/**
	 * Normalisasi format tanggal ke Y-m-d
	 * Handle: d-m-Y (04-03-2026), d/m/Y, Y-m-d
	 */
	private function normalizeDate(string $date): string
	{
		if (empty($date)) return $date;
		$parsed = date_create_from_format('d-m-Y', $date)
			?? date_create_from_format('d/m/Y', $date)
			?? date_create_from_format('Y-m-d', $date);
		return $parsed ? $parsed->format('Y-m-d') : $date;
	}

public function project_estimates()
    {
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $EstimatesModel = new EstimatesModel();
        
        // We don't need to load all these models if we use the builder efficiently
        $DesignationModel = new \App\Models\DesignationModel(); 

        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');

        // Check Login
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $is_super  = ($user_info['user_type'] == 'super_user');
        $is_admin  = ($user_info['user_type'] == 'company');
        $is_staff  = ($user_info['user_type'] == 'staff');

        // Super user bisa pilih company via GET, admin pakai company_id sendiri
        $selected_company_id = $request->getGet('company_id');
        if ($is_super) {
            $company_id = !empty($selected_company_id) ? $selected_company_id : null;
            $data['companies'] = $UsersModel->where('user_type', 'company')->orderBy('first_name', 'ASC')->findAll();
        } elseif ($is_admin) {
            $company_id = $usession['sup_user_id'];
            $data['companies'] = [];
        } else {
            $company_id = $user_info['company_id'];
            $data['companies'] = [];
        }
        $data['selected_company_id'] = $selected_company_id;

        // 1. Fetch Common Data (Lightweight)
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['designations'] = $company_id
            ? $DesignationModel->where('company_id', $company_id)->orderBy('designation_name', 'ASC')->findAll()
            : [];

        // Get Filters
        $designation_id = $request->getGet('designation_id');
        $search         = $request->getGet('search');
        $employee_id    = $request->getGet('employee_id');
        $date_from      = $request->getGet('date_from');
        $date_to        = $request->getGet('date_to');

        // Load employees untuk dropdown (admin & super_user)
        $can_filter = $is_admin || $is_super;

        // Staff dengan role view_department bisa lihat worklog se-departemen
        $UsersDetailsModel = new \App\Models\UsersDetailsModel();
        $has_view_dept = in_array('estimate8', staff_role_resource());

        // DEBUG
        if ($this->request->getGet('debug') == '1') {
            die(json_encode([
                'user_id'        => $user_info['user_id'],
                'user_type'      => $user_info['user_type'],
                'is_staff'       => $is_staff,
                'has_view_dept'  => $has_view_dept,
                'estimate8_in_resources' => in_array('estimate8', staff_role_resource()),
                'role_resources' => staff_role_resource(),
            ], JSON_PRETTY_PRINT));
        }



        $db = \Config\Database::connect();

        // ── Filter staff yang masuk payroll (sama persis dengan logic di Payroll.php) ──
        $iskom_user_ids = $db->table('ci_erp_users_details ud')
            ->select('ud.user_id')
            ->join('ci_departments d', 'd.department_id = ud.department_id', 'left')
            ->where('d.department_name IS NOT NULL')
            ->like('d.department_name', 'ISKOM', 'both')
            ->whereIn('ud.salay_type', [1, 2])
            ->get()->getResultArray();

        $payroll_user_ids = array_column($iskom_user_ids, 'user_id');

        if (empty($payroll_user_ids)) {
            $fallback_users = $db->table('ci_erp_users_details ud')
                ->select('ud.user_id')
                ->join('ci_erp_users u', 'u.user_id = ud.user_id', 'inner')
                ->where('u.user_type', 'staff')
                ->whereIn('ud.salay_type', [1, 2])
                ->get()->getResultArray();
            $payroll_user_ids = array_column($fallback_users, 'user_id');
        }

        if ($is_staff && $has_view_dept) {
            $staff_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
            $staff_dept_id = $staff_detail['department_id'] ?? 0;
            // Ambil staff di departemen yang sama dan masuk payroll
            $dept_query = $UsersDetailsModel->where('department_id', $staff_dept_id);
            if (!empty($payroll_user_ids)) {
                $dept_query->whereIn('user_id', $payroll_user_ids);
            }
            $dept_user_ids = array_column($dept_query->findAll(), 'user_id');
            $data['employees'] = !empty($dept_user_ids)
                ? $UsersModel->whereIn('user_id', $dept_user_ids)->where('user_type', 'staff')->orderBy('first_name', 'ASC')->findAll()
                : [];
            $can_filter = true;
        } else {
            $emp_builder = $UsersModel->where('user_type', 'staff');
            if ($company_id) {
                $emp_builder->where('company_id', $company_id);
            }
            if (!empty($payroll_user_ids)) {
                $emp_builder->whereIn('user_id', $payroll_user_ids);
            }
            $data['employees'] = $can_filter
                ? $emp_builder->orderBy('first_name', 'ASC')->findAll()
                : [];
        }
        $data['selected_employee'] = $can_filter ? $employee_id : null;

        // Worklog per staff jika designation dipilih (admin & super_user)
        // ATAU jika staff punya view_department
        $data['staff_worklogs'] = [];

        // Tentukan staff yang perlu ditampilkan
        $staff_to_show = [];
        if ($is_staff && $has_view_dept) {
            // Staff view_department — tampilkan semua staff se-departemen (atau terfilter)
            $staff_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
            $staff_dept_id = $staff_detail['department_id'] ?? 0;

            $staff_query = $db->table('ci_erp_users')
                ->select('ci_erp_users.user_id, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users.profile_photo, COALESCE(ci_erp_users_details.worklog, 0) as target')
                ->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_erp_users.user_id', 'left')
                ->where('ci_erp_users.user_type', 'staff')
                ->where('ci_erp_users.is_active', 1)
                ->where('ci_erp_users_details.department_id', $staff_dept_id);

            if (!empty($payroll_user_ids)) {
                $staff_query->whereIn('ci_erp_users.user_id', $payroll_user_ids);
            }
            if (!empty($designation_id)) {
                $staff_query->where('ci_erp_users_details.designation_id', $designation_id);
            }
            if (!empty($employee_id)) {
                $staff_query->where('ci_erp_users.user_id', $employee_id);
            }
            $staff_to_show = $staff_query->orderBy('ci_erp_users.first_name', 'ASC')->get()->getResultArray();
        } elseif ($can_filter) {
            // Admin/super dengan atau tanpa filter designation/employee
            $staff_query = $db->table('ci_erp_users')
                ->select('ci_erp_users.user_id, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users.profile_photo, COALESCE(ci_erp_users_details.worklog, 0) as target')
                ->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_erp_users.user_id', 'left')
                ->where('ci_erp_users.user_type', 'staff')
                ->where('ci_erp_users.is_active', 1);

            if (!empty($payroll_user_ids)) {
                $staff_query->whereIn('ci_erp_users.user_id', $payroll_user_ids);
            }
            if (!empty($designation_id)) {
                $staff_query->where('ci_erp_users_details.designation_id', $designation_id);
            }
            if (!empty($employee_id)) {
                $staff_query->where('ci_erp_users.user_id', $employee_id);
            }
            if ($company_id) {
                $staff_query->where('ci_erp_users.company_id', $company_id);
            }
            $staff_to_show = $staff_query->orderBy('ci_erp_users.first_name', 'ASC')->get()->getResultArray();
        }

        foreach ($staff_to_show as $s) {
            $done = (int)($db->table('ci_estimates')
                ->select('COUNT(ci_estimates_items.estimate_item_id) as total')
                ->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
                ->where('ci_estimates.client_id', $s['user_id'])
                ->where('MONTH(ci_estimates.estimate_date)', date('m'))
                ->where('YEAR(ci_estimates.estimate_date)', date('Y'))
                ->get()->getRowArray()['total'] ?? 0);

            // Get target from users_details if not already in $s
            $target_val = $s['target'] ?? null;
            if ($target_val === null) {
                $ud = $db->table('ci_erp_users_details')->where('user_id', $s['user_id'])->get()->getRowArray();
                $target_val = $ud['worklog'] ?? 0;
            }
            $target = (int)$target_val;
            $pct    = ($target > 0) ? min(100, round(($done / $target) * 100)) : ($done > 0 ? 100 : 0);

            $data['staff_worklogs'][] = [
                'user_id' => $s['user_id'],
                'name'    => trim($s['first_name'] . ' ' . $s['last_name']),
                'photo'   => $s['profile_photo'] ?? '',
                'done'    => $done,
                'target'  => $target,
                'percent' => $pct,
            ];
        }

		
				// $role_resources_ids = explode(',', $UsersModel->where('user_id', $usession['sup_user_id'])->first()['user_role_id'] ?? '');
		// $company_id = $user_info['user_type'] == 'company' ? $usession['sup_user_id'] : $user_info['company_id'];
		// $search = $request->getGet("search");

		// $builder = $EstimatesModel
		// 	->select('ci_estimates.*')
		// 	->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
		// 	->where('ci_estimates.company_id', $company_id);

		// // Pencarian
		// if (!empty($search)) {
		// 	$builder->groupStart()
		// 		->like('ci_estimates.estimate_date', $search)
		// 		->orLike('ci_estimates_items.item_name', $search)
		// 		->groupEnd();
		// }

		// // Filter berdasarkan role
		// if ($user_info['user_type'] == 'staff') {
		// 	if (!in_array('estimate8', staff_role_resource())) {
		// 		$builder->where('ci_estimates.client_id', $user_info['user_id']);
		// 	} else {
		// 		// estimate8: bisa lihat 1 departemen
		// 		$user_detail = $UsersDetailsModel->where('user_id', $usession['sup_user_id'])->first();
		// 		$department_id = $user_detail['department_id'] ?? null;

		// 		if ($department_id) {
		// 			$dept_users = $UsersDetailsModel->where('department_id', $department_id)->findAll();
		// 			$dept_user_ids = array_column($dept_users, 'user_id');
		// 			$builder->whereIn('ci_estimates.client_id', $dept_user_ids);
		// 		} else {
		// 			// jika tidak punya departemen
		// 			$builder->where('ci_estimates.client_id', $user_info['user_id']);
		// 		}
		// 	}
		// }

		// // Pagination aktif
		// $estimates = $builder->groupBy('ci_estimates.estimate_id')->orderBy('ci_estimates.estimate_id', 'DESC')->paginate(9);
		// $pager = $EstimatesModel->pager;

        // 2. OPTIMIZED BUILDER
        $builder = $EstimatesModel->select('
                ci_estimates.estimate_id,
                ci_estimates.estimate_number,
                ci_estimates.estimate_date,
                ci_estimates.client_id,
                ci_estimates.status,
                ci_estimates.created_at
            ');

        if ($company_id) {
            $builder->where('ci_estimates.company_id', $company_id);
        }

        // 3. Apply Role Filter (Using CORRECTED table name)
        if (!empty($designation_id)) {
            // UPDATED: ci_staff_details -> ci_erp_users_details
            $builder->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_estimates.client_id', 'inner');
            $builder->where('ci_erp_users_details.designation_id', $designation_id);
        }

        // 3b. Apply Employee Filter — hanya untuk admin & super_user
        if (!empty($employee_id) && $can_filter) {
            $builder->where('ci_estimates.client_id', $employee_id);
        }

        // 4b. Apply Date Range Filter
        if (!empty($date_from)) {
            $builder->where('ci_estimates.estimate_date >=', $date_from);
        }
        if (!empty($date_to)) {
            $builder->where('ci_estimates.estimate_date <=', $date_to);
        }

        // 4. Apply Search (Optimized with EXISTS)
        if (!empty($search)) {
            $builder->groupStart()
                ->like('ci_estimates.estimate_date', $search)
                // Efficient subquery search
                ->orWhere("EXISTS (SELECT 1 FROM ci_estimates_items WHERE ci_estimates_items.estimate_id = ci_estimates.estimate_id AND ci_estimates_items.item_name LIKE '%" . $EstimatesModel->db->escapeLikeString($search) . "%')")
                ->groupEnd();
        }

        // 5. User Visibility Rules
        if ($user_info['user_type'] == 'staff') {
            if ($has_view_dept && !empty($data['employees'])) {
                // Staff view_department — tampilkan semua work log se-departemen
                $dept_ids = array_column($data['employees'], 'user_id');
                $builder->whereIn('ci_estimates.client_id', $dept_ids);
            } else {
                // Staff biasa — hanya work log sendiri
                $builder->where('ci_estimates.client_id', $user_info['user_id']);
            }
        }

        // 6. Pagination
        $data['get_invoices'] = $builder->orderBy('ci_estimates.estimate_date', 'DESC')
                                        ->orderBy('ci_estimates.estimate_id', 'DESC')
                                        ->paginate(12, 'default');
        $data['pager'] = $EstimatesModel->pager;

        // 7. Worklog Stats untuk user login (staff/company saja, bukan super_user)
        $db = \Config\Database::connect();
        $completed_worklogs = 0;
        $target_worklogs    = 0;
        if (!$is_super) {
            $completed_worklogs = (int)($db->table('ci_estimates')
                ->select('COUNT(ci_estimates_items.estimate_item_id) as total_items')
                ->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
                ->where('ci_estimates.client_id', $user_info['user_id'])
                ->where('MONTH(ci_estimates.estimate_date)', date('m'))
                ->where('YEAR(ci_estimates.estimate_date)', date('Y'))
                ->get()->getRowArray()['total_items'] ?? 0);
            $target_query = $db->table('ci_erp_users_details')
                               ->select('worklog')
                               ->where('user_id', $user_info['user_id'])
                               ->get()->getRowArray();
            $target_worklogs = (int)($target_query['worklog'] ?? 0);
        }

        // 8. Hitung item worklog PER ESTIMATE ID (bukan per client)
        //    Ambil semua estimate_id yang ada di halaman ini dulu
        $estimateIds = array_column($data['get_invoices'], 'estimate_id');
        $worklog_per_estimate = [];
        if (!empty($estimateIds)) {
            $placeholders = implode(',', array_fill(0, count($estimateIds), '?'));
            $itemRows = $db->query(
                'SELECT estimate_id, COUNT(estimate_item_id) as item_count
                 FROM ci_estimates_items
                 WHERE estimate_id IN (' . $placeholders . ')
                 GROUP BY estimate_id',
                $estimateIds
            )->getResultArray();
            foreach ($itemRows as $ir) {
                $worklog_per_estimate[$ir['estimate_id']] = (int)$ir['item_count'];
            }
        }
        $data['today_worklogs'] = $worklog_per_estimate;

        // Pass Data
        $data['title'] = lang('Dashboard.xin_estimates') . ' | ' . $xin_system['application_name'];
        $data['xin_system'] = $xin_system;
        $data['user_info'] = $user_info;
        $data['is_super']  = $is_super;
        $data['is_admin']  = $is_admin;
        $data['completed_worklogs'] = $completed_worklogs;
        $data['target_worklogs'] = $target_worklogs;
        $data['selected_designation'] = $designation_id;
        $data['search'] = $search;
        $data['date_from'] = $date_from;
        $data['date_to']   = $date_to;
        $data['has_view_dept'] = $has_view_dept;

        $data['path_url'] = 'estimates';
        $data['breadcrumbs'] = lang('Dashboard.xin_estimates');
        $data['subview'] = view('erp/estimates/estimate_project_list', $data);

        return view('erp/layout/layout_main', $data);
    }

	//create_estimate
    public function create_estimate()
    {
        $session = \Config\Services::session();
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $TodoModel = new TodoModel();

        $usession = $session->get('sup_username');
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        // 1. Check Login & Permissions
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        if ($user_info['user_type'] != 'company') {
            if (!in_array('estimate3', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        // 2. Fetch Completed Todos (Personal & Project) for Today
        $today = date('Y-m-d');
        $all_todos = [];

        // Source 1: Personal Todo
        $personal_todos = $TodoModel->where('user_id', $usession['sup_user_id'])
                                    ->where('is_done', 1)
                                    ->where('DATE(done_at)', $today)
                                    ->findAll();
        foreach($personal_todos as $t) {
            $all_todos[] = ['description' => $t['description']];
        }
        
        // Source 2: Project Todo Items
        $ProjecttodosModel = new \App\Models\ProjecttodosModel();
        $project_todos = $ProjecttodosModel->where('is_completed', 1)
                                           ->where('completed_by', $usession['sup_user_id'])
                                           ->where('DATE(completed_at)', $today)
                                           ->findAll();
        foreach($project_todos as $pt) {
            $all_todos[] = ['description' => $pt['todo_text']];
        }
        
        $data['todos'] = $all_todos; // Pass to View

        // FETCH JOB DESKS (Events)
        $UsersDetailsModel = new \App\Models\UsersDetailsModel();
        $EventsModel = new \App\Models\EventsModel();
        $user_detail = $UsersDetailsModel->where('user_id', $usession['sup_user_id'])->first();
        $designation_id = $user_detail['designation_id'] ?? 0;
        
        $data['job_desks'] = $EventsModel->where('designation_id', $designation_id)->findAll();
        // ------------------------------------------------

        $data['title'] = lang('Main.xin_create_new_estimate') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'create_estimates';
        $data['breadcrumbs'] = lang('Main.xin_create_new_estimate');

        $data['subview'] = view('erp/estimates/create_estimate', $data);
        return view('erp/layout/layout_main', $data); 
    }

    // AJAX Endpoint for completed todos
    public function get_completed_todos()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $TodoModel = new TodoModel();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            return $this->response->setJSON([]);
        }

        $date = $request->getPost('date');
        if (empty($date)) {
            $date = date('Y-m-d');
        } else {
            $date = $this->normalizeDate($date);
        }

        $all_todos = [];

        // Personal Todo
        $personal_todos = $TodoModel->where('user_id', $usession['sup_user_id'])
                                    ->where('is_done', 1)
                                    ->where('DATE(done_at)', $date)
                                    ->findAll();
        foreach($personal_todos as $t) {
            $all_todos[] = ['description' => $t['description']];
        }

        // Project Todo
        $ProjecttodosModel = new \App\Models\ProjecttodosModel();
        $project_todos = $ProjecttodosModel->where('is_completed', 1)
                                           ->where('completed_by', $usession['sup_user_id'])
                                           ->where('DATE(completed_at)', $date)
                                           ->findAll();
        foreach($project_todos as $pt) {
            $all_todos[] = ['description' => $pt['todo_text']];
        }

        return $this->response->setJSON($all_todos);
    }

    public function save_task_timelog()
    {
        $session  = \Config\Services::session();
        $request  = \Config\Services::request();
        $usession = $session->get('sup_username');

        $Return = [
            'result'    => '',
            'error'     => '',
            'csrf_hash' => csrf_hash()
        ];

        if (!$session->has('sup_username')) {
            $Return['error'] = 'Unauthorized';
            return $this->response->setJSON($Return);
        }

        $UsersModel = new \App\Models\UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        $company_id  = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
        $employee_id = $usession['sup_user_id'];

        $task_name     = $request->getPost('task_name',     FILTER_SANITIZE_STRING);
        $total_seconds = (int) $request->getPost('total_seconds');
        $estimate_date = $this->normalizeDate($request->getPost('estimate_date', FILTER_SANITIZE_STRING));

        if (empty($task_name) || $total_seconds <= 0) {
            $Return['error'] = 'Invalid data';
            return $this->response->setJSON($Return);
        }

        $total_hours = round($total_seconds / 3600, 4);

        $end_seconds = $total_seconds % 86400;
        $end_time = sprintf('%02d:%02d:%02d',
            floor($end_seconds / 3600),
            floor(($end_seconds % 3600) / 60),
            $end_seconds % 60
        );

        $ProjecttimelogsModel = new \App\Models\ProjecttimelogsModel();

        $data = [
            'company_id'    => $company_id,
            'project_id'    => 0,
            'employee_id'   => $employee_id,
            'start_time'    => '00:00:00',
            'end_time'      => $end_time,
            'start_date'    => $estimate_date,
            'end_date'      => $estimate_date,
            'total_hours'   => $total_hours,
            'timelogs_memo' => $task_name,
            'created_at'    => date('Y-m-d H:i:s'),
        ];

        $result = $ProjecttimelogsModel->insert($data);

        if ($result) {
            $Return['result']     = 'Timelog saved';
            $Return['timelog_id'] = $ProjecttimelogsModel->insertID();
            $Return['duration']   = gmdate('H:i:s', $total_seconds);
        } else {
            $Return['error'] = 'Failed to save timelog';
        }

        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }

    public function get_time_summary()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['today_label' => '0 menit', 'month_label' => '0 menit']);
        }

        $employee_id = $usession['sup_user_id'];
        $today       = date('Y-m-d');
        $month_start = date('Y-m-01');
        $month_end   = date('Y-m-t');

        $ProjecttimelogsModel = new \App\Models\ProjecttimelogsModel();

        $hours_today = $ProjecttimelogsModel
            ->selectSum('total_hours')
            ->where('employee_id', $employee_id)
            ->where('start_date', $today)
            ->first()['total_hours'] ?? 0;

        $hours_month = $ProjecttimelogsModel
            ->selectSum('total_hours')
            ->where('employee_id', $employee_id)
            ->where('start_date >=', $month_start)
            ->where('start_date <=', $month_end)
            ->first()['total_hours'] ?? 0;

        $fmt = function($decimal) {
            $h = floor($decimal);
            $m = round(($decimal - $h) * 60);
            if ($h > 0 && $m > 0) return "{$h}j {$m}m";
            if ($h > 0) return "{$h} jam";
            return "{$m} menit";
        };

        return $this->response->setJSON([
            'today_label' => $fmt((float)$hours_today),
            'month_label' => $fmt((float)$hours_month),
            'csrf_hash'   => csrf_hash(),
        ]);
    }

	//estimate_details
	public function estimate_details()
	{
		$session = \Config\Services::session();
		$SystemModel = new SystemModel();
		$UsersModel = new UsersModel();
		//$SuperroleModel = new SuperroleModel();
		$usession = $session->get('sup_username');
		$EstimatesModel = new EstimatesModel();
		$request = \Config\Services::request();
		$ifield_id = udecode($request->uri->getSegment(3));
		$isegment_val = $EstimatesModel->where('estimate_id', $ifield_id)->first();
		if (!$isegment_val) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff' && $user_info['user_type'] != 'customer') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'customer') {
			if (!in_array('estimate2', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Main.xin_view_estimate') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'estimate_details';
		$data['breadcrumbs'] = lang('Main.xin_view_estimate');

		$data['subview'] = view('erp/estimates/estimate_details', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	//edit_estimate
	public function edit_estimate()
    {
        $session = \Config\Services::session();
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        
        $usession = $session->get('sup_username');
        $EstimatesModel = new EstimatesModel();
        $request = \Config\Services::request();
        
        // Validation & Permissions
        $ifield_id = udecode($request->uri->getSegment(3));
        $isegment_val = $EstimatesModel->where('estimate_id', $ifield_id)->first();
        if (!$isegment_val) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }
        
        // Permission Checks
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        if ($user_info['user_type'] != 'company') {
            if (!in_array('estimate4', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        // [2] FETCH COMPLETED TODOS (Personal & Project) FOR THIS ESTIMATE DATE
        $TodoModel = new \App\Models\TodoModel();
        $ProjecttodosModel = new \App\Models\ProjecttodosModel();
        
        $estimate_date = $isegment_val['estimate_date'];
        $all_todos = [];

        // Personal
        $personal_todos = $TodoModel->where('user_id', $usession['sup_user_id'])
                                    ->where('is_done', 1)
                                    ->where('DATE(done_at)', $estimate_date)
                                    ->findAll();
        foreach($personal_todos as $t) {
            $all_todos[] = ['description' => $t['description']];
        }

        // Project
        $project_todos = $ProjecttodosModel->where('is_completed', 1)
                                           ->where('completed_by', $usession['sup_user_id'])
                                           ->where('DATE(completed_at)', $estimate_date)
                                           ->findAll();
        foreach($project_todos as $pt) {
            $all_todos[] = ['description' => $pt['todo_text']];
        }
        
        $data['todos'] = $all_todos;

        // FETCH JOB DESKS (Events)
        $UsersDetailsModel = new \App\Models\UsersDetailsModel();
        $EventsModel = new \App\Models\EventsModel();
        $user_detail = $UsersDetailsModel->where('user_id', $usession['sup_user_id'])->first();
        $designation_id = $user_detail['designation_id'] ?? 0;
        
        $data['job_desks'] = $EventsModel->where('designation_id', $designation_id)->findAll();
        // ------------------------------------------------
        $data['title'] = lang('Main.xin_edit_estimate') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'create_estimates';
        $data['breadcrumbs'] = lang('Main.xin_edit_estimate');

        $data['subview'] = view('erp/estimates/edit_estimate', $data);
        
        // FINAL RETURN (This must be the LAST line)
        return view('erp/layout/layout_main', $data); 
    }
	//view_project_estimate
	public function view_project_estimate()
	{
		$session = \Config\Services::session();
		$SystemModel = new SystemModel();
		$UsersModel = new UsersModel();
		//$SuperroleModel = new SuperroleModel();
		$usession = $session->get('sup_username');
		$EstimatesModel = new EstimatesModel();
		$request = \Config\Services::request();
		$ifield_id = udecode($request->uri->getSegment(3));
		$isegment_val = $EstimatesModel->where('estimate_id', $ifield_id)->first();
		if (!$isegment_val) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Main.xin_print_estimate') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'invoice_details';
		$data['breadcrumbs'] = lang('Main.xin_print_estimate');

		$data['subview'] = view('erp/estimates/view_project_estimate', $data);
		return view('erp/layout/pre_layout_main', $data); //page load
	}
	// |||add record|||
	//-------------------------------------------------------------------------------------------------------------------------------
	public function fixEstimateClient($estimateId, $newClientId)
	{
		$EstimatesModel = new \App\Models\EstimatesModel();

		// Update baris estimate tertentu
		$data = [
			'client_id' => $newClientId
		];
		$EstimatesModel->update($estimateId, $data);

		// Cek apakah update berhasil
		if ($EstimatesModel->db->affectedRows() > 0) {
			echo "Berhasil memperbarui client_id untuk estimate_id = $estimateId";
		} else {
			echo "Gagal atau tidak ada perubahan data.";
		}
	}

	//------------------------------------------------------------
	public function create_new_estimate()
	{
		$validation = \Config\Services::validation();
		$session    = \Config\Services::session();
		$request    = \Config\Services::request();
		$usession   = $session->get('sup_username');

		if ($this->request->getPost('type') === 'add_record') {
			$Return = [
				'result'    => '',
				'error'     => '',
				'csrf_hash' => csrf_hash()
			];


			// --- [1] ONE LOG PER DAY CHECK (START) ---
            $estimate_date = $this->normalizeDate($this->request->getPost('estimate_date', FILTER_SANITIZE_STRING));
            $client_id = $usession['sup_user_id']; 
            
            $EstimatesModel = new \App\Models\EstimatesModel();
            
            // Check if ANY estimate exists for this user on this date
            $existing_log = $EstimatesModel->where('client_id', $client_id)
                                           ->where('estimate_date', $estimate_date)
                                           ->countAllResults();

            if ($existing_log > 0) {
                $Return['error'] = "⚠️ You have already created a Work Log for " . $estimate_date . ". You can only create 1 per day.";
                $this->output($Return);
                exit;
            }
            // --- [1] ONE LOG PER DAY CHECK (END) ---

			// Validasi: estimate_number dan estimate_date harus ada
			$rules = [
				'estimate_number' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Main.xin_error_field_text')]
				],
				'estimate_date' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Main.xin_error_field_text')]
				]
			];

			if (!$this->validate($rules)) {
				$ruleErrors = [
					"estimate_number" => $validation->getError('estimate_number'),
					"estimate_date"   => $validation->getError('estimate_date')
				];
				foreach ($ruleErrors as $err) {
					if ($err) {
						$Return['error'] = $err;
						$this->output($Return);
					}
				}
			} else {
				// Ambil data dari form
				$estimate_number = $this->request->getPost('estimate_number', FILTER_SANITIZE_STRING);
				$estimate_date   = $this->normalizeDate($this->request->getPost('estimate_date', FILTER_SANITIZE_STRING));

				// Validasi item (harus ada dan tidak kosong)
				$item_names = $this->request->getPost('item_name', FILTER_SANITIZE_STRING);
				if (!is_array($item_names) || empty($item_names)) {
					$Return['error'] = lang('Success.xin_item_field_field_error');
					$this->output($Return);
				}
				foreach ($item_names as $iname) {
					if (trim($iname) === '') {
						$Return['error'] = lang('Success.xin_item_field_field_error');
						$this->output($Return);
					}
				}

				// Ambil info user yang login
				$UsersModel = new \App\Models\UsersModel();
				$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

				// Tentukan company_id:
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}

				// Untuk semua tipe user, client_id diisi dengan user id yang login
				$client_id = $usession['sup_user_id'];

				// Susun data untuk disimpan ke tabel ci_estimates
				$data = [
					'estimate_number' => $estimate_number,
					'company_id'      => $company_id,
					'client_id'       => $client_id, // client_id diset otomatis dari user login
					'estimate_date'   => $estimate_date,
					'created_at'      => date('Y-m-d H:i:s')
				];

				$EstimatesModel = new \App\Models\EstimatesModel();
				$result = $EstimatesModel->insert($data);
				$estimate_id = $EstimatesModel->insertID();
				$Return['csrf_hash'] = csrf_hash();

				if ($result == true) {
					// Simpan masing-masing item
					$EstimatesitemsModel = new \App\Models\EstimatesitemsModel();
					foreach ($item_names as $iname) {
						$data2 = [
							'estimate_id' => $estimate_id,
							'item_name'   => $iname,
							'created_at'  => date('Y-m-d H:i:s')
						];
						$EstimatesitemsModel->insert($data2);
					}
					$Return['result'] = lang('Success.ci_estimate_created__msg');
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
		// Get Job Desks (Events) based on Designation
		public function get_job_desks() {
			$request = \Config\Services::request();
			$designation_id = $request->getPost('designation_id');
			
			$EventsModel = new EventsModel();
			
			// Fetch events linked to this designation
			$job_desks = $EventsModel->where('designation_id', $designation_id)->findAll();
			
			// Return simple list of titles
			$data = [];
			foreach($job_desks as $job) {
				$data[] = $job['event_title'];
			}
			
			return $this->response->setJSON($data);
		}
	

	// |||update record|||
	public function update_estimate()
	{
		$validation = \Config\Services::validation();
		$session    = \Config\Services::session();
		$request    = \Config\Services::request();
		$usession   = $session->get('sup_username');

		// Pastikan form mengirim tipe update_record
		if ($this->request->getPost('type') === 'add_record') {
			$Return = [
				'result'    => '',
				'error'     => '',
				'csrf_hash' => csrf_hash()
			];

			// Validasi field yang diperlukan
			$rules = [
				'estimate_number' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Main.xin_error_field_text')]
				],
				'estimate_date' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Main.xin_error_field_text')]
				]
			];

			if (!$this->validate($rules)) {
				$ruleErrors = [
					"estimate_number" => $validation->getError('estimate_number'),
					"estimate_date"   => $validation->getError('estimate_date')
				];
				foreach ($ruleErrors as $err) {
					if ($err) {
						$Return['error'] = $err;
						$this->output($Return);
					}
				}
			} else {
				// Ambil data dari form update
				$estimate_number = $this->request->getPost('estimate_number', FILTER_SANITIZE_STRING);
				$estimate_date   = $this->normalizeDate($this->request->getPost('estimate_date', FILTER_SANITIZE_STRING));
				$token           = $this->request->getPost('token', FILTER_SANITIZE_STRING);
				$estimate_id     = udecode($token);  // Pastikan fungsi udecode() tersedia

				// Update item yang sudah ada (jika ada)
				$existing_items = $this->request->getPost('item', FILTER_SANITIZE_STRING);
				if (is_array($existing_items)) {
					foreach ($existing_items as $eitem_id => $val) {
						$item_names = $this->request->getPost('eitem_name', FILTER_SANITIZE_STRING);
						$iname = $item_names[$eitem_id];
						if (trim($iname) === '') {
							$Return['error'] = lang('Success.xin_item_field_field_error');
							$this->output($Return);
						}
						$EstimatesitemsModel = new \App\Models\EstimatesitemsModel();
						$EstimatesitemsModel->update($eitem_id, ['item_name' => $iname]);
					}
				}

				// Validasi item baru (jika ada)
				$new_item_names = $this->request->getPost('item_name', FILTER_SANITIZE_STRING);
				if (is_array($new_item_names)) {
					foreach ($new_item_names as $iname) {
						if (trim($iname) === '') {
							$Return['error'] = lang('Success.xin_item_field_field_error');
							$this->output($Return);
						}
					}
				}

				// Ambil data estimate yang sudah ada untuk preserve client_id & company_id
				$EstimatesModel = new \App\Models\EstimatesModel();
				$existingEstimate = $EstimatesModel->where('estimate_id', $estimate_id)->first();

				$UsersModel = new \App\Models\UsersModel();
				$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

				// Selalu preserve client_id dari data asli — jangan overwrite dengan user yang sedang login
				// Ini penting agar super_admin atau company yang edit tidak mengganti nama pemilik estimate
				$client_id = $existingEstimate['client_id'] ?? $usession['sup_user_id'];

				// company_id: jika staff, pakai company_id mereka; jika bukan, preserve dari data asli
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} elseif ($user_info['user_type'] == 'super_user') {
					// super_user: preserve company_id asli agar tidak berubah
					$company_id = $existingEstimate['company_id'] ?? $usession['sup_user_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}

				// Susun data untuk update estimate
				$data = [
					'estimate_number' => $estimate_number,
					'company_id'      => $company_id,
					'client_id'       => $client_id,
					'estimate_date'   => $estimate_date
				];

				$EstimatesModel = new \App\Models\EstimatesModel();
				$result = $EstimatesModel->update($estimate_id, $data);

				if ($result) {
					// Simpan item baru jika ada
					if (is_array($new_item_names)) {
						foreach ($new_item_names as $iname) {
							$data3 = [
								'estimate_id' => $estimate_id,
								'item_name'   => $iname,
								'created_at'  => date('Y-m-d H:i:s')
							];
							$EstimatesitemsModel = new \App\Models\EstimatesitemsModel();
							$EstimatesitemsModel->insert($data3);
						}
					}
					$Return['result'] = lang('Success.ci_estimate_updated_msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$Return['csrf_hash'] = csrf_hash();
				$this->output($Return);
				exit;
			}
		} else {
			$Return['error'] = 'mmmmmmmlkdjsafkljdfljfakdajdlfjlk' . $this->request->getPost('type');
			$this->output($Return);
			exit;
		}
	}

	///estimates_calendar
	public function estimates_calendar()
	{
		$SystemModel = new SystemModel();
		$UsersModel = new UsersModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if (!in_array('invoice_calendar', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_quote_calendar') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'estimates';
		$data['breadcrumbs'] = lang('Dashboard.xin_quote_calendar');

		$data['subview'] = view('erp/estimates/calendar_estimates', $data);
		return view('erp/layout/layout_main', $data); //page load

	}
	public function client_invoice_calendar()
	{
		$SystemModel = new SystemModel();
		$UsersModel = new UsersModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_invoice_calendar') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'invoices';
		$data['breadcrumbs'] = lang('Dashboard.xin_invoice_calendar');

		$data['subview'] = view('erp/invoices/calendar_client_invoices', $data);
		return view('erp/layout/layout_main', $data); //page load

	}
	// delete record
	public function delete_estimate_items()
	{

		if ($this->request->getVar('record_id')) {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$record_id = udecode($this->request->getVar('record_id', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$EstimatesitemsModel = new EstimatesitemsModel();
			$result = $EstimatesitemsModel->where('estimate_item_id', $record_id)->delete($record_id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_estimate_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// read record
	public function read_estimate_data()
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
			return view('erp/estimates/update_estimate', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// |||update cancel_estimate_record|||
	public function cancel_estimate_record()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('type') === 'cancel_estimate_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$data = [
				'status'  => 2
			];
			$EstimatesModel = new EstimatesModel();
			$result = $EstimatesModel->update($id, $data);
			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_estimate_cancelled_success_msg');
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
	// |||update convert_estimate_record|||
	public function convert_estimate_record()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('type') === 'convert_estimate_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$UsersModel = new UsersModel();
			$EstimatesModel = new EstimatesModel();
			$EstimatesitemsModel = new EstimatesitemsModel();
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$result = $EstimatesModel->where('estimate_id', $id)->first();

			$data = [
				'invoice_number'  => $result['estimate_number'],
				'company_id' => $result['company_id'],
				'client_id' => $result['client_id'],
				'project_id'  => $result['project_id'],
				'invoice_month'  => $result['estimate_month'],
				'invoice_date'  => $result['estimate_date'],
				'invoice_due_date'  => $result['estimate_due_date'],
				'sub_total_amount'  => $result['sub_total_amount'],
				'discount_type'  => $result['discount_type'],
				'discount_figure'  => $result['discount_figure'],
				'total_tax'  => $result['total_tax'],
				'tax_type'  => $result['tax_type'],
				'total_discount'  => $result['total_discount'],
				'grand_total'  => $result['grand_total'],
				'status'  => 0,
				'payment_method'  => 0,
				'invoice_note'  => $result['estimate_note'],
				'created_at' => date('d-m-Y h:i:s')
			];
			$InvoicesModel = new InvoicesModel();
			$result = $InvoicesModel->insert($data);
			$invoice_id = $InvoicesModel->insertID();
			$invoice_items = $EstimatesitemsModel->where('estimate_id', $id)->findAll();
			foreach ($invoice_items as $item) {
				$data2 = array(
					'invoice_id' => $invoice_id,
					'project_id' => $item['project_id'],
					'item_name' => $item['item_name'],
					'created_at' => date('d-m-Y H:i:s')
				);
				$InvoiceitemsModel = new InvoiceitemsModel();
				$InvoiceitemsModel->insert($data2);
			}
			$data3 = [
				'status'  => 1
			];
			$EstimatesModel = new EstimatesModel();
			$result = $EstimatesModel->update($id, $data3);
			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_estimate_convert_to_invoice_success_msg');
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
	// delete record
	public function delete_estimate()
	{

		if ($this->request->getPost('type') == 'delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$EstimatesModel = new EstimatesModel();
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$result = $EstimatesModel->where('estimate_id', $id)->where('company_id', $company_id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_estimate_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
    // ── AI WORKLOG SUMMARY ─────────────────────────────────────────
    public function worklog_ai_summary()
    {
        $sess     = \Config\Services::session();
        $usession = $sess->get('sup_username');
        if (!$sess->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $UsersModel = new \App\Models\UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        
        $is_allowed = false;
        if (in_array($user_info['user_type'], ['company', 'super_user'])) {
            $is_allowed = true;
        } elseif ($user_info['user_type'] == 'staff') {
            $staff_resources = staff_role_resource();
            if (in_array('estimate1', $staff_resources) || in_array('estimate2', $staff_resources) || in_array('estimate8', $staff_resources)) {
                $target_uid = $this->request->getPost('user_id');
                if ($target_uid == $user_info['user_id']) {
                    $is_allowed = true;
                } elseif (in_array('estimate8', $staff_resources)) {
                    $UsersDetailsModel = new \App\Models\UsersDetailsModel();
                    $staff_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
                    $target_detail = $UsersDetailsModel->where('user_id', $target_uid)->first();
                    
                    if ($staff_detail && $target_detail && isset($staff_detail['department_id']) && isset($target_detail['department_id'])) {
                        if ($staff_detail['department_id'] == $target_detail['department_id']) {
                            $is_allowed = true;
                        }
                    }
                }
            }
        }

        if (!$is_allowed) {
            return $this->response->setJSON(['error' => 'Akses ditolak']);
        }

        $target_uid = $this->request->getPost('user_id');
        if (!$target_uid) {
            return $this->response->setJSON(['error' => 'user_id diperlukan']);
        }

        $db = \Config\Database::connect();

        // ── 1. Data bulanan (chart) ─────────────────────────────
        $monthly_map = [];
        for ($i = 5; $i >= 0; $i--) {
            $key   = date('Y-m', strtotime("-{$i} months"));
            $label = date('M Y', strtotime("-{$i} months"));
            $monthly_map[$key] = ['label' => $label, 'count' => 0];
        }
        $rows = $db->table('ci_estimates')
            ->select("DATE_FORMAT(estimate_date, '%Y-%m') as month_key, COUNT(estimate_id) as cnt")
            ->where('client_id', $target_uid)
            ->where('estimate_date >=', date('Y-m-d', strtotime('-6 months')))
            ->groupBy("DATE_FORMAT(estimate_date, '%Y-%m')")
            ->orderBy('month_key', 'ASC')
            ->get()->getResultArray();
        foreach ($rows as $r) {
            if (isset($monthly_map[$r['month_key']])) {
                $monthly_map[$r['month_key']]['count'] = (int)$r['cnt'];
            }
        }
        $monthly_chart = [];
        $counts        = [];
        foreach ($monthly_map as $m) {
            $monthly_chart[] = ['date' => $m['label'], 'count' => $m['count']];
            $counts[]        = $m['count'];
        }

        // Stats chart
        $active_months = count(array_filter($counts));
        $max_month     = $counts ? max($counts) : 0;
        $min_month     = $counts ? min($counts) : 0;
        $avg           = $active_months > 0 ? round(array_sum($counts) / 6, 1) : 0;
        $trend = 'Stabil';
        $first3 = array_sum(array_slice($counts, 0, 3));
        $last3  = array_sum(array_slice($counts, -3));
        if ($last3 > $first3 * 1.1)    $trend = 'Meningkat ↑';
        elseif ($last3 < $first3 * 0.9) $trend = 'Menurun ↓';
        $best_idx    = array_search(max($counts), $counts);
        $worst_idx   = array_search(min($counts), $counts);
        $best_month  = $monthly_chart[$best_idx]['date']  ?? '-';
        $worst_month = $monthly_chart[$worst_idx]['date'] ?? '-';

        // ── 2. Ambil semua item 2 bulan terakhir untuk evaluasi per-tugas ──
        $two_months_ago = date('Y-m-d', strtotime('-2 months'));
        $items_raw = $db->table('ci_estimates')
            ->select("DATE_FORMAT(ci_estimates.estimate_date, '%Y-%m') as month_key,
                      DATE_FORMAT(ci_estimates.estimate_date, '%b %Y') as month_label,
                      ci_estimates_items.item_name")
            ->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
            ->where('ci_estimates.client_id', $target_uid)
            ->where('ci_estimates.estimate_date >=', $two_months_ago)
            ->orderBy('ci_estimates.estimate_date', 'ASC')
            ->get()->getResultArray();

        // Kelompokkan item per bulan
        $items_by_month = [];
        foreach ($items_raw as $ir) {
            $mk = $ir['month_key'];
            $name = trim($ir['item_name'] ?? '');
            if (!$name) continue;
            if (!isset($items_by_month[$mk])) {
                $items_by_month[$mk] = ['label' => $ir['month_label'], 'items' => []];
            }
            $items_by_month[$mk]['items'][] = $name;
        }

        // Format item per bulan untuk prompt
        $items_text = '';
        foreach ($items_by_month as $mk => $md) {
            $items_text .= "\n[{$md['label']}]\n";
            foreach (array_unique($md['items']) as $idx => $item) {
                $items_text .= "  " . ($idx + 1) . ". {$item}\n";
            }
        }
        if (!$items_text) $items_text = "  (tidak ada data item 2 bulan terakhir)";

        // Nama staff
        $staff      = $UsersModel->where('user_id', $target_uid)->first();
        $staff_name = trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? ''));

        // Data bulanan untuk prompt
        $monthly_text = '';
        foreach ($monthly_chart as $m) {
            $monthly_text .= "  - {$m['date']}: {$m['count']} worklog\n";
        }

        // ── 3. Prompt AI ────────────────────────────────────────
        $prompt = "Kamu adalah analis performa karyawan. Analisis data berikut dan berikan evaluasi dalam Bahasa Indonesia.\n\n"
            . "Nama: {$staff_name}\n"
            . "Tren 6 bulan: {$trend}\n"
            . "Rata-rata/bulan: {$avg} worklog\n"
            . "Bulan terbaik: {$best_month} ({$max_month} worklog)\n"
            . "Bulan terlemah: {$worst_month} ({$min_month} worklog)\n\n"
            . "DATA WORKLOG BULANAN (6 bulan):\n{$monthly_text}\n"
            . "DAFTAR TUGAS 2 BULAN TERAKHIR:\n{$items_text}\n\n"
            . "Tugas kamu:\n"
            . "1. Evaluasi tren keseluruhan (naik/turun/stabil) berdasarkan jumlah worklog per bulan.\n"
            . "2. Dari daftar tugas, identifikasi item yang memiliki angka/nilai (seperti kecepatan balas chat, jumlah post, jumlah produk, dll). "
            . "Bandingkan nilai tersebut antar bulan — apakah ada peningkatan, penurunan, atau konsisten.\n"
            . "3. Berikan highlight item yang paling menonjol (terbaik dan terburuk).\n"
            . "4. Satu saran konkret.\n"
            . "Format: gunakan poin-poin singkat, maksimal 8 baris total.";

        // ── 4. Load provider AI dari bot_config ─────────────────
        $config_path = FCPATH . '../../bot/bot_config.json';
        $cfg = file_exists($config_path) ? (json_decode(file_get_contents($config_path), true) ?: []) : [];
        $provider = $cfg['provider'] ?? 'groq';
        $prov_cfg = $cfg['providers'][$provider] ?? [];
        $api_key  = $prov_cfg['api_key']  ?? '';
        $model    = $prov_cfg['model']    ?? 'llama-3.1-8b-instant';
        $endpoint = $prov_cfg['endpoint'] ?? 'https://api.groq.com/openai/v1/chat/completions';
        if (empty($api_key) && $provider === 'gemini') {
            $api_key = env('GEMINI_API_KEY', '');
        }

        $stats = compact('trend', 'active_months', 'max_month', 'min_month', 'avg', 'best_month', 'worst_month');

        if (empty($api_key)) {
            return $this->response->setJSON([
                'error'    => '',
                'daily'    => $monthly_chart,
                'stats'    => $stats,
                'analysis' => "API Key AI belum dikonfigurasi. Silakan atur di halaman Bot WA → Provider AI.\n\nData item 2 bulan terakhir:{$items_text}",
            ]);
        }

        // ── 5. Call AI ──────────────────────────────────────────
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'model'       => $model,
                'messages'    => [['role' => 'user', 'content' => $prompt]],
                'max_tokens'  => 500,
                'temperature' => 0.4,
            ]),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $api_key,
            ],
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $analysis = 'AI tidak menghasilkan respons.';
        if ($code === 200) {
            $res = json_decode($raw, true);
            $analysis = trim($res['choices'][0]['message']['content'] ?? $analysis);
        } elseif ($code === 429) {
            $analysis = 'AI sedang sibuk, coba lagi sebentar.';
        } else {
            $err = json_decode($raw, true);
            $analysis = 'AI error: ' . ($err['error']['message'] ?? "HTTP $code");
        }

        return $this->response->setJSON([
            'error'    => '',
            'daily'    => $monthly_chart,
            'stats'    => $stats,
            'analysis' => $analysis,
        ]);
    }


}