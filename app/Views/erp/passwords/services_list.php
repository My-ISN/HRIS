<?php
// Standard setup needed for layout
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

        <li class="nav-item clickable">
            <a href="<?= site_url('erp/password-account-list');?>" class="mb-3 nav-link">
                <span class="sw-done-icon feather icon-check-circle"></span>
                <span class="sw-icon fas fa-user-lock"></span>
                Account
                <div class="text-muted small">List All Accounts</div>
            </a>
        </li>
        
        <li class="nav-item active">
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
        <h5>Add New Service(s)</h5>
        <div class="card-header-right">
          <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i> Hide</a>
        </div>
      </div>
      <?php echo form_open('erp/add-service', ['autocomplete' => 'off']); ?>
      <div class="card-body">
        
        <div class="row mb-3">
          <div class="col-md-6">
            <div class="form-group">
              <label>Select Account <span class="text-danger">*</span></label>
              <select name="id_acc" class="form-control" data-plugin="select_hrm" required>
                <option value="">-- Choose an Account --</option>
                <?php foreach($all_accounts as $acc): ?>
                  <option value="<?= $acc['id_acc']; ?>"><?= $acc['name']; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        
        <div id="dynamic_field_container">
          <div class="row">
            <div class="col-md-5">
              <div class="form-group">
                <label>Service Name (Label) <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="service_name[]" placeholder="e.g. PIN, Username" required>
              </div>
            </div>
            <div class="col-md-5">
              <div class="form-group">
                <label>Type <span class="text-danger">*</span></label>
                <select name="service_type[]" class="form-control" required>
                  <option value="text">Text</option>
                  <option value="password">Password</option>
                  <option value="pin">PIN</option>
                  <option value="email">Email</option>
                  <option value="number">Number</option>
                  <option value="link">Link</option>
                </select>
              </div>
            </div>
            <div class="col-md-2" style="margin-top: 28px;">
              <button type="button" name="add" id="add_more_btn" class="btn btn-success"><i class="feather icon-plus"></i> Add More</button>
            </div>
          </div>
        </div>

      </div>
      <div class="card-footer text-right">
        <button type="submit" class="btn btn-primary">Save Services</button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<div class="card user-profile-list">
  <div class="card-header">
    <h5>List All Services Settings</h5>
    <div class="card-header-right">
      <div class="d-inline-block align-middle mr-2">
        <div class="input-group input-group-sm">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
          </div>
          <input type="text" id="search_services" class="form-control form-control-sm" placeholder="Search services..." style="width: 200px;">
        </div>
      </div>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> 
          <i data-feather="plus"></i> Add New Service
      </a> 
    </div>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table_services">
        <thead>
          <tr>
            <th>Account Name</th>
            <th>Service Name (Label)</th>
            <th>Type</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
            <?php if(!empty($all_services)): ?>
                <?php foreach($all_services as $svc): ?>
                <tr>
                    <td><strong><?= $svc['account_name'] ?></strong></td>
                    <td><?= $svc['name'] ?></td>
                    <td><span class="badge badge-light-info"><?= $svc['type'] ?></span></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-icon btn-light-primary edit-service-btn" 
                                data-toggle="modal" 
                                data-target="#editServiceModal" 
                                data-id="<?= $svc['id_service']; ?>" 
                                data-idacc="<?= $svc['id_acc']; ?>" 
                                data-name="<?= $svc['name']; ?>" 
                                data-type="<?= $svc['type']; ?>">
                            <i class="feather icon-edit"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-icon btn-light-danger delete-service-btn" 
                                data-toggle="modal" 
                                data-target="#deleteServiceModal" 
                                data-id="<?= $svc['id_service']; ?>">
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script type="text/javascript">
$(document).ready(function(){
    // Real-time Search / Filter
    $('#search_services').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('#xin_table_services tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });

    var i = 1;
    
    // Add Row
    $('#add_more_btn').click(function(){
        i++;
        $('#dynamic_field_container').append(
            '<div class="row mt-2" id="row'+i+'">' +
              '<div class="col-md-5">' +
                '<input type="text" class="form-control" name="service_name[]" placeholder="e.g. PIN, Username" required>' +
              '</div>' +
              '<div class="col-md-5">' +
                '<select name="service_type[]" class="form-control" required>' +
                  '<option value="text">Text</option>' +
                  '<option value="password">Password</option>' +
                  '<option value="pin">PIN</option>' +
                  '<option value="email">Email</option>' +
                  '<option value="number">Number</option>' +
                  '<option value="link">Link</option>' +
                '</select>' +
              '</div>' +
              '<div class="col-md-2">' +
                '<button type="button" name="remove" id="'+i+'" class="btn btn-danger btn_remove"><i class="feather icon-trash-2"></i></button>' +
              '</div>' +
            '</div>'
        );
    });
    
    // Remove Row
    $(document).on('click', '.btn_remove', function(){
        var button_id = $(this).attr("id"); 
        $('#row'+button_id+'').remove();
    });
});
</script>
<div class="modal fade" id="editServiceModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Service</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <?= form_open('erp/update-service'); ?>
      <div class="modal-body">
        <input type="hidden" name="id_service" id="edit_id_service">
        
        <div class="form-group">
          <label>Account <span class="text-danger">*</span></label>
          <select name="id_acc" id="edit_id_acc_dropdown" class="form-control" required>
            <?php foreach($all_accounts as $acc): ?>
              <option value="<?= $acc['id_acc']; ?>"><?= $acc['name']; ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Service Name (Label) <span class="text-danger">*</span></label>
          <input type="text" class="form-control" name="service_name" id="edit_service_name" required>
        </div>

        <div class="form-group">
          <label>Type <span class="text-danger">*</span></label>
          <select name="service_type" id="edit_service_type" class="form-control" required>
            <option value="text">Text</option>
            <option value="password">Password</option>
            <option value="pin">PIN</option>
            <option value="email">Email</option>
            <option value="number">Number</option>
            <option value="link">Link</option>
          </select>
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

<script>
$(document).ready(function(){
    // When Edit button is clicked, fill the modal
    $('.edit-service-btn').on('click', function(){
        var id = $(this).data('id');
        var idacc = $(this).data('idacc');
        var name = $(this).data('name');
        var type = $(this).data('type');
        
        $('#edit_id_service').val(id);
        $('#edit_id_acc_dropdown').val(idacc); // Selects the right account in dropdown
        $('#edit_service_name').val(name);
        $('#edit_service_type').val(type); // Selects the right type in dropdown
    });
});
</script>
<div class="modal fade" id="deleteServiceModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Confirm Delete</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <?= form_open('erp/delete-service'); ?>
      <div class="modal-body">
        <input type="hidden" name="id_service" id="delete_id_service">
        <p>Are you sure you want to delete this service field?</p>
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
    // ... your existing edit button code ...
    // ... your existing dynamic row addition code ...

    // When Delete button is clicked, fill the ID in the modal
    $('.delete-service-btn').on('click', function(){
        var id = $(this).data('id');
        $('#delete_id_service').val(id);
    });
});
</script>