<?php
<?php
namespace App\Controllers\Erp;
use App\Controllers\BaseController;
use App\Models\ProgramMarketModel;
use App\Models\UsersModel;
use App\Models\SystemModel;

class ProgramMarket extends BaseController
{
    public function index()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if(!$session->has('sup_username')){ 
            $session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'Voucher/Promo | '.$xin_system['application_name'];
        $data['path_url'] = 'programmarket';
        $data['breadcrumbs'] = 'Voucher/Promo';

        $data['subview'] = view('erp/inventory/key_products_outofstock_aja', $data);
        return view('erp/layout/layout_main', $data);
    }

    // AJAX DataTables list
    public function voucher_list()
    {
        $ProgramMarketModel = new ProgramMarketModel();
        $data = [];
        $voucher_list = $ProgramMarketModel->orderBy('id', 'DESC')->findAll();
        foreach($voucher_list as $row) {
            $actions = '
                <div class="overlay-edit">
                    <a href="'.site_url('erp/programmarket/view/'.$row['id']).'" class="btn btn-info btn-sm" title="View Details"><i class="fa fa-eye"></i></a>
                    <button type="button" class="btn btn-danger btn-sm delete-voucher" data-id="'.$row['id'].'" title="Delete"><i class="fa fa-trash"></i></button>
                </div>
            ';
            $data[] = [
                $row['nama_program'],
                $row['kode_voucher'],
                $row['presentase_diskon'],
                $row['potongan_max'],
                $row['minimum_transaksi'],
                $row['tanggal_mulai'],
                $row['tanggal_berakhir'],
                $row['jumlah_kuota'],
                $row['digunakan'],
                $row['status'],
                $row['jenis_diskon'],
                $row['deskripsi'],
                $actions
            ];
        }
        return $this->response->setJSON(['data' => $data]);
    }

    // Tambah voucher
    public function add()
    {
        $ProgramMarketModel = new ProgramMarketModel();
        $data = $this->request->getPost();
        $ProgramMarketModel->insert($data);
        return redirect()->to(site_url('erp/programmarket'))->with('success', 'Voucher berhasil ditambahkan.');
    }

    // View & Edit voucher
    public function view($id)
    {
        $ProgramMarketModel = new ProgramMarketModel();
        $voucher = $ProgramMarketModel->find($id);
        if(!$voucher){
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $data['voucher'] = $voucher;
        return view('erp/inventory/voucher_view', $data);
    }

    public function update($id)
    {
        $ProgramMarketModel = new ProgramMarketModel();
        $data = $this->request->getPost();
        $ProgramMarketModel->update($id, $data);
        return redirect()->to(site_url('erp/programmarket/view/'.$id))->with('success', 'Voucher berhasil diupdate.');
    }

    // Hapus voucher (AJAX)
    public function delete()
    {
        $id = $this->request->getPost('id');
        $ProgramMarketModel = new ProgramMarketModel();
        $ProgramMarketModel->delete($id);
        return $this->response->setJSON(['result' => 'success']);
    }
}