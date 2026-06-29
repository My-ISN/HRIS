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
$setup_modules = unserialize($xin_com_system['setup_modules'] ?? '');
if (!is_array($setup_modules)) $setup_modules = [];
// Aktifkan inventory untuk superadmin
if (($user_info['user_type'] ?? '') === 'superadmin' || ($user_info['user_type'] ?? '') === 'company') {
    $setup_modules['inventory'] = 1;
}
?>

<ul class="pc-navbar">
  <li class="pc-item pc-caption">
    <label style="display:flex;align-items:center;justify-content:space-between;width:100%;">
      <span><?= !empty($xin_system['company_name']) ? esc($xin_system['company_name']) : lang('Dashboard.dashboard_your_company'); ?></span>
      <button id="sidebar-toggle-btn" style="width:22px;height:22px;border-radius:4px;background:#e8eaf6;border:1.5px solid #9fa8da;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#3949ab;padding:0;flex-shrink:0;" onmouseover="this.style.background='#c5cae9'" onmouseout="this.style.background='#e8eaf6'" title="Sembunyikan Sidebar"><svg id="sidebar-toggle-icon" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="15 18 9 12 15 6"></polyline>
        </svg></button>
    </label>
  </li>
  <!-- Dashboard|Home -->
  <li class="pc-item"><a href="<?= site_url('erp/desk'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="home"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.dashboard_title'); ?>
      </span></a></li>
  <!-- Employees -->
  <li class="pc-item"><a href="<?= site_url('erp/staff-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="user-check"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.dashboard_employees'); ?>
      </span></a></li>
  <!-- CoreHR -->
  <li class="pc-item <?php if (!empty($arr_mod['corehr_open'])) echo $arr_mod['corehr_open']; ?>"> <a href="#" class="pc-link sidenav-toggle"> <span class="pc-micon"><i data-feather="git-branch"></i></span>
      <?= lang('Dashboard.dashboard_core_hr'); ?>
      </span><span class="pc-arrow"><i data-feather="chevron-right"></i></span> </a>
    <ul class="pc-submenu" <?php if (!empty($arr_mod['core_style_ul'])) echo $arr_mod['core_style_ul']; ?>>
      <li class="pc-item <?php if (!empty($arr_mod['department_active'])) echo $arr_mod['department_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/departments-list'); ?>"><span class="pc-micon"><i data-feather="grid"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.left_department'); ?></span></a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['designation_active'])) echo $arr_mod['designation_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/designation-list'); ?>"><span class="pc-micon"><i data-feather="tag"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.left_designation'); ?></span></a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['policies_active'])) echo $arr_mod['policies_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/policies-list'); ?>"><span class="pc-micon"><i data-feather="file"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.header_policies'); ?></span></a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['announcements_active'])) echo $arr_mod['announcements_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/news-list'); ?>"><span class="pc-micon"><i data-feather="bell"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.left_announcement_make'); ?></span></a> </li>
      <?php if (isset($setup_modules['orgchart'])): if ($setup_modules['orgchart'] == 1): ?>
          <li class="pc-item <?php if (!empty($arr_mod['org_chart'])) echo $arr_mod['org_chart']; ?>"> <a class="pc-link" href="<?= site_url('erp/chart'); ?>"><span class="pc-micon"><i data-feather="share-2"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.xin_org_chart_title'); ?></span></a> </li>
      <?php endif;
      endif; ?>
      <li class="pc-item <?php if (!empty($arr_mod['view_all_coins'])) echo $arr_mod['view_all_coins']; ?>"> <a class="pc-link" href="<?= site_url('erp/view_coins'); ?>"><span class="pc-micon"><i data-feather="star"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.xin_view_all_coins_title'); ?></span></a> </li>
    </ul>
  </li>
  <!-- Attendance -->
  <li class="pc-item pc-hasmenu <?php if (!empty($arr_mod['attendance_open'])) echo $arr_mod['attendance_open']; ?>"> <a href="#" class="pc-link sidenav-toggle"><span class="pc-micon"><i data-feather="activity"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.left_attendance'); ?>
      </span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
    <ul class="pc-submenu" <?php if (!empty($arr_mod['attendance_style_ul'])) echo $arr_mod['attendance_style_ul']; ?>>
      <li class="pc-item <?php if (!empty($arr_mod['attnd_active'])) echo $arr_mod['attnd_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/attendance-list'); ?>"><span class="pc-micon"><i data-feather="user-check"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.left_attendance'); ?></span></a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['upd_attnd_active'])) echo $arr_mod['upd_attnd_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/manual-attendance'); ?>"><span class="pc-micon"><i data-feather="edit-3"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.left_update_attendance'); ?></span></a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['timesheet_active'])) echo $arr_mod['timesheet_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/monthly-attendance'); ?>"><span class="pc-micon"><i data-feather="calendar"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.xin_month_timesheet_title'); ?></span></a> </li>
      <li class="pc-item <?php if (!empty($arr_mod['timesheet_active'])) echo $arr_mod['timesheet_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/overtime-request'); ?>"><span class="pc-micon"><i data-feather="sunrise"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.xin_overtime_request'); ?></span></a> </li>
    </ul>
  </li>
  <!-- Products -->
  <li class="pc-item"><a href="<?= site_url('erp/product-list-aja'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="box"></i></span><span class="pc-mtext">
        <?= lang('Inventory.xin_product'); ?>
      </span></a></li>
  <!-- Finance -->
  <li class="pc-item"> <a href="<?= site_url('erp/accounts-list'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="trending-up"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.xin_hr_finance'); ?>
      </span> </a> </li>
  <!-- Personal Finance -->
  <li class="pc-item">
    <a href="<?= site_url('erp/personal-finance'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="user-check" style="color:#AB47BC;"></i></span>
      <span class="pc-mtext">Keuangan Pribadi</span>
    </a>
  </li>
  <!-- Simpanan Koperasi -->
  <?php if (in_array('koperasi1', staff_role_resource())): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/koperasi'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="briefcase" style="color:#4CAF50;"></i></span>
      <span class="pc-mtext">Simpanan Koperasi</span>
    </a>
  </li>
  <?php endif; ?>
  <!-- Payroll -->
  <?php
  // =======================================================
  // 🔒 PAYROLL ACCESS: cek toggle IP restriction
  // =======================================================
  $db = \Config\Database::connect();
  $is_payroll_visible = false;

  // Cek apakah IP restriction diaktifkan
  $ip_restriction_on = 0;
  if ($db->fieldExists('payroll_ip_restriction', 'ci_erp_settings')) {
    $sys_row = $db->table('ci_erp_settings')->where('setting_id', 1)->get()->getRowArray();
    $ip_restriction_on = (int)($sys_row['payroll_ip_restriction'] ?? 0);
  }

  if ($ip_restriction_on) {
    // Mode ON: cek IP whitelist
    $user_ip = service('request')->getIPAddress();
    if ($db->tableExists('ci_public_ips')) {
      $allowed_ips = $db->table('ci_public_ips')->get()->getResultArray();
      foreach ($allowed_ips as $ip) {
        if (trim($ip['ip_address']) === $user_ip) {
          $is_payroll_visible = true;
          break;
        }
      }
    }
  } else {
    // Mode OFF: tampil berdasarkan role saja
    $is_payroll_visible = true;
  }
  ?>

  <?php if ($is_payroll_visible): ?>
    <li class="pc-item">
      <a href="<?= site_url('erp/payroll-list'); ?>" class="pc-link">
        <span class="pc-micon"><i data-feather="dollar-sign"></i></span>
        <span class="pc-mtext"><?= lang('Dashboard.left_payroll'); ?></span>
      </a>
    </li>
    <li class="pc-item">
      <a href="<?= site_url('erp/thr-list'); ?>" class="pc-link">
        <span class="pc-micon"><i data-feather="gift"></i></span>
        <span class="pc-mtext"><?= lang('Thr.xin_thr'); ?></span>
      </a>
    </li>
    <li class="pc-item">
      <a href="<?= site_url('erp/StaffDna'); ?>" class="pc-link">
        <span class="pc-micon"><i data-feather="activity" style="color:#7c3aed"></i></span>
        <span class="pc-mtext" style="color:#7c3aed;font-weight:600">Staff DNA</span>
      </a>
    </li>
  <?php endif; ?>
  <?php if (isset($setup_modules['inventory'])): if ($setup_modules['inventory'] == 1): ?>
      <li class="pc-item pc-hasmenu">
        <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="monitor"></i></span><span class="pc-mtext">Laptop Rental</span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
        <ul class="pc-submenu">
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/orders-history'); ?>"><span class="pc-micon"><i data-feather="database"></i></span><span class="pc-mtext"><?= lang('Dashboard.xin_all_order_history'); ?></span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rentals-list'); ?>"><span class="pc-micon"><i data-feather="monitor"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_projects'); ?></span></a></li>

          <?php if (in_array('rental_clients', staff_role_resource()) || in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/clients-list'); ?>"><span class="pc-micon"><i data-feather="users"></i></span><span class="pc-mtext"><?= lang('Projects.xin_manage_clients'); ?></span></a></li><?php endif; ?>
          <?php if (in_array('rental_checking', staff_role_resource()) || in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/pengecekan-list'); ?>"><span class="pc-micon"><i data-feather="search"></i></span><span class="pc-mtext">Checking</span></a></li><?php endif; ?>
          <?php if (in_array('rental_agreement', staff_role_resource()) || in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/agreement-list'); ?>"><span class="pc-micon"><i data-feather="file-text"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_agreement'); ?></span></a></li><?php endif; ?>
          <!-- <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/price-offers'); ?>"><?= lang('Inventory.xin_price_offer'); ?></a></li> -->
          <?php if (in_array('rental_guarantees', staff_role_resource()) || in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/guarantees'); ?>"><span class="pc-micon"><i data-feather="shield"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_guarantees'); ?></span></a></li><?php endif; ?>
          <!-- <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/penyewa'); ?>"><?= lang('Penyewa'); ?></a></li> -->
          <?php if (in_array('rental_prices', staff_role_resource()) || in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/laptop-price'); ?>"><span class="pc-micon"><i data-feather="tag"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_laptop_prices'); ?></span></a></li><?php endif; ?>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="file-text"></i></span><span class="pc-mtext">Invoice</span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <?php if (in_array('rental_invoice_paid', staff_role_resource()) || in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/paid-orders'); ?>"><span class="pc-micon"><i data-feather="check-circle"></i></span><span class="pc-mtext">Invoice Paid</span></a></li><?php endif; ?>
              <?php if (in_array('rental_invoice_unpaid', staff_role_resource()) || in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/unpaid-orders'); ?>"><span class="pc-micon"><i data-feather="x-circle"></i></span><span class="pc-mtext">Invoice Unpaid</span></a></li><?php endif; ?>
            </ul>
          </li>
          <?php if (in_array('rental_shipping', staff_role_resource()) || in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/biaya-kirim'); ?>"><span class="pc-micon"><i data-feather="send"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_shipping_cost'); ?></span></a></li><?php endif; ?>
          <?php if (in_array('rent_plan', staff_role_resource()) || in_array('product1', staff_role_resource()) || $user_info['user_type'] == 'company' || $user_info['user_type'] == 'superadmin'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/products'); ?>"><span class="pc-micon"><i data-feather="monitor"></i></span><span class="pc-mtext">Laptop</span></a></li><?php endif; ?>
          <?php if (in_array('rent_plan', staff_role_resource()) || in_array('product1', staff_role_resource()) || in_array('laptop_unit1', staff_role_resource()) || $user_info['user_type'] == 'company' || $user_info['user_type'] == 'superadmin'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/laptop-units'); ?>"><span class="pc-micon"><i data-feather="cpu"></i></span><span class="pc-mtext">Unit Laptop</span></a></li><?php endif; ?>
          <?php if (in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/diskon'); ?>"><span class="pc-micon"><i data-feather="tag"></i></span><span class="pc-mtext">Diskon</span></a></li><?php endif; ?>
          <?php if (in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company'): ?><li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rak'); ?>"><span class="pc-micon"><i data-feather="archive"></i></span><span class="pc-mtext">Rak Dokumen</span></a></li><?php endif; ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/accessories'); ?>"><span class="pc-micon"><i data-feather="headphones"></i></span><span class="pc-mtext">Aksesoris</span></a></li>
          <?php if (in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/inventory/source_graph'); ?>"><span class="pc-micon"><i data-feather="bar-chart-2"></i></span><span class="pc-mtext">Grafik Iklan</span></a></li>
          <?php endif; ?>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_products'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/product-list'); ?>"><span class="pc-micon"><i data-feather="box"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_products'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/out-of-stock-products'); ?>"><span class="pc-micon"><i data-feather="alert-triangle"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_out_of_stock'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/expired-products'); ?>"><span class="pc-micon"><i data-feather="clock"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_expired_products'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/tax-type'); ?>"><span class="pc-micon"><i data-feather="percent"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product_tax'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/products-category'); ?>"><span class="pc-micon"><i data-feather="grid"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product_category'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/storage'); ?>"><span class="pc-micon"><i data-feather="database"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_storage'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/processor'); ?>"><span class="pc-micon"><i data-feather="cpu"></i></span><span class="pc-mtext">Processor</span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/ukuran-layar'); ?>"><span class="pc-micon"><i data-feather="maximize"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_screen_size'); ?></span></a></li>
            </ul>
          </li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/suppliers-list'); ?>"><span class="pc-micon"><i data-feather="truck"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_suppliers'); ?></span></a></li>
          <li class="pc-item pc-hasmenu">
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_offerrings'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-purchase'); ?>"><span class="pc-micon"><i data-feather="plus-circle"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_new_offerring'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-purchases'); ?>"><span class="pc-micon"><i data-feather="list"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_offerring_list'); ?></span></a></li>
            </ul>
          </li>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_sales_order'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-orders'); ?>"><span class="pc-micon"><i data-feather="shopping-cart"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_sales_manage'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-order'); ?>"><span class="pc-micon"><i data-feather="plus-circle"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_new_order'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/packed-orders'); ?>"><span class="pc-micon"><i data-feather="package"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_packed_orders'); ?></span></a></li>
              <!-- <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/delivered-orders'); ?>"><span class="pc-micon"><i data-feather="truck"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_delivered_orders'); ?></span></a></li>
                    <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/cancelled-orders'); ?>"><span class="pc-micon"><i data-feather="slash"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_cancelled_orders'); ?></span></a></li>
                    <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/order-quotes'); ?>"><span class="pc-micon"><i data-feather="clipboard"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_quote_orders'); ?></span></a></li>
                    <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-quote'); ?>"><span class="pc-micon"><i data-feather="edit"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_quote_order'); ?></span></a></li> -->
            </ul>
          </li>
        </ul>
      </li>
  <?php endif;
  endif; ?>


  <?php if (isset($setup_modules['inventory'])): if ($setup_modules['inventory'] == 1): ?>
      <li class="pc-item pc-hasmenu">
        <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="package"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_inventory_aja'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
        <ul class="pc-submenu">
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/warehouse-list-aja'); ?>"><span class="pc-micon"><i data-feather="home"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_competitor'); ?></span></a></li>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_product'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/product-list-aja'); ?>"><span class="pc-micon"><i data-feather="box"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/out-of-stock-products-aja'); ?>"><span class="pc-micon"><i data-feather="alert-triangle"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_out_of_stock'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/expired-products-aja'); ?>"><span class="pc-micon"><i data-feather="clock"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_expired_products'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/bundling'); ?>"><span class="pc-micon"><i data-feather="layers"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_bundling'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/products-category-aja'); ?>"><span class="pc-micon"><i data-feather="grid"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product_category'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/cheapest'); ?>"><span class="pc-micon"><i data-feather="trending-down"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_cheapest'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/shop'); ?>"><span class="pc-micon"><i data-feather="shopping-bag"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_shop'); ?></span></a></li>
            </ul>
          </li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/suppliers-list-aja'); ?>"><span class="pc-micon"><i data-feather="truck"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_suppliers'); ?></span></a></li>
          <li class="pc-item pc-hasmenu">
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_offerrings'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-purchase'); ?>"><span class="pc-micon"><i data-feather="plus-circle"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_new_offerring'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-purchases'); ?>"><span class="pc-micon"><i data-feather="list"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_offerring_list'); ?></span></a></li>
            </ul>
          </li>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><?= lang('Inventory.xin_sales_order'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-orders'); ?>"><span class="pc-micon"><i data-feather="shopping-cart"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_sales_manage'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-order'); ?>"><span class="pc-micon"><i data-feather="plus-circle"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_new_order'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/packed-orders'); ?>"><span class="pc-micon"><i data-feather="package"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_packed_orders'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/delivered-orders'); ?>"><span class="pc-micon"><i data-feather="truck"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_delivered_orders'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/cancelled-orders'); ?>"><span class="pc-micon"><i data-feather="slash"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_cancelled_orders'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/order-quotes'); ?>"><span class="pc-micon"><i data-feather="clipboard"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_quote_orders'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-quote'); ?>"><span class="pc-micon"><i data-feather="edit"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_quote_order'); ?></span></a></li>
            </ul>
          </li>
        </ul>
      </li>
  <?php endif;
  endif; ?>

  <!-- AI Bots -->
  <li class="pc-item pc-hasmenu"> <a href="#" class="pc-link sidenav-toggle"><span class="pc-micon"><i data-feather="zap"></i></span><span class="pc-mtext">AI Bots</span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
    <ul class="pc-submenu">
      <li class="pc-item"> <a class="pc-link" href="<?= site_url('erp/ai'); ?>"><span class="pc-micon"><i data-feather="cpu"></i></span><span class="pc-mtext">AI Assistant</span></a></li>
      <li class="pc-item"> <a class="pc-link" href="<?= site_url('erp/bot-wa'); ?>"><span class="pc-micon"><i data-feather="message-square"></i></span><span class="pc-mtext">WhatsApp Bot</span></a></li>
      <li class="pc-item"> <a class="pc-link" href="<?= site_url('broadcast'); ?>"><span class="pc-micon"><i data-feather="send"></i></span><span class="pc-mtext">Broadcast WA</span></a></li>
    </ul>
  </li>
  <li class="pc-item">
    <a href="<?= site_url('erp/app-version'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="smartphone" style="color:#4DB6AC"></i></span>
      <span class="pc-mtext">Mobile app</span>
    </a>
  </li>

  <!-- Tasks -->
  <li class="pc-item"> <a href="<?= site_url('erp/tasks-grid'); ?>" class="pc-link"><span class="pc-micon"><i data-feather="check-square"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.left_tasks'); ?>
      </span> </a> </li>
  <!-- Projects -->
  <li class="pc-item"><a href="<?= site_url('erp/projects-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="folder"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.projects'); ?>
      </span></a></li>
  <!-- Bugs -->
  <li class="pc-item pc-hasmenu <?php if (in_array($arr_mod['path_url'] ?? '', ['bugs', 'bug_status'])) echo 'pc-trigger'; ?>">
    <a href="#" class="pc-link sidenav-toggle">
      <span class="pc-micon"><i data-feather="alert-circle" style="color:#e11d48;"></i></span>
      <span class="pc-mtext"><?= lang('Bugs.xin_bugs'); ?></span>
      <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
    </a>
    <ul class="pc-submenu">
      <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'bugs') echo 'active'; ?>">
        <a class="pc-link" href="<?= site_url('erp/bugs'); ?>">
          <span class="pc-micon"><i data-feather="list"></i></span>
          <span class="pc-mtext"><?= lang('Bugs.xin_all_bugs'); ?></span>
        </a>
      </li>
      <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'bug_status') echo 'active'; ?>">
        <a class="pc-link" href="<?= site_url('erp/bugs/bug_status'); ?>">
          <span class="pc-micon"><i data-feather="settings"></i></span>
          <span class="pc-mtext"><?= lang('Bugs.xin_bug_statuses'); ?></span>
        </a>
      </li>
    </ul>
  </li>
  <!-- Budget & Expenses -->
  <li class="pc-item pc-hasmenu <?php if (in_array($arr_mod['path_url'] ?? '', ['budget_dashboard','budgets','expenses','expense_approvals'])) echo 'pc-trigger'; ?>">
    <a href="#" class="pc-link sidenav-toggle">
      <span class="pc-micon"><i data-feather="dollar-sign" style="color:#6366f1;"></i></span>
      <span class="pc-mtext">Budget & Expenses</span>
      <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
    </a>
    <ul class="pc-submenu">
      <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/budget-dashboard'); ?>">
        <span class="pc-micon"><i data-feather="grid"></i></span>
        <span class="pc-mtext">Budget Dashboard</span></a>
      </li>
      <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/budgets'); ?>">
        <span class="pc-micon"><i data-feather="briefcase"></i></span>
        <span class="pc-mtext">Budgets</span></a>
      </li>
      <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/expenses'); ?>">
        <span class="pc-micon"><i data-feather="credit-card"></i></span>
        <span class="pc-mtext">Expenses</span></a>
      </li>
      <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/expense-approvals'); ?>">
        <span class="pc-micon"><i data-feather="check-circle"></i></span>
        <span class="pc-mtext">Expense Approvals</span></a>
      </li>
    </ul>
  </li>
  <!-- Rentals -->
  <!-- <li class="pc-item"><a href="<?= site_url('erp/rentals-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="folder"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.left_projects'); ?>
      </span></a></li> -->
  <!-- Clients -->
  <!-- <li class="pc-item"><a href="<?= site_url('erp/clients-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="user-check"></i></span><span class="pc-mtext">
        <?= lang('Projects.xin_manage_clients'); ?>
      </span></a></li> -->
  <!-- Leads -->
  <li class="pc-item"><a href="<?= site_url('erp/leads-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="target"></i></span><span class="pc-mtext">
        <?= lang('Login.xin_employee_password'); ?>
      </span></a></li>
  <!-- Performance -->
  <?php if (isset($setup_modules['performance'])): if ($setup_modules['performance'] == 1): ?>
      <li class="<?php if (!empty($arr_mod['talent_open'])) echo $arr_mod['talent_open']; ?> pc-item"> <a href="#" class="pc-link sidenav-toggle"> <span class="pc-micon"><i data-feather="award"></i></span>
          <?= lang('Dashboard.left_talent_management'); ?>
          </span><span class="pc-arrow"><i data-feather="chevron-right"></i></span> </a>
        <ul class="pc-submenu" <?php if (!empty($arr_mod['talent_style_ul'])) echo $arr_mod['talent_style_ul']; ?>>
          <li class="pc-item <?php if (!empty($arr_mod['indicator_active'])) echo $arr_mod['indicator_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/performance-indicator-list'); ?>"><span class="pc-micon"><i data-feather="bar-chart-2"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.left_performance_indicator'); ?></span></a> </li>
          <li class="pc-item <?php if (!empty($arr_mod['appraisal_active'])) echo $arr_mod['appraisal_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/performance-appraisal-list'); ?>"><span class="pc-micon"><i data-feather="star"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.left_performance_appraisal'); ?></span></a> </li>
          <li class="pc-item <?php if (!empty($arr_mod['competencies_active'])) echo $arr_mod['competencies_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/competencies'); ?>"><span class="pc-micon"><i data-feather="zap"></i></span><span class="pc-mtext">
                <?= lang('Performance.xin_competencies'); ?></span></a> </li>
          <li class="pc-item <?php if (!empty($arr_mod['goal_track_active'])) echo $arr_mod['goal_track_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/track-goals'); ?>"><span class="pc-micon"><i data-feather="target"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.xin_hr_goal_tracking'); ?></span></a> </li>
          <li class="pc-item <?php if (!empty($arr_mod['tracking_type_active'])) echo $arr_mod['tracking_type_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/goal-type'); ?>"><span class="pc-micon"><i data-feather="flag"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.xin_hr_goal_tracking_type'); ?></span></a> </li>
          <li class="pc-item <?php if (!empty($arr_mod['goals_calendar_active'])) echo $arr_mod['goals_calendar_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/goals-calendar'); ?>"><span class="pc-micon"><i data-feather="calendar"></i></span><span class="pc-mtext">
                <?= lang('Performance.xin_goals_calendar'); ?></span></a> </li>
        </ul>
      </li>
  <?php endif;
  endif; ?>
  <?php if (isset($setup_modules['recruitment'])): if ($setup_modules['recruitment'] == 1): ?>
      <!-- Recruitment -->
      <li class="pc-item"> <a href="<?= site_url('erp/jobs-list'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="user-plus"></i></span><span class="pc-mtext">
            <?= lang('Recruitment.xin_recruitment_ats'); ?>
          </span> </a> </li>
  <?php endif;
  endif; ?>
  <!-- Tickets -->
  <li class="pc-item"> <a href="<?= site_url('erp/support-tickets'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="message-circle"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.dashboard_helpdesk'); ?>
      </span> </a> </li>
  <!-- Invoices -->
  <li class="pc-item"><a href="<?= site_url('erp/invoices-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="file-text"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.xin_invoices_title'); ?>
      </span></a></li>
  <!-- Estimates -->
  <li class="pc-item"><a href="<?= site_url('erp/estimates-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="clipboard"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.xin_estimates'); ?>
      </span></a></li>
  <!-- Notes -->
  <li class="pc-item"><a href="<?= site_url('erp/notes'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="book"></i></span><span class="pc-mtext">
        <?= lang('Notes'); ?>
      </span></a></li>
  <!-- Mind Map -->
  <li class="pc-item"><a href="<?= site_url('erp/mindmap'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="share-2"></i></span><span class="pc-mtext">Mind Map</span></a></li>
  <!-- QuickSend -->
  <?php if (in_array('quicksend', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
  <li class="pc-item"><a href="<?= site_url('erp/quicksend'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="send"></i></span><span class="pc-mtext">QuickSend</span></a></li>
  <?php endif; ?>
  <!-- Intercom Rumah -->
  <li class="pc-item"><a href="<?= site_url('erp/intercom'); ?>" class="pc-link <?= (isset($path_url) && $path_url == 'intercom') ? 'active' : '' ?>"><span class="pc-micon"><i data-feather="speaker" style="color:#6366f1"></i></span><span class="pc-mtext">Intercom Rumah</span></a></li>
  <!-- Leave -->
  <li class="pc-item"> <a href="<?= site_url('erp/leave-list'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="umbrella"></i></span><span class="pc-mtext">
        <?= lang('Leave.left_leave_request'); ?>
      </span> </a> </li>
  <?php if (isset($setup_modules['training'])): if ($setup_modules['training'] == 1): ?>
      <!-- Training Session -->
      <li class="pc-item"> <a href="<?= site_url('erp/training-sessions'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="book-open"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.left_training'); ?>
          </span> </a> </li>
  <?php endif;
  endif; ?>
  <!-- Disciplinary -->
  <li class="pc-item"> <a href="<?= site_url('erp/disciplinary-cases'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="shield"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.left_warnings'); ?>
      </span> </a> </li>
  <li class="pc-item">
    <a href="<?= site_url('erp/app-version'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="smartphone"></i></span>
      <span class="pc-mtext">Mobile app</span>
    </a>
  </li>
</ul>