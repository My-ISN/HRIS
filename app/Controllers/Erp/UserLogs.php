<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UserlogsModel; // Only import what you actually use

class Userlogs extends BaseController
{
    public function index()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');

        // Check if user is logged in
        if (!$usession || !isset($usession['sup_user_id'])) {
            return redirect()->to(site_url('erp/auth/login'));
        }

        // Since you 'use' it at the top, you don't need the full \App\Models\... path here
        $UserlogsModel = new UserlogsModel();
        // We JOIN the users table to get the first_name, last_name, and user_type
            $logs = $UserlogsModel->select('ci_user_activity_logs.*, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users.user_type')
                ->join('ci_erp_users', 'ci_erp_users.user_id = ci_user_activity_logs.user_id', 'left')
                ->orderBy('ci_user_activity_logs.created_at', 'DESC')
                ->findAll();

        // Grouping your data array makes it a bit cleaner to read
        $data = [
            'title'       => 'Log Aktivitas User',
            'path_url'    => 'user_logs',
            'breadcrumbs' => 'Log Aktivitas User',
            'logs'        => $logs
        ];

        $data['subview'] = view('erp/userlogs/loguser', $data);
        return view('erp/layout/layout_main', $data);
    }
}