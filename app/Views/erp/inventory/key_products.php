<?php 
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\ProductsssModel;
use App\Models\WarehouseModel;
use App\Models\ConstantsModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');

$UsersModel = new UsersModel();
$RolesModel = new RolesModel();   
$WarehouseModel = new WarehouseModel();
$ConstantsModel = new ConstantsModel();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if($user_info['user_type'] == 'staff'){
  $category_info = $ConstantsModel->where('company_id', $user_info['company_id'])->where('type','processor')->findAll();
  $ram_info = $ConstantsModel
    ->where('company_id', $user_info['user_type']=='staff'? $user_info['company_id'] : $usession['sup_user_id'])
    ->where('type','ram')
    ->orderBy('constants_id','ASC')
    ->findAll();
  $screen_info = $ConstantsModel
    ->where('company_id', $user_info['user_type']=='staff'? $user_info['company_id'] : $usession['sup_user_id'])
    ->where('type','ukuran_layar')
    ->orderBy('constants_id','ASC')
    ->findAll();
  $storage_info = $ConstantsModel
    ->where('company_id', $user_info['user_type']=='staff'? $user_info['company_id'] : $usession['sup_user_id'])
    ->where('type','storage')
    ->orderBy('constants_id','ASC')
    ->findAll();
    $processor_info = $ConstantsModel
    ->where('company_id', $user_info['user_type']=='staff'? $user_info['company_id'] : $usession['sup_user_id'])
    ->where('type','processor')
    ->orderBy('constants_id','ASC')
    ->findAll();
  $warehouse_info = $WarehouseModel->where('company_id', $user_info['company_id'])->orderBy('warehouse_id', 'ASC')->findAll();
} else {
  $category_info = $ConstantsModel->where('company_id', $usession['sup_user_id'])->where('type','product_category')->findAll();
  $ram_info = $ConstantsModel
    ->where('company_id', $user_info['user_type']=='staff'? $user_info['company_id'] : $usession['sup_user_id'])
    ->where('type','ram')
    ->orderBy('constants_id','ASC')
    ->findAll();
  $screen_info = $ConstantsModel
    ->where('company_id', $user_info['user_type']=='staff'? $user_info['company_id'] : $usession['sup_user_id'])
    ->where('type','ukuran_layar')
    ->orderBy('constants_id','ASC')
    ->findAll();
  $storage_info = $ConstantsModel
    ->where('company_id', $user_info['user_type']=='staff'? $user_info['company_id'] : $usession['sup_user_id'])
    ->where('type','storage')
    ->orderBy('constants_id','ASC')
    ->findAll();
  $warehouse_info = $WarehouseModel->where('company_id', $usession['sup_user_id'])->orderBy('warehouse_id', 'ASC')->findAll();
  $processor_info = $ConstantsModel
    ->where('company_id', $user_info['user_type']=='staff'? $user_info['company_id'] : $usession['sup_user_id'])
    ->where('type','processor')
    ->orderBy('constants_id','ASC')
    ->findAll();
}
/* Products view
*/
$get_animate = '';
?>
<?php if(in_array('product1',staff_role_resource()) || in_array('out_of_stock',staff_role_resource()) || in_array('expired_product',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if(in_array('product1',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
    <li class="nav-item active"> <a href="<?= site_url('erp/product-list');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-command"></span>
      <?= lang('Inventory.xin_laptops');?>
      <div class="text-muted small">
        <?= lang('Main.xin_set_up');?>
        <?= lang('Inventory.xin_laptops');?>
      </div>
      <script>
      document.addEventListener('DOMContentLoaded', function() {
        var input = document.getElementById('product_image');
        if(input){
          input.addEventListener('change', function(e){
            var fileName = e.target.files[0] ? e.target.files[0].name : '';
            var label = input.nextElementSibling;
            if(label && fileName){
              label.textContent = fileName;
            }
          });
        }
      });
      </script>
      </a> </li>
    <?php } ?>
    <?php if(in_array('out_of_stock',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/out-of-stock-products');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-clipboard-list"></span>
      <?= lang('Inventory.xin_out_of_stock');?>
      <div class="text-muted small">
        <?= lang('Main.xin_set_up');?>
        <?= lang('Inventory.xin_out_of_stock');?>
      </div>
      </a> </li>
    <?php } ?>
    <?php if(in_array('expired_product',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/expired-products');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-list-ul"></span>
      <?= lang('Inventory.xin_expired_products');?>
      <div class="text-muted small">
        <?= lang('Main.xin_set_up');?>
        <?= lang('Inventory.xin_expired_products');?>
      </div>
      </a> </li>
    <?php } ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<?php } ?>
<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <?php if(in_array('product2',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
    <div id="add_form" class="collapse add-form <?= $get_animate;?>" data-parent="#accordion" style="">
      <?php $attributes = array('name' => 'add_product', 'id' => 'xin-form', 'autocomplete' => 'off', 'class' => 'form');?>
      <?php $hidden = array('user_id' => 0);?>
      <?= form_open_multipart('erp/products/add_product', $attributes, $hidden);?>
      <div class="row">
        <div class="col-md-8">
          <div class="card mb-2">
            <div id="accordion">
              <div class="card-header">
                <h5>
                  <?= lang('Main.xin_add_new');?>
                  <?= lang('Inventory.xin_product');?>
                </h5>
                <div class="card-header-right"> <a  data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i>
                  <?= lang('Main.xin_hide');?>
                  </a> </div>
              </div>
              <div class="card-body">
                <div class="form-body">
                  <div class="row">
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="asset_name" class="control-label">
                          <?= lang('Inventory.xin_product_name');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Inventory.xin_product_name');?>" name="name" type="text" value="">
                      </div>
                    </div>
                    
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="ram">
                          <?= lang('Inventory.xin_ram');?>
                          <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" name="ram" data-plugin="select_hrm" data-placeholder="<?= lang('Inventory.xin_ram');?>">
                          <option value=""></option>
                          <?php foreach($ram_info as $_ram) {?>
                          <option value="<?= $_ram['category_name']?>">
                            <?= $_ram['category_name']?>
                          </option>
                          <?php } ?>
                        </select>
                      </div>
                    </div>
                    
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="product_qty">
                          Stok Awal <span class="text-danger">*</span>
                        </label>
                        <input class="form-control" placeholder="0" name="qty" type="number" value="">
                      </div>
                    </div>

                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="first_name">
                          Processor
                          <span class="text-danger">*</span> </label>
                        <select class="form-control" name="category" data-plugin="select_hrm" data-placeholder="Pilih Processor">
                          <option value=""></option>
                          <?php foreach($category_info as $proc): ?>
                            <option value="<?= $proc['category_name'] ?>">
                              <?= $proc['category_name'] ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                    </div>

                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="ram">
                          Storage
                          <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" name="storage" data-plugin="select_hrm" data-placeholder="Pilih Kapasitas">
                          <option value=""></option>
                          <?php foreach($storage_info as $_storage) {?>
                          <option value="<?= $_storage['category_name']?>">
                            <?= $_storage['category_name']?>
                          </option>
                          <?php } ?>
                        </select>
                      </div>
                    </div>

                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="price_group">
                          Group Harga Rental
                        </label>
                        <select class="form-control" name="price_group" data-plugin="select_hrm" data-placeholder="Pilih Group Harga">
                          <option value=""></option>
                          <?php foreach(($price_groups ?? []) as $grp) {?>
                          <option value="<?= esc($grp) ?>">
                            <?= esc($grp) ?>
                          </option>
                          <?php } ?>
                        </select>
                      </div>
                    </div>

                    <input type="hidden" name="screen_size" value="N/A">
                    <input type="hidden" name="purchase_price" value="0">
                    
                    <div class="col-md-12">
                      <div class="form-group">
                        <label for="product_details">
                          <?= lang('Inventory.xin_product_details');?>
                        </label>
                        <textarea class="form-control editor" placeholder="Catatan tambahan..." name="product_description" cols="30" rows="2"></textarea>
                      </div>
                    </div>

                    <div class="col-md-12 mt-3">
                      <h6 class="mb-3 border-bottom pb-2"><i class="feather icon-check-square"></i> Status Pengecekan Awal</h6>
                      <div class="row">
                        <?php 
                        // Fetch indicators directly if not passed from controller
                        $db = \Config\Database::connect();
                        $indikator_list = $db->table('mas_pengecekan')->get()->getResultArray();
                        foreach($indikator_list as $ind): 
                        ?>
                          <div class="col-md-4">
                            <div class="form-group mb-2">
                              <label class="text-muted mb-1" style="font-size: 13px;"><?= $ind['nama_pengecekan']; ?></label>
                              <select class="form-control form-control-sm" name="pengecekan[<?= $ind['kode_pengecekan']; ?>]">
                                <option value="baik">Ada / Kondisi Baik</option>
                                <option value="jelek">Jelek / Tidak Ada</option>
                              </select>
                            </div>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="card-footer text-right">
                <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="false">
                <?= lang('Main.xin_reset');?>
                </button>
                &nbsp;
                <button type="submit" class="btn btn-primary">
                <?= lang('Main.xin_save');?>
                </button>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card">
            <div class="card-header">
              <h5>
                <?= lang('Inventory.xin_product_image');?>
              </h5>
            </div>
            <div class="card-body py-2">
              <div class="row">
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="logo">
                      <?= lang('Main.xin_attachment');?>
                      <span class="text-danger">*</span>
                    </label>
                    <!-- Preview -->
                    <div id="img-preview-wrap" class="mb-2" style="display:none;text-align:center;">
                      <img id="img-preview" style="max-height:160px;max-width:100%;border-radius:8px;border:1px solid #dee2e6;object-fit:cover;">
                    </div>
                    <div class="custom-file">
                      <input type="file" class="custom-file-input" name="product_image" id="product_image" accept="image/*">
                      <label class="custom-file-label" for="product_image">
                        <?= lang('Main.xin_choose_file');?>
                      </label>
                      <small class="text-muted"><?= lang('Main.xin_company_file_type');?></small>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?= form_close(); ?>
    </div>
    <?php } ?>
    <div class="card user-profile-list">
      <div class="card-header">
        <h5>
          <?= lang('Main.xin_list_all');?>
          <?= lang('Inventory.xin_products');?>
        </h5>
        <?php if(in_array('product2',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
        <div class="card-header-right">
          <a  data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
            <?= lang('Main.xin_add_new');?>
          </a> </div>
        <?php } ?>
      </div>
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-striped table-bordered" id="xin_table">
            <thead>
              <tr>
                <th width="220"><?= lang('Inventory.xin_product_name');?></th>
                <th>Group Harga</th>
                <th><?= lang('Inventory.xin_processor');?></th>
                <th><?= lang('Inventory.xin_qty');?></th>
                <th><?= lang('Inventory.xin_ram');?></th>
                <th><?= lang('Inventory.xin_storage');?></th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Preview gambar saat pilih file di form tambah
document.getElementById('product_image') && document.getElementById('product_image').addEventListener('change', function() {
  var file = this.files[0];
  if (!file) return;
  var reader = new FileReader();
  reader.onload = function(e) {
    document.getElementById('img-preview').src = e.target.result;
    document.getElementById('img-preview-wrap').style.display = 'block';
    // update label
    var label = document.querySelector('label[for="product_image"]');
    if (label) label.textContent = file.name;
  };
  reader.readAsDataURL(file);
});

// Fallback gambar rusak di tabel list
document.querySelectorAll('#xin_table img').forEach(function(img) {
  img.onerror = function() {
    this.src = '<?= base_url("assets/images/placeholder.png") ?>';
  };
});
</script>

<!-- ══════════════════════════════════════════════════════════
     MODAL EDIT PRODUK
═══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="editProductModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-warning text-white">
        <h5 class="modal-title"><i class="feather icon-edit mr-1"></i> Edit Data Laptop</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>×</span></button>
      </div>
      <form id="edit-product-form" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="edit_record">
        <input type="hidden" name="token" id="edit-token">
        <div class="modal-body">
          <div class="row">

            <!-- Foto -->
            <div class="col-md-4 text-center mb-3">
              <img id="edit-img-preview" src="<?= base_url('assets/images/placeholder.png') ?>"
                   style="width:100%;height:180px;object-fit:cover;border-radius:10px;border:1px solid #dee2e6;margin-bottom:8px;">
              <label for="edit-product-image" class="btn btn-sm btn-outline-secondary btn-block">
                <i class="feather icon-camera mr-1"></i> Ganti Foto
              </label>
              <input type="file" id="edit-product-image" name="product_image" accept="image/*" style="display:none;">
              <small class="text-muted d-block mt-1" id="edit-img-filename">Kosongkan jika tidak ganti foto</small>
            </div>

            <!-- Fields -->
            <div class="col-md-8">
              <div class="row">
                <div class="col-md-12">
                  <div class="form-group">
                    <label class="font-weight-bold">Nama Laptop <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="edit-nama" class="form-control" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="font-weight-bold">Stok</label>
                    <input type="number" name="qty" id="edit-stok" class="form-control" min="0">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="font-weight-bold">Processor <span class="text-danger">*</span></label>
                    <select name="processor" id="edit-processor" class="form-control">
                      <?php foreach($category_info as $proc): ?>
                        <option value="<?= esc($proc['category_name']) ?>"><?= esc($proc['category_name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="font-weight-bold">RAM <span class="text-danger">*</span></label>
                    <select name="ram" id="edit-ram" class="form-control">
                      <?php foreach($ram_info as $_ram): ?>
                        <option value="<?= esc($_ram['category_name']) ?>"><?= esc($_ram['category_name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="font-weight-bold">Storage <span class="text-danger">*</span></label>
                    <select name="storage" id="edit-storage" class="form-control">
                      <?php foreach($storage_info as $_storage): ?>
                        <option value="<?= esc($_storage['category_name']) ?>"><?= esc($_storage['category_name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-12">
                  <div class="form-group">
                    <label class="font-weight-bold">Group Harga Rental</label>
                    <select name="price_group" id="edit-price-group" class="form-control">
                      <option value=""></option>
                      <?php foreach(($price_groups ?? []) as $grp): ?>
                        <option value="<?= esc($grp) ?>"><?= esc($grp) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-12">
                  <div class="form-group">
                    <label class="font-weight-bold">Catatan</label>
                    <textarea name="product_description" id="edit-catatan" class="form-control" rows="2"></textarea>
                  </div>
                </div>
              </div>
            </div>

          </div><!-- end row foto + fields -->

          <!-- Pengecekan -->
          <hr>
          <h6 class="mb-2"><i class="feather icon-check-square mr-1"></i> Indikator Pengecekan</h6>
          <div class="row" id="edit-pengecekan-wrap">
            <?php
            $db_edit = \Config\Database::connect();
            $edit_indikator = $db_edit->table('mas_pengecekan')->get()->getResultArray();
            foreach($edit_indikator as $ind): ?>
            <div class="col-md-4">
              <div class="form-group mb-2">
                <label class="text-muted mb-1" style="font-size:12px;"><?= esc($ind['nama_pengecekan']) ?></label>
                <select class="form-control form-control-sm" name="pengecekan[<?= $ind['kode_pengecekan'] ?>]"
                        data-kode="<?= $ind['kode_pengecekan'] ?>">
                  <option value="baik">✓ Ada / Kondisi Baik</option>
                  <option value="jelek">✗ Jelek / Tidak Ada</option>
                </select>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <!-- Hidden fields wajib untuk update_product -->
          <input type="hidden" name="screen_size" value="N/A">
          <input type="hidden" name="purchase_price" value="0">

        </div><!-- end modal-body -->
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-warning text-white" id="edit-save-btn">
            <i class="feather icon-save mr-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {

  // ── Buka modal edit - load data via AJAX ────────────────────────────
  $(document).on('click', '.btn-edit-product', function() {
    var rawId = $(this).data('id');
    var token = $(this).data('token');

    // Reset & tampilkan loading
    $('#edit-token').val(token);
    $('#edit-nama').val('');
    $('#edit-img-preview').attr('src', '<?= base_url("assets/images/placeholder.png") ?>');
    $('#edit-img-filename').text('Memuat data...');
    $('#edit-save-btn').prop('disabled', true);
    $('#editProductModal').modal('show');

    // Fetch data dari server pakai raw ID (aman untuk query string)
    $.getJSON('<?= site_url("erp/products/read_product") ?>?id=' + rawId, function(d) {
      if (d.error) { toastr.error(d.error); $('#editProductModal').modal('hide'); return; }

      $('#edit-token').val(d.token);
      $('#edit-nama').val(d.nama_laptop);
      $('#edit-stok').val(d.stok);
      $('#edit-catatan').val(d.catatan);

      // Foto
      $('#edit-img-preview').attr('src', d.gambar_url);
      $('#edit-img-filename').text('Kosongkan jika tidak ganti foto');
      $('#edit-product-image').val('');

      // Dropdown - cari match case-insensitive
      function setSelect(id, val) {
        if (!val) return;
        var valLow = val.toLowerCase().trim();
        var matched = false;
        // 1. Coba exact match dulu
        $('#' + id + ' option').each(function() {
          if ($(this).val().toLowerCase().trim() === valLow) {
            $(this).prop('selected', true);
            matched = true;
          }
        });
        // 2. Jika tidak match, coba contains (DB value ada di dalam option)
        if (!matched) {
          $('#' + id + ' option').each(function() {
            var optLow = $(this).val().toLowerCase().trim();
            if (optLow.includes(valLow) || valLow.includes(optLow)) {
              $(this).prop('selected', true);
              matched = true;
              return false; // break
            }
          });
        }
      }
      setSelect('edit-processor', d.procesor);
      setSelect('edit-ram', d.ram);
      setSelect('edit-storage', d.hardisk);
      setSelect('edit-price-group', d.price_group);

      // Pengecekan
      $('#edit-pengecekan-wrap select').each(function() {
        var kode = $(this).data('kode');
        $(this).val((d.kode_pengecekan || '').indexOf(kode) !== -1 ? 'baik' : 'jelek');
      });

      $('#edit-save-btn').prop('disabled', false);
    }).fail(function() {
      toastr.error('Gagal memuat data');
      $('#editProductModal').modal('hide');
    });
  });

  // ── Preview foto saat ganti ──────────────────────────────────────────
  $('#edit-product-image').on('change', function() {
    var file = this.files[0];
    if (!file) return;
    $('#edit-img-filename').text(file.name);
    var reader = new FileReader();
    reader.onload = function(e) { $('#edit-img-preview').attr('src', e.target.result); };
    reader.readAsDataURL(file);
  });

  // ── Submit form edit via AJAX multipart ─────────────────────────────
  $('#edit-product-form').on('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);
    $('#edit-save-btn').prop('disabled', true).html('<i class="feather icon-loader mr-1"></i> Menyimpan...');

    $.ajax({
      url: '<?= site_url("erp/products/update_product") ?>',
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      success: function(res) {
        if (res.error && res.error !== '') {
          toastr.error(res.error);
        } else {
          toastr.success(res.result || 'Data berhasil diperbarui');
          $('#editProductModal').modal('hide');
          // Reload datatable
          $('#xin_table').DataTable().ajax.reload(null, false);
        }
        $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
        $('#edit-save-btn').prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan Perubahan');
      },
      error: function() {
        toastr.error('Terjadi kesalahan, coba lagi');
        $('#edit-save-btn').prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan Perubahan');
      }
    });

    // Gambar dihandle langsung di update_product
  });

});
</script>
