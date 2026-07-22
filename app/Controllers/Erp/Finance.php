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
 * @copyright  Copyright  timehrm.com All Rights Reserved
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
use App\Models\PayeesModel;
use App\Models\AccountsModel;
use App\Models\ConstantsModel;
use App\Models\TransactionsModel;

class Finance extends BaseController
{

	public function bank_cash()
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
			if (!in_array('accounts1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Finance.xin_accounts') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'finance_accounts';
		$data['breadcrumbs'] = lang('Finance.xin_accounts');

		$data['subview'] = view('erp/finance/finance_accounts', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function deposit()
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
			if (!in_array('deposit1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_acc_deposit') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'finance_deposit';
		$data['breadcrumbs'] = lang('Dashboard.xin_acc_deposit');

		$data['subview'] = view('erp/finance/finance_deposit', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function account_ledger()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();

		$AccountsModel = new AccountsModel();
		$ifield_id = udecode($request->uri->getSegment(3));
		
		// Mobile Token Authentication
		$token = $request->getGet('token');
		$secret = 'myisn_mobile_transaction_secret_2024';
		$expected_token = md5($ifield_id . $secret);
		$is_token_valid = ($token === $expected_token);

		$isegment_val = $AccountsModel->where('account_id', $ifield_id)->first();
		if (!$isegment_val) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}

		// Bypass session check if token is valid
		if ($is_token_valid) {
			// Auto-login minimal session for mobile view
			// Find a user for this company
			$UsersModel = new UsersModel();
			$company_user = $UsersModel->where('company_id', $isegment_val['company_id'])
									   ->where('user_type', 'company')
									   ->first();
			
			if (!$company_user) {
				$company_user = $UsersModel->where('company_id', $isegment_val['company_id'])
										   ->where('user_type', 'staff')
										   ->first();
			}

			if (!$company_user) {
				$company_user = $UsersModel->where('company_id', $isegment_val['company_id'])->first();
			}
			
			if ($company_user) {
				$session->set('sup_username', [
					'sup_user_id'   => $company_user['user_id'],
					'sup_username'  => $company_user['username'],
					'sup_user_type' => $company_user['user_type']
				]);
			}
		} else {
			// Original session check
			if (!$session->has('sup_username')) {
				$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
				return redirect()->to(site_url('erp/login'));
			}

			$usession = $session->get('sup_username');
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

			if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
			if ($user_info['user_type'] != 'company') {
				if (!in_array('deposit1', staff_role_resource())) {
					$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
					return redirect()->to(site_url('erp/desk'));
				}
			}
		}

		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Main.xin_account_ledger') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'finance_deposit';
		$data['breadcrumbs'] = lang('Main.xin_account_ledger');

		$data['subview'] = view('erp/finance/finance_account_ledger', $data);
		return view('erp/layout/pre_layout_main', $data); //page load
	}
	public function transaction_details()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		$TransactionsModel = new TransactionsModel();
		$ifield_id = udecode($request->uri->getSegment(3));
		
		// Mobile Token Authentication
		$token = $request->getGet('token');
		$secret = 'myisn_mobile_transaction_secret_2024';
		$expected_token = md5($ifield_id . $secret);
		$is_token_valid = ($token === $expected_token);

		$isegment_val = $TransactionsModel->where('transaction_id', $ifield_id)->first();
		if (!$isegment_val) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}

		// Bypass session check if token is valid
		if ($is_token_valid) {
			// Auto-login minimal session for mobile view
			// Find a user for this transaction's company
			$UsersModel = new UsersModel();
			// Priority 1: User type 'company' (admin)
			$company_user = $UsersModel->where('company_id', $isegment_val['company_id'])
									   ->where('user_type', 'company')
									   ->first();
			
			// Priority 2: Any staff user from the same company if no company-type user found
			if (!$company_user) {
				$company_user = $UsersModel->where('company_id', $isegment_val['company_id'])
										   ->where('user_type', 'staff')
										   ->first();
			}

			// Priority 3: Any user at all for the company
			if (!$company_user) {
				$company_user = $UsersModel->where('company_id', $isegment_val['company_id'])->first();
			}
			
			if ($company_user) {
				$session->set('sup_username', [
					'sup_user_id'   => $company_user['user_id'],
					'sup_username'  => $company_user['username'],
					'sup_user_type' => $company_user['user_type']
				]);
			}
		} else {
			// Original session check
			if (!$session->has('sup_username')) {
				$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
				return redirect()->to(site_url('erp/login'));
			}

			$usession = $session->get('sup_username');
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

			if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
			if ($user_info['user_type'] != 'company') {
				if (!in_array('deposit1', staff_role_resource())) {
					$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
					return redirect()->to(site_url('erp/desk'));
				}
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Main.xin_transaction_details') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'finance_deposit';
		$data['breadcrumbs'] = lang('Main.xin_transaction_details');

		$data['subview'] = view('erp/finance/finance_transaction_details', $data);
		return view('erp/layout/pre_layout_main', $data); //page load
	}
	public function expense()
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
			if (!in_array('expense1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_acc_expense') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'finance_expense';
		$data['breadcrumbs'] = lang('Dashboard.xin_acc_expense');

		$data['subview'] = view('erp/finance/finance_expense', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function transfer()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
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
		$data['title'] = lang('Employees.xin_employee_details') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'employee_details';
		$data['breadcrumbs'] = lang('Employees.xin_employee_details');

		$data['subview'] = view('erp/finance/finance_transfer', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function transactions()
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
			if (!in_array('transaction1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_acc_transactions') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'finance_transactions';
		$data['breadcrumbs'] = lang('Dashboard.xin_acc_transactions');

		$data['subview'] = view('erp/finance/finance_transactions', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	// record list
	public function accounts_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$AccountsModel = new AccountsModel();
		$xin_system = erp_company_settings();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$get_data = $AccountsModel->where('company_id', $user_info['company_id'])->orderBy('account_id', 'ASC')->findAll();
		} else {
			$get_data = $AccountsModel->where('company_id', $usession['sup_user_id'])->orderBy('account_id', 'ASC')->findAll();
		}
		$data = array();

		foreach ($get_data as $r) {

			if (in_array('accounts3', staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="' . uencode($r['account_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('accounts4', staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['account_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			// account ledger
			if (in_array('accounts3', staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$ledger = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '"><a href="' . site_url('erp/account-ledger') . '/' . uencode($r['account_id']) . '" target="_blank"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-arrow-right"></i></button></a></span>';
			} else {
				$ledger = $r['account_name'];
			}
			$account_balance = number_to_currency($r['account_balance'], $xin_system['default_currency'], null, 0);
			$created_at = set_date_format($r['created_at']);
			//$account_name = $ledger;
			$combhr = $ledger . $edit . $delete;
			if (in_array('accounts3', staff_role_resource()) || in_array('accounts4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$iaccount_name = '
				' . $r['account_name'] . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>';
			} else {
				$iaccount_name = $r['account_name'];
			}

			$data[] = array(
				$iaccount_name,
				$r['account_number'],
				$account_balance,
				$r['bank_branch']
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
	public function deposit_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TransactionsModel = new TransactionsModel();
		$AccountsModel = new AccountsModel();
		$PayeesModel = new PayeesModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$xin_system = erp_company_settings();
		$category_id = $this->request->getGet('category_id');
		
		$query = $TransactionsModel->where('transaction_type', 'income');
		if ($user_info['user_type'] == 'staff') {
			$query->where('company_id', $user_info['company_id']);
		} else {
			$query->where('company_id', $usession['sup_user_id']);
		}
		
		if (!empty($category_id)) {
			$query->where('entity_category_id', $category_id);
		}
		
		$get_data = $query->orderBy('transaction_id', 'DESC')->findAll();
		$data = array();

		foreach ($get_data as $r) {

			if (in_array('deposit3', staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="' . uencode($r['transaction_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('deposit4', staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['transaction_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			$iaccounts = $AccountsModel->where('account_id', $r['account_id'])->first();
			if ($iaccounts) {
				$account_name = $iaccounts['account_name'];
			} else {
				$account_name = '';
			}
			$f_entity = $UsersModel->where('user_id', $r['entity_id'])->first();
			if ($f_entity) {
				$payer_name = $f_entity['first_name'] . ' ' . $f_entity['last_name'];
			} else {
				$payer_name = '';
			}

			$amount = number_to_currency($r['amount'], $xin_system['default_currency'], null, 0);
			$zakat_value = number_to_currency($r['zakat_penghasilan'], $xin_system['default_currency'], null, 0);
			$category_info = $ConstantsModel->where('constants_id', $r['entity_category_id'])->where('type', 'income_type')->first();
			if ($category_info) {
				$category_name = $category_info['category_name'];
			} else {
				$category_name = '';
			}
			$payment_method = $ConstantsModel->where('constants_id', $r['payment_method_id'])->where('type', 'payment_method')->first();
			if ($payment_method) {
				$ipayment_method = $payment_method['category_name'];
			} else {
				$ipayment_method = '';
			}

			$transaction_date = set_date_format($r['transaction_date']);
			$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '"><a href="' . site_url('erp/transaction-details') . '/' . uencode($r['transaction_id']) . '" target="_blank"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-arrow-right"></i></button></a></span>';
			$combhr = $view . $edit . $delete;
			$iaccount_name = '
			' . $account_name . '
			<div class="overlay-edit">
				' . $combhr . '
			</div>';
			$data[] = array(
				$iaccount_name,
				$payer_name,
				$amount,
				$r['description'],
				$category_name,
				$transaction_date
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
	public function expense_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TransactionsModel = new TransactionsModel();
		$AccountsModel = new AccountsModel();
		$PayeesModel = new PayeesModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$xin_system = erp_company_settings();
		if ($user_info['user_type'] == 'staff') {
			$get_data = $TransactionsModel->where('company_id', $user_info['company_id'])->where('transaction_type', 'expense')->orderBy('transaction_id', 'DESC')->findAll();
		} else {
			$get_data = $TransactionsModel->where('company_id', $usession['sup_user_id'])->where('transaction_type', 'expense')->orderBy('transaction_id', 'DESC')->findAll();
		}
		$data = array();

		foreach ($get_data as $r) {

			if (in_array('expense3', staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="' . uencode($r['transaction_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('expense4', staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['transaction_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			$iaccounts = $AccountsModel->where('account_id', $r['account_id'])->first();
			if ($iaccounts) {
				$account_name = $iaccounts['account_name'];
			} else {
				$account_name = '';
			}
			//$f_entity = $PayeesModel->where('entity_id', $r['entity_id'])->where('type', 'payee')->first();
			$f_entity = $UsersModel->where('user_id', $r['entity_id'])->first();
			if ($f_entity) {
				$payer_name = $f_entity['first_name'] . ' ' . $f_entity['last_name'];
			} else {
				$payer_name = '';
			}
			$amount = number_to_currency($r['amount'], $xin_system['default_currency'], null, 0);
			$category_info = $ConstantsModel->where('constants_id', $r['entity_category_id'])->where('type', 'expense_type')->first();
			if ($category_info) {
				$category_name = $category_info['category_name'];
			} else {
				$category_name = '';
			}
			$payment_method = $ConstantsModel->where('constants_id', $r['payment_method_id'])->where('type', 'payment_method')->first();
			if ($payment_method) {
				$ipayment_method = $payment_method['category_name'];
			} else {
				$ipayment_method = '';
			}

			$transaction_date = set_date_format($r['transaction_date']);
			$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '"><a href="' . site_url('erp/transaction-details') . '/' . uencode($r['transaction_id']) . '" target="_blank"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-arrow-right"></i></button></a></span>';
			$combhr = $view . $edit . $delete;
			$iaccount_name = '
			' . (($iaccounts != null) ? $iaccounts['account_name'] : '--') . '
			<div class="overlay-edit">
				' . $combhr . '
			</div>';

			$data[] = array(
				$iaccount_name,
				// $payer_name,
				$amount,
				$category_name,
				$ipayment_method,
				$transaction_date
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
	public function transaction_list()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TransactionsModel = new TransactionsModel();
		$AccountsModel = new AccountsModel();
		$PayeesModel = new PayeesModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$xin_system = erp_company_settings();

		if ($user_info['user_type'] == 'staff') {
			$get_data = $TransactionsModel->where('company_id', $user_info['company_id'])->orderBy('transaction_id', 'ASC')->findAll();
		} else {
			$get_data = $TransactionsModel->where('company_id', $usession['sup_user_id'])->orderBy('transaction_id', 'ASC')->findAll();
		}
		$data = array();

		foreach ($get_data as $r) {
			$iaccounts = $AccountsModel->where('account_id', $r['account_id'])->first();
			if ($iaccounts) {
				$account_name = $iaccounts['account_name'];
			} else {
				$account_name = '--';
			}
			$amount = number_to_currency($r['amount'], $xin_system['default_currency'], null, 0);
			$payment_method = $ConstantsModel->where('constants_id', $r['payment_method_id'])->where('type', 'payment_method')->first();
			if ($payment_method) {
				$ipayment_method = $payment_method['category_name'];
			} else {
				$ipayment_method = '';
			}
			$transaction_date = set_date_format($r['transaction_date']);
			// Tampilkan jenis transaksi: credit atau debit
			$cr_dr = $r['dr_cr'] == "cr" ? lang('Finance.xin_credit') : lang('Finance.xin_debit');

			// Tombol view
			$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '">
						<a href="' . site_url('erp/transaction-details') . '/' . uencode($r['transaction_id']) . '" target="_blank">
							<button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light">
								<i class="feather icon-arrow-right"></i>
							</button>
						</a>
					 </span>';

			$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '">
					 <button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" 
							 data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['transaction_id']) . '">
						 <i class="feather icon-trash-2"></i>
					 </button>
				   </span>';
			// Kombinasikan tombol view dan delete
			$combhr = $view . $delete;
			$iaccount_name = '
				' . $account_name . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>';
			$data[] = array(
				$iaccount_name,
				$transaction_date,
				$cr_dr,
				$ipayment_method,
				$amount,
				// $r['reference']
			);
		}
		$output = array(
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	// |||add record|||
	public function add_account()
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
				'account_name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'account_balance' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'account_number' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"account_name"    => $validation->getError('account_name'),
					"account_balance" => $validation->getError('account_balance'),
					"account_number"  => $validation->getError('account_number'),
					"nama_rekening"   => $validation->getError('nama_rekening'),
					"nomor_kartu"     => $validation->getError('nomor_kartu'),
					"nomor_rekening"  => $validation->getError('nomor_rekening'),
					"bank"            => $validation->getError('bank')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$account_name = $this->request->getPost('account_name', FILTER_SANITIZE_STRING);
				$account_balance = $this->request->getPost('account_balance', FILTER_SANITIZE_STRING);
				$account_number = $this->request->getPost('account_number', FILTER_SANITIZE_STRING);
				$branch_code = $this->request->getPost('branch_code', FILTER_SANITIZE_STRING);
				$bank_branch = $this->request->getPost('bank_branch', FILTER_SANITIZE_STRING);
				$nama_rekening = $this->request->getPost('nama_rekening', FILTER_SANITIZE_STRING);
				$nomor_kartu = $this->request->getPost('nomor_kartu', FILTER_SANITIZE_STRING);
				$nomor_rekening = $this->request->getPost('nomor_rekening', FILTER_SANITIZE_STRING);
				$bank  = $this->request->getPost('bank', FILTER_SANITIZE_STRING);
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'account_name' => $account_name,
					'account_balance'  => $account_balance,
					'account_opening_balance' => $account_balance,
					'account_number'  => $account_number,
					'branch_code' => $branch_code,
					'bank_branch'  => $bank_branch,
					'nama_rekening' => $nama_rekening,
					'nomor_kartu' => $nomor_kartu,
					'nomor_rekening' => $nomor_rekening,
					'bank' => $bank,
					'created_at' => date('d-m-Y h:i:s')
				];
				$AccountsModel = new AccountsModel();
				$result = $AccountsModel->insert($data);
				$insert_id = $AccountsModel->insertID(); // get the ID for tracker	
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_finance_account_added_msg');

					// --- TRACKER ADDED HERE ---
					log_user_action('Add Account', 'ci_finance_accounts', $insert_id, 'Membuat akun keuangan baru: ' . $account_name);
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
	public function add_deposit()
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
				'account_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_account_field_error')
					]
				],
				'amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'zakat_penghasilan' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'deposit_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'category_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_category_field_error')
					]
				],
				'payer_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_payer_field_error')
					]
				],
				'payment_method' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'attachment' => [
					'rules'  => 'permit_empty|mime_in[attachment,image/jpg,image/jpeg,image/gif,image/png]|max_size[attachment,3072]',
					'errors' => [
						'uploaded' => lang('Main.xin_error_field_text'),
						'mime_in' => 'wrong size'
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"account_id" => $validation->getError('account_id'),
					"amount" => $validation->getError('amount'),
					"zakat_penghasilan" => $validation->getError('zakat_penghasilan'),
					"deposit_date" => $validation->getError('deposit_date'),
					"category_id" => $validation->getError('category_id'),
					"payer_id" => $validation->getError('payer_id'),
					"payment_method" => $validation->getError('payment_method'),
					"attachment" => $validation->getError('attachment')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						// $this->output($Return);
						return $this->response->setJSON($Return);
					}
				}
			} else {
				// upload file
				$file_name = null;
				if ($this->request->getFile('attachment')->isValid()) {
					$attachment = $this->request->getFile('attachment');
					$file_name = $attachment->getName();
					$attachment->move('uploads/transactions/');
				}

				$account_id = $this->request->getPost('account_id', FILTER_SANITIZE_STRING);
				$amount = $this->request->getPost('amount', FILTER_SANITIZE_STRING);
				$zakat = $this->request->getPost('zakat_penghasilan', FILTER_SANITIZE_NUMBER_INT) ?? 0;
				$deposit_date = $this->request->getPost('deposit_date', FILTER_SANITIZE_STRING);
				$category_id = $this->request->getPost('category_id', FILTER_SANITIZE_STRING);
				$payer_id = $this->request->getPost('payer_id', FILTER_SANITIZE_STRING);
				$payment_method = $this->request->getPost('payment_method', FILTER_SANITIZE_STRING);
				$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
				$reference = $this->request->getPost('reference', FILTER_SANITIZE_STRING);

				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}

				$data = [
					'company_id' => $company_id,
					'staff_id' => $usession['sup_user_id'],
					'account_id'  => $account_id,
					'transaction_date'  => $deposit_date,
					'transaction_type'  => 'income',
					'entity_id'  => $payer_id,
					'entity_type'  => 'payer',
					'entity_category_id'  => $category_id,
					'description'  => $description,
					'amount' => $amount,
					'zakat_penghasilan' => $zakat,
					'dr_cr'  => 'cr',
					'payment_method_id' => $payment_method,
					'reference' => $reference,
					'attachment_file' => $file_name,
					'created_at' => date('Y-m-d H:i:s')
				];
				$TransactionsModel = new TransactionsModel();
				$result = $TransactionsModel->insert($data);
				$trans_id = $TransactionsModel->insertID();

				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					// Update saldo akun setelah transaksi deposit berhasil
					$AccountsModel = new AccountsModel();
					$update = $AccountsModel->addDeposit($company_id, $account_id, $amount);
					if (!$update) {
						$Return['error'] = 'Gagal mengupdate saldo akun.';
					} else {
						$Return['result'] = lang('Success.ci_finance_deposit_added_msg');

						// --- TRACKER ADDED HERE ---
						log_user_action('Add Deposit', 'ci_finance_transactions', $trans_id, 'Menambahkan pemasukan/deposit sebesar: ' . $amount);

						$session->setFlashdata('success_message', lang('Success.ci_finance_deposit_added_msg'));
						$Return['redirect'] = site_url('erp/deposit'); // Tambahkan ini
					}
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				// $this->output($Return);
				return $this->response->setJSON($Return);
				exit;
			}
		}
	}

	// Untuk mendapatkan total zakat
	public function get_total_zakat()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		$UsersModel = new UsersModel();
		$TransactionsModel = new TransactionsModel();

		try {
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$company_id = ($user_info['user_type'] == 'staff')
				? $user_info['company_id']
				: $usession['sup_user_id'];

			$total_zakat = $TransactionsModel->getTotalZakat($company_id);

			return $this->response->setJSON([
				'total_zakat' => $total_zakat,
				'csrf_hash' => csrf_hash()
			]);
		} catch (\Exception $e) {
			return $this->response->setJSON([
				'total_zakat' => 0,
				'csrf_hash' => csrf_hash()
			]);
		}
	}

	// Untuk mereset total zakat (kurangi dengan nilai input)
	public function reset_zakat()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');

		// Validasi session
		if (!$session->has('sup_username')) {
			return $this->response->setJSON([
				'success' => false,
				'message' => 'Session expired',
				'csrf_hash' => csrf_hash()
			]);
		}

		// Validasi input
		$reset_amount = $this->request->getPost('reset_amount');
		$reset_amount = (float)str_replace('.', '', $reset_amount);

		if ($reset_amount <= 0) {
			return $this->response->setJSON([
				'success' => false,
				'message' => 'Jumlah reset tidak valid',
				'csrf_hash' => csrf_hash()
			]);
		}

		try {
			$UsersModel = new UsersModel();
			$ZakatResetsModel = new \App\Models\ZakatResetsModel();

			// Dapatkan company_id
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$company_id = ($user_info['user_type'] == 'staff')
				? $user_info['company_id']
				: $usession['sup_user_id'];

			// Dapatkan total zakat saat ini
			$TransactionsModel = new TransactionsModel();
			$currentZakat = $TransactionsModel->getTotalZakat($company_id);

			// Validasi jumlah reset
			if ($reset_amount > $currentZakat) {
				return $this->response->setJSON([
					'success' => false,
					'message' => 'Jumlah reset melebihi total zakat',
					'csrf_hash' => csrf_hash()
				]);
			}

			// Simpan ke database
			$ZakatResetsModel->insert([
				'company_id' => $company_id,
				'reset_amount' => $reset_amount,
				'reset_date' => date('Y-m-d H:i:s')
			]);

			return $this->response->setJSON([
				'success' => true,
				'message' => 'Zakat berhasil direset',
				'csrf_hash' => csrf_hash()
			]);
		} catch (\Exception $e) {
			log_message('error', '[Finance] Reset zakat error: ' . $e->getMessage());
			return $this->response->setJSON([
				'success' => false,
				'message' => 'Terjadi kesalahan sistem',
				'csrf_hash' => csrf_hash()
			]);
		}
	}

	// |||add record|||
	public function add_expense()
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
				'account_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_account_field_error')
					]
				],
				'amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'deposit_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_date_field_error')
					]
				],
				'category_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_category_field_error')
					]
				],
				'payer_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_payee_field_error')
					]
				],
				'payment_method' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'attachment' => [
					'rules'  => 'permit_empty|mime_in[attachment,image/jpg,image/jpeg,image/gif,image/png]|max_size[attachment,3072]',
					'errors' => [
						'uploaded' => lang('Main.xin_error_field_text'),
						'mime_in' => 'wrong size'
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"account_id" => $validation->getError('account_id'),
					"amount" => $validation->getError('amount'),
					"deposit_date" => $validation->getError('deposit_date'),
					"category_id" => $validation->getError('category_id'),
					"payer_id" => $validation->getError('payer_id'),
					"payment_method" => $validation->getError('payment_method'),
					"attachment" => $validation->getError('attachment')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				// upload file
				$file_name = null;
				if ($this->request->getFile('attachment')->isValid()) {
					$attachment = $this->request->getFile('attachment');
					$file_name = $attachment->getName();
					$attachment->move('uploads/transactions/');
				}

				$account_id = $this->request->getPost('account_id', FILTER_SANITIZE_STRING);
				$amount = $this->request->getPost('amount', FILTER_SANITIZE_STRING);
				$deposit_date = $this->request->getPost('deposit_date', FILTER_SANITIZE_STRING);
				$category_id = $this->request->getPost('category_id', FILTER_SANITIZE_STRING);
				$payer_id = $this->request->getPost('payer_id', FILTER_SANITIZE_STRING);
				$payment_method = $this->request->getPost('payment_method', FILTER_SANITIZE_STRING);
				$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
				$reference = $this->request->getPost('reference', FILTER_SANITIZE_STRING);

				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}

				$data = [
					'company_id' => $company_id,
					'staff_id' => $usession['sup_user_id'],
					'account_id'  => $account_id,
					'transaction_date'  => $deposit_date,
					'transaction_type'  => 'expense',
					'entity_id'  => $payer_id,
					'entity_type'  => 'payee',
					'entity_category_id'  => $category_id,
					'description'  => $description,
					'amount'  => $amount,
					'dr_cr'  => 'dr',
					'payment_method_id' => $payment_method,
					'reference' => $reference,
					'attachment_file' => $file_name,
					'created_at' => date('d-m-Y h:i:s')
				];
				$TransactionsModel = new TransactionsModel();
				$result = $TransactionsModel->insert($data);
				$trans_id = $TransactionsModel->insertID();

				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					// Update saldo akun setelah transaksi expense berhasil
					$AccountsModel = new AccountsModel();
					$update = $AccountsModel->addExpense($company_id, $account_id, $amount);
					if (!$update) {
						$Return['error'] = 'Gagal mengupdate saldo akun.';
					} else {
						$Return['result'] = lang('Success.ci_finance_expense_added_msg');

						// --- TRACKER ADDED HERE ---
						log_user_action('Add Expense', 'ci_finance_transactions', $trans_id, 'Menambahkan pengeluaran sebesar: ' . $amount);
					}
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$this->output($Return);
				exit;
			}
		}
	}
	// |||edit record|||
	public function update_deposit()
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
				'account_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_account_field_error')
					]
				],
				'amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'deposit_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'category_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_category_field_error')
					]
				],
				'payer_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_payer_field_error')
					]
				],
				'payment_method' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"account_id" => $validation->getError('account_id'),
					"amount" => $validation->getError('amount'),
					"deposit_date" => $validation->getError('deposit_date'),
					"category_id" => $validation->getError('category_id'),
					"payer_id" => $validation->getError('payer_id'),
					"payment_method" => $validation->getError('payment_method')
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
					'attachment' => [
						'rules'  => 'uploaded[attachment]|mime_in[attachment,image/jpg,image/jpeg,image/gif,image/png]|max_size[attachment,3072]',
						'errors' => [
							'uploaded' => lang('Main.xin_error_field_text'),
							'mime_in' => 'wrong size'
						]
					]
				]);
				if ($validated) {
					$attachment = $this->request->getFile('attachment');
					$file_name = $attachment->getName();
					$attachment->move('uploads/transactions/');
				}

				$account_id = $this->request->getPost('account_id', FILTER_SANITIZE_STRING);
				$amount = $this->request->getPost('amount', FILTER_SANITIZE_STRING);
				$deposit_date = $this->request->getPost('deposit_date', FILTER_SANITIZE_STRING);
				$category_id = $this->request->getPost('category_id', FILTER_SANITIZE_STRING);
				$payer_id = $this->request->getPost('payer_id', FILTER_SANITIZE_STRING);
				$payment_method = $this->request->getPost('payment_method', FILTER_SANITIZE_STRING);
				$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
				$reference = $this->request->getPost('reference', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));

				if ($validated) {
					$data = [
						'account_id'  => $account_id,
						'transaction_date'  => $deposit_date,
						'entity_id'  => $payer_id,
						'entity_category_id'  => $category_id,
						'description'  => $description,
						'amount'  => $amount,
						'payment_method_id' => $payment_method,
						'reference' => $reference,
						'attachment_file' => $file_name
					];
				} else {
					$data = [
						'account_id'  => $account_id,
						'transaction_date'  => $deposit_date,
						'entity_id'  => $payer_id,
						'entity_category_id'  => $category_id,
						'description'  => $description,
						'amount'  => $amount,
						'payment_method_id' => $payment_method,
						'reference' => $reference
					];
				}

				$TransactionsModel = new TransactionsModel();
				$result = $TransactionsModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_finance_deposit_updated_msg');

					// --- TRACKER ADDED HERE ---
					log_user_action('Update Deposit', 'ci_finance_transactions', $id, 'Memperbarui data pemasukan/deposit.');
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
	public function update_expense()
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
				'account_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_account_field_error')
					]
				],
				'amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'deposit_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_date_field_error')
					]
				],
				'category_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_category_field_error')
					]
				],
				'payer_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_payee_field_error')
					]
				],
				'payment_method' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"account_id" => $validation->getError('account_id'),
					"amount" => $validation->getError('amount'),
					"deposit_date" => $validation->getError('deposit_date'),
					"category_id" => $validation->getError('category_id'),
					"payer_id" => $validation->getError('payer_id'),
					"payment_method" => $validation->getError('payment_method')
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
					'attachment' => [
						'rules'  => 'uploaded[attachment]|mime_in[attachment,image/jpg,image/jpeg,image/gif,image/png]|max_size[attachment,3072]',
						'errors' => [
							'uploaded' => lang('Main.xin_error_field_text'),
							'mime_in' => 'wrong size'
						]
					]
				]);
				if ($validated) {
					$attachment = $this->request->getFile('attachment');
					$file_name = $attachment->getName();
					$attachment->move('uploads/transactions/');
				}

				$account_id = $this->request->getPost('account_id', FILTER_SANITIZE_STRING);
				$amount = $this->request->getPost('amount', FILTER_SANITIZE_STRING);
				$deposit_date = $this->request->getPost('deposit_date', FILTER_SANITIZE_STRING);
				$category_id = $this->request->getPost('category_id', FILTER_SANITIZE_STRING);
				$payer_id = $this->request->getPost('payer_id', FILTER_SANITIZE_STRING);
				$payment_method = $this->request->getPost('payment_method', FILTER_SANITIZE_STRING);
				$description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
				$reference = $this->request->getPost('reference', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));

				if ($validated) {
					$data = [
						'account_id'  => $account_id,
						'transaction_date'  => $deposit_date,
						'entity_id'  => $payer_id,
						'entity_category_id'  => $category_id,
						'description'  => $description,
						'amount'  => $amount,
						'payment_method_id' => $payment_method,
						'reference' => $reference,
						'attachment_file' => $file_name
					];
				} else {
					$data = [
						'account_id'  => $account_id,
						'transaction_date'  => $deposit_date,
						'entity_id'  => $payer_id,
						'entity_category_id'  => $category_id,
						'description'  => $description,
						'amount'  => $amount,
						'payment_method_id' => $payment_method,
						'reference' => $reference
					];
				}

				$TransactionsModel = new TransactionsModel();
				$result = $TransactionsModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_finance_expense_updated_msg');

					// --- TRACKER ADDED HERE ---
					log_user_action('Update Expense', 'ci_finance_transactions', $id, 'Memperbarui data pengeluaran.');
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
	public function update_account()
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
				'account_name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'account_balance' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'account_number' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"account_name" => $validation->getError('account_name'),
					"account_balance" => $validation->getError('account_balance'),
					"account_number" => $validation->getError('account_number')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$account_name = $this->request->getPost('account_name', FILTER_SANITIZE_STRING);
				$account_balance = $this->request->getPost('account_balance', FILTER_SANITIZE_STRING);
				$account_number = $this->request->getPost('account_number', FILTER_SANITIZE_STRING);
				$branch_code = $this->request->getPost('branch_code', FILTER_SANITIZE_STRING);
				$bank_branch = $this->request->getPost('bank_branch', FILTER_SANITIZE_STRING);
				$nama_rekening  = $this->request->getPost('nama_rekening', FILTER_SANITIZE_STRING);
				$nomor_rekening = $this->request->getPost('nomor_rekening', FILTER_SANITIZE_STRING);
				$nomor_kartu    = $this->request->getPost('nomor_kartu', FILTER_SANITIZE_STRING);
				$bank           = $this->request->getPost('bank', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));

				$data = [
					'account_name' => $account_name,
					'account_balance'  => $account_balance,
					'account_opening_balance' => $account_balance,
					'account_number'  => $account_number,
					'branch_code' => $branch_code,
					'bank_branch'  => $bank_branch,
					'nama_rekening'  => $nama_rekening,
					'nomor_rekening' => $nomor_rekening,
					'nomor_kartu'    => $nomor_kartu,
					'bank'           => $bank,
				];
				$AccountsModel = new AccountsModel();
				$result = $AccountsModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_finance_account_updated_msg');

					// --- TRACKER ADDED HERE ---
					log_user_action('Update Account', 'ci_finance_accounts', $id, 'Memperbarui data akun keuangan: ' . $account_name);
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
	public function read_accounts()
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
			return view('erp/finance/dialog_accounts', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_transactions()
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
			return view('erp/finance/dialog_transactions', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// delete record
	public function delete_account()
	{

		if ($this->request->getPost('type') == 'delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$AccountsModel = new AccountsModel();
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$result = $AccountsModel->where('account_id', $id)->where('company_id', $company_id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_finance_account_deleted_msg');

				// --- TRACKER ADDED HERE ---
				log_user_action('Delete Account', 'ci_finance_accounts', $id, 'Menghapus akun keuangan.');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
	public function delete_transaction()
	{
		if ($this->request->getPost('type') == 'delete_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();

			$TransactionsModel = new TransactionsModel();
			$AccountsModel = new AccountsModel();
			$UsersModel = new UsersModel();
			$db = \Config\Database::connect();

			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$company_id = $user_info['user_type'] == 'staff' ? $user_info['company_id'] : $usession['sup_user_id'];

			$db->transStart(); // Memulai transaksi database

			// 1. Ambil data transaksi yang akan dihapus
			$transaction = $TransactionsModel->where('transaction_id', $id)
				->where('company_id', $company_id)
				->first();

			if (!$transaction) {
				$Return['error'] = 'Transaksi tidak ditemukan.';
				$db->transRollback();
				$this->output($Return);
				return;
			}

			// 2. Pastikan jenis transaksi adalah expense atau income (deposit)
			if ($transaction['transaction_type'] !== 'expense' && $transaction['transaction_type'] !== 'income') {
				$Return['error'] = 'Jenis transaksi tidak valid.';
				$db->transRollback();
				$this->output($Return);
				return;
			}

			// 3. Kembalikan saldo rekening berdasarkan jenis transaksi
			if ($transaction['transaction_type'] == 'expense') {
				// Untuk transaksi expense, saldo akun awalnya dikurangi, jadi kembalikan dengan menambahkan deposit
				$update = $AccountsModel->addDeposit($company_id, $transaction['account_id'], $transaction['amount']);
			} else if ($transaction['transaction_type'] == 'income') {
				// Untuk transaksi deposit (income), saldo akun awalnya bertambah, jadi kembalikan dengan mengurangi deposit menggunakan addExpense
				$update = $AccountsModel->addExpense($company_id, $transaction['account_id'], $transaction['amount']);
			}

			if (!$update) {
				$Return['error'] = 'Gagal mengubah saldo akun.';
				$db->transRollback();
				$this->output($Return);
				return;
			}

			// 4. Hapus transaksi dari database
			$result = $TransactionsModel->where('transaction_id', $id)
				->where('company_id', $company_id)
				->delete();

			if (!$result) {
				$Return['error'] = lang('Main.xin_error_msg');
				$db->transRollback();
				$this->output($Return);
				return;
			}

			$db->transComplete(); // Commit transaksi

			if ($db->transStatus() === FALSE) {
				$Return['error'] = 'Terjadi kesalahan pada database.';
			} else {
				$Return['result'] = lang('Success.ci_finance_data_deleted_msg');

				// --- TRACKER ADDED HERE ---
				log_user_action('Delete Transaction', 'ci_finance_transactions', $id, 'Menghapus transaksi keuangan.');
			}

			$this->output($Return);
		}
	}

	// ── BIGSELLER AUTO DEPOSIT ──────────────────────────────────────────────
	public function bigseller_deposit()
	{
		$session  = \Config\Services::session();
		$usession = $session->get('sup_username');

		// Wajib login
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
		}

		$request = \Config\Services::request();

		$amount     = (int) $request->getPost('amount');
		$tgl_mulai  = $request->getPost('tgl_mulai');
		$tgl_akhir  = $request->getPost('tgl_akhir');

		if (!$amount || !$tgl_akhir) {
			return $this->response->setJSON(['success' => false, 'message' => 'Amount dan tanggal wajib diisi, amount='.$amount.' tgl='.$tgl_akhir]);
		}

		// Nilai tetap
		$account_id     = 22;   // BANK BNI
		$category_id    = 164;  // Penjualan Online
		$payer_id       = 152;  // RIDWAN
		$payment_method = 95;   // Bank
		$zakat          = (int) floor(abs($amount) * 0.025);

		// Format deskripsi
		$bulan_id = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
		$tgl_obj  = new \DateTime($tgl_akhir);
		$desc     = 'Keuntungan BigSeller ' . $tgl_obj->format('j') . ' ' . $bulan_id[(int)$tgl_obj->format('n') - 1] . ' ' . $tgl_obj->format('Y');
		if ($tgl_mulai && $tgl_mulai !== $tgl_akhir) {
			$tgl_obj2 = new \DateTime($tgl_mulai);
			$desc = 'Keuntungan BigSeller ' . $tgl_obj2->format('j') . ' ' . $bulan_id[(int)$tgl_obj2->format('n') - 1] . ' - ' . $tgl_obj->format('j') . ' ' . $bulan_id[(int)$tgl_obj->format('n') - 1] . ' ' . $tgl_obj->format('Y');
		}

		$UsersModel = new UsersModel();
		$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

		$data = [
			'company_id'          => $company_id,
			'staff_id'            => $usession['sup_user_id'],
			'account_id'          => $account_id,
			'transaction_date'    => $tgl_akhir,
			'transaction_type'    => 'income',
			'entity_id'           => $payer_id,
			'entity_type'         => 'payer',
			'entity_category_id'  => $category_id,
			'description'         => $desc,
			'amount'              => abs($amount),
			'zakat_penghasilan'   => $zakat,
			'dr_cr'               => 'cr',
			'payment_method_id'   => $payment_method,
			'reference'           => 'BigSeller Auto',
			'attachment_file'     => null,
			'created_at'          => date('Y-m-d H:i:s')
		];

		$TransactionsModel = new TransactionsModel();
		$result = $TransactionsModel->insert($data);

		if ($result) {
			$AccountsModel = new AccountsModel();
			$AccountsModel->addDeposit($company_id, $account_id, abs($amount));
			log_user_action('Add Deposit BigSeller', 'ci_finance_transactions', $TransactionsModel->insertID(), 'Auto deposit dari BigSeller: ' . $desc . ' sebesar ' . abs($amount));
			return $this->response->setJSON(['success' => true, 'message' => 'Deposit berhasil: ' . $desc, 'amount' => abs($amount), 'zakat' => $zakat]);
		} else {
			return $this->response->setJSON(['success' => false, 'message' => 'Gagal insert ke database']);
		}
	}

}
