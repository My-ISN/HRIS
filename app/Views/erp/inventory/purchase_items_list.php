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
$xin_super_system = $SystemModel->where('setting_id', 1)->first();

// Fallback for default_currency
$default_currency = isset($xin_system['default_currency']) ? $xin_system['default_currency'] : (isset($xin_super_system['default_currency']) ? $xin_super_system['default_currency'] : 'USD');

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();


if ($user_info['user_type'] == 'staff') {
    $category_info = $ConstantsModel->where('company_id', $user_info['company_id'])->where('type', 'item_category')->orderBy('constants_id', 'ASC')->findAll();
} else {
    $category_info = $ConstantsModel->where('company_id', $usession['sup_user_id'])->where('type', 'item_category')->orderBy('constants_id', 'ASC')->findAll();
}
?>

<div id="add_form" class="collapse add-form" data-parent="#accordion">
    <div class="card mb-2">
        <div id="accordion">
            <div class="card-header">
                <h5>Add New Product</h5>
                <div class="card-header-right"> 
                    <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">
                        <i data-feather="minus"></i> <?php echo lang('Main.xin_hide');?>
                    </a> 
                </div>
            </div>
            <?php $attributes = array('name' => 'add_item', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
            <?php $hidden = array('type' => 'add_record'); ?>
            <?php echo form_open('erp/purchaseitems/add_item', $attributes, $hidden); ?>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="item_name">Item Name <span class="text-danger">*</span></label>
                            <input class="form-control" name="item_name" type="text">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="item_code">Item Code / SKU <span class="text-danger">*</span></label>
                            <input class="form-control" name="item_code" type="text">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="category_id">Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-control" data-plugin="select_hrm">
                                <option value="">Select Category</option>
                                <?php foreach($category_info as $cat) {?>
                                <option value="<?php echo $cat['constants_id'];?>"><?php echo $cat['category_name'];?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="stock">Current Stock</label>
                            <input class="form-control" name="stock" type="number" value="0">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="purchase_price">Purchase Price (Selling)</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><?php echo $default_currency;?></span></div>
                                <input class="form-control" name="purchase_price" type="text" placeholder="0">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="rental_price_daily">Rental Price (Daily)</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><?php echo $default_currency;?></span></div>
                                <input class="form-control" name="rental_price_daily" type="text" placeholder="0">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="rental_price_monthly">Rental Price (Monthly)</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><?php echo $default_currency;?></span></div>
                                <input class="form-control" name="rental_price_monthly" type="text" placeholder="0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right">
                <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="false">Reset</button>
                <button type="submit" class="btn btn-primary">Save Item</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<div class="card user-profile-list">
    <div class="card-header">
        <h5>List All Products</h5>
        <div class="card-header-right"> 
            <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0">
                <i data-feather="plus"></i> Add New Product
            </a> 
        </div>
    </div>
    <div class="card-body">
        <div class="box-datatable table-responsive">
            <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                    <tr>
                        <th>Item Name</th>
                        <th>Code</th>
                        <th>Category</th>
                        <th>Stock</th>
                        <th>Purchase Price</th>
                        <th>Rental Price (Daily)</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    var xin_table = $('#xin_table').dataTable({
        "bDestroy": true,
        "ajax": {
            url : "<?php echo site_url("erp/purchaseitems/items_list") ?>",
            type : 'GET'
        },
        "language": {
            "lengthMenu": "_MENU_",
            "search": "_INPUT_",
            "searchPlaceholder": "Search...",
            "info": "Showing _START_ to _END_ of _TOTAL_ entries",
            "paginate": {
                "previous": "Prev",
                "next": "Next"
            }
        },
        "fnDrawCallback": function(settings) {
            $('[data-toggle="tooltip"]').tooltip();          
        }
    });

    $("#xin-form").submit(function(e){
        e.preventDefault();
        var obj = $(this);
        $('.save').prop('disabled', true);
        $.ajax({
            type: "POST",
            url: e.target.action,
            data: obj.serialize(),
            cache: false,
            success: function (JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    $('.save').prop('disabled', false);
                } else {
                    toastr.success(JSON.result);
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    $('#add_form').removeAttr('style');
                    $('#add_form').removeClass('show');
                    xin_table.api().ajax.reload(function(){ 
                        toastr.success(JSON.result);
                    }, true);
                    $('.save').prop('disabled', false);
                    obj[0].reset();
                }
            }
        });
    });
});
</script>
