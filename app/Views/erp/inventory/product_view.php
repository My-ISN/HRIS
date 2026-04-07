<?php
use App\Models\UsersModel;
use App\Models\ConstantsModel;
use App\Models\ProductsModel; // Changed to ProductsModel

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

$UsersModel = new UsersModel();   
$ConstantsModel = new ConstantsModel();
$ProductsModel = new \App\Models\ProductsModel(); 

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$comp_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

// Fetch Dropdown Data
// Fetch Processor Data dynamically from Foxgeen's "Product Category" list
$icategory_info = $ConstantsModel->where('company_id', $comp_id)->where('type','product_category')->findAll();
$ram_info = $ConstantsModel->where('company_id', $comp_id)->where('type','ram')->findAll();
$storage_info = $ConstantsModel->where('company_id', $comp_id)->where('type','storage')->findAll();

// Fetch Laptop Data from mas_laptop
$segment_id = $request->uri->getSegment(3);
$product_id = udecode($segment_id);
$result = $ProductsModel->where('id', $product_id)->first();

// Fetch Pengecekan Data
$db = \Config\Database::connect();
$indikator_list = $db->table('mas_pengecekan')->get()->getResultArray();
?>

<div class="row"> 
  <div class="col-xl-4 col-lg-12 task-detail-right">
    <div class="card">
      <div class="card-header text-white" style="background-color: #5428F2;">
        <h5 class="text-white m-0">
          <?= $result['kode_laptop'];?> - <?= $result['nama_laptop'];?> (Stok: <?= $result['stok'];?>)
        </h5>
      </div>
      <div class="card-body task-details">
        <ul class="list-unstyled">
            <li class="mb-3">
                <strong>**Catatan:**</strong><br>
                <?= nl2br($result['catatan'] ?? '-');?>
            </li>
            <li class="mb-2"><i class="feather icon-cpu text-primary mr-2"></i> <strong>Processor:</strong> <?= strtoupper($result['procesor']);?></li>
            <li class="mb-2"><i class="feather icon-server text-success mr-2"></i> <strong>RAM:</strong> <?= $result['ram'];?></li>
            <li class="mb-2"><i class="feather icon-hard-drive text-info mr-2"></i> <strong>Hardisk:</strong> <?= $result['hardisk'];?></li>
        </ul>
        <hr>
        <h6 class="mb-3">Status Pengecekan</h6>
        <ul class="list-unstyled">
            <?php foreach($indikator_list as $ind): ?>
                <?php 
                // Safely check if the code exists in the laptop's kode_pengecekan string
                $saved_codes = (string)$result['kode_pengecekan'];
                if(strpos($saved_codes, $ind['kode_pengecekan']) !== false): 
                ?>
                    <li class="mb-2">
                        <i class="feather icon-check-circle text-success mr-2"></i> <?= $ind['nama_pengecekan']; ?>
                        <br><small class="text-muted" style="margin-left: 24px;">checked by **UID <?= $result['uid'];?>**</small>
                    </li>
                <?php else: ?>
                    <li class="mb-2">
                        <i class="feather icon-alert-circle text-danger mr-2"></i> <?= $ind['nama_pengecekan']; ?>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
      </div> 
    </div> 
  </div>
  
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">
        <h5><i class="feather icon-edit mr-1"></i> Edit Data Laptop</h5>
      </div>
      <div class="card-body">
          <?php $attributes = array('name' => 'update_product', 'id' => 'update_product', 'autocomplete' => 'off', 'class' => 'form-hrm');?>
          <?php $hidden = array('token' => $segment_id);?>
          <?php echo form_open('erp/products/update_product', $attributes, $hidden);?>
          
            <input type="hidden" name="screen_size" value="N/A">
            <input type="hidden" name="purchase_price" value="0">

              <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="asset_name" class="control-label">Nama Laptop <span class="text-danger">*</span></label>
                  <input class="form-control" name="name" type="text" value="<?= $result['nama_laptop'];?>">
                </div>
              </div>

              <div class="col-md-6">
                <div class="form-group">
                  <label for="qty">Stok</label>
                  <input class="form-control" name="qty" type="number" value="<?= $result['stok'];?>">
                </div>
              </div>

              <div class="col-md-4">
                <div class="form-group">
                  <label for="ram" class="control-label">RAM <span class="text-danger">*</span></label>
                  <select class="form-control" name="ram" data-plugin="select_hrm">
                    <option value="<?= $result['ram'];?>" selected="selected"><?= $result['ram'];?></option>
                    
                    <?php foreach($ram_info as $_ram): ?>
                      <?php if(strtolower(trim($result['ram'])) !== strtolower(trim($_ram['category_name']))): ?>
                        <option value="<?= $_ram['category_name']?>">
                          <?= $_ram['category_name']?>
                        </option>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="form-group">
                  <label for="storage" class="control-label">Hardisk <span class="text-danger">*</span></label>
                  <select class="form-control" name="storage" data-plugin="select_hrm">
                    <option value="<?= $result['hardisk'];?>" selected="selected"><?= $result['hardisk'];?></option>

                    <?php foreach($storage_info as $_storage): ?>
                      <?php if(strtolower(trim($result['hardisk'])) !== strtolower(trim($_storage['category_name']))): ?>
                        <option value="<?= $_storage['category_name']?>">
                          <?= $_storage['category_name']?>
                        </option>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="col-md-4">
                <div class="form-group">
                  <label for="processor">Processor <span class="text-danger">*</span> </label>
                  <select class="form-control" name="processor" data-plugin="select_hrm">
                    <option value="<?= $result['procesor'];?>" selected="selected"><?= strtoupper($result['procesor']);?></option>

                    <?php foreach($icategory_info as $pd_category): ?>
                      <?php if(strtolower(trim($result['procesor'])) !== strtolower(trim($pd_category['category_name']))): ?>
                        <option value="<?= $pd_category['category_name'] ?>"><?= $pd_category['category_name'] ?></option>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </select>
                </div>  
              </div>
              
              <div class="col-md-12">
                <div class="form-group">
                <label for="product_details">Catatan Pengecekan</label>
                <textarea class="form-control editor" name="product_description" cols="30" rows="3"><?= $result['catatan'] ?? '';?></textarea>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group">
                  <label><i class="feather icon-tag mr-1"></i>Group Harga Sewa <span class="text-danger">*</span></label>
                  <select class="form-control" name="price_group">
                    <option value="">-- Pakai Harga Default --</option>
                    <?php
                    $currentGroup = $laptop_data['price_group'] ?? $result['price_group'] ?? '';
                    foreach (($price_groups ?? []) as $grp):
                    ?>
                    <option value="<?= esc($grp) ?>" <?= $currentGroup === $grp ? 'selected' : '' ?>>
                      <?= esc($grp) ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                  <small class="text-muted">
                    Pilih group harga yang akan dipakai untuk laptop ini saat disewa.
                    Group dikelola di menu <strong>Laptop Rental → Harga Sewa</strong>.
                  </small>
                </div>
              </div>

              <div class="col-md-12 mt-4">
                <h6 class="mb-3 border-bottom pb-2"><i class="feather icon-check-square"></i> Update Indikator Pengecekan</h6>
                <div class="row">
                  <?php foreach($indikator_list as $ind): ?>
                    <?php 
                      // Check if this specific code is currently saved in the database
                      $isChecked = (strpos((string)$result['kode_pengecekan'], (string)$ind['kode_pengecekan']) !== false); 
                    ?>
                    <div class="col-md-4">
                      <div class="form-group mb-2">
                        <label class="text-muted mb-1" style="font-size: 13px;"><?= $ind['nama_pengecekan']; ?></label>
                        <select class="form-control form-control-sm" name="pengecekan[<?= $ind['kode_pengecekan']; ?>]">
                          <option value="baik" <?= $isChecked ? 'selected' : ''; ?>>Ada / Kondisi Baik</option>
                          <option value="jelek" <?= !$isChecked ? 'selected' : ''; ?>>Jelek / Tidak Ada</option>
                        </select>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
          </div>
          <?= form_close(); ?>
      </div>
    </div>
  </div>
</div>