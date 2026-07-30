<!-- Wizard-like Top Navigation Tabs -->
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/crm-leads');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-users"></span>
        CRM Prospek
        <div class="text-muted small">Manage Prospek / Leads</div>
      </a>
    </li>
    <?php 
    $session = \Config\Services::session();
    $usession = $session->get('sup_username');
    $UsersModel = new \App\Models\UsersModel();
    $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    $is_company = ($user_info && $user_info['user_type'] == 'company');
    if ($is_company || in_array('crm_customers1', staff_role_resource())): 
    ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/crm-customers');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-user-check"></span>
        CRM Customer
        <div class="text-muted small">Follow-up Rutin Customer (3 Bulan)</div>
      </a>
    </li>
    <?php endif; ?>
    <li class="nav-item active">
      <a href="<?= site_url('erp/crm-leads/categories');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-tags"></span>
        Kategori Dinamis
        <div class="text-muted small">Manage Lead Categories</div>
      </a>
    </li>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/crm-leads/sales-deals');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-award"></span>
        Rekap Deal Sales
        <div class="text-muted small">Perolehan Deal Karyawan</div>
      </a>
    </li>
  </ul>
</div>

<hr class="border-light m-0 mb-3">

<!-- Title & Action Header -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Kategori Prospek
      </h4>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Tambah Kategori
      </a>
    </div>
  </div>
</div>

<!-- Inline Add/Edit Form Collapsible -->
<div id="accordion">
  <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
    <div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: none;">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" id="form_title" style="color: #2e3a59;"><i class="feather icon-plus mr-2 text-primary"></i>Tambah Kategori Prospek</h5>
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0">
          <i class="feather icon-minus mr-1"></i> <?php echo lang('Main.xin_hide');?>
        </a>
      </div>
      <?php $attributes = array('name' => 'add_category', 'id' => 'xin-form', 'autocomplete' => 'off');?>
      <?= form_open('erp/crm-leads/add-category', $attributes);?>
      <div class="card-body">
        <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <label for="name" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Kategori <span class="text-danger">*</span></label>
              <input class="form-control" placeholder="e.g. Event Organizer (EO), BUMN, Sekolah, Kampus" name="name" type="text" required>
            </div>
            <div class="form-group mb-0">
              <label for="template_wa" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Template WA Kategori (AI Prompt Acuan / Opsional)</label>
              <textarea class="form-control" name="template_wa" id="template_wa" rows="4" placeholder="Contoh: Halo Kak [nama], kami dari Istana Komputer ingin menawarkan kerja sama partner referral rental laptop dengan komisi 7%..."></textarea>
              <small class="text-muted"><i class="feather icon-info mr-1"></i> Teks ini akan dijadikan acuan dasar oleh AI untuk menyusun draf WA yang unik dan personal bagi setiap klien di kategori ini.</small>
            </div>
          </div>
        </div>
      </div>
      <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
        <button type="reset" class="btn btn-light mr-1" data-toggle="collapse" href="#add_form" aria-expanded="false">
          Reset
        </button>
        <button type="submit" class="btn btn-primary">
          Simpan Kategori
        </button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<!-- Category List Table Card -->
<div class="card" style="border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,.04); border: none;">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
    <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-settings mr-2 text-primary"></i>Daftar Kategori Aktif</h5>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table" style="width:100%;">
        <thead>
          <tr>
            <th>Nama Kategori</th>
            <th>Template WA (AI Acuan)</th>
            <th>Jumlah Prospek</th>
            <th style="width:100px;">Aksi</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>

<!-- Load Module JS Script -->
<script type="text/javascript">
  var main_url = "<?= site_url('erp/'); ?>";
</script>
<script src="<?= base_url('module_scripts/crm_categories.js'); ?>?v=<?= time(); ?>"></script>
