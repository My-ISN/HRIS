<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ProjectssModel;
use App\Models\TasksModel;
use App\Models\BudgetModel;
use App\Models\BudgetCategoryModel;
use App\Models\ExpenseModel;

class Budget extends BaseController
{
    // ─────────────────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private function _checkLogin(): array|false
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            redirect()->to(site_url('erp/login'))->send();
            return false;
        }

        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if (!$user_info || !in_array($user_info['user_type'], ['company', 'staff'])) {
            redirect()->to(site_url('erp/desk'))->send();
            return false;
        }

        return $user_info;
    }

    private function _getCompanyId(array $user_info): int
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        return ($user_info['user_type'] === 'staff')
            ? (int)$user_info['company_id']
            : (int)$usession['sup_user_id'];
    }

    private function _formatRupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PAGE: BUDGET DASHBOARD
    // ─────────────────────────────────────────────────────────────────────────

    public function budget_dashboard()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return;

        if ($user_info['user_type'] === 'staff' && !in_array('bgt_dash', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Budget Dashboard | ' . $xin_system['application_name'];
        $data['path_url']    = 'budget_dashboard';
        $data['breadcrumbs'] = 'Budget Dashboard';

        $data['subview'] = view('erp/budget/budget_dashboard', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PAGE: BUDGETS
    // ─────────────────────────────────────────────────────────────────────────

    public function budgets()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return;

        if ($user_info['user_type'] === 'staff' && !in_array('bgt1', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel       = new SystemModel();
        $ProjectssModel    = new ProjectssModel();
        $BudgetCatModel    = new BudgetCategoryModel();
        $xin_system        = $SystemModel->where('setting_id', 1)->first();
        $company_id        = $this->_getCompanyId($user_info);

        $data['title']       = 'Budgets | ' . $xin_system['application_name'];
        $data['path_url']    = 'budgets';
        $data['breadcrumbs'] = 'Budget & Expenses';

        $data['projects']   = $ProjectssModel->where('company_id', $company_id)->orderBy('title', 'ASC')->findAll();
        $data['categories'] = $BudgetCatModel->getForCompany($company_id);

        $data['subview'] = view('erp/budget/budgets_grid', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PAGE: EXPENSES
    // ─────────────────────────────────────────────────────────────────────────

    public function expenses()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return;

        if ($user_info['user_type'] === 'staff' && !in_array('exp1', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel    = new SystemModel();
        $ProjectssModel = new ProjectssModel();
        $BudgetCatModel = new BudgetCategoryModel();
        $xin_system     = $SystemModel->where('setting_id', 1)->first();
        $company_id     = $this->_getCompanyId($user_info);

        $data['title']       = 'Expenses | ' . $xin_system['application_name'];
        $data['path_url']    = 'expenses';
        $data['breadcrumbs'] = 'Budget & Expenses';

        $data['projects']   = $ProjectssModel->where('company_id', $company_id)->orderBy('title', 'ASC')->findAll();
        $data['categories'] = $BudgetCatModel->getForCompany($company_id);

        $data['subview'] = view('erp/budget/expenses_grid', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PAGE: EXPENSE APPROVALS
    // ─────────────────────────────────────────────────────────────────────────

    public function expense_approvals()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return;

        if ($user_info['user_type'] === 'staff' && !in_array('exp_app', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Expense Approvals | ' . $xin_system['application_name'];
        $data['path_url']    = 'expense_approvals';
        $data['breadcrumbs'] = 'Budget & Expenses';

        $data['subview'] = view('erp/budget/expense_approvals', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: DASHBOARD STATS
    // ─────────────────────────────────────────────────────────────────────────

    public function dashboard_stats()
    {
        $user_info  = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON(['error' => 'Unauthorized']);

        if ($user_info['user_type'] === 'staff' && !in_array('bgt_dash', staff_role_resource()) && !in_array('bgt1', staff_role_resource()) && !in_array('exp1', staff_role_resource()) && !in_array('exp_app', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $company_id    = $this->_getCompanyId($user_info);
        $BudgetModel   = new BudgetModel();
        $ExpenseModel  = new ExpenseModel();

        $stats         = $BudgetModel->getDashboardStats($company_id);
        $topCategories = $BudgetModel->getTopCategories($company_id, 6);
        $recent        = $ExpenseModel->getRecentExpenses($company_id, 8);

        return $this->response->setJSON([
            'stats'          => $stats,
            'top_categories' => $topCategories,
            'recent_expenses' => $recent,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: BUDGET STATS
    // ─────────────────────────────────────────────────────────────────────────

    public function budget_stats()
    {
        $user_info  = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON([]);

        if ($user_info['user_type'] === 'staff' && !in_array('bgt1', staff_role_resource())) {
            return $this->response->setJSON([]);
        }

        $company_id  = $this->_getCompanyId($user_info);
        $BudgetModel = new BudgetModel();
        $stats       = $BudgetModel->getDashboardStats($company_id);

        $stats['total_budget_fmt'] = $this->_formatRupiah((float)$stats['total_budget']);
        $stats['total_spent_fmt']  = $this->_formatRupiah((float)$stats['total_spent']);
        $stats['remaining_fmt']    = $this->_formatRupiah((float)$stats['remaining']);

        return $this->response->setJSON($stats);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: BUDGET GRID LIST
    // ─────────────────────────────────────────────────────────────────────────

    public function budget_grid_list()
    {
        $user_info  = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON([]);

        if ($user_info['user_type'] === 'staff' && !in_array('bgt1', staff_role_resource())) {
            return $this->response->setJSON([]);
        }

        $company_id  = $this->_getCompanyId($user_info);
        $BudgetModel = new BudgetModel();
        $search      = $this->request->getGet('search');
        $project_filter = (int)$this->request->getGet('project_id');

        $budgets = $BudgetModel->getBudgetsWithProject($company_id, $search);

        // Filter by project
        if ($project_filter > 0) {
            $budgets = array_filter($budgets, fn($b) => (int)$b['project_id'] === $project_filter);
        }

        // Enrich with spent data
        foreach ($budgets as &$b) {
            $spent        = $BudgetModel->getTotalSpent((int)$b['budget_id']);
            $b['spent']   = $spent;
            $b['left']    = max(0, (float)$b['total_budget'] - $spent);
            $b['utilization'] = $b['total_budget'] > 0
                ? round(($spent / $b['total_budget']) * 100, 1)
                : 0;
            $b['total_budget_fmt'] = $this->_formatRupiah((float)$b['total_budget']);
            $b['spent_fmt']        = $this->_formatRupiah($spent);
            $b['left_fmt']         = $this->_formatRupiah($b['left']);
        }

        return $this->response->setJSON(array_values($budgets));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: READ SINGLE BUDGET
    // ─────────────────────────────────────────────────────────────────────────

    public function read_budget()
    {
        $user_info  = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON([]);

        if ($user_info['user_type'] === 'staff' && !in_array('bgt1', staff_role_resource())) {
            return $this->response->setJSON([]);
        }

        $id          = (int)$this->request->getGet('budget_id');
        $BudgetModel = new BudgetModel();
        $budget      = $BudgetModel->find($id);

        if (!$budget) return $this->response->setJSON(['error' => 'Not found']);
        return $this->response->setJSON($budget);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: ADD BUDGET
    // ─────────────────────────────────────────────────────────────────────────

    public function add_budget()
    {
        $user_info  = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON(['status' => 0]);

        if ($user_info['user_type'] === 'staff' && !in_array('bgt2', staff_role_resource())) {
            return $this->response->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $company_id = $this->_getCompanyId($user_info);

        $BudgetModel = new BudgetModel();
        $data = [
            'company_id'   => $company_id,
            'project_id'   => (int)$this->request->getPost('project_id'),
            'title'        => trim($this->request->getPost('title') ?? ''),
            'total_budget' => (float)str_replace([',', '.'], ['', ''], $this->request->getPost('total_budget') ?? 0),
            'period_type'  => $this->request->getPost('period_type') ?? 'monthly',
            'start_date'   => $this->request->getPost('start_date') ?: null,
            'end_date'     => $this->request->getPost('end_date') ?: null,
            'description'  => trim($this->request->getPost('description') ?? ''),
            'category'     => trim($this->request->getPost('category') ?? ''),
            'status'       => 1,
            'added_by'     => (int)$usession['sup_user_id'],
        ];

        $BudgetModel->insert($data);
        return $this->response->setJSON(['status' => 1, 'message' => 'Budget berhasil ditambahkan']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: UPDATE BUDGET
    // ─────────────────────────────────────────────────────────────────────────

    public function update_budget()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON(['status' => 0]);

        if ($user_info['user_type'] === 'staff' && !in_array('bgt3', staff_role_resource())) {
            return $this->response->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $id          = (int)$this->request->getPost('budget_id');
        $BudgetModel = new BudgetModel();

        $data = [
            'project_id'   => (int)$this->request->getPost('project_id'),
            'title'        => trim($this->request->getPost('title') ?? ''),
            'total_budget' => (float)str_replace([',', '.'], ['', ''], $this->request->getPost('total_budget') ?? 0),
            'period_type'  => $this->request->getPost('period_type') ?? 'monthly',
            'start_date'   => $this->request->getPost('start_date') ?: null,
            'end_date'     => $this->request->getPost('end_date') ?: null,
            'description'  => trim($this->request->getPost('description') ?? ''),
            'category'     => trim($this->request->getPost('category') ?? ''),
        ];

        $BudgetModel->update($id, $data);
        return $this->response->setJSON(['status' => 1, 'message' => 'Budget berhasil diupdate']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: DELETE BUDGET
    // ─────────────────────────────────────────────────────────────────────────

    public function delete_budget()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON(['status' => 0]);

        if ($user_info['user_type'] === 'staff' && !in_array('bgt4', staff_role_resource())) {
            return $this->response->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $id          = (int)$this->request->getPost('budget_id');
        $BudgetModel = new BudgetModel();
        $BudgetModel->delete($id);

        return $this->response->setJSON(['status' => 1, 'message' => 'Budget berhasil dihapus']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: EXPENSE GRID LIST
    // ─────────────────────────────────────────────────────────────────────────

    public function expense_grid_list()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON([]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp1', staff_role_resource())) {
            return $this->response->setJSON([]);
        }

        $company_id   = $this->_getCompanyId($user_info);
        $ExpenseModel = new ExpenseModel();

        $search         = $this->request->getGet('search');
        $status_filter  = $this->request->getGet('status');
        $project_filter = (int)$this->request->getGet('project_id');

        $expenses = $ExpenseModel->getExpensesWithDetails($company_id, $search, $status_filter ?: null);

        if ($project_filter > 0) {
            $expenses = array_filter($expenses, fn($e) => (int)$e['project_id'] === $project_filter);
        }

        foreach ($expenses as &$e) {
            $e['amount_fmt']   = $this->_formatRupiah((float)$e['amount']);
            $e['submitter']    = trim(($e['first_name'] ?? '') . ' ' . ($e['last_name'] ?? ''));
            $e['expense_date_fmt'] = !empty($e['expense_date'])
                ? date('Y-m-d', strtotime($e['expense_date'])) : '';
        }

        return $this->response->setJSON(array_values($expenses));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: EXPENSE STATS
    // ─────────────────────────────────────────────────────────────────────────

    public function expense_stats()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON([]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp1', staff_role_resource())) {
            return $this->response->setJSON([]);
        }

        $company_id   = $this->_getCompanyId($user_info);
        $ExpenseModel = new ExpenseModel();
        $stats        = $ExpenseModel->getStatsByCompany($company_id);
        $stats['total_amount_fmt'] = $this->_formatRupiah((float)$stats['total_amount']);

        return $this->response->setJSON($stats);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: READ SINGLE EXPENSE
    // ─────────────────────────────────────────────────────────────────────────

    public function read_expense()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON([]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp1', staff_role_resource())) {
            return $this->response->setJSON([]);
        }

        $id           = (int)$this->request->getGet('expense_id');
        $ExpenseModel = new ExpenseModel();
        $expense      = $ExpenseModel->find($id);

        if (!$expense) return $this->response->setJSON(['error' => 'Not found']);
        return $this->response->setJSON($expense);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: ADD EXPENSE
    // ─────────────────────────────────────────────────────────────────────────

    public function add_expense()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON(['status' => 0]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp2', staff_role_resource())) {
            return $this->response->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $company_id = $this->_getCompanyId($user_info);

        $ExpenseModel = new ExpenseModel();

        $data = [
            'company_id'   => $company_id,
            'project_id'   => (int)$this->request->getPost('project_id'),
            'budget_id'    => (int)$this->request->getPost('budget_id') ?: null,
            'task_id'      => (int)$this->request->getPost('task_id') ?: null,
            'category_id'  => (int)$this->request->getPost('category_id') ?: null,
            'title'        => trim($this->request->getPost('title') ?? ''),
            'amount'       => (float)str_replace([',', '.'], ['', ''], $this->request->getPost('amount') ?? 0),
            'expense_date' => $this->request->getPost('expense_date') ?: null,
            'description'  => trim($this->request->getPost('description') ?? ''),
            'status'       => 'pending',
            'added_by'     => (int)$usession['sup_user_id'],
        ];

        $ExpenseModel->insert($data);
        return $this->response->setJSON(['status' => 1, 'message' => 'Expense berhasil ditambahkan']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: UPDATE EXPENSE
    // ─────────────────────────────────────────────────────────────────────────

    public function update_expense()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON(['status' => 0]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp3', staff_role_resource())) {
            return $this->response->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $id           = (int)$this->request->getPost('expense_id');
        $ExpenseModel = new ExpenseModel();

        $data = [
            'project_id'   => (int)$this->request->getPost('project_id'),
            'budget_id'    => (int)$this->request->getPost('budget_id') ?: null,
            'task_id'      => (int)$this->request->getPost('task_id') ?: null,
            'category_id'  => (int)$this->request->getPost('category_id') ?: null,
            'title'        => trim($this->request->getPost('title') ?? ''),
            'amount'       => (float)str_replace([',', '.'], ['', ''], $this->request->getPost('amount') ?? 0),
            'expense_date' => $this->request->getPost('expense_date') ?: null,
            'description'  => trim($this->request->getPost('description') ?? ''),
        ];

        $ExpenseModel->update($id, $data);
        return $this->response->setJSON(['status' => 1, 'message' => 'Expense berhasil diupdate']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: DELETE EXPENSE
    // ─────────────────────────────────────────────────────────────────────────

    public function delete_expense()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON(['status' => 0]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp4', staff_role_resource())) {
            return $this->response->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $id           = (int)$this->request->getPost('expense_id');
        $ExpenseModel = new ExpenseModel();
        $ExpenseModel->delete($id);

        return $this->response->setJSON(['status' => 1, 'message' => 'Expense berhasil dihapus']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: APPROVAL LIST (pending only)
    // ─────────────────────────────────────────────────────────────────────────

    public function approval_list()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON([]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp_app', staff_role_resource())) {
            return $this->response->setJSON([]);
        }

        $company_id   = $this->_getCompanyId($user_info);
        $ExpenseModel = new ExpenseModel();
        $search       = $this->request->getGet('search');

        $expenses = $ExpenseModel->getExpensesWithDetails($company_id, $search, 'pending');

        foreach ($expenses as &$e) {
            $e['amount_fmt'] = $this->_formatRupiah((float)$e['amount']);
            $e['submitter']  = trim(($e['first_name'] ?? '') . ' ' . ($e['last_name'] ?? ''));
        }

        return $this->response->setJSON(array_values($expenses));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: APPROVE EXPENSE
    // ─────────────────────────────────────────────────────────────────────────

    public function approve_expense()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON(['status' => 0]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp_app', staff_role_resource())) {
            return $this->response->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $id         = (int)$this->request->getPost('expense_id');

        $ExpenseModel = new ExpenseModel();
        $ExpenseModel->update($id, [
            'status'      => 'approved',
            'approved_by' => (int)$usession['sup_user_id'],
            'approved_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['status' => 1, 'message' => 'Expense disetujui']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: REJECT EXPENSE
    // ─────────────────────────────────────────────────────────────────────────

    public function reject_expense()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON(['status' => 0]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp_app', staff_role_resource())) {
            return $this->response->setJSON(['status' => 0, 'message' => 'Unauthorized']);
        }

        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $id         = (int)$this->request->getPost('expense_id');
        $note       = trim($this->request->getPost('rejection_note') ?? '');

        $ExpenseModel = new ExpenseModel();
        $ExpenseModel->update($id, [
            'status'         => 'rejected',
            'approved_by'    => (int)$usession['sup_user_id'],
            'approved_at'    => date('Y-m-d H:i:s'),
            'rejection_note' => $note,
        ]);

        return $this->response->setJSON(['status' => 1, 'message' => 'Expense ditolak']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: APPROVAL STATS
    // ─────────────────────────────────────────────────────────────────────────

    public function approval_stats()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON([]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp_app', staff_role_resource())) {
            return $this->response->setJSON([]);
        }

        $company_id   = $this->_getCompanyId($user_info);
        $db           = \Config\Database::connect();

        $pending_count    = $db->table('ci_erp_expenses')->where('company_id', $company_id)->where('status', 'pending')->countAllResults();
        $requires_info    = 0; // Placeholder
        $today_str        = date('Y-m-d');
        $approved_today   = $db->table('ci_erp_expenses')
            ->where('company_id', $company_id)
            ->where('status', 'approved')
            ->like('approved_at', $today_str, 'after')
            ->countAllResults();

        $pending_amount = $db->table('ci_erp_expenses')
            ->selectSum('amount')
            ->where('company_id', $company_id)
            ->where('status', 'pending')
            ->get()->getRowArray();

        return $this->response->setJSON([
            'pending_count'  => $pending_count,
            'requires_info'  => $requires_info,
            'approved_today' => $approved_today,
            'pending_amount' => $this->_formatRupiah((float)($pending_amount['amount'] ?? 0)),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: GET BUDGETS BY PROJECT (for expense form dropdown)
    // ─────────────────────────────────────────────────────────────────────────

    public function get_budgets_by_project()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON([]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp1', staff_role_resource()) && !in_array('bgt1', staff_role_resource()) && !in_array('exp2', staff_role_resource())) {
            return $this->response->setJSON([]);
        }

        $project_id  = (int)$this->request->getGet('project_id');
        $company_id  = $this->_getCompanyId($user_info);
        $BudgetModel = new BudgetModel();

        $budgets = $BudgetModel->where('company_id', $company_id)
            ->where('project_id', $project_id)
            ->where('status', 1)
            ->findAll();

        return $this->response->setJSON($budgets);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AJAX: GET TASKS BY PROJECT (for expense form dropdown)
    // ─────────────────────────────────────────────────────────────────────────

    public function get_tasks_by_project()
    {
        $user_info = $this->_checkLogin();
        if (!$user_info) return $this->response->setJSON([]);

        if ($user_info['user_type'] === 'staff' && !in_array('exp1', staff_role_resource()) && !in_array('bgt1', staff_role_resource()) && !in_array('exp2', staff_role_resource())) {
            return $this->response->setJSON([]);
        }

        $project_id = (int)$this->request->getGet('project_id');
        $db         = \Config\Database::connect();

        $tasks = $db->table('ci_tasks')
            ->select('task_id, task_name')
            ->where('project_id', $project_id)
            ->orderBy('task_name', 'ASC')
            ->get()->getResultArray();

        return $this->response->setJSON($tasks);
    }
}
