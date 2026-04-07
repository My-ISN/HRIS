<?php

use App\Models\SystemModel;
use App\Models\SuperroleModel;
use App\Models\UsersModel;
use App\Models\MembershipModel;
use App\Models\CompanymembershipModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$SuperroleModel = new SuperroleModel();
$MembershipModel = new MembershipModel();
$CompanymembershipModel = new CompanymembershipModel();
$session = \Config\Services::session();
$router = service('router');
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$xin_system = $SystemModel->where('setting_id', 1)->first();
?>
<?php $arr_mod = select_module_class($router->controllerName(), $router->methodName()); ?>
<?php
if ($user_info['user_type'] == 'staff') {
  $cmembership = $CompanymembershipModel->where('company_id', $user_info['company_id'])->first();
} else {
  $cmembership = $CompanymembershipModel->where('company_id', $usession['sup_user_id'])->first();
}

//$mem_info = $MembershipModel->where('membership_id', $cmembership['membership_id'])->first();
//$modules_permission = unserialize($mem_info['modules_permission']);
$xin_com_system = erp_company_settings();
$setup_modules = unserialize($xin_com_system['setup_modules']);
?>

<ul class="pc-navbar">
  <li class="pc-item pc-caption">
    <label style="display:flex;align-items:center;justify-content:space-between;width:100%;">
      <span><?= lang('Dashboard.dashboard_your_company'); ?></span>
      <button id="sidebar-toggle-btn" style="width:22px;height:22px;border-radius:4px;background:#e8eaf6;border:1.5px solid #9fa8da;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#3949ab;padding:0;flex-shrink:0;" onmouseover="this.style.background='#c5cae9'" onmouseout="this.style.background='#e8eaf6'" title="Sembunyikan Sidebar"><svg id="sidebar-toggle-icon" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg></button>
    </label>
  </li>
  <!-- Dashboard|Home -->
  <li class="pc-item"><a href="<?= site_url('erp/desk'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="home"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.dashboard_title'); ?>
      </span></a></li>
  <!-- Employees -->
  <li class="pc-item"><a href="<?= site_url('erp/staff-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="users"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.dashboard_employees'); ?>
      </span></a></li>
  <!-- CoreHR -->
  <li class="pc-item <?php if (!empty($arr_mod['corehr_open'])) echo $arr_mod['corehr_open']; ?>"> <a href="#" class="pc-link sidenav-toggle"> <span class="pc-micon"><i data-feather="crosshair"></i></span>
      <?= lang('Dashboard.dashboard_core_hr'); ?>
      </span><span class="pc-arrow"><i data-feather="chevron-right"></i></span> </a>
    <ul class="pc-submenu" <?php if (!empty($arr_mod['core_style_ul'])) echo $arr_mod['core_style_ul']; ?>>
      <li class="pc-item <?php if (!empty($arr_mod['department_active'])) echo $arr_mod['department_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/departments-list'); ?>">
          <?= lang('Dashboard.left_department'); ?>
        </a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['designation_active'])) echo $arr_mod['designation_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/designation-list'); ?>">
          <?= lang('Dashboard.left_designation'); ?>
        </a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['policies_active'])) echo $arr_mod['policies_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/policies-list'); ?>">
          <?= lang('Dashboard.header_policies'); ?>
        </a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['announcements_active'])) echo $arr_mod['announcements_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/news-list'); ?>">
          <?= lang('Dashboard.left_announcement_make'); ?>
        </a> </li>
      <?php if (isset($setup_modules['orgchart'])): if ($setup_modules['orgchart'] == 1): ?>
          <li class="pc-item <?php if (!empty($arr_mod['org_chart'])) echo $arr_mod['org_chart']; ?>"> <a class="pc-link" href="<?= site_url('erp/chart'); ?>">
              <?= lang('Dashboard.xin_org_chart_title'); ?>
            </a> </li>
      <?php endif;
      endif; ?>
      <li class="pc-item <?php if (!empty($arr_mod['view_all_coins'])) echo $arr_mod['view_all_coins']; ?>"> <a class="pc-link" href="<?= site_url('erp/view_coins'); ?>">
          <?= lang('Dashboard.xin_view_all_coins_title'); ?>
        </a> </li>
    </ul>
  </li>
  <!-- Attendance -->
  <li class="pc-item pc-hasmenu <?php if (!empty($arr_mod['attendance_open'])) echo $arr_mod['attendance_open']; ?>"> <a href="#" class="pc-link sidenav-toggle"><span class="pc-micon"><i data-feather="clock"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.left_attendance'); ?>
      </span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
    <ul class="pc-submenu" <?php if (!empty($arr_mod['attendance_style_ul'])) echo $arr_mod['attendance_style_ul']; ?>>
      <li class="pc-item <?php if (!empty($arr_mod['attnd_active'])) echo $arr_mod['attnd_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/attendance-list'); ?>">
          <?= lang('Dashboard.left_attendance'); ?>
        </a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['upd_attnd_active'])) echo $arr_mod['upd_attnd_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/manual-attendance'); ?>">
          <?= lang('Dashboard.left_update_attendance'); ?>
        </a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['timesheet_active'])) echo $arr_mod['timesheet_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/monthly-attendance'); ?>">
          <?= lang('Dashboard.xin_month_timesheet_title'); ?>
        </a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['timesheet_active'])) echo $arr_mod['timesheet_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/overtime-request'); ?>">
          <?= lang('Dashboard.xin_overtime_request'); ?>
        </a> </li>
    </ul>
  </li>
  <!-- Finance -->
  <li class="pc-item"> <a href="<?= site_url('erp/accounts-list'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="credit-card"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.xin_hr_finance'); ?>
      </span> </a> </li>
  <!-- Payroll -->
  <?php
  // =======================================================
  // 🔒 PUBLIC IP CHECK FOR PAYROLL MENU
  // =======================================================
  $db = \Config\Database::connect();
  $is_ip_allowed = false;
  $user_ip = service('request')->getIPAddress();

  if ($db->tableExists('ci_public_ips')) {
    $allowed_ips = $db->table('ci_public_ips')->get()->getResultArray();

    foreach ($allowed_ips as $ip) {
      if (trim($ip['ip_address']) === $user_ip) {
        $is_ip_allowed = true;
        break;
      }
    }
  }
  ?>

  <?php if ($is_ip_allowed): ?>
    <li class="pc-item">
      <a href="<?= site_url('erp/payroll-list'); ?>" class="pc-link">
        <span class="pc-micon"><i data-feather="speaker"></i></span>
        <span class="pc-mtext"><?= lang('Dashboard.left_payroll'); ?></span>
      </a>
    </li>
    <li class="pc-item">
      <a href="<?= site_url('erp/thr-list'); ?>" class="pc-link">
        <span class="pc-micon"><i data-feather="dollar-sign"></i></span>
        <span class="pc-mtext"><?= lang('Thr.xin_thr'); ?></span>
      </a>
    </li>
  <?php endif; ?>
  <?php if (isset($setup_modules['inventory'])): if ($setup_modules['inventory'] == 1): ?>
      <li class="pc-item pc-hasmenu">
        <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="menu"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_inventory_control'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
        <ul class="pc-submenu">
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rentals-list'); ?>"><?= lang('Dashboard.left_projects'); ?></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rent-plan'); ?>"><?= lang('Inventory.xin_rent_plan'); ?></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/clients-list'); ?>"><?= lang('Projects.xin_manage_clients'); ?></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/pengecekan-list'); ?>"><?= lang('Inventory.xin_pengecekan'); ?></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/agreement-list'); ?>"><?= lang('Inventory.xin_agreement'); ?></a></li>
          <!-- <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/price-offers'); ?>"><?= lang('Inventory.xin_price_offer'); ?></a></li> -->
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/guarantees'); ?>"><?= lang('Inventory.xin_guarantees'); ?></a></li>
          <!-- <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/penyewa'); ?>"><?= lang('Penyewa'); ?></a></li> -->
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/laptop-price'); ?>"><?= lang('Inventory.xin_laptop_prices'); ?></a></li>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_products'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/product-list'); ?>"><?= lang('Inventory.xin_products'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/out-of-stock-products'); ?>"><?= lang('Inventory.xin_out_of_stock'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/expired-products'); ?>"><?= lang('Inventory.xin_expired_products'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/tax-type'); ?>"><?= lang('Inventory.xin_product_tax'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/products-category'); ?>"><?= lang('Inventory.xin_product_category'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/storage'); ?>"><?= lang('Inventory.xin_storage'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/biaya-kirim'); ?>"><?= lang('Inventory.xin_shipping_cost'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/ukuran-layar'); ?>"><?= lang('Inventory.xin_screen_size'); ?></a></li>
            </ul>
          </li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/suppliers-list'); ?>"><?= lang('Inventory.xin_suppliers'); ?></a></li>
          <li class="pc-item pc-hasmenu">
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_offerrings'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-purchase'); ?>"><?= lang('Inventory.xin_new_offerring'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-purchases'); ?>"><?= lang('Inventory.xin_offerring_list'); ?></a></li>
            </ul>
          </li>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_sales_order'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-orders'); ?>"><?= lang('Inventory.xin_sales_manage'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-order'); ?>"><?= lang('Inventory.xin_add_new_order'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/paid-orders'); ?>"><?= lang('Inventory.xin_paid_orders'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/unpaid-orders'); ?>"><?= lang('Inventory.xin_unpaid_orders'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/packed-orders'); ?>"><?= lang('Inventory.xin_packed_orders'); ?></a></li>
              <!-- <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/delivered-orders'); ?>"><?= lang('Inventory.xin_delivered_orders'); ?></a></li>
                    <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/cancelled-orders'); ?>"><?= lang('Inventory.xin_cancelled_orders'); ?></a></li>
                    <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/order-quotes'); ?>"><?= lang('Inventory.xin_quote_orders'); ?></a></li>
                    <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-quote'); ?>"><?= lang('Inventory.xin_add_quote_order'); ?></a></li> -->
            </ul>
          </li>
        </ul>
      </li>
  <?php endif;
  endif; ?>


  <?php if (isset($setup_modules['inventory'])): if ($setup_modules['inventory'] == 1): ?>
      <li class="pc-item pc-hasmenu">
        <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="menu"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_inventory_aja'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
        <ul class="pc-submenu">
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/warehouse-list-aja'); ?>"><?= lang('Inventory.xin_competitor'); ?></a></li>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_product'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/product-list-aja'); ?>"><?= lang('Inventory.xin_product'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/out-of-stock-products-aja'); ?>"><?= lang('Inventory.xin_out_of_stock'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/expired-products-aja'); ?>"><?= lang('Inventory.xin_expired_products'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/bundling'); ?>"><?= lang('Inventory.xin_bundling'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/products-category-aja'); ?>"><?= lang('Inventory.xin_product_category'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/cheapest'); ?>"><?= lang('Inventory.xin_cheapest'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/shop'); ?>"><?= lang('Inventory.xin_shop'); ?></a></li>
            </ul>
          </li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/suppliers-list-aja'); ?>"><?= lang('Inventory.xin_suppliers'); ?></a></li>
          <li class="pc-item pc-hasmenu">
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_offerrings'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-purchase'); ?>"><?= lang('Inventory.xin_new_offerring'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-purchases'); ?>"><?= lang('Inventory.xin_offerring_list'); ?></a></li>
            </ul>
          </li>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_sales_order'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-orders'); ?>"><?= lang('Inventory.xin_sales_manage'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-order'); ?>"><?= lang('Inventory.xin_add_new_order'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/paid-orders'); ?>"><?= lang('Inventory.xin_paid_orders'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/unpaid-orders'); ?>"><?= lang('Inventory.xin_unpaid_orders'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/packed-orders'); ?>"><?= lang('Inventory.xin_packed_orders'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/delivered-orders'); ?>"><?= lang('Inventory.xin_delivered_orders'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/cancelled-orders'); ?>"><?= lang('Inventory.xin_cancelled_orders'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/order-quotes'); ?>"><?= lang('Inventory.xin_quote_orders'); ?></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-quote'); ?>"><?= lang('Inventory.xin_add_quote_order'); ?></a></li>
            </ul>
          </li>
        </ul>
      </li>
  <?php endif;
  endif; ?>

  <!-- AI Bots -->
  <li class="pc-item pc-hasmenu"> <a href="#" class="pc-link sidenav-toggle"><span class="pc-micon"><i data-feather="cpu"></i></span><span class="pc-mtext">AI Bots</span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
    <ul class="pc-submenu">
      <li class="pc-item"> <a class="pc-link" href="<?= site_url('erp/ai'); ?>">AI Assistant</a></li>
      <li class="pc-item"> <a class="pc-link" href="<?= site_url('erp/bot-wa'); ?>">WhatsApp Bot</a></li>
    </ul>
  </li>

  <!-- Tasks -->
  <li class="pc-item"> <a href="<?= site_url('erp/tasks-grid'); ?>" class="pc-link"><span class="pc-micon"><i data-feather="edit"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.left_tasks'); ?>
      </span> </a> </li>
  <!-- Projects -->
  <li class="pc-item"><a href="<?= site_url('erp/projects-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="layers"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.projects'); ?>
      </span></a></li>
  <!-- Rentals -->
  <!-- <li class="pc-item"><a href="<?= site_url('erp/rentals-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="layers"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.left_projects'); ?>
      </span></a></li> -->
  <!-- Clients -->
  <!-- <li class="pc-item"><a href="<?= site_url('erp/clients-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="user-check"></i></span><span class="pc-mtext">
        <?= lang('Projects.xin_manage_clients'); ?>
      </span></a></li> -->
  <!-- Leads -->
  <li class="pc-item"><a href="<?= site_url('erp/leads-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="lock"></i></span><span class="pc-mtext">
        <?= lang('Login.xin_employee_password'); ?>
      </span></a></li>
  <!-- Performance -->
  <?php if (isset($setup_modules['performance'])): if ($setup_modules['performance'] == 1): ?>
      <li class="<?php if (!empty($arr_mod['talent_open'])) echo $arr_mod['talent_open']; ?> pc-item"> <a href="#" class="pc-link sidenav-toggle"> <span class="pc-micon"><i data-feather="aperture"></i></span>
          <?= lang('Dashboard.left_talent_management'); ?>
          </span><span class="pc-arrow"><i data-feather="chevron-right"></i></span> </a>
        <ul class="pc-submenu" <?php if (!empty($arr_mod['talent_style_ul'])) echo $arr_mod['talent_style_ul']; ?>>
          <li class="pc-item <?php if (!empty($arr_mod['indicator_active'])) echo $arr_mod['indicator_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/performance-indicator-list'); ?>">
              <?= lang('Dashboard.left_performance_indicator'); ?>
            </a> </li>
          <li class="pc-item <?php if (!empty($arr_mod['appraisal_active'])) echo $arr_mod['appraisal_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/performance-appraisal-list'); ?>">
              <?= lang('Dashboard.left_performance_appraisal'); ?>
            </a> </li>
          <li class="pc-item <?php if (!empty($arr_mod['competencies_active'])) echo $arr_mod['competencies_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/competencies'); ?>">
              <?= lang('Performance.xin_competencies'); ?>
            </a> </li>
          <li class="pc-item <?php if (!empty($arr_mod['goal_track_active'])) echo $arr_mod['goal_track_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/track-goals'); ?>">
              <?= lang('Dashboard.xin_hr_goal_tracking'); ?>
            </a> </li>
          <li class="pc-item <?php if (!empty($arr_mod['tracking_type_active'])) echo $arr_mod['tracking_type_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/goal-type'); ?>">
              <?= lang('Dashboard.xin_hr_goal_tracking_type'); ?>
            </a> </li>
          <li class="pc-item <?php if (!empty($arr_mod['goals_calendar_active'])) echo $arr_mod['goals_calendar_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/goals-calendar'); ?>">
              <?= lang('Performance.xin_goals_calendar'); ?>
            </a> </li>
        </ul>
      </li>
  <?php endif;
  endif; ?>
  <?php if (isset($setup_modules['recruitment'])): if ($setup_modules['recruitment'] == 1): ?>
      <!-- Recruitment -->
      <li class="pc-item"> <a href="<?= site_url('erp/jobs-list'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="gitlab"></i></span><span class="pc-mtext">
            <?= lang('Recruitment.xin_recruitment_ats'); ?>
          </span> </a> </li>
  <?php endif;
  endif; ?>
  <!-- Tickets -->
  <li class="pc-item"> <a href="<?= site_url('erp/support-tickets'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="help-circle"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.dashboard_helpdesk'); ?>
      </span> </a> </li>
  <!-- Invoices -->
  <li class="pc-item"><a href="<?= site_url('erp/invoices-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="calendar"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.xin_invoices_title'); ?>
      </span></a></li>
  <!-- Estimates -->
  <li class="pc-item"><a href="<?= site_url('erp/estimates-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="calendar"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.xin_estimates'); ?>
      </span></a></li>
  <!-- Notes -->
  <li class="pc-item"><a href="<?= site_url('erp/notes'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="file-text"></i></span><span class="pc-mtext">
        <?= lang('Notes'); ?>
      </span></a></li>
  <!-- Leave -->
  <li class="pc-item"> <a href="<?= site_url('erp/leave-list'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="plus-square"></i></span><span class="pc-mtext">
        <?= lang('Leave.left_leave_request'); ?>
      </span> </a> </li>
  <?php if (isset($setup_modules['training'])): if ($setup_modules['training'] == 1): ?>
      <!-- Training Session -->
      <li class="pc-item"> <a href="<?= site_url('erp/training-sessions'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="target"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.left_training'); ?>
          </span> </a> </li>
  <?php endif;
  endif; ?>
  <!-- Disciplinary -->
  <li class="pc-item"> <a href="<?= site_url('erp/disciplinary-cases'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="alert-circle"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.left_warnings'); ?>
      </span> </a> </li>
</ul>