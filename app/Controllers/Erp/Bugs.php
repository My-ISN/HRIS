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
use App\Models\ProjectmilestonesModel;
use App\Models\StaffdetailsModel;

class Bugs extends BaseController
{
    public function create_tables()
    {
        $db = \Config\Database::connect();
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

        echo "Tables created successfully!";
    }

	public function index()
	{
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ProjectsModel = new ProjectsModel();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			return redirect()->to(site_url('erp/desk'));
		}
		
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Bugs.xin_all_bugs') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'bugs';
		$data['breadcrumbs'] = lang('Bugs.xin_all_bugs');
		
		$data['projects'] = $ProjectsModel->where('company_id', $company_id)->findAll();
		$data['staff'] = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->findAll();

		$data['subview'] = view('erp/bugs/bugs_list', $data);
		return view('erp/layout/layout_main', $data);
	}

	public function bug_status()
	{
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			return redirect()->to(site_url('erp/desk'));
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
		$ProjectmilestonesModel = new ProjectmilestonesModel();
		$project_id = $this->request->getVar('project_id');
		$milestones = $ProjectmilestonesModel->where('project_id', $project_id)->findAll();
		$html = '<option value="0">' . lang('Bugs.xin_no_milestone') . '</option>';
		foreach ($milestones as $milestone) {
			$html .= '<option value="' . $milestone['milestone_id'] . '">' . $milestone['milestone_title'] . '</option>';
		}
		echo $html;
	}

	public function bugs_list()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		
		$UsersModel = new UsersModel();
		$BugsModel = new BugsModel();
		$ProjectsModel = new ProjectsModel();
		$BugstatusModel = new BugstatusModel();
		
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

		if ($user_info['user_type'] == 'staff') {
			// Staff might only see bugs assigned to them or bugs in their company
			// For now, let's show all bugs in the company
			$get_data = $BugsModel->where('company_id', $company_id)->orderBy('bug_id', 'DESC')->findAll();
		} else {
			$get_data = $BugsModel->where('company_id', $company_id)->orderBy('bug_id', 'DESC')->findAll();
		}

		$data = array();

		foreach ($get_data as $r) {
			$edit = '<span data-toggle="tooltip" data-placement="top" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="' . uencode($r['bug_id']) . '"><i class="feather icon-edit"></i></button></span>';
			$delete = '<span data-toggle="tooltip" data-placement="top" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['bug_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			
			// Project
			$project = $ProjectsModel->where('project_id', $r['project_id'])->first();
			$project_name = $project ? $project['title'] : '--';

			// Status
			$status_info = $BugstatusModel->where('status_id', $r['status'])->first();
			if ($status_info) {
				$status = '<span class="badge badge-light-' . $status_info['status_color'] . '">' . $status_info['status_name'] . '</span>';
			} else {
				$status = '<span class="badge badge-light-secondary">Pending</span>';
			}

			// Priority
			if ($r['priority'] == 1) $priority = '<span class="badge badge-light-success">Low</span>';
			elseif ($r['priority'] == 2) $priority = '<span class="badge badge-light-primary">Medium</span>';
			elseif ($r['priority'] == 3) $priority = '<span class="badge badge-light-warning">High</span>';
			elseif ($r['priority'] == 4) $priority = '<span class="badge badge-light-danger">Critical</span>';
			else $priority = '--';

			// Severity
			if ($r['severity'] == 1) $severity = '<span class="text-success">Minor</span>';
			elseif ($r['severity'] == 2) $severity = '<span class="text-primary">Major</span>';
			elseif ($r['severity'] == 3) $severity = '<span class="text-warning">Critical</span>';
			elseif ($r['severity'] == 4) $severity = '<span class="text-danger">Blocker</span>';
			else $severity = '--';

			$created_at = set_date_format($r['created_at']);
			
			$combhr = $edit . $delete;

			$data[] = array(
				$r['bug_title'],
				$project_name,
				$priority,
				$severity,
				$status,
				$created_at,
				$combhr
			);
		}
		$output = array("data" => $data);
		echo json_encode($output);
		exit();
	}

	public function add_bug()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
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

			$data = [
				'company_id' => $company_id,
				'project_id' => $this->request->getPost('project_id'),
				'milestone_id' => $this->request->getPost('milestone_id'),
				'bug_title' => $this->request->getPost('bug_title'),
				'description' => $this->request->getPost('description'),
				'priority' => $this->request->getPost('priority'),
				'severity' => $this->request->getPost('severity'),
				'steps_to_reproduce' => $this->request->getPost('steps_to_reproduce'),
				'expected_behavior' => $this->request->getPost('expected_behavior'),
				'actual_behavior' => $this->request->getPost('actual_behavior'),
				'environment' => $this->request->getPost('environment'),
				'assigned_to' => is_array($this->request->getPost('assigned_to')) ? implode(',', $this->request->getPost('assigned_to')) : '',
				'status' => 0, // Default status
				'created_by' => $usession['sup_user_id'],
				'created_at' => date('Y-m-d H:i:s')
			];

			$BugsModel = new BugsModel();
			if ($BugsModel->insert($data)) {
				$Return['result'] = lang('Main.xin_success_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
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
		$data['statuses'] = $BugstatusModel->where('company_id', $company_id)->findAll();
		$data['staff'] = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->findAll();

		if ($data['field_id']) {
			$data['bug_info'] = $BugsModel->where('bug_id', $data['field_id'])->first();
		}

		return view('erp/bugs/dialog_bug', $data);
	}
    
    public function bug_status_list()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		
		$UsersModel = new UsersModel();
		$BugstatusModel = new BugstatusModel();
		
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

		$get_data = $BugstatusModel->where('company_id', $company_id)->orderBy('status_id', 'ASC')->findAll();

		$data = array();

		foreach ($get_data as $r) {
			$edit = '<span data-toggle="tooltip" data-placement="top" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="' . uencode($r['status_id']) . '"><i class="feather icon-edit"></i></button></span>';
			$delete = '<span data-toggle="tooltip" data-placement="top" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['status_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			
			$status_name = '<span class="badge badge-light-' . $r['status_color'] . '">' . $r['status_name'] . '</span>';
			
			$combhr = $edit . $delete;

			$data[] = array(
				$status_name,
				$r['status_color'],
				set_date_format($r['created_at']),
				$combhr
			);
		}
		$output = array("data" => $data);
		echo json_encode($output);
		exit();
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

	public function add_bug_status()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		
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
    
    public function delete_bug() {
		if($this->request->getPost('type')==='delete_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$BugsModel = new BugsModel();
			$result = $BugsModel->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Main.xin_success_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
}
