<?php
use App\Models\DepartmentModel;
?>

<div class="row">
    <div class="col-lg-8">
        <div class="card user-profile-list shadow-sm" style="border-radius: 12px; border: 1px solid #e9ecef;">
            <div class="card-header py-3 d-flex justify-content-between align-items-center bg-white" style="border-bottom: 1px solid #edf2f7; border-radius: 12px 12px 0 0;">
                <div>
                    <h5 class="mb-0 font-weight-bold text-dark"><i class="feather icon-award mr-2 text-primary"></i><?= lang('Bonus.xin_bonus_indicator'); ?></h5>
                    <small class="text-muted">Master KPI dan parameter pengukuran bonus performa karyawan</small>
                </div>
                <button type="button" class="btn btn-primary shadow-sm font-weight-bold" id="add-indicator-btn" data-toggle="modal" data-target="#indicator-modal" style="border-radius: 8px; font-size: 13px; padding: 7px 16px;">
                    <i class="feather icon-plus-circle mr-1"></i> <?= lang('Bonus.xin_add_indicator'); ?>
                </button>
            </div>
            <div class="card-body p-3">
                <div class="box-datatable table-responsive">
                    <table class="datatables-demo table table-striped table-hover table-bordered mb-0" id="xin_table" style="font-size: 13px;">
                        <thead>
                            <tr class="text-dark bg-light">
                                <th style="min-width: 140px;"><?= lang('Bonus.xin_department'); ?> / <?= lang('Bonus.xin_designation'); ?></th>
                                <th style="min-width: 180px;"><?= lang('Bonus.xin_indicator_name'); ?></th>
                                <th style="min-width: 130px;"><?= lang('Bonus.xin_source_type'); ?></th>
                                <th><?= lang('Bonus.xin_target_value'); ?></th>
                                <th><?= lang('Bonus.xin_weight'); ?></th>
                                <th><?= lang('Bonus.xin_status'); ?></th>
                                <th style="width: 80px; text-align: center;"><?= lang('Main.xin_action'); ?></th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm" style="border-radius: 12px; border: 1px solid #e9ecef;">
            <div class="card-header py-3 bg-white" style="border-bottom: 1px solid #edf2f7; border-radius: 12px 12px 0 0;">
                <h5 class="mb-0 font-weight-bold text-dark"><i class="feather icon-dollar-sign mr-2 text-success"></i><?= lang('Bonus.xin_point_rate_setting'); ?></h5>
            </div>
            <div class="card-body p-3">
                <div class="p-2 px-3 mb-3 text-muted" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12px;">
                    <i class="feather icon-info mr-1 text-primary"></i> 1 <?= lang('Bonus.xin_points'); ?> = Rp ... per <?= lang('Bonus.xin_department'); ?> per <?= lang('Bonus.xin_select_year'); ?>
                </div>
                <div class="form-group mb-3">
                    <label class="font-weight-bold mb-1" style="font-size: 12.5px;"><?= lang('Bonus.xin_department'); ?></label>
                    <select id="rate_department_id" class="form-control" data-plugin="select_hrm" style="border-radius: 6px;">
                        <?php foreach ($departments as $d) { ?>
                            <option value="<?= $d['department_id']; ?>"><?= $d['department_name']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="form-group mb-3">
                    <label class="font-weight-bold mb-1" style="font-size: 12.5px;"><?= lang('Bonus.xin_select_year'); ?></label>
                    <select id="rate_year" class="form-control" data-plugin="select_hrm" style="border-radius: 6px;">
                        <?php for ($i = date('Y') - 1; $i <= date('Y') + 1; $i++) { ?>
                            <option value="<?= $i; ?>" <?php if ($i == date('Y')): ?> selected <?php endif; ?>><?= $i; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="form-group mb-3">
                    <label class="font-weight-bold mb-1" style="font-size: 12.5px;"><?= lang('Bonus.xin_point_rate'); ?></label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text font-weight-bold" style="background: #f8fafc; font-size: 12.5px;">Rp</span>
                        </div>
                        <input type="number" min="0" step="1000" class="form-control" id="rate_point_rate" placeholder="Contoh: 50000" style="border-radius: 0 6px 6px 0;">
                    </div>
                </div>
                <button type="button" class="btn btn-primary btn-block font-weight-bold shadow-sm" id="save_rate_btn" style="border-radius: 8px; height: 38px;">
                    <i class="feather icon-save mr-1"></i> <?= lang('Main.xin_save'); ?> Rate Poin
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Indicator Modal (Add & Edit) -->
<div class="modal fade" id="indicator-modal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content shadow-lg" style="border-radius: 14px; border: none; overflow: hidden;">
            <div class="modal-header py-3 px-4" style="background: #f8fafc; border-bottom: 1px solid #edf2f7;">
                <div class="d-flex align-items-center">
                    <div class="mr-3" style="width: 40px; height: 40px; border-radius: 10px; background: rgba(114, 103, 239, 0.12); display: flex; align-items: center; justify-content: center; color: #7267ef; font-size: 18px;">
                        <i class="feather icon-target"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold text-dark mb-0" id="indicator-modal-title"><?= lang('Bonus.xin_add_indicator'); ?></h5>
                        <small class="text-muted">Konfigurasi KPI & perhitungan bonus performa karyawan</small>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 26px; font-weight: 300; opacity: 0.5;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <?= form_open('erp/bonus/save_indicator', array('id' => 'indicator_form', 'autocomplete' => 'off')); ?>
            <input type="hidden" name="indicator_id" id="f_indicator_id" value="">

            <div class="modal-body p-4" style="background: #fff;">
                <!-- SECTION 1: Cakupan & Target Penerima -->
                <div class="p-3 mb-3" style="background: #fcfdfe; border: 1px solid #e9ecef; border-radius: 10px;">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge badge-light-primary mr-2 font-weight-bold" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">1</span>
                        <h6 class="font-weight-bold mb-0 text-dark" style="font-size: 13px;">Cakupan & Target Penerima</h6>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="form-label font-weight-bold mb-1" style="font-size: 12px; color: #4a5568;"><?= lang('Bonus.xin_department'); ?> <span class="text-danger">*</span></label>
                            <select name="department_id" id="f_department_id" class="form-control" required style="border-radius: 6px; font-size: 13px;">
                                <?php foreach ($departments as $d) { ?>
                                    <option value="<?= $d['department_id']; ?>"><?= $d['department_name']; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label font-weight-bold mb-1" style="font-size: 12px; color: #4a5568;"><?= lang('Bonus.xin_designation'); ?></label>
                            <div id="f_designation_checkboxes" style="border:1px solid #ced4da;border-radius:6px;padding:8px;max-height:130px;overflow-y:auto;background:#fff;">
                                <small class="text-muted"><?= lang('Bonus.xin_all_designations'); ?></small>
                            </div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label font-weight-bold mb-1" style="font-size: 12px; color: #4a5568;"><?= lang('Bonus.xin_staff'); ?></label>
                            <select name="staff_id" id="f_staff_id" class="form-control" style="border-radius: 6px; font-size: 13px;">
                                <option value=""><?= lang('Bonus.xin_all_staff'); ?></option>
                            </select>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-1" style="font-size: 11px; line-height: 1.4;">
                        <i class="feather icon-info mr-1 text-primary"></i>Pilih divisi umum untuk semua staff, atau tentukan jabatan/staff tertentu untuk target perorangan.
                    </small>
                </div>

                <!-- SECTION 2: Spesifikasi & Sumber Pengukuran -->
                <div class="p-3 mb-3" style="background: #fcfdfe; border: 1px solid #e9ecef; border-radius: 10px;">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge badge-light-primary mr-2 font-weight-bold" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">2</span>
                        <h6 class="font-weight-bold mb-0 text-dark" style="font-size: 13px;">Spesifikasi Indikator & Sumber Data</h6>
                    </div>
                    <div class="row">
                        <div class="col-md-7 mb-2">
                            <label class="form-label font-weight-bold mb-1" style="font-size: 12px; color: #4a5568;"><?= lang('Bonus.xin_indicator_name'); ?> <span class="text-danger">*</span></label>
                            <input type="text" name="indicator_name" id="f_indicator_name" class="form-control" required placeholder="Contoh: Anter Laptop Tepat Waktu, Closing Deal CRM, Task Selesai" style="border-radius: 6px; font-size: 13px;">
                        </div>
                        <div class="col-md-5 mb-2">
                            <label class="form-label font-weight-bold mb-1" style="font-size: 12px; color: #4a5568;"><?= lang('Bonus.xin_source_type'); ?> <span class="text-danger">*</span></label>
                            <select name="source_type" id="f_source_type" class="form-control" required style="border-radius: 6px; font-size: 13px;">
                                <option value="manual"><?= lang('Bonus.xin_source_manual'); ?></option>
                                <option value="attendance"><?= lang('Bonus.xin_source_attendance'); ?></option>
                                <option value="crm_followup"><?= lang('Bonus.xin_source_crm_followup'); ?></option>
                                <option value="task"><?= lang('Bonus.xin_source_task'); ?></option>
                                <option value="kurir_delivery"><?= lang('Bonus.xin_source_kurir_delivery'); ?></option>
                                <option value="creative_ideas"><?= lang('Bonus.xin_source_creative_ideas'); ?></option>
                                <option value="todo_list"><?= lang('Bonus.xin_source_todo_list'); ?></option>
                                <option value="performance_appraisal"><?= lang('Bonus.xin_source_performance_appraisal'); ?></option>
                                <option value="kpi">KPI (Track Goals)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Mode Absensi (Conditional) -->
                    <div id="attendance_mode_wrapper" class="p-2 px-3 mb-2" style="display:none; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 8px;">
                        <label class="form-label font-weight-bold mb-1 text-primary" style="font-size: 12px;"><i class="feather icon-clock mr-1"></i><?= lang('Bonus.xin_attendance_mode'); ?> <span class="text-danger">*</span></label>
                        <select name="attendance_mode" id="f_attendance_mode" class="form-control form-control-sm" style="border-radius: 6px; font-size: 12.5px;">
                            <option value="present"><?= lang('Bonus.xin_attendance_present'); ?></option>
                            <option value="late_max"><?= lang('Bonus.xin_attendance_late_max'); ?></option>
                            <option value="late_minutes"><?= lang('Bonus.xin_attendance_late_minutes'); ?></option>
                            <option value="full_discipline"><?= lang('Bonus.xin_attendance_full_discipline'); ?></option>
                        </select>
                        <small class="text-muted d-block mt-1" style="font-size: 11px;">Nilai aktual diambil otomatis dari mesin absensi / log presensi harian karyawan.</small>
                        <small id="full_discipline_hint" class="text-muted d-block mt-1" style="font-size: 11px; display:none;"><i class="feather icon-info mr-1"></i>1 hari dihitung "disiplin" kalau: hadir + tidak telat + tidak pulang sebelum jam pulang. Target = jumlah hari disiplin minimal dalam sebulan.</small>
                    </div>

                    <!-- Dynamic helper text Sumber Data -->
                    <div id="source_type_hint" class="small text-muted mb-2 px-1" style="font-size: 11.5px;">
                        <i class="feather icon-help-circle mr-1 text-info"></i><span id="source_hint_text">Diisi manual oleh atasan/admin pada lembar evaluasi bulanan.</span>
                    </div>

                    <div class="mt-2">
                        <label class="form-label font-weight-bold mb-1" style="font-size: 12px; color: #4a5568;"><?= lang('Bonus.xin_description'); ?> <span class="text-muted font-weight-normal">(Opsional)</span></label>
                        <textarea name="description" id="f_description" class="form-control" rows="2" placeholder="Tuliskan petunjuk teknis atau ketentuan pencapaian indikator ini..." style="border-radius: 6px; font-size: 13px;"></textarea>
                    </div>
                </div>

                <!-- SECTION 3: Target, Satuan & Bobot Poin -->
                <div class="p-3 mb-1" style="background: #fcfdfe; border: 1px solid #e9ecef; border-radius: 10px;">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge badge-light-primary mr-2 font-weight-bold" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">3</span>
                        <h6 class="font-weight-bold mb-0 text-dark" style="font-size: 13px;">Target & Bobot Poin</h6>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="form-label font-weight-bold mb-1" style="font-size: 12px; color: #4a5568;"><?= lang('Bonus.xin_target_value'); ?> <span class="text-danger">*</span></label>
                            <input type="number" step="any" min="0" name="target_value" id="f_target_value" class="form-control" required placeholder="Contoh: 20" style="border-radius: 6px; font-size: 13px;">
                            <small class="text-muted" style="font-size: 11px;">Target minimum bulanan</small>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label font-weight-bold mb-1" style="font-size: 12px; color: #4a5568;"><?= lang('Bonus.xin_unit'); ?> <span class="text-muted font-weight-normal">(Opsional)</span></label>
                            <input type="text" name="unit" id="f_unit" class="form-control" placeholder="deal, hari, unit, kali" style="border-radius: 6px; font-size: 13px;">
                            <small class="text-muted" style="font-size: 11px;">Satuan kuantitas</small>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label font-weight-bold mb-1" style="font-size: 12px; color: #4a5568;"><?= lang('Bonus.xin_weight'); ?> <span class="text-danger">*</span></label>
                            <input type="number" min="1" step="1" name="weight" id="f_weight" class="form-control" required value="1" style="border-radius: 6px; font-size: 13px;">
                            <small class="text-muted" style="font-size: 11px;">Poin bonus jika tercapai</small>
                        </div>
                    </div>

                    <div class="pt-2 mt-2 border-top">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" name="is_active" id="f_is_active" value="1" checked>
                            <label class="custom-control-label font-weight-bold text-dark" for="f_is_active" style="cursor: pointer; font-size: 13px;">
                                Aktifkan Indikator Ini
                            </label>
                            <small class="text-muted d-block" style="font-size: 11px;">Indikator aktif otomatis disertakan dalam perhitungan evaluasi bonus bulanan karyawan.</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer py-3 px-4" style="background: #f8fafc; border-top: 1px solid #edf2f7;">
                <button type="button" class="btn btn-light font-weight-bold px-3" data-dismiss="modal" style="border-radius: 8px; font-size: 13px;"><?= lang('Main.xin_close'); ?></button>
                <button type="submit" class="btn btn-primary font-weight-bold px-4 shadow-sm" id="indicator_submit_btn" style="border-radius: 8px; font-size: 13px;">
                    <i class="feather icon-check mr-1"></i> <?= lang('Main.xin_save'); ?>
                </button>
            </div>
            <?= form_close(); ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        // Function to reliably synchronize CSRF token across all inputs without getting wiped by form.reset()
        function update_csrf(hash) {
            if (!hash) return;
            $('input[name="csrf_token"]').each(function() {
                this.value = hash;
                this.defaultValue = hash;
            });
        }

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

        // Data designation & staff milik company
        var all_designations = <?= json_encode($designations) ?>;
        var all_staff = <?= json_encode($staff_list ?? []) ?>;

        function get_checked_designations() {
            var ids = [];
            $('#f_designation_checkboxes input:checked').each(function() {
                ids.push($(this).val());
            });
            return ids;
        }

        function populate_designations(department_id, selected_designation_ids) {
            selected_designation_ids = selected_designation_ids || [];
            var $box = $('#f_designation_checkboxes');
            $box.empty();
            var matching = all_designations.filter(function(des) { return String(des.department_id) === String(department_id); });
            if (matching.length === 0) {
                $box.append('<small class="text-muted"><?= lang('Bonus.xin_all_designations'); ?></small>');
                return;
            }
            matching.forEach(function(des) {
                var isChecked = selected_designation_ids.map(String).indexOf(String(des.designation_id)) !== -1;
                $box.append(
                    '<div class="custom-control custom-checkbox mb-1">' +
                        '<input type="checkbox" class="custom-control-input" name="designation_id[]" value="' + des.designation_id + '" id="desig_chk_' + des.designation_id + '"' + (isChecked ? ' checked' : '') + '>' +
                        '<label class="custom-control-label" for="desig_chk_' + des.designation_id + '" style="font-size:12.5px;">' + des.designation_name + '</label>' +
                    '</div>'
                );
            });
        }

        function populate_staff(department_id, selected_designation_ids, selected_staff_id) {
            selected_designation_ids = (selected_designation_ids || []).map(String);
            var $sel = $('#f_staff_id');
            $sel.empty();
            $sel.append($('<option>', { value: '', text: '<?= lang('Bonus.xin_all_staff'); ?>' }));
            all_staff
                .filter(function(st) {
                    var dept_ok = !department_id || String(st.department_id) === String(department_id);
                    var des_ok = selected_designation_ids.length === 0 || selected_designation_ids.indexOf(String(st.designation_id)) !== -1;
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

        function update_dropdowns(department_id, selected_designation_ids, selected_staff_id) {
            populate_designations(department_id, selected_designation_ids);
            populate_staff(department_id, selected_designation_ids, selected_staff_id);
        }

        var source_hints = {
            'manual': 'Diisi manual oleh atasan/admin pada lembar evaluasi bulanan.',
            'attendance': 'Dihitung otomatis dari log absensi harian / presensi kehadiran karyawan.',
            'crm_followup': 'Dihitung otomatis dari jumlah closing deal / follow up lead CRM.',
            'task': 'Dihitung otomatis dari jumlah task / tugas todolist yang diselesaikan tepat waktu.',
            'kurir_delivery': 'Dihitung otomatis dari riwayat checklist pengiriman laptop sewa oleh kurir.',
            'creative_ideas': 'Dihitung otomatis dari jumlah Ide Kreatif yang disetujui.',
            'todo_list': 'Dihitung otomatis dari checklist To-Do list.',
            'performance_appraisal': 'Dihitung otomatis dari hasil evaluasi rating Performance Appraisal.',
            'kpi': 'Dihitung otomatis berdasarkan rata-rata % pencapaian (Actual / Target) dari seluruh KPI staff bulan ini.'
        };

        function toggle_attendance_mode() {
            var stype = $('#f_source_type').val();
            if (stype == 'attendance') {
                $('#attendance_mode_wrapper').slideDown(150);
            } else {
                $('#attendance_mode_wrapper').slideUp(150);
            }
            $('#source_hint_text').text(source_hints[stype] || 'Sumber data untuk pengukuran indikator');
        }

        function toggle_full_discipline_hint() {
            if ($('#f_attendance_mode').val() == 'full_discipline') {
                $('#full_discipline_hint').show();
            } else {
                $('#full_discipline_hint').hide();
            }
        }
        $('#f_attendance_mode').on('change', toggle_full_discipline_hint);
        $('#f_source_type').on('change', toggle_attendance_mode);

        $('#f_department_id').on('change', function() {
            update_dropdowns($(this).val(), null, null);
        });
        $(document).on('change', '#f_designation_checkboxes input[type=checkbox]', function() {
            populate_staff($('#f_department_id').val(), get_checked_designations(), null);
        });
        update_dropdowns($('#f_department_id').val(), null, null);

        // Reset helper that protects the active CSRF token
        function reset_indicator_modal() {
            var curCsrf = $('input[name="csrf_token"]').val();
            $('#indicator_form')[0].reset();
            update_csrf(curCsrf);

            $('#f_indicator_id').val('');
            $('#indicator-modal-title').html('<?= lang('Bonus.xin_add_indicator'); ?>');
            $('#indicator_submit_btn').prop('disabled', false).html('<i class="feather icon-check mr-1"></i> <?= lang('Main.xin_save'); ?>');
            $('#f_is_active').prop('checked', true);
            $('#f_source_type').val('manual');
            toggle_attendance_mode();
            update_dropdowns($('#f_department_id').val(), null, null);
        }

        $('#add-indicator-btn').click(function() {
            reset_indicator_modal();
        });

        // Edit button handler
        $(document).on('click', '.edit-indicator', function() {
            var d = $(this).data();
            var curCsrf = $('input[name="csrf_token"]').val();
            $('#indicator_form')[0].reset();
            update_csrf(curCsrf);

            $('#f_indicator_id').val(d.id);
            $('#f_department_id').val(d.department_id);
            var desig_ids_arr = Array.isArray(d.designation_id) ? d.designation_id : (d.designation_id ? [d.designation_id] : []);
            update_dropdowns(d.department_id, desig_ids_arr, d.staff_id);
            $('#f_indicator_name').val(d.indicator_name);
            $('#f_description').val(d.description);
            $('#f_source_type').val(d.source_type);
            if (d.attendance_mode) {
                $('#f_attendance_mode').val(d.attendance_mode);
            }
            toggle_attendance_mode();
            toggle_full_discipline_hint();
            $('#f_target_value').val(d.target_value);
            $('#f_unit').val(d.unit);
            $('#f_weight').val(d.weight);
            $('#f_is_active').prop('checked', d.is_active == 1 || d.is_active == "1");

            var escName = $('<div>').text(d.indicator_name).html();
            $('#indicator-modal-title').html('<?= lang('Bonus.xin_edit_indicator'); ?>: <span class="font-weight-normal text-primary">' + escName + '</span>');
            $('#indicator_submit_btn').prop('disabled', false).html('<i class="feather icon-check mr-1"></i> <?= lang('Main.xin_save'); ?>');
            $('#indicator-modal').modal('show');
        });

        // Submit form handler
        $("#indicator_form").submit(function(e) {
            e.preventDefault();
            var form = $(this);
            var submitBtn = $('#indicator_submit_btn');

            submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span> Menyimpan...');

            $.ajax({
                type: "POST",
                url: e.target.action,
                data: form.serialize(),
                dataType: "json",
                success: function(JSON) {
                    submitBtn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> <?= lang('Main.xin_save'); ?>');

                    if (JSON.csrf_hash) {
                        update_csrf(JSON.csrf_hash);
                    }

                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                    } else {
                        toastr.success(JSON.result);
                        $('#indicator-modal').modal('hide');
                        xin_table.api().ajax.reload(null, false);
                        reset_indicator_modal();
                    }
                },
                error: function(xhr) {
                    submitBtn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> <?= lang('Main.xin_save'); ?>');
                    toastr.error('Gagal menyimpan indikator (status ' + xhr.status + '). Silakan coba lagi.');
                }
            });
        });

        // Ensure backdrop cleanup on modal hide
        $('#indicator-modal').on('hidden.bs.modal', function() {
            $('body').removeClass('modal-open').css('padding-right', '');
            $('.modal-backdrop').remove();
            $('#indicator_submit_btn').prop('disabled', false).html('<i class="feather icon-check mr-1"></i> <?= lang('Main.xin_save'); ?>');
        });

        // Delete indicator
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
                dataType: "json",
                success: function(JSON) {
                    if (JSON.csrf_hash) update_csrf(JSON.csrf_hash);
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                    } else {
                        $('.delete-modal').modal('toggle');
                        xin_table.api().ajax.reload(function() {
                            toastr.success(JSON.result);
                        }, false);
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
            }, "json");
        }
        $('#rate_department_id, #rate_year').on('change', load_point_rate);
        load_point_rate();

        $('#save_rate_btn').click(function() {
            var btn = $(this);
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Menyimpan...');
            $.ajax({
                type: 'POST',
                url: "<?= site_url('erp/bonus/save_point_rate'); ?>",
                data: {
                    department_id: $('#rate_department_id').val(),
                    bonus_year: $('#rate_year').val(),
                    point_rate: $('#rate_point_rate').val(),
                    csrf_token: $('input[name="csrf_token"]').val()
                },
                dataType: "json",
                success: function(JSON) {
                    btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i> <?= lang('Main.xin_save'); ?> Rate Poin');
                    if (JSON.csrf_hash) update_csrf(JSON.csrf_hash);
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                    } else {
                        toastr.success(JSON.result);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i> <?= lang('Main.xin_save'); ?> Rate Poin');
                    toastr.error('Gagal menyimpan rate (status ' + xhr.status + ').');
                }
            });
        });
    });
</script>
