<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\DepartmentModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$LanguageModel = new LanguageModel();
$DepartmentModel = new DepartmentModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user['user_type'] == 'staff') {
  $staff_info = $UsersModel->where('company_id', $user['company_id'])->where('user_type', 'staff')->findAll();
} else {
  $staff_info = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type', 'staff')->findAll();
}
$locale = service('request')->getLocale();
?>
<?php if (in_array('attendance', staff_role_resource()) || in_array('timesheet', staff_role_resource()) || in_array('upattendance1', staff_role_resource()) || in_array('monthly_time', staff_role_resource()) || in_array('overtime_req1', staff_role_resource()) || $user['user_type'] == 'company') { ?>

  <div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
      <?php if (in_array('attendance', staff_role_resource()) || in_array('timesheet', staff_role_resource()) || in_array('upattendance1', staff_role_resource()) || in_array('monthly_time', staff_role_resource()) || in_array('overtime_req1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/attendance-list'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-clock"></span>
            <?= lang('Dashboard.left_attendance'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_view'); ?>
              <?= lang('Dashboard.left_attendance'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('upattendance1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/manual-attendance'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-edit"></span>
            <?= lang('Dashboard.left_update_attendance'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_add_edit'); ?>
              <?= lang('Dashboard.left_attendance'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('attendance', staff_role_resource()) || in_array('timesheet', staff_role_resource()) || in_array('upattendance1', staff_role_resource()) || in_array('monthly_time', staff_role_resource()) || in_array('overtime_req1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
        <li class="nav-item active"> <a href="<?= site_url('erp/monthly-attendance'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
            <?= lang('Dashboard.xin_month_timesheet_title'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_view'); ?>
              <?= lang('Dashboard.xin_month_timesheet_title'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('overtime_req1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/overtime-request'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-plus-square"></span>
            <?= lang('Dashboard.xin_overtime_request'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_set_up'); ?>
              <?= lang('Dashboard.xin_overtime_request'); ?>
            </div>
          </a> </li>
      <?php } ?>
    </ul>
  </div>
  <hr class="border-light m-0 mb-3">
<?php } ?>
<div class="row">
  <div class="col-sm-12">
    <div class="card mb-2">
      <div class="card-body">
        <?php $attributes = array('name' => 'monthly_attendance_report', 'id' => 'monthly_attendance_form', 'method' => 'GET'); ?>
        <?php $hidden = array('token' => uencode(date('Y-m'))); ?>
        <?php echo form_open('', $attributes, $hidden); ?>
        <div class="row justify-content-center">
          <div class="col-sm-12">
            <div class="row align-items-center">
              <div class="col">
                <label for="department">
                  <?= lang('Dashboard.dashboard_employee'); ?>
                </label>
                <?php if ($user['user_type'] == 'company' || in_array('all_employee_monthly_report', staff_role_resource())) { ?>
                  <select id="staff_id" class="form-control" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.dashboard_employee'); ?>" name="S">
                    <option value="all">All Employees</option>
                    <?php foreach ($staff_info as $_user) { ?>
                      <option value="<?= uencode($_user['user_id']) ?>">
                        <?= $_user['first_name'] . ' ' . $_user['last_name']; ?>
                      </option>
                    <?php } ?>
                  </select>
                <?php } else { ?>
                  <select id="staff_id" class="form-control" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.dashboard_employee'); ?>" name="S">
                    <?php foreach ($staff_info as $_user) { ?>
                      <?php if ($usession['sup_user_id'] == $_user['user_id']): ?>
                        <option value="<?= uencode($_user['user_id']) ?>">
                          <?= $_user['first_name'] . ' ' . $_user['last_name']; ?>
                        </option>
                      <?php endif; ?>
                    <?php } ?>
                  </select>
                <?php } ?>
              </div>
              <div class="col">
                <label class="form-label">
                  <?= lang('Payroll.xin_select_month'); ?>
                </label>
                <input class="form-control hr_month_year" placeholder="<?= lang('Payroll.xin_select_month'); ?>" id="month_year" name="M" type="text" value="<?= date('Y-m'); ?>">
              </div>
              <div class="col">
                <label class="form-label">&nbsp;</label>
                <br />
                <button type="submit" class="btn btn-primary"><i data-feather="search"></i></button>
              </div>
            </div>
          </div>
        </div>
        <?= form_close(); ?>
      </div>
    </div>
  </div>
</div>
<div class="card user-profile-list">
  <div class="card-header">
    <h5><?= lang('Attendance.xin_daily_attendance_report'); ?></h5>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table">
        <thead>
          <tr>
            <th style="width:100px;"><?= lang('Main.xin_e_details_date'); ?></th>
            <th style="width:80px;"><?= lang('Main.xin_day'); ?></th>
            <th style="width:120px;"><?= lang('Dashboard.dashboard_employee'); ?></th>
            <th style="width:100px;"><?= lang('Attendance.dashboard_clock_in'); ?></th>
            <th style="width:100px;"><?= lang('Attendance.dashboard_clock_out'); ?></th>
            <th style="width:100px;"><?= lang('Attendance.dashboard_late'); ?></th>
            <th style="width:100px;"><?= lang('Attendance.dashboard_early_leaving'); ?></th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>
<style type="text/css">
  .hide-calendar .ui-datepicker-calendar {
    display: none !important;
  }

  .hide-calendar .ui-priority-secondary {
    display: none !important;
  }
</style>