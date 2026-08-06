<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;

class WorklogReport extends BaseController
{
    public function index()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }

        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $db = \Config\Database::connect();
        $current_month = date('m');
        $current_year  = date('Y');
        $today_date    = date('Y-m-d');

        // 1. Ambil daftar staf aktif
        $staff_query = $db->table('ci_erp_users u')
            ->select('u.user_id, u.first_name, u.last_name, u.profile_photo, COALESCE(ud.worklog, 0) as target, des.designation_name, dep.department_name')
            ->join('ci_erp_users_details ud', 'ud.user_id = u.user_id', 'left')
            ->join('ci_designations des', 'des.designation_id = ud.designation_id', 'left')
            ->join('ci_departments dep', 'dep.department_id = ud.department_id', 'left')
            ->where('u.user_type', 'staff')
            ->where('u.is_active', 1);

        if ($user_info['user_type'] == 'staff') {
            $staff_query->where('u.company_id', $user_info['company_id']);
        }

        $staff_list = $staff_query->orderBy('u.first_name', 'ASC')->get()->getResultArray();

        // 2. Hitung progres worklog per staf bulan ini
        $staff_summary = [];
        $total_company_done = 0;
        $total_company_target = 0;

        foreach ($staff_list as $s) {
            $emp_id = $s['user_id'];

            // Worklog selesai bulan ini
            $done_month = (int)($db->table('ci_estimates e')
                ->join('ci_estimates_items ei', 'ei.estimate_id = e.estimate_id', 'inner')
                ->where('e.client_id', $emp_id)
                ->where('MONTH(e.estimate_date)', $current_month)
                ->where('YEAR(e.estimate_date)', $current_year)
                ->countAllResults());

            // Worklog hari ini
            $done_today = (int)($db->table('ci_estimates e')
                ->join('ci_estimates_items ei', 'ei.estimate_id = e.estimate_id', 'inner')
                ->where('e.client_id', $emp_id)
                ->where('e.estimate_date', $today_date)
                ->countAllResults());

            $target = (int)$s['target'];
            $pct = ($target > 0) ? min(100, round(($done_month / $target) * 100)) : ($done_month > 0 ? 100 : 0);

            $total_company_done += $done_month;
            $total_company_target += $target;

            $staff_summary[] = [
                'user_id'    => $emp_id,
                'name'       => trim($s['first_name'] . ' ' . $s['last_name']),
                'photo'      => $s['profile_photo'],
                'dept'       => $s['designation_name'] ?? ($s['department_name'] ?? 'Staf'),
                'done'       => $done_month,
                'done_today' => $done_today,
                'target'     => $target,
                'percent'    => $pct,
            ];
        }

        // 3. Ambil Feed Item Worklog Terkini (Todolist style feed - 150 items terbaru)
        $feed_query = $db->table('ci_estimates_items ei')
            ->select('ei.estimate_item_id, ei.item_name, ei.item_qty, e.estimate_date, e.estimate_number, u.user_id, u.first_name, u.last_name, u.profile_photo, des.designation_name')
            ->join('ci_estimates e', 'e.estimate_id = ei.estimate_id', 'inner')
            ->join('ci_erp_users u', 'u.user_id = e.client_id', 'inner')
            ->join('ci_erp_users_details ud', 'ud.user_id = u.user_id', 'left')
            ->join('ci_designations des', 'des.designation_id = ud.designation_id', 'left')
            ->orderBy('e.estimate_date', 'DESC')
            ->orderBy('ei.estimate_item_id', 'DESC')
            ->limit(150)
            ->get();

        $items_feed = ($feed_query && is_object($feed_query)) ? $feed_query->getResultArray() : [];

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data = [
            'title'               => 'Worklog Report | ' . $xin_system['application_name'],
            'path_url'            => 'reports',
            'breadcrumbs'         => 'Worklog Report',
            'today_formatted'     => date('d F Y'),
            'current_month_name'  => date('F Y'),
            'staff_summary'       => $staff_summary,
            'items_feed'          => $items_feed,
            'total_company_done'  => $total_company_done,
            'total_company_target'=> $total_company_target,
        ];

        $data['subview'] = view('erp/reports/worklog_report', $data);
        return view('erp/layout/layout_main', $data);
    }
}
