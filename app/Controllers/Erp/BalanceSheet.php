<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\AccountsModel;
use App\Models\InvoicesModel;
use App\Models\TransactionsModel;
use App\Models\ReceivableModel;

class BalanceSheet extends BaseController
{
    /**
     * Halaman Utama Balance Sheet (Neraca Keuangan)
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

        // Cek hak akses staff
        if ($user_info['user_type'] == 'staff') {
            $staff_resources = staff_role_resource();
            if (!in_array('balance_sheet1', $staff_resources)) {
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

        // Parameter Snapshot: Satu titik tanggal tertentu (default hari ini)
        $as_of_date = $this->request->getGet('as_of_date') ?: date('Y-m-d');

        // Hitung posisi Neraca (Aset, Kewajiban, Ekuitas)
        $sheet_data = $this->calculateBalanceSheet($company_id, $as_of_date, $usession['sup_user_id']);

        $data = [
            'title'            => 'Balance Sheet (Neraca Keuangan) | ' . ($ci_erp_settings['application_name'] ?? 'ISN HRIS'),
            'path_url'         => 'balance_sheet',
            'breadcrumbs'      => 'Balance Sheet (Neraca)',
            'user_info'        => $user_info,
            'company_id'       => $company_id,
            'xin_system'       => $xin_system,
            'currency'         => $xin_system['default_currency'] ?? 'IDR',
            'as_of_date'       => $as_of_date,
            'sheet'            => $sheet_data
        ];

        $data['subview'] = view('erp/balance_sheet/balance_sheet_view', $data);
        return view('erp/layout/layout_main', $data);
    }

    /**
     * AJAX endpoint untuk snapshot real-time
     */
    public function get_snapshot_ajax()
    {
        $session = \Config\Services::session();
        $UsersModel = new UsersModel();

        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized']);
        }

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

        $as_of_date = $this->request->getPost('as_of_date') ?: date('Y-m-d');
        $sheet_data = $this->calculateBalanceSheet($company_id, $as_of_date, $usession['sup_user_id']);

        return $this->response->setJSON([
            'status'     => true,
            'as_of_date' => $as_of_date,
            'sheet'      => $sheet_data
        ]);
    }

    /**
     * Cetak Statement Neraca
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

        $as_of_date = $this->request->getGet('as_of_date') ?: date('Y-m-d');
        $sheet_data = $this->calculateBalanceSheet($company_id, $as_of_date, $usession['sup_user_id']);

        $data = [
            'title'           => 'Neraca Keuangan Per ' . date('d F Y', strtotime($as_of_date)),
            'user_info'       => $user_info,
            'company_id'      => $company_id,
            'xin_system'      => $xin_system,
            'ci_erp_settings' => $ci_erp_settings,
            'currency'        => $xin_system['default_currency'] ?? 'IDR',
            'as_of_date'      => $as_of_date,
            'sheet'           => $sheet_data
        ];

        return view('erp/balance_sheet/balance_sheet_print', $data);
    }

    /**
     * Business Logic: Kalkulasi Posisi Neraca Keuangan (Snapshot Posisi Keuangan)
     */
    private function calculateBalanceSheet($company_id, $as_of_date, $user_id)
    {
        $db = \Config\Database::connect();

        // ═════════════════════════════════════════════════════════════
        // 1. KELOMPOK ASET (ASSETS)
        // ═════════════════════════════════════════════════════════════
        
        // A. Saldo Kas & Bank dari Menu Accounts
        $accounts_query = $db->table('ci_finance_accounts')
            ->where('company_id', $company_id)
            ->orderBy('account_id', 'ASC')
            ->get();
        
        $accounts_list = $accounts_query ? $accounts_query->getResultArray() : [];
        $total_cash_bank = 0;
        foreach ($accounts_list as $acc) {
            $total_cash_bank += (float)$acc['account_balance'];
        }

        // B. Piutang Usaha / Piutang Klien (Unpaid Invoices s/d Tanggal Snapshot)
        $invoices_unpaid_query = $db->table('ci_invoices i')
            ->select('i.invoice_id, i.invoice_number, i.invoice_date, i.invoice_due_date, i.grand_total, u.first_name, u.last_name, u.company_name')
            ->join('ci_erp_users u', 'i.client_id = u.user_id', 'left')
            ->where('i.company_id', $company_id)
            ->where('i.status', 0) // 0 = Belum Lunas / Unpaid
            ->where('DATE(i.invoice_date) <=', $as_of_date)
            ->orderBy('i.invoice_date', 'DESC')
            ->get();

        $invoices_unpaid = $invoices_unpaid_query ? $invoices_unpaid_query->getResultArray() : [];
        $total_invoices_unpaid = 0;
        foreach ($invoices_unpaid as $inv) {
            $total_invoices_unpaid += (float)$inv['grand_total'];
        }

        // C. Piutang Lainnya (Receivables)
        $total_other_receivables = 0;
        $other_receivables_list  = [];
        if ($db->tableExists('ci_receivables')) {
            $rec_query = $db->table('ci_receivables')
                ->where('company_id', $company_id)
                ->where('DATE(created_at) <=', $as_of_date)
                ->get();
            if ($rec_query) {
                $other_receivables_list = $rec_query->getResultArray();
                foreach ($other_receivables_list as $rec) {
                    $total_other_receivables += (float)($rec['keterangan'] ?? $rec['amount'] ?? 0);
                }
            }
        }

        $total_receivables = $total_invoices_unpaid + $total_other_receivables;
        $total_assets      = $total_cash_bank + $total_receivables;

        // ═════════════════════════════════════════════════════════════
        // 2. KELOMPOK KEWAJIBAN (LIABILITIES / PAYABLES / HUTANG)
        // ═════════════════════════════════════════════════════════════
        $total_liabilities = 0;
        $unpaid_debts_list = [];

        if ($db->tableExists('ci_hutang')) {
            $hutang_query = $db->query("
                SELECT h.*,
                    COALESCE((SELECT SUM(p.jumlah) FROM ci_hutang_bayar p WHERE p.hutang_id = h.hutang_id AND p.tipe = 'bayar'), 0) as total_bayar,
                    COALESCE((SELECT SUM(p.jumlah) FROM ci_hutang_bayar p WHERE p.hutang_id = h.hutang_id AND p.tipe = 'tambah'), 0) as total_tambah
                FROM ci_hutang h
                WHERE (h.user_id = ? OR h.user_id = ?)
                  AND DATE(h.tanggal_hutang) <= ?
                ORDER BY h.created_at DESC
            ", [$user_id, $company_id, $as_of_date]);

            $hutang_rows = $hutang_query ? $hutang_query->getResultArray() : [];

            foreach ($hutang_rows as $hr) {
                $total_akhir = (float)$hr['jumlah_hutang'] + (float)$hr['total_tambah'];
                $sisa        = max($total_akhir - (float)$hr['total_bayar'], 0);
                if ($sisa > 0) {
                    $hr['sisa_hutang'] = $sisa;
                    $unpaid_debts_list[] = $hr;
                    $total_liabilities += $sisa;
                }
            }
        }

        // ═════════════════════════════════════════════════════════════
        // 3. KELOMPOK EKUITAS (EQUITY) & VALIDASI KESEIMBANGAN
        // ═════════════════════════════════════════════════════════════
        
        // Akumulasi Laba/Rugi Kumulatif sampai dengan tanggal snapshot (Retained Earnings)
        // A. Akumulasi Pendapatan s/d tanggal snapshot
        $cum_inv_query = $db->table('ci_invoices')
            ->selectSum('grand_total', 'tot')
            ->where('company_id', $company_id)
            ->where('status', 1)
            ->where('DATE(invoice_date) <=', $as_of_date)
            ->get();
        $cum_invoices = (float)($cum_inv_query ? $cum_inv_query->getRow()->tot : 0);

        $cum_inc_query = $db->table('ci_finance_transactions')
            ->selectSum('amount', 'tot')
            ->where('company_id', $company_id)
            ->where('transaction_type', 'income')
            ->where('DATE(transaction_date) <=', $as_of_date)
            ->get();
        $cum_incomes = (float)($cum_inc_query ? $cum_inc_query->getRow()->tot : 0);
        $cumulative_revenue = $cum_invoices + $cum_incomes;

        // B. Akumulasi Beban s/d tanggal snapshot
        $cum_exp_query = $db->table('ci_finance_transactions')
            ->selectSum('amount', 'tot')
            ->where('company_id', $company_id)
            ->where('transaction_type', 'expense')
            ->where('DATE(transaction_date) <=', $as_of_date)
            ->get();
        $cum_expenses = (float)($cum_exp_query ? $cum_exp_query->getRow()->tot : 0);

        $as_of_month = date('Y-m', strtotime($as_of_date));
        $cum_pay_query = $db->table('ci_payslips')
            ->selectSum('net_salary', 'tot')
            ->where('company_id', $company_id)
            ->where('salary_month <=', $as_of_month)
            ->get();
        $cum_payroll = (float)($cum_pay_query ? $cum_pay_query->getRow()->tot : 0);
        $cumulative_expenses = $cum_expenses + $cum_payroll;

        // Laba Ditahan Kumulatif
        $retained_earnings = $cumulative_revenue - $cumulative_expenses;

        // Total Ekuitas = Total Aset - Total Kewajiban (Persamaan Dasar Akuntansi)
        $total_equity = $total_assets - $total_liabilities;

        // Modal Usaha / Modal Disetor (Capital)
        $owner_capital = $total_equity - $retained_earnings;

        // Total Pasiva (Kewajiban + Ekuitas)
        $total_liabilities_equity = $total_liabilities + $total_equity;

        // Validasi Keseimbangan (Balance Check)
        $difference  = abs($total_assets - $total_liabilities_equity);
        $is_balanced = ($difference < 0.01); // True jika Aset = Kewajiban + Ekuitas

        return [
            'as_of_date'                => $as_of_date,
            // Aset
            'total_assets'              => $total_assets,
            'total_cash_bank'           => $total_cash_bank,
            'accounts_list'             => $accounts_list,
            'total_receivables'         => $total_receivables,
            'total_invoices_unpaid'     => $total_invoices_unpaid,
            'invoices_unpaid'           => $invoices_unpaid,
            'total_other_receivables'   => $total_other_receivables,
            'other_receivables_list'    => $other_receivables_list,
            // Kewajiban
            'total_liabilities'         => $total_liabilities,
            'unpaid_debts_list'         => $unpaid_debts_list,
            // Ekuitas
            'total_equity'              => $total_equity,
            'retained_earnings'         => $retained_earnings,
            'owner_capital'             => $owner_capital,
            // Validasi Keseimbangan
            'total_liabilities_equity'  => $total_liabilities_equity,
            'difference'                => $difference,
            'is_balanced'               => $is_balanced
        ];
    }
}
