<?= form_open('erp/address/delete', [], ["id" => $id]) ?>
<div class="modal-header">
	<h5 class="modal-title"><?= lang("Main.xin_delete_address") ?></h5>
	<button type="button" class="close" data-dismiss="modal" aria-label="Close">
		<span aria-hidden="true">×</span>
	</button>
</div>

<div class="modal-body">
	<div class="alert alert-danger">
		<?= lang("Main.xin_delete_address") ?> <?= $address_name ?>?
	</div>
</div>

<div class="modal-footer">
	<button type="button" class="btn btn-light" data-dismiss="modal">
		<?= lang('Main.xin_close'); ?>
	</button>
	<button type="submit" class="btn btn-danger">
		<?= lang('Main.xin_delete'); ?>
	</button>
</div>
<?= form_close() ?>