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
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/crm-leads');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-users"></span>
        CRM Prospek
        <div class="text-muted small">Manage Prospek / Leads</div>
      </a>
    </li>
    <li class="nav-item active">
      <a href="<?= site_url('erp/crm-customers');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-user-check"></span>
        CRM Customer
        <div class="text-muted small">Follow-up Rutin Customer (3 Bulan)</div>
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
      <div>
        <h4 class="mb-0 font-weight-bold text-dark">
          CRM Customer Management
        </h4>
        <small class="text-muted">List Customer Perusahaan & Pribadi untuk Follow Up Berkala (misal 3 Bulan Sekali)</small>
      </div>
      <div class="d-flex align-items-center" style="gap:8px;">
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
          <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Tambah Customer Baru
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards -->
<div class="row mb-3 align-items-stretch">
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label">Total Customer</div>
      <div class="exp-stat-value text-primary" id="stat_total_customers"><?= $total_customers ?></div>
      <div class="exp-stat-sub">Semua pelanggan terdaftar</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label">Customer Perusahaan</div>
      <div class="exp-stat-value text-info" id="stat_company_customers"><?= $company_customers ?></div>
      <div class="exp-stat-sub">Klien Instansi / PT / CV</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label">Customer Pribadi</div>
      <div class="exp-stat-value text-secondary" id="stat_pribadi_customers"><?= $pribadi_customers ?></div>
      <div class="exp-stat-sub">Perorangan / Personal</div>
    </div>
  </div>
  <div class="col-xl col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label">Jadwal Follow Up / Due</div>
      <div class="exp-stat-value text-danger" id="stat_due_followups"><?= $due_followups ?></div>
      <div class="exp-stat-sub text-danger font-weight-bold">Perlu dihubungi sekarang &raquo;</div>
    </div>
  </div>
  <div class="col-xl col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label">Follow Up Bulan Ini</div>
      <div class="exp-stat-value text-success" id="stat_followedup_this_month"><?= $followedup_this_month ?></div>
      <div class="exp-stat-sub text-success font-weight-bold">Selesai dihubungi bulan ini</div>
    </div>
  </div>
</div>

<!-- Reminders Alert Panel -->
<?php if (!empty($reminders)): ?>
  <div class="card mb-3 shadow-sm reminder-alert" style="border: none;">
    <div class="card-body p-3">
      <h6 class="text-warning mb-2 font-weight-bold"><i class="feather icon-bell mr-1"></i> Reminder: Customer Waktunya Di-Follow Up (Rutin 3 Bulan)</h6>
      <div class="row">
        <?php foreach ($reminders as $rem): ?>
          <div class="col-md-6 mb-1 text-sm">
            <i class="feather icon-arrow-right text-muted"></i> 
            <a href="javascript:void(0)" data-toggle="modal" data-target=".view-modal-data" data-field_id="<?= uencode($rem['customer_id']) ?>" class="font-weight-bold text-dark">
              [<?= esc($rem['customer_type']) ?>] <?= esc($rem['client_name']) ?> <?= !empty($rem['company_name']) ? '('.esc($rem['company_name']).')' : '' ?>
            </a> 
            - Jadwal: <span class="badge badge-light-danger"><?= date('d M Y', strtotime($rem['next_followup'])) ?></span>
            <span class="text-muted ml-1">(Rutin <?= intval($rem['followup_period_months']?:3) ?> Bulan)</span>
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
        <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-user-plus mr-2 text-primary"></i>Tambah Customer Baru</h5>
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0">
          <i class="feather icon-minus mr-1"></i> Sembunyikan
        </a>
      </div>
      <?php $attributes = array('name' => 'add_customer_form', 'id' => 'xin-customer-form', 'autocomplete' => 'off');?>
      <?= form_open('erp/crm-customers/add-customer', $attributes);?>
      <div class="card-body">
        <div class="row">
          <div class="col-md-3">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Tipe Customer <span class="text-danger">*</span></label>
              <select class="form-control" name="customer_type" id="add_customer_type" required>
                <option value="Perusahaan" selected>Perusahaan / Instansi</option>
                <option value="Pribadi">Pribadi / Perorangan</option>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Client / Person in Charge <span class="text-danger">*</span></label>
              <input class="form-control" placeholder="Nama lengkap customer / PIC" name="client_name" type="text" required>
            </div>
          </div>
          <div class="col-md-5" id="company_name_container">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Perusahaan / Instansi</label>
              <input class="form-control" placeholder="Contoh: PT Istana Komputer / CV Sejahtera" name="company_name" type="text">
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
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Kategori Customer</label>
              <select class="form-control" name="category_id">
                <option value="0">-- Pilih Kategori --</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= $cat['category_id'] ?>"><?= esc($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Periode Rutin Follow Up</label>
              <select class="form-control" name="followup_period_months">
                <option value="1">Setiap 1 Bulan</option>
                <option value="3" selected>Setiap 3 Bulan (Rekomendasi)</option>
                <option value="6">Setiap 6 Bulan</option>
                <option value="12">Setiap 1 Tahun (12 Bulan)</option>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Jadwal Follow Up Pertama</label>
              <input class="form-control" name="next_followup" type="date" value="<?= date('Y-m-d', strtotime('+3 months')) ?>">
              <small class="text-muted">Default 3 bulan dari hari ini</small>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Email</label>
              <input class="form-control" placeholder="Alamat email" name="email" type="email">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Kota / Domisili</label>
              <input class="form-control" placeholder="Kota domisili" name="city" type="text">
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Catatan Customer / Riwayat Kebutuhan</label>
              <textarea class="form-control" placeholder="Informasi sewa laptop terdahulu, spesifikasi favorit, dll" name="notes" rows="2"></textarea>
            </div>
          </div>
        </div>
      </div>
      <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
        <button type="reset" class="btn btn-light mr-1" data-toggle="collapse" href="#add_form" aria-expanded="false">
          Batal
        </button>
        <button type="submit" class="btn btn-primary">
          Simpan Customer CRM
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
      <div class="flex-fill d-flex align-items-center flex-wrap" style="gap:10px;">
        <select id="filter_customer_type" class="form-control" style="border-radius:8px;font-size:13px;width:180px;">
          <option value="">Semua Tipe</option>
          <option value="Perusahaan">Perusahaan</option>
          <option value="Pribadi">Pribadi</option>
        </select>

        <select id="filter_period" class="form-control" style="border-radius:8px;font-size:13px;width:180px;">
          <option value="">Semua Periode</option>
          <option value="1">Setiap 1 Bulan</option>
          <option value="3">Setiap 3 Bulan</option>
          <option value="6">Setiap 6 Bulan</option>
          <option value="12">Setiap 12 Bulan</option>
        </select>
        
        <select id="filter_status" class="form-control" style="border-radius:8px;font-size:13px;width:180px;">
          <option value="">Semua Status</option>
          <option value="Aktif">Aktif</option>
          <option value="Sudah WhatsApp">Sudah WhatsApp</option>
          <option value="Selesai Follow Up">Selesai Follow Up</option>
          <option value="Nonaktif">Nonaktif</option>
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
    <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-user-check mr-2 text-primary"></i>Database Customer (Follow-up Rutin)</h5>
    <div class="d-flex align-items-center" style="gap:8px;">
      <button type="button" class="btn btn-sm btn-outline-primary" id="btn_sync_rentals" title="Sinkronkan data sewa perusahaan dari sistem sewa / clients-list">
        <i class="feather icon-refresh-cw mr-1"></i> Sinkron Sewa Klien
      </button>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-primary">
        <i class="feather icon-plus mr-1"></i> Tambah Customer
      </a>
    </div>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table" style="width:100%;">
        <thead>
          <tr>
            <th>Customer / Perusahaan</th>
            <th>Kategori</th>
            <th>Nomor HP</th>
            <th>Periode Rutin</th>
            <th>Terakhir Follow Up</th>
            <th>Jadwal Berikutnya</th>
            <th>Status</th>
            <th style="width:120px;">Aksi</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>

<!-- Modal View / Log Follow Up -->
<div class="modal fade view-modal-data" id="viewModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" id="ajax_view_modal">
    </div>
  </div>
</div>

<!-- Modal Edit Customer -->
<div class="modal fade edit-modal-data" id="editModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" id="ajax_modal">
    </div>
  </div>
</div>



<script>
$(document).ready(function() {
    var main_url = '<?= site_url('erp/') ?>';

    // 1. Initialize DataTable
    window.xin_table = $('#xin_table').dataTable({
        "bDestroy": true,
        "ajax": {
            url : main_url + "crm-customers/get-customers",
            type : 'GET',
            data: function(d) {
                d.customer_type = $('#filter_customer_type').val();
                d.followup_period_months = $('#filter_period').val();
                d.status = $('#filter_status').val();
            }
        },
        "language": {
            "lengthMenu": "Show _MENU_ entries",
            "zeroRecords": "Tidak ada data customer ditemukan",
            "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ entries",
            "infoEmpty": "Menampilkan 0 entries",
            "infoFiltered": "(difilter dari _MAX_ total entries)",
            "search": "Cari Customer:",
            "paginate": {
                "first": "Pertama",
                "previous": "Sebelumnya",
                "next": "Selanjutnya",
                "last": "Terakhir"
            }
        }
    });

    // Update statistics cards automatically when DataTable AJAX loads
    $('#xin_table').on('xhr.dt', function(e, settings, json, xhr) {
        if (json) {
            if (json.total_customers !== undefined) $('#stat_total_customers').text(json.total_customers);
            if (json.company_customers !== undefined) $('#stat_company_customers').text(json.company_customers);
            if (json.pribadi_customers !== undefined) $('#stat_pribadi_customers').text(json.pribadi_customers);
            if (json.due_followups !== undefined) $('#stat_due_followups').text(json.due_followups);
        }
    });

    // Filter bindings
    $('#apply_filters').click(function() {
        window.xin_table.api().ajax.reload();
        toastr.success("Filter berhasil diterapkan.");
    });

    $('#reset_filters').click(function() {
        $('#filter_customer_type').val('');
        $('#filter_period').val('');
        $('#filter_status').val('');
        window.xin_table.api().ajax.reload();
        toastr.info("Filter di-reset.");
    });

    // Submit Add Customer Form
    var _custSubmitting = false;
    $(document).off('click', '#xin-customer-form button[type=submit]').on('click', '#xin-customer-form button[type=submit]', function(e) {
        e.preventDefault();

        if (_custSubmitting) return;

        var form = $('#xin-customer-form');
        if (form[0].checkValidity && !form[0].checkValidity()) {
            form[0].reportValidity();
            return;
        }

        _custSubmitting = true;
        $.ajax({
            url: form.attr('action'),
            type: "POST",
            data: form.serialize(),
            success: function (res) {
                _custSubmitting = false;
                if (res.error) {
                    toastr.error(res.error);
                } else {
                    toastr.success(res.result);
                    form[0].reset();
                    $('#add_form').collapse('hide');
                    window.xin_table.api().ajax.reload();
                }
            },
            error: function() {
                _custSubmitting = false;
                toastr.error("Terjadi kesalahan pada server.");
            }
        });
    });

    // Edit Modal Loader
    $('.edit-modal-data').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        $.ajax({
            url : main_url + "crm-customers/read-customer",
            type: "GET",
            data: 'type=edit&field_id=' + field_id,
            success: function (response) {
                if(response) {
                    $("#ajax_modal").html(response);
                }
            }
        });
    });

    // View & Follow up Modal Loader
    $('.view-modal-data').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        $.ajax({
            url : main_url + "crm-customers/read-customer",
            type: "GET",
            data: 'type=view&field_id=' + field_id,
            success: function (response) {
                if(response) {
                    $("#ajax_view_modal").html(response);
                }
            }
        });
    });

    // Delete Confirm & Action (Matches CRM Leads UI & Logic)
    var _delSubmitting = false;
    $('.delete-modal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var record_id = button.data('record-id');
        $('#delete_record').attr('action', main_url + 'crm-customers/delete-customer');
        $('input[name="token_type"]').val(record_id);
        _delSubmitting = false;
    });

    $(document).off('click', '#btn-confirm-delete').on('click', '#btn-confirm-delete', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        if (_delSubmitting) return;
        _delSubmitting = true;

        var form = $('#delete_record');
        $.ajax({
            type: "POST",
            url: form.attr('action'),
            data: form.serialize() + "&field_id=" + $('input[name="token_type"]').val(),
            success: function (res) {
                _delSubmitting = false;
                if (res.error) {
                    toastr.error(res.error);
                    if (res.csrf_hash) {
                        $('input[name="csrf_token"]').val(res.csrf_hash);
                    }
                } else {
                    $('#delete-confirm-modal').modal('hide');
                    toastr.success(res.result);
                    if (window.xin_table) {
                        window.xin_table.api().ajax.reload();
                    }
                    if (res.csrf_hash) {
                        $('input[name="csrf_token"]').val(res.csrf_hash);
                    }
                }
            },
            error: function() {
                _delSubmitting = false;
                toastr.error("Terjadi kesalahan pada server.");
            }
        });
    });

    // Instant status badge update when clicking WA Chat button + auto-reload on tab focus
    var _waCustClicked = false;
    $(document).on('click', 'a[href*="send-wa"], .crm-wa-btn', function() {
        _waCustClicked = true;
        var row = $(this).closest('tr');
        if (row.length) {
            row.find('.badge-light-primary, .badge-light-warning, .badge-light-secondary, .badge-light-success').each(function() {
                var txt = $.trim($(this).text());
                if (txt === 'Aktif' || txt === 'Jadwal Follow Up' || txt === 'Follow Up') {
                    $(this).removeClass('badge-light-primary badge-light-warning badge-light-secondary badge-light-success')
                           .addClass('badge-light-info')
                           .text('Sudah WhatsApp');
                }
            });
        }
    });

    $(window).off('focus.crmCustWa').on('focus.crmCustWa', function() {
        if (_waCustClicked) {
            _waCustClicked = false;
            setTimeout(function() {
                if (typeof window.xin_table !== 'undefined' && window.xin_table.api) {
                    window.xin_table.api().ajax.reload(null, false);
                }
            }, 300);
        }
    });

    // Tombol Sinkron Data Sewa Klien (#5811)
    $('#btn_sync_rentals').on('click', function(e) {
        e.preventDefault();
        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="feather icon-loader mr-1"></i> Menyinkronkan...');
        
        $.ajax({
            url: main_url + 'crm-customers/sync-rentals',
            type: 'POST',
            dataType: 'json',
            success: function(response) {
                $btn.prop('disabled', false).html('<i class="feather icon-refresh-cw mr-1"></i> Sinkron Sewa Klien');
                if (response.result) {
                    toastr.success(response.result);
                    if (typeof window.xin_table !== 'undefined' && window.xin_table.api) {
                        window.xin_table.api().ajax.reload(null, false);
                    }
                } else if (response.error) {
                    toastr.error(response.error);
                }
            },
            error: function() {
                $btn.prop('disabled', false).html('<i class="feather icon-refresh-cw mr-1"></i> Sinkron Sewa Klien');
                toastr.error('Terjadi kesalahan saat menyinkronkan data.');
            }
        });
    });
});
</script>
