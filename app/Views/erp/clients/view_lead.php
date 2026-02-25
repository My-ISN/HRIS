<?php
/*
  Pastikan variabel $lead sudah didefinisikan di Controller, contoh:
  $data = ['lead' => $lead];
  return view('erp/clients/view_lead', $data);
*/
?>

<div class="modal-header">
    <h5 class="modal-title" id="viewModalLabel">
      <?= lang('Main.xin_view_details'); ?> <?= lang('Dashboard.xin_lead'); ?>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="<?= lang('Main.xin_close'); ?>">
      <span aria-hidden="true">&times;</span>
    </button>
</div>
<div class="modal-body">
  <div class="row">
    <!-- Field: Nama Akun -->
    <div class="col-md-6">
      <div class="form-group">
        <label><?= lang('Invoices.xin_acc_account'); ?></label>
        <input class="form-control" type="text" 
               value="<?= esc($lead['account_name']); ?>" 
               readonly>
      </div>
    </div>
    <!-- Field: Username -->
    <div class="col-md-6">
      <div class="form-group">
        <label><?= lang('Main.dashboard_username'); ?></label>
        <input class="form-control" type="text" 
               value="<?= esc($lead['username']); ?>" 
               readonly>
      </div>
    </div>
    <!-- Field: Email -->
    <div class="col-md-6">
      <div class="form-group">
        <label><?= lang('Main.xin_email'); ?></label>
        <div class="input-group">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
          </div>
          <input class="form-control" type="text" 
                 value="<?= esc($lead['email']); ?>" 
                 readonly>
        </div>
      </div>
    </div>
    <!-- Field: Password (tidak ditampilkan, karena view-only) -->
    <!--
    <div class="col-md-6">
      <div class="form-group">
        <label><?= lang('Login.xin_employee_password'); ?></label>
        <input class="form-control" type="text" 
               value="******" 
               readonly>
      </div>
    </div>
    -->
    <!-- Field: Contact Number -->
    <div class="col-md-6">
      <div class="form-group">
        <label><?= lang('Main.xin_contact_number'); ?></label>
        <input class="form-control" type="text" 
               value="<?= esc($lead['contact_number']); ?>" 
               readonly>
      </div>
    </div>
    <!-- Field: Bank -->
    <div class="col-md-6">
      <div class="form-group">
        <label>Bank</label>
        <input class="form-control" type="text" 
               value="<?= esc($lead['bank']); ?>" 
               readonly>
      </div>
    </div>
    <!-- Field: PIN -->
    <div class="col-md-6">
      <div class="form-group">
        <label>PIN</label>
        <input class="form-control" type="text" 
               value="<?= esc($lead['pin']); ?>" 
               readonly>
      </div>
    </div>
    <!-- Field: Keterangan / Description -->
    <div class="col-md-12">
      <div class="form-group">
        <label><?= lang('Main.xin_description'); ?></label>
        <textarea class="form-control" rows="2" readonly><?= esc($lead['description']); ?></textarea>
      </div>
    </div>
    <!-- Field: Profile Photo (opsional, hanya tampilkan jika ada) -->
    <?php if(!empty($lead['profile_photo'])): ?>
      <div class="col-md-12">
        <div class="form-group">
          <label>Profile Photo</label><br>
          <img 
            src="<?= base_url('uploads/clients/' . $lead['profile_photo']); ?>" 
            alt="Profile Photo" 
            class="img-thumbnail" 
            style="max-width: 200px;">
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal">
      <?= lang('Main.xin_close'); ?>
    </button>
</div>
