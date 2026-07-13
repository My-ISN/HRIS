<style>
  /* Premium UI styling matching erp/bugs and erp/bugs_list */
  .exp-stat-card { 
    background: #fff; 
    border-radius: 12px; 
    padding: 16px 20px; 
    box-shadow: 0 1px 5px rgba(0,0,0,.07); 
    border: none;
    min-height: 105px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    transition: transform 0.2s, box-shadow 0.2s;
  }
  .exp-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,.09);
  }
  .exp-stat-label { 
    font-size: 11px; 
    color: #8492a6; 
    font-weight: 600; 
    text-transform: uppercase; 
    letter-spacing: 0.5px;
  }
  .exp-stat-value { 
    font-size: 22px; 
    font-weight: 700; 
    margin-top: 4px; 
    line-height: 1.2;
  }
  .exp-stat-sub { 
    font-size: 11px; 
    color: #8492a6; 
    margin-top: 2px; 
  }

  .changelog-box {
    max-width: 480px;
    max-height: 120px;
    overflow-y: auto;
    white-space: pre-wrap;
    line-height: 1.4;
    padding-right: 8px;
    font-size: 11px;
    color: #64748b;
    border: 1px solid #e2e8f0;
    background-color: #f8fafc;
    padding: 8px;
    border-radius: 6px;
  }
  .changelog-box::-webkit-scrollbar {
    width: 4px;
  }
  .changelog-box::-webkit-scrollbar-track {
    background: transparent;
  }
  .changelog-box::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
  }
  .changelog-box::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
  }
</style>

<!-- Title & Button Header -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        <?= lang('Telemetry.title_app_version') ?>
      </h4>
      <?php if (in_array('mobile_app2', staff_role_resource())) { ?>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> <?= lang('Telemetry.upload_new_version') ?>
      </a>
      <?php } ?>
    </div>
  </div>
</div>

<!-- Statistics Cards Row -->
<?php
$total_versions = count($get_data);
$force_updates = 0;
$latest_version = '-';
if ($total_versions > 0) {
    $latest_version = 'v' . $get_data[0]['version'];
    foreach ($get_data as $row) {
        if ($row['force_update']) {
            $force_updates++;
        }
    }
}
$db = \Config\Database::connect();
$total_downloads = $db->table('ci_app_downloads')->countAllResults();
?>
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card" style="border-left: 3px solid #6366f1;">
            <div class="exp-stat-label"><?= lang('Telemetry.total_release_version') ?></div>
            <div class="exp-stat-value text-primary"><?= $total_versions ?></div>
            <div class="exp-stat-sub"><?= lang('Telemetry.version_accumulation') ?></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card" style="border-left: 3px solid #10b981;">
            <div class="exp-stat-label"><?= lang('Telemetry.latest_active_version') ?></div>
            <div class="exp-stat-value text-success"><?= esc($latest_version) ?></div>
            <div class="exp-stat-sub"><?= lang('Telemetry.latest_public_release') ?></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card" style="border-left: 3px solid #ef4444;">
            <div class="exp-stat-label"><?= lang('Telemetry.force_update') ?></div>
            <div class="exp-stat-value text-danger"><?= $force_updates ?></div>
            <div class="exp-stat-sub"><?= lang('Telemetry.version_accumulation') ?></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card" style="border-left: 3px solid #06b6d4;">
            <div class="exp-stat-label"><?= lang('Telemetry.total_apk_downloads') ?></div>
            <div class="exp-stat-value text-gradient-cyan" style="background: linear-gradient(135deg, #06b6d4, #3b82f6); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><?= number_format($total_downloads) ?></div>
            <div class="exp-stat-sub"><?= lang('Telemetry.total_downloads_sub') ?></div>
        </div>
    </div>
</div>

<!-- Inline Add Form Collapsible -->
<?php if (in_array('mobile_app2', staff_role_resource())) { ?>
<div id="accordion" class="mb-4">
    <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
        <div class="card" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: none;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
                <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-plus mr-2 text-primary"></i><?= lang('Telemetry.upload_new_version') ?></h5>
                <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0" style="border-radius: 6px;">
                    <i class="feather icon-minus mr-1"></i> <?= lang('Main.xin_hide') ?>
                </a>
            </div>
            <?php $attributes = array('name' => 'add_version', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
            <?php $hidden = array('user_id' => 0); ?>
            <?php echo form_open_multipart('erp/app-version/add_version', $attributes, $hidden); ?>
            <input type="hidden" name="type" value="add_record">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-bold text-dark" for="version"><?= lang('Telemetry.app_version') ?> <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="Contoh: 1.0.2" name="version" type="text" required style="border-radius: 8px;">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-bold text-dark" for="app_file"><?= lang('Telemetry.apk_file') ?></label>
                            <input class="form-control-file" name="app_file" type="file" accept=".apk">
                            <small class="text-muted d-block mt-1"><?= lang('Telemetry.apk_size_limit') ?></small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-bold text-dark" for="app_size"><?= lang('Telemetry.file_size_auto') ?></label>
                            <input class="form-control" placeholder="Contoh: 15.5 MB" name="app_size" type="text" style="border-radius: 8px;">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-bold text-dark" for="scheduled_at"><?= lang('Telemetry.release_schedule') ?></label>
                            <input class="form-control" name="scheduled_at" type="datetime-local" style="border-radius: 8px;">
                            <small class="text-muted d-block mt-1"><?= lang('Telemetry.release_schedule_sub') ?></small>
                        </div>
                    </div>
                    <div class="col-md-6 mt-2">
                        <div class="form-group">
                            <label class="font-weight-bold text-dark" for="manual_link"><?= lang('Telemetry.apk_manual_link') ?></label>
                            <input class="form-control" placeholder="https://.../app.apk" name="manual_link" type="text" style="border-radius: 8px;">
                            <small class="text-muted d-block mt-1"><?= lang('Telemetry.apk_manual_link_sub') ?></small>
                            
                            <!-- Local upload link helper template -->
                            <div class="mt-2 p-2 bg-light rounded border" style="font-size: 11px;">
                              <div class="font-weight-bold text-muted mb-1"><?= lang('Telemetry.manual_link_format') ?></div>
                              <div class="d-flex align-items-center justify-content-between">
                                <code class="text-break text-primary" id="local-template" style="font-size: 10.5px;"><?= base_url('uploads/apk/file.apk') ?></code>
                                <button type="button" class="btn btn-xs btn-outline-primary ml-2 px-2 py-1" id="copy-template-btn" style="font-size: 10px; border-radius: 4px; white-space: nowrap;">
                                  <i class="feather icon-copy"></i> Copy
                                </button>
                              </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mt-2">
                        <div class="form-group">
                            <label class="font-weight-bold text-dark" for="notes"><?= lang('Telemetry.release_notes_changelog') ?> <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="notes" rows="4" placeholder="Apa saja yang baru di versi ini?" required style="border-radius: 8px;"></textarea>
                        </div>
                    </div>
                    <div class="col-md-12 mt-2">
                        <div class="form-group mb-0">
                            <div class="custom-control custom-switch">
                              <input type="checkbox" class="custom-control-input" id="force_update" name="force_update">
                              <label class="custom-control-label font-weight-bold" for="force_update" style="cursor: pointer; color: #ef4444;"><?= lang('Telemetry.force_update') ?></label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-12 mt-3">
                        <!-- Progress Bar (Hidden by default) -->
                        <div class="progress" id="upload-progress-container" style="display: none; height: 18px; border-radius: 9px; box-shadow: inset 0 1px 2px rgba(0,0,0,0.075);">
                          <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="upload-progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right bg-white pb-3" style="border-top: 1px solid rgba(0,0,0,.06);">
                <button type="reset" class="btn btn-light mr-1" data-toggle="collapse" href="#add_form" aria-expanded="false" style="border-radius: 8px; font-weight:600;">
                    <?= lang('Main.xin_reset') ?>
                </button>
                <button type="submit" class="btn btn-primary save" style="border-radius: 8px; font-weight:600;">
                    <i class="feather icon-upload-cloud mr-1"></i> <?= lang('Telemetry.save_upload_apk') ?>
                </button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>
<?php } ?>

<!-- Full Width: Versions List Card -->
<div class="row">
  <div class="col-12 mb-4">
    <div class="card" style="border-radius: 12px; border: none; box-shadow: 0 1px 4px rgba(0,0,0,.06);">
      <div class="card-header bg-white py-3 border-bottom-0">
        <h5 class="mb-0 font-weight-bold">
          <i class="feather icon-list mr-2 text-primary"></i>
          <?= lang('Telemetry.app_version_list') ?>
        </h5>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle" id="xin_table" style="width:100%;">
            <thead class="thead-light">
              <tr>
                <th><?= lang('Telemetry.version_release_notes') ?></th>
                <th><?= lang('Telemetry.apk_size') ?></th>
                <th><?= lang('Telemetry.force_update') ?></th>
                <th><?= lang('Telemetry.release_date') ?></th>
                <th class="text-center" style="width:100px;"><?= lang('Telemetry.actions') ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($get_data as $r): ?>
                <tr>
                  <td>
                    <strong style="font-size: 15px; color: #6366f1;">v<?= esc($r['version']) ?></strong>
                    <?php if (!empty($r['notes'])): ?>
                      <div class="changelog-box mt-1"><?= esc($r['notes']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td><span class="badge badge-light-secondary" style="font-size: 12px;"><?= esc($r['app_size'] ?: 'Unknown') ?></span></td>
                  <td>
                    <?php if ($r['force_update']): ?>
                      <span class="badge badge-danger" style="font-size: 11px;"><?= lang('Telemetry.yes_force') ?></span>
                    <?php else: ?>
                      <span class="badge badge-success" style="font-size: 11px;"><?= lang('Telemetry.no_optional') ?></span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if (!empty($r['scheduled_at']) && strtotime($r['scheduled_at']) > time()): ?>
                      <span class="badge badge-warning mb-1" style="font-size: 10px;"><?= lang('Telemetry.scheduled') ?></span>
                      <div class="text-xs font-weight-bold text-warning"><?= date('d M Y, H:i', strtotime($r['scheduled_at'])) ?> WIB</div>
                    <?php else: ?>
                      <span class="badge badge-success mb-1" style="font-size: 10px;"><?= lang('Telemetry.latest') ?></span>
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
                    toastr.error("<?= lang('Telemetry.file_too_large', ['']) ?>".replace('{0}', fileSize.toFixed(2)));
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
                                $('.save').html('<i class="fas fa-spinner fa-spin mr-1"></i> <?= lang('Telemetry.uploading') ?> ' + percentComplete + '%');
                            } else {
                                $('.save').html('<i class="fas fa-spinner fa-spin mr-1"></i> <?= lang('Telemetry.processing_file') ?>');
                                $('#upload-progress-bar')
                                    .removeClass('bg-primary')
                                    .addClass('bg-success')
                                    .text('<?= lang('Telemetry.upload_complete') ?>');
                            }
                        }
                    }, false);
                    return xhr;
                },
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                        $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                        $('.save').prop('disabled', false).html('<i class="feather icon-upload-cloud mr-1"></i> <?= lang('Telemetry.save_upload_apk') ?>');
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
                    toastr.error("<?= lang('Telemetry.upload_error_limit') ?>");
                    $('.save').prop('disabled', false).html('<i class="feather icon-upload-cloud mr-1"></i> <?= lang('Telemetry.save_upload_apk') ?>');
                    $('#upload-progress-bar')
                        .removeClass('bg-primary bg-success')
                        .addClass('bg-danger')
                        .text('<?= lang('Telemetry.upload_failed') ?>');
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
                        toastr.error("<?= lang('Telemetry.delete_failed') ?> " + xhr.status + " " + xhr.responseText);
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
                    toastr.success("<?= lang('Telemetry.link_copied') ?>");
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
            toastr.success("<?= lang('Telemetry.link_copied') ?>");
        }
    });
</script>