<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title><?= esc($title) ?></title>
  <style>
    body {
      font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
      color: #1e293b;
      margin: 20px;
      font-size: 13px;
      line-height: 1.5;
    }
    .header-box {
      border-bottom: 2px solid #334155;
      padding-bottom: 15px;
      margin-bottom: 20px;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
    }
    .company-title {
      font-size: 20px;
      font-weight: bold;
      text-transform: uppercase;
      color: #0f172a;
    }
    .report-title {
      font-size: 16px;
      font-weight: 700;
      color: #334155;
      margin-top: 4px;
    }
    .report-period {
      font-size: 12px;
      color: #64748b;
      margin-top: 2px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 25px;
    }
    th, td {
      padding: 8px 12px;
      border-bottom: 1px solid #e2e8f0;
    }
    th {
      background-color: #f8fafc;
      text-align: left;
      font-weight: 600;
      font-size: 12px;
      text-transform: uppercase;
      color: #475569;
    }
    .section-header {
      background-color: #f1f5f9;
      font-weight: bold;
      color: #0f172a;
    }
    .subtotal-row {
      background-color: #f8fafc;
      font-weight: bold;
    }
    .grand-total {
      background-color: #eef2ff;
      border-top: 2px solid #4f46e5;
      border-bottom: 2px solid #4f46e5;
      font-size: 14px;
      font-weight: bold;
    }
    .text-right { text-align: right; }
    .pl-4 { padding-left: 28px; }
    .no-print {
      margin-bottom: 20px;
    }
    @media print {
      .no-print { display: none; }
      body { margin: 0; }
    }
  </style>
</head>
<body>

  <div class="no-print">
    <button onclick="window.print()" style="padding: 8px 16px; background: #4f46e5; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;">
      Cetak / Simpan PDF
    </button>
    <button onclick="window.close()" style="padding: 8px 16px; background: #e2e8f0; color: #334155; border: none; border-radius: 6px; cursor: pointer; margin-left: 8px;">
      Tutup
    </button>
  </div>

  <div class="header-box">
    <div>
      <div class="company-title"><?= esc($xin_system['company_name'] ?? ($ci_erp_settings['application_name'] ?? 'ISN HRIS')) ?></div>
      <div class="report-title">LAPORAN ARUS KAS (STATEMENT OF CASH FLOWS)</div>
      <div class="report-period">
        Periode: <?= date('d F Y', strtotime($start_date)) ?> s/d <?= date('d F Y', strtotime($end_date)) ?>
      </div>
    </div>
    <div class="text-right" style="font-size: 11px; color: #64748b;">
      Dicetak pada: <?= date('d M Y, H:i') ?> WIB<br>
      Oleh: <?= esc($user_info['first_name'] . ' ' . $user_info['last_name']) ?><br>
      Metode: <strong style="color: #0f172a;">Cash Basis</strong>
    </div>
  </div>

  <!-- SUMMARY TABLE -->
  <table>
    <thead>
      <tr>
        <th style="width: 70%;">DESKRIPSI AKTIVITAS ARUS KAS</th>
        <th class="text-right" style="width: 30%;">JUMLAH (<?= esc($currency) ?>)</th>
      </tr>
    </thead>
    <tbody>
      <!-- SALDO AWAL -->
      <tr style="background: #f8fafc; font-weight: bold;">
        <td>SALDO AWAL KAS & BANK (Per <?= date('d M Y', strtotime($start_date)) ?>)</td>
        <td class="text-right"><?= number_to_currency($cashflow['beginning_cash'], $currency, null, 0); ?></td>
      </tr>

      <!-- I. ARUS KAS MASUK -->
      <tr class="section-header">
        <td colspan="2">I. ARUS KAS MASUK (CASH INFLOWS)</td>
      </tr>
      <?php if (empty($cashflow['inflows_by_category'])): ?>
        <tr><td colspan="2" class="pl-4" style="color:#94a3b8;">Tidak ada penerimaan kas pada periode ini.</td></tr>
      <?php else: ?>
        <?php foreach ($cashflow['inflows_by_category'] as $cat_name => $cat_amt): ?>
          <tr>
            <td class="pl-4">Penerimaan <?= esc($cat_name) ?></td>
            <td class="text-right" style="color: #15803d;">+<?= number_to_currency($cat_amt, $currency, null, 0); ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      <tr class="subtotal-row">
        <td class="pl-4" style="color: #15803d;">TOTAL ARUS KAS MASUK (A)</td>
        <td class="text-right" style="color: #15803d;">+<?= number_to_currency($cashflow['total_inflows'], $currency, null, 0); ?></td>
      </tr>

      <!-- II. ARUS KAS KELUAR -->
      <tr class="section-header">
        <td colspan="2">II. ARUS KAS KELUAR (CASH OUTFLOWS)</td>
      </tr>
      <?php if (empty($cashflow['outflows_by_category'])): ?>
        <tr><td colspan="2" class="pl-4" style="color:#94a3b8;">Tidak ada pengeluaran kas pada periode ini.</td></tr>
      <?php else: ?>
        <?php foreach ($cashflow['outflows_by_category'] as $cat_name => $cat_amt): ?>
          <tr>
            <td class="pl-4">Pengeluaran <?= esc($cat_name) ?></td>
            <td class="text-right" style="color: #b91c1c;">(<?= number_to_currency($cat_amt, $currency, null, 0); ?>)</td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      <tr class="subtotal-row">
        <td class="pl-4" style="color: #b91c1c;">TOTAL ARUS KAS KELUAR (B)</td>
        <td class="text-right" style="color: #b91c1c;">(<?= number_to_currency($cashflow['total_outflows'], $currency, null, 0); ?>)</td>
      </tr>

      <!-- NET CASH FLOW -->
      <tr style="background: #f1f5f9; font-weight: bold;">
        <td>KENAIKAN / (PENURUNAN) KAS BERSIH (A - B)</td>
        <td class="text-right" style="color: <?= $cashflow['is_net_positive'] ? '#15803d' : '#b91c1c' ?>;">
          <?= ($cashflow['is_net_positive'] ? '+' : '') . number_to_currency($cashflow['net_cash_flow'], $currency, null, 0); ?>
        </td>
      </tr>

      <!-- SALDO AKHIR KAS -->
      <tr class="grand-total">
        <td style="color: #3730a3;">
          SALDO AKHIR KAS & BANK (Per <?= date('d M Y', strtotime($end_date)) ?>)
        </td>
        <td class="text-right" style="color: #3730a3;">
          <?= number_to_currency($cashflow['ending_cash'], $currency, null, 0); ?>
        </td>
      </tr>
    </tbody>
  </table>

  <!-- SIGNATURES -->
  <div style="margin-top: 50px; display: flex; justify-content: space-between;">
    <div style="text-align: center; width: 200px;">
      <div>Disiapkan Oleh,</div>
      <div style="margin-top: 60px; border-bottom: 1px solid #334155;"></div>
      <div style="font-size: 11px; margin-top: 4px;">Finance / Accounting</div>
    </div>
    <div style="text-align: center; width: 200px;">
      <div>Disetujui Oleh,</div>
      <div style="margin-top: 60px; border-bottom: 1px solid #334155;"></div>
      <div style="font-size: 11px; margin-top: 4px;">Direktur / Management</div>
    </div>
  </div>

</body>
</html>
