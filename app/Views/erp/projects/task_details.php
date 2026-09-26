<?php

use CodeIgniter\I18n\Time;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\TasksModel;
use App\Models\LanguageModel;
use App\Models\ConstantsModel;
use App\Models\ProjectssModel;
use App\Models\TasknotesModel;
use App\Models\TaskfilesModel;
use App\Models\TrackgoalsModel;
use App\Models\TaskdiscussionModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$TasksModel = new TasksModel();
$LanguageModel = new LanguageModel();
$ProjectsModel = new ProjectssModel();
$TasknotesModel = new TasknotesModel();
$ConstantsModel = new ConstantsModel();
$TaskfilesModel = new TaskfilesModel();
$TrackgoalsModel = new TrackgoalsModel();
$TaskdiscussionModel = new TaskdiscussionModel();
$ProjecttodosModel = new \App\Models\ProjecttodosModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');
$request = \Config\Services::request();
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$locale = service('request')->getLocale();
$request = \Config\Services::request();

$segment_id = $request->uri->getSegment(3);
$task_id = udecode($segment_id);

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user_info['user_type'] == 'staff') {
  $_UDModel = new \App\Models\UsersDetailsModel();
  $_ud = $_UDModel->where('user_id', $user_info['user_id'])->first();
  $_dept_id = $_ud['department_id'] ?? 0;
  $_all_proj = $ProjectsModel->where('company_id', $user_info['company_id'])->findAll();
  $projects = array_values(array_filter($_all_proj, fn($p) => $_dept_id == 0 || $p['department_id'] == $_dept_id));
  $task_data = $TasksModel->where('company_id', $user_info['company_id'])->where('task_id', $task_id)->first();
  $staff_info = $UsersModel->where('company_id', $user_info['company_id'])->where('user_type', 'staff')->findAll();
  $track_goals = $TrackgoalsModel->where('company_id', $user_info['company_id'])->orderBy('tracking_id', 'ASC')->findAll();
} else {
  $projects = $ProjectsModel->where('company_id', $usession['sup_user_id'])->findAll();
  $task_data = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_id', $task_id)->first();
  $staff_info = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type', 'staff')->findAll();
  $track_goals = $TrackgoalsModel->where('company_id', $usession['sup_user_id'])->orderBy('tracking_id', 'ASC')->findAll();
}
// task notes
$task_notes = $TasknotesModel->where('task_id', $task_id)->orderBy('task_note_id', 'ASC')->findAll();
// task discussion
$task_discussion = $TaskdiscussionModel->where('task_id', $task_id)->orderBy('task_discussion_id', 'ASC')->findAll();
// task files
$task_files = $TaskfilesModel->where('task_id', $task_id)->orderBy('task_file_id', 'ASC')->findAll();
// get type||variable
$get_type = $request->getVar('type', FILTER_SANITIZE_STRING);
// project todos
$project_todos = $ProjecttodosModel->where('task_id', $task_id)->orderBy('project_todo_id', 'ASC')->findAll();
?>
<style type="text/css">
.nav-pills .nav-item .btn {
    margin-bottom: 5px;
}
@media (max-width: 767px) {
    .nav-pills {
        display: flex !important;
        flex-wrap: nowrap !important;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 10px;
    }
    .nav-pills .nav-item {
        flex: 0 0 auto !important;
        margin-right: 5px;
    }
    .nav-pills button {
        white-space: nowrap !important;
        padding: 8px 15px !important;
        font-size: 11px !important;
    }
}
</style>
<?php $associated_goals = explode(',', $task_data['associated_goals'] ?? ''); ?>

<div class="row">
  <div class="col-lg-4">
    <div class="card hdd-right-inner">
      <div class="card-header">
        <h5>
          <?= lang('Projects.xin_task_details'); ?>
        </h5>
        <div class="card-header-right">
          <a href="<?= site_url('erp/tasks-grid'); ?>" class="mr-1">
            <button type="button" class="btn btn-shadow btn-outline-secondary btn-sm"><i class="mr-1 feather icon-arrow-left"></i>
              Kembali
            </button>
          </a>
          <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
            <a href="<?= site_url('erp/tasks-grid'); ?>">
              <button type="button" class="btn btn-shadow btn-secondary btn-sm"><i class="mr-2 feather icon-edit"></i>
                <?= lang('Projects.xin_add_task'); ?>
              </button>
            </a>
          <?php } ?>
        </div>
      </div>
      <?php if (in_array('task5', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <?php $attributes = array('name' => 'update_task_progress', 'id' => 'update_task_progress', 'autocomplete' => 'off'); ?>
        <?php $hidden = array('token' => $segment_id); ?>
        <?php echo form_open('erp/tasks/update_task_progress', $attributes, $hidden); ?>
      <?php } ?>
      <div class="card-body">
        <div class="row justify-content-md-center">
          <div class="col-md-12">
            <style>
              /* Force 100% opacity for progress bar slider */
              .irs-disabled {
                  opacity: 1 !important;
              }
              .irs-disabled .irs-line, 
              .irs-disabled .irs-bar, 
              .irs-disabled .irs-bar-edge, 
              .irs-disabled .irs-slider, 
              .irs-disabled .irs-grid, 
              .irs-disabled .irs-grid-text, 
              .irs-disabled .irs-grid-pol {
                  opacity: 1 !important;
              }
              .irs-block { cursor: default !important; }
            </style>
            <div class="form-group">
              <label for="status"><?php echo lang('Projects.dashboard_xin_progress'); ?></label>
              <input type="hidden" id="progres_val" name="progres_val" value="<?= $task_data['task_progress']; ?>">
              <input type="text" id="range_grid" data-disable="true">
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group task-status">
              <label for="status">
                <?= lang('Main.dashboard_xin_status'); ?>
                <span class="text-danger">*</span> </label>
              <select class="form-control demo-movie" name="status">
                <option value="0" <?php if ($task_data['task_status'] == '0'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_not_started'); ?>
                </option>
                <option value="1" <?php if ($task_data['task_status'] == '1'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_in_progress'); ?>
                </option>
                <option value="3" <?php if ($task_data['task_status'] == '3'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_project_cancelled'); ?>
                </option>
                <option value="4" <?php if ($task_data['task_status'] == '4'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_project_hold'); ?>
                </option>
                <option value="2" <?php if ($task_data['task_status'] == '2'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_completed'); ?>
                </option>
              </select>
            </div>
          </div>
        </div>
      </div>
      <?php if (in_array('task5', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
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
        <ul class="nav nav-pills mb-0">
          <li class="nav-item m-r-5"> <a href="#pills-overview" data-toggle="tab" aria-expanded="false" class="">
              <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                <?= lang('Main.xin_overview'); ?>
              </button>
            </a> </li>
          <?php if (in_array('task3', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
            <li class="nav-item m-r-5"> <a href="#pills-edit" data-toggle="tab" aria-expanded="false" class="">
                <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                  <?= lang('Main.xin_edit'); ?>
                </button>
              </a> </li>
          <?php } ?>
          <?php if (in_array('task6', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
            <li class="nav-item m-r-5"> <a href="#pills-discussion" data-toggle="tab" aria-expanded="false" class="">
                <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                  <?= lang('Projects.xin_task_discussion'); ?>
                </button>
              </a> </li>
          <?php } ?>
          <?php if (in_array('task8', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
            <li class="nav-item m-r-5"> <a href="#pills-notes" data-toggle="tab" aria-expanded="true" class="">
                <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                  <?= lang('Projects.xin_post_a_note'); ?>
                </button>
              </a> </li>
          <?php } ?>
          <?php if (in_array('task7', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
            <li class="nav-item m-r-5"> <a href="#pills-files" data-toggle="tab" aria-expanded="false" class="">
                <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                  <?= lang('Projects.xin_task_files'); ?>
                </button>
              </a> </li>
          <?php } ?>
          <li class="nav-item m-r-5"> <a href="#pills-todo" data-toggle="tab" aria-expanded="false" class="">
              <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                Todo List
              </button>
            </a> </li>
        </ul>
      </div>
    </div>
    <div class="card">
      <div class="card-header">
        <h5><i class="feather icon-lock mr-1"></i>
          <?= lang('Projects.xin_task'); ?>
          :
          <?= $task_data['task_name']; ?>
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
                    <td><?= $task_data['task_name']; ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_start_date'); ?></td>
                    <td><i class="far fa-calendar-alt"></i>&nbsp;
                      <?= $task_data['start_date']; ?></td>
                  </tr>
                  <tr>
                    <td>Sisa Hari</td>
                    <td><i class="far fa-calendar-alt"></i>&nbsp;
                      <?php
                        $now = strtotime(date('Y-m-d'));
                        $end = strtotime($task_data['end_date']);
                        $diff = $end - $now;
                        $days = floor($diff / (60 * 60 * 24));
                        if ($days < 0) echo '<span class="text-danger">Terlambat ' . abs($days) . ' hari</span>';
                        else if ($days == 0) echo '<span class="text-danger">Hari ini</span>';
                        else echo '<span class="text-danger">' . $days . ' hari lagi</span>';
                      ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_estimated_hour'); ?></td>
                    <td><?= $task_data['task_hour']; ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_project'); ?></td>
                    <td><?php foreach ($projects as $iprojects): ?>
                        <?php if ($iprojects['project_id'] == $task_data['project_id']): ?>
                          <?= $iprojects['title']; ?>
                        <?php endif; ?>
                      <?php endforeach; ?></td>
                  </tr>
                  <?php $task_assignees = explode(',', $task_data['task_assignees']); ?>
                  <tr>
                    <td>Assign Member</td>
                    <td><?= multi_user_profile_photo($task_assignees); ?></td>
                  </tr>
                  <?php $assigned_to = explode(',', $task_data['assigned_to']); ?>
                  <tr>
                    <td><?php echo lang('Projects.xin_project_users'); ?></td>
                    <td><?= multi_user_profile_photo($assigned_to); ?></td>
                  </tr>
                </tbody>
              </table>
            </div>
            <?php /* Associated Goals - disembunyikan */ ?>
            <?php /* 
              <hr>
              <div class="table-responsive">
                ...goals table...
              </div>
            */ ?>
            <div class="m-b-30 m-t-15">
              <h6><?php echo lang('Main.xin_summary'); ?></h6>
              <hr>
              <?= $task_data['summary']; ?>
            </div>
            <div class="m-b-30 m-t-15">
              <h6><?php echo lang('Main.xin_description'); ?></h6>
              <hr>
              <?= html_entity_decode($task_data['description']); ?>
            </div>
          </div>
        </div>
        <?php if (in_array('task3', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <div class="tab-pane fade <?php if ($get_type == 'edit'): ?>show active<?php endif; ?>" id="pills-edit" role="tabpanel" aria-labelledby="pills-edit-tab">
            <?php $attributes = array('name' => 'update_task', 'id' => 'update_task', 'autocomplete' => 'off'); ?>
            <?php $hidden = array('token' => $segment_id); ?>
            <?php echo form_open('erp/tasks/update_task', $attributes, $hidden); ?>
            <div class="card-body">
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="task_name"><?php echo lang('Dashboard.xin_title'); ?> <span class="text-danger">*</span></label>
                    <input class="form-control" placeholder="<?php echo lang('Dashboard.xin_title'); ?>" name="task_name" type="text" value="<?= $task_data['task_name']; ?>">
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="start_date"><?php echo lang('Projects.xin_start_date'); ?> <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <input class="form-control date" placeholder="<?php echo lang('Projects.xin_start_date'); ?>" name="start_date" type="text" value="<?= $task_data['start_date']; ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="end_date"><?php echo lang('Projects.xin_end_date'); ?> <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <input class="form-control date" placeholder="<?php echo lang('Projects.xin_end_date'); ?>" name="end_date" type="text" value="<?= $task_data['end_date']; ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                    </div>
                  </div>
                </div>
                <input type="hidden" value="0" name="assigned_to[]" />
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="task_hour" class="control-label"><?php echo lang('Projects.xin_estimated_hour'); ?></label>
                    <div class="input-group">
                      <input class="form-control" placeholder="<?php echo lang('Projects.xin_estimated_hour'); ?>" name="task_hour" type="text" value="<?= $task_data['task_hour']; ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-8">
                  <div class="form-group" id="project_ajax">
                    <label for="project_ajax" class="control-label"><?php echo lang('Projects.xin_project'); ?> <span class="text-danger">*</span></label>
                    <select class="form-control" name="project_id" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_project'); ?>">
                      <option value=""></option>
                      <?php foreach ($projects as $iprojects) { ?>
                        <option value="<?= $iprojects['project_id'] ?>" <?php if ($iprojects['project_id'] == $task_data['project_id']): ?> selected="selected" <?php endif; ?>>
                          <?= $iprojects['title'] ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
                <?php $assigned_to = explode(',', $task_data['assigned_to']); ?>
                <?php $task_assignees = explode(',', $task_data['task_assignees']); ?>
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="employee">Assign <span class="text-danger">*</span></label>
                    <select multiple name="task_assignees[]" class="form-control" data-plugin="select_hrm" data-placeholder="Assign Member">
                      <option value=""></option>
                      <?php foreach ($staff_info as $staff) { ?>
                        <option value="<?= $staff['user_id'] ?>" <?php if (in_array($staff['user_id'], $task_assignees)): ?> selected="selected" <?php endif; ?>>
                          <?= $staff['first_name'] . ' ' . $staff['last_name'] ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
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
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="summary"><?php echo lang('Main.xin_summary'); ?> <span class="text-danger">*</span></label>
                    <textarea class="form-control" placeholder="<?php echo lang('Main.xin_summary'); ?>" name="summary" cols="30" rows="2"><?= $task_data['summary']; ?></textarea>
                  </div>
                </div>
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="description"><?php echo lang('Main.xin_description'); ?></label>
                    <textarea class="form-control editor" placeholder="<?php echo lang('Main.xin_description'); ?>" rows="5" name="description"><?= $task_data['description']; ?>
</textarea>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="submit" class="btn btn-primary">
                <?= lang('Projects.xin_update_task'); ?>
              </button>
            </div>
            <?= form_close(); ?>
          </div>
        <?php } ?>
        <?php if (in_array('task6', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <div class="tab-pane fade <?php if ($get_type == 'discussion'): ?>show active<?php endif; ?>" id="pills-discussion" role="tabpanel" aria-labelledby="pills-discussion-tab">
            <div class="card-body task-comment">
              <ul class="media-list p-0">
                <?php $tn = 0;
                foreach ($task_discussion as $_discussion) { ?>
                  <?php $time = Time::parse($_discussion['created_at']); ?>
                  <?php $disc_user = $UsersModel->where('user_id', $_discussion['employee_id'])->first(); ?>
                  <li class="media" id="discussion_option_id_<?= $_discussion['task_discussion_id']; ?>">
                    <div class="media-left mr-3"> <a href="#!"> <img class="img-fluid media-object img-radius comment-img" src="<?= staff_profile_photo($_discussion['employee_id']); ?>" alt=""> </a> </div>
                    <div class="media-body">
                      <h6 class="media-heading txt-primary">
                        <?= $disc_user['first_name'] . ' ' . $disc_user['last_name']; ?>
                        <span class="f-12 text-muted ml-1">
                          <?= time_ago($_discussion['created_at']); ?>
                        </span>
                      </h6>
                      <?= html_entity_decode($_discussion['discussion_text']); ?>
                      <div class="mt-2"><a href="#!" data-field="<?= $_discussion['task_discussion_id']; ?>" class="delete_discussion m-r-10 text-secondary"><i class="fas fa-trash-alt text-danger mr-2"></i>
                          <?= lang('Main.xin_delete'); ?>
                        </a></div>
                    </div>
                  </li>
                  <hr class="discussion_option_id_<?= $_discussion['task_discussion_id']; ?>">
                <?php } ?>
              </ul>
              <?php $attributes = array('name' => 'add_discussion', 'id' => 'add_discussion', 'autocomplete' => 'off'); ?>
              <?php $hidden = array('token' => $segment_id); ?>
              <?= form_open('erp/tasks/add_discussion', $attributes, $hidden); ?>
              <div class="input-group mb-3">
                <textarea class="form-control editor" name="description"><?= lang('Projects.xin_enter_discussion_msg'); ?>...</textarea>
              </div>
              <div class="card-footer text-right">
                <button type="submit" class="btn btn-primary">
                  <?= lang('Main.xin_add'); ?>
                </button>
              </div>
              <?= form_close(); ?>
            </div>
          </div>
        <?php } ?>
        <?php if (in_array('task8', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <div class="tab-pane fade <?php if ($get_type == 'notes'): ?>show active<?php endif; ?>" id="pills-notes" role="tabpanel" aria-labelledby="pills-notes-tab">
            <div class="card-body task-comment">
              <ul class="media-list p-0">
                <?php $tn = 0;
                foreach ($task_notes as $_note) { ?>
                  <?php $time = Time::parse($_note['created_at']); ?>
                  <?php $note_user = $UsersModel->where('user_id', $_note['employee_id'])->first(); ?>
                  <li class="media" id="note_option_id_<?= $_note['task_note_id']; ?>">
                    <div class="media-left mr-3"> <a href="#!"> <img class="img-fluid media-object img-radius comment-img" src="<?= staff_profile_photo($_note['employee_id']); ?>" alt=""> </a> </div>
                    <div class="media-body">
                      <h6 class="media-heading txt-primary">
                        <?= $note_user['first_name'] . ' ' . $note_user['last_name']; ?>
                        <span class="f-12 text-muted ml-1">
                          <?= time_ago($_note['created_at']); ?>
                        </span>
                      </h6>
                      <p>
                        <?= $_note['task_note']; ?>
                      </p>
                      <div class="m-t-10"> <span><a href="#!" data-field="<?= $_note['task_note_id']; ?>" class="delete_note m-r-10 text-secondary"><i class="fas fa-trash-alt text-danger mr-2"></i>
                            <?= lang('Main.xin_delete'); ?>
                          </a></span><span></span> </div>
                    </div>
                  </li>
                  <hr class="note_option_id_<?= $_note['task_note_id']; ?>">
                <?php } ?>
              </ul>
              <?php $attributes = array('name' => 'add_note', 'id' => 'add_note', 'autocomplete' => 'off'); ?>
              <?php $hidden = array('token' => $segment_id); ?>
              <?= form_open('erp/tasks/add_note', $attributes, $hidden); ?>
              <div class="input-group mb-3">
                <input type="text" name="description" class="form-control" placeholder="<?= lang('Projects.xin_post_a_note'); ?>...">
                <div class="input-group-append">
                  <button class="btn waves-effect waves-light btn-primary btn-icon" type="submit"><i class="fa fa-plus"></i></button>
                </div>
              </div>
              <?= form_close(); ?>
            </div>
          </div>
        <?php } ?>
        <?php if (in_array('task7', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <div class="tab-pane fade <?php if ($get_type == 'files'): ?>show active<?php endif; ?>" id="pills-files" role="tabpanel" aria-labelledby="pills-files-tab">
            <div class="card-body">
              <div class="list-group list-group-flush list-pills border-bottom">
                <?php foreach ($task_files as $_files) { ?>
                  <?php $file_user = $UsersModel->where('user_id', $_files['employee_id'])->first(); ?>
                  <div class="list-group-item list-group-item-action d-block py-3 file_option_id_<?= $_files['task_file_id']; ?>">
                    <div class="row" id="file_option_id_<?= $_files['task_file_id']; ?>">
                      <div class="col-auto pr-0"> <img src="<?= staff_profile_photo($_files['employee_id']); ?>" class="img-radius wid-40" alt=""> </div>
                      <div class="col"> <a href="#!">
                          <h6 class="mb-0">
                            <?= $_files['file_title']; ?>
                            <span class="f-12 text-muted ml-1">
                              <?= time_ago($_files['created_at']); ?>
                            </span>
                          </h6>
                        </a> <small class="mb-0 text-muted"> <?php echo lang('Main.xin_by'); ?>: <a href="#!" class="text-muted font-weight-bold text-h-primary">
                            <?= $file_user['first_name'] . ' ' . $file_user['last_name']; ?>
                          </a> </small>
                        <div class="row justify-content-between">
                          <div class="col-auto mt-2"> <a href="<?php echo site_url('download') ?>?type=task_files&filename=<?php echo uencode($_files['attachment_file']); ?>" class="text-secondary"><i class="fas fa-download m-r-5"></i> <?php echo lang('Main.xin_download'); ?></a> </div>
                          <div class="col-auto mt-2">
                            <ul class="list-inline mb-0">
                              <li class="list-inline-item"><a href="#!" data-field="<?= $_files['task_file_id']; ?>" class="delete_file text-body text-h-primary"><i class="fas fa-trash-alt text-danger mr-2"></i><span><?php echo lang('Main.xin_delete'); ?></span></a></li>
                            </ul>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php } ?>
              </div>
              <?php $attributes = array('name' => 'add_attachment', 'id' => 'add_attachment', 'autocomplete' => 'off'); ?>
              <?php $hidden = array('token' => $segment_id); ?>
              <?= form_open('erp/tasks/add_attachment', $attributes, $hidden); ?>
              <div class="bg-white">
                <div class="row mt-4">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="task_name"><?php echo lang('Dashboard.xin_title'); ?> <span class="text-danger">*</span></label>
                      <input class="form-control" placeholder="<?php echo lang('Dashboard.xin_title'); ?>" name="file_name" type="text" value="">
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <fieldset class="form-group">
                        <label for="logo"><?php echo lang('Main.xin_attachment'); ?> <span class="text-danger">*</span></label>
                        <input type="file" class="form-control-file" id="attachment_file" name="attachment_file">
                        <small>
                          <?= lang('Main.xin_company_file_type'); ?>
                        </small>
                      </fieldset>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="submit" class="btn btn-primary">
                <?= lang('Projects.xin_add_file'); ?>
              </button>
            </div>
            <?= form_close(); ?>
          </div>
        <?php } ?>
        <div class="tab-pane fade <?php if ($get_type == 'todo'): ?>show active<?php endif; ?>" id="pills-todo" role="tabpanel" aria-labelledby="pills-todo-tab">
          <div class="card-body">
            <?php
            // Setup team IDs dan staff map — harus di atas, dipakai di list dan modal
            $task_team_ids = array_values(array_filter(array_map('trim', explode(',', $task_data['assigned_to'] ?? ''))));
            $_UDM_todo = new \App\Models\UsersDetailsModel();
            $_staff_map = [];
            foreach ($staff_info as $sm) {
              $_ud2 = $_UDM_todo->where('user_id', $sm['user_id'])->first();
              $_photo = $_ud2['profile_photo'] ?? ($sm['profile_photo'] ?? '');
              $_staff_map[(string)$sm['user_id']] = array_merge($sm, ['photo' => $_photo]);
            }

            $total_todos     = count($project_todos);
            $completed_todos = count(array_filter($project_todos, fn($t) => $t['is_completed']));
            $remaining_todos = $total_todos - $completed_todos;
            $pct = $total_todos > 0 ? round(($completed_todos / $total_todos) * 100) : 0;
            $todos_done    = array_filter($project_todos, fn($t) => $t['is_completed']);
            $todos_pending = array_filter($project_todos, fn($t) => !$t['is_completed']);
            ?>

            <!-- Summary Cards -->
            <div class="row mb-3" style="margin:0 -6px;">
              <div class="col-4 px-2">
                <div class="card mb-0" style="border-radius:12px;border:none;background:linear-gradient(135deg,#6c5ce7,#a29bfe);color:#fff;box-shadow:0 4px 15px rgba(108,92,231,.3);">
                  <div class="card-body py-3 px-3">
                    <div class="d-flex align-items-center justify-content-between">
                      <div>
                        <div style="font-size:11px;opacity:.85;font-weight:600;letter-spacing:.5px;text-transform:uppercase;">Total Todo</div>
                        <div style="font-size:28px;font-weight:700;line-height:1.1;"><?= $total_todos ?></div>
                      </div>
                      <i class="feather icon-list" style="font-size:28px;opacity:.6;"></i>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-4 px-2">
                <div class="card mb-0" style="border-radius:12px;border:none;background:linear-gradient(135deg,#00b894,#55efc4);color:#fff;box-shadow:0 4px 15px rgba(0,184,148,.3);">
                  <div class="card-body py-3 px-3">
                    <div class="d-flex align-items-center justify-content-between">
                      <div>
                        <div style="font-size:11px;opacity:.85;font-weight:600;letter-spacing:.5px;text-transform:uppercase;">Selesai</div>
                        <div style="font-size:28px;font-weight:700;line-height:1.1;"><?= $completed_todos ?></div>
                      </div>
                      <i class="feather icon-check-circle" style="font-size:28px;opacity:.6;"></i>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-4 px-2">
                <div class="card mb-0" style="border-radius:12px;border:none;background:linear-gradient(135deg,#fd7906,#fdcb6e);color:#fff;box-shadow:0 4px 15px rgba(253,121,6,.3);">
                  <div class="card-body py-3 px-3">
                    <div class="d-flex align-items-center justify-content-between">
                      <div>
                        <div style="font-size:11px;opacity:.85;font-weight:600;letter-spacing:.5px;text-transform:uppercase;">Belum Selesai</div>
                        <div style="font-size:28px;font-weight:700;line-height:1.1;"><?= $remaining_todos ?></div>
                      </div>
                      <i class="feather icon-clock" style="font-size:28px;opacity:.6;"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="todo-list">
              <ul class="list-group list-group-flush" id="todo-items-list" style="gap:0;">
                <?php
                $ti = 1;
                foreach ($project_todos as $todo) {
                  $todo_assignee = null;
                  $_assigned_id  = (string)($todo['assigned_to'] ?? '');
                  if ($_assigned_id !== '') {
                    // Query langsung dari DB untuk pastikan dapat data
                    $_auser = $UsersModel->where('user_id', $_assigned_id)->first();
                    if ($_auser) {
                      $_adetail = (new \App\Models\UsersDetailsModel())->where('user_id', $_assigned_id)->first();
                      $_aphoto  = $_adetail['profile_photo'] ?? ($_auser['profile_photo'] ?? '');
                      $todo_assignee = array_merge($_auser, ['photo' => $_aphoto]);
                    }
                  }
                ?>
                  <li class="list-group-item px-0 py-2" id="todo_id_<?= $todo['project_todo_id']; ?>" style="border-bottom:1px solid #f1f5f9;">
                    <div class="d-flex align-items-start justify-content-between flex-wrap" style="row-gap:6px;">
                      <div class="d-flex align-items-start" style="gap:10px;flex:1 1 260px;min-width:0;">
                        <span style="font-size:12px;color:#94a3b8;font-weight:700;min-width:22px;padding-top:2px;"><?= $ti++; ?></span>
                        <div class="custom-control custom-checkbox mb-0" style="min-width:0;">
                          <input type="checkbox" class="custom-control-input toggle-todo"
                            id="todo_check_<?= $todo['project_todo_id']; ?>"
                            data-id="<?= $todo['project_todo_id']; ?>"
                            <?= $todo['is_completed'] ? 'checked' : ''; ?>>
                          <label class="custom-control-label mb-0"
                            for="todo_check_<?= $todo['project_todo_id']; ?>"
                            id="todo_text_label_<?= $todo['project_todo_id']; ?>"
                            style="cursor:pointer;<?= $todo['is_completed'] ? 'text-decoration:line-through;color:#94a3b8;' : 'color:#1e293b;'; ?>font-size:14px;line-height:1.4;display:block;white-space:normal;word-break:break-word;overflow-wrap:anywhere;">
                            <?= esc($todo['todo_text']); ?>
                          </label>
                        </div>
                      </div>
                      <div class="d-flex align-items-center" style="gap:8px;flex-shrink:0;padding-top:1px;">
                        <?php if ($todo_assignee):
                          $_aname  = trim($todo_assignee['first_name'].' '.$todo_assignee['last_name']);
                          $_aphoto = trim($todo_assignee['photo'] ?? '');
                          $_avatar_url = $_aphoto
                            ? site_url('uploads/users/thumb/'.$_aphoto)
                            : 'https://ui-avatars.com/api/?name='.urlencode($_aname).'&size=32&background=6c5ce7&color=fff&rounded=true';
                        ?>
                          <span style="display:inline-flex;align-items:center;gap:5px;background:#ede9fe;border-radius:20px;padding:3px 10px 3px 4px;font-size:11px;color:#5b21b6;font-weight:600;white-space:nowrap;" title="Dikerjakan oleh: <?= esc($_aname) ?>">
                            <img src="<?= $_avatar_url ?>"
                              onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=<?= urlencode($_aname) ?>&size=32&background=6c5ce7&color=fff&rounded=true'"
                              style="width:22px;height:22px;border-radius:50%;object-fit:cover;border:2px solid #c4b5fd;">
                            <?= esc($todo_assignee['first_name']) ?>
                          </span>
                        <?php endif; ?>
                        <small class="text-muted" style="font-size:11px;white-space:nowrap;">
                          <?= date('d M Y', strtotime($todo['created_at'])); ?>
                        </small>
                        <a href="#!" class="text-primary edit-todo"
                          data-id="<?= $todo['project_todo_id']; ?>"
                          data-text="<?= esc($todo['todo_text']); ?>"
                          data-assigned="<?= $todo['assigned_to'] ?? '' ?>"
                          title="Edit"><i class="fas fa-edit fa-sm"></i></a>
                        <a href="#!" class="text-danger delete-project-todo" data-id="<?= $todo['project_todo_id']; ?>" title="Hapus">
                          <i class="fas fa-trash-alt fa-sm"></i>
                        </a>
                      </div>
                    </div>
                  </li>
                <?php } ?>
              </ul>
              <hr>
              <div id="add-todo-form" class="mb-3">
              <div class="d-flex align-items-center" style="gap:8px;">
                <input type="text" id="add_todo_text"
                  style="flex:1;padding:8px 12px;border:1px solid #ced4da;border-radius:8px;font-size:13px;outline:none;"
                  placeholder="Tambah todo baru...">
                <select id="add_todo_assigned"
                  style="width:180px;padding:8px;border:1px solid #ced4da;border-radius:8px;font-size:12px;color:#475569;background:#fff;">
                  <option value="">👤 Assign ke...</option>
                  <?php
                  // Hanya tampilkan assign member (task_assignees), bukan semua staff
                  $assign_member_ids = array_filter(array_map('trim', explode(',', $task_data['task_assignees'] ?? '')));
                  if (empty($assign_member_ids)) {
                    // Fallback ke task_team_ids kalau task_assignees kosong
                    $assign_member_ids = $task_team_ids;
                  }
                  foreach ($staff_info as $sm):
                    if (!in_array((string)$sm['user_id'], $assign_member_ids)) continue;
                  ?>
                    <option value="<?= $sm['user_id'] ?>">
                      <?= esc(trim($sm['first_name'] . ' ' . $sm['last_name'])) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <button id="btn-add-todo" class="btn btn-primary btn-sm" style="border-radius:8px;padding:8px 14px;">
                  <i class="fa fa-plus"></i>
                </button>
                <button type="button" class="btn btn-warning btn-sm" id="btn-bulk-open"
                  style="border-radius:8px;padding:8px 10px;" title="Bulk insert">
                  <i class="feather icon-copy"></i>
                </button>
              </div>
              </div>

              <!-- Bulk Insert Panel -->
              <div id="bulk-panel" style="display:none;background:#f8fafc;border:1.5px solid #e2e8f0;border-radius:10px;padding:16px;margin-top:8px">
                <div style="font-size:12px;font-weight:700;color:#6366f1;text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px">
                  <i class="feather icon-copy mr-1"></i> Bulk Insert Todo
                </div>
                <div class="row align-items-end" style="gap:0">
                  <div class="col-md-6 pr-1">
                    <label style="font-size:11px;color:#64748b;font-weight:600;margin-bottom:4px">Teks Todo</label>
                    <input type="text" id="bulk-text" class="form-control form-control-sm" placeholder="Contoh: Produk ___" style="border-color:#e2e8f0;border-radius:7px">
                  </div>
                  <div class="col-md-3 px-1">
                    <label style="font-size:11px;color:#64748b;font-weight:600;margin-bottom:4px">Jumlah (maks 100)</label>
                    <input type="number" id="bulk-count" class="form-control form-control-sm" value="10" min="1" max="100" style="border-color:#e2e8f0;border-radius:7px">
                  </div>
                  <div class="col-md-3 pl-1 d-flex" style="gap:6px">
                    <button type="button" id="btn-bulk-submit" class="btn btn-sm btn-success flex-fill" style="border-radius:7px;font-weight:700">
                      <i class="feather icon-zap mr-1"></i> Insert
                    </button>
                    <button type="button" id="btn-bulk-cancel" class="btn btn-sm btn-light" style="border-radius:7px">
                      <i class="feather icon-x"></i>
                    </button>
                  </div>
                </div>
                <div id="bulk-progress" style="display:none;margin-top:10px">
                  <div class="progress" style="height:8px;border-radius:4px">
                    <div id="bulk-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width:0%"></div>
                  </div>
                  <div id="bulk-status" style="font-size:11px;color:#64748b;margin-top:4px;text-align:center">Memproses...</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Edit Todo Modal -->
<div class="modal fade" id="editTodoModal" tabindex="-1" role="dialog" aria-labelledby="editTodoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="editTodoModalLabel" style="font-weight: 700; color: #333;">
                    <i class="fas fa-edit mr-2" style="color: #6c5ce7;"></i>Edit Todo
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="outline: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?php $attributes = array('name' => 'edit_project_todo', 'id' => 'edit_project_todo', 'autocomplete' => 'off'); ?>
            <?= form_open('erp/tasks/edit_project_todo', $attributes); ?>
            <input type="hidden" name="todo_id" id="edit_todo_id">
            <div class="modal-body pt-3">
                <div class="form-group">
                    <label class="text-muted mb-2" style="font-size:13px;font-weight:600;">Deskripsi</label>
                    <textarea class="form-control" name="todo_text" id="edit_todo_text" rows="4" style="border-radius:8px;resize:none;"></textarea>
                </div>
                <div class="form-group">
                    <label class="text-muted mb-2" style="font-size:13px;font-weight:600;">Assign ke</label>
                    <select name="todo_assigned_to" id="edit_todo_assigned" style="display:none;">
                      <option value="">-- Tidak di-assign --</option>
                      <?php foreach ($staff_info as $sm):
                        if (!in_array((string)$sm['user_id'], $assign_member_ids ?? $task_team_ids ?? [])) continue;
                        $_ud3 = (new \App\Models\UsersDetailsModel())->where('user_id', $sm['user_id'])->first();
                        $_ph3 = $_ud3['profile_photo'] ?? ($sm['profile_photo'] ?? '');
                        $_av3 = $_ph3 ? site_url('uploads/users/thumb/'.$_ph3) : 'https://ui-avatars.com/api/?name='.urlencode(trim($sm['first_name'].' '.$sm['last_name'])).'&size=32&background=6c5ce7&color=fff&rounded=true';
                      ?>
                        <option value="<?= $sm['user_id'] ?>" data-avatar="<?= $_av3 ?>">
                          <?= esc(trim($sm['first_name'].' '.$sm['last_name'])) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <!-- Custom assign picker -->
                    <div id="assign-picker" style="display:flex;flex-wrap:wrap;gap:8px;padding:8px;border:1px solid #ced4da;border-radius:10px;background:#f8f9fa;min-height:48px;">
                      <div class="assign-option" data-value="" style="display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:20px;cursor:pointer;background:#fff;border:2px solid #dee2e6;font-size:12px;transition:all .2s;">
                        <i class="feather icon-user-x" style="font-size:13px;color:#94a3b8;"></i>
                        <span style="color:#94a3b8;">Tidak di-assign</span>
                      </div>
                      <?php foreach ($staff_info as $sm):
                        if (!in_array((string)$sm['user_id'], $assign_member_ids ?? $task_team_ids ?? [])) continue;
                        $_ud4 = (new \App\Models\UsersDetailsModel())->where('user_id', $sm['user_id'])->first();
                        $_ph4 = $_ud4['profile_photo'] ?? ($sm['profile_photo'] ?? '');
                        $_nm4 = trim($sm['first_name'].' '.$sm['last_name']);
                        $_av4 = $_ph4 ? site_url('uploads/users/thumb/'.$_ph4) : 'https://ui-avatars.com/api/?name='.urlencode($_nm4).'&size=32&background=6c5ce7&color=fff&rounded=true';
                      ?>
                      <div class="assign-option" data-value="<?= $sm['user_id'] ?>" style="display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:20px;cursor:pointer;background:#fff;border:2px solid #dee2e6;font-size:12px;transition:all .2s;">
                        <img src="<?= $_av4 ?>" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($_nm4) ?>&size=32&background=6c5ce7&color=fff&rounded=true'" style="width:24px;height:24px;border-radius:50%;object-fit:cover;">
                        <span><?= esc($sm['first_name']) ?></span>
                      </div>
                      <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light px-4" data-dismiss="modal" style="border-radius: 8px; font-weight: 600; color: #666;">Batal</button>
                <button type="submit" class="btn btn-primary px-4" style="background-color: #6c5ce7; border-color: #6c5ce7; border-radius: 8px; font-weight: 600; box-shadow: 0 4px 12px rgba(108, 92, 231, 0.3);">
                    <i class="fas fa-save mr-2"></i>Simpan
                </button>
            </div>
            <?= form_close(); ?>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function(){
    // Assign picker click handler
    $(document).on('click', '.assign-option', function() {
      var val = $(this).data('value');
      // Update hidden select
      $('#edit_todo_assigned').val(val);
      // Update UI
      $('.assign-option').css({'border-color':'#dee2e6','background':'#fff'})
        .find('span').css('color','');
      $(this).css({'border-color':'#6c5ce7','background':'#ede9fe'});
    });

    // Handle Edit Todo Click
    $(document).on('click', '.edit-todo', function(e) {
        e.preventDefault();
        var id       = $(this).data('id');
        var text     = $(this).data('text');
        var assigned = String($(this).data('assigned') || '');
        $('#edit_todo_id').val(id);
        $('#edit_todo_text').val(text);
        // Simpan assigned ke modal sebagai data attribute
        $('#editTodoModal').data('assigned', assigned);
        $('#editTodoModal').modal('show');
    });

    // Set value setelah modal benar-benar terbuka
    $('#editTodoModal').on('shown.bs.modal', function() {
        var assigned = String($(this).data('assigned') || '');
        var $sel = $('#edit_todo_assigned');
        if ($sel.hasClass('select2-hidden-accessible')) {
            $sel.select2('destroy');
        }
        $sel.val(assigned);
        // Highlight assign picker
        $('.assign-option').css({'border-color':'#dee2e6','background':'#fff'});
        $('.assign-option[data-value="'+assigned+'"]').css({'border-color':'#6c5ce7','background':'#ede9fe'});
    });

    // Submit Edit Todo via AJAX
    $("#edit_project_todo").submit(function(e){
        e.preventDefault();
        var action      = $(this).attr('name');
        var assignedVal = $('#edit_todo_assigned').val() || '';
        var serialized  = $(this).serialize()
                        + '&is_ajax=1&type=edit_record&form=' + action
                        + '&todo_assigned_to=' + encodeURIComponent(assignedVal);
        $.ajax({
            type: "POST",
            url: e.target.action,
            data: serialized,
            cache: false,
            success: function (res) {
                if (res.error != '') {
                    toastr.error(res.error);
                } else {
                    toastr.success(res.result);
                    $('#editTodoModal').modal('hide');
                    setTimeout(function(){ window.location.href = window.location.pathname + "?type=todo"; }, 800);
                }
            }
        });
    });


    // ── ADD TODO via AJAX ──────────────────────────────────────────────────
    var csrfName = '<?= csrf_token() ?>';
    var csrfHash = '<?= csrf_hash() ?>';
    var projectToken = '<?= uencode($task_data['project_id']) ?>';
    var taskToken    = '<?= $segment_id ?>';

    $('#btn-add-todo').on('click', function() {
        var todoText   = $.trim($('#add_todo_text').val());
        var assignedTo = $('#add_todo_assigned').val() || '';
        if (!todoText) { toastr.warning('Isi teks todo dulu!'); $('#add_todo_text').focus(); return; }

        var postData = {
            todo_text       : todoText,
            todo_assigned_to: assignedTo,
            token           : projectToken,
            task_token      : taskToken,
            type            : 'add_record',
            is_ajax         : 1
        };
        postData[csrfName] = csrfHash;

        $.ajax({
            url  : '<?= site_url("erp/tasks/add_project_todo") ?>',
            type : 'POST',
            data : postData,
            success: function(res) {
                if (res.csrf_hash) csrfHash = res.csrf_hash;
                if (res.error) {
                    toastr.error(res.error);
                } else {
                    toastr.success('Todo berhasil ditambahkan!');
                    $('#add_todo_text').val('');
                    $('#add_todo_assigned').val('');
                    setTimeout(function(){ window.location.href = window.location.pathname + "?type=todo"; }, 800);
                }
            },
            error: function() { toastr.error('Gagal menambahkan todo.'); }
        });
    });

    // Enter key on todo text input
    $('#add_todo_text').on('keypress', function(e) {
        if (e.which === 13) { e.preventDefault(); $('#btn-add-todo').click(); }
    });

    $('#btn-bulk-open').on('click', function(){
        $('#bulk-panel').slideToggle(200);
        $('#bulk-text').focus();
    });
    $('#btn-bulk-cancel').on('click', function(){
        $('#bulk-panel').slideUp(200);
    });

    $('#btn-bulk-submit').on('click', function(){
        var text  = $.trim($('#bulk-text').val());
        var count = parseInt($('#bulk-count').val()) || 1;

        if (!text) { toastr.warning('Isi teks todo dulu!'); $('#bulk-text').focus(); return; }
        if (count < 1 || count > 100) { toastr.warning('Jumlah harus antara 1–100'); return; }

        if (!confirm('Insert "' + text + '" sebanyak ' + count + 'x?')) return;

        $('#btn-bulk-submit').prop('disabled', true).html('<i class="feather icon-loader"></i>');
        $('#bulk-progress').show();
        $('#bulk-progress-bar').css('width', '0%');
        $('#bulk-status').text('Memulai...');

        var done = 0;

        function insertOne() {
            if (done >= count) {
                // Semua selesai
                $('#bulk-progress-bar').css('width','100%');
                $('#bulk-status').text('Selesai! ' + done + ' todo berhasil ditambahkan.');
                $('#btn-bulk-submit').prop('disabled', false).html('<i class="feather icon-zap mr-1"></i> Insert');
                toastr.success(done + ' todo berhasil ditambahkan!');
                setTimeout(function(){ window.location.href = window.location.pathname + "?type=todo"; }, 800);
                return;
            }

            var postData = {
                todo_text  : text,
                token      : projectToken,
                task_token : taskToken,
                type       : 'add_record',
                is_ajax    : 1
            };
            postData[csrfName] = csrfHash;

            $.ajax({
                url  : '<?= site_url("erp/tasks/add_project_todo") ?>',
                type : 'POST',
                data : postData,
                success: function(res) {
                    if (res.csrf_hash) csrfHash = res.csrf_hash;
                    done++;
                    var pct = Math.round((done / count) * 100);
                    $('#bulk-progress-bar').css('width', pct + '%');
                    $('#bulk-status').text(done + ' / ' + count + ' selesai...');
                    
                    // Jeda sedikit agar tidak membebani server
                    setTimeout(insertOne, 100);
                },
                error: function() {
                    toastr.error('Berhenti di index ke-' + (done+1) + '. Coba lagi nanti.');
                    $('#btn-bulk-submit').prop('disabled', false).html('<i class="feather icon-zap mr-1"></i> Insert');
                }
            });
        }

        insertOne();
    });
});
</script>