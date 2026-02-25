<?php
// File: app/Views/erp/inventory/dialog_laptop_prices.php
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\CountryModel;
use App\Models\LaptoppriceModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$UsersModel = new UsersModel();            
$CountryModel = new CountryModel();
$LaptoppriceModel = new LaptoppriceModel();

if($request->getGet('field_id')){
    $field_id = $request->getGet('field_id');
    $ifield_id = udecode($field_id);
    $result = $LaptoppriceModel->where('price_id', $ifield_id)->first();
    $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    $all_countries = $CountryModel->orderBy('country_id', 'ASC')->findAll();
?>

<div class="modal-header">
  <h5 class="modal-title">
    <?= lang('Main.xin_edit_warehouse');?> <span class="font-weight-light"><?= lang('Main.xin_information');?></span><br>
    <small class="text-muted"><?= lang('Main.xin_below_required_info');?></small>
  </h5>
  <button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button>
</div>

<?php
$attributes = ['name' => 'edit_laptop_price', 'id' => 'edit_laptop_price', 'autocomplete' => 'off', 'class'=>'m-b-1'];
$hidden = ['_method' => 'EDIT', 'price_id' => $field_id];
echo form_open_multipart('erp/laptopprice/update_laptop_price', $attributes, $hidden);
echo csrf_field();
?>

<div class="modal-body">
  <div class="row">
    <div class="col-md-4">
      <div class="form-group">
        <label for="min_qty"><?= lang('Main.xin_min_qty');?> <span class="text-danger">*</span></label>
        <input class="form-control" placeholder="<?= lang('Main.xin_min_qty');?>" name="min_qty" type="text" value="<?= old('min_qty', $result['min_qty']); ?>">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label for="max_qty"><?= lang('Main.xin_max_qty');?> <span class="text-danger">*</span></label>
        <input class="form-control" placeholder="<?= lang('Main.xin_max_qty');?>" name="max_qty" type="text" value="<?= old('max_qty', $result['max_qty']); ?>">
      </div>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <label for="price_per_unit"><?= lang('Main.xin_price_per_unit');?> <span class="text-danger">*</span></label>
        <?php
          $raw_price = preg_replace('/[^\d].*/', '', $result['price_per_unit']);
        ?>
        <input class="form-control" placeholder="<?= lang('Main.xin_price_per_unit');?>" name="price_per_unit" type="text" value="<?= old('price_per_unit', $raw_price); ?>">
      </div>
    </div>
  </div>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close');?></button>
  <button type="submit" class="btn btn-primary"><?= lang('Main.xin_update');?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
$(document).ready(function(){
    Ladda.bind('button[type=submit]');
    $("#edit_laptop_price").submit(function(e){
        e.preventDefault();
        var fd = new FormData(this);
        fd.append("is_ajax", 1);
        fd.append("type", 'edit_record');
        fd.append("form", 'edit_laptop_price');
        $.ajax({
            url: e.target.action,
            type: "POST",
            data: fd,
            contentType: false,
            cache: false,
            processData: false,
            success: function(JSON) {
                if (JSON.error) {
                    toastr.error(JSON.error);
                    $('input[name="csrf_test_name"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                } else {
                    $('#xin_table').DataTable().ajax.reload(null, false);
                    toastr.success(JSON.result);
                    $('.edit-modal-data').modal('toggle');
                    Ladda.stopAll();
                }
            },
            error: function() {
                toastr.error('<?= lang('Main.xin_error_msg');?>');
                Ladda.stopAll();
            }
        });
    });
});
</script>

<?php } ?>