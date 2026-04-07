<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\RentalModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$RentalModel = new RentalModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// Get rental data
if ($user_info['user_type'] == 'customer') {
  $rentals = $RentalModel->where('renter_id', $usession['sup_user_id'])->paginate(9);
  $total_rentals = $RentalModel->where('renter_id', $usession['sup_user_id'])->countAllResults();
  $pending   = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'pending')->countAllResults();
  $confirmed = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'confirmed')->countAllResults();
  $completed = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'completed')->countAllResults();
} elseif ($user_info['user_type'] == 'staff') {
  $rentals = $RentalModel->where('company_id', $user_info['company_id'])->paginate(9);
  $total_rentals = $RentalModel->where('company_id', $user_info['company_id'])->countAllResults();
  $pending   = $RentalModel->where('company_id', $user_info['company_id'])->where('status', 'pending')->countAllResults();
  $confirmed = $RentalModel->where('company_id', $user_info['company_id'])->where('status', 'confirmed')->countAllResults();
  $completed = $RentalModel->where('company_id', $user_info['company_id'])->where('status', 'completed')->countAllResults();
} else {
  // company - lihat semua milik company ini
  $rentals = $RentalModel->paginate(9);
  $total_rentals = $RentalModel->countAllResults();
  $pending   = $RentalModel->where('status', 'pending')->countAllResults();
  $confirmed = $RentalModel->where('status', 'confirmed')->countAllResults();
  $completed = $RentalModel->where('status', 'completed')->countAllResults();
}
$pager = $RentalModel->pager;
$isCustomer = ($user_info['user_type'] === 'customer');
?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if (in_array('project1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <li class="nav-item active"> <a href="<?= site_url('erp/rentals-grid'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-layers"></span>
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

<?php if (!$isCustomer): ?>
<div class="row">
  <!-- Status Cards -->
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
<?php endif; ?>

<div class="row">
  <div class="col-xl-12 col-lg-12 filter-bar">
    <nav class="navbar m-b-30 p-10">
      <div class="nav-item nav-grid f-view">
        <span class="m-r-15">View Mode:</span>
        <a href="<?= site_url('erp/rentals-list') ?>" class="btn btn-sm btn-primary btn-icon">
          <i class="fas fa-list-ul"></i>
        </a>
        <a href="<?= site_url('erp/rentals-grid') ?>" class="btn btn-sm btn-primary btn-icon">
          <i class="fas fa-th-large"></i>
        </a>
        <?php if ($user_info['user_type'] == 'company'): ?>
          <a data-toggle="collapse" href="#add_rental_form" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Add New Rental
          </a>
        <?php endif; ?>
      </div>
    </nav>

    <!-- Add Rental Form -->
    <?php if ($user_info['user_type'] == 'company' && isset($all_clients)): ?>
      <div id="add_rental_form" class="collapse add-form">
        <?= form_open('erp/rentals/create', ['id' => 'xin-form', 'autocomplete' => 'off']) ?>
        <div class="card">
          <div class="card-header">
            <h5>Add New Rental</h5>
            <div class="card-header-right">
              <a href="#add_rental_form" data-toggle="collapse" class="btn btn-sm btn-primary">
                <i class="fas fa-minus"></i>
              </a>
            </div>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-4">
                <div class="form-group">
                  <label>Invoice Number <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" name="invoice_number" required>
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label>Customer <span class="text-danger">*</span></label>
                  <select class="form-control" name="renter_id" required>
                    <?php foreach ($all_clients as $client): ?>
                      <option value="<?= $client['user_id'] ?>">
                        <?= $client['first_name'] . ' ' . $client['last_name'] ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label>KTP File <span class="text-danger">*</span></label>
                  <input type="file" class="form-control-file" name="file_ktp" required>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label>Start Date <span class="text-danger">*</span></label>
                  <input type="date" class="form-control" name="start_date" required>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label>End Date <span class="text-danger">*</span></label>
                  <input type="date" class="form-control" name="end_date" required>
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="submit" class="btn btn-primary">Submit</button>
          </div>
        </div>
        <?= form_close() ?>
      </div>
    <?php endif; ?>

    <!-- Rental Grid -->
    <div class="row">
      <?php foreach ($rentals as $r):
        $cust = $UsersModel->find($r['renter_id']);
        $statusClass = match ($r['status']) {
          'pending' => 'warning',
          'confirmed' => 'primary',
          'completed' => 'success',
          default => 'secondary'
        };
      ?>
        <div class="col-md-4 col-sm-6">
          <div class="card card-border-c-blue">
            <div class="card-header">
              <a href="<?= site_url('erp/rentals/view/' . $r['rental_id']) ?>" class="text-secondary">
                #<?= $r['invoice_number'] ?>
              </a>
              <span class="label label-primary float-right">
                <?= date('d M Y', strtotime($r['invoice_date'])) ?>
              </span>
            </div>

            <div class="card-body card-task">
              <div class="text-center mb-3">
                <img src="<?= base_url('uploads/ktp/' . $r['file_ktp']) ?>"
                  class="img-thumbnail"
                  style="max-height: 150px;"
                  onerror="this.src='<?= base_url('assets/images/placeholder.png') ?>'">
              </div>

              <div class="row">
                <div class="col-12">
                  <p class="task-detail">
                    <strong>Customer:</strong>
                    <?php
                      $custName = (!empty($cust) && !empty($cust['first_name']))
                        ? esc($cust['first_name'] . ' ' . $cust['last_name'])
                        : esc($r['nama_perusahaan'] ?? $r['nama_pribadi'] ?? '-');
                      echo $custName;
                    ?>
                  </p>
                  <p class="task-due">
                    <strong>Due Date:</strong>
                    <span class="label label-primary">
                      <?= date('d M Y', strtotime($r['invoice_due_date'])) ?>
                    </span>
                  </p>
                </div>
              </div>
              <div class="task-board" style="float: inherit;">
                <div class="dropdown-secondary dropdown">
                  <button class="btn waves-effect waves-light btn-light-warning btn-sm" <?= $statusClass ?>>
                    <?= ucfirst($r['status']) ?>
                  </button>
                </div>
                <div class="dropdown-secondary dropdown"> <a href="">
                    <button class="btn waves-effect waves-light btn-primary btn-sm b-none txt-muted" type="button"><i data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_view_project'); ?>" class="fas fa-eye m-0"></i></button>
                  </a>
                </div>
                <div class="dropdown-secondary dropdown">
                  <button class="btn waves-effect waves-light btn-primary btn-sm dropdown-toggle b-none txt-muted" type="button" id="dropdown3" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i
                      class="fas fa-bars"></i></button>
                  <div class="dropdown-menu" aria-labelledby="dropdown3" data-dropdown-in="fadeIn" data-dropdown-out="fadeOut">
                    <a href="#" class="dropdown-item update-payment-status" data-id="<?= $r['rental_id'] ?>">
                      <i class="fas fa-eye"></i> Payment
                    </a>

                    <a href="#" class="dropdown-item" data-toggle="modal" data-target="#rentalEditModal" data-rental-id="<?= $r['rental_id'] ?>">
                      <i class="fas fa-pen"></i> Edit
                    </a>



                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item text-danger delete-rental" href="#" data-id="<?= $r['rental_id'] ?>">
                      <i class="fas fa-trash-alt"></i> Delete
                    </a>
                    <form id="delete-form-<?= $r['rental_id'] ?>" action="<?= base_url('erp/rentals/delete/' . $r['rental_id']) ?>" method="post" class="d-none">
                      <?= csrf_field() ?>
                    </form>

                    <script>
                      $(document).ready(function() {
                        let currentRentalId = null;

                        $(document).on('click', '.delete-rental', function(e) {
                          e.preventDefault();
                          currentRentalId = $(this).data('id');
                          console.log('Rental ID to delete:', currentRentalId); // Debug
                          $('#deleteConfirmationModal').modal('show');
                        });

                        $('#confirmDeleteButton').click(function() {
                          if (currentRentalId) {
                            $(this).blur(); // Fix accessibility warning
                            $('#deleteConfirmationModal').modal('hide');
                            setTimeout(() => {
                              $('#delete-form-' + currentRentalId).submit();
                            }, 100); // Small delay to ensure modal closes
                          }
                        });
                      });
                    </script>
                  </div>

                </div>
                <hr>


                <div class="modal fade delete-modal" id="deleteConfirmationModal" tabindex="-1" role="dialog" aria-hidden="true">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title">Konfirmasi Hapus</h5>
                        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">×</span></button>
                      </div>
                      <div class="modal-body">
                        <div class="alert alert-danger">
                          <strong>Apakah Anda yakin ingin menghapus data rental ini?</strong>
                          <p class="text-muted small mb-0">Data yang sudah dihapus tidak dapat dikembalikan.</p>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary" id="confirmDeleteButton">Ya, Hapus</button>
                      </div>
                    </div>
                  </div>
                </div>

              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <hr>
    <!-- Pagination -->
    <?php
    $currentPage = $pager->getCurrentPage();
    $totalPages  = $pager->getPageCount();
    $queryParams = isset($query_params) ? $query_params : [];
    unset($queryParams['page']); // Hapus parameter page yang sudah ada
    ?>

    <div class="row justify-content-center mt-3">
      <div class="col-auto">
        <nav aria-label="Page navigation">
          <ul class="pagination pagination-lg">
            <!-- Tombol Previous -->
            <li class="page-item <?= ($currentPage <= 1) ? 'disabled' : '' ?>">
              <a class="page-link"
                href="<?= current_url() . '?' . http_build_query(array_merge($queryParams, ['page' => $currentPage - 1])) ?>">
                «
              </a>
            </li>

            <!-- Nomor Halaman -->
            <?php
            $startPage = max(1, $currentPage - 2);
            $endPage = min($totalPages, $currentPage + 2);

            for ($i = $startPage; $i <= $endPage; $i++): ?>
              <li class="page-item <?= ($currentPage == $i) ? 'active' : '' ?>">
                <a class="page-link"
                  href="<?= current_url() . '?' . http_build_query(array_merge($queryParams, ['page' => $i])) ?>">
                  <?= $i ?>
                </a>
              </li>
            <?php endfor; ?>

            <!-- Tombol Next -->
            <li class="page-item <?= ($currentPage >= $totalPages) ? 'disabled' : '' ?>">
              <a class="page-link"
                href="<?= current_url() . '?' . http_build_query(array_merge($queryParams, ['page' => $currentPage + 1])) ?>">
                »
              </a>
            </li>
          </ul>
        </nav>
      </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
      $(document).ready(function() {
        $('#employee_select').select2({
          placeholder: '<?= lang("Main.xin_choose_an_employee") ?>',
          allowClear: true,
          width: 'resolve'
        });
      });
    </script>