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
      <div class="card-body task-details p-0">

        <!-- ── Foto Laptop ───────────────────────────────────────────── -->
        <?php
          $gambarFile = $result['gambar'] ?? '';
          $gambarUrl  = !empty($gambarFile)
            ? base_url('uploads/products/' . $gambarFile)
            : base_url('assets/images/placeholder.png');
        ?>
        <div style="position:relative;background:#f1f5f9;">
          <img id="laptop-main-img" src="<?= $gambarUrl ?>" alt="<?= esc($result['nama_laptop']) ?>"
               style="width:100%;height:220px;object-fit:cover;display:block;">
          <!-- Tombol ganti foto -->
          <?php if(in_array('product3', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
          <label for="uploadGambarInput"
                 style="position:absolute;bottom:10px;right:10px;background:rgba(0,0,0,.55);color:#fff;border-radius:8px;padding:6px 12px;cursor:pointer;font-size:12px;margin:0;">
            <i class="feather icon-camera mr-1"></i> Ganti Foto
          </label>
          <input type="file" id="uploadGambarInput" accept="image/*" style="display:none;">
          <?php endif; ?>
        </div>

        <div class="px-3 pt-3 pb-2">
          <ul class="list-unstyled mb-0">
            <li class="mb-2"><i class="feather icon-cpu text-primary mr-2"></i> <strong>Processor:</strong> <?= strtoupper($result['procesor']);?></li>
            <li class="mb-2"><i class="feather icon-server text-success mr-2"></i> <strong>RAM:</strong> <?= $result['ram'];?></li>
            <li class="mb-2"><i class="feather icon-hard-drive text-info mr-2"></i> <strong>Hardisk:</strong> <?= $result['hardisk'];?></li>
            <?php if (!empty($result['catatan'])): ?>
            <li class="mb-2 mt-2 text-muted" style="font-size:13px;"><i class="feather icon-file-text mr-1"></i> <?= nl2br(esc($result['catatan']));?></li>
            <?php endif; ?>
          </ul>
        </div>

        <hr class="my-2">
        <div class="px-3 pb-3">
          <h6 class="mb-2">Status Pengecekan</h6>
          <ul class="list-unstyled mb-0">
            <?php foreach($indikator_list as $ind): ?>
              <?php $ok = strpos((string)$result['kode_pengecekan'], $ind['kode_pengecekan']) !== false; ?>
              <li class="mb-1" style="font-size:13px;">
                <?php if($ok): ?>
                  <i class="feather icon-check-circle text-success mr-1"></i> <?= $ind['nama_pengecekan']; ?>
                <?php else: ?>
                  <i class="feather icon-x-circle text-danger mr-1"></i> <?= $ind['nama_pengecekan']; ?>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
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
              </div><!-- end row -->

          <div class="card-footer text-right">
            <a href="<?= site_url('erp/product-list') ?>" class="btn btn-light mr-2">Kembali</a>
            <button type="submit" class="btn btn-primary"><i class="feather icon-save mr-1"></i> Simpan Perubahan</button>
          </div>
          <?= form_close(); ?>
      </div><!-- end card-body -->
    </div><!-- end card -->
  </div><!-- end col-lg-8 -->
</div><!-- end row -->
<script>
$(document).ready(function() {

  // ── Upload ganti foto laptop ─────────────────────────────────────────
  $('#uploadGambarInput').on('change', function() {
    var file = this.files[0];
    if (!file) return;

    // Preview langsung
    var reader = new FileReader();
    reader.onload = function(e) {
      $('#laptop-main-img').attr('src', e.target.result);
    };
    reader.readAsDataURL(file);

    // Upload ke server
    var formData = new FormData();
    formData.append('product_image', file);
    formData.append('token', '<?= $segment_id ?>');
    formData.append('type', 'edit_record');
    formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

    $.ajax({
      url: '<?= site_url("erp/products/update_product_image") ?>',
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      success: function(res) {
        if (res.error && res.error !== '') {
          toastr.error(res.error);
          // Kembalikan gambar lama jika gagal
          $('#laptop-main-img').attr('src', '<?= $gambarUrl ?>');
        } else {
          toastr.success('Foto berhasil diperbarui');
        }
      },
      error: function() {
        toastr.error('Gagal upload foto');
        $('#laptop-main-img').attr('src', '<?= $gambarUrl ?>');
      }
    });
  });

  // ── Submit form update_product via AJAX ──────────────────────────────
  $('#update_product').on('submit', function(e) {
    e.preventDefault();
    var obj = $(this);
    $.ajax({
      type: 'POST',
      url: e.target.action,
      data: obj.serialize() + '&is_ajax=1&type=edit_record&form=update_product',
      cache: false,
      success: function(res) {
        if (res.error && res.error !== '') {
          toastr.error(res.error);
        } else {
          toastr.success(res.result || 'Data berhasil diperbarui');
        }
        $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
      }
    });
  });

});
</script>
