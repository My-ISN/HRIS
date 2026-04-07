<?php namespace App\Controllers\Erp;

use App\Models\PenyewaModel;
use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

// blom
class Penyewa extends BaseController
{
    public function index()
    {
        $model = new PenyewaModel();
        $data['penyewa'] = $model->findAll();
        $data['title'] = 'Manajemen Penyewa';
        $data['breadcrumbs'] = $data['title'];
        $data['path_url'] = 'penyewa';
        
        $data['subview'] = view('erp/penyewa/index', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function view($id)
    {
        $model = new PenyewaModel();
        $data['penyewa'] = $model->find($id);
    
        if (!$data['penyewa']) {
            throw PageNotFoundException::forPageNotFound();
        }
    
        $data['title'] = 'Penyewa';
        $data['breadcrumbs'] = $data['title'];
        $data['path_url'] = 'penyewa/view';
    
        // Sebelumnya salah: Tidak passing data ke view
        // $data['subview'] = view('erp/penyewa/view'); 
    
        // Yang benar: Pass $data ke view
        $data['subview'] = view('erp/penyewa/view', $data); // <-- TAMBAHKAN PARAMETER $data
        
        return view('erp/layout/layout_main', $data);
    }
    
    public function create()
    {
        helper('form');
        
        $data['title'] = 'Tambah Penyewa Baru';
        $data['breadcrumbs'] = $data['title'];
        $data['path_url'] = 'penyewa/create';
        $data['form_url'] = 'erp/penyewa/store';
        
        $data['penyewa'] = null;

        $data['subview'] = view('erp/penyewa/form', $data);

        return view('erp/layout/layout_main', $data);
    }

    public function store()
    {
        $model = new PenyewaModel();
        $validation = \Config\Services::validation();

        $rules = [
            'gambar' => 'uploaded[gambar]|mime_in[gambar,image/jpg,image/jpeg,image/gif,image/png]|max_size[gambar,3072]'
        ];

        if (!$this->validate($rules)) {
            log_message('debug', implode(", ", $validation->getErrors()));

            return redirect()->to('/erp/penyewa/create')->withInput()->with('errors', $validation->getErrors());
        }
        
        //log_message('debug', 'ok');
        
        $file = $this->request->getFile('gambar');
        $fileName = $file->getRandomName();
        $file->move(ROOTPATH . 'public/uploads/penyewa', $fileName);

        $model->save([
			'id_customer' => $this->request->getPost('id_customer'),
			'nama_instansi' => $this->request->getPost('nama_instansi'),
			'alamat_instansi' => $this->request->getPost('alamat_instansi'),
			'nama_penanggung_jawab' => $this->request->getPost('nama_penanggung_jawab'),
			'no_telpon' => $this->request->getPost('no_telpon'),
			'NIK' => $this->request->getPost('NIK'),
			'jumlah_unit' => $this->request->getPost('jumlah_unit'),
			'kode_laptop' => $this->request->getPost('kode_laptop'),
			'kode_kelengkapan' => $this->request->getPost('kode_kelengkapan'),
			'keperluan' => $this->request->getPost('keperluan'),
			'tanggal_sewa' => $this->request->getPost('tanggal_sewa'),
			'tanggal_selesai' => $this->request->getPost('tanggal_selesai'),
			'tanggal_kirim' => $this->request->getPost('tanggal_kirim'),
			'kelengkapan' => $this->request->getPost('kelengkapan'),
			'harga_sewa' => $this->request->getPost('harga_sewa'),
			'jaminan' => $this->request->getPost('jaminan'),
			'foto_PO' => $this->request->getPost('foto_PO'),
			'foto_identitas' => $this->request->getPost('foto_identitas'),
			'foto_NPWP_instansi' => $this->request->getPost('foto_NPWP_instansi'),
			'no_invoice' => $this->request->getPost('no_invoice'),
			'lama_sewa' => $this->request->getPost('lama_sewa'),
			'status' => $this->request->getPost('status'),
			'jenis' => $this->request->getPost('jenis'),
			'selisih' => $this->request->getPost('selisih'),
			'lokasi' => $this->request->getPost('lokasi'),
			'gambar' => $fileName,
        ]);

        return redirect()->to('/erp/penyewa')->with('success', 'Data laptop berhasil disimpan');
    }

    public function edit($id)
    {
        $model = new PenyewaModel();
        $data['penyewa'] = $model->find($id);
        $data['title'] = 'Edit Data Penyewa';

        if (!$data['penyewa']) {
            throw PageNotFoundException::forPageNotFound();
        }

        $data['breadcrumbs'] = $data['title'];
        $data['path_url'] = 'penyewa/edit';
        $data['form_url'] = 'erp/penyewa/update/' . $id;

        $data['subview'] = view('erp/penyewa/form', $data);

        return view('erp/layout/layout_main', $data);
    }

    public function update($id)
    {
        $model = new PenyewaModel();
        $laptop = $model->find($id);
        $validation = \Config\Services::validation();

        $validation->setRules([
            'gambar' => 'max_size[gambar,1024]|is_image[gambar]'
        ]);

        if ($this->validate($validation->getRules())) {
            $data = [
				'id_customer' => $this->request->getPost('id_customer'),
				'nama_instansi' => $this->request->getPost('nama_instansi'),
				'alamat_instansi' => $this->request->getPost('alamat_instansi'),
				'nama_penanggung_jawab' => $this->request->getPost('nama_penanggung_jawab'),
				'no_telpon' => $this->request->getPost('no_telpon'),
				'NIK' => $this->request->getPost('NIK'),
				'jumlah_unit' => $this->request->getPost('jumlah_unit'),
				'kode_laptop' => $this->request->getPost('kode_laptop'),
				'kode_kelengkapan' => $this->request->getPost('kode_kelengkapan'),
				'keperluan' => $this->request->getPost('keperluan'),
				'tanggal_sewa' => $this->request->getPost('tanggal_sewa'),
				'tanggal_selesai' => $this->request->getPost('tanggal_selesai'),
				'tanggal_kirim' => $this->request->getPost('tanggal_kirim'),
				'kelengkapan' => $this->request->getPost('kelengkapan'),
				'harga_sewa' => $this->request->getPost('harga_sewa'),
				'jaminan' => $this->request->getPost('jaminan'),
				'foto_PO' => $this->request->getPost('foto_PO'),
				'foto_identitas' => $this->request->getPost('foto_identitas'),
				'foto_NPWP_instansi' => $this->request->getPost('foto_NPWP_instansi'),
				'no_invoice' => $this->request->getPost('no_invoice'),
				'lama_sewa' => $this->request->getPost('lama_sewa'),
				'status' => $this->request->getPost('status'),
				'jenis' => $this->request->getPost('jenis'),
				'selisih' => $this->request->getPost('selisih'),
				'lokasi' => $this->request->getPost('lokasi'),
            ];

            // Handle file upload
            $file = $this->request->getFile('gambar');
            if ($file->isValid()) {
                // Delete old file
                if ($laptop['gambar']) {
                    unlink(ROOTPATH . 'public/uploads/laptops/' . $laptop['gambar']);
                }
                
                $fileName = $file->getRandomName();
                $file->move(ROOTPATH . 'public/uploads/laptops', $fileName);
                $data['gambar'] = $fileName;
            }

            $model->update($id, $data);
            return redirect()->to('/erp/penyewa')->with('success', 'Data laptop berhasil diupdate');
        }

        return redirect()->to('/erp/penyewa/edit/' . $id)->withInput()->with('errors', $validation->getErrors());
    }

    public function delete($id)
    {
        $model = new PenyewaModel();
        $laptop = $model->find($id);

        if ($laptop) {
            // Delete image file
            if ($laptop['gambar']) {
                try {
                    unlink(ROOTPATH . 'public/uploads/penyewa/' . $laptop['gambar']);
                } catch (\Throwable $th) {
                    //
                }
            }
            
            $model->delete($id);
            return redirect()->to('/erp/penyewa')->with('success', 'Data laptop berhasil dihapus');
        }

        return redirect()->to('/erp/penyewa')->with('error', 'Data tidak ditemukan');
    }
}