<div id="add_form" class="collapse add-form" data-parent="#accordion">
	<div class="card" id="accordion">
		<?= form_open('erp/address/store', [
			'autocomplete' => 'off',
		]) ?>
			<div class="card-header">
				<h5>
					<?= lang('Main.xin_add_new');?>
					<?= lang('Main.xin_address');?>
				</h5>
				<div class="card-header-right"> 
					<a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> 
						<i data-feather="minus"></i> <?= lang('Main.xin_hide');?>
					</a> 
				</div>
			</div>
			<div class="card-body">
				<div class="row">
					<div class="col-6">
						<div class="form-group">
							<label for="address_name"><?= lang("Main.xin_address") ?></label>
							<input class="form-control" type="text" id="address_name" name="address_name" placeholder="<?= lang("Main.xin_address") ?>">
						</div>
					</div>
					<div class="col-6">
						<div class="form-group">
							<label for="address_code"><?= lang("Main.xin_code") ?></label>
							<input class="form-control" type="text" id="address_code" name="address_code" placeholder="<?= lang("Main.xin_code") ?>">
						</div>
					</div>
				</div>
			</div>
			<div class="card-footer text-right">
				<button type="reset" class="btn btn-light">
					<?= lang('Main.xin_reset') ?>
				</button>
				<button type="submit" class="btn btn-primary">
					<?= lang('Main.xin_save') ?>
				</button>
			</div>
		<?= form_close() ?>
	</div>
</div>

<div class="card user-profile-list">
	<div class="card-header">
		<?= lang('Main.xin_list_all');?>
		<?= lang('Main.xin_address');?>
		<div class="card-header-right">
			<a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0">
				<i data-feather="plus"></i> <?= lang('Main.xin_add_new') ?>
			</a>
		</div>
	</div>
	<div class="card-body">
		<div class="box-datatable table-responsive"></div>
		<table id="xin_table" class="datatables-demo table table-striped table-bordered">
			<thead>
				<tr>
					<th><?= lang("Main.xin_address") ?></th>
					<th><?= lang("Main.xin_code") ?></th>
				</tr>
			</thead>
		</table>
	</div>
</div>

<div class="modal fade edit-modal">
	<div class="modal-dialog">
		<div class="modal-content" id="modal_view">
			<!-- modal content (in js) -->
		</div>
	</div>
</div>