<?php
$session = \Config\Services::session();
$usession = $session->get('sup_username');

$default_count = 0;
if (!empty($templates)) {
    foreach ($templates as $t) {
        if (!empty($t['is_default'])) $default_count++;
    }
}
?>

<style>
/* Stat Cards Styles (Same layout style as Bugs page) */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; font-weight:600; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

/* Search bar (Same layout style as Bugs page) */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar input { flex:1; min-width:180px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.budget-searchbar input:focus { border-color:#6366f1; }

/* Dynamic Tag Badge */
.tag-badge {
  background: #ede9fe;
  color: #6366f1;
  font-weight: 700;
  font-size: 11px;
  padding: 4px 10px;
  border-radius: 8px;
  cursor: pointer;
  display: inline-block;
  margin-right: 6px;
  margin-bottom: 6px;
  user-select: all;
  transition: all 0.2s;
  border: 1px solid #ddd6fe;
}
.tag-badge:hover {
  background: #6366f1;
  color: #fff;
  border-color: #6366f1;
}

/* Template Item Card */
.tmpl-card {
  background: #fff;
  border-radius: 12px;
  padding: 18px;
  box-shadow: 0 1px 5px rgba(0,0,0,.07);
  border: 1px solid #f1f5f9;
  transition: transform 0.2s, box-shadow 0.2s;
}
.tmpl-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(0,0,0,.08);
}
.tmpl-card.is-default-tmpl {
  border: 2px solid #6366f1;
  background: #fafafa;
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
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/crm-leads/chat-templates');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-comments"></span>
        Template Chat WA
        <div class="text-muted small">Custom Pesan WhatsApp</div>
      </a>
    </li>
    <li class="nav-item active">
      <a href="<?= site_url('erp/crm-leads/email-templates');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-envelope"></span>
        Template Email
        <div class="text-muted small">Custom Email Marketing</div>
      </a>
    </li>
    <?php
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
        <div class="text-muted small">Follow-up Rutin Customer</div>
      </a>
    </li>
    <?php endif; ?>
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

<!-- Title & Primary Action Header (Same layout style as Bugs page) -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Template Email Marketing CRM
      </h4>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" id="btn_toggle_add_form" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Tambah Template Email
      </a>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards (Same layout style as Bugs page) -->
<div class="row mb-3">
    <div class="col-xl-4 col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Template Email</div>
            <div class="exp-stat-value text-primary" id="stat_total_templates"><?= count($templates ?? []) ?></div>
            <div class="exp-stat-sub">Varian Email Marketing</div>
        </div>
    </div>
    <div class="col-xl-4 col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Template Default Active</div>
            <div class="exp-stat-value" style="color: #10b981;" id="stat_default_templates"><?= $default_count ?></div>
            <div class="exp-stat-sub">Otomatis saat Klik Email</div>
        </div>
    </div>
    <div class="col-xl-4 col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Variabel Tag Dinamis</div>
            <div class="exp-stat-value" style="color: #6366f1;">6 Tag</div>
            <div class="exp-stat-sub">{nama_client}, {nama_perusahaan}...</div>
        </div>
    </div>
</div>

<!-- Inline Add Form Collapsible (Same layout style as Bugs page) -->
<div id="accordion">
    <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
        <div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06);">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
                <h5 class="m-0 font-weight-bold" style="color: #2e3a59;" id="form_card_title"><i class="feather icon-mail mr-2 text-primary"></i>Tambah Template Email</h5>
                <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0">
                    <i class="feather icon-minus mr-1"></i> Sembunyikan
                </a>
            </div>
            <form id="inline_template_form" autocomplete="off" enctype="multipart/form-data">
            <input type="hidden" name="template_id" id="form_tmpl_id" value="">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Template <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="Contoh: Template Penawaran & Follow Up" name="template_name" id="form_tmpl_name" type="text" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group pt-4">
                            <div class="custom-control custom-checkbox mt-2">
                              <input type="checkbox" class="custom-control-input" name="is_default" id="form_tmpl_is_default" value="1">
                              <label class="custom-control-label font-weight-bold text-dark" for="form_tmpl_is_default" style="font-size: 13px;">
                                Set Sebagai Template Default
                              </label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Subject Email <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="Contoh: Penawaran Kerja Sama - {nama_perusahaan}" name="subject" id="form_tmpl_subject" type="text" required>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                              <label class="font-weight-bold mb-0" style="font-size: 90%; color: #4e5d78;">Isi Email <span class="text-danger">*</span></label>
                              <small class="text-muted">Klik tag di bawah untuk menyelipkan otomatis ke isi email</small>
                            </div>
                            <div class="mb-2">
                              <span class="tag-badge" onclick="insertTagToForm('{nama_client}')">+{nama_client}</span>
                              <span class="tag-badge" onclick="insertTagToForm('{nama_perusahaan}')">+{nama_perusahaan}</span>
                              <span class="tag-badge" onclick="insertTagToForm('{kategori}')">+{kategori}</span>
                              <span class="tag-badge" onclick="insertTagToForm('{kota}')">+{kota}</span>
                              <span class="tag-badge" onclick="insertTagToForm('{alamat}')">+{alamat}</span>
                              <span class="tag-badge" onclick="insertTagToForm('{email}')">+{email}</span>
                            </div>
                            <textarea class="form-control" name="template_content" id="form_tmpl_content" rows="6" placeholder="Contoh: Halo Kak {nama_client}, kami dari Tim Istana Komputer ingin menawarkan..." required></textarea>
                            <small class="text-muted">Tag di atas hanya menyisip ke Isi Email. Untuk Subject, ketik tag secara manual, misal: Penawaran Kerja Sama - {nama_perusahaan}</small>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Lampiran File (Opsional)</label>
                            <input class="form-control-file" type="file" name="attachment" id="form_tmpl_attachment">
                            <small class="text-muted d-block mt-1" id="current_attachment_info"></small>
                            <div class="custom-control custom-checkbox mt-2 d-none" id="remove_attachment_wrapper">
                              <input type="checkbox" class="custom-control-input" name="remove_attachment" id="form_tmpl_remove_attachment" value="1">
                              <label class="custom-control-label font-weight-bold text-danger" for="form_tmpl_remove_attachment" style="font-size: 13px;">
                                Hapus lampiran saat ini
                              </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
                <button type="button" class="btn btn-light mr-1" data-toggle="collapse" href="#add_form" aria-expanded="false" id="btn_cancel_form">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary font-weight-bold" id="btn_submit_form">
                    Simpan Template
                </button>
            </div>
            </form>
        </div>
    </div>
</div>

<!-- Search & Tag Quick Helper Bar (Same layout style as Bugs page) -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="budget-searchbar">
      <input type="text" id="search_templates" placeholder="Cari nama, subject, atau isi template email..." />
      <div class="d-flex align-items-center flex-wrap" style="gap:4px;">
        <span class="text-muted text-xs font-weight-bold mr-1">Variabel:</span>
        <span class="tag-badge" title="Klik untuk menyelip tag" onclick="insertTagToForm('{nama_client}')">{nama_client}</span>
        <span class="tag-badge" title="Klik untuk menyelip tag" onclick="insertTagToForm('{nama_perusahaan}')">{nama_perusahaan}</span>
        <span class="tag-badge" title="Klik untuk menyelip tag" onclick="insertTagToForm('{kategori}')">{kategori}</span>
        <span class="tag-badge" title="Klik untuk menyelip tag" onclick="insertTagToForm('{kota}')">{kota}</span>
      </div>
    </div>
  </div>
</div>

<!-- Templates Cards List Grid -->
<div class="row" id="templates_container">
  <?php if (!empty($templates)): ?>
    <?php foreach ($templates as $t): ?>
      <div class="col-md-6 col-lg-4 mb-3 tmpl-item-col">
        <div class="tmpl-card h-100 d-flex flex-column <?= $t['is_default'] ? 'is-default-tmpl' : '' ?>">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="font-weight-bold text-dark mb-0 text-truncate tmpl-title-text" title="<?= esc($t['template_name']) ?>">
              <?= esc($t['template_name']) ?>
            </h6>
            <?php if ($t['is_default']): ?>
              <span class="badge badge-primary px-2 py-1" style="font-size: 10px; border-radius: 6px;">⭐ Default</span>
            <?php endif; ?>
          </div>
          <div class="mb-2 tmpl-subject-text" style="font-size: 12px; color: #6366f1; font-weight: 700;">
            <i class="feather icon-tag mr-1"></i><?= esc($t['subject']) ?>
          </div>
          <div class="p-3 rounded bg-light mb-3 flex-fill tmpl-content-text" style="font-size: 12px; color: #334155; white-space: pre-wrap; font-family: inherit; max-height: 160px; overflow-y: auto; border: 1px solid #e2e8f0;">
            <?= esc($t['template_content']) ?>
          </div>
          <?php if (!empty($t['attachment_name'])): ?>
            <div class="mb-2">
              <span class="badge badge-light-secondary" style="font-size: 10.5px;" title="<?= esc($t['attachment_name']) ?>">
                <i class="feather icon-paperclip mr-1"></i><?= esc($t['attachment_name']) ?>
              </span>
            </div>
          <?php endif; ?>
          <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-auto" style="gap:4px;">
            <?php if (!$t['is_default']): ?>
              <button type="button" class="btn btn-xs btn-outline-primary btn-set-default font-weight-bold" data-id="<?= $t['template_id'] ?>" style="border-radius:6px;font-size:11px;">
                <i class="feather icon-star mr-1"></i> Set Default
              </button>
            <?php else: ?>
              <span class="text-xs text-success font-weight-bold"><i class="feather icon-check-circle mr-1"></i> Aktif Default</span>
            <?php endif; ?>

            <div>
              <button type="button" class="btn btn-xs btn-outline-secondary btn-edit-template font-weight-bold" data-id="<?= $t['template_id'] ?>" style="border-radius:6px;font-size:11px;">
                <i class="feather icon-edit mr-1"></i> Edit
              </button>
              <?php if (!$t['is_default']): ?>
                <button type="button" class="btn btn-xs btn-outline-danger btn-delete-template" data-id="<?= $t['template_id'] ?>" data-name="<?= esc($t['template_name']) ?>" style="border-radius:6px;font-size:11px;">
                  <i class="feather icon-trash-2"></i>
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="col-12 text-center py-5 text-muted">
      <i class="feather icon-mail mb-2" style="font-size: 36px; color: #cbd5e1;"></i>
      <p class="mb-0 font-weight-bold">Belum ada template email yang dibuat.</p>
      <small>Klik "+ Tambah Template Email" di atas untuk membuat template baru.</small>
    </div>
  <?php endif; ?>
</div>

<script type="text/javascript">
function insertTagToForm(tag) {
  var $txt = $("#form_tmpl_content");
  var caretPos = $txt[0].selectionStart || $txt.val().length;
  var textAreaTxt = $txt.val();
  $txt.val(textAreaTxt.substring(0, caretPos) + tag + textAreaTxt.substring(caretPos));
  $txt.focus();
}

$(document).ready(function() {
  var mainUrl = "<?= site_url('erp/crm-leads/') ?>";

  // Reset form when opening Add
  $("#btn_toggle_add_form").click(function() {
    if (!$("#add_form").hasClass("show")) {
      $("#inline_template_form")[0].reset();
      $("#form_tmpl_id").val('');
      $("#form_card_title").html('<i class="feather icon-mail mr-2 text-primary"></i>Tambah Template Email');
      $("#btn_submit_form").text('Simpan Template');
      $("#current_attachment_info").text('');
      $("#remove_attachment_wrapper").addClass('d-none');
      $("#form_tmpl_remove_attachment").prop('checked', false);
    }
  });

  // Edit Template
  $(document).on("click", ".btn-edit-template", function() {
    var id = $(this).data('id');
    $.ajax({
      url: mainUrl + 'read-email-template',
      type: 'GET',
      data: { id: id },
      dataType: 'json',
      success: function(res) {
        if (res.success) {
          var t = res.template;
          $("#form_tmpl_id").val(t.template_id);
          $("#form_tmpl_name").val(t.template_name);
          $("#form_tmpl_subject").val(t.subject);
          $("#form_tmpl_content").val(t.template_content);
          $("#form_tmpl_is_default").prop('checked', t.is_default == 1);
          $("#form_tmpl_attachment").val('');
          $("#form_tmpl_remove_attachment").prop('checked', false);

          if (t.attachment_name) {
            $("#current_attachment_info").html('<i class="feather icon-paperclip mr-1"></i>Lampiran saat ini: <strong>' + t.attachment_name + '</strong> (pilih file baru untuk mengganti)');
            $("#remove_attachment_wrapper").removeClass('d-none');
          } else {
            $("#current_attachment_info").text('Belum ada lampiran.');
            $("#remove_attachment_wrapper").addClass('d-none');
          }

          $("#form_card_title").html('<i class="feather icon-edit mr-2 text-primary"></i>Edit Template Email');
          $("#btn_submit_form").text('Update Template');
          $("#add_form").collapse('show');
          $('html, body').animate({ scrollTop: $("#add_form").offset().top - 100 }, 400);
        } else {
          toastr.error(res.error || 'Gagal mengambil data template.');
        }
      }
    });
  });

  // Submit Form Add/Edit
  $("#inline_template_form").submit(function(e) {
    e.preventDefault();
    var id = $("#form_tmpl_id").val();
    var url = id ? mainUrl + 'edit-email-template' : mainUrl + 'add-email-template';
    var $btn = $("#btn_submit_form");
    var formData = new FormData(this);

    $btn.prop('disabled', true).text('Menyimpan...');

    $.ajax({
      url: url,
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      dataType: 'json',
      success: function(res) {
        if (res.success) {
          toastr.success(res.message);
          $("#add_form").collapse('hide');
          $("#inline_template_form")[0].reset();
          setTimeout(function() { location.reload(); }, 500);
        } else {
          toastr.error(res.error || 'Gagal menyimpan template.');
        }
      },
      error: function() {
        toastr.error('Terjadi kesalahan server.');
      },
      complete: function() {
        $btn.prop('disabled', false).text('Simpan Template');
      }
    });
  });

  // Set Default Template
  $(document).on("click", ".btn-set-default", function() {
    var id = $(this).data('id');
    $.ajax({
      url: mainUrl + 'set-default-email-template',
      type: 'POST',
      data: { id: id },
      dataType: 'json',
      success: function(res) {
        if (res.success) {
          toastr.success(res.message);
          setTimeout(function() { location.reload(); }, 500);
        } else {
          toastr.error(res.error || 'Gagal mengubah default template.');
        }
      }
    });
  });

  // Delete Template
  $(document).on("click", ".btn-delete-template", function() {
    var id = $(this).data('id');
    var name = $(this).data('name');
    if (confirm("Apakah Anda yakin ingin menghapus template email '" + name + "'?")) {
      $.ajax({
        url: mainUrl + 'delete-email-template',
        type: 'POST',
        data: { id: id },
        dataType: 'json',
        success: function(res) {
          if (res.success) {
            toastr.success(res.message);
            setTimeout(function() { location.reload(); }, 500);
          } else {
            toastr.error(res.error || 'Gagal menghapus template.');
          }
        }
      });
    }
  });

  // Live Client-side Search Filter
  $("#search_templates").on("keyup", function() {
    var q = $(this).val().toLowerCase();
    $(".tmpl-item-col").each(function() {
      var title = $(this).find(".tmpl-title-text").text().toLowerCase();
      var subject = $(this).find(".tmpl-subject-text").text().toLowerCase();
      var content = $(this).find(".tmpl-content-text").text().toLowerCase();
      if (title.indexOf(q) > -1 || subject.indexOf(q) > -1 || content.indexOf(q) > -1) {
        $(this).show();
      } else {
        $(this).hide();
      }
    });
  });
});
</script>
