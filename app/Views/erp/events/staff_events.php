<?php
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\DesignationModel;

//$encrypter = \Config\Services::encrypter();
$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$DesignationModel = new DesignationModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if($user_info['user_type'] == 'staff'){
	$designation_info = $DesignationModel->where('company_id',$user_info['company_id'])->orderBy('designation_id', 'ASC')->findAll();
} else {
	$designation_info = $DesignationModel->where('company_id',$usession['sup_user_id'])->orderBy('designation_id', 'ASC')->findAll();
}
?>
<?php if(in_array('hr_event1',staff_role_resource()) || in_array('events_calendar',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
        <?php if(in_array('hr_event1',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
        <li class="nav-item active">
            <a href="<?= site_url('erp/events-list');?>" class="mb-3 nav-link">
                <span class="sw-done-icon feather icon-check-circle"></span>
                <span class="sw-icon feather icon-disc"></span><?= lang('Dashboard.xin_hr_events');?>
                <div class="text-muted small"><?= lang('Main.xin_set_up');?> <?= lang('Dashboard.xin_hr_events');?></div>
            </a>
        </li>
        <?php } ?>
		<?php if(in_array('events_calendar',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
        <li class="nav-item clickable">
            <a href="<?= site_url('erp/events-calendar');?>" class="mb-3 nav-link">
                <span class="sw-done-icon feather icon-check-circle"></span>
                <span class="sw-icon feather icon-calendar"></span><?= lang('Dashboard.xin_acc_calendar');?>
                <div class="text-muted small"><?= lang('Conference.xin_events_calendar');?></div>
            </a>
        </li>
       <?php } ?>
    </ul>
</div>
<hr class="border-light m-0 mb-3"> 
<?php } ?>
<div class="row m-b-1">
<?php if(in_array('hr_event2',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
  <div class="col-md-12 mb-3" id="add-jobdesk-wrapper">
    <div class="card">
      <div class="card-header with-elements" id="add-jobdesk-header"
        style="cursor:pointer;user-select:none"
        onclick="toggleAddJobDesk()">
        <span class="card-header-title mr-2">
          <strong><?= lang('Main.xin_add_new');?></strong>
          <?= lang('Conference.xin_event');?>
        </span>
        <span class="card-header-right">
          <i id="add-jobdesk-icon" class="feather icon-chevron-down" style="transition:transform .3s"></i>
        </span>
      </div>
      <div class="card-body" id="add-jobdesk-body" style="display:none">
        <?php $attributes = array('name' => 'add_event', 'id' => 'xin-form', 'autocomplete' => 'off');?>
        <?php $hidden = array('user_id' => 1, 'type' => 'add_record');?>
        <?php echo form_open('erp/events/add_event', $attributes, $hidden);?>
        <?php if($user_info['user_type'] == 'company'){?>
        <?php $staff_info = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type','staff')->findAll();?>
        <!-- <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <input type="hidden" value="0" name="employee_id[]" />
              <label for="first_name">
                <?= lang('Dashboard.dashboard_employees');?>
              </label>
              <select class="form-control" multiple="multiple" name="employee_id[]" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.dashboard_employees');?>">
                <option value=""></option>
                <?php foreach($staff_info as $staff) {?>
                <option value="<?= $staff['user_id']?>">
                <?= $staff['first_name'].' '.$staff['last_name'] ?>
                </option>
                <?php } ?>
              </select>
            </div>
          </div>
        </div> -->
        <?php } ?>

        <!-- input 1 -->
        <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <label for="event_title">
                <?= lang('Conference.xin_event_title');?> <span class="text-danger">*</span>
              </label>
              <input type="text" class="form-control" name="event_title" placeholder="<?= lang('Conference.xin_event_title');?>">
            </div>
          </div>
        </div>
        <!-- <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <label for="start_date">
                <?= lang('Conference.xin_hr_event_date');?> <span class="text-danger">*</span>
              </label>
              <div class="input-group">
              <input class="form-control date" placeholder="<?= lang('Conference.xin_hr_event_date');?>" name="event_date" type="text">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
            </div>
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label for="event_time">
                <?= lang('Conference.xin_hr_event_time');?> <span class="text-danger">*</span>
              </label>
              <div class="input-group">
              <input class="form-control timepicker" placeholder="<?= lang('Conference.xin_hr_event_time');?>" name="event_time" type="text">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
            </div>
            </div>
          </div>
        </div> -->

        <!-- input 2 -->
        <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <label for="event_color">
                <?= lang('Conference.xin_event_color');?>
              </label>
              <div class="input-group hr_color" title="<?= lang('Conference.xin_event_color');?>"> <span class="input-group-append"> <span class="input-group-text colorpicker-input-addon"><i></i></span> </span>
                <input class="form-control hr_color" type="text" value="#7267EF" name="event_color">
              </div>
            </div>
          </div>
        </div>

        <!-- event 3 -->
        <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <label for="event_note">
                <?= lang('Conference.xin_hr_event_note');?> <span class="text-danger">*</span>
              </label>
              <textarea class="form-control textarea" placeholder="<?= lang('Conference.xin_hr_event_note');?>" name="event_note" id="event_note"></textarea>
            </div>
          </div>
        </div>

        <!-- event 4 -->
        <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <label for="designation_id"><?= lang('Main.xin_designation');?></label>
              <select class="form-control" name="designation_id[]" multiple="multiple" data-plugin="select_hrm" data-placeholder="<?= lang('Main.xin_designation');?>">
                <?php foreach($designation_info as $desig) { ?>
                  <option value="<?= $desig['designation_id']; ?>"><?= $desig['designation_name']; ?></option>
                <?php } ?>
              </select>
            </div>
          </div>
        </div>
        <div class="text-right mt-3">
          <button type="button" id="btn-save-jobdesk" class="btn btn-primary"><?= lang('Main.xin_save');?></button>
        </div>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
  <?php } ?>
  <div class="col-md-12">
    <div class="card user-profile-list">
      <div class="card-header with-elements">
        <span class="card-header-title mr-2">
          <strong><?= lang('Main.xin_list_all');?></strong>
          <?php if(isset($header_stats) && $header_stats != lang('Dashboard.xin_hr_events')): ?>
            <span style="margin-left:8px;display:inline-flex;flex-wrap:wrap;gap:4px;align-items:center">
            <!-- Tombol All -->
            <button type="button" class="desig-filter-btn active" data-desig=""
              style="display:inline-flex;align-items:center;gap:4px;background:#64748b18;border:1.5px solid #64748b44;border-radius:20px;padding:3px 12px;font-size:12px;white-space:nowrap;cursor:pointer;transition:all .15s;outline:none"
              onmouseover="this.style.background='#64748b28'" onmouseout="if(!this.classList.contains('active'))this.style.background='#64748b18'">
              <span style="width:7px;height:7px;border-radius:50%;background:#64748b;display:inline-block"></span>
              <span style="color:#64748b;font-weight:600">Semua</span>
            </button>
            <?php
              $badge_colors = ['#6366f1','#0ea5e9','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899','#14b8a6'];
              $parts = explode(' , ', $header_stats);
              $ci = 0;
              foreach($parts as $part):
                $part = trim($part);
                if(empty($part)) continue;
                $col = $badge_colors[$ci % count($badge_colors)];
                $ci++;
                // Ambil nama designation saja (tanpa angka)
                preg_match('/^(.+?)\s*\(/', $part, $m);
                $desig_name = isset($m[1]) ? trim($m[1]) : $part;
            ?>
              <button type="button" class="desig-filter-btn" data-desig="<?= htmlspecialchars($desig_name) ?>"
                style="display:inline-flex;align-items:center;gap:4px;background:<?= $col ?>18;border:1.5px solid <?= $col ?>44;border-radius:20px;padding:3px 12px;font-size:12px;white-space:nowrap;cursor:pointer;transition:all .15s;outline:none"
                onmouseover="this.style.background='<?= $col ?>28'"
                onmouseout="if(!this.classList.contains('active'))this.style.background='<?= $col ?>18'">
                <span style="width:7px;height:7px;border-radius:50%;background:<?= $col ?>;display:inline-block"></span>
                <span style="color:<?= $col ?>;font-weight:600"><?= htmlspecialchars($part) ?></span>
              </button>
            <?php endforeach; ?>
            </span>
          <?php else: ?>
            <span class="text-muted ml-2" style="font-size:13px"><?= lang('Dashboard.xin_hr_events') ?></span>
          <?php endif; ?>
        </span>
        <?php if(in_array('hr_event2',staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
        <div class="card-header-right">
          <button type="button" id="btn-toggle-add-jobdesk" onclick="toggleAddJobDesk()"
            class="btn btn-sm btn-primary"
            style="border-radius:20px;padding:4px 14px;font-size:12px">
            <i class="feather icon-plus mr-1"></i>
            <?= lang('Main.xin_add_new');?> Job Desk
          </button>
        </div>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-striped table-bordered" id="xin_table">
            <thead>
              <tr>
                <th><?= lang('Conference.xin_event_title');?></th>
                <th><?= lang('Conference.xin_designation');?></th>
                <th><?= lang('Dashboard.dashboard_employees');?></th>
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
  // Tunggu DataTable siap
  var checkDT = setInterval(function(){
    if ($.fn.dataTable.isDataTable('#xin_table')) {
      clearInterval(checkDT);
      var dt = $('#xin_table').DataTable();

      $(document).on('click', '.desig-filter-btn', function(){
        var desig = $(this).data('desig');

        // Update active state
        $('.desig-filter-btn').each(function(){
          var col  = $(this).data('col') || '#64748b';
          // Reset background
          var origBg = $(this).css('border-color').replace(')', ', 0.09)').replace('rgb', 'rgba') || '';
          $(this).removeClass('active').css('border-width','1.5px');
        });
        $(this).addClass('active').css({'border-width':'2.5px','font-weight':'700'});

        // Filter kolom 1 (designation)
        dt.column(1).search(desig ? '^' + $.fn.dataTable.util.escapeRegex(desig) + '$' : '', true, false).draw();
      });
    }
  }, 200);
});
</script>

<script>
// ── Form submit AJAX + DataTable reload ─────────────────────────────────────
$(document).ready(function(){
  // Pastikan semua submit handler pada form ini dimatikan
  $('#xin-form').off('submit').on('submit', function(e){
    e.preventDefault();
    e.stopImmediatePropagation();
    return false;
  });

  // Gunakan click pada button, bukan form submit
  $(document).on('click', '#btn-save-jobdesk', function(e){
    e.preventDefault();
    e.stopImmediatePropagation();

    var $btn = $(this);

    // Cegah double submit
    if ($btn.data('submitting')) return;
    $btn.data('submitting', true);
    $btn.prop('disabled', true).html('<i class="feather icon-loader"></i> Menyimpan...');

    var $form = $('#xin-form');
    var formData = $form.serialize();
    var actionUrl = $form.attr('action');

    $.ajax({
      url: actionUrl,
      type: 'POST',
      data: formData,
      dataType: 'json',
      success: function(res){
        if(res.error && res.error !== ''){
          if(typeof toastr !== 'undefined') toastr.error(res.error);
        } else {
          if(typeof toastr !== 'undefined') toastr.success(res.result || 'Berhasil disimpan');
          // Reset form tanpa reload halaman
          $form[0].reset();
          // Reset select2 / select_hrm
          $form.find('select').val(null).trigger('change');
          // Set default color back
          $form.find('input[name="event_color"]').val('#7267EF');
          // Reload DataTable tanpa page reset
          if($.fn.dataTable && $.fn.dataTable.isDataTable('#xin_table')){
            $('#xin_table').DataTable().ajax.reload(null, false);
          }
          // Update CSRF token
          if(res.csrf_hash){
            $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
          }
        }
      },
      error: function(xhr){
        if(typeof toastr !== 'undefined') toastr.error('Terjadi kesalahan: ' + xhr.status);
      },
      complete: function(){
        $btn.prop('disabled', false).html('<?= lang("Main.xin_save") ?>');
        $btn.data('submitting', false);
      }
    });
  });
});

function toggleAddJobDesk() {
  var body   = document.getElementById('add-jobdesk-body');
  var icon   = document.getElementById('add-jobdesk-icon');
  var btn    = document.getElementById('btn-toggle-add-jobdesk');
  var wrapper = document.getElementById('add-jobdesk-wrapper');

  if (!body) return;
  var isOpen = body.style.display !== 'none';

  if (isOpen) {
    // Tutup
    body.style.display = 'none';
    if (icon)  icon.style.transform = 'rotate(0deg)';
    if (btn)   btn.innerHTML = '<i class="feather icon-plus mr-1"></i> Tambah Job Desk';
    if (btn)   btn.classList.remove('btn-danger');
    if (btn)   btn.classList.add('btn-primary');
  } else {
    // Buka
    body.style.display = 'block';
    if (icon)  icon.style.transform = 'rotate(180deg)';
    if (btn)   btn.innerHTML = '<i class="feather icon-x mr-1"></i> Tutup';
    if (btn)   btn.classList.remove('btn-primary');
    if (btn)   btn.classList.add('btn-danger');
    // Scroll ke form
    if (wrapper) wrapper.scrollIntoView({behavior:'smooth', block:'start'});
  }
}
</script>