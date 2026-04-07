<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\StaffdetailsModel;
use App\Models\ThrModel;
use App\Models\ContractModel;

class Thr extends BaseController
{

    public function index()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            return redirect()->to(site_url('erp/desk'));
        }

        // Permission check
        if ($user_info['user_type'] == 'staff') {
            if ($user_info['user_role_id'] != 1) { // Not Super Admin
                if (!in_array('thr1', staff_role_resource())) {
                    $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                    return redirect()->to(site_url('erp/desk'));
                }
            }
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = lang('Thr.xin_thr') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'thr';
        $data['breadcrumbs'] = lang('Thr.xin_thr');

        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
        // Filter staff aktif dengan Payslip Type bukan None
        $StaffdetailsModel = new \App\Models\StaffdetailsModel();
        $all_staff = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->where('is_active', 1)->findAll();
        $data['staff_info'] = array_filter($all_staff, function($s) use ($StaffdetailsModel) {
            $detail = $StaffdetailsModel->where('user_id', $s['user_id'])->first();
            return $detail && isset($detail['salay_type']) && $detail['salay_type'] != 0;
        });

        $data['subview'] = view('erp/thr/erp_thr', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function thr_list()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $StaffdetailsModel = new StaffdetailsModel();
        $ContractModel = new ContractModel();
        $ThrModel = new ThrModel();
        $xin_system = erp_company_settings();

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

        $thr_year = $this->request->getVar('thr_year', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? date('Y');
        $employee_id = $this->request->getVar('staff_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? 0;

        if ($user_info['user_type'] == 'staff') {
            // Staff hanya lihat THR dirinya sendiri
            $staff = $UsersModel->where('company_id', $company_id)->where('user_id', $usession['sup_user_id'])->where('is_active', 1)->findAll();
        } elseif ($employee_id == 0) {
            $staff = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->where('is_active', 1)->orderBy('user_id', 'ASC')->findAll();
        } else {
            $staff = $UsersModel->where('company_id', $company_id)->where('user_id', $employee_id)->where('is_active', 1)->findAll();
        }

        $data = array();

        foreach ($staff as $r) {
            $user_detail = $StaffdetailsModel->where('user_id', $r['user_id'])->first();
            if (!$user_detail || (isset($user_detail['salay_type']) && $user_detail['salay_type'] == 0)) continue;

            // Calculate Masa Kerja (Tenure)
            $joining_date = $user_detail['date_of_joining'];
            $now = new \DateTime();
            $joined = new \DateTime($joining_date);
            $interval = $joined->diff($now);
            $tenure_months = ($interval->y * 12) + $interval->m;

            // Salary Calculation (robust parsing similar to Payroll)
            $raw_basic = str_replace(['Rp', ' '], '', $user_detail['basic_salary']);
            if (strpos($raw_basic, ',') !== false) {
                // If there is a comma, assume it's the decimal separator (Indonesian format) or thousand separator
                // Standard PHP/SQL format from DB is 1000.00, but let's be safe
                $raw_basic = str_replace('.', '', $raw_basic);
                $raw_basic = str_replace(',', '.', $raw_basic);
            } elseif (!preg_match('/\.[0-9]{2}$/', $raw_basic)) {
                // If no .XX at the end, then any dots are likely thousand separators
                $raw_basic = str_replace('.', '', $raw_basic);
            }
            $ibasic_salary = (float)$raw_basic;

            $allowance_amount = 0;
            $salary_allowances = $ContractModel->where('user_id', $r['user_id'])->where('salay_type', 'allowances')->findAll();
            foreach ($salary_allowances as $sl) {
                $allowance_amount += $sl['contract_amount'];
            }

            $total_salary = $ibasic_salary + $allowance_amount;

            // THR Formula: (tenure / 12) * total_salary
            $thr_amount = ($tenure_months / 12) * $total_salary;

            // Check if already paid
            $thr_record = $ThrModel->where('staff_id', $r['user_id'])->where('thr_year', $thr_year)->first();

            if ($thr_record) {
                $status = '<span class="badge badge-light-success">' . lang('Thr.xin_thr_paid') . '</span>';
                $action = '<span data-toggle="tooltip" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($thr_record['thr_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
                $calculated_thr = $thr_record['thr_amount'];
            } else {
                $status = '<span class="badge badge-light-danger">' . lang('Thr.xin_thr_unpaid') . '</span>';
                $action = '<span data-toggle="tooltip" title="' . lang('Thr.xin_make_payment') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary make-payment" data-toggle="modal" data-target=".thr-payment-modal" data-staff_id="' . uencode($r['user_id']) . '" data-year="' . $thr_year . '" data-amount="' . $thr_amount . '" data-tenure="' . $tenure_months . '" data-basic="' . $ibasic_salary . '" data-allowance="' . $allowance_amount . '"><i class="feather icon-credit-card"></i></button></span>';
                $calculated_thr = $thr_amount;
            }

            $name = $r['first_name'] . ' ' . $r['last_name'];
            $uname = '<div class="d-inline-block align-middle"><img src="' . base_url() . '/uploads/users/thumb/' . $r['profile_photo'] . '" class="img-radius align-top m-r-15" style="width:40px;"><div class="d-inline-block"><h6 class="m-b-0">' . $name . '</h6><p class="m-b-0">' . $r['email'] . '</p></div></div>';

            $data[] = array(
                $uname . '<div class="overlay-edit">' . $action . '</div>',
                $joining_date,
                $tenure_months . ' ' . lang('Thr.xin_months'),
                number_to_currency($total_salary, $xin_system['default_currency'], null, 0),
                '<h6 class="text-success">' . number_to_currency($calculated_thr, $xin_system['default_currency'], null, 0) . '</h6>',
                $status
            );
        }

        $output = array("data" => $data);
        echo json_encode($output);
        exit();
    }

    public function pay_thr()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');

        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
            $Return['csrf_hash'] = csrf_hash();

            $staff_id = udecode($this->request->getPost('staff_id'));
            $thr_year = $this->request->getPost('thr_year');
            $thr_amount = $this->request->getPost('thr_amount');
            $tenure = $this->request->getPost('tenure');
            $basic = $this->request->getPost('basic');
            $allowance = $this->request->getPost('allowance');
            $payment_method = $this->request->getPost('payment_method');

            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

            $data = [
                'company_id' => $company_id,
                'staff_id' => $staff_id,
                'thr_year' => $thr_year,
                'thr_month' => date('F'),
                'basic_salary' => $basic,
                'allowances_amount' => $allowance,
                'masa_kerja_bulan' => $tenure,
                'thr_amount' => $thr_amount,
                'payment_method' => $payment_method,
                'status' => 1,
                'created_at' => date('d-m-Y h:i:s')
            ];

            $ThrModel = new ThrModel();
            $result = $ThrModel->insert($data);

            if ($result) {
                $Return['result'] = lang('Thr.xin_thr_success_msg');
            } else {
                $Return['error'] = lang('Thr.xin_thr_error_msg');
            }
            $this->output($Return);
            exit;
        }
    }

    public function delete_thr()
    {
        if ($this->request->getPost('type') == 'delete_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
            $pk_id = udecode($this->request->getPost('_token'));
            $Return['csrf_hash'] = csrf_hash();
            $ThrModel = new ThrModel();
            $result = $ThrModel->delete($pk_id);
            if ($result) {
                $Return['result'] = lang('Thr.xin_thr_deleted');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }
            $this->output($Return);
        }
    }
}
