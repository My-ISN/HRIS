<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;

class Privacy extends BaseController
{
    public function index()
    {
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['title'] = 'Kebijakan Privasi | ' . $xin_system['application_name'];
        $data['path_url'] = 'privacy_policy';

        if ($usession) {
            $data['user_info'] = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $data['subview'] = view('erp/privacy/index', $data);
            return view('erp/layout/layout_main', $data);
        } else {
            // Guest mode - provide mock data to match dashboard aesthetic
            $data['user_info'] = [
                'user_id' => 0,
                'first_name' => 'Tamu',
                'last_name' => '',
                'username' => 'guest',
                'profile_photo' => 'default.png',
                'user_type' => 'customer'
            ];
            $data['subview'] = view('erp/privacy/index', $data);
            return view('erp/privacy/guest_layout', $data);
        }
    }

    public function terms()
    {
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['title'] = 'Ketentuan Layanan (Terms of Service) | ' . ($xin_system['application_name'] ?? 'HRIS');
        $data['path_url'] = 'terms_of_service';

        if ($usession) {
            $data['user_info'] = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $data['subview'] = view('erp/privacy/terms', $data);
            return view('erp/layout/layout_main', $data);
        } else {
            $data['user_info'] = [
                'user_id' => 0,
                'first_name' => 'Tamu',
                'last_name' => '',
                'username' => 'guest',
                'profile_photo' => 'default.png',
                'user_type' => 'customer'
            ];
            $data['subview'] = view('erp/privacy/terms', $data);
            return view('erp/privacy/guest_layout', $data);
        }
    }
}
