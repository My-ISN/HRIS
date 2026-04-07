<?php
use App\Models\RentalAccessoryModel;
$session  = \Config\Services::session();
if (!$session->has('sup_username')) exit;

$id    = udecode($field_id);
$model = new RentalAccessoryModel();
$row   = $model->find($id);
if (!$row) { echo '<div class="p-3 text-danger">Data tidak ditemukan.</div>'; exit; }
?>
<div class="modal-header">
  <h5 class="modal-title"><i class="feather icon-edit-2 mr-1"></i>Edit Aksesoris</h5>
  <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
</div>
<form id="form-edit-acc" autocomplete="off">
  <?= csrf_field() ?>
  <input type="hidden" name="acc_id" value="<?= esc($field_id) ?>">
  <div class="modal-body">

    <div class="form-group">
      <label>Kode</label>
      <input type="text" class="form-control" value="<?= esc($row['kode']) ?>" disabled>
    </div>

    <div class="form-group">
      <label>Nama Aksesoris <span class="text-danger">*</span></label>
      <input type="text" name="nama" class="form-control"
             value="<?= esc($row['nama']) ?>" required>
    </div>

    <div class="form-group">
      <label>Harga Sewa / Hari (Rp)</label>
      <input type="number" name="harga_sewa" class="form-control"
             value="<?= (int)$row['harga_sewa'] ?>" min="0">
    </div>

    <div class="form-group">
      <label>Deskripsi</label>
      <textarea name="deskripsi" class="form-control" rows="2"><?= esc($row['deskripsi']) ?></textarea>
    </div>

    <div class="form-group">
      <label>Status</label>
      <select name="is_published" class="form-control">
        <option value="1" <?= $row['is_published'] ? 'selected' : '' ?>>✅ Aktif (Tampil)</option>
        <option value="0" <?= !$row['is_published'] ? 'selected' : '' ?>>🚫 Non-aktif</option>
      </select>
    </div>

  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
    <button type="submit" class="btn btn-primary">
      <i class="feather icon-save mr-1"></i>Simpan Perubahan
    </button>
  </div>
</form>
