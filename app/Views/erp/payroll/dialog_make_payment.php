  <?php
  use App\Models\SystemModel;
  use App\Models\RolesModel;
  use App\Models\UsersModel;
  use App\Models\ContractModel;
  use App\Models\StaffdetailsModel;
  use App\Models\AccountsModel;

  // --- PASTE DEBUG CODE HERE ---
$session = \Config\Services::session();
$request = \Config\Services::request();
$field_id = $request->getGet('field_id'); // Ensure this variable exists

// Only run debug if we have an ID
// if($field_id){
//     $debugModel = new \App\Models\EmployeeOptionalDeductionsModel();
//     $debugData = $debugModel->where('user_id', udecode($field_id))->findAll();
//     $debugDate = udecode($request->getGet('payment_date'));
//     $debugTarget = date('F', strtotime($debugDate));

//     echo "<div style='background:yellow; padding:10px; border:2px solid red; font-size:12px; margin-bottom:15px;'>";
//     echo "<strong>DEBUG INFO:</strong><br>";
//     echo "Target Date from URL: " . $debugDate . "<br>";
//     echo "Target Month (We are looking for): <strong>[" . $debugTarget . "]</strong><br>";
//     echo "<hr><strong>DATABASE RECORDS FOUND for User ".udecode($field_id).":</strong><br>";
//     if(empty($debugData)) {
//         echo "No records found in 'ci_employee_optional_deductions' table for this user.<br>";
//     }
//     foreach($debugData as $row) {
//         echo "ID: " . $row['id'] . " | Month in DB: <strong>[" . $row['month'] . "]</strong> | Amount: " . $row['contract_amount'] . "<br>";
//     }
//     echo "</div>";
// }

  $session = \Config\Services::session();
  $usession = $session->get('sup_username');
  $request = \Config\Services::request();
  $UsersModel = new UsersModel();		
  $ContractModel = new ContractModel();	
  $SystemModel = new SystemModel();
  $StaffdetailsModel = new StaffdetailsModel();

  $xin_system = erp_company_settings();
  /* Assets view */
  $get_animate = '';
  if($request->getGet('data') === 'payroll' && $request->getGet('field_id')){
      $user_id = udecode($field_id);
      $payment_date = $request->getGet('payment_date');
      $advance_salary = $request->getGet('advance_salary');
      $loan = $request->getGet('loan');
      $user_info = $UsersModel->where('user_id', $user_id)->first();
      $user_detail = $StaffdetailsModel->where('user_id', $user_info['user_id'])->first();
      $ibasic_salary = $user_detail['basic_salary'];

      
      // Bulan payroll yang sedang diproses (format Y-m, misal "2026-07")
      $pay_month_ym = date('Y-m', strtotime(udecode($payment_date)));

      // Helper: query ContractModel dengan filter bulan — tampilkan jika is_fixed=1 ATAU month_year sesuai
      $contractByType = function(string $type) use ($ContractModel, $user_id, $pay_month_ym): array {
          return $ContractModel
              ->where('user_id', $user_id)
              ->where('salay_type', $type)
              ->groupStart()
                  ->where('is_fixed', 1)
                  ->orWhere('month_year', $pay_month_ym)
              ->groupEnd()
              ->findAll();
      };

      // Salary Options //
      // 1. Allowances
      $salary_allowances = $contractByType('allowances');
      $count_allowances  = count($salary_allowances);
      $allowance_amount  = 0;
      foreach ($salary_allowances as $sl_allowances) {
          $allowance_amount += $sl_allowances['contract_amount'];
      }
      // 2. Commissions
      $salary_commissions  = $contractByType('commissions');
      $count_commissions   = count($salary_commissions);
      $commissions_amount  = 0;
      foreach ($salary_commissions as $sl_salary_commissions) {
          $commissions_amount += $sl_salary_commissions['contract_amount'];
      }
      // 3. Other Payments
      $other_payments        = $contractByType('other_payments');
      $count_other_payments  = count($other_payments);
      $other_payments_amount = 0;
      foreach ($other_payments as $sl_other_payments) {
          $other_payments_amount += $sl_other_payments['contract_amount'];
      }
      // 4. Statutory Deductions
      $statutory_deductions        = $contractByType('statutory');
      $count_statutory_deductions  = count($statutory_deductions);
      $statutory_deductions_amount = 0;
      foreach ($statutory_deductions as $sl_salary_statutory_deductions) {
          $statutory_deductions_amount += $sl_salary_statutory_deductions['contract_amount'];
      }

    // 5. Optional Deductions (FIXED: Translate Month to Indonesian)
    $EmployeeOptionalDeductionsModel = new \App\Models\EmployeeOptionalDeductionsModel();
    
    // 1. Get English Month from URL
    $decoded_date = udecode($payment_date); // "2026-02"
    $english_month = date('F', strtotime($decoded_date)); // "February"
    
    // 2. Translate to Indonesian (Lowercase) to match Database
    $month_map = [
        'January' => 'januari', 'February' => 'februari', 'March' => 'maret',
        'April' => 'april', 'May' => 'mei', 'June' => 'juni',
        'July' => 'juli', 'August' => 'agustus', 'September' => 'september',
        'October' => 'oktober', 'November' => 'november', 'December' => 'desember'
    ];
    $target_month = isset($month_map[$english_month]) ? $month_map[$english_month] : strtolower($english_month);
    
    $optional_deductions = $EmployeeOptionalDeductionsModel
        ->where('user_id', $user_id)
        ->where('month', $target_month)
        ->findAll();
        
    $optional_deductions_amount = 0;
    foreach($optional_deductions as $sl_optional) {
        $optional_deductions_amount += $sl_optional['contract_amount'];
    }
    $count_optional_deductions = count($optional_deductions);

      // [Ongkir Kurir — prioritaskan dari ci_kurir_delivery_logs (25rb kirim, 25rb jemput), fallback ci_rentals]
      $total_ongkir = 0;
      $ongkir_rows = [];
      $db_ongkir_staff = \Config\Database::connect();
      $ongkir_month = date('Y-m', strtotime(udecode($payment_date)));
      
      if ($db_ongkir_staff->tableExists('ci_kurir_delivery_logs')) {
          $log_rows = $db_ongkir_staff->table('ci_kurir_delivery_logs kdl')
              ->select('kdl.*, r.invoice_number')
              ->join('ci_rentals r', 'kdl.rental_id = r.rental_id', 'left')
              ->where('kdl.kurir_id', $user_id)
              ->like('kdl.tanggal', $ongkir_month, 'after')
              // Penyewa yang ambil sendiri di toko tidak menerima pengantaran:
              // biaya kirimnya tidak boleh dihitung sebagai pendapatan kurir.
              ->groupStart()
                  ->where('r.tipe_pengiriman IS NULL', null, false)
                  ->orNotLike('r.tipe_pengiriman', 'Ambil Sendiri')
              ->groupEnd()
              ->orderBy('kdl.tanggal', 'ASC')
              ->get()->getResultArray();
          if (!empty($log_rows)) {
              foreach ($log_rows as $lr) {
                  $total_ongkir += (int)($lr['ongkir'] ?? 0);
                  $ongkir_rows[] = [
                      'invoice_number' => $lr['invoice_number'] ?? ('Rental #' . $lr['rental_id']),
                      'invoice_date'   => $lr['tanggal'],
                      'tipe_aktivitas' => $lr['tipe_aktivitas'] ?? 'pengantaran',
                      'biaya_kirim'    => (int)($lr['ongkir'] ?? 25000),
                  ];
              }
          }
      }
      
      if ($total_ongkir === 0 && empty($ongkir_rows)) {
          $rentals_rows = $db_ongkir_staff->table('ci_rentals')
              ->where('kurir_id', $user_id)
              ->groupStart()
                  ->where('status', 'completed')
                  ->orWhere('status', 'Completed')
                  ->orWhere('status', 'COMPLETED')
              ->groupEnd()
              ->like('invoice_date', $ongkir_month, 'after')
              // Ambil sendiri di toko = tanpa pengantaran = tanpa ongkir untuk kurir.
              ->groupStart()
                  ->where('tipe_pengiriman IS NULL', null, false)
                  ->orNotLike('tipe_pengiriman', 'Ambil Sendiri')
              ->groupEnd()
              ->get()->getResultArray();
              
          foreach ($rentals_rows as $or) {
              $total_ongkir += (int)($or['biaya_kirim'] ?? 0);
              $ongkir_rows[] = [
                  'invoice_number' => $or['invoice_number'],
                  'invoice_date'   => $or['invoice_date'],
                  'tipe_aktivitas' => 'pengantaran',
                  'biaya_kirim'    => (int)($or['biaya_kirim'] ?? 0),
              ];
          }
      }
      $allowance_amount += $total_ongkir;
      
      // [Uang Lembur (Overtime Request) — hitung dari ci_timesheet_request is_approved=1]
      $total_overtime = 0;
      $ot_rows = [];
      $db_ot_staff = \Config\Database::connect();
      if ($db_ot_staff->tableExists('ci_timesheet_request')) {
          $ot_rows = $db_ot_staff->table('ci_timesheet_request')
              ->where('staff_id', $user_id)
              ->where('is_approved', 1)
              ->where('overtime_amount >', 0)
              ->groupStart()
                  ->like('request_date', $pay_month_ym, 'after')
                  ->orWhere('request_month', $pay_month_ym)
              ->groupEnd()
              ->orderBy('request_date', 'ASC')
              ->get()->getResultArray();
          foreach ($ot_rows as $otr) {
              $total_overtime += (float)($otr['overtime_amount'] ?? 0);
          }
      }
      $allowance_amount += $total_overtime;

      // [Uang Makan — hitung dari ci_timesheet bulan payment]
      $UANG_MAKAN_PER_HARI = 20000;
      $db_meal = \Config\Database::connect();
      $meal_month     = date('Y-m', strtotime(udecode($payment_date)));
      $meal_month_start = $meal_month . '-01';
      $meal_month_end   = date('Y-m-t', strtotime($meal_month_start));

      // [Rekap Absensi — Telat Masuk, Pulang Cepat, Telat Istirahat, Tidak Masuk]
      // Sumber jadwal: ci_office_shifts (via staff_details.office_shift_id)
      // Sumber aktual: ci_timesheet (clock_in, clock_out, break_out, break_in)
      $POTONGAN_PER_HARI_ALPHA = 70000;
      $DURASI_ISTIRAHAT_NORMAL_MENIT = 60;

      $day_field_map = [
          'Monday'    => ['monday_in_time', 'monday_out_time'],
          'Tuesday'   => ['tuesday_in_time', 'tuesday_out_time'],
          'Wednesday' => ['wednesday_in_time', 'wednesday_out_time'],
          'Thursday'  => ['thursday_in_time', 'thursday_out_time'],
          'Friday'    => ['friday_in_time', 'friday_out_time'],
          'Saturday'  => ['saturday_in_time', 'saturday_out_time'],
          'Sunday'    => ['sunday_in_time', 'sunday_out_time'],
      ];

      $HolidaysModel = new \App\Models\HolidaysModel();
      $logged_in_user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
      $emp_company_id = ($logged_in_user['user_type'] == 'staff') ? $logged_in_user['company_id'] : $usession['sup_user_id'];
      $holidays = $HolidaysModel->where('company_id', $emp_company_id)
                                 ->where('is_publish', 1)
                                 ->where('start_date <=', $meal_month_end)
                                 ->where('end_date >=', $meal_month_start)
                                 ->findAll();
      $holiday_dates = [];
      foreach ($holidays as $h) {
          $h_period = new \DatePeriod(
              new \DateTime($h['start_date']),
              new \DateInterval('P1D'),
              (new \DateTime($h['end_date']))->modify('+1 day')
          );
          foreach ($h_period as $h_dt) {
              $holiday_dates[] = $h_dt->format('Y-m-d');
          }
      }

      $office_shift_id = $user_detail['office_shift_id'] ?? null;
      $shift_row = null;
      if (!empty($office_shift_id)) {
          $db_shift = \Config\Database::connect();
          $shift_row = $db_shift->table('ci_office_shifts')
              ->where('office_shift_id', $office_shift_id)
              ->get()->getRowArray();
      }

      $hari_kerja_wajib = 0;
      $jadwal_per_tanggal = [];
      $shift_ready = false;
      $shift_name = '';

      if ($shift_row) {
          $shift_ready = true;
          $shift_name  = $shift_row['shift_name'];

          // 1. Hitung hari kerja wajib dalam bulan ini berdasarkan jadwal shift
          $period = new \DatePeriod(
              new \DateTime($meal_month_start),
              new \DateInterval('P1D'),
              (new \DateTime($meal_month_end))->modify('+1 day')
          );
          foreach ($period as $dt) {
              $day_name = $dt->format('l'); // Monday, Tuesday, ...
              [$in_field, $out_field] = $day_field_map[$day_name];
              $in_time  = $shift_row[$in_field] ?? '';
              $out_time = $shift_row[$out_field] ?? '';
              if (!empty($in_time) && !empty($out_time)) {
                  $date_str = $dt->format('Y-m-d');
                  if (in_array($date_str, $holiday_dates)) {
                      continue; // Tanggal merah, lewati
                  }
                  $hari_kerja_wajib++;
                  $jadwal_per_tanggal[$date_str] = ['in' => $in_time, 'out' => $out_time];
              }
          }
      }

      // 2. Ambil semua record absensi aktual bulan ini
      $db_att = \Config\Database::connect();
      $att_rows = $db_att->table('ci_timesheet')
          ->where('employee_id', $user_id)
          ->where('attendance_date >=', $meal_month_start)
          ->where('attendance_date <=', $meal_month_end)
          ->get()->getResultArray();

      // 3. Hitung hari hadir dari semua record timesheet aktual bulan ini
      $hari_hadir = 0;
      $present_dates = [];
      foreach ($att_rows as $att) {
          $tgl = $att['attendance_date'];
          // Hitung hadir jika ada clock_in atau clock_out (tanpa filter jadwal shift)
          if (!empty($att['clock_in']) || !empty($att['clock_out'])) {
              // Jika shift_ready, pastikan hari itu bukan hari libur nasional
              if (!in_array($tgl, $holiday_dates)) {
                  $hari_hadir++;
                  $present_dates[] = $tgl;
              }
          }
      }
      // Jika shift_ready, hari_hadir tidak boleh melebihi hari_kerja_wajib
      if ($shift_ready && $hari_kerja_wajib > 0) {
          $hari_hadir = min($hari_hadir, $hari_kerja_wajib);
      }

      // Hitung uang makan total — hanya untuk shift OFFICE HOUR ISN
      // Jika staf ada lembur, maka hari kerja + jumlah hari lemburnya x 20.000
      $cnt_ot = count($ot_rows);
      $total_hari_uang_makan = $hari_hadir + $cnt_ot;
      $uang_makan_total = 0;
      if (stripos($shift_name, 'ISN') !== false) {
          $uang_makan_total = $total_hari_uang_makan * $UANG_MAKAN_PER_HARI;
      }
      $allowance_amount += $uang_makan_total;

      // 4. Hitung rekap absensi & potongan
      $hari_tidak_masuk = 0;
      $potongan_absensi_total = 0;

      $attendance_recap = [
          'shift_ready'        => $shift_ready,
          'shift_name'         => $shift_name,
          'hari_kerja_wajib'   => $hari_kerja_wajib,
          'hari_hadir'         => $hari_hadir,
          'hari_tidak_masuk'   => 0,
          'telat_menit'        => 0,
          'telat_count'        => 0,
          'pulang_cepat_menit' => 0,
          'pulang_cepat_count' => 0,
          'telat_istirahat_menit' => 0,
          'telat_istirahat_count' => 0,
          'absent_dates_str'   => '',
      ];

      if ($shift_ready && $hari_kerja_wajib > 0) {
          $hari_tidak_masuk = max(0, $hari_kerja_wajib - $hari_hadir);
          $attendance_recap['hari_tidak_masuk'] = $hari_tidak_masuk;
          $potongan_absensi_total = $hari_tidak_masuk * $POTONGAN_PER_HARI_ALPHA;

          foreach ($att_rows as $att) {
              $tgl = $att['attendance_date'];
              if (!isset($jadwal_per_tanggal[$tgl])) continue; // hari libur shift, lewati

              $jadwal_in  = $jadwal_per_tanggal[$tgl]['in'];
              $jadwal_out = $jadwal_per_tanggal[$tgl]['out'];

              // Telat Masuk
              if (!empty($att['clock_in'])) {
                  $jadwal_masuk_dt = \DateTime::createFromFormat('Y-m-d H:i', $tgl . ' ' . substr($jadwal_in, 0, 5));
                  $clock_in_dt = date_create($att['clock_in']);
                  if ($jadwal_masuk_dt && $clock_in_dt && $clock_in_dt > $jadwal_masuk_dt) {
                      $selisih = ($clock_in_dt->getTimestamp() - $jadwal_masuk_dt->getTimestamp()) / 60;
                      if ($selisih > 0) {
                          $attendance_recap['telat_menit'] += (int)$selisih;
                          $attendance_recap['telat_count']++;
                      }
                  }
              }

              // Pulang Cepat
              if (!empty($att['clock_out'])) {
                  $jadwal_pulang_dt = \DateTime::createFromFormat('Y-m-d H:i', $tgl . ' ' . substr($jadwal_out, 0, 5));
                  $clock_out_dt = date_create($att['clock_out']);
                  if ($jadwal_pulang_dt && $clock_out_dt && $clock_out_dt < $jadwal_pulang_dt) {
                      $selisih = ($jadwal_pulang_dt->getTimestamp() - $clock_out_dt->getTimestamp()) / 60;
                      if ($selisih > 0) {
                          $attendance_recap['pulang_cepat_menit'] += (int)$selisih;
                          $attendance_recap['pulang_cepat_count']++;
                      }
                  }
              }

              // Telat Istirahat
              if (!empty($att['break_out']) && !empty($att['break_in'])) {
                  $break_out_dt = date_create($att['break_out']);
                  $break_in_dt  = date_create($att['break_in']);
                  if ($break_out_dt && $break_in_dt && $break_in_dt > $break_out_dt) {
                      $durasi_menit = ($break_in_dt->getTimestamp() - $break_out_dt->getTimestamp()) / 60;
                      if ($durasi_menit > $DURASI_ISTIRAHAT_NORMAL_MENIT) {
                          $attendance_recap['telat_istirahat_menit'] += (int)($durasi_menit - $DURASI_ISTIRAHAT_NORMAL_MENIT);
                          $attendance_recap['telat_istirahat_count']++;
                      }
                  }
              }
          }

          // 5. Hitung tanggal tidak masuk
          $absent_dates = [];
          foreach (array_keys($jadwal_per_tanggal) as $scheduled_date) {
              if (!in_array($scheduled_date, $present_dates)) {
                  $absent_dates[] = $scheduled_date;
              }
          }
          sort($absent_dates);
          $formatted_absent_dates = [];
          foreach ($absent_dates as $ad) {
              $formatted_absent_dates[] = date('j', strtotime($ad));
          }
          if (count($formatted_absent_dates) > 0) {
              $attendance_recap['absent_dates_str'] = 'tgl ' . implode(', ', $formatted_absent_dates);
          }
      }

      // net salary
      $inet_salary = $ibasic_salary + $allowance_amount + $commissions_amount + $other_payments_amount - $advance_salary - $loan - $statutory_deductions_amount - $optional_deductions_amount - $potongan_absensi_total;

      // helper kecil untuk format menit -> "Xj Ym"
      if (!function_exists('format_menit_ke_jam')) {
          function format_menit_ke_jam($menit) {
              $menit = (int)$menit;
              if ($menit <= 0) return '0 menit';
              $j = intdiv($menit, 60);
              $m = $menit % 60;
              $parts = [];
              if ($j > 0) $parts[] = $j . ' jam';
              if ($m > 0) $parts[] = $m . ' menit';
              return implode(' ', $parts);
          }
      }
  ?>
<div class="modal-header">
  <h5 class="modal-title">
    <?= lang('Payroll.xin_payroll_make_payment');?> 
  </h5>
  <button type="button" class="close" data-dismiss="modal" aria-label="<?= lang('Main.xin_close');?>">
    <span aria-hidden="true">×</span>
  </button>
</div>
  <?php 
  $attributes = array('name' => 'pay_monthly', 'id' => 'pay_monthly', 'autocomplete' => 'off', 'class' => 'm-b-1');
  $hidden = array('token' => $field_id, 'token2' => $payment_date);
  ?>
  <?= form_open('erp/payroll/add_pay_monthly', $attributes, $hidden); ?>
  <div class="modal-body" style="overflow:auto;">
    <h6 class="m-b-15 text-primary">
      <?= lang('Employees.xin_basic_salary');?>
    </h6>
    <div class="row">
      <div class="col-md-12">
        <div class="form-group">
          <div class="input-group mb-3">
            <span class="input-group-prepend">
              <label class="input-group-text"><i class="fas fa-money-check"></i></label>
            </span>
            <input type="text" class="form-control" placeholder="<?= lang('Employees.xin_basic_salary');?>"
                  readonly="readonly" value="<?= number_format($ibasic_salary, 0, ',', '.'); ?>">
          </div>
        </div>
      </div>
    </div>

    <!-- Rekap Absensi -->
    <div class="row">
      <div class="col-md-12">
        <?php if (!$attendance_recap['shift_ready']): ?>
          <div class="alert alert-warning py-2 px-3 mb-3" style="font-size: 0.85rem;">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            Office Shift belum diset untuk karyawan ini. Rekap absensi &amp; potongan tidak dapat dihitung. Mohon lengkapi Office Shift terlebih dahulu.
          </div>
        <?php else: ?>
          <div class="mb-3" style="background:#f8f9fa; border:1px solid #e9ecef; border-radius:6px; padding:10px 14px;">
            <p class="m-0 mb-2 text-muted" style="font-size:0.8rem;">
              <i class="fas fa-clipboard-list mr-1"></i> Rekap Absensi — <?= $attendance_recap['shift_name']; ?>
              (<?= $attendance_recap['hari_hadir']; ?> / <?= $attendance_recap['hari_kerja_wajib']; ?> hari kerja)
            </p>
            <div class="row text-center" style="font-size:0.8rem;">
              <div class="col-3">
                <div class="text-muted">Telat Masuk</div>
                <div class="font-weight-bold <?= $attendance_recap['telat_menit'] > 0 ? 'text-warning' : ''; ?>">
                  <?= format_menit_ke_jam($attendance_recap['telat_menit']); ?>
                </div>
                <div class="text-muted" style="font-size:0.75rem;"><?= $attendance_recap['telat_count']; ?> hari</div>
              </div>
              <div class="col-3">
                <div class="text-muted">Pulang Cepat</div>
                <div class="font-weight-bold <?= $attendance_recap['pulang_cepat_menit'] > 0 ? 'text-warning' : ''; ?>">
                  <?= format_menit_ke_jam($attendance_recap['pulang_cepat_menit']); ?>
                </div>
                <div class="text-muted" style="font-size:0.75rem;"><?= $attendance_recap['pulang_cepat_count']; ?> hari</div>
              </div>
              <div class="col-3">
                <div class="text-muted">Telat Istirahat</div>
                <div class="font-weight-bold <?= $attendance_recap['telat_istirahat_menit'] > 0 ? 'text-warning' : ''; ?>">
                  <?= format_menit_ke_jam($attendance_recap['telat_istirahat_menit']); ?>
                </div>
                <div class="text-muted" style="font-size:0.75rem;"><?= $attendance_recap['telat_istirahat_count']; ?> hari</div>
              </div>
              <div class="col-3">
                <div class="text-muted">Tidak Masuk</div>
                <div class="font-weight-bold <?= $attendance_recap['hari_tidak_masuk'] > 0 ? 'text-danger' : ''; ?>">
                  <?= $attendance_recap['hari_tidak_masuk']; ?> hari
                </div>
                <div class="text-muted" style="font-size:0.75rem;"><?= !empty($attendance_recap['absent_dates_str']) ? $attendance_recap['absent_dates_str'] : '&nbsp;'; ?></div>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
    
    <ul class="list-group list-group-flush">
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Employees.xin_allowances');?></p></td>
                <td class="text-right">
                    <strong><?= number_to_currency($allowance_amount, $xin_system['default_currency'], null, 0);?></strong>
                </td>
              </tr>
              
              <?php if($count_allowances > 0): ?>
                  <?php foreach($salary_allowances as $sl_allowance): ?>
                  <tr style="background-color: #f8f9fa;">
                      <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                          <i class="feather icon-corner-down-right mr-2"></i> <?= $sl_allowance['option_title']; ?>
                      </td>
                      <td class="text-right text-success" style="font-size: 0.85rem;">
                          + <?= number_to_currency($sl_allowance['contract_amount'], $xin_system['default_currency'], null, 0);?>
                      </td>
                  </tr>
                  <?php endforeach; ?>
              <?php endif; ?>
              <?php if($uang_makan_total > 0): ?>
              <tr style="background-color: #f0fdf4;">
                  <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                      <i class="feather icon-corner-down-right mr-2"></i>
                      🍱 Uang Makan (<?= $total_hari_uang_makan ?> hari <?= $cnt_ot > 0 ? '[lembur ' . $cnt_ot . ' hari] ' : '' ?>× Rp <?= number_format($UANG_MAKAN_PER_HARI, 0, ',', '.') ?>)
                  </td>
                  <td class="text-right text-success" style="font-size: 0.85rem;">
                      + <?= number_to_currency($uang_makan_total, $xin_system['default_currency'], null, 0);?>
                  </td>
              </tr>
              <?php endif; ?>
              <?php if(count($ongkir_rows) > 0 || $total_ongkir > 0): ?>
              <tr style="background-color: #f0fdf4;">
                  <td class="pl-4 text-muted" style="font-size: 0.85rem;" colspan="2">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                          <div>
                              <i class="feather icon-corner-down-right mr-2"></i>
                              <strong>🚚 Ongkir Kurir</strong>
                              <span class="badge badge-success ml-1"><?= count($ongkir_rows) ?>x Antar/Jemput Barang</span>
                          </div>
                          <div class="text-right text-success font-weight-bold">
                              + <?= number_to_currency($total_ongkir, $xin_system['default_currency'], null, 0);?>
                          </div>
                      </div>
                      <?php if(count($ongkir_rows) > 0): ?>
                      <div class="mt-1 pl-3" style="font-size: 0.78rem;">
                          <a href="#collapseOngkirDetail" data-toggle="collapse" class="text-info font-weight-bold">
                              <i class="fas fa-list-ul mr-1"></i> Rincian <?= count($ongkir_rows) ?> Pengiriman / Penjemputan
                          </a>
                          <div class="collapse mt-2" id="collapseOngkirDetail">
                              <div class="table-responsive">
                                  <table class="table table-sm table-bordered bg-white mb-0" style="font-size: 0.75rem;">
                                      <thead>
                                          <tr class="bg-light text-secondary">
                                              <th>#</th>
                                              <th>No. Invoice</th>
                                              <th>Tanggal</th>
                                              <th>Aktivitas</th>
                                              <th class="text-right">Ongkir</th>
                                          </tr>
                                      </thead>
                                      <tbody>
                                          <?php $idx = 1; foreach($ongkir_rows as $or): ?>
                                          <tr>
                                              <td><?= $idx++; ?></td>
                                              <td><strong><?= esc($or['invoice_number'] ?? '-') ?></strong></td>
                                              <td><?= esc($or['invoice_date'] ?? '-') ?></td>
                                              <td>
                                                  <span class="badge <?= ($or['tipe_aktivitas'] ?? '') === 'penjemputan' ? 'badge-warning' : 'badge-info' ?>">
                                                      <?= ucfirst(esc($or['tipe_aktivitas'] ?? 'antar')) ?>
                                                  </span>
                                              </td>
                                              <td class="text-right text-success">Rp <?= number_format((int)($or['biaya_kirim'] ?? 0), 0, ',', '.') ?></td>
                                          </tr>
                                          <?php endforeach; ?>
                                          <tr class="font-weight-bold bg-light">
                                              <td colspan="4" class="text-right">Total Akumulasi:</td>
                                              <td class="text-right text-success">Rp <?= number_format($total_ongkir, 0, ',', '.') ?></td>
                                          </tr>
                                      </tbody>
                                  </table>
                              </div>
                          </div>
                      </div>
                      <?php endif; ?>
                  </td>
              </tr>
              <?php endif; ?>
              <?php if(count($ot_rows) > 0 || $total_overtime > 0): ?>
              <tr style="background-color: #f0fdf4;">
                  <td class="pl-4 text-muted" style="font-size: 0.85rem;" colspan="2">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                          <div>
                              <i class="feather icon-corner-down-right mr-2"></i>
                              <strong>⏰ Uang Lembur</strong>
                              <span class="badge badge-primary ml-1"><?= count($ot_rows) ?>x Lembur Disetujui</span>
                          </div>
                          <div class="text-right text-success font-weight-bold">
                              + <?= number_to_currency($total_overtime, $xin_system['default_currency'], null, 0);?>
                          </div>
                      </div>
                      <div class="mt-1 pl-3" style="font-size: 0.78rem;">
                          <a href="#collapseOvertimeDetail" data-toggle="collapse" class="text-info font-weight-bold">
                              <i class="fas fa-list-ul mr-1"></i> Rincian <?= count($ot_rows) ?> Overtime Request
                          </a>
                          <div class="collapse mt-2" id="collapseOvertimeDetail">
                              <div class="table-responsive">
                                  <table class="table table-sm table-bordered bg-white mb-0" style="font-size: 0.75rem;">
                                      <thead>
                                          <tr class="bg-light text-secondary">
                                              <th>#</th>
                                              <th>Tanggal</th>
                                              <th>Jam</th>
                                              <th>Total Jam</th>
                                              <th>Keterangan</th>
                                              <th class="text-right">Nominal</th>
                                          </tr>
                                      </thead>
                                      <tbody>
                                          <?php $idx = 1; foreach($ot_rows as $otr): ?>
                                          <tr>
                                              <td><?= $idx++; ?></td>
                                              <td><strong><?= date('d M Y', strtotime($otr['request_date'])) ?></strong></td>
                                              <td><?= date('H:i', strtotime($otr['clock_in'])) ?> - <?= date('H:i', strtotime($otr['clock_out'])) ?></td>
                                              <td><?= esc($otr['total_hours']) ?></td>
                                              <td><?= esc($otr['request_reason'] ?? '-') ?></td>
                                              <td class="text-right text-success">Rp <?= number_format((int)($otr['overtime_amount'] ?? 0), 0, ',', '.') ?></td>
                                          </tr>
                                          <?php endforeach; ?>
                                          <tr class="font-weight-bold bg-light">
                                              <td colspan="5" class="text-right">Total Uang Lembur:</td>
                                              <td class="text-right text-success">Rp <?= number_format($total_overtime, 0, ',', '.') ?></td>
                                          </tr>
                                      </tbody>
                                  </table>
                              </div>
                          </div>
                      </div>
                  </td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </li>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Employees.xin_commissions');?></p></td>
                <td class="text-right">
                    <strong><?= number_to_currency($commissions_amount, $xin_system['default_currency'], null, 0);?></strong>
                </td>
              </tr>

              <?php if($count_commissions > 0): ?>
                  <?php foreach($salary_commissions as $sl_commission): ?>
                  <tr style="background-color: #f8f9fa;">
                      <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                          <i class="feather icon-corner-down-right mr-2"></i> <?= $sl_commission['option_title']; ?>
                      </td>
                      <td class="text-right text-success" style="font-size: 0.85rem;">
                          + <?= number_to_currency($sl_commission['contract_amount'], $xin_system['default_currency'], null, 0);?>
                      </td>
                  </tr>
                  <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </li>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Employees.xin_reimbursements');?></p></td>
                <td class="text-right">
                    <strong><?= number_to_currency($other_payments_amount, $xin_system['default_currency'], null, 0);?></strong>
                </td>
              </tr>

              <?php if($count_other_payments > 0): ?>
                  <?php foreach($other_payments as $sl_other_payment): ?>
                  <tr style="background-color: #f8f9fa;">
                      <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                          <i class="feather icon-corner-down-right mr-2"></i> <?= $sl_other_payment['option_title']; ?>
                      </td>
                      <td class="text-right text-success" style="font-size: 0.85rem;">
                          + <?= number_to_currency($sl_other_payment['contract_amount'], $xin_system['default_currency'], null, 0);?>
                      </td>
                  </tr>
                  <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </li>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Employees.xin_satatutory_deductions');?></p></td>
                <td class="text-right">
                    <strong><?= number_to_currency($statutory_deductions_amount, $xin_system['default_currency'], null, 0);?></strong>
                </td>
              </tr>

              <?php if($count_statutory_deductions > 0): ?>
                  <?php foreach($statutory_deductions as $sl_deduction): ?>
                  <tr style="background-color: #fff5f5;"> <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                          <i class="feather icon-corner-down-right mr-2"></i> <?= $sl_deduction['option_title']; ?>
                      </td>
                      <td class="text-right text-danger" style="font-size: 0.85rem;">
                          - <?= number_to_currency($sl_deduction['contract_amount'], $xin_system['default_currency'], null, 0);?>
                      </td>
                  </tr>
                  <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </li>
    <li class="list-group-item py-0" style="border:0">
      <div class="table-responsive">
        <table class="table table-borderless mb-0">
          <tbody>
            <tr>
              <td><p class="m-0 d-inline-block align-middle">Optional Deductions (<?= $target_month ?>)</p></td>
              <td class="text-right">
                  <strong><?= number_to_currency($optional_deductions_amount, $xin_system['default_currency'], null, 0);?></strong>
              </td>
            </tr>

            <?php if($count_optional_deductions > 0): ?>
                <?php foreach($optional_deductions as $sl_opt): ?>
                <tr style="background-color: #fff5f5;"> 
                    <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                        <i class="feather icon-corner-down-right mr-2"></i> <?= $sl_opt['option_title']; ?>
                    </td>
                    <td class="text-right text-danger" style="font-size: 0.85rem;">
                        - <?= number_to_currency($sl_opt['contract_amount'], $xin_system['default_currency'], null, 0);?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </li>
    <?php if ($attendance_recap['shift_ready']): ?>
    <li class="list-group-item py-0" style="border:0">
      <div class="table-responsive">
        <table class="table table-borderless mb-0">
          <tbody>
            <tr>
              <td><p class="m-0 d-inline-block align-middle">Potongan Absensi</p></td>
              <td class="text-right">
                  <strong<?= $potongan_absensi_total > 0 ? ' class="text-danger"' : ''; ?>><?= number_to_currency($potongan_absensi_total, $xin_system['default_currency'], null, 0);?></strong>
              </td>
            </tr>
            <?php if ($attendance_recap['hari_tidak_masuk'] > 0): ?>
            <tr style="background-color: #fff5f5;">
                <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                    <i class="feather icon-corner-down-right mr-2"></i>
                    Tidak Masuk (<?= $attendance_recap['hari_tidak_masuk']; ?> hari<?= !empty($attendance_recap['absent_dates_str']) ? ' - ' . $attendance_recap['absent_dates_str'] : ''; ?> × Rp <?= number_format($POTONGAN_PER_HARI_ALPHA, 0, ',', '.'); ?>)
                </td>
                <td class="text-right text-danger" style="font-size: 0.85rem;">
                    - <?= number_to_currency($potongan_absensi_total, $xin_system['default_currency'], null, 0);?>
                </td>
            </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </li>
    <?php endif; ?>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Main.xin_advance_salary');?> (Kasbon)</p></td>  
                <td class="text-right <?= (float)$advance_salary > 0 ? 'text-danger font-weight-bold' : ''; ?>"><?= (float)$advance_salary > 0 ? '- ' : ''; ?><?= number_to_currency($advance_salary, $xin_system['default_currency'], null, 0);?></td>
              </tr>
            </tbody>
          </table>
        </div>

      </li>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Main.xin_loan');?> (Pinjaman)</p></td>
                <td class="text-right <?= (float)$loan > 0 ? 'text-danger font-weight-bold' : ''; ?>"><?= (float)$loan > 0 ? '- ' : ''; ?><?= number_to_currency($loan, $xin_system['default_currency'], null, 0);?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </li>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td>
                  <p class="m-0 d-inline-block align-middle">
                    <strong class="text-primary"><?= lang('Employees.xin_payroll_net_salary');?></strong>
                  </p>
                </td>
                <td class="text-right">
                  <strong class="text-primary"><?= number_to_currency($inet_salary, $xin_system['default_currency'], null, 0);?></strong>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </li>
    </ul>
    
    <div class="row">
      <div class="col-md-12">
        <div class="form-group">
          <label for="description"><?= lang('Payroll.xin_payslip_comments');?></label>
          <textarea class="form-control textarea" placeholder="<?= lang('Payroll.xin_payslip_comments');?>" 
                    name="payslip_comments" cols="30" rows="3"></textarea>
        </div>
      </div>
    </div>

    <!-- Metode Pembayaran -->
    <div class="row">
      <div class="col-md-12">
        <div class="form-group">
          <label for="payroll_payment_method">Metode Pembayaran</label>
          <select name="payment_method" id="payroll_payment_method" class="form-control">
            <option value="flip" selected>Transfer Bank (Flip)</option>
            <option value="cash">Cash (Tunai)</option>
          </select>
          <small class="form-text text-muted mt-1" id="payroll_payment_method_helper">
            <span class="text-info"><i class="feather icon-info mr-1"></i> Mode Transfer: Sistem akan mengirim gaji ke rekening bank karyawan via Flip.</span>
          </small>
        </div>
      </div>
    </div>

    <!-- Account Details -->
    <div class="row" id="payroll_account_details_row">
      <div class="col-md-12">
        <div class="form-group">
          <label>Account Details</label>
          <div>
            <p>
              <strong>Bank Name:</strong> <?= !empty($user_detail['bank_name']) ? $user_detail['bank_name'] : '-'; ?> <br>
              <strong>Account Number:</strong> <?= !empty($user_detail['account_number']) ? $user_detail['account_number'] : '-'; ?>
            </p>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Dropdown Pilih Akun Rekening -->
    <?php
    // Ambil data user untuk menentukan company_id
    $current_user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    if($current_user['user_type'] == 'staff'){
        $company_id = $current_user['company_id'];
    } else {
        $company_id = $usession['sup_user_id'];
    }
    $AccountsModel = new AccountsModel();
    $accounts = $AccountsModel->where('company_id', $company_id)->findAll();
    ?>

    <div class="row">
      <div class="col-md-12">
        <div class="form-group">
          <label for="account_id">Pilih Akun Rekening</label>
          <select name="account_id" id="account_id" class="form-control">
            <?php if(count($accounts) > 0): ?>
              <?php foreach($accounts as $index => $account): ?>
                <option value="<?= $account['account_id']; ?>"
                  <?= $index == 0 ? 'selected' : ''; ?>>
                  <?= $account['account_name']; ?> (<?= number_to_currency($account['account_balance'], $xin_system['default_currency'], null, 0); ?>)
                </option>
              <?php endforeach; ?>
            <?php else: ?>
              <option value="">Tidak ada akun yang tersedia</option>
            <?php endif; ?>
          </select>
        </div>
      </div>
    </div>
    
  </div>
  <div class="modal-footer">
    <!-- Tampilkan tombol Make Payment hanya jika net salary > 0 dan Office Shift sudah diset -->
    <?php $has_bank = !empty($user_detail['account_number']) && !empty($user_detail['bank_name']); ?>
    <?php if(!$attendance_recap['shift_ready']) { ?>
      <div class="alert alert-danger" role="alert">
        Office Shift belum diset. Pembayaran tidak dapat dilakukan sebelum Office Shift dilengkapi.
      </div>
    <?php } elseif($inet_salary > 0) { ?>
      <div class="alert alert-danger mb-0 mr-auto" role="alert" id="payroll_bank_missing_alert" style="<?= $has_bank ? 'display:none;' : '' ?>">
        Account number / nama bank belum terisi untuk transfer Flip. Pilih metode <strong>Cash (Tunai)</strong> atau lengkapi data bank karyawan.
      </div>
      <button type="submit" class="btn btn-success" id="payroll_submit_btn" style="<?= $has_bank ? '' : 'display:none;' ?>"><?= lang('Payroll.xin_payroll_make_payment');?></button>
    <?php } else { ?>
      <div class="alert alert-danger" role="alert">
        <?= lang('Success.ci_payslip_updated_0salary_error_msg'); ?>
      </div>
    <?php } ?>
  </div>
  <?= form_close(); ?>
  </div>
  <script type="text/javascript">
  $(document).ready(function(){
    var hasBank = <?= (!empty($user_detail['account_number']) && !empty($user_detail['bank_name'])) ? 'true' : 'false'; ?>;
    function updatePayrollPaymentMethodUI() {
      var method = $('#payroll_payment_method').val();
      if (method === 'cash') {
        $('#payroll_payment_method_helper').html('<span class="text-success"><i class="feather icon-check-circle mr-1"></i> Mode Tunai (Cash): Gaji dibayarkan langsung secara tunai tanpa transfer Flip.</span>');
        $('#payroll_account_details_row').hide();
        $('#payroll_bank_missing_alert').hide();
        $('#payroll_submit_btn').show();
      } else {
        $('#payroll_payment_method_helper').html('<span class="text-info"><i class="feather icon-info mr-1"></i> Mode Transfer: Sistem akan mengirim gaji ke rekening bank karyawan via Flip.</span>');
        $('#payroll_account_details_row').show();
        if (hasBank) {
          $('#payroll_bank_missing_alert').hide();
          $('#payroll_submit_btn').show();
        } else {
          $('#payroll_bank_missing_alert').show();
          $('#payroll_submit_btn').hide();
        }
      }
    }
    $('#payroll_payment_method').on('change', updatePayrollPaymentMethodUI);
    updatePayrollPaymentMethodUI();

    $('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
    $('[data-plugin="select_hrm"]').select2({ width:'100%' });
    Ladda.bind('button[type=submit]');
    // Submit form via AJAX
    $("#pay_monthly").submit(function(e){
      e.preventDefault();
      var obj = $(this), action = obj.attr('name');
      $.ajax({
        type: "POST",
        url: e.target.action,
        data: obj.serialize()+"&is_ajax=11&data=monthly&type=add_monthly_payment&form="+action,
        cache: false,
        success: function (JSON) {
          if (JSON.error != '') {
            toastr.error(JSON.error);
            $('input[name="csrf_token"]').val(JSON.csrf_hash);
            $('.save').prop('disabled', false);
            Ladda.stopAll();
          } else {
            $('.payroll-modal-data').modal('toggle');
            var xin_table = $('#xin_table').dataTable({
              "bDestroy": true,
              "ajax": {
                url : "<?php echo site_url("erp/payroll/payslip_list") ?>?staff_id=0&payment_date=<?= udecode($payment_date);?>",
                type : 'GET'
              },
              "language": {
                "lengthMenu": dt_lengthMenu,
                "zeroRecords": dt_zeroRecords,
                "info": dt_info,
                "infoEmpty": dt_infoEmpty,
                "infoFiltered": dt_infoFiltered,
                "search": dt_search,
                "paginate": {
                  "first": dt_first,
                  "previous": dt_previous,
                  "next": dt_next,
                  "last": dt_last
                }
              },
              "fnDrawCallback": function(settings){
                $('[data-toggle="tooltip"]').tooltip();          
              }
            });
            xin_table.api().ajax.reload(function(){ 
              toastr.success(JSON.result);
            }, true);
            $('input[name="csrf_token"]').val(JSON.csrf_hash);
            Ladda.stopAll();
            $('.save').prop('disabled', false);
          }
        }
      });
    });
  });
  </script>
  <?php } ?>
