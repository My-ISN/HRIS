<?php
// Standard setup needed for the layout
use App\Models\SystemModel;
use App\Models\UsersModel;
$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
        
        <li class="nav-item clickable">
            <a href="<?= site_url('erp/leads-list');?>" class="mb-3 nav-link">
                <span class="sw-done-icon feather icon-check-circle"></span>
                <span class="sw-icon fas fa-key"></span>
                Password
                <div class="text-muted small">List All Passwords</div>
            </a>
        </li>

        <li class="nav-item active">
            <a href="<?= site_url('erp/password-account-list');?>" class="mb-3 nav-link">
                <span class="sw-done-icon feather icon-check-circle"></span>
                <span class="sw-icon fas fa-user-lock"></span>
                Account
                <div class="text-muted small">List All Accounts</div>
            </a>
        </li>
        
        <li class="nav-item clickable">
            <a href="<?= site_url('erp/services-list');?>" class="mb-3 nav-link">
                <span class="sw-done-icon feather icon-check-circle"></span>
                <span class="sw-icon fas fa-concierge-bell"></span>
                Services
                <div class="text-muted small">List All Services</div>
            </a>
        </li>
        
    </ul>
</div>
<hr class="border-light m-0 mb-3">
<div id="accordion">
  <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
    <div class="card mb-2">
      <div class="card-header">
        <h5>Add New Account</h5>
        <div class="card-header-right">
          <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i> Hide</a>
        </div>
      </div>
      <?php echo form_open('erp/add-account', ['autocomplete' => 'off']); ?>
      <div class="card-body">
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label>Account Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="name" placeholder="e.g. Netflix, Bank Jago" required>
            </div>
          </div>
        </div>
      </div>
      <div class="card-footer text-right">
        <button type="submit" class="btn btn-primary">Save Account</button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<div class="card user-profile-list">
  <div class="card-header">
    <h5>List All Accounts</h5>
    <div class="card-header-right">
      <div class="d-inline-block align-middle mr-2">
        <div class="input-group input-group-sm">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
          </div>
          <input type="text" id="search_account" class="form-control form-control-sm" placeholder="Search account..." style="width: 200px;">
        </div>
      </div>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> 
          <i data-feather="plus"></i> Add New Account
      </a> 
    </div>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table_accounts">
        <thead>
          <tr>
            <th>ID Acc</th>
            <th>Account Name</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
            <?php if(!empty($all_accounts)): ?>
                <?php foreach($all_accounts as $acc): ?>
                <tr>
                    <td><?= $acc['id_acc'] ?></td>
                    <td><?= $acc['name'] ?></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-icon btn-light-primary edit-account-btn" 
                                data-toggle="modal" 
                                data-target="#editAccountModal" 
                                data-id="<?= $acc['id_acc']; ?>" 
                                data-name="<?= $acc['name']; ?>">
                            <i class="feather icon-edit"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-icon btn-light-danger delete-account-btn" 
                                data-toggle="modal" 
                                data-target="#deleteAccountModal" 
                                data-id="<?= $acc['id_acc']; ?>">
                            <i class="feather icon-trash-2"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<div class="modal fade" id="editAccountModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Account</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <?= form_open('erp/update-account'); ?>
      <div class="modal-body">
        <input type="hidden" name="id_acc" id="edit_id_acc">
        <div class="form-group">
          <label>Account Name <span class="text-danger">*</span></label>
          <input type="text" class="form-control" name="name" id="edit_account_name" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<div class="modal fade" id="deleteAccountModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Confirm Delete</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <?= form_open('erp/delete-account'); ?>
      <div class="modal-body">
        <input type="hidden" name="id_acc" id="delete_id_acc">
        <p>Are you sure you want to delete this account?</p>
        <p class="text-danger"><strong>Warning: All services linked to this account will also be permanently deleted!</strong></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger">Yes, Delete</button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>
<script>
$(document).ready(function(){
    // Real-time Search / Filter
    $('#search_account').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('#xin_table_accounts tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });

    // When Edit button is clicked, fill the modal
    $('.edit-account-btn').on('click', function(){
        var id = $(this).data('id');
        var name = $(this).data('name');
        
        $('#edit_id_acc').val(id);
        $('#edit_account_name').val(name);
    });
    // When Delete button is clicked, fill the ID in the modal
    $('.delete-account-btn').on('click', function(){
        var id = $(this).data('id');
        $('#delete_id_acc').val(id);
    });
});

</script>