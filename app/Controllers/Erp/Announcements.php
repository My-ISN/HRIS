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
use App\Controllers\MobileApi;

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\StaffdetailsModel;
use App\Models\MainModel;
use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\AnnouncementModel;
use App\Models\NotificationsModel;
use App\Models\Moduleattributes;
use App\Models\Moduleattributesval;
use App\Models\Moduleattributesvalsel;

class Announcements extends BaseController
{

	public function index()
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
			if (!in_array('news1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.left_announcements') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'announcements';
		$data['breadcrumbs'] = lang('Dashboard.left_announcements');

		$data['subview'] = view('erp/announcements/staff_announcements', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function announcement_view()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		$AnnouncementModel = new AnnouncementModel();
		$ifield_id = udecode($request->uri->getSegment(3));
		$isegment_val = $AnnouncementModel->where('announcement_id', $ifield_id)->first();
		if (!$isegment_val) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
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
			if (!in_array('news1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Main.xin_view_announcement') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'announcements';
		$data['breadcrumbs'] = lang('Main.xin_view_announcement');

		$data['subview'] = view('erp/announcements/staff_announcement_view', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	// get designations
	public function get_designations()
	{
		$request = \Config\Services::request();
		$session = \Config\Services::session();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$department_id = $request->getVar('department_id');
		$selected_designations = $request->getVar('selected_designations');
		$data['department_id'] = empty($department_id) ? [0] : $department_id;
		$data['selected_designations'] = $selected_designations;

		return view('erp/announcements/get_designations', $data);
	}
	// record list
	public function announcement_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$DepartmentModel = new DepartmentModel();
		$AnnouncementModel = new AnnouncementModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$get_data = $AnnouncementModel->where('company_id', $user_info['company_id'])->orderBy('announcement_id', 'ASC')->findAll();
		} else {
			$get_data = $AnnouncementModel->where('company_id', $usession['sup_user_id'])->orderBy('announcement_id', 'ASC')->findAll();
		}
		$data = array();
		$i = 1;
		foreach ($get_data as $r) {

			/* get Department info*/
			if ($r['department_id'] == '') {
				$ol = '--';
			} else {
				$ol = '';
				foreach (explode(',', $r['department_id']) as $uid) {
					$department = $DepartmentModel->where('department_id', $uid)->first();
					if ($department) {
						$ol .= $department['department_name'] . '<br>';
					} else {
						$ol .= '';
					}
				}
				$ol .= '';
			}
			/* get Designation info*/
			$DesignationModel = new \App\Models\DesignationModel();
			if ($r['designation_id'] == '') {
				$dl = '--';
			} else {
				$dl = '';
				foreach (explode(',', $r['designation_id']) as $des_id) {
					$designation = $DesignationModel->where('designation_id', $des_id)->first();
					if ($designation) {
						$dl .= $designation['designation_name'] . '<br>';
					} else {
						$dl .= '';
					}
				}
				$dl .= '';
			}
			if (in_array('news3', staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="' . uencode($r['announcement_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('news4', staff_role_resource()) || $user_info['user_type'] == 'company') { //delete
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['announcement_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '"><a href="' . site_url() . 'erp/announcement-view/' . uencode($r['announcement_id']) . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><span class="fa fa-arrow-circle-right"></span></button></a></span>';
			$start_date = set_date_format($r['start_date']);
			$end_date = set_date_format($r['end_date']);
			$ititle = $r['title'];
			$combhr = $view . $edit . $delete;
			$atitle = '
			' . $ititle . '
			<div class="overlay-edit">
				' . $combhr . '
			</div>';
			$data[] = array(
				$atitle,
				$ol,
				$dl,
				$start_date,
				$end_date
			);
			$i++;
		}
		$output = array(
			//"draw" => $draw,
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	// |||add record|||
	public function add_announcement()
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
				'title' => [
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
				'summary' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"title" => $validation->getError('title'),
					"start_date" => $validation->getError('start_date'),
					"end_date" => $validation->getError('end_date'),
					"summary" => $validation->getError('summary')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$title = $this->request->getPost('title', FILTER_SANITIZE_STRING);
				$start_date = $this->request->getPost('start_date', FILTER_SANITIZE_STRING);
				$end_date = $this->request->getPost('end_date', FILTER_SANITIZE_STRING);
				$summary = $this->request->getPost('summary', FILTER_SANITIZE_STRING);
				$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
				$dep_id = $this->request->getPost('department_id', FILTER_SANITIZE_STRING);
				$department_id = $dep_id ? implode(',', $dep_id) : '';

				$desg_id = $this->request->getPost('designation_id', FILTER_SANITIZE_STRING);
				$designation_id = $desg_id ? implode(',', $desg_id) : '';

				$UsersModel = new UsersModel();
				$Moduleattributes = new Moduleattributes();
				$Moduleattributesval = new Moduleattributesval();
				$Moduleattributesvalsel = new Moduleattributesvalsel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
					$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 6)->orderBy('custom_field_id', 'ASC')->countAllResults();
					$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 6)->orderBy('custom_field_id', 'ASC')->findAll();
				} else {
					$company_id = $usession['sup_user_id'];
					$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 6)->orderBy('custom_field_id', 'ASC')->countAllResults();
					$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 6)->orderBy('custom_field_id', 'ASC')->findAll();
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
					'company_id'  => $company_id,
					'department_id' => $department_id,
					'designation_id' => $designation_id,
					'title'  => $title,
					'start_date'  => $start_date,
					'end_date'  => $end_date,
					'published_by'  => $usession['sup_user_id'],
					'summary'  => $summary,
					'description'  => $description,
					'is_active'  => 1,
					'created_at' => date('Y-m-d H:i:s')
				];
				$AnnouncementModel = new AnnouncementModel();
				$result = $AnnouncementModel->insert($data);
				$module_id = $AnnouncementModel->insertID();
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					log_message('error', "Push Debug - Announcement Inserted ID: $module_id");

					log_message('debug', 'Announcement insert success, proceeding with ticket distribution.');

					// log_message('debug', 'Target users fetched: ' . count($target_users));

					$NotificationsModel = new NotificationsModel();
					$subject = 'New Announcement!';
					$notification_description = $usession['sup_username'] . ' has announced: "' . $summary . '"';

					// $company_id = $usession['sup_user_id']; // This overwrites the correct company_id above

					log_message('error', "Push Debug - Starting push for announcement: $title (ID: $module_id)");

					// Send Push Notifications
					try {
						$db = \Config\Database::connect();
						$builder = $db->table('ci_user_fcm_tokens t');
						$builder->select('t.fcm_token');
						$builder->join('ci_erp_users u', 't.user_id = u.user_id', 'inner');
						$builder->join('ci_erp_users_details ud', 't.user_id = ud.user_id', 'left');

						// Filter by company and active status
						$builder->where('u.company_id', $company_id);
						$builder->where('u.is_active', 1);

						// Filter by department if not "All"
						if (!empty($dep_id) && $dep_id != '0' && !(is_array($dep_id) && in_array('0', $dep_id))) {
							$builder->whereIn('ud.department_id', (array)$dep_id);
						}

						// Filter by designation if not "All"
						if (!empty($desg_id) && $desg_id != '0' && !(is_array($desg_id) && in_array('0', $desg_id))) {
							$builder->whereIn('ud.designation_id', (array)$desg_id);
						}

						$tokens_result = $builder->get()->getResultArray();
						$tokens = array_column($tokens_result, 'fcm_token');

						log_message('error', "Push Debug - Tokens found: " . count($tokens) . " for Dep IDs: " . (is_array($dep_id) ? implode(',', $dep_id) : $dep_id) . " and Desig IDs: " . (is_array($desg_id) ? implode(',', $desg_id) : $desg_id));

						if (!empty($tokens)) {
							$push_results = MobileApi::send_push(
								$tokens,
								$title,
								$summary,
								['announcement_id' => (string)$module_id]
							);
							log_message('error', "Push Debug - Results: " . json_encode($push_results));
						} else {
							log_message('error', "Push Debug - No tokens found targeting these filters.");
						}
					} catch (\Exception $e) {
						log_message('error', 'Push Send Error: ' . $e->getMessage());
					}

					try {
						// log_message('debug', "Processing user #{$index}: " . json_encode($target_user));

						$notification_code = generate_random_code();

						$notification_department_id = $department_id ?? NULL;


						$notificationData = [
							'company_id'            => $company_id,
							'subject'               => $subject,
							'notification_code'     => $notification_code,
							'department_id'         => $notification_department_id,
							'employee_id'           => NULL, // or NULL for all
							'notification_priority' => 1,
							'description'           => $notification_description,
							'notification_status'   => 1,
							'created_by'            => $usession['sup_user_id'],
							'created_at'            => date('Y-m-d H:i:s')
						];

						$NotificationsModel->insert($notificationData);
						$notification_id = $NotificationsModel->insertID();

						log_message('debug', "Notification inserted. ID: {$notification_id}");

						// $data3 = [
						// 	'company_id' => $company_id,
						// 	'ticket_id' => $ticket_id,
						// 	'sent_by'   => 2,
						// 	'assign_to' => $target_user['user_id'],
						// 	'reply_text' => $ticket_description,
						// 	'created_at' => date('Y-m-d H:i:s')
						// ];

						// $TicketreplyModel = new TicketreplyModel();
						// $TicketreplyModel->insert($data3);

						log_message('debug', "Reply inserted for notification ID: {$notification_id}");
					} catch (\Throwable $e) {
						log_message('error', 'Notification creation failed: ' . $e->getMessage());
					}


					if ($count_module_attributes > 0) {
						foreach ($module_attributes as $mattribute) {
							if ($this->request->getPost($mattribute['attribute']) == '') {
								$file_val = '';
							} else {
								$file_val = $this->request->getPost($mattribute['attribute']);
							}
							$iattr_data = array(
								'company_id' => $company_id,
								'user_id' => $module_id,
								'module_attributes_id' => $mattribute['custom_field_id'],
								'attribute_value' => $file_val,
								'created_at' => date('Y-m-d h:i:s')
							);
							$Moduleattributesval->insert($iattr_data);
						}
					}
					$Return['result'] = lang('Success.ci_news_added_msg');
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
	public function update_announcement()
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
				'title' => [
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
				'summary' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"title" => $validation->getError('title'),
					"start_date" => $validation->getError('start_date'),
					"end_date" => $validation->getError('end_date'),
					"summary" => $validation->getError('summary')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$title = $this->request->getPost('title', FILTER_SANITIZE_STRING);
				$start_date = $this->request->getPost('start_date', FILTER_SANITIZE_STRING);
				$end_date = $this->request->getPost('end_date', FILTER_SANITIZE_STRING);
				$summary = $this->request->getPost('summary', FILTER_SANITIZE_STRING);
				$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
				$dep_id = $this->request->getPost('department_id', FILTER_SANITIZE_STRING);
				$department_id = $dep_id ? implode(',', $dep_id) : '';

				$desg_id = $this->request->getPost('designation_id', FILTER_SANITIZE_STRING);
				$designation_id = $desg_id ? implode(',', $desg_id) : '';
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$MainModel = new MainModel();
				$UsersModel = new UsersModel();
				$Moduleattributes = new Moduleattributes();
				$Moduleattributesval = new Moduleattributesval();
				$Moduleattributesvalsel = new Moduleattributesvalsel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
					$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 6)->orderBy('custom_field_id', 'ASC')->countAllResults();
					$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 6)->orderBy('custom_field_id', 'ASC')->findAll();
				} else {
					$company_id = $usession['sup_user_id'];
					$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 6)->orderBy('custom_field_id', 'ASC')->countAllResults();
					$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 6)->orderBy('custom_field_id', 'ASC')->findAll();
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
					'department_id' => $department_id,
					'designation_id' => $designation_id,
					'title'  => $title,
					'start_date'  => $start_date,
					'end_date'  => $end_date,
					'summary'  => $summary,
					'description'  => $description,
					'is_active'  => 1
				];
				$AnnouncementModel = new AnnouncementModel();
				$result = $AnnouncementModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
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
					$Return['result'] = lang('Success.ci_news_updated_msg');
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
	public function read_announcement()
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
			return view('erp/announcements/dialog_announcement', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// delete record
	public function delete_announcement()
	{

		if ($this->request->getPost('type') == 'delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$AnnouncementModel = new AnnouncementModel();
			$result = $AnnouncementModel->where('announcement_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_news_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}

	public function check_unseen()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Not logged in']);
		}

		$UsersModel = new \App\Models\UsersModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		if ($user_info['user_type'] != 'staff') {
			return $this->response->setJSON(['status' => 'success', 'data' => null]);
		}

		$StaffdetailsModel = new \App\Models\StaffdetailsModel();
		$employee_detail = $StaffdetailsModel->where('user_id', $usession['sup_user_id'])->first();

		if (!$employee_detail || empty($employee_detail['designation_id'])) {
			return $this->response->setJSON(['status' => 'success', 'data' => null]);
		}

		$designation_id = $employee_detail['designation_id'];

		$AnnouncementModel = new \App\Models\AnnouncementModel();
		$AnnouncementSeenModel = new \App\Models\AnnouncementSeenModel();

		// Find active announcements
		$active_announcements = $AnnouncementModel->where('company_id', $user_info['company_id'])
			->where('is_active', 1)
			->orderBy('announcement_id', 'DESC')
			->findAll();

		$unseen_announcement = null;

		foreach ($active_announcements as $announcement) {
			$announcement_designations = explode(',', $announcement['designation_id']);
			if (in_array($designation_id, $announcement_designations)) {
				// Check if seen
				$is_seen = $AnnouncementSeenModel->where('announcement_id', $announcement['announcement_id'])
					->where('user_id', $usession['sup_user_id'])
					->first();
				if (!$is_seen) {
					$unseen_announcement = $announcement;
					break;
				}
			}
		}

		if ($unseen_announcement) {
			return $this->response->setJSON(['status' => 'success', 'data' => $unseen_announcement]);
		}

		return $this->response->setJSON(['status' => 'success', 'data' => null]);
	}

	public function mark_seen()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['status' => 'error']);
		}

		$announcement_id = $request->getVar('announcement_id');
		if (!$announcement_id) {
			return $this->response->setJSON(['status' => 'error']);
		}

		$AnnouncementSeenModel = new \App\Models\AnnouncementSeenModel();
		$exists = $AnnouncementSeenModel->where('announcement_id', $announcement_id)
			->where('user_id', $usession['sup_user_id'])
			->first();

		if (!$exists) {
			$AnnouncementSeenModel->insert([
				'announcement_id' => $announcement_id,
				'user_id' => $usession['sup_user_id']
			]);
		}

		return $this->response->setJSON(['status' => 'success']);
	}
}
