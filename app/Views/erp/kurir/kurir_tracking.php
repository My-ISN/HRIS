<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
.kt-card { background:#fff; border-radius:12px; box-shadow:0 1px 6px rgba(15,23,42,.06); border:1px solid #eef2f6; }
#kurirMap { width:100%; height:480px; border-radius:10px; z-index:1; }
.kt-trip-item { padding:10px 12px; border:1px solid #eef2f6; border-radius:10px; margin-bottom:8px; cursor:pointer; transition:all .15s; }
.kt-trip-item:hover, .kt-trip-item.active { border-color:#4680ff; background:#f8faff; }
.kt-badge-live { background:#dcfce7; color:#15803d; font-weight:700; font-size:11px; padding:2px 8px; border-radius:99px; }
.kt-badge-done { background:#f1f5f9; color:#475569; font-weight:600; font-size:11px; padding:2px 8px; border-radius:99px; }
</style>

<div class="row mb-3">
  <div class="col-12 d-flex align-items-center justify-content-between flex-wrap" style="gap:10px;">
    <div>
      <h4 class="mb-0" style="font-weight:700;color:#1e293b;">
        <i class="feather icon-map-pin mr-2 text-primary"></i>Live Tracking &amp; Rute Kurir
      </h4>
      <small class="text-muted">Khusus Super Admin — Pantau posisi real-time, riwayat rute perjalanan kurir, dan buat link tracking untuk penyewa.</small>
    </div>
    <div class="d-flex align-items-center" style="gap:8px;">
      <input type="date" id="ktFilterDate" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" style="width:150px;">
      <button type="button" class="btn btn-sm btn-outline-primary" id="ktRefreshBtn">
        <i class="feather icon-refresh-cw mr-1"></i>Refresh
      </button>
      <a href="<?= site_url('erp/kurir') ?>" class="btn btn-sm btn-light">
        <i class="feather icon-arrow-left mr-1"></i>Laporan Kurir
      </a>
    </div>
  </div>
</div>

<!-- Buat Link Tracking Penyewa -->
<div class="kt-card p-3 mb-3">
  <div class="row align-items-end">
    <div class="col-md-4 mb-2 mb-md-0">
      <label class="small font-weight-bold text-muted mb-1">Order Rental (Opsional)</label>
      <select id="ktRentalSelect" class="form-control form-control-sm">
        <option value="0">-- Tracking Umum / Tanpa Order --</option>
        <?php foreach (($rentals ?? []) as $r):
          $cname = trim(($r['nama_pribadi'] ?? '') ?: ($r['nama_perusahaan'] ?? 'Penyewa'));
        ?>
          <option value="<?= (int)$r['rental_id'] ?>">
            <?= esc($r['invoice_number'] ?: ('#' . $r['rental_id'])) ?> — <?= esc($cname) ?> (<?= esc($r['kecamatan_current'] ?? $r['kabupaten_current'] ?? '-') ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 mb-2 mb-md-0">
      <label class="small font-weight-bold text-muted mb-1">Kurir</label>
      <select id="ktKurirSelect" class="form-control form-control-sm">
        <option value="">-- Memuat daftar kurir... --</option>
      </select>
    </div>
    <div class="col-md-2 mb-2 mb-md-0">
      <label class="small font-weight-bold text-muted mb-1">Aktivitas</label>
      <select id="ktTipeSelect" class="form-control form-control-sm">
        <option value="pengantaran">Pengantaran</option>
        <option value="penjemputan">Penjemputan</option>
      </select>
    </div>
    <div class="col-md-3">
      <button type="button" id="ktCreateLinkBtn" class="btn btn-sm btn-primary btn-block">
        <i class="feather icon-link mr-1"></i>Buat &amp; Salin Link Penyewa
      </button>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-lg-8 mb-3">
    <div class="kt-card p-3">
      <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap:8px;">
        <div id="ktMapTitle" style="font-weight:700;color:#1e293b;font-size:14px;">Peta Posisi Live Kurir</div>
        <div id="ktRouteStats" class="small text-muted">Auto-refresh tiap 10 detik</div>
      </div>
      <div id="kurirMap"></div>
    </div>
  </div>

  <div class="col-lg-4 mb-3">
    <div class="kt-card p-3" style="max-height:550px;overflow-y:auto;">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span style="font-weight:700;color:#1e293b;font-size:14px;">Daftar Perjalanan Kurir</span>
        <span class="badge badge-light-primary" id="ktTripCount">0</span>
      </div>
      <div id="ktTripList">
        <div class="text-center text-muted py-4 small">Memuat perjalanan kurir...</div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var map = L.map('kurirMap').setView([-6.2615, 106.8810], 12); // Default Jakarta Timur (ISKOM)
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap'
  }).addTo(map);

  var liveLayer = L.layerGroup().addTo(map);
  var routeLayer = L.layerGroup().addTo(map);
  var selectedTripId = 0;

  function escHtml(str) {
    return String(str || '').replace(/[&<>"']/g, function(m) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
    });
  }

  function loadKurirs() {
    fetch('<?= site_url("erp/kurir/kurir_list") ?>')
      .then(r => r.json())
      .then(rows => {
        var sel = document.getElementById('ktKurirSelect');
        sel.innerHTML = '<option value="">-- Pilih Kurir --</option>';
        (rows || []).forEach(function(k) {
          var opt = document.createElement('option');
          opt.value = k.user_id;
          opt.textContent = (k.nama || '').trim() || ('Kurir #' + k.user_id);
          sel.appendChild(opt);
        });
      });
  }

  function copyText(txt) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(txt).then(function() {
        if (typeof toastr !== 'undefined') toastr.success('Link tracking penyewa disalin!');
      });
    } else {
      prompt('Salin link tracking penyewa:', txt);
    }
  }

  function loadLiveTrips() {
    var dt = document.getElementById('ktFilterDate').value;
    fetch('<?= site_url("erp/kurir/tracking_live") ?>?date=' + encodeURIComponent(dt))
      .then(r => r.json())
      .then(res => {
        if (!res || !res.status) return;
        var trips = res.trips || [];
        document.getElementById('ktTripCount').textContent = trips.length;
        liveLayer.clearLayers();

        var listEl = document.getElementById('ktTripList');
        if (trips.length === 0) {
          listEl.innerHTML = '<div class="text-center text-muted py-4 small">Belum ada perjalanan kurir pada tanggal ini.</div>';
          return;
        }

        var bounds = [];
        listEl.innerHTML = '';
        trips.forEach(function(t) {
          var isActive = (t.status === 'active');
          if (t.last_lat !== null && t.last_lng !== null) {
            var marker = L.marker([t.last_lat, t.last_lng]).addTo(liveLayer);
            marker.bindPopup(
              '<b>' + t.nama_kurir + '</b> (' + (isActive ? 'LIVE' : 'Selesai') + ')<br>' +
              (t.invoice_number ? ('Order: ' + t.invoice_number + '<br>') : '') +
              'Ping terakhir: ' + (t.last_ping_at || '-')
            );
            bounds.push([t.last_lat, t.last_lng]);
          }

          var card = document.createElement('div');
          card.className = 'kt-trip-item' + (selectedTripId === parseInt(t.id, 10) ? ' active' : '');
          card.innerHTML =
            '<div class="d-flex justify-content-between align-items-center mb-1">' +
              '<strong style="font-size:13px;color:#1e293b;">' + escHtml(t.nama_kurir) + '</strong>' +
              '<span class="' + (isActive ? 'kt-badge-live' : 'kt-badge-done') + '">' + (isActive ? 'LIVE' : 'SELESAI') + '</span>' +
            '</div>' +
            '<div class="small text-muted mb-1">' +
              (t.invoice_number ? ('<span class="font-weight-bold text-dark">' + escHtml(t.invoice_number) + '</span> — ' + escHtml(t.client_name || '') + '<br>') : 'Tracking Umum<br>') +
              'Mulai: ' + escHtml(t.started_at || '-') + (t.last_ping_at ? (' • Ping: ' + escHtml(t.last_ping_at.slice(11, 16))) : '') +
            '</div>' +
            '<div class="d-flex" style="gap:6px;">' +
              '<button type="button" class="btn btn-xs btn-outline-primary kt-btn-route" style="font-size:11px;padding:2px 8px;">Lihat Rute</button>' +
              '<button type="button" class="btn btn-xs btn-outline-success kt-btn-copy" style="font-size:11px;padding:2px 8px;">Salin Link Penyewa</button>' +
            '</div>';

          card.querySelector('.kt-btn-route').addEventListener('click', function(e) {
            e.stopPropagation();
            selectedTripId = parseInt(t.id, 10);
            loadRoute(t);
          });
          card.querySelector('.kt-btn-copy').addEventListener('click', function(e) {
            e.stopPropagation();
            copyText(t.tracking_url);
          });
          card.addEventListener('click', function() {
            selectedTripId = parseInt(t.id, 10);
            loadRoute(t);
          });
          listEl.appendChild(card);
        });

        if (selectedTripId === 0 && bounds.length > 0) {
          map.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
        }
      });
  }

  function loadRoute(trip) {
    document.querySelectorAll('.kt-trip-item').forEach(el => el.classList.remove('active'));
    fetch('<?= site_url("erp/kurir/tracking_route") ?>?trip_id=' + trip.id)
      .then(r => r.json())
      .then(res => {
        routeLayer.clearLayers();
        var pts = res.points || [];
        document.getElementById('ktMapTitle').textContent = 'Rute: ' + trip.nama_kurir + (trip.invoice_number ? (' (' + trip.invoice_number + ')') : '');
        document.getElementById('ktRouteStats').textContent = pts.length + ' titik • Jarak tempuh: ' + (res.distance_km || 0) + ' km';

        if (pts.length === 0) {
          if (typeof toastr !== 'undefined') toastr.info('Belum ada titik GPS terekam untuk trip ini.');
          return;
        }

        var latlngs = pts.map(p => [p.lat, p.lng]);
        var poly = L.polyline(latlngs, { color: '#2563eb', weight: 4, opacity: 0.85 }).addTo(routeLayer);

        var startPt = pts[0];
        var endPt = pts[pts.length - 1];
        L.circleMarker([startPt.lat, startPt.lng], { radius: 7, color: '#16a34a', fillOpacity: 1 })
          .bindPopup('<b>Titik Awal</b><br>' + startPt.recorded_at).addTo(routeLayer);
        L.circleMarker([endPt.lat, endPt.lng], { radius: 7, color: '#dc2626', fillOpacity: 1 })
          .bindPopup('<b>Posisi Terakhir</b><br>' + endPt.recorded_at).addTo(routeLayer);

        map.fitBounds(poly.getBounds(), { padding: [30, 30], maxZoom: 16 });
      });
  }

  document.getElementById('ktCreateLinkBtn').addEventListener('click', function() {
    var rentalId = document.getElementById('ktRentalSelect').value;
    var kurirId = document.getElementById('ktKurirSelect').value;
    var tipe = document.getElementById('ktTipeSelect').value;
    if (!kurirId) {
      alert('Pilih kurir terlebih dahulu.');
      return;
    }
    var fd = new FormData();
    fd.append('rental_id', rentalId);
    fd.append('kurir_id', kurirId);
    fd.append('tipe_aktivitas', tipe);

    fetch('<?= site_url("erp/kurir/create_trip_link") ?>', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res && res.status) {
          copyText(res.tracking_url);
          loadLiveTrips();
        } else {
          alert(res.message || 'Gagal membuat link tracking');
        }
      });
  });

  document.getElementById('ktRefreshBtn').addEventListener('click', loadLiveTrips);
  document.getElementById('ktFilterDate').addEventListener('change', function() {
    selectedTripId = 0;
    routeLayer.clearLayers();
    loadLiveTrips();
  });

  loadKurirs();
  loadLiveTrips();
  setInterval(loadLiveTrips, 10000);
});
</script>
