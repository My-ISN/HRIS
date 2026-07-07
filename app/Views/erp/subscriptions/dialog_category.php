<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');
?>

<div class="modal-dialog modal-md" role="document">
  <div class="modal-content" style="border: 0; border-radius: 12px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,.15);">
    <div class="modal-header bg-white py-3" style="border-bottom: 1px solid rgba(0,0,0,.06);">
      <h5 class="modal-title font-weight-bold" style="color: #2e3a59;">
        <i class="feather icon-edit mr-2 text-primary"></i>Edit Kategori Langganan
      </h5>
      <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true" style="font-size: 24px;">&times;</span>
      </button>
    </div>

    <?php $attributes = array('name' => 'edit_category_form', 'id' => 'edit_category_form', 'autocomplete' => 'off');?>
    <?php echo form_open('erp/subscriptions/edit_category', $attributes);?>
    <input type="hidden" name="type" value="edit_record">
    <input type="hidden" name="token" value="<?php echo uencode($field_id);?>">

    <div class="modal-body p-4">
      <div class="row">
        <div class="col-md-12">
          <div class="form-group">
            <label for="category_name" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Kategori <span class="text-danger">*</span></label>
            <input class="form-control" name="category_name" type="text" value="<?= esc($category_info['category_name']) ?>" required>
          </div>
        </div>
      </div>
    </div>

    <div class="modal-footer bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
      <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
      <button type="submit" class="btn btn-primary">Update Kategori</button>
    </div>
    <?php echo form_close(); ?>
  </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    // Submit Edit Form AJAX
    $("#edit_category_form").submit(function(e) {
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
