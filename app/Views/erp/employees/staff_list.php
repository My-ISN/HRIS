<?php

use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\ShiftModel;
use App\Models\ConstantsModel;
use App\Models\SystemModel;

$DepartmentModel = new DepartmentModel();
$DesignationModel = new DesignationModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$ConstantsModel = new ConstantsModel();
$ShiftModel = new ShiftModel();
$SystemModel = new SystemModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user_info['user_type'] == 'staff') {
  $departments = $DepartmentModel->where('company_id', $user_info['company_id'])->orderBy('department_id', 'ASC')->findAll();
  $designations = $DesignationModel->where('company_id', $user_info['company_id'])->orderBy('designation_id', 'ASC')->findAll();
  $office_shifts = $ShiftModel->where('company_id', $user_info['company_id'])->orderBy('office_shift_id', 'ASC')->findAll();
  $leave_types = $ConstantsModel->where('company_id', $user_info['company_id'])->where('type', 'leave_type')->orderBy('constants_id', 'ASC')->findAll();
  $roles = $RolesModel->where('company_id', $user_info['company_id'])->orderBy('role_id', 'ASC')->findAll();
} else {
  $departments = $DepartmentModel->where('company_id', $usession['sup_user_id'])->orderBy('department_id', 'ASC')->findAll();
  $designations = $DesignationModel->where('company_id', $usession['sup_user_id'])->orderBy('designation_id', 'ASC')->findAll();
  $office_shifts = $ShiftModel->where('company_id', $usession['sup_user_id'])->orderBy('office_shift_id', 'ASC')->findAll();
  $leave_types = $ConstantsModel->where('company_id', $usession['sup_user_id'])->where('type', 'leave_type')->orderBy('constants_id', 'ASC')->findAll();
  $roles = $RolesModel->where('company_id', $usession['sup_user_id'])->orderBy('role_id', 'ASC')->findAll();
}


$xin_system = $SystemModel->where('setting_id', 1)->first();
$employee_id = generate_random_employeeid();
$get_animate = '';
?>
<?php if (in_array('staff2', staff_role_resource()) || in_array('shift1', staff_role_resource()) || in_array('staffexit1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
  <div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
      <?php if (in_array('staff2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item active"> <a href="<?= site_url('erp/staff-list'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-user-friends"></span>
            <?= lang('Dashboard.dashboard_employees'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_set_up'); ?>
              <?= lang('Dashboard.dashboard_employees'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if ($user_info['user_type'] == 'company') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/set-roles'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-user-lock"></span>
            <?= lang('Main.xin_roles_privileges'); ?>
            <div class="text-muted small">
              <?= lang('Dashboard.left_set_roles'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('shift1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/office-shifts'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-clock"></span>
            <?= lang('Dashboard.left_office_shifts'); ?>
            <div class="text-muted small">
              <?= lang('Dashboard.xin_manage_shifts'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('staffexit1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/employee-exit'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-log-out"></span>
            <?= lang('Dashboard.left_employees_exit'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_set_up'); ?>
              <?= lang('Dashboard.left_employees_exit'); ?>
            </div>
          </a> </li>
      <?php } ?>
    </ul>
  </div>
  <hr class="border-light m-0 mb-3">
<?php } ?>
<?php if (in_array('staff3', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
  <div id="accordion">
    <div id="add_form" class="collapse add-form <?php echo $get_animate; ?>" data-parent="#accordion" style="">
      <?php $attributes = array('name' => 'add_employee', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
      <?php $hidden = array('user_id' => 0); ?>
      <?= form_open_multipart('erp/employees/add_employee', $attributes, $hidden); ?>
      <div class="row">
        <div class="col-md-8">
          <div class="card mb-2">
            <div class="card-header">
              <h5>
                <?= lang('Main.xin_add_new'); ?>
                <?= lang('Dashboard.dashboard_employee'); ?>
              </h5>
              <div class="card-header-right"> <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i>
                  <?= lang('Main.xin_hide'); ?>
                </a> </div>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="company_name">
                      <?= lang('Main.xin_employee_first_name'); ?>
                      <span class="text-danger">*</span> </label>
                    <div class="input-group">
                      <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-user"></i></span></div>
                      <input type="text" class="form-control" placeholder="<?= lang('Main.xin_employee_first_name'); ?>" name="first_name">
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="last_name" class="control-label">
                      <?= lang('Main.xin_employee_last_name'); ?>
                      <!-- Tanda wajib dihapus karena tidak wajib -->
                    </label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                      </div>
                      <input type="text" class="form-control" placeholder="<?= lang('Main.xin_employee_last_name'); ?>" name="last_name">
                    </div>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="employee_id">
                      <?= lang('Employees.dashboard_employee_id'); ?>
                    </label>
                    <span class="text-danger">*</span>
                    <input class="form-control" placeholder="<?= lang('Employees.dashboard_employee_id'); ?>" name="employee_id" type="text" value="<?php echo $employee_id; ?>">
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="contact_number">
                      <?= lang('Main.xin_contact_number'); ?>
                    </label>
                    <input class="form-control" placeholder="<?= lang('Main.xin_contact_number'); ?>" name="contact_number" type="text">
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="gender" class="control-label">
                      <?= lang('Main.xin_employee_gender'); ?>
                    </label>
                    <select class="form-control" name="gender" data-plugin="select_hrm" data-placeholder="<?= lang('Main.xin_employee_gender'); ?>">
                      <option value="1">
                        <?= lang('Main.xin_gender_male'); ?>
                      </option>
                      <option value="2">
                        <?= lang('Main.xin_gender_female'); ?>
                      </option>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="email">
                      <?= lang('Main.xin_email'); ?>
                      <span class="text-danger">*</span> </label>
                    <div class="input-group">
                      <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-envelope"></i></span></div>
                      <input class="form-control" placeholder="<?= lang('Main.xin_email'); ?>" name="email" type="text">
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="email">
                      <?= lang('Main.dashboard_username'); ?>
                      <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-user"></i></span></div>
                      <input class="form-control" placeholder="<?= lang('Main.dashboard_username'); ?>" name="username" type="text">
                    </div>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="website">
                      <?= lang('Main.xin_employee_password'); ?>
                      <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-eye-slash"></i></span></div>
                      <input class="form-control" placeholder="<?= lang('Main.xin_employee_password'); ?>" name="password" type="text">
                    </div>
                  </div>
                </div>

                <!-- bagian kontrak pekerjaan -->
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="gender" class="control-label">
                      <?= lang('Main.xin_status_work'); ?>
                    </label>
                    <select class="form-control" name="status_work" data-plugin="select_hrm" data-placeholder="<?= lang('Main.xin_status_work'); ?>">
                      <option value="1">
                        <?= lang('Main.xin_employee_contract'); ?>
                      </option>
                      <option value="2">
                        <?= lang('Main.xin_part_time_employees'); ?>
                      </option>
                      <option value="3">
                        <?= lang('Main.xin_permanent_employees'); ?>
                      </option>
                    </select>
                  </div>
                </div>


                <div class="col-md-4">
                  <div class="form-group">
                    <label for="office_shift_id" class="control-label">
                      <?= lang('Employees.xin_employee_office_shift'); ?>
                    </label>
                    <span class="text-danger">*</span>
                    <select class="form-control" name="office_shift_id" data-plugin="select_hrm" data-placeholder="<?= lang('Employees.xin_employee_office_shift'); ?>">
                      <option value="">
                        <?= lang('Employees.xin_employee_office_shift'); ?>
                      </option>
                      <?php foreach ($office_shifts as $ioffice_shift): ?>
                        <option value="<?= $ioffice_shift['office_shift_id']; ?>">
                          <?= $ioffice_shift['shift_name']; ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="role">
                      <?= lang('Main.xin_employee_role'); ?>
                      <span class="text-danger">*</span></label>
                    <select class="form-control" name="role" data-plugin="select_hrm" data-placeholder="<?= lang('Main.xin_employee_role'); ?>">
                      <option value=""></option>
                      <?php foreach ($roles as $role) { ?>
                        <?php /*?><?php if($iuser[0]->user_role_id==1):?>
                    <option value="<?php echo $role->role_id?>"><?php echo $role->role_name?></option>
                  <?php else:?><?php */ ?>
                        <?php //if($role->role_id!=1):
                        ?>
                        <option value="<?php echo $role['role_id'] ?>"><?php echo $role['role_name'] ?></option>
                        <?php //endif;
                        ?>
                        <?php /*?><?php endif;?><?php */ ?>
                      <?php } ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="department">
                      <?= lang('Dashboard.left_department'); ?>
                    </label>
                    <span class="text-danger">*</span>
                    <select class="form-control" name="department_id" id="department_id" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.left_department'); ?>">
                      <option value="">
                        <?= lang('Dashboard.left_department'); ?>
                      </option>
                      <?php foreach ($departments as $idepartment): ?>
                        <option value="<?= $idepartment['department_id']; ?>">
                          <?= $idepartment['department_name']; ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-6" id="designation_ajax">
                  <div class="form-group">
                    <label for="designation">
                      <?= lang('Dashboard.left_designation'); ?>
                    </label>
                    <span class="text-danger">*</span>
                    <select class="form-control" disabled="disabled" name="designation_id" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.left_designation'); ?>">
                      <option value="">
                        <?= lang('Dashboard.left_designation'); ?>
                      </option>
                    </select>
                  </div>
                </div>
              </div>
              <!-- Baris: Basic Salary & Hourly Rate -->
              <div class="row">
                <!-- Basic Salary (wajib) -->
                <div class="col-sm-4">
                  <div class="form-group">
                    <label>
                      <?= lang('Employees.xin_basic_salary'); ?>
                      <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><?= $xin_system['default_currency']; ?></span>
                      </div>
                      <!-- Input tampilan (format titik) -->
                      <input
                        type="text"
                        class="form-control"
                        id="basic_salary_input"
                        placeholder="<?= lang('Invoices.xin_amount'); ?>">
                    </div>
                    <!-- Hidden input untuk simpan nilai tanpa titik -->
                    <input
                      type="hidden"
                      name="basic_salary"
                      id="basic_salary_raw">
                  </div>
                </div>

                <!-- Hourly Rate (tidak wajib) -->
                <div class="col-sm-4">
                  <div class="form-group">
                    <label>
                      <?= lang('Employees.xin_hourly_rate'); ?>
                      <!-- Tanpa tanda bintang -->
                    </label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><?= $xin_system['default_currency']; ?></span>
                      </div>
                      <!-- Input tampilan (format titik) -->
                      <input
                        type="text"
                        class="form-control"
                        id="hourly_rate_input"
                        placeholder="<?= lang('Invoices.xin_amount'); ?>">
                    </div>
                    <!-- Hidden input untuk simpan nilai tanpa titik -->
                    <input
                      type="hidden"
                      name="hourly_rate"
                      id="hourly_rate_raw">
                  </div>
                </div>
                <div class="col-sm-4">
                  <div class="form-group">
                    <label for="salay_type">
                      <?= lang('Employees.xin_employee_type_wages'); ?>
                      <i class="text-danger">*</i></label>
                    <select name="salay_type" id="salay_type" class="form-control" data-plugin="select_hrm">
                      <option value="1">
                        <?= lang('Membership.xin_per_month'); ?>
                      </option>
                      <?php /*?><option value="2">
                      <?= lang('Membership.xin_per_hour');?>
                      </option><?php */ ?>
                    </select>
                  </div>
                </div>
              </div>
              <div class="form-grup"><label>
                  <?= lang('Dashboard.xin_estimates'); ?>
                  <span class="text-danger">*</span></label>
                <div class="input-group">
                  <input type="text" class="form-control" placeholder="<?= lang('Dashboard.xin_estimates'); ?>" name="worklog">
                </div>
              </div>
              <div class="form-group mt-2">
                <label>Status Target Worklog</label>
                <div class="d-flex align-items-center" style="gap:10px;">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="worklog_active_list" name="worklog_active" value="1">
                    <label class="custom-control-label" for="worklog_active_list">
                      <span id="worklog_active_list_label"><span class="badge badge-secondary">Tidak Aktif</span></span>
                    </label>
                  </div>
                </div>
                <small class="text-muted">Aktifkan jika karyawan ini memiliki target worklog bulanan.</small>

                <!-- Input tanggal aktif sejak -->
                <div id="worklog_since_wrapper_list" class="mt-2" style="display:none;">
                  <label class="mb-1" style="font-size:0.85rem;">Aktif sejak <span class="text-danger">*</span></label>
                  <input type="date" class="form-control form-control-sm" id="worklog_active_since_list"
                    name="worklog_active_since">
                  <small class="text-muted">Ban baru berlaku untuk bulan <strong>setelah</strong> bulan aktif ini.</small>
                </div>

                <script>
                  document.getElementById('worklog_active_list').addEventListener('change', function() {
                    document.getElementById('worklog_active_list_label').innerHTML = this.checked
                      ? '<span class="badge badge-success">Aktif</span>'
                      : '<span class="badge badge-secondary">Tidak Aktif</span>';
                    document.getElementById('worklog_since_wrapper_list').style.display = this.checked ? '' : 'none';
                    if (!this.checked) {
                      document.getElementById('worklog_active_since_list').value = '';
                    } else if (!document.getElementById('worklog_active_since_list').value) {
                      document.getElementById('worklog_active_since_list').value = new Date().toISOString().split('T')[0];
                    }
                  });
                </script>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="false">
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
              <h5>
                <?= lang('Main.xin_e_details_profile_picture'); ?>
              </h5>
            </div>
            <div class="card-body py-2">
              <div class="row">
                <div class="col-md-12">
                  <label for="logo">
                    <?= lang('Main.xin_e_details_profile_picture'); ?>
                    <span class="text-danger">*</span> </label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" name="file">
                    <label class="custom-file-label">
                      <?= lang('Main.xin_choose_file'); ?>
                    </label>
                    <small>
                      <?= lang('Main.xin_company_file_type'); ?>
                    </small>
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
<!-- BULK ACTION BAR -->
<div id="bulk_action_bar" class="alert alert-dark d-flex align-items-center flex-wrap mb-2" style="display:none;position:sticky;top:65px;z-index:998;border-radius:8px;padding:10px 16px;gap:6px;">
  <span class="mr-3"><i class="feather icon-check-square mr-1"></i><strong id="selected_count">0</strong> staff dipilih</span>
  <button class="btn btn-sm btn-warning mr-1" onclick="openBulkModal('role')"><i class="feather icon-shield mr-1"></i>Ubah Role</button>
  <button class="btn btn-sm btn-info mr-1" onclick="openBulkModal('designation')"><i class="feather icon-tag mr-1"></i>Ubah Jabatan</button>
  <button class="btn btn-sm btn-primary mr-1" onclick="openBulkModal('department')"><i class="feather icon-grid mr-1"></i>Ubah Dept</button>
  <button class="btn btn-sm btn-secondary mr-1" onclick="openBulkModal('shift')"><i class="feather icon-clock mr-1"></i>Ubah Shift</button>
  <button class="btn btn-sm btn-success mr-1" onclick="openBulkModal('status')"><i class="feather icon-toggle-left mr-1"></i>Ubah Status</button>
  <button class="btn btn-sm btn-light-danger ml-auto" onclick="clearAllChecks()"><i class="feather icon-x mr-1"></i>Batal</button>
</div>

<!-- BULK MODAL -->
<div class="modal fade" id="bulkModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="bulkModalTitle">Ubah Massal</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <p class="text-muted mb-3">Terapkan ke <strong id="bulk_modal_count">0</strong> staff yang dipilih.</p>
        <div id="bulk_field_wrapper"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_bulk_save" onclick="submitBulkAction()">
          <i class="feather icon-save mr-1"></i>Simpan
        </button>
      </div>
    </div>
  </div>
</div>

<div class="card user-profile-list">
  <div class="card-header">
    <h5>
      <?= lang('Main.xin_list_all'); ?>
      <?= lang('Dashboard.dashboard_employees'); ?>
    </h5>
    <div class="card-header-right"> <a href="<?= site_url() . 'erp/staff-grid'; ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_grid_view'); ?>"> <i class="fas fa-th-large"></i> </a>
      <?php if (in_array('staff3', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
          <?= lang('Main.xin_add_new'); ?>
        </a>
      <?php } ?>
    </div>
  </div>

  <!-- Filter Department + Designation -->
  <div class="card-body pb-0 pt-3 border-bottom">
    <div class="row">
      <div class="col-md-4">
        <div class="form-group mb-2">
          <label class="f-w-500"><i class="feather icon-briefcase mr-1"></i><?= lang('Dashboard.left_department'); ?></label>
          <select id="filter_department" class="form-control" data-plugin="select_hrm" data-placeholder="Semua Department">
            <option value="">Semua Department</option>
            <?php foreach ($departments as $dep): ?>
              <option value="<?= $dep['department_id']; ?>"><?= esc($dep['department_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group mb-2">
          <label class="f-w-500"><i class="feather icon-tag mr-1"></i><?= lang('Dashboard.left_designation'); ?></label>
          <select id="filter_designation" class="form-control" data-plugin="select_hrm" data-placeholder="Semua Jabatan">
            <option value="">Semua Jabatan</option>
            <?php foreach ($designations as $d): ?>
              <option value="<?= $d['designation_id']; ?>" data-dept="<?= $d['department_id'] ?? '' ?>"><?= esc($d['designation_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>
  </div>

  <div class="card-body">
    <?php if (!empty($agen_virtual)): ?>
      <div class="alert alert-info mb-3" style="font-size:13px">
        <strong>Keterangan: ada agen AI <em>virtual</em> yang memakai nama staf berikut.</strong>
        <ul class="mb-1 mt-1">
          <?php foreach ($agen_virtual as $v): ?>
            <li>
              <strong><?= esc($v['nama_staf']) ?></strong>
              — agen virtual <em><?= esc($v['short_name']) ?></em>
              (<?= esc($v['role']) ?>)<span class="badge badge-info ml-1"><?= esc($v['keterangan']) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
        <div>
          Pasangannya bisa diubah di
          <a href="<?= site_url('erp/chart') ?>">Bagan Organisasi → Struktur Agen AI</a>.
          Agen AI hanya nama tampilan: tidak memakai akun, absensi, atau penggajian staf.
        </div>
      </div>
    <?php endif; ?>
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table">
        <thead>
          <tr>
            <th width="40"><input type="checkbox" id="checkAll" title="Pilih Semua"></th>
            <th><?= lang('Main.xin_name'); ?></th>
            <th><?= lang('Dashboard.left_designation'); ?></th>
            <th>Lama Kerja</th>
            <th><?= lang('Dashboard.left_department'); ?></th>
            <th><?= lang('Main.xin_employee_role'); ?></th>
            <!-- <th><?= lang('Main.xin_contact_number'); ?></th> -->
            <th><?= lang('Main.xin_employee_gender'); ?></th>
            <th>Status</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>

<script>
var xin_table;
var activeDesignationId  = '';
var activeDepartmentId   = '';

$(document).ready(function() {

  // Init datatable dengan custom ajax + filter
  xin_table = $('#xin_table').DataTable({
    processing: true,
    serverSide: false,
    autoWidth: false,
    ajax: {
      url: '<?= site_url('erp/employees/employees_list'); ?>',
      type: 'GET',
      data: function(d) {
        d.filter_designation = activeDesignationId;
        d.filter_department  = activeDepartmentId;
      }
    },
    columns: [
      { data: 0, orderable: false, searchable: false },
      { data: 1 },
      { data: 2 },
      { data: 3 },
      { data: 4 },
      { data: 5 },
      { data: 6 },
      { data: 7 },
    ],
    columnDefs: [{ orderable: false, targets: [0, 7] }],
    order: [[1, 'asc']],
    language: { url: '<?= base_url(); ?>/assets/json/en.json' },
    dom: 'Blfrtip',
    buttons: [
      { extend: 'copy', text: '<i class="feather icon-copy"></i>' },
      { extend: 'csv', text: '<i class="feather icon-file-text"></i>' },
      { extend: 'excel', text: '<i class="feather icon-file"></i>' },
      { extend: 'print', text: '<i class="feather icon-printer"></i>' }
    ]
  });

  // Auto-filter: department
  $(document).on('change', '#filter_department', function() {
    activeDepartmentId  = $(this).val();
    activeDesignationId = '';
    // reset designation select2
    if ($('#filter_designation').data('select2')) {
      $('#filter_designation').val(null).trigger('change');
    } else {
      $('#filter_designation').val('');
    }
    xin_table.ajax.reload();
  });

  // Auto-filter: designation (optional, independent)
  $(document).on('change', '#filter_designation', function() {
    activeDesignationId = $(this).val();
    xin_table.ajax.reload();
  });

  // Checkbox: select all
  $('#checkAll').on('change', function() {
    var checked = this.checked;
    $('#xin_staff_table tbody input.row-check, #xin_table tbody input.row-check').each(function() {
      $(this).prop('checked', checked).closest('tr').toggleClass('table-active', checked);
    });
    updateBulkBar();
  });

  // Checkbox: per row (delegated)
  $(document).on('change', 'input.row-check', function() {
    $(this).closest('tr').toggleClass('table-active', this.checked);
    updateBulkBar();
  });

  xin_table.on('draw', function() {
    if (typeof feather !== 'undefined') feather.replace();
    updateBulkBar();
  });

  if (typeof feather !== 'undefined') feather.replace();
});

function updateBulkBar() {
  var count = $('input.row-check:checked').length;
  if (count > 0) {
    $('#selected_count').text(count);
    $('#bulk_action_bar').slideDown(200);
  } else {
    $('#bulk_action_bar').slideUp(200);
    $('#checkAll').prop('checked', false);
  }
}

function clearAllChecks() {
  $('input.row-check').prop('checked', false).closest('tr').removeClass('table-active');
  $('#checkAll').prop('checked', false);
  updateBulkBar();
}

function getSelectedIds() {
  var ids = [];
  $('input.row-check:checked').each(function() { ids.push($(this).val()); });
  return ids;
}

var bulkOptions = {
  role:        { title: 'Ubah Role',       field: <?php echo json_encode(array_map(function($r){ return ['id'=>$r['role_id'],'name'=>$r['role_name']]; }, $roles)); ?> },
  designation: { title: 'Ubah Jabatan',    field: <?php echo json_encode(array_map(function($d){ return ['id'=>$d['designation_id'],'name'=>$d['designation_name']]; }, $designations)); ?> },
  department:  { title: 'Ubah Departemen', field: <?php echo json_encode(array_map(function($d){ return ['id'=>$d['department_id'],'name'=>$d['department_name']]; }, $departments)); ?> },
  shift:       { title: 'Ubah Shift',      field: <?php echo json_encode(array_map(function($s){ return ['id'=>$s['office_shift_id'],'name'=>$s['shift_name']]; }, $office_shifts)); ?> },
  status:      { title: 'Ubah Status',     field: [{id:'1',name:'Aktif'},{id:'0',name:'Nonaktif'}] }
};
var bulkField = '';

function openBulkModal(field) {
  var ids = getSelectedIds();
  if (!ids.length) return;
  bulkField = field;
  var cfg = bulkOptions[field];
  $('#bulkModalTitle').text(cfg.title);
  $('#bulk_modal_count').text(ids.length);
  var opts = '<option value="">— Pilih —</option>';
  cfg.field.forEach(function(o) { opts += '<option value="'+o.id+'">'+o.name+'</option>'; });
  $('#bulk_field_wrapper').html('<select class="form-control" id="bulk_value">'+opts+'</select>');
  $('#bulkModal').modal('show');
}

function submitBulkAction() {
  var ids = getSelectedIds();
  var val = $('#bulk_value').val();
  if (!val) { toastr.warning('Pilih nilai terlebih dahulu'); return; }
  $('#btn_bulk_save').prop('disabled', true).html('<i class="feather icon-loader mr-1"></i>Menyimpan...');
  var csrfName = '<?= csrf_token() ?>';
  var postData = { user_ids: ids, field: bulkField, value: val };
  postData[csrfName] = '<?= csrf_hash() ?>';
  $.ajax({
    type: 'POST',
    url: '<?= site_url('erp/employees/bulk_update') ?>',
    data: postData,
    dataType: 'json',
    success: function(res) {
      if (res.error) { toastr.error(res.error); }
      else {
        toastr.success(res.result || 'Berhasil diperbarui');
        $('#bulkModal').modal('hide');
        clearAllChecks();
        xin_table.ajax.reload(null, false);
      }
    },
    error: function() { toastr.error('Terjadi kesalahan'); },
    complete: function() { $('#btn_bulk_save').prop('disabled', false).html('<i class="feather icon-save mr-1"></i>Simpan'); }
  });
}
</script>


<script>
  // Fungsi memisahkan setiap 3 digit dengan titik
  function formatNumberWithDots(value) {
    // Hapus semua karakter non-digit
    let onlyDigits = value.replace(/\D/g, '');
    if (!onlyDigits) return ''; // kalau kosong
    // Sisipkan titik setiap 3 digit
    return onlyDigits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  // BASIC SALARY
  const bsInput = document.getElementById('basic_salary_input');
  const bsRaw = document.getElementById('basic_salary_raw');

  bsInput.addEventListener('input', function(e) {
    // Nilai tanpa titik
    let unformatted = this.value.replace(/\D/g, '');
    // Tampilkan dengan titik
    this.value = formatNumberWithDots(this.value);
    // Simpan di hidden input
    bsRaw.value = unformatted;
  });

  // HOURLY RATE
  const hrInput = document.getElementById('hourly_rate_input');
  const hrRaw = document.getElementById('hourly_rate_raw');

  hrInput.addEventListener('input', function(e) {
    let unformatted = this.value.replace(/\D/g, '');
    this.value = formatNumberWithDots(this.value);
    hrRaw.value = unformatted;
  });
</script>
<style>
/* Fix Task #5970 & smooth scroll: single horizontal scroll container, avoid nested overflow-y scroll trapping */
.box-datatable.table-responsive {
  overflow-x: auto !important;
  overflow-y: visible !important;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior-y: auto;
  width: 100%;
}
#xin_table_wrapper {
  width: 100%;
  overflow: visible;
}
#xin_table {
  width: 100% !important;
}
.user-profile-list table tbody tr {
  contain: layout style;
}
@media (max-width: 991.98px) {
  .box-datatable {
    border-radius: 8px;
    box-shadow: inset -4px 0 6px -4px rgba(0,0,0,0.08);
  }
  #xin_table {
    min-width: 760px;
  }
  #xin_table th, #xin_table td {
    white-space: nowrap;
    padding: 8px 10px !important;
    font-size: 13px;
  }
}
</style>
