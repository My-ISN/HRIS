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
</div>

<div class="card user-profile-list">
  <div class="card-header">
    <h5>Details for: <strong class="text-primary"><?= strtoupper($account['name']); ?></strong></h5>
    <?php if(!empty($shared_staff)): ?>
        <small class="text-muted d-block mt-1">
            <i class="fas fa-share-alt mr-1"></i> Dibagikan ke: <strong><?= implode(', ', $shared_staff) ?></strong>
        </small>
    <?php else: ?>
        <small class="text-muted d-block mt-1">
            <i class="fas fa-lock mr-1"></i> Private (Hanya Anda)
        </small>
    <?php endif; ?>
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
                                            echo '********'; // Mask sensitive data in table view
                                        } else {
                                            echo htmlspecialchars($value);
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
                    <?php $inputType = ($svc['type'] === 'pin') ? 'password' : $svc['type']; ?>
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
    
});
</script>