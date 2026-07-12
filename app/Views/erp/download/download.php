<?php
$is_guest = !isset($user_info) || (isset($user_info['user_id']) && $user_info['user_id'] == 0) || (isset($user_info['username']) && $user_info['username'] == 'guest');
$col_class = $is_guest ? 'col-lg-10 col-md-12' : 'col-lg-6 col-md-8';
?>
<!-- Title Header matching erp/bugs style -->
<?php if (!$is_guest): ?>
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Download My ISN Mobile
      </h4>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="row justify-content-center">
  <div class="<?= $col_class ?>">
    <!-- Main Card styled like bugs_list card -->
    <div class="card mb-4" style="border-radius: 12px; border: none; box-shadow: 0 1px 5px rgba(0,0,0,0.07); background: #fff; overflow: hidden;">
      <div class="card-body p-5">
        
        <!-- App Identity -->
        <div class="text-center mb-4">
          <div class="mx-auto text-white rounded-circle d-flex align-items-center justify-content-center mb-3" 
               style="width: 76px; height: 76px; background: linear-gradient(135deg, #7e57c2, #6366f1); box-shadow: 0 8px 20px rgba(99, 102, 241, 0.25);">
            <i data-feather="smartphone" style="width: 38px; height: 38px; stroke-width: 1.8;"></i>
          </div>
          <h4 class="font-weight-bold mb-1" style="color: #1e293b;">My ISN Mobile App</h4>
          <p class="text-muted small">Kelola tugas, absensi, dan data HRIS Anda dalam genggaman secara instan.</p>
        </div>

        <!-- Release Info / Status -->
        <div class="p-4 mb-4" style="background-color: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0;">
          <?php if ($latest): ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="text-muted font-weight-bold small text-uppercase" style="letter-spacing: 0.5px;">Versi Terbaru</span>
              <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: #6366f1; border: 1px solid rgba(99, 102, 241, 0.2); font-size: 13px; font-weight: 700; padding: 6px 12px; border-radius: 20px;">
                v<?= esc($latest['version']) ?>
              </span>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="text-muted font-weight-bold small text-uppercase" style="letter-spacing: 0.5px;">Ukuran File</span>
              <span class="font-weight-bold text-dark" style="font-size: 14px;"><?= esc($latest['app_size'] ?: 'Unknown') ?></span>
            </div>
            
            <hr style="border-top: 1px solid #e2e8f0; margin: 15px 0;">
            
            <div class="notes-section">
              <h6 class="font-weight-bold text-dark mb-2" style="font-size: 13px;"><i class="feather icon-info mr-1 text-primary"></i> Apa Yang Baru:</h6>
              <div class="text-secondary small" style="line-height: 1.5; white-space: pre-wrap; max-height: 120px; overflow-y: auto; padding-right: 5px;">
                <?= nl2br(esc($latest['notes'])) ?>
              </div>
            </div>
          <?php else: ?>
            <div class="text-center py-4">
              <div class="text-warning mb-2" style="font-size: 28px;">⚠️</div>
              <p class="mb-0 text-muted font-weight-bold small">Belum ada versi APK yang dirilis di sistem.</p>
            </div>
          <?php endif; ?>
        </div>

        <!-- Download Action Button -->
        <?php if ($latest): ?>
          <div class="text-center">
            <a href="<?= esc($latest['link']) ?>" class="btn btn-primary btn-lg btn-block py-3 font-weight-bold shadow-sm" 
               style="background: linear-gradient(135deg, #7e57c2, #6366f1); border: none; border-radius: 8px; font-size: 15px; letter-spacing: 0.5px; transition: all 0.2s ease-in-out;">
              <i data-feather="download-cloud" class="mr-2" style="width: 18px; height: 18px; stroke-width: 2.2;"></i> 
              DOWNLOAD APK SEKARANG
            </a>
            <p class="small text-muted mt-3 mb-0" style="font-size: 11px;">
              <i data-feather="shield" class="mr-1 text-success" style="width: 14px; height: 14px; vertical-align: middle;"></i>
              Aman untuk diunduh dan dipasang langsung pada perangkat Android Anda.
            </p>
          </div>
        <?php endif; ?>
        
      </div>
    </div>
  </div>
</div>

<style>
  /* Hover effect for the gradient button */
  .btn-primary:hover {
    filter: brightness(1.08);
    transform: translateY(-1px);
    box-shadow: 0 5px 15px rgba(99, 102, 241, 0.3) !important;
  }
</style>