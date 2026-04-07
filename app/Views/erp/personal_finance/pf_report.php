<?php
date_default_timezone_set('Asia/Jakarta');
use App\Models\UsersModel;
$UsersModel  = new UsersModel();
$session     = \Config\Services::session();
$usession    = $session->get('sup_username');
$xin_system  = erp_company_settings();
$user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$currency    = $xin_system['default_currency'] ?? 'Rp';
?>

<!-- Sub Nav -->
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable"><a href="<?= site_url('erp/personal-finance'); ?>" class="mb-3 nav-link"><span class="sw-icon fas fa-tachometer-alt"></span> Dashboard<div class="text-muted small">Ringkasan</div></a></li>
    <li class="nav-item clickable"><a href="<?= site_url('erp/personal-income'); ?>" class="mb-3 nav-link"><span class="sw-icon fas fa-arrow-circle-down"></span> Pemasukan<div class="text-muted small">Catat Pemasukan</div></a></li>
    <li class="nav-item clickable"><a href="<?= site_url('erp/personal-expense'); ?>" class="mb-3 nav-link"><span class="sw-icon fas fa-arrow-circle-up"></span> Pengeluaran<div class="text-muted small">Catat Pengeluaran</div></a></li>
    <li class="nav-item active"><a href="<?= site_url('erp/personal-report'); ?>" class="mb-3 nav-link"><span class="sw-icon fas fa-chart-bar"></span> Laporan<div class="text-muted small">Analisis Tahunan</div></a></li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<div class="container-fluid">

  <!-- Filter Tahun -->
  <div class="row align-items-center mb-3">
    <div class="col-md-6">
      <h5 class="mb-0"><i class="feather icon-bar-chart-2 text-primary mr-1"></i> Laporan Keuangan Pribadi</h5>
    </div>
    <div class="col-md-6 text-right">
      <div class="d-inline-flex align-items-center">
        <label class="mr-2 mb-0 text-muted">Tahun:</label>
        <select id="report_year" class="form-control form-control-sm" style="width:120px;">
          <?php for ($y = date('Y'); $y >= date('Y') - 4; $y--): ?>
            <option value="<?= $y ?>" <?= ($y == date('Y')) ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
    </div>
  </div>

  <!-- Summary Tahunan -->
  <div class="row" id="yearly_summary">
    <div class="col-md-4">
      <div class="card bg-success text-white mb-3">
        <div class="card-body text-center">
          <p class="mb-1 small">Total Pemasukan Tahun Ini</p>
          <h3 id="yearly_income" class="font-weight-bold mb-0"><?= $currency ?> 0</h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card bg-danger text-white mb-3">
        <div class="card-body text-center">
          <p class="mb-1 small">Total Pengeluaran Tahun Ini</p>
          <h3 id="yearly_expense" class="font-weight-bold mb-0"><?= $currency ?> 0</h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card bg-primary text-white mb-3">
        <div class="card-body text-center">
          <p class="mb-1 small">Net Income Tahun Ini</p>
          <h3 id="yearly_net" class="font-weight-bold mb-0"><?= $currency ?> 0</h3>
        </div>
      </div>
    </div>
  </div>

  <!-- Grafik Tahunan -->
  <div class="row">
    <div class="col-md-12">
      <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0"><i class="feather icon-activity text-primary mr-1"></i> Pemasukan vs Pengeluaran per Bulan</h6></div>
        <div class="card-body">
          <canvas id="chart_yearly" height="80"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <!-- Pie Income by Category -->
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0"><i class="feather icon-pie-chart text-success mr-1"></i> Pemasukan per Kategori</h6></div>
        <div class="card-body">
          <canvas id="chart_income_pie" height="200"></canvas>
          <div id="income_legend" class="mt-2" style="font-size:12px;"></div>
        </div>
      </div>
    </div>
    <!-- Pie Expense by Category -->
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0"><i class="feather icon-pie-chart text-danger mr-1"></i> Pengeluaran per Kategori</h6></div>
        <div class="card-body">
          <canvas id="chart_expense_pie" height="200"></canvas>
          <div id="expense_legend" class="mt-2" style="font-size:12px;"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabel Bulanan -->
  <div class="card mb-3">
    <div class="card-header"><h6 class="mb-0"><i class="feather icon-grid text-primary mr-1"></i> Ringkasan per Bulan</h6></div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-striped table-bordered mb-0" id="monthly_table">
          <thead class="thead-light">
            <tr>
              <th>Bulan</th>
              <th class="text-right">Pemasukan</th>
              <th class="text-right">Pengeluaran</th>
              <th class="text-right">Net</th>
              <th class="text-center">Status</th>
            </tr>
          </thead>
          <tbody id="monthly_tbody"></tbody>
          <tfoot>
            <tr class="font-weight-bold">
              <td>Total</td>
              <td class="text-right text-success" id="tfoot_income">-</td>
              <td class="text-right text-danger" id="tfoot_expense">-</td>
              <td class="text-right text-primary" id="tfoot_net">-</td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
const PF_CURRENCY = '<?= $currency ?>';
const COLORS = ['#F44336','#E91E63','#9C27B0','#3F51B5','#2196F3','#009688','#FF9800','#795548','#607D8B','#4CAF50'];
let chartYearly = null, chartIncomePie = null, chartExpensePie = null;

function formatRp(num) {
  return PF_CURRENCY + ' ' + Math.round(num).toLocaleString('id-ID');
}

function loadReport() {
  const year = document.getElementById('report_year').value;

  fetch('<?= site_url('erp/personal-finance/report-data'); ?>?year=' + year)
    .then(r => r.json())
    .then(data => {
      const monthly = data.monthly;
      const labels  = monthly.map(m => m.month);
      const incomes  = monthly.map(m => m.income);
      const expenses = monthly.map(m => m.expense);
      const nets     = monthly.map(m => m.net);

      // Summary
      const totalIncome  = incomes.reduce((a, b) => a + b, 0);
      const totalExpense = expenses.reduce((a, b) => a + b, 0);
      const totalNet     = nets.reduce((a, b) => a + b, 0);
      document.getElementById('yearly_income').innerText  = formatRp(totalIncome);
      document.getElementById('yearly_expense').innerText = formatRp(totalExpense);
      document.getElementById('yearly_net').innerText     = formatRp(totalNet);

      // Yearly bar chart
      if (chartYearly) chartYearly.destroy();
      chartYearly = new Chart(document.getElementById('chart_yearly'), {
        type: 'bar',
        data: {
          labels,
          datasets: [
            { label: 'Pemasukan', data: incomes,  backgroundColor: 'rgba(76,175,80,0.75)',  borderRadius: 4 },
            { label: 'Pengeluaran', data: expenses, backgroundColor: 'rgba(244,67,54,0.75)', borderRadius: 4 },
            { label: 'Net', data: nets, type: 'line', borderColor: '#2196F3', backgroundColor: 'transparent', tension: 0.4, pointRadius: 4 },
          ]
        },
        options: {
          responsive: true,
          plugins: { legend: { position: 'top' } },
          scales: { y: { ticks: { callback: v => PF_CURRENCY + ' ' + v.toLocaleString('id-ID') } } }
        }
      });

      // Income Pie
      const incCats  = data.income_by_cat.map(c => c.category);
      const incTotals = data.income_by_cat.map(c => parseFloat(c.total));
      if (chartIncomePie) chartIncomePie.destroy();
      if (incCats.length > 0) {
        chartIncomePie = new Chart(document.getElementById('chart_income_pie'), {
          type: 'doughnut',
          data: { labels: incCats, datasets: [{ data: incTotals, backgroundColor: COLORS }] },
          options: { responsive: true, plugins: { legend: { display: false } } }
        });
        document.getElementById('income_legend').innerHTML = incCats.map((c, i) =>
          `<div class="d-flex justify-content-between"><span><span style="color:${COLORS[i]};">●</span> ${c}</span><strong>${formatRp(incTotals[i])}</strong></div>`
        ).join('');
      }

      // Expense Pie
      const expCats   = data.expense_by_cat.map(c => c.category);
      const expTotals = data.expense_by_cat.map(c => parseFloat(c.total));
      if (chartExpensePie) chartExpensePie.destroy();
      if (expCats.length > 0) {
        chartExpensePie = new Chart(document.getElementById('chart_expense_pie'), {
          type: 'doughnut',
          data: { labels: expCats, datasets: [{ data: expTotals, backgroundColor: COLORS }] },
          options: { responsive: true, plugins: { legend: { display: false } } }
        });
        document.getElementById('expense_legend').innerHTML = expCats.map((c, i) =>
          `<div class="d-flex justify-content-between"><span><span style="color:${COLORS[i]};">●</span> ${c}</span><strong class="text-danger">${formatRp(expTotals[i])}</strong></div>`
        ).join('');
      }

      // Monthly table
      let tbody = '';
      monthly.forEach(m => {
        const isProfit = m.net >= 0;
        const badge    = isProfit
          ? '<span class="badge badge-light-success">Surplus</span>'
          : '<span class="badge badge-light-danger">Defisit</span>';
        const netClass = isProfit ? 'text-success' : 'text-danger';
        tbody += `<tr>
          <td><strong>${m.month}</strong></td>
          <td class="text-right text-success">${formatRp(m.income)}</td>
          <td class="text-right text-danger">${formatRp(m.expense)}</td>
          <td class="text-right ${netClass}"><strong>${formatRp(m.net)}</strong></td>
          <td class="text-center">${badge}</td>
        </tr>`;
      });
      document.getElementById('monthly_tbody').innerHTML = tbody;
      document.getElementById('tfoot_income').innerText  = formatRp(totalIncome);
      document.getElementById('tfoot_expense').innerText = formatRp(totalExpense);
      document.getElementById('tfoot_net').innerText     = formatRp(totalNet);
    });
}

document.getElementById('report_year').addEventListener('change', loadReport);
document.addEventListener('DOMContentLoaded', loadReport);
</script>
