<?php
/* User Roles view
*/
$get_animate = '';
?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">  
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable"> <a href="<?= site_url('erp/staff-list'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-user-friends"></span>
        <?= lang('Dashboard.dashboard_employees'); ?>
        <div class="text-muted small">
          <?= lang('Main.xin_set_up'); ?>
          <?= lang('Dashboard.dashboard_employees'); ?>
        </div>
      </a> </li>
    <li class="nav-item active"> <a href="<?= site_url('erp/set-roles'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-user-lock"></span>
        <?= lang('Main.xin_roles_privileges'); ?>
        <div class="text-muted small">
          <?= lang('Dashboard.left_set_roles'); ?>
        </div>
      </a> </li>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/office-shifts'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-clock"></span>
        <?= lang('Dashboard.left_office_shifts'); ?>
        <div class="text-muted small">
          <?= lang('Dashboard.xin_manage_shifts'); ?>
        </div>
      </a> </li>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/employee-exit'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-log-out"></span>
        <?= lang('Dashboard.left_employees_exit'); ?>
        <div class="text-muted small">
          <?= lang('Main.xin_set_up'); ?>
          <?= lang('Dashboard.left_employees_exit'); ?>
        </div>
      </a> </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
  <div class="card mb-2">
    <div id="accordion">
      <div class="card-header">
        <h5>
          <?= lang('Main.xin_add_new'); ?>
          <?= lang('Main.xin_employee_role'); ?>
        </h5>
        <div class="card-header-right"> <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i>
            <?= lang('Main.xin_hide'); ?>
          </a> </div>
      </div>
      <div class="card-body">
        <div class="row m-b-1">
          <div class="col-md-12">
            <?php $attributes = array('name' => 'add_role', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
            <?php $hidden = array('_user' => 0); ?>
            <?= form_open('erp/roles/add_role', $attributes, $hidden); ?>
            <div class="form-body">
              <div class="row">
                <div class="col-md-3">
                  <div class="row">
                    <div class="col-md-12">
                      <div class="form-group">
                        <label for="role_name">
                          <?= lang('Users.xin_role_name'); ?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Users.xin_role_name'); ?>" name="role_name" type="text" value="">
                      </div>
                    </div>
                  </div>
                  <div class="row">
                    <input type="checkbox" name="role_resources[]" value="0" checked style="display:none;" />
                    <div class="col-md-12">
                      <div class="form-group">
                        <label for="role_access">
                          <?= lang('Users.xin_role_access'); ?>
                          <span class="text-danger">*</span></label>
                        <select class="form-control custom-select" id="role_access" data-plugin="select_hrm" name="role_access" data-placeholder="<?= lang('Users.xin_role_access'); ?>">
                          <option value="">&nbsp;</option>
                          <option value="1">
                            <?= lang('Users.xin_role_all_menu'); ?>
                          </option>
                          <option value="2">
                            <?= lang('Users.xin_role_cmenu'); ?>
                          </option>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-12">
                      <div class="form-group">
                        <label>Template Preset <small class="text-muted">(opsional — auto-centang dari preset)</small></label>
                        <div class="input-group">
                          <select class="form-control" id="preset_select_add">
                            <option value="">-- Pilih Preset --</option>
                          </select>
                          <div class="input-group-append">
                            <button type="button" class="btn btn-outline-primary" id="btn_apply_preset_add"><i class="fa fa-check"></i> Terapkan</button>
                            <button type="button" class="btn btn-outline-danger" id="btn_delete_preset_add" title="Hapus preset ini"><i class="fa fa-trash"></i></button>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="col-md-12" id="save_preset_area_add" style="display:none">
                      <div class="input-group mb-2">
                        <input type="text" class="form-control" id="new_preset_name_add" placeholder="Nama preset baru...">
                        <div class="input-group-append">
                          <button type="button" class="btn btn-outline-success" id="btn_save_preset_add"><i class="fa fa-save"></i> Simpan Preset</button>
                        </div>
                      </div>
                    </div>
                    <div class="col-md-12 mb-2">
                      <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('save_preset_area_add').style.display = document.getElementById('save_preset_area_add').style.display==='none'?'block':'none'"><i class="fa fa-bookmark"></i> Simpan sebagai Preset Baru</button>
                    </div>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="row">
                    <div class="col-md-12">
                      <div class="form-group">
                        <label for="resources">
                          <?= lang('Staff Apps'); ?>
                        </label>
                        <div id="all_resources">
                          <div class="demo-section k-content">
                            <div>
                              <div id="treeview_r1"></div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="row">
                    <div class="col-md-12">
                      <div class="form-group">
                        <label for="resources"> <?= lang('Company Apps'); ?></label>
                        <div id="all_resources">
                          <div class="demo-section k-content">
                            <div>
                              <div id="treeview_r2"></div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="row">
                    <div class="col-md-12">
                      <div class="form-group">
                        <label for="resources"> <?= lang('Mobile Apps'); ?></label>
                        <div id="all_resources">
                          <div class="demo-section k-content">
                            <div>
                              <div id="treeview_r3"></div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="card-footer text-right">
        <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="false">
          <?= lang('Main.xin_reset'); ?>
        </button>
        &nbsp;
        <button type="submit" class="btn btn-primary">
          <?= lang('Main.xin_save'); ?>
        </button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>
<div class="card user-profile-list">
  <div class="card-header">
    <h5>
      <?= lang('Main.xin_list_all'); ?>
      <?= lang('Users.xin_roles'); ?>
    </h5>
    <div class="card-header-right"> <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
        <?= lang('Main.xin_add_new'); ?>
      </a> </div>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table">
        <thead>
          <tr>
            <th><?= lang('Users.xin_role_name'); ?></th>
            <th><?= lang('Users.xin_role_menu_per'); ?></th>
            <th><?= lang('Roles'); ?></th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>


<!-- Delete Modal -->
<div class="modal fade delete-modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title"><i class="feather icon-trash-2 mr-2"></i>Hapus Role</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body text-center">
        <p>Yakin ingin menghapus role ini?<br><strong>Tindakan tidak bisa dibatalkan.</strong></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="btn_confirm_delete_role">
          <i class="feather icon-trash-2 mr-1"></i> Hapus
        </button>
      </div>
    </div>
  </div>
</div>

<style type="text/css">
  .k-in { display: none !important; }
  td:hover .overlay-edit { opacity: 1; }
  .overlay-edit {
    opacity: 0;
    transition: opacity .2s;
    display: inline-flex;
    gap: 4px;
    margin-left: 8px;
    vertical-align: middle;
  }
  #xin_table td {
    vertical-align: middle !important;
  }
  .role-badges-container {
    display: flex;
    flex-wrap: wrap;
    align-content: flex-start;
    gap: 4px 0;
    height: 110px;
    max-height: 110px;
    overflow-y: auto;
    padding: 6px 4px;
    border-radius: 8px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
  }
  .role-badges-container::-webkit-scrollbar {
    width: 5px;
  }
  .role-badges-container::-webkit-scrollbar-track {
    background: transparent;
  }
  .role-badges-container::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
  }
  .role-badges-container::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
  }
</style>

<script>
(function() {
  const BASE = '<?= site_url() ?>';
  const CSRF_NAME = '<?= csrf_token() ?>';

  function getCheckedResources() {
    const checked = [];
    document.querySelectorAll('input[name="role_resources[]"]:checked').forEach(cb => {
      if (cb.value && cb.value !== '0') checked.push(cb.value);
    });
    const rentalKeys = ['rental1','rental_client','rental2','rental3','rental4','rental_stats','rental_clients','rental_checking','rental_agreement','rental_guarantees','rental_prices','rental_shipping','rental_reviews','rental_sources','rental_invoice_paid','rental_invoice_unpaid'];
    if (rentalKeys.some(k => checked.includes(k)) && !checked.includes('rent_plan')) {
      checked.push('rent_plan');
    }
    return checked.join(',');
  }

  function applyResources(resources) {
    const vals = resources.split(',').map(v => v.trim()).filter(Boolean);
    document.querySelectorAll('input[name="role_resources[]"]').forEach(cb => {
      cb.checked = vals.includes(cb.value);
    });
    // Trigger Kendo TreeView refresh
    ['treeview_r1','treeview_r2','treeview_r3'].forEach(id => {
      const tv = jQuery('#'+id).data('kendoTreeView');
      if (tv) tv.refresh();
    });
  }

  function loadPresets(selectEl) {
    fetch(BASE + 'erp/roles/get_presets')
      .then(r => r.json())
      .then(data => {
        selectEl.innerHTML = '<option value="">-- Pilih Preset --</option>';
        data.forEach(p => {
          const opt = document.createElement('option');
          opt.value = p.resources;
          opt.dataset.id = p.id;
          opt.textContent = p.preset_name;
          selectEl.appendChild(opt);
        });
      }).catch(() => {});
  }

  // ── FIX: Kendo TreeView tidak render di dalam Bootstrap collapse yang tersembunyi
  // Setiap kali panel Add dibuka, refresh ketiga TreeView agar muncul dengan benar
  $('#add_form').on('shown.bs.collapse', function() {
    ['treeview_r1','treeview_r2','treeview_r3'].forEach(function(id) {
      var tv = jQuery('#' + id).data('kendoTreeView');
      if (tv) {
        tv.refresh();
      }
    });
  });

  document.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('preset_select_add');
    if (sel) loadPresets(sel);

    document.getElementById('btn_apply_preset_add')?.addEventListener('click', function() {
      const val = sel?.value;
      if (!val) return toastr.warning('Pilih preset terlebih dahulu');
      applyResources(val);
      toastr.success('Preset diterapkan!');
    });

    document.getElementById('btn_delete_preset_add')?.addEventListener('click', function() {
      const opt = sel?.options[sel.selectedIndex];
      if (!opt?.dataset?.id) return toastr.warning('Pilih preset yang ingin dihapus');
      if (!confirm('Hapus preset "' + opt.textContent + '"?')) return;
      const body = new URLSearchParams({ id: opt.dataset.id });
      body.append(CSRF_NAME, '<?= csrf_hash() ?>');
      fetch(BASE + 'erp/roles/delete_preset', { method: 'POST', body })
        .then(r => r.json()).then(d => {
          if (d.success) { toastr.success('Preset dihapus'); loadPresets(sel); }
        });
    });

    document.getElementById('btn_save_preset_add')?.addEventListener('click', function() {
      const name = document.getElementById('new_preset_name_add')?.value?.trim();
      if (!name) return toastr.warning('Masukkan nama preset');
      const resources = getCheckedResources();
      const body = new URLSearchParams({ preset_name: name, resources });
      body.append(CSRF_NAME, '<?= csrf_hash() ?>');
      fetch(BASE + 'erp/roles/save_preset', { method: 'POST', body })
        .then(r => r.json()).then(d => {
          if (d.success) { toastr.success('Preset disimpan!'); loadPresets(sel); document.getElementById('save_preset_area_add').style.display = 'none'; }
          else toastr.error(d.message);
        });
    });
  });
})();

// ── EDIT ROLE MODAL ──────────────────────────────────────────────────────────
$(document).on('click', '[data-target=".edit-modal-data"]', function() {
  var fieldId   = $(this).data('field_id');
  var plainId   = $(this).data('role-id-plain');
  if (!fieldId && !plainId) { console.error('role id kosong'); return; }

  $('#ajax_modal').html('<div class="text-center p-4"><div class="spinner-border text-primary"></div><p class="mt-2">Memuat...</p></div>');
  $('.edit-modal-data').modal('show');

  var url = '<?= site_url("erp/roles/read_role") ?>?data=role&field_id=' + encodeURIComponent(fieldId);
  if (plainId) url += '&role_id_plain=' + encodeURIComponent(plainId);
  console.log('[edit role] URL:', url);

  $.ajax({
    url: url,
    type: 'GET',
    success: function(html) {
      console.log('[edit role] Success, length:', html.length);
      $('#ajax_modal').html(html);
    },
    error: function(xhr, status, err) {
      console.error('[edit role] Error:', xhr.status, xhr.responseText.substring(0,300));
      $('#ajax_modal').html('<div class="alert alert-danger m-3">Error ' + xhr.status + ': ' + err + '<br><small>' + xhr.responseText.substring(0,200) + '</small></div>');
    }
  });
});
</script>

<script>
// ── PREVIEW ROLE ─────────────────────────────────────────────────────────────
document.addEventListener('click', function(e) {
  var btn = e.target.closest('.btn-preview-role');
  if (!btn) return;

  var roleId = btn.dataset.roleId;
  if (!roleId) { toastr.error('Role ID tidak ditemukan'); return; }

  btn.disabled = true;
  btn.innerHTML = '<i class="feather icon-loader"></i>';

  // Gunakan BASE yang sudah ada di halaman ini
  var previewUrl = (typeof BASE !== 'undefined' ? BASE : '<?= site_url() ?>') + 'erp/roles/preview_login/' + roleId;

  fetch(previewUrl, {
    method: 'GET',
    credentials: 'same-origin',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
  })
  .then(function(r) {
    return r.text().then(function(text) {
      console.log('[Preview] Status:', r.status, 'Response:', text.substring(0, 300));
      if (!r.ok) throw new Error('HTTP ' + r.status + ': ' + text.substring(0, 150));
      try {
        return JSON.parse(text);
      } catch(e) {
        throw new Error('Bukan JSON: ' + text.substring(0, 200));
      }
    });
  })
  .then(function(data) {
    if (data.url) {
      window.open(data.url, '_blank');
      toastr.success('Tab preview dibuka!');
    } else {
      toastr.error(data.error || 'Gagal membuka preview');
    }
  })
  .catch(function(err) {
    console.error('[Preview] Error:', err);
    toastr.error('Gagal preview: ' + err.message);
  })
  .finally(function() {
    btn.disabled = false;
    btn.innerHTML = '<i class="feather icon-eye"></i>';
  });
});

// Delete role handler
var _deleteRoleId = null;
$(document).on('show.bs.modal', '.delete-modal', function(e) {
  _deleteRoleId = $(e.relatedTarget).data('record-id');
});
$('#btn_confirm_delete_role').on('click', function() {
  if (!_deleteRoleId) return;
  var data = new FormData();
  data.append('type', 'delete_record');
  data.append('_token', _deleteRoleId);
  data.append(CSRF_NAME, $('meta[name="csrf-token"]').attr('content') || '');
  fetch(BASE + 'erp/roles/delete_role', { method: 'POST', body: data })
    .then(r => r.json())
    .then(function(d) {
      if (d.error === '' || !d.error) {
        $('.delete-modal').modal('hide');
        toastr.success('Role berhasil dihapus');
        setTimeout(() => location.reload(), 800);
      } else {
        toastr.error('Gagal: ' + d.error);
      }
    })
    .catch(function() { toastr.error('Terjadi kesalahan'); });
});
</script>

<script>
// ── PREVIEW ROLE ─────────────────────────────────────────────────────────────
document.addEventListener('click', function(e) {
  var btn = e.target.closest('.btn-preview-role');
  if (!btn) return;

  var roleId = btn.dataset.roleId;
  if (!roleId) { toastr.error('Role ID tidak ditemukan'); return; }

  btn.disabled = true;
  btn.innerHTML = '<i class="feather icon-loader"></i>';

  // Gunakan BASE yang sudah ada di halaman ini
  var previewUrl = (typeof BASE !== 'undefined' ? BASE : '<?= site_url() ?>') + 'erp/roles/preview_login/' + roleId;

  fetch(previewUrl, {
    method: 'GET',
    credentials: 'same-origin',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
  })
  .then(function(r) {
    return r.text().then(function(text) {
      console.log('[Preview] Status:', r.status, 'Response:', text.substring(0, 300));
      if (!r.ok) throw new Error('HTTP ' + r.status + ': ' + text.substring(0, 150));
      try {
        return JSON.parse(text);
      } catch(e) {
        throw new Error('Bukan JSON: ' + text.substring(0, 200));
      }
    });
  })
  .then(function(data) {
    if (data.url) {
      window.open(data.url, '_blank');
      toastr.success('Tab preview dibuka!');
    } else {
      toastr.error(data.error || 'Gagal membuka preview');
    }
  })
  .catch(function(err) {
    console.error('[Preview] Error:', err);
    toastr.error('Gagal preview: ' + err.message);
  })
  .finally(function() {
    btn.disabled = false;
    btn.innerHTML = '<i class="feather icon-eye"></i>';
  });
});
</script>
