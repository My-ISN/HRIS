<?php
/**
 * Dialog Edit Category View
 *
 * @var array $category
 */
$category = $category ?? [];
?>
<div class="modal-header">
  <h5 class="modal-title"><i class="feather icon-edit mr-1"></i> Edit Kategori Prospek</h5>
  <button type="button" class="close" data-dismiss="modal" aria-label="Close">
    <span aria-hidden="true">&times;</span>
  </button>
</div>
<?php $attributes = array('name' => 'edit_category', 'id' => 'edit_category_form', 'autocomplete' => 'off');?>
<?= form_open('erp/crm-leads/edit-category', $attributes);?>
<input type="hidden" name="category_id" value="<?= $category['category_id'] ?>">
<div class="modal-body">
  <div class="form-group">
    <label class="font-weight-bold">Nama Kategori <span class="text-danger">*</span></label>
    <input class="form-control" name="name" type="text" value="<?= esc($category['name']) ?>" required>
  </div>
  <div class="form-group mb-0">
    <label class="font-weight-bold">Template WA Kategori (AI Prompt Acuan / Opsional)</label>
    <textarea class="form-control" name="template_wa" rows="5" placeholder="Contoh: Halo Kak [nama], kami dari Istana Komputer menawarkan kerja sama partner referral rental laptop dengan komisi 7%..."><?= esc($category['template_wa'] ?? '') ?></textarea>
    <small class="text-muted"><i class="feather icon-info mr-1"></i> Teks ini akan dijadikan acuan dasar oleh AI untuk menyusun draf WA yang unik dan personal bagi setiap klien di kategori ini.</small>
  </div>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
  <button type="submit" class="btn btn-primary">Perbarui Kategori</button>
</div>
<?= form_close(); ?>

<script type="text/javascript">
  $(document).ready(function(){
    $("#edit_category_form").submit(function(e){
      e.preventDefault();
      var obj = $(this);
      $.ajax({
        url: obj.attr('action'),
        type: 'POST',
        data: obj.serialize(),
        success: function(JSON){
          if(JSON.error) {
            toastr.error(JSON.error);
            if (JSON.csrf_hash) {
              $('input[name="csrf_token"]').val(JSON.csrf_hash);
            }
            Ladda.stopAll();
          } else {
            $('.edit-modal-data').modal('hide');
            toastr.success(JSON.result);
            if (JSON.csrf_hash) {
              $('input[name="csrf_token"]').val(JSON.csrf_hash);
            }
            Ladda.stopAll();
            if (typeof window.xin_table !== 'undefined') {
              window.xin_table.api().ajax.reload();
            } else {
              location.reload();
            }
          }
        },
        error: function() {
          toastr.error("Terjadi kesalahan pada server.");
          Ladda.stopAll();
        }
      });
    });
  });
</script>
