<?php
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\TimesheetModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$UsersModel = new UsersModel();			
$TimesheetModel = new TimesheetModel();
$xin_com_system = erp_company_settings();
$get_animate = '';
if($request->getGet('data') === 'add_attendance' && $request->getGet('field_id')){
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<div class="modal-header">
  <h5 class="modal-title">
    <?= lang('Attendance.xin_add_attendance');?>
    <span class="font-weight-light">
    <?= lang('Main.xin_information');?>
    </span> <br>
    <small class="text-muted">
    <?= lang('Main.xin_below_required_info_add_record');?>
    </small> </h5>
  <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">�</span> </button>
</div>
<?php $attributes = array('name' => 'add_attendance', 'id' => 'add_attendance', 'autocomplete' => 'off', 'class'=>'m-b-1');?>
<?php $hidden = array('_method' => 'ADD');?>
<?php echo form_open('erp/timesheet/add_attendance', $attributes, $hidden);?>
<div class="modal-body">
  <div class="row">
    <div class="col-md-12">
    <?php 
// Tentukan company_id dengan benar
$company_id = ($user_info['user_type'] == 'company')
              ? $usession['sup_user_id']
              : $user_info['company_id'];

// Ambil data staff untuk company tersebut
$staff_info = $UsersModel->where('company_id', $company_id)
                         ->where('user_type','staff')
                         ->findAll();
?>
<div class="form-group">
  <label for="employee_id">
    <?= lang('Dashboard.dashboard_employee') ?>
    <span class="text-danger">*</span>
  </label>
  <select class="form-control" name="employee_id" required> <!-- nama field sesuai -->
  <!-- options -->
    <?php foreach($staff_info as $staff): 
      // Ambil nama terakhir dari timesheet
      $timesheet_name = $TimesheetModel->select('employee_id')
                                      ->where('employee_id', $staff['user_id'])
                                      ->orderBy('time_attendance_id', 'DESC')
                                      ->first();
    ?>
      <option value="<?= $staff['user_id'] ?>"
              data-fullname="<?= $staff['first_name'].' '.$staff['last_name'] ?>"
              data-customname="<?= $timesheet_name['employee_name'] ?? '' ?>">
        <?= $timesheet_name['employee_name'] ?? $staff['first_name'].' '.$staff['last_name'] ?>
      </option>
    <?php endforeach; ?>
  </select>
</div>
      <div class="row">
        <div class="col-md-12">
          <div class="form-group">
            <label for="date">
              <?= lang('Attendance.xin_attendance_date');?> <span class="text-danger">*</span>
            </label>
            <div class="input-group">
              <input class="form-control attendance_date_m" placeholder="<?= lang('Attendance.xin_attendance_date');?>" name="attendance_date_m" type="text">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            <label for="clock_in">
              <?= lang('Employees.xin_shift_in_time');?> <span class="text-danger">*</span>
            </label>
            <div class="input-group">
              <input class="form-control timepicker_m" placeholder="<?= lang('Employees.xin_shift_in_time');?>" name="clock_in_m" type="text">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label for="clock_out">
              <?= lang('Employees.xin_shift_out_time');?>
            </label>
            <div class="input-group">
              <input class="form-control timepicker_m" placeholder="<?= lang('Employees.xin_shift_out_time');?>" name="clock_out_m" type="text">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            <label for="break_out">Break Out</label>
            <div class="input-group">
              <input class="form-control timepicker_m" placeholder="Break Out" name="break_out_m" type="text">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label for="break_in">Break In</label>
            <div class="input-group">
              <input class="form-control timepicker_m" placeholder="Break In" name="break_in_m" type="text">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-light" data-dismiss="modal">
  <?= lang('Main.xin_close');?>
  </button>
  <button type="submit" class="btn btn-primary">
  <?= lang('Main.xin_save');?>
  </button>
</div>
<?php echo form_close(); ?> 
<script type="text/javascript">
 $(document).ready(function(){
							
		// Clock
		$('.timepicker_m').bootstrapMaterialDatePicker({
			date: false,
			format: 'HH:mm',
			clearButton: true
		});	 
		Ladda.bind('button[type=submit]');
		// attendance date
		$('.attendance_date_m').bootstrapMaterialDatePicker({
			weekStart: 0,
			time: false,
			clearButton: true,
			format: '<?= js_set_date_format();?>',
			lang: '<?= $xin_com_system['datepicker_locale'];?>'
		});	 
		$('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
		$('[data-plugin="select_hrm"]').select2({ width:'100%' });		  
		/* Add Attendance*/
		$("#add_attendance").submit(function(e){
			
		/*Form Submit*/
		e.preventDefault();
			var obj = $(this), action = obj.attr('name');
			$('.save').prop('disabled', true);
			$.ajax({
				type: "POST",
				url: e.target.action,
				data: obj.serialize()+"&is_ajax=4&type=add_record&form="+action,
				cache: false,
				success: function (JSON) {
					if (JSON.error != '') {
						toastr.error(JSON.error);
						$('input[name="csrf_token"]').val(JSON.csrf_hash);
						$('.save').prop('disabled', false);
						Ladda.stopAll();
					} else {
						$('.view-modal-data').modal('toggle');
							var xin_table = $('#xin_table').dataTable({
								"bDestroy": true,
								"ajax": {
									url : "<?php echo site_url("erp/timesheet/attendance_list") ?>",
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
									},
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
					}
				}
			});
		});
	});	
  </script>
<?php
} elseif($request->getGet('data') === 'edit_attendance' && $request->getGet('field_id')){
$ifield_id = udecode($request->getGet('field_id'));
$result = $TimesheetModel->where('time_attendance_id', $ifield_id)->first();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
<div class="modal-header">
  <h5 class="modal-title">
    <?= lang('Attendance.xin_edit_attendance');?>
    <span class="font-weight-light">
    <?= lang('Main.xin_information');?>
    </span> <br>
    <small class="text-muted">
    <?= lang('Main.xin_below_required_info');?>
    </small> </h5>
  <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">�</span> </button>
</div>
<?php $attributes = array('name' => 'edit_attendance', 'id' => 'edit_attendance', 'autocomplete' => 'off', 'class'=>'m-b-1');?>
<?php $hidden = array('_method' => 'EDIT', 'token' => $field_id);?>
<?php echo form_open('erp/timesheet/update_attendance_record', $attributes, $hidden);?>
<div class="modal-body">
  <div class="row">
    <div class="col-md-12">
    <?php 
// Untuk company, staff, atau super user
if(in_array($user_info['user_type'], ['company','staff','super_user'])) { 
  // Dapatkan company_id berdasarkan user type
  $company_id = ($user_info['user_type'] == 'company') ? $usession['sup_user_id'] : $user_info['company_id'];
  
  $staff_info = $UsersModel->where('company_id', $company_id)
                          ->where('user_type','staff')
                          ->findAll();
?>

<div class="row">
  <div class="col-md-12">
    <div class="form-group">
      <label for="employee_id">
        <?= lang('Dashboard.dashboard_employee') ?> 
        <small>(<?= lang('Main.xin_user_type_staff') ?>)</small>
        <span class="text-danger">*</span>
      </label>
      <select class="form-control" name="employee_id" required>
        <?php foreach($staff_info as $staff): ?>
          <option value="<?= $staff['user_id'] ?>" <?php if($staff['user_id'] == $result['employee_id']):?> selected <?php endif;?>>
            <?= $staff['first_name'].' '.$staff['last_name'] ?> 
            - <?= $staff['username'] ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
</div>
<?php } ?>      <div class="row">
        <div class="col-md-12">
          <div class="form-group">
            <label for="date">
              <?= lang('Attendance.xin_attendance_date');?> <span class="text-danger">*</span>
            </label>
            <div class="input-group">
              <input class="form-control attendance_date_e" placeholder="<?= lang('Attendance.xin_attendance_date');?>" name="attendance_date_m" type="text" value="<?php echo $result['attendance_date'];?>">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <?php
			$clock_in_time = strtotime($result['clock_in']);
			$fclckIn = date("H:i", $clock_in_time);
			?>
        <div class="col-md-6">
          <div class="form-group">
            <label for="clock_in">
              <?= lang('Employees.xin_shift_in_time');?> <span class="text-danger">*</span>
            </label>
            <div class="input-group">
              <input class="form-control timepicker" placeholder="<?= lang('Employees.xin_shift_in_time');?>" readonly="true" name="clock_in_m" type="text" value="<?php echo $fclckIn;?>">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
            </div>
          </div>
        </div>
        <?php
			$clock_out_time = !empty($result['clock_out']) && $result['clock_out'] !== '0000-00-00 00:00:00' ? strtotime($result['clock_out']) : null;
			$fclckOut = $clock_out_time ? date("H:i", $clock_out_time) : '';
			?>
        <div class="col-md-6">
          <div class="form-group">
            <label for="clock_out">
              <?= lang('Employees.xin_shift_out_time');?>
            </label>
            <div class="input-group">
              <input class="form-control timepicker" placeholder="<?= lang('Employees.xin_shift_out_time');?>" readonly="true" name="clock_out_m" type="text" value="<?php echo $fclckOut;?>">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
            </div>
          </div>
        </div>
      </div>
      <?php
        $fBreakOut = $fBreakIn = '';
        if(!empty($result['break_out'])) { $v=$result['break_out']; if(!preg_match('/^\d{4}-/',$v)) $v='2000-01-01 '.$v; $ts=strtotime($v); if($ts) $fBreakOut=date('H:i',$ts); }
        if(!empty($result['break_in']))  { $v=$result['break_in'];  if(!preg_match('/^\d{4}-/',$v)) $v='2000-01-01 '.$v; $ts=strtotime($v); if($ts) $fBreakIn=date('H:i',$ts); }
      ?>
      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            <label for="break_out">Break Out</label>
            <div class="input-group">
              <input class="form-control timepicker" placeholder="Break Out" name="break_out_m" type="text" value="<?= $fBreakOut ?>">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label for="break_in">Break In</label>
            <div class="input-group">
              <input class="form-control timepicker" placeholder="Break In" name="break_in_m" type="text" value="<?= $fBreakIn ?>">
              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-light" data-dismiss="modal">
  <?= lang('Main.xin_close');?>
  </button>
  <button type="submit" class="btn btn-primary">
  <?= lang('Main.xin_update');?>
  </button>
</div>
<?php echo form_close(); ?> 
<script type="text/javascript">
$(document).ready(function(){
	// attendance date
	$('.attendance_date_e').bootstrapMaterialDatePicker({
		weekStart: 0,
		time: false,
		clearButton: true,
		format: '<?= js_set_date_format();?>',
		lang: '<?= $xin_com_system['datepicker_locale'];?>'
	});	 
	Ladda.bind('button[type=submit]'); 
	$('.timepicker').bootstrapMaterialDatePicker({
		date: false,
		format: 'HH:mm',
		clearButton: true
	});
  	$('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
	$('[data-plugin="select_hrm"]').select2({ width:'100%' });
	/* Edit Attendance*/
	$("#edit_attendance").submit(function(e){
	
	/*Form Submit*/
	e.preventDefault();
		var obj = $(this), action = obj.attr('name');
		$('.save').prop('disabled', true);
		$.ajax({
			type: "POST",
			url: e.target.action,
			data: obj.serialize()+"&is_ajax=3&type=edit_record&form="+action,
			cache: false,
			success: function (JSON) {
				if (JSON.error != '') {
					toastr.error(JSON.error);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					$('.save').prop('disabled', false);
					Ladda.stopAll();
				} else {
					$('.edit-modal-data').modal('toggle');
					var xin_table2 = $('#xin_table').dataTable({
							"bDestroy": true,
							"ajax": {
								url : "<?php echo site_url("erp/timesheet/attendance_list") ?>",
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
								},
							},
							"fnDrawCallback": function(settings){
							$('[data-toggle="tooltip"]').tooltip();          
							}
						});
						xin_table2.api().ajax.reload(function(){ 
						toastr.success(JSON.result);
					}, true);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
				}
			}
		});
	});
});	
</script>
<?php }
?>
