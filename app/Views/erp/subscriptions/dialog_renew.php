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
        <i class="feather icon-repeat mr-2 text-success"></i>Perpanjang Masa Aktif
      </h5>
      <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true" style="font-size: 24px;">&times;</span>
      </button>
    </div>

    <?php $attributes = array('name' => 'renew_subscription_form', 'id' => 'renew_subscription_form', 'autocomplete' => 'off');?>
    <?php echo form_open('erp/subscriptions/renew', $attributes);?>
    <input type="hidden" name="type" value="renew_record">
    <input type="hidden" name="token" value="<?php echo uencode($field_id);?>">

    <div class="modal-body p-4">
      <div class="mb-3 p-3 bg-light" style="border-radius: 8px; border: 1px solid rgba(0,0,0,.04);">
        <span class="text-muted d-block" style="font-size: 85%;">Nama Langganan:</span>
        <strong class="text-dark" style="font-size: 110%;"><?= esc($sub_info['title']) ?></strong>
        <span class="text-muted d-block mt-2" style="font-size: 85%;">Masa Aktif Sebelumnya:</span>
        <span class="font-weight-600 text-dark"><?= date('d M Y', strtotime($sub_info['start_date'])) ?> s/d <?= date('d M Y', strtotime($sub_info['end_date'])) ?></span>
      </div>

      <div class="row">
        <!-- Durasi Preset Dropdown -->
        <div class="col-md-12 mb-3">
          <div class="form-group mb-0">
            <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Pilih Durasi Perpanjangan</label>
            <select id="renew_preset" class="form-control">
              <option value="custom">-- Pilih Durasi (Kustom) --</option>
              <option value="7">7 Hari</option>
              <option value="14">14 Hari</option>
              <option value="30">1 Bulan (30 Hari)</option>
              <option value="90">3 Bulan</option>
              <option value="180">6 Bulan</option>
              <option value="365">1 Tahun (365 Hari)</option>
            </select>
          </div>
        </div>

        <div class="col-md-6">
          <div class="form-group">
            <label for="start_date" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Tanggal Mulai Baru <span class="text-danger">*</span></label>
            <input class="form-control date-renew" name="start_date" id="renew_start_date" type="text" value="<?= esc($sub_info['end_date']) ?>" required>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label for="end_date" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Tanggal Habis Baru <span class="text-danger">*</span></label>
            <input class="form-control date-renew" name="end_date" id="renew_end_date" type="text" value="<?= date('Y-m-d', strtotime($sub_info['end_date'] . ' +30 days')) ?>" required>
          </div>
        </div>

        <div class="col-md-12">
          <div class="form-group">
            <label for="price" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Biaya Perpanjangan (Rp)</label>
            <input class="form-control" name="price" type="number" step="0.01" value="<?= esc($sub_info['price']) ?>">
          </div>
        </div>

        <div class="col-md-12">
          <div class="form-group">
            <label for="note" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Catatan Perpanjangan</label>
            <input class="form-control" name="note" type="text" placeholder="Contoh: Perpanjang paket telkomsel 1 bulan">
          </div>
        </div>
      </div>
    </div>

    <div class="modal-footer bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
      <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
      <button type="submit" class="btn btn-success">Perpanjang Sekarang</button>
    </div>
    <?php echo form_close(); ?>
  </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    // Init Datepicker for Modal Fields
    if (typeof $.fn.datepicker !== 'undefined') {
        $('.date-renew').datepicker({
            format: 'yyyy-mm-dd',
            todayHighlight: true,
            autoclose: true
        });
    }

    // Auto-calculate end date based on preset duration
    $("#renew_preset").change(function() {
        var days = $(this).val();
        if (days === 'custom' || days === '') {
            return;
        }
        var start_val = $("#renew_start_date").val();
        if (start_val !== '') {
            var start_date = new Date(start_val);
            start_date.setDate(start_date.getDate() + parseInt(days));
            
            var y = start_date.getFullYear();
            var m = String(start_date.getMonth() + 1).padStart(2, '0');
            var d = String(start_date.getDate()).padStart(2, '0');
            
            $("#renew_end_date").val(y + '-' + m + '-' + d);
        }
    });

    // Submit Renew Form AJAX
    $("#renew_subscription_form").submit(function(e) {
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
