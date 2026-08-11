<?php
// dialog_role v20260317_031512 - single Laptop Rental

use App\Models\UsersModel;
use App\Models\RolesModel;
use App\Models\MembershipModel;
use App\Models\CompanymembershipModel;

$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$MembershipModel = new MembershipModel();
$CompanymembershipModel = new CompanymembershipModel();
$request = \Config\Services::request();
$session = \Config\Services::session();
$router = service('router');
$usession = $session->get('sup_username');

if (!function_exists('get_role_check')) {
	function get_role_check($value, $role_resources_ids = null) {
		if (!empty($role_resources_ids) && is_array($role_resources_ids)) {
			return in_array($value, $role_resources_ids) ? 'checked' : '';
		}
		return '';
	}
}

// field_id dari controller atau GET param
$field_id = $field_id ?? $request->getGet('field_id');
$role_id_plain = $role_id_plain ?? $request->getGet('role_id_plain');

if (empty($result)) {
	$role_id = 0;
	if (!empty($role_id_plain) && is_numeric($role_id_plain)) {
		$role_id = (int)$role_id_plain;
	} elseif (!empty($field_id)) {
		if (is_numeric($field_id)) {
			$role_id = (int)$field_id;
		} else {
			$decoded = udecode($field_id);
			if (empty($decoded)) {
				$decoded = udecode(str_replace(' ', '+', $field_id));
			}
			if (!empty($decoded) && is_numeric($decoded)) {
				$role_id = (int)$decoded;
			}
		}
	}
	if (!empty($role_id)) {
		$result = $RolesModel->where('role_id', $role_id)->first();
	}
}

if (empty($result)) {
	echo '<div class="modal-header"><h5 class="modal-title">Error</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">×</span> </button></div>';
	echo '<div class="modal-body"><div class="alert alert-danger">Role tidak ditemukan atau token tidak valid.</div></div>';
	return;
}
$role_resources_ids = explode(',', $result['role_resources']);
?>
	<?php
	$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
	if ($user_info['user_type'] == 'staff') {
		$cmembership = $CompanymembershipModel->where('company_id', $user_info['company_id'])->first();
	} else {
		$cmembership = $CompanymembershipModel->where('company_id', $usession['sup_user_id'])->first();
	}
	$mem_info = $MembershipModel->where('membership_id', $cmembership['membership_id'])->first();
	//$modules_permission = unserialize($mem_info['modules_permission']);
	?>

	<div class="modal-header">
		<h5 class="modal-title">
			<?= lang('Users.xin_role_staff_edit'); ?>
			<span class="font-weight-light">
				<?= lang('Main.xin_information'); ?>
			</span> <br>
			<small class="text-muted">
				<?= lang('Main.xin_below_required_info'); ?>
			</small>
		</h5>
		<button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">×</span> </button>
	</div>
	<?php $attributes = array('name' => 'edit_role', 'id' => 'edit_role', 'autocomplete' => 'off', 'class' => '"m-b-1'); ?>
	<?php $hidden = array('_method' => 'EDIT', 'token' => $field_id); ?>
	<?= form_open('erp/roles/update_role', $attributes, $hidden); ?>
	<div class="modal-body">
		<div class="row">
			<div class="col-md-6">
				<div class="form-group">
					<label for="role_name">
						<?= lang('Users.xin_role_name'); ?>
						<span class="text-danger">*</span> </label>
					<input class="form-control" placeholder="<?= lang('Users.xin_role_name'); ?>" name="role_name" type="text" value="<?= $result['role_name']; ?>">
				</div>
			</div>
			<input type="checkbox" name="role_resources[]" value="0" checked style="display:none;" />
			<div class="col-md-6">
				<div class="form-group">
					<label for="role_access">
						<?= lang('Users.xin_role_access'); ?>
						<span class="text-danger">*</span> </label>
					<select class="form-control custom-select" id="role_access_modal" name="role_access" data-plugin="select_hrm" data-placeholder="<?= lang('Users.xin_role_access'); ?>">
						<option value="">&nbsp;</option>
						<option value="2" <?php if ($result['role_access'] == 2): ?> selected="selected" <?php endif; ?>>
							<?= lang('Users.xin_role_cmenu'); ?>
						</option>
						<option value="1" <?php if ($result['role_access'] == 1): ?> selected="selected" <?php endif; ?>>
							<?= lang('Users.xin_role_all_menu'); ?>
						</option>
					</select>
				</div>
				<div class="form-group">
					<label>Template Preset <small class="text-muted">(auto-centang dari preset)</small></label>
					<div class="input-group">
						<select class="form-control" id="preset_select_edit">
							<option value="">-- Pilih Preset --</option>
						</select>
						<div class="input-group-append">
							<button type="button" class="btn btn-outline-primary" id="btn_apply_preset_edit"><i class="fa fa-check"></i> Terapkan</button>
							<button type="button" class="btn btn-outline-warning" id="btn_edit_preset_edit" title="Edit preset ini"><i class="fa fa-edit"></i> Edit</button>
							<button type="button" class="btn btn-outline-danger" id="btn_delete_preset_edit" title="Hapus preset ini"><i class="fa fa-trash"></i></button>
						</div>
					</div>
				</div>
				<div id="save_preset_area_edit" style="display:none">
					<div class="input-group mb-2">
						<input type="text" class="form-control" id="new_preset_name_edit" placeholder="Nama preset baru...">
						<div class="input-group-append">
							<button type="button" class="btn btn-outline-success" id="btn_save_preset_edit"><i class="fa fa-save"></i> Simpan Preset</button>
						</div>
					</div>
				</div>
				<button type="button" class="btn btn-sm btn-outline-secondary mb-2" onclick="document.getElementById('save_preset_area_edit').style.display = document.getElementById('save_preset_area_edit').style.display === 'none' ? 'block' : 'none'"><i class="fa fa-bookmark"></i> Simpan sebagai Preset Baru</button>
			</div>
		</div>
		<div class="row">
			<div class="col-md-4">
				<div class="row">
					<div class="col-md-12">
						<div class="form-group">
							<label for="resources"> <?= lang('Staff Apps'); ?></label>
							<div id="all_resources">
								<div class="demo-section k-content">
									<div>
										<div id="treeview_m1"></div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="row">
					<div class="col-md-12">
						<div class="form-group">
							<label for="resources"> <?= lang('Company Apps'); ?></label>
							<div id="all_resources">
								<div class="demo-section k-content">
									<div>
										<div id="treeview_m2"></div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="row">
					<div class="col-md-12">
						<div class="form-group">
							<label for="resources"> <?= lang('Mobile Apps'); ?></label>
							<div id="all_resources">
								<div class="demo-section k-content">
									<div>
										<div id="treeview_m3"></div>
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
	<div class="modal-footer">
		<button type="button" class="btn btn-light" data-dismiss="modal">
			<?= lang('Main.xin_close'); ?>
		</button>
		<?php if (isset($role_id)): ?>
		<button type="button" class="btn btn-danger" id="btn_delete_role" data-role-id="<?= uencode($role_id) ?>">
			<i class="fa fa-trash mr-1"></i> <?= lang('Main.xin_delete'); ?>
		</button>
		<?php endif; ?>
		<button type="submit" class="btn btn-primary">
			<?= lang('Main.xin_update'); ?>
		</button>
	</div>
	<?= form_close(); ?>
	<script type="text/javascript">
		$(document).ready(function() {

			$('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
			$('[data-plugin="select_hrm"]').select2({
				width: '100%'
			});

			// Tombol Hapus Role
			$('#btn_delete_role').on('click', function() {
				var roleId = $(this).data('role-id');
				if (!confirm('Yakin ingin menghapus role ini? Tindakan ini tidak bisa dibatalkan.')) return;
				$.post('<?= site_url('erp/roles/delete_role') ?>', {
					type: 'delete_record',
					_token: roleId,
					'<?= csrf_token() ?>': '<?= csrf_hash() ?>'
				}, function(res) {
					if (res.error === '' || !res.error) {
						$('#modal_edit_role').modal('hide');
						location.reload();
					} else {
						alert('Gagal menghapus: ' + res.error);
					}
				}, 'json').fail(function() {
					alert('Terjadi kesalahan saat menghapus role.');
				});
			});
			Ladda.bind('button[type=submit]');
			/* Edit data */
			$("#edit_role").submit(function(e) {
				e.preventDefault();
				var obj = $(this),
					action = obj.attr('name');
				$.ajax({
					type: "POST",
					url: e.target.action,
					data: obj.serialize() + "&is_ajax=1&type=edit_record&form=" + action,
					cache: false,
					success: function(JSON) {
						if (JSON.error != '') {
							toastr.error(JSON.error);
							$('input[name="csrf_token"]').val(JSON.csrf_hash);
							Ladda.stopAll();
						} else {
							// On page load: datatable
							var xin_table = $('#xin_table').dataTable({
								"bDestroy": true,
								"ajax": {
									url: "<?= site_url("erp/roles/staff_roles_list") ?>",
									type: 'GET'
								},
								"language": {
									"lengthMenu": dt_lengthMenu,
									"zeroRecords": dt_zeroRecords,
									"info": dt_info,
									"infoEmpty": dt_infoEmpty,
									"infoFiltered": dt_infoFiltered,
									"search": dt_search,
									"paginate": {
										"first": dt_first,
										"previous": dt_previous,
										"next": dt_next,
										"last": dt_last
									},
								},
								"fnDrawCallback": function(settings) {
									$('[data-toggle="tooltip"]').tooltip();
								}
							});
							xin_table.api().ajax.reload(function() {
								toastr.success(JSON.result);
							}, true);
							$('input[name="csrf_token"]').val(JSON.csrf_hash);
							$('.edit-modal-data').modal('toggle');
							Ladda.stopAll();
						}
					}
				});
			});
		});
	</script>
	<script>
		$(document).ready(function() {
			$("#role_access_modal").change(function() {
				var sel_val = $(this).val();
				if (sel_val == '1') {
					$('.role-checkbox-modal').prop('checked', true);
				} else {
					$('.role-checkbox-modal').prop("checked", false);
				}
			});
		});
	</script>
	<script type="text/javascript">
		console.log("please run");
		//$(document).ready(function(){
		jQuery("#treeview_m1").kendoTreeView({
			checkboxes: {
				checkChildren: true,
				template: "<label class='custom-control custom-checkbox' ><input type='checkbox' #= item.check# class='#= item.class #'  name='role_resources[]' value='#= item.value #'><span class='custom-control-label'>#= item.text #</span></label>"
			},
			check: onCheck,
			dataSource: [
				<?php 
				$role_class_prefix = 'role-checkbox-modal';
				include __DIR__ . '/categories/staff_apps.php'; 
				?>
			]
		});

		jQuery("#treeview_m2").kendoTreeView({
			checkboxes: {
				checkChildren: true,
				template: "<label class='custom-control custom-checkbox'><input type='checkbox' #= item.check# class='#= item.class #' name='role_resources[]' value='#= item.value #'><span class='custom-control-label'>#= item.text #</span></label>"
			},
			check: onCheck,
			dataSource: [
				<?php 
				$role_class_prefix = 'role-checkbox-modal';
				include __DIR__ . '/categories/company_apps.php'; 
				?>
			]
		});

		jQuery("#treeview_m3").kendoTreeView({
			checkboxes: {
				checkChildren: true,
				template: "<label class='custom-control custom-checkbox'><input type='checkbox' #= item.check# class='#= item.class #' name='role_resources[]' value='#= item.value #'><span class='custom-control-label'>#= item.text #</span></label>"
			},
			check: onCheck,
			dataSource: [
				<?php 
				$role_class_prefix = 'role-checkbox-modal';
				include __DIR__ . '/categories/mobile_apps.php'; 
				?>
			]
		});
		//});
		// show checked node IDs on datasource change
		function onCheck() {
			var checkedNodes = [],
				treeView = jQuery("#treeview").data("kendoTreeView"),
				message;
			//checkedNodeIds(treeView.dataSource.view(), checkedNodes);
			jQuery("#result").html(message);
		}
	</script>
<?php
?>
<script>
	// ---- PRESET JS (Edit Modal) ----
	(function() {
		const BASE = '<?= site_url() ?>';
		const CSRF_NAME = '<?= csrf_token() ?>';

		function getCSRF() {
			return document.querySelector('meta[name="csrf-hash"]')?.content || '<?= csrf_hash() ?>';
		}

		function getCheckedResources() {
			const checked = [];
			document.querySelectorAll('#treeview_m1 input[name="role_resources[]"]:checked, #treeview_m2 input[name="role_resources[]"]:checked, #treeview_m3 input[name="role_resources[]"]:checked').forEach(cb => {
				if (cb.value && cb.value !== '0') checked.push(cb.value);
			});
			return checked.join(',');
		}

		function applyResources(resources) {
			const vals = resources.split(',').map(v => v.trim()).filter(Boolean);
			document.querySelectorAll('#treeview_m1 input[name="role_resources[]"], #treeview_m2 input[name="role_resources[]"], #treeview_m3 input[name="role_resources[]"]').forEach(cb => {
				cb.checked = vals.includes(cb.value);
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

		const sel = document.getElementById('preset_select_edit');
		if (sel) loadPresets(sel);

		document.getElementById('btn_apply_preset_edit')?.addEventListener('click', function() {
			const val = sel?.value;
			if (!val) return toastr.warning('Pilih preset terlebih dahulu');
			applyResources(val);
			toastr.success('Preset diterapkan!');
		});

		document.getElementById('btn_delete_preset_edit')?.addEventListener('click', function() {
			const opt = sel?.options[sel.selectedIndex];
			if (!opt?.dataset?.id) return toastr.warning('Pilih preset yang ingin dihapus');
			if (!confirm('Hapus preset "' + opt.textContent + '"?')) return;
			const body = new URLSearchParams({
				id: opt.dataset.id
			});
			body.append(CSRF_NAME, getCSRF());
			fetch(BASE + 'erp/roles/delete_preset', {
					method: 'POST',
					body
				})
				.then(r => r.json()).then(d => {
					if (d.success) {
						toastr.success('Preset dihapus');
						loadPresets(sel);
					}
				});
		});

		document.getElementById('btn_save_preset_edit')?.addEventListener('click', function() {
			const name = document.getElementById('new_preset_name_edit')?.value?.trim();
			if (!name) return toastr.warning('Masukkan nama preset');
			const resources = getCheckedResources();
			const body = new URLSearchParams({
				preset_name: name,
				resources
			});
			body.append(CSRF_NAME, getCSRF());
			fetch(BASE + 'erp/roles/save_preset', {
					method: 'POST',
					body
				})
				.then(r => r.json()).then(d => {
					if (d.success) {
						toastr.success('Preset disimpan!');
						loadPresets(sel);
						document.getElementById('save_preset_area_edit').style.display = 'none';
					} else toastr.error(d.message);
				});
		});
	})();
</script>
<!-- Modal Edit Preset (dialog_role) -->
<div class="modal fade" id="modalEditPresetDialog" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa fa-pencil"></i> Edit Preset</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="edit_preset_id_dialog">
        <input type="hidden" id="edit_preset_resources_raw_dialog">
        <div class="form-group">
          <label>Nama Preset</label>
          <input type="text" class="form-control" id="edit_preset_name_dialog" placeholder="Nama preset...">
        </div>
        <div class="form-group mb-1">
          <label>Resources saat ini</label>
          <p class="form-control-plaintext text-muted small" id="edit_preset_resources_info_dialog" style="background:#f8f9fa;padding:6px 10px;border-radius:4px;word-break:break-all;"></p>
        </div>
        <div class="custom-control custom-checkbox">
          <input type="checkbox" class="custom-control-input" id="edit_use_current_dialog">
          <label class="custom-control-label" for="edit_use_current_dialog">
            Ganti resources dengan <strong>centangan saat ini</strong> di form
          </label>
        </div>
        <small class="text-muted">Jika tidak dicentang, resources lama dipertahankan.</small>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="btn_update_preset_dialog"><i class="fa fa-save"></i> Simpan Perubahan</button>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  // Nilai langsung dari PHP karena BASE/CSRF_NAME ada di scope IIFE lain
  const _BASE      = '<?= site_url() ?>';
  const _CSRF_NAME = '<?= csrf_token() ?>';
  function _getCSRF() {
    return document.querySelector('meta[name="csrf-hash"]')?.content || '<?= csrf_hash() ?>';
  }
  function _getCheckedResources() {
    const checked = [];
    document.querySelectorAll('input[name="role_resources[]"]:checked').forEach(cb => {
      if (cb.value && cb.value !== '0') checked.push(cb.value);
    });
    return checked.join(',');
  }

  const selDialog = document.getElementById('preset_select_edit');

  document.getElementById('btn_edit_preset_edit')?.addEventListener('click', function() {
    const opt = selDialog?.options[selDialog.selectedIndex];
    if (!opt?.dataset?.id) return toastr.warning('Pilih preset yang ingin diedit');
    document.getElementById('edit_preset_id_dialog').value = opt.dataset.id;
    document.getElementById('edit_preset_name_dialog').value = opt.textContent.trim();
    document.getElementById('edit_preset_resources_raw_dialog').value = opt.value || '';
    document.getElementById('edit_preset_resources_info_dialog').textContent = opt.value || '-';
    document.getElementById('edit_use_current_dialog').checked = false;
    $('#modalEditPresetDialog').modal('show');
  });

  document.getElementById('btn_update_preset_dialog')?.addEventListener('click', function() {
    const id         = document.getElementById('edit_preset_id_dialog').value;
    const name       = document.getElementById('edit_preset_name_dialog').value.trim();
    const useCurrent = document.getElementById('edit_use_current_dialog').checked;
    if (!name) return toastr.warning('Nama preset tidak boleh kosong');
    const resources = useCurrent
      ? _getCheckedResources()
      : document.getElementById('edit_preset_resources_raw_dialog').value.trim();
    const body = new URLSearchParams({ preset_id: id, preset_name: name, resources });
    body.append(_CSRF_NAME, _getCSRF());
    fetch(_BASE + 'erp/roles/update_preset', { method: 'POST', body })
      .then(r => r.json()).then(d => {
        if (d.success) {
          toastr.success('Preset diupdate!');
          // Reload dropdown preset
          fetch(_BASE + 'erp/roles/get_presets')
            .then(r => r.json()).then(data => {
              if (!selDialog) return;
              selDialog.innerHTML = '<option value="">-- Pilih Preset --</option>';
              data.forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.resources;
                opt.dataset.id = p.id;
                opt.textContent = p.preset_name;
                selDialog.appendChild(opt);
              });
            });
          $('#modalEditPresetDialog').modal('hide');
        } else {
          toastr.error(d.message || 'Gagal update');
        }
      }).catch(() => toastr.error('Terjadi kesalahan koneksi'));
  });
})();
</script>