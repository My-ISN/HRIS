<?php

use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
//$encrypter = \Config\Services::encrypter();
$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
<?php if (in_array('attendance', staff_role_resource()) || in_array('timesheet', staff_role_resource()) || in_array('upattendance1', staff_role_resource()) || in_array('monthly_time', staff_role_resource()) || in_array('overtime_req1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>

  <div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
      <?php if (in_array('attendance', staff_role_resource()) || in_array('timesheet', staff_role_resource()) || in_array('upattendance1', staff_role_resource()) || in_array('monthly_time', staff_role_resource()) || in_array('overtime_req1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/attendance-list'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-clock"></span>
            <?= lang('Dashboard.left_attendance'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_view'); ?>
              <?= lang('Dashboard.left_attendance'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('upattendance1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item active"> <a href="<?= site_url('erp/manual-attendance'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-edit"></span>
            <?= lang('Dashboard.left_update_attendance'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_add_edit'); ?>
              <?= lang('Dashboard.left_attendance'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('attendance', staff_role_resource()) || in_array('timesheet', staff_role_resource()) || in_array('upattendance1', staff_role_resource()) || in_array('monthly_time', staff_role_resource()) || in_array('overtime_req1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/monthly-attendance'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
            <?= lang('Dashboard.xin_month_timesheet_title'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_view'); ?>
              <?= lang('Dashboard.xin_month_timesheet_title'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('overtime_req1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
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
<!-- ── FORM MANUAL ATTENDANCE (finger rusak) ─────────────────────────── -->
<div class="card mb-3" id="manual-att-card">
  <div class="card-header with-elements" style="cursor:pointer" onclick="toggleManualForm()">
    <span class="card-header-title">
      <strong>🖐 Input Manual</strong>
      <span class="text-muted ml-2" style="font-size:12px">Jika fingerprint rusak</span>
    </span>
    <div class="card-header-right">
      <i class="feather icon-chevron-down" id="manual-form-icon" style="transition:transform .3s"></i>
    </div>
  </div>
  <div class="card-body" id="manual-form-body" style="display:none">
    <div id="ma-alert2"></div>
    <?php
      $UsersModel2 = new \App\Models\UsersModel();
      if ($user_info['user_type'] == 'staff') {
        $staff_manual = $UsersModel2->where('company_id', $user_info['company_id'])->where('user_type','staff')->findAll();
      } else {
        $staff_manual = $UsersModel2->where('company_id', $usession['sup_user_id'])->where('user_type','staff')->findAll();
      }
    ?>
    <div class="row">
      <div class="col-md-3">
        <div class="form-group">
          <label><strong>👤 Staff</strong> <span class="text-danger">*</span></label>
          <select class="form-control" id="ma2_employee" data-plugin="select_hrm" data-placeholder="Pilih staff...">
            <option value=""></option>
            <?php foreach($staff_manual as $s): ?>
              <option value="<?= $s['user_id'] ?>"><?= $s['first_name'].' '.$s['last_name'] ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="col-md-2">
        <div class="form-group">
          <label><strong>📅 Tanggal</strong> <span class="text-danger">*</span></label>
          <input type="text" class="form-control date" id="ma2_date" value="<?= date('Y-m-d') ?>">
        </div>
      </div>
      <div class="col-md-3">
        <div class="form-group">
          <label><strong>⏱ Mode</strong></label>
          <div class="d-flex flex-wrap" style="gap:6px">
            <?php foreach(['clock_in'=>['🟢','Masuk','success'],'clock_out'=>['🔴','Pulang','danger'],'break_out'=>['☕','Break Out','warning'],'break_in'=>['🔵','Break In','info']] as $mv=>[$mi,$ml,$mc]): ?>
            <label style="cursor:pointer;margin:0">
              <input type="radio" name="ma2_mode" value="<?=$mv?>" class="d-none" <?=$mv=='clock_in'?'checked':''?>>
              <span class="btn btn-outline-<?=$mc?> btn-sm ma2-mode-lbl" style="min-width:90px;font-size:12px"><?=$mi?> <?=$ml?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="col-md-2">
        <div class="form-group">
          <label><strong>🕐 Jam (HH:MM)</strong> <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="ma2_jam" placeholder="08:00">
        </div>
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <div class="form-group w-100">
          <button type="button" class="btn btn-primary btn-block" id="ma2-submit">
            <i class="feather icon-save mr-1"></i> Simpan
          </button>
        </div>
      </div>
    </div>
    <div id="ma2_preview" class="mt-1" style="display:none">
      <small class="text-muted">Data hari ini: </small>
      <span id="ma2_preview_text"></span>
    </div>
  </div>
</div>

<script>
function toggleManualForm(){
  var b = document.getElementById('manual-form-body');
  var i = document.getElementById('manual-form-icon');
  var open = b.style.display !== 'none';
  b.style.display = open ? 'none' : 'block';
  i.style.transform = open ? 'rotate(0deg)' : 'rotate(180deg)';
}
$(document).ready(function(){
  $('input[name="ma2_mode"]').on('change', function(){
    $('.ma2-mode-lbl').css('box-shadow','');
    $(this).next('.ma2-mode-lbl').css('box-shadow','0 0 0 2px currentColor');
  }).first().trigger('change');

  function loadPreview2(){
    var emp = $('#ma2_employee').val(), tgl = $('#ma2_date').val();
    if(!emp||!tgl){$('#ma2_preview').hide();return;}
    $.get('<?= site_url("erp/timesheet/get_attendance_today") ?>',{employee_id:emp,date:tgl},function(r){
      if(r&&r.found){
        $('#ma2_preview_text').html(
          '<span class="badge badge-light-success mr-1">Masuk:'+( r.clock_in||'--')+'</span>'+
          '<span class="badge badge-light-warning mr-1">Break Out:'+(r.break_out||'--')+'</span>'+
          '<span class="badge badge-light-info mr-1">Break In:'+(r.break_in||'--')+'</span>'+
          '<span class="badge badge-light-danger">Pulang:'+(r.clock_out||'--')+'</span>'
        );
        $('#ma2_preview').show();
      } else { $('#ma2_preview').hide(); }
    },'json');
  }
  $('#ma2_employee, #ma2_date').on('change', loadPreview2);

  $('#ma2-submit').on('click', function(){
    var emp=$('#ma2_employee').val(), tgl=$('#ma2_date').val(),
        jam=$('#ma2_jam').val().trim(), mode=$('input[name="ma2_mode"]:checked').val();
    if(!emp||!tgl||!jam){$('#ma-alert2').html('<div class="alert alert-danger">Semua field wajib diisi</div>');return;}
    var $btn=$(this).prop('disabled',true).html('<i class="feather icon-loader"></i>');
    $.post('<?= site_url("erp/timesheet/manual_attendance_save") ?>',{
      '<?= csrf_token() ?>':'<?= csrf_hash() ?>',
      type:'add_record', employee_id:emp, attendance_date:tgl, jam:jam, mode:mode
    },function(r){
      if(r.error){$('#ma-alert2').html('<div class="alert alert-danger">'+r.error+'</div>');}
      else{
        $('#ma-alert2').html('<div class="alert alert-success">'+r.result+'</div>');
        $('#ma2_jam').val('');
        loadPreview2();
        setTimeout(function(){$('#ma-alert2').html('');},3000);
      }
      if(r.csrf_hash)$('input[name="<?= csrf_token() ?>"]').val(r.csrf_hash);
      $btn.prop('disabled',false).html('<i class="feather icon-save mr-1"></i> Simpan');
    },'json');
  });
});
</script>

<div class="row m-b-1">
  <div class="col-md-4">
    <div class="card">
      <div class="card-header with-elements">
        <h5>
          <?= lang('Main.xin_filter'); ?>
          <?= lang('Dashboard.left_attendance'); ?>
        </h5>
      </div>
      <?php $attributes = array('name' => 'update_attendance_report', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
      <?php $hidden = array('user_id' => 1); ?>
      <?php echo form_open('erp/timesheet/update_attendance_list', $attributes, $hidden); ?>
      <div class="card-body">
        <div class="row">
          <div class="col-md-12">
            <div class="row">
              <div class="col-md-12">
                <div class="form-group">
                  <label for="date">
                    <?= lang('Main.xin_e_details_date'); ?>
                  </label>
                  <div class="input-group">
                    <input class="form-control date" placeholder="<?= lang('Main.xin_e_details_date'); ?>" id="attendance_date" name="attendance_date" type="text" value="<?php echo date('Y-m-d'); ?>">
                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                  </div>
                </div>
              </div>
            </div>
            <?php if ($user_info['user_type'] == 'company') { ?>
              <?php $staff_info = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type', 'staff')->findAll(); ?>
              <div class="row">
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="first_name">
                      <?= lang('Dashboard.dashboard_employee'); ?>
                    </label>
                    <select class="form-control" name="employee_id" id="employee_id" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.dashboard_employee'); ?>">
                      <?php foreach ($staff_info as $staff) { ?>
                        <option value="<?= $staff['user_id'] ?>">
                          <?= $staff['first_name'] . ' ' . $staff['last_name'] ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
              </div>
            <?php } ?>
          </div>
        </div>
      </div>
      <div class="card-footer text-right">
        <button type="submit" class="btn btn-primary">
          <?= lang('Main.xin_filter'); ?>
        </button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card user-profile-list mb-4">
      <div class="card-header">
        <h5>
          <?= lang('Main.xin_view'); ?>
          <?= lang('Dashboard.left_attendance'); ?>
        </h5>
        <?php if (in_array('upattendance2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <div class="card-header-right">
            <button type="button" class="btn btn-sm btn-primary" id="add_attendance_btn" data-toggle="modal" data-target=".view-modal-data"><i data-feather="plus"></i>
              <?= lang('Main.xin_add_new'); ?>
            </button>
          </div>
        <?php } ?>
      </div>
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-striped table-bordered" id="xin_table">
            <thead>
              <tr>
                <th><?= lang('Dashboard.dashboard_employee'); ?></th>
                <th><?= lang('Main.xin_e_details_date'); ?></th>
                <th><?= lang('Employees.xin_shift_in_time'); ?></th>
                <th><?= lang('Employees.xin_shift_out_time'); ?></th>
                <th><?= lang('Attendance.dashboard_total_work'); ?></th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function(){

  // Intercept form filter — reload DataTable dengan date param
  $('#xin-form').off('submit').on('submit', function(e){
    e.preventDefault();
    var date  = $('#attendance_date').val();
    var staff = $('select[name="employee_id"]').val() || $('select[name="staff"]').val() || '';

    var params = [];
    if (date)  params.push('date='  + encodeURIComponent(date));
    if (staff) params.push('staff=' + encodeURIComponent(staff));

    var url = '<?= site_url("erp/timesheet/update_attendance_list") ?>'
            + (params.length ? '?' + params.join('&') : '');

    // Init atau reload DataTable
    if ($.fn.dataTable && $.fn.dataTable.isDataTable('#xin_table')) {
      $('#xin_table').DataTable().ajax.url(url).load();
    } else {
      $('#xin_table').dataTable({
        'bDestroy': true,
        'order': [],
        'ajax': { url: url, type: 'GET' },
        'language': {
          'lengthMenu': dt_lengthMenu, 'zeroRecords': dt_zeroRecords,
          'info': dt_info, 'infoEmpty': dt_infoEmpty,
          'infoFiltered': dt_infoFiltered, 'search': dt_search,
          'paginate': { 'first': dt_first, 'previous': dt_previous, 'next': dt_next, 'last': dt_last }
        }
      });
    }
  });

  // Auto load dengan tanggal hari ini saat halaman pertama kali
  var today = '<?= date("Y-m-d") ?>';
  var initUrl = '<?= site_url("erp/timesheet/update_attendance_list") ?>?date=' + today;
  setTimeout(function(){
    if ($.fn.dataTable && $.fn.dataTable.isDataTable('#xin_table')) {
      $('#xin_table').DataTable().ajax.url(initUrl).load();
    }
  }, 500);

});
</script>
