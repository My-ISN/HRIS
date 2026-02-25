<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;

class Coins extends BaseController
{
    public function index()
    {
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        //$AssetsModel = new AssetsModel();
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        // if($user_info['user_type'] != 'company'){
        // 	if(!in_array('client1',staff_role_resource())) {
        // 		$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
        // 		return redirect()->to(site_url('erp/desk'));
        // 	}
        // }
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = lang('main.xin_view_all_coins') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'clients';
        $data['breadcrumbs'] = lang('main.xin_view_all_coins');

        $data['subview'] = view('erp/coins/view_coins', $data);
        return view('erp/layout/layout_main', $data); //page load
    }

    public function coins_list()
    {

        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel        = new UsersModel();
        $SystemModel       = new SystemModel();

        // Encrypter config (jika diperlukan di bagian lain)
        $config         = new \Config\Encryption();
        $config->key    = 'aBigsecret_ofAtleast32Characters';
        $config->driver = 'OpenSSL';
        $encrypter      = \Config\Services::encrypter($config);

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        // $staff = $UsersModel
        //     ->select('first_name, last_name, coins')
        //     ->where('company_id', $usession['sup_user_id'])
        //     ->where('user_type', 'staff')
        //     ->orderBy('user_id', 'ASC')
        //     ->findAll();

        if ($user_info['user_type'] === 'staff') {
            $staff = $UsersModel
                ->select('first_name, last_name, coins')
                ->where('company_id', $user_info['company_id'])
                ->where('user_type', 'staff')
                ->orderBy('user_id', 'ASC')
                ->findAll();
        } else {
            $staff = $UsersModel
                ->select('first_name, last_name, coins')
                ->where('company_id', $usession['sup_user_id'])
                ->where('user_type', 'staff')
                ->orderBy('user_id', 'ASC')
                ->findAll();
        }


        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data = [];

        foreach ($staff as $r) {

            $name = $r['first_name'] . ' ' . $r['last_name'];

            $data[] = [
                'name' => $name,
                'coins'      => $r['coins'] ?? 0
            ];
        }

        $output = ['data' => $data];
        echo json_encode($output);
        exit;
    }
}
