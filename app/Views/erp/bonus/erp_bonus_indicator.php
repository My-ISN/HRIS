<?php
use App\Models\DepartmentModel;
?>

<div class="row">
    <div class="col-lg-8">
        <div class="card user-profile-list">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><?= lang('Bonus.xin_bonus_indicator'); ?></h5>
                <button type="button" class="btn btn-primary" id="add-indicator-btn" data-toggle="modal" data-target="#indicator-modal">
                    <i data-feather="plus"></i> <?= lang('Bonus.xin_add_indicator'); ?>
                </button>
            </div>
            <div class="card-body">
                <div class="box-datatable table-responsive">
                    <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                        <thead>
                            <tr>
                                <th><?= lang('Bonus.xin_department'); ?> / <?= lang('Bonus.xin_designation'); ?></th>
                                <th><?= lang('Bonus.xin_indicator_name'); ?></th>
                                <th><?= lang('Bonus.xin_source_type'); ?></th>
                                <th><?= lang('Bonus.xin_target_value'); ?></th>
                                <th><?= lang('Bonus.xin_weight'); ?></th>
                                <th><?= lang('Bonus.xin_status'); ?></th>
                                <th></th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5><?= lang('Bonus.xin_point_rate_setting'); ?></h5>
            </div>
            <div class="card-body">
                <p class="text-muted"><small><?= lang('Bonus.xin_point_rate_setting'); ?>: 1 <?= lang('Bonus.xin_points'); ?> = Rp ... <?= lang('Bonus.xin_department'); ?>/<?= lang('Bonus.xin_select_year'); ?></small></p>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_department'); ?></label>
                    <select id="rate_department_id" class="form-control" data-plugin="select_hrm">
                        <?php foreach ($departments as $d) { ?>
                            <option value="<?= $d['department_id']; ?>"><?= $d['department_name']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_select_year'); ?></label>
                    <select id="rate_year" class="form-control" data-plugin="select_hrm">
                        <?php for ($i = date('Y') - 1; $i <= date('Y') + 1; $i++) { ?>
                            <option value="<?= $i; ?>" <?php if ($i == date('Y')): ?> selected <?php endif; ?>><?= $i; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_point_rate'); ?></label>
                    <input type="number" min="0" step="1000" class="form-control" id="rate_point_rate">
                </div>
                <button type="button" class="btn btn-primary btn-block" id="save_rate_btn"><?= lang('Main.xin_save'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- Indicator Modal -->
<div class="modal fade" id="indicator-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="indicator-modal-title"><?= lang('Bonus.xin_add_indicator'); ?></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?= form_open('erp/bonus/save_indicator', array('id' => 'indicator_form')); ?>
            <input type="hidden" name="indicator_id" id="f_indicator_id" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label><?= lang('Bonus.xin_department'); ?> <span class="text-danger">*</span></label>
                    <select name="department_id" id="f_department_id" class="form-control" required>
                        <?php foreach ($departments as $d) { ?>
                            <option value="<?= $d['department_id']; ?>"><?= $d['department_name']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_designation'); ?></label>
                    <select name="designation_id" id="f_designation_id" class="form-control">
                        <option value=""><?= lang('Bonus.xin_all_designations'); ?></option>
                    </select>
                    <small class="text-muted"><?= lang('Bonus.xin_designation_hint'); ?></small>
                </div>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_staff'); ?></label>
                    <select name="staff_id" id="f_staff_id" class="form-control">
                        <option value=""><?= lang('Bonus.xin_all_staff'); ?></option>
                    </select>
                    <small class="text-muted"><?= lang('Bonus.xin_staff_hint'); ?></small>
                </div>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_indicator_name'); ?> <span class="text-danger">*</span></label>
                    <input type="text" name="indicator_name" id="f_indicator_name" class="form-control" required placeholder="Contoh: Anter Laptop, Deal CRM, Todolist Selesai, Idea Creative">
                </div>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_description'); ?></label>
                    <textarea name="description" id="f_description" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_source_type'); ?> <span class="text-danger">*</span></label>
                    <select name="source_type" id="f_source_type" class="form-control" required>
                        <option value="manual"><?= lang('Bonus.xin_source_manual'); ?></option>
                        <option value="attendance"><?= lang('Bonus.xin_source_attendance'); ?></option>
                        <option value="crm_followup"><?= lang('Bonus.xin_source_crm_followup'); ?></option>
                        <option value="task"><?= lang('Bonus.xin_source_task'); ?></option>
                        <option value="kurir_delivery"><?= lang('Bonus.xin_source_kurir_delivery'); ?></option>
                    </select>
                </div>
                <div class="form-group" id="attendance_mode_wrapper" style="display:none;">
                    <label><?= lang('Bonus.xin_attendance_mode'); ?></label>
                    <select name="attendance_mode" id="f_attendance_mode" class="form-control">
                        <option value="present"><?= lang('Bonus.xin_attendance_present'); ?></option>
                        <option value="late_max"><?= lang('Bonus.xin_attendance_late_max'); ?></option>
                        <option value="late_minutes"><?= lang('Bonus.xin_attendance_late_minutes'); ?></option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label><?= lang('Bonus.xin_target_value'); ?> <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="target_value" id="f_target_value" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label><?= lang('Bonus.xin_unit'); ?></label>
                            <input type="text" name="unit" id="f_unit" class="form-control" placeholder="client, deal, hari">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label><?= lang('Bonus.xin_weight'); ?> <span class="text-danger">*</span></label>
                    <input type="number" min="1" name="weight" id="f_weight" class="form-control" required value="1">
                </div>
                <div class="form-group form-check">
                    <input type="checkbox" class="form-check-input" name="is_active" id="f_is_active" value="1" checked>
                    <label class="form-check-label" for="f_is_active"><?= lang('Main.xin_active'); ?></label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
                <button type="submit" class="btn btn-primary"><?= lang('Main.xin_save'); ?></button>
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
                url: "<?= site_url("erp/bonus/indicator_list") ?>",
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

        // Semua designation & staff milik company ini (dari PHP)
        var all_designations = <?= json_encode($designations) ?>;
        var all_staff = <?= json_encode($staff_list ?? []) ?>;

        function populate_designations(department_id, selected_designation_id) {
            var $sel = $('#f_designation_id');
            $sel.empty();
            $sel.append($('<option>', { value: '', text: '<?= lang('Bonus.xin_all_designations'); ?>' }));
            all_designations
                .filter(function(des) { return String(des.department_id) === String(department_id); })
                .forEach(function(des) {
                    $sel.append($('<option>', { value: des.designation_id, text: des.designation_name }));
                });
            if (selected_designation_id) {
                $sel.val(selected_designation_id);
            }
        }

        function populate_staff(department_id, designation_id, selected_staff_id) {
            var $sel = $('#f_staff_id');
            $sel.empty();
            $sel.append($('<option>', { value: '', text: '<?= lang('Bonus.xin_all_staff'); ?>' }));
            all_staff
                .filter(function(st) {
                    var dept_ok = !department_id || String(st.department_id) === String(department_id);
                    var des_ok = !designation_id || String(st.designation_id) === String(designation_id);
                    return dept_ok && des_ok;
                })
                .forEach(function(st) {
                    var sname = (st.first_name || '') + ' ' + (st.last_name || '');
                    $sel.append($('<option>', { value: st.user_id, text: $.trim(sname) }));
                });
            if (selected_staff_id) {
                $sel.val(selected_staff_id);
            }
        }

        function update_dropdowns(department_id, selected_designation_id, selected_staff_id) {
            populate_designations(department_id, selected_designation_id);
            populate_staff(department_id, selected_designation_id, selected_staff_id);
        }

        function toggle_attendance_mode() {
            if ($('#f_source_type').val() == 'attendance') {
                $('#attendance_mode_wrapper').show();
            } else {
                $('#attendance_mode_wrapper').hide();
            }
        }
        $('#f_source_type').on('change', toggle_attendance_mode);

        $('#f_department_id').on('change', function() {
            update_dropdowns($(this).val(), null, null);
        });
        $('#f_designation_id').on('change', function() {
            populate_staff($('#f_department_id').val(), $(this).val(), null);
        });
        update_dropdowns($('#f_department_id').val(), null, null); // isi awal saat halaman dibuka

        $('#add-indicator-btn').click(function() {
            $('#indicator_form')[0].reset();
            $('#f_indicator_id').val('');
            update_dropdowns($('#f_department_id').val(), null, null);
            $('#indicator-modal-title').text('<?= lang('Bonus.xin_add_indicator'); ?>');
            toggle_attendance_mode();
        });

        $(document).on('click', '.edit-indicator', function() {
            var d = $(this).data();
            $('#f_indicator_id').val(d.id);
            $('#f_department_id').val(d.department_id);
            update_dropdowns(d.department_id, d.designation_id, d.staff_id);
            $('#f_indicator_name').val(d.indicator_name);
            $('#f_description').val(d.description);
            $('#f_source_type').val(d.source_type).trigger('change');
            $('#f_attendance_mode').val(d.attendance_mode);
            $('#f_target_value').val(d.target_value);
            $('#f_unit').val(d.unit);
            $('#f_weight').val(d.weight);
            $('#f_is_active').prop('checked', d.is_active == 1);
            $('#indicator-modal-title').text('<?= lang('Bonus.xin_edit_indicator'); ?>');
            $('#indicator-modal').modal('show');
        });

        $("#indicator_form").submit(function(e) {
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
                        $('#indicator-modal').modal('hide');
                        xin_table.api().ajax.reload();
                    }
                    if (JSON.csrf_hash) $('input[name="csrf_token"]').val(JSON.csrf_hash);
                },
                error: function(xhr) {
                    toastr.error('Gagal menyimpan indikator (status ' + xhr.status + '). Coba refresh halaman.');
                }
            });
        });

        $(document).on("click", ".delete-indicator", function() {
            $('input[name=_token]').val($(this).data('record-id'));
            $('#delete_record').attr('action', '<?= site_url("erp/bonus/delete_indicator") ?>');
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

        // Point rate box
        function load_point_rate() {
            $.get("<?= site_url('erp/bonus/get_point_rate'); ?>", {
                department_id: $('#rate_department_id').val(),
                bonus_year: $('#rate_year').val()
            }, function(res) {
                $('#rate_point_rate').val(res.point_rate);
            });
        }
        $('#rate_department_id, #rate_year').on('change', load_point_rate);
        load_point_rate();

        $('#save_rate_btn').click(function() {
            $.ajax({
                type: 'POST',
                url: "<?= site_url('erp/bonus/save_point_rate'); ?>",
                data: {
                    department_id: $('#rate_department_id').val(),
                    bonus_year: $('#rate_year').val(),
                    point_rate: $('#rate_point_rate').val(),
                    csrf_token: $('input[name="csrf_token"]').val()
                },
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                    } else {
                        toastr.success(JSON.result);
                    }
                    if (JSON.csrf_hash) $('input[name="csrf_token"]').val(JSON.csrf_hash);
                }
            });
        });
    });
</script>
