<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\RentalModel;

$SystemModel = new SystemModel();
$UsersModel  = new UsersModel();
$RentalModel = new RentalModel();

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user_info  = $UsersModel->find($usession['sup_user_id']);

// Get rental data
if ($user_info['user_type'] == 'staff') {
  $rentals = $RentalModel->where('renter_id', $usession['sup_user_id'])->paginate(9);
  $total_rentals = $RentalModel->where('renter_id', $usession['sup_user_id'])->countAllResults();
  $pending = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'pending')->countAllResults();
  $confirmed = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'confirmed')->countAllResults();
  $completed = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'completed')->countAllResults();
} else {
  $rentals = $RentalModel->paginate(9);
  $total_rentals = $RentalModel->countAllResults();
  $pending = $RentalModel->where('status', 'pending')->countAllResults();
  $confirmed = $RentalModel->where('status', 'confirmed')->countAllResults();
  $completed = $RentalModel->where('status', 'completed')->countAllResults();
}

// Paths for file_ktp uploads
$thumbPath   = FCPATH . 'uploads/rentals/';
$thumbUrl    = base_url('uploads/rentals/');
$placeholder = base_url('assets/images/placeholder.png');

?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if (in_array('project1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <li class="nav-item active"> <a href="<?= site_url('erp/rentals-list'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-layers"></span>
          <?= lang('Dashboard.left_projects'); ?>
          <div class="text-muted small">
            <?= lang('Main.xin_set_up'); ?>
            <?= lang('Dashboard.left_projects'); ?>
          </div>
        </a> </li>
    <?php } ?>
    <?php if (in_array('projects_calendar', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <li class="nav-item clickable"> <a href="<?= site_url('erp/projects-calendar'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
          <?= lang('Dashboard.xin_acc_calendar'); ?>
          <div class="text-muted small">
            <?= lang('Projects.xin_projects_calendar'); ?>
          </div>
        </a> </li>
    <?php } ?>
    <?php if (in_array('projects_sboard', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <li class="nav-item clickable"> <a href="<?= site_url('erp/projects-scrum-board'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-tasks"></span>
          <?= lang('Dashboard.xin_projects_scrm_board'); ?>
          <div class="text-muted small">
            <?= lang('Main.xin_view'); ?>
            <?= lang('Projects.xin_projects_kanban_board'); ?>
          </div>
        </a> </li>
    <?php } ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<!-- Dashboard Cards -->
<div class="row">
  <div class="col-xl-3 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-primary border-feed"><i class="fas fa-list f-40"></i></div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10"><?= $total_rentals ?></h2>
              <p class="text-muted m-0">Total Rentals</p>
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
          <div class="col-4 bg-warning border-feed"><i class="fas fa-clock f-40"></i></div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10"><?= $pending ?></h2>
              <p class="text-muted m-0">Pending Rentals</p>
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
          <div class="col-4 bg-info border-feed"><i class="fas fa-check f-40"></i></div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10"><?= $confirmed ?></h2>
              <p class="text-muted m-0">Confirmed Rentals</p>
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
          <div class="col-4 bg-success border-feed"><i class="fas fa-check-circle f-40"></i></div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10"><?= $completed ?></h2>
              <p class="text-muted m-0">Completed Rentals</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- Simple-DataTables CSS/JS -->
<link rel="stylesheet"
  href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" />
<script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" defer></script>
<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div class="card user-profile-list">
      <div class="card-header">
        <h5>List Rentals</h5>
        <div class="card-header-right">
          <a href="<?= site_url('erp/rentals-grid') ?>" class="btn btn-sm btn-primary btn-icon">
            <i class="fas fa-th-large"></i>
          </a>
          <a href="<?= site_url('erp/rentals/create') ?>" class="btn btn-sm btn-primary m-0">
            <i data-feather="plus"></i> Add New Rental
          </a>
        </div>
      </div>
      <div class="table-responsive">
        <table id="xin_tableRentPlan" class="table table-striped table-bordered">
          <thead>
            <tr>
              <!--<th>Invoice Number</th>-->
              <th>Customer KTP</th>
              <th>Customer Name</th>
              <!--<th>Invoice Date</th>-->
              <th>Due Date</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rentals as $r):
              $cust = $UsersModel->find($r['renter_id']);
              $fileName = $r['file_ktp'] ?? '';

              // hitung sisa hari
              $dueDate = new \DateTime($r['invoice_due_date']);
              // gunakan 'today' agar hanya tanggal (jam = 00:00)
              $today   = new \DateTime('today');
              $diff    = $today->diff($dueDate);

              // invert=1 artinya dueDate sebelum today
              $rawDays = $diff->days;
              $days    = $diff->invert
                ? -$rawDays
                : $rawDays;

              if ($days > 0) {
                $label = "{$days} hari lagi";
              } elseif ($days === 0) {
                $label = "Hari ini";
              } else {
                $label = "Lewat " . abs($days) . " hari";
              }
            ?>
              <tr>
                <!--<td><?= "" //esc($r['invoice_number']) 
                        ?></td>-->
                <td class="text-center">
                  <img src="<?= site_url('uploads/ktp/' . $fileName) ?>"
                    style="width:40px;height:30px;object-fit:cover;border-radius:2px"
                    onerror="this.src='<?= $placeholder ?>'">
                </td>
                <td><?= esc($cust['first_name'] . ' ' . $cust['last_name']) ?></td>
                <!--<td><?= "" //esc($r['invoice_date']) 
                        ?></td>-->
                <td><?= esc($label) ?></td>
                <td>
                  <span class="badge badge-<?= $r['status'] == 'pending' ? 'warning' : ($r['status'] == 'confirmed' ? 'info' : 'success') ?>">
                    <?= ucfirst(esc($r['status'])) ?>
                  </span>
                </td>
                <td>
                  <div class="dropdown">
                    <button
                      class="btn btn-sm btn-primary dropdown-toggle"
                      type="button"
                      id="dropdownMenuButton<?= $r['rental_id'] ?>"
                      data-bs-toggle="dropdown"
                      aria-expanded="false">
                      <i class="fas fa-bars"></i>
                    </button>
                    <ul
                      class="dropdown-menu"
                      aria-labelledby="dropdownMenuButton<?= $r['rental_id'] ?>">
                      <li>
                        <a class="dropdown-item" href="<?= site_url('erp/rentals/view/' . $r['rental_id']) ?>">
                          <i class="fas fa-eye"></i> View
                        </a>
                      </li>
                      <li>
                        <a class="dropdown-item" href="<?= site_url('erp/rentals/edit/' . $r['rental_id']) ?>">
                          <i class="fas fa-pen"></i> Edit
                        </a>
                      </li>
                      <div class="dropdown-divider"></div>
                      <?php if ($r['status'] == 'pending'): ?>
                        <li>
                          <a class="dropdown-item" href="<?= site_url('erp/rentals/confirm/' . $r['rental_id']) ?>">
                            <i class="fas fa-check"></i> Confirm
                          </a>
                        </li>
                      <?php endif; ?>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Simple-DataTables init � -->

      <!-- Pastikan sudah load bootstrap.bundle.js di atas -->
      <script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" defer></script>
      <script>
        document.addEventListener('DOMContentLoaded', function() {
          new simpleDatatables.DataTable("#xin_tableRentPlan", {
            perPage: 10,
            searchable: true
          });
        });
      </script>
      <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
      <script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>

      <!-- 1) Force-show the pagination bar -->
      <style>
        .dataTable-wrapper .dataTable-pagination {
          display: flex;
          visibility: visible;
        }
      </style>

      <!-- 2) Simple-DataTables assets -->
      <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" />
      <script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" defer></script>

      <!-- 3) Init in vanilla JS -->
      <script>
        document.addEventListener('DOMContentLoaded', function() {
          const table = document.getElementById('xin_tableRentPlan');
          new simpleDatatables.DataTable(table, {
            perPage: 10,
            searchable: true
            // note: no fixedHeight, so footer stays visible
          });
        });
      </script>