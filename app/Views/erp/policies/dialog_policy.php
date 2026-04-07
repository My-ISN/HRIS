<?php
use App\Models\UsersModel;
use App\Models\PolicyModel;
use App\Models\PolicyCategoryModel;

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$request  = \Config\Services::request();

$UsersModel          = new UsersModel();
$PolicyModel         = new PolicyModel();
$PolicyCategoryModel = new PolicyCategoryModel();

$ifield_id = udecode($request->getGet('field_id') ?? ($field_id ?? ''));
$result    = $PolicyModel->where('policy_id', $ifield_id)->first();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = ($user_info['user_type'] === 'company') ? $usession['sup_user_id'] : $user_info['company_id'];
$db_cats   = $PolicyCategoryModel->getByCompany((int)$company_id);

if (!$result): ?>
  <div class="modal-body text-center text-danger p-4">Data tidak ditemukan.</div>
<?php return; endif; ?>

<div class="modal-header">
  <h5 class="modal-title">
    <?= lang('Dashboard.header_edit_policy') ?>
    <span class="font-weight-light"> <?= lang('Main.xin_information') ?></span><br>
    <small class="text-muted"><?= lang('Main.xin_below_required_info') ?></small>
  </h5>
  <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
</div>

<?= form_open_multipart('erp/policies/update_policy', ['name'=>'edit_policy','id'=>'edit_policy','autocomplete'=>'off','class'=>'m-b-1'], ['_method'=>'POST','token'=>$field_id,'type'=>'edit_record']) ?>
<?= csrf_field() ?>

<div class="modal-body">
  <!-- Kategori -->
  <div class="form-group">
    <label>Kategori <span class="text-danger">*</span></label>
    <select class="form-control" name="category_id">
      <option value="">— Pilih Kategori —</option>
      <?php foreach ($db_cats as $c): ?>
      <option value="<?= $c['category_id'] ?>"
        <?= ((int)($result['category_id'] ?? 0)) === (int)$c['category_id'] ? 'selected' : '' ?>>
        <?= esc($c['name']) ?>
      </option>
      <?php endforeach; ?>
    </select>
  </div>
  <!-- Judul -->
  <div class="form-group">
    <label><?= lang('Dashboard.xin_title') ?> <span class="text-danger">*</span></label>
    <input type="text" class="form-control" name="title" value="<?= esc($result['title']) ?>">
  </div>
  <!-- Deskripsi -->
  <div class="form-group">
    <label><?= lang('Main.xin_description') ?> <span class="text-danger">*</span></label>
    <textarea class="form-control" name="description" rows="4"><?= esc($result['description']) ?></textarea>
  </div>
  <!-- File saat ini -->
  <?php if (!empty($result['attachment'])): ?>
  <div class="form-group">
    <label>File Saat Ini</label><br>
    <?php $url = base_url('uploads/policy/' . $result['attachment']); ?>
    <?php if (($result['attachment_type'] ?? '') === 'pdf'): ?>
      <a href="<?= $url ?>" target="_blank" class="btn btn-sm btn-light-danger">
        <i class="feather icon-file-text mr-1"></i>Lihat PDF
      </a>
    <?php else: ?>
      <a href="<?= $url ?>" target="_blank">
        <img src="<?= $url ?>" style="width:60px;height:60px;object-fit:cover;border-radius:6px;border:1px solid #e0e0e0;">
      </a>
    <?php endif; ?>
    <small class="text-muted d-block mt-1">Upload file baru untuk mengganti</small>
  </div>
  <?php endif; ?>
  <!-- Upload baru -->
  <div class="form-group">
    <label><?= lang('Main.xin_attachment') ?> <small class="text-muted">(Opsional)</small></label>
    <div class="custom-file">
      <input type="file" class="custom-file-input" id="edit_attachment" name="attachment" accept=".jpg,.jpeg,.png,.gif,.pdf">
      <label class="custom-file-label" for="edit_attachment"><?= lang('Main.xin_choose_file') ?></label>
    </div>
    <small class="text-muted">JPG, PNG, atau PDF — maks. 5MB</small>
    <div id="edit-file-preview" class="mt-2" style="display:none;">
      <div class="d-flex align-items-center p-2 rounded" style="background:#f8f9fa;border:1px solid #e0e0e0;">
        <i id="edit-preview-icon" class="feather mr-2" style="font-size:18px;"></i>
        <span id="edit-preview-name" class="small text-muted"></span>
      </div>
    </div>
  </div>
</div>

<div class="modal-footer">
  <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close') ?></button>
  <button type="submit" class="btn btn-primary ladda-button" data-style="zoom-in">
    <span class="ladda-label"><?= lang('Main.xin_update') ?></span>
  </button>
</div>
<?= form_close() ?>

<script>
$('#edit_attachment').change(function() {
  var file = this.files[0];
  if (!file) { $('#edit-file-preview').hide(); return; }
  var isPdf = file.type === 'application/pdf';
  $('#edit-preview-icon').attr('class', 'feather mr-2 ' + (isPdf ? 'icon-file-text text-danger' : 'icon-image text-primary'));
  $('#edit-preview-name').text(file.name + ' (' + (file.size/1024).toFixed(1) + ' KB)');
  $('#edit-file-preview').show();
  $(this).next('.custom-file-label').text(file.name);
});
Ladda.bind('button[type=submit]');
</script>
