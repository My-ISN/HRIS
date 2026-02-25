<?php 
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\AssetsModel;
use App\Models\AssetscategoryModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');

$UsersModel = new UsersModel();
$RolesModel = new RolesModel();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
/*
* Product Category - View Page
*/
?>
<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div class="row m-b-1 animated fadeInRight">
      <?php if(in_array('product_category2',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
      <div class="col-md-4">
        <div class="card">
          <div class="card-header with-elements"> <span class="card-header-title mr-2"><strong>
            <?= lang('Main.xin_add_new');?>
            </strong>
            <?= lang('Inventory.xin_shipping_cost');?>
            </span> </div>
          <div class="card-body">
            <?php $attributes = array('name' => 'add_biaya_kirim', 'id' => 'xin-form', 'autocomplete' => 'off');?>
            <?php $hidden = array('user_id' => 0);?>
            <?= form_open('erp/types/add_biaya_kirim', $attributes, $hidden);?>
            <div class="form-group">
              <label for="name">
                <?= lang('Inventory.xin_location');?>
                <span class="text-danger">*</span> </label>
              <input type="text" class="form-control" name="name" placeholder="<?= lang('Inventory.xin_location');?>">
            </div>

            <div class="form-group">
              <label for="field_one">
                <?= lang('Inventory.xin_cost');?>
                <span class="text-danger">*</span> </label>
              <input type="text" class="form-control format-cost" name="field_one" placeholder="<?= lang('Inventory.xin_shipping_cost');?>">
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="submit" class="btn btn-primary">
            <?= lang('Main.xin_save');?>
            </button>
          </div>
          <?= form_close(); ?>
        </div>
      </div>
      <?php $colmdval = 'col-md-8';?>
      <?php } else {?>
      <?php $colmdval = 'col-md-12';?>
      <?php } ?>
      <div class="<?= $colmdval;?>">
        <div class="card user-profile-list">
          <div class="card-header with-elements"> <span class="card-header-title mr-2"><strong>
            <?= lang('Main.xin_list_all');?>
            </strong>
            <?= lang('Inventory.xin_shipping_cost');?>
            </span> </div>
          <div class="card-body">
            <div class="box-datatable table-responsive">
              <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                  <tr>
                    <th><i class="fas fa-braille"></i>
                      <?= lang('Inventory.xin_location');?></th>
                    <th>
                      <?= lang('Inventory.xin_cost');?>
                    </th>
                  </tr>
                </thead>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
  const costInput = document.querySelector('.format-cost');

  costInput.addEventListener('input', function(e) {
    let value = this.value.replace(/\D/g, ''); // hanya angka
    if (value) {
      this.value = parseInt(value).toLocaleString('id-ID'); // format ribuan Indonesia
    } else {
      this.value = '';
    }
  });

  // Saat submit, hilangkan format ribuan agar dikirim angka mentah
  const form = document.getElementById('xin-form');
  form.addEventListener('submit', function() {
    costInput.value = costInput.value.replace(/\./g, '');
  });
});
</script>
