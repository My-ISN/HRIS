<div class="modal-header bg-primary text-white py-3">
  <h5 class="modal-title text-white font-weight-bold" id="competitorModalLabel">
    <i class="feather icon-map-pin mr-2"></i> <span id="comp_modal_title">Tambah Data Lokasi Intelijen</span>
  </h5>
  <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
    <span aria-hidden="true">&times;</span>
  </button>
</div>

<form id="competitor_form" autocomplete="off">
  <input type="hidden" name="competitor_id" id="comp_id" value="">
  <div class="modal-body text-sm" style="max-height: 75vh; overflow-y: auto;">
    
    <div class="alert alert-light-primary border-0 py-2 mb-3">
      <small><i class="feather icon-info mr-1"></i> Isikan data profil dan titik koordinat (Latitude & Longitude) agar lokasi muncul secara presisi pada Peta Interaktif.</small>
    </div>

    <!-- Informasi Utama -->
    <h6 class="font-weight-bold text-dark border-bottom pb-2 mb-3"><i class="feather icon-briefcase mr-1 text-primary"></i> Profil Perusahaan / Usaha</h6>
    
    <div class="row">
      <div class="col-md-6">
        <div class="form-group">
          <label class="font-weight-bold">Nama Perusahaan / Toko <span class="text-danger">*</span></label>
          <input type="text" class="form-control" name="name" id="comp_name" placeholder="Contoh: PT Media Cipta Event / IndoEvent" required>
        </div>
      </div>
      <div class="col-md-3">
        <div class="form-group">
          <label class="font-weight-bold">Tipe Kategori (Warna Marker) <span class="text-danger">*</span></label>
          <select class="form-control" name="type_category" id="comp_type_category" required>
            <option value="kompetitor" selected>🔴 Kompetitor</option>
            <option value="partner">🔵 Partner / Rekanan</option>
            <option value="prospek">🟡 Prospek Potential</option>
            <option value="customer">🟢 Customer Existing</option>
          </select>
        </div>
      </div>
      <div class="col-md-3">
        <div class="form-group">
          <label class="font-weight-bold">Kategori Usaha / Bidang</label>
          <input type="text" class="form-control" name="business_category" id="comp_business_category" placeholder="Contoh: Event Organizer (EO) / Vendor IT">
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-8">
        <div class="form-group">
          <label class="font-weight-bold">Alamat Lengkap</label>
          <input type="text" class="form-control" name="address" id="comp_address" placeholder="Jalan, Nomor, RT/RW, Kecamatan...">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label class="font-weight-bold">Kota / Kabupaten</label>
          <input type="text" class="form-control" name="city" id="comp_city" placeholder="Contoh: Jakarta Selatan, Surabaya">
        </div>
      </div>
    </div>

    <!-- Koordinat Lokasi Peta -->
    <h6 class="font-weight-bold text-dark border-bottom pb-2 my-3"><i class="feather icon-map-pin mr-1 text-primary"></i> Koordinat Lokasi GPS</h6>
    
    <div class="row">
      <div class="col-md-5">
        <div class="form-group">
          <label class="font-weight-bold">Latitude (Lintang)</label>
          <input type="number" step="any" class="form-control" name="latitude" id="comp_latitude" placeholder="Contoh: -6.2088">
        </div>
      </div>
      <div class="col-md-5">
        <div class="form-group">
          <label class="font-weight-bold">Longitude (Bujur)</label>
          <input type="number" step="any" class="form-control" name="longitude" id="comp_longitude" placeholder="Contoh: 106.8456">
        </div>
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <div class="form-group w-100">
          <button type="button" class="btn btn-outline-info btn-block font-weight-bold" id="btn_pick_current_loc">
            <i class="feather icon-crosshair"></i> Ambil GPS
          </button>
        </div>
      </div>
    </div>

    <!-- Google Review & Operasional -->
    <h6 class="font-weight-bold text-dark border-bottom pb-2 my-3"><i class="feather icon-star mr-1 text-primary"></i> Rating & Operasional</h6>
    
    <div class="row">
      <div class="col-md-3">
        <div class="form-group">
          <label class="font-weight-bold">Rating Google (1.0 - 5.0)</label>
          <input type="number" step="0.1" max="5.0" min="0" class="form-control" name="google_rating" id="comp_google_rating" placeholder="4.8">
        </div>
      </div>
      <div class="col-md-3">
        <div class="form-group">
          <label class="font-weight-bold">Jumlah Review Google</label>
          <input type="number" class="form-control" name="google_reviews_count" id="comp_google_reviews_count" placeholder="150">
        </div>
      </div>
      <div class="col-md-3">
        <div class="form-group">
          <label class="font-weight-bold">Jam Operasional</label>
          <input type="text" class="form-control" name="operating_hours" id="comp_operating_hours" placeholder="Sen-Jum: 08.00 - 17.00">
        </div>
      </div>
      <div class="col-md-3">
        <div class="form-group">
          <label class="font-weight-bold">Status Intel</label>
          <select class="form-control" name="status" id="comp_status">
            <option value="Active">Active Monitoring</option>
            <option value="Monitoring">Monitoring</option>
            <option value="Targeted">Targeted Lead</option>
            <option value="Archived">Archived</option>
          </select>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6">
        <div class="form-group">
          <label class="font-weight-bold">URL Foto Lokasi / Logo</label>
          <input type="url" class="form-control" name="photo_url" id="comp_photo_url" placeholder="https://domain.com/photo.jpg">
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label class="font-weight-bold">Penanggung Jawab (PIC Sales)</label>
          <select class="form-control" name="pic_user_id" id="comp_pic_user_id">
            <option value="">-- Pilih Staff PIC --</option>
            <?php foreach ($staff_members as $staff): ?>
              <option value="<?= $staff['user_id'] ?>"><?= esc($staff['first_name'] . ' ' . $staff['last_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>

    <div class="form-group">
      <label class="font-weight-bold">Deskripsi Singkat / Profil Ringkas</label>
      <textarea class="form-control" name="description" id="comp_description" rows="2" placeholder="Catatan profil ringkas usaha..."></textarea>
    </div>

    <!-- Social Media & Marketplace Links -->
    <h6 class="font-weight-bold text-dark border-bottom pb-2 my-3"><i class="feather icon-link mr-1 text-primary"></i> Link Website, Media Sosial & Marketplace</h6>
    
    <div class="row">
      <div class="col-md-4">
        <div class="form-group">
          <label class="text-xs font-weight-bold"><i class="feather icon-globe text-primary mr-1"></i> Website Resmi</label>
          <input type="url" class="form-control form-control-sm" name="website" id="comp_website" placeholder="https://website.com">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label class="text-xs font-weight-bold"><i class="feather icon-map text-danger mr-1"></i> Link Google Maps</label>
          <input type="url" class="form-control form-control-sm" name="google_maps_url" id="comp_google_maps_url" placeholder="https://maps.google.com/...">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label class="text-xs font-weight-bold"><i class="fab fa-whatsapp text-success mr-1"></i> Nomor WhatsApp</label>
          <input type="text" class="form-control form-control-sm" name="whatsapp" id="comp_whatsapp" placeholder="081234567890">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label class="text-xs font-weight-bold"><i class="fab fa-instagram text-danger mr-1"></i> Instagram URL / Username</label>
          <input type="text" class="form-control form-control-sm" name="instagram" id="comp_instagram" placeholder="https://instagram.com/akun">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label class="text-xs font-weight-bold"><i class="fab fa-facebook text-primary mr-1"></i> Facebook URL</label>
          <input type="text" class="form-control form-control-sm" name="facebook" id="comp_facebook" placeholder="https://facebook.com/halaman">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label class="text-xs font-weight-bold"><i class="fab fa-tiktok text-dark mr-1"></i> TikTok URL</label>
          <input type="text" class="form-control form-control-sm" name="tiktok" id="comp_tiktok" placeholder="https://tiktok.com/@akun">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label class="text-xs font-weight-bold"><i class="fab fa-linkedin text-info mr-1"></i> LinkedIn URL</label>
          <input type="text" class="form-control form-control-sm" name="linkedin" id="comp_linkedin" placeholder="https://linkedin.com/in/...">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label class="text-xs font-weight-bold"><i class="fab fa-youtube text-danger mr-1"></i> YouTube URL</label>
          <input type="text" class="form-control form-control-sm" name="youtube" id="comp_youtube" placeholder="https://youtube.com/@channel">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label class="text-xs font-weight-bold"><i class="fas fa-shopping-bag text-warning mr-1"></i> Toko Shopee</label>
          <input type="text" class="form-control form-control-sm" name="shopee" id="comp_shopee" placeholder="https://shopee.co.id/toko">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label class="text-xs font-weight-bold"><i class="fas fa-store text-success mr-1"></i> Tokopedia</label>
          <input type="text" class="form-control form-control-sm" name="tokopedia" id="comp_tokopedia" placeholder="https://tokopedia.com/toko">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label class="text-xs font-weight-bold"><i class="feather icon-link text-secondary mr-1"></i> Link Lainnya (URL)</label>
          <input type="text" class="form-control form-control-sm" name="other_links" id="comp_other_links" placeholder="https://linktr.ee/... atau website lain">
        </div>
      </div>
    </div>

  </div>
  <div class="modal-footer bg-light py-2">
    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
    <button type="submit" class="btn btn-primary font-weight-bold" id="btn_save_competitor">
      <i class="feather icon-save mr-1"></i> Simpan Data Lokasi
    </button>
  </div>
</form>
