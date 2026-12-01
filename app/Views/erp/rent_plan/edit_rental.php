<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\ConstantsModel;

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$xin_system = erp_company_settings();
$UsersModel = new UsersModel();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// Dari controller: $rental, $rental_items, $customers, $laptops, $price_ranges,
// $jaminan_pribadi, $jaminan_perusahaan, $selected_jaminan, $lama_sewa
?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/rentals-list') ?>" class="mb-3 nav-link">
        <span class="sw-icon feather icon-layers"></span> List Rental
      </a>
    </li>
    <li class="nav-item active">
      <a href="#" class="mb-3 nav-link">
        <span class="sw-icon fas fa-edit"></span> Edit Rental
        <div class="text-muted small">#<?= esc($rental['invoice_number']) ?></div>
      </a>
    </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= session()->getFlashdata('success') ?>
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
  </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= session()->getFlashdata('error') ?>
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
  </div>
<?php endif; ?>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header">
        <h5><i class="fas fa-edit mr-2"></i>Edit Rental — <?= esc($rental['invoice_number']) ?></h5>
      </div>
      <div class="card-body">

        <?= form_open_multipart('erp/rentals/update/' . $rental['rental_id'], ['id' => 'edit-rental-form', 'autocomplete' => 'off']) ?>

        <!-- ===== BARIS 1: No Order, Customer, WA ===== -->
        <div class="row mb-3">
          <div class="col-md-4">
            <div class="form-group">
              <label>Nomor Order <span class="text-danger">*</span></label>
              <input type="text" name="order_number" class="form-control"
                value="<?= esc($rental['invoice_number']) ?>" readonly>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Pelanggan</label>
              <select name="customer" class="form-control">
                <option value="">-- Tanpa Akun --</option>
                <?php foreach ($customers as $c): ?>
                  <option value="<?= $c['user_id'] ?>"
                    <?= ($rental['renter_id'] == $c['user_id']) ? 'selected' : '' ?>>
                    <?= esc($c['first_name'] . ' ' . $c['last_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Nomor WhatsApp <span class="text-danger">*</span></label>
              <input type="tel" name="whatsapp" class="form-control"
                value="<?= esc($rental['whatsapp']) ?>" required>
            </div>
          </div>
        </div>

        <!-- ===== BARIS 2: Tanggal, Lama Sewa, Tipe ===== -->
        <div class="row mb-3">
          <div class="col-md-3">
            <div class="form-group">
              <label>Tanggal Sewa <span class="text-danger">*</span></label>
              <input type="date" name="invoice_date" class="form-control"
                value="<?= esc($rental['invoice_date']) ?>" required>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Lama Sewa (Hari) <span class="text-danger">*</span></label>
              <input type="number" name="lama_sewa" id="lama-sewa" class="form-control"
                value="<?= esc($lama_sewa) ?>" min="1" required>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Harga Sewa/Hari (Rp) <span class="text-danger">*</span></label>
              <div class="input-group">
                <div class="input-group-prepend"><span class="input-group-text bg-light">Rp</span></div>
                <input type="text" id="harga-harian-display" class="form-control bg-light font-weight-bold"
                       readonly value="Rp <?= number_format((int)($rental['harga_harian'] ?? 0), 0, ',', '.') ?>">
                <input type="hidden" name="harga_harian" id="harga-harian" value="<?= (int)($rental['harga_harian'] ?? 0) ?>">
              </div>
              <small id="harga-info" class="text-muted d-block mt-1">
                <?php if (!empty($rental['harga_harian'])): ?>
                  <i class="fas fa-check-circle text-success"></i>
                  Rp <?= number_format((int)$rental['harga_harian'], 0, ',', '.') ?>/hari × <?= $lama_sewa ?> hari
                <?php else: ?>
                  Isi lama sewa untuk auto-hitung
                <?php endif; ?>
              </small>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Tipe Penyewa <span class="text-danger">*</span></label>
              <select id="tipe_penyewa" name="jenis_sewa" class="form-control" required>
                <option value="pribadi"    <?= ($rental['jenis_sewa'] === 'pribadi')    ? 'selected' : '' ?>>Pribadi</option>
                <option value="perusahaan" <?= ($rental['jenis_sewa'] === 'perusahaan') ? 'selected' : '' ?>>Perusahaan</option>
              </select>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Tanggal Kirim</label>
              <input type="date" name="tanggal_kirim" class="form-control"
                value="<?= esc($rental['tanggal_kirim'] ?? '') ?>">
            </div>
          </div>
        </div>

        <!-- ===== BARIS 3: Status ===== -->
        <div class="row mb-3">
          <div class="col-md-3">
            <div class="form-group">
              <label>Status Rental</label>
              <select name="status" class="form-control">
                <?php foreach (['new' => 'New', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'problem' => 'Problem'] as $val => $label): ?>
                  <option value="<?= $val ?>" <?= ($rental['status'] === $val) ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Status Approve</label>
              <select name="status_approve" class="form-control">
                <option value="pending"   <?= (($rental['status_approve'] ?? '') === 'pending')   ? 'selected' : '' ?>>Pending</option>
                <option value="disetujui" <?= (($rental['status_approve'] ?? '') === 'disetujui') ? 'selected' : '' ?>>Disetujui</option>
              </select>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Status Pembayaran</label>
              <select name="status_pembayaran" class="form-control">
                <option value="belum" <?= (($rental['status_pembayaran'] ?? '') === 'belum') ? 'selected' : '' ?>>Belum Bayar</option>
                <option value="sudah" <?= (($rental['status_pembayaran'] ?? '') === 'sudah') ? 'selected' : '' ?>>Sudah Bayar</option>
              </select>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Status Denda</label>
              <select name="status_denda" class="form-control">
                <option value="no"  <?= (($rental['status_denda'] ?? '') === 'no')  ? 'selected' : '' ?>>Tidak Ada Denda</option>
                <option value="yes" <?= (($rental['status_denda'] ?? '') === 'yes') ? 'selected' : '' ?>>Ada Denda</option>
              </select>
            </div>
          </div>
        </div>

        <!-- ===== FORM PRIBADI ===== -->
        <div id="form_sewa_pribadi">
          <h6 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-user mr-1"></i> Data Pribadi</h6>
          <div class="row mb-3">
            <div class="col-md-4">
              <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_pribadi" class="form-control" style="text-transform: uppercase;"
                  value="<?= esc($rental['nama_pribadi'] ?? '') ?>">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label>NIK</label>
                <input type="text" name="nik_pribadi" class="form-control" maxlength="16"
                  value="<?= esc($rental['nik_pribadi'] ?? '') ?>">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label>Upload KTP Baru <small class="text-muted">(kosongkan jika tidak ganti)</small></label>
                <div class="custom-file">
                  <input type="file" name="file_ktp_pribadi" class="custom-file-input" id="fileKTPPribadi" accept="image/*,.pdf">
                  <label class="custom-file-label" for="fileKTPPribadi">
                    <?= !empty($rental['file_ktp']) ? '✓ ' . esc($rental['file_ktp']) : 'Pilih file...' ?>
                  </label>
                </div>
              </div>
            </div>
          </div>
          <!-- Jaminan Pribadi -->
          <div class="form-group mb-3">
            <select name="jaminan_pribadi[]" id="jaminan_pribadi" class="form-control select2-jaminan" multiple>
              <?php foreach ($jaminan_pribadi as $j): ?>
                <option value="<?= $j['constants_id'] ?>"
                  <?= in_array($j['constants_id'], $selected_jaminan) ? 'selected' : '' ?>>
                  <?= esc($j['category_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div id="jaminan-files-container-pribadi" class="mt-3 row mx-0"></div>
          </div>
        </div>

        <!-- ===== FORM PERUSAHAAN ===== -->
        <div id="form_sewa_perusahaan" style="display:none;">
          <h6 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-building mr-1"></i> Data Perusahaan</h6>
          <div class="row mb-3">
            <div class="col-md-3">
              <div class="form-group">
                <label>Nama Perusahaan</label>
                <input type="text" name="nama_perusahaan" class="form-control"
                  value="<?= esc($rental['nama_perusahaan'] ?? '') ?>">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label>Nama Penanggung Jawab</label>
                <input type="text" name="nama_penanggung_jawab" class="form-control"
                  value="<?= esc($rental['nama_penanggung_jawab'] ?? '') ?>">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label>Jabatan Penanggung Jawab</label>
                <input type="text" name="jabatan" class="form-control" maxlength="100"
                  placeholder="Contoh: Direktur / IT Manager"
                  value="<?= esc($rental['jabatan'] ?? '') ?>">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label>NPWP</label>
                <input type="text" name="npwp" class="form-control"
                  value="<?= esc($rental['npwp'] ?? '') ?>">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label>Upload KTP Baru <small class="text-muted">(opsional)</small></label>
                <div class="custom-file">
                  <input type="file" name="file_ktp_perusahaan" class="custom-file-input" id="fileKTPPerusahaan" accept="image/*,.pdf">
                  <label class="custom-file-label" for="fileKTPPerusahaan">
                    <?= !empty($rental['file_ktp']) ? '✓ ' . esc($rental['file_ktp']) : 'Pilih file...' ?>
                  </label>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label>Upload NPWP Baru <small class="text-muted">(opsional)</small></label>
                <div class="custom-file">
                  <input type="file" name="file_npwp" class="custom-file-input" id="fileNPWP" accept="image/*,.pdf">
                  <label class="custom-file-label" for="fileNPWP">
                    <?= !empty($rental['file_npwp']) ? '✓ ' . esc($rental['file_npwp']) : 'Pilih file...' ?>
                  </label>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label>Upload PO Baru <small class="text-muted">(opsional)</small></label>
                <div class="custom-file">
                  <input type="file" name="file_po" class="custom-file-input" id="filePO" accept="image/*,.pdf">
                  <label class="custom-file-label" for="filePO">
                    <?= !empty($rental['file_po']) ? '✓ ' . esc($rental['file_po']) : 'Pilih file...' ?>
                  </label>
                </div>
              </div>
            </div>
          </div>
          <!-- Jaminan Perusahaan -->
          <div class="form-group mb-3">
            <label>Jaminan (Perusahaan)</label>
            <select name="jaminan_perusahaan[]" id="jaminan_perusahaan" class="form-control select2-jaminan" multiple>
              <?php foreach ($jaminan_perusahaan as $j): ?>
                <option value="<?= $j['constants_id'] ?>"
                  <?= in_array($j['constants_id'], $selected_jaminan) ? 'selected' : '' ?>>
                  <?= esc($j['category_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div id="jaminan-files-container-perusahaan" class="mt-3 row mx-0"></div>
          </div>
        </div>

        <!-- ===== ALAMAT KTP ===== -->
        <h6 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-map-marker-alt mr-1"></i> Alamat KTP</h6>
        <div class="row mb-3">
          <div class="col-md-3">
            <div class="form-group">
              <label>Provinsi</label>
              <select name="province_ktp" id="province_ktp" class="form-control">
                <option value="">Pilih Provinsi</option>
              </select>
              <input type="hidden" name="province_ktp_name" id="province_ktp_name" value="<?= esc($rental['provinsi_ktp'] ?? '') ?>">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Kabupaten</label>
              <select name="regency_ktp" id="regency_ktp" class="form-control">
                <option value="">Pilih Kabupaten</option>
              </select>
              <input type="hidden" name="regency_ktp_name" id="regency_ktp_name" value="<?= esc($rental['kabupaten_ktp'] ?? '') ?>">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Kecamatan</label>
              <select name="district_ktp" id="district_ktp" class="form-control">
                <option value="">Pilih Kecamatan</option>
              </select>
              <input type="hidden" name="district_ktp_name" id="district_ktp_name" value="<?= esc($rental['kecamatan_ktp'] ?? '') ?>">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Desa</label>
              <select name="village_ktp" id="village_ktp" class="form-control">
                <option value="">Pilih Desa</option>
              </select>
              <input type="hidden" name="village_ktp_name" id="village_ktp_name" value="<?= esc($rental['desa_ktp'] ?? '') ?>">
            </div>
          </div>
        </div>

        <!-- ===== ALAMAT DOMISILI ===== -->
        <h6 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-home mr-1"></i> Alamat Domisili Saat Ini</h6>
        <div class="row mb-3">
          <div class="col-md-3">
            <div class="form-group">
              <label>Provinsi</label>
              <select name="province_current" id="province_current" class="form-control">
                <option value="">Pilih Provinsi</option>
              </select>
              <input type="hidden" name="province_current_name" id="province_current_name" value="<?= esc($rental['provinsi_current'] ?? '') ?>">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Kabupaten</label>
              <select name="regency_current" id="regency_current" class="form-control">
                <option value="">Pilih Kabupaten</option>
              </select>
              <input type="hidden" name="regency_current_name" id="regency_current_name" value="<?= esc($rental['kabupaten_current'] ?? '') ?>">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Kecamatan</label>
              <select name="district_current" id="district_current" class="form-control">
                <option value="">Pilih Kecamatan</option>
              </select>
              <input type="hidden" name="district_current_name" id="district_current_name" value="<?= esc($rental['kecamatan_current'] ?? '') ?>">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Desa</label>
              <select name="village_current" id="village_current" class="form-control">
                <option value="">Pilih Desa</option>
              </select>
              <input type="hidden" name="village_current_name" id="village_current_name" value="<?= esc($rental['desa_current'] ?? '') ?>">
            </div>
          </div>
        </div>

        <!-- ===== INFO TAMBAHAN ===== -->
        <h6 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-info-circle mr-1"></i> Info Tambahan</h6>
        <div class="row mb-3">
          <div class="col-md-4">
            <div class="form-group">
              <label>Keperluan</label>
              <input type="text" name="keperluan" class="form-control"
                value="<?= esc($rental['keperluan'] ?? '') ?>">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Tau Dari (Sumber Info)</label>
              <input type="text" name="tau_dari" class="form-control"
                placeholder="Google, Instagram, Teman, Maps..."
                value="<?= esc($rental['tau_dari'] ?? '') ?>">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Domisili / Alamat Lengkap</label>
              <input type="text" name="domisili" class="form-control"
                value="<?= esc($rental['domisili'] ?? '') ?>">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Lokasi (Koordinat/Link Maps)</label>
              <input type="text" name="lokasi" class="form-control"
                value="<?= esc($rental['lokasi'] ?? '') ?>">
            </div>
          </div>
          <div class="col-md-2">
            <div class="form-group">
              <label>Rak Jaminan</label>
              <input type="number" name="rak" class="form-control"
                value="<?= esc($rental['rak'] ?? 0) ?>">
            </div>
          </div>
          <div class="col-md-2">
            <div class="form-group">
              <label>Kurir</label>
              <select name="kurir_id" class="form-control">
                <?php 
                // Kurir TIDAK boleh terpilih otomatis: kosong bila belum ada kurir atau penyewa ambil sendiri di toko / datang
                $tipe_kirim_str = (string)($rental['tipe_pengiriman'] ?? '');
                $is_pickup_kurir = (stripos($tipe_kirim_str, 'ambil') !== false || stripos($tipe_kirim_str, 'toko') !== false || stripos($tipe_kirim_str, 'datang') !== false);
                $selected_kurir = (!$is_pickup_kurir && !empty($rental['kurir_id'])) ? (string)$rental['kurir_id'] : '';
                ?>
                <option value="" <?= $selected_kurir === '' ? 'selected' : '' ?>>-- Pilih Kurir --</option>
                <?php foreach ($couriers_list ?? [] as $kurir): ?>
                  <option value="<?= $kurir['user_id'] ?>" <?= ($selected_kurir !== '' && $selected_kurir === (string)$kurir['user_id']) ? 'selected' : '' ?>>
                    <?= esc($kurir['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-2">
            <div class="form-group">
              <label>Selisih</label>
              <input type="text" name="selisih" class="form-control"
                value="<?= esc($rental['selisih'] ?? '') ?>">
            </div>
          </div>
        </div>

        <!-- ===== ITEM LAPTOP ===== -->

        <!-- ===== ITEM LAPTOP ===== -->
        <h6 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-laptop mr-1"></i> Item Laptop</h6>
        <div class="table-responsive mb-3">
          <table class="table table-bordered" id="item_table">
            <thead class="thead-light">
              <tr>
                <th width="45%">Laptop</th>
                <th width="15%">Qty</th>
                <th width="30%">Harga Total (Estimasi)</th>
                <th width="10%">Aksi</th>
              </tr>
            </thead>
            <tbody id="item_table_body">
              <?php if (!empty($rental_items)): ?>
                <?php foreach ($rental_items as $idx => $item): ?>
                  <tr>
                    <td>
                      <select name="kode_laptop_arr[]" class="form-control item-select" required>
                        <option value="">-- Pilih Laptop --</option>
                        <?php foreach ($laptops as $laptop): ?>
                          <option value="<?= esc($laptop['kode_laptop'] ?? $laptop['id']) ?>"
                            <?= (($item['product_id'] ?? '') == ($laptop['kode_laptop'] ?? $laptop['id'])) ? 'selected' : '' ?>>
                            <?= esc($laptop['nama_laptop']) ?>
                            (<?= esc($laptop['procesor'] ?? '-') ?> | <?= esc($laptop['ram'] ?? '-') ?> | <?= esc($laptop['hardisk'] ?? '-') ?>)
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </td>
                    <td>
                      <input type="number" name="qty_arr[]" class="form-control qty-input"
                        min="1" value="<?= esc($item['quantity'] ?? 1) ?>" required>
                    </td>
                    <td>
                      <input type="text" class="form-control unit-price-display" readonly
                        value="IDR <?= number_format($item['unit_price'] ?? 0, 0, ',', '.') ?>">
                      <input type="hidden" name="unit_price_arr[]" class="unit-price-hidden"
                        value="<?= esc($item['unit_price'] ?? 0) ?>">
                    </td>
                    <td>
                      <?php if ($idx === 0): ?>
                        <button type="button" class="btn btn-secondary btn-sm" disabled><i class="fa fa-times"></i></button>
                      <?php else: ?>
                        <button type="button" class="btn btn-danger btn-sm"
                          onclick="this.closest('tr').remove(); calculateAllRows();">
                          <i class="fa fa-times"></i>
                        </button>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <!-- Baris kosong default jika belum ada items -->
                <tr>
                  <td>
                    <select name="kode_laptop_arr[]" class="form-control item-select" required>
                      <option value="">-- Pilih Laptop --</option>
                      <?php foreach ($laptops as $laptop): ?>
                        <option value="<?= esc($laptop['kode_laptop'] ?? $laptop['id']) ?>"
                          <?= (($rental['laptop_id'] ?? '') == ($laptop['kode_laptop'] ?? $laptop['id'])) ? 'selected' : '' ?>>
                          <?= esc($laptop['nama_laptop']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td><input type="number" name="qty_arr[]" class="form-control qty-input" min="1" value="<?= $rental['total_laptop'] ?? 1 ?>" required></td>
                  <td>
                    <input type="text" class="form-control unit-price-display" readonly placeholder="IDR 0">
                    <input type="hidden" name="unit_price_arr[]" class="unit-price-hidden" value="0">
                  </td>
                  <td><button type="button" class="btn btn-secondary btn-sm" disabled><i class="fa fa-times"></i></button></td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div id="add_item_container">
          <button type="button" id="add_item" class="btn btn-outline-primary btn-sm mb-4">
            <i class="fa fa-plus"></i> Tambah Item
          </button>
        </div>

        <!-- ===== AKSESORIS TAMBAHAN ===== -->
        <?php if (!empty($accessories)): ?>
        <h6 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-plug mr-1"></i> Aksesoris Tambahan <small class="text-muted font-weight-normal">(Opsional)</small></h6>
        <div class="form-group mb-4">
          <select name="accessories_select[]" id="accessories_select" class="form-control" multiple>
            <?php foreach ($accessories as $acc): ?>
              <option
                value="<?= esc($acc['id']) ?>"
                data-nama="<?= esc($acc['nama']) ?>"
                data-harga="<?= (int)($acc['harga_sewa'] ?? 0) ?>"
                <?= in_array((string)($acc['id']), $selected_accessories ?? []) ? 'selected' : '' ?>>
                <?= esc($acc['nama']) ?> &mdash; Rp <?= number_format((int)($acc['harga_sewa'] ?? 0), 0, ',', '.') ?>/hari
              </option>
            <?php endforeach; ?>
          </select>
          <input type="hidden" name="accessories_json" id="accessories_json" value="<?= esc($rental['accessories'] ?? '[]') ?>">
          <small class="text-muted"><i class="fas fa-info-circle"></i> Harga aksesoris dihitung per hari &times; lama sewa</small>
        </div>
        <?php endif; ?>

        <!-- ===== CATATAN ===== -->
        <div class="form-group mb-4">
          <label>Catatan / Notes</label>
          <textarea name="notes" class="form-control" rows="3"><?= esc($rental['notes'] ?? '') ?></textarea>
        </div>

        <!-- ===== SUBMIT ===== -->
        <div class="card-footer text-right px-0">
          <a href="<?= site_url('erp/rentals-list') ?>" class="btn btn-secondary mr-2">
            <i class="fas fa-arrow-left mr-1"></i> Batal
          </a>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-save mr-1"></i> Simpan Perubahan
          </button>
        </div>

        <?= form_close() ?>
      </div>
    </div>
  </div>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
// ===== WILAYAH API =====
document.addEventListener('DOMContentLoaded', function() {

  // Nilai tersimpan dari DB
  const savedKtp = {
    prov: '<?= esc($rental['provinsi_ktp'] ?? '') ?>',
    kab:  '<?= esc($rental['kabupaten_ktp'] ?? '') ?>',
    kec:  '<?= esc($rental['kecamatan_ktp'] ?? '') ?>',
    desa: '<?= esc($rental['desa_ktp'] ?? '') ?>'
  };
  const savedCurr = {
    prov: '<?= esc($rental['provinsi_current'] ?? '') ?>',
    kab:  '<?= esc($rental['kabupaten_current'] ?? '') ?>',
    kec:  '<?= esc($rental['kecamatan_current'] ?? '') ?>',
    desa: '<?= esc($rental['desa_current'] ?? '') ?>'
  };

  // Isi dropdown wilayah dari nama tersimpan (text-only karena API pakai ID numerik)
  // Tampilkan nama tersimpan sebagai placeholder sampai user ganti
  function setWilayahPlaceholder(selectId, savedName, hiddenId) {
    const el = document.getElementById(selectId);
    if (savedName) {
      el.innerHTML = `<option value="" selected>${savedName} (tersimpan)</option><option value="">-- Ubah Wilayah --</option>`;
      document.getElementById(hiddenId).value = savedName;
    }
  }

  setWilayahPlaceholder('province_ktp',      savedKtp.prov,  'province_ktp_name');
  setWilayahPlaceholder('regency_ktp',       savedKtp.kab,   'regency_ktp_name');
  setWilayahPlaceholder('district_ktp',      savedKtp.kec,   'district_ktp_name');
  setWilayahPlaceholder('village_ktp',       savedKtp.desa,  'village_ktp_name');
  setWilayahPlaceholder('province_current',  savedCurr.prov, 'province_current_name');
  setWilayahPlaceholder('regency_current',   savedCurr.kab,  'regency_current_name');
  setWilayahPlaceholder('district_current',  savedCurr.kec,  'district_current_name');
  setWilayahPlaceholder('village_current',   savedCurr.desa, 'village_current_name');

  // Load provinsi untuk kedua form (jika user mau ganti)
  function loadProvinces(selectId, nameId) {
    fetch('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json')
      .then(r => r.json())
      .then(data => {
        const el = document.getElementById(selectId);
        const saved = el.options[0]?.text.replace(' (tersimpan)', '') || '';
        el.innerHTML = `<option value="">${saved ? saved + ' (tersimpan)' : 'Pilih Provinsi'}</option>`;
        data.forEach(item => {
          el.innerHTML += `<option value="${item.id}">${item.name}</option>`;
        });
        el.addEventListener('change', function() {
          document.getElementById(nameId).value = this.options[this.selectedIndex].text;
          // cascade ke kabupaten
          const suffix = selectId.includes('ktp') ? '_ktp' : '_current';
          loadRegencies(this.value, 'regency' + suffix, 'regency' + suffix + '_name', 'district' + suffix, 'village' + suffix);
        });
      });
  }

  function loadRegencies(provId, regId, regNameId, distId, villId) {
    if (!provId) return;
    fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/regencies/${provId}.json`)
      .then(r => r.json()).then(data => {
        const el = document.getElementById(regId);
        el.innerHTML = '<option value="">Pilih Kabupaten</option>';
        data.forEach(i => el.innerHTML += `<option value="${i.id}">${i.name}</option>`);
        el.addEventListener('change', function() {
          document.getElementById(regNameId).value = this.options[this.selectedIndex].text;
          loadDistricts(this.value, distId, distId + '_name', villId);
        });
      });
  }

  function loadDistricts(regId, distId, distNameId, villId) {
    if (!regId) return;
    fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/districts/${regId}.json`)
      .then(r => r.json()).then(data => {
        const el = document.getElementById(distId);
        el.innerHTML = '<option value="">Pilih Kecamatan</option>';
        data.forEach(i => el.innerHTML += `<option value="${i.id}">${i.name}</option>`);
        el.addEventListener('change', function() {
          document.getElementById(distNameId).value = this.options[this.selectedIndex].text;
          loadVillages(this.value, villId, villId + '_name');
        });
      });
  }

  function loadVillages(distId, villId, villNameId) {
    if (!distId) return;
    fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/villages/${distId}.json`)
      .then(r => r.json()).then(data => {
        const el = document.getElementById(villId);
        el.innerHTML = '<option value="">Pilih Desa</option>';
        data.forEach(i => el.innerHTML += `<option value="${i.id}">${i.name}</option>`);
        el.addEventListener('change', function() {
          document.getElementById(villNameId).value = this.options[this.selectedIndex].text;
        });
      });
  }

  loadProvinces('province_ktp', 'province_ktp_name');
  loadProvinces('province_current', 'province_current_name');

  // ===== TOGGLE FORM PRIBADI / PERUSAHAAN =====
  function toggleJenisSewa(jenis) {
    if (jenis === 'pribadi') {
      document.getElementById('form_sewa_pribadi').style.display = 'block';
      document.getElementById('form_sewa_perusahaan').style.display = 'none';
      document.getElementById('add_item_container').style.display = 'none';
    } else {
      document.getElementById('form_sewa_pribadi').style.display = 'none';
      document.getElementById('form_sewa_perusahaan').style.display = 'block';
      document.getElementById('add_item_container').style.display = 'block';
    }
  }

  const tipePenyewaEl = document.getElementById('tipe_penyewa');
  toggleJenisSewa(tipePenyewaEl.value);
  tipePenyewaEl.addEventListener('change', function() { toggleJenisSewa(this.value); });

  // ===== HITUNG HARGA ITEM =====
  function fetchUnitPrice(days, row, callback) {
    const itemSelect = row.querySelector('.item-select');
    const kode_laptop = itemSelect ? itemSelect.value : '';
    fetch(`<?= site_url('erp/rentals/getPriceByDuration') ?>?days=${days}&kode_laptop=${encodeURIComponent(kode_laptop)}`)
      .then(r => r.json())
      .then(d => callback(d.status === 'success' ? d.price_per_unit : 0))
      .catch(() => callback(0));
  }

  function calculateTotalPrice(row) {
    const lamaSewa = parseInt(document.getElementById('lama-sewa').value || '0');
    const qty      = parseInt(row.querySelector('.qty-input').value || '1');
    if (!lamaSewa || lamaSewa <= 0) {
      row.querySelector('.unit-price-display').value = 'IDR 0';
      row.querySelector('.unit-price-hidden').value  = 0;
      return;
    }
    fetchUnitPrice(lamaSewa, row, function(unitPrice) {
      const total = unitPrice * lamaSewa * qty;
      row.querySelector('.unit-price-display').value = 'IDR ' + total.toLocaleString('id-ID');
      row.querySelector('.unit-price-hidden').value  = total;
    });
  }

  window.calculateAllRows = function() {
    document.querySelectorAll('#item_table_body tr').forEach(row => calculateTotalPrice(row));
  };

  document.getElementById('lama-sewa').addEventListener('input', function() {
    var days = parseInt(this.value);
    if (!days || days <= 0) return;
    var firstSelect = document.querySelector('#item_table_body .item-select');
    var kode_laptop = firstSelect ? firstSelect.value : '';
    fetch('<?= site_url("erp/rentals/getPriceByDuration") ?>?days=' + days + '&kode_laptop=' + encodeURIComponent(kode_laptop))
      .then(r => r.json())
      .then(data => {
        var hargaHidden  = document.getElementById('harga-harian');
        var hargaDisplay = document.getElementById('harga-harian-display');
        var infoEl       = document.getElementById('harga-info');
        if (data.status === 'success') {
          var p = parseInt(data.price_per_unit);
          hargaHidden.value  = p;
          hargaDisplay.value = 'Rp ' + p.toLocaleString('id-ID');
          if (infoEl) infoEl.innerHTML = '<i class="fas fa-check-circle text-success"></i> Rp ' + p.toLocaleString('id-ID') + '/hari × ' + days + ' hari';
        } else {
          if (infoEl) infoEl.innerHTML = '<i class="fas fa-exclamation-circle text-warning"></i> Belum ada harga untuk ' + days + ' hari';
        }
      }).catch(() => {});
    calculateAllRows();
  });
  document.querySelectorAll('#item_table_body tr').forEach(row => {
    row.querySelector('.item-select')?.addEventListener('change', () => calculateTotalPrice(row));
    row.querySelector('.qty-input')?.addEventListener('input', () => calculateTotalPrice(row));
  });

  // ===== TAMBAH ROW ITEM =====
  document.getElementById('add_item').addEventListener('click', function() {
    const tbody  = document.getElementById('item_table_body');
    const newRow = document.createElement('tr');
    newRow.innerHTML = `
      <td>
        <select name="kode_laptop_arr[]" class="form-control item-select" required>
          <option value="">-- Pilih Laptop --</option>
          <?php foreach ($laptops as $laptop): ?>
            <option value="<?= esc($laptop['kode_laptop'] ?? $laptop['id']) ?>">
              <?= esc($laptop['nama_laptop']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </td>
      <td><input type="number" name="qty_arr[]" class="form-control qty-input" min="1" value="1" required></td>
      <td>
        <input type="text" class="form-control unit-price-display" readonly placeholder="IDR 0">
        <input type="hidden" name="unit_price_arr[]" class="unit-price-hidden" value="0">
      </td>
      <td>
        <button type="button" class="btn btn-danger btn-sm"
          onclick="this.closest('tr').remove(); calculateAllRows();">
          <i class="fa fa-times"></i>
        </button>
      </td>
    `;
    tbody.appendChild(newRow);
    newRow.querySelector('.item-select').addEventListener('change', () => calculateTotalPrice(newRow));
    newRow.querySelector('.qty-input').addEventListener('input', () => calculateTotalPrice(newRow));
    calculateTotalPrice(newRow);
  });

  // ===== SELECT2 ACCESSORIES =====
  if ($('#accessories_select').length) {
    $('#accessories_select').select2({
      placeholder: 'Pilih aksesoris (bisa pilih lebih dari 1)',
      width: '100%',
      allowClear: true
    });

    // Serialize pre-selected accessories on page load
    function updateAccessoriesJson() {
      var selected = [];
      $('#accessories_select option:selected').each(function() {
        selected.push({
          id:    $(this).val(),
          nama:  $(this).data('nama') || $(this).text().split(' —')[0].trim(),
          harga: parseInt($(this).data('harga') || 0)
        });
      });
      $('#accessories_json').val(JSON.stringify(selected));
    }

    // Initialize JSON on page load from pre-selected options
    updateAccessoriesJson();
    // Re-serialize on change
    $('#accessories_select').on('change', updateAccessoriesJson);
  }

  // ===== CUSTOM FILE LABEL =====
  document.querySelectorAll('.custom-file-input').forEach(input => {
    input.addEventListener('change', function() {
      this.nextElementSibling.innerText = this.files[0]?.name || 'Pilih file...';
    });
  });
});
</script>

<!-- Select2 Jaminan -->
<script>
$(document).ready(function() {
  $('.select2-jaminan').select2({
    placeholder: 'Pilih jaminan',
    width: '100%',
    minimumResultsForSearch: Infinity
  });

  function updateJaminanFiles() {
    const type = $('#tipe_penyewa').val();
    const isPribadi = type === 'pribadi';
    const $select = isPribadi ? $('#jaminan_pribadi') : $('#jaminan_perusahaan');
    const selected = $select.val() || [];
    const container = isPribadi ? $('#jaminan-files-container-pribadi') : $('#jaminan-files-container-perusahaan');
    const limit = isPribadi ? 4 : 2;

    // Find Deposit ID (dipakai untuk deteksi teks Deposit di bagian upload foto di bawah,
    // tapi TIDAK lagi dipaksa terpilih maupun dikunci - bebas ditambah/dihapus manual)
    let depositId = null;
    if (isPribadi) {
      $select.find('option').each(function() {
        if ($(this).text().toUpperCase().indexOf('DEPOSIT') !== -1) {
          depositId = $(this).val();
        }
      });
    }

    // Enforce selection limit
    if (selected.length >= limit) {
      $select.find('option:not(:selected)').prop('disabled', true);
    } else {
      $select.find('option').prop('disabled', false);
    }

    // Re-init Select2
    $select.select2({
      placeholder: 'Pilih jaminan',
      width: '100%',
      minimumResultsForSearch: Infinity
    });

    // Deposit tidak lagi dikunci - bebas dihapus/ditambah seperti jaminan lain
    $select.off('select2:unselecting');
    
    // Existing data from PHP for Edit mode
    const existingPhotos = [
      '<?= esc($rental['foto_jaminan1'] ?? '') ?>',
      '<?= esc($rental['foto_jaminan2'] ?? '') ?>',
      '<?= esc($rental['foto_jaminan3'] ?? '') ?>',
      '<?= esc($rental['foto_jaminan4'] ?? '') ?>'
    ];

    container.empty();
    const currentSelectedText = $select.find('option:selected').map(function() { return $(this).text().trim(); }).get();
    currentSelectedText.slice(0, limit).forEach((text, index) => {
      const jIndex = index + 1;
      const existing = existingPhotos[index];
      const hasExisting = existing && existing !== '';

      // [MODIFIED] Skip file upload for Deposit
      if (text.toUpperCase().indexOf('DEPOSIT') !== -1) {
          const skipHtml = `
            <div class="col-md-4 mb-3">
              <label style="font-size:11px;">Jaminan: <strong>${text}</strong></label>
              <div class="alert alert-info py-2 mb-0" style="font-size:11px;">
                <i class="fas fa-info-circle mr-1"></i> Tidak perlu upload file
                <input type="hidden" name="foto_jaminan${jIndex}_skipped" value="1">
              </div>
            </div>
          `;
          container.append(skipHtml);
          return;
      }
      
      let existingHtml = '';
      if (hasExisting) {
        let viewUrl = '';
        if (existing.indexOf('writable/') === 0 || existing.indexOf('uploads/') === 0) {
          viewUrl = '<?= base_url() ?>' + '/' + existing;
        } else {
          viewUrl = '<?= base_url('uploads/rentals/') ?>/' + existing;
        }
        existingHtml = `
          <div class="mb-1">
            <a href="${viewUrl}" target="_blank" class="btn btn-xs btn-outline-info py-0" style="font-size:10px;">
              <i class="fas fa-eye"></i> Lihat Lama
            </a>
          </div>
        `;
      }

      const inputHtml = `
        <div class="col-md-4 mb-3">
          <label style="font-size:11px;">Update: <strong>${text}</strong></label>
          ${existingHtml}
          <div class="custom-file">
            <input type="file" name="foto_jaminan${jIndex}" class="custom-file-input dyn-file" id="dyn_file_${isPribadi ? 'pri' : 'per'}_${jIndex}">
            <label class="custom-file-label" for="dyn_file_${isPribadi ? 'pri' : 'per'}_${jIndex}">${hasExisting ? '✓ Ganti file...' : 'Pilih file...'}</label>
          </div>
        </div>
      `;
      container.append(inputHtml);
    });

    // Re-bind file listener
    $('.dyn-file').off('change').on('change', function() {
      const fileName = this.files[0]?.name || 'Pilih file...';
      $(this).next('.custom-file-label').text(fileName);
    });
  }

  $('#jaminan_pribadi, #jaminan_perusahaan, #tipe_penyewa').on('change', updateJaminanFiles);
  
  // Initial run
  updateJaminanFiles();
});
</script>
