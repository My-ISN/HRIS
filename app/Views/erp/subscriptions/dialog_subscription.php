<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');
?>

<div class="modal-dialog modal-lg" role="document">
  <div class="modal-content" style="border: 0; border-radius: 12px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,.15);">
    <div class="modal-header bg-white py-3" style="border-bottom: 1px solid rgba(0,0,0,.06);">
      <h5 class="modal-title font-weight-bold" style="color: #2e3a59;">
        <i class="feather icon-edit mr-2 text-primary"></i>Edit Masa Aktif Langganan
      </h5>
      <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true" style="font-size: 24px;">&times;</span>
      </button>
    </div>

    <?php $attributes = array('name' => 'edit_subscription_form', 'id' => 'edit_subscription_form', 'autocomplete' => 'off');?>
    <?php echo form_open('erp/subscriptions/edit_subscription', $attributes);?>
    <input type="hidden" name="type" value="edit_record">
    <input type="hidden" name="token" value="<?php echo uencode($field_id);?>">

    <div class="modal-body p-4">
      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            <label for="title" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Langganan / Paket / Iklan <span class="text-danger">*</span></label>
            <input class="form-control" name="title" type="text" value="<?= esc($sub_info['title']) ?>" required>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label for="category" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Kategori <span class="text-danger">*</span></label>
            <select name="category" class="form-control" data-plugin="select_hrm">
              <option value="HP" <?= $sub_info['category'] === 'HP' ? 'selected' : '' ?>>Paket HP / Internet</option>
              <option value="Iklan Google" <?= $sub_info['category'] === 'Iklan Google' ? 'selected' : '' ?>>Iklan Google (Ads)</option>
              <option value="Iklan OLX" <?= $sub_info['category'] === 'Iklan OLX' ? 'selected' : '' ?>>Iklan OLX</option>
              <option value="Iklan Facebook" <?= $sub_info['category'] === 'Iklan Facebook' ? 'selected' : '' ?>>Iklan Facebook / Instagram</option>
              <option value="SaaS / AI" <?= $sub_info['category'] === 'SaaS / AI' ? 'selected' : '' ?>>SaaS / AI (Gemini, ChatGPT, dll)</option>
              <option value="Lainnya" <?= $sub_info['category'] === 'Lainnya' ? 'selected' : '' ?>>Lainnya</option>
            </select>
          </div>
        </div>
        <div class="col-md-12">
          <div class="form-group">
            <label for="price" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Biaya / Harga Langganan (Rp)</label>
            <input class="form-control" name="price" type="number" step="0.01" value="<?= esc($sub_info['price']) ?>">
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label for="start_date" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Tanggal Mulai <span class="text-danger">*</span></label>
            <input class="form-control date-modal" name="start_date" type="text" value="<?= esc($sub_info['start_date']) ?>" required>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label for="end_date" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Tanggal Berakhir / Habis <span class="text-danger">*</span></label>
            <input class="form-control date-modal" name="end_date" type="text" value="<?= esc($sub_info['end_date']) ?>" required>
          </div>
        </div>
        <div class="col-md-12">
          <div class="form-group">
            <label for="description" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Keterangan / Detail Tambahan</label>
            <textarea class="form-control" name="description" rows="3"><?= esc($sub_info['description']) ?></textarea>
          </div>
        </div>
      </div>
    </div>

    <div class="modal-footer bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
      <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
      <button type="submit" class="btn btn-primary">Update Data</button>
    </div>
    <?php echo form_close(); ?>
  </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    // Init Datepicker for Modal Fields
    if (typeof $.fn.datepicker !== 'undefined') {
        $('.date-modal').datepicker({
            format: 'yyyy-mm-dd',
            todayHighlight: true,
            autoclose: true
        });
    }

    // Submit Edit Form AJAX
    $("#edit_subscription_form").submit(function(e) {
        e.preventDefault();
        var obj = $(this);
        $.ajax({
            type: "POST",
            url: e.target.action,
            data: obj.serialize(),
            cache: false,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                } else {
                    toastr.success(JSON.result);
                    $('.view-modal-data').modal('hide');
                    setTimeout(function(){
                        window.location.reload();
                    }, 1000);
                }
            }
        });
    });
});
</script>
