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
  <h5 class="modal-title"><i class="fas fa-edit mr-1"></i> Edit Biaya Kirim</h5>
  <button type="button" class="close text-white" data-dismiss="modal"><span>×</span></button>
</div>
<?php $attributes = ['name'=>'update_constants_type','id'=>'update_constants_type','autocomplete'=>'off','class'=>'m-b-1']; ?>
<?php $hidden = ['_method'=>'EDIT','token'=>$field_id]; ?>
<?= form_open('erp/types/update_constants_type', $attributes, $hidden); ?>
<div class="modal-body">
  <div class="form-group">
    <label><i class="fas fa-map-marker-alt text-danger mr-1"></i> Nama / Lokasi <span class="text-danger">*</span></label>
    <input type="text" class="form-control" name="name" value="<?= esc($result['category_name']) ?>" required>
  </div>
  <div class="form-group">
    <label><i class="fas fa-exchange-alt text-info mr-1"></i> Tipe Layanan <span class="text-danger">*</span></label>
    <select name="field_two" class="form-control" required>
      <option value="kirim" <?= ($result['field_two']??'')==='kirim'?'selected':'' ?>>🚚 Kirim</option>
      <option value="kirim_jemput" <?= ($result['field_two']??'')==='kirim_jemput'?'selected':'' ?>>🔄 Kirim & Jemput</option>
    </select>
  </div>
  <div class="form-group">
    <label><i class="fas fa-money-bill-wave text-success mr-1"></i> Harga (Rp) <span class="text-danger">*</span></label>
    <div class="input-group">
      <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
      <input type="text" class="form-control format-cost" name="field_one"
             value="<?= number_format((int)$result['field_one'], 0, ',', '.') ?>" required>
    </div>
  </div>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
  <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Update</button>
</div>
<?= form_close(); ?>
<script>
$(document).ready(function() {
  Ladda.bind('button[type=submit]');
  $('.format-cost').on('input', function() {
    let v = this.value.replace(/\D/g,'');
    this.value = v ? parseInt(v).toLocaleString('id-ID') : '';
  });
  $("#update_constants_type").submit(function(e) {
    e.preventDefault();
    $('.format-cost').val($('.format-cost').val().replace(/\./g,''));
    var obj = $(this);
    $.ajax({
      type: "POST", url: e.target.action,
      data: obj.serialize()+"&is_ajax=1&type=edit_record&form=update_constants_type",
      cache: false,
      success: function(JSON) {
        if (JSON.error != '') {
          toastr.error(JSON.error);
          Ladda.stopAll();
        } else {
          $('#xin_table').DataTable().ajax.reload(function(){ toastr.success(JSON.result); }, true);
          $('.view-modal-data').modal('toggle');
          Ladda.stopAll();
        }
        $('input[name="csrf_token"]').val(JSON.csrf_hash);
      }
    });
  });
});
</script>
<?php } ?>
