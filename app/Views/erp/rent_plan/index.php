<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
        <li class="nav-item active">
            <a href="<?= site_url('erp/rent-plan'); ?>" class="mb-3 nav-link">
                <span class="sw-done-icon feather icon-check-circle"></span>
                <span class="sw-icon feather icon-calendar"></span>
                <?= lang('Inventory.xin_rent_plan'); ?>
                <div class="text-muted small"><?= lang('Main.xin_set_up'); ?> <?= lang('Inventory.xin_rent_plan'); ?></div>
            </a>
        </li>
    </ul>
</div>
<hr class="border-light m-0 mb-3">

<div id="add_form" class="collapse add-form" data-parent="#accordion">
    <div class="card">
        <div id="accordion">
            <div class="card-header">
                <h5><?= lang('Inventory.xin_add_rent_plan'); ?></h5>
                <div class="card-header-right">
                    <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">
                        <i data-feather="minus"></i> <?= lang('Main.xin_hide'); ?>
                    </a>
                </div>
            </div>
            <?= form_open('erp/rentplan/add_rent_plan', array('name' => 'add_rent_plan', 'id' => 'xin-form', 'autocomplete' => 'off')); ?>
            <div class="card-body">
                <div class="row">
                    <!-- Nama & NIK -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="nama_instansi"><?= lang('Inventory.xin_nama_instansi'); ?> <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="<?= lang('Inventory.xin_nama_instansi'); ?>" name="nama_instansi" type="text">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="NIK"><?= lang('Inventory.xin_nik'); ?> <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="<?= lang('Inventory.xin_nik'); ?>" name="NIK" type="text">
                        </div>
                    </div>

                    <!-- Lokasi (Cascading Dropdowns) -->
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="provinsi"><?= lang('Inventory.xin_provinsi'); ?></label>
                            <select class="form-control lokasi-provinsi" name="provinsi" id="add_provinsi" data-target="add">
                                <option value=""><?= lang('Inventory.xin_select_province'); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="kabupaten"><?= lang('Inventory.xin_kabupaten'); ?></label>
                            <select class="form-control lokasi-kabupaten" name="kabupaten" id="add_kabupaten" data-target="add" disabled>
                                <option value=""><?= lang('Inventory.xin_select_regency'); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="kecamatan"><?= lang('Inventory.xin_kecamatan'); ?></label>
                            <select class="form-control lokasi-kecamatan" name="kecamatan" id="add_kecamatan" data-target="add" disabled>
                                <option value=""><?= lang('Inventory.xin_select_district'); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="desa"><?= lang('Inventory.xin_desa'); ?></label>
                            <select class="form-control lokasi-desa" name="desa" id="add_desa" data-target="add" disabled>
                                <option value=""><?= lang('Inventory.xin_select_village'); ?></option>
                            </select>
                        </div>
                    </div>

                    <!-- Tau Dari & HP -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="tau_dari"><?= lang('Inventory.xin_tau_dari'); ?></label>
                            <select class="form-control" name="tau_dari">
                                <option value="Google">Google</option>
                                <option value="Teman">Teman</option>
                                <option value="FB Marketplace">FB Marketplace</option>
                                <option value="FB Group">FB Group</option>
                                <option value="Maps">Maps</option>
                                <option value="Lain-Lain">Lain-Lain</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="no_telpon"><?= lang('Inventory.xin_no_telpon'); ?> <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="<?= lang('Inventory.xin_no_telpon'); ?>" name="no_telpon" type="text">
                        </div>
                    </div>

                    <!-- Keperluan & Pengiriman -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="keperluan"><?= lang('Inventory.xin_keperluan'); ?></label>
                            <input class="form-control" placeholder="<?= lang('Inventory.xin_keperluan'); ?>" name="keperluan" type="text">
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
                                <input class="form-control date" placeholder="<?= lang('Inventory.xin_tanggal_sewa'); ?>" name="tanggal_sewa" type="text">
                                <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="lama_sewa"><?= lang('Inventory.xin_lama_sewa'); ?> <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="<?= lang('Inventory.xin_lama_sewa'); ?>" name="lama_sewa" type="number">
                        </div>
                    </div>

                    <!-- Alamat Lengkap -->
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="alamat_instansi"><?= lang('Inventory.xin_alamat_detail'); ?></label>
                            <textarea class="form-control" name="alamat_instansi" rows="3" placeholder="<?= lang('Inventory.xin_alamat_detail'); ?>"></textarea>
                        </div>
                    </div>

                    <!-- Jaminan (Multiple) -->
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="jaminan"><?= lang('Inventory.xin_jaminan'); ?> <?= lang('Inventory.xin_select_jaminan_3'); ?></label>
                            <select class="form-control" id="jaminan_select" name="jaminan[]" multiple="multiple" data-plugin="select_hrm" data-placeholder="<?= lang('Inventory.xin_select_jaminan_placeholder'); ?>" data-maximum-selection-length="3">
                                <option value="KTP">KTP</option>
                                <option value="Akte Lahir">Akte Lahir</option>
                                <option value="Buku Nikah">Buku Nikah</option>
                                <option value="Ijazah">Ijazah</option>
                                <option value="BPKB">BPKB</option>
                                <option value="STNK">STNK</option>
                            </select>
                        </div>
                        <div id="jaminan_files_container" class="row mt-2"></div>
                    </div>

                    <!-- Laptop Code & Status -->
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="kode_laptop"><?= lang('Inventory.xin_kode_laptop'); ?></label>
                            <select class="form-control" name="kode_laptop" data-plugin="select_hrm" data-placeholder="<?= lang('Inventory.xin_kode_laptop'); ?>">
                                <option value=""></option>
                                <?php foreach ($all_laptops as $laptop): ?>
                                    <option value="<?= $laptop['kode_laptop'] ?>">
                                        <?= $laptop['kode_laptop'] ?> - <?= $laptop['nama_laptop'] ?> (<?= $laptop['ram'] ?> / <?= $laptop['hardisk'] ?> / <?= $laptop['procesor'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="jumlah_unit"><?= lang('Inventory.xin_jumlah_unit'); ?></label>
                            <input class="form-control" placeholder="<?= lang('Inventory.xin_jumlah_unit'); ?>" name="jumlah_unit" type="number" value="1">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="metode_pembayaran"><?= lang('Inventory.xin_metode_pembayaran'); ?></label>
                            <select class="form-control" name="metode_pembayaran">
                                <option value="Cash">Cash</option>
                                <option value="Transfer/QRIS">Transfer/QRIS</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="status"><?= lang('Inventory.xin_status'); ?></label>
                            <select class="form-control" name="status">
                                <option value="pending">Pending</option>
                                <option value="aktif">Aktif</option>
                                <option value="selesai">Selesai</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right">
                <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="false"><?= lang('Main.xin_reset'); ?></button>
                &nbsp;
                <button type="submit" class="btn btn-primary"><?= lang('Main.xin_save'); ?></button>
            </div>
            <?= form_close(); ?>
        </div>
    </div>
</div>
<script type="text/javascript" src="<?= base_url('module_scripts/rent_plan.js') ?>"></script>
<script type="text/javascript">
    $(document).ready(function() {

        // Initialize Select2 with max 3 for Jaminan
        $('#jaminan_select').select2({
            maximumSelectionLength: 3,
            placeholder: "<?= lang('Inventory.xin_select_jaminan_placeholder'); ?>"
        });

        // Handle dynamic jaminan file upload inputs
        $('#jaminan_select').on('change', function() {
            let selected = $(this).val() || [];
            let container = $('#jaminan_files_container');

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
                        '<label>Upload ' + val + ' <span class="text-danger">*</span></label>' +
                        '<div class="custom-file">' +
                        '<input type="file" class="custom-file-input jaminan-file-input" name="file_jaminan_' + safeVal + '" id="file_jaminan_' + safeVal + '" accept="image/*,.pdf">' +
                        '<label class="custom-file-label" for="file_jaminan_' + safeVal + '">Pilih file...</label>' +
                        '</div>' +
                        '</div>' +
                        '</div>';
                    container.append(html);
                }
            });
        });

        // Update custom file label when a file is selected
        $(document).on('change', '.jaminan-file-input', function(e) {
            var fileName = e.target.files[0] ? e.target.files[0].name : 'Pilih file...';
            $(this).next('.custom-file-label').html(fileName);
        });
    });
</script>

<div class="card user-profile-list">
    <div class="card-header">
        <h5><?= lang('Main.xin_list_all'); ?> <?= lang('Inventory.xin_rent_plan'); ?></h5>
        <div class="card-header-right">
            <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0">
                <i data-feather="plus"></i> <?= lang('Main.xin_add_new'); ?>
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="box-datatable table-responsive">
            <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                    <tr>
                        <th><?= lang('Inventory.xin_id_customer'); ?></th>
                        <th><?= lang('Inventory.xin_nama_instansi'); ?></th>
                        <th><?= lang('Inventory.xin_nama_penanggung_jawab'); ?></th>
                        <th><?= lang('Inventory.xin_no_telpon'); ?></th>
                        <th><?= lang('Inventory.xin_jumlah_unit'); ?></th>
                        <th><?= lang('Inventory.xin_kode_laptop'); ?></th>
                        <th><?= lang('Inventory.xin_tanggal_sewa'); ?></th>
                        <th><?= lang('Inventory.xin_tanggal_selesai'); ?></th>
                        <th><?= lang('Inventory.xin_status'); ?></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>