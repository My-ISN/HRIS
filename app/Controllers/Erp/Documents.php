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

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\DocumentsModel;
use App\Models\DepartmentModel;
use App\Models\StaffdetailsModel;
use App\Models\OfficialdocumentsModel;

class Documents extends BaseController
{

	public function upload_files()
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
			if (!in_array('file1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Employees.xin_general_documents') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'documents';
		$data['breadcrumbs'] = lang('Employees.xin_general_documents');

		$data['subview'] = view('erp/system_documents/upload_files', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	public function official_documents()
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
			if (!in_array('officialfile1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Employees.xin_official_documents') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'official_documents';
		$data['breadcrumbs'] = lang('Employees.xin_official_documents');

		$data['subview'] = view('erp/system_documents/official_documents', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	public function expired_documents()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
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
			if (!in_array('officialfile1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Employees.xin_expired_documents') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'expired_documents';
		$data['breadcrumbs'] = lang('Employees.xin_expired_documents');

		$data['subview'] = view('erp/system_documents/expired_documents', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	// record list
	// record list

	public function system_documents_list()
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
		$id = $request->uri->getSegment(5);
		$DocumentsModel = new DocumentsModel();
		$DepartmentModel = new DepartmentModel();

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

		if ($id == '0') {
			$get_data = $DocumentsModel->where('company_id', $company_id)->orderBy('document_id', 'ASC')->findAll();
		} else {
			$get_data = $DocumentsModel->where('company_id', $company_id)->where('department_id', $id)->orderBy('document_id', 'ASC')->findAll();
		}

		$data = [];

		foreach ($get_data as $r) {
			// Tombol edit
			if (in_array('file3', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$edit = '<span data-toggle="tooltip" title="' . lang('Main.xin_edit') . '">
						<button type="button" class="btn btn-sm btn-light-primary" data-toggle="modal" data-target=".view-modal-data" data-field_type="document" data-field_id="' . uencode($r['document_id']) . '">
							<i class="feather icon-edit"></i>
						</button>
					</span>';
			} else {
				$edit = '';
			}

			// Tombol delete
			if (in_array('file4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$delete = '<span data-toggle="tooltip" title="' . lang('Main.xin_delete') . '">
						<button type="button" class="btn btn-sm btn-light-danger delete" data-toggle="modal" data-target=".delete-modal" data-field_type="document" data-record-id="' . uencode($r['document_id']) . '">
							<i class="feather icon-trash-2"></i>
						</button>
					</span>';
			} else {
				$delete = '';
			}

			$combhr = $edit . ' ' . $delete;

			// Cek department
			$department = $DepartmentModel->where('department_id', $r['department_id'])->first();
			$idepartment_name = $department ? $department['department_name'] : '--';

			if (in_array('file3', staff_role_resource()) || in_array('file4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$department_name = $idepartment_name . '
				<div class="overlay-edit mt-1">' . $combhr . '</div>';
			} else {
				$department_name = $idepartment_name;
			}

			// File handling
			$file_ext = pathinfo($r['document_file'], PATHINFO_EXTENSION);
			$doctype = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif']) ? 'img' : 'doc';
			$description = isset($r['document_sop']) ? $r['document_sop'] : '';

			// Tombol View & Download
			$has_file = (!empty($r['document_file']) && file_exists('uploads/system_documents/' . $r['document_file'])) ? 'yes' : 'no';

			$view_button = '<button class="btn btn-sm btn-info view-doc-btn ml-1"
			data-toggle="modal"
			data-target="#viewModal"
			data-docurl="' . site_url("uploads/system_documents/") . $r['document_file'] . '"
			data-docname="' . htmlspecialchars($r['document_name'], ENT_QUOTES, 'UTF-8') . '"
			data-department="' . htmlspecialchars($idepartment_name, ENT_QUOTES, 'UTF-8') . '"
			data-description="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '"
			data-hasfile="' . $has_file . '">
			<i class="fa fa-eye"></i> ' . lang('Main.xin_view') . '
			</button>';




			$data[] = [
				$department_name,
				$r['document_name'],
				$view_button
			];
		}

		// Output JSON
		header('Content-Type: application/json');
		echo json_encode(['data' => $data]);
		exit();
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


	// record list
	public function official_documents_list()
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
		$OfficialdocumentsModel = new OfficialdocumentsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$company_id = $user_info['company_id'];
		} else {
			$company_id = $usession['sup_user_id'];
		}
		$get_data = $OfficialdocumentsModel->where('company_id', $company_id)->orderBy('document_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {

			if (in_array('officialfile3', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_type="document" data-field_id="' . uencode($r['document_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('officialfile4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['document_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			$combhr = $edit . $delete;
			// File handling
			$file_ext = pathinfo($r['document_file'], PATHINFO_EXTENSION);
			$doctype = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif']) ? 'img' : 'doc';

			// View & Download logic
			$has_file = (!empty($r['document_file']) && file_exists('uploads/official_documents/' . $r['document_file'])) ? 'yes' : 'no';

			$view_button = '<button class="btn btn-sm btn-info view-doc-btn ml-1" 
                data-toggle="modal" 
                data-target="#viewModal" 
                data-docurl="' . site_url("uploads/official_documents/") . $r['document_file'] . '" 
                data-docname="' . htmlspecialchars($r['license_name'], ENT_QUOTES, 'UTF-8') . '" 
                data-department="Official Document" 
                data-description="' . lang('Employees.xin_license_number') . ': ' . $r['license_no'] . '<br>' . lang('Employees.xin_document_doe') . ': ' . $r['expiry_date'] . '" 
                data-hasfile="' . $has_file . '">
                <i class="fa fa-eye"></i> ' . lang('Main.xin_view') . '
            </button>';

			$data[] = array(
				$r['license_name'] . '<div class="overlay-edit">' . $combhr . '</div>',
				$r['document_type'],
				$r['license_no'],
				$r['expiry_date'],
				$view_button
			);
		}
		$output = array(
			"draw" => intval($request->getGet('draw')),
			"recordsTotal" => count($get_data),
			"recordsFiltered" => count($get_data),
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}

	public function expired_documents_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$UsersModel = new UsersModel();
		$request = \Config\Services::request();
		$OfficialdocumentsModel = new OfficialdocumentsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$company_id = $user_info['company_id'];
		} else {
			$company_id = $usession['sup_user_id'];
		}

		// Filter for expired documents
		$today = date('Y-m-d');
		$get_data = $OfficialdocumentsModel->where('company_id', $company_id)
			->where('expiry_date <', $today)
			->orderBy('document_id', 'ASC')
			->findAll();

		$data = array();

		foreach ($get_data as $r) {

			if (in_array('officialfile3', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_type="document" data-field_id="' . uencode($r['document_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('officialfile4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['document_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			$combhr = $edit . $delete;

			$file_ext = pathinfo($r['document_file'], PATHINFO_EXTENSION);
			$doctype = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif']) ? 'img' : 'doc';
			$has_file = (!empty($r['document_file']) && file_exists('uploads/official_documents/' . $r['document_file'])) ? 'yes' : 'no';

			$view_button = '<button class="btn btn-sm btn-info view-doc-btn ml-1" 
                data-toggle="modal" 
                data-target="#viewModal" 
                data-docurl="' . site_url("uploads/official_documents/") . $r['document_file'] . '" 
                data-docname="' . htmlspecialchars($r['license_name'], ENT_QUOTES, 'UTF-8') . '" 
                data-department="Official Document" 
                data-description="' . lang('Employees.xin_license_number') . ': ' . $r['license_no'] . '<br>' . lang('Employees.xin_document_doe') . ': ' . $r['expiry_date'] . '" 
                data-hasfile="' . $has_file . '">
                <i class="fa fa-eye"></i> ' . lang('Main.xin_view') . '
            </button>';

			$data[] = array(
				$r['license_name'] . '<div class="overlay-edit">' . $combhr . '</div>',
				$r['document_type'],
				$r['license_no'],
				'<span class="badge badge-light-danger">' . $r['expiry_date'] . '</span>',
				$view_button
			);
		}
		$output = array(
			"draw" => intval($request->getGet('draw')),
			"recordsTotal" => count($get_data),
			"recordsFiltered" => count($get_data),
			"data" => $data
		);
		echo json_encode($output);
		exit();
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
				'department_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Employees.xin_employee_error_department')
					]
				],
				'document_name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'document_sop' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				// 'document_type' => [
				// 	'rules'  => 'required',
				// 	'errors' => [
				// 		'required' => lang('Main.xin_error_field_text')
				// 	]
				// ],
				'document_file' => [
					'rules'  => 'permit_empty|mime_in[document_file,image/jpg,image/jpeg,image/gif,image/png,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/markdown,text/plain,text/x-markdown]|max_size[document_file,5120]',
					'errors' => [
						'mime_in' => 'Format file tidak valid',
						'max_size' => 'Ukuran file maksimal 5MB'
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"department_id" => $validation->getError('department_id'),
					"document_name" => $validation->getError('document_name'),
					// "document_type" => $validation->getError('document_type'),
					// "document_file" => $validation->getError('document_file')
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
				$file_name = '';
				$md_sop_content = $this->request->getPost('document_sop', FILTER_SANITIZE_STRING);

				if ($document_file && $document_file->isValid() && !$document_file->hasMoved()) {
					$file_name = $document_file->getName();
					$file_ext  = strtolower($document_file->getExtension());
					$document_file->move('uploads/system_documents/');

					// Kalau .md/.markdown/.txt, baca isinya dan isi document_sop otomatis
					if (in_array($file_ext, ['md', 'markdown', 'txt'])) {
						$md_content = file_get_contents('uploads/system_documents/' . $file_name);
						if ($md_content !== false) {
							$md_sop_content = $md_content;
						}
					}
				}

				$department_id = $this->request->getPost('department_id', FILTER_SANITIZE_STRING);
				$document_name = $this->request->getPost('document_name', FILTER_SANITIZE_STRING);
				// $document_type = $this->request->getPost('document_type',FILTER_SANITIZE_STRING);


				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id' => $company_id,
					'department_id' => $department_id,
					'document_name'  => $document_name,
					'document_sop'  => $md_sop_content, // Isi dari file .md atau textarea
					// 'document_type'  => $document_type,
					'document_file'  => $file_name,
					'created_at' => date('d-m-Y h:i:s')
				];
				$DocumentsModel = new DocumentsModel();
				$result = $DocumentsModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_general_document_added_msg');
					// --- TRACKER ---
                    log_user_action('Add Document', 'ci_documents', null, 'Mengunggah dokumen umum baru: ' . $document_name);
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
	public function add_official_document()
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
				'license_name' => [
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
				'expiry_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'license_number' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				// 'document_file' => [
				// 	'rules'  => 'uploaded[document_file]|mime_in[document_file,image/jpg,image/jpeg,image/gif,image/png]|max_size[document_file,5120]',
				// 	'errors' => [
				// 		'uploaded' => lang('Main.xin_error_field_text'),
				// 		'mime_in' => 'wrong size'
				// 	]
				// ]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"license_name" => $validation->getError('license_name'),
					"document_type" => $validation->getError('document_type'),
					"expiry_date" => $validation->getError('expiry_date'),
					"license_number" => $validation->getError('license_number'),
					// "document_file" => $validation->getError('document_file')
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
				$document_file->move('uploads/official_documents/');

				$license_name = $this->request->getPost('license_name', FILTER_SANITIZE_STRING);
				$document_type = $this->request->getPost('document_type', FILTER_SANITIZE_STRING);
				$expiry_date = $this->request->getPost('expiry_date', FILTER_SANITIZE_STRING);
				$license_number = $this->request->getPost('license_number', FILTER_SANITIZE_STRING);


				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id' => $company_id,
					'license_name' => $license_name,
					'document_type'  => $document_type,
					'expiry_date'  => $expiry_date,
					'license_no'  => $license_number,
					'document_file'  => $file_name,
					'created_at' => date('d-m-Y h:i:s')
				];
				$OfficialdocumentsModel = new OfficialdocumentsModel();
				$result = $OfficialdocumentsModel->insert($data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_official_document_added_msg');
					// --- TRACKER ---
                    log_user_action('Add Official Document', 'ci_official_documents', null, 'Mengunggah dokumen resmi: ' . $license_name);	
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
	public function update_official_document()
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
				'license_name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],

				'expiry_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'license_number' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"license_name" => $validation->getError('license_name'),
					"document_type" => $validation->getError('document_type'),
					"expiry_date" => $validation->getError('expiry_date'),
					"license_number" => $validation->getError('license_number')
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
							'uploaded' => lang('Main.xin_error_field_text'),
							'mime_in' => 'wrong size'
						]
					]
				]);
				if ($validated) {
					$document_file = $this->request->getFile('document_file');
					$file_name = $document_file->getName();
					$document_file->move('uploads/official_documents/');
				}

				$license_name = $this->request->getPost('license_name', FILTER_SANITIZE_STRING);

				$expiry_date = $this->request->getPost('expiry_date', FILTER_SANITIZE_STRING);
				$license_number = $this->request->getPost('license_number', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));

				if ($validated) {
					$data = [
						'license_name'  => $license_name,

						'expiry_date'  => $expiry_date,
						'license_no'  => $license_number,
						'document_file'  => $file_name,
					];
				} else {
					$data = [
						'license_name'  => $license_name,

						'expiry_date'  => $expiry_date,
						'license_no'  => $license_number,
					];
				}
				$OfficialdocumentsModel = new OfficialdocumentsModel();
				$result = $OfficialdocumentsModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_official_document_updated_msg');
					// --- TRACKER ---
                    log_user_action('Update Official Document', 'ci_official_documents', $id, 'Memperbarui dokumen resmi: ' . $license_name);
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

				'document_sop' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]

			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"document_name" => $validation->getError('document_name'),

				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$document_name = $this->request->getPost('document_name', FILTER_SANITIZE_STRING);
				$document_sop  = $this->request->getPost('document_sop', FILTER_SANITIZE_STRING);
				$id            = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));

				// Cek apakah ada file baru diupload
				$document_file = $this->request->getFile('document_file');
				$data = [
					'document_name' => $document_name,
					'document_sop'  => $document_sop,
				];

				if ($document_file && $document_file->isValid() && !$document_file->hasMoved()) {
					$file_ext = strtolower($document_file->getExtension());
					$file_name = $document_file->getName();
					$document_file->move('uploads/system_documents/');
					$data['document_file'] = $file_name;

					// Kalau file .md, baca isinya dan simpan ke document_sop
					if (in_array($file_ext, ['md', 'markdown', 'txt'])) {
						$md_content = file_get_contents('uploads/system_documents/' . $file_name);
						if ($md_content !== false) {
							$data['document_sop'] = $md_content;
						}
					}
				}

				$DocumentsModel = new DocumentsModel();
				$result = $DocumentsModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_general_document_updated_msg');
					// --- TRACKER ---
                    log_user_action('Update Document', 'ci_documents', $id, 'Memperbarui dokumen umum: ' . $document_name);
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
	public function read_document()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();

		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}

		$id = $request->getGet('field_id');
		$document_id = udecode($id);

		$DocumentsModel = new DocumentsModel();
		$document = $DocumentsModel->where('document_id', $document_id)->first();

		// Tambahkan pengecekan jika dokumen tidak ditemukan
		if (!$document) {
			return $this->response->setJSON([
				'error' => 'Document not found',
				'csrf_hash' => csrf_hash()
			]);
		}

		$data = [
			'document' => $document,
			'field_id' => $id,
		];

		return view('erp/system_documents/dialog_document', $data);
	}
	// read record
	public function read_official_document()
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
			return view('erp/system_documents/dialog_official_documents', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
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
			$DocumentsModel = new DocumentsModel();
			$result = $DocumentsModel->where('document_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_general_document_deleted_msg');
				// --- TRACKER ---
                log_user_action('Delete Document', 'ci_documents', $id, 'Menghapus dokumen umum.');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
	// delete record
	public function delete_official_document()
	{

		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('_method') == 'DELETE') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');

			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$OfficialdocumentsModel = new OfficialdocumentsModel();
			$result = $OfficialdocumentsModel->where('document_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_official_document_deleted_msg');
				// --- TRACKER ---
                log_user_action('Delete Official Document', 'ci_official_documents', $id, 'Menghapus dokumen resmi.');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}
}


