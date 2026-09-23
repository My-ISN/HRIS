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
                                <label>Jenis Harga <span class="text-danger">*</span></label>
                                <select class="form-control" name="jenis_harga">
                                    <option value="semua" selected>Semua (Pribadi &amp; Perusahaan)</option>
                                    <option value="pribadi">Pribadi</option>
                                    <option value="perusahaan">Perusahaan</option>
                                </select>
                                <small class="text-muted">Harga khusus menggantikan harga "Semua" pada group &amp; periode yang sama</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Satuan Periode <span class="text-danger">*</span></label>
                                <select class="form-control satuan-select" name="satuan">
                                    <option value="hari" selected>Harian (harga per hari)</option>
                                    <option value="bulan">Bulanan (harga per bulan)</option>
                                </select>
                                <small class="text-muted satuan-hint">Periode & harga dalam HARI. Pilih Bulanan untuk paket 1&ndash;2 bulan dst.</small>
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
                                <input class="form-control rupiah-input" placeholder="Contoh: 1.000.000" name="harga" type="text" inputmode="numeric" autocomplete="off" required>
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
<script>
// Format rupiah otomatis saat mengetik: 1000000 -> 1.000.000 (server membuang titik sebelum disimpan)
// Keterangan satuan: hari / bulan
$(document).on('change', '.satuan-select', function () {
  var bulan = $(this).val() === 'bulan';
  $(this).closest('.form-group').find('.satuan-hint').text(bulan
    ? 'Periode dalam BULAN (mis. 1 s/d 2 bulan) dan harga = per unit PER BULAN. Dipakai saat Lama Sewa dipilih dalam Bulan.'
    : 'Periode & harga dalam HARI. Pilih Bulanan untuk paket 1–2 bulan dst.');
});
$(document).on('input', '.rupiah-input', function () {
  var digits = this.value.replace(/\D/g, '');
  this.value = digits ? parseInt(digits, 10).toLocaleString('id-ID') : '';
});
</script>
<!-- Modal Edit Harga (statis, tanpa pemuatan AJAX -> stabil) -->
<div class="modal fade" id="priceEditModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <form id="priceEditForm" autocomplete="off" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="price_id" id="pe-id">
        <div class="modal-header">
          <h5 class="modal-title">Edit Harga Sewa <span class="font-weight-light">(<span id="pe-kode"></span>)</span></h5>
          <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Nama Group <span class="text-danger">*</span></label>
            <input class="form-control" name="nama_group" id="pe-group" type="text" placeholder="Contoh: Standar i3, Premium i5..." required>
            <small class="text-muted">Laptop yang pakai group ini akan menggunakan tabel harga ini</small>
          </div>
          <div class="form-group">
            <label>Jenis Harga <span class="text-danger">*</span></label>
            <select class="form-control" name="jenis_harga" id="pe-jenis">
              <option value="semua">Semua (Pribadi &amp; Perusahaan)</option>
              <option value="pribadi">Pribadi</option>
              <option value="perusahaan">Perusahaan</option>
            </select>
            <small class="text-muted">Harga khusus menggantikan harga "Semua" pada group &amp; periode yang sama</small>
          </div>
          <div class="form-group">
            <label>Satuan Periode <span class="text-danger">*</span></label>
            <select class="form-control satuan-select" name="satuan" id="pe-satuan">
              <option value="hari">Harian (harga per hari)</option>
              <option value="bulan">Bulanan (harga per bulan)</option>
            </select>
            <small class="text-muted satuan-hint">Periode & harga dalam HARI. Pilih Bulanan untuk paket 1–2 bulan dst.</small>
          </div>
          <div class="form-row">
            <div class="form-group col-6">
              <label>Periode Awal <span class="pe-unit">(hari)</span> <span class="text-danger">*</span></label>
              <input class="form-control" name="nama_harga" id="pe-min" type="number" min="1" step="1" required>
            </div>
            <div class="form-group col-6">
              <label>Periode Akhir <span class="pe-unit">(hari)</span></label>
              <input class="form-control" name="nama_harga2" id="pe-max" type="number" min="1" step="1" placeholder="Kosong = seterusnya">
            </div>
          </div>
          <div class="form-group mb-0">
            <label>Harga (Nilai Rupiah) <span class="text-danger">*</span></label>
            <input class="form-control rupiah-input" name="harga" id="pe-harga" type="text" inputmode="numeric" autocomplete="off" placeholder="Contoh: 1.000.000" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary" id="pe-submit">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
$(function () {
  var $modal = $('#priceEditModal').appendTo('body');   // pindah ke <body> agar tidak tertutup container lain
  var csrfName = '<?= csrf_token() ?>';

  // Layout memasang spinner Ladda otomatis pada tombol submit; hentikan setiap kali selesai / gagal / modal dibuka-tutup
  function stopSpinner() {
    try { if (window.Ladda && Ladda.stopAll) { Ladda.stopAll(); } } catch (e) {}
    $('#pe-submit').prop('disabled', false).removeAttr('data-loading');
  }
  $modal.on('shown.bs.modal hidden.bs.modal', stopSpinner);
  $('#pe-satuan').on('change', function () { $('.pe-unit').text($(this).val() === 'bulan' ? '(bulan)' : '(hari)'); });

  // Buka form edit: data diambil dari atribut tombol (tanpa request tambahan)
  $(document).on('click', '.btn-edit-price', function () {
    var b = $(this);
    if (!parseInt(b.attr('data-id'), 10)) {
      toastr.error('Data harga ini belum punya ID. Muat ulang halaman (Ctrl+Shift+R), tabel akan diperbaiki otomatis.');
      return;
    }
    $('#pe-id').val(b.attr('data-id'));
    $('#pe-kode').text(b.attr('data-kode') || '');
    $('#pe-group').val(b.attr('data-group') || '');
    $('#pe-jenis').val(b.attr('data-jenis') || 'semua');
    $('#pe-satuan').val(b.attr('data-satuan') || 'hari').trigger('change');
    $('#pe-min').val(b.attr('data-min') || '');
    $('#pe-max').val(b.attr('data-max') || '');
    $('#pe-harga').val(Number(b.attr('data-harga') || 0).toLocaleString('id-ID'));
    stopSpinner();
    $modal.modal('show');
  });

  // Tutup (dukung Bootstrap 4 & 5)
  $modal.on('click', '[data-dismiss="modal"], [data-bs-dismiss="modal"]', function () { $modal.modal('hide'); });

  // Simpan
  $('#priceEditForm').on('submit', function (e) {
    e.preventDefault();

    // Validasi sederhana (form novalidate agar spinner tidak macet saat ada isian kosong)
    var digits = ($('#pe-harga').val() || '').replace(/\D/g, '');
    if (!String($('#pe-group').val() || '').trim()) { toastr.error('Nama group wajib diisi.'); stopSpinner(); return; }
    if (!parseInt($('#pe-min').val(), 10)) { toastr.error('Periode awal wajib diisi.'); stopSpinner(); return; }
    if (!parseInt(digits, 10)) { toastr.error('Harga wajib diisi.'); stopSpinner(); return; }

    var $btn = $('#pe-submit').prop('disabled', true);
    $.ajax({
      url: '<?= site_url('erp/laptopprice/update_laptop_price') ?>',
      type: 'POST',
      data: $(this).serialize(),
      dataType: 'json'
    }).done(function (res) {
      if (res && res.csrf_hash) { $('#priceEditForm input[name="' + csrfName + '"]').val(res.csrf_hash); }
      if (res && res.error) {
        toastr.error(res.error);
        return;
      }
      toastr.success((res && res.result) || 'Harga diperbarui.');
      $modal.modal('hide');
      if ($.fn.dataTable && $.fn.dataTable.isDataTable('#xin_table')) {
        $('#xin_table').DataTable().ajax.reload(null, false);
      } else {
        window.location.reload();
      }
    }).fail(function (xhr) {
      toastr.error('Gagal menyimpan (status ' + xhr.status + '). Muat ulang halaman lalu coba lagi.');
    }).always(function () {
      stopSpinner();
    });
  });
});
</script>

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
