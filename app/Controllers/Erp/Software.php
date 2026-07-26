<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SoftwareModel;
use App\Models\SystemModel;
use App\Models\UsersModel;

class Software extends BaseController
{
    protected $SoftwareModel;
    protected $SystemModel;
    protected $UsersModel;
    protected $session;
    protected $usession;
    protected $db;

    public function __construct()
    {
        $this->SoftwareModel = new SoftwareModel();
        $this->SystemModel   = new SystemModel();
        $this->UsersModel    = new UsersModel();
        $this->session       = \Config\Services::session();
        $this->usession      = $this->session->get('sup_username');
        $this->db            = \Config\Database::connect();
    }

    private function checkLogin()
    {
        if (!$this->session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        return null;
    }

    private function getUserInfo()
    {
        return $this->UsersModel->where('user_id', $this->usession['sup_user_id'])->first();
    }

    private function getCompanyId($user_info)
    {
        return ($user_info['user_type'] == 'company')
            ? $user_info['user_id']
            : $user_info['company_id'];
    }

    // ===========================
    // INDEX - Daftar Software
    // ===========================
    public function index()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;

        $user_info  = $this->getUserInfo();
        $company_id = $this->getCompanyId($user_info);
        $xin_system = $this->SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Software | ' . $xin_system['application_name'];
        $data['breadcrumbs'] = 'Daftar Software';
        $data['path_url']    = 'software_list';
        $data['user_info']   = $user_info;
        if ($user_info['user_type'] !== 'company') {
            if (!in_array('software1', staff_role_resource())) {
                $this->session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $data['is_company']  = ($user_info['user_type'] === 'company' || in_array('software2', staff_role_resource()));

        $search = $this->request->getVar('search');
        $category = $this->request->getVar('category');

        // Ambil semua software untuk statistik (global company_id=0 + milik perusahaan ini)
        $all_software_query = $this->SoftwareModel
            ->groupStart()
                ->where('company_id', 0)
                ->orWhere('company_id', $company_id)
            ->groupEnd()
            ->where('is_active', 1);
        $data['all_software'] = $all_software_query->findAll();

        // Ambil data software terpaginasi dengan filter
        $software_query = $this->SoftwareModel
            ->groupStart()
                ->where('company_id', 0)
                ->orWhere('company_id', $company_id)
            ->groupEnd()
            ->where('is_active', 1);

        if (!empty($search)) {
            $software_query->like('name', $search);
        }
        if (!empty($category)) {
            $software_query->where('category', $category);
        }

        $data['software_list'] = $software_query->orderBy('category', 'ASC')
            ->orderBy('name', 'ASC')
            ->paginate(10, 'default');

        $data['pager'] = $this->SoftwareModel->pager;
        $data['search'] = $search;
        $data['category'] = $category;

        $data['subview'] = view('erp/software/software_list', $data);
        return view('erp/layout/layout_main_company', $data);
    }

    // ===========================
    // TAMBAH SOFTWARE (AJAX POST)
    // ===========================
    public function add()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;

        $user_info  = $this->getUserInfo();
        if ($user_info['user_type'] !== 'company') {
            if (!in_array('software2', staff_role_resource())) {
                return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
            }
        }

        $company_id = $this->getCompanyId($user_info);
        $name         = trim($this->request->getPost('name'));
        $description  = trim($this->request->getPost('description'));
        $category     = trim($this->request->getPost('category'));
        $version      = trim($this->request->getPost('version'));
        $download_link = trim($this->request->getPost('download_link'));
        $icon         = trim($this->request->getPost('icon')) ?: 'package';

        if (empty($name) || empty($download_link)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nama dan link download wajib diisi.']);
        }

        $this->SoftwareModel->insert([
            'company_id'    => $company_id,
            'name'          => $name,
            'description'   => $description,
            'category'      => $category,
            'version'       => $version,
            'download_link' => $download_link,
            'icon'          => $icon,
            'is_active'     => 1,
        ]);

        return $this->response->setJSON(['success' => true, 'message' => 'Software berhasil ditambahkan.']);
    }

    // ===========================
    // EDIT SOFTWARE (GET - ambil data)
    // ===========================
    public function get_detail($id)
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;

        $user_info = $this->getUserInfo();
        if ($user_info['user_type'] !== 'company') {
            if (!in_array('software2', staff_role_resource())) {
                return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
            }
        }

        $software = $this->SoftwareModel->find($id);
        if (!$software) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data tidak ditemukan.']);
        }

        return $this->response->setJSON(['success' => true, 'data' => $software]);
    }

    // ===========================
    // UPDATE SOFTWARE (AJAX POST)
    // ===========================
    public function update()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;

        $user_info = $this->getUserInfo();
        if ($user_info['user_type'] !== 'company') {
            if (!in_array('software2', staff_role_resource())) {
                return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
            }
        }

        $id           = (int)$this->request->getPost('id');
        $name         = trim($this->request->getPost('name'));
        $description  = trim($this->request->getPost('description'));
        $category     = trim($this->request->getPost('category'));
        $version      = trim($this->request->getPost('version'));
        $download_link = trim($this->request->getPost('download_link'));
        $icon         = trim($this->request->getPost('icon')) ?: 'package';

        if (empty($name) || empty($download_link)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nama dan link download wajib diisi.']);
        }

        $this->SoftwareModel->update($id, [
            'name'          => $name,
            'description'   => $description,
            'category'      => $category,
            'version'       => $version,
            'download_link' => $download_link,
            'icon'          => $icon,
        ]);

        return $this->response->setJSON(['success' => true, 'message' => 'Software berhasil diperbarui.']);
    }

    // ===========================
    // HAPUS SOFTWARE (AJAX POST)
    // ===========================
    public function delete()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;

        $user_info = $this->getUserInfo();
        if ($user_info['user_type'] !== 'company') {
            if (!in_array('software2', staff_role_resource())) {
                return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
            }
        }

        $id = (int)$this->request->getPost('id');
        $this->SoftwareModel->delete($id);

        return $this->response->setJSON(['success' => true, 'message' => 'Software berhasil dihapus.']);
    }
}
