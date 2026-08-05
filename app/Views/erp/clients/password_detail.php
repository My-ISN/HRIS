<?php
use App\Models\UsersModel;
$UsersModel = new UsersModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<div class="row align-items-center mb-3">
    <div class="col-md-6">
        <a href="<?= site_url('erp/leads-list'); ?>" class="btn btn-sm btn-light">
            <i class="feather icon-arrow-left"></i> Back to Accounts
        </a>
    </div>
    <div class="col-md-6 text-right">
        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addPassModal">
            <i class="feather icon-plus"></i> Tambah Password
        </button>
    </div>
</div>

<div class="card user-profile-list">
  <div class="card-header">
    <h5>Details for: <strong class="text-primary"><?= strtoupper($account['name']); ?></strong></h5>
    <small class="text-muted d-block mt-1 shared-staff-container">
        <?php if(!empty($shared_users)): ?>
            <i class="fas fa-share-alt mr-1"></i> Dibagikan ke: 
            <span class="shared-staff-badges">
                <?php foreach($shared_users as $su): ?>
                    <span class="badge badge-light-primary mr-1 mb-1 p-2 align-items-center" style="font-size: 11px;">
                        <i class="fas fa-user mr-1"></i> <?= esc($su['first_name'] . ' ' . $su['last_name']); ?>
                        <?php if($user_info['user_type'] == 'company'): ?>
                            <a href="javascript:void(0)" class="text-danger ml-2 font-weight-bold" onclick="revokeAccess(<?= $account['id_acc']; ?>, <?= $su['user_id']; ?>, this)" style="text-decoration:none;font-size:13px;" title="Hapus Akses">&times;</a>
                        <?php endif; ?>
                    </span>
                <?php endforeach; ?>
            </span>
        <?php else: ?>
            <i class="fas fa-lock mr-1"></i> Private (Hanya Anda)
        <?php endif; ?>
    </small>
  </div>
  
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered">
        <thead>
          <tr>
            <th>DESCRIPTION</th>
            <?php if(!empty($services)): ?>
                <?php foreach($services as $svc): ?>
                    <th><?= strtoupper($svc['name']); ?></th>
                <?php endforeach; ?>
            <?php endif; ?>
            <th>ACTION</th>
          </tr>
        </thead>
        <tbody>
            <?php if(!empty($entries)): ?>
                <?php foreach($entries as $entry): ?>
                <tr>
                    <td><strong><?= $entry['description']; ?></strong></td>
                    
                    <?php if(!empty($services)): ?>
                        <?php foreach($services as $svc): ?>
                            <td>
                                <?php 
                                    if (isset($entry['fields'][$svc['id_service']])) {
                                        $value = $entry['fields'][$svc['id_service']];
                                        if ($svc['type'] === 'password' || $svc['type'] === 'pin') {
                                            $masked = (strlen($value) > 2) ? substr($value, 0, 1) . str_repeat('*', max(4, strlen($value) - 2)) . substr($value, -1) : '********';
                                            echo '<span class="d-inline-flex align-items-center">'
                                                . '<span class="pass-text-val font-weight-bold text-dark mr-1">' . htmlspecialchars($masked) . '</span>'
                                                . '<button type="button" class="btn btn-xs btn-light-success mr-1 btn-copy-text" data-clipboard-text="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '" title="Copy ' . esc($svc['name']) . '" style="padding: 2px 6px; font-size: 11px; border-radius: 4px;"><i class="feather icon-copy"></i></button>'
                                                . '<button type="button" class="btn btn-xs btn-light-secondary btn-toggle-pass" data-plain="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '" data-masked="' . htmlspecialchars($masked, ENT_QUOTES, 'UTF-8') . '" data-shown="false" title="Lihat ' . esc($svc['name']) . '" style="padding: 2px 6px; font-size: 11px; border-radius: 4px;"><i class="feather icon-eye"></i></button>'
                                                . '</span>';
                                        } elseif ($svc['type'] === 'link') {
                                            $url = $value;
                                            if (!preg_match("~^(?:f|ht)tps?://~i", $url)) {
                                                $formattedUrl = "http://" . $url;
                                            } else {
                                                $formattedUrl = $url;
                                            }
                                            echo '<span class="d-inline-flex align-items-center">'
                                                . '<a href="'.htmlspecialchars($formattedUrl).'" target="_blank" class="text-primary font-weight-bold mr-1" style="text-decoration: underline;"><i class="feather icon-external-link mr-1"></i> Buka Link</a>'
                                                . '<button type="button" class="btn btn-xs btn-light-primary btn-copy-text" data-clipboard-text="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '" title="Copy Link" style="padding: 2px 6px; font-size: 11px; border-radius: 4px;"><i class="feather icon-copy"></i></button>'
                                                . '</span>';
                                        } else {
                                            echo '<span class="d-inline-flex align-items-center">'
                                                . '<span class="mr-1 font-weight-bold text-dark">' . htmlspecialchars($value) . '</span>'
                                                . '<button type="button" class="btn btn-xs btn-light-primary btn-copy-text" data-clipboard-text="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '" title="Copy ' . esc($svc['name']) . '" style="padding: 2px 6px; font-size: 11px; border-radius: 4px;"><i class="feather icon-copy"></i></button>'
                                                . '</span>';
                                        }
                                    } else {
                                        echo '<span class="text-muted">-</span>';
                                    }
                                ?>
                            </td>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <td>
                        <?php $fields_json = htmlspecialchars(json_encode($entry['fields']), ENT_QUOTES, 'UTF-8'); ?>
                        <button type="button" class="btn btn-sm btn-icon btn-light-primary edit-pass-btn"
                                data-toggle="modal" 
                                data-target="#editPassModal"
                                data-id="<?= $entry['id_pass']; ?>"
                                data-desc="<?= htmlspecialchars($entry['description'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-fields="<?= $fields_json; ?>">
                            <i class="feather icon-edit"></i>
                        </button>
                        
                        <button type="button" class="btn btn-sm btn-icon btn-light-danger delete-pass-btn"
                                data-toggle="modal" 
                                data-target="#deletePassModal"
                                data-id="<?= $entry['id_pass']; ?>">
                            <i class="feather icon-trash-2"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="<?= count($services) + 2; ?>" class="text-center text-muted">No passwords saved for this account yet.</td>
                </tr>
            <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="addPassModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Password Entry</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <?= form_open('erp/save-password-entry', ['autocomplete' => 'off']); ?>
      <div class="modal-body">
        <input type="hidden" name="id_acc" value="<?= $account['id_acc']; ?>">
        
        <div class="form-group">
            <label>Description / Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="description" placeholder="Contoh: Akun Utama" required>
        </div>

        <hr>

        <?php if(!empty($services)): ?>
            <?php foreach($services as $svc): ?>
                <div class="form-group">
                    <label><?= $svc['name'] ?> <span class="text-danger">*</span></label>
                    <?php $inputType = ($svc['type'] === 'pin') ? 'password' : (($svc['type'] === 'link') ? 'text' : $svc['type']); ?>
                    <input type="<?= $inputType; ?>" 
                           name="field[<?= $svc['id_service']; ?>]" 
                           class="form-control" placeholder="Masukkan <?= strtolower($svc['name']) ?>" required>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<div class="modal fade" id="editPassModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Password Entry</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <?= form_open('erp/update-password-entry', ['autocomplete' => 'off']); ?>
      <div class="modal-body">
        <input type="hidden" name="id_pass" id="edit_id_pass">
        <input type="hidden" name="id_acc" value="<?= $account['id_acc']; ?>">
        
        <div class="form-group">
            <label>Description / Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="description" id="edit_desc" required>
        </div>

        <hr>

        <?php if(!empty($services)): ?>
            <?php foreach($services as $svc): ?>
                <div class="form-group">
                    <label><?= $svc['name'] ?> <span class="text-danger">*</span></label>
                    <?php $inputType = ($svc['type'] === 'pin') ? 'password' : (($svc['type'] === 'link') ? 'text' : $svc['type']); ?>
                    <input type="<?= $inputType; ?>" 
                           name="field[<?= $svc['id_service']; ?>]" 
                           id="edit_field_<?= $svc['id_service']; ?>" 
                           class="form-control" required>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<div class="modal fade" id="deletePassModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Confirm Delete</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <?= form_open('erp/delete-password-entry'); ?>
      <div class="modal-body">
        <input type="hidden" name="id_pass" id="delete_id_pass">
        <input type="hidden" name="id_acc" value="<?= $account['id_acc']; ?>">
        <p>Are you sure you want to delete this entry? This action cannot be undone.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger">Yes, Delete</button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function(){
    
    // Fill Edit Modal Data
    $('.edit-pass-btn').on('click', function(){
        var id_pass = $(this).data('id');
        var desc = $(this).data('desc');
        var fields = $(this).data('fields'); // This gets our JSON object!
        
        $('#edit_id_pass').val(id_pass);
        $('#edit_desc').val(desc);
        
        // Loop through the fields JSON and put values into the matching inputs
        if(fields) {
            $.each(fields, function(id_service, value) {
                $('#edit_field_' + id_service).val(value);
            });
        }
    });

    // Fill Delete Modal Data
    $('.delete-pass-btn').on('click', function(){
        var id_pass = $(this).data('id');
        $('#delete_id_pass').val(id_pass);
    });

    // ── COPY TO CLIPBOARD HANDLER ──────────────────────────────────────────
    $(document).on('click', '.btn-copy-text', function(e) {
        e.preventDefault();
        var btn = $(this);
        var textToCopy = btn.attr('data-clipboard-text') || btn.data('clipboard-text');
        var label = btn.attr('title') || 'Data';
        label = label.replace(/^Copy\s*/i, '');

        if (!textToCopy) {
            if (typeof toastr !== 'undefined') toastr.warning('Data kosong.');
            return;
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(textToCopy).then(function() {
                if (typeof toastr !== 'undefined') toastr.success(label + ' berhasil disalin!');
                else alert(label + ' berhasil disalin!');
            }).catch(function() {
                fallbackCopyText(textToCopy, label);
            });
        } else {
            fallbackCopyText(textToCopy, label);
        }
    });

    function fallbackCopyText(text, label) {
        var $temp = $('<textarea>');
        $('body').append($temp);
        $temp.val(text).select();
        try {
            document.execCommand('copy');
            if (typeof toastr !== 'undefined') toastr.success(label + ' berhasil disalin!');
            else alert(label + ' berhasil disalin!');
        } catch(err) {
            if (typeof toastr !== 'undefined') toastr.error('Gagal menyalin.');
        }
        $temp.remove();
    }

    // ── EYE TOGGLE MASKED PASSWORD ─────────────────────────────────────────
    $(document).on('click', '.btn-toggle-pass', function(e) {
        e.preventDefault();
        var btn = $(this);
        var targetSpan = btn.siblings('.pass-text-val');
        var plain = btn.attr('data-plain');
        var masked = btn.attr('data-masked');
        var isShown = btn.attr('data-shown') === 'true';

        if (isShown) {
            targetSpan.text(masked);
            btn.html('<i class="feather icon-eye"></i>');
            btn.attr('data-shown', 'false');
        } else {
            targetSpan.text(plain);
            btn.html('<i class="feather icon-eye-off"></i>');
            btn.attr('data-shown', 'true');
        }
    });
    
});

function revokeAccess(idAcc, userId, element) {
    if (confirm('Apakah Anda yakin ingin menghapus akses staff ini dari akun password ini?')) {
        var csrfName = '<?= csrf_token() ?>';
        var csrfHash = $('input[name="' + csrfName + '"]').first().val() || '';
        
        var postData = {};
        postData[csrfName] = csrfHash;

        $.ajax({
            url: '<?= site_url("erp/password/revoke-share") ?>/' + idAcc + '/' + userId,
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(response) {
                if (response.csrf_hash) {
                    $('input[name="' + csrfName + '"]').val(response.csrf_hash);
                }
                if (response.success) {
                    toastr.success('Akses staff berhasil dicabut!');
                    $(element).closest('.badge').remove();
                    // If no badges left, show Private label
                    if ($('.shared-staff-badges').children().length === 0) {
                        $('.shared-staff-container').html('<i class="fas fa-lock mr-1"></i> Private (Hanya Anda)');
                    }
                } else {
                    toastr.error('Gagal mencabut akses.');
                }
            },
            error: function() {
                toastr.error('Terjadi kesalahan, coba lagi.');
            }
        });
    }
}
</script>