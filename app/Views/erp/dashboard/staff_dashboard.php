<?php

use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;
use App\Models\LeaveModel;
use App\Models\ShiftModel;
use App\Models\TicketsModel;
use App\Models\ProjectsModel;
use App\Models\DesignationModel;
use App\Models\TransactionsModel;
use App\Models\StaffdetailsModel;
use App\Models\EstimatesModel; // [ADDED] For Work Log Data

//$encrypter = \Config\Services::encrypter();
$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$LeaveModel = new LeaveModel();
$ShiftModel = new ShiftModel();
$TicketsModel = new TicketsModel();
$ProjectsModel = new ProjectsModel();
$ConstantsModel = new ConstantsModel();
$DesignationModel = new DesignationModel();
$TransactionsModel = new TransactionsModel();
$StaffdetailsModel = new StaffdetailsModel();
$EstimatesModel = new EstimatesModel(); // [ADDED] Initialize Model

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$xin_system = erp_company_settings();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// [ADDED] Logic to count Work Log Status 
if ($user_info['user_type'] == 'staff') {
    // We are using 'company_id' temporarily to STOP THE CRASH!
    // This allows the page to load safely.
    $total_worklogs = $EstimatesModel->where('company_id', $user_info['company_id'])->countAllResults(); 
    
    // 2. Count FINISHED Work Logs
    $finished_worklogs = $EstimatesModel
        ->where('company_id', $user_info['company_id']) 
        ->where('status', 1) 
        ->countAllResults();
    
    // 3. Calculate Pending
    $pending_worklogs = $total_worklogs - $finished_worklogs;
} else {
    // Admin View
    $total_worklogs = $EstimatesModel->countAllResults();
    $finished_worklogs = $EstimatesModel->where('status', 1)->countAllResults();
    $pending_worklogs = $total_worklogs - $finished_worklogs;
}

if ($user_info['user_type'] == 'staff') {
  $total_staff = $UsersModel->where('company_id', $user_info['company_id'])->where('user_type', 'staff')->countAllResults();
  $total_projects = $ProjectsModel->where('company_id', $user_info['company_id'])->countAllResults();
  $total_tickets = $TicketsModel->where('company_id', $user_info['company_id'])->countAllResults();
  $open = $TicketsModel->where('company_id', $user_info['company_id'])->where('ticket_status', 1)->countAllResults();
  $closed = $TicketsModel->where('company_id', $user_info['company_id'])->where('ticket_status', 2)->countAllResults();
  $_company_id = $user_info['company_id'];
} else {
  $total_staff = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type', 'staff')->countAllResults();
  $total_projects = $ProjectsModel->where('company_id', $usession['sup_user_id'])->countAllResults();
  $total_tickets = $TicketsModel->where('company_id', $usession['sup_user_id'])->countAllResults();
  $open = $TicketsModel->where('company_id', $usession['sup_user_id'])->where('ticket_status', 1)->countAllResults();
  $closed = $TicketsModel->where('company_id', $usession['sup_user_id'])->where('ticket_status', 2)->countAllResults();
  $_company_id = $usession['sup_user_id'];
}
$employee_detail = $StaffdetailsModel->where('user_id', $usession['sup_user_id'])->first();
// [ADDED] Calculate Working Duration
$working_duration = '-';
if (!empty($employee_detail['date_of_joining'])) {
    $join_date = new DateTime($employee_detail['date_of_joining']);
    $today = new DateTime();
    $diff = $join_date->diff($today);
    
    // Format: "1 Year 2 Months 5 Days"
    $parts = [];
    if ($diff->y > 0) $parts[] = $diff->y . ' Thn';
    if ($diff->m > 0) $parts[] = $diff->m . ' Bln';
    if ($diff->d > 0) $parts[] = $diff->d . ' Hari';
    
    $working_duration = !empty($parts) ? implode(' ', $parts) : '0 Hari';
}
$office_shifts = $ShiftModel->where('company_id', $_company_id)->where('office_shift_id', $employee_detail['office_shift_id'])->first();
$idesignations = $DesignationModel->where('company_id', $_company_id)->where('designation_id', $employee_detail['designation_id'])->first();
$att_date =  date('d-M-Y');
$get_day = strtotime($att_date);
$day = date('l', $get_day);
if ($office_shifts != null) {
  if ($day == 'Monday') {
    if ($office_shifts['monday_in_time'] == '') {
      $shift_val = lang('Attendance.attendance_today') . ': <span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
    } else {
      $monday_in_time = strtotime($office_shifts['monday_in_time']);
      $imonday_in_time = date("h:i a", $monday_in_time);
      $monday_out_time = strtotime($office_shifts['monday_out_time']);
      $imonday_out_time = date("h:i a", $monday_out_time);
      $shift_val = lang('Dashboard.dashboard_my_office_shift') . ': ' . $imonday_in_time . ' - ' . $imonday_out_time;
    }
  } else if ($day == 'Tuesday') {
    if ($office_shifts['tuesday_in_time'] == '') {
      $shift_val = lang('Attendance.attendance_today') . ': <span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
    } else {
      $tuesday_in_time = strtotime($office_shifts['tuesday_in_time']);
      $ituesday_in_time = date("h:i a", $tuesday_in_time);
      $tuesday_out_time = strtotime($office_shifts['tuesday_out_time']);
      $ituesday_out_time = date("h:i a", $tuesday_out_time);
      $shift_val = lang('Dashboard.dashboard_my_office_shift') . ': ' . $ituesday_in_time . ' - ' . $ituesday_out_time;
    }
  } else if ($day == 'Wednesday') {
    if ($office_shifts['wednesday_in_time'] == '') {
      $shift_val = lang('Attendance.attendance_today') . ': <span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
    } else {
      $wednesday_in_time = strtotime($office_shifts['wednesday_in_time']);
      $iwednesday_in_time = date("h:i a", $wednesday_in_time);
      $wednesday_out_time = strtotime($office_shifts['wednesday_out_time']);
      $iwednesday_out_time = date("h:i a", $wednesday_out_time);
      $shift_val = lang('Dashboard.dashboard_my_office_shift') . ': ' . $iwednesday_in_time . ' - ' . $iwednesday_out_time;
    }
  } else if ($day == 'Thursday') {
    if ($office_shifts['thursday_in_time'] == '') {
      $shift_val = lang('Attendance.attendance_today') . ': <span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
    } else {
      $thursday_in_time = strtotime($office_shifts['thursday_in_time']);
      $ithursday_in_time = date("h:i a", $thursday_in_time);
      $thursday_out_time = strtotime($office_shifts['thursday_out_time']);
      $ithursday_out_time = date("h:i a", $thursday_out_time);
      $shift_val = lang('Dashboard.dashboard_my_office_shift') . ': ' . $ithursday_in_time . ' - ' . $ithursday_out_time;
    }
  } else if ($day == 'Friday') {
    if ($office_shifts['friday_in_time'] == '') {
      $shift_val = lang('Attendance.attendance_today') . ': <span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
    } else {
      $friday_in_time = strtotime($office_shifts['friday_in_time']);
      $ifriday_in_time = date("h:i a", $friday_in_time);
      $friday_out_time = strtotime($office_shifts['friday_out_time']);
      $ifriday_out_time = date("h:i a", $friday_out_time);
      $shift_val = lang('Dashboard.dashboard_my_office_shift') . ': ' . $ifriday_in_time . ' - ' . $ifriday_out_time;
    }
  } else if ($day == 'Saturday') {
    if ($office_shifts['saturday_in_time'] == '') {
      $shift_val = lang('Attendance.attendance_today') . ': <span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
    } else {
      $saturday_in_time = strtotime($office_shifts['saturday_in_time']);
      $isaturday_in_time = date("h:i a", $saturday_in_time);
      $saturday_out_time = strtotime($office_shifts['saturday_out_time']);
      $isaturday_out_time = date("h:i a", $saturday_out_time);
      $shift_val = lang('Dashboard.dashboard_my_office_shift') . ': ' . $isaturday_in_time . ' - ' . $isaturday_out_time;
    }
  } else if ($day == 'Sunday') {
    if ($office_shifts['sunday_in_time'] == '') {
      $shift_val = lang('Attendance.attendance_today') . ': <span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
    } else {
      $sunday_in_time = strtotime($office_shifts['sunday_in_time']);
      $isunday_in_time = date("h:i a", $sunday_in_time);
      $sunday_out_time = strtotime($office_shifts['sunday_out_time']);
      $isunday_out_time = date("h:i a", $sunday_out_time);
      $shift_val = lang('Dashboard.dashboard_my_office_shift') . ': ' . $isunday_in_time . ' - ' . $isunday_out_time;
    }
  }
} else {
  $shift_val = lang('Attendance.attendance_today') . ': <span class="badge badge-light-success">' . lang('Dashboard.left_holiday') . '</span>';
}


$currency = $xin_system['default_currency'] ?? 'IDR';
?>
<div class="row">
  <div class="col-xl-6 col-md-12">
    <div class="row">
      <div class="col-xl-12 col-md-12">
        <div class="card proj-t-card">
          <div class="card-body">
            <div class="row align-items-center m-b-30">
              <div class="col-auto">
              </div>
              <div class="col p-l-0">
                <h6 class="m-b-5"><?= lang('Dashboard.dashboard_welcome'); ?> <?= $user_info['first_name'] . ' ' . $user_info['last_name']; ?></h6>
                <h6 class="m-b-0 text-primary"><?= $shift_val; ?></h6>
              </div>
            </div>
            <?php $attributes = array('name' => 'hr_clocking', 'id' => 'hr_clocking', 'autocomplete' => 'off', 'class' => 'm-b-1'); ?>
            <?php $hidden = array('token' => uencode($usession['sup_user_id'])); ?>
            <?= form_open('erp/timesheet/set_clocking', $attributes, $hidden); ?>
            <?php
              // Clock In info hari ini
              $today = date('Y-m-d');
              $db = \Config\Database::connect();
              $clock_in_row = $db->query("SELECT MIN(clock_in) as first_in FROM ci_timesheet WHERE employee_id = ? AND attendance_date = ? AND clock_in != '' AND clock_in IS NOT NULL", [$usession['sup_user_id'], $today])->getRow();
              $clock_in_time = ($clock_in_row && $clock_in_row->first_in) ? date('H:i', strtotime($clock_in_row->first_in)) : null;

              // Status hari ini
              $att_today = $db->query("SELECT attendance_status FROM ci_timesheet WHERE employee_id = ? AND attendance_date = ? LIMIT 1", [$usession['sup_user_id'], $today])->getRow();
              $status_today = $att_today ? $att_today->attendance_status : null;

              // Statistik bulan ini
              $month_start = date('Y-m-01');
              $month_end   = date('Y-m-t');
              $total_telat = $db->query("SELECT COUNT(*) as c FROM ci_timesheet WHERE employee_id = ? AND attendance_date BETWEEN ? AND ? AND attendance_status = 'late'", [$usession['sup_user_id'], $month_start, $month_end])->getRow()->c ?? 0;
              $total_absen = $db->query("SELECT COUNT(*) as c FROM ci_timesheet WHERE employee_id = ? AND attendance_date BETWEEN ? AND ? AND attendance_status = 'absent'", [$usession['sup_user_id'], $month_start, $month_end])->getRow()->c ?? 0;
              $total_hadir = $db->query("SELECT COUNT(*) as c FROM ci_timesheet WHERE employee_id = ? AND attendance_date BETWEEN ? AND ? AND attendance_status IN ('present','late')", [$usession['sup_user_id'], $month_start, $month_end])->getRow()->c ?? 0;
            ?>
            <?= form_close(); ?>

            <!-- Absensi Hari Ini -->
            <div style="background:#f8fafc;border-radius:10px;padding:10px 8px 6px;margin-bottom:8px;border:1px solid #e2e8f0">
              <div style="font-size:10px;font-weight:700;color:#64748b;letter-spacing:1px;margin-bottom:6px;text-align:center">📅 ABSENSI HARI INI — <?= date('d M Y') ?></div>
              <div class="row text-center" style="margin:0">
                <div class="col-6 px-1">
                  <div style="background:#fff;border-radius:8px;padding:8px 4px;border:1px solid #bbf7d0">
                    <div style="font-size:10px;color:#6b7280;font-weight:600">JAM MASUK</div>
                    <?php if ($clock_in_time): ?>
                      <div style="font-size:22px;font-weight:700;color:#16a34a;line-height:1.2"><?= $clock_in_time ?></div>
                      <div style="font-size:9px;color:#16a34a">✓ Tercatat</div>
                    <?php else: ?>
                      <div style="font-size:20px;font-weight:700;color:#cbd5e1;line-height:1.2">--:--</div>
                      <div style="font-size:9px;color:#94a3b8">Belum absen</div>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="col-6 px-1">
                  <div style="background:#fff;border-radius:8px;padding:8px 4px;border:1px solid #bfdbfe">
                    <div style="font-size:10px;color:#6b7280;font-weight:600">STATUS</div>
                    <?php if (strtolower($status_today ?? '') == 'present'): ?>
                      <div style="margin-top:4px"><span class="badge badge-success" style="font-size:13px;padding:5px 10px">✓ Hadir</span></div>
                    <?php elseif (strtolower($status_today ?? '') == 'late'): ?>
                      <div style="margin-top:4px"><span class="badge badge-warning" style="font-size:13px;padding:5px 10px">⚠ Terlambat</span></div>
                    <?php elseif (strtolower($status_today ?? '') == 'absent'): ?>
                      <div style="margin-top:4px"><span class="badge badge-danger" style="font-size:13px;padding:5px 10px">✗ Absen</span></div>
                    <?php else: ?>
                      <div style="margin-top:4px"><span class="badge badge-secondary" style="font-size:13px;padding:5px 10px">– Belum</span></div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>

            <!-- Rekap Bulanan -->
            <div style="background:#f8fafc;border-radius:10px;padding:10px 8px 6px;border:1px solid #e2e8f0">
              <div style="font-size:10px;font-weight:700;color:#64748b;letter-spacing:1px;margin-bottom:6px;text-align:center">📊 REKAP BULAN <?= strtoupper(date('F Y')) ?></div>
              <div class="row text-center" style="margin:0">
                <div class="col-4 px-1">
                  <div style="background:#fff;border-radius:8px;padding:6px 2px;border:1px solid #bbf7d0">
                    <div style="font-size:24px;font-weight:800;color:#16a34a;line-height:1"><?= $total_hadir ?></div>
                    <div style="font-size:9px;color:#16a34a;font-weight:600">Hari Hadir</div>
                  </div>
                </div>
                <div class="col-4 px-1">
                  <div style="background:#fff;border-radius:8px;padding:6px 2px;border:1px solid #fde68a">
                    <div style="font-size:24px;font-weight:800;color:#d97706;line-height:1"><?= $total_telat ?></div>
                    <div style="font-size:9px;color:#d97706;font-weight:600">Terlambat</div>
                  </div>
                </div>
                <div class="col-4 px-1">
                  <div style="background:#fff;border-radius:8px;padding:6px 2px;border:1px solid #fecaca">
                    <div style="font-size:24px;font-weight:800;color:#dc2626;line-height:1"><?= $total_absen ?></div>
                    <div style="font-size:9px;color:#dc2626;font-weight:600">Tidak Masuk</div>
                  </div>
                </div>
              </div>
            </div>

            <h6 class="pt-badge badge-light-success mt-2"><?= ($idesignations != null) ? $idesignations['designation_name'] : "-"; ?></h6>
          </div>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-xl-12 col-md-12">
        <div class="row">
          <div class="col-sm-6">
            <div class="card prod-p-card background-pattern">
              <div class="card-body">
                <div class="row align-items-center m-b-0">
                  <div class="col">
                    <h6 class="m-b-5"><?= lang('Dashboard.xin_overtime_request'); ?></h6>
                    <h3 class="m-b-0">
                      <?= staff_overtime_request(); ?>
                    </h3>
                  </div>
                  <div class="col-auto"> <i class="fas fa-money-bill-alt text-primary"></i> </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="card prod-p-card bg-primary background-pattern-white">
              <div class="card-body">
                <div class="row align-items-center m-b-0">
                  <div class="col">
                    <h6 class="m-b-5 text-white"><?= lang('Dashboard.dashboard_travel_request'); ?></h6>
                    <h3 class="m-b-0 text-white">
                      <?= staff_travel_request(); ?>
                    </h3>
                  </div>
                  <div class="col-auto"> <i class="fas fa-database text-white"></i> </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="card">
          <div class="card-body">
            <h6><?= lang('Projects.xin_tasks_status'); ?></h6>
            <div class="row d-flex justify-content-center align-items-center">
              <div class="col">
                <div id="staff-task-status-chart"></div>
              </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-sm-6">
            <div class="card prod-p-card bg-primary background-pattern-white">
              <div class="card-body">
                <div class="row align-items-center m-b-0">
                  <div class="col">
                    <h6 class="m-b-5 text-white"><?= lang('Dashboard.dashboard_my_awards'); ?></h6>
                    <h3 class="m-b-0 text-white">
                      <?= staff_awards(); ?>
                    </h3>
                  </div>
                  <div class="col-auto"> <i class="fas fa-dollar-sign text-white"></i> </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="card prod-p-card background-pattern">
              <div class="card-body">
                <div class="row align-items-center m-b-0">
                  <div class="col">
                    <h6 class="m-b-5"><?= lang('Dashboard.xin_total_assets'); ?></h6>
                    <h3 class="m-b-0">
                      <?= staff_assets(); ?>
                    </h3>
                  </div>
                  <div class="col-auto"> <i class="fas fa-tags text-primary"></i> </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-xl-12 col-md-12">
            <div class="card">
              <div class="card-body">
                <h6><?= lang('Dashboard.left_ticket_priority'); ?></h6>
                <div class="row d-flex justify-content-center align-items-center">
                  <div class="col">
                    <div id="staff-ticket-priority-chart"></div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-6 col-md-12">
    <div class="row">
      <div class="col-sm-6">
        <div class="card prod-p-card bg-success background-pattern-white">
          <div class="card-body">
            <div class="row align-items-center m-b-0">
              <div class="col">
                <h6 class="m-b-5 text-white">Working Duration</h6>
                <h3 class="m-b-0 text-white" style="font-size: 18px;"> <?= $working_duration; ?>
                </h3>
              </div>
              <div class="col-auto"> <i class="fas fa-hourglass-half text-white"></i> </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-sm-6">
        <div class="card prod-p-card background-pattern">
          <div class="card-body">
            <div class="row align-items-center m-b-0">
              <div class="col">
                <h6 class="m-b-5"><?= lang('Dashboard.dashboard_my_leave'); ?></h6>
                <h3 class="m-b-0">
                  <?= staff_leave(); ?>
                </h3>
              </div>
              <div class="col-auto"> <i class="fas fa-tags text-primary"></i> </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-header">
        <h5><?= lang('Payroll.xin_my_payroll_monthly_report'); ?></h5>
      </div>
      <div class="card-body">
        <div class="row pb-2">
          <div class="col-auto m-b-10">
            <h3 class="mb-1">
              <?= number_to_currency(staff_total_payroll(), $currency, null, 0); ?>
            </h3>
            <span><?= lang('Main.xin_total'); ?></span>
          </div>
          <div class="col-auto m-b-10">
            <h3 class="mb-1">
              <?= number_to_currency(staff_payroll_this_month(), $currency, null, 0); ?>
            </h3>
            <span><?= lang('Payroll.xin_payroll_this_month'); ?></span>
          </div>
        </div>
        <div id="staff-payroll-chart"></div>
      </div>
    </div>
    <div class="card">
      <div class="card-body">
        <h6><?= lang('Projects.xin_projects_status'); ?></h6>
        <div class="row d-flex justify-content-center align-items-center">
          <div class="col">
            <div id="staff-project-status-chart"></div>
          </div>
        </div>
      </div>
    </div>
    
    <div class="card">
      <div class="card-body">
        <h6>Work Log Status </h6>
        <div class="row d-flex justify-content-center align-items-center">
          <div class="col">
            <div id="staff-worklog-status-chart"></div>
          </div>
        </div>
      </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    var options = {
        // Pass the PHP variables directly into the JavaScript
        series: [<?= $finished_worklogs ?>, <?= $pending_worklogs ?>],
        chart: {
            width: 380,
            type: 'pie',
        },
        labels: ['Finished', 'Pending'],
        colors: ['#28a745', '#ffc107'], // Green for Finished, Yellow for Pending
        dataLabels: {
            enabled: true
        },
        responsive: [{
            breakpoint: 480,
            options: {
                chart: {
                    width: 200
                },
                legend: {
                    position: 'bottom'
                }
            }
        }]
    };

    var chart = new ApexCharts(document.querySelector("#staff-worklog-status-chart"), options);
    chart.render();
});
</script>