<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

$xin_system = erp_company_settings();
$currency = $xin_system['default_currency_symbol'] ?? 'Rp';
?>

<div class="row">
  <div class="col-md-12">
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
      <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
        <h4 class="mb-0 font-weight-bold">
          <i class="feather icon-plus-circle mr-2 text-primary"></i>
          <?php if (isset($prefill) && isset($prefill_type) && $prefill_type == 'revise'): ?>
            Revisi Penawaran Baru
          <?php else: ?>
            Buat Penawaran Baru
          <?php endif; ?>
        </h4>
        <a href="<?= site_url('erp/offers'); ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
          <i class="feather icon-arrow-left mr-1"></i> Kembali ke Daftar
        </a>
      </div>
      
      <div class="card-body p-4">
        <?php $attributes = array('name' => 'create_offer', 'id' => 'xin-form', 'autocomplete' => 'off', 'class' => 'form'); ?>
        <?php echo form_open('erp/offers/store', $attributes); ?>
        
        <!-- Hidden Fields for Revision Tracking -->
        <?php if (isset($prefill) && isset($prefill_type) && $prefill_type == 'revise'): ?>
          <input type="hidden" name="parent_offer_id" value="<?= $prefill['offer_id']; ?>">
        <?php endif; ?>

        <div class="row mb-4">
          <!-- Pelanggan Dropdown -->
          <div class="col-md-4">
            <div class="form-group">
              <label class="form-label" style="font-weight: 500;">Pilih Pelanggan <span class="text-danger">*</span></label>
              <select class="form-control select-customer" name="customer_id" data-plugin="select_hrm" data-placeholder="Cari Pelanggan...">
                <option value=""></option>
                <?php foreach($clients as $client): ?>
                  <option value="<?= $client['user_id']; ?>" 
                    <?php if(isset($prefill) && $prefill['customer_id'] == $client['user_id']) echo 'selected'; ?>>
                    <?= $client['first_name'] . ' ' . $client['last_name']; ?> 
                    <?= !empty($client['company_name']) ? ' (' . $client['company_name'] . ')' : ''; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Nomor Penawaran -->
          <div class="col-md-4">
            <div class="form-group">
              <label class="form-label" style="font-weight: 500;">Nomor Penawaran</label>
              <div class="input-group input-group-merge">
                <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-file-invoice"></i></span></div>
                <input class="form-control" name="offer_number" type="text" readonly
                  value="<?php 
                    if(isset($prefill) && isset($prefill_type) && $prefill_type == 'revise') {
                      // Append rev prefix
                      $base = $prefill['offer_number'];
                      if (preg_match('/-rev(\d+)$/', $base, $matches)) {
                        $rev_num = intval($matches[1]) + 1;
                        echo preg_replace('/-rev\d+$/', '-rev' . $rev_num, $base);
                      } else {
                        echo $base . '-rev1';
                      }
                    } else {
                      echo $next_offer_number; 
                    }
                  ?>">
              </div>
            </div>
          </div>

          <!-- Tanggal Penawaran -->
          <div class="col-md-2">
            <div class="form-group">
              <label class="form-label" style="font-weight: 500;">Tanggal Penawaran <span class="text-danger">*</span></label>
              <div class="input-group input-group-merge">
                <input class="form-control date-picker" name="invoice_date" type="text" placeholder="YYYY-MM-DD"
                  value="<?= isset($prefill) ? $prefill['invoice_date'] : date('Y-m-d'); ?>">
                <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
              </div>
            </div>
          </div>

          <!-- Tanggal Kedaluwarsa -->
          <div class="col-md-2">
            <div class="form-group">
              <label class="form-label" style="font-weight: 500;">Tanggal Expired <span class="text-danger">*</span></label>
              <div class="input-group input-group-merge">
                <input class="form-control date-picker" name="invoice_due_date" type="text" placeholder="YYYY-MM-DD"
                  value="<?= isset($prefill) ? $prefill['invoice_due_date'] : date('Y-m-d', strtotime('+7 days')); ?>">
                <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
              </div>
            </div>
          </div>
        </div>

        <hr class="border-light">

        <!-- Items Section -->
        <h5 class="font-weight-bold mb-3"><i class="feather icon-shopping-cart mr-2 text-primary"></i>Produk / Jasa</h5>
        
        <div id="item-list-container" class="mb-3">
          <!-- Prefilled Items for Duplication or Revision -->
          <?php if (!empty($prefill_items)): ?>
            <?php 
            $LaptoppriceModel = new \App\Models\LaptoppriceModel();
            $ProductsssModel = new \App\Models\ProductsssModel();
            $rental_prices = $LaptoppriceModel->orderBy('nama_group', 'ASC')->findAll();
            $stock_products = $ProductsssModel->where('company_id', $company_id)->orderBy('product_name', 'ASC')->findAll();
            
            foreach ($prefill_items as $item_idx => $item): 
            ?>
              <div class="row item-row">
                <div class="form-group mb-1 col-sm-12 col-md-5">
                  <label>Pilih Produk / Jasa</label><br>
                  <select class="form-control item_name" name="item_name[]" data-plugin="select_hrms" data-placeholder="Pilih item...">
                    <option value=""></option>
                    
                    <optgroup label="Sewa & Jasa (Master Harga)">
                      <?php foreach ($rental_prices as $rp): 
                        $val = 'harga_' . $rp['id'];
                        $selected = ($item['item_id'] == $val || $item['item_id'] == $rp['nama_harga']) ? 'selected' : '';
                      ?>
                        <option value="<?= $val; ?>" item-price="<?= $rp['harga']; ?>" <?= $selected; ?>>
                          Sewa <?= $rp['nama_group']; ?> - <?= $rp['nama_harga']; ?> Hari (Rp <?= number_format($rp['harga'], 0, ',', '.'); ?>)
                        </option>
                      <?php endforeach; ?>
                    </optgroup>

                    <optgroup label="Produk / Inventaris">
                      <?php foreach ($stock_products as $sp): 
                        $price = $sp['retail_price'] > 0 ? $sp['retail_price'] : $sp['purchase_price'];
                        $val = 'product_' . $sp['product_id'];
                        $selected = ($item['item_id'] == $val || $item['item_id'] == $sp['product_id']) ? 'selected' : '';
                      ?>
                        <option value="<?= $val; ?>" item-price="<?= $price; ?>" <?= $selected; ?>>
                          <?= $sp['product_name']; ?> (Rp <?= number_format($price, 0, ',', '.'); ?>)
                        </option>
                      <?php endforeach; ?>
                    </optgroup>
                  </select>
                </div>
                <div class="form-group mb-1 col-sm-12 col-md-2">
                  <label>Qty</label><br>
                  <input type="text" class="form-control qty_hrs" name="qty_hrs[]" value="<?= $item['item_qty']; ?>">
                </div>
                <div class="form-group mb-1 col-sm-12 col-md-2">
                  <label>Harga Satuan</label><br>
                  <input class="form-control unit_price" type="text" name="unit_price[]" value="<?= $item['item_unit_price']; ?>" />
                </div>
                <div class="form-group mb-1 col-sm-12 col-md-2">
                  <label>Subtotal</label><br>
                  <input type="text" class="form-control sub-total-item" readonly="readonly" name="sub_total_item[]" value="<?= $item['item_sub_total']; ?>" />
                </div>
                <div class="form-group col-sm-12 col-md-1 text-xs-center mt-4">
                  <button type="button" class="btn btn-outline-danger btn-sm remove-invoice-item"><i class="fa fa-trash"></i></button>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill mb-4 px-3" id="add-offer-item">
          <i class="feather icon-plus mr-1"></i> Tambah Item
        </button>

        <hr class="border-light">

        <!-- Financial calculations -->
        <div class="row">
          <!-- Note / Notes to customer -->
          <div class="col-md-6">
            <div class="form-group">
              <label class="form-label" style="font-weight: 500;">Catatan / Keterangan Penawaran</label>
              <textarea class="form-control" name="invoice_note" rows="5" placeholder="Tulis catatan penawaran di sini (misal: syarat pembayaran, ketentuan sewa, dll.)..."><?= isset($prefill) ? esc($prefill['invoice_note']) : ''; ?></textarea>
            </div>
          </div>

          <!-- Totals Calculation Block -->
          <div class="col-md-6">
            <div class="table-responsive">
              <table class="table table-bordered table-sm bg-light">
                <tbody>
                  <!-- Subtotal -->
                  <tr>
                    <td class="align-middle px-3 py-2 font-weight-bold">Subtotal</td>
                    <td class="text-right align-middle px-3 py-2" width="200px">
                      <span class="font-weight-bold"><?= $currency; ?> </span>
                      <span class="sub_total font-weight-bold">0</span>
                      <input type="hidden" class="items-sub-total" name="items_sub_total" value="0" />
                    </td>
                  </tr>

                  <!-- Discount -->
                  <tr>
                    <td class="p-2">
                      <div class="row no-gutters">
                        <div class="col-6 pr-1">
                          <select name="discount_type" class="form-control form-control-sm discount_type">
                            <option value="1" <?php if(isset($prefill) && $prefill['discount_type'] == '1') echo 'selected'; ?>>Diskon Tetap (Rp)</option>
                            <option value="2" <?php if(isset($prefill) && $prefill['discount_type'] == '2') echo 'selected'; ?>>Diskon Persen (%)</option>
                          </select>
                        </div>
                        <div class="col-6 pl-1">
                          <input type="text" name="discount_figure" class="form-control form-control-sm text-right discount_figure" 
                            value="<?= isset($prefill) ? floatval($prefill['discount_figure']) : '0'; ?>">
                        </div>
                      </div>
                    </td>
                    <td class="text-right align-middle px-3">
                      <span><?= $currency; ?> </span>
                      <input type="text" class="form-control form-control-sm text-right d-inline-block discount_amount border-0 bg-transparent font-weight-bold" 
                        readonly name="discount_amount" value="0" style="width: 100px;">
                    </td>
                  </tr>

                  <!-- Tax (PPN) -->
                  <tr>
                    <td class="p-2 align-middle">
                      <div class="d-flex align-items-center">
                        <span class="mr-2">Pajak (PPN)</span>
                        <select name="tax_type" class="form-control form-control-sm tax_type" style="width: 120px;">
                          <option value="0" <?php if(isset($prefill) && $prefill['tax_type'] == '0') echo 'selected'; ?>>Tanpa PPN (0%)</option>
                          <option value="11" <?php if(isset($prefill) && $prefill['tax_type'] == '11') echo 'selected'; ?>>PPN 11%</option>
                          <option value="12" <?php if(isset($prefill) && $prefill['tax_type'] == '12') echo 'selected'; ?>>PPN 12%</option>
                        </select>
                      </div>
                    </td>
                    <td class="text-right align-middle px-3">
                      <span><?= $currency; ?> </span>
                      <input type="text" class="form-control form-control-sm text-right d-inline-block tax_rate border-0 bg-transparent font-weight-bold" 
                        readonly name="tax_rate" value="0" style="width: 100px;">
                    </td>
                  </tr>

                  <!-- Grand Total -->
                  <tr class="bg-primary text-white">
                    <td class="align-middle px-3 py-2 font-weight-bold" style="font-size: 16px;">Grand Total</td>
                    <td class="text-right align-middle px-3 py-2" style="font-size: 16px; font-weight: bold;">
                      <span><?= $currency; ?> </span>
                      <span class="grand_total">0</span>
                      <input type="hidden" class="fgrand_total" name="fgrand_total" value="0" />
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="card-footer bg-transparent border-0 text-right mt-4 px-0">
          <button type="submit" class="btn btn-primary rounded-pill px-4 shadow save">
            <i class="feather icon-file-plus mr-1"></i> Simpan & Generate Penawaran
          </button>
        </div>
        
        <?= form_close(); ?>
      </div>
    </div>
  </div>
</div>

<script src="<?= base_url('module_scripts/create_offer.js'); ?>" type="text/javascript"></script>
<script type="text/javascript">
var main_url = "<?= site_url('erp/'); ?>";

$(document).ready(function(){
  // Remove the submit handler attached by create_offer.js to avoid old redirect
  $('#xin-form').off('submit');


  // ─── Load item baru di page load (jika tidak ada prefill) ───
  <?php if (empty($prefill_items)): ?>
    jQuery.get(main_url + "offers/get_items", function(data, status){
      $('#item-list-container').append(data).fadeIn(500);
      update_total();
    });
  <?php else: ?>
    $('[data-plugin="select_hrms"]').select2({ width:'100%' });
    update_total();
  <?php endif; ?>

  // ─── Date pickers ───
  $('.date-picker').bootstrapMaterialDatePicker({
    weekStart: 0,
    time: false,
    clearButton: false,
    format: 'YYYY-MM-DD'
  });

  // ─── Tombol Tambah Item ───
  $('#add-offer-item').on('click', function(e) {
    e.preventDefault();
    jQuery.get(main_url + "offers/get_items", function(data, status){
      $('#item-list-container').append(data).fadeIn(500);
    });
  });

  // ─── Form Submit (Simpan Penawaran) ───
  $('#xin-form').on('submit', function(e){
    e.preventDefault();
    var form = $(this);
    $('.save').prop('disabled', true);
    $.ajax({
      type: 'POST',
      url: '<?= site_url('erp/offers/store'); ?>',
      data: form.serialize(),
      success: function(json) {
        if (json.error && json.error !== '') {
          toastr.error(json.error);
          $('input[name="csrf_token"]').val(json.csrf_hash);
          $('.save').prop('disabled', false);
        } else {
          toastr.success(json.result);
          setTimeout(function(){
            window.location = '<?= site_url('erp/offers/view/'); ?>' + json.offer_id;
          }, 1000);
        }
      },
      error: function(xhr) {
        toastr.error('Gagal menyimpan penawaran. Silakan coba lagi.');
        $('.save').prop('disabled', false);
      }
    });
  });

});
</script>
