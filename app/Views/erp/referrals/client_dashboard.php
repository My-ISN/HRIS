<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$SystemModel = new SystemModel();
$UsersModel  = new UsersModel();

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'] ?? 0)->first();
?>

<style>
/* Stat Cards Styles - Sesuai benchmark Views/erp/bugs */
.exp-stat-card {
  background: #fff;
  border-radius: 12px;
  padding: 16px 20px;
  box-shadow: 0 1px 5px rgba(0,0,0,.07);
  border: none;
  height: 100%;
}
.exp-stat-label {
  font-size: 11px;
  color: #8492a6;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: .5px;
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

/* Custom Table & Badge */
.table-ref th {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: .5px;
  font-weight: 700;
  color: #475569;
  background: #f8fafc;
  border-top: none;
}
.table-ref td {
  font-size: 13px;
  vertical-align: middle;
}
.code-chip {
  font-family: monospace;
  font-size: 13px;
  font-weight: 700;
  color: #1890ff;
  background: #f0f7ff;
  border: 1px solid #bae0ff;
  padding: 4px 10px;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.share-input-box {
  background: #f8fafc;
  border: 1.5px solid #e2e8f0;
  border-radius: 8px;
  font-family: monospace;
  font-size: 13px;
  color: #334155;
  font-weight: 600;
}
.step-badge {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #1890ff;
  color: #fff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 12px;
  flex-shrink: 0;
}
</style>

<!-- Header & Title -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div>
        <h4 class="mb-1" style="font-weight:700;color:#1e293b;">
          <i class="feather icon-award text-primary mr-2"></i>Program Referral & Fee Komisi
        </h4>
        <p class="text-muted mb-0" style="font-size:12.5px;">
          Bagikan link rekomendasi sewa laptop ke rekan atau relasi Anda. Dapatkan komisi fee tunai langsung ke rekening Anda setiap transaksi deal.
        </p>
      </div>
      <div class="d-flex align-items-center gap-2">
        <a href="<?= site_url('erp/desk'); ?>" class="btn btn-outline-secondary btn-sm" style="border-radius:8px;font-weight:600;">
          <i class="feather icon-arrow-left mr-1"></i> Kembali ke Dashboard
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Saldo Siap Ditarik Card -->
<div class="row mb-3">
  <div class="col-12">
    <div class="card" style="border-radius:12px;border:none;background:linear-gradient(135deg, #1e293b 0%, #0f172a 100%);color:#fff;box-shadow:0 4px 15px rgba(15,23,42,0.15);">
      <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between" style="gap:16px;">
        <div>
          <span style="font-size:12px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:#94a3b8;display:block;margin-bottom:4px;">
            <i class="feather icon-zap text-warning mr-1"></i> Saldo Komisi Siap Ditarik
          </span>
          <div style="font-size:28px;font-weight:800;color:#22c55e;line-height:1.2;">
            Rp <?= number_format($available_balance ?? 0, 0, ',', '.') ?>
          </div>
          <small style="color:#cbd5e1;font-size:12px;">
            <?php if (($available_balance ?? 0) > 0): ?>
              Saldo komisi bersih dari transaksi sewa yang telah lunas siap ditransfer langsung ke rekening Anda.
            <?php else: ?>
              Komisi otomatis aktif dan siap ditarik begitu invoice sewa teman/relasi Anda diverifikasi lunas.
            <?php endif; ?>
          </small>
        </div>
        <div class="d-flex align-items-center" style="gap:10px;">
          <?php if (($available_balance ?? 0) > 0): ?>
            <button type="button" class="btn btn-success btn-lg" onclick="openPayoutModal()" style="border-radius:10px;font-weight:700;font-size:14px;padding:12px 24px;box-shadow:0 4px 12px rgba(34,197,94,0.3);background:#22c55e;border-color:#22c55e;">
              <i class="feather icon-arrow-down-circle mr-2"></i> Tarik Dana Komisi via Flip
            </button>
          <?php else: ?>
            <button type="button" class="btn btn-secondary btn-lg" disabled style="border-radius:10px;font-weight:700;font-size:14px;padding:12px 24px;opacity:0.6;cursor:not-allowed;">
              <i class="feather icon-lock mr-2"></i> Saldo Belum Tersedia
            </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards (exp-stat-card) -->
<div class="row mb-3">
  <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Fee Diperoleh</div>
      <div class="exp-stat-value text-primary">Rp <?= number_format($total_commission, 0, ',', '.'); ?></div>
      <div class="exp-stat-sub">Akumulasi komisi seluruh transaksi</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Fee Menunggu Pencairan</div>
      <div class="exp-stat-value" style="color:#ffa940;">Rp <?= number_format($commission_pending, 0, ',', '.'); ?></div>
      <div class="exp-stat-sub">Sewa aktif / menunggu verifikasi pembayaran</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Fee Sudah Ditransfer</div>
      <div class="exp-stat-value" style="color:#22c55e;">Rp <?= number_format($commission_paid, 0, ',', '.'); ?></div>
      <div class="exp-stat-sub">Telah dicairkan ke rekening Anda</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Deal Sewa Teman</div>
      <div class="exp-stat-value text-primary"><?= $total_closing ?> <span style="font-size:14px;color:#8492a6;font-weight:500;">/ <?= $total_leads ?> Teman</span></div>
      <div class="exp-stat-sub">Transaksi sewa berhasil disetujui</div>
    </div>
  </div>
</div>

<!-- Main Row: Link Share Box & Rekening Bank -->
<div class="row mb-3">
  <!-- Link Sharing Box -->
  <div class="col-lg-7 col-md-12 mb-3">
    <div class="card h-100" style="border-radius:12px;border:none;box-shadow:0 1px 5px rgba(0,0,0,.07);">
      <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #f1f5f9;">
        <h5 class="m-0 font-weight-bold" style="font-size:15px;color:#1e293b;">
          <i class="feather icon-share-2 text-primary mr-2"></i>Bagikan Link Referral Anda
        </h5>
        <span class="code-chip">
          <i class="feather icon-tag"></i> <?= esc($referrer['referral_code']) ?>
        </span>
      </div>
      <div class="card-body">
        <p class="text-muted mb-2" style="font-size:13px;">
          Bagikan link khusus berikut kepada rekan kerja, teman, atau perusahaan relasi Anda. Setiap mereka mengajukan sewa dan disetujui, Anda otomatis memperoleh <strong>komisi fee <?= (float)($referrer['commission_rate'] ?? 7.00) ?>%</strong> dari nilai transaksi sewa!
        </p>

        <div class="form-group mb-3">
          <label style="font-size:12px;font-weight:700;color:#475569;text-transform:uppercase;">Link Rekomendasi Sewa (Bebas /public):</label>
          <div class="input-group">
            <input type="text" id="referralShareLink" class="form-control share-input-box" value="<?= esc($share_url); ?>" readonly>
            <div class="input-group-append">
              <button class="btn btn-primary" type="button" onclick="copyReferralLink()" style="font-weight:600;padding:0 18px;">
                <i class="feather icon-copy mr-1"></i> Salin Link
              </button>
            </div>
          </div>
          <small class="text-muted mt-1 d-block" style="font-size:11.5px;">
            Link ramah dan langsung membuka formulir sewa resmi Istana Komputer dengan kode referral Anda terkunci otomatis.
          </small>
        </div>

        <div class="d-flex align-items-center flex-wrap gap-2" style="gap:10px;">
          <?php
            $waText = "Halo! Jika sedang butuh sewa laptop harian, bulanan, atau tahunan untuk kantor, kerja, atau event, cek pilihan unit terlengkap di Istana Komputer via link rekomendasi saya ya:\n\n" . $share_url . "\n\nSpesifikasi lengkap, proses cepat & bergaransi!";
            $waUrl = 'https://api.whatsapp.com/send?text=' . rawurlencode($waText);
          ?>
          <a href="<?= $waUrl; ?>" target="_blank" class="btn btn-success" style="border-radius:8px;font-weight:600;padding:8px 16px;background:#22c55e;border-color:#22c55e;">
            <i class="feather icon-message-circle mr-1"></i> Bagikan ke WhatsApp
          </a>
          <button type="button" class="btn btn-outline-primary" onclick="showQrModal()" style="border-radius:8px;font-weight:600;padding:8px 16px;">
            <i class="feather icon-maximize mr-1"></i> Tampilkan Barcode / QR Code
          </button>
          <button type="button" class="btn btn-outline-secondary" onclick="downloadQrCode()" style="border-radius:8px;font-weight:600;padding:8px 16px;">
            <i class="feather icon-download mr-1"></i> Unduh Barcode
          </button>
          <button type="button" class="btn btn-outline-info" onclick="shareBarcode()" style="border-radius:8px;font-weight:600;padding:8px 16px;">
            <i class="feather icon-share mr-1"></i> Share Barcode
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Info Rekening Bank Pencairan Fee -->
  <div class="col-lg-5 col-md-12 mb-3">
    <div class="card h-100" style="border-radius:12px;border:none;box-shadow:0 1px 5px rgba(0,0,0,.07);">
      <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #f1f5f9;">
        <h5 class="m-0 font-weight-bold" style="font-size:15px;color:#1e293b;">
          <i class="feather icon-credit-card text-primary mr-2"></i>Rekening Penerima Fee
        </h5>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="openBankModal()" style="border-radius:6px;font-weight:600;font-size:11.5px;">
          <i class="feather icon-edit-2 mr-1"></i> Ubah Rekening
        </button>
      </div>
      <div class="card-body">
        <p class="text-muted mb-3" style="font-size:12.5px;">
          Komisi fee referral akan ditransfer langsung oleh tim keuangan ke rekening bank yang Anda cantumkan di bawah ini:
        </p>

        <div style="background:#f8fafc;border-radius:8px;padding:14px;border:1px solid #e2e8f0;">
          <div class="mb-2">
            <span style="font-size:11px;color:#8492a6;font-weight:600;text-transform:uppercase;display:block;">Nama Bank</span>
            <span style="font-size:14px;font-weight:700;color:#1e293b;" id="disp_bank_name">
              <?= esc($referrer['bank_name'] ?: 'Belum diatur'); ?>
            </span>
          </div>
          <div class="mb-2">
            <span style="font-size:11px;color:#8492a6;font-weight:600;text-transform:uppercase;display:block;">Nomor Rekening</span>
            <span style="font-size:15px;font-weight:700;color:#1890ff;letter-spacing:1px;" id="disp_bank_number">
              <?= esc($referrer['bank_account_number'] ?: '-'); ?>
            </span>
          </div>
          <div>
            <span style="font-size:11px;color:#8492a6;font-weight:600;text-transform:uppercase;display:block;">Atas Nama Rekening</span>
            <span style="font-size:13px;font-weight:600;color:#334155;" id="disp_bank_holder">
              <?= esc($referrer['bank_account_holder'] ?: '-'); ?>
            </span>
          </div>
        </div>

        <?php if (empty($referrer['bank_account_number'])): ?>
          <div class="alert alert-warning py-2 px-3 mt-3 mb-0" style="font-size:12px;border-radius:6px;">
            <i class="feather icon-alert-circle mr-1"></i> Anda belum mengatur nomor rekening. Klik tombol <strong>Ubah Rekening</strong> agar fee dapat dicairkan.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Table: Riwayat Teman & Rincian Fee -->
<div class="card mb-4" style="border-radius:12px;border:none;box-shadow:0 1px 5px rgba(0,0,0,.07);">
  <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="border-bottom:1px solid #f1f5f9;">
    <div>
      <h5 class="m-0 font-weight-bold" style="font-size:15px;color:#1e293b;">
        <i class="feather icon-list text-primary mr-2"></i>Daftar Teman & Pemantauan Fee
      </h5>
      <small class="text-muted">Pantau status transaksi sewa rekan Anda dan nominal fee yang Anda dapatkan.</small>
    </div>
    <span class="badge badge-light-primary" style="font-weight:700;font-size:12px;padding:6px 12px;border-radius:6px;">
      Total: <?= count($transactions); ?> Transaksi
    </span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-ref mb-0">
        <thead>
          <tr>
            <th style="width:45px;" class="text-center">No</th>
            <th>Tanggal</th>
            <th>Nama Rekan / Teman</th>
            <th>No. Invoice / Order</th>
            <th>Nilai Sewa</th>
            <th>Fee Komisi Anda</th>
            <th>Status Sewa</th>
            <th>Status Pembayaran Fee</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($transactions)): ?>
            <?php foreach ($transactions as $idx => $row): ?>
              <?php
                // Status Sewa Badge
                $stg = strtolower($row['stage'] ?? ($row['rent_status'] ?? 'sewa'));
                if (in_array($stg, ['selesai', 'completed', 'done'])) {
                    $stgBadge = '<span class="badge badge-light-success" style="font-weight:700;padding:4px 8px;border-radius:4px;"><i class="feather icon-check mr-1"></i>Selesai</span>';
                } elseif (in_array($stg, ['batal', 'cancelled', 'masalah'])) {
                    $stgBadge = '<span class="badge badge-light-danger" style="font-weight:700;padding:4px 8px;border-radius:4px;"><i class="feather icon-x mr-1"></i>Batal</span>';
                } else {
                    $stgBadge = '<span class="badge badge-light-primary" style="font-weight:700;padding:4px 8px;border-radius:4px;"><i class="feather icon-clock mr-1"></i>Sewa Aktif</span>';
                }

                // Status Fee Badge
                $commSt = strtolower($row['commission_status'] ?? 'pending');
                if ($commSt === 'paid') {
                    $feeBadge = '<span class="badge badge-success" style="font-weight:700;padding:5px 10px;border-radius:6px;background:#22c55e;"><i class="feather icon-check-circle mr-1"></i>Sudah Ditransfer</span>';
                } elseif ($commSt === 'cancelled') {
                    $feeBadge = '<span class="badge badge-danger" style="font-weight:700;padding:5px 10px;border-radius:6px;background:#ff4d4f;"><i class="feather icon-x-circle mr-1"></i>Dibatalkan</span>';
                } else {
                    $feeBadge = '<span class="badge badge-warning" style="font-weight:700;padding:5px 10px;border-radius:6px;background:#ffa940;color:#fff;"><i class="feather icon-clock mr-1"></i>Menunggu Pencairan</span>';
                }

                $clientName = $row['referred_client_name'] ?: ($row['rent_client_name'] ?: 'Rekan #' . $row['id']);
                $invNo = $row['order_number'] ?: ($row['rent_invoice'] ?: '-');
                $deal = (float)($row['deal_amount'] ?? 0);
                $comm = (float)($row['commission_amount'] ?? 0);
                $dateStr = !empty($row['created_at']) ? date('d M Y, H:i', strtotime($row['created_at'])) : '-';
              ?>
              <tr>
                <td class="text-center font-weight-bold" style="color:#8492a6;"><?= $idx + 1; ?></td>
                <td>
                  <span style="font-weight:600;color:#334155;"><?= $dateStr; ?></span>
                </td>
                <td>
                  <div style="font-weight:700;color:#1e293b;"><?= esc($clientName); ?></div>
                  <?php if (!empty($row['lead_phone']) || !empty($row['rent_client_phone'])): ?>
                    <small class="text-muted"><i class="feather icon-phone mr-1"></i><?= esc($row['lead_phone'] ?: $row['rent_client_phone']); ?></small>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge badge-light-secondary font-weight-bold" style="font-family:monospace;font-size:12px;"><?= esc($invNo); ?></span>
                </td>
                <td>
                  <span style="font-weight:600;color:#475569;">Rp <?= number_format($deal, 0, ',', '.'); ?></span>
                </td>
                <td>
                  <span style="font-weight:800;font-size:14px;color:#22c55e;">Rp <?= number_format($comm, 0, ',', '.'); ?></span>
                </td>
                <td><?= $stgBadge; ?></td>
                <td><?= $feeBadge; ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="8" class="text-center py-5">
                <div class="text-muted">
                  <i class="feather icon-users" style="font-size:36px;color:#cbd5e1;display:block;margin-bottom:8px;"></i>
                  <h6 style="font-weight:700;color:#64748b;">Belum Ada Transaksi Referral</h6>
                  <p style="font-size:12.5px;max-width:400px;margin:0 auto 12px;">
                    Mulai bagikan link referral Anda ke teman dan relasi bisnis. Begitu ada yang mengajukan sewa, rincian komisi akan otomatis tercatat di sini.
                  </p>
                  <button type="button" class="btn btn-primary btn-sm" onclick="copyReferralLink()" style="font-weight:600;border-radius:6px;">
                    <i class="feather icon-copy mr-1"></i> Salin Link Referral
                  </button>
                </div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Tabel Riwayat Penarikan Dana Komisi -->
<div class="card mb-4" style="border-radius:12px;border:none;box-shadow:0 1px 5px rgba(0,0,0,.07);background:#fff;">
  <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #f1f5f9;">
    <h5 class="m-0 font-weight-bold" style="font-size:15px;color:#1e293b;">
      <i class="feather icon-clock text-primary mr-2"></i>Riwayat Penarikan Dana Komisi via Flip
    </h5>
    <span class="badge badge-light-secondary" style="font-size:11.5px;padding:5px 10px;border-radius:6px;">
      <?= count($payouts ?? []) ?> Pengajuan
    </span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0" style="font-size:13px;">
        <thead style="background:#f8fafc;border-bottom:1px solid #edf2f7;color:#64748b;font-size:11.5px;text-transform:uppercase;">
          <tr>
            <th style="padding:12px 18px;">Waktu</th>
            <th>Kode Penarikan</th>
            <th>Nominal</th>
            <th>Rekening Tujuan</th>
            <th>Status</th>
            <th>Keterangan / Struk</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($payouts)): ?>
            <?php foreach ($payouts as $p): ?>
              <?php
                $stBadge = '<span class="badge badge-warning">Menunggu ACC</span>';
                if ($p['status'] === 'success' || $p['status'] === 'approved') {
                    $stBadge = '<span class="badge badge-success">Berhasil Ditransfer</span>';
                } elseif ($p['status'] === 'processing_flip') {
                    $stBadge = '<span class="badge badge-info">Diproses Flip</span>';
                } elseif ($p['status'] === 'rejected') {
                    $stBadge = '<span class="badge badge-danger">Ditolak</span>';
                } elseif ($p['status'] === 'failed') {
                    $stBadge = '<span class="badge badge-danger">Gagal</span>';
                }
              ?>
              <tr>
                <td style="padding:12px 18px;color:#64748b;font-size:12px;">
                  <?= date('d M Y H:i', strtotime($p['requested_at'] ?? $p['created_at'])) ?>
                </td>
                <td style="font-weight:700;color:#1e293b;"><?= esc($p['payout_code']) ?></td>
                <td style="font-weight:800;color:#22c55e;">Rp <?= number_format($p['amount'], 0, ',', '.') ?></td>
                <td>
                  <span style="font-weight:600;color:#1e293b;"><?= esc($p['bank_name']) ?></span> - <?= esc($p['account_number']) ?><br>
                  <small class="text-muted">a.n. <?= esc($p['account_holder_name']) ?></small>
                </td>
                <td><?= $stBadge ?></td>
                <td>
                  <?php if (!empty($p['flip_receipt_url'])): ?>
                    <a href="<?= esc($p['flip_receipt_url']) ?>" target="_blank" class="btn btn-outline-success btn-sm" style="font-size:11px;padding:3px 8px;border-radius:6px;">
                      <i class="feather icon-file-text mr-1"></i> Struk Flip
                    </a>
                  <?php else: ?>
                    <small class="text-muted"><?= esc($p['notes'] ?? '-') ?></small>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="text-center py-4 text-muted" style="font-size:12.5px;">
                Belum ada riwayat penarikan dana komisi.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Card Edukasi: Cara Kerja Program Referral -->
<div class="card mb-4" style="border-radius:12px;border:none;box-shadow:0 1px 5px rgba(0,0,0,.07);background:#fff;">
  <div class="card-header bg-white py-3" style="border-bottom:1px solid #f1f5f9;">
    <h5 class="m-0 font-weight-bold" style="font-size:15px;color:#1e293b;">
      <i class="feather icon-help-circle text-primary mr-2"></i>Cara Kerja Program Referral & Komisi
    </h5>
  </div>
  <div class="card-body">
    <div class="row">
      <div class="col-md-4 mb-3">
        <div class="d-flex align-items-start gap-3">
          <div class="step-badge mr-3">1</div>
          <div>
            <h6 style="font-weight:700;color:#1e293b;margin-bottom:4px;">Bagikan Link / QR</h6>
            <p class="text-muted mb-0" style="font-size:12.5px;">
              Salin link sewa Anda atau bagikan melalui WhatsApp kepada teman, rekan kantor, atau relasi bisnis yang membutuhkan laptop.
            </p>
          </div>
        </div>
      </div>
      <div class="col-md-4 mb-3">
        <div class="d-flex align-items-start gap-3">
          <div class="step-badge mr-3">2</div>
          <div>
            <h6 style="font-weight:700;color:#1e293b;margin-bottom:4px;">Teman Anda Menyewa</h6>
            <p class="text-muted mb-0" style="font-size:12.5px;">
              Teman Anda mengisi permohonan sewa melalui link tersebut. Kode referral Anda akan otomatis terpasang dan terkunci di sistem kami.
            </p>
          </div>
        </div>
      </div>
      <div class="col-md-4 mb-3">
        <div class="d-flex align-items-start gap-3">
          <div class="step-badge mr-3">3</div>
          <div>
            <h6 style="font-weight:700;color:#1e293b;margin-bottom:4px;">Terima Fee Tunai</h6>
            <p class="text-muted mb-0" style="font-size:12.5px;">
              Setelah transaksi disetujui dan dibayar, tim kami akan mentransfer fee komisi Anda langsung ke rekening bank yang Anda daftarkan.
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal: Tarik Dana Komisi via Flip -->
<div class="modal fade" id="modalPayout" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:12px;border:none;">
      <div class="modal-header bg-white" style="border-bottom:1px solid #f1f5f9;">
        <h5 class="modal-title font-weight-bold" style="color:#1e293b;font-size:15px;">
          <i class="feather icon-arrow-down-circle text-success mr-2"></i>Tarik Dana Komisi via Flip
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form id="formRequestPayout" onsubmit="handlePayoutSubmit(event)">
        <div class="modal-body">
          <div class="alert alert-info py-2 px-3 mb-3" style="font-size:12.5px;border-radius:8px;">
            <i class="feather icon-info mr-1"></i> Penarikan dana akan diverifikasi via <strong>Flip Disbursement</strong> dan ditransfer langsung ke rekening Anda setelah persetujuan 1-klik Owner.
          </div>

          <div class="form-group mb-3">
            <label style="font-size:12px;font-weight:700;color:#475569;">Saldo Siap Tarik Saat Ini</label>
            <div style="font-size:22px;font-weight:800;color:#22c55e;">
              Rp <?= number_format($available_balance ?? 0, 0, ',', '.') ?>
            </div>
          </div>

          <div class="form-group mb-3">
            <label style="font-size:12px;font-weight:700;color:#475569;">Jumlah Penarikan (Rp) <span class="text-danger">*</span></label>
            <input type="number" name="amount" id="modal_payout_amount" class="form-control" value="<?= (int)($available_balance ?? 0) ?>" min="10000" max="<?= (int)($available_balance ?? 0) ?>" required style="border-radius:8px;font-size:15px;font-weight:700;">
            <small class="text-muted">Minimal penarikan Rp 10.000. Maksimal Rp <?= number_format($available_balance ?? 0, 0, ',', '.') ?></small>
          </div>

          <div style="background:#f8fafc;border-radius:8px;padding:12px;border:1px solid #e2e8f0;" class="mb-3">
            <span style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;display:block;margin-bottom:6px;">Rekening Tujuan Penerima</span>
            <div style="font-size:13px;color:#1e293b;font-weight:600;">
              Bank: <span id="payout_bank_name"><?= esc($referrer['bank_name'] ?? '-') ?></span><br>
              No. Rekening: <span id="payout_bank_number"><?= esc($referrer['bank_account_number'] ?? '-') ?></span><br>
              Atas Nama: <span id="payout_bank_holder"><?= esc($referrer['bank_account_holder'] ?? '-') ?></span>
            </div>
            <?php if (empty($referrer['bank_name']) || empty($referrer['bank_account_number'])): ?>
              <div class="text-danger mt-2" style="font-size:11.5px;">
                <i class="feather icon-alert-circle mr-1"></i> Rekening Anda belum lengkap. Silakan klik tombol "Ubah Rekening" terlebih dahulu.
              </div>
            <?php endif; ?>
          </div>
        </div>
        <div class="modal-footer bg-white" style="border-top:1px solid #f1f5f9;">
          <button type="button" class="btn btn-light" data-dismiss="modal" style="border-radius:8px;font-weight:600;">Batal</button>
          <button type="submit" id="btnSubmitPayout" class="btn btn-success" style="border-radius:8px;font-weight:600;background:#22c55e;border-color:#22c55e;" <?= (empty($referrer['bank_name']) || empty($referrer['bank_account_number']) || ($available_balance ?? 0) <= 0) ? 'disabled' : '' ?>>
            <i class="feather icon-check-circle mr-1"></i> Kirim Pengajuan Tarik Dana
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: Ubah Rekening Bank -->
<div class="modal fade" id="modalBank" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:12px;border:none;">
      <div class="modal-header bg-white" style="border-bottom:1px solid #f1f5f9;">
        <h5 class="modal-title font-weight-bold" style="color:#1e293b;font-size:15px;">
          <i class="feather icon-credit-card text-primary mr-2"></i>Ubah Rekening Penerima Fee
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form id="formUpdateBank" onsubmit="handleBankSubmit(event)">
        <div class="modal-body">
          <div class="form-group mb-3">
            <label style="font-size:12px;font-weight:700;color:#475569;">Nama Bank <span class="text-danger">*</span></label>
            <select name="bank_name" id="modal_bank_name" class="form-control" required style="border-radius:8px;">
              <?= view('erp/referrals/_bank_options', ['selected' => $referrer['bank_name'] ?? '']) ?>
            </select>
          </div>
          <div class="form-group mb-3">
            <label style="font-size:12px;font-weight:700;color:#475569;">Nomor Rekening <span class="text-danger">*</span></label>
            <input type="text" name="bank_account_number" id="modal_bank_number" class="form-control" placeholder="Contoh: 1234567890" value="<?= esc($referrer['bank_account_number'] ?? ''); ?>" required style="border-radius:8px;">
          </div>
          <div class="form-group mb-2">
            <label style="font-size:12px;font-weight:700;color:#475569;">Atas Nama Rekening <span class="text-danger">*</span></label>
            <input type="text" name="bank_account_holder" id="modal_bank_holder" class="form-control" placeholder="Nama pemilik rekening sesuai buku tabungan" value="<?= esc($referrer['bank_account_holder'] ?? ''); ?>" required style="border-radius:8px;">
          </div>
        </div>
        <div class="modal-footer bg-white" style="border-top:1px solid #f1f5f9;">
          <button type="button" class="btn btn-light" data-dismiss="modal" style="border-radius:8px;font-weight:600;">Batal</button>
          <button type="submit" id="btnSaveBank" class="btn btn-primary" style="border-radius:8px;font-weight:600;">
            <i class="feather icon-save mr-1"></i> Simpan Rekening
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: Tampilkan Barcode / QR Code -->
<div class="modal fade" id="modalQr" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
    <div class="modal-content text-center" style="border-radius:12px;border:none;">
      <div class="modal-header bg-white pb-0" style="border-bottom:none;">
        <h5 class="modal-title font-weight-bold" style="color:#1e293b;font-size:14px;width:100%;">
          Barcode / QR Code Referral
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="position:absolute;right:15px;top:15px;">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body py-3">
        <p class="text-muted mb-3" style="font-size:12px;">
          Arahkan kamera smartphone rekan Anda untuk langsung membuka formulir sewa dengan kode referral Anda:
        </p>
        <div style="background:#fff;padding:12px;display:inline-block;border:1px solid #e2e8f0;border-radius:8px;">
          <img src="<?= esc($qr_url); ?>" id="qrImageElement" alt="Barcode Referral" style="width:200px;height:200px;display:block;">
        </div>
        <div class="mt-2">
          <span class="code-chip"><?= esc($referrer['referral_code']) ?></span>
        </div>
      </div>
      <div class="modal-footer bg-white pt-0 pb-3 justify-content-center flex-column" style="border-top:none;gap:8px;">
        <div class="d-flex w-100" style="gap:8px;">
          <button type="button" class="btn btn-primary btn-sm flex-fill" onclick="downloadQrCode()" style="border-radius:6px;font-weight:600;">
            <i class="feather icon-download mr-1"></i> Unduh
          </button>
          <button type="button" class="btn btn-outline-primary btn-sm flex-fill" onclick="shareBarcode()" style="border-radius:6px;font-weight:600;">
            <i class="feather icon-share mr-1"></i> Bagikan
          </button>
        </div>
        <button type="button" class="btn btn-secondary btn-sm w-100" data-dismiss="modal" style="border-radius:6px;font-weight:600;">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Toast Container -->
<div id="referralToast" style="position:fixed;bottom:20px;right:20px;z-index:99999;display:none;">
  <div style="background:#1e293b;color:#fff;padding:12px 20px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,.15);font-size:13px;display:flex;align-items:center;gap:10px;">
    <i class="feather icon-check-circle" style="color:#22c55e;"></i>
    <span id="referralToastMsg">Link berhasil disalin!</span>
  </div>
</div>

<script>
function showToast(msg) {
  var toast = document.getElementById('referralToast');
  var toastMsg = document.getElementById('referralToastMsg');
  if (toast && toastMsg) {
    toastMsg.innerText = msg;
    toast.style.display = 'block';
    setTimeout(function() {
      toast.style.display = 'none';
    }, 3000);
  }
}

function copyReferralLink() {
  var input = document.getElementById('referralShareLink');
  if (!input) return;
  input.select();
  input.setSelectionRange(0, 99999);
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(input.value).then(function() {
      showToast('Link referral berhasil disalin ke clipboard!');
    }).catch(function() {
      document.execCommand('copy');
      showToast('Link referral berhasil disalin!');
    });
  } else {
    document.execCommand('copy');
    showToast('Link referral berhasil disalin!');
  }
}

function openBankModal() {
  $('#modalBank').modal('show');
}

function showQrModal() {
  $('#modalQr').modal('show');
}

function downloadQrCode() {
  var url = '<?= esc($qr_url, 'js'); ?>';
  var a = document.createElement('a');
  a.href = url;
  a.target = '_blank';
  a.download = 'barcode-referral-<?= esc($referrer['referral_code'], 'js'); ?>.png';
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  showToast('Mengunduh Barcode / QR Code...');
}

function shareBarcode() {
  var shareUrl = '<?= esc($share_url, 'js'); ?>';
  var shareText = 'Sewa laptop berkualitas di Istana Komputer via rekomendasi saya (Kode: <?= esc($referrer['referral_code'], 'js'); ?>):\n' + shareUrl;
  if (navigator.share) {
    navigator.share({
      title: 'Rekomendasi Sewa Laptop - Istana Komputer',
      text: shareText,
      url: shareUrl
    }).catch(function() {});
  } else {
    copyReferralLink();
    showToast('Link rekomendasi berhasil disalin!');
  }
}

function handleBankSubmit(e) {
  e.preventDefault();
  var form = document.getElementById('formUpdateBank');
  var btn = document.getElementById('btnSaveBank');
  if (!form) return;

  var bName = document.getElementById('modal_bank_name').value.trim();
  var bNum  = document.getElementById('modal_bank_number').value.trim();
  var bHold = document.getElementById('modal_bank_holder').value.trim();

  if (!bName || !bNum || !bHold) {
    alert('Mohon lengkapi semua kolom rekening bank.');
    return;
  }

  btn.disabled = true;
  btn.innerHTML = '<i class="feather icon-loader mr-1"></i> Menyimpan...';

  var formData = new FormData(form);
  formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

  fetch('<?= site_url("erp/referrals/update-my-bank") ?>', {
    method: 'POST',
    body: formData
  })
  .then(function(res) { return res.json(); })
  .then(function(data) {
    btn.disabled = false;
    btn.innerHTML = '<i class="feather icon-save mr-1"></i> Simpan Rekening';
    if (data.error) {
      alert(data.error);
    } else {
      document.getElementById('disp_bank_name').innerText = bName;
      document.getElementById('disp_bank_number').innerText = bNum;
      document.getElementById('disp_bank_holder').innerText = bHold;
      var payoutBankName = document.getElementById('payout_bank_name');
      var payoutBankNumber = document.getElementById('payout_bank_number');
      var payoutBankHolder = document.getElementById('payout_bank_holder');
      if (payoutBankName) payoutBankName.innerText = bName;
      if (payoutBankNumber) payoutBankNumber.innerText = bNum;
      if (payoutBankHolder) payoutBankHolder.innerText = bHold;
      var btnPayout = document.getElementById('btnSubmitPayout');
      if (btnPayout && <?= (($available_balance ?? 0) > 0) ? 'true' : 'false' ?>) btnPayout.disabled = false;
      $('#modalBank').modal('hide');
      showToast(data.result || 'Rekening bank berhasil diperbarui!');
    }
  })
  .catch(function(err) {
    btn.disabled = false;
    btn.innerHTML = '<i class="feather icon-save mr-1"></i> Simpan Rekening';
    alert('Terjadi kesalahan koneksi.');
  });
}

function openPayoutModal() {
  $('#modalPayout').modal('show');
}

function handlePayoutSubmit(e) {
  e.preventDefault();
  var form = document.getElementById('formRequestPayout');
  var btn = document.getElementById('btnSubmitPayout');
  if (!form) return;

  var amount = parseFloat(document.getElementById('modal_payout_amount').value);
  if (!amount || amount < 10000) {
    alert('Minimal penarikan adalah Rp 10.000');
    return;
  }

  btn.disabled = true;
  btn.innerHTML = '<i class="feather icon-loader mr-1"></i> Mengirim Pengajuan...';

  var formData = new FormData(form);
  formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

  fetch('<?= site_url("erp/referrals/request_payout") ?>', {
    method: 'POST',
    body: formData
  })
  .then(function(res) { return res.json(); })
  .then(function(data) {
    btn.disabled = false;
    btn.innerHTML = '<i class="feather icon-check-circle mr-1"></i> Kirim Pengajuan Tarik Dana';
    if (data.error) {
      alert(data.error);
    } else {
      $('#modalPayout').modal('hide');
      alert(data.result || 'Pengajuan penarikan berhasil dikirim!');
      location.reload();
    }
  })
  .catch(function(err) {
    btn.disabled = false;
    btn.innerHTML = '<i class="feather icon-check-circle mr-1"></i> Kirim Pengajuan Tarik Dana';
    alert('Terjadi kesalahan koneksi.');
  });
}
</script>
