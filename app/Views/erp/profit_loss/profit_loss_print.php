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
      background-color: <?= $statement['is_profit'] ? '#dcfce7' : '#fee2e2' ?>;
      border-top: 2px solid <?= $statement['is_profit'] ? '#16a34a' : '#dc2626' ?>;
      border-bottom: 2px solid <?= $statement['is_profit'] ? '#16a34a' : '#dc2626' ?>;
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
      <div class="report-title">PROFIT & LOSS STATEMENT (LAPORAN LABA / RUGI)</div>
      <div class="report-period">
        Periode: <?= date('d F Y', strtotime($start_date)) ?> s/d <?= date('d F Y', strtotime($end_date)) ?>
      </div>
    </div>
    <div class="text-right" style="font-size: 11px; color: #64748b;">
      Dicetak pada: <?= date('d M Y, H:i') ?> WIB<br>
      Oleh: <?= esc($user_info['first_name'] . ' ' . $user_info['last_name']) ?>
    </div>
  </div>

  <!-- SUMMARY TABLE -->
  <table>
    <thead>
      <tr>
        <th style="width: 70%;">DESKRIPSI AKUN (FINANCIAL ACCOUNTS)</th>
        <th class="text-right" style="width: 30%;">JUMLAH (<?= esc($currency) ?>)</th>
      </tr>
    </thead>
    <tbody>
      <!-- I. PENDAPATAN -->
      <tr class="section-header">
        <td colspan="2">I. PENDAPATAN USAHA (REVENUE)</td>
      </tr>
      <tr>
        <td class="pl-4">Pendapatan Penjualan & Invoice Lunas (<?= $statement['paid_invoices_count'] ?> Invoices)</td>
        <td class="text-right"><?= number_to_currency($statement['total_invoices_amount'], $currency, null, 0); ?></td>
      </tr>
      <?php if ($statement['total_other_income'] > 0): ?>
      <tr>
        <td class="pl-4">Pendapatan Lainnya / Deposit Kas (<?= $statement['income_transactions_count'] ?> Transaksi)</td>
        <td class="text-right"><?= number_to_currency($statement['total_other_income'], $currency, null, 0); ?></td>
      </tr>
      <?php endif; ?>
      <tr class="subtotal-row">
        <td class="pl-4" style="color: #4f46e5;">TOTAL PENDAPATAN BERSIH (A)</td>
        <td class="text-right" style="color: #4f46e5;"><?= number_to_currency($statement['total_revenue'], $currency, null, 0); ?></td>
      </tr>

      <!-- II. BEBAN OPERASIONAL -->
      <tr class="section-header">
        <td colspan="2">II. BEBAN OPERASIONAL PERUSAHAAN (OPERATING EXPENSES)</td>
      </tr>
      <?php if (empty($statement['expenses_by_category'])): ?>
        <tr><td colspan="2" class="pl-4" style="color:#94a3b8;">Tidak ada beban operasional.</td></tr>
      <?php else: ?>
        <?php foreach ($statement['expenses_by_category'] as $cat_name => $cat_total): ?>
          <tr>
            <td class="pl-4">Beban <?= esc($cat_name) ?></td>
            <td class="text-right">(<?= number_to_currency($cat_total, $currency, null, 0); ?>)</td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      <tr class="subtotal-row">
        <td class="pl-4" style="color: #dc2626;">TOTAL BEBAN OPERASIONAL (B)</td>
        <td class="text-right" style="color: #dc2626;">(<?= number_to_currency($statement['total_operating_expenses'], $currency, null, 0); ?>)</td>
      </tr>

      <!-- III. BEBAN GAJI -->
      <tr class="section-header">
        <td colspan="2">III. BEBAN GAJI & KARYAWAN (PAYROLL EXPENSES)</td>
      </tr>
      <?php if (empty($statement['payroll_by_month'])): ?>
        <tr><td colspan="2" class="pl-4" style="color:#94a3b8;">Tidak ada beban gaji pada periode ini.</td></tr>
      <?php else: ?>
        <?php foreach ($statement['payroll_by_month'] as $m): ?>
          <tr>
            <td class="pl-4">Beban Gaji Bulan <?= esc($m['month_label']) ?> (<?= $m['count'] ?> Pegawai)</td>
            <td class="text-right">(<?= number_to_currency($m['total'], $currency, null, 0); ?>)</td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      <tr class="subtotal-row">
        <td class="pl-4" style="color: #d97706;">TOTAL BEBAN GAJI KARYAWAN (C)</td>
        <td class="text-right" style="color: #d97706;">(<?= number_to_currency($statement['total_payroll_expenses'], $currency, null, 0); ?>)</td>
      </tr>

      <!-- TOTAL BEBAN KESELURUHAN -->
      <tr style="background: #f1f5f9; font-weight: bold;">
        <td>TOTAL BEBAN KESELURUHAN (B + C)</td>
        <td class="text-right" style="color: #dc2626;">(<?= number_to_currency($statement['total_total_expenses'], $currency, null, 0); ?>)</td>
      </tr>

      <!-- LABA / RUGI BERSIH -->
      <tr class="grand-total">
        <td style="color: <?= $statement['is_profit'] ? '#15803d' : '#b91c1c' ?>;">
          <?= $statement['is_profit'] ? 'LABA BERSIH PERIODE BERJALAN (NET PROFIT)' : 'RUGI BERSIH PERIODE BERJALAN (NET LOSS)' ?> (A - (B + C))
        </td>
        <td class="text-right" style="color: <?= $statement['is_profit'] ? '#15803d' : '#b91c1c' ?>;">
          <?= number_to_currency($statement['net_profit_loss'], $currency, null, 0); ?>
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
