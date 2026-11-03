<?php
/**
 * VIEW: erp/rent_plan/tab_tagihan.php  (tab "Tagihan Bulanan" di rental_detail)
 * Variabel: $rental, $billings (array ci_rental_billings), $canManage (bool)
 */
$today       = date('Y-m-d');
$totalAll    = 0;
$totalPaid   = 0;
$paidCount   = 0;
foreach ($billings as $_b) {
    $totalAll += (float) $_b['amount'];
    if ($_b['status'] === 'paid') {
        $totalPaid += (float) $_b['amount'];
        $paidCount++;
    }
}
$sisa   = $totalAll - $totalPaid;
$pct    = count($billings) > 0 ? round(($paidCount / count($billings)) * 100) : 0;
$fmtD   = fn($d) => $d ? date('d M Y', strtotime($d)) : '-';
$rp     = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
?>
<style>
.tg-wrap{padding:16px}
.tg-summary{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:14px}
.tg-box{flex:1 1 160px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 14px}
.tg-box small{display:block;color:#64748b;font-size:11px;text-transform:uppercase;letter-spacing:.4px}
.tg-box strong{font-size:16px;color:#0f172a}
.tg-bar{height:8px;background:#e9ecef;border-radius:4px;overflow:hidden;margin-bottom:14px}
.tg-bar>div{height:100%;background:linear-gradient(90deg,#10b981,#34d399)}
.tg-table{width:100%;border-collapse:separate;border-spacing:0}
.tg-table th{font-size:11px;font-weight:600;color:#64748b;text-transform:uppercase;padding:10px 12px;border-bottom:2px solid #e2e8f0;background:#f8fafc;white-space:nowrap;text-align:left}
.tg-table td{padding:10px 12px;border-bottom:1px solid #f1f5f9;font-size:12.5px;color:#334155;vertical-align:middle;white-space:nowrap}
.tg-scroll{overflow-x:auto}
.tg-badge{display:inline-block;padding:3px 9px;border-radius:8px;font-size:11px;font-weight:600}
.tg-paid{background:#dcfce7;color:#15803d}
.tg-issued{background:#fef9c3;color:#854d0e}
.tg-late{background:#fee2e2;color:#991b1b}
.tg-sched{background:#f1f5f9;color:#475569}
.tg-actions .btn{margin-right:4px;margin-bottom:2px}
</style>

<div class="tg-wrap" id="tagihan-bulanan-wrap">
  <div class="tg-summary">
    <div class="tg-box"><small>Total Kontrak</small><strong><?= $rp($totalAll) ?></strong></div>
    <div class="tg-box"><small>Sudah Dibayar</small><strong class="text-success"><?= $rp($totalPaid) ?></strong></div>
    <div class="tg-box"><small>Sisa Tagihan</small><strong class="<?= $sisa > 0 ? 'text-danger' : 'text-success' ?>"><?= $rp($sisa) ?></strong></div>
    <div class="tg-box"><small>Progres</small><strong><?= $paidCount ?>/<?= count($billings) ?> bulan</strong></div>
  </div>
  <div class="tg-bar"><div style="width:<?= $pct ?>%"></div></div>

  <div class="tg-scroll">
    <table class="tg-table">
      <thead>
        <tr>
          <th>Bulan</th>
          <th>Periode Sewa</th>
          <th>Terbit</th>
          <th>Jatuh Tempo</th>
          <th>Nominal</th>
          <th>Status</th>
          <th>Dibayar</th>
          <?php if ($canManage): ?><th>Aksi</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($billings as $b):
          $isPaid    = $b['status'] === 'paid';
          $isIssued  = $b['status'] === 'issued';
          $isLate    = $isIssued && $b['due_date'] < $today;
          if ($isPaid)      { $cls = 'tg-paid';   $lbl = 'Lunas'; }
          elseif ($isLate)  { $cls = 'tg-late';   $lbl = 'Terlambat'; }
          elseif ($isIssued){ $cls = 'tg-issued'; $lbl = 'Belum Dibayar'; }
          else              { $cls = 'tg-sched';  $lbl = 'Terjadwal'; }
      ?>
        <tr>
          <td><strong><?= (int) $b['period_no'] ?></strong> / <?= (int) $b['period_total'] ?></td>
          <td><?= $fmtD($b['period_start']) ?> – <?= $fmtD($b['period_end']) ?></td>
          <td><?= $fmtD($b['issue_date']) ?></td>
          <td><?= $fmtD($b['due_date']) ?></td>
          <td><strong><?= $rp($b['amount']) ?></strong>
            <?php if ((int) $b['period_no'] === 1): ?><br><small class="text-muted">termasuk ongkir + admin</small><?php endif; ?>
          </td>
          <td><span class="tg-badge <?= $cls ?>"><?= $lbl ?></span></td>
          <td>
            <?php if ($isPaid): ?>
              <?= $fmtD($b['paid_at']) ?><br><small class="text-muted"><?= esc($b['paid_method'] ?? '') ?></small>
            <?php else: ?>-<?php endif; ?>
          </td>
          <?php if ($canManage): ?>
          <td class="tg-actions">
            <a href="<?= site_url('erp/rentals/invoice/' . (int)$rental['rental_id'] . '/' . (int)$b['billing_id']) ?>"
               target="_blank"
               class="btn btn-sm btn-outline-info"
               title="Lihat Invoice Bulan ke-<?= (int)$b['period_no'] ?>">
              <i class="fas fa-file-invoice"></i> Invoice
            </a>
            <?php if (!$isPaid): ?>
              <?php if (!empty($b['payment_url'])): ?>
                <a href="<?= esc($b['payment_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="Buka link bayar"><i class="fas fa-external-link-alt"></i></a>
              <?php endif; ?>
              <button type="button" class="btn btn-sm btn-primary tg-send" data-id="<?= (int) $b['billing_id'] ?>" data-new="0">
                <i class="fab fa-whatsapp"></i> <?= $b['status'] === 'scheduled' ? 'Terbitkan' : 'Kirim Ulang' ?>
              </button>
              <?php if ($isIssued): ?>
                <button type="button" class="btn btn-sm btn-outline-primary tg-send" data-id="<?= (int) $b['billing_id'] ?>" data-new="1" title="Kirim ulang instruksi transfer bank ke penyewa">
                  <i class="fas fa-link"></i> Link Baru
                </button>
              <?php endif; ?>
              <button type="button" class="btn btn-sm btn-success tg-paid-btn" data-method="tunai" data-id="<?= (int) $b['billing_id'] ?>" data-bulan="<?= (int) $b['period_no'] ?>" title="Tandai lunas (tunai)">
                <i class="fas fa-check"></i> Lunas Tunai
              </button>
              <button type="button" class="btn btn-sm btn-outline-success tg-paid-btn" data-method="transfer" data-id="<?= (int) $b['billing_id'] ?>" data-bulan="<?= (int) $b['period_no'] ?>" title="Tandai lunas (transfer manual)">
                <i class="fas fa-check"></i> Lunas Transfer
              </button>
            <?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <small class="text-muted d-block mt-3">
    <?php $__bs = \App\Libraries\RentalBillingConfig::get(); ?>
    Tagihan bulan ke-2 dan seterusnya terbit otomatis setiap tanggal <?= (int) $__bs['billing_day'] ?> pukul <?= esc($__bs['billing_time']) ?> WIB dan jatuh tempo tanggal <?= (int) $__bs['due_day'] ?> (instruksi transfer bank + WhatsApp + notifikasi aplikasi). Jadwal dapat diubah di menu Pengaturan Tagihan.
    Pembayaran dilakukan dengan transfer bank ke rekening resmi ISKOM; status Lunas dicatat admin setelah bukti transfer diterima.
  </small>
</div>

<?php if ($canManage): ?>
<script>
(function () {
  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = '<?= csrf_hash() ?>';

  function post(url, data, done) {
    data[csrfName] = csrfHash;
    $.ajax({ url: url, type: 'POST', data: data, dataType: 'json' })
      .done(function (res) {
        if (res && res.csrf_hash) csrfHash = res.csrf_hash;
        if (res && res.success) {
          toastr.success(res.message || 'Berhasil');
          setTimeout(function () { window.location.href = window.location.pathname + '?tab=tagihan'; }, 900);
        } else {
          toastr.error((res && res.message) || 'Gagal memproses.');
        }
        if (done) done(res);
      })
      .fail(function () { toastr.error('Terjadi kesalahan server.'); if (done) done(null); });
  }

  $(document).on('click', '.tg-send', function () {
    var $b = $(this).prop('disabled', true);
    post('<?= site_url('erp/rentals/billing/send') ?>',
         { billing_id: $b.data('id'), new_link: $b.data('new') },
         function () { $b.prop('disabled', false); });
  });

  $(document).on('click', '.tg-paid-btn', function () {
    var $b = $(this), method = $b.data('method');
    if (!window.confirm('Tandai tagihan bulan ke-' + $b.data('bulan') + ' sebagai LUNAS (' + (method === 'transfer' ? 'transfer manual' : 'tunai') + ')?')) return;
    $b.prop('disabled', true);
    post('<?= site_url('erp/rentals/billing/mark-paid') ?>',
         { billing_id: $b.data('id'), method: method },
         function () { $b.prop('disabled', false); });
  });
})();
</script>
<?php endif; ?>

<script>
$(function () {
  if (new URLSearchParams(window.location.search).get('tab') === 'tagihan') {
    $('a[href="#pills-tagihan"]').tab('show');
  }
});
</script>
