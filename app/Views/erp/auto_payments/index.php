<?php
/**
 * View: Manajemen Pembayaran Otomatis Terhubung Flip API
 * Path: HRIS/app/Views/erp/auto_payments/index.php
 */
use CodeIgniter\I18n\Time;
?>

<style>
/* Stat Cards Styles - Sesuai Benchmark Views/erp/bugs */
.exp-stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 16px 20px;
    box-shadow: 0 1px 5px rgba(0, 0, 0, .07);
    border: none;
    height: 100%;
}
.exp-stat-label {
    font-size: 11.5px;
    color: #8492a6;
    font-weight: 500;
}
.exp-stat-value {
    font-size: 22px;
    font-weight: 700;
    margin-top: 4px;
}
.exp-stat-sub {
    font-size: 11px;
    color: #8492a6;
    margin-top: 2px;
}

/* Table and Component Styles */
.ap-table th {
    background-color: #f8fafc;
    color: #475569;
    font-size: 11.5px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1.5px solid #e2e8f0;
}
.ap-table td {
    font-size: 12.5px;
    vertical-align: middle;
    color: #334155;
}
.ap-badge-category {
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 6px;
    background-color: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
}
.ap-nav-tabs .nav-link {
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
    border: none;
    border-bottom: 2px solid transparent;
    padding: 10px 18px;
}
.ap-nav-tabs .nav-link.active {
    color: #1890ff;
    border-bottom: 2px solid #1890ff;
    background: transparent;
}
</style>

<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h4 class="mb-1 font-weight-bold" style="color: #1e293b;">Pembayaran Otomatis (Flip API)</h4>
                <p class="text-muted mb-0" style="font-size: 12.5px;">
                    Kelola jadwal pengeluaran rutin bulanan (Air, Listrik, Internet, Sewa) yang dieksekusi otomatis ke rekening tujuan via Flip for Business.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if (!empty($can_execute)): ?>
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerProcessToday()" style="border-radius: 8px; font-weight: 600;">
                    <i class="feather icon-play mr-1"></i> Proses Jadwal Hari Ini (Tgl <?= (int)date('j') ?>)
                </button>
                <?php endif; ?>
                <?php if (!empty($can_add)): ?>
                <button type="button" class="btn btn-primary btn-sm" onclick="openAddModal()" style="border-radius: 8px; font-weight: 600;">
                    <i class="feather icon-plus mr-1"></i> Tambah Jadwal Baru
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- 1. Stat Strip (Clean Benchmark) -->
<div class="row mb-3">
    <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Saldo Flip Bisnis</div>
            <div class="exp-stat-value text-primary">
                <?php if ($stats['flip_balance'] !== null): ?>
                    Rp <?= number_format($stats['flip_balance'], 0, ',', '.') ?>
                <?php else: ?>
                    <span style="font-size: 16px; color: #64748b;">Flip Connected</span>
                <?php endif; ?>
            </div>
            <div class="exp-stat-sub">Saldo akun Flip for Business</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Estimasi Pengeluaran Rutin</div>
            <div class="exp-stat-value" style="color: #6366f1;">
                Rp <?= number_format($stats['total_estimated'], 0, ',', '.') ?>
            </div>
            <div class="exp-stat-sub">Total komitmen bulanan aktif</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Berhasil Dibayar Bulan Ini</div>
            <div class="exp-stat-value" style="color: #22c55e;">
                Rp <?= number_format($stats['total_success'], 0, ',', '.') ?>
            </div>
            <div class="exp-stat-sub">Transaksi Flip periode <?= date('F Y') ?></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Menunggu Jadwal Bulan Ini</div>
            <div class="exp-stat-value" style="color: #ffa940;">
                <?= $stats['pending_count'] ?> Tagihan
            </div>
            <div class="exp-stat-sub">Jadwal aktif yang belum dieksekusi</div>
        </div>
    </div>
</div>

<!-- 2. Main Content Card -->
<div class="card mb-4" style="border-radius: 12px; border: none; box-shadow: 0 1px 5px rgba(0,0,0,.07);">
    <div class="card-header bg-white p-0 border-bottom">
        <ul class="nav ap-nav-tabs px-3" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="tab-schedules-link" data-toggle="tab" href="#tab-schedules" role="tab">
                    <i class="feather icon-calendar mr-1"></i> Jadwal Pengeluaran Rutin (<?= count($payments) ?>)
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="tab-logs-link" data-toggle="tab" href="#tab-logs" role="tab">
                    <i class="feather icon-file-text mr-1"></i> Riwayat Transaksi Eksekusi (<?= count($logs) ?>)
                </a>
            </li>
        </ul>
    </div>
    <div class="card-body p-3">
        <div class="tab-content">
            <!-- TAB 1: Jadwal Pengeluaran Rutin -->
            <div class="tab-pane fade show active" id="tab-schedules" role="tabpanel">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                    <div style="flex: 1; max-width: 320px;">
                        <input type="text" id="filter-schedule-search" class="form-control form-control-sm" placeholder="Cari nama pengeluaran, bank, no rek..." style="border-radius: 8px; border: 1.5px solid #cbd5e1; font-size: 12.5px;">
                    </div>
                    <div style="width: 180px;">
                        <select id="filter-schedule-category" class="form-control form-control-sm" style="border-radius: 8px; font-size: 12.5px;">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= esc($cat) ?>"><?= esc($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover ap-table" id="table-schedules">
                        <thead>
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>Nama Pengeluaran</th>
                                <th>Kategori</th>
                                <th>Nominal</th>
                                <th>Jadwal Rutin</th>
                                <th>Tujuan Transfer</th>
                                <th>Eksekusi Terakhir</th>
                                <th>Status</th>
                                <th style="width: 160px; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        <i class="feather icon-inbox fa-2x mb-2 d-block"></i>
                                        Belum ada jadwal pembayaran otomatis yang dibuat.<br>
                                        <button type="button" class="btn btn-primary btn-xs mt-2" onclick="openAddModal()">
                                            <i class="feather icon-plus mr-1"></i> Buat Jadwal Pertama
                                        </button>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($payments as $p): ?>
                                    <tr data-category="<?= esc($p['category']) ?>" data-search="<?= esc(strtolower($p['name'] . ' ' . $p['account_number'] . ' ' . $p['recipient_name'] . ' ' . $p['bank_code'])) ?>">
                                        <td class="font-weight-bold text-muted"><?= $no++ ?></td>
                                        <td>
                                            <div class="font-weight-bold text-dark" style="font-size: 13px;"><?= esc($p['name']) ?></div>
                                            <?php if (!empty($p['notes'])): ?>
                                                <small class="text-muted"><?= esc($p['notes']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="ap-badge-category"><?= esc($p['category']) ?></span>
                                        </td>
                                        <td>
                                            <span class="font-weight-bold" style="color: #1e293b; font-size: 13px;">
                                                Rp <?= number_format((float)$p['amount'], 0, ',', '.') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-light-primary px-2 py-1 font-weight-bold" style="border-radius: 6px; font-size: 11.5px;">
                                                Tiap Tgl <?= (int)$p['execution_day'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold text-dark" style="font-size: 12px; text-transform: uppercase;">
                                                <?= esc($p['bank_code']) ?> - <?= esc($p['account_number']) ?>
                                            </div>
                                            <small class="text-muted font-weight-500">
                                                a.n. <?= esc($p['recipient_name'] ?: '-') ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if (!empty($p['last_executed_at'])): ?>
                                                <div style="font-size: 12px;">
                                                    <?= date('d M Y H:i', strtotime($p['last_executed_at'])) ?>
                                                </div>
                                                <?php if ($p['last_status'] === 'success'): ?>
                                                    <span class="badge badge-light-success font-weight-bold" style="font-size: 10px;">Berhasil</span>
                                                <?php elseif ($p['last_status'] === 'pending'): ?>
                                                    <span class="badge badge-light-warning font-weight-bold" style="font-size: 10px;">Diproses</span>
                                                <?php else: ?>
                                                    <span class="badge badge-light-danger font-weight-bold" style="font-size: 10px;">Gagal</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size: 11.5px;">Belum pernah</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="switch-<?= $p['id'] ?>" <?= (int)$p['is_active'] === 1 ? 'checked' : '' ?> <?= empty($can_edit) ? 'disabled' : '' ?> onchange="toggleStatus(<?= $p['id'] ?>)">
                                                <label class="custom-control-label font-weight-bold" for="switch-<?= $p['id'] ?>" style="font-size: 11.5px; cursor: <?= empty($can_edit) ? 'not-allowed' : 'pointer' ?>;">
                                                    <?= (int)$p['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                                </label>
                                            </div>
                                        </td>
                                        <td style="text-align: center;">
                                            <div class="btn-group btn-group-sm">
                                                <?php if (!empty($can_execute)): ?>
                                                <button type="button" class="btn btn-outline-success" onclick="openExecuteModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)" title="Bayar Sekarang via Flip">
                                                    <i class="feather icon-send"></i>
                                                </button>
                                                <?php endif; ?>
                                                <?php if (!empty($can_edit)): ?>
                                                <button type="button" class="btn btn-outline-secondary" onclick="openEditModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)" title="Edit Jadwal">
                                                    <i class="feather icon-edit"></i>
                                                </button>
                                                <?php endif; ?>
                                                <?php if (!empty($can_delete)): ?>
                                                <button type="button" class="btn btn-outline-danger" onclick="deleteSchedule(<?= $p['id'] ?>, '<?= esc(addslashes($p['name'])) ?>')" title="Hapus Jadwal">
                                                    <i class="feather icon-trash-2"></i>
                                                </button>
                                                <?php endif; ?>
                                                <?php if (empty($can_execute) && empty($can_edit) && empty($can_delete)): ?>
                                                <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: Riwayat Log Transaksi Eksekusi -->
            <div class="tab-pane fade" id="tab-logs" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-hover ap-table" id="table-logs">
                        <thead>
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>Waktu Eksekusi</th>
                                <th>Nama Tagihan</th>
                                <th>Nominal</th>
                                <th>Rekening Tujuan</th>
                                <th>Tipe Trigger</th>
                                <th>Status Flip</th>
                                <th>ID Transaksi / Bukti</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        <i class="feather icon-clock fa-2x mb-2 d-block"></i>
                                        Belum ada riwayat transaksi eksekusi.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $lNo = 1; foreach ($logs as $log): ?>
                                    <tr>
                                        <td class="font-weight-bold text-muted"><?= $lNo++ ?></td>
                                        <td>
                                            <div class="font-weight-bold text-dark" style="font-size: 12.5px;">
                                                <?= date('d M Y', strtotime($log['executed_at'])) ?>
                                            </div>
                                            <small class="text-muted"><?= date('H:i:s', strtotime($log['executed_at'])) ?> WIB</small>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold" style="font-size: 13px;">
                                                <?= esc($log['payment_name'] ?: 'Jadwal #' . $log['auto_payment_id']) ?>
                                            </div>
                                            <?php if (!empty($log['payment_category'])): ?>
                                                <span class="ap-badge-category" style="font-size: 10px;"><?= esc($log['payment_category']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="font-weight-bold text-dark" style="font-size: 13px;">
                                                Rp <?= number_format((float)$log['amount'], 0, ',', '.') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="font-size: 12px; font-weight: 600; text-transform: uppercase;">
                                                <?= esc($log['bank_code']) ?> - <?= esc($log['account_number']) ?>
                                            </div>
                                            <small class="text-muted">a.n. <?= esc($log['recipient_name'] ?: '-') ?></small>
                                        </td>
                                        <td>
                                            <?php if ($log['trigger_type'] === 'manual'): ?>
                                                <span class="badge badge-light-info font-weight-bold" style="font-size: 10.5px;">Manual Trigger</span>
                                            <?php else: ?>
                                                <span class="badge badge-light-primary font-weight-bold" style="font-size: 10.5px;">Auto Scheduler</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($log['status'] === 'success'): ?>
                                                <span class="badge badge-light-success font-weight-bold" style="font-size: 11px;">
                                                    <i class="feather icon-check mr-1"></i>Berhasil
                                                </span>
                                            <?php elseif ($log['status'] === 'pending'): ?>
                                                <span class="badge badge-light-warning font-weight-bold" style="font-size: 11px;">
                                                    <i class="feather icon-clock mr-1"></i>Menunggu
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-light-danger font-weight-bold" style="font-size: 11px;" title="<?= esc($log['error_message'] ?? '') ?>">
                                                    <i class="feather icon-alert-circle mr-1"></i>Gagal
                                                </span>
                                                <?php if (!empty($log['error_message'])): ?>
                                                    <div style="font-size: 10.5px; color: #ef4444; max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                        <?= esc($log['error_message']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($log['flip_id_disbursement'])): ?>
                                                <code style="font-size: 11px; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; color: #0284c7;">
                                                    #<?= esc($log['flip_id_disbursement']) ?>
                                                </code>
                                            <?php endif; ?>
                                            <?php if (!empty($log['receipt_url'])): ?>
                                                <a href="<?= esc($log['receipt_url']) ?>" target="_blank" class="btn btn-xs btn-outline-info ml-1" style="font-size: 10px; padding: 2px 6px; border-radius: 4px;">
                                                    <i class="feather icon-external-link mr-1"></i> Bukti
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Tambah / Edit Jadwal Pembayaran -->
<div class="modal fade" id="modalPaymentForm" tabindex="-1" role="dialog" aria-labelledby="modalPaymentFormLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 560px;">
        <div class="modal-content" style="border-radius: 14px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header bg-white py-3 px-4" style="border-bottom: 1px solid #e2e8f0;">
                <h5 class="modal-title font-weight-bold" id="modalPaymentFormLabel" style="font-size: 15px; color: #1e293b;">
                    <i class="feather icon-repeat mr-2 text-primary"></i>Tambah Jadwal Pembayaran
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formAutoPayment" onsubmit="saveSchedule(event)">
                <input type="hidden" name="id" id="form-id" value="0">
                <input type="hidden" id="csrf_token_field" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
                
                <div class="modal-body p-4" style="background: #f8fafc;">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold" style="font-size: 12.5px; color: #334155;">Nama Pembayaran <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="form-name" placeholder="Contoh: Tagihan Air PDAM Kantor, WiFi Indihome, Listrik PLN" required style="border-radius: 8px; font-size: 13px;">
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold" style="font-size: 12.5px; color: #334155;">Kategori Pengeluaran <span class="text-danger">*</span></label>
                            <select class="form-control" name="category" id="form-category" required style="border-radius: 8px; font-size: 13px;">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= esc($cat) ?>"><?= esc($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold" style="font-size: 12.5px; color: #334155;">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="amount" id="form-amount" placeholder="0" required oninput="formatRupiahInput(this)" style="border-radius: 8px; font-size: 13px; font-weight: 700; color: #0f172a;">
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold" style="font-size: 12.5px; color: #334155;">Tanggal Eksekusi Bulanan <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white" style="border-radius: 8px 0 0 8px; font-size: 12.5px; border-color: #cbd5e1;">Tiap Tanggal</span>
                            </div>
                            <select class="form-control" name="execution_day" id="form-execution-day" required style="font-size: 13px; font-weight: 600; border-color: #cbd5e1;">
                                <?php for ($d = 1; $d <= 31; $d++): ?>
                                    <option value="<?= $d ?>">Tanggal <?= $d ?> setiap bulan</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <small class="text-muted" style="font-size: 11px;">Sistem akan otomatis mengeksekusi transfer ke rekening tujuan pada tanggal tersebut setiap bulannya.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold" style="font-size: 12.5px; color: #334155;">Bank / Dompet Digital Tujuan <span class="text-danger">*</span></label>
                            <select class="form-control" name="bank_code" id="form-bank-code" required style="border-radius: 8px; font-size: 12.5px;">
                                <option value="">-- Pilih Bank / E-Wallet --</option>
                                <?php foreach ($bank_list as $group => $banks): ?>
                                    <optgroup label="<?= esc($group) ?>">
                                        <?php foreach ($banks as $code => $label): ?>
                                            <option value="<?= esc($code) ?>"><?= esc($label) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold" style="font-size: 12.5px; color: #334155;">No. Rekening / Virtual Account <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="account_number" id="form-account-number" placeholder="Nomor rekening" required style="border-radius: 8px 0 0 8px; font-size: 13px;">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-info btn-sm" onclick="checkAccountInquiry()" id="btn-inquire-acc" style="border-radius: 0 8px 8px 0; font-size: 11px; font-weight: 600;">
                                        <i class="feather icon-search"></i> Cek
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold" style="font-size: 12.5px; color: #334155;">Nama Pemilik Rekening / Instansi</label>
                        <input type="text" class="form-control" name="recipient_name" id="form-recipient-name" placeholder="Akan terisi otomatis saat klik 'Cek' atau isi manual" style="border-radius: 8px; font-size: 13px;">
                        <small id="inquire-feedback" style="display:none; font-size:11px;" class="mt-1"></small>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold" style="font-size: 12.5px; color: #334155;">Catatan Tambahan (Opsional)</label>
                        <textarea class="form-control" name="notes" id="form-notes" rows="2" placeholder="Nomor pelanggan, ID meteran, atau catatan khusus" style="border-radius: 8px; font-size: 12.5px;"></textarea>
                    </div>

                    <div class="custom-control custom-switch mt-2">
                        <input type="checkbox" class="custom-control-input" name="is_active" id="form-is-active" value="1" checked>
                        <label class="custom-control-label font-weight-bold" for="form-is-active" style="font-size: 12.5px; cursor: pointer;">
                            Aktifkan Pembayaran Otomatis
                        </label>
                    </div>
                </div>
                <div class="modal-footer bg-white py-3 px-4" style="border-top: 1px solid #e2e8f0;">
                    <button type="button" class="btn btn-light btn-sm" data-dismiss="modal" style="border-radius: 8px; font-size: 12.5px;">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="btn-submit-form" style="border-radius: 8px; font-weight: 600; font-size: 12.5px;">
                        <i class="feather icon-save mr-1"></i> Simpan Jadwal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: Konfirmasi Eksekusi Sekarang -->
<div class="modal fade" id="modalExecuteNow" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 440px;">
        <div class="modal-content" style="border-radius: 14px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header bg-white py-3 px-4" style="border-bottom: 1px solid #e2e8f0;">
                <h5 class="modal-title font-weight-bold" style="font-size: 14.5px; color: #1e293b;">
                    <i class="feather icon-send mr-2 text-success"></i>Konfirmasi Bayar Sekarang
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 text-center">
                <div style="width: 52px; height: 52px; border-radius: 50%; background: #ecfdf5; color: #10b981; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                    <i class="feather icon-send fa-2x"></i>
                </div>
                <h6 class="font-weight-bold text-dark mb-1" id="exec-title">-</h6>
                <div class="font-weight-bold my-2" style="font-size: 20px; color: #0f172a;" id="exec-amount">Rp 0</div>
                <div class="text-muted mb-3" style="font-size: 12px;" id="exec-desc">-</div>
                <div class="alert alert-light text-left p-2 mb-0" style="font-size: 11.5px; border-radius: 8px; border: 1px dashed #cbd5e1;">
                    <i class="feather icon-info mr-1 text-info"></i>
                    Dana akan langsung dipotong dari saldo Flip for Business dan dikirimkan ke rekening tujuan.
                </div>
            </div>
            <div class="modal-footer bg-white py-3 px-4" style="border-top: 1px solid #e2e8f0;">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal" style="border-radius: 8px;">Batal</button>
                <button type="button" class="btn btn-success btn-sm font-weight-bold" id="btn-confirm-exec" onclick="submitExecuteNow()" style="border-radius: 8px;">
                    <i class="feather icon-check mr-1"></i> Ya, Eksekusi Sekarang
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentExecId = 0;

function formatRupiah(num) {
    num = parseInt(num, 10);
    if (isNaN(num) || num < 0) { num = 0; }
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function formatRupiahInput(el) {
    let raw = el.value.replace(/[^0-9]/g, '');
    el.value = raw ? formatRupiah(raw) : '';
}

function openAddModal() {
    $('#form-id').val(0);
    $('#formAutoPayment')[0].reset();
    $('#modalPaymentFormLabel').html('<i class="feather icon-repeat mr-2 text-primary"></i>Tambah Jadwal Pembayaran');
    $('#inquire-feedback').hide().text('');
    $('#form-is-active').prop('checked', true);
    $('#modalPaymentForm').modal('show');
}

function openEditModal(item) {
    $('#form-id').val(item.id);
    $('#form-name').val(item.name);
    $('#form-category').val(item.category);
    $('#form-amount').val(formatRupiah(parseInt(item.amount, 10)));
    $('#form-execution-day').val(item.execution_day);
    $('#form-bank-code').val(item.bank_code);
    $('#form-account-number').val(item.account_number);
    $('#form-recipient-name').val(item.recipient_name || '');
    $('#form-notes').val(item.notes || '');
    $('#form-is-active').prop('checked', parseInt(item.is_active, 10) === 1);
    $('#inquire-feedback').hide().text('');
    $('#modalPaymentFormLabel').html('<i class="feather icon-edit mr-2 text-primary"></i>Edit Jadwal Pembayaran');
    $('#modalPaymentForm').modal('show');
}

function checkAccountInquiry() {
    const bankCode = $('#form-bank-code').val();
    const accNum = $('#form-account-number').val().replace(/[^0-9]/g, '');
    const btn = $('#btn-inquire-acc');
    const feedback = $('#inquire-feedback');

    if (!bankCode) {
        toastr.warning('Pilih bank terlebih dahulu.');
        return;
    }
    if (!accNum) {
        toastr.warning('Masukkan nomor rekening tujuan.');
        return;
    }

    btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');
    feedback.hide().removeClass('text-success text-danger');

    const csrfName = '<?= csrf_token() ?>';
    const csrfVal = $('#csrf_token_field').val();
    const postData = { bank_code: bankCode, account_number: accNum };
    postData[csrfName] = csrfVal;

    $.post('<?= site_url('erp/auto-payments/inquire') ?>', postData, function(res) {
        btn.prop('disabled', false).html('<i class="feather icon-search"></i> Cek');
        if (res.csrf_hash) {
            $('#csrf_token_field').val(res.csrf_hash);
        }

        if (res.status && res.account_holder) {
            $('#form-recipient-name').val(res.account_holder);
            feedback.addClass('text-success').text('Ditemukan: ' + res.account_holder).show();
            toastr.success('Rekening valid: ' + res.account_holder);
        } else {
            feedback.addClass('text-danger').text(res.message || 'Rekening tidak ditemukan').show();
            toastr.error(res.message || 'Gagal mengecek rekening');
        }
    }, 'json').fail(function() {
        btn.prop('disabled', false).html('<i class="feather icon-search"></i> Cek');
        toastr.error('Koneksi ke server Flip gagal.');
    });
}

function saveSchedule(e) {
    e.preventDefault();
    const btn = $('#btn-submit-form');
    btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin mr-1"></i> Menyimpan...');

    const form = $('#formAutoPayment')[0];
    const formData = new FormData(form);

    $.ajax({
        url: '<?= site_url('erp/auto-payments/save') ?>',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(res) {
            btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan Jadwal');
            if (res.csrf_hash) $('#csrf_token_field').val(res.csrf_hash);

            if (res.status) {
                toastr.success(res.message);
                $('#modalPaymentForm').modal('hide');
                setTimeout(() => location.reload(), 700);
            } else {
                toastr.error(res.message || 'Gagal menyimpan.');
            }
        },
        error: function() {
            btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan Jadwal');
            toastr.error('Terjadi kesalahan jaringan.');
        }
    });
}

function toggleStatus(id) {
    const csrfName = '<?= csrf_token() ?>';
    const csrfVal = $('#csrf_token_field').val();
    const postData = {};
    postData[csrfName] = csrfVal;

    $.post('<?= site_url('erp/auto-payments/toggle') ?>/' + id, postData, function(res) {
        if (res.csrf_hash) $('#csrf_token_field').val(res.csrf_hash);
        if (res.status) {
            toastr.success(res.message);
        } else {
            toastr.error(res.message || 'Gagal mengubah status.');
        }
    }, 'json').fail(() => toastr.error('Gagal terhubung ke server.'));
}

function deleteSchedule(id, name) {
    if (!confirm('Hapus jadwal pengeluaran "' + name + '"?\nData yang dihapus tidak dapat dikembalikan.')) {
        return;
    }

    const csrfName = '<?= csrf_token() ?>';
    const csrfVal = $('#csrf_token_field').val();
    const postData = {};
    postData[csrfName] = csrfVal;

    $.post('<?= site_url('erp/auto-payments/delete') ?>/' + id, postData, function(res) {
        if (res.csrf_hash) $('#csrf_token_field').val(res.csrf_hash);
        if (res.status) {
            toastr.success(res.message);
            setTimeout(() => location.reload(), 600);
        } else {
            toastr.error(res.message || 'Gagal menghapus.');
        }
    }, 'json').fail(() => toastr.error('Gagal terhubung ke server.'));
}

function openExecuteModal(item) {
    currentExecId = item.id;
    $('#exec-title').text(item.name);
    $('#exec-amount').text('Rp ' + formatRupiah(parseInt(item.amount, 10)));
    $('#exec-desc').text(item.bank_code.toUpperCase() + ' - ' + item.account_number + ' (a.n. ' + (item.recipient_name || '-') + ')');
    $('#modalExecuteNow').modal('show');
}

function submitExecuteNow() {
    if (!currentExecId) return;
    const btn = $('#btn-confirm-exec');
    btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin mr-1"></i> Memproses Flip...');

    const csrfName = '<?= csrf_token() ?>';
    const csrfVal = $('#csrf_token_field').val();
    const postData = {};
    postData[csrfName] = csrfVal;

    $.post('<?= site_url('erp/auto-payments/execute-now') ?>/' + currentExecId, postData, function(res) {
        btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> Ya, Eksekusi Sekarang');
        if (res.csrf_hash) $('#csrf_token_field').val(res.csrf_hash);

        if (res.status) {
            toastr.success(res.message || 'Pembayaran berhasil diproses!');
            $('#modalExecuteNow').modal('hide');
            setTimeout(() => location.reload(), 1000);
        } else {
            toastr.error(res.message || 'Eksekusi pembayaran gagal.');
        }
    }, 'json').fail(function() {
        btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> Ya, Eksekusi Sekarang');
        toastr.error('Koneksi terputus saat eksekusi pembayaran.');
    });
}

function triggerProcessToday() {
    if (!confirm('Proses seluruh pembayaran otomatis yang jatuh tempo hari ini (Tanggal <?= (int)date('j') ?>)?')) {
        return;
    }

    $.get('<?= site_url('erp/auto-payments/cron') ?>', function(res) {
        if (res.processed !== undefined) {
            toastr.success(res.message || 'Proses selesai.');
            setTimeout(() => location.reload(), 1000);
        } else {
            toastr.info('Hasil: ' + JSON.stringify(res));
        }
    }, 'json').fail(() => toastr.error('Gagal menjalankan proses jadwal hari ini.'));
}

// Filter tabel jadwal
$(document).ready(function() {
    function filterSchedules() {
        const q = $('#filter-schedule-search').val().toLowerCase();
        const cat = $('#filter-schedule-category').val();

        $('#table-schedules tbody tr').each(function() {
            const rowCat = $(this).data('category') || '';
            const rowSearch = $(this).data('search') || '';

            const matchCat = (!cat || rowCat === cat);
            const matchSearch = (!q || rowSearch.indexOf(q) !== -1);

            if (matchCat && matchSearch) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    }

    $('#filter-schedule-search').on('input', filterSchedules);
    $('#filter-schedule-category').on('change', filterSchedules);
});
</script>
