<?php

use App\Models\UsersModel;
use App\Models\RentalAgreementModel;

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$request  = \Config\Services::request();
$UsersModel = new UsersModel();
$Agreement  = new RentalAgreementModel();

$ifield_id = udecode($request->getGet('field_id'));
$result    = $Agreement->where('agreement_id', $ifield_id)->first();

if (!$result): ?>
  <div class="modal-header">
    <h5 class="modal-title text-danger">Data tidak ditemukan</h5>
    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
  </div>
  <div class="modal-body"><p>Perjanjian tidak ditemukan.</p></div>
<?php else: ?>

<div class="modal-header" style="background:linear-gradient(135deg,#4680ff,#6366f1);border-radius:10px 10px 0 0;">
  <h5 class="modal-title text-white" style="font-size:15px;font-weight:700;">
    <i class="feather icon-edit mr-2"></i>Edit Poin Perjanjian
  </h5>
  <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
</div>

<form name="edit_policy" id="edit_policy" autocomplete="off" onsubmit="return false;">
  <?= csrf_field() ?>
  <input type="hidden" name="_method" value="POST">
  <input type="hidden" name="token" value="<?= $request->getGet('field_id') ?>">
  <input type="hidden" name="type" value="edit_record">
  <input type="hidden" name="title" value="<?= esc(strlen($result['description']) > 60 ? substr($result['description'], 0, 60).'...' : $result['description']) ?>">

  <div class="modal-body" style="padding:20px 24px;">
    <div class="form-group mb-1">
      <label style="font-size:12px;font-weight:600;color:#475569;margin-bottom:6px;display:block;">
        Isi Perjanjian <span class="text-danger">*</span>
      </label>
      <textarea
        class="form-control"
        name="description"
        rows="10"
        required
        style="font-size:13.5px;line-height:1.8;border-radius:8px;border:1.5px solid #e2e8f0;padding:12px 14px;resize:vertical;"
      ><?= esc($result['description']) ?></textarea>
    </div>
  </div>

  <div class="modal-footer" style="background:#f8fafc;border-radius:0 0 10px 10px;">
    <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
    <button type="submit" class="btn btn-primary btn-sm" style="border-radius:7px;">
      <i class="feather icon-save mr-1"></i> Simpan Perubahan
    </button>
  </div>
</form>

<?php endif; ?>
