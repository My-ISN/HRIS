<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\SuppliersModel;
use App\Models\ProductsModel;
use App\Models\ConstantsModel; 

$UsersModel       = new UsersModel();
$SystemModel      = new SystemModel();
$LanguageModel    = new LanguageModel();
$SuppliersModel   = new SuppliersModel();
$ProductsModel    = new ProductsModel();
$ConstantsModel   = new ConstantsModel();

$session     = \Config\Services::session();
$usession    = $session->get('sup_username');
$router      = service('router');
$xin_system  = erp_company_settings();
$user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$locale      = service('request')->getLocale();

// Data jaminan (guarantee) berdasarkan tipe user
if($user_info['user_type'] == 'staff'){
  $jaminan = $ConstantsModel->where('company_id', $user_info['company_id'])
             ->where('type','guarantee')
             ->orderBy('constants_id', 'ASC')->findAll();
} else {
  $jaminan = $ConstantsModel->where('company_id', $usession['sup_user_id'])
             ->where('type','guarantee')
             ->orderBy('constants_id', 'ASC')->findAll();
}

// Bagian field customer:
// Jika user adalah superadmin, ambil semua customer,
// kalau tidak, hanya tampilkan data user yang login.
if($user_info['user_type'] == 'company'){
    $customers = $UsersModel->where('user_type','customer')
                  ->orderBy('user_id', 'ASC')
                  ->findAll();
} else {
    $customers = [$user_info];
}

// Data tambahan untuk produk dan tax
if($user_info['user_type'] == 'staff'){
    $products  = $ProductsModel->where('company_id', $user_info['company_id'])
                  ->orderBy('product_id', 'ASC')->findAll();
    $tax_types = $ConstantsModel->where('company_id', $user_info['company_id'])
                  ->where('type','tax_type')->findAll();
} else {
    $products  = $ProductsModel->where('company_id', $usession['sup_user_id'])
                  ->orderBy('product_id', 'ASC')->findAll();
    $tax_types = $ConstantsModel->where('company_id', $usession['sup_user_id'])
                  ->where('type','tax_type')->findAll();
}

$xin_system = erp_company_settings();
?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable"> 
      <a href="<?= site_url('erp/stock-orders');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span> 
        <span class="sw-icon feather icon-calendar"></span>
        <?= lang('Inventory.xin_sales_order');?>
        <div class="text-muted small">
          <?= lang('Main.xin_set_up');?> <?= lang('Inventory.xin_sales_order');?>
        </div>
      </a>
    </li>
    <li class="nav-item active"> 
      <a href="<?= site_url('erp/create-order');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span> 
        <span class="sw-icon fas fa-calendar-plus"></span>
        <?= lang('Inventory.xin_create_new_order');?>
        <div class="text-muted small">
          <?= lang('Inventory.xin_create_new_order');?>
        </div>
      </a>
    </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header with-elements"> 
        <span class="card-header-title mr-2">
          <strong><?= lang('Inventory.xin_create_new_order');?></strong>
        </span> 
      </div>
      <div class="card-body" aria-expanded="true">
        <div class="row m-b-1">
          <div class="col-md-12">
            <?php 
              $attributes = array('name' => 'new_order', 'id' => 'xin-form', 'autocomplete' => 'off', 'class' => 'form');
              $hidden = array('user_id' => 0);
              echo form_open('erp/orders/create_new_order', $attributes, $hidden);
            ?>
            <?php $inv_info = generate_random_employeeid(); ?>
            <div class="bg-white">
              <div class="box-block">
                <!-- Row pertama: Order Number dan Upload KTP -->
                <div class="row">
                  <!-- Field Upload KTP dengan Preview -->
                  <div class="col-md-4">
                    <div class="form-group">
                      <label for="file_ktp">Foto KTP <small>(Maks. 2MB, format JPEG/PNG)</small></label>
                      <div class="custom-file">
                        <input type="file" class="custom-file-input" name="file_ktp" id="file_ktp" accept="image/*">
                        <label class="custom-file-label" for="file_ktp">Pilih File KTP</label>
                      </div>
                      <small class="form-text text-muted mt-2">Pastikan gambar jelas dan seluruh bagian KTP terlihat.</small>
                    </div>
                    <!-- Container untuk Preview -->
                    <div class="preview-container" style="width:200px; height:150px; border:1px solid #ccc; overflow:hidden; margin-top:10px; position: relative;">
                      <img id="preview_ktp" src="" alt="Preview KTP" style="width:100%; height:100%; object-fit: cover; display:none;">
                    </div>
                  </div>
                  <!-- Ruang kosong untuk memperbaiki tampilan -->
                  <div class="col-md-6"></div>
                </div>

                <!-- Order Number (readonly) -->
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="order_number"><?= lang('Inventory.xin_order_number');?> <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-file-invoice"></i></span>
                      </div>
                      <input class="form-control" placeholder="<?= lang('Inventory.xin_order_number');?>"
                             name="order_number" type="text" value="<?= $inv_info;?>" readonly>
                    </div>
                  </div>
                </div>

                <!-- Row kedua: Customer, Tanggal Sewa, Lama Sewa -->
                <div class="row">
                  <!-- Field Customer -->
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="customer"><?= lang('Inventory.xin_customer');?> <span class="text-danger">*</span></label>
                      <select class="form-control" name="customer" data-plugin="select_hrm" data-placeholder="<?= lang('Inventory.xin_choose_customer');?>">
                        <option value=""><?= lang('Inventory.xin_choose_customer');?></option>
                        <?php foreach($customers as $customer) { ?>
                          <option value="<?php echo $customer['user_id']; ?>">
                            <?php echo $customer['first_name'].' '.$customer['last_name']; ?>
                          </option>
                        <?php } ?>
                      </select>
                    </div>
                  </div>
                  <!-- Tanggal Sewa (Invoice Date) -->
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="invoice_date">Tanggal Sewa <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <input class="form-control date" placeholder="Tanggal Sewa" name="invoice_date" type="text" value="">
                        <div class="input-group-append">
                          <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                        </div>
                      </div>
                    </div>
                  </div>
                  <!-- Lama Sewa (Invoice Due Date) -->
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="invoice_due_date">Lama Sewa (dalam hari) <span class="text-danger">*</span></label>
                      <input class="form-control" placeholder="Lama Sewa (dalam hari)" name="invoice_due_date" type="number" value="">
                    </div>
                  </div>
                </div>

                <!-- Dropdown Pilihan Tipe Sewa dengan onchange -->
                <div class="row">
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="tipe_sewa">Tipe Sewa</label>
                      <select class="form-control" name="tipe_sewa" id="tipe_sewa" onchange="handleSewaChange()" data-plugin="select_hrm" data-placeholder="Pilih Tipe Sewa">
                        <option value="">Pilih Tipe Sewa</option>
                        <option value="pribadi">Sewa Pribadi</option>
                        <option value="perusahaan">Sewa Perusahaan</option>
                      </select>
                    </div>
                  </div>
                </div>

                <!-- Form Sewa Pribadi -->
                <div id="form_sewa_pribadi" style="display:none;">
                  <div class="row">
                    <div class="col-md-3">
                      <div class="form-group">
                        <label for="nik_pribadi">NIK</label>
                        <input type="text" class="form-control" name="nik_pribadi" id="nik_pribadi" placeholder="NIK">
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="form-group">
                        <label for="no_hp_pribadi">No HP</label>
                        <input type="text" class="form-control" name="no_hp_pribadi" id="no_hp_pribadi" placeholder="No HP">
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="form-group">
                        <label for="keperluan_pribadi">Keperluan</label>
                        <input type="text" class="form-control" name="keperluan_pribadi" id="keperluan_pribadi" placeholder="Keperluan Sewa">
                      </div>
                    </div>
                  </div>
                  <div class="row">
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="alamat_pribadi">Alamat</label>
                        <input type="text" class="form-control" name="alamat_pribadi" id="alamat_pribadi" placeholder="Alamat Lengkap">
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="jaminan_pribadi">Jaminan</label>
                        <select class="form-control" name="jaminan_pribadi[]" multiple data-plugin="select_hrm" data-placeholder="Pilih Jaminan">
                          <?php foreach($jaminan as $item) { ?>
                            <option value="<?php echo $item['constants_id']; ?>">
                              <?php echo $item['category_name']; ?>
                            </option>
                          <?php } ?>
                        </select>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Form Sewa Perusahaan -->
                <div id="form_sewa_perusahaan" style="display:none;">
                  <div class="row">
                    <div class="col-md-3">
                      <div class="form-group">
                        <label for="npwp_perusahaan">NPWP</label>
                        <input type="text" class="form-control" name="npwp_perusahaan" id="npwp_perusahaan" placeholder="NPWP">
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="form-group">
                        <label for="nik_perusahaan">NIK</label>
                        <input type="text" class="form-control" name="nik_perusahaan" id="nik_perusahaan" placeholder="NIK">
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="form-group">
                        <label for="no_hp_perusahaan">No HP</label>
                        <input type="text" class="form-control" name="no_hp_perusahaan" id="no_hp_perusahaan" placeholder="No HP">
                      </div>
                    </div>
                  </div>
                  <div class="row">
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="alamat_perusahaan">Alamat</label>
                        <input type="text" class="form-control" name="alamat_perusahaan" id="alamat_perusahaan" placeholder="Alamat Lengkap">
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="jaminan_perusahaan">Jaminan</label>
                        <select class="form-control" name="jaminan_perusahaan[]" multiple data-plugin="select_hrm" data-placeholder="Pilih Jaminan">
                          <?php foreach($jaminan as $item) { ?>
                            <option value="<?php echo $item['constants_id']; ?>">
                              <?php echo $item['category_name']; ?>
                            </option>
                          <?php } ?>
                        </select>
                      </div>
                    </div>
                  </div>
                </div>

                <hr>
                <!-- Daftar Item -->
                <div class="row">
                  <div class="col-md-12">
                    <div class="form-group">
                      <div class="ci-item-values">
                        <div data-repeater-list="items">
                          <div data-repeater-item="">
                            <div class="row item-row">
                              <div class="form-group mb-1 col-sm-12 col-md-5">
                                <label for="item_name"><?= lang('Invoices.xin_title_item');?></label><br>
                                <select class="form-control item_name" name="item_name[]" data-plugin="select_hrm" data-placeholder="<?= lang('Inventory.xin_choose_item');?>">
                                  <option value=""></option>
                                  <?php foreach($products as $product) { ?>
                                    <option value="<?php echo $product['product_id']; ?>" item-price="<?php echo $product['purchase_price']; ?>">
                                      <?php echo $product['product_name']; ?>
                                    </option>
                                  <?php } ?>
                                </select>
                              </div>
                              <div class="form-group mb-1 col-sm-12 col-md-2">
                                <label for="qty_hrs" class="cursor-pointer"><?= lang('Inventory.xin_product_qty');?></label><br>
                                <input type="text" class="form-control qty_hrs" name="qty_hrs[]" id="qty_hrs" value="1">
                              </div>
                              <div class="skin skin-flat form-group mb-1 col-sm-12 col-md-2">
                                <label for="unit_price"><?= lang('Invoices.xin_title_unit_price');?></label><br>
                                <input class="form-control unit_price" type="text" name="unit_price[]" value="0" id="unit_price" />
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                      <div id="item-list"></div>
                      <div class="form-group overflow-hidden1">
                        <div class="col-xs-12">
                          <button type="button" data-repeater-create="" class="btn btn-sm btn-primary" id="add-invoice-item">
                            <?= lang('Invoices.xin_title_add_item');?>
                          </button>
                        </div>
                      </div>
                      <div class="form-group col-xs-12 mb-2 file-repeaters"></div>
                      <div class="row">
                        <div class="col-lg-12">
                          <label for="invoice_note"><?= lang('Invoices.xin_invoice_note');?></label>
                          <textarea name="invoice_note" class="form-control"></textarea>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <!-- Invoice Footer (kosongkan atau sesuaikan) -->
                <div id="invoice-footer"></div>
              </div><!-- end box-block -->
            </div><!-- end bg-white -->
          </div><!-- end col-md-12 -->
        </div><!-- end row -->
      </div><!-- end card-body -->
      <div class="card-footer text-right">
        <button type="submit" name="invoice_submit" class="btn btn-primary pull-right my-1" style="margin-right: 5px;">
          <?= lang('Invoices.xin_create_new_invoices');?>
        </button>
      </div>
      <?php echo form_close(); ?>
    </div><!-- end card -->
  </div><!-- end col-md-12 -->
</div>

<!-- SCRIPT UNTUK MENAMPILKAN/MENYEMBUNYIKAN FORM SEWA PRIBADI / PERUSAHAAN DAN PREVIEW FOTO KTP -->
<script>
  function handleSewaChange() {
    const tipeSewa = document.getElementById('tipe_sewa').value;
    const formPribadi = document.getElementById('form_sewa_pribadi');
    const formPerusahaan = document.getElementById('form_sewa_perusahaan');

    if (tipeSewa === 'pribadi') {
      formPribadi.style.display = 'block';
      formPerusahaan.style.display = 'none';
    } else if (tipeSewa === 'perusahaan') {
      formPribadi.style.display = 'none';
      formPerusahaan.style.display = 'block';
    } else {
      formPribadi.style.display = 'none';
      formPerusahaan.style.display = 'none';
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    handleSewaChange();

    // Preview file KTP
    const fileInput = document.getElementById('file_ktp');
    const preview = document.getElementById('preview_ktp');

    fileInput.addEventListener('change', function() {
      const file = this.files[0];
      if (file) {
        if (file.size > 2 * 1024 * 1024) {
          alert("Ukuran file melebihi 2MB.");
          this.value = ''; // Reset input
          preview.setAttribute('src', '');
          preview.style.display = 'none';
          return;
        }

        if (!['image/jpeg', 'image/png'].includes(file.type)) {
          alert("Format file harus JPEG atau PNG.");
          this.value = '';
          preview.setAttribute('src', '');
          preview.style.display = 'none';
          return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
          preview.setAttribute('src', e.target.result);
          preview.style.display = 'block';
        }
        reader.readAsDataURL(file);
      } else {
        preview.setAttribute('src', '');
        preview.style.display = 'none';
      }
    });
  });
</script>
