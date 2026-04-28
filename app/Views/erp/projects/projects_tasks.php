<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\TasksModel;
use App\Models\ProjectsModel; // FIXED: Single 'S'
use App\Models\UsersDetailsModel;
use App\Models\DepartmentModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$LanguageModel = new LanguageModel();
$ProjectsModel = new ProjectsModel(); // FIXED: Single 'S'
$TasksModel = new TasksModel();
$UsersDetailsModel = new UsersDetailsModel();
$DepartmentModel = new DepartmentModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');
$xin_system = $SystemModel->where('setting_id', 1)->first();
$locale = service('request')->getLocale();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
$department_id = $user_detail['department_id'] ?? 0;


$get_animate = '';

if ($user_info['user_type'] == 'company') {
  $projects = $ProjectsModel->where('company_id', $usession['sup_user_id'])->findAll();

  $total_tasks = $TasksModel->where('company_id', $user_info['company_id'])->orderBy('task_id', 'ASC')->countAllResults();
  $not_started = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 0)->countAllResults();
  $in_progress = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 1)->countAllResults();
  $completed = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 2)->countAllResults();
  $cancelled = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 3)->countAllResults();
  $hold = $TasksModel->where('company_id', $user_info['company_id'])->where('task_status', 4)->countAllResults();
} else {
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
  $ProjectsModel = new ProjectsModel();
  $all_projects = $ProjectsModel->where('company_id', $user_info['company_id'])->orderBy('project_id', 'DESC')->findAll();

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
    cursor: pointer !important;
    pointer-events: auto !important;
    user-select: none;
  }

  .dept-pill:hover {
    background: #e9ecef;
    color: #4680ff;
    border-color: #4680ff;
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

<div class="row mb-4">
  <div class="col-12">
    <div class="filter-bar">
      <nav class="navbar navbar-light bg-white rounded p-2 shadow-sm">
        <div class="d-flex align-items-center flex-wrap">
          <div class="nav-item d-flex align-items-center mr-3 mb-2 mb-md-0">
            <i class="feather icon-filter mr-2 text-primary"></i>
            <span class="font-weight-bold text-dark">Filter Departemen:</span>
          </div>
          <div class="d-flex flex-wrap align-items-center">
            <div class="dept-pill badge badge-pill mr-2 mb-1 active-pill p-2 px-3" data-dept-id="">
              Semua Departemen
            </div>
            <?php
            $visible_depts = array_slice($all_departments, 0, 5);
            $hidden_depts = array_slice($all_departments, 5);
            foreach ($visible_depts as $dept): ?>
              <div class="dept-pill badge badge-pill mr-2 mb-1 p-2 px-3" data-dept-id="<?= $dept['department_id'] ?>">
                <?= $dept['department_name'] ?>
              </div>
            <?php endforeach; ?>

            <?php if (!empty($hidden_depts)): ?>
              <select class="form-control form-control-sm d-inline-block ml-2 mb-1" id="filter-department-select" style="width: auto; height: 32px; border-radius: 20px;">
                <option value="">Lainnya...</option>
                <?php foreach ($hidden_depts as $dept): ?>
                  <option value="<?= $dept['department_id'] ?>"><?= $dept['department_name'] ?></option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>
            <input type="hidden" id="filter-department" value="">
          </div>
        </div>
      </nav>
    </div>
  </div>
</div>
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
                  <div class="form-group" id="employee_ajax">
                    <label for="employee"><?php echo lang('Projects.xin_project_users'); ?></label>

                    <div class="mb-2">
                      <button type="button" id="selectAllUsers" class="btn btn-primary">Select All</button>
                    </div>

                    <select multiple name="assigned_to[]" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_project_users'); ?>">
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
                    $(document).off('click', '#selectAllUsers').on('click', '#selectAllUsers', function() {
                      var $select = $('#employee_ajax select[name="assigned_to[]"]');
                      var allValues = [];
                      $select.find('option').each(function() {
                        if ($(this).val() !== "") {
                          allValues.push($(this).val());
                        }
                      });
                      $select.val(allValues).trigger('change');
                    });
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
</script>