<?php
use App\Models\PersonalIncomeModel;
$IncomeModel = new PersonalIncomeModel();
$session     = \Config\Services::session();
$usession    = $session->get('sup_username');
$xin_system  = erp_company_settings();
$xin_com     = erp_company_settings();
$currency    = $xin_system['default_currency'] ?? 'Rp';

$ifield_id = udecode($field_id);
$result    = $IncomeModel->where('income_id', $ifield_id)->where('user_id', $usession['sup_user_id'])->first();
if (!$result) { echo '<div class="modal-body text-danger p-4">Data tidak ditemukan.</div>'; return; }
?>

<div class="modal-header">
  <h5 class="modal-title">Edit Pemasukan</h5>
  <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
</div>

<form id="form_income_update" autocomplete="off">
  <input type="hidden" name="token" value="<?= $field_id ?>">
  <input type="hidden" name="csrf_token" value="<?= csrf_hash() ?>">

  <div class="modal-body">
    <div class="row">
      <div class="col-md-4">
        <div class="form-group">
          <label>Jumlah <span class="text-danger">*</span></label>
          <div class="input-group">
            <div class="input-group-prepend"><span class="input-group-text"><?= $currency ?></span></div>
            <input type="text" id="edit_income_display" class="form-control" value="<?= number_format($result['amount'], 0, ',', '.') ?>">
            <input type="hidden" name="amount" id="edit_income_amount" value="<?= $result['amount'] ?>">
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label>Tanggal <span class="text-danger">*</span></label>
          <div class="input-group">
            <input class="form-control d_date_edit" name="income_date" type="text" value="<?= $result['income_date'] ?>">
            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label>Kategori <span class="text-danger">*</span></label>
          <select name="category" class="form-control" data-plugin="select_hrm">
            <option value=""></option>
            <?php foreach (['Gaji','Bonus','THR','Freelance','Bisnis Sampingan','Investasi','Dividen','Cashback','Hadiah','Lainnya'] as $cat): ?>
              <option <?= $result['category'] == $cat ? 'selected' : '' ?>><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label>Metode Pembayaran</label>
          <select name="payment_method" class="form-control" data-plugin="select_hrm">
            <option value=""></option>
            <?php foreach (['Transfer Bank','Tunai','QRIS','E-Wallet','Cek'] as $m): ?>
              <option <?= $result['payment_method'] == $m ? 'selected' : '' ?>><?= $m ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label>Deskripsi</label>
          <input type="text" name="description" class="form-control" value="<?= esc($result['description']) ?>">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label>Rutin Bulanan?</label>
          <div class="mt-2">
            <div class="custom-control custom-switch">
              <input type="checkbox" class="custom-control-input" id="edit_recurring_income" name="is_recurring" <?= $result['is_recurring'] ? 'checked' : '' ?>>
              <label class="custom-control-label" for="edit_recurring_income">Ya, rutin</label>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
    <button type="submit" class="btn btn-primary" id="btn_income_update">
      <i class="feather icon-save mr-1"></i> Update
    </button>
  </div>
</form>

<script>
(function() {
  document.getElementById('edit_income_display').addEventListener('input', function() {
    let v = this.value.replace(/\D/g, '');
    this.value = v.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    document.getElementById('edit_income_amount').value = v;
  });

  if ($.fn.bootstrapMaterialDatePicker) {
    $('.d_date_edit').bootstrapMaterialDatePicker({
      weekStart: 0, time: false, clearButton: false,
      format: '<?= js_set_date_format() ?>',
      lang: '<?= $xin_com["datepicker_locale"] ?? "en" ?>'
    });
  }

  $('[data-plugin="select_hrm"]').select2({ width: '100%' });

  document.getElementById('form_income_update').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('btn_income_update');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';
    fetch('<?= site_url('erp/personal-finance/update-income') ?>', {
      method: 'POST', body: new FormData(this)
    })
    .then(r => r.json())
    .then(data => {
      btn.disabled = false;
      btn.innerHTML = '<i class="feather icon-save mr-1"></i> Update';
      if (data.result) {
        toastr.success(data.result);
        $('.edit-income-modal').modal('hide');
        if (typeof loadIncomeTable === 'function') loadIncomeTable();
      } else {
        toastr.error(data.error || 'Terjadi kesalahan.');
      }
    })
    .catch(() => {
      btn.disabled = false;
      btn.innerHTML = '<i class="feather icon-save mr-1"></i> Update';
      toastr.error('Gagal menghubungi server.');
    });
  });
})();
</script>
