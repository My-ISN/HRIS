<?php

use App\Models\SystemModel;
use App\Models\UsersModel;

use App\Models\LanguageModel;
use App\Models\SuppliersModel;
use App\Models\ProductsModel;
use App\Models\ConstantsModel;

$UsersModel = new UsersModel();
$SystemModel = new SystemModel();
$LanguageModel = new LanguageModel();
$SuppliersModel = new SuppliersModel();
$ConstantsModel = new ConstantsModel();
$ProductsModel = new ProductsModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');
$xin_system = erp_company_settings();
$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$locale = service('request')->getLocale();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$employees = $UsersModel->where('user_type', 'staff')->findAll();
if ($user_info['user_type'] == 'staff') {
  $suppliers = $SuppliersModel->where('company_id', $user_info['company_id'])->orderBy('supplier_id', 'ASC')->findAll();
  $products = $ProductsModel->orderBy('id', 'ASC')->findAll();
  $tax_types = $ConstantsModel->where('company_id', $user_info['company_id'])->where('type', 'tax_type')->findAll();
} else {
  $suppliers = $SuppliersModel->where('company_id', $usession['sup_user_id'])->orderBy('supplier_id', 'ASC')->findAll();
  $products = $ProductsModel->orderBy('id', 'ASC')->findAll();
  $tax_types = $ConstantsModel->where('company_id', $usession['sup_user_id'])->where('type', 'tax_type')->findAll();
}
$xin_system = erp_company_settings();
// payment method
$payment_method = $ConstantsModel->where('type', 'payment_method')->orderBy('constants_id', 'ASC')->findAll();
?>
<?php
// Create Invoice Page
?>
<?php $get_animate = ''; ?>
<?php if (in_array('purchases1', staff_role_resource()) || in_array('purchases2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
  <div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
      <?php if (in_array('purchases1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/stock-purchases'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
            <?= lang('Inventory.xin_offerrings'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_set_up'); ?>
              <?= lang('Inventory.xin_offerrings'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('purchases2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item active"> <a href="<?= site_url('erp/create-purchase'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-calendar-plus"></span>
            <?= lang('Inventory.xin_new_offerring'); ?>
            <div class="text-muted small">
              <?= lang('Inventory.xin_new_offerring'); ?>
            </div>
          </a> </li>
      <?php } ?>
    </ul>
  </div>
  <hr class="border-light m-0 mb-3">
<?php } ?>
<div class="row <?php echo $get_animate; ?>">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header with-elements"> <span class="card-header-title mr-2"><strong>
            <?= lang('Inventory.xin_new_offerring'); ?>
          </strong></span> </div>
      <div class="card-body" aria-expanded="true" style="">
        <div class="row m-b-1">
          <div class="col-md-12">
            <?php $attributes = array('name' => 'new_purchase', 'id' => 'xin-form', 'autocomplete' => 'off', 'class' => 'form'); ?>
            <?php $hidden = array('user_id' => 0); ?>
            <?php echo form_open('erp/purchases/create_new_purchase', $attributes, $hidden); ?>
            <?php $inv_info = generate_random_employeeid(); ?>
            <div class="bg-white">
              <div class="box-block">
                <div class="row">
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="purchase_number">
                        <?= lang('Inventory.xin_offerring_number'); ?> <span class="text-danger">*</span>
                      </label>
                      <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-file-invoice"></i></span></div>
                        <input class="form-control" placeholder="<?= lang('Inventory.xin_offerring_number'); ?>" name="purchase_number" type="text" value="<?= $inv_info; ?>">
                      </div>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="client_name">
                        Nama Client <span class="text-danger">*</span>
                      </label>
                      <input type="text" class="form-control" name="client_name" placeholder="Nama Client" required>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="client_company">
                        Nama Perusahaan
                      </label>
                      <input type="text" class="form-control" name="client_company" placeholder="Nama Perusahaan (opsional)">
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="purchase_date">
                        <?= lang('Inventory.xin_offerring_date'); ?> <span class="text-danger">*</span>
                      </label>
                      <div class="input-group">
                        <input class="form-control date" placeholder="<?= lang('Inventory.xin_offerring_date'); ?>" name="purchase_date" type="text" value="">
                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="offering_creator">
                        <?= lang('Inventory.xin_offerring_creator'); ?> <span class="text-danger">*</span>
                      </label>
                      <select class="form-control" name="offering_creator" data-plugin="select_hrm" data-placeholder="<?= lang('Inventory.xin_choose_creator'); ?>">
                        <option value=""><?= lang('Inventory.xin_choose_creator'); ?></option>
                        <?php foreach ($employees as $employee): ?>
                          <option value="<?= $employee['user_id']; ?>">
                            <?= esc($employee['first_name'] . ' ' . $employee['last_name']); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                </div>
                <hr>
                <div class="row">
                  <div class="col-md-12">
                    <div class="form-group">
                      <div id="items-container">
                        <div class="row item-row" data-item-row>
                          <div class="form-group mb-1 col-sm-12 col-md-3">
                            <label>
                              <?= lang('Invoices.xin_title_item'); ?>
                            </label>
                            <br>
                            <select class="form-control ppitem-select" name="item_name[]" data-plugin="select_hrm" data-placeholder="<?= lang('Inventory.xin_choose_item'); ?>">
                              <option value=""></option>
                              <?php foreach ($laptops as $laptop): ?>
                                <option value="<?= esc($laptop['kode_laptop']) ?>">
                                  <?= esc($laptop['nama_laptop']) ?> (<?= esc($laptop['kode_laptop']) ?>)
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="form-group mb-1 col-sm-6 col-md-2">
                            <label class="cursor-pointer">
                              <?= lang('Inventory.xin_product_qty'); ?>
                            </label>
                            <br>
                            <input type="number" class="form-control ppqty-input" name="qty_hrs[]" value="1" min="1" style="min-width:80px;">
                          </div>
                          <div class="form-group mb-1 col-sm-6 col-md-2">
                            <label>Tipe Harga</label>
                            <br>
                            <select class="form-control pptype-select" name="price_type[]">
                              <option value="harian">Harian</option>
                              <option value="bulanan">Bulanan</option>
                            </select>
                          </div>
                          <div class="skin skin-flat form-group mb-1 col-sm-6 col-md-2">
                            <label>
                              <?= lang('Invoices.xin_title_unit_price'); ?>
                            </label>
                            <br>
                            <input type="text" class="form-control ppprice-input" name="unit_price[]" placeholder="0" inputmode="numeric">
                          </div>
                          <div class="form-group mb-1 col-sm-6 col-md-2">
                            <label>
                              <?= lang('Invoices.xin_subtotal'); ?>
                            </label>
                            <input type="text" class="form-control ppsubtotal-display" readonly name="sub_total_item[]" value="0">
                          </div>
                          <div class="form-group col-sm-12 col-md-1 text-xs-center mt-2">
                            <label>&nbsp;</label>
                            <br>
                            <button type="button" class="btn icon-btn btn-sm btn-outline-secondary waves-effect waves-light ppremove-btn" disabled>
                              <span class="fa fa-trash"></span>
                            </button>
                          </div>
                        </div>
                      </div>
                      <div class="form-group overflow-hidden1">
                        <div class="col-xs-12">
                          <button type="button" class="btn btn-sm btn-primary" id="add-invoice-item">
                            <?= lang('Invoices.xin_title_add_item'); ?>
                          </button>
                        </div>
                      </div>
                      <?php $sc_show = $xin_system['default_currency_symbol']; ?>
                      <input type="hidden" class="items-sub-total" name="items_sub_total" value="0" />
                      <div class="row">
                        <div class="col-md-6 col-sm-12 text-xs-center text-md-left">&nbsp; </div>
                        <div class="col-md-6 col-sm-12">
                          <div class="table-responsive">
                            <table class="table">
                              <tbody>
                                <tr>
                                  <td><?= lang('Invoices.xin_subtotal'); ?></td>
                                  <td class="text-xs-right"><?php echo $sc_show; ?><span class="sub_total">0</span></td>
                                </tr>
                                <tr>
                                  <td colspan="2" style="border-bottom:1px solid #dddddd; padding:0px !important; text-align:left">
                                    <table class="table table-bordered">
                                      <thead>
                                        <tr>
                                          <th width="30%" style="border-bottom:1px solid #dddddd; text-align:left"><?= lang('Invoices.xin_discount_type'); ?></th>
                                          <th style="border-bottom:1px solid #dddddd; text-align:center"><?= lang('Invoices.xin_discount'); ?></th>
                                          <th style="border-bottom:1px solid #dddddd; text-align:left"><?= lang('Invoices.xin_discount_amount'); ?></th>
                                        </tr>
                                      </thead>
                                      <tbody>
                                        <tr>
                                          <td>
                                            <div class="form-group">
                                              <select name="discount_type" class="form-control discount_type">
                                                <option value="1">
                                                  <?= lang('Invoices.xin_flat'); ?>
                                                </option>
                                                <option value="2">
                                                  <?= lang('Invoices.xin_percent'); ?>
                                                </option>
                                              </select>
                                            </div>
                                          </td>
                                          <td align="right">
                                            <div class="form-group">
                                              <input style="text-align:right" type="text" name="discount_figure" class="form-control discount_figure" value="0" data-valid-num="required">
                                            </div>
                                          </td>
                                          <td align="right">
                                            <div class="form-group">
                                              <input type="text" style="text-align:right" readonly="" name="discount_amount" value="0" class="discount_amount form-control">
                                            </div>
                                          </td>
                                        </tr>
                                      </tbody>
                                    </table>
                                  </td>
                                </tr>
                                <tr>
                                  <td colspan="2" style="border-bottom:1px solid #dddddd; padding:0px !important; text-align:left">
                                    <table class="table table-bordered">
                                      <thead>
                                        <tr>
                                          <th width="50%" style="border-bottom:1px solid #dddddd; text-align:left"><?= lang('Dashboard.xin_invoice_tax_type'); ?></th>
                                          <th style="border-bottom:1px solid #dddddd; text-align:left"><?= lang('Invoices.xin_tax_rate'); ?></th>
                                        </tr>
                                      </thead>
                                      <tbody>
                                        <tr>
                                          <td>
                                            <div class="form-group">
                                              <select name="tax_type" class="form-control tax_type">
                                                <?php foreach ($tax_types as $_tax): ?>
                                                  <?php
                                                  if ($_tax['field_two'] == 'percentage') {
                                                    $_tax_type = $_tax['field_one'] . '%';
                                                  } else {
                                                    $_tax_type = number_to_currency($_tax['field_one'], $xin_system['default_currency'], null, 2);
                                                  }
                                                  ?>
                                                  <option tax-type="<?php echo $_tax['field_two']; ?>" tax-rate="<?php echo $_tax['field_one']; ?>" value="<?php echo $_tax['constants_id']; ?>"> <?php echo $_tax['category_name']; ?> (<?php echo $_tax_type; ?>)</option>
                                                <?php endforeach; ?>
                                              </select>
                                            </div>
                                          </td>
                                          <td align="right">
                                            <div class="form-group">
                                              <input type="text" style="text-align:right" readonly="" name="tax_rate" value="0" class="tax_rate form-control">
                                            </div>
                                          </td>
                                        </tr>
                                      </tbody>
                                    </table>
                                  </td>
                                </tr>
                                <input type="hidden" class="fgrand_total" name="fgrand_total" value="0" />
                                <tr>
                                  <td><?= lang('Invoices.xin_grand_total'); ?></td>
                                  <td class="text-xs-right"><?php echo $sc_show; ?> <span class="grand_total">0</span></td>
                                </tr>
                                <tr>
                                  <td style="text-align: right;"><strong><?= lang('Invoices.xin_payment'); ?></strong></td>
                                  <td class="text-xs-right">
                                    <select name="payment_method" class="form-control" data-plugin="select_hrm" data-placeholder="<?= lang('Main.xin_payment_method'); ?>">
                                      <?php foreach ($payment_method as $ipayment_method) { ?>
                                        <option value="<?php echo $ipayment_method['constants_id']; ?>"> <?php echo $ipayment_method['category_name']; ?></option>
                                      <?php } ?>
                                    </select>
                                  </td>
                                </tr>
                              </tbody>

                            </table>
                          </div>
                        </div>
                      </div>
                      <div class="form-group col-xs-12 mb-2 file-repeaters"> </div>
                      <div class="row">
                        <div class="col-lg-12">
                          <label for="invoice_note">
                            <?= lang('Inventory.xin_offerring_note'); ?>
                          </label>
                          <textarea name="purchase_note" class="form-control"></textarea>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div id="invoice-footer">
                  <div class="row">
                    <div class="col-md-7 col-sm-12">
                      <h6>
                        <?= lang('Invoices.xin_terms_condition'); ?>
                      </h6>
                      <p>
                        <?= $xin_system['invoice_terms_condition']; ?>
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="card-footer text-right">
        <button type="submit" name="invoice_submit" class="btn btn-primary pull-right my-1" style="margin-right: 5px;">
          <?= lang('Inventory.xin_create_new_offerring'); ?>
        </button>
      </div>
      <?php echo form_close(); ?>
    </div>
  </div>
</div>

<script>
(function () {
  function formatRupiah(v) {
    var raw = String(v == null ? '' : v).replace(/[^0-9]/g, '');
    if (raw === '') return '';
    return raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }
  function unformatRupiah(v) {
    return parseInt(String(v).replace(/[^0-9]/g, ''), 10) || 0;
  }

  var container = document.getElementById('items-container');

  function bindRow(row) {
    var qtyInput   = row.querySelector('.ppqty-input');
    var priceInput = row.querySelector('.ppprice-input');
    var removeBtn  = row.querySelector('.ppremove-btn');

    priceInput.addEventListener('input', function () {
      var cursorFromEnd = this.value.length - this.selectionStart;
      this.value = formatRupiah(this.value);
      var pos = this.value.length - cursorFromEnd;
      this.setSelectionRange(pos, pos);
      recalcRow(row);
    });
    qtyInput.addEventListener('input', function () { recalcRow(row); });
    removeBtn.addEventListener('click', function () {
      row.remove();
      recalcAll();
      updateRemoveButtons();
    });
  }

  function recalcRow(row) {
    var qty   = parseInt(row.querySelector('.ppqty-input').value, 10) || 0;
    var price = unformatRupiah(row.querySelector('.ppprice-input').value);
    var sub   = qty * price;
    row.querySelector('.ppsubtotal-display').value = formatRupiah(sub) || '0';
    recalcAll();
  }

  function updateRemoveButtons() {
    var rows = container.querySelectorAll('[data-item-row]');
    rows.forEach(function (row) {
      row.querySelector('.ppremove-btn').disabled = (rows.length <= 1);
    });
  }

  function recalcAll() {
    var rows = container.querySelectorAll('[data-item-row]');
    var subTotal = 0;
    rows.forEach(function (row) {
      subTotal += unformatRupiah(row.querySelector('.ppsubtotal-display').value);
    });

    document.querySelector('.items-sub-total').value = subTotal;
    document.querySelector('.sub_total').textContent = formatRupiah(subTotal) || '0';

    // Diskon
    var discType   = document.querySelector('.discount_type').value; // 1=flat, 2=percent
    var discFigure = parseFloat(document.querySelector('.discount_figure').value) || 0;
    var discAmount = (discType === '2') ? (subTotal * discFigure / 100) : discFigure;
    document.querySelector('.discount_amount').value = formatRupiah(discAmount) || '0';

    var afterDiscount = Math.max(0, subTotal - discAmount);

    // Pajak
    var taxSelect = document.querySelector('.tax_type');
    var taxOption = taxSelect.options[taxSelect.selectedIndex];
    var taxType   = taxOption ? taxOption.getAttribute('tax-type') : '';
    var taxRateVal = taxOption ? parseFloat(taxOption.getAttribute('tax-rate')) || 0 : 0;
    var taxAmount = (taxType === 'percentage') ? (afterDiscount * taxRateVal / 100) : taxRateVal;
    document.querySelector('.tax_rate').value = formatRupiah(taxAmount) || '0';

    var grandTotal = afterDiscount + taxAmount;
    document.querySelector('.fgrand_total').value = grandTotal;
    document.querySelector('.grand_total').textContent = formatRupiah(grandTotal) || '0';
  }

  // Bind baris pertama (template awal)
  container.querySelectorAll('[data-item-row]').forEach(bindRow);
  updateRemoveButtons();

  // Tambah Item
  document.getElementById('add-invoice-item').addEventListener('click', function () {
    var template = container.querySelector('[data-item-row]');
    var clone = template.cloneNode(true);
    clone.querySelectorAll('input').forEach(function (inp) {
      if (inp.classList.contains('ppqty-input')) { inp.value = 1; }
      else { inp.value = inp.classList.contains('ppsubtotal-display') ? '0' : ''; }
    });
    clone.querySelectorAll('select').forEach(function (sel) { sel.selectedIndex = 0; });
    container.appendChild(clone);
    bindRow(clone);
    updateRemoveButtons();
    if (window.jQuery && jQuery.fn.select2) {
      jQuery(clone).find('.ppitem-select').select2();
    }
  });

  // Diskon & pajak trigger hitung ulang
  document.querySelector('.discount_type').addEventListener('change', recalcAll);
  document.querySelector('.discount_figure').addEventListener('input', recalcAll);
  document.querySelector('.tax_type').addEventListener('change', recalcAll);

  recalcAll();
})();
</script>