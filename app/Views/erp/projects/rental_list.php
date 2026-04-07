<?php

use CodeIgniter\I18n\Time;
use App\Models\UsersModel;
use App\Models\RentalModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;

$SystemModel = new SystemModel();
$UsersModel  = new UsersModel();
$ConstantsModel = new ConstantsModel();
$RentalModel = new RentalModel();

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user_info  = $UsersModel->find($usession['sup_user_id']);

function getStatusColor($due_date)
{
  $today = date('Y-m-d');
  $diff = (strtotime($due_date) - strtotime($today)) / 86400;

  if ($diff < 0) {
    return '<span style="width:12px; height:12px; border-radius:50%; background:red; display:inline-block; margin-right:5px;"></span>';
  } elseif ($diff <= 3) {
    return '<span style="width:12px; height:12px; border-radius:50%; background:orange; display:inline-block; margin-right:5px;"></span>';
  } elseif ($diff <= 7) {
    return '<span style="width:12px; height:12px; border-radius:50%; background:yellow; display:inline-block; margin-right:5px;"></span>';
  } else {
    return '<span style="width:12px; height:12px; border-radius:50%; background:green; display:inline-block; margin-right:5px;"></span>';
  }
}

// Get rental data
if ($user_info['user_type'] == 'staff' || $user_info['user_type'] == 'customer') {
  $rentals = $RentalModel->where('renter_id', $usession['sup_user_id'])->orderBy('created_at', 'DESC')->findAll();
  $total_rentals = $RentalModel->where('renter_id', $usession['sup_user_id'])->countAllResults();
  $new_count = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'new')->countAllResults();
  $pending = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'pending')->countAllResults();
  $confirmed = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'confirmed')->countAllResults();
  $completed = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'completed')->countAllResults();
} else {
  $rentals = $RentalModel->orderBy('created_at', 'DESC')->findAll();
  $total_rentals = $RentalModel->countAllResults();
  $new_count = $RentalModel->where('status', 'new')->countAllResults();
  $pending = $RentalModel->where('status', 'pending')->countAllResults();
  $confirmed = $RentalModel->where('status', 'confirmed')->countAllResults();
  $completed = $RentalModel->where('status', 'completed')->countAllResults();
}

// Paths for file_ktp uploads
$thumbPath   = FCPATH . 'uploads/rentals/';
$thumbUrl    = base_url('uploads/rentals/');
$placeholder = base_url('assets/images/placeholder.png');

$jaminan = $ConstantsModel
  ->where('company_id', $user_info['user_type'] === 'staff' ? $user_info['company_id'] : $usession['sup_user_id'])
  ->where('type', 'guarantee')
  ->orderBy('constants_id', 'ASC')
  ->findAll();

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
      <li class="nav-item clickable"> <a href="<?= site_url('erp/rentals/calendar'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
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
  <div class="col-xl col-md-6">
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
  <div class="col-xl col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 border-feed" style="background:#6f42c1;"><i class="fas fa-star f-40"></i></div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10"><?= $new_count ?></h2>
              <p class="text-muted m-0">New Rentals</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl col-md-6">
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
  <div class="col-xl col-md-6">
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
  <div class="col-xl col-md-6">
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


<script>
  document.addEventListener('DOMContentLoaded', function() {
    let selectedRentalId = null;

    // Handle delete button click (using event delegation)
    $(document).on('click', '.delete-rental', function(e) {
      e.preventDefault();
      selectedRentalId = $(this).data('id');
      $('#deleteConfirmationModal').modal('show');
    });

    // Handle confirm delete button
    $(document).on('click', '#confirmDeleteButton', function() {
      if (selectedRentalId) {
        window.location.href = "<?= site_url('erp/rentals/delete/') ?>" + selectedRentalId;
      }
    });
  });
</script>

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
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table id="xin_tableRentPlan" class="table table-striped table-bordered">
            <thead>
              <tr>
                <!--<th>Invoice Number</th>-->
                <th>Cutomer Profile</th>
                <th>Customer Name</th>
                <!--<th>Invoice Date</th>-->
                <th>Due Date</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rentals as $r):
                // 1. CARI DATA CUSTOMER
                $cust = $UsersModel->find($r['renter_id']);

                // 2. CEK JIKA CUSTOMER DIHAPUS (MENCEGAH ERROR NULL & MENJAGA FILE KTP)
                $fileName = $r['file_ktp'] ?? '';
                $profilePhoto = ($cust && !empty($cust['profile_photo'])) ? $cust['profile_photo'] : 'default.png';
                $client_name = ($cust) ? esc($cust['first_name'] . ' ' . $cust['last_name']) : 'Unknown Client';

                // hitung sisa hari
                $dueDate = new \DateTime($r['invoice_due_date']);
                $today   = new \DateTime('today');
                $diff    = $today->diff($dueDate);
                $rawDays = $diff->days;
                $days    = $diff->invert ? -$rawDays : $rawDays;

                if ($days > 0) {
                  $label = "{$days} hari lagi";
                } elseif ($days === 0) {
                  $label = "Hari ini";
                } else {
                  $label = "Lewat " . abs($days) . " hari";
                }

                // warna bulat berdasarkan sisa hari
                if ($days < 0) {
                  $color = 'red';
                } elseif ($days <= 3) {
                  $color = 'orange';
                } elseif ($days <= 7) {
                  $color = 'yellow';
                } else {
                  $color = 'green';
                }
              ?>

                <tr>
                  <td class="text-center">
                    <div class="overlay-edit">
                      <a href="<?= site_url('erp/rentals/detail/' . $r['rental_id']) ?>" data-id="<?= $r['rental_id'] ?>" data-toggle="tooltip" data-placement="top" title="View">
                        <button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light">
                          <i class="fas fa-eye"></i>
                        </button>
                      </a>
                      <a href="#" class="text-danger" data-toggle="tooltip" title="Delete">
                        <button type="button"
                          class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete-rental"
                          data-id="<?= $r['rental_id'] ?>">
                          <i class="fas fa-trash-alt"></i>
                        </button>
                      </a>
                    </div>

                    <img src="<?= site_url('uploads/clients/' . $profilePhoto) ?>"
                      style="width:40px;height:40px;border-radius:50%;padding:2px;box-shadow:0 0 5px rgba(0,0,0,0.1); object-fit: cover;"
                      onerror="this.src='<?= $placeholder ?>'">
                  </td>

                  <td>
                    <?= $client_name ?>
                    <?php
                    // LOGIC STATUS KLIEN
                    $client_status_badge = '';
                    $payment_status = $r['payment_status'] ?? '';
                    $rental_status = $r['status'];

                    if ($rental_status == 'new') {
                      $client_status_badge = '<span class="badge ml-1" style="background:#6f42c1;color:#fff;">New</span>';
                    } elseif ($rental_status == 'pending') {
                      $client_status_badge = '<span class="badge badge-warning ml-1">Pending</span>';
                    } elseif ($rental_status == 'confirmed') {
                      if ($payment_status == 'paid') {
                        $client_status_badge = '<span class="badge badge-success ml-1">Active</span>';
                      } else {
                        $client_status_badge = '<span class="badge badge-danger ml-1">No Paid</span>';
                      }
                    } elseif ($rental_status == 'completed') {
                      if ($payment_status == 'paid') {
                        $client_status_badge = '<span class="badge badge-success ml-1">Active</span>';
                      }
                    }
                    echo $client_status_badge;
                    ?>
                  </td>

                  <td>
                    <span style="width:12px; height:12px; border-radius:50%; display:inline-block; margin-right:6px; background-color:<?= $color ?>"></span>
                    <?= esc($label) ?>
                  </td>

                  <td>
                    <span class="badge badge-<?= $r['status'] == 'new' ? 'purple' : ($r['status'] == 'pending' ? 'warning' : ($r['status'] == 'confirmed' ? 'info' : 'success')) ?>"
                      style="<?= $r['status'] == 'new' ? 'background:#6f42c1;color:#fff;' : '' ?>">
                      <?= ucfirst(esc($r['status'])) ?>
                    </span>

                    <button type="button" class="btn btn-sm btn-outline-info ml-2 flip-pay-btn" data-id="<?= $r['rental_id'] ?>" data-invoice="<?= $r['invoice_number'] ?>">
                      <i class="fas fa-paper-plane"></i> Flip Pay
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="modal fade" id="rentalEditModal" tabindex="-1" role="dialog" aria-labelledby="rentalEditModalLabel" aria-hidden="true">
        <div class="modal-dialog" style="max-width: 900px;" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="rentalEditModalLabel">Edit Rental (ID: <span id="displayRentalId"></span>)</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">

              <div class="row">
                <div class="col-md-12">
                  <div class="card">
                    <div class="card-body">
                      <!-- Baris 1: No Order, Customer, No WA -->
                      <div class="row mb-4">
                        <div class="col-md-4">
                          <div class="form-group">
                            <label>Nomor Order <span class="text-danger">*</span></label>
                            <input type="text" name="order_number" id="orderNumberInput" class="form-control" value="" readonly>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group">
                            <label>Pelanggan <span class="text-danger">*</span></label>
                            <select name="customer" id="customerSelect" class="form-control" required>
                              <option value=""></option>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group">
                            <label>Nomor WhatsApp <span class="text-danger">*</span></label>
                            <input type="tel" id="whatsappInput" name="whatsapp" class="form-control"
                              value=""
                              required>
                          </div>
                        </div>
                      </div>

                      <!-- Baris 2: Alamat KTP -->
                      <div class="row mb-4">
                        <div class="col-12">
                          <h5>Alamat KTP</h5>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label>Provinsi <span class="text-danger">*</span></label>
                            <select name="province_ktp" id="province_ktp" class="form-control" required>
                              <option value="">Pilih Provinsi</option>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label>Kabupaten <span class="text-danger">*</span></label>
                            <select name="regency_ktp" id="regency_ktp" class="form-control" required>
                              <option value="">Pilih Kabupaten</option>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label>Kecamatan <span class="text-danger">*</span></label>
                            <select name="district_ktp" id="district_ktp" class="form-control" required>
                              <option value="">Pilih Kecamatan</option>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label>Desa <span class="text-danger">*</span></label>
                            <select name="village_ktp" id="village_ktp" class="form-control" required>
                              <option value="">Pilih Desa</option>
                            </select>
                          </div>
                        </div>
                      </div>
                      <script>
                        document.addEventListener('DOMContentLoaded', function() {
                          // Fungsi load dropdown wilayah
                          function loadWilayah(provinceId, regencyId, districtId, villageId) {
                            const provinceEl = document.getElementById(provinceId);
                            const regencyEl = document.getElementById(regencyId);
                            const districtEl = document.getElementById(districtId);
                            const villageEl = document.getElementById(villageId);

                            // Load Provinsi
                            fetch('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json')
                              .then(res => res.json())
                              .then(data => {
                                provinceEl.innerHTML = '<option value="">Pilih Provinsi</option>';
                                data.forEach(item => {
                                  provinceEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                                });
                              });

                            // Event: Provinsi -> Kabupaten
                            provinceEl.addEventListener('change', function() {
                              fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/regencies/${this.value}.json`)
                                .then(res => res.json())
                                .then(data => {
                                  regencyEl.innerHTML = '<option value="">Pilih Kabupaten</option>';
                                  data.forEach(item => {
                                    regencyEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                                  });
                                  districtEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
                                  villageEl.innerHTML = '<option value="">Pilih Desa</option>';
                                });
                            });

                            // Event: Kabupaten -> Kecamatan
                            regencyEl.addEventListener('change', function() {
                              fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/districts/${this.value}.json`)
                                .then(res => res.json())
                                .then(data => {
                                  districtEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
                                  data.forEach(item => {
                                    districtEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                                  });
                                  villageEl.innerHTML = '<option value="">Pilih Desa</option>';
                                });
                            });

                            // Event: Kecamatan -> Desa
                            districtEl.addEventListener('change', function() {
                              fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/villages/${this.value}.json`)
                                .then(res => res.json())
                                .then(data => {
                                  villageEl.innerHTML = '<option value="">Pilih Desa</option>';
                                  data.forEach(item => {
                                    villageEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                                  });
                                });
                            });
                          }

                          // Inisialisasi untuk dua form
                          loadWilayah('province_ktp', 'regency_ktp', 'district_ktp', 'village_ktp');
                          loadWilayah('province_current', 'regency_current', 'district_current', 'village_current');
                        });
                      </script>



                      <!-- Baris 3: Alamat Saat Ini -->
                      <div class="row mb-4">
                        <div class="col-12">
                          <h5>Alamat Domisili Saat Ini</h5>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label>Provinsi <span class="text-danger">*</span></label>
                            <select name="province_current" id="province_current" class="form-control" required>
                              <option value="">Pilih Provinsi</option>

                              <option value=""></option>

                            </select>
                          </div>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label>Kabupaten <span class="text-danger">*</span></label>
                            <select name="regency_current" id="regency_current" class="form-control" required>
                              <option value="">Pilih Kabupaten</option>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label>Kecamatan <span class="text-danger">*</span></label>
                            <select name="district_current" id="district_current" class="form-control" required>
                              <option value="">Pilih Kecamatan</option>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label>Desa <span class="text-danger">*</span></label>
                            <select name="village_current" id="village_current" class="form-control" required>
                              <option value="">Pilih Desa</option>
                            </select>
                          </div>
                        </div>
                      </div>

                      <!-- Baris 4: Info Sewa -->
                      <div class="row mb-4">
                        <!-- Ubah input tanggal sewa -->
                        <div class="col-md-4">
                          <div class="form-group">
                            <label>Tanggal Sewa <span class="text-danger">*</span></label>
                            <input type="date" name="invoice_date" class="form-control abc" required>
                          </div>
                        </div>

                        <!-- Tambahkan CSS dan JS untuk datepicker -->
                        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
                        <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

                        <script>
                          // Inisialisasi flatpickr
                          flatpickr('.abc', {
                            dateFormat: "Y-m-d",
                            allowInput: true,
                            locale: "id" // opsional untuk bahasa Indonesia
                          });
                        </script>
                        <div class="col-md-4">
                          <div class="form-group">
                            <label>Lama Sewa (Hari) <span class="text-danger">*</span></label>
                            <input type="number" name="invoice_due_date" class="form-control" min="1" required>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group">
                            <label>Tipe Penyewa <span class="text-danger">*</span></label>
                            <select id="tipe_penyewa" name="jenis_sewa" class="form-control" required>
                              <option value="pribadi">Pribadi</option>
                              <option value="perusahaan">Perusahaan</option>
                            </select>
                          </div>
                        </div>
                      </div>

                      <!-- Baris 5: Pribadi -->
                      <div class="row" style="margin-left: 0; margin-right:0;" id="form_sewa_pribadi">
                        <div class="">
                          <div class="row">
                            <div class="col-md-4">
                              <div class="form-group">
                                <label>Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama_pribadi" class="form-control">
                              </div>
                            </div>
                            <div class="col-md-4">
                              <div class="form-group">
                                <label>NIK <span class="text-danger">*</span></label>
                                <input type="text" name="nik_pribadi" class="form-control">
                              </div>
                            </div>
                            <div class="col-md-4">
                              <div class="form-group">
                                <label for="fileKTP">Upload KTP <span class="text-danger">*</span></label>
                                <div class="custom-file">
                                  <input type="file" name="file_ktp" class="custom-file-input" id="fileKTP" required>
                                  <label class="custom-file-label" for="fileKTP">Pilih file...</label>
                                </div>
                              </div>
                            </div>

                            <script>
                              document.getElementById('fileKTP').addEventListener('change', function(e) {
                                const fileName = e.target.files[0]?.name || 'Pilih file...';
                                e.target.nextElementSibling.textContent = fileName;
                              });
                            </script>

                          </div>
                        </div>
                        <div class="">
                          <div class="form-group">
                            <label>Jaminan</label>
                            <select name="jaminan_pribadi[]" class="form-control select2" multiple>
                              <?php foreach ($jaminan as $j): ?>
                                <option value="<?= $j['constants_id'] ?>"><?= $j['category_name'] ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                        </div>

                        <script>
                          $(document).ready(function() {
                            // Initialize Select2 with default settings
                            $('.select2').select2({
                              placeholder: "Pilih jaminan",
                              minimumSelectionLength: 1
                            });

                            // Update minimum selection based on tenant type
                            function updateSelectionRules() {
                              const tenantType = $('#tipe_penyewa').val();
                              const minSelection = tenantType === 'pribadi' ? 3 : 1;

                              // Destroy and recreate Select2 with new rules
                              $('select[name="jaminan_pribadi[]"]').select2('destroy').select2({
                                placeholder: `Pilih minimal ${minSelection} jaminan`,
                                minimumSelectionLength: minSelection
                              });

                              // Immediately validate current selection
                              validateSelection();
                            }

                            // Validate selection and update UI
                            function validateSelection() {
                              const tenantType = $('#tipe_penyewa').val();
                              const requiredMin = tenantType === 'pribadi' ? 3 : 1;
                              const selectedCount = $('select[name="jaminan_pribadi[]"]').val()?.length || 0;
                              const isValid = selectedCount >= requiredMin;
                              const formGroup = $('select[name="jaminan_pribadi[]"]').closest('.form-group');

                              // Update error display
                              formGroup.toggleClass('has-error', !isValid);
                              formGroup.find('.help-block').remove();

                              if (!isValid) {
                                const remaining = requiredMin - selectedCount;
                                formGroup.append(
                                  `<span class="help-block text-danger">Pilih ${remaining} jaminan lagi</span>`
                                );
                              }

                              // Enable/disable submit button
                              $('button[type="submit"]').prop('disabled', !isValid);

                              return isValid;
                            }

                            // Event handlers
                            $('#tipe_penyewa').on('change', updateSelectionRules);
                            $('select[name="jaminan_pribadi[]"]').on('change', validateSelection);

                            // Form submission handler
                            $('form-group').on('submit', function(e) {
                              if (!validateSelection()) {
                                e.preventDefault();
                                alert($('#tipe_penyewa').val() === 'pribadi' ?
                                  'Anda harus memilih minimal 3 jaminan' :
                                  'Anda harus memilih minimal 1 jaminan');
                              }
                            });

                            // Initialize validation
                            updateSelectionRules();
                          });
                        </script>

                      </div>

                      <!-- Baris 6: Perusahaan -->
                      <div class="row form-section hidden-section" id="form_sewa_perusahaan">
                        <!-- Perbaikan struktur HTML untuk form perusahaan -->
                        <div class="col-md-8" style="max-width: 100%;">
                          <div class="row">
                            <div class="col-md-3">
                              <div class="form-group">
                                <label>Nama Perusahaan <span class="text-danger">*</span></label>
                                <input type="text" name="nama_perusahaan" class="form-control">
                              </div>
                            </div>
                            <div class="col-md-3">
                              <div class="form-group">
                                <label>NPWP <span class="text-danger">*</span></label>
                                <input type="text" name="npwp" class="form-control">
                              </div>
                            </div>
                            <!-- Upload NPWP -->
                            <div class="col-md-3">
                              <div class="form-group">
                                <label for="fileNPWP">Upload NPWP <span class="text-danger">*</span></label>
                                <div class="custom-file">
                                  <input type="file" name="file_npwp" class="custom-file-input" id="fileNPWP" required>
                                  <label class="custom-file-label" for="fileNPWP">Pilih file...</label>
                                </div>
                              </div>
                            </div>

                            <!-- Upload PO -->
                            <div class="col-md-3">
                              <div class="form-group">
                                <label for="filePO">Upload PO</label>
                                <div class="custom-file">
                                  <input type="file" name="file_po" class="custom-file-input" id="filePO">
                                  <label class="custom-file-label" for="filePO">Pilih file...</label>
                                </div>
                              </div>
                            </div>

                            <!-- Upload KTP -->
                            <div class="col-md-3">
                              <div class="form-group">
                                <label for="fileKTP">Upload KTP <span class="text-danger">*</span></label>
                                <div class="custom-file">
                                  <input type="file" name="file_ktp" class="custom-file-input" id="fileKTP" required>
                                  <label class="custom-file-label" for="fileKTP">Pilih file...</label>
                                </div>
                              </div>
                            </div>

                            <!-- Upload Domisili -->
                            <div class="col-md-3">
                              <div class="form-group">
                                <label for="fileDomisili">Domisili Perusahaan</label>
                                <div class="custom-file">
                                  <input type="file" name="file_domisili" class="custom-file-input" id="fileDomisili">
                                  <label class="custom-file-label" for="fileDomisili">Pilih file...</label>
                                </div>
                              </div>
                            </div>

                            <script>
                              // Untuk semua input file dengan class .custom-file-input
                              document.querySelectorAll('.custom-file-input').forEach(input => {
                                input.addEventListener('change', function() {
                                  const fileName = this.files[0]?.name || 'Pilih file...';
                                  this.nextElementSibling.innerText = fileName;
                                });
                              });
                            </script>

                          </div>
                          <div class="">
                            <div class="form-group">
                              <label>Jaminan</label>
                              <select name="jaminan_pribadi[]" class="form-control select2" multiple>
                                <?php foreach ($jaminan as $j): ?>
                                  <option placeholder="Pilih Jaminan" value="<?= $j['constants_id'] ?>"><?= $j['category_name'] ?></option>
                                <?php endforeach; ?>
                              </select>
                            </div>

                          </div>
                        </div>
                        <style>
                          /* CSS untuk Multiple Select */
                          .multiple-select {
                            height: auto;
                            min-height: 120px;
                            padding: 6px;
                            border: 1px solid #ced4da;
                            border-radius: 4px;
                          }

                          .multiple-select option {
                            padding: 8px;
                            margin: 2px 0;
                            border-radius: 3px;
                            cursor: pointer;
                            transition: all 0.2s;
                          }

                          .multiple-select option:hover {
                            background-color: #e9ecef;
                          }

                          .multiple-select option:checked {
                            background-color: #007bff;
                            color: white;
                          }
                        </style>
                        <!-- <script>
            // Fungsi toggle form yang diperbaiki
            function toggleForm() {
              const jenis = document.getElementById('tipe_penyewa').value;
              const formPribadi = document.getElementById('form_sewa_pribadi');
              const formPerusahaan = document.getElementById('form_sewa_perusahaan');

              if (jenis === 'pribadi') {
                formPribadi.style.display = 'flex';
                formPerusahaan.style.display = 'none';

                // Reset dan validasi form perusahaan
                formPerusahaan.querySelectorAll('input, select').forEach(el => {
                  el.required = false;
                  if (el.tagName === 'INPUT') el.value = '';
                });

              } else {
                formPribadi.style.display = 'none';
                formPerusahaan.style.display = 'flex';

                // Reset dan validasi form pribadi
                formPribadi.querySelectorAll('input, select').forEach(el => {
                  el.required = false;
                  if (el.tagName === 'INPUT') el.value = '';
                });
              }
            }

            // Inisialisasi saat halaman dimuat
            document.addEventListener('DOMContentLoaded', () => {
              toggleForm();
              document.getElementById('tipe_penyewa').addEventListener('change', toggleForm);
            });
          </script> -->
                        <!-- Baris Item -->

                      </div>
                      <div class="row mb-4" style="margin-right: 0; margin-left: 0;">
                        <div class="col-12" style="padding: 0;">
                          <h5>Item Sewa</h5>
                          <div class="table-responsive">
                            <table class="table table-bordered" id="item_table">
                              <thead>
                                <tr>
                                  <th width="40%">Produk</th>
                                  <th width="20%">Qty</th>
                                  <th width="30%">Harga/Jam</th>
                                  <th width="10%"></th>
                                </tr>
                              </thead>
                              <tbody>
                                <tr>
                                  <td>
                                    <select name="item_name[]" class="form-control" required>

                                      <option value=""></option>

                                    </select>
                                  </td>
                                  <td><input type="number" name="qty_hrs[]" class="form-control" min="1" value="1" required></td>
                                  <td><input type="number" name="unit_price[]" class="form-control" value="" required></td>
                                  <td><button type="button" class="btn btn-danger btn-sm" disabled><i class="fa fa-times"></i></button></td>
                                </tr>
                              </tbody>
                            </table>
                          </div>
                          <button type="button" id="add_item" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Tambah Item
                          </button>

                          <script>
                            $(document).ready(function() {
                              // Function to toggle button visibility
                              function toggleAddItemButton() {
                                const tipePenyewa = $('#tipe_penyewa').val();
                                if (tipePenyewa === 'pribadi') {
                                  $('#add_item').hide();
                                } else {
                                  $('#add_item').show();
                                }
                              }

                              // Initial toggle when page loads
                              toggleAddItemButton();

                              // Toggle when selection changes
                              $('#tipe_penyewa').on('change', toggleAddItemButton);
                            });
                          </script>

                        </div>
                      </div>


                      <!-- Catatan -->
                      <div class="row mb-4" style="margin-left: 0; margin-right:0;">
                        <div class="col-md-12" style="padding:0;">
                          <div class="form-group">
                            <label>Catatan</label>
                            <textarea name="invoice_note" class="form-control" rows="3"></textarea>
                          </div>
                        </div>
                      </div>



                    </div>
                  </div>



                  <script>
                    // Fungsi untuk dropdown wilayah
                    // Inisialisasi awal
                    document.addEventListener('DOMContentLoaded', function() {
                      toggleJenisSewa();
                    });

                    document.getElementById('tipe_penyewa').addEventListener('change', toggleJenisSewa);

                    function toggleJenisSewa() {
                      const jenis = document.getElementById('tipe_penyewa').value;
                      const formPribadi = document.getElementById('form_sewa_pribadi');
                      const formPerusahaan = document.getElementById('form_sewa_perusahaan');

                      if (jenis === 'pribadi') {
                        formPribadi.style.display = 'block';
                        formPerusahaan.style.display = 'none';
                        // Validasi required
                        formPerusahaan.querySelectorAll('[required]').forEach(el => el.removeAttribute('required'));
                        formPribadi.querySelectorAll('[required]').forEach(el => el.setAttribute('required', true));
                      } else {
                        formPribadi.style.display = 'none';
                        formPerusahaan.style.display = 'block';
                        // Validasi required
                        formPribadi.querySelectorAll('[required]').forEach(el => el.removeAttribute('required'));
                        formPerusahaan.querySelectorAll('[required]').forEach(el => el.setAttribute('required', true));
                      }
                    }


                    function updateWilayah(parentId, childType, targetId, isKtp = true) {
                      const prefix = isKtp ? '_ktp' : '_current';
                      const parentValue = document.getElementById(parentId + prefix).value;
                      const target = document.getElementById(targetId + prefix);

                      target.innerHTML = '<option value="">Loading...</option>';

                      let filtered = [];
                      switch (childType) {
                        case 'regency':
                          filtered = wilayahData.regencies.filter(r => r.province_id == parentValue);
                          break;
                        case 'district':
                          filtered = wilayahData.districts.filter(d => d.regency_id == parentValue);
                          break;
                        case 'village':
                          filtered = wilayahData.villages.filter(v => v.district_id == parentValue);
                          break;
                      }

                      target.innerHTML = '<option value="">Pilih...</option>';
                      filtered.forEach(item => {
                        const option = document.createElement('option');
                        option.value = item.id;
                        option.textContent = item.name;
                        target.appendChild(option);
                      });
                    }

                    // Toggle form pribadi/perusahaan
                    document.getElementById('tipe_penyewa').addEventListener('change', function() {
                      const value = this.value;
                      document.getElementById('form_pribadi').style.display = value === 'pribadi' ? 'block' : 'none';
                      document.getElementById('form_perusahaan').style.display = value === 'perusahaan' ? 'block' : 'none';
                    });

                    // Dynamic item rows
                    document.getElementById('add_item').addEventListener('click', function() {
                      const table = document.getElementById('item_table').getElementsByTagName('tbody')[0];
                      const newRow = table.insertRow();

                      newRow.innerHTML = `
    <td>
      <select name="item_name[]" class="form-control" required>

          <option value=""</option>
     
      </select>
    </td>
    <td><input type="number" name="qty_hrs[]" class="form-control" min="1" value="1" required></td>
    <td><input type="number" name="unit_price[]" class="form-control" required></td>
    <td><button type="button" class="btn btn-danger btn-sm" onclick="deleteRow(this)"><i class="fa fa-times"></i></button></td>
  `;
                    });

                    function deleteRow(btn) {
                      const row = btn.parentNode.parentNode;
                      row.parentNode.removeChild(row);
                    }

                    // Inisialisasi event listener untuk dropdown wilayah
                    document.querySelectorAll('[id^="province_"]').forEach(el => {
                      el.addEventListener('change', function() {
                        const isKtp = this.id.includes('ktp');
                        updateWilayah('province', 'regency', 'regency', isKtp);
                      });
                    });

                    document.querySelectorAll('[id^="regency_"]').forEach(el => {
                      el.addEventListener('change', function() {
                        const isKtp = this.id.includes('ktp');
                        updateWilayah('regency', 'district', 'district', isKtp);
                      });
                    });

                    document.querySelectorAll('[id^="district_"]').forEach(el => {
                      el.addEventListener('change', function() {
                        const isKtp = this.id.includes('ktp');
                        updateWilayah('district', 'village', 'village', isKtp);
                      });
                    });

                    function toggleForm() {
                      const jenis = document.getElementById('tipe_penyewa').value;
                      const formPribadi = document.getElementById('form_sewa_pribadi');
                      const formPerusahaan = document.getElementById('form_sewa_perusahaan');

                      if (jenis === 'pribadi') {
                        formPribadi.style.display = 'block';
                        formPerusahaan.style.display = 'none';

                        // Matikan required di form perusahaan
                        document.querySelectorAll('#form_sewa_perusahaan [required]').forEach(el => {
                          el.required = false;
                        });

                        // Aktifkan required di form pribadi
                        document.querySelectorAll('#form_sewa_pribadi [required]').forEach(el => {
                          el.required = true;
                        });

                      } else {
                        formPribadi.style.display = 'none';
                        formPerusahaan.style.display = 'block';

                        // Matikan required di form pribadi
                        document.querySelectorAll('#form_sewa_pribadi [required]').forEach(el => {
                          el.required = false;
                        });

                        // Aktifkan required di form perusahaan
                        document.querySelectorAll('#form_sewa_perusahaan [required]').forEach(el => {
                          el.required = true;
                        });
                      }
                    }

                    // 2. Jalankan saat halaman dimuat
                    document.addEventListener('DOMContentLoaded', function() {
                      toggleForm(); // Pertama kali halaman dibuka
                    });

                    // 3. Tambahkan event listener untuk select
                    document.getElementById('tipe_penyewa').addEventListener('change', toggleForm);

                    // 4. Inisialisasi Select2 (wajib!)
                    $(document).ready(function() {
                      $('.select2').select2({
                        placeholder: "Pilih Jaminan",
                        width: '100%'
                      });
                    });

                    $(document).on('click', '.flip-pay-btn', function(e) {
                      e.preventDefault();

                      // Get the data attributes using jQuery
                      const rentalId = $(this).data('id');
                      const invoiceNo = $(this).data('invoice');

                      Swal.fire({
                        title: 'Flip Disbursement',
                        html: `
                          <p class="text-muted small mb-3">Kirim pembayaran untuk Invoice: <strong>${invoiceNo}</strong></p>
                          <input id="swal-bank" class="swal2-input mb-2" placeholder="Nama Bank (Cth: BCA, Mandiri, BRI)" style="max-width: 80%;">
                          <input id="swal-account" type="number" class="swal2-input" placeholder="Nomor Rekening" style="max-width: 80%;">
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Kirim via Flip',
                        confirmButtonColor: '#fd7e14', // Flip Orange color
                        preConfirm: () => {
                          const bank = document.getElementById('swal-bank').value;
                          const account = document.getElementById('swal-account').value;
                          if (!bank || !account) {
                            Swal.showValidationMessage('Bank dan Nomor Rekening wajib diisi!');
                            return false;
                          }
                          return {
                            bank: bank,
                            account: account
                          };
                        }
                      }).then((result) => {
                        if (result.isConfirmed) {
                          Swal.fire({
                            title: 'Memproses...',
                            text: 'Mengirim request ke API Flip',
                            allowOutsideClick: false,
                            didOpen: () => {
                              Swal.showLoading();
                            }
                          });

                          // Trigger the Controller
                          fetch("<?= site_url('erp/rentals/processFlipDisbursement') ?>", {
                              method: "POST",
                              headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': $('meta[name="X-CSRF-TOKEN"]').attr('content') // Added CSRF protection just in case!
                              },
                              body: JSON.stringify({
                                rental_id: rentalId,
                                bank_name: result.value.bank,
                                account_number: result.value.account
                              })
                            })
                            .then(response => response.json())
                            .then(data => {
                              if (data.success) {
                                Swal.fire('Berhasil!', 'Pembayaran Flip berhasil dibuat.', 'success');
                              } else {
                                Swal.fire('Gagal', data.message || 'API Flip Error', 'error');
                              }
                            })
                            .catch(error => {
                              console.error(error);
                              Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
                            });
                        }
                      });
                    });
                  </script>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                  <button type="button" class="btn btn-primary">Save changes</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <script>
        document.addEventListener('DOMContentLoaded', function() {
          $('#rentalEditModal').on('show.bs.modal', function(event) {
            const button = $(event.relatedTarget);
            const rentalId = button.data('rental-id');

            $('#displayRentalId').text(rentalId);

            // Fetch rental data from backend
            $.ajax({
              url: '/erp/get-rental/' + rentalId,
              method: 'GET',
              dataType: 'json',
              success: function(data) {
                // Populate form fields
                $('#orderNumberInput').val(data.invoice_number);
                $('#whatsappInput').val(data.whatsapp);

                // If you're loading customers dynamically, pre-select:
                $('#customerSelect').val(data.renter_id).trigger('change');

                // Populate other fields as needed
                $('#province_ktp').val(data.provinsi_ktp);
                $('#regency_ktp').val(data.kabupaten_ktp);
                $('#district_ktp').val(data.kecamatan_ktp);
                $('#village_ktp').val(data.desa_ktp);
                $('#province_current').val(data.provinsi_current);
                $('#regency_current').val(data.kabupaten_current);
                $('#district_current').val(data.kecamatan_current);
                $('#village_current').val(data.desa_current);
              },
              error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                console.log('Response Text:', xhr.responseText);
                alert('Gagal mengambil data rental.');
              }

            });
          });
        });
      </script>




      <!-- Delete Confirmation Modal -->








      <script>
        const csrfToken = '<?= csrf_hash() ?>';
        const csrfName = '<?= csrf_token() ?>';
      </script>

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

      <script>
        document.querySelectorAll('.update-payment-status').forEach(function(button) {
          button.addEventListener('click', function() {
            const rentalId = this.getAttribute('data-id');

            Swal.fire({
              title: 'Update Payment Status',
              input: 'select',
              inputOptions: {
                'paid': 'Paid',
                'half-paid': 'Half Paid',
                'not-paid': 'Not Paid'
              },
              inputPlaceholder: 'Select payment status',
              showCancelButton: true,
              confirmButtonText: 'Update',
              inputValidator: (value) => {
                if (!value) {
                  return 'You need to select a payment status';
                }
              }
            }).then((result) => {
              if (result.isConfirmed) {
                // Send to server
                fetch("<?= site_url('erp/rentals/updatePaymentStatus') ?>", {
                    method: "POST",
                    headers: {
                      'Content-Type': 'application/json',
                      'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                      rental_id: rentalId,
                      payment_status: result.value
                    })
                  })
                  .then(response => response.json())
                  .then(data => {
                    if (data.success) {
                      Swal.fire('Success!', 'Payment status updated.', 'success')
                        .then(() => location.reload());
                    } else {
                      Swal.fire('Error', data.message || 'Failed to update.', 'error');
                    }
                  })
                  .catch(error => {
                    console.error(error);
                    Swal.fire('Error', 'An error occurred.', 'error');
                  });
              }
            });
          });
        });
      </script>