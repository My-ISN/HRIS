<?php

use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;
use App\Models\RentalModel;

$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$ConstantsModel = new ConstantsModel();
$RentalModel = new RentalModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$client = $UsersModel->find($usession['sup_user_id']);


$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// Get rental data based on user role

?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if (in_array('project1', staff_role_resource()) & $user_info['user_type'] == 'company') { ?>
      <li class="nav-item clickable"> <a href="<?= site_url('erp/rentals-list'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-layers"></span>
          <?= lang('Dashboard.projects'); ?>
          <div class="text-muted small">
            <?= lang('Main.xin_set_up'); ?>
            <?= lang('Dashboard.projects'); ?>
          </div>
        </a> </li>
    <?php } ?>
    <?php if (in_array('project1', staff_role_resource()) & $user_info['user_type'] == 'customer') { ?>
      <li class="nav-item clickable"> <a href="<?= site_url('erp/rentals-list'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-layers"></span>
          <?= lang('Dashboard.left_projects'); ?>
          <div class="text-muted small">
            <?= lang('Main.xin_set_up'); ?>
            <?= lang('Dashboard.left_projects'); ?>
          </div>
        </a> </li>
    <?php } ?>
    <?php if (in_array('projects_calendar', staff_role_resource()) || $user_info['user_type'] == 'company' || $user_info['user_type'] == 'customer') { ?>
      <li class="nav-item clickable"> <a href="<?= site_url('erp/projects-calendar'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
          <?= lang('Dashboard.xin_acc_calendar'); ?>
          <div class="text-muted small">
            <?= lang('Projects.xin_projects_calendar'); ?>
          </div>
        </a> </li>
    <?php } ?>
    <?php if (in_array('projects_sboard', staff_role_resource()) || $user_info['user_type'] == 'company' || $user_info['user_type'] == 'customer') { ?>
      <li class="nav-item active"> <a href="<?= site_url('erp/projects-scrum-board'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-tasks"></span>
          <?= lang('Dashboard.xin_projects_scrm_board'); ?>
          <div class="text-muted small">
            <?= lang('Main.xin_view'); ?>
            <?= lang('Projects.xin_projects_kanban_board'); ?>
          </div>
        </a> </li>
    <?php } ?>
  </ul>
</div>

<div class="form-row">
  <!-- Pending Rentals Column -->
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="fas fa-clock text-warning"></i> &nbsp;
        <?= lang('Dashboard.projects'); ?>
      </h6>
      <div class="kanban-box px-2 pt-2">
        <?php foreach ($pending_rentals as $rental):
          $client = $UsersModel->find($rental['renter_id']);
        ?>
          <div class="ui-bordered p-2 mb-2">
            <a href="<?= site_url('erp/rentals/detail/' . $rental['rental_id']) ?>" class="d-block">
              <strong><?= $client['first_name'] . ' ' . $client['last_name'] ?></strong>
            </a>
            <div class="text-muted small mt-1">
              <i class="fas fa-calendar-alt"></i>
              <?= date('d M Y', strtotime($rental['invoice_date'])) ?> -
              <?= date('d M Y', strtotime($rental['invoice_due_date'])) ?>
            </div>
            <div class="text-muted small mb-1 mt-2">
              <?= lang('Invoice Number') ?>: <?= $rental['invoice_number'] ?>
            </div>
          </div>
        <?php endforeach; ?>

        <!-- Pagination for pending rentals -->
        <div class="mt-3">
          <?= $pending_pager->links('pending_group', 'custom_pagination') ?>
        </div>
      </div>

      <?php if (in_array('rental_create', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
        <div class="card-footer text-center py-2">
          <a href="<?= site_url('erp/rentals/create') ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-plus"></i> <?= lang('Rental.xin_add_rental') ?>
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Confirmed Rentals Column -->
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="fas fa-check-circle text-primary"></i> &nbsp;
        <?= lang('Dashboard.projects'); ?>
      </h6>
      <div class="kanban-box px-2 pt-2">
        <?php foreach ($confirmed_rentals as $rental):
          $client = $UsersModel->find($rental['renter_id']);
        ?>
          <div class="ui-bordered p-2 mb-2">
            <a href="<?= site_url('erp/rentals/detail/' . $rental['rental_id']) ?>" class="d-block">
              <strong><?= $client['first_name'] . ' ' . $client['last_name'] ?></strong>
            </a>
            <div class="text-muted small mt-1">
              <i class="fas fa-calendar-alt"></i>
              <?= date('d M Y', strtotime($rental['invoice_date'])) ?> -
              <?= date('d M Y', strtotime($rental['invoice_due_date'])) ?>
            </div>
            <div class="text-muted small mb-1 mt-2">
              <?= lang('Invoice Number') ?>: <?= $rental['invoice_number'] ?>
            </div>
          </div>
        <?php endforeach; ?>
        <div class="mt-3">
          <?= $confirmed_pager->links('confirmed_group', 'custom_pagination') ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Completed Rentals Column -->
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="fas fa-check-double text-success"></i> &nbsp;
        <?= lang('Dashboard.projects'); ?>
      </h6>
      <div class="kanban-box px-2 pt-2">
        <?php foreach ($completed_rentals as $rental):
          $client = $UsersModel->find($rental['renter_id']);
        ?>
          <div class="ui-bordered p-2 mb-2">
            <a href="<?= site_url('erp/rentals/detail/' . $rental['rental_id']) ?>" class="d-block">
              <strong><?= $client['first_name'] . ' ' . $client['last_name'] ?></strong>
            </a>
            <div class="text-muted small mt-1">
              <i class="fas fa-calendar-alt"></i>
              <?= date('d M Y', strtotime($rental['invoice_date'])) ?> -
              <?= date('d M Y', strtotime($rental['invoice_due_date'])) ?>
            </div>
            <div class="text-muted small mb-1 mt-2">
              <?= lang('Invoice Number') ?>: <?= $rental['invoice_number'] ?>
            </div>
          </div>
        <?php endforeach; ?>
        <div class="mt-3">
          <?= $completed_pager->links('completed_group', 'custom_pagination') ?>
        </div>
      </div>
    </div>
  </div>
</div>