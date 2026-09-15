<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;
use App\Models\LeavePolicyModel;

class LeavePolicySettings extends BaseController
{
    public function index()
    {
        $UsersModel      = new UsersModel();
        $SystemModel     = new SystemModel();
        $ConstantsModel  = new ConstantsModel();
        $LeavePolicyModel = new LeavePolicyModel();

        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        if ($user_info['user_type'] != 'company') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $comp_id = $usession['sup_user_id'];

        $data['title']    = 'Kebijakan Cuti | ' . $xin_system['application_name'];
        $data['path_url'] = 'leave';
        $data['user_info'] = $user_info;
        $data['usession']  = $usession;

        $data['leave_types'] = $ConstantsModel->where('company_id', $comp_id)
            ->where('type', 'leave_type')
            ->orderBy('category_name', 'ASC')
            ->findAll();

        $existing = $LeavePolicyModel->where('company_id', $comp_id)->findAll();
        $data['policies'] = [];
        foreach ($existing as $p) {
            $data['policies'][$p['leave_type_id']] = $p;
        }

        $data['subview'] = view('erp/leave/leave_policy_settings', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function store()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Session habis, silakan login ulang.']);
            }
            return redirect()->to(site_url('erp/login'));
        }

        $LeavePolicyModel = new LeavePolicyModel();

        $leave_type_id = (int) $this->request->getPost('leave_type_id');
        $comp_id       = $usession['sup_user_id'];

        $exist = $LeavePolicyModel->where('leave_type_id', $leave_type_id)
            ->where('company_id', $comp_id)->first();

        $payload = [
            'leave_type_id'           => $leave_type_id,
            'company_id'              => $comp_id,
            'min_masa_kerja_bulan'    => (int) $this->request->getPost('min_masa_kerja_bulan'),
            'default_kuota_per_tahun' => (int) $this->request->getPost('default_kuota_per_tahun'),
            'prorate_tahun_pertama'   => $this->request->getPost('prorate_tahun_pertama') ? 1 : 0,
            'reset_method'            => $this->request->getPost('reset_method') ?: 'calendar',
        ];

        if ($exist) {
            $LeavePolicyModel->update($exist['policy_id'], $payload);
            $message = 'Kebijakan cuti berhasil diupdate.';
        } else {
            $LeavePolicyModel->insert($payload);
            $message = 'Kebijakan cuti berhasil ditambahkan.';
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['status' => 'ok', 'message' => $message]);
        }

        $session->setFlashdata('success_msg', $message);
        return redirect()->to(site_url('erp/leave-policy'));
    }

    public function delete($policy_id)
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Session habis, silakan login ulang.']);
            }
            return redirect()->to(site_url('erp/login'));
        }

        $LeavePolicyModel = new LeavePolicyModel();
        $LeavePolicyModel->delete((int) $policy_id);

        $message = 'Kebijakan cuti dihapus. Jenis cuti ini kembali pakai kuota flat lama.';

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['status' => 'ok', 'message' => $message]);
        }

        $session->setFlashdata('success_msg', $message);
        return redirect()->to(site_url('erp/leave-policy'));
    }
}
