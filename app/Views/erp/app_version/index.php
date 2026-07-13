<div class="row">
  
  <!-- Left Side: Upload Form Card (4 Cols) -->
  <div class="col-xl-4 col-md-5 mb-4">
    <?php if (in_array('mobile_app2', staff_role_resource())) { ?>
      <div class="card">
        <div class="card-header bg-white py-3 border-bottom-0">
          <h5 class="mb-0 font-weight-bold">
            <i class="feather icon-plus mr-2 text-primary"></i>
            Unggah Versi Baru
          </h5>
        </div>
        <div class="card-body pt-1">
          <?php $attributes = array('name' => 'add_version', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
          <?php $hidden = array('user_id' => 0); ?>
          <?php echo form_open_multipart('erp/app-version/add_version', $attributes, $hidden); ?>
          <input type="hidden" name="type" value="add_record">

          <div class="form-group">
            <label class="font-weight-bold" for="version">Versi Aplikasi <span class="text-danger">*</span></label>
            <input class="form-control" placeholder="Contoh: 1.0.2" name="version" type="text" required>
          </div>

          <div class="form-group">
            <label class="font-weight-bold" for="app_file">File APK</label>
            <input class="form-control-file" name="app_file" type="file" accept=".apk">
            <small class="text-muted d-block mt-1">Gunakan jika ukuran file &lt; 50MB</small>
          </div>

          <div class="form-group">
            <label class="font-weight-bold" for="manual_link">Link APK (Alternatif)</label>
            <input class="form-control" placeholder="https://.../app.apk" name="manual_link" type="text">
            <small class="text-muted d-block mt-1">Gunakan jika upload langsung gagal</small>
            
            <!-- Local upload link helper template -->
            <div class="mt-2 p-2 bg-light rounded border" style="font-size: 11px;">
              <div class="font-weight-bold text-muted mb-1">Format Link Manual:</div>
              <div class="d-flex align-items-center justify-content-between">
                <code class="text-break text-primary" id="local-template" style="font-size: 10.5px;"><?= base_url('uploads/apk/file.apk') ?></code>
                <button type="button" class="btn btn-xs btn-outline-primary ml-2 px-2 py-1" id="copy-template-btn" style="font-size: 10px; border-radius: 4px; white-space: nowrap;">
                  <i class="feather icon-copy"></i> Copy
                </button>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label class="font-weight-bold" for="app_size">Ukuran File (Otomatis)</label>
            <input class="form-control" placeholder="Contoh: 15.5 MB" name="app_size" type="text">
          </div>

          <div class="form-group">
            <label class="font-weight-bold" for="notes">Catatan Rilis / Change Log <span class="text-danger">*</span></label>
            <textarea class="form-control" name="notes" rows="4" placeholder="Apa saja yang baru di versi ini?" required></textarea>
          </div>

          <div class="form-group">
            <label class="font-weight-bold" for="scheduled_at">Jadwal Rilis (Opsional)</label>
            <input class="form-control" name="scheduled_at" type="datetime-local">
            <small class="text-muted d-block mt-1">Kosongkan jika ingin langsung dirilis sekarang.</small>
          </div>

          <div class="form-group mb-4">
            <div class="custom-control custom-switch">
              <input type="checkbox" class="custom-control-input" id="force_update" name="force_update">
              <label class="custom-control-label font-weight-bold" for="force_update" style="cursor: pointer;">Wajib Update (Force Update)</label>
            </div>
          </div>

          <!-- Progress Bar (Hidden by default) -->
          <div class="progress mb-3" id="upload-progress-container" style="display: none; height: 18px; border-radius: 9px; box-shadow: inset 0 1px 2px rgba(0,0,0,0.075);">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="upload-progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
          </div>

          <button type="submit" class="btn btn-primary btn-block save" style="border-radius: 8px; font-weight: 600;">
            <i class="feather icon-upload-cloud mr-1"></i> Simpan & Unggah APK
          </button>
          <?php echo form_close(); ?>
        </div>
      </div>
    <?php } else { ?>
      <div class="card">
        <div class="card-body">
          <div class="alert alert-warning mb-0">
            <i class="feather icon-alert-triangle mr-2"></i>
            Anda tidak memiliki izin untuk mengunggah versi aplikasi baru.
          </div>
        </div>
      </div>
    <?php } ?>
  </div>

  <!-- Right Side: Versions List Card (8 Cols) -->
  <div class="col-xl-8 col-md-7 mb-4">
    <div class="card">
      <div class="card-header bg-white py-3 border-bottom-0">
        <h5 class="mb-0 font-weight-bold">
          <i class="feather icon-list mr-2 text-primary"></i>
          Daftar Versi Aplikasi
        </h5>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle" id="xin_table" style="width:100%;">
            <thead class="thead-light">
              <tr>
                <th>Versi</th>
                <th>Ukuran</th>
                <th>Wajib Update</th>
                <th>Tanggal Rilis</th>
                <th class="text-center" style="width:100px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($get_data as $r): ?>
                <tr>
                  <td>
                    <strong style="font-size: 15px; color: #6366f1;">v<?= esc($r['version']) ?></strong>
                    <?php if (!empty($r['notes'])): ?>
                      <div class="text-xs text-muted mt-1" style="max-width: 300px; white-space: pre-wrap; line-height: 1.4;"><?= esc($r['notes']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td><span class="badge badge-light-secondary" style="font-size: 12px;"><?= esc($r['app_size'] ?: 'Unknown') ?></span></td>
                  <td>
                    <?php if ($r['force_update']): ?>
                      <span class="badge badge-danger" style="font-size: 11px;">🟢 YA (Force)</span>
                    <?php else: ?>
                      <span class="badge badge-success" style="font-size: 11px;">⚪ TIDAK (Opsional)</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if (!empty($r['scheduled_at']) && strtotime($r['scheduled_at']) > time()): ?>
                      <span class="badge badge-warning mb-1" style="font-size: 10px;">📅 TERJADWAL</span>
                      <div class="text-xs font-weight-bold text-warning"><?= date('d M Y, H:i', strtotime($r['scheduled_at'])) ?> WIB</div>
                    <?php else: ?>
                      <span class="badge badge-success mb-1" style="font-size: 10px;">🟢 AKTIF</span>
                      <div class="text-xs text-muted"><?= date('d M Y, H:i', strtotime($r['created_at'])) ?> WIB</div>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <div class="btn-group" role="group">
                      <a href="<?= site_url('erp/app-version/download/' . uencode($r['id'])) ?>" class="btn btn-sm btn-light-primary" title="Unduh APK" style="border-radius: 6px; margin-right: 4px; padding: 6px 10px;">
                        <i class="feather icon-download" style="font-size: 14px;"></i>
                      </a>
                      <?php if (in_array('mobile_app3', staff_role_resource())) { ?>
                        <button type="button" class="btn btn-sm btn-light-danger delete" data-toggle="modal" data-target=".delete-modal" data-record-id="<?= uencode($r['id']) ?>" style="border-radius: 6px; padding: 6px 10px;">
                          <i class="feather icon-trash-2" style="font-size: 14px;"></i>
                        </button>
                      <?php } ?>
                    </div>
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

            // Client-side file size check
            var fileInput = obj.find('input[name="app_file"]')[0];
            if (fileInput.files.length > 0) {
                var fileSize = fileInput.files[0].size / 1024 / 1024; // in MB
                if (fileSize > 100) {
                    toastr.error("Ukuran file terlalu besar (" + fileSize.toFixed(2) + " MB). Pastikan server Anda diizinkan menerima file besar.");
                    return false;
                }
            }

            // Show and reset progress bar
            $('#upload-progress-container').show();
            $('#upload-progress-bar')
                .css('width', '0%')
                .attr('aria-valuenow', 0)
                .removeClass('bg-success bg-danger')
                .addClass('bg-primary')
                .text('0%');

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
                            
                            // Update progress bar
                            $('#upload-progress-bar')
                                .css('width', percentComplete + '%')
                                .attr('aria-valuenow', percentComplete)
                                .text(percentComplete + '%');

                            if (percentComplete < 100) {
                                $('.save').html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengunggah... ' + percentComplete + '%');
                            } else {
                                $('.save').html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses file...');
                                $('#upload-progress-bar')
                                    .removeClass('bg-primary')
                                    .addClass('bg-success')
                                    .text('Unggahan Selesai, Memproses...');
                            }
                        }
                    }, false);
                    return xhr;
                },
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                        $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                        $('.save').prop('disabled', false).html('<i class="feather icon-upload-cloud mr-1"></i> Simpan & Unggah APK');
                        $('#upload-progress-container').hide();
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
                    $('.save').prop('disabled', false).html('<i class="feather icon-upload-cloud mr-1"></i> Simpan & Unggah APK');
                    $('#upload-progress-bar')
                        .removeClass('bg-primary bg-success')
                        .addClass('bg-danger')
                        .text('Unggahan Gagal!');
                }
            });
        });

        // Delete record
        $(document).on("click", ".delete", function() {
            var record_id = $(this).data('record-id');
            $('#delete_record').attr('action', '<?= site_url("erp/app-version/delete_version") ?>');
            $('#delete_record input[name="_token"]').val(record_id);
            $('#token_type').val(record_id);
            if ($('#delete_record input[name="type"]').length === 0) {
              $('#delete_record').append('<input type="hidden" name="type" value="delete_record">');
            }
            
            $('#delete_record').off('submit.app_version').on('submit.app_version', function (e) {
                e.preventDefault();
                $.ajax({
                    type: "POST",
                    url: $(this).attr('action'),
                    data: $(this).serialize() + "&csrf_hash=" + $('input[name="csrf_token"]').val(),
                    success: function(JSON) {
                        $('.delete-modal').modal('hide');
                        if (JSON.error) {
                            toastr.error(JSON.error);
                            $('input[name="csrf_token"]').val(JSON.csrf_hash);
                        } else {
                            toastr.success(JSON.result);
                            $('input[name="csrf_token"]').val(JSON.csrf_hash);
                            setTimeout(function() {
                                window.location.reload();
                            }, 1000);
                        }
                    },
                    error: function(xhr) {
                        toastr.error("Gagal menghapus data: " + xhr.status + " " + xhr.responseText);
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

        // Copy manual link template to clipboard
        $('#copy-template-btn').click(function() {
            var tempText = $('#local-template').text();
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(tempText).then(function() {
                    toastr.success("Template link berhasil disalin!");
                }, function() {
                    copyFallback(tempText);
                });
            } else {
                copyFallback(tempText);
            }
        });

        function copyFallback(text) {
            var $temp = $("<input>");
            $("body").append($temp);
            $temp.val(text).select();
            document.execCommand("copy");
            $temp.remove();
            toastr.success("Template link berhasil disalin!");
        }
    });
</script>