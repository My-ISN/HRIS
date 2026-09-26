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
use App\Models\RentalAgreementModel;
use App\Models\PolicyModel;

class RentalAgreement extends BaseController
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
			if (!in_array('policy1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.header_agreement') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'agreement';
		$data['breadcrumbs'] = lang('Dashboard.header_agreement');
		$data['rental_admin_fee'] = get_rental_admin_fee();
		$data['rental_deposit_ktp'] = get_rental_deposit_ktp();
		$data['rental_deposit_standar'] = get_rental_deposit_standar();

		$data['subview'] = view('erp/rentalagreement/rental_agreement', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	public function rental_agreement_all()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_view_policies') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'policies';
		$data['breadcrumbs'] = lang('Dashboard.xin_view_policies');

		$data['subview'] = view('erp/rentalagreement/rental_agreement_all', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	// record list
	public function agreement_list()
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
		$RentalAgreementModel = new RentalAgreementModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$get_data = $RentalAgreementModel->where('company_id', $user_info['company_id'])->orderBy('agreement_id', 'ASC')->findAll();
		} else {
			$get_data = $RentalAgreementModel->where('company_id', $usession['sup_user_id'])->orderBy('agreement_id', 'ASC')->findAll();
		}
		$data = array();

		foreach ($get_data as $r) {

			if (in_array('policy3', staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light btn-edit-agreement" data-field_id="' . uencode($r['agreement_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if (in_array('policy4', staff_role_resource()) || $user_info['user_type'] == 'company') { //delete
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['agreement_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			$created_at = set_date_format($r['created_at']);
			$added_by = $UsersModel->where('user_id', $r['added_by'])->first();
			$title = '<div class="d-inline-block align-middle">
				<div class="d-inline-block">
					<h6 class="m-b-0">' . $r['title'] . '</h6>
				</div>
			</div>';
			$combhr = $edit . $delete;
			if (in_array('policy3', staff_role_resource()) || in_array('policy4', staff_role_resource()) || $user_info['user_type'] == 'company') {

				$ititle = '
				' . $title . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>';
			} else {
				$ititle = $title;
			}
			$data[] = array(
				$ititle,
				$created_at,
				($added_by != null) ? $added_by['first_name'] . ' ' . ($added_by['last_name'] ?? "") : "--"
			);
		}
		$output = array(
			//"draw" => $draw,
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}

	public function add_agreement()
	{
		$Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
		try {
			$session  = \Config\Services::session();
			$usession = $session->get('sup_username');

			if ($this->request->getPost('type') !== 'add_record') {
				$Return['error'] = lang('Main.xin_error_msg');
				return $this->response->setJSON($Return);
			}

			$description = trim($this->request->getPost('description', FILTER_SANITIZE_STRING));
			if (empty($description)) {
				$Return['error'] = lang('Main.xin_error_field_text');
				return $this->response->setJSON($Return);
			}

			$title_raw = $this->request->getPost('title', FILTER_SANITIZE_STRING);
			$title = (!empty($title_raw) && $title_raw !== 'Poin Perjanjian')
				? $title_raw
				: (strlen($description) > 60 ? substr($description, 0, 60) . '...' : $description);

			$UsersModel = new UsersModel();
			$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

			$jenis_sewa = $this->request->getPost('jenis_sewa', FILTER_SANITIZE_STRING) ?: 'semua';
			$agreement = new RentalAgreementModel();
			$result    = $agreement->insert([
				'company_id'  => $company_id,
				'jenis_sewa'  => $jenis_sewa,
				'title'       => $title,
				'description' => $description,
				'added_by'    => $usession['sup_user_id'],
				'created_at'  => date('Y-m-d H:i:s'),
			]);

			$Return['csrf_hash'] = csrf_hash();
			if ($result) {
				$Return['result'] = lang('Success.ci_agreement_added_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
		} catch (\Throwable $e) {
			$Return['error'] = 'Server error: ' . $e->getMessage();
		}
		return $this->response->setJSON($Return);
	}

	public function update_agreement()
	{
		$Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
		try {
			if ($this->request->getPost('type') !== 'edit_record') {
				$Return['error'] = lang('Main.xin_error_msg');
				return $this->response->setJSON($Return);
			}

			$description = trim($this->request->getPost('description', FILTER_SANITIZE_STRING));
			$title       = $this->request->getPost('title', FILTER_SANITIZE_STRING);
			$id          = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));

			if (empty($description)) {
				$Return['error'] = lang('Main.xin_error_field_text');
				return $this->response->setJSON($Return);
			}

			if (empty($title) || $title === 'Poin Perjanjian') {
				$title = strlen($description) > 60 ? substr($description, 0, 60) . '...' : $description;
			}

			$jenis_sewa = $this->request->getPost('jenis_sewa', FILTER_SANITIZE_STRING) ?: 'semua';
			$RentalAgreementModel = new RentalAgreementModel();
			$result = $RentalAgreementModel->update($id, [
				'title'       => $title,
				'description' => $description,
				'jenis_sewa'  => $jenis_sewa,
			]);

			$Return['csrf_hash'] = csrf_hash();
			if ($result) {
				$Return['result'] = lang('Success.ci_agreement_updated_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
		} catch (\Throwable $e) {
			$Return['error'] = 'Server error: ' . $e->getMessage();
		}
		return $this->response->setJSON($Return);
	}

	// read record
	public function read_agreement()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['error' => 'not_logged_in']);
		}
		try {
			$field_id  = $request->getGet('field_id');
			$id        = udecode($field_id);
			$Agreement = new RentalAgreementModel();
			$result    = $Agreement->where('agreement_id', $id)->first();
			if (!$result) {
				return $this->response->setJSON(['error' => 'not_found']);
			}
			return $this->response->setJSON([
				'success'     => true,
				'field_id'    => $field_id,
				'description' => $result['description'],
				'jenis_sewa'  => $result['jenis_sewa'] ?? 'semua',
				'csrf_field'  => csrf_field(),
				'csrf_token'  => csrf_token(),
				'csrf_hash'   => csrf_hash(),
			]);
		} catch (\Throwable $e) {
			return $this->response->setJSON(['error' => $e->getMessage()]);
		}
	}

	// delete record
	public function delete_agreement()
	{
		$Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
		try {
			if ($this->request->getPost('type') !== 'delete_record') {
				$Return['error'] = lang('Main.xin_error_msg');
				return $this->response->setJSON($Return);
			}
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$RentalAgreementModel = new RentalAgreementModel();
			$result = $RentalAgreementModel->delete($id);
			$Return['csrf_hash'] = csrf_hash();
			if ($result) {
				$Return['result'] = lang('Success.ci_agreement_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
		} catch (\Throwable $e) {
			$Return['error'] = 'Server error: ' . $e->getMessage();
		}
		return $this->response->setJSON($Return);
	}

	// Update Biaya Administrasi Rental Dinamis [ID #5096]
	public function update_admin_fee()
	{
		$Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
		try {
			$session  = \Config\Services::session();
			$usession = $session->get('sup_username');
			if (!$session->has('sup_username')) {
				$Return['error'] = lang('Main.xin_error_not_logged_in');
				return $this->response->setJSON($Return);
			}

			$UsersModel = new UsersModel();
			$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$company_id = ($user_info['user_type'] == 'staff') ? (int)$user_info['company_id'] : (int)$usession['sup_user_id'];

			// Cek hak akses
			if (!in_array('policy3', staff_role_resource()) && $user_info['user_type'] !== 'company') {
				$Return['error'] = 'Anda tidak memiliki hak akses untuk mengubah biaya administrasi.';
				return $this->response->setJSON($Return);
			}

			$raw_fee = $this->request->getPost('rental_admin_fee');
			$fee = (int)preg_replace('/\D/', '', (string)$raw_fee);

			if ($fee < 0) {
				$Return['error'] = 'Nominal biaya administrasi tidak valid.';
				return $this->response->setJSON($Return);
			}

			$db = \Config\Database::connect();
			// Update ci_erp_company_settings
			$exist = $db->table('ci_erp_company_settings')->where('company_id', $company_id)->get()->getRowArray();
			if ($exist) {
				$db->table('ci_erp_company_settings')->where('company_id', $company_id)->update([
					'rental_admin_fee' => $fee,
					'updated_at'       => date('d-m-Y H:i:s')
				]);
			} else {
				$db->table('ci_erp_company_settings')->where('setting_id', 1)->update([
					'rental_admin_fee' => $fee,
					'updated_at'       => date('d-m-Y H:i:s')
				]);
			}

			// Sinkronkan ke bot/bot_config.json jika file ada
			$possibleBotPaths = [
				FCPATH . '../../bot/bot_config.json',
				ROOTPATH . '../bot/bot_config.json',
				ROOTPATH . 'bot/bot_config.json',
				FCPATH . 'bot/bot_config.json',
			];
			foreach ($possibleBotPaths as $botConfigPath) {
				if (file_exists($botConfigPath) && is_writable($botConfigPath)) {
					$cfg = json_decode(file_get_contents($botConfigPath), true) ?: [];
					$cfg['rental_admin_fee'] = $fee;
					file_put_contents($botConfigPath, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
					break;
				}
			}

			$Return['csrf_hash'] = csrf_hash();
			$Return['fee']       = $fee;
			$Return['result']    = 'Biaya administrasi berhasil disimpan menjadi Rp ' . number_format($fee, 0, ',', '.');
		} catch (\Throwable $e) {
			$Return['csrf_hash'] = csrf_hash();
			$Return['error']     = 'Server error: ' . $e->getMessage();
		}

		return $this->response->setJSON($Return);
	}

	public function update_deposit()
	{
		$session  = \Config\Services::session();
		$usession = $session->get('sup_username');
		$Return   = ['error' => '', 'result' => '', 'csrf_hash' => csrf_hash()];

		if (empty($usession)) {
			$Return['error'] = 'Sesi Anda telah berakhir, silakan login kembali.';
			return $this->response->setJSON($Return);
		}

		$user_id   = (int)$usession['sup_user_id'];
		$UsersModel = new \App\Models\UsersModel();
		$user_info  = $UsersModel->where('user_id', $user_id)->first();
		$company_id = ($user_info && $user_info['user_type'] === 'staff')
			? (int)$user_info['company_id']
			: (int)$user_id;

		try {
			$role_resources_ids = staff_role_resource();
			$is_company = ($user_info && $user_info['user_type'] === 'company');
			if (!$is_company && !in_array('rental_agreement', $role_resources_ids)) {
				$Return['error'] = 'Anda tidak memiliki izin untuk mengubah pengaturan deposit.';
				return $this->response->setJSON($Return);
			}

			$raw_ktp = $this->request->getPost('rental_deposit_ktp');
			$dep_ktp = (int)preg_replace('/\D/', '', (string)$raw_ktp);

			$raw_standar = $this->request->getPost('rental_deposit_standar');
			$dep_standar = (int)preg_replace('/\D/', '', (string)$raw_standar);

			if ($dep_ktp < 0 || $dep_standar < 0) {
				$Return['error'] = 'Nominal uang deposit tidak valid.';
				return $this->response->setJSON($Return);
			}

			$db = \Config\Database::connect();
			if (!$db->fieldExists('rental_deposit_ktp', 'ci_erp_company_settings')) {
				$db->query("ALTER TABLE ci_erp_company_settings ADD COLUMN rental_deposit_ktp INT(11) NOT NULL DEFAULT 2500000");
			}
			if (!$db->fieldExists('rental_deposit_standar', 'ci_erp_company_settings')) {
				$db->query("ALTER TABLE ci_erp_company_settings ADD COLUMN rental_deposit_standar INT(11) NOT NULL DEFAULT 700000");
			}

			// Update ci_erp_company_settings
			$exist = $db->table('ci_erp_company_settings')->where('company_id', $company_id)->get()->getRowArray();
			$updateData = [
				'rental_deposit_ktp'     => $dep_ktp,
				'rental_deposit_standar' => $dep_standar,
				'updated_at'             => date('d-m-Y H:i:s')
			];

			if ($exist) {
				$db->table('ci_erp_company_settings')->where('company_id', $company_id)->update($updateData);
			} else {
				$db->table('ci_erp_company_settings')->where('setting_id', 1)->update($updateData);
			}

			// Sinkronkan ke bot/bot_config.json jika file ada
			$possibleBotPaths = [
				FCPATH . '../../bot/bot_config.json',
				ROOTPATH . '../bot/bot_config.json',
				ROOTPATH . 'bot/bot_config.json',
				FCPATH . 'bot/bot_config.json',
			];
			foreach ($possibleBotPaths as $botConfigPath) {
				if (file_exists($botConfigPath) && is_writable($botConfigPath)) {
					$cfg = json_decode(file_get_contents($botConfigPath), true) ?: [];
					$cfg['rental_deposit_ktp'] = $dep_ktp;
					$cfg['rental_deposit_standar'] = $dep_standar;
					file_put_contents($botConfigPath, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
					break;
				}
			}

			$Return['csrf_hash']   = csrf_hash();
			$Return['deposit_ktp'] = $dep_ktp;
			$Return['deposit_std'] = $dep_standar;
			$Return['result']      = 'Pengaturan deposit berhasil disimpan! KTP Saja: Rp ' . number_format($dep_ktp, 0, ',', '.') . ' | Standar: Rp ' . number_format($dep_standar, 0, ',', '.');
		} catch (\Throwable $e) {
			$Return['csrf_hash'] = csrf_hash();
			$Return['error']     = 'Server error: ' . $e->getMessage();
		}

		return $this->response->setJSON($Return);
	}
}
