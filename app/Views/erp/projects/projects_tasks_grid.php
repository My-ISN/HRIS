<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\TasksModel;
use App\Models\ProjectssModel;
use App\Models\UsersDetailsModel;
use App\Models\DepartmentModel;

// Load Helpers
helper(['url', 'file', 'form', 'main', 'erp']);

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$LanguageModel = new LanguageModel();
$TasksModel = new TasksModel();
$ProjectssModel = new ProjectssModel();
$UsersDetailsModel = new UsersDetailsModel();
$DepartmentModel = new DepartmentModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$locale = service('request')->getLocale();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$get_animate = '';
$user_detail = $UsersDetailsModel->where('user_id', $user['user_id'])->first();
$department_id = $user_detail['department_id'] ?? 0;


if ($user['user_type'] != 'company') {
  $staff_info = $UsersModel
    ->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_erp_users.user_id')
    ->where('ci_erp_users_details.department_id', $department_id)
    ->findAll();
} else {
  $staff_info = $UsersModel->where('user_type', 'staff')->findAll();
}

// Get Filters from URL
$request = \Config\Services::request();
$dept_filter = $request->getGet('department_filter');
$project_filter = $request->getGet('project_filter');

// --- Determine Base Identity ---
$cid = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

// --- Main Grid Query (Pagination) ---
if ($user_info['user_type'] == 'company') {
  $query = $TasksModel->where('company_id', $cid);
} else {
  $id = $usession['sup_user_id'];
  $where_assigned = "(assigned_to LIKE '$id,%' OR assigned_to LIKE '%,$id,%' OR assigned_to LIKE '%,$id' OR assigned_to = '$id')";
  $query = $TasksModel->where($where_assigned);
}

// Apply common filters to main query
if (!empty($project_filter)) {
  $query->where('project_id', $project_filter);
}
if (!empty($dept_filter)) {
  $projects_in_dept = $ProjectssModel->where('department_id', $dept_filter)->findAll();
  $project_ids = array_column($projects_in_dept, 'project_id');
  if (!empty($project_ids)) {
    $query->whereIn('project_id', $project_ids);
  } else {
    $query->where('task_id', -1);
  }
}

$get_tasks = $query->orderBy('task_id', 'DESC')->paginate(6);
$pager = $TasksModel->pager;

// --- Robust Stats Calculation (matching controller tasks_stats) ---
$stats_query_builder = $TasksModel->where('company_id', $cid);
if (!empty($project_filter)) {
  $stats_query_builder->where('project_id', $project_filter);
}
if (!empty($dept_filter)) {
  $projects_in_dept = $ProjectssModel->where('department_id', $dept_filter)->findAll();
  $project_ids = array_column($projects_in_dept, 'project_id');
  if (!empty($project_ids)) {
    $stats_query_builder->whereIn('project_id', $project_ids);
  } else {
    $stats_query_builder->where('task_id', -1);
  }
}

$all_stats_tasks = $stats_query_builder->findAll();
$not_started = 0; $in_progress = 0; $completed = 0; $hold = 0;

if ($user_info['user_type'] == 'staff') {
  $user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
  $department_id = $user_detail['department_id'] ?? 0;
  $has_task9_access = in_array('task9', staff_role_resource());
  if ($has_task9_access && $department_id != 0) {
    $dept_users_details = $UsersDetailsModel->where('department_id', $department_id)->findAll();
    $staff_user_ids = array_column($dept_users_details, 'user_id');
  } else {
    $staff_user_ids = [$user_info['user_id']];
  }
  foreach ($all_stats_tasks as $task) {
    if (empty($task['assigned_to'])) continue;
    $assigned_ids = array_map('trim', explode(',', $task['assigned_to']));
    if (array_intersect($assigned_ids, $staff_user_ids)) {
      switch ((string)$task['task_status']) {
        case '0': $not_started++; break;
        case '1': $in_progress++; break;
        case '2': $completed++; break;
        case '4': $hold++; break;
      }
    }
  }
} else {
  foreach ($all_stats_tasks as $task) {
    switch ((string)$task['task_status']) {
      case '0': $not_started++; break;
      case '1': $in_progress++; break;
      case '2': $completed++; break;
      case '4': $hold++; break;
    }
  }
}

// --- Fetch Filter Data ---
$projects = $ProjectssModel->where('company_id', $cid)->orderBy('project_id', 'DESC')->findAll();
if ($user_info['user_type'] == 'company') {
  $departments = $DepartmentModel->where('company_id', $cid)->orderBy('department_id', 'ASC')->findAll();
} else {
  $departments = [];
  if ($department_id != 0) {
    $department = $DepartmentModel->where('department_id', $department_id)->first();
    if ($department) $departments[] = $department;
  }
}
$get_animate = '';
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
              <button type="button" class="btn btn-sm dept-pill <?= $dept_filter == '' ? 'btn-primary active-pill' : 'btn-light' ?>" data-dept-id="" style="border-radius:20px; padding:4px 14px; font-size:13px;">
                <i class="feather icon-layers mr-1"></i> Semua
              </button>
            </li>
            <?php foreach (array_slice($departments, 0, 5) as $d): ?>
              <li class="nav-item">
                <button type="button" class="btn btn-sm dept-pill <?= $dept_filter == $d['department_id'] ? 'btn-primary active-pill' : 'btn-light' ?>" data-dept-id="<?= $d['department_id'] ?>" style="border-radius:20px; padding:4px 14px; font-size:13px;">
                  <?= $d['department_name'] ?>
                </button>
              </li>
            <?php endforeach; ?>
            <?php if (count($departments) > 5): ?>
              <li class="nav-item ml-1">
                <select id="filter-department-select" class="form-control form-control-sm" style="min-width:160px; border-radius:20px;">
                  <option value="">— Lainnya —</option>
                  <?php foreach (array_slice($departments, 5) as $d): ?>
                    <option value="<?= $d['department_id'] ?>" <?= $dept_filter == $d['department_id'] ? 'selected' : '' ?>><?= $d['department_name'] ?></option>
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
                <option value="<?= $p['project_id'] ?>" data-dept-id="<?= $p['department_id'] ?>" <?= $project_filter == $p['project_id'] ? 'selected' : '' ?>><?= $p['title'] ?></option>
              <?php endforeach; ?>
            </select>
          </li>
        </ul>
      </div>
    </nav>
  </div>
</div>
<div class="row">
  <div class="col-xl-12 col-lg-12 filter-bar">
    <nav class="navbar m-b-30 p-10">
      <ul class="nav">
        <li class="nav-item dropdown"> <a class="nav-link text-secondary" href="#" id="bydate" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><strong>
              <?= lang('Main.xin_list_all'); ?>
              <?= lang('Projects.xin_tasks'); ?>
            </strong></a> </li>
      </ul>
      <div class="nav-item nav-grid f-view"> <span class="m-r-15">
          <?= lang('Projects.xin_view_mode'); ?>
          :</span> <a href="<?= site_url() . 'erp/tasks-list'; ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_list_view'); ?>"> <i class="fas fa-list-ul"></i> </a> <a href="<?= site_url() . 'erp/tasks-grid'; ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_grid_view'); ?>"> <i class="fas fa-th-large"></i> </a>
        <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
            <?= lang('Projects.xin_add_task'); ?>
          </a>
        <?php } ?>
      </div>
    </nav>
    <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
        <div class="card">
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
                      <?php foreach ($projects as $iprojects) { ?>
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
                  <div class="form-group" id="grid_task_employee_ajax">
                    <label for="employee"><?php echo lang('Projects.xin_project_users'); ?></label>
                    <div class="mb-2">
                      <button type="button" id="gridTaskSelectAllUsers" class="btn btn-primary btn-sm">Select All</button>
                    </div>
                    <select multiple name="assigned_to[]" id="grid_task_team_select" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_project_users'); ?>">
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
                    <select multiple name="task_assignees[]" id="grid_task_assignees_select" class="form-control" data-plugin="select_hrm" data-placeholder="Assign Member">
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
    <div class="row">
      <?php $i = 1;
      foreach ($get_tasks as $r) { ?>
        <?php
        $start_date = set_date_format($r['start_date']);
        $end_date = set_date_format($r['end_date']);
        // task status			
        if ($r['task_status'] == 0) {
          $status = '<button class="btn waves-effect waves-light btn-light-warning btn-sm" type="button">' . lang('Projects.xin_not_started') . '</button>';
        } else if ($r['task_status'] == 1) {
          $status = '<button class="btn waves-effect waves-light btn-light-primary btn-sm" type="button">' . lang('Projects.xin_in_progress') . '</button>';
        } else if ($r['task_status'] == 2) {
          $status = '<button class="btn waves-effect waves-light btn-light-success btn-sm" type="button">' . lang('Projects.xin_completed') . '</button>';
        } else if ($r['task_status'] == 3) {
          $status = '<button class="btn waves-effect waves-light btn-light-danger btn-sm" type="button">' . lang('Projects.xin_project_cancelled') . '</button>';
        } else {
          $status = '<button class="btn waves-effect waves-light btn-light-danger btn-sm" type="button">' . lang('Projects.xin_project_hold') . '</button>';
        }
        // task progress
        if ($r['task_progress'] <= 20) {
          $progress_class = 'progress-bar bg-danger';
        } else if ($r['task_progress'] > 20 && $r['task_progress'] <= 50) {
          $progress_class = 'progress-bar bg-warning';
        } else if ($r['task_progress'] > 50 && $r['task_progress'] <= 75) {
          $progress_class = 'progress-bar bg-info';
        } else {
          $progress_class = 'progress-bar bg-success';
        }
        //assigned user
        $assigned_to = explode(',', $r['assigned_to']);
        ?>
        <div class="col-md-4 col-sm-12">
          <div class="card card-border-c-blue">
            <div class="card-header"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($r['task_id']); ?>" class="text-secondary">#
                <?= $i; ?>
                .
                <?= $r['task_name']; ?>
              </a> <span class="label label-primary float-right">
                <?= $start_date; ?>
              </span> </div>
            <div class="card-body card-task">
              <div class="row">
                <div class="col-sm-12">
                  <p class="task-detail">
                    <?= substr($r['summary'], 0, 70); ?>
                  </p>
                  <p class="task-due"><strong>
                      <?= lang('Invoices.xin_due'); ?>
                      : </strong><strong class="label label-primary">
                      <?= $end_date; ?>
                    </strong></p>
                </div>
                <div class="col-sm-12">
                  <div class="progress" style="height: 10px;">
                    <div class="<?= $progress_class; ?>" role="progressbar" style="width: <?= $r['task_progress']; ?>%;" aria-valuenow="<?= $r['task_progress']; ?>" aria-valuemin="0" aria-valuemax="100">
                      <?= $r['task_progress']; ?>
                      %</div>
                  </div>
                </div>
              </div>
              <hr>
              <div class="task-list-table">
                <?= multi_user_profile_photo($assigned_to); ?>
                <a href="#!"><i class="fas fa-plus"></i></a>
              </div>
              <div class="task-board" style="float: inherit;">
                <div class="dropdown-secondary dropdown"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($r['task_id']); ?>">
                    <?= $status ?>
                  </a> </div>
                <div class="dropdown-secondary dropdown"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($r['task_id']); ?>">
                    <button class="btn waves-effect waves-light btn-primary btn-sm b-none txt-muted" type="button"><i data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_view_task'); ?>" class="fas fa-eye m-0"></i></button>
                  </a> </div>
                <div class="dropdown-secondary dropdown">
                  <button class="btn waves-effect waves-light btn-primary btn-sm dropdown-toggle b-none txt-muted" type="button" id="dropdown3" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i
                      class="fas fa-bars"></i></button>
                  <div class="dropdown-menu" aria-labelledby="dropdown3" data-dropdown-in="fadeIn" data-dropdown-out="fadeOut"> <a class="dropdown-item" href="<?= site_url('erp/task-detail') . '/' . uencode($r['task_id']); ?>"> <i class="feather icon-eye"></i>
                      <?= lang('Projects.xin_view_task'); ?>
                    </a>
                    <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                      <a class="dropdown-item" href="<?= site_url('erp/task-detail') . '/' . uencode($r['task_id']); ?>?type=edit"> <i class="feather icon-edit"></i>
                        <?= lang('Projects.xin_edit_task'); ?>
                      </a>
                    <?php } ?>
                    <?php if (in_array('task4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                      <div class="dropdown-divider"></div>
                      <a href="#!" class="dropdown-item delete" data-toggle="modal" data-target=".delete-modal" data-record-id="<?= uencode($r['task_id']); ?>"><i class="feather icon-trash-2"></i>
                        <?= lang('Projects.xin_remove_task'); ?>
                      </a>
                    <?php } ?>
                  </div>
                </div>
                <div class="dropdown-secondary dropdown"> </div>
              </div>
            </div>
          </div>
        </div>
      <?php $i++;
      } ?>
    </div>
  </div>
  </div>
<hr>

<style>
/* 1. Container: Right Aligned */
.erp-custom-pagination {
    display: flex;
    justify-content: flex-end;
}

/* 2. Style the List Items (li) from default pager */
.erp-custom-pagination li {
    display: inline-block;
    margin: 0; /* Remove gaps */
}

/* 3. Style the Anchors (a) and Spans (active/disabled) */
.erp-custom-pagination li a, 
.erp-custom-pagination li span {
    position: relative;
    display: block;
    padding: 0.5rem 0.75rem;
    margin-left: -1px; /* Overlap borders */
    line-height: 1.25;
    color: #8898aa; /* Grey text */
    background-color: #fff;
    border: 1px solid #dee2e6;
    text-decoration: none;
    cursor: pointer;
}

/* 4. Rounded Corners for start and end */
.erp-custom-pagination li:first-child a, 
.erp-custom-pagination li:first-child span {
    border-top-left-radius: 0.25rem;
    border-bottom-left-radius: 0.25rem;
    margin-left: 0;
}
.erp-custom-pagination li:last-child a, 
.erp-custom-pagination li:last-child span {
    border-top-right-radius: 0.25rem;
    border-bottom-right-radius: 0.25rem;
}

/* 5. Hover State */
.erp-custom-pagination li a:hover {
    z-index: 2;
    color: #5e72e4; /* Purple text on hover */
    text-decoration: none;
    background-color: #e9ecef;
    border-color: #dee2e6;
}

/* 6. Active State (Purple Button) */
.erp-custom-pagination li.active a, 
.erp-custom-pagination li.active span {
    z-index: 3;
    color: #fff;
    background-color: #5e72e4; /* Purple background */
    border-color: #5e72e4;
}

/* 7. Disabled State */
.erp-custom-pagination li.disabled a, 
.erp-custom-pagination li.disabled span {
    color: #8898aa;
    pointer-events: none;
    cursor: auto;
    background-color: #fff;
    border-color: #dee2e6;
}
</style>

<div class="p-2 erp-custom-pagination">
  <?= $pager->links() ?>
</div>
<script type="text/javascript">
  $(document).ready(function() {
    var $teamSelect = $('#grid_task_team_select');
    var $assignSelect = $('#grid_task_assignees_select');
    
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
      if ($teamSelect.length > 0) {
        selectedTeam = selectedTeam.map(function(v) { return v.toString(); });
      }
      
      var currentAssignValues = $assignSelect.val() || [];
      if (!Array.isArray(currentAssignValues)) {
        currentAssignValues = [currentAssignValues];
      }
      if ($assignSelect.length > 0) {
        currentAssignValues = currentAssignValues.map(function(v) { return v.toString(); });
      }
      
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

    if ($teamSelect.length > 0) {
      $teamSelect.on('change select2:select select2:unselect', function() {
        updateAssignOptions();
      });

      $(document).off('click', '#gridTaskSelectAllUsers').on('click', '#gridTaskSelectAllUsers', function() {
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
    }

    // --- Task Filters Logic ---
    
    // Backup all project options for cascading
    var all_project_options = $('#filter-project-select').find('option').clone();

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
        projectSelect.val(currentVal).trigger('change.select2');
      } else {
        projectSelect.val('').trigger('change.select2');
      }

      projectSelect.select2({
        minimumResultsForSearch: 0
      }); // Refresh select2
    }

    // Initialize project select2 with search
    $('#filter-project-select').select2({
      placeholder: "Semua Proyek",
      allowClear: true,
      minimumResultsForSearch: 0 // Always show search box
    });

    // Dept Pill Click
    $(document).on('click', '.dept-pill', function() {
      var deptId = $(this).data('dept-id');
      window.location.href = "<?= site_url('erp/tasks-grid') ?>?department_filter=" + deptId;
    });

    // Dept Select Change
    $('#filter-department-select').on('change', function() {
      var deptId = $(this).val();
      window.location.href = "<?= site_url('erp/tasks-grid') ?>?department_filter=" + deptId;
    });

    // Project Select Change
    $('#filter-project-select').on('change', function() {
      var deptId = '<?= $dept_filter ?>';
      var projectId = $(this).val();
      window.location.href = "<?= site_url('erp/tasks-grid') ?>?department_filter=" + deptId + "&project_filter=" + projectId;
    });

    // On Load: Filter project dropdown if dept is selected
    var initialDeptId = '<?= $dept_filter ?>';
    if (initialDeptId !== "") {
      filter_projects_by_dept(initialDeptId);
    }

    // Function to update stats via AJAX for consistency
    function update_task_stats() {
      var deptId = '<?= $dept_filter ?>';
      var projectId = '<?= $project_filter ?>';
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

    // Call stats update on load to ensure sync
    update_task_stats();
  });
</script>