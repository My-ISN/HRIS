<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\PerformanceWeightModel;

class PerformanceWeightSettings extends BaseController
{
    public function index()
    {
        $UsersModel  = new UsersModel();
        $SystemModel = new SystemModel();
        $WeightModel = new PerformanceWeightModel();

        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] != 'company') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $comp_id = $usession['sup_user_id'];
        $year    = (int) date('Y');

        $data['title']    = 'Performance Weight | ' . $xin_system['application_name'];
        $data['path_url'] = 'performance_weight';

        $data['setting'] = $WeightModel->where('company_id', $comp_id)->where('year', $year)->first();
        $data['year']    = $year;

        $data['subview'] = view('erp/talent/performance_weight_settings', $data);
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

        $WeightModel = new PerformanceWeightModel();
        $comp_id     = $usession['sup_user_id'];
        $year        = (int) $this->request->getPost('year');

        $performance_weight = (int) $this->request->getPost('performance_weight');
        $competency_weight  = (int) $this->request->getPost('competency_weight');

        if ($performance_weight + $competency_weight !== 100) {
            $msg = 'Total bobot Performance + Competency harus 100%.';
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => $msg]);
            }
            $session->setFlashdata('error_msg', $msg);
            return redirect()->to(site_url('erp/performance-weight'));
        }

        $exist = $WeightModel->where('company_id', $comp_id)->where('year', $year)->first();

        $payload = [
            'company_id'         => $comp_id,
            'year'               => $year,
            'performance_weight' => $performance_weight,
            'competency_weight'  => $competency_weight,
        ];

        if ($exist) {
            $WeightModel->update($exist['setting_id'], $payload);
        } else {
            $WeightModel->insert($payload);
        }

        $msg = 'Performance Weight berhasil disimpan.';
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['status' => 'ok', 'message' => $msg]);
        }
        $session->setFlashdata('success_msg', $msg);
        return redirect()->to(site_url('erp/performance-weight'));
    }
}
