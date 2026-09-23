<?php 
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\AssetsModel;
use App\Models\AssetscategoryModel;
use App\Models\DesignationModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');

$UsersModel = new UsersModel();
$RolesModel = new RolesModel();
$DesignationModel = new DesignationModel();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
/*
* competencies - View Page
*/
?>
<?php if(in_array('indicator1',staff_role_resource()) || in_array('appraisal1',staff_role_resource()) || in_array('competency1',staff_role_resource()) || in_array('tracking1',staff_role_resource()) || in_array('track_type1',staff_role_resource()) || in_array('track_calendar',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if(in_array('indicator1',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/performance-indicator-list');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-aperture"></span>
      <?= lang('Dashboard.left_performance_indicator');?>
      <div class="text-muted small">
        <?= lang('Main.xin_set_up');?> <?= lang('Dashboard.left_performance_xindicator');?>
      </div>
      </a> </li>
    <?php } ?>
	<?php if(in_array('appraisal1',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/performance-appraisal-list');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-slack"></span>
      <?= lang('Dashboard.left_performance_appraisal');?>
      <div class="text-muted small">
        <?= lang('Main.xin_set_up');?> <?= lang('Dashboard.left_performance_xappraisal');?>
      </div>
      </a> </li>
    <?php } ?>
	<?php if(in_array('tracking1',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/track-goals');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-target"></span>
      <?= lang('Dashboard.xin_hr_goal_tracking');?>
      <div class="text-muted small">
        <?= lang('Performance.xin_set_up_goals');?>
      </div>
      </a> </li>
    <?php } ?>
	<?php if(in_array('track_calendar',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/goals-calendar');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
      <?= lang('Dashboard.xin_acc_calendar');?>
      <div class="text-muted small">
        <?= lang('Performance.xin_goals_calendar');?>
      </div>
      </a> </li>
    <?php } ?>
	<?php if(in_array('competency1',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item active"> <a href="<?= site_url('erp/competencies');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-sliders-h"></span>
      <?= lang('Performance.xin_competencies');?>
      <div class="text-muted small">
        <?= lang('Main.xin_add');?>
        <?= lang('Performance.xin_competencies');?>
      </div>
      </a> </li>
    <?php } ?>
	<?php if(in_array('track_type1',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/goal-type');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-tasks"></span>
      <?= lang('Dashboard.xin_hr_goal_tracking_type');?>
      <div class="text-muted small">
        <?= lang('Main.xin_add');?>
        <?= lang('Dashboard.xin_hr_goal_tracking_type');?>
      </div>
      </a> </li>
    <?php } ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<?php } ?>
<?php
if($user_info['user_type'] == 'staff'){
  $designation_info = $DesignationModel->where('company_id',$user_info['company_id'])->orderBy('designation_id', 'ASC')->findAll();
} else {
  $designation_info = $DesignationModel->where('company_id',$usession['sup_user_id'])->orderBy('designation_id', 'ASC')->findAll();
}
?>

<div class="row m-b-1 animated fadeInRight">
<div class="col-xl-12 col-lg-12">
    <div class="bg-light card mb-2">
    <div class="card-header">
        <h5><i class="feather icon-aperture mr-1"></i><?= lang('Performance.xin_kpi_kpa_competencies');?> </h5>
      </div>
      <div class="card-body">
        <ul class="nav nav-pills mb-0">
          <li class="nav-item m-r-5"> <a href="#pills-home" data-toggle="tab" aria-expanded="false" class="">
            <button type="button" class="btn btn-outline-secondary text-uppercase"><?= lang('Performance.xin_talent_technical');?></button>
            </a> </li>
          <li class="nav-item m-r-5"> <a href="#pills-profile" data-toggle="tab" aria-expanded="true" class="">
            <button type="button" class="btn btn-outline-secondary text-uppercase"><?= lang('Performance.xin_talent_org');?></button>
            </a> </li>
        </ul>
      </div>
    </div>
        <div class="tab-content" id="pills-tabContent">
          <div class="tab-pane fade show active" id="pills-home" role="tabpanel" aria-labelledby="pills-home-tab">
            <div class="row mb-4">
             <?php if(in_array('competency2',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
			  <div class="col-md-4">
				<div class="card">
				  <div class="card-header with-elements"> <span class="card-header-title mr-2"><strong>
					<?= lang('Main.xin_add_new');?>
					</strong>
					<?= lang('Performance.xin_talent_technical_category');?>
					</span> </div>
				  <div class="card-body">
					<?php $attributes = array('name' => 'add_competencies', 'id' => 'xin-form', 'autocomplete' => 'off');?>
					<?php $hidden = array('user_id' => 0);?>
					<?= form_open('erp/types/add_competencies', $attributes, $hidden);?>
					<div class="form-group">
					  <label for="name">
						<?= lang('Dashboard.xin_category');?>
						<span class="text-danger">*</span> </label>
					  <input type="text" class="form-control" name="name" placeholder="<?= lang('Dashboard.xin_category');?>">
					</div>
					<div class="form-group">
					  <label for="weight">Bobot (%)</label>
					  <input type="number" min="1" max="100" class="form-control" name="weight" value="1" placeholder="Bobot">
					</div>
									        <div class="row">
						<div class="col-md-12">
							<div class="form-group">
							<label for="designation_id"><?= lang('Main.xin_designation');?></label>
							<select class="form-control select2-designation" name="designation_id[]"
                                  multiple="multiple"
                                  data-placeholder="<?= lang('Main.xin_designation');?>"
                                  style="width:100%">
								<?php foreach($designation_info as $desig) { ?>
								<option value="<?= $desig['designation_id']; ?>"><?= $desig['designation_name']; ?></option>
								<?php } ?>
							</select>
							</div>
						</div>
						</div>
				  </div>
				  <div class="card-footer text-right">
					<button type="submit" class="btn btn-primary"><?= lang('Main.xin_save');?></button>
				  </div>
				  <?= form_close(); ?>
				</div>
			  </div>
			  <?php $colmdval = 'col-md-8';?>
			  <?php } else {?>
			  <?php $colmdval = 'col-md-12';?>
			  <?php } ?>
			  <div class="<?= $colmdval;?>">
				<div class="card user-profile-list">
				  <div class="card-header with-elements"> <span class="card-header-title mr-2"><strong>
					<?= lang('Main.xin_list_all');?>
					</strong>
					<?= lang('Dashboard.xin_categories');?>
					</span> </div>
				  <div class="card-body">
					<div class="box-datatable table-responsive">
					  <table class="datatables-demo table table-striped table-bordered" id="xin_table" style="width:100%;">
						<thead>
						<tr>
							<th><i class="fas fa-braille"></i> <?= lang('Dashboard.xin_designation');?></th>
							<th><?= lang('Main.xin_category');?></th>
						</tr>
						</thead>
					  </table>
					</div>
				  </div>
				</div>
			  </div></div>
          </div>
          <div class="tab-pane fade" id="pills-profile" role="tabpanel" aria-labelledby="pills-profile-tab">
            <div class="row mb-4">
             <?php if(in_array('competency2',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
			  <div class="col-md-4">
				<div class="card">
				  <div class="card-header with-elements"> <span class="card-header-title mr-2"><strong>
					<?= lang('Main.xin_add_new');?>
					</strong>
					<?= lang('Performance.xin_talent_org_category');?>
					</span> </div>
				  <div class="card-body">
					<?php $attributes = array('name' => 'add_competencies2', 'id' => 'add_competencies2', 'autocomplete' => 'off');?>
					<?php $hidden = array('user_id' => 0);?>
					<?= form_open('erp/types/add_competencies2', $attributes, $hidden);?>
					<div class="form-group">
					  <label for="name">
						<?= lang('Dashboard.xin_category');?>
						<span class="text-danger">*</span> </label>
					  <input type="text" class="form-control" name="name" placeholder="<?= lang('Dashboard.xin_category');?>">
					</div>
					<div class="form-group">
					  <label for="weight">Bobot (%)</label>
					  <input type="number" min="1" max="100" class="form-control" name="weight" value="1" placeholder="Bobot">
					</div>
					<div class="row">
    <div class="col-md-12">
        <div class="form-group">
            <label for="designation_id"><?= lang('Main.xin_designation');?></label>
            <select class="form-control select2-designation" name="designation_id[]"
                  multiple="multiple"
                  data-placeholder="<?= lang('Main.xin_designation');?>"
                  style="width:100%">
                <?php foreach($designation_info as $desig) { ?>
                    <option value="<?= $desig['designation_id']; ?>"><?= $desig['designation_name']; ?></option>
                <?php } ?>
            </select>
        </div>
    </div>
</div>
				  </div>
				  <div class="card-footer text-right">
					<button type="submit" class="btn btn-primary"><?= lang('Main.xin_save');?></button>
				  </div>
				  <?= form_close(); ?>
				</div>
			  </div>
			  <?php $colmdval = 'col-md-8';?>
			  <?php } else {?>
			  <?php $colmdval = 'col-md-12';?>
			  <?php } ?>
			  <div class="<?= $colmdval;?>">
				<div class="card user-profile-list">
				  <div class="card-header with-elements"> <span class="card-header-title mr-2"><strong>
					<?= lang('Main.xin_list_all');?>
					</strong>
					<?= lang('Dashboard.xin_categories');?>
					</span> </div>
				  <div class="card-body">
					<div class="box-datatable table-responsive">
					  <table class="datatables-demo table table-striped table-bordered" id="xin_org_table" style="width:100%;">
						<thead>
						<tr>
							<th><i class="fas fa-braille"></i> <?= lang('Dashboard.xin_designation');?></th>
							<th><?= lang('Main.xin_category');?></th>
						</tr>
						</thead>
					  </table>
					</div>
				  </div>
				</div>
			  </div></div>
          </div>
        </div>
</div>

<script>
$(document).ready(function() {

  // ── INTERCEPT edit button click → load dialog_competencies ──────
  $(document).on('click', '[data-target=".view-modal-data"][data-comp_option]', function(e) {
    e.stopImmediatePropagation();
    var fieldId   = $(this).data('field_id');
    var compOpt   = $(this).data('comp_option'); // 'competencies' or 'competencies2'
    $('#ajax_view_modal').html('<div class="p-4 text-center"><i class="feather icon-loader"></i> Loading...</div>');
    $('.view-modal-data').modal('show');
    $.get('<?= site_url("erp/types/read_competencies") ?>', {
      data:        'competencies',
      data_option: compOpt,
      field_id:    fieldId
    }, function(html) {
      $('#ajax_view_modal').html(html);
    });
  });

  // Init Select2 for multiple designation
  $('.select2-designation').select2({
    placeholder: '<?= lang("Main.xin_designation") ?>',
    allowClear: true,
    width: '100%'
  });

  // Technical Competencies table
  $('#xin_table').DataTable({
    processing: true,
    ajax: {
      url: '<?= site_url('erp/types/competencies_list') ?>',
      type: 'GET',
      dataSrc: 'data'
    },
    columns: [
      { title: '<i class="fas fa-braille"></i> <?= lang("Dashboard.xin_designation") ?>' },
      { title: '<?= lang("Main.xin_category") ?>' }
    ],
    language: { url: '<?= base_url() ?>/assets/json/en.json' },
    order: [[0, 'asc']],
    dom: 'Bfrtip',
    buttons: [
      { extend: 'copy',  text: '<i class="feather icon-copy"></i>' },
      { extend: 'csv',   text: '<i class="feather icon-file-text"></i>' },
      { extend: 'excel', text: '<i class="feather icon-file"></i>' },
      { extend: 'print', text: '<i class="feather icon-printer"></i>' }
    ]
  });

  // Organizational Competencies table
  $('#xin_org_table').DataTable({
    processing: true,
    ajax: {
      url: '<?= site_url('erp/types/org_competencies_list') ?>',
      type: 'GET',
      dataSrc: 'data'
    },
    columns: [
      { title: '<i class="fas fa-braille"></i> <?= lang("Dashboard.xin_designation") ?>' },
      { title: '<?= lang("Main.xin_category") ?>' }
    ],
    language: { url: '<?= base_url() ?>/assets/json/en.json' },
    order: [[0, 'asc']],
    dom: 'Bfrtip',
    buttons: [
      { extend: 'copy',  text: '<i class="feather icon-copy"></i>' },
      { extend: 'csv',   text: '<i class="feather icon-file-text"></i>' },
      { extend: 'excel', text: '<i class="feather icon-file"></i>' },
      { extend: 'print', text: '<i class="feather icon-printer"></i>' }
    ]
  });

  // Form submit untuk Technical
  $('#xin-form').on('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);
    formData.append('type', 'add_record');
    $.ajax({
      url: $(this).attr('action'),
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      success: function(res) {
        try { var r = (typeof res === 'string') ? JSON.parse(res) : res; } catch(ex) { r = {}; }
        if (!r.error) {
          document.getElementById('xin-form').reset();
          $('#xin-form .select2-designation').val(null).trigger('change');
          $('#xin_table').DataTable().ajax.reload(null, false);
          toastr.success('Data berhasil disimpan');
        } else {
          toastr.error(r.error);
        }
        if (r.csrf_hash) {
          $('input[name="<?= csrf_token() ?>"]').val(r.csrf_hash);
        }
      }
    });
  });

  // Form submit untuk Organizational
  $('#add_competencies2').on('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);
    formData.append('type', 'add_record');
    $.ajax({
      url: $(this).attr('action'),
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      success: function(res) {
        try { var r = (typeof res === 'string') ? JSON.parse(res) : res; } catch(ex) { r = {}; }
        if (!r.error) {
          document.getElementById('add_competencies2').reset();
          $('#add_competencies2 .select2-designation').val(null).trigger('change');
          $('#xin_org_table').DataTable().ajax.reload(null, false);
          toastr.success('Data berhasil disimpan');
        } else {
          toastr.error(r.error);
        }
        if (r.csrf_hash) {
          $('input[name="<?= csrf_token() ?>"]').val(r.csrf_hash);
        }
      }
    });
  });

});
</script>
