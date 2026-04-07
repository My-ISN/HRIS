<?php
use App\Models\UsersModel;
use App\Models\TimesheetModel;

$UsersModel    = new UsersModel();
$TimesheetModel = new TimesheetModel();

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$user     = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

if ($user['user_type'] == 'staff') {
    $staff_info = $UsersModel->where('company_id', $user['company_id'])->where('user_type', 'staff')->findAll();
} else {
    $staff_info = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type', 'staff')->findAll();
}
$today = date('Y-m-d');
?>

<div class="row justify-content-center">
  <div class="col-md-7">
    <div class="card">
      <div class="card-header">
        <span class="card-header-title">
          <strong>🖐 Manual Attendance</strong>
          <span class="text-muted ml-2" style="font-size:13px">Input jika fingerprint rusak</span>
        </span>
      </div>
      <div class="card-body">

        <div id="ma-alert"></div>

        <?php echo form_open('erp/timesheet/manual_attendance_save', ['id'=>'ma-form','autocomplete'=>'off']); ?>
        <?php echo form_hidden('type','add_record'); ?>

        <div class="row">
          <!-- Pilih Staff -->
          <div class="col-md-6">
            <div class="form-group">
              <label><strong>👤 Pilih Staff</strong> <span class="text-danger">*</span></label>
              <select class="form-control" name="employee_id" id="ma_employee" data-plugin="select_hrm" data-placeholder="Pilih staff...">
                <option value=""></option>
                <?php foreach($staff_info as $s): ?>
                  <option value="<?= $s['user_id'] ?>"><?= $s['first_name'].' '.$s['last_name'] ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Tanggal -->
          <div class="col-md-6">
            <div class="form-group">
              <label><strong>📅 Tanggal</strong> <span class="text-danger">*</span></label>
              <div class="input-group">
                <input type="text" class="form-control date" name="attendance_date" id="ma_date" value="<?= $today ?>" placeholder="YYYY-MM-DD">
                <div class="input-group-append"><span class="input-group-text"><i class="feather icon-calendar"></i></span></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Mode selector -->
        <div class="form-group">
          <label><strong>⏱ Jenis Absensi</strong></label>
          <div class="d-flex flex-wrap" style="gap:8px">
            <?php
              $modes = [
                'clock_in'  => ['🟢','Clock In',   'success'],
                'clock_out' => ['🔴','Clock Out',  'danger'],
                'break_out' => ['☕','Break Out',  'warning'],
                'break_in'  => ['🔵','Break In',   'info'],
              ];
              foreach($modes as $val => [$icon,$label,$color]):
            ?>
            <label class="ma-mode-btn" style="cursor:pointer;margin:0">
              <input type="radio" name="mode" value="<?= $val ?>" class="d-none" <?= $val==='clock_in'?'checked':'' ?>>
              <span class="btn btn-outline-<?= $color ?> btn-sm ma-mode-label" style="min-width:110px">
                <?= $icon ?> <?= $label ?>
              </span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Jam -->
        <div class="form-group">
          <label><strong>🕐 Jam</strong> <span class="text-danger">*</span></label>
          <div class="input-group" style="max-width:200px">
            <input type="text" class="form-control timepicker" name="jam" id="ma_jam" placeholder="HH:MM">
            <div class="input-group-append"><span class="input-group-text"><i class="feather icon-clock"></i></span></div>
          </div>
          <small class="text-muted">Format 24 jam, misal: 08:30 atau 17:00</small>
        </div>

        <!-- Preview record hari ini -->
        <div id="ma_preview" class="mb-3" style="display:none">
          <div class="alert alert-light border" style="font-size:13px">
            <strong>📋 Data hari ini:</strong>
            <div id="ma_preview_content" class="mt-1"></div>
          </div>
        </div>

        <button type="submit" class="btn btn-primary" id="ma-submit">
          <i class="feather icon-save mr-1"></i> Simpan
        </button>

        <?php echo form_close(); ?>
      </div>
    </div>

    <!-- Riwayat hari ini -->
    <div class="card mt-3">
      <div class="card-header"><strong>📋 Riwayat Manual Hari Ini</strong></div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0" id="ma_history_table">
          <thead class="thead-light">
            <tr>
              <th>Staff</th>
              <th>Tanggal</th>
              <th>Clock In</th>
              <th>Break Out</th>
              <th>Break In</th>
              <th>Clock Out</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody id="ma_history_body">
            <tr><td colspan="7" class="text-center text-muted py-3">Pilih staff untuk lihat data</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<style>
.ma-mode-btn input:checked + .ma-mode-label { font-weight:700; box-shadow:0 0 0 2px currentColor; }
</style>

<script>
$(document).ready(function(){

  // Mode button active style
  $('input[name="mode"]').on('change', function(){
    $('.ma-mode-label').css('font-weight','');
    $(this).next('.ma-mode-label').css('font-weight','700');
  }).first().trigger('change');

  // Load preview saat staff/tanggal berubah
  function loadPreview(){
    var emp = $('#ma_employee').val();
    var tgl = $('#ma_date').val();
    if(!emp || !tgl) { $('#ma_preview').hide(); return; }

    $.get('<?= site_url("erp/timesheet/get_attendance_today") ?>', {employee_id: emp, date: tgl}, function(res){
      if(res && res.found){
        var fmt = function(v){ return v||'--:--'; };
        $('#ma_preview_content').html(
          '<span class="badge badge-light-success mr-1">Masuk: '+fmt(res.clock_in)+'</span>' +
          '<span class="badge badge-light-warning mr-1">Break Out: '+fmt(res.break_out)+'</span>' +
          '<span class="badge badge-light-info mr-1">Break In: '+fmt(res.break_in)+'</span>' +
          '<span class="badge badge-light-danger">Pulang: '+fmt(res.clock_out)+'</span>'
        );
        $('#ma_preview').show();

        // Update history table
        $('#ma_history_body').html('<tr>' +
          '<td>'+res.name+'</td>' +
          '<td>'+tgl+'</td>' +
          '<td>'+(res.clock_in||'-')+'</td>' +
          '<td>'+(res.break_out||'-')+'</td>' +
          '<td>'+(res.break_in||'-')+'</td>' +
          '<td>'+(res.clock_out||'-')+'</td>' +
          '<td><span class="badge badge-light-success">'+res.status+'</span></td>' +
        '</tr>');
      } else {
        $('#ma_preview').hide();
        $('#ma_history_body').html('<tr><td colspan="7" class="text-center text-muted">Belum ada data untuk tanggal ini</td></tr>');
      }
    }, 'json');
  }

  $('#ma_employee, #ma_date').on('change', loadPreview);

  // Form submit
  $('#ma-form').off('submit').on('submit', function(e){
    e.preventDefault();
    e.stopImmediatePropagation();
    if($(this).data('submitting')) return;
    $(this).data('submitting', true);

    var $btn = $('#ma-submit').prop('disabled', true).html('<i class="feather icon-loader"></i> Menyimpan...');

    $.ajax({
      url: $(this).attr('action'),
      type: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      success: function(res){
        if(res.error){
          $('#ma-alert').html('<div class="alert alert-danger">'+res.error+'</div>');
        } else {
          $('#ma-alert').html('<div class="alert alert-success">'+res.result+'</div>');
          $('#ma_jam').val('');
          loadPreview();
          setTimeout(function(){ $('#ma-alert').html(''); }, 3000);
        }
        if(res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
      },
      error: function(){ $('#ma-alert').html('<div class="alert alert-danger">Terjadi kesalahan</div>'); },
      complete: function(){
        $btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan');
        $('#ma-form').data('submitting', false);
      }
    });
  });
});
</script>
