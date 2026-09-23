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
                        <label><?= lang('Bonus.xin_select_month'); ?></label>
                        <select id="period_month" class="form-control" data-plugin="select_hrm">
                            <?php
                            $bulan = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
                            foreach ($bulan as $num => $name) { ?>
                                <option value="<?= $num; ?>" <?php if ($num == date('n')): ?> selected <?php endif; ?>><?= $name; ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col">
                        <label><?= lang('Bonus.xin_select_year'); ?></label>
                        <select id="period_year" class="form-control" data-plugin="select_hrm">
                            <?php for ($i = date('Y') - 1; $i <= date('Y') + 1; $i++) { ?>
                                <option value="<?= $i; ?>" <?php if ($i == date('Y')): ?> selected <?php endif; ?>><?= $i; ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="button" id="filter_monthly" class="btn btn-primary"><i data-feather="search"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card user-profile-list">
    <div class="card-header">
        <h5><?= lang('Bonus.xin_bonus_monthly'); ?></h5>
    </div>
    <div class="card-body">
        <div class="box-datatable table-responsive">
            <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                    <tr>
                        <th><?= lang('Dashboard.dashboard_employee'); ?></th>
                        <th><?= lang('Bonus.xin_indicators_total'); ?></th>
                        <th><?= lang('Bonus.xin_achieved'); ?></th>
                        <th><?= lang('Bonus.xin_points'); ?></th>
                        <th><?= lang('Bonus.xin_status'); ?></th>
                        <th></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="detail-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detail-modal-title"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered" id="detail-table">
                    <thead>
                        <tr>
                            <th><?= lang('Bonus.xin_indicator_name'); ?></th>
                            <th><?= lang('Bonus.xin_target_value'); ?></th>
                            <th><?= lang('Bonus.xin_actual_value'); ?></th>
                            <th><?= lang('Bonus.xin_status'); ?></th>
                            <th><?= lang('Bonus.xin_notes'); ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        var xin_table = $('#xin_table').dataTable({
            "bDestroy": true,
            "ajax": {
                url: "<?= site_url("erp/bonus/monthly_list") ?>",
                type: 'GET',
                data: function(d) {
                    d.department_id = $('#department_id').val();
                    d.period_month = $('#period_month').val();
                    d.period_year = $('#period_year').val();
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

        $('#filter_monthly').click(function() {
            if (!$('#department_id').val()) {
                toastr.warning('<?= lang('Bonus.xin_select_department'); ?>');
                return;
            }
            xin_table.api().ajax.reload();
        });

        $(document).on('click', '.view-detail', function() {
            var staff_id = $(this).data('staff_id');
            var staff_name = $(this).data('staff_name');
            $('#detail-modal-title').text(staff_name);

            $.get("<?= site_url('erp/bonus/staff_month_detail'); ?>", {
                staff_id: staff_id,
                department_id: $('#department_id').val(),
                period_month: $('#period_month').val(),
                period_year: $('#period_year').val()
            }, function(res) {
                var tbody = $('#detail-table tbody');
                tbody.empty();
                if (res.rows && res.rows.length > 0) {
                    res.rows.forEach(function(r) {
                        var status_badge = r.is_achieved == 1 ?
                            '<span class="badge badge-light-success"><?= lang('Bonus.xin_achieved'); ?></span>' :
                            '<span class="badge badge-light-danger">-</span>';

                        function cleanNum(n) {
                            n = parseFloat(n) || 0;
                            var s = n.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
                            return s === '' ? '0' : s;
                        }

                        var value_cell = '', action_cell = '';
                        if (r.is_editable) {
                            value_cell = '<input type="number" step="0.01" class="form-control form-control-sm manual-actual" value="' + cleanNum(r.actual_value) + '" data-indicator_id="' + r.indicator_id + '" style="width:100px;">';
                            action_cell = '<button type="button" class="btn btn-sm btn-light-primary save-manual" data-staff_id="' + staff_id + '" data-indicator_id="' + r.indicator_id + '"><i data-feather="save"></i></button>';
                        } else {
                            value_cell = cleanNum(r.actual_value);
                        }

                        var notes_cell = r.is_editable ?
                            '<input type="text" class="form-control form-control-sm manual-notes" value="' + (r.notes || '') + '" data-indicator_id="' + r.indicator_id + '">' :
                            (r.notes || '-');

                        tbody.append('<tr>' +
                            '<td>' + r.indicator_name + '</td>' +
                            '<td>' + cleanNum(r.target_value) + ' ' + (r.unit || '') + '</td>' +
                            '<td>' + value_cell + '</td>' +
                            '<td>' + status_badge + '</td>' +
                            '<td>' + notes_cell + '</td>' +
                            '<td>' + action_cell + '</td>' +
                            '</tr>');
                    });
                } else {
                    tbody.append('<tr><td colspan="6" class="text-center">Tidak ada data indikator.</td></tr>');
                }
                
                if (typeof feather !== 'undefined') {
                    feather.replace();
                }
                $('#detail-modal').modal('show');
            });
        });

        $(document).on('click', '.save-manual', function() {
            var staff_id = $(this).data('staff_id');
            var indicator_id = $(this).data('indicator_id');
            var actual_value = $('.manual-actual[data-indicator_id="' + indicator_id + '"]').val();
            var notes = $('.manual-notes[data-indicator_id="' + indicator_id + '"]').val();

            var postData = {
                staff_id: staff_id,
                indicator_id: indicator_id,
                department_id: $('#department_id').val(),
                period_month: $('#period_month').val(),
                period_year: $('#period_year').val(),
                actual_value: actual_value,
                notes: notes
            };

            var csrfName = 'csrf_token';
            var csrfInput = $('input[name="' + csrfName + '"]');
            if (csrfInput.length > 0) {
                postData[csrfName] = csrfInput.val();
            }

            $.ajax({
                type: 'POST',
                url: "<?= site_url('erp/bonus/save_manual_record'); ?>",
                data: postData,
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                    } else {
                        toastr.success(JSON.result);
                        $('#detail-modal').modal('hide');
                        xin_table.api().ajax.reload();
                    }
                    if (JSON.csrf_hash) {
                        $('input[name="' + csrfName + '"]').val(JSON.csrf_hash);
                    }
                },
                error: function(xhr) {
                    toastr.error('Gagal menyimpan data (status ' + xhr.status + ').');
                }
            });
        });
    });
</script>