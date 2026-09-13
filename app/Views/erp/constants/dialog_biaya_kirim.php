<?php
use App\Models\ConstantsModel;
$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$request  = \Config\Services::request();
$ConstantsModel = new ConstantsModel();

if ($request->getGet('data') === 'category' && $request->getGet('field_id')) {
  $category_id = udecode($field_id);
  $result = $ConstantsModel->where('constants_id', $category_id)->where('type','biaya_kirim')->first();
?>
<div class="modal-header bg-primary text-white">
  <h5 class="modal-title text-white"><i class="fas fa-edit mr-1"></i> Edit Range Ongkir</h5>
  <button type="button" class="close text-white" data-dismiss="modal"><span>×</span></button>
</div>
<?php $attributes = ['name'=>'update_biaya_kirim_form','id'=>'update_biaya_kirim_form','autocomplete'=>'off','class'=>'m-b-1']; ?>
<?php $hidden = ['token'=>$field_id]; ?>
<?= form_open('erp/types/update_biaya_kirim', $attributes, $hidden); ?>
<div class="modal-body">
  <div class="form-row">
    <div class="form-group col-6">
      <label><i class="feather icon-navigation text-info mr-1"></i> Min (km) <span class="text-danger">*</span></label>
      <div class="input-group">
        <input type="number" step="0.1" min="0" class="form-control" name="min_km" value="<?= (float)($result['min_km']??0) ?>" required>
        <div class="input-group-append"><span class="input-group-text">km</span></div>
      </div>
    </div>
    <div class="form-group col-6">
      <label><i class="feather icon-navigation text-danger mr-1"></i> Max (km) <span class="text-danger">*</span></label>
      <div class="input-group">
        <input type="number" step="0.1" min="0" class="form-control" name="max_km" value="<?= (float)($result['max_km']??0) ?>" required>
        <div class="input-group-append"><span class="input-group-text">km</span></div>
      </div>
    </div>
  </div>

  <div class="form-group">
    <label><i class="feather icon-tag text-secondary mr-1"></i> Label / Nama Range</label>
    <input type="text" class="form-control" name="name" value="<?= esc($result['category_name']??'') ?>" placeholder="Contoh: 1 - 20 km">
  </div>

  <div class="form-group">
    <label><i class="fas fa-truck text-primary mr-1"></i> Tarif Antar Saja (Rp) <span class="text-danger">*</span></label>
    <div class="input-group">
      <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
      <input type="text" class="form-control format-cost-dialog" name="field_one"
             value="<?= number_format((int)($result['field_one']??0), 0, ',', '.') ?>" required>
    </div>
  </div>

  <div class="form-group">
    <label><i class="fas fa-sync-alt text-success mr-1"></i> Tarif Antar & Jemput (Rp) <span class="text-danger">*</span></label>
    <div class="input-group">
      <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
      <input type="text" class="form-control format-cost-dialog" name="field_two"
             value="<?= number_format((int)($result['field_two']??0), 0, ',', '.') ?>" required>
    </div>
  </div>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
  <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Perubahan</button>
</div>
<?= form_close(); ?>
<script>
$(document).ready(function() {
  $('.format-cost-dialog').on('input', function() {
    let v = this.value.replace(/\D/g,'');
    this.value = v ? parseInt(v).toLocaleString('id-ID') : '';
  });
  $("#update_biaya_kirim_form").submit(function(e) {
    e.preventDefault();
    $('.format-cost-dialog').each(function() {
      $(this).val($(this).val().replace(/\./g,'').replace(/,/g,''));
    });
    var obj = $(this);
    $.ajax({
      type: "POST", url: e.target.action,
      data: obj.serialize(),
      dataType: "json",
      cache: false,
      success: function(res) {
        if (res.error && res.error != '') {
          toastr.error(res.error);
        } else {
          toastr.success(res.result || 'Data berhasil diperbarui');
          $('#xin_table').DataTable().ajax.reload(null, false);
          $('.view-modal-data').modal('hide');
        }
        if (res.csrf_hash) $('input[name="csrf_token"]').val(res.csrf_hash);
      }
    });
  });
});
</script>
<?php } ?>
