<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class DashboardController extends BaseMobileController
{
    public function get_dashboard_data()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        try {
            $db = \Config\Database::connect();

            // 1. Get User Basic Info with Role
            $user = $db->table('ci_erp_users u')
                ->select('u.*, r.role_name, ud.department_id, ud.designation_id')
                ->join('ci_staff_roles r', 'u.user_role_id = r.role_id', 'left')
                ->join('ci_erp_users_details ud', 'u.user_id = ud.user_id', 'left')
                ->where('u.user_id', $user_id)
                ->get()->getRowArray();

            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $role_name = $user['role_name'];
            $role_resources = '';
            if ($user['user_role_id'] == 0) {
                $role_name = 'Administrator';
                // Daftar izin NYATA yang sama seperti saat login (SemuaIzinTrait).
                // Dulu di sini masih string 'all', sehingga penyegaran dashboard
                // menghapus izin yang baru saja didapat Administrator saat login.
                $role_resources = $this->_semuaResource($db);
            } else {
                if (empty($role_name)) {
                    $role_name = 'Staff';
                }
                $role = $db->table('ci_staff_roles')
                    ->where('role_id', $user['user_role_id'])
                    ->get()
                    ->getRowArray();
                $role_resources = $role['role_resources'] ?? '';
            }

            $company_id = $user['company_id'];
            $is_customer = ($user['user_type'] === 'customer' || (int)$user['user_role_id'] === 21);

            $working_duration = '0 Hari';
            $shift_val = 'No Shift';
            $shift_in_time = null;
            $shift_out_time = null;
            $active_attendance = null;
            $leave_count = 0;
            $overtime_count = 0;
            $travel_count = 0;
            $payroll_total  = 0.0;
            $payroll_this_month = 0.0;

            if (!$is_customer) {
                // 2. Get Employee Details (Shift, Join Date)
                $details = $db->table('ci_erp_users_details')->where('user_id', $user_id)->get()->getRowArray();

            // 3. Calculate Working Duration
            $working_duration = '0 Hari';
            if ($details && !empty($details['date_of_joining'])) {
                $join_date = new \DateTime($details['date_of_joining']);
                $today = new \DateTime();
                $diff = $join_date->diff($today);
                $parts = [];
                if ($diff->y > 0) $parts[] = $diff->y . ' Thn';
                if ($diff->m > 0) $parts[] = $diff->m . ' Bln';
                if ($diff->d > 0) $parts[] = $diff->d . ' Hari';
                $working_duration = !empty($parts) ? implode(' ', $parts) : '0 Hari';
            }

            // 4. Get Shift Info & Today Status
            $shift_val = 'No Shift';
            $shift_in_time = null;
            $shift_out_time = null;
            if ($details && $details['office_shift_id']) {
                $shift = $db->table('ci_office_shifts')->where('office_shift_id', $details['office_shift_id'])->get()->getRowArray();
                if ($shift) {
                    $day = date('l');
                    $in_key = strtolower($day) . '_in_time';
                    $out_key = strtolower($day) . '_out_time';
                    if (!empty($shift[$in_key])) {
                        $shift_in_time = $shift[$in_key];
                        $shift_out_time = $shift[$out_key];
                        $in = date("h:i a", strtotime($shift_in_time));
                        $out = date("h:i a", strtotime($shift_out_time));
                        $shift_val = "$in - $out";
                    } else {
                        $shift_val = 'Holiday';
                    }
                }
            }

            // 5. Check Active Attendance (Open record or today's record)
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $today_date = date('Y-m-d');

            $active_attendance = $db->table('ci_timesheet')
                ->where('employee_id', $user_id)
                ->groupStart()
                ->where('attendance_date', $today_date)
                ->orWhere('attendance_date', $yesterday)
                ->groupEnd()
                ->where('clock_out', '')
                ->orderBy('attendance_date', 'DESC')
                ->get()->getRowArray();

            // If no open record, check if they already clocked in and out today
            if (!$active_attendance) {
                $today_record = $db->table('ci_timesheet')
                    ->where('employee_id', $user_id)
                    ->where('attendance_date', $today_date)
                    ->get()->getRowArray();
                if ($today_record) {
                    $active_attendance = $today_record;
                }
            }

            // 6. Counts (Leave, Overtime, Travel) tahun berjalan - cache ringan 60 detik
            $current_year = date('Y');
            $counts_cache_key = "dash_counts_{$user_id}_{$current_year}";
            $cached_counts = cache($counts_cache_key);
            if ($cached_counts && is_array($cached_counts)) {
                $leave_count = (int)($cached_counts['leave'] ?? 0);
                $overtime_count = (int)($cached_counts['overtime'] ?? 0);
                $travel_count = (int)($cached_counts['travel'] ?? 0);
            } else {
                $leave_count = $db->table('ci_leave_applications')
                    ->where('employee_id', $user_id)
                    ->like('from_date', $current_year . '-', 'after')
                    ->countAllResults();
                $overtime_count = $db->table('ci_timesheet_request')
                    ->where('staff_id', $user_id)
                    ->like('request_date', $current_year . '-', 'after')
                    ->countAllResults();
                $travel_count = $db->table('ci_travels')
                    ->where('employee_id', $user_id)
                    ->like('start_date', $current_year . '-', 'after')
                    ->countAllResults();
                cache()->save($counts_cache_key, [
                    'leave' => $leave_count,
                    'overtime' => $overtime_count,
                    'travel' => $travel_count,
                ], 60);
            }

            // 7. Payroll - optimized to single query with cache ringan 60 detik
            $payroll_role_key = ($user['user_role_id'] == 0 || $user['user_type'] == 'super_user') ? "admin_{$company_id}" : "staff_{$user_id}";
            $payroll_cache_key = "dash_payroll_{$payroll_role_key}_" . date('Y-m');
            $cached_payroll = cache($payroll_cache_key);
            if ($cached_payroll && is_array($cached_payroll)) {
                $payroll_total  = (float)($cached_payroll['total'] ?? 0);
                $payroll_this_month = (float)($cached_payroll['this_month'] ?? 0);
            } else {
                $payroll_q = $db->table('ci_payslips')->select('SUM(net_salary) as total, 
                             SUM(CASE WHEN salary_month = "' . date('Y-m') . '" THEN net_salary ELSE 0 END) as this_month');

                if ($user['user_role_id'] == 0 || $user['user_type'] == 'super_user') {
                    $payroll_q->where('company_id', $company_id);
                } else {
                    $payroll_q->where('staff_id', $user_id);
                }

                $payroll_query = $payroll_q->get()->getRowArray();

                $payroll_total  = (float)($payroll_query['total'] ?? 0);
                $payroll_this_month = (float)($payroll_query['this_month'] ?? 0);

                cache()->save($payroll_cache_key, [
                    'total' => $payroll_total,
                    'this_month' => $payroll_this_month,
                ], 60);
            }
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'user' => [
                        'id'   => $user['user_id'],
                        'nama' => $user['first_name'] . ' ' . $user['last_name'],
                        'username' => $user['username'],
                        'email'    => $user['email'],
                        'biometric_enabled' => (int)$user['biometric_enabled'],
                        'profile_photo' => $user['profile_photo'],
                        'role_name' => $role_name,
                        'role_resources' => $role_resources,
                        'department_id' => $user['department_id'] ?? 0,
                        'designation_id' => $user['designation_id'] ?? 0,
                        'company_id' => $user['company_id'],
                        'user_type' => $user['user_type'],
                        'user_role_id' => (int)$user['user_role_id'],
                    ],
                    'stats' => [
                        'working_duration' => $working_duration,
                        'leave_count' => $leave_count,
                        'overtime_count' => $overtime_count,
                        'travel_count' => $travel_count,
                        'shift' => $shift_val,
                        'shift_in' => $shift_in_time,
                        'shift_out' => $shift_out_time,
                    ],
                    'attendance' => $active_attendance ? [
                        'id' => $active_attendance['time_attendance_id'],
                        'date' => $active_attendance['attendance_date'],
                        'clock_in' => ($active_attendance['clock_in'] && $active_attendance['clock_in'] != '-') ? date('H:i', strtotime($active_attendance['clock_in'])) : '-',
                        'clock_out' => ($active_attendance['clock_out'] && $active_attendance['clock_out'] != '-') ? date('H:i', strtotime($active_attendance['clock_out'])) : '-',
                        'status' => $active_attendance['attendance_status'],
                        'is_late' => (!empty($active_attendance['time_late']) && $active_attendance['time_late'] != '00:00'),
                        'late_time' => $active_attendance['time_late'],
                        'is_early' => (!empty($active_attendance['early_leaving']) && $active_attendance['early_leaving'] != '00:00'),
                        'early_time' => $active_attendance['early_leaving'],
                        'break_in' => ($active_attendance['break_in'] && $active_attendance['break_in'] != '-') ? date('H:i', strtotime($active_attendance['break_in'])) : '-',
                        'break_out' => ($active_attendance['break_out'] && $active_attendance['break_out'] != '-') ? date('H:i', strtotime($active_attendance['break_out'])) : '-',
                    ] : null,
                    'payroll' => [
                        'total' => $payroll_total,
                        'this_month' => $payroll_this_month
                    ]
                ]
            ], 200);
        } catch (\Exception $e) {
            while (ob_get_level() > 0) ob_end_clean();
            return $this->respond([
                'status'  => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }


    public function get_reports_data()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        try {
            $db = \Config\Database::connect();
            $TransactionsModel = new \App\Models\TransactionsModel();
            $UsersModel = new \App\Models\UsersModel();

            $user = $UsersModel->where('user_id', $user_id)->first();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            // Check primary permission
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_enable')) {
                return $this->respond(['status' => false, 'message' => 'You do not have permission to access reports'], 403);
            }

            $company_id = $user['company_id'];

            // Cache ringan 60 detik untuk agregasi data laporan berat (finansial, stok, sewa, payroll)
            // agar server Hostinger tidak terbebani query berulang saat banyak HP membuka bersamaan.
            $summary_cache_key = "mobile_reports_summary_{$company_id}_" . date('Y-m');
            $summary_data = cache($summary_cache_key);

            if ($summary_data && is_array($summary_data)) {
                $monthlyDeposit     = (float)($summary_data['monthlyDeposit'] ?? 0);
                $monthlyExpense     = (float)($summary_data['monthlyExpense'] ?? 0);
                $monthlyNetIncome   = (float)($summary_data['monthlyNetIncome'] ?? 0);
                $yearlyNetIncome    = (float)($summary_data['yearlyNetIncome'] ?? 0);
                $cat_data           = (array)($summary_data['cat_data'] ?? []);
                $payroll_this_month = (float)($summary_data['payroll_this_month'] ?? 0);
                $payroll_history    = (array)($summary_data['payroll_history'] ?? []);
            } else {
                // 1. Core Financials
                $monthlyDeposit = (float)$TransactionsModel->monthlyDeposit($company_id);
                $monthlyExpense = (float)$TransactionsModel->monthlyExpense($company_id);
                $monthlyNetIncome = $monthlyDeposit - $monthlyExpense;

                // Yearly Net Income (excluding shipping cost)
                $current_year = date('Y');
                $y_inc_row = $db->query(
                    "SELECT COALESCE(SUM(t.amount - COALESCE(r.biaya_kirim, 0)), 0) as total
                     FROM ci_finance_transactions t
                     LEFT JOIN ci_rentals r ON t.reference = r.invoice_number
                     WHERE t.company_id = ?
                       AND t.transaction_type = 'income'
                       AND YEAR(t.transaction_date) = ?",
                    [$company_id, $current_year]
                )->getRowArray();
                $y_inc = ['total' => $y_inc_row['total'] ?? 0];

                $y_exp = $TransactionsModel->where('company_id', $company_id)
                    ->where('transaction_type', 'expense')
                    ->where('YEAR(transaction_date)', $current_year)
                    ->selectSum('amount', 'total')->first();
                $yearlyNetIncome = (float)($y_inc['total'] ?? 0) - (float)($y_exp['total'] ?? 0);

                // 2. Categorized Income (Penjualan Online [stok], Sewa Pribadi, Perusahaan [sewa]) (excluding shipping cost)
                $categories = ['Penjualan Online', 'Sewa Pribadi', 'Perusahaan'];
                $cat_data = [];
                foreach ($categories as $cat_name) {
                    $row = $db->query(
                        "SELECT COALESCE(SUM(t.amount - COALESCE(r.biaya_kirim, 0)), 0) as total 
                         FROM ci_finance_transactions t
                         JOIN ci_erp_constants c ON t.entity_category_id = c.constants_id
                         LEFT JOIN ci_rentals r ON t.reference = r.invoice_number
                         WHERE t.company_id = ? AND t.transaction_type = 'income'
                         AND c.category_name = ? AND MONTH(t.transaction_date) = ? AND YEAR(t.transaction_date) = ?",
                        [$company_id, $cat_name, date('m'), date('Y')]
                    )->getRow();
                    $cat_data[$cat_name] = (float)($row->total ?? 0);
                }

                // 3. Payroll Data
                $payroll_this_month = (float)($db->table('ci_payslips')
                    ->where('company_id', $company_id)
                    ->where('salary_month', date('Y-m'))
                    ->selectSum('net_salary', 'total')
                    ->get()->getRowArray()['total'] ?? 0);

                // Payroll History (6 months)
                $payroll_history = [];
                for ($i = 5; $i >= 0; $i--) {
                    $m = date('Y-m', strtotime("-$i months"));
                    $label = date('M', strtotime("-$i months"));
                    $val = (float)($db->table('ci_payslips')
                        ->where('company_id', $company_id)
                        ->where('salary_month', $m)
                        ->selectSum('net_salary', 'total')
                        ->get()->getRowArray()['total'] ?? 0);
                    $payroll_history[] = ['month' => $label, 'amount' => $val];
                }

                cache()->save($summary_cache_key, [
                    'monthlyDeposit'     => $monthlyDeposit,
                    'monthlyExpense'     => $monthlyExpense,
                    'monthlyNetIncome'   => $monthlyNetIncome,
                    'yearlyNetIncome'    => $yearlyNetIncome,
                    'cat_data'           => $cat_data,
                    'payroll_this_month' => $payroll_this_month,
                    'payroll_history'    => $payroll_history,
                ], 60);
            }

            // 4. Permission-based Filtering (Server Side Protection)
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_income')) {
                $monthlyNetIncome = 0;
                $yearlyNetIncome = 0;
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_expense')) {
                $monthlyExpense = 0;
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_deposit')) {
                $monthlyDeposit = 0;
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_payroll')) {
                $payroll_this_month = 0;
                $payroll_history = [];
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_online_sales')) {
                $cat_data['Penjualan Online'] = 0;
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_personal_rent')) {
                $cat_data['Sewa Pribadi'] = 0;
            }
            if (!$this->check_mobile_resource($user_id, 'mobile_reports_company_rent')) {
                $cat_data['Perusahaan'] = 0;
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'cards' => [
                        'monthly_net_income' => $monthlyNetIncome,
                        'yearly_net_income'  => $yearlyNetIncome,
                        'monthly_expense'    => $monthlyExpense,
                        'monthly_deposit'    => $monthlyDeposit,
                        'cat_online'         => $cat_data['Penjualan Online'],
                        'cat_personal'       => $cat_data['Sewa Pribadi'],
                        'cat_company'        => $cat_data['Perusahaan'],
                        'payroll_this_month' => $payroll_this_month,
                    ],
                    'payroll_history' => $payroll_history,
                    'currency' => 'IDR'
                ]
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}