<?php
/**
 * CRM Leads List View
 *
 * @var int $total_leads
 * @var int $new_leads
 * @var int $today_followups
 * @var int $today_new_leads
 * @var int $deal_leads
 * @var array $categories
 * @var array $staff_members_filter
 * @var array $upcoming_reminders
 */
use App\Models\CrmCategoriesModel;

$total_leads          = $total_leads ?? 0;
$new_leads            = $new_leads ?? 0;
$today_followups      = $today_followups ?? 0;
$today_new_leads      = $today_new_leads ?? 0;
$deal_leads           = $deal_leads ?? 0;
$categories           = $categories ?? [];
$staff_members_filter = $staff_members_filter ?? [];
$upcoming_reminders   = $upcoming_reminders ?? [];

$session  = \Config\Services::session();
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

/* Clean Unified CRM Navigation Bar */
.crm-top-nav-card {
  background: #ffffff;
  border-radius: 12px;
  padding: 6px 10px;
  box-shadow: 0 1px 4px rgba(0,0,0,0.06);
  border: 1px solid #edf2f7;
  margin-top: 8px;
  margin-bottom: 20px;
  display: flex;
  gap: 6px;
  align-items: center;
  overflow-x: auto;
  white-space: nowrap;
  -webkit-overflow-scrolling: touch;
  scrollbar-width: thin;
}
.crm-top-nav-card::-webkit-scrollbar {
  height: 4px;
}
.crm-top-nav-card::-webkit-scrollbar-thumb {
  background: #e2e8f0;
  border-radius: 4px;
}
.crm-nav-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  border-radius: 8px;
  text-decoration: none;
  color: #475569;
  font-size: 13px;
  font-weight: 500;
  transition: all 0.15s ease;
  border: 1px solid transparent;
  flex-shrink: 0;
}
.crm-nav-pill:hover {
  color: #2563eb;
  background: #f8fafc;
  border-color: #e2e8f0;
  text-decoration: none;
}
.crm-nav-pill.active {
  background: #eff6ff;
  color: #2563eb;
  border-color: #bfdbfe;
  font-weight: 600;
}
.crm-nav-pill .pill-icon {
  width: 28px;
  height: 28px;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #f1f5f9;
  color: #64748b;
  flex-shrink: 0;
}
.crm-nav-pill.active .pill-icon {
  background: #2563eb;
  color: #ffffff;
}
.crm-nav-pill:hover:not(.active) .pill-icon {
  background: #e2e8f0;
  color: #1e293b;
}
</style>

<?php
$UsersModel = new \App\Models\UsersModel();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$is_company = ($user_info && $user_info['user_type'] == 'company');
?>

<!-- Top CRM Navigation Bar -->
<div class="crm-top-nav-card">
  <a href="<?= site_url('erp/crm-dashboard'); ?>" class="crm-nav-pill">
    <span class="pill-icon"><i data-feather="bar-chart-2" style="width:15px; height:15px;"></i></span>
    <span>Dashboard CRM</span>
  </a>
  <a href="<?= site_url('erp/crm-leads'); ?>" class="crm-nav-pill active">
    <span class="pill-icon"><i data-feather="users" style="width:15px; height:15px;"></i></span>
    <span>CRM Prospek</span>
  </a>
  <a href="<?= site_url('erp/crm-leads/find-targets'); ?>" class="crm-nav-pill">
    <span class="pill-icon"><i data-feather="map-pin" style="width:15px; height:15px;"></i></span>
    <span>Cari Target Baru</span>
  </a>
  <?php if ($is_company || in_array('crm_customers1', staff_role_resource())): ?>
  <a href="<?= site_url('erp/crm-customers'); ?>" class="crm-nav-pill">
    <span class="pill-icon"><i data-feather="user-check" style="width:15px; height:15px;"></i></span>
    <span>CRM Customer</span>
  </a>
  <?php endif; ?>
  <a href="<?= site_url('erp/crm-leads/categories'); ?>" class="crm-nav-pill">
    <span class="pill-icon"><i data-feather="tag" style="width:15px; height:15px;"></i></span>
    <span>Kategori Dinamis</span>
  </a>
  <a href="<?= site_url('erp/crm-leads/sales-deals'); ?>" class="crm-nav-pill">
    <span class="pill-icon"><i data-feather="award" style="width:15px; height:15px;"></i></span>
    <span>Rekap Deal Sales</span>
  </a>
  <?php if ($is_company || in_array('crm_chat_templates1', staff_role_resource())): ?>
  <a href="<?= site_url('erp/crm-leads/chat-templates'); ?>" class="crm-nav-pill">
    <span class="pill-icon"><i data-feather="message-circle" style="width:15px; height:15px;"></i></span>
    <span>Template Chat WA</span>
  </a>
  <?php endif; ?>
  <?php if ($is_company || in_array('crm_email_templates1', staff_role_resource())): ?>
  <a href="<?= site_url('erp/crm-leads/email-templates'); ?>" class="crm-nav-pill">
    <span class="pill-icon"><i data-feather="mail" style="width:15px; height:15px;"></i></span>
    <span>Template Email</span>
  </a>
  <?php endif; ?>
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
        <button type="button" class="btn btn-info" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;" data-toggle="modal" data-target="#massAiModal">
          <i data-feather="cpu" style="width:16px;height:16px;margin-right:6px;"></i> Chat AI Massal
        </button>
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
<div class="row mb-3 align-items-stretch">
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label">Total Prospek</div>
      <div class="exp-stat-value text-primary" id="stat_total_leads"><?= $total_leads ?></div>
      <div class="exp-stat-sub">Semua calon pelanggan</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label">Lead Baru</div>
      <div class="exp-stat-value" id="stat_new_leads" style="color: #ff4d4f;"><?= $new_leads ?></div>
      <div class="exp-stat-sub">Belum dihubungi</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label">Follow Up Hari Ini</div>
      <div class="exp-stat-value" id="stat_today_followups" style="color: #1890ff;"><?= $today_followups ?></div>
      <div class="exp-stat-sub">Sesuai jadwal</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label">Prospek Ditambahkan Hari Ini</div>
      <div class="exp-stat-value" id="stat_today_new_leads" style="color: #722ed1;"><?= $today_new_leads ?></div>
      <div class="exp-stat-sub">
        <?php if (!empty($today_new_leads_by_staff)): ?>
          <?php foreach ($today_new_leads_by_staff as $i => $sb): ?>
            <?php if ($i > 0): ?>, <?php endif; ?><?= esc($sb['name']) ?> (<?= $sb['total'] ?>)
          <?php endforeach; ?>
        <?php else: ?>
          Belum ada prospek baru hari ini
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-xl col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card h-100" style="cursor: pointer;" onclick="location.href='<?= site_url('erp/crm-leads/sales-deals') ?>';">
      <div class="exp-stat-label">Deal Bulan Ini (<?= date('M Y') ?>)</div>
      <div class="exp-stat-value text-success" id="stat_deal_month"><?= $total_deal_this_month ?? $deal_leads ?></div>
      <div class="exp-stat-sub text-success font-weight-bold">Penjualan berhasil bulan ini &raquo;</div>
    </div>
  </div>
  <div class="col-xl col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card h-100" style="cursor: pointer;" onclick="location.href='<?= site_url('erp/crm-leads/sales-deals') ?>';">
      <div class="exp-stat-label">Deal Tahun Ini (<?= date('Y') ?>)</div>
      <div class="exp-stat-value text-primary" id="stat_deal_year"><?= $total_deal_this_year ?? $deal_leads ?></div>
      <div class="exp-stat-sub text-primary font-weight-bold">Total akumulasi tahun ini &raquo;</div>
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
  <div id="add_form" class="collapse add-form" data-parent="#accordion">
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
              <select class="form-control select2-category-add" name="category_id" required style="width:100%;">
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= $cat['category_id'] ?>"><?= esc($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nomor HP / WhatsApp</label>
              <input class="form-control" placeholder="Contoh: 08123456789" name="contact_number" type="text" pattern="[0-9]*" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '');">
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

        <select id="filter_staff_id" class="form-control" style="border-radius:8px;font-size:13px;width:220px;">
          <option value="">Semua Staff</option>
          <?php foreach ($staff_members_filter as $sm): ?>
            <option value="<?= $sm['user_id'] ?>"><?= esc(trim($sm['first_name'] . ' ' . $sm['last_name'])) ?></option>
          <?php endforeach; ?>
        </select>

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
            <th>Nomor HP / Status</th>
            <th>Lead Score</th>
            <th>Next</th>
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
          <p class="mb-0 text-sm">Sistem akan melakukan pengecekan duplikat berdasarkan <b>Nomor HP</b> atau <b>Email</b>, dan hanya menyimpan <b>Nomor HP (WhatsApp)</b>. Nomor telepon kantor/landline (seperti 021-xxxx) akan otomatis dilewati.</p>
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

<!-- Mass AI Chat Modal (Anti-Bot Spam WhatsApp) -->
<div class="modal fade" id="massAiModal" tabindex="-1" role="dialog" aria-labelledby="massAiModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title text-white font-weight-bold" id="massAiModalLabel"><i class="feather icon-cpu mr-2"></i> Mass AI Chat Generator</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info py-2 text-sm">
          <i class="feather icon-info mr-1"></i> Fitur AI ini akan menyusun <b>draf pesan WhatsApp unik & bervariasi</b> untuk tiap-tiap client agar topik pesan sama, namun struktur kata bervariasi.
        </div>

        <form id="mass_ai_form">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold text-sm">Target Kategori Prospek</label>
                <select class="form-control" name="category_id" id="mass_category_id">
                  <option value="all">-- Semua Kategori --</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['category_id'] ?>"><?= esc($cat['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold text-sm">Pilih Topik Utama Pesan</label>
                <select class="form-control" name="topic" id="mass_topic_select">
                  <option value="penawaran_rental" selected>Penawaran Rental Laptop & IT</option>
                  <option value="sapaan_awal">Penyapaan Awal & Perkenalan</option>
                  <option value="followup_penawaran">Follow Up Penawaran yang Lalu</option>
                  <option value="promo_khusus">Informasikan Promo / Benefit IT</option>
                  <option value="custom">Topik / Intensi Khusus...</option>
                </select>
              </div>
            </div>
            <div class="col-md-12 d-none" id="mass_custom_topic_wrapper">
              <div class="form-group">
                <label class="font-weight-bold text-sm">Topik / Pesan Dasar Khusus</label>
                <input type="text" class="form-control" name="custom_topic" id="mass_custom_topic" placeholder="Tuliskan topik/pesan dasar yang ingin disampaikan ke semua client...">
              </div>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted"><i class="feather icon-info mr-1"></i> Proses berjalan bertahap per batch 5 client agar koneksi lancar.</small>
            <div>
              <button type="submit" class="btn btn-primary font-weight-bold" id="btn_process_mass_ai">
                <i class="feather icon-zap mr-1"></i> Mulai Proses AI
              </button>
              <button type="button" class="btn btn-warning font-weight-bold d-none" id="btn_pause_mass_ai">
                <i class="feather icon-pause mr-1"></i> Pause
              </button>
              <button type="button" class="btn btn-danger font-weight-bold d-none" id="btn_stop_mass_ai">
                <i class="feather icon-square mr-1"></i> Stop
              </button>
            </div>
          </div>
        </form>

        <hr>

        <div id="mass_ai_loading" class="d-none my-3">
          <div class="progress mb-2" style="height: 18px; border-radius: 9px; box-shadow: inset 0 1px 3px rgba(0,0,0,.1);">
            <div id="mass_progress_bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary font-weight-bold" role="progressbar" style="width: 0%; font-size: 11px;">0%</div>
          </div>
          <div class="text-center">
            <small id="mass_progress_status" class="text-primary font-weight-bold">Persiapan memproses variasi AI untuk setiap client...</small>
            <br>
            <small class="text-muted text-xs">Memproses per batch.</small>
          </div>
        </div>

        <div id="mass_ai_results" class="d-none">
          <!-- Bulk Action Bar -->
          <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded border flex-wrap gap-2">
            <div class="custom-control custom-checkbox text-sm">
              <input type="checkbox" class="custom-control-input" id="check_all_mass_results">
              <label class="custom-control-label font-weight-bold text-dark" for="check_all_mass_results">
                Pilih Semua Hasil (<span id="selected_count_span">0</span> terpilih)
              </label>
            </div>
            <div>
              <button type="button" class="btn btn-sm btn-success font-weight-bold mr-1 d-none" id="btn_bulk_open_wa">
                <i class="fab fa-whatsapp mr-1"></i> Buka WA Terpilih (<span class="selected_num">0</span>)
              </button>
              <button type="button" class="btn btn-sm btn-primary font-weight-bold d-none" id="btn_bulk_mark_wa">
                <i class="feather icon-check-circle mr-1"></i> Tandai Status "Sudah WA" (<span class="selected_num">0</span>)
              </button>
            </div>
          </div>

          <h6 class="font-weight-bold text-dark mb-2">Hasil Variasi AI Siap Kirim (<span id="mass_count_span">0</span> Client)</h6>
          <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
            <table class="table table-bordered table-striped table-hover text-sm">
              <thead class="bg-light">
                <tr>
                  <th style="width: 5%; text-align: center;">#</th>
                  <th style="width: 25%;">Client / Perusahaan</th>
                  <th>Pesan AI Unik (Anti-Bot)</th>
                  <th style="width: 15%; text-align: center;">Aksi</th>
                </tr>
              </thead>
              <tbody id="mass_results_tbody">
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Email Preview / Send Modal -->
<div class="modal fade" id="emailPreviewModal" tabindex="-1" role="dialog" aria-labelledby="emailPreviewModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="emailPreviewModalLabel"><i class="feather icon-mail mr-1"></i> Preview &amp; Kirim Email</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div id="email_preview_loading" class="text-center py-4">
          <i class="fas fa-spinner fa-spin"></i> Memuat draft email...
        </div>
        <div id="email_preview_content" class="d-none">
          <div class="form-group">
            <label class="font-weight-bold" style="font-size:90%;color:#4e5d78;">Gunakan Template</label>
            <select id="email_template_select" class="form-control">
              <option value="">-- Pilih Template --</option>
            </select>
          </div>
          <div class="form-group">
            <label class="font-weight-bold" style="font-size:90%;color:#4e5d78;">Kepada</label>
            <input type="text" id="email_preview_to" class="form-control" readonly>
          </div>
          <div class="form-group">
            <label class="font-weight-bold" style="font-size:90%;color:#4e5d78;">Subject</label>
            <input type="text" id="email_preview_subject" class="form-control">
          </div>
          <div class="form-group">
            <label class="font-weight-bold" style="font-size:90%;color:#4e5d78;">Isi Email</label>
            <textarea id="email_preview_body" class="form-control" rows="10"></textarea>
          </div>
          <div id="email_preview_attachment_info" class="text-muted" style="font-size:12px;"></div>
        </div>
        <div id="email_preview_error" class="alert alert-danger d-none"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
        <button type="button" id="btn_send_lead_email" class="btn btn-primary d-none">
          <i class="feather icon-send mr-1"></i> Kirim Email
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Load Module JS Script -->
<script type="text/javascript">
  var main_url = "<?= site_url('erp/'); ?>";

  // Opens the "Chat" WhatsApp link into a single reusable named tab/window instead of a
  // fresh target="_blank" tab every click, so repeated chats don't pile up a stack of
  // "Share on WhatsApp" tabs. Clicking Chat on a different lead reuses & navigates the
  // same tab (it just needs focus/clicking back into if the user moved away from it).
  function openCrmWaTab(url) {
    window.open(url, 'crm_wa_chat_window');
  }

  $(document).ready(function(){
    $(".select2-category-add").select2({
      dropdownParent: $('#add_form'),
      width: '100%'
    });
    $("#filter_category_id").select2({
      width: '200px'
    });
    $("#filter_staff_id").select2({
      width: '220px'
    });

    // The Search/Reset buttons and table ajax config live in a shared script we
    // don't control here, so hook into DataTables' own pre-request event to make
    // sure staff_id always rides along on every request to get-leads (initial load,
    // "Search" click, and any ajax.reload() elsewhere on this page).
    $('#xin_table').on('preXhr.dt', function(e, settings, data){
      data.staff_id = $('#filter_staff_id').val();
    });

    // Also clear the staff filter whenever "Reset" is clicked, since that button's
    // own handler doesn't know about this field.
    $('#reset_filters').on('click', function(){
      $('#filter_staff_id').val('').trigger('change');
    });

    $("#mass_topic_select").change(function(){
      if ($(this).val() === 'custom') {
        $("#mass_custom_topic_wrapper").removeClass('d-none');
      } else {
        $("#mass_custom_topic_wrapper").addClass('d-none');
      }
    });

    var isPaused  = false;
    var isStopped = false;
    var offset    = 0;
    var limit     = 5;
    var totalProcessed = 0;
    var totalLeads     = 0;
    var category_id    = '';
    var topic          = '';
    var custom_topic   = '';

    // Function to update selected bulk check counters
    function updateSelectedCounters() {
      var checkedCount = $(".mass-lead-cb:checked").length;
      $("#selected_count_span").text(checkedCount);
      $(".selected_num").text(checkedCount);

      if (checkedCount > 0) {
        $("#btn_bulk_open_wa").removeClass('d-none');
        $("#btn_bulk_mark_wa").removeClass('d-none');
      } else {
        $("#btn_bulk_open_wa").addClass('d-none');
        $("#btn_bulk_mark_wa").addClass('d-none');
      }

      var totalRows = $(".mass-lead-cb").length;
      $("#check_all_mass_results").prop('checked', totalRows > 0 && checkedCount === totalRows);
    }

    // Check All Master Toggle
    $(document).on('change', '#check_all_mass_results', function(){
      var isChecked = $(this).is(':checked');
      $(".mass-lead-cb").prop('checked', isChecked);
      updateSelectedCounters();
    });

    // Item Checkbox Toggle
    $(document).on('change', '.mass-lead-cb', function(){
      updateSelectedCounters();
    });

    // Form submit / Start Process
    $("#mass_ai_form").submit(function(e){
      e.preventDefault();

      category_id  = $("#mass_category_id").val();
      topic        = $("#mass_topic_select").val();
      custom_topic = $("#mass_custom_topic").val();

      isPaused  = false;
      isStopped = false;
      offset    = 0;
      totalProcessed = 0;
      totalLeads     = 0;

      $("#mass_ai_loading").removeClass('d-none');
      $("#mass_ai_results").addClass('d-none');
      $("#btn_process_mass_ai").addClass('d-none');
      $("#btn_pause_mass_ai").removeClass('d-none').html('<i class="feather icon-pause mr-1"></i> Pause');
      $("#btn_stop_mass_ai").removeClass('d-none');
      $("#mass_results_tbody").empty();
      $("#mass_progress_bar").css('width', '0%').text('0%');

      processBatch();
    });

    // Pause / Resume Button Click
    $("#btn_pause_mass_ai").click(function(){
      if (isPaused) {
        // Resume
        isPaused = false;
        $(this).html('<i class="feather icon-pause mr-1"></i> Pause').removeClass('btn-success').addClass('btn-warning');
        $("#mass_progress_status").html('Melanjutkan diproses... <b>' + totalProcessed + '</b> dari <b>' + totalLeads + '</b> client');
        processBatch();
      } else {
        // Pause
        isPaused = true;
        $(this).html('<i class="feather icon-play mr-1"></i> Lanjutkan (Resume)').removeClass('btn-warning').addClass('btn-success');
        $("#mass_progress_status").html('<span class="text-warning"><i class="feather icon-pause mr-1"></i> Dijeda (Paused) pada ' + totalProcessed + ' dari ' + totalLeads + ' client. Klik Lanjutkan untuk meneruskan.</span>');
      }
    });

    // Stop Button Click
    $("#btn_stop_mass_ai").click(function(){
      isStopped = true;
      isPaused  = false;
      $("#mass_ai_loading").addClass('d-none');
      $("#btn_process_mass_ai").removeClass('d-none').html('<i class="feather icon-zap mr-1"></i> Mulai Proses AI');
      $("#btn_pause_mass_ai").addClass('d-none');
      $("#btn_stop_mass_ai").addClass('d-none');
      toastr.info("Proses AI dihentikan oleh pengguna pada " + totalProcessed + " client.");
    });

    // Batch Processing Function
    function processBatch() {
      if (isPaused || isStopped) return;

      $.ajax({
        url: main_url + 'crm-leads/ai-generate-bulk-drafts',
        type: 'POST',
        data: {
          category_id: category_id,
          topic: topic,
          custom_topic: custom_topic,
          offset: offset,
          limit: limit
        },
        success: function(res){
          if (isStopped) return;

          if (res.error) {
            $("#mass_ai_loading").addClass('d-none');
            $("#btn_process_mass_ai").removeClass('d-none');
            $("#btn_pause_mass_ai").addClass('d-none');
            $("#btn_stop_mass_ai").addClass('d-none');
            toastr.error(res.error);
            return;
          }

          if (res.success) {
            totalLeads = res.total;
            totalProcessed += res.processed;

            var percent = totalLeads > 0 ? Math.round((totalProcessed / totalLeads) * 100) : 100;
            $("#mass_progress_bar").css('width', percent + '%').text(percent + '%');
            
            if (!isPaused) {
              $("#mass_progress_status").html('Diproses <b>' + totalProcessed + '</b> dari <b>' + totalLeads + '</b> client (' + percent + '%)...');
            }

            var html = "";
            $.each(res.results, function(i, item){
              html += "<tr>";
              html += "<td class='text-center'><input type='checkbox' class='mass-lead-cb' data-lead_id='" + item.lead_id + "' data-phone='" + item.phone + "' data-wa_url='" + item.wa_url + "'></td>";
              html += "<td><strong>" + item.client_name + "</strong><br><small class='text-muted'>" + item.company_name + "</small><br><span class='badge badge-light-secondary'>" + item.phone + "</span></td>";
              html += "<td><textarea class='form-control form-control-sm text-xs' rows='3' readonly>" + item.draft + "</textarea></td>";
              html += "<td class='text-center'><a href='" + item.wa_url + "' target='_blank' class='btn btn-xs btn-success waves-effect waves-light font-weight-bold'><i class='fab fa-whatsapp mr-1'></i> Chat WA</a></td>";
              html += "</tr>";
            });

            $("#mass_results_tbody").append(html);
            $("#mass_count_span").text(totalProcessed);
            $("#mass_ai_results").removeClass('d-none');
            updateSelectedCounters();

            if (!res.completed && res.processed > 0 && !isPaused && !isStopped) {
              offset = res.offset;
              processBatch();
            } else if (res.completed || res.processed === 0) {
              $("#mass_ai_loading").addClass('d-none');
              $("#btn_process_mass_ai").removeClass('d-none').html('<i class="feather icon-zap mr-1"></i> Mulai Proses AI');
              $("#btn_pause_mass_ai").addClass('d-none');
              $("#btn_stop_mass_ai").addClass('d-none');
              toastr.success("Selesai! Berhasil memproses variasi AI unik untuk " + totalProcessed + " client!");

              if (typeof window.xin_table !== 'undefined') {
                window.xin_table.api().ajax.reload();
              }
            }
          }
        },
        error: function(){
          if (isStopped) return;
          $("#mass_ai_loading").addClass('d-none');
          $("#btn_process_mass_ai").removeClass('d-none');
          $("#btn_pause_mass_ai").addClass('d-none');
          $("#btn_stop_mass_ai").addClass('d-none');
          toastr.error("Terjadi kesalahan koneksi saat memproses AI batch.");
        }
      });
    }

    // Bulk Action: Open WA links sequentially
    $("#btn_bulk_open_wa").click(function(){
      var checked = $(".mass-lead-cb:checked");
      if (checked.length === 0) {
        toastr.warning("Pilih minimal 1 client.");
        return;
      }

      toastr.info("Membuka " + checked.length + " WhatsApp chat...");
      checked.each(function(index, el){
        var url = $(el).data('wa_url');
        setTimeout(function(){
          window.open(url, '_blank');
        }, index * 400); // 400ms delay per tab
      });
    });

    // Bulk Action: Mark status as Sudah WA
    $("#btn_bulk_mark_wa").click(function(){
      var lead_ids = [];
      $(".mass-lead-cb:checked").each(function(){
        lead_ids.push($(this).data('lead_id'));
      });

      if (lead_ids.length === 0) {
        toastr.warning("Pilih minimal 1 client.");
        return;
      }

      var btn = $(this);
      btn.prop('disabled', true);

      $.ajax({
        url: main_url + 'crm-leads/bulk-update-wa-status',
        type: 'POST',
        data: { lead_ids: lead_ids },
        success: function(res){
          btn.prop('disabled', false);
          if (res.success) {
            toastr.success("Berhasil mengubah status " + res.updated + " client menjadi 'Sudah WhatsApp'!");
            if (typeof window.xin_table !== 'undefined') {
              window.xin_table.api().ajax.reload();
            }
          } else {
            toastr.error(res.error || "Gagal mengubah status.");
          }
        },
        error: function(){
          btn.prop('disabled', false);
          toastr.error("Gagal terhubung dengan server.");
        }
      });
    });

  });

  // ==========================================
  // Email Preview / Send (Chat WA Email counterpart)
  // ==========================================
  var current_email_lead_id = null;
  var current_email_template_id = null;

  function openEmailPreview(leadIdEnc, templateId) {
    current_email_lead_id = leadIdEnc;

    $('#email_preview_loading').removeClass('d-none');
    $('#email_preview_content').addClass('d-none');
    $('#email_preview_error').addClass('d-none').text('');
    $('#btn_send_lead_email').addClass('d-none');
    $('#emailPreviewModal').modal('show');

    $.ajax({
      url: main_url + 'crm-leads/render-email-draft',
      type: 'POST',
      data: {
        lead_id: leadIdEnc,
        template_id: templateId || ''
      },
      success: function(res) {
        $('#email_preview_loading').addClass('d-none');
        if (res.error) {
          $('#email_preview_error').removeClass('d-none').text(res.error);
          return;
        }

        $('#email_preview_content').removeClass('d-none');
        $('#btn_send_lead_email').removeClass('d-none');
        $('#email_preview_to').val(res.to_email + (res.to_name ? ' (' + res.to_name + ')' : ''));
        $('#email_preview_subject').val(res.subject);
        $('#email_preview_body').val(res.body);

        current_email_template_id = res.template_id_used || null;
        if (res.attachment_name) {
          var note = res.attachment_is_dynamic ? ' (PDF dibuat otomatis sesuai data lead ini)' : '';
          $('#email_preview_attachment_info').html('<i class="feather icon-paperclip mr-1"></i>Lampiran akan disertakan: <strong>' + res.attachment_name + '</strong>' + note);
        } else {
          $('#email_preview_attachment_info').text('');
        }

        var $sel = $('#email_template_select');
        $sel.find('option:not(:first)').remove();
        if (res.templates && res.templates.length) {
          res.templates.forEach(function(t) {
            var label = t.template_name + (t.is_default == 1 ? ' (Default)' : '');
            $sel.append($('<option>', { value: t.template_id, text: label }));
          });
          if (templateId) {
            $sel.val(templateId);
          }
        }
      },
      error: function() {
        $('#email_preview_loading').addClass('d-none');
        $('#email_preview_error').removeClass('d-none').text('Gagal memuat draft email dari server.');
      }
    });
  }

  $(document).ready(function(){
    $('#email_template_select').on('change', function(){
      var tmplId = $(this).val();
      if (current_email_lead_id) {
        openEmailPreview(current_email_lead_id, tmplId);
      }
    });

    $('#btn_send_lead_email').on('click', function(){
      var btn = $(this);
      var subject = $('#email_preview_subject').val();
      var body = $('#email_preview_body').val();

      if (!subject || !body) {
        toastr.error('Subject dan isi email wajib diisi.');
        return;
      }

      btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Mengirim...');

      $.ajax({
        url: main_url + 'crm-leads/send-email',
        type: 'POST',
        data: {
          lead_id: current_email_lead_id,
          subject: subject,
          body: body,
          template_id: current_email_template_id
        },
        success: function(res) {
          btn.prop('disabled', false).html('<i class="feather icon-send mr-1"></i> Kirim Email');
          if (res.error) {
            toastr.error(res.error);
          } else {
            toastr.success(res.message || 'Email berhasil dikirim.');
            $('#emailPreviewModal').modal('hide');
            if (typeof window.xin_table !== 'undefined') {
              window.xin_table.api().ajax.reload();
            }
          }
        },
        error: function(){
          btn.prop('disabled', false).html('<i class="feather icon-send mr-1"></i> Kirim Email');
          toastr.error('Gagal terhubung dengan server.');
        }
      });
    });
  });
</script>
<script src="<?= base_url('module_scripts/crm_leads.js'); ?>?v=<?= time(); ?>"></script>
