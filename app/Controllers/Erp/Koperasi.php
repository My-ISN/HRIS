<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\ConstantsModel;
use App\Models\KoperasirequestModel;
use App\Models\KoperasisavingModel;

class Koperasi extends BaseController
{
    public function index()
    {
        $session = \Config\Services::session();
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if (!in_array('koperasi1', staff_role_resource()) && $user_info['user_type'] != 'company' && $user_info['user_type'] != 'super_user') {
            return redirect()->to(site_url('erp/desk'));
        }
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        
        $data['title'] = 'Simpanan Koperasi | ' . $xin_system['application_name'];
        $data['path_url'] = 'koperasi';
        $data['breadcrumbs'] = 'Simpanan Koperasi';
        
        $data['subview'] = view('erp/koperasi/koperasi_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function koperasi_list()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        
        $UsersModel = new UsersModel();
        $KoperasirequestModel = new KoperasirequestModel();
        $KoperasisavingModel = new KoperasisavingModel();
        
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        
        // koperasi2: View All Staff (if not assigned, staff only sees self)
        if ($user_info['user_type'] == 'staff' && !in_array('koperasi2', staff_role_resource())) {
            $get_data = $KoperasirequestModel->where('staff_id', $usession['sup_user_id'])->orderBy('request_id', 'DESC')->findAll();
        } else {
            // Company or Staff with View All perm
            $get_data = $KoperasirequestModel->where('company_id', $user_info['company_id'])->orderBy('request_id', 'DESC')->findAll();
        }
        
        $data = array();
        foreach ($get_data as $r) {
            $staff = $UsersModel->where('user_id', $r['staff_id'])->first();
            $staff_name = $staff['first_name'] . ' ' . $staff['last_name'];
            
            // Calculate Total Saved
            $total_saved = $KoperasisavingModel->selectSum('amount')->where('request_id', $r['request_id'])->first();
            $total_saved_val = $total_saved['amount'] ?? 0;
            
            // Status Badge
            if ($r['is_approved'] == 0) {
                $status = '<span class="badge badge-light-warning">Pending</span>';
            } else if ($r['is_approved'] == 1) {
                $status = '<span class="badge badge-light-success">Approved</span>';
            } else {
                $status = '<span class="badge badge-light-danger">Rejected</span>';
            }
            
            // Actions
            $actions = '';
            $has_action_perm = in_array('koperasi3', staff_role_resource()) || $user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user';

            if ($has_action_perm && $r['is_approved'] == 0) {
                $actions .= '<span data-toggle="tooltip" data-placement="top" title="Approve"><button type="button" class="btn icon-btn btn-sm btn-light-success approve-request" data-id="'.uencode($r['request_id']).'"><i class="feather icon-check"></i></button></span>';
                $actions .= '<span data-toggle="tooltip" data-placement="top" title="Reject"><button type="button" class="btn icon-btn btn-sm btn-light-danger reject-request" data-id="'.uencode($r['request_id']).'"><i class="feather icon-x"></i></button></span>';
            }
            
            if ($has_action_perm && $r['is_approved'] == 1) {
                $actions .= '<span data-toggle="tooltip" data-placement="top" title="Catat Setoran"><button type="button" class="btn icon-btn btn-sm btn-light-primary add-saving" data-toggle="modal" data-target=".view-modal-data" data-id="'.uencode($r['request_id']).'"><i class="feather icon-plus"></i></button></span>';
            }
            
            $actions .= '<span data-toggle="tooltip" data-placement="top" title="Lihat Detail"><button type="button" class="btn icon-btn btn-sm btn-light-info view-details" data-toggle="modal" data-target=".view-modal-data" data-id="'.uencode($r['request_id']).'"><i class="feather icon-eye"></i></button></span>';
            
            if ($has_action_perm) {
                $actions .= '<span data-toggle="tooltip" data-placement="top" title="Hapus"><button type="button" class="btn icon-btn btn-sm btn-light-danger delete-request" data-id="'.uencode($r['request_id']).'"><i class="feather icon-trash-2"></i></button></span>';
            }

            $data[] = array(
                $staff_name,
                number_to_currency($r['monthly_amount'], 'IDR', null, 0),
                $r['duration_months'] . ' Bulan',
                number_to_currency($total_saved_val, 'IDR', null, 0),
                $status,
                $actions
            );
        }
        
        $output = array("data" => $data);
        echo json_encode($output);
        exit();
    }

    public function add_request()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');
        
        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
            
            $rules = [
                'monthly_amount' => 'required|numeric',
                'duration_months' => 'required|integer',
                'start_date' => 'required'
            ];
            
            if (!$this->validate($rules)) {
                $Return['error'] = "Semua field harus diisi dengan benar.";
                $this->output($Return);
            } else {
                $UsersModel = new UsersModel();
                $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
                
                $data = [
                    'company_id' => $user_info['company_id'],
                    'staff_id' => $usession['sup_user_id'],
                    'monthly_amount' => $this->request->getPost('monthly_amount'),
                    'duration_months' => $this->request->getPost('duration_months'),
                    'start_date' => $this->request->getPost('start_date'),
                    'reason' => $this->request->getPost('reason'),
                    'is_approved' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $KoperasirequestModel = new KoperasirequestModel();
                $result = $KoperasirequestModel->insert($data);
                
                if ($result) {
                    $Return['result'] = 'Pengajuan simpanan berhasil dikirim.';
                } else {
                    $Return['error'] = 'Terjadi kesalahan saat menyimpan data.';
                }
                $this->output($Return);
            }
        }
    }

    public function update_status()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');
        
        $id = udecode($this->request->getGet('id'));
        $status = $this->request->getGet('status'); // 1: Approve, 2: Reject
        
        $KoperasirequestModel = new KoperasirequestModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if (!in_array('koperasi3', staff_role_resource()) && $user_info['user_type'] != 'company' && $user_info['user_type'] != 'super_user') {
            $this->output(array('error' => 'Anda tidak memiliki akses untuk melakukan tindakan ini.'));
        }

        $result = $KoperasirequestModel->update($id, ['is_approved' => $status]);
        
        $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
        if ($result) {
            $Return['result'] = $status == 1 ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.';
        } else {
            $Return['error'] = 'Gagal memperbarui status.';
        }
        $this->output($Return);
    }

    public function add_saving()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');
        
        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
            
            $request_id = udecode($this->request->getPost('token'));
            $amount = $this->request->getPost('amount');
            $saving_date = $this->request->getPost('saving_date');
            
            $KoperasirequestModel = new KoperasirequestModel();
            $req = $KoperasirequestModel->find($request_id);
            
            if (!$req) {
                $Return['error'] = 'Data pengajuan tidak ditemukan.';
                $this->output($Return);
            }
            
            $data = [
                'request_id' => $request_id,
                'staff_id' => $req['staff_id'],
                'company_id' => $req['company_id'],
                'amount' => $amount,
                'saving_date' => $saving_date,
                'notes' => $this->request->getPost('notes'),
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $KoperasisavingModel = new KoperasisavingModel();
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if (!in_array('koperasi3', staff_role_resource()) && $user_info['user_type'] != 'company' && $user_info['user_type'] != 'super_user') {
                $this->output(array('error' => 'Anda tidak memiliki akses untuk melakukan tindakan ini.'));
            }

            $result = $KoperasisavingModel->insert($data);
            
            if ($result) {
                $Return['result'] = 'Setoran berhasil dicatat.';
            } else {
                $Return['error'] = 'Gagal mencatat setoran.';
            }
            $this->output($Return);
        }
    }

    public function read_request()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $id = udecode($this->request->getGet('field_id'));
        
        $KoperasirequestModel = new KoperasirequestModel();
        $KoperasisavingModel = new KoperasisavingModel();
        
        $data = $KoperasirequestModel->find($id);
        $history = $KoperasisavingModel->where('request_id', $id)->orderBy('saving_date', 'ASC')->findAll();
        
        $output = [
            'request' => $data,
            'history' => $history
        ];
        
        echo json_encode($output);
    }

    public function delete_request()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $id = udecode($this->request->getGet('id'));
        
        $KoperasirequestModel = new KoperasirequestModel();
        $KoperasisavingModel = new KoperasisavingModel();
        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if (!in_array('koperasi3', staff_role_resource()) && $user_info['user_type'] != 'company' && $user_info['user_type'] != 'super_user') {
            $this->output(array('error' => 'Anda tidak memiliki akses untuk melakukan tindakan ini.'));
        }

        // Delete related savings first
        $KoperasisavingModel->where('request_id', $id)->delete();
        // Delete request
        $result = $KoperasirequestModel->delete($id);
        
        $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
        if ($result) {
            $Return['result'] = 'Data berhasil dihapus.';
        } else {
            $Return['error'] = 'Gagal menghapus data.';
        }
        $this->output($Return);
    }

    public function get_total_balance()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $KoperasisavingModel = new KoperasisavingModel();
        
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        
        if ($user_info['user_type'] == 'staff') {
            $total_saldo_data = $KoperasisavingModel->selectSum('amount')->where('staff_id', $usession['sup_user_id'])->first();
        } else {
            $total_saldo_data = $KoperasisavingModel->selectSum('amount')->where('company_id', $user_info['company_id'])->first();
        }
        
        $total_saldo = $total_saldo_data['amount'] ?? 0;
        echo number_to_currency($total_saldo, 'IDR', null, 0);
    }
}
