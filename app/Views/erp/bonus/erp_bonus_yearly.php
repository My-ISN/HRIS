<div class="row">
    <div class="col-sm-12">
        <div class="card mb-2">
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col">
                        <label><?= lang('Bonus.xin_department'); ?></label>
                        <select id="department_id" class="form-control" data-plugin="select_hrm">
                            <option value=""><?= lang('Bonus.xin_select_department'); ?></option>
                            <?php foreach ($departments as $d) { ?>
                                <option value="<?= $d['department_id']; ?>" <?php if (strtolower($d['department_name']) == 'iskom sarana nusantara') { echo 'selected'; } ?>><?= $d['department_name']; ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col">
                        <label><?= lang('Bonus.xin_select_year'); ?></label>
                        <select id="bonus_year" class="form-control" data-plugin="select_hrm">
                            <?php for ($i = date('Y') - 2; $i <= date('Y') + 1; $i++) { ?>
                                <option value="<?= $i; ?>" <?php if ($i == date('Y')): ?> selected <?php endif; ?>><?= $i; ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="button" id="filter_yearly" class="btn btn-primary"><i data-feather="search"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card user-profile-list">
    <div class="card-header">
        <h5><?= lang('Bonus.xin_bonus_yearly'); ?></h5>
    </div>
    <div class="card-body">
        <div class="box-datatable table-responsive">
            <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                    <tr>
                        <th><?= lang('Dashboard.dashboard_employee'); ?></th>
                        <th><?= lang('Bonus.xin_total_points'); ?></th>
                        <th><?= lang('Bonus.xin_months_achieved'); ?></th>
                        <th><?= lang('Bonus.xin_bonus_amount'); ?></th>
                        <th><?= lang('Bonus.xin_status'); ?></th>
                        <th></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal fade bonus-payment-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bonus-payment-title"><?= lang('Bonus.xin_make_bonus_payment'); ?></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?= form_open('erp/bonus/pay_bonus', array('id' => 'pay_bonus_form')); ?>
            <input type="hidden" name="staff_id" id="modal_staff_id">
            <input type="hidden" name="department_id" id="modal_department_id">
            <input type="hidden" name="bonus_year" id="modal_bonus_year">
            <input type="hidden" name="total_points" id="modal_total_points">
            <input type="hidden" name="months_achieved" id="modal_months_achieved">
            <input type="hidden" name="point_rate" id="modal_point_rate">
            <input type="hidden" name="suggested_amount" id="modal_suggested_amount">

            <div class="modal-body">
                <div class="form-group">
                    <label><?= lang('Bonus.xin_total_points'); ?></label>
                    <input type="text" class="form-control" id="display_total_points" readonly>
                </div>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_suggested_amount'); ?></label>
                    <input type="text" class="form-control" id="display_suggested_amount" readonly>
                </div>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_bonus_amount'); ?> <span class="text-danger">*</span></label>
                    <input type="number" min="0" step="1000" name="bonus_amount" id="modal_bonus_amount" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><?= lang('Payroll.xin_payment_method'); ?></label>
                    <select name="payment_method" class="form-control">
                        <option value="Cash"><?= lang('Thr.xin_cash'); ?></option>
                        <option value="Bank Transfer"><?= lang('Thr.xin_bank_transfer'); ?></option>
                        <option value="Cheque"><?= lang('Thr.xin_cheque'); ?></option>
                    </select>
                </div>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_notes'); ?></label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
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
                url: "<?= site_url("erp/bonus/yearly_list") ?>",
                type: 'GET',
                data: function(d) {
                    d.department_id = $('#department_id').val();
                    d.bonus_year = $('#bonus_year').val();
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
                if (typeof feather !== 'undefined') {
                    feather.replace();
                }
                $('[data-toggle="tooltip"]').tooltip();
            }
        });

        $('#filter_yearly').click(function() {
            if (!$('#department_id').val()) {
                toastr.warning('<?= lang('Bonus.xin_select_department'); ?>');
                return;
            }
            xin_table.api().ajax.reload();
        });

        $(document).on('click', '.make-bonus-payment', function() {
            var d = $(this).data();
            $('#bonus-payment-title').text('<?= lang('Bonus.xin_make_bonus_payment'); ?> - ' + d.staff_name);
            $('#modal_staff_id').val(d.staff_id);
            $('#modal_department_id').val(d.department_id);
            $('#modal_bonus_year').val(d.year);
            $('#modal_total_points').val(d.total_points);
            $('#modal_months_achieved').val(d.months_achieved);
            $('#modal_point_rate').val(d.point_rate);
            $('#modal_suggested_amount').val(d.suggested_amount);
            $('#display_total_points').val(d.total_points);
            $('#display_suggested_amount').val(new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR'
            }).format(d.suggested_amount));
            $('#modal_bonus_amount').val(d.suggested_amount);
        });

        $('#pay_bonus_form').submit(function(e) {
            e.preventDefault();
            var obj = $(this);
            $.ajax({
                type: 'POST',
                url: e.target.action,
                data: obj.serialize(),
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                    } else {
                        toastr.success(JSON.result);
                        $('.bonus-payment-modal').modal('hide');
                        xin_table.api().ajax.reload();
                    }
                    if (JSON.csrf_hash) {
                        $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    }
                },
                error: function(xhr) {
                    toastr.error('Gagal memproses pembayaran (status ' + xhr.status + ').');
                }
            });
        });

        $(document).on("click", ".delete-payment", function() {
            $('input[name=_token]').val($(this).data('record-id'));
            $('#delete_record').attr('action', '<?= site_url("erp/bonus/delete_payment") ?>');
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
                },
                error: function(xhr) {
                    toastr.error('Gagal menghapus pembayaran (status ' + xhr.status + ').');
                }
            });
        });
    });
</script>