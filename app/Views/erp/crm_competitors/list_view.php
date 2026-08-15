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

/* View Mode Toggle */
.view-toggle { display:flex; gap:4px; }
.view-toggle .vtg-btn {
  width:36px; height:36px; border-radius:8px; border:1.5px solid #e2e8f0;
  display:flex; align-items:center; justify-content:center; cursor:pointer;
  background:#fff; color:#9ca3af; transition:all .2s;
}
.view-toggle .vtg-btn:hover { border-color:#6366f1; color:#6366f1; }
.view-toggle .vtg-btn.active { background:#6366f1; color:#fff; border-color:#6366f1; }

/* Card Grid Mode */
.cl-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(310px,1fr)); gap:16px; }

.cl-card {
  background:#fff; border-radius:12px; box-shadow:0 1px 6px rgba(0,0,0,.06);
  overflow:hidden; transition:transform .2s,box-shadow .2s; display:flex; flex-direction:column; border:1px solid #f1f5f9;
}
.cl-card:hover { transform:translateY(-3px); box-shadow:0 8px 20px rgba(0,0,0,.08); }

.cl-card-header {
  background:#6366f1; padding:14px 16px; display:flex; align-items:center; gap:12px; position:relative;
}
.cl-card-avatar {
  width:44px; height:44px; border-radius:12px; background:rgba(255,255,255,.2);
  border:2px solid rgba(255,255,255,.4); color:#fff; font-size:16px; font-weight:800;
  display:flex; align-items:center; justify-content:center; flex-shrink:0; overflow:hidden;
}
.cl-card-avatar img { width:100%; height:100%; object-fit:cover; }
.cl-card-header-info { flex:1; min-width:0; }
.cl-card-name { font-weight:700; color:#fff; font-size:14px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin:0 0 3px; }
.cl-card-biz  { font-size:11px; color:rgba(255,255,255,.8); margin:0; }
.cl-card-type-pill {
  position:absolute; top:12px; right:12px;
  background:rgba(255,255,255,.25); color:#fff;
  font-size:9px; font-weight:700; padding:3px 8px; border-radius:20px;
  text-transform:uppercase; letter-spacing:.5px;
}

.cl-card-body { padding:14px 16px; flex:1; }
.cl-card-info-row { display:flex; align-items:flex-start; gap:10px; margin-bottom:10px; font-size:12px; color:#374151; }
.cl-card-info-icon { width:26px; height:26px; background:#ede9fe; border-radius:8px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.cl-card-info-icon i { color:#6366f1; width:13px; height:13px; }
.cl-card-info-text .label { font-size:9px; font-weight:700; color:#9ca3af; text-transform:uppercase; letter-spacing:.5px; }
.cl-card-info-text .val { font-size:12px; font-weight:500; color:#1f2937; line-height:1.3; }

.cl-card-rating { display:flex; align-items:center; gap:4px; }
.cl-card-rating .stars { color:#f59e0b; font-size:11px; }
.cl-card-rating .val  { font-size:12px; font-weight:700; color:#92400e; }
.cl-card-rating .cnt  { font-size:11px; color:#9ca3af; }

.cl-card-footer { padding:10px 16px; border-top:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center; background:#fafafa; }
.cl-card-status { font-size:10px; font-weight:700; padding:3px 9px; border-radius:20px; }
.cl-card-status.Active    { background:#d1fae5; color:#065f46; }
.cl-card-status.Monitoring{ background:#dbeafe; color:#1e40af; }
.cl-card-status.Targeted  { background:#fef3c7; color:#92400e; }
.cl-card-status.Archived  { background:#f1f5f9; color:#64748b; }

.cl-card-actions { display:flex; gap:6px; }
.cl-card-actions .btn-icon {
  width:28px; height:28px; border-radius:8px; border:1px solid #e2e8f0;
  display:flex; align-items:center; justify-content:center; cursor:pointer;
  transition:all .2s; background:#fff; color:#6366f1; text-decoration:none;
}
.cl-card-actions .btn-icon:hover { background:#6366f1; color:#fff; border-color:#6366f1; }
.cl-card-actions .btn-icon i { width:13px; height:13px; }

/* Table List Mode */
.cl-table-wrap { background:#fff; border-radius:12px; box-shadow:0 1px 5px rgba(0,0,0,.07); overflow:hidden; border:1px solid #f1f5f9; }
.cl-table { width:100%; border-collapse:collapse; font-size:12px; }
.cl-table th { padding:12px 16px; background:#f8fafc; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#8492a6; border-bottom:1px solid #e2e8f0; }
.cl-table td { padding:12px 16px; border-bottom:1px solid #f1f5f9; color:#374151; vertical-align:middle; }
.cl-table tr:hover td { background:#fafafa; }
.cl-table tr:last-child td { border-bottom:none; }

/* Empty state */
.cl-empty { text-align:center; padding:60px 20px; background:#fff; border-radius:12px; box-shadow:0 1px 5px rgba(0,0,0,.07); }

/* Pagination */
.cl-pagination { display:flex; justify-content:center; gap:6px; margin-top:20px; flex-wrap:wrap; }
.cl-page-btn {
  min-width:34px; height:34px; border-radius:8px; border:1.5px solid #e2e8f0;
  display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:600;
  cursor:pointer; background:#fff; color:#374151; transition:all .2s;
}
.cl-page-btn:hover { border-color:#6366f1; color:#6366f1; }
.cl-page-btn.active { background:#6366f1; color:#fff; border-color:#6366f1; }
.cl-page-btn.disabled { opacity:.4; pointer-events:none; }
</style>

<!-- Title & Primary Action Header (Same layout style as Bugs page) -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Daftar Lokasi Intelijen
      </h4>
      <div>
        <a href="<?= site_url('erp/competitor-map') ?>" class="btn btn-outline-primary mr-1" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
          <i data-feather="map" style="width:15px;height:15px;margin-right:4px;"></i> Lihat di Peta
        </a>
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
      <div class="exp-stat-label">Total Lokasi</div>
      <div class="exp-stat-value text-primary" id="cl_total">0</div>
      <div class="exp-stat-sub">Semua Terdata</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card" style="cursor:pointer;" onclick="clFilterType('kompetitor')">
      <div class="exp-stat-label">Kompetitor</div>
      <div class="exp-stat-value" style="color:#dc2626;" id="cl_count_kompetitor">0</div>
      <div class="exp-stat-sub">Pesaing Bisnis</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card" style="cursor:pointer;" onclick="clFilterType('partner')">
      <div class="exp-stat-label">Partner</div>
      <div class="exp-stat-value" style="color:#2563eb;" id="cl_count_partner">0</div>
      <div class="exp-stat-sub">Mitra &amp; Rekanan</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card" style="cursor:pointer;" onclick="clFilterType('prospek')">
      <div class="exp-stat-label">Prospek</div>
      <div class="exp-stat-value" style="color:#d97706;" id="cl_count_prospek">0</div>
      <div class="exp-stat-sub">Calon Klien</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card" style="cursor:pointer;" onclick="clFilterType('customer')">
      <div class="exp-stat-label">Customer</div>
      <div class="exp-stat-value" style="color:#059669;" id="cl_count_customer">0</div>
      <div class="exp-stat-sub">Pelanggan Aktif</div>
    </div>
  </div>
</div>

<!-- Inline Add Form Collapsible (Same layout style as Bugs page) -->
<div id="accordion">
  <div id="add_form" class="collapse add-form" data-parent="#accordion">
    <div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06);">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-plus-circle mr-2 text-primary"></i>Tambah Data Lokasi Intelijen</h5>
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0">
          <i class="feather icon-minus mr-1"></i> Sembunyikan
        </a>
      </div>
      <form id="cl_add_competitor_form" autocomplete="off">
        <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>" id="cl_csrf_field">
        <div class="card-body">
          <div class="row">
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Perusahaan / Toko <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" required placeholder="Contoh: PT Media Cipta Event">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Tipe Kategori <span class="text-danger">*</span></label>
                <select name="type_category" class="form-control">
                  <option value="kompetitor">Kompetitor</option>
                  <option value="partner">Partner</option>
                  <option value="prospek">Prospek</option>
                  <option value="customer">Customer</option>
                </select>
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Kategori Usaha / Bidang</label>
                <input type="text" name="business_category" class="form-control" placeholder="Contoh: Event Organizer (EO)">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Alamat Lengkap</label>
                <input type="text" name="address" class="form-control" placeholder="Jalan, Nomor, RT/RW, Kecamatan...">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Kota / Kabupaten</label>
                <input type="text" name="city" class="form-control" placeholder="Jakarta Pusat">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Status</label>
                <select name="status" class="form-control">
                  <option value="Active">Active</option>
                  <option value="Monitoring">Monitoring</option>
                  <option value="Targeted">Targeted</option>
                  <option value="Archived">Archived</option>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Latitude</label>
                <input type="number" name="latitude" step="any" value="-6.2088" class="form-control">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Longitude</label>
                <input type="number" name="longitude" step="any" value="106.8456" class="form-control">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Rating Google</label>
                <input type="number" name="google_rating" step="0.1" min="0" max="5" value="0" class="form-control">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Jumlah Review</label>
                <input type="number" name="google_reviews_count" value="0" class="form-control">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Jam Operasional</label>
                <input type="text" name="operating_hours" placeholder="Sen-Jum: 08.00 - 17.00" class="form-control">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Penanggung Jawab (PIC)</label>
                <select name="pic_user_id" class="form-control">
                  <option value="">-- Pilih Staff PIC --</option>
                  <?php foreach ($staff_members as $s): ?>
                  <option value="<?= $s['user_id'] ?>"><?= esc($s['first_name'] . ' ' . $s['last_name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-globe mr-1 text-primary"></i> Website</label>
                <input type="url" name="website" placeholder="https://website.com" class="form-control">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-map-pin mr-1 text-danger"></i> Google Maps</label>
                <input type="url" name="google_maps_url" placeholder="https://maps.google.com/..." class="form-control">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-message-circle mr-1 text-success"></i> WhatsApp</label>
                <input type="text" name="whatsapp" placeholder="081234567890" class="form-control">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-camera mr-1 text-danger"></i> Instagram</label>
                <input type="text" name="instagram" placeholder="https://instagram.com/akun" class="form-control">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-facebook mr-1 text-primary"></i> Facebook</label>
                <input type="text" name="facebook" placeholder="https://facebook.com/halaman" class="form-control">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-music mr-1 text-dark"></i> TikTok</label>
                <input type="text" name="tiktok" placeholder="https://tiktok.com/@akun" class="form-control">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-linkedin mr-1 text-info"></i> LinkedIn</label>
                <input type="text" name="linkedin" placeholder="https://linkedin.com/in/..." class="form-control">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-video mr-1 text-danger"></i> YouTube</label>
                <input type="text" name="youtube" placeholder="https://youtube.com/@channel" class="form-control">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-shopping-bag mr-1 text-warning"></i> Shopee</label>
                <input type="text" name="shopee" placeholder="https://shopee.co.id/toko" class="form-control">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-shopping-cart mr-1 text-success"></i> Tokopedia</label>
                <input type="text" name="tokopedia" placeholder="https://tokopedia.com/toko" class="form-control">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><i class="feather icon-link mr-1 text-secondary"></i> Link Lainnya</label>
                <input type="text" name="other_links" placeholder="https://linktr.ee/... atau website lain" class="form-control">
              </div>
            </div>
            <div class="col-md-12">
              <div class="form-group">
                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Deskripsi Singkat</label>
                <textarea name="description" rows="2" class="form-control" placeholder="Ringkasan singkat tentang perusahaan ini..."></textarea>
              </div>
            </div>
          </div>
        </div>
        <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
          <button type="button" class="btn btn-light mr-1" onclick="document.getElementById('cl_add_competitor_form').reset()">Reset</button>
          <button type="submit" class="btn btn-primary" id="cl_btn_save">
            <i class="feather icon-save mr-1"></i> Simpan Data Lokasi
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Search & Filter Bar (Same style as Bugs Page) -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 5px rgba(0,0,0,.07);">
  <div class="card-body py-3">
    <div class="budget-searchbar">
      <input type="text" id="cl_search" placeholder="Cari nama, kota, bidang usaha..." />
      <select id="cl_type">
        <option value="all">-- Semua Tipe --</option>
        <option value="kompetitor">Kompetitor</option>
        <option value="partner">Partner</option>
        <option value="prospek">Prospek</option>
        <option value="customer">Customer</option>
      </select>
      <select id="cl_status">
        <option value="all">-- Semua Status --</option>
        <option value="Active">Active</option>
        <option value="Monitoring">Monitoring</option>
        <option value="Targeted">Targeted</option>
        <option value="Archived">Archived</option>
      </select>
      <input type="text" id="cl_city" placeholder="Filter Kota..." style="max-width:160px;" />
      <select id="cl_sort">
        <option value="name_asc">Nama A-Z</option>
        <option value="name_desc">Nama Z-A</option>
        <option value="rating_desc">Rating Tertinggi</option>
        <option value="newest">Terbaru</option>
      </select>
      <div class="view-toggle ml-auto">
        <div class="vtg-btn active" id="btn_grid_view" onclick="setView('grid')" title="Grid View">
          <i data-feather="grid"></i>
        </div>
        <div class="vtg-btn" id="btn_list_view_btn" onclick="setView('list')" title="Table View">
          <i data-feather="list"></i>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Main Content Area -->
<div id="cl_loading" class="text-center py-5" style="display:none;">
  <div class="spinner-border text-primary" role="status" style="width:2.5rem;height:2.5rem;"></div>
  <p class="text-muted mt-2 mb-0">Memuat data lokasi...</p>
</div>

<!-- Grid View -->
<div id="cl_grid_container" class="cl-grid"></div>

<!-- Table/List View -->
<div id="cl_list_container" style="display:none;">
  <div class="cl-table-wrap">
    <table class="cl-table">
      <thead>
        <tr>
          <th width="30">#</th>
          <th>Nama Perusahaan</th>
          <th>Tipe</th>
          <th>Kota</th>
          <th>Rating</th>
          <th>Status</th>
          <th>Link / Kontak</th>
          <th>PIC</th>
          <th width="100" class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody id="cl_table_body"></tbody>
    </table>
  </div>
</div>

<!-- Empty State -->
<div id="cl_empty" class="cl-empty" style="display:none;">
  <i data-feather="inbox" style="width:48px;height:48px;color:#c7d2fe;display:block;margin:0 auto 12px;"></i>
  <p class="font-weight-bold text-muted mb-1">Belum ada data lokasi intelijen</p>
  <small class="text-muted">Klik "+ Tambah Lokasi" untuk menambahkan data pertama.</small>
</div>

<!-- Pagination -->
<div class="cl-pagination" id="cl_pagination"></div>

<!-- Edit Modal -->
<div class="modal fade" id="clEditModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <?= view('erp/crm_competitors/dialog_competitor'); ?>
    </div>
  </div>
</div>

<script>
var main_url = '<?= site_url('erp/') ?>';
var allData  = [];
var filteredData = [];
var currentPage  = 1;
var perPage      = 12;
var currentView  = 'grid';

$(document).ready(function() {
  loadData();

  $('#cl_search').on('input', debounce(applyFilter, 300));
  $('#cl_type, #cl_status, #cl_city, #cl_sort').on('change', applyFilter);

  // Add Form Submit
  $('#cl_add_competitor_form').submit(function(e) {
    e.preventDefault();
    var $btn = $('#cl_btn_save');
    $btn.prop('disabled', true).html('<i class="feather icon-loader mr-1"></i> Menyimpan...');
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
          $('#cl_add_competitor_form')[0].reset();
          $('#add_form').collapse('hide');
          if (res.csrf_hash) $('#cl_csrf_field').val(res.csrf_hash);
          loadData();
        }
      },
      error: function(xhr) {
        toastr.error(xhr.status === 403 ? 'Sesi keamanan kadaluarsa. Refresh halaman (F5).' : 'Terjadi kesalahan server.');
      },
      complete: function() {
        $btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan Data Lokasi');
      }
    });
  });

  // Edit Modal Submit
  $('#competitor_form').submit(function(e) {
    e.preventDefault();
    var $btn = $(this).find('button[type=submit]');
    $btn.prop('disabled', true).html('<i class="feather icon-loader mr-1"></i> Menyimpan...');
    var id  = $('#comp_id').val();
    var url = id ? main_url + 'competitor-map/update/' + id : main_url + 'competitor-map/store';
    $.ajax({
      url: url, type: 'POST', dataType: 'json', data: $(this).serialize(),
      success: function(res) {
        if (res.error) { toastr.error(res.error); }
        else { toastr.success(res.result); $('#clEditModal').modal('hide'); loadData(); }
      },
      error: function(xhr) { toastr.error('Error ' + xhr.status); },
      complete: function() { $btn.prop('disabled', false).html('Simpan'); }
    });
  });
});

function loadData() {
  $('#cl_loading').show();
  $('#cl_grid_container, #cl_list_container, #cl_empty').hide();
  $.ajax({
    url: main_url + 'competitor-map/get-markers',
    type: 'GET', dataType: 'json', timeout: 10000,
    success: function(res) {
      if (res && res.success) {
        allData = res.markers;
        applyFilter();
        updateStats(allData);
      }
    },
    error: function() { toastr.error('Gagal memuat data.'); },
    complete: function() { $('#cl_loading').hide(); feather.replace(); }
  });
}

function updateStats(data) {
  var counts = { kompetitor:0, partner:0, prospek:0, customer:0 };
  data.forEach(function(d){ if (counts[d.type_category] !== undefined) counts[d.type_category]++; });
  $('#cl_total').text(data.length);
  $('#cl_count_kompetitor').text(counts.kompetitor);
  $('#cl_count_partner').text(counts.partner);
  $('#cl_count_prospek').text(counts.prospek);
  $('#cl_count_customer').text(counts.customer);
}

function applyFilter() {
  var search = $('#cl_search').val().toLowerCase();
  var type   = $('#cl_type').val();
  var status = $('#cl_status').val();
  var city   = $('#cl_city').val().toLowerCase();
  var sort   = $('#cl_sort').val();

  filteredData = allData.filter(function(d) {
    var matchSearch = !search || (d.name||'').toLowerCase().includes(search) ||
      (d.business_category||'').toLowerCase().includes(search) ||
      (d.city||'').toLowerCase().includes(search) || (d.address||'').toLowerCase().includes(search);
    var matchType   = type === 'all' || d.type_category === type;
    var matchStatus = status === 'all' || d.status === status;
    var matchCity   = !city  || (d.city||'').toLowerCase().includes(city);
    return matchSearch && matchType && matchStatus && matchCity;
  });

  // Sort
  filteredData.sort(function(a, b) {
    if (sort === 'name_asc')    return (a.name||'').localeCompare(b.name||'');
    if (sort === 'name_desc')   return (b.name||'').localeCompare(a.name||'');
    if (sort === 'rating_desc') return parseFloat(b.google_rating||0) - parseFloat(a.google_rating||0);
    if (sort === 'newest')      return parseInt(b.competitor_id||0) - parseInt(a.competitor_id||0);
    return 0;
  });

  currentPage = 1;
  renderPage();
}

function renderPage() {
  var total = filteredData.length;
  var start = (currentPage - 1) * perPage;
  var end   = Math.min(start + perPage, total);
  var page  = filteredData.slice(start, end);

  if (total === 0) {
    $('#cl_grid_container, #cl_list_container, #cl_pagination').hide();
    $('#cl_empty').show();
    return;
  }

  $('#cl_empty').hide();

  if (currentView === 'grid') {
    $('#cl_list_container').hide();
    $('#cl_grid_container').show();
    renderGrid(page);
  } else {
    $('#cl_grid_container').hide();
    $('#cl_list_container').show();
    renderTable(page);
  }

  renderPagination(total);
  feather.replace();
}

function renderGrid(items) {
  var html = '';
  items.forEach(function(c) {
    var initials = c.name.trim().split(' ').slice(0,2).map(function(w){ return w[0]; }).join('').toUpperCase();
    var rating   = parseFloat(c.google_rating||0).toFixed(1);
    var stars    = '';
    for (var i=1;i<=5;i++) stars += i <= Math.round(rating) ? '★' : '☆';

    var typeLabels = { kompetitor:'Kompetitor', partner:'Partner', prospek:'Prospek', customer:'Customer' };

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

    var quickLinks = '';
    var linkItems = [
      { url: formatLink(c.website),                 icon: 'globe',          title: 'Website' },
      { url: formatLink(c.google_maps_url),         icon: 'map-pin',        title: 'Google Maps' },
      { url: formatLink(c.whatsapp, 'whatsapp'),    icon: 'message-circle', title: 'WhatsApp' },
      { url: formatLink(c.instagram),               icon: 'camera',         title: 'Instagram' },
      { url: formatLink(c.facebook),                icon: 'facebook',       title: 'Facebook' },
      { url: formatLink(c.tiktok),                  icon: 'music',          title: 'TikTok' },
      { url: formatLink(c.linkedin),                icon: 'linkedin',       title: 'LinkedIn' },
      { url: formatLink(c.youtube),                 icon: 'video',          title: 'YouTube' },
      { url: formatLink(c.shopee),                  icon: 'shopping-bag',   title: 'Shopee' },
      { url: formatLink(c.tokopedia),               icon: 'shopping-cart',  title: 'Tokopedia' },
      { url: formatLink(c.other_links || c.other_marketplace), icon: 'link', title: 'Link Lain' }
    ];

    linkItems.forEach(function(lk) {
      if (lk.url) {
        quickLinks += '<a href="' + esc(lk.url) + '" target="_blank" rel="noopener noreferrer" class="btn-icon" title="' + lk.title + '"><i data-feather="' + lk.icon + '"></i></a>';
      }
    });

    html += '<div class="cl-card">' +
      '<div class="cl-card-header">' +
        (c.photo_url
          ? '<div class="cl-card-avatar"><img src="'+c.photo_url+'"></div>'
          : '<div class="cl-card-avatar">'+initials+'</div>') +
        '<div class="cl-card-header-info">' +
          '<p class="cl-card-name">'+esc(c.name)+'</p>' +
          '<p class="cl-card-biz">'+esc(c.business_category||'Usaha General')+'</p>' +
        '</div>' +
        '<span class="cl-card-type-pill">'+esc(typeLabels[c.type_category]||c.type_category)+'</span>' +
      '</div>' +
      '<div class="cl-card-body">' +
        '<div class="cl-card-info-row">' +
          '<div class="cl-card-info-icon"><i data-feather="map-pin"></i></div>' +
          '<div class="cl-card-info-text"><div class="label">Kota</div><div class="val">'+esc(c.city||'-')+'</div></div>' +
        '</div>' +
        '<div class="cl-card-info-row">' +
          '<div class="cl-card-info-icon"><i data-feather="clock"></i></div>' +
          '<div class="cl-card-info-text"><div class="label">Jam Operasional</div><div class="val">'+esc(c.operating_hours||'-')+'</div></div>' +
        '</div>' +
        (rating > 0 ?
        '<div class="cl-card-info-row">' +
          '<div class="cl-card-info-icon"><i data-feather="star"></i></div>' +
          '<div class="cl-card-info-text"><div class="label">Rating Google</div>' +
            '<div class="cl-card-rating"><span class="stars">'+stars+'</span><span class="val">'+rating+'</span><span class="cnt">('+c.google_reviews_count+' ulasan)</span></div>' +
          '</div>' +
        '</div>' : '') +
      '</div>' +
      '<div class="cl-card-footer">' +
        '<span class="cl-card-status '+(c.status||'Active')+'">'+esc(c.status||'Active')+'</span>' +
        '<div class="cl-card-actions">' +
          quickLinks +
          '<div class="btn-icon" onclick="clEditItem('+c.competitor_id+')" title="Edit"><i data-feather="edit-2"></i></div>' +
          '<div class="btn-icon" onclick="clDeleteItem('+c.competitor_id+',\''+esc(c.name)+'\')" title="Hapus" style="color:#ef4444;"><i data-feather="trash-2"></i></div>' +
        '</div>' +
      '</div>' +
    '</div>';
  });
  $('#cl_grid_container').html(html);
}

function renderTable(items) {
  var typeColors = { kompetitor:'#dc2626', partner:'#2563eb', prospek:'#d97706', customer:'#059669' };
  var html = '';
  var offset = (currentPage - 1) * perPage;
  items.forEach(function(c, i) {
    var rating = parseFloat(c.google_rating||0).toFixed(1);

    function formatLink(raw, type) {
      if (!raw) return null;
      var str = String(raw).trim();
      if (!str) return null;
      if (type === 'whatsapp') {
        var clean = str.replace(/[^0-9]/g, '');
        if (clean.startsWith('08')) clean = '628' + clean.substring(2);
        return 'https://wa.me/' + clean;
      }
      if (!/^https?:\/\//i.test(str)) return 'https://' + str;
      return str;
    }

    var tableLinks = '';
    var linkItems = [
      { url: formatLink(c.website),                 icon: 'globe',          title: 'Website' },
      { url: formatLink(c.google_maps_url),         icon: 'map-pin',        title: 'Google Maps' },
      { url: formatLink(c.whatsapp, 'whatsapp'),    icon: 'message-circle', title: 'WhatsApp' },
      { url: formatLink(c.instagram),               icon: 'camera',         title: 'Instagram' },
      { url: formatLink(c.facebook),                icon: 'facebook',       title: 'Facebook' },
      { url: formatLink(c.tiktok),                  icon: 'music',          title: 'TikTok' },
      { url: formatLink(c.linkedin),                icon: 'linkedin',       title: 'LinkedIn' },
      { url: formatLink(c.youtube),                 icon: 'video',          title: 'YouTube' },
      { url: formatLink(c.other_links || c.other_marketplace), icon: 'link', title: 'Link Lain' }
    ];
    linkItems.forEach(function(lk) {
      if (lk.url) {
        tableLinks += '<a href="' + esc(lk.url) + '" target="_blank" rel="noopener noreferrer" class="btn-icon" title="' + lk.title + '" style="width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;margin:0 1px;"><i data-feather="' + lk.icon + '" style="width:13px;height:13px;"></i></a>';
      }
    });

    html += '<tr>' +
      '<td class="text-muted">'+(offset+i+1)+'</td>' +
      '<td>' +
        '<div class="font-weight-bold" style="color:#1f2937;">'+esc(c.name)+'</div>' +
        '<small class="text-muted">'+esc(c.business_category||'-')+'</small>' +
      '</td>' +
      '<td><span style="background:'+typeColors[c.type_category]+'20;color:'+typeColors[c.type_category]+';font-size:10px;font-weight:700;padding:3px 8px;border-radius:20px;">'+esc(c.type_category)+'</span></td>' +
      '<td>'+esc(c.city||'-')+'</td>' +
      '<td>'+(rating>0?'<span style="color:#f59e0b;font-weight:700;">★ '+rating+'</span>':'-')+'</td>' +
      '<td><span class="cl-card-status '+(c.status||'Active')+'" style="font-size:10px;">'+esc(c.status||'Active')+'</span></td>' +
      '<td><div style="display:flex;flex-wrap:wrap;gap:2px;">'+(tableLinks || '<span class="text-muted" style="font-size:11px;">-</span>')+'</div></td>' +
      '<td>'+esc(c.pic_name||'-')+'</td>' +
      '<td class="text-center">' +
        '<div style="display:flex;gap:4px;justify-content:center;">' +
          '<div class="btn-icon" onclick="clEditItem('+c.competitor_id+')" title="Edit"><i data-feather="edit-2"></i></div>' +
          '<div class="btn-icon" onclick="clDeleteItem('+c.competitor_id+',\''+esc(c.name)+'\')" title="Hapus" style="color:#ef4444;"><i data-feather="trash-2"></i></div>' +
        '</div>' +
      '</td>' +
    '</tr>';
  });
  $('#cl_table_body').html(html);
}

function renderPagination(total) {
  var pages = Math.ceil(total / perPage);
  if (pages <= 1) { $('#cl_pagination').html(''); return; }

  var html = '';
  html += '<div class="cl-page-btn'+(currentPage===1?' disabled':'')+'" onclick="goPage('+(currentPage-1)+')"><i data-feather="chevron-left" style="width:14px;height:14px;"></i></div>';
  for (var i=1;i<=pages;i++) {
    if (pages > 7 && (i > 2 && i < currentPage-1)) { if (i===3) html+='<div class="cl-page-btn disabled">…</div>'; continue; }
    if (pages > 7 && (i > currentPage+1 && i < pages-1)) { if (i===currentPage+2) html+='<div class="cl-page-btn disabled">…</div>'; continue; }
    html += '<div class="cl-page-btn'+(i===currentPage?' active':'')+'" onclick="goPage('+i+')">'+i+'</div>';
  }
  html += '<div class="cl-page-btn'+(currentPage===pages?' disabled':'')+'" onclick="goPage('+(currentPage+1)+')"><i data-feather="chevron-right" style="width:14px;height:14px;"></i></div>';
  $('#cl_pagination').html(html).show();
}

function goPage(p) {
  var pages = Math.ceil(filteredData.length / perPage);
  if (p < 1 || p > pages) return;
  currentPage = p;
  renderPage();
  window.scrollTo({top:0, behavior:'smooth'});
}

function setView(v) {
  currentView = v;
  $('#btn_grid_view').toggleClass('active', v==='grid');
  $('#btn_list_view_btn').toggleClass('active', v==='list');
  renderPage();
}

function clFilterType(type) { $('#cl_type').val(type).trigger('change'); }

function clEditItem(id) {
  $.ajax({
    url: main_url + 'competitor-map/read/' + id, type: 'GET', dataType: 'json',
    success: function(res) {
      if (!res.success) return;
      var c = res.competitor;
      $('#comp_modal_title').text('Edit Data Lokasi Intelijen');
      $('#comp_id').val(c.competitor_id);
      $('#comp_name').val(c.name);
      $('#comp_type_category').val(c.type_category);
      $('#comp_business_category').val(c.business_category);
      $('#comp_address').val(c.address);
      $('#comp_city').val(c.city);
      $('#comp_latitude').val(c.latitude);
      $('#comp_longitude').val(c.longitude);
      $('#comp_google_rating').val(c.google_rating);
      $('#comp_google_reviews_count').val(c.google_reviews_count);
      $('#comp_operating_hours').val(c.operating_hours);
      $('#comp_photo_url').val(c.photo_url);
      $('#comp_description').val(c.description);
      $('#comp_status').val(c.status);
      $('#comp_pic_user_id').val(c.pic_user_id);
      $('#comp_website').val(c.website);
      $('#comp_google_maps_url').val(c.google_maps_url);
      $('#comp_whatsapp').val(c.whatsapp);
      $('#comp_instagram').val(c.instagram);
      $('#comp_facebook').val(c.facebook);
      $('#comp_tiktok').val(c.tiktok);
      $('#comp_linkedin').val(c.linkedin);
      $('#comp_youtube').val(c.youtube);
      $('#comp_shopee').val(c.shopee);
      $('#comp_tokopedia').val(c.tokopedia);
      $('#comp_other_marketplace').val(c.other_marketplace);
      $('#comp_other_links').val(c.other_links);
      $('#clEditModal').modal('show');
    }
  });
}

function clDeleteItem(id, name) {
  if (!confirm('Hapus data "' + name + '"?')) return;
  var postData = {};
  postData['<?= csrf_token() ?>'] = $("#cl_csrf_field").val() || $("meta[name='csrf-token']").attr('content') || '';

  $.ajax({
    url: main_url + 'competitor-map/delete/' + id,
    type: 'POST',
    dataType: 'json',
    data: postData,
    success: function(res) {
      if (res && res.csrf_hash) $('#cl_csrf_field').val(res.csrf_hash);
      if (res && res.error) { toastr.error(res.error); }
      else { toastr.success(res.result || 'Data berhasil dihapus.'); loadData(); }
    },
    error: function(xhr) {
      toastr.error('Gagal menghapus data (Error ' + xhr.status + '). Coba refresh halaman.');
    }
  });
}

function esc(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function debounce(fn, delay) {
  var t; return function() { clearTimeout(t); t = setTimeout(fn, delay); };
}
</script>
