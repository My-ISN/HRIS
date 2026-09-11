<?php
$sc = $xin_erp_settings['default_currency_symbol'] ?? 'Rp ';

// Info perusahaan - manual (tidak diambil dari database)
$company_name_manual = 'ISN Sarana Nusantara';
$company_email_manual = 'isnmedia@gmail.com';
$company_phone_manual = '089508320749';
$company_address_manual = 'Jl Bukti 29, RT 13 RW 01, Kp Makasar, DKI Jakarta';

function inv_money($num) {
    $num = (float) $num;
    return number_format($num, 0, ',', '.');
}

// ubah "ANDIKA FEBRI" jadi "Andika febri" (huruf awal kapital, sisanya kecil)
function inv_sentence_case($text) {
    $text = trim((string) $text);
    if ($text === '') return $text;
    return ucfirst(strtolower($text));
}

function inv_terbilang($num) {
    $num = (int) round($num);
    $angka = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    if ($num < 0) return 'minus ' . inv_terbilang(-$num);
    if ($num < 12) return trim($angka[$num]);
    if ($num < 20) return trim(inv_terbilang($num - 10) . ' belas');
    if ($num < 100) return trim(inv_terbilang(intdiv($num, 10)) . ' puluh ' . inv_terbilang($num % 10));
    if ($num < 200) return trim('seratus ' . inv_terbilang($num - 100));
    if ($num < 1000) return trim(inv_terbilang(intdiv($num, 100)) . ' ratus ' . inv_terbilang($num % 100));
    if ($num < 2000) return trim('seribu ' . inv_terbilang($num - 1000));
    if ($num < 1000000) return trim(inv_terbilang(intdiv($num, 1000)) . ' ribu ' . inv_terbilang($num % 1000));
    if ($num < 1000000000) return trim(inv_terbilang(intdiv($num, 1000000)) . ' juta ' . inv_terbilang($num % 1000000));
    if ($num < 1000000000000) return trim(inv_terbilang(intdiv($num, 1000000000)) . ' miliar ' . inv_terbilang($num % 1000000000));
    return trim(inv_terbilang(intdiv($num, 1000000000000)) . ' triliun ' . inv_terbilang($num % 1000000000000));
}

$status_badge = '<span class="badge badge-light-danger">Belum Lunas</span>';
if ((int)$invoice['status'] === 1) {
    $status_badge = '<span class="badge badge-light-success">Lunas</span>';
} elseif ((int)$invoice['status'] === 2) {
    $status_badge = '<span class="badge badge-light-info">Dibatalkan</span>';
}

$logo_path = base_url() . '/uploads/invoice/fire.png';
?>
<style>
  .inv-wrap { max-width: 900px; margin: 0 auto; }
  .inv-card { background: #fff; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden; }
  .inv-header { padding: 32px 40px 24px 40px; border-bottom: 2px solid #f1f3f5; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 20px; }
  .inv-company-name { font-size: 20px; font-weight: 700; color: #1a1a2e; margin-bottom: 4px; }
  .inv-company-meta { font-size: 13px; color: #6c757d; line-height: 1.6; }
  .inv-title-block { text-align: right; }
  .inv-title { font-size: 26px; font-weight: 800; color: #1a1a2e; letter-spacing: 1px; margin-bottom: 6px; }
  .inv-number { font-size: 14px; color: #6c757d; margin-bottom: 8px; }
  .inv-body { padding: 24px 40px; }
  .inv-meta-row { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 24px; margin-bottom: 28px; }
  .inv-meta-block { min-width: 220px; }
  .inv-meta-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #adb5bd; font-weight: 600; margin-bottom: 6px; }
  .inv-meta-value { font-size: 14px; color: #1a1a2e; font-weight: 600; }
  .inv-meta-sub { font-size: 13px; color: #6c757d; margin-top: 2px; }
  .inv-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
  .inv-table thead th { background: #f8f9fb; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #6c757d; font-weight: 700; padding: 12px 14px; text-align: left; border-bottom: 2px solid #eef0f2; }
  .inv-table thead th.text-right { text-align: right; }
  .inv-table tbody td { padding: 14px; font-size: 14px; color: #343a40; border-bottom: 1px solid #f1f3f5; vertical-align: top; }
  .inv-table tbody td.text-right { text-align: right; white-space: nowrap; }
  .inv-totals { width: 320px; margin-left: auto; }
  .inv-totals-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 14px; color: #495057; }
  .inv-totals-row.grand { border-top: 2px solid #1a1a2e; margin-top: 8px; padding-top: 14px; font-size: 18px; font-weight: 800; color: #1a1a2e; }
  .inv-note-box { background: #f8f9fb; border-radius: 8px; padding: 16px 20px; margin-top: 24px; font-size: 13px; color: #495057; }
  .inv-terbilang { font-size: 13px; color: #495057; font-style: italic; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #e9ecef; }
  .inv-two-col { display: flex; gap: 30px; margin-top: 32px; flex-wrap: wrap; }
  .inv-payment-box { flex: 1; min-width: 260px; background: #f8f9fb; border-radius: 8px; padding: 18px 20px; }
  .inv-payment-box h6 { font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: #adb5bd; font-weight: 700; margin-bottom: 10px; }
  .inv-payment-box .row-item { display: flex; justify-content: space-between; font-size: 13px; padding: 4px 0; color: #495057; }
  .inv-terms { flex: 1; min-width: 260px; font-size: 12px; color: #868e96; line-height: 1.7; }
  .inv-terms h6 { font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: #adb5bd; font-weight: 700; margin-bottom: 10px; }
  .inv-signature { display: flex; justify-content: flex-end; margin-top: 40px; text-align: right; }
  .inv-signature-block { width: 240px; }
  .inv-signature-role { font-size: 13px; color: #6c757d; margin-bottom: 6px; }
  .inv-signature-name { font-size: 15px; font-weight: 700; color: #1a1a2e; }
  .inv-accent-bar { height: 6px; background: linear-gradient(90deg, #4361ee, #4cc9f0); }
  .inv-thanks { text-align: center; font-size: 13px; color: #495057; margin-top: 30px; font-weight: 600; }
  .inv-footer { padding: 20px 40px; border-top: 1px solid #f1f3f5; font-size: 12px; color: #adb5bd; text-align: center; }
  .inv-actions { text-align: center; margin-bottom: 20px; }
  @media print {
    body * { visibility: hidden; }
    .inv-wrap, .inv-wrap * { visibility: visible; }
    .inv-wrap { position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 0; }
    .inv-actions, .d-print-none { display: none !important; }
    .inv-card { box-shadow: none; border-radius: 0; }
    body { background: #fff; }
    @page { margin: 12mm; }
  }
</style>

<div class="inv-wrap">
  <div class="inv-actions d-print-none">
    <button type="button" class="btn btn-success waves-effect waves-light" onclick="window.print()">
      <i class="fas fa-print mr-1"></i> Print / Download Invoice
    </button>
    <a href="<?= site_url('erp/manual-invoices-list'); ?>" class="btn btn-light waves-effect waves-light">
      <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Invoice
    </a>
    <?php if ((int)$invoice['status'] === 0): ?>
    <a href="<?= site_url('erp/edit-manual-invoice/') . $segment_id; ?>" class="btn btn-primary waves-effect waves-light">
      <i class="fas fa-edit mr-1"></i> Edit Invoice
    </a>
    <?php endif; ?>
  </div>

  <div class="inv-card">
    <div class="inv-accent-bar"></div>
    <div class="inv-header">
      <div style="display:flex; align-items:flex-start; gap:16px;">
        <img src="<?= $logo_path; ?>" alt="<?= esc($company_name_manual); ?>" style="height:56px; width:56px; object-fit:contain; border-radius:8px; flex-shrink:0;" onerror="this.style.display='none';">
        <div>
          <div class="inv-company-name"><?= esc($company_name_manual); ?></div>
          <div class="inv-company-meta">
            <?= esc($company_address_manual); ?><br>
            <?= esc($company_email_manual); ?><br>
            <?= esc($company_phone_manual); ?>
          </div>
        </div>
      </div>
      <div class="inv-title-block">
        <div class="inv-title">INVOICE</div>
        <div class="inv-number">#<?= esc($invoice['invoice_number']); ?></div>
        <div><?= $status_badge; ?></div>
      </div>
    </div>

    <div class="inv-body">
      <div class="inv-meta-row">
        <div class="inv-meta-block">
          <div class="inv-meta-label">Ditagihkan Kepada</div>
          <div class="inv-meta-value"><?= esc(inv_sentence_case($client_display_name)); ?></div>
          <?php if (!empty($task_name)): ?><div class="inv-meta-sub"> <?= esc(inv_sentence_case($task_name)); ?></div><?php endif; ?>
          <?php if (!empty($client_address)): ?><div class="inv-meta-sub"><?= esc($client_address); ?></div><?php endif; ?>
          <?php if (!empty($client_email)): ?><div class="inv-meta-sub"><?= esc($client_email); ?></div><?php endif; ?>
          <?php if (!empty($client_phone)): ?><div class="inv-meta-sub"><?= esc($client_phone); ?></div><?php endif; ?>
        </div>
        <div class="inv-meta-block" style="text-align:right;">
          <div class="inv-meta-label">Tanggal Invoice</div>
          <div class="inv-meta-value"><?= date('d M Y', strtotime($invoice['invoice_date'])); ?></div>
          <div class="inv-meta-label" style="margin-top:12px;">Jatuh Tempo</div>
          <div class="inv-meta-value"><?= date('d M Y', strtotime($invoice['invoice_due_date'])); ?></div>
        </div>
      </div>

      <table class="inv-table">
        <thead>
          <tr>
            <th style="width:40px;">No.</th>
            <th>Item</th>
            <th class="text-right">Qty</th>
            <th class="text-right">Harga Satuan</th>
            <th class="text-right">Sub Total</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($invoice_items)): ?>
            <?php $no = 1; foreach ($invoice_items as $item): ?>
            <tr>
              <td><?= $no++; ?></td>
              <td><?= esc(inv_sentence_case($item['item_name'])); ?></td>
              <td class="text-right"><?= esc($item['item_qty']); ?></td>
              <td class="text-right"><?= $sc . inv_money($item['item_unit_price']); ?></td>
              <td class="text-right"><?= $sc . inv_money($item['item_sub_total']); ?></td>
            </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" style="text-align:center; color:#adb5bd;">Tidak ada item</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

      <div class="inv-totals">
        <div class="inv-totals-row">
          <span>Sub Total</span>
          <span><?= $sc . inv_money($invoice['sub_total_amount']); ?></span>
        </div>
        <?php if ((float)$invoice['total_discount'] > 0): ?>
        <div class="inv-totals-row">
          <span>Diskon<?= $invoice['discount_type'] == 2 ? ' (' . esc($invoice['discount_figure']) . '%)' : ''; ?></span>
          <span>- <?= $sc . inv_money($invoice['total_discount']); ?></span>
        </div>
        <?php endif; ?>
        <?php if ((float)$invoice['total_tax'] > 0): ?>
        <div class="inv-totals-row">
          <span>Pajak</span>
          <span><?= $sc . inv_money($invoice['total_tax']); ?></span>
        </div>
        <?php endif; ?>
        <div class="inv-totals-row grand">
          <span>Grand Total</span>
          <span><?= $sc . inv_money($invoice['grand_total']); ?></span>
        </div>
        <div class="inv-terbilang">
          Terbilang: <em><?= ucfirst(inv_terbilang($invoice['grand_total'])) . ' rupiah'; ?></em>
        </div>
      </div>

      <?php if (!empty($invoice['invoice_note'])): ?>
      <div class="inv-note-box">
        <strong>Catatan:</strong><br>
        <?= nl2br(esc($invoice['invoice_note'])); ?>
      </div>
      <?php endif; ?>

      <div class="inv-two-col">
        <div class="inv-payment-box">
          <h6>Informasi Pembayaran</h6>
          <div class="row-item"><span>Bank</span><span><?= esc($bank_name ?? '-'); ?></span></div>
          <div class="row-item"><span>No. Rekening</span><span><?= esc($bank_account_number ?? '-'); ?></span></div>
          <div class="row-item"><span>Atas Nama</span><span><?= esc($bank_account_name ?? $company_name_manual); ?></span></div>
        </div>
        <div class="inv-terms">
          <h6>Syarat &amp; Ketentuan</h6>
          Pembayaran mohon dilakukan sebelum tanggal jatuh tempo di atas. Invoice ini sah tanpa memerlukan tanda tangan basah. Untuk pertanyaan seputar tagihan ini, silakan hubungi kami melalui kontak yang tertera pada header invoice.
        </div>
      </div>

      <div class="inv-signature">
        <div class="inv-signature-block">
          <div class="inv-signature-role">Hormat kami,</div>
          <div class="inv-signature-name"><?= esc($company_name_manual); ?></div>
        </div>
      </div>

      <div class="inv-thanks">Terima kasih atas kepercayaan Anda menggunakan layanan kami.</div>
    </div>

    <div class="inv-footer">
      Invoice ini dibuat secara otomatis oleh sistem <?= esc($xin_erp_settings['application_name'] ?? ''); ?>
    </div>
  </div>
</div>
