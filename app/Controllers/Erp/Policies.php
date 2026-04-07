<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\PolicyModel;
use App\Models\PolicyCategoryModel;

class Policies extends BaseController
{
    private function getCompanyId($usession, $user_info): int
    {
        return ($user_info['user_type'] === 'company')
            ? (int)$usession['sup_user_id']
            : (int)$user_info['company_id'];
    }

    private function getSession(): array
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        return [$session, $usession, $user_info];
    }

    private function handleUpload(): ?array
    {
        $file = $this->request->getFile('attachment');
        if (!$file || !$file->isValid() || $file->getError() === UPLOAD_ERR_NO_FILE) return null;
        $mime = $file->getMimeType();
        $allowed = ['image/jpg','image/jpeg','image/gif','image/png','image/webp','application/pdf'];
        if (!in_array($mime, $allowed)) return ['error' => 'Format tidak didukung. Gunakan JPG, PNG, atau PDF.'];
        if ($file->getSize() > 5 * 1024 * 1024) return ['error' => 'Ukuran file maksimal 5MB.'];
        $newName = $file->getRandomName();
        $file->move(ROOTPATH . 'public/uploads/policy/', $newName);
        return ['file_name' => $newName, 'type' => $mime === 'application/pdf' ? 'pdf' : 'image'];
    }

    // ── Pages ──────────────────────────────────────────────────────
    public function index()
    {
        [$session, $usession, $user_info] = $this->getSession();
        if (!$session->has('sup_username')) return redirect()->to(site_url('erp/login'));
        if (!in_array($user_info['user_type'], ['company','staff'])) return redirect()->to(site_url('erp/desk'));
        if ($user_info['user_type'] !== 'company' && !in_array('policy1', staff_role_resource())) return redirect()->to(site_url('erp/desk'));

        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = lang('Dashboard.header_policies') . ' | ' . $xin_system['application_name'];
        $data['path_url']    = 'policies';
        $data['breadcrumbs'] = lang('Dashboard.header_policies');
        $data['subview']     = view('erp/policies/staff_policies', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function staff_policies_all()
    {
        [$session, $usession, $user_info] = $this->getSession();
        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();
        $data['title']       = lang('Dashboard.xin_view_policies') . ' | ' . $xin_system['application_name'];
        $data['path_url']    = 'policies';
        $data['breadcrumbs'] = lang('Dashboard.xin_view_policies');
        $data['subview']     = view('erp/policies/staff_policies_all', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ── AJAX: DataTable list ───────────────────────────────────────
    public function policies_list()
    {
        [$session, $usession, $user_info] = $this->getSession();
        if (!$session->has('sup_username')) return redirect()->to(site_url('erp/login'));
        $company_id = $this->getCompanyId($usession, $user_info);

        $PolicyModel         = new PolicyModel();
        $PolicyCategoryModel = new PolicyCategoryModel();
        $UsersModel          = new UsersModel();

        $filter_cat = $this->request->getGet('category_id') ?? '';
        $q = $PolicyModel->where('company_id', $company_id)->orderBy('policy_id','ASC');
        if ($filter_cat) $q = $q->where('category_id', $filter_cat);
        $get_data = $q->findAll();

        // Build category map
        $cats = $PolicyCategoryModel->getByCompany($company_id);
        $cat_map = [];
        foreach ($cats as $c) $cat_map[$c['category_id']] = $c;

        $data = [];
        foreach ($get_data as $r) {
            $edit = $delete = '';
            if (in_array('policy3', staff_role_resource()) || $user_info['user_type'] === 'company') {
                $edit = '<span data-toggle="tooltip" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".edit-modal-data" data-field_id="' . uencode($r['policy_id']) . '"><i class="feather icon-edit"></i></button></span>';
            }
            if (in_array('policy4', staff_role_resource()) || $user_info['user_type'] === 'company') {
                $delete = '<span data-toggle="tooltip" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['policy_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
            }

            // Attachment icon
            $att_icon = '';
            if (!empty($r['attachment'])) {
                $url = base_url('uploads/policy/' . $r['attachment']);
                $att_icon = ($r['attachment_type'] === 'pdf')
                    ? '<a href="' . $url . '" target="_blank" class="btn btn-sm btn-light-danger mr-2" title="Lihat PDF"><i class="feather icon-file-text"></i></a>'
                    : '<a href="' . $url . '" target="_blank"><img src="' . $url . '" style="width:36px;height:36px;object-fit:cover;border-radius:4px;margin-right:8px;"></a>';
            }

            // Category badge
            $cat_id = $r['category_id'] ?? null;
            $cat    = $cat_id && isset($cat_map[$cat_id]) ? $cat_map[$cat_id] : null;
            $cat_badge = $cat
                ? '<span class="badge badge-light-' . esc($cat['color']) . '">' . esc($cat['name']) . '</span>'
                : '<span class="badge badge-light-secondary">—</span>';

            $added_by  = $UsersModel->where('user_id', $r['added_by'])->first();
            $title_html = '<div class="d-flex align-items-center">'
                . $att_icon
                . '<div><h6 class="m-b-0">' . esc($r['title']) . '</h6>'
                . '<small class="text-muted">' . esc(mb_substr(strip_tags($r['description']), 0, 60)) . (mb_strlen($r['description']) > 60 ? '...' : '') . '</small></div></div>';

            $ititle = (in_array('policy3', staff_role_resource()) || in_array('policy4', staff_role_resource()) || $user_info['user_type'] === 'company')
                ? $title_html . '<div class="overlay-edit">' . $edit . ' ' . $delete . '</div>'
                : $title_html;

            $data[] = [
                $ititle,
                $cat_badge,
                set_date_format($r['created_at']),
                $added_by ? esc($added_by['first_name'] . ' ' . ($added_by['last_name'] ?? '')) : '--',
            ];
        }
        echo json_encode(['data' => $data]);
        exit;
    }

    // ── Policy CRUD ────────────────────────────────────────────────
    public function add_policy()
    {
        [$session, $usession, $user_info] = $this->getSession();
        $Return = ['result'=>'','error'=>'','csrf_hash'=>csrf_hash()];
        if ($this->request->getPost('type') !== 'add_record') { $Return['error'] = lang('Main.xin_error_msg'); $this->output($Return); exit; }

        $validation = \Config\Services::validation();
        if (!$this->validate(['title'=>['rules'=>'required'],'description'=>['rules'=>'required'],'category_id'=>['rules'=>'required']])) {
            foreach (['title','description','category_id'] as $f) {
                $err = $validation->getError($f);
                if ($err) { $Return['error'] = $err; $this->output($Return); return; }
            }
        }

        $upload = $this->handleUpload();
        if ($upload && isset($upload['error'])) { $Return['error'] = $upload['error']; $this->output($Return); exit; }

        // Ambil nama kategori untuk field category (legacy)
        $cat_id = (int)$this->request->getPost('category_id');
        $CatModel = new PolicyCategoryModel();
        $cat = $CatModel->find($cat_id);

        $company_id = $this->getCompanyId($usession, $user_info);
        $result = (new PolicyModel())->insert([
            'company_id'      => $company_id,
            'title'           => $this->request->getPost('title', FILTER_SANITIZE_STRING),
            'category'        => $cat ? $cat['name'] : '',
            'category_id'     => $cat_id,
            'description'     => $this->request->getPost('description', FILTER_SANITIZE_STRING),
            'attachment'      => $upload['file_name'] ?? null,
            'attachment_type' => $upload['type'] ?? null,
            'added_by'        => $usession['sup_user_id'],
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $Return['csrf_hash'] = csrf_hash();
        $Return[$result ? 'result' : 'error'] = $result ? lang('Success.ci_policy_added_msg') : lang('Main.xin_error_msg');
        $this->output($Return); exit;
    }

    public function read_policy()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) return redirect()->to(site_url('erp/login'));
        [$s, $usession, $user_info] = $this->getSession();
        $field_id   = $this->request->getGet('field_id');
        $company_id = $this->getCompanyId($usession, $user_info);
        $cats       = (new PolicyCategoryModel())->getByCompany($company_id);
        return view('erp/policies/dialog_policy', ['field_id' => $field_id, 'categories' => $cats]);
    }

    public function update_policy()
    {
        [$session, $usession, $user_info] = $this->getSession();
        $Return = ['result'=>'','error'=>'','csrf_hash'=>csrf_hash()];
        if ($this->request->getPost('type') !== 'edit_record') { $Return['error'] = lang('Main.xin_error_msg'); $this->output($Return); exit; }

        $validation = \Config\Services::validation();
        if (!$this->validate(['title'=>['rules'=>'required'],'description'=>['rules'=>'required']])) {
            foreach (['title','description'] as $f) { $err = $validation->getError($f); if ($err) { $Return['error'] = $err; $this->output($Return); return; } }
        }

        $id     = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
        $cat_id = (int)$this->request->getPost('category_id');
        $cat    = (new PolicyCategoryModel())->find($cat_id);

        $data = [
            'title'       => $this->request->getPost('title', FILTER_SANITIZE_STRING),
            'category'    => $cat ? $cat['name'] : '',
            'category_id' => $cat_id,
            'description' => $this->request->getPost('description', FILTER_SANITIZE_STRING),
        ];

        $upload = $this->handleUpload();
        if ($upload && isset($upload['error'])) { $Return['error'] = $upload['error']; $this->output($Return); exit; }
        if ($upload) { $data['attachment'] = $upload['file_name']; $data['attachment_type'] = $upload['type']; }

        $result = (new PolicyModel())->update($id, $data);
        $Return['csrf_hash'] = csrf_hash();
        $Return[$result ? 'result' : 'error'] = $result ? lang('Success.ci_policy_updated_msg') : lang('Main.xin_error_msg');
        $this->output($Return); exit;
    }

    public function delete_policy()
    {
        if ($this->request->getPost('type') !== 'delete_record') return;
        $Return = ['result'=>'','error'=>'','csrf_hash'=>csrf_hash()];
        $id     = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
        $result = (new PolicyModel())->where('policy_id', $id)->delete($id);
        $Return[$result ? 'result' : 'error'] = $result ? lang('Success.ci_policy_deleted_msg') : lang('Main.xin_error_msg');
        $this->output($Return);
    }

    // ── Category CRUD ──────────────────────────────────────────────
    public function category_list()
    {
        [$session, $usession, $user_info] = $this->getSession();
        if (!$session->has('sup_username')) { echo json_encode(['data'=>[]]); exit; }
        $company_id = $this->getCompanyId($usession, $user_info);
        $cats = (new PolicyCategoryModel())->getByCompany($company_id);
        $data = [];
        foreach ($cats as $c) {
            $delete = '<button type="button" class="btn btn-sm btn-light-danger btn-delete-cat" data-id="' . uencode($c['category_id']) . '" data-name="' . esc($c['name']) . '"><i class="feather icon-trash-2"></i></button>';
            $data[] = [
                '<span class="badge badge-' . esc($c['color']) . '" style="font-size:13px;padding:4px 10px;">' . esc($c['name']) . '</span>',
                '<span class="badge badge-light-secondary">' . esc($c['color']) . '</span>',
                set_date_format($c['created_at']),
                $delete,
            ];
        }
        echo json_encode(['data' => $data]);
        exit;
    }

    public function add_category()
    {
        [$session, $usession, $user_info] = $this->getSession();
        $Return = ['result'=>'','error'=>'','csrf_hash'=>csrf_hash()];
        $name   = trim($this->request->getPost('name', FILTER_SANITIZE_STRING));
        $color  = $this->request->getPost('color', FILTER_SANITIZE_STRING) ?: 'primary';
        if (!$name) { $Return['error'] = 'Nama kategori tidak boleh kosong'; $this->output($Return); exit; }

        $company_id = $this->getCompanyId($usession, $user_info);
        $CatModel   = new PolicyCategoryModel();

        // Cek duplikat
        $exists = $CatModel->where('company_id', $company_id)->where('name', $name)->first();
        if ($exists) { $Return['error'] = 'Kategori "' . $name . '" sudah ada'; $this->output($Return); exit; }

        $result = $CatModel->insert(['company_id' => $company_id, 'name' => $name, 'color' => $color]);
        $Return['csrf_hash'] = csrf_hash();
        if ($result) {
            $Return['result']      = 'Kategori berhasil ditambahkan';
            $Return['category_id'] = $CatModel->getInsertID();
            $Return['name']        = $name;
            $Return['color']       = $color;
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }
        $this->output($Return); exit;
    }

    public function delete_category()
    {
        [$session, $usession, $user_info] = $this->getSession();
        $Return = ['result'=>'','error'=>'','csrf_hash'=>csrf_hash()];
        $id     = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));

        // Cek apakah masih dipakai
        $inUse = (new PolicyModel())->where('category_id', $id)->countAllResults();
        if ($inUse > 0) {
            $Return['error'] = 'Kategori ini masih digunakan oleh ' . $inUse . ' peraturan. Pindahkan dulu sebelum hapus.';
            $this->output($Return); exit;
        }
        $result = (new PolicyCategoryModel())->delete($id);
        $Return['csrf_hash'] = csrf_hash();
        $Return[$result ? 'result' : 'error'] = $result ? 'Kategori berhasil dihapus' : lang('Main.xin_error_msg');
        $this->output($Return); exit;
    }
}
