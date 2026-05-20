<?php 
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\ReceivableModel;
use App\Models\UsersModel;
use App\Models\SystemModel;

class Receivable extends BaseController {

    // Halaman utama modul receivable, menampilkan daftar receivable
    public function index() {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', 'Anda belum login.');
            return redirect()->to(site_url('erp/login'));
        }
        $UsersModel  = new UsersModel();
        $SystemModel = new SystemModel();
        $user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();
        
        // Dapatkan company_id berdasarkan user
        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
        
        $ReceivableModel = new ReceivableModel();
        $receivables = $ReceivableModel->where('company_id', $company_id)
                                       ->orderBy('receivable_id', 'DESC')
                                       ->findAll();

        $data['title']       = 'Receivable | ' . $xin_system['application_name'];
        $data['path_url']    = 'receivable';
        $data['breadcrumbs'] = 'Receivable';
        $data['receivables'] = $receivables;
        // Load view key_receivable melalui layout utama
        $data['subview']     = view('erp/receivable/key_receivable', $data);
        return view('erp/layout/layout_main', $data);
    }

    // Proses tambah data receivable
    // Proses tambah data receivable
    public function add_receivable() {
        $session   = \Config\Services::session();
        $usession  = $session->get('sup_username');
        
        if ($this->request->getMethod() == 'post') {
            $validation = \Config\Services::validation();
            $rules = [
                'nama' => [
                    'rules'  => 'required',
                    'errors' => ['required' => 'Nama debitur wajib diisi.']
                ],
                'jatuh_tempo' => [
                    'rules'  => 'required',
                    'errors' => ['required' => 'Tanggal jatuh tempo wajib diisi.']
                ],
                'keterangan' => [
                    'rules'  => 'required|numeric',
                    'errors' => [
                        'required' => 'Total hutang wajib diisi.',
                        'numeric'  => 'Total hutang harus berupa angka.'
                    ]
                ],
                'status' => [
                    'rules'  => 'required',
                    'errors' => ['required' => 'Status harus dipilih.']
                ]
            ];
            
            if (!$this->validate($rules)) {
                $session->setFlashdata('error', implode(', ', $validation->getErrors()));
                return redirect()->back()->withInput();
            }
    
            $nama        = $this->request->getPost('nama', FILTER_SANITIZE_STRING);
            $jatuh_tempo = $this->request->getPost('jatuh_tempo', FILTER_SANITIZE_STRING);
            $totalHutang = (float) $this->request->getPost('keterangan', FILTER_SANITIZE_NUMBER_FLOAT);
            $status      = $this->request->getPost('status', FILTER_SANITIZE_STRING);
            $gambar      = $this->request->getFile('gambar');
            $gambarName  = null;
            if ($gambar && $gambar->isValid() && !$gambar->hasMoved()) {
                $gambarName = $gambar->getRandomName();
                $gambar->move(ROOTPATH . 'public/uploads/receivable', $gambarName);
            }
    
            $UsersModel  = new UsersModel();
            $user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $company_id  = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
            
            $data = [
                'company_id'  => $company_id,
                'nama'        => $nama,
                'jatuh_tempo' => $jatuh_tempo,
                'gambar'      => $gambarName,
                'keterangan'  => $totalHutang,
                'status'      => $status,
                'history'     => json_encode([]), // History awal kosong
                'created_by'  => $usession['sup_user_id'],
                'created_at'  => date('Y-m-d H:i:s')
            ];
            
            $ReceivableModel = new ReceivableModel();
            $result = $ReceivableModel->insert($data);
            
            if ($result) {
                $session->setFlashdata('success', 'Data berhasil ditambahkan.');
            } else {
                $session->setFlashdata('error', 'Gagal menambahkan data.');
            }
            return redirect()->to(site_url('erp/receivable'));
        }
        
        // Tampilkan form create (bisa juga diakses lewat modal jika diinginkan)
        return view('erp/receivable/create');
    }
    
    // Proses update data receivable
    public function update_receivable($id = null) {
        $session   = \Config\Services::session();
        $ReceivableModel = new ReceivableModel();
        $receivable = $ReceivableModel->find($id);
        if (!$receivable) {
            $session->setFlashdata('error', 'Data receivable tidak ditemukan.');
            return redirect()->to(site_url('erp/receivable'));
        }
        if ($this->request->getMethod() == 'post') {
            $validation = \Config\Services::validation();
            $rules = [
                'nama'        => 'required',
                'keterangan'  => 'required|numeric',
                'jatuh_tempo' => 'required',
                'status'      => 'required'
            ];
            if (!$this->validate($rules)) {
                $session->setFlashdata('error', implode(', ', $validation->getErrors()));
                return redirect()->back()->withInput();
            }
            $data = [
                'nama'        => $this->request->getPost('nama'),
                'keterangan'  => $this->request->getPost('keterangan'),
                'jatuh_tempo' => $this->request->getPost('jatuh_tempo'),
                'status'      => $this->request->getPost('status')
            ];
            // Jika ada file upload gambar baru
            $gambar = $this->request->getFile('gambar');
            if ($gambar && $gambar->isValid() && !$gambar->hasMoved()) {
                $gambarName = $gambar->getRandomName();
                $gambar->move(ROOTPATH . 'public/uploads/receivable', $gambarName);
                $data['gambar'] = $gambarName;
            }
            $ReceivableModel->update($id, $data);
            $session->setFlashdata('success', 'Data berhasil diupdate.');
            return redirect()->to(site_url('erp/receivable'));
        }
        $data['receivable'] = $receivable;
        return view('erp/receivable/update', $data);
    }
    
    // Proses hapus data receivable
    public function delete_receivable($id = null) {
        $session   = \Config\Services::session();
        $ReceivableModel = new ReceivableModel();
        $ReceivableModel->delete($id);
        $session->setFlashdata('success', 'Data receivable berhasil dihapus.');
        return redirect()->to(site_url('erp/receivable'));
    }
    
    // Proses pembayaran receivable (bayar hutang)
    public function pay_debt() {
        $session   = \Config\Services::session();
        if ($this->request->getMethod() == 'post') {
            $validation = \Config\Services::validation();
            $rules = [
                'receivable_id' => [
                    'rules'  => 'required',
                    'errors' => ['required' => 'ID receivable tidak valid.']
                ],
                'amount_paid' => [
                    'rules'  => 'required|numeric',
                    'errors' => [
                        'required' => 'Nominal pembayaran wajib diisi.',
                        'numeric'  => 'Masukkan angka yang valid.'
                    ]
                ]
            ];
            if (!$this->validate($rules)) {
                $session->setFlashdata('error', implode(', ', $validation->getErrors()));
                return redirect()->back()->withInput();
            }
            $receivable_id = $this->request->getPost('receivable_id');
            $amount_paid   = (float) $this->request->getPost('amount_paid');
            
            $ReceivableModel = new ReceivableModel();
            $record = $ReceivableModel->find($receivable_id);
            if (!$record) {
                $session->setFlashdata('error', 'Record receivable tidak ditemukan.');
                return redirect()->to(site_url('erp/receivable'));
            }
            // Ambil history pembayaran dan update
            $historyData = json_decode($record['history'], true);
            if (!$historyData || !is_array($historyData)) {
                $historyData = [];
            }
            $newPayment = [
                'payment_date' => date('Y-m-d H:i:s'),
                'amount_paid'  => $amount_paid
            ];
            $historyData[] = $newPayment;
            // Hitung total pembayaran
            $totalPaid = 0;
            foreach ($historyData as $payment) {
                $totalPaid += $payment['amount_paid'];
            }
            // Jika total pembayaran sudah mencapai atau melebihi total hutang, update status menjadi 'lunas'
            if ($totalPaid >= (float)$record['keterangan']) {
                $record['status'] = 'lunas';
            }
            $record['history'] = json_encode($historyData);
            $ReceivableModel->update($receivable_id, $record);
            $session->setFlashdata('success', 'Pembayaran sebesar Rp ' . number_format($amount_paid) . ' berhasil dicatat.');
            return redirect()->to(site_url('erp/receivable'));
        }
        // Jika GET, tampilkan form pembayaran (form tampilannya di view 'pay')
        $id = $this->request->getGet('id');
        $ReceivableModel = new ReceivableModel();
        $receivable = $ReceivableModel->find($id);
        if (!$receivable) {
            $session->setFlashdata('error', 'Data receivable tidak ditemukan.');
            return redirect()->to(site_url('erp/receivable'));
        }
        $data['receivable'] = $receivable;
        return view('erp/receivable/pay', $data);
    }
    
    // Menampilkan detail receivable beserta history pembayaran (untuk modal pop-up)
    public function read_receivable() {
        $session   = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $id = $this->request->getGet('field_id'); 
        $ReceivableModel = new ReceivableModel();
        $receivable = $ReceivableModel->find($id);
        if (!$receivable) {
            echo "Data tidak ditemukan.";
            return;
        }
        $history = json_decode($receivable['history'], true);
        if (!$history) {
            $history = [];
        }
        $data = [
            'receivable' => $receivable,
            'history'    => $history,
            'field_id'   => $id
        ];
        return view('erp/receivable/dialog_receivable', $data);
    }
}
