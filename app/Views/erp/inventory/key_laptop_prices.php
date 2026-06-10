<?php

use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\CountryModel;
//$encrypter = \Config\Services::encrypter();
$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$CountryModel = new CountryModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$get_animate = '';
?>

<?php if (in_array('warehouse2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
	<div id="accordion">
		<div id="add_form" class="collapse add-form" data-parent="#accordion">
			<div class="card mb-2">
				<div class="card-header">
					<h5>
						<?= lang('Main.xin_add_new'); ?> <?= lang('Inventory.xin_laptop_price'); ?>
					</h5>
					<div class="card-header-right">
						<a data-bs-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">
							<i data-feather="minus"></i> <?= lang('Main.xin_hide'); ?>
						</a>
					</div>
				</div>
				<?php $attributes = array('name' => 'add_price', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
				<?php echo form_open('erp/laptop-price/add-price', $attributes); ?>
				<?= csrf_field(); ?>
				<div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nama Group <span class="text-danger">*</span></label>
                                <input class="form-control" placeholder="Contoh: Standar i3, Premium i5..." name="nama_group" type="text" required>
                                <small class="text-muted">Laptop dengan group sama akan pakai tabel harga ini</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="nama_harga">
                                    Nama Harga (Periode Awal)<span class="text-danger">*</span>
                                </label>
                                <input class="form-control" placeholder="Periode Awal" name="nama_harga" type="number" min="1" step="1" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="nama_harga2">
                                    Nama Harga 2 (Periode Akhir)
                                </label>
                                <input class="form-control" placeholder="Periode Akhir" name="nama_harga2" type="number" min="1" step="1">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="harga">
                                    Harga (Nilai Rupiah)<span class="text-danger">*</span>
                                </label>
                                <input class="form-control" placeholder="Nilai Rupiah" name="harga" type="number" min="1" step="1" required>
                            </div>
                        </div>
                    </div>
                </div>
				<div class="card-footer text-right">
					<button type="reset" class="btn btn-light" data-toggle="collapse" href="#add_form" aria-expanded="false">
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
<?php } ?>

<div class="card user-profile-list">
	<div class="card-header">
		<h5>
			<?= lang('Main.xin_list_all'); ?>
			<?= lang('Inventory.xin_laptop_prices'); ?>
		</h5>
		<?php if (in_array('warehouse2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
			<div class="card-header-right">
				<a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">
					<i data-feather="plus"></i>
					<?= lang('Main.xin_add_new'); ?>
				</a>
			</div>
		<?php } ?>
	</div>
	<div class="card-body">
		<div class="box-datatable table-responsive">
			<table class="datatables-demo table table-striped table-bordered" id="xin_table">
				<thead>
					<tr>
						<th>Kode Harga</th>
						<th>Group</th>
						<th>MIN. QTY</th>
						<th>MAX. QTY</th>
						<th>PRICE PER UNIT</th>
						<th>Stok Saat Ini</th>
					</tr>
				</thead>
			</table>
		</div>
	</div>
</div>
<style>
.price-container {
  display: flex;
  align-items: center;
}
.price-container .overlay-edit {
  margin-right: 0.75rem;
}
/* Optional: hilangkan background transparan pada harga */
.price-container h6 {
  margin: 0;
}
</style>
