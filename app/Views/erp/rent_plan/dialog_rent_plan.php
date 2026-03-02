<?php

use App\Models\DataPenyewaPerusahaanModel;

$session = \Config\Services::session();
$request = \Config\Services::request();
$field_id = udecode($field_id);

$DataPenyewaPerusahaanModel = new DataPenyewaPerusahaanModel();
$result = $DataPenyewaPerusahaanModel->where('id', $field_id)->first();
?>

<div class="modal-header">
    <h5 class="modal-title"><?= lang('Inventory.xin_edit_rent_plan'); ?></h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true">×</span>
    </button>
</div>
<?php $attributes = array('name' => 'edit_rent_plan', 'id' => 'edit_rent_plan', 'autocomplete' => 'off', 'class' => 'm-b-1'); ?>
<?php $hidden = array('token' => uencode($field_id)); ?>
<?= form_open('erp/rentplan/edit_rent_plan', $attributes, $hidden); ?>
<div class="modal-body">
    <div class="row">
        <!-- Nama & NIK -->
        <div class="col-md-6">
            <div class="form-group">
                <label for="nama_instansi"><?= lang('Inventory.xin_nama_instansi'); ?> <span class="text-danger">*</span></label>
                <input class="form-control" name="nama_instansi" type="text" value="<?= $result['nama_instansi']; ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label for="NIK"><?= lang('Inventory.xin_nik'); ?> <span class="text-danger">*</span></label>
                <input class="form-control" name="NIK" type="text" value="<?= $result['NIK']; ?>">
            </div>
        </div>

        <!-- Lokasi (Simplified - splitting or just showing the whole thing) -->
        <div class="col-md-3">
            <div class="form-group">
                <label for="provinsi"><?= lang('Inventory.xin_provinsi'); ?></label>
                <input class="form-control" name="provinsi" type="text" value="">
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label for="kabupaten"><?= lang('Inventory.xin_kabupaten'); ?></label>
                <input class="form-control" name="kabupaten" type="text" value="">
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label for="kecamatan"><?= lang('Inventory.xin_kecamatan'); ?></label>
                <input class="form-control" name="kecamatan" type="text" value="">
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label for="desa"><?= lang('Inventory.xin_desa'); ?></label>
                <input class="form-control" name="desa" type="text" value="">
            </div>
        </div>

        <!-- Tau Dari & HP -->
        <div class="col-md-6">
            <div class="form-group">
                <label for="tau_dari"><?= lang('Inventory.xin_tau_dari'); ?></label>
                <select class="form-control" name="tau_dari">
                    <option value="Google" <?= $result['tau_dari'] == 'Google' ? 'selected' : ''; ?>>Google</option>
                    <option value="Teman" <?= $result['tau_dari'] == 'Teman' ? 'selected' : ''; ?>>Teman</option>
                    <option value="FB Marketplace" <?= $result['tau_dari'] == 'FB Marketplace' ? 'selected' : ''; ?>>FB Marketplace</option>
                    <option value="FB Group" <?= $result['tau_dari'] == 'FB Group' ? 'selected' : ''; ?>>FB Group</option>
                    <option value="Maps" <?= $result['tau_dari'] == 'Maps' ? 'selected' : ''; ?>>Maps</option>
                    <option value="Lain-Lain" <?= $result['tau_dari'] == 'Lain-Lain' ? 'selected' : ''; ?>>Lain-Lain</option>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label for="no_telpon"><?= lang('Inventory.xin_no_telpon'); ?> <span class="text-danger">*</span></label>
                <input class="form-control" name="no_telpon" type="text" value="<?= $result['no_telpon']; ?>">
            </div>
        </div>

        <!-- Keperluan & Pengiriman -->
        <div class="col-md-6">
            <div class="form-group">
                <label for="keperluan"><?= lang('Inventory.xin_keperluan'); ?></label>
                <input class="form-control" name="keperluan" type="text" value="<?= $result['keperluan']; ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label for="pengiriman"><?= lang('Inventory.xin_pengiriman'); ?></label>
                <select class="form-control" name="pengiriman">
                    <option value="1">Antar ke tempat saya</option>
                    <option value="2">Antar ke & jemput di tempat saya</option>
                    <option value="3">Ambil sendiri</option>
                </select>
            </div>
        </div>

        <!-- Tanggal Sewa & Lama Sewa -->
        <div class="col-md-6">
            <div class="form-group">
                <label for="tanggal_sewa"><?= lang('Inventory.xin_tanggal_sewa'); ?> <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input class="form-control date" name="tanggal_sewa" type="text" value="<?= $result['tanggal_sewa']; ?>">
                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label for="lama_sewa"><?= lang('Inventory.xin_lama_sewa'); ?> <span class="text-danger">*</span></label>
                <input class="form-control" name="lama_sewa" type="number" value="<?= $result['lama_sewa']; ?>">
            </div>
        </div>

        <!-- Alamat Lengkap -->
        <div class="col-md-12">
            <div class="form-group">
                <label for="alamat_instansi"><?= lang('Inventory.xin_alamat_detail'); ?></label>
                <textarea class="form-control" name="alamat_instansi" rows="3"><?= $result['alamat_instansi']; ?></textarea>
            </div>
        </div>

        <!-- Jaminan (Multiple) -->
        <?php $jaminan_arr = explode(',', $result['jaminan']); ?>
        <div class="col-md-12">
            <div class="form-group">
                <label for="jaminan"><?= lang('Inventory.xin_jaminan'); ?> (Pilih 3)</label>
                <select class="form-control" name="jaminan[]" id="edit_jaminan_select" multiple="multiple" data-plugin="select_hrm" data-placeholder="Pilih minimal 3 jaminan">
                    <option value="KTP" <?= in_array('KTP', $jaminan_arr) ? 'selected' : ''; ?>>KTP</option>
                    <option value="Akte Lahir" <?= in_array('Akte Lahir', $jaminan_arr) ? 'selected' : ''; ?>>Akte Lahir</option>
                    <option value="Buku Nikah" <?= in_array('Buku Nikah', $jaminan_arr) ? 'selected' : ''; ?>>Buku Nikah</option>
                    <option value="Ijazah" <?= in_array('Ijazah', $jaminan_arr) ? 'selected' : ''; ?>>Ijazah</option>
                    <option value="BPKB" <?= in_array('BPKB', $jaminan_arr) ? 'selected' : ''; ?>>BPKB</option>
                    <option value="STNK" <?= in_array('STNK', $jaminan_arr) ? 'selected' : ''; ?>>STNK</option>
                </select>
            </div>
            <div id="edit_jaminan_files_container" class="row mt-2"></div>
        </div>

        <!-- Laptop Code & Status -->
        <div class="col-md-3">
            <div class="form-group">
                <label for="kode_laptop"><?= lang('Inventory.xin_kode_laptop'); ?></label>
                <input class="form-control" name="kode_laptop" type="text" value="<?= $result['kode_laptop']; ?>">
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label for="jumlah_unit"><?= lang('Inventory.xin_jumlah_unit'); ?></label>
                <input class="form-control" name="jumlah_unit" type="number" value="<?= $result['jumlah_unit']; ?>">
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label for="metode_pembayaran"><?= lang('Inventory.xin_metode_pembayaran'); ?></label>
                <select class="form-control" name="metode_pembayaran">
                    <option value="Cash" <?= $result['metode_pembayaran'] == 'Cash' ? 'selected' : ''; ?>>Cash</option>
                    <option value="Transfer/QRIS" <?= $result['metode_pembayaran'] == 'Transfer/QRIS' ? 'selected' : ''; ?>>Transfer/QRIS</option>
                </select>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label for="status"><?= lang('Inventory.xin_status'); ?></label>
                <select class="form-control" name="status">
                    <option value="pending" <?= $result['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="aktif" <?= $result['status'] == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="selesai" <?= $result['status'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                </select>
            </div>
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
    <button type="submit" class="btn btn-primary"><?= lang('Main.xin_update'); ?></button>
</div>
<?= form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        $('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
        $('[data-plugin="select_hrm"]').select2({
            width: '100%'
        });
        $('.date').bootstrapMaterialDatePicker({
            weekStart: 0,
            time: false,
            clearButton: false,
            format: 'YYYY-MM-DD'
        });

        // Handle dynamic jaminan file upload inputs
        $('#edit_jaminan_select').on('change', function() {
            let selected = $(this).val() || [];
            let container = $('#edit_jaminan_files_container');

            // Remove unselected
            container.find('.jaminan-file-group').each(function() {
                let val = $(this).data('val');
                if (selected.indexOf(val) === -1) {
                    $(this).remove();
                }
            });

            // Add new
            selected.forEach(function(val) {
                if (container.find('.jaminan-file-group[data-val="' + val + '"]').length === 0) {
                    let safeVal = val.replace(/\s+/g, '_').toLowerCase();
                    let html = '<div class="col-md-4 jaminan-file-group" data-val="' + val + '">' +
                        '<div class="form-group">' +
                        '<label>Upload ' + val + ' <small class="text-muted">(Abaikan jika sudah diupload)</small></label>' +
                        '<div class="custom-file">' +
                        '<input type="file" class="custom-file-input jaminan-file-input" name="file_jaminan_' + safeVal + '" id="edit_file_jaminan_' + safeVal + '" accept="image/*,.pdf">' +
                        '<label class="custom-file-label" for="edit_file_jaminan_' + safeVal + '">Pilih file...</label>' +
                        '</div>' +
                        '</div>' +
                        '</div>';
                    container.append(html);
                }
            });
        });

        // Trigger on load for pre-selected guarantees
        $('#edit_jaminan_select').trigger('change');

        // Update custom file label when a file is selected
        $(document).on('change', '.jaminan-file-input', function(e) {
            var fileName = e.target.files[0] ? e.target.files[0].name : 'Pilih file...';
            $(this).next('.custom-file-label').html(fileName);
        });

        $("#edit_rent_plan").submit(function(e) {
            e.preventDefault();
            var obj = $(this),
                action = obj.attr('name');

            var fd = new FormData(this);
            fd.append("is_ajax", 1);
            fd.append("type", "edit_record");
            fd.append("form", action);

            $.ajax({
                type: "POST",
                url: e.target.action,
                data: fd,
                contentType: false,
                processData: false,
                cache: false,
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                        $('input[name="csrf_token"]').val(JSON.csrf_hash);
                        Ladda.stopAll();
                    } else {
                        $('.edit-modal-data').modal('toggle');
                        var xin_table = $('#xin_table').dataTable();
                        xin_table.api().ajax.reload(function() {
                            toastr.success(JSON.result);
                        }, true);
                        $('input[name="csrf_token"]').val(JSON.csrf_hash);
                        Ladda.stopAll();
                    }
                }
            });
        });
    });
</script>