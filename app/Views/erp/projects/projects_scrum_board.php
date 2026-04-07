<?php

use App\Models\UsersModel;

$UsersModel = new UsersModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

$priority_labels = [
    'low'    => ['label' => 'Low',    'class' => 'badge-light-success'],
    'medium' => ['label' => 'Medium', 'class' => 'badge-light-warning'],
    'high'   => ['label' => 'High',   'class' => 'badge-light-danger'],
];
?>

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
