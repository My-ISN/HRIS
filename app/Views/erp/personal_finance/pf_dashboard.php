<?php
date_default_timezone_set('Asia/Jakarta');
use App\Models\UsersModel;
use App\Models\SystemModel;

$UsersModel  = new UsersModel();
$SystemModel = new SystemModel();
$session     = \Config\Services::session();
$usession    = $session->get('sup_username');
$xin_system  = erp_company_settings();
$user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$user_name   = $user_info['first_name'] . ' ' . $user_info['last_name'];
$currency    = $xin_system['default_currency'] ?? 'Rp';
?>

<!-- Sub Nav Tabs -->
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item active">
      <a href="<?= site_url('erp/personal-finance'); ?>" class="mb-3 nav-link">
        <span class="sw-icon fas fa-tachometer-alt"></span> Dashboard
        <div class="text-muted small">Ringkasan Keuangan</div>
      </a>
    </li>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/personal-income'); ?>" class="mb-3 nav-link">
        <span class="sw-icon fas fa-arrow-circle-down"></span> Pemasukan
        <div class="text-muted small">Catat Pemasukan</div>
      </a>
    </li>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/personal-expense'); ?>" class="mb-3 nav-link">
        <span class="sw-icon fas fa-arrow-circle-up"></span> Pengeluaran
        <div class="text-muted small">Catat Pengeluaran</div>
      </a>
    </li>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/personal-report'); ?>" class="mb-3 nav-link">
        <span class="sw-icon fas fa-chart-bar"></span> Laporan
        <div class="text-muted small">Analisis Tahunan</div>
      </a>
    </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<div class="container-fluid">

  <!-- Welcome + Month Filter -->
  <div class="row align-items-center mb-3">
    <div class="col-md-6">
      <h5 class="mb-0">👋 Halo, <strong><?= esc($user_name); ?></strong></h5>
      <small class="text-muted">Ringkasan keuangan pribadi bulan ini</small>
    </div>
    <div class="col-md-6 text-right">
      <div class="d-inline-flex align-items-center">
        <label class="mr-2 mb-0 text-muted">Bulan:</label>
        <input type="month" id="filter_month" class="form-control form-control-sm" style="width:180px;" value="<?= date('Y-m'); ?>">
      </div>
    </div>
  </div>

  <!-- Summary Cards -->
  <div class="row" id="summary_cards">
    <div class="col-xl-3 col-md-6">
      <div class="card bg-success text-white mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="mb-1 small opacity-75">Total Pemasukan</p>
              <h4 class="mb-0 font-weight-bold" id="card_income"><?= $currency ?> 0</h4>
            </div>
            <div><i class="feather icon-arrow-down-circle" style="font-size:2rem;opacity:.7;"></i></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card bg-danger text-white mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="mb-1 small opacity-75">Total Pengeluaran</p>
              <h4 class="mb-0 font-weight-bold" id="card_expense"><?= $currency ?> 0</h4>
            </div>
            <div><i class="feather icon-arrow-up-circle" style="font-size:2rem;opacity:.7;"></i></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card bg-primary text-white mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="mb-1 small opacity-75">Saldo Bersih</p>
              <h4 class="mb-0 font-weight-bold" id="card_net"><?= $currency ?> 0</h4>
            </div>
            <div><i class="feather icon-trending-up" style="font-size:2rem;opacity:.7;"></i></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card bg-warning text-white mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="mb-1 small opacity-75">Rasio Pengeluaran</p>
              <h4 class="mb-0 font-weight-bold" id="card_ratio">0%</h4>
              <small class="opacity-75">dari pemasukan</small>
            </div>
            <div><i class="feather icon-pie-chart" style="font-size:2rem;opacity:.7;"></i></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Charts Row -->
  <div class="row">
    <!-- Trend 6 Bulan -->
    <div class="col-md-8">
      <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0"><i class="feather icon-trending-up text-primary mr-1"></i> Tren 6 Bulan Terakhir</h6></div>
        <div class="card-body">
          <canvas id="chart_trend" height="100"></canvas>
        </div>
      </div>
    </div>
    <!-- Pie Pengeluaran per Kategori -->
    <div class="col-md-4">
      <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0"><i class="feather icon-pie-chart text-warning mr-1"></i> Pengeluaran per Kategori</h6></div>
        <div class="card-body">
          <canvas id="chart_expense_pie" height="180"></canvas>
          <div id="legend_expense" class="mt-2" style="font-size:12px;"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Budget vs Realisasi -->
  <div class="row">
    <div class="col-md-12">
      <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h6 class="mb-0"><i class="feather icon-target text-danger mr-1"></i> Budget vs Realisasi Bulan Ini</h6>
          <button class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target=".budget-modal">
            <i class="feather icon-plus"></i> Atur Budget
          </button>
        </div>
        <div class="card-body">
          <div id="budget_container">
            <p class="text-muted text-center py-3">Belum ada budget. Klik "Atur Budget" untuk mulai.</p>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- Modal: Atur Budget -->
<div class="modal fade budget-modal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Atur Budget Bulanan</h5>
        <button type="button" class="close" data-dismiss="modal"><span>×</span></button>
      </div>
      <?php echo form_open('erp/personal-finance/set-budget', ['id' => 'form_budget']); ?>
      <input type="hidden" name="type" value="add_record">
      <div class="modal-body">
        <div class="form-group">
          <label>Bulan <span class="text-danger">*</span></label>
          <input type="month" name="month" class="form-control" value="<?= date('Y-m'); ?>">
        </div>
        <div class="form-group">
          <label>Kategori <span class="text-danger">*</span></label>
          <select name="category" class="form-control" data-plugin="select_hrm">
            <option value="">— Pilih Kategori —</option>
            <option>Kebutuhan Pokok</option>
            <option>Transportasi</option>
            <option>Kesehatan</option>
            <option>Hiburan</option>
            <option>Pendidikan</option>
            <option>Cicilan/Utang</option>
            <option>Belanja</option>
            <option>Makan & Minum</option>
            <option>Lainnya</option>
          </select>
        </div>
        <div class="form-group">
          <label>Limit Budget <span class="text-danger">*</span></label>
          <div class="input-group">
            <div class="input-group-prepend"><span class="input-group-text"><?= $currency ?></span></div>
            <input type="text" name="amount" id="budget_amount_display" class="form-control" placeholder="0">
            <input type="hidden" name="amount" id="budget_amount">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="feather icon-save mr-1"></i> Simpan Budget</button>
      </div>
      <?php echo form_close(); ?>
    </div>
  </div>
</div>

<!-- Delete Modal (generic) -->
<div class="modal fade delete-modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title text-danger"><i class="feather icon-trash-2 mr-1"></i>Hapus Data?</h5>
        <button type="button" class="close" data-dismiss="modal"><span>×</span></button>
      </div>
      <div class="modal-body"><p>Tindakan ini tidak dapat dibatalkan.</p></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="confirm_delete">Ya, Hapus</button>
      </div>
    </div>
  </div>
</div>

<input type="hidden" id="csrf_token_pf" value="<?= csrf_hash(); ?>">

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
const PF_CURRENCY = '<?= $currency ?>';
const PF_USER_ID  = '<?= $user_info['user_id'] ?>';

function formatRp(num) {
  return PF_CURRENCY + ' ' + Math.round(num).toLocaleString('id-ID');
}

let chartTrend = null;
let chartPie   = null;

function loadDashboard() {
  const month = document.getElementById('filter_month').value;
  fetch('<?= site_url('erp/personal-finance/dashboard-data'); ?>?month=' + month)
    .then(r => r.json())
    .then(data => {
      // Cards
      document.getElementById('card_income').innerText  = formatRp(data.total_income);
      document.getElementById('card_expense').innerText = formatRp(data.total_expense);
      document.getElementById('card_net').innerText     = formatRp(data.net_balance);
      const ratio = data.total_income > 0 ? Math.round((data.total_expense / data.total_income) * 100) : 0;
      document.getElementById('card_ratio').innerText   = ratio + '%';

      // Trend Chart
      const labels  = data.trend.map(t => t.month);
      const incomes  = data.trend.map(t => t.income);
      const expenses = data.trend.map(t => t.expense);

      if (chartTrend) chartTrend.destroy();
      chartTrend = new Chart(document.getElementById('chart_trend'), {
        type: 'bar',
        data: {
          labels,
          datasets: [
            { label: 'Pemasukan', data: incomes,  backgroundColor: 'rgba(76,175,80,0.7)', borderRadius: 4 },
            { label: 'Pengeluaran', data: expenses, backgroundColor: 'rgba(244,67,54,0.7)', borderRadius: 4 },
          ]
        },
        options: {
          responsive: true,
          plugins: { legend: { position: 'top' } },
          scales: { y: { ticks: { callback: v => PF_CURRENCY + ' ' + v.toLocaleString('id-ID') } } }
        }
      });

      // Pie Chart
      const cats   = data.expense_by_cat.map(c => c.category);
      const totals = data.expense_by_cat.map(c => parseFloat(c.total));
      const colors = ['#F44336','#E91E63','#9C27B0','#3F51B5','#2196F3','#009688','#FF9800','#795548','#607D8B'];

      if (chartPie) chartPie.destroy();
      if (cats.length > 0) {
        chartPie = new Chart(document.getElementById('chart_expense_pie'), {
          type: 'doughnut',
          data: { labels: cats, datasets: [{ data: totals, backgroundColor: colors }] },
          options: { responsive: true, plugins: { legend: { display: false } } }
        });
        let leg = cats.map((c, i) => `<span style="color:${colors[i]};margin-right:6px;">●</span>${c}`).join('<br>');
        document.getElementById('legend_expense').innerHTML = leg;
      }

      // Budget
      renderBudget(data.budget_summary);
    });
}

function renderBudget(budgets) {
  const el = document.getElementById('budget_container');
  if (!budgets || budgets.length === 0) {
    el.innerHTML = '<p class="text-muted text-center py-3">Belum ada budget. Klik "Atur Budget" untuk mulai.</p>';
    return;
  }
  let html = budgets.map(b => {
    const pct   = Math.min(b.percent, 100);
    const color = pct >= 90 ? 'danger' : pct >= 70 ? 'warning' : 'success';
    return `<div class="mb-3">
      <div class="d-flex justify-content-between mb-1">
        <strong>${b.category}</strong>
        <span class="text-${color}">${formatRp(b.used)} / ${formatRp(b.limit)} (${b.percent}%)</span>
      </div>
      <div class="progress" style="height:10px;">
        <div class="progress-bar bg-${color}" style="width:${pct}%;"></div>
      </div>
    </div>`;
  }).join('');
  el.innerHTML = html;
}

document.getElementById('filter_month').addEventListener('change', loadDashboard);

// Budget form submit
document.getElementById('form_budget').addEventListener('submit', function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  fd.set('csrf_token', document.getElementById('csrf_token_pf').value);
  fetch('<?= site_url('erp/personal-finance/set-budget'); ?>', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if (data.result) { toastr.success(data.result); $('.budget-modal').modal('hide'); loadDashboard(); }
      else { toastr.error(data.error); }
      document.getElementById('csrf_token_pf').value = data.csrf_hash;
    });
});

// Number format budget input
document.getElementById('budget_amount_display').addEventListener('input', function() {
  let v = this.value.replace(/\D/g, '');
  this.value = v.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  document.getElementById('budget_amount').value = v;
});

$(document).ready(function() {
  $('[data-plugin="select_hrm"]').select2({ width: '100%' });
  loadDashboard();
});
</script>
