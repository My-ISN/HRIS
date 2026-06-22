<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\ProductsModel;
use App\Models\LaptopUnitsModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class LaptopUnits extends BaseController
{
    public function index()
    {
        $session = \Config\Services::session();
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        $ProductsModel = new ProductsModel();

        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        if ($user_info['user_type'] != 'company') {
            if (!in_array('product1', staff_role_resource()) && !in_array('rent_plan', staff_role_resource()) && !in_array('laptop_unit1', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'Unit Laptop | ' . $xin_system['application_name'];
        $data['path_url'] = 'laptop_units';
        $data['breadcrumbs'] = 'Unit Laptop';

        // Load all product models from mas_laptop to populate select dropdown
        $data['products'] = $ProductsModel->orderBy('nama_laptop', 'ASC')->findAll();
        
        $data['subview'] = view('erp/inventory/key_laptop_units', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function unit_list()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        $db = \Config\Database::connect();
        $builder = $db->table('ci_laptop_units u');
        $builder->select('u.*, p.nama_laptop, p.kode_laptop');
        $builder->join('mas_laptop p', 'u.laptop_id = p.id', 'left');
        
        // Filter by company_id if needed
        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
        $builder->where('u.company_id', $company_id);
        $builder->orderBy('u.id', 'DESC');
        
        $query = $builder->get();
        $get_data = $query->getResultArray();

        $data = array();

        foreach ($get_data as $r) {
            $unit_id_encoded = uencode($r['id']);
            
            // Edit & Delete actions
            $edit = '';
            if (in_array('product3', staff_role_resource()) || in_array('laptop_unit3', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $edit = '<span data-toggle="tooltip" data-placement="top" title="Edit"><button type="button" class="btn icon-btn btn-sm btn-light-warning waves-effect waves-light btn-edit-unit" data-id="' . $r['id'] . '" data-token="' . $unit_id_encoded . '"><i class="feather icon-edit"></i></button></span>';
            }
            $delete = '';
            if (in_array('product4', staff_role_resource()) || in_array('laptop_unit4', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $delete = '<span data-toggle="tooltip" data-placement="top" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . $unit_id_encoded . '"><i class="feather icon-trash-2"></i></button></span>';
            }

            // Badges for Condition
            $condisi_badge = ($r['kondisi'] == 'Baru') 
                ? '<span class="badge badge-light-success">Baru</span>' 
                : '<span class="badge badge-light-warning">Bekas</span>';

            // Badges for Status
            $status = trim($r['status']);
            if ($status == 'Tersedia') {
                $status_badge = '<span class="badge badge-light-success">Tersedia</span>';
            } elseif ($status == 'Disewa') {
                $status_badge = '<span class="badge badge-light-info">Disewa</span>';
            } elseif ($status == 'Rusak') {
                $status_badge = '<span class="badge badge-light-danger">Rusak</span>';
            } else {
                $status_badge = '<span class="badge badge-light-secondary">' . esc($status) . '</span>';
            }

            $combhr = $edit . $delete;
            $action_html = '<div class="overlay-edit">' . $combhr . '</div>';

            $product_name_cell = esc($r['nama_laptop']) . '<br><small class="text-muted">' . esc($r['kode_laptop']) . '</small>' . $action_html;

            $data[] = array(
                $product_name_cell,
                esc($r['barcode']),
                esc($r['serial_number']),
                $condisi_badge,
                $status_badge,
                set_date_format($r['tanggal_masuk']),
                esc($r['catatan'] ?? '--')
            );
        }

        $output = array(
            "data" => $data
        );
        echo json_encode($output);
        exit();
    }

    public function store()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
            
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company' && !in_array('product2', staff_role_resource()) && !in_array('laptop_unit2', staff_role_resource())) {
                $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                $this->output($Return);
            }

            $rules = [
                'laptop_id' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Produk laptop wajib dipilih']
                ],
                'barcode' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Barcode/QR wajib diisi']
                ],
                'serial_number' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Serial Number wajib diisi']
                ],
                'kondisi' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Kondisi wajib diisi']
                ],
                'status' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Status wajib diisi']
                ],
                'tanggal_masuk' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Tanggal masuk wajib diisi']
                ]
            ];

            if (!$this->validate($rules)) {
                $Return['error'] = $validation->getError('laptop_id') 
                    ?: $validation->getError('barcode') 
                    ?: $validation->getError('serial_number') 
                    ?: $validation->getError('kondisi') 
                    ?: $validation->getError('status') 
                    ?: $validation->getError('tanggal_masuk');
                $this->output($Return);
            } else {
                $laptop_id = $this->request->getPost('laptop_id', FILTER_SANITIZE_NUMBER_INT);
                $barcode = $this->request->getPost('barcode', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $serial_number = $this->request->getPost('serial_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $kondisi = $this->request->getPost('kondisi', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $status = $this->request->getPost('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $tanggal_masuk = $this->request->getPost('tanggal_masuk', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $catatan = $this->request->getPost('catatan', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

                $LaptopUnitsModel = new LaptopUnitsModel();

                // Manual unique check for barcode
                $check = $LaptopUnitsModel->where('barcode', $barcode)->first();
                if ($check) {
                    $Return['error'] = "Barcode/QR sudah terdaftar untuk unit lain.";
                    $this->output($Return);
                }

                $UsersModel = new UsersModel();
                $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
                $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

                $data = [
                    'laptop_id' => $laptop_id,
                    'barcode' => $barcode,
                    'serial_number' => $serial_number,
                    'kondisi' => $kondisi,
                    'status' => $status,
                    'tanggal_masuk' => $tanggal_masuk,
                    'catatan' => $catatan,
                    'company_id' => $company_id,
                    'added_by' => $usession['sup_user_id'],
                    'created_at' => date('Y-m-d H:i:s'),
                ];

                $result = $LaptopUnitsModel->insert($data);
                $Return['csrf_hash'] = csrf_hash();
                if ($result) {
                    $Return['result'] = "Unit Laptop berhasil ditambahkan.";
                } else {
                    $Return['error'] = lang('Main.xin_error_msg');
                }
                $this->output($Return);
            }
        }
    }

    public function read_unit()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $id = $this->request->getGet('id', FILTER_SANITIZE_NUMBER_INT);
        $LaptopUnitsModel = new LaptopUnitsModel();
        $unit = $LaptopUnitsModel->find($id);

        if (!$unit) {
            $this->output(['error' => 'Data unit tidak ditemukan']);
        }

        // Add encoded token
        $unit['token'] = uencode($unit['id']);

        $this->output($unit);
    }

    public function update()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        if ($this->request->getPost('type') === 'edit_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
            
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company' && !in_array('product3', staff_role_resource()) && !in_array('laptop_unit3', staff_role_resource())) {
                $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                $this->output($Return);
            }

            $rules = [
                'token' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Token tidak valid']
                ],
                'laptop_id' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Produk laptop wajib dipilih']
                ],
                'barcode' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Barcode/QR wajib diisi']
                ],
                'serial_number' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Serial Number wajib diisi']
                ],
                'kondisi' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Kondisi wajib diisi']
                ],
                'status' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Status wajib diisi']
                ],
                'tanggal_masuk' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Tanggal masuk wajib diisi']
                ]
            ];

            if (!$this->validate($rules)) {
                $Return['error'] = $validation->getError('token')
                    ?: $validation->getError('laptop_id') 
                    ?: $validation->getError('barcode') 
                    ?: $validation->getError('serial_number') 
                    ?: $validation->getError('kondisi') 
                    ?: $validation->getError('status') 
                    ?: $validation->getError('tanggal_masuk');
                $this->output($Return);
            } else {
                $id = udecode($this->request->getPost('token', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
                $laptop_id = $this->request->getPost('laptop_id', FILTER_SANITIZE_NUMBER_INT);
                $barcode = $this->request->getPost('barcode', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $serial_number = $this->request->getPost('serial_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $kondisi = $this->request->getPost('kondisi', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $status = $this->request->getPost('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $tanggal_masuk = $this->request->getPost('tanggal_masuk', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $catatan = $this->request->getPost('catatan', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

                $LaptopUnitsModel = new LaptopUnitsModel();

                // Manual unique check for barcode excluding current ID
                $check = $LaptopUnitsModel->where('barcode', $barcode)->where('id !=', $id)->first();
                if ($check) {
                    $Return['error'] = "Barcode/QR sudah terdaftar untuk unit lain.";
                    $this->output($Return);
                }

                $data = [
                    'laptop_id' => $laptop_id,
                    'barcode' => $barcode,
                    'serial_number' => $serial_number,
                    'kondisi' => $kondisi,
                    'status' => $status,
                    'tanggal_masuk' => $tanggal_masuk,
                    'catatan' => $catatan,
                    'updated_at' => date('Y-m-d H:i:s'),
                ];

                $result = $LaptopUnitsModel->update($id, $data);
                $Return['csrf_hash'] = csrf_hash();
                if ($result) {
                    $Return['result'] = "Unit Laptop berhasil diperbarui.";
                } else {
                    $Return['error'] = lang('Main.xin_error_msg');
                }
                $this->output($Return);
            }
        }
    }

    public function delete()
    {
        if ($this->request->getPost('type') === 'delete_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
            $session = \Config\Services::session();
            
            if (!$session->has('sup_username')) {
                return redirect()->to(site_url('erp/login'));
            }

            $usession = $session->get('sup_username');
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company' && !in_array('product4', staff_role_resource()) && !in_array('laptop_unit4', staff_role_resource())) {
                $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                $this->output($Return);
            }

            $id = udecode($this->request->getPost('_token', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
            $LaptopUnitsModel = new LaptopUnitsModel();
            
            $result = $LaptopUnitsModel->delete($id);
            $Return['csrf_hash'] = csrf_hash();
            
            if ($result) {
                $Return['result'] = "Unit Laptop berhasil dihapus.";
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }
            
            $this->output($Return);
        }
    }
}
