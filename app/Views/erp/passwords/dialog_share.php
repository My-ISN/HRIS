<?php
// No PHP logic needed - this is a pure HTML modal loaded via AJAX
?>

<!-- Modal Share Account -->
<div class="modal fade" id="shareAccountModal" tabindex="-1" role="dialog" aria-labelledby="shareModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">

      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="shareModalLabel">
          <i class="fas fa-share-alt mr-2"></i> Share Akun: <span id="share_acc_name" class="font-weight-bold"></span>
        </h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body">
        <input type="hidden" id="share_id_acc" value="">

        <div class="form-group">
          <label class="font-weight-bold mb-2">
            <i class="feather icon-users mr-1"></i> Pilih Staff yang bisa melihat akun ini:
          </label>
          <div id="share_loading" class="text-center py-3">
            <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
            <p class="mt-2 text-muted">Memuat daftar staff...</p>
          </div>
          <div id="share_staff_list" style="display:none;">
            <select id="share_staff_select" class="form-control" multiple="multiple" style="width:100%">
              <!-- options populated via AJAX -->
            </select>
            <small class="text-muted mt-1 d-block">
              <i class="feather icon-info mr-1"></i> Kosongkan untuk mencabut akses semua staff dari akun ini.
            </small>
          </div>
        </div>

        <div id="share_current_badges" class="mt-2"></div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">
          <i class="feather icon-x mr-1"></i> Batal
        </button>
        <button type="button" id="btn_save_share" class="btn btn-primary" onclick="saveShare()">
          <i class="feather icon-save mr-1"></i> Simpan
        </button>
      </div>

    </div>
  </div>
</div>

<script>
function openShareModal(id_acc, acc_name) {
    $('#share_id_acc').val(id_acc);
    $('#share_acc_name').text(acc_name);

    // Reset state
    $('#share_loading').show();
    $('#share_staff_list').hide();
    $('#share_current_badges').empty();
    $('#share_staff_select').empty();

    // Show modal
    $('#shareAccountModal').modal('show');

    // Load staff list via AJAX
    $.ajax({
        url: '<?= site_url("erp/password/get-share-list") ?>/' + id_acc,
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.error) {
                $('#share_loading').html('<p class="text-danger">' + response.error + '</p>');
                return;
            }

            var select = $('#share_staff_select');
            select.empty();

            $.each(response.all_staff, function(i, staff) {
                var fullname = staff.first_name + ' ' + staff.last_name;
                var selected = response.shared_ids.includes(parseInt(staff.user_id)) ? 'selected' : '';
                select.append('<option value="' + staff.user_id + '" ' + selected + '>' + fullname + '</option>');
            });

            // Init/reinit Select2
            if (select.data('select2')) {
                select.select2('destroy');
            }
            select.select2({
                placeholder: '-- Pilih Staff --',
                allowClear: true,
                width: '100%'
            });

            // Bind change event to dynamically update current badges with remove button
            select.off('change').on('change', function() {
                var selectedIds = $(this).val() || [];
                selectedIds = selectedIds.map(Number);

                var currentList = $('#share_current_badges');
                currentList.empty();

                var hasShared = false;
                var listContainer = $('<div class="d-flex flex-wrap" style="gap: 6px;"></div>');
                
                $.each(response.all_staff, function(i, staff) {
                    var fullname = staff.first_name + ' ' + staff.last_name;
                    var isSelected = selectedIds.includes(parseInt(staff.user_id));
                    if (isSelected) {
                        hasShared = true;
                        var badge = $('<span class="badge badge-light-primary p-2 mr-1 mb-1 d-inline-flex align-items-center" style="font-size:11px;">' +
                            '<i class="fas fa-user mr-1"></i> ' + fullname + 
                            '<a href="javascript:void(0)" class="text-danger ml-2 font-weight-bold" style="text-decoration:none;font-size:13px;" onclick="removeSingleShare(' + staff.user_id + ')" title="Hapus Akses">&times;</a>' +
                            '</span>');
                        listContainer.append(badge);
                    }
                });

                if (hasShared) {
                    currentList.append('<label class="font-weight-bold mb-2 d-block"><i class="feather icon-check-circle mr-1"></i> Staff yang diberi akses:</label>');
                    currentList.append(listContainer);
                } else {
                    currentList.html('<span class="text-muted small"><i class="feather icon-lock mr-1"></i> Belum dibagikan ke staff manapun (Private)</span>');
                }
            });

            // Trigger change to populate badges initially
            select.trigger('change');

            $('#share_loading').hide();
            $('#share_staff_list').show();
        },
        error: function() {
            $('#share_loading').html('<p class="text-danger">Gagal memuat daftar staff.</p>');
        }
    });
}

function removeSingleShare(userId) {
    var select = $('#share_staff_select');
    var currentValues = select.val() || [];
    var newValues = currentValues.filter(function(val) {
        return parseInt(val) !== parseInt(userId);
    });
    select.val(newValues).trigger('change');
}

function saveShare() {
    var id_acc    = $('#share_id_acc').val();
    var user_ids  = $('#share_staff_select').val(); // array or null

    $('#btn_save_share').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

    $.ajax({
        url: '<?= site_url("erp/password/share-account") ?>',
        type: 'POST',
        data: {
            id_acc   : id_acc,
            user_ids : user_ids,
            csrf_token: $('input[name="csrf_token"]').val()
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#shareAccountModal').modal('hide');
                toastr.success('Share akun berhasil disimpan!');
                setTimeout(function() {
                    window.location.reload();
                }, 1000);
            } else {
                toastr.error('Gagal menyimpan share akun.');
            }
        },
        error: function() {
            toastr.error('Terjadi kesalahan, coba lagi.');
        },
        complete: function() {
            $('#btn_save_share').prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan');
        }
    });
}
</script>
