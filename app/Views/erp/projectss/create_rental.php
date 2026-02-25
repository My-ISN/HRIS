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
$ConstantsModel= new ConstantsModel();

$session      = \Config\Services::session();
$xin_system  = erp_company_settings();
$usession     = $session->get('sup_username');
$user_info    = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// List pelanggan
if ($user_info['user_type'] === 'company') {
    $customers = $UsersModel->where('user_type','customer')->orderBy('user_id','ASC')->findAll();
} else {
    $customers = [$user_info];
}

// List produk untuk item
if ($user_info['user_type'] === 'staff') {
    $products = $ProductsssModel->where('company_id',$user_info['company_id'])->orderBy('product_id','ASC')->findAll();
} else {
    $products = $ProductsssModel->where('company_id',$usession['sup_user_id'])->orderBy('product_id','ASC')->findAll();
}

// List jaminan
$jaminan = $ConstantsModel
    ->where('company_id', $user_info['user_type']==='staff' ? $user_info['company_id'] : $usession['sup_user_id'])
    ->where('type','guarantee')
    ->orderBy('constants_id','ASC')
    ->findAll();

$priceRanges = $laptopPriceModel->orderBy('min_qty','ASC')->findAll();

$xin_system = erp_company_settings();
?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/rentals-list')?>" class="mb-3 nav-link">
        <span class="sw-icon feather icon-layers"></span> <?= lang('Dashboard.left_projects')?>
      </a>
    </li>
    <li class="nav-item active">
      <a href="<?= site_url('erp/create-rental')?>" class="mb-3 nav-link">
        <span class="sw-icon fas fa-calendar-plus"></span> <?= lang('Inventory.xin_create_new_order')?>
      </a>
    </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-body">

        <?= form_open_multipart('erp/rentals/store', ['id'=>'rental-form','class'=>'form','autocomplete'=>'off'])?>

        <!-- Baris 1: Upload KTP + Order Number -->
<div class="container-fluid">
  <div class="card">
    <div class="card-body">
      <?= form_open_multipart('erp/rentals/store', ['id'=>'rental-form','class'=>'form','autocomplete'=>'off'])?>
      
      <!-- Baris 1: No Order, Customer, No WA -->
      <div class="row">
        <div class="col-md-4">
          <div class="form-group">
            <label><?= lang('Inventory.xin_order_number')?> <span class="text-danger">*</span></label>
            <input type="text" name="order_number" class="form-control" value="<?= esc($order_number)?>" readonly>
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-group">
            <label><?= lang('Inventory.xin_customer')?> <span class="text-danger">*</span></label>
            <select name="customer" class="form-control select_hrm" required>
              <?php foreach($customers as $c):?>
                <option value="<?= esc($c['user_id'])?>"><?= esc($c['first_name'].' '.$c['last_name'])?></option>
              <?php endforeach;?>
            </select>
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-group">
            <label>Nomor WhatsApp <span class="text-danger">*</span></label>
            <input type="tel" name="whatsapp" class="form-control" required>
          </div>
        </div>
      </div>

      <!-- Baris 2: Alamat KTP -->
      <div class="row">
        <div class="col-md-3">
          <div class="form-group">
            <label>Provinsi (KTP) <span class="text-danger">*</span></label>
            <select name="province_ktp" class="form-control select_hrm" required>
              <?php foreach($provinces as $prov):?>
                <option value="<?= $prov['id']?>"><?= $prov['name']?></option>
              <?php endforeach;?>
            </select>
          </div>
        </div>
        <div class="col-md-3">
          <div class="form-group">
            <label>Kabupaten (KTP) <span class="text-danger">*</span></label>
            <select name="regency_ktp" class="form-control select_hrm" required>
              <!-- Data kabupaten akan diisi via AJAX -->
            </select>
          </div>
        </div>
        <div class="col-md-3">
          <div class="form-group">
            <label>Kecamatan (KTP) <span class="text-danger">*</span></label>
            <select name="district_ktp" class="form-control select_hrm" required>
              <!-- Data kecamatan akan diisi via AJAX -->
            </select>
          </div>
        </div>
        <div class="col-md-3">
          <div class="form-group">
            <label>Desa (KTP) <span class="text-danger">*</span></label>
            <select name="village_ktp" class="form-control select_hrm" required>
              <!-- Data desa akan diisi via AJAX -->
            </select>
          </div>
        </div>
      </div>

      <!-- Baris 3: Alamat Saat Ini -->
      <div class="row">
        <div class="col-md-3">
          <div class="form-group">
            <label>Provinsi (Domisili) <span class="text-danger">*</span></label>
            <select name="province_current" class="form-control select_hrm" required>
              <?php foreach($provinces as $prov):?>
                <option value="<?= $prov['id']?>"><?= $prov['name']?></option>
              <?php endforeach;?>
            </select>
          </div>
        </div>
        <div class="col-md-3">
          <div class="form-group">
            <label>Kabupaten (Domisili) <span class="text-danger">*</span></label>
            <select name="regency_current" class="form-control select_hrm" required>
              <!-- Data kabupaten akan diisi via AJAX -->
            </select>
          </div>
        </div>
        <div class="col-md-3">
          <div class="form-group">
            <label>Kecamatan (Domisili) <span class="text-danger">*</span></label>
            <select name="district_current" class="form-control select_hrm" required>
              <!-- Data kecamatan akan diisi via AJAX -->
            </select>
          </div>
        </div>
        <div class="col-md-3">
          <div class="form-group">
            <label>Desa (Domisili) <span class="text-danger">*</span></label>
            <select name="village_current" class="form-control select_hrm" required>
              <!-- Data desa akan diisi via AJAX -->
            </select>
          </div>
        </div>
      </div>

      <!-- Baris 4: Tanggal, Durasi, Jaminan, Tipe -->
      <div class="row">
        <div class="col-md-3">
          <div class="form-group">
            <label><?= lang('Inventory.xin_invoice_date')?> <span class="text-danger">*</span></label>
            <input type="text" name="invoice_date" class="form-control date" required>
          </div>
        </div>
        <div class="col-md-2">
          <div class="form-group">
            <label><?= lang('Inventory.xin_due_days')?> <span class="text-danger">*</span></label>
            <input type="number" name="invoice_due_date" class="form-control" min="1" required>
          </div>
        </div>
        <div class="col-md-3">
          <div class="form-group">
            <label>Jaminan <span class="text-danger">*</span></label>
            <select name="jaminan[]" class="form-control select_hrm" multiple required>
              <?php foreach($jaminan as $j):?>
                <option value="<?= $j['constants_id']?>"><?= $j['category_name']?></option>
              <?php endforeach;?>
            </select>
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-group">
            <label>Tipe Penyewa <span class="text-danger">*</span></label>
            <select id="jenis_sewa" name="jenis_sewa" class="form-control" required>
              <option value="pribadi">Perorangan</option>
              <option value="perusahaan">Perusahaan</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Baris 5: Pribadi -->
      <div class="row" id="form_sewa_pribadi">
        <div class="col-md-8">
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
                <label>Upload KTP <span class="text-danger">*</span></label>
                <input type="file" name="file_ktp" class="form-control-file">
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-group">
            <label>Jaminan Tambahan</label>
            <select name="jaminan_tambahan" class="form-control select_hrm" multiple>
              <?php foreach($jaminan as $j):?>
                <option value="<?= $j['constants_id']?>"><?= $j['category_name']?></option>
              <?php endforeach;?>
            </select>
          </div>
        </div>
      </div>

      <!-- Baris 6: Perusahaan -->
      <div class="row" id="form_sewa_perusahaan" style="display:none;">
        <div class="col-md-8">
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
            <div class="col-md-3">
              <div class="form-group">
                <label>Upload NPWP <span class="text-danger">*</span></label>
                <input type="file" name="file_npwp" class="form-control-file">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label>Upload PO</label>
                <input type="file" name="file_po" class="form-control-file">
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Domisili Perusahaan</label>
                <input type="text" name="domisili" class="form-control">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>Jaminan</label>
                <select name="jaminan_perusahaan" class="form-control select_hrm" multiple>
                  <?php foreach($jaminan as $j):?>
                    <option value="<?= $j['constants_id']?>"><?= $j['category_name']?></option>
                  <?php endforeach;?>
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Baris 7: Item, Qty, Harga -->
      <div class="row">
        <div class="col-md-12">
          <div class="ci-item-values">
            <div class="row mb-2">
              <div class="col-md-5 font-weight-bold"><?= lang('Invoices.xin_title_item')?></div>
              <div class="col-md-2 font-weight-bold"><?= lang('Inventory.xin_product_qty')?></div>
              <div class="col-md-3 font-weight-bold"><?= lang('Invoices.xin_title_unit_price')?></div>
            </div>
            <!-- Item rows akan ditambahkan di sini -->
          </div>
          <button type="button" id="add-invoice-item" class="btn btn-sm btn-primary">
            <?= lang('Invoices.xin_title_add_item')?>
          </button>
        </div>
      </div>

      <!-- Baris 8: Catatan -->
      <div class="row mt-3">
        <div class="col-md-12">
          <div class="form-group">
            <label><?= lang('Invoices.xin_invoice_note')?></label>
            <textarea name="invoice_note" class="form-control" rows="3"></textarea>
          </div>
        </div>
      </div>

      <div class="text-right mt-4">
        <button type="submit" class="btn btn-primary"><?= lang('Main.xin_save')?></button>
      </div>
      
      <?= form_close()?>
    </div>
  </div>
</div>

<script>
// Script untuk toggle form pribadi/perusahaan
document.getElementById('jenis_sewa').addEventListener('change', function() {
  const type = this.value;
  document.getElementById('form_sewa_pribadi').style.display = type === 'pribadi' ? 'block' : 'none';
  document.getElementById('form_sewa_perusahaan').style.display = type === 'perusahaan' ? 'block' : 'none';
});

// Script untuk cascading dropdown wilayah
function setupCascadingDropdown(parentSelector, childSelector, url) {
  $(parentSelector).on('change', function() {
    const parentId = $(this).val();
    $.get(url + parentId, function(data) {
      $(childSelector).empty().append('<option value="">Loading...</option>');
      $(childSelector).select2({data: data});
    });
  });
}

setupCascadingDropdown('[name="province_ktp"]', '[name="regency_ktp"]', '<?= site_url('api/get_regencies/')?>');
// Tambahkan setup serupa untuk kecamatan dan desa
</script>