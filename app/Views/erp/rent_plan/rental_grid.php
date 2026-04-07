<?php
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\RentalModel;

$UsersModel = new UsersModel();
$SystemModel = new SystemModel();
$xin_system = $SystemModel->where('setting_id', 1)->first();

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user_info  = $UsersModel->find($usession['sup_user_id']);
$RentalModel = new RentalModel();

// Get rental data (Sync with rental_list.php logic)
if ($user_info['user_type'] == 'staff' || $user_info['user_type'] == 'customer') {
  // Staff/customer: lihat data milik sendiri ATAU data migrasi native (renter_id NULL)
  $rentalsOrdered = $RentalModel
    ->groupStart()
      ->where('renter_id', $usession['sup_user_id'])
      ->orWhere('renter_id IS NULL')
    ->groupEnd()
    ->orderBy('created_at', 'DESC')->findAll();
  $rentals = $rentalsOrdered;
  $total_rentals = $RentalModel->groupStart()->where('renter_id', $usession['sup_user_id'])->orWhere('renter_id IS NULL')->groupEnd()->countAllResults();
  $pending   = $RentalModel->groupStart()->where('renter_id', $usession['sup_user_id'])->orWhere('renter_id IS NULL')->groupEnd()->where('status', 'pending')->countAllResults();
  $confirmed = $RentalModel->groupStart()->where('renter_id', $usession['sup_user_id'])->orWhere('renter_id IS NULL')->groupEnd()->where('status', 'confirmed')->countAllResults();
  $completed = $RentalModel->groupStart()->where('renter_id', $usession['sup_user_id'])->orWhere('renter_id IS NULL')->groupEnd()->where('status', 'completed')->countAllResults();
  
  // New Stats (Staff/Customer)
  $db = \Config\Database::connect();
  $income_row = $db->table('ci_invoices')
    ->selectSum('grand_total')
    ->where('client_id', $usession['sup_user_id'])
    ->where('rental_id >', 0)
    ->where('status', 1)
    ->get()->getRow();
  $income = $income_row ? $income_row->grand_total : 0;
  
  $client_pribadi = $RentalModel->groupStart()->where('renter_id', $usession['sup_user_id'])->orWhere('renter_id IS NULL')->groupEnd()->where('jenis_sewa', 'pribadi')->countAllResults();
  
  $laptop_row = $RentalModel->selectSum('total_laptop')->groupStart()->where('renter_id', $usession['sup_user_id'])->orWhere('renter_id IS NULL')->groupEnd()->get()->getRow();
  $jumlah_laptop = $laptop_row ? $laptop_row->total_laptop : 0;
  
  $no_paid = $RentalModel->groupStart()->where('renter_id', $usession['sup_user_id'])->orWhere('renter_id IS NULL')->groupEnd()->where('status_pembayaran', 'belum')->countAllResults();

} else {
  // Company: lihat semua data
  $rentals       = $RentalModel->orderBy('created_at', 'DESC')->findAll();
  $total_rentals = $RentalModel->countAllResults();
  $pending       = $RentalModel->where('status', 'pending')->countAllResults();
  $confirmed     = $RentalModel->where('status', 'confirmed')->countAllResults();
  $completed     = $RentalModel->where('status', 'completed')->countAllResults();
  
  // New Stats (Company)
  $db = \Config\Database::connect();
  $income_row = $db->table('ci_invoices')
    ->selectSum('grand_total')
    ->where('rental_id >', 0)
    ->where('status', 1)
    ->get()->getRow();
  $income = $income_row ? $income_row->grand_total : 0;
  
  $client_pribadi = $RentalModel->where('jenis_sewa', 'pribadi')->countAllResults();
  
  $laptop_row = $RentalModel->selectSum('total_laptop')->get()->getRow();
  $jumlah_laptop = $laptop_row ? $laptop_row->total_laptop : 0;
  
  $no_paid = $RentalModel->where('status_pembayaran', 'belum')->countAllResults();
}

$active = $confirmed;
$pending_client = $pending;

$placeholder = base_url('assets/images/placeholder.png');
?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item active"> 
      <a href="<?= site_url('erp/rentals-list'); ?>" class="mb-3 nav-link"> 
        <span class="sw-done-icon feather icon-check-circle"></span> 
        <span class="sw-icon feather icon-layers"></span>
        Rent Plan
        <div class="text-muted small">Set up Rent Plan</div>
      </a> 
    </li>
    <?php if (in_array('projects_calendar', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <li class="nav-item clickable"> <a href="<?= site_url('erp/rentals/calendar'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
          Calendar
          <div class="text-muted small">Projects Calendar</div>
        </a> </li>
    <?php } ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<!-- Dashboard Cards -->
<div class="row">
  <div class="col-xl-4 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-success border-feed"><i class="fas fa-money-bill-wave f-30"></i></div>
          <div class="col-8">
            <div class="p-t-15 p-b-15">
              <h4 class="f-w-400 m-b-5">Rp <?= number_format($income, 0, ',', '.') ?></h4>
              <p class="text-muted m-0">Income</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-4 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-primary border-feed"><i class="fas fa-user-check f-30"></i></div>
          <div class="col-8">
            <div class="p-t-15 p-b-15">
              <h2 class="f-w-400 m-b-5"><?= $active ?></h2>
              <p class="text-muted m-0">Active</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-4 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-info border-feed"><i class="fas fa-users f-30"></i></div>
          <div class="col-8">
            <div class="p-t-15 p-b-15">
              <h2 class="f-w-400 m-b-5"><?= $client_pribadi ?></h2>
              <p class="text-muted m-0">Client Pribadi</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-4 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-dark border-feed text-white"><i class="fas fa-laptop f-30"></i></div>
          <div class="col-8">
            <div class="p-t-15 p-b-15">
              <h2 class="f-w-400 m-b-5"><?= $jumlah_laptop ?></h2>
              <p class="text-muted m-0">Jumlah Laptop</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-4 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-warning border-feed"><i class="fas fa-user-clock f-30"></i></div>
          <div class="col-8">
            <div class="p-t-15 p-b-15">
              <h2 class="f-w-400 m-b-5"><?= $pending_client ?></h2>
              <p class="text-muted m-0">Pending Client</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-4 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-danger border-feed"><i class="fas fa-file-invoice-dollar f-30"></i></div>
          <div class="col-8">
            <div class="p-t-15 p-b-15">
              <h2 class="f-w-400 m-b-5"><?= $no_paid ?></h2>
              <p class="text-muted m-0">No Paid</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-xl-12 col-lg-12 filter-bar">
    <nav class="navbar m-b-30 p-10">
      <ul class="nav">
        <li class="nav-item dropdown"> 
          <a class="nav-link text-secondary" href="#" id="bydate" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <strong>All rentals</strong>
          </a> 
        </li>
      </ul>
      <div class="nav-item nav-grid f-view"> 
        <span class="m-r-15"><?= lang('Projects.xin_view_mode'); ?>:</span> 
        <a href="<?= site_url('erp/rentals-list'); ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_list_view'); ?>"> 
          <i class="fas fa-list-ul"></i> 
        </a> 
        <a href="<?= site_url('erp/rentals-grid'); ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_grid_view'); ?>"> 
          <i class="fas fa-th-large"></i> 
        </a>
        <a href="<?= site_url('erp/rentals/create'); ?>" class="btn waves-effect waves-light btn-primary btn-sm m-0"> 
          <i class="fas fa-plus"></i> Tambah Rental
        </a>
      </div>
    </nav>
  </div>
</div>

<div class="row animated fadeInRight">
  <?php foreach ($rentals as $index => $r): 
    $cust = !empty($r['renter_id']) ? $UsersModel->find($r['renter_id']) : null;
    $fileName = $r['file_ktp'] ?? '';
    
    if ($cust) { $client_name = esc($cust['first_name'] . ' ' . $cust['last_name']); }
    elseif (!empty($r['nama_pribadi'])) { $client_name = esc($r['nama_pribadi']); }
    elseif (!empty($r['nama_perusahaan'])) { $client_name = esc($r['nama_perusahaan']); }
    else { $client_name = '-'; }

    $dueDate = new \DateTime(!empty($r['invoice_due_date']) ? $r['invoice_due_date'] : 'now');
    $today = new \DateTime('today');
    $diff = $today->diff($dueDate);
    $days = $diff->invert ? -$diff->days : $diff->days;

    if ($days > 0) { $sisaket = $days . ' hari lagi'; $boxColor = $days <= 3 ? 'danger' : ($days <= 7 ? 'warning' : 'success'); }
    elseif ($days === 0) { $sisaket = 'Hari ini'; $boxColor = 'warning'; }
    else { $sisaket = 'Telat ' . abs($days) . ' hari'; $boxColor = 'danger'; }

    $bayar = $r['status_pembayaran'] ?? 'belum';
    $jenis = $r['jenis_sewa'] ?? 'pribadi';
    $approve = $r['status_approve'] ?? '';
    $rak = (int)($r['rak'] ?? 0);
  ?>
  <div class="col-md-4 col-sm-12">
    <div class="card card-border-c-blue">
      <div class="card-header">
        <a href="<?= site_url('erp/rentals/detail/' . $r['rental_id']) ?>" class="text-secondary">
          <strong><?= $client_name ?></strong>
        </a>
        <?php if ($rak > 0): ?><span class="badge badge-primary float-right">Rak <?= $rak ?></span><?php endif; ?>
      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-sm-12 text-center mb-3">
             <img src="<?= !empty($fileName) ? site_url('uploads/rentals/' . $fileName) : $placeholder ?>"
                   style="width:80px;height:80px;border-radius:50%;object-fit:cover;border: 3px solid #f3f3f3;"
                   onerror="this.src='<?= $placeholder ?>'">
          </div>
          <div class="col-sm-12">
            <p class="mb-1"><strong>Invoice:</strong> <?= esc($r['invoice_number']) ?></p>
            <p class="mb-1"><strong>Jenis:</strong> <?= ucfirst($jenis) ?></p>
            <p class="mb-1"><strong>Due:</strong> <span class="badge badge-<?= $boxColor ?>"><?= $sisaket ?></span></p>
          </div>
        </div>
        <hr>
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <?php if ($bayar === 'sudah'): ?>
              <i class="fas fa-check-circle text-success" title="Sudah Bayar" style="font-size: 1.2rem;"></i>
            <?php else: ?>
              <i class="fas fa-times-circle text-warning" title="Belum Bayar" style="font-size: 1.2rem;"></i>
            <?php endif; ?>
            <?php if ($approve === 'pending'): ?>
              <i class="fas fa-hourglass-half text-warning ml-2" title="Pending Approve" style="font-size: 1rem;"></i>
            <?php elseif ($approve === 'approved'): ?>
              <i class="fas fa-user-check text-success ml-2" title="Approved" style="font-size: 1rem;"></i>
            <?php endif; ?>
          </div>
          <div>
            <a href="<?= site_url('erp/rentals/detail/' . $r['rental_id']) ?>" class="btn btn-sm btn-light-primary" title="Detail">
              <i class="fas fa-eye"></i>
            </a>
            <a href="<?= site_url('erp/rentals/edit/' . $r['rental_id']) ?>" class="btn btn-sm btn-light-warning" title="Edit">
              <i class="fas fa-edit"></i>
            </a>
            <button class="btn btn-sm btn-light-danger delete-rental" data-id="<?= $r['rental_id'] ?>" title="Hapus">
              <i class="fas fa-trash-alt"></i>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Modal Hapus (Sama seperti di List View) -->
<div class="modal fade" id="deleteConfirmationModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Konfirmasi Hapus</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger">
          <strong>Apakah Anda yakin ingin menghapus data rental ini?</strong>
          <p class="text-muted small mb-0">Data yang sudah dihapus tidak dapat dikembalikan.</p>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="confirmDeleteButton">Ya, Hapus</button>
      </div>
    </div>
  </div>
</div>

<script>
  $(document).ready(function() {
    let selectedRentalId = null;
    $(document).on('click', '.delete-rental', function(e) {
      e.preventDefault();
      selectedRentalId = $(this).data('id');
      $('#deleteConfirmationModal').modal('show');
    });
    $(document).on('click', '#confirmDeleteButton', function() {
      if (selectedRentalId) {
        window.location.href = "<?= site_url('erp/rentals/delete/') ?>" + selectedRentalId;
      }
    });
  });
</script>
