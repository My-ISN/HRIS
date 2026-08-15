<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\AccountsModel;
use App\Models\TransactionsModel;

class CashFlow extends BaseController
{
    /**
     * Halaman Utama Cash Flow (Laporan Arus Kas)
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
            if (!in_array('cash_flow1', $staff_resources)) {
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

        // Parameter Rentang Tanggal (Default: Bulan Ini)
        $start_date = $this->request->getGet('start_date') ?: date('Y-m-01');
        $end_date   = $this->request->getGet('end_date') ?: date('Y-m-t');

        // Hitung Arus Kas Riil (Cash-Basis)
        $cashflow_data = $this->calculateCashFlow($company_id, $start_date, $end_date);

        $data = [
            'title'            => 'Cash Flow (Laporan Arus Kas) | ' . ($ci_erp_settings['application_name'] ?? 'ISN HRIS'),
            'path_url'         => 'cash_flow',
            'breadcrumbs'      => 'Cash Flow (Arus Kas)',
            'user_info'        => $user_info,
            'company_id'       => $company_id,
            'xin_system'       => $xin_system,
            'currency'         => $xin_system['default_currency'] ?? 'IDR',
            'start_date'       => $start_date,
            'end_date'         => $end_date,
            'cashflow'         => $cashflow_data
        ];

        $data['subview'] = view('erp/cash_flow/cash_flow_view', $data);
        return view('erp/layout/layout_main', $data);
    }

    /**
     * AJAX endpoint untuk filter data real-time
     */
    public function get_cashflow_ajax()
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

        $cashflow_data = $this->calculateCashFlow($company_id, $start_date, $end_date);

        return $this->response->setJSON([
            'status'     => true,
            'start_date' => $start_date,
            'end_date'   => $end_date,
            'cashflow'   => $cashflow_data
        ]);
    }

    /**
     * Cetak Laporan Arus Kas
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

        $cashflow_data = $this->calculateCashFlow($company_id, $start_date, $end_date);

        $data = [
            'title'           => 'Laporan Arus Kas (' . date('d M Y', strtotime($start_date)) . ' - ' . date('d M Y', strtotime($end_date)) . ')',
            'user_info'       => $user_info,
            'company_id'      => $company_id,
            'xin_system'      => $xin_system,
            'ci_erp_settings' => $ci_erp_settings,
            'currency'        => $xin_system['default_currency'] ?? 'IDR',
            'start_date'      => $start_date,
            'end_date'        => $end_date,
            'cashflow'        => $cashflow_data
        ];

        return view('erp/cash_flow/cash_flow_print', $data);
    }

    /**
     * Business Logic: Kalkulasi Arus Kas Riil & Rekonsiliasi Saldo Akun (Cash Basis)
     */
    private function calculateCashFlow($company_id, $start_date, $end_date)
    {
        $db = \Config\Database::connect();

        // 1. Ambil seluruh akun kas & rekening bank dari ci_finance_accounts
        $accounts_query = $db->table('ci_finance_accounts')
            ->where('company_id', $company_id)
            ->orderBy('account_id', 'ASC')
            ->get();
        $accounts_list = $accounts_query ? $accounts_query->getResultArray() : [];

        // 2. Hitung Saldo Awal (Beginning Balance) & Rekonsiliasi per Akun
        $total_beginning_cash = 0;
        $total_live_accounts  = 0;
        $accounts_breakdown   = [];

        foreach ($accounts_list as $acc) {
            $acc_id = $acc['account_id'];
            $opening = (float)$acc['account_opening_balance'];
            $live_balance = (float)$acc['account_balance'];
            $total_live_accounts += $live_balance;

            // Total uang masuk sebelum start_date
            $in_prior_q = $db->table('ci_finance_transactions')
                ->selectSum('amount', 'tot')
                ->where('company_id', $company_id)
                ->where('account_id', $acc_id)
                ->where('transaction_type', 'income')
                ->where('DATE(transaction_date) <', $start_date)
                ->get();
            $in_prior = (float)($in_prior_q ? $in_prior_q->getRow()->tot : 0);

            // Total uang keluar sebelum start_date
            $out_prior_q = $db->table('ci_finance_transactions')
                ->selectSum('amount', 'tot')
                ->where('company_id', $company_id)
                ->where('account_id', $acc_id)
                ->where('transaction_type', 'expense')
                ->where('DATE(transaction_date) <', $start_date)
                ->get();
            $out_prior = (float)($out_prior_q ? $out_prior_q->getRow()->tot : 0);

            $acc_beginning = $opening + $in_prior - $out_prior;
            $total_beginning_cash += $acc_beginning;

            // Transaksi masuk pada periode filter
            $in_period_q = $db->table('ci_finance_transactions')
                ->selectSum('amount', 'tot')
                ->where('company_id', $company_id)
                ->where('account_id', $acc_id)
                ->where('transaction_type', 'income')
                ->where('DATE(transaction_date) >=', $start_date)
                ->where('DATE(transaction_date) <=', $end_date)
                ->get();
            $acc_in_period = (float)($in_period_q ? $in_period_q->getRow()->tot : 0);

            // Transaksi keluar pada periode filter
            $out_period_q = $db->table('ci_finance_transactions')
                ->selectSum('amount', 'tot')
                ->where('company_id', $company_id)
                ->where('account_id', $acc_id)
                ->where('transaction_type', 'expense')
                ->where('DATE(transaction_date) >=', $start_date)
                ->where('DATE(transaction_date) <=', $end_date)
                ->get();
            $acc_out_period = (float)($out_period_q ? $out_period_q->getRow()->tot : 0);

            $acc_ending = $acc_beginning + $acc_in_period - $acc_out_period;

            $accounts_breakdown[$acc_id] = [
                'account_name'      => $acc['account_name'],
                'bank'              => $acc['bank'] ?: 'Kas Tunai',
                'account_number'    => $acc['account_number'] ?: $acc['nomor_rekening'] ?: '-',
                'beginning_balance' => $acc_beginning,
                'inflow'            => $acc_in_period,
                'outflow'           => $acc_out_period,
                'ending_balance'    => $acc_ending,
                'live_balance'      => $live_balance
            ];
        }

        // 3. DAFTAR TRANSAKSI KAS MASUK (Cash Inflows) Periode Terpilih
        $inflows_builder = $db->table('ci_finance_transactions t')
            ->select('t.transaction_id, t.account_id, t.transaction_date, t.amount, t.description, t.reference, c.category_name, a.account_name, a.bank')
            ->join('ci_erp_constants c', 't.entity_category_id = c.constants_id', 'left')
            ->join('ci_finance_accounts a', 't.account_id = a.account_id', 'left')
            ->where('t.company_id', $company_id)
            ->where('t.transaction_type', 'income')
            ->where('DATE(t.transaction_date) >=', $start_date)
            ->where('DATE(t.transaction_date) <=', $end_date)
            ->orderBy('t.transaction_date', 'DESC');

        $inflows_query = $inflows_builder->get();
        $inflows_list  = $inflows_query ? $inflows_query->getResultArray() : [];

        $total_inflows = 0;
        $inflows_by_category = [];
        foreach ($inflows_list as $inf) {
            $amt = (float)$inf['amount'];
            $total_inflows += $amt;
            $cat = $inf['category_name'] ?: 'Penerimaan Kas & Deposit';
            if (!isset($inflows_by_category[$cat])) {
                $inflows_by_category[$cat] = 0;
            }
            $inflows_by_category[$cat] += $amt;
        }

        // 4. DAFTAR TRANSAKSI KAS KELUAR (Cash Outflows) Periode Terpilih
        $outflows_builder = $db->table('ci_finance_transactions t')
            ->select('t.transaction_id, t.account_id, t.transaction_date, t.amount, t.description, t.reference, COALESCE(c.category_name, "Beban Operasional") as category_name, a.account_name, a.bank')
            ->join('ci_erp_constants c', 't.entity_category_id = c.constants_id', 'left')
            ->join('ci_finance_accounts a', 't.account_id = a.account_id', 'left')
            ->where('t.company_id', $company_id)
            ->where('t.transaction_type', 'expense')
            ->where('DATE(t.transaction_date) >=', $start_date)
            ->where('DATE(t.transaction_date) <=', $end_date)
            ->orderBy('t.transaction_date', 'DESC');

        $outflows_query = $outflows_builder->get();
        $outflows_list  = $outflows_query ? $outflows_query->getResultArray() : [];

        $total_outflows = 0;
        $outflows_by_category = [];
        foreach ($outflows_list as $outf) {
            $amt = (float)$outf['amount'];
            $total_outflows += $amt;
            $cat = $outf['category_name'] ?: 'Beban Operasional';
            if (!isset($outflows_by_category[$cat])) {
                $outflows_by_category[$cat] = 0;
            }
            $outflows_by_category[$cat] += $amt;
        }

        // 5. Kalkulasi Net Cash Flow & Saldo Akhir
        $net_cash_flow   = $total_inflows - $total_outflows;
        $ending_cash     = $total_beginning_cash + $net_cash_flow;

        // Validasi Sinkronisasi dengan Total Saldo Live Accounts jika end_date >= hari ini
        $is_synced = (abs($ending_cash - $total_live_accounts) < 0.01) || (strtotime($end_date) < strtotime(date('Y-m-d')));

        return [
            'beginning_cash'        => $total_beginning_cash,
            'total_inflows'         => $total_inflows,
            'inflows_count'         => count($inflows_list),
            'inflows_list'          => $inflows_list,
            'inflows_by_category'   => $inflows_by_category,
            'total_outflows'        => $total_outflows,
            'outflows_count'        => count($outflows_list),
            'outflows_list'         => $outflows_list,
            'outflows_by_category'  => $outflows_by_category,
            'net_cash_flow'         => $net_cash_flow,
            'is_net_positive'       => ($net_cash_flow >= 0),
            'ending_cash'           => $ending_cash,
            'total_live_accounts'   => $total_live_accounts,
            'accounts_breakdown'    => $accounts_breakdown,
            'is_synced'             => $is_synced
        ];
    }
}
