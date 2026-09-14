<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\TimesheetModel;
use App\Models\ShiftModel;
use App\Models\StaffdetailsModel;
use App\Models\DesignationModel;
use App\Models\DepartmentModel;

$SystemModel      = new SystemModel();
$UsersModel       = new UsersModel();
$TimesheetModel   = new TimesheetModel();
$ShiftModel       = new ShiftModel();
$StaffdetailsModel= new StaffdetailsModel();
$DesignationModel = new DesignationModel();
$DepartmentModel  = new DepartmentModel();

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$request  = \Config\Services::request();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$user_type = $user_info['user_type'] ?? '';
$cid       = ($user_type === 'company') ? $usession['sup_user_id'] : $user_info['company_id'];

// ── Filter bulan & tahun & staff ──────────────────────────────────
$sel_month  = $request->getGet('month') ?? date('m');
$sel_year   = $request->getGet('year')  ?? date('Y');
$sel_staff  = $request->getGet('staff') ?? 'all';
$date_start = $sel_year . '-' . $sel_month . '-01';
$date_end   = date('Y-m-t', strtotime($date_start));
$days_in_month = (int) date('t', strtotime($date_start));

// ── List staff ────────────────────────────────────────────────────
if ($user_type === 'staff') {
    $all_staff = [$user_info];
    $sel_staff = $usession['sup_user_id'];
} elseif ($user_type === 'super_user') {
    $all_staff = $UsersModel->where('user_type', 'staff')->findAll();
} else {
    $all_staff = $UsersModel->where('company_id', $cid)->where('user_type', 'staff')->findAll();
}

$shifts_by_staff = [];
foreach ($all_staff as $s) {
    $emp_id = $s['user_id'];
    $udetail = $StaffdetailsModel->where('user_id', $emp_id)->first();
    $shifts_by_staff[$emp_id] = $udetail ? $ShiftModel->where('office_shift_id', $udetail['office_shift_id'])->first() : null;
}

// ── Ambil data timesheet ──────────────────────────────────────────
// Filter by employee_id IN (...) instead of company_id to ensure fingerprint
// records (which may be stored with any company_id) are always included.
$staff_ids = array_column($all_staff, 'user_id');
$tsBuilder = $TimesheetModel
    ->where('attendance_date >=', $date_start)
    ->where('attendance_date <=', $date_end);
if ($sel_staff !== 'all') {
    $tsBuilder = $tsBuilder->where('employee_id', $sel_staff);
} elseif (!empty($staff_ids)) {
    $tsBuilder = $tsBuilder->whereIn('employee_id', $staff_ids);
}
$all_ts = $tsBuilder->orderBy('attendance_date', 'ASC')->findAll();

// ── Group by staff ────────────────────────────────────────────────
$ts_by_staff = [];
foreach ($all_ts as $ts) {
    $ts_by_staff[$ts['employee_id']][$ts['attendance_date']][] = $ts;
}

// ── Helper: hitung total menit dari string jam / datetime ─────────
$toMinutes = function(string $time, string $date = '', int $emp_id = 0, string $field_type = 'late') use ($shifts_by_staff) {
    if (!$time || $time === '00:00' || $time === '0:00' || $time === '-') return 0;
    
    // Jika formatnya datetime (misal: "2026-07-01 07:51:00")
    if (preg_match('/^\d{4}-\d{2}-\d{2}\s+(.+)$/', $time, $matches)) {
        $time_val = strtotime($time);
        $shift = $shifts_by_staff[$emp_id] ?? null;
        if ($shift && $date) {
            $day_key = strtolower(date('l', strtotime($date)));
            if ($field_type === 'late') {
                $in_time = $shift[$day_key . '_in_time'] ?? null;
                if ($in_time && $in_time !== '00:00:00' && $in_time !== '00:00') {
                    $office_time = strtotime($date . ' ' . $in_time);
                    if ($time_val > $office_time) {
                        return (int)(($time_val - $office_time) / 60);
                    }
                }
            } elseif ($field_type === 'early') {
                $out_time = $shift[$day_key . '_out_time'] ?? null;
                if ($out_time && $out_time !== '00:00:00' && $out_time !== '00:00') {
                    $office_time = strtotime($date . ' ' . $out_time);
                    if ($time_val < $office_time) {
                        return (int)(($office_time - $time_val) / 60);
                    }
                }
            }
        }
        return 0;
    }
    
    // Jika formatnya adalah "1h 30m"
    if (preg_match('/(\d+)h\s*(\d+)m/', $time, $matches)) {
        return (int)$matches[1] * 60 + (int)$matches[2];
    }
    
    // Jika formatnya adalah "HH:i" atau "H:i"
    if (preg_match('/^(\d+):(\d+)(:\d+)?$/', $time, $matches)) {
        return (int)$matches[1] * 60 + (int)$matches[2];
    }
    
    return 0;
};

function minutesToHM(int $m): string {
    if ($m <= 0) return '0j 0m';
    return floor($m / 60) . 'j ' . ($m % 60) . 'm';
}

// ── Summary per staff ─────────────────────────────────────────────
$summaries = [];
foreach ($ts_by_staff as $emp_id => $dates) {
    $hadir = 0; $telat = 0; $izin = 0; $sakit = 0; $alfa = 0;
    $total_menit = 0; $total_telat_menit = 0; $total_early_menit = 0;
    foreach ($dates as $date => $rows) {
        foreach ($rows as $r) {
            $status = strtolower($r['attendance_status'] ?? '');
            if (in_array($status, ['present','hadir','present_late','telat'])) $hadir++;
            elseif (in_array($status, ['late','telat'])) { $hadir++; $telat++; }
            elseif (in_array($status, ['leave','izin','cuti'])) $izin++;
            elseif (in_array($status, ['sick','sakit'])) $sakit++;
            elseif (in_array($status, ['absent','alfa','absen'])) $alfa++;
            else $hadir++;
            $total_menit       += $toMinutes($r['total_work'] ?? '', $date, $emp_id, 'work');
            $total_telat_menit += $toMinutes($r['time_late'] ?? '', $date, $emp_id, 'late');
            $total_early_menit += $toMinutes($r['early_leaving'] ?? '', $date, $emp_id, 'early');
        }
    }
    $summaries[$emp_id] = compact('hadir','telat','izin','sakit','alfa','total_menit','total_telat_menit','total_early_menit');
}

// ── Chart data (per hari) ─────────────────────────────────────────
$chart_labels = []; $chart_hadir = []; $chart_telat = [];
for ($d = 1; $d <= $days_in_month; $d++) {
    $date_str = $sel_year . '-' . str_pad($sel_month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($d, 2, '0', STR_PAD_LEFT);
    $chart_labels[] = $d;
    $cnt_hadir = 0; $cnt_telat = 0;
    foreach ($ts_by_staff as $emp_id => $dates) {
        if (isset($dates[$date_str])) {
            foreach ($dates[$date_str] as $r) {
                $cnt_hadir++;
                if ($toMinutes($r['time_late'] ?? '', $date_str, $emp_id, 'late') > 0) $cnt_telat++;
            }
        }
    }
    $chart_hadir[] = $cnt_hadir;
    $chart_telat[] = $cnt_telat;
}

$months_id = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni',
              '07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];

// ── Data untuk Timeline Chart (dynamic JS) ────────────────────────
$js_attendance_data = [];
foreach ($all_staff as $s) {
    $emp_id = $s['user_id'];
    $js_attendance_data[$emp_id] = [
        'name' => esc($s['first_name'] . ' ' . $s['last_name']),
        'records' => []
    ];
}

foreach ($all_ts as $ts) {
    $emp_id = $ts['employee_id'];
    if (!isset($js_attendance_data[$emp_id])) {
        continue;
    }
    
    $parseTime = function($val) {
        if (!$val || $val === '-' || $val === '00:00:00' || $val === '00:00') return null;
        if (preg_match('/^\d{4}-\d{2}-\d{2}\s+(.+)$/', $val, $matches)) {
            $val = $matches[1];
        }
        return date('H:i', strtotime($val));
    };

    $day = (int)date('d', strtotime($ts['attendance_date']));
    $js_attendance_data[$emp_id]['records'][$day] = [
        'clock_in'  => $parseTime($ts['clock_in']),
        'break_out' => $parseTime($ts['break_out']),
        'break_in'  => $parseTime($ts['break_in']),
        'clock_out' => $parseTime($ts['clock_out']),
    ];
}
?>

<?php
// Tab navigation (sama seperti timesheet_attendance.php)
if (in_array('attendance', staff_role_resource()) || in_array('timesheet', staff_role_resource()) || in_array('monthly_time', staff_role_resource()) || $user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user'):
?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/attendance-list'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon feather icon-clock"></span>
        <?= lang('Dashboard.left_attendance'); ?>
        <div class="text-muted small"><?= lang('Main.xin_view'); ?> <?= lang('Dashboard.left_attendance'); ?></div>
      </a>
    </li>
    <?php if (in_array('upattendance1', staff_role_resource()) || $user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user'): ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/manual-attendance'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon feather icon-edit"></span>
        <?= lang('Dashboard.left_update_attendance'); ?>
        <div class="text-muted small"><?= lang('Main.xin_add_edit'); ?> <?= lang('Dashboard.left_attendance'); ?></div>
      </a>
    </li>
    <?php endif; ?>
    <li class="nav-item active">
      <a href="<?= site_url('erp/monthly-attendance'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon feather icon-calendar"></span>
        <?= lang('Dashboard.xin_month_timesheet_title'); ?>
        <div class="text-muted small"><?= lang('Main.xin_view'); ?> <?= lang('Dashboard.xin_month_timesheet_title'); ?></div>
      </a>
    </li>
    <?php if (in_array('overtime_req1', staff_role_resource()) || $user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user'): ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/overtime-request'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon feather icon-plus-square"></span>
        <?= lang('Dashboard.xin_overtime_request'); ?>
        <div class="text-muted small"><?= lang('Main.xin_set_up'); ?> <?= lang('Dashboard.xin_overtime_request'); ?></div>
      </a>
    </li>
    <?php endif; ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<?php endif; ?>

<!-- ══ FILTER BAR ══════════════════════════════════════════════════ -->
<div class="card mb-3">
  <div class="card-body py-3">
    <form method="GET" action="<?= site_url('erp/monthly-attendance') ?>" class="row align-items-end g-2">
      <div class="col-auto">
        <label class="form-label mb-1 text-muted small">Bulan</label>
        <select name="month" class="form-control form-control-sm" style="min-width:120px;">
          <?php foreach ($months_id as $k => $v): ?>
            <option value="<?= $k ?>" <?= $sel_month == $k ? 'selected' : '' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <label class="form-label mb-1 text-muted small">Tahun</label>
        <select name="year" class="form-control form-control-sm" style="min-width:90px;">
          <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
            <option value="<?= $y ?>" <?= $sel_year == $y ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <?php if ($user_info['user_type'] === 'company' || $user_info['user_type'] === 'super_user'): ?>
      <div class="col-auto">
        <label class="form-label mb-1 text-muted small">Staff</label>
        <div style="min-width:220px;">
          <select name="staff" id="filter_staff" class="form-control form-control-sm select2-staff" style="width:100%;">
            <option value="all" <?= $sel_staff === 'all' ? 'selected' : '' ?>>— Semua Staff —</option>
            <?php foreach ($all_staff as $s): ?>
              <option value="<?= $s['user_id'] ?>" <?= $sel_staff == $s['user_id'] ? 'selected' : '' ?>>
                <?= esc($s['first_name'] . ' ' . $s['last_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <?php endif; ?>
      <div class="col-auto">
        <button type="submit" class="btn btn-primary btn-sm">
          <i class="feather icon-filter mr-1"></i> Filter
        </button>
        <a href="<?= site_url('erp/monthly-attendance') ?>" class="btn btn-light btn-sm ml-1">Reset</a>
      </div>
      <div class="col-auto ml-auto">
        <button type="button" onclick="window.print()" class="btn btn-success btn-sm">
          <i class="feather icon-printer mr-1"></i> Print
        </button>
        <button type="button" id="btnExportExcel" class="btn btn-info btn-sm ml-1">
          <i class="feather icon-file mr-1"></i> Excel
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ══ SUMMARY CARDS (per staff) ══════════════════════════════════ -->
<?php if (!empty($summaries)): ?>
<div class="row mb-3" id="summaryCards">
  <?php foreach ($summaries as $emp_id => $s):
    $emp = $UsersModel->find($emp_id);
    if (!$emp) continue;
    $nama = esc($emp['first_name'] . ' ' . $emp['last_name']);
    $foto = staff_profile_photo($emp_id);
    $pct  = $days_in_month > 0 ? round($s['hadir'] / $days_in_month * 100) : 0;
  ?>
  <div class="col-xl-4 col-md-6 mb-3">
    <div class="card h-100 border-0 shadow-sm">
      <div class="card-body pb-2">
        <!-- Header staff -->
        <div class="d-flex align-items-center mb-3">
          <img src="<?= $foto ?>" style="width:42px;height:42px;border-radius:50%;object-fit:cover;" onerror="this.src='<?= base_url('assets/images/placeholder.png') ?>'">
          <div class="ml-3">
            <strong class="d-block" style="font-size:13px;"><?= $nama ?></strong>
            <small class="text-muted"><?= $months_id[$sel_month] ?> <?= $sel_year ?></small>
          </div>
          <div class="ml-auto text-right">
            <span class="badge badge-<?= $pct >= 80 ? 'success' : ($pct >= 60 ? 'warning' : 'danger') ?>"><?= $pct ?>%</span>
          </div>
        </div>
        <!-- Progress bar kehadiran -->
        <div class="progress mb-3" style="height:6px;">
          <div class="progress-bar bg-<?= $pct >= 80 ? 'success' : ($pct >= 60 ? 'warning' : 'danger') ?>" style="width:<?= $pct ?>%"></div>
        </div>
        <!-- Stats grid -->
        <div class="row text-center" style="font-size:12px;">
          <div class="col-4 mb-2">
            <div class="p-2 rounded" style="background:#e8f5e9;">
              <div class="font-weight-bold text-success" style="font-size:18px;"><?= $s['hadir'] ?></div>
              <div class="text-muted">Hadir</div>
            </div>
          </div>
          <div class="col-4 mb-2">
            <div class="p-2 rounded" style="background:#fff3e0;">
              <div class="font-weight-bold text-warning" style="font-size:18px;"><?= $s['telat'] ?></div>
              <div class="text-muted">Telat</div>
            </div>
          </div>
          <div class="col-4 mb-2">
            <div class="p-2 rounded" style="background:#fce4ec;">
              <div class="font-weight-bold text-danger" style="font-size:18px;"><?= $s['alfa'] ?></div>
              <div class="text-muted">Alfa</div>
            </div>
          </div>
          <div class="col-4 mb-2">
            <div class="p-2 rounded" style="background:#e3f2fd;">
              <div class="font-weight-bold text-info" style="font-size:18px;"><?= $s['izin'] ?></div>
              <div class="text-muted">Izin</div>
            </div>
          </div>
          <div class="col-4 mb-2">
            <div class="p-2 rounded" style="background:#f3e5f5;">
              <div class="font-weight-bold text-purple" style="font-size:18px;color:#9c27b0;"><?= $s['sakit'] ?></div>
              <div class="text-muted">Sakit</div>
            </div>
          </div>
          <div class="col-4 mb-2">
            <div class="p-2 rounded" style="background:#e8eaf6;">
              <div class="font-weight-bold" style="font-size:15px;color:#3f51b5;"><?= minutesToHM($s['total_menit']) ?></div>
              <div class="text-muted">Total Jam</div>
            </div>
          </div>
        </div>
        <!-- Telat & Pulang Awal -->
        <?php if ($s['total_telat_menit'] > 0 || $s['total_early_menit'] > 0): ?>
        <div class="d-flex mt-1" style="font-size:11px;gap:8px;">
          <?php if ($s['total_telat_menit'] > 0): ?>
          <span class="badge badge-warning"><i class="feather icon-clock mr-1"></i>Telat: <?= minutesToHM($s['total_telat_menit']) ?></span>
          <?php endif; ?>
          <?php if ($s['total_early_menit'] > 0): ?>
          <span class="badge badge-danger"><i class="feather icon-log-out mr-1"></i>Pulang Awal: <?= minutesToHM($s['total_early_menit']) ?></span>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ══ GRAFIK KEHADIRAN ════════════════════════════════════════════ -->
<div class="card mb-3">
  <div class="card-header">
    <h5><i class="feather icon-bar-chart-2 mr-2"></i>Grafik Kehadiran — <?= $months_id[$sel_month] ?> <?= $sel_year ?></h5>
  </div>
  <div class="card-body">
    <canvas id="chartAttendance" height="80"></canvas>
  </div>
</div>

<!-- ══ TIMELINE PERGERAKAN JAM ABSENSI ════════════════════════════ -->
<div class="card mb-3 shadow-sm border-0">
  <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
    <h5 class="mb-0 text-primary font-weight-bold">
      <i class="feather icon-clock mr-2"></i>Timeline Pergerakan Jam Absensi — <?= $months_id[$sel_month] ?> <?= $sel_year ?>
    </h5>
    <div class="d-flex align-items-center">
      <label class="mr-2 mb-0 text-muted small font-weight-bold">Pilih Staff:</label>
      <div style="min-width:220px;">
        <select id="timelineStaffSelector" class="form-control form-control-sm select2-timeline-staff" style="width:100%;">
          <!-- Dinamis diisi JS -->
        </select>
      </div>
    </div>
  </div>
  <div class="card-body">
    <!-- Legend -->
    <div class="d-flex flex-wrap align-items-center mb-3" style="gap: 15px; font-size: 13px;">
      <span class="d-flex align-items-center">
        <span class="mr-2" style="display:inline-block; width:15px; height:15px; background:linear-gradient(135deg, #81c784, #4caf50); border-radius:3px; box-shadow: 0 2px 4px rgba(76,175,80,0.2);"></span>
        Jam Kerja (Sebelum Istirahat)
      </span>
      <span class="d-flex align-items-center">
        <span class="mr-2" style="display:inline-block; width:15px; height:15px; background:linear-gradient(135deg, #ffb74d, #ff9800); border-radius:3px; box-shadow: 0 2px 4px rgba(255,152,0,0.2);"></span>
        Istirahat (Break)
      </span>
      <span class="d-flex align-items-center">
        <span class="mr-2" style="display:inline-block; width:15px; height:15px; background:linear-gradient(135deg, #4caf50, #2e7d32); border-radius:3px; box-shadow: 0 2px 4px rgba(46,125,50,0.2);"></span>
        Jam Kerja (Setelah Istirahat)
      </span>
    </div>
    <div style="position: relative; height: 600px;">
      <canvas id="chartTimelineAttendance"></canvas>
    </div>
  </div>
</div>

<!-- ══ TABEL DETAIL ════════════════════════════════════════════════ -->
<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between">
    <h5><i class="feather icon-list mr-2"></i>Detail Absensi — <?= $months_id[$sel_month] ?> <?= $sel_year ?></h5>
    <span class="badge badge-primary"><?= count($all_ts) ?> record</span>
  </div>
  <div class="card-body">
    <?php if (empty($all_ts)): ?>
      <div class="text-center text-muted py-5">
        <i class="feather icon-calendar" style="font-size:48px;opacity:.3;"></i>
        <p class="mt-2">Tidak ada data absensi untuk periode ini.</p>
      </div>
    <?php else: ?>
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_tableMonthly">
        <thead>
          <tr>
            <th>Staff</th>
            <th>Tanggal</th>
            <th>Status</th>
            <th>Clock In</th>
            <th>Clock Out</th>
            <th>Telat</th>
            <th>Pulang Awal</th>
            <th>Total Kerja</th>
            <th>Istirahat</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($all_ts as $row):
            $emp = $UsersModel->find($row['employee_id']);
            $nama_emp = $emp ? esc($emp['first_name'] . ' ' . $emp['last_name']) : '-';
            $status = strtolower($row['attendance_status'] ?? 'present');
            $telat_menit = $toMinutes($row['time_late'] ?? '', $row['attendance_date'], $row['employee_id'], 'late');
            $early_menit = $toMinutes($row['early_leaving'] ?? '', $row['attendance_date'], $row['employee_id'], 'early');

            // Warna baris
            if ($telat_menit > 0) $row_class = 'table-warning';
            elseif (in_array($status, ['absent','alfa','absen'])) $row_class = 'table-danger';
            elseif (in_array($status, ['leave','izin','cuti','sick','sakit'])) $row_class = 'table-info';
            else $row_class = '';

            // Badge status
            $status_map = [
              'present' => ['success', 'Hadir'],
              'hadir'   => ['success', 'Hadir'],
              'late'    => ['warning', 'Telat'],
              'telat'   => ['warning', 'Telat'],
              'present_late' => ['warning', 'Hadir (Telat)'],
              'absent'  => ['danger',  'Alfa'],
              'alfa'    => ['danger',  'Alfa'],
              'absen'   => ['danger',  'Alfa'],
              'leave'   => ['info',    'Izin'],
              'izin'    => ['info',    'Izin'],
              'cuti'    => ['info',    'Cuti'],
              'sick'    => ['purple',  'Sakit'],
              'sakit'   => ['purple',  'Sakit'],
            ];
            [$badge_color, $badge_label] = $status_map[$status] ?? ['secondary', ucfirst($status)];
            if ($badge_color === 'purple') $badge_style = 'background:#9c27b0;color:#fff;';
            else $badge_style = '';
          ?>
          <tr class="<?= $row_class ?>">
            <td>
              <?php if ($emp): ?>
              <div class="d-flex align-items-center">
                <img src="<?= staff_profile_photo($row['employee_id']) ?>"
                     style="width:28px;height:28px;border-radius:50%;object-fit:cover;margin-right:6px;"
                     onerror="this.src='<?= base_url('assets/images/placeholder.png') ?>'">
                <?= $nama_emp ?>
              </div>
              <?php else: ?><?= $nama_emp ?><?php endif; ?>
            </td>
            <td><?= date('d/m/Y', strtotime($row['attendance_date'])) ?> <small class="text-muted"><?= date('D', strtotime($row['attendance_date'])) ?></small></td>
            <td>
              <span class="badge badge-<?= $badge_color ?>" style="<?= $badge_style ?>"><?= $badge_label ?></span>
              <?php if ($telat_menit > 0): ?>
                <span class="badge badge-warning ml-1"><i class="feather icon-clock"></i> +<?= minutesToHM($telat_menit) ?></span>
              <?php endif; ?>
            </td>
            <td><?= $row['clock_in'] ? date('H:i', strtotime($row['clock_in'])) : '-' ?></td>
            <td><?= $row['clock_out'] ? date('H:i', strtotime($row['clock_out'])) : '-' ?></td>
            <td>
              <?php if ($telat_menit > 0): ?>
                <span class="text-warning font-weight-bold"><?= minutesToHM($telat_menit) ?></span>
              <?php else: ?>
                <span class="text-success">—</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($early_menit > 0): ?>
                <span class="text-danger font-weight-bold"><?= minutesToHM($early_menit) ?></span>
              <?php else: ?>
                <span class="text-success">—</span>
              <?php endif; ?>
            </td>
            <td><?= $row['total_work'] ?: '-' ?></td>
            <td><?= $row['break_time'] ?? '-' ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ══ KETERANGAN WARNA ════════════════════════════════════════════ -->
<div class="d-flex flex-wrap mt-2 mb-4" style="gap:8px;font-size:12px;">
  <span><span class="badge badge-success">●</span> Hadir</span>
  <span><span style="background:#fff3e0;padding:1px 6px;border-radius:4px;border:1px solid #ffe0b2;">●</span> Telat</span>
  <span><span style="background:#ffebee;padding:1px 6px;border-radius:4px;border:1px solid #ffcdd2;">●</span> Alfa/Absent</span>
  <span><span class="badge badge-info">●</span> Izin/Cuti</span>
  <span><span class="badge" style="background:#9c27b0;color:#fff;">●</span> Sakit</span>
</div>

<!-- ══ SCRIPTS ════════════════════════════════════════════════════= -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
$(document).ready(function() {
  // Select2 for Staff Filter
  if (typeof $.fn.select2 !== 'undefined') {
    $('#filter_staff').select2({
      width: '100%',
      placeholder: '— Semua Staff —'
    });
  }

  // DataTable
  var table = $('#xin_tableMonthly').DataTable({
    order: [[1, 'asc']],
    pageLength: 25,
    language: { url: '<?= base_url() ?>/assets/json/en.json' },
    dom: 'Bfrtip',
    buttons: [
      { extend: 'copy',  text: '<i class="feather icon-copy"></i>' },
      { extend: 'csv',   text: '<i class="feather icon-file-text"></i>' },
      { extend: 'excel', text: '<i class="feather icon-file"></i>' },
      { extend: 'print', text: '<i class="feather icon-printer"></i>' }
    ]
  });

  // Chart
  var ctx = document.getElementById('chartAttendance').getContext('2d');
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($chart_labels) ?>,
      datasets: [
        {
          label: 'Hadir',
          data: <?= json_encode($chart_hadir) ?>,
          backgroundColor: 'rgba(76,175,80,0.7)',
          borderColor: '#4caf50',
          borderWidth: 1,
          borderRadius: 3
        },
        {
          label: 'Telat',
          data: <?= json_encode($chart_telat) ?>,
          backgroundColor: 'rgba(255,152,0,0.7)',
          borderColor: '#ff9800',
          borderWidth: 1,
          borderRadius: 3
        }
      ]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { position: 'top' },
        tooltip: {
          callbacks: {
            title: function(ctx) { return 'Tgl ' + ctx[0].label; }
          }
        }
      },
      scales: {
        y: { beginAtZero: true, ticks: { stepSize: 1 } },
        x: { grid: { display: false } }
      }
    }
  });

  // ── Timeline Chart ────────────────────────────────────────────────
  (function() {
    var timelineCtx = document.getElementById('chartTimelineAttendance').getContext('2d');
    if (!timelineCtx) return;

    function timeToDecimal(timeStr) {
      if (!timeStr || timeStr === '-' || timeStr === '00:00') return null;
      var parts = timeStr.split(':');
      var hours = parseInt(parts[0], 10);
      var minutes = parseInt(parts[1], 10) || 0;
      return hours + (minutes / 60);
    }

    var attendanceData = <?= json_encode($js_attendance_data) ?>;
    var daysInMonth = <?= $days_in_month ?>;
    var timelineLabels = [];
    for (var i = 1; i <= daysInMonth; i++) {
      timelineLabels.push('Tgl ' + i);
    }

    var gradWork1 = timelineCtx.createLinearGradient(0, 0, 600, 0);
    gradWork1.addColorStop(0, '#81c784');
    gradWork1.addColorStop(1, '#4caf50');
    
    var gradBreak = timelineCtx.createLinearGradient(0, 0, 600, 0);
    gradBreak.addColorStop(0, '#ffb74d');
    gradBreak.addColorStop(1, '#ff9800');
    
    var gradWork2 = timelineCtx.createLinearGradient(0, 0, 600, 0);
    gradWork2.addColorStop(0, '#4caf50');
    gradWork2.addColorStop(1, '#2e7d32');

    var timelineChart = new Chart(timelineCtx, {
      type: 'bar',
      data: {
        labels: timelineLabels,
        datasets: [
          {
            label: 'Jam Kerja (Sebelum Istirahat)',
            data: [],
            backgroundColor: gradWork1,
            borderRadius: 4,
            borderSkipped: false
          },
          {
            label: 'Istirahat (Break)',
            data: [],
            backgroundColor: gradBreak,
            borderRadius: 4,
            borderSkipped: false
          },
          {
            label: 'Jam Kerja (Setelah Istirahat)',
            data: [],
            backgroundColor: gradWork2,
            borderRadius: 4,
            borderSkipped: false
          }
        ]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function(context) {
                var label = context.dataset.label || '';
                var val = context.raw;
                if (val && Array.isArray(val)) {
                  var formatTime = function(dec) {
                    var h = Math.floor(dec);
                    var m = Math.round((dec - h) * 60);
                    return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
                  };
                  return label + ': ' + formatTime(val[0]) + ' - ' + formatTime(val[1]);
                }
                return null;
              }
            }
          }
        },
        scales: {
          x: {
            stacked: true,
            min: 0,
            max: 24,
            grid: { color: '#eef2f5' },
            ticks: {
              stepSize: 1,
              color: '#94a3b8',
              callback: function(val) {
                return String(val).padStart(2, '0') + ':00';
              }
            }
          },
          y: {
            stacked: true,
            grid: { display: false },
            ticks: {
              color: '#475569',
              font: { weight: 'bold' }
            }
          }
        }
      }
    });

    function updateTimelineChart(empId) {
      var empData = attendanceData[empId];
      if (!empData) return;
      
      var work1Data = [];
      var breakData = [];
      var work2Data = [];
      
      for (var d = 1; d <= daysInMonth; d++) {
        var rec = empData.records[d];
        if (rec && rec.clock_in) {
          var ci = timeToDecimal(rec.clock_in);
          var bo = timeToDecimal(rec.break_out);
          var bi = timeToDecimal(rec.break_in);
          var co = timeToDecimal(rec.clock_out);
          
          if (bo && bi) {
            work1Data.push([ci, bo]);
            breakData.push([bo, bi]);
            if (co) {
              work2Data.push([bi, co]);
            } else {
              work2Data.push(null);
            }
          } else if (co) {
            work1Data.push([ci, co]);
            breakData.push(null);
            work2Data.push(null);
          } else {
            work1Data.push([ci, ci + 0.1]);
            breakData.push(null);
            work2Data.push(null);
          }
        } else {
          work1Data.push(null);
          breakData.push(null);
          work2Data.push(null);
        }
      }
      
      timelineChart.data.datasets[0].data = work1Data;
      timelineChart.data.datasets[1].data = breakData;
      timelineChart.data.datasets[2].data = work2Data;
      timelineChart.update();
    }

    var selector = $('#timelineStaffSelector');
    selector.empty();
    var firstEmpId = null;
    for (var empId in attendanceData) {
      if (firstEmpId === null) firstEmpId = empId;
      selector.append($('<option>', {
        value: empId,
        text: attendanceData[empId].name
      }));
    }

    if (typeof $.fn.select2 !== 'undefined') {
      selector.select2({
        width: '100%'
      });
    }

    selector.on('change', function() {
      updateTimelineChart($(this).val());
    });

    <?php if ($sel_staff !== 'all'): ?>
      selector.val("<?= $sel_staff ?>");
      if (typeof $.fn.select2 !== 'undefined') { selector.trigger('change.select2'); }
      updateTimelineChart("<?= $sel_staff ?>");
    <?php else: ?>
      if (firstEmpId) {
        selector.val(firstEmpId);
        if (typeof $.fn.select2 !== 'undefined') { selector.trigger('change.select2'); }
        updateTimelineChart(firstEmpId);
      }
    <?php endif; ?>
  })();

  // Export Excel custom
  document.getElementById('btnExportExcel').addEventListener('click', function() {
    var wb = XLSX.utils.book_new();
    var ws_data = [['Staff','Tanggal','Status','Clock In','Clock Out','Telat','Pulang Awal','Total Kerja']];
    $('#xin_tableMonthly tbody tr').each(function() {
      var row = [];
      $(this).find('td').each(function(i) {
        if (i < 8) row.push($(this).text().trim().replace(/\s+/g,' '));
      });
      ws_data.push(row);
    });
    var ws = XLSX.utils.aoa_to_sheet(ws_data);
    XLSX.utils.book_append_sheet(wb, ws, 'Absensi');
    XLSX.writeFile(wb, 'absensi_<?= $sel_month ?>_<?= $sel_year ?>.xlsx');
  });
});
</script>

<style>
/* Select2 compact styling to match form-control-sm */
.select2-staff + .select2-container--default .select2-selection--single,
.select2-timeline-staff + .select2-container--default .select2-selection--single {
  height: 31px !important;
  border: 1px solid #ced4da !important;
  border-radius: 4px !important;
  background-color: #fff !important;
  display: flex !important;
  align-items: center !important;
}

.select2-staff + .select2-container--default .select2-selection--single .select2-selection__rendered,
.select2-timeline-staff + .select2-container--default .select2-selection--single .select2-selection__rendered {
  line-height: 29px !important;
  font-size: 13px !important;
  color: #495057 !important;
  padding-left: 8px !important;
  padding-right: 24px !important;
}

.select2-staff + .select2-container--default .select2-selection--single .select2-selection__arrow,
.select2-timeline-staff + .select2-container--default .select2-selection--single .select2-selection__arrow {
  height: 29px !important;
  right: 6px !important;
  display: flex !important;
  align-items: center !important;
}

.select2-container--default.select2-container--focus .select2-selection--single {
  border-color: #80bdff !important;
  box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15) !important;
  outline: 0 !important;
}

.select2-dropdown {
  border: 1px solid #ced4da !important;
  border-radius: 4px !important;
  box-shadow: 0 4px 12px rgba(0,0,0,0.12) !important;
  font-size: 13px !important;
  z-index: 9999 !important;
}

.select2-search--dropdown .select2-search__field {
  border: 1px solid #ced4da !important;
  border-radius: 4px !important;
  padding: 4px 8px !important;
  font-size: 12px !important;
}

@media print {
  .sw-main, hr, form, #btnExportExcel, .btn-success, #timelineStaffSelector, label { display: none !important; }
  .card { border: none !important; box-shadow: none !important; }
  #summaryCards .col-4 { break-inside: avoid; }
}
</style>
