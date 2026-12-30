<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tracking Pengantaran Kurir — Istana Komputer</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <style>
    body { background:#f8fafc; font-family: system-ui, -apple-system, sans-serif; padding:16px; color:#1e293b; }
    .pub-wrap { max-width:680px; margin:0 auto; }
    .pub-card { background:#fff; border-radius:16px; box-shadow:0 4px 20px rgba(15,23,42,.07); border:1px solid #e2e8f0; overflow:hidden; }
    #pubMap { width:100%; height:360px; background:#e2e8f0; }
    .pub-badge-live { background:#dcfce7; color:#15803d; padding:4px 12px; border-radius:99px; font-size:12px; font-weight:700; }
    .pub-badge-done { background:#e2e8f0; color:#334155; padding:4px 12px; border-radius:99px; font-size:12px; font-weight:700; }
  </style>
</head>
<body>
<div class="pub-wrap">
  <div class="pub-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
      <div>
        <div class="small text-muted font-weight-bold">ISTANA KOMPUTER — LIVE TRACKING KURIR</div>
        <?php if (!empty($trip)): ?>
          <h5 class="mb-0 font-weight-bold"><?= esc($trip['invoice_number']) ?></h5>
        <?php endif; ?>
      </div>
      <?php if (!empty($trip)): ?>
        <span id="pubStatusBadge" class="<?= $trip['status'] === 'active' ? 'pub-badge-live' : 'pub-badge-done' ?>">
          <?= $trip['status'] === 'active' ? 'Dalam Perjalanan' : 'Pengantaran Selesai' ?>
        </span>
      <?php endif; ?>
    </div>

    <?php if (empty($trip)): ?>
      <div class="p-5 text-center text-muted">
        <h6 class="font-weight-bold text-dark">Link Tracking Tidak Ditemukan</h6>
        <p class="small mb-0">Pastikan link yang Anda buka sesuai dengan yang dikirimkan oleh admin Istana Komputer.</p>
      </div>
    <?php else: ?>
      <div id="pubMap"></div>
      <div class="p-3">
        <div class="row small">
          <div class="col-6 mb-2">
            <div class="text-muted">Kurir</div>
            <div class="font-weight-bold" id="pubKurirName"><?= esc($trip['kurir_first_name']) ?></div>
          </div>
          <div class="col-6 mb-2">
            <div class="text-muted">Aktivitas</div>
            <div class="font-weight-bold text-capitalize"><?= esc($trip['tipe_aktivitas']) ?></div>
          </div>
          <div class="col-12">
            <div class="text-muted" id="pubLastUpdate">
              <?php if ($trip['status'] === 'active'): ?>
                Menunggu pembaruan posisi GPS kurir...
              <?php else: ?>
                Pengantaran telah selesai pada <?= esc($trip['ended_at'] ?? '-') ?>.
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($trip)): ?>
<script>
(function() {
  var token = <?= json_encode($token ?? '') ?>;
  var map = L.map('pubMap').setView([-6.2615, 106.8810], 13);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap'
  }).addTo(map);

  var marker = null;
  var firstZoom = true;

  function pollStatus() {
    fetch('<?= site_url("track") ?>/' + encodeURIComponent(token) + '/status')
      .then(r => r.json())
      .then(res => {
        if (!res || !res.status) return;
        var badge = document.getElementById('pubStatusBadge');
        var info = document.getElementById('pubLastUpdate');

        if (res.trip_status !== 'active') {
          badge.className = 'pub-badge-done';
          badge.textContent = 'Pengantaran Selesai';
          info.textContent = 'Pengantaran telah selesai pada ' + (res.ended_at || '-') + '.';
          if (marker) { map.removeLayer(marker); marker = null; }
          return;
        }

        badge.className = 'pub-badge-live';
        badge.textContent = 'Dalam Perjalanan';
        if (res.last_lat !== null && res.last_lng !== null) {
          var pos = [res.last_lat, res.last_lng];
          if (!marker) {
            marker = L.marker(pos).addTo(map).bindPopup('<b>' + res.kurir_name + '</b><br>Sedang menuju lokasi Anda').openPopup();
          } else {
            marker.setLatLng(pos);
          }
          if (firstZoom) {
            map.setView(pos, 15);
            firstZoom = false;
          }
          info.textContent = 'Posisi terakhir diperbarui: ' + (res.last_ping_at || 'Baru saja');
        } else {
          info.textContent = 'Kurir sedang bersiap berangkat, menunggu sinyal GPS pertama...';
        }
      });
  }

  pollStatus();
  setInterval(pollStatus, 10000);
})();
</script>
<?php endif; ?>
</body>
</html>
