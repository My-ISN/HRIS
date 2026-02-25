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

class Estimates extends BaseController
{

	//project_estimates
	public function project_estimates()
	{
		$SystemModel = new SystemModel();
		$UsersModel = new UsersModel();
		$EstimatesModel = new EstimatesModel();
		$UsersDetailsModel = new UsersDetailsModel();
		$EstimatesitemsModel = new EstimatesitemsModel();
		$StaffdetailsModel = new \App\Models\StaffdetailsModel();

		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');

		// Cek login
		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}

		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}

		if ($user_info['user_type'] != 'company' && !in_array('estimate2', staff_role_resource())) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}

		// Dapatkan data

		$completed_worklogs = $EstimatesitemsModel
			->join('ci_estimates est_user', 'est_user.estimate_id = ci_estimates_items.estimate_id')
			->where('est_user.client_id', $user_info['user_id'])
			->where('MONTH(est_user.estimate_date)', date('m'))
			->where('YEAR(est_user.estimate_date)', date('Y'))
			->countAllResults();



		$staff_detail = $StaffdetailsModel->where('user_id', $user_info['user_id'])->first();
		$target_worklogs = $staff_detail['worklog'] ?? 0;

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

		$data = [
			'title' => lang('Dashboard.xin_estimates') . ' | ' . $xin_system['application_name'],
			'xin_system' => $xin_system,
			'user_info' => $user_info,
			// 'get_invoices' => $estimates,
			// 'pager' => $pager,
			'completed_worklogs' => $completed_worklogs,
			'target_worklogs' => $target_worklogs,
		];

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
		//$SuperroleModel = new SuperroleModel();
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
			if (!in_array('estimate3', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Main.xin_create_new_estimate') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'create_estimates';
		$data['breadcrumbs'] = lang('Main.xin_create_new_estimate');

		$data['subview'] = view('erp/estimates/create_estimate', $data);
		return view('erp/layout/layout_main', $data); //page load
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
		$data['title'] = lang('Main.xin_edit_estimate') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'create_estimates';
		$data['breadcrumbs'] = lang('Main.xin_edit_estimate');

		$data['subview'] = view('erp/estimates/edit_estimate', $data);
		return view('erp/layout/layout_main', $data); //page load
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
				$estimate_date   = $this->request->getPost('estimate_date', FILTER_SANITIZE_STRING);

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
				$estimate_date   = $this->request->getPost('estimate_date', FILTER_SANITIZE_STRING);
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

				// Ambil info user yang login untuk menentukan company_id dan client_id
				$UsersModel = new \App\Models\UsersModel();
				$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				// Untuk update, client_id diisi dengan user id yang login (atau sesuai logika bisnis Anda)
				$client_id = $usession['sup_user_id'];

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
}
