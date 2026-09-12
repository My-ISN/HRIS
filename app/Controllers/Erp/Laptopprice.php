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

		// FIX: Changed 'price_id' to 'id' to stop the Ajax Error
        $get_data = $LaptopPriceModel->orderBy('id', 'ASC')->findAll();
        $data = array();

        foreach ($get_data as $r) {
            $edit = (in_array('warehouse3', staff_role_resource()) || $user_info['user_type'] == 'company') ?
                '<span data-toggle="tooltip" title="' . lang('Main.xin_edit') . '">
                    <button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"
                        data-toggle="modal" data-target=".edit-modal-data"
                        data-field_id="' . uencode($r['id']) . '">
                        <i class="feather icon-edit"></i>
                    </button>
                </span>' : '';
            $delete = (in_array('warehouse4', staff_role_resource()) || $user_info['user_type'] == 'company') ?
                '<span data-toggle="tooltip" title="' . lang('Main.xin_delete') . '">
                    <button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete"
                        data-toggle="modal" data-target=".delete-modal"
                        data-record-id="' . uencode($r['id']) . '">
                        <i class="feather icon-trash-2"></i>
                    </button>
                </span>' : '';
            $buttons = $edit . $delete;

            $kode_harga   = $r['kode_harga'];
            $nama_group   = '<span class="badge badge-light-primary">' . esc($r['nama_group'] ?? 'Default') . '</span>';

            // --- 1. MIN QTY Sorting Fix ---
            $raw_min = (int)$r['nama_harga'];
            $pad_min = '<span style="display:none;">' . str_pad($raw_min, 10, '0', STR_PAD_LEFT) . '</span>';
            $min_qty_text = ($r['nama_harga2'] === null || $r['nama_harga2'] == '') ? $r['nama_harga'] . '+' : $r['nama_harga'];
            $min_qty_display = $pad_min . $min_qty_text; // Inject hidden span

            // --- 2. MAX QTY Sorting Fix ---
            $raw_max = (int)($r['nama_harga2'] ?? 999999999); // If null, give it a huge number so it sorts at the bottom
            $pad_max = '<span style="display:none;">' . str_pad($raw_max, 10, '0', STR_PAD_LEFT) . '</span>';
            $max_qty_text = $r['nama_harga2'] ?? "-";

            $max_qty_html = '<div class="d-inline-block align-middle">
            <div class="d-inline-block">
                <h6 class="m-b-0">' . $max_qty_text . '</h6>
            </div>
            </div>';

            if ($buttons) {
                $max_qty_html = '<div class="price-container">
                    ' . $max_qty_html . '
                    <div class="overlay-edit">' . $buttons . '</div>
                </div>';
            }
            $max_qty_display = $pad_max . $max_qty_html; // Inject hidden span

            // --- 3. PRICE Sorting Fix ---
            $raw_price = (int)$r['harga'];
            $pad_price = '<span style="display:none;">' . str_pad($raw_price, 15, '0', STR_PAD_LEFT) . '</span>';
            $price_text = 'Rp ' . number_format($raw_price, 0, ',', '.');

            $price_html = '<div class="d-inline-block align-middle">
                <div class="d-inline-block">
                    <h6 class="m-b-0">' . $price_text . '</h6>
                </div>
            </div>';
            $price_display = $pad_price . $price_html; // Inject hidden span

            // --- Calculate Total Stock from mas_laptop ---
            $db_conn = \Config\Database::connect();
            $group_name = $r['nama_group'] ?? '';
            $stok_row = $db_conn->query("SELECT SUM(stok) as total_stok FROM mas_laptop WHERE price_group = ?", [$group_name])->getRowArray();
            $total_stok = (int)($stok_row['total_stok'] ?? 0);

            if ($total_stok > 0) {
                $stok_display = '<span class="badge badge-light-success">' . $total_stok . ' Unit</span>';
            } else {
                $stok_display = '<span class="badge badge-light-danger">Habis / Kosong</span>';
            }

            // Add the updated displays to the array
            $data[] = array($kode_harga, $nama_group, $min_qty_display, $max_qty_display, $price_display, $stok_display);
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
        
        // Updated Validation Rules
        $rules = [
            'nama_group' => [
                'rules'  => 'required',
                'errors' => ['required' => 'Nama group wajib diisi.']
            ],
            'nama_harga' => [
                'rules'  => 'required|integer',
                'errors' => ['required' => lang('Main.xin_error_field_text'), 'integer' => lang('Main.xin_error_numeric_text') . " (Periode Awal)"]
            ],
            'nama_harga2' => [
                'rules'  => 'permit_empty|integer',
                'errors' => ['integer' => lang('Main.xin_error_numeric_text') . " (Periode Akhir)"]
            ],
            'harga' => [
                'rules'  => 'required|integer',
                'errors' => ['required' => lang('Main.xin_error_field_text'), 'integer' => lang('Main.xin_error_numeric_text') . " (Harga)"]
            ]
        ];
        
        if (!$this->validate($rules)) {
            $ruleErrors = [
                'nama_harga' => $validation->getError('nama_harga'),
                'nama_harga2' => $validation->getError('nama_harga2'),
                'harga' => $validation->getError('harga')
            ];
            foreach ($ruleErrors as $err) {
                $Return['error'] = $err;
                if ($Return['error'] != '') {
                    echo json_encode($Return);
                    exit;
                }
            }
        } else {
       		// Grab the new input names
            $nama_harga = (int) $this->request->getPost('nama_harga');
            $nama_harga2 = $this->request->getPost('nama_harga2') !== null && $this->request->getPost('nama_harga2') !== '' ? (int) $this->request->getPost('nama_harga2') : null;
            $harga = (int) $this->request->getPost('harga');

            $LaptopPriceModel = new LaptoppriceModel();
            
            // --- KODE HARGA LOGIC (Always Auto-Generate) ---
            $lastRecord = $LaptopPriceModel->orderBy('id', 'DESC')->first();
            if ($lastRecord && !empty($lastRecord['kode_harga'])) {
                $lastNumber = (int) substr($lastRecord['kode_harga'], 3);
                $newNumber = $lastNumber + 1;
                $newKode = 'HRG' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
            } else {
                $newKode = 'HRG001'; 
            }

            $nama_group = trim($this->request->getPost('nama_group'));
            // Map data directly to DB columns
            $data = [
                'kode_harga'  => $newKode,
                'nama_group'  => $nama_group,
                'nama_harga'  => $nama_harga,
                'nama_harga2' => $nama_harga2,
                'harga'       => $harga
            ];
            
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
        $id     = is_numeric($id_enc) ? (int)$id_enc : udecode($id_enc);
        if (!$id || !is_numeric($id) || !$LaptopPriceModel->find($id)) {
            $Return['error'] = lang('Main.xin_error_msg');
            echo json_encode($Return);
            exit;
        }

        // 2) Definisikan aturan validasi
        $rules = [
            'nama_harga'  => 'required|integer',
            'nama_harga2' => 'permit_empty|integer',
            'harga'       => 'required|integer'
        ];
        if (!$this->validate($rules)) {
            foreach (['nama_harga','nama_harga2','harga'] as $field) {
                if ($validation->getError($field)) {
                    $Return['error'] = $validation->getError($field);
                    echo json_encode($Return);
                    exit;
                }
            }
        }

        // 3) Siapkan data untuk update
        $data = [
            'nama_group'  => trim($request->getPost('nama_group') ?? 'Default'),
            'nama_harga'  => (int) $request->getPost('nama_harga'),
            'nama_harga2' => $request->getPost('nama_harga2') !== '' ? (int) $request->getPost('nama_harga2') : null,
            'harga'       => (int) $request->getPost('harga'),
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
				'field_id' => $id,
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
			$result = $LaptoppriceModel->where('id', $id)->delete($id);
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
