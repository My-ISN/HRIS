<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$LanguageModel = new LanguageModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');
$xin_system = erp_company_settings();
$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

$company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $usession['sup_user_id'];
// Hanya tampilkan staff aktif dengan Payslip Type bukan None
$StaffdetailsModel = new \App\Models\StaffdetailsModel();
$all_staff = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->where('is_active', 1)->findAll();
$staff_info = array_filter($all_staff, function($s) use ($StaffdetailsModel) {
    $detail = $StaffdetailsModel->where('user_id', $s['user_id'])->first();
    return $detail && isset($detail['salay_type']) && $detail['salay_type'] != 0;
});
?>

<div class="row">
    <div class="col-sm-12">
        <div class="card mb-2">
            <div class="card-body">
                <div class="row justify-content-center">
                    <div class="col-sm-12">
                        <div class="row align-items-center">
                            <div class="col">
                                <label for="staff_id">
                                    <?= lang('Dashboard.dashboard_employee'); ?>
                                </label>
                                <select id="staff_id" class="form-control" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.dashboard_employee'); ?>" name="staff_id">
                                    <option value="0">
                                        <?= lang('Payroll.xin_all_employees'); ?>
                                    </option>
                                    <?php foreach ($staff_info as $_user) { ?>
                                        <option value="<?= $_user['user_id'] ?>">
                                            <?= $_user['first_name'] . ' ' . $_user['last_name']; ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col">
                                <label class="form-label">
                                    <?= lang('Thr.xin_thr_year'); ?>
                                </label>
                                <select id="thr_year" class="form-control" data-plugin="select_hrm" name="thr_year">
                                    <?php for ($i = date('Y') - 2; $i <= date('Y') + 1; $i++) { ?>
                                        <option value="<?= $i; ?>" <?php if ($i == date('Y')): ?> selected <?php endif; ?>><?= $i; ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col">
                                <label class="form-label">&nbsp;</label>
                                <br />
                                <button type="button" id="filter_thr" class="btn btn-primary"><i data-feather="search"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="card user-profile-list">
    <div class="card-header">
        <h5><?= lang('Thr.xin_thr_list'); ?></h5>
    </div>
    <div class="card-body">
        <div class="box-datatable table-responsive">
            <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                    <tr>
                        <th><?= lang('Dashboard.dashboard_employee'); ?></th>
                        <th><?= lang('Employees.xin_employee_doj'); ?></th>
                        <th><?= lang('Thr.xin_masa_kerja'); ?></th>
                        <th><?= lang('Employees.xin_basic_salary'); ?></th>
                        <th><?= lang('Thr.xin_thr_amount'); ?></th>
                        <th><?= lang('Thr.xin_thr_status'); ?></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal fade thr-payment-modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?= lang('Thr.xin_make_payment'); ?></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?= form_open('erp/thr/pay_thr', array('id' => 'pay_thr_form')); ?>
            <input type="hidden" name="type" value="add_record">
            <input type="hidden" name="staff_id" id="modal_staff_id">
            <input type="hidden" name="thr_year" id="modal_thr_year">
            <input type="hidden" name="thr_amount" id="modal_thr_amount">
            <input type="hidden" name="tenure" id="modal_tenure">
            <input type="hidden" name="basic" id="modal_basic">
            <input type="hidden" name="allowance" id="modal_allowance">

            <div class="modal-body">
                <div class="form-group">
                    <label><?= lang('Thr.xin_thr_amount'); ?></label>
                    <input type="text" class="form-control" id="display_thr_amount" readonly>
                </div>
                <div class="form-group">
                    <label><?= lang('Payroll.xin_payment_method'); ?></label>
                    <select name="payment_method" class="form-control">
                        <option value="Cash"><?= lang('Thr.xin_cash'); ?></option>
                        <option value="Bank Transfer"><?= lang('Thr.xin_bank_transfer'); ?></option>
                        <option value="Cheque"><?= lang('Thr.xin_cheque'); ?></option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
                <button type="submit" class="btn btn-primary"><?= lang('Main.xin_pay'); ?></button>
            </div>
            <?= form_close(); ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        var xin_table = $('#xin_table').dataTable({
            "bDestroy": true,
            "ajax": {
                url: "<?= site_url("erp/thr/thr_list") ?>",
                type: 'GET',
                data: function(d) {
                    d.staff_id = $('#staff_id').val();
                    d.thr_year = $('#thr_year').val();
                }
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

        $('#filter_thr').click(function() {
            xin_table.api().ajax.reload();
        });

        $(document).on("click", ".make-payment", function() {
            var staff_id = $(this).data('staff_id');
            var year = $(this).data('year');
            var amount = $(this).data('amount');
            var tenure = $(this).data('tenure');
            var basic = $(this).data('basic');
            var allowance = $(this).data('allowance');

            $('#modal_staff_id').val(staff_id);
            $('#modal_thr_year').val(year);
            $('#modal_thr_amount').val(amount);
            $('#modal_tenure').val(tenure);
            $('#modal_basic').val(basic);
            $('#modal_allowance').val(allowance);
            $('#display_thr_amount').val(new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR'
            }).format(amount));
        });

        $("#pay_thr_form").submit(function(e) {
            e.preventDefault();
            var obj = $(this);
            $.ajax({
                type: "POST",
                url: e.target.action,
                data: obj.serialize(),
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                    } else {
                        toastr.success(JSON.result);
                        $('.thr-payment-modal').modal('hide');
                        xin_table.api().ajax.reload();
                    }
                }
            });
        });

        $(document).on("click", ".delete", function() {
            $('input[name=_token]').val($(this).data('record-id'));
            $('#delete_record').attr('action', '<?= site_url("erp/thr/delete_thr") ?>');
        });

        $("#delete_record").submit(function(e) {
            e.preventDefault();
            var obj = $(this);
            $.ajax({
                type: "POST",
                url: e.target.action,
                data: obj.serialize() + "&is_ajax=2&type=delete_record",
                cache: false,
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                        $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    } else {
                        $('.delete-modal').modal('toggle');
                        xin_table.api().ajax.reload(function() {
                            toastr.success(JSON.result);
                        }, true);
                        $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    }
                }
            });
        });
    });
</script>