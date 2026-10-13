<?php

use CodeIgniter\I18n\Time;

use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;
use App\Models\LeaveModel;
use App\Models\TicketsModel;
use App\Models\ProjectsModel;
use App\Models\MembershipModel;
use App\Models\TransactionsModel;
use App\Models\CompanymembershipModel;

/**
 * Fungsi-fungsi untuk perhitungan bulanan
 */

/**
 * Mengambil total deposit (income) untuk bulan berjalan.
 */
function monthly_deposit($company_id)
{
  $db = \Config\Database::connect();
  $start_of_month = date('Y-m-01');
  $end_of_month   = date('Y-m-t');

  $row = $db->query(
    "SELECT COALESCE(SUM(t.amount - COALESCE(r.biaya_kirim, 0)), 0) as total_amount
     FROM ci_finance_transactions t
     LEFT JOIN ci_rentals r ON t.reference = r.invoice_number
     WHERE t.company_id = ?
       AND t.transaction_type = 'income'
       AND t.transaction_date >= ?
       AND t.transaction_date <= ?",
    [$company_id, $start_of_month, $end_of_month]
  )->getRow();

  return $row ? (float)$row->total_amount : 0;
}

/**
 * Mengambil total expense (pengeluaran) untuk bulan berjalan.
 */
function monthly_expense($company_id)
{
  $TransactionsModel = new TransactionsModel();
  $start_of_month = date('Y-m-01');
  $end_of_month   = date('Y-m-t');

  $data = $TransactionsModel->where('company_id', $company_id)
    ->where('transaction_type', 'expense')
    ->where('transaction_date >=', $start_of_month)
    ->where('transaction_date <=', $end_of_month)
    ->selectSum('amount', 'total_amount')
    ->first();

  return isset($data['total_amount']) ? (float)$data['total_amount'] : 0;
}

/**
 * Menghitung keuntungan bersih bulanan = deposit bulanan - expense bulanan.
 */
function monthly_net_income($company_id)
{
  return monthly_deposit($company_id) - monthly_expense($company_id);
}

// Inisialisasi model-model
$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$LeaveModel = new LeaveModel();
$TicketsModel = new TicketsModel();
$ProjectsModel = new ProjectsModel();
$MembershipModel = new MembershipModel();
$TransactionsModel = new TransactionsModel();
$ConstantsModel = new ConstantsModel();
$CompanymembershipModel = new CompanymembershipModel();

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$request    = \Config\Services::request();
$xin_system = erp_company_settings();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = user_company_info();

$total_staff    = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->countAllResults();
$total_projects = $ProjectsModel->where('company_id', $company_id)->countAllResults();
$total_tickets  = $TicketsModel->where('company_id', $company_id)->countAllResults();
$open           = $TicketsModel->where('company_id', $company_id)->where('ticket_status', 1)->countAllResults();
$closed         = $TicketsModel->where('company_id', $company_id)->where('ticket_status', 2)->countAllResults();

// Offers status summary queries
$OffersModel = new \App\Models\OffersModel();
$offer_draft = $OffersModel->where('company_id', $company_id)->where('status', 0)->countAllResults();
$offer_sent = $OffersModel->where('company_id', $company_id)->where('status', 1)->countAllResults();
$offer_waiting = $OffersModel->where('company_id', $company_id)->where('status', 2)->countAllResults();
$offer_followup = $OffersModel->where('company_id', $company_id)->where('status', 3)->countAllResults();
$offer_negotiation = $OffersModel->where('company_id', $company_id)->where('status', 4)->countAllResults();
$offer_revision = $OffersModel->where('company_id', $company_id)->where('status', 5)->countAllResults();
$offer_deal = $OffersModel->where('company_id', $company_id)->where('status', 6)->countAllResults();
$offer_nodeal = $OffersModel->where('company_id', $company_id)->where('status', 7)->countAllResults();
$offer_expired = $OffersModel->where('company_id', $company_id)->where('status', 8)->countAllResults();
$offer_total = $OffersModel->where('company_id', $company_id)->countAllResults();

// Zakat Penghasilan (menggunakan method di TransactionsModel)
$zakat_penghasilan = $TransactionsModel->getTotalZakat($company_id);

// Mengambil nilai bulanan dari transaksi
$monthlyDeposit    = monthly_deposit($company_id);
$monthlyExpense    = monthly_expense($company_id);
$monthlyNetIncome  = monthly_net_income($company_id);

// membership
$company_membership         = $CompanymembershipModel->where('company_id', $usession['sup_user_id'])->first();
// [13 Okt 2026] Data langganan bisa tidak ada (akun tanpa baris membership) — dulu ini
// membuat dashboard error 500; sekarang dibiarkan kosong dengan aman.
$subs_plan                  = empty($company_membership['membership_id'] ?? null)
                                ? null
                                : $MembershipModel->where('membership_id', $company_membership['membership_id'])->first();
$current_time               = Time::now('Asia/Karachi');
$company_membership_details = company_membership_details();
if (($company_membership_details['diff_days'] ?? 99999) < 8) {
  $alert_bg = 'alert-danger';
} else {
  $alert_bg = 'alert-warning';
}

$currency = $xin_system['default_currency'] ?? 'IDR';

/// --- [START] GRAPH CALCULATIONS (MONTHLY THIS YEAR) ---
$chart_months = [];
$chart_profit = [];
$chart_expense = []; 
$year_total_profit = 0;
$year_total_expense = 0; 
$current_year = date('Y');

$db_cat = \Config\Database::connect();

// Loop through Jan to Dec
for ($i = 1; $i <= 12; $i++) {
    $timestamp = mktime(0, 0, 0, $i, 1, $current_year);
    $month_start = date("Y-m-01", $timestamp);
    $month_end   = date("Y-m-t", $timestamp);
    
    // 1. Get Monthly Income (excluding shipping cost)
    $inc_query = $db_cat->query(
        "SELECT COALESCE(SUM(t.amount - COALESCE(r.biaya_kirim, 0)), 0) as total
         FROM ci_finance_transactions t
         LEFT JOIN ci_rentals r ON t.reference = r.invoice_number
         WHERE t.company_id = ?
           AND t.transaction_type = 'income'
           AND t.transaction_date >= ?
           AND t.transaction_date <= ?",
        [$company_id, $month_start, $month_end]
    )->getRowArray();
    $income = $inc_query['total'] ?? 0;

    // 2. Get Monthly Expense
    $exp_query = $TransactionsModel->where('company_id', $company_id)
        ->where('transaction_type', 'expense')
        ->where('transaction_date >=', $month_start)
        ->where('transaction_date <=', $month_end)
        ->selectSum('amount', 'total')->first();
    $expense = $exp_query['total'] ?? 0;

    // 3. Calculate Net
    $net = $income - $expense;
    
    // Store Data
    $chart_months[] = date("M", $timestamp);
    $chart_profit[] = $net;
    $chart_expense[] = $expense; 
    
    $year_total_profit += $net;
    $year_total_expense += $expense; 
}

/// --- [START] YEARLY CHART CALCULATIONS (LAST 5 YEARS) ---
$chart_years_label = [];
$chart_yearly_net = [];
$start_year_loop = $current_year - 4; // 5 years back

for ($y = $start_year_loop; $y <= $current_year; $y++) {
    $y_start = $y . '-01-01';
    $y_end = $y . '-12-31';
    
    // Yearly Income (excluding shipping cost)
    $y_inc = $db_cat->query(
        "SELECT COALESCE(SUM(t.amount - COALESCE(r.biaya_kirim, 0)), 0) as total
         FROM ci_finance_transactions t
         LEFT JOIN ci_rentals r ON t.reference = r.invoice_number
         WHERE t.company_id = ?
           AND t.transaction_type = 'income'
           AND t.transaction_date >= ?
           AND t.transaction_date <= ?",
        [$company_id, $y_start, $y_end]
    )->getRowArray();
    
    // Yearly Expense
    $y_exp = $TransactionsModel->where('company_id', $company_id)
        ->where('transaction_type', 'expense')
        ->where('transaction_date >=', $y_start)
        ->where('transaction_date <=', $y_end)
        ->selectSum('amount', 'total')->first();
        
    $y_net = ($y_inc['total'] ?? 0) - ($y_exp['total'] ?? 0);
    
    $chart_years_label[] = (string)$y;
    $chart_yearly_net[] = $y_net;
}
// --- [END] GRAPH CALCULATIONS ---

// --- [START] INCOME BY CATEGORY ---

// Ambil semua kategori income milik company ini + total bulanan & tahunan (excluding shipping cost)
$income_categories = $db_cat->query(
    "SELECT c.constants_id, c.category_name,
            COALESCE(SUM(CASE WHEN t.transaction_date >= ? AND t.transaction_date <= ? THEN (t.amount - COALESCE(r.biaya_kirim, 0)) ELSE 0 END), 0) as monthly_total,
            COALESCE(SUM(CASE WHEN YEAR(t.transaction_date) = ? THEN (t.amount - COALESCE(r.biaya_kirim, 0)) ELSE 0 END), 0) as yearly_total
     FROM ci_erp_constants c
     LEFT JOIN ci_finance_transactions t
        ON t.entity_category_id = c.constants_id
       AND t.company_id = ?
       AND t.transaction_type = 'income'
     LEFT JOIN ci_rentals r
        ON t.reference = r.invoice_number
     WHERE c.company_id = ? AND c.type = 'income_type'
     GROUP BY c.constants_id, c.category_name
     ORDER BY monthly_total DESC",
    [date('Y-m-01'), date('Y-m-t'), date('Y'), $company_id, $company_id]
)->getResultArray();

// Data chart per kategori per bulan (12 bulan tahun ini) (excluding shipping cost)
$cat_chart_series = [];
$cat_colors       = ['#4680ff','#f4c542','#2dce89','#fb6340','#a855f7','#06b6d4','#f97316'];
foreach ($income_categories as $idx => $cat) {
    $monthly_data = [];
    for ($i = 1; $i <= 12; $i++) {
        $ts  = mktime(0, 0, 0, $i, 1, $current_year);
        $ms  = date('Y-m-01', $ts);
        $me  = date('Y-m-t', $ts);
        $row = $db_cat->query(
            "SELECT COALESCE(SUM(t.amount - COALESCE(r.biaya_kirim, 0)), 0) as total FROM ci_finance_transactions t
             LEFT JOIN ci_rentals r ON t.reference = r.invoice_number
             WHERE t.company_id = ? AND t.transaction_type = 'income'
             AND t.entity_category_id = ? AND t.transaction_date >= ? AND t.transaction_date <= ?",
            [$company_id, $cat['constants_id'], $ms, $me]
        )->getRow();
        $monthly_data[] = (float)($row->total ?? 0);
    }
    $cat_chart_series[] = [
        'name'  => $cat['category_name'],
        'data'  => $monthly_data,
        'color' => $cat_colors[$idx % count($cat_colors)],
    ];
}
// --- [END] INCOME BY CATEGORY ---
?>

<script>
// Hide amounts instantly before render to prevent flash
(function() {
    if (localStorage.getItem('moneyHidden') === 'true') {
        var style = document.createElement('style');
        style.id = 'money-hide-style';
        style.textContent = '.toggle-money { opacity: 0 !important; }';
        document.head.appendChild(style);
    }
})();
</script>
<div class="row mb-2">
  <div class="col-12 text-right text-md-right">
    <button id="toggleMoneyBtn"
      title="<?= lang('Dashboard.dashboard_show_hide_amount'); ?>"
      style="width:32px;height:32px;padding:0;border-radius:50%;border:1.5px solid #dee2e6;background:transparent;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;transition:all .2s;color:#6c757d"
      onmouseover="this.style.background='#f8f9fa';this.style.borderColor='#adb5bd'"
      onmouseout="this.style.background='transparent';this.style.borderColor='#dee2e6'">
      <i class="fas fa-eye-slash" style="font-size:13px"></i>
    </button>
  </div>
</div>

<?= view('erp/dashboard/widget_unified_approval_hub') ?>

<!-- ═══════════════════════════════════════════════════════ -->
<!-- PROGRESS TASK PER DEPARTMENT (MINIMALIS, TAB PER DEPARTMENT) -->
<!-- ═══════════════════════════════════════════════════════ -->
<?php
  $dashTasksModel = new \App\Models\TasksModel();
  $dashDeptModel  = new \App\Models\DepartmentModel();
  $dashProjModel  = new \App\Models\ProjectssModel();

  $dash_departments = $dashDeptModel->where('company_id', $company_id)->orderBy('department_id', 'ASC')->findAll();

  // Semua task company ini
  $dash_all_tasks = $dashTasksModel->where('company_id', $company_id)->findAll();

  // Map project_id -> department_id
  $dash_all_projects = $dashProjModel->where('company_id', $company_id)->findAll();
  $dash_proj_dept_map = [];
  foreach ($dash_all_projects as $dp) {
    $dash_proj_dept_map[$dp['project_id']] = $dp['department_id'];
  }

  // Hitung total & selesai per department + simpan daftar task-nya (buat detail hide/show)
  $dash_dept_stats = [];
  foreach ($dash_departments as $dd) {
    $dash_dept_stats[$dd['department_id']] = [
      'name'  => $dd['department_name'],
      'total' => 0,
      'done'  => 0,
      'tasks' => [],
    ];
  }
  $dash_no_dept_stats = ['name' => 'Tanpa Department', 'total' => 0, 'done' => 0, 'tasks' => []];

  foreach ($dash_all_tasks as $dt) {
    $dtdid    = $dash_proj_dept_map[$dt['project_id']] ?? 0;
    $dtProg   = (int) ($dt['task_progress'] ?? 0);
    $isDone   = ($dtProg >= 100) || ((string) $dt['task_status'] === '2');
    $dtColor  = $dtProg <= 20 ? '#ef4444' : ($dtProg <= 50 ? '#f59e0b' : ($dtProg <= 75 ? '#0ea5e9' : '#10b981'));
    $dtEntry  = ['task_id' => $dt['task_id'], 'task_name' => $dt['task_name'], 'progress' => $dtProg, 'color' => $dtColor, 'done' => $isDone];

    if ($dtdid && isset($dash_dept_stats[$dtdid])) {
      $dash_dept_stats[$dtdid]['total']++;
      $dash_dept_stats[$dtdid]['tasks'][] = $dtEntry;
      if ($isDone) $dash_dept_stats[$dtdid]['done']++;
    } else {
      $dash_no_dept_stats['total']++;
      $dash_no_dept_stats['tasks'][] = $dtEntry;
      if ($isDone) $dash_no_dept_stats['done']++;
    }
  }
  // Buang department yang nggak punya task sama sekali
  $dash_dept_stats = array_filter($dash_dept_stats, fn($s) => $s['total'] > 0);
  if ($dash_no_dept_stats['total'] > 0) {
    $dash_dept_stats['no_dept'] = $dash_no_dept_stats;
  }
?>
<?php if (!empty($dash_dept_stats)): ?>
<div class="row mb-3">
  <div class="col-12">
    <div class="card border-0 shadow-sm" style="border-radius:12px;">
      <div class="card-body p-3">
        <div style="font-size:11px;font-weight:700;color:#64748b;letter-spacing:1px;margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;">
          <span>📋 PROGRESS TASK PER DEPARTMENT</span>
          <a href="<?= site_url('erp/tasks-grid') ?>" style="font-size:11px;font-weight:600;color:#4680ff;">Lihat Semua Task <i class="feather icon-arrow-right"></i></a>
        </div>
        <ul class="nav nav-pills mb-3" id="dashDeptTaskTabs" role="tablist" style="gap:6px;flex-wrap:wrap;">
          <?php $dash_first = true; foreach ($dash_dept_stats as $dkey => $ds):
            $dash_pct   = $ds['total'] > 0 ? round(($ds['done'] / $ds['total']) * 100) : 0;
            $dash_tabid = 'dash-dept-' . preg_replace('/[^a-zA-Z0-9]/', '', (string) $dkey);
          ?>
          <li class="nav-item">
            <a class="nav-link <?= $dash_first ? 'active' : '' ?>" style="border-radius:20px;padding:5px 14px;font-size:12.5px;font-weight:600;" data-toggle="pill" href="#<?= $dash_tabid ?>" role="tab">
              <?= esc($ds['name']) ?> <span style="opacity:.7;">(<?= $dash_pct ?>%)</span>
            </a>
          </li>
          <?php $dash_first = false; endforeach; ?>
        </ul>
        <div class="tab-content">
          <?php $dash_first = true; foreach ($dash_dept_stats as $dkey => $ds):
            $dash_pct   = $ds['total'] > 0 ? round(($ds['done'] / $ds['total']) * 100) : 0;
            $dash_color = $dash_pct >= 80 ? '#10b981' : ($dash_pct >= 40 ? '#f59e0b' : '#ef4444');
            $dash_tabid = 'dash-dept-' . preg_replace('/[^a-zA-Z0-9]/', '', (string) $dkey);
          ?>
          <div class="tab-pane fade <?= $dash_first ? 'show active' : '' ?>" id="<?= $dash_tabid ?>" role="tabpanel">
            <div class="d-flex justify-content-between align-items-baseline mb-1">
              <span style="font-size:13px;color:#334155;font-weight:600;"><?= $ds['done'] ?> / <?= $ds['total'] ?> task selesai</span>
              <span style="font-size:16px;font-weight:800;color:<?= $dash_color ?>;"><?= $dash_pct ?>%</span>
            </div>
            <div class="progress" style="height:8px;border-radius:99px;background:#e2e8f0;">
              <div class="progress-bar" style="width:<?= $dash_pct ?>%;background:<?= $dash_color ?>;border-radius:99px;"></div>
            </div>

            <?php $dash_undone_tasks = array_values(array_filter($ds['tasks'], fn($t) => !$t['done'])); ?>
            <?php if (!empty($dash_undone_tasks)): ?>
            <button type="button" class="btn btn-sm p-0 mt-2 dash-detail-toggle" data-toggle="collapse" data-target="#detail-<?= $dash_tabid ?>" aria-expanded="false" style="font-size:11.5px;font-weight:600;color:#4680ff;background:none;border:none;">
              <i class="feather icon-chevron-down"></i> Lihat Detail Task (<?= count($dash_undone_tasks) ?>)
            </button>
            <div class="collapse mt-2" id="detail-<?= $dash_tabid ?>">
              <div class="dash-task-list" data-pagesize="5" data-page="1">
                <?php foreach ($dash_undone_tasks as $dt): ?>
                <a href="<?= site_url('erp/task-detail/' . uencode($dt['task_id'])) ?>" class="dash-task-item d-block text-decoration-none" style="padding:7px 8px;border-bottom:1px solid #f1f5f9;">
                  <div class="d-flex justify-content-between align-items-center" style="gap:8px;">
                    <span style="font-size:12.5px;color:#334155;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($dt['task_name']) ?></span>
                    <span style="font-size:11px;font-weight:700;color:<?= $dt['color'] ?>;white-space:nowrap;"><?= $dt['progress'] ?>%</span>
                  </div>
                  <div class="progress" style="height:5px;border-radius:99px;background:#e2e8f0;margin-top:3px;">
                    <div class="progress-bar" style="width:<?= $dt['progress'] ?>%;background:<?= $dt['color'] ?>;border-radius:99px;"></div>
                  </div>
                </a>
                <?php endforeach; ?>
              </div>
              <div class="dash-task-pagination d-flex justify-content-between align-items-center mt-2" style="font-size:11.5px;">
                <button type="button" class="btn btn-sm btn-light-primary dash-page-prev" style="padding:2px 10px;font-size:11.5px;">&laquo; Prev</button>
                <span class="dash-page-info text-muted"></span>
                <button type="button" class="btn btn-sm btn-light-primary dash-page-next" style="padding:2px 10px;font-size:11.5px;">Next &raquo;</button>
              </div>
            </div>
            <?php endif; ?>
          </div>
          <?php $dash_first = false; endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  function paginateList(container) {
    var pageSize = parseInt(container.getAttribute('data-pagesize'), 10) || 5;
    var page     = parseInt(container.getAttribute('data-page'), 10) || 1;
    var items    = container.querySelectorAll('.dash-task-item');
    var total    = items.length;
    var pages    = Math.max(1, Math.ceil(total / pageSize));
    if (page > pages) { page = pages; container.setAttribute('data-page', page); }

    items.forEach(function (item, idx) {
      var start = (page - 1) * pageSize;
      var end   = start + pageSize;
      item.style.display = (idx >= start && idx < end) ? '' : 'none';
    });

    var wrap = container.closest('.collapse');
    if (!wrap) return;
    var pag = wrap.querySelector('.dash-task-pagination');
    if (!pag) return;
    var info = pag.querySelector('.dash-page-info');
    var prev = pag.querySelector('.dash-page-prev');
    var next = pag.querySelector('.dash-page-next');
    if (info) info.textContent = 'Halaman ' + page + ' / ' + pages + ' (' + total + ' task)';
    if (prev) prev.disabled = (page <= 1);
    if (next) next.disabled = (page >= pages);
    if (pag.style) pag.style.display = pages <= 1 ? 'none' : '';
  }

  function initDashTaskLists(scope) {
    (scope || document).querySelectorAll('.dash-task-list').forEach(paginateList);
  }

  document.addEventListener('DOMContentLoaded', function () {
    initDashTaskLists(document);

    document.querySelectorAll('.dash-task-pagination').forEach(function (pag) {
      var collapseEl = pag.closest('.collapse');
      var list = collapseEl ? collapseEl.querySelector('.dash-task-list') : null;
      if (!list) return;

      var prev = pag.querySelector('.dash-page-prev');
      var next = pag.querySelector('.dash-page-next');
      if (prev) prev.addEventListener('click', function () {
        var page = (parseInt(list.getAttribute('data-page'), 10) || 1) - 1;
        list.setAttribute('data-page', Math.max(1, page));
        paginateList(list);
      });
      if (next) next.addEventListener('click', function () {
        var page = (parseInt(list.getAttribute('data-page'), 10) || 1) + 1;
        list.setAttribute('data-page', page);
        paginateList(list);
      });
    });

    // re-run once a detail section is actually expanded, in case it rendered while hidden
    document.querySelectorAll('.dash-detail-toggle').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var icon = btn.querySelector('i');
        setTimeout(function () {
          if (icon) icon.className = btn.getAttribute('aria-expanded') === 'true' ? 'feather icon-chevron-up' : 'feather icon-chevron-down';
          initDashTaskLists(document);
        }, 50);
      });
    });
  });
})();
</script>
<?php endif; ?>

<div class="row mb-1">
  <!-- Net Profit (Monthly) -->
  <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
    <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
      <div class="card-body py-3 px-3">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
              <?= lang('Dashboard.dashboard_net_profit_monthly'); ?>
            </div>
            <h4 class="mb-0 font-weight-bold toggle-money" style="font-size: 1.15rem; color: #1e293b;" data-original="<?= number_to_currency($monthlyNetIncome, $currency, null, 0); ?>">
              <?= number_to_currency($monthlyNetIncome, $currency, null, 0); ?>
            </h4>
          </div>
          <div style="width: 38px; height: 38px; border-radius: 8px; background: #f8fafc; border: 1px solid #edf2f7; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 16px;">
            <i class="feather icon-trending-up"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Net Profit (Yearly) -->
  <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
    <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
      <div class="card-body py-3 px-3">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
              <?= lang('Dashboard.dashboard_net_profit_yearly'); ?>
            </div>
            <h4 class="mb-0 font-weight-bold toggle-money" style="font-size: 1.15rem; color: #1e293b;" data-original="<?= number_to_currency($year_total_profit, $currency, null, 0); ?>">
              <?= number_to_currency($year_total_profit, $currency, null, 0); ?>
            </h4>
          </div>
          <div style="width: 38px; height: 38px; border-radius: 8px; background: #f8fafc; border: 1px solid #edf2f7; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 16px;">
            <i class="feather icon-award"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Total Expense (Monthly) -->
  <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
    <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
      <div class="card-body py-3 px-3">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
              <?= lang('Finance.xin_total_expense'); ?> (Monthly)
            </div>
            <h4 class="mb-0 font-weight-bold toggle-money" style="font-size: 1.15rem; color: #1e293b;" data-original="<?= number_to_currency($monthlyExpense, $currency, null, 0); ?>">
              <?= number_to_currency($monthlyExpense, $currency, null, 0); ?>
            </h4>
          </div>
          <div style="width: 38px; height: 38px; border-radius: 8px; background: #f8fafc; border: 1px solid #edf2f7; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 16px;">
            <i class="feather icon-file-text"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Total Deposit (Monthly) -->
  <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
    <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
      <div class="card-body py-3 px-3">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
              <?= lang('Dashboard.xin_total_deposit'); ?> (Monthly)
            </div>
            <h4 class="mb-0 font-weight-bold toggle-money" style="font-size: 1.15rem; color: #1e293b;" data-original="<?= number_to_currency($monthlyDeposit, $currency, null, 0); ?>">
              <?= number_to_currency($monthlyDeposit, $currency, null, 0); ?>
            </h4>
          </div>
          <div style="width: 38px; height: 38px; border-radius: 8px; background: #f8fafc; border: 1px solid #edf2f7; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 16px;">
            <i class="feather icon-download"></i>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
// ── Target Bulanan Calculation for Home Dashboard ──────────────────────
$db_dash_target = \Config\Database::connect();
$dash_month = date('Y-m');
$dash_start = date('Y-m-01 00:00:00');
$dash_end   = date('Y-m-t 23:59:59');

$dash_tg_row = $db_dash_target->table('ci_monthly_targets')
    ->where('company_id', $company_id)
    ->where('target_month', $dash_month)
    ->get()->getRowArray();

// Ambil target kurir dari indikator menu bonus jika ada
$ind_kurir_company = $db_dash_target->table('ci_bonus_indicators')
    ->where('company_id', $company_id)
    ->where('source_type', 'kurir_delivery')
    ->where('is_active', 1)
    ->get()->getRowArray();

$dash_tg_kurir = ($ind_kurir_company && !empty($ind_kurir_company['target_value'])) 
    ? (int)$ind_kurir_company['target_value'] 
    : ($dash_tg_row ? (int)$dash_tg_row['target_kurir'] : 40);
$dash_tg_admin = $dash_tg_row ? (int)$dash_tg_row['target_admin'] : 2;

// Actual Kurir Deliveries this month
$dash_act_kurir = $db_dash_target->table('ci_rentals')
    ->where('kurir_id IS NOT NULL')
    ->where('kurir_id >', 0)
    ->where('created_at >=', $dash_start)
    ->where('created_at <=', $dash_end)
    ->countAllResults();

// Actual Admin/CRM New Clients this month
$dash_act_admin = $db_dash_target->table('ci_rentals')
    ->where('created_at >=', $dash_start)
    ->where('created_at <=', $dash_end)
    ->countAllResults();

$dash_pct_kurir = $dash_tg_kurir > 0 ? min(100, round(($dash_act_kurir / $dash_tg_kurir) * 100)) : 0;
$dash_pct_admin = $dash_tg_admin > 0 ? min(100, round(($dash_act_admin / $dash_tg_admin) * 100)) : 0;
?>

<!-- ═══════════════════════════════════════════════════════ -->
<!-- TARGET BULANAN (MONTHLY TARGETS WIDGET)                 -->
<!-- ═══════════════════════════════════════════════════════ -->
<div class="row mb-3">
  <div class="col-12">
    <div style="font-size:11px;font-weight:700;color:#64748b;letter-spacing:1px;margin-bottom:6px;display:flex;justify-content:space-between;align-items:center;">
      <span>🎯 TARGET BULANAN — <?= strtoupper(date('F Y')) ?></span>
      <a href="<?= site_url('erp/bonus-list') ?>" class="text-primary" style="font-size:11px;font-weight:600;">
        Lihat Rincian & Edit Target <i class="feather icon-arrow-right"></i>
      </a>
    </div>
    <div class="card border-0 shadow-sm" style="border-radius: 12px; background: #fff;">
      <div class="card-body p-4">
        <div class="row">
          <!-- Kurir Target -->
          <div class="col-md-6 mb-3 mb-md-0 border-right">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <div>
                <span class="badge badge-light-primary px-2 py-1 font-weight-bold" style="font-size:11px;">
                  <i class="feather icon-truck mr-1"></i> Target Kurir (Pengiriman)
                </span>
              </div>
              <span class="font-weight-bold <?= $dash_pct_kurir >= 100 ? 'text-success' : 'text-primary' ?>" style="font-size: 14px;">
                <?= $dash_act_kurir ?> / <?= $dash_tg_kurir ?> <small class="text-muted">(<?= $dash_pct_kurir ?>%)</small>
              </span>
            </div>
            <div class="progress" style="height: 10px; border-radius: 6px; background: #e2e8f0;">
              <div class="progress-bar <?= $dash_pct_kurir >= 100 ? 'bg-success' : 'bg-primary' ?>" role="progressbar" 
                   style="width: <?= $dash_pct_kurir ?>%; border-radius: 6px; transition: width .6s ease;" 
                   aria-valuenow="<?= $dash_pct_kurir ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <small class="text-muted mt-2 d-block" style="font-size: 11px;">
              <i class="feather icon-info mr-1"></i>
              <?= $dash_pct_kurir >= 100 ? '🎉 Target pengiriman bulan ini telah tercapai!' : 'Baru selesai <strong>' . $dash_act_kurir . '</strong> pengiriman dari target ' . $dash_tg_kurir . ' bulan ini.' ?>
            </small>
          </div>

          <!-- Admin Target -->
          <div class="col-md-6">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <div>
                <span class="badge badge-light-success px-2 py-1 font-weight-bold" style="font-size:11px;">
                  <i class="feather icon-users mr-1"></i> Target Admin (Client Baru CRM)
                </span>
              </div>
              <span class="font-weight-bold <?= $dash_pct_admin >= 100 ? 'text-success' : 'text-info' ?>" style="font-size: 14px;">
                <?= $dash_act_admin ?> / <?= $dash_tg_admin ?> <small class="text-muted">(<?= $dash_pct_admin ?>%)</small>
              </span>
            </div>
            <div class="progress" style="height: 10px; border-radius: 6px; background: #e2e8f0;">
              <div class="progress-bar <?= $dash_pct_admin >= 100 ? 'bg-success' : 'bg-info' ?>" role="progressbar" 
                   style="width: <?= $dash_pct_admin ?>%; border-radius: 6px; transition: width .6s ease;" 
                   aria-valuenow="<?= $dash_pct_admin ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <small class="text-muted mt-2 d-block" style="font-size: 11px;">
              <i class="feather icon-info mr-1"></i>
              <?= $dash_pct_admin >= 100 ? '🎉 Target client baru bulan ini telah tercapai!' : 'Baru selesai <strong>' . $dash_act_admin . '</strong> client baru dari target ' . $dash_tg_admin . ' bulan ini.' ?>
            </small>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════ -->
<!-- OFFERS STATUS SUMMARY                                   -->
<!-- ═══════════════════════════════════════════════════════ -->
<div class="row mb-1">
  <div class="col-12">
    <div style="font-size:11px;font-weight:700;color:#64748b;letter-spacing:1px;margin-bottom:6px;">
      💼 RINGKASAN PENAWARAN (OFFERS SUMMARY)
    </div>
  </div>
  <div class="col-md-12 mb-3">
    <div class="card border-0 shadow-sm" style="border-radius: 12px; background: #fff;">
      <div class="card-body py-3">
        <div class="row align-items-center text-center">
          <div class="col-sm-3 border-right">
            <h6 class="text-muted mb-1" style="font-size: 11px;">Total Penawaran</h6>
            <h3 class="mb-0 font-weight-bold text-primary"><a href="<?= site_url('erp/offers'); ?>"><?= $offer_total; ?></a></h3>
          </div>
          <div class="col-sm-3 border-right">
            <h6 class="text-muted mb-1" style="font-size: 11px;">Deal (Sukses)</h6>
            <h3 class="mb-0 font-weight-bold text-success"><a href="<?= site_url('erp/offers?status=6'); ?>"><?= $offer_deal; ?></a></h3>
          </div>
          <div class="col-sm-3 border-right">
            <h6 class="text-muted mb-1" style="font-size: 11px;">Aktif (Sent & Nego)</h6>
            <h3 class="mb-0 font-weight-bold text-warning"><a href="<?= site_url('erp/offers'); ?>"><?= $offer_sent + $offer_waiting + $offer_followup + $offer_negotiation; ?></a></h3>
          </div>
          <div class="col-sm-3">
            <h6 class="text-muted mb-1" style="font-size: 11px;">Expired / Tidak Deal</h6>
            <h3 class="mb-0 font-weight-bold text-danger"><a href="<?= site_url('erp/offers'); ?>"><?= $offer_expired + $offer_nodeal; ?></a></h3>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════ -->
<!-- INCOME PER KATEGORI                                     -->
<!-- ═══════════════════════════════════════════════════════ -->
<?php if (!empty($income_categories)): ?>
<div class="row mb-1">
  <div class="col-12">
    <div style="font-size:11px;font-weight:700;color:#64748b;letter-spacing:1px;margin-bottom:6px;">
      📂 <?= strtoupper(lang('Dashboard.dashboard_income_by_category')); ?> — <?= strtoupper(date('F Y')) ?>
    </div>
  </div>
  <?php
  $cat_bg_colors = ['#4680ff','#f59e0b','#22c55e','#ef4444','#a855f7','#06b6d4','#f97316'];
  foreach ($income_categories as $ci => $cat):
    $bg = $cat_bg_colors[$ci % count($cat_bg_colors)];
  ?>
  <div class="col-sm-6 col-md-4 mb-3">
    <div class="card prod-p-card background-pattern-white" style="background:<?= $bg ?>;border:none;">
      <div class="card-body py-3">
        <div class="row align-items-center m-b-0">
          <div class="col">
            <h6 class="m-b-5 text-white" style="font-size:12px;"><?= esc($cat['category_name']) ?></h6>
            <h4 class="m-b-0 text-white toggle-money"
                data-original="<?= number_to_currency((float)$cat['monthly_total'], $currency, null, 0) ?>">
              <?= number_to_currency((float)$cat['monthly_total'], $currency, null, 0) ?>
            </h4>
            <div style="font-size:10px;color:rgba(255,255,255,.75);margin-top:3px;">
              <?= lang('Dashboard.dashboard_this_year'); ?>: <span class="toggle-money"
                data-original="<?= number_to_currency((float)$cat['yearly_total'], $currency, null, 0) ?>">
                <?= number_to_currency((float)$cat['yearly_total'], $currency, null, 0) ?>
              </span>
            </div>
          </div>
          <div class="col-auto">
            <i class="fas fa-tags text-white" style="opacity:.6;font-size:22px;"></i>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Chart income per kategori -->
<div class="row mb-3">
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">📊 <?= lang('Dashboard.dashboard_income_by_category'); ?> (<?= $current_year ?>)</h5>
      </div>
      <div class="card-body">
        <div id="income-category-chart" style="min-height:320px;"></div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>


<div class="row">
  <div class="col-sm-4">
    <div class="card prod-p-card bg-primary background-pattern-white">
      <div class="card-body">
        <div class="row align-items-center m-b-0">
          <div class="col">
            <h6 class="m-b-5 text-white"><?= lang('Dashboard.dashboard_income_zakat'); ?></h6>
            <h3 class="m-b-0 text-white toggle-money" data-original="<?= number_to_currency($zakat_penghasilan, $currency, null, 0); ?>">
              <?= number_to_currency($zakat_penghasilan, $currency, null, 0); ?>
            </h3>
          </div>
          <div class="col-auto">
            <i class="fas fa-hand-holding-heart text-white"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-4">
    <div class="card prod-p-card background-pattern">
      <div class="card-body">
        <div class="row align-items-center m-b-0">
          <div class="col">
            <h6 class="m-b-5"><?= lang('Projects.xin_total_projects'); ?></h6>
            <h3 class="m-b-0"><?= $total_projects; ?></h3>
          </div>
          <div class="col-auto">
            <i class="fas fa-tasks text-primary"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-4">
    <div class="card prod-p-card background-pattern">
      <div class="card-body">
        <div class="row align-items-center m-b-0">
          <div class="col">
            <h6 class="m-b-5"><?= lang('Dashboard.xin_total_employees'); ?></h6>
            <h3 class="m-b-0"><?= $total_staff; ?></h3>
          </div>
          <div class="col-auto">
            <i class="fas fa-users text-primary"></i>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-xl-6 col-md-12">
    <div class="card">
      <div class="card-header">
        <h5><?= lang('Dashboard.xin_acc_invoice_payments'); ?></h5>
      </div>
      <div class="card-body">
        <div class="row pb-2">
          <div class="col-auto m-b-10">
            <h3 class="mb-1 toggle-money" data-original="<?= number_to_currency(erp_total_paid_invoices(), $currency, null, 0); ?>">
              <?= number_to_currency(erp_total_paid_invoices(), $currency, null, 0); ?>
            </h3>
            <span><?= lang('Invoices.xin_total_paid'); ?></span>
          </div>
          <div class="col-auto m-b-10">
            <h3 class="mb-1 toggle-money" data-original="<?= number_to_currency(erp_total_unpaid_invoices(), $currency, null, 0); ?>">
              <?= number_to_currency(erp_total_unpaid_invoices(), $currency, null, 0); ?>
            </h3>
            <span><?= lang('Invoices.xin_total_unpaid'); ?></span>
          </div>
        </div>
        <div id="paid-invoice-chart"></div>
      </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5><?= lang('Dashboard.dashboard_net_profit_report_5_years'); ?></h5>
        </div>
        <div class="card-body">
            <div id="net-profit-yearly-chart" style="min-height: 350px;"></div>
        </div>
    </div>

    <div class="card">
      <div class="card-body">
        <h6><?= lang('Dashboard.xin_staff_department_wise'); ?></h6>
        <div class="row d-flex justify-content-center align-items-center">
          <div class="col">
            <div id="department-wise-chart"></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card flat-card">
      <div class="row-table">
        <div class="col-sm-6 card-body br">
          <div class="row">
            <div class="col-sm-4">
              <i class="fa fa-ticket-alt text-primary mb-1 d-block"></i>
            </div>
            <div class="col-sm-8 text-md-center">
              <h5><?= $total_tickets; ?></h5>
              <span><?= lang('Dashboard.left_tickets'); ?></span>
            </div>
          </div>
        </div>
        <div class="col-sm-6 d-none d-md-table-cell d-lg-table-cell d-xl-table-cell card-body br">
          <div class="row">
            <div class="col-sm-4">
              <i class="fa fa-folder-open text-primary mb-1 d-block"></i>
            </div>
            <div class="col-sm-8 text-md-center">
              <h5><?= $open; ?></h5>
              <span><?= lang('Main.xin_open'); ?></span>
            </div>
          </div>
        </div>
        <div class="col-sm-6 card-body">
          <div class="row">
            <div class="col-sm-4">
              <i class="fa fa-folder text-primary mb-1 d-block"></i>
            </div>
            <div class="col-sm-8 text-md-center">
              <h5><?= $closed; ?></h5>
              <span><?= lang('Main.xin_closed'); ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-6 col-md-12">
    
    <div class="card">
      <div class="card-header">
        <h5><?= lang('Dashboard.dashboard_net_profit_report_monthly'); ?> - <?= $current_year ?></h5>
      </div>
      <div class="card-body">
        <div class="row pb-2">
          <div class="col-auto m-b-10">
            <h3 class="mb-1 toggle-money" data-original="<?= number_to_currency($year_total_profit, $currency, null, 0); ?>">
              <?= number_to_currency($year_total_profit, $currency, null, 0); ?>
            </h3>
            <span><?= lang('Dashboard.dashboard_total_net_profit_ytd'); ?></span>
          </div>
        </div>
        <div id="net-profit-chart" style="min-height: 350px;"></div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h5><?= lang('Dashboard.dashboard_total_expenses_report_monthly'); ?></h5></div>
      <div class="card-body">
        <div class="row pb-2">
          <div class="col-auto m-b-10">
            <h3 class="mb-1 toggle-money"><?= number_to_currency($year_total_expense, $currency, null, 0); ?></h3>
            <span><?= lang('Dashboard.dashboard_total_expenses_ytd'); ?></span>
          </div>
        </div>
        <div id="total-expense-chart" style="min-height: 350px;"></div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h5><?= lang('Payroll.xin_payroll_monthly_report'); ?></h5>
      </div>
      <div class="card-body">
        <div class="row pb-2">
          <div class="col-auto m-b-10">
            <h3 class="mb-1 toggle-money" data-original="<?= number_to_currency(total_payroll(), $currency, null, 0); ?>">
              <?= number_to_currency(total_payroll(), $currency, null, 0); ?>
            </h3>
            <span><?= lang('Main.xin_total'); ?></span>
          </div>
          <div class="col-auto m-b-10">
            <h3 class="mb-1 toggle-money" data-original="<?= number_to_currency(payroll_this_month(), $currency, null, 0); ?>">
              <?= number_to_currency(payroll_this_month(), $currency, null, 0); ?>
            </h3>
            <span><?= lang('Payroll.xin_payroll_this_month'); ?></span>
          </div>
        </div>
        <div id="erp-payroll-chart"></div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <h6><?= lang('Dashboard.xin_staff_designation_wise'); ?></h6>
        <div class="row d-flex justify-content-center align-items-center">
          <div class="col">
            <div id="designation-wise-chart"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════ -->
<!-- WIDGET: PENYEWA SELESAI <= 5 HARI (DISABLED / COMMENTED OUT) -->
<!-- ═══════════════════════════════════════════════════════ -->
<?php /*
$db_rental_widget = \Config\Database::connect();
$today_str = date('Y-m-d');
$five_days_ahead = date('Y-m-d', strtotime('+5 days'));
$sixty_days_past = date('Y-m-d', strtotime('-60 days'));

$expiring_rentals = $db_rental_widget->table('ci_rentals r')
    ->select('r.*, u.first_name, u.last_name')
    ->join('ci_erp_users u', 'u.user_id = r.renter_id', 'left')
    ->where('r.jenis_sewa !=', 'beli')
    ->where('r.invoice_due_date <=', $five_days_ahead)
    ->where('r.invoice_due_date >=', $sixty_days_past)
    ->orderBy('r.invoice_due_date', 'ASC')
    ->get()->getResultArray();

$_wr_overdue = 0; $_wr_today = 0; $_wr_soon = 0;
foreach ($expiring_rentals as $_wr) {
    $_wr_diff = (new \DateTime($today_str))->diff(new \DateTime($_wr['invoice_due_date']));
    $_wr_sisa = $_wr_diff->invert ? -$_wr_diff->days : $_wr_diff->days;
    if ($_wr_sisa < 0) $_wr_overdue++;
    elseif ($_wr_sisa == 0) $_wr_today++;
    else $_wr_soon++;
}
?>

<div class="row">
  <div class="col-12">
    <div class="card" style="border-radius:16px; border:1px solid #e2e8f0; box-shadow:0 4px 15px -3px rgba(0,0,0,0.04); margin-bottom:24px;">
      <div class="card-header bg-white d-flex align-items-center justify-content-between py-3" style="border-bottom:1px solid #f1f5f9; border-radius:16px 16px 0 0;">
        <div class="d-flex align-items-center">
          <i class="feather icon-clock text-warning mr-2" style="font-size:16px;"></i>
          <span style="font-weight:700; color:#1e293b; font-size:14px; letter-spacing:0.3px;">Penyewa Selesai dalam 5 Hari</span>
          <span class="badge badge-warning ml-2" style="font-size:11px; border-radius:20px; font-weight:600; padding:4px 10px;"><?= count($expiring_rentals) ?> Penyewa</span>
          <?php if ($_wr_overdue > 0): ?>
            <span class="badge badge-danger ml-1" style="font-size:11px; border-radius:20px; font-weight:600; padding:4px 10px;"><?= $_wr_overdue ?> Overdue</span>
          <?php endif; ?>
        </div>
        <a href="<?= site_url('erp/rental-list') ?>" class="btn btn-sm btn-light-primary waves-effect" style="border-radius:8px; font-size:12px; font-weight:600;">
          Lihat Semua <i class="feather icon-arrow-right ml-1"></i>
        </a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($expiring_rentals)): ?>
          <div class="text-center py-4 text-muted" style="font-size:13px;">
            <i class="feather icon-check-circle text-success mr-1" style="font-size:22px; display:block; margin-bottom:8px;"></i>
            Tidak ada masa sewa yang berakhir dalam 5 hari ke depan.
          </div>
        <?php else: ?>
          <div class="table-responsive" style="max-height:320px; overflow-y:auto;">
            <table class="table table-hover align-middle mb-0" style="font-size:13px;">
              <thead style="background:#f8fafc; position:sticky; top:0; z-index:1;">
                <tr>
                  <th class="pl-4 py-3" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7; white-space:nowrap;">INVOICE</th>
                  <th class="py-3" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7;">NAMA PENYEWA</th>
                  <th class="py-3" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7;">JENIS & QTY</th>
                  <th class="py-3" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7; white-space:nowrap;">JATUH TEMPO</th>
                  <th class="py-3" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7; white-space:nowrap;">STATUS</th>
                  <th class="pr-4 py-3 text-right" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7;">AKSI</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($expiring_rentals as $r): ?>
                  <?php
                    $due_date = $r['invoice_due_date'];
                    $_diff = (new \DateTime($today_str))->diff(new \DateTime($due_date));
                    $sisa_hari = $_diff->invert ? -$_diff->days : $_diff->days;
                    $client_name = !empty($r['nama_perusahaan']) ? $r['nama_perusahaan']
                      : (!empty($r['nama_pribadi']) ? $r['nama_pribadi']
                          : trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')));
                    if (empty($client_name)) $client_name = 'Client #' . $r['renter_id'];
                    $clean_phone = preg_replace('/[^0-9]/', '', $r['whatsapp'] ?? '');
                    if (substr($clean_phone, 0, 1) === '0') $clean_phone = '62' . substr($clean_phone, 1);
                    $wa_msg = "Halo Kak " . $client_name . ", mengingatkan masa sewa (Inv: #" . $r['invoice_number'] . ") jatuh tempo " . date('d M Y', strtotime($due_date)) . ". Mohon konfirmasi perpanjangan atau pengembalian. Terima kasih!";
                    $wa_link = !empty($clean_phone) ? "https://wa.me/" . $clean_phone . "?text=" . urlencode($wa_msg) : "#";
                    if ($sisa_hari < 0) {
                        $badge = '<span class="badge badge-light-danger" style="font-size:11px;font-weight:600;padding:4px 8px;border-radius:6px;"><i class="fas fa-exclamation-triangle mr-1"></i>Lewat '.abs($sisa_hari).' Hari</span>';
                    } elseif ($sisa_hari == 0) {
                        $badge = '<span class="badge badge-light-warning" style="font-size:11px;font-weight:600;padding:4px 8px;border-radius:6px;"><i class="fas fa-clock mr-1"></i>Hari Ini</span>';
                    } else {
                        $badge = '<span class="badge badge-light-info" style="font-size:11px;font-weight:600;padding:4px 8px;border-radius:6px;"><i class="fas fa-hourglass-half mr-1"></i>'.$sisa_hari.' Hari</span>';
                    }
                  ?>
                  <tr>
                    <td class="pl-4 py-3" style="vertical-align:middle;">
                      <span style="font-family:monospace;font-size:11px;color:#6366f1;font-weight:600;background:#eef2ff;padding:3px 8px;border-radius:6px;white-space:nowrap;">
                        #<?= esc(substr($r['invoice_number'], 0, 12)) ?>…
                      </span>
                    </td>
                    <td class="py-3" style="vertical-align:middle;">
                      <div style="font-weight:700;color:#1e293b;font-size:13px;"><?= esc($client_name) ?></div>
                    </td>
                    <td class="py-3" style="vertical-align:middle;">
                      <span style="font-size:11px;color:#64748b;background:#f8fafc;padding:3px 10px;border-radius:20px;font-weight:500;border:1px solid #f1f5f9;">
                        <?= esc($r['jenis_sewa'] ?: 'Rental') ?> · <?= intval($r['total_laptop'] ?: 1) ?> unit
                      </span>
                    </td>
                    <td class="py-3" style="vertical-align:middle;font-weight:600;color:#1e293b;font-size:12.5px;white-space:nowrap;">
                      <?= date('d M Y', strtotime($due_date)) ?>
                    </td>
                    <td class="py-3" style="vertical-align:middle;"><?= $badge ?></td>
                    <td class="pr-4 py-3 text-right" style="vertical-align:middle;white-space:nowrap;">
                      <?php if (!empty($clean_phone)): ?>
                        <a href="<?= $wa_link ?>" target="_blank" class="btn btn-sm btn-success waves-effect mr-1" style="border-radius:7px;font-size:11.5px;padding:4px 12px;font-weight:600;" title="Chat WA">
                          <i class="fab fa-whatsapp mr-1"></i>Chat WA
                        </a>
                      <?php endif; ?>
                      <a href="<?= site_url('erp/rental-list') ?>" class="btn btn-sm btn-light-primary waves-effect" style="border-radius:7px;font-size:11.5px;padding:4px 10px;" title="Detail">
                        <i class="feather icon-eye"></i>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
*/ ?>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // --- [START] PERSISTENT TOGGLE MONEY SCRIPT ---
    const toggleBtn = document.getElementById('toggleMoneyBtn');
    const moneyElements = document.querySelectorAll('.toggle-money');
    
    // Check localStorage to see if the user previously hid the amounts
    let isHidden = localStorage.getItem('moneyHidden') === 'true';

    // data-original is baked into HTML by PHP — no JS reading needed

    // Function to apply the UI state
    function updateMoneyUI(hide) {
        if (hide) {
            // Mask the amounts
            var s = document.getElementById('money-hide-style');
            if (s) s.remove(); // remove css hide, use innerText instead
            moneyElements.forEach(el => {
                el.innerText = '*******';
            });
            // Update button UI
            toggleBtn.innerHTML = '<i class="fas fa-eye" style="font-size:15px"></i>';
            toggleBtn.style.borderColor = '#adb5bd';
            toggleBtn.style.color = '#495057';
        } else {
            // Restore original amounts from data-original (PHP-rendered)
            moneyElements.forEach(el => {
                el.innerText = el.getAttribute('data-original') || el.dataset.original || '';
            });
            // Remove instant-hide style if present
            var s = document.getElementById('money-hide-style');
            if (s) s.remove();
            // Restore button UI
            toggleBtn.innerHTML = '<i class="fas fa-eye-slash" style="font-size:15px"></i>';
            toggleBtn.style.borderColor = '#dee2e6';
            toggleBtn.style.color = '#6c757d';
        }
    }

    // Apply the saved state on page load
    updateMoneyUI(isHidden);

    toggleBtn.addEventListener('click', function() {
        isHidden = !isHidden;
        // Save the new preference to localStorage
        localStorage.setItem('moneyHidden', isHidden);
        // Update the UI
        updateMoneyUI(isHidden);
    });
    // --- [END] PERSISTENT TOGGLE MONEY SCRIPT ---


    // 1. CHART MONTHLY PROFIT
    var profitOptions = {
        series: [{ name: "<?= lang('Dashboard.dashboard_net_profit_monthly'); ?>", data: [<?= implode(',', $chart_profit); ?>] }],
        chart: { type: 'bar', height: 350, fontFamily: 'inherit', toolbar: { show: false } },
        plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
        dataLabels: { enabled: false },
        stroke: { show: true, width: 2, colors: ['transparent'] },
        xaxis: { 
            categories: [<?= '"' . implode('","', $chart_months) . '"'; ?>],
            labels: { style: { colors: '#6c757d', fontSize: '12px' } },
            axisBorder: { show: false }, axisTicks: { show: false }
        },
        yaxis: { 
            labels: { style: { colors: '#6c757d', fontSize: '12px' }, formatter: function (val) { return val.toLocaleString(); } } 
        },
        fill: { opacity: 1 },
        colors: ['#28a745'], // Green
        grid: { borderColor: '#f1f1f1' },
        tooltip: { y: { formatter: function (val) { return "<?= $currency ?> " + val.toLocaleString(); } } }
    };
    new ApexCharts(document.querySelector("#net-profit-chart"), profitOptions).render();


    // 2. CHART MONTHLY EXPENSE
    var expenseOptions = {
        series: [{ name: "<?= lang('Finance.xin_total_expense'); ?>", data: [<?= implode(',', $chart_expense); ?>] }],
        chart: { type: 'bar', height: 350, fontFamily: 'inherit', toolbar: { show: false } },
        plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
        dataLabels: { enabled: false },
        stroke: { show: true, width: 2, colors: ['transparent'] },
        xaxis: { 
            categories: [<?= '"' . implode('","', $chart_months) . '"'; ?>],
            labels: { style: { colors: '#6c757d', fontSize: '12px' } },
            axisBorder: { show: false }, axisTicks: { show: false }
        },
        yaxis: { 
            labels: { style: { colors: '#6c757d', fontSize: '12px' }, formatter: function (val) { return val.toLocaleString(); } } 
        },
        fill: { opacity: 1 },
        colors: ['#dc3545'], // Red for Expenses
        grid: { borderColor: '#f1f1f1' },
        tooltip: { y: { formatter: function (val) { return "<?= $currency ?> " + val.toLocaleString(); } } }
    };
    new ApexCharts(document.querySelector("#total-expense-chart"), expenseOptions).render();

    // 3. [NEW] CHART YEARLY PROFIT (LAST 5 YEARS)
    var yearlyProfitOptions = {
        series: [{ name: "<?= lang('Dashboard.dashboard_net_profit_yearly'); ?>", data: [<?= implode(',', $chart_yearly_net); ?>] }],
        chart: { type: 'bar', height: 350, fontFamily: 'inherit', toolbar: { show: false } },
        plotOptions: { bar: { borderRadius: 4, columnWidth: '40%' } },
        dataLabels: { enabled: true, style: { fontSize: '10px' } },
        stroke: { show: true, width: 2, colors: ['transparent'] },
        xaxis: { 
            categories: [<?= '"' . implode('","', $chart_years_label) . '"'; ?>],
            labels: { style: { colors: '#6c757d', fontSize: '12px' } },
            axisBorder: { show: false }, axisTicks: { show: false }
        },
        yaxis: { 
            labels: { style: { colors: '#6c757d', fontSize: '12px' }, formatter: function (val) { return val.toLocaleString(); } } 
        },
        fill: { opacity: 1 },
        colors: ['#7267EF'], // Purple
        grid: { borderColor: '#f1f1f1' },
        tooltip: { y: { formatter: function (val) { return "<?= $currency ?> " + val.toLocaleString(); } } }
    };
    new ApexCharts(document.querySelector("#net-profit-yearly-chart"), yearlyProfitOptions).render();

    // ── CHART: Income per Kategori ─────────────────────────────────
    <?php if (!empty($cat_chart_series)): ?>
    var catSeries = [
        <?php foreach ($cat_chart_series as $cs): ?>
        { name: "<?= addslashes($cs['name']) ?>", data: [<?= implode(',', $cs['data']) ?>] },
        <?php endforeach; ?>
    ];
    var catColors = [
        <?php foreach ($cat_chart_series as $ci => $cs): ?>"<?= $cs['color'] ?>",<?php endforeach; ?>
    ];
    var catOptions = {
        series: catSeries,
        chart: { type: 'bar', height: 320, stacked: false, fontFamily: 'inherit', toolbar: { show: false } },
        plotOptions: { bar: { borderRadius: 3, columnWidth: '60%' } },
        dataLabels: { enabled: false },
        xaxis: {
            categories: [<?= '"' . implode('","', $chart_months) . '"' ?>],
            labels: { style: { colors: '#6c757d', fontSize: '11px' } },
            axisBorder: { show: false }, axisTicks: { show: false }
        },
        yaxis: { labels: { style: { colors: '#6c757d', fontSize: '11px' }, formatter: function(val) { return val.toLocaleString(); } } },
        colors: catColors,
        legend: { position: 'top', horizontalAlign: 'left', fontSize: '12px' },
        grid: { borderColor: '#f1f1f1' },
        tooltip: { y: { formatter: function(val) { return "<?= $currency ?> " + val.toLocaleString(); } } }
    };
    new ApexCharts(document.querySelector("#income-category-chart"), catOptions).render();
    <?php endif; ?>

});
</script>