<?php
/**
 * VIEW: erp/rentals/my_questionnaires.php
 * Daftar rental yang sudah dikembalikan + status kuesioner.
 * Variabel: $rows, $backOffice (bool)
 */
?>
<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
    <h5 class="mb-0"><i class="feather icon-star mr-2 text-warning"></i> Kuesioner Kepuasan</h5>
    <?php if ($backOffice): ?>
      <a href="<?= site_url('erp/rental-reviews') ?>" class="btn btn-sm btn-light"><i class="feather icon-bar-chart-2 mr-1"></i> Dashboard Review</a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <p class="text-muted" style="font-size:13px;">
      Kuesioner tersedia untuk rental yang <strong>sudah dikembalikan</strong>. Berikan nilai 1 (sangat buruk) sampai 5 (sangat baik) —
      masukan Anda membantu kami meningkatkan layanan.
    </p>

    <div class="table-responsive">
      <table class="table table-bordered table-striped">
        <thead class="text-primary">
          <tr class="text-uppercase">
            <th>Invoice #</th>
            <?php if ($backOffice): ?><th>Penyewa</th><?php endif; ?>
            <th>Tgl Sewa</th>
            <th>Unit</th>
            <th>Kuesioner</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="<?= $backOffice ? 6 : 5 ?>" class="text-center text-muted">Belum ada rental yang dikembalikan.</td></tr>
        <?php else: foreach ($rows as $r):
          $done = !empty($r['review_id']);
          $nama = trim($r['nama_pribadi'] ?? '') !== '' ? $r['nama_pribadi'] : ($r['nama_perusahaan'] ?? '-');
        ?>
          <tr>
            <td><?= esc($r['invoice_number']) ?></td>
            <?php if ($backOffice): ?><td><?= esc($nama) ?></td><?php endif; ?>
            <td><?= !empty($r['invoice_date']) ? date('d M Y', strtotime($r['invoice_date'])) : '-' ?></td>
            <td><?= (int) $r['total_laptop'] ?></td>
            <td style="white-space:nowrap;">
              <?php if ($done): ?>
                <span class="badge badge-success">Sudah diisi</span>
                <?php if ($r['avg_score'] !== null): ?>
                  <span class="badge badge-light-warning" title="Rata-rata nilai">★ <?= number_format((float) $r['avg_score'], 1) ?> / 5</span>
                <?php endif; ?>
              <?php else: ?>
                <span class="badge badge-warning">Belum diisi</span>
                <?php if ($backOffice && !empty($r['sent_at'])): ?>
                  <small class="text-muted d-block">Link dikirim <?= date('d M H:i', strtotime($r['sent_at'])) ?></small>
                <?php endif; ?>
              <?php endif; ?>
            </td>
            <td style="white-space:nowrap;">
              <?php if (!$done): ?>
                <a href="<?= site_url('erp/my-questionnaires/fill/' . $r['rental_id']) ?>" class="btn btn-primary btn-sm">
                  <i class="feather icon-edit mr-1"></i> Isi Kuesioner
                </a>
                <?php if ($backOffice): ?>
                  <button type="button" class="btn btn-success btn-sm qn-send" data-id="<?= (int) $r['rental_id'] ?>" title="Kirim link kuesioner via WhatsApp">
                    <i class="fab fa-whatsapp"></i> <?= !empty($r['sent_at']) ? 'Kirim Ulang' : 'Kirim WA' ?>
                  </button>
                  <button type="button" class="btn btn-light btn-sm qn-copy" data-id="<?= (int) $r['rental_id'] ?>" title="Salin link kuesioner">
                    <i class="feather icon-copy"></i>
                  </button>
                <?php endif; ?>
              <?php else: ?>
                <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if ($backOffice): ?>
<script>
$(function () {
  var csrfName = '<?= csrf_token() ?>', csrfHash = '<?= csrf_hash() ?>';

  function post(data, cb) {
    data[csrfName] = csrfHash;
    $.post('<?= site_url('erp/my-questionnaires/send-link') ?>', data, function (res) {
      if (res && res.csrf_hash) csrfHash = res.csrf_hash;
      cb(res || {});
    }, 'json').fail(function () { toastr.error('Terjadi kesalahan server.'); });
  }

  $(document).on('click', '.qn-send', function () {
    var $b = $(this).prop('disabled', true);
    post({ rental_id: $b.data('id') }, function (res) {
      $b.prop('disabled', false);
      if (res.success) toastr.success(res.message); else toastr.error(res.message || 'Gagal.');
    });
  });

  $(document).on('click', '.qn-copy', function () {
    var $b = $(this);
    post({ rental_id: $b.data('id'), only_link: 1 }, function (res) {
      if (!res.success) { toastr.error(res.message || 'Gagal.'); return; }
      if (navigator.clipboard) {
        navigator.clipboard.writeText(res.link).then(function () { toastr.success('Link disalin.'); },
          function () { window.prompt('Salin link:', res.link); });
      } else {
        window.prompt('Salin link:', res.link);
      }
    });
  });
});
</script>
<?php endif; ?>
