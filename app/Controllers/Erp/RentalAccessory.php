<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\RentalAccessoryModel;

class RentalAccessory extends BaseController
{
    private function _guard()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'] ?? null)->first();
        if (!$user_info || !in_array($user_info['user_type'], ['company', 'staff', 'super_user'])) {
            return redirect()->to(site_url('erp/desk'));
        }
        return $user_info;
    }

    private function _companyId($user_info, $usession)
    {
        return $user_info['user_type'] === 'staff'
            ? $user_info['company_id']
            : $usession['sup_user_id'];
    }

    // ── INDEX ──────────────────────────────────────────────────────
    public function index()
    {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $user_info  = $this->_guard();
        if ($user_info instanceof \CodeIgniter\HTTP\RedirectResponse) return $user_info;

        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Aksesoris Rental | ' . $xin_system['application_name'];
        $data['path_url']    = 'rental_accessories';
        $data['breadcrumbs'] = 'Aksesoris Rental';
        $data['user_info']   = $user_info;
        $data['subview']     = view('erp/rent_plan/key_accessories', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ── LIST (DataTable AJAX) ──────────────────────────────────────
    public function list()
    {
        $session   = \Config\Services::session();
        $usession  = $session->get('sup_username');
        $user_info = $this->_guard();
        if ($user_info instanceof \CodeIgniter\HTTP\RedirectResponse) return $user_info;

        $company_id = $this->_companyId($user_info, $usession);
        $model      = new RentalAccessoryModel();
        $rows       = $model->where('company_id', $company_id)->orderBy('id', 'DESC')->findAll();

        $data = [];
        foreach ($rows as $r) {
            $badgePublish = $r['is_published']
                ? '<span class="badge badge-light-success">Aktif</span>'
                : '<span class="badge badge-light-danger">Non-aktif</span>';

            $btnEdit = '<button type="button" class="btn icon-btn btn-sm btn-light-primary"
                data-toggle="modal" data-target=".edit-modal-data"
                data-field_id="' . uencode($r['id']) . '">
                <i class="feather icon-edit"></i></button>';

            $btnToggle = '<button type="button" class="btn icon-btn btn-sm '
                . ($r['is_published'] ? 'btn-light-warning' : 'btn-light-success')
                . ' btn-toggle-publish" data-id="' . uencode($r['id']) . '"
                title="' . ($r['is_published'] ? 'Nonaktifkan' : 'Aktifkan') . '">
                <i class="feather ' . ($r['is_published'] ? 'icon-eye-off' : 'icon-eye') . '"></i></button>';

            $btnDel = '<button type="button" class="btn icon-btn btn-sm btn-light-danger delete"
                data-toggle="modal" data-target=".delete-modal"
                data-record-id="' . uencode($r['id']) . '">
                <i class="feather icon-trash-2"></i></button>';

            $data[] = [
                esc($r['kode']),
                esc($r['nama']),
                'Rp ' . number_format($r['harga_sewa'], 0, ',', '.'),
                esc($r['deskripsi'] ?? '-'),
                $badgePublish,
                $btnEdit . ' ' . $btnToggle . ' ' . $btnDel,
            ];
        }
        echo json_encode(['data' => $data]);
        exit;
    }

    // ── STORE (Add) ────────────────────────────────────────────────
    public function store()
    {
        $session   = \Config\Services::session();
        $usession  = $session->get('sup_username');
        $user_info = $this->_guard();
        $Return    = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

        if ($user_info instanceof \CodeIgniter\HTTP\RedirectResponse) {
            $Return['error'] = 'Unauthorized';
            echo json_encode($Return); exit;
        }

        $nama = trim($this->request->getPost('nama'));
        $harga = (int)$this->request->getPost('harga_sewa');

        if (empty($nama)) {
            $Return['error'] = 'Nama aksesoris wajib diisi.';
            echo json_encode($Return); exit;
        }

        $company_id = $this->_companyId($user_info, $usession);
        $model      = new RentalAccessoryModel();

        // Auto-generate kode
        $last = $model->where('company_id', $company_id)->orderBy('id', 'DESC')->first();
        $lastNum = $last ? (int)substr($last['kode'], 3) : 0;
        $kode = 'AKS' . str_pad($lastNum + 1, 3, '0', STR_PAD_LEFT);

        $result = $model->insert([
            'company_id'   => $company_id,
            'kode'         => $kode,
            'nama'         => $nama,
            'harga_sewa'   => $harga,
            'deskripsi'    => trim($this->request->getPost('deskripsi') ?? ''),
            'is_published' => 1,
        ]);

        $Return['csrf_hash'] = csrf_hash();
        $Return[$result ? 'result' : 'error'] = $result
            ? 'Aksesoris berhasil ditambahkan.'
            : 'Gagal menyimpan data.';
        echo json_encode($Return); exit;
    }

    // ── READ (for edit modal) ──────────────────────────────────────
    public function read()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) return redirect()->to(site_url('erp/login'));

        $id   = udecode($this->request->getGet('field_id'));
        $data = ['field_id' => uencode($id)];
        return view('erp/rent_plan/dialog_accessories', $data);
    }

    // ── UPDATE ─────────────────────────────────────────────────────
    public function update()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        $id     = udecode($this->request->getPost('acc_id'));
        $model  = new RentalAccessoryModel();

        if (!$id || !$model->find($id)) {
            $Return['error'] = 'Data tidak ditemukan.';
            echo json_encode($Return); exit;
        }

        $nama = trim($this->request->getPost('nama'));
        if (empty($nama)) {
            $Return['error'] = 'Nama aksesoris wajib diisi.';
            echo json_encode($Return); exit;
        }

        $result = $model->update($id, [
            'nama'         => $nama,
            'harga_sewa'   => (int)$this->request->getPost('harga_sewa'),
            'deskripsi'    => trim($this->request->getPost('deskripsi') ?? ''),
            'is_published' => (int)$this->request->getPost('is_published'),
        ]);

        $Return['csrf_hash'] = csrf_hash();
        $Return[$result ? 'result' : 'error'] = $result
            ? 'Aksesoris berhasil diperbarui.'
            : 'Gagal memperbarui data.';
        echo json_encode($Return); exit;
    }

    // ── TOGGLE PUBLISH ─────────────────────────────────────────────
    public function toggle_publish()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        $id     = udecode($this->request->getPost('id'));
        $model  = new RentalAccessoryModel();
        $row    = $model->find($id);

        if (!$row) {
            $Return['error'] = 'Data tidak ditemukan.';
            echo json_encode($Return); exit;
        }

        $newStatus = $row['is_published'] ? 0 : 1;
        $model->update($id, ['is_published' => $newStatus]);
        $Return['csrf_hash'] = csrf_hash();
        $Return['result']    = $newStatus ? 'Aksesoris diaktifkan.' : 'Aksesoris dinonaktifkan.';
        $Return['new_status'] = $newStatus;
        echo json_encode($Return); exit;
    }

    // ── DELETE ─────────────────────────────────────────────────────
    public function delete()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        $id     = udecode($this->request->getGet('_token'));
        $model  = new RentalAccessoryModel();

        if (!$id) {
            $Return['error'] = 'ID tidak valid.';
            echo json_encode($Return); exit;
        }

        $result = $model->delete($id);
        $Return['csrf_hash'] = csrf_hash();
        $Return[$result ? 'result' : 'error'] = $result
            ? 'Aksesoris berhasil dihapus.'
            : 'Gagal menghapus data.';
        echo json_encode($Return); exit;
    }
}
