<?php
use App\Models\UsersModel;
use App\Models\ConstantsModel;
use App\Models\DesignationModel;

$session        = \Config\Services::session();
$usession       = $session->get('sup_username');
$request        = \Config\Services::request();
$UsersModel     = new UsersModel();
$ConstantsModel = new ConstantsModel();
$DesignationModel = new DesignationModel();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user_info['user_type'] == 'staff') {
    $designation_info = $DesignationModel->where('company_id', $user_info['company_id'])->orderBy('designation_id', 'ASC')->findAll();
} else {
    $designation_info = $DesignationModel->where('company_id', $usession['sup_user_id'])->orderBy('designation_id', 'ASC')->findAll();
}

// data_option can come from controller-passed variable or GET param
$data_opt = $data_option ?? $request->getGet('data_option') ?? 'competencies';
$is_tech  = ($data_opt === 'competencies');
$type_key = $is_tech ? 'competencies' : 'competencies2';
$list_url = $is_tech
    ? site_url('erp/types/competencies_list')
    : site_url('erp/types/org_competencies_list');
$table_id = $is_tech ? 'xin_table' : 'xin_org_table';

// field_id can come from controller-passed variable or GET param
$field_id_val = $field_id ?? $request->getGet('field_id') ?? null;

if ($field_id_val && in_array($data_opt, ['competencies', 'competencies2'])) {
    $field_id = $field_id_val;
    $category_id = udecode($field_id);
    $result = $ConstantsModel->where('constants_id', $category_id)->where('type', $type_key)->first();

    if (!$result) { echo '<div class="p-3 text-danger">Data tidak ditemukan.</div>'; return; }

    // Parse designation_id — bisa single int, comma string, atau JSON array
    $savedDesig = $result['designation_id'] ?? '';
    $selectedIds = [];
    if (!empty($savedDesig)) {
        $decoded = json_decode($savedDesig, true);
        if (is_array($decoded)) {
            $selectedIds = array_map('intval', $decoded);
        } elseif (strpos($savedDesig, ',') !== false) {
            $selectedIds = array_filter(array_map('intval', explode(',', $savedDesig)));
        } else {
            $val = (int)$savedDesig;
            if ($val > 0) {
                $selectedIds = [$val];
            }
        }
    }

    $titleLang = $is_tech
        ? lang('Performance.xin_talent_edit_technical_category')
        : lang('Performance.xin_talent_edit_org_category');
?>
<div class="modal-header" style="background:#4680ff;border:none;padding:14px 20px;">
  <h5 class="modal-title" style="color:#fff;font-weight:700;">
    <i class="feather icon-edit mr-2"></i><?= $titleLang ?>
  </h5>
  <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8;"><span>&times;</span></button>
</div>

<form id="formEditCompetency" autocomplete="off">
  <?= csrf_field() ?>
  <input type="hidden" name="_method" value="EDIT">
  <input type="hidden" name="token"   value="<?= $field_id ?>">
  <input type="hidden" name="type"    value="edit_record">
  <input type="hidden" name="form"    value="update_constants_type">
  <input type="hidden" name="is_competency" value="1">
  <input type="hidden" name="is_ajax" value="1">

  <div class="modal-body p-4">
    <div class="form-group">
      <label style="font-size:13px;font-weight:600"><?= lang('Dashboard.xin_category') ?> <span class="text-danger">*</span></label>
      <input type="text" class="form-control" name="name"
             value="<?= esc($result['category_name']) ?>" required>
    </div>

    <?php
      $existing_weight = (isset($result['field_two']) && is_numeric($result['field_two']) && $result['field_two'] > 0) ? $result['field_two'] : 1;
    ?>
    <div class="form-group">
      <label style="font-size:13px;font-weight:600">Bobot (%)</label>
      <input type="number" min="1" max="100" class="form-control" name="weight" value="<?= esc($existing_weight) ?>">
    </div>

    <div class="form-group">
      <label style="font-size:13px;font-weight:600"><?= lang('Main.xin_designation') ?></label>
      <select class="form-control" name="designation_id[]"
              id="editDesigSelect"
              multiple="multiple"
              style="width:100%"
              data-placeholder="<?= lang('Main.xin_designation') ?>">
        <?php foreach ($designation_info as $desig): ?>
        <option value="<?= $desig['designation_id'] ?>"
          <?= in_array((int)$desig['designation_id'], $selectedIds) ? 'selected' : '' ?>>
          <?= esc($desig['designation_name']) ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="modal-footer" style="border-top:1px solid #f0f0f0;padding:12px 20px;">
    <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close') ?></button>
    <button type="submit" class="btn btn-primary" id="btnUpdateComp">
      <i class="feather icon-save mr-1"></i><?= lang('Main.xin_update') ?>
    </button>
  </div>
</form>

<script>
$(function() {
  // Init Select2 multiple
  $('#editDesigSelect').select2({
    placeholder: '<?= lang("Main.xin_designation") ?>',
    allowClear: true,
    width: '100%',
    dropdownParent: $('.view-modal-data')
  });

  // Submit via FormData (supports multiple select correctly)
  $('#formEditCompetency').on('submit', function(e) {
    e.preventDefault();
    var $btn = $('#btnUpdateComp');
    $btn.prop('disabled', true).html('<i class="feather icon-loader mr-1"></i> Menyimpan...');

    var formData = new FormData(this);

    $.ajax({
      url: '<?= site_url("erp/types/update_constants_type") ?>',
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      success: function(res) {
        var r = (typeof res === 'string') ? JSON.parse(res) : res;
        if (r.error && r.error !== '') {
          toastr.error(r.error);
          $btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i><?= lang("Main.xin_update") ?>');
        } else {
          toastr.success(r.result || 'Data berhasil diperbarui');
          $('.view-modal-data').modal('hide');
          // Reload tabel yang sesuai
          var dt = $('#<?= $table_id ?>').DataTable();
          if (dt) dt.ajax.reload(null, false);
        }
        $('input[name="<?= csrf_token() ?>"]').val(r.csrf_hash);
      },
      error: function() {
        toastr.error('Terjadi kesalahan server.');
        $btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i><?= lang("Main.xin_update") ?>');
      }
    });
  });
});
</script>
<?php } ?>
