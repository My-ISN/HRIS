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
use App\Models\TodoModel;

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
$TodoModel = new TodoModel();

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

// [ADDED] Fetch Pending Todo Items Count
$pending_todos = $TodoModel->where([
    'yeeted_at' => null,
    'user_id'   => $usession['sup_user_id'],
    'is_done'   => 0
])->countAllResults();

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
// [13 Okt 2026] Akun tanpa data pegawai dulu membuat dashboard error 500
// ("Trying to access array offset on null"); sekarang aman.
$office_shifts = !empty($employee_detail)
  ? $ShiftModel->where('company_id', $_company_id)->where('office_shift_id', $employee_detail['office_shift_id'])->first()
  : null;
$idesignations = !empty($employee_detail)
  ? $DesignationModel->where('company_id', $_company_id)->where('designation_id', $employee_detail['designation_id'])->first()
  : null;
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

<?php
// ── CEK ROLE USER: HANYA ROLE / JABATAN KURIR YANG BISA MELIHAT WIDGET TARGET INI ──
$is_admin = false;
if (
    $user_info['user_type'] === 'company' ||
    $user_info['user_type'] === 'super_user' ||
    $user_info['user_type'] === 'superadmin' ||
    $user_info['user_type'] === 'super_admin' ||
    (int)($user_info['user_role_id'] ?? 0) === 1
) {
    $is_admin = true;
}

$user_role_name = '';
if (!empty($user_info['user_role_id'])) {
    $user_role_row = $RolesModel->find($user_info['user_role_id']);
    if ($user_role_row) {
        $user_role_name = strtolower($user_role_row['role_name'] ?? '');
    }
}
$user_desig_name = strtolower($idesignations['designation_name'] ?? '');

if (strpos($user_role_name, 'admin') !== false || strpos($user_desig_name, 'admin') !== false) {
    $is_admin = true;
}

// User kurir jika BUKAN admin dan peran/jabatan memang kurir/courier/driver ATAU memiliki hak role kurir
$is_courier_role = false;
$staff_role_res  = staff_role_resource();
if (!$is_admin) {
    if (
        strpos($user_desig_name, 'kurir') !== false || 
        strpos($user_desig_name, 'courier') !== false || 
        strpos($user_desig_name, 'driver') !== false ||
        strpos($user_role_name, 'kurir') !== false || 
        strpos($user_role_name, 'courier') !== false || 
        strpos($user_role_name, 'driver') !== false ||
        in_array('kurir1', $staff_role_res) ||
        in_array('hr_kurir', $staff_role_res)
    ) {
        $is_courier_role = true;
    }
}

// Decode designation_id secara aman - mendukung format LAMA (1 angka tunggal)
// dan format BARU (JSON array), supaya indikator lama yang belum di-edit-ulang
// tidak bikin error/hilang dari dashboard.
if (!function_exists('decode_bonus_designation_ids')) {
    function decode_bonus_designation_ids($raw) {
        if (empty($raw)) return [];
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) return array_map('intval', $decoded);
        if (is_numeric($decoded)) return [(int)$decoded];
        if (is_numeric($raw)) return [(int)$raw];
        return [];
    }
}

// Hitung data indikator kurir HANYA jika memang role kurir.
// Komponen skor kurir ADA DUA: pengantaran (antar) dan pengambilan (jemput).
$dash_act_kurir  = 0;
$dash_tg_kurir   = 40;
$dash_pct_kurir  = 0;
$dash_act_jemput = 0;
$dash_tg_jemput  = 40;
$dash_pct_jemput = 0;
$kurir_ind_name  = 'Target Pengantaran Laptop';
$kurir_unit      = 'Pengiriman';
$kurir_weight    = 0;
$kurir_jemput_weight = 0;
$can_view_kurir  = false;

if ($is_courier_role) {
    $db_bonus = \Config\Database::connect();
    $dash_month_start = date('Y-m-01 00:00:00');
    $dash_month_end   = date('Y-m-t 23:59:59');
    $curr_user_id     = (int)$usession['sup_user_id'];
    $curr_company_id  = $_company_id;

    // 1. Cek indikator kurir khusus staff ini di ci_bonus_indicators
    $bonus_ind = $db_bonus->table('ci_bonus_indicators')
        ->where('company_id', $curr_company_id)
        ->where('staff_id', $curr_user_id)
        ->where('source_type', 'kurir_delivery')
        ->where('is_active', 1)
        ->get()->getRowArray();

    // 2. Jika tidak ada spesifik staff, cek per designation / department
    // (designation_id sekarang JSON array multi-designation, jadi ambil semua kandidat lalu filter di PHP)
    if (!$bonus_ind && !empty($employee_detail['designation_id'])) {
        $desig_candidates = $db_bonus->table('ci_bonus_indicators')
            ->where('company_id', $curr_company_id)
            ->where('source_type', 'kurir_delivery')
            ->where('is_active', 1)
            ->where('designation_id IS NOT NULL', null, false)
            ->get()->getResultArray();
        foreach ($desig_candidates as $cand) {
            $cand_desig_list = decode_bonus_designation_ids($cand['designation_id'] ?? null);
            if (in_array((int)$employee_detail['designation_id'], $cand_desig_list)) {
                $bonus_ind = $cand;
                break;
            }
        }
    }

    // 3. Jika belum ada, ambil indikator kurir_delivery aktif umum di company
    if (!$bonus_ind) {
        $bonus_ind = $db_bonus->table('ci_bonus_indicators')
            ->where('company_id', $curr_company_id)
            ->where('source_type', 'kurir_delivery')
            ->where('is_active', 1)
            ->orderBy('indicator_id', 'ASC')
            ->get()->getRowArray();
    }

    // 4. Target dari menu bonus (fallback 40 jika belum diset)
    $dash_tg_kurir  = ($bonus_ind && !empty($bonus_ind['target_value'])) ? (int)$bonus_ind['target_value'] : 40;
    $kurir_ind_name = ($bonus_ind && !empty($bonus_ind['indicator_name'])) ? $bonus_ind['indicator_name'] : 'Target Pengantaran Laptop';
    $kurir_unit     = ($bonus_ind && !empty($bonus_ind['unit'])) ? $bonus_ind['unit'] : 'Pengiriman';
    $kurir_weight   = ($bonus_ind && isset($bonus_ind['weight'])) ? (int)$bonus_ind['weight'] : 0;

    // Hitung aktual PENGANTARAN & PENGAMBILAN (penjemputan) kurir bulan ini.
    // Sumber data = ci_kurir_delivery_logs, tabel yang SAMA dipakai halaman
    // Laporan Kurir (erp/kurir) yang memang memuat kedua jenis tugas
    // (pengantaran & penjemputan). Sebelumnya pengantaran diambil dari
    // ci_rentals (biaya_kirim > 0) yang tidak punya konsep pengambilan,
    // sehingga aktivitas PENGAMBILAN tidak pernah muncul / terhitung.
    try {
        $dash_act_kurir = (int)$db_bonus->table('ci_kurir_delivery_logs')
            ->where('kurir_id', $curr_user_id)
            ->where('tipe_aktivitas', 'pengantaran')
            ->where('tanggal >=', date('Y-m-01'))
            ->where('tanggal <=', date('Y-m-t'))
            ->countAllResults();

        $dash_act_jemput = (int)$db_bonus->table('ci_kurir_delivery_logs')
            ->where('kurir_id', $curr_user_id)
            ->where('tipe_aktivitas', 'penjemputan')
            ->where('tanggal >=', date('Y-m-01'))
            ->where('tanggal <=', date('Y-m-t'))
            ->countAllResults();
    } catch (\Throwable $e) {
        log_message('error', 'Dashboard kurir delivery_log error: ' . $e->getMessage());
        $dash_act_kurir  = 0;
        $dash_act_jemput = 0;
    }

    // Target & bobot PENGAMBILAN:
    //  - Kalau Owner sudah membuat indikator khusus penjemputan
    //    (source_type = 'kurir_pickup' di menu Bonus), pakai target/bobot dari situ.
    //  - Kalau belum ada (kondisi sistem saat ini), pakai nilai indikator kurir
    //    yang SUDAH ADA di sistem supaya pengambilan tetap ikut masuk skor.
    //  >>> PERLU KEPUTUSAN OWNER: target & bobot tersendiri untuk pengambilan. <<<
    $dash_jemput_ind = null;
    try {
        $dash_jemput_ind = $db_bonus->table('ci_bonus_indicators')
            ->where('company_id', $curr_company_id)
            ->where('source_type', 'kurir_pickup')
            ->where('is_active', 1)
            ->orderBy('indicator_id', 'ASC')
            ->get()->getRowArray();
    } catch (\Throwable $e) {
        $dash_jemput_ind = null;
    }

    $dash_tg_jemput      = ($dash_jemput_ind && !empty($dash_jemput_ind['target_value'])) ? (int)$dash_jemput_ind['target_value'] : $dash_tg_kurir;
    $kurir_jemput_weight = ($dash_jemput_ind && isset($dash_jemput_ind['weight'])) ? (int)$dash_jemput_ind['weight'] : $kurir_weight;
    $dash_pct_jemput     = $dash_tg_jemput > 0 ? min(100, round(($dash_act_jemput / $dash_tg_jemput) * 100)) : 0;

    $dash_pct_kurir = $dash_tg_kurir > 0 ? min(100, round(($dash_act_kurir / $dash_tg_kurir) * 100)) : 0;
    $can_view_kurir = true;
}

// ── Ambil SEMUA indikator bonus AKTIF LAIN (selain kurir_delivery di atas)
// yang berlaku untuk staff ini: staff-spesifik dulu, kalau tidak ada baru
// yang berlaku untuk designation-nya, kalau tidak ada baru yang company-wide.
$dash_other_indicators = [];
try {
    $db_bonus2        = \Config\Database::connect();
    $curr_user_id2    = (int)$usession['sup_user_id'];
    $curr_company_id2 = $_company_id;
    $curr_desig_id2   = (int)($employee_detail['designation_id'] ?? 0);

    $other_ind_rows_raw = $db_bonus2->query(
        "SELECT * FROM ci_bonus_indicators
         WHERE company_id = ?
           AND is_active = 1
           AND source_type != 'kurir_delivery'
           AND (staff_id = ? OR staff_id IS NULL OR staff_id = 0)
         ORDER BY indicator_id ASC",
        [$curr_company_id2, $curr_user_id2]
    )->getResultArray();

    // designation_id sekarang JSON array (multi-designation) - filter di PHP
    $other_ind_rows = array_filter($other_ind_rows_raw, function ($row) use ($curr_desig_id2) {
        $desig_list = decode_bonus_designation_ids($row['designation_id'] ?? null);
        return empty($desig_list) || in_array($curr_desig_id2, $desig_list);
    });

    // Kalau ada lebih dari 1 indikator untuk source_type yang sama (misal
    // ada yang staff-spesifik & yang company-wide), pakai yang paling spesifik saja.
    $by_source = [];
    foreach ($other_ind_rows as $row) {
        $key = $row['source_type'];
        $priority = !empty($row['staff_id']) ? 3 : (!empty($row['designation_id']) ? 2 : 1);
        if (!isset($by_source[$key]) || $priority > $by_source[$key]['_priority']) {
            $row['_priority'] = $priority;
            $by_source[$key] = $row;
        }
    }

    $month_start2 = date('Y-m-01');
    $month_end2   = date('Y-m-t');
    $shift_id2    = $employee_detail['office_shift_id'] ?? null;
    $shift2       = null;
    if ($shift_id2) {
        $ShiftModel2 = new \App\Models\ShiftModel();
        $shift2      = $ShiftModel2->find($shift_id2);
    }

    foreach ($by_source as $ind) {
        $actual = 0;

        if ($ind['source_type'] === 'attendance') {
            $att_rows = $db_bonus2->table('ci_timesheet')
                ->where('employee_id', $curr_user_id2)
                ->where('attendance_date >=', $month_start2)
                ->where('attendance_date <=', $month_end2)
                ->get()->getResultArray();

            if ($ind['attendance_mode'] === 'present') {
                $actual = count($att_rows);
            } elseif ($ind['attendance_mode'] === 'full_discipline') {
                $disciplined_days = 0;
                foreach ($att_rows as $att) {
                    if (empty($att['clock_in'])) continue;
                    $day_name = strtolower(date('l', strtotime($att['attendance_date'])));
                    $shift_in_field  = $day_name . '_in_time';
                    $shift_out_field = $day_name . '_out_time';
                    if (!$shift2 || empty($shift2[$shift_in_field]) || empty($shift2[$shift_out_field])) continue;

                    $shift_in  = strtotime($att['attendance_date'] . ' ' . $shift2[$shift_in_field]);
                    $shift_out = strtotime($att['attendance_date'] . ' ' . $shift2[$shift_out_field]);
                    $clock_in  = strtotime($att['clock_in']);

                    $is_late = $clock_in > $shift_in;
                    $is_early_leave = true;
                    if (!empty($att['clock_out'])) {
                        $clock_out = strtotime($att['clock_out']);
                        $is_early_leave = $clock_out < $shift_out;
                    }

                    if (!$is_late && !$is_early_leave) {
                        $disciplined_days++;
                    }
                }
                $actual = $disciplined_days;
            } else {
                $late_minutes = 0; $late_count = 0;
                foreach ($att_rows as $att) {
                    if (empty($att['clock_in'])) continue;
                    $day_name = strtolower(date('l', strtotime($att['attendance_date'])));
                    $shift_in_field = $day_name . '_in_time';
                    if ($shift2 && !empty($shift2[$shift_in_field])) {
                        $shift_in = strtotime($att['attendance_date'] . ' ' . $shift2[$shift_in_field]);
                        $clock_in = strtotime($att['clock_in']);
                        if ($clock_in > $shift_in) {
                            $late_minutes += round(($clock_in - $shift_in) / 60);
                            $late_count++;
                        }
                    }
                }
                $actual = ($ind['attendance_mode'] === 'late_minutes') ? $late_minutes : $late_count;
            }
        } elseif ($ind['source_type'] === 'task') {
            $actual = $db_bonus2->table('ci_tasks')
                ->where('company_id', $curr_company_id2)
                ->where('task_status', 'Completed')
                ->where("(assigned_to = {$curr_user_id2} OR current_worker = {$curr_user_id2})")
                ->where('end_date >=', $month_start2)
                ->where('end_date <=', $month_end2)
                ->countAllResults();
        } elseif ($ind['source_type'] === 'crm_followup') {
            $row = $db_bonus2->table('ci_crm_leads_followup')
                ->select('COUNT(DISTINCT lead_id) as total')
                ->where('company_id', $curr_company_id2)
                ->where('created_by', $curr_user_id2)
                ->where('status_updated', 'Deal')
                ->where("DATE_FORMAT(created_at, '%Y-%m')", date('Y-m'))
                ->get()->getRowArray();
            $actual = (float)($row['total'] ?? 0);
        } elseif ($ind['source_type'] === 'creative_ideas') {
            $actual = $db_bonus2->table('ci_complaints')
                ->where('company_id', $curr_company_id2)
                ->where('complaint_from', $curr_user_id2)
                ->where('status', 1)
                ->where('complaint_date >=', $month_start2)
                ->where('complaint_date <=', $month_end2)
                ->countAllResults();
        } elseif ($ind['source_type'] === 'todo_list') {
            $actual = $db_bonus2->table('ci_todo_items')
                ->where('user_id', $curr_user_id2)
                ->where('is_done', 1)
                ->where('done_at >=', $month_start2 . ' 00:00:00')
                ->where('done_at <=', $month_end2 . ' 23:59:59')
                ->countAllResults();
        } elseif ($ind['source_type'] === 'performance_appraisal') {
            $actual = $db_bonus2->table('ci_performance_appraisal')
                ->where('employee_id', $curr_user_id2)
                ->where('created_at >=', $month_start2 . ' 00:00:00')
                ->where('created_at <=', $month_end2 . ' 23:59:59')
                ->countAllResults();
        } else {
            // manual: tidak dihitung otomatis di dashboard ini
            continue;
        }

        $target     = (float)($ind['target_value'] ?? 0);
        $is_reverse = ($ind['source_type'] === 'attendance' && in_array($ind['attendance_mode'], ['late_max', 'late_minutes']));
        $pct = 0;
        if ($target > 0) {
            $pct = $is_reverse
                ? ($actual <= $target ? 100 : max(0, 100 - round((($actual - $target) / max($target, 1)) * 100)))
                : min(100, round(($actual / $target) * 100));
        }

        $dash_other_indicators[] = [
            'name'       => $ind['indicator_name'],
            'unit'       => $ind['unit'] ?: '',
            'weight'     => (int)$ind['weight'],
            'target'     => $target,
            'actual'     => $actual,
            'pct'        => $pct,
            'is_reverse' => $is_reverse,
            'source_type'=> $ind['source_type'],
        ];
    }
} catch (\Throwable $e) {
    log_message('error', 'Dashboard other bonus indicators error: ' . $e->getMessage());
}

$ind_icon = [
    'attendance'     => 'icon-calendar',
    'task'           => 'icon-check-square',
    'crm_followup'   => 'icon-users',
    'creative_ideas' => 'icon-zap',
    'kurir_delivery' => 'icon-truck',
    'todo_list'      => 'icon-list',
    'performance_appraisal' => 'icon-award',
];
$ind_report_link = [
    'attendance'     => site_url('erp/monthly-attendance'),
    'creative_ideas' => site_url('erp/creative-ideas'),
    'todo_list'      => site_url('erp/todo-list'),
    'performance_appraisal' => site_url('erp/performance-appraisal-list'),
];
$show_indicator_row = $is_courier_role || !empty($dash_other_indicators);

// Hitung Skor Performa Keseluruhan (rata-rata persentase tercapai tiap indikator,
// dibobotkan berdasarkan Poin masing-masing) — semakin besar bobot suatu indikator,
// semakin besar pengaruhnya ke skor gabungan ini.
$overall_weighted_sum = 0;
$overall_weight_total = 0;
if ($is_courier_role) {
    $overall_weighted_sum += $dash_pct_kurir * max(1, $kurir_weight);
    $overall_weight_total += max(1, $kurir_weight);
    // Komponen pengambilan (jemput) — sebelumnya tidak ikut dihitung sama sekali.
    $overall_weighted_sum += $dash_pct_jemput * max(1, $kurir_jemput_weight);
    $overall_weight_total += max(1, $kurir_jemput_weight);
}
foreach ($dash_other_indicators as $oi) {
    $overall_weighted_sum += $oi['pct'] * max(1, $oi['weight']);
    $overall_weight_total += max(1, $oi['weight']);
}
$overall_pct = $overall_weight_total > 0 ? round($overall_weighted_sum / $overall_weight_total) : 0;
$overall_indicator_count = ($is_courier_role ? 2 : 0) + count($dash_other_indicators);
?>



<div class="row align-items-stretch">
  <div class="col-xl-6 col-md-12 d-flex">
    <div class="card proj-t-card w-100 d-flex flex-column justify-content-between" style="border-radius: 16px; border: 1.5px solid rgba(99, 102, 241, 0.25); box-shadow: 0 4px 15px -3px rgba(99, 102, 241, 0.08); margin-bottom: 24px;">
      <div class="card-body d-flex flex-column justify-content-between" style="padding: 20px;">
        <div class="row align-items-center m-b-20">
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
          $att_row = $db->query("SELECT clock_in, break_out, break_in, clock_out, attendance_status FROM ci_timesheet WHERE employee_id = ? AND attendance_date = ? LIMIT 1", [$usession['sup_user_id'], $today])->getRow();
          $clock_in_time  = ($att_row && !empty($att_row->clock_in))  ? date('H:i', strtotime($att_row->clock_in))  : null;
          $break_out_time = ($att_row && !empty($att_row->break_out)) ? date('H:i', strtotime($att_row->break_out)) : null;
          $break_in_time  = ($att_row && !empty($att_row->break_in))  ? date('H:i', strtotime($att_row->break_in))  : null;
          $clock_out_time = ($att_row && !empty($att_row->clock_out) && $att_row->clock_out !== '0000-00-00 00:00:00' && strtotime($att_row->clock_out) > 0) ? date('H:i', strtotime($att_row->clock_out)) : null;

          // Status hari ini
          $status_today = $att_row ? $att_row->attendance_status : null;

          // Helper: parse time_late string (e.g. "1h 30m" or "0h 45m") -> total minutes
          if (!function_exists('parse_late_to_minutes')) {
            function parse_late_to_minutes($str) {
              if (!$str || $str === '00:00') return 0;
              preg_match('/(\d+)h\s*(\d+)m/', $str, $m);
              if ($m) return (int)$m[1] * 60 + (int)$m[2];
              // fallback: HH:MM format
              if (preg_match('/^(\d+):(\d+)$/', $str, $m)) return (int)$m[1] * 60 + (int)$m[2];
              return 0;
            }
          }
          if (!function_exists('format_minutes')) {
            function format_minutes($total_min) {
              if ($total_min <= 0) return '0 mnt';
              $h = floor($total_min / 60);
              $m = $total_min % 60;
              if ($h > 0 && $m > 0) return "{$h}j {$m}mnt";
              if ($h > 0) return "{$h} jam";
              return "{$m} mnt";
            }
          }

          // Statistik bulan ini
          $month_start = date('Y-m-01');
          $month_end   = date('Y-m-t');

          // Total menit telat masuk bulan ini (status 'Present (Late)' atau 'late')
          $rows_telat_masuk = $db->query(
            "SELECT time_late FROM ci_timesheet
              WHERE employee_id = ? AND attendance_date BETWEEN ? AND ?
              AND (attendance_status = 'Present (Late)' OR attendance_status = 'late')
              AND time_late IS NOT NULL AND time_late != '' AND time_late != '00:00'",
            [$usession['sup_user_id'], $month_start, $month_end]
          )->getResultArray();
          $menit_telat_masuk_bulan = array_sum(array_map(fn($r) => parse_late_to_minutes($r['time_late']), $rows_telat_masuk));

          $total_absen = $db->query(
            "SELECT COUNT(*) as c FROM ci_timesheet WHERE employee_id = ? AND attendance_date BETWEEN ? AND ? AND attendance_status IN ('absent','Absent')",
            [$usession['sup_user_id'], $month_start, $month_end]
          )->getRow()->c ?? 0;
          $total_hadir = $db->query(
            "SELECT COUNT(*) as c FROM ci_timesheet WHERE employee_id = ? AND attendance_date BETWEEN ? AND ? AND attendance_status IN ('present','Present','late','Present (Late)')",
            [$usession['sup_user_id'], $month_start, $month_end]
          )->getRow()->c ?? 0;

          // Total menit telat istirahat bulan ini (break > 60 menit, kelebihan menit-nya)
          $rows_break_bulan = $db->query(
            "SELECT TIMESTAMPDIFF(MINUTE, break_out, break_in) as break_dur FROM ci_timesheet
              WHERE employee_id = ? AND attendance_date BETWEEN ? AND ?
              AND break_out IS NOT NULL AND break_out != ''
              AND break_in IS NOT NULL AND break_in != ''
              AND TIMESTAMPDIFF(MINUTE, break_out, break_in) > 60",
            [$usession['sup_user_id'], $month_start, $month_end]
          )->getResultArray();
          $menit_telat_istirahat_bulan = array_sum(array_map(fn($r) => max(0, (int)$r['break_dur'] - 60), $rows_break_bulan));

          $menit_telat_all_bulan = $menit_telat_masuk_bulan + $menit_telat_istirahat_bulan;

          // Telat hari ini (dalam menit)
          $is_late_masuk = ($att_row && (
            $att_row->attendance_status === 'Present (Late)' ||
            $att_row->attendance_status === 'late'
          ));
          $menit_telat_masuk_hari_ini = $is_late_masuk ? parse_late_to_minutes($att_row->time_late ?? '0') : 0;

          $menit_telat_istirahat_hari_ini = 0;
          if ($att_row && !empty($att_row->break_out) && !empty($att_row->break_in)) {
            $break_dur = (int)(abs(strtotime($att_row->break_in) - strtotime($att_row->break_out)) / 60);
            if ($break_dur > 60) $menit_telat_istirahat_hari_ini = $break_dur - 60;
          }
          $menit_telat_hari_ini = $menit_telat_masuk_hari_ini + $menit_telat_istirahat_hari_ini;
        ?>
        <?= form_close(); ?>

        <!-- Absensi Hari Ini -->
        <div style="background:#f8fafc;border-radius:10px;padding:10px 8px 6px;margin-bottom:8px;border:1px solid #e2e8f0">
          <div style="font-size:10px;font-weight:700;color:#64748b;letter-spacing:1px;margin-bottom:6px;text-align:center">
            <i class="fas fa-calendar-day mr-1" style="color:#64748b;"></i> <?= strtoupper(lang('Dashboard.dashboard_today_attendance')); ?> — <?= date('d M Y') ?>
          </div>

          <!-- Baris 1: Clock In & Status -->
          <div class="row text-center mb-1" style="margin:0">
            <div class="col-6 px-1">
              <div style="background:#fff;border-radius:8px;padding:8px 4px;border:1px solid #bbf7d0">
                <div style="font-size:10px;color:#6b7280;font-weight:600">
                  <i class="fas fa-sign-in-alt mr-1" style="color:#64748b;"></i> <?= lang('Dashboard.dashboard_in'); ?>
                </div>
                <?php if ($clock_in_time): ?>
                  <div style="font-size:22px;font-weight:700;color:#16a34a;line-height:1.2"><?= $clock_in_time ?></div>
                  <div style="font-size:9px;color:#16a34a">✓ <?= lang('Dashboard.dashboard_recorded'); ?></div>
                <?php else: ?>
                  <div style="font-size:20px;font-weight:700;color:#cbd5e1;line-height:1.2">--:--</div>
                  <div style="font-size:9px;color:#94a3b8"><?= lang('Dashboard.dashboard_not_yet_attendance'); ?></div>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-6 px-1">
              <div style="background:#fff;border-radius:8px;padding:8px 4px;border:1px solid #fde68a">
                <div style="font-size:10px;color:#6b7280;font-weight:600">
                  <i class="fas fa-sign-out-alt mr-1" style="color:#64748b;"></i> <?= lang('Dashboard.dashboard_out'); ?>
                </div>
                <?php if ($clock_out_time): ?>
                  <div style="font-size:22px;font-weight:700;color:#dc2626;line-height:1.2"><?= $clock_out_time ?></div>
                  <div style="font-size:9px;color:#dc2626">✓ <?= lang('Dashboard.dashboard_recorded'); ?></div>
                <?php else: ?>
                  <div style="font-size:20px;font-weight:700;color:#cbd5e1;line-height:1.2">--:--</div>
                  <div style="font-size:9px;color:#94a3b8"><?= lang('Dashboard.dashboard_not_yet_clock_out'); ?></div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Baris 2: Break Out & Break In -->
          <div class="row text-center" style="margin:0">
            <div class="col-6 px-1">
              <div style="background:#fff;border-radius:8px;padding:8px 4px;border:1px solid #fde68a">
                <div style="font-size:11px;color:#6b7280;font-weight:600">
                  <i class="fas fa-coffee mr-1" style="color:#64748b;"></i> <?= lang('Dashboard.dashboard_break'); ?>
                </div>
                <?php if ($break_out_time): ?>
                  <div style="font-size:22px;font-weight:700;color:#d97706;line-height:1.2"><?= $break_out_time ?></div>
                  <div style="font-size:10px;color:#d97706">✓ <?= lang('Dashboard.dashboard_recorded'); ?></div>
                <?php else: ?>
                  <div style="font-size:22px;font-weight:700;color:#cbd5e1;line-height:1.2">--:--</div>
                  <div style="font-size:10px;color:#94a3b8"><?= lang('Dashboard.dashboard_not_yet_tapped'); ?></div>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-6 px-1">
              <div style="background:#fff;border-radius:8px;padding:8px 4px;border:1px solid #bfdbfe">
                <div style="font-size:11px;color:#6b7280;font-weight:600">
                  <i class="fas fa-undo-alt mr-1" style="color:#64748b;"></i> <?= lang('Dashboard.dashboard_return'); ?>
                </div>
                <?php if ($break_in_time): ?>
                  <div style="font-size:22px;font-weight:700;color:#2563eb;line-height:1.2"><?= $break_in_time ?></div>
                  <div style="font-size:10px;color:#2563eb">✓ <?= lang('Dashboard.dashboard_recorded'); ?></div>
                <?php else: ?>
                  <div style="font-size:22px;font-weight:700;color:#cbd5e1;line-height:1.2">--:--</div>
                  <div style="font-size:10px;color:#94a3b8"><?= lang('Dashboard.dashboard_not_yet_tapped'); ?></div>
                <?php endif; ?>
              </div>
            </div>
          </div>

        </div>

        <!-- Rekap Bulanan -->
        <div style="background:#f8fafc;border-radius:10px;padding:10px 8px 8px;border:1px solid #e2e8f0">
          <div style="font-size:10px;font-weight:700;color:#64748b;letter-spacing:1px;margin-bottom:8px;text-align:center">
            <i class="fas fa-chart-bar mr-1" style="color:#64748b;"></i> <?= strtoupper(lang('Dashboard.dashboard_monthly_recap')); ?> <?= strtoupper(date('F Y')) ?>
          </div>
          <div class="row text-center align-items-stretch" style="margin:0">
            <!-- Hadir -->
            <div class="col-3 px-1 d-flex">
              <div class="w-100 d-flex flex-column justify-content-center align-items-center" style="background:#fff;border-radius:8px;padding:8px 4px;border:1px solid #bbf7d0">
                <div style="font-size:24px;font-weight:800;color:#16a34a;line-height:1"><?= $total_hadir ?></div>
                <div style="font-size:9px;color:#16a34a;font-weight:600;margin-top:4px"><?= lang('Dashboard.dashboard_days_present'); ?></div>
              </div>
            </div>

            <!-- Terlambat (Horizontal) -->
            <div class="col-6 px-1 d-flex">
              <div class="w-100 d-flex flex-column justify-content-between" style="background:#fff;border-radius:8px;padding:6px 6px;border:1px solid #fde68a;text-align:center;">
                <div style="font-size:9px;font-weight:700;color:#d97706;letter-spacing:.5px;margin-bottom:4px;">
                  <i class="fas fa-exclamation-triangle mr-1" style="color:#f39c12;"></i> <?= strtoupper(lang('Dashboard.dashboard_late')); ?>
                </div>

                <div class="d-flex align-items-stretch flex-grow-1" style="gap:4px;">
                  <!-- Hari Ini -->
                  <div class="flex-fill d-flex flex-column justify-content-center" style="background:#fffbeb;border-radius:6px;padding:4px 2px;min-width:0;">
                    <div style="font-size:8px;color:#92400e;font-weight:600;margin-bottom:2px;"><?= lang('Dashboard.dashboard_today'); ?></div>
                    <?php if ($menit_telat_hari_ini > 0): ?>
                      <div style="font-size:12px;font-weight:800;color:#d97706;line-height:1.2;"><?= format_minutes($menit_telat_hari_ini) ?></div>
                      <div style="font-size:7px;color:#94a3b8;line-height:1.3;margin-top:1px;">
                        <?php if ($menit_telat_masuk_hari_ini > 0): ?><span>Masuk: <?= format_minutes($menit_telat_masuk_hari_ini) ?></span><?php endif; ?>
                        <?php if ($menit_telat_masuk_hari_ini > 0 && $menit_telat_istirahat_hari_ini > 0): ?><br><?php endif; ?>
                        <?php if ($menit_telat_istirahat_hari_ini > 0): ?><span>Istirahat: <?= format_minutes($menit_telat_istirahat_hari_ini) ?></span><?php endif; ?>
                      </div>
                    <?php else: ?>
                      <div style="font-size:13px;font-weight:800;color:#16a34a;line-height:1.2;"><i class="fas fa-check-circle"></i></div>
                      <div style="font-size:7.5px;color:#16a34a;font-weight:600;"><?= lang('Dashboard.dashboard_on_time'); ?></div>
                    <?php endif; ?>
                  </div>

                  <!-- Bulan Ini -->
                  <div class="flex-fill d-flex flex-column justify-content-center" style="background:#fffbeb;border-radius:6px;padding:4px 2px;min-width:0;">
                    <div style="font-size:8px;color:#92400e;font-weight:600;margin-bottom:2px;"><?= lang('Dashboard.dashboard_this_month'); ?></div>
                    <?php if ($menit_telat_all_bulan > 0): ?>
                      <div style="font-size:12px;font-weight:700;color:#f59e0b;line-height:1.2;"><?= format_minutes($menit_telat_all_bulan) ?></div>
                      <div style="font-size:7px;color:#94a3b8;line-height:1.3;margin-top:1px;">
                        Masuk: <?= format_minutes($menit_telat_masuk_bulan) ?><br>Istirahat: <?= format_minutes($menit_telat_istirahat_bulan) ?>
                      </div>
                    <?php else: ?>
                      <div style="font-size:13px;font-weight:800;color:#16a34a;line-height:1.2;"><i class="fas fa-check-circle"></i></div>
                      <div style="font-size:7.5px;color:#16a34a;font-weight:600;"><?= lang('Dashboard.dashboard_none'); ?></div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>

            <!-- Absen -->
            <div class="col-3 px-1 d-flex">
              <div class="w-100 d-flex flex-column justify-content-center align-items-center" style="background:#fff;border-radius:8px;padding:8px 4px;border:1px solid #fecaca">
                <div style="font-size:24px;font-weight:800;color:#dc2626;line-height:1"><?= $total_absen ?></div>
                <div style="font-size:9px;color:#dc2626;font-weight:600;margin-top:4px"><?= lang('Dashboard.dashboard_days_absent'); ?></div>
              </div>
            </div>
          </div>
        </div>

        <h6 class="pt-badge badge-light-success mt-2"><?= ($idesignations != null) ? $idesignations['designation_name'] : "-"; ?></h6>
      </div>
    </div>
  </div>
  <div class="col-xl-6 col-md-12 d-flex flex-column">
    <div class="row">
      <div class="col-sm-6">
        <?php
          $wd_year = 0;
          $wd_month = 0;
          $wd_day = 0;
          if (!empty($employee_detail['date_of_joining'])) {
              $join_date = new DateTime($employee_detail['date_of_joining']);
              $today = new DateTime();
              $diff = $join_date->diff($today);
              $wd_year = $diff->y;
              $wd_month = $diff->m;
              $wd_day = $diff->d;
          }
        ?>
        <div class="card background-pattern-white" style="background:linear-gradient(135deg,#1a237e 0%,#283593 60%,#3949ab 100%); border-radius:16px; overflow:hidden; border:none; min-height:120px; height:calc(100% - 12px); margin-bottom:12px;">
          <div class="card-body" style="padding:15px 18px; position:relative;">
            <div style="position:absolute;top:-18px;right:-18px;width:90px;height:90px;background:rgba(255,255,255,0.06);border-radius:50%;"></div>
            <div style="position:absolute;bottom:-30px;right:20px;width:70px;height:70px;background:rgba(255,255,255,0.04);border-radius:50%;"></div>
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
              <div style="background:rgba(255,255,255,0.15);border-radius:8px;padding:5px 7px;display:flex;align-items:center;">
                <i class="fas fa-clock" style="color:#90caf9;font-size:13px;"></i>
              </div>
              <span style="color:rgba(255,255,255,0.75);font-size:11.5px;font-weight:600;letter-spacing:0.5px;"><?= strtoupper(lang('Dashboard.dashboard_working_duration')); ?></span>
            </div>
            <div style="display:flex;gap:8px;align-items:flex-end;">
              <?php if ($wd_year > 0): ?>
              <div style="text-align:center;">
                <div style="font-size:24px;font-weight:800;color:white;line-height:1;"><?= $wd_year ?></div>
                <div style="font-size:9.5px;color:rgba(255,255,255,0.6);margin-top:2px;"><?= ($wd_year > 1) ? lang('Dashboard.dashboard_years') : lang('Dashboard.dashboard_year'); ?></div>
              </div>
              <div style="color:rgba(255,255,255,0.3);font-size:18px;margin-bottom:2px;">·</div>
              <?php endif; ?>
              <?php if ($wd_month > 0): ?>
              <div style="text-align:center;">
                <div style="font-size:24px;font-weight:800;color:#90caf9;line-height:1;"><?= $wd_month ?></div>
                <div style="font-size:9.5px;color:rgba(255,255,255,0.6);margin-top:2px;"><?= ($wd_month > 1) ? lang('Dashboard.dashboard_months') : lang('Dashboard.dashboard_month'); ?></div>
              </div>
              <div style="color:rgba(255,255,255,0.3);font-size:18px;margin-bottom:2px;">·</div>
              <?php endif; ?>
              <div style="text-align:center;">
                <div style="font-size:24px;font-weight:800;color:#a5d6a7;line-height:1;"><?= $wd_day ?></div>
                <div style="font-size:9.5px;color:rgba(255,255,255,0.6);margin-top:2px;"><?= ($wd_day > 1) ? lang('Dashboard.dashboard_days') : lang('Dashboard.dashboard_day'); ?></div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-sm-6">
        <?php
          // Ambil overall rating terbaru milik staff ini
          $db_ap = \Config\Database::connect();
          $latest_appraisal = $db_ap->table('ci_performance_appraisal')
              ->where('employee_id', $usession['sup_user_id'])
              ->orderBy('created_at', 'DESC')
              ->limit(1)->get()->getRowArray();

          $overall_rating = 0;
          $overall_stars_html = '';
          if ($latest_appraisal) {
              $ap_id = $latest_appraisal['performance_appraisal_id'];
              $ap_options = $db_ap->table('ci_performance_appraisal_options')
                  ->where('appraisal_id', $ap_id)->get()->getResultArray();
              $star_value = array_sum(array_column($ap_options, 'appraisal_option_value'));
              $total_val  = count($ap_options) * 5;
              $overall_rating = ($total_val > 0) ? number_format($star_value / $total_val * 5, 1) : 0;
              for ($i = 1; $i <= 5; $i++) {
                  if (round($overall_rating - .49) >= $i)
                      $overall_stars_html .= "<i class='fas fa-star' style='color:#fdd835;font-size:12px;'></i>";
                  elseif (round($overall_rating + .49) >= $i)
                      $overall_stars_html .= "<i class='fas fa-star-half-alt' style='color:#fdd835;font-size:12px;'></i>";
                  else
                      $overall_stars_html .= "<i class='far fa-star' style='color:#fdd835;font-size:12px;'></i>";
              }
          }
          $rating_color = $overall_rating >= 4 ? '#28a745' : ($overall_rating >= 2.5 ? '#fd7e14' : '#dc3545');
          $rating_label = $overall_rating >= 4 ? lang('Dashboard.dashboard_excellent') : ($overall_rating >= 3 ? lang('Dashboard.dashboard_good') : ($overall_rating >= 2 ? lang('Dashboard.dashboard_fair') : ($overall_rating > 0 ? lang('Dashboard.dashboard_poor') : 'N/A')));
        ?>
        <div class="card" style="border-radius:16px; background:linear-gradient(135deg,#fff8e1 0%,#fffde7 100%); border:1.5px solid #fdd835; min-height:120px; height:calc(100% - 12px); margin-bottom:12px;">
          <div class="card-body" style="padding:15px 18px;">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
              <div style="background:#fdd83520;border-radius:8px;padding:5px 7px;">
                <i class="fas fa-medal" style="color:#f9a825;font-size:13px;"></i>
              </div>
              <span style="color:#795548;font-size:11.5px;font-weight:600;letter-spacing:0.5px;"><?= strtoupper(lang('Dashboard.dashboard_overall_rating')); ?></span>
            </div>
            <?php if ($overall_rating > 0): ?>
              <div style="margin-bottom:4px;"><?= $overall_stars_html ?></div>
              <div style="display:flex;align-items:baseline;gap:6px;">
                <span style="font-size:26px;font-weight:800;color:<?= $rating_color ?>;line-height:1;"><?= $overall_rating ?></span>
                <span style="font-size:11px;color:#888;">/ 5.0</span>
                <span style="font-size:10px;font-weight:700;color:<?= $rating_color ?>;background:<?= $rating_color ?>18;padding:1px 7px;border-radius:99px;"><?= $rating_label ?></span>
              </div>
            <?php else: ?>
              <div style="color:#aaa;font-size:12px;margin-top:8px;"><i class="fas fa-info-circle"></i> <?= lang('Dashboard.dashboard_no_appraisal'); ?></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <!-- CARD KPI BULAN INI (progress input realisasi KPI, klik untuk isi di My KPI) -->
      <?php
        $kpi_year  = (int) date('Y');
        $kpi_month = (int) date('n');
        $GoalOwnerModel   = new \App\Models\GoalOwnerModel();
        $GoalMonthlyModel = new \App\Models\GoalMonthlyModel();

        $kpi_assignments = $GoalOwnerModel->where('owner_id', $usession['sup_user_id'])->findAll();
        $kpi_total  = count($kpi_assignments);
        $kpi_filled = 0;
        foreach ($kpi_assignments as $kpi_asg) {
          $kpi_row = $GoalMonthlyModel
              ->where('tracking_id', $kpi_asg['tracking_id'])
              ->where('owner_id', $usession['sup_user_id'])
              ->where('year', $kpi_year)
              ->where('month', $kpi_month)
              ->first();
          if ($kpi_row && $kpi_row['actual_value'] !== null && $kpi_row['actual_value'] !== '') {
            $kpi_filled++;
          }
        }
        $kpi_percent = $kpi_total > 0 ? (int) round(($kpi_filled / $kpi_total) * 100) : 0;
        $kpi_bar_color = $kpi_percent >= 80 ? '#10b981' : ($kpi_percent >= 40 ? '#f59e0b' : '#ef4444');
      ?>
      <?php if ($kpi_total > 0): ?>
      <div class="col-sm-6">
        <a href="<?= site_url('erp/my-kpi'); ?>" style="text-decoration:none;display:block;height:100%;">
          <div class="card" style="border-radius:16px; background:linear-gradient(135deg,#eef2ff 0%,#f5f7ff 100%); border:1.5px solid #c7d2fe; min-height:120px; height:calc(100% - 12px); margin-bottom:12px; cursor:pointer;">
            <div class="card-body" style="padding:15px 18px;">
              <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                <div style="display:flex;align-items:center;gap:8px;">
                  <div style="background:#c7d2fe40;border-radius:8px;padding:5px 7px;">
                    <i class="fas fa-bullseye" style="color:#4f46e5;font-size:13px;"></i>
                  </div>
                  <span style="color:#3730a3;font-size:11.5px;font-weight:600;letter-spacing:0.5px;">KPI BULAN INI</span>
                </div>
                <span style="font-size:11px;font-weight:700;color:#4f46e5;">Isi Sekarang →</span>
              </div>
              <div style="display:flex;align-items:baseline;gap:6px;margin-bottom:6px;">
                <span style="font-size:26px;font-weight:800;color:<?= $kpi_bar_color ?>;line-height:1;"><?= $kpi_percent ?>%</span>
                <span style="font-size:11px;color:#888;"><?= $kpi_filled ?> / <?= $kpi_total ?> KPI terisi</span>
              </div>
              <div style="background:#e0e7ff;border-radius:99px;height:8px;overflow:hidden;">
                <div style="background:<?= $kpi_bar_color ?>;height:100%;width:<?= $kpi_percent ?>%;border-radius:99px;"></div>
              </div>
            </div>
          </div>
        </a>
      </div>
      <?php endif; ?>
      <!-- CARD TUGAS SAYA (list progress task yang di-assign ke saya sendiri DAN masih di department saya saat ini, link ke erp/tasks-list) -->
      <?php
        $wt_TasksModel     = new \App\Models\TasksModel();
        $wt_ProjectssModel = new \App\Models\ProjectssModel();
        $wt_my_uid         = (int) $usession['sup_user_id'];
        $wt_department_id  = $employee_detail['department_id'] ?? 0;

        // Project-project yang ada di department saya SAAT INI
        $wt_dept_project_ids = [];
        if ($wt_department_id != 0) {
          $wt_dept_projs = $wt_ProjectssModel->where('company_id', $user_info['company_id'])->where('department_id', $wt_department_id)->findAll();
          $wt_dept_project_ids = array_column($wt_dept_projs, 'project_id');
        }

        $wt_all_tasks = $wt_TasksModel->whereNotIn('task_status', [2, 3])
            ->orderBy('is_pinned', 'DESC')->orderBy('end_date', 'ASC')->findAll();

        $wt_tasks = [];
        foreach ($wt_all_tasks as $wtk) {
          $wt_assigned_ids = array_map('trim', explode(',', $wtk['assigned_to'] ?? ''));
          if (!in_array((string) $wt_my_uid, $wt_assigned_ids)) continue;
          // Task hanya dianggap "milik saya" kalau project-nya ada di department saya saat ini
          if (!in_array($wtk['project_id'], $wt_dept_project_ids)) continue;
          $wt_tasks[] = $wtk;
          if (count($wt_tasks) >= 5) break;
        }
      ?>
      <?php if (!empty($wt_tasks)): ?>
      <div class="col-sm-6">
        <a href="<?= site_url('erp/tasks-list'); ?>" style="text-decoration:none;display:block;height:100%;">
          <div class="card" style="border-radius:16px; background:linear-gradient(135deg,#eff6ff 0%,#f5f9ff 100%); border:1.5px solid #bfdbfe; min-height:120px; height:calc(100% - 12px); margin-bottom:12px; cursor:pointer;">
            <div class="card-body" style="padding:15px 18px;">
              <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                <div style="display:flex;align-items:center;gap:8px;">
                  <div style="background:#bfdbfe40;border-radius:8px;padding:5px 7px;">
                    <i class="fas fa-list-check" style="color:#2563eb;font-size:13px;"></i>
                  </div>
                  <span style="color:#1e40af;font-size:11.5px;font-weight:600;letter-spacing:0.5px;">TUGAS SAYA</span>
                </div>
                <span style="font-size:11px;font-weight:700;color:#2563eb;">Lihat Semua →</span>
              </div>
              <?php foreach (array_slice($wt_tasks, 0, 2) as $wtk):
                $wtk_progress = (int) $wtk['task_progress'];
                $wtk_color = $wtk_progress <= 20 ? '#ef4444' : ($wtk_progress <= 50 ? '#f59e0b' : ($wtk_progress <= 75 ? '#0ea5e9' : '#10b981'));
              ?>
              <div style="margin-bottom:6px;">
                <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;">
                  <span style="font-size:11.5px;font-weight:600;color:#1e293b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= esc($wtk['task_name']); ?></span>
                  <span style="font-size:11px;font-weight:700;color:<?= $wtk_color; ?>;flex-shrink:0;"><?= $wtk_progress; ?>%</span>
                </div>
                <div style="background:#e0e7ff;border-radius:99px;height:6px;overflow:hidden;">
                  <div style="width:<?= $wtk_progress; ?>%;background:<?= $wtk_color; ?>;height:100%;border-radius:99px;"></div>
                </div>
              </div>
              <?php endforeach; ?>
              <?php if (count($wt_tasks) > 2): ?>
                <div style="font-size:10px;color:#94a3b8;margin-top:2px;">+<?= count($wt_tasks) - 2; ?> task lainnya</div>
              <?php endif; ?>
            </div>
          </div>
        </a>
      </div>
      <?php endif; ?>
      <!-- CARD SISA CUTI (Hanya jika modul cuti diaktifkan di Core HR / Staff Role) -->
      <?php
        $has_leave_access = ($user_info['user_type'] == 'company') || in_array('leave2', staff_role_resource());
      ?>
      <?php if ($has_leave_access): ?>
      <?php
        helper('leave_quota_helper');
        $comp_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
        $dash_leave_types = get_active_leave_types($comp_id);
        $total_sisa_cuti = 0;
        $total_kuota_cuti = 0;
        $leave_type_breakdown = [];

        if (!empty($dash_leave_types)) {
          foreach ($dash_leave_types as $lt) {
            $quota = get_leave_quota((int) $usession['sup_user_id'], (int) $lt['constants_id'], intval($lt['field_one'] ?? 12));
            $used = count_employee_leave($usession['sup_user_id'], $lt['constants_id']);
            $rem = max(0, $quota - $used);

            $total_sisa_cuti += $rem;
            $total_kuota_cuti += $quota;

            if ($rem == 0) {
              $badge_cls = 'background:#fee2e2;color:#b91c1c;border:1px solid #fca5a5;';
            } else if ($rem <= 3) {
              $badge_cls = 'background:#fef3c7;color:#b45309;border:1px solid #fcd34d;';
            } else {
              $badge_cls = 'background:#dcfce7;color:#15803d;border:1px solid #86efac;';
            }

            $leave_type_breakdown[] = [
              'name'  => $lt['category_name'],
              'rem'   => $rem,
              'quota' => $quota,
              'style' => $badge_cls
            ];
          }
        }
      ?>
      <div class="col-sm-6">
        <div class="card" style="border-radius:16px; background:linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%); border:1.5px solid rgba(16, 185, 129, 0.3); min-height:120px; box-shadow: 0 4px 15px -3px rgba(16, 185, 129, 0.08); height:calc(100% - 12px); margin-bottom:12px;">
          <div class="card-body" style="padding:14px 18px; display:flex; flex-direction:column; justify-content:space-between;">
            <div>
              <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                <div style="display:flex;align-items:center;gap:8px;">
                  <div style="background:rgba(16, 185, 129, 0.15);border-radius:8px;padding:4px 6px;display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-calendar-check" style="color:#10b981;font-size:12px;"></i>
                  </div>
                  <span style="color:#334155;font-size:11px;font-weight:700;letter-spacing:0.5px;text-transform:uppercase;">Sisa Cuti Saya</span>
                </div>
                <a href="<?= site_url('erp/leave-list'); ?>" style="font-size:11px;font-weight:600;color:#10b981;text-decoration:none;">
                  Detail →
                </a>
              </div>
              <div style="display:flex;align-items:baseline;gap:6px;margin-bottom:6px;">
                <span style="font-size:28px;font-weight:800;color:#047857;line-height:1;"><?= $total_sisa_cuti ?></span>
                <span style="font-size:11px;color:#059669;font-weight:600;">/ <?= $total_kuota_cuti ?> Hari Sisa</span>
              </div>
            </div>
            
            <?php if (!empty($leave_type_breakdown)): ?>
            <div style="display:flex;flex-wrap:wrap;gap:4px;">
              <?php foreach (array_slice($leave_type_breakdown, 0, 2) as $ltb): ?>
                <span style="font-size:9px;font-weight:600;padding:2px 7px;border-radius:12px;<?= $ltb['style'] ?>">
                  <?= esc($ltb['name']) ?>: <?= $ltb['rem'] ?> Hari
                </span>
              <?php endforeach; ?>
              <?php if (count($leave_type_breakdown) > 2): ?>
                <span style="font-size:9px;font-weight:600;padding:2px 6px;border-radius:12px;background:#f1f5f9;color:#64748b;">
                  +<?= count($leave_type_breakdown) - 2 ?> lainnya
                </span>
              <?php endif; ?>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- CARD PROFILE COMPLETENESS -->
      <div class="col-sm-6">
        <?php
          // Ambil role_resources milik staff ini
          $db_pc    = \Config\Database::connect();
          $uid      = $usession['sup_user_id'];
          $role_row = $RolesModel->where('role_id', $user_info['user_role_id'])->first();
          $role_res = [];
          if ($role_row && !empty($role_row['role_resources'])) {
              $decoded  = json_decode($role_row['role_resources'], true);
              $role_res = is_array($decoded) ? $decoded : explode(',', $role_row['role_resources']);
          }

          // Map: [label, permission_value_or_null, table_to_count]
          $profile_checks = [
              [lang('Dashboard.dashboard_basic_info'),      null,            'ci_erp_users',         'user_id',     $uid, 'first_name'],
              [lang('Dashboard.dashboard_personal_info'),   'hr_personal_info','ci_erp_users_details','user_id',     $uid, null],
              [lang('Dashboard.dashboard_profile_picture'), 'hr_picture',    'ci_erp_users',         'user_id',     $uid, 'profile_photo'],
              [lang('Dashboard.dashboard_account_info'),    'account_info',  'ci_erp_users_details', 'user_id',     $uid, 'account_number'],
              [lang('Dashboard.dashboard_documents'),       'hr_documents',  'ci_users_documents',   'user_id',     $uid, null],
              [lang('Dashboard.dashboard_work_experience'), 'staff_exp1',    'ci_erp_employee_experience', 'user_id',  $uid, null],
              [lang('Dashboard.dashboard_education'),       'staff_edu1',    'ci_erp_employee_education',  'user_id',  $uid, null],
              [lang('Dashboard.dashboard_family_info'),     'staff_fam1',    'ci_erp_employee_family',     'user_id',  $uid, null],
              [lang('Dashboard.dashboard_borrowing_goods'), 'staff_borrow1', 'ci_erp_asset_borrowing',     'employee_id', $uid, null],
              [lang('Dashboard.dashboard_signature'),       'ttk_contract',  'ci_employee_contracts_signed', 'user_id', $uid, null],
          ];

          $applicable   = [];
          $field_status = [];
          $filled_fields = 0;

          foreach ($profile_checks as [$flabel, $fperm, $ftable, $fcol, $fval, $ffield]) {
              // skip jika role tidak punya akses (kecuali null = selalu tampil)
              if ($fperm !== null && !in_array($fperm, $role_res)) continue;

              // cek apakah terisi
              $ok = false;
              try {
                  if ($ffield) {
                      // cek field spesifik tidak kosong
                      $row = $db_pc->table($ftable)->select($ffield)->where($fcol, $fval)->limit(1)->get()->getRowArray();
                      $ok  = !empty($row[$ffield]);
                  } else {
                      // cek ada baris
                      $ok = $db_pc->table($ftable)->where($fcol, $fval)->countAllResults() > 0;
                  }
              } catch (\Throwable $e) { $ok = false; }

              $applicable[]   = $flabel;
              $field_status[] = [$flabel, $ok];
              if ($ok) $filled_fields++;
          }

          $total_fields = count($applicable);
          $pc_pct   = $total_fields > 0 ? round($filled_fields / $total_fields * 100) : 0;
          $pc_color = $pc_pct >= 90 ? '#16a34a' : ($pc_pct >= 60 ? '#d97706' : '#dc2626');
          $pc_bg    = $pc_pct >= 90 ? '#dcfce7' : ($pc_pct >= 60 ? '#fef9c3' : '#fee2e2');
          $pc_label = $pc_pct >= 90 ? lang('Dashboard.dashboard_complete') : ($pc_pct >= 60 ? lang('Dashboard.dashboard_almost_complete') : lang('Dashboard.dashboard_incomplete'));
          $missing_labels = array_column(array_filter($field_status, fn($x) => !$x[1]), 0);
          $show_missing   = array_slice($missing_labels, 0, 3);
          $extra_missing  = max(0, count($missing_labels) - 3);
        ?>
        <div class="card" style="border-radius:16px;border:1.5px solid <?= $pc_color ?>44;min-height:120px; height:calc(100% - 12px); margin-bottom:12px;">
          <div class="card-body" style="padding:14px 18px;">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
              <div style="background:<?= $pc_color ?>18;border-radius:8px;padding:4px 6px;flex-shrink:0;">
                <i class="fas fa-id-card" style="color:<?= $pc_color ?>;font-size:12px;"></i>
              </div>
              <span style="font-size:11px;font-weight:700;color:#64748b;letter-spacing:0.5px;flex:1;"><?= strtoupper(lang('Dashboard.dashboard_profile_completeness')); ?></span>
              <span style="font-weight:800;font-size:15px;color:<?= $pc_color ?>;"><?= $pc_pct ?>%</span>
            </div>
            <div style="background:#e9ecef;border-radius:99px;height:6px;overflow:hidden;margin-bottom:6px;">
              <div style="width:<?= $pc_pct ?>%;background:<?= $pc_color ?>;height:100%;border-radius:99px;"></div>
            </div>
            <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px;">
              <span style="font-size:10.5px;color:#555;"><?= $filled_fields ?>/<?= $total_fields ?> <?= lang('Dashboard.dashboard_field_filled'); ?></span>
              <span style="margin-left:auto;font-size:9.5px;font-weight:700;color:<?= $pc_color ?>;background:<?= $pc_bg ?>;padding:1px 7px;border-radius:99px;"><?= $pc_label ?></span>
            </div>
            <?php if (!empty($show_missing)): ?>
            <div style="font-size:9px;color:#94a3b8;line-height:1.4;">
              <i class="fas fa-exclamation-circle" style="color:#f59e0b;"></i>
              <?= lang('Dashboard.dashboard_not_yet'); ?>: <?= implode(', ', $show_missing) ?><?= $extra_missing > 0 ? ' +' . $extra_missing . ' ' . lang('Dashboard.dashboard_left') : '' ?>
            </div>
            <?php else: ?>
            <div style="font-size:9px;color:#16a34a;"><i class="fas fa-check-circle"></i> <?= lang('Dashboard.dashboard_all_fields_filled'); ?></div>
            <?php endif; ?>
          </div>
        </div>
      </div>

    </div>

    <?php
      // Worklog bulan ini untuk staff yang login
      $db_wl = \Config\Database::connect();
      $wl_done = (int)($db_wl->table('ci_estimates')
          ->select('COUNT(ci_estimates_items.estimate_item_id) as total')
          ->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
          ->where('ci_estimates.client_id', $usession['sup_user_id'])
          ->where('MONTH(ci_estimates.estimate_date)', date('m'))
          ->where('YEAR(ci_estimates.estimate_date)', date('Y'))
          ->get()->getRowArray()['total'] ?? 0);
      $wl_target = (int)($db_wl->table('ci_erp_users_details')
          ->select('worklog')
          ->where('user_id', $usession['sup_user_id'])
          ->get()->getRowArray()['worklog'] ?? 0);
      $wl_pct = ($wl_target > 0) ? min(100, round(($wl_done / $wl_target) * 100)) : ($wl_done > 0 ? 100 : 0);
      $wl_color = $wl_pct >= 100 ? '#28a745' : ($wl_pct >= 60 ? '#fd7e14' : '#dc3545');
    ?>
    <div class="card flex-grow-1 d-flex flex-column justify-content-between" style="border-radius:16px; border:1.5px solid <?= $wl_color ?>44; box-shadow: 0 4px 15px -3px rgba(0,0,0,0.02); margin-bottom:24px;">
      <div class="card-body d-flex flex-column justify-content-between" style="padding:16px 20px;">
        <div>
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <h6 style="margin:0; font-weight:700; font-size:13.5px;">
              <i class="fas fa-clipboard-list mr-2" style="color: <?= $wl_color ?>;"></i><?= lang('Dashboard.dashboard_worklog_month'); ?> <?= date('M Y') ?>
            </h6>
            <span style="font-weight:800; font-size:17px; color:<?= $wl_color ?>;"><?= $wl_pct ?>%</span>
          </div>
          <div style="background:#e9ecef; border-radius:99px; height:8px; overflow:hidden; margin-bottom:10px;">
            <div style="width:<?= $wl_pct ?>%; background:<?= $wl_color ?>; height:100%; border-radius:99px; transition:width 0.5s;"></div>
          </div>
          <div style="display:flex; justify-content:space-between; font-size:12px; color:#64748b;">
            <span><i class="fas fa-check-circle mr-1" style="color: #10b981;"></i> <?= lang('Dashboard.dashboard_done'); ?>: <strong style="color:#1e293b;"><?= $wl_done ?></strong></span>
            <span><i class="fas fa-bullseye mr-1" style="color: #3b82f6;"></i> <?= lang('Dashboard.dashboard_target'); ?>: <strong style="color:#1e293b;"><?= $wl_target > 0 ? $wl_target : '—' ?></strong></span>
            <span style="color:<?= $wl_color ?>; font-weight:600;">
              <?php if ($wl_pct >= 100): ?>
                <i class="fas fa-check mr-1" style="color:#10b981;"></i><?= lang('Dashboard.dashboard_achieved'); ?>
              <?php elseif ($wl_target == 0): ?>
                <i class="fas fa-info-circle mr-1" style="color:#f59e0b;"></i><?= lang('Dashboard.dashboard_no_target'); ?>
              <?php else: ?>
                <i class="fas fa-exclamation-circle mr-1" style="color: #ef4444;"></i><?= str_replace('{0}', max(0, $wl_target - $wl_done), lang('Dashboard.dashboard_need_more')); ?>
              <?php endif; ?>
            </span>
          </div>
        </div>

        <div>
          <!-- Divider -->
          <hr style="border-top: 1px solid #e2e8f0; margin: 12px 0 10px 0;">
          
          <!-- Todo List Status -->
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <a href="<?= site_url('erp/todo'); ?>" style="text-decoration:none; display:flex; align-items:center; gap:8px; color:#64748b; font-size:12px; transition: color 0.2s;" onmouseover="this.querySelector('.todo-title-text').style.color='#7c3aed'; this.querySelector('.todo-icon').style.transform='scale(1.1)';" onmouseout="this.querySelector('.todo-title-text').style.color='#64748b'; this.querySelector('.todo-icon').style.transform='scale(1)';">
              <div class="todo-icon" style="background:rgba(139, 92, 246, 0.12); border-radius:6px; padding:4px 6px; display:flex; align-items:center; justify-content:center; transition: transform 0.2s;">
                <i class="fas fa-clipboard-list" style="color:#8b5cf6; font-size:12px;"></i>
              </div>
              <span class="todo-title-text" style="font-weight:600; color:#64748b; transition: color 0.2s;"><?= lang('Main.xin_todo_ist'); ?>: <strong style="color:#1e293b;"><?= $pending_todos ?> <?= lang('Main.xin_pending'); ?></strong></span>
            </a>
            <a href="<?= site_url('erp/todo'); ?>" style="text-decoration:none;">
              <span style="font-size:10.5px; font-weight:700; color:#8b5cf6; background:rgba(139, 92, 246, 0.08); padding:3px 10px; border-radius:99px; transition: all 0.2s; display:inline-block;" onmouseover="this.style.background='rgba(139, 92, 246, 0.18)'; this.style.color='#7c3aed'; this.style.transform='translateX(2px)';" onmouseout="this.style.background='rgba(139, 92, 246, 0.08)'; this.style.color='#8b5cf6'; this.style.transform='translateX(0)';">
                <?= lang('Main.xin_view_all'); ?> →
              </span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-xl-6 col-md-12">
    <style>
      .stat-col {
        padding: 20px 24px !important;
      }
      .stat-col:nth-child(odd) {
        border-right: 1px solid #e2e8f0;
      }
      .stat-col:nth-child(1), .stat-col:nth-child(2) {
        border-bottom: 1px solid #e2e8f0;
      }
    </style>
    <div class="card" style="border-radius:16px; border:1.5px solid rgba(99, 102, 241, 0.2); box-shadow: 0 4px 15px -3px rgba(99, 102, 241, 0.05); margin-bottom: 24px; overflow: hidden;">
      <div class="card-body" style="padding: 0;">
        <div class="row m-0">
          <!-- Overtime Request -->
          <div class="col-6 stat-col">
            <div style="font-size:10px; color:#64748b; font-weight:700; letter-spacing:0.5px; text-transform:uppercase; margin-bottom:8px;"><?= lang('Dashboard.xin_overtime_request'); ?></div>
            <div style="display:flex; align-items:baseline; gap:6px;">
              <span style="font-size:28px; font-weight:800; color:#E53935; line-height:1;"><?= staff_overtime_request(); ?></span>
              <span style="font-size:12px; color:#EF5350; font-weight:600;"><?= lang('Dashboard.dashboard_requests'); ?></span>
            </div>
          </div>
          <!-- Travel Request -->
          <div class="col-6 stat-col">
            <div style="font-size:10px; color:#64748b; font-weight:700; letter-spacing:0.5px; text-transform:uppercase; margin-bottom:8px;"><?= lang('Dashboard.dashboard_travel_request'); ?></div>
            <div style="display:flex; align-items:baseline; gap:6px;">
              <span style="font-size:28px; font-weight:800; color:#1D4ED8; line-height:1;"><?= staff_travel_request(); ?></span>
              <span style="font-size:12px; color:#3B82F6; font-weight:600;"><?= lang('Dashboard.dashboard_requests'); ?></span>
            </div>
          </div>
          <!-- My Awards -->
          <div class="col-6 stat-col">
            <div style="font-size:10px; color:#64748b; font-weight:700; letter-spacing:0.5px; text-transform:uppercase; margin-bottom:8px;"><?= lang('Dashboard.dashboard_my_awards'); ?></div>
            <div style="display:flex; align-items:baseline; gap:6px;">
              <span style="font-size:28px; font-weight:800; color:#4f46e5; line-height:1;"><?= staff_awards(); ?></span>
              <span style="font-size:12px; color:#6366f1; font-weight:600;"><?= (staff_awards() > 1) ? lang('Dashboard.dashboard_awards') : lang('Dashboard.dashboard_award'); ?></span>
            </div>
          </div>
          <!-- Total Assets -->
          <div class="col-6 stat-col">
            <div style="font-size:10px; color:#64748b; font-weight:700; letter-spacing:0.5px; text-transform:uppercase; margin-bottom:8px;"><?= lang('Dashboard.xin_total_assets'); ?></div>
            <div style="display:flex; align-items:baseline; gap:6px;">
              <span style="font-size:28px; font-weight:800; color:#e11d48; line-height:1;"><?= staff_assets(); ?></span>
              <span style="font-size:13px; color:#fb7185; font-weight:600;"><?= (staff_assets() > 1) ? lang('Dashboard.dashboard_assets') : lang('Dashboard.dashboard_asset'); ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="card" style="border-radius:16px; border:1.5px solid rgba(99, 102, 241, 0.25); box-shadow: 0 4px 15px -3px rgba(99, 102, 241, 0.05); margin-bottom: 24px;">
      <div class="card-body" style="padding:20px;">
        <div style="margin-bottom:16px;">
          <span style="color:#475569;font-size:13px;font-weight:700;letter-spacing:0.5px;text-transform:uppercase;"><?= lang('Projects.xin_tasks_status'); ?></span>
        </div>
        <div class="row d-flex justify-content-center align-items-center">
          <div class="col">
            <div id="staff-task-status-chart"></div>
          </div>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-xl-12 col-md-12">
        <div class="card" style="border-radius:16px; border:1.5px solid rgba(245, 158, 11, 0.25); box-shadow: 0 4px 15px -3px rgba(245, 158, 11, 0.05); margin-bottom: 24px;">
          <div class="card-body" style="padding:20px;">
            <div style="margin-bottom:16px;">
              <span style="color:#475569;font-size:13px;font-weight:700;letter-spacing:0.5px;text-transform:uppercase;"><?= lang('Dashboard.left_ticket_priority'); ?></span>
            </div>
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
  <div class="col-xl-6 col-md-12">
    <?php if ($show_indicator_row): ?>
    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- WIDGET SIMPLE: SKOR PERFORMA & INDIKATOR BULAN INI     -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <div class="card" style="border-radius:16px; border:1.5px solid rgba(99, 102, 241, 0.2); box-shadow: 0 4px 15px -3px rgba(99, 102, 241, 0.05); margin-bottom: 24px;">
      <div class="card-body" style="padding:16px 20px;">
        <!-- Header: Skor Performa -->
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
          <div style="display:flex; align-items:center; gap:8px;">
            <div style="width:28px; height:28px; border-radius:8px; background:rgba(99, 102, 241, 0.12); display:flex; align-items:center; justify-content:center; color:#6366f1; font-size:13px;">
              <i class="feather icon-trending-up"></i>
            </div>
            <div>
              <div style="display:flex; align-items:center; gap:6px;">
                <span style="font-size:12px; font-weight:700; color:#334155; text-transform:uppercase; letter-spacing:0.5px;">
                  Skor Performa Bulan Ini
                </span>
                <span class="badge badge-light-primary" style="font-size:9.5px; font-weight:600;">
                  <?= $overall_indicator_count ?> Indikator
                </span>
              </div>
            </div>
          </div>
          <span style="font-size:18px; font-weight:800; color:<?= $overall_pct >= 100 ? '#16a34a' : ($overall_pct >= 50 ? '#6366f1' : '#f59e0b') ?>; line-height:1;">
            <?= $overall_pct ?>%
          </span>
        </div>

        <!-- Overall Progress Bar -->
        <div style="background:#e9ecef; border-radius:99px; height:6px; overflow:hidden; margin-bottom:14px;">
          <div style="width:<?= min(100, $overall_pct) ?>%; background:<?= $overall_pct >= 100 ? '#16a34a' : ($overall_pct >= 50 ? '#6366f1' : '#f59e0b') ?>; height:100%; border-radius:99px; transition:width .5s;"></div>
        </div>

        <!-- 2x2 Mini Indicator Badges -->
        <div class="row" style="margin: 0 -5px;">
          <?php if ($is_courier_role): ?>
          <div class="col-sm-6 px-1 mb-2">
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:8px 10px;">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                <span style="font-size:11px; font-weight:700; color:#334155;">
                  <i class="feather icon-truck mr-1 text-primary"></i>Pengantaran
                </span>
                <span style="font-size:11px; font-weight:800; color:<?= $dash_pct_kurir >= 100 ? '#16a34a' : '#6366f1' ?>;">
                  <?= $dash_act_kurir ?>/<?= $dash_tg_kurir ?> <small style="font-size:9.5px;font-weight:600;">(<?= $dash_pct_kurir ?>%)</small>
                </span>
              </div>
              <div style="background:#e2e8f0; border-radius:99px; height:5px; overflow:hidden; margin-bottom:4px;">
                <div style="width:<?= min(100, $dash_pct_kurir) ?>%; background:<?= $dash_pct_kurir >= 100 ? '#16a34a' : '#6366f1' ?>; height:100%; border-radius:99px;"></div>
              </div>
              <div style="display:flex; justify-content:space-between; align-items:center; font-size:9.5px; color:#64748b;">
                <span><?= $dash_pct_kurir >= 100 ? '<span class="text-success font-weight-bold"><i class="feather icon-check"></i> Tercapai</span>' : 'Sisa ' . max(0, $dash_tg_kurir - $dash_act_kurir) . ' lagi' ?></span>
                <?php if ($can_view_kurir): ?>
                <a href="<?= site_url('erp/kurir') ?>" class="text-primary font-weight-bold" style="text-decoration:none;">Laporan →</a>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Komponen PENGAMBILAN (jemput) — sebelumnya tidak pernah muncul -->
          <div class="col-sm-6 px-1 mb-2">
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:8px 10px;">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                <span style="font-size:11px; font-weight:700; color:#334155;">
                  <i class="feather icon-rotate-ccw mr-1" style="color:#f59e0b;"></i>Pengambilan
                </span>
                <span style="font-size:11px; font-weight:800; color:<?= $dash_pct_jemput >= 100 ? '#16a34a' : '#f59e0b' ?>;">
                  <?= $dash_act_jemput ?>/<?= $dash_tg_jemput ?> <small style="font-size:9.5px;font-weight:600;">(<?= $dash_pct_jemput ?>%)</small>
                </span>
              </div>
              <div style="background:#e2e8f0; border-radius:99px; height:5px; overflow:hidden; margin-bottom:4px;">
                <div style="width:<?= min(100, $dash_pct_jemput) ?>%; background:<?= $dash_pct_jemput >= 100 ? '#16a34a' : '#f59e0b' ?>; height:100%; border-radius:99px;"></div>
              </div>
              <div style="display:flex; justify-content:space-between; align-items:center; font-size:9.5px; color:#64748b;">
                <span><?= $dash_pct_jemput >= 100 ? '<span class="text-success font-weight-bold"><i class="feather icon-check"></i> Tercapai</span>' : 'Sisa ' . max(0, $dash_tg_jemput - $dash_act_jemput) . ' lagi' ?></span>
                <?php if ($can_view_kurir): ?>
                <a href="<?= site_url('erp/kurir') ?>" class="text-primary font-weight-bold" style="text-decoration:none;">Laporan →</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endif; ?>

          <?php foreach ($dash_other_indicators as $oi): ?>
          <div class="col-sm-6 px-1 mb-2">
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:8px 10px;">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                <span style="font-size:11px; font-weight:700; color:#334155; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?= esc($oi['name']) ?>">
                  <i class="feather <?= $ind_icon[$oi['source_type']] ?? 'icon-target' ?> mr-1 text-primary"></i><?= esc($oi['name']) ?>
                </span>
                <span style="font-size:11px; font-weight:800; color:<?= $oi['pct'] >= 100 ? '#16a34a' : '#6366f1' ?>; white-space:nowrap;">
                  <?= $oi['actual'] ?>/<?= rtrim(rtrim(number_format($oi['target'], 2, '.', ''), '0'), '.') ?> <small style="font-size:9.5px;font-weight:600;">(<?= $oi['pct'] ?>%)</small>
                </span>
              </div>
              <div style="background:#e2e8f0; border-radius:99px; height:5px; overflow:hidden; margin-bottom:4px;">
                <div style="width:<?= min(100, $oi['pct']) ?>%; background:<?= $oi['pct'] >= 100 ? '#16a34a' : '#6366f1' ?>; height:100%; border-radius:99px;"></div>
              </div>
              <div style="display:flex; justify-content:space-between; align-items:center; font-size:9.5px; color:#64748b;">
                <span>
                  <?= $oi['pct'] >= 100
                      ? '<span class="text-success font-weight-bold"><i class="feather icon-check"></i> Tercapai</span>'
                      : ($oi['is_reverse']
                          ? 'Maks ' . rtrim(rtrim(number_format($oi['target'], 2, '.', ''), '0'), '.') . ' ' . esc($oi['unit'])
                          : 'Sisa ' . max(0, $oi['target'] - $oi['actual']) . ' ' . esc($oi['unit']) . ' lagi') ?>
                </span>
                <?php if (!empty($ind_report_link[$oi['source_type']])): ?>
                <a href="<?= $ind_report_link[$oi['source_type']] ?>" class="text-primary font-weight-bold" style="text-decoration:none;">Laporan →</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <div class="card" style="border-radius:16px; border:1.5px solid rgba(16, 185, 129, 0.25); box-shadow: 0 4px 15px -3px rgba(16, 185, 129, 0.05); margin-bottom: 24px;">
      <div class="card-body" style="padding:20px;">
        <div style="margin-bottom:16px; display:flex; align-items:center; justify-content:space-between;">
          <span style="color:#475569;font-size:13px;font-weight:700;letter-spacing:0.5px;text-transform:uppercase;"><?= lang('Payroll.xin_my_payroll_monthly_report'); ?></span>
          <button id="payroll-toggle-visibility" onclick="togglePayrollVisibility()" title="Sembunyikan/Tampilkan gaji"
            style="background:none;border:none;cursor:pointer;padding:4px 6px;border-radius:8px;color:#94a3b8;transition:color .2s,background .2s;display:flex;align-items:center;"
            onmouseover="this.style.background='#f1f5f9';this.style.color='#475569';"
            onmouseout="this.style.background='none';this.style.color='#94a3b8';">
            <i id="payroll-eye-icon" class="feather icon-eye" style="font-size:16px;"></i>
          </button>
        </div>
        <div class="row pb-2 mb-3" style="margin:0 -4px;">
          <div class="col-6 px-1">
            <div class="p-3 rounded" style="background:linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, rgba(16, 185, 129, 0.02) 100%); border-radius:14px; border:1.5px solid rgba(16, 185, 129, 0.2); box-shadow:0 2px 6px rgba(16, 185, 129, 0.04);">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span style="font-size:10px; color:#059669; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;"><?= lang('Main.xin_total'); ?></span>
                <div style="width:26px; height:26px; border-radius:8px; background:rgba(16, 185, 129, 0.15); color:#059669; display:flex; align-items:center; justify-content:center; font-size:12px;">
                  <i class="feather icon-credit-card"></i>
                </div>
              </div>
              <div id="payroll-total-val" style="font-size:17px; font-weight:800; color:#065f46; line-height:1.2; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= number_to_currency(staff_total_payroll(), $currency, null, 0); ?></div>
            </div>
          </div>
          <div class="col-6 px-1">
            <div class="p-3 rounded" style="background:linear-gradient(135deg, rgba(99, 102, 241, 0.08) 0%, rgba(99, 102, 241, 0.02) 100%); border-radius:14px; border:1.5px solid rgba(99, 102, 241, 0.2); box-shadow:0 2px 6px rgba(99, 102, 241, 0.04);">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span style="font-size:10px; color:#4f46e5; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;"><?= lang('Payroll.xin_payroll_this_month'); ?></span>
                <div style="width:26px; height:26px; border-radius:8px; background:rgba(99, 102, 241, 0.15); color:#4f46e5; display:flex; align-items:center; justify-content:center; font-size:12px;">
                  <i class="feather icon-calendar"></i>
                </div>
              </div>
              <div id="payroll-month-val" style="font-size:17px; font-weight:800; color:#3730a3; line-height:1.2; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= number_to_currency(staff_payroll_this_month(), $currency, null, 0); ?></div>
            </div>
          </div>
        </div>
        <div id="staff-payroll-chart"></div>
        <!-- Script diletakkan LANGSUNG setelah semua elemen termasuk grafik, berjalan synchronous tanpa menunggu DOMContentLoaded -->
        <script>
        (function() {
          var DOTS  = '••••••';
          var total = document.getElementById('payroll-total-val');
          var month = document.getElementById('payroll-month-val');
          var icon  = document.getElementById('payroll-eye-icon');
          var chart = document.getElementById('staff-payroll-chart');

          function applyState() {
            if (!total || !month || !icon) return;
            var hidden = localStorage.getItem('payrollHidden') === '1';
            if (hidden) {
              if (!total.dataset.original) total.dataset.original = total.textContent;
              if (!month.dataset.original) month.dataset.original = month.textContent;
              total.textContent = DOTS;
              month.textContent = DOTS;
              icon.classList.remove('icon-eye');
              icon.classList.add('icon-eye-off');
              if (chart) chart.style.display = 'none';
            } else {
              if (total.dataset.original) total.textContent = total.dataset.original;
              if (month.dataset.original) month.textContent = month.dataset.original;
              icon.classList.remove('icon-eye-off');
              icon.classList.add('icon-eye');
              if (chart) chart.style.display = 'block';
            }
          }

          // Jalankan SEKARANG (elemen sudah ada karena script ada di bawah elemen)
          applyState();

          window.togglePayrollVisibility = function() {
            var isHidden = localStorage.getItem('payrollHidden') === '1';
            localStorage.setItem('payrollHidden', isHidden ? '0' : '1');
            applyState();
          };
        })();
        </script>
      </div>
    </div>
    <div class="card" style="border-radius:16px; border:1.5px solid rgba(16, 185, 129, 0.25); box-shadow: 0 4px 15px -3px rgba(16, 185, 129, 0.05); margin-bottom: 24px;">
      <div class="card-body" style="padding:20px;">
        <div style="margin-bottom:16px;">
          <span style="color:#475569;font-size:13px;font-weight:700;letter-spacing:0.5px;text-transform:uppercase;"><?= lang('Projects.xin_projects_status'); ?></span>
        </div>
        <div class="row d-flex justify-content-center align-items-center">
          <div class="col">
            <div id="staff-project-status-chart"></div>
          </div>
        </div>
      </div>
    </div><!-- end card projects status -->
  </div><!-- end col-xl-6 right column -->
</div><!-- end main row -->

<!-- ═══════════════════════════════════════════════════════ -->
<!-- WIDGET: CREATIVE IDEAS / IDE KREATIF                  -->
<!-- ═══════════════════════════════════════════════════════ -->
<!-- SIDE-BY-SIDE WIDGETS: SUBSCRIPTIONS & PENYEWA JATUH TEMPO -->
<!-- ═══════════════════════════════════════════════════════ -->
<?php
  $has_sub_access    = ($user_info['user_type'] === 'company') || in_array('subscription1', staff_role_resource());
  $has_rental_access = ($user_info['user_type'] === 'company') || in_array('rental_expiring_widget', staff_role_resource()) || in_array('subscription1', staff_role_resource());

  $sub_col_class    = ($has_sub_access && $has_rental_access) ? 'col-xl-6 col-md-12' : 'col-12';
  $rental_col_class = ($has_sub_access && $has_rental_access) ? 'col-xl-6 col-md-12' : 'col-12';
?>

<?php if ($has_sub_access || $has_rental_access): ?>
<div class="row">

  <!-- 1. WIDGET: LANGGANAN JATUH TEMPO -->
  <?php if ($has_sub_access): ?>
  <?php
    $db_sub_widget = \Config\Database::connect();
    $comp_id_sub = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
    $today_sub = date('Y-m-d');
    $threshold_sub = date('Y-m-d', strtotime('+14 days'));

    $expiring_subscriptions = $db_sub_widget->table('ci_subscriptions')
        ->where('company_id', $comp_id_sub)
        ->where('end_date <=', $threshold_sub)
        ->orderBy('end_date', 'ASC')
        ->get()->getResultArray();

    $_sub_expired = 0;
    foreach ($expiring_subscriptions as $s_item) {
        if (strtotime($s_item['end_date']) < strtotime($today_sub)) {
            $_sub_expired++;
        }
    }
  ?>
  <div class="<?= $sub_col_class ?>">
    <div class="card" style="border-radius:16px; border:1.5px solid rgba(245, 158, 11, 0.3); box-shadow:0 4px 15px -3px rgba(245, 158, 11, 0.06); margin-bottom:24px;">
      <div class="card-header bg-white d-flex align-items-center justify-content-between py-2.5 px-3" style="border-bottom:1px solid #f1f5f9; border-radius:16px 16px 0 0;">
        <div class="d-flex align-items-center flex-wrap gap-1" style="min-width:0;">
          <i class="feather icon-alert-circle text-warning mr-2" style="font-size:16px; flex-shrink:0;"></i>
          <span style="font-weight:700; color:#1e293b; font-size:13.5px; letter-spacing:0.1px; white-space:nowrap;">Langganan Jatuh Tempo</span>
          <span class="badge badge-warning ml-1" style="font-size:9.5px; border-radius:20px; font-weight:700; padding:2px 7px;"><?= count($expiring_subscriptions) ?></span>
          <?php if ($_sub_expired > 0): ?>
            <span class="badge badge-danger ml-1" style="font-size:9.5px; border-radius:20px; font-weight:700; padding:2px 7px;"><?= $_sub_expired ?> Expired</span>
          <?php endif; ?>
        </div>
        <a href="<?= site_url('erp/subscriptions') ?>" class="btn btn-xs btn-light-warning waves-effect flex-shrink-0 ml-1" style="border-radius:6px; font-size:11px; font-weight:600; padding:3px 8px;">
          Kelola <i class="feather icon-arrow-right ml-1"></i>
        </a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($expiring_subscriptions)): ?>
          <div class="text-center py-4 text-muted" style="font-size:12.5px;">
            <i class="feather icon-check-circle text-success mr-1" style="font-size:22px; display:block; margin-bottom:8px;"></i>
            Tidak ada langganan yang jatuh tempo dalam 14 hari.
          </div>
        <?php else: ?>
          <div class="table-responsive" style="max-height:360px; overflow-y:auto; overflow-x:hidden;">
            <table class="table table-hover align-middle mb-0" style="font-size:11.5px; width:100%; table-layout:fixed;">
              <thead style="background:#f8fafc; position:sticky; top:0; z-index:1;">
                <tr>
                  <th style="width:38%; padding:8px 12px; color:#64748b; font-weight:600; font-size:10.5px; border-bottom:1px solid #edf2f7;">LANGGANAN</th>
                  <th class="text-center" style="width:18%; padding:8px 4px; color:#64748b; font-weight:600; font-size:10.5px; border-bottom:1px solid #edf2f7;">BIAYA</th>
                  <th class="text-center" style="width:26%; padding:8px 4px; color:#64748b; font-weight:600; font-size:10.5px; border-bottom:1px solid #edf2f7;">STATUS</th>
                  <th class="text-right" style="width:18%; padding:8px 12px; color:#64748b; font-weight:600; font-size:10.5px; border-bottom:1px solid #edf2f7;">AKSI</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($expiring_subscriptions as $sub): ?>
                  <?php
                    $end_t = strtotime($sub['end_date']);
                    $today_t = strtotime($today_sub);
                    if ($end_t < $today_t) {
                      $days_passed = (int)round(($today_t - $end_t) / (60 * 60 * 24));
                      if ($days_passed <= 0) $days_passed = 1;
                      $badge = '<span class="badge badge-light-danger" style="font-size:9.5px;font-weight:600;padding:2.5px 6px;border-radius:6px;"><i class="fas fa-exclamation-triangle mr-1"></i>Lewat ' . $days_passed . ' Hari</span>';
                    } else {
                      $days_left = (int)round(($end_t - $today_t) / (60 * 60 * 24));
                      if ($days_left <= 0) {
                        $badge = '<span class="badge badge-light-warning" style="font-size:9.5px;font-weight:600;padding:2.5px 6px;border-radius:6px;"><i class="fas fa-clock mr-1"></i>Hari Ini</span>';
                      } else {
                        $badge = '<span class="badge badge-light-warning" style="font-size:9.5px;font-weight:600;padding:2.5px 6px;border-radius:6px;"><i class="fas fa-hourglass-half mr-1"></i>Sisa ' . $days_left . ' Hari</span>';
                      }
                    }
                  ?>
                  <tr>
                    <td style="padding:7px 12px; vertical-align:middle; overflow:hidden;">
                      <strong class="text-dark d-block text-truncate" style="font-size:12px;" title="<?= esc($sub['title']) ?>"><?= esc($sub['title']) ?></strong>
                      <span class="badge badge-light-secondary text-truncate" style="font-size:9.5px; padding:2px 6px; max-width:100%; font-weight:500;"><?= esc($sub['category']) ?></span>
                    </td>
                    <td class="text-center" style="padding:7px 4px; vertical-align:middle;">
                      <span class="badge" style="background:#f1f5f9; color:#334155; border:1px solid #e2e8f0; font-size:10px; font-weight:700; padding:3px 8px; border-radius:12px; white-space:nowrap;">
                        Rp <?= number_format($sub['price'], 0, ',', '.') ?>
                      </span>
                    </td>
                    <td class="text-center" style="padding:7px 4px; vertical-align:middle; white-space:nowrap;">
                      <div><?= $badge ?></div>
                      <small class="text-muted d-block mt-0.5" style="font-size:9.5px;">s/d <?= date('d M Y', strtotime($sub['end_date'])) ?></small>
                    </td>
                    <td class="text-right" style="padding:7px 12px; vertical-align:middle; white-space:nowrap;">
                      <div class="d-flex align-items-center justify-content-end pr-1">
                        <a href="<?= site_url('erp/subscriptions') ?>" class="btn btn-xs btn-light-warning waves-effect" style="width:28px; height:28px; border-radius:7px; display:inline-flex; align-items:center; justify-content:center; padding:0; font-size:12px;" title="Perpanjang Langganan">
                          <i class="feather icon-repeat"></i>
                        </a>
                      </div>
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
  <?php endif; ?>

  <!-- 2. WIDGET: PENYEWA SELESAI DALAM 5 HARI -->
  <?php if ($has_rental_access): ?>
  <?php
    $db_rental_widget = \Config\Database::connect();
    $today_str = date('Y-m-d');
    $five_days_ahead = date('Y-m-d', strtotime('+5 days'));
    $sixty_days_past = date('Y-m-d', strtotime('-60 days'));

    $comp_id_rental = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

    try {
        $qBuilder = $db_rental_widget->table('ci_rentals r')
            ->select('r.rental_id, r.invoice_number, r.invoice_due_date, r.jenis_sewa, r.total_laptop, r.whatsapp, r.nama_pribadi, r.nama_perusahaan, r.renter_id, r.status_pembayaran, u.first_name, u.last_name')
            ->join('ci_erp_users u', 'u.user_id = r.renter_id', 'left')
            ->where('r.jenis_sewa !=', 'beli')
            ->where('r.invoice_due_date <=', $five_days_ahead)
            ->where('r.invoice_due_date >=', $sixty_days_past);

        if (!empty($comp_id_rental)) {
            $qBuilder->groupStart()
                ->where('u.company_id', $comp_id_rental)
                ->orWhere('r.renter_id IS NULL')
            ->groupEnd();
        }

        $qResult = $qBuilder->orderBy('r.invoice_due_date', 'ASC')->get();
        $expiring_rentals = $qResult ? $qResult->getResultArray() : [];
    } catch (\Throwable $e) {
        $expiring_rentals = [];
        log_message('error', 'staff_dashboard rental widget error: ' . $e->getMessage());
    }

    $_wr_overdue = 0; $_wr_today = 0; $_wr_soon = 0;
    foreach ($expiring_rentals as $_wr) {
        $_wr_diff = (new \DateTime($today_str))->diff(new \DateTime($_wr['invoice_due_date']));
        $_wr_sisa = $_wr_diff->invert ? -$_wr_diff->days : $_wr_diff->days;
        if ($_wr_sisa < 0) $_wr_overdue++;
        elseif ($_wr_sisa == 0) $_wr_today++;
        else $_wr_soon++;
    }
  ?>
  <div class="<?= $rental_col_class ?>">
    <div class="card" style="border-radius:16px; border:1.5px solid rgba(99, 102, 241, 0.25); box-shadow:0 4px 15px -3px rgba(99, 102, 241, 0.05); margin-bottom:24px;">
      <div class="card-header bg-white d-flex align-items-center justify-content-between py-2.5 px-3" style="border-bottom:1px solid #f1f5f9; border-radius:16px 16px 0 0;">
        <div class="d-flex align-items-center flex-wrap gap-1" style="min-width:0;">
          <i class="feather icon-clock text-primary mr-2" style="font-size:16px; flex-shrink:0;"></i>
          <span style="font-weight:700; color:#1e293b; font-size:13.5px; letter-spacing:0.1px; white-space:nowrap;">Penyewa Selesai dalam 5 Hari</span>
          <span class="badge badge-primary ml-1" style="font-size:9.5px; border-radius:20px; font-weight:700; padding:2px 7px;"><?= count($expiring_rentals) ?></span>
          <?php if ($_wr_overdue > 0): ?>
            <span class="badge badge-danger ml-1" style="font-size:9.5px; border-radius:20px; font-weight:700; padding:2px 7px;"><?= $_wr_overdue ?> Overdue</span>
          <?php endif; ?>
        </div>
        <a href="<?= site_url('erp/rental-list') ?>" class="btn btn-xs btn-light-primary waves-effect flex-shrink-0 ml-1" style="border-radius:6px; font-size:11px; font-weight:600; padding:3px 8px;">
          Lihat Semua <i class="feather icon-arrow-right ml-1"></i>
        </a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($expiring_rentals)): ?>
          <div class="text-center py-4 text-muted" style="font-size:12.5px;">
            <i class="feather icon-check-circle text-success mr-1" style="font-size:22px; display:block; margin-bottom:8px;"></i>
            Tidak ada masa sewa yang berakhir dalam 5 hari ke depan.
          </div>
        <?php else: ?>
          <div class="table-responsive" style="max-height:360px; overflow-y:auto; overflow-x:hidden;">
            <table class="table table-hover align-middle mb-0" style="font-size:11.5px; width:100%; table-layout:fixed;">
              <thead style="background:#f8fafc; position:sticky; top:0; z-index:1;">
                <tr>
                  <th style="width:38%; padding:8px 12px; color:#64748b; font-weight:600; font-size:10.5px; border-bottom:1px solid #edf2f7;">PENYEWA & INVOICE</th>
                  <th class="text-center" style="width:18%; padding:8px 4px; color:#64748b; font-weight:600; font-size:10.5px; border-bottom:1px solid #edf2f7;">JENIS/QTY</th>
                  <th class="text-center" style="width:26%; padding:8px 4px; color:#64748b; font-weight:600; font-size:10.5px; border-bottom:1px solid #edf2f7;">STATUS</th>
                  <th class="text-right" style="width:18%; padding:8px 12px; color:#64748b; font-weight:600; font-size:10.5px; border-bottom:1px solid #edf2f7;">AKSI</th>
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
                        $badge = '<span class="badge badge-light-danger" style="font-size:9.5px;font-weight:600;padding:2.5px 6px;border-radius:6px;"><i class="fas fa-exclamation-triangle mr-1"></i>Lewat '.abs($sisa_hari).' Hari</span>';
                    } elseif ($sisa_hari == 0) {
                        $badge = '<span class="badge badge-light-warning" style="font-size:9.5px;font-weight:600;padding:2.5px 6px;border-radius:6px;"><i class="fas fa-clock mr-1"></i>Hari Ini</span>';
                    } else {
                        $badge = '<span class="badge badge-light-info" style="font-size:9.5px;font-weight:600;padding:2.5px 6px;border-radius:6px;"><i class="fas fa-hourglass-half mr-1"></i>'.$sisa_hari.' Hari</span>';
                    }
                  ?>
                  <tr>
                    <td style="padding:7px 12px; vertical-align:middle; overflow:hidden;">
                      <strong class="text-dark d-block text-truncate" style="font-size:12px;" title="<?= esc($client_name) ?>"><?= esc($client_name) ?></strong>
                      <span style="font-family:monospace; font-size:9.5px; color:#6366f1; font-weight:600;">
                        #<?= esc(substr($r['invoice_number'], 0, 11)) ?>…
                      </span>
                    </td>
                    <td class="text-center" style="padding:7px 4px; vertical-align:middle;">
                      <span class="badge" style="background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; font-size:10px; font-weight:600; padding:3px 8px; border-radius:12px; white-space:nowrap; display:inline-block; max-width:100%;" class="text-truncate">
                        <?= esc($r['jenis_sewa'] ?: 'Rental') ?> · <?= intval($r['total_laptop'] ?: 1) ?>u
                      </span>
                    </td>
                    <td class="text-center" style="padding:7px 4px; vertical-align:middle; white-space:nowrap;">
                      <div><?= $badge ?></div>
                      <small class="text-muted d-block mt-0.5" style="font-size:9.5px;"><?= date('d M Y', strtotime($due_date)) ?></small>
                    </td>
                    <td class="text-right" style="padding:7px 12px; vertical-align:middle; white-space:nowrap;">
                      <div class="d-flex align-items-center justify-content-end pr-1">
                        <?php if (!empty($clean_phone)): ?>
                          <a href="<?= $wa_link ?>" target="_blank" class="btn btn-xs btn-success waves-effect mr-1" style="width:28px; height:28px; border-radius:7px; display:inline-flex; align-items:center; justify-content:center; padding:0; font-size:12px;" title="Chat WA">
                            <i class="fab fa-whatsapp"></i>
                          </a>
                        <?php endif; ?>
                        <a href="<?= site_url('erp/rental-list') ?>" class="btn btn-xs btn-light-primary waves-effect" style="width:28px; height:28px; border-radius:7px; display:inline-flex; align-items:center; justify-content:center; padding:0; font-size:12px;" title="Detail">
                          <i class="feather icon-eye"></i>
                        </a>
                      </div>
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
  <?php endif; ?>

</div>
<?php endif; ?>