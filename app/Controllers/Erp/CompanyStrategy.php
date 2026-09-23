<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\CompanyStrategyModel;

class CompanyStrategy extends BaseController
{
    public function index()
    {
        $UsersModel  = new UsersModel();
        $SystemModel = new SystemModel();
        $StrategyModel = new CompanyStrategyModel();

        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] != 'company' && !in_array('vision_mission1', staff_role_resource())) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $comp_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

        $data['title']    = 'Visi, Misi & Budaya | ' . $xin_system['application_name'];
        $data['path_url'] = 'company_strategy';
        $data['user_info'] = $user_info;
        $data['can_edit']  = ($user_info['user_type'] == 'company');

        $data['strategy'] = $StrategyModel->where('company_id', $comp_id)->first();

        $data['subview'] = view('erp/companies/company_strategy', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function update()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Session habis.']);
        }

        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] != 'company') {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Cuma admin yang boleh edit.']);
        }

        $StrategyModel = new CompanyStrategyModel();
        $comp_id = $usession['sup_user_id'];

        $field   = $this->request->getPost('field'); // vision | mission | culture
        $content = $this->request->getPost('content');

        if (!in_array($field, ['vision', 'mission', 'culture'])) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Field tidak valid.']);
        }

        $exist = $StrategyModel->where('company_id', $comp_id)->first();

        $payload = [
            $field => $content,
            $field . '_updated_at' => date('Y-m-d H:i:s'),
            'updated_by' => $comp_id,
        ];

        if ($exist) {
            $StrategyModel->update($exist['id'], $payload);
        } else {
            $payload['company_id'] = $comp_id;
            $StrategyModel->insert($payload);
        }

        return $this->response->setJSON(['status' => 'ok', 'message' => ucfirst($field) . ' berhasil disimpan.']);
    }
}
