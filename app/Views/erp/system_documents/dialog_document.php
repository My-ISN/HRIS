<?php

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\DepartmentModel;
use App\Models\DocumentsModel;
use App\Models\StaffdetailsModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$UsersModel = new UsersModel();
$DocumentsModel = new DocumentsModel();
$DepartmentModel = new DepartmentModel();
$StaffdetailsModel = new StaffdetailsModel();
$get_animate = '';
if ($request->getGet('data') === 'document' && $request->getGet('field_id')) {
	$ifield_id = udecode($field_id);
	$result = $DocumentsModel->where('document_id', $ifield_id)->first();
	$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
	if ($user_info['user_type'] == 'staff') {
		$val = $result['department_id'];
	} else {
		$val = 0;
	}
?>

	<div class="modal-header">
		<h5 class="modal-title">
			<?= lang('Employees.xin_edit_documents'); ?>
			<span class="font-weight-light"><?= lang('Main.xin_information'); ?></span><br>
			<small class="text-muted"><?= lang('Main.xin_below_required_info'); ?></small>
		</h5>
		<button type="button" class="close" data-dismiss="modal" aria-label="Close">
			<span aria-hidden="true">&times;</span>
		</button>
	</div>

	<?php $attributes = ['name' => 'edit_document', 'id' => 'edit_document', 'autocomplete' => 'off', 'class' => 'm-b-1', 'enctype' => 'multipart/form-data']; ?>
	<?php $hidden = ['_method' => 'EDIT', 'token' => $field_id]; ?>
	<?= form_open('erp/documents/update_document', $attributes, $hidden); ?>

	<div class="modal-body">
		<div class="row">
			<div class="col-md-12">

				<div class="form-group">
					<label><?= lang('Employees.xin_document_name'); ?> <span class="text-danger">*</span></label>
					<input type="text" class="form-control" name="document_name"
						placeholder="<?= lang('Employees.xin_document_name'); ?>"
						value="<?= esc($result['document_name']); ?>">
				</div>

				<div class="form-group">
					<label><?= lang('Main.xin_description'); ?> <span class="text-danger">*</span></label>
					<textarea class="form-control editor" name="document_sop" id="edit_document_sop"
						cols="30" rows="6"><?= $result['document_sop']; ?></textarea>
				</div>

				<div class="form-group">
					<label><?= lang('Employees.xin_document_file'); ?> <small class="text-muted">(opsional)</small></label>
					<div class="custom-file">
						<input type="file" class="custom-file-input" name="document_file" id="edit_doc_file"
							accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.md,.markdown,.txt">
						<label class="custom-file-label" for="edit_doc_file"><?= lang('Main.xin_choose_file'); ?></label>
					</div>
					<?php if (!empty($result['document_file'])): ?>
						<small class="text-muted">File saat ini: <strong><?= esc($result['document_file']) ?></strong></small>
					<?php endif; ?>
					<small class="text-info d-block mt-1">Upload file .md akan otomatis mengisi konten SOP di atas</small>
				</div>

			</div>
		</div>
	</div>

	<div class="modal-footer">
		<button type="button" class="btn btn-light" data-dismiss="modal">
			<?= lang('Main.xin_close'); ?>
		</button>
		<button type="submit" class="btn btn-primary">
			<?= lang('Main.xin_update'); ?>
		</button>
	</div>
	<?= form_close(); ?>

	<script type="text/javascript">
	$(document).ready(function() {

		// Init Kendo Editor — sama persis dengan halaman add
		if (typeof kendo !== 'undefined') {
			var existing = $('#edit_document_sop').data('kendoEditor');
			if (existing) existing.destroy();
			$('#edit_document_sop').kendoEditor({
				resizable: { content: true, toolbar: true }
			});
		}

		Ladda.bind('button[type=submit]');

		// Auto-read .md file ke Kendo Editor
		document.getElementById('edit_doc_file').addEventListener('change', function() {
			var file = this.files[0];
			if (!file) return;
			var ext = file.name.split('.').pop().toLowerCase();
			if (['md', 'markdown', 'txt'].includes(ext)) {
				var reader = new FileReader();
				reader.onload = function(e) {
					var content = e.target.result;
					if (typeof kendo !== 'undefined') {
						var ed = $('#edit_document_sop').data('kendoEditor');
						if (ed) ed.value(content.replace(/\n/g, '<br>'));
					} else {
						document.getElementById('edit_document_sop').value = content;
					}
				};
				reader.readAsText(file);
			}
			var label = document.querySelector('label[for="edit_doc_file"]');
			if (label) label.textContent = file.name;
		});

		// Submit pakai FormData agar file ikut terkirim
		$("#edit_document").submit(function(e) {
			e.preventDefault();
			var action = $(this).attr('name');

			// Sync Kendo Editor ke textarea sebelum kirim
			if (typeof kendo !== 'undefined') {
				var ed = $('#edit_document_sop').data('kendoEditor');
				if (ed) $('#edit_document_sop').val(ed.value());
			}

			var formData = new FormData(this);
			formData.append('is_ajax', '1');
			formData.append('type', 'edit_record');
			formData.append('form', action);

			$.ajax({
				type: "POST",
				url: e.target.action,
				data: formData,
				processData: false,
				contentType: false,
				cache: false,
				success: function(JSON) {
					if (JSON.error != '') {
						toastr.error(JSON.error);
						$('input[name="csrf_token"]').val(JSON.csrf_hash);
						Ladda.stopAll();
					} else {
						$('#xin_table_document').dataTable({
							"bDestroy": true,
							"ajax": { url: "<?= site_url('erp/documents/system_documents_list') ?>/did/<?= $val; ?>", type: 'GET' },
							"language": {
								"lengthMenu": dt_lengthMenu, "zeroRecords": dt_zeroRecords,
								"info": dt_info, "infoEmpty": dt_infoEmpty, "infoFiltered": dt_infoFiltered,
								"search": dt_search,
								"paginate": { "first": dt_first, "previous": dt_previous, "next": dt_next, "last": dt_last }
							},
							"fnDrawCallback": function() { $('[data-toggle="tooltip"]').tooltip(); }
						}).api().ajax.reload(function() {
							toastr.success(JSON.result);
							$('input[name="csrf_token"]').val(JSON.csrf_hash);
						}, true);
						$('.view-modal-data').modal('toggle');
						Ladda.stopAll();
					}
				}
			});
		});
	});
	</script>
<?php }
?>
