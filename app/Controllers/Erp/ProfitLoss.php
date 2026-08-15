<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\InvoicesModel;
use App\Models\TransactionsModel;
use App\Models\PayrollModel;

class ProfitLoss extends BaseController
{
    /**
     * Halaman Utama Profit & Loss Statement (Laba / Rugi)
     */
    public function index()
    {
        $session = \Config\Services::session();
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();

        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        // Cek hak akses jika staff
        if ($user_info['user_type'] == 'staff') {
            $staff_resources = staff_role_resource();
            if (!in_array('profit_loss1', $staff_resources)) {
                $db = \Config\Database::connect();
                $role = $db->table('ci_staff_roles')->where('role_id', $user_info['user_role_id'])->get()->getRow();
                if (!$role || strtolower($role->role_name) !== 'super admin') {
                    $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                    return redirect()->to(site_url('erp/desk'));
                }
            }
        }

        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];
        $xin_system = erp_company_settings();
        $ci_erp_settings = $SystemModel->where('setting_id', 1)->first();

        // Default rentang tanggal: Bulan Berjalan (1 s/d akhir bulan)
        $start_date = $this->request->getGet('start_date') ?: date('Y-m-01');
        $end_date   = $this->request->getGet('end_date') ?: date('Y-m-t');

        // Ambil data kalkulasi Laba Rugi
        $statement_data = $this->calculateStatement($company_id, $start_date, $end_date);

        $data = [
            'title'            => 'Profit & Loss Statement (Laba / Rugi) | ' . ($ci_erp_settings['application_name'] ?? 'ISN HRIS'),
            'path_url'         => 'profit_loss',
            'breadcrumbs'      => 'Profit & Loss Statement (Laba / Rugi)',
            'user_info'        => $user_info,
            'company_id'       => $company_id,
            'xin_system'       => $xin_system,
            'currency'         => $xin_system['default_currency'] ?? 'IDR',
            'start_date'       => $start_date,
            'end_date'         => $end_date,
            'statement'        => $statement_data
        ];

        $data['subview'] = view('erp/profit_loss/profit_loss_statement', $data);
        return view('erp/layout/layout_main', $data);
    }

    /**
     * AJAX endpoint untuk filter data real-time
     */
    public function get_statement_ajax()
    {
        $session = \Config\Services::session();
        $UsersModel = new UsersModel();

        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized']);
        }

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

        $start_date = $this->request->getPost('start_date') ?: date('Y-m-01');
        $end_date   = $this->request->getPost('end_date') ?: date('Y-m-t');

        $statement = $this->calculateStatement($company_id, $start_date, $end_date);

        return $this->response->setJSON([
            'status'     => true,
            'start_date' => $start_date,
            'end_date'   => $end_date,
            'statement'  => $statement
        ]);
    }

    /**
     * Cetak Statement Laba Rugi
     */
    public function print_statement()
    {
        $session = \Config\Services::session();
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();

        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];
        $xin_system = erp_company_settings();
        $ci_erp_settings = $SystemModel->where('setting_id', 1)->first();

        $start_date = $this->request->getGet('start_date') ?: date('Y-m-01');
        $end_date   = $this->request->getGet('end_date') ?: date('Y-m-t');

        $statement_data = $this->calculateStatement($company_id, $start_date, $end_date);

        $data = [
            'title'           => 'Laporan Laba Rugi (' . date('d M Y', strtotime($start_date)) . ' - ' . date('d M Y', strtotime($end_date)) . ')',
            'user_info'       => $user_info,
            'company_id'      => $company_id,
            'xin_system'      => $xin_system,
            'ci_erp_settings' => $ci_erp_settings,
            'currency'        => $xin_system['default_currency'] ?? 'IDR',
            'start_date'      => $start_date,
            'end_date'        => $end_date,
            'statement'       => $statement_data
        ];

        return view('erp/profit_loss/profit_loss_print', $data);
    }

    /**
     * Business Logic: Kalkulasi Akumulasi Keuangan Real-Time
     */
    private function calculateStatement($company_id, $start_date, $end_date)
    {
        $db = \Config\Database::connect();

        // 1. PENDAPATAN: INVOICE LUNAS (Paid Invoices)
        $invoices_builder = $db->table('ci_invoices i')
            ->select('i.invoice_id, i.invoice_number, i.invoice_date, i.grand_total, i.payment_method, i.status, u.first_name, u.last_name, u.company_name')
            ->join('ci_erp_users u', 'i.client_id = u.user_id', 'left')
            ->where('i.company_id', $company_id)
            ->where('i.status', 1) // 1 = Lunas / Paid
            ->where('DATE(i.invoice_date) >=', $start_date)
            ->where('DATE(i.invoice_date) <=', $end_date)
            ->orderBy('i.invoice_date', 'DESC');
        
        $paid_invoices_query = $invoices_builder->get();
        $paid_invoices = $paid_invoices_query ? $paid_invoices_query->getResultArray() : [];
        $total_invoices_amount = 0;
        foreach ($paid_invoices as $inv) {
            $total_invoices_amount += (float)$inv['grand_total'];
        }

        // 2. PENDAPATAN: DEPOSIT / TRANSAKSI INCOME LAINNYA
        $transactions_income_builder = $db->table('ci_finance_transactions t')
            ->select('t.transaction_id, t.transaction_date, t.amount, t.description, t.reference, c.category_name')
            ->join('ci_erp_constants c', 't.entity_category_id = c.constants_id', 'left')
            ->where('t.company_id', $company_id)
            ->where('t.transaction_type', 'income')
            ->where('DATE(t.transaction_date) >=', $start_date)
            ->where('DATE(t.transaction_date) <=', $end_date)
            ->orderBy('t.transaction_date', 'DESC');

        $income_query = $transactions_income_builder->get();
        $income_transactions = $income_query ? $income_query->getResultArray() : [];
        $total_other_income = 0;
        foreach ($income_transactions as $inc) {
            $total_other_income += (float)$inc['amount'];
        }

        // Total Seluruh Pendapatan (Gross Revenue)
        $total_revenue = $total_invoices_amount + $total_other_income;

        // 3. BEBAN OPERASIONAL (Operating Expenses)
        $expenses_builder = $db->table('ci_finance_transactions t')
            ->select('t.transaction_id, t.transaction_date, t.amount, t.description, t.reference, COALESCE(c.category_name, "Operasional Umum") as category_name')
            ->join('ci_erp_constants c', 't.entity_category_id = c.constants_id', 'left')
            ->where('t.company_id', $company_id)
            ->where('t.transaction_type', 'expense')
            ->where('DATE(t.transaction_date) >=', $start_date)
            ->where('DATE(t.transaction_date) <=', $end_date)
            ->orderBy('t.transaction_date', 'DESC');

        $expenses_query = $expenses_builder->get();
        $expenses_list = $expenses_query ? $expenses_query->getResultArray() : [];
        $total_operating_expenses = 0;
        $expenses_by_category = [];

        foreach ($expenses_list as $exp) {
            $amt = (float)$exp['amount'];
            $total_operating_expenses += $amt;
            $cat = $exp['category_name'] ?: 'Operasional Umum';
            if (!isset($expenses_by_category[$cat])) {
                $expenses_by_category[$cat] = 0;
            }
            $expenses_by_category[$cat] += $amt;
        }

        // 4. BEBAN GAJI & UPAH (Payroll Expenses)
        // Ambil payslips yang salary_month berada di dalam rentang waktu
        $start_month = date('Y-m', strtotime($start_date));
        $end_month   = date('Y-m', strtotime($end_date));

        $payroll_builder = $db->table('ci_payslips p')
            ->select('p.payslip_id, p.salary_month, p.basic_salary, p.net_salary, p.total_allowances, p.total_commissions, p.created_at, u.first_name, u.last_name, u.employee_id, d.designation_name')
            ->join('ci_erp_users u', 'p.staff_id = u.user_id', 'left')
            ->join('ci_designations d', 'u.designation_id = d.designation_id', 'left')
            ->where('p.company_id', $company_id)
            ->where("p.salary_month >=", $start_month)
            ->where("p.salary_month <=", $end_month)
            ->orderBy('p.salary_month', 'DESC');

        $payroll_query = $payroll_builder->get();
        $payroll_list = $payroll_query ? $payroll_query->getResultArray() : [];
        $total_payroll_expenses = 0;
        $payroll_by_month = [];

        foreach ($payroll_list as $pay) {
            $amt = (float)$pay['net_salary'];
            $total_payroll_expenses += $amt;
            $m = $pay['salary_month'];
            if (!isset($payroll_by_month[$m])) {
                $payroll_by_month[$m] = [
                    'month_label' => date('F Y', strtotime($m . '-01')),
                    'total'       => 0,
                    'count'       => 0
                ];
            }
            $payroll_by_month[$m]['total'] += $amt;
            $payroll_by_month[$m]['count'] += 1;
        }

        // 5. TOTAL BEBAN KESELURUHAN & LABA / RUGI BERSIH
        $total_total_expenses = $total_operating_expenses + $total_payroll_expenses;
        $net_profit_loss      = $total_revenue - $total_total_expenses;
        $is_profit            = ($net_profit_loss >= 0);
        $profit_margin        = ($total_revenue > 0) ? round(($net_profit_loss / $total_revenue) * 100, 2) : 0;

        return [
            'start_date'               => $start_date,
            'end_date'                 => $end_date,
            'total_revenue'            => $total_revenue,
            'total_invoices_amount'    => $total_invoices_amount,
            'paid_invoices_count'      => count($paid_invoices),
            'paid_invoices'            => $paid_invoices,
            'total_other_income'       => $total_other_income,
            'income_transactions_count'=> count($income_transactions),
            'income_transactions'      => $income_transactions,
            'total_operating_expenses' => $total_operating_expenses,
            'operating_expenses_count' => count($expenses_list),
            'expenses_list'            => $expenses_list,
            'expenses_by_category'     => $expenses_by_category,
            'total_payroll_expenses'   => $total_payroll_expenses,
            'payroll_count'            => count($payroll_list),
            'payroll_list'             => $payroll_list,
            'payroll_by_month'         => $payroll_by_month,
            'total_total_expenses'     => $total_total_expenses,
            'net_profit_loss'          => $net_profit_loss,
            'is_profit'                => $is_profit,
            'profit_margin'            => $profit_margin
        ];
    }
}
