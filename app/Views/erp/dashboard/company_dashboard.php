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
  $TransactionsModel = new TransactionsModel();
  $start_of_month = date('Y-m-01');
  $end_of_month   = date('Y-m-t');

  $data = $TransactionsModel->where('company_id', $company_id)
    ->where('transaction_type', 'income')
    ->where('transaction_date >=', $start_of_month)
    ->where('transaction_date <=', $end_of_month)
    ->selectSum('amount', 'total_amount')
    ->first();

  return isset($data['total_amount']) ? (float)$data['total_amount'] : 0;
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

// Zakat Penghasilan (menggunakan method di TransactionsModel)
$zakat_penghasilan = $TransactionsModel->getTotalZakat($company_id);

// Mengambil nilai bulanan dari transaksi
$monthlyDeposit    = monthly_deposit($company_id);
$monthlyExpense    = monthly_expense($company_id);
$monthlyNetIncome  = monthly_net_income($company_id);

// membership
$company_membership         = $CompanymembershipModel->where('company_id', $usession['sup_user_id'])->first();
$subs_plan                  = $MembershipModel->where('membership_id', $company_membership['membership_id'])->first();
$current_time               = Time::now('Asia/Karachi');
$company_membership_details = company_membership_details();
if ($company_membership_details['diff_days'] < 8) {
  $alert_bg = 'alert-danger';
} else {
  $alert_bg = 'alert-warning';
}

$currency = $xin_system['default_currency'] ?? 'IDR';
?>

<!-- BARIS 1 (2 kolom): Keuntungan Bersih (Bulanan) & Expense (Bulanan) -->
<div class="row">
  <!-- Keuntungan Bersih (Bulanan) -->
  <div class="col-sm-6">
    <div class="card prod-p-card bg-primary background-pattern-white">
      <div class="card-body">
        <div class="row align-items-center m-b-0">
          <div class="col">
            <h6 class="m-b-5 text-white">Keuntungan Bersih (Monthly)</h6>
            <h3 class="m-b-0 text-white">
              <?= number_to_currency($monthlyNetIncome, $currency, null, 0); ?>
            </h3>
          </div>
          <div class="col-auto">
            <i class="fas fa-chart-line text-white"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Total Expense (Bulanan) -->
  <div class="col-sm-6">
    <div class="card prod-p-card bg-primary background-pattern-white">
      <div class="card-body">
        <div class="row align-items-center m-b-0">
          <div class="col">
            <h6 class="m-b-5 text-white">
              <?= lang('Finance.xin_total_expense'); ?> (Monthly)
            </h6>
            <h3 class="m-b-0 text-white">
              <?= number_to_currency($monthlyExpense, $currency, null, 0); ?>
            </h3>
          </div>
          <div class="col-auto">
            <i class="fas fa-database text-white"></i>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- BARIS 2 (2 kolom): Zakat Penghasilan (Total) & Deposit (Bulanan) -->
<div class="row">
  <!-- Total Zakat Penghasilan (Total) -->
  <div class="col-sm-6">
    <div class="card prod-p-card bg-primary background-pattern-white">
      <div class="card-body">
        <div class="row align-items-center m-b-0">
          <div class="col">
            <h6 class="m-b-5 text-white">Zakat Penghasilan</h6>
            <h3 class="m-b-0 text-white">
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

  <!-- Total Deposit (Bulanan) -->
  <div class="col-sm-6">
    <div class="card prod-p-card bg-primary background-pattern-white">
      <div class="card-body">
        <div class="row align-items-center m-b-0">
          <div class="col">
            <h6 class="m-b-5 text-white">
              <?= lang('Dashboard.xin_total_deposit'); ?> (Monthly)
            </h6>
            <h3 class="m-b-0 text-white">
              <?= number_to_currency($monthlyDeposit, $currency, null, 0); ?>
            </h3>
          </div>
          <div class="col-auto">
            <i class="fas fa-database text-white"></i>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- BARIS 3 (2 kolom): Total Projects & Total Employees -->
<div class="row">
  <!-- Total Projects -->
  <div class="col-sm-6">
    <div class="card prod-p-card background-pattern">
      <div class="card-body">
        <div class="row align-items-center m-b-0">
          <div class="col">
            <h6 class="m-b-5">
              <?= lang('Projects.xin_total_projects'); ?>
            </h6>
            <h3 class="m-b-0">
              <?= $total_projects; ?>
            </h3>
          </div>
          <div class="col-auto">
            <i class="fas fa-tasks text-primary"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Total Employees -->
  <div class="col-sm-6">
    <div class="card prod-p-card background-pattern">
      <div class="card-body">
        <div class="row align-items-center m-b-0">
          <div class="col">
            <h6 class="m-b-5">
              <?= lang('Dashboard.xin_total_employees'); ?>
            </h6>
            <h3 class="m-b-0">
              <?= $total_staff; ?>
            </h3>
          </div>
          <div class="col-auto">
            <i class="fas fa-users text-primary"></i>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- SISANYA (konten selanjutnya tetap seperti semula) -->
<div class="row">
  <!-- Kolom kiri -->
  <div class="col-xl-6 col-md-12">
    <!-- Invoice Payments -->
    <div class="card">
      <div class="card-header">
        <h5><?= lang('Dashboard.xin_acc_invoice_payments'); ?></h5>
      </div>
      <div class="card-body">
        <div class="row pb-2">
          <div class="col-auto m-b-10">
            <h3 class="mb-1">
              <?= number_to_currency(erp_total_paid_invoices(), $currency, null, 0); ?>
            </h3>
            <span><?= lang('Invoices.xin_total_paid'); ?></span>
          </div>
          <div class="col-auto m-b-10">
            <h3 class="mb-1">
              <?= number_to_currency(erp_total_unpaid_invoices(), $currency, null, 0); ?>
            </h3>
            <span><?= lang('Invoices.xin_total_unpaid'); ?></span>
          </div>
        </div>
        <div id="paid-invoice-chart"></div>
      </div>
    </div>

    <!-- Department Wise Chart -->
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

    <!-- Staff Attendance -->
    <div class="row">
      <div class="col-xl-12 col-md-12">
        <div class="card">
          <div class="card-body">
            <div class="row">
              <div class="col-auto">
                <h6><?= lang('Dashboard.xin_staff_attendance'); ?></h6>
              </div>
              <div class="col">
                <div class="dropdown float-right">
                  <?= date('d F, Y'); ?>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-6 pr-0">
                <h6 class="my-3">
                  <i class="feather icon-users f-20 mr-2 text-primary"></i>
                  <?= lang('Dashboard.xin_total_staff'); ?>
                </h6>
                <h6 class="my-3">
                  <i class="feather icon-user f-20 mr-2 text-success"></i>
                  <?= lang('Attendance.attendance_present'); ?>
                  <span class="text-success ml-2 f-14">
                    <i class="feather icon-arrow-up"></i>
                  </span>
                </h6>
                <h6 class="my-3">
                  <i class="feather icon-user f-20 mr-2 text-danger"></i>
                  <?= lang('Attendance.attendance_absent'); ?>
                  <span class="text-danger ml-2 f-14">
                    <i class="feather icon-arrow-down"></i>
                  </span>
                </h6>
              </div>
              <div class="col-6">
                <div id="staff-attendance-chart" class="chart-percent text-center"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tickets -->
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

  <!-- Kolom kanan -->
  <div class="col-xl-6 col-md-12">
    <!-- Payroll Monthly Report -->
    <div class="card">
      <div class="card-header">
        <h5><?= lang('Payroll.xin_payroll_monthly_report'); ?></h5>
      </div>
      <div class="card-body">
        <div class="row pb-2">
          <div class="col-auto m-b-10">
            <h3 class="mb-1">
              <?= number_to_currency(total_payroll(), $currency, null, 0); ?>
            </h3>
            <span><?= lang('Main.xin_total'); ?></span>
          </div>
          <div class="col-auto m-b-10">
            <h3 class="mb-1">
              <?= number_to_currency(payroll_this_month(), $currency, null, 0); ?>
            </h3>
            <span><?= lang('Payroll.xin_payroll_this_month'); ?></span>
          </div>
        </div>
        <div id="erp-payroll-chart"></div>
      </div>
    </div>

    <!-- Designation Wise Chart -->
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

    <!-- Projects Status & Tasks Status -->
    <div class="row">
      <div class="col-xl-6 col-md-12">
        <div class="card">
          <div class="card-body">
            <h6><?= lang('Projects.xin_projects_status'); ?></h6>
            <div class="row d-flex justify-content-center align-items-center">
              <div class="col">
                <div id="project-status-chart"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-6 col-md-12">
        <div class="card">
          <div class="card-body">
            <h6><?= lang('Projects.xin_tasks_status'); ?></h6>
            <div class="row d-flex justify-content-center align-items-center">
              <div class="col">
                <div id="task-status-chart"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>