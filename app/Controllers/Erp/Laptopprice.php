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
        \App\Libraries\PriceTiers::ensureColumn();
        \App\Libraries\PriceTiers::repairKeys(); // id 0/kembar & kode_harga kembar diperbaiki otomatis (dengan cadangan)
        $get_data = $LaptopPriceModel->orderBy('id', 'ASC')->findAll();
        $data = array();

        foreach ($get_data as $r) {
            // Tombol edit TIDAK lagi memuat dialog lewat AJAX (sering gagal/tidak muncul); data dikirim lewat atribut data-*
            // dan form edit statis di halaman (lihat key_laptop_prices.php).
            $jenis_r  = \App\Libraries\PriceTiers::normalize($r['jenis_harga'] ?? 'semua');
            $satuan_r = \App\Libraries\PriceTiers::normalizeSatuan($r['satuan'] ?? 'hari');
            $edit = (in_array('warehouse3', staff_role_resource()) || $user_info['user_type'] == 'company') ?
                '<span data-toggle="tooltip" title="' . lang('Main.xin_edit') . '">
                    <button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light btn-edit-price"
                        data-id="' . (int) $r['id'] . '"
                        data-kode="' . esc($r['kode_harga'] ?? '', 'attr') . '"
                        data-group="' . esc($r['nama_group'] ?? '', 'attr') . '"
                        data-min="' . (int) $r['nama_harga'] . '"
                        data-max="' . (($r['nama_harga2'] === null || $r['nama_harga2'] === '') ? '' : (int) $r['nama_harga2']) . '"
                        data-harga="' . (int) $r['harga'] . '"
                        data-jenis="' . $jenis_r . '"
                        data-satuan="' . $satuan_r . '">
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
            $jenis_r      = \App\Libraries\PriceTiers::normalize($r['jenis_harga'] ?? 'semua');
            $jenis_badge  = ['semua' => '<span class="badge badge-light-secondary ml-1">Semua</span>',
                             'pribadi' => '<span class="badge badge-light-info ml-1"><i class="feather icon-user"></i> Pribadi</span>',
                             'perusahaan' => '<span class="badge badge-light-warning ml-1"><i class="feather icon-briefcase"></i> Perusahaan</span>'][$jenis_r];
            $nama_group   = '<span class="badge badge-light-primary">' . esc($r['nama_group'] ?? 'Default') . '</span>' . $jenis_badge;

            // --- 1. MIN QTY Sorting Fix ---
            $raw_min = (int)$r['nama_harga'];
            $unit_lbl = ($satuan_r === 'bulan') ? ' bln' : '';                // tarif bulanan diberi keterangan "bln"
            $sort_min = ($satuan_r === 'bulan') ? $raw_min * 30 : $raw_min;   // urutan: bulan disetarakan hari (x30)
            $pad_min = '<span style="display:none;">' . str_pad($sort_min, 10, '0', STR_PAD_LEFT) . '</span>';
            $min_qty_text = (($r['nama_harga2'] === null || $r['nama_harga2'] == '') ? $r['nama_harga'] . '+' : $r['nama_harga']) . $unit_lbl;
            $min_qty_display = $pad_min . $min_qty_text; // Inject hidden span

            // --- 2. MAX QTY Sorting Fix ---
            $raw_max = (int)($r['nama_harga2'] ?? 999999999); // If null, give it a huge number so it sorts at the bottom
            $pad_max = '<span style="display:none;">' . str_pad($raw_max, 10, '0', STR_PAD_LEFT) . '</span>';
            $max_qty_text = (isset($r['nama_harga2']) && $r['nama_harga2'] !== '') ? $r['nama_harga2'] . $unit_lbl : "-";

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
            $price_text = 'Rp ' . number_format($raw_price, 0, ',', '.') . ' <small class="text-muted">/' . ($satuan_r === 'bulan' ? 'bulan' : 'hari') . '</small>';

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

	/** Pastikan kolom mas_harga.jenis_harga ada (coba buat otomatis). */
	private function jenisHargaReady(): bool
	{
		\App\Libraries\PriceTiers::ensureColumn();
		\App\Libraries\PriceTiers::ensureWideColumns(); // harga s/d jutaan & nama group panjang
		return \Config\Database::connect()->fieldExists('jenis_harga', 'mas_harga');
	}

	/** Pesan error yang menyebut penyebab sebenarnya (error validasi model / error database). */
	private function dbFailMessage($model): string
	{
		$errs = method_exists($model, 'errors') ? $model->errors() : [];
		if (!empty($errs)) {
			return 'Gagal menyimpan: ' . implode('; ', $errs);
		}
		$dbErr = \Config\Database::connect()->error();
		if (!empty($dbErr['message'])) {
			return 'Gagal menyimpan (database): ' . $dbErr['message'];
		}
		return lang('Main.xin_error_msg');
	}

	private function jenisHargaMissingMsg(): string
	{
		return "Kolom 'jenis_harga' belum ada di tabel mas_harga dan gagal dibuat otomatis (user database tidak punya hak ALTER). "
			. "Jalankan di phpMyAdmin: ALTER TABLE mas_harga ADD COLUMN jenis_harga VARCHAR(20) NOT NULL DEFAULT 'semua';";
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
        ];

        // Harga boleh diketik berformat rupiah (1.000.000): titik/koma dibuang lalu divalidasi manual
        $harga_add = \App\Libraries\PriceTiers::parseRupiah($this->request->getPost('harga'));
        if ($harga_add <= 0) {
            $Return['error'] = 'Harga (nilai rupiah) wajib diisi dan lebih dari 0.';
            echo json_encode($Return);
            exit;
        }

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
            $harga = $harga_add;
            $jenis_harga = \App\Libraries\PriceTiers::normalize($this->request->getPost('jenis_harga'));
            $satuan      = \App\Libraries\PriceTiers::normalizeSatuan($this->request->getPost('satuan'));
            \App\Libraries\PriceTiers::ensureColumn();

            $LaptopPriceModel = new LaptoppriceModel();
            
            // --- KODE HARGA LOGIC (Always Auto-Generate) --- pakai nomor terbesar yang ada (tidak bergantung urutan id)
            $maxRow  = \Config\Database::connect()->query("SELECT MAX(CAST(SUBSTRING(kode_harga, 4) AS UNSIGNED)) AS m FROM mas_harga")->getRowArray();
            $newKode = 'HRG' . str_pad((string) (((int) ($maxRow['m'] ?? 0)) + 1), 3, '0', STR_PAD_LEFT);

            $nama_group = trim($this->request->getPost('nama_group'));
            // Map data directly to DB columns
            $data = [
                'kode_harga'  => $newKode,
                'nama_group'  => $nama_group,
                'nama_harga'  => $nama_harga,
                'nama_harga2' => $nama_harga2,
                'harga'       => $harga,
            ];

            // Kolom jenis_harga harus ada (dibuat otomatis; bila gagal beri pesan yang jelas)
            if (!$this->jenisHargaReady()) {
                $Return['error'] = $this->jenisHargaMissingMsg();
                echo json_encode($Return);
                exit;
            }

            $result = $LaptopPriceModel->insert($data);
            $Return['csrf_hash'] = csrf_hash();
            if ($result == TRUE) {
                // Simpan jenis harga langsung lewat query (tidak tergantung allowedFields di model)
                $newId = $LaptopPriceModel->getInsertID();
                if ($newId) {
                    \Config\Database::connect()->table('mas_harga')->where('id', $newId)->update(['jenis_harga' => $jenis_harga, 'satuan' => $satuan]);
                }
                $Return['result'] = lang('Success.ci_laptop_price_added_msg');
            } else {
                $Return['error'] = $this->dbFailMessage($LaptopPriceModel);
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
        if (!$id || !is_numeric($id)) {
            $Return['error'] = 'ID harga tidak valid (price_id kosong / 0). Muat ulang halaman (tabel harga diperbaiki otomatis saat daftar dimuat) lalu coba lagi.';
            echo json_encode($Return);
            exit;
        }
        if (!$LaptopPriceModel->find($id)) {
            $Return['error'] = 'Data harga dengan id=' . (int) $id . ' tidak ditemukan.';
            echo json_encode($Return);
            exit;
        }

        // 2) Definisikan aturan validasi
        $rules = [
            'nama_harga'  => 'required|integer',
            'nama_harga2' => 'permit_empty|integer'
        ];
        // Harga boleh berformat rupiah (1.000.000)
        $harga_upd = \App\Libraries\PriceTiers::parseRupiah($request->getPost('harga'));
        if ($harga_upd <= 0) {
            $Return['error'] = 'Harga (nilai rupiah) wajib diisi dan lebih dari 0.';
            echo json_encode($Return);
            exit;
        }
        if (!$this->validate($rules)) {
            foreach (['nama_harga','nama_harga2'] as $field) {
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
            'harga'       => $harga_upd,
        ];
        $jenis_harga = \App\Libraries\PriceTiers::normalize($request->getPost('jenis_harga'));
        $satuan      = \App\Libraries\PriceTiers::normalizeSatuan($request->getPost('satuan'));

        // Kolom jenis_harga harus ada (dibuat otomatis; bila gagal beri pesan yang jelas)
        if (!$this->jenisHargaReady()) {
            $Return['error'] = $this->jenisHargaMissingMsg();
            echo json_encode($Return);
            exit;
        }

        // 4) Jalankan update
        if ($LaptopPriceModel->update($id, $data)) {
            // Simpan jenis harga langsung lewat query (tidak tergantung allowedFields di model)
            \Config\Database::connect()->table('mas_harga')->where('id', $id)->update(['jenis_harga' => $jenis_harga, 'satuan' => $satuan]);
            $Return['result'] = lang('Success.ci_laptop_price_updated_msg');
        } else {
            $Return['error']  = $this->dbFailMessage($LaptopPriceModel);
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
