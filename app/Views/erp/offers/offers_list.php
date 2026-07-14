<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

// Get all clients for the filter dropdown
$clients = $UsersModel->where('company_id', $company_id)
                      ->where('user_type', 'customer')
                      ->orderBy('first_name', 'ASC')
                      ->findAll();

$xin_system = erp_company_settings();
?>

<!-- Top Statistics Summary Cards -->
<div class="row">
  <!-- All Offers Card -->
  <div class="col-xl-3 col-md-6 mb-3">
    <div class="card prod-p-card bg-primary text-white border-0 shadow-sm" style="border-radius: 12px; background: linear-gradient(135deg, #4f46e5, #6366f1) !important;">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col">
            <h6 class="m-b-5 text-white opacity-75">Total Penawaran</h6>
            <h3 class="m-b-0 text-white font-weight-bold"><?= $count_all; ?></h3>
          </div>
          <div class="col-auto">
            <i class="feather icon-file-text text-white" style="font-size: 28px; opacity: 0.8;"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Deal Card -->
  <div class="col-xl-3 col-md-6 mb-3">
    <div class="card prod-p-card bg-success text-white border-0 shadow-sm" style="border-radius: 12px; background: linear-gradient(135deg, #10b981, #059669) !important;">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col">
            <h6 class="m-b-5 text-white opacity-75">Deal</h6>
            <h3 class="m-b-0 text-white font-weight-bold"><?= $count_deal; ?></h3>
          </div>
          <div class="col-auto">
            <i class="feather icon-check-circle text-white" style="font-size: 28px; opacity: 0.8;"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Negosiasi & Waiting Cards -->
  <div class="col-xl-3 col-md-6 mb-3">
    <div class="card prod-p-card bg-warning text-white border-0 shadow-sm" style="border-radius: 12px; background: linear-gradient(135deg, #f59e0b, #d97706) !important;">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col">
            <h6 class="m-b-5 text-white opacity-75">Negosiasi & Follow Up</h6>
            <h3 class="m-b-0 text-white font-weight-bold"><?= $count_negotiation + $count_followup; ?></h3>
          </div>
          <div class="col-auto">
            <i class="feather icon-shuffle text-white" style="font-size: 28px; opacity: 0.8;"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Expired Card -->
  <div class="col-xl-3 col-md-6 mb-3">
    <div class="card prod-p-card bg-danger text-white border-0 shadow-sm" style="border-radius: 12px; background: linear-gradient(135deg, #ef4444, #dc2626) !important;">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col">
            <h6 class="m-b-5 text-white opacity-75">Kedaluwarsa (Expired)</h6>
            <h3 class="m-b-0 text-white font-weight-bold"><?= $count_expired; ?></h3>
          </div>
          <div class="col-auto">
            <i class="feather icon-alert-triangle text-white" style="font-size: 28px; opacity: 0.8;"></i>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Detailed Status Summary Bar -->
<div class="row mb-4">
  <div class="col-12">
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
      <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap justify-content-between text-center align-items-center">
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Draft</span>
            <span class="badge badge-light-secondary font-weight-bold" style="font-size: 13px;"><?= $count_draft; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Sudah Dikirim</span>
            <span class="badge badge-light-primary font-weight-bold" style="font-size: 13px;"><?= $count_sent; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Menunggu Respon</span>
            <span class="badge badge-light-warning font-weight-bold" style="font-size: 13px;"><?= $count_waiting; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Follow Up</span>
            <span class="badge badge-light-info font-weight-bold" style="font-size: 13px;"><?= $count_followup; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Negosiasi</span>
            <span class="badge badge-light-dark font-weight-bold" style="font-size: 13px;"><?= $count_negotiation; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Revisi</span>
            <span class="badge badge-light-warning font-weight-bold" style="font-size: 13px;"><?= $count_revision; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Deal</span>
            <span class="badge badge-light-success font-weight-bold" style="font-size: 13px;"><?= $count_deal; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Tidak Deal</span>
            <span class="badge badge-light-danger font-weight-bold" style="font-size: 13px;"><?= $count_nodeal; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Expired</span>
            <span class="badge badge-light-danger font-weight-bold" style="font-size: 13px;"><?= $count_expired; ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Main Table Card -->
<div class="row">
  <div class="col-md-12">
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
      <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center pt-4 px-4">
        <h4 class="mb-0 font-weight-bold"><i class="feather icon-file-text mr-2 text-primary"></i>Daftar Penawaran</h4>
        <a href="<?= site_url('erp/offers/create'); ?>" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm">
          <i class="feather icon-plus mr-1"></i> Buat Penawaran
        </a>
      </div>
      <div class="card-body p-4">
        <!-- Filter Row -->
        <div class="row mb-4 bg-light p-3 mx-0 rounded-lg">
          <div class="col-md-4">
            <div class="form-group mb-0">
              <label class="form-label" style="font-weight: 500;">Filter Status</label>
              <select id="filter_status" class="form-control form-control-sm select-filter">
                <option value="">Semua Status</option>
                <option value="0">Draft</option>
                <option value="1">Sudah Dikirim</option>
                <option value="2">Menunggu Respon</option>
                <option value="3">Follow Up</option>
                <option value="4">Negosiasi</option>
                <option value="5">Revisi Penawaran</option>
                <option value="6">Deal</option>
                <option value="7">Tidak Deal</option>
                <option value="8">Expired</option>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group mb-0">
              <label class="form-label" style="font-weight: 500;">Filter Pelanggan</label>
              <select id="filter_client" class="form-control form-control-sm select-filter">
                <option value="">Semua Pelanggan</option>
                <?php foreach($clients as $client): ?>
                  <option value="<?= $client['user_id']; ?>">
                    <?= $client['first_name'] . ' ' . $client['last_name']; ?>
                    <?= !empty($client['company_name']) ? ' (' . $client['company_name'] . ')' : ''; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-4 d-flex align-items-end justify-content-end">
            <button id="reset_filters" class="btn btn-secondary btn-sm rounded-pill px-3">
              <i class="feather icon-refresh-cw mr-1"></i> Reset Filter
            </button>
          </div>
        </div>

        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-hover" id="xin_offers_table" style="width:100%;">
            <thead>
              <tr class="text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                <th>No. Penawaran</th>
                <th>Pelanggan</th>
                <th>Tanggal</th>
                <th>Expired</th>
                <th>Nilai Penawaran</th>
                <th>Status</th>
                <th class="text-center" width="120px">Aksi</th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script type="text/javascript">
var main_url = "<?= site_url(); ?>";
</script>
<script src="<?= base_url('module_scripts/offers.js'); ?>" type="text/javascript"></script>
