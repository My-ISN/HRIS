<?php

use App\Models\UsersModel;

$UsersModel = new UsersModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

$priority_labels = [
    1 => ['label' => 'Highest', 'class' => 'badge-light-danger'],
    2 => ['label' => 'High',    'class' => 'badge-light-danger'],
    3 => ['label' => 'Normal',  'class' => 'badge-light-primary'],
    4 => ['label' => 'Low',     'class' => 'badge-light-success'],
];
?>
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
.kanban-box {
    min-height: 200px;
}
</style>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if (in_array('project1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <li class="nav-item clickable">
        <a href="<?= site_url('erp/projects-list'); ?>" class="mb-3 nav-link">
          <span class="sw-done-icon feather icon-check-circle"></span>
          <span class="sw-icon feather icon-layers"></span>
          <?= lang('Dashboard.projects'); ?>
          <div class="text-muted small"><?= lang('Main.xin_set_up'); ?> <?= lang('Dashboard.projects'); ?></div>
        </a>
      </li>
    <?php } ?>
    <?php if (in_array('projects_calendar', staff_role_resource()) || $user_info['user_type'] == 'company' || $user_info['user_type'] == 'customer') { ?>
      <li class="nav-item clickable">
        <a href="<?= site_url('erp/projects-calendar'); ?>" class="mb-3 nav-link">
          <span class="sw-done-icon feather icon-check-circle"></span>
          <span class="sw-icon feather icon-calendar"></span>
          <?= lang('Dashboard.xin_acc_calendar'); ?>
          <div class="text-muted small"><?= lang('Projects.xin_projects_calendar'); ?></div>
        </a>
      </li>
    <?php } ?>
    <?php if (in_array('projects_sboard', staff_role_resource()) || $user_info['user_type'] == 'company' || $user_info['user_type'] == 'customer') { ?>
      <li class="nav-item active">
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

<!-- Filter Bar -->
<div class="row mt-3 mb-2">
  <div class="col-md-12">
    <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
      <span class="text-muted mr-1" style="font-size:13px;">Filter:</span>
      <?php if ($user_info['user_type'] == 'company'): ?>
        <a href="<?= site_url('erp/projects-scrum-board') ?>" class="btn btn-sm dept-pill <?= ($dept_filter == 0) ? 'active-pill' : '' ?>" style="border-radius:20px; padding:4px 14px; font-size:13px;">
          <i class="feather icon-layers mr-1"></i> Semua
        </a>
        <?php foreach ($departments as $d): ?>
        <a href="<?= site_url('erp/projects-scrum-board') ?>?dept_id=<?= $d['department_id'] ?>" class="btn btn-sm dept-pill <?= ($dept_filter == $d['department_id']) ? 'active-pill' : '' ?>" style="border-radius:20px; padding:4px 14px; font-size:13px;">
          <?= $d['department_name'] ?>
        </a>
        <?php endforeach; ?>
      <?php else: ?>
        <?php $staff_dept_name = $departments[0]['department_name'] ?? '-'; ?>
        <span class="badge" style="background:#4680ff; color:#fff; border-radius:20px; padding:6px 14px; font-size:13px; font-weight:500;">
          <i class="feather icon-briefcase mr-1"></i> <?= $staff_dept_name ?>
        </span>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="form-row mt-3">

  <!-- Not Started Column -->
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="fas fa-clock text-warning"></i> &nbsp; Not Started</h6>
      <div class="kanban-box px-2 pt-2">
        <?php if (!empty($pending_projects)): ?>
          <?php foreach ($pending_projects as $project): ?>
            <?php
              $assigned = !empty($project['assigned_to']) ? $UsersModel->find($project['assigned_to']) : null;
              $prio = $priority_labels[$project['priority']] ?? ['label' => ucfirst((string)$project['priority']), 'class' => 'badge-light-secondary'];
            ?>
            <div class="ui-bordered p-2 mb-2">
              <a href="<?= site_url('erp/projects-detail/' . $project['project_id']) ?>" class="d-block">
                <strong><?= esc($project['title']) ?></strong>
              </a>
              <div class="mt-1">
                <span class="badge <?= $prio['class'] ?>"><?= $prio['label'] ?></span>
              </div>
              <div class="text-muted small mt-1">
                <i class="fas fa-calendar-alt"></i>
                <?= date('d M Y', strtotime($project['start_date'])) ?> -
                <?= date('d M Y', strtotime($project['end_date'])) ?>
              </div>
              <?php if ($assigned): ?>
                <div class="text-muted small mt-1">
                  <i class="fas fa-user"></i> <?= esc($assigned['first_name'] . ' ' . $assigned['last_name']) ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-muted text-center small py-2">No projects</p>
        <?php endif; ?>
        <div class="mt-3"><?= $pending_pager->links('pending_group', 'custom_pagination') ?></div>
      </div>
      <?php if (in_array('project2', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
        <div class="card-footer text-center py-2">
          <a href="<?= site_url('erp/projects-create') ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-plus"></i> Add Project
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- In Progress Column -->
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="fas fa-spinner text-primary"></i> &nbsp; In Progress</h6>
      <div class="kanban-box px-2 pt-2">
        <?php if (!empty($inprogress_projects)): ?>
          <?php foreach ($inprogress_projects as $project): ?>
            <?php
              $assigned = !empty($project['assigned_to']) ? $UsersModel->find($project['assigned_to']) : null;
              $prio = $priority_labels[$project['priority']] ?? ['label' => ucfirst((string)$project['priority']), 'class' => 'badge-light-secondary'];
            ?>
            <div class="ui-bordered p-2 mb-2">
              <a href="<?= site_url('erp/projects-detail/' . $project['project_id']) ?>" class="d-block">
                <strong><?= esc($project['title']) ?></strong>
              </a>
              <div class="mt-1">
                <span class="badge <?= $prio['class'] ?>"><?= $prio['label'] ?></span>
                <?php if (!empty($project['project_progress'])): ?>
                  <span class="badge badge-light-info"><?= $project['project_progress'] ?>%</span>
                <?php endif; ?>
              </div>
              <div class="text-muted small mt-1">
                <i class="fas fa-calendar-alt"></i>
                <?= date('d M Y', strtotime($project['start_date'])) ?> -
                <?= date('d M Y', strtotime($project['end_date'])) ?>
              </div>
              <?php if ($assigned): ?>
                <div class="text-muted small mt-1">
                  <i class="fas fa-user"></i> <?= esc($assigned['first_name'] . ' ' . $assigned['last_name']) ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-muted text-center small py-2">No projects</p>
        <?php endif; ?>
        <div class="mt-3"><?= $inprogress_pager->links('inprogress_group', 'custom_pagination') ?></div>
      </div>
    </div>
  </div>

  <!-- Completed Column -->
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="fas fa-check-double text-success"></i> &nbsp; Completed</h6>
      <div class="kanban-box px-2 pt-2">
        <?php if (!empty($completed_projects)): ?>
          <?php foreach ($completed_projects as $project): ?>
            <?php
              $assigned = !empty($project['assigned_to']) ? $UsersModel->find($project['assigned_to']) : null;
              $prio = $priority_labels[$project['priority']] ?? ['label' => ucfirst((string)$project['priority']), 'class' => 'badge-light-secondary'];
            ?>
            <div class="ui-bordered p-2 mb-2">
              <a href="<?= site_url('erp/projects-detail/' . $project['project_id']) ?>" class="d-block">
                <strong><?= esc($project['title']) ?></strong>
              </a>
              <div class="mt-1">
                <span class="badge <?= $prio['class'] ?>"><?= $prio['label'] ?></span>
              </div>
              <div class="text-muted small mt-1">
                <i class="fas fa-calendar-alt"></i>
                <?= date('d M Y', strtotime($project['start_date'])) ?> -
                <?= date('d M Y', strtotime($project['end_date'])) ?>
              </div>
              <?php if ($assigned): ?>
                <div class="text-muted small mt-1">
                  <i class="fas fa-user"></i> <?= esc($assigned['first_name'] . ' ' . $assigned['last_name']) ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-muted text-center small py-2">No projects</p>
        <?php endif; ?>
        <div class="mt-3"><?= $completed_pager->links('completed_group', 'custom_pagination') ?></div>
      </div>
    </div>
  </div>

</div>
