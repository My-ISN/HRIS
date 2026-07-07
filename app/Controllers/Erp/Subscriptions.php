<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\SubscriptionsModel;
use App\Models\SubscriptionCategoriesModel;

class Subscriptions extends BaseController
{
    private function auto_seed_categories($company_id)
    {
        $CategoriesModel = new SubscriptionCategoriesModel();
        $existing_cats = $CategoriesModel->where('company_id', $company_id)->countAllResults();
        if ($existing_cats == 0) {
            $default_cats = [
                'Paket HP / Internet',
                'Iklan Google (Ads)',
                'Iklan OLX',
                'Iklan Facebook / Instagram',
                'SaaS / AI',
                'Lainnya'
            ];
            foreach ($default_cats as $cat) {
                $CategoriesModel->insert([
                    'company_id' => $company_id,
                    'category_name' => $cat,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        }
    }

    public function index()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('subscription1', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }
        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

        // Seed default categories if none exist
        $this->auto_seed_categories($company_id);

        $SubscriptionsModel = new SubscriptionsModel();
        $CategoriesModel = new SubscriptionCategoriesModel();
        
        // Handle Search and Category Filter
        $search = $this->request->getGet('search') ?? '';
        $category = $this->request->getGet('category') ?? '';

        $builder = $SubscriptionsModel->where('company_id', $company_id);
        if (!empty($search)) {
            $builder->like('title', $search);
        }
        if (!empty($category)) {
            $builder->where('category', $category);
        }
        $subscriptions = $builder->orderBy('end_date', 'ASC')->findAll();

        // Get All for Stats (ignoring filters)
        $all_subs = $SubscriptionsModel->where('company_id', $company_id)->findAll();
        $today = date('Y-m-d');
        $expiring_threshold = date('Y-m-d', strtotime('+14 days'));

        $total = count($all_subs);
        $active = 0;
        $expiring_soon = 0;
        $expired = 0;

        foreach ($all_subs as $s) {
            if ($s['end_date'] < $today) {
                $expired++;
            } else {
                $active++;
                if ($s['end_date'] <= $expiring_threshold) {
                    $expiring_soon++;
                }
            }
        }

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        
        // Dynamic categories for view dropdowns
        $categories_list = $CategoriesModel->where('company_id', $company_id)->orderBy('category_name', 'ASC')->findAll();

        $data = [
            'title' => 'Masa Aktif Langganan | ' . $xin_system['application_name'],
            'path_url' => 'subscriptions',
            'breadcrumbs' => 'Masa Aktif Langganan',
            'subscriptions' => $subscriptions,
            'categories_list' => $categories_list,
            'total' => $total,
            'active' => $active,
            'expiring_soon' => $expiring_soon,
            'expired' => $expired,
            'search' => $search,
            'category_filter' => $category,
        ];

        $data['subview'] = view('erp/subscriptions/subscriptions_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function add_subscription()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }

        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());

            $rules = [
                'title' => 'required',
                'category' => 'required',
                'start_date' => 'required|valid_date',
                'end_date' => 'required|valid_date',
            ];

            if (!$this->validate($rules)) {
                $Return['error'] = $validation->getError('title') ?: ($validation->getError('category') ?: ($validation->getError('start_date') ?: $validation->getError('end_date')));
                return $this->response->setJSON($Return);
            }

            $usession = $session->get('sup_username');
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company') {
                if (!in_array('subscription2', staff_role_resource())) {
                    $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                    return $this->response->setJSON($Return);
                }
            }
            $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

            $data = [
                'company_id' => $company_id,
                'title' => $this->request->getPost('title'),
                'category' => $this->request->getPost('category'),
                'price' => $this->request->getPost('price') ?: 0.00,
                'start_date' => $this->request->getPost('start_date'),
                'end_date' => $this->request->getPost('end_date'),
                'description' => $this->request->getPost('description'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $SubscriptionsModel = new SubscriptionsModel();
            if ($SubscriptionsModel->insert($data)) {
                $Return['result'] = lang('Main.xin_success_msg');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }

            return $this->response->setJSON($Return);
        }
    }

    public function edit_subscription()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }

        if ($this->request->getPost('type') === 'edit_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());

            $rules = [
                'title' => 'required',
                'category' => 'required',
                'start_date' => 'required|valid_date',
                'end_date' => 'required|valid_date',
            ];

            if (!$this->validate($rules)) {
                $Return['error'] = $validation->getError('title') ?: ($validation->getError('category') ?: ($validation->getError('start_date') ?: $validation->getError('end_date')));
                return $this->response->setJSON($Return);
            }

            $usession = $session->get('sup_username');
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company') {
                if (!in_array('subscription3', staff_role_resource())) {
                    $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                    return $this->response->setJSON($Return);
                }
            }
            $id = udecode($this->request->getPost('token'));
            $data = [
                'title' => $this->request->getPost('title'),
                'category' => $this->request->getPost('category'),
                'price' => $this->request->getPost('price') ?: 0.00,
                'start_date' => $this->request->getPost('start_date'),
                'end_date' => $this->request->getPost('end_date'),
                'description' => $this->request->getPost('description'),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $SubscriptionsModel = new SubscriptionsModel();
            if ($SubscriptionsModel->update($id, $data)) {
                $Return['result'] = lang('Main.xin_success_msg');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }

            return $this->response->setJSON($Return);
        }
    }

    public function delete_subscription()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }

        if ($this->request->getPost('type') === 'delete_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
            $usession = $session->get('sup_username');
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company') {
                if (!in_array('subscription4', staff_role_resource())) {
                    $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                    return $this->response->setJSON($Return);
                }
            }
            $id = udecode($this->request->getPost('_token'));

            $SubscriptionsModel = new SubscriptionsModel();
            if ($SubscriptionsModel->delete($id)) {
                $Return['result'] = lang('Main.xin_success_msg');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }

            return $this->response->setJSON($Return);
        }
    }

    public function read_subscription()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }
        $id = udecode($this->request->getGet('field_id'));
        $SubscriptionsModel = new SubscriptionsModel();
        $data = $SubscriptionsModel->where('subscription_id', $id)->first();
        if ($data) {
            $data['subscription_id_encoded'] = uencode($data['subscription_id']);
        }
        echo json_encode($data);
        exit();
    }

    public function dialog_subscription()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $SubscriptionsModel = new SubscriptionsModel();
        $CategoriesModel = new SubscriptionCategoriesModel();
        $id = udecode($this->request->getGet('field_id'));
        
        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

        $data = [
            'field_id' => $id,
            'sub_info' => $SubscriptionsModel->where('subscription_id', $id)->first(),
            'categories_list' => $CategoriesModel->where('company_id', $company_id)->orderBy('category_name', 'ASC')->findAll()
        ];

        return view('erp/subscriptions/dialog_subscription', $data);
    }

    public function renew_dialog()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $SubscriptionsModel = new SubscriptionsModel();
        $id = udecode($this->request->getGet('field_id'));
        $data = [
            'field_id' => $id,
            'sub_info' => $SubscriptionsModel->where('subscription_id', $id)->first()
        ];

        return view('erp/subscriptions/dialog_renew', $data);
    }

    public function renew()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }

        if ($this->request->getPost('type') === 'renew_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());

            $rules = [
                'start_date' => 'required|valid_date',
                'end_date' => 'required|valid_date',
            ];

            if (!$this->validate($rules)) {
                $Return['error'] = $validation->getError('start_date') ?: $validation->getError('end_date');
                return $this->response->setJSON($Return);
            }

            $usession = $session->get('sup_username');
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company') {
                if (!in_array('subscription3', staff_role_resource())) {
                    $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                    return $this->response->setJSON($Return);
                }
            }

            $id = udecode($this->request->getPost('token'));
            $SubscriptionsModel = new SubscriptionsModel();
            $sub = $SubscriptionsModel->where('subscription_id', $id)->first();
            if (!$sub) {
                $Return['error'] = 'Data tidak ditemukan';
                return $this->response->setJSON($Return);
            }

            $new_start = $this->request->getPost('start_date');
            $new_end = $this->request->getPost('end_date');
            $new_price = $this->request->getPost('price') ?: 0.00;
            $note = $this->request->getPost('note');

            // Log renewal to description
            $renew_log = "\n[Perpanjangan pada " . date('d M Y') . "]: Periode baru (" . date('d M Y', strtotime($new_start)) . " s/d " . date('d M Y', strtotime($new_end)) . ") dengan biaya Rp " . number_format($new_price, 0, ',', '.');
            if (!empty($note)) {
                $renew_log .= " - Catatan: " . $note;
            }

            $data = [
                'start_date' => $new_start,
                'end_date' => $new_end,
                'price' => $new_price,
                'description' => trim(($sub['description'] ?? '') . $renew_log),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            if ($SubscriptionsModel->update($id, $data)) {
                $Return['result'] = 'Langganan berhasil diperpanjang!';
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }

            return $this->response->setJSON($Return);
        }
    }

    // ── KATEGORI DINAMIS ────────────────────────────────────────────────
    public function categories()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('subscription1', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }
        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

        // Seed default categories if none exist
        $this->auto_seed_categories($company_id);

        $CategoriesModel = new SubscriptionCategoriesModel();
        $categories = $CategoriesModel->where('company_id', $company_id)->orderBy('category_name', 'ASC')->findAll();

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data = [
            'title' => 'Kategori Langganan | ' . $xin_system['application_name'],
            'path_url' => 'subscription_categories',
            'breadcrumbs' => 'Kategori Langganan',
            'categories' => $categories,
        ];

        $data['subview'] = view('erp/subscriptions/categories_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function add_category()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }

        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());

            $rules = [
                'category_name' => 'required',
            ];

            if (!$this->validate($rules)) {
                $Return['error'] = $validation->getError('category_name');
                return $this->response->setJSON($Return);
            }

            $usession = $session->get('sup_username');
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company') {
                if (!in_array('subscription2', staff_role_resource())) {
                    $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                    return $this->response->setJSON($Return);
                }
            }
            $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

            $data = [
                'company_id' => $company_id,
                'category_name' => $this->request->getPost('category_name'),
                'created_at' => date('Y-m-d H:i:s'),
            ];

            $CategoriesModel = new SubscriptionCategoriesModel();
            if ($CategoriesModel->insert($data)) {
                $Return['result'] = lang('Main.xin_success_msg');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }

            return $this->response->setJSON($Return);
        }
    }

    public function edit_category()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }

        if ($this->request->getPost('type') === 'edit_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());

            $rules = [
                'category_name' => 'required',
            ];

            if (!$this->validate($rules)) {
                $Return['error'] = $validation->getError('category_name');
                return $this->response->setJSON($Return);
            }

            $usession = $session->get('sup_username');
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company') {
                if (!in_array('subscription3', staff_role_resource())) {
                    $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                    return $this->response->setJSON($Return);
                }
            }
            $id = udecode($this->request->getPost('token'));
            $data = [
                'category_name' => $this->request->getPost('category_name')
            ];

            $CategoriesModel = new SubscriptionCategoriesModel();
            if ($CategoriesModel->update($id, $data)) {
                $Return['result'] = lang('Main.xin_success_msg');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }

            return $this->response->setJSON($Return);
        }
    }

    public function delete_category()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }

        if ($this->request->getPost('type') === 'delete_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
            $usession = $session->get('sup_username');
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company') {
                if (!in_array('subscription4', staff_role_resource())) {
                    $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                    return $this->response->setJSON($Return);
                }
            }
            $id = udecode($this->request->getPost('_token'));

            $CategoriesModel = new SubscriptionCategoriesModel();
            if ($CategoriesModel->delete($id)) {
                $Return['result'] = lang('Main.xin_success_msg');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }

            return $this->response->setJSON($Return);
        }
    }

    public function read_category()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }
        $id = udecode($this->request->getGet('field_id'));
        $CategoriesModel = new SubscriptionCategoriesModel();
        $data = $CategoriesModel->where('category_id', $id)->first();
        if ($data) {
            $data['category_id_encoded'] = uencode($data['category_id']);
        }
        echo json_encode($data);
        exit();
    }

    public function dialog_category()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $CategoriesModel = new SubscriptionCategoriesModel();
        $id = udecode($this->request->getGet('field_id'));
        $data = [
            'field_id' => $id,
            'category_info' => $CategoriesModel->where('category_id', $id)->first()
        ];

        return view('erp/subscriptions/dialog_category', $data);
    }
}
