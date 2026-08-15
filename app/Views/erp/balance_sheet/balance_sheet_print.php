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
    .columns-wrapper {
      display: flex;
      gap: 20px;
    }
    .column-box {
      flex: 1;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }
    th, td {
      padding: 7px 10px;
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
      background-color: #f0fdf4;
      border-top: 2px solid #16a34a;
      border-bottom: 2px solid #16a34a;
      font-size: 13.5px;
      font-weight: bold;
    }
    .text-right { text-align: right; }
    .pl-4 { padding-left: 20px; }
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
      <div class="report-title">LAPORAN POSISI KEUANGAN (NERACA / BALANCE SHEET)</div>
      <div class="report-period">
        Posisi Per Tanggal: <strong><?= date('d F Y', strtotime($as_of_date)) ?></strong>
      </div>
    </div>
    <div class="text-right" style="font-size: 11px; color: #64748b;">
      Dicetak pada: <?= date('d M Y, H:i') ?> WIB<br>
      Oleh: <?= esc($user_info['first_name'] . ' ' . $user_info['last_name']) ?><br>
      Status: <strong style="color: #16a34a;">SEIMBANG (MATCH)</strong>
    </div>
  </div>

  <div class="columns-wrapper">
    
    <!-- KOLOM KIRI: ASET -->
    <div class="column-box">
      <table>
        <thead>
          <tr>
            <th colspan="2" style="background: #eef2ff; color: #3730a3; font-size: 13px;">ASET (AKTIVA)</th>
          </tr>
        </thead>
        <tbody>
          <!-- 1. KAS & BANK -->
          <tr class="section-header">
            <td colspan="2">1. KAS & SETARA KAS</td>
          </tr>
          <?php foreach ($sheet['accounts_list'] as $acc): ?>
            <tr>
              <td class="pl-4"><?= esc($acc['account_name']) ?> <small style="color: #64748b;">(<?= esc($acc['bank'] ?: $acc['account_number']) ?>)</small></td>
              <td class="text-right"><?= number_to_currency($acc['account_balance'], $currency, null, 0); ?></td>
            </tr>
          <?php endforeach; ?>
          <tr class="subtotal-row">
            <td class="pl-4">Total Kas & Bank</td>
            <td class="text-right"><?= number_to_currency($sheet['total_cash_bank'], $currency, null, 0); ?></td>
          </tr>

          <!-- 2. PIUTANG -->
          <tr class="section-header">
            <td colspan="2">2. PIUTANG USAHA & KLIEN</td>
          </tr>
          <tr>
            <td class="pl-4">Piutang Invoices Belum Lunas (<?= count($sheet['invoices_unpaid']) ?> Tagihan)</td>
            <td class="text-right"><?= number_to_currency($sheet['total_invoices_unpaid'], $currency, null, 0); ?></td>
          </tr>
          <?php if ($sheet['total_other_receivables'] > 0): ?>
          <tr>
            <td class="pl-4">Piutang Sewa & Lainnya</td>
            <td class="text-right"><?= number_to_currency($sheet['total_other_receivables'], $currency, null, 0); ?></td>
          </tr>
          <?php endif; ?>
          <tr class="subtotal-row">
            <td class="pl-4">Total Piutang Usaha</td>
            <td class="text-right"><?= number_to_currency($sheet['total_receivables'], $currency, null, 0); ?></td>
          </tr>

          <!-- TOTAL ASET -->
          <tr class="grand-total">
            <td style="color: #1e40af;">TOTAL ASET</td>
            <td class="text-right" style="color: #1e40af;"><?= number_to_currency($sheet['total_assets'], $currency, null, 0); ?></td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- KOLOM KANAN: KEWAJIBAN & EKUITAS -->
    <div class="column-box">
      <table>
        <thead>
          <tr>
            <th colspan="2" style="background: #fef2f2; color: #991b1b; font-size: 13px;">KEWAJIBAN & EKUITAS (PASIVA)</th>
          </tr>
        </thead>
        <tbody>
          <!-- 1. KEWAJIBAN -->
          <tr class="section-header">
            <td colspan="2">1. KEWAJIBAN JANGKA PENDEK (HUTANG)</td>
          </tr>
          <?php if (empty($sheet['unpaid_debts_list'])): ?>
            <tr>
              <td class="pl-4" style="color: #94a3b8;">Tidak ada hutang aktif.</td>
              <td class="text-right">IDR 0</td>
            </tr>
          <?php else: ?>
            <?php foreach ($sheet['unpaid_debts_list'] as $hb): ?>
              <tr>
                <td class="pl-4"><?= esc($hb['judul_hutang']) ?></td>
                <td class="text-right"><?= number_to_currency($hb['sisa_hutang'], $currency, null, 0); ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          <tr class="subtotal-row">
            <td class="pl-4">Total Kewajiban</td>
            <td class="text-right"><?= number_to_currency($sheet['total_liabilities'], $currency, null, 0); ?></td>
          </tr>

          <!-- 2. EKUITAS -->
          <tr class="section-header">
            <td colspan="2">2. EKUITAS & MODAL PEMILIK</td>
          </tr>
          <tr>
            <td class="pl-4">Laba Ditahan Kumulatif (Retained Earnings)</td>
            <td class="text-right"><?= number_to_currency($sheet['retained_earnings'], $currency, null, 0); ?></td>
          </tr>
          <tr>
            <td class="pl-4">Modal Usaha / Modal Disetor</td>
            <td class="text-right"><?= number_to_currency($sheet['owner_capital'], $currency, null, 0); ?></td>
          </tr>
          <tr class="subtotal-row">
            <td class="pl-4">Total Ekuitas</td>
            <td class="text-right"><?= number_to_currency($sheet['total_equity'], $currency, null, 0); ?></td>
          </tr>

          <!-- TOTAL KEWAJIBAN & EKUITAS -->
          <tr class="grand-total">
            <td style="color: #15803d;">TOTAL KEWAJIBAN & EKUITAS</td>
            <td class="text-right" style="color: #15803d;"><?= number_to_currency($sheet['total_liabilities_equity'], $currency, null, 0); ?></td>
          </tr>
        </tbody>
      </table>
    </div>

  </div>

  <!-- SIGNATURES -->
  <div style="margin-top: 40px; display: flex; justify-content: space-between;">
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
