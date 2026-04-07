<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\PersonalIncomeModel;
use App\Models\PersonalExpenseModel;
use App\Models\PersonalBudgetModel;
use App\Models\ConstantsModel;

class PersonalFinance extends BaseController
{
    // ─── Helper: ambil user_info & company_id ────────────────────────────────
    private function getSession()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            return null;
        }

        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        return [
            'session'    => $session,
            'usession'   => $usession,
            'user_info'  => $user_info,
            'user_id'    => $usession['sup_user_id'],
            'company_id' => ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'],
        ];
    }

    private function checkLogin()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }
        return null;
    }

    // ─── DASHBOARD ───────────────────────────────────────────────────────────
    public function dashboard()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;

        $s          = $this->getSession();
        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Keuangan Pribadi | ' . $xin_system['application_name'];
        $data['path_url']    = 'personal_finance_dashboard';
        $data['breadcrumbs'] = 'Keuangan Pribadi';
        $data['user_id']     = $s['user_id'];

        $data['subview'] = view('erp/personal_finance/pf_dashboard', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ─── PEMASUKAN (Income) ───────────────────────────────────────────────────
    public function income()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;

        $s          = $this->getSession();
        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Pemasukan Pribadi | ' . $xin_system['application_name'];
        $data['path_url']    = 'personal_finance_income';
        $data['breadcrumbs'] = 'Pemasukan Pribadi';
        $data['user_id']     = $s['user_id'];

        $data['subview'] = view('erp/personal_finance/pf_income', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ─── PENGELUARAN (Expense) ─────────────────────────────────────────────────
    public function expense()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;

        $s          = $this->getSession();
        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Pengeluaran Pribadi | ' . $xin_system['application_name'];
        $data['path_url']    = 'personal_finance_expense';
        $data['breadcrumbs'] = 'Pengeluaran Pribadi';
        $data['user_id']     = $s['user_id'];

        $data['subview'] = view('erp/personal_finance/pf_expense', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ─── LAPORAN ──────────────────────────────────────────────────────────────
    public function report()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;

        $s          = $this->getSession();
        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Laporan Keuangan Pribadi | ' . $xin_system['application_name'];
        $data['path_url']    = 'personal_finance_report';
        $data['breadcrumbs'] = 'Laporan Keuangan Pribadi';
        $data['user_id']     = $s['user_id'];

        $data['subview'] = view('erp/personal_finance/pf_report', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // API / DATA ENDPOINTS
    // ═══════════════════════════════════════════════════════════════════════════

    // ─── GET: Dashboard summary ────────────────────────────────────────────────
    public function dashboard_data()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Unauthorized']);

        $IncomeModel  = new PersonalIncomeModel();
        $ExpenseModel = new PersonalExpenseModel();
        $BudgetModel  = new PersonalBudgetModel();
        $user_id      = $s['user_id'];

        $month = date('Y-m');

        $total_income   = $IncomeModel->monthlyTotal($user_id, $month);
        $total_expense  = $ExpenseModel->monthlyTotal($user_id, $month);
        $net_balance    = $total_income - $total_expense;

        // Trend 6 bulan terakhir
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = date('Y-m', strtotime("-{$i} months"));
            $trend[] = [
                'month'   => date('M Y', strtotime($m . '-01')),
                'income'  => $IncomeModel->monthlyTotal($user_id, $m),
                'expense' => $ExpenseModel->monthlyTotal($user_id, $m),
            ];
        }

        // Pengeluaran per kategori bulan ini
        $expense_by_cat = $ExpenseModel->monthlyByCategory($user_id, $month);

        // Budget vs realisasi bulan ini
        $budgets = $BudgetModel->where('user_id', $user_id)
                               ->where('budget_month', $month . '-01')
                               ->findAll();

        $budget_summary = [];
        foreach ($budgets as $b) {
            $used = $ExpenseModel->categoryTotal($user_id, $b['category'], $month);
            $budget_summary[] = [
                'category'  => $b['category'],
                'limit'     => (float)$b['amount'],
                'used'      => $used,
                'percent'   => $b['amount'] > 0 ? round(($used / $b['amount']) * 100, 1) : 0,
            ];
        }

        return $this->response->setJSON([
            'total_income'    => $total_income,
            'total_expense'   => $total_expense,
            'net_balance'     => $net_balance,
            'trend'           => $trend,
            'expense_by_cat'  => $expense_by_cat,
            'budget_summary'  => $budget_summary,
        ]);
    }

    // ─── GET: Income list ──────────────────────────────────────────────────────
    public function income_list()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['data' => []]);

        $IncomeModel = new PersonalIncomeModel();
        $user_id     = $s['user_id'];

        $month  = $this->request->getGet('month') ?? date('Y-m');
        $filter = $this->request->getGet('category') ?? '';

        $builder = $IncomeModel->where('user_id', $user_id)
                               ->where("DATE_FORMAT(income_date, '%Y-%m')", $month)
                               ->orderBy('income_date', 'DESC');

        if ($filter) {
            $builder = $builder->where('category', $filter);
        }

        $records = $builder->findAll();

        $data = [];
        foreach ($records as $r) {
            $edit   = '<button type="button" class="btn btn-sm btn-light-primary btn-icon-sm waves-effect pf-edit-income" data-id="' . uencode($r['income_id']) . '"><i class="feather icon-edit"></i></button>';
            $delete = '<button type="button" class="btn btn-sm btn-light-danger btn-icon-sm waves-effect delete-income" data-id="' . uencode($r['income_id']) . '"><i class="feather icon-trash-2"></i></button>';

            $badge_color = match($r['category']) {
                'Gaji'              => 'badge-light-success',
                'Bonus'             => 'badge-light-primary',
                'Freelance'         => 'badge-light-info',
                'Bisnis Sampingan'  => 'badge-light-warning',
                'Investasi'         => 'badge-light-danger',
                default             => 'badge-light-secondary',
            };

            $data[] = [
                set_date_format($r['income_date']),
                '<span class="badge ' . $badge_color . '">' . esc($r['category']) . '</span>',
                esc($r['description']),
                '<strong class="text-success">Rp ' . number_format($r['amount'], 0, ',', '.') . '</strong>',
                esc($r['payment_method']),
                '<div class="d-flex gap-1">' . $edit . ' ' . $delete . '</div>',
            ];
        }

        echo json_encode(['data' => $data]);
        exit();
    }

    // ─── GET: Expense list ─────────────────────────────────────────────────────
    public function expense_list()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['data' => []]);

        $ExpenseModel = new PersonalExpenseModel();
        $user_id      = $s['user_id'];

        $month    = $this->request->getGet('month') ?? date('Y-m');
        $category = $this->request->getGet('category') ?? '';

        $builder = $ExpenseModel->where('user_id', $user_id)
                                ->where("DATE_FORMAT(expense_date, '%Y-%m')", $month)
                                ->orderBy('expense_date', 'DESC');

        if ($category) {
            $builder = $builder->where('category', $category);
        }

        $records = $builder->findAll();

        $data = [];
        foreach ($records as $r) {
            $edit   = '<button type="button" class="btn btn-sm btn-light-primary btn-icon-sm waves-effect pf-edit-expense" data-id="' . uencode($r['expense_id']) . '"><i class="feather icon-edit"></i></button>';
            $delete = '<button type="button" class="btn btn-sm btn-light-danger btn-icon-sm waves-effect delete-expense" data-id="' . uencode($r['expense_id']) . '"><i class="feather icon-trash-2"></i></button>';

            $category_icons = [
                'Kebutuhan Pokok'  => 'icon-home',
                'Transportasi'     => 'icon-truck',
                'Kesehatan'        => 'icon-heart',
                'Hiburan'          => 'icon-tv',
                'Pendidikan'       => 'icon-book',
                'Cicilan/Utang'    => 'icon-credit-card',
                'Belanja'          => 'icon-shopping-bag',
                'Makan & Minum'    => 'icon-coffee',
                'Lainnya'          => 'icon-more-horizontal',
            ];
            $icon = $category_icons[$r['category']] ?? 'icon-tag';

            $data[] = [
                set_date_format($r['expense_date']),
                '<span><i class="feather ' . $icon . ' mr-1"></i>' . esc($r['category']) . '</span>',
                esc($r['description']),
                '<strong class="text-danger">Rp ' . number_format($r['amount'], 0, ',', '.') . '</strong>',
                esc($r['payment_method']),
                '<div class="d-flex gap-1">' . $edit . ' ' . $delete . '</div>',
            ];
        }

        echo json_encode(['data' => $data]);
        exit();
    }

    // ─── POST: Add Income ──────────────────────────────────────────────────────
    public function add_income()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Unauthorized']);

        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

        if ($this->request->getPost('type') !== 'add_record') {
            $Return['error'] = lang('Main.xin_error_msg');
            return $this->response->setJSON($Return);
        }

        $rules = [
            'amount'       => ['rules' => 'required|numeric'],
            'income_date'  => ['rules' => 'required'],
            'category'     => ['rules' => 'required'],
        ];

        if (!$this->validate($rules)) {
            $Return['error'] = implode(' ', $this->validator->getErrors());
            return $this->response->setJSON($Return);
        }

        $data = [
            'user_id'        => $s['user_id'],
            'amount'         => (float) str_replace(['.', ','], ['', '.'], $this->request->getPost('amount')),
            'income_date'    => $this->request->getPost('income_date'),
            'category'       => $this->request->getPost('category'),
            'description'    => $this->request->getPost('description') ?? '',
            'payment_method' => $this->request->getPost('payment_method') ?? '',
            'is_recurring'   => $this->request->getPost('is_recurring') ? 1 : 0,
            'created_at'     => date('Y-m-d H:i:s'),
        ];

        $IncomeModel = new PersonalIncomeModel();
        $result      = $IncomeModel->insert($data);

        if ($result) {
            log_user_action('Add Personal Income', 'ci_personal_income', $IncomeModel->insertID(), 'Menambah pemasukan pribadi: ' . $data['category'] . ' Rp ' . $data['amount']);
            $Return['result'] = 'Pemasukan berhasil ditambahkan.';
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }

        return $this->response->setJSON($Return);
    }

    // ─── POST: Add Expense ─────────────────────────────────────────────────────
    public function add_expense()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Unauthorized']);

        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

        if ($this->request->getPost('type') !== 'add_record') {
            $Return['error'] = lang('Main.xin_error_msg');
            return $this->response->setJSON($Return);
        }

        $rules = [
            'amount'       => ['rules' => 'required|numeric'],
            'expense_date' => ['rules' => 'required'],
            'category'     => ['rules' => 'required'],
        ];

        if (!$this->validate($rules)) {
            $Return['error'] = implode(' ', $this->validator->getErrors());
            return $this->response->setJSON($Return);
        }

        $data = [
            'user_id'        => $s['user_id'],
            'amount'         => (float) str_replace(['.', ','], ['', '.'], $this->request->getPost('amount')),
            'expense_date'   => $this->request->getPost('expense_date'),
            'category'       => $this->request->getPost('category'),
            'description'    => $this->request->getPost('description') ?? '',
            'payment_method' => $this->request->getPost('payment_method') ?? '',
            'is_recurring'   => $this->request->getPost('is_recurring') ? 1 : 0,
            'created_at'     => date('Y-m-d H:i:s'),
        ];

        $ExpenseModel = new PersonalExpenseModel();
        $result       = $ExpenseModel->insert($data);

        if ($result) {
            log_user_action('Add Personal Expense', 'ci_personal_expenses', $ExpenseModel->insertID(), 'Menambah pengeluaran pribadi: ' . $data['category'] . ' Rp ' . $data['amount']);
            $Return['result'] = 'Pengeluaran berhasil ditambahkan.';
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }

        return $this->response->setJSON($Return);
    }

    // ─── POST: Edit Income ─────────────────────────────────────────────────────
    public function update_income()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Unauthorized']);

        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

        $id = udecode($this->request->getPost('token'));

        $IncomeModel = new PersonalIncomeModel();
        $existing    = $IncomeModel->where('income_id', $id)->where('user_id', $s['user_id'])->first();
        if (!$existing) {
            $Return['error'] = 'Data tidak ditemukan.';
            return $this->response->setJSON($Return);
        }

        $data = [
            'amount'         => (float) str_replace(['.', ','], ['', '.'], $this->request->getPost('amount')),
            'income_date'    => $this->request->getPost('income_date'),
            'category'       => $this->request->getPost('category'),
            'description'    => $this->request->getPost('description') ?? '',
            'payment_method' => $this->request->getPost('payment_method') ?? '',
            'is_recurring'   => $this->request->getPost('is_recurring') ? 1 : 0,
        ];

        $result = $IncomeModel->update($id, $data);

        if ($result) {
            log_user_action('Update Personal Income', 'ci_personal_income', $id, 'Update pemasukan pribadi.');
            $Return['result'] = 'Pemasukan berhasil diperbarui.';
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }

        return $this->response->setJSON($Return);
    }

    // ─── POST: Edit Expense ────────────────────────────────────────────────────
    public function update_expense()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Unauthorized']);

        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

        $id = udecode($this->request->getPost('token'));

        $ExpenseModel = new PersonalExpenseModel();
        $existing     = $ExpenseModel->where('expense_id', $id)->where('user_id', $s['user_id'])->first();
        if (!$existing) {
            $Return['error'] = 'Data tidak ditemukan.';
            return $this->response->setJSON($Return);
        }

        $data = [
            'amount'         => (float) str_replace(['.', ','], ['', '.'], $this->request->getPost('amount')),
            'expense_date'   => $this->request->getPost('expense_date'),
            'category'       => $this->request->getPost('category'),
            'description'    => $this->request->getPost('description') ?? '',
            'payment_method' => $this->request->getPost('payment_method') ?? '',
            'is_recurring'   => $this->request->getPost('is_recurring') ? 1 : 0,
        ];

        $result = $ExpenseModel->update($id, $data);

        if ($result) {
            log_user_action('Update Personal Expense', 'ci_personal_expenses', $id, 'Update pengeluaran pribadi.');
            $Return['result'] = 'Pengeluaran berhasil diperbarui.';
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }

        return $this->response->setJSON($Return);
    }

    // ─── POST: Delete Income ───────────────────────────────────────────────────
    public function delete_income()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

        if ($this->request->getPost('type') !== 'delete_record') {
            $Return['error'] = lang('Main.xin_error_msg');
            return $this->response->setJSON($Return);
        }

        $s  = $this->getSession();
        $id = udecode($this->request->getPost('_token'));

        $IncomeModel = new PersonalIncomeModel();
        $existing    = $IncomeModel->where('income_id', $id)->where('user_id', $s['user_id'])->first();

        if (!$existing) {
            $Return['error'] = 'Data tidak ditemukan.';
            return $this->response->setJSON($Return);
        }

        if ($IncomeModel->delete($id)) {
            log_user_action('Delete Personal Income', 'ci_personal_income', $id, 'Hapus pemasukan pribadi.');
            $Return['result'] = 'Pemasukan berhasil dihapus.';
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }

        return $this->response->setJSON($Return);
    }

    // ─── POST: Delete Expense ──────────────────────────────────────────────────
    public function delete_expense()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

        if ($this->request->getPost('type') !== 'delete_record') {
            $Return['error'] = lang('Main.xin_error_msg');
            return $this->response->setJSON($Return);
        }

        $s  = $this->getSession();
        $id = udecode($this->request->getPost('_token'));

        $ExpenseModel = new PersonalExpenseModel();
        $existing     = $ExpenseModel->where('expense_id', $id)->where('user_id', $s['user_id'])->first();

        if (!$existing) {
            $Return['error'] = 'Data tidak ditemukan.';
            return $this->response->setJSON($Return);
        }

        if ($ExpenseModel->delete($id)) {
            log_user_action('Delete Personal Expense', 'ci_personal_expenses', $id, 'Hapus pengeluaran pribadi.');
            $Return['result'] = 'Pengeluaran berhasil dihapus.';
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
        }

        return $this->response->setJSON($Return);
    }

    // ─── GET: Read Income (for edit modal) ─────────────────────────────────────
    public function read_income()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) return redirect()->to(site_url('erp/login'));

        $id   = $this->request->getGet('field_id');
        $data = ['field_id' => $id];
        return view('erp/personal_finance/dialog_income', $data);
    }

    // ─── GET: Read Expense (for edit modal) ────────────────────────────────────
    public function read_expense()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) return redirect()->to(site_url('erp/login'));

        $id   = $this->request->getGet('field_id');
        $data = ['field_id' => $id];
        return view('erp/personal_finance/dialog_expense', $data);
    }

    // ─── POST: Set / Update Budget ─────────────────────────────────────────────
    public function set_budget()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Unauthorized']);

        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

        $category = $this->request->getPost('category');
        $amount   = (float) str_replace(['.', ','], ['', '.'], $this->request->getPost('amount'));
        $month    = $this->request->getPost('month') ?? date('Y-m');

        if (!$category || !$amount) {
            $Return['error'] = 'Kategori dan jumlah wajib diisi.';
            return $this->response->setJSON($Return);
        }

        $BudgetModel  = new PersonalBudgetModel();
        $budget_month = $month . '-01';

        $existing = $BudgetModel->where('user_id', $s['user_id'])
                                ->where('category', $category)
                                ->where('budget_month', $budget_month)
                                ->first();

        if ($existing) {
            $BudgetModel->update($existing['budget_id'], ['amount' => $amount]);
        } else {
            $BudgetModel->insert([
                'user_id'      => $s['user_id'],
                'category'     => $category,
                'amount'       => $amount,
                'budget_month' => $budget_month,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        }

        $Return['result'] = 'Budget berhasil disimpan.';
        return $this->response->setJSON($Return);
    }

    // ─── GET: Report data ─────────────────────────────────────────────────────
    public function report_data()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Unauthorized']);

        $IncomeModel  = new PersonalIncomeModel();
        $ExpenseModel = new PersonalExpenseModel();
        $user_id      = $s['user_id'];

        $year   = $this->request->getGet('year') ?? date('Y');
        $report = [];

        for ($i = 1; $i <= 12; $i++) {
            $m       = $year . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);
            $income  = $IncomeModel->monthlyTotal($user_id, $m);
            $expense = $ExpenseModel->monthlyTotal($user_id, $m);
            $report[] = [
                'month'   => date('M', mktime(0, 0, 0, $i, 1)),
                'income'  => $income,
                'expense' => $expense,
                'net'     => $income - $expense,
            ];
        }

        $income_by_cat  = $IncomeModel->yearlyByCategory($user_id, $year);
        $expense_by_cat = $ExpenseModel->yearlyByCategory($user_id, $year);

        return $this->response->setJSON([
            'monthly'        => $report,
            'income_by_cat'  => $income_by_cat,
            'expense_by_cat' => $expense_by_cat,
        ]);
    }
}
