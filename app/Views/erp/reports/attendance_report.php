<?php

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\ShiftModel;
use App\Models\TimesheetModel;
use App\Models\ConstantsModel;
use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\StaffdetailsModel;
use App\Models\OvertimerequestModel;
use App\Models\EstimatesModel;
use App\Models\EstimatesitemsModel;

$SystemModel          = new SystemModel();
$RolesModel           = new RolesModel();
$UsersModel           = new UsersModel();
$MainModel            = new MainModel();
$ShiftModel           = new ShiftModel();
$ConstantsModel       = new ConstantsModel();
$TimesheetModel       = new TimesheetModel();
$DepartmentModel      = new DepartmentModel();
$DesignationModel     = new DesignationModel();
$StaffdetailsModel    = new StaffdetailsModel();
$OvertimerequestModel = new OvertimerequestModel();
$EstimatesModel       = new EstimatesModel();
$EstimatesitemsModel  = new EstimatesitemsModel();

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$request  = \Config\Services::request();

$staff_info     = udecode($_REQUEST['S']);
$seg_user_id    = $staff_info;
$req_month_year = $_REQUEST['M'];

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user_info['user_type'] == 'staff') {
  $timesheet_data = $TimesheetModel->where('company_id', $user_info['company_id'])
    ->where('employee_id', $seg_user_id)
    ->first();
  $user_data = $UsersModel->where('company_id', $user_info['company_id'])
    ->where('user_id', $seg_user_id)
    ->first();
  $employee_detail = $StaffdetailsModel->where('user_id', $seg_user_id)->first();
  $idesignations = $DesignationModel->where('company_id', $user_info['company_id'])
    ->where('designation_id', $employee_detail['designation_id'])
    ->first();
} else {
  $timesheet_data = $TimesheetModel->where('company_id', $usession['sup_user_id'])
    ->where('employee_id', $seg_user_id)
    ->first();
  $user_data = $UsersModel->where('company_id', $usession['sup_user_id'])
    ->where('user_id', $seg_user_id)
    ->first();
  $employee_detail = $StaffdetailsModel->where('user_id', $seg_user_id)->first();
  $idesignations = $DesignationModel->where('company_id', $usession['sup_user_id'])
    ->where('designation_id', $employee_detail['designation_id'])
    ->first();
}
$designation_name = $idesignations ? $idesignations['designation_name'] : '';

$date_info   = strtotime($req_month_year . '-01');
$imonth_year = explode('-', $req_month_year);
$day         = date('d', $date_info);
$month       = date($imonth_year[1], $date_info);
$year        = date($imonth_year[0], $date_info);
$date        = date("F, Y", strtotime($req_month_year . '-01'));
$daysInMonth = date('t', $date_info);
$day         = date('d', $date_info);
$month       = date('m', $date_info);
$year        = date('Y', $date_info);

$ci_erp_settings = $SystemModel->where('setting_id', 1)->first();

$db = \Config\Database::connect();

$libur_nasional = [];
$api_url = "https://api-harilibur.vercel.app/api?month=" . (int)$month . "&year=$year";
$curl = curl_init($api_url);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($curl);
curl_close($curl);

if ($response !== false) {
  $data_hari_libur = json_decode($response, true);
  if (is_array($data_hari_libur)) {
    foreach ($data_hari_libur as $libur) {
      // Pastikan format tanggal jadi YYYY-MM-DD
      $date_parts = explode('-', $libur['holiday_date']);
      $fixed_date = sprintf('%04d-%02d-%02d', $date_parts[0], $date_parts[1], $date_parts[2]);

      $libur_nasional[$fixed_date] = $libur['holiday_name'];
    }
  }
}
?>

<div class="row justify-content-md-center">
  <!-- [ Estimate/Attendance view ] start -->
  <div class="col-md-8">
    <div class="container">
      <div>
        <div class="card" id="printTable">
          <div class="card-header">
            <h5>
              <img class="img-fluid" width="171" height="30" src="<?= base_url(); ?>/uploads/logo/other/<?= $ci_erp_settings['other_logo']; ?>" alt="">
            </h5>
          </div>
          <div class="card-body pb-0">
            <div class="row invoive-info d-print-inline-flex justify-content-md-center">
              <div class="col-md-6">
                <div class="media user-about-block align-items-center mt-0">
                  <div class="position-relative d-inline-block">
                    <img class="img-radius img-fluid wid-80" src="<?= staff_profile_photo($seg_user_id); ?>" alt="<?= $user_data['first_name'] . ' ' . $user_data['last_name']; ?>">
                  </div>
                  <div class="media-body ml-3">
                    <h6 class="mb-1"><?= $user_data['first_name'] . ' ' . $user_data['last_name']; ?></h6>
                    <p class="mb-0 text-muted"><?= $designation_name; ?></p>
                    <p class="mb-0 text-muted"><?= $user_data['email']; ?></p>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <h5 class="m-b-10 text-primary text-uppercase"><?= lang('Attendance.xin_attendance_month'); ?></h5>
                <h4 class="text-uppercase text-primary m-l-30">
                  <strong><?= $date; ?></strong>
                </h4>
              </div>
            </div>
            <!-- Tabel Laporan -->
            <div class="row">
              <div class="col-sm-12 col-md-12">
                <div class="table-responsive">
                  <table class="table invoice-detail-table">
                    <thead>
                      <tr class="thead-default">
                        <th><?= lang('Main.xin_day'); ?></th>
                        <th><?= lang('Main.xin_e_details_date'); ?></th>
                        <th><?= lang('Main.xin_estimated'); ?></th>
                        <th><?= lang('Main.xin_estimated_item'); ?></th>
                        <th><?= lang('Main.xin_task'); ?></th>
                        <th>&nbsp;</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php 
                      $shift_info = [];
              if (!empty($employee_detail) && !empty($employee_detail['office_shift_id'])) {
                $shift_info = $ShiftModel->where('office_shift_id', $employee_detail['office_shift_id'])->first();
              }
              ?>
                      <?php for ($i = 1; $i <= $daysInMonth; $i++): ?>
                        <?php
                        $dayPadded = str_pad($i, 2, '0', STR_PAD_LEFT);
                        $attendance_date = $year . '-' . $month . '-' . $dayPadded;
                        $get_day = strtotime($attendance_date);
                        $dayName = date('l', $get_day);

                        // Ambil semua estimate untuk tanggal tersebut dan client tertentu
                        $estimates = $EstimatesModel
                          ->where('estimate_date', $attendance_date)
                          ->where('client_id', $seg_user_id)
                          ->findAll();

                        // Hitung total jumlah item dari setiap estimate
                        $totalItemCount = 0;
                        if (!empty($estimates)) {
                          foreach ($estimates as $estimate) {
                            $itemCount = $EstimatesitemsModel
                              ->where('estimate_id', $estimate['estimate_id'])
                              ->countAllResults();
                            $totalItemCount += $itemCount;
                          }
                        }
                        $estimateCount = count($estimates);

                        // Ambil daftar task untuk hari tersebut (dari ci_estimates_items)
                        // Gunakan join untuk filter berdasarkan estimate_date dan client_id
                        $builder = $db->table('ci_estimates_items');
                        $builder->select('ci_estimates_items.item_name')
                          ->join('ci_estimates', 'ci_estimates.estimate_id = ci_estimates_items.estimate_id', 'left')
                          ->where('ci_estimates.client_id', $seg_user_id)
                          ->where('ci_estimates.estimate_date', $attendance_date)
                          ->orderBy('ci_estimates_items.estimate_item_id', 'ASC');
                        $tasksForDay = $builder->get()->getResultArray();

                        $taskList = '<ol style="margin-bottom:0;">';

                        // Deteksi nama field jam kerja berdasarkan nama hari
                        $dayName = date('l', $get_day);
                        $lower_day = strtolower($dayName); // ex: 'monday'
                        $in_key = $lower_day . '_in_time';
                        $out_key = $lower_day . '_out_time';

                        // Cek apakah hari Minggu
                        $isSunday = ($dayName == 'Sunday');

                        // Cek apakah hari libur nasional
                        $isHoliday = isset($libur_nasional[$attendance_date]);

                        // Normalisasi jam kerja dari shift
                        $jam_masuk = isset($shift_info[$in_key]) ? trim($shift_info[$in_key]) : '';
                        $jam_pulang = isset($shift_info[$out_key]) ? trim($shift_info[$out_key]) : '';

                        // Tampilkan Libur jika Minggu atau libur nasional
                        if ($isSunday) {
                          $taskList .= '<li><span class="text-danger font-weight-bold">[Libur] Hari Minggu</span></li>';
                        }
                        if ($isHoliday) {
                          $taskList .= '<li><span class="text-danger font-weight-bold">[Libur Nasional] ' . esc($libur_nasional[$attendance_date]) . '</span></li>';
                        }

                        // Jika bukan libur dan jam kerja tersedia, tampilkan jam kerja
                        if (!$isSunday && !$isHoliday && !empty($jam_masuk) && !empty($jam_pulang)) {
                          $jam_kerja = '<strong>Jam Kerja:</strong> ' . $jam_masuk . ' - ' . $jam_pulang;
                          $taskList .= '<li>' . $jam_kerja . '</li>';
                        }

                        // Jika bukan libur tapi tidak ada jam kerja, tandai sebagai Libur
                        if (!$isSunday && !$isHoliday && empty($jam_masuk) && empty($jam_pulang)) {
                          $taskList .= '<li><span class="text-danger font-weight-bold">Libur</span></li>';
                        }

                        // Tambahkan task dari estimate jika ada
                        if (!empty($tasksForDay)) {
                          foreach ($tasksForDay as $task) {
                            $taskList .= '<li>' . esc($task['item_name']) . '</li>';
                          }
                        }

                        // Jika tidak ada apa-apa, tambahkan default
                        if ($taskList === '<ol style="margin-bottom:0;">') {
                          $taskList .= '<li>-</li>';
                        }

                        $taskList .= '</ol>';


                        $estimateStatus = '<span class="text-dark">' . $estimateCount . ' Estimate(s)</span>';
                        $itemStatus = '<span class="text-dark">' . $totalItemCount . ' Item(s)</span>';
                        ?>
                        <tr>
                          <td width="150"><?= $dayName; ?></td>
                          <td width="200"><?= $attendance_date; ?></td>
                          <td><?= $estimateStatus; ?></td>
                          <td><?= $itemStatus; ?></td>
                          <td><?= $taskList; ?></td>
                          <td>&nbsp;</td>
                        </tr>
                      <?php endfor; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <!-- End Tabel Laporan -->
          </div>
        </div>
        <div class="row text-center d-print-none">
          <div class="col-sm-12 invoice-btn-group text-center">
            <button type="button" class="btn btn-print-invoice waves-effect waves-light btn-success m-b-10">
              <?= lang('Main.xin_print'); ?>
            </button>
          </div>
        </div>
      </div>
    </div>
    <!-- [ Estimate view ] end -->
  </div>
</div>