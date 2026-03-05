<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\ProjectssModel;
use App\Models\UsersDetailsModel;
use App\Models\DepartmentModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$LanguageModel = new LanguageModel();
$ProjectssModel = new ProjectssModel();
$UsersDetailsModel = new UsersDetailsModel();
$DepartmentModel = new DepartmentModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');
$xin_system = $SystemModel->where('setting_id', 1)->first();
$locale = service('request')->getLocale();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

$get_animate = '';

// [FIX] Correctly assign Company ID based on user type
$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

// [FIX] Get Clients for the Add Project Modal
$all_clients = $UsersModel->where('company_id', $company_id)->where('user_type', 'customer')->findAll();

if ($user_info['user_type'] == 'company') {
  // Jika company: semua staff dan semua departemen
  $staff_info = $UsersModel->where('company_id', $company_id)->where('user_type', 'staff')->findAll();
  $departments = $DepartmentModel->where('company_id', $company_id)->orderBy('department_id', 'ASC')->findAll();

  // [FIX] Calculate projects based on the correct Company ID
  $total_projects = $ProjectssModel->where('company_id', $company_id)->countAllResults();
  $not_started    = $ProjectssModel->where('company_id', $company_id)->where('status', 0)->countAllResults();
  $in_progress    = $ProjectssModel->where('company_id', $company_id)->where('status', 1)->countAllResults();
  $completed      = $ProjectssModel->where('company_id', $company_id)->where('status', 2)->countAllResults();
  $cancelled      = $ProjectssModel->where('company_id', $company_id)->where('status', 3)->countAllResults();
  $hold           = $ProjectssModel->where('company_id', $company_id)->where('status', 4)->countAllResults();

  $projects = $ProjectssModel->where('company_id', $company_id)->orderBy('project_id', 'DESC')->findAll();

} else {
  // Jika staff: hanya 1 departemen dan user di departemen itu saja
  $user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
  $department_id = $user_detail['department_id'] ?? 0;

  // Ambil hanya departemen user
  $departments = [];
  if ($department_id != 0) {
    $department = $DepartmentModel->where('department_id', $department_id)->first();
    if ($department) {
      $departments[] = $department;
    }
  }

  // Ambil staff satu departemen
  $dept_users_details = $UsersDetailsModel->where('department_id', $department_id)->findAll();
  $staff_user_ids = array_column($dept_users_details, 'user_id');

  $staff_info = [];
  if (!empty($staff_user_ids)) {
    $staff_info = $UsersModel->where('company_id', $company_id)
      ->whereIn('user_id', $staff_user_ids)
      ->where('user_type', 'staff')
      ->findAll();
  }

  // 🔍 Filter proyek berdasarkan assigned_to CSV
  $project_user_ids = [$user_info['user_id']];
  if (in_array('project_department', staff_role_resource()) && $department_id != 0) {
    $project_user_ids = $staff_user_ids;
  }

  $projects = [];
  $all_projects = $ProjectssModel->where('company_id', $company_id)->orderBy('project_id', 'DESC')->findAll();
  
  // [FIX] Initialize counters for staff exactly based on what they can see
  $total_projects = 0;
  $not_started = 0;
  $in_progress = 0;
  $completed = 0;
  $cancelled = 0;
  $hold = 0;

  foreach ($all_projects as $proj) {
    $assigned_ids = explode(',', $proj['assigned_to']);
    if (array_intersect($assigned_ids, $project_user_ids)) {
      $projects[] = $proj;
      
      $total_projects++;
      if ($proj['status'] == 0) { $not_started++; }
      else if ($proj['status'] == 1) { $in_progress++; }
      else if ($proj['status'] == 2) { $completed++; }
      else if ($proj['status'] == 3) { $cancelled++; }
      else if ($proj['status'] == 4) { $hold++; }
    }
  }
}

// Untuk tampilan readonly input department name
$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
$department_id = $user_detail['department_id'] ?? 0;
$department = $DepartmentModel->where('department_id', $department_id)->first();
?>

<?php if (in_array('project1', staff_role_resource()) || in_array('projects_calendar', staff_role_resource()) || in_array('projects_sboard', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
  <div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
      <?php if (in_array('project1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item active"> <a href="<?= site_url('erp/projects-list'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-layers"></span>
            <?= "Projects"; ?>
            <div class="text-muted small">
              <?= lang('Main.xin_set_up'); ?>
              <?= "Projects"; ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('projects_calendar', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/projects-calendar'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
            <?= lang('Dashboard.xin_acc_calendar'); ?>
            <div class="text-muted small">
              <?= lang('Projects.xin_projects_calendar'); ?>
            </div>
          </a> </li>
      <?php } ?>
      <?php if (in_array('projects_sboard', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item clickable"> <a href="<?= site_url('erp/projects-scrum-board'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-tasks"></span>
            <?= lang('Dashboard.xin_projects_scrm_board'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_view'); ?>
              <?= lang('Projects.xin_projects_kanban_board'); ?>
            </div>
          </a> </li>
      <?php } ?>
    </ul>
  </div>
  <hr class="border-light m-0 mb-3">
<?php } ?>
<div class="row">
  <div class="col-xl-3 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-success border-feed"> <i class="fas fa-user-tie f-40"></i> </div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10">
                <?= $completed; ?>
              </h2>
              <p class="text-muted m-0">
                <?= lang('Main.xin_total'); ?>
                <span class="text-success f-w-400">
                  <?= lang('Projects.xin_completed'); ?>
                </span>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-primary border-feed"> <i class="fas fa-wallet f-40"></i> </div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10">
                <?= $in_progress; ?>
              </h2>
              <p class="text-muted m-0">
                <?= lang('Main.xin_total'); ?>
                <span class="text-primary f-w-400">
                  <?= lang('Projects.xin_in_progress'); ?>
                </span>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-info border-feed"> <i class="fas fa-sitemap f-40"></i> </div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10">
                <?= $not_started; ?>
              </h2>
              <p class="text-muted m-0">
                <?= lang('Main.xin_total'); ?>
                <span class="text-info f-w-400">
                  <?= lang('Projects.xin_not_started'); ?>
                </span>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card feed-card">
      <div class="card-body p-t-0 p-b-0">
        <div class="row">
          <div class="col-4 bg-danger border-feed"> <i class="fas fa-users f-40"></i> </div>
          <div class="col-8">
            <div class="p-t-25 p-b-25">
              <h2 class="f-w-400 m-b-10">
                <?= $hold; ?>
              </h2>
              <p class="text-muted m-0">
                <?= lang('Main.xin_total'); ?>
                <span class="text-danger f-w-400">
                  <?= lang('Projects.xin_project_hold'); ?>
                </span>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<div class="row">
  <div class="col-xl-12 col-lg-12 filter-bar">
    <nav class="navbar m-b-30 p-10">
      <ul class="nav">
        <li class="nav-item dropdown"> <a class="nav-link text-secondary" href="#" id="bydate" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><strong>All projects</strong></a> </li>
      </ul>
      <div class="nav-item nav-grid f-view"> <span class="m-r-15">
          <?= lang('Projects.xin_view_mode'); ?>
          :</span> <a href="<?= site_url() . 'erp/projects-list'; ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_list_view'); ?>"> <i class="fas fa-list-ul"></i> </a> <a href="<?= site_url() . 'erp/projects-grid'; ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_grid_view'); ?>"> <i class="fas fa-th-large"></i> </a>
        <?php if (in_array('project2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
            <?= lang('Projects.xin_add_project'); ?>
          </a>
        <?php } ?>
      </div>
    </nav>
    <?php if (in_array('project2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <div id="add_form" class="collapse add-form <?= $get_animate; ?>" data-parent="#accordion" style="">
        <?php $attributes = array('name' => 'add_project', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
        <?php $hidden = array('user_id' => 0); ?>
        <?= csrf_field(); ?>
        <?php
        $attributes = array(
          'name' => 'add_project',
          'id' => 'xin-form',
          'autocomplete' => 'off'
        );
        echo form_open('erp/projects/add_project', $attributes, $hidden);
        ?>
        <div class="card mb-2">
          <div id="accordion">
            <div class="card-header">
              <h5>
                <?= lang('Main.xin_add_new'); ?>
                <?= lang('Projects.xin_project'); ?>
              </h5>
              <div class="card-header-right"> <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i>
                  <?= lang('Main.xin_hide'); ?>
                </a> </div>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="title"><?php echo lang('Dashboard.xin_title'); ?> <span class="text-danger">*</span></label>
                    <input class="form-control" name="title" type="text" placeholder="<?php echo lang('Dashboard.xin_title'); ?>">
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label for="department_id"><?php echo lang('Dashboard.xin_department'); ?> <span class="text-danger">*</span></label>
                    <?php if ($user_info['user_type'] == 'company') { ?>
                      <select name="department_id" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Dashboard.xin_department'); ?>">
                        <option value=""></option>
                        <?php foreach ($departments as $d) { ?>
                          <option value="<?= $d['department_id'] ?>"><?= $d['department_name'] ?></option>
                        <?php } ?>
                      </select>
                    <?php } else { ?>
                      <input type="text" class="form-control" value="<?= $departments[0]['department_name'] ?? '-' ?>" readonly>
                      <input type="hidden" name="department_id" value="<?= $departments[0]['department_id'] ?? '' ?>">
                    <?php } ?>
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label for="budget_hours"><?php echo lang('Projects.xin_estimated_hour'); ?></label>
                    <div class="input-group">
                      <input class="form-control" name="budget_hours" type="text" placeholder="<?php echo lang('Projects.xin_estimated_hour'); ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
                    </div>
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label for="priority"><?php echo lang('Projects.xin_p_priority'); ?></label>
                    <select name="priority" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_p_priority'); ?>">
                      <option value="1"><?php echo lang('Projects.xin_highest'); ?></option>
                      <option value="2"><?php echo lang('Projects.xin_high'); ?></option>
                      <option value="3"><?php echo lang('Projects.xin_normal'); ?></option>
                      <option value="4"><?php echo lang('Projects.xin_low'); ?></option>
                    </select>
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label for="start_date"><?php echo lang('Projects.xin_start_date'); ?> <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <input class="form-control date" name="start_date" type="text" placeholder="<?php echo lang('Projects.xin_start_date'); ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                    </div>
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label for="end_date"><?php echo lang('Projects.xin_end_date'); ?> <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <input class="form-control date" name="end_date" type="text" placeholder="<?php echo lang('Projects.xin_end_date'); ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                    </div>
                  </div>
                </div>

                <div class="col-md-6">
                  <div class="form-group">
                    <label for="summary"><?php echo lang('Main.xin_summary'); ?> <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="summary" rows="2" placeholder="<?php echo lang('Main.xin_summary'); ?>"></textarea>
                  </div>
                </div>

                <div class="col-md-6">
                  <div class="form-group">
                    <label for="assigned_to"><?php echo lang('Projects.xin_project_users'); ?></label>
                    <select multiple name="assigned_to[]" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_project_users'); ?>">
                      <option value=""></option>
                      <?php foreach ($staff_info as $staff) { ?>
                        <option value="<?= $staff['user_id'] ?>"><?= $staff['first_name'] . ' ' . $staff['last_name'] ?></option>
                      <?php } ?>
                    </select>
                  </div>
                </div>

                <div class="col-md-12">
                  <div class="form-group">
                    <label for="description"><?php echo lang('Main.xin_description'); ?></label>
                    <textarea class="form-control" name="description" rows="4" placeholder="<?php echo lang('Main.xin_description'); ?>"></textarea>
                  </div>
                </div>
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
        <?= form_close(); ?>
        <?php if (session()->getFlashdata('success')): ?>
          <script>
            $(document).ready(function() {
              toastr.success("<?= session()->getFlashdata('success') ?>");

              const form = $('#xin-form')[0];
              if (form) {
                form.reset();

                // Reset semua select2/select_hrm
                $('select[data-plugin="select_hrm"]').each(function() {
                  $(this).val(null).trigger('change');
                });

                // Reset semua datepicker
                $('.date').each(function() {
                  $(this).datepicker('setDate', null);
                });

                // Reset textarea
                $('textarea').val('');

                // Collapse form
                $('#add_form').collapse('hide');
              }
            });
          </script>
        <?php endif; ?>
      </div>
    <?php } ?>
    <div class="card user-profile-list">
      <div class="card-header">
        <h5>
          <?= lang('Main.xin_list_all'); ?>
          <?= "Projects"; ?>
        </h5>
        <div class="card-header-right"> <a href="<?= site_url() . 'erp/projects-grid'; ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_list_view'); ?>"> <i class="fas fa-th-large"></i> </a>
          <?php if (in_array('project2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
            <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
              <?= lang('Main.xin_add_new'); ?>
            </a>
          <?php } ?>
        </div>
      </div>
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-striped table-bordered" id="xin_table">
            <thead>
              <tr>
                <th><?php echo "Projects"; ?></th>
                <th><?php echo lang('Dashboard.xin_department'); ?></th>
                <th><i class="fa fa-calendar"></i> <?php echo lang('Projects.xin_start_date'); ?></th>
                <th><i class="fa fa-calendar"></i> <?php echo lang('Projects.xin_end_date'); ?></th>
                <th><i class="fa fa-user"></i> <?php echo lang('Projects.xin_project_users'); ?></th>
                <th><?php echo lang('Projects.xin_p_priority'); ?></th>
                <th><?php echo lang('Projects.dashboard_xin_progress'); ?></th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<style>
  .team-grid {
    display: inline-flex;
    align-items: center;
    flex-wrap: nowrap; /* jangan wrap, 3 aja */
    gap: 3px;
  }
  .team-grid-avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    border: 2px solid #fff;
    object-fit: cover;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    flex-shrink: 0;
  }
  .team-hidden { display:none; gap:3px; align-items:center; flex-wrap:nowrap; }
  .team-hidden.open { display:inline-flex; }
  .team-toggle-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #e0e0e0;
    color: #555;
    font-size: 10px;
    font-weight: 600;
    cursor: pointer;
    flex-shrink: 0;
    user-select: none;
    transition: background 0.2s;
  }
  .team-toggle-btn:hover { background: #bdbdbd; }
  #xin_table td:nth-child(5) {
    overflow: visible !important;
    white-space: nowrap;
    vertical-align: middle;
  }
</style>
<script>
function toggleTeam(id, btn) {
  var el = document.getElementById(id);
  if (!el) return;
  if (el.classList.contains('open')) {
    el.classList.remove('open');
    btn.textContent = btn.dataset.count;
  } else {
    el.classList.add('open');
    btn.textContent = '−';
  }
}
</script>

<script>
  $(document).ready(function() {
    const form = $('#xin-form')[0];
    if (form) {
      form.reset();

      // Reset semua select2 / select_hrm termasuk 'Team'
      $('select[data-plugin="select_hrm"]').each(function() {
        $(this).val(null).trigger('change');
      });

      // Atau secara spesifik reset assigned_to[]
      $('select[name="assigned_to[]"]').val(null).trigger('change');

      // Reset semua datepicker
      $('.date').each(function() {
        $(this).datepicker('setDate', null);
      });

      // Collapse form jika perlu
      $('#add_form').collapse('hide');
    }
  });
</script>