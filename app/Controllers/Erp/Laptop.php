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
        
        // 1. Get the grouped data from data_penyewa_perusahaan
        $sql = "SELECT tau_dari, COUNT(*) as total_count 
                FROM data_penyewa_perusahaan 
                WHERE tau_dari IS NOT NULL AND tau_dari != '' 
                GROUP BY tau_dari";
                
        $results = $db->query($sql)->getResultArray();

        // 2. Format the data for the Pie Chart
        $labels = [];
        $series = [];

        foreach ($results as $row) {
            $labels[] = $row['tau_dari'];
            $series[] = (int) $row['total_count'];
        }

        // 3. Send data to the View
        $data['title'] = 'Customer Source Graph';
        $data['breadcrumbs'] = 'Source Graph';
        $data['path_url'] = 'laptop/source_graph';
        $data['chart_labels'] = json_encode($labels);
        $data['chart_series'] = json_encode($series);

        // Put it in the laptops view folder
        $data['subview'] = view('erp/inventory/source_graph', $data); 
        return view('erp/layout/layout_main', $data); 
    }   
}
