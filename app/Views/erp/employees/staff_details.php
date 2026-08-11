<?php

use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\ShiftModel;
use App\Models\SystemModel;
use App\Models\CountryModel;
use App\Models\ConstantsModel;
use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\StaffdetailsModel;
use App\Models\Moduleattributes;
use App\Models\Moduleattributesval;
use App\Models\Moduleattributesvalsel;
use CodeIgniter\HTTP\RequestInterface;
//$encrypter = \Config\Services::encrypter();
$ShiftModel = new ShiftModel();
$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$CountryModel = new CountryModel();
$ConstantsModel = new ConstantsModel();
$DepartmentModel = new DepartmentModel();
$DesignationModel = new DesignationModel();
$StaffdetailsModel = new StaffdetailsModel();
$Moduleattributes = new Moduleattributes();
$Moduleattributesval = new Moduleattributesval();
$Moduleattributesvalsel = new Moduleattributesvalsel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
///
$segment_id = $request->uri->getSegment(3);
$user_id = udecode($segment_id);
$result = $UsersModel->where('user_id', $user_id)->first();
if (!$result) {
  $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
  return redirect()->to(site_url('erp/desk'));
}
$employee_detail = $StaffdetailsModel->where('user_id', $result['user_id'])->first();
if (!$employee_detail) {
  $employee_detail = [
    'department_id' => 0,
    'designation_id' => 0,
    'office_shift_id' => 0,
    'date_of_joining' => '',
    'date_of_leaving' => '',
    'basic_salary' => 0,
    'hourly_rate' => 0,
    'salay_type' => 0,
    'worklog' => 0,
    'worklog_active' => 0,
    'status_work' => 1,
    'leave_categories' => '',
    'role_description' => ''
  ];
}

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user_info['user_type'] == 'staff') {
  $departments = $DepartmentModel->where('company_id', $user_info['company_id'])->orderBy('department_id', 'ASC')->findAll();
  $designations = $DesignationModel->where('company_id', $user_info['company_id'])->where('department_id', $employee_detail['department_id'])->orderBy('designation_id', 'ASC')->findAll();
  $office_shifts = $ShiftModel->where('company_id', $user_info['company_id'])->orderBy('office_shift_id', 'ASC')->findAll();
  $leave_types = $ConstantsModel->where('company_id', $user_info['company_id'])->where('type', 'leave_type')->orderBy('constants_id', 'ASC')->findAll();
  $roles = $RolesModel->where('company_id', $user_info['company_id'])->orderBy('role_id', 'ASC')->findAll();
  $leave_types = $ConstantsModel->where('company_id', $user_info['company_id'])->where('type', 'leave_type')->orderBy('constants_id', 'ASC')->findAll();
  $company_id = $user_info['company_id'];
} else {
  $departments = $DepartmentModel->where('company_id', $usession['sup_user_id'])->orderBy('department_id', 'ASC')->findAll();
  $designations = $DesignationModel->where('company_id', $usession['sup_user_id'])->orderBy('designation_id', 'ASC')->findAll();
  $office_shifts = $ShiftModel->where('company_id', $usession['sup_user_id'])->orderBy('office_shift_id', 'ASC')->findAll();
  $leave_types = $ConstantsModel->where('company_id', $usession['sup_user_id'])->where('type', 'leave_type')->orderBy('constants_id', 'ASC')->findAll();
  $roles = $RolesModel->where('company_id', $usession['sup_user_id'])->orderBy('role_id', 'ASC')->findAll();
  $leave_types = $ConstantsModel->where('company_id', $usession['sup_user_id'])->where('type', 'leave_type')->orderBy('constants_id', 'ASC')->findAll();
  $company_id = $usession['sup_user_id'];
}

$all_countries = $CountryModel->orderBy('country_id', 'ASC')->findAll();
$religion = $ConstantsModel->where('type', 'religion')->orderBy('constants_id', 'ASC')->findAll();

$selected_shift = $ShiftModel->where('office_shift_id', $employee_detail['office_shift_id'])->first();
$xin_system = erp_company_settings();
// department head
$idepartment = $DepartmentModel->where('department_id', $employee_detail['department_id'])->first();
$dep_user = $idepartment ? $UsersModel->where('user_id', $idepartment['department_head'])->first() : null;
// user designation
$idesignations = $DesignationModel->where('designation_id', $employee_detail['designation_id'])->first();
$get_animate = '';
//contract custom fields
$count_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 5)->orderBy('custom_field_id', 'ASC')->countAllResults();
$module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 5)->orderBy('custom_field_id', 'ASC')->findAll();
//basic info custom fields
$bcount_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 8)->orderBy('custom_field_id', 'ASC')->countAllResults();
$bmodule_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 8)->orderBy('custom_field_id', 'ASC')->findAll();
//personal info custom fields
$ccount_module_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 9)->orderBy('custom_field_id', 'ASC')->countAllResults();
$cmodule_attributes = $Moduleattributes->where('company_id', $company_id)->where('module_id', 9)->orderBy('custom_field_id', 'ASC')->findAll();

// Query Courier Deliveries (Rent Plan) for this staff member
$db = \Config\Database::connect();
$courier_deliveries = [];
$total_deliveries_count = 0;
$monthly_delivery_summary = [];

if ($db->tableExists('ci_rentals')) {
    $courier_deliveries = $db->table('ci_rentals')
        ->where('kurir_id', $user_id)
        ->orderBy('rental_id', 'DESC')
        ->get()->getResultArray();
    
    $total_deliveries_count = count($courier_deliveries);

    foreach ($courier_deliveries as &$del) {
        $date_str = !empty($del['created_at']) ? $del['created_at'] : (!empty($del['rental_date']) ? $del['rental_date'] : (!empty($del['start_date']) ? $del['start_date'] : ''));
        $m_key = !empty($date_str) ? date('Y-m', strtotime($date_str)) : 'Lainnya';
        $m_label = !empty($date_str) ? date('F Y', strtotime($date_str)) : 'Lainnya';

        $del['computed_ongkir'] = floatval($del['biaya_kirim'] ?? $del['ongkir'] ?? $del['shipping_amount'] ?? $del['shipping_cost'] ?? 0);
        $del['month_key'] = $m_key;

        if (!isset($monthly_delivery_summary[$m_key])) {
            $monthly_delivery_summary[$m_key] = [
                'key'          => $m_key,
                'label'        => $m_label,
                'count'        => 0,
                'total_ongkir' => 0
            ];
        }

        $monthly_delivery_summary[$m_key]['count']++;
        $monthly_delivery_summary[$m_key]['total_ongkir'] += $del['computed_ongkir'];
    }
    unset($del);
}
?>
<?php if ($result['is_active'] == '0'): $_status = '<span class="badge badge-light-danger">' . lang('Main.xin_employees_inactive') . '</span>';
endif; ?>
<?php if ($result['is_active'] == '1'): $_status = '<span class="badge badge-light-success">' . lang('Main.xin_employees_active') . '</span>';
endif; ?>

<div class="row">
  <!-- [] start -->
  <div class="col-lg-4">
    <div class="card user-card user-card-1">
      <div class="card-body pb-0">
        <div class="float-right">
          <?= $_status ?>
        </div>
        <div class="media user-about-block align-items-center mt-0 mb-3">
          <div class="position-relative d-inline-block"> <?php
$_pfp     = trim($result['profile_photo'] ?? '');
$_pfp_bad = empty($_pfp) || $_pfp === 'default.png' || $_pfp === 'default/perbaiki_profilmu2.jpg';
$_pfp_fb  = 'https://ui-avatars.com/api/?name=' . urlencode($result['first_name'] . ' ' . $result['last_name']) . '&background=random&color=fff&rounded=true&size=80';

if ($_pfp_bad) {
    $_pfp_url = $_pfp_fb;
} else if (stripos($_pfp, 'http') === 0) {
    $_pfp_url = $_pfp;
} else {
    $is_customer = ($result['user_type'] === 'customer');
    $folder_thumb = $is_customer ? 'clients/thumb/' : 'users/thumb/';
    $folder_orig  = $is_customer ? 'clients/' : 'users/';

    if (file_exists(FCPATH . 'uploads/' . $folder_thumb . $_pfp)) {
        $_pfp_url = base_url('uploads/' . $folder_thumb . $_pfp);
    } else if (file_exists(FCPATH . 'uploads/' . $folder_orig . $_pfp)) {
        $_pfp_url = base_url('uploads/' . $folder_orig . $_pfp);
    } else {
        $_pfp_url = $_pfp_fb;
    }
}
?>
<img class="img-radius img-fluid wid-80"
     src="<?= $_pfp_bad ? $_pfp_fb : $_pfp_url ?>"
     alt="<?= $result['first_name'] . ' ' . $result['last_name']; ?>"
     onerror="this.onerror=null;this.src='<?= $_pfp_fb ?>'">
            <div class="certificated-badge"> <i class="fas fa-certificate text-primary bg-icon"></i> <i class="fas fa-check front-icon text-white"></i> </div>
          </div>
          <div class="media-body ml-3">
            <h6 class="mb-1">
              <?= $result['first_name'] . ' ' . $result['last_name']; ?>
            </h6>
            <p class="mb-0 text-muted">
              <?= $idesignations ? $idesignations['designation_name'] : '---'; ?>
            </p>
          </div>
        </div>
      </div>
      <ul class="list-group list-group-flush mb-3">
        <li class="list-group-item"> <span class="f-w-500"><i class="feather icon-user m-r-10"></i>
            <?= lang('Employees.xin_manager'); ?>
            <i class="fas fa-question-circle" data-toggle="tooltip" title="Department Head"></i></span> <a href="#" class="float-right text-body">
            <?= $dep_user ? $dep_user['first_name'] . ' ' . $dep_user['last_name'] : '---'; ?>
          </a> </li>
        <li class="list-group-item border-bottom-0"> <span class="f-w-500"><i class="feather icon-mail m-r-10"></i>
            <?= lang('Main.xin_email'); ?>
          </span> <span class="float-right">
            <?= $result['email']; ?>
          </span> </li>
      </ul>
      <div class="nav flex-column nav-pills list-group list-group-flush list-pills" id="user-set-tab" role="tablist" aria-orientation="vertical">
        <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action active" id="user-set-salary-tab" data-toggle="pill" href="#user-set-salary" role="tab" aria-controls="user-set-salary" aria-selected="false"> <span class="f-w-500"><i class="feather icon-lock m-r-10 h5 "></i>
              <?= lang('Employees.xin_contract'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-basicinfo-tab" data-toggle="pill" href="#user-set-basicinfo" role="tab" aria-controls="user-set-basicinfo" aria-selected="false"> <span class="f-w-500"><i class="feather icon-file-text m-r-10 h5 "></i>
              <?= lang('Main.xin_employee_basic_title'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-information-tab" data-toggle="pill" href="#user-set-information" role="tab" aria-controls="user-set-information" aria-selected="false"> <span class="f-w-500"><i class="feather icon-user m-r-10 h5 "></i>
              <?= lang('Main.xin_personal_info'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff_exp1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-experience-tab" data-toggle="pill" href="#user-set-experience" role="tab" aria-controls="user-set-experience" aria-selected="false"> <span class="f-w-500"><i class="feather icon-award m-r-10 h5 "></i>
              <?= lang('Employees.xin_work_experience'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff_edu1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-education-tab" data-toggle="pill" href="#user-set-education" role="tab" aria-controls="user-set-education" aria-selected="false"> <span class="f-w-500"><i class="feather icon-book m-r-10 h5 "></i>
              <?= lang('Employees.xin_education'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company' || $usession['sup_user_id'] == $user_id) { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-dc-tab" data-toggle="pill" href="#user-set-dc" role="tab" aria-controls="user-set-dc" aria-selected="false"> <span class="f-w-500"><i class="feather icon-edit-2 m-r-10 h5 "></i>
              Tanda Tangan Kontrak
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff_fam1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-family-tab" data-toggle="pill" href="#user-set-family" role="tab" aria-controls="user-set-family" aria-selected="false"> <span class="f-w-500"><i class="feather icon-users m-r-10 h5 "></i>
              <?= lang('Employees.xin_family_info'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff_borrow1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-borrowing-tab" data-toggle="pill" href="#user-set-borrowing" role="tab" aria-controls="user-set-borrowing" aria-selected="false"> <span class="f-w-500"><i class="feather icon-command m-r-10 h5 "></i>
              <?= lang('Employees.xin_borrowing_goods'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-picture-tab" data-toggle="pill" href="#user-set-picture" role="tab" aria-controls="user-set-picture" aria-selected="false"> <span class="f-w-500"><i class="feather icon-image m-r-10 h5 "></i>
              <?= lang('Main.xin_e_details_profile_picture'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-account-tab" data-toggle="pill" href="#user-set-account" role="tab" aria-controls="user-set-account" aria-selected="false"> <span class="f-w-500"><i class="feather icon-book m-r-10 h5 "></i>
              <?= lang('Main.xin_account_info'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-document-tab" data-toggle="pill" href="#user-set-document" role="tab" aria-controls="user-set-document" aria-selected="false"> <span class="f-w-500"><i class="feather icon-file-plus m-r-10 h5 "></i>
              <?= lang('Employees.xin_documents'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-agenda-tab" data-toggle="pill" href="#user-set-agenda" role="tab" aria-controls="user-set-agenda" aria-selected="false"> <span class="f-w-500"><i class="feather icon-package m-r-10 h5 "></i>
              <?= lang('Employees.xin_timesheet_agenda'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
        <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a class="nav-link list-group-item list-group-item-action" id="user-set-password-tab" data-toggle="pill" href="#user-set-password" role="tab" aria-controls="user-set-password" aria-selected="false"> <span class="f-w-500"><i class="feather icon-shield m-r-10 h5 "></i>
              <?= lang('Main.header_change_password'); ?>
            </span> <span class="float-right"><i class="feather icon-chevron-right"></i></span> </a>
        <?php } ?>
      </div>
    </div>
  </div>
  <input type="hidden" id="user_id" value="<?= udecode($segment_id); ?>" />
  <div class="col-lg-8">
    <div class="tab-content" id="user-set-tabContent">
      <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade active show" id="user-set-salary" role="tabpanel" aria-labelledby="user-set-salary-tab">
          <div class="alert alert-info alert-dismissible" role="alert">
            <h5 class="alert-heading"><i class="feather icon-alert-circle mr-2"></i>
              <?= lang('Employees.xin_contract_option'); ?>
            </h5>
            <p class="mb-0">
              <?= lang('Employees.xin_define_salary_options'); ?>
            </p>
          </div>
          <div class="card">
            <div class="card-header">
              <h5><i data-feather="lock" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Employees.xin_set_contract'); ?>
                </span></h5>
            </div>
            <div class="card-body">
              <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
                <li class="nav-item"> <a class="nav-link active" id="pills-contract-tab" data-toggle="pill" href="#pills-contract" role="tab" aria-controls="pills-contract" aria-selected="true">
                    <?= lang('Employees.xin_contract'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-allowances-tab" data-toggle="pill" href="#pills-allowances" role="tab" aria-controls="pills-allowances" aria-selected="false">
                    <?= lang('Employees.xin_allowances'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-commissions-tab" data-toggle="pill" href="#pills-commissions" role="tab" aria-controls="pills-commissions" aria-selected="false">
                    <?= lang('Employees.xin_commissions'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-statutory-tab" data-toggle="pill" href="#pills-statutory" role="tab" aria-controls="pills-statutory" aria-selected="false">
                    <?= lang('Employees.xin_satatutory_deductions'); ?>
                  </a> </li>
                <li class="nav-item">
                  <a class="nav-link" id="pills-optional-tab" data-toggle="pill" href="#pills-optional" role="tab" aria-controls="pills-optional" aria-selected="false">
                    <?= lang('potongan.potongan'); ?>
                  </a>
                </li>
                <li class="nav-item"> <a class="nav-link" id="pills-reimbursements-tab" data-toggle="pill" href="#pills-reimbursements" role="tab" aria-controls="pills-reimbursements" aria-selected="false">
                    <?= lang('Employees.xin_reimbursements'); ?>
                  </a> </li>
                <?php if ($total_deliveries_count > 0): ?>
                  <li class="nav-item">
                    <a class="nav-link" id="pills-courier-deliveries-tab" data-toggle="pill" href="#pills-courier-deliveries" role="tab" aria-controls="pills-courier-deliveries" aria-selected="false">
                      <i class="feather icon-truck mr-1 text-primary"></i> Pengiriman Laptop (<?= $total_deliveries_count ?>)
                    </a>
                  </li>
                <?php endif; ?>
              </ul>
              <div class="tab-content" id="pills-tabContent">
                <div class="tab-pane fade active show" id="pills-contract" role="tabpanel" aria-labelledby="pills-contract-tab">
                  <?php $attributes = array('name' => 'update_contract', 'id' => 'update_contract', 'autocomplete' => 'off'); ?>
                  <?php $hidden = array('token' => $segment_id); ?>
                  <?= form_open('erp/employees/update_contract_info', $attributes, $hidden); ?>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label>
                            <?= lang('Employees.xin_contract_date'); ?>
                            <span class="text-danger">*</span></label>
                          <div class="input-group">
                            <input type="text" class="form-control date" name="contract_date" placeholder="<?= lang('Employees.xin_contract_date'); ?>" value="<?= $employee_detail['date_of_joining']; ?>">
                            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="row">
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label for="department">
                            <?= lang('Dashboard.left_department'); ?> <span class="text-danger">*</span>
                          </label>

                          <select class="form-control" name="department_id" id="department_id" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.left_department'); ?>">
                            <option value="">
                              <?= lang('Dashboard.left_department'); ?>
                            </option>
                            <?php foreach ($departments as $idepartment): ?>
                              <option value="<?= $idepartment['department_id']; ?>" <?php if ($employee_detail['department_id'] == $idepartment['department_id']): ?> selected="selected" <?php endif; ?>>
                                <?= $idepartment['department_name']; ?>
                              </option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-sm-6" id="designation_ajax">
                        <div class="form-group">
                          <label for="designation">
                            <?= lang('Dashboard.left_designation'); ?>
                          </label>
                          <span class="text-danger">*</span>
                          <select class="form-control" name="designation_id" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.left_designation'); ?>">
                            <?php foreach ($designations as $idesignation): ?>
                              <option value="<?= $idesignation['designation_id']; ?>" <?php if ($employee_detail['designation_id'] == $idesignation['designation_id']): ?> selected="selected" <?php endif; ?>>
                                <?= $idesignation['designation_name']; ?>
                              </option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label><?= lang('Dashboard.xin_estimates'); ?> <span class="text-danger">*</span></label>
                          <?php
                          // ── Hitung saran worklog otomatis ──────────────────────────
                          $saran_worklog  = 0;
                          $saran_detail   = '';
                          $saran_event_count = 0;
                          $saran_hari_kerja  = 0;

                          // 1. Hitung total event untuk designation staff ini (events = template tugas rutin)
                          $EventsModel2 = new \App\Models\EventsModel();
                          $company_id_ev = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
                          $events_designation = $EventsModel2
                              ->where('company_id', $company_id_ev)
                              ->where('designation_id', $employee_detail['designation_id'])
                              ->findAll();
                          $saran_event_count = count($events_designation);

                          // 2. Hitung hari kerja aktif dari shift staff ini di bulan ini
                          if ($selected_shift) {
                              $day_fields = [
                                  'monday'    => 'monday_in_time',
                                  'tuesday'   => 'tuesday_in_time',
                                  'wednesday' => 'wednesday_in_time',
                                  'thursday'  => 'thursday_in_time',
                                  'friday'    => 'friday_in_time',
                                  'saturday'  => 'saturday_in_time',
                                  'sunday'    => 'sunday_in_time',
                              ];
                              // Cek hari mana yang aktif (ada jam masuk)
                              $active_days = [];
                              $day_map = [
                                  'monday'=>1,'tuesday'=>2,'wednesday'=>3,
                                  'thursday'=>4,'friday'=>5,'saturday'=>6,'sunday'=>0
                              ];
                              foreach ($day_fields as $day => $field) {
                                  if (!empty($selected_shift[$field]) && $selected_shift[$field] !== '00:00:00' && $selected_shift[$field] !== null) {
                                      $active_days[] = $day_map[$day];
                                  }
                              }
                              // Hitung berapa hari aktif di bulan ini
                              $year  = (int)date('Y');
                              $month = (int)date('m');
                              $days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
                              for ($d = 1; $d <= $days_in_month; $d++) {
                                  $dow = (int)date('w', mktime(0,0,0,$month,$d,$year));
                                  if (in_array($dow, $active_days)) $saran_hari_kerja++;
                              }
                          }

                          // 3. Total saran = event_count × hari_kerja
                          if ($saran_event_count > 0 && $saran_hari_kerja > 0) {
                              $saran_worklog = $saran_event_count * $saran_hari_kerja;
                              $saran_detail  = "{$saran_event_count} event × {$saran_hari_kerja} hari kerja";
                          }
                          ?>
                          <?php if ($saran_worklog > 0): ?>
                          <div class="alert alert-info py-2 px-3 mb-2" style="font-size:13px;border-radius:8px;">
                              <i class="feather icon-target mr-1"></i>
                              <strong>Saran worklog:</strong>
                              <span class="font-weight-bold text-primary" style="font-size:15px;"> <?= $saran_worklog ?></span>
                              <small class="text-muted ml-1">(<?= $saran_detail ?>)</small>
                              <button type="button" class="btn btn-xs btn-outline-primary ml-2 py-0 px-2"
                                      onclick="document.querySelector('[name=worklog]').value=<?= $saran_worklog ?>"
                                      style="font-size:11px;">Pakai nilai ini</button>
                          </div>
                          <?php elseif ($saran_event_count === 0): ?>
                          <div class="alert alert-warning py-2 px-3 mb-2" style="font-size:12px;border-radius:8px;">
                              <i class="feather icon-alert-circle mr-1"></i>
                              Belum ada event terdaftar untuk designation <strong><?= $idesignations ? $idesignations['designation_name'] : '---'; ?></strong>.
                          </div>
                          <?php elseif ($saran_hari_kerja === 0): ?>
                          <div class="alert alert-warning py-2 px-3 mb-2" style="font-size:12px;border-radius:8px;">
                              <i class="feather icon-alert-circle mr-1"></i>
                              Shift belum dikonfigurasi — tidak bisa menghitung hari kerja.
                          </div>
                          <?php endif; ?>
                          <input type="number" class="form-control" name="worklog" value="<?= $employee_detail['worklog']; ?>" min="0">
                        </div>
                      </div>
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label>Status Target Worklog <span class="text-danger">*</span></label>
                          <div class="d-flex align-items-center mt-1" style="gap:12px;">
                            <div class="custom-control custom-switch">
                              <input type="checkbox" class="custom-control-input" id="worklog_active_toggle"
                                name="worklog_active" value="1"
                                <?= (!empty($employee_detail['worklog_active']) && $employee_detail['worklog_active'] == 1) ? 'checked' : '' ?>>
                              <label class="custom-control-label" for="worklog_active_toggle">
                                <span id="worklog_active_label">
                                  <?= (!empty($employee_detail['worklog_active']) && $employee_detail['worklog_active'] == 1) ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-secondary">Tidak Aktif</span>' ?>
                                </span>
                              </label>
                            </div>
                          </div>
                          <small class="text-muted">Jika aktif, akun akan di-ban otomatis jika worklog bulan lalu tidak mencapai target.</small>
                        </div>
                      </div>
                      <script>
                        document.getElementById('worklog_active_toggle').addEventListener('change', function() {
                          document.getElementById('worklog_active_label').innerHTML = this.checked ?
                            '<span class="badge badge-success">Aktif</span>' :
                            '<span class="badge badge-secondary">Tidak Aktif</span>';
                        });
                      </script>
                      <?php
                      // Pastikan $employee_detail ada, jika tidak, set nilai default
                      $employee_detail = isset($employee_detail) ? $employee_detail : ['basic_salary' => '', 'hourly_rate' => ''];
                      ?>
                      <div class="col-sm-4">
                        <div class="form-group">
                          <label><?= lang('Employees.xin_basic_salary'); ?> <span class="text-danger">*</span></label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text">Rp</span>
                            </div>
                            <input type="text"
                              class="form-control"
                              id="basic_salaryDisplay"
                              name="basic_salary"
                              placeholder="<?= lang('Employees.xin_gross_salary'); ?>"
                              value="<?= isset($employee_detail['basic_salary'])
                                        ? number_format($employee_detail['basic_salary'], 0, ',', '.')
                                        : ''; ?>">
                          </div>
                        </div>
                      </div>

                      <div class="col-sm-4">
                        <div class="form-group">
                          <label><?= lang('Employees.xin_hourly_rate'); ?></label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text">Rp</span>
                            </div>
                            <input type="text"
                              class="form-control"
                              id="hourly_rateDisplay"
                              name="hourly_rate"
                              placeholder="<?= lang('Employees.xin_hourly_rate'); ?>"
                              value="<?= isset($employee_detail['hourly_rate'])
                                        ? number_format($employee_detail['hourly_rate'], 0, ',', '.')
                                        : ''; ?>">
                          </div>
                        </div>
                      </div>

                      <script>
                        // Fungsi untuk memformat angka saat user mengetik
                        function formatToIDR(inputId) {
                          const el = document.getElementById(inputId);
                          el.addEventListener('input', function(e) {
                            let val = e.target.value.replace(/\D/g, '');
                            val = val.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                            e.target.value = val;
                          });
                        }

                        // Panggil fungsi untuk kedua input
                        formatToIDR('basic_salaryDisplay');
                        formatToIDR('hourly_rateDisplay');
                      </script>
                      <div class="col-sm-4">
                        <div class="form-group">
                          <label for="salay_type">
                            Payslip Type
                            <i class="text-danger">*</i></label>
                          <select name="salay_type" id="salay_type" class="form-control" data-plugin="select_hrm">
                            <option value="0" <?php if ($employee_detail['salay_type'] == 0 || !isset($employee_detail['salay_type'])): ?> selected="selected" <?php endif; ?>>
                              None
                            </option>
                            <option value="1" <?php if ($employee_detail['salay_type'] == 1): ?> selected="selected" <?php endif; ?>>
                              Per Month
                            </option>
                          </select>
                        </div>
                      </div>
                      <div class="col-sm-6">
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
                              <option value="<?= $ioffice_shift['office_shift_id']; ?>" <?php if ($employee_detail['office_shift_id'] == $ioffice_shift['office_shift_id']): ?> selected="selected" <?php endif; ?>>
                                <?= $ioffice_shift['shift_name']; ?>
                              </option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="form-group">
                          <label><?= lang('Main.xin_status_work') ?> <span class="text-danger">*</span></label>
                          <select class="form-control" name="status_work" required>
                            <option value="1" <?= (isset($employee_detail['status_work']) && $employee_detail['status_work'] == 1) || !isset($employee_detail['status_work']) ? 'selected' : '' ?>>
                              <?= lang('Main.xin_employee_contract') ?>
                            </option>
                            <option value="2" <?= isset($employee_detail['status_work']) && $employee_detail['status_work'] == 2 ? 'selected' : '' ?>>
                              <?= lang('Main.xin_part_time_employees') ?>
                            </option>
                            <option value="3" <?= isset($employee_detail['status_work']) && $employee_detail['status_work'] == 3 ? 'selected' : '' ?>>
                              <?= lang('Main.xin_permanent_employees') ?>
                            </option>
                          </select>
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-sm-6">
                          <div class="form-group">
                            <label><?= lang('Employees.xin_contract_start'); ?> <span class="text-danger">*</span></label>
                            <div class="input-group">
                              <input type="text" class="form-control date" name="contract_start"
                                value="<?= $employee_detail['date_of_joining'] ?? '' ?>">
                              <div class="input-group-append">
                                <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                              </div>
                            </div>
                          </div>
                        </div>
                        <div class="col-sm-6">
                          <div class="form-group">
                            <label><?= lang('Employees.xin_contract_end'); ?></label>
                            <div class="input-group">
                              <input type="text" class="form-control date" name="contract_end"
                                value="<?= $employee_detail['date_of_leaving'] ?? '' ?>">
                              <div class="input-group-append">
                                <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <div class="form-group">
                          <?php $leave_categories = $employee_detail['leave_categories']; ?>
                          <?php $leave_cat_ids = explode(',', $leave_categories); ?>
                          <?php $emp_cat = array('all'); ?>
                          <label for="leave_categories">
                            <?= lang('Main.xin_leave_categories'); ?>
                          </label>
                          <input type="hidden" value="0" name="leave_categories[]" />
                          <select multiple="multiple" name="leave_categories[]" id="leave_categories" class="form-control" data-plugin="select_hrm">
                            <option value="all" <?php if (in_array('all', $leave_cat_ids)): ?> selected <?php endif; ?>>
                              <?= lang('Main.xin_all'); ?>
                            </option>
                            <?php foreach ($leave_types as $ileave_type): ?>
                              <option value="<?= $ileave_type['constants_id']; ?>" <?php if (in_array($ileave_type['constants_id'], $leave_cat_ids)): ?> selected <?php endif; ?>>
                                <?= $ileave_type['category_name']; ?>
                              </option>
                            <?php endforeach; ?>
                          </select>
                          <small class="text-muted"><?= lang('Main.xin_all_leave_categories_detail'); ?></small>
                        </div>
                      </div>
                      <div class="col-sm-12">
                        <div class="form-group">
                          <label>
                            <?= lang('Employees.xin_role_description'); ?>
                            <span class="text-danger">*</span></label>
                          <textarea class="form-control" name="role_description"><?= $employee_detail['role_description']; ?></textarea>
                        </div>
                      </div>
                    </div>
                    <?php if ($count_module_attributes > 0): ?>
                      <div class="row">
                        <?php foreach ($module_attributes as $mattribute): ?>
                          <?php $attribute_info = $Moduleattributesval->where('user_id', $user_id)->where('module_attributes_id', $mattribute['custom_field_id'])->first(); ?>
                          <?php
                          if ($attribute_info) {
                            $attr_val = $attribute_info['attribute_value'];
                          } else {
                            $attr_val = '';
                          }
                          ?>
                          <?php if ($mattribute['attribute_type'] == 'date') { ?>
                            <?php
                            if ($mattribute['validation'] == 1):
                              $validate_opt = '<span class="text-danger">*</span>';
                            else:
                              $validate_opt = '';
                            endif;
                            ?>
                            <div class="<?= $mattribute['col_width']; ?>">
                              <div class="form-group">
                                <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                                <input class="form-control date"
                                  placeholder="<?php echo $mattribute['attribute_label']; ?>" name="<?php echo $mattribute['attribute']; ?>" type="text" value="<?= $attr_val; ?>">
                              </div>
                            </div>
                          <?php } else if ($mattribute['attribute_type'] == 'select') { ?>
                            <?php $iselc_val = $Moduleattributesvalsel->where('custom_field_id', $mattribute['custom_field_id'])->first(); ?>
                            <?php
                            if ($mattribute['validation'] == 1):
                              $validate_opt = '<span class="text-danger">*</span>';
                            else:
                              $validate_opt = '';
                            endif;
                            ?>
                            <div class="<?= $mattribute['col_width']; ?>">
                              <?php $iselc_val = $Moduleattributesvalsel->where('custom_field_id', $mattribute['custom_field_id'])->findAll(); ?>
                              <div class="form-group">
                                <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                                <select class="form-control" name="<?php echo $mattribute['attribute']; ?>" data-plugin="select_hrm" data-placeholder="<?php echo $mattribute['attribute_label']; ?>">
                                  <?php foreach ($iselc_val as $selc_val) { ?>
                                    <option value="<?php echo $selc_val['attributes_select_value_id'] ?>" <?php if ($attr_val == $selc_val['attributes_select_value_id']): ?> selected="selected" <?php endif; ?>><?php echo $selc_val['select_label'] ?></option>
                                  <?php } ?>
                                </select>
                              </div>
                            </div>
                          <?php } else if ($mattribute['attribute_type'] == 'textarea') { ?>
                            <?php
                            if ($mattribute['validation'] == 1):
                              $validate_opt = '<span class="text-danger">*</span>';
                            else:
                              $validate_opt = '';
                            endif;
                            ?>
                            <div class="<?= $mattribute['col_width']; ?>">
                              <div class="form-group">
                                <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                                <textarea class="form-control" placeholder="<?php echo $mattribute['attribute_label']; ?>" name="<?php echo $mattribute['attribute']; ?>" type="text"><?= $attr_val; ?></textarea>
                              </div>
                            </div>
                          <?php } else { ?>
                            <?php
                            if ($mattribute['validation'] == 1):
                              $validate_opt = '<span class="text-danger">*</span>';
                            else:
                              $validate_opt = '';
                            endif;
                            ?>
                            <div class="<?= $mattribute['col_width']; ?>">
                              <div class="form-group">
                                <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                                <input class="form-control" placeholder="<?php echo $mattribute['attribute_label']; ?>" name="<?php echo $mattribute['attribute']; ?>" type="text" value="<?= $attr_val; ?>">
                              </div>
                            </div>
                          <?php }  ?>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                  <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary">
                      <?= lang('Employees.xin_update_contract'); ?>
                    </button>
                  </div>
                  <?= form_close(); ?>
                </div>
                <div class="tab-pane fade" id="pills-allowances" role="tabpanel" aria-labelledby="pills-allowances-tab">
                  <div class="card-body user-profile-list">
                    <h5 class="mt-1 mb-3 pb-3 border-bottom">
                      <?= lang('Main.xin_list_all'); ?>
                      <?= lang('Employees.xin_allowances'); ?>
                    </h5>
                    <div class="box-datatable table-responsive">
                      <table class="table table-striped table-bordered dataTable" id="xin_table_all_allowances" style="width:100%;">
                        <thead>
                          <tr>
                            <th><?= lang('Dashboard.xin_title'); ?></th>
                            <th><?= lang('Invoices.xin_amount'); ?></th>
                            <th><?= lang('Employees.xin_allowance_option'); ?></th>
                            <th><?= lang('Employees.xin_amount_option'); ?></th>
                            <th>Bulan</th>
                          </tr>
                        </thead>
                      </table>
                    </div>
                  </div>
                  <?php $attributes = array('name' => 'user_allowance', 'id' => 'user_allowance', 'autocomplete' => 'off'); ?>
                  <?php $hidden = array('token' => $segment_id); ?>
                  <?= form_open('erp/employees/add_allowance', $attributes, $hidden); ?>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="is_allowance_taxable">
                            <?= lang('Employees.xin_allowance_option'); ?>
                            <span class="text-danger">*</span></label>
                          <select name="contract_tax_option" class="form-control" data-plugin="select_hrm">
                            <option value="1">
                              <?= lang('Employees.xin_salary_allowance_non_taxable'); ?>
                            </option>
                            <option value="2">
                              <?= lang('Employees.xin_fully_taxable'); ?>
                            </option>
                            <option value="3">
                              <?= lang('Employees.xin_partially_taxable'); ?>
                            </option>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="amount_option">
                            <?= lang('Employees.xin_amount_option'); ?>
                            <span class="text-danger">*</span></label>
                          <select name="is_fixed" class="form-control" data-plugin="select_hrm">
                            <option value="1">
                              <?= lang('Employees.xin_title_tax_fixed'); ?>
                            </option>
                            <option value="2">
                              <?= lang('Employees.xin_title_tax_percent'); ?>
                            </option>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="account_title">
                            <?= lang('Dashboard.xin_title'); ?>
                            <span class="text-danger">*</span></label>
                          <input class="form-control" placeholder="<?= lang('Dashboard.xin_title'); ?>" name="option_title" type="text">
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="contract_amount">
                            <?= lang('Invoices.xin_amount'); ?>
                            <span class="text-danger">*</span>
                          </label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text"><?= $xin_system['default_currency']; ?></span>
                            </div>
                            <input class="form-control"
                              id="contract_amountDisplay"
                              name="contract_amount"
                              placeholder="<?= lang('Invoices.xin_amount'); ?>"
                              type="text"
                              value="<?= isset($invoice_detail['contract_amount'])
                                        ? number_format(intval($invoice_detail['contract_amount']), 0, ',', '.')
                                        : ''; ?>">
                          </div>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="month_year">Bulan (Opsional)</label>
                          <select name="month_year" class="form-control" data-plugin="select_hrm">
                            <option value="">-- Semua Bulan (Rutin) --</option>
                            <option value="januari"><?= lang('potongan.januari'); ?></option>
                            <option value="februari"><?= lang('potongan.februari'); ?></option>
                            <option value="maret"><?= lang('potongan.maret'); ?></option>
                            <option value="april"><?= lang('potongan.april'); ?></option>
                            <option value="mei"><?= lang('potongan.mei'); ?></option>
                            <option value="juni"><?= lang('potongan.juni'); ?></option>
                            <option value="juli"><?= lang('potongan.juli'); ?></option>
                            <option value="agustus"><?= lang('potongan.agustus'); ?></option>
                            <option value="september"><?= lang('potongan.september'); ?></option>
                            <option value="oktober"><?= lang('potongan.oktober'); ?></option>
                            <option value="november"><?= lang('potongan.november'); ?></option>
                            <option value="desember"><?= lang('potongan.desember'); ?></option>
                          </select>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary">
                      <?= lang('Main.xin_save'); ?>
                    </button>
                  </div>
                  <?= form_close(); ?>
                </div>
                <div class="tab-pane fade" id="pills-commissions" role="tabpanel" aria-labelledby="pills-commissions-tab">
                  <div class="card-body user-profile-list">
                    <h5 class="mt-1 mb-3 pb-3 border-bottom">
                      <?= lang('Main.xin_list_all'); ?>
                      <?= lang('Employees.xin_commissions'); ?>
                    </h5>
                    <div class="box-datatable table-responsive">
                      <table class="table table-striped table-bordered dataTable" id="xin_table_all_commissions" style="width:100%;">
                        <thead>
                          <tr>
                            <th><?= lang('Dashboard.xin_title'); ?></th>
                            <th><?= lang('Invoices.xin_amount'); ?></th>
                            <th><?= lang('Employees.xin_salary_commission_options'); ?></th>
                            <th><?= lang('Employees.xin_amount_option'); ?></th>
                            <th>Tanggal Komisi</th>
                          </tr>
                        </thead>
                      </table>
                    </div>
                  </div>
                  <?php $attributes = array('name' => 'user_commissions', 'id' => 'user_commissions', 'autocomplete' => 'off'); ?>
                  <?php $hidden = array('token' => $segment_id); ?>
                  <?= form_open('erp/employees/add_commissions', $attributes, $hidden); ?>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="is_allowance_taxable">
                            <?= lang('Employees.xin_salary_commission_options'); ?>
                            <span class="text-danger">*</span></label>
                          <select name="contract_tax_option" class="form-control" data-plugin="select_hrm">
                            <option value="1">
                              <?= lang('Employees.xin_salary_allowance_non_taxable'); ?>
                            </option>
                            <option value="2">
                              <?= lang('Employees.xin_fully_taxable'); ?>
                            </option>
                            <option value="3">
                              <?= lang('Employees.xin_partially_taxable'); ?>
                            </option>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="amount_option">
                            <?= lang('Employees.xin_amount_option'); ?>
                            <span class="text-danger">*</span></label>
                          <select name="is_fixed" class="form-control" data-plugin="select_hrm">
                            <option value="1">
                              <?= lang('Employees.xin_title_tax_fixed'); ?>
                            </option>
                            <option value="2">
                              <?= lang('Employees.xin_title_tax_percent'); ?>
                            </option>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="form-group">
                          <label for="account_title">
                            <?= lang('Dashboard.xin_title'); ?>
                            <span class="text-danger">*</span></label>
                          <input class="form-control" placeholder="<?= lang('Dashboard.xin_title'); ?>" name="option_title" type="text">
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="form-group">
                          <label for="month_year">
                            Tanggal Komisi <span class="text-danger">*</span>
                          </label>
                          <input class="form-control hr_date" placeholder="Tanggal Komisi" name="month_year" type="date" value="<?= date('Y-m-d'); ?>">
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="form-group">
                          <label for="contract_amount">
                            <?= lang('Invoices.xin_amount'); ?>
                            <span class="text-danger">*</span>
                          </label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text"><?= $xin_system['default_currency']; ?></span>
                            </div>
                            <input type="text"
                              class="form-control"
                              id="commissions_contract_amountDisplay"
                              name="contract_amount"
                              placeholder="<?= lang('Employees.xin_amount'); ?>">
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary">
                      <?= lang('Main.xin_save'); ?>
                    </button>
                  </div>
                  <?= form_close(); ?>
                </div>
                <div class="tab-pane fade" id="pills-statutory" role="tabpanel" aria-labelledby="pills-statutory-tab">
                  <div class="card-body user-profile-list">
                    <h5 class="mt-1 mb-3 pb-3 border-bottom">
                      <?= lang('Main.xin_list_all'); ?>
                      <?= lang('Employees.xin_satatutory_deductions'); ?>
                    </h5>
                    <div class="box-datatable table-responsive">
                      <table class="table table-striped table-bordered dataTable" id="xin_table_all_statutory_deductions" style="width:100%;">
                        <thead>
                          <tr>
                            <th><?= lang('Dashboard.xin_title'); ?></th>
                            <th><?= lang('Invoices.xin_amount'); ?></th>
                            <th><?= lang('Employees.xin_salary_sd_options'); ?></th>
                          </tr>
                        </thead>
                      </table>
                    </div>
                  </div>
                  <?php $attributes = array('name' => 'user_statutory', 'id' => 'user_statutory', 'autocomplete' => 'off'); ?>
                  <?php $hidden = array('token' => $segment_id); ?>
                  <?= form_open('erp/employees/add_statutory', $attributes, $hidden); ?>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-md-4">
                        <div class="form-group">
                          <label for="amount_option">
                            <?= lang('Employees.xin_salary_sd_options'); ?>
                            <span class="text-danger">*</span></label>
                          <select name="is_fixed" class="form-control" data-plugin="select_hrm">
                            <option value="1">
                              <?= lang('Employees.xin_title_tax_fixed'); ?>
                            </option>
                            <option value="2">
                              <?= lang('Employees.xin_title_tax_percent'); ?>
                            </option>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <div class="form-group">
                          <label for="account_title">
                            <?= lang('Dashboard.xin_title'); ?>
                            <span class="text-danger">*</span></label>
                          <input class="form-control" placeholder="<?= lang('Dashboard.xin_title'); ?>" name="option_title" type="text">
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="contract_amount">
                            <?= lang('Invoices.xin_amount'); ?>
                            <span class="text-danger">*</span>
                          </label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text"><?= $xin_system['default_currency']; ?></span>
                            </div>
                            <!-- Display (yang user lihat) -->
                            <input
                              type="text"
                              class="form-control"
                              id="deductions_contract_amountDisplay"
                              placeholder="Contoh: 1.234"
                              value="<?= isset($invoice_detail['contract_amount'])
                                        ? number_format(intval($invoice_detail['contract_amount']), 0, ',', '.')
                                        : ''; ?>">

                            <!-- Hidden input yang dikirim ke server -->
                            <input type="hidden" name="contract_amount" id="deductions_contract_amount">
                            <script>
                              document.addEventListener('DOMContentLoaded', function() {
                                const displayInput = document.getElementById('deductions_contract_amountDisplay');
                                const realInput = document.getElementById('deductions_contract_amount');

                                displayInput.addEventListener('input', function() {
                                  const cleanValue = this.value.replace(/\D/g, ''); // ambil angka aja
                                  realInput.value = cleanValue; // simpan ke input hidden
                                  this.value = formatRibuan(cleanValue); // format tampilan
                                });

                                function formatRibuan(val) {
                                  return val.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                                }
                              });
                            </script>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary">
                      <?= lang('Main.xin_save'); ?>
                    </button>
                  </div>
                  <?= form_close(); ?>
                </div>
                <div class="tab-pane fade" id="pills-optional" role="tabpanel" aria-labelledby="pills-optional-tab">
                  <div class="card-body user-profile-list">
                    <h5 class="mt-1 mb-3 pb-3 border-bottom"><?= lang('potongan.daftar_potongan'); ?></h5>
                    <div class="box-datatable table-responsive">
                      <table class="table table-striped table-bordered dataTable" id="xin_table_optional_deductions" style="width:100%;">
                        <thead>
                          <tr>
                            <th><?= lang('potongan.judul'); ?></th>
                            <th></th>
                            <th><?= lang('potongan.bulan'); ?></th>
                            <th><?= lang('potongan.jumlah'); ?></th>
                          </tr>
                        </thead>
                      </table>
                    </div>
                  </div>

                  <?= form_open('erp/employees/add_optional_deduction', ['id' => 'user_optional'], ['token' => $segment_id, 'type' => 'add_record']) ?>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-md-4">
                        <div class="form-group">
                          <label for="optional_title"><?= lang('potongan.judul'); ?> <span class="text-danger">*</span></label>
                          <input autocomplete="off" class="form-control" placeholder="<?= lang('potongan.judul'); ?>" name="optional_title" type="text" required>
                        </div>
                      </div>

                      <div class="col-md-4">
                        <div class="form-group">
                          <label for="optional_month"><?= lang('potongan.bulan'); ?> <span class="text-danger">*</span></label>
                          <select name="optional_month" class="form-control" required>
                            <option value="" selected hidden>-- <?= lang('potongan.pilih_bulan'); ?> --</option>
                            <option value="januari"><?= lang('potongan.januari'); ?></option>
                            <option value="februari"><?= lang('potongan.februari'); ?></option>
                            <option value="maret"><?= lang('potongan.maret'); ?></option>
                            <option value="april"><?= lang('potongan.april'); ?></option>
                            <option value="mei"><?= lang('potongan.mei'); ?></option>
                            <option value="juni"><?= lang('potongan.juni'); ?></option>
                            <option value="juli"><?= lang('potongan.juli'); ?></option>
                            <option value="agustus"><?= lang('potongan.agustus'); ?></option>
                            <option value="september"><?= lang('potongan.september'); ?></option>
                            <option value="oktober"><?= lang('potongan.oktober'); ?></option>
                            <option value="november"><?= lang('potongan.november'); ?></option>
                            <option value="desember"><?= lang('potongan.desember'); ?></option>
                          </select>
                        </div>
                      </div>

                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="optional_amount"><?= lang('potongan.jumlah'); ?> <span class="text-danger">*</span></label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text"><?= esc($xin_system['default_currency']); ?></span>
                            </div>
                            <input autocomplete="off" type="text" class="form-control" id="optional_amountDisplay" placeholder="<?= lang('potongan.jumlah'); ?>">
                            <input type="hidden" name="optional_amount" id="optional_amount">
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="card-footer text-right">
                      <button type="submit" class="btn btn-primary">
                        <?= lang('potongan.simpan'); ?>
                      </button>
                    </div>
                  </div>
                  <?= form_close(); ?>

                  <!-- MODAL EDIT OPTIONAL DEDUCTION -->
                  <div class="modal fade" id="edit_optional_modal" tabindex="-1" role="dialog" aria-labelledby="edit_optional_label" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                      <div class="modal-content">
                        <!-- isi modal diload via AJAX -->
                      </div>
                    </div>
                  </div>
                  <div class="modal fade delete-modals" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                      <form id="delete_form" method="post" action="<?= base_url('erp/employees/delete_optional_deduction') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" id="delete_id_holder">

                        <div class="modal-content">
                          <div class="modal-header">
                            <h5 class="modal-title" id="deleteModalLabel"><?= lang('potongan.konfirmasi_hapus'); ?></h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="<?= lang('potongan.tutup'); ?>">
                              <span aria-hidden="true">×</span>
                            </button>
                          </div>

                          <div class="modal-body">
                            <p><?= lang('potongan.yakin_hapus'); ?></p>
                            <div class="alert alert-danger">
                              <strong><?= lang('potongan.peringatan_hapus'); ?></strong>
                            </div>
                          </div>

                          <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('potongan.batal'); ?></button>
                            <button type="button" id="confirmDeleteBtn" class="btn btn-danger"><?= lang('potongan.hapus'); ?></button>
                          </div>
                        </div>
                      </form>
                    </div>
                  </div>
                  <script>
                    $(document).ready(function() {
                      const displayAmount = $('#optional_amountDisplay');
                      const hiddenAmount = $('#optional_amount');

                      displayAmount.on('input', function() {
                        const clean = this.value.replace(/\D/g, '');
                        hiddenAmount.val(clean);
                        this.value = formatRibuan(clean);
                      });

                      function formatRibuan(val) {
                        return val.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                      }
                    });
                  </script>
                </div>
                <div class="tab-pane fade" id="pills-reimbursements" role="tabpanel" aria-labelledby="pills-reimbursements-tab">
                  <div class="card-body user-profile-list">
                    <h5 class="mt-1 mb-3 pb-3 border-bottom">
                      <?= lang('Main.xin_list_all'); ?>
                      <?= lang('Employees.xin_reimbursements'); ?>
                    </h5>
                    <div class="box-datatable table-responsive">
                      <table class="table table-striped table-bordered dataTable" id="xin_table_all_other_payments" style="width:100%;">
                        <thead>
                          <tr>
                            <th><?= lang('Dashboard.xin_title'); ?></th>
                            <th><?= lang('Invoices.xin_amount'); ?></th>
                            <th><?= lang('Employees.xin_reimbursements_option'); ?></th>
                            <th><?= lang('Employees.xin_amount_option'); ?></th>
                            <th>Bulan</th>
                          </tr>
                        </thead>
                      </table>
                    </div>
                  </div>
                  <?php $attributes = array('name' => 'user_otherpayment', 'id' => 'user_otherpayment', 'autocomplete' => 'off'); ?>
                  <?php $hidden = array('token' => $segment_id); ?>
                  <?= form_open('erp/employees/add_otherpayment', $attributes, $hidden); ?>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="is_allowance_taxable">
                            <?= lang('Employees.xin_reimbursements_option'); ?>
                            <span class="text-danger">*</span></label>
                          <select name="contract_tax_option" class="form-control" data-plugin="select_hrm">
                            <option value="1">
                              <?= lang('Employees.xin_salary_allowance_non_taxable'); ?>
                            </option>
                            <option value="2">
                              <?= lang('Employees.xin_fully_taxable'); ?>
                            </option>
                            <option value="3">
                              <?= lang('Employees.xin_partially_taxable'); ?>
                            </option>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="amount_option">
                            <?= lang('Employees.xin_amount_option'); ?>
                            <span class="text-danger">*</span></label>
                          <select name="is_fixed" class="form-control" data-plugin="select_hrm">
                            <option value="1">
                              <?= lang('Employees.xin_title_tax_fixed'); ?>
                            </option>
                            <option value="2">
                              <?= lang('Employees.xin_title_tax_percent'); ?>
                            </option>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="account_title">
                            <?= lang('Dashboard.xin_title'); ?>
                            <span class="text-danger">*</span></label>
                          <input class="form-control" placeholder="<?= lang('Dashboard.xin_title'); ?>" name="option_title" type="text">
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="contract_amount">
                            <?= lang('Invoices.xin_amount'); ?>
                            <span class="text-danger">*</span>
                          </label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text"><?= $xin_system['default_currency']; ?></span>
                            </div>
                            <input
                              type="text"
                              class="form-control"
                              id="reimbursements_contract_amountDisplay"
                              name="contract_amount"
                              placeholder="Contoh: 1.234"
                              value="<?= isset($invoice_detail['contract_amount'])
                                        ? number_format(intval($invoice_detail['contract_amount']), 0, ',', '.')
                                        : ''; ?>">
                          </div>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="month_year">Bulan (Opsional)</label>
                          <select name="month_year" class="form-control" data-plugin="select_hrm">
                            <option value="">-- Semua Bulan (Rutin) --</option>
                            <option value="januari"><?= lang('potongan.januari'); ?></option>
                            <option value="februari"><?= lang('potongan.februari'); ?></option>
                            <option value="maret"><?= lang('potongan.maret'); ?></option>
                            <option value="april"><?= lang('potongan.april'); ?></option>
                            <option value="mei"><?= lang('potongan.mei'); ?></option>
                            <option value="juni"><?= lang('potongan.juni'); ?></option>
                            <option value="juli"><?= lang('potongan.juli'); ?></option>
                            <option value="agustus"><?= lang('potongan.agustus'); ?></option>
                            <option value="september"><?= lang('potongan.september'); ?></option>
                            <option value="oktober"><?= lang('potongan.oktober'); ?></option>
                            <option value="november"><?= lang('potongan.november'); ?></option>
                            <option value="desember"><?= lang('potongan.desember'); ?></option>
                          </select>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary">
                      <?= lang('Main.xin_save'); ?>
                    </button>
                  </div>
                  <?= form_close(); ?>
                </div>

                <?php if ($total_deliveries_count > 0): ?>
                <div class="tab-pane fade" id="pills-courier-deliveries" role="tabpanel" aria-labelledby="pills-courier-deliveries-tab">
                  <div class="card-body">
                    <h5 class="mt-1 mb-3 pb-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                      <span class="font-weight-bold text-dark"><i class="feather icon-truck text-primary mr-2"></i> Rekapitulasi Pengiriman Laptop (Rent Plan)</span>
                      <span class="badge badge-light-primary px-3 py-2 font-weight-bold" style="font-size:12px;" id="courier_total_badge">Total: <?= $total_deliveries_count ?> Pengiriman</span>
                    </h5>

                    <!-- Tab Filter Per Bulan -->
                    <div class="mb-3">
                      <ul class="nav nav-pills nav-sm" id="courier_month_pills_list" role="tablist">
                        <li class="nav-item">
                          <a class="nav-link active font-weight-bold btn-courier-month-tab" href="#!" data-month="">
                            <i class="feather icon-calendar mr-1"></i> Semua Bulan
                          </a>
                        </li>
                        <?php foreach ($monthly_delivery_summary as $mKey => $mSummary): ?>
                          <li class="nav-item">
                            <a class="nav-link font-weight-bold btn-courier-month-tab" href="#!" data-month="<?= esc($mKey) ?>">
                              <?= esc($mSummary['label']) ?> (<?= $mSummary['count'] ?>)
                            </a>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    </div>

                    <!-- Monthly Summary Cards -->
                    <h6 class="font-weight-bold text-dark mb-2"><i class="feather icon-calendar mr-1 text-info"></i> Akumulasi Pengiriman Per Bulan</h6>
                    <div class="row mb-3" id="courier_monthly_cards_container">
                      <?php foreach ($monthly_delivery_summary as $mKey => $mSummary): ?>
                        <div class="col-md-4 col-sm-6 mb-2 courier-summary-card-item" data-month="<?= esc($mKey) ?>">
                          <div class="p-3 bg-light rounded border shadow-sm">
                            <div class="text-xs text-muted font-weight-bold text-uppercase"><?= esc($mSummary['label']) ?></div>
                            <div class="h5 font-weight-bold text-primary mb-1 mt-1"><?= $mSummary['count'] ?>x <small style="font-size:12px;" class="text-dark">Pengiriman</small></div>
                            <div class="text-xs text-success font-weight-bold">
                              Total Ongkir: Rp <?= number_format($mSummary['total_ongkir'], 0, ',', '.') ?>
                            </div>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>

                    <!-- Full Deliveries Table -->
                    <h6 class="font-weight-bold text-dark mb-2 mt-4"><i class="feather icon-list mr-1 text-primary"></i> Rincian List Pengiriman Laptop</h6>
                    <div class="table-responsive">
                      <table class="table table-striped table-bordered table-hover text-sm mb-0" id="courier_deliveries_table" style="width:100%;">
                        <thead class="bg-light">
                          <tr>
                            <th style="width: 5%; text-align: center;">No</th>
                            <th>Penyewa / Client</th>
                            <th style="text-align: center;">Tanggal Kirim</th>
                            <th style="text-align: right;">Ongkos Kirim</th>
                            <th style="text-align: center;">Status</th>
                            <?php if ($user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user' || $user_info['user_type'] != 'staff'): ?>
                            <th style="text-align: center; width:70px;">Aksi</th>
                            <?php endif; ?>
                          </tr>
                        </thead>
                        <tbody>
                          <?php $no = 1; foreach ($courier_deliveries as $del): 
                            $ongkirVal = $del['computed_ongkir'] ?? 0;
                            $mKey = $del['month_key'] ?? '';
                          ?>
                            <tr id="courier-row-<?= $del['rental_id'] ?>" class="courier-table-row" data-month="<?= esc($mKey) ?>">
                              <td class="text-center font-weight-bold courier-no-col"><?= $no++ ?></td>
                              <td><?= esc($del['client_name'] ?? $del['nama_penyewa'] ?? '-') ?></td>
                              <td class="text-center">
                                <?php 
                                  $dt = !empty($del['created_at']) ? $del['created_at'] : (!empty($del['rental_date']) ? $del['rental_date'] : '');
                                  echo !empty($dt) ? date('d M Y', strtotime($dt)) : '-';
                                ?>
                              </td>
                              <td class="text-right font-weight-bold text-success">
                                Rp <?= number_format($ongkirVal, 0, ',', '.') ?>
                              </td>
                              <td class="text-center">
                                <?php 
                                  $st = strtolower($del['status'] ?? 'completed');
                                  $badgeSt = ($st === 'completed' || $st === 'selesai') ? 'badge-light-success' : 'badge-light-info';
                                ?>
                                <span class="badge <?= $badgeSt ?> text-capitalize"><?= esc($del['status'] ?? 'Completed') ?></span>
                              </td>
                              <?php if ($user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user' || $user_info['user_type'] != 'staff'): ?>
                              <td class="text-center">
                                <button type="button"
                                  class="btn btn-sm btn-danger btn-delete-courier"
                                  data-id="<?= $del['rental_id'] ?>"
                                  data-code="<?= esc($del['rental_code'] ?? ('#RENT-' . $del['rental_id'])) ?>"
                                  title="Hapus pengiriman ini">
                                  <i class="feather icon-trash-2"></i>
                                </button>
                              </td>
                              <?php endif; ?>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
                <?php endif; ?>

                <?php if ($user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user' || $user_info['user_type'] != 'staff'): ?>
                <!-- Modal Konfirmasi Hapus Pengiriman -->
                <div class="modal fade" id="modalDeleteCourier" tabindex="-1" role="dialog" aria-labelledby="modalDeleteCourierLabel" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                      <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="modalDeleteCourierLabel"><i class="feather icon-alert-triangle mr-2"></i>Hapus Data Pengiriman</h5>
                        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                      </div>
                      <div class="modal-body">
                        <p>Yakin ingin menghapus data pengiriman <strong id="deleteCourierCode"></strong>?</p>
                        <p class="text-danger mb-0"><small><i class="feather icon-info mr-1"></i>Data yang dihapus tidak dapat dikembalikan.</small></p>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-danger" id="btnConfirmDeleteCourier">
                          <i class="feather icon-trash-2 mr-1"></i>Ya, Hapus
                        </button>
                      </div>
                    </div>
                  </div>
                </div>

                <script>
                (function() {
                  var pendingDeleteId = null;

                  // Month tab filter click handler
                  document.addEventListener('click', function(e) {
                    var monthBtn = e.target.closest('.btn-courier-month-tab');
                    if (monthBtn) {
                      e.preventDefault();
                      document.querySelectorAll('.btn-courier-month-tab').forEach(function(b) { b.classList.remove('active'); });
                      monthBtn.classList.add('active');

                      var selectedMonth = monthBtn.getAttribute('data-month');
                      var totalVisible = 0;
                      var rowNo = 1;

                      document.querySelectorAll('.courier-table-row').forEach(function(row) {
                        var rowMonth = row.getAttribute('data-month');
                        if (selectedMonth === '' || rowMonth === selectedMonth) {
                          row.style.display = '';
                          var noCol = row.querySelector('.courier-no-col');
                          if (noCol) noCol.textContent = rowNo++;
                          totalVisible++;
                        } else {
                          row.style.display = 'none';
                        }
                      });

                      document.querySelectorAll('.courier-summary-card-item').forEach(function(card) {
                        var cardMonth = card.getAttribute('data-month');
                        if (selectedMonth === '' || cardMonth === selectedMonth) {
                          card.style.display = '';
                        } else {
                          card.style.display = 'none';
                        }
                      });

                      var badge = document.getElementById('courier_total_badge');
                      if (badge) badge.textContent = 'Total: ' + totalVisible + ' Pengiriman';
                      return;
                    }

                    var btn = e.target.closest('.btn-delete-courier');
                    if (!btn) return;
                    pendingDeleteId = btn.dataset.id;
                    document.getElementById('deleteCourierCode').textContent = btn.dataset.code;
                    $('#modalDeleteCourier').modal('show');
                  });

                  document.getElementById('btnConfirmDeleteCourier').addEventListener('click', function() {
                    if (!pendingDeleteId) return;
                    var self = this;
                    self.disabled = true;
                    self.innerHTML = '<i class="feather icon-loader mr-1"></i>Menghapus...';

                    fetch('<?= site_url('erp/employees/delete_courier_delivery') ?>', {
                      method: 'POST',
                      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                      body: '<?= csrf_token() ?>=' + encodeURIComponent('<?= csrf_hash() ?>') + '&rental_id=' + encodeURIComponent(pendingDeleteId)
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(res) {
                      $('#modalDeleteCourier').modal('hide');
                      if (res.result === 'success') {
                        var row = document.getElementById('courier-row-' + pendingDeleteId);
                        if (row) row.remove();
                        toastr.success('Data pengiriman berhasil dihapus.');
                      } else {
                        toastr.error(res.error || 'Gagal menghapus data.');
                      }
                    })
                    .catch(function() { toastr.error('Terjadi kesalahan jaringan.'); })
                    .finally(function() {
                      self.disabled = false;
                      self.innerHTML = '<i class="feather icon-trash-2 mr-1"></i>Ya, Hapus';
                      pendingDeleteId = null;
                    });
                  });
                })();
                </script>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade" id="user-set-basicinfo" role="tabpanel" aria-labelledby="user-set-basicinfo-tab">
          <div class="card">
            <div class="card-header">
              <h5><i data-feather="file-text" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Main.xin_employee_basic_title'); ?>
                </span></h5>
            </div>
            <div class="card-body pb-2">
              <div class="box-body">
                <?php $attributes = array('name' => 'edit_user', 'id' => 'edit_user', 'autocomplete' => 'off'); ?>
                <?php $hidden = array('token' => $segment_id); ?>
                <?= form_open('erp/employees/update_basic_info', $attributes, $hidden); ?>
                <div class="form-body">
                  <div class="row">
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="company_name">
                          <?= lang('Main.xin_employee_first_name'); ?>
                          <span class="text-danger">*</span> </label>
                        <div class="input-group">
                          <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-user"></i></span></div>
                          <input class="form-control" placeholder="<?= lang('Main.xin_employee_first_name'); ?>" name="first_name" type="text" value="<?= $result['first_name']; ?>">
                        </div>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="last_name" class="control-label">
                          <?= lang('Main.xin_employee_last_name'); ?>
                        </label>
                        <div class="input-group">
                          <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-user"></i></span></div>
                          <input class="form-control" placeholder="<?= lang('Main.xin_employee_last_name'); ?>" name="last_name" type="text" value="<?= $result['last_name']; ?>">
                        </div>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="contact_number">
                          <?= lang('Main.xin_contact_number'); ?>
                        </label>
                        <input class="form-control" placeholder="<?= lang('Main.xin_contact_number'); ?>" name="contact_number" type="text" value="<?= $result['contact_number']; ?>">
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="gender" class="control-label">
                          <?= lang('Main.xin_employee_gender'); ?>
                        </label>
                        <select class="form-control" name="gender" data-plugin="select_hrm" data-placeholder="<?= lang('Main.xin_employee_gender'); ?>">
                          <option value="1" <?php if ($result['gender'] == 1): ?> selected="selected" <?php endif; ?>>
                            <?= lang('Main.xin_gender_male'); ?>
                          </option>
                          <option value="2" <?php if ($result['gender'] == 2): ?> selected="selected" <?php endif; ?>>
                            <?= lang('Main.xin_gender_female'); ?>
                          </option>
                        </select>
                      </div>
                    </div>
                  </div>
                  <div class="row">
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="date_of_birth">
                          <?= lang('Employees.dashboard_employee_id'); ?> <span class="text-danger">*</span>
                        </label>
                        <input class="form-control" placeholder="<?= lang('Employees.dashboard_employee_id'); ?>" name="employee_id" type="text" value="<?= $employee_detail['employee_id']; ?>">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="date_of_birth">
                          <?= lang('Employees.xin_employee_dob'); ?>
                        </label>
                        <div class="input-group">
                          <input class="form-control date" placeholder="<?= lang('Employees.xin_employee_dob'); ?>" name="date_of_birth" type="text" value="<?= $employee_detail['date_of_birth']; ?>">
                          <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                        </div>
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="status" class="control-label">
                          <?= lang('Main.dashboard_xin_status'); ?>
                        </label>
                        <select class="form-control" name="status" data-plugin="select_hrm" data-placeholder="<?= lang('Main.dashboard_xin_status'); ?>">
                          <option value="0" <?php if ($result['is_active'] == '0'): ?> selected <?php endif; ?>>
                            <?= lang('Main.xin_employees_inactive'); ?>
                          </option>
                          <option value="1" <?php if ($result['is_active'] == '1'): ?> selected <?php endif; ?>>
                            <?= lang('Main.xin_employees_active'); ?>
                          </option>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="marital_status" class="control-label">
                          <?= lang('Employees.xin_employee_mstatus'); ?>
                        </label>
                        <select class="form-control" name="marital_status" data-plugin="select_hrm" data-placeholder="<?= lang('Employees.xin_employee_mstatus'); ?>">
                          <option value="0" <?php if ($employee_detail['marital_status'] == 0): ?> selected <?php endif; ?>>
                            <?= lang('Employees.xin_status_single'); ?>
                          </option>
                          <option value="1" <?php if ($employee_detail['marital_status'] == 1): ?> selected <?php endif; ?>>
                            <?= lang('Employees.xin_status_married'); ?>
                          </option>
                          <option value="2" <?php if ($employee_detail['marital_status'] == 2): ?> selected <?php endif; ?>>
                            <?= lang('Employees.xin_status_widowed'); ?>
                          </option>
                          <option value="3" <?php if ($employee_detail['marital_status'] == 3): ?> selected <?php endif; ?>>
                            <?= lang('Employees.xin_status_divorced_separated'); ?>
                          </option>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="role">
                          <?= lang('Main.xin_employee_role'); ?>
                          <span class="text-danger">*</span></label>
                        <select class="form-control" name="role" data-plugin="select_hrm" data-placeholder="<?= lang('Main.xin_employee_role'); ?>">
                          <option value=""></option>
                          <?php foreach ($roles as $role) { ?>
                            <option value="<?= $role['role_id'] ?>" <?php if ($result['user_role_id'] == $role['role_id']): ?> selected="selected" <?php endif; ?>>
                              <?= $role['role_name'] ?>
                            </option>
                          <?php } ?>
                        </select>
                      </div>
                    </div>
                  </div>
                  <div class="row">
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="estate">
                          <?= lang('Main.xin_state'); ?>
                        </label>
                        <input class="form-control" placeholder="<?= lang('Main.xin_state'); ?>" name="state" type="text" value="<?= $result['state']; ?>">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="ecity">
                          <?= lang('Main.xin_city'); ?>
                        </label>
                        <input class="form-control" placeholder="<?= lang('Main.xin_city'); ?>" name="city" type="text" value="<?= $result['city']; ?>">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label for="ezipcode" class="control-label">
                          <?= lang('Main.xin_zipcode'); ?>
                        </label>
                        <input class="form-control" placeholder="<?= lang('Main.xin_zipcode'); ?>" name="zipcode" type="text" value="<?= $result['zipcode']; ?>">
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="email" class="control-label">
                          <?= lang('Employees.xin_ethnicity_type_title'); ?>
                        </label>
                        <select class="form-control" name="religion" data-plugin="select_hrm" data-placeholder="<?= lang('Employees.xin_ethnicity_type_title'); ?>">
                          <option value=""></option>
                          <?php foreach ($religion as $ireligion) { ?>
                            <option value="<?= $ireligion['constants_id'] ?>" <?php if ($ireligion['constants_id'] == $employee_detail['religion_id']): ?> selected="selected" <?php endif; ?>>
                              <?= $ireligion['category_name'] ?>
                            </option>
                          <?php } ?>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="blood_group">
                          <?= lang('Employees.xin_blood_group'); ?>
                        </label>
                        <select class="form-control" name="blood_group" data-plugin="select_hrm" data-placeholder="<?= lang('Employees.xin_blood_group'); ?>">
                          <option value=""></option>
                          <option value="A+" <?php if ($employee_detail['blood_group'] == 'A+'): ?> selected="selected" <?php endif; ?>>A+</option>
                          <option value="A-" <?php if ($employee_detail['blood_group'] == 'A-'): ?> selected="selected" <?php endif; ?>>A-</option>
                          <option value="B+" <?php if ($employee_detail['blood_group'] == 'B+'): ?> selected="selected" <?php endif; ?>>B+</option>
                          <option value="B-" <?php if ($employee_detail['blood_group'] == 'B-'): ?> selected="selected" <?php endif; ?>>B-</option>
                          <option value="AB+" <?php if ($employee_detail['blood_group'] == 'AB+'): ?> selected="selected" <?php endif; ?>>AB+</option>
                          <option value="AB-" <?php if ($employee_detail['blood_group'] == 'AB-'): ?> selected="selected" <?php endif; ?>>AB-</option>
                          <option value="O+" <?php if ($employee_detail['blood_group'] == 'O+'): ?> selected="selected" <?php endif; ?>>O+</option>
                          <option value="O-" <?php if ($employee_detail['blood_group'] == 'O-'): ?> selected="selected" <?php endif; ?>>O-</option>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="nationality_id">
                          <?= lang('Employees.xin_nationality'); ?>
                        </label>
                        <select class="form-control" name="country" data-plugin="select_hrm" data-placeholder="<?= lang('Employees.xin_nationality'); ?>">
                          <option value="">
                            <?= lang('Main.xin_select_one'); ?>
                          </option>
                          <?php foreach ($all_countries as $country) { ?>
                            <option value="<?= $country['country_id']; ?>" <?php if ($country['country_id'] == $result['country']): ?> selected="selected" <?php endif; ?>>
                              <?= $country['country_name']; ?>
                            </option>
                          <?php } ?>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="citizenship_id" class="control-label">
                          <?= lang('Employees.xin_citizenship'); ?>
                        </label>
                        <select class="form-control" name="citizenship_id" data-plugin="select_hrm" data-placeholder="<?= lang('Employees.xin_citizenship'); ?>">
                          <option value="">
                            <?= lang('Main.xin_select_one'); ?>
                          </option>
                          <?php foreach ($all_countries as $country) { ?>
                            <option value="<?= $country['country_id']; ?>" <?php if ($country['country_id'] == $employee_detail['citizenship_id']): ?> selected="selected" <?php endif; ?>>
                              <?= $country['country_name']; ?>
                            </option>
                          <?php } ?>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="address">
                          <?= lang('Main.xin_address_1'); ?>
                        </label>
                        <input class="form-control" placeholder="<?= lang('Main.xin_address_1'); ?>" name="address_1" type="text" value="<?= $result['address_1']; ?>">
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="address">
                          <?= lang('Main.xin_address_2'); ?>
                        </label>
                        <input class="form-control" placeholder="<?= lang('Main.xin_address_2'); ?>" name="address_2" type="text" value="<?= $result['address_2']; ?>">
                      </div>
                    </div>
                  </div>
                  <?php if ($bcount_module_attributes > 0): ?>
                    <div class="row">
                      <?php foreach ($bmodule_attributes as $mattribute): ?>
                        <?php $attribute_info = $Moduleattributesval->where('user_id', $user_id)->where('module_attributes_id', $mattribute['custom_field_id'])->first(); ?>
                        <?php
                        if ($attribute_info) {
                          $attr_val = $attribute_info['attribute_value'];
                        } else {
                          $attr_val = '';
                        }
                        ?>
                        <?php if ($mattribute['attribute_type'] == 'date') { ?>
                          <?php
                          if ($mattribute['validation'] == 1):
                            $validate_opt = '<span class="text-danger">*</span>';
                          else:
                            $validate_opt = '';
                          endif;
                          ?>
                          <div class="<?= $mattribute['col_width']; ?>">
                            <div class="form-group">
                              <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                              <input class="form-control date"
                                placeholder="<?php echo $mattribute['attribute_label']; ?>" name="<?php echo $mattribute['attribute']; ?>" type="text" value="<?= $attr_val; ?>">
                            </div>
                          </div>
                        <?php } else if ($mattribute['attribute_type'] == 'select') { ?>
                          <?php $iselc_val = $Moduleattributesvalsel->where('custom_field_id', $mattribute['custom_field_id'])->first(); ?>
                          <?php
                          if ($mattribute['validation'] == 1):
                            $validate_opt = '<span class="text-danger">*</span>';
                          else:
                            $validate_opt = '';
                          endif;
                          ?>
                          <div class="<?= $mattribute['col_width']; ?>">
                            <?php $iselc_val = $Moduleattributesvalsel->where('custom_field_id', $mattribute['custom_field_id'])->findAll(); ?>
                            <div class="form-group">
                              <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                              <select class="form-control" name="<?php echo $mattribute['attribute']; ?>" data-plugin="select_hrm" data-placeholder="<?php echo $mattribute['attribute_label']; ?>">
                                <?php foreach ($iselc_val as $selc_val) { ?>
                                  <option value="<?php echo $selc_val['attributes_select_value_id'] ?>" <?php if ($attr_val == $selc_val['attributes_select_value_id']): ?> selected="selected" <?php endif; ?>><?php echo $selc_val['select_label'] ?></option>
                                <?php } ?>
                              </select>
                            </div>
                          </div>
                        <?php } else if ($mattribute['attribute_type'] == 'textarea') { ?>
                          <?php
                          if ($mattribute['validation'] == 1):
                            $validate_opt = '<span class="text-danger">*</span>';
                          else:
                            $validate_opt = '';
                          endif;
                          ?>
                          <div class="<?= $mattribute['col_width']; ?>">
                            <div class="form-group">
                              <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                              <textarea class="form-control" placeholder="<?php echo $mattribute['attribute_label']; ?>" name="<?php echo $mattribute['attribute']; ?>" type="text"><?= $attr_val; ?></textarea>
                            </div>
                          </div>
                        <?php } else { ?>
                          <?php
                          if ($mattribute['validation'] == 1):
                            $validate_opt = '<span class="text-danger">*</span>';
                          else:
                            $validate_opt = '';
                          endif;
                          ?>
                          <div class="<?= $mattribute['col_width']; ?>">
                            <div class="form-group">
                              <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                              <input class="form-control" placeholder="<?php echo $mattribute['attribute_label']; ?>" name="<?php echo $mattribute['attribute']; ?>" type="text" value="<?= $attr_val; ?>">
                            </div>
                          </div>
                        <?php }  ?>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="submit" class="btn btn-primary">
                <?= lang('Employees.xin_update_profile'); ?>
              </button>
            </div>
            <?= form_close(); ?>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade" id="user-set-information" role="tabpanel" aria-labelledby="user-set-information-tab">
          <div class="card">
            <div class="card-header">
              <h5><i data-feather="user" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Main.xin_personal_info'); ?>
                </span></h5>
            </div>
            <div class="card-body">
              <ul class="nav nav-tabs  mb-3" id="pills-tab" role="tablist">
                <li class="nav-item"> <a class="nav-link active" id="pills-bio-tab" data-toggle="tab" href="#pills-bio" role="tab" aria-controls="pills-bio" aria-selected="false">
                    <?= lang('Employees.xin_bio'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-profile-tab" data-toggle="tab" href="#pills-profile" role="tab" aria-controls="pills-profile" aria-selected="true">
                    <?= lang('Employees.xin_social_profile'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-bank-tab" data-toggle="tab" href="#pills-bank" role="tab" aria-controls="pills-bank" aria-selected="false">
                    <?= lang('Employees.xin_bank_account'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-contact-tab" data-toggle="tab" href="#pills-contact" role="tab" aria-controls="pills-contact" aria-selected="false">
                    <?= lang('Employees.xin_emergency_contact'); ?>
                  </a> </li>
              </ul>
              <div class="tab-content" id="pills-tabContent">
                <div class="tab-pane fade active show" id="pills-bio" role="tabpanel" aria-labelledby="pills-bio-tab">
                  <?php $attributes = array('name' => 'edit_bio', 'id' => 'edit_bio', 'autocomplete' => 'off'); ?>
                  <?php $hidden = array('token' => $segment_id); ?>
                  <?= form_open('erp/employees/update_bio', $attributes, $hidden); ?>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-sm-12">
                        <div class="form-group">
                          <label>
                            <?= lang('Employees.xin_bio'); ?> <span class="text-danger">*</span>
                          </label>
                          <textarea class="form-control" name="bio" rows="4" placeholder="<?= lang('Employees.xin_enter_bio'); ?>"><?= $employee_detail['bio']; ?>
</textarea>
                        </div>
                      </div>
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label>
                            <?= lang('Employees.xin_experience'); ?>
                          </label>
                          <select class="form-control" data-plugin="select_hrm" name="experience">
                            <option value="0" <?php if ($employee_detail['experience'] == 0): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_startup'); ?>
                            </option>
                            <option value="1" <?php if ($employee_detail['experience'] == 1): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_1year'); ?>
                            </option>
                            <option value="2" <?php if ($employee_detail['experience'] == 2): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_2years'); ?>
                            </option>
                            <option value="3" <?php if ($employee_detail['experience'] == 3): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_3years'); ?>
                            </option>
                            <option value="4" <?php if ($employee_detail['experience'] == 4): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_4years'); ?>
                            </option>
                            <option value="5" <?php if ($employee_detail['experience'] == 5): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_5years'); ?>
                            </option>
                            <option value="6" <?php if ($employee_detail['experience'] == 6): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_6years'); ?>
                            </option>
                            <option value="7" <?php if ($employee_detail['experience'] == 7): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_7years'); ?>
                            </option>
                            <option value="8" <?php if ($employee_detail['experience'] == 8): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_8years'); ?>
                            </option>
                            <option value="9" <?php if ($employee_detail['experience'] == 9): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_9years'); ?>
                            </option>
                            <option value="10" <?php if ($employee_detail['experience'] == 10): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_10years'); ?>
                            </option>
                            <option value="10+" <?php if ($employee_detail['experience'] == '10+'): ?> selected="selected" <?php endif; ?>>
                              <?= lang('Employees.xin_10plus_years'); ?>
                            </option>
                          </select>
                        </div>
                      </div>
                    </div>
                    <?php if ($ccount_module_attributes > 0): ?>
                      <div class="row">
                        <?php foreach ($cmodule_attributes as $mattribute): ?>
                          <?php $attribute_info = $Moduleattributesval->where('user_id', $user_id)->where('module_attributes_id', $mattribute['custom_field_id'])->first(); ?>
                          <?php
                          if ($attribute_info) {
                            $attr_val = $attribute_info['attribute_value'];
                          } else {
                            $attr_val = '';
                          }
                          ?>
                          <?php if ($mattribute['attribute_type'] == 'date') { ?>
                            <?php
                            if ($mattribute['validation'] == 1):
                              $validate_opt = '<span class="text-danger">*</span>';
                            else:
                              $validate_opt = '';
                            endif;
                            ?>
                            <div class="<?= $mattribute['col_width']; ?>">
                              <div class="form-group">
                                <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                                <input class="form-control date"
                                  placeholder="<?php echo $mattribute['attribute_label']; ?>" name="<?php echo $mattribute['attribute']; ?>" type="text" value="<?= $attr_val; ?>">
                              </div>
                            </div>
                          <?php } else if ($mattribute['attribute_type'] == 'select') { ?>
                            <?php $iselc_val = $Moduleattributesvalsel->where('custom_field_id', $mattribute['custom_field_id'])->first(); ?>
                            <?php
                            if ($mattribute['validation'] == 1):
                              $validate_opt = '<span class="text-danger">*</span>';
                            else:
                              $validate_opt = '';
                            endif;
                            ?>
                            <div class="<?= $mattribute['col_width']; ?>">
                              <?php $iselc_val = $Moduleattributesvalsel->where('custom_field_id', $mattribute['custom_field_id'])->findAll(); ?>
                              <div class="form-group">
                                <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                                <select class="form-control" name="<?php echo $mattribute['attribute']; ?>" data-plugin="select_hrm" data-placeholder="<?php echo $mattribute['attribute_label']; ?>">
                                  <?php foreach ($iselc_val as $selc_val) { ?>
                                    <option value="<?php echo $selc_val['attributes_select_value_id'] ?>" <?php if ($attr_val == $selc_val['attributes_select_value_id']): ?> selected="selected" <?php endif; ?>><?php echo $selc_val['select_label'] ?></option>
                                  <?php } ?>
                                </select>
                              </div>
                            </div>
                          <?php } else if ($mattribute['attribute_type'] == 'textarea') { ?>
                            <?php
                            if ($mattribute['validation'] == 1):
                              $validate_opt = '<span class="text-danger">*</span>';
                            else:
                              $validate_opt = '';
                            endif;
                            ?>
                            <div class="<?= $mattribute['col_width']; ?>">
                              <div class="form-group">
                                <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                                <textarea class="form-control" placeholder="<?php echo $mattribute['attribute_label']; ?>" name="<?php echo $mattribute['attribute']; ?>" type="text"><?= $attr_val; ?></textarea>
                              </div>
                            </div>
                          <?php } else { ?>
                            <?php
                            if ($mattribute['validation'] == 1):
                              $validate_opt = '<span class="text-danger">*</span>';
                            else:
                              $validate_opt = '';
                            endif;
                            ?>
                            <div class="<?= $mattribute['col_width']; ?>">
                              <div class="form-group">
                                <label for="<?php echo $mattribute['attribute']; ?>"><?php echo $mattribute['attribute_label']; ?> <?= $validate_opt; ?></label>
                                <input class="form-control" placeholder="<?php echo $mattribute['attribute_label']; ?>" name="<?php echo $mattribute['attribute']; ?>" type="text" value="<?= $attr_val; ?>">
                              </div>
                            </div>
                          <?php }  ?>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                  <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary">
                      <?= lang('Employees.xin_update_bio'); ?>
                    </button>
                  </div>
                  <?= form_close(); ?>
                </div>
                <div class="tab-pane fade" id="pills-profile" role="tabpanel" aria-labelledby="pills-profile-tab">
                  <?php $attributes = array('name' => 'edit_social', 'id' => 'edit_social', 'autocomplete' => 'off'); ?>
                  <?php $hidden = array('token' => $segment_id); ?>
                  <?= form_open('erp/employees/update_social', $attributes, $hidden); ?>
                  <div class="card-body">
                    <div class="form-group">
                      <label>
                        <?= lang('Employees.xin_facebook'); ?>
                      </label>
                      <div class="input-group">
                        <div class="input-group-prepend"> <span class="input-group-text bg-facebook text-white"> <i class="fab fa-facebook-f"></i> </span> </div>
                        <input type="text" class="form-control" placeholder="<?= lang('Employees.xin_profile_url'); ?>" name="fb_profile" value="<?= $employee_detail['fb_profile']; ?>">
                      </div>
                    </div>
                    <div class="form-group">
                      <label>
                        <?= lang('Employees.xin_twitter'); ?>
                      </label>
                      <div class="input-group">
                        <div class="input-group-prepend"> <span class="input-group-text bg-twitter text-white"> <i class="fab fa-twitter"></i> </span> </div>
                        <input type="text" class="form-control" placeholder="<?= lang('Employees.xin_profile_url'); ?>" name="twitter_profile" value="<?= $employee_detail['twitter_profile']; ?>">
                      </div>
                    </div>
                    <div class="form-group">
                      <label>
                        <?= lang('Employees.xin_google_plus'); ?>
                      </label>
                      <div class="input-group">
                        <div class="input-group-prepend"> <span class="input-group-text bg-googleplus text-white"> <i class="fab fa-google-plus-g"></i> </span> </div>
                        <input type="text" class="form-control" placeholder="<?= lang('Employees.xin_profile_url'); ?>" name="gplus_profile" value="<?= $employee_detail['gplus_profile']; ?>">
                      </div>
                    </div>
                    <div class="form-group">
                      <label>
                        <?= lang('Employees.xin_linkedin'); ?>
                      </label>
                      <div class="input-group">
                        <div class="input-group-prepend"> <span class="input-group-text bg-linkedin text-white"> <i class="fab fa-linkedin-in"></i> </span> </div>
                        <input type="text" class="form-control" placeholder="<?= lang('Employees.xin_profile_url'); ?>" name="linkedin_profile" value="<?= $employee_detail['linkedin_profile']; ?>">
                      </div>
                    </div>
                  </div>
                  <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary">
                      <?= lang('Employees.xin_update_social'); ?>
                    </button>
                  </div>
                  <?= form_close(); ?>
                </div>
                <div class="tab-pane fade" id="pills-bank" role="tabpanel" aria-labelledby="pills-bank-tab">
                  <?php $attributes = array('name' => 'edit_bankinfo', 'id' => 'edit_bankinfo', 'autocomplete' => 'off'); ?>
                  <?php $hidden = array('token' => $segment_id); ?>
                  <?= form_open('erp/employees/update_bankinfo', $attributes, $hidden); ?>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label>
                            <?= lang('Employees.xin_account_title'); ?>
                            <span class="text-danger">*</span></label>
                          <input type="text" class="form-control" placeholder="<?= lang('Employees.xin_account_title'); ?>" name="account_title" value="<?= $employee_detail['account_title']; ?>">
                        </div>
                      </div>
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label>
                            <?= lang('Employees.xin_account_number'); ?>
                            <span class="text-danger">*</span></label>
                          <input type="text" class="form-control" placeholder="<?= lang('Employees.xin_account_number'); ?>" name="account_number" value="<?= $employee_detail['account_number']; ?>">
                        </div>
                      </div>
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label>
                            <?= lang('Employees.xin_bank_name'); ?>
                            <span class="text-danger">*</span></label>
                          <?php
                          $current_bank = strtolower($employee_detail['bank_name'] ?? '');
                          $known_banks = ['bca', 'mandiri', 'bni', 'bri', 'bsi', 'bsm', 'bank syariah indonesia', 'cimb', 'cimb niaga', 'niaga', 'permata', 'danamon', 'muamalat', 'bank jago syariah', 'jago syariah', 'artos_syr', 'bank jago', 'jago', 'artos', 'btpn', 'jenius', 'bank neo commerce', 'neo', 'bby', 'seabank', 'sea', 'gopay', 'ovo', 'shopeepay', 'dana', 'linkaja'];
                          $is_known = in_array($current_bank, $known_banks) || empty($current_bank);
                          ?>
                          <select class="form-control" name="bank_name">
                              <option value=""></option>
                              <option value="BCA" <?= $current_bank === 'bca' ? 'selected' : ''; ?>>BCA</option>
                              <option value="Mandiri" <?= $current_bank === 'mandiri' ? 'selected' : ''; ?>>Mandiri</option>
                              <option value="BNI" <?= $current_bank === 'bni' ? 'selected' : ''; ?>>BNI</option>
                              <option value="BRI" <?= $current_bank === 'bri' ? 'selected' : ''; ?>>BRI</option>
                              <option value="BSI" <?= in_array($current_bank, ['bsi', 'bsm', 'bank syariah indonesia']) ? 'selected' : ''; ?>>BSI (Bank Syariah Indonesia)</option>
                              <option value="CIMB Niaga" <?= in_array($current_bank, ['cimb', 'cimb niaga', 'niaga']) ? 'selected' : ''; ?>>CIMB Niaga</option>
                              <option value="Permata" <?= $current_bank === 'permata' ? 'selected' : ''; ?>>Permata Bank</option>
                              <option value="Danamon" <?= $current_bank === 'danamon' ? 'selected' : ''; ?>>Danamon</option>
                              <option value="Muamalat" <?= $current_bank === 'muamalat' ? 'selected' : ''; ?>>Muamalat</option>
                              <option value="Bank Jago" <?= in_array($current_bank, ['bank jago', 'jago', 'artos']) ? 'selected' : ''; ?>>Bank Jago</option>
                              <option value="Bank Jago Syariah" <?= in_array($current_bank, ['bank jago syariah', 'jago syariah', 'artos_syr', 'artos syariah']) ? 'selected' : ''; ?>>Bank Jago Syariah</option>
                              <option value="BTPN" <?= in_array($current_bank, ['btpn', 'jenius']) ? 'selected' : ''; ?>>BTPN / Jenius</option>
                              <option value="Bank Neo Commerce" <?= in_array($current_bank, ['bank neo commerce', 'neo', 'bby']) ? 'selected' : ''; ?>>Bank Neo Commerce</option>
                              <option value="SeaBank" <?= in_array($current_bank, ['seabank', 'sea']) ? 'selected' : ''; ?>>SeaBank</option>
                              <option value="GoPay" <?= $current_bank === 'gopay' ? 'selected' : ''; ?>>GoPay</option>
                              <option value="OVO" <?= $current_bank === 'ovo' ? 'selected' : ''; ?>>OVO</option>
                              <option value="ShopeePay" <?= $current_bank === 'shopeepay' ? 'selected' : ''; ?>>ShopeePay</option>
                              <option value="DANA" <?= $current_bank === 'dana' ? 'selected' : ''; ?>>DANA</option>
                              <option value="LinkAja" <?= $current_bank === 'linkaja' ? 'selected' : ''; ?>>LinkAja</option>
                              <?php if (!$is_known): ?>
                                  <option value="<?= esc($employee_detail['bank_name']); ?>" selected><?= esc($employee_detail['bank_name']); ?> (Kustom)</option>
                              <?php endif; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label>
                            <?= lang('Employees.xin_iban'); ?>
                            <input type="text" class="form-control" placeholder="<?= lang('Employees.xin_iban'); ?>" name="iban" value="<?= $employee_detail['iban']; ?>">
                        </div>
                      </div>
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label>
                            <?= lang('Employees.xin_swift_code'); ?>
                            <input type="text" class="form-control" placeholder="<?= lang('Employees.xin_swift_code'); ?>" name="swift_code" value="<?= $employee_detail['swift_code']; ?>">
                        </div>
                      </div>
                      <div class="col-sm-12">
                        <div class="form-group">
                          <label>
                            <?= lang('Employees.xin_bank_branch'); ?> <span class="text-danger">*</span>
                          </label>
                          <textarea class="form-control" placeholder="<?= lang('Employees.xin_bank_branch'); ?>" name="bank_branch"><?= $employee_detail['bank_branch']; ?>
</textarea>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary">
                      <?= lang('Employees.xin_update_bank_info'); ?>
                    </button>
                  </div>
                  <?= form_close(); ?>
                </div>
                <div class="tab-pane fade" id="pills-contact" role="tabpanel" aria-labelledby="pills-contact-tab">
                  <?php $attributes = array('name' => 'edit_contact', 'id' => 'edit_contact', 'autocomplete' => 'off'); ?>
                  <?php $hidden = array('token' => $segment_id); ?>
                  <?= form_open('erp/employees/update_contact_info', $attributes, $hidden); ?>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-sm-12">
                        <div class="form-group">
                          <label>
                            <?= lang('Employees.xin_full_name'); ?>
                            <span class="text-danger">*</span></label>
                          <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-user"></i></span></div>
                            <input type="text" class="form-control" placeholder="<?= lang('Employees.xin_full_name'); ?>" name="contact_full_name" value="<?= $employee_detail['contact_full_name']; ?>">
                          </div>
                        </div>
                      </div>
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label>
                            <?= lang('Main.xin_contact_number'); ?>
                            <span class="text-danger">*</span></label>
                          <input type="text" class="form-control" placeholder="<?= lang('Main.xin_contact_number'); ?>" value="<?= $employee_detail['contact_phone_no']; ?>" name="contact_phone_no">
                        </div>
                      </div>
                      <div class="col-sm-6">
                        <div class="form-group">
                          <label>
                            <?= lang('Main.xin_email'); ?>
                            <span class="text-danger">*</span></label>
                          <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-envelope"></i></span></div>
                            <input type="text" class="form-control" placeholder="<?= lang('Main.xin_email'); ?>" value="<?= $employee_detail['contact_email']; ?>" name="contact_email">
                          </div>
                        </div>
                      </div>
                      <div class="col-sm-12">
                        <div class="form-group">
                          <label>
                            <?= lang('Main.xin_address'); ?> <span class="text-danger">*</span>
                          </label>
                          <textarea class="form-control" placeholder="<?= lang('Main.xin_address'); ?>" name="contact_address"><?= $employee_detail['contact_address']; ?>
</textarea>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary">
                      <?= lang('Employees.xin_update_contact'); ?>
                    </button>
                  </div>
                  <?= form_close(); ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff_exp1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade" id="user-set-experience" role="tabpanel" aria-labelledby="user-set-experience-tab">
          <div class="card user-profile-list">
            <div class="card-header">
              <h5><i data-feather="award" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Employees.xin_work_experience'); ?>
                </span></h5>
            </div>
            <div class="card-body">
              <div class="box-datatable table-responsive">
                <table class="table table-striped table-bordered dataTable" id="xin_table_experience" style="width:100%;">
                  <thead>
                    <tr>
                      <th><?= lang('Employees.xin_company_name'); ?></th>
                      <th><?= lang('Employees.xin_post'); ?></th>
                      <th><i class="fa fa-calendar"></i> <?= lang('Employees.xin_from_date'); ?></th>
                      <th><i class="fa fa-calendar"></i> <?= lang('Employees.xin_to_date'); ?></th>
                    </tr>
                  </thead>
                </table>
              </div>
            </div>
            <?php if (in_array('staff_exp2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
              <div class="card-header with-elements"> <span class="card-header-title mr-2"> <strong>
                    <?= lang('Main.xin_add_new'); ?>
                  </strong>
                  <?= lang('Employees.xin_work_experience'); ?>
                </span> </div>
              <?php $attributes = array('name' => 'add_experience', 'id' => 'add_experience', 'autocomplete' => 'off'); ?>
              <?php $hidden = array('token' => $segment_id, 'type' => 'add_record'); ?>
              <?= form_open('erp/employees/add_experience', $attributes, $hidden); ?>
              <div class="card-body pb-2">
                <div class="row">
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="company_name" class="control-label">
                        <?= lang('Employees.xin_company_name'); ?>
                        <span class="text-danger">*</span></label>
                      <input class="form-control" placeholder="<?= lang('Employees.xin_company_name'); ?>" name="company_name" type="text" value="">
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="post" class="control-label">
                        <?= lang('Employees.xin_post'); ?>
                        <span class="text-danger">*</span></label>
                      <input class="form-control" placeholder="<?= lang('Employees.xin_post'); ?>" name="post" type="text" value="">
                    </div>
                  </div>
                </div>
                <div class="row">
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="from_date" class="control-label">
                        <?= lang('Employees.xin_from_date'); ?>
                        <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <input class="form-control date" placeholder="<?= lang('Employees.xin_from_date'); ?>" name="from_date" type="text" value="">
                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                      </div>
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="to_date" class="control-label">
                        <?= lang('Employees.xin_to_date'); ?>
                        <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <input class="form-control date" placeholder="<?= lang('Employees.xin_to_date'); ?>" name="to_date" type="text" value="">
                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="row">
                  <div class="col-sm-12">
                    <div class="form-group">
                      <label for="description" class="control-label">
                        <?= lang('Main.xin_description'); ?>
                      </label>
                      <textarea class="form-control" placeholder="<?= lang('Main.xin_description'); ?>" name="description" rows="3"></textarea>
                    </div>
                  </div>
                </div>
              </div>
              <div class="card-footer text-right">
                <button type="submit" class="btn btn-primary">
                  <?= lang('Employees.xin_add_experience'); ?>
                </button>
              </div>
              <?= form_close(); ?>
            <?php } ?>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff_edu1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade" id="user-set-education" role="tabpanel" aria-labelledby="user-set-education-tab">
          <div class="card user-profile-list">
            <div class="card-header">
              <h5><i data-feather="book" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Employees.xin_education'); ?>
                </span></h5>
            </div>
            <div class="card-body">
              <div class="box-datatable table-responsive">
                <table class="table table-striped table-bordered dataTable" id="xin_table_education" style="width:100%;">
                  <thead>
                    <tr>
                      <th><?= lang('Employees.xin_school_university'); ?></th>
                      <th><?= lang('Employees.xin_degree'); ?></th>
                      <th><i class="fa fa-calendar"></i> <?= lang('Employees.xin_from_date'); ?></th>
                      <th><i class="fa fa-calendar"></i> <?= lang('Employees.xin_to_date'); ?></th>
                    </tr>
                  </thead>
                </table>
              </div>
            </div>
            <?php if (in_array('staff_edu2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
              <div class="card-header with-elements"> <span class="card-header-title mr-2"> <strong>
                    <?= lang('Main.xin_add_new'); ?>
                  </strong>
                  <?= lang('Employees.xin_education'); ?>
                </span> </div>
              <?php $attributes = array('name' => 'add_education', 'id' => 'add_education', 'autocomplete' => 'off'); ?>
              <?php $hidden = array('token' => $segment_id, 'type' => 'add_record'); ?>
              <?= form_open('erp/employees/add_education', $attributes, $hidden); ?>
              <div class="card-body pb-2">
                <div class="row">
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="school_university" class="control-label">
                        <?= lang('Employees.xin_school_university'); ?>
                        <span class="text-danger">*</span></label>
                      <input class="form-control" placeholder="<?= lang('Employees.xin_school_university'); ?>" name="school_university" type="text" value="">
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="degree" class="control-label">
                        <?= lang('Employees.xin_degree'); ?>
                        <span class="text-danger">*</span></label>
                      <input class="form-control" placeholder="<?= lang('Employees.xin_degree'); ?>" name="degree" type="text" value="">
                    </div>
                  </div>
                </div>
                <div class="row">
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="from_date" class="control-label">
                        <?= lang('Employees.xin_from_year'); ?>
                        <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <input class="form-control date" placeholder="<?= lang('Employees.xin_from_year'); ?>" name="from_year" type="text" value="">
                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                      </div>
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="to_date" class="control-label">
                        <?= lang('Employees.xin_to_year'); ?>
                        <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <input class="form-control date" placeholder="<?= lang('Employees.xin_to_year'); ?>" name="to_year" type="text" value="">
                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="row">
                  <div class="col-sm-12">
                    <div class="form-group">
                      <label for="description" class="control-label">
                        <?= lang('Main.xin_description'); ?>
                      </label>
                      <textarea class="form-control" placeholder="<?= lang('Main.xin_description'); ?>" name="description" rows="3"></textarea>
                    </div>
                  </div>
                </div>
              </div>
              <div class="card-footer text-right">
                <button type="submit" class="btn btn-primary">
                  <?= lang('Employees.xin_add_education'); ?>
                </button>
              </div>
              <?= form_close(); ?>
            <?php } ?>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company' || $usession['sup_user_id'] == $user_id) { ?>
        <div class="tab-pane fade" id="user-set-dc" role="tabpanel" aria-labelledby="user-set-dc-tab">
          <div class="card">
            <div class="card-header">
              <h5><i data-feather="edit-2" class="icon-svg-primary wid-20"></i><span class="p-l-5">Tanda Tangan Kontrak Digital</span></h5>
            </div>
            <div class="card-body">
              <?php if ($signed_contract): ?>
                <div class="alert alert-success">
                  Kontrak telah ditandatangani pada <?= $signed_contract['signed_at']; ?>
                  <a href="<?= site_url('erp/employees/print_contract/' . $segment_id); ?>" target="_blank" class="btn btn-sm btn-secondary float-right"><i class="feather icon-printer"></i> Print Kontrak</a>
                </div>
                <div class="text-center">
                  <h6>Tanda Tangan Anda:</h6>
                  <img src="<?= $signed_contract['signature_base64']; ?>" style="border: 1px solid #ccc; background: #fff; max-width: 100%;" />
                </div>
              <?php else: ?>
                <div id="contract-content" style="border: 1px solid #eee; padding: 20px; background: #f9f9f9; margin-bottom: 20px; max-height: 400px; overflow-y: auto;">
                  <h4 class="text-center">SURAT PERJANJIAN KERJA</h4>
                  <p>Pada hari ini, <strong><?= date('d-m-Y'); ?></strong>, kami yang bertanda tangan di bawah ini:</p>
                  <p><strong>Nama:</strong> <?= $result['first_name'] . ' ' . $result['last_name']; ?><br>
                    <strong>ID Karyawan:</strong> <?= $employee_detail['employee_id']; ?>
                  </p>
                  <p>Menyatakan dengan sesungguhnya bahwa:</p>
                  <ol>
                    <li>Saya bersedia mentaati segala peraturan perusahaan yang berlaku.</li>
                    <li>Saya akan melaksanakan tugas dan tanggung jawab dengan penuh kejujuran.</li>
                    <li>Saya bersedia menjaga kerahasiaan data dan informasi milik perusahaan.</li>
                    <li>Saya mengerti bahwa pelanggaran terhadap peraturan perusahaan dapat berakibat sanksi hingga pemutusan hubungan kerja.</li>
                  </ol>
                  <p>Demikian pernyataan ini saya buat dengan penuh kesadaran dan tanpa paksaan dari pihak manapun.</p>
                </div>
                <div class="alert alert-info">Silakan tanda tangan pada kotak di bawah ini untuk menyetujui kontrak.</div>
                <div class="signature-wrapper" style="border: 1px solid #ccc; width: 100%; height: 250px; background: #fff; margin-bottom: 10px; position: relative;">
                  <canvas id="signature-pad" style="width: 100%; height: 100%; cursor: crosshair;"></canvas>
                </div>
                <div class="text-right">
                  <button type="button" class="btn btn-secondary btn-sm" id="clear-signature">Hapus Tanda Tangan</button>
                  <button type="button" class="btn btn-primary" id="save-signature">Simpan & Tanda Tangani</button>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff_fam1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade" id="user-set-family" role="tabpanel" aria-labelledby="user-set-family-tab">
          <div class="card user-profile-list">
            <div class="card-header">
              <h5><i data-feather="users" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Employees.xin_family_info'); ?>
                </span></h5>
            </div>
            <div class="card-body">
              <div class="box-datatable table-responsive">
                <table class="table table-striped table-bordered dataTable" id="xin_table_family" style="width:100%;">
                  <thead>
                    <tr>
                      <th><?= lang('Employees.xin_member_name'); ?></th>
                      <th><?= lang('Employees.xin_relation'); ?></th>
                      <th><i class="fa fa-calendar"></i> <?= lang('Employees.xin_date_of_birth'); ?></th>
                      <th><?= lang('Employees.xin_occupation'); ?></th>
                      <th><?= lang('Employees.xin_phone_number'); ?></th>
                    </tr>
                  </thead>
                </table>
              </div>
            </div>
            <?php if (in_array('staff_fam2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
              <div class="card-header with-elements"> <span class="card-header-title mr-2"> <strong>
                    <?= lang('Main.xin_add_new'); ?>
                  </strong>
                  <?= lang('Employees.xin_family_info'); ?>
                </span> </div>
              <?php $attributes = array('name' => 'add_family', 'id' => 'add_family', 'autocomplete' => 'off'); ?>
              <?php $hidden = array('token' => $segment_id, 'type' => 'add_record'); ?>
              <?= form_open('erp/employees/add_family', $attributes, $hidden); ?>
              <div class="card-body pb-2">
                <div class="row">
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="member_name" class="control-label">
                        <?= lang('Employees.xin_member_name'); ?>
                        <span class="text-danger">*</span></label>
                      <input class="form-control" placeholder="<?= lang('Employees.xin_member_name'); ?>" name="member_name" type="text" value="">
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="relation" class="control-label">
                        <?= lang('Employees.xin_relation'); ?>
                        <span class="text-danger">*</span></label>
                      <select class="form-control" name="relation" data-plugin="select_hrm" data-placeholder="<?= lang('Employees.xin_relation'); ?>">
                        <option value=""></option>
                        <option value="1"><?= lang('Employees.xin_husband'); ?></option>
                        <option value="2"><?= lang('Employees.xin_wife'); ?></option>
                        <option value="3"><?= lang('Employees.xin_child'); ?></option>
                        <option value="4"><?= lang('Employees.xin_parent'); ?></option>
                        <option value="5"><?= lang('Employees.xin_sibling'); ?></option>
                      </select>
                    </div>
                  </div>
                </div>
                <div class="row">
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="date_of_birth" class="control-label">
                        <?= lang('Employees.xin_date_of_birth'); ?>
                        <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <input class="form-control date" placeholder="<?= lang('Employees.xin_date_of_birth'); ?>" name="date_of_birth" type="text" value="">
                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                      </div>
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <div class="form-group">
                      <label for="occupation" class="control-label">
                        <?= lang('Employees.xin_occupation'); ?>
                      </label>
                      <input class="form-control" placeholder="<?= lang('Employees.xin_occupation'); ?>" name="occupation" type="text" value="">
                    </div>
                  </div>
                  <div class="col-sm-12">
                    <div class="form-group">
                      <label for="phone_number" class="control-label">
                        <?= lang('Employees.xin_phone_number'); ?>
                      </label>
                      <input class="form-control" placeholder="<?= lang('Employees.xin_phone_number'); ?>" name="phone_number" type="text" value="">
                    </div>
                  </div>
                </div>
              </div>
              <div class="card-footer text-right">
                <button type="submit" class="btn btn-primary">
                  <?= lang('Employees.xin_add_family'); ?>
                </button>
              </div>
              <?= form_close(); ?>
            <?php } ?>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff_borrow1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade" id="user-set-borrowing" role="tabpanel" aria-labelledby="user-set-borrowing-tab">
          <div class="card user-profile-list">
            <div class="card-header">
              <h5><i data-feather="command" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Employees.xin_borrowed_assets'); ?>
                </span></h5>
            </div>
            <div class="card-body">
              <div class="box- datatable table-responsive">
                <table class="table table-striped table-bordered dataTable" id="xin_table_borrowing" style="width:100%;">
                  <thead>
                    <tr>
                      <th><?= lang('Employees.xin_asset_name'); ?></th>
                      <th><?= lang('Employees.xin_start_date'); ?></th>
                      <th><?= lang('Employees.xin_end_date'); ?></th>
                    </tr>
                  </thead>
                </table>
              </div>
            </div>
            <?php if (in_array('staff_borrow2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
              <div class="card-header with-elements"> <span class="card-header-title mr-2"> <strong>
                    <?= lang('Main.xin_add_new'); ?>
                  </strong>
                  <?= lang('Employees.xin_borrowing_goods'); ?>
                </span> </div>
              <?php $attributes = array('name' => 'add_borrowing_asset', 'id' => 'add_borrowing_asset', 'autocomplete' => 'off'); ?>
              <?php $hidden = array('token' => $segment_id, 'type' => 'add_record'); ?>
              <?= form_open('erp/employees/add_borrowing_asset', $attributes, $hidden); ?>
              <div class="card-body pb-2">
                <div class="row">
                  <div class="col-sm-4">
                    <div class="form-group">
                      <label for="asset_id" class="control-label">
                        <?= lang('Employees.xin_asset_name'); ?>
                        <span class="text-danger">*</span></label>
                      <select class="form-control" name="asset_id" data-plugin="select_hrm" data-placeholder="<?= lang('Employees.xin_asset_name'); ?>">
                        <option value=""></option>
                        <?php foreach ($all_assets as $asset): ?>
                          <option value="<?= $asset['assets_id']; ?>"><?= $asset['name']; ?> (<?= $asset['company_asset_code']; ?>)</option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                  <div class="col-sm-4">
                    <div class="form-group">
                      <label for="start_date" class="control-label">
                        <?= lang('Employees.xin_start_date'); ?>
                        <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <input class="form-control date" placeholder="<?= lang('Employees.xin_start_date'); ?>" name="start_date" type="text" value="">
                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                      </div>
                    </div>
                  </div>
                  <div class="col-sm-4">
                    <div class="form-group">
                      <label for="end_date" class="control-label">
                        <?= lang('Employees.xin_end_date'); ?>
                        <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <input class="form-control date" placeholder="<?= lang('Employees.xin_end_date'); ?>" name="end_date" type="text" value="">
                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                      </div>
                    </div>
                  </div>
                  <div class="col-sm-12">
                    <div class="form-group">
                      <label for="description" class="control-label">
                        <?= lang('Main.xin_description'); ?>
                      </label>
                      <textarea class="form-control" placeholder="<?= lang('Main.xin_description'); ?>" name="description" rows="3"></textarea>
                    </div>
                  </div>
                </div>
              </div>
              <div class="card-footer text-right">
                <button type="submit" class="btn btn-primary">
                  <?= lang('Employees.xin_add_borrowing'); ?>
                </button>
              </div>
              <?= form_close(); ?>
            <?php } ?>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade" id="user-set-picture" role="tabpanel" aria-labelledby="user-set-picture-tab">
          <div class="card">
            <div class="card-header">
              <h5><i data-feather="image" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Main.xin_e_details_profile_picture'); ?>
                </span></h5>
            </div>
            <div class="card-body pb-2">
              <div class="box-body">
                <?php $attributes = array('name' => 'edit_user_photo', 'id' => 'edit_user_photo', 'autocomplete' => 'off'); ?>
                <?php $hidden = array('token' => $segment_id); ?>
                <?= form_open('erp/employees/update_profile_photo', $attributes, $hidden); ?>
                <div class="form-body">
                  <div class="row">
                    <div class="col-md-12">
                      <div class="form-group">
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
            <div class="card-footer text-right">
              <button type="submit" class="btn btn-primary">
                <?= lang('Employees.xin_update_pic'); ?>
              </button>
            </div>
            <?= form_close(); ?>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade" id="user-set-account" role="tabpanel" aria-labelledby="user-set-account-tab">
          <div class="card">
            <div class="card-header">
              <h5> <i data-feather="book" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Main.xin_account_info'); ?>
                </span> <small class="text-muted d-block m-l-25 m-t-5">
                  <?= lang('Employees.xin_change_account_info'); ?>
                </small> </h5>
            </div>
            <?php $attributes = array('name' => 'edit_user', 'id' => 'edit_account', 'autocomplete' => 'off'); ?>
            <?php $hidden = array('token' => $segment_id); ?>
            <?= form_open('erp/employees/update_account_info', $attributes, $hidden); ?>
            <div class="card-body">
              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group">
                    <label>
                      <?= lang('Main.dashboard_username'); ?>
                      <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-user"></i></span></div>
                      <input class="form-control" placeholder="<?= lang('Main.dashboard_username'); ?>" name="username" type="text" value="<?= $result['username']; ?>">
                    </div>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group">
                    <label>
                      <?= lang('Employees.xin_account_email'); ?>
                      <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-envelope"></i></span></div>
                      <input class="form-control" placeholder="<?= lang('Employees.xin_account_email'); ?>" name="email" type="text" value="<?= $result['email']; ?>">
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="submit" class="btn btn-primary">
                <?= lang('Main.xin_save'); ?>
              </button>
            </div>
            <?= form_close(); ?>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade" id="user-set-password" role="tabpanel" aria-labelledby="user-set-password-tab">
          <div class="alert alert-warning" role="alert">
            <h5 class="alert-heading"><i class="feather icon-alert-circle mr-2"></i>
              <?= lang('Main.xin_alert'); ?>
            </h5>
            <p>
              <?= lang('Main.xin_dont_share_password'); ?>
            </p>
          </div>
          <div class="card">
            <div class="card-header">
              <h5><i data-feather="shield" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Main.header_change_password'); ?>
                </span></h5>
            </div>
            <?php $attributes = array('name' => 'change_password', 'id' => 'change_password', 'autocomplete' => 'off'); ?>
            <?php $hidden = array('token' => $segment_id); ?>
            <?= form_open('erp/employees/update_password', $attributes, $hidden); ?>
            <div class="card-body">
              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group">
                    <label>
                      <?= lang('Main.xin_current_password'); ?>
                    </label>
                    <div class="input-group">
                      <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-eye"></i></span></div>
                      <input type="password" readonly="readonly" class="form-control" name="pass" placeholder="<?= lang('Main.xin_current_password'); ?>" value="********">
                    </div>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group">
                    <label>
                      <?= lang('Main.xin_new_password'); ?>
                      <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-eye"></i></span></div>
                      <input type="password" class="form-control" name="new_password" placeholder="<?= lang('Main.xin_new_password'); ?>">
                    </div>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group">
                    <label>
                      <?= lang('Main.xin_repeat_new_password'); ?>
                      <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-eye"></i></span></div>
                      <input type="password" class="form-control" name="confirm_password" placeholder="<?= lang('Main.xin_repeat_new_password'); ?>">
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="submit" class="btn btn-danger">
                <?= lang('Main.header_change_password'); ?>
              </button>
            </div>
            <?= form_close(); ?>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade" id="user-set-document" role="tabpanel" aria-labelledby="user-set-document-tab">
          <div class="card user-profile-list">
            <div class="card-header">
              <h5><i data-feather="file-plus" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Employees.xin_documents'); ?>
                </span></h5>
            </div>
            <div class="card-body">
              <div class="box-datatable table-responsive">
                <table class="table table-striped table-bordered dataTable" id="xin_table_document" style="width:100%;">
                  <thead>
                    <tr>
                      <th><?= lang('Employees.xin_document_name'); ?></th>
                      <th><?= lang('Employees.xin_document_type'); ?></th>
                      <th><?= lang('Employees.xin_document_file'); ?></th>
                    </tr>
                  </thead>
                </table>
              </div>
            </div>
            <div class="card-header with-elements"> <span class="card-header-title mr-2"> <strong>
                  <?= lang('Main.xin_add_new'); ?>
                </strong>
                <?= lang('Employees.xin_document'); ?>
              </span> </div>
            <?php $attributes = array('name' => 'user_document', 'id' => 'user_document', 'autocomplete' => 'off'); ?>
            <?php $hidden = array('token' => $segment_id); ?>
            <?= form_open_multipart('erp/employees/add_document', $attributes, $hidden); ?>
            <div class="card-body pb-2">
              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group">
                    <label for="date_of_expiry" class="control-label">
                      <?= lang('Employees.xin_document_name'); ?>
                      <span class="text-danger">*</span></label>
                    <input class="form-control" placeholder="<?= lang('Employees.xin_document_name'); ?>" name="document_name" type="text">
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group">
                    <label for="title" class="control-label">
                      <?= lang('Employees.xin_document_type'); ?>
                      <span class="text-danger">*</span></label>
                    <input class="form-control" placeholder="<?= lang('Employees.xin_document_eg_payslip_etc'); ?>" name="document_type" type="text">
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-sm-12">
                  <div class="form-group">
                    <label for="logo">
                      <?= lang('Employees.xin_document_file'); ?>
                      <span class="text-danger">*</span> </label>
                    <div class="custom-file">
                      <input type="file" class="custom-file-input" name="document_file">
                      <label class="custom-file-label">
                        <?= lang('Main.xin_choose_file'); ?>
                      </label>
                      <small>
                        <?= lang('Employees.xin_e_details_d_type_file'); ?>
                      </small>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="submit" class="btn btn-primary">
                <?= lang('Employees.xin_add_document'); ?>
              </button>
            </div>
            <?= form_close(); ?>
          </div>
        </div>
      <?php } ?>
      <?php if (in_array('staff4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="tab-pane fade" id="user-set-agenda" role="tabpanel" aria-labelledby="user-set-agenda-tab">
          <div class="card">
            <div class="card-header">
              <h5><i data-feather="package" class="icon-svg-primary wid-20"></i><span class="p-l-5">
                  <?= lang('Employees.xin_timesheet_agenda'); ?>
                </span></h5>
            </div>
            <div class="card-body">
              <ul class="nav nav-tabs  mb-3" id="pills-tab" role="tablist">
                <li class="nav-item"> <a class="nav-link active" id="pills-leave_request-tab" data-toggle="tab" href="#pills-leave_request" role="tab" aria-controls="pills-leave_request" aria-selected="false">
                    <?= lang('Leave.left_leave_request'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-expense_claim-tab" data-toggle="tab" href="#pills-expense_claim" role="tab" aria-controls="pills-expense_claim" aria-selected="true">
                    <?= lang('Dashboard.dashboard_expense_claim'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-loan-tab" data-toggle="tab" href="#pills-loan" role="tab" aria-controls="pills-loan" aria-selected="false">
                    <?= lang('Main.xin_request_loan'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-travel-tab" data-toggle="tab" href="#pills-travel" role="tab" aria-controls="pills-travel" aria-selected="false">
                    <?= lang('Dashboard.dashboard_travel_request'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-advance_salary-tab" data-toggle="tab" href="#pills-advance_salary" role="tab" aria-controls="pills-advance_salary" aria-selected="false">
                    <?= lang('Main.xin_advance_salary'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-overtime-tab" data-toggle="tab" href="#pills-overtime" role="tab" aria-controls="pills-overtime" aria-selected="false">
                    <?= lang('Dashboard.xin_overtime_request'); ?>
                  </a> </li>

                <li class="nav-item"> <a class="nav-link" id="pills-awards-tab" data-toggle="tab" href="#pills-awards" role="tab" aria-controls="pills-awards" aria-selected="false">
                    <?= lang('Dashboard.left_awards'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-projects-tab" data-toggle="tab" href="#pills-projects" role="tab" aria-controls="pills-projects" aria-selected="false">
                    <?= lang('Dashboard.left_projects'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-tasks-tab" data-toggle="tab" href="#pills-tasks" role="tab" aria-controls="pills-tasks" aria-selected="false">
                    <?= lang('Dashboard.left_tasks'); ?>
                  </a> </li>
                <li class="nav-item"> <a class="nav-link" id="pills-payslip-tab" data-toggle="tab" href="#pills-payslip" role="tab" aria-controls="pills-payslip" aria-selected="false">
                    <?= lang('Dashboard.xin_payslip_history'); ?>
                  </a> </li>
              </ul>
              <div class="tab-content" id="pills-tabContent">
                <div class="tab-pane fade active show" id="pills-leave_request" role="tabpanel" aria-labelledby="pills-leave_request-tab">
                  <div class="user-profile-list <?php echo $get_animate; ?>">
                    <div class="card-header">
                      <h5>
                        <?= lang('Main.xin_list_all'); ?>
                        <?= lang('Leave.left_leave'); ?>
                      </h5>
                    </div>
                    <div class="m-t-20">
                      <div class="box-datatable table-responsive">
                        <table class="datatables-demo table table-striped table-bordered" id="xin_table_leave">
                          <thead>
                            <tr>
                              <th><?= lang('Dashboard.dashboard_employee'); ?></th>
                              <th><?= lang('Leave.xin_leave_type'); ?></th>
                              <th><i class="fa fa-calendar"></i>
                                <?= lang('Leave.xin_leave_duration'); ?></th>
                              <th><?= lang('Leave.xin_leave_days'); ?></th>
                              <th><i class="fa fa-calendar"></i>
                                <?= lang('Leave.xin_applied_on'); ?></th>
                              <th><?= lang('Main.dashboard_xin_status'); ?></th>
                            </tr>
                          </thead>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="tab-pane fade" id="pills-expense_claim" role="tabpanel" aria-labelledby="pills-expense_claim-tab">
                  <div class="user-profile-list <?php echo $get_animate; ?>">
                    <div class="card-header">
                      <h5>
                        <?= lang('Main.xin_list_all'); ?>
                        <?= lang('Dashboard.dashboard_expense_claim'); ?>
                      </h5>
                    </div>
                    <div class="m-t-20">
                      <div class="box-datatable table-responsive">
                        <table class="table table-striped table-bordered" id="xin_emp_expense">
                          <thead>
                            <tr>
                              <th><?= lang('Employees.xin_account_title'); ?></th>
                              <th><?= lang('Invoices.xin_amount'); ?></th>
                              <th><?= lang('Dashboard.xin_category'); ?></th>
                              <th><?= lang('Main.xin_payment_method'); ?></th>
                              <th><?= lang('Main.xin_e_details_date'); ?></th>
                            </tr>
                          </thead>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="tab-pane fade" id="pills-loan" role="tabpanel" aria-labelledby="pills-loan-tab">
                  <div class="<?php echo $get_animate; ?>">
                    <div class="card-header">
                      <h5>
                        <?= lang('Main.xin_list_all'); ?>
                        <?= lang('Main.xin_request_loan'); ?>
                      </h5>
                    </div>
                    <div class="m-t-20">
                      <div class="box-datatable table-responsive">
                        <table class="datatables-demo table table-striped table-bordered" id="xin_table_loan">
                          <thead>
                            <tr>
                              <th width="200"><?= lang('Dashboard.dashboard_employee'); ?></th>
                              <th><?= lang('Invoices.xin_amount'); ?></th>
                              <th> <?= lang('Employees.xin_award_month_year'); ?></th>
                              <th> <?= lang('Main.xin_one_time_deduct'); ?></th>
                              <th> <?= lang('Main.xin_emi'); ?></th>
                              <th> <?= lang('Main.xin_created_at'); ?></th>
                            </tr>
                          </thead>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="tab-pane fade" id="pills-travel" role="tabpanel" aria-labelledby="pills-travel-tab">
                  <div class="user-profile-list <?php echo $get_animate; ?>">
                    <div class="card-header">
                      <h5>
                        <?= lang('Main.xin_list_all'); ?>
                        <?= lang('Dashboard.dashboard_travel_request'); ?>
                      </h5>
                    </div>
                    <div class="m-t-20">
                      <div class="box-datatable table-responsive">
                        <table class="datatables-demo table table-striped table-bordered" id="xin_table_travel">
                          <thead>
                            <tr>
                              <th><i class="fa fa-user"></i>
                                <?= lang('Dashboard.dashboard_employee'); ?></th>
                              <th><?= lang('Employees.xin_visit_place'); ?></th>
                              <th><?= lang('Employees.xin_visit_purpose'); ?></th>
                              <th><?= lang('Employees.xin_arragement_type'); ?></th>
                              <th> <?= lang('Employees.xin_actual_travel_budget'); ?></th>
                              <th><i class="fa fa-calendar"></i>
                                <?= lang('Projects.xin_end_date'); ?></th>
                            </tr>
                          </thead>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="tab-pane fade" id="pills-advance_salary" role="tabpanel" aria-labelledby="pills-advance_salary-tab">
                  <div class="<?php echo $get_animate; ?>">
                    <div class="card-header">
                      <h5>
                        <?= lang('Main.xin_list_all'); ?>
                        <?= lang('Main.xin_advance_salary'); ?>
                      </h5>
                    </div>
                    <div class="m-t-20">
                      <div class="box-datatable table-responsive">
                        <table class="datatables-demo table table-striped table-bordered" id="xin_table_ad_salary">
                          <thead>
                            <tr>
                              <th width="200"><?= lang('Dashboard.dashboard_employee'); ?></th>
                              <th><?= lang('Invoices.xin_amount'); ?></th>
                              <th> <?= lang('Employees.xin_award_month_year'); ?></th>
                              <th> <?= lang('Main.xin_one_time_deduct'); ?></th>
                              <th> <?= lang('Main.xin_emi'); ?></th>
                              <th> <?= lang('Main.xin_created_at'); ?></th>
                            </tr>
                          </thead>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="tab-pane fade" id="pills-overtime" role="tabpanel" aria-labelledby="pills-overtime-tab">
                  <div class="<?php echo $get_animate; ?>">
                    <div class="card-header">
                      <h5>
                        <?= lang('Main.xin_list_all'); ?>
                        <?= lang('Main.xin_request_loan'); ?>
                      </h5>
                    </div>
                    <div class="m-t-20">
                      <div class="box-datatable table-responsive">
                        <table class="datatables-demo table table-striped table-bordered" id="xin_table_overtime" style="width:100%;">
                          <thead>
                            <tr>
                              <th><?= lang('Dashboard.dashboard_employee'); ?></th>
                              <th><?= lang('Main.xin_e_details_date'); ?></th>
                              <th><?= lang('Employees.xin_shift_in_time'); ?></th>
                              <th><?= lang('Employees.xin_shift_out_time'); ?></th>
                              <th><?= lang('Attendance.xin_overtime_thours'); ?></th>
                              <th><?= lang('Main.dashboard_xin_status'); ?></th>
                            </tr>
                          </thead>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="tab-pane fade" id="pills-awards" role="tabpanel" aria-labelledby="pills-awards-tab">
                  <div class="user-profile-list <?php echo $get_animate; ?>">
                    <div class="card-header">
                      <h5>
                        <?= lang('Main.xin_list_all'); ?>
                        <?= lang('Dashboard.left_awards'); ?>
                      </h5>
                    </div>
                    <div class="m-t-20">
                      <div class="box-datatable table-responsive">
                        <table class="datatables-demo table table-striped table-bordered" id="xin_table_awards" style="width:100%;">
                          <thead>
                            <tr>
                              <th width="200">
                                <?= lang('Employees.xin_award_type'); ?></th>
                              <th><i class="fa fa-user small"></i>
                                <?= lang('Dashboard.dashboard_employee'); ?></th>
                              <th> <?= lang('Employees.xin_award_gift'); ?></th>
                              <th> <?= lang('Employees.xin_award_cash'); ?></th>
                              <th> <?= lang('Employees.xin_award_month_year'); ?></th>
                            </tr>
                          </thead>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="tab-pane fade" id="pills-projects" role="tabpanel" aria-labelledby="pills-projects-tab">
                  <div class="user-profile-list <?php echo $get_animate; ?>">
                    <div class="card-header">
                      <h5>
                        <?= lang('Main.xin_list_all'); ?>
                        <?= lang('Dashboard.left_projects'); ?>
                      </h5>
                    </div>
                    <div class="m-t-20">
                      <div class="box-datatable table-responsive">
                        <table class="datatables-demo table table-striped table-bordered" id="xin_table_projects" style="width:100%;">
                          <thead>
                            <tr>
                              <th><?php echo lang('Dashboard.left_projects'); ?></th>
                              <th><?php echo lang('Projects.xin_client'); ?></th>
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
                <div class="tab-pane fade" id="pills-tasks" role="tabpanel" aria-labelledby="pills-tasks-tab">
                  <div class="user-profile-list <?php echo $get_animate; ?>">
                    <div class="card-header">
                      <h5>
                        <?= lang('Main.xin_list_all'); ?>
                        <?= lang('Dashboard.left_tasks'); ?>
                      </h5>
                    </div>
                    <div class="m-t-20">
                      <div class="box-datatable table-responsive">
                        <table class="datatables-demo table table-striped table-bordered" id="xin_table_tasks" style="width:100%;">
                          <thead>
                            <tr>
                              <th><?php echo lang('Dashboard.xin_title'); ?></th>
                              <th><i class="fa fa-user"></i> <?php echo lang('Projects.xin_project_users'); ?></th>
                              <th><i class="fa fa-calendar"></i> <?php echo lang('Projects.xin_start_date'); ?></th>
                              <th><i class="fa fa-calendar"></i> <?php echo lang('Projects.xin_end_date'); ?></th>
                              <th><?php echo lang('Projects.xin_status'); ?></th>
                            </tr>
                          </thead>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="tab-pane fade" id="user-set-payslip" role="tabpanel" aria-labelledby="user-set-payslip-tab">
                  <div class="user-profile-list <?php echo $get_animate; ?>">
                    <div class="card-header">
                      <h5>
                        <?= lang('Dashboard.xin_payslip_history'); ?>
                      </h5>
                    </div>
                    <div class="m-t-20">
                      <div class="box-datatable table-responsive">
                        <table class="datatables-demo table table-striped table-bordered" id="xin_table_payslip" style="width:100%;">
                          <thead>
                            <tr>
                              <th><?= lang('Dashboard.dashboard_employee'); ?></th>
                              <th><?= lang('Payroll.xin_net_payable'); ?></th>
                              <th><?= lang('Payroll.xin_salary_month'); ?></th>
                              <th><?= lang('Payroll.xin_pay_date'); ?></th>
                            </tr>
                          </thead>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        <?php } ?>
        </div>
    </div>
    <input type="hidden" name="csrf_token" value="<?= csrf_hash(); ?>" />
    <!-- [] end -->
  </div>
  <!-- bagian salary dan hourly rate -->
  <script>
    // Fungsi untuk memformat angka saat user mengetik
    function formatToIDR(inputId) {
      const el = document.getElementById(inputId);
      el.addEventListener('input', function(e) {
        let val = e.target.value.replace(/\D/g, '');
        val = val.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        e.target.value = val;
      });
    }

    // Panggil fungsi untuk kedua input
    formatToIDR('basic_salaryDisplay');
    formatToIDR('hourly_rateDisplay');
  </script>
  <!-- bagian allowance -->
  <script>
    function formatToIDR(inputId) {
      const el = document.getElementById(inputId);
      el.addEventListener('input', function(e) {
        // Hanya ambil angka dengan menghapus karakter non-digit
        let val = e.target.value.replace(/\D/g, '');
        // Tambahkan titik sebagai pemisah ribuan
        val = val.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        e.target.value = val;
      });
    }

    // Panggil fungsi untuk input contract_amount
    formatToIDR('contract_amountDisplay');
  </script>
  <!-- bagian commissions -->
  <script>
    // 1) Format input saat user mengetik
    document.addEventListener('DOMContentLoaded', function() {
      const el = document.getElementById('commissions_contract_amountDisplay');
      if (!el) return;

      // Saat user mengetik
      el.addEventListener('input', function(e) {
        // Hanya digit
        let val = e.target.value.replace(/\D/g, '');
        // Sisipkan titik setiap 3 digit
        val = val.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        e.target.value = val;
      });

      // 2) Hapus semua titik sebelum submit, agar terkirim sebagai "1234"
      const form = document.getElementById('user_commissions');
      if (form) {
        form.addEventListener('submit', function() {
          el.value = el.value.replace(/\./g, '');
        });
      }
    });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
  <script>
    $(document).ready(function() {
      const canvas = document.querySelector("#signature-pad");
      if (canvas) {
        const signaturePad = new SignaturePad(canvas);

        function resizeCanvas() {
          const ratio = Math.max(window.devicePixelRatio || 1, 1);
          canvas.width = canvas.offsetWidth * ratio;
          canvas.height = canvas.offsetHeight * ratio;
          canvas.getContext("2d").scale(ratio, ratio);
          signaturePad.clear();
        }
        window.onresize = resizeCanvas;
        resizeCanvas();

        // Fix for signature pad not working inside hidden Bootstrap tab
        $('a[href="#user-set-dc"]').on('shown.bs.tab', function(e) {
          resizeCanvas();
        });

        $("#clear-signature").on("click", function() {
          signaturePad.clear();
        });

        $("#save-signature").on("click", function() {
          if (signaturePad.isEmpty()) {
            toastr.error("Silakan tanda tangan terlebih dahulu.");
            return;
          }

          const signatureData = signaturePad.toDataURL();
          const token = "<?= $segment_id; ?>";
          const contract_text = $("#contract-content").html();

          $.ajax({
            url: "<?= site_url('erp/employees/sign_contract') ?>",
            type: "POST",
            data: {
              type: "sign_contract",
              token: token,
              signature: signatureData,
              contract_text: contract_text,
              [csrfName]: csrfHash
            },
            dataType: "json",
            success: function(JSON) {
              if (JSON.error && JSON.error != '') {
                toastr.error(JSON.error);
                if (JSON.csrf_hash) csrfHash = JSON.csrf_hash;
              } else {
                toastr.success(JSON.result);
                location.reload();
              }
            }
          });
        });
      }
    });
  </script>
  <!-- bagian statutory deductions -->
  <script>
    function formatToIDR(inputId) {
      const el = document.getElementById(inputId);
      el.addEventListener('input', function(e) {
        // Hanya ambil angka dengan menghapus karakter non-digit
        let val = e.target.value.replace(/\D/g, '');
        // Tambahkan titik sebagai pemisah ribuan
        val = val.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        e.target.value = val;
      });
    }

    // Panggil fungsi untuk input contract_amount
    formatToIDR('deductions_contract_amountDisplay');
  </script>
  <!-- bagian reimbursements -->
  <script>
    function formatToIDR(inputId) {
      const el = document.getElementById(inputId);
      el.addEventListener('input', function(e) {
        // Hanya ambil angka dengan menghapus karakter non-digit
        let val = e.target.value.replace(/\D/g, '');
        // Tambahkan titik sebagai pemisah ribuan
        val = val.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        e.target.value = val;
      });
    }

    // Panggil fungsi untuk input contract_amount
    formatToIDR('reimbursements_contract_amountDisplay');
  </script>

  <script>
    // Inisialisasi token CSRF awal dari PHP
    let csrfName = '<?= csrf_token() ?>';
    let csrfHash = '<?= csrf_hash() ?>';

    $(document).ready(function() {
      // Handler edit modal untuk experience, education, dan family
      $('.view-modal-data').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        var field_type = button.data('field_type');
        var field_id = button.data('field_id');
        if (field_type === 'experience' || field_type === 'education' || field_type === 'family' || field_type === 'borrowing') {
          $.ajax({
            url: '<?= site_url("erp/employees/dialog_user_data"); ?>',
            type: 'GET',
            data: 'jd=1&data=' + field_type + '&type=' + field_type + '&field_id=' + field_id + '&uid=<?= $user_id; ?>',
            success: function(response) {
              if (response) {
                $("#ajax_view_modal").html(response);
              }
            }
          });
        }
      });


      $('#user_optional').on('submit', function(e) {
        e.preventDefault();

        var form = $(this);
        var saveButton = form.find('button[type="submit"]');

        // Disable tombol dan ubah jadi loading
        saveButton.prop('disabled', true).html('<?= lang('potongan.gagal_simpan'); ?>...');

        var formData = new FormData(this);
        formData.append(csrfName, csrfHash);

        $.ajax({
          url: form.attr('action'),
          type: 'POST',
          data: formData,
          dataType: 'json',
          contentType: false,
          processData: false,
          success: function(response) {
            if (response.result) {
              toastr.success(response.result);
              form[0].reset();
              saveButton.prop('disabled', false).html('<?= lang('potongan.simpan'); ?>');
              $('#optional_amountDisplay').val('');
              $('#optional_amount').val('');
              if (typeof xin_table_optional_deductions !== 'undefined') {
                $('#xin_table_optional_deductions').DataTable().ajax.reload(null, false);
              }
            } else {
              toastr.error(response.error || '<?= lang('potongan.gagal_simpan'); ?>');
              saveButton.prop('disabled', false).html('<?= lang('potongan.simpan'); ?>');
            }
            // Update CSRF token
            if (response.csrf_name && response.csrf_hash) {
              csrfName = response.csrf_name;
              csrfHash = response.csrf_hash;
            }
          },
          error: function(xhr) {
            console.error(xhr.responseText);
            toastr.error('<?= lang('potongan.error_kirim'); ?>');
            saveButton.prop('disabled', false).html('<?= lang('potongan.simpan'); ?>');
          },
        });
      });

      // INISIALISASI DATATABLE
      const xin_table_optional_deductions = $('#xin_table_optional_deductions').DataTable({
        processing: true,
        serverSide: false,
        ajax: {
          url: "<?= site_url('erp/employees/optional_deductions_list/' . $user_id) ?>",
          type: 'GET',
        },
        columns: [{
            data: 'option_title'
          },
          {
            data: 'option',
            orderable: false,
            render: function(data) {
              return `
              <div class="action-buttons" style="display:flex; gap:5px;">
                <button class="btn btn-sm btn-primary edit-optional-btn" data-id="${data}" title="<?= lang('potongan.edit'); ?>" data-toggle="tooltip"><i class="fa fa-edit"></i></button>
                <button type="button" class="btn btn-danger btn-sm btn-delete" data-id="${data}" title="<?= lang('potongan.hapus'); ?>"><i class="fas fa-trash-alt"></i></button>
              </div>
            `;
            }
          },
          {
            data: 'month'
          },
          {
            data: 'contract_amount'
          }
        ],
        order: [
          [0, "desc"]
        ],
        drawCallback: function() {
          $('[data-toggle="tooltip"]').tooltip(); // aktifkan tooltip
        }
      });

      // EDIT MODAL (GET, CSRF opsional)
      $('#xin_table_optional_deductions').on('click', '.edit-optional-btn', function() {
        const id = $(this).data('id');
        $.ajax({
          url: "<?= site_url('erp/employees/edit_optional_deduction') ?>",
          type: 'GET',
          data: {
            id: id,
            data: 'user_optional',
            [csrfName]: csrfHash, // kirim token CSRF walau GET
          },
          success: function(response) {
            $('#edit_optional_modal .modal-content').html(response);
            $('#edit_optional_modal').modal('show');
          },
          error: function() {
            toastr.error('<?= lang('potongan.gagal_load_edit'); ?>');
          }
        });
      });

      // DELETE BUTTON CLICK
      $(document).on('click', '.btn-delete', function() {
        const id = $(this).data('id');
        $('#delete_id_holder').val(id);
        $('.delete-modals').modal('show');
      });

      // CONFIRM DELETE
      $('#confirmDeleteBtn').on('click', function() {
        const id = $('#delete_id_holder').val();

        $.ajax({
          url: '<?= site_url('/erp/employees/delete_optional_deduction') ?>',
          type: 'POST',
          data: {
            id: id,
            is_ajax: 1,
            [csrfName]: csrfHash
          },
          dataType: 'json',
          success: function(res) {
            if (res.result) {
              $('.delete-modals').modal('hide');
              toastr.success(res.result);
              $('#xin_table_optional_deductions').DataTable().ajax.reload(null, false);
            } else {
              toastr.error(res.error || '<?= lang('potongan.gagal_hapus'); ?>');
            }

            if (res.csrf_hash) csrfHash = res.csrf_hash;
          },
          error: function() {
            toastr.error('<?= lang('potongan.error_server'); ?>');
          }
        });
      });
      // Experience Table
      window.xin_table_experience = $('#xin_table_experience').DataTable({
        "bDestroy": true,
        "ajax": {
          url: "<?= site_url("erp/employees/experience_list") ?>/<?= $user_id; ?>",
          type: 'GET'
        },
        "language": {
          "lengthMenu": dt_lengthMenu,
          "zeroRecords": dt_zeroRecords,
          "info": dt_info,
          "infoEmpty": dt_infoEmpty,
          "infoFiltered": dt_infoFiltered,
          "search": dt_search,
          "paginate": {
            "first": dt_first,
            "previous": dt_previous,
            "next": dt_next,
            "last": dt_last
          },
        },
        "fnDrawCallback": function(settings) {
          $('[data-toggle="tooltip"]').tooltip();
        }
      });

      // Education Table
      window.xin_table_education = $('#xin_table_education').DataTable({
        "bDestroy": true,
        "ajax": {
          url: "<?= site_url("erp/employees/education_list") ?>/<?= $user_id; ?>",
          type: 'GET'
        },
        "language": {
          "lengthMenu": dt_lengthMenu,
          "zeroRecords": dt_zeroRecords,
          "info": dt_info,
          "infoEmpty": dt_infoEmpty,
          "infoFiltered": dt_infoFiltered,
          "search": dt_search,
          "paginate": {
            "first": dt_first,
            "previous": dt_previous,
            "next": dt_next,
            "last": dt_last
          },
        },
        "fnDrawCallback": function(settings) {
          $('[data-toggle="tooltip"]').tooltip();
        }
      });

      window.xin_table_family = $('#xin_table_family').DataTable({
        "bDestroy": true,
        "ajax": {
          url: "<?= site_url("erp/employees/family_list") ?>/<?= $user_id; ?>",
          type: 'GET'
        },
        "language": {
          "lengthMenu": dt_lengthMenu,
          "zeroRecords": dt_zeroRecords,
          "info": dt_info,
          "infoEmpty": dt_infoEmpty,
          "infoFiltered": dt_infoFiltered,
          "search": dt_search,
          "paginate": {
            "first": dt_first,
            "previous": dt_previous,
            "next": dt_next,
            "last": dt_last
          },
        },
        "fnDrawCallback": function(settings) {
          $('[data-toggle="tooltip"]').tooltip();
        }
      });

      /* Expense DataTable - init manual dengan URL benar */
      if ($('#xin_emp_expense').length) {
        window.xin_emp_expense = $('#xin_emp_expense').DataTable({
          "bDestroy": true,
          "ajax": {
            url: "<?php echo site_url('erp/finance/expense_list') ?>",
            type: 'GET'
          },
          "language": {
            "lengthMenu": dt_lengthMenu,
            "zeroRecords": dt_zeroRecords,
            "info": dt_info,
            "infoEmpty": dt_infoEmpty,
            "infoFiltered": dt_infoFiltered,
            "search": dt_search,
            "paginate": {
              "first": dt_first,
              "previous": dt_previous,
              "next": dt_next,
              "last": dt_last
            }
          },
          "fnDrawCallback": function(settings) {
            $('[data-toggle="tooltip"]').tooltip();
          }
        });
      }

      window.xin_table_borrowing = $('#xin_table_borrowing').DataTable({
        "bDestroy": true,
        "ajax": {
          url: "<?php echo site_url("erp/employees/borrowed_assets_list") ?>/<?= $user_id; ?>",
          type: 'GET'
        },
        "language": {
          "lengthMenu": dt_lengthMenu,
          "zeroRecords": dt_zeroRecords,
          "info": dt_info,
          "infoEmpty": dt_infoEmpty,
          "infoFiltered": dt_infoFiltered,
          "search": dt_search,
          "paginate": {
            "first": dt_first,
            "previous": dt_previous,
            "next": dt_next,
            "last": dt_last
          },
        },
        "fnDrawCallback": function(settings) {
          $('[data-toggle="tooltip"]').tooltip();
        }
      });
      /* Add Borrowing Asset */
      $("#add_borrowing_asset").submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $('.save').prop('disabled', true);
        $.ajax({
          type: "POST",
          url: e.target.action,
          data: obj.serialize() + "&is_ajax=1&add_type=borrowing&form=" + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
              $('input[name="csrf_token"]').val(JSON.csrf_hash);
              Ladda.stopAll();
              $('.save').prop('disabled', false);
            } else {
              xin_table_borrowing.ajax.reload(function() {
                toastr.success(JSON.result);
              }, true);
              $('input[name="csrf_token"]').val(JSON.csrf_hash);
              Ladda.stopAll();
              obj[0].reset();
              $('.save').prop('disabled', false);
            }
          }
        });
      });
      /* Add Experience */
      $("#add_experience").submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $('.save').prop('disabled', true);
        $.ajax({
          type: "POST",
          url: e.target.action,
          data: obj.serialize() + "&is_ajax=1&add_type=experience&form=" + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
              $('.save').prop('disabled', false);
            } else {
              toastr.success(JSON.result);
              $('.save').prop('disabled', false);
              xin_table_experience.ajax.reload(null, false);
              obj[0].reset();
            }
          }
        });
      });

      /* Add Family */
      $("#add_family").submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $('.save').prop('disabled', true);
        $.ajax({
          type: "POST",
          url: e.target.action,
          data: obj.serialize() + "&is_ajax=1&add_type=family&form=" + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
              $('.save').prop('disabled', false);
            } else {
              toastr.success(JSON.result);
              $('.save').prop('disabled', false);
              xin_table_family.ajax.reload(null, false);
              obj[0].reset();
            }
          }
        });
      });
      /* Add Education */
      $("#add_education").submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $('.save').prop('disabled', true);
        $.ajax({
          type: "POST",
          url: e.target.action,
          data: obj.serialize() + "&is_ajax=1&add_type=education&form=" + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
              $('.save').prop('disabled', false);
            } else {
              toastr.success(JSON.result);
              $('.save').prop('disabled', false);
              xin_table_education.ajax.reload(null, false);
              obj[0].reset();
            }
          }
        });
      });

      /* Modal Setup for Experience, Family, Education Deletion */
      $(document).on("click", ".delete-experience, .delete-family, .delete-education, .delete-borrowing", function() {
        var record_id = $(this).data('record-id');
        var type = '';
        var action_url = '';

        if ($(this).hasClass('delete-experience')) {
          type = 'experience';
          action_url = "<?= site_url("erp/employees/delete_experience") ?>";
        } else if ($(this).hasClass('delete-family')) {
          type = 'family';
          action_url = "<?= site_url("erp/employees/delete_family") ?>";
        } else if ($(this).hasClass('delete-education')) {
          type = 'education';
          action_url = "<?= site_url("erp/employees/delete_education") ?>";
        } else if ($(this).hasClass('delete-borrowing')) {
          type = 'borrowing';
          action_url = "<?= site_url("erp/employees/delete_borrowing_asset") ?>";
        }

        $('.delete-modal').find('input[name="_token"]').val(record_id);
        $('.delete-modal').find('input[name="token_type"]').val(type);
        $('#delete_record').attr('action', action_url);
      });

      /* Delete Record Handle (Experience, Family, Education) */
      $("#delete_record").submit(function(e) {
        var tk_type = $('#token_type').val();
        var tb_name = '';

        if (tk_type == 'experience') {
          tb_name = window.xin_table_experience;
        } else if (tk_type == 'family') {
          tb_name = window.xin_table_family;
        } else if (tk_type == 'education') {
          tb_name = window.xin_table_education;
        } else if (tk_type == 'borrowing') {
          tb_name = window.xin_table_borrowing;
        }

        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $.ajax({
          url: e.target.action,
          type: "POST",
          data: obj.serialize() + "&is_ajax=2&type=delete_record&form=" + action,
          dataType: 'json',
          success: function(JSON) {
            if (typeof JSON !== 'object') {
              toastr.error("Invalid server response. Possibly CSRF or session expired.");
              Ladda.stopAll();
              return;
            }
            if (JSON.error != '') {
              toastr.error(JSON.error);
              if (JSON.csrf_hash) {
                $('input[name="csrf_token"]').val(JSON.csrf_hash);
                csrfHash = JSON.csrf_hash;
              }
            } else {
              $('.delete-modal').modal('toggle');
              if (JSON.csrf_hash) {
                $('input[name="csrf_token"]').val(JSON.csrf_hash);
                csrfHash = JSON.csrf_hash;
              }
              toastr.success(JSON.result);
              if (tb_name != '' && typeof tb_name !== 'undefined' && tb_name.ajax) {
                tb_name.ajax.reload(null, false);
              }
            }
          },
          error: function(xhr, status, error) {
            toastr.error("Server Error: " + error);
          },
          complete: function() {
            Ladda.stopAll();
          }
        });
      });
    });
  </script>