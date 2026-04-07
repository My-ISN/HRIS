<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\RakModel;

class Rak extends BaseController
{
    // ─── Auth helper ────────────────────────────────────────────
    private function _auth(): array
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            redirect()->to(site_url('erp/login'))->send();
            exit;
        }
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        return [$usession, $user_info];
    }

    private function _companyId(array $usession, array $user_info): int
    {
        return ($user_info['user_type'] === 'staff')
            ? (int)$user_info['company_id']
            : (int)$usession['sup_user_id'];
    }

    // ─── GET /erp/rak ────────────────────────────────────────────
    public function index()
    {
        [$usession, $user_info] = $this->_auth();

        if (!in_array($user_info['user_type'], ['company', 'staff'])) {
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Rak Dokumen | ' . $xin_system['application_name'];
        $data['path_url']    = 'rak_dokumen';
        $data['breadcrumbs'] = 'Rak Dokumen';
        $data['subview']     = view('erp/rak/key_rak', $data);

        return view('erp/layout/layout_main', $data);
    }

    // ─── GET /erp/rak/list  (DataTable AJAX) ─────────────────────
    public function list()
    {
        [$usession, $user_info] = $this->_auth();
        $companyId = $this->_companyId($usession, $user_info);

        $RakModel = new RakModel();
        $rows = $RakModel
            ->where('company_id', $companyId)
            ->orderBy('rak_id', 'DESC')
            ->findAll();

        $isComp    = ($user_info['user_type'] === 'company');
        $canEdit   = $isComp || in_array('rak_dokumen3', staff_role_resource());
        $canDelete = $isComp || in_array('rak_dokumen4', staff_role_resource());

        $warnaLabel = [
            'merah'  => '<span class="badge" style="background:#e74c3c;color:#fff">🔴 Merah</span>',
            'jingga' => '<span class="badge" style="background:#e67e22;color:#fff">🟠 Jingga</span>',
            'kuning' => '<span class="badge" style="background:#f1c40f;color:#333">🟡 Kuning</span>',
            'hijau'  => '<span class="badge" style="background:#2ecc71;color:#fff">🟢 Hijau</span>',
            'biru'   => '<span class="badge" style="background:#3498db;color:#fff">🔵 Biru</span>',
            'nila'   => '<span class="badge" style="background:#2c3e8c;color:#fff">🟣 Nila</span>',
            'ungu'   => '<span class="badge" style="background:#9b59b6;color:#fff">🟣 Ungu</span>',
        ];

        $data = [];
        foreach ($rows as $r) {
            $warnaBadge = $warnaLabel[$r['warna']] ?? ucfirst($r['warna']);

            $edit = $canEdit
                ? '<span data-toggle="tooltip" title="Edit"><button type="button"
                        class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light btn-edit-rak"
                        data-id="'     . uencode($r['rak_id'])   . '"
                        data-nama="'   . esc($r['nama_rak'])      . '"
                        data-warna="'  . esc($r['warna'])         . '"
                        ><i class="feather icon-edit"></i></button></span>'
                : '';

            $delete = $canDelete
                ? '<span data-toggle="tooltip" title="Hapus"><button type="button"
                        class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete"
                        data-toggle="modal" data-target=".delete-modal"
                        data-record-id="' . uencode($r['rak_id']) . '"
                        ><i class="feather icon-trash-2"></i></button></span>'
                : '';

            $data[] = [
                esc($r['nama_rak']),
                $warnaBadge,
                $edit . ' ' . $delete,
            ];
        }

        echo json_encode(['data' => $data]);
        exit;
    }

    // ─── POST /erp/rak/store ──────────────────────────────────────
    public function store()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            $post = $this->request->getPost();
            if (($post['type_action'] ?? '') !== 'add_record') {
                $Return['error'] = 'Request tidak valid.';
                return $this->response->setJSON($Return);
            }

            $nama   = trim($post['nama_rak'] ?? '');
            $warnas = $post['warna'] ?? []; // array warna

            if (!is_array($warnas)) $warnas = [$warnas];
            $warnas = array_filter($warnas);

            if (empty($nama)) {
                $Return['error'] = 'Nama rak wajib diisi.';
                return $this->response->setJSON($Return);
            }
            if (empty($warnas)) {
                $Return['error'] = 'Pilih minimal 1 warna.';
                return $this->response->setJSON($Return);
            }

            $companyId = $this->_companyId($usession, $user_info);
            $RakModel  = new RakModel();

            foreach ($warnas as $warna) {
                $RakModel->insert([
                    'company_id' => $companyId,
                    'nama_rak'   => $nama,
                    'warna'      => $warna,
                    'created_by' => $usession['sup_user_id'],
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $jumlah = count($warnas);
            $Return['result'] = 'Rak "' . $nama . '" berhasil ditambahkan (' . $jumlah . ' warna).';

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }

    // ─── POST /erp/rak/update ─────────────────────────────────────
    public function update()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            $post = $this->request->getPost();
            if (($post['type_action'] ?? '') !== 'edit_record') {
                $Return['error'] = 'Request tidak valid.';
                return $this->response->setJSON($Return);
            }

            $id    = (int)udecode($post['token'] ?? '');
            $nama  = trim($post['nama_rak'] ?? '');
            $warna = $post['warna'] ?? '';

            if ($id <= 0 || empty($nama) || empty($warna)) {
                $Return['error'] = 'Data tidak lengkap.';
                return $this->response->setJSON($Return);
            }

            $RakModel = new RakModel();
            $RakModel->update($id, [
                'nama_rak'   => $nama,
                'warna'      => $warna,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $Return['result'] = 'Rak berhasil diperbarui.';

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }

    // ─── POST /erp/rak/delete ─────────────────────────────────────
    public function delete()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            $post = $this->request->getPost();
            if (($post['type'] ?? '') !== 'delete_record') {
                $Return['error'] = 'Request tidak valid.';
                return $this->response->setJSON($Return);
            }
            $id = (int)udecode($post['_token'] ?? '');
            if ($id <= 0) {
                $Return['error'] = 'ID tidak valid.';
                return $this->response->setJSON($Return);
            }

            $RakModel = new RakModel();
            $RakModel->delete($id);
            $Return['result'] = 'Rak berhasil dihapus.';

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }

    // ─── GET /erp/rak/all  (untuk dropdown di form penyewa) ──────
    public function all()
    {
        [$usession, $user_info] = $this->_auth();
        $companyId = $this->_companyId($usession, $user_info);
        $RakModel  = new RakModel();
        $list = $RakModel->where('company_id', $companyId)->orderBy('nama_rak', 'ASC')->findAll();
        return $this->response->setJSON(['data' => $list]);
    }
}
