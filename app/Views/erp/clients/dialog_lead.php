<div class="modal-header">
  <h5 class="modal-title">
    <?= lang('Dashboard.xin_edit_lead'); ?>
    <span class="font-weight-light"><?= lang('Main.xin_information'); ?></span>
    <br>
    <small class="text-muted"><?= lang('Main.xin_below_required_info'); ?></small>
  </h5>
  <button type="button" class="close" data-dismiss="modal" aria-label="<?= lang('Main.xin_close'); ?>">
    <span aria-hidden="true">×</span>
  </button>
</div>
<?php 
$attributes = array('name' => 'lead_update', 'id' => 'lead_update', 'autocomplete' => 'off');
$hidden = array('_method' => 'EDIT', 'token' => uencode($result['lead_id']));
echo form_open_multipart('erp/clients/update_lead', $attributes, $hidden);
?>
<div class="modal-body">
  <div class="row">
    <!-- Field: Account Name -->
    <div class="col-md-6">
      <div class="form-group">
        <label for="account_name"><?= lang('Invoices.xin_acc_account'); ?> <span class="text-danger">*</span></label>
        <input class="form-control" placeholder="<?= lang('Invoices.xin_acc_account'); ?>" name="account_name" type="text" value="<?= $result['account_name']; ?>">
      </div>
    </div>
    <!-- Field: Username -->
    <div class="col-md-6">
      <div class="form-group">
        <label for="username"><?= lang('Main.dashboard_username'); ?> <span class="text-danger">*</span></label>
        <input class="form-control" placeholder="<?= lang('Main.dashboard_username'); ?>" name="username" type="text" value="<?= $result['username']; ?>">
      </div>
    </div>
    <!-- Field: Password (optional) -->
    <div class="col-md-6">
      <div class="form-group">
        <label for="password"><?= lang('Login.xin_employee_password'); ?></label>
        <input class="form-control" placeholder="<?= lang('Login.xin_employee_password'); ?>" name="password" type="password">
        <small class="text-muted"><?= lang('Main.xin_leave_blank_if_no_change'); ?></small>
      </div>
    </div>
    <!-- Field: No HP -->
    <div class="col-md-6">
      <div class="form-group">
        <label for="no_hp"><?= lang('Main.xin_contact_number'); ?> <span class="text-danger">*</span></label>
        <input class="form-control" placeholder="<?= lang('Main.xin_contact_number'); ?>" name="no_hp" type="text" value="<?= $result['contact_number']; ?>">
      </div>
    </div>
    <!-- Field: Bank -->
    <div class="col-md-6">
      <div class="form-group">
        <label for="bank">Bank</label>
        <input class="form-control" placeholder="Bank" name="bank" type="text" value="<?= $result['bank']; ?>">
      </div>
    </div>
    <!-- Field: PIN -->
    <div class="col-md-6">
      <div class="form-group">
        <label for="pin">PIN</label>
        <input class="form-control" placeholder="PIN" name="pin" type="text" value="<?= $result['pin']; ?>">
      </div>
    </div>
    <!-- Field: Description -->
    <div class="col-md-12">
      <div class="form-group">
        <label for="description"><?= lang('Main.xin_description'); ?></label>
        <textarea class="form-control" placeholder="<?= lang('Main.xin_description'); ?>" name="description" cols="30" rows="3"><?= $result['description']; ?></textarea>
      </div>
    </div>
    <!-- Field: Profile Picture (optional) -->
    <div class="col-md-6">
      <div class="form-group">
        <label for="profile_photo"><?= lang('Main.xin_e_details_profile_picture'); ?></label>
        <div class="custom-file">
          <input type="file" class="custom-file-input" name="file">
          <label class="custom-file-label"><?= lang('Main.xin_choose_file'); ?></label>
          <small><?= lang('Main.xin_company_file_type'); ?></small>
        </div>
        <?php if($result['profile_photo'] != ''): ?>
        <br/>
        <img src="<?= base_url('/uploads/clients/thumb/'.$result['profile_photo']); ?>" alt="profile picture" class="img-thumbnail" style="width:80px;">
        <!-- Simpan nama file lama agar jika tidak diubah, nilai lama tetap tersimpan -->
        <input type="hidden" name="profile_photo_hidden" value="<?= $result['profile_photo']; ?>">
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
  <button type="submit" class="btn btn-primary"><?= lang('Main.xin_update'); ?></button>
</div>
<?php echo form_close(); ?>
<script type="text/javascript">
$(document).ready(function(){
    Ladda.bind('button[type=submit]');
});
</script>
