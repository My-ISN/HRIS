<?php
/**
 * Bugs Controller
 */

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\Files\UploadedFile;

use App\Models\MainModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;
use App\Models\BugsModel;
use App\Models\BugstatusModel;
use App\Models\BugcommentsModel;
use App\Models\BugattachmentsModel;
use App\Models\ProjectsModel;
use App\Models\StaffdetailsModel;

class Bugs extends BaseController
{
    public function create_tables()
    {
        $this->check_and_create_tables();
        echo "Tables created successfully!";
    }

    private function check_and_create_tables()
    {
        $db = \Config\Database::connect();
        if (!$db->tableExists('ci_bugs')) {
            $queries = [
                "CREATE TABLE IF NOT EXISTS `ci_bugs` (
                    `bug_id` int(11) NOT NULL AUTO_INCREMENT,
                    `company_id` int(11) NOT NULL,
                    `project_id` int(11) NOT NULL,
                    `milestone_id` int(11) DEFAULT 0,
                    `bug_title` varchar(255) NOT NULL,
                    `description` text DEFAULT NULL,
                    `priority` tinyint(1) NOT NULL COMMENT '1:Low, 2:Medium, 3:High, 4:Critical',
                    `severity` tinyint(1) NOT NULL COMMENT '1:Minor, 2:Major, 3:Critical, 4:Blocker',
                    `steps_to_reproduce` text DEFAULT NULL,
                    `expected_behavior` text DEFAULT NULL,
                    `actual_behavior` text DEFAULT NULL,
                    `environment` varchar(255) DEFAULT NULL,
                    `assigned_to` varchar(255) DEFAULT NULL COMMENT 'comma separated user IDs',
                    `status` int(11) NOT NULL DEFAULT 0,
                    `created_by` int(11) NOT NULL,
                    `created_at` datetime NOT NULL,
                    PRIMARY KEY (`bug_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
                
                "CREATE TABLE IF NOT EXISTS `ci_bug_status` (
                    `status_id` int(11) NOT NULL AUTO_INCREMENT,
                    `company_id` int(11) NOT NULL,
                    `status_name` varchar(100) NOT NULL,
                    `status_color` varchar(20) NOT NULL,
                    `created_at` datetime NOT NULL,
                    PRIMARY KEY (`status_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

                "CREATE TABLE IF NOT EXISTS `ci_bug_comments` (
                    `comment_id` int(11) NOT NULL AUTO_INCREMENT,
                    `bug_id` int(11) NOT NULL,
                    `user_id` int(11) NOT NULL,
                    `comment` text NOT NULL,
                    `created_at` datetime NOT NULL,
                    PRIMARY KEY (`comment_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

                "CREATE TABLE IF NOT EXISTS `ci_bug_attachments` (
                    `attachment_id` int(11) NOT NULL AUTO_INCREMENT,
                    `bug_id` int(11) NOT NULL,
                    `user_id` int(11) NOT NULL,
                    `attachment_file` varchar(255) NOT NULL,
                    `file_name` varchar(255) NOT NULL,
                    `file_size` varchar(50) NOT NULL,
                    `created_at` datetime NOT NULL,
                    PRIMARY KEY (`attachment_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
            ];

            foreach ($queries as $query) {
                $db->query($query);
            }
        }
    }

	private function get_project_milestones($project_id)
	{
		$db = \Config\Database::connect();
		if (!$db->tableExists('ci_project_milestones')) {
			return [];
		}

		return $db->table('ci_project_milestones')
			->where('project_id', $project_id)
			->orderBy('milestone_id', 'ASC')
			->get()
			->getResultArray();
	}

	public function index()
	{
		$this->check_and_create_tables();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ProjectsModel = new ProjectsModel();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] != 'company') {
			if ($user_info['user_type'] != 'staff' || !in_array('bug1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		
		// Auto-seed default workflow statuses if empty for this company
		$BugstatusModel = new BugstatusModel();
		$existing_statuses = $BugstatusModel->where('company_id', $company_id)->countAllResults();
		if ($existing_statuses == 0) {
			$default_statuses = [
				['status_name' => 'New', 'status_color' => '#ff4d4f'],
				['status_name' => 'In Progress', 'status_color' => '#ffa940'],
				['status_name' => 'Testing', 'status_color' => '#1890ff'],
				['status_name' => 'Resolved', 'status_color' => '#52c41a'],
				['status_name' => 'Closed', 'status_color' => '#8c8c8c']
			];
			foreach ($default_statuses as $st) {
				$BugstatusModel->insert([
					'company_id' => $company_id,
					'status_name' => $st['status_name'],
					'status_color' => $st['status_color'],
					'created_at' => date('Y-m-d H:i:s')
				]);
			}
		}

		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Bugs.xin_bugs') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'bugs';
		$data['breadcrumbs'] = lang('Bugs.xin_all_bugs');
		
		$data['projects'] = $ProjectsModel->where('company_id', $company_id)->findAll();
		$data['staff'] = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->findAll();

		$data['subview'] = view('erp/bugs/bugs_list', $data);
		return view('erp/layout/layout_main', $data);
	}

	public function bug_status()
	{
		$this->check_and_create_tables();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] != 'company') {
			if ($user_info['user_type'] != 'staff' || !in_array('bug1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		
		// Auto-seed default workflow statuses if empty for this company
		$BugstatusModel = new BugstatusModel();
		$existing_statuses = $BugstatusModel->where('company_id', $company_id)->countAllResults();
		if ($existing_statuses == 0) {
			$default_statuses = [
				['status_name' => 'New', 'status_color' => '#ff4d4f'],
				['status_name' => 'In Progress', 'status_color' => '#ffa940'],
				['status_name' => 'Testing', 'status_color' => '#1890ff'],
				['status_name' => 'Resolved', 'status_color' => '#52c41a'],
				['status_name' => 'Closed', 'status_color' => '#8c8c8c']
			];
			foreach ($default_statuses as $st) {
				$BugstatusModel->insert([
					'company_id' => $company_id,
					'status_name' => $st['status_name'],
					'status_color' => $st['status_color'],
					'created_at' => date('Y-m-d H:i:s')
				]);
			}
		}

		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Bugs.xin_bug_statuses') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'bug_status';
		$data['breadcrumbs'] = lang('Bugs.xin_bug_statuses');

		$data['subview'] = view('erp/bugs/bug_status_list', $data);
		return view('erp/layout/layout_main', $data);
	}

	public function get_milestones()
	{
		$project_id = $this->request->getVar('project_id');
		$milestones = $this->get_project_milestones($project_id);
		$html = '<option value="0">' . lang('Bugs.xin_no_milestone') . '</option>';
		foreach ($milestones as $milestone) {
			$html .= '<option value="' . $milestone['milestone_id'] . '">' . $milestone['milestone_title'] . '</option>';
		}
		echo $html;
	}

	public function get_kanban_board()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}
		
		$UsersModel = new UsersModel();
		$BugsModel = new BugsModel();
		$BugstatusModel = new BugstatusModel();
		$ProjectsModel = new ProjectsModel();
		$BugcommentsModel = new BugcommentsModel();
		
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		$can_edit = ($user_info['user_type'] == 'company' || in_array('bug3', staff_role_resource()));
		$can_delete = ($user_info['user_type'] == 'company' || in_array('bug4', staff_role_resource()));

		$search = $this->request->getVar('search');
		$project_id = $this->request->getVar('project_id');

		// Fetch statuses
		$statuses = $BugstatusModel->where('company_id', $company_id)->orderBy('status_id', 'ASC')->findAll();

		// Calculate stats for header cards
		$all_bugs_query = $BugsModel->where('company_id', $company_id);
		if ($project_id != '') {
			$all_bugs_query->where('project_id', $project_id);
		}
		if ($search != '') {
			$all_bugs_query->groupStart()
				->like('bug_title', $search)
				->orLike('description', $search)
				->groupEnd();
		}
		$all_bugs = $all_bugs_query->findAll();
		$total_bugs = count($all_bugs);

		$new_bugs = 0;
		$in_progress_bugs = 0;
		$testing_bugs = 0;
		$critical_bugs = 0;

		foreach ($all_bugs as $bug) {
			$status_info = $BugstatusModel->where('status_id', $bug['status'])->first();
			$status_name = $status_info ? strtolower($status_info['status_name']) : '';

			if ($status_name == 'new') {
				$new_bugs++;
			} elseif ($status_name == 'in progress') {
				$in_progress_bugs++;
			} elseif ($status_name == 'testing') {
				$testing_bugs++;
			}

			if ($bug['priority'] == 4) { // Critical
				$critical_bugs++;
			}
		}

		$html = '<div class="row kanban-board-wrapper mx-0" style="padding-bottom: 15px; min-height: 550px;">';
		
		foreach ($statuses as $st) {
			$status_bugs = [];
			foreach ($all_bugs as $bug) {
				if ($bug['status'] == $st['status_id']) {
					$status_bugs[] = $bug;
				}
			}
			$count = count($status_bugs);

			$html .= '<div class="col px-1 kanban-column" style="min-width: 0;">';
			$html .= '  <div class="card" style="border-top: 3px solid ' . $st['status_color'] . '; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,.04);">';
			$html .= '    <div class="card-header d-flex justify-content-between align-items-center py-2 px-3 bg-white" style="border-bottom: 1px solid rgba(0,0,0,.08); border-top-left-radius: 8px; border-top-right-radius: 8px;">';
			$html .= '      <h6 class="m-0 font-weight-bold" style="display: flex; align-items: center; font-size: 88%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><span class="badge badge-dot mr-2" style="background-color: ' . $st['status_color'] . '; width: 10px; height: 10px; border-radius: 50%; display: inline-block; flex-shrink: 0;"></span> ' . esc($st['status_name']) . '</h6>';
			$html .= '      <span class="badge badge-secondary badge-pill" style="font-size: 80%; padding: 3px 6px;">' . $count . '</span>';
			$html .= '    </div>';
			$html .= '    <div class="card-body p-2 kanban-cards-container" style="min-height: 480px; background: #f8f9fa;">';

			if ($count == 0) {
				$html .= '      <div class="text-center py-4 text-muted" style="font-size: 85%;">No bugs in this stage</div>';
			} else {
				foreach ($status_bugs as $bug) {
					$submitter = $UsersModel->where('user_id', $bug['created_by'])->first();
					$submitter_name = $submitter ? $submitter['first_name'] . ' ' . $submitter['last_name'] : 'Unknown';
					$submitter_photo = ($submitter && $submitter['profile_photo'] != '') ? base_url() . '/uploads/users/thumb/' . $submitter['profile_photo'] : base_url() . '/uploads/users/default_avatar.jpg';

					$proj = $ProjectsModel->where('project_id', $bug['project_id'])->first();
					$proj_name = $proj ? $proj['title'] : 'Unknown Project';

					if ($bug['priority'] == 1) $priority = '<span class="badge badge-light-success" style="font-size: 70%; padding: 2px 5px;">Low</span>';
					elseif ($bug['priority'] == 2) $priority = '<span class="badge badge-light-primary" style="font-size: 70%; padding: 2px 5px;">Medium</span>';
					elseif ($bug['priority'] == 3) $priority = '<span class="badge badge-light-warning" style="font-size: 70%; padding: 2px 5px;">High</span>';
					elseif ($bug['priority'] == 4) $priority = '<span class="badge badge-light-danger" style="font-size: 70%; padding: 2px 5px;">Critical</span>';
					else $priority = '';

					if ($bug['severity'] == 1) $severity = '<span class="badge badge-light-success" style="font-size: 70%; padding: 2px 5px;">Minor</span>';
					elseif ($bug['severity'] == 2) $severity = '<span class="badge badge-light-primary" style="font-size: 70%; padding: 2px 5px;">Major</span>';
					elseif ($bug['severity'] == 3) $severity = '<span class="badge badge-light-warning" style="font-size: 70%; padding: 2px 5px;">Critical</span>';
					elseif ($bug['severity'] == 4) $severity = '<span class="badge badge-light-danger" style="font-size: 70%; padding: 2px 5px;">Blocker</span>';
					else $severity = '';

					$comments_count = $BugcommentsModel->where('bug_id', $bug['bug_id'])->countAllResults();

					$html .= '      <div class="card mb-2 bug-kanban-card waves-effect" data-field_id="' . uencode($bug['bug_id']) . '" style="border: 1px solid rgba(0,0,0,.08); border-radius: 6px; cursor: pointer; box-shadow: 0 1px 3px rgba(0,0,0,.02); background: #ffffff;" onmouseover="this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 4px 6px rgba(0,0,0,.05)\';" onmouseout="this.style.transform=\'none\'; this.style.boxShadow=\'0 1px 3px rgba(0,0,0,.02)\';">';
					$html .= '        <div class="card-body p-3">';
					$html .= '          <div class="d-flex justify-content-between align-items-start mb-2">';
					$html .= '            <span class="text-muted" style="font-size: 78%; font-weight: 500;"><i class="feather icon-folder mr-1"></i>' . esc($proj_name) . '</span>';
					$html .= '            <div class="card-actions ml-2" style="z-index: 10;">';
					if ($can_edit) {
						$html .= '              <a href="#" class="text-muted mr-1 edit-bug-btn" data-toggle="modal" data-target=".view-modal-data" data-field_id="' . uencode($bug['bug_id']) . '" onclick="event.stopPropagation();"><i class="feather icon-edit" style="font-size: 12px;"></i></a>';
					}
					if ($can_delete) {
						$html .= '              <a href="#" class="text-danger delete-bug-btn" data-record-id="' . uencode($bug['bug_id']) . '" onclick="event.stopPropagation(); deleteBug(this);"><i class="feather icon-trash-2" style="font-size: 12px;"></i></a>';
					}
					$html .= '            </div>';
					$html .= '          </div>';
					$html .= '          <h6 class="card-title font-weight-bold mb-2" style="font-size: 88%; color: #2e3a59; line-height: 1.4;">' . esc($bug['bug_title']) . '</h6>';
					$html .= '          <div class="mb-3 d-flex flex-wrap" style="gap: 5px;">';
					$html .= '            ' . $priority;
					$html .= '            ' . $severity;
					$html .= '          </div>';
					$html .= '          <hr class="my-2" style="border-top: 1px solid rgba(0,0,0,.05);">';
					$html .= '          <div class="d-flex justify-content-between align-items-center">';
					$html .= '            <div class="d-flex align-items-center">';
					$html .= '              <img src="' . $submitter_photo . '" class="img-radius border mr-2" style="width: 22px; height: 22px; border-radius: 50%;" title="' . esc($submitter_name) . '">';
					$html .= '              <span class="text-muted" style="font-size: 76%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 120px;">' . esc($submitter_name) . '</span>';
					$html .= '            </div>';
					$html .= '            <span class="text-muted" style="font-size: 78%;"><i class="feather icon-message-square mr-1"></i>' . $comments_count . '</span>';
					$html .= '          </div>';
					$html .= '        </div>';
					$html .= '      </div>';
				}
			}

			$html .= '    </div>';
			$html .= '  </div>';
			$html .= '</div>';
		}
		
		$html .= '</div>';

		return $this->response->setJSON([
			'html' => $html,
			'total_bugs' => $total_bugs,
			'new_bugs' => $new_bugs,
			'in_progress_bugs' => $in_progress_bugs,
			'testing_bugs' => $testing_bugs,
			'critical_bugs' => $critical_bugs
		]);
	}

	public function add_bug()
	{
		$validation = \Config\Services::validation();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}

		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
			
			$rules = [
				'bug_title' => 'required',
				'project_id' => 'required',
				'priority' => 'required',
				'severity' => 'required',
			];

			if (!$this->validate($rules)) {
				$Return['error'] = $validation->getError('bug_title') ?: $validation->getError('project_id') ?: $validation->getError('priority') ?: $validation->getError('severity');
				return $this->response->setJSON($Return);
			}

			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

			$id = udecode($this->request->getPost('token'));

			if ($user_info['user_type'] != 'company') {
				if ($id > 0) {
					if (!in_array('bug3', staff_role_resource())) {
						$Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
						return $this->response->setJSON($Return);
					}
				} else {
					if (!in_array('bug2', staff_role_resource())) {
						$Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
						return $this->response->setJSON($Return);
					}
				}
			}

			$data = [
				'project_id' => $this->request->getPost('project_id'),
				'milestone_id' => $this->request->getPost('milestone_id') ?: 0,
				'bug_title' => $this->request->getPost('bug_title'),
				'description' => $this->request->getPost('description'),
				'priority' => $this->request->getPost('priority'),
				'severity' => $this->request->getPost('severity'),
				'steps_to_reproduce' => $this->request->getPost('steps_to_reproduce'),
				'expected_behavior' => $this->request->getPost('expected_behavior'),
				'actual_behavior' => $this->request->getPost('actual_behavior'),
				'environment' => $this->request->getPost('environment'),
				'assigned_to' => is_array($this->request->getPost('assigned_to')) ? implode(',', $this->request->getPost('assigned_to')) : '',
			];

			$BugsModel = new BugsModel();
			if ($id > 0) {
				if ($this->request->getPost('status') !== null) {
					$data['status'] = $this->request->getPost('status');
				}
				if ($BugsModel->update($id, $data)) {
					$Return['result'] = lang('Main.xin_success_msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
			} else {
				$BugstatusModel = new BugstatusModel();
				$first_status = $BugstatusModel->where('company_id', $company_id)->orderBy('status_id', 'ASC')->first();
				$default_status_id = $first_status ? $first_status['status_id'] : 0;

				$data['company_id'] = $company_id;
				$data['status'] = $default_status_id;
				$data['created_by'] = $usession['sup_user_id'];
				$data['created_at'] = date('Y-m-d H:i:s');
				if ($BugsModel->insert($data)) {
					$Return['result'] = lang('Main.xin_success_msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
			}

			return $this->response->setJSON($Return);
		}
	}

	public function dialog_bug()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		
		$BugsModel = new BugsModel();
		$ProjectsModel = new ProjectsModel();
		$BugstatusModel = new BugstatusModel();
		$UsersModel = new UsersModel();
		
		$data['field_id'] = udecode($request->getGet('field_id'));
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		
		$data['projects'] = $ProjectsModel->where('company_id', $company_id)->findAll();
		$data['statuses'] = $BugstatusModel->where('company_id', $company_id)->orderBy('status_id', 'ASC')->findAll();
		$data['staff'] = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->findAll();

		if ($data['field_id']) {
			$data['bug_info'] = $BugsModel->where('bug_id', $data['field_id'])->first();
			$data['milestones'] = $data['bug_info'] ? $this->get_project_milestones($data['bug_info']['project_id']) : [];
			
			// Load comments
			$db = \Config\Database::connect();
			$data['comments'] = $db->table('ci_bug_comments')
				->join('ci_erp_users', 'ci_erp_users.user_id = ci_bug_comments.user_id')
				->where('bug_id', $data['field_id'])
				->orderBy('comment_id', 'DESC')
				->get()
				->getResultArray();

			// Load attachments
			$data['attachments'] = $db->table('ci_bug_attachments')
				->where('bug_id', $data['field_id'])
				->orderBy('attachment_id', 'DESC')
				->get()
				->getResultArray();
		} else {
			$data['comments'] = [];
			$data['attachments'] = [];
			$data['milestones'] = [];
		}

		return view('erp/bugs/dialog_bug', $data);
	}

	public function bug_status_list()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}
		
		$UsersModel = new UsersModel();
		$BugstatusModel = new BugstatusModel();
		$BugsModel = new BugsModel();
		
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		$can_edit = ($user_info['user_type'] == 'company' || in_array('bug3', staff_role_resource()));
		$can_delete = ($user_info['user_type'] == 'company' || in_array('bug4', staff_role_resource()));

		$get_data = $BugstatusModel->where('company_id', $company_id)->orderBy('status_id', 'ASC')->findAll();

		$data = array();
		$order = 1;

		foreach ($get_data as $r) {
			$edit = $can_edit ? '<span data-toggle="tooltip" data-placement="top" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light edit-status-btn" data-field_id="' . uencode($r['status_id']) . '"><i class="feather icon-edit"></i></button></span>' : '';
			$delete = $can_delete ? '<span data-toggle="tooltip" data-placement="top" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete-status-btn" data-record-id="' . uencode($r['status_id']) . '"><i class="feather icon-trash-2"></i></button></span>' : '';
			
			$status_dot = '<span class="badge badge-dot mr-2" style="background-color: ' . $r['status_color'] . '; width: 12px; height: 12px; border-radius: 50%; display: inline-block; vertical-align: middle;"></span>';
			$status_display = $status_dot . '<span class="font-weight-bold" style="vertical-align: middle;">' . esc($r['status_name']) . '</span>';
			
			// Show Default badge on the first status
			if ($order == 1) {
				$status_display .= ' <span class="badge badge-light-primary ml-2" style="font-size: 75%;">Default</span>';
			}

			// Count bugs in this status
			$bugs_count = $BugsModel->where('status', $r['status_id'])->countAllResults();

			$combhr = $edit . $delete;

			$data[] = array(
				$order++,
				$status_display,
				'<span class="badge badge-light-secondary font-weight-bold">' . $bugs_count . ' bugs</span>',
				set_date_format($r['created_at']),
				$combhr
			);
		}
		$output = array("data" => $data);
		echo json_encode($output);
		exit();
	}

	public function add_bug_status()
	{
		$validation = \Config\Services::validation();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}

		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
			
			$rules = [
				'status_name' => 'required',
				'status_color' => 'required',
			];

			if (!$this->validate($rules)) {
				$Return['error'] = $validation->getError('status_name') ?: $validation->getError('status_color');
				return $this->response->setJSON($Return);
			}

			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] != 'company') {
				if (!in_array('bug2', staff_role_resource())) {
					$Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
					return $this->response->setJSON($Return);
				}
			}
			$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

			$data = [
				'company_id' => $company_id,
				'status_name' => $this->request->getPost('status_name'),
				'status_color' => $this->request->getPost('status_color'),
				'created_at' => date('Y-m-d H:i:s')
			];

			$BugstatusModel = new BugstatusModel();
			if ($BugstatusModel->insert($data)) {
				$Return['result'] = lang('Main.xin_success_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}

			return $this->response->setJSON($Return);
		}
	}

	public function edit_bug_status()
	{
		$validation = \Config\Services::validation();
		$session = \Config\Services::session();
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}
		
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
			
			$rules = [
				'status_name' => 'required',
				'status_color' => 'required',
			];

			if (!$this->validate($rules)) {
				$Return['error'] = $validation->getError('status_name') ?: $validation->getError('status_color');
				return $this->response->setJSON($Return);
			}

			$id = udecode($this->request->getPost('token'));
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] != 'company') {
				if (!in_array('bug3', staff_role_resource())) {
					$Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
					return $this->response->setJSON($Return);
				}
			}
			$BugstatusModel = new BugstatusModel();
			
			$data = [
				'status_name' => $this->request->getPost('status_name'),
				'status_color' => $this->request->getPost('status_color')
			];

			if ($BugstatusModel->update($id, $data)) {
				$Return['result'] = lang('Main.xin_success_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}

			return $this->response->setJSON($Return);
		}
	}

	public function delete_bug_status()
	{
		if ($this->request->getPost('type') === 'delete_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
			$Return['csrf_hash'] = csrf_hash();
			$session = \Config\Services::session();
			if (!$session->has('sup_username')) {
				return $this->response->setJSON(['error' => 'Not logged in']);
			}
			$id = udecode($this->request->getPost('_token'));
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] != 'company') {
				if (!in_array('bug4', staff_role_resource())) {
					$Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
					return $this->response->setJSON($Return);
				}
			}
			$BugstatusModel = new BugstatusModel();
			
			$BugsModel = new BugsModel();
			$bug_count = $BugsModel->where('status', $id)->countAllResults();
			if ($bug_count > 0) {
				$Return['error'] = 'Cannot delete status because it has bugs assigned to it. Move them first!';
				return $this->response->setJSON($Return);
			}

			if ($BugstatusModel->delete($id)) {
				$Return['result'] = lang('Main.xin_success_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			return $this->response->setJSON($Return);
		}
	}

	public function read_bug_status()
	{
		$session = \Config\Services::session();
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}
		$id = udecode($this->request->getGet('field_id'));
		$BugstatusModel = new BugstatusModel();
		$data = $BugstatusModel->where('status_id', $id)->first();
		if ($data) {
			$data['status_id_encoded'] = uencode($data['status_id']);
		}
		echo json_encode($data);
	}

	public function read_bug()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$id = udecode($request->getGet('field_id'));
		$BugsModel = new BugsModel();
		$data = $BugsModel->where('bug_id', $id)->first();
		echo json_encode($data);
	}

	public function add_comment()
	{
		$validation = \Config\Services::validation();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}
		
		$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
		
		$rules = [
			'bug_id' => 'required',
			'comment' => 'required'
		];

		if (!$this->validate($rules)) {
			$Return['error'] = 'Comment text is required';
			return $this->response->setJSON($Return);
		}

		$BugcommentsModel = new BugcommentsModel();
		$data = [
			'bug_id' => udecode($this->request->getPost('bug_id')),
			'user_id' => $usession['sup_user_id'],
			'comment' => $this->request->getPost('comment'),
			'created_at' => date('Y-m-d H:i:s')
		];

		if ($BugcommentsModel->insert($data)) {
			$comment_id = $BugcommentsModel->insertID();
			$UsersModel = new UsersModel();
			$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$user_name = $user ? $user['first_name'] . ' ' . $user['last_name'] : 'Unknown User';
			$user_photo = ($user && $user['profile_photo'] != '') ? base_url() . '/uploads/users/thumb/' . $user['profile_photo'] : base_url() . '/uploads/users/default_avatar.jpg';
			
			$html = '<div class="bug-comment-item comment-item" id="comment-' . $comment_id . '">';
			$html .= '  <img src="' . $user_photo . '" class="bug-comment-avatar" alt="' . esc($user_name) . '">';
			$html .= '  <div class="bug-comment-content">';
			$html .= '    <div class="bug-comment-meta">';
			$html .= '      <span class="bug-comment-name">' . esc($user_name) . '</span>';
			$html .= '      <span class="bug-comment-date">' . date('d/m/Y') . '</span>';
			$html .= '      <span class="bug-comment-actions">';
			$html .= '        <a href="#" class="text-warning" onclick="event.preventDefault();" title="Edit"><i class="feather icon-edit-2"></i></a>';
			$html .= '        <a href="#" class="text-danger delete-comment-btn" data-comment_id="' . uencode($comment_id) . '" onclick="event.preventDefault(); deleteComment(this);" title="Delete"><i class="feather icon-trash-2"></i></a>';
			$html .= '      </span>';
			$html .= '    </div>';
			$html .= '    <div class="bug-comment-text">' . esc($this->request->getPost('comment')) . '</div>';
			$html .= '  </div>';
			$html .= '</div>';
			
			$Return['result'] = lang('Main.xin_success_msg');
			$Return['html'] = $html;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
		}

		return $this->response->setJSON($Return);
	}

	public function delete_comment()
	{
		$session = \Config\Services::session();
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}
		
		$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
		$id = udecode($this->request->getPost('comment_id'));
		
		$BugcommentsModel = new BugcommentsModel();
		if ($BugcommentsModel->delete($id)) {
			$Return['result'] = lang('Main.xin_success_msg');
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
		}
		return $this->response->setJSON($Return);
	}

	public function add_attachment()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}
		
		$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
		
		$bug_id = udecode($this->request->getPost('bug_id'));
		$file = $this->request->getFile('attachment_file');

		if (!$file->isValid()) {
			$Return['error'] = 'Invalid file uploaded';
			return $this->response->setJSON($Return);
		}

		$newName = $file->getRandomName();
		$originalName = $file->getClientName();
		$fileSize = $file->getSizeByUnit('kb') . ' KB';
		
		if ($file->move('uploads/bug_files/', $newName)) {
			$BugattachmentsModel = new BugattachmentsModel();
			$data = [
				'bug_id' => $bug_id,
				'user_id' => $usession['sup_user_id'],
				'attachment_file' => $newName,
				'file_name' => $originalName,
				'file_size' => $fileSize,
				'created_at' => date('Y-m-d H:i:s')
			];
			if ($BugattachmentsModel->insert($data)) {
				$attachment_id = $BugattachmentsModel->insertID();
				
				$file_url = base_url() . '/uploads/bug_files/' . $newName;
				$html = '<tr id="attachment-' . $attachment_id . '">';
				$html .= '  <td>';
				$html .= '    <a href="' . $file_url . '" target="_blank" class="font-weight-bold" style="font-size: 88%; color: #2e3a59;"><i class="feather icon-file mr-2 text-primary" style="font-size: 15px;"></i>' . esc($originalName) . '</a>';
				$html .= '  </td>';
				$html .= '  <td class="text-muted" style="font-size: 82%;">' . $fileSize . '</td>';
				$html .= '  <td class="text-right">';
				$html .= '    <a href="' . $file_url . '" download class="btn btn-sm btn-light-primary mr-1" title="Download"><i class="feather icon-download"></i></a>';
				$html .= '    <button type="button" class="btn btn-sm btn-light-danger" data-attachment_id="' . uencode($attachment_id) . '" onclick="deleteAttachment(this);" title="Delete"><i class="feather icon-trash-2"></i></button>';
				$html .= '  </td>';
				$html .= '</tr>';
				
				$Return['result'] = lang('Main.xin_success_msg');
				$Return['html'] = $html;
			} else {
				$Return['error'] = 'Could not save record to database';
			}
		} else {
			$Return['error'] = 'Could not move file to folder';
		}

		return $this->response->setJSON($Return);
	}

	public function delete_attachment()
	{
		$session = \Config\Services::session();
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}
		
		$Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
		$id = udecode($this->request->getPost('attachment_id'));
		
		$BugattachmentsModel = new BugattachmentsModel();
		$attachment = $BugattachmentsModel->where('attachment_id', $id)->first();
		if ($attachment) {
			$file_path = 'uploads/bug_files/' . $attachment['attachment_file'];
			if (file_exists($file_path)) {
				unlink($file_path);
			}
			if ($BugattachmentsModel->delete($id)) {
				$Return['result'] = lang('Main.xin_success_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
		} else {
			$Return['error'] = 'Attachment not found';
		}
		return $this->response->setJSON($Return);
	}

    public function delete_bug() {
		if ($this->request->getPost('type')==='delete_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			$session = \Config\Services::session();
			if (!$session->has('sup_username')) {
				return $this->response->setJSON(['error' => 'Not logged in']);
			}
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] != 'company') {
				if (!in_array('bug4', staff_role_resource())) {
					$Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
					return $this->response->setJSON($Return);
				}
			}
			$BugsModel = new BugsModel();
			
			// Delete comments & attachments related to this bug
			$db = \Config\Database::connect();
			$db->table('ci_bug_comments')->where('bug_id', $id)->delete();
			
			$attachments = $db->table('ci_bug_attachments')->where('bug_id', $id)->get()->getResultArray();
			foreach ($attachments as $att) {
				$file_path = 'uploads/bug_files/' . $att['attachment_file'];
				if (file_exists($file_path)) {
					unlink($file_path);
				}
			}
			$db->table('ci_bug_attachments')->where('bug_id', $id)->delete();

			$result = $BugsModel->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Main.xin_success_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			return $this->response->setJSON($Return);
		}
	}

	public function logs()
	{
		$this->check_and_create_tables();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] != 'company') {
			if ($user_info['user_type'] != 'staff' || !in_array('bug5', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}

		// Selected date parameter
		$selected_date = $this->request->getVar('date') ?? date('Y-m-d');
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
			$selected_date = date('Y-m-d');
		}

		$selected_filepath = WRITEPATH . 'logs/log-' . $selected_date . '.log';

		// Support direct download
		if ($this->request->getVar('download') == '1') {
			if (file_exists($selected_filepath)) {
				return $this->response->download($selected_filepath, null);
			} else {
				$session->setFlashdata('error', 'File log tidak ditemukan.');
				return redirect()->to(site_url('erp/bugs/logs'));
			}
		}

		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = 'System Logs | ' . $xin_system['application_name'];
		$data['path_url'] = 'system_logs';
		$data['breadcrumbs'] = 'System Logs';

		// Get last 5 days including today
		$logs = [];
		for ($i = 0; $i < 5; $i++) {
			$date = date('Y-m-d', strtotime("-$i days"));
			$filename = "log-{$date}.log";
			$filepath = WRITEPATH . 'logs/' . $filename;
			
			$logs[] = [
				'date' => $date,
				'filename' => $filename,
				'exists' => file_exists($filepath),
				'size' => file_exists($filepath) ? filesize($filepath) : 0,
			];
		}

		$log_content = '';
		if (file_exists($selected_filepath)) {
			$file_size = filesize($selected_filepath);
			if ($file_size > 1024 * 1024) { // > 1MB
				$log_content = "File log terlalu besar (" . round($file_size / 1024 / 1024, 2) . " MB). Menampilkan 1 MB terakhir saja:\n\n";
				// Read last 1MB of file
				$handle = fopen($selected_filepath, 'r');
				fseek($handle, -1024 * 1024, SEEK_END);
				$log_content .= fread($handle, 1024 * 1024);
				fclose($handle);
			} else {
				$log_content = file_get_contents($selected_filepath);
			}
		} else {
			$log_content = 'Tidak ada log untuk tanggal ini.';
		}

		$data['logs'] = $logs;
		$data['selected_date'] = $selected_date;
		$data['log_content'] = htmlspecialchars($log_content);

		$data['subview'] = view('erp/telemetry/system_logs', $data);
		return view('erp/layout/layout_main', $data);
	}

	private function erp_format_bytes($bytes, $precision = 2)
	{
		$units = array('B', 'KB', 'MB', 'GB');
		$bytes = max($bytes, 0);
		$pow = floor(($bytes ? log($bytes) : 0) / log(1024));
		$pow = min($pow, count($units) - 1);
		$bytes /= pow(1024, $pow);
		return round($bytes, $precision) . ' ' . $units[$pow];
	}

	public function clear_log()
	{
		$UsersModel = new UsersModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] != 'company') {
			if ($user_info['user_type'] != 'staff' || !in_array('bug5', staff_role_resource())) {
				return $this->response->setJSON(['error' => 'Unauthorized']);
			}
		}

		$date = $this->request->getVar('date') ?? date('Y-m-d');
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
			return $this->response->setJSON(['error' => 'Invalid date']);
		}

		$filepath = WRITEPATH . 'logs/log-' . $date . '.log';
		if (file_exists($filepath)) {
			// Clear file content
			file_put_contents($filepath, '');
			return $this->response->setJSON([
				'success' => true,
				'size_formatted' => $this->erp_format_bytes(0)
			]);
		}

		return $this->response->setJSON(['error' => 'File log tidak ditemukan']);
	}

	public function fetch_log_content()
	{
		$UsersModel = new UsersModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'Not logged in']);
		}
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] != 'company') {
			if ($user_info['user_type'] != 'staff' || !in_array('bug5', staff_role_resource())) {
				return $this->response->setJSON(['error' => 'Unauthorized']);
			}
		}

		$selected_date = $this->request->getVar('date') ?? date('Y-m-d');
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
			return $this->response->setJSON(['error' => 'Invalid date']);
		}

		$selected_filepath = WRITEPATH . 'logs/log-' . $selected_date . '.log';
		$log_content = '';
		if (file_exists($selected_filepath)) {
			$file_size = filesize($selected_filepath);
			if ($file_size > 1024 * 1024) { // > 1MB
				$log_content = "File log terlalu besar (" . round($file_size / 1024 / 1024, 2) . " MB). Menampilkan 1 MB terakhir saja:\n\n";
				$handle = fopen($selected_filepath, 'r');
				fseek($handle, -1024 * 1024, SEEK_END);
				$log_content .= fread($handle, 1024 * 1024);
				fclose($handle);
			} else {
				$log_content = file_get_contents($selected_filepath);
			}
		} else {
			$log_content = 'Tidak ada log untuk tanggal ini.';
		}

		return $this->response->setJSON([
			'content' => htmlspecialchars($log_content),
			'size' => file_exists($selected_filepath) ? filesize($selected_filepath) : 0,
			'size_formatted' => file_exists($selected_filepath) ? $this->erp_format_bytes(filesize($selected_filepath)) : 'Kosong'
		]);
	}
}
