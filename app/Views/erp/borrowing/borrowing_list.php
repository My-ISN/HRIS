<?php

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\AssetsModel;
use App\Models\AssetBorrowingModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');

$UsersModel = new UsersModel();
$RolesModel = new RolesModel();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$get_animate = '';
?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
        <li class="nav-item active"> <a href="<?= site_url('erp/borrowing-goods'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-shuffle"></span>
                <?= lang('Employees.xin_borrowing_goods'); ?>
                <div class="text-muted small">
                    <?= lang('Main.xin_view'); ?>
                    <?= lang('Employees.xin_borrowing_goods'); ?>
                </div>
            </a>
        </li>
    </ul>
</div>
<hr class="border-light m-0 mb-3">

<div class="row m-b-1 animated fadeInRight">
    <div class="col-md-12">
        <div id="add_form" class="collapse add-form <?= $get_animate; ?>" data-parent="#accordion" style="">
            <?php $attributes = array('name' => 'add_borrowing', 'id' => 'xin-form', 'autocomplete' => 'off', 'class' => 'form'); ?>
            <?php $hidden = array('user_id' => 0, 'type' => 'add_record'); ?>
            <?= form_open('erp/assets/add_borrowing', $attributes, $hidden); ?>
            <div class="row">
                <div class="col-md-12">
                    <div class="card mb-2">
                        <div id="accordion">
                            <div class="card-header">
                                <h5>
                                    <?= lang('Main.xin_add_new'); ?>
                                    <?= lang('Employees.xin_borrowing_goods'); ?>
                                </h5>
                                <div class="card-header-right"> <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i>
                                        <?= lang('Main.xin_hide'); ?>
                                    </a> </div>
                            </div>
                            <div class="card-body">
                                <div class="form-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="asset_id" class="control-label">
                                                    <?= lang('Dashboard.xin_asset'); ?>
                                                    <span class="text-danger">*</span> </label>
                                                <select class="form-control" name="asset_id" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.xin_asset'); ?>">
                                                    <option value=""></option>
                                                    <?php foreach ($assets_info as $asset) { ?>
                                                        <option value="<?= $asset['assets_id'] ?>">
                                                            <?= $asset['name'] ?>
                                                        </option>
                                                    <?php } ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="employee_id" class="control-label">
                                                    <?= lang('Dashboard.dashboard_employee'); ?>
                                                    <span class="text-danger">*</span> </label>
                                                <select class="form-control" name="employee_id" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.dashboard_employee'); ?>">
                                                    <option value=""></option>
                                                    <?php foreach ($staff_info as $staff) { ?>
                                                        <option value="<?= $staff['user_id'] ?>">
                                                            <?= $staff['first_name'] . ' ' . $staff['last_name'] ?>
                                                        </option>
                                                    <?php } ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="start_date">
                                                    <?= lang('Employees.xin_start_date'); ?>
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <div class="input-group">
                                                    <input class="form-control date" placeholder="<?= lang('Employees.xin_start_date'); ?>" name="start_date" type="text" value="">
                                                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="end_date">
                                                    <?= lang('Employees.xin_end_date'); ?>
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <div class="input-group">
                                                    <input class="form-control date" placeholder="<?= lang('Employees.xin_end_date'); ?>" name="end_date" type="text" value="">
                                                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="description">
                                                    <?= lang('Main.xin_description'); ?>
                                                </label>
                                                <textarea class="form-control editor" placeholder="<?= lang('Main.xin_description'); ?>" name="description" cols="30" rows="2" id="description"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer text-right">
                                <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="false">
                                    <?= lang('Main.xin_reset'); ?>
                                </button>
                                &nbsp;
                                <button type="submit" class="btn btn-primary">
                                    <?= lang('Main.xin_save'); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?= form_close(); ?>
        </div>
        <div class="card user-profile-list">
            <div class="card-header">
                <h5>
                    <?= lang('Main.xin_list_all'); ?>
                    <?= lang('Employees.xin_borrowing_goods'); ?>
                </h5>
                <div class="card-header-right"> <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
                        <?= lang('Main.xin_add_new'); ?>
                    </a> </div>
            </div>
            <div class="card-body">
                <div class="box-datatable table-responsive">
                    <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                        <thead>
                            <tr>
                                <th><?= lang('Employees.xin_asset_name'); ?></th>
                                <th><?= lang('Dashboard.dashboard_employee'); ?></th>
                                <th><?= lang('Employees.xin_start_date'); ?></th>
                                <th><?= lang('Employees.xin_end_date'); ?></th>
                                <th><?= lang('Main.xin_action'); ?></th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        var xin_table = $('#xin_table').DataTable({
            "bDestroy": true,
            "ajax": {
                url: "<?= site_url("erp/borrowing/borrowing_list") ?>",
                type: 'GET'
            },
            "language": {
                "lengthMenu": dt_lengthMenu,
                "zeroRecords": dt_zeroRecords,
                "info": dt_info,
                "infoEmpty": dt_infoEmpty,
                "infoFiltered": dt_infoFiltered,
                "search": dt_search,
                "paginate": {
                    "first": dt_first,
                    "previous": dt_previous,
                    "next": dt_next,
                    "last": dt_last
                },
            },
            "fnDrawCallback": function(settings) {
                $('[data-toggle="tooltip"]').tooltip();
            }
        });

        /* Add Borrowing */
        $("#xin-form").submit(function(e) {
            e.preventDefault();
            var obj = $(this),
                action = obj.attr('name');
            $('.save').prop('disabled', true);
            $.ajax({
                type: "POST",
                url: e.target.action,
                data: obj.serialize() + "&is_ajax=1&add_type=borrowing&form=" + action,
                cache: false,
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                        $('input[name="csrf_token"]').val(JSON.csrf_hash);
                        if (typeof Ladda !== 'undefined') Ladda.stopAll();
                        $('.save').prop('disabled', false);
                    } else {
                        xin_table.ajax.reload(function() {
                            toastr.success(JSON.result);
                        }, true);
                        $('input[name="csrf_token"]').val(JSON.csrf_hash);
                        $('#add_form').collapse('hide');
                        $('#xin-form')[0].reset();
                        if (typeof Ladda !== 'undefined') Ladda.stopAll();
                        $('.save').prop('disabled', false);
                    }
                },
                error: function(err) {
                    toastr.error('Terjadi kesalahan saat menyimpan data.');
                    if (typeof Ladda !== 'undefined') Ladda.stopAll();
                    $('.save').prop('disabled', false);
                }
            });
        });

        /* Delete borrowing */
        $(document).on("click", ".delete", function() {
            $('input[name=_token]').val($(this).data('record-id'));
            $('#token_type').val($(this).data('type'));
            $('#delete_record').attr('action', "<?= site_url('erp/employees/delete_borrowing_asset') ?>");
        });
    });
</script>