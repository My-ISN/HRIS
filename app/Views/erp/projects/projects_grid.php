<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\ProjectssModel;

$SystemModel    = new SystemModel();
$UsersModel     = new UsersModel();
$ProjectssModel = new ProjectssModel();
$LanguageModel  = new LanguageModel();
$DepartmentModel = new \App\Models\DepartmentModel();
$UsersDetailsModel = new \App\Models\UsersDetailsModel();

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$router   = service('router');
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user       = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$user_info  = $user;

if ($user_info['user_type'] == 'staff') {
  $company_id = $user_info['company_id'];
} else {
  $company_id = $usession['sup_user_id'];
}

$staff_info   = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->findAll();
$all_clients  = $UsersModel->where('company_id', $company_id)->where('user_type', 'customer')->findAll();

// [FILTER] Get department from URL
$dept_filter = (int)service('request')->getVar('dept_id');

$project_query = $ProjectssModel->where('company_id', $company_id);
$stats_query   = $ProjectssModel->where('company_id', $company_id);

if ($user_info['user_type'] == 'company') {
    $departments = $DepartmentModel->where('company_id', $company_id)->orderBy('department_id', 'ASC')->findAll();
    if ($dept_filter > 0) {
        $project_query->where('department_id', $dept_filter);
        $stats_query->where('department_id', $dept_filter);
    }
} else {
    // Staff logic
    $user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
    $staff_dept_id = $user_detail['department_id'] ?? 0;
    $departments = [];
    if ($staff_dept_id != 0) {
        $dept_row = $DepartmentModel->find($staff_dept_id);
        if ($dept_row) $departments[] = $dept_row;
    }
    
    if (in_array('projects_department', staff_role_resource())) {
        $project_query->where('department_id', $staff_dept_id);
        $stats_query->where('department_id', $staff_dept_id);
    } else {
        $project_query->where("FIND_IN_SET('".$user_info['user_id']."', assigned_to)");
        $stats_query->where("FIND_IN_SET('".$user_info['user_id']."', assigned_to)");
    }
}

$get_projects   = $project_query->orderBy('project_id', 'DESC')->paginate(9);
$pager          = $ProjectssModel->pager;

// Reset stats query for accurate counts
$stats_base = $ProjectssModel->where('company_id', $company_id);
if ($user_info['user_type'] == 'company') {
    if ($dept_filter > 0) {
        $stats_base->where('department_id', $dept_filter);
    }
} else {
    if (in_array('projects_department', staff_role_resource())) {
        $stats_base->where('department_id', $staff_dept_id);
    } else {
        $stats_base->where("FIND_IN_SET('".$user_info['user_id']."', assigned_to)");
    }
}

$total_projects = (clone $stats_base)->countAllResults();
$not_started    = (clone $stats_base)->where('status', 0)->countAllResults();
$in_progress    = (clone $stats_base)->where('status', 1)->countAllResults();
$completed      = (clone $stats_base)->where('status', 2)->countAllResults();
$cancelled      = (clone $stats_base)->where('status', 3)->countAllResults();
$hold           = (clone $stats_base)->where('status', 4)->countAllResults();

$get_animate = '';
?>

<?php if (in_array('project1', staff_role_resource()) || in_array('projects_calendar', staff_role_resource()) || in_array('projects_sboard', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">

    <?php if (in_array('project1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/projects-list'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon feather icon-layers"></span>
        Projects
        <div class="text-muted small"><?= lang('Main.xin_set_up'); ?> Projects</div>
      </a>
    </li>
    <?php } ?>

    <!-- Tab Grid View — aktif di halaman ini -->
    <li class="nav-item active">
      <a href="<?= site_url('erp/projects-grid'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-th-large"></span>
        <?= lang('Projects.xin_grid_view'); ?>
        <div class="text-muted small"><?= lang('Main.xin_view'); ?> Grid</div>
      </a>
    </li>

    <?php if (in_array('projects_calendar', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/projects-calendar'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon feather icon-calendar"></span>
        <?= lang('Dashboard.xin_acc_calendar'); ?>
        <div class="text-muted small"><?= lang('Projects.xin_projects_calendar'); ?></div>
      </a>
    </li>
    <?php } ?>

    <?php if (in_array('projects_sboard', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/projects-scrum-board'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-tasks"></span>
        <?= lang('Dashboard.xin_projects_scrm_board'); ?>
        <div class="text-muted small"><?= lang('Main.xin_view'); ?> <?= lang('Projects.xin_projects_kanban_board'); ?></div>
      </a>
    </li>
    <?php } ?>

  </ul>
</div>
<hr class="border-light m-0 mb-3">
<?php } ?>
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
  .filter-bar .nav { margin-bottom: 15px; }
}
</style>

<!-- Stats Cards -->
<div class="row">
  <div class="col-xl-3 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-c-yellow border-feed"><i class="fas fa-project-diagram f-40"></i></div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10"><?= $total_projects; ?></h2>
              <p class="text-muted m-0"><?= lang('Main.xin_total'); ?> <span class="text-warning f-w-400">Projects</span></p>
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
          <div class="col-4 bg-primary border-feed"><i class="fas fa-wallet f-40"></i></div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10"><?= $in_progress; ?></h2>
              <p class="text-muted m-0"><?= lang('Main.xin_total'); ?> <span class="text-primary f-w-400"><?= lang('Projects.xin_in_progress'); ?></span></p>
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
          <div class="col-4 bg-info border-feed"><i class="fas fa-sitemap f-40"></i></div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10"><?= $not_started; ?></h2>
              <p class="text-muted m-0"><?= lang('Main.xin_total'); ?> <span class="text-info f-w-400"><?= lang('Projects.xin_not_started'); ?></span></p>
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
          <div class="col-4 bg-danger border-feed"><i class="fas fa-users f-40"></i></div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10"><?= $hold; ?></h2>
              <p class="text-muted m-0"><?= lang('Main.xin_total'); ?> <span class="text-danger f-w-400"><?= lang('Projects.xin_project_hold'); ?></span></p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Filter bar + Add button -->
<div class="row">
  <div class="col-xl-12 col-lg-12 filter-bar">
    <nav class="navbar m-b-30 p-10">
      <ul class="nav align-items-center flex-wrap" style="gap:8px;">
        <li class="nav-item">
          <span class="text-muted mr-1" style="font-size:13px;">Filter:</span>
        </li>
        <?php if ($user_info['user_type'] == 'company'): ?>
          <li class="nav-item">
            <a href="<?= site_url('erp/projects-grid') ?>" class="btn btn-sm dept-pill <?= ($dept_filter == 0) ? 'active-pill' : '' ?>" style="border-radius:20px; padding:4px 14px; font-size:13px;">
              <i class="feather icon-layers mr-1"></i> Semua
            </a>
          </li>
          <?php foreach ($departments as $d): ?>
          <li class="nav-item">
            <a href="<?= site_url('erp/projects-grid') ?>?dept_id=<?= $d['department_id'] ?>" class="btn btn-sm dept-pill <?= ($dept_filter == $d['department_id']) ? 'active-pill' : '' ?>" style="border-radius:20px; padding:4px 14px; font-size:13px;">
              <?= $d['department_name'] ?>
            </a>
          </li>
          <?php endforeach; ?>
        <?php else: ?>
          <?php
            $staff_dept_name = $departments[0]['department_name'] ?? '-';
          ?>
          <li class="nav-item">
            <span class="badge" style="background:#4680ff; color:#fff; border-radius:20px; padding:6px 14px; font-size:13px; font-weight:500;">
              <i class="feather icon-briefcase mr-1"></i> <?= $staff_dept_name ?>
            </span>
          </li>
        <?php endif; ?>
      </ul>
      <div class="nav-item nav-grid f-view">
        <span class="m-r-15"><?= lang('Projects.xin_view_mode'); ?> :</span>
        <a href="<?= site_url('erp/projects-list'); ?>" class="btn btn-sm waves-effect waves-light btn-secondary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_list_view'); ?>">
          <i class="fas fa-list-ul"></i>
        </a>
        <a href="<?= site_url('erp/projects-grid'); ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_grid_view'); ?>">
          <i class="fas fa-th-large"></i>
        </a>
        <?php if (in_array('project2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0">
          <i data-feather="plus"></i> <?= lang('Projects.xin_add_project'); ?>
        </a>
        <?php } ?>
      </div>
    </nav>

    <!-- Add Form -->
    <?php if (in_array('project2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <div id="add_form" class="collapse add-form <?= $get_animate; ?>" data-parent="#accordion">
      <?php $attributes = ['name' => 'add_project', 'id' => 'xin-form', 'autocomplete' => 'off']; ?>
      <?php $hidden = ['user_id' => 0]; ?>
      <?= form_open('erp/projects/add_project', $attributes, $hidden); ?>
      <div class="card">
        <div id="accordion">
          <div class="card-header">
            <h5><?= lang('Main.xin_add_new'); ?> <?= lang('Projects.xin_project'); ?></h5>
            <div class="card-header-right">
              <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">
                <i data-feather="minus"></i> <?= lang('Main.xin_hide'); ?>
              </a>
            </div>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-4">
                <div class="form-group">
                  <label><?= lang('Dashboard.xin_title'); ?> <span class="text-danger">*</span></label>
                  <input class="form-control" placeholder="<?= lang('Dashboard.xin_title'); ?>" name="title" type="text">
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label for="department_id"><?php echo lang('Dashboard.xin_department'); ?> <span class="text-danger">*</span></label>
                  <?php if ($user_info['user_type'] == 'company') { ?>
                    <select name="department_id" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Dashboard.xin_department'); ?>">
                      <option value=""></option>
                      <?php foreach ($departments as $d) { ?>
                        <option value="<?= $d['department_id'] ?>"><?= $d['department_name'] ?></option>
                      <?php } ?>
                    </select>
                  <?php } else { ?>
                    <input type="text" class="form-control" value="<?= $departments[0]['department_name'] ?? '-' ?>" readonly>
                    <input type="hidden" name="department_id" value="<?= $departments[0]['department_id'] ?? '' ?>">
                  <?php } ?>
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label><?= lang('Projects.xin_client'); ?> <span class="text-danger">*</span></label>
                  <select name="client_id" id="client_id" class="form-control" data-plugin="select_hrm" data-placeholder="<?= lang('Projects.xin_client'); ?>">
                    <option value=""></option>
                    <?php foreach ($all_clients as $clientX) { ?>
                    <option value="<?= $clientX['user_id'] ?>"><?= $clientX['first_name'] . ' ' . $clientX['last_name'] ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <input type="hidden" value="0" name="assigned_to[]" />
              <div class="col-md-2">
                <div class="form-group">
                  <label><?= lang('Projects.xin_estimated_hour'); ?></label>
                  <div class="input-group">
                    <input class="form-control" placeholder="<?= lang('Projects.xin_estimated_hour'); ?>" name="budget_hours" type="text">
                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label><?= lang('Projects.xin_p_priority'); ?></label>
                  <select name="priority" class="form-control select-border-color border-warning" data-plugin="select_hrm" data-placeholder="<?= lang('Projects.xin_p_priority'); ?>">
                    <option value="1"><?= lang('Projects.xin_highest'); ?></option>
                    <option value="2"><?= lang('Projects.xin_high'); ?></option>
                    <option value="3"><?= lang('Projects.xin_normal'); ?></option>
                    <option value="4"><?= lang('Projects.xin_low'); ?></option>
                  </select>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label><?= lang('Projects.xin_start_date'); ?> <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input class="form-control date" placeholder="<?= lang('Projects.xin_start_date'); ?>" name="start_date" type="text">
                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label><?= lang('Projects.xin_end_date'); ?> <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input class="form-control date" placeholder="<?= lang('Projects.xin_end_date'); ?>" name="end_date" type="text">
                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label><?= lang('Main.xin_summary'); ?> <span class="text-danger">*</span></label>
                  <textarea class="form-control" placeholder="<?= lang('Main.xin_summary'); ?>" name="summary" cols="30" rows="1" id="summary"></textarea>
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group" id="employee_ajax">
                  <label><?= lang('Projects.xin_project_users'); ?></label>
                  <select multiple name="assigned_to[]" class="form-control select-border-color border-warning" data-plugin="select_hrm" data-placeholder="<?= lang('Projects.xin_project_users'); ?>">
                    <option value=""></option>
                    <?php foreach ($staff_info as $staff) { ?>
                    <option value="<?= $staff['user_id'] ?>"><?= $staff['first_name'] . ' ' . $staff['last_name'] ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label><?= lang('Main.xin_description'); ?></label>
                  <textarea class="form-control editor" placeholder="<?= lang('Main.xin_description'); ?>" name="description" cols="30" rows="2" id="description"></textarea>
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="false"><?= lang('Main.xin_reset'); ?></button>
            &nbsp;
            <button type="submit" class="btn btn-primary"><?= lang('Main.xin_save'); ?></button>
          </div>
        </div>
      </div>
      <?= form_close(); ?>
    </div>
    <?php } ?>

    <!-- Project Cards Grid -->
    <div class="row">
      <?php $i = 1;
      foreach ($get_projects as $r) {
        $start_date = set_date_format($r['start_date']);
        $end_date   = set_date_format($r['end_date']);
        $client     = $UsersModel->where('user_id', $r['client_id'])->first();
        
        // Fetch department name
        $proj_dept = $DepartmentModel->find($r['department_id']);
        $proj_dept_name = $proj_dept ? $proj_dept['department_name'] : '-';

        if ($r['status'] == 0) {
          $status = '<button class="btn waves-effect waves-light btn-light-warning btn-sm" type="button">' . lang('Projects.xin_not_started') . '</button>';
        } elseif ($r['status'] == 1) {
          $status = '<button class="btn waves-effect waves-light btn-light-primary btn-sm" type="button">' . lang('Projects.xin_in_progress') . '</button>';
        } elseif ($r['status'] == 2) {
          $status = '<button class="btn waves-effect waves-light btn-light-success btn-sm" type="button">' . lang('Projects.xin_completed') . '</button>';
        } elseif ($r['status'] == 3) {
          $status = '<button class="btn waves-effect waves-light btn-light-danger btn-sm" type="button">' . lang('Projects.xin_project_cancelled') . '</button>';
        } else {
          $status = '<button class="btn waves-effect waves-light btn-light-danger btn-sm" type="button">' . lang('Projects.xin_project_hold') . '</button>';
        }

        if ($r['project_progress'] <= 20) {
          $progress_class = 'progress-bar bg-danger';
        } elseif ($r['project_progress'] <= 50) {
          $progress_class = 'progress-bar bg-warning';
        } elseif ($r['project_progress'] <= 75) {
          $progress_class = 'progress-bar bg-info';
        } else {
          $progress_class = 'progress-bar bg-success';
        }

        $assigned_to = explode(',', $r['assigned_to']);
      ?>
      <div class="col-md-4 col-sm-12">
        <div class="card card-border-c-blue">
          <div class="card-header">
            <a href="<?= site_url('erp/project-detail') . '/' . uencode($r['project_id']); ?>" class="text-secondary">
              #<?= $i; ?>. <?= $r['title']; ?>
            </a>
            <div class="text-muted" style="font-size: 11px; margin-top: 2px;">
                <i class="feather icon-briefcase mr-1"></i><?= $proj_dept_name ?>
            </div>
            <span class="label label-primary float-right" style="position: absolute; top: 15px; right: 15px;"><?= $start_date; ?></span>
          </div>
          <div class="card-body card-task">
            <div class="row">
              <div class="col-sm-12">
                <p class="task-detail"><?= $client ? ($client['first_name'] . ' ' . $client['last_name']) : 'N/A'; ?></p>
                <p class="task-due"><strong><?= lang('Invoices.xin_due'); ?>: </strong><strong class="label label-primary"><?= $end_date; ?></strong></p>
              </div>
              <div class="col-sm-12">
                <div class="progress" style="height:10px;">
                  <div class="<?= $progress_class; ?>" role="progressbar"
                    style="width:<?= $r['project_progress']; ?>%;"
                    aria-valuenow="<?= $r['project_progress']; ?>" aria-valuemin="0" aria-valuemax="100">
                    <?= $r['project_progress']; ?>%
                  </div>
                </div>
              </div>
            </div>
            <hr>
            <div class="task-list-table">
              <?= multi_user_profile_photo($assigned_to); ?>
              <a href="#!"><i class="fas fa-plus"></i></a>
            </div>
            <div class="task-board" style="float:inherit;">
              <div class="dropdown-secondary dropdown">
                <a href="<?= site_url('erp/project-detail') . '/' . uencode($r['project_id']); ?>"><?= $status ?></a>
              </div>
              <div class="dropdown-secondary dropdown">
                <a href="<?= site_url('erp/project-detail') . '/' . uencode($r['project_id']); ?>">
                  <button class="btn waves-effect waves-light btn-primary btn-sm b-none txt-muted" type="button">
                    <i data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_view_project'); ?>" class="fas fa-eye m-0"></i>
                  </button>
                </a>
              </div>
              <div class="dropdown-secondary dropdown">
                <button class="btn waves-effect waves-light btn-primary btn-sm dropdown-toggle b-none txt-muted" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                  <i class="fas fa-bars"></i>
                </button>
                <div class="dropdown-menu" data-dropdown-in="fadeIn" data-dropdown-out="fadeOut">
                  <a class="dropdown-item" href="<?= site_url('erp/project-detail') . '/' . uencode($r['project_id']); ?>">
                    <i class="feather icon-eye"></i> <?= lang('Projects.xin_view_project'); ?>
                  </a>
                  <?php if (in_array('project3', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                  <a class="dropdown-item" href="<?= site_url('erp/project-detail') . '/' . uencode($r['project_id']); ?>?type=edit">
                    <i class="feather icon-edit"></i> <?= lang('Projects.xin_edit_project'); ?>
                  </a>
                  <?php } ?>
                  <?php if (in_array('project4', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                  <div class="dropdown-divider"></div>
                  <a href="#!" class="dropdown-item delete" data-toggle="modal" data-target=".delete-modal" data-record-id="<?= uencode($r['project_id']); ?>">
                    <i class="feather icon-trash-2"></i> <?= lang('Projects.xin_remove_project'); ?>
                  </a>
                  <?php } ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php $i++; } ?>
    </div><!-- end row cards -->

  </div>
</div>

<hr>
<div class="p-2">
  <?= $pager->links() ?>
</div>
