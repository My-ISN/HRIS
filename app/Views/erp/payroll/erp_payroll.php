<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\DepartmentModel;
use App\Models\PayrollModel; // [ADDED] Import Payroll Model

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$LanguageModel = new LanguageModel();
$DepartmentModel = new DepartmentModel();
$PayrollModel = new PayrollModel(); // [ADDED] Initialize Model

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');
$request = \Config\Services::request(); // [ADDED] To get search parameters

$xin_system = $SystemModel->where('setting_id', 1)->first();
$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// Define Company ID for the query
if($user['user_type'] == 'staff'){
   $main_department = $DepartmentModel->where('company_id', $user['company_id'])->findAll();
   $staff_info = $UsersModel->where('company_id', $user['company_id'])->where('user_type','staff')->findAll();
   $company_id_check = $user['company_id'];
} else {
  $main_department = $DepartmentModel->where('company_id', $usession['sup_user_id'])->findAll();
  $staff_info = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type','staff')->findAll();
  $company_id_check = $usession['sup_user_id'];
}

// [ADDED] Logic to Calculate Total Sum (Paid + Unpaid)
// Pembayaran payroll selalu tanggal 1 untuk bulan sebelumnya (misal 1 Oktober bayar gaji September)
$default_payroll_month = ((int)date('j') <= 10) ? date('Y-m', strtotime('first day of last month')) : date('Y-m');
$req_month_year = $request->getVar('month_year') ?? $default_payroll_month;

// Sum net_salary for ALL records in this month (Paid AND Unpaid)
$total_payroll_query = $PayrollModel->where('company_id', $company_id_check)
                                    ->where('salary_month', $req_month_year)
                                    ->selectSum('net_salary')
                                    ->first();

$grand_total_net = $total_payroll_query['net_salary'] ?? 0;

$locale = service('request')->getLocale();
?>

<style>
.payroll-modal-data .modal-dialog {
  max-width: 96vw !important;
  width: 96vw !important;
  margin: 1rem auto !important;
}
.payroll-modal-data .modal-content {
  min-height: calc(100vh - 2rem);
}
</style>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if(in_array('pay1',staff_role_resource()) || $user['user_type'] == 'company') {?>
    <li class="nav-item active"> <a href="<?= site_url('erp/payroll-list');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-calculator"></span>
      <?= lang('Dashboard.left_payroll');?>
      <div class="text-muted small">
        <?= lang('Payroll.xin_setup_payroll');?>
      </div>
      </a> </li>
    <?php } ?>
	<?php if(in_array('pay_history',staff_role_resource()) || $user['user_type'] == 'company') {?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/payslip-history');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-file-invoice-dollar"></span>
      <?= lang('Dashboard.xin_payslip_history');?>
      <div class="text-muted small">
        <?= lang('Payroll.xin_view_payroll_history');?>
      </div>
   </a> </li>
   <?php } ?>
   <?php if(in_array('advance_salary1',staff_role_resource()) || $user['user_type'] == 'company') {?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/advance-salary');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-file-invoice-dollar"></span>
      <?= lang('Main.xin_advance_salary');?>
      <div class="text-muted small">
        <?= lang('Main.xin_request_advance_salary');?>
      </div>
   </a> </li>
   <?php } ?>
   <?php if(in_array('loan1',staff_role_resource()) || $user['user_type'] == 'company') {?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/loan-request');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-file-invoice-dollar"></span>
      <?= lang('Main.xin_loan');?>
      <div class="text-muted small">
        <?= lang('Main.xin_request_loan');?>
      </div>
   </a> </li>
   <?php } ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<div class="row">
  <div class="col-sm-12">
    <div class="card mb-3">
      <div class="card-body">
      <?php $attributes = array('name' => 'set_salary_details', 'id' => 'set_salary_details');?>
			  <?php $hidden = array('user_id' => 0);?>
              <?php echo form_open('erp/payroll/set_salary_details', $attributes, $hidden);?>
        <div class="row justify-content-center">
          <div class="col-sm-12">
            <div class="row align-items-center">
              <div class="col">
                <label for="department">
                  <?= lang('Dashboard.dashboard_employee');?>
                </label>
                <select id="staff_id" class="form-control" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.dashboard_employee');?>" name="staff_id">
                  <option value="0">
                  <?= lang('Payroll.xin_all_employees');?>
                  </option>
                  <?php foreach($staff_info as $_user) {?>
                  <option value="<?= $_user['user_id']?>">
                  <?= $_user['first_name'].' '.$_user['last_name'];?>
                  </option>
                  <?php } ?>
                </select>
              </div>
              <div class="col">
                <label class="form-label">
                  <?= lang('Payroll.xin_select_month');?>
                </label>
                <input class="form-control hr_month_year" placeholder="<?= lang('Payroll.xin_select_month');?>" id="month_year" name="month_year" type="text" value="<?= $req_month_year;?>">
              </div>
              <div class="col">
                <label class="form-label">&nbsp;</label>
                <br />
                <button type="submit" class="btn btn-primary"><i data-feather="search"></i></button>
              </div>
            </div>
          </div>
        </div>
        <?php echo form_close(); ?>
      </div>
    </div>
  </div>
</div>
<style>
/* Stat Cards Styles matching Bugs module */
.exp-stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 16px 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,.06);
    border: none;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.exp-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,.1);
}
.exp-stat-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}
.exp-stat-value {
    font-size: 20px;
    font-weight: 700;
    margin-top: 4px;
}
.exp-stat-sub {
    font-size: 12px;
    margin-top: 4px;
    font-weight: 500;
}
</style>

<!-- Stat Cards Overview -->
<div class="row my-3">
  <div class="col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label text-primary">TOTAL NET SALARY</div>
      <div class="exp-stat-value text-primary" id="total_net_display">Calculating...</div>
      <div class="exp-stat-sub text-muted"><i class="feather icon-users mr-1"></i><span id="count_total_sub">0 Karyawan</span></div>
    </div>
  </div>
  <div class="col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label text-success">SUDAH DIBAYAR (PAID)</div>
      <div class="exp-stat-value text-success" id="total_paid_display">IDR 0</div>
      <div class="exp-stat-sub text-success"><i class="feather icon-check-circle mr-1"></i><span id="count_paid_sub">0 Karyawan</span></div>
    </div>
  </div>
  <div class="col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label text-danger">BELUM DIBAYAR (UNPAID)</div>
      <div class="exp-stat-value text-danger" id="total_unpaid_display">IDR 0</div>
      <div class="exp-stat-sub text-danger"><i class="feather icon-alert-circle mr-1"></i><span id="count_unpaid_sub">0 Karyawan</span></div>
    </div>
  </div>
</div>

<div class="card user-profile-list">
  <div class="box-header with-border">
    <div id="accordion">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="m-0 font-weight-bold">
          <?= lang('Payroll.xin_payment_info_for');?>
          <span id="get_date" class="text-primary font-weight-bold ml-1"><?= $req_month_year;?></span>
        </h5>
      </div>
    </div>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table">
        <thead>
          <tr>
            <th><?= lang('Dashboard.dashboard_employee');?></th>
            <th><?= lang('Employees.xin_employee_type_wages');?></th>
            <th><?= lang('Employees.xin_basic_salary');?></th>
            <th><?= lang('Employees.xin_payroll_net_salary');?></th>
            <th><?= lang('Main.dashboard_xin_status');?></th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>
<style type="text/css">
.hide-calendar .ui-datepicker-calendar { display:none !important; }
.hide-calendar .ui-priority-secondary { display:none !important; }
</style>
<script>
$(document).ready(function() {
    $(document).on('draw.dt', '#xin_table', function() {
        let totalNet = 0;
        let totalPaid = 0;
        let totalUnpaid = 0;
        let countPaid = 0;
        let countUnpaid = 0;
        
        let table = $('#xin_table').DataTable();
        let currencySymbol = "<?= $xin_system['default_currency'] ?>";
        
        table.rows({ search: 'applied' }).every(function() {
            let data = this.data();
            if (!data || data.length < 5) return;
            
            // 1. Parse Net Salary (Col 3)
            let netHtml = $('<div>').html(data[3]).text();
            let isNegative = netHtml.includes('-');
            let numValue = netHtml.replace(/[^\d]/g, '');
            let amount = numValue ? parseInt(numValue, 10) : 0;
            if (isNegative) amount = -amount;
            
            totalNet += amount;
            
            // 2. Check Status (Col 4)
            let statusRaw = String(data[4]);
            let statusText = $('<div>').html(statusRaw).text().toLowerCase();
            let isPaid = statusRaw.includes('badge-light-success') || (statusText.includes('paid') && !statusText.includes('unpaid') && !statusText.includes('un paid'));
            
            if (isPaid) {
                totalPaid += amount;
                countPaid++;
            } else {
                totalUnpaid += amount;
                countUnpaid++;
            }
        });

        let fmtNet = (totalNet < 0 ? '-' : '') + currencySymbol + ' ' + new Intl.NumberFormat('en-US').format(Math.abs(totalNet));
        let fmtPaid = (totalPaid < 0 ? '-' : '') + currencySymbol + ' ' + new Intl.NumberFormat('en-US').format(Math.abs(totalPaid));
        let fmtUnpaid = (totalUnpaid < 0 ? '-' : '') + currencySymbol + ' ' + new Intl.NumberFormat('en-US').format(Math.abs(totalUnpaid));
        
        $('#total_net_display').text(fmtNet);
        $('#count_total_sub').text((countPaid + countUnpaid) + ' Karyawan');

        $('#total_paid_display').text(fmtPaid);
        $('#count_paid_sub').text(countPaid + ' Karyawan');

        $('#total_unpaid_display').text(fmtUnpaid);
        $('#count_unpaid_sub').text(countUnpaid + ' Karyawan');
    });
});
</script>