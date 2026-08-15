<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class FinanceController extends BaseMobileController
{
    public function get_finance_meta()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        if (!$this->has_permission($user_id, 'hr_finance') && !$this->has_permission($user_id, 'mobile_finance_enable')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized access'], 401);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = $user['company_id'];

            // 1. Get Income Categories
            $income_categories = $db->table('ci_erp_constants')
                ->where('type', 'income_type')
                ->get()->getResultArray();

            // 2. Get Expense Categories
            $expense_categories = $db->table('ci_erp_constants')
                ->where('type', 'expense_type')
                ->get()->getResultArray();

            // 3. Get Payers/Staff
            $employees = $db->table('ci_erp_users')
                ->select('user_id, first_name, last_name')
                ->where('user_type', 'staff')
                ->where('is_active', 1)
                ->where('company_id', $company_id)
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data' => [
                    'income_categories' => $income_categories,
                    'expense_categories' => $expense_categories,
                    'employees' => $employees,
                    'payment_methods' => ['Cash', 'Paypal', 'Bank', 'Stripe', 'Paystack', 'Cheque']
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_finance_dashboard()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (!$this->has_permission($user_id, 'finance6') && !$this->has_permission($user_id, 'mobile_finance_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized access to dashboard'], 401);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $company_id = $user['company_id'];

            $accountsModel = new \App\Models\AccountsModel();
            $transactionsModel = new \App\Models\TransactionsModel();

            $row = $accountsModel->where('company_id', $company_id)->selectSum('account_balance', 'total')->get()->getRowArray();
            $total_balance = $row['total'] ?? 0;

            $monthly_expense = $transactionsModel->monthlyExpense($company_id);
            $monthly_deposit = $transactionsModel->monthlyDeposit($company_id);

            return $this->respond([
                'status' => true,
                'data' => [
                    'total_balance' => (float)$total_balance,
                    'monthly_expense' => (float)$monthly_expense,
                    'monthly_deposit' => (float)$monthly_deposit,
                    'currency' => 'IDR'
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_finance_accounts()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (!$this->has_permission($user_id, 'finance5') && !$this->has_permission($user_id, 'mobile_finance_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized access to accounts'], 401);
        }

        helper('main');
        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $company_id = $user['company_id'];
            $limit = $this->request->getGet('limit') ?? 10;
            $offset = $this->request->getGet('offset') ?? 0;

            $builder = $db->table('ci_finance_accounts');
            $builder->where('company_id', $company_id);

            // Get total count for pagination
            $total_count = $builder->countAllResults(false);

            $builder->orderBy('account_name', 'ASC');
            $builder->limit($limit, $offset);

            $accounts = $builder->get()->getResultArray();

            foreach ($accounts as &$a) {
                $a['encoded_account_id'] = uencode($a['account_id']);
            }

            return $this->respond([
                'status' => true,
                'data' => $accounts,
                'pagination' => [
                    'total' => $total_count,
                    'limit' => (int)$limit,
                    'offset' => (int)$offset
                ]
            ]);
        } catch (\Exception $e) {
        }
    }


    public function get_finance_transactions()
    {
        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (!$this->has_permission($user_id, 'finance1') && !$this->has_permission($user_id, 'mobile_finance_view')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized access to transactions'], 401);
        }

        helper('main');
        try {
            $db = \Config\Database::connect();

            // Auto-fix missing column 'deposit_attachment'
            $fields = $db->getFieldNames('ci_finance_transactions');
            if (!in_array('deposit_attachment', $fields)) {
                $db->simpleQuery("ALTER TABLE ci_finance_transactions ADD COLUMN deposit_attachment VARCHAR(255) DEFAULT NULL AFTER description");
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            $company_id = $user['company_id'];
            $type = $this->request->getGet('type'); // income / expense / all
            $month_year = $this->request->getGet('month_year'); // YYYY-MM
            $limit = $this->request->getGet('limit') ?? 10;
            $offset = $this->request->getGet('offset') ?? 0;

            $builder = $db->table('ci_finance_transactions t');
            $builder->select('t.*, a.account_name, u.first_name as payer_first_name, u.last_name as payer_last_name, c.category_name');
            $builder->join('ci_finance_accounts a', 't.account_id = a.account_id', 'left');
            $builder->join('ci_erp_users u', 't.entity_id = u.user_id', 'left');
            $builder->join('ci_erp_constants c', 't.entity_category_id = c.constants_id', 'left');
            $builder->where('t.company_id', $company_id);

            if ($type && $type !== 'all') {
                $builder->where('t.transaction_type', $type);
            }

            if ($month_year) {
                $builder->where("DATE_FORMAT(t.transaction_date, '%Y-%m')", $month_year);
            }

            // Get total count for pagination
            $total_count = $builder->countAllResults(false);

            $builder->orderBy('t.transaction_date', 'DESC');
            $builder->orderBy('t.transaction_id', 'DESC');
            $builder->limit($limit, $offset);

            $transactions = $builder->get()->getResultArray();

            foreach ($transactions as &$t) {
                $t['encoded_transaction_id'] = uencode($t['transaction_id']);
                $t['attachment_url'] = $t['deposit_attachment'] ? base_url('public/uploads/finance/' . $t['deposit_attachment']) : null;
            }

            return $this->respond([
                'status' => true,
                'data' => $transactions,
                'pagination' => [
                    'total' => $total_count,
                    'limit' => (int)$limit,
                    'offset' => (int)$offset
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function store_finance_account()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        if (!$this->has_permission($user_id, 'finance5') && !$this->has_permission($user_id, 'mobile_finance_add')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to add account'], 401);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = $user['company_id'];
            $accountsModel = new \App\Models\AccountsModel();

            $data = [
                'company_id'              => $company_id,
                'account_name'            => $this->request->getPost('account_name'),
                'nama_rekening'           => $this->request->getPost('nama_rekening'),
                'account_opening_balance' => (float)$this->request->getPost('initial_balance'),
                'account_balance'         => (float)$this->request->getPost('initial_balance'),
                'nomor_rekening'          => $this->request->getPost('nomor_rekening'),
                'nomor_kartu'             => $this->request->getPost('nomor_kartu'),
                'bank'                    => $this->request->getPost('bank'),
                'branch_code'             => $this->request->getPost('branch_code'),
                'bank_branch'             => $this->request->getPost('bank_branch'),
                'created_at'              => date('Y-m-d H:i:s')
            ];

            if ($accountsModel->insert($data)) {
                return $this->respond(['status' => true, 'message' => 'Account created successfully']);
            }
            return $this->respond(['status' => false, 'message' => 'Failed to create account'], 500);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function store_finance_transaction()
    {
        $user_id = $this->request->getPost('user_id');
        if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);

        if (!$this->has_permission($user_id, 'finance2') && !$this->has_permission($user_id, 'mobile_finance_add')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to add transaction'], 401);
        }

        try {
            $db = \Config\Database::connect();

            // Auto-fix missing column 'deposit_attachment'
            $fields = $db->getFieldNames('ci_finance_transactions');
            if (!in_array('deposit_attachment', $fields)) {
                $db->simpleQuery("ALTER TABLE ci_finance_transactions ADD COLUMN deposit_attachment VARCHAR(255) DEFAULT NULL AFTER description");
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = $user['company_id'];
            $transactionsModel = new \App\Models\TransactionsModel();
            $accountsModel = new \App\Models\AccountsModel();

            $account_id       = $this->request->getPost('account_id');
            $type             = $this->request->getPost('type'); // income / expense
            $amount           = (float)$this->request->getPost('amount');
            $transaction_date = $this->request->getPost('date') ?? date('Y-m-d');

            $attachment = $this->request->getFile('attachment');
            $attachment_name = '';
            if ($attachment && $attachment->isValid() && !$attachment->hasMoved()) {
                $attachment_name = $attachment->getRandomName();
                $attachment->move('public/uploads/finance/', $attachment_name);
            }

            $data = [
                'company_id'         => $company_id,
                'account_id'         => $account_id,
                'transaction_type'   => $type,
                'entity_category_id' => $this->request->getPost('category_id'),
                'entity_id'          => $this->request->getPost('payer_id'),
                'payment_method_id'  => $this->request->getPost('payment_method'),
                'amount'             => $amount,
                'transaction_date'   => $transaction_date,
                'description'        => $this->request->getPost('description'),
                'deposit_attachment' => $attachment_name,
                'dr_cr'              => ($type == 'income') ? 'cr' : 'dr',
                'created_at'         => date('Y-m-d H:i:s')
            ];

            $db->transStart();

            $transactionsModel->insert($data);

            if ($type == 'income') {
                $accountsModel->addDeposit($company_id, $account_id, $amount);
            } else {
                $accountsModel->addExpense($company_id, $account_id, $amount);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Transaction failed'], 500);
            }

            return $this->respond(['status' => true, 'message' => 'Transaction recorded successfully']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_finance_account()
    {
        $userId = $this->request->getPost('user_id');
        $accountId = $this->request->getPost('account_id');

        if (empty($userId) || empty($accountId)) {
            return $this->respond(['status' => false, 'message' => 'User ID and Account ID are required'], 400);
        }

        if (!$this->has_permission($userId, 'finance5') && !$this->has_permission($userId, 'mobile_finance_delete')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to delete account'], 401);
        }

        try {
            $db = \Config\Database::connect();

            // Get user's company_id first
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $companyId = $user['company_id'];

            $builder = $db->table('ci_finance_accounts');

            // Check if account exists and belongs to the same company
            $account = $builder->where(['account_id' => $accountId, 'company_id' => $companyId])->get()->getRow();

            if (!$account) {
                return $this->respond(['status' => false, 'message' => 'Account not found or unauthorized'], 404);
            }

            // Delete the account
            $builder->where(['account_id' => $accountId, 'company_id' => $companyId])->delete();

            return $this->respond(['status' => true, 'message' => 'Account deleted successfully']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Database Error: ' . $e->getMessage()], 500);
        }
    }


    public function delete_finance_transaction()
    {
        $userId = $this->request->getPost('user_id');
        $transactionId = $this->request->getPost('transaction_id');

        if (empty($userId) || empty($transactionId)) {
            return $this->respond(['status' => false, 'message' => 'User ID and Transaction ID are required'], 400);
        }

        if (!$this->has_permission($userId, 'finance4') && !$this->has_permission($userId, 'mobile_finance_delete')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to delete transaction'], 401);
        }

        try {
            $db = \Config\Database::connect();

            // 1. Get transaction and account info
            $transaction = $db->table('ci_finance_transactions')->where('transaction_id', $transactionId)->get()->getRowArray();
            if (!$transaction) {
                return $this->respond(['status' => false, 'message' => 'Transaction not found'], 404);
            }

            $accountId = $transaction['account_id'];
            $amount = (float)$transaction['amount'];
            $type = $transaction['transaction_type']; // income / expense
            $companyId = $transaction['company_id'];

            $db->transStart();

            // 2. Reverse account balance
            $accountsModel = new \App\Models\AccountsModel();
            if ($type == 'income') {
                // If income deleted, subtract from balance
                $accountsModel->subDeposit($companyId, $accountId, $amount);
            } else {
                // If expense deleted, add back to balance
                $accountsModel->subExpense($companyId, $accountId, $amount);
            }

            // 3. Delete transaction
            $db->table('ci_finance_transactions')->where('transaction_id', $transactionId)->delete();

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Failed to delete transaction'], 500);
            }

            return $this->respond(['status' => true, 'message' => 'Transaction deleted and balance updated successfully']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Database Error: ' . $e->getMessage()], 500);
        }
    }


    public function update_finance_account()
    {
        $userId = $this->request->getPost('user_id');
        $accountId = $this->request->getPost('account_id');
        if (!$userId || !$accountId) return $this->respond(['status' => false, 'message' => 'User ID and Account ID are required'], 400);

        if (!$this->has_permission($userId, 'finance5') && !$this->has_permission($userId, 'mobile_finance_add')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to update account'], 401);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = $user['company_id'];
            $accountsModel = new \App\Models\AccountsModel();

            $data = [
                'account_name'  => $this->request->getPost('account_name'),
                'nama_rekening' => $this->request->getPost('nama_rekening'),
                'nomor_rekening' => $this->request->getPost('nomor_rekening'),
                'nomor_kartu'   => $this->request->getPost('nomor_kartu'),
                'bank'          => $this->request->getPost('bank'),
                'branch_code'   => $this->request->getPost('branch_code'),
                'bank_branch'   => $this->request->getPost('bank_branch'),
            ];

            if ($accountsModel->update($accountId, $data)) {
                return $this->respond(['status' => true, 'message' => 'Account updated successfully']);
            }
            return $this->respond(['status' => false, 'message' => 'Failed to update account'], 500);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function update_finance_transaction()
    {
        $userId = $this->request->getPost('user_id');
        $transactionId = $this->request->getPost('transaction_id');
        if (!$userId || !$transactionId) return $this->respond(['status' => false, 'message' => 'User ID and Transaction ID are required'], 400);

        if (!$this->has_permission($userId, 'finance2') && !$this->has_permission($userId, 'mobile_finance_add')) {
            return $this->respond(['status' => false, 'message' => 'Unauthorized to update transaction'], 401);
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found'], 404);

            $company_id = $user['company_id'];
            $oldTx = $db->table('ci_finance_transactions')->where('transaction_id', $transactionId)->get()->getRowArray();
            if (!$oldTx) return $this->respond(['status' => false, 'message' => 'Transaction not found'], 404);

            $type = $this->request->getPost('type') ?? $oldTx['transaction_type'];
            $amount = (float)$this->request->getPost('amount');
            $account_id = $this->request->getPost('account_id');
            $transaction_date = $this->request->getPost('date') ?? date('Y-m-d');

            // Handle Attachment
            $attachment = $this->request->getFile('attachment');
            $attachment_name = $oldTx['deposit_attachment'];
            if ($attachment && $attachment->isValid() && !$attachment->hasMoved()) {
                $attachment_name = $attachment->getRandomName();
                $attachment->move('public/uploads/finance/', $attachment_name);
            }

            $data = [
                'account_id'         => $account_id,
                'transaction_type'   => $type,
                'entity_category_id' => $this->request->getPost('category_id'),
                'entity_id'          => $this->request->getPost('payer_id'),
                'payment_method_id'  => $this->request->getPost('payment_method'),
                'amount'             => $amount,
                'transaction_date'   => $transaction_date,
                'description'        => $this->request->getPost('description'),
                'deposit_attachment' => $attachment_name,
                'dr_cr'              => ($type == 'income') ? 'cr' : 'dr',
            ];

            $db->transStart();

            $accountsModel = new \App\Models\AccountsModel();

            // 1. REVERSE OLD BALANCE
            if ($oldTx['transaction_type'] == 'income') {
                $accountsModel->subDeposit($company_id, $oldTx['account_id'], $oldTx['amount']);
            } else {
                $accountsModel->subExpense($company_id, $oldTx['account_id'], $oldTx['amount']);
            }

            // 2. UPDATE TRANSACTION
            $db->table('ci_finance_transactions')->where('transaction_id', $transactionId)->update($data);

            // 3. APPLY NEW BALANCE
            if ($type == 'income') {
                $accountsModel->addDeposit($company_id, $account_id, $amount);
            } else {
                $accountsModel->addExpense($company_id, $account_id, $amount);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->respond(['status' => false, 'message' => 'Update failed'], 500);
            }

            return $this->respond(['status' => true, 'message' => 'Transaction updated successfully']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}