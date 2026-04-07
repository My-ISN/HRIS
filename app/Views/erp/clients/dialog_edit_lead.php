<?php 
helper('form'); 
echo form_open_multipart('erp/update_lead', [
    'name'         => 'edit_lead', 
    'id'           => 'xin-form-edit', 
    'autocomplete' => 'off'
], ['token' => uencode($lead['lead_id']), 'type' => 'edit_record']);
?>
<div class="modal-header">
    <h5 class="modal-title" id="editModalLabel"><?= lang('Main.xin_edit'); ?> <?= lang('Dashboard.xin_lead'); ?></h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="<?= lang('Main.xin_close'); ?>">
      <span aria-hidden="true">&times;</span>
    </button>
</div>
<div class="modal-body">
  <div class="row">
    <!-- Field: Nama Akun -->
    <div class="col-md-6">
      <div class="form-group">
        <label><?= lang('Invoices.xin_acc_account'); ?> <span class="text-danger">*</span></label>
        <input class="form-control" name="account_name" type="text" value="<?= set_value('account_name', $lead['account_name']); ?>">
      </div>
    </div>
    <!-- Field: Username -->
    <div class="col-md-6">
      <div class="form-group">
        <label><?= lang('Main.dashboard_username'); ?> <span class="text-danger">*</span></label>
        <input class="form-control" name="username" type="text" value="<?= set_value('username', $lead['username']); ?>">
      </div>
    </div>
    <!-- Field: Email -->
    <div class="col-md-6">
      <div class="form-group">
        <label><?= lang('Main.xin_email'); ?> <span class="text-danger">*</span></label>
        <div class="input-group">
          <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-envelope"></i></span></div>
          <input class="form-control" name="email" type="text" value="<?= set_value('email', $lead['email']); ?>">
        </div>
      </div>
    </div>
    <!-- Field: Password -->
    <div class="col-md-6">
      <div class="form-group">
        <label><?= lang('Login.xin_employee_password'); ?></label>
        <input class="form-control" name="password" type="text" placeholder="<?= lang('Login.xin_employee_password'); ?>">
      </div>
    </div>
    <!-- Field: Contact Number -->
    <div class="col-md-6">
      <div class="form-group">
        <label><?= lang('Main.xin_contact_number'); ?> <span class="text-danger">*</span></label>
        <input class="form-control" name="contact_number" type="text" value="<?= set_value('contact_number', $lead['contact_number']); ?>">
      </div>
    </div>
    <!-- Field: Bank -->
    <div class="col-md-6">
      <div class="form-group">
        <label>Bank</label>
        <input class="form-control" name="bank" type="text" value="<?= set_value('bank', $lead['bank']); ?>">
      </div>
    </div>
    <!-- Field: PIN -->
    <div class="col-md-6">
      <div class="form-group">
        <label>PIN</label>
        <input class="form-control" name="pin" type="text" value="<?= set_value('pin', $lead['pin']); ?>">
      </div>
    </div>
    <!-- Field: Keterangan -->
    <div class="col-md-12">
      <div class="form-group">
        <label><?= lang('Main.xin_description'); ?></label>
        <textarea class="form-control" name="description"><?= set_value('description', $lead['description']); ?></textarea>
      </div>
    </div>
    <!-- Field: Attachment / Profile Photo -->
    <div class="col-md-12">
      <div class="form-group">
        <label><?= lang('Main.xin_attachment'); ?></label>
        <div class="custom-file">
          <input type="file" class="custom-file-input" name="file">
          <label class="custom-file-label"><?= lang('Main.xin_choose_file'); ?></label>
          <small><?= lang('Main.xin_company_file_type'); ?></small>
        </div>
        <!-- Field hidden untuk menyimpan nama file lama -->
        <input type="hidden" name="profile_photo_hidden" value="<?= $lead['profile_photo']; ?>">
      </div>
    </div>
  </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
    <button type="submit" class="btn btn-primary"><?= lang('Main.xin_save'); ?></button>
</div>
<?= form_close(); ?>
