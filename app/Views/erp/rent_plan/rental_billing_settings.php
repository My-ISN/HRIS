<?php
/**
 * VIEW: erp/rent_plan/rental_billing_settings.php
 * Variabel: $settings (billing_day, billing_time, updated_at), $upcoming (tagihan terjadwal berikutnya)
 */
$rp = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
?>

<div class="row">
  <div class="col-lg-5">
    <div class="card shadow-sm" style="border-radius:12px;">
      <div class="card-header bg-primary text-white d-flex align-items-center" style="gap:8px;border-radius:12px 12px 0 0;">
        <i class="feather icon-calendar"></i>
        <strong>Jadwal Terbit Tagihan Bulanan</strong>
      </div>
      <form id="billing-settings-form" onsubmit="return false;">
        <?= csrf_field() ?>
        <div class="card-body">
          <p class="text-muted" style="font-size:13px;">
            Untuk sewa lebih dari 1 bulan, tagihan bulan ke-2 dan seterusnya terbit otomatis pada tanggal dan jam berikut
            (link bayar Flip + WhatsApp + notifikasi aplikasi) dan muncul di menu Invoice Payments.
          </p>

          <div class="form-row">
            <div class="form-group col-6">
              <label><i class="feather icon-calendar text-info mr-1"></i> Tanggal Terbit <span class="text-danger">*</span></label>
              <input type="number" min="1" max="31" class="form-control" id="billing_day" name="billing_day"
                     value="<?= (int) $settings['billing_day'] ?>" required>
            </div>
            <div class="form-group col-6">
              <label><i class="feather icon-clock text-info mr-1"></i> Jam Terbit (WIB) <span class="text-danger">*</span></label>
              <input type="time" class="form-control" id="billing_time" name="billing_time"
                     value="<?= esc($settings['billing_time']) ?>" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-6">
              <label><i class="feather icon-alert-circle text-danger mr-1"></i> Tanggal Jatuh Tempo <span class="text-danger">*</span></label>
              <input type="number" min="1" max="31" class="form-control" id="due_day" name="due_day"
                     value="<?= (int) $settings['due_day'] ?>" required>
            </div>
            <div class="form-group col-6 d-flex align-items-end">
              <small class="text-muted" id="due-preview"></small>
            </div>
          </div>

          <small class="form-text text-muted mb-2">
            Contoh: terbit tanggal <strong>1</strong> dan jatuh tempo tanggal <strong>15</strong> berarti invoice masuk tanggal 1
            dan harus dibayar paling lambat tanggal 15 bulan yang sama. Bila tanggal jatuh tempo lebih kecil dari tanggal terbit,
            dipakai tanggal itu di bulan berikutnya. Bila suatu bulan tidak punya tanggal tersebut (mis. 31 di Februari),
            dipakai hari terakhir bulan itu. Tagihan bulan ke-1 tetap jatuh tempo di tanggal mulai sewa (dibayar di awal).
          </small>

          <div class="alert alert-light border mt-3 mb-0" style="font-size:12.5px;">
            <i class="feather icon-info mr-1 text-primary"></i>
            Perubahan juga berlaku untuk tagihan yang <strong>belum terbit</strong>.
            <?php if (!empty($settings['updated_at'])): ?>
              <br><span class="text-muted">Terakhir diubah: <?= esc(date('d M Y H:i', strtotime($settings['updated_at']))) ?></span>
            <?php endif; ?>
          </div>
        </div>
        <div class="card-footer text-right" style="border-radius:0 0 12px 12px;">
          <button type="button" class="btn btn-primary btn-sm" id="btn-save-billing-settings">
            <i class="fas fa-save mr-1"></i> Simpan
          </button>
        </div>
      </form>
    </div>

    <div class="card shadow-sm mt-3" style="border-radius:12px;">
      <div class="card-body" style="font-size:12.5px;">
        <strong><i class="feather icon-server mr-1 text-warning"></i> Cron server</strong>
        <p class="text-muted mb-2 mt-1">
          Agar jam terbit tepat, jadwalkan cron <strong>tiap 15 menit</strong> ke URL berikut
          (aman dipanggil berulang; tagihan yang sudah terbit tidak diproses lagi):
        </p>
        <code style="word-break:break-all;"><?= site_url('erp/rentalcron/issue_monthly_billings') ?></code>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card shadow-sm" style="border-radius:12px;">
      <div class="card-header d-flex align-items-center" style="gap:8px;border-radius:12px 12px 0 0;">
        <i class="fas fa-list text-primary"></i>
        <strong>Jadwal Terbit Berikutnya</strong>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-striped table-bordered mb-0" style="font-size:12.5px;">
            <thead>
              <tr>
                <th>Invoice Sewa</th>
                <th>Penyewa</th>
                <th>Bulan</th>
                <th>Terbit</th>
                <th>Jatuh Tempo</th>
                <th>Nominal</th>
              </tr>
            </thead>
            <tbody id="upcoming-body">
              <?php if (empty($upcoming)): ?>
                <tr><td colspan="6" class="text-center text-muted">Belum ada tagihan terjadwal.</td></tr>
              <?php else: foreach ($upcoming as $u):
                $nama = trim($u['nama_pribadi'] ?? '') !== '' ? $u['nama_pribadi'] : ($u['nama_perusahaan'] ?? '-');
              ?>
                <tr>
                  <td><?= esc($u['invoice_number']) ?></td>
                  <td><?= esc($nama) ?></td>
                  <td><?= (int) $u['period_no'] ?>/<?= (int) $u['period_total'] ?></td>
                  <td><?= esc(date('d M Y', strtotime($u['issue_date']))) ?> <span class="text-muted"><?= esc($settings['billing_time']) ?></span></td>
                  <td><?= esc(date('d M Y', strtotime($u['due_date']))) ?></td>
                  <td><?= $rp($u['amount']) ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
        <small class="text-muted d-block mt-2">Menampilkan 10 jadwal terdekat. Muat ulang halaman setelah menyimpan untuk melihat jadwal terbaru.</small>
      </div>
    </div>
  </div>
</div>

<script>
$(function () {
  function updateDuePreview() {
    var d = parseInt($('#billing_day').val(), 10), u = parseInt($('#due_day').val(), 10);
    if (!d || !u) { $('#due-preview').text(''); return; }
    $('#due-preview').text('Terbit tgl ' + d + ' → jatuh tempo tgl ' + u + (u < d ? ' (bulan berikutnya)' : '') + '.');
  }
  $('#billing_day, #due_day').on('input', updateDuePreview);
  updateDuePreview();

  $('#btn-save-billing-settings').on('click', function () {
    var $btn = $(this);
    var day  = parseInt($('#billing_day').val(), 10);
    var time = ($('#billing_time').val() || '').trim();
    var due  = parseInt($('#due_day').val(), 10);

    if (!day || day < 1 || day > 31) { toastr.error('Tanggal terbit harus antara 1 dan 31.'); return; }
    if (!due || due < 1 || due > 31) { toastr.error('Tanggal jatuh tempo harus antara 1 dan 31.'); return; }
    if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(time)) { toastr.error('Jam terbit tidak valid.'); return; }

    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

    $.post('<?= site_url('erp/rental-billing-settings/save') ?>', $('#billing-settings-form').serialize(), function (res) {
      $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan');
      if (res && res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
      if (res && res.success) {
        toastr.success(res.message);
        setTimeout(function () { window.location.reload(); }, 1200);
      } else {
        toastr.error((res && res.message) || 'Gagal menyimpan.');
      }
    }, 'json').fail(function () {
      $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan');
      toastr.error('Terjadi kesalahan server.');
    });
  });
});
</script>
