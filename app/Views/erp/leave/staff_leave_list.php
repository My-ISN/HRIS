<?php
helper('leave_quota_helper');
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\LeaveModel;
use App\Models\ConstantsModel;
use App\Models\StaffdetailsModel;
//$encrypter = \Config\Services::encrypter();
$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$LeaveModel = new LeaveModel();
$ConstantsModel = new ConstantsModel();
$StaffdetailsModel = new StaffdetailsModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if($user_info['user_type'] == 'staff'){
	$leave_types = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','leave_type')->orderBy('constants_id', 'ASC')->findAll();
} else {
	$leave_types = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','leave_type')->orderBy('constants_id', 'ASC')->findAll();
}
if($user_info['user_type'] == 'staff'){
	$leave_types = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','leave_type')->orderBy('constants_id', 'ASC')->findAll();
	$total_leave = $LeaveModel->where('employee_id',$usession['sup_user_id'])->countAllResults();
	$leave_pending = $LeaveModel->where('employee_id',$usession['sup_user_id'])->where('status', 1)->countAllResults();
	$total_accepted = $LeaveModel->where('employee_id',$usession['sup_user_id'])->where('status', 2)->countAllResults();
	$total_rejected = $LeaveModel->where('employee_id',$usession['sup_user_id'])->where('status', 3)->countAllResults();
} else {
	$leave_types = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','leave_type')->orderBy('constants_id', 'ASC')->findAll();
	$total_leave = $LeaveModel->where('company_id',$usession['sup_user_id'])->orderBy('leave_id', 'ASC')->countAllResults();
	$leave_pending = $LeaveModel->where('company_id',$usession['sup_user_id'])->where('status', 1)->countAllResults();
	$total_accepted = $LeaveModel->where('company_id',$usession['sup_user_id'])->where('status', 2)->countAllResults();
	$total_rejected = $LeaveModel->where('company_id',$usession['sup_user_id'])->where('status', 3)->countAllResults();
}
$get_animate = '';
?>
<style>
/* Stat Cards Styles matching bugs_list.php */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; font-weight:600; text-transform:uppercase; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }
.leave-card-custom { border-radius:12px; border:none; box-shadow:0 1px 5px rgba(0,0,0,.06); background:#fff; }

/* Refined Leave Pill Badges */
.leave-pill-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 20px;
  padding: 3px 10px;
  font-size: 11px;
  margin-right: 6px;
  margin-bottom: 6px;
  box-shadow: 0 1px 2px rgba(0,0,0,0.02);
  transition: all 0.15s ease-in-out;
}
.leave-pill-badge:hover {
  background: #f1f5f9;
  border-color: #cbd5e1;
}
.leave-pill-title {
  color: #475569;
  font-weight: 600;
}
.leave-pill-count {
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 12px;
  font-size: 11px;
}
.pill-count-success {
  background: #dcfce7;
  color: #15803d;
}
.pill-count-warning {
  background: #fef3c7;
  color: #b45309;
}
.pill-count-danger {
  background: #fee2e2;
  color: #b91c1c;
}
</style>

<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        <?= lang('Dashboard.xin_manage_leaves');?>
      </h4>
      <?php if(in_array('leave3',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Ajukan Cuti Baru
      </a>
      <?php } ?>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards -->
<div class="row mb-4">
  <div class="col-xl col-md-3 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label"><?= lang('Dashboard.xin_total_leaves');?></div>
      <div class="exp-stat-value text-primary"><?= $total_leave;?></div>
      <div class="exp-stat-sub">Total pengajuan</div>
    </div>
  </div>
  <div class="col-xl col-md-3 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label"><?= lang('Main.xin_approved');?></div>
      <div class="exp-stat-value text-success"><?= $total_accepted;?></div>
      <div class="exp-stat-sub">Disetujui</div>
    </div>
  </div>
  <div class="col-xl col-md-3 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label"><?= lang('Main.xin_rejected');?></div>
      <div class="exp-stat-value text-danger"><?= $total_rejected;?></div>
      <div class="exp-stat-sub">Ditolak</div>
    </div>
  </div>
  <div class="col-xl col-md-3 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label"><?= lang('Main.xin_pending');?></div>
      <div class="exp-stat-value text-warning"><?= $leave_pending;?></div>
      <div class="exp-stat-sub">Menunggu ACC</div>
    </div>
  </div>
</div>
<div class="row m-b-1 animated fadeInRight">
<div class="col-md-12">
<?php if(in_array('leave3',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
<div id="add_form" class="collapse add-form <?php echo $get_animate;?>" data-parent="#accordion" style="">
  <?php $attributes = array('name' => 'add_leave', 'id' => 'xin-form', 'autocomplete' => 'off');?>
  <?php $hidden = array('_user' => 1);?>
  <?php echo form_open('erp/leave/add_leave', $attributes, $hidden);?>
  <div class="row">
    <div class="col-md-8">
      <div class="card mb-2">
        <div id="accordion">
          <div class="card-header">
            <h5>
              <?= lang('Main.xin_add');?>
              <?= lang('Leave.left_leave');?>
            </h5>
            <div class="card-header-right"> <a  data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i>
              <?= lang('Main.xin_hide');?>
              </a> </div>
          </div>
          <div class="card-body">
            <div class="row">
              <?php if($user_info['user_type'] == 'company'){?>
              <?php $staff_info = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type','staff')->findAll();?>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="employees" class="control-label">
                    <?= lang('Dashboard.dashboard_employee');?> <span class="text-danger">*</span>
                  </label>
                  <select class="form-control" name="employee_id" id="employee_id" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.dashboard_employee');?>">
                    <option value=""><?= lang('Dashboard.dashboard_employee');?></option>
					<?php foreach($staff_info as $staff) {?>
                    <option value="<?= $staff['user_id']?>">
                    <?= $staff['first_name'].' '.$staff['last_name'] ?>
                    </option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group" id="get_leave_types">
                  <label for="leave_type" class="control-label">
                    <?= lang('Leave.xin_leave_type');?> <span class="text-danger">*</span>
                  </label>
                  <select class="form-control" name="leave_type" data-plugin="select_hrm" data-placeholder="<?= lang('Leave.xin_leave_type');?>">
                    <option value=""></option>
                    <?php foreach($leave_types as $ileave_type):?>
                    <option value="<?= $ileave_type['constants_id'];?>">
                    <?= $ileave_type['category_name'];?>
                    </option>
                    <?php endforeach;?>
                  </select>
                </div>
              </div>
              <?php } else {?>
              <input type="hidden" name="employee_id" value="<?= $usession['sup_user_id'];?>" />
              <?php
			  $result = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			  $employee_detail = $StaffdetailsModel->where('user_id', $result['user_id'])->first();
			  $leave_categories = explode(',',$employee_detail['leave_categories']);
			  ?>
              <div class="col-md-12">
                <div class="form-group">
                  <label for="leave_type" class="control-label">
                    <?= lang('Leave.xin_leave_type');?> <span class="text-danger">*</span>
                  </label>
                  <select class="form-control" name="leave_type" data-plugin="select_hrm" data-placeholder="<?= lang('Leave.xin_leave_type');?>">
                    <option value=""></option>
                    <?php if(in_array('all',$leave_categories)):?>
					<?php foreach($leave_types as $ileave_type):?>
                        <option value="<?= $ileave_type['constants_id'];?>">
                        <?= $ileave_type['category_name'];?>
                        </option>
                        <?php endforeach;?>
                    <?php else:?>
                        <?php foreach($leave_categories as $ileave_type):?>
                            <?php if($ileave_type!=0 && $ileave_type!='all'):?>
                            <?php $leave_types = $ConstantsModel->where('constants_id',$ileave_type)->where('type','leave_type')->first(); ?>
                            <option value="<?= $leave_types['constants_id'];?>">
                            <?= $leave_types['category_name'];?>
                            </option>
                            <?php endif;?>
                        <?php endforeach;?>
                    <?php endif;?>
                  </select>
                </div>
              </div>
              <?php } ?>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="start_date">
                    <?= lang('Projects.xin_start_date');?> <span class="text-danger">*</span>
                  </label>
                  <div class="input-group">
                    <input class="form-control date" placeholder="<?= lang('Projects.xin_start_date');?>" name="start_date" type="text" value="">
                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="end_date">
                    <?= lang('Projects.xin_end_date');?> <span class="text-danger">*</span>
                  </label>
                  <div class="input-group">
                    <input class="form-control date" placeholder="<?= lang('Projects.xin_end_date');?>" name="end_date" type="text" value="">
                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-primary" name="leave_half_day" id="leave_half_day" value="1">
                    <label class="custom-control-label" for="leave_half_day">
                      <?= lang('Employees.xin_hr_leave_half_day');?>
                    </label>
                  </div>
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label for="description">
                    <?= lang('Recruitment.xin_remarks');?>
                  </label>
                  <textarea class="form-control textarea" placeholder="<?= lang('Recruitment.xin_remarks');?>" name="remarks" rows="2"></textarea>
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label for="summary">
                    <?= lang('Leave.xin_leave_reason');?> <span class="text-danger">*</span>
                  </label>
                  <textarea class="form-control" placeholder="<?= lang('Leave.xin_leave_reason');?>" name="reason" cols="30" rows="2" id="reason"></textarea>
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="false">
            <?= lang('Main.xin_reset');?>
            </button>
            &nbsp;
            <button type="submit" class="btn btn-primary">
            <?= lang('Main.xin_save');?>
            </button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-header">
          <h5>
            <?= lang('Leave.xin_leave_attachment');?>
          </h5>
        </div>
        <div class="card-body py-2">
          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <fieldset class="form-group">
                  <label for="attachment">
                    <?= lang('Main.xin_attachment');?>
                  </label>
                  <input type="file" class="form-control-file" id="attachment" name="attachment">
                  <small>
                  <?= lang('Leave.xin_leave_file_type');?>
                  </small>
                </fieldset>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?= form_close(); ?>
</div>
<?php } ?>
<?php
// Pemantauan Sisa Cuti Staff calculation
$comp_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
$StaffModel = new UsersModel();
$StaffdetailsModel = new StaffdetailsModel();

if ($user_info['user_type'] == 'staff') {
    $staff_list = $StaffModel->where('user_id', $usession['sup_user_id'])->findAll();
} else {
    // Query staff identical to Payroll filtering
    $db_payroll = \Config\Database::connect();
    $iskom_user_ids = $db_payroll->table('ci_erp_users_details ud')
        ->select('ud.user_id')
        ->join('ci_departments d', 'd.department_id = ud.department_id', 'left')
        ->where('d.department_name IS NOT NULL')
        ->like('d.department_name', 'ISKOM', 'both')
        ->get()->getResultArray();

    $iskom_ids = array_column($iskom_user_ids, 'user_id');

    if (!empty($iskom_ids)) {
        $raw_staff = $StaffModel
            ->whereIn('user_id', $iskom_ids)
            ->where('user_type', 'staff')
            ->where('is_active', 1)
            ->orderBy('user_id', 'ASC')
            ->findAll();
    } else {
        $raw_staff = $StaffModel->groupStart()
            ->where('company_id', $comp_id)
            ->orWhere('company_id', $usession['sup_user_id'])
            ->groupEnd()
            ->where('user_type', 'staff')
            ->where('is_active', 1)
            ->orderBy('user_id', 'ASC')
            ->findAll();
    }

    // Filter staff exactly like Payroll (must have user_detail and salay_type IN (1, 2))
    $staff_list = [];
    foreach ($raw_staff as $st) {
        $u_detail = $StaffdetailsModel->where('user_id', $st['user_id'])->first();
        if ($u_detail && isset($u_detail['salay_type']) && in_array($u_detail['salay_type'], [1, 2])) {
            $staff_list[] = $st;
        }
    }
}

$all_leave_types = get_active_leave_types($comp_id);
?>

<!-- Card Pemantauan Sisa Cuti Staff -->
<div class="card mb-4">
  <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap">
    <h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-pie-chart text-primary mr-2"></i> Pemantauan Sisa Cuti Staff</h5>
    <span class="badge badge-light-primary font-weight-bold px-3 py-2">Total Staff: <?= count($staff_list) ?> Orang</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-striped mb-0 text-sm">
        <thead class="bg-light">
          <tr>
            <th style="width: 25%;">Staff / Karyawan</th>
            <th style="width: 50%;">Rincian Kuota & Sisa Cuti (Per Tipe Cuti)</th>
            <th class="text-center" style="width: 12%;">Total Sisa Cuti</th>
            <th class="text-center" style="width: 13%;">Status Kuota</th>
          </tr>
        </thead>
        <tbody>
          <?php if(count($staff_list) > 0): ?>
            <?php foreach ($staff_list as $st): 
              $total_quota_staff = 0;
              $total_used_staff = 0;
              $leave_badges = [];
              $has_critical = false;

              if (!empty($all_leave_types)) {
                foreach ($all_leave_types as $lt) {
                  $quota = get_leave_quota((int) $st['user_id'], (int) $lt['constants_id'], intval($lt['field_one'] ?? 12));
                  $used = count_employee_leave($st['user_id'], $lt['constants_id']);
                  $rem = max(0, $quota - $used);

                  $total_quota_staff += $quota;
                  $total_used_staff += $used;

                  if ($rem == 0) {
                    $c_class = 'pill-count-danger';
                    $has_critical = true;
                  } else if ($rem <= 3) {
                    $c_class = 'pill-count-warning';
                  } else {
                    $c_class = 'pill-count-success';
                  }

                  $leave_badges[] = '<div class="leave-pill-badge"><span class="leave-pill-title">'.esc($lt['category_name']).'</span><span class="leave-pill-count '.$c_class.'">'.$rem.'/'.$quota.' Hari Sisa</span></div>';
                }
              }

              $total_rem_staff = max(0, $total_quota_staff - $total_used_staff);
              if ($has_critical) {
                $st_badge = '<span class="badge badge-light-danger px-2 py-1"><i class="feather icon-alert-triangle mr-1"></i>Ada Cuti Habis</span>';
              } else if ($total_rem_staff <= 5) {
                $st_badge = '<span class="badge badge-light-warning px-2 py-1"><i class="feather icon-clock mr-1"></i>Hampir Habis</span>';
              } else {
                $st_badge = '<span class="badge badge-light-success px-2 py-1"><i class="feather icon-check-circle mr-1"></i>Sisa Kuota Aman</span>';
              }
            ?>
              <tr>
                <td class="align-middle">
                  <div class="d-flex align-items-center">
                    <img src="<?= base_url() ?>/uploads/users/thumb/<?= !empty($st['profile_photo']) ? esc($st['profile_photo']) : 'default.jpg' ?>" alt="" class="img-radius mr-2" style="width:36px;height:36px;object-fit:cover;">
                    <div>
                      <strong class="text-dark d-block"><?= esc($st['first_name'].' '.$st['last_name']) ?></strong>
                      <small class="text-muted"><?= esc($st['email']) ?></small>
                    </div>
                  </div>
                </td>
                <td class="align-middle">
                  <div class="d-flex flex-wrap align-items-center">
                    <?= !empty($leave_badges) ? implode('', $leave_badges) : '<span class="text-muted">Belum ada tipe cuti disetting</span>' ?>
                  </div>
                </td>
                <td class="text-center align-middle font-weight-bold text-success" style="font-size:15px;">
                  <?= $total_rem_staff ?> Hari
                </td>
                <td class="text-center align-middle"><?= $st_badge ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="4" class="text-center text-muted py-3">Belum ada data staff.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card user-profile-list <?php echo $get_animate;?>">
  <div class="card-header">
    <h5>
      <?= lang('Main.xin_list_all');?>
      <?= lang('Leave.left_leave');?>
    </h5>
    <?php if(in_array('leave3',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <div class="card-header-right"> <a  data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
      <?= lang('Main.xin_add_new');?>
      </a> </div>
    <?php } ?>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table">
        <thead>
          <tr>
            <th><?= lang('Dashboard.dashboard_employee');?></th>
            <th><?= lang('Leave.xin_leave_type');?></th>
            <th><i class="feather icon-calendar mr-1"></i>
              <?= lang('Leave.xin_leave_duration');?></th>
            <th><?= lang('Leave.xin_leave_days');?></th>
            <th><i class="feather icon-calendar mr-1"></i>
              <?= lang('Leave.xin_applied_on');?></th>
            <th><?= lang('Main.dashboard_xin_status');?></th>
            <th><i class="feather icon-check-square mr-1"></i> Disetujui / ACC Oleh</th>
            <th><i class="feather icon-message-square mr-1"></i> Catatan Approval</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>
<div class="row">
  <div class="col-xl-6 col-md-12">
    <div class="card">
      <div class="card-body">
        <h6>
          <?= lang('Dashboard.xin_leave_status');?>
        </h6>
        <div class="row d-flex justify-content-center align-items-center">
          <div class="col">
            <div id="leave-status-chart"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-6 col-md-12">
    <div class="row">
      <div class="col-xl-12 col-md-12">
        <div class="card">
          <div class="card-body">
            <h6>
              <?= lang('Leave.xin_leave_type_status');?>
            </h6>
            <div class="row d-flex justify-content-center align-items-center">
              <div class="col">
                <div id="leave-type-chart"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
