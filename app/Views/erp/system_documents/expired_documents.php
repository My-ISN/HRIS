<?php
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;

$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
<?php if(in_array('file1',staff_role_resource()) || in_array('officialfile1',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if(in_array('file1',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/upload-files');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-file-invoice"></span>
      <?= lang('Employees.xin_general_documents');?>
      <div class="text-muted small">
        <?= lang('Main.xin_add');?>
        <?= lang('Dashboard.xin_files');?>
      </div>
      </a> </li>
    <?php } ?>  
    <?php if(in_array('officialfile1',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/official-documents');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-file-code"></span>
      <?= lang('Employees.xin_official_documents');?>
      <div class="text-muted small">
        <?= lang('Main.xin_add');?>
        <?= lang('Employees.xin_official_documents');?>
      </div>
      </a> </li>
   <?php } ?>
   <li class="nav-item active"> <a href="<?= site_url('erp/expired-documents'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-calendar-times"></span>
      <?= lang('Employees.xin_expired_documents'); ?>
      <div class="text-muted small">
        <?= lang('Employees.xin_expired_documents'); ?>
        <?= lang('Main.xin_list_all'); ?>
      </div>
    </a> </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<?php } ?>

<div class="card user-profile-list">
  <div class="card-header">
    <h5>
      <?= lang('Main.xin_list_all');?>
      <?= lang('Employees.xin_expired_documents');?>
    </h5>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table_document">
        <thead>
          <tr>
            <th><?= lang('Employees.xin_document_type');?></th>
            <th><?= lang('Employees.xin_license_name');?></th>
            <th><?= lang('Employees.xin_license_number');?></th>
            <th><i class="fa fa-calendar"></i> <?= lang('Employees.xin_document_doe');?></th>
            <th><i class="fa fa-file"></i> <?= lang('Employees.xin_document_file');?></th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>
<?= view('erp/system_documents/viewer_modal'); ?>
