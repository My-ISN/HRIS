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
                if (hintEl) {
                  hintEl.innerHTML = '<i class="fas fa-spinner fa-spin text-primary"></i> Menghitung jarak dari Kantor Iskom Makasar...';
                }

                const fd = new FormData();
                fd.append('address', addressStr);
                fetch('<?= base_url('rental-public/calculate-shipping') ?>', {
                  method: 'POST',
                  body: fd
                })
                .then(r => r.json())
                .then(res => {
                  if (res.status) {
                    if (hintEl) {
                      hintEl.innerHTML = `<i class="fas fa-check-circle text-success"></i> Jarak: <strong>~${res.distance_km} km</strong> (${res.tier_name}) dari Kantor Iskom (Kp. Makasar)`;
                    }
                    const bSelect = document.getElementById('biaya_kirim');
                    if (bSelect) {
                      for (let i = 0; i < bSelect.options.length; i++) {
                        const opt = bSelect.options[i];
                        const loc = opt.getAttribute('data-location') || '';
                        if (loc.startsWith(res.tier_name) && loc.includes('Antar Saja')) {
                          bSelect.selectedIndex = i;
                          document.getElementById('tipe_pengiriman').value = loc;
                          break;
                        }
                      }
                      if (typeof calculateAllRows === 'function') {
                        calculateAllRows();
                      }
                    }
                  }
                })
                .catch(() => {});
              }, 500);
            }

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
              <label>Lama Sewa (Hari) <span class="text-danger">*</span></label>
              <input type="number" name="invoice_due_date" class="form-control lama-sewa" id="lama-sewa" min="1" required>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Tipe Penyewa <span class="text-danger">*</span></label>
              <select id="tipe_penyewa" name="jenis_sewa" class="form-control" required>
                <option value="pribadi">Pribadi</option>
                <option value="perusahaan">Perusahaan</option>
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
            <div class="form-group">
              <label>Jaminan (Pribadi)</label>
              <select name="jaminan_pribadi[]" id="jaminan_pribadi" class="form-control select2" multiple>
                <?php foreach ($jaminan_pribadi as $j): ?>
                  <option value="<?= $j['constants_id'] ?>"><?= $j['category_name'] ?></option>
                <?php endforeach; ?>
              </select>
              <div id="jaminan-files-container-pribadi" class="mt-3 row mx-0"></div>
            </div>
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
                  <label for="filePO">Upload PO</label>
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

            // Auto-select & lock DEPOSIT untuk pribadi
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
                if (current.indexOf(depositId) === -1) {
                  current.push(depositId);
                  $sel.val(current).trigger('change');
                }
                // Lock: prevent deselect deposit
                $sel.on('select2:unselect', function(e) {
                  if (e.params.data.id == depositId) {
                    e.preventDefault();
                    var vals = $sel.val() || [];
                    if (vals.indexOf(depositId) === -1) {
                      vals.push(depositId);
                      $sel.val(vals).trigger('change');
                    }
                    return false;
                  }
                });
              }
            }

            function validateJaminan() {
              const type = $('#tipe_penyewa').val();
              const isPribadi = type === 'pribadi';
              const limit = isPribadi ? 3 : 2;
              const $select = isPribadi ? $('#jaminan_pribadi') : $('#jaminan_perusahaan');
              const selected = $select.val() || [];
              const selectedText = $select.find('option:selected').map(function() { return $(this).text().trim(); }).get();
              const container = isPribadi ? $('#jaminan-files-container-pribadi') : $('#jaminan-files-container-perusahaan');

              // Find Deposit ID
              let depositId = null;
              if (isPribadi) {
                $select.find('option').each(function() {
                  if ($(this).text().toUpperCase().indexOf('DEPOSIT') !== -1) {
                    depositId = $(this).val();
                  }
                });
                // Force select deposit if missing
                if (depositId && selected.indexOf(depositId) === -1) {
                  selected.push(depositId);
                  $select.val(selected);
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

              // Lock Deposit: Re-bind unselect listener after init
              if (isPribadi && depositId) {
                $select.on('select2:unselecting', function(e) {
                  if (e.params.args.data.id == depositId) {
                    e.preventDefault();
                    return false;
                  }
                });
              }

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

              const isValid = selected.length >= limit;
              const formGroup = $select.closest('.form-group');
              formGroup.find('.help-block').remove();

              if (!isValid) {
                formGroup.append(`<span class="help-block text-danger">Pilih minimal ${limit} jaminan</span>`);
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
                document.getElementById('filePO').required = false; // PO usually optional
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

            <script>
              // 1. Fetch Price from Database
              function fetchUnitPrice(days, row, callback) {
                const itemSelect = row.querySelector('.item-select');
                const kode_laptop = itemSelect ? itemSelect.value : '';
                fetch(`<?= site_url('erp/rentals/getPriceByDuration') ?>?days=${days}&kode_laptop=${encodeURIComponent(kode_laptop)}`)
                  .then(response => response.json())
                  .then(data => {
                    if (data.status === 'success') {
                      callback(data.price_per_unit);
                    } else {
                      callback(0);
                    }
                  }).catch(() => callback(0));
              }

              // 2. Calculate Total for a specific row
              function calculateTotalPrice(row) {
                const lamaSewa = parseInt(document.getElementById('lama-sewa').value || '0');
                const qty = parseInt(row.querySelector('.qty-input').value || '1');
                const biayaAdmin = 7000; // Fixed admin fee

                if (isNaN(lamaSewa) || lamaSewa <= 0) {
                  row.querySelector('.unit-price-display').value = 'IDR 0';
                  row.querySelector('.unit-price-hidden').value = 0;
                  updateTotalSummary();
                  return;
                }

                fetchUnitPrice(lamaSewa, row, function(unitPrice) {
                  const total = (unitPrice * lamaSewa * qty);
                  row.querySelector('.unit-price-display').value = 'IDR ' + total.toLocaleString('id-ID');
                  row.querySelector('.unit-price-hidden').value = total;
                  updateTotalSummary();
                });
              }

              // 3. Update Total Summary
              function updateTotalSummary() {
                let subtotalSewa = 0;
                document.querySelectorAll('#item_table_body tr').forEach(row => {
                  const hiddenValue = parseInt(row.querySelector('.unit-price-hidden').value || '0');
                  subtotalSewa += hiddenValue;
                });

                // Accessories subtotal
                const accSelect = document.getElementById('accessories_select');
                let subtotalAksesoris = 0;
                const lamaSewa = parseInt(document.getElementById('lama-sewa').value || '0');
                if (accSelect && lamaSewa > 0) {
                  Array.from(accSelect.selectedOptions).forEach(opt => {
                    subtotalAksesoris += parseInt(opt.getAttribute('data-harga') || '0');
                  });
                  subtotalAksesoris *= lamaSewa;
                }

                const biayaOngkir = parseInt(document.getElementById('biaya_kirim').value || '0');
                const biayaAdmin = 7000;
                const totalKeseluruhan = subtotalSewa + biayaOngkir + biayaAdmin + subtotalAksesoris;

                // Update display
                document.getElementById('subtotal-sewa').textContent = 'Rp ' + subtotalSewa.toLocaleString('id-ID');
                document.getElementById('biaya-ongkir-display').textContent = 'Rp ' + biayaOngkir.toLocaleString('id-ID');
                document.getElementById('biaya-admin-display').textContent = 'Rp ' + biayaAdmin.toLocaleString('id-ID');
                document.getElementById('biaya-aksesoris-display').textContent = 'Rp ' + subtotalAksesoris.toLocaleString('id-ID');
                document.getElementById('total-keseluruhan').textContent = 'Rp ' + totalKeseluruhan.toLocaleString('id-ID');
              }

              // 4. Calculate All Rows (Used when duration changes)
              function calculateAllRows() {
                document.querySelectorAll('#item_table_body tr').forEach(row => {
                  calculateTotalPrice(row);
                });
              }

              document.addEventListener('DOMContentLoaded', function() {
                document.getElementById('lama-sewa').addEventListener('input', calculateAllRows);

                // Set tipe_pengiriman dari pilihan ongkir
                var biayaSelect = document.getElementById('biaya_kirim');
                if (biayaSelect) {
                  biayaSelect.addEventListener('change', function() {
                    var opt = this.options[this.selectedIndex];
                    document.getElementById('tipe_pengiriman').value = opt.getAttribute('data-location') || '';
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
                    ?>
                    <?php if ($c1 > 0): ?>
                    <option value="<?= $c1 ?>" data-location="<?= $label ?> (Antar Saja)">
                      <?= $label ?> — Antar Saja: Rp <?= number_format($c1, 0, ',', '.') ?>
                    </option>
                    <?php endif; ?>
                    <?php if ($c2 > 0): ?>
                    <option value="<?= $c2 ?>" data-location="<?= $label ?> (Antar & Jemput)">
                      <?= $label ?> — Antar & Jemput: Rp <?= number_format($c2, 0, ',', '.') ?>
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
                <div class="row">
                  <div class="col-md-3">
                    <div class="d-flex justify-content-between">
                      <span>Subtotal Harga Sewa:</span>
                      <strong id="subtotal-sewa">Rp 0</strong>
                    </div>
                  </div>
                  <div class="col-md-2">
                    <div class="d-flex justify-content-between">
                      <span>Aksesoris:</span>
                      <strong id="biaya-aksesoris-display">Rp 0</strong>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="d-flex justify-content-between">
                      <span>Biaya Ongkir:</span>
                      <strong id="biaya-ongkir-display">Rp 0</strong>
                    </div>
                  </div>
                  <div class="col-md-2">
                    <div class="d-flex justify-content-between">
                      <span>Biaya Administrasi:</span>
                      <strong id="biaya-admin-display">Rp 7.000</strong>
                    </div>
                  </div>
                  <div class="col-md-2">
                    <div class="d-flex justify-content-between border-top pt-2">
                      <span>Total:</span>
                      <strong class="text-primary" id="total-keseluruhan">Rp 0</strong>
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