<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\UserlogsModel;

class Userlogs extends BaseController
{
    public function index()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$usession || !isset($usession['sup_user_id'])) {
            return redirect()->to(site_url('erp/auth/login'));
        }

        $UserlogsModel = new \App\Models\UserlogsModel();
        $logs = $UserlogsModel->orderBy('created_at', 'DESC')->findAll();

        $data['title'] = 'Log Aktivitas User';
        $data['path_url'] = 'user_logs';
        $data['breadcrumbs'] = 'Log Aktivitas User';
        $data['logs'] = $logs;

        $data['subview'] = view('erp/userlogs/loguser', $data);
        return view('erp/layout/layout_main', $data);
    }
}
