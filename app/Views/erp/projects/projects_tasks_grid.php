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
$status_filter = $request->getGet('status_filter'); // null=default(progress), 'all', 'progress', 'finish'
if ($status_filter === null) {
  $status_filter = 'progress'; // default: buka halaman pertama kali langsung nampilin On Progress
}

// --- Determine Base Identity ---
$cid = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

// --- Determine staff_user_ids ---
if ($user_info['user_type'] == 'staff') {
  $has_task9_access = in_array('task9', staff_role_resource());
  if ($has_task9_access && $department_id != 0) {
    $dept_users_details = $UsersDetailsModel->where('department_id', $department_id)->findAll();
    $staff_user_ids = array_column($dept_users_details, 'user_id');
  } else {
    $staff_user_ids = [$user_info['user_id']];
  }
  // Project ID yang ada di department staff
  $staff_dept_project_ids = [];
  if ($department_id != 0) {
    $dept_projs = $ProjectssModel->where('company_id', $cid)->where('department_id', $department_id)->findAll();
    $staff_dept_project_ids = array_column($dept_projs, 'project_id');
  }
} else {
  $staff_user_ids = [];
  $staff_dept_project_ids = [];
}

// --- Fetch ALL tasks then filter PHP-side (identical to tasks_list) ---
if ($user_info['user_type'] == 'company') {
  $all_tasks_raw = $TasksModel->where('company_id', $cid)->orderBy('is_pinned', 'DESC')->orderBy('pinned_at', 'DESC')->orderBy('task_id', 'DESC')->findAll();
} else {
  $all_tasks_raw = $TasksModel->orderBy('is_pinned', 'DESC')->orderBy('pinned_at', 'DESC')->orderBy('task_id', 'DESC')->findAll();
}

// Pre-compute dept project IDs if dept filter active
$dept_project_ids = [];
if (!empty($dept_filter)) {
  $projects_in_dept = $ProjectssModel->where('department_id', $dept_filter)->findAll();
  $dept_project_ids = array_column($projects_in_dept, 'project_id');
}

$filtered_tasks_pre_status = [];
foreach ($all_tasks_raw as $task) {
  $assigned_ids = array_map('trim', explode(',', $task['assigned_to'] ?? ''));

  if ($user_info['user_type'] == 'staff') {
    $task_in_dept = in_array($task['project_id'], $staff_dept_project_ids);
    $has_task9    = in_array('task9', staff_role_resource());

    if ($has_task9 && $department_id != 0) {
      // task9: tampilkan task dari project di dept sendiri, yang ada anggota dept di-assign
      if (!$task_in_dept) continue;
      if (!array_intersect($assigned_ids, $staff_user_ids)) continue;
    } else {
      // Tanpa task9: hanya task yang user sendiri di-assign
      if (!in_array((string)$user_info['user_id'], $assigned_ids)) continue;
    }
  }

  // Dept filter (URL param, untuk company)
  if (!empty($dept_filter) && !in_array($task['project_id'], $dept_project_ids)) continue;

  // Project filter
  if (!empty($project_filter) && $task['project_id'] != $project_filter) continue;

  $filtered_tasks_pre_status[] = $task;
}

// --- Hitung jumlah tab On Progress / Finish (dari set SEBELUM status filter, biar angkanya stabil) ---
$count_progress_tab = 0; $count_finish_tab = 0;
foreach ($filtered_tasks_pre_status as $task) {
  $p = (int) ($task['task_progress'] ?? 0);
  if ($p >= 100) { $count_finish_tab++; } else { $count_progress_tab++; }
}

// --- Performa Staff: total task & completion rate per staff (dari set sebelum status filter) ---
$staff_perf = [];
foreach ($staff_info as $s) {
  $staff_perf[$s['user_id']] = [
    'name'      => trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')) ?: '—',
    'total'     => 0,
    'completed' => 0,
  ];
}
foreach ($filtered_tasks_pre_status as $task) {
  $assigned_ids = array_map('trim', explode(',', $task['task_assignees'] ?? ''));
  $is_done = (int) ($task['task_progress'] ?? 0) >= 100;
  foreach ($assigned_ids as $aid) {
    if (isset($staff_perf[$aid])) {
      $staff_perf[$aid]['total']++;
      if ($is_done) $staff_perf[$aid]['completed']++;
    }
  }
}
// Buang staff yang nggak punya task sama sekali, urutkan dari yang paling banyak task
$staff_perf = array_filter($staff_perf, fn($s) => $s['total'] > 0);
usort($staff_perf, fn($a, $b) => $b['total'] <=> $a['total']);
$staff_perf = array_slice($staff_perf, 0, 10); // top 10 biar chart nggak sesak

// --- Terapkan status filter (On Progress / Finish) untuk set yang ditampilkan ---
$filtered_tasks = [];
foreach ($filtered_tasks_pre_status as $task) {
  $progress_val = (int) ($task['task_progress'] ?? 0);
  if ($status_filter === 'finish' && $progress_val < 100) continue;
  if ($status_filter === 'progress' && $progress_val >= 100) continue;
  $filtered_tasks[] = $task;
}

// --- Stats from full filtered set ---
$not_started = 0; $in_progress = 0; $completed = 0; $hold = 0;
foreach ($filtered_tasks as $task) {
  switch ((string)$task['task_status']) {
    case '0': $not_started++; break;
    case '1': $in_progress++; break;
    case '2': $completed++; break;
    case '4': $hold++; break;
  }
}

// --- Manual Pagination ---
$per_page_options  = [10, 25, 50];
$per_page_req      = $request->getGet('per_page');
$per_page          = ($per_page_req === 'all') ? count($filtered_tasks) : (in_array((int) $per_page_req, $per_page_options) ? (int) $per_page_req : 10);
if ($per_page < 1) $per_page = 1; // jaga-jaga kalau filtered_tasks kosong
$current_page      = max(1, (int)($request->getGet('page') ?? 1));
$offset            = ($current_page - 1) * $per_page;
$get_tasks         = array_slice($filtered_tasks, $offset, $per_page);
$total_pages       = (int)ceil(count($filtered_tasks) / $per_page);

$_all_proj = $ProjectssModel->where('company_id', $cid)->orderBy('project_id', 'DESC')->findAll();
if ($user_info['user_type'] == 'staff' && $department_id != 0) {
  $projects = array_filter($_all_proj, fn($p) => $p['department_id'] == $department_id);
  $projects = array_values($projects);
} else {
  $projects = $_all_proj;
}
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

<!-- Todo Summary -->
<?php
use App\Models\ProjecttodosModel;
$_TodoModel2  = new ProjecttodosModel();
$_TasksModel2 = new \App\Models\TasksModel();

if ($user_info['user_type'] == 'company') {
  $_vis2 = $_TasksModel2->where('company_id', $cid)->findAll();
} else {
  $_vis2_raw = $_TasksModel2->findAll();
  $_has_t9   = in_array('task9', staff_role_resource());
  $_d_uids   = $_has_t9 && $department_id != 0
    ? array_column($UsersDetailsModel->where('department_id', $department_id)->findAll(), 'user_id')
    : [$user_info['user_id']];
  $_d_pids   = $department_id != 0
    ? array_column($ProjectssModel->where('company_id', $cid)->where('department_id', $department_id)->findAll(), 'project_id')
    : [];
  $_vis2 = array_filter($_vis2_raw, function($t) use ($_d_uids, $_d_pids, $_has_t9, $department_id) {
    $aids = array_map('trim', explode(',', $t['assigned_to'] ?? ''));
    if ($_has_t9 && $department_id != 0) {
      return in_array($t['project_id'], $_d_pids) && !empty(array_intersect($aids, $_d_uids));
    }
    return in_array((string)$_d_uids[0], $aids);
  });
}
$_tids2 = array_column(array_values($_vis2), 'task_id');
$_done2 = $_pending2 = 0;
if (!empty($_tids2)) {
  foreach ($_TodoModel2->whereIn('task_id', $_tids2)->findAll() as $_t2) {
    if ($_t2['is_completed']) $_done2++; else $_pending2++;
  }
}
$_total2 = $_done2 + $_pending2;
?>
<div class="row mb-3">
  <div class="col-md-6">
    <div class="card" style="border-radius:14px;border:none;background:linear-gradient(135deg,#00b894,#55efc4);color:#fff;box-shadow:0 4px 18px rgba(0,184,148,.25);">
      <div class="card-body py-3 px-4">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div style="font-size:11px;opacity:.85;font-weight:600;letter-spacing:.5px;text-transform:uppercase;">Total Todo Selesai</div>
            <div style="font-size:34px;font-weight:800;line-height:1.1;"><?= $_done2 ?></div>
            <div style="font-size:12px;opacity:.8;">dari <?= $_total2 ?> total todo</div>
          </div>
          <i class="feather icon-check-circle" style="font-size:48px;opacity:.4;"></i>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card" style="border-radius:14px;border:none;background:linear-gradient(135deg,#fd7906,#fdcb6e);color:#fff;box-shadow:0 4px 18px rgba(253,121,6,.25);">
      <div class="card-body py-3 px-4">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div style="font-size:11px;opacity:.85;font-weight:600;letter-spacing:.5px;text-transform:uppercase;">Total Todo Belum Selesai</div>
            <div style="font-size:34px;font-weight:800;line-height:1.1;"><?= $_pending2 ?></div>
            <div style="font-size:12px;opacity:.8;">dari <?= $_total2 ?> total todo</div>
          </div>
          <i class="feather icon-clock" style="font-size:48px;opacity:.4;"></i>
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

      <ul class="nav align-items-center flex-wrap mt-2" style="gap:8px;">
        <li class="nav-item">
          <span class="text-muted mr-1" style="font-size:13px;">Status:</span>
        </li>
        <li class="nav-item">
          <button type="button" class="btn btn-sm status-pill <?= $status_filter === 'all' ? 'btn-primary active-pill' : 'btn-light' ?>" data-status-id="all" style="border-radius:20px; padding:4px 14px; font-size:13px;">
            <i class="feather icon-layers mr-1"></i> Semua
          </button>
        </li>
        <li class="nav-item">
          <button type="button" class="btn btn-sm status-pill <?= $status_filter === 'progress' ? 'btn-primary active-pill' : 'btn-light' ?>" data-status-id="progress" style="border-radius:20px; padding:4px 14px; font-size:13px;">
            <i class="feather icon-clock mr-1"></i> On Progress (<?= $count_progress_tab ?>)
          </button>
        </li>
        <li class="nav-item">
          <button type="button" class="btn btn-sm status-pill <?= $status_filter === 'finish' ? 'btn-primary active-pill' : 'btn-light' ?>" data-status-id="finish" style="border-radius:20px; padding:4px 14px; font-size:13px;">
            <i class="feather icon-check-circle mr-1"></i> Finish (<?= $count_finish_tab ?>)
          </button>
        </li>
      </ul>


    </nav>
  </div>
</div>

<div class="row mb-3">
  <div class="col-md-5">
    <div class="card h-100" style="border-radius:12px;">
      <div class="card-header bg-light"><h6 class="m-0 font-weight-bold">Progress Semua Task</h6></div>
      <div class="card-body text-center">
        <div id="tasks-progress-donut"></div>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card h-100" style="border-radius:12px;">
      <div class="card-header bg-light"><h6 class="m-0 font-weight-bold">Performa Staff (Top 10 — jumlah task & selesai)</h6></div>
      <div class="card-body">
        <div id="staff-performance-chart"></div>
        <?php if (empty($staff_perf)): ?>
          <div class="text-center text-muted py-4">Belum ada task yang di-assign ke staff.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-xl-12 col-lg-12 filter-bar">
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
    <div class="card user-profile-list">
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="table table-striped table-bordered" id="xin_table_grid">
            <thead>
              <tr>
                <th><?= lang('Dashboard.xin_title') ?></th>
                <th>Assign Member</th>
                <th><i class="feather icon-check-circle"></i> Todo</th>
                <th><?= lang('Projects.dashboard_xin_progress') ?></th>
                <th><?= lang('Projects.xin_status') ?></th>
                <th><i class="fa fa-calendar"></i> <?= lang('Projects.xin_start_date') ?></th>
                <th><i class="fa fa-calendar"></i> Sisa Hari</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($get_tasks as $r):
                $start_date = set_date_format($r['start_date']);
                $now        = strtotime(date('Y-m-d'));
                $end        = strtotime($r['end_date']);
                $diff       = $end - $now;
                $days_remaining = floor($diff / (60 * 60 * 24));
                if ($days_remaining < 0) {
                  $remaining_text = '<span class="text-danger">Terlambat ' . abs($days_remaining) . ' hari</span>';
                } elseif ($days_remaining == 0) {
                  $remaining_text = '<span class="text-danger">Hari ini</span>';
                } else {
                  $remaining_text = '<span class="text-danger">' . $days_remaining . ' hari lagi</span>';
                }

                $progress = (int)$r['task_progress'];
                if ($progress <= 20) $pc = 'bg-danger';
                elseif ($progress <= 50) $pc = 'bg-warning';
                elseif ($progress <= 75) $pc = 'bg-info';
                else $pc = 'bg-success';
                $progress_bar = '<div class="progress" style="height:10px"><div class="progress-bar '.$pc.'" role="progressbar" style="width:'.$progress.'%" aria-valuenow="'.$progress.'" aria-valuemin="0" aria-valuemax="100">'.$progress.'%</div></div>';

                $status_labels = [
                  '0' => '<span class="badge badge-light-warning">Not Started</span>',
                  '1' => '<span class="badge badge-light-primary">In Progress</span>',
                  '2' => '<span class="badge badge-light-success">Completed</span>',
                  '3' => '<span class="badge badge-light-danger">Cancelled</span>',
                  '4' => '<span class="badge badge-light-danger">On Hold</span>',
                ];
                $status = $status_labels[(string)$r['task_status']] ?? '-';

                $assigned_to     = explode(',', $r['assigned_to']);
                $task_assignees  = explode(',', $r['task_assignees'] ?? '');
                // Tampilkan nama assign member (bukan foto)
                $_assign_names = [];
                foreach ($task_assignees as $_aid) {
                  $_aid = trim($_aid);
                  if (empty($_aid)) continue;
                  $_au = $UsersModel->find($_aid);
                  if ($_au) $_assign_names[] = trim($_au['first_name'].' '.$_au['last_name']);
                }
                if (!empty($_assign_names)) {
                  $assign_member = '<div style="display:flex;flex-wrap:wrap;gap:4px;">';
                  foreach ($_assign_names as $_n) {
                    $assign_member .= '<span style="background:#ede9fe;color:#5b21b6;border-radius:20px;padding:2px 10px;font-size:11px;font-weight:600;white-space:nowrap;">'.esc($_n).'</span>';
                  }
                  $assign_member .= '</div>';
                } else {
                  $assign_member = '<span class="text-muted">-</span>';
                }

                // Todo progress
                $_PTM = new \App\Models\ProjecttodosModel();
                $_ttotal = $_PTM->where('task_id', $r['task_id'])->countAllResults();
                $_tdone  = $_PTM->where('task_id', $r['task_id'])->where('is_completed', 1)->countAllResults();
                if ($_ttotal > 0) {
                  $_tpct = round(($_tdone / $_ttotal) * 100);
                  $todo_col = '<span style="font-size:12px;font-weight:700;color:' . ($_tpct == 100 ? '#00b894' : ($_tpct > 0 ? '#4680ff' : '#94a3b8')) . ';">'
                    . $_tdone . '/' . $_ttotal . '</span>'
                    . ' <small style="color:#94a3b8;font-size:10px;">(' . $_tpct . '%)</small>';
                } else {
                  $todo_col = '<span style="color:#94a3b8;font-size:12px;">-</span>';
                }

                $is_pinned = !empty($r['is_pinned']) && $r['is_pinned'] == 1;
                if ($is_pinned) {
                  $pin_btn = '<span data-toggle="tooltip" title="Lepas Pin (Unpin)"><button type="button" class="btn btn-sm btn-warning toggle-task-pin active" data-task-id="'.uencode($r['task_id']).'" style="margin-right:2px;"><i class="fas fa-thumbtack"></i></button></span> ';
                  $pin_icon = '<button type="button" class="btn btn-xs toggle-task-pin p-0 mr-1 border-0 bg-transparent" data-task-id="'.uencode($r['task_id']).'" title="Lepas Pin" style="cursor:pointer; color:#f59e0b; vertical-align:middle;"><i class="fas fa-thumbtack"></i></button> <span class="badge badge-warning text-dark font-weight-bold mr-1" style="font-size:10px; border-radius:4px; padding:2px 5px;" title="Task ini di-pin ke paling atas"><i class="fas fa-thumbtack mr-1"></i>PIN</span> ';
                } else {
                  $pin_btn = '<span data-toggle="tooltip" title="Pin ke Paling Atas"><button type="button" class="btn btn-sm btn-light-secondary toggle-task-pin" data-task-id="'.uencode($r['task_id']).'" style="margin-right:2px;"><i class="fas fa-thumbtack" style="opacity:0.6;"></i></button></span> ';
                  $pin_icon = '<button type="button" class="btn btn-xs toggle-task-pin p-0 mr-1 border-0 bg-transparent text-muted" data-task-id="'.uencode($r['task_id']).'" title="Pin ke Paling Atas" style="cursor:pointer; opacity:0.35; vertical-align:middle;" onmouseover="this.style.opacity=1;this.style.color=\'#f59e0b\'" onmouseout="this.style.opacity=0.35;this.style.color=\'\'"><i class="fas fa-thumbtack"></i></button> ';
                }

                $view   = '<span data-toggle="tooltip" title="Detail"><a href="'.site_url('erp/task-detail').'/'.uencode($r['task_id']).'"><button type="button" class="btn btn-sm btn-light-primary"><i class="feather icon-arrow-right"></i></button></a></span>';
                $delete = (in_array('task4', staff_role_resource()) || $user_info['user_type'] == 'company')
                  ? '<span data-toggle="tooltip" title="Hapus"><button type="button" class="btn btn-sm btn-light-danger delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'.uencode($r['task_id']).'"><i class="feather icon-trash-2"></i></button></span>'
                  : '';

                // Badge
                $_badges = '';
                if (empty(trim($r['assigned_to'] ?? ''))) $_badges .= ' <span style="background:#fff3cd;color:#856404;border-radius:10px;padding:1px 7px;font-size:10px;font-weight:700;">⚠ Unassigned</span>';
                $_end_ts = strtotime($r['end_date'] ?? '');
                if ($_end_ts && $_end_ts < strtotime(date('Y-m-d')) && $r['task_status'] != 2) $_badges .= ' <span style="background:#f8d7da;color:#842029;border-radius:10px;padding:1px 7px;font-size:10px;font-weight:700;">🔴 Overdue</span>';

                $task_name_cell = $pin_icon . $r['task_name'] . $_badges . '<div class="overlay-edit">'.$pin_btn.$view.$delete.'</div>';
              ?>
              <tr>
                <td><?= $task_name_cell ?></td>
                <td><?= $assign_member ?></td>
                <td><?= $todo_col ?></td>
                <td><?= $progress_bar ?></td>
                <td><?= $status ?></td>
                <td><?= $start_date ?></td>
                <td><?= $remaining_text ?></td>
              </tr>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($get_tasks)): ?>
              <tr><td colspan="7" class="text-center">No records available</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination & Info -->
        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap">
          <div class="text-muted" style="font-size:13px;">
            <?php
            $total_count = count($filtered_tasks);
            $from = $total_count > 0 ? $offset + 1 : 0;
            $to   = min($offset + $per_page, $total_count);
            echo "Showing $from to $to of $total_count records";
            ?>
          </div>
          <ul class="pagination mb-0">
            <?php
            $base_url = site_url('erp/tasks-grid') . '?'
              . (!empty($dept_filter)    ? 'department_filter=' . $dept_filter . '&' : '')
              . (!empty($project_filter) ? 'project_filter='   . $project_filter . '&' : '')
              . (!empty($status_filter)  ? 'status_filter='    . $status_filter . '&' : '')
              . ($per_page_req           ? 'per_page='         . $per_page_req . '&' : '');
            ?>
            <li class="page-item <?= $current_page <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= $base_url ?>page=<?= $current_page - 1 ?>">&laquo;</a>
            </li>
            <?php for ($p = 1; $p <= $total_pages; $p++): ?>
              <li class="page-item <?= $p == $current_page ? 'active' : '' ?>">
                <a class="page-link" href="<?= $base_url ?>page=<?= $p ?>"><?= $p ?></a>
              </li>
            <?php endfor; ?>
            <li class="page-item <?= $current_page >= $total_pages ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= $base_url ?>page=<?= $current_page + 1 ?>">&raquo;</a>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>
<hr>
<script src="<?= base_url(); ?>/assets/js/plugins/apexcharts.min.js"></script>
<script type="text/javascript">
  $(document).ready(function() {
    // --- Chart: Progress Semua Task (donut) & Performa Staff (bar) ---
    window.addEventListener('load', function () {
      if (typeof ApexCharts === 'undefined') {
        console.error('ApexCharts belum ke-load, chart tidak bisa digambar.');
        return;
      }

      if (document.querySelector('#tasks-progress-donut')) {
        new ApexCharts(document.querySelector('#tasks-progress-donut'), {
          chart: { type: 'donut', height: 260 },
          series: [<?= $not_started ?>, <?= $in_progress ?>, <?= $completed ?>, <?= $hold ?>],
          labels: ['Not Started', 'In Progress', 'Completed', 'Hold'],
          colors: ['#a0a0a0', '#4680ff', '#1dc9b7', '#fd397a'],
          legend: { position: 'bottom' },
          dataLabels: { enabled: true }
        }).render();
      }

      <?php if (!empty($staff_perf)): ?>
        if (document.querySelector('#staff-performance-chart')) {
          new ApexCharts(document.querySelector('#staff-performance-chart'), {
            chart: { type: 'bar', height: 320, toolbar: { show: false } },
            series: [
              { name: 'Total Task', data: <?= json_encode(array_column($staff_perf, 'total')) ?> },
              { name: 'Selesai', data: <?= json_encode(array_column($staff_perf, 'completed')) ?> }
            ],
            xaxis: { categories: <?= json_encode(array_column($staff_perf, 'name')) ?> },
            colors: ['#4680ff', '#1dc9b7'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
            dataLabels: { enabled: false },
            legend: { position: 'top' }
          }).render();
        }
      <?php endif; ?>
    });

    // Init DataTable untuk grid agar ada show entries, search, pagination
    if ($('#xin_table_grid').length) {
      $('#xin_table_grid').DataTable({
        order: [],
        paging: false, // pagination beneran ditangani server (lihat blok pagination manual di bawah tabel)
        info: false,
        lengthChange: true,
        pageLength: <?= (int) $per_page ?>,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
        dom: "<'row'<'col-sm-6'l><'col-sm-6'f>>" +
             "<'row'<'col-sm-12'tr>>",
        responsive: true,
        language: { emptyTable: "No records available" }
      });

      // Dropdown "Show X entries" -> reload halaman dengan per_page baru (server-side)
      $('#xin_table_grid_length select').on('change', function () {
        var val = $(this).val();
        var perPage = (val === '-1') ? 'all' : val;
        var deptId = '<?= esc($dept_filter ?? '') ?>';
        var statusId = '<?= esc($status_filter ?? '') ?>';
        var params = [];
        if (deptId) params.push('department_filter=' + deptId);
        if (statusId) params.push('status_filter=' + statusId);
        params.push('per_page=' + perPage);
        window.location.href = "<?= site_url('erp/tasks-grid') ?>?" + params.join('&');
      });

      <?php if ($per_page_req === 'all'): ?>
        $('#xin_table_grid_length select').val('-1');
      <?php endif; ?>
    }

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

        // Auto-populate team saat project dipilih
        $('select[name="project_id"]').on('select2:select', function() {
          var projectId = $(this).val();
          if (!projectId) return;
          $.ajax({
            url: '<?= site_url("erp/tasks/get_project_members") ?>',
            type: 'GET',
            data: { project_id: projectId },
            success: function(res) {
              if (res.member_ids && res.member_ids.length > 0) {
                $teamSelect.val(res.member_ids.map(String)).trigger('change');
              }
            }
          });
        });

        // Reset select2 setelah submit
        $('#xin-form-grid').on('submit', function() {
          sessionStorage.setItem('grid_task_submitted', '1');
        });
        if (sessionStorage.getItem('grid_task_submitted') === '1') {
          sessionStorage.removeItem('grid_task_submitted');
          $teamSelect.val(null).trigger('change');
          $assignSelect.val(null).trigger('change');
          $('select[name="project_id"]').val(null).trigger('change');
        }

        // Reset tombol cancel
        $('[type="reset"]').on('click', function() {
          setTimeout(function() {
            $teamSelect.val(null).trigger('change');
            $assignSelect.val(null).trigger('change');
            $('select[name="project_id"]').val(null).trigger('change');
          }, 100);
        });

      }, 800);
    }

    // --- Task Filters Logic ---

    // Dept Pill Click
    $(document).on('click', '.dept-pill', function() {
      var deptId = $(this).data('dept-id');
      var statusId = '<?= esc($status_filter ?? '') ?>';
      var perPage = '<?= esc($per_page_req ?? '') ?>';
      var params = [];
      if (deptId) params.push('department_filter=' + deptId);
      if (statusId) params.push('status_filter=' + statusId);
      if (perPage) params.push('per_page=' + perPage);
      window.location.href = "<?= site_url('erp/tasks-grid') ?>?" + params.join('&');
    });

    // Status Pill Click
    $(document).on('click', '.status-pill', function() {
      var statusId = $(this).data('status-id');
      var deptId = '<?= esc($dept_filter ?? '') ?>';
      var perPage = '<?= esc($per_page_req ?? '') ?>';
      var params = [];
      if (deptId) params.push('department_filter=' + deptId);
      if (statusId) params.push('status_filter=' + statusId);
      if (perPage) params.push('per_page=' + perPage);
      window.location.href = "<?= site_url('erp/tasks-grid') ?>?" + params.join('&');
    });

    // Dept Select Change
    $('#filter-department-select').on('change', function() {
      var deptId = $(this).val();
      var statusId = '<?= esc($status_filter ?? '') ?>';
      var params = [];
      if (deptId) params.push('department_filter=' + deptId);
      if (statusId) params.push('status_filter=' + statusId);
      window.location.href = "<?= site_url('erp/tasks-grid') ?>?" + params.join('&');
    });

    // Function to update stats via AJAX for consistency
    function update_task_stats() {
      var deptId = '<?= $dept_filter ?>';
      $.ajax({
        url: main_url + "tasks/tasks_stats",
        type: "GET",
        data: {
          department_filter: deptId,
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

    // Handle Pin Task
    $(document).on('click', '.toggle-task-pin', function(e) {
      e.preventDefault();
      e.stopPropagation();
      var btn = $(this);
      var taskId = btn.data('task-id');
      btn.prop('disabled', true);
      $.ajax({
        url: main_url + 'tasks/toggle_pin',
        type: 'POST',
        data: {
          task_id: taskId,
          csrf_token: $('input[name="csrf_token"]').val()
        },
        dataType: 'json',
        success: function(response) {
          btn.prop('disabled', false);
          if (response.csrf_hash) {
            $('input[name="csrf_token"]').val(response.csrf_hash);
          }
          if (response.status === 'ok') {
            toastr.success(response.message);
            location.reload();
          } else {
            toastr.error(response.message || 'Gagal mengubah status pin.');
          }
        },
        error: function() {
          btn.prop('disabled', false);
          toastr.error('Terjadi kesalahan saat memproses pin.');
        }
      });
    });
  });
</script>