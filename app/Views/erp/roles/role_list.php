<?php
/* User Roles view
*/
?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if (in_array('6', super_user_role_resource())) { ?>
      <li class="nav-item clickable"> <a href="<?= site_url('erp/super-users'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-user-plus"></span>
          <?= lang('Main.xin_super_users'); ?>
          <div class="text-muted small">
            <?= lang('Main.xin_set_up'); ?>
            <?= lang('Main.xin_super_users'); ?>
          </div>
        </a> </li>
    <?php } ?>
    <?php if (in_array('7', super_user_role_resource())) { ?>
      <li class="nav-item active"> <a href="<?= site_url('erp/users-role'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-unlock"></span>
          <?= lang('Users.xin_hr_report_user_roles'); ?>
          <div class="text-muted small">
            <?= lang('Main.xin_set_up'); ?>
            <?= lang('Users.xin_hr_report_user_roles'); ?>
          </div>
        </a> </li>
    <?php } ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
  <div id="accordion">
    <?php $attributes = array('name' => 'add_role', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
    <?php $hidden = array('_user' => 0); ?>
    <?php echo form_open('erp/users/add_role', $attributes, $hidden); ?>
    <div class="row">
      <div class="col-md-8">
        <div class="card mb-2">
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
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="role_name">
                    <?= lang('Users.xin_role_name'); ?>
                    <span class="text-danger">*</span></label>
                  <input class="form-control" placeholder="<?= lang('Users.xin_role_name'); ?>" name="role_name" type="text" value="">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="role_name">
                    <?= lang('Users.xin_role_access'); ?>
                    <span class="text-danger">*</span></label>
                  <select class="form-control custom-select" id="role_access" data-plugin="select_hrm" name="role_access" data-placeholder="<?= lang('Users.xin_role_access'); ?>">
                    <option value="">&nbsp;</option>
                    <option value="2">
                      <?= lang('Users.xin_role_cmenu'); ?>
                    </option>
                    <option value="1">
                      <?= lang('Users.xin_role_all_menu'); ?>
                    </option>
                  </select>
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label>Template Preset <small class="text-muted">(opsional — auto-centang role dari preset)</small></label>
                  <div class="input-group">
                    <select class="form-control" id="preset_select_add">
                      <option value="">-- Pilih Preset --</option>
                    </select>
                    <div class="input-group-append">
                      <button type="button" class="btn btn-outline-primary" id="btn_apply_preset_add" title="Terapkan preset"><i class="fa fa-check"></i> Terapkan</button>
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
              <div class="col-md-12 d-flex gap-2" style="gap:6px">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('save_preset_area_add').style.display = document.getElementById('save_preset_area_add').style.display === 'none' ? 'block' : 'none'"><i class="fa fa-bookmark"></i> Simpan sebagai Preset Baru</button>
                <button type="button" class="btn btn-sm btn-outline-warning" id="btn_manage_presets" data-toggle="modal" data-target="#modalManagePresets"><i class="fa fa-cog"></i> Kelola Preset</button>
              </div>
              <div class="col-md-6" style="display:none"><!-- dummy closing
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
        </div>
      </div>
      <div class="col-md-4">
        <div class="card">
          <div class="card-header">
            <h5>
              <?= lang('Users.xin_roles'); ?>
            </h5>
          </div>
          <div class="card-body py-2">
            <div class="row">
              <div class="col-md-6">
                <input type="hidden" name="role_resources[0]" value="0" />
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-light-primary" name="role_resources[1]" id="1" value="1">
                    <label class="custom-control-label" for="1">
                      <?= lang('Company.xin_companies'); ?>
                    </label>
                  </div>
                </div>
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-light-primary" name="role_resources[2]" id="2" value="2">
                    <label class="custom-control-label" for="2">
                      <?= lang('Membership.xin_membership'); ?>
                    </label>
                  </div>
                </div>
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-light-primary" name="role_resources[4]" id="4" value="4">
                    <label class="custom-control-label" for="4">
                      <?= lang('Main.xin_multi_language'); ?>
                    </label>
                  </div>
                </div>
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-light-primary" name="role_resources[5]" id="5" value="5">
                    <label class="custom-control-label" for="5">
                      <?= lang('Main.xin_super_users'); ?>
                    </label>
                  </div>
                </div>
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-light-primary" name="role_resources[3]" id="3" value="3">
                    <label class="custom-control-label" for="3">
                      <?= lang('Membership.xin_billing_invoices'); ?>
                    </label>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-light-primary" name="role_resources[6]" id="6" value="6">
                    <label class="custom-control-label" for="6">
                      <?= lang('Main.left_settings'); ?>
                    </label>
                  </div>
                </div>
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-light-primary" name="role_resources[7]" id="7" value="7">
                    <label class="custom-control-label" for="7">
                      <?= lang('Main.left_constants'); ?>
                    </label>
                  </div>
                </div>
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-light-primary" name="role_resources[8]" id="8" value="8">
                    <label class="custom-control-label" for="8">
                      <?= lang('Main.header_db_log'); ?>
                    </label>
                  </div>
                </div>
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-light-primary" name="role_resources[9]" id="9" value="9">
                    <label class="custom-control-label" for="9">
                      <?= lang('Main.left_email_templates'); ?>
                    </label>
                  </div>
                </div>
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-light-primary" name="role_resources[10]" id="10" value="10">
                    <label class="custom-control-label" for="10">
                      Chat
                    </label>
                  </div>
                </div>
                <div class="form-group">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input input-light-primary" name="role_resources[creative_status]" id="creative_status" value="creative_status">
                    <label class="custom-control-label" for="creative_status">
                      Creative Ideas: View Status Field
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>  
      </div>
    </div>
    <?= form_close(); ?>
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
            <th><i class="fa fa-calendar"></i>
              <?= lang('Users.xin_role_added_date'); ?></th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>
<!-- Modal Kelola Preset -->
<div class="modal fade" id="modalManagePresets" tabindex="-1" role="dialog" aria-labelledby="modalManagePresetsLabel">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalManagePresetsLabel"><i class="fa fa-cog"></i> Kelola Preset</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div id="preset_manage_list">
          <p class="text-muted text-center py-3"><i class="fa fa-spinner fa-spin"></i> Memuat preset...</p>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Edit Preset -->
<div class="modal fade" id="modalEditPreset" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa fa-edit"></i> Edit Preset</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="edit_preset_id">
        <div class="form-group">
          <label>Nama Preset</label>
          <input type="text" class="form-control" id="edit_preset_name" placeholder="Nama preset...">
        </div>
        <div class="form-group mb-0">
          <label>Resources (nilai dipisah koma)</label>
          <input type="text" class="form-control" id="edit_preset_resources" placeholder="1,2,3,4,...">
          <small class="text-muted">Contoh: <code>1,2,5,6</code> — sesuai ID resource yang dicentang</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="btn_update_preset"><i class="fa fa-save"></i> Update Preset</button>
      </div>
    </div>
  </div>
</div>

<script>
// ---- PRESET JS (Add Form) ----
const BASE = '<?= site_url() ?>';
const CSRF_NAME = '<?= csrf_token() ?>';

function getCSRF() { return '<?= csrf_hash() ?>'; }

function getCheckedResources(treeId) {
  const checked = [];
  document.querySelectorAll('#' + treeId + ' input[name="role_resources[]"]:checked').forEach(cb => {
    if (cb.value && cb.value !== '0') checked.push(cb.value);
  });
  return checked.join(',');
}

function applyPresetResources(resources, treeIds) {
  const vals = resources.split(',').map(v => v.trim()).filter(Boolean);
  treeIds.forEach(treeId => {
    document.querySelectorAll('#' + treeId + ' input[name="role_resources[]"]').forEach(cb => {
      cb.checked = vals.includes(cb.value);
    });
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
    });
}

document.addEventListener('DOMContentLoaded', function() {
  const presetAddEl = document.getElementById('preset_select_add');
  if (presetAddEl) loadPresets(presetAddEl);

  document.getElementById('btn_apply_preset_add')?.addEventListener('click', function() {
    const val = presetAddEl?.value;
    if (!val) return toastr.warning('Pilih preset terlebih dahulu');
    applyPresetResources(val, ['treeview_r1', 'treeview_r2']);
    toastr.success('Preset diterapkan!');
  });

  document.getElementById('btn_save_preset_add')?.addEventListener('click', function() {
    const name = document.getElementById('new_preset_name_add')?.value?.trim();
    if (!name) return toastr.warning('Masukkan nama preset');
    const resources = getCheckedResources('treeview_r1') + ',' + getCheckedResources('treeview_r2');
    const body = new URLSearchParams({ preset_name: name, resources: resources });
    body.append(CSRF_NAME, getCSRF());
    fetch(BASE + 'erp/roles/save_preset', { method: 'POST', body })
      .then(r => r.json()).then(d => {
        if (d.success) { toastr.success('Preset disimpan!'); loadPresets(presetAddEl); document.getElementById('save_preset_area_add').style.display = 'none'; }
        else toastr.error(d.message);
      });
  });

  // ---- KELOLA PRESET ----
  function renderPresetManageList() {
    const container = document.getElementById('preset_manage_list');
    container.innerHTML = '<p class="text-muted text-center py-3"><i class="fa fa-spinner fa-spin"></i> Memuat...</p>';
    fetch(BASE + 'erp/roles/get_presets')
      .then(r => r.json())
      .then(data => {
        if (!data.length) {
          container.innerHTML = '<p class="text-muted text-center py-3">Belum ada preset tersimpan.</p>';
          return;
        }
        let html = '<table class="table table-bordered table-sm mb-0"><thead><tr><th>#</th><th>Nama Preset</th><th>Resources</th><th style="width:120px">Aksi</th></tr></thead><tbody>';
        data.forEach((p, i) => {
          html += `<tr>
            <td>${i+1}</td>
            <td>${p.preset_name}</td>
            <td><small class="text-muted">${p.resources || '-'}</small></td>
            <td>
              <button class="btn btn-xs btn-warning btn-edit-preset mr-1" data-id="${p.id}" data-name="${p.preset_name}" data-resources="${p.resources}" title="Edit"><i class="fa fa-edit"></i></button>
              <button class="btn btn-xs btn-danger btn-delete-preset" data-id="${p.id}" data-name="${p.preset_name}" title="Hapus"><i class="fa fa-trash"></i></button>
            </td>
          </tr>`;
        });
        html += '</tbody></table>';
        container.innerHTML = html;

        // Bind edit buttons
        container.querySelectorAll('.btn-edit-preset').forEach(btn => {
          btn.addEventListener('click', function() {
            document.getElementById('edit_preset_id').value = this.dataset.id;
            document.getElementById('edit_preset_name').value = this.dataset.name;
            document.getElementById('edit_preset_resources').value = this.dataset.resources;
            $('#modalManagePresets').modal('hide');
            $('#modalEditPreset').modal('show');
          });
        });

        // Bind delete buttons
        container.querySelectorAll('.btn-delete-preset').forEach(btn => {
          btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const name = this.dataset.name;
            if (!confirm(`Hapus preset "${name}"?`)) return;
            const body = new URLSearchParams({ preset_id: id });
            body.append(CSRF_NAME, getCSRF());
            fetch(BASE + 'erp/roles/delete_preset', { method: 'POST', body })
              .then(r => r.json()).then(d => {
                if (d.success) {
                  toastr.success('Preset dihapus!');
                  loadPresets(presetAddEl);
                  renderPresetManageList();
                } else toastr.error(d.message || 'Gagal menghapus');
              });
          });
        });
      });
  }

  // Open manage modal → load list
  document.getElementById('btn_manage_presets')?.addEventListener('click', function() {
    renderPresetManageList();
  });
  $('#modalManagePresets').on('show.bs.modal', function() {
    renderPresetManageList();
  });

  // Update preset
  document.getElementById('btn_update_preset')?.addEventListener('click', function() {
    const id = document.getElementById('edit_preset_id').value;
    const name = document.getElementById('edit_preset_name').value.trim();
    const resources = document.getElementById('edit_preset_resources').value.trim();
    if (!name) return toastr.warning('Nama preset tidak boleh kosong');
    const body = new URLSearchParams({ preset_id: id, preset_name: name, resources: resources });
    body.append(CSRF_NAME, getCSRF());
    fetch(BASE + 'erp/roles/update_preset', { method: 'POST', body })
      .then(r => r.json()).then(d => {
        if (d.success) {
          toastr.success('Preset berhasil diupdate!');
          loadPresets(presetAddEl);
          $('#modalEditPreset').modal('hide');
          $('#modalManagePresets').modal('show');
        } else toastr.error(d.message || 'Gagal update');
      });
  });
});
</script>
