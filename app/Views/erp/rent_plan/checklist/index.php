<?php
/**
 * Checklist Templates & Master Indikator Management
 * With DataTables Pagination, Search, and Category Filtering
 */
$total_templates = count($templates);
$total_indicators = count($indicators);
$default_template = 'Belum Diatur';
foreach ($templates as $t) {
    if (!empty($t['is_default'])) {
        $default_template = $t['nama_template'];
        break;
    }
}
?>

<style>
/* Stat Cards Styles */
.exp-stat-card { 
  background: #fff; 
  border-radius: 12px; 
  padding: 16px 20px; 
  box-shadow: 0 1px 5px rgba(0,0,0,.07); 
  border: none; 
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.exp-stat-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,.09);
}
.exp-stat-label { font-size: 11px; color: #8492a6; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
.exp-stat-value { font-size: 22px; font-weight: 700; margin-top: 4px; }
.exp-stat-sub   { font-size: 11px; color: #8492a6; margin-top: 2px; }

/* Nav Tabs Pill */
.checklist-nav-pills .nav-link {
  border-radius: 8px;
  font-weight: 600;
  font-size: 13px;
  color: #4e5d78;
  padding: 8px 16px;
  transition: all 0.2s;
}
.checklist-nav-pills .nav-link.active {
  background-color: #6366f1;
  color: #fff;
  box-shadow: 0 2px 6px rgba(99, 102, 241, 0.35);
}

/* DataTables Custom Polish */
.dataTables_wrapper .dataTables_paginate {
  padding: 12px 18px !important;
}
.dataTables_wrapper .dataTables_info {
  padding: 16px 18px !important;
  font-size: 12px;
  color: #64748b;
}
.dataTables_wrapper .dataTables_length {
  padding: 12px 18px 0 !important;
  font-size: 12px;
  color: #64748b;
}
.dataTables_wrapper .dataTables_length select {
  border-radius: 6px;
  padding: 4px 8px;
  border: 1px solid #cbd5e1;
  margin: 0 6px;
}
.dataTables_wrapper .dataTables_filter {
  padding: 12px 18px 0 !important;
  font-size: 12px;
}
.dataTables_wrapper .dataTables_filter input {
  border-radius: 8px;
  border: 1.5px solid #e2e8f0;
  padding: 6px 12px;
  margin-left: 8px;
  outline: none;
  font-size: 13px;
}
.dataTables_wrapper .dataTables_filter input:focus {
  border-color: #6366f1;
}
.page-item.active .page-link {
  background-color: #6366f1 !important;
  border-color: #6366f1 !important;
}
.page-link {
  border-radius: 6px !important;
  margin: 0 2px;
  color: #4e5d78;
}
</style>

<!-- Header Title & Action Buttons -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div>
        <h4 class="mb-0 font-weight-bold" style="color: #1a202c;">
          <i class="feather icon-check-square mr-2 text-primary"></i>Checklist Pemeriksaan Laptop
        </h4>
        <small class="text-muted">Kelola template indikator per customer / proyek rental dan integrasi scan barcode mobile</small>
      </div>
      <div class="d-flex align-items-center gap-2 mt-2 mt-sm-0">
        <a data-toggle="collapse" href="#add_template_form" aria-expanded="false" class="collapsed btn btn-primary mr-2" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
          <i class="feather icon-plus mr-1"></i> Tambah Template
        </a>
        <a data-toggle="collapse" href="#add_indicator_form" aria-expanded="false" class="collapsed btn btn-success" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;background-color:#10b981;border-color:#10b981;">
          <i class="feather icon-plus mr-1"></i> Tambah Indikator
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards -->
<div class="row mb-3">
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Template</div>
      <div class="exp-stat-value text-primary"><?= $total_templates ?></div>
      <div class="exp-stat-sub">Template proyek aktif</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Master Indikator</div>
      <div class="exp-stat-value text-success"><?= $total_indicators ?></div>
      <div class="exp-stat-sub">Software & Hardware</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Template Default</div>
      <div class="exp-stat-value text-info" style="font-size: 16px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 8px;">
        <?= esc($default_template) ?>
      </div>
      <div class="exp-stat-sub">Otomatis di Android</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Log Inspeksi</div>
      <div class="exp-stat-value text-warning">
        <a href="<?= site_url('erp/checklist-inspections') ?>" class="text-warning text-decoration-none" style="font-size: 14px;">
          Buka Audit <i class="feather icon-arrow-right ml-1"></i>
        </a>
      </div>
      <div class="exp-stat-sub">Riwayat hasil scan</div>
    </div>
  </div>
</div>

<!-- Inline Add/Edit Template Collapsible Form -->
<div id="accordion_template">
  <div id="add_template_form" class="collapse add-form" data-parent="#accordion_template">
    <div class="card mb-3" style="border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: 1px solid #e2e8f0;">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" id="tpl_form_title" style="color: #2e3a59;">
          <i class="feather icon-plus-circle mr-2 text-primary"></i>Tambah Template Proyek Baru
        </h5>
        <a data-toggle="collapse" href="#add_template_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0" onclick="resetTemplateForm();">
          <i class="feather icon-minus mr-1"></i> <?php echo lang('Main.xin_hide');?>
        </a>
      </div>
      <form id="formTemplate" onsubmit="submitTemplate(event)">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="tpl_id">
        <div class="card-body">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="tpl_nama" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">
                  Nama Template / Proyek <span class="text-danger">*</span>
                </label>
                <input type="text" class="form-control" name="nama_template" id="tpl_nama" placeholder="Contoh: Proyek BCA, Proyek BNI, QC Standard" required style="border-radius: 8px;">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="tpl_deskripsi" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">
                  Deskripsi / Catatan Proyek
                </label>
                <input type="text" class="form-control" name="deskripsi" id="tpl_deskripsi" placeholder="Contoh: Pengecekan software ujian rekrutmen BCA" style="border-radius: 8px;">
              </div>
            </div>
            <div class="col-md-6">
              <div class="custom-control custom-checkbox mt-2">
                <input type="checkbox" class="custom-control-input" id="tpl_is_default" name="is_default" value="1">
                <label class="custom-control-label font-weight-bold" for="tpl_is_default" style="font-size: 90%; color: #4e5d78;">
                  Jadikan Template Default Saat Scan Barcode
                </label>
              </div>
            </div>
            <div class="col-md-6">
              <div class="custom-control custom-checkbox mt-2">
                <input type="checkbox" class="custom-control-input" id="tpl_is_active" name="is_active" value="1" checked>
                <label class="custom-control-label font-weight-bold" for="tpl_is_active" style="font-size: 90%; color: #4e5d78;">
                  Template Aktif
                </label>
              </div>
            </div>
          </div>
        </div>
        <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
          <button type="button" class="btn btn-light mr-1" data-toggle="collapse" href="#add_template_form" aria-expanded="false" onclick="resetTemplateForm();">
            <?php echo lang('Main.xin_reset');?>
          </button>
          <button type="submit" class="btn btn-primary" id="btnSaveTemplate" style="border-radius: 8px;">
            <?php echo lang('Main.xin_save');?> Template
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Inline Add/Edit Indicator Collapsible Form -->
<div id="accordion_indicator">
  <div id="add_indicator_form" class="collapse add-form" data-parent="#accordion_indicator">
    <div class="card mb-3" style="border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: 1px solid #e2e8f0;">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" id="ind_form_title" style="color: #2e3a59;">
          <i class="feather icon-plus-circle mr-2 text-success"></i>Tambah Master Indikator Baru
        </h5>
        <a data-toggle="collapse" href="#add_indicator_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0" onclick="resetIndicatorForm();">
          <i class="feather icon-minus mr-1"></i> <?php echo lang('Main.xin_hide');?>
        </a>
      </div>
      <form id="formIndicator" onsubmit="submitIndicator(event)">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="ind_id">
        <div class="card-body">
          <div class="row">
            <div class="col-md-5">
              <div class="form-group">
                <label for="ind_nama" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">
                  Nama Indikator / Software / Hardware <span class="text-danger">*</span>
                </label>
                <input type="text" class="form-control" name="nama_indikator" id="ind_nama" placeholder="Contoh: Safe Exam Browser (SEB), Charger, Layar LCD" required style="border-radius: 8px;">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label for="ind_kategori" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">
                  Kategori <span class="text-danger">*</span>
                </label>
                <select class="form-control" name="kategori" id="ind_kategori" style="border-radius: 8px;">
                  <option value="Software">Software / Aplikasi</option>
                  <option value="Hardware">Hardware (Layar, Keyboard, Baterai)</option>
                  <option value="Kelengkapan">Kelengkapan (Charger, Mouse, Tas)</option>
                  <option value="Fisik">Kondisi Fisik / Casing</option>
                  <option value="Lainnya">Lainnya</option>
                </select>
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label for="ind_deskripsi" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">
                  Deskripsi / Petunjuk Pengecekan
                </label>
                <input type="text" class="form-control" name="deskripsi" id="ind_deskripsi" placeholder="Contoh: Versi SEB 3.4.1 terpasang normal" style="border-radius: 8px;">
              </div>
            </div>
          </div>
        </div>
        <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
          <button type="button" class="btn btn-light mr-1" data-toggle="collapse" href="#add_indicator_form" aria-expanded="false" onclick="resetIndicatorForm();">
            <?php echo lang('Main.xin_reset');?>
          </button>
          <button type="submit" class="btn btn-success" id="btnSaveIndicator" style="border-radius: 8px; background-color: #10b981; border-color: #10b981;">
            <?php echo lang('Main.xin_save');?> Indikator
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Main Table Card with Nav Pills & DataTables Pagination -->
<div class="card" style="border-radius: 12px; border: none; box-shadow: 0 1px 5px rgba(0,0,0,.06);">
  <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center" style="border-bottom: 1px solid #f1f5f9;">
    <!-- Nav Tabs -->
    <ul class="nav nav-pills checklist-nav-pills" id="checklistTab" role="tablist">
      <li class="nav-item">
        <a class="nav-link active" id="templates-tab" data-toggle="pill" href="#tab-templates" role="tab">
          <i class="feather icon-check-square mr-2"></i>Template Checklist Proyek (<?= $total_templates ?>)
        </a>
      </li>
      <li class="nav-item ml-2">
        <a class="nav-link" id="indicators-tab" data-toggle="pill" href="#tab-indicators" role="tab">
          <i class="feather icon-layers mr-2"></i>Master Indikator (<?= $total_indicators ?>)
        </a>
      </li>
    </ul>

    <div class="text-muted small mt-2 mt-md-0 font-weight-bold">
      <i class="feather icon-smartphone text-primary mr-1"></i> Terhubung ke Mobile Scan Barcode
    </div>
  </div>

  <div class="card-body p-0">
    <div class="tab-content" id="checklistTabContent">

      <!-- ========================================== -->
      <!-- TAB 1: TEMPLATE CHECKLIST PROYEK -->
      <!-- ========================================== -->
      <div class="tab-pane fade show active" id="tab-templates" role="tabpanel">
        <div class="table-responsive p-3">
          <table class="table table-hover align-middle mb-0" id="templateTable" style="width:100%;">
            <thead class="bg-light text-secondary" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">
              <tr>
                <th class="py-3 pl-3" style="width: 40%;">Nama Template & Deskripsi Proyek</th>
                <th class="py-3 text-center" style="width: 20%;">Jumlah Indikator</th>
                <th class="py-3 text-center" style="width: 15%;">Status</th>
                <th class="py-3 text-right pr-3" style="width: 25%;">Aksi</th>
              </tr>
            </thead>
            <tbody style="font-size: 13px;">
              <?php if (!empty($templates)): ?>
                <?php foreach ($templates as $tpl): ?>
                  <tr>
                    <td class="pl-3 py-3">
                      <div class="font-weight-bold text-dark mb-1" style="font-size: 14px;">
                        <?= esc($tpl['nama_template']) ?>
                        <?php if ($tpl['is_default']): ?>
                          <span class="badge badge-light-primary ml-1 font-weight-bold" style="font-size: 10px;">Default Scan</span>
                        <?php endif; ?>
                      </div>
                      <small class="text-muted d-block" style="line-height: 1.3;">
                        <?= esc($tpl['deskripsi'] ?: 'Pengecekan khusus untuk proyek / customer ini.') ?>
                      </small>
                    </td>
                    <td class="text-center py-3">
                      <span class="badge badge-light-info font-weight-bold px-3 py-2" style="font-size: 12px; border-radius: 6px;">
                        <i class="feather icon-list mr-1"></i><?= $tpl['total_indikator'] ?> Indikator Aktif
                      </span>
                    </td>
                    <td class="text-center py-3">
                      <?php if ($tpl['is_active']): ?>
                        <span class="badge badge-light-success font-weight-bold px-2 py-1" style="font-size: 11px;">Aktif</span>
                      <?php else: ?>
                        <span class="badge badge-light-secondary font-weight-bold px-2 py-1" style="font-size: 11px;">Non-Aktif</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-right pr-3 py-3">
                      <div class="d-inline-flex align-items-center">
                        <a href="<?= site_url('erp/checklist-templates/detail/' . $tpl['id']) ?>" class="btn btn-sm btn-primary px-3 shadow-none font-weight-bold" style="border-radius: 8px; font-size: 12px;" title="Atur Indikator Template">
                          <i class="feather icon-sliders mr-1"></i> Atur Indikator
                        </a>
                        <button type="button" class="btn btn-sm btn-light-secondary ml-2" style="border-radius: 8px;" onclick='openEditTemplateInline(<?= json_encode($tpl) ?>)' title="Edit Informasi">
                          <i class="feather icon-edit-2"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-light-danger ml-2" style="border-radius: 8px;" onclick="deleteTemplate(<?= $tpl['id'] ?>, '<?= esc($tpl['nama_template']) ?>')" title="Hapus Template">
                          <i class="feather icon-trash-2"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ========================================== -->
      <!-- TAB 2: MASTER INDIKATOR PENGECEKAN -->
      <!-- ========================================== -->
      <div class="tab-pane fade" id="tab-indicators" role="tabpanel">
        <!-- Category Filter Select on Top -->
        <div class="px-3 pt-3 pb-1 bg-white d-flex justify-content-between align-items-center flex-wrap">
          <div class="d-flex align-items-center mb-2">
            <span class="font-weight-bold text-muted mr-2" style="font-size: 12px;">Filter Kategori:</span>
            <select id="categorySelectFilter" class="form-control form-control-sm" style="width: 180px; border-radius: 8px;" onchange="filterCategorySelect(this.value)">
              <option value="">Semua Kategori (<?= $total_indicators ?>)</option>
              <option value="Software">Software</option>
              <option value="Hardware">Hardware</option>
              <option value="Kelengkapan">Kelengkapan</option>
              <option value="Fisik">Fisik</option>
            </select>
          </div>
        </div>

        <div class="table-responsive p-3">
          <table class="table table-hover align-middle mb-0" id="indicatorTable" style="width:100%;">
            <thead class="bg-light text-secondary" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">
              <tr>
                <th class="py-3 pl-3" style="width: 45%;">Nama Indikator & Petunjuk Pengecekan</th>
                <th class="py-3 text-center" style="width: 25%;">Kategori</th>
                <th class="py-3 text-center" style="width: 15%;">Tipe Input</th>
                <th class="py-3 text-right pr-3" style="width: 15%;">Aksi</th>
              </tr>
            </thead>
            <tbody style="font-size: 13px;">
              <?php if (!empty($indicators)): ?>
                <?php foreach ($indicators as $ind): ?>
                  <tr>
                    <td class="pl-3 py-3">
                      <div class="font-weight-bold text-dark mb-1" style="font-size: 14px;">
                        <?= esc($ind['nama_indikator']) ?>
                      </div>
                      <small class="text-muted d-block" style="line-height: 1.3;">
                        <?= esc($ind['deskripsi'] ?: 'Pemeriksaan standar fungsi dan kelengkapan unit.') ?>
                      </small>
                    </td>
                    <td class="text-center py-3">
                      <?php
                        $badgeBg = 'badge-light-primary';
                        $iconCat = 'icon-monitor';
                        if ($ind['kategori'] === 'Hardware') { $badgeBg = 'badge-light-info'; $iconCat = 'icon-hard-drive'; }
                        elseif ($ind['kategori'] === 'Kelengkapan') { $badgeBg = 'badge-light-warning'; $iconCat = 'icon-package'; }
                        elseif ($ind['kategori'] === 'Fisik') { $badgeBg = 'badge-light-danger'; $iconCat = 'icon-shield'; }
                      ?>
                      <span class="badge <?= $badgeBg ?> font-weight-bold px-3 py-1" style="font-size: 12px; border-radius: 6px;">
                        <i class="feather <?= $iconCat ?> mr-1"></i><?= esc($ind['kategori']) ?>
                      </span>
                    </td>
                    <td class="text-center py-3">
                      <span class="badge badge-light-secondary font-weight-bold px-2 py-1" style="font-size: 11px;">
                        Pass / Fail (OK/NOK)
                      </span>
                    </td>
                    <td class="text-right pr-3 py-3">
                      <div class="d-inline-flex align-items-center">
                        <button type="button" class="btn btn-sm btn-light-secondary" style="border-radius: 8px;" onclick='openEditIndicatorInline(<?= json_encode($ind) ?>)' title="Edit Indikator">
                          <i class="feather icon-edit-2 mr-1"></i> Edit
                        </button>
                        <button type="button" class="btn btn-sm btn-light-danger ml-2" style="border-radius: 8px;" onclick="deleteIndicator(<?= $ind['id'] ?>, '<?= esc($ind['nama_indikator']) ?>')" title="Hapus Indikator">
                          <i class="feather icon-trash-2"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
let dtTemplate = null;
let dtIndicator = null;

$(document).ready(function() {
  // Initialize DataTables for Template Table
  dtTemplate = $('#templateTable').DataTable({
    pageLength: 5,
    lengthMenu: [[5, 10, 25, -1], [5, 10, 25, "Semua"]],
    columnDefs: [
      { orderable: false, targets: -1 }
    ],
    order: [[0, 'asc']],
    language: {
      search: "",
      searchPlaceholder: "Cari template...",
      lengthMenu: "Tampilkan _MENU_",
      info: "Menampilkan _START_ - _END_ dari _TOTAL_ template",
      infoEmpty: "Menampilkan 0 template",
      infoFiltered: "(disaring dari _MAX_ total)",
      zeroRecords: "Tidak ada template yang cocok",
      paginate: {
        first: "Awal",
        last: "Akhir",
        next: '<i class="feather icon-chevron-right"></i>',
        previous: '<i class="feather icon-chevron-left"></i>'
      }
    }
  });

  // Initialize DataTables for Indicator Table
  dtIndicator = $('#indicatorTable').DataTable({
    pageLength: 10,
    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Semua"]],
    columnDefs: [
      { orderable: false, targets: -1 }
    ],
    order: [[0, 'asc']],
    language: {
      search: "",
      searchPlaceholder: "Cari indikator...",
      lengthMenu: "Tampilkan _MENU_",
      info: "Menampilkan _START_ - _END_ dari _TOTAL_ indikator",
      infoEmpty: "Menampilkan 0 indikator",
      infoFiltered: "(disaring dari _MAX_ total)",
      zeroRecords: "Tidak ada indikator yang cocok",
      paginate: {
        first: "Awal",
        last: "Akhir",
        next: '<i class="feather icon-chevron-right"></i>',
        previous: '<i class="feather icon-chevron-left"></i>'
      }
    }
  });

  // Auto adjust columns when switching tabs
  $('a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
    if (dtTemplate) dtTemplate.columns.adjust().draw(false);
    if (dtIndicator) dtIndicator.columns.adjust().draw(false);
  });
});

function filterCategorySelect(cat) {
  if (dtIndicator) {
    dtIndicator.column(1).search(cat).draw();
  }
}

function resetTemplateForm() {
  document.getElementById('formTemplate').reset();
  document.getElementById('tpl_id').value = '';
  document.getElementById('tpl_form_title').innerHTML = '<i class="feather icon-plus-circle mr-2 text-primary"></i>Tambah Template Proyek Baru';
  document.getElementById('tpl_is_active').checked = true;
}

function openEditTemplateInline(data) {
  resetTemplateForm();
  document.getElementById('tpl_id').value = data.id;
  document.getElementById('tpl_nama').value = data.nama_template;
  document.getElementById('tpl_deskripsi').value = data.deskripsi || '';
  document.getElementById('tpl_is_default').checked = data.is_default == 1;
  document.getElementById('tpl_is_active').checked = data.is_active == 1;
  document.getElementById('tpl_form_title').innerHTML = '<i class="feather icon-edit-2 mr-2 text-primary"></i>Edit Template: ' + data.nama_template;
  $('#add_template_form').collapse('show');
  $('html, body').animate({ scrollTop: $('#add_template_form').offset().top - 100 }, 300);
}

function submitTemplate(e) {
  e.preventDefault();
  const btn = document.getElementById('btnSaveTemplate');
  btn.disabled = true;
  btn.innerText = 'Menyimpan...';

  const formData = new FormData(document.getElementById('formTemplate'));
  fetch('<?= site_url("erp/checklist-templates/save_template") ?>', {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(res => {
    btn.disabled = false;
    btn.innerText = 'Simpan Template';
    if (res.status) {
      toastr.success(res.message);
      setTimeout(() => location.reload(), 500);
    } else {
      toastr.error(res.message);
    }
  })
  .catch(() => {
    btn.disabled = false;
    btn.innerText = 'Simpan Template';
    toastr.error('Terjadi kesalahan jaringan.');
  });
}

function deleteTemplate(id, name) {
  if (!confirm(`Hapus template "${name}"? Semua pengaturan indikator terkait template ini akan dihapus.`)) return;

  const fd = new FormData();
  fd.append('id', id);

  fetch('<?= site_url("erp/checklist-templates/delete_template") ?>', {
    method: 'POST',
    body: fd
  })
  .then(r => r.json())
  .then(res => {
    if (res.status) {
      toastr.success(res.message);
      setTimeout(() => location.reload(), 500);
    } else {
      toastr.error(res.message);
    }
  });
}

function resetIndicatorForm() {
  document.getElementById('formIndicator').reset();
  document.getElementById('ind_id').value = '';
  document.getElementById('ind_form_title').innerHTML = '<i class="feather icon-plus-circle mr-2 text-success"></i>Tambah Master Indikator Baru';
}

function openEditIndicatorInline(data) {
  resetIndicatorForm();
  document.getElementById('ind_id').value = data.id;
  document.getElementById('ind_nama').value = data.nama_indikator;
  document.getElementById('ind_kategori').value = data.kategori || 'Software';
  document.getElementById('ind_deskripsi').value = data.deskripsi || '';
  document.getElementById('ind_form_title').innerHTML = '<i class="feather icon-edit-2 mr-2 text-success"></i>Edit Indikator: ' + data.nama_indikator;
  $('#add_indicator_form').collapse('show');
  $('html, body').animate({ scrollTop: $('#add_indicator_form').offset().top - 100 }, 300);
}

function submitIndicator(e) {
  e.preventDefault();
  const btn = document.getElementById('btnSaveIndicator');
  btn.disabled = true;
  btn.innerText = 'Menyimpan...';

  const formData = new FormData(document.getElementById('formIndicator'));
  fetch('<?= site_url("erp/checklist-templates/save_indicator") ?>', {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(res => {
    btn.disabled = false;
    btn.innerText = 'Simpan Indikator';
    if (res.status) {
      toastr.success(res.message);
      setTimeout(() => location.reload(), 500);
    } else {
      toastr.error(res.message);
    }
  })
  .catch(() => {
    btn.disabled = false;
    btn.innerText = 'Simpan Indikator';
    toastr.error('Terjadi kesalahan jaringan.');
  });
}

function deleteIndicator(id, name) {
  if (!confirm(`Hapus master indikator "${name}"?`)) return;

  const fd = new FormData();
  fd.append('id', id);

  fetch('<?= site_url("erp/checklist-templates/delete_indicator") ?>', {
    method: 'POST',
    body: fd
  })
  .then(r => r.json())
  .then(res => {
    if (res.status) {
      toastr.success(res.message);
      setTimeout(() => location.reload(), 500);
    } else {
      toastr.error(res.message);
    }
  });
}
</script>
