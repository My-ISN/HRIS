<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\ConstantsModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$ConstantsModel = new ConstantsModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$xin_system = erp_company_settings();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

if ($user_info['user_type'] == 'staff') {
	$tax_types = $ConstantsModel->where('company_id', $user_info['company_id'])->where('type', 'tax_type')->findAll();
} else {
	$tax_types = $ConstantsModel->where('company_id', $usession['sup_user_id'])->where('type', 'tax_type')->findAll();
}
?>
<?php $get_animate = ''; ?>

<div class="row <?php echo $get_animate; ?>">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header with-elements"> <span class="card-header-title mr-2"><strong>
        Edit Manual Invoice
        </strong></span> </div>
      <div class="card-body" aria-expanded="true" style="">
        <div class="row m-b-1">
          <div class="col-md-12">
            <?php $attributes = array('name' => 'update_invoice', 'id' => 'xin-form', 'autocomplete' => 'off', 'class' => 'form'); ?>
            <?php $hidden = array('token' => $segment_id); ?>
            <?php echo form_open('erp/edit-manual-invoice/store', $attributes, $hidden); ?>
            <div class="bg-white">
              <div class="box-block">
                <div class="row">
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="invoice_number">
                        <?= lang('Invoices.xin_invoice_number'); ?> <span class="text-danger">*</span>
                      </label>
                      <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-file-invoice"></i></span></div>
                        <input class="form-control" placeholder="<?= lang('Invoices.xin_invoice_number'); ?>" name="invoice_number" type="text" value="<?= esc($invoice['invoice_number']); ?>">
                      </div>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="client_name">
                        Pelanggan / Client <span class="text-danger">*</span>
                      </label>
                      <input type="text" class="form-control" name="client_name" id="client_name" placeholder="Nama Pelanggan / Client" value="<?= esc($invoice['client_name'] ?? ''); ?>">
                      <input type="hidden" name="client_id" value="<?= (int)($invoice['client_id'] ?? 0); ?>">
                    </div>
                  </div>
                  <div class="col-md-2">
                    <div class="form-group">
                      <label for="project">
                        Task (Opsional)
                      </label>
                      <div style="position:relative;">
                        <input type="text" class="form-control" id="task_search" placeholder="Cari task..." autocomplete="off" value="Tanpa Task (Jasa/Manual)">
                        <input type="hidden" name="project" id="task_dropdown_value" value="<?= (int)($invoice['project_id'] ?? 0); ?>">
                        <div id="task_dropdown_list" style="display:none; position:absolute; z-index:1000; background:#fff; border:1px solid #ddd; max-height:220px; overflow-y:auto; width:100%; box-shadow:0 2px 6px rgba(0,0,0,0.15);"></div>
                      </div>
                      <script>
                      (function(){
                        var currentTaskId = String(<?= (int)($invoice['project_id'] ?? 0); ?>);
                        var allTasks = [{ task_id: '0', task_name: 'Tanpa Task (Jasa/Manual)' }];
                        var searchInput = document.getElementById('task_search');
                        var hiddenValue = document.getElementById('task_dropdown_value');
                        var listBox = document.getElementById('task_dropdown_list');

                        function renderList(filterText) {
                          var q = (filterText || '').toLowerCase();
                          var matches = allTasks.filter(function(t){
                            return t.task_name.toLowerCase().indexOf(q) !== -1;
                          });
                          listBox.innerHTML = '';
                          if (matches.length === 0) {
                            listBox.innerHTML = '<div style="padding:8px; color:#999;">Tidak ada hasil</div>';
                          } else {
                            matches.forEach(function(t){
                              var item = document.createElement('div');
                              item.textContent = t.task_name;
                              item.style.padding = '8px';
                              item.style.cursor = 'pointer';
                              item.onmouseover = function(){ item.style.background = '#f0f0f0'; };
                              item.onmouseout = function(){ item.style.background = '#fff'; };
                              item.onclick = function(){
                                searchInput.value = t.task_name;
                                hiddenValue.value = t.task_id;
                                listBox.style.display = 'none';
                              };
                              listBox.appendChild(item);
                            });
                          }
                          listBox.style.display = 'block';
                        }

                        searchInput.addEventListener('focus', function(){ renderList(''); });
                        searchInput.addEventListener('input', function(){ renderList(searchInput.value); });
                        document.addEventListener('click', function(e){
                          if (e.target !== searchInput && e.target !== listBox && !listBox.contains(e.target)) {
                            listBox.style.display = 'none';
                          }
                        });

                        fetch('/HRIS/tasks_dropdown_data.php?t=' + Date.now())
                          .then(function(r){ return r.json(); })
                          .then(function(data){
                            if (!data.tasks) return;
                            data.tasks.forEach(function(t){
                              allTasks.push({ task_id: String(t.task_id), task_name: t.task_name });
                            });
                            if (currentTaskId !== '0') {
                              var found = allTasks.find(function(t){ return t.task_id === currentTaskId; });
                              if (found) { searchInput.value = found.task_name; }
                            }
                          })
                          .catch(function(err){ console.error('Gagal load daftar task:', err); });
                      })();
                      </script>
                    </div>
                  </div>
                  <div class="col-md-2">
                    <div class="form-group">
                      <label for="invoice_date">
                        <?= lang('Invoices.xin_invoice_date'); ?> <span class="text-danger">*</span>
                      </label>
                      <div class="input-group">
                        <input class="form-control date" placeholder="<?= lang('Invoices.xin_invoice_date'); ?>" name="invoice_date" type="text" value="<?= esc($invoice['invoice_date']); ?>">
                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-2">
                    <div class="form-group">
                      <label for="invoice_due_date">
                        <?= lang('Invoices.xin_invoice_due_date'); ?> <span class="text-danger">*</span>
                      </label>
                      <div class="input-group">
                        <input class="form-control date" placeholder="<?= lang('Invoices.xin_invoice_due_date'); ?>" name="invoice_due_date" type="text" value="<?= esc($invoice['invoice_due_date']); ?>">
                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="account_id">
                        Rekening Pembayaran (Opsional)
                      </label>
                      <select class="form-control" name="account_id">
                        <option value="0">-- Pilih Rekening --</option>
                        <?php if (isset($bank_accounts) && !empty($bank_accounts)): ?>
                          <?php foreach ($bank_accounts as $acc): ?>
                          <option value="<?= $acc['account_id']; ?>" <?= ((int)($invoice['account_id'] ?? 0) === (int)$acc['account_id']) ? 'selected' : ''; ?>>
                            <?= esc($acc['bank'] ?? ''); ?> - <?= esc($acc['nomor_rekening'] ?? ''); ?> a.n. <?= esc($acc['nama_rekening'] ?? ''); ?>
                          </option>
                          <?php endforeach; ?>
                        <?php endif; ?>
                      </select>
                    </div>
                  </div>
                  <div class="col-md-2">
                    <div class="form-group">
                      <label for="status">
                        Status Pembayaran <span class="text-danger">*</span>
                      </label>
                      <select class="form-control" name="status">
                        <option value="0" <?= ((int)($invoice['status'] ?? 0) === 0) ? 'selected' : ''; ?>>Belum Lunas</option>
                        <option value="1" <?= ((int)($invoice['status'] ?? 0) === 1) ? 'selected' : ''; ?>>Lunas</option>
                        <option value="2" <?= ((int)($invoice['status'] ?? 0) === 2) ? 'selected' : ''; ?>>Dibatalkan</option>
                      </select>
                    </div>
                  </div>
                </div>
                <hr>
                <div class="row">
                  <div class="col-md-12">
                    <div class="form-group">
                      <div id="invoice-items-container">
                        <?php $rowIndex = 0; ?>
                        <?php if (!empty($invoice_items)): foreach ($invoice_items as $item): $rowIndex++; ?>
                        <div class="row item-row" data-item-row>
                          <div class="form-group mb-1 col-sm-12 col-md-5">
                            <label>
                              <?= lang('Invoices.xin_title_item'); ?>
                            </label>
                            <br>
                            <input type="text" class="form-control item_name" name="item_name[]" placeholder="Item Name" value="<?= esc($item['item_name']); ?>">
                          </div>
                          <div class="form-group mb-1 col-sm-12 col-md-2">
                            <label class="cursor-pointer">
                              <?= lang('Invoices.xin_title_qty_hrs'); ?>
                            </label>
                            <br>
                            <input type="text" class="form-control qty_hrs" name="qty_hrs[]" value="<?= esc($item['item_qty']); ?>">
                          </div>
                          <div class="skin skin-flat form-group mb-1 col-sm-12 col-md-2">
                            <label>
                              <?= lang('Invoices.xin_title_unit_price'); ?>
                            </label>
                            <br>
                            <input type="hidden" class="unit_price" name="unit_price[]" value="<?= esc($item['item_unit_price']); ?>" />
                            <input class="form-control unit_price_display" type="text" inputmode="numeric" value="<?= number_format((float)$item['item_unit_price'], 0, ',', '.'); ?>" placeholder="0" />
                          </div>
                          <div class="form-group mb-1 col-sm-12 col-md-2">
                            <label>
                              <?= lang('Invoices.xin_subtotal'); ?>
                            </label>
                            <input type="hidden" class="sub-total-item" name="sub_total_item[]" value="<?= esc($item['item_sub_total']); ?>" />
                            <input type="text" class="form-control sub_total_item_display" readonly="readonly" value="<?= number_format((float)$item['item_sub_total'], 0, ',', '.'); ?>" />
                          </div>
                          <div class="form-group col-sm-12 col-md-1 text-xs-center mt-2">
                            <label>&nbsp;</label>
                            <br>
                            <button type="button" class="btn icon-btn btn-sm btn-outline-secondary waves-effect waves-light" data-remove-item <?= $rowIndex == 1 ? 'disabled' : ''; ?>> <span class="fa fa-trash"></span></button>
                          </div>
                        </div>
                        <?php endforeach; else: ?>
                        <div class="row item-row" data-item-row>
                          <div class="form-group mb-1 col-sm-12 col-md-5">
                            <label><?= lang('Invoices.xin_title_item'); ?></label>
                            <br>
                            <input type="text" class="form-control item_name" name="item_name[]" placeholder="Item Name">
                          </div>
                          <div class="form-group mb-1 col-sm-12 col-md-2">
                            <label><?= lang('Invoices.xin_title_qty_hrs'); ?></label>
                            <br>
                            <input type="text" class="form-control qty_hrs" name="qty_hrs[]" value="1">
                          </div>
                          <div class="skin skin-flat form-group mb-1 col-sm-12 col-md-2">
                            <label><?= lang('Invoices.xin_title_unit_price'); ?></label>
                            <br>
                            <input type="hidden" class="unit_price" name="unit_price[]" value="0" />
                            <input class="form-control unit_price_display" type="text" inputmode="numeric" value="0" placeholder="0" />
                          </div>
                          <div class="form-group mb-1 col-sm-12 col-md-2">
                            <label><?= lang('Invoices.xin_subtotal'); ?></label>
                            <input type="hidden" class="sub-total-item" name="sub_total_item[]" value="0" />
                            <input type="text" class="form-control sub_total_item_display" readonly="readonly" value="0" />
                          </div>
                          <div class="form-group col-sm-12 col-md-1 text-xs-center mt-2">
                            <label>&nbsp;</label>
                            <br>
                            <button type="button" class="btn icon-btn btn-sm btn-outline-secondary waves-effect waves-light" data-remove-item disabled> <span class="fa fa-trash"></span></button>
                          </div>
                        </div>
                        <?php endif; ?>
                      </div>
                      <div class="form-group overflow-hidden1">
                        <div class="col-xs-12">
                          <button type="button" class="btn btn-sm btn-primary" id="add-invoice-item">
                          <?= lang('Invoices.xin_title_add_item'); ?>
                          </button>
                        </div>
                      </div>
                      <?php $sc_show = $xin_system['default_currency_symbol']; ?>
                      <input type="hidden" class="items-sub-total" name="items_sub_total" value="<?= esc($invoice['sub_total_amount']); ?>" />
                      <div class="row">
                        <div class="col-md-6 col-sm-12 text-xs-center text-md-left">&nbsp; </div>
                        <div class="col-md-6 col-sm-12">
                          <div class="table-responsive">
                            <table class="table">
                              <tbody>
                                <tr>
                                  <td><?= lang('Invoices.xin_subtotal'); ?></td>
                                  <td class="text-xs-right"><?php echo $sc_show; ?><span class="sub_total"><?= number_format((float)$invoice['sub_total_amount'], 0, ',', '.'); ?></span></td>
                                </tr>
                                <tr>
                                  <td colspan="2" style="border-bottom:1px solid #dddddd; padding:0px !important; text-align:left"><table class="table table-bordered">
                                      <thead>
                                        <tr>
                                          <th width="30%" style="border-bottom:1px solid #dddddd; text-align:left"><?= lang('Invoices.xin_discount_type'); ?></th>
                                          <th style="border-bottom:1px solid #dddddd; text-align:center"><?= lang('Invoices.xin_discount'); ?></th>
                                          <th style="border-bottom:1px solid #dddddd; text-align:left"><?= lang('Invoices.xin_discount_amount'); ?></th>
                                        </tr>
                                      </thead>
                                      <tbody>
                                        <tr>
                                          <td><div class="form-group">
                                              <select name="discount_type" class="form-control discount_type">
                                                <option value="1" <?= ($invoice['discount_type'] == 1) ? 'selected' : ''; ?>><?= lang('Invoices.xin_flat'); ?></option>
                                                <option value="2" <?= ($invoice['discount_type'] == 2) ? 'selected' : ''; ?>><?= lang('Invoices.xin_percent'); ?></option>
                                              </select>
                                            </div></td>
                                          <td align="right"><div class="form-group">
                                              <input style="text-align:right" type="text" name="discount_figure" class="form-control discount_figure" value="<?= esc($invoice['discount_figure']); ?>" data-valid-num="required">
                                            </div></td>
                                          <td align="right"><div class="form-group">
                                              <input type="text" style="text-align:right" readonly="" name="discount_amount" value="<?= esc($invoice['total_discount']); ?>" class="discount_amount form-control">
                                            </div></td>
                                        </tr>
                                      </tbody>
                                    </table></td>
                                </tr>
                                <tr>
                                  <td colspan="2" style="border-bottom:1px solid #dddddd; padding:0px !important; text-align:left"><table class="table table-bordered">
                                      <thead>
                                        <tr>
                                          <th width="50%" style="border-bottom:1px solid #dddddd; text-align:left"><?= lang('Dashboard.xin_invoice_tax_type'); ?></th>
                                          <th style="border-bottom:1px solid #dddddd; text-align:left"><?= lang('Invoices.xin_tax_rate'); ?></th>
                                        </tr>
                                      </thead>
                                      <tbody>
                                        <tr>
                                          <td><div class="form-group">
                                              <select name="tax_type" class="form-control tax_type">
                                                <option tax-type="fixed" tax-rate="0" value="0" <?= ($invoice['tax_type'] == 0 || empty($invoice['tax_type'])) ? 'selected' : ''; ?>>No Tax</option>
                                                <?php foreach ($tax_types as $_tax): ?>
                                                <?php
                                                if ($_tax['field_two'] == 'percentage') {
                                                    $_tax_type = $_tax['field_one'] . '%';
                                                } else {
                                                    $_tax_type = number_to_currency($_tax['field_one'], $xin_system['default_currency'], null, 0);
                                                }
                                                ?>
                                                <option tax-type="<?php echo $_tax['field_two']; ?>" tax-rate="<?php echo $_tax['field_one']; ?>" value="<?php echo $_tax['constants_id']; ?>" <?= ($_tax['constants_id'] == $invoice['tax_type']) ? 'selected' : ''; ?>> <?php echo $_tax['category_name']; ?> (<?php echo $_tax_type; ?>)</option>
                                                <?php endforeach; ?>
                                              </select>
                                            </div></td>
                                          <td align="right"><div class="form-group">
                                              <input type="text" style="text-align:right" readonly="" name="tax_rate" value="<?= esc($invoice['total_tax']); ?>" class="tax_rate form-control">
                                            </div></td>
                                        </tr>
                                      </tbody>
                                    </table></td>
                                </tr>
                              <input type="hidden" class="fgrand_total" name="fgrand_total" value="<?= esc($invoice['grand_total']); ?>" />
                              <tr>
                                <td><?= lang('Invoices.xin_grand_total'); ?></td>
                                <td class="text-xs-right"><?php echo $sc_show; ?> <span class="grand_total"><?= number_format((float)$invoice['grand_total'], 0, ',', '.'); ?></span></td>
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
                            <?= lang('Invoices.xin_invoice_note'); ?>
                          </label>
                          <textarea name="invoice_note" class="form-control"><?= esc($invoice['invoice_note'] ?? ''); ?></textarea>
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
        Update Invoice
        </button>
      </div>
      <?php echo form_close(); ?> </div>
  </div>
</div>
<script>
(function($){
	// format angka jadi "4.000.000" (titik sebagai pemisah ribuan)
	function formatRupiah(num) {
		num = parseInt(num, 10);
		if (isNaN(num) || num < 0) { num = 0; }
		return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
	}
	// bersihkan "4.000.000" jadi 4000000 (angka murni)
	function unformatRupiah(str) {
		if (str === null || str === undefined) { return 0; }
		var cleaned = String(str).replace(/\./g, '').replace(/[^0-9]/g, '');
		return cleaned === '' ? 0 : parseInt(cleaned, 10);
	}

	function recalcRow($row) {
		var qty = parseFloat($row.find('.qty_hrs').val()) || 0;
		var price = unformatRupiah($row.find('.unit_price').val());
		var subTotal = qty * price;
		$row.find('.sub-total-item').val(subTotal);
		$row.find('.sub_total_item_display').val(formatRupiah(subTotal));
		return subTotal;
	}

	function recalcAll() {
		var itemsSubTotal = 0;
		$('#invoice-items-container [data-item-row]').each(function(){
			itemsSubTotal += recalcRow($(this));
		});
		$('.items-sub-total').val(itemsSubTotal);
		$('.sub_total').text(formatRupiah(itemsSubTotal));

		var discountType = $('.discount_type').val();
		var discountFigure = parseFloat($('.discount_figure').val()) || 0;
		var discountAmount = 0;
		if (discountType === '2') {
			discountAmount = itemsSubTotal * (discountFigure / 100);
		} else {
			discountAmount = discountFigure;
		}
		if (discountAmount > itemsSubTotal) { discountAmount = itemsSubTotal; }
		$('.discount_amount').val(discountAmount);

		var $taxOption = $('.tax_type option:selected');
		var taxKind = $taxOption.attr('tax-type');
		var taxRateFigure = parseFloat($taxOption.attr('tax-rate')) || 0;
		var taxAmount = 0;
		var afterDiscount = itemsSubTotal - discountAmount;
		if (taxKind === 'percentage') {
			taxAmount = afterDiscount * (taxRateFigure / 100);
		} else {
			taxAmount = taxRateFigure;
		}
		$('.tax_rate').val(taxAmount);

		var grandTotal = afterDiscount + taxAmount;
		if (grandTotal < 0) { grandTotal = 0; }
		$('.fgrand_total').val(grandTotal);
		$('.grand_total').text(formatRupiah(grandTotal));
	}

	$(document).on('input', '.unit_price_display', function(){
		var raw = unformatRupiah($(this).val());
		$(this).val(formatRupiah(raw));
		$(this).closest('[data-item-row]').find('.unit_price').val(raw);
		recalcAll();
	});

	$(document).on('input', '.qty_hrs', function(){
		recalcAll();
	});

	$(document).on('change input', '.discount_type, .discount_figure, .tax_type', function(){
		recalcAll();
	});

	$('#add-invoice-item').on('click', function(){
		var $container = $('#invoice-items-container');
		var $template = $container.find('[data-item-row]').first();
		var $newRow = $template.clone();

		$newRow.find('.item_name').val('');
		$newRow.find('.qty_hrs').val('1');
		$newRow.find('.unit_price').val('0');
		$newRow.find('.unit_price_display').val('0');
		$newRow.find('.sub-total-item').val('0');
		$newRow.find('.sub_total_item_display').val('0');
		$newRow.find('[data-remove-item]').prop('disabled', false);

		$container.append($newRow);
		updateRemoveButtons();
		recalcAll();
	});

	$(document).on('click', '[data-remove-item]', function(){
		$(this).closest('[data-item-row]').remove();
		updateRemoveButtons();
		recalcAll();
	});

	function updateRemoveButtons() {
		var $rows = $('#invoice-items-container [data-item-row]');
		if ($rows.length <= 1) {
			$rows.find('[data-remove-item]').prop('disabled', true);
		} else {
			$rows.find('[data-remove-item]').prop('disabled', false);
		}
	}

	document.getElementById('xin-form').addEventListener('submit', function(e){
		e.preventDefault();
		e.stopImmediatePropagation();

		var form = e.target;

		$('.unit_price_display').each(function(){
			var raw = unformatRupiah($(this).val());
			$(this).closest('[data-item-row]').find('.unit_price').val(raw);
		});
		recalcAll();

		var formData = new FormData(form);

		var submitBtn = form.querySelector('[name="invoice_submit"]');
		if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Menyimpan...'; }

		fetch(form.getAttribute('action'), {
			method: 'POST',
			body: formData,
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		})
		.then(function(r){ return r.json(); })
		.then(function(data){
			if (data && data.result) {
				window.location.href = '/HRIS/erp/manual-invoices-list';
			} else {
				alert(data && data.error ? data.error : 'Terjadi kesalahan, silakan coba lagi.');
				if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Update Invoice'; }
			}
		})
		.catch(function(err){
			console.error('Gagal submit invoice:', err);
			alert('Gagal mengirim data ke server. Cek koneksi lalu coba lagi.');
			if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Update Invoice'; }
		});
	}, true);

	$(function(){
		recalcAll();
		setInterval(recalcAll, 400);
	});
})(jQuery);
</script>
