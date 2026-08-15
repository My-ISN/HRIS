<?php
/**
 * View: Balance Sheet (Neraca Keuangan)
 */
?>

<div class="row">
  <div class="col-12">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <div>
        <h4 class="mb-1 text-dark font-weight-bold">
          <i class="feather icon-briefcase mr-2 text-primary"></i>Balance Sheet (Neraca Keuangan)
        </h4>
        <p class="text-muted mb-0" style="font-size: 13px;">
          Snapshot posisi keuangan per tanggal tertentu. Memvalidasi bahwa <strong>Total Aset = Total Kewajiban + Total Ekuitas</strong>.
        </p>
      </div>
      <div class="mt-2 mt-md-0">
        <a href="<?= site_url('erp/balance-sheet/print?as_of_date=' . $as_of_date) ?>" target="_blank" class="btn btn-outline-secondary btn-sm shadow-none" style="border-radius: 8px;">
          <i class="feather icon-printer mr-1"></i> Cetak / Print Neraca
        </a>
      </div>
    </div>

    <!-- FILTER BAR (SINGLE SNAPSHOT DATE) -->
    <div class="card border shadow-none mb-3" style="border-radius: 12px; border-color: #e2e8f0 !important; background: #ffffff;">
      <div class="card-body p-3">
        <form method="GET" action="<?= site_url('erp/balance-sheet') ?>" id="snapshotForm">
          <div class="row align-items-center">
            <div class="col-md-4 col-sm-6 mb-2 mb-md-0">
              <label class="form-label font-weight-bold text-muted" style="font-size: 11px; text-transform: uppercase;">Posisi Per Tanggal (As of Date)</label>
              <div class="input-group input-group-sm">
                <div class="input-group-prepend">
                  <span class="input-group-text bg-light border-right-0"><i class="feather icon-calendar"></i></span>
                </div>
                <input type="date" class="form-control" name="as_of_date" id="as_of_date" value="<?= esc($as_of_date) ?>" required>
              </div>
            </div>

            <div class="col-md-8 col-12 d-flex flex-wrap align-items-end justify-content-md-end" style="gap: 6px; padding-top: 18px;">
              <button type="button" class="btn btn-sm btn-outline-light text-dark border quick-snap-btn" data-date="today">Hari Ini</button>
              <button type="button" class="btn btn-sm btn-outline-light text-dark border quick-snap-btn" data-date="end_this_month">Akhir Bulan Ini</button>
              <button type="button" class="btn btn-sm btn-outline-light text-dark border quick-snap-btn" data-date="end_last_month">Akhir Bulan Lalu</button>
              <button type="button" class="btn btn-sm btn-outline-light text-dark border quick-snap-btn" data-date="end_last_year">Akhir Tahun Lalu</button>
              <button type="submit" class="btn btn-sm btn-primary px-3 shadow-none" style="border-radius: 6px;">
                <i class="feather icon-filter mr-1"></i> Tampilkan Posisi
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- BALANCE VALIDATION BANNER -->
    <div class="alert <?= $sheet['is_balanced'] ? 'alert-success' : 'alert-danger' ?> d-flex align-items-center justify-content-between mb-3 shadow-none" style="border-radius: 10px; border: 1px solid <?= $sheet['is_balanced'] ? '#bbf7d0' : '#fecaca' ?>; background: <?= $sheet['is_balanced'] ? '#f0fdf4' : '#fef2f2' ?>;">
      <div class="d-flex align-items-center">
        <div style="width: 34px; height: 34px; border-radius: 50%; background: <?= $sheet['is_balanced'] ? '#dcfce7' : '#fee2e2' ?>; display: flex; align-items: center; justify-content: center; color: <?= $sheet['is_balanced'] ? '#16a34a' : '#dc2626' ?>; font-size: 16px; margin-right: 12px;">
          <i class="feather <?= $sheet['is_balanced'] ? 'icon-check-circle' : 'icon-alert-triangle' ?>"></i>
        </div>
        <div>
          <strong style="color: <?= $sheet['is_balanced'] ? '#15803d' : '#991b1b' ?>; font-size: 13.5px;">
            <?= $sheet['is_balanced'] ? 'STATUS: SEIMBANG (BALANCED)' : 'STATUS: TIDAK SEIMBANG' ?>
          </strong>
          <div class="text-muted" style="font-size: 12px;">
            Persamaan Akuntansi: <strong>Aset (<?= number_to_currency($sheet['total_assets'], $currency, null, 0); ?>)</strong> = <strong>Kewajiban (<?= number_to_currency($sheet['total_liabilities'], $currency, null, 0); ?>)</strong> + <strong>Ekuitas (<?= number_to_currency($sheet['total_equity'], $currency, null, 0); ?>)</strong>
          </div>
        </div>
      </div>
      <div class="text-right">
        <span class="badge <?= $sheet['is_balanced'] ? 'badge-success' : 'badge-danger' ?> px-2 py-1" style="font-size: 11.5px;">
          Selisih: <?= number_to_currency($sheet['difference'], $currency, null, 0); ?>
        </span>
      </div>
    </div>

    <!-- 3 EXECUTIVE SUMMARY METRIC CARDS -->
    <div class="row mb-3">
      <!-- 1. Total Aset -->
      <div class="col-md-4 col-sm-12 mb-3">
        <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
                  TOTAL ASET (ASSETS)
                </div>
                <h4 class="mb-0 font-weight-bold text-primary" style="font-size: 1.3rem;">
                  <?= number_to_currency($sheet['total_assets'], $currency, null, 0); ?>
                </h4>
                <small class="text-muted" style="font-size: 11px;">
                  Kas: <?= number_to_currency($sheet['total_cash_bank'], $currency, null, 0); ?> | Piutang: <?= number_to_currency($sheet['total_receivables'], $currency, null, 0); ?>
                </small>
              </div>
              <div style="width: 40px; height: 40px; border-radius: 8px; background: #eef2ff; border: 1px solid #e0e7ff; display: flex; align-items: center; justify-content: center; color: #4f46e5; font-size: 18px;">
                <i class="feather icon-layers"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Total Kewajiban -->
      <div class="col-md-4 col-sm-12 mb-3">
        <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
                  TOTAL KEWAJIBAN (LIABILITIES)
                </div>
                <h4 class="mb-0 font-weight-bold text-danger" style="font-size: 1.3rem;">
                  <?= number_to_currency($sheet['total_liabilities'], $currency, null, 0); ?>
                </h4>
                <small class="text-muted" style="font-size: 11px;">
                  <?= count($sheet['unpaid_debts_list']) ?> Hutang Usaha & Payables
                </small>
              </div>
              <div style="width: 40px; height: 40px; border-radius: 8px; background: #fff1f2; border: 1px solid #ffe4e6; display: flex; align-items: center; justify-content: center; color: #f43f5e; font-size: 18px;">
                <i class="feather icon-credit-card"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 3. Total Ekuitas -->
      <div class="col-md-4 col-sm-12 mb-3">
        <div class="card border shadow-none h-100 mb-0" style="border-radius: 10px; border-color: #e2e8f0 !important; background: #ffffff;">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted font-weight-bold mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">
                  TOTAL EKUITAS (EQUITY)
                </div>
                <h4 class="mb-0 font-weight-bold text-success" style="font-size: 1.3rem;">
                  <?= number_to_currency($sheet['total_equity'], $currency, null, 0); ?>
                </h4>
                <small class="text-muted" style="font-size: 11px;">
                  Laba Ditahan: <?= number_to_currency($sheet['retained_earnings'], $currency, null, 0); ?>
                </small>
              </div>
              <div style="width: 40px; height: 40px; border-radius: 8px; background: #ecfdf5; border: 1px solid #d1fae5; display: flex; align-items: center; justify-content: center; color: #10b981; font-size: 18px;">
                <i class="feather icon-pie-chart"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TABS CONTAINER -->
    <div class="card border shadow-sm" style="border-radius: 12px; background: #ffffff;">
      <div class="card-header border-bottom bg-transparent p-0">
        <ul class="nav nav-tabs card-header-tabs m-0 px-3 pt-2" id="neracaTabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link active font-weight-bold" id="neraca-tab" data-toggle="tab" href="#neraca-content" role="tab" aria-controls="neraca-content" aria-selected="true">
              <i class="feather icon-file-text mr-1"></i> Format Neraca Standar (T-Account)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link font-weight-bold" id="kas-tab" data-toggle="tab" href="#kas-content" role="tab" aria-controls="kas-content" aria-selected="false">
              <i class="feather icon-credit-card mr-1"></i> Akun Kas & Bank (<?= count($sheet['accounts_list']) ?>)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link font-weight-bold" id="piutang-tab" data-toggle="tab" href="#piutang-content" role="tab" aria-controls="piutang-content" aria-selected="false">
              <i class="feather icon-arrow-down-right mr-1"></i> Piutang Klien (<?= count($sheet['invoices_unpaid']) ?>)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link font-weight-bold" id="hutang-tab" data-toggle="tab" href="#hutang-content" role="tab" aria-controls="hutang-content" aria-selected="false">
              <i class="feather icon-arrow-up-left mr-1"></i> Kewajiban / Hutang (<?= count($sheet['unpaid_debts_list']) ?>)
            </a>
          </li>
        </ul>
      </div>

      <div class="card-body p-4">
        <div class="tab-content" id="neracaTabsContent">

          <!-- TAB 1: NERACA DUA SISI (T-FORMAT) -->
          <div class="tab-pane fade show active" id="neraca-content" role="tabpanel" aria-labelledby="neraca-tab">
            <div class="row">
              
              <!-- SISI KIRI: ASET -->
              <div class="col-lg-6 mb-4 mb-lg-0">
                <div class="border rounded p-3 h-100" style="background: #fafafa; border-color: #e2e8f0 !important;">
                  <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h5 class="mb-0 text-primary font-weight-bold">
                      <i class="feather icon-plus-circle mr-1"></i> ASET (AKTIVA)
                    </h5>
                    <span class="badge badge-primary px-2 py-1">Aktiva Lancar</span>
                  </div>

                  <table class="table table-sm table-borderless mb-0" style="font-size: 13px;">
                    <tbody>
                      <!-- 1. KAS & BANK -->
                      <tr class="font-weight-bold text-dark border-bottom">
                        <td>1. Kas & Setara Kas</td>
                        <td class="text-right"><?= number_to_currency($sheet['total_cash_bank'], $currency, null, 0); ?></td>
                      </tr>
                      <?php foreach ($sheet['accounts_list'] as $acc): ?>
                        <tr>
                          <td class="pl-3 text-muted">
                            <i class="feather icon-corner-down-right mr-1"></i> <?= esc($acc['account_name']) ?> <small>(<?= esc($acc['bank'] ?: $acc['account_number']) ?>)</small>
                          </td>
                          <td class="text-right text-dark"><?= number_to_currency($acc['account_balance'], $currency, null, 0); ?></td>
                        </tr>
                      <?php endforeach; ?>

                      <!-- 2. PIUTANG USAHA -->
                      <tr class="font-weight-bold text-dark border-bottom mt-3">
                        <td class="pt-3">2. Piutang Usaha & Tagihan Klien</td>
                        <td class="text-right pt-3"><?= number_to_currency($sheet['total_receivables'], $currency, null, 0); ?></td>
                      </tr>
                      <tr>
                        <td class="pl-3 text-muted">
                          <i class="feather icon-corner-down-right mr-1"></i> Invoices Belum Lunas (<?= count($sheet['invoices_unpaid']) ?> Tagihan)
                        </td>
                        <td class="text-right text-dark"><?= number_to_currency($sheet['total_invoices_unpaid'], $currency, null, 0); ?></td>
                      </tr>
                      <?php if ($sheet['total_other_receivables'] > 0): ?>
                      <tr>
                        <td class="pl-3 text-muted">
                          <i class="feather icon-corner-down-right mr-1"></i> Piutang Sewa & Lainnya
                        </td>
                        <td class="text-right text-dark"><?= number_to_currency($sheet['total_other_receivables'], $currency, null, 0); ?></td>
                      </tr>
                      <?php endif; ?>
                    </tbody>
                  </table>

                  <!-- TOTAL ASET -->
                  <div class="mt-4 p-3 rounded d-flex justify-content-between align-items-center" style="background: #eef2ff; border: 1.5px solid #c7d2fe;">
                    <strong class="text-primary font-weight-bold" style="font-size: 14px;">TOTAL ASET</strong>
                    <strong class="text-primary font-weight-bold" style="font-size: 16px;"><?= number_to_currency($sheet['total_assets'], $currency, null, 0); ?></strong>
                  </div>
                </div>
              </div>

              <!-- SISI KANAN: KEWAJIBAN & EKUITAS -->
              <div class="col-lg-6">
                <div class="border rounded p-3 h-100" style="background: #fafafa; border-color: #e2e8f0 !important;">
                  <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h5 class="mb-0 text-danger font-weight-bold">
                      <i class="feather icon-shield mr-1"></i> KEWAJIBAN & EKUITAS (PASIVA)
                    </h5>
                    <span class="badge badge-danger px-2 py-1">Kewajiban & Modal</span>
                  </div>

                  <table class="table table-sm table-borderless mb-0" style="font-size: 13px;">
                    <tbody>
                      <!-- 1. KEWAJIBAN -->
                      <tr class="font-weight-bold text-dark border-bottom">
                        <td>1. Kewajiban Jangka Pendek (Hutang Usaha)</td>
                        <td class="text-right text-danger"><?= number_to_currency($sheet['total_liabilities'], $currency, null, 0); ?></td>
                      </tr>
                      <?php if (empty($sheet['unpaid_debts_list'])): ?>
                        <tr>
                          <td class="pl-3 text-muted"><em>Tidak ada kewajiban / hutang aktif.</em></td>
                          <td class="text-right text-dark">IDR 0</td>
                        </tr>
                      <?php else: ?>
                        <?php foreach ($sheet['unpaid_debts_list'] as $hb): ?>
                          <tr>
                            <td class="pl-3 text-muted">
                              <i class="feather icon-corner-down-right mr-1"></i> <?= esc($hb['judul_hutang']) ?>
                            </td>
                            <td class="text-right text-danger"><?= number_to_currency($hb['sisa_hutang'], $currency, null, 0); ?></td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>

                      <!-- 2. EKUITAS -->
                      <tr class="font-weight-bold text-dark border-bottom mt-3">
                        <td class="pt-3">2. Ekuitas & Modal Pemilik</td>
                        <td class="text-right pt-3 text-success"><?= number_to_currency($sheet['total_equity'], $currency, null, 0); ?></td>
                      </tr>
                      <tr>
                        <td class="pl-3 text-muted">
                          <i class="feather icon-corner-down-right mr-1"></i> Laba Ditahan Kumulatif (Retained Earnings)
                        </td>
                        <td class="text-right text-dark"><?= number_to_currency($sheet['retained_earnings'], $currency, null, 0); ?></td>
                      </tr>
                      <tr>
                        <td class="pl-3 text-muted">
                          <i class="feather icon-corner-down-right mr-1"></i> Modal Usaha / Ekuitas Modal
                        </td>
                        <td class="text-right text-dark"><?= number_to_currency($sheet['owner_capital'], $currency, null, 0); ?></td>
                      </tr>
                    </tbody>
                  </table>

                  <!-- TOTAL KEWAJIBAN & EKUITAS -->
                  <div class="mt-4 p-3 rounded d-flex justify-content-between align-items-center" style="background: #f0fdf4; border: 1.5px solid #bbf7d0;">
                    <strong class="text-success font-weight-bold" style="font-size: 14px;">TOTAL KEWAJIBAN & EKUITAS</strong>
                    <strong class="text-success font-weight-bold" style="font-size: 16px;"><?= number_to_currency($sheet['total_liabilities_equity'], $currency, null, 0); ?></strong>
                  </div>
                </div>
              </div>

            </div>
          </div>

          <!-- TAB 2: RINCIAN KAS & BANK -->
          <div class="tab-pane fade" id="kas-content" role="tabpanel" aria-labelledby="kas-tab">
            <h6 class="font-weight-bold text-dark mb-3">Daftar Akun Kas & Rekening Bank</h6>
            <div class="table-responsive">
              <table class="table table-hover table-striped table-bordered mb-0" style="font-size: 12.5px;">
                <thead class="thead-light">
                  <tr>
                    <th>No.</th>
                    <th>Nama Akun</th>
                    <th>Bank / Tipe</th>
                    <th>Nomor Rekening</th>
                    <th>Cabang</th>
                    <th class="text-right">Saldo Kas (IDR)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $no = 1; foreach ($sheet['accounts_list'] as $acc): ?>
                    <tr>
                      <td><?= $no++ ?></td>
                      <td><strong><?= esc($acc['account_name']) ?></strong></td>
                      <td><?= esc($acc['bank'] ?: 'Kas Tunai') ?></td>
                      <td><?= esc($acc['account_number'] ?: $acc['nomor_rekening'] ?: '-') ?></td>
                      <td><?= esc($acc['bank_branch'] ?: '-') ?></td>
                      <td class="text-right font-weight-bold text-primary"><?= number_to_currency($acc['account_balance'], $currency, null, 0); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot class="thead-light">
                  <tr>
                    <th colspan="5" class="text-right font-weight-bold">Total Saldo Kas & Bank:</th>
                    <th class="text-right font-weight-bold text-primary"><?= number_to_currency($sheet['total_cash_bank'], $currency, null, 0); ?></th>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <!-- TAB 3: RINCIAN PIUTANG KLIEN -->
          <div class="tab-pane fade" id="piutang-content" role="tabpanel" aria-labelledby="piutang-tab">
            <h6 class="font-weight-bold text-dark mb-3">Daftar Invoices Belum Lunas (Piutang Klien)</h6>
            <div class="table-responsive">
              <table class="table table-hover table-striped table-bordered mb-0" style="font-size: 12.5px;">
                <thead class="thead-light">
                  <tr>
                    <th>No.</th>
                    <th>No. Invoice</th>
                    <th>Tanggal Invoice</th>
                    <th>Jatuh Tempo</th>
                    <th>Klien / Pelanggan</th>
                    <th>Status</th>
                    <th class="text-right">Nilai Piutang (IDR)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($sheet['invoices_unpaid'])): ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada piutang invoice yang belum terbayar.</td></tr>
                  <?php else: ?>
                    <?php $no = 1; foreach ($sheet['invoices_unpaid'] as $inv): ?>
                      <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= esc($inv['invoice_number']) ?></strong></td>
                        <td><?= date('d M Y', strtotime($inv['invoice_date'])) ?></td>
                        <td><?= date('d M Y', strtotime($inv['invoice_due_date'])) ?></td>
                        <td><?= esc($inv['company_name'] ?: ($inv['first_name'] . ' ' . $inv['last_name'])) ?></td>
                        <td><span class="badge badge-light-danger">Belum Lunas</span></td>
                        <td class="text-right font-weight-bold text-danger"><?= number_to_currency($inv['grand_total'], $currency, null, 0); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
                <tfoot class="thead-light">
                  <tr>
                    <th colspan="6" class="text-right font-weight-bold">Total Piutang Invoices:</th>
                    <th class="text-right font-weight-bold text-danger"><?= number_to_currency($sheet['total_invoices_unpaid'], $currency, null, 0); ?></th>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <!-- TAB 4: RINCIAN HUTANG -->
          <div class="tab-pane fade" id="hutang-content" role="tabpanel" aria-labelledby="hutang-tab">
            <h6 class="font-weight-bold text-dark mb-3">Daftar Hutang Usaha & Kewajiban Perusahaan</h6>
            <div class="table-responsive">
              <table class="table table-hover table-striped table-bordered mb-0" style="font-size: 12.5px;">
                <thead class="thead-light">
                  <tr>
                    <th>No.</th>
                    <th>Judul Hutang / Vendor</th>
                    <th>Tanggal Hutang</th>
                    <th>Keterangan</th>
                    <th class="text-right">Total Hutang</th>
                    <th class="text-right">Telah Dibayar</th>
                    <th class="text-right">Sisa Kewajiban (IDR)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($sheet['unpaid_debts_list'])): ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada kewajiban / hutang aktif.</td></tr>
                  <?php else: ?>
                    <?php $no = 1; foreach ($sheet['unpaid_debts_list'] as $hb): ?>
                      <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= esc($hb['judul_hutang']) ?></strong></td>
                        <td><?= date('d M Y', strtotime($hb['tanggal_hutang'])) ?></td>
                        <td><?= esc($hb['keterangan'] ?: '-') ?></td>
                        <td class="text-right"><?= number_to_currency($hb['jumlah_hutang'] + $hb['total_tambah'], $currency, null, 0); ?></td>
                        <td class="text-right text-success"><?= number_to_currency($hb['total_bayar'], $currency, null, 0); ?></td>
                        <td class="text-right font-weight-bold text-danger"><?= number_to_currency($hb['sisa_hutang'], $currency, null, 0); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
                <tfoot class="thead-light">
                  <tr>
                    <th colspan="6" class="text-right font-weight-bold">Total Kewajiban (Hutang):</th>
                    <th class="text-right font-weight-bold text-danger"><?= number_to_currency($sheet['total_liabilities'], $currency, null, 0); ?></th>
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
  const asOfInput = document.getElementById('as_of_date');
  const form      = document.getElementById('snapshotForm');

  document.querySelectorAll('.quick-snap-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const mode  = this.dataset.date;
      const today = new Date();
      let target;

      if (mode === 'today') {
        target = formatDate(today);
      } else if (mode === 'end_this_month') {
        target = formatDate(new Date(today.getFullYear(), today.getMonth() + 1, 0));
      } else if (mode === 'end_last_month') {
        target = formatDate(new Date(today.getFullYear(), today.getMonth(), 0));
      } else if (mode === 'end_last_year') {
        target = formatDate(new Date(today.getFullYear() - 1, 11, 31));
      }

      if (target) {
        asOfInput.value = target;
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
