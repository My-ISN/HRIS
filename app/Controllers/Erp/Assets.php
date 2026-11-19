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
use App\Models\AssetsModel;
use App\Models\ConstantsModel;
use App\Models\Moduleattributes;
use App\Models\Moduleattributesval;
use App\Models\Moduleattributesvalsel;
use App\Models\AssetBorrowingModel;
use App\Libraries\AssetHandoverLogger;

class Assets extends BaseController
{

	public function index()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$AssetsModel = new AssetsModel();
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
			if (!in_array('asset1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_assets') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'assets';
		$data['breadcrumbs'] = lang('Dashboard.xin_assets');

		if ($user_info['user_type'] == 'staff') {
			$assets_summary = $AssetsModel->where('employee_id', $user_info['user_id'])->findAll();
		} else {
			$assets_summary = $AssetsModel->where('company_id', $usession['sup_user_id'])->findAll();
		}

		$total_asset_count = count($assets_summary);
		$total_asset_qty = 0;
		$total_asset_price = 0;
		foreach ($assets_summary as $ast) {
			$q = !empty($ast['quantity']) ? (int)$ast['quantity'] : 1;
			$p = !empty($ast['price']) ? (float)$ast['price'] : 0;
			$total_asset_qty += $q;
			$total_asset_price += ($q * $p);
		}

		$data['total_asset_count'] = $total_asset_count;
		$data['total_asset_qty']   = $total_asset_qty;
		$data['total_asset_price'] = $total_asset_price;

		$data['subview'] = view('erp/assets/assets_list', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function asset_view()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$request = \Config\Services::request();
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		$ifield_id = udecode($request->uri->getSegment(3));
		$isegment_val = $AssetsModel->where('assets_id', $ifield_id)->first();
		if (!$isegment_val) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}

		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company') {
			if (!in_array('asset1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Asset.xin_view_asset') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'asset_details';
		$data['breadcrumbs'] = lang('Asset.xin_view_asset');

		$data['subview'] = view('erp/assets/asset_view', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	// |||add record|||
	public function add_asset()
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

			// Sanitize quantity & price in POST before validation
			if (isset($_POST['quantity'])) {
				$_POST['quantity'] = preg_replace('/[^\d]/', '', $_POST['quantity']);
			}
			if (isset($_POST['price'])) {
				$_POST['price'] = preg_replace('/[^\d]/', '', $_POST['price']);
			}

			// set rules
			$rules = [
				'asset_name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_asset_name_field')
					]
				],
				'category_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_category_field')
					]
				],
				'brand_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_brand_field')
					]
				],
				'quantity' => [
					'rules' => 'is_natural_no_zero',
					'errors' => [
						'required' => 'boi',
					]
				],
				'asset_image' => [
					'rules'  => 'permit_empty|mime_in[asset_image,image/jpg,image/jpeg,image/gif,image/png]|max_size[asset_image,3072]',
					'errors' => [
						'mime_in' => 'wrong size'
					]
				]
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"asset_name" => $validation->getError('asset_name'),
					"category_id" => $validation->getError('category_id'),
					"brand_id" => $validation->getError('brand_id'),
					"quantity" => $validation->getError('quantity'),
					"asset_image" => $validation->getError('asset_image')
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				// upload file
				$asset_image = $this->request->getFile('asset_image');
				if ($asset_image->isValid() && !$asset_image->hasMoved()) {
					$file_name = $asset_image->getName();
					$asset_image->move('uploads/asset_image/');
				} else {
					$file_name = '';
				}

				$asset_name = $this->request->getPost('asset_name', FILTER_SANITIZE_STRING);
				$category_id = $this->request->getPost('category_id', FILTER_SANITIZE_STRING);
				$brand_id = $this->request->getPost('brand_id', FILTER_SANITIZE_STRING);
				$company_asset_code = $this->request->getPost('company_asset_code', FILTER_SANITIZE_STRING);
				$is_working = $this->request->getPost('is_working', FILTER_SANITIZE_STRING);
				$purchase_date = $this->request->getPost('purchase_date', FILTER_SANITIZE_STRING);
				$invoice_number = $this->request->getPost('invoice_number', FILTER_SANITIZE_STRING);
				$manufacturer = $this->request->getPost('manufacturer', FILTER_SANITIZE_STRING);
				$serial_number = $this->request->getPost('serial_number', FILTER_SANITIZE_STRING);
				$raw_qty = $this->request->getPost('quantity', FILTER_SANITIZE_STRING);
				$quantity = !empty($raw_qty) ? preg_replace('/[^\d]/', '', $raw_qty) : 1;
				$raw_price = $this->request->getPost('price', FILTER_SANITIZE_STRING);
				$price = !empty($raw_price) ? preg_replace('/[^\d]/', '', $raw_price) : 0;
				$warranty_end_date = $this->request->getPost('warranty_end_date', FILTER_SANITIZE_STRING);
				$asset_note = $this->request->getPost('asset_note', FILTER_SANITIZE_STRING);

				$UsersModel = new UsersModel();
				$Moduleattributes = new Moduleattributes();
				$Moduleattributesval = new Moduleattributesval();
				$Moduleattributesvalsel = new Moduleattributesvalsel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$staff_id = $usession['sup_user_id'];
					$company_id = $user_info['company_id'];
					$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 2)->orderBy('custom_field_id', 'ASC')->countAllResults();
					$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 2)->orderBy('custom_field_id', 'ASC')->findAll();
				} else {
					$staff_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
					$company_id = $usession['sup_user_id'];
					$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 2)->orderBy('custom_field_id', 'ASC')->countAllResults();
					$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 2)->orderBy('custom_field_id', 'ASC')->findAll();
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
					'name' => $asset_name,
					'assets_category_id'  => $category_id,
					'brand_id'  => $brand_id,
					'company_asset_code'  => $company_asset_code,
					'company_id'  => $company_id,
					'employee_id'  => $staff_id,
					'purchase_date'  => $purchase_date,
					'invoice_number'  => $invoice_number,
					'manufacturer'  => $manufacturer,
					'serial_number'  => $serial_number,
					'quantity' => $quantity,
					'price' => $price,
					'warranty_end_date'  => $warranty_end_date,
					'asset_note'  => $asset_note,
					'asset_image'  => $file_name,
					'is_working'  => $is_working,
					'created_at' => date('d-m-Y h:i:s')
				];
				$AssetsModel = new AssetsModel();
				$result = $AssetsModel->insert($data);
				$module_id = $AssetsModel->insertID();
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					$Return['result'] = lang('Asset.xin_success_asset_added');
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
	public function update_asset_image()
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
			//$image = service('image');
			// set rules
			$validated = $this->validate([
				'asset_image' => [
					'uploaded[asset_image]',
					'mime_in[asset_image,image/jpg,image/jpeg,image/gif,image/png]',
					'max_size[asset_image,4096]',
				],
			]);
			if (!$validated) {
				$Return['error'] = lang('Asset.xin_error_asset_image_field');
			} else {
				$product_image = $this->request->getFile('asset_image');
				$file_name = $product_image->getName();
				$product_image->move('uploads/asset_image/');
				/*$image->withFile(filesrc($file_name))
				->fit(100, 100, 'center')
				->save('uploads/products/thumb/'.$file_name);*/
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$AssetsModel = new AssetsModel();
			if ($validated) {
				$data = [
					'asset_image'  => $file_name
				];
				$result = $AssetsModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				$Return['result'] = lang('Main.xin_asset_image_updated');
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
	public function update_asset()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
		$Return['csrf_hash'] = csrf_hash();
		if ($this->request->getPost('type') === 'edit_record') {

			// set rules
			$rules = [
				'asset_name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_asset_name_field')
					]
				],
				'category_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_category_field')
					]
				],
				'brand_id' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_brand_field')
					]
				],
			];
			if (!$this->validate($rules)) {
				$ruleErrors = [
					"asset_name" => $validation->getError('asset_name'),
					"category_id" => $validation->getError('category_id'),
					"brand_id" => $validation->getError('brand_id'),
				];
				foreach ($ruleErrors as $err) {
					$Return['error'] = $err;
					if ($Return['error'] != '') {
						$this->output($Return);
					}
				}
			} else {
				$asset_name = $this->request->getPost('asset_name', FILTER_SANITIZE_STRING);
				$category_id = $this->request->getPost('category_id', FILTER_SANITIZE_STRING);
				$brand_id = $this->request->getPost('brand_id', FILTER_SANITIZE_STRING);
				$company_asset_code = $this->request->getPost('company_asset_code', FILTER_SANITIZE_STRING);
				$is_working = $this->request->getPost('is_working', FILTER_SANITIZE_STRING);
				$purchase_date = $this->request->getPost('purchase_date', FILTER_SANITIZE_STRING);
				$invoice_number = $this->request->getPost('invoice_number', FILTER_SANITIZE_STRING);
				$manufacturer = $this->request->getPost('manufacturer', FILTER_SANITIZE_STRING);
				$serial_number = $this->request->getPost('serial_number', FILTER_SANITIZE_STRING);
				$raw_qty = $this->request->getPost('quantity', FILTER_SANITIZE_STRING);
				$quantity = !empty($raw_qty) ? preg_replace('/[^\d]/', '', $raw_qty) : 1;
				$raw_price = $this->request->getPost('price', FILTER_SANITIZE_STRING);
				$price = !empty($raw_price) ? preg_replace('/[^\d]/', '', $raw_price) : 0;
				$warranty_end_date = $this->request->getPost('warranty_end_date', FILTER_SANITIZE_STRING);
				$asset_note = $this->request->getPost('asset_note', FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$Moduleattributes = new Moduleattributes();
				$Moduleattributesval = new Moduleattributesval();
				$Moduleattributesvalsel = new Moduleattributesvalsel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$staff_id = $usession['sup_user_id'];
					$company_id = $user_info['company_id'];
					$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 2)->orderBy('custom_field_id', 'ASC')->countAllResults();
					$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 2)->orderBy('custom_field_id', 'ASC')->findAll();
				} else {
					$company_id = $usession['sup_user_id'];
					$staff_id = $this->request->getPost('employee_id', FILTER_SANITIZE_STRING);
					$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 2)->orderBy('custom_field_id', 'ASC')->countAllResults();
					$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 2)->orderBy('custom_field_id', 'ASC')->findAll();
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
					'name' => $asset_name,
					'assets_category_id'  => $category_id,
					'brand_id'  => $brand_id,
					'company_asset_code'  => $company_asset_code,
					'employee_id'  => $staff_id,
					'purchase_date'  => $purchase_date,
					'invoice_number'  => $invoice_number,
					'manufacturer'  => $manufacturer,
					'serial_number'  => $serial_number,
					'quantity' => $quantity,
					'price' => $price,
					'warranty_end_date'  => $warranty_end_date,
					'asset_note'  => $asset_note,
					'is_working'  => $is_working,
				];
				$AssetsModel = new AssetsModel();
				$MainModel = new MainModel();
				$previous_asset = $AssetsModel->find($id);
				$result = $AssetsModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();
				if ($result == TRUE) {
					// Catat otomatis riwayat serah terima bila pemegang aset berubah (#5996)
					AssetHandoverLogger::logEmployeeChange(
						(int) $id,
						(int) ($previous_asset['employee_id'] ?? 0),
						(int) ($staff_id ?? 0),
						[
							'company_id' => (int) $company_id,
							'handled_by' => (int) $usession['sup_user_id'],
						]
					);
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
					$Return['result'] = lang('Asset.xin_success_asset_updated');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$this->output($Return);
				exit;
			}
		}
	}
	// read record
	public function read_asset()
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
			return view('erp/assets/dialog_asset', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// record list
	public function assets_list()
	{

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$AssetsModel = new AssetsModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$assets = $AssetsModel->where('employee_id', $user_info['user_id'])->orderBy('assets_id', 'ASC')->findAll();
		} else {
			$assets = $AssetsModel->where('company_id', $usession['sup_user_id'])->orderBy('assets_id', 'ASC')->findAll();
		}
		$data = array();
		$total_asset_count = count($assets);
		$total_asset_qty = 0;
		$total_asset_price = 0;

		foreach ($assets as $r) {
			$qty = !empty($r['quantity']) ? (int)$r['quantity'] : 1;
			$unit_price = !empty($r['price']) ? (float)$r['price'] : 0;
			$total_item_price = ($qty * $unit_price);
			$total_asset_qty += $qty;
			$total_asset_price += $total_item_price;

			$price_formatted = '<div class="font-weight-bold text-success" style="white-space:nowrap;">Rp ' . number_format($total_item_price, 0, ',', '.') . '</div>';
			if ($qty > 1 && $unit_price > 0) {
				$price_formatted .= '<small class="text-muted" style="white-space:nowrap;">@ Rp ' . number_format($unit_price, 0, ',', '.') . '</small>';
			}

			//working?
			if ($r['is_working'] == 1) {
				$working = lang('Main.xin_yes');
			} else {
				$working = lang('Main.xin_no');
			}
			if (in_array('asset4', staff_role_resource()) || $user_info['user_type'] == 'company') { //delete
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn btn-sm btn-light-danger delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['assets_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			$created_at = set_date_format($r['created_at']);
			$iuser_info = $UsersModel->where('user_id', $r['employee_id'])->first();
			if ($iuser_info) {
				$user_detail = $iuser_info['first_name'] . ' ' . $iuser_info['last_name'];
			} else {
				$user_detail = lang('Users.xin_user_data_removed');
			}
			$category_info = $ConstantsModel->where('constants_id', $r['assets_category_id'])->first();
			if ($category_info) {
				$category_name = $category_info['category_name'];
			} else {
				$category_name = '--';
			}
			$brand_info = $ConstantsModel->where('constants_id', $r['brand_id'])->first();
			if ($brand_info) {
				$brand_name = $brand_info['category_name'];
			} else {
				$brand_name = '--';
			}

			$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_view_details') . '"><a href="' . site_url() . 'erp/asset-view/' . uencode($r['assets_id']) . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><span class="fa fa-arrow-circle-right"></span></button></a></span>';
			$combhr = $view . $delete;

			$cname = $r['name'];
			$icname = '
				' . $cname . '
				<div class="overlay-edit">
					' . $combhr . '
				</div>';
			$data[] = array(
				$icname,
				$category_name,
				$brand_name,
				$r['quantity'],
				$price_formatted,
				$working,
				$user_detail,
				$created_at
			);
		}
		$output = array(
			"data" => $data,
			"total_asset_count" => $total_asset_count,
			"total_asset_qty"   => $total_asset_qty,
			"total_asset_price" => 'Rp ' . number_format($total_asset_price, 0, ',', '.')
		);
		echo json_encode($output);
		exit();
	}
	// delete record
	public function delete_asset()
	{

		if ($this->request->getPost('type') == 'delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$AssetsModel = new AssetsModel();
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$result = $AssetsModel->where('assets_id', $id)->where('company_id', $company_id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Asset.xin_success_asset_deleted');
			} else {
				$Return['error'] = lang('Membership.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	public function borrowing_goods()
	{
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$AssetsModel = new AssetsModel();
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
			if (!in_array('asset_borrow1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Employees.xin_borrowing_goods') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'borrowing_goods';
		$data['breadcrumbs'] = lang('Employees.xin_borrowing_goods');

		if ($user_info['user_type'] == 'company') {
			$data['staff_info'] = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type', 'staff')->findAll();
			$data['assets_info'] = $AssetsModel->where('company_id', $usession['sup_user_id'])->findAll();
		} else {
			$data['staff_info'] = $UsersModel->where('company_id', $user_info['company_id'])->where('user_type', 'staff')->findAll();
			$data['assets_info'] = $AssetsModel->where('company_id', $user_info['company_id'])->findAll();
		}

		$data['subview'] = view('erp/borrowing/borrowing_list', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function borrowing_list()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$AssetBorrowingModel = new AssetBorrowingModel();
		$AssetsModel = new AssetsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			if (!in_array('asset_borrow1', staff_role_resource())) {
				return redirect()->to(site_url('erp/desk'));
			}
		}
		if ($user_info['user_type'] == 'staff') {
			$get_data = $AssetBorrowingModel->where('company_id', $user_info['company_id'])->orderBy('borrowing_id', 'ASC')->findAll();
		} else {
			$get_data = $AssetBorrowingModel->where('company_id', $usession['sup_user_id'])->orderBy('borrowing_id', 'ASC')->findAll();
		}
		$data = array();

		foreach ($get_data as $r) {

			$asset_info = $AssetsModel->where('assets_id', $r['asset_id'])->first();
			if ($asset_info) {
				$asset_name = $asset_info['name'];
			} else {
				$asset_name = '--';
			}

			$staff_info = $UsersModel->where('user_id', $r['employee_id'])->first();
			if ($staff_info) {
				$staff_name = $staff_info['first_name'] . ' ' . $staff_info['last_name'];
			} else {
				$staff_name = '--';
			}

			if (in_array('asset_borrow4', staff_role_resource()) || $user_info['user_type'] == 'company') {
				$delete_btn = '<span data-toggle="tooltip" data-placement="top" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . $r['borrowing_id'] . '" data-token="' . uencode($r['borrowing_id']) . '" data-type="delete_borrowing_asset"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete_btn = '';
			}
			$data[] = array(
				$asset_name,
				$staff_name,
				$r['start_date'],
				$r['end_date'],
				$delete_btn
			);
		}
		$output = array(
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}
	public function add_borrowing()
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
			$validation->setRules(
				[
					'asset_id' => 'required',
					'employee_id' => 'required',
					'start_date' => 'required',
					'end_date' => 'required',
				],
				[   // Errors
					'asset_id' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_asset_name')]),
					],
					'employee_id' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Dashboard.dashboard_employee')]),
					],
					'start_date' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_start_date')]),
					],
					'end_date' => [
						'required' => lang('Main.xin_error_field_text', ['field' => lang('Employees.xin_end_date')]),
					],
				]
			);

			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('asset_id')) {
				$Return['error'] = $validation->getError('asset_id');
			} elseif ($validation->hasError('employee_id')) {
				$Return['error'] = $validation->getError('employee_id');
			} elseif ($validation->hasError('start_date')) {
				$Return['error'] = $validation->getError('start_date');
			} elseif ($validation->hasError('end_date')) {
				$Return['error'] = $validation->getError('end_date');
			}
			if ($Return['error'] != '') {
				$this->output($Return);
			}

			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

			if ($user_info['user_type'] == 'staff') {
				if (!in_array('asset_borrow2', staff_role_resource())) {
					$Return['error'] = lang('Main.xin_error_no_permission');
					$this->output($Return);
				}
			}

			$asset_id = $this->request->getPost('asset_id');
			$employee_id = $this->request->getPost('employee_id');
			$start_date = $this->request->getPost('start_date');
			$end_date = $this->request->getPost('end_date');
			$description = $this->request->getPost('description');

			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}

			$data = [
				'company_id' => $company_id,
				'employee_id'  => $employee_id,
				'asset_id'  => $asset_id,
				'start_date'  => $start_date,
				'end_date'  => $end_date,
				'description'  => $description,
				'created_at' => date('Y-m-d H:i:s')
			];
			$AssetBorrowingModel = new AssetBorrowingModel();
			$result = $AssetBorrowingModel->insert($data);
			if ($result == TRUE) {
				$Return['result'] = lang('Employees.xin_borrowing_added');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		}
	}

	public function get_categories_brands()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return $this->response->setJSON([]);
		}
		$UsersModel = new UsersModel();
		$ConstantsModel = new ConstantsModel();
		
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if ($user_info['user_type'] == 'staff') {
			$company_id = $user_info['company_id'];
		} else {
			$company_id = $usession['sup_user_id'];
		}
		
		$categories = $ConstantsModel->where('company_id', $company_id)->where('type', 'assets_category')->findAll();
		$brands = $ConstantsModel->where('company_id', $company_id)->where('type', 'assets_brand')->findAll();
		
		return $this->response->setJSON([
			'categories' => $categories,
			'brands' => $brands
		]);
	}

	// Quick Approve / Reject Peminjaman Barang dari Dashboard Super Admin
	public function approve_borrowing()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return $this->response->setJSON(['result' => '', 'error' => 'Silakan login terlebih dahulu.', 'csrf_hash' => csrf_hash()]);
		}

		$UsersModel = new UsersModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$is_admin = in_array($user_info['user_type'], ['company', 'super_user', 'superadmin', 'super_admin']) || ($user_info['user_type'] == 'staff' && $user_info['user_role_id'] == 1);

		if (!$is_admin) {
			return $this->response->setJSON(['result' => '', 'error' => 'Anda tidak memiliki hak akses untuk memproses persetujuan ini.', 'csrf_hash' => csrf_hash()]);
		}

		$borrowing_id = (int)$this->request->getPost('borrowing_id');
		$action       = $this->request->getPost('action'); // 'approve' atau 'reject'

		$AssetBorrowingModel = new \App\Models\AssetBorrowingModel();
		$borrowing = $AssetBorrowingModel->find($borrowing_id);

		if (!$borrowing) {
			return $this->response->setJSON(['result' => '', 'error' => 'Data peminjaman barang tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
		}

		$status = ($action === 'approve') ? 1 : 2;
		$AssetBorrowingModel->update($borrowing_id, [
			'status'      => $status,
			'approved_by' => $usession['sup_user_id'],
			'approved_at' => date('Y-m-d H:i:s'),
		]);

		$status_text = ($status == 1) ? 'Disetujui (ACC)' : 'Ditolak';
		log_user_action('Approve Asset Borrowing', 'ci_erp_asset_borrowing', $borrowing_id, 'Status peminjaman barang diubah menjadi: ' . $status_text);

		$msg = ($status == 1) ? 'Peminjaman barang berhasil disetujui (ACC).' : 'Peminjaman barang telah ditolak.';
		return $this->response->setJSON([
			'result'    => $msg,
			'error'     => '',
			'csrf_hash' => csrf_hash()
		]);
	}
}

