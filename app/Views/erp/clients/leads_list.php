<?php
use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\ShiftModel;
use App\Models\ConstantsModel;
use App\Models\SystemModel;

$DepartmentModel  = new DepartmentModel();
$DesignationModel = new DesignationModel();
$RolesModel       = new RolesModel();
$UsersModel       = new UsersModel();
$ConstantsModel   = new ConstantsModel();
$ShiftModel       = new ShiftModel();
$SystemModel      = new SystemModel();
$session          = \Config\Services::session();
$usession         = $session->get('sup_username');

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user_info['user_type'] == 'staff') {
    $departments   = $DepartmentModel->where('company_id', $user_info['company_id'])->orderBy('department_id', 'ASC')->findAll();
    $designations  = $DesignationModel->where('company_id', $user_info['company_id'])->orderBy('designation_id', 'ASC')->findAll();
    $office_shifts = $ShiftModel->where('company_id', $user_info['company_id'])->orderBy('office_shift_id', 'ASC')->findAll();
    $leave_types   = $ConstantsModel->where('company_id', $user_info['company_id'])->where('type','leave_type')->orderBy('constants_id', 'ASC')->findAll();
} else {
    $departments   = $DepartmentModel->where('company_id', $usession['sup_user_id'])->orderBy('department_id', 'ASC')->findAll();
    $designations  = $DesignationModel->where('company_id', $usession['sup_user_id'])->orderBy('designation_id', 'ASC')->findAll();
    $office_shifts = $ShiftModel->where('company_id', $usession['sup_user_id'])->orderBy('office_shift_id', 'ASC')->findAll();
    $leave_types   = $ConstantsModel->where('company_id', $usession['sup_user_id'])->where('type','leave_type')->orderBy('constants_id', 'ASC')->findAll();
}

$roles      = $RolesModel->orderBy('role_id', 'ASC')->findAll();
$xin_system = $SystemModel->where('setting_id', 1)->first();
$get_animate = '';
$employee_id = generate_random_employeeid();
?>

<?php if(in_array('leads2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
<div id="accordion">
  <div id="add_form" class="collapse add-form <?php echo $get_animate; ?>" data-parent="#accordion" style="">
    <?php 
      // Gunakan action 'erp/add_lead' dan ID form 'xin-form-add'
      $attributes = ['name' => 'add_lead', 'id' => 'xin-form-add', 'autocomplete' => 'off']; 
      $hidden = ['user_id' => 0];
      echo form_open_multipart('erp/add_lead', $attributes, $hidden); 
    ?>
    <div class="row">
      <div class="col-md-8">
        <div class="card mb-2">
          <div class="card-header">
            <h5><?= lang('Main.xin_add_new'); ?> <?= lang('Dashboard.xin_lead'); ?></h5>
            <div class="card-header-right">
              <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">
                <i data-feather="minus"></i> <?= lang('Main.xin_hide'); ?>
              </a>
            </div>
          </div>
          <div class="card-body">
            <div class="row">
              <!-- Field: Nama Akun -->
              <div class="col-md-6">
                <div class="form-group">
                  <label for="account_name"><?= lang('Invoices.xin_acc_account'); ?> <span class="text-danger">*</span></label>
                  <input class="form-control" placeholder="<?= lang('Invoices.xin_acc_account'); ?>" name="account_name" type="text">
                </div>
              </div>
              <!-- Field: Username -->
              <div class="col-md-6">
                <div class="form-group">
                  <label for="username"><?= lang('Main.dashboard_username'); ?> <span class="text-danger">*</span></label>
                  <input class="form-control" placeholder="<?= lang('Main.dashboard_username'); ?>" name="username" type="text">
                </div>
              </div>
              <!-- Field: Email -->
              <div class="col-md-6">
                <div class="form-group">
                  <label for="email">
                    <?= lang('Main.xin_email');?>
                    <span class="text-danger">*</span> </label>
                  <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-envelope"></i></span></div>
                    <input class="form-control" placeholder="<?= lang('Main.xin_email');?>" name="email" type="text">
                  </div>
                </div>
              </div>
              <!-- Field: Password -->
              <div class="col-md-6">
                <div class="form-group">
                  <label for="password"><?= lang('Login.xin_employee_password'); ?> <span class="text-danger">*</span></label>
                  <input class="form-control" placeholder="<?= lang('Login.xin_employee_password'); ?>" name="password" type="text">
                </div>
              </div>
              <!-- Field: Contact Number -->
              <div class="col-md-6">
                <div class="form-group">
                  <label for="contact_number"><?= lang('Main.xin_contact_number'); ?> <span class="text-danger">*</span></label>
                  <input class="form-control" placeholder="<?= lang('Main.xin_contact_number'); ?>" name="contact_number" type="text">
                </div>
              </div>
              <!-- Field: Bank -->
              <div class="col-md-6">
                <div class="form-group">
                  <label for="bank">Bank</label>
                  <input class="form-control" placeholder="Bank" name="bank" type="text">
                </div>
              </div>
              <!-- Field: PIN -->
              <div class="col-md-6">
                <div class="form-group">
                  <label for="pin">PIN</label>
                  <input class="form-control" placeholder="PIN" name="pin" type="text">
                </div>
              </div>
              <!-- Field: Keterangan -->
              <div class="col-md-6">
                <div class="form-group">
                  <label for="description"><?= lang('Main.xin_description'); ?></label>
                  <textarea class="form-control" placeholder="<?= lang('Main.xin_description'); ?>" name="description"></textarea>
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="reset" class="btn btn-light" data-toggle="collapse" aria-expanded="false">
              <?= lang('Main.xin_reset'); ?>
            </button>
            &nbsp;
            <button type="submit" class="btn btn-primary">
              <?= lang('Main.xin_save'); ?>
            </button>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card">
          <div class="card-header">
            <h5><?= lang('Main.xin_e_details_profile_picture'); ?></h5>
          </div>
          <div class="card-body py-2">
            <div class="row">
              <div class="col-md-12">
                <div class="form-group">
                  <label for="logo"><?= lang('Main.xin_attachment'); ?> <span class="text-danger">*</span></label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" name="file">
                    <label class="custom-file-label"><?= lang('Main.xin_choose_file'); ?></label>
                    <small><?= lang('Main.xin_company_file_type'); ?></small>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?= form_close(); ?>
  </div>
</div>
<?php } ?>

<div class="card user-profile-list">
  <div class="card-header">
    <h5><?= lang('Main.xin_list_all'); ?> <?= lang('Dashboard.xin_leads'); ?></h5>
    <div class="card-header-right">
      <?php if(in_array('leads2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0">
        <i data-feather="plus"></i> <?= lang('Main.xin_add_new'); ?>
      </a>
      <?php } ?>
    </div>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table">
        <thead>
          <tr>
            <th><?= lang('Invoices.xin_acc_account'); ?></th>
            <th><?= lang('Main.xin_description'); ?></th>
            <th><?= lang('Main.dashboard_username'); ?></th>
            <th><?= lang('Main.xin_contact_number'); ?></th>
            <th>Bank</th>
            <th>PIN</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>

  <!-- Modal Edit Data Lead -->
  <div class="modal fade edit-modal-data" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content" id="ajax_edit_modal">
        <!-- Konten form edit akan dimuat melalui AJAX -->
      </div>
    </div>
  </div>

  <!-- Modal View Data Lead -->
  <div class="modal fade view-modal-data" id="viewModal" tabindex="-1" role="dialog" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content" id="ajax_view_modal">
        <!-- Konten detail akan dimuat melalui AJAX -->
      </div>
    </div>
  </div>

</div>
