<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\TasksModel;
use App\Models\ProjectssModel;
use App\Models\UsersDetailsModel;
use App\Models\DepartmentModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$LanguageModel = new LanguageModel();
$ProjectssModel = new ProjectssModel();
$TasksModel = new TasksModel();
$UsersDetailsModel = new UsersDetailsModel();
$DepartmentModel = new DepartmentModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');
$xin_system = $SystemModel->where('setting_id', 1)->first();
$locale = service('request')->getLocale();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$get_animate = '';
if ($user_info['user_type'] == 'company') {
  $cid = $user_info['user_id'];
} else {
  $cid = $user_info['company_id'];
}
$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
$department_id = $user_detail['department_id'] ?? 0;
$get_animate = '';

$all_projects = $ProjectssModel->where('company_id', $cid)->orderBy('project_id', 'DESC')->findAll();

if ($user_info['user_type'] == 'company') {
  $projects = $all_projects;
  $total_tasks = $TasksModel->where('company_id', $cid)->countAllResults();
  $not_started = $TasksModel->where('company_id', $cid)->where('task_status', 0)->countAllResults();
  $in_progress = $TasksModel->where('company_id', $cid)->where('task_status', 1)->countAllResults();
  $completed = $TasksModel->where('company_id', $cid)->where('task_status', 2)->countAllResults();
  $cancelled = $TasksModel->where('company_id', $cid)->where('task_status', 3)->countAllResults();
  $hold = $TasksModel->where('company_id', $cid)->where('task_status', 4)->countAllResults();
  $departments = $DepartmentModel->where('company_id', $cid)->orderBy('department_id', 'ASC')->findAll();
} else {
  $departments = [];
  if ($department_id != 0) {
    $department = $DepartmentModel->where('department_id', $department_id)->first();
    if ($department) {
      $departments[] = $department;
    }
  }
  // Ambil detail user dan departemennya
  $user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();

  // Cek apakah user memiliki akses task9
  $has_task9_access = in_array('task9', staff_role_resource());

  // Jika punya akses task9 → ambil semua user di departemennya
  // Jika tidak → hanya ambil ID user itu sendiri
  if ($has_task9_access && $department_id != 0) {
    $dept_users_details = $UsersDetailsModel->where('department_id', $department_id)->findAll();
    $staff_user_ids = array_column($dept_users_details, 'user_id');
  } else {
    $staff_user_ids = [$user_info['user_id']];
  }

  // Inisialisasi count
  $total_projects = 0;
  $not_started = 0;
  $in_progress = 0;
  $completed = 0;
  $cancelled = 0;
  $hold = 0;

  // Ambil semua task
  $all_tasks = $TasksModel->findAll();

  foreach ($all_tasks as $task) {
    if (empty($task['assigned_to'])) {
      continue;
    }

    $assigned_ids = array_map('trim', explode(',', $task['assigned_to']));

    if (array_intersect($assigned_ids, $staff_user_ids)) {
      $total_projects++;
      switch ((string)$task['task_status']) {
        case '0':
          $not_started++;
          break;
        case '1':
          $in_progress++;
          break;
        case '2':
          $completed++;
          break;
        case '3':
          $cancelled++;
          break;
        case '4':
          $hold++;
          break;
      }
    }
  }

  // 🔍 Filter proyek
  $project_user_ids = $staff_user_ids;

  $projects = [];
  // FIXED: Removed Double 'S' below
  $ProjectssModel = new ProjectssModel();
  $all_projects = $ProjectssModel->where('company_id', $user_info['company_id'])->orderBy('project_id', 'DESC')->findAll();

  foreach ($all_projects as $proj) {
    $assigned_ids = array_map('trim', explode(',', $proj['assigned_to']));
    if (array_intersect($assigned_ids, $project_user_ids)) {
      $projects[] = $proj;
    }
  }
}

if ($user_info['user_type'] != 'company') {
  $staff_info = $UsersModel
    ->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_erp_users.user_id')
    ->where('ci_erp_users_details.department_id', $department_id)
    ->findAll();
} else {
  $staff_info = $UsersModel->where('user_type', 'staff')->findAll();
}
$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
$department = $DepartmentModel->where('department_id', $department_id)->first();

?>


<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if (in_array('task1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <li class="nav-item active"> <a href="<?= site_url('erp/tasks-grid'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-edit"></span>
          <?= lang('Dashboard.left_tasks'); ?>
          <div class="text-muted small">
            <?= lang('Main.xin_add'); ?>
            <?= lang('Dashboard.left_tasks'); ?>
          </div>
        </a> </li>
    <?php } ?>
    <?php if (in_array('tasks_calendar', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <li class="nav-item clickable"> <a href="<?= site_url('erp/tasks-calendar'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
          <?= lang('Dashboard.xin_acc_calendar'); ?>
          <div class="text-muted small">
            <?= lang('Dashboard.xin_tasks_calendar'); ?>
          </div>
        </a> </li>
    <?php } ?>
    <?php if (in_array('tasks_sboard', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <li class="nav-item clickable"> <a href="<?= site_url('erp/tasks-scrum-board'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-tasks"></span>
          <?= lang('Dashboard.xin_projects_scrm_board'); ?>
          <div class="text-muted small">
            <?= lang('Main.xin_view'); ?>
            <?= lang('Dashboard.xin_tasks_sboard'); ?>
          </div>
        </a> </li>
    <?php } ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<style>
  .dept-pill {
    background: #f4f7fa;
    color: #6c757d;
    border: 1px solid #dfe5ef;
    transition: all 0.2s ease;
    cursor: pointer;
  }

  .dept-pill:hover {
    background: #e9ecef;
    color: #4680ff;
  }

  .active-pill {
    background: #4680ff !important;
    color: #fff !important;
    border-color: #4680ff !important;
    box-shadow: 0 2px 6px rgba(70, 128, 255, 0.3);
  }

  .stat-updating {
    opacity: 0.5;
    transition: opacity 0.2s ease;
  }

  @media (max-width: 767px) {
    .filter-bar .navbar {
      flex-direction: column;
      align-items: flex-start !important;
    }

    .filter-bar .nav {
      margin-bottom: 15px;
    }
  }
</style>

<div class="row">
  <div class="col-xl-3 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-success border-feed"> <i class="fas fa-user-tie f-40"></i> </div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10" id="stat-completed">
                <?= $completed; ?>
              </h2>
              <p class="text-muted m-0">
                <?= lang('Main.xin_total'); ?>
                <span class="text-success f-w-400">
                  <?= lang('Projects.xin_completed'); ?>
                </span>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-primary border-feed"> <i class="fas fa-wallet f-40"></i> </div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10" id="stat-in-progress">
                <?= $in_progress; ?>
              </h2>
              <p class="text-muted m-0">
                <?= lang('Main.xin_total'); ?>
                <span class="text-primary f-w-400">
                  <?= lang('Projects.xin_in_progress'); ?>
                </span>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-info border-feed"> <i class="fas fa-sitemap f-40"></i> </div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10" id="stat-not-started">
                <?= $not_started; ?>
              </h2>
              <p class="text-muted m-0">
                <?= lang('Main.xin_total'); ?>
                <span class="text-info f-w-400">
                  <?= lang('Projects.xin_not_started'); ?>
                </span>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-danger border-feed"> <i class="fas fa-users f-40"></i> </div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10" id="stat-hold">
                <?= $hold; ?>
              </h2>
              <p class="text-muted m-0">
                <?= lang('Main.xin_total'); ?>
                <span class="text-danger f-w-400">
                  <?= lang('Projects.xin_project_hold'); ?>
                </span>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<div class="row">
  <div class="col-xl-12 col-lg-12 filter-bar">
    <nav class="navbar m-b-30 p-10 d-block">
      <div class="d-flex align-items-center justify-content-between w-100 mb-2 flex-wrap">
        <ul class="nav align-items-center flex-wrap" style="gap:8px;">
          <li class="nav-item">
            <span class="text-muted mr-1" style="font-size:13px;">Filter:</span>
          </li>

          <?php if ($user_info['user_type'] == 'company'): ?>
            <li class="nav-item">
              <button type="button" class="btn btn-sm dept-pill active-pill" data-dept-id="" style="border-radius:20px; padding:4px 14px; font-size:13px;">
                <i class="feather icon-layers mr-1"></i> Semua
              </button>
            </li>
            <?php foreach (array_slice($departments, 0, 5) as $d): ?>
              <li class="nav-item">
                <button type="button" class="btn btn-sm dept-pill" data-dept-id="<?= $d['department_id'] ?>" style="border-radius:20px; padding:4px 14px; font-size:13px;">
                  <?= $d['department_name'] ?>
                </button>
              </li>
            <?php endforeach; ?>
            <?php if (count($departments) > 5): ?>
              <li class="nav-item ml-1">
                <select id="filter-department-select" class="form-control form-control-sm" style="min-width:160px; border-radius:20px;">
                  <option value="">— Lainnya —</option>
                  <?php foreach (array_slice($departments, 5) as $d): ?>
                    <option value="<?= $d['department_id'] ?>"><?= $d['department_name'] ?></option>
                  <?php endforeach; ?>
                </select>
              </li>
            <?php endif; ?>
            <input type="hidden" id="filter-department" value="">

          <?php else: ?>
            <?php
            $staff_detail_nav = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
            $staff_dept_id    = $staff_detail_nav['department_id'] ?? 0;
            $staff_dept_row   = $DepartmentModel->find($staff_dept_id);
            $staff_dept_name  = $staff_dept_row ? $staff_dept_row['department_name'] : '-';
            ?>
            <li class="nav-item">
              <span class="badge" style="background:#4680ff; color:#fff; border-radius:20px; padding:6px 14px; font-size:13px; font-weight:500;">
                <i class="feather icon-briefcase mr-1"></i> <?= $staff_dept_name ?>
              </span>
            </li>
            <input type="hidden" id="filter-department" value="<?= $staff_dept_id ?>">
          <?php endif; ?>
        </ul>

        <div class="nav-item nav-grid f-view"> 
          <span class="m-r-15"><?= lang('Projects.xin_view_mode'); ?>:</span> 
          <a href="<?= site_url() . 'erp/tasks-list'; ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_list_view'); ?>"> <i class="fas fa-list-ul"></i> </a> 
          <a href="<?= site_url() . 'erp/tasks-grid'; ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_grid_view'); ?>"> <i class="fas fa-th-large"></i> </a>
          <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
            <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
              <?= lang('Main.xin_add_new'); ?> Task
            </a>
          <?php } ?>
        </div>
      </div>

      <div class="pt-2 border-top w-100">
        <ul class="nav align-items-center">
          <li class="nav-item d-flex align-items-center">
            <span class="text-muted mr-2" style="font-size:13px;">Proyek:</span>
            <select id="filter-project-select" class="form-control form-control-sm select2" style="width: 350px;">
              <option value="">Semua Proyek</option>
              <?php foreach ($projects as $p): ?>
                <option value="<?= $p['project_id'] ?>" data-dept-id="<?= $p['department_id'] ?>"><?= $p['title'] ?></option>
              <?php endforeach; ?>
            </select>
          </li>
        </ul>
      </div>
    </nav>
  </div>
</div>
<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <div id="add_form" class="collapse add-form <?= $get_animate; ?>" data-parent="#accordion" style="">
        <div class="card mb-2">
          <div id="accordion">
            <div class="card-header">
              <h5>
                <?= lang('Main.xin_add_new'); ?>
                <?= lang('Projects.xin_task'); ?>
              </h5>
              <div class="card-header-right"> <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i>
                  <?= lang('Main.xin_hide'); ?>
                </a> </div>
            </div>
            <?php $attributes = array('name' => 'add_task', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
            <?php $hidden = array('user_id' => 0); ?>
            <?php echo form_open('erp/tasks/add_task', $attributes, $hidden); ?>
            <div class="card-body">
              <div class="row">
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="task_name"><?php echo lang('Dashboard.xin_title'); ?> <span class="text-danger">*</span></label>
                    <input class="form-control" placeholder="<?php echo lang('Dashboard.xin_title'); ?>" name="task_name" type="text" value="">
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="start_date"><?php echo lang('Projects.xin_start_date'); ?> <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <input class="form-control date" placeholder="<?php echo lang('Projects.xin_start_date'); ?>" name="start_date" type="text" value="">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-3">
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
                      <?php foreach ($all_projects as $iprojects) { ?>
                        <option value="<?= $iprojects['project_id'] ?>">
                          <?= $iprojects['title'] ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                </div>

                <div class="col-md-6">
                  <div class="form-group">
                    <label for="summary"><?php echo lang('Main.xin_summary'); ?> <span class="text-danger">*</span></label>
                    <textarea class="form-control" placeholder="<?php echo lang('Main.xin_summary'); ?>" name="summary" cols="30" rows="1" id="summary"></textarea>
                  </div>
                </div>

                <div class="col-md-12">
                  <div class="form-group" id="list_task_employee_ajax">
                    <label for="employee"><?php echo lang('Projects.xin_project_users'); ?></label>
                    <div class="mb-2">
                      <button type="button" id="listTaskSelectAllUsers" class="btn btn-primary btn-sm">Select All</button>
                    </div>
                    <select multiple name="assigned_to[]" id="list_task_team_select" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_project_users'); ?>">
                      <?php foreach ($staff_info as $staff) { ?>
                        <option value="<?= $staff['user_id'] ?>">
                          <?= $staff['first_name'] . ' ' . $staff['last_name'] ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="employee">Assign <span class="text-danger">*</span></label>
                    <select multiple name="task_assignees[]" id="list_task_assignees_select" class="form-control" data-plugin="select_hrm" data-placeholder="Assign Member">
                      <?php foreach ($staff_info as $staff) { ?>
                        <option value="<?= $staff['user_id'] ?>">
                          <?= $staff['first_name'] . ' ' . $staff['last_name'] ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
                <script type="text/javascript">
                  $(document).ready(function() {
                    var $teamSelect = $('#list_task_team_select');
                    var $assignSelect = $('#list_task_assignees_select');
                    
                    var assignOptions = [];
                    var $originalAssign = $assignSelect.clone();
                    $originalAssign.find('option').each(function() {
                      var val = $(this).val();
                      if (val) {
                        assignOptions.push({
                          value: val.toString(),
                          text: $(this).text()
                        });
                      }
                    });

                    function updateAssignOptions() {
                      var selectedTeam = $teamSelect.val() || [];
                      if (!Array.isArray(selectedTeam)) {
                        selectedTeam = [selectedTeam];
                      }
                      selectedTeam = selectedTeam.map(function(v) { return v.toString(); });
                      
                      var currentAssignValues = $assignSelect.val() || [];
                      if (!Array.isArray(currentAssignValues)) {
                        currentAssignValues = [currentAssignValues];
                      }
                      currentAssignValues = currentAssignValues.map(function(v) { return v.toString(); });
                      
                      $assignSelect.empty();
                      
                      $.each(assignOptions, function(i, opt) {
                        if (selectedTeam.indexOf(opt.value) !== -1) {
                          var isSelected = (currentAssignValues.indexOf(opt.value) !== -1);
                          var newOption = new Option(opt.text, opt.value, isSelected, isSelected);
                          $assignSelect.append(newOption);
                        }
                      });
                      
                      $assignSelect.trigger('change');
                    }

                    $teamSelect.on('change select2:select select2:unselect', function() {
                      updateAssignOptions();
                    });

                    $(document).off('click', '#listTaskSelectAllUsers').on('click', '#listTaskSelectAllUsers', function() {
                      var allValues = [];
                      $teamSelect.find('option').each(function() {
                        if ($(this).val() !== "") {
                          allValues.push($(this).val());
                        }
                      });
                      $teamSelect.val(allValues).trigger('change');
                    });

                    setTimeout(function() {
                      updateAssignOptions();
                    }, 1000);
                  });
                </script>

                <div class="col-md-12">
                  <div class="form-group">
                    <label for="description"><?php echo lang('Projects.xin_description'); ?></label>
                    <textarea class="form-control editor" placeholder="<?php echo lang('Projects.xin_description'); ?>" name="description" id="description"></textarea>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="false">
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
    <div class="card user-profile-list">
      <div class="card-header">
        <h5>
          <?= lang('Main.xin_list_all'); ?>
          <?= lang('Projects.xin_tasks'); ?>
        </h5>
        <div class="card-header-right"> <a href="<?= site_url() . 'erp/tasks-grid'; ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_grid_view'); ?>"> <i class="fas fa-th-large"></i> </a>
          <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
            <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
              <?= lang('Main.xin_add_new'); ?>
            </a>
          <?php } ?>
        </div>
      </div>
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-striped table-bordered" id="xin_table">
            <thead>
              <tr>
                <th><?php echo lang('Dashboard.xin_title'); ?></th>
                <th>Assign Member</th>
                <th><i class="fa fa-user"></i> <?php echo lang('Projects.xin_project_users'); ?></th>
                <th><i class="fa fa-calendar"></i> <?php echo lang('Projects.xin_start_date'); ?></th>
                <th><i class="fa fa-calendar"></i> Sisa Hari</th>
                <th><?php echo lang('Projects.xin_status'); ?></th>
                <th><?php echo lang('Projects.dashboard_xin_progress'); ?></th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<style>
  .team-grid {
    display: inline-flex;
    align-items: center;
    flex-wrap: nowrap;
    gap: 3px;
  }

  .team-grid-avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    border: 2px solid #fff;
    object-fit: cover;
    box-shadow: 0 1px 3px rgba(0, 0, 0, .2);
    flex-shrink: 0;
  }

  .team-hidden {
    display: none;
    gap: 3px;
    align-items: center;
    flex-wrap: nowrap;
  }

  .team-hidden.open {
    display: inline-flex;
  }

  .team-toggle-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #e0e0e0;
    color: #555;
    font-size: 10px;
    font-weight: 600;
    cursor: pointer;
    flex-shrink: 0;
    user-select: none;
    transition: background .2s;
  }

  .team-toggle-btn:hover {
    background: #bdbdbd;
  }

  #xin_table td:nth-child(2) {
    overflow: visible !important;
    white-space: nowrap;
    vertical-align: middle;
  }
</style>
<script>
  function toggleTeam(id, btn) {
    var el = document.getElementById(id);
    if (!el) return;
    if (el.classList.contains('open')) {
      el.classList.remove('open');
      btn.textContent = btn.dataset.count;
    } else {
      el.classList.add('open');
      btn.textContent = '−';
    }
  }

  $(document).ready(function() {
    // Backup all project options for cascading
    var all_project_options = $('#filter-project-select').find('option').clone();

    // Initialize project select2 with search
    $('#filter-project-select').select2({
      placeholder: "Semua Proyek",
      allowClear: true,
      minimumResultsForSearch: 0 // Always show search box
    });

    // Dept Pill Click
    $(document).on('click', '.dept-pill', function() {
      var deptId = $(this).data('dept-id');
      $('.dept-pill').removeClass('active-pill');
      $(this).addClass('active-pill');
      $('#filter-department').val(deptId);
      $('#filter-department-select').val('');
      filter_projects_by_dept(deptId);
      reload_task_data();
    });

    // Dept Select Change
    $('#filter-department-select').on('change', function() {
      var deptId = $(this).val();
      $('.dept-pill').removeClass('active-pill');
      if (deptId === "") {
        $('.dept-pill[data-dept-id=""]').addClass('active-pill');
      }
      $('#filter-department').val(deptId);
      filter_projects_by_dept(deptId);
      reload_task_data();
    });

    function filter_projects_by_dept(deptId) {
      var projectSelect = $('#filter-project-select');
      var currentVal = projectSelect.val();
      
      projectSelect.empty();
      all_project_options.each(function() {
        var optionDeptId = $(this).data('dept-id');
        if (deptId === "" || optionDeptId == deptId || $(this).val() === "") {
          projectSelect.append($(this).clone());
        }
      });

      // Restore value if it still exists in the filtered list
      if (projectSelect.find('option[value="' + currentVal + '"]').length > 0) {
        projectSelect.val(currentVal);
      } else {
        projectSelect.val('');
      }
      
      projectSelect.select2({
        minimumResultsForSearch: 0
      }); // Refresh select2
    }

    // Project Select Change
    $('#filter-project-select').on('change', function() {
      reload_task_data();
    });

    function reload_task_data() {
      var deptId = $('#filter-department').val();
      var projectId = $('#filter-project-select').val();
      var xin_table = $('#xin_table').DataTable();

      // Reload DataTable
      xin_table.ajax.url(main_url + "tasks/tasks_list?department_filter=" + deptId + "&project_filter=" + projectId).load();

      // Update Stats
      $.ajax({
        url: main_url + "tasks/tasks_stats",
        type: "GET",
        data: {
          department_filter: deptId,
          project_filter: projectId
        },
        success: function(res) {
          $('#stat-not-started').text(res.not_started);
          $('#stat-in-progress').text(res.in_progress);
          $('#stat-completed').text(res.completed);
          $('#stat-hold').text(res.hold);
        }
      });
    }
  });
</script>