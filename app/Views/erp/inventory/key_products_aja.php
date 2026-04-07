<?php 
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\ProductsModel;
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
	$category_info = $ConstantsModel->where('company_id', $user_info['company_id'])->where('type','product_category')->findAll();
	// $warehouse_info = $WarehouseModel->where('company_id', $user_info['company_id'])->orderBy('warehouse_id', 'ASC')->findAll();
} else {
	$category_info = $ConstantsModel->where('company_id', $usession['sup_user_id'])->where('type','product_category')->findAll();
	// $warehouse_info = $WarehouseModel->where('company_id', $usession['sup_user_id'])->orderBy('warehouse_id', 'ASC')->findAll();
}
/* Products view
*/
$get_animate = '';
?>
<?php if(in_array('product1',staff_role_resource()) || in_array('out_of_stock',staff_role_resource()) || in_array('expired_product',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if(in_array('product1',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
    <li class="nav-item active"> <a href="<?= site_url('erp/product-list-aja');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-command"></span>
      <?= lang('Inventory.xin_products');?>
      <div class="text-muted small">
        <?= lang('Main.xin_set_up');?>
        <?= lang('Inventory.xin_products');?>
      </div>
      </a> </li>
    <?php } ?>
    <?php if(in_array('out_of_stock',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/out-of-stock-products-aja');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-clipboard-list"></span>
      <?= lang('Inventory.xin_out_of_stock');?>
      <div class="text-muted small">
        <?= lang('Main.xin_set_up');?>
        <?= lang('Inventory.xin_out_of_stock');?>
      </div>
      </a> </li>
    <?php } ?>
    <?php if(in_array('expired_product',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/expired-products-aja');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-list-ul"></span>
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
      <?= form_open_multipart('erp/productss/add_product', $attributes, $hidden);?>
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
                          <?= lang('Nomor SKU');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Nomor SKU');?>" name="sku" type="text" value="">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="asset_name" class="control-label">
                          <?= lang('Judul');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Judul');?>" name="name" type="text" value="">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="category" class="control-label"><?= lang('Dashboard.xin_category');?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="category_name" placeholder="<?= lang('Dashboard.xin_category');?>" required>
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="asset_name" class="control-label">
                          <?= lang('GTIN');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('GTIN');?>" name="gtin" type="text" value="">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="asset_name" class="control-label">
                          <?= lang('Harga Referensi');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Harga Referensi');?>" name="reference_price" type="number" value="">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="sales_start_date" class="control-label">
                          <?= lang('Tanggal Mulai Penjualan');?> <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                          <input class="form-control date" placeholder="<?= lang('Tanggal Mulai Penjualan');?>" name="sales_start_date" type="text" value="">
                          <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                        </div>
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="weight" class="control-label">
                          <?= lang('Berat(g)');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Berat(g)');?>" name="weight" type="number" value="">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="length" class="control-label">
                          <?= lang('Panjang(cm)');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Panjang(cm)');?>" name="length" type="number" value="">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="width" class="control-label">
                          <?= lang('Lebar(cm)');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Lebar(cm)');?>" name="width" type="number" value="">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="height" class="control-label">
                          <?= lang('Tinggi(cm)');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Tinggi(cm)');?>" name="height" type="number" value="">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="product_code" class="control-label">
                          <?= lang('Kode Produk');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Kode Produk');?>" name="product_code" type="text" value="">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="sku_type" class="control-label">
                          <?= lang('Jenis SKU');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Jenis SKU');?>" name="sku_type" type="text" value="">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="spu_number" class="control-label">
                          <?= lang('Nomor SPU');?>
                          <span class="text-danger">*</span> </label>
                        <input class="form-control" placeholder="<?= lang('Nomor SPU');?>" name="spu_number" type="text" value="">
                      </div>
                    </div>
                    <div class="col-md-12">
                      <div class="form-group">
                        <label for="product_details">
                          <?= lang('Catatan SKU Gudang');?>
                        </label>
                        <textarea class="form-control editor" placeholder="<?= lang('Catatan SKU Gudang');?>" name="product_description" cols="30" rows="2"></textarea>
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
                      <span class="text-danger">*</span> </label>
                    <div class="custom-file">
                      <input type="file" class="custom-file-input" name="product_image">
                      <label class="custom-file-label">
                        <?= lang('Main.xin_choose_file');?>
                      </label>
                      <small>
                      <?= lang('Main.xin_company_file_type');?>
                      </small> </div>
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
        <div class="card-header-right"> <a  data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
          <?= lang('Main.xin_add_new');?>
          </a>
          <button type="button" class="btn waves-effect waves-light btn-info btn-sm m-0 ml-2" data-toggle="modal" data-target="#importExcelModal">
            <i data-feather="upload"></i> <?= lang('Import File');?>
          </button>
        </div>
        <?php } ?>
      </div>
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-striped table-bordered" id="xin_table">
            <thead>
              <tr>
                <th width="200"><?= lang('Judul');?></th>
                <th width="200"><?= lang('Nomor SKU');?></th>
                <th><?= lang('Kategori');?></th>
                <th><?= lang('Harga Referensi');?></th>
                <th><?= lang('Tanggal Mulai Penjualan');?></th>
                <th><?= lang('Jenis SKU');?></th>
                <th><?= lang('Kode Produk');?></th>
                <th><i class="far fa-calendar-alt small"></i>
                  <?= lang('Main.xin_created_at');?></th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Import Excel -->
<div class="modal fade" id="importExcelModal" tabindex="-1" role="dialog" aria-labelledby="importExcelModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="importExcelModalLabel"><?= lang('Import File');?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="<?= lang('Main.xin_close');?>">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form action="<?= site_url('erp/products/import');?>" method="post" enctype="multipart/form-data">
        <?= csrf_field();?>
        <div class="modal-body">
          <div class="form-group">
            <label for="file_excel"><?= lang('Plih File Excel');?></label>
            <input type="file" id="file_excel" name="file_excel" accept=".xls,.xlsx" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close');?></button>
          <button type="submit" class="btn btn-primary"><?= lang('Import');?></button>
        </div>
      </form>
    </div>
  </div>
</div>