<?php
/**
 * Halaman kelola versi aplikasi Android (ERP HRIS).
 * Sumber data: tabel baru `app_versi` — baris id terbesar = versi teraktif.
 * URL JSON yang dibaca aplikasi: erp/app-version?format=json (konten sama dengan halaman ini).
 */

use App\Libraries\AppVersi;

$v_versi   = old('versi', isset($versi_terbaru['versi']) ? $versi_terbaru['versi'] : AppVersi::VERSI_BAWAAN);
$v_build   = old('build', isset($versi_terbaru['build']) ? $versi_terbaru['build'] : AppVersi::BUILD_BAWAAN);
$v_wajib   = old('wajib', isset($versi_terbaru['wajib']) ? (int) $versi_terbaru['wajib'] : 0);
$v_catatan = old('catatan', isset($versi_terbaru['catatan']) ? $versi_terbaru['catatan'] : '');
$v_tautan  = old('tautan', isset($versi_terbaru['tautan']) ? $versi_terbaru['tautan'] : '');

// Saran tautan: APK terakhir pada tabel lama ci_app_versions (hanya dibaca).
$saran_tautan = isset($apk_terakhir['link']) ? $apk_terakhir['link'] : '';
if ($v_tautan === '' && $saran_tautan !== '') {
    $v_tautan = $saran_tautan;
}
?>

<style>
  .av-card { background: #fff; border-radius: 12px; border: none; box-shadow: 0 1px 5px rgba(0,0,0,.07); }
  .av-label { font-size: 11px; color: #8492a6; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; }
  .av-value { font-size: 24px; font-weight: 700; line-height: 1.2; }
  .av-catatan { white-space: pre-wrap; line-height: 1.5; font-size: 12.5px; color: #64748b; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px; max-height: 160px; overflow-y: auto; }
  .av-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; word-break: break-all; }
</style>

<!-- Header -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">Manajemen Versi Aplikasi</h4>
      <div>
        <a href="<?= site_url('erp/app-version/kelola') ?>" class="btn btn-sm btn-light" style="border-radius:8px;font-weight:600;">
          <i class="feather icon-upload-cloud mr-1"></i> Kelola APK &amp; riwayat unggahan
        </a>
        <a href="<?= esc($json_url) ?>" target="_blank" class="btn btn-sm btn-light-primary" style="border-radius:8px;font-weight:600;">
          <i class="feather icon-code mr-1"></i> Lihat JSON aplikasi
        </a>
      </div>
    </div>
    <div class="text-muted mt-1" style="font-size:12.5px;">
      Aplikasi Android membaca data ini otomatis dari
      <span class="av-mono"><?= esc($json_url) ?></span>
      (atau header <span class="av-mono">Accept: application/json</span>).
    </div>
  </div>
</div>

<!-- Notifikasi -->
<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success" style="border-radius:8px;">
    <i class="feather icon-check-circle mr-1"></i> <?= esc(session()->getFlashdata('success')) ?>
  </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger" style="border-radius:8px;">
    <i class="feather icon-alert-triangle mr-1"></i> <?= esc(session()->getFlashdata('error')) ?>
  </div>
<?php endif; ?>

<!-- Peringatan tabel belum siap -->
<?php if (!$tabel_siap): ?>
  <div class="alert alert-warning" style="border-radius:8px;">
    <div class="font-weight-bold mb-1">
      <i class="feather icon-database mr-1"></i> Tabel <span class="av-mono">app_versi</span> belum ada.
    </div>
    <div style="font-size:13px;" class="mb-2">
      Sementara ini endpoint JSON memakai nilai bawaan (versi <?= esc(AppVersi::VERSI_BAWAAN) ?>, build <?= (int) AppVersi::BUILD_BAWAAN ?>).
      Buat tabelnya lewat tombol di bawah (hanya menjalankan <span class="av-mono">CREATE TABLE IF NOT EXISTS</span>), atau jalankan DDL berikut di MySQL:
    </div>
    <a href="<?= site_url('erp/app-version/buat-tabel') ?>" class="btn btn-sm btn-warning mb-2" style="border-radius:8px;font-weight:600;">
      <i class="feather icon-plus-square mr-1"></i> Buat tabel app_versi sekarang
    </a>
    <textarea class="form-control av-mono" rows="9" readonly onclick="this.select()"><?= esc(AppVersi::ddl()) ?></textarea>
  </div>
<?php endif; ?>

<!-- Kartu versi teraktif -->
<div class="row mb-4">
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="av-card p-3" style="border-left:3px solid #6366f1;">
      <div class="av-label">Versi teraktif</div>
      <div class="av-value text-primary"><?= esc($v_versi) ?></div>
      <div class="av-label mt-1">dibaca aplikasi</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="av-card p-3" style="border-left:3px solid #06b6d4;">
      <div class="av-label">Build</div>
      <div class="av-value" style="color:#06b6d4;"><?= (int) $v_build ?></div>
      <div class="av-label mt-1">nomor build</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="av-card p-3" style="border-left:3px solid <?= $v_wajib ? '#ef4444' : '#10b981' ?>;">
      <div class="av-label">Update wajib</div>
      <div class="av-value <?= $v_wajib ? 'text-danger' : 'text-success' ?>"><?= $v_wajib ? 'WAJIB' : 'Tidak wajib' ?></div>
      <div class="av-label mt-1"><?= $v_wajib ? 'pengguna harus update' : 'update opsional' ?></div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="av-card p-3" style="border-left:3px solid #94a3b8;">
      <div class="av-label">Terakhir diubah</div>
      <div style="font-size:15px;font-weight:700;">
        <?= esc(isset($versi_terbaru['diubah']) && $versi_terbaru['diubah'] ? $versi_terbaru['diubah'] : '-') ?>
      </div>
      <div class="av-label mt-1">oleh <?= esc(isset($versi_terbaru['oleh']) && $versi_terbaru['oleh'] ? $versi_terbaru['oleh'] : '-') ?></div>
    </div>
  </div>
</div>

<div class="row">
  <!-- Form ubah versi -->
  <div class="col-xl-6 mb-4">
    <div class="av-card">
      <div class="card-header bg-white py-3" style="border-bottom:1px solid rgba(0,0,0,.06);">
        <h5 class="mb-0 font-weight-bold" style="color:#2e3a59;">
          <i class="feather icon-edit-2 mr-2 text-primary"></i>Ubah versi aplikasi
        </h5>
      </div>
      <?php if (!$bisa_ubah): ?>
        <div class="card-body">
          <div class="alert alert-light mb-0" style="border-radius:8px;">
            Anda tidak punya hak untuk mengubah versi aplikasi (hubungi admin perusahaan).
          </div>
        </div>
      <?php else: ?>
      <?= form_open(site_url('erp/app-version/simpan'), ['autocomplete' => 'off', 'id' => 'form-app-versi']) ?>
        <?= csrf_field() ?>
        <div class="card-body">
          <div class="form-group">
            <label class="font-weight-bold text-dark">Versi <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="versi" maxlength="20" required
                   placeholder="Contoh: 1.3.2" value="<?= esc($v_versi) ?>" style="border-radius:8px;">
            <small class="text-muted">Maksimal 20 karakter (contoh: <?= esc(AppVersi::VERSI_BAWAAN) ?>).</small>
          </div>
          <div class="form-group">
            <label class="font-weight-bold text-dark">Build <span class="text-danger">*</span></label>
            <input type="number" min="1" step="1" class="form-control" name="build" required
                   value="<?= (int) $v_build ?>" style="border-radius:8px;">
            <small class="text-muted">Angka bulat, harus naik setiap rilis (build sekarang: <?= (int) $v_build ?>).</small>
          </div>
          <div class="form-group">
            <div class="custom-control custom-switch">
              <input type="checkbox" class="custom-control-input" id="wajib" name="wajib" value="1" <?= $v_wajib ? 'checked' : '' ?>>
              <label class="custom-control-label font-weight-bold" for="wajib" style="cursor:pointer;color:#ef4444;">
                Update wajib (pengguna tidak bisa melewati update ini)
              </label>
            </div>
          </div>
          <div class="form-group">
            <label class="font-weight-bold text-dark">Catatan rilis</label>
            <textarea class="form-control" name="catatan" rows="4" placeholder="Apa saja yang baru di versi ini?" style="border-radius:8px;"><?= esc($v_catatan) ?></textarea>
          </div>
          <div class="form-group mb-0">
            <label class="font-weight-bold text-dark">Tautan unduhan / Play Store</label>
            <input type="text" class="form-control" name="tautan" placeholder="https://.../app-release.apk" value="<?= esc($v_tautan) ?>" style="border-radius:8px;">
            <small class="text-muted">Harus diawali http:// atau https://. Kosongkan bila belum ada.</small>
          </div>
        </div>
        <div class="card-footer bg-white text-right" style="border-top:1px solid rgba(0,0,0,.06);">
          <button type="submit" class="btn btn-primary" style="border-radius:8px;font-weight:600;">
            <i class="feather icon-save mr-1"></i> Simpan versi
          </button>
        </div>
      <?= form_close() ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Catatan rilis versi aktif -->
  <div class="col-xl-6 mb-4">
    <div class="av-card h-100">
      <div class="card-header bg-white py-3" style="border-bottom:1px solid rgba(0,0,0,.06);">
        <h5 class="mb-0 font-weight-bold" style="color:#2e3a59;">
          <i class="feather icon-file-text mr-2 text-primary"></i>Catatan rilis versi aktif
        </h5>
      </div>
      <div class="card-body">
        <?php if (!empty($versi_terbaru)): ?>
          <div class="mb-2">
            <span class="badge badge-light-primary">v<?= esc($versi_terbaru['versi']) ?></span>
            <span class="badge badge-light-info">build <?= (int) $versi_terbaru['build'] ?></span>
            <?php if (!empty($versi_terbaru['wajib'])): ?>
              <span class="badge badge-light-danger">WAJIB</span>
            <?php endif; ?>
          </div>
          <div class="av-catatan mb-3"><?= esc((string) $versi_terbaru['catatan']) !== '' ? esc((string) $versi_terbaru['catatan']) : 'Belum ada catatan rilis.' ?></div>
          <div class="av-label mb-1">Tautan unduhan</div>
          <?php if (!empty($versi_terbaru['tautan'])): ?>
            <a class="av-mono" href="<?= esc($versi_terbaru['tautan']) ?>" target="_blank" rel="noopener"><?= esc($versi_terbaru['tautan']) ?></a>
          <?php else: ?>
            <div class="text-muted" style="font-size:12.5px;">Belum diisi.</div>
          <?php endif; ?>
        <?php else: ?>
          <div class="text-muted" style="font-size:13px;">
            Belum ada baris di tabel <span class="av-mono">app_versi</span>.
            Aplikasi Android sementara membaca nilai bawaan: versi <?= esc(AppVersi::VERSI_BAWAAN) ?>, build <?= (int) AppVersi::BUILD_BAWAAN ?>.
          </div>
        <?php endif; ?>

        <hr>
        <div class="av-label mb-1">Contoh respons JSON yang dibaca aplikasi</div>
        <textarea class="form-control av-mono" rows="4" readonly onclick="this.select()"><?= esc(AppVersi::toJson($versi_terbaru)) ?></textarea>
      </div>
    </div>
  </div>
</div>

<!-- Riwayat 10 perubahan terakhir -->
<div class="row">
  <div class="col-12 mb-4">
    <div class="av-card">
      <div class="card-header bg-white py-3" style="border-bottom:1px solid rgba(0,0,0,.06);">
        <h5 class="mb-0 font-weight-bold" style="color:#2e3a59;">
          <i class="feather icon-clock mr-2 text-primary"></i>10 perubahan terakhir
        </h5>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle" style="width:100%;">
            <thead>
              <tr>
                <th style="width:60px;">ID</th>
                <th style="width:110px;">Versi</th>
                <th style="width:80px;">Build</th>
                <th style="width:100px;">Wajib</th>
                <th style="width:150px;">Diubah</th>
                <th style="width:140px;">Oleh</th>
                <th>Catatan rilis</th>
                <th style="width:180px;">Tautan</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($riwayat)): ?>
                <?php foreach ($riwayat as $i => $r): ?>
                  <tr<?= $i === 0 ? ' style="background:#f8faff;"' : '' ?>>
                    <td class="av-mono">#<?= (int) $r['id'] ?><?= $i === 0 ? ' <span class="badge badge-primary">aktif</span>' : '' ?></td>
                    <td><span class="badge badge-light-primary"><?= esc($r['versi']) ?></span></td>
                    <td><?= (int) $r['build'] ?></td>
                    <td>
                      <?php if (!empty($r['wajib'])): ?>
                        <span class="badge badge-light-danger">Wajib</span>
                      <?php else: ?>
                        <span class="badge badge-light-secondary">Opsional</span>
                      <?php endif; ?>
                    </td>
                    <td style="font-size:12.5px;"><?= esc((string) $r['diubah']) ?></td>
                    <td style="font-size:12.5px;"><?= esc((string) $r['oleh']) ?></td>
                    <td style="font-size:12.5px;max-width:320px;"><?= esc((string) $r['catatan']) ?></td>
                    <td class="av-mono">
                      <?php if (!empty($r['tautan'])): ?>
                        <a href="<?= esc($r['tautan']) ?>" target="_blank" rel="noopener">buka tautan</a>
                      <?php else: ?>
                        <span class="text-muted">-</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="8" class="text-center text-muted py-4">
                    Belum ada riwayat perubahan versi.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
