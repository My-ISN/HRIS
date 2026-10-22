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
  font-size: 11px;
  font-weight: 700;
  color: #2563eb;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  padding: 3px 8px;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.btn-sm-action {
  padding: 4px 8px;
  font-size: 12px;
  border-radius: 6px;
}
</style>

<!-- Header & Title -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div>
        <h4 class="mb-1" style="font-weight:700;color:#1e293b;">
          <i class="feather icon-award text-primary mr-2"></i>CRM Referral
        </h4>
        <p class="text-muted mb-0" style="font-size:12.5px;">
          Kelola mitra referral, kode unik, link & QR code, serta pantau leads, closing, dan omzet sewa.
        </p>
      </div>
      <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-primary" onclick="openAddReferrerModal()" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;height:38px;padding:8px 16px;">
          <i class="feather icon-plus mr-1"></i> Tambah Mitra Referral
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards (exp-stat-card) -->
<div class="row mb-3">
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Mitra Referrer</div>
      <div class="exp-stat-value text-primary"><?= number_format($total_referrers, 0, ',', '.') ?></div>
      <div class="exp-stat-sub">Mitra &amp; client aktif</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Leads</div>
      <div class="exp-stat-value text-dark"><?= number_format($total_leads, 0, ',', '.') ?></div>
      <div class="exp-stat-sub">Kunjungan / formulir masuk</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Jadi Sewa (Closing)</div>
      <div class="exp-stat-value text-success"><?= number_format($total_closing, 0, ',', '.') ?></div>
      <div class="exp-stat-sub">Konversi: <strong class="text-success"><?= $conversion_rate ?>%</strong></div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Omzet Referral</div>
      <div class="exp-stat-value" style="color:#0284c7;">Rp <?= number_format($total_omzet, 0, ',', '.') ?></div>
      <div class="exp-stat-sub">Nilai transaksi sewa closing</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Komisi &amp; Poin</div>
      <div class="exp-stat-value" style="color:#d97706;"><?= number_format($total_points, 0, ',', '.') ?> <span style="font-size:13px;font-weight:600;color:#8492a6;">Poin</span></div>
      <div class="exp-stat-sub">Estimasi komisi: Rp <?= number_format($total_commission, 0, ',', '.') ?></div>
    </div>
  </div>
</div>

<!-- Main Tabs Card -->
<div class="card" style="border-radius:12px;border:none;box-shadow:0 1px 5px rgba(0,0,0,.07);">
  <div class="card-header bg-white py-2" style="border-bottom:1px solid #e2e8f0;">
    <ul class="nav nav-tabs card-header-tabs" id="referralMainTabs" role="tablist">
      <li class="nav-item">
        <a class="nav-link active font-weight-bold" id="tab-partners-tab" data-toggle="tab" href="#tab-partners" role="tab">
          <i class="feather icon-users mr-1 text-primary"></i> Daftar Mitra / Referrer
          <span class="badge badge-light-primary ml-1"><?= count($referrers) ?></span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link font-weight-bold" id="tab-transactions-tab" data-toggle="tab" href="#tab-transactions" role="tab">
          <i class="feather icon-activity mr-1 text-success"></i> Transaksi &amp; Leads Referral
          <span class="badge badge-light-success ml-1"><?= count($transactions) ?></span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link font-weight-bold" id="tab-leaderboard-tab" data-toggle="tab" href="#tab-leaderboard" role="tab">
          <i class="feather icon-trending-up mr-1 text-warning"></i> Ranking &amp; Performa
        </a>
      </li>
    </ul>
  </div>

  <div class="card-body p-3">
    <div class="tab-content" id="referralMainTabsContent">

      <!-- ========================================== -->
      <!-- TAB 1: DAFTAR MITRA / REFERRER             -->
      <!-- ========================================== -->
      <div class="tab-pane fade show active" id="tab-partners" role="tabpanel">
        
        <!-- Search bar -->
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <div style="max-width:320px;width:100%;">
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text bg-white border-right-0" style="border-radius:8px 0 0 8px;"><i class="feather icon-search text-muted"></i></span>
              </div>
              <input type="text" id="search_partner" class="form-control border-left-0" placeholder="Cari nama, WA, atau kode..." style="border-radius:0 8px 8px 0;font-size:13px;" onkeyup="filterPartnerTable()">
            </div>
          </div>
          <div class="text-muted" style="font-size:12px;">
            Menampilkan <strong><?= count($referrers) ?></strong> mitra referral terdaftar
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-hover table-ref" id="table_referrers" style="width:100%;">
            <thead>
              <tr>
                <th style="width:40px;">#</th>
                <th>Mitra &amp; Kontak</th>
                <th>Kategori</th>
                <th>Kode Referral</th>
                <th class="text-center">Link &amp; QR</th>
                <th class="text-center">Leads</th>
                <th class="text-center">Closing</th>
                <th class="text-right">Omzet Dihasilkan</th>
                <th class="text-center">Poin</th>
                <th class="text-center">Status</th>
                <th class="text-center" style="width:120px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($referrers)): ?>
                <?php foreach ($referrers as $idx => $r): ?>
                  <?php 
                    $shareLink = $public_rental_url . '?ref=' . urlencode($r['referral_code']);
                    $catBadges = [
                      'customer'   => 'badge-light-info',
                      'partner'    => 'badge-light-primary',
                      'karyawan'   => 'badge-light-success',
                      'corporate'  => 'badge-light-dark',
                      'influencer' => 'badge-light-warning'
                    ];
                    $badgeClass = $catBadges[$r['category'] ?? 'partner'] ?? 'badge-light-secondary';
                  ?>
                  <tr>
                    <td><?= $idx + 1 ?></td>
                    <td>
                      <div class="font-weight-bold text-dark" style="font-size:13.5px;"><?= esc($r['name']) ?></div>
                      <div class="text-muted" style="font-size:11.5px;">
                        <i class="feather icon-phone text-success mr-1"></i>
                        <a href="https://wa.me/<?= preg_replace('/\D/', '', $r['phone']) ?>" target="_blank" class="text-muted">
                          <?= esc($r['phone']) ?>
                        </a>
                        <?php if (!empty($r['email'])): ?>
                          <span class="mx-1">·</span> <i class="feather icon-mail text-info mr-1"></i><?= esc($r['email']) ?>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td>
                      <span class="badge <?= $badgeClass ?>" style="font-size:11px;text-transform:capitalize;">
                        <?= esc($r['category'] ?? 'partner') ?>
                      </span>
                    </td>
                    <td>
                      <span class="code-chip" title="Klik untuk salin kode" onclick="copyToClipboard('<?= esc($r['referral_code']) ?>', 'Kode referral berhasil disalin!')" style="cursor:pointer;">
                        <?= esc($r['referral_code']) ?>
                        <i class="feather icon-copy text-muted" style="font-size:10px;"></i>
                      </span>
                    </td>
                    <td class="text-center">
                      <button type="button" class="btn btn-outline-primary btn-sm btn-sm-action" onclick="showQrModal(<?= htmlspecialchars(json_encode([
                        'name' => $r['name'],
                        'code' => $r['referral_code'],
                        'phone'=> $r['phone'],
                        'link' => $shareLink
                      ]), ENT_QUOTES, 'UTF-8') ?>)" title="Lihat Link &amp; QR Code">
                        <i class="feather icon-maximize-2 mr-1"></i> Link &amp; QR
                      </button>
                    </td>
                    <td class="text-center font-weight-bold text-dark">
                      <?= number_format($r['leads_count'] ?? 0, 0, ',', '.') ?>
                    </td>
                    <td class="text-center font-weight-bold text-success">
                      <?= number_format($r['closing_count'] ?? 0, 0, ',', '.') ?>
                    </td>
                    <td class="text-right font-weight-bold" style="color:#0284c7;">
                      Rp <?= number_format($r['omzet_total'] ?? 0, 0, ',', '.') ?>
                    </td>
                    <td class="text-center font-weight-bold text-warning">
                      <?= number_format($r['points'] ?? 0, 0, ',', '.') ?>
                    </td>
                    <td class="text-center">
                      <?php if (($r['status'] ?? 'active') === 'active'): ?>
                        <span class="badge badge-light-success font-weight-bold">Aktif</span>
                      <?php else: ?>
                        <span class="badge badge-light-danger font-weight-bold">Non-aktif</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-light-primary btn-sm-action" onclick="openEditReferrerModal(<?= (int)$r['id'] ?>)" title="Edit Mitra">
                          <i class="feather icon-edit-2"></i>
                        </button>
                        <a href="https://api.whatsapp.com/send?phone=<?= preg_replace('/\D/', '', $r['phone']) ?>&text=<?= urlencode('Halo Kak ' . $r['name'] . ', ini link referral sewa laptop Istana Komputer milik Anda: ' . $shareLink . ' . Bagikan ke teman/rekan Anda untuk dapatkan reward!') ?>" target="_blank" class="btn btn-sm btn-light-success btn-sm-action" title="Kirim Link ke WA Mitra">
                          <i class="feather icon-message-circle"></i>
                        </a>
                        <button type="button" class="btn btn-sm btn-light-danger btn-sm-action" onclick="deleteReferrer(<?= (int)$r['id'] ?>, '<?= esc(addslashes($r['name'])) ?>')" title="Hapus Mitra">
                          <i class="feather icon-trash-2"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="11" class="text-center text-muted py-4">
                    <i class="feather icon-info mr-1"></i> Belum ada data mitra referral. Klik tombol <strong>Tambah Mitra Referral</strong> di atas untuk mendaftarkan mitra pertama!
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ========================================== -->
      <!-- TAB 2: TRANSAKSI & LEADS REFERRAL          -->
      <!-- ========================================== -->
      <div class="tab-pane fade" id="tab-transactions" role="tabpanel">
        
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <div style="max-width:320px;width:100%;">
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text bg-white border-right-0" style="border-radius:8px 0 0 8px;"><i class="feather icon-search text-muted"></i></span>
              </div>
              <input type="text" id="search_tx" class="form-control border-left-0" placeholder="Cari penyewa, invoice, atau mitra..." style="border-radius:0 8px 8px 0;font-size:13px;" onkeyup="filterTxTable()">
            </div>
          </div>
          <div>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="openManualPointModal()" style="border-radius:8px;font-weight:600;">
              <i class="feather icon-plus mr-1"></i> Tambah Transaksi/Poin Manual
            </button>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-hover table-ref" id="table_transactions" style="width:100%;">
            <thead>
              <tr>
                <th style="width:40px;">#</th>
                <th>Tanggal</th>
                <th>Mitra (Referrer)</th>
                <th>Penyewa (Lead / Customer)</th>
                <th>Invoice / Order</th>
                <th class="text-right">Nilai Sewa (Omzet)</th>
                <th class="text-right">Komisi</th>
                <th class="text-center">Stage</th>
                <th class="text-center">Status Poin</th>
                <th class="text-center" style="width:100px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($transactions)): ?>
                <?php foreach ($transactions as $idx => $t): ?>
                  <?php 
                    $refDispName = !empty($t['ref_master_name']) ? $t['ref_master_name'] : ($t['referrer_name'] ?: $t['referral_code']);
                    $refDispPhone = !empty($t['ref_master_phone']) ? $t['ref_master_phone'] : $t['referrer_phone'];
                    $clientDispName = !empty($t['rent_client_name']) ? $t['rent_client_name'] : ($t['referred_client_name'] ?: 'Calon Penyewa');
                    $clientDispPhone = !empty($t['rent_client_phone']) ? $t['rent_client_phone'] : ($t['lead_phone'] ?: '-');
                    $invoiceDisp = !empty($t['rent_invoice']) ? $t['rent_invoice'] : ($t['order_number'] ?: '-');
                    
                    $stageColors = [
                      'lead'    => 'badge-light-secondary',
                      'sewa'    => 'badge-light-primary',
                      'selesai' => 'badge-light-success',
                      'batal'   => 'badge-light-danger'
                    ];
                    $stageBadge = $stageColors[$t['stage'] ?? 'sewa'] ?? 'badge-light-info';
                  ?>
                  <tr>
                    <td><?= $idx + 1 ?></td>
                    <td style="white-space:nowrap;font-size:12px;color:#64748b;">
                      <?= date('d M Y H:i', strtotime($t['created_at'])) ?>
                    </td>
                    <td>
                      <div class="font-weight-bold text-dark"><?= esc($refDispName) ?></div>
                      <div class="d-flex align-items-center gap-1 mt-1">
                        <span class="code-chip" style="font-size:10px;padding:1px 5px;"><?= esc($t['referral_code']) ?></span>
                        <span class="text-muted" style="font-size:11px;"><?= esc($refDispPhone) ?></span>
                      </div>
                    </td>
                    <td>
                      <div class="font-weight-bold text-dark"><?= esc($clientDispName) ?></div>
                      <?php if ($clientDispPhone !== '-'): ?>
                        <div class="text-muted" style="font-size:11.5px;">
                          <i class="feather icon-phone text-success mr-1"></i><?= esc($clientDispPhone) ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($invoiceDisp !== '-'): ?>
                        <span style="font-family:monospace;font-size:11.5px;font-weight:600;color:#0284c7;"><?= esc($invoiceDisp) ?></span>
                        <?php if (!empty($t['rent_laptop'])): ?>
                          <div class="text-muted" style="font-size:11px;"><?= esc($t['rent_laptop']) ?> (<?= (int)$t['rent_days'] ?> hr)</div>
                        <?php endif; ?>
                      <?php else: ?>
                        <span class="text-muted">—</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-right font-weight-bold" style="color:#0284c7;">
                      Rp <?= number_format((float)($t['deal_amount'] ?? 0), 0, ',', '.') ?>
                    </td>
                    <td class="text-right font-weight-bold" style="color:#d97706;">
                      Rp <?= number_format((float)($t['commission_amount'] ?? 0), 0, ',', '.') ?>
                      <div style="font-size:10px;font-weight:normal;color:#94a3b8;"><?= esc($t['commission_status'] ?? 'pending') ?></div>
                    </td>
                    <td class="text-center">
                      <span class="badge <?= $stageBadge ?>" style="font-size:11px;text-transform:capitalize;">
                        <?= esc($t['stage'] ?? 'sewa') ?>
                      </span>
                    </td>
                    <td class="text-center">
                      <?php if (($t['status'] ?? 'active') === 'active'): ?>
                        <span class="badge badge-light-success font-weight-bold">Aktif (+<?= (int)($t['points'] ?? 1) ?> Poin)</span>
                      <?php else: ?>
                        <span class="badge badge-light-secondary font-weight-bold">Telah Ditukar (Redeemed)</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-light-warning btn-sm-action" onclick="togglePointStatus(<?= (int)$t['id'] ?>, '<?= esc($t['status'] ?? 'active') ?>')" title="Ubah Status Poin">
                          <i class="feather icon-check-circle"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-light-info btn-sm-action" onclick="openCommissionModal(<?= (int)$t['id'] ?>, <?= (float)($t['commission_amount'] ?? 0) ?>, '<?= esc($t['commission_status'] ?? 'pending') ?>')" title="Update Komisi">
                          <i class="feather icon-dollar-sign"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-light-danger btn-sm-action" onclick="deletePoint(<?= (int)$t['id'] ?>)" title="Hapus Data">
                          <i class="feather icon-trash-2"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="10" class="text-center text-muted py-4">
                    Belum ada riwayat transaksi atau lead referral.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ========================================== -->
      <!-- TAB 3: RANKING & PERFORMA MITRA            -->
      <!-- ========================================== -->
      <div class="tab-pane fade" id="tab-leaderboard" role="tabpanel">
        <div class="row">
          <div class="col-lg-8">
            <h6 class="font-weight-bold mb-3" style="color:#1e293b;">
              <i class="feather icon-trending-up mr-2 text-primary"></i>Top Mitra Referral Berdasarkan Omzet &amp; Closing
            </h6>
            <div class="table-responsive">
              <table class="table table-hover table-ref">
                <thead>
                  <tr>
                    <th style="width:40px;">Rank</th>
                    <th>Mitra Referrer</th>
                    <th>Kode</th>
                    <th class="text-center">Closing</th>
                    <th class="text-right">Total Omzet</th>
                    <th class="text-center">Total Poin</th>
                  </tr>
                </thead>
                <tbody>
                  <?php 
                    $sorted = $referrers;
                    usort($sorted, function($a, $b) {
                      return ($b['omzet_total'] ?? 0) <=> ($a['omzet_total'] ?? 0);
                    });
                    $topList = array_slice($sorted, 0, 10);
                  ?>
                  <?php if (!empty($topList)): ?>
                    <?php foreach ($topList as $rank => $m): ?>
                      <tr>
                        <td class="font-weight-bold text-center">
                          <?php if ($rank === 0): ?>
                            <span class="badge badge-warning" style="color:#fff;border-radius:50%;width:22px;height:22px;display:inline-flex;align-items:center;justify-content:center;">1</span>
                          <?php elseif ($rank === 1): ?>
                            <span class="badge badge-secondary" style="border-radius:50%;width:22px;height:22px;display:inline-flex;align-items:center;justify-content:center;">2</span>
                          <?php elseif ($rank === 2): ?>
                            <span class="badge badge-light-warning" style="border-radius:50%;width:22px;height:22px;display:inline-flex;align-items:center;justify-content:center;">3</span>
                          <?php else: ?>
                            <?= $rank + 1 ?>
                          <?php endif; ?>
                        </td>
                        <td>
                          <strong class="text-dark"><?= esc($m['name']) ?></strong>
                          <div class="text-muted" style="font-size:11.5px;"><?= esc($m['phone']) ?></div>
                        </td>
                        <td><span class="code-chip"><?= esc($m['referral_code']) ?></span></td>
                        <td class="text-center font-weight-bold text-success"><?= (int)($m['closing_count'] ?? 0) ?></td>
                        <td class="text-right font-weight-bold" style="color:#0284c7;">Rp <?= number_format((float)($m['omzet_total'] ?? 0), 0, ',', '.') ?></td>
                        <td class="text-center font-weight-bold text-warning"><?= (int)($m['points'] ?? 0) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data performa mitra.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card p-3" style="border-radius:10px;border:1px solid #e2e8f0;background:#f8fafc;">
              <h6 class="font-weight-bold mb-2" style="color:#1e293b;"><i class="feather icon-info mr-1 text-info"></i> Panduan Referral CRM</h6>
              <ul style="font-size:12.5px;color:#475569;padding-left:18px;line-height:1.6;margin-bottom:0;">
                <li>Setiap mitra memiliki <strong>Kode Unik</strong> dan <strong>Link Referral</strong> yang mengarah langsung ke formulir sewa publik.</li>
                <li>Calon customer yang membuka link tersebut otomatis mendeteksi referral dan mengunci tracking hingga transaksi sewa selesai.</li>
                <li>Admin dapat memberikan komisi persentase atau nominal tetap, serta poin reward untuk tiap transaksi closing.</li>
                <li>QR Code dapat dicetak pada kartu nama, flyer promosi, atau dibagikan langsung ke WhatsApp calon customer.</li>
              </ul>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- ========================================== -->
<!-- MODAL: TAMBAH / EDIT MITRA REFERRAL        -->
<!-- ========================================== -->
<div class="modal fade" id="modal_referrer" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:12px;border:none;">
      <div class="modal-header bg-white py-3" style="border-bottom:1px solid #e2e8f0;">
        <h5 class="modal-title font-weight-bold" id="modal_referrer_title" style="color:#1e293b;">Tambah Mitra Referral Baru</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form id="form_referrer" onsubmit="submitReferrerForm(event)">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="ref_id" value="0">
        <div class="modal-body">
          <div class="form-group mb-2">
            <label class="font-weight-bold" style="font-size:12px;color:#475569;">Nama Lengkap Mitra <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="name" id="ref_name" placeholder="Contoh: Budi Santoso" required style="border-radius:8px;font-size:13.5px;">
          </div>
          <div class="row">
            <div class="col-md-6 form-group mb-2">
              <label class="font-weight-bold" style="font-size:12px;color:#475569;">No. WhatsApp <span class="text-danger">*</span></label>
              <input type="tel" class="form-control" name="phone" id="ref_phone" placeholder="Contoh: 08123456789" required style="border-radius:8px;font-size:13.5px;">
            </div>
            <div class="col-md-6 form-group mb-2">
              <label class="font-weight-bold" style="font-size:12px;color:#475569;">Email (Opsional)</label>
              <input type="email" class="form-control" name="email" id="ref_email" placeholder="budi@example.com" style="border-radius:8px;font-size:13.5px;">
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 form-group mb-2">
              <label class="font-weight-bold" style="font-size:12px;color:#475569;">Kode Referral (Opsional)</label>
              <input type="text" class="form-control" name="referral_code" id="ref_code" placeholder="Kosongkan untuk auto-generate" style="border-radius:8px;font-size:13.5px;text-transform:uppercase;">
              <small class="text-muted" style="font-size:11px;">Jika kosong, sistem akan membuat kode otomatis.</small>
            </div>
            <div class="col-md-6 form-group mb-2">
              <label class="font-weight-bold" style="font-size:12px;color:#475569;">Kategori Mitra</label>
              <select class="form-control" name="category" id="ref_category" style="border-radius:8px;font-size:13.5px;">
                <option value="partner">Partner / Mitra</option>
                <option value="customer">Client / Pelanggan Lama</option>
                <option value="karyawan">Karyawan Internal</option>
                <option value="corporate">Perusahaan / Corporate</option>
                <option value="influencer">Influencer / Kreator</option>
              </select>
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 form-group mb-2">
              <label class="font-weight-bold" style="font-size:12px;color:#475569;">Jenis Komisi</label>
              <select class="form-control" name="commission_type" id="ref_comm_type" style="border-radius:8px;font-size:13.5px;">
                <option value="percentage">Persentase (%)</option>
                <option value="fixed">Nominal Tetap (Rp)</option>
              </select>
            </div>
            <div class="col-md-6 form-group mb-2">
              <label class="font-weight-bold" style="font-size:12px;color:#475569;">Besar Komisi</label>
              <input type="number" step="0.01" class="form-control" name="commission_rate" id="ref_comm_rate" value="5.00" style="border-radius:8px;font-size:13.5px;">
              <small class="text-muted" style="font-size:11px;">Contoh: 5 untuk 5%, atau 50000 untuk Rp 50.000.</small>
            </div>
          </div>

          <div class="border-top pt-2 mt-2">
            <span class="font-weight-bold text-muted mb-2 d-block" style="font-size:11.5px;text-transform:uppercase;">Rekening Payout Komisi (Opsional)</span>
            <div class="row">
              <div class="col-md-4 form-group mb-2">
                <select name="bank_name" id="ref_bank_name" class="form-control" style="border-radius:8px;">
                  <?= view('erp/referrals/_bank_options', ['selected' => '']) ?>
                </select>
              </div>
              <div class="col-md-4 form-group mb-2">
                <input type="text" class="form-control" name="bank_account_number" id="ref_bank_no" placeholder="No. Rekening" style="border-radius:8px;font-size:12.5px;">
              </div>
              <div class="col-md-4 form-group mb-2">
                <input type="text" class="form-control" name="bank_account_holder" id="ref_bank_holder" placeholder="Atas Nama" style="border-radius:8px;font-size:12.5px;">
              </div>
            </div>
          </div>

          <div class="form-group mb-0" id="wrap_ref_status" style="display:none;">
            <label class="font-weight-bold" style="font-size:12px;color:#475569;">Status Mitra</label>
            <select class="form-control" name="status" id="ref_status" style="border-radius:8px;font-size:13.5px;">
              <option value="active">Aktif</option>
              <option value="inactive">Non-aktif</option>
            </select>
          </div>
        </div>
        <div class="modal-footer bg-white py-2" style="border-top:1px solid #e2e8f0;">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="border-radius:8px;">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm" id="btn_save_ref" style="border-radius:8px;font-weight:600;">Simpan Data Mitra</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ========================================== -->
<!-- MODAL: PREVIEW LINK & QR CODE REFERRAL     -->
<!-- ========================================== -->
<div class="modal fade" id="modal_qr_share" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document" style="max-width:440px;">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header bg-white py-3" style="border-bottom:1px solid #e2e8f0;">
        <h5 class="modal-title font-weight-bold" style="color:#1e293b;">
          <i class="feather icon-share-2 mr-2 text-primary"></i>Link &amp; QR Code Referral
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body text-center p-4">
        <h6 class="font-weight-bold mb-1 text-dark" id="qr_partner_name">—</h6>
        <div class="mb-3">
          <span class="code-chip" id="qr_partner_code" style="font-size:13px;padding:4px 10px;">—</span>
        </div>

        <!-- QR Code Container -->
        <div style="background:#f8fafc;padding:16px;border-radius:12px;border:1px solid #e2e8f0;display:inline-block;margin-bottom:16px;">
          <img id="qr_image" src="" alt="QR Code" style="width:200px;height:200px;border-radius:8px;display:block;margin:0 auto;">
        </div>

        <div class="form-group text-left mb-3">
          <label class="font-weight-bold text-muted" style="font-size:11px;text-transform:uppercase;">Link Formulir Referral:</label>
          <div class="input-group">
            <input type="text" class="form-control" id="qr_share_link" readonly style="font-size:12px;background:#fff;border-radius:8px 0 0 8px;">
            <div class="input-group-append">
              <button class="btn btn-primary" type="button" onclick="copyShareLink()" style="border-radius:0 8px 8px 0;font-size:12px;font-weight:600;">
                <i class="feather icon-copy mr-1"></i> Salin
              </button>
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-center gap-2">
          <a id="btn_download_qr" href="#" download="qr-referral.png" target="_blank" class="btn btn-outline-secondary btn-sm" style="border-radius:8px;font-weight:600;">
            <i class="feather icon-download mr-1"></i> Unduh QR
          </a>
          <a id="btn_share_wa" href="#" target="_blank" class="btn btn-success btn-sm" style="border-radius:8px;font-weight:600;">
            <i class="feather icon-message-circle mr-1"></i> Bagikan ke WA
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ========================================== -->
<!-- MODAL: UPDATE KOMISI                       -->
<!-- ========================================== -->
<div class="modal fade" id="modal_commission" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document" style="max-width:380px;">
    <div class="modal-content" style="border-radius:12px;border:none;">
      <div class="modal-header bg-white py-3" style="border-bottom:1px solid #e2e8f0;">
        <h5 class="modal-title font-weight-bold" style="color:#1e293b;">Update Status Komisi</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form id="form_commission" onsubmit="submitCommissionForm(event)">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="comm_tx_id" value="0">
        <div class="modal-body">
          <div class="form-group mb-2">
            <label class="font-weight-bold" style="font-size:12px;color:#475569;">Nominal Komisi (Rp)</label>
            <input type="number" step="0.01" class="form-control" name="commission_amount" id="comm_amount" style="border-radius:8px;font-size:13.5px;" required>
          </div>
          <div class="form-group mb-0">
            <label class="font-weight-bold" style="font-size:12px;color:#475569;">Status Pembayaran Komisi</label>
            <select class="form-control" name="commission_status" id="comm_status" style="border-radius:8px;font-size:13.5px;">
              <option value="pending">Pending (Menunggu Review)</option>
              <option value="approved">Approved (Disetujui)</option>
              <option value="paid">Paid (Telah Dibayarkan ke Mitra)</option>
              <option value="cancelled">Cancelled (Dibatalkan)</option>
            </select>
          </div>
        </div>
        <div class="modal-footer bg-white py-2" style="border-top:1px solid #e2e8f0;">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="border-radius:8px;">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm" style="border-radius:8px;font-weight:600;">Simpan Komisi</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ========================================== -->
<!-- MODAL: TAMBAH POIN / TRANSAKSI MANUAL      -->
<!-- ========================================== -->
<div class="modal fade" id="modal_manual_point" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:12px;border:none;">
      <div class="modal-header bg-white py-3" style="border-bottom:1px solid #e2e8f0;">
        <h5 class="modal-title font-weight-bold" style="color:#1e293b;">
          <i class="feather icon-award text-warning mr-2"></i>Tambah Transaksi / Poin Manual
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form id="form_manual_point" onsubmit="submitManualPointForm(event)">
        <?= csrf_field() ?>
        <div class="modal-body">
          <div class="form-group mb-2">
            <label class="font-weight-bold" style="font-size:12px;color:#475569;">Nama Mitra Pemberi Referral <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="referrer_name" id="man_ref_name" placeholder="Nama mitra" required style="border-radius:8px;font-size:13.5px;">
          </div>
          <div class="row">
            <div class="col-md-6 form-group mb-2">
              <label class="font-weight-bold" style="font-size:12px;color:#475569;">No. WhatsApp Mitra <span class="text-danger">*</span></label>
              <input type="tel" class="form-control" name="referrer_phone" id="man_ref_phone" placeholder="08xxxxx" required style="border-radius:8px;font-size:13.5px;">
            </div>
            <div class="col-md-6 form-group mb-2">
              <label class="font-weight-bold" style="font-size:12px;color:#475569;">Kode Referral (Opsional)</label>
              <input type="text" class="form-control" name="referral_code" id="man_ref_code" placeholder="Kode referral" style="border-radius:8px;font-size:13.5px;">
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 form-group mb-2">
              <label class="font-weight-bold" style="font-size:12px;color:#475569;">Nama Customer Baru</label>
              <input type="text" class="form-control" name="referred_client_name" placeholder="Nama customer yang menyewa" style="border-radius:8px;font-size:13.5px;">
            </div>
            <div class="col-md-6 form-group mb-2">
              <label class="font-weight-bold" style="font-size:12px;color:#475569;">Nilai Transaksi (Rp)</label>
              <input type="number" class="form-control" name="deal_amount" placeholder="0" style="border-radius:8px;font-size:13.5px;">
            </div>
          </div>
          <div class="form-group mb-0">
            <label class="font-weight-bold" style="font-size:12px;color:#475569;">Jumlah Poin Reward</label>
            <input type="number" class="form-control" name="points" value="1" min="1" style="border-radius:8px;font-size:13.5px;">
          </div>
        </div>
        <div class="modal-footer bg-white py-2" style="border-top:1px solid #e2e8f0;">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="border-radius:8px;">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm" style="border-radius:8px;font-weight:600;">Simpan Poin</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Filter partner table
function filterPartnerTable() {
  const q = document.getElementById('search_partner').value.toLowerCase();
  const rows = document.querySelectorAll('#table_referrers tbody tr');
  rows.forEach(r => {
    const text = r.textContent.toLowerCase();
    r.style.display = text.includes(q) ? '' : 'none';
  });
}

// Filter transaction table
function filterTxTable() {
  const q = document.getElementById('search_tx').value.toLowerCase();
  const rows = document.querySelectorAll('#table_transactions tbody tr');
  rows.forEach(r => {
    const text = r.textContent.toLowerCase();
    r.style.display = text.includes(q) ? '' : 'none';
  });
}

// Copy helper
function copyToClipboard(text, successMsg) {
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(() => {
      alert(successMsg || 'Berhasil disalin ke clipboard!');
    });
  } else {
    const temp = document.createElement('input');
    temp.value = text;
    document.body.appendChild(temp);
    temp.select();
    document.execCommand('copy');
    document.body.removeChild(temp);
    alert(successMsg || 'Berhasil disalin!');
  }
}

// Open Add Referrer Modal
function openAddReferrerModal() {
  document.getElementById('form_referrer').reset();
  document.getElementById('ref_id').value = '0';
  document.getElementById('ref_code').readOnly = false;
  document.getElementById('wrap_ref_status').style.display = 'none';
  selectBankOption(document.getElementById('ref_bank_name'), '');
  document.getElementById('modal_referrer_title').textContent = 'Tambah Mitra Referral Baru';
  $('#modal_referrer').modal('show');
}

// Pilih opsi bank pada dropdown secara cerdas (case-insensitive & keyword match)
function selectBankOption(sel, value) {
  if (!sel) return;
  // Bersihkan opsi kustom dari pemanggilan sebelumnya
  Array.prototype.slice.call(sel.querySelectorAll('option[data-custom="1"]')).forEach(function(o) { o.remove(); });
  var norm = function(s) { return (s || '').toString().toLowerCase().replace(/[^a-z0-9]/g, ''); };
  var target = norm(value);
  if (!target) { sel.value = ''; return; }
  var opts = Array.prototype.slice.call(sel.options);
  var found = null;
  // 1) Exact (abaikan kapital & tanda baca)
  for (var i = 0; i < opts.length; i++) {
    if (opts[i].value && norm(opts[i].value) === target) { found = opts[i]; break; }
  }
  // 2) Awalan / terkandung
  if (!found) {
    for (var j = 0; j < opts.length; j++) {
      var cand = norm(opts[j].value);
      if (!cand) continue;
      if (cand.indexOf(target) === 0 || target.indexOf(cand) === 0 || cand.indexOf(target) !== -1) { found = opts[j]; break; }
    }
  }
  if (found) {
    sel.value = found.value;
  } else {
    // Nilai lama tidak ada di daftar: pertahankan agar tidak hilang
    var opt = document.createElement('option');
    opt.value = value;
    opt.textContent = value + ' (Kustom)';
    opt.setAttribute('data-custom', '1');
    opt.selected = true;
    sel.appendChild(opt);
  }
}

// Open Edit Referrer Modal
function openEditReferrerModal(id) {
  $.ajax({
    url: '<?= site_url("erp/referrals/get_referrer") ?>/' + id,
    type: 'GET',
    dataType: 'json',
    success: function(res) {
      if (res.success && res.data) {
        const d = res.data;
        document.getElementById('ref_id').value = d.id;
        document.getElementById('ref_name').value = d.name || '';
        document.getElementById('ref_phone').value = d.phone || '';
        document.getElementById('ref_email').value = d.email || '';
        document.getElementById('ref_code').value = d.referral_code || '';
        document.getElementById('ref_code').readOnly = true;
        document.getElementById('ref_category').value = d.category || 'partner';
        document.getElementById('ref_comm_type').value = d.commission_type || 'percentage';
        document.getElementById('ref_comm_rate').value = d.commission_rate || '5.00';
        selectBankOption(document.getElementById('ref_bank_name'), d.bank_name || '');
        document.getElementById('ref_bank_no').value = d.bank_account_number || '';
        document.getElementById('ref_bank_holder').value = d.bank_account_holder || '';
        document.getElementById('ref_status').value = d.status || 'active';
        document.getElementById('wrap_ref_status').style.display = 'block';
        document.getElementById('modal_referrer_title').textContent = 'Edit Data Mitra: ' + d.name;
        $('#modal_referrer').modal('show');
      } else {
        alert(res.message || 'Gagal memuat data mitra.');
      }
    }
  });
}

// Submit Create / Edit Referrer
function submitReferrerForm(e) {
  e.preventDefault();
  const id = parseInt(document.getElementById('ref_id').value) || 0;
  const url = id > 0 ? '<?= site_url("erp/referrals/update_referrer") ?>' : '<?= site_url("erp/referrals/create_referrer") ?>';
  const formData = new FormData(document.getElementById('form_referrer'));

  $.ajax({
    url: url,
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    dataType: 'json',
    success: function(res) {
      if (res.error) {
        alert(res.error);
      } else {
        alert(res.result || 'Data berhasil disimpan!');
        location.reload();
      }
    },
    error: function() {
      alert('Terjadi kesalahan koneksi server.');
    }
  });
}

// Delete Referrer
function deleteReferrer(id, name) {
  if (!confirm('Apakah Anda yakin ingin menghapus data mitra "' + name + '"?')) return;
  $.ajax({
    url: '<?= site_url("erp/referrals/delete_referrer") ?>',
    type: 'POST',
    data: { id: id },
    dataType: 'json',
    success: function(res) {
      if (res.error) {
        alert(res.error);
      } else {
        alert(res.result || 'Mitra berhasil dihapus.');
        location.reload();
      }
    }
  });
}

// Show QR Code & Sharing Modal
function showQrModal(info) {
  document.getElementById('qr_partner_name').textContent = info.name || 'Mitra Referral';
  document.getElementById('qr_partner_code').textContent = 'KODE: ' + (info.code || '-');
  document.getElementById('qr_share_link').value = info.link;
  
  const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(info.link);
  document.getElementById('qr_image').src = qrUrl;
  document.getElementById('btn_download_qr').href = qrUrl;

  const waText = encodeURIComponent('Halo! Mau sewa laptop cepat & terpercaya? Gunakan link rekomendasi saya di sini: ' + info.link);
  document.getElementById('btn_share_wa').href = 'https://api.whatsapp.com/send?text=' + waText;

  $('#modal_qr_share').modal('show');
}

function copyShareLink() {
  const link = document.getElementById('qr_share_link').value;
  copyToClipboard(link, 'Link referral berhasil disalin!');
}

// Toggle Point Status
function togglePointStatus(id, currentStatus) {
  if (!confirm('Ubah status poin transaksi ini?')) return;
  $.ajax({
    url: '<?= site_url("erp/referrals/toggle_status") ?>',
    type: 'POST',
    data: { id: id, status: currentStatus },
    dataType: 'json',
    success: function(res) {
      if (res.error) {
        alert(res.error);
      } else {
        alert(res.result || 'Status berhasil diubah.');
        location.reload();
      }
    }
  });
}

// Open Commission Modal
function openCommissionModal(id, amount, status) {
  document.getElementById('comm_tx_id').value = id;
  document.getElementById('comm_amount').value = amount;
  document.getElementById('comm_status').value = status || 'pending';
  $('#modal_commission').modal('show');
}

function submitCommissionForm(e) {
  e.preventDefault();
  const formData = new FormData(document.getElementById('form_commission'));
  $.ajax({
    url: '<?= site_url("erp/referrals/update_commission") ?>',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    dataType: 'json',
    success: function(res) {
      if (res.error) {
        alert(res.error);
      } else {
        alert(res.result || 'Komisi berhasil diperbarui.');
        location.reload();
      }
    }
  });
}

// Delete Point
function deletePoint(id) {
  if (!confirm('Hapus transaksi poin referral ini?')) return;
  $.ajax({
    url: '<?= site_url("erp/referrals/delete_point") ?>',
    type: 'POST',
    data: { id: id },
    dataType: 'json',
    success: function(res) {
      if (res.error) {
        alert(res.error);
      } else {
        alert(res.result || 'Data berhasil dihapus.');
        location.reload();
      }
    }
  });
}

// Manual Point Modal
function openManualPointModal() {
  document.getElementById('form_manual_point').reset();
  $('#modal_manual_point').modal('show');
}

function submitManualPointForm(e) {
  e.preventDefault();
  const formData = new FormData(document.getElementById('form_manual_point'));
  $.ajax({
    url: '<?= site_url("erp/referrals/add_point") ?>',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    dataType: 'json',
    success: function(res) {
      if (res.error) {
        alert(res.error);
      } else {
        alert(res.result || 'Poin berhasil ditambahkan!');
        location.reload();
      }
    }
  });
}
</script>
