<style type="text/css">
tr .overlay-edit {
    display: inline-flex !important;
    position: relative !important;
    opacity: 0 !important;
    transition: all 0.2s ease-in-out;
    vertical-align: middle;
    margin-left: 10px;
    background: transparent !important;
    box-shadow: none !important;
    padding: 0 !important;
    top: auto !important;
    right: auto !important;
    z-index: 9;
}
tr:hover .overlay-edit {
    opacity: 1 !important;
}
.overlay-edit .btn {
    margin: 0 2px;
    padding: 5px 8px !important;
}
</style>
<?php

use App\Models\MainModel;
use App\Models\UsersModel;
use App\Models\TimesheetModel;

$MainModel = new MainModel();
$UsersModel = new UsersModel();
$TimesheetModel = new TimesheetModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');

$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user['user_type'] == 'staff') {
  $staff_info = $UsersModel->where('company_id', $user['company_id'])->where('user_type', 'staff')->findAll();
} elseif ($user['user_type'] == 'super_user') {
  $staff_info = $UsersModel->where('user_type', 'staff')->findAll();
} else {
  $staff_info = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type', 'staff')->findAll();
}
// ==============================================================
?>
<?php if (in_array('attendance', staff_role_resource()) || in_array('timesheet', staff_role_resource()) || in_array('upattendance1', staff_role_resource()) || in_array('monthly_time', staff_role_resource()) || in_array('overtime_req1', staff_role_resource()) || $user['user_type'] == 'company' || $user['user_type'] == 'super_user') { ?>
  <div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
      <?php if (in_array('attendance', staff_role_resource()) || in_array('timesheet', staff_role_resource()) || in_array('upattendance1', staff_role_resource()) || in_array('monthly_time', staff_role_resource()) || in_array('overtime_req1', staff_role_resource()) || $user['user_type'] == 'company' || $user['user_type'] == 'super_user') { ?>
        <li class="nav-item active"> <a href="<?= site_url('erp/attendance-list'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-clock"></span>
            <?= lang('Dashboard.left_attendance'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_view'); ?>
              <?= lang('Dashboard.left_attendance'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('upattendance1', staff_role_resource()) || $user['user_type'] == 'company' || $user['user_type'] == 'super_user') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/manual-attendance'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-edit"></span>
            <?= lang('Dashboard.left_update_attendance'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_add_edit'); ?>
              <?= lang('Dashboard.left_attendance'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('attendance', staff_role_resource()) || in_array('timesheet', staff_role_resource()) || in_array('upattendance1', staff_role_resource()) || in_array('monthly_time', staff_role_resource()) || in_array('overtime_req1', staff_role_resource()) || $user['user_type'] == 'company' || $user['user_type'] == 'super_user') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/monthly-attendance'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
            <?= lang('Dashboard.xin_month_timesheet_title'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_view'); ?>
              <?= lang('Dashboard.xin_month_timesheet_title'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('overtime_req1', staff_role_resource()) || $user['user_type'] == 'company' || $user['user_type'] == 'super_user') { ?>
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

<!-- Rekap Kehadiran Bulan Ini -->
<div class="card" style="border:1px solid #ccc; padding:20px; border-radius:10px; background:#f9f9f9; margin-bottom: 20px;">
  <div style="display:flex; align-items:center; justify-content:space-between; cursor:pointer; user-select:none;" id="toggleAttendanceHeader">
    <h4 style="margin:0; display:flex; align-items:center; gap:8px;">Persentase Kehadiran Bulan Ini</h4>
    <div style="display:flex; align-items:center; gap:10px;" class="header-controls">
      <select id="attendanceDeptFilter" class="form-control form-control-sm" style="width:auto; min-width:240px; font-size:12.5px; font-weight:600; border-radius:6px; border:1px solid #ccc; height:31px; padding:2px 30px 2px 10px; cursor:pointer;">
        <option value="all">VIEW ALL</option>
        <option value="ISKOM SARANA NUSANTARA" <?= ($default_department === 'ISKOM SARANA NUSANTARA') ? 'selected' : '' ?>>ISKOM SARANA NUSANTARA</option>
        <option value="BUDI LUHUR" <?= ($default_department === 'BUDI LUHUR') ? 'selected' : '' ?>>BUDI LUHUR</option>
      </select>
      <button class="btn btn-sm btn-link text-secondary p-0" style="font-size:16px; text-decoration:none;" type="button">
        <i class="fas fa-chevron-up" id="toggleAttendanceIcon" style="transition: transform 0.2s;"></i>
      </button>
    </div>
  </div>

  <div id="attendanceContent" style="margin-top:15px;">
    <?php if (!empty($staff_attendances)): ?>
      <div class="row mt-2">
        <?php foreach ($staff_attendances as $sa): ?>
          <?php
            $pct    = $sa['percent'];
            $done   = $sa['done'];
            $target = $sa['target'];
            // Normalisasi nama departemen untuk filter client-side
            $sa_dept = $sa['department'];
            $sa_normalized = '';
            if (!empty($sa_dept)) {
                if (stripos($sa_dept, 'ISKOM') !== false) {
                    $sa_normalized = 'ISKOM SARANA NUSANTARA';
                } elseif (stripos($sa_dept, 'BUDI LUHUR') !== false) {
                    $sa_normalized = 'BUDI LUHUR';
                }
            }
            // Color based on attendance percentage
            $color  = $pct >= 90 ? '#28a745' : ($pct >= 75 ? '#fd7e14' : '#dc3545');
            $photo  = $sa['photo'];
            $fallback = 'https://ui-avatars.com/api/?name=' . urlencode($sa['name']) . '&background=random&color=fff&rounded=true';
            if (!$photo || $photo === 'default.png') {
                $imgSrc = $fallback;
            } elseif (str_starts_with($photo, 'http')) {
                $imgSrc = $photo;
            } else {
                $imgSrc = base_url('uploads/users/thumb/' . $photo);
            }
          ?>
          <div class="col-md-4 col-sm-6 mb-3 staff-card" data-dept="<?= esc($sa_normalized) ?>">
            <div style="background:white; border:1px solid <?= $color ?>55; border-radius:10px; padding:12px;">
              <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
                <img src="<?= $imgSrc ?>"
                     onerror="this.onerror=null;this.src='<?= $fallback ?>'"
                     style="width:32px;height:32px;border-radius:50%;object-fit:cover;border:2px solid <?= $color ?>;">
                <div style="flex:1; min-width:0;">
                  <div style="font-weight:600; font-size:13px; color:#1e293b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= esc($sa['name']) ?></div>
                  <div style="font-size:11px; color:#64748b;"><?= $done ?> / <?= $target ?> hari hadir</div>
                </div>
                <div style="font-weight:700; font-size:15px; color:<?= $color ?>; flex-shrink:0;"><?= $pct ?>%</div>
              </div>
              <div style="background:#e9ecef; border-radius:99px; height:7px; overflow:hidden;">
                <div style="width:<?= $pct ?>%; background:<?= $color ?>; height:100%; border-radius:99px;"></div>
              </div>
              <div style="margin-top:5px; font-size:11px; color:<?= $color ?>; text-align:right; font-weight: 600;">
                <?php if ($pct >= 90): ?>✅ Absensi Bagus
                <?php elseif ($pct >= 75): ?>⚠️ Cukup
                <?php else: ?>❌ Kurang
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="text-muted text-center py-3">Belum ada data kehadiran untuk bulan ini.</div>
    <?php endif; ?>
  </div>
</div>

<script>
  $(document).ready(function() {
    let isCollapsed = localStorage.getItem('attendance_collapsed') === 'true';
    if (isCollapsed) {
      $('#attendanceContent').hide();
      $('#toggleAttendanceIcon').css('transform', 'rotate(180deg)');
    }

    // Toggle collapse/expand header
    $('#toggleAttendanceHeader').on('click', function() {
      $('#attendanceContent').slideToggle(200, function() {
        let nowCollapsed = !$(this).is(':visible');
        localStorage.setItem('attendance_collapsed', nowCollapsed);
        if (nowCollapsed) {
          $('#toggleAttendanceIcon').css('transform', 'rotate(180deg)');
        } else {
          $('#toggleAttendanceIcon').css('transform', 'rotate(0deg)');
        }
      });
    });

    // Cegah event click di dropdown memicu slideToggle header
    $('#attendanceDeptFilter').on('click', function(e) {
      e.stopPropagation();
    });

    // Fungsi filter departemen harian
    function filterAttendanceDept() {
      let selectedVal = $('#attendanceDeptFilter').val();
      if (selectedVal === 'all') {
        $('.staff-card').show();
      } else {
        $('.staff-card').each(function() {
          let cardDept = $(this).data('dept');
          if (cardDept === selectedVal) {
            $(this).show();
          } else {
            $(this).hide();
          }
        });
      }
    }

    // Jalankan filter saat halaman pertama kali dibuka
    filterAttendanceDept();

    // Jalankan filter saat nilai dropdown berubah
    $('#attendanceDeptFilter').on('change', function() {
      filterAttendanceDept();
    });
  });
</script>

<!-- Filter Rentang Tanggal & Pencarian Nama (Task #5960) -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="d-flex align-items-center gap-2 flex-wrap" style="gap:10px;">
      <div style="flex:1; min-width:200px;">
        <div class="input-group input-group-sm">
          <div class="input-group-prepend">
            <span class="input-group-text bg-light border-right-0" style="border-radius:8px 0 0 8px; border-color:#e2e8f0;"><i class="feather icon-search text-muted"></i></span>
          </div>
          <input type="text" id="filter_search_name" class="form-control form-control-sm border-left-0" placeholder="Cari nama karyawan..." style="border-radius:0 8px 8px 0;border-color:#e2e8f0;font-size:13px;height:38px;" />
        </div>
      </div>
      <div style="width:160px;">
        <input type="date" id="filter_start_date" class="form-control form-control-sm" title="Tanggal Mulai" style="border-radius:8px;padding:6px 12px;border:1.5px solid #e2e8f0;font-size:13px;height:38px;" />
      </div>
      <span class="text-muted font-weight-bold" style="font-size:12px;">s/d</span>
      <div style="width:160px;">
        <input type="date" id="filter_end_date" class="form-control form-control-sm" title="Tanggal Akhir" style="border-radius:8px;padding:6px 12px;border:1.5px solid #e2e8f0;font-size:13px;height:38px;" />
      </div>
      <button type="button" id="btn_apply_filter" class="btn btn-primary btn-sm" style="border-radius:8px;padding:7px 16px;font-weight:600;height:38px;">
        <i class="feather icon-filter mr-1"></i>Filter
      </button>
      <button type="button" id="btn_reset_filter" class="btn btn-light btn-sm" style="border-radius:8px;padding:7px 14px;font-weight:600;height:38px;border:1px solid #e2e8f0;">
        <i class="feather icon-refresh-cw mr-1"></i>Reset
      </button>
    </div>
  </div>
</div>

<div class="card user-profile-list">
  <div id="accordion">
    <div class="card-header">
      <h5>
        <?= lang('Attendance.xin_daily_attendance_report'); ?>
      </h5>
    </div>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table">
        <thead>
          <tr>
            <th><?= lang('Dashboard.dashboard_employee'); ?></th>
            <th><i class="feather icon-calendar mr-1"></i> <?= lang('Main.xin_e_details_date'); ?></th>
            <th><?= lang('Main.dashboard_xin_status'); ?></th>
            <th><i class="feather icon-clock mr-1"></i> Clock In</th>
            <th><i class="feather icon-clock mr-1"></i> Clock Out</th>
            <th>Break Out</th>
            <th>Break In</th>
            <th><?= lang('Attendance.dashboard_late'); ?></th>
            <th><?= lang('Attendance.dashboard_early_leaving'); ?></th>
            <th><?= lang('Attendance.dashboard_total_work'); ?></th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>

<script>
$(document).ready(function(){
  // Baca URL params
  var urlParams = new URLSearchParams(window.location.search);
  var filterDate  = urlParams.get('date')  || '';
  var filterStaff = urlParams.get('staff') || '';

  if (filterDate) {
    $('#filter_start_date').val(filterDate);
    $('#filter_end_date').val(filterDate);
  }

  if (filterDate || filterStaff) {
    // Tunggu DataTable di-init oleh global JS, lalu reload dengan filter
    var checkDT = setInterval(function(){
      if ($.fn.dataTable && $.fn.dataTable.isDataTable('#xin_table')) {
        clearInterval(checkDT);
        
        var baseUrl = '<?= site_url("erp/timesheet/update_attendance_list") ?>';
        var params  = [];
        if (filterDate)  params.push('date='  + encodeURIComponent(filterDate));
        if (filterStaff) params.push('staff=' + encodeURIComponent(filterStaff));
        var ajaxUrl = baseUrl + '?' + params.join('&');

        var dt = $('#xin_table').DataTable();
        dt.ajax.url(ajaxUrl).load();
      }
    }, 300);
  }

  // Terapkan filter rentang tanggal & pencarian nama
  $('#btn_apply_filter').on('click', function() {
    var searchName = $('#filter_search_name').val().trim();
    var startDate  = $('#filter_start_date').val();
    var endDate    = $('#filter_end_date').val();

    var baseUrl = '<?= site_url("erp/timesheet/update_attendance_list") ?>';
    var params  = [];
    if (searchName) params.push('search_name=' + encodeURIComponent(searchName));
    if (startDate)  params.push('start_date='  + encodeURIComponent(startDate));
    if (endDate)    params.push('end_date='    + encodeURIComponent(endDate));
    var ajaxUrl = baseUrl + (params.length ? '?' + params.join('&') : '');

    if ($.fn.dataTable && $.fn.dataTable.isDataTable('#xin_table')) {
      var dt = $('#xin_table').DataTable();
      dt.ajax.url(ajaxUrl).load();
    }
  });

  // Reset filter
  $('#btn_reset_filter').on('click', function() {
    $('#filter_search_name').val('');
    $('#filter_start_date').val('');
    $('#filter_end_date').val('');
    var baseUrl = '<?= site_url("erp/timesheet/update_attendance_list") ?>';
    if ($.fn.dataTable && $.fn.dataTable.isDataTable('#xin_table')) {
      var dt = $('#xin_table').DataTable();
      dt.ajax.url(baseUrl).load();
    }
  });

  // Enter to filter
  $('#filter_search_name').on('keypress', function(e) {
    if (e.which === 13) {
      $('#btn_apply_filter').click();
    }
  });
  
  // Re-init tooltips on every draw
  $('#xin_table').on('draw.dt', function() {
      $('[data-toggle="tooltip"]').tooltip();
  });
});
</script>
