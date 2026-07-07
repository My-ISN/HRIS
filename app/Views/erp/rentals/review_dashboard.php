<style>
/* Stat Cards Styles (Same as Bugs) */
.exp-stat-card {
  background:#fff;
  border-radius:12px;
  padding:16px 20px;
  box-shadow:0 1px 5px rgba(0,0,0,.07);
  border: none;
  height: 100%;
}
.exp-stat-label { font-size:11px; color:#8492a6; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

/* Table Badge Styles */
.review-table-badge {
  display: inline-flex; align-items: center; gap: 4px;
  background: #FFF8E1; color: #FFB800;
  padding: 3px 8px; border-radius: 20px;
  font-size: 12px; font-weight: 700;
}
.review-table-badge.good { background: #E6FAF5; color: #00C896; }
.review-table-badge.bad  { background: #FFF0F0; color: #FF5252; }
.rekomen-badge {
  display: inline-block; padding: 3px 10px; border-radius: 20px;
  font-size: 11px; font-weight: 700;
}
.rekomen-badge.yes  { background: #E6FAF5; color: #00C896; }
.rekomen-badge.no   { background: #FFF0F0; color: #FF5252; }
.rekomen-badge.null { background: #F3F0FF; color: #9B5FF4; }

/* Public Link Box */
.public-link-box {
  background: linear-gradient(135deg, #6C3CE1, #9B5FF4);
  border-radius: 14px; padding: 16px 20px;
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  margin-bottom: 20px;
}
.public-link-box .link-text { color: rgba(255,255,255,.8); font-size: 12px; margin-bottom: 3px; }
.public-link-box .link-url  { color: #fff; font-size: 13px; font-weight: 700; word-break: break-all; }
.copy-btn {
  background: rgba(255,255,255,.2); color: #fff; border: none;
  padding: 8px 14px; border-radius: 10px; font-size: 12px; font-weight: 700;
  cursor: pointer; white-space: nowrap; font-family: inherit;
  transition: background .2s;
}
.copy-btn:hover { background: rgba(255,255,255,.3); }

/* Search Filter */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar input { flex:1; min-width:180px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.budget-searchbar input:focus { border-color:#6366f1; }
</style>

<!-- Header Title -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Review Pelanggan
      </h4>
    </div>
  </div>
</div>

<!-- Public Link Box -->
<div class="public-link-box">
  <div>
    <div class="link-text">🔗 Link form review untuk klien:</div>
    <div class="link-url" id="public-review-url"><?= site_url('rental-review') ?></div>
  </div>
  <button class="copy-btn" onclick="copyLink()">📋 Salin Link</button>
</div>

<?php
if (!function_exists('render_dashboard_stars')) {
    function render_dashboard_stars($rating) {
        $full = (int) round($rating);
        $output = '';
        for ($i = 1; $i <= 5; $i++) {
            if ($i <= $full) {
                $output .= '<span style="color: #FFB800; font-size: 15px;">★</span>';
            } else {
                $output .= '<span style="color: #e2e8f0; font-size: 15px;">★</span>';
            }
        }
        return $output;
    }
}
?>

<!-- Statistics Cards (Same structure as Bugs) -->
<div class="row mb-3">
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Review</div>
      <div class="exp-stat-value text-primary"><?= $total ?></div>
      <div class="exp-stat-sub">Ulasan masuk</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Avg. Rating Kurir</div>
      <div class="exp-stat-value text-success"><?= $avg_kurir ?></div>
      <div class="exp-stat-sub"><?= render_dashboard_stars($avg_kurir) ?></div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Avg. Rating Laptop</div>
      <div class="exp-stat-value text-warning"><?= $avg_laptop ?></div>
      <div class="exp-stat-sub"><?= render_dashboard_stars($avg_laptop) ?></div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Rekomendasikan</div>
      <div class="exp-stat-value text-info"><?= $rekomen_ya ?></div>
      <div class="exp-stat-sub">Dari <?= $total ?> ulasan</div>
    </div>
  </div>
</div>

<!-- Table Card (Same design as Bugs list card) -->
<div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06);">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
    <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-star mr-2 text-warning"></i>Semua Review Pelanggan</h5>
  </div>
  
  <div class="card-body">
    <!-- Top Controls (Show Entries & Search) -->
    <div class="row mb-4 align-items-center">
      <div class="col-md-6 col-sm-12 mb-2 mb-md-0">
        <form method="get" class="d-flex align-items-center">
          <div class="input-group input-group-sm w-auto">
            <div class="input-group-prepend">
              <span class="input-group-text bg-white border-right-0" style="color:#64748b;font-weight:500;">Show</span>
            </div>
            <select name="perPage" class="form-control form-control-sm border-left-0" style="width:70px;border-radius:0 4px 4px 0;" onchange="this.form.submit()">
              <?php foreach ([5, 10, 25, 50] as $option): ?>
                <option value="<?= $option ?>" <?= $perPage == $option ? 'selected' : '' ?>><?= $option ?></option>
              <?php endforeach; ?>
            </select>
            <span class="ml-2 text-muted" style="font-size:13px;line-height:31px;">entries</span>
          </div>
          <?php if ($search): ?>
            <input type="hidden" name="search" value="<?= esc($search) ?>">
          <?php endif; ?>
        </form>
      </div>
      <div class="col-md-6 col-sm-12">
        <form method="get" class="d-flex justify-content-md-end">
          <div class="input-group input-group-sm" style="max-width:280px;">
            <div class="input-group-prepend">
              <span class="input-group-text bg-white border-right-0"><i class="feather icon-search" style="color:#94a3b8;"></i></span>
            </div>
            <input type="search" name="search" class="form-control form-control-sm border-left-0" placeholder="Cari ulasan..." value="<?= esc($search) ?>" onchange="this.form.submit()">
            <input type="hidden" name="perPage" value="<?= $perPage ?>">
          </div>
        </form>
      </div>
    </div>

    <?php if(empty($reviews)): ?>
    <div class="text-center py-5 text-muted">
      <i class="fas fa-star fa-3x mb-3 d-block" style="opacity:.2;"></i>
      <p>Belum ada review masuk.</p>
      <p style="font-size:13px;">Bagikan link form di atas ke pelanggan kamu.</p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover" id="reviews-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Nama Penyewa</th>
            <th>No. HP</th>
            <th style="text-align:center;">Kurir</th>
            <th style="text-align:center;">Laptop</th>
            <th>Komentar Kurir</th>
            <th>Komentar Laptop</th>
            <th>Saran</th>
            <th style="text-align:center;">Rekomendasi</th>
            <th>Tanggal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($reviews as $i => $rv): ?>
          <tr>
            <td><?= isset($pager) ? ($pager->getCurrentPage('default') - 1) * $perPage + $i + 1 : $i + 1 ?></td>
            <td><strong><?= esc($rv['nama_penyewa']) ?></strong></td>
            <td><?= !empty($rv['no_hp']) ? esc($rv['no_hp']) : '<span class="text-muted">—</span>' ?></td>
            <td style="text-align:center;">
              <span class="review-table-badge <?= $rv['rating_kurir'] >= 4 ? 'good' : ($rv['rating_kurir'] < 3 ? 'bad' : '') ?>">
                ★ <?= $rv['rating_kurir'] ?>/5
              </span>
            </td>
            <td style="text-align:center;">
              <span class="review-table-badge <?= $rv['rating_laptop'] >= 4 ? 'good' : ($rv['rating_laptop'] < 3 ? 'bad' : '') ?>">
                ★ <?= $rv['rating_laptop'] ?>/5
              </span>
            </td>
            <td style="max-width:180px;font-size:12px;color:#555;word-wrap: break-word;white-space: normal;">
              <?= !empty($rv['ulasan_kurir']) ? esc($rv['ulasan_kurir']) : '<span class="text-muted">—</span>' ?>
            </td>
            <td style="max-width:180px;font-size:12px;color:#555;word-wrap: break-word;white-space: normal;">
              <?= !empty($rv['ulasan_laptop']) ? esc($rv['ulasan_laptop']) : '<span class="text-muted">—</span>' ?>
            </td>
            <td style="max-width:180px;font-size:12px;color:#555;word-wrap: break-word;white-space: normal;">
              <?= !empty($rv['saran']) ? esc($rv['saran']) : '<span class="text-muted">—</span>' ?>
            </td>
            <td style="text-align:center;">
              <?php if($rv['rekomendasi'] === '1' || $rv['rekomendasi'] === 1): ?>
                <span class="rekomen-badge yes">😊 Ya</span>
              <?php elseif($rv['rekomendasi'] === '0' || $rv['rekomendasi'] === 0): ?>
                <span class="rekomen-badge no">😕 Tidak</span>
              <?php else: ?>
                <span class="rekomen-badge null">—</span>
              <?php endif; ?>
            </td>
            <td style="font-size:12px;white-space:nowrap;color:#8B8B9E;">
              <?= date('d M Y H:i', strtotime($rv['created_at'])) ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    
    <?php if (isset($pager) && $pager->getPageCount() > 0): 
      $currentPage = $pager->getCurrentPage('default');
      $totalEntries = $pager->getTotal('default');
      $start = $totalEntries > 0 ? ($currentPage - 1) * $perPage + 1 : 0;
      $end = min($currentPage * $perPage, $totalEntries);
    ?>
      <div class="row align-items-center mt-4">
        <div class="col-md-6 text-muted" style="font-size: 13px;">
          Showing <?= $start ?> to <?= $end ?> of <?= $totalEntries ?> entries
        </div>
        <div class="col-md-6 d-flex justify-content-end">
          <?= $pager->links('default', 'datatables_pagination') ?>
        </div>
      </div>
    <?php endif; ?>
    
    <?php endif; ?>
  </div>
</div>

<script>
function copyLink() {
  var url = document.getElementById('public-review-url').textContent;
  navigator.clipboard.writeText(url).then(function() {
    var btn = event.target;
    btn.textContent = '✓ Tersalin!';
    setTimeout(function(){ btn.textContent = '📋 Salin Link'; }, 2000);
  });
}

function filterReviews(q) {
  q = q.toLowerCase();
  var rows = document.querySelectorAll('#reviews-table tbody tr');
  rows.forEach(function(r) {
    r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}
</script>