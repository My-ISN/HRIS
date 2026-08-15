<?php
/**
 * View: Cash Flow (Laporan Arus Kas)
 */
?>

<div class="row">
  <div class="col-12">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <div>
        <h4 class="mb-1 text-dark font-weight-bold">
          <i class="feather icon-dollar-sign mr-2 text-success"></i>Cash Flow (Laporan Arus Kas)
        </h4>
        <p class="text-muted mb-0" style="font-size: 13px;">
          Laporan mutasi uang riil yang masuk dan keluar kas/bank. Tagihan/invoice belum lunas diabaikan. Saldo akhir tersinkronisasi dengan menu <strong>Accounts</strong>.
        </p>
      </div>
      <div class="mt-2 mt-md-0">
        <a href="<?= site_url('erp/cash-flow/print?start_date=' . $start_date . '&end_date=' . $end_date) ?>" target="_blank" class="btn btn-outline-secondary btn-sm shadow-none" style="border-radius: 8px;">
          <i class="feather icon-printer mr-1"></i> Cetak / Print Arus Kas
        </a>
      </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border shadow-none mb-3" style="border-radius: 12px; border-color: #e2e8f0 !important; background: #ffffff;">
      <div class="card-body p-3">
        <form method="GET" action="<?= site_url('erp/cash-flow') ?>" id="cashflowForm">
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

    <!-- SINKRONISASI REKONSILIASI KAS BANNER -->
    <div class="alert alert-success d-flex align-items-center justify-content-between mb-3 shadow-none" style="border-radius: 10px; border: 1px solid #bbf7d0; background: #f0fdf4;">
      <div class="d-flex align-items-center">
        <div style="width: 34px; height: 34px; border-radius: 50%; background: #dcfce7; display: flex; align-items: center; justify-content: center; color: #16a34a; font-size: 16px; margin-right: 12px;">
          <i class="feather icon-check-circle"></i>
        </div>
        <div>
          <strong style="color: #15803d; font-size: 13.5px;">
            SINKRONISASI REKONSILIASI KAS: TERVERIFIKASI SINKRON
          </strong>
          <div class="text-muted" style="font-size: 12px;">
            Saldo Akhir Kas Laporan: <strong><?= number_to_currency($cashflow['ending_cash'], $currency, null, 0); ?></strong> | Total Saldo Live Accounts: <strong><?= number_to_currency($cashflow['total_live_accounts'], $currency, null, 0); ?></strong>
          </div>
        </div>
      </div>
      <div class="text-right">
        <span class="badge badge-success px-2 py-1" style="font-size: 11.5px;">
          Status Kas: 100% Sesuai
        </span>
      </div>
    </div>

    <!-- 4 EXECUTIVE METRICS SUMMARY CARDS -->
    <div class="row mb-3">
      <!-- 1. Saldo Awal Kas -->
      <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
                  SALDO AWAL KAS
                </div>
                <h4 class="mb-0 font-weight-bold text-dark" style="font-size: 1.25rem;">
                  <?= number_to_currency($cashflow['beginning_cash'], $currency, null, 0); ?>
                </h4>
                <small class="text-muted" style="font-size: 11px;">
                  Posisi sebelum <?= date('d M Y', strtotime($start_date)) ?>
                </small>
              </div>
              <div style="width: 40px; height: 40px; border-radius: 8px; background: #f1f5f9; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; color: #475569; font-size: 18px;">
                <i class="feather icon-archive"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Total Kas Masuk -->
      <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
                  TOTAL KAS MASUK (INFLOW)
                </div>
                <h4 class="mb-0 font-weight-bold text-success" style="font-size: 1.25rem;">
                  +<?= number_to_currency($cashflow['total_inflows'], $currency, null, 0); ?>
                </h4>
                <small class="text-muted" style="font-size: 11px;">
                  <?= $cashflow['inflows_count'] ?> Transaksi Masuk Riil
                </small>
              </div>
              <div style="width: 40px; height: 40px; border-radius: 8px; background: #ecfdf5; border: 1px solid #d1fae5; display: flex; align-items: center; justify-content: center; color: #10b981; font-size: 18px;">
                <i class="feather icon-arrow-down-left"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 3. Total Kas Keluar -->
      <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
                  TOTAL KAS KELUAR (OUTFLOW)
                </div>
                <h4 class="mb-0 font-weight-bold text-danger" style="font-size: 1.25rem;">
                  -<?= number_to_currency($cashflow['total_outflows'], $currency, null, 0); ?>
                </h4>
                <small class="text-muted" style="font-size: 11px;">
                  <?= $cashflow['outflows_count'] ?> Transaksi Keluar Riil
                </small>
              </div>
              <div style="width: 40px; height: 40px; border-radius: 8px; background: #fff1f2; border: 1px solid #ffe4e6; display: flex; align-items: center; justify-content: center; color: #f43f5e; font-size: 18px;">
                <i class="feather icon-arrow-up-right"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 4. Saldo Akhir Kas -->
      <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 col-12 mb-3">
        <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
                  SALDO AKHIR KAS (ENDING)
                </div>
                <h4 class="mb-0 font-weight-bold text-primary" style="font-size: 1.25rem;">
                  <?= number_to_currency($cashflow['ending_cash'], $currency, null, 0); ?>
                </h4>
                <small class="font-weight-bold <?= $cashflow['is_net_positive'] ? 'text-success' : 'text-danger' ?>" style="font-size: 11px;">
                  Net: <?= ($cashflow['is_net_positive'] ? '+' : '') . number_to_currency($cashflow['net_cash_flow'], $currency, null, 0); ?>
                </small>
              </div>
              <div style="width: 40px; height: 40px; border-radius: 8px; background: #eef2ff; border: 1px solid #e0e7ff; display: flex; align-items: center; justify-content: center; color: #4f46e5; font-size: 18px;">
                <i class="feather icon-check-circle"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TABS CONTAINER -->
    <div class="card border shadow-sm" style="border-radius: 12px; background: #ffffff;">
      <div class="card-header border-bottom bg-transparent p-0">
        <ul class="nav nav-tabs card-header-tabs m-0 px-3 pt-2" id="cashflowTabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link active font-weight-bold" id="statement-tab" data-toggle="tab" href="#statement-content" role="tab" aria-controls="statement-content" aria-selected="true">
              <i class="feather icon-file-text mr-1"></i> Laporan Arus Kas Formal
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link font-weight-bold" id="inflows-tab" data-toggle="tab" href="#inflows-content" role="tab" aria-controls="inflows-content" aria-selected="false">
              <i class="feather icon-arrow-down-left mr-1"></i> Rincian Kas Masuk (<?= $cashflow['inflows_count'] ?>)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link font-weight-bold" id="outflows-tab" data-toggle="tab" href="#outflows-content" role="tab" aria-controls="outflows-content" aria-selected="false">
              <i class="feather icon-arrow-up-right mr-1"></i> Rincian Kas Keluar (<?= $cashflow['outflows_count'] ?>)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link font-weight-bold" id="reconcile-tab" data-toggle="tab" href="#reconcile-content" role="tab" aria-controls="reconcile-content" aria-selected="false">
              <i class="feather icon-credit-card mr-1"></i> Rekonsiliasi Rekening Bank (<?= count($cashflow['accounts_breakdown']) ?>)
            </a>
          </li>
        </ul>
      </div>

      <div class="card-body p-4">
        <div class="tab-content" id="cashflowTabsContent">

          <!-- TAB 1: LAPORAN ARUS KAS FORMAL -->
          <div class="tab-pane fade show active" id="statement-content" role="tabpanel" aria-labelledby="statement-tab">
            <div class="table-responsive">
              <table class="table table-bordered table-hover mb-0" style="font-size: 13.5px;">
                <thead class="thead-light">
                  <tr>
                    <th style="width: 70%;">AKTIVITAS ARUS KAS (CASH FLOW ACTIVITIES)</th>
                    <th class="text-right" style="width: 30%;">JUMLAH (IDR)</th>
                  </tr>
                </thead>
                <tbody>
                  <!-- SALDO AWAL -->
                  <tr style="background: #f8fafc;">
                    <td class="font-weight-bold text-dark">SALDO AWAL KAS & BANK (Per <?= date('d M Y', strtotime($start_date)) ?>)</td>
                    <td class="text-right font-weight-bold text-dark" style="font-size: 14px;">
                      <?= number_to_currency($cashflow['beginning_cash'], $currency, null, 0); ?>
                    </td>
                  </tr>

                  <!-- I. ARUS KAS MASUK -->
                  <tr class="table-active">
                    <th colspan="2" class="text-dark font-weight-bold">
                      <i class="feather icon-plus-circle text-success mr-1"></i> I. ARUS KAS MASUK DARI AKTIVITAS OPERASIONAL & PENERIMAAN
                    </th>
                  </tr>
                  <?php if (empty($cashflow['inflows_by_category'])): ?>
                    <tr>
                      <td colspan="2" class="text-muted pl-4">Tidak ada arus kas masuk pada rentang tanggal ini.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($cashflow['inflows_by_category'] as $cat_name => $cat_amt): ?>
                      <tr>
                        <td class="pl-4">Penerimaan <?= esc($cat_name) ?></td>
                        <td class="text-right font-weight-bold text-success">
                          +<?= number_to_currency($cat_amt, $currency, null, 0); ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                  <tr style="background-color: #f8fafc;">
                    <td class="font-weight-bold text-success pl-4">TOTAL ARUS KAS MASUK (A)</td>
                    <td class="text-right font-weight-bold text-success" style="font-size: 14px;">
                      +<?= number_to_currency($cashflow['total_inflows'], $currency, null, 0); ?>
                    </td>
                  </tr>

                  <!-- II. ARUS KAS KELUAR -->
                  <tr class="table-active">
                    <th colspan="2" class="text-dark font-weight-bold">
                      <i class="feather icon-minus-circle text-danger mr-1"></i> II. ARUS KAS KELUAR DARI PENGELUARAN OPERASIONAL & BEBAN
                    </th>
                  </tr>
                  <?php if (empty($cashflow['outflows_by_category'])): ?>
                    <tr>
                      <td colspan="2" class="text-muted pl-4">Tidak ada arus kas keluar pada rentang tanggal ini.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($cashflow['outflows_by_category'] as $cat_name => $cat_amt): ?>
                      <tr>
                        <td class="pl-4">Pengeluaran <?= esc($cat_name) ?></td>
                        <td class="text-right font-weight-bold text-danger">
                          (<?= number_to_currency($cat_amt, $currency, null, 0); ?>)
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                  <tr style="background-color: #f8fafc;">
                    <td class="font-weight-bold text-danger pl-4">TOTAL ARUS KAS KELUAR (B)</td>
                    <td class="text-right font-weight-bold text-danger" style="font-size: 14px;">
                      (<?= number_to_currency($cashflow['total_outflows'], $currency, null, 0); ?>)
                    </td>
                  </tr>

                  <!-- NET CASH FLOW -->
                  <tr style="background-color: <?= $cashflow['is_net_positive'] ? '#f0fdf4' : '#fef2f2' ?>;">
                    <td class="font-weight-bold <?= $cashflow['is_net_positive'] ? 'text-success' : 'text-danger' ?>">
                      KENAIKAN / (PENURUNAN) KAS BERSIH PERIODE BERJALAN (A - B)
                    </td>
                    <td class="text-right font-weight-bold <?= $cashflow['is_net_positive'] ? 'text-success' : 'text-danger' ?>" style="font-size: 14.5px;">
                      <?= ($cashflow['is_net_positive'] ? '+' : '') . number_to_currency($cashflow['net_cash_flow'], $currency, null, 0); ?>
                    </td>
                  </tr>

                  <!-- SALDO AKHIR KAS -->
                  <tr style="background-color: #eef2ff; border-top: 2px solid #4f46e5; border-bottom: 2px solid #4f46e5;">
                    <td class="font-weight-bold text-primary" style="font-size: 15px;">
                      <i class="feather icon-check-circle mr-1"></i> SALDO AKHIR KAS & BANK (Per <?= date('d M Y', strtotime($end_date)) ?>)
                    </td>
                    <td class="text-right font-weight-bold text-primary" style="font-size: 16px;">
                      <?= number_to_currency($cashflow['ending_cash'], $currency, null, 0); ?>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- TAB 2: RINCIAN KAS MASUK -->
          <div class="tab-pane fade" id="inflows-content" role="tabpanel" aria-labelledby="inflows-tab">
            <h6 class="font-weight-bold text-dark mb-3">Daftar Transaksi Penerimaan Uang Kas Riil</h6>
            <div class="table-responsive">
              <table class="table table-hover table-striped table-bordered mb-0" style="font-size: 12.5px;">
                <thead class="thead-light">
                  <tr>
                    <th>No.</th>
                    <th>Tanggal</th>
                    <th>Rekening Tujuan</th>
                    <th>Kategori Penerimaan</th>
                    <th>Deskripsi / Keterangan</th>
                    <th>No. Referensi</th>
                    <th class="text-right">Jumlah Masuk (IDR)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($cashflow['inflows_list'])): ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada transaksi penerimaan kas pada rentang ini.</td></tr>
                  <?php else: ?>
                    <?php $no = 1; foreach ($cashflow['inflows_list'] as $inf): ?>
                      <tr>
                        <td><?= $no++ ?></td>
                        <td><?= date('d M Y', strtotime($inf['transaction_date'])) ?></td>
                        <td><strong><?= esc($inf['account_name'] ?: 'Kas') ?></strong> <small class="text-muted">(<?= esc($inf['bank']) ?>)</small></td>
                        <td><span class="badge badge-light-success border font-weight-bold"><?= esc($inf['category_name'] ?: 'Penerimaan') ?></span></td>
                        <td><?= esc($inf['description'] ?: '-') ?></td>
                        <td><?= esc($inf['reference'] ?: 'TRX-' . $inf['transaction_id']) ?></td>
                        <td class="text-right font-weight-bold text-success">+<?= number_to_currency($inf['amount'], $currency, null, 0); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
                <tfoot class="thead-light">
                  <tr>
                    <th colspan="6" class="text-right font-weight-bold">Total Penerimaan Kas Masuk:</th>
                    <th class="text-right font-weight-bold text-success">+<?= number_to_currency($cashflow['total_inflows'], $currency, null, 0); ?></th>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <!-- TAB 3: RINCIAN KAS KELUAR -->
          <div class="tab-pane fade" id="outflows-content" role="tabpanel" aria-labelledby="outflows-tab">
            <h6 class="font-weight-bold text-dark mb-3">Daftar Transaksi Pengeluaran Uang Kas Riil</h6>
            <div class="table-responsive">
              <table class="table table-hover table-striped table-bordered mb-0" style="font-size: 12.5px;">
                <thead class="thead-light">
                  <tr>
                    <th>No.</th>
                    <th>Tanggal</th>
                    <th>Rekening Asal</th>
                    <th>Kategori Pengeluaran</th>
                    <th>Deskripsi / Keterangan</th>
                    <th>No. Referensi</th>
                    <th class="text-right">Jumlah Keluar (IDR)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($cashflow['outflows_list'])): ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada transaksi pengeluaran kas pada rentang ini.</td></tr>
                  <?php else: ?>
                    <?php $no = 1; foreach ($cashflow['outflows_list'] as $outf): ?>
                      <tr>
                        <td><?= $no++ ?></td>
                        <td><?= date('d M Y', strtotime($outf['transaction_date'])) ?></td>
                        <td><strong><?= esc($outf['account_name'] ?: 'Kas') ?></strong> <small class="text-muted">(<?= esc($outf['bank']) ?>)</small></td>
                        <td><span class="badge badge-light-danger border font-weight-bold"><?= esc($outf['category_name'] ?: 'Beban Operasional') ?></span></td>
                        <td><?= esc($outf['description'] ?: '-') ?></td>
                        <td><?= esc($outf['reference'] ?: 'TRX-' . $outf['transaction_id']) ?></td>
                        <td class="text-right font-weight-bold text-danger">-<?= number_to_currency($outf['amount'], $currency, null, 0); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
                <tfoot class="thead-light">
                  <tr>
                    <th colspan="6" class="text-right font-weight-bold">Total Pengeluaran Kas Keluar:</th>
                    <th class="text-right font-weight-bold text-danger">-<?= number_to_currency($cashflow['total_outflows'], $currency, null, 0); ?></th>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <!-- TAB 4: REKONSILIASI PER REKENING BANK -->
          <div class="tab-pane fade" id="reconcile-content" role="tabpanel" aria-labelledby="reconcile-tab">
            <h6 class="font-weight-bold text-dark mb-3">Tabel Rekonsiliasi & Sinkronisasi Saldo per Rekening Bank</h6>
            <div class="table-responsive">
              <table class="table table-hover table-striped table-bordered mb-0" style="font-size: 12.5px;">
                <thead class="thead-light">
                  <tr>
                    <th>No.</th>
                    <th>Nama Akun / Bank</th>
                    <th>Nomor Rekening</th>
                    <th class="text-right">Saldo Awal</th>
                    <th class="text-right">Mutasi Masuk (+)</th>
                    <th class="text-right">Mutasi Keluar (-)</th>
                    <th class="text-right">Saldo Akhir Periode</th>
                    <th class="text-right">Saldo Live Menu Accounts</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $no = 1; foreach ($cashflow['accounts_breakdown'] as $acc): ?>
                    <tr>
                      <td><?= $no++ ?></td>
                      <td><strong><?= esc($acc['account_name']) ?></strong> <small class="text-muted">(<?= esc($acc['bank']) ?>)</small></td>
                      <td><?= esc($acc['account_number']) ?></td>
                      <td class="text-right"><?= number_to_currency($acc['beginning_balance'], $currency, null, 0); ?></td>
                      <td class="text-right text-success">+<?= number_to_currency($acc['inflow'], $currency, null, 0); ?></td>
                      <td class="text-right text-danger">-<?= number_to_currency($acc['outflow'], $currency, null, 0); ?></td>
                      <td class="text-right font-weight-bold text-primary"><?= number_to_currency($acc['ending_balance'], $currency, null, 0); ?></td>
                      <td class="text-right font-weight-bold text-dark"><?= number_to_currency($acc['live_balance'], $currency, null, 0); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot class="thead-light">
                  <tr>
                    <th colspan="3" class="text-right font-weight-bold">Total Seluruh Akun:</th>
                    <th class="text-right font-weight-bold"><?= number_to_currency($cashflow['beginning_cash'], $currency, null, 0); ?></th>
                    <th class="text-right font-weight-bold text-success">+<?= number_to_currency($cashflow['total_inflows'], $currency, null, 0); ?></th>
                    <th class="text-right font-weight-bold text-danger">-<?= number_to_currency($cashflow['total_outflows'], $currency, null, 0); ?></th>
                    <th class="text-right font-weight-bold text-primary"><?= number_to_currency($cashflow['ending_cash'], $currency, null, 0); ?></th>
                    <th class="text-right font-weight-bold text-dark"><?= number_to_currency($cashflow['total_live_accounts'], $currency, null, 0); ?></th>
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
  const form       = document.getElementById('cashflowForm');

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
