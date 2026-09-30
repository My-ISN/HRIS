<style>
/* Stat Cards Styles */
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
      <div class="d-flex flex-wrap" style="gap:8px;">
        <a href="<?= site_url('erp/rental-reviews/analytics') ?>" class="btn btn-light btn-sm">
          <i class="feather icon-bar-chart-2 mr-1"></i> Analitik
        </a>
        <a href="<?= site_url('erp/my-questionnaires') ?>" class="btn btn-light btn-sm">
          <i class="feather icon-send mr-1"></i> Kirim Kuesioner ke Client
        </a>
        <a href="<?= site_url('erp/rental-reviews/questions') ?>" class="btn btn-primary btn-sm">
          <i class="feather icon-list mr-1"></i> Kelola Pertanyaan Form
        </a>
      </div>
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

<!-- Statistics Cards -->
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

<!-- Table Card -->
<div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06);">
  <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap" style="border-bottom: 1px solid rgba(0,0,0,.06);">
    <ul class="nav nav-pills" id="reviewPills" role="tablist">
      <li class="nav-item">
        <a class="nav-link active font-weight-bold py-1 px-3" id="tab-reviews-pill" data-toggle="pill" href="#tab-reviews" role="tab" style="font-size:13px;border-radius:6px;">
          <i class="feather icon-star mr-1 text-warning"></i> Ulasan Kuesioner (Setelah Sewa)
          <span class="badge badge-light-primary ml-1"><?= $total ?? count($reviews) ?></span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link font-weight-bold py-1 px-3" id="tab-checkout-pill" data-toggle="pill" href="#tab-checkout" role="tab" style="font-size:13px;border-radius:6px;">
          <i class="feather icon-message-circle mr-1 text-primary"></i> Respon Admin &amp; Bot (Form Sewa)
          <span class="badge badge-light-info ml-1"><?= count($checkout_feedback ?? []) ?></span>
        </a>
      </li>
    </ul>
  </div>
  
  <div class="card-body">
    <div class="tab-content">
      <!-- TAB 1: ULASAN KUESIONER PELANGGAN -->
      <div class="tab-pane fade show active" id="tab-reviews" role="tabpanel">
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
          <i class="feather icon-star fa-3x mb-3 d-block" style="opacity:.2;"></i>
          <p>Belum ada review masuk.</p>
          <p style="font-size:13px;">Bagikan link form di atas ke pelanggan kamu.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover" id="reviews-table">
            <thead>
              <tr>
                <th style="width:50px;">#</th>
                <th>Nama Penyewa</th>
                <th>No. HP</th>
                <th style="text-align:center; width:95px;">Rating Kurir</th>
                <th style="text-align:center; width:95px;">Rating Laptop</th>
                <th style="min-width:140px;">Respon Admin &amp; Bot</th>
                <th>Saran Layanan</th>
                <th style="text-align:center; width:110px;">Rekomendasi</th>
                <th>Tanggal</th>
                <th style="text-align:center; width:60px;">Aksi</th>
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
                <td style="font-size:12px;">
                  <?php if (!empty($rv['kesesuaian_admin'])): ?>
                    <?php if ($rv['kesesuaian_admin'] === 'sudah_sesuai'): ?>
                      <span class="badge badge-light-success font-weight-bold" style="font-size:11px;">Sesuai</span>
                    <?php else: ?>
                      <span class="badge badge-light-danger font-weight-bold" style="font-size:11px;">Belum Sesuai</span>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                  <?php if (!empty($rv['masukan_admin'])): ?>
                    <div class="text-muted mt-1" style="font-size:11px; font-style:italic; max-width:200px; word-break:break-word;" title="<?= esc($rv['masukan_admin']) ?>">
                      "<?= esc(mb_strimwidth($rv['masukan_admin'], 0, 50, '...')) ?>"
                    </div>
                  <?php endif; ?>
                </td>
                <td>
                  <?= !empty($rv['saran']) ? esc($rv['saran']) : '<span class="text-muted">—</span>' ?>
                </td>
                <td style="text-align:center;">
                  <?php if($rv['rekomendasi'] === '1' || $rv['rekomendasi'] === 1): ?>
                    <span class="rekomen-badge yes">Ya</span>
                  <?php elseif($rv['rekomendasi'] === '0' || $rv['rekomendasi'] === 0): ?>
                    <span class="rekomen-badge no">Tidak</span>
                  <?php else: ?>
                    <span class="rekomen-badge null">—</span>
                  <?php endif; ?>
                </td>
                <td style="font-size:12px;white-space:nowrap;color:#8B8B9E;">
                  <?= date('d M Y H:i', strtotime($rv['created_at'])) ?>
                </td>
                <td style="text-align:center;">
                  <button type="button" class="btn btn-sm btn-icon btn-light-primary" onclick="viewDetail(<?= $rv['review_id'] ?? $rv['id'] ?? 0 ?>)" title="Lihat Detail Ulasan">
                    <i class="feather icon-eye"></i>
                  </button>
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

      <!-- TAB 2: FEEDBACK FORM SEWA (RESPON ADMIN & BOT) -->
      <div class="tab-pane fade" id="tab-checkout" role="tabpanel">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <p class="text-muted mb-0" style="font-size:12.5px;">
            Daftar evaluasi dan masukan dari pelanggan mengenai respon admin &amp; bot WhatsApp saat pengisian formulir sewa awal.
          </p>
        </div>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th style="width:40px;">#</th>
                <th>No. Invoice / Order</th>
                <th>Nama Penyewa</th>
                <th>No. WhatsApp</th>
                <th style="min-width:130px;">Respon Admin &amp; Bot</th>
                <th>Komentar &amp; Masukan Pelanggan</th>
                <th>Tanggal Order</th>
                <th style="text-align:center; width:60px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($checkout_feedback)): ?>
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">
                    <i class="feather icon-inbox fa-2x mb-2 d-block" style="opacity:.3;"></i>
                    Belum ada masukan respon admin / bot dari formulir sewa.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($checkout_feedback as $cfIdx => $cf): ?>
                  <tr>
                    <td><?= $cfIdx + 1 ?></td>
                    <td>
                      <a href="<?= site_url('erp/rentals-detail/' . $cf['rental_id']) ?>" class="font-weight-bold text-primary">
                        <?= esc($cf['invoice_number'] ?: ('#' . $cf['rental_id'])) ?>
                      </a>
                    </td>
                    <td><strong><?= esc($cf['nama_pribadi'] ?: ($cf['nama_perusahaan'] ?: '—')) ?></strong></td>
                    <td><?= !empty($cf['whatsapp']) ? esc($cf['whatsapp']) : '<span class="text-muted">—</span>' ?></td>
                    <td>
                      <?php if (($cf['kesesuaian_admin'] ?? '') === 'belum_sesuai'): ?>
                        <span class="badge badge-light-danger font-weight-bold" style="font-size:11px;">Belum Sesuai</span>
                      <?php elseif (($cf['kesesuaian_admin'] ?? '') === 'sudah_sesuai'): ?>
                        <span class="badge badge-light-success font-weight-bold" style="font-size:11px;">Sudah Sesuai</span>
                      <?php else: ?>
                        <span class="text-muted">—</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if (!empty($cf['masukan_admin'])): ?>
                        <span style="font-style:italic; color:#1e293b; font-size:12.5px;">"<?= esc($cf['masukan_admin']) ?>"</span>
                      <?php else: ?>
                        <span class="text-muted" style="font-size:11.5px;">(Pelanggan memilih status respon tanpa catatan tambahan)</span>
                      <?php endif; ?>
                    </td>
                    <td style="font-size:12px;white-space:nowrap;color:#8B8B9E;">
                      <?= !empty($cf['created_at']) ? date('d M Y H:i', strtotime($cf['created_at'])) : '—' ?>
                    </td>
                    <td style="text-align:center;">
                      <a href="<?= site_url('erp/rentals-detail/' . $cf['rental_id']) ?>" class="btn btn-sm btn-icon btn-light-primary" title="Lihat Detail Rental">
                        <i class="feather icon-arrow-right"></i>
                      </a>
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

<!-- Modal Detail Review -->
<div class="modal fade" id="reviewDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 5px 20px rgba(0,0,0,.15);">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title font-weight-bold"><i class="feather icon-star mr-2"></i>Detail Ulasan Pelanggan</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" style="background:#f8fafc; max-height: 480px; overflow-y: auto;">
        <div id="modal_loading" class="text-center py-4">
          <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
          <p class="mt-2 text-muted">Memuat detail...</p>
        </div>
        <div id="modal_content" style="display:none;">
          <!-- Customer Info -->
          <div class="card mb-3 border-0 shadow-sm" style="border-radius:10px;">
            <div class="card-body py-3">
              <h6 class="font-weight-bold text-primary mb-3">Informasi Pelanggan</h6>
              <div class="mb-1 text-muted" style="font-size:13px;">Nama Penyewa: <strong class="text-dark" id="det_nama"></strong></div>
              <div class="mb-1 text-muted" style="font-size:13px;">No. HP / Whatsapp: <strong class="text-dark" id="det_hp"></strong></div>
              <div class="mb-1 text-muted" style="font-size:13px;">Saran / Feedback Layanan: <span class="text-dark font-weight-bold" id="det_saran"></span></div>
              <div class="mt-2 pt-2 border-top text-muted" style="font-size:13px;" id="det_admin_wrap">
                Respon Admin &amp; Bot CS: <span id="det_admin_status"></span>
              </div>
              <div class="mt-1 text-muted" style="font-size:13px;" id="det_masukan_admin_wrap">
                Masukan Admin &amp; Bot: <span class="text-dark font-italic font-weight-bold" id="det_masukan_admin"></span>
              </div>
            </div>
          </div>

          <h6 class="font-weight-bold text-muted mb-2 px-1" style="font-size:13px;">Pertanyaan &amp; Jawaban Form</h6>
          <div id="det_answers_container"></div>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
function copyLink() {
  var url = document.getElementById('public-review-url').textContent;
  navigator.clipboard.writeText(url).then(function() {
    var btn = event.target;
    btn.textContent = '✓ Tersalin!';
    setTimeout(function(){ btn.textContent = '📋 Salin Link'; }, 2000);
  });
}

function viewDetail(id) {
  $('#modal_loading').show();
  $('#modal_content').hide();
  $('#reviewDetailModal').modal('show');
  
  $.ajax({
    url: '<?= site_url("erp/rental-reviews/get-details") ?>/' + id,
    type: 'GET',
    dataType: 'json',
    success: function(response) {
      if (response.error) {
        toastr.error(response.error);
        $('#reviewDetailModal').modal('hide');
        return;
      }
      
      // Populate customer info
      $('#det_nama').text(response.review.nama_penyewa);
      $('#det_hp').text(response.review.no_hp || '—');
      $('#det_saran').text(response.review.saran || '—');

      // Populate admin / bot evaluation
      if (response.review.kesesuaian_admin) {
        var statusBadge = response.review.kesesuaian_admin === 'sudah_sesuai' 
          ? '<span class="badge badge-light-success font-weight-bold">Sudah Sesuai</span>' 
          : '<span class="badge badge-light-danger font-weight-bold">Belum Sesuai</span>';
        $('#det_admin_status').html(statusBadge);
        $('#det_admin_wrap').show();
      } else {
        $('#det_admin_wrap').hide();
      }

      if (response.review.masukan_admin) {
        $('#det_masukan_admin').text('"' + response.review.masukan_admin + '"');
        $('#det_masukan_admin_wrap').show();
      } else {
        $('#det_masukan_admin_wrap').hide();
      }
      
      // Populate answers
      var container = $('#det_answers_container');
      container.empty();
      
      $.each(response.answers, function(index, ans) {
        var categoryLabel = ans.category === 'kurir' ? 'Kurir' : 'Laptop';
        var categoryClass = ans.category === 'kurir' ? 'text-success' : 'text-info';
        
        var answerHtml = '';
        if (ans.question_type === 'rating') {
          var stars = '';
          var rating = parseInt(ans.answer_value || 0);
          for (var i = 1; i <= 5; i++) {
            if (i <= rating) {
              stars += '<span style="color: #FFB800; font-size: 18px;">★</span>';
            } else {
              stars += '<span style="color: #e2e8f0; font-size: 18px;">★</span>';
            }
          }
          answerHtml = '<div style="margin-top: 4px;">' + stars + ' <span class="badge badge-light ml-2" style="font-weight:700;">' + rating + '/5</span></div>';
        } else {
          answerHtml = '<p class="mb-0 mt-1 text-dark" style="font-size:13px; font-style:italic;">"' + (ans.answer_value || '—') + '"</p>';
        }
        
        var borderLeftColor = ans.category === 'kurir' ? '#00C896' : '#1E88E5';
        var card = '<div class="card mb-2 border-0 shadow-sm" style="border-radius:10px; border-left: 4px solid ' + borderLeftColor + ' !important;">' +
                     '<div class="card-body py-2 px-3">' +
                       '<span class="font-weight-bold ' + categoryClass + '" style="font-size:10px; text-transform:uppercase; letter-spacing:.5px;">' + categoryLabel + '</span>' +
                       '<div class="font-weight-bold mt-1" style="font-size:13px; color:#2e3a59;">' + ans.question_text + '</div>' +
                       answerHtml +
                     '</div>' +
                   '</div>';
        container.append(card);
      });
      
      $('#modal_loading').hide();
      $('#modal_content').show();
    },
    error: function() {
      toastr.error('Gagal mengambil data detail.');
      $('#reviewDetailModal').modal('hide');
    }
  });
}
</script>