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
