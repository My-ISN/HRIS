<!-- Leaflet CSS & JS for Interactive Map (cdnjs - faster, no throttle) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>

<style>
/* Stat Cards Styles (Same as Bugs Page) */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; transition: transform 0.2s; }
.exp-stat-card:hover { transform: translateY(-2px); }
.exp-stat-label { font-size:11px; color:#8492a6; font-weight:600; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

/* Search & Filter Bar (Same as Bugs Page) */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar input { flex:1; min-width:180px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.budget-searchbar input:focus { border-color:#6366f1; }
.budget-searchbar select { padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }

/* Interactive Map Container */
#map_canvas {
  width: 100%;
  height: 620px;
  border-radius: 12px;
  box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
  z-index: 1;
}

/* Desktop Right Side Drawer */
/* ======= PREMIUM INFO DRAWER ======= */
.info-drawer {
  position: fixed;
  top: 80px;
  right: -460px;
  width: 440px;
  height: calc(100vh - 90px);
  background: #f8fafc;
  box-shadow: -8px 0 40px rgba(0,0,0,0.18);
  z-index: 1050;
  transition: right 0.35s cubic-bezier(0.4, 0, 0.2, 1);
  display: flex;
  flex-direction: column;
  border-top-left-radius: 20px;
  border-bottom-left-radius: 20px;
  overflow: hidden;
}
.info-drawer.active { right: 0; }

/* Gradient Header */
.drawer-header {
  padding: 0;
  position: relative;
  overflow: hidden;
  min-height: 130px;
  flex-shrink: 0;
}
.drawer-header-bg {
  position: absolute;
  inset: 0;
  background: #6366f1;
}
.drawer-header-bg.type-kompetitor { background: #6366f1; }
.drawer-header-bg.type-partner    { background: #6366f1; }
.drawer-header-bg.type-prospek    { background: #6366f1; }
.drawer-header-bg.type-customer   { background: #6366f1; }
.drawer-header-overlay {
  position: relative;
  z-index: 1;
  padding: 28px 20px 18px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.drawer-header-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}
.drawer-avatar {
  width: 52px;
  height: 52px;
  border-radius: 14px;
  border: 3px solid rgba(255,255,255,0.4);
  object-fit: cover;
  background: rgba(255,255,255,0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  font-weight: 800;
  color: #fff;
  letter-spacing: -1px;
  flex-shrink: 0;
  overflow: hidden;
}
.drawer-header-info {
  flex: 1;
  margin-left: 12px;
  min-width: 0;
}
.drawer-company-name {
  font-size: 15px;
  font-weight: 700;
  color: #fff;
  line-height: 1.3;
  margin: 0 0 4px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.drawer-biz-cat {
  font-size: 11px;
  color: rgba(255,255,255,0.75);
  margin: 0;
}
.drawer-close-btn {
  background: rgba(255,255,255,0.15);
  border: none;
  color: #fff;
  width: 30px;
  height: 30px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  cursor: pointer;
  transition: background 0.2s;
  flex-shrink: 0;
}
.drawer-close-btn:hover { background: rgba(255,255,255,0.3); }
.drawer-header-meta {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.drawer-type-badge {
  font-size: 10px;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 20px;
  background: rgba(255,255,255,0.25);
  color: #fff;
  letter-spacing: 0.5px;
  text-transform: uppercase;
}
.drawer-rating-pill {
  font-size: 11px;
  font-weight: 600;
  color: #fff;
  background: rgba(255,255,255,0.15);
  padding: 3px 10px;
  border-radius: 20px;
}
.drawer-distance-pill {
  font-size: 11px;
  font-weight: 600;
  color: #fff;
  background: rgba(255,255,255,0.15);
  padding: 3px 10px;
  border-radius: 20px;
}

/* Body */
.drawer-body {
  padding: 16px;
  overflow-y: auto;
  flex: 1;
  scroll-behavior: smooth;
}
.drawer-body::-webkit-scrollbar { width: 4px; }
.drawer-body::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

/* Info Card */
.drawer-info-card {
  background: #fff;
  border-radius: 14px;
  padding: 14px;
  margin-bottom: 12px;
  box-shadow: 0 1px 6px rgba(0,0,0,0.06);
}
.drawer-info-row {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 7px 0;
  border-bottom: 1px solid #f1f5f9;
  font-size: 12px;
  color: #374151;
}
.drawer-info-row:last-child { border-bottom: none; padding-bottom: 0; }
.drawer-info-row:first-child { padding-top: 0; }
.drawer-info-icon {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 12px;
}
.drawer-info-label { font-size: 10px; font-weight: 600; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.5px; }
.drawer-info-value { font-size: 12px; color: #1f2937; font-weight: 500; line-height: 1.4; }

/* Section title */
.drawer-section-title {
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.8px;
  color: #94a3b8;
  margin-bottom: 8px;
  display: flex;
  align-items: center;
  gap: 6px;
}

/* Action Links Grid */
.action-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(88px, 1fr));
  gap: 7px;
}
.action-grid-btn {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 5px;
  padding: 10px 6px 8px;
  border-radius: 12px;
  font-size: 10px;
  font-weight: 600;
  text-decoration: none !important;
  transition: all 0.2s ease;
  border: 1px solid transparent;
}
.action-grid-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.12);
}
.action-grid-btn .agb-icon {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
}

/* Log timeline */
.log-item {
  display: flex;
  gap: 10px;
  margin-bottom: 10px;
}
.log-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #6366f1;
  margin-top: 5px;
  flex-shrink: 0;
  position: relative;
}
.log-dot::after {
  content: '';
  position: absolute;
  left: 3px;
  top: 8px;
  width: 2px;
  height: calc(100% + 6px);
  background: #e2e8f0;
}
.log-item:last-child .log-dot::after { display: none; }
.log-bubble {
  background: #f8fafc;
  border-radius: 10px;
  padding: 8px 10px;
  flex: 1;
  border: 1px solid #e2e8f0;
  font-size: 11px;
}
.log-bubble .log-meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 4px;
}
.log-bubble .log-user { font-weight: 700; color: #374151; font-size: 11px; }
.log-bubble .log-type-badge { font-size: 9px; font-weight: 700; padding: 1px 6px; border-radius: 10px; }
.log-bubble .log-text { color: #4b5563; line-height: 1.4; }
.log-bubble .log-time { color: #9ca3af; font-size: 10px; margin-top: 3px; }

/* Mobile Bottom Sheet */
@media (max-width: 767.98px) {
  .info-drawer {
    top: auto; bottom: -100%; right: 0;
    width: 100%; height: 80vh;
    box-shadow: 0 -8px 40px rgba(0,0,0,0.2);
    transition: bottom 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    border-top-left-radius: 22px;
    border-top-right-radius: 22px;
    border-bottom-left-radius: 0;
  }
  .info-drawer.active { bottom: 0; right: 0; }
  .drawer-header { border-top-left-radius: 22px; border-top-right-radius: 22px; }
}

.marker-icon-pin {
  width: 26px; height: 26px;
  border-radius: 50%;
  border: 3px solid #fff;
  box-shadow: 0 2px 10px rgba(0,0,0,0.35);
}

/* Custom Pin Container & Name Labels (Only inputted competitor names) */
.custom-competitor-marker {
  background: transparent !important;
  border: none !important;
}
.competitor-pin-container {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: #ffffff;
  padding: 4px 10px 4px 5px;
  border-radius: 20px;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.22);
  border: 1.5px solid rgba(0, 0, 0, 0.1);
  white-space: nowrap;
  pointer-events: auto;
  cursor: pointer;
  transition: transform 0.18s ease, box-shadow 0.18s ease;
}
.competitor-pin-container:hover {
  transform: scale(1.1);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.32);
  z-index: 9999 !important;
}
.competitor-pin-badge {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: inset 0 0 0 2px rgba(255,255,255,0.9);
  flex-shrink: 0;
}
.competitor-pin-dot {
  width: 5px;
  height: 5px;
  background: #ffffff;
  border-radius: 50%;
}
.competitor-name-label {
  font-size: 11px;
  font-weight: 700;
  color: #0f172a;
  line-height: 1.2;
  padding-left: 5px;
  max-width: 210px;
  overflow: hidden;
  text-overflow: ellipsis;
}
</style>

<!-- Title & Primary Action Header (Same layout style as Bugs page) -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Competitor Intelligence Map
      </h4>
      <div>
        <a href="<?= site_url('erp/competitor-list') ?>" class="btn btn-outline-primary mr-1" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
          <i data-feather="list" style="width:15px;height:15px;margin-right:4px;"></i> Daftar List
        </a>
        <button type="button" class="btn btn-success mr-1" data-toggle="modal" data-target="#importExcelModal" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
          <i data-feather="upload" style="width:15px;height:15px;margin-right:4px;"></i> Import Excel
        </button>
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
          <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Tambah Lokasi
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards (Same layout style as Bugs page) -->
<div class="row mb-3">
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Lokasi Intel</div>
            <div class="exp-stat-value text-primary" id="total_competitors_count">0</div>
            <div class="exp-stat-sub">Semua Terdata</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card" style="cursor:pointer;" onclick="filterByType('kompetitor')">
            <div class="exp-stat-label">🔴 Kompetitor</div>
            <div class="exp-stat-value" style="color: #dc2626;" id="count_kompetitor">0</div>
            <div class="exp-stat-sub">Pesaing Bisnis</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card" style="cursor:pointer;" onclick="filterByType('partner')">
            <div class="exp-stat-label">🔵 Partner</div>
            <div class="exp-stat-value" style="color: #2563eb;" id="count_partner">0</div>
            <div class="exp-stat-sub">Mitra & Rekanan</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card" style="cursor:pointer;" onclick="filterByType('prospek')">
            <div class="exp-stat-label">🟡 Prospek</div>
            <div class="exp-stat-value" style="color: #d97706;" id="count_prospek">0</div>
            <div class="exp-stat-sub">Calon Klien</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card" style="cursor:pointer;" onclick="filterByType('customer')">
            <div class="exp-stat-label">🟢 Customer</div>
            <div class="exp-stat-value" style="color: #059669;" id="count_customer">0</div>
            <div class="exp-stat-sub">Pelanggan Aktif</div>
        </div>
    </div>
</div>

<!-- Inline Add Form Collapsible (Same layout style as Bugs page) -->
<div id="accordion">
  <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
    <div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: none;">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-map-pin mr-2 text-primary"></i>Tambah Data Lokasi Intelijen</h5>
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0">
          <i class="feather icon-minus mr-1"></i> Sembunyikan
        </a>
      </div>
      <form id="inline_add_competitor_form" autocomplete="off">
        <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>" id="inline_csrf_field">
        <div class="card-body text-sm">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Perusahaan / Toko <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="name" placeholder="Contoh: PT Media Cipta Event / IndoEvent" required>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Tipe Kategori Marker <span class="text-danger">*</span></label>
                <select class="form-control" name="type_category" required>
                  <option value="kompetitor" selected>🔴 Kompetitor</option>
                  <option value="partner">🔵 Partner / Rekanan</option>
                  <option value="prospek">🟡 Prospek Potential</option>
                  <option value="customer">🟢 Customer Existing</option>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Kategori Usaha / Bidang</label>
                <input type="text" class="form-control" name="business_category" placeholder="Contoh: Event Organizer (EO) / Vendor IT">
              </div>
            </div>
            <div class="col-md-8">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Alamat Lengkap</label>
                <input type="text" class="form-control" name="address" placeholder="Jalan, Nomor, RT/RW, Kecamatan...">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Kota / Kabupaten</label>
                <input type="text" class="form-control" name="city" placeholder="Contoh: Jakarta Selatan, Surabaya">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Latitude (Lintang GPS)</label>
                <input type="number" step="any" class="form-control" name="latitude" id="inline_lat" placeholder="-6.2088">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Longitude (Bujur GPS)</label>
                <input type="number" step="any" class="form-control" name="longitude" id="inline_lng" placeholder="106.8456">
              </div>
            </div>
            <div class="col-md-4 d-flex align-items-end">
              <div class="form-group w-100">
                <button type="button" class="btn btn-outline-info btn-block font-weight-bold" id="btn_inline_gps">
                  <i class="feather icon-crosshair mr-1"></i> Ambil GPS Saya
                </button>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Rating Google</label>
                <input type="number" step="0.1" max="5.0" min="0" class="form-control" name="google_rating" placeholder="4.8">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Jumlah Review Google</label>
                <input type="number" class="form-control" name="google_reviews_count" placeholder="150">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Jam Operasional</label>
                <input type="text" class="form-control" name="operating_hours" placeholder="Sen-Jum: 08.00 - 17.00">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Penanggung Jawab (PIC)</label>
                <select class="form-control" name="pic_user_id">
                  <option value="">-- Pilih Staff PIC --</option>
                  <?php foreach ($staff_members as $staff): ?>
                    <option value="<?= $staff['user_id'] ?>"><?= esc($staff['first_name'] . ' ' . $staff['last_name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-globe mr-1 text-primary"></i> Website Resmi</label>
                <input type="url" class="form-control" name="website" placeholder="https://website.com">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-map-pin mr-1 text-danger"></i> Link Google Maps</label>
                <input type="url" class="form-control" name="google_maps_url" placeholder="https://maps.google.com/...">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-message-circle mr-1 text-success"></i> WhatsApp</label>
                <input type="text" class="form-control" name="whatsapp" placeholder="081234567890">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-camera mr-1 text-danger"></i> Instagram</label>
                <input type="text" class="form-control" name="instagram" placeholder="https://instagram.com/akun">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-facebook mr-1 text-primary"></i> Facebook</label>
                <input type="text" class="form-control" name="facebook" placeholder="https://facebook.com/halaman">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-music mr-1 text-dark"></i> TikTok</label>
                <input type="text" class="form-control" name="tiktok" placeholder="https://tiktok.com/@akun">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-linkedin mr-1 text-info"></i> LinkedIn</label>
                <input type="text" class="form-control" name="linkedin" placeholder="https://linkedin.com/in/...">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-video mr-1 text-danger"></i> YouTube</label>
                <input type="text" class="form-control" name="youtube" placeholder="https://youtube.com/@channel">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-shopping-bag mr-1 text-warning"></i> Shopee</label>
                <input type="text" class="form-control" name="shopee" placeholder="https://shopee.co.id/toko">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-shopping-cart mr-1 text-success"></i> Tokopedia</label>
                <input type="text" class="form-control" name="tokopedia" placeholder="https://tokopedia.com/toko">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-link mr-1 text-secondary"></i> Link Lainnya</label>
                <input type="text" class="form-control" name="other_links" placeholder="https://linktr.ee/... atau link lain">
              </div>
            </div>
          </div>
        </div>
        <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
          <button type="reset" class="btn btn-light mr-1" data-toggle="collapse" href="#add_form" aria-expanded="false">
            Reset
          </button>
          <button type="submit" class="btn btn-primary font-weight-bold">
            Simpan Data Lokasi
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Filter Bar (Same layout style as Bugs page) -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="budget-searchbar">
      <input type="text" id="filter_search" placeholder="Cari nama perusahaan, usaha, kota, alamat..." />
      <select id="filter_type_category" style="border-radius:8px;font-size:13px;">
        <option value="all">-- Semua Tipe Marker --</option>
        <option value="kompetitor">🔴 Kompetitor</option>
        <option value="partner">🔵 Partner / Rekanan</option>
        <option value="prospek">🟡 Prospek</option>
        <option value="customer">🟢 Customer</option>
      </select>
      <input type="text" id="filter_city" placeholder="Filter Kota..." style="max-width: 160px;" />
      <select id="filter_radius" style="border-radius:8px;font-size:13px;">
        <option value="0">Radius: Semua</option>
        <option value="5">Radius <= 5 km</option>
        <option value="10">Radius <= 10 km</option>
        <option value="25">Radius <= 25 km</option>
        <option value="50">Radius <= 50 km</option>
      </select>
      <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_user_gps" style="border-radius:8px;" title="Gunakan Geolocation GPS">
        <i data-feather="crosshair" style="width:13px;height:13px;margin-right:4px;"></i>GPS Saya
      </button>
    </div>
  </div>
</div>

<!-- Interactive Map Container -->
<div class="position-relative">
  <div id="map_canvas"></div>
</div>

<!-- Right Side Info Drawer (Desktop) & Bottom Sheet (Mobile) -->
<div class="info-drawer" id="infoDrawer">
  <!-- Gradient Header -->
  <div class="drawer-header">
    <div class="drawer-header-bg" id="drawer_header_bg"></div>
    <div class="drawer-header-overlay">
      <div class="drawer-header-top">
        <div class="d-flex align-items-center" style="flex:1;min-width:0;">
          <div class="drawer-avatar" id="drawer_avatar">?</div>
          <div class="drawer-header-info">
            <p class="drawer-company-name" id="drawer_company_name">Detail Perusahaan</p>
            <p class="drawer-biz-cat" id="drawer_business_category">-</p>
          </div>
        </div>
        <button type="button" class="drawer-close-btn" id="btn_close_drawer">&times;</button>
      </div>
      <div class="drawer-header-meta">
        <span class="drawer-type-badge" id="drawer_type_badge">Kompetitor</span>
        <span class="drawer-rating-pill">⭐ <span id="drawer_rating">0.0</span> (<span id="drawer_reviews">0</span> ulasan)</span>
        <span class="drawer-distance-pill" id="drawer_distance_badge">📍 -</span>
      </div>
    </div>
  </div>

  <div class="drawer-body">

    <!-- Info Details Card -->
    <div class="drawer-info-card">
      <div class="drawer-info-row">
        <div class="drawer-info-icon" style="background:#ede9fe;">
          <i class="feather icon-map-pin" style="color:#6366f1;width:14px;height:14px;"></i>
        </div>
        <div>
          <div class="drawer-info-label">Alamat</div>
          <div class="drawer-info-value" id="drawer_address">-</div>
        </div>
      </div>
      <div class="drawer-info-row">
        <div class="drawer-info-icon" style="background:#ede9fe;">
          <i class="feather icon-clock" style="color:#6366f1;width:14px;height:14px;"></i>
        </div>
        <div>
          <div class="drawer-info-label">Jam Operasional</div>
          <div class="drawer-info-value" id="drawer_hours">-</div>
        </div>
      </div>
      <div class="drawer-info-row">
        <div class="drawer-info-icon" style="background:#ede9fe;">
          <i class="feather icon-user" style="color:#6366f1;width:14px;height:14px;"></i>
        </div>
        <div>
          <div class="drawer-info-label">PIC Sales</div>
          <div class="drawer-info-value" id="drawer_pic">-</div>
        </div>
      </div>
      <div class="drawer-info-row">
        <div class="drawer-info-icon" style="background:#ede9fe;">
          <i class="feather icon-file-text" style="color:#6366f1;width:14px;height:14px;"></i>
        </div>
        <div>
          <div class="drawer-info-label">Deskripsi</div>
          <div class="drawer-info-value" id="drawer_desc">-</div>
        </div>
      </div>
    </div>

    <!-- Quick Action Buttons -->
    <div class="drawer-section-title">
      <span style="width:16px;height:2px;background:#e2e8f0;display:inline-block;border-radius:2px;"></span>
      <i class="feather icon-zap" style="color:#6366f1;width:12px;height:12px;"></i> Akses Cepat
      <span style="flex:1;height:2px;background:#e2e8f0;display:inline-block;border-radius:2px;"></span>
    </div>
    <div class="drawer-info-card" style="padding: 12px;">
      <div class="action-grid" id="drawer_action_grid">
        <!-- Dynamic Buttons via JS -->
      </div>
    </div>

    <!-- Catatan Internal & Log -->
    <div class="drawer-section-title">
      <span style="width:16px;height:2px;background:#e2e8f0;display:inline-block;border-radius:2px;"></span>
      <i class="feather icon-message-square" style="color:#6366f1;width:12px;height:12px;"></i> Catatan Internal
      <span style="flex:1;height:2px;background:#e2e8f0;display:inline-block;border-radius:2px;"></span>
    </div>

    <div class="drawer-info-card mb-2" style="padding: 10px 12px;">
      <form id="drawer_add_log_form">
        <input type="hidden" name="competitor_id" id="log_competitor_id" value="">
        <div class="d-flex gap-2" style="gap:8px;">
          <select name="log_type" class="form-control form-control-sm" style="width:110px;font-size:11px;border-radius:8px;">
            <option value="Note">📋 Catatan</option>
            <option value="Followup">🔔 Follow-up</option>
          </select>
          <input type="text" name="notes" class="form-control form-control-sm" placeholder="Tulis catatan intel..." required style="font-size:11px;border-radius:8px;">
          <button type="submit" class="btn btn-primary btn-sm font-weight-bold" style="border-radius:8px;font-size:11px;white-space:nowrap;">
            <i class="feather icon-send" style="width:12px;height:12px;"></i>
          </button>
        </div>
      </form>
    </div>

    <div id="drawer_logs_container">
      <!-- Timeline log items -->
    </div>

    <!-- Edit & Hapus Actions -->
    <div class="drawer-info-card" style="padding: 10px 12px;">
      <div class="d-flex" style="gap:8px;">
        <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold flex-fill" id="btn_edit_drawer_item" style="border-radius:10px;font-size:12px;">
          <i class="feather icon-edit mr-1"></i> Edit Data
        </button>
        <button type="button" class="btn btn-outline-danger btn-sm font-weight-bold flex-fill" id="btn_delete_drawer_item" style="border-radius:10px;font-size:12px;">
          <i class="feather icon-trash-2 mr-1"></i> Hapus
        </button>
      </div>
    </div>

  </div>
</div>

<!-- Modal Dialog Edit Competitor (Modal Popup for Edit) -->
<div class="modal fade" id="competitorModal" tabindex="-1" role="dialog" aria-labelledby="competitorModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <?= view('erp/crm_competitors/dialog_competitor'); ?>
    </div>
  </div>
</div>

<!-- Modal Import Excel -->
<div class="modal fade" id="importExcelModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title text-white font-weight-bold"><i class="feather icon-upload mr-2"></i> Import Data Lokasi Excel</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <?= form_open_multipart('erp/competitor-map/import-excel', ['id' => 'import_excel_form']); ?>
      <div class="modal-body text-sm">
        <p>Unggah file Excel/CSV berisi daftar lokasi kompetitor/mitra lengkap dengan koordinat Lat-Long.</p>
        <div class="form-group">
          <label class="font-weight-bold">Pilih File Excel (.xlsx / .csv)</label>
          <input type="file" name="file" class="form-control-file" accept=".xlsx, .xls, .csv" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-success font-weight-bold">Mulai Import</button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<!-- Map Script & Interactivity -->
<script type="text/javascript">
  var main_url = "<?= site_url('erp/'); ?>";
  var map, markerGroup;
  var currentMarkersData = [];
  var activeCompetitor = null;
  var userLocation = { lat: 0, lng: 0 };

  var typeColors = {
    'kompetitor': '#dc2626',
    'partner':    '#2563eb',
    'prospek':    '#d97706',
    'customer':   '#059669'
  };

  $(document).ready(function() {
    initMap();
    getUserGeolocation();

    // Search and Filters
    $("#filter_search, #filter_city").on('input', function() {
      fetchAndRenderMarkers();
    });
    $("#filter_type_category, #filter_radius").on('change', function() {
      fetchAndRenderMarkers();
    });

    // Close Drawer
    $("#btn_close_drawer").click(function() {
      $("#infoDrawer").removeClass('active');
    });

    // GPS Buttons
    $("#btn_user_gps, #btn_inline_gps").click(function() {
      getUserGeolocation(true);
    });

    // Inline Add Competitor Submit
    $("#inline_add_competitor_form").submit(function(e) {
      e.preventDefault();
      var $btn = $(this).find('button[type=submit]');
      $btn.prop('disabled', true).html('<i class="feather icon-loader mr-1"></i> Menyimpan...');
      // Refresh CSRF token in form before submit
      $("#inline_csrf_field").val($("meta[name='csrf-token']").attr('content') || $("#inline_csrf_field").val());
      $.ajax({
        url: main_url + 'competitor-map/store',
        type: 'POST',
        dataType: 'json',
        data: $(this).serialize(),
        success: function(res) {
          if (res.error) {
            toastr.error(res.error);
          } else {
            toastr.success(res.result);
            $("#inline_add_competitor_form")[0].reset();
            $("#add_form").collapse('hide');
            fetchAndRenderMarkers();
          }
          // Update CSRF hash if returned
          if (res.csrf_hash) {
            $("#inline_csrf_field").val(res.csrf_hash);
          }
        },
        error: function(xhr) {
          if (xhr.status === 403) {
            toastr.error('Sesi keamanan kadaluarsa. Silakan refresh halaman (F5) lalu coba lagi.', 'CSRF Error');
          } else {
            toastr.error('Terjadi kesalahan server. Coba lagi.', 'Error ' + xhr.status);
          }
        },
        complete: function() {
          $btn.prop('disabled', false).html('Simpan Data Lokasi');
        }
      });
    });

    // Modal Edit Competitor Submit
    $("#competitor_form").submit(function(e) {
      e.preventDefault();
      var $btn = $(this).find('button[type=submit]');
      $btn.prop('disabled', true).html('<i class="feather icon-loader mr-1"></i> Menyimpan...');
      var id = $("#comp_id").val();
      var url = id ? main_url + 'competitor-map/update/' + id : main_url + 'competitor-map/store';
      $.ajax({
        url: url,
        type: 'POST',
        dataType: 'json',
        data: $(this).serialize(),
        success: function(res) {
          if (res.error) {
            toastr.error(res.error);
          } else {
            toastr.success(res.result);
            $("#competitorModal").modal('hide');
            fetchAndRenderMarkers();
          }
        },
        error: function(xhr) {
          if (xhr.status === 403) {
            toastr.error('Sesi keamanan kadaluarsa. Silakan refresh halaman (F5) lalu coba lagi.', 'CSRF Error');
          } else {
            toastr.error('Terjadi kesalahan server. Coba lagi.', 'Error ' + xhr.status);
          }
        },
        complete: function() {
          $btn.prop('disabled', false).html('Simpan');
        }
      });
    });

    // Import Excel
    $("#import_excel_form").submit(function(e) {
      e.preventDefault();
      var formData = new FormData(this);
      $.ajax({
        url: $(this).attr('action'),
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function(res) {
          if (res.error) {
            toastr.error(res.error);
          } else {
            toastr.success(res.result);
            $("#importExcelModal").modal('hide');
            fetchAndRenderMarkers();
          }
        }
      });
    });

    // Drawer Add Log
    $("#drawer_add_log_form").submit(function(e) {
      e.preventDefault();
      $.ajax({
        url: main_url + 'competitor-map/add-log',
        type: 'POST',
        data: $(this).serialize(),
        success: function(res) {
          if (res.error) {
            toastr.error(res.error);
          } else {
            toastr.success(res.result);
            $("input[name='notes']").val('');
            if (activeCompetitor) {
              openDrawer(activeCompetitor.competitor_id);
            }
          }
        }
      });
    });

    // Edit Button from Drawer
    $("#btn_edit_drawer_item").click(function() {
      if (!activeCompetitor) return;
      $("#comp_modal_title").text("Edit Data Lokasi Intelijen");
      $("#comp_id").val(activeCompetitor.competitor_id);
      $("#comp_name").val(activeCompetitor.name);
      $("#comp_type_category").val(activeCompetitor.type_category);
      $("#comp_business_category").val(activeCompetitor.business_category);
      $("#comp_address").val(activeCompetitor.address);
      $("#comp_city").val(activeCompetitor.city);
      $("#comp_latitude").val(activeCompetitor.latitude);
      $("#comp_longitude").val(activeCompetitor.longitude);
      $("#comp_google_rating").val(activeCompetitor.google_rating);
      $("#comp_google_reviews_count").val(activeCompetitor.google_reviews_count);
      $("#comp_operating_hours").val(activeCompetitor.operating_hours);
      $("#comp_photo_url").val(activeCompetitor.photo_url);
      $("#comp_description").val(activeCompetitor.description);
      $("#comp_status").val(activeCompetitor.status);
      $("#comp_pic_user_id").val(activeCompetitor.pic_user_id);
      $("#comp_website").val(activeCompetitor.website);
      $("#comp_google_maps_url").val(activeCompetitor.google_maps_url);
      $("#comp_whatsapp").val(activeCompetitor.whatsapp);
      $("#comp_instagram").val(activeCompetitor.instagram);
      $("#comp_facebook").val(activeCompetitor.facebook);
      $("#comp_tiktok").val(activeCompetitor.tiktok);
      $("#comp_linkedin").val(activeCompetitor.linkedin);
      $("#comp_youtube").val(activeCompetitor.youtube);
      $("#comp_shopee").val(activeCompetitor.shopee);
      $("#comp_tokopedia").val(activeCompetitor.tokopedia);
      $("#comp_other_marketplace").val(activeCompetitor.other_marketplace);
      $("#comp_other_links").val(activeCompetitor.other_links);

      $("#competitorModal").modal('show');
    });

    // Delete Button from Drawer
    $("#btn_delete_drawer_item").click(function() {
      if (!activeCompetitor) return;
      var compId = activeCompetitor.competitor_id;
      var compName = activeCompetitor.name;

      if (confirm("Apakah Anda yakin ingin menghapus data lokasi '" + compName + "'?")) {
        var postData = {};
        postData['<?= csrf_token() ?>'] = $("#inline_csrf_field").val() || $("meta[name='csrf-token']").attr('content') || '';

        $.ajax({
          url: main_url + 'competitor-map/delete/' + compId,
          type: 'POST',
          dataType: 'json',
          data: postData,
          success: function(res) {
            if (res && res.csrf_hash) {
              $("#inline_csrf_field").val(res.csrf_hash);
            }
            if (res && res.error) {
              toastr.error(res.error);
            } else {
              toastr.success(res.result || 'Data lokasi berhasil dihapus.');
              $("#infoDrawer").removeClass('active');
              activeCompetitor = null;
              fetchAndRenderMarkers();
            }
          },
          error: function(xhr) {
            toastr.error('Gagal menghapus data (Error ' + xhr.status + '). Coba refresh halaman.');
          }
        });
      }
    });
  });

  function filterByType(type) {
    $("#filter_type_category").val(type).trigger('change');
  }

  function initMap() {
    var defaultLat = -6.2088;
    var defaultLng = 106.8456;
    
    map = L.map('map_canvas', {
      preferCanvas: true,
      zoomSnap: 0.5
    }).setView([defaultLat, defaultLng], 11);

    // Clean Google Maps Tile (Hides public POIs / non-inputted business labels)
    var cleanGoogleMap = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}&apistyle=s.t:3|s.e:l|p.v:off,s.t:3|s.e:g|p.v:off,s.t:2|s.e:l|p.v:off', {
      maxZoom: 20,
      subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
      updateWhenIdle: true,
      updateWhenZooming: false,
      keepBuffer: 1,
      attribution: '&copy; Google Maps (Bersih - Tanpa POI Publik)'
    });

    var standardGoogleMap = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
      maxZoom: 20,
      subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
      updateWhenIdle: true,
      updateWhenZooming: false,
      keepBuffer: 1,
      attribution: '&copy; Google Maps Standard'
    });

    var satelliteMap = L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
      maxZoom: 20,
      subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
      attribution: '&copy; Google Maps Satelit'
    });

    // Default layer is Clean POI-Free Map!
    cleanGoogleMap.addTo(map);

    var baseMaps = {
      "🎯 Clean Map (Hanya Lokasi Inputan)": cleanGoogleMap,
      "📡 Satelit Google": satelliteMap,
      "🗺️ Google Standard (Tampilkan POI Publik)": standardGoogleMap
    };

    L.control.layers(baseMaps, null, { position: 'topright' }).addTo(map);

    markerGroup = L.layerGroup().addTo(map);

    var tempClickMarker = null;
    map.on('click', function(e) {
      var lat = e.latlng.lat.toFixed(6);
      var lng = e.latlng.lng.toFixed(6);
      
      $("#inline_lat").val(lat);
      $("#inline_lng").val(lng);
      $("#comp_latitude").val(lat);
      $("#comp_longitude").val(lng);

      if (tempClickMarker) map.removeLayer(tempClickMarker);
      tempClickMarker = L.circleMarker([e.latlng.lat, e.latlng.lng], {
        radius: 8,
        fillColor: '#6366f1',
        color: '#ffffff',
        weight: 3,
        opacity: 1,
        fillOpacity: 0.9
      }).addTo(map);

      $("#add_form").collapse('show');
      toastr.info('📍 Koordinat dipilih dari peta: ' + lat + ', ' + lng, '', { timeOut: 3000 });
    });

    fetchAndRenderMarkers();
  }

  function getUserGeolocation(panToCenter) {
    if (!navigator.geolocation) {
      if (panToCenter) {
        toastr.error("Browser Anda tidak mendukung fitur GPS/Geolocation.");
      }
      return;
    }

    if (panToCenter) {
      toastr.info("Meminta izin akses lokasi GPS...", "", { timeOut: 3000 });
    }

    navigator.geolocation.getCurrentPosition(function(position) {
      userLocation.lat = position.coords.latitude;
      userLocation.lng = position.coords.longitude;

      $("#inline_lat").val(userLocation.lat);
      $("#inline_lng").val(userLocation.lng);

      if (panToCenter) {
        map.setView([userLocation.lat, userLocation.lng], 14);
        toastr.success("✅ Lokasi GPS berhasil terdeteksi!");
        fetchAndRenderMarkers();
      }
    }, function(err) {
      if (!panToCenter) return;

      var msg = "";
      if (err.code === 1) {
        // PERMISSION_DENIED
        msg = "⚠️ Izin GPS ditolak browser.<br>" +
              "<small>Klik ikon kunci/lokasi di address bar browser → " +
              "pilih <b>\"Izinkan Lokasi\"</b> → refresh halaman.</small>";
        toastr.warning(msg, "GPS Diblokir", {
          timeOut: 8000,
          escapeHtml: false,
          closeButton: true
        });
      } else if (err.code === 2) {
        // POSITION_UNAVAILABLE
        msg = "⚠️ Sinyal GPS tidak tersedia saat ini. Coba lagi beberapa saat.";
        toastr.warning(msg, "GPS Tidak Tersedia");
      } else {
        // TIMEOUT
        msg = "⚠️ Permintaan GPS timeout. Pastikan lokasi diaktifkan di perangkat Anda.";
        toastr.warning(msg, "GPS Timeout");
      }
    }, { timeout: 8000, maximumAge: 30000, enableHighAccuracy: false });
  }

  function fetchAndRenderMarkers() {
    var search       = $("#filter_search").val();
    var typeCategory = $("#filter_type_category").val();
    var city         = $("#filter_city").val();
    var radiusKm     = $("#filter_radius").val();

    $.ajax({
      url: main_url + 'competitor-map/get-markers',
      type: 'GET',
      dataType: 'json',
      timeout: 10000,
      data: {
        search: search,
        type_category: typeCategory,
        city: city,
        radius_km: radiusKm,
        user_lat: userLocation.lat,
        user_lng: userLocation.lng
      },
      success: function(res) {
        if (res && res.success) {
          currentMarkersData = res.markers;
          renderMarkersOnMap(res.markers);
        } else {
          renderMarkersOnMap([]);
        }
      },
      error: function() {
        renderMarkersOnMap([]);
      }
    });
  }

  function renderMarkersOnMap(markers) {
    markerGroup.clearLayers();

    var counts = { kompetitor: 0, partner: 0, prospek: 0, customer: 0 };
    var bounds = [];

    markers.forEach(function(m) {
      var color = typeColors[m.type_category] || '#3388ff';
      counts[m.type_category] = (counts[m.type_category] || 0) + 1;

      var lat = parseFloat(m.latitude);
      var lng = parseFloat(m.longitude);

      if (lat !== 0 && lng !== 0) {
        bounds.push([lat, lng]);

        // Render custom pin container with name tag label pill
        var pinHtml = "<div class='competitor-pin-container'>" +
                        "<div class='competitor-pin-badge' style='background-color: " + color + ";'>" +
                          "<span class='competitor-pin-dot'></span>" +
                        "</div>" +
                        "<div class='competitor-name-label' style='border-left: 2px solid " + color + ";'>" +
                          escapeHtml(m.name) +
                        "</div>" +
                      "</div>";

        var customIcon = L.divIcon({
          className: 'custom-competitor-marker',
          html: pinHtml,
          iconSize: null,
          iconAnchor: [12, 14]
        });

        var leafletMarker = L.marker([lat, lng], { icon: customIcon }).addTo(markerGroup);

        leafletMarker.on('click', function() {
          openDrawer(m.competitor_id);
        });
      }
    });

    $("#total_competitors_count").text(markers.length);
    $("#count_kompetitor").text(counts.kompetitor || 0);
    $("#count_partner").text(counts.partner || 0);
    $("#count_prospek").text(counts.prospek || 0);
    $("#count_customer").text(counts.customer || 0);

    if (bounds.length > 0) {
      map.fitBounds(bounds, { padding: [50, 50], maxZoom: 15 });
    }
  }

  function openDrawer(competitorId) {
    $.ajax({
      url: main_url + 'competitor-map/read/' + competitorId,
      type: 'GET',
      dataType: 'json',
      success: function(res) {
        if (res.success) {
          activeCompetitor = res.competitor;
          var c = res.competitor;
          var logs = res.logs;

          // Fill hidden fields
          $("#log_competitor_id").val(c.competitor_id);

          // --- PREMIUM HEADER ---
          // Avatar: initials from company name
          var initials = c.name.trim().split(' ').slice(0,2).map(function(w){ return w[0]; }).join('').toUpperCase();
          var $avatar = $("#drawer_avatar");
          if (c.photo_url) {
            $avatar.html('<img src="' + c.photo_url + '" style="width:100%;height:100%;object-fit:cover;">');
          } else {
            $avatar.text(initials);
          }

          // Header gradient by type
          var $hbg = $("#drawer_header_bg");
          $hbg.attr('class', 'drawer-header-bg type-' + (c.type_category || 'kompetitor'));

          // Company name & biz cat
          $("#drawer_company_name").text(c.name);
          $("#drawer_business_category").text(c.business_category || 'Usaha General');

          // Type badge label
          var typeLabels = {
            'kompetitor': 'Kompetitor',
            'partner':    'Partner',
            'prospek':    'Prospek',
            'customer':   'Customer'
          };
          $("#drawer_type_badge").text(typeLabels[c.type_category] || c.type_category);

          // Rating & reviews
          $("#drawer_rating").text(parseFloat(c.google_rating || 0).toFixed(1));
          $("#drawer_reviews").text(c.google_reviews_count || '0');

          // Distance pill
          if (c.distance_km) {
            $("#drawer_distance_badge").text(c.distance_km + ' km dari Anda');
          } else {
            $("#drawer_distance_badge").text(c.city || 'Lokasi');
          }

          // --- BODY INFO ---
          $("#drawer_address").text(c.address || '-');
          $("#drawer_hours").text(c.operating_hours || '-');
          $("#drawer_pic").text(c.pic_name || 'Belum di-assign');
          $("#drawer_desc").text(c.description || '-');

          // --- ACTION BUTTONS (icon box + label style) ---
          function formatLink(raw, type) {
            if (!raw) return null;
            var str = String(raw).trim();
            if (!str) return null;
            if (type === 'whatsapp') {
              var clean = str.replace(/[^0-9]/g, '');
              if (clean.startsWith('08')) clean = '628' + clean.substring(2);
              return 'https://wa.me/' + clean;
            }
            if (!/^https?:\/\//i.test(str)) {
              return 'https://' + str;
            }
            return str;
          }

          var actions = [
            { url: formatLink(c.website),                 icon: 'icon-globe',          label: 'Website',     bg: '#eef2ff', color: '#4f46e5', iconColor: '#6366f1' },
            { url: formatLink(c.google_maps_url),         icon: 'icon-map-pin',        label: 'Google Maps', bg: '#fee2e2', color: '#dc2626', iconColor: '#ef4444' },
            { url: formatLink(c.whatsapp, 'whatsapp'),    icon: 'icon-message-circle', label: 'WhatsApp',    bg: '#dcfce7', color: '#15803d', iconColor: '#22c55e' },
            { url: formatLink(c.instagram),               icon: 'icon-camera',         label: 'Instagram',   bg: '#fce7f3', color: '#be185d', iconColor: '#ec4899' },
            { url: formatLink(c.facebook),                icon: 'icon-facebook',       label: 'Facebook',    bg: '#e0f2fe', color: '#0369a1', iconColor: '#0284c7' },
            { url: formatLink(c.tiktok),                  icon: 'icon-music',          label: 'TikTok',      bg: '#f1f5f9', color: '#0f172a', iconColor: '#334155' },
            { url: formatLink(c.linkedin),                icon: 'icon-linkedin',       label: 'LinkedIn',    bg: '#e0e7ff', color: '#3730a3', iconColor: '#4f46e5' },
            { url: formatLink(c.youtube),                 icon: 'icon-video',          label: 'YouTube',     bg: '#fee2e2', color: '#b91c1c', iconColor: '#dc2626' },
            { url: formatLink(c.shopee),                  icon: 'icon-shopping-bag',   label: 'Shopee',      bg: '#ffedd5', color: '#c2410c', iconColor: '#ea580c' },
            { url: formatLink(c.tokopedia),               icon: 'icon-shopping-cart',  label: 'Tokopedia',   bg: '#dcfce7', color: '#166534', iconColor: '#16a34a' },
            { url: formatLink(c.other_links || c.other_marketplace), icon: 'icon-link', label: 'Link Lain', bg: '#f8fafc', color: '#334155', iconColor: '#64748b' }
          ];

          var actionsHtml = '';
          actions.forEach(function(a) {
            if (a.url) {
              actionsHtml += '<a href="' + escapeHtml(a.url) + '" target="_blank" rel="noopener noreferrer" class="action-grid-btn" style="background:' + a.bg + ';color:' + a.color + ';border:1px solid ' + a.bg + ';" title="Buka ' + a.label + ' di tab baru">' +
                '<div class="agb-icon" style="background:#ffffff;box-shadow:0 1px 3px rgba(0,0,0,0.06);"><i class="feather ' + a.icon + '" style="width:16px;height:16px;color:' + a.iconColor + ';"></i></div>' +
                '<span style="font-weight:600;">' + a.label + ' <i class="feather icon-external-link" style="width:10px;height:10px;opacity:0.6;margin-left:2px;"></i></span>' +
              '</a>';
            }
          });
          if (!actionsHtml) {
            actionsHtml = '<div style="grid-column:1/-1;text-align:center;color:#94a3b8;font-size:11px;padding:12px 0;background:#f8fafc;border-radius:10px;">Belum ada link website, media sosial, atau toko.</div>';
          }
          $("#drawer_action_grid").html(actionsHtml);

          // --- LOG TIMELINE ---
          var logsHtml = '';
          if (logs && logs.length > 0) {
            logs.forEach(function(l) {
              var badgeColor = l.log_type === 'Followup' ? '#6366f1' : '#64748b';
              logsHtml += '<div class="log-item">' +
                '<div class="log-dot" style="background:' + badgeColor + ';"></div>' +
                '<div class="log-bubble">' +
                  '<div class="log-meta">' +
                    '<span class="log-user">' + escapeHtml((l.first_name || 'Staff') + ' ' + (l.last_name || '')) + '</span>' +
                    '<span class="log-type-badge" style="background:' + badgeColor + '20;color:' + badgeColor + ';">' + l.log_type + '</span>' +
                  '</div>' +
                  '<div class="log-text">' + escapeHtml(l.notes) + '</div>' +
                  '<div class="log-time"><i class="feather icon-clock" style="width:10px;height:10px;vertical-align:middle;"></i> ' + l.created_at + '</div>' +
                '</div>' +
              '</div>';
            });
          } else {
            logsHtml = '<div style="text-align:center;padding:12px;color:#94a3b8;font-size:11px;">Belum ada catatan internal.<br><small>Tambahkan catatan pertama di atas!</small></div>';
          }
          $("#drawer_logs_container").html(logsHtml);

          $("#infoDrawer").addClass('active');
        }
      }
    });
  }

  function escapeHtml(text) {
    if (!text) return '';
    return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
  }
</script>
