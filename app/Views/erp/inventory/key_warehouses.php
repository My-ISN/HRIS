<?php
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\CompetitorsModel; // Model baru untuk kompetitor

$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$CompetitorsModel = new CompetitorsModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$get_animate = '';
?>
<?php if(in_array('competitor2',staff_role_resource()) || $user_info['user_type'] == 'company') {?>

<div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
  <div class="card mb-2">
    <div id="accordion">
      <div class="card-header">
        <h5>
          <?= lang('Main.xin_add_new');?>
          <?= lang('Inventory.xin_warehouses');?>
        </h5>
        <div class="card-header-right"> <a  data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i>
          <?= lang('Main.xin_hide');?>
          </a> </div>
      </div>
      <?php $attributes = array('name' => 'add_competitor', 'id' => 'xin-form', 'autocomplete' => 'off');?>
      <?php $hidden = array('user_id' => 1);?>
      <?php echo form_open('erp/competitor/add_competitor', $attributes, $hidden);?>
      <div class="card-body">
        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label for="nama_kompetitor">
                <?= lang('Inventory.xin_warehouse_name');?>
                <span class="text-danger">*</span> </label>
              <input class="form-control" placeholder="<?= lang('Inventory.xin_warehouse_name');?>" name="nama_kompetitor" type="text" value="">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label for="link_toko">
                <?= lang('Main.xin_contact_number');?>
                <span class="text-danger">*</span></label>
              <input class="form-control" placeholder="<?= lang('Main.xin_contact_number');?>" name="link_toko" type="text" value="">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label for="keterangan">
                <?= lang('Main.xin_city');?>
              </label>
              <input class="form-control" placeholder="<?= lang('Main.xin_city');?>" name="keterangan" type="text" value="">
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
      <?= form_close(); ?>
    </div>
  </div>
</div>
<?php } ?>
<div class="card user-profile-list">
  <div class="card-header">
    <h5>
      <?= lang('Main.xin_list_all');?>
      <?= lang('Inventory.xin_warehouses');?>
    </h5>
    <?php if(in_array('competitor2',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
    <div class="card-header-right"> <a  data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
      <?= lang('Main.xin_add_new');?>
      </a> </div>
    <?php } ?>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table">
        <thead>
          <tr>
            <th width="250"><?= lang('Inventory.xin_warehouse_name');?></th>
            <th><?= lang('Main.xin_contact_number');?></th>
            <th><?= lang('Main.xin_city');?></th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>