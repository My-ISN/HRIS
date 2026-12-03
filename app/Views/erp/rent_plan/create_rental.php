<?php
$session = \Config\Services::session();
$xin_system = erp_company_settings();

// Map the variables from the controller so the HTML below understands them
$user_info = $user;
$products = $laptops;
$priceRanges = $price_ranges;
?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/rentals-list') ?>" class="mb-3 nav-link">
        <span class="sw-icon feather icon-layers"></span> <?= lang('Dashboard.left_projects') ?>
      </a>
    </li>
    <li class="nav-item active">
      <a href="<?= site_url('erp/create-rental') ?>" class="mb-3 nav-link">
        <span class="sw-icon fas fa-calendar-plus"></span> <?= lang('Inventory.xin_create_new_order') ?>
      </a>
    </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-body">

        <?php if (isset($rental)): ?>
          <?= form_open_multipart('erp/rentals/update/' . $rental['rental_id'], ['id' => 'rental-form', 'class' => 'form', 'autocomplete' => 'off']) ?>
        <?php else: ?>
          <?= form_open_multipart('erp/rentals/store', ['id' => 'rental-form', 'class' => 'form', 'autocomplete' => 'off']) ?>
        <?php endif; ?>

        <div class="row mb-4">
          <div class="col-md-4">
            <div class="form-group">
              <label>Nomor Order <span class="text-danger">*</span></label>
              <input type="text" name="order_number" class="form-control" value="<?= $order_number ?>" readonly>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Nama Pelanggan<span class="text-danger">*</span></label>
              <select name="customer" id="customer_id" class="form-control" required>
                <?php foreach ($customers as $c): ?>
                  <option value="<?= $c['user_id'] ?>"><?= $c['first_name'] . ' ' . $c['last_name'] ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Nomor WhatsApp <span class="text-danger">*</span></label>
              <input type="tel" id="whatsapp" name="whatsapp" class="form-control"
                value="<?php echo isset($user['contact_number']) ? htmlspecialchars($user['contact_number']) : '' ?>"
                required>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Nomor Keluarga (Darurat) <span class="text-danger">*</span></label>
              <input type="tel" id="emergency_contact_number" name="emergency_contact_number" class="form-control"
                value="<?php echo isset($user['emergency_contact_number']) ? htmlspecialchars($user['emergency_contact_number']) : '' ?>"
                required>
            </div>
          </div>
        </div>

        <div class="row mb-4">
          <div class="col-12">
            <h5>Alamat KTP</h5>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Provinsi <span class="text-danger">*</span></label>
              <select name="province_ktp" id="province_ktp" class="form-control" required>
                <option value="">Pilih Provinsi</option>
              </select>
              <input type="hidden" name="province_ktp_name" id="province_ktp_name">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Kabupaten <span class="text-danger">*</span></label>
              <select name="regency_ktp" id="regency_ktp" class="form-control" required>
                <option value="">Pilih Kabupaten</option>
              </select>
              <input type="hidden" name="regency_ktp_name" id="regency_ktp_name">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Kecamatan <span class="text-danger">*</span></label>
              <select name="district_ktp" id="district_ktp" class="form-control" required>
                <option value="">Pilih Kecamatan</option>
              </select>
              <input type="hidden" name="district_ktp_name" id="district_ktp_name">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Desa <span class="text-danger">*</span></label>
              <select name="village_ktp" id="village_ktp" class="form-control" required>
                <option value="">Pilih Desa</option>
              </select>
              <input type="hidden" name="village_ktp_name" id="village_ktp_name">
            </div>
          </div>
        </div>

        <script>
          document.addEventListener('DOMContentLoaded', function() {
            const sameAsKtpCheckbox = document.getElementById('same_as_ktp');
            const provinceCurrent = document.getElementById('province_current');
            const regencyCurrent = document.getElementById('regency_current');
            const districtCurrent = document.getElementById('district_current');
            const villageCurrent = document.getElementById('village_current');

            function syncCurrentToKtp() {
              const provinceKtp = document.getElementById('province_ktp');
              const regencyKtp = document.getElementById('regency_ktp');
              const districtKtp = document.getElementById('district_ktp');
              const villageKtp = document.getElementById('village_ktp');

              // Sync Province
              provinceCurrent.value = provinceKtp.value;
              const provNameKtp = document.getElementById('province_ktp_name');
              const provNameCur = document.getElementById('province_current_name');
              if (provNameKtp && provNameCur) provNameCur.value = provNameKtp.value;

              // Sync Regency
              regencyCurrent.innerHTML = regencyKtp.innerHTML;
              regencyCurrent.value = regencyKtp.value;
              const regNameKtp = document.getElementById('regency_ktp_name');
              const regNameCur = document.getElementById('regency_current_name');
              if (regNameKtp && regNameCur) regNameCur.value = regNameKtp.value;

              // Sync District
              districtCurrent.innerHTML = districtKtp.innerHTML;
              districtCurrent.value = districtKtp.value;
              const distNameKtp = document.getElementById('district_ktp_name');
              const distNameCur = document.getElementById('district_current_name');
              if (distNameKtp && distNameCur) distNameCur.value = distNameKtp.value;

              // Sync Village
              villageCurrent.innerHTML = villageKtp.innerHTML;
              villageCurrent.value = villageKtp.value;
              const vilNameKtp = document.getElementById('village_ktp_name');
              const vilNameCur = document.getElementById('village_current_name');
              if (vilNameKtp && vilNameCur) vilNameCur.value = vilNameKtp.value;
            }

            function toggleDomicileFields() {
              const isChecked = sameAsKtpCheckbox ? sameAsKtpCheckbox.checked : false;
              provinceCurrent.disabled = isChecked;
              regencyCurrent.disabled = isChecked;
              districtCurrent.disabled = isChecked;
              villageCurrent.disabled = isChecked;

              if (isChecked) {
                syncCurrentToKtp();
              }
            }

            if (sameAsKtpCheckbox) {
              sameAsKtpCheckbox.addEventListener('change', toggleDomicileFields);
            }

            function loadWilayah(provinceId, regencyId, districtId, villageId) {
              const provinceEl = document.getElementById(provinceId);
              const regencyEl = document.getElementById(regencyId);
              const districtEl = document.getElementById(districtId);
              const villageEl = document.getElementById(villageId);

              const setText = (el, nameId) => {
                const nameInput = document.getElementById(nameId);
                if (nameInput && el.selectedIndex >= 0) {
                  nameInput.value = el.options[el.selectedIndex].text;
                }
              };

              // Load Provinsi
              fetch('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json')
                .then(res => res.json())
                .then(data => {
                  provinceEl.innerHTML = '<option value="">Pilih Provinsi</option>';
                  data.forEach(item => {
                    provinceEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                  });
                });

              provinceEl.addEventListener('change', function() {
                setText(this, provinceId + '_name');
                fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/regencies/${this.value}.json`)
                  .then(res => res.json())
                  .then(data => {
                    regencyEl.innerHTML = '<option value="">Pilih Kabupaten</option>';
                    data.forEach(item => {
                      regencyEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                    });
                    districtEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
                    villageEl.innerHTML = '<option value="">Pilih Desa</option>';

                    if (provinceId === 'province_ktp' && sameAsKtpCheckbox && sameAsKtpCheckbox.checked) {
                      syncCurrentToKtp();
                    }
                  });
              });

              regencyEl.addEventListener('change', function() {
                setText(this, regencyId + '_name');
                fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/districts/${this.value}.json`)
                  .then(res => res.json())
                  .then(data => {
                    districtEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
                    data.forEach(item => {
                      districtEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                    });
                    villageEl.innerHTML = '<option value="">Pilih Desa</option>';

                    if (provinceId === 'province_ktp' && sameAsKtpCheckbox && sameAsKtpCheckbox.checked) {
                      syncCurrentToKtp();
                    }
                  });
              });

              districtEl.addEventListener('change', function() {
                setText(this, districtId + '_name');
                fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/villages/${this.value}.json`)
                  .then(res => res.json())
                  .then(data => {
                    villageEl.innerHTML = '<option value="">Pilih Desa</option>';
                    data.forEach(item => {
                      villageEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                    });

                    if (provinceId === 'province_ktp' && sameAsKtpCheckbox && sameAsKtpCheckbox.checked) {
                      syncCurrentToKtp();
                    }
                    erpRecalculateShipping();
                  });
              });

              villageEl.addEventListener('change', function() {
                setText(this, villageId + '_name');

                if (provinceId === 'province_ktp' && sameAsKtpCheckbox && sameAsKtpCheckbox.checked) {
                  syncCurrentToKtp();
                }
                erpRecalculateShipping();
              });
            }

            let erpShippingTimer = null;
            let erpShippingReqId = 0;   // token: abaikan hasil fetch yang sudah usang (mencegah spinner "nyangkut" saat beberapa permintaan tumpang tindih)
            function erpRecalculateShipping() {
              clearTimeout(erpShippingTimer);
              erpShippingTimer = setTimeout(() => {
                const prov = document.getElementById('province_current_name')?.value || '';
                const reg  = document.getElementById('regency_current_name')?.value || '';
                const dist = document.getElementById('district_current_name')?.value || '';
                const vil  = document.getElementById('village_current_name')?.value || '';

                const parts = [vil, dist, reg, prov].filter(Boolean);
                if (parts.length < 2) return;

                const addressStr = parts.join(', ');
                const hintEl = document.getElementById('erp-shipping-dist-hint');
                const myReqId = ++erpShippingReqId;
                if (hintEl) {
                  hintEl.innerHTML = '<i class="fas fa-spinner fa-spin text-primary"></i> Menghitung jarak dari Kantor Iskom Makasar...';
                }

                const params = new URLSearchParams({ address: addressStr, jenis_sewa: (document.getElementById('tipe_penyewa') || {}).value || 'pribadi' });
                fetch('<?= site_url('rental-public/calculate-shipping') ?>?' + params.toString())
                .then(r => r.json())
                .then(res => {
                  if (myReqId !== erpShippingReqId) return;   // ada permintaan lebih baru yang menyusul; abaikan hasil ini
                  // Jarak yang DILIHAT operator = bilangan bulat hasil pembulatan KE BAWAH
                  // dari server (jarak_tampil_teks) — sama dengan angka pemilihan tier;
                  // res.distance_km (1 desimal) tetap dipakai internal saja.
                  const jarakTampilTeks = res.jarak_tampil_teks || (Math.floor(res.distance_km) + ' km');
                  if (res.status && res.is_out_of_range) {
                    // Jarak di luar semua tier ongkir: jangan auto-pilih tier terakhir
                    if (hintEl) {
                      hintEl.innerHTML = `<i class="fas fa-exclamation-triangle text-warning"></i> Jarak <strong>~${jarakTampilTeks}</strong> di luar jangkauan tarif ongkir. Cek kembali alamat atau pilih ongkir manual.`;
                    }
                    const bSel = document.getElementById('biaya_kirim');
                    if (bSel) {
                      bSel.selectedIndex = 0;
                      document.getElementById('tipe_pengiriman').value = '';
                      if (typeof calculateAllRows === 'function') calculateAllRows();
                    }
                  } else if (res.status) {
                    if (hintEl) {
                      hintEl.innerHTML = `<i class="fas fa-check-circle text-success"></i> Jarak Alamat Domisili Saat Ini: <strong>~${jarakTampilTeks}</strong> (${res.tier_name}) dari Kantor Iskom (Kp. Makasar) &middot; tarif ${(document.getElementById('tipe_penyewa') || {}).value === 'perusahaan' ? 'Perusahaan' : 'Pribadi'}`;
                    }
                    const bSelect = document.getElementById('biaya_kirim');
                    if (bSelect) {
                      // Pilih tarif sesuai radius Alamat Domisili Saat Ini; pertahankan mode (Antar Saja / Antar & Jemput) pilihan user
                      const wantMode = window.ongkirWantMode || 'antar';
                      let picked = -1;
                      for (let i = 0; i < bSelect.options.length; i++) {
                        const opt = bSelect.options[i];
                        const loc = opt.getAttribute('data-location') || '';
                        if (!loc.startsWith(res.tier_name)) continue;
                        if (opt.getAttribute('data-mode') === wantMode) { picked = i; break; }
                        if (picked === -1 && opt.getAttribute('data-mode') === 'antar') picked = i;
                      }
                      if (picked > -1) {
                        bSelect.selectedIndex = picked;
                        document.getElementById('tipe_pengiriman').value = bSelect.options[picked].getAttribute('data-location') || '';
                      }
                      if (typeof calculateAllRows === 'function') {
                        calculateAllRows();
                      }
                    }
                  }
                })
                .catch(() => {
                  if (myReqId === erpShippingReqId && hintEl) {
                    hintEl.innerHTML = '<i class="fas fa-map-marker-alt text-primary"></i> Gagal menghitung jarak, coba pilih ulang alamat.';
                  }
                });
              }, 500);
            }

            // dipicu saat Tipe Penyewa berganti (tarif ongkir berbeda Pribadi / Perusahaan)
            document.addEventListener('ongkir-recalc', erpRecalculateShipping);

            loadWilayah('province_ktp', 'regency_ktp', 'district_ktp', 'village_ktp');
            loadWilayah('province_current', 'regency_current', 'district_current', 'village_current');
          });
        </script>

        <div class="row mb-4">
          <div class="col-12 d-flex align-items-center justify-content-between mb-2">
            <h5 class="mb-0">Alamat Domisili Saat Ini</h5>
            <div class="custom-control custom-checkbox">
              <input type="checkbox" class="custom-control-input" id="same_as_ktp">
              <label class="custom-control-label" for="same_as_ktp" style="cursor: pointer;">Sama dengan Alamat KTP</label>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Provinsi <span class="text-danger">*</span></label>
              <select name="province_current" id="province_current" class="form-control" required>
                <option value="">Pilih Provinsi</option>
              </select>
              <input type="hidden" name="province_current_name" id="province_current_name">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Kabupaten <span class="text-danger">*</span></label>
              <select name="regency_current" id="regency_current" class="form-control" required>
                <option value="">Pilih Kabupaten</option>
              </select>
              <input type="hidden" name="regency_current_name" id="regency_current_name">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Kecamatan <span class="text-danger">*</span></label>
              <select name="district_current" id="district_current" class="form-control" required>
                <option value="">Pilih Kecamatan</option>
              </select>
              <input type="hidden" name="district_current_name" id="district_current_name">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Desa <span class="text-danger">*</span></label>
              <select name="village_current" id="village_current" class="form-control" required>
                <option value="">Pilih Desa</option>
              </select>
              <input type="hidden" name="village_current_name" id="village_current_name">
            </div>
          </div>
        </div>

        <div class="row mb-4">
          <div class="col-md-4">
            <div class="form-group">
              <label>Tanggal Sewa <span class="text-danger">*</span></label>
              <input type="date" name="invoice_date" class="form-control abc" required>
            </div>
          </div>

          <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
          <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
          <script>
            flatpickr('.abc', {
              dateFormat: "Y-m-d",
              allowInput: true,
              locale: "id"
            });
          </script>

          <div class="col-md-4">
            <div class="form-group">
              <label>Lama Sewa <span class="text-danger">*</span></label>
              <div class="input-group">
                <div class="input-group-prepend">
                  <select id="satuan-sewa" class="form-control" style="max-width:96px;">
                    <option value="hari" selected>Hari</option>
                    <option value="bulan">Bulan</option>
                  </select>
                </div>
                <!-- Mode Hari: isi manual. Mode Bulan: terisi otomatis (jumlah hari sebenarnya) & disembunyikan -->
                <input type="number" name="invoice_due_date" class="form-control lama-sewa" id="lama-sewa" min="1" required>
                <!-- Mode Bulan: pilihan lengkap 1-12 bulan (hanya terkirim saat mode Bulan aktif) -->
                <select id="lama-bulan" name="lama_bulan" class="form-control" style="display:none;" disabled>
                  <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>"><?= $m ?> bulan</option>
                  <?php endfor; ?>
                </select>
              </div>
              <small id="lama-sewa-hint" class="text-muted d-block mt-1"></small>
              <small id="billing-preview" class="text-info d-block"></small>
            </div>
          </div>
          <div class="col-md-4" style="display:none;">
            <!-- Tipe Penyewa disembunyikan & dikunci ke Perusahaan untuk form internal ini (form publik & bot WA tetap punya Pribadi) -->
            <div class="form-group">
              <label>Tipe Penyewa <span class="text-danger">*</span></label>
              <select id="tipe_penyewa" name="jenis_sewa" class="form-control" required>
                <option value="perusahaan" selected>Perusahaan</option>
              </select>
            </div>
          </div>
        </div>

        <div class="row" style="margin-left: 0; margin-right:0;" id="form_sewa_pribadi">
          <div class="col-12 px-0">
            <div class="row">
              <div class="col-md-4">
                <div class="form-group">
                  <label>Nama Lengkap <span class="text-danger">*</span></label>
                  <input type="text" name="nama_pribadi" class="form-control" style="text-transform: uppercase;">
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label>NIK <span class="text-danger">*</span></label>
                  <input type="text" name="nik_pribadi" id="nik_pribadi" class="form-control"
                    maxlength="16" inputmode="numeric" pattern="\d*"
                    oninput="this.value = this.value.replace(/\D/g, '').slice(0, 16);"
                    placeholder="Masukkan 16 digit NIK" required>
                </div>
              </div>
              <div class="col-md-4" id="upload-ktp-pribadi">
                <div class="form-group">
                  <label for="fileKTPPribadi">Upload KTP <span class="text-danger">*</span></label>
                  <div class="custom-file">
                    <input type="file" name="file_ktp_pribadi" class="custom-file-input" id="fileKTPPribadi" required>
                    <label class="custom-file-label" for="fileKTPPribadi">Pilih file...</label>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 px-0" id="jaminan-pribadi-wrapper">
            <div class="row mx-0">
              <div class="col-md-8 px-0">
                <div class="form-group">
                  <label>Jaminan (Pribadi)</label>
                  <select name="jaminan_pribadi[]" id="jaminan_pribadi" class="form-control select2" multiple>
                    <?php foreach ($jaminan_pribadi as $j): ?>
                      <option value="<?= $j['constants_id'] ?>"><?= $j['category_name'] ?></option>
                    <?php endforeach; ?>
                  </select>
                  <small class="text-muted" style="font-size: 11px;">Pilih dokumen jaminan. Tanpa deposit (Rp 0) wajib <strong>4 dokumen asli</strong>; jika &lt; 4 dokumen wajib deposit (Rp 700.000 / Rp 2.500.000).</small>
                </div>
              </div>
              <div class="col-md-4 pr-0 pl-md-3 pl-0">
                <div class="form-group">
                  <label for="create_jumlah_deposit">Jumlah Deposit (Rp)</label>
                  <input type="number" min="0" step="50000" name="jumlah_deposit" id="create_jumlah_deposit" class="form-control font-weight-bold" value="700000" placeholder="0">
                  <small class="text-muted" style="font-size: 11px;">Default Rp 700.000 jika ada deposit (set 0 jika tanpa deposit).</small>
                </div>
              </div>
            </div>
            <div id="jaminan-files-container-pribadi" class="mt-2 row mx-0"></div>
          </div>
        </div>

        <div class="row form-section hidden-section" id="form_sewa_perusahaan" style="display: none;">
          <div class="col-md-12 px-0">
            <div class="row">
              <div class="col-md-3">
                <div class="form-group">
                  <label>Nama Perusahaan <span class="text-danger">*</span></label>
                  <input type="text" name="nama_perusahaan" class="form-control">
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label>Jabatan Penanggung Jawab</label>
                  <input type="text" name="jabatan" class="form-control" maxlength="100" placeholder="Contoh: Direktur / IT Manager">
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label>Nomor NPWP <span class="text-danger">*</span></label>
                  <input type="text" name="npwp" class="form-control">
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label for="fileNPWP">Upload NPWP <span class="text-danger">*</span></label>
                  <div class="custom-file">
                    <input type="file" name="file_npwp" class="custom-file-input" id="fileNPWP">
                    <label class="custom-file-label" for="fileNPWP">Pilih file...</label>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label for="filePO">Upload PO <span class="text-danger">*</span></label>
                  <div class="custom-file">
                    <input type="file" name="file_po" class="custom-file-input" id="filePO">
                    <label class="custom-file-label" for="filePO">Pilih file...</label>
                  </div>
                </div>
              </div>
              <div class="col-md-3" id="upload-ktp-perusahaan">
                <div class="form-group">
                  <label for="fileKTPPerusahaan">Upload KTP Pimpinan <span class="text-danger">*</span></label>
                  <div class="custom-file">
                    <input type="file" name="file_ktp_perusahaan" class="custom-file-input" id="fileKTPPerusahaan">
                    <label class="custom-file-label" for="fileKTPPerusahaan">Pilih file...</label>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label for="fileDomisili">Domisili Perusahaan</label>
                  <div class="custom-file">
                    <input type="file" name="file_domisili" class="custom-file-input" id="fileDomisili">
                    <label class="custom-file-label" for="fileDomisili">Pilih file...</label>
                  </div>
                </div>
              </div>
            </div>

            <div class="" id="jaminan-perusahaan-wrapper">
              <div class="form-group">
                <label>Jaminan (Perusahaan)</label>
                <select name="jaminan_perusahaan[]" id="jaminan_perusahaan" class="form-control select2" multiple>
                  <?php foreach ($jaminan_perusahaan as $j): ?>
                    <option value="<?= $j['constants_id'] ?>"><?= $j['category_name'] ?></option>
                  <?php endforeach; ?>
                </select>
                <div id="jaminan-files-container-perusahaan" class="mt-3 row"></div>
              </div>
            </div>
          </div>
        </div>

        <script>
          // Init Custom File Input Labels
          document.querySelectorAll('.custom-file-input').forEach(input => {
            input.addEventListener('change', function() {
              const fileName = this.files[0]?.name || 'Pilih file...';
              this.nextElementSibling.innerText = fileName;
            });
          });

          // Toggling Form requirements and Jaminan
          $(document).ready(function() {
            // Autofill Customer Info
            $('#customer_id').on('change', function() {
              const userId = $(this).val();
              if (userId) {
                $.ajax({
                  url: '<?= site_url('erp/rentals/get_customer_info/') ?>' + userId,
                  type: 'GET',
                  dataType: 'json',
                  success: function(res) {
                    if (res.success) {
                      $('#whatsapp').val(res.whatsapp);
                      $('#emergency_contact_number').val(res.emergency_contact_number);
                    }
                  }
                });
              } else {
                $('#whatsapp').val('');
                $('#emergency_contact_number').val('');
              }
            });

            $('#jaminan_pribadi, #jaminan_perusahaan').select2({
              placeholder: "Pilih jaminan",
              width: '100%',
              minimumResultsForSearch: Infinity
            });

            $('#jaminan_pribadi, #jaminan_perusahaan, #tipe_penyewa').on('change', validateJaminan);

            // Auto-select DEPOSIT untuk pribadi saat pertama kali (opsional, bisa di-unselect)
            function autoSelectDeposit() {
              var $sel = $('#jaminan_pribadi');
              var depositId = null;
              $sel.find('option').each(function() {
                if ($(this).text().toUpperCase().indexOf('DEPOSIT') !== -1) {
                  depositId = $(this).val();
                }
              });
              if (depositId) {
                var current = $sel.val() || [];
                if (current.length === 0) {
                  current.push(depositId);
                  $sel.val(current).trigger('change');
                }
              }
            }

            function validateJaminan() {
              const type = $('#tipe_penyewa').val();
              const isPribadi = type === 'pribadi';
              const limit = isPribadi ? 4 : 2; // Izinkan hingga 4 dokumen asli
              const $select = isPribadi ? $('#jaminan_pribadi') : $('#jaminan_perusahaan');
              const selected = $select.val() || [];
              const selectedText = $select.find('option:selected').map(function() { return $(this).text().trim(); }).get();
              const container = isPribadi ? $('#jaminan-files-container-pribadi') : $('#jaminan-files-container-perusahaan');

              // Deteksi apakah DEPOSIT dipilih & hitung jumlah dokumen fisik non-deposit
              let hasDeposit = false;
              let nonDepositCount = 0;
              selectedText.forEach(function(txt) {
                if (txt.toUpperCase().indexOf('DEPOSIT') !== -1) {
                  hasDeposit = true;
                } else if (txt !== '') {
                  nonDepositCount++;
                }
              });

              // Sinkronisasi nominal deposit (di bawah 4 dokumen pribadi wajib deposit minimal 700.000)
              const $depInput = $('#create_jumlah_deposit');
              if ($depInput.length) {
                if (!isPribadi) {
                  $depInput.val(0);
                } else if (hasDeposit || nonDepositCount < 4) {
                  if (parseInt($depInput.val() || 0, 10) <= 0) {
                    $depInput.val(700000);
                  }
                } else if (nonDepositCount >= 4 && !hasDeposit && parseInt($depInput.val() || 0, 10) === 700000) {
                  $depInput.val(0);
                }
              }

              // Enforce selection limit
              if (selected.length >= limit) {
                $select.find('option:not(:selected)').prop('disabled', true);
              } else {
                $select.find('option').prop('disabled', false);
              }

              // Re-init Select2
              $select.select2({
                placeholder: "Pilih jaminan",
                width: '100%',
                minimumResultsForSearch: Infinity
              });

              // Render dynamic file inputs
              container.empty();
              const currentSelectedText = $select.find('option:selected').map(function() { return $(this).text().trim(); }).get();
              currentSelectedText.slice(0, limit).forEach((text, index) => {
                const jIndex = index + 1;
                // [MODIFIED] Skip file upload for Deposit
                if (text.toUpperCase().indexOf('DEPOSIT') !== -1) {
                   const skipHtml = `
                    <div class="col-md-6 mb-3">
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

                const inputHtml = `
                  <div class="col-md-6 mb-3">
                    <label style="font-size:11px;">Upload: <strong>${text}</strong> <span class="text-danger">*</span></label>
                    <div class="custom-file">
                      <input type="file" name="foto_jaminan${jIndex}" class="custom-file-input dyn-file" id="dyn_file_${isPribadi ? 'pri' : 'per'}_${jIndex}" required>
                      <label class="custom-file-label" for="dyn_file_${isPribadi ? 'pri' : 'per'}_${jIndex}">Pilih file...</label>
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

              const minReq = isPribadi ? 2 : 1;
              const isValid = selected.length >= minReq;
              const formGroup = $select.closest('.form-group');
              formGroup.find('.help-block').remove();

              if (!isValid) {
                formGroup.append(`<span class="help-block text-danger">Pilih minimal ${minReq} jaminan</span>`);
              } else {
                formGroup.append(`<span class="help-block text-success">Jaminan sudah cukup</span>`);
              }
              $('#btn-submit-trigger').prop('disabled', !isValid);
            }

            function toggleForms() {
              const type = $('#tipe_penyewa').val();

              if (type === 'pribadi') {
                $('#form_sewa_pribadi').show();
                $('#form_sewa_perusahaan').hide();
                $('#jaminan_pribadi').prop('disabled', false);
                $('#jaminan_perusahaan').prop('disabled', true).val(null).trigger('change');
                autoSelectDeposit();

                // Toggle Requires
                document.querySelectorAll('#form_sewa_perusahaan [required]').forEach(el => el.required = false);
                document.querySelectorAll('#form_sewa_pribadi [required]').forEach(el => el.required = true);
                document.getElementById('fileKTPPribadi').required = true;
                document.getElementById('fileKTPPerusahaan').required = false;
                document.getElementById('fileNPWP').required = false;

                // Handle items visibility
                const tbody = document.getElementById('item_table_body');
                if (tbody) {
                  while (tbody.children.length > 1) {
                    tbody.removeChild(tbody.lastChild);
                  }
                  if (typeof calculateAllRows === 'function') calculateAllRows();
                }
                $('#add_item_container').hide();

              } else {
                $('#form_sewa_pribadi').hide();
                $('#form_sewa_perusahaan').show();
                $('#jaminan_perusahaan').prop('disabled', false);
                $('#jaminan_pribadi').prop('disabled', true).val(null).trigger('change');

                // Toggle Requires
                document.querySelectorAll('#form_sewa_pribadi [required]').forEach(el => el.required = false);
                document.querySelectorAll('#form_sewa_perusahaan [required]').forEach(el => el.required = true);
                document.getElementById('fileKTPPribadi').required = false;
                document.getElementById('fileKTPPerusahaan').required = true;
                document.getElementById('fileNPWP').required = true;
                document.getElementById('filePO').required = true; // Wajib untuk Perusahaan
                document.getElementById('fileDomisili').required = false; // Optional

                $('#add_item_container').show();
              }
              validateJaminan();
            }

            $('#tipe_penyewa').on('change', toggleForms);
            $('#jaminan_pribadi, #jaminan_perusahaan').on('change', validateJaminan);

            toggleForms();

            // ===== SELECT2 ACCESSORIES =====
            if ($('#accessories_select').length) {
              $('#accessories_select').select2({
                placeholder: 'Pilih aksesoris (bisa pilih lebih dari 1)',
                width: '100%',
                allowClear: true
              });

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
                if (typeof updateTotalSummary === 'function') updateTotalSummary();
              }

              $('#accessories_select').on('change', updateAccessoriesJson);
            }
          });
        </script>

        <style>
          .multiple-select {
            height: auto;
            min-height: 120px;
            padding: 6px;
            border: 1px solid #ced4da;
            border-radius: 4px;
          }

          .multiple-select option {
            padding: 8px;
            margin: 2px 0;
            border-radius: 3px;
            cursor: pointer;
            transition: all 0.2s;
          }

          .multiple-select option:hover {
            background-color: #e9ecef;
          }

          .multiple-select option:checked {
            background-color: #007bff;
            color: white;
          }
          #item_table td {
            vertical-align: top;
          }
          #item_table td .qty-input,
          #item_table td .unit-price-display,
          #item_table td .btn {
            margin-top: 0;
          }
        </style>

        <div class="row mb-4" style="margin-right: 0; margin-left: 0;">
          <div class="col-12" style="padding: 0;">
            <h5>Item Sewa</h5>
            <div class="table-responsive">
              <table class="table table-bordered" id="item_table">
                <thead>
                  <tr>
                    <th width="40%">Produk</th>
                    <th width="20%">Qty</th>
                    <th width="30%">Harga Sewa</th>
                    <th width="10%">Aksi</th>
                  </tr>
                </thead>

                <tbody id="item_table_body">
                  <tr>
                    <td>
                      <select name="kode_laptop_arr[]" class="form-control item-select" required>
                        <option value="" disabled selected>-- Pilih Laptop --</option>
                        <?php foreach ($laptops as $laptop): ?>
                          <option value="<?= esc($laptop['kode_laptop'] ?? $laptop['id']) ?>"
                            data-proc="<?= esc(trim($laptop['procesor'] ?? '-')) ?>"
                            data-ram="<?= esc($laptop['ram'] ?? '-') ?>"
                            data-disk="<?= esc($laptop['hardisk'] ?? '-') ?>"
                            data-img="<?= !empty($laptop['gambar']) ? base_url('uploads/products/'.$laptop['gambar']) : base_url('assets/images/placeholder.png') ?>">
                            <?= esc($laptop['nama_laptop']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <div class="laptop-info mt-1" style="display:none;font-size:11px;color:#64748b;background:#f8fafc;border-radius:6px;padding:5px 8px;align-items:center;gap:8px;">
                        <img class="info-img" src="" style="width:32px;height:32px;object-fit:cover;border-radius:4px;">
                        <span class="info-text"></span>
                      </div>
                    </td>
                    <td>
                      <input type="number" name="qty_arr[]" class="form-control qty-input" min="1" value="1" required>
                    </td>
                    <td>
                      <input type="text" class="form-control unit-price-display" readonly placeholder="IDR 0">
                      <input type="hidden" name="unit_price_arr[]" class="unit-price-hidden" value="0">
                      <small class="row-detail text-muted d-block mt-1"></small>
                    </td>
                    <td>
                      <button type="button" class="btn btn-secondary btn-sm" disabled><i class="fa fa-times"></i></button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div id="add_item_container" style="display: none;">
              <button type="button" id="add_item" class="btn btn-primary btn-sm">
                <i class="fa fa-plus"></i> Tambah Item
              </button>
            </div>

            <!-- ===== LAPTOP CADANGAN (opsional, TIDAK dikenakan biaya) ===== -->
            <div class="mt-4">
              <h5><i class="fas fa-laptop-medical mr-2 text-secondary"></i>Laptop Cadangan <small class="text-muted font-weight-normal">(Opsional, tanpa biaya)</small></h5>
              <div class="table-responsive">
                <table class="table table-bordered table-sm" id="cadangan_table" style="display:none;">
                  <thead>
                    <tr>
                      <th width="60%">Produk</th>
                      <th width="25%">Qty</th>
                      <th width="15%">Aksi</th>
                    </tr>
                  </thead>
                  <tbody id="cadangan_table_body"></tbody>
                </table>
              </div>
              <button type="button" id="add_cadangan" class="btn btn-outline-secondary btn-sm">
                <i class="fa fa-plus"></i> Tambah Laptop Cadangan
              </button>
              <input type="hidden" name="laptop_cadangan_json" id="laptop_cadangan_json" value="[]">
              <small class="text-muted d-block mt-1"><i class="fas fa-info-circle"></i> Jumlah diisi manual oleh admin, tidak memengaruhi harga sewa. Hanya muncul sebagai catatan di Surat Perjanjian &amp; Invoice.</small>
            </div>

            <script>
              (function () {
                const laptopOptionsHtml = document.querySelector('#item_table_body .item-select').innerHTML;
                const cTable = document.getElementById('cadangan_table');
                const cBody  = document.getElementById('cadangan_table_body');
                const cJson  = document.getElementById('laptop_cadangan_json');

                function cadanganRow() {
                  const tr = document.createElement('tr');
                  tr.innerHTML = `
                    <td><select class="form-control form-control-sm cadangan-select">${laptopOptionsHtml}</select></td>
                    <td><input type="number" class="form-control form-control-sm cadangan-qty" min="1" value="1"></td>
                    <td><button type="button" class="btn btn-secondary btn-sm cadangan-remove"><i class="fa fa-times"></i></button></td>`;
                  return tr;
                }

                function updateCadanganJson() {
                  const rows = [];
                  cBody.querySelectorAll('tr').forEach(function (tr) {
                    const sel = tr.querySelector('.cadangan-select');
                    const qty = parseInt(tr.querySelector('.cadangan-qty').value) || 0;
                    if (sel.value && qty > 0) {
                      rows.push({ kode_laptop: sel.value, nama_laptop: sel.selectedOptions[0].textContent.trim(), qty: qty });
                    }
                  });
                  cJson.value = JSON.stringify(rows);
                  cTable.style.display = cBody.children.length ? '' : 'none';
                }

                document.getElementById('add_cadangan').addEventListener('click', function () {
                  cBody.appendChild(cadanganRow());
                  cTable.style.display = '';
                  updateCadanganJson();
                });
                cBody.addEventListener('change', updateCadanganJson);
                cBody.addEventListener('input', updateCadanganJson);
                cBody.addEventListener('click', function (e) {
                  const btn = e.target.closest('.cadangan-remove');
                  if (!btn) return;
                  btn.closest('tr').remove();
                  updateCadanganJson();
                });
              })();
            </script>

            <script>
              // 1. Fetch Price from Database (dengan pesan error + debug di console)
              function fetchUnitPrice(days, row, callback) {
                const itemSelect = row.querySelector('.item-select');
                const kode_laptop = itemSelect ? itemSelect.value : '';
                const jenisSewa = (document.getElementById('tipe_penyewa') || {}).value || 'pribadi'; // harga Pribadi / Perusahaan
                // Lama sewa dalam BULAN -> server mencari tarif bulanan (mas_harga.satuan = 'bulan') lebih dulu
                const isBulan = (document.getElementById('satuan-sewa') || {}).value === 'bulan';
                const bulan   = isBulan ? parseInt((document.getElementById('lama-bulan') || {}).value || '0') : 0;
                const url = `<?= site_url('erp/rentals/getPriceByDuration') ?>?days=${days}&kode_laptop=${encodeURIComponent(kode_laptop)}&jenis_sewa=${encodeURIComponent(jenisSewa)}&bulan=${bulan}`;

                fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                  .then(response => {
                    if (response.redirected && /login/i.test(response.url)) {
                      throw new Error('Sesi habis, silakan login ulang');
                    }
                    if (!response.ok) {
                      throw new Error('HTTP ' + response.status);
                    }
                    return response.text();
                  })
                  .then(text => {
                    let data;
                    try { data = JSON.parse(text); }
                    catch (e) {
                      console.error('[harga] Response bukan JSON:', text.substring(0, 300));
                      throw new Error('Response server bukan JSON (lihat Console)');
                    }
                    console.debug('[harga]', url, data);
                    if (data.status === 'success') {
                      callback(data.price_per_unit, null, data);
                    } else {
                      callback(0, data.message || 'Harga tidak ditemukan');
                    }
                  })
                  .catch(err => {
                    console.error('[harga] Gagal ambil harga:', err);
                    callback(0, err.message || 'Gagal ambil harga');
                  });
              }

              // 2. Calculate Total for a specific row
              function setRowPrice(row, text, value, isError) {
                const disp = row.querySelector('.unit-price-display');
                disp.value = text;
                disp.style.color = isError ? '#dc2626' : '';
                row.querySelector('.unit-price-hidden').value = value;
                // data rincian dikosongkan; diisi ulang bila harga berhasil dihitung
                const det = row.querySelector('.row-detail');
                if (det) det.textContent = '';
                row.dataset.unitDay = '0'; row.dataset.qty = '0'; row.dataset.lama = '0'; row.dataset.tarif = '';
              }

              function calculateTotalPrice(row) {
                const lamaSewa = parseInt(document.getElementById('lama-sewa').value || '0');
                const qty = Math.max(1, parseInt(row.querySelector('.qty-input').value || '1') || 1);
                const kode = row.querySelector('.item-select').value;

                if (!kode) {
                  setRowPrice(row, 'Pilih produk dulu', 0, false);
                  updateTotalSummary();
                  return;
                }
                if (isNaN(lamaSewa) || lamaSewa <= 0) {
                  setRowPrice(row, 'Isi Lama Sewa (Hari) dulu', 0, true);
                  updateTotalSummary();
                  return;
                }

                setRowPrice(row, 'Menghitung...', 0, false);
                fetchUnitPrice(lamaSewa, row, function(unitPrice, err, meta) {
                  if (err) {
                    setRowPrice(row, 'Gagal: ' + err, 0, true);
                  } else {
                    // Tarif bulanan (dari halaman Rental Prices, satuan Bulanan): harga per unit PER BULAN
                    const monthly = !!(meta && meta.unit === 'bulan' && parseInt(meta.months) > 0);
                    const months  = monthly ? parseInt(meta.months) : 0;
                    const total   = monthly ? (unitPrice * months * qty) : (unitPrice * lamaSewa * qty);
                    const perDay  = monthly ? Math.round(total / qty / lamaSewa) : unitPrice;   // ekuivalen per hari (untuk tampilan)
                    setRowPrice(row, 'IDR ' + total.toLocaleString('id-ID'), total, false);
                    row.dataset.unitDay = String(perDay); row.dataset.qty = String(qty); row.dataset.lama = String(lamaSewa);
                    row.dataset.tarif = monthly ? 'bulan' : 'hari';
                    const det = row.querySelector('.row-detail');
                    if (det) {
                      det.textContent = monthly
                        ? qty + ' unit × Rp ' + unitPrice.toLocaleString('id-ID') + '/bulan × ' + months + ' bulan (tarif bulanan)'
                        : qty + ' unit × Rp ' + unitPrice.toLocaleString('id-ID') + '/hari × ' + lamaSewa + ' hari';
                      // Lama sewa dalam bulan tapi tarif bulanan tidak terpakai: tampilkan alasannya
                      const note = (!monthly && meta && meta.monthly_note) ? meta.monthly_note : '';
                      if (note) { det.textContent += ' — ⚠ ' + note; }
                      det.style.color = note ? '#d97706' : '';
                    }
                  }
                  updateTotalSummary();
                });
              }

              // 3. Update Total Summary (rinci: per item, per bulan, aksesoris, ongkir, admin, total)
              function updateTotalSummary() {
                const rp  = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
                const esc = t => String(t).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

                const isBulan = document.getElementById('satuan-sewa').value === 'bulan';
                const months  = isBulan ? parseInt(document.getElementById('lama-bulan').value || '0') : 0;
                const lamaSewa = parseInt(document.getElementById('lama-sewa').value || '0');

                // Rincian per item
                let subtotalSewa = 0;
                const rowsHtml = [];
                document.querySelectorAll('#item_table_body tr').forEach(row => {
                  const total = parseInt(row.querySelector('.unit-price-hidden').value || '0');
                  subtotalSewa += total;

                  const sel     = row.querySelector('.item-select');
                  const unitDay = parseInt(row.dataset.unitDay || '0');
                  const qty     = parseInt(row.dataset.qty || '0');
                  const lama    = parseInt(row.dataset.lama || '0');
                  if (!sel || !sel.value || !unitDay || !qty || !lama) return;

                  const name = sel.selectedOptions[0] ? sel.selectedOptions[0].text.trim() : '-';
                  const isMonthlyTarif = row.dataset.tarif === 'bulan';
                  // Kolom "Harga / unit / bulan" hanya relevan saat mode Bulan (atau tarif bulanan sedang dipakai).
                  // Mode Hari untuk sewa singkat: proyeksi "x30 hari" bikin ramai & membingungkan, jadi cukup strip.
                  const showMonthlyCol = months > 0 || isMonthlyTarif;
                  const perUnitBulanCell = showMonthlyCol
                    ? rp(months > 0 ? Math.floor(total / qty / months) : unitDay * 30)
                    : '<span class="text-muted">–</span>';
                  rowsHtml.push('<tr><td>' + esc(name) + (isMonthlyTarif ? '<small class="text-success d-block">Tarif bulanan</small>' : '') + '</td>'
                    + '<td class="text-center">' + qty + '</td>'
                    + '<td class="text-right">' + (isMonthlyTarif ? '≈ ' : '') + rp(unitDay) + '</td>'
                    + '<td class="text-center">' + lama + ' hari' + (months > 0 ? ' (' + months + ' bln)' : '') + '</td>'
                    + '<td class="text-right">' + perUnitBulanCell + '</td>'
                    + '<td class="text-right"><strong>' + rp(total) + '</strong></td></tr>');
                });
                const bodyEl = document.getElementById('rincian-sewa-body');
                if (bodyEl) {
                  bodyEl.innerHTML = rowsHtml.length ? rowsHtml.join('')
                    : '<tr><td colspan="6" class="text-center text-muted">Pilih produk dan isi lama sewa untuk melihat rincian.</td></tr>';
                }

                // Accessories subtotal
                const accSelect = document.getElementById('accessories_select');
                let accPerDay = 0, subtotalAksesoris = 0;
                if (accSelect && lamaSewa > 0) {
                  Array.from(accSelect.selectedOptions).forEach(opt => {
                    accPerDay += parseInt(opt.getAttribute('data-harga') || '0');
                  });
                  subtotalAksesoris = accPerDay * lamaSewa;
                }

                const biayaOngkir = parseInt(document.getElementById('biaya_kirim').value || '0');
                const biayaAdmin = 7000;
                const totalKeseluruhan = subtotalSewa + biayaOngkir + biayaAdmin + subtotalAksesoris;

                // Update display
                document.getElementById('subtotal-sewa').textContent = rp(subtotalSewa);
                document.getElementById('biaya-ongkir-display').textContent = rp(biayaOngkir);
                document.getElementById('biaya-admin-display').textContent = rp(biayaAdmin);
                document.getElementById('biaya-aksesoris-display').textContent = rp(subtotalAksesoris);
                document.getElementById('total-keseluruhan').textContent = rp(totalKeseluruhan);
                const accDet = document.getElementById('aksesoris-detail');
                if (accDet) accDet.textContent = (accPerDay > 0 && lamaSewa > 0) ? rp(accPerDay) + '/hari × ' + lamaSewa + ' hari' : '';

                // Biaya sewa per bulan (mode Bulan) / estimasi per 30 hari (mode Hari, sewa 10 hari+)
                const box = document.getElementById('ringkasan-bulanan');
                if (box) {
                  // Untuk sewa singkat (di bawah 10 hari) proyeksi "per 30 hari" cuma ramai & mengaburkan total sebenarnya.
                  if (subtotalSewa > 0 && lamaSewa > 0 && (months > 0 || lamaSewa >= 10)) {
                    const rentTotal = subtotalSewa + subtotalAksesoris;
                    const unit = months > 0 ? 'bulan' : '30 hari';
                    const conv = v => months > 0 ? Math.floor(v / months) : Math.round(v * 30 / lamaSewa);
                    const sewaPer = conv(subtotalSewa);
                    const aksPer  = conv(subtotalAksesoris);
                    const totalPer = conv(rentTotal);
                    let h = '';
                    if (subtotalAksesoris > 0) {
                      h += '<div class="d-flex justify-content-between"><span>Sewa laptop per ' + unit + ':</span><strong>' + rp(sewaPer) + '</strong></div>';
                      h += '<div class="d-flex justify-content-between"><span>Aksesoris per ' + unit + ':</span><strong>' + rp(aksPer) + '</strong></div>';
                    }
                    h += '<div class="d-flex justify-content-between' + (subtotalAksesoris > 0 ? ' border-top mt-1 pt-1' : '') + '"><span><strong>Biaya sewa per ' + unit + (months > 0 ? '' : ' (estimasi)') + ':</strong></span><strong class="text-success">' + rp(totalPer) + '</strong></div>';
                    if (months > 1) {
                      h += '<div class="small text-muted mt-2">Tagihan bulan ke-1: <strong>' + rp(totalPer + biayaOngkir + biayaAdmin) + '</strong> (termasuk ongkir + admin) · bulan ke-2' + (months > 2 ? '–' + months : '') + ': <strong>' + rp(totalPer) + '</strong> per bulan</div>';
                    }
                    box.innerHTML = h;
                    box.style.display = '';
                  } else {
                    box.innerHTML = '';
                    box.style.display = 'none';
                  }
                }

                // Pratinjau tagihan bulanan (mode Bulan)
                updateBillingPreview(subtotalSewa + subtotalAksesoris, biayaOngkir + biayaAdmin);
              }

              // 4. Calculate All Rows (Used when duration changes)
              function calculateAllRows() {
                document.querySelectorAll('#item_table_body tr').forEach(row => {
                  calculateTotalPrice(row);
                });
              }

              // ── Lama sewa: Hari / Bulan ───────────────────────────────
              // Hitungan hari sama persis dengan RentalBillingModel::daysForMonths() di server.
              function daysForMonths(startStr, months) {
                const p = startStr.split('-').map(Number);
                const y = p[0], m = p[1] - 1, d = p[2];
                const t = new Date(Date.UTC(y, m + months, 1));
                const last = new Date(Date.UTC(t.getUTCFullYear(), t.getUTCMonth() + 1, 0)).getUTCDate();
                const end = Date.UTC(t.getUTCFullYear(), t.getUTCMonth(), Math.min(d, last));
                return Math.round((end - Date.UTC(y, m, d)) / 86400000);
              }

              function applyLamaSewaMode() {
                const satuan = document.getElementById('satuan-sewa').value;
                const days   = document.getElementById('lama-sewa');
                const sel    = document.getElementById('lama-bulan');
                const hint   = document.getElementById('lama-sewa-hint');
                const start  = (document.querySelector('input[name="invoice_date"]') || {}).value || '';

                if (satuan === 'bulan') {
                  const months = parseInt(sel.value || '1');
                  const n = start ? daysForMonths(start, months) : months * 30;
                  days.value = n;
                  days.readOnly = true;
                  days.style.display = 'none';
                  sel.style.display = '';
                  sel.disabled = false;
                  hint.textContent = start
                    ? `${months} bulan = ${n} hari (harga per-hari mengikuti tier ${n} hari).` + (months > 1 ? ' Tagihan dibagi per bulan, terbit otomatis tiap tanggal <?= (int) \App\Libraries\RentalBillingConfig::get()['billing_day'] ?>, jatuh tempo tanggal <?= (int) \App\Libraries\RentalBillingConfig::get()['due_day'] ?>.' : '')
                    : 'Isi Tanggal Sewa dulu agar jumlah hari akurat.';
                } else {
                  days.readOnly = false;
                  days.style.display = '';
                  sel.style.display = 'none';
                  sel.disabled = true;
                  hint.textContent = '';
                  document.getElementById('billing-preview').textContent = '';
                }
                calculateAllRows();
              }

              function updateBillingPreview(rentTotal, firstExtra) {
                const el = document.getElementById('billing-preview');
                if (!el) return;
                const isBulan = document.getElementById('satuan-sewa').value === 'bulan';
                const months  = parseInt(document.getElementById('lama-bulan').value || '0');
                if (!isBulan || months < 2 || rentTotal <= 0) { el.textContent = ''; return; }
                const base  = Math.floor(rentTotal / months);
                const first = base + firstExtra;
                el.textContent = `Tagihan ${months}×: bulan 1 = Rp ${first.toLocaleString('id-ID')} (termasuk ongkir + admin), bulan 2${months > 2 ? '–' + months : ''} ≈ Rp ${base.toLocaleString('id-ID')} per bulan.`;
              }

              // ── Ongkir per Tipe Penyewa (Pribadi / Perusahaan) ────────────
              // Opsi dropdown ongkir ditandai data-jenis = semua | pribadi | perusahaan (dari halaman Biaya Kirim).
              // Tarif 'semua' disembunyikan bila untuk rentang jarak & mode yang sama ada tarif khusus tipe terpilih.
              let allShipOpts = null;
              window.ongkirWantMode = 'antar';
              function filterOngkirByTipe(fromUser) {
                const sel = document.getElementById('biaya_kirim');
                if (!sel) return;
                const tipe = (document.getElementById('tipe_penyewa') || {}).value || 'pribadi';
                if (!allShipOpts) allShipOpts = Array.from(sel.options).map(o => o.cloneNode(true));

                const cur = sel.options[sel.selectedIndex];
                const prevLoc = cur ? (cur.getAttribute('data-location') || '') : '';
                if (cur && cur.getAttribute('data-mode')) window.ongkirWantMode = cur.getAttribute('data-mode');

                const specific = new Set();
                allShipOpts.forEach(o => {
                  if (o.getAttribute('data-jenis') === tipe) specific.add(o.getAttribute('data-range') + '|' + o.getAttribute('data-mode'));
                });

                sel.innerHTML = '';
                allShipOpts.forEach(o => {
                  const j = o.getAttribute('data-jenis');
                  if (j === null) { sel.appendChild(o.cloneNode(true)); return; } // "Tanpa Ongkir"
                  const key = o.getAttribute('data-range') + '|' + o.getAttribute('data-mode');
                  if (j === tipe || (j === 'semua' && !specific.has(key))) sel.appendChild(o.cloneNode(true));
                });

                let idx = 0;
                if (prevLoc) {
                  for (let i = 0; i < sel.options.length; i++) {
                    if ((sel.options[i].getAttribute('data-location') || '') === prevLoc) { idx = i; break; }
                  }
                }
                sel.selectedIndex = idx;
                document.getElementById('tipe_pengiriman').value = sel.options[idx].getAttribute('data-location') || '';
                updateTotalSummary();
                // Tipe penyewa diganti user (atau belum ada pilihan yang cocok) -> hitung ulang tarif otomatis
                // dari jarak Alamat Domisili Saat Ini terhadap radius di halaman Biaya Kirim.
                if (fromUser === true || idx === 0) document.dispatchEvent(new Event('ongkir-recalc'));
              }

              document.addEventListener('DOMContentLoaded', function() {
                document.getElementById('lama-sewa').addEventListener('input', calculateAllRows);
                const tipeSel = document.getElementById('tipe_penyewa');
                if (tipeSel) tipeSel.addEventListener('change', function() { filterOngkirByTipe(true); calculateAllRows(); }); // harga sewa ikut jenis penyewa
                filterOngkirByTipe();
                document.getElementById('satuan-sewa').addEventListener('change', applyLamaSewaMode);
                document.getElementById('lama-bulan').addEventListener('change', applyLamaSewaMode);
                const startInput = document.querySelector('input[name="invoice_date"]');
                if (startInput) {
                  ['change', 'input'].forEach(ev => startInput.addEventListener(ev, function() {
                    if (document.getElementById('satuan-sewa').value === 'bulan') applyLamaSewaMode();
                  }));
                }

                // Set tipe_pengiriman dari pilihan ongkir
                var biayaSelect = document.getElementById('biaya_kirim');
                if (biayaSelect) {
                  biayaSelect.addEventListener('change', function() {
                    var opt = this.options[this.selectedIndex];
                    document.getElementById('tipe_pengiriman').value = opt.getAttribute('data-location') || '';
                    if (opt.getAttribute('data-mode')) window.ongkirWantMode = opt.getAttribute('data-mode');
                    updateTotalSummary(); // Update total when shipping changes
                  });
                }

                // Attach events to the very first row
                const firstRow = document.querySelector('#item_table_body tr');
                if (firstRow) {
                  firstRow.querySelector('.item-select').addEventListener('change', () => calculateTotalPrice(firstRow));
                  firstRow.querySelector('.qty-input').addEventListener('input', () => calculateTotalPrice(firstRow));
                }
              });

              // 4. Add New Row Dynamically
              document.getElementById('add_item').addEventListener('click', function() {
                const tbody = document.getElementById('item_table_body');
                const newRow = document.createElement('tr');

                newRow.innerHTML = `
                    <td>
                      <select name="kode_laptop_arr[]" class="form-control item-select" required>
                        <option value="" disabled selected>-- Pilih Laptop --</option>
                        <?php foreach ($laptops as $laptop): ?>
                          <option value="<?= esc($laptop['kode_laptop'] ?? $laptop['id']) ?>"
                            data-proc="<?= esc(trim($laptop['procesor'] ?? '-')) ?>"
                            data-ram="<?= esc($laptop['ram'] ?? '-') ?>"
                            data-disk="<?= esc($laptop['hardisk'] ?? '-') ?>"
                            data-img="<?= !empty($laptop['gambar']) ? base_url('uploads/products/'.$laptop['gambar']) : base_url('assets/images/placeholder.png') ?>">
                            <?= esc($laptop['nama_laptop']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <div class="laptop-info mt-1" style="font-size:11px;color:#64748b;background:#f8fafc;border-radius:6px;padding:5px 8px;display:none;align-items:center;gap:8px;">
                        <img class="info-img" src="" style="width:32px;height:32px;object-fit:cover;border-radius:4px;">
                        <span class="info-text"></span>
                      </div>
                    </td>
                    <td><input type="number" name="qty_arr[]" class="form-control qty-input" min="1" value="1" required></td>
                    <td>
                      <input type="text" class="form-control unit-price-display" readonly placeholder="IDR 0">
                      <input type="hidden" name="unit_price_arr[]" class="unit-price-hidden" value="0">
                      <small class="row-detail text-muted d-block mt-1"></small>
                    </td>
                    <td><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove(); calculateAllRows();"><i class="fa fa-times"></i></button></td>
                  `;

                tbody.appendChild(newRow);

                // Attach events to the newly added row so the auto-fill works!
                newRow.querySelector('.item-select').addEventListener('change', () => calculateTotalPrice(newRow));
                newRow.querySelector('.qty-input').addEventListener('input', () => calculateTotalPrice(newRow));
                newRow.querySelector('.item-select').addEventListener('change', function() { updateLaptopInfo(this); });

                // Instantly calculate if duration is already filled
                calculateTotalPrice(newRow);
              });

              // Show laptop info below select
              function updateLaptopInfo(sel) {
                var opt = sel.options[sel.selectedIndex];
                var info = sel.closest('td').querySelector('.laptop-info');
                if (!opt || !opt.value) { info.style.display='none'; return; }
                var proc = opt.getAttribute('data-proc') || '-';
                var ram  = opt.getAttribute('data-ram')  || '-';
                var disk = opt.getAttribute('data-disk') || '-';
                var img  = opt.getAttribute('data-img')  || '';
                info.querySelector('.info-img').src = img;
                info.querySelector('.info-text').textContent = proc + ' | ' + ram + ' | ' + disk;
                info.style.display = 'flex';
              }

              // Bind to existing selects on load
              document.querySelectorAll('.item-select').forEach(function(sel) {
                sel.addEventListener('change', function() { updateLaptopInfo(this); });
              });
            </script>
          </div>
        </div>

        <!-- ===== AKSESORIS TAMBAHAN ===== -->
        <?php if (!empty($accessories)): ?>
        <div class="row mb-4" style="margin-left: 0; margin-right: 0;">
          <div class="col-12" style="padding: 0;">
            <h5><i class="fas fa-plug mr-2 text-secondary"></i>Aksesoris Tambahan <small class="text-muted font-weight-normal">(Opsional)</small></h5>
            <div class="form-group">
              <select name="accessories_select[]" id="accessories_select" class="form-control" multiple>
                <?php foreach ($accessories as $acc): ?>
                  <option
                    value="<?= esc($acc['id']) ?>"
                    data-nama="<?= esc($acc['nama']) ?>"
                    data-harga="<?= (int)($acc['harga_sewa'] ?? 0) ?>">
                    <?= esc($acc['nama']) ?> &mdash; Rp <?= number_format((int)($acc['harga_sewa'] ?? 0), 0, ',', '.') ?>/hari
                  </option>
                <?php endforeach; ?>
              </select>
              <input type="hidden" name="accessories_json" id="accessories_json" value="[]">
              <small class="text-muted"><i class="fas fa-info-circle"></i> Harga aksesoris dihitung per hari × lama sewa</small>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <div class="row mb-4" style="margin-left: 0; margin-right:0;">
          <div class="col-md-4" style="padding-left:0;">
            <div class="form-group">
              <label>Biaya Ongkir</label>
              <select name="biaya_kirim" id="biaya_kirim" class="form-control">
                <option value="0">-- Tanpa Ongkir --</option>
                <?php if (!empty($shipping_costs)): ?>
                  <?php foreach ($shipping_costs as $ship): ?>
                    <?php 
                      $label = esc($ship['category_name']);
                      $c1 = (int)($ship['field_one'] ?? 0);
                      $c2 = (int)($ship['field_two'] ?? 0);
                      // Tarif 0 = GRATIS (valid). Tarif kosong / bukan angka = tidak tersedia.
                      $has1 = isset($ship['field_one']) && trim((string)$ship['field_one']) !== '' && is_numeric($ship['field_one']);
                      $has2 = isset($ship['field_two']) && trim((string)$ship['field_two']) !== '' && is_numeric($ship['field_two']);
                    ?>
                    <?php if ($has1): ?>
                    <option value="<?= $c1 ?>" data-location="<?= $label ?> (Antar Saja)" data-jenis="<?= esc($ship['jenis_penyewa'] ?? 'semua') ?>" data-range="<?= (float)($ship['min_km'] ?? 0) . '-' . (float)($ship['max_km'] ?? 0) ?>" data-mode="antar">
                      <?= $label ?> — Antar Saja: <?= $c1 > 0 ? 'Rp ' . number_format($c1, 0, ',', '.') : 'GRATIS' ?>
                    </option>
                    <?php endif; ?>
                    <?php if ($has2): ?>
                    <option value="<?= $c2 ?>" data-location="<?= $label ?> (Antar & Jemput)" data-jenis="<?= esc($ship['jenis_penyewa'] ?? 'semua') ?>" data-range="<?= (float)($ship['min_km'] ?? 0) . '-' . (float)($ship['max_km'] ?? 0) ?>" data-mode="jemput">
                      <?= $label ?> — Antar & Jemput: <?= $c2 > 0 ? 'Rp ' . number_format($c2, 0, ',', '.') : 'GRATIS' ?>
                    </option>
                    <?php endif; ?>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
              <input type="hidden" name="tipe_pengiriman" id="tipe_pengiriman" value="">
              <small id="erp-shipping-dist-hint" class="text-muted d-block mt-1">
                <i class="fas fa-map-marker-alt text-primary"></i> Asal: Kantor Iskom (Jl. Bukit No 29 B, Kp. Makasar, Jaktim)
              </small>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Biaya Administrasi</label>
              <input type="text" name="biaya_administrasi" class="form-control" value="Rp 7.000" readonly>
              <small class="text-muted">Biaya administrasi tetap Rp 7.000</small>
            </div>
          </div>
          <div class="col-md-4" style="padding-right:0;">
            <div class="form-group">
              <label>Catatan / Notes</label>
              <textarea name="notes" class="form-control" rows="3"></textarea>
            </div>
          </div>
        </div>

        <div class="row mb-4" style="margin-left: 0; margin-right:0;">
          <div class="col-12">
            <div class="card bg-light">
              <div class="card-body">
                <h5 class="card-title mb-3">Ringkasan Biaya</h5>

                <div class="table-responsive">
                  <table class="table table-sm table-bordered bg-white mb-3">
                    <thead>
                      <tr>
                        <th>Produk</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Harga / unit / hari</th>
                        <th class="text-center">Lama Sewa</th>
                        <th class="text-right">Harga / unit / bulan</th>
                        <th class="text-right">Subtotal</th>
                      </tr>
                    </thead>
                    <tbody id="rincian-sewa-body">
                      <tr><td colspan="6" class="text-center text-muted">Pilih produk dan isi lama sewa untuk melihat rincian.</td></tr>
                    </tbody>
                  </table>
                </div>

                <div class="row">
                  <div class="col-md-6 mb-3 mb-md-0">
                    <div id="ringkasan-bulanan" class="p-3 bg-white border rounded" style="display:none;"></div>
                  </div>
                  <div class="col-md-6">
                    <div class="d-flex justify-content-between mb-1">
                      <span>Subtotal Harga Sewa:</span>
                      <strong id="subtotal-sewa">Rp 0</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                      <span>Aksesoris: <small class="text-muted" id="aksesoris-detail"></small></span>
                      <strong id="biaya-aksesoris-display">Rp 0</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                      <span>Biaya Ongkir:</span>
                      <strong id="biaya-ongkir-display">Rp 0</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                      <span>Biaya Administrasi:</span>
                      <strong id="biaya-admin-display">Rp 7.000</strong>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2 mt-2">
                      <span><strong>Total:</strong></span>
                      <strong class="text-primary" style="font-size:1.15em;" id="total-keseluruhan">Rp 0</strong>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="card-footer text-right">
          <button type="button" class="btn btn-primary" id="btn-submit-trigger">
            <?= lang('Main.xin_save'); ?>
          </button>
        </div>

        <?= form_close() ?>
      </div>
    </div>
  </div>
</div>

<?php
// ── Perjanjian PERUSAHAAN: diambil dari menu Perjanjian Sewa (erp/agreement-list) ──
// Poin dengan jenis_sewa = 'perusahaan' atau 'semua'. Sama dengan surat perjanjian yang dicetak untuk rental perusahaan,
// poin yang menyebut "deposit" tidak ikut (perusahaan tidak membayar deposit).
$__agrPerusahaan = [];
try {
    $__u   = (new \App\Models\UsersModel())->where('user_id', \Config\Services::session()->get('sup_username')['sup_user_id'] ?? 0)->first();
    $__cid = (($__u['user_type'] ?? '') === 'staff') ? ($__u['company_id'] ?? 0) : ($__u['user_id'] ?? 0);
    $__agrModel = new \App\Models\RentalAgreementModel();
    foreach (array_unique(array_filter([$__cid, 2])) as $__try) {
        $__rows = $__agrModel->where('company_id', $__try)
            ->groupStart()
                ->where('jenis_sewa', 'perusahaan')
                ->orWhere('jenis_sewa', 'semua')
                ->orWhere('jenis_sewa IS NULL')
                ->orWhere('jenis_sewa', '')
            ->groupEnd()
            ->orderBy('agreement_id', 'ASC')->findAll();
        $__rows = array_values(array_filter($__rows, fn($pt) => stripos($pt['description'] ?? '', 'deposit') === false));
        if (!empty($__rows)) { $__agrPerusahaan = $__rows; break; }
    }
} catch (\Throwable $e) {
    $__agrPerusahaan = [];
}
?>
<!-- Modal Perjanjian Sewa -->
<div class="modal fade" id="modalPerjanjian" tabindex="-1" role="dialog" aria-labelledby="modalPerjanjianLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalPerjanjianLabel">Surat Perjanjian Sewa Laptop</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" style="max-height: 400px; overflow-y: auto; font-size: 13px;">
        <div id="agreement-default">
        <p>Dengan melakukan transaksi dengan <strong>Istana Komputer / PT. ISKOM SARANA NUSANTARA</strong>, Anda menyetujui Syarat dan Ketentuan berikut:</p>
        <ol>
          <li>Pihak ISTANA KOMPUTER (selanjutnya disebut pihak PENYEDIA JASA) akan menyediakan Komputer / NoteBook / Peralatan lainnya sesuai dengan penawaran harga yang diminta oleh PELANGGAN (selanjutnya disebut pihak PENYEWA).</li>
          <li>Pihak PENYEWA bertanggung jawab atas segala kehilangan dan kerusakan fisik sebagian atau seluruh Komputer / Notebook / Peralatan lainnya yang disewa. Dan bila terjadi kerusakan atau kehilangan, pihak PENYEWA bersedia mengganti ataupun membayar ganti rugi perangkat tersebut sesuai harga pasar yang berlaku saat itu.</li>
          <li>Pihak PENYEDIA JASA tidak menyewakan Operating System / Software, yang disewakan hanya hardwarenya saja.</li>
          <li>Pihak PENYEDIA JASA tidak meng-instal Software, dan akan memberikan bantuan Technical Support hanya pada peralatan yang disewakan saja, tidak termasuk software di dalamnya.</li>
          <li>Apabila pihak PENYEWA ingin memperpanjang kontrak sewa perangkat Komputer / NoteBook / Peralatan lainnya diharapkan menghubungi pihak PENYEDIA JASA melalui telepon / email, tiga hari sebelum masa kontrak berakhir.</li>
          <li>Pihak PENYEDIA JASA tidak bertanggung jawab terhadap data yang tertinggal di dalam Komputer / NoteBook / Peralatan lainnya, ataupun kerusakan data yang disebabkan oleh kerusakan hardware, virus, gangguan listrik, dan lain-lain.</li>
          <li>Deposit yang dibayarkan pihak PENYEWA akan dikembalikan ketika proses sewa selesai.</li>
          <li>Pihak PENYEDIA JASA akan memperbaiki / mengganti Komputer / NoteBook / Peralatan lainnya yang disewa apabila mengalami kerusakan, paling lambat 1 x 24 jam (hari kerja) setelah pihak PENYEWA melaporkan kerusakan.</li>
          <li>Semua peralatan Komputer / NoteBook / Peralatan lainnya disegel dengan stiker dan tidak diperkenankan untuk dibuka.</li>
          <li>Tidak ada pemotongan harga sewa / pengembalian uang apabila PENYEWA mempersingkat masa sewa atau mengurangi jumlah unit yang disewa.</li>
          <li>Komputer / NoteBook / Peralatan lainnya yang disewakan tidak boleh dibeli oleh pihak PENYEWA.</li>
          <li>Dengan melakukan transaksi dengan PENYEDIA JASA, berarti pihak PENYEWA menyetujui isi SURAT PERJANJIAN SEWA ini dan bersedia mengikuti ketentuan ini.</li>
          <li>Apabila pihak PENYEWA lalai dalam menepati jadwal pembayaran maka barang yang disewa akan ditarik kembali oleh pihak PENYEDIA JASA dan pihak PENYEWA wajib membayar biaya sewa barang terhitung sejak 1 hari setelah barang diterima sampai saat penarikan barang.</li>
          <li>Jika PENYEWA tidak ada kabar atau tidak bisa dihubungi, PENYEDIA JASA diperbolehkan menghubungi pihak keluarga/RT/RW setempat/kantor atau tetangga. Jika penyewa tidak bertanggung jawab, PENYEDIA JASA diperbolehkan melaporkan kepada pihak yang berwajib.</li>
          <li>Jika tidak ada konfirmasi perpanjangan / penyewa tidak bisa dihubungi, biaya sewa dihitung Rp 50.000 / hari.</li>
          <li>Apabila terdapat kerusakan atau kehilangan dokumen jaminan, tanggung jawab sepenuhnya menjadi milik PENYEDIA JASA.</li>
        </ol>
        </div>

        <!-- Perjanjian Perusahaan (dari erp/agreement-list) -->
        <div id="agreement-perusahaan" style="display:none;">
          <p>Dengan melakukan transaksi dengan <strong>Istana Komputer / PT. ISKOM SARANA NUSANTARA</strong>, Anda menyetujui Syarat dan Ketentuan berikut:</p>
          <ol>
            <?php foreach ($__agrPerusahaan as $__pt): ?>
              <li><?= nl2br(esc($__pt['description'])) ?></li>
            <?php endforeach; ?>
          </ol>
        </div>
        <hr>
        <div class="custom-control custom-checkbox mt-3">
          <input type="checkbox" class="custom-control-input" id="checkAgree">
          <label class="custom-control-label font-weight-bold text-primary" for="checkAgree">Saya telah membaca dan menyetujui seluruh isi Surat Perjanjian Sewa di atas.</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-success" id="btn-final-save" disabled>Konfirmasi & Simpan</button>
      </div>
    </div>
  </div>
</div>

<script>
  $(document).ready(function() {
    // Tombol Save Utama dipencet
    $('#btn-submit-trigger').on('click', function(e) {
      // Cek validasi form HTML5 dulu
      if ($('#rental-form')[0].checkValidity()) {
        // Perusahaan -> perjanjian perusahaan dari erp/agreement-list (bila ada); selain itu perjanjian bawaan
        var isPerusahaan = ($('#tipe_penyewa').val() === 'perusahaan');
        var hasAgrPerusahaan = $('#agreement-perusahaan li').length > 0;
        $('#agreement-default').toggle(!(isPerusahaan && hasAgrPerusahaan));
        $('#agreement-perusahaan').toggle(isPerusahaan && hasAgrPerusahaan);
        $('#modalPerjanjianLabel').text(isPerusahaan && hasAgrPerusahaan ? 'Surat Perjanjian Sewa Laptop (Perusahaan)' : 'Surat Perjanjian Sewa Laptop');
        // setuju ulang setiap kali popup dibuka
        $('#checkAgree').prop('checked', false);
        $('#btn-final-save').prop('disabled', true);
        $('#modalPerjanjian').modal('show');
      } else {
        $('#rental-form')[0].reportValidity();
      }
    });

    // Checkbox di popup ditoggle
    $('#checkAgree').on('change', function() {
      $('#btn-final-save').prop('disabled', !$(this).is(':checked'));
    });

    // Tombol Konfirmasi di popup dipencet
    $('#btn-final-save').on('click', function() {
      $('#province_current, #regency_current, #district_current, #village_current').prop('disabled', false);
      $('#rental-form').unbind('submit').submit();
    });
  });
</script>PKU�2��