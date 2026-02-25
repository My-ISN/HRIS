<?php

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\EstimatesModel;
use App\Models\ConstantsModel;
use App\Models\EstimatesitemsModel;
use App\Models\UsersDetailsModel;

$session  = \Config\Services::session();
$usession = $session->get('sup_username');

$request = \Config\Services::request();

$UsersModel      = new UsersModel();
$RolesModel      = new RolesModel();
$SystemModel     = new SystemModel();
$EstimatesModel  = new EstimatesModel();
$ConstantsModel  = new ConstantsModel();
$EstimatesitemsModel = new EstimatesitemsModel();

// Ambil data user yang sedang login
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$role_info = $RolesModel->where('role_id', $user_info['user_role_id'])->first();
$role_resources_ids = [];

if ($role_info && !empty($role_info['role_resources'])) {
  $role_resources_ids = explode(',', $role_info['role_resources']);
}

$xin_system = erp_company_settings();


$users = $UsersModel->findAll();
$selected_employee = \Config\Services::request()->getGet("employee_id");

$search = $request->getGet("search");

if ($user_info['user_type'] == 'company') {
  $company_id = $user_info['company_id'];

  $builder = $EstimatesModel
    ->select('ci_estimates.*')
    ->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
    ->where('ci_estimates.company_id', $company_id);

  if (in_array('estimate8', $role_resources_ids)) {
    if (!empty($department_user_ids)) {
      $builder->whereIn('ci_estimates.client_id', $department_user_ids);
    }
  } else {
    $builder->where('ci_estimates.client_id', $user_info['user_id']);
  }

  if (!empty($search)) {
    $builder->groupStart()
      ->like('ci_estimates.estimate_date', $search)
      ->orLike('ci_estimates_items.item_name', $search)
      ->groupEnd();
  }

  $get_invoices = $builder
    ->groupBy('ci_estimates.estimate_id')
    ->orderBy('ci_estimates.estimate_id', 'DESC')
    ->paginate(8, 'default');

  $pager = $EstimatesModel->pager;
} else {
  // Jika user_type adalah 'company'
  $company_id = $user_info['user_id']; // karena 'company_id' = user_id untuk company

  $builder = $EstimatesModel
    ->select('ci_estimates.*')
    ->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
    ->where('ci_estimates.client_id', $company_id);

  // Jika admin company ingin filter berdasarkan employee
  if (!empty($selected_employee)) {
    $builder->where('ci_estimates.client_id', $selected_employee);
  }

  if (!empty($search)) {
    $builder->groupStart()
      ->like('ci_estimates.estimate_date', $search)
      ->orLike('ci_estimates_items.item_name', $search)
      ->groupEnd();
  }

  $get_invoices = $builder
    ->groupBy('ci_estimates.estimate_id')
    ->orderBy('ci_estimates.estimate_id', 'DESC')
    ->paginate(9, 'default');

  $pager = $EstimatesModel->pager;
}

$unpaid = $EstimatesModel->where('company_id', $company_id)->where('status', 0)->countAllResults();
$paid   = $EstimatesModel->where('company_id', $company_id)->where('status', 1)->countAllResults();

?>

<?php if (in_array('invoice2', staff_role_resource()) || in_array('invoice_calendar', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
  <div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
      <?php if (in_array('invoice2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item active">
          <a href="<?= site_url('erp/estimates-list'); ?>" class="mb-3 nav-link">
            <span class="sw-done-icon feather icon-check-circle"></span>
            <span class="sw-icon feather icon-calendar"></span>
            <?= lang('Dashboard.xin_estimates'); ?>
            <div class="text-muted small">
              <?= lang('Main.xin_set_up'); ?> <?= lang('Dashboard.xin_estimates'); ?>
            </div>
          </a>
        </li>
      <?php } ?>
      <?php if (in_array('estimates_calendar', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <li class="nav-item clickable">
          <a href="<?= site_url('erp/estimates-calendar'); ?>" class="mb-3 nav-link">
            <span class="sw-done-icon feather icon-check-circle"></span>
            <span class="sw-icon fas fa-calendar-plus"></span>
            <?= lang('Dashboard.xin_quote_calendar'); ?>
            <div class="text-muted small">
              <?= lang('Dashboard.xin_quote_calendar'); ?>
            </div>
          </a>
        </li>
      <?php } ?>
    </ul>
  </div>
  <hr class="border-light m-0 mb-3">
<?php } ?>

<div class="card" style="border:1px solid #ccc; padding:20px; border-radius:10px; background:#f9f9f9;">
  <h4 style="margin-bottom:10px;">📊 Worklog Bulan Ini</h4>

  <div style="margin-bottom:8px;">
    ✅ <strong>Dikerjakan:</strong> <?= $completed_worklogs; ?>
  </div>

  <div>
    🎯 <strong>Target Bulanan:</strong> <?= $target_worklogs; ?>
  </div>

  <div style="margin-top:10px;">
    <progress value="<?= $completed_worklogs; ?>" max="<?= $target_worklogs; ?>" style="width:100%; height:20px;"></progress>
  </div>
</div>

<div class="row">
  <div class="col-xl-12 col-lg-12 filter-bar invoice-list">
    <nav class="navbar m-b-30 p-10">
      <ul class="nav">
        <li class="nav-item f-text active">
          <?= lang('Main.xin_list_all'); ?> <?= lang('Dashboard.xin_estimates'); ?>
        </li>
      </ul>
      <div class="nav-item nav-grid f-view d-flex">
        <?php if (in_array('estimate3', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a href="<?= site_url() . 'erp/create-new-estimate'; ?>"
            class="btn waves-effect waves-light btn-primary btn-sm m-0 text-nowrap mr-1">
            <i data-feather="plus"></i>
            <?= lang('Main.xin_create_new_estimate'); ?>
          </a>
        <?php } ?>
        <?php if ($user_info['user_type'] == 'company'): ?>
          <!--<form method="get" action="<?= "" //site_url('erp/estimates-list') 
                                          ?>">-->
          <select name="employee_id" id="employee_select">
            <option value=""><?= lang('Main.xin_all_employees') ?></option>
            <?php foreach ($users as $emp): ?>
              <option value="<?= $emp['user_id'] ?>" <?= $emp['user_id'] == $selected_employee ? "selected" : "" ?>>
                <?= $emp['first_name'] . ' ' . $emp['last_name'] ?>
              </option>
            <?php endforeach; ?>
          </select>
          <script>
            let employeeSelectEl = document.getElementById("employee_select");
            employeeSelectEl.onchange = () => {
              if (employeeSelectEl.value == "") {
                return;
              }
              location.href = location.href.replace(/(\?.*|#)/g, "") + `?employee_id=${employeeSelectEl.value}`;
            };
          </script>
          <!--</form>-->
        <?php endif; ?>
      </div>
      <div class="nav-item nav-grid f-view d-flex">
        <?php if (!empty($search)): ?>
          <a href="<?= current_url() ?>" class="btn btn-outline-secondary mr-1" title="Reset Search">
            <i class="fas fa-times"></i>
          </a>
        <?php endif; ?>
        <form method="get" action="<?= current_url() ?>" class="w-100">
          <div class="d-flex align-items-center" style="gap: 0.5rem;">
            <input type="text" name="search" class="form-control form-control-sm" value="<?= esc($search) ?>" placeholder="Search by client, date or item..." style="max-width: 250px;">
            <button class="btn btn-sm btn-primary" type="submit">Search</button>
          </div>
        </form>
      </div>
    </nav>
  </div>

  <div class="container-fluid">
    <?php if ($search): ?>
      <div class="alert alert-info">
        Showing results for "<strong><?= esc($search) ?></strong>"
      </div>
    <?php endif; ?>


    <div class="row">

      <?php foreach ($get_invoices as $r): ?>
        <?php
        // Format tanggal estimate
        $invoice_date = isset($r['estimate_date']) ? date('d-m-Y', strtotime($r['estimate_date'])) : '--';

        $estimate_count = $EstimatesitemsModel->where('estimate_id', $r['estimate_id'])->countAllResults();

        // Tentukan status estimate
        if ($r['status'] == 1) {
          $status = '<span class="badge badge-light-success">' . lang('Main.xin_invoiced') . '</span>';
        } else if ($r['status'] == 0) {
          $status = '<span class="badge badge-light-primary">' . $estimate_count . '</span>';
        } else if ($r['status'] == 2) {
          $status = '<span class="badge badge-light-danger">' . lang('Projects.xin_project_cancelled') . '</span>';
        } else {
          $status = '<span class="badge badge-light-secondary">Unknown</span>';
        }

        // Format grand total estimate
        $currency = $xin_system['default_currency'] ?? 'IDR';
        $invoice_total = number_to_currency($r['grand_total'] ?? 0, $currency, null, 2);


        // Ambil data client
        $client_info = $UsersModel->where('user_id', $r['client_id'])->first();
        $client_name = lang('Main.xin_client_not_found');
        if ($client_info) {
          $tmp_name = trim($client_info['first_name'] . ' ' . $client_info['last_name']);
          $client_name = ($tmp_name === '') ? lang('Main.xin_client_not_found') : $tmp_name;
        }

        // Payment method
        $_payment_method = $ConstantsModel
          ->where('type', 'payment_method')
          ->where('constants_id', $r['payment_method'])
          ->first();
        $ipayment_method = $_payment_method ? $_payment_method['category_name'] : '--';
        ?>
        <div class="col-lg-4 col-md-12">
          <div class="card card-border-c-blue">
            <div class="card-body">
              <div class="mb-0">
                <h5 class="d-inline-block m-b-10">
                  <?= htmlspecialchars($client_name); ?>
                </h5>
                <div class="dropdown-secondary dropdown float-right">
                  <h5>
                    <?= $status; ?>
                  </h5>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <ul class="list list-unstyled text-right">
                    <?php if ($r['status'] == 1) { ?>
                      <li>
                      </li>
                    <?php } ?>
                  </ul>
                </div>
              </div>
              <div class="m-t-0">
                <div class="task-list-table">
                  <p class="task-due" style="margin: 0; padding: 0;">
                    <strong class="label label-primary" style="font-size: 25px; margin: 0; padding: 2px 6px;"><?= $invoice_date; ?></strong>
                  </p>
                </div>
                <div class="task-board m-0 float-right">
                  <a href="<?= site_url() . 'erp/estimate-detail/' . uencode($r['estimate_id']); ?>" class="btn btn-primary">
                    <i class="fas fa-eye m-0"></i>
                  </a>
                  <div class="dropdown-secondary dropdown d-inline">
                    <button class="btn btn-primary dropdown-toggle" type="button"
                      data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                      <i class="fas fa-bars"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right"
                      data-dropdown-in="fadeIn" data-dropdown-out="fadeOut">
                      <a class="dropdown-item"
                        href="<?= site_url() . 'erp/print-estimate/' . uencode($r['estimate_id']); ?>">
                        <i class="fas fa-download mr-2"></i>
                        <?= lang('Main.xin_download_estimate'); ?>
                      </a>
                      <div class="dropdown-divider"></div>
                      <?php if ($r['status'] == 0) { ?>
                        <?php if (in_array('estimate4', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                          <a class="dropdown-item"
                            href="<?= site_url() . 'erp/edit-estimate/' . uencode($r['estimate_id']); ?>">
                            <i class="fas fa-edit mr-2"></i>
                            <?= lang('Main.xin_edit_estimate'); ?>
                          </a>
                        <?php } ?>
                      <?php } ?>
                      <?php if (in_array('estimate5', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                        <a href="#!" class="dropdown-item delete"
                          data-toggle="modal" data-target=".delete-modal"
                          data-record-id="<?= uencode($r['estimate_id']); ?>">
                          <i class="feather icon-trash-2"></i>
                          <?= lang('Main.xin_remove_estimate'); ?>
                        </a>
                      <?php } ?>
                    </div>
                  </div>
                </div><!-- .task-board end -->
              </div><!-- .m-t-30 end -->
            </div><!-- .card-body end -->
          </div><!-- .card end -->
        </div><!-- .col-lg-4 end -->
      <?php endforeach; ?>
    </div><!-- .row end -->
  </div><!-- .container-fluid end -->
</div><!-- .row end -->

<!-- PAGINATION -->
<?php if (isset($pager)): ?>
  <div class="d-flex justify-content-center mt-3">
    <?= $pager->links('default', 'bootstrap_full'); ?>
  </div>
<?php endif; ?>
</div><!-- .container-fluid -->
<hr>

<?php
$startNumber = ($pager->getCurrentPage() - 1) * $pager->getPerPage() + 1;
$endNumber   = $pager->getCurrentPage() * $pager->getPerPage();
if ($endNumber > $pager->getTotal()) {
  $endNumber = $pager->getTotal();
}
$baseUrl = current_url();
$currentPage = $pager->getCurrentPage();
$totalPages  = $pager->getPageCount();
?>

</div><!-- .col-xl-12 end -->
</div><!-- .row end -->

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
  $(document).ready(function() {
    $('#employee_select').select2({
      placeholder: '<?= lang("Main.xin_choose_an_employee") ?>',
      allowClear: true,
      width: 'resolve'
    });
  });
</script>