<?php
// File: app/Views/erp/inventory/dialog_pengecekan.php
use App\Models\PengecekanModel;

$session           = \Config\Services::session();
$request           = \Config\Services::request();
$PengecekanModel   = new PengecekanModel();

if($request->getGet('data') === 'pengecekan' && $request->getGet('field_id')):
    $id     = udecode($request->getGet('field_id'));
    $result = $PengecekanModel->find($id);
?>
<div class="modal fade" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <?= lang('Main.xin_edit') ?> <?= lang('Inventory.xin_pengecekan') ?>
        </h5>
        <button type="button" class="close" data-dismiss="modal">
          <span>&times;</span>
        </button>
      </div>
      <?= form_open('erp/pengecekan/update_pengecekan', [
          'name' => 'update_pengecekan',
          'id' => 'update_pengecekan'
      ], ['type' => 'edit_record', 'token' => uencode($id)]); ?>
      <div class="modal-body">
        <div class="form-group">
          <label><?= lang('Inventory.xin_pengecekan') ?></label>
          <input type="text" class="form-control" name="name" 
            value="<?= esc($result['pengecekan_nama']) ?>" required>
        </div>
        <div class="form-check">
          <input type="checkbox" class="form-check-input" name="is_done" 
            value="1" <?= $result['is_done'] ? 'checked' : '' ?>>
          <label class="form-check-label">
            <?= lang('Inventory.xin_mark_as_done') ?>
          </label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">
          <?= lang('Main.xin_close') ?>
        </button>
        <button type="submit" class="btn btn-primary">
          <?= lang('Main.xin_update') ?>
        </button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Edit modal handler
  document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const id = this.dataset.id;
      fetch(`<?= site_url('erp/pengecekan/read_pengecekan') ?>?field_id=${id}`)
        .then(response => response.text())
        .then(html => {
          const parser = new DOMParser();
          const doc = parser.parseFromString(html, 'text/html');
          document.getElementById('editId').value = id;
          document.querySelector('#editForm [name="name"]').value = 
            doc.querySelector('#name').value;
          document.querySelector('#editIsDone').checked = 
            doc.querySelector('#is_done').checked;
        });
    });
  });

  // Handle edit form submit
  document.getElementById('editForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    fetch(this.action, {
      method: 'POST',
      body: formData,
      headers: {'X-Requested-With': 'XMLHttpRequest'}
    }).then(() => {
      $('#editModal').modal('hide');
      loadPengecekan();
    });
  });
});
</script>
<?php endif; ?>
