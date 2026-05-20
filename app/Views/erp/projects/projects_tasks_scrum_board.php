<?php

use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;
use App\Models\TasksModel;

$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$ConstantsModel = new ConstantsModel();
$TasksModel = new TasksModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable"> <a href="<?= site_url('erp/tasks-list'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-edit"></span>
        <?= lang('Dashboard.left_tasks'); ?>
        <div class="text-muted small">
          <?= lang('Main.xin_add'); ?>
          <?= lang('Dashboard.left_tasks'); ?>
        </div>
      </a> </li>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/tasks-calendar'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
        <?= lang('Dashboard.xin_acc_calendar'); ?>
        <div class="text-muted small">
          <?= lang('Dashboard.xin_tasks_calendar'); ?>
        </div>
      </a> </li>
    <li class="nav-item active"> <a href="<?= site_url('erp/tasks-scrum-board'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-tasks"></span>
        <?= lang('Dashboard.xin_projects_scrm_board'); ?>
        <div class="text-muted small">
          <?= lang('Main.xin_view'); ?>
          <?= lang('Dashboard.xin_tasks_sboard'); ?>
        </div>
      </a> </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<?php
// Hitung stats dari task yang sudah difilter
$_kb_completed   = count($completed_tasks);
$_kb_inprogress  = count($inprogress_tasks);
$_kb_notstarted  = count($not_started_tasks);
$_kb_hold        = count($hold_tasks);

// Hitung todo stats
$_PTM2 = new \App\Models\ProjecttodosModel();
$_all_filtered_ids = array_merge(
    array_column($not_started_tasks, 'task_id'),
    array_column($inprogress_tasks, 'task_id'),
    array_column($completed_tasks, 'task_id'),
    array_column($cancelled_tasks, 'task_id'),
    array_column($hold_tasks, 'task_id')
);
$_todo_total = 0; $_todo_done = 0;
if (!empty($_all_filtered_ids)) {
    $_all_todos2 = $_PTM2->whereIn('task_id', $_all_filtered_ids)->findAll();
    $_todo_total = count($_all_todos2);
    $_todo_done  = count(array_filter($_all_todos2, fn($t) => $t['is_completed']));
}
$_todo_pending = $_todo_total - $_todo_done;
?>

<!-- Stats Cards -->
<div class="row mb-3">
  <div class="col-md-3 col-6">
    <div class="card" style="border-radius:10px;border:none;box-shadow:0 2px 10px rgba(0,0,0,.08);">
      <div class="card-body py-3 d-flex align-items-center">
        <div style="width:48px;height:48px;border-radius:10px;background:#1de9b6;display:flex;align-items:center;justify-content:center;margin-right:12px;">
          <i class="feather icon-check" style="color:#fff;font-size:22px;"></i>
        </div>
        <div>
          <div style="font-size:22px;font-weight:800;line-height:1;"><?= $_kb_completed ?></div>
          <div style="font-size:12px;color:#94a3b8;">Total <span style="color:#1de9b6;font-weight:600;">Completed</span></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card" style="border-radius:10px;border:none;box-shadow:0 2px 10px rgba(0,0,0,.08);">
      <div class="card-body py-3 d-flex align-items-center">
        <div style="width:48px;height:48px;border-radius:10px;background:#6c5ce7;display:flex;align-items:center;justify-content:center;margin-right:12px;">
          <i class="feather icon-activity" style="color:#fff;font-size:22px;"></i>
        </div>
        <div>
          <div style="font-size:22px;font-weight:800;line-height:1;"><?= $_kb_inprogress ?></div>
          <div style="font-size:12px;color:#94a3b8;">Total <span style="color:#6c5ce7;font-weight:600;">In Progress</span></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card" style="border-radius:10px;border:none;box-shadow:0 2px 10px rgba(0,0,0,.08);">
      <div class="card-body py-3 d-flex align-items-center">
        <div style="width:48px;height:48px;border-radius:10px;background:#3ebfea;display:flex;align-items:center;justify-content:center;margin-right:12px;">
          <i class="feather icon-clock" style="color:#fff;font-size:22px;"></i>
        </div>
        <div>
          <div style="font-size:22px;font-weight:800;line-height:1;"><?= $_kb_notstarted ?></div>
          <div style="font-size:12px;color:#94a3b8;">Total <span style="color:#3ebfea;font-weight:600;">Not Started</span></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card" style="border-radius:10px;border:none;box-shadow:0 2px 10px rgba(0,0,0,.08);">
      <div class="card-body py-3 d-flex align-items-center">
        <div style="width:48px;height:48px;border-radius:10px;background:#f44236;display:flex;align-items:center;justify-content:center;margin-right:12px;">
          <i class="feather icon-users" style="color:#fff;font-size:22px;"></i>
        </div>
        <div>
          <div style="font-size:22px;font-weight:800;line-height:1;"><?= $_kb_hold ?></div>
          <div style="font-size:12px;color:#94a3b8;">Total <span style="color:#f44236;font-weight:600;">On Hold</span></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Todo Stats -->
<div class="row mb-3">
  <div class="col-md-4">
    <div class="card" style="border-radius:14px;border:none;background:linear-gradient(135deg,#6c5ce7,#a29bfe);color:#fff;box-shadow:0 4px 18px rgba(108,92,231,.25);">
      <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between">
        <div>
          <div style="font-size:11px;opacity:.85;font-weight:600;text-transform:uppercase;">Total Keseluruhan Todo</div>
          <div style="font-size:30px;font-weight:800;line-height:1.1;"><?= $_todo_total ?></div>
          <div style="font-size:12px;opacity:.8;"><?= $_todo_done ?> selesai · <?= $_todo_pending ?> belum</div>
        </div>
        <i class="feather icon-list" style="font-size:40px;opacity:.4;"></i>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card" style="border-radius:14px;border:none;background:linear-gradient(135deg,#00b894,#55efc4);color:#fff;box-shadow:0 4px 18px rgba(0,184,148,.25);">
      <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between">
        <div>
          <div style="font-size:11px;opacity:.85;font-weight:600;text-transform:uppercase;">Total Todo Selesai</div>
          <div style="font-size:30px;font-weight:800;line-height:1.1;"><?= $_todo_done ?></div>
          <div style="font-size:12px;opacity:.8;">dari <?= $_todo_total ?> total todo</div>
        </div>
        <i class="feather icon-check-circle" style="font-size:40px;opacity:.4;"></i>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card" style="border-radius:14px;border:none;background:linear-gradient(135deg,#fd7906,#fdcb6e);color:#fff;box-shadow:0 4px 18px rgba(253,121,6,.25);">
      <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between">
        <div>
          <div style="font-size:11px;opacity:.85;font-weight:600;text-transform:uppercase;">Total Todo Belum Selesai</div>
          <div style="font-size:30px;font-weight:800;line-height:1.1;"><?= $_todo_pending ?></div>
          <div style="font-size:12px;opacity:.8;">dari <?= $_todo_total ?> total todo</div>
        </div>
        <i class="feather icon-clock" style="font-size:40px;opacity:.4;"></i>
      </div>
    </div>
  </div>
</div>

<div class="row mb-3">
  <div class="col-xl-12 col-lg-12">
    <div class="card" style="border-radius:10px; border:none; box-shadow:0 2px 10px rgba(0,0,0,.08); background:#fff;">
      <div class="card-body p-2 px-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:12px;">
          <ul class="nav align-items-center flex-wrap" style="gap:8px;">
            <li class="nav-item">
              <span class="text-muted mr-1" style="font-size:13px; font-weight:600;">Filter:</span>
            </li>

            <?php if ($user_info['user_type'] == 'company'): ?>
              <li class="nav-item">
                <button type="button" class="btn btn-sm dept-pill <?= ($dept_filter == '') ? 'active-pill' : '' ?>" data-dept-id="" style="border-radius:20px; padding:4px 14px; font-size:13px;">
                  <i class="feather icon-layers mr-1"></i> Semua
                </button>
              </li>
              <?php foreach (array_slice($departments, 0, 5) as $d): ?>
                <li class="nav-item">
                  <button type="button" class="btn btn-sm dept-pill <?= ($dept_filter == $d['department_id']) ? 'active-pill' : '' ?>" data-dept-id="<?= $d['department_id'] ?>" style="border-radius:20px; padding:4px 14px; font-size:13px;">
                    <?= $d['department_name'] ?>
                  </button>
                </li>
              <?php endforeach; ?>
              <?php if (count($departments) > 5): ?>
                <li class="nav-item ml-1">
                  <select id="filter-department-select" class="form-control form-control-sm" style="min-width:160px; border-radius:20px;">
                    <option value="">— Lainnya —</option>
                    <?php foreach (array_slice($departments, 5) as $d): ?>
                      <option value="<?= $d['department_id'] ?>" <?= ($dept_filter == $d['department_id']) ? 'selected' : '' ?>><?= $d['department_name'] ?></option>
                    <?php endforeach; ?>
                  </select>
                </li>
              <?php endif; ?>
              <input type="hidden" id="filter-department" value="<?= esc($dept_filter) ?>">
              <?php if ($user_info['user_type'] == 'company' && !empty($staff_info)): ?>
              <li class="nav-item">
                <select id="filter-staff" class="form-control form-control-sm" style="min-width:160px;border-radius:20px;">
                  <option value="">Semua Staff</option>
                  <?php foreach ($staff_info as $sf): ?>
                    <option value="<?= $sf['user_id'] ?>" <?= ($staff_filter == $sf['user_id']) ? 'selected' : '' ?>>
                      <?= esc(trim($sf['first_name'].' '.$sf['last_name'])) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </li>
              <?php endif; ?>

            <?php else: ?>
              <?php
              $UsersDetailsModel = new \App\Models\UsersDetailsModel();
              $DepartmentModel = new \App\Models\DepartmentModel();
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
            
            <li class="nav-item ml-2">
              <span id="kb-overdue-badge" style="display:none;background:#f8d7da;color:#842029;border-radius:20px;padding:3px 12px;font-size:11px;font-weight:700;"></span>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="form-row">
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="ion ion-md-football text-info"></i> &nbsp;
        <?= lang('Projects.xin_not_started'); ?>
      </h6>
      <div class="kanban-box first-notstarted px-2 pt-2" id="first-notstarted" data-status="0">
        <?php foreach ($not_started_tasks as $hltask) { ?>
          <?php if ($hltask['task_status'] == 0) { ?>
            <?php
            $ol = '';
            $cc = explode(',', $hltask['assigned_to']);
            // Use '??' to check if it exists. If not, use an empty string.
            $cw = $hltask['current_worker'] ?? '';
            $iuser = 0;
            $start_date = set_date_format($hltask['start_date']);
            $end_date = set_date_format($hltask['end_date']);


            //$pedate = $this->Xin_model->set_date_format($hltask->end_date);
            // task progress
            if ($hltask['task_progress'] <= 20) {
              $progress_class = 'bg-danger';
            } else if ($hltask['task_progress'] > 20 && $hltask['task_progress'] <= 50) {
              $progress_class = 'bg-warning';
            } else if ($hltask['task_progress'] > 50 && $hltask['task_progress'] <= 75) {
              $progress_class = 'bg-info';
            } else {
              $progress_class = 'bg-success';
            }
            ?>
            <?php
            $_kb_overdue = !empty($hltask['end_date']) && strtotime($hltask['end_date']) < strtotime(date('Y-m-d')) && $hltask['task_status'] != 2;
            $_kb_badge = $_kb_overdue ? ' <span style="background:#f8d7da;color:#842029;border-radius:8px;padding:1px 6px;font-size:9px;font-weight:700;">🔴 Overdue</span>' : '';
            ?>
            <div class="ui-bordered notstarted_<?php echo $hltask['task_id']; ?> p-2 mb-2" data-id="<?php echo $hltask['task_id']; ?>" data-status="0" id="notstarted"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($hltask['task_id']); ?>" target="_blank"><?php echo $hltask['task_name']; ?></a><?= $_kb_badge ?>
              <div><small class="text-muted">
                  <?= lang('Projects.xin_completed'); ?>
                  <?php echo $hltask['task_progress']; ?>%</small></div>
              <div class="progress" style="height: 10px;">
                <div class="progress-bar progress-bar-striped <?php echo $progress_class; ?>" style="width: <?php echo $hltask['task_progress']; ?>%"></div>
              </div>
              <div class="text-muted small mb-1 mt-2">Assign Member</div>
              <div class="d-flex flex-wrap mt-1" style="gap:4px;">
                <?php
                $_colors_kb = [['#ede9fe','#5b21b6'],['#dcfce7','#166534'],['#dbeafe','#1e40af'],['#fce7f3','#9d174d'],['#fef3c7','#92400e'],['#f0f9ff','#0369a1'],['#fdf4ff','#7e22ce'],['#ecfdf5','#065f46'],['#fff1f2','#9f1239'],['#fff7ed','#9a3412'],['#eef2ff','#3730a3'],['#f0fdf4','#14532d']];
                $_asm_ids = array_filter(array_map('trim', explode(',', $hltask['task_assignees'] ?? '')));
                if (empty($_asm_ids)): ?>
                  <span class="text-muted" style="font-size:11px;">-</span>
                <?php else:
                  // Get todo stats per assignee
                  $_kb_todos = (new \App\Models\ProjecttodosModel())->where('task_id', $hltask['task_id'])->findAll();
                  $_kb_todo_stats = [];
                  foreach ($_kb_todos as $_kbt) {
                    $_uid = trim($_kbt['assigned_to'] ?? '');
                    if (!$_uid) continue;
                    if (!isset($_kb_todo_stats[$_uid])) $_kb_todo_stats[$_uid] = ['total'=>0,'done'=>0];
                    $_kb_todo_stats[$_uid]['total']++;
                    if ($_kbt['is_completed']) $_kb_todo_stats[$_uid]['done']++;
                  }
                  foreach ($_asm_ids as $_amid):
                    $_au = $UsersModel->find($_amid);
                    if (!$_au) continue;
                    $_aname = trim($_au['first_name'].' '.$_au['last_name']);
                    $_hash = 0;
                    foreach (str_split((string)$_amid) as $_ch) $_hash = ($_hash * 31 + ord($_ch)) % 999983;
                    $_c = $_colors_kb[$_hash % count($_colors_kb)];
                    // Todo pct for this user
                    $_pct_str = '';
                    if (isset($_kb_todo_stats[$_amid]) && $_kb_todo_stats[$_amid]['total'] > 0) {
                      $_d = $_kb_todo_stats[$_amid]['done']; $_t = $_kb_todo_stats[$_amid]['total'];
                      $_pct_col = $_d==$_t ? '#00b894' : ($_d>0 ? '#4680ff' : '#94a3b8');
                      $_pct_str = ' <span style="font-size:9px;font-weight:700;color:'.$_pct_col.';">'.$_d.'/'.$_t.'</span>';
                    }
                  ?>
                    <span data-uid="<?= $_amid ?>" style="background:<?= $_c[0] ?>;color:<?= $_c[1] ?>;border-radius:20px;padding:2px 10px;font-size:11px;font-weight:600;white-space:nowrap;"><?= esc($_aname) ?><?= $_pct_str ?></span>
                  <?php endforeach; endif; ?>
              </div>

            </div>
          <?php } ?>
        <?php } ?>
      </div>
      <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="card-footer text-center py-2"> <a href="<?= site_url('erp/tasks-list'); ?>" class="edit-data add-task"><?= lang('Projects.xin_add_task'); ?>
          </a> </div>
      <?php } ?>
    </div>
  </div>
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="ion ion-md-football text-info"></i> &nbsp;
        <?= lang('Projects.xin_in_progress'); ?>
      </h6>
      <div class="kanban-box first-inprogress px-2 pt-2" id="first-inprogress" data-status="1">
        <?php foreach ($inprogress_tasks as $hltask) { ?>
          <?php if ($hltask['task_status'] == 1) { ?>
            <?php
            $ol = '';
            $cc = explode(',', $hltask['assigned_to']);
            // Use '??' to check if it exists. If not, use an empty string.
            $cw = $hltask['current_worker'] ?? '';
            $iuser = 0;
            $start_date = set_date_format($hltask['start_date']);
            $end_date = set_date_format($hltask['end_date']);

            //$pedate = $this->Xin_model->set_date_format($hltask->end_date);
            // task progress
            if ($hltask['task_progress'] <= 20) {
              $progress_class = 'bg-danger';
            } else if ($hltask['task_progress'] > 20 && $hltask['task_progress'] <= 50) {
              $progress_class = 'bg-warning';
            } else if ($hltask['task_progress'] > 50 && $hltask['task_progress'] <= 75) {
              $progress_class = 'bg-info';
            } else {
              $progress_class = 'bg-success';
            }
            ?>
            <?php
            $_kb_overdue = !empty($hltask['end_date']) && strtotime($hltask['end_date']) < strtotime(date('Y-m-d')) && $hltask['task_status'] != 2;
            $_kb_badge = $_kb_overdue ? ' <span style="background:#f8d7da;color:#842029;border-radius:8px;padding:1px 6px;font-size:9px;font-weight:700;">🔴 Overdue</span>' : '';
            ?>
            <div class="ui-bordered in-progress_<?php echo $hltask['task_id']; ?> p-2 mb-2" data-id="<?php echo $hltask['task_id']; ?>" data-status="1" id="in-progress"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($hltask['task_id']); ?>" target="_blank"><?php echo $hltask['task_name']; ?></a><?= $_kb_badge ?>
              <div><small class="text-muted">
                  <?= lang('Projects.xin_completed'); ?>
                  <?php echo $hltask['task_progress']; ?>%</small></div>
              <div class="progress" style="height: 10px;">
                <div class="progress-bar progress-bar-striped <?php echo $progress_class; ?>" style="width: <?php echo $hltask['task_progress']; ?>%"></div>
              </div>
              <div class="text-muted small mb-1 mt-2">Assign Member</div>
              <div class="d-flex flex-wrap mt-1" style="gap:4px;">
                <?php
                $_asm_ids = array_filter(array_map('trim', explode(',', $hltask['task_assignees'] ?? '')));
                if (empty($_asm_ids)): ?>
                  <span class="text-muted" style="font-size:11px;">-</span>
                <?php else:
                  foreach ($_asm_ids as $_amid):
                    $_au = $UsersModel->find($_amid);
                    if (!$_au) continue;
                    $_aname = trim($_au['first_name'].' '.$_au['last_name']);
                    $_aphoto = $_au['profile_photo'] ?? '';
                    if (empty($_aphoto) || in_array($_aphoto, ['default.png','default/perbaiki_profilmu2.jpg'])):
                      $_asrc = 'https://ui-avatars.com/api/?name='.urlencode($_aname).'&background=random&color=fff&rounded=true&size=36';
                    elseif (strpos($_aphoto,'http')===0):
                      $_asrc = $_aphoto;
                    else:
                      $_asrc = site_url('uploads/users/thumb/'.$_aphoto);
                    endif;
                  ?>
                    <img src="<?= $_asrc ?>" title="<?= esc($_aname) ?>"
                      onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($_aname) ?>&background=random&color=fff&rounded=true&size=36'"
                      style="width:30px;height:30px;border-radius:50%;object-fit:cover;border:2px solid #fff;box-shadow:0 1px 3px rgba(0,0,0,.2);">
                  <?php endforeach; endif; ?>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_in_progress'); ?>
              </div>
              <div class="d-flex align-items-center mt-1">
                <?= multi_user_profile_photo(is_array($cw) ? $cw : [$cw]); ?>
              </div>
            </div>
          <?php } ?>
        <?php } ?>
      </div>
      <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="card-footer text-center py-2"> <a href="<?= site_url('erp/tasks-list'); ?>" class="edit-data add-task"><?= lang('Projects.xin_add_task'); ?>
          </a> </div>
      <?php } ?>
    </div>
  </div>
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="ion ion-md-football text-info"></i> &nbsp;
        <?= lang('Projects.xin_completed'); ?>
      </h6>
      <div class="kanban-box first-completed px-2 pt-2" id="first-completed" data-status="2">
        <?php foreach ($completed_tasks as $hltask) { ?>
          <?php if ($hltask['task_status'] == 2) { ?>
            <?php
            $ol = '';
            $cc = explode(',', $hltask['assigned_to']);
            // Use '??' to check if it exists. If not, use an empty string.
            $cw = $hltask['current_worker'] ?? '';
            $iuser = 0;
            $start_date = set_date_format($hltask['start_date']);
            $end_date = set_date_format($hltask['end_date']);

            //$pedate = $this->Xin_model->set_date_format($hltask->end_date);
            // task progress
            if ($hltask['task_progress'] <= 20) {
              $progress_class = 'bg-danger';
            } else if ($hltask['task_progress'] > 20 && $hltask['task_progress'] <= 50) {
              $progress_class = 'bg-warning';
            } else if ($hltask['task_progress'] > 50 && $hltask['task_progress'] <= 75) {
              $progress_class = 'bg-info';
            } else {
              $progress_class = 'bg-success';
            }
            ?>
            <?php $_kb_badge = ''; ?>
            <div class="ui-bordered complete_<?php echo $hltask['task_id']; ?> p-2 mb-2" data-id="<?php echo $hltask['task_id']; ?>" data-status="2" id="complete"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($hltask['task_id']); ?>" target="_blank"><?php echo $hltask['task_name']; ?></a>
              <div><small class="text-muted">
                  <?= lang('Projects.xin_completed'); ?>
                  <?php echo $hltask['task_progress']; ?>%</small></div>
              <div class="progress" style="height: 10px;">
                <div class="progress-bar progress-bar-striped <?php echo $progress_class; ?>" style="width: <?php echo $hltask['task_progress']; ?>%"></div>
              </div>
              <div class="text-muted small mb-1 mt-2">Assign Member</div>
              <div class="d-flex flex-wrap mt-1" style="gap:4px;">
                <?php
                $_asm_ids = array_filter(array_map('trim', explode(',', $hltask['task_assignees'] ?? '')));
                if (empty($_asm_ids)): ?>
                  <span class="text-muted" style="font-size:11px;">-</span>
                <?php else:
                  foreach ($_asm_ids as $_amid):
                    $_au = $UsersModel->find($_amid);
                    if (!$_au) continue;
                    $_aname = trim($_au['first_name'].' '.$_au['last_name']);
                    $_aphoto = $_au['profile_photo'] ?? '';
                    if (empty($_aphoto) || in_array($_aphoto, ['default.png','default/perbaiki_profilmu2.jpg'])):
                      $_asrc = 'https://ui-avatars.com/api/?name='.urlencode($_aname).'&background=random&color=fff&rounded=true&size=36';
                    elseif (strpos($_aphoto,'http')===0):
                      $_asrc = $_aphoto;
                    else:
                      $_asrc = site_url('uploads/users/thumb/'.$_aphoto);
                    endif;
                  ?>
                    <img src="<?= $_asrc ?>" title="<?= esc($_aname) ?>"
                      onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($_aname) ?>&background=random&color=fff&rounded=true&size=36'"
                      style="width:30px;height:30px;border-radius:50%;object-fit:cover;border:2px solid #fff;box-shadow:0 1px 3px rgba(0,0,0,.2);">
                  <?php endforeach; endif; ?>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_completed'); ?>
              </div>
              <div class="d-flex align-items-center mt-1">
                <?= multi_user_profile_photo(is_array($cw) ? $cw : [$cw]); ?>
              </div>
            </div>
          <?php } ?>
        <?php } ?>
      </div>
      <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="card-footer text-center py-2"> <a href="<?= site_url('erp/tasks-list'); ?>" class="edit-data add-task"><?= lang('Projects.xin_add_task'); ?>
          </a> </div>
      <?php } ?>
    </div>
  </div>
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="ion ion-md-football text-info"></i> &nbsp;
        <?= lang('Projects.xin_project_cancelled'); ?>
      </h6>
      <div class="kanban-box first-cancelled px-2 pt-2" id="first-cancelled" data-status="3">
        <?php foreach ($cancelled_tasks as $hltask) { ?>
          <?php if ($hltask['task_status'] == 3) { ?>
            <?php
            $ol = '';
            $cc = explode(',', $hltask['assigned_to']);
            // Use '??' to check if it exists. If not, use an empty string.
            $cw = $hltask['current_worker'] ?? '';
            $iuser = 0;
            $start_date = set_date_format($hltask['start_date']);
            $end_date = set_date_format($hltask['end_date']);
            // task progress
            if ($hltask['task_progress'] <= 20) {
              $progress_class = 'bg-danger';
            } else if ($hltask['task_progress'] > 20 && $hltask['task_progress'] <= 50) {
              $progress_class = 'bg-warning';
            } else if ($hltask['task_progress'] > 50 && $hltask['task_progress'] <= 75) {
              $progress_class = 'bg-info';
            } else {
              $progress_class = 'bg-success';
            }
            ?>
            <?php
            $_kb_overdue = !empty($hltask['end_date']) && strtotime($hltask['end_date']) < strtotime(date('Y-m-d')) && $hltask['task_status'] != 2;
            $_kb_badge = $_kb_overdue ? ' <span style="background:#f8d7da;color:#842029;border-radius:8px;padding:1px 6px;font-size:9px;font-weight:700;">🔴 Overdue</span>' : '';
            ?>
            <div class="ui-bordered cancelled_<?php echo $hltask['task_id']; ?> p-2 mb-2" data-id="<?php echo $hltask['task_id']; ?>" data-status="3" id="cancelled"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($hltask['task_id']); ?>" target="_blank"><?php echo $hltask['task_name']; ?></a><?= $_kb_badge ?>
              <div><small class="text-muted">
                  <?= lang('Projects.xin_completed'); ?>
                  <?php echo $hltask['task_progress']; ?>%</small></div>
              <div class="progress" style="height: 10px;">
                <div class="progress-bar progress-bar-striped <?php echo $progress_class; ?>" style="width: <?php echo $hltask['task_progress']; ?>%"></div>
              </div>
              <div class="text-muted small mb-1 mt-2">Assign Member</div>
              <div class="d-flex flex-wrap mt-1" style="gap:4px;">
                <?php
                $_asm_ids = array_filter(array_map('trim', explode(',', $hltask['task_assignees'] ?? '')));
                if (empty($_asm_ids)): ?>
                  <span class="text-muted" style="font-size:11px;">-</span>
                <?php else:
                  foreach ($_asm_ids as $_amid):
                    $_au = $UsersModel->find($_amid);
                    if (!$_au) continue;
                    $_aname = trim($_au['first_name'].' '.$_au['last_name']);
                    $_aphoto = $_au['profile_photo'] ?? '';
                    if (empty($_aphoto) || in_array($_aphoto, ['default.png','default/perbaiki_profilmu2.jpg'])):
                      $_asrc = 'https://ui-avatars.com/api/?name='.urlencode($_aname).'&background=random&color=fff&rounded=true&size=36';
                    elseif (strpos($_aphoto,'http')===0):
                      $_asrc = $_aphoto;
                    else:
                      $_asrc = site_url('uploads/users/thumb/'.$_aphoto);
                    endif;
                  ?>
                    <img src="<?= $_asrc ?>" title="<?= esc($_aname) ?>"
                      onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($_aname) ?>&background=random&color=fff&rounded=true&size=36'"
                      style="width:30px;height:30px;border-radius:50%;object-fit:cover;border:2px solid #fff;box-shadow:0 1px 3px rgba(0,0,0,.2);">
                  <?php endforeach; endif; ?>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_project_cancelled'); ?>
              </div>
              <div class="d-flex align-items-center mt-1">
                <?= multi_user_profile_photo(is_array($cw) ? $cw : [$cw]); ?>
              </div>
            </div>
          <?php } ?>
        <?php } ?>
      </div>
      <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="card-footer text-center py-2"> <a href="<?= site_url('erp/tasks-list'); ?>" class="edit-data add-task"><?= lang('Projects.xin_add_task'); ?>
          </a> </div>
      <?php } ?>
    </div>
  </div>
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="ion ion-md-football text-info"></i> &nbsp;
        <?= lang('Projects.xin_project_hold'); ?>
      </h6>
      <div class="kanban-box first-hold px-2 pt-2" id="first-hold" data-status="4">
        <?php foreach ($hold_tasks as $hltask) { ?>
          <?php if ($hltask['task_status'] == 4) { ?>
            <?php
            $ol = '';
            $cc = explode(',', $hltask['assigned_to']);
            // Use '??' to check if it exists. If not, use an empty string.
            $cw = $hltask['current_worker'] ?? '';
            $iuser = 0;
            $start_date = set_date_format($hltask['start_date']);
            $end_date = set_date_format($hltask['end_date']);

            //$pedate = $this->Xin_model->set_date_format($hltask->end_date);
            // task progress
            if ($hltask['task_progress'] <= 20) {
              $progress_class = 'bg-danger';
            } else if ($hltask['task_progress'] > 20 && $hltask['task_progress'] <= 50) {
              $progress_class = 'bg-warning';
            } else if ($hltask['task_progress'] > 50 && $hltask['task_progress'] <= 75) {
              $progress_class = 'bg-info';
            } else {
              $progress_class = 'bg-success';
            }
            ?>
            <?php
            $_kb_overdue = !empty($hltask['end_date']) && strtotime($hltask['end_date']) < strtotime(date('Y-m-d')) && $hltask['task_status'] != 2;
            $_kb_badge = $_kb_overdue ? ' <span style="background:#f8d7da;color:#842029;border-radius:8px;padding:1px 6px;font-size:9px;font-weight:700;">🔴 Overdue</span>' : '';
            ?>
            <div class="ui-bordered hold_<?php echo $hltask['task_id']; ?> p-2 mb-2" data-id="<?php echo $hltask['task_id']; ?>" data-status="4" id="hold"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($hltask['task_id']); ?>" target="_blank"><?php echo $hltask['task_name']; ?></a><?= $_kb_badge ?>
              <div><small class="text-muted">
                  <?= lang('Projects.xin_completed'); ?>
                  <?php echo $hltask['task_progress']; ?>%</small></div>
              <div class="progress" style="height: 10px;">
                <div class="progress-bar progress-bar-striped <?php echo $progress_class; ?>" style="width: <?php echo $hltask['task_progress']; ?>%"></div>
              </div>
              <div class="text-muted small mb-1 mt-2">Assign Member</div>
              <div class="d-flex flex-wrap mt-1" style="gap:4px;">
                <?php
                $_asm_ids = array_filter(array_map('trim', explode(',', $hltask['task_assignees'] ?? '')));
                if (empty($_asm_ids)): ?>
                  <span class="text-muted" style="font-size:11px;">-</span>
                <?php else:
                  foreach ($_asm_ids as $_amid):
                    $_au = $UsersModel->find($_amid);
                    if (!$_au) continue;
                    $_aname = trim($_au['first_name'].' '.$_au['last_name']);
                    $_aphoto = $_au['profile_photo'] ?? '';
                    if (empty($_aphoto) || in_array($_aphoto, ['default.png','default/perbaiki_profilmu2.jpg'])):
                      $_asrc = 'https://ui-avatars.com/api/?name='.urlencode($_aname).'&background=random&color=fff&rounded=true&size=36';
                    elseif (strpos($_aphoto,'http')===0):
                      $_asrc = $_aphoto;
                    else:
                      $_asrc = site_url('uploads/users/thumb/'.$_aphoto);
                    endif;
                  ?>
                    <img src="<?= $_asrc ?>" title="<?= esc($_aname) ?>"
                      onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($_aname) ?>&background=random&color=fff&rounded=true&size=36'"
                      style="width:30px;height:30px;border-radius:50%;object-fit:cover;border:2px solid #fff;box-shadow:0 1px 3px rgba(0,0,0,.2);">
                  <?php endforeach; endif; ?>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_project_hold'); ?>
              </div>
              <div class="d-flex align-items-center mt-1">
                <?= multi_user_profile_photo(is_array($cw) ? $cw : [$cw]); ?>
              </div>
            </div>
          <?php } ?>
        <?php } ?>
      </div>
      <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="card-footer text-center py-2"> <a href="<?= site_url('erp/tasks-list'); ?>" class="edit-data add-task"><?= lang('Projects.xin_add_task'); ?>
          </a> </div>
      <?php } ?>
    </div>
  </div>
</div>

<style>
.kanban-pagination {
  display: flex;
  justify-content: center;
  align-items: center;
  flex-wrap: wrap;
  gap: 4px;
  padding: 8px 6px;
  border-top: 1px solid #e9ecef;
  background: #f8f9fa;
  border-radius: 0 0 8px 8px;
}
.kanban-pagination button {
  padding: 2px 8px;
  font-size: 11px;
  border: 1px solid #dee2e6;
  background: #fff;
  border-radius: 20px;
  cursor: pointer;
  color: #6c757d;
  min-width: 28px;
  line-height: 1.6;
  transition: all 0.15s;
}
.kanban-pagination button:hover:not(:disabled) {
  background: #5e72e4;
  color: #fff;
  border-color: #5e72e4;
}
.kanban-pagination button.active {
  background: #5e72e4;
  color: #fff;
  border-color: #5e72e4;
  font-weight: 700;
}
.kanban-pagination button:disabled {
  opacity: 0.3;
  cursor: not-allowed;
}
.kanban-page-info {
  font-size: 10px;
  color: #8898aa;
  white-space: nowrap;
  padding: 0 4px;
}

/* Department Pills Styling */
.dept-pill {
  background: #f8f9fa;
  color: #495057;
  border: 1px solid #ced4da;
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
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {

  // Count overdue
  var overdueCount = document.querySelectorAll('.🔴, [style*="f8d7da"]').length;
  // Count by checking overdue badges
  var allBadges = document.querySelectorAll('span[style*="f8d7da"]');
  if (allBadges.length > 0) {
    var badge = document.getElementById('kb-overdue-badge');
    if (badge) {
      badge.style.display = 'inline-block';
      badge.textContent = '🔴 ' + allBadges.length + ' Task Overdue';
    }
  }

  const PER_PAGE = 5;

  const columns = [
    { boxId: 'first-notstarted' },
    { boxId: 'first-inprogress' },
    { boxId: 'first-completed'  },
    { boxId: 'first-cancelled'  },
    { boxId: 'first-hold'       },
  ];

  columns.forEach(function(col) {
    var box = document.getElementById(col.boxId);
    if (!box) return;

    var cards = Array.from(box.querySelectorAll('.ui-bordered'));
    var total = cards.length;

    // Badge jumlah task di header kolom
    var header = box.closest('.card') ? box.closest('.card').querySelector('.card-header') : null;
    if (header) {
      var badge = document.createElement('span');
      badge.className = 'badge badge-pill badge-light float-right';
      badge.style.cssText = 'font-size:12px;font-weight:700;margin-top:2px;';
      badge.textContent = total;
      header.appendChild(badge);
    }

    if (total <= PER_PAGE) return;

    var currentPage = 1;
    var totalPages  = Math.ceil(total / PER_PAGE);

    // Pagination di DALAM box kanban
    var paginationDiv = document.createElement('div');
    paginationDiv.className = 'kanban-pagination';
    box.appendChild(paginationDiv);

    function showPage(page) {
      currentPage = page;
      var start = (page - 1) * PER_PAGE;
      var end   = start + PER_PAGE;
      cards.forEach(function(card, idx) {
        card.style.display = (idx >= start && idx < end) ? '' : 'none';
      });
      renderPagination();
    }

    function renderPagination() {
      paginationDiv.innerHTML = '';

      var prev = document.createElement('button');
      prev.innerHTML = '&laquo;';
      prev.disabled  = (currentPage === 1);
      prev.addEventListener('click', function(e) { e.preventDefault(); if (currentPage > 1) showPage(currentPage - 1); });
      paginationDiv.appendChild(prev);

      var startPage = Math.max(1, currentPage - 2);
      var endPage   = Math.min(totalPages, startPage + 4);
      if (endPage - startPage < 4) startPage = Math.max(1, endPage - 4);

      for (var p = startPage; p <= endPage; p++) {
        (function(pg) {
          var btn = document.createElement('button');
          btn.textContent = pg;
          if (pg === currentPage) btn.classList.add('active');
          btn.addEventListener('click', function(e) { e.preventDefault(); showPage(pg); });
          paginationDiv.appendChild(btn);
        })(p);
      }

      var next = document.createElement('button');
      next.innerHTML = '&raquo;';
      next.disabled  = (currentPage === totalPages);
      next.addEventListener('click', function(e) { e.preventDefault(); if (currentPage < totalPages) showPage(currentPage + 1); });
      paginationDiv.appendChild(next);

      var info = document.createElement('span');
      info.className   = 'kanban-page-info';
      var s  = (currentPage - 1) * PER_PAGE + 1;
      var e2 = Math.min(currentPage * PER_PAGE, total);
      info.textContent = s + '–' + e2 + ' / ' + total;
      paginationDiv.appendChild(info);
    }

    showPage(1);
  });
});
</script>

<script>
// Disable drag & drop dari employees.js — status berubah via todo list
document.addEventListener('DOMContentLoaded', function() {
  // Remove draggable dari semua card
  document.querySelectorAll('.ui-bordered').forEach(function(card) {
    card.setAttribute('draggable', 'false');
    card.style.cursor = 'default';
  });
  // Override jQuery UI sortable kalau ada
  if (typeof $ !== 'undefined') {
    setTimeout(function() {
      $('.kanban-box').each(function() {
        try { $(this).sortable('disable'); } catch(e) {}
      });
    }, 500);
  }

  // Department pills filter — redirect dengan param
  document.querySelectorAll('.dept-pill').forEach(function(pill) {
    pill.addEventListener('click', function() {
      var deptId = this.getAttribute('data-dept-id');
      var url = new URL(window.location.href);
      if (deptId) {
        url.searchParams.set('department_filter', deptId);
      } else {
        url.searchParams.delete('department_filter');
      }
      window.location.href = url.toString();
    });
  });

  // Department select filter (Lainnya dropdown) — redirect dengan param
  var deptSelect = document.getElementById('filter-department-select');
  if (deptSelect) {
    deptSelect.addEventListener('change', function() {
      var url = new URL(window.location.href);
      if (this.value) {
        url.searchParams.set('department_filter', this.value);
      } else {
        url.searchParams.delete('department_filter');
      }
      window.location.href = url.toString();
    });
  }

  // Staff filter — redirect dengan param
  var staffSel = document.getElementById('filter-staff');
  if (staffSel) {
    staffSel.addEventListener('change', function() {
      var url = new URL(window.location.href);
      if (this.value) {
        url.searchParams.set('staff_filter', this.value);
      } else {
        url.searchParams.delete('staff_filter');
      }
      window.location.href = url.toString();
    });
  }
});
</script>
