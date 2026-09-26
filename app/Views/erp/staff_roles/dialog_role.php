<?php
// dialog_role - Modernized & Balanced UI/UX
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
	echo '<div class="modal-header"><h5 class="modal-title text-danger"><i class="feather icon-alert-circle mr-1"></i> Error</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span> </button></div>';
	echo '<div class="modal-body"><div class="alert alert-danger mb-0">Role tidak ditemukan atau token tidak valid.</div></div>';
	return;
}
$role_resources_ids = explode(',', $result['role_resources']);
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user_info['user_type'] == 'staff') {
	$cmembership = $CompanymembershipModel->where('company_id', $user_info['company_id'])->first();
} else {
	$cmembership = $CompanymembershipModel->where('company_id', $usession['sup_user_id'])->first();
}
$mem_info = $MembershipModel->where('membership_id', $cmembership['membership_id'])->first();
?>

<style>
/* Role Modal Custom Styles */
.role-modal-container {
	display: flex;
	flex-direction: column;
	max-height: 88vh;
}
.role-modal-body {
	overflow-y: auto;
	padding: 1.25rem;
	background: #f8fafc;
}
.role-info-card {
	background: #ffffff;
	border: 1px solid #e2e8f0;
	border-radius: 8px;
	box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}
.role-category-card {
	background: #ffffff;
	border: 1px solid #e2e8f0;
	border-radius: 8px;
	box-shadow: 0 1px 3px rgba(0,0,0,0.04);
	display: flex;
	flex-direction: column;
	height: 500px;
	transition: all 0.2s ease;
}
.role-category-header {
	background: #ffffff;
	border-bottom: 1px solid #edf2f7;
	padding: 10px 14px;
	border-top-left-radius: 8px;
	border-top-right-radius: 8px;
}
.role-category-toolbar {
	background: #f8fafc;
	border-bottom: 1px solid #edf2f7;
	padding: 8px 12px;
}
.role-category-body {
	flex: 1;
	overflow-y: auto;
	padding: 12px 14px;
	background: #ffffff;
}
.role-category-body .k-treeview {
	background: transparent;
	border: none;
	overflow: visible;
}
.role-category-body .k-treeview .k-item {
	padding: 2px 0;
}
.role-category-body .k-treeview .custom-control {
	min-height: 1.3rem;
	margin-bottom: 0;
	padding-left: 1.5rem;
}
.role-category-body .k-treeview .custom-control-label {
	font-size: 13px;
	color: #334155;
	cursor: pointer;
	user-select: none;
}
.role-category-body .k-treeview .k-in {
	padding: 2px 4px;
	border-radius: 4px;
}
.role-category-body .k-treeview .k-in:hover {
	background: #f1f5f9;
}
.role-filter-highlight {
	background-color: #fef08a !important;
	border-radius: 2px;
	font-weight: 600;
}
.btn-xs {
	padding: 0.2rem 0.45rem;
	font-size: 0.75rem;
	line-height: 1.2;
	border-radius: 0.2rem;
}
</style>

<div class="role-modal-container">
	<!-- Modal Header -->
	<div class="modal-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
		<div>
			<h5 class="modal-title font-weight-bold text-dark mb-0">
				<i class="feather icon-shield text-primary mr-1"></i> <?= lang('Users.xin_role_staff_edit'); ?>
			</h5>
			<small class="text-muted">
				Konfigurasi hak akses menu, modul, dan fitur staf secara terpusat
			</small>
		</div>
		<button type="button" class="close text-muted" data-dismiss="modal" aria-label="Close" style="font-size: 1.5rem; opacity: 0.7;">
			<span aria-hidden="true">&times;</span>
		</button>
	</div>

	<?php $attributes = array('name' => 'edit_role', 'id' => 'edit_role', 'autocomplete' => 'off', 'class' => 'm-0 d-flex flex-column'); ?>
	<?php $hidden = array('_method' => 'EDIT', 'token' => $field_id); ?>
	<?= form_open('erp/roles/update_role', $attributes, $hidden); ?>
	<input type="checkbox" name="role_resources[]" value="0" checked style="display:none;" />

	<!-- Modal Body (Scrollable) -->
	<div class="modal-body role-modal-body">
		<!-- Top Controls: Info & Preset Toolbar -->
		<div class="role-info-card p-3 mb-3">
			<div class="row align-items-center">
				<!-- Kolom Kiri: Role Name & Access -->
				<div class="col-lg-5 col-md-12 mb-3 mb-lg-0 border-right-lg">
					<div class="form-group mb-2">
						<label class="font-weight-bold text-dark small mb-1" for="role_name">
							<?= lang('Users.xin_role_name'); ?> <span class="text-danger">*</span>
						</label>
						<input class="form-control form-control-sm" placeholder="<?= lang('Users.xin_role_name'); ?>" name="role_name" type="text" value="<?= esc($result['role_name']); ?>" required>
					</div>
					<div class="form-group mb-0">
						<label class="font-weight-bold text-dark small mb-1" for="role_access_modal">
							<?= lang('Users.xin_role_access'); ?> <span class="text-danger">*</span>
						</label>
						<select class="form-control form-control-sm custom-select" id="role_access_modal" name="role_access" data-plugin="select_hrm">
							<option value="2" <?php if ($result['role_access'] == 2): ?> selected="selected" <?php endif; ?>>
								<?= lang('Users.xin_role_cmenu'); ?>
							</option>
							<option value="1" <?php if ($result['role_access'] == 1): ?> selected="selected" <?php endif; ?>>
								<?= lang('Users.xin_role_all_menu'); ?>
							</option>
						</select>
					</div>
				</div>

				<!-- Kolom Kanan: Template Preset Akses -->
				<div class="col-lg-7 col-md-12 pl-lg-3">
					<div class="d-flex justify-content-between align-items-center mb-1">
						<label class="font-weight-bold text-dark small mb-0">
							<i class="feather icon-bookmark text-primary mr-1"></i> Template Preset Akses
						</label>
						<button type="button" class="btn btn-xs btn-outline-primary" id="btn_toggle_save_preset">
							<i class="feather icon-plus mr-1"></i> Simpan Preset Baru
						</button>
					</div>
					<div class="input-group input-group-sm mb-1">
						<select class="form-control custom-select" id="preset_select_edit">
							<option value="">-- Pilih Template Preset --</option>
						</select>
						<div class="input-group-append">
							<button type="button" class="btn btn-primary" id="btn_apply_preset_edit" title="Terapkan preset ini ke daftar hak akses">
								<i class="feather icon-check mr-1"></i> Terapkan
							</button>
							<button type="button" class="btn btn-outline-secondary" id="btn_edit_preset_edit" title="Edit nama/resource preset terpilih">
								<i class="feather icon-edit-2"></i>
							</button>
							<button type="button" class="btn btn-outline-danger" id="btn_delete_preset_edit" title="Hapus preset terpilih">
								<i class="feather icon-trash-2"></i>
							</button>
						</div>
					</div>
					<div id="save_preset_area_edit" style="display:none;" class="mt-2 p-2 bg-light border rounded">
						<div class="input-group input-group-sm">
							<input type="text" class="form-control" id="new_preset_name_edit" placeholder="Nama preset baru...">
							<div class="input-group-append">
								<button type="button" class="btn btn-success" id="btn_save_preset_edit">
									<i class="feather icon-save mr-1"></i> Simpan
								</button>
								<button type="button" class="btn btn-light" id="btn_cancel_preset_edit">
									Batal
								</button>
							</div>
						</div>
						<small class="text-muted d-block mt-1">Preset baru akan otomatis menyimpan seluruh centangan hak akses yang sedang aktif saat ini.</small>
					</div>
				</div>
			</div>
		</div>

		<!-- Nav Tabs & Quick Search Filter Bar -->
		<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
			<ul class="nav nav-pills" id="role-category-pills">
				<li class="nav-item">
					<a class="nav-link active py-1 px-3 small font-weight-bold" href="javascript:void(0)" data-target-tab="all">
						<i class="feather icon-grid mr-1"></i> Semua Kategori (3 Kolom)
					</a>
				</li>
				<li class="nav-item">
					<a class="nav-link py-1 px-3 small font-weight-bold" href="javascript:void(0)" data-target-tab="staff">
						<i class="feather icon-user mr-1"></i> Staff Apps <span class="badge badge-light border ml-1" id="badge_tab_m1">0</span>
					</a>
				</li>
				<li class="nav-item">
					<a class="nav-link py-1 px-3 small font-weight-bold" href="javascript:void(0)" data-target-tab="company">
						<i class="feather icon-briefcase mr-1"></i> Company Apps <span class="badge badge-light border ml-1" id="badge_tab_m2">0</span>
					</a>
				</li>
				<li class="nav-item">
					<a class="nav-link py-1 px-3 small font-weight-bold" href="javascript:void(0)" data-target-tab="mobile">
						<i class="feather icon-smartphone mr-1"></i> Mobile Apps <span class="badge badge-light border ml-1" id="badge_tab_m3">0</span>
					</a>
				</li>
			</ul>

			<!-- Global Search -->
			<div class="d-flex align-items-center mt-2 mt-md-0" style="width: 260px;">
				<div class="input-group input-group-sm">
					<div class="input-group-prepend">
						<span class="input-group-text bg-white border-right-0"><i class="feather icon-search text-muted"></i></span>
					</div>
					<input type="text" class="form-control border-left-0" id="global_role_search" placeholder="Cari menu / fitur...">
					<div class="input-group-append" id="btn_clear_search_wrap" style="display:none;">
						<button class="btn btn-outline-secondary" type="button" id="btn_clear_search" title="Bersihkan pencarian">&times;</button>
					</div>
				</div>
			</div>
		</div>

		<!-- 3 Category Panels -->
		<div class="row" id="role-category-row">
			<!-- Staff Apps -->
			<div class="col-md-4 role-col" id="col-category-staff">
				<div class="role-category-card">
					<div class="role-category-header d-flex justify-content-between align-items-center">
						<span class="font-weight-bold text-dark">
							<i class="feather icon-user text-primary mr-1"></i> <?= lang('Staff Apps'); ?>
						</span>
						<span class="badge badge-primary badge-pill px-2 py-1" id="count_m1">0 dipilih</span>
					</div>
					<div class="role-category-toolbar d-flex justify-content-between align-items-center">
						<div class="btn-group btn-group-sm">
							<button type="button" class="btn btn-xs btn-outline-secondary btn-check-all" data-target="#treeview_m1" title="Centang Semua">
								<i class="feather icon-check-square mr-1"></i> Semua
							</button>
							<button type="button" class="btn btn-xs btn-outline-secondary btn-uncheck-all" data-target="#treeview_m1" title="Kosongkan Semua">
								<i class="feather icon-square mr-1"></i> Kosong
							</button>
						</div>
						<div class="btn-group btn-group-sm">
							<button type="button" class="btn btn-xs btn-outline-secondary btn-expand-tree" data-target="#treeview_m1" title="Buka Semua">
								<i class="feather icon-plus"></i>
							</button>
							<button type="button" class="btn btn-xs btn-outline-secondary btn-collapse-tree" data-target="#treeview_m1" title="Tutup Semua">
								<i class="feather icon-minus"></i>
							</button>
						</div>
					</div>
					<div class="role-category-body">
						<div id="treeview_m1"></div>
					</div>
				</div>
			</div>

			<!-- Company Apps -->
			<div class="col-md-4 role-col" id="col-category-company">
				<div class="role-category-card">
					<div class="role-category-header d-flex justify-content-between align-items-center">
						<span class="font-weight-bold text-dark">
							<i class="feather icon-briefcase text-info mr-1"></i> <?= lang('Company Apps'); ?>
						</span>
						<span class="badge badge-info badge-pill px-2 py-1" id="count_m2">0 dipilih</span>
					</div>
					<div class="role-category-toolbar d-flex justify-content-between align-items-center">
						<div class="btn-group btn-group-sm">
							<button type="button" class="btn btn-xs btn-outline-secondary btn-check-all" data-target="#treeview_m2" title="Centang Semua">
								<i class="feather icon-check-square mr-1"></i> Semua
							</button>
							<button type="button" class="btn btn-xs btn-outline-secondary btn-uncheck-all" data-target="#treeview_m2" title="Kosongkan Semua">
								<i class="feather icon-square mr-1"></i> Kosong
							</button>
						</div>
						<div class="btn-group btn-group-sm">
							<button type="button" class="btn btn-xs btn-outline-secondary btn-expand-tree" data-target="#treeview_m2" title="Buka Semua">
								<i class="feather icon-plus"></i>
							</button>
							<button type="button" class="btn btn-xs btn-outline-secondary btn-collapse-tree" data-target="#treeview_m2" title="Tutup Semua">
								<i class="feather icon-minus"></i>
							</button>
						</div>
					</div>
					<div class="role-category-body">
						<div id="treeview_m2"></div>
					</div>
				</div>
			</div>

			<!-- Mobile Apps -->
			<div class="col-md-4 role-col" id="col-category-mobile">
				<div class="role-category-card">
					<div class="role-category-header d-flex justify-content-between align-items-center">
						<span class="font-weight-bold text-dark">
							<i class="feather icon-smartphone text-success mr-1"></i> <?= lang('Mobile Apps'); ?>
						</span>
						<span class="badge badge-success badge-pill px-2 py-1" id="count_m3">0 dipilih</span>
					</div>
					<div class="role-category-toolbar d-flex justify-content-between align-items-center">
						<div class="btn-group btn-group-sm">
							<button type="button" class="btn btn-xs btn-outline-secondary btn-check-all" data-target="#treeview_m3" title="Centang Semua">
								<i class="feather icon-check-square mr-1"></i> Semua
							</button>
							<button type="button" class="btn btn-xs btn-outline-secondary btn-uncheck-all" data-target="#treeview_m3" title="Kosongkan Semua">
								<i class="feather icon-square mr-1"></i> Kosong
							</button>
						</div>
						<div class="btn-group btn-group-sm">
							<button type="button" class="btn btn-xs btn-outline-secondary btn-expand-tree" data-target="#treeview_m3" title="Buka Semua">
								<i class="feather icon-plus"></i>
							</button>
							<button type="button" class="btn btn-xs btn-outline-secondary btn-collapse-tree" data-target="#treeview_m3" title="Tutup Semua">
								<i class="feather icon-minus"></i>
							</button>
						</div>
					</div>
					<div class="role-category-body">
						<div id="treeview_m3"></div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Sticky Modal Footer -->
	<div class="modal-footer bg-white border-top py-2 px-4 d-flex justify-content-between align-items-center">
		<div class="d-flex align-items-center">
			<?php if (isset($role_id) && $role_id > 0): ?>
			<button type="button" class="btn btn-outline-danger btn-sm" id="btn_delete_role" data-role-id="<?= uencode($role_id) ?>">
				<i class="feather icon-trash-2 mr-1"></i> <?= lang('Main.xin_delete'); ?>
			</button>
			<?php endif; ?>
			<span class="text-muted small ml-3">
				Total hak akses aktif: <strong class="text-primary font-weight-bold" id="total_perm_count">0</strong>
			</span>
		</div>
		<div>
			<button type="button" class="btn btn-light mr-1" data-dismiss="modal">
				<?= lang('Main.xin_close'); ?>
			</button>
			<button type="submit" class="btn btn-primary" id="btn_submit_role">
				<i class="feather icon-check mr-1"></i> <?= lang('Main.xin_update'); ?>
			</button>
		</div>
	</div>
	<?= form_close(); ?>
</div>

<!-- Modal Edit Preset (dialog_role) -->
<div class="modal fade" id="modalEditPresetDialog" tabindex="-1" role="dialog" style="z-index: 1060;">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-white border-bottom">
        <h5 class="modal-title font-weight-bold"><i class="feather icon-edit-2 mr-1 text-primary"></i> Edit Template Preset</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="edit_preset_id_dialog">
        <input type="hidden" id="edit_preset_resources_raw_dialog">
        <div class="form-group">
          <label class="font-weight-bold small">Nama Preset</label>
          <input type="text" class="form-control form-control-sm" id="edit_preset_name_dialog" placeholder="Nama preset...">
        </div>
        <div class="form-group mb-2">
          <label class="font-weight-bold small">Resources Tersimpan</label>
          <p class="form-control-plaintext text-muted small" id="edit_preset_resources_info_dialog" style="background:#f8f9fa;padding:6px 10px;border-radius:4px;word-break:break-all;max-height:80px;overflow-y:auto;"></p>
        </div>
        <div class="custom-control custom-checkbox">
          <input type="checkbox" class="custom-control-input" id="edit_use_current_dialog">
          <label class="custom-control-label small" for="edit_use_current_dialog">
            Perbarui resources dengan <strong>centangan saat ini</strong> di form
          </label>
        </div>
        <small class="text-muted d-block mt-1">Jika tidak dicentang, daftar permissions lama tetap dipertahankan.</small>
      </div>
      <div class="modal-footer bg-light py-2">
        <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_update_preset_dialog"><i class="feather icon-save mr-1"></i> Simpan Perubahan</button>
      </div>
    </div>
  </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
	// 1. Sesuaikan ukuran modal container agar lega (modal-xl)
	var $dialog = $('#ajax_modal').closest('.modal-dialog');
	$dialog.removeClass('modal-lg').addClass('modal-xl');
	$dialog.css({
		'max-width': '1240px',
		'width': '95vw',
		'margin': '1.25rem auto'
	});
	$('.edit-modal-data').one('hidden.bs.modal', function() {
		$dialog.removeClass('modal-xl').addClass('modal-lg').css({'max-width': '', 'width': '', 'margin': ''});
	});

	// Inisialisasi plugin select2
	$('[data-plugin="select_hrm"]').select2({
		width: '100%'
	});

	// Inisialisasi Kendo TreeView
	var roleCheckPrefix = 'role-checkbox-modal';
	jQuery("#treeview_m1").kendoTreeView({
		checkboxes: {
			checkChildren: true,
			template: "<label class='custom-control custom-checkbox'><input type='checkbox' #= item.check# class='#= item.class #' name='role_resources[]' value='#= item.value #'><span class='custom-control-label'>#= item.text #</span></label>"
		},
		check: updateCounters,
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
		check: updateCounters,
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
		check: updateCounters,
		dataSource: [
			<?php 
			$role_class_prefix = 'role-checkbox-modal';
			include __DIR__ . '/categories/mobile_apps.php'; 
			?>
		]
	});

	// Update counter jumlah yang diceklis
	function updateCounters() {
		var c1 = $('#treeview_m1 input[name="role_resources[]"]:checked').length;
		var c2 = $('#treeview_m2 input[name="role_resources[]"]:checked').length;
		var c3 = $('#treeview_m3 input[name="role_resources[]"]:checked').length;
		var total = c1 + c2 + c3;

		$('#count_m1').text(c1 + ' dipilih');
		$('#count_m2').text(c2 + ' dipilih');
		$('#count_m3').text(c3 + ' dipilih');

		$('#badge_tab_m1').text(c1);
		$('#badge_tab_m2').text(c2);
		$('#badge_tab_m3').text(c3);

		$('#total_perm_count').text(total);
	}
	setTimeout(updateCounters, 150);

	// Event listener change langsung pada checkbox
	$(document).on('change', '.role-modal-container input[name="role_resources[]"]', function() {
		updateCounters();
	});

	// Select Access change (All vs Custom)
	$("#role_access_modal").change(function() {
		var sel_val = $(this).val();
		if (sel_val == '1') {
			$('.role-checkbox-modal').prop('checked', true).trigger('change');
		} else {
			$('.role-checkbox-modal').prop('checked', false).trigger('change');
		}
		updateCounters();
	});

	// Nav Tabs (Semua / Staff / Company / Mobile)
	$('#role-category-pills a').on('click', function(e) {
		e.preventDefault();
		$('#role-category-pills a').removeClass('active');
		$(this).addClass('active');

		var target = $(this).data('target-tab');
		if (target === 'all') {
			$('.role-col').removeClass('d-none col-md-12').addClass('col-md-4');
		} else if (target === 'staff') {
			$('.role-col').addClass('d-none');
			$('#col-category-staff').removeClass('d-none col-md-4').addClass('col-md-12');
		} else if (target === 'company') {
			$('.role-col').addClass('d-none');
			$('#col-category-company').removeClass('d-none col-md-4').addClass('col-md-12');
		} else if (target === 'mobile') {
			$('.role-col').addClass('d-none');
			$('#col-category-mobile').removeClass('d-none col-md-4').addClass('col-md-12');
		}
	});

	// Check All & Uncheck All per Kategori
	$('.btn-check-all').on('click', function() {
		var target = $(this).data('target');
		$(target).find('input[name="role_resources[]"]').prop('checked', true).trigger('change');
		updateCounters();
	});
	$('.btn-uncheck-all').on('click', function() {
		var target = $(this).data('target');
		$(target).find('input[name="role_resources[]"]').prop('checked', false).trigger('change');
		updateCounters();
	});

	// Expand / Collapse per Kategori
	$('.btn-expand-tree').on('click', function() {
		var target = $(this).data('target');
		var tv = $(target).data('kendoTreeView');
		if (tv) tv.expand('.k-item');
	});
	$('.btn-collapse-tree').on('click', function() {
		var target = $(this).data('target');
		var tv = $(target).data('kendoTreeView');
		if (tv) tv.collapse('.k-item');
	});

	// Global Search Filter
	$('#global_role_search').on('input', function() {
		var q = $(this).val().toLowerCase().trim();
		if (q.length > 0) {
			$('#btn_clear_search_wrap').show();
			$('.role-category-body .k-treeview').each(function() {
				var tv = $(this).data('kendoTreeView');
				if (tv) tv.expand('.k-item');
			});
			$('.role-category-body .k-item').each(function() {
				var $item = $(this);
				var text = $item.find('> div .custom-control-label').text().toLowerCase();
				var hasMatchInDescendants = $item.text().toLowerCase().indexOf(q) !== -1;
				if (hasMatchInDescendants) {
					$item.show();
					$item.parents('.k-item').show();
				} else {
					$item.hide();
				}
			});
		} else {
			$('#btn_clear_search_wrap').hide();
			$('.role-category-body .k-item').show();
		}
	});

	$('#btn_clear_search').on('click', function() {
		$('#global_role_search').val('').trigger('input');
	});

	// Toggle Simpan Preset
	$('#btn_toggle_save_preset').on('click', function() {
		$('#save_preset_area_edit').slideToggle(150);
		$('#new_preset_name_edit').focus();
	});
	$('#btn_cancel_preset_edit').on('click', function() {
		$('#save_preset_area_edit').slideUp(150);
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
				$('.edit-modal-data').modal('hide');
				if ($.fn.DataTable.isDataTable('#xin_table')) {
					$('#xin_table').DataTable().ajax.reload(null, false);
				} else {
					location.reload();
				}
				toastr.success('Role berhasil dihapus');
			} else {
				toastr.error('Gagal menghapus: ' + res.error);
			}
		}, 'json').fail(function() {
			toastr.error('Terjadi kesalahan saat menghapus role.');
		});
	});

	// Form Submit
	Ladda.bind('button[type=submit]');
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
					if ($.fn.DataTable.isDataTable('#xin_table')) {
						$('#xin_table').DataTable().ajax.reload(function() {
							toastr.success(JSON.result);
						}, false);
					}
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					$('.edit-modal-data').modal('hide');
					Ladda.stopAll();
				}
			}
		});
	});
});
</script>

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
		$(document).trigger('change');
	}

	function loadPresets(selectEl) {
		fetch(BASE + 'erp/roles/get_presets')
			.then(r => r.json())
			.then(data => {
				selectEl.innerHTML = '<option value="">-- Pilih Template Preset --</option>';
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
		if (!val) return toastr.warning('Pilih template preset terlebih dahulu');
		applyResources(val);
		toastr.success('Template preset berhasil diterapkan!');
	});

	document.getElementById('btn_delete_preset_edit')?.addEventListener('click', function() {
		const opt = sel?.options[sel.selectedIndex];
		if (!opt?.dataset?.id) return toastr.warning('Pilih preset yang ingin dihapus');
		if (!confirm('Hapus template preset "' + opt.textContent + '"?')) return;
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
				} else {
					toastr.error(d.message || 'Gagal menghapus preset');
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
					toastr.success('Preset berhasil disimpan!');
					loadPresets(sel);
					document.getElementById('new_preset_name_edit').value = '';
					$('#save_preset_area_edit').slideUp();
				} else toastr.error(d.message || 'Gagal menyimpan preset');
			});
	});

	// Edit Preset Dialog
	document.getElementById('btn_edit_preset_edit')?.addEventListener('click', function() {
		const opt = sel?.options[sel.selectedIndex];
		if (!opt?.dataset?.id) return toastr.warning('Pilih template preset yang ingin diedit');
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
			? getCheckedResources()
			: document.getElementById('edit_preset_resources_raw_dialog').value.trim();
		const body = new URLSearchParams({ preset_id: id, preset_name: name, resources });
		body.append(CSRF_NAME, getCSRF());
		fetch(BASE + 'erp/roles/update_preset', { method: 'POST', body })
			.then(r => r.json()).then(d => {
				if (d.success) {
					toastr.success('Preset berhasil diperbarui!');
					loadPresets(sel);
					$('#modalEditPresetDialog').modal('hide');
				} else {
					toastr.error(d.message || 'Gagal update preset');
				}
			}).catch(() => toastr.error('Terjadi kesalahan koneksi'));
	});
})();
</script>