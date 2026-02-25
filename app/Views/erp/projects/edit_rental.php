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

// List jaminan
$jaminan = $ConstantsModel
    ->where('company_id', $user_info['user_type'] === 'staff' ? $user_info['company_id'] : $usession['sup_user_id'])
    ->where('type', 'guarantee')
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
            <a href="<?= site_url('erp/edit/rental') ?>" class="mb-3 nav-link">
                <span class="sw-icon fas fa-calendar-plus"></span> Edit Order Invoice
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


                <?php endif; ?>



                <!-- Baris 1: No Order, Customer, No WA -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Nomor Order <span class="text-danger">*</span></label>
                            <input type="text" name="order_number" class="form-control" value="<?= old('order_number', $rental['invoice_number']) ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Pelanggan <span class="text-danger">*</span></label>
                            <input type="text" name="customer" class="form-control"
                                value="<?= old('customer', $rental['customer_name'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Nomor WhatsApp <span class="text-danger">*</span></label>
                            <input type="tel" name="whatsapp" class="form-control"
                                value="<?= old('whatsapp', $rental['whatsapp'] ?? '') ?>" required>
                        </div>
                    </div>
                </div>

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
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Kabupaten <span class="text-danger">*</span></label>
                            <select name="regency_ktp" id="regency_ktp" class="form-control" required>
                                <option value="">Pilih Kabupaten</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Kecamatan <span class="text-danger">*</span></label>
                            <select name="district_ktp" id="district_ktp" class="form-control" required>
                                <option value="">Pilih Kecamatan</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Desa <span class="text-danger">*</span></label>
                            <select name="village_ktp" id="village_ktp" class="form-control" required>
                                <option value="">Pilih Desa</option>
                            </select>
                        </div>
                    </div>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        // Fungsi load dropdown wilayah
                        function loadWilayah(provinceId, regencyId, districtId, villageId) {
                            const provinceEl = document.getElementById(provinceId);
                            const regencyEl = document.getElementById(regencyId);
                            const districtEl = document.getElementById(districtId);
                            const villageEl = document.getElementById(villageId);

                            // Load Provinsi
                            fetch('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json')
                                .then(res => res.json())
                                .then(data => {
                                    provinceEl.innerHTML = '<option value="">Pilih Provinsi</option>';
                                    data.forEach(item => {
                                        provinceEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                                    });
                                });

                            // Event: Provinsi -> Kabupaten
                            provinceEl.addEventListener('change', function() {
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

                            // Event: Kabupaten -> Kecamatan
                            regencyEl.addEventListener('change', function() {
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

                            // Event: Kecamatan -> Desa
                            districtEl.addEventListener('change', function() {
                                fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/villages/${this.value}.json`)
                                    .then(res => res.json())
                                    .then(data => {
                                        villageEl.innerHTML = '<option value="">Pilih Desa</option>';
                                        data.forEach(item => {
                                            villageEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                                        });
                                    });
                            });
                        }

                        // Inisialisasi untuk dua form
                        loadWilayah('province_ktp', 'regency_ktp', 'district_ktp', 'village_ktp');
                        loadWilayah('province_current', 'regency_current', 'district_current', 'village_current');
                    });
                </script>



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
                                <?php foreach ($provinces as $prov): ?>
                                    <option value="<?= $prov['id'] ?>"><?= $prov['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Kabupaten <span class="text-danger">*</span></label>
                            <select name="regency_current" id="regency_current" class="form-control" required>
                                <option value="">Pilih Kabupaten</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Kecamatan <span class="text-danger">*</span></label>
                            <select name="district_current" id="district_current" class="form-control" required>
                                <option value="">Pilih Kecamatan</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Desa <span class="text-danger">*</span></label>
                            <select name="village_current" id="village_current" class="form-control" required>
                                <option value="">Pilih Desa</option>
                            </select>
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
                            <input type="number" name="invoice_due_date" class="form-control" min="1" required>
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
                                    <input type="text" name="nik_pribadi" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="fileKTP">Upload KTP <span class="text-danger">*</span></label>
                                    <div class="custom-file">
                                        <input type="file" name="file_ktp" class="custom-file-input" id="fileKTP" required>
                                        <label class="custom-file-label" for="fileKTP">Pilih file...</label>
                                    </div>
                                </div>
                            </div>

                            <script>
                                document.getElementById('fileKTP').addEventListener('change', function(e) {
                                    const fileName = e.target.files[0]?.name || 'Pilih file...';
                                    e.target.nextElementSibling.textContent = fileName;
                                });
                            </script>

                        </div>
                    </div>
                    <div class="">
                        <div class="form-group">
                            <label>Jaminan</label>
                            <select name="jaminan_pribadi[]" class="form-control select2" multiple>
                                <?php foreach ($jaminan as $j): ?>
                                    <option value="<?= $j['constants_id'] ?>"><?= $j['category_name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <script>
                        $(document).ready(function() {
                            // Initialize Select2
                            $('.select2').select2({
                                placeholder: "Pilih jaminan",
                                minimumSelectionLength: 1 // Default minimum
                            });

                            // Function to update minimum selection based on tenant type
                            function updateMinimumSelection() {
                                const tenantType = $('#tipe_penyewa').val();
                                const minSelection = tenantType === 'pribadi' ? 3 : 1;

                                $('select[name="jaminan_pribadi[]"]').select2('destroy').select2({
                                    placeholder: tenantType === 'pribadi' ? "Pilih minimal 3 jaminan" : "Pilih jaminan",
                                    minimumSelectionLength: minSelection
                                });

                                // Update validation message if any
                                $('select[name="jaminan_pribadi[]"]').trigger('change');
                            }

                            // Tenant type change handler
                            $('#tipe_penyewa').on('change', updateMinimumSelection);

                            // Initialize with correct minimum
                            updateMinimumSelection();

                            // Custom validation for the form
                            $('form').on('submit', function(e) {
                                const tenantType = $('#tipe_penyewa').val();
                                const requiredMin = tenantType === 'pribadi' ? 3 : 1;
                                const selectedCount = $('select[name="jaminan_pribadi[]"]').val()?.length || 0;

                                if (selectedCount < requiredMin) {
                                    e.preventDefault();
                                    alert(tenantType === 'pribadi' ?
                                        'Anda harus memilih minimal 3 jaminan' :
                                        'Anda harus memilih minimal 1 jaminan');
                                    $('select[name="jaminan_pribadi[]"]').closest('.form-group').addClass('has-error');
                                }
                            });

                            // Real-time feedback
                            $('select[name="jaminan_pribadi[]"]').on('change', function() {
                                const tenantType = $('#tipe_penyewa').val();
                                const requiredMin = tenantType === 'pribadi' ? 3 : 1;
                                const selectedCount = $(this).val()?.length || 0;
                                const formGroup = $(this).closest('.form-group');

                                formGroup.toggleClass('has-error', selectedCount < requiredMin);
                                formGroup.find('.help-block').remove();

                                if (selectedCount < requiredMin) {
                                    const remaining = requiredMin - selectedCount;
                                    formGroup.append(
                                        `<span class="help-block text-danger">Pilih ${remaining} jaminan lagi</span>`
                                    );
                                }
                            });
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
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="fileKTP">Upload KTP <span class="text-danger">*</span></label>
                                    <div class="custom-file">
                                        <input type="file" name="file_ktp" class="custom-file-input" id="fileKTP" required>
                                        <label class="custom-file-label" for="fileKTP">Pilih file...</label>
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
                        <div class="">
                            <div class="form-group">
                                <label>Jaminan</label>
                                <select name="jaminan_pribadi[]" class="form-control select2" multiple>
                                    <?php foreach ($jaminan as $j): ?>
                                        <option placeholder="Pilih Jaminan" value="<?= $j['constants_id'] ?>"><?= $j['category_name'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                        </div>
                    </div>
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
                    <!-- <script>
            // Fungsi toggle form yang diperbaiki
            function toggleForm() {
              const jenis = document.getElementById('tipe_penyewa').value;
              const formPribadi = document.getElementById('form_sewa_pribadi');
              const formPerusahaan = document.getElementById('form_sewa_perusahaan');

              if (jenis === 'pribadi') {
                formPribadi.style.display = 'flex';
                formPerusahaan.style.display = 'none';

                // Reset dan validasi form perusahaan
                formPerusahaan.querySelectorAll('input, select').forEach(el => {
                  el.required = false;
                  if (el.tagName === 'INPUT') el.value = '';
                });

              } else {
                formPribadi.style.display = 'none';
                formPerusahaan.style.display = 'flex';

                // Reset dan validasi form pribadi
                formPribadi.querySelectorAll('input, select').forEach(el => {
                  el.required = false;
                  if (el.tagName === 'INPUT') el.value = '';
                });
              }
            }

            // Inisialisasi saat halaman dimuat
            document.addEventListener('DOMContentLoaded', () => {
              toggleForm();
              document.getElementById('tipe_penyewa').addEventListener('change', toggleForm);
            });
          </script> -->
                    <!-- Baris Item -->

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
                                        <th width="30%">Harga/Jam</th>
                                        <th width="10%"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <select name="item_name[]" class="form-control" required>
                                                <?php foreach ($products as $p): ?>
                                                    <option value="<?= $p['product_id'] ?>"><?= $p['product_name'] ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td><input type="number" name="qty_hrs[]" class="form-control" min="1" value="1" required></td>
                                        <td><input type="number" name="unit_price[]" class="form-control" value="" required></td>
                                        <td><button type="button" class="btn btn-danger btn-sm" disabled><i class="fa fa-times"></i></button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <button type="button" id="add_item" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Tambah Item
                        </button>

                        <script>
                            $(document).ready(function() {
                                // Function to toggle button visibility
                                function toggleAddItemButton() {
                                    const tipePenyewa = $('#tipe_penyewa').val();
                                    if (tipePenyewa === 'pribadi') {
                                        $('#add_item').hide();
                                    } else {
                                        $('#add_item').show();
                                    }
                                }

                                // Initial toggle when page loads
                                toggleAddItemButton();

                                // Toggle when selection changes
                                $('#tipe_penyewa').on('change', toggleAddItemButton);
                            });
                        </script>

                    </div>
                </div>


                <!-- Catatan -->
                <div class="row mb-4" style="margin-left: 0; margin-right:0;">
                    <div class="col-md-12" style="padding:0;">
                        <div class="form-group">
                            <label>Catatan</label>
                            <textarea name="invoice_note" class="form-control" rows="3"></textarea>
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