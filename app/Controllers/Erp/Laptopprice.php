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
use App\Models\UsersModel;
use App\Models\LaptoppriceModel;

class Laptopprice extends BaseController
{

	public function index()
	{
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();

		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'] ?? null)->first();

		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company') {
			if (!in_array('warehouse1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();

		$data['title'] = lang('Inventory.xin_laptop_prices') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'laptop_price';
		$data['breadcrumbs'] = lang('Inventory.xin_laptop_prices');

		$data['subview'] = view('erp/inventory/key_laptop_prices', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	// record list
	public function price_list()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}

		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$LaptopPriceModel = new LaptoppriceModel();

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'] ?? null)->first();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}

		$get_data = $LaptopPriceModel->orderBy('price_id', 'ASC')->findAll();
		$data = array();

		foreach ($get_data as $r) {
			$edit = (in_array('warehouse3', staff_role_resource()) || $user_info['user_type'] == 'company') ?
				'<span data-toggle="tooltip" title="' . lang('Main.xin_edit') . '">
					<button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"
						data-toggle="modal" data-target=".edit-modal-data"
						data-field_id="' . uencode($r['price_id']) . '">
						<i class="feather icon-edit"></i>
					</button>
				</span>' : '';
			$delete = (in_array('warehouse4', staff_role_resource()) || $user_info['user_type'] == 'company') ?
				'<span data-toggle="tooltip" title="' . lang('Main.xin_delete') . '">
					<button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete"
						data-toggle="modal" data-target=".delete-modal"
						data-record-id="' . uencode($r['price_id']) . '">
						<i class="feather icon-trash-2"></i>
					</button>
				</span>' : '';
			$buttons = $edit . $delete;

			$min_qty = $r['max_qty'] === null ? $r['min_qty'] . '+' : $r['min_qty'];
			$max_qty = $r['max_qty'] ?? "-";
			$price = 'Rp ' . number_format($r['price_per_unit'], 0, ',', '.');

			$max_qty = '<div class="d-inline-block align-middle">
			<div class="d-inline-block">
				<h6 class="m-b-0">' . $max_qty . '</h6>
			</div>
		</div>';

		if ($buttons) {
			$max_qty = '<div class="price-container">
				' . $max_qty . '
				<div class="overlay-edit">' . $buttons . '</div>
			</div>';
		}
		
			$price_display = '<div class="d-inline-block align-middle">
				<div class="d-inline-block">
					<h6 class="m-b-0">' . $price . '</h6>
				</div>
			</div>';

			if ($buttons) {
				$price_display = '<div class="price-container">
					' . $price_display . '
					<div class="overlay-edit">' . '</div>
				</div>';
			}

			$data[] = array($min_qty, $max_qty, $price_display);
		}
		echo json_encode(array("data" => $data));
		exit();
	}

	// add price
	public function add_price()
	{
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');

		$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
		$Return['csrf_hash'] = csrf_hash();
		$rules = [
			'min_qty' => [
				'rules'  => 'required|integer',
				'errors' => ['required' => lang('Main.xin_error_field_text'), 'integer' => lang('Main.xin_error_numeric_text') . " (min_qty)"]
			],
			'max_qty' => [
				'rules'  => 'integer',
				'errors' => ['integer' => lang('Main.xin_error_numeric_text') . " (max_qty)"]
			],
			'price_per_unit' => [
				'rules'  => 'required|integer',
				'errors' => ['required' => lang('Main.xin_error_field_text'), 'integer' => lang('Main.xin_error_numeric_text') . " (price)"]
			]
		];
		if (!$this->validate($rules)) {
			$ruleErrors = [
				'min_qty' => $validation->getError('min_qty'),
				'max_qty' => $validation->getError('max_qty'),
				'price_per_unit' => $validation->getError('price_per_unit')
			];
			foreach ($ruleErrors as $err) {
				$Return['error'] = $err;
				if ($Return['error'] != '') {
					echo json_encode($Return);
				}
			}
		} else {
			$min_qty = (int) $this->request->getPost('min_qty');
			$max_qty = $this->request->getPost('max_qty') !== null ? (int) $this->request->getPost('max_qty') : null;
			$price_per_unit = (int) $this->request->getPost('price_per_unit');

			$data = [
				'min_qty'        => $min_qty,
				'max_qty'        => $max_qty,
				'price_per_unit' => $price_per_unit
			];
			$LaptopPriceModel = new LaptoppriceModel();
			$result = $LaptopPriceModel->insert($data);
			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_laptop_price_added_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			echo json_encode($Return);
			exit;
		}
	}

	// update record
    public function update_laptop_price()
    {
        helper('text'); // jika udecode() berasal dari helper
        $validation       = \Config\Services::validation();
        $request          = \Config\Services::request();
        $LaptopPriceModel = new LaptoppriceModel();

        // prepare response structure
        $Return = [
            'result'    => '',
            'error'     => '',
            'csrf_hash' => csrf_hash()
        ];

        // 1) Ambil dan decode ID dari hidden input
        $id_enc = $request->getPost('price_id');
        $id     = udecode($id_enc);
        if (!$id || !$LaptopPriceModel->find($id)) {
            $Return['error'] = lang('Main.xin_error_msg');
            echo json_encode($Return);
            exit;
        }

        // 2) Definisikan aturan validasi
        $rules = [
            'min_qty'        => 'required|integer',
            'max_qty'        => 'permit_empty|integer',
            'price_per_unit' => 'required|integer'
        ];
        if (!$this->validate($rules)) {
            // ambil error pertama yang muncul
            foreach (['min_qty','max_qty','price_per_unit'] as $field) {
                if ($validation->getError($field)) {
                    $Return['error'] = $validation->getError($field);
                    echo json_encode($Return);
                    exit;
                }
            }
        }

        // 3) Siapkan data untuk update
        $data = [
            'min_qty'        => (int) $request->getPost('min_qty'),
            'max_qty'        => $request->getPost('max_qty') !== '' 
                                ? (int) $request->getPost('max_qty') 
                                : null,
            'price_per_unit' => (int) $request->getPost('price_per_unit'),
        ];

        // 4) Jalankan update
        if ($LaptopPriceModel->update($id, $data)) {
            $Return['result'] = lang('Success.ci_laptop_price_updated_msg');
        } else {
            $Return['error']  = lang('Main.xin_error_msg');
        }

        // 5) Kirim kembali response JSON
        $Return['csrf_hash'] = csrf_hash();
        echo json_encode($Return);
        exit;
    }

	// read record
	public function read_laptop_price()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}
		$id = $request->getGet('field_id');
		$data = [
				'field_id' => uencode($id),
			];
		if($session->has('sup_username')){
			return view('erp/inventory/dialog_laptop_prices', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}

	// delete record
	public function delete()
	{
		if ($this->request->getGet('type') == 'delete_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getGet('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$LaptoppriceModel = new LaptoppriceModel();
			$result = $LaptoppriceModel->where('price_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_laptop_price_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			echo json_encode($Return);
			exit;
		}
	}
}
