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
            ->findAll();

        $roleRes   = staff_role_resource();
        $isComp    = in_array($user_info['user_type'] ?? '', ['company', 'super_user']);
        $canEdit   = $isComp || in_array('rental3', $roleRes) || in_array('rent_plan', $roleRes) || in_array('rental1', $roleRes) || in_array('rak_dokumen3', $roleRes) || ($user_info['user_type'] === 'staff');
        $canDelete = $isComp || in_array('rental4', $roleRes) || in_array('rent_plan', $roleRes) || in_array('rental1', $roleRes) || in_array('rak_dokumen4', $roleRes) || ($user_info['user_type'] === 'staff');

        $warnaMap = [
            'biru'   => ['label' => 'Biru',   'bg' => '#eff6ff', 'border' => '#93c5fd', 'text' => '#1d4ed8', 'dot' => '#2563eb'],
            'hijau'  => ['label' => 'Hijau',  'bg' => '#f0fdf4', 'border' => '#86efac', 'text' => '#15803d', 'dot' => '#16a34a'],
            'merah'  => ['label' => 'Merah',  'bg' => '#fef2f2', 'border' => '#fca5a5', 'text' => '#b91c1c', 'dot' => '#dc2626'],
            'kuning' => ['label' => 'Kuning', 'bg' => '#fefce8', 'border' => '#fde047', 'text' => '#a16207', 'dot' => '#ca8a04'],
            'jingga' => ['label' => 'Jingga', 'bg' => '#fff7ed', 'border' => '#fdba74', 'text' => '#c2410c', 'dot' => '#ea580c'],
            'ungu'   => ['label' => 'Ungu',   'bg' => '#faf5ff', 'border' => '#d8b4fe', 'text' => '#7e22ce', 'dot' => '#9333ea'],
            'nila'   => ['label' => 'Nila',   'bg' => '#eef2ff', 'border' => '#a5b4fc', 'text' => '#3730a3', 'dot' => '#4f46e5'],
        ];

        // Group rows per nama_rak agar tidak dobel
        $grouped = [];
        foreach ($rows as $r) {
            $nama = trim($r['nama_rak']);
            if (!isset($grouped[$nama])) {
                $grouped[$nama] = [
                    'nama_rak' => $nama,
                    'colors'   => [],
                    'ids'      => [],
                ];
            }
            $w = strtolower(trim($r['warna']));
            if (!in_array($w, $grouped[$nama]['colors'])) {
                $grouped[$nama]['colors'][] = $w;
            }
            $grouped[$nama]['ids'][] = (int)$r['rak_id'];
        }

        // Urutkan nomor rak secara natural (Rak 01, Rak 02, ... Rak 10, dst)
        uksort($grouped, 'strnatcasecmp');

        $colorOrder = ['biru', 'hijau', 'merah', 'kuning', 'jingga', 'ungu', 'nila'];

        $data = [];
        foreach ($grouped as $item) {
            usort($item['colors'], function ($a, $b) use ($colorOrder) {
                $posA = array_search($a, $colorOrder);
                $posB = array_search($b, $colorOrder);
                return ($posA !== false ? $posA : 99) <=> ($posB !== false ? $posB : 99);
            });

            $badges = [];
            foreach ($item['colors'] as $col) {
                $cfg = $warnaMap[$col] ?? [
                    'label'  => ucfirst($col),
                    'bg'     => '#f8fafc',
                    'border' => '#e2e8f0',
                    'text'   => '#475569',
                    'dot'    => '#64748b'
                ];
                $badges[] = '<span class="badge d-inline-flex align-items-center" style="background:' . $cfg['bg'] . '; color:' . $cfg['text'] . '; border:1px solid ' . $cfg['border'] . '; font-size:12px; font-weight:600; padding:5px 10px; border-radius:6px; margin:2px 4px 2px 0;">'
                    . '<span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:' . $cfg['dot'] . '; margin-right:6px;"></span>'
                    . $cfg['label']
                    . '</span>';
            }

            $editId = !empty($item['ids']) ? reset($item['ids']) : 0;
            $allIdsStr = implode(',', $item['ids']);

            $edit = $canEdit
                ? '<span data-toggle="tooltip" title="Edit"><button type="button"
                        class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light btn-edit-rak"
                        data-id="'     . uencode($allIdsStr)      . '"
                        data-nama="'   . esc($item['nama_rak'])   . '"
                        data-warna="'  . esc(implode(',', $item['colors'])) . '"
                        ><i class="feather icon-edit"></i></button></span>'
                : '';

            $delete = $canDelete
                ? '<span data-toggle="tooltip" title="Hapus"><button type="button"
                        class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete"
                        data-toggle="modal" data-target=".delete-modal"
                        data-record-id="' . uencode($allIdsStr) . '"
                        ><i class="feather icon-trash-2"></i></button></span>'
                : '';

            $actionHtml = trim($edit . ' ' . $delete);

            $data[] = [
                '<span data-order="' . esc($item['nama_rak']) . '"><strong style="font-size:13px; color:#1e293b;"><i class="feather icon-archive text-primary mr-1.5"></i> ' . esc($item['nama_rak']) . '</strong></span>',
                '<div class="d-flex flex-wrap align-items-center">' . implode('', $badges) . '</div>',
                $actionHtml ?: '<span class="text-muted">-</span>',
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
            $warnas = array_values(array_filter($warnas));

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

            $rawToken = udecode($post['token'] ?? '');
            $ids      = array_filter(array_map('intval', explode(',', $rawToken)));
            $nama     = trim($post['nama_rak'] ?? '');
            $warnas   = $post['warna'] ?? [];

            if (!is_array($warnas)) {
                $warnas = explode(',', $warnas);
            }
            $warnas = array_values(array_filter($warnas));

            if (empty($ids) || empty($nama) || empty($warnas)) {
                $Return['error'] = 'Data tidak lengkap.';
                return $this->response->setJSON($Return);
            }

            $companyId = $this->_companyId($usession, $user_info);
            $RakModel  = new RakModel();
            $existingRows = $RakModel->whereIn('rak_id', $ids)->findAll();

            $existingColors = [];
            foreach ($existingRows as $row) {
                $existingColors[strtolower(trim($row['warna']))] = (int)$row['rak_id'];
            }

            // 1. Update nama_rak untuk warna yang masih ada
            foreach ($existingColors as $col => $rId) {
                if (in_array($col, $warnas)) {
                    $RakModel->update($rId, [
                        'nama_rak'   => $nama,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                } else {
                    // Warna dihapus oleh user
                    $RakModel->delete($rId);
                }
            }

            // 2. Tambah warna baru yang belum ada di database
            foreach ($warnas as $warna) {
                $w = strtolower(trim($warna));
                if (!isset($existingColors[$w])) {
                    $RakModel->insert([
                        'company_id' => $companyId,
                        'nama_rak'   => $nama,
                        'warna'      => $w,
                        'created_by' => $usession['sup_user_id'],
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            $Return['result'] = 'Rak "' . $nama . '" berhasil diperbarui.';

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

            $rawToken = udecode($post['_token'] ?? '');
            $ids      = array_filter(array_map('intval', explode(',', $rawToken)));

            if (empty($ids)) {
                $Return['error'] = 'ID tidak valid.';
                return $this->response->setJSON($Return);
            }

            $RakModel = new RakModel();
            $RakModel->whereIn('rak_id', $ids)->delete();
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
