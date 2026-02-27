<?php
use App\Models\UsersModel;
use App\Models\SystemModel;

$UsersModel       = new UsersModel();
$SystemModel      = new SystemModel();
$session          = \Config\Services::session();
$usession         = $session->get('sup_username');
$user_info        = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$xin_system       = $SystemModel->where('setting_id', 1)->first();
?>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
        <li class="nav-item active">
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
        <h5>Add New Password Entry</h5>
        <div class="card-header-right">
          <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i> Hide</a>
        </div>
      </div>
      
      <?php echo form_open('erp/save-password-entry', ['autocomplete' => 'off']); ?>
      <div class="card-body">
        
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label>Select Account <span class="text-danger">*</span></label>
              <select name="id_acc" id="account_selector" class="form-control" required>
                <option value="">-- Choose an Account --</option>
                <?php foreach($all_accounts as $acc): ?>
                  <option value="<?= $acc['id_acc']; ?>"><?= $acc['name']; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          
          <div class="col-md-6">
            <div class="form-group">
              <label>Description / Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="description" placeholder="e.g. Akun Pribadi, Akun Rental" required>
            </div>
          </div>
        </div>

        <div class="row" id="dynamic_services_container">
            </div>

      </div>
      <div class="card-footer text-right">
        <button type="submit" class="btn btn-primary">Save Password Entry</button>
      </div>
      <?= form_close(); ?>
      
    </div>
  </div>
</div>

<div class="card user-profile-list">
  <div class="card-header">
    <h5>List All Password</h5>
    <div class="card-header-right">
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0">
        <i data-feather="plus"></i> Add New
      </a>
    </div>
  </div>
  
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table_passwords">
        <thead>
          <tr>
            <th>ACCOUNT</th>
            <th>JUMLAH AKUN</th>
          </tr>
        </thead>
        <tbody>
            <?php if(isset($all_accounts) && !empty($all_accounts)): ?>
                <?php foreach($all_accounts as $acc): ?>
                
                <tr onclick="window.location='<?= site_url('erp/password-detail/'.$acc['id_acc']); ?>';" style="cursor: pointer;" title="Click to view details">
                    
                    <td>
                        <strong style="color: #4b4b4b;">
                            <?= strtoupper($acc['name']); ?>
                        </strong>
                    </td>
                    <td>
                        <span class="text-muted"><?= $acc['total_passwords']; ?> akun</span>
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
<script>
$(document).ready(function() {
    $('#account_selector').change(function() {
        var id_acc = $(this).val();
        var container = $('#dynamic_services_container');
        
        // Clear previous fields
        container.empty();
        
        if (id_acc !== '') {
            // Show loading text
            container.append('<div class="col-12"><p class="text-info mt-2"><i class="fas fa-spinner fa-spin"></i> Loading fields...</p></div>');
            
            // Call the database using AJAX
            $.ajax({
                url: "<?= site_url('erp/get-service-fields') ?>/" + id_acc,
                type: "GET",
                dataType: "json",
                success: function(data) {
                    container.empty(); // Remove loading text
                    
                    if(data.length === 0) {
                        container.append('<div class="col-12"><p class="text-danger mt-2">No service fields found for this account. Please add them in the Services tab first.</p></div>');
                    } else {
                        // Loop through the data and create the HTML inputs
                        $.each(data, function(index, service) {
                            var inputType = service.type === 'pin' ? 'password' : service.type; // Treat pin as a password visually
                            
                            var html = '<div class="col-md-6 mt-2">' +
                                         '<div class="form-group">' +
                                           '<label>' + service.name + ' <span class="text-danger">*</span></label>' +
                                           // Note the name attribute is an array using the service ID!
                                           '<input type="' + inputType + '" name="field[' + service.id_service + ']" class="form-control" placeholder="Enter ' + service.name + '" required>' +
                                         '</div>' +
                                       '</div>';
                            container.append(html);
                        });
                    }
                },
                error: function() {
                    container.empty();
                    container.append('<div class="col-12"><p class="text-danger mt-2">Error loading fields. Please check your connection.</p></div>');
                }
            });
        }
    });
});
</script>