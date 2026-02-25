<?= form_open('erp/address/update', [], ["id" => $id]) ?>
<div class="modal-header">
	<h5 class="modal-title"><?= lang("Main.xin_edit_address") ?></h5>
	<button type="button" class="close" data-dismiss="modal" aria-label="Close">
		<span aria-hidden="true">×</span>
	</button>
</div>

<div class="modal-body">
	<div class="form-group">
		<label for="address_name"><?= lang("Main.xin_address") ?></label>
		<input
			type="text"
			class="form-control"
			name="address_name"
			placeholder="<?= lang('Main.xin_address') ?>" value="<?= $address_name ?>"
		>
	</div>

	<div class="form-group">
		<label for="address_code"><?= lang("Main.xin_code") ?></label>
		<input
			type="text"
			class="form-control"
			name="address_code"
			placeholder="<?= lang('Main.xin_code') ?>" value="<?= $address_code ?>"
		>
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
<?= form_close() ?>