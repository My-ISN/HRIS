<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <title>Mode Kurir GPS — ISKOM</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
  <style>
    body { background:#f1f5f9; font-family: system-ui, -apple-system, sans-serif; padding:16px; }
    .drv-card { background:#fff; border-radius:16px; padding:20px; box-shadow:0 4px 18px rgba(15,23,42,.08); max-width:480px; margin:0 auto; }
    .pulse-dot { width:12px; height:12px; border-radius:50%; background:#16a34a; display:inline-block; animation:pulse 1.5s infinite; }
    @keyframes pulse { 0% { box-shadow:0 0 0 0 rgba(22,163,74,.6); } 70% { box-shadow:0 0 0 10px rgba(22,163,74,0); } 100% { box-shadow:0 0 0 0 rgba(22,163,74,0); } }
  </style>
</head>
<body>
<div class="drv-card">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h5 class="mb-0 font-weight-bold">Mode GPS Kurir</h5>
      <small class="text-muted"><?= esc(trim(($user_info['first_name'] ?? '') . ' ' . ($user_info['last_name'] ?? ''))) ?></small>
    </div>
    <a href="<?= site_url('erp/kurir') ?>" class="btn btn-sm btn-light">Kembali</a>
  </div>

  <div id="drvStatusBox" class="alert <?= !empty($active_trip) ? 'alert-success' : 'alert-secondary' ?> py-2 px-3 small">
    <?php if (!empty($active_trip)): ?>
      <span class="pulse-dot mr-1"></span> <strong>Tracking Aktif</strong> — Trip #<?= (int)$active_trip['id'] ?>
    <?php else: ?>
      Belum ada perjalanan aktif. Pilih order lalu tekan <strong>Mulai Tracking</strong>.
    <?php endif; ?>
  </div>

  <div class="form-group">
    <label class="small font-weight-bold text-muted">Order yang Diantar / Dijemput</label>
    <select id="drvRental" class="form-control">
      <option value="0">-- Perjalanan Umum / Tanpa Order --</option>
      <?php foreach (($rentals ?? []) as $r):
        $cname = trim(($r['nama_pribadi'] ?? '') ?: ($r['nama_perusahaan'] ?? 'Penyewa'));
      ?>
        <option value="<?= (int)$r['rental_id'] ?>" <?= (!empty($active_trip) && (int)$active_trip['rental_id'] === (int)$r['rental_id']) ? 'selected' : '' ?>>
          <?= esc($r['invoice_number'] ?: ('#' . $r['rental_id'])) ?> — <?= esc($cname) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="form-group">
    <label class="small font-weight-bold text-muted">Jenis Aktivitas</label>
    <select id="drvTipe" class="form-control">
      <option value="pengantaran" <?= (!empty($active_trip) && $active_trip['tipe_aktivitas'] === 'pengantaran') ? 'selected' : '' ?>>Pengantaran</option>
      <option value="penjemputan" <?= (!empty($active_trip) && $active_trip['tipe_aktivitas'] === 'penjemputan') ? 'selected' : '' ?>>Penjemputan</option>
    </select>
  </div>

  <div class="d-flex mb-3" style="gap:8px;">
    <button type="button" id="btnStart" class="btn btn-primary flex-fill font-weight-bold" <?= !empty($active_trip) ? 'disabled' : '' ?>>Mulai Tracking</button>
    <button type="button" id="btnEnd" class="btn btn-danger flex-fill font-weight-bold" <?= empty($active_trip) ? 'disabled' : '' ?>>Selesai Antar</button>
  </div>

  <div id="drvLinkBox" class="p-2 bg-light rounded border small mb-2" style="<?= empty($active_trip) ? 'display:none;' : '' ?>">
    <div class="font-weight-bold mb-1">Link Tracking Penyewa:</div>
    <div class="input-group input-group-sm">
      <input type="text" id="drvTrackUrl" class="form-control" readonly value="<?= !empty($active_trip) ? site_url('track/' . $active_trip['public_token']) : '' ?>">
      <div class="input-group-append">
        <button class="btn btn-outline-secondary" type="button" id="btnCopyUrl">Salin</button>
      </div>
    </div>
  </div>

  <div id="drvCoords" class="small text-muted text-center"></div>
</div>

<script>
(function() {
  var tripId = <?= !empty($active_trip) ? (int)$active_trip['id'] : 0 ?>;
  var watchId = null;
  var lastSentAt = 0;

  function sendPing(pos) {
    var now = Date.now();
    if (now - lastSentAt < 10000) return; // max 1 ping per 10s
    lastSentAt = now;

    var lat = pos.coords.latitude;
    var lng = pos.coords.longitude;
    var acc = pos.coords.accuracy || 0;
    document.getElementById('drvCoords').textContent = 'GPS: ' + lat.toFixed(5) + ', ' + lng.toFixed(5) + ' (akurasi ±' + Math.round(acc) + 'm)';

    var fd = new FormData();
    fd.append('trip_id', tripId);
    fd.append('lat', lat);
    fd.append('lng', lng);
    fd.append('accuracy', acc);
    if (pos.coords.speed !== null) fd.append('speed', pos.coords.speed);

    fetch('<?= site_url("erp/kurir/driver_ping") ?>', { method: 'POST', body: fd });
  }

  function startWatch() {
    if (!navigator.geolocation) {
      alert('Browser tidak mendukung GPS.');
      return;
    }
    if (watchId !== null) navigator.geolocation.clearWatch(watchId);
    watchId = navigator.geolocation.watchPosition(sendPing, function(err) {
      document.getElementById('drvCoords').textContent = 'GPS error: ' + err.message;
    }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 });
  }

  document.getElementById('btnStart').addEventListener('click', function() {
    if (!navigator.geolocation) return alert('Browser tidak mendukung GPS.');
    navigator.geolocation.getCurrentPosition(function(pos) {
      var fd = new FormData();
      fd.append('rental_id', document.getElementById('drvRental').value);
      fd.append('tipe_aktivitas', document.getElementById('drvTipe').value);
      fd.append('lat', pos.coords.latitude);
      fd.append('lng', pos.coords.longitude);
      fd.append('accuracy', pos.coords.accuracy || 0);

      fetch('<?= site_url("erp/kurir/driver_start") ?>', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res && res.status) {
            tripId = res.trip_id;
            document.getElementById('btnStart').disabled = true;
            document.getElementById('btnEnd').disabled = false;
            document.getElementById('drvStatusBox').className = 'alert alert-success py-2 px-3 small';
            document.getElementById('drvStatusBox').innerHTML = '<span class="pulse-dot mr-1"></span> <strong>Tracking Aktif</strong> — Biarkan halaman ini terbuka selama perjalanan.';
            document.getElementById('drvTrackUrl').value = res.tracking_url;
            document.getElementById('drvLinkBox').style.display = 'block';
            startWatch();
          }
        });
    }, function(err) {
      alert('Gagal mengambil GPS: ' + err.message + '. Pastikan izin lokasi aktif.');
    }, { enableHighAccuracy: true, timeout: 15000 });
  });

  document.getElementById('btnEnd').addEventListener('click', function() {
    if (!confirm('Selesaikan perjalanan tracking ini?')) return;
    if (watchId !== null) {
      navigator.geolocation.clearWatch(watchId);
      watchId = null;
    }
    var fd = new FormData();
    fd.append('trip_id', tripId);
    fetch('<?= site_url("erp/kurir/driver_end") ?>', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(function() {
        tripId = 0;
        document.getElementById('btnStart').disabled = false;
        document.getElementById('btnEnd').disabled = true;
        document.getElementById('drvStatusBox').className = 'alert alert-secondary py-2 px-3 small';
        document.getElementById('drvStatusBox').textContent = 'Perjalanan selesai.';
      });
  });

  document.getElementById('btnCopyUrl').addEventListener('click', function() {
    var val = document.getElementById('drvTrackUrl').value;
    if (navigator.clipboard) navigator.clipboard.writeText(val);
    alert('Link disalin!');
  });

  if (tripId > 0) startWatch();
})();
</script>
</body>
</html>
