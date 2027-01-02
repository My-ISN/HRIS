<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class PayrollController extends BaseMobileController
{
    public function get_payroll_staff_list()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            $user_id = $this->request->getVar('user_id');
            if (!$this->check_mobile_resource($user_id, 'mobile_payroll_enable') || !$this->check_mobile_resource($user_id, 'mobile_payroll_add')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk memproses payroll.'], 403);
            }
            $db = \Config\Database::connect();
            $user_id = $this->request->getGet('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $creator = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$creator) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $company_id = ($creator['user_type'] == 'company') ? $creator['user_id'] : $creator['company_id'];

            $staff = $db->table('ci_erp_users')
                ->select('ci_erp_users.user_id, ci_erp_users.first_name, ci_erp_users.last_name')
                ->where('ci_erp_users.company_id', $company_id)
                ->where('ci_erp_users.user_type', 'staff')
                ->where('ci_erp_users.is_active', 1)
                ->get()
                ->getResultArray();

            $data = [];
            foreach ($staff as $s) {
                $data[] = [
                    'user_id' => $s['user_id'],
                    'full_name' => $s['first_name'] . ' ' . $s['last_name']
                ];
            }

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }



    public function get_payroll_accounts()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            $user_id = $this->request->getVar('user_id');
            if (!$this->check_mobile_resource($user_id, 'mobile_payroll_enable') || !$this->check_mobile_resource($user_id, 'mobile_payroll_add')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk memproses payroll.'], 403);
            }
            $db = \Config\Database::connect();
            $user_id = $this->request->getGet('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $creator = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$creator) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $company_id = ($creator['user_type'] == 'company') ? $creator['user_id'] : $creator['company_id'];

            $accounts = $db->table('ci_finance_accounts')
                ->where('company_id', $company_id)
                ->get()
                ->getResultArray();

            return $this->respond(['status' => true, 'data' => $accounts]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_payroll_preview()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            $staff_id = $this->request->getGet('staff_id');
            $salary_month = $this->request->getGet('salary_month'); // YYYY-MM

            if (!$staff_id || !$salary_month) {
                return $this->respond(['status' => false, 'message' => 'Staff ID and Month are required'], 400);
            }

            $preview = $this->get_payroll_preview_internal($staff_id, $salary_month);
            if (!$preview['status']) {
                return $this->respond(['status' => false, 'message' => 'Failed to load preview'], 500);
            }

            return $this->respond(['status' => true, 'breakdown' => $preview['breakdown']]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function execute_payroll_payment()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            helper(['timehr', 'url', 'finance', 'main']);
            $db = \Config\Database::connect();
            $staff_id = $this->request->getPost('staff_id');
            $salary_month = $this->request->getPost('salary_month');
            $account_id = $this->request->getPost('account_id');
            $creator_id = $this->request->getPost('user_id');
            $comments = $this->request->getPost('comments');

            // Fetch Creator Info for Company ID
            $creator = $db->table('ci_erp_users')->where('user_id', $creator_id)->get()->getRowArray();
            if (!$creator) {
                return $this->respond(['status' => false, 'message' => 'User ID pengirim tidak valid'], 400);
            }
            $target_company_id = $creator['company_id'];

            $preview_response = $this->get_payroll_preview_internal($staff_id, $salary_month);
            if (!$preview_response['status']) {
                return $this->respond(['status' => false, 'message' => 'Gagal menghitung gaji'], 400);
            }
            $preview = $preview_response['breakdown'];
            $net_salary = $preview['net_salary'];

            // Fetch Staff Details for Flip & WA
            $user_info = $db->table('ci_erp_users')->where('user_id', $staff_id)->get()->getRowArray();
            $details = $db->table('ci_erp_users_details')->where('user_id', $staff_id)->get()->getRowArray();

            if (!$user_info || !$details) {
                return $this->respond(['status' => false, 'message' => 'Detail karyawan tidak ditemukan'], 404);
            }

            // --------------------------------------------------------
            // FLIP INTEGRATION
            // --------------------------------------------------------
            $FlipService = new \App\Libraries\FlipService();
            $bank_code = $FlipService->getBankCode($details['bank_name']);

            if (!$bank_code) {
                return $this->respond(['status' => false, 'message' => 'Bank tidak dikenali Flip: ' . $details['bank_name']], 400);
            }

            $account_number = preg_replace('/[^0-9]/', '', $details['account_number']);
            $remark = 'Gaji ' . $salary_month;

            $flipResponse = $FlipService->createDisbursement($bank_code, $account_number, $net_salary, $remark);

            if (!$flipResponse || !isset($flipResponse->id)) {
                $msg = 'Gagal koneksi ke Flip.';
                if (isset($flipResponse->errors)) {
                    $msg .= ' ' . json_encode($flipResponse->errors);
                }
                return $this->respond(['status' => false, 'message' => $msg], 500);
            }
            $flip_transaction_id = $flipResponse->id;

            // --- DATA SAVING ---
            // Standardize company_id: admin 152 in company 2 should save as 2
            $final_company_id = ($creator['user_role_id'] == 0 && $creator['company_id'] != 0) ? $creator['company_id'] : $target_company_id;

            $data = [
                'payslip_key'                => uencode(rand(100000, 999999)),
                'company_id'                 => $final_company_id,
                'staff_id'                   => $staff_id,
                'salary_month'               => $salary_month,
                'wages_type'                 => 1,
                'payslip_type'               => 'full_monthly',
                'basic_salary'               => $preview['basic_salary'],
                'total_allowances'           => array_reduce($preview['allowances'], fn($carry, $item) => $carry + $item['amount'], 0),
                'total_commissions'          => array_reduce($preview['commissions'], fn($carry, $item) => $carry + $item['amount'], 0),
                'total_statutory_deductions' => array_reduce($preview['statutory_deductions'], fn($carry, $item) => $carry + $item['amount'], 0),
                'total_other_payments'       => array_reduce($preview['other_payments'], fn($carry, $item) => $carry + $item['amount'], 0),
                'net_salary'                 => $net_salary,
                'payment_method'             => 1, // matches old records
                'pay_comments'               => $comments . " [Flip ID: $flip_transaction_id]",
                'is_payment'                 => 1,
                'year_to_date'               => date('d-m-Y'), // added for consistency
                'is_advance_salary_deduct'   => ($preview['advance_salary_deduct'] > 0) ? 1 : 0,
                'advance_salary_amount'      => $preview['advance_salary_deduct'],
                'is_loan_deduct'             => ($preview['loan_deduct'] > 0) ? 1 : 0,
                'loan_amount'                => $preview['loan_deduct'],
                'status'                     => 0, // matches old records
                'account_id'                 => 22, // matches old records
                'created_at'                 => date('d-m-Y') // matches old records
            ];
            $db->table('ci_payslips')->insert($data);
            $payslip_id = $db->insertID();

            // Insert Details
            foreach ($preview['allowances'] as $a) {
                $db->table('ci_payslip_allowances')->insert([
                    'payslip_id' => $payslip_id,
                    'staff_id' => $staff_id,
                    'salary_month' => $salary_month,
                    'pay_title' => $a['title'],
                    'pay_amount' => $a['amount'],
                    'is_taxable' => 0,
                    'is_fixed' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
            foreach ($preview['commissions'] as $c) {
                $db->table('ci_payslip_commissions')->insert([
                    'payslip_id' => $payslip_id,
                    'staff_id' => $staff_id,
                    'salary_month' => $salary_month,
                    'pay_title' => $c['title'],
                    'pay_amount' => $c['amount'],
                    'is_taxable' => 0,
                    'is_fixed' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
            foreach ($preview['statutory_deductions'] as $s) {
                $db->table('ci_payslip_statutory_deductions')->insert([
                    'payslip_id' => $payslip_id,
                    'staff_id' => $staff_id,
                    'salary_month' => $salary_month,
                    'pay_title' => $s['title'],
                    'pay_amount' => $s['amount'],
                    'is_fixed' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }

            // -----------------------------------------------------------
            // WHATSAPP NOTIFICATION REMOVED (Notifikasi via MyISN Push & In-App saja)
            // -----------------------------------------------------------

                        // -----------------------------------------------------------
            // MYISN PUSH NOTIFICATION & IN-APP NOTIFICATION
            // -----------------------------------------------------------
            try {
                $formatted_salary_notif = 'Rp ' . number_format($net_salary, 0, ',', '.');

                // Insert to ci_notifications
                $NotificationsModel = new \App\Models\NotificationsModel();
                $StaffdetailsModel = new \App\Models\StaffdetailsModel();
                $staff_det = $StaffdetailsModel->where('user_id', $staff_id)->first();
                $NotificationsModel->insert([
                    'company_id'            => $company_id,
                    'subject'               => 'Gaji Periode ' . $salary_month . ' Telah Dibayarkan',
                    'notification_code'     => 'PAYROLL-' . $payslip_id,
                    'department_id'         => $staff_det['department_id'] ?? 0,
                    'employee_id'           => $staff_id,
                    'notification_priority' => 3,
                    'description'           => 'Gaji bulan ' . $salary_month . ' sebesar ' . $formatted_salary_notif . ' telah berhasil dibayarkan.',
                    'notification_status'   => 1,
                    'created_by'            => $user_id,
                    'created_at'            => date('Y-m-d H:i:s')
                ]);

                // Send FCM Push Notification to MyISN
                $db = \Config\Database::connect();
                $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $staff_id)->get()->getResultArray();
                if (!empty($tokens)) {
                    $fcmTokens = array_column($tokens, 'fcm_token');
                    $notifTitle = "💰 Gaji Telah Dibayarkan!";
                    $notifBody = "Gaji Anda untuk periode " . $salary_month . " sebesar " . $formatted_salary_notif . " telah berhasil ditransfer. Cek slip gaji Anda di MyISN!";

                    self::send_push($fcmTokens, $notifTitle, $notifBody, [
                        'type'         => 'payroll',
                        'target_id'    => (string)$payslip_id,
                        'payslip_id'   => (string)$payslip_id,
                        'salary_month' => (string)$salary_month,
                    ]);
                }
            } catch (\Throwable $e) {
                log_message('error', 'Mobile MyISN Push Payroll Notification Error: ' . $e->getMessage());
            }

            return $this->respond(['status' => true, 'message' => 'Payment processed successfully via Flip', 'payslip_id' => $payslip_id, 'flip_id' => $flip_transaction_id]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    private function get_payroll_preview_internal($staff_id, $salary_month)
    {
        try {
            helper(['timehr', 'finance']);
            $db = \Config\Database::connect();

            $user_info = $db->table('ci_erp_users')->where('user_id', $staff_id)->get()->getRowArray();
            $details = $db->table('ci_erp_users_details')->where('user_id', $staff_id)->get()->getRowArray();

            if (!$user_info || !$details) {
                return ['status' => false];
            }

            $ContractModel = new \App\Models\ContractModel();
            $AdvanceSalaryModel = new \App\Models\AdvancesalaryModel();
            $OptionalDeductionsModel = new \App\Models\EmployeeOptionalDeductionsModel();

            $basic_salary = $details['basic_salary'];
            $allowances = $ContractModel->where(['user_id' => $staff_id, 'salay_type' => 'allowances'])->findAll();
            $commissions = $ContractModel->where(['user_id' => $staff_id, 'salay_type' => 'commissions'])->findAll();
            $others = $ContractModel->where(['user_id' => $staff_id, 'salay_type' => 'other_payments'])->findAll();
            $statutory = $ContractModel->where(['user_id' => $staff_id, 'salay_type' => 'statutory'])->findAll();

            // [Office Shift & Attendance & Uang Makan & Potongan Absensi]
            $UANG_MAKAN_PER_HARI = 20000;
            $POTONGAN_PER_HARI_ALPHA = 70000;

            $meal_month_start = $salary_month . '-01';
            $meal_month_end   = date('Y-m-t', strtotime($meal_month_start));

            $day_field_map = [
                'Monday'    => ['monday_in_time', 'monday_out_time'],
                'Tuesday'   => ['tuesday_in_time', 'tuesday_out_time'],
                'Wednesday' => ['wednesday_in_time', 'wednesday_out_time'],
                'Thursday'  => ['thursday_in_time', 'thursday_out_time'],
                'Friday'    => ['friday_in_time', 'friday_out_time'],
                'Saturday'  => ['saturday_in_time', 'saturday_out_time'],
                'Sunday'    => ['sunday_in_time', 'sunday_out_time'],
            ];

            // 1. Get holidays
            $holidays = $db->table('ci_holidays')
                ->where('company_id', $user_info['company_id'])
                ->where('is_publish', 1)
                ->where('start_date <=', $meal_month_end)
                ->where('end_date >=', $meal_month_start)
                ->get()->getResultArray();
            $holiday_dates = [];
            foreach ($holidays as $h) {
                $h_period = new \DatePeriod(
                    new \DateTime($h['start_date']),
                    new \DateInterval('P1D'),
                    (new \DateTime($h['end_date']))->modify('+1 day')
                );
                foreach ($h_period as $h_dt) {
                    $holiday_dates[] = $h_dt->format('Y-m-d');
                }
            }

            // 2. Fetch office shift details
            $office_shift_id = $details['office_shift_id'] ?? null;
            $hari_kerja_wajib = 0;
            $hari_hadir = 0;
            $potongan_absensi_total = 0;
            $jadwal_per_tanggal = [];

            if (!empty($office_shift_id)) {
                $shift_row = $db->table('ci_office_shifts')
                    ->where('office_shift_id', $office_shift_id)
                    ->get()->getRowArray();

                if ($shift_row) {
                    $period = new \DatePeriod(
                        new \DateTime($meal_month_start),
                        new \DateInterval('P1D'),
                        (new \DateTime($meal_month_end))->modify('+1 day')
                    );
                    foreach ($period as $dt) {
                        $day_name = $dt->format('l');
                        [$in_field, $out_field] = $day_field_map[$day_name];
                        if (!empty($shift_row[$in_field]) && !empty($shift_row[$out_field])) {
                            $date_str = $dt->format('Y-m-d');
                            if (in_array($date_str, $holiday_dates)) {
                                continue;
                            }
                            $hari_kerja_wajib++;
                            $jadwal_per_tanggal[$date_str] = true;
                        }
                    }

                    // 3. Count days present matching scheduled dates
                    $att_rows = $db->table('ci_timesheet')
                        ->where('employee_id', $staff_id)
                        ->where('attendance_date >=', $meal_month_start)
                        ->where('attendance_date <=', $meal_month_end)
                        ->get()->getResultArray();

                    $present_dates = [];
                    foreach ($att_rows as $att) {
                        $tgl = $att['attendance_date'];
                        if (isset($jadwal_per_tanggal[$tgl])) {
                            if (!empty($att['clock_in']) || !empty($att['clock_out'])) {
                                $hari_hadir++;
                                $present_dates[] = $tgl;
                            }
                        }
                    }

                    if ($hari_kerja_wajib > 0) {
                        $hari_tidak_masuk = max(0, $hari_kerja_wajib - $hari_hadir);
                        $potongan_absensi_total = $hari_tidak_masuk * $POTONGAN_PER_HARI_ALPHA;
                    }
                }
            }

            // Overtime / Lembur
            $total_overtime = 0;
            $cnt_ot = 0;
            if ($db->tableExists('ci_timesheet_request')) {
                $ot_rows = $db->table('ci_timesheet_request')
                    ->where('staff_id', $staff_id)
                    ->where('is_approved', 1)
                    ->where('overtime_amount >', 0)
                    ->groupStart()
                        ->like('request_date', $salary_month, 'after')
                        ->orWhere('request_month', $salary_month)
                    ->groupEnd()
                    ->get()->getResultArray();
                $cnt_ot = count($ot_rows);
                foreach ($ot_rows as $otr) {
                    $total_overtime += (float)($otr['overtime_amount'] ?? 0);
                }
            }

            $total_hari_uang_makan = $hari_hadir + $cnt_ot;
            $total_uang_makan = $total_hari_uang_makan * $UANG_MAKAN_PER_HARI;

            $total_allowance = 0;
            foreach ($allowances as $a) $total_allowance += $a['contract_amount'];
            $total_allowance += $total_uang_makan;
            if ($total_overtime > 0) {
                $total_allowance += $total_overtime;
            }

            $total_commission = 0;
            foreach ($commissions as $c) $total_commission += $c['contract_amount'];

            $total_others = 0;
            foreach ($others as $o) $total_others += $o['contract_amount'];

            $total_statutory = 0;
            foreach ($statutory as $s) $total_statutory += $s['contract_amount'];

            // Advance Salary Deductions
            $deduct_salary = 0;
            $advance_salary_check = $AdvanceSalaryModel->where(['employee_id' => $staff_id, 'status' => 1, 'salary_type' => 'advance'])->first();
            if ($advance_salary_check && $advance_salary_check['advance_amount'] != $advance_salary_check['total_paid']) {
                $re_amount = $advance_salary_check['advance_amount'] - $advance_salary_check['total_paid'];
                $deduct_salary = ($advance_salary_check['one_time_deduct'] == 1) ? $re_amount : min($advance_salary_check['monthly_installment'], $re_amount);
            }

            // Loan Deductions
            $lo_deduct_salary = 0;
            $loan_salary_check = $AdvanceSalaryModel->where(['employee_id' => $staff_id, 'status' => 1, 'salary_type' => 'loan'])->first();
            if ($loan_salary_check && $loan_salary_check['advance_amount'] != $loan_salary_check['total_paid']) {
                $lo_re_amount = $loan_salary_check['advance_amount'] - $loan_salary_check['total_paid'];
                $lo_deduct_salary = ($loan_salary_check['one_time_deduct'] == 1) ? $lo_re_amount : min($loan_salary_check['monthly_installment'], $lo_re_amount);
            }

            $optional_deductions = $OptionalDeductionsModel->where(['user_id' => $staff_id, 'month' => $salary_month])->findAll();
            $total_optional = 0;
            foreach ($optional_deductions as $od) $total_optional += $od['contract_amount'];

            $net_salary = ($basic_salary + $total_allowance + $total_commission + $total_others) - ($total_statutory + $deduct_salary + $lo_deduct_salary + $total_optional + $potongan_absensi_total);

            $makan_label = "Uang Makan ($total_hari_uang_makan hari" . ($cnt_ot > 0 ? " [lembur $cnt_ot hari]" : "") . ")";
            $allowance_list = array_merge(
                array_map(fn($a) => ['title' => $a['option_title'], 'amount' => $a['contract_amount']], $allowances),
                [['title' => $makan_label, 'amount' => $total_uang_makan]]
            );
            if ($total_overtime > 0) {
                $allowance_list[] = ['title' => "Uang Lembur ({$cnt_ot}x lembur)", 'amount' => $total_overtime];
            }

            $breakdown = [
                'basic_salary' => $basic_salary,
                'allowances' => $allowance_list,
                'commissions' => array_map(fn($c) => ['title' => $c['option_title'], 'amount' => $c['contract_amount']], $commissions),
                'other_payments' => array_map(fn($o) => ['title' => $o['option_title'], 'amount' => $o['contract_amount']], $others),
                'statutory_deductions' => array_map(fn($s) => ['title' => $s['option_title'], 'amount' => $s['contract_amount']], $statutory),
                'optional_deductions' => array_map(fn($od) => ['title' => $od['option_title'], 'amount' => $od['contract_amount']], $optional_deductions),
                'advance_salary_deduct' => $deduct_salary,
                'loan_deduct' => $lo_deduct_salary,
                'potongan_absensi' => $potongan_absensi_total,
                'net_salary' => $net_salary
            ];

            return ['status' => true, 'breakdown' => $breakdown];
        } catch (\Throwable $e) {
            log_message('error', '[MobilePayroll] get_payroll_preview_internal error: ' . $e->getMessage());
            return ['status' => false];
        }
    }

    public function get_payroll_history()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            $user_id = $this->request->getVar('user_id');
            if (!$this->check_mobile_resource($user_id, 'mobile_payroll_enable') || !$this->check_mobile_resource($user_id, 'mobile_payroll_view')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk melihat riwayat payroll.'], 403);
            }
            $db = \Config\Database::connect();

            // Get User Info
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found: ' . $user_id], 404);
            }

            $query = $db->table('ci_payslips p')
                ->select('p.*, u.first_name, u.last_name, u.profile_photo, u.email')
                ->join('ci_erp_users u', 'p.staff_id = u.user_id');

            // Broad Admin Check (company, super_user, role 0, or has mobile_payroll_pay permission)
            $is_payroll_admin = in_array(strtolower($user['user_type'] ?? ''), ['company', 'super_user', 'superadmin', 'super_admin'], true)
                || (int)($user['user_role_id'] ?? -1) === 0
                || $this->check_mobile_resource($user_id, 'mobile_payroll_pay');

            if ($is_payroll_admin) {
                $target_company_id = (strtolower($user['user_type'] ?? '') === 'company')
                    ? (int)$user['user_id']
                    : (int)($user['company_id'] ?? 0);
                $query->groupStart()
                    ->where('p.company_id', $target_company_id)
                    ->orWhere('p.company_id', 0)
                    ->orWhere('p.company_id', null)
                    ->groupEnd();
            } else {
                $query->where('p.staff_id', $user_id);
            }

            $history = $query->orderBy('p.payslip_id', 'DESC')
                ->get()
                ->getResultArray();

            return $this->respond(['status' => true, 'data' => $history]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_payslip_details()
    {
        error_reporting(0);
        ini_set('display_errors', '0');
        while (ob_get_level() > 0) ob_end_clean();

        try {
            $user_id = $this->request->getVar('user_id');
            if (!$this->check_mobile_resource($user_id, 'mobile_payroll_enable') || !$this->check_mobile_resource($user_id, 'mobile_payroll_view')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki hak akses untuk melihat rincian slip gaji.'], 403);
            }
            $db = \Config\Database::connect();
            $payslip_id = $this->request->getVar('payslip_id');

            $payslip = $db->table('ci_payslips')->where('payslip_id', $payslip_id)->get()->getRowArray();
            if (!$payslip) {
                return $this->respond(['status' => false, 'message' => 'Payslip not found'], 404);
            }

            $allowances           = $db->table('ci_payslip_allowances')->where('payslip_id', $payslip_id)->get()->getResultArray();
            $commissions          = $db->table('ci_payslip_commissions')->where('payslip_id', $payslip_id)->get()->getResultArray();
            $statutory_deductions = $db->table('ci_payslip_statutory_deductions')->where('payslip_id', $payslip_id)->get()->getResultArray();
            $other_payments       = $db->table('ci_payslip_other_payments')->where('payslip_id', $payslip_id)->get()->getResultArray();

            $all_deductions = [];

            // 1. Statutory deductions
            foreach ($statutory_deductions as $s) {
                $all_deductions[] = [
                    'statutory_deduction_label'  => $s['pay_title'],
                    'statutory_deduction_amount' => $s['pay_amount']
                ];
            }

            // 2. Optional deductions (Kasbon, BPJS, dll) from ci_employee_optional_deductions
            $salary_month = $payslip['salary_month'] ?? '';
            $month_map = [
                '01' => 'januari', '02' => 'februari', '03' => 'maret', '04' => 'april',
                '05' => 'mei', '06' => 'juni', '07' => 'juli', '08' => 'agustus',
                '09' => 'september', '10' => 'oktober', '11' => 'november', '12' => 'desember'
            ];
            $parts = explode('-', $salary_month);
            $month_key = $parts[1] ?? '';
            $target_month = $month_map[$month_key] ?? '';

            if (!empty($target_month)) {
                $optional_deductions = $db->table('ci_employee_optional_deductions')
                    ->where('user_id', $payslip['staff_id'])
                    ->where('month', $target_month)
                    ->get()->getResultArray();

                foreach ($optional_deductions as $op) {
                    $all_deductions[] = [
                        'statutory_deduction_label'  => !empty($op['option_title']) ? $op['option_title'] : 'Kasbon',
                        'statutory_deduction_amount' => $op['contract_amount']
                    ];
                }
            }

            // 3. Advance Salary / Kasbon from ci_payslips
            if (!empty($payslip['advance_salary_amount']) && (float)$payslip['advance_salary_amount'] > 0) {
                // Hindari duplikasi jika sudah terdaftar dari optional deductions
                $has_kasbon = false;
                foreach ($all_deductions as $d) {
                    if (stripos($d['statutory_deduction_label'], 'kasbon') !== false || stripos($d['statutory_deduction_label'], 'advance') !== false) {
                        $has_kasbon = true;
                        break;
                    }
                }
                if (!$has_kasbon) {
                    $all_deductions[] = [
                        'statutory_deduction_label'  => 'Kasbon',
                        'statutory_deduction_amount' => $payslip['advance_salary_amount']
                    ];
                }
            }

            // 4. Loan from ci_payslips
            if (!empty($payslip['loan_amount']) && (float)$payslip['loan_amount'] > 0) {
                $all_deductions[] = [
                    'statutory_deduction_label'  => 'Pinjaman (Loan)',
                    'statutory_deduction_amount' => $payslip['loan_amount']
                ];
            }

            $data = [
                'payslip'              => $payslip,
                'allowances'           => array_map(fn($a) => ['allowance_label' => $a['pay_title'], 'allowance_amount' => $a['pay_amount']], $allowances),
                'commissions'          => array_map(fn($c) => ['commission_label' => $c['pay_title'], 'commission_amount' => $c['pay_amount']], $commissions),
                'statutory_deductions' => $all_deductions,
                'other_payments'       => array_map(fn($o) => ['other_payment_label' => $o['pay_title'], 'other_payment_amount' => $o['pay_amount']], $other_payments),
            ];

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint API riwayat slip gaji bulanan staff beserta rincian potongan dan tunjangan (#5987)
     */
    public function get_payslip_history()
    {
        try {
            $userId = $this->request->getGet('user_id') ?? $this->request->getVar('user_id');
            if (!$userId) {
                return $this->respond(['status' => false, 'message' => 'user_id wajib diisi'], 400);
            }

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);
            }

            $month = $this->request->getGet('month');

            $query = $db->table('ci_payslips p')
                ->select('p.payslip_id, p.staff_id, p.salary_month, p.basic_salary, p.net_salary, p.total_allowances, p.total_deductions, p.total_commissions, p.total_other_payments, p.advance_salary_amount, p.loan_amount, p.payment_method, p.status, p.created_at')
                ->where('p.staff_id', $userId);

            if (!empty($month)) {
                $query->where('p.salary_month', $month);
            }

            $payslips = $query->orderBy('p.salary_month', 'DESC')->get()->getResultArray();

            $formatted = [];
            foreach ($payslips as $ps) {
                $formatted[] = [
                    'payslip_id'          => (int)$ps['payslip_id'],
                    'salary_month'        => $ps['salary_month'],
                    'salary_month_label'  => date('F Y', strtotime($ps['salary_month'] . '-01')),
                    'basic_salary'        => (float)$ps['basic_salary'],
                    'net_salary'          => (float)$ps['net_salary'],
                    'total_allowances'    => (float)$ps['total_allowances'],
                    'total_deductions'    => (float)$ps['total_deductions'],
                    'advance_salary_amount'=> (float)$ps['advance_salary_amount'],
                    'loan_amount'         => (float)$ps['loan_amount'],
                    'payment_method'      => $ps['payment_method'],
                    'is_paid'             => (int)$ps['status'] === 1,
                    'created_at'          => $ps['created_at']
                ];
            }

            return $this->respond([
                'status'  => true,
                'message' => 'Riwayat slip gaji berhasil diambil',
                'data'    => $formatted
            ], 200);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint API pengajuan kasbon atau advance salary langsung dari mobile (#5990)
     */
    public function request_advance_salary()
    {
        try {
            $userId = $this->request->getPost('user_id') ?? $this->request->getVar('user_id');
            $advanceAmount = (float)($this->request->getPost('advance_amount') ?? $this->request->getVar('advance_amount') ?? 0);
            $reason = trim($this->request->getPost('reason') ?? $this->request->getVar('reason') ?? '');
            $monthYear = $this->request->getPost('month_year') ?? $this->request->getVar('month_year') ?? date('Y-m');
            $oneTimeDeduct = (int)($this->request->getPost('one_time_deduct') ?? $this->request->getVar('one_time_deduct') ?? 1);
            $emiAmount = (float)($this->request->getPost('emi_amount') ?? $this->request->getVar('emi_amount') ?? 0);

            if (!$userId) {
                return $this->respond(['status' => false, 'message' => 'user_id wajib diisi'], 400);
            }
            if ($advanceAmount <= 0) {
                return $this->respond(['status' => false, 'message' => 'Nominal pengajuan kasbon harus lebih dari 0'], 400);
            }
            if (empty($reason)) {
                return $this->respond(['status' => false, 'message' => 'Alasan pengajuan kasbon wajib diisi'], 400);
            }

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);
            }

            $companyId = ($user['user_type'] === 'staff') ? ($user['company_id'] ?? $userId) : $userId;

            $staffDetail = $db->table('ci_staff_details')->where('user_id', $userId)->get()->getRowArray();
            if (!$staffDetail) {
                $staffDetail = $db->table('ci_erp_users_details')->where('user_id', $userId)->get()->getRowArray();
            }

            $basicSalary = (float)($staffDetail['basic_salary'] ?? 0);

            // 1. Validasi plafon 50% gaji pokok (#5981)
            if ($basicSalary > 0) {
                $maxAllowed = $basicSalary * 0.50;
                if ($advanceAmount > $maxAllowed) {
                    return $this->respond([
                        'status'  => false,
                        'message' => 'Plafon pengajuan kasbon maksimal 50% dari gaji pokok (Maks. Rp ' . number_format($maxAllowed, 0, ',', '.') . ').'
                    ], 400);
                }
            }

            // 2. Validasi batas maksimal akumulasi sisa cicilan aktif (#5989)
            $activeAdvances = $db->table('ci_advance_salary')
                ->where('employee_id', $userId)
                ->where('status', 1)
                ->where('salary_type', 'advance')
                ->get()->getResultArray();

            $totalOutstanding = 0;
            foreach ($activeAdvances as $adv) {
                $totalOutstanding += max(0, (float)$adv['advance_amount'] - (float)$adv['total_paid']);
            }

            if ($basicSalary > 0 && ($totalOutstanding + $advanceAmount) > $basicSalary) {
                return $this->respond([
                    'status'  => false,
                    'message' => 'Gagal: Total sisa kasbon aktif berjalan Anda (Rp ' . number_format($totalOutstanding, 0, ',', '.') . ') ditambah pengajuan baru melebihi batas 1 bulan gaji pokok.'
                ], 400);
            }

            $installment = ($oneTimeDeduct === 1 || $emiAmount <= 0) ? $advanceAmount : $emiAmount;

            $insertData = [
                'company_id'             => $companyId,
                'employee_id'            => $userId,
                'month_year'             => $monthYear,
                'salary_type'            => 'advance',
                'payment_method'         => 'bank_transfer',
                'advance_amount'         => $advanceAmount,
                'one_time_deduct'        => $oneTimeDeduct,
                'monthly_installment'    => $installment,
                'total_paid'             => 0,
                'reason'                 => $reason,
                'status'                 => 0, // Pending
                'is_deducted_from_salary'=> 0,
                'created_at'             => date('d-m-Y H:i:s')
            ];

            $db->table('ci_advance_salary')->insert($insertData);
            $newId = $db->insertID();

            return $this->respond([
                'status'  => true,
                'message' => 'Pengajuan kasbon berhasil dikirim, menunggu persetujuan manajemen.',
                'data'    => [
                    'advance_salary_id'   => $newId,
                    'advance_amount'      => $advanceAmount,
                    'monthly_installment' => $installment,
                    'month_year'          => $monthYear,
                    'status'              => 'Pending'
                ]
            ], 201);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}
