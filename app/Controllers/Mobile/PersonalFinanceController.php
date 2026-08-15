<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class PersonalFinanceController extends BaseMobileController
{
    public function get_personal_finance_dashboard()
    {
        try {
            $month   = $this->request->getVar('month_year'); // YYYY-MM
            if (!$month) $month = date('Y-m');

            $IncomeModel  = new \App\Models\PersonalIncomeModel();
            $ExpenseModel = new \App\Models\PersonalExpenseModel();
            $BudgetModel  = new \App\Models\PersonalBudgetModel();

            // 1. Summary
            $total_income = $IncomeModel
                ->where("DATE_FORMAT(income_date, '%Y-%m')", $month)
                ->selectSum('amount')
                ->get()->getRow()->amount ?? 0;

            $total_expense = $ExpenseModel
                ->where("DATE_FORMAT(expense_date, '%Y-%m')", $month)
                ->selectSum('amount')
                ->get()->getRow()->amount ?? 0;

            // 2. Trends (Last 6 Months)
            $trends = [];
            for ($i = 5; $i >= 0; $i--) {
                $m = date('Y-m', strtotime("-$i month", strtotime($month . "-01")));
                $m_label = date('M', strtotime($m . "-01"));

                $inc = $IncomeModel
                    ->where("DATE_FORMAT(income_date, '%Y-%m')", $m)
                    ->selectSum('amount')->get()->getRow()->amount ?? 0;
                $exp = $ExpenseModel
                    ->where("DATE_FORMAT(expense_date, '%Y-%m')", $m)
                    ->selectSum('amount')->get()->getRow()->amount ?? 0;

                $trends[] = [
                    'month_short' => $m_label,
                    'income' => (float)$inc,
                    'expense' => (float)$exp
                ];
            }

            // 3. Categories (Expenses for Donut Chart)
            $categories_raw = $ExpenseModel->select('category, SUM(amount) as amount')
                ->where("DATE_FORMAT(expense_date, '%Y-%m')", $month)
                ->groupBy('category')
                ->findAll();

            $categories = [];
            foreach ($categories_raw as $c) {
                $categories[] = [
                    'category' => $c['category'] ?? 'General',
                    'amount' => (float)$c['amount'],
                    'percentage' => $total_expense > 0 ? round(($c['amount'] / $total_expense) * 100, 1) : 0
                ];
            }

            // 4. Budgets vs Realization
            $budgets_raw = $BudgetModel->select('category, SUM(amount) as amount')
                ->where("DATE_FORMAT(budget_month, '%Y-%m')", $month)
                ->groupBy('category')
                ->findAll();

            $budgets = [];
            foreach ($budgets_raw as $b) {
                $actual = $ExpenseModel
                    ->where('category', $b['category'])
                    ->where("DATE_FORMAT(expense_date, '%Y-%m')", $month)
                    ->selectSum('amount')->get()->getRow()->amount ?? 0;

                $budgets[] = [
                    'category_name' => $b['category'],
                    'budget_amount' => (float)$b['amount'],
                    'actual_amount' => (float)$actual
                ];
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'summary' => [
                        'total_income' => (float)$total_income,
                        'total_expense' => (float)$total_expense,
                        'net_balance' => (float)($total_income - $total_expense),
                        'expense_ratio' => ($total_income > 0 ? round(($total_expense / $total_income) * 100, 1) : 0) . '%'
                    ],
                    'trends' => $trends,
                    'categories' => $categories,
                    'budgets' => $budgets
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_personal_finance_transactions()
    {
        try {
            $type    = $this->request->getVar('type'); // income/expense
            $month   = $this->request->getVar('month_year');
            $limit   = $this->request->getVar('limit') ?? 10;
            $offset  = $this->request->getVar('offset') ?? 0;

            if ($type == 'income') {
                $Model = new \App\Models\PersonalIncomeModel();
                $date_field = 'income_date';
            } else {
                $Model = new \App\Models\PersonalExpenseModel();
                $date_field = 'expense_date';
            }

            $query = $Model;
            if ($month) {
                $query->where("DATE_FORMAT($date_field, '%Y-%m')", $month);
            }

            $total = $query->countAllResults(false);
            $data = $query->orderBy($date_field, 'DESC')->findAll($limit, $offset);

            return $this->respond(['status' => true, 'total' => $total, 'data' => $data]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function store_personal_finance_transaction()
    {
        try {
            $type = $this->request->getVar('transaction_type');
            $data = [
                'user_id' => 2, // Universal Default ID
                'category' => $this->request->getVar('category'),
                'amount' => $this->request->getVar('amount'),
                'description' => $this->request->getVar('description'),
                'payment_method' => $this->request->getVar('payment_method'),
            ];

            if ($type == 'income') {
                $Model = new \App\Models\PersonalIncomeModel();
                $data['income_date'] = $this->request->getVar('transaction_date') ?: date('Y-m-d');
            } else {
                $Model = new \App\Models\PersonalExpenseModel();
                $data['expense_date'] = $this->request->getVar('transaction_date') ?: date('Y-m-d');
            }

            if ($Model->insert($data)) {
                return $this->respond(['status' => true, 'message' => 'Transaksi berhasil disimpan']);
            }
            return $this->respond(['status' => false, 'message' => 'Gagal menyimpan transaksi'], 500);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function update_personal_finance_transaction()
    {
        try {
            $id = $this->request->getVar('id');
            $type = $this->request->getVar('transaction_type');
            $data = [
                'category' => $this->request->getVar('category'),
                'amount' => $this->request->getVar('amount'),
                'description' => $this->request->getVar('description'),
                'payment_method' => $this->request->getVar('payment_method'),
            ];

            if ($type == 'income') {
                $Model = new \App\Models\PersonalIncomeModel();
                $data['income_date'] = $this->request->getVar('transaction_date');
            } else {
                $Model = new \App\Models\PersonalExpenseModel();
                $data['expense_date'] = $this->request->getVar('transaction_date');
            }

            if ($Model->update($id, $data)) {
                return $this->respond(['status' => true, 'message' => 'Transaksi berhasil diperbarui']);
            }
            return $this->respond(['status' => false, 'message' => 'Gagal memperbarui transaksi'], 500);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_personal_finance_transaction()
    {
        try {
            $id = $this->request->getVar('id');
            $type = $this->request->getVar('transaction_type');

            if ($type == 'income') {
                $Model = new \App\Models\PersonalIncomeModel();
            } else {
                $Model = new \App\Models\PersonalExpenseModel();
            }

            if ($Model->delete($id)) {
                return $this->respond(['status' => true, 'message' => 'Transaksi berhasil dihapus']);
            }
            return $this->respond(['status' => false, 'message' => 'Gagal menghapus transaksi'], 500);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function store_personal_budget()
    {
        try {
            $category = $this->request->getVar('category');
            $amount = $this->request->getVar('amount');
            $month = $this->request->getVar('budget_month'); // YYYY-MM

            if (!$category || !$amount || !$month) {
                return $this->respond(['status' => 'error', 'message' => 'Data tidak lengkap'], 400);
            }

            $BudgetModel = new \App\Models\PersonalBudgetModel();

            // Format month YYYY-MM-01
            $budget_date = $month . "-01";

            // Check if already exists for this category and month (Global/Universal)
            $existing = $BudgetModel
                ->where('category', $category)
                ->where("DATE_FORMAT(budget_month, '%Y-%m')", $month)
                ->first();

            if ($existing) {
                // ATOMIC UPDATE: amount = amount + new_amount
                $BudgetModel->set('amount', 'amount + ' . (float)$amount, false)
                    ->where('id', $existing['id'])
                    ->update();
                $msg = 'Anggaran berhasil ditambahkan (akumulasi)';
            } else {
                $BudgetModel->insert([
                    'user_id' => 2, // Universal Default ID
                    'category' => $category,
                    'amount' => $amount,
                    'budget_month' => $budget_date
                ]);
                $msg = 'Anggaran berhasil diset';
            }

            return $this->respond(['status' => 'success', 'message' => $msg]);
        } catch (\Exception $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_personal_budget()
    {
        try {
            $category = $this->request->getVar('category');
            $month    = $this->request->getVar('budget_month'); // YYYY-MM

            if (!$category || !$month) {
                return $this->respond(['status' => 'error', 'message' => 'Data tidak lengkap'], 400);
            }

            $BudgetModel = new \App\Models\PersonalBudgetModel();

            $BudgetModel
                ->where('category', $category)
                ->where("DATE_FORMAT(budget_month, '%Y-%m')", $month)
                ->delete();

            return $this->respond(['status' => 'success', 'message' => 'Anggaran berhasil dihapus']);
        } catch (\Exception $e) {
            return $this->respond(['status' => 'error', 'message' => 'Gagal menghapus anggaran'], 500);
        }
    }


    public function update_personal_budget()
    {
        try {
            $category = $this->request->getVar('category');
            $amount   = $this->request->getVar('amount');
            $month    = $this->request->getVar('budget_month'); // YYYY-MM

            if (!$category || !$amount || !$month) {
                return $this->respond(['status' => 'error', 'message' => 'Data tidak lengkap'], 400);
            }

            $BudgetModel = new \App\Models\PersonalBudgetModel();

            // Format month YYYY-MM-01
            $budget_date = $month . "-01";

            // Update existing budget for this category and month (Universal)
            $BudgetModel
                ->where('category', $category)
                ->where("DATE_FORMAT(budget_month, '%Y-%m')", $month)
                ->set(['amount' => $amount, 'budget_month' => $budget_date])
                ->update();

            return $this->respond(['status' => 'success', 'message' => 'Anggaran berhasil diperbarui']);
        } catch (\Exception $e) {
            return $this->respond(['status' => 'error', 'message' => 'Gagal memperbarui anggaran'], 500);
        }
    }


    public function get_personal_finance_report()
    {
        try {
            $year = $this->request->getVar('year') ?: date('Y');

            $IncomeModel  = new \App\Models\PersonalIncomeModel();
            $ExpenseModel = new \App\Models\PersonalExpenseModel();

            // 1. Monthly Summary for the Year (Universal: no user_id filter)
            $monthly = [];
            for ($i = 1; $i <= 12; $i++) {
                $m = $year . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);
                $m_label = date('M', mktime(0, 0, 0, $i, 1));

                $inc = $IncomeModel
                    ->where("DATE_FORMAT(income_date, '%Y-%m')", $m)
                    ->selectSum('amount')->get()->getRow()->amount ?? 0;
                $exp = $ExpenseModel
                    ->where("DATE_FORMAT(expense_date, '%Y-%m')", $m)
                    ->selectSum('amount')->get()->getRow()->amount ?? 0;

                $monthly[] = [
                    'month_short' => $m_label,
                    'income' => (float)$inc,
                    'expense' => (float)$exp,
                    'net' => (float)($inc - $exp)
                ];
            }

            // 2. Yearly Totals
            $total_income = array_sum(array_column($monthly, 'income'));
            $total_expense = array_sum(array_column($monthly, 'expense'));

            // 3. Yearly Category Breakdown (Bypass Model methods to avoid TypeError & filter)
            $income_by_cat = $IncomeModel->select('category, SUM(amount) as total')
                ->where("YEAR(income_date)", $year)
                ->groupBy('category')
                ->orderBy('total', 'DESC')
                ->findAll();

            $expense_by_cat = $ExpenseModel->select('category, SUM(amount) as total')
                ->where("YEAR(expense_date)", $year)
                ->groupBy('category')
                ->orderBy('total', 'DESC')
                ->findAll();

            return $this->respond([
                'status' => true,
                'data' => [
                    'year' => $year,
                    'summary' => [
                        'total_income' => (float)$total_income,
                        'total_expense' => (float)$total_expense,
                        'net_balance' => (float)($total_income - $total_expense),
                    ],
                    'monthly' => $monthly,
                    'income_by_cat' => $income_by_cat,
                    'expense_by_cat' => $expense_by_cat
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function export_personal_finance()
    {
        try {
            $year = $this->request->getVar('year') ?: date('Y');
            $format = $this->request->getVar('format') ?: 'excel';

            $IncomeModel  = new \App\Models\PersonalIncomeModel();
            $ExpenseModel = new \App\Models\PersonalExpenseModel();

            // Fetch Data (Universal)
            $monthly = [];
            for ($i = 1; $i <= 12; $i++) {
                $m = $year . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);
                $m_label = date('M', mktime(0, 0, 0, $i, 1));
                $inc = $IncomeModel->where("DATE_FORMAT(income_date, '%Y-%m')", $m)->selectSum('amount')->get()->getRow()->amount ?? 0;
                $exp = $ExpenseModel->where("DATE_FORMAT(expense_date, '%Y-%m')", $m)->selectSum('amount')->get()->getRow()->amount ?? 0;
                $monthly[] = ['label' => $m_label, 'income' => (float)$inc, 'expense' => (float)$exp, 'net' => (float)($inc - $exp)];
            }

            $income_by_cat = $IncomeModel->select('category, SUM(amount) as total')->where("YEAR(income_date)", $year)->groupBy('category')->orderBy('total', 'DESC')->findAll();
            $expense_by_cat = $ExpenseModel->select('category, SUM(amount) as total')->where("YEAR(expense_date)", $year)->groupBy('category')->orderBy('total', 'DESC')->findAll();

            $total_income = array_sum(array_column($monthly, 'income'));
            $total_expense = array_sum(array_column($monthly, 'expense'));

            // Build HTML
            $html = '
            <html>
            <head>
                <style>
                    body { font-family: sans-serif; color: #333; }
                    .header { text-align: center; margin-bottom: 30px; }
                    .header h1 { margin: 0; color: #1a73e8; }
                    .header p { margin: 5px 0; color: #666; }
                    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                    th, td { border: 1px solid #ddd; padding: 12px 8px; text-align: left; }
                    th { background-color: #f8f9fa; font-weight: bold; }
                    .text-right { text-align: right; }
                    .income { color: #28a745; }
                    .expense { color: #dc3545; }
                    .total-row { font-weight: bold; background-color: #f1f3f4; }
                    .section-title { font-size: 18px; font-weight: bold; margin: 20px 0 10px 0; border-bottom: 2px solid #1a73e8; padding-bottom: 5px; }
                </style>
            </head>
            <body>
                <div class="header">
                    <h1>Laporan Keuangan Pribadi</h1>
                    <p>Tahun Anggaran: ' . $year . '</p>
                    <p>Dicetak pada: ' . date('d M Y H:i') . '</p>
                </div>

                <div class="section-title">Ringkasan Tahunan</div>
                <table>
                    <tr>
                        <th>Deskripsi</th>
                        <th class="text-right">Jumlah</th>
                    </tr>
                    <tr>
                        <td>Total Pemasukan</td>
                        <td class="text-right income">Rp ' . number_format($total_income, 0, ',', '.') . '</td>
                    </tr>
                    <tr>
                        <td>Total Pengeluaran</td>
                        <td class="text-right expense">Rp ' . number_format($total_expense, 0, ',', '.') . '</td>
                    </tr>
                    <tr class="total-row">
                        <td>Saldo Bersih</td>
                        <td class="text-right ' . ($total_income >= $total_expense ? 'income' : 'expense') . '">Rp ' . number_format($total_income - $total_expense, 0, ',', '.') . '</td>
                    </tr>
                </table>

                <div class="section-title">Rincian Bulanan</div>
                <table>
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th class="text-right">Pemasukan</th>
                            <th class="text-right">Pengeluaran</th>
                            <th class="text-right">Saldo</th>
                        </tr>
                    </thead>
                    <tbody>';
            foreach ($monthly as $row) {
                $html .= '
                        <tr>
                            <td>' . $row['label'] . '</td>
                            <td class="text-right income">Rp ' . number_format($row['income'], 0, ',', '.') . '</td>
                            <td class="text-right expense">Rp ' . number_format($row['expense'], 0, ',', '.') . '</td>
                            <td class="text-right">Rp ' . number_format($row['net'], 0, ',', '.') . '</td>
                        </tr>';
            }
            $html .= '
                    </tbody>
                </table>

                <div style="page-break-before: always;"></div>

                <div class="section-title">Pemasukan Per Kategori</div>
                <table>
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>';
            foreach ($income_by_cat as $cat) {
                $html .= '
                        <tr>
                            <td>' . ($cat['category'] ?: 'Lainnya') . '</td>
                            <td class="text-right income">Rp ' . number_format($cat['total'], 0, ',', '.') . '</td>
                        </tr>';
            }
            $html .= '
                    </tbody>
                </table>

                <div class="section-title">Pengeluaran Per Kategori</div>
                <table>
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>';
            foreach ($expense_by_cat as $cat) {
                $html .= '
                        <tr>
                            <td>' . ($cat['category'] ?: 'Lainnya') . '</td>
                            <td class="text-right expense">Rp ' . number_format($cat['total'], 0, ',', '.') . '</td>
                        </tr>';
            }
            $html .= '
                    </tbody>
                </table>
            </body>
            </html>';

            $filename = "Laporan_Keuangan_Pribadi_" . $year . "_" . date('YmdHis');

            if ($format == 'pdf') {
                $options = new Options();
                $options->set('isHtml5ParserEnabled', true);
                $options->set('isRemoteEnabled', true);
                
                $dompdf = new Dompdf($options);
                $dompdf->loadHtml($html);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();
                
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
                echo $dompdf->output();
                exit;
            } else {
                // Excel Mode (HTML table approach)
                header("Content-type: application/vnd.ms-excel");
                header("Content-Disposition: attachment; filename=" . $filename . ".xls");
                header("Pragma: no-cache");
                header("Expires: 0");
                echo $html;
                exit;
            }

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_personal_finance_metadata()
    {
        try {

            // Basic categories
            $categories = [
                'Food' => ['icon' => 'fastfood', 'color' => '#FF7043'],
                'Shopping' => ['icon' => 'shopping_bag', 'color' => '#EC407A'],
                'Transport' => ['icon' => 'directions_car', 'color' => '#42A5F5'],
                'Bills' => ['icon' => 'receipt_long', 'color' => '#FFA726'],
                'Entertainment' => ['icon' => 'confirmation_number', 'color' => '#AB47BC'],
                'Education' => ['icon' => 'school', 'color' => '#26A69A'],
                'Health' => ['icon' => 'medical_services', 'color' => '#66BB6A'],
                'Other' => ['icon' => 'more_horiz', 'color' => '#78909C'],
            ];

            return $this->respond([
                'status' => true,
                'data' => [
                    'categories' => $categories,
                    'payment_methods' => ['Cash', 'Bank Transfer', 'E-Wallet', 'Credit Card']
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}