<?php
/**
 * Halaman admin: pengingat "masa sewa berakhir H-1" (modul baru).
 * Semua yang tampil di sini hanya MEMBACA data (mode uji / daftar penerima).
 * Pengiriman nyata baru jalan setelah flag enabled dinyalakan Owner.
 */
$cfg      = $setelan['cfg'] ?? [];
$siap     = $rencana['siap'] ?? [];
$dilewati = $rencana['dilewati'] ?? [];
$enabled  = !empty($cfg['enabled']);
$dryRun   = !empty($cfg['dry_run']);
$csrf     = $csrf_hash ?? csrf_hash();
?>
<div class="card mb-3">
  <div class="card-body py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:10px">
      <div>
        <h5 class="mb-0">⏳ Pengingat Masa Sewa Berakhir (H-1)</h5>
        <small class="text-muted">Menawarkan perpanjangan sewa atau penjemputan unit, sehari sebelum masa sewa habis</small>
      </div>
      <div class="d-flex align-items-center flex-wrap" style="gap:8px">
        <span class="badge <?= $enabled ? 'badge-success' : 'badge-danger' ?> px-3 py-2">
          Kirim nyata: <?= $enabled ? 'NYALA' : 'MATI' ?>
        </span>
        <span class="badge <?= $dryRun ? 'badge-warning' : 'badge-secondary' ?> px-3 py-2">
          Mode uji (dry-run): <?= $dryRun ? 'AKTIF' : 'mati' ?>
        </span>
        <span class="badge badge-info px-3 py-2">
          Token WA: <?= !empty($wa_config['token']) ? 'terhubung' : 'belum ada' ?>
        </span>
      </div>
    </div>
    <?php if (!$enabled || $dryRun): ?>
      <div class="alert alert-warning mt-3 mb-0 py-2">
        <strong>Aman.</strong> Selama <em>enabled</em> MATI atau <em>dry-run</em> AKTIF, modul ini hanya
        menampilkan daftar penerima dan isi pesan — tidak ada pesan yang dikirim ke pelanggan.
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="row">
  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header"><h6 class="mb-0">Setelan &amp; Flag</h6></div>
      <div class="card-body">
        <form id="form-setelan" onsubmit="return simpanSetelan(event)">
          <input type="hidden" name="csrf_test_name" value="<?= $csrf ?>">
          <div class="form-group mb-2">
            <label class="mb-1">Saklar pengiriman nyata</label>
            <select name="enabled" class="form-control form-control-sm">
              <option value="0" <?= $enabled ? '' : 'selected' ?>>MATI (mode uji saja)</option>
              <option value="1" <?= $enabled ? 'selected' : '' ?>>NYALA (boleh kirim setelah ACC Owner)</option>
            </select>
          </div>
          <div class="form-group mb-2">
            <label class="mb-1">Mode uji (dry-run)</label>
            <select name="dry_run" class="form-control form-control-sm">
              <option value="1" <?= $dryRun ? 'selected' : '' ?>>AKTIF — hanya daftar + pesan</option>
              <option value="0" <?= $dryRun ? '' : 'selected' ?>>mati — bukan uji lagi</option>
            </select>
          </div>
          <div class="row">
            <div class="col-6 form-group mb-2">
              <label class="mb-1">Jam kirim mulai</label>
              <input type="time" name="jam_mulai" class="form-control form-control-sm" value="<?= esc($cfg['jam_mulai'] ?? '07:00') ?>">
            </div>
            <div class="col-6 form-group mb-2">
              <label class="mb-1">Jam kirim selesai</label>
              <input type="time" name="jam_selesai" class="form-control form-control-sm" value="<?= esc($cfg['jam_selesai'] ?? '20:00') ?>">
            </div>
          </div>
          <div class="row">
            <div class="col-4 form-group mb-2">
              <label class="mb-1">Maks/run</label>
              <input type="number" name="maks_kirim_per_run" class="form-control form-control-sm" value="<?= (int) ($cfg['maks_kirim_per_run'] ?? 25) ?>">
            </div>
            <div class="col-4 form-group mb-2">
              <label class="mb-1">Jeda (detik)</label>
              <input type="number" name="jeda_detik" class="form-control form-control-sm" value="<?= (int) ($cfg['jeda_detik'] ?? 8) ?>">
            </div>
            <div class="col-4 form-group mb-2">
              <label class="mb-1">Variasi</label>
              <input type="number" name="jeda_jitter_detik" class="form-control form-control-sm" value="<?= (int) ($cfg['jeda_jitter_detik'] ?? 3) ?>">
            </div>
          </div>
          <div class="form-group mb-2">
            <label class="mb-1">Hanya status_approve = disetujui?</label>
            <select name="wajib_disetujui" class="form-control form-control-sm">
              <option value="0" <?= empty($cfg['wajib_disetujui']) ? 'selected' : '' ?>>tidak (semua sewa berjalan)</option>
              <option value="1" <?= !empty($cfg['wajib_disetujui']) ? 'selected' : '' ?>>ya (lebih ketat)</option>
            </select>
          </div>
          <div class="form-group mb-2">
            <label class="mb-1">Tanggal selesai dari tanggal_kirim + lama_sewa?</label>
            <select name="pakai_tanggal_kirim" class="form-control form-control-sm">
              <option value="0" <?= empty($cfg['pakai_tanggal_kirim']) ? 'selected' : '' ?>>tidak (tanggal_jemput / invoice_due_date)</option>
              <option value="1" <?= !empty($cfg['pakai_tanggal_kirim']) ? 'selected' : '' ?>>ya (hitung ulang)</option>
            </select>
          </div>
          <div class="form-group mb-2">
            <label class="mb-1">Catat pesan ke riwayat bot (bot_wa_history)?</label>
            <select name="tulis_riwayat_bot" class="form-control form-control-sm">
              <option value="1" <?= !empty($cfg['tulis_riwayat_bot']) ? 'selected' : '' ?>>ya (bot tahu konteks percakapan)</option>
              <option value="0" <?= empty($cfg['tulis_riwayat_bot']) ? 'selected' : '' ?>>tidak</option>
            </select>
          </div>
          <div class="form-group mb-2">
            <label class="mb-1">Percobaan gagal boleh dicoba lagi hari yang sama?</label>
            <select name="coba_ulang_gagal" class="form-control form-control-sm">
              <option value="0" <?= empty($cfg['coba_ulang_gagal']) ? 'selected' : '' ?>>tidak (sekali per tanggal)</option>
              <option value="1" <?= !empty($cfg['coba_ulang_gagal']) ? 'selected' : '' ?>>ya (coba ulang kalau gagal)</option>
            </select>
          </div>
          <div class="form-group mb-3">
            <label class="mb-1">Template pesan</label>
            <textarea name="template" rows="8" class="form-control form-control-sm"><?= esc($setelan['template'] ?? '') ?></textarea>
            <small class="text-muted">
              Variabel: {sapaan} {panggilan} {tanggal} {jumlah_unit} {jenis_sewa} {invoice_number} {hari}
            </small>
          </div>
          <button class="btn btn-sm btn-primary" type="submit">Simpan setelan</button>
          <span id="hasil-setelan" class="ml-2 small"></span>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Mode Uji — daftar penerima &amp; isi pesan</h6>
        <form method="get" class="d-flex align-items-center" style="gap:6px">
          <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= esc($rencana['target_date'] ?? '') ?>">
          <button class="btn btn-sm btn-outline-secondary" type="submit">Tampilkan</button>
        </form>
      </div>
      <div class="card-body">
        <p class="mb-2">
          Tanggal selesai <strong><?= esc($rencana['target_indo'] ?? '-') ?></strong>
          (<?= esc($rencana['hari'] ?? '') ?>) —
          <span class="badge badge-success"><?= (int) ($rencana['jumlah_siap'] ?? 0) ?> siap</span>
          <span class="badge badge-warning"><?= (int) ($rencana['jumlah_dilewati'] ?? 0) ?> dilewati</span>
          <span class="badge badge-secondary"><?= (int) ($rencana['jumlah_terkirim'] ?? 0) ?> sudah terkirim</span>
        </p>

        <?php if (empty($siap)): ?>
          <div class="alert alert-secondary py-2 mb-2">Tidak ada sewa yang masa sewanya berakhir pada tanggal ini.</div>
        <?php endif; ?>

        <?php foreach ($siap as $i => $p): ?>
          <div class="border rounded p-2 mb-2">
            <div class="small">
              <strong><?= esc($p['nama']) ?></strong>
              <span class="text-muted">— <?= esc($p['jenis_sewa']) ?>, <?= esc($p['jumlah_unit']) ?>,
                rental_id=<?= (int) $p['rental_id'] ?>, selesai <?= esc($p['tanggal_selesai']) ?>
                (sumber: <?= esc($p['sumber_tanggal']) ?>)</span>
            </div>
            <pre class="mb-0 mt-1 p-2 bg-light small" style="white-space:pre-wrap"><?= esc($p['pesan']) ?></pre>
          </div>
        <?php endforeach; ?>

        <?php if (!empty($dilewati)): ?>
          <h6 class="mt-3">Dilewati (aturan lewati)</h6>
          <ul class="small mb-0">
            <?php foreach ($dilewati as $p): ?>
              <li><?= esc($p['nama']) ?> (rental_id=<?= (int) $p['rental_id'] ?>) — <?= esc($p['alasan']) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h6 class="mb-0">Riwayat pengiriman modul ini</h6></div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0">
          <thead><tr><th>Waktu</th><th>Nama</th><th>Nomor</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (empty($log)): ?>
            <tr><td colspan="4" class="text-muted small">Belum ada pengiriman (modul masih mode uji).</td></tr>
          <?php else: foreach ($log as $l): ?>
            <tr>
              <td class="small"><?= esc(date('d/m/Y H:i', strtotime((string) $l['sent_at']))) ?></td>
              <td class="small"><?= esc($l['nama']) ?></td>
              <td class="small"><?= esc(substr((string) $l['phone'], 0, 4)) ?>****</td>
              <td class="small"><?= esc($l['status']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
function simpanSetelan(e) {
  e.preventDefault();
  const data = new FormData(document.getElementById('form-setelan'));
  fetch('<?= site_url('erp/reminder-sewa-h1/setelan') ?>', { method: 'POST', body: data })
    .then(r => r.json())
    .then(j => {
      document.getElementById('hasil-setelan').textContent = j.message || (j.success ? 'Tersimpan.' : 'Gagal.');
    })
    .catch(() => { document.getElementById('hasil-setelan').textContent = 'Gagal menyimpan.'; });
  return false;
}
</script>
