<?php
use App\Models\CrmCategoriesModel;
$session = \Config\Services::session();
$usession = $session->get('sup_username');
?>

<style>
/* Stat Cards Styles */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

/* Search/Filter bar */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; width: 100%; }
.budget-searchbar input, .budget-searchbar select { padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; height: 38px; }
.budget-searchbar input:focus, .budget-searchbar select:focus { border-color:#6366f1; }

.reminder-alert {
  border-left: 4px solid #ffa940 !important;
  background: #fffdf9;
  border: 1px solid #ffeeba;
  border-radius: 8px;
}
</style>

<!-- Wizard-like Top Navigation Tabs -->
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item active">
      <a href="<?= site_url('erp/crm-leads');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-users"></span>
        CRM Prospek
        <div class="text-muted small">Manage Prospek / Leads</div>
      </a>
    </li>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/crm-leads/categories');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-tags"></span>
        Kategori Dinamis
        <div class="text-muted small">Manage Lead Categories</div>
      </a>
    </li>
  </ul>
</div>

<hr class="border-light m-0 mb-3">

<!-- Flash Messages -->
<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <strong>Sukses!</strong> <?= session()->getFlashdata('success') ?>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
      <span aria-hidden="true">&times;</span>
    </button>
  </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong>Gagal!</strong> <?= session()->getFlashdata('error') ?>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
      <span aria-hidden="true">&times;</span>
    </button>
  </div>
<?php endif; ?>

<!-- Title & Action Header -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        CRM Prospek
      </h4>
      <div class="d-flex align-items-center" style="gap:8px;">
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
          <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Tambah Prospek
        </a>
        <button type="button" class="btn btn-success" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;" data-toggle="modal" data-target="#importModal">
          <i data-feather="upload" style="width:15px;height:15px;margin-right:4px;"></i> Import Excel
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards -->
<div class="row mb-3">
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Prospek</div>
      <div class="exp-stat-value text-primary" id="stat_total_leads"><?= $total_leads ?></div>
      <div class="exp-stat-sub">Semua calon pelanggan</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Lead Baru</div>
      <div class="exp-stat-value" id="stat_new_leads" style="color: #ff4d4f;"><?= $new_leads ?></div>
      <div class="exp-stat-sub">Belum dihubungi</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Belum Follow Up</div>
      <div class="exp-stat-value" id="stat_uncontacted_leads" style="color: #ffa940;"><?= $uncontacted_leads ?></div>
      <div class="exp-stat-sub">Perlu follow up</div>
    </div>
  </div>
  <div class="col-xl col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Follow Up Hari Ini</div>
      <div class="exp-stat-value" id="stat_today_followups" style="color: #1890ff;"><?= $today_followups ?></div>
      <div class="exp-stat-sub">Sesuai jadwal</div>
    </div>
  </div>
  <div class="col-xl col-md-6 col-sm-12 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Lead Deal</div>
      <div class="exp-stat-value text-success" id="stat_deal_leads"><?= $deal_leads ?></div>
      <div class="exp-stat-sub">Penjualan berhasil</div>
    </div>
  </div>
</div>

<!-- Reminders alert panel -->
<?php if (!empty($reminders)): ?>
  <div class="card mb-3 shadow-sm reminder-alert" style="border: none;">
    <div class="card-body p-3">
      <h6 class="text-warning mb-2 font-weight-bold"><i class="feather icon-bell mr-1"></i> Reminder: Jadwal Follow Up Butuh Tindakan</h6>
      <div class="row">
        <?php foreach ($reminders as $rem): ?>
          <div class="col-md-6 mb-1 text-sm">
            <i class="feather icon-arrow-right text-muted"></i> 
            <a href="javascript:void(0)" data-toggle="modal" data-target=".view-modal-data" data-field_id="<?= uencode($rem['lead_id']) ?>" class="font-weight-bold text-dark">
              <?= esc($rem['client_name']) ?> (<?= esc($rem['company_name'] ?? 'No Company') ?>)
            </a> 
            - Jadwal: <span class="badge badge-light-danger"><?= date('d M Y', strtotime($rem['next_followup'])) ?></span>
            <span class="text-muted ml-1">(<?= esc($rem['status']) ?>)</span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<!-- Inline Add Form Collapsible -->
<div id="accordion">
  <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
    <div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: none;">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-users mr-2 text-primary"></i>Tambah Prospek Baru</h5>
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0">
          <i class="feather icon-minus mr-1"></i> <?php echo lang('Main.xin_hide');?>
        </a>
      </div>
      <?php $attributes = array('name' => 'add_lead', 'id' => 'xin-form', 'autocomplete' => 'off');?>
      <?= form_open('erp/crm-leads/add-lead', $attributes);?>
      <div class="card-body">
        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Client <span class="text-danger">*</span></label>
              <input class="form-control" placeholder="Nama lengkap client" name="client_name" type="text" required>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Perusahaan / Organisasi</label>
              <input class="form-control" placeholder="Nama perusahaan/instansi/sekolah" name="company_name" type="text">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Kategori <span class="text-danger">*</span></label>
              <select class="form-control" name="category_id" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= $cat['category_id'] ?>"><?= esc($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
              <input class="form-control" placeholder="Contoh: 08123456789" name="contact_number" type="text" pattern="[0-9]*" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '');" required>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Email</label>
              <input class="form-control" placeholder="Email address" name="email" type="email">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Website</label>
              <input class="form-control" placeholder="Contoh: www.perusahaan.com" name="website" type="text">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Kota</label>
              <input class="form-control" placeholder="Kota domisili" name="city" type="text">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Alamat</label>
              <input class="form-control" placeholder="Alamat lengkap" name="address" type="text">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Lead Scoring Awal (%)</label>
              <input class="form-control" name="lead_score" type="number" min="0" max="100" value="20">
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Catatan Prospek</label>
              <textarea class="form-control" placeholder="Detail kebutuhan prospek, laptop yg diincar, dll" name="notes" rows="2"></textarea>
            </div>
          </div>
        </div>
      </div>
      <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
        <button type="reset" class="btn btn-light mr-1" data-toggle="collapse" href="#add_form" aria-expanded="false">
          Reset
        </button>
        <button type="submit" class="btn btn-primary">
          Simpan Prospek
        </button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<!-- Filter Bar Card -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="budget-searchbar">
      <!-- Search bar matching style -->
      <div class="flex-fill d-flex align-items-center" style="gap:10px;">
        <select id="filter_category_id" class="form-control" style="border-radius:8px;font-size:13px;width:200px;">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['category_id'] ?>"><?= esc($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
        
        <select id="filter_status" class="form-control" style="border-radius:8px;font-size:13px;width:200px;">
          <option value="">Semua Status</option>
          <option value="Lead Baru">Lead Baru</option>
          <option value="Sudah WhatsApp">Sudah WhatsApp</option>
          <option value="Menunggu Balasan">Menunggu Balasan</option>
          <option value="Follow Up">Follow Up</option>
          <option value="Penawaran">Penawaran</option>
          <option value="Negosiasi">Negosiasi</option>
          <option value="Deal">Deal</option>
          <option value="Tidak Deal">Tidak Deal</option>
        </select>

        <input type="text" id="filter_city" placeholder="Cari kota..." style="border-radius:8px;" />
        
        <button class="btn btn-primary btn-sm" id="apply_filters" style="border-radius:8px;height:38px;">
          <i data-feather="search" style="width:13px;height:13px;margin-right:4px;"></i>Search
        </button>
        <button class="btn btn-light btn-sm" id="reset_filters" style="border-radius:8px;height:38px;">
          <i data-feather="rotate-ccw" style="width:13px;height:13px;margin-right:4px;"></i>Reset
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Database Table Card -->
<div class="card" style="border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,.04); border: none;">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
    <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-users mr-2 text-primary"></i>Database Calon Pelanggan</h5>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table" style="width:100%;">
        <thead>
          <tr>
            <th>Prospek / Perusahaan</th>
            <th>Kategori</th>
            <th>Kota</th>
            <th>Nomor HP</th>
            <th>Status</th>
            <th>Lead Score</th>
            <th>Next Follow Up</th>
            <th style="width:120px;">Aksi</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>

<!-- Modal Excel Import -->
<div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="importModalLabel"><i class="feather icon-upload mr-1"></i> Import Prospek dari Excel</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <?= form_open_multipart('erp/crm-leads/import-excel'); ?>
      <div class="modal-body">
        <div class="alert alert-info">
          <h6><i class="feather icon-info mr-1"></i> Aturan Format Berkas Excel:</h6>
          <p class="mb-1 text-sm">Minimal format sheet aktif memiliki baris header berisi:</p>
          <ul class="pl-3 mb-2 text-sm font-weight-bold">
            <li>Nama Client (Wajib)</li>
            <li>Nomor HP (Wajib)</li>
            <li>Nama Perusahaan</li>
            <li>Kategori</li>
            <li>Alamat</li>
            <li>Kota</li>
            <li>Email</li>
            <li>Website</li>
            <li>Catatan</li>
          </ul>
          <p class="mb-0 text-sm">Sistem akan melakukan pengecekan duplikat berdasarkan <b>Nomor HP</b> atau <b>Email</b>.</p>
        </div>
        
        <!-- Download Template -->
        <div class="mb-3 text-center">
          <a href="javascript:void(0)" id="download_sample_excel" class="btn btn-xs btn-outline-primary"><i class="feather icon-download"></i> Unduh Contoh Format Excel</a>
        </div>

        <div class="form-group">
          <label class="font-weight-bold">Pilih File Excel (.xlsx / .xls)</label>
          <div class="custom-file">
            <input type="file" class="custom-file-input" name="file_excel" id="file_excel" accept=".xlsx, .xls" required>
            <label class="custom-file-label" for="file_excel">Pilih berkas...</label>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">Mulai Import</button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<!-- Load Module JS Script -->
<script type="text/javascript">
  var main_url = "<?= site_url('erp/'); ?>";
</script>
<script src="<?= base_url('module_scripts/crm_leads.js'); ?>?v=<?= time(); ?>"></script>
