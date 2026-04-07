<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\ProductsModel;

$SystemModel   = new SystemModel();
$UsersModel    = new UsersModel();
$LanguageModel = new LanguageModel();
$ProductsModel = new ProductsModel();

$session   = \Config\Services::session();
$usession  = $session->get('sup_username');
$router    = service('router');
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user       = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$locale     = service('request')->getLocale();

// Ambil semua produk untuk dropdown
$products = $ProductsModel->orderBy('product_name','ASC')->findAll();
?>

<?php if(in_array('invoice2', staff_role_resource()) || in_array('invoice_payments', staff_role_resource()) || in_array('invoice_calendar', staff_role_resource()) || in_array('tax_type1', staff_role_resource()) || $user_info['user_type'] == 'company') : ?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if(in_array('invoice2', staff_role_resource()) || $user_info['user_type'] == 'company') : ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/invoices-list'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon feather icon-calendar"></span>
        <?= lang('Invoices.xin_billing_invoices'); ?>
        <div class="text-muted small"><?= lang('Main.xin_set_up'); ?> <?= lang('Dashboard.xin_invoices_title'); ?></div>
      </a>
    </li>
    <?php endif; ?>
    <?php if(in_array('invoice_calendar', staff_role_resource()) || $user_info['user_type'] == 'company') : ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/invoice-calendar'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-calendar-plus"></span>
        <?= lang('Dashboard.xin_acc_calendar'); ?>
        <div class="text-muted small"><?= lang('Dashboard.xin_invoice_calendar'); ?></div>
      </a>
    </li>
    <?php endif; ?>
    <?php if(in_array('invoice_payments', staff_role_resource()) || $user_info['user_type'] == 'company') : ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/invoice-payments-list'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-money-check-alt"></span>
        <?= lang('Dashboard.xin_acc_invoice_payments'); ?>
        <div class="text-muted small"><?= lang('Main.xin_view'); ?> <?= lang('Dashboard.xin_acc_invoice_payments'); ?></div>
      </a>
    </li>
    <?php endif; ?>
    <?php if(in_array('tax_type1', staff_role_resource()) || $user_info['user_type'] == 'company') : ?>
    <li class="nav-item active">
      <a href="<?= site_url('erp/bundling'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-tasks"></span>
        <?= lang('Inventory.xin_bundling'); ?>
        <div class="text-muted small"><?= lang('Main.xin_add'); ?> <?= lang('Inventory.xin_bundling'); ?></div>
      </a>
    </li>
    <?php endif; ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<?php endif; ?>

<div class="row m-b-1 animated fadeInRight">
  <?php if(in_array('tax_type2', staff_role_resource()) || $user_info['user_type'] == 'company') : ?>
  <div class="col-md-4">
    <div class="card">
      <div class="card-header with-elements">
        <span class="card-header-title mr-2"><strong><?= lang('Main.xin_add_new'); ?></strong> <?= lang('Inventory.xin_bundling'); ?></span>
      </div>
      <div class="card-body">
        <?php $attributes = ['name' => 'add_bundling', 'id' => 'xin-form', 'autocomplete' => 'off']; ?>
        <?php $hidden = ['user_id' => 0]; ?>
        <?= form_open('erp/typess/add_bundling', $attributes, $hidden); ?>

        <div class="form-group">
          <label for="field_one"><?= lang('Product 1'); ?> <span class="text-danger">*</span></label>
          <select class="form-control select_hrm" name="field_one" id="field_one" data-plugin="select_hrm" data-placeholder="<?= lang('Product 1'); ?>">
            <option value=""></option>
            <?php foreach($products as $product) : ?>
            <option value="<?= $product['product_id']; ?>"><?= esc($product['product_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="field_two"><?= lang('Product 2'); ?> <span class="text-danger">*</span></label>
          <select class="form-control select_hrm" name="field_two" id="field_two" data-plugin="select_hrm" data-placeholder="<?= lang('Product 2'); ?>">
            <option value=""></option>
            <?php foreach($products as $product) : ?>
            <option value="<?= $product['product_id']; ?>"><?= esc($product['product_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="card-footer text-right">
        <button type="submit" class="btn btn-primary"><?= lang('Main.xin_save'); ?></button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
  <?php $colmdval = 'col-md-8'; ?>
  <?php else : ?>
  <?php $colmdval = 'col-md-12'; ?>
  <?php endif; ?>

  <div class="<?= $colmdval; ?>">
    <div class="card user-profile-list">
      <div class="card-header with-elements">
        <span class="card-header-title mr-2"><strong><?= lang('Main.xin_list_all'); ?></strong> <?= lang('Inventory.xin_bundling'); ?></span>
      </div>
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-striped table-bordered" id="xin_table">
            <thead>
              <tr>
                <th><?= lang('Product 1'); ?></th>
                <th><?= lang('Product 2'); ?></th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
