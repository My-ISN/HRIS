<?php /* Views/erp/staff_dna/index.php */ ?>
<style>
.dna-badge-pending     { background:#e9ecef; color:#6c757d; }
.dna-badge-in_progress { background:#fff3cd; color:#856404; }
.dna-badge-completed   { background:#d1e7dd; color:#0f5132; }
.progress-dna { height:6px; border-radius:3px; }
</style>

<div class="row mb-3">
  <div class="col-12 d-flex align-items-center justify-content-between">
    <div>
      <h5 class="mb-0"><i class="feather icon-activity mr-2 text-primary"></i>Staff DNA Assessment</h5>
      <small class="text-muted">Monitor kepribadian dan talenta seluruh staff berdasarkan asesmen psikologi</small>
    </div>
    <div class="badge badge-pill badge-primary px-3 py-2">
      <?= count($staffList) ?> Staff
    </div>
  </div>
</div>

<!-- Statistik ringkas -->
<?php
$total      = count($staffList);
$completed  = count(array_filter($staffList, fn($s) => ($s['status'] ?? '') === 'completed'));
$inProgress = count(array_filter($staffList, fn($s) => ($s['status'] ?? '') === 'in_progress'));
$pending    = $total - $completed - $inProgress;
?>
<div class="row mb-4">
  <div class="col-3">
    <div class="card border-0 shadow-sm text-center py-3">
      <h3 class="mb-0 text-dark"><?= $total ?></h3>
      <small class="text-muted">Total Staff</small>
    </div>
  </div>
  <div class="col-3">
    <div class="card border-0 shadow-sm text-center py-3">
      <h3 class="mb-0 text-success"><?= $completed ?></h3>
      <small class="text-muted">Selesai</small>
    </div>
  </div>
  <div class="col-3">
    <div class="card border-0 shadow-sm text-center py-3">
      <h3 class="mb-0 text-warning"><?= $inProgress ?></h3>
      <small class="text-muted">Sedang Isi</small>
    </div>
  </div>
  <div class="col-3">
    <div class="card border-0 shadow-sm text-center py-3">
      <h3 class="mb-0 text-secondary"><?= $pending ?></h3>
      <small class="text-muted">Belum Mulai</small>
    </div>
  </div>
</div>

<!-- Tabel Staff -->
<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <table class="table table-hover mb-0" id="staffDnaTable">
      <thead class="thead-light">
        <tr>
          <th style="width:40px">#</th>
          <th>Nama Staff</th>
          <th>Jabatan</th>
          <th>Departemen</th>
          <th>Progres</th>
          <th>Status</th>
          <th>Selesai</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($staffList as $i => $s):
            $status       = $s['status'] ?? 'pending';
            $answered     = (int)($s['total_answered'] ?? 0);
            $pct          = round($answered / 90 * 100);
            $nama         = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''));
            $badgeClass   = 'dna-badge-' . $status;
            $statusLabel  = ['pending'=>'Belum Mulai','in_progress'=>'Sedang Isi','completed'=>'Selesai'][$status] ?? '-';
        ?>
        <tr>
          <td class="text-muted"><?= $i + 1 ?></td>
          <td>
            <div class="d-flex align-items-center">
              <?php 
              $pfp = trim($s['profile_photo'] ?? '');
              $fallback_avatar = 'https://ui-avatars.com/api/?name=' . urlencode($nama) . '&background=random&color=fff&rounded=true&size=32';
              $photo_url = '';

              if (!empty($pfp) && $pfp !== 'default.png' && $pfp !== 'default/perbaiki_profilmu2.jpg') {
                  $is_customer = (($s['user_type'] ?? '') === 'customer');
                  $folder_thumb = $is_customer ? 'clients/thumb/' : 'users/thumb/';
                  $folder_orig  = $is_customer ? 'clients/' : 'users/';

                  if (file_exists(FCPATH . 'uploads/' . $folder_thumb . $pfp)) {
                      $photo_url = base_url('uploads/' . $folder_thumb . $pfp);
                  } else if (file_exists(FCPATH . 'uploads/' . $folder_orig . $pfp)) {
                      $photo_url = base_url('uploads/' . $folder_orig . $pfp);
                  }
              }
              ?>
              <?php if (!empty($photo_url)): ?>
                <img src="<?= $photo_url ?>" onerror="this.onerror=null; this.src='<?= $fallback_avatar ?>';" class="rounded-circle mr-2" width="32" height="32" style="width:32px;height:32px;object-fit:cover">
              <?php else: ?>
                <div class="rounded-circle mr-2 bg-primary d-flex align-items-center justify-content-center text-white" style="width:32px;height:32px;font-size:13px;font-weight:600">
                  <?= strtoupper(substr($nama, 0, 1)) ?>
                </div>
              <?php endif; ?>
              <span class="font-weight-500"><?= esc($nama) ?></span>
            </div>
          </td>
          <td><small><?= esc($s['designation_name'] ?? '-') ?></small></td>
          <td><small><?= esc($s['department_name'] ?? '-') ?></small></td>
          <td style="min-width:120px">
            <div class="d-flex align-items-center">
              <div class="progress progress-dna flex-grow-1 mr-2">
                <div class="progress-bar <?= $status==='completed'?'bg-success':($status==='in_progress'?'bg-warning':'bg-secondary') ?>"
                     style="width:<?= $pct ?>%"></div>
              </div>
              <small class="text-muted"><?= $answered ?>/90</small>
            </div>
          </td>
          <td>
            <span class="badge <?= $badgeClass ?> px-2 py-1 rounded-pill" style="font-size:11px">
              <?= $statusLabel ?>
            </span>
          </td>
          <td>
            <small class="text-muted">
              <?= $s['completed_at'] ? date('d M Y', strtotime($s['completed_at'])) : '-' ?>
            </small>
          </td>
          <td>
            <?php if ($status === 'completed'): ?>
              <a href="<?= site_url('erp/StaffDna/detail/' . $s['user_id']) ?>"
                 class="btn btn-sm btn-primary px-3">
                <i class="feather icon-eye mr-1"></i> Lihat Hasil
              </a>
            <?php else: ?>
              <span class="text-muted small">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($staffList)): ?>
          <tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada staff ditemukan.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
// Search filter sederhana
$(document).ready(function() {
    if ($('#staffDnaTable').length && $.fn.DataTable) {
        $('#staffDnaTable').DataTable({ paging: false, searching: true, info: false });
    }
});
</script>
