<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\ProductsssModel;
use App\Models\LaptoppriceModel;
use App\Models\ConstantsModel;

$SystemModel   = new SystemModel();
$UsersModel    = new UsersModel();
$LanguageModel = new LanguageModel();
$ProductsssModel = new ProductsssModel();
$laptopPriceModel = new LaptoppriceModel();
$ConstantsModel = new ConstantsModel();

$session      = \Config\Services::session();
$xin_system  = erp_company_settings();
$usession     = $session->get('sup_username');
$user_info    = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// List pelanggan
if ($user_info['user_type'] === 'company') {
  $customers = $UsersModel->where('user_type', 'customer')->orderBy('user_id', 'ASC')->findAll();
} else {
  $customers = [$user_info];
}

// List produk untuk item
if ($user_info['user_type'] === 'staff') {
  $products = $ProductsssModel->where('company_id', $user_info['company_id'])->orderBy('product_id', 'ASC')->findAll();
} else {
  $products = $ProductsssModel->where('company_id', $usession['sup_user_id'])->orderBy('product_id', 'ASC')->findAll();
}

// List jaminan - modified to filter by field_one based on tenant type
$jaminan_pribadi = $ConstantsModel
  ->where('company_id', ($user_info['user_type'] === 'staff' || $user_info['user_type'] === 'customer') ? $user_info['company_id'] : $usession['sup_user_id'])
  ->where('type', 'guarantee')
  ->where('field_one', 'pribadi')
  ->orderBy('constants_id', 'ASC')
  ->findAll();

$jaminan_perusahaan = $ConstantsModel
  ->where('company_id', ($user_info['user_type'] === 'staff' || $user_info['user_type'] === 'customer') ? $user_info['company_id'] : $usession['sup_user_id'])
  ->where('type', 'guarantee')
  ->where('field_one', 'perusahaan')
  ->orderBy('constants_id', 'ASC')
  ->findAll();

$priceRanges = $laptopPriceModel->orderBy('min_qty', 'ASC')->findAll();

$xin_system = erp_company_settings();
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



        <!-- Baris 1: No Order, Customer, No WA -->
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
              <select name="customer" class="form-control" required>
                <?php foreach ($customers as $c): ?>
                  <option value="<?= $c['user_id'] ?>"><?= $c['first_name'] . ' ' . $c['last_name'] ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Nomor WhatsApp <span class="text-danger">*</span></label>
              <input type="tel" name="whatsapp" class="form-control"
                value="<?php echo isset($user['contact_number']) ? htmlspecialchars($user['contact_number']) : '' ?>"
                required>
            </div>
          </div>
        </div>

        <!-- Baris 2: Alamat KTP -->
        <!-- Baris 2: Alamat KTP -->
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
                  });
              });

              villageEl.addEventListener('change', function() {
                setText(this, villageId + '_name');
              });
            }

            loadWilayah('province_ktp', 'regency_ktp', 'district_ktp', 'village_ktp');
            loadWilayah('province_current', 'regency_current', 'district_current', 'village_current');
          });
        </script>



        <!-- Baris 3: Alamat Saat Ini -->
        <!-- Baris 3: Alamat Saat Ini -->
        <div class="row mb-4">
          <div class="col-12">
            <h5>Alamat Domisili Saat Ini</h5>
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


        <!-- Baris 4: Info Sewa -->
        <div class="row mb-4">
          <!-- Ubah input tanggal sewa -->
          <div class="col-md-4">
            <div class="form-group">
              <label>Tanggal Sewa <span class="text-danger">*</span></label>
              <input type="date" name="invoice_date" class="form-control abc" required>
            </div>
          </div>

          <!-- Tambahkan CSS dan JS untuk datepicker -->
          <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
          <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

          <script>
            // Inisialisasi flatpickr
            flatpickr('.abc', {
              dateFormat: "Y-m-d",
              allowInput: true,
              locale: "id" // opsional untuk bahasa Indonesia
            });
          </script>
          <div class="col-md-4">
            <div class="form-group">
              <label>Lama Sewa (Hari) <span class="text-danger">*</span></label>
              <input type="number" name="invoice_due_date" class="form-control lama-sewa" id="lama-sewa" min="1">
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

        <!-- Baris 5: Pribadi -->
        <div class="row" style="margin-left: 0; margin-right:0;" id="form_sewa_pribadi">
          <div class="">
            <div class="row">
              <div class="col-md-4">
                <div class="form-group">
                  <label>Nama Lengkap <span class="text-danger">*</span></label>
                  <input type="text" name="nama_pribadi" class="form-control">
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


              <!-- <script>
                document.getElementById('fileKTP').addEventListener('change', function(e) {
                  const fileName = e.target.files[0]?.name || 'Pilih file...';
                  e.target.nextElementSibling.textContent = fileName;
                });
              </script> -->

            </div>
          </div>
          <div class="" id="jaminan-pribadi-wrapper">
            <div class="form-group">
              <label>Jaminan (Pribadi)</label>
              <select name="jaminan_pribadi[]" id="jaminan_pribadi" class="form-control select2" multiple>
                <?php foreach ($jaminan_pribadi as $j): ?>
                  <option value="<?= $j['constants_id'] ?>"><?= $j['category_name'] ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <script>
            $(document).ready(function() {
              // Inisialisasi semua Select2
              $('#jaminan_pribadi, #jaminan_perusahaan').select2({
                placeholder: "Pilih jaminan",
                minimumResultsForSearch: Infinity
              });

              function validateJaminan() {
                const type = $('#tipe_penyewa').val();
                const isPribadi = type === 'pribadi';
                const minRequired = isPribadi ? 3 : 2;
                const $select = isPribadi ? $('#jaminan_pribadi') : $('#jaminan_perusahaan');
                const selected = $select.val() || [];

                const isValid = selected.length >= minRequired;
                const formGroup = $select.closest('.form-group');

                formGroup.find('.help-block').remove();

                if (!isValid) {
                  formGroup.append(`<span class="help-block text-danger">Pilih minimal ${minRequired} jaminan</span>`);
                } else {
                  formGroup.append(`<span class="help-block text-success">Jaminan sudah cukup</span>`);
                }

                $('button[type="submit"]').prop('disabled', !isValid);
              }

              function toggleJaminanForms() {
                const type = $('#tipe_penyewa').val();

                if (type === 'pribadi') {
                  $('#jaminan-pribadi-wrapper').show();
                  $('#jaminan-perusahaan-wrapper').hide();
                  $('#jaminan_pribadi').prop('disabled', false);
                  $('#jaminan_perusahaan').prop('disabled', true).val(null).trigger('change');
                } else {
                  $('#jaminan-pribadi-wrapper').hide();
                  $('#jaminan-perusahaan-wrapper').show();
                  $('#jaminan_perusahaan').prop('disabled', false);
                  $('#jaminan_pribadi').prop('disabled', true).val(null).trigger('change');
                }

                validateJaminan();
              }

              // Event listeners
              $('#tipe_penyewa').on('change', toggleJaminanForms);
              $('#jaminan_pribadi, #jaminan_perusahaan').on('change', validateJaminan);

              // Form submit protection
              $('form').on('submit', function(e) {
                if (!$('button[type="submit"]').is(':enabled')) {
                  e.preventDefault();
                  alert('Lengkapi pilihan jaminan terlebih dahulu.');
                }
              });

              // Inisialisasi awal
              toggleJaminanForms();
            });
          </script>


        </div>

        <!-- Baris 6: Perusahaan -->
        <div class="row form-section hidden-section" id="form_sewa_perusahaan">
          <!-- Perbaikan struktur HTML untuk form perusahaan -->
          <div class="col-md-8" style="max-width: 100%;">
            <div class="row">
              <div class="col-md-3">
                <div class="form-group">
                  <label>Nama Perusahaan <span class="text-danger">*</span></label>
                  <input type="text" name="nama_perusahaan" class="form-control">
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label>NPWP <span class="text-danger">*</span></label>
                  <input type="text" name="npwp" class="form-control">
                </div>
              </div>
              <!-- Upload NPWP -->
              <div class="col-md-3">
                <div class="form-group">
                  <label for="fileNPWP">Upload NPWP <span class="text-danger">*</span></label>
                  <div class="custom-file">
                    <input type="file" name="file_npwp" class="custom-file-input" id="fileNPWP" required>
                    <label class="custom-file-label" for="fileNPWP">Pilih file...</label>
                  </div>
                </div>
              </div>

              <!-- Upload PO -->
              <div class="col-md-3">
                <div class="form-group">
                  <label for="filePO">Upload PO</label>
                  <div class="custom-file">
                    <input type="file" name="file_po" class="custom-file-input" id="filePO">
                    <label class="custom-file-label" for="filePO">Pilih file...</label>
                  </div>
                </div>
              </div>

              <!-- Upload KTP -->
              <div class="col-md-3" id="upload-ktp-perusahaan">
                <div class="form-group">
                  <label for="fileKTPPerusahaan">Upload KTP Perusahaan <span class="text-danger">*</span></label>
                  <div class="custom-file">
                    <input type="file" name="file_ktp_perusahaan" class="custom-file-input" id="fileKTPPerusahaan" required>
                    <label class="custom-file-label" for="fileKTPPerusahaan">Pilih file...</label>
                  </div>
                </div>
              </div>


              <!-- Upload Domisili -->
              <div class="col-md-3">
                <div class="form-group">
                  <label for="fileDomisili">Domisili Perusahaan</label>
                  <div class="custom-file">
                    <input type="file" name="file_domisili" class="custom-file-input" id="fileDomisili">
                    <label class="custom-file-label" for="fileDomisili">Pilih file...</label>
                  </div>
                </div>
              </div>

              <script>
                // Untuk semua input file dengan class .custom-file-input
                document.querySelectorAll('.custom-file-input').forEach(input => {
                  input.addEventListener('change', function() {
                    const fileName = this.files[0]?.name || 'Pilih file...';
                    this.nextElementSibling.innerText = fileName;
                  });
                });
              </script>

            </div>
            <div class="" id="jaminan-perusahaan-wrapper" style="display: none;">
              <div class="form-group">
                <label>Jaminan (Perusahaan)</label>
                <select name="jaminan_perusahaan[]" id="jaminan_perusahaan" class="form-control select2" multiple>
                  <?php foreach ($jaminan_perusahaan as $j): ?>
                    <option value="<?= $j['constants_id'] ?>"><?= $j['category_name'] ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>

          <script>
            function toggleUploadFields() {
              const tipe = document.getElementById('tipe_penyewa').value;
              const ktpPribadi = document.getElementById('upload-ktp-pribadi');
              const ktpPerusahaan = document.getElementById('upload-ktp-perusahaan');

              const inputPribadi = document.getElementById('fileKTPPribadi');
              const inputPerusahaan = document.getElementById('fileKTPPerusahaan');

              if (tipe === 'perusahaan') {
                ktpPribadi.style.display = 'none';
                inputPribadi.disabled = true;
                inputPribadi.removeAttribute('required');

                ktpPerusahaan.style.display = '';
                inputPerusahaan.disabled = false;
                inputPerusahaan.setAttribute('required', 'true');
              } else {
                ktpPerusahaan.style.display = 'none';
                inputPerusahaan.disabled = true;
                inputPerusahaan.removeAttribute('required');

                ktpPribadi.style.display = '';
                inputPribadi.disabled = false;
                inputPribadi.setAttribute('required', 'true');
              }
            }

            document.addEventListener('DOMContentLoaded', function() {
              toggleUploadFields();
              document.getElementById('tipe_penyewa').addEventListener('change', toggleUploadFields);
            });
          </script>


          <style>
            /* CSS untuk Multiple Select */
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
          </style>

        </div>
        <div class="row mb-4" style="margin-right: 0; margin-left: 0;">
          <div class="col-12" style="padding: 0;">
            <h5>Item Sewa</h5>
            <div class="table-responsive">
              <table class="table table-bordered" id="item_table">
                <thead>
                  <tr>
                    <th width="40%">Produk</th>
                    <th width="20%">Qty</th>
                    <th width="30%">Harga/Hari</th>
                    <th width="10%"></th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td>
                      <select name="kode_laptop" class="form-control item-select" required>
                        <option value="" disabled selected>-- Pilih Laptop --</option>
                        <?php foreach ($laptops as $laptop): ?>
                          <option
                            value="<?= esc($laptop['product_sku']) ?>"
                            data-product-id="<?= esc($laptop['product_id']) ?>"
                            data-price="<?= esc($laptop['retail_price']) ?>">
                            <?= esc($laptop['product_name']) ?>
                            (Ram = <?= esc($laptop['ram_name']) ?>,
                            Storage = <?= esc($laptop['storage_name']) ?>,
                            LCD = <?= esc($laptop['lcd_name']) ?>)
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <input type="hidden" name="laptop_id" id="laptop_id">
                    </td>

                    <script>
                      document.addEventListener('DOMContentLoaded', function() {
                        const select = document.querySelector('select[name="kode_laptop"]');
                        const hiddenInput = document.getElementById('laptop_id');

                        select.addEventListener('change', function() {
                          const selectedOption = select.options[select.selectedIndex];
                          const productId = selectedOption.getAttribute('data-product-id');
                          hiddenInput.value = productId;
                        });
                      });
                    </script>

                    <script>
                      const priceRanges = <?= json_encode($price_ranges); ?>;
                    </script>
                    <td>
                      <input type="number" id="total_laptop" name="total_laptop" class="form-control" min="1" value="1" required>
                    </td>

                    <td>
                      <input type="text" class="form-control unit-price-display" readonly>
                      <input type="hidden" name="unit_price[]" class="unit-price-hidden" value="">
                    </td>
                    <td>
                      <button type="button" class="btn btn-danger btn-sm"><i class="fa fa-times"></i></button>
                    </td>
                  </tr>
                </tbody>


                <script>
                  function fetchUnitPrice(days, row, callback) {
                    fetch(`/erp/rentals/getPriceByDuration?days=${days}`)
                      .then(response => response.json())
                      .then(data => {
                        if (data.status === 'success') {
                          const unitPrice = data.price_per_unit;
                          row.querySelector('.unit-price-hidden').value = unitPrice;
                          callback(unitPrice);
                        } else {
                          console.error(data.message);
                          row.querySelector('.unit-price-hidden').value = 0;
                          callback(0);
                        }
                      })
                      .catch(error => {
                        console.error('Error fetching price:', error);
                        row.querySelector('.unit-price-hidden').value = 0;
                        callback(0);
                      });
                  }

                  function calculateTotalPrice(row) {
                    const lamaSewa = parseInt(document.getElementById('lama-sewa').value || '0');
                    if (isNaN(lamaSewa) || lamaSewa <= 0) return;

                    fetchUnitPrice(lamaSewa, row, function(unitPrice) {
                      const total = unitPrice * lamaSewa;
                      row.querySelector('.unit-price-display').value = 'IDR ' + total.toLocaleString('id-ID');
                    });
                  }

                  function calculateAll() {
                    document.querySelectorAll('.unit-price-hidden').forEach(function(hiddenInput) {
                      const row = hiddenInput.closest('tr');
                      calculateTotalPrice(row);
                    });
                  }

                  document.addEventListener('DOMContentLoaded', function() {
                    document.getElementById('lama-sewa').addEventListener('input', calculateAll);

                    document.querySelectorAll('.item-select').forEach(function(selectEl) {
                      selectEl.addEventListener('change', function() {
                        const row = this.closest('tr');
                        calculateTotalPrice(row);
                      });
                    });
                  });
                </script>



              </table>
            </div>
            <div id="add_item_container">
              <button type="button" id="add_item" class="btn btn-primary btn-sm">
                <i class="fa fa-plus"></i> Tambah Item
              </button>
            </div>

            <script>
              $(document).ready(function() {
                // Fungsi untuk toggle tombol
                function toggleAddItemButton() {
                  const tipePenyewa = $('#tipe_penyewa').val();
                  if (tipePenyewa === 'perusahaan') {
                    $('#add_item').show();
                  } else {
                    $('#add_item').hide();
                  }
                }

                // Inisialisasi pertama kali
                toggleAddItemButton();

                // Bind event change
                $('#tipe_penyewa').on('change', function() {
                  toggleAddItemButton();
                });
              });
            </script>

          </div>
        </div>


        <!-- Catatan -->
        <div class="row mb-4" style="margin-left: 0; margin-right:0;">
          <div class="col-md-12" style="padding:0;">
            <div class="form-group">
              <label>Catatan / Notes</label>
              <textarea name="notes" class="form-control" rows="3"></textarea>
            </div>
          </div>
        </div>

        <div class="card-footer text-right">
          <button type="submit" class="btn btn-primary">
            <?= lang('Main.xin_save'); ?>
          </button>
        </div>

        <?= form_close() ?>
      </div>
    </div>



    <script>
      // Fungsi untuk dropdown wilayah
      // Inisialisasi awal
      document.addEventListener('DOMContentLoaded', function() {
        toggleJenisSewa();
      });

      document.getElementById('tipe_penyewa').addEventListener('change', toggleJenisSewa);

      function toggleJenisSewa() {
        const jenis = document.getElementById('tipe_penyewa').value;
        const formPribadi = document.getElementById('form_sewa_pribadi');
        const formPerusahaan = document.getElementById('form_sewa_perusahaan');

        if (jenis === 'pribadi') {
          formPribadi.style.display = 'block';
          formPerusahaan.style.display = 'none';
          // Validasi required
          formPerusahaan.querySelectorAll('[required]').forEach(el => el.removeAttribute('required'));
          formPribadi.querySelectorAll('[required]').forEach(el => el.setAttribute('required', true));
        } else {
          formPribadi.style.display = 'none';
          formPerusahaan.style.display = 'block';
          // Validasi required
          formPribadi.querySelectorAll('[required]').forEach(el => el.removeAttribute('required'));
          formPerusahaan.querySelectorAll('[required]').forEach(el => el.setAttribute('required', true));
        }
      }
      const wilayahData = {
        regencies: <?= json_encode($regencies) ?>,
        districts: <?= json_encode($districts) ?>,
        villages: <?= json_encode($villages) ?>
      };

      function updateWilayah(parentId, childType, targetId, isKtp = true) {
        const prefix = isKtp ? '_ktp' : '_current';
        const parentValue = document.getElementById(parentId + prefix).value;
        const target = document.getElementById(targetId + prefix);

        target.innerHTML = '<option value="">Loading...</option>';

        let filtered = [];
        switch (childType) {
          case 'regency':
            filtered = wilayahData.regencies.filter(r => r.province_id == parentValue);
            break;
          case 'district':
            filtered = wilayahData.districts.filter(d => d.regency_id == parentValue);
            break;
          case 'village':
            filtered = wilayahData.villages.filter(v => v.district_id == parentValue);
            break;
        }

        target.innerHTML = '<option value="">Pilih...</option>';
        filtered.forEach(item => {
          const option = document.createElement('option');
          option.value = item.id;
          option.textContent = item.name;
          target.appendChild(option);
        });
      }

      // Toggle form pribadi/perusahaan
      document.getElementById('tipe_penyewa').addEventListener('change', function() {
        const value = this.value;
        document.getElementById('form_pribadi').style.display = value === 'pribadi' ? 'block' : 'none';
        document.getElementById('form_perusahaan').style.display = value === 'perusahaan' ? 'block' : 'none';
      });

      // Dynamic item rows
      document.getElementById('add_item').addEventListener('click', function() {
        const table = document.getElementById('item_table').getElementsByTagName('tbody')[0];
        const newRow = table.insertRow();

        newRow.innerHTML = `
    <td>
      <select name="item_name[]" class="form-control" required>
        <?php foreach ($products as $p): ?>
          <option value="<?= $p['product_id'] ?>"><?= $p['product_name'] ?></option>
        <?php endforeach; ?>
      </select>
    </td>
    <td><input type="number" name="qty_hrs[]" class="form-control" min="1" value="1" required></td>
    <td><input type="number" name="unit_price[]" class="form-control" required></td>
    <td><button type="button" class="btn btn-danger btn-sm" onclick="deleteRow(this)"><i class="fa fa-times"></i></button></td>
  `;
      });

      function deleteRow(btn) {
        const row = btn.parentNode.parentNode;
        row.parentNode.removeChild(row);
      }

      // Inisialisasi event listener untuk dropdown wilayah
      document.querySelectorAll('[id^="province_"]').forEach(el => {
        el.addEventListener('change', function() {
          const isKtp = this.id.includes('ktp');
          updateWilayah('province', 'regency', 'regency', isKtp);
        });
      });

      document.querySelectorAll('[id^="regency_"]').forEach(el => {
        el.addEventListener('change', function() {
          const isKtp = this.id.includes('ktp');
          updateWilayah('regency', 'district', 'district', isKtp);
        });
      });

      document.querySelectorAll('[id^="district_"]').forEach(el => {
        el.addEventListener('change', function() {
          const isKtp = this.id.includes('ktp');
          updateWilayah('district', 'village', 'village', isKtp);
        });
      });

      function toggleForm() {
        const jenis = document.getElementById('tipe_penyewa').value;
        const formPribadi = document.getElementById('form_sewa_pribadi');
        const formPerusahaan = document.getElementById('form_sewa_perusahaan');

        if (jenis === 'pribadi') {
          formPribadi.style.display = 'block';
          formPerusahaan.style.display = 'none';

          // Matikan required di form perusahaan
          document.querySelectorAll('#form_sewa_perusahaan [required]').forEach(el => {
            el.required = false;
          });

          // Aktifkan required di form pribadi
          document.querySelectorAll('#form_sewa_pribadi [required]').forEach(el => {
            el.required = true;
          });

        } else {
          formPribadi.style.display = 'none';
          formPerusahaan.style.display = 'block';

          // Matikan required di form pribadi
          document.querySelectorAll('#form_sewa_pribadi [required]').forEach(el => {
            el.required = false;
          });

          // Aktifkan required di form perusahaan
          document.querySelectorAll('#form_sewa_perusahaan [required]').forEach(el => {
            el.required = true;
          });
        }
      }

      // 2. Jalankan saat halaman dimuat
      document.addEventListener('DOMContentLoaded', function() {
        toggleForm(); // Pertama kali halaman dibuka
      });

      // 3. Tambahkan event listener untuk select
      document.getElementById('tipe_penyewa').addEventListener('change', toggleForm);

      // 4. Inisialisasi Select2 (wajib!)
      $(document).ready(function() {
        $('.select2').select2({
          placeholder: "Pilih Jaminan",
          width: '100%'
        });
      });
    </script>