<div class="modal-header bg-primary text-white">
  <h5 class="modal-title text-white"><i class="feather icon-edit mr-1"></i> Edit Data Customer CRM</h5>
  <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
    <span aria-hidden="true">&times;</span>
  </button>
</div>

<?php $attributes = array('name' => 'edit_customer_form', 'id' => 'xin-edit-customer-form', 'autocomplete' => 'off');?>
<?= form_open('erp/crm-customers/update-customer', $attributes);?>
<input type="hidden" name="customer_id" value="<?= $customer['customer_id'] ?>">

<div class="modal-body">
  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label class="font-weight-bold">Tipe Customer <span class="text-danger">*</span></label>
        <select class="form-control" name="customer_type" required>
          <option value="Perusahaan" <?= $customer['customer_type'] === 'Perusahaan' ? 'selected' : '' ?>>Perusahaan / Instansi</option>
          <option value="Pribadi" <?= $customer['customer_type'] === 'Pribadi' ? 'selected' : '' ?>>Pribadi / Perorangan</option>
        </select>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="font-weight-bold">Nama Client / PIC <span class="text-danger">*</span></label>
        <input class="form-control" name="client_name" type="text" value="<?= esc($customer['client_name']) ?>" required>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="font-weight-bold">Nama Perusahaan</label>
        <input class="form-control" name="company_name" type="text" value="<?= esc($customer['company_name']) ?>">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="font-weight-bold">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
        <input class="form-control" name="contact_number" type="text" value="<?= esc($customer['contact_number']) ?>" pattern="[0-9]*" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '');" required>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="font-weight-bold">Kategori Customer</label>
        <select class="form-control" name="category_id">
          <option value="0">-- Pilih Kategori --</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['category_id'] ?>" <?= $customer['category_id'] == $cat['category_id'] ? 'selected' : '' ?>><?= esc($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="font-weight-bold">Periode Rutin Follow Up</label>
        <select class="form-control" name="followup_period_months">
          <option value="1" <?= $customer['followup_period_months'] == 1 ? 'selected' : '' ?>>Setiap 1 Bulan</option>
          <option value="3" <?= $customer['followup_period_months'] == 3 ? 'selected' : '' ?>>Setiap 3 Bulan</option>
          <option value="6" <?= $customer['followup_period_months'] == 6 ? 'selected' : '' ?>>Setiap 6 Bulan</option>
          <option value="12" <?= $customer['followup_period_months'] == 12 ? 'selected' : '' ?>>Setiap 12 Bulan</option>
        </select>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="font-weight-bold">Jadwal Follow Up Berikutnya</label>
        <input class="form-control" name="next_followup" type="date" value="<?= esc($customer['next_followup']) ?>">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="font-weight-bold">Status Customer</label>
        <select class="form-control" name="status">
          <option value="Aktif" <?= $customer['status'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
          <option value="Sudah WhatsApp" <?= $customer['status'] === 'Sudah WhatsApp' ? 'selected' : '' ?>>Sudah WhatsApp</option>
          <option value="Selesai Follow Up" <?= $customer['status'] === 'Selesai Follow Up' ? 'selected' : '' ?>>Selesai Follow Up</option>
          <option value="Nonaktif" <?= $customer['status'] === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label class="font-weight-bold">Email</label>
        <input class="form-control" name="email" type="email" value="<?= esc($customer['email']) ?>">
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="font-weight-bold">Kota Domisili</label>
        <input class="form-control" name="city" type="text" value="<?= esc($customer['city']) ?>">
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label class="font-weight-bold">Alamat Lengkap</label>
        <input class="form-control" name="address" type="text" value="<?= esc($customer['address']) ?>">
      </div>
    </div>
    <div class="col-md-12">
      <div class="form-group">
        <label class="font-weight-bold">Catatan Customer / Spesifikasi Unit / Riwayat</label>
        <textarea class="form-control" name="notes" rows="2"><?= esc($customer['notes']) ?></textarea>
      </div>
    </div>
  </div>
</div>

<div class="modal-footer">
  <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
  <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
</div>
<?= form_close(); ?>

<script>
$(document).ready(function() {
    var _editSubmitting = false;
    $('#xin-edit-customer-form').on('submit', function(e) {
        e.preventDefault();
        if (_editSubmitting) return;
        _editSubmitting = true;

        var form = $(this);
        $.ajax({
            url: form.attr('action'),
            type: "POST",
            data: form.serialize(),
            success: function (res) {
                _editSubmitting = false;
                if (res.error) {
                    toastr.error(res.error);
                } else {
                    toastr.success(res.result);
                    $('#editModal').modal('hide');
                    window.xin_table.api().ajax.reload();
                }
            },
            error: function() {
                _editSubmitting = false;
                toastr.error("Terjadi kesalahan sistem.");
            }
        });
    });
});
</script>
