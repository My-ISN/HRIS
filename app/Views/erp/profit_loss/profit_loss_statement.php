<?php
/**
 * View: Profit & Loss Statement (Laporan Laba / Rugi)
 */
?>

<div class="row">
  <div class="col-12">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <div>
        <h4 class="mb-1 text-dark font-weight-bold">
          <i class="feather icon-file-text mr-2 text-primary"></i>Profit & Loss Statement (Laba / Rugi)
        </h4>
        <p class="text-muted mb-0" style="font-size: 13px;">
          Laporan akumulasi pendapatan (Invoice lunas) dikurangi seluruh pengeluaran operasional dan beban gaji secara real-time.
        </p>
      </div>
      <div class="mt-2 mt-md-0">
        <a href="<?= site_url('erp/profit-loss/print?start_date=' . $start_date . '&end_date=' . $end_date) ?>" target="_blank" class="btn btn-outline-secondary btn-sm shadow-none" style="border-radius: 8px;">
          <i class="feather icon-printer mr-1"></i> Cetak / Print Laporan
        </a>
      </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border shadow-none mb-3" style="border-radius: 12px; border-color: #e2e8f0 !important; background: #ffffff;">
      <div class="card-body p-3">
        <form method="GET" action="<?= site_url('erp/profit-loss') ?>" id="filterForm">
          <div class="row align-items-center">
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
              <label class="form-label font-weight-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Dari Tanggal (Start Date)</label>
              <div class="input-group input-group-sm">
                <div class="input-group-prepend">
                  <span class="input-group-text bg-light border-right-0"><i class="feather icon-calendar"></i></span>
                </div>
                <input type="date" class="form-control" name="start_date" id="start_date" value="<?= esc($start_date) ?>" required>
              </div>
            </div>

            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
              <label class="form-label font-weight-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Sampai Tanggal (End Date)</label>
              <div class="input-group input-group-sm">
                <div class="input-group-prepend">
                  <span class="input-group-text bg-light border-right-0"><i class="feather icon-calendar"></i></span>
                </div>
                <input type="date" class="form-control" name="end_date" id="end_date" value="<?= esc($end_date) ?>" required>
              </div>
            </div>

            <div class="col-md-6 col-12 d-flex flex-wrap align-items-end justify-content-md-end" style="gap: 6px; padding-top: 18px;">
              <button type="button" class="btn btn-sm btn-outline-light text-dark border quick-range-btn" data-range="today">Hari Ini</button>
              <button type="button" class="btn btn-sm btn-outline-light text-dark border quick-range-btn" data-range="this_month">Bulan Ini</button>
              <button type="button" class="btn btn-sm btn-outline-light text-dark border quick-range-btn" data-range="last_month">Bulan Lalu</button>
              <button type="button" class="btn btn-sm btn-outline-light text-dark border quick-range-btn" data-range="this_quarter">Kuartal Ini</button>
              <button type="button" class="btn btn-sm btn-outline-light text-dark border quick-range-btn" data-range="this_year">Tahun Ini</button>
              <button type="submit" class="btn btn-sm btn-primary px-3 shadow-none" style="border-radius: 6px;">
                <i class="feather icon-filter mr-1"></i> Terapkan Filter
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- EXECUTIVE METRICS SUMMARY (4 CARDS) -->
    <div class="row mb-3">
      <!-- 1. Total Pendapatan -->
      <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
                  TOTAL PENDAPATAN
                </div>
                <h4 class="mb-0 font-weight-bold text-success" style="font-size: 1.25rem;">
                  <?= number_to_currency($statement['total_revenue'], $currency, null, 0); ?>
                </h4>
                <small class="text-muted" style="font-size: 11px;">
                  <?= $statement['paid_invoices_count'] ?> Invoice Lunas & <?= $statement['income_transactions_count'] ?> Income Lainnya
                </small>
              </div>
              <div style="width: 40px; height: 40px; border-radius: 8px; background: #ecfdf5; border: 1px solid #d1fae5; display: flex; align-items: center; justify-content: center; color: #10b981; font-size: 18px;">
                <i class="feather icon-trending-up"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Beban Operasional -->
      <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
                  BEBAN OPERASIONAL
                </div>
                <h4 class="mb-0 font-weight-bold text-danger" style="font-size: 1.25rem;">
                  <?= number_to_currency($statement['total_operating_expenses'], $currency, null, 0); ?>
                </h4>
                <small class="text-muted" style="font-size: 11px;">
                  <?= $statement['operating_expenses_count'] ?> Transaksi Pengeluaran
                </small>
              </div>
              <div style="width: 40px; height: 40px; border-radius: 8px; background: #fff1f2; border: 1px solid #ffe4e6; display: flex; align-items: center; justify-content: center; color: #f43f5e; font-size: 18px;">
                <i class="feather icon-shopping-cart"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 3. Beban Gaji (Payroll) -->
      <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
                  BEBAN GAJI (PAYROLL)
                </div>
                <h4 class="mb-0 font-weight-bold text-warning" style="font-size: 1.25rem; color: #d97706 !important;">
                  <?= number_to_currency($statement['total_payroll_expenses'], $currency, null, 0); ?>
                </h4>
                <small class="text-muted" style="font-size: 11px;">
                  <?= $statement['payroll_count'] ?> Slip Gaji Karyawan
                </small>
              </div>
              <div style="width: 40px; height: 40px; border-radius: 8px; background: #fffbeb; border: 1px solid #fef3c7; display: flex; align-items: center; justify-content: center; color: #d97706; font-size: 18px;">
                <i class="feather icon-users"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 4. Laba / (Rugi) Bersih -->
      <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
                  <?= $statement['is_profit'] ? 'LABA BERSIH (NET PROFIT)' : 'RUGI BERSIH (NET LOSS)' ?>
                </div>
                <h4 class="mb-0 font-weight-bold <?= $statement['is_profit'] ? 'text-primary' : 'text-danger' ?>" style="font-size: 1.25rem;">
                  <?= number_to_currency($statement['net_profit_loss'], $currency, null, 0); ?>
                </h4>
                <small class="font-weight-bold <?= $statement['is_profit'] ? 'text-success' : 'text-danger' ?>" style="font-size: 11px;">
                  Margin: <?= $statement['profit_margin'] ?>%
                </small>
              </div>
              <div style="width: 40px; height: 40px; border-radius: 8px; background: <?= $statement['is_profit'] ? '#eef2ff' : '#fef2f2' ?>; border: 1px solid <?= $statement['is_profit'] ? '#e0e7ff' : '#fee2e2' ?>; display: flex; align-items: center; justify-content: center; color: <?= $statement['is_profit'] ? '#4f46e5' : '#ef4444' ?>; font-size: 18px;">
                <i class="feather <?= $statement['is_profit'] ? 'icon-check-circle' : 'icon-alert-triangle' ?>"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TABS CONTAINER -->
    <div class="card border shadow-sm" style="border-radius: 12px; background: #ffffff;">
      <div class="card-header border-bottom bg-transparent p-0">
        <ul class="nav nav-tabs card-header-tabs m-0 px-3 pt-2" id="reportTabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link active font-weight-bold" id="statement-tab" data-toggle="tab" href="#statement-content" role="tab" aria-controls="statement-content" aria-selected="true">
              <i class="feather icon-file-text mr-1"></i> Ringkasan Laba Rugi Formal
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link font-weight-bold" id="invoices-tab" data-toggle="tab" href="#invoices-content" role="tab" aria-controls="invoices-content" aria-selected="false">
              <i class="feather icon-check-circle mr-1"></i> Rincian Pendapatan (<?= $statement['paid_invoices_count'] + $statement['income_transactions_count'] ?>)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link font-weight-bold" id="expenses-tab" data-toggle="tab" href="#expenses-content" role="tab" aria-controls="expenses-content" aria-selected="false">
              <i class="feather icon-shopping-bag mr-1"></i> Rincian Beban Operasional (<?= $statement['operating_expenses_count'] ?>)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link font-weight-bold" id="payroll-tab" data-toggle="tab" href="#payroll-content" role="tab" aria-controls="payroll-content" aria-selected="false">
              <i class="feather icon-users mr-1"></i> Rincian Beban Gaji (<?= $statement['payroll_count'] ?>)
            </a>
          </li>
        </ul>
      </div>

      <div class="card-body p-4">
        <div class="tab-content" id="reportTabsContent">

          <!-- TAB 1: FORMAL P&L STATEMENT -->
          <div class="tab-pane fade show active" id="statement-content" role="tabpanel" aria-labelledby="statement-tab">
            <div class="table-responsive">
              <table class="table table-bordered table-hover mb-0" style="font-size: 13.5px;">
                <thead class="thead-light">
                  <tr>
                    <th style="width: 70%;">KOMPONEN KEUANGAN (AKUN)</th>
                    <th class="text-right" style="width: 30%;">JUMLAH (IDR)</th>
                  </tr>
                </thead>
                <tbody>
                  <!-- I. PENDAPATAN -->
                  <tr class="table-active">
                    <th colspan="2" class="text-dark font-weight-bold">
                      <i class="feather icon-plus-circle text-success mr-1"></i> I. PENDAPATAN USAHA (GROSS REVENUE)
                    </th>
                  </tr>
                  <tr>
                    <td class="pl-4">Pendapatan Penjualan & Invoice Lunas (<?= $statement['paid_invoices_count'] ?> transaksi)</td>
                    <td class="text-right font-weight-bold text-dark">
                      <?= number_to_currency($statement['total_invoices_amount'], $currency, null, 0); ?>
                    </td>
                  </tr>
                  <?php if ($statement['total_other_income'] > 0): ?>
                  <tr>
                    <td class="pl-4">Pendapatan Operasional Lainnya / Deposit Transaksi</td>
                    <td class="text-right font-weight-bold text-dark">
                      <?= number_to_currency($statement['total_other_income'], $currency, null, 0); ?>
                    </td>
                  </tr>
                  <?php endif; ?>
                  <tr style="background-color: #f8fafc;">
                    <td class="font-weight-bold text-primary pl-4">TOTAL PENDAPATAN (REVENUE)</td>
                    <td class="text-right font-weight-bold text-primary" style="font-size: 14px;">
                      <?= number_to_currency($statement['total_revenue'], $currency, null, 0); ?>
                    </td>
                  </tr>

                  <!-- II. BEBAN OPERASIONAL -->
                  <tr class="table-active">
                    <th colspan="2" class="text-dark font-weight-bold">
                      <i class="feather icon-minus-circle text-danger mr-1"></i> II. BEBAN OPERASIONAL (OPERATING EXPENSES)
                    </th>
                  </tr>
                  <?php if (empty($statement['expenses_by_category'])): ?>
                    <tr>
                      <td colspan="2" class="text-muted pl-4">Tidak ada beban operasional pada rentang tanggal ini.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($statement['expenses_by_category'] as $cat_name => $cat_total): ?>
                      <tr>
                        <td class="pl-4">Beban <?= esc($cat_name) ?></td>
                        <td class="text-right font-weight-bold text-dark">
                          (<?= number_to_currency($cat_total, $currency, null, 0); ?>)
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                  <tr style="background-color: #f8fafc;">
                    <td class="font-weight-bold text-danger pl-4">TOTAL BEBAN OPERASIONAL</td>
                    <td class="text-right font-weight-bold text-danger" style="font-size: 14px;">
                      (<?= number_to_currency($statement['total_operating_expenses'], $currency, null, 0); ?>)
                    </td>
                  </tr>

                  <!-- III. BEBAN GAJI & KARYAWAN -->
                  <tr class="table-active">
                    <th colspan="2" class="text-dark font-weight-bold">
                      <i class="feather icon-minus-circle text-warning mr-1"></i> III. BEBAN GAJI & TUNJANGAN KARYAWAN (PAYROLL)
                    </th>
                  </tr>
                  <?php if (empty($statement['payroll_by_month'])): ?>
                    <tr>
                      <td colspan="2" class="text-muted pl-4">Tidak ada beban gaji/payroll pada rentang tanggal ini.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($statement['payroll_by_month'] as $month_data): ?>
                      <tr>
                        <td class="pl-4">Gaji Karyawan Bulan <?= esc($month_data['month_label']) ?> (<?= $month_data['count'] ?> Pegawai)</td>
                        <td class="text-right font-weight-bold text-dark">
                          (<?= number_to_currency($month_data['total'], $currency, null, 0); ?>)
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                  <tr style="background-color: #f8fafc;">
                    <td class="font-weight-bold text-warning pl-4" style="color: #d97706 !important;">TOTAL BEBAN GAJI (PAYROLL)</td>
                    <td class="text-right font-weight-bold text-warning" style="font-size: 14px; color: #d97706 !important;">
                      (<?= number_to_currency($statement['total_payroll_expenses'], $currency, null, 0); ?>)
                    </td>
                  </tr>

                  <!-- IV. TOTAL BEBAN KESELURUHAN -->
                  <tr style="background-color: #fee2e2;">
                    <td class="font-weight-bold text-dark">TOTAL BEBAN PENGELUARAN (OPERASIONAL + GAJI)</td>
                    <td class="text-right font-weight-bold text-danger" style="font-size: 14.5px;">
                      (<?= number_to_currency($statement['total_total_expenses'], $currency, null, 0); ?>)
                    </td>
                  </tr>

                  <!-- V. LABA / RUGI BERSIH AKHIR -->
                  <tr style="background-color: <?= $statement['is_profit'] ? '#dcfce7' : '#fee2e2' ?>; border-top: 2px solid <?= $statement['is_profit'] ? '#22c55e' : '#ef4444' ?>;">
                    <td class="font-weight-bold" style="font-size: 15px; color: <?= $statement['is_profit'] ? '#15803d' : '#b91c1c' ?>;">
                      <i class="feather <?= $statement['is_profit'] ? 'icon-check-circle' : 'icon-alert-triangle' ?> mr-1"></i>
                      <?= $statement['is_profit'] ? 'LABA BERSIH PERIODE BERJALAN (NET PROFIT)' : 'RUGI BERSIH PERIODE BERJALAN (NET LOSS)' ?>
                    </td>
                    <td class="text-right font-weight-bold" style="font-size: 16px; color: <?= $statement['is_profit'] ? '#15803d' : '#b91c1c' ?>;">
                      <?= number_to_currency($statement['net_profit_loss'], $currency, null, 0); ?>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- TAB 2: RINCIAN PENDAPATAN -->
          <div class="tab-pane fade" id="invoices-content" role="tabpanel" aria-labelledby="invoices-tab">
            <h6 class="font-weight-bold text-dark mb-3">Daftar Invoices Lunas & Transaksi Pendapatan</h6>
            <div class="table-responsive">
              <table class="table table-hover table-striped table-bordered mb-0" style="font-size: 12.5px;">
                <thead class="thead-light">
                  <tr>
                    <th>No.</th>
                    <th>Tipe</th>
                    <th>No. Referensi / Invoice</th>
                    <th>Tanggal</th>
                    <th>Pelanggan / Keterangan</th>
                    <th>Metode Bayar</th>
                    <th class="text-right">Jumlah (IDR)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php 
                  $no = 1; 
                  if (empty($statement['paid_invoices']) && empty($statement['income_transactions'])): 
                  ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada data transaksi pendapatan.</td></tr>
                  <?php else: ?>
                    <?php foreach ($statement['paid_invoices'] as $inv): ?>
                      <tr>
                        <td><?= $no++ ?></td>
                        <td><span class="badge badge-success">Invoice Lunas</span></td>
                        <td><strong><?= esc($inv['invoice_number']) ?></strong></td>
                        <td><?= date('d M Y', strtotime($inv['invoice_date'])) ?></td>
                        <td><?= esc($inv['company_name'] ?: ($inv['first_name'] . ' ' . $inv['last_name'])) ?></td>
                        <td><?= esc($inv['payment_method'] ?: 'Transfer / Cash') ?></td>
                        <td class="text-right font-weight-bold text-success"><?= number_to_currency($inv['grand_total'], $currency, null, 0); ?></td>
                      </tr>
                    <?php endforeach; ?>

                    <?php foreach ($statement['income_transactions'] as $inc): ?>
                      <tr>
                        <td><?= $no++ ?></td>
                        <td><span class="badge badge-info">Deposit / Kas</span></td>
                        <td><?= esc($inc['reference'] ?: 'TRX-' . $inc['transaction_id']) ?></td>
                        <td><?= date('d M Y', strtotime($inc['transaction_date'])) ?></td>
                        <td><?= esc($inc['description'] ?: 'Pendapatan Lainnya') ?></td>
                        <td>Kas / Bank</td>
                        <td class="text-right font-weight-bold text-success"><?= number_to_currency($inc['amount'], $currency, null, 0); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
                <tfoot class="thead-light">
                  <tr>
                    <th colspan="6" class="text-right font-weight-bold">Total Pendapatan:</th>
                    <th class="text-right font-weight-bold text-success"><?= number_to_currency($statement['total_revenue'], $currency, null, 0); ?></th>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <!-- TAB 3: RINCIAN BEBAN OPERASIONAL -->
          <div class="tab-pane fade" id="expenses-content" role="tabpanel" aria-labelledby="expenses-tab">
            <h6 class="font-weight-bold text-dark mb-3">Daftar Pengeluaran Operasional Perusahaan</h6>
            <div class="table-responsive">
              <table class="table table-hover table-striped table-bordered mb-0" style="font-size: 12.5px;">
                <thead class="thead-light">
                  <tr>
                    <th>No.</th>
                    <th>Tanggal</th>
                    <th>Kategori Beban</th>
                    <th>Keterangan / Deskripsi</th>
                    <th>No. Referensi</th>
                    <th class="text-right">Jumlah (IDR)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php 
                  $no = 1; 
                  if (empty($statement['expenses_list'])): 
                  ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada data beban operasional.</td></tr>
                  <?php else: ?>
                    <?php foreach ($statement['expenses_list'] as $exp): ?>
                      <tr>
                        <td><?= $no++ ?></td>
                        <td><?= date('d M Y', strtotime($exp['transaction_date'])) ?></td>
                        <td><span class="badge badge-light-danger border font-weight-bold"><?= esc($exp['category_name']) ?></span></td>
                        <td><?= esc($exp['description'] ?: '-') ?></td>
                        <td><?= esc($exp['reference'] ?: '-') ?></td>
                        <td class="text-right font-weight-bold text-danger"><?= number_to_currency($exp['amount'], $currency, null, 0); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
                <tfoot class="thead-light">
                  <tr>
                    <th colspan="5" class="text-right font-weight-bold">Total Beban Operasional:</th>
                    <th class="text-right font-weight-bold text-danger"><?= number_to_currency($statement['total_operating_expenses'], $currency, null, 0); ?></th>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <!-- TAB 4: RINCIAN BEBAN GAJI (PAYROLL) -->
          <div class="tab-pane fade" id="payroll-content" role="tabpanel" aria-labelledby="payroll-tab">
            <h6 class="font-weight-bold text-dark mb-3">Daftar Penggajian & Slip Gaji Karyawan</h6>
            <div class="table-responsive">
              <table class="table table-hover table-striped table-bordered mb-0" style="font-size: 12.5px;">
                <thead class="thead-light">
                  <tr>
                    <th>No.</th>
                    <th>Bulan Gaji</th>
                    <th>Karyawan (Staff)</th>
                    <th>Jabatan</th>
                    <th>Gaji Pokok</th>
                    <th>Tunjangan</th>
                    <th class="text-right">Gaji Bersih (Net Salary)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php 
                  $no = 1; 
                  if (empty($statement['payroll_list'])): 
                  ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada data penggajian pada rentang ini.</td></tr>
                  <?php else: ?>
                    <?php foreach ($statement['payroll_list'] as $pay): ?>
                      <tr>
                        <td><?= $no++ ?></td>
                        <td><span class="badge badge-light-primary border font-weight-bold"><?= date('F Y', strtotime($pay['salary_month'] . '-01')) ?></span></td>
                        <td><strong><?= esc($pay['first_name'] . ' ' . $pay['last_name']) ?></strong> <small class="text-muted">(<?= esc($pay['employee_id']) ?>)</small></td>
                        <td><?= esc($pay['designation_name'] ?: '-') ?></td>
                        <td><?= number_to_currency($pay['basic_salary'], $currency, null, 0); ?></td>
                        <td><?= number_to_currency($pay['total_allowances'] + $pay['total_commissions'], $currency, null, 0); ?></td>
                        <td class="text-right font-weight-bold text-warning" style="color: #d97706 !important;">
                          <?= number_to_currency($pay['net_salary'], $currency, null, 0); ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
                <tfoot class="thead-light">
                  <tr>
                    <th colspan="6" class="text-right font-weight-bold">Total Beban Gaji:</th>
                    <th class="text-right font-weight-bold text-warning" style="color: #d97706 !important;">
                      <?= number_to_currency($statement['total_payroll_expenses'], $currency, null, 0); ?>
                    </th>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

        </div>
      </div>
    </div>

  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const startInput = document.getElementById('start_date');
  const endInput   = document.getElementById('end_date');
  const form       = document.getElementById('filterForm');

  // Quick preset button handlers
  document.querySelectorAll('.quick-range-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const range = this.dataset.range;
      const today = new Date();
      let start, end;

      if (range === 'today') {
        start = end = formatDate(today);
      } else if (range === 'this_month') {
        start = formatDate(new Date(today.getFullYear(), today.getMonth(), 1));
        end   = formatDate(new Date(today.getFullYear(), today.getMonth() + 1, 0));
      } else if (range === 'last_month') {
        start = formatDate(new Date(today.getFullYear(), today.getMonth() - 1, 1));
        end   = formatDate(new Date(today.getFullYear(), today.getMonth(), 0));
      } else if (range === 'this_quarter') {
        const currentQuarter = Math.floor(today.getMonth() / 3);
        start = formatDate(new Date(today.getFullYear(), currentQuarter * 3, 1));
        end   = formatDate(new Date(today.getFullYear(), (currentQuarter + 1) * 3, 0));
      } else if (range === 'this_year') {
        start = formatDate(new Date(today.getFullYear(), 0, 1));
        end   = formatDate(new Date(today.getFullYear(), 11, 31));
      }

      if (start && end) {
        startInput.value = start;
        endInput.value   = end;
        form.submit();
      }
    });
  });

  function formatDate(d) {
    const year  = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day   = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  }
});
</script>
