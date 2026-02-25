<!-- dialog_receivable.php -->
<h1>Detail Receivable</h1>
<p><strong>Nama:</strong> <?= esc($receivable['nama']) ?></p>
<p><strong>Jatuh Tempo:</strong> <?= date('d/m/Y', strtotime($receivable['jatuh_tempo'])) ?></p>
<p><strong>Total Hutang:</strong> <?= 'Rp ' . number_format($receivable['keterangan'], 0, ',', '.') ?></p>
<p><strong>Status:</strong> <span class="badge badge-<?= ($receivable['status'] == 'lunas') ? 'success' : 'warning'; ?>"><?= ucfirst($receivable['status']); ?></span></p>
<hr>
<h3>History Pembayaran</h3>
<?php 
  $history = json_decode($receivable['history'], true);
  if ($history && is_array($history) && count($history) > 0):
?>
  <ul>
    <?php foreach ($history as $pay): ?>
      <li>
        <?= date('d/m/Y H:i', strtotime($pay['payment_date'])); ?> - Rp <?= number_format($pay['amount_paid'], 2); ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php else: ?>
  <p>Belum ada pembayaran.</p>
<?php endif; ?>
<p><a href="<?= site_url('erp/receivable') ?>">Kembali</a></p>
