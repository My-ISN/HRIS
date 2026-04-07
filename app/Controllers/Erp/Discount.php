<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\DiscountModel;

class Discount extends BaseController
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

    // ─── GET /erp/diskon ────────────────────────────────────────
    public function index()
    {
        [$usession, $user_info] = $this->_auth();

        if (!in_array($user_info['user_type'], ['company', 'staff'])) {
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Diskon Rental | ' . $xin_system['application_name'];
        $data['path_url']    = 'diskon_rental';
        $data['breadcrumbs'] = 'Diskon Rental';
        $data['subview']     = view('erp/discount/key_discount', $data);

        return view('erp/layout/layout_main', $data);
    }

    // ─── GET /erp/diskon/list  (DataTable AJAX) ─────────────────
    public function list()
    {
        [$usession, $user_info] = $this->_auth();
        $companyId = $this->_companyId($usession, $user_info);

        $DiscountModel = new DiscountModel();
        $rows = $DiscountModel
            ->where('company_id', $companyId)
            ->orderBy('discount_id', 'DESC')
            ->findAll();

        $isComp = ($user_info['user_type'] === 'company');
        $canEdit   = $isComp || in_array('product_category3', staff_role_resource());
        $canDelete = $isComp || in_array('product_category4', staff_role_resource());

        $data = [];
        foreach ($rows as $r) {
            // Nilai diskon
            $nilaiDiskon = ($r['type'] === 'persen')
                ? number_format((float)$r['value'], 0, ',', '.') . '%'
                : 'Rp ' . number_format((float)$r['value'], 0, ',', '.');

            // Status + expired badge
            $today   = date('Y-m-d');
            $expired = !empty($r['expired_date']) && $r['expired_date'] < $today;

            if ($expired) {
                $statusBadge = '<span class="badge badge-secondary">Expired</span>';
            } elseif ($r['status'] === 'aktif') {
                $statusBadge = '<span class="badge badge-success">Aktif</span>';
            } else {
                $statusBadge = '<span class="badge badge-danger">Nonaktif</span>';
            }

            // Expired date
            $expiredStr = !empty($r['expired_date'])
                ? date('d M Y', strtotime($r['expired_date']))
                : '<span class="text-muted">—</span>';

            // Action buttons
            $edit = $canEdit
                ? '<span data-toggle="tooltip" title="Edit"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light btn-edit-diskon"
                        data-id="' . uencode($r['discount_id']) . '"
                        data-name="' . esc($r['name']) . '"
                        data-type="' . esc($r['type']) . '"
                        data-value="' . esc($r['value']) . '"
                        data-min_sewa="' . esc($r['min_sewa']) . '"
                        data-max_diskon="' . esc($r['max_diskon']) . '"
                        data-expired="' . esc($r['expired_date'] ?? '') . '"
                        data-status="' . esc($r['status']) . '"
                        data-keterangan="' . esc($r['keterangan'] ?? '') . '"
                        ><i class="feather icon-edit"></i></button></span>'
                : '';

            $delete = $canDelete
                ? '<span data-toggle="tooltip" title="Hapus"><button type="button"
                        class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete"
                        data-toggle="modal" data-target=".delete-modal"
                        data-record-id="' . uencode($r['discount_id']) . '"
                        ><i class="feather icon-trash-2"></i></button></span>'
                : '';

            $name = ($canEdit || $canDelete)
                ? $r['name'] . '<div class="overlay-edit">' . $edit . $delete . '</div>'
                : $r['name'];

            $data[] = [
                $name,
                ucfirst($r['type']),
                $nilaiDiskon,
                $expiredStr,
                $statusBadge,
                $edit . ' ' . $delete,
            ];
        }

        echo json_encode(['data' => $data]);
        exit;
    }

    // ─── POST /erp/diskon/store ──────────────────────────────────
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

            $name       = trim($post['name']      ?? '');
            $type       = $post['disc_type']       ?? 'persen';
            $value      = (float)str_replace(['.', ','], ['', '.'], $post['value'] ?? 0);
            $minSewa    = (float)str_replace(['.', ','], ['', '.'], $post['min_sewa']   ?? 0);
            $maxDiskon  = (float)str_replace(['.', ','], ['', '.'], $post['max_diskon'] ?? 0);
            $expired    = trim($post['expired_date'] ?? '') ?: null;
            $status     = $post['status']     ?? 'aktif';
            $keterangan = trim($post['keterangan'] ?? '');

            if (empty($name)) {
                $Return['error'] = 'Nama diskon wajib diisi.';
                return $this->response->setJSON($Return);
            }
            if ($value <= 0) {
                $Return['error'] = 'Nilai diskon harus lebih dari 0.';
                return $this->response->setJSON($Return);
            }
            if ($type === 'persen' && $value > 100) {
                $Return['error'] = 'Persentase diskon tidak boleh lebih dari 100%.';
                return $this->response->setJSON($Return);
            }

            $companyId = $this->_companyId($usession, $user_info);

            $DiscountModel = new DiscountModel();
            $result = $DiscountModel->insert([
                'company_id'   => $companyId,
                'name'         => $name,
                'type'         => $type,
                'value'        => $value,
                'min_sewa'     => $minSewa,
                'max_diskon'   => $maxDiskon,
                'expired_date' => $expired,
                'status'       => $status,
                'keterangan'   => $keterangan,
                'created_by'   => $usession['sup_user_id'],
                'created_at'   => date('Y-m-d H:i:s'),
            ]);

            if ($result) {
                $Return['result'] = 'Diskon "' . $name . '" berhasil ditambahkan.';
            } else {
                $Return['error'] = 'Gagal menyimpan data.';
            }

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }

    // ─── POST /erp/diskon/update ─────────────────────────────────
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

            $id         = (int)udecode($post['token'] ?? '');
            $name       = trim($post['name']      ?? '');
            $type       = $post['disc_type']       ?? 'persen';
            $value      = (float)str_replace(['.', ','], ['', '.'], $post['value'] ?? 0);
            $minSewa    = (float)str_replace(['.', ','], ['', '.'], $post['min_sewa']   ?? 0);
            $maxDiskon  = (float)str_replace(['.', ','], ['', '.'], $post['max_diskon'] ?? 0);
            $expired    = trim($post['expired_date'] ?? '') ?: null;
            $status     = $post['status']     ?? 'aktif';
            $keterangan = trim($post['keterangan'] ?? '');

            if ($id <= 0 || empty($name) || $value <= 0) {
                $Return['error'] = 'Data tidak lengkap.';
                return $this->response->setJSON($Return);
            }

            $DiscountModel = new DiscountModel();
            $DiscountModel->update($id, [
                'name'         => $name,
                'type'         => $type,
                'value'        => $value,
                'min_sewa'     => $minSewa,
                'max_diskon'   => $maxDiskon,
                'expired_date' => $expired,
                'status'       => $status,
                'keterangan'   => $keterangan,
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);

            $Return['result'] = 'Diskon berhasil diperbarui.';

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }

    // ─── POST /erp/diskon/delete ─────────────────────────────────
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

            $DiscountModel = new DiscountModel();
            $DiscountModel->delete($id);
            $Return['result'] = 'Diskon berhasil dihapus.';

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }

    // ─── GET /erp/diskon/aktif  (untuk dropdown di form sewa) ───
    public function aktif()
    {
        [$usession, $user_info] = $this->_auth();
        $companyId     = $this->_companyId($usession, $user_info);
        $DiscountModel = new DiscountModel();
        $list = $DiscountModel->getActiveByCompany($companyId);
        return $this->response->setJSON(['data' => $list]);
    }
}
