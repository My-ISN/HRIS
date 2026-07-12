<div class="row m-b-1">
    <div class="col-md-12">
        <div id="add_form" class="collapse add-form <?php echo (isset($field_id)) ? 'show' : ''; ?> mb-2">
            <?php if (in_array('mobile_app2', staff_role_resource())) { ?>
                <div class="card">
                <div class="card-header">
                    <h5><i class="feather icon-plus mr-1"></i> Unggah Versi Baru</h5>
                    <div class="card-header-right">
                        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">Tutup Form</a>
                    </div>
                </div>
                <div class="card-body">
                    <?php $attributes = array('name' => 'add_version', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
                    <?php $hidden = array('user_id' => 0); ?>
                    <?php echo form_open_multipart('erp/app-version/add_version', $attributes, $hidden); ?>

                    <input type="hidden" name="type" value="add_record">
                    <div class="form-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="version">Versi Aplikasi <span class="text-danger">*</span></label>
                                    <input class="form-control" placeholder="Contoh: 1.0.2" name="version" type="text" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="app_file">File APK</label>
                                    <input class="form-control" name="app_file" type="file" accept=".apk">
                                    <small class="text-muted">Gunakan jika < 50MB</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="manual_link">Link APK (Alternatif)</label>
                                    <input class="form-control" placeholder="https://.../app.apk" name="manual_link" type="text">
                                    <small class="text-muted">Gunakan jika upload gagal</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="app_size">Ukuran File (Opsional)</label>
                                    <input class="form-control" placeholder="Contoh: 15.5 MB" name="app_size" type="text">
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="notes">Catatan Rilis / Change Log <span class="text-danger">*</span></label>
                                    <textarea class="form-control" name="notes" rows="3" placeholder="Apa saja yang baru di versi ini?" required></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="force_update" name="force_update">
                                        <label class="custom-control-label" for="force_update">Wajib Update (Force Update)</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions box-footer">
                        <button type="submit" class="btn btn-primary save">
                            <i class="fa fa-check-square-o"></i> Simpan & Unggah
                        </button>
                    </div>
                    <?php echo form_close(); ?>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5>Daftar Versi Aplikasi</h5>
                <div class="card-header-right">
                    <?php if (in_array('mobile_app2', staff_role_resource())) { ?>
                        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">Unggah APK</a>
                    <?php } ?>
                </div>
            </div>
            <div class="card-body">
                <div class="box-datatable table-responsive">
                    <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                        <thead>
                            <tr>
                                <th>Versi</th>
                                <th>Ukuran</th>
                                <th>Wajib Update</th>
                                <th>Tanggal Rilis</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($get_data as $r): ?>
                                <tr>
                                    <td><strong><?= $r['version'] ?></strong></td>
                                    <td><?= $r['app_size'] ?></td>
                                    <td>
                                        <?php if ($r['force_update']): ?>
                                            <span class="badge badge-light-danger">YA</span>
                                        <?php else: ?>
                                            <span class="badge badge-light-success">TIDAK</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d M Y, H:i', strtotime($r['created_at'])) ?></td>
                                    <td>
                                        <a href="<?= site_url('erp/app-version/download/' . uencode($r['id'])) ?>" class="btn btn-sm btn-light-primary" title="Download">
                                            <i class="feather icon-download"></i>
                                        </a>
                                        <?php if (in_array('mobile_app3', staff_role_resource())) { ?>
                                            <button type="button" class="btn btn-sm btn-light-danger delete" data-toggle="modal" data-target=".delete-modal" data-record-id="<?= uencode($r['id']) ?>">
                                                <i class="feather icon-trash-2"></i>
                                            </button>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $("#xin-form").submit(function(e) {
            e.preventDefault();
            var obj = $(this),
                action = obj.attr('name');

            // Client-side file size check (optional but helpful)
            var fileInput = obj.find('input[name="app_file"]')[0];
            if (fileInput.files.length > 0) {
                var fileSize = fileInput.files[0].size / 1024 / 1024; // in MB
                if (fileSize > 100) { // Example 100MB limit
                    toastr.error("Ukuran file terlalu besar (" + fileSize.toFixed(2) + " MB). Pastikan server Anda diizinkan menerima file besar.");
                    return false;
                }
            }

            $('.save').prop('disabled', true);
            $.ajax({
                type: "POST",
                url: e.target.action,
                data: new FormData(this),
                contentType: false,
                cache: false,
                processData: false,
                xhr: function() {
                    var xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener("progress", function(evt) {
                        if (evt.lengthComputable) {
                            var percentComplete = evt.loaded / evt.total;
                            percentComplete = parseInt(percentComplete * 100);
                            if (percentComplete < 100) {
                                $('.save').html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengunggah... ' + percentComplete + '%');
                            } else {
                                $('.save').html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses file...');
                            }
                        }
                    }, false);
                    return xhr;
                },
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                        $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                        $('.save').prop('disabled', false).html('<i class="fa fa-check-square-o"></i> Simpan & Unggah');
                    } else {
                        toastr.success(JSON.result);
                        $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                        setTimeout(function() {
                            window.location.reload();
                        }, 2000);
                    }
                },
                error: function(xhr) {
                    toastr.error("Gagal mengunggah. Pastikan ukuran file tidak melebihi batas server (php.ini: upload_max_filesize).");
                    $('.save').prop('disabled', false).html('<i class="fa fa-check-square-o"></i> Simpan & Unggah');
                }
            });
        });

        // Delete record
        $(document).on("click", ".delete", function() {
            var record_id = $(this).data('record-id');
            $(".delete-modal").modal('show');
            $('.delete_record').click(function() {
                $.ajax({
                    type: "POST",
                    url: '<?= site_url("erp/app-version/delete_version") ?>',

                    data: "_method=DELETE&_token=" + record_id + "&csrf_hash=" + $('input[name="csrf_hash"]').val(),
                    success: function(JSON) {
                        if (JSON.error != '') {
                            toastr.error(JSON.error);
                            $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                        } else {
                            toastr.success(JSON.result);
                            $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                            setTimeout(function() {
                                window.location.reload();
                            }, 1000);
                        }
                    }
                });
            });
        });

        // Auto-calculate file size when file is selected
        $('input[name="app_file"]').on('change', function() {
            var file = this.files[0];
            if (file) {
                var fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
                $('input[name="app_size"]').val(fileSizeMB + ' MB');
            }
        });
    });
</script>