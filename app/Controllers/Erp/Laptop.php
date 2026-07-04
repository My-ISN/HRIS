<?php namespace App\Controllers\Erp;

use App\Models\LaptopModel;
use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

// blom
class Laptop extends BaseController
{
    public function index()
    {
        $session    = \Config\Services::session();
        $UsersModel = new \App\Models\UsersModel();

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $usession  = $session->get('sup_username');
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] == 'staff') {
            if (!in_array('rent_plan', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $model = new LaptopModel();
        $data['laptops'] = $model->findAll();
        $data['title'] = 'Manajemen Laptop';
        $data['breadcrumbs'] = $data['title'];
        $data['path_url'] = 'laptop';
        
        $data['subview'] = view('erp/laptops/index', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function view($id)
    {
        $model = new LaptopModel();
        $data['laptop'] = $model->find($id);

        if (!$data['laptop']) {
            throw PageNotFoundException::forPageNotFound();
        }

        $data['title'] = 'Laptop';
        $data['breadcrumbs'] = $data['title'];
        $data['path_url'] = 'laptop/view';

        $data['subview'] = view('erp/laptops/view');
        return view('erp/layout/layout_main', $data);
    }

    public function create()
    {
        helper('form');
        
        $data['title'] = 'Tambah Laptop Baru';
        $data['breadcrumbs'] = $data['title'];
        $data['path_url'] = 'laptop/create';
        $data['form_url'] = 'erp/laptop/store';

        $data['subview'] = view('erp/laptops/form', $data);

        return view('erp/layout/layout_main', $data);
    }

    public function store()
    {
        $model = new LaptopModel();
        $validation = \Config\Services::validation();

        $rules = [
            'kode_laptop' => 'required|max_length[10]',
            'nama_laptop' => 'required|max_length[20]',
            'gambar' => 'uploaded[gambar]|mime_in[gambar,image/jpg,image/jpeg,image/gif,image/png]|max_size[gambar,3072]'
        ];

        if (!$this->validate($rules)) {
            log_message('debug', implode(", ", $validation->getErrors()));

            return redirect()->to('/erp/laptops/create')->withInput()->with('errors', $validation->getErrors());
        }
        
        log_message('debug', 'ok');
        
        $file = $this->request->getFile('gambar');
        $fileName = $file->getRandomName();
        $file->move(ROOTPATH . 'public/uploads/laptops', $fileName);

        $model->save([
            'kode_laptop' => $this->request->getPost('kode_laptop'),
            'nama_laptop' => $this->request->getPost('nama_laptop'),
            'ram' => $this->request->getPost('ram'),
            'hardisk' => $this->request->getPost('hardisk'),
            'procesor' => $this->request->getPost('procesor'),
            'catatan' => $this->request->getPost('catatan'),
            'kode_pengecekan' => $this->request->getPost('kode_pengecekan'),
            'kondisi' => $this->request->getPost('kondisi'),
            'uid' => $this->request->getPost('uid'),
            'stok' => (int)($this->request->getPost('stok') ?? 1),
            'gambar' => $fileName
        ]);

        return redirect()->to('/erp/laptops')->with('success', 'Data laptop berhasil disimpan');
    }

    public function edit($id)
    {
        $model = new LaptopModel();
        $data['laptop'] = $model->find($id);
        $data['title'] = 'Edit Data Laptop';

        if (!$data['laptop']) {
            throw PageNotFoundException::forPageNotFound();
        }

        $data['breadcrumbs'] = $data['title'];
        $data['path_url'] = 'laptop/edit';
        $data['form_url'] = 'erp/laptop/update/' . $id;

        $data['subview'] = view('erp/laptops/form', $data);

        return view('erp/layout/layout_main', $data);
    }

    public function update($id)
    {
        $model = new LaptopModel();
        $laptop = $model->find($id);
        $validation = \Config\Services::validation();

        $validation->setRules([
            'kode_laptop' => 'required|max_length[10]',
            'nama_laptop' => 'required|max_length[20]',
            'gambar' => 'max_size[gambar,1024]|is_image[gambar]'
        ]);

        if ($this->validate($validation->getRules())) {
            $data = [
                'kode_laptop' => $this->request->getPost('kode_laptop'),
                'nama_laptop' => $this->request->getPost('nama_laptop'),
                'ram' => $this->request->getPost('ram'),
                'hardisk' => $this->request->getPost('hardisk'),
                'procesor' => $this->request->getPost('procesor'),
                'catatan' => $this->request->getPost('catatan'),
                'kode_pengecekan' => $this->request->getPost('kode_pengecekan'),
                'kondisi' => $this->request->getPost('kondisi'),
                'uid' => $this->request->getPost('uid'),
                'stok' => (int)($this->request->getPost('stok') ?? 1),
            ];

            // Handle file upload
            $file = $this->request->getFile('gambar');
            if ($file->isValid()) {
                // Delete old file
                if ($laptop['gambar']) {
                    try {
                        unlink(ROOTPATH . 'public/uploads/laptops/' . $laptop['gambar']);
                    } catch (\Throwable $th) {
                        //
                    }
                }
                
                $fileName = $file->getRandomName();
                $file->move(ROOTPATH . 'public/uploads/laptops', $fileName);
                $data['gambar'] = $fileName;
            }

            $model->update($id, $data);
            return redirect()->to('/erp/laptops')->with('success', 'Data laptop berhasil diupdate');
        }

        return redirect()->to('/erp/laptops/edit/' . $id)->withInput()->with('errors', $validation->getErrors());
    }

    public function delete($id)
    {
        $model = new LaptopModel();
        $laptop = $model->find($id);

        if ($laptop) {
            // Delete image file
            if ($laptop['gambar']) {
                try {
                    unlink(ROOTPATH . 'public/uploads/laptops/' . $laptop['gambar']);
                } catch (\Throwable $th) {
                    //
                }
            }
            
            $model->delete($id);
            return redirect()->to('/erp/laptops')->with('success', 'Data laptop berhasil dihapus');
        }

        return redirect()->to('/erp/laptops')->with('error', 'Data tidak ditemukan');
    }

    // ===============================================
    // SOURCE GRAPH (PIE CHART FOR 'TAU_DARI')
    // ===============================================
    public function source_graph()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $db = \Config\Database::connect();
        
        // 1. Get official sources from ci_erp_constants
        $constants = $db->table('ci_erp_constants')
            ->where('type', 'tau_dari')
            ->get()->getResultArray();
            
        $official_sources = [];
        foreach ($constants as $c) {
            $name = trim($c['category_name'] ?? '');
            if ($name !== '') {
                $official_sources[] = $name;
            }
        }
        
        // Fallback if no constants in DB
        if (empty($official_sources)) {
            $official_sources = ['fb grup', 'fb marketplace', 'website', 'teman', 'google', 'ig', 'youtube', 'lain lain'];
        }

        // 2. Fetch all rental data counts
        $sql = "SELECT tau_dari, COUNT(*) as total_count 
                FROM ci_rentals 
                WHERE tau_dari IS NOT NULL AND tau_dari != '' 
                GROUP BY tau_dari";
        $results = $db->query($sql)->getResultArray();

        // 3. Map/Group raw values to official sources
        $chart_data = [];
        foreach ($official_sources as $src) {
            $chart_data[strtolower($src)] = 0;
        }

        // We will track unmatched counts to put them in "lain lain"
        $unmatched_count = 0;

        // Helper to normalize strings for matching
        $normalize = function($str) {
            $str = strtolower(trim($str));
            $str = str_replace(['_', '-'], ' ', $str);
            // Common aliases mapping
            if ($str === 'fb group') $str = 'fb grup';
            if ($str === 'fb_group') $str = 'fb grup';
            return $str;
        };

        $normalized_officials = [];
        foreach ($official_sources as $src) {
            $normalized_officials[$normalize($src)] = strtolower($src);
        }

        foreach ($results as $row) {
            $raw_val = $row['tau_dari'] ?? '';
            $count = (int)$row['total_count'];
            $norm_val = $normalize($raw_val);

            if (isset($normalized_officials[$norm_val])) {
                $official_key = $normalized_officials[$norm_val];
                $chart_data[$official_key] += $count;
            } else {
                // If it doesn't match any official sources, check if there's a "lain" / "lain lain" category
                $found_lain = false;
                foreach ($normalized_officials as $norm_off => $off_key) {
                    if (strpos($norm_off, 'lain') !== false) {
                        $chart_data[$off_key] += $count;
                        $found_lain = true;
                        break;
                    }
                }
                if (!$found_lain) {
                    $unmatched_count += $count;
                }
            }
        }

        // If there are unmatched counts and no "lain" category exists, add it dynamically
        if ($unmatched_count > 0) {
            $chart_data['lain lain'] = ($chart_data['lain lain'] ?? 0) + $unmatched_count;
        }

        // Prepare labels and series for ApexCharts, filtering out 0 counts
        $labels = [];
        $series = [];
        
        // Find original casing for labels
        $original_casing = [];
        foreach ($official_sources as $src) {
            $original_casing[strtolower($src)] = $src;
        }
        if (!isset($original_casing['lain lain'])) {
            $original_casing['lain lain'] = 'Lain-lain';
        }

        foreach ($chart_data as $key => $count) {
            if ($count > 0) {
                $labels[] = $original_casing[$key] ?? ucwords($key);
                $series[] = $count;
            }
        }

        // 4. Send data to the View
        $data['title'] = 'Customer Source Graph';
        $data['breadcrumbs'] = 'Source Graph';
        $data['path_url'] = 'laptop/source_graph';
        $data['chart_labels'] = json_encode($labels);
        $data['chart_series'] = json_encode($series);

        $data['subview'] = view('erp/inventory/source_graph', $data); 
        return view('erp/layout/layout_main', $data); 
    }
   

    // ===============================================
    // CUSTOMER SOURCES MANAGEMENT (TAU DARI MANA)
    // ===============================================
    public function customer_sources()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $usession = $session->get('sup_username');
        $UsersModel = new \App\Models\UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] == 'staff') {
            if (!in_array('rental_sources', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $ConstantsModel = new \App\Models\ConstantsModel();
        $data['sources'] = $ConstantsModel->where('type', 'tau_dari')->orderBy('category_name', 'ASC')->findAll();

        $data['title'] = 'Manajemen Sumber Informasi';
        $data['breadcrumbs'] = 'Sumber Informasi';
        $data['path_url'] = 'laptop/customer_sources';

        $data['subview'] = view('erp/inventory/customer_sources', $data); 
        return view('erp/layout/layout_main', $data); 
    }

    public function add_customer_source()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $usession = $session->get('sup_username');
        $UsersModel = new \App\Models\UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] == 'staff') {
            if (!in_array('rental_sources', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $ConstantsModel = new \App\Models\ConstantsModel();

        $source = trim($this->request->getPost('category_name') ?? '');
        if (empty($source)) {
            return redirect()->to(site_url('erp/inventory/customer_sources'))->with('error', 'Nama sumber tidak boleh kosong.');
        }

        // Check if exists
        $existing = $ConstantsModel->where('type', 'tau_dari')->where('category_name', $source)->first();
        if ($existing) {
            return redirect()->to(site_url('erp/inventory/customer_sources'))->with('error', 'Sumber informasi sudah terdaftar.');
        }

        $ConstantsModel->insert([
            'company_id'    => $usession['sup_user_id'],
            'type'          => 'tau_dari',
            'category_name' => $source,
            'field_one'     => 'Null',
            'field_two'     => 'Null',
            'created_at'    => date('d-m-Y H:i:s')
        ]);

        return redirect()->to(site_url('erp/inventory/customer_sources'))->with('success', 'Sumber informasi berhasil ditambahkan.');
    }

    public function delete_customer_source($id)
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $usession = $session->get('sup_username');
        $UsersModel = new \App\Models\UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] == 'staff') {
            if (!in_array('rental_sources', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $ConstantsModel = new \App\Models\ConstantsModel();
        $source = $ConstantsModel->find($id);

        if (!$source || $source['type'] !== 'tau_dari') {
            return redirect()->to(site_url('erp/inventory/customer_sources'))->with('error', 'Data tidak ditemukan.');
        }

        $ConstantsModel->delete($id);

        return redirect()->to(site_url('erp/inventory/customer_sources'))->with('success', 'Sumber informasi berhasil dihapus.');
    }
}
