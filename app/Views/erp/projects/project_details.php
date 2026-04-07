<?php

use CodeIgniter\I18n\Time;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\TasksModel;
use App\Models\LanguageModel;
use App\Models\ConstantsModel;
use App\Models\ProjectsModel;
use App\Models\TrackgoalsModel;
use App\Models\ProjectnotesModel;
use App\Models\ProjectfilesModel;
use App\Models\ProjectbugsModel;
use App\Models\ProjecttimelogsModel;
use App\Models\ProjectdiscussionModel;
use App\Models\DepartmentModel;
use App\Models\UsersDetailsModel;

$SystemModel          = new SystemModel();
$UsersModel           = new UsersModel();
$TasksModel           = new TasksModel();
$LanguageModel        = new LanguageModel();
$ProjectsModel        = new ProjectsModel();
$TrackgoalsModel      = new TrackgoalsModel();
$ConstantsModel       = new ConstantsModel();
$ProjectnotesModel    = new ProjectnotesModel();
$ProjectbugsModel     = new ProjectbugsModel();
$ProjectfilesModel    = new ProjectfilesModel();
$ProjecttimelogsModel = new ProjecttimelogsModel();
$DepartmentModel      = new DepartmentModel();
$ProjectdiscussionModel = new ProjectdiscussionModel();
$UsersDetailsModel    = new UsersDetailsModel();

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$router     = service('router');
$request    = \Config\Services::request();
$locale     = $request->getLocale();

$segment_id = $request->uri->getSegment(3);
$project_id = udecode($segment_id);

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// Safety Check
$project_data = isset($project_data) ? $project_data : null;
if (!$project_data) {
  echo '<div class="alert alert-danger">Data project tidak ditemukan.</div>';
  return;
}

if ($user_info['user_type'] == 'staff') {
  // Staff: hanya akses departemennya saja
  $user_detail  = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
  $department_id = $user_detail['department_id'] ?? 0;

  $departments = [];
  if ($department_id != 0) {
    $department = $DepartmentModel->where('department_id', $department_id)->first();
    if ($department) {
      $departments[] = $department;
    }
  }

  // Ambil semua user staff dalam departemen
  $dept_users_details = $UsersDetailsModel->where('department_id', $department_id)->findAll();
  $staff_user_ids = array_column($dept_users_details, 'user_id');

  $staff_info = [];
  if (!empty($staff_user_ids)) {
    $staff_info = $UsersModel->whereIn('user_id', $staff_user_ids)
      ->where('user_type', 'staff')
      ->findAll();
  }

  $all_clients   = $UsersModel->where('company_id', $user_info['company_id'])
    ->where('user_type', 'customer')
    ->findAll();

  $track_goals   = $TrackgoalsModel->where('company_id', $user_info['company_id'])
    ->orderBy('tracking_id', 'ASC')
    ->findAll();

  $projects      = $ProjectsModel->where('company_id', $user_info['company_id'])->findAll();

  $timelog_data  = $ProjecttimelogsModel->where('company_id', $user_info['company_id'])
    ->where('project_id', $project_id)
    ->orderBy('timelogs_id', 'ASC')
    ->findAll();

  $departments   = $DepartmentModel->where('company_id', $user_info['company_id'])->findAll();
} else {
  // User lain (misal admin)
  $staff_info = $UsersModel
    ->where('user_type', 'staff')
    ->findAll();

  $all_clients = $UsersModel->where('company_id', $usession['sup_user_id'])
    ->where('user_type', 'customer')
    ->findAll();

  $track_goals = $TrackgoalsModel->where('company_id', $usession['sup_user_id'])
    ->orderBy('tracking_id', 'ASC')
    ->findAll();

  $projects = $ProjectsModel->where('company_id', $usession['sup_user_id'])->findAll();

  $timelog_data = $ProjecttimelogsModel->where('company_id', $usession['sup_user_id'])
    ->where('project_id', $project_id)
    ->orderBy('timelogs_id', 'ASC')
    ->findAll();

  $departments = $DepartmentModel->where('company_id', $usession['sup_user_id'])->findAll();
}

$get_type    = $request->getVar('type', FILTER_SANITIZE_STRING);
$get_animate = '';

?>

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success alert-dismissible fade show">
    <?= session()->getFlashdata('success') ?>
    <button type="button" class="close" data-dismiss="alert">&times;</button>
  </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger alert-dismissible fade show">
    <?= session()->getFlashdata('error') ?>
    <button type="button" class="close" data-dismiss="alert">&times;</button>
  </div>
<?php endif; ?>
<?php if (session()->getFlashdata('errors')): ?>
  <div class="alert alert-warning alert-dismissible fade show">
    <?php foreach (session()->getFlashdata('errors') as $error): ?>
      <p><?= $error ?></p>
    <?php endforeach; ?>
    <button type="button" class="close" data-dismiss="alert">&times;</button>
  </div>
<?php endif; ?>

<div class="row">
  <div class="col-lg-4">
    <div class="card hdd-right-inner">
      <div class="card-header">
        <h5><?php echo lang('Projects.xin_project_details'); ?></h5>
        <?php if (in_array('project2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <div class="card-header-right"> <a href="<?= site_url('erp/projects-grid'); ?>" data-toggle="tab" aria-expanded="false" class="">
              <button type="button" class="btn btn-shadow btn-secondary btn-sm"><i class="mr-2 feather icon-edit"></i><?php echo lang('Projects.xin_add_project'); ?></button>
            </a> </div>
        <?php } ?>
      </div>
      <input type="hidden" value="<?= $segment_id; ?>" id="project_id" />
      <?php if (in_array('project5', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <?php $attributes = array('name' => 'update_project_progress', 'id' => 'update_project_progress', 'autocomplete' => 'off'); ?>
        <?php $hidden = array('token' => $segment_id); ?>
        <?php echo form_open('erp/projects/update_project_progress', $attributes, $hidden); ?>
      <?php } ?>
      <div class="card-body">
        <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <label for="progress">
                <?= lang('Projects.dashboard_xin_progress'); ?>
              </label>
              <input type="hidden" name="type" value="edit_record">
              <input type="hidden" id="progres_val" name="progres_val" value="<?= $project_data['project_progress']; ?>">
              <input type="text" id="range_grid">
            </div>
          </div>
          <div class="col-md-12 mb-3">
            <div class="form-group project-status">
              <label for="status">
                <?= lang('Main.dashboard_xin_status'); ?> <span class="text-danger">*</span>
              </label>
              <select class="form-control demo-movie" name="status">
                <option value="0" <?php if ($project_data['status'] == '0'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_not_started'); ?>
                </option>
                <option value="1" <?php if ($project_data['status'] == '1'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_in_progress'); ?>
                </option>
                <option value="3" <?php if ($project_data['status'] == '3'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_project_cancelled'); ?>
                </option>
                <option value="4" <?php if ($project_data['status'] == '4'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_project_hold'); ?>
                </option>
                <option value="2" <?php if ($project_data['status'] == '2'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_completed'); ?>
                </option>
              </select>
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label for="status">
                <?= lang('Projects.xin_p_priority'); ?> <span class="text-danger">*</span>
              </label>
              <select name="priority" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_p_priority'); ?>">
                <option value="1" <?php if (1 == $project_data['priority']): ?> selected="selected" <?php endif; ?>><?php echo lang('Projects.xin_highest'); ?></option>
                <option value="2" <?php if (2 == $project_data['priority']): ?> selected="selected" <?php endif; ?>><?php echo lang('Projects.xin_high'); ?></option>
                <option value="3" <?php if (3 == $project_data['priority']): ?> selected="selected" <?php endif; ?>><?php echo lang('Projects.xin_normal'); ?></option>
                <option value="4" <?php if (4 == $project_data['priority']): ?> selected="selected" <?php endif; ?>><?php echo lang('Projects.xin_low'); ?></option>
              </select>
            </div>
          </div>
        </div>
      </div>
      <?php if (in_array('project5', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="card-footer text-right">
          <button type="submit" class="btn btn-primary">
            <?= lang('Main.xin_update_status'); ?>
          </button>
        </div>
        <?= form_close(); ?>
      <?php } ?>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="bg-light card mb-2">
      <div class="card-body">
        <ul class="nav nav-pills" id="pills-tab" role="tablist">
          <li class="nav-item"> <a class="nav-link active" id="pills-overview-tab" data-toggle="pill" href="#pills-overview" role="tab" aria-controls="pills-overview" aria-selected="true">
              <?= lang('Main.xin_overview'); ?>
            </a> </li>
          <?php if (in_array('project3', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
            <li class="nav-item"> <a class="nav-link" id="pills-edit-tab" data-toggle="pill" href="#pills-edit" role="tab" aria-controls="pills-edit" aria-selected="false">
                <?= lang('Main.xin_edit'); ?>
              </a> </li>
          <?php } ?>
          <?php if (in_array('project8', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <li class="nav-item"> <a class="nav-link" id="pills-tasks-tab" data-toggle="pill" href="#pills-tasks" role="tab" aria-controls="pills-tasks" aria-selected="false">
            <?= lang('Dashboard.left_tasks'); ?>
            </a> </li>
          <?php } ?>
        </ul>
      </div>
    </div>
    <div class="card">
      <div class="card-header">
        <h5><i class="feather icon-lock mr-1"></i><?php echo lang('Projects.xin_project'); ?> :
          <?= $project_data['title']; ?>
        </h5>
      </div>
      <div class="tab-content" id="pills-tabContent">
        <div class="tab-pane fade <?php if ($get_type == ''): ?>show active<?php endif; ?>" id="pills-overview" role="tabpanel" aria-labelledby="pills-overview-tab">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table m-b-0 f-14 b-solid requid-table">
                <tbody class="text-muted">
                  <tr>
                    <td><?php echo lang('Dashboard.xin_title'); ?></td>
                    <td><?= $project_data['title']; ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_client'); ?></td>
                    <td><?php foreach ($all_clients as $client) { ?>
                        <?php if ($client['user_id'] == $project_data['client_id']): ?>
                          <?= $client['first_name'] . ' ' . $client['last_name'] ?>
                        <?php endif; ?>
                      <?php } ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_estimated_hour'); ?></td>
                    <td><?= $project_data['budget_hours']; ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_p_priority'); ?></td>
                    <td><?php if (1 == $project_data['priority']): ?>
                        <?php echo lang('Projects.xin_highest'); ?>
                      <?php endif; ?>
                      <?php if (2 == $project_data['priority']): ?>
                        <?php echo lang('Projects.xin_high'); ?>
                      <?php endif; ?>
                      <?php if (3 == $project_data['priority']): ?>
                        <?php echo lang('Projects.xin_normal'); ?>
                      <?php endif; ?>
                      <?php if (4 == $project_data['priority']): ?>
                        <?php echo lang('Projects.xin_low'); ?>
                      <?php endif; ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_start_date'); ?></td>
                    <td><i class="far fa-calendar-alt"></i>&nbsp;
                      <?= $project_data['start_date']; ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_end_date'); ?></td>
                    <td><i class="far fa-calendar-alt"></i>&nbsp;
                      <?= $project_data['end_date']; ?></td>
                  </tr>
                  <?php $assigned_to = explode(',', $project_data['assigned_to']); ?>
                  <tr>
                    <td><?php echo lang('Projects.xin_project_users'); ?></td>
                    <td><?= multi_user_profile_photo($assigned_to); ?></td>
                  </tr>
                  <?php
                  $hrs_old_int1 = 0;
                  $Total = '';
                  $Trest = '';
                  $total_time_rs = '';
                  $hrs_old_int_res1 = '';

                  foreach ($timelog_data as $_timelog) {
                    $timee = $_timelog['total_hours'] . ':00';
                    $str_time = $timee;
                    $str_time = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time);

                    sscanf($str_time, "%d:%d:%d", $hours, $minutes, $seconds);

                    $hrs_old_seconds = $hours * 3600 + $minutes * 60 + $seconds;

                    $hrs_old_int1 += $hrs_old_seconds;

                    $Total = gmdate("H:i", $hrs_old_int1);
                  }
                  if ($Total == '') {
                    $total_work = '00:00';
                  } else {
                    $total_work = $Total;
                  }
                  ?>
                  <tr>
                    <td><?php echo lang('Projects.xin_total_hours'); ?></td>
                    <td><?= $total_work; ?></td>
                  </tr>
                </tbody>
              </table>
            </div>
            <?php $associated_goals = explode(',', $project_data['associated_goals']); ?>
            <div class="m-b-20 m-t-20">
              <h6><?php echo lang('Main.xin_associated_goals'); ?></h6>
              <hr>
              <div class="table-responsive">
                <table class="table table-borderless">
                  <tbody class="text-muted">
                    <?php $gi = 1;
                    foreach ($track_goals as $track_goal) { ?>
                      <?php
                      $tracking_type = $ConstantsModel->where('constants_id', $track_goal['tracking_type_id'])->first();
                      if (!$tracking_type) continue; 
                      ?>
                      <?php if (in_array($tracking_type['constants_id'], $associated_goals)): ?>
                        <tr>
                          <td>
                            <a target="_blank" href="<?= site_url('erp/goal-details/') . uencode($track_goal['tracking_id']); ?>">
                              <?= $tracking_type['category_name'] ?>
                            </a>
                          </td>
                        </tr>
                      <?php endif; ?>
                    <?php $gi++;
                    } ?>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="m-b-30 m-t-15">
              <h6><?php echo lang('Main.xin_summary'); ?></h6>
              <hr>
              <?= $project_data['summary']; ?>
            </div>
            <div class="m-b-20">
              <h6><?php echo lang('Main.xin_description'); ?></h6>
              <hr>
              <?= html_entity_decode($project_data['description']); ?>
            </div>
          </div>
        </div>
        
        <?php if (in_array('project3', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <div class="tab-pane fade <?php if ($get_type == 'edit'): ?>show active<?php endif; ?>" id="pills-edit" role="tabpanel" aria-labelledby="pills-overview-tab">
            <?php $attributes = array('name' => 'update_project', 'id' => 'update_project', 'autocomplete' => 'off'); ?>
            <?php $hidden = array('token' => $segment_id); ?>
            <?= form_open('erp/projects/update_project', $attributes, $hidden); ?>
            <div class="card-body">
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <input type="hidden" name="type" value="edit_record">
                    <label for="title"><?php echo lang('Dashboard.xin_title'); ?> <span class="text-danger">*</span></label>
                    <input class="form-control" placeholder="<?php echo lang('Dashboard.xin_title'); ?>" name="title" type="text" value="<?= $project_data['title']; ?>">
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="department_id"><?php echo lang('Dashboard.left_department'); ?> <span class="text-danger">*</span></label>
                    <select name="department_id" id="department_id" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Dashboard.left_department'); ?>">
                      <option value=""></option>
                      <?php foreach ($departments as $dept): ?>
                        <option value="<?= $dept['department_id'] ?>" <?php if ($dept['department_id'] == $project_data['department_id']) echo 'selected'; ?>>
                          <?= $dept['department_name'] ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <input type="hidden" value="0" name="assigned_to[]" />
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="budget_hours"><?php echo lang('Projects.xin_estimated_hour'); ?></label>
                    <div class="input-group">
                      <input class="form-control" placeholder="<?php echo lang('Projects.xin_estimated_hour'); ?>" name="budget_hours" type="text" value="<?= $project_data['budget_hours']; ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="start_date"><?php echo lang('Projects.xin_start_date'); ?> <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <input class="form-control date" placeholder="<?php echo lang('Projects.xin_start_date'); ?>" name="start_date" type="text" value="<?= $project_data['start_date']; ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="end_date"><?php echo lang('Projects.xin_end_date'); ?> <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <input class="form-control date" placeholder="<?php echo lang('Projects.xin_end_date'); ?>" name="end_date" type="text" value="<?= $project_data['end_date']; ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="summary"><?php echo lang('Main.xin_summary'); ?> <span class="text-danger">*</span></label>
                    <textarea class="form-control" placeholder="<?php echo lang('Main.xin_summary'); ?>" name="summary" cols="30" rows="3">
                    <?= $project_data['summary']; ?>
                  </textarea>
                  </div>
                </div>
                <?php $assigned_to = explode(',', $project_data['assigned_to']); ?>
                <div class="col-md-12">
                  <div class="form-group" id="employee_ajax">
                    <label for="employee"><?php echo lang('Projects.xin_project_users'); ?></label>
                    <select multiple name="assigned_to[]" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_project_users'); ?>">
                      <option value=""></option>
                      <?php foreach ($staff_info as $staff) { ?>
                        <option value="<?= $staff['user_id'] ?>" <?php if (in_array($staff['user_id'], $assigned_to)): ?> selected="selected" <?php endif; ?>>
                          <?= $staff['first_name'] . ' ' . $staff['last_name'] ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
                <input type="hidden" value="0" name="associated_goals[]" />
                <?php $associated_goals = explode(',', $project_data['associated_goals']); ?>
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="employee"><?php echo lang('Main.xin_associated_goals'); ?></label>
                    <select multiple name="associated_goals[]" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Main.xin_associated_goals'); ?>">
                      <option value=""></option>
                      <?php foreach ($track_goals as $track_goal) { ?>
                        <?php
                        $tracking_type = $ConstantsModel->where('constants_id', $track_goal['tracking_type_id'])->first();
                        if (!$tracking_type) continue; // <-- Tambahkan pengecekan ini!
                        ?>
                        <option value="<?= $tracking_type['constants_id'] ?>" <?php if (in_array($tracking_type['constants_id'], $associated_goals)): ?> selected="selected" <?php endif; ?>>
                          <?= $tracking_type['category_name'] ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="description"><?php echo lang('Main.xin_description'); ?></label>
                    <textarea class="form-control editor" placeholder="<?php echo lang('Main.xin_description'); ?>" name="description" cols="30" rows="5">
                    <?= $project_data['description']; ?>
                  </textarea>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="submit" class="btn btn-primary">
                <?= lang('Projects.xin_update_project'); ?>
              </button>
            </div>
            <?= form_close(); ?>
          </div>
        <?php } ?>

        <div class="tab-pane fade" id="pills-tasks" role="tabpanel" aria-labelledby="pills-tasks-tab">
          <div class="row m-b-1 animated fadeInRight">
            <div class="col-md-12">
              <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
              <div id="add_task_form" class="collapse add-form <?= $get_animate; ?>" data-parent="#accordion" style="">
                <div class="card">
                  <div id="accordion">
                    <div class="card-header">
                      <h5>
                        <?= lang('Main.xin_add_new'); ?> <?= lang('Projects.xin_task'); ?>
                      </h5>
                      <div class="card-header-right"> 
                        <a data-toggle="collapse" href="#add_task_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> 
                          <i data-feather="minus"></i> <?= lang('Main.xin_hide'); ?>
                        </a> 
                      </div>
                    </div>
                    <?php $attributes = array('name' => 'add_task', 'id' => 'add_task', 'autocomplete' => 'off'); ?>
                    <?php $hidden = array('token' => $segment_id); ?>
                    <?php echo form_open('erp/tasks/add_task', $attributes, $hidden); ?>
                    <div class="card-body">
                      <div class="row">
                        <div class="col-md-4">
                          <div class="form-group">
                            <label for="task_name"><?php echo lang('Dashboard.xin_title'); ?> <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="<?php echo lang('Dashboard.xin_title'); ?>" name="task_name" type="text" value="">
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group">
                            <label for="start_date"><?php echo lang('Projects.xin_start_date'); ?> <span class="text-danger">*</span></label>
                            <div class="input-group">
                              <input class="form-control date" placeholder="<?php echo lang('Projects.xin_start_date'); ?>" name="start_date" type="text" value="">
                              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                            </div>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group">
                            <label for="end_date"><?php echo lang('Projects.xin_end_date'); ?> <span class="text-danger">*</span></label>
                            <div class="input-group">
                              <input class="form-control date" placeholder="<?php echo lang('Projects.xin_end_date'); ?>" name="end_date" type="text" value="">
                              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                            </div>
                          </div>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label for="task_hour" class="control-label"><?php echo lang('Projects.xin_estimated_hour'); ?></label>
                            <div class="input-group">
                              <input class="form-control" placeholder="<?php echo lang('Projects.xin_estimated_hour'); ?>" name="task_hour" type="text" value="">
                              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
                            </div>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group" id="project_ajax">
                            <label for="project_ajax" class="control-label"><?php echo lang('Projects.xin_project'); ?> <span class="text-danger">*</span></label>
                            <select class="form-control" name="project_id" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_project'); ?>">
                              <option value=""></option>
                              <?php foreach ($projects as $iprojects) { ?>
                              <?php if ($iprojects['project_id'] == $project_data['project_id']): ?>
                              <option value="<?= $iprojects['project_id'] ?>" selected="selected">
                              <?= $iprojects['title'] ?>
                              </option>
                              <?php endif; ?>
                              <?php } ?>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                              <label for="summary"><?php echo lang('Main.xin_summary'); ?> <span class="text-danger">*</span></label>
                              <textarea class="form-control" placeholder="<?php echo lang('Main.xin_summary'); ?>" name="summary" cols="30" rows="2" id="summary"></textarea>
                            </div>
                          </div>
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="description"><?php echo lang('Projects.xin_description'); ?></label>
                            <textarea class="form-control editor" placeholder="<?php echo lang('Projects.xin_description'); ?>" name="description" id="description"></textarea>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="card-footer text-right">
                      <button type="reset" class="btn btn-light" href="#add_task_form" data-toggle="collapse" aria-expanded="false">
                      <?= lang('Main.xin_reset'); ?>
                      </button>
                      &nbsp;
                      <button type="submit" class="btn btn-primary">
                      <?= lang('Main.xin_save'); ?>
                      </button>
                    </div>
                    <?= form_close(); ?>
                  </div>
                </div>
              </div>
              <?php } ?>
              
              <div class="card user-profile-list mt-3">
                <div class="card-header">
                  <h5>
                    <?= lang('Main.xin_list_all'); ?> <?= lang('Projects.xin_tasks'); ?>
                  </h5>
                  <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                  <div class="card-header-right"> 
                    <a data-toggle="collapse" href="#add_task_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> 
                      <i data-feather="plus"></i> <?= lang('Main.xin_add_new'); ?>
                    </a> 
                  </div>
                  <?php } ?>
                </div>
                <div class="card-body">
                  <div class="box-datatable table-responsive">
                    <table class="datatables-demo table table-striped table-bordered" id="xin_project_tasks_table" style="width:100%;">
                      <thead>
                        <tr>
                          <th><?php echo lang('Dashboard.xin_title'); ?></th>
                          <th><?php echo lang('Projects.xin_project_users'); ?></th>
                          <th><?php echo lang('Projects.xin_start_date'); ?></th>
                          <th><?php echo lang('Projects.xin_end_date'); ?></th>
                          <th><?php echo lang('Projects.dashboard_xin_progress'); ?></th>
                        </tr>
                      </thead>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        </div>
    </div>
  </div>
</div>
<script src="<?= base_url('public/module_scripts/projectss.js') ?>"></script>
<script>
  // Auto close alert setelah 4 detik
  setTimeout(() => {
    $('.alert').alert('close');
  }, 4000);

  // Initialize the Tasks Datatable correctly for this specific project
  $(document).ready(function(){
      var project_id = $('#project_id').val();
      $('#xin_project_tasks_table').DataTable({
          "ajax": {
              url : "<?= site_url('erp/projects/project_tasks_list') ?>",
              type : 'GET',
              data : { project_val: project_id }
          }
      });
  });
</script>