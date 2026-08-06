<?php
/**
 * VIEW: erp/debt/tab_hutang.php
 * Variabel: $rental, $debt, $installments
 */

$rentalId = $rental['rental_id'];
$debtId   = $debt['debt_id'] ?? null;

$totalAmount  = (float)($debt['total_amount'] ?? 0);
$paidAmount   = (float)($debt['paid_amount']  ?? 0);
$sisaAmount   = $totalAmount - $paidAmount;
$totalCicilan = count($installments);
$lunasCicilan = count(array_filter($installments, fn($i) => $i['status'] === 'lunas'));
$pctLunas     = $totalCicilan > 0 ? round(($lunasCicilan / $totalCicilan) * 100) : 0;

$reasonLabels = [
    'kabur'         => 'Kabur / Tidak Bisa Dihubungi',
    'tidak_bayar'   => 'Tidak Bayar Tagihan',
    'laptop_dijual' => 'Laptop Dijual',
    'lainnya'       => 'Lainnya',
];
$statusDebt = [
    'aktif' => ['label' => 'Cicilan Berjalan', 'class' => 'badge-warning'],
    'lunas' => ['label' => 'Lunas',             'class' => 'badge-success'],
    'macet' => ['label' => 'Macet',             'class' => 'badge-danger'],
];
?>
<style>
.debt-summary-card{background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:16px 20px;margin-bottom:16px}
.debt-summary-card.lunas{background:#d4edda;border-color:#28a745}
.debt-stat-row{display:flex;gap:16px;flex-wrap:wrap;margin-bottom:12px}
.debt-stat-item{flex:1;min-width:110px}
.debt-stat-label{font-size:11px;color:#6c757d;text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px}
.debt-stat-value{font-size:18px;font-weight:700;color:#343a40}
.debt-stat-value.red{color:#dc3545}
.debt-stat-value.green{color:#28a745}
.debt-progress-bar{height:8px;background:#e9ecef;border-radius:4px;overflow:hidden;margin-bottom:4px}
.debt-progress-fill{height:100%;background:linear-gradient(90deg,#28a745,#20c997);border-radius:4px;transition:width .5s}
.debt-progress-text{font-size:11px;color:#6c757d}
/* Tabel cicilan */
.cicilan-table{width:100%;border-collapse:collapse;margin-top:12px}
.cicilan-table th{font-size:11px;font-weight:600;color:#6c757d;text-transform:uppercase;letter-spacing:.04em;padding:8px 10px;border-bottom:2px solid #dee2e6;text-align:left;white-space:nowrap}
.cicilan-table td{padding:10px 10px;border-bottom:1px solid #f0f0f0;vertical-align:middle;font-size:13px}
.cicilan-table tr:last-child td{border-bottom:none}
.cicilan-table tr:hover td{background:#f8f9fa}
/* Badge status */
.badge-cicilan{display:inline-block;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:600;white-space:nowrap}
.badge-belum{background:#e9ecef;color:#495057}
.badge-lunas{background:#d4edda;color:#155724}
.badge-sebagian{background:#cce5ff;color:#004085}
.badge-terlambat{background:#f8d7da;color:#721c24}
.badge-hari-ini{background:#fff3cd;color:#856404}
/* Progress mini untuk bayar sebagian */
.mini-prog-wrap{margin-top:4px}
.mini-prog-bar{height:4px;background:#dee2e6;border-radius:2px;overflow:hidden}
.mini-prog-fill{height:100%;background:#17a2b8;border-radius:2px}
.mini-prog-text{font-size:10px;color:#6c757d;margin-top:2px}
/* Btn aksi */
.btn-bayar-cicilan{padding:4px 12px;font-size:12px;border-radius:6px;border:1px solid #28a745;color:#28a745;background:transparent;cursor:pointer;transition:all .2s;white-space:nowrap}
.btn-bayar-cicilan:hover{background:#28a745;color:#fff}
.btn-proof-link{color:#007bff;font-size:11px;text-decoration:none}
.btn-proof-link:hover{text-decoration:underline}
.btn-edit-cicilan{padding:4px 8px;font-size:12px;border-radius:6px;border:1px solid #6c757d;color:#6c757d;background:transparent;cursor:pointer;transition:all .2s;margin-left:4px}
.btn-edit-cicilan:hover{background:#6c757d;color:#fff}
/* Input nominal bayar dengan tombol lunas */
.bayar-input-wrap{position:relative}
.bayar-quick-btns{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
.bayar-quick-btn{padding:3px 10px;font-size:11px;border-radius:4px;border:1px solid #dee2e6;background:#f8f9fa;cursor:pointer;transition:all .15s}
.bayar-quick-btn:hover{background:#e2e6ea;border-color:#adb5bd}
.bayar-quick-btn.full{border-color:#28a745;color:#28a745}
.bayar-quick-btn.full:hover{background:#28a745;color:#fff}
/* Empty state */
.debt-empty-state{text-align:center;padding:40px 20px}
.debt-empty-state i{font-size:48px;color:#dee2e6;display:block;margin-bottom:12px}
.debt-empty-state p{color:#6c757d;margin-bottom:16px}
/* Sisa info box */
.sisa-info-box{background:#e8f4fd;border:1px solid #bee5eb;border-radius:6px;padding:8px 12px;font-size:12px;color:#0c5460;margin-top:8px}
.sisa-info-box strong{color:#004085}
</style>

<div class="p-3" id="hutang-panel">

<?php if (!$debt): ?>
<!-- ═══ BELUM ADA HUTANG ═══ -->
<div class="debt-empty-state">
    <i class="feather icon-alert-circle"></i>
    <p>Belum ada data hutang untuk rental ini.</p>
    <p class="text-muted" style="font-size:12px;">Gunakan fitur ini jika penyewa kabur, tidak bayar, atau menjual laptop sewaan. Admin atur skema cicilan sesuai kemampuan penyewa.</p>
    <button class="btn btn-danger btn-sm" data-toggle="modal" data-target="#modalTambahHutang">
        <i class="feather icon-plus mr-1"></i> Tambah Data Hutang
    </button>
</div>

<?php else: ?>
<!-- ═══ ADA DATA HUTANG ═══ -->

<!-- Summary Card -->
<div class="debt-summary-card <?= $debt['status'] === 'lunas' ? 'lunas' : '' ?>">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:8px;margin-bottom:10px">
        <div>
            <span class="badge <?= $statusDebt[$debt['status']]['class'] ?? 'badge-secondary' ?> mr-2">
                <?= $statusDebt[$debt['status']]['label'] ?? $debt['status'] ?>
            </span>
            <small class="text-muted"><?= $reasonLabels[$debt['reason']] ?? $debt['reason'] ?></small>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="<?= site_url('erp/rentals/debt/surat/' . $rentalId) ?>" target="_blank" class="btn btn-warning btn-sm">
                <i class="feather icon-printer mr-1"></i> Print Surat Hutang
            </a>
            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalTambahCicilan">
                <i class="feather icon-plus mr-1"></i> Tambah Cicilan Manual
            </button>
            <?php if (!empty($_isComp) || ($_userType ?? '') === 'staff'): ?>
            <button class="btn btn-outline-danger btn-sm" id="btnHapusHutang" data-debt-id="<?= $debtId ?>">
                <i class="feather icon-trash-2 mr-1"></i> Hapus
            </button>
            <?php endif; ?>
        </div>

    </div>
    <div class="debt-stat-row">
        <div class="debt-stat-item">
            <div class="debt-stat-label">Total Hutang</div>
            <div class="debt-stat-value red">Rp <?= number_format($totalAmount, 0, ',', '.') ?></div>
        </div>
        <div class="debt-stat-item">
            <div class="debt-stat-label">Sudah Dibayar</div>
            <div class="debt-stat-value green">Rp <?= number_format($paidAmount, 0, ',', '.') ?></div>
        </div>
        <div class="debt-stat-item">
            <div class="debt-stat-label">Sisa Hutang</div>
            <div class="debt-stat-value">Rp <?= number_format(max(0, $sisaAmount), 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="debt-progress-bar"><div class="debt-progress-fill" style="width:<?= $pctLunas ?>%"></div></div>
    <div class="debt-progress-text"><?= $lunasCicilan ?> dari <?= $totalCicilan ?> cicilan lunas &nbsp;·&nbsp; <?= $pctLunas ?>%</div>
    <?php if (!empty($debt['keterangan'])): ?>
    <div style="font-size:12px;color:#6c757d;margin-top:8px;padding-top:8px;border-top:1px solid rgba(0,0,0,.08)">
        <i class="feather icon-info mr-1"></i><?= esc($debt['keterangan']) ?>
    </div>
    <?php endif; ?>
</div>

<!-- Tabel Cicilan -->
<div style="background:#fff;border:1px solid #dee2e6;border-radius:10px;overflow:hidden">
    <div style="padding:12px 16px;border-bottom:1px solid #dee2e6;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
        <strong style="font-size:14px">Jadwal Cicilan</strong>
        <small class="text-muted">
            <i class="feather icon-info" style="font-size:11px"></i>
            Bisa bayar sebagian — sisa otomatis jadi cicilan baru
        </small>
    </div>

    <?php if (empty($installments)): ?>
    <div style="text-align:center;padding:30px;color:#6c757d">Belum ada jadwal cicilan.</div>
    <?php else: ?>
    <div style="overflow-x:auto">
    <table class="cicilan-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Nominal</th>
                <th>Sudah Bayar</th>
                <th>Sisa</th>
                <th>Jatuh Tempo</th>
                <th>Status</th>
                <th>Tgl Bayar</th>
                <th>Bukti</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($installments as $inst):
            $isToday   = ($inst['due_date'] === date('Y-m-d'));
            $isPast    = ($inst['due_date'] < date('Y-m-d'));
            $isLunas   = ($inst['status'] === 'lunas');
            $isSebagian = ($inst['status'] === 'sebagian');

            // Kolom paid_amount & remaining mungkin belum ada di DB lama → fallback
            $instPaid      = isset($inst['paid_amount'])      ? (float)$inst['paid_amount']      : ($isLunas ? (float)$inst['amount'] : 0);
            $instRemaining = isset($inst['remaining_amount']) ? (float)$inst['remaining_amount'] : ($isLunas ? 0 : (float)$inst['amount']);
            $instAmount    = (float)$inst['amount'];
            $pctBayar      = $instAmount > 0 ? min(100, round(($instPaid / $instAmount) * 100)) : 0;

            if ($isLunas) {
                $badgeClass = 'badge-lunas'; $badgeText = 'Lunas';
            } elseif ($isSebagian) {
                $badgeClass = 'badge-sebagian'; $badgeText = 'Sebagian';
            } elseif ($isToday) {
                $badgeClass = 'badge-hari-ini'; $badgeText = 'Hari Ini';
            } elseif ($inst['status'] === 'terlambat') {
                $badgeClass = 'badge-terlambat'; $badgeText = 'Terlambat';
            } else {
                $badgeClass = 'badge-belum'; $badgeText = 'Belum';
            }
        ?>
        <tr>
            <td style="font-weight:600;color:#6c757d"><?= $inst['installment_no'] ?></td>

            <!-- Nominal asli -->
            <td><strong>Rp <?= number_format($instAmount, 0, ',', '.') ?></strong></td>

            <!-- Sudah bayar + mini progress -->
            <td>
                <?php if ($instPaid > 0): ?>
                <span class="text-success" style="font-weight:600">Rp <?= number_format($instPaid, 0, ',', '.') ?></span>
                <?php if (!$isLunas): ?>
                <div class="mini-prog-wrap">
                    <div class="mini-prog-bar"><div class="mini-prog-fill" style="width:<?= $pctBayar ?>%"></div></div>
                    <div class="mini-prog-text"><?= $pctBayar ?>% terbayar</div>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <span class="text-muted">—</span>
                <?php endif; ?>
            </td>

            <!-- Sisa -->
            <td>
                <?php if ($isLunas): ?>
                <span class="text-muted">—</span>
                <?php else: ?>
                <span class="text-danger" style="font-weight:600">Rp <?= number_format($instRemaining, 0, ',', '.') ?></span>
                <?php if ($isSebagian): ?>
                <br><small class="text-info" style="font-size:10px"><i class="feather icon-arrow-right"></i> cicilan baru</small>
                <?php endif; ?>
                <?php endif; ?>
            </td>

            <!-- Jatuh tempo -->
            <td style="white-space:nowrap">
                <?= date('d M Y', strtotime($inst['due_date'])) ?>
                <?php if ($isToday && !$isLunas): ?>
                <span class="badge badge-warning ml-1" style="font-size:10px">Hari Ini</span>
                <?php endif; ?>
                <?php if (!empty($inst['catatan']) && strpos($inst['catatan'], 'Sisa dari') !== false): ?>
                <br><small class="text-muted" style="font-size:10px;font-style:italic"><?= esc($inst['catatan']) ?></small>
                <?php endif; ?>
            </td>

            <!-- Status -->
            <td><span class="badge-cicilan <?= $badgeClass ?>"><?= $badgeText ?></span></td>

            <!-- Tgl bayar -->
            <td>
                <?php if ($inst['paid_date']): ?>
                <small class="text-muted"><?= date('d M Y', strtotime($inst['paid_date'])) ?></small>
                <?php else: ?>
                <span class="text-muted">—</span>
                <?php endif; ?>
            </td>

            <!-- Bukti -->
            <td>
                <?php if (!empty($inst['payment_proof'])): ?>
                <a href="<?= base_url('uploads/debt_proofs/' . $inst['payment_proof']) ?>" target="_blank" class="btn-proof-link">
                    <i class="feather icon-image"></i> Lihat
                </a><br>
                <?php endif; ?>

                <?php if ($isLunas || $isSebagian || $instPaid > 0): ?>
                <a href="<?= site_url('erp/rentals/debt/kwitansi/' . $inst['installment_id']) ?>" target="_blank"
                   class="btn-proof-link" style="color:#28a745;white-space:nowrap;" title="Lihat Kwitansi">
                    <i class="feather icon-file-text"></i> Kwitansi
                </a>
                <?php else: ?>
                <?php if (empty($inst['payment_proof'])): ?>
                <span class="text-muted">—</span>
                <?php endif; ?>
                <?php endif; ?>
            </td>

            <!-- Aksi -->
            <td style="white-space:nowrap">
                <?php if (!$isLunas): ?>
                <button class="btn-bayar-cicilan"
                    onclick="openBayarModal(
                        <?= $inst['installment_id'] ?>,
                        <?= $inst['installment_no'] ?>,
                        <?= $instRemaining ?>,
                        <?= $instAmount ?>
                    )">
                    <i class="feather icon-credit-card mr-1"></i>Bayar
                </button>
                <?php endif; ?>
                <button class="btn-edit-cicilan" title="Edit cicilan"
                    onclick="openEditModal(
                        <?= $inst['installment_id'] ?>,
                        <?= $inst['installment_no'] ?>,
                        <?= $instAmount ?>,
                        '<?= $inst['due_date'] ?>',
                        '<?= $inst['paid_date'] ?? '' ?>'
                    )">
                    <i class="feather icon-edit"></i>
                </button>
                <?php if (!$isLunas): ?>
                <button class="btn-edit-cicilan" title="Hapus cicilan ini"
                    style="border-color:#dc3545;color:#dc3545;margin-left:4px"
                    onclick="hapusCicilan(<?= $inst['installment_id'] ?>, <?= $inst['installment_no'] ?>)">
                    <i class="feather icon-trash-2"></i>
                </button>
                <?php endif; ?>
                <?php if ($isLunas): ?>
                <span class="text-success" style="font-size:12px;margin-left:4px"><i class="feather icon-check"></i> Lunas</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php endif; ?>
</div><!-- /#hutang-panel -->


<!-- ═══════════════════════════════════════════════════════════
     MODAL: TAMBAH HUTANG BARU
═══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalTambahHutang" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="border-radius:12px;overflow:hidden">
      <div class="modal-header" style="background:#dc3545;border:none;padding:14px 20px">
        <h5 class="modal-title" style="color:#fff;font-weight:700">
          <i class="feather icon-alert-triangle mr-2"></i>Tambah Data Hutang
        </h5>
        <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8"><span>&times;</span></button>
      </div>
      <div class="modal-body p-4">
        <form id="formTambahHutang">
          <?= csrf_field() ?>
          <input type="hidden" name="type" value="add_debt">
          <input type="hidden" name="rental_id" value="<?= $rentalId ?>">
          <div class="row">
            <div class="col-md-4">
              <div class="form-group">
                <label><strong>Alasan Hutang <span class="text-danger">*</span></strong></label>
                <select name="reason" class="form-control">
                  <option value="kabur">Kabur / Tidak Bisa Dihubungi</option>
                  <option value="tidak_bayar">Tidak Bayar Tagihan</option>
                  <option value="laptop_dijual">Laptop Dijual</option>
                  <option value="lainnya">Lainnya</option>
                </select>
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label><strong>Pelunasan Biaya Sewa (Rp)</strong></label>
                <input type="text" name="total_amount" id="inputTotalAmount" class="form-control"
                       placeholder="cth: 3.000.000" oninput="formatRupiahInput(this); hitungPreview();" inputmode="numeric">
                <small class="text-muted">Tunggakan sewa laptop</small>
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label><strong>Hutang (Ganti Rugi Laptop) (Rp)</strong></label>
                <input type="text" name="ganti_rugi" id="inputGantiRugi" class="form-control"
                       placeholder="cth: 5.000.000" oninput="formatRupiahInput(this); hitungPreview();" inputmode="numeric">
                <small class="text-muted">Biaya ganti rugi laptop</small>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-md-3">
              <div class="form-group">
                <label><strong>Total Hutang (Rp)</strong></label>
                <input type="text" id="inputGrandTotal" class="form-control font-weight-bold text-danger"
                       placeholder="Rp 0" readonly style="background:#fff3cd">
                <small class="text-muted">Total (Basis Cicilan)</small>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label><strong>Cicilan per Bulan (Rp) <span class="text-danger">*</span></strong></label>
                <input type="text" name="cicilan_per_bulan" id="inputCicilanPerBulan" class="form-control"
                       placeholder="cth: 200.000" oninput="formatRupiahInput(this); hitungPreview();" inputmode="numeric">
                <small class="text-muted">Kemampuan bayar</small>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label><strong>Jatuh Tempo Tiap Bulan</strong></label>
                <select name="day_of_month" class="form-control" id="inputDayOfMonth" onchange="hitungPreview()">
                  <?php for ($d = 1; $d <= 28; $d++): ?>
                  <option value="<?= $d ?>" <?= $d==1?'selected':'' ?>>Tanggal <?= $d ?></option>
                  <?php endfor; ?>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label><strong>Mulai Cicilan</strong></label>
                <input type="date" name="mulai_date" class="form-control" id="inputMulaiDate" value="<?= date('Y-m-d') ?>">
              </div>
            </div>
          </div>

          <!-- Preview -->
          <div id="previewCicilan" style="display:none;background:#f8f9fa;border-radius:8px;padding:12px 16px;margin-bottom:16px">
            <strong style="font-size:13px;color:#495057">Preview Jadwal Cicilan</strong>
            <div id="previewContent" style="margin-top:8px;font-size:13px"></div>
          </div>
          <div class="form-group">
            <label><strong>Catatan / Keterangan</strong></label>
            <textarea name="keterangan" class="form-control" rows="2"
                      placeholder="cth: Penyewa janji bayar tiap tgl 1, ditemui di alamat KTP..."></textarea>
          </div>
          <div id="hutangFormAlert" style="display:none" class="alert mt-2"></div>
          <div class="text-right mt-3">
            <button type="button" class="btn btn-secondary mr-2" data-dismiss="modal">Batal</button>
            <button type="button" class="btn btn-danger" onclick="submitTambahHutang()">
              <i class="feather icon-save mr-1"></i> Simpan Data Hutang
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>


<!-- ═══════════════════════════════════════════════════════════
     MODAL: BAYAR CICILAN (FULL / SEBAGIAN)
═══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalBayarCicilan" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius:12px;overflow:hidden">
      <div class="modal-header" style="background:#28a745;border:none;padding:14px 20px">
        <h5 class="modal-title" style="color:#fff;font-weight:700">
          <i class="feather icon-credit-card mr-2"></i>Konfirmasi Pembayaran
        </h5>
        <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8"><span>&times;</span></button>
      </div>
      <div class="modal-body p-4">

        <!-- Info cicilan -->
        <div style="background:#f8f9fa;border-radius:8px;padding:12px 14px;margin-bottom:16px">
          <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px">
            <div>
              <div style="font-size:11px;color:#6c757d;text-transform:uppercase">Cicilan ke-</div>
              <div style="font-size:16px;font-weight:700" id="bayarNo">—</div>
            </div>
            <div>
              <div style="font-size:11px;color:#6c757d;text-transform:uppercase">Total Cicilan</div>
              <div style="font-size:16px;font-weight:700;color:#343a40" id="bayarTotal">—</div>
            </div>
            <div>
              <div style="font-size:11px;color:#6c757d;text-transform:uppercase">Sisa Harus Bayar</div>
              <div style="font-size:16px;font-weight:700;color:#dc3545" id="bayarSisa">—</div>
            </div>
          </div>
        </div>

        <form id="formBayarCicilan" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="installment_id" id="bayarInstallmentId">
          <input type="hidden" id="bayarSisaRaw" value="0">

          <!-- Input nominal bayar -->
          <div class="form-group">
            <label><strong>Nominal Dibayar Sekarang (Rp) <span class="text-danger">*</span></strong></label>
            <input type="text" name="bayar_amount" id="inputBayarAmount" class="form-control"
                   placeholder="Masukkan nominal pembayaran" oninput="formatRupiahInput(this); updateBayarPreview();" inputmode="numeric">
            <!-- Tombol quick-fill -->
            <div class="bayar-quick-btns">
              <button type="button" class="bayar-quick-btn full" onclick="setBayarFull()">
                <i class="feather icon-check-circle"></i> Bayar Penuh (Lunas)
              </button>
              <button type="button" class="bayar-quick-btn" onclick="setBayarHalf()">
                ½ dari sisa
              </button>
            </div>
          </div>

          <!-- Preview hasil bayar -->
          <div id="bayarPreviewBox" style="display:none">
            <!-- Lunas -->
            <div id="bayarPreviewLunas" style="display:none;background:#d4edda;border:1px solid #c3e6cb;border-radius:6px;padding:10px 14px;font-size:13px;color:#155724;margin-bottom:12px">
              <i class="feather icon-check-circle mr-1"></i>
              <strong>Cicilan ini akan lunas!</strong>
            </div>
            <!-- Sebagian -->
            <div id="bayarPreviewSebagian" style="display:none;background:#e8f4fd;border:1px solid #bee5eb;border-radius:6px;padding:10px 14px;font-size:13px;color:#0c5460;margin-bottom:12px">
              <i class="feather icon-info mr-1"></i>
              Bayar sebagian &nbsp;·&nbsp; Sisa <strong id="previewSisaText">—</strong> otomatis dijadwalkan ke <strong>cicilan baru bulan depan</strong>.
            </div>
          </div>

          <!-- Input tanggal bayar -->
          <div class="form-group">
            <label><strong>Tanggal Bayar</strong> <span class="text-danger">*</span></label>
            <input type="date" name="paid_date" id="inputPaidDate" class="form-control" required>
          </div>

          <div class="form-group">
            <label><strong>Bukti Pembayaran</strong> <small class="text-muted">(opsional)</small></label>
            <div class="custom-file">
              <input type="file" name="payment_proof" class="custom-file-input" id="bayarProofFile" accept="image/*,application/pdf">
              <label class="custom-file-label" for="bayarProofFile">Pilih file...</label>
            </div>
          </div>

          <div class="form-group">
            <label><strong>Catatan</strong></label>
            <input type="text" name="catatan" class="form-control" placeholder="cth: Transfer BCA, ref 12345...">
          </div>

          <div id="bayarAlert" style="display:none" class="alert mt-2"></div>

          <div class="text-right mt-3">
            <button type="button" class="btn btn-secondary mr-2" data-dismiss="modal">Batal</button>
            <button type="button" class="btn btn-success" id="btnSubmitBayar" onclick="submitBayarCicilan()" disabled>
              <i class="feather icon-check mr-1"></i> Konfirmasi Pembayaran
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>


<!-- ═══════════════════════════════════════════════════════════
     MODAL: TAMBAH CICILAN MANUAL
═══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalTambahCicilan" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius:12px;overflow:hidden">
      <div class="modal-header" style="background:#007bff;border:none;padding:14px 20px">
        <h5 class="modal-title" style="color:#fff;font-weight:700">
          <i class="feather icon-plus-circle mr-2"></i>Tambah Cicilan Manual
        </h5>
        <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8"><span>&times;</span></button>
      </div>
      <div class="modal-body p-4">
        <form id="formTambahCicilan">
          <?= csrf_field() ?>
          <input type="hidden" name="debt_id" value="<?= $debtId ?>">
          <div class="form-group">
            <label><strong>Nominal Cicilan (Rp)</strong></label>
            <input type="text" name="amount" class="form-control" placeholder="cth: 1.000.000" oninput="formatRupiahInput(this);" inputmode="numeric">
          </div>
          <div class="form-group">
            <label><strong>Tanggal Jatuh Tempo</strong></label>
            <input type="date" name="due_date" class="form-control">
          </div>
          <div id="manualCicilanAlert" style="display:none" class="alert mt-2"></div>
          <div class="text-right mt-3">
            <button type="button" class="btn btn-secondary mr-2" data-dismiss="modal">Batal</button>
            <button type="button" class="btn btn-primary" onclick="submitManualCicilan()">
              <i class="feather icon-save mr-1"></i> Simpan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>



<!-- ═══════════════════════════════════════════════════════════
     MODAL: EDIT CICILAN
═══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalEditCicilan" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius:12px;overflow:hidden">
      <div class="modal-header" style="background:#6c757d;border:none;padding:14px 20px">
        <h5 class="modal-title" style="color:#fff;font-weight:700">
          <i class="feather icon-edit mr-2"></i>Edit Cicilan #<span id="editCicilanNo">—</span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8"><span>&times;</span></button>
      </div>
      <div class="modal-body p-4">
        <form id="formEditCicilan">
          <?= csrf_field() ?>
          <input type="hidden" name="installment_id" id="editInstallmentId">

          <div class="form-group">
            <label><strong>Nominal Cicilan (Rp) <span class="text-danger">*</span></strong></label>
            <input type="text" name="amount" id="editAmount" class="form-control"
                   placeholder="cth: 300.000" oninput="formatRupiahInput(this);" inputmode="numeric">
            <small class="text-muted">Ubah nominal cicilan ini</small>
          </div>

          <div class="form-group">
            <label><strong>Tanggal Jatuh Tempo <span class="text-danger">*</span></strong></label>
            <input type="date" name="due_date" id="editDueDate" class="form-control">
          </div>

          <div class="form-group">
            <label><strong>Tanggal Bayar</strong></label>
            <input type="date" name="paid_date" id="editPaidDate" class="form-control">
            <small class="text-muted">Isi hanya jika cicilan sudah dibayar (lunas/sebagian)</small>
          </div>

          <div class="alert alert-warning" style="font-size:12px;padding:8px 12px">
            <i class="feather icon-alert-triangle mr-1"></i>
            <strong>Catatan:</strong> Mengubah nominal akan menyesuaikan sisa yang harus dibayar. Pastikan total semua cicilan sesuai total hutang.
          </div>

          <div id="editCicilanAlert" style="display:none" class="alert mt-2"></div>

          <div class="text-right mt-3">
            <button type="button" class="btn btn-secondary mr-2" data-dismiss="modal">Batal</button>
            <button type="button" class="btn btn-dark" onclick="submitEditCicilan()">
              <i class="feather icon-save mr-1"></i> Simpan Perubahan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════════
     JAVASCRIPT
═══════════════════════════════════════════════════════════ -->
<script>
// ── Format input angka ke Rupiah dengan ribuan (titik) ──────
function formatRupiahInput(el) {
    var cursorPosition = el.selectionStart;
    var originalLength = el.value.length;
    var rawValue = el.value.replace(/\D/g, '');
    if (rawValue === '') {
        el.value = '';
        return;
    }
    var formatted = parseInt(rawValue, 10).toLocaleString('id-ID');
    el.value = formatted;
    var newLength = formatted.length;
    cursorPosition = cursorPosition + (newLength - originalLength);
    if (cursorPosition < 0) cursorPosition = 0;
    try {
        el.setSelectionRange(cursorPosition, cursorPosition);
    } catch(e) {}
}

// ── Preview jadwal cicilan di form tambah hutang ─────────────
function hitungPreview() {
    var sewa        = parseFloat($('#inputTotalAmount').val().replace(/\./g,'').replace(',','.')) || 0;
    var gantiRugi   = parseFloat($('#inputGantiRugi').val().replace(/\./g,'').replace(',','.')) || 0;
    var total       = sewa + gantiRugi;

    if (total > 0) {
        $('#inputGrandTotal').val('Rp ' + Math.round(total).toLocaleString('id-ID'));
    } else {
        $('#inputGrandTotal').val('Rp 0');
    }

    var perBulan    = parseFloat($('#inputCicilanPerBulan').val().replace(/\./g,'').replace(',','.')) || 0;
    var tgl         = parseInt($('#inputDayOfMonth').val()) || 1;
    var mulai       = $('#inputMulaiDate').val();

    if (total <= 0 || perBulan <= 0) { $('#previewCicilan').hide(); return; }


    // Hitung jumlah cicilan otomatis
    var bulan     = Math.ceil(total / perBulan);   // bulan = ceil(5jt / 200rb) = 25
    var sisaAkhir = total - (perBulan * (bulan - 1)); // sisa yang masuk cicilan terakhir

    var html = '';
    var startDate = mulai ? new Date(mulai + 'T00:00:00') : new Date();
    var tampil    = Math.min(bulan, 6);

    for (var i = 1; i <= tampil; i++) {
        var d = new Date(startDate);
        d.setMonth(d.getMonth() + (i - 1));
        var maxDay = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
        d.setDate(Math.min(tgl, maxDay));
        var nominal  = (i === bulan) ? sisaAkhir : perBulan;
        var dateStr  = d.toLocaleDateString('id-ID', {day:'2-digit', month:'short', year:'numeric'});
        var isLast   = (i === bulan);
        html += '<div style="display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px solid #e9ecef;font-size:12px' + (isLast ? ';background:#fff8e1;padding:5px 6px;border-radius:4px' : '') + '">'
              + '<span style="color:#6c757d">Cicilan ' + i + ' &nbsp;–&nbsp; ' + dateStr + (isLast ? ' <span style="color:#e65100;font-size:10px">(terakhir + selisih)</span>' : '') + '</span>'
              + '<strong style="' + (isLast && nominal !== perBulan ? 'color:#e65100' : '') + '">Rp ' + Math.round(nominal).toLocaleString('id-ID') + '</strong>'
              + '</div>';
    }
    if (bulan > 6) {
        html += '<div style="font-size:11px;color:#6c757d;padding-top:4px">... dan ' + (bulan - 6) + ' cicilan lagi</div>';
    }
    // Info ringkasan
    var selisih = sisaAkhir - perBulan;
    html += '<div style="margin-top:8px;padding:8px 10px;background:#e3f2fd;border-radius:6px;font-size:12px">'
          + '📊 <strong>' + bulan + ' cicilan</strong> &nbsp;·&nbsp; '
          + 'Rp ' + Math.round(perBulan).toLocaleString('id-ID') + '/bulan &nbsp;·&nbsp; '
          + 'Cicilan terakhir: <strong>Rp ' + Math.round(sisaAkhir).toLocaleString('id-ID') + '</strong>'
          + (selisih !== 0 ? ' <span style="color:#e65100">(selisih ' + (selisih > 0 ? '+' : '') + Math.round(selisih).toLocaleString('id-ID') + ')</span>' : '')
          + '</div>';

    $('#previewContent').html(html);
    $('#previewCicilan').show();
}

// ── Buka modal bayar ─────────────────────────────────────────
function openBayarModal(installmentId, no, sisa, total) {
    $('#bayarInstallmentId').val(installmentId);
    $('#bayarNo').text(no);
    $('#bayarTotal').text('Rp ' + Number(total).toLocaleString('id-ID'));
    $('#bayarSisa').text('Rp ' + Number(sisa).toLocaleString('id-ID'));
    $('#bayarSisaRaw').val(sisa);
    $('#inputBayarAmount').val('');
    $('#bayarPreviewBox').hide();
    $('#bayarPreviewLunas').hide();
    $('#bayarPreviewSebagian').hide();
    $('#bayarAlert').hide();
    $('#bayarProofFile').val('');
    $('.custom-file-label[for="bayarProofFile"]').text('Pilih file...');
    $('input[name="catatan"]', '#formBayarCicilan').val('');
    var today = new Date().toISOString().split('T')[0];
    $('#inputPaidDate').val(today);
    $('#btnSubmitBayar').prop('disabled', true);
    $('#modalBayarCicilan').modal('show');
}

// ── Quick fill buttons ───────────────────────────────────────
function setBayarFull() {
    var sisa = parseFloat($('#bayarSisaRaw').val()) || 0;
    $('#inputBayarAmount').val(Math.round(sisa).toLocaleString('id-ID'));
    updateBayarPreview();
}
function setBayarHalf() {
    var sisa = parseFloat($('#bayarSisaRaw').val()) || 0;
    $('#inputBayarAmount').val(Math.floor(sisa / 2).toLocaleString('id-ID'));
    updateBayarPreview();
}

// ── Update preview saat input nominal ───────────────────────
function updateBayarPreview() {
    var bayar = parseFloat($('#inputBayarAmount').val().replace(/\./g,'').replace(',','.')) || 0;
    var sisa  = parseFloat($('#bayarSisaRaw').val()) || 0;

    $('#btnSubmitBayar').prop('disabled', bayar <= 0 || bayar > sisa + 0.01);

    if (bayar <= 0) {
        $('#bayarPreviewBox').hide();
        return;
    }

    $('#bayarPreviewBox').show();

    if (bayar >= sisa - 0.01) {
        // Lunas
        $('#bayarPreviewLunas').show();
        $('#bayarPreviewSebagian').hide();
    } else {
        // Sebagian
        var sisaHutang = sisa - bayar;
        $('#previewSisaText').text('Rp ' + Math.round(sisaHutang).toLocaleString('id-ID'));
        $('#bayarPreviewLunas').hide();
        $('#bayarPreviewSebagian').show();
    }
}

// ── Submit tambah hutang ─────────────────────────────────────
function submitTambahHutang() {
    var formData = new FormData(document.getElementById('formTambahHutang'));
    $('#hutangFormAlert').hide();
    $.ajax({
        url: '<?= site_url('erp/rentals/debt/store') ?>',
        type: 'POST', data: formData, processData: false, contentType: false,
        success: function(res) {
            if (res.result) {
                $('#hutangFormAlert').removeClass('alert-danger').addClass('alert-success').text(res.result).show();
                setTimeout(function() { window.location.href = window.location.pathname + '?tab=hutang'; }, 1200);
            } else {
                $('#hutangFormAlert').removeClass('alert-success').addClass('alert-danger').text(res.error || 'Gagal menyimpan.').show();
            }
        },
        error: function() {
            $('#hutangFormAlert').removeClass('alert-success').addClass('alert-danger').text('Terjadi kesalahan server.').show();
        }
    });
}

// ── Submit bayar cicilan ─────────────────────────────────────
function submitBayarCicilan() {
    var bayar = parseFloat($('#inputBayarAmount').val().replace(/\./g,'').replace(',','.')) || 0;
    var sisa  = parseFloat($('#bayarSisaRaw').val()) || 0;

    if (bayar <= 0) {
        $('#bayarAlert').removeClass('alert-success').addClass('alert-danger').text('Masukkan nominal pembayaran.').show();
        return;
    }
    if (bayar > sisa + 0.01) {
        $('#bayarAlert').removeClass('alert-success').addClass('alert-danger')
            .text('Nominal melebihi sisa cicilan (Rp ' + sisa.toLocaleString('id-ID') + ').').show();
        return;
    }

    $('#btnSubmitBayar').prop('disabled', true).html('<i class="feather icon-loader mr-1"></i>Memproses...');
    $('#bayarAlert').hide();

    var formData = new FormData(document.getElementById('formBayarCicilan'));
    $.ajax({
        url: '<?= site_url('erp/rentals/debt/pay') ?>',
        type: 'POST', data: formData, processData: false, contentType: false,
        success: function(res) {
            if (res.result) {
                $('#bayarAlert').removeClass('alert-danger').addClass('alert-success').text(res.result).show();
                setTimeout(function() { window.location.href = window.location.pathname + '?tab=hutang'; }, 1400);
            } else {
                $('#bayarAlert').removeClass('alert-success').addClass('alert-danger').text(res.error || 'Gagal.').show();
                $('#btnSubmitBayar').prop('disabled', false).html('<i class="feather icon-check mr-1"></i>Konfirmasi Pembayaran');
            }
        },
        error: function() {
            $('#bayarAlert').removeClass('alert-success').addClass('alert-danger').text('Terjadi kesalahan server.').show();
            $('#btnSubmitBayar').prop('disabled', false).html('<i class="feather icon-check mr-1"></i>Konfirmasi Pembayaran');
        }
    });
}

// ── Submit cicilan manual ────────────────────────────────────
function submitManualCicilan() {
    var formData = new FormData(document.getElementById('formTambahCicilan'));
    $('#manualCicilanAlert').hide();
    $.ajax({
        url: '<?= site_url('erp/rentals/debt/add_installment') ?>',
        type: 'POST', data: formData, processData: false, contentType: false,
        success: function(res) {
            if (res.result) {
                $('#manualCicilanAlert').removeClass('alert-danger').addClass('alert-success').text(res.result).show();
                setTimeout(function() { window.location.href = window.location.pathname + '?tab=hutang'; }, 1000);
            } else {
                $('#manualCicilanAlert').removeClass('alert-success').addClass('alert-danger').text(res.error || 'Gagal.').show();
            }
        }
    });
}

// ── Hapus hutang ─────────────────────────────────────────────
$('#btnHapusHutang').on('click', function() {
    if (!confirm('Yakin hapus seluruh data hutang dan cicilan rental ini?')) return;
    var debtId = $(this).data('debt-id');
    $.post('<?= site_url('erp/rentals/debt/delete') ?>', {
        debt_id: debtId,
        '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
    }, function(res) {
        if (res.result) { window.location.href = window.location.pathname + '?tab=hutang'; }
        else { alert(res.error || 'Gagal menghapus.'); }
    });
});

// ── File input label update ──────────────────────────────────
$(document).on('change', '.custom-file-input', function() {
    var name = $(this).val().split('\\').pop() || 'Pilih file...';
    $(this).next('.custom-file-label').text(name);
});

// ── Buka modal edit cicilan ──────────────────────────────────
function openEditModal(installmentId, no, amount, dueDate, paidDate) {
    $('#editInstallmentId').val(installmentId);
    $('#editCicilanNo').text(no);
    $('#editAmount').val(amount ? Math.round(parseFloat(amount)).toLocaleString('id-ID') : '');
    $('#editDueDate').val(dueDate);
    $('#editPaidDate').val(paidDate || '');
    $('#editCicilanAlert').hide();
    $('#modalEditCicilan').modal('show');
}

// ── Submit edit cicilan ──────────────────────────────────────
function submitEditCicilan() {
    var installmentId = $('#editInstallmentId').val();
    var amount        = parseFloat($('#editAmount').val()) || 0;
    var dueDate       = $('#editDueDate').val();

    if (amount <= 0 || !dueDate) {
        $('#editCicilanAlert').removeClass('alert-success').addClass('alert-danger')
            .text('Isi nominal dan tanggal jatuh tempo.').show();
        return;
    }

    var formData = new FormData(document.getElementById('formEditCicilan'));
    $.ajax({
        url: '<?= site_url('erp/rentals/debt/edit_installment') ?>',
        type: 'POST', data: formData, processData: false, contentType: false,
        success: function(res) {
            if (res.result) {
                $('#editCicilanAlert').removeClass('alert-danger').addClass('alert-success')
                    .text(res.result).show();
                setTimeout(function() { window.location.href = window.location.pathname + '?tab=hutang'; }, 1000);
            } else {
                $('#editCicilanAlert').removeClass('alert-success').addClass('alert-danger')
                    .text(res.error || 'Gagal menyimpan.').show();
            }
        },
        error: function() {
            $('#editCicilanAlert').removeClass('alert-success').addClass('alert-danger')
                .text('Terjadi kesalahan server.').show();
        }
    });
}

// ── Hapus cicilan per baris ──────────────────────────────────
function hapusCicilan(installmentId, no) {
    if (!confirm('Hapus cicilan #' + no + ' ini?\n\nTotal hutang akan disesuaikan otomatis.')) return;
    $.post('<?= site_url('erp/rentals/debt/delete_installment') ?>', {
        installment_id: installmentId,
        '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
    }, function(res) {
        if (res.result) {
            toastr.success(res.result);
            setTimeout(function() {
                window.location.href = window.location.pathname + '?tab=hutang';
            }, 1000);
        } else {
            toastr.error(res.error || 'Gagal menghapus cicilan.');
        }
    }, 'json').fail(function() {
        toastr.error('Terjadi kesalahan server.');
    });
}
</script>
