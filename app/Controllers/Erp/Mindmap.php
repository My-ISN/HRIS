<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\MindmapModel;

class Mindmap extends BaseController
{
    private function _auth(): array
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            redirect()->to(site_url('erp/login'))->send(); exit;
        }
        $user = (new UsersModel())->where('user_id', $usession['sup_user_id'])->first();
        return [$usession, $user];
    }

    private function _companyId(array $sess, array $user): int
    {
        return ($user['user_type'] === 'staff') ? (int)$user['company_id'] : (int)$sess['sup_user_id'];
    }

    private function _isCompany(array $user): bool
    {
        return $user['user_type'] === 'company';
    }

    /** Check role resource permission */
    private function _can(string $perm, array $user): bool
    {
        if ($this->_isCompany($user)) return true;
        return in_array($perm, staff_role_resource());
    }

    /** Redirect with error if no permission */
    private function _denyIfCant(string $perm, array $user)
    {
        if (!$this->_can($perm, $user)) {
            $session = \Config\Services::session();
            $session->setFlashdata('unauthorized_module', 'Anda tidak memiliki akses ke Mind Map.');
            redirect()->to(site_url('erp/desk'))->send(); exit;
        }
    }

    // ── GET /erp/mindmap ─────────────────────────────────────────
    public function index()
    {
        [$sess, $user] = $this->_auth();
        $this->_denyIfCant('mindmap', $user);
        $this->_denyIfCant('mindmap_view', $user);

        $companyId = $this->_companyId($sess, $user);
        $isCompany = $this->_isCompany($user);
        $sys       = (new SystemModel())->where('setting_id', 1)->first();
        $model     = new MindmapModel();
        $maps      = $model->getByUser((int)$sess['sup_user_id'], $companyId, $isCompany);

        $data = [
            'title'        => 'Mind Map | ' . $sys['application_name'],
            'path_url'     => 'mindmap',
            'breadcrumbs'  => 'Mind Map',
            'maps'         => $maps,
            'canAdd'       => $this->_can('mindmap_add', $user),
            'canEdit'      => $this->_can('mindmap_edit', $user),
            'canDelete'    => $this->_can('mindmap_delete', $user),
            'isCompany'    => $isCompany,
            'currentUserId'=> (int)$sess['sup_user_id'],
        ];
        $data['subview'] = view('erp/mindmap/index', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ── GET /erp/mindmap/editor/{id|new} ─────────────────────────
    public function editor($id = 'new')
    {
        [$sess, $user] = $this->_auth();
        $this->_denyIfCant('mindmap', $user);

        $companyId = $this->_companyId($sess, $user);
        $isCompany = $this->_isCompany($user);
        $sys       = (new SystemModel())->where('setting_id', 1)->first();
        $model     = new MindmapModel();

        if ($id === 'new') {
            $this->_denyIfCant('mindmap_add', $user);
            $map = [
                'map_id'      => null,
                'title'       => 'Mind Map Baru',
                'description' => '',
                'color_theme' => 'dark',
                'map_data'    => json_encode([
                    'nodes' => [['id'=>'root','text'=>'Ide Utama','x'=>0,'y'=>0,'level'=>0,'color'=>'#f5c518','shape'=>'ellipse']],
                    'edges' => [],
                ]),
                'user_id'     => (int)$sess['sup_user_id'],
            ];
        } else {
            $this->_denyIfCant('mindmap_view', $user);
            $map = $model->find((int)$id);
            if (!$map) return redirect()->to(site_url('erp/mindmap'));

            // Per-user isolation: staff hanya bisa akses punya sendiri
            if (!$model->canAccess((int)$id, (int)$sess['sup_user_id'], $companyId, $isCompany)) {
                $session = \Config\Services::session();
                $session->setFlashdata('unauthorized_module', 'Mind map ini bukan milik Anda.');
                return redirect()->to(site_url('erp/mindmap'));
            }
        }

        // Determine edit mode
        $canEdit = ($id === 'new')
            ? $this->_can('mindmap_add', $user)
            : ($this->_can('mindmap_edit', $user) && (int)($map['user_id'] ?? 0) === (int)$sess['sup_user_id'] || $isCompany);

        $data = [
            'title'       => ($map['title'] ?? 'Editor') . ' | Mind Map | ' . $sys['application_name'],
            'path_url'    => 'mindmap',
            'breadcrumbs' => 'Mind Map Editor',
            'map'         => $map,
            'canEdit'     => $canEdit,
            'readOnly'    => !$canEdit,
        ];
        $data['subview'] = view('erp/mindmap/editor', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ── POST /erp/mindmap/save ────────────────────────────────────
    public function save()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$sess, $user] = $this->_auth();

        try {
            $post      = $this->request->getPost();
            $id        = (int)($post['map_id'] ?? 0);
            $companyId = $this->_companyId($sess, $user);
            $isCompany = $this->_isCompany($user);
            $model     = new MindmapModel();

            if ($id > 0) {
                // Edit — check ownership
                if (!$this->_can('mindmap_edit', $user)) {
                    $Return['error'] = 'Tidak ada izin edit.';
                    return $this->response->setJSON($Return);
                }
                if (!$model->canAccess($id, (int)$sess['sup_user_id'], $companyId, $isCompany)) {
                    $Return['error'] = 'Bukan mind map milik Anda.';
                    return $this->response->setJSON($Return);
                }
            } else {
                if (!$this->_can('mindmap_add', $user)) {
                    $Return['error'] = 'Tidak ada izin tambah mind map.';
                    return $this->response->setJSON($Return);
                }
            }

            $title   = trim($post['title']       ?? 'Mind Map Baru');
            $desc    = trim($post['description']  ?? '');
            $theme   = $post['color_theme']       ?? 'dark';
            $mapData = $post['map_data']           ?? '{}';

            json_decode($mapData);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $Return['error'] = 'Data mind map tidak valid.';
                return $this->response->setJSON($Return);
            }

            if ($id > 0) {
                $model->update($id, [
                    'title'       => $title,
                    'description' => $desc,
                    'color_theme' => $theme,
                    'map_data'    => $mapData,
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);
                $Return['result'] = 'Mind map disimpan.';
                $Return['map_id'] = $id;
            } else {
                $newId = $model->insert([
                    'company_id'  => $companyId,
                    'user_id'     => (int)$sess['sup_user_id'],
                    'title'       => $title,
                    'description' => $desc,
                    'color_theme' => $theme,
                    'map_data'    => $mapData,
                    'created_at'  => date('Y-m-d H:i:s'),
                ]);
                $Return['result'] = 'Mind map berhasil dibuat.';
                $Return['map_id'] = $newId;
            }
        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }

    // ── POST /erp/mindmap/delete ──────────────────────────────────
    public function delete()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$sess, $user] = $this->_auth();

        try {
            if (!$this->_can('mindmap_delete', $user)) {
                $Return['error'] = 'Tidak ada izin hapus.';
                return $this->response->setJSON($Return);
            }
            $id        = (int)($this->request->getPost('map_id') ?? 0);
            $companyId = $this->_companyId($sess, $user);
            $isCompany = $this->_isCompany($user);
            $model     = new MindmapModel();

            if (!$model->canAccess($id, (int)$sess['sup_user_id'], $companyId, $isCompany)) {
                $Return['error'] = 'Bukan mind map milik Anda.';
                return $this->response->setJSON($Return);
            }
            $model->delete($id);
            $Return['result'] = 'Mind map dihapus.';
        } catch (\Throwable $e) {
            $Return['error'] = $e->getMessage();
        }

        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }
}
