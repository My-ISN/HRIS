<style>
:root {
    --theme-active-bg: linear-gradient(135deg, rgba(99, 102, 241, 0.12), rgba(139, 92, 246, 0.04));
    --theme-active-text: #4f46e5;
    --theme-hover-bg: rgba(99, 102, 241, 0.06);
    --theme-hover-text: #4f46e5;
    --theme-indicator: #6366f1;
    --theme-sub-active-text: #4f46e5;
    --theme-link-color: #475569;
}
/* Premium Sidebar Style Override */
.pc-navbar {
    padding-top: 10px;
}
.pc-navbar .pc-item {
    margin: 2px 8px;
}
.pc-navbar .pc-link {
    border-radius: 8px !important;
    padding: 10px 14px !important;
    transition: all 0.15s ease-in-out;
    color: var(--theme-link-color) !important;
    display: flex;
    align-items: center;
}
.pc-navbar .pc-link:hover {
    background: var(--theme-hover-bg) !important;
    color: var(--theme-hover-text) !important;
    transform: translateX(2px);
    text-decoration: none;
}
.pc-navbar .pc-link:hover .pc-micon svg,
.pc-navbar .pc-link:hover .pc-micon i {
    color: var(--theme-hover-text) !important;
    stroke: var(--theme-hover-text) !important;
    transform: scale(1.03);
}
.pc-navbar .pc-micon svg {
    fill: none !important;
}
.pc-navbar .pc-micon svg,
.pc-navbar .pc-micon i {
    transition: all 0.15s ease-in-out;
}
/* Active item style */
.pc-navbar .pc-item.active > .pc-link {
    background: var(--theme-active-bg) !important;
    color: var(--theme-active-text) !important;
    font-weight: 600 !important;
    position: relative;
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.03);
}
.pc-navbar .pc-item.active > .pc-link::before {
    content: "";
    position: absolute;
    left: 0;
    top: 6px;
    bottom: 6px;
    width: 3px;
    background: var(--theme-indicator);
    border-radius: 0 4px 4px 0;
}
.pc-navbar .pc-item.active > .pc-link .pc-micon svg,
.pc-navbar .pc-item.active > .pc-link .pc-micon i {
    color: var(--theme-active-text) !important;
    stroke: var(--theme-active-text) !important;
}
/* Submenu styles */
.pc-navbar .pc-submenu {
    padding-left: 12px !important;
    border-left: 1px dashed #cbd5e1 !important;
    margin-left: 24px !important;
    margin-top: 4px !important;
    margin-bottom: 6px !important;
}
.pc-navbar .pc-submenu .pc-item::before {
    display: none !important;
    content: none !important;
}
.pc-navbar .pc-submenu .pc-link,
.pc-navbar .pc-item.active .pc-submenu .pc-link,
.pc-navbar .pc-item .pc-submenu .pc-link {
    padding: 6px 12px !important;
    font-size: 13px !important;
    background: transparent !important;
    box-shadow: none !important;
    border-left: none !important;
}
.pc-navbar .pc-submenu .pc-item.active > .pc-link {
    border-left: none !important;
    background: transparent !important;
    color: var(--theme-sub-active-text) !important;
    font-weight: 600 !important;
}
.pc-navbar .pc-submenu .pc-item.active > .pc-link .pc-micon svg,
.pc-navbar .pc-submenu .pc-item.active > .pc-link .pc-micon i,
.pc-navbar .pc-submenu .pc-link:hover .pc-micon svg,
.pc-navbar .pc-submenu .pc-link:hover .pc-micon i {
    color: var(--theme-sub-active-text) !important;
    stroke: var(--theme-sub-active-text) !important;
}
.pc-navbar .pc-submenu .pc-item.active > .pc-link::before {
    display: none !important;
}
/* Caption / Section header styling */
.pc-navbar .pc-caption {
    font-size: 11px !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.06em !important;
    color: #94a3b8 !important;
    margin-top: 15px !important;
    margin-bottom: 5px !important;
    padding-left: 15px !important;
}
/* Sidebar Top Header & Toggle Styles */
#sidebar-top-caption {
    padding-right: 16px !important;
    margin-top: 12px !important;
    margin-bottom: 12px !important;
}
.sidebar-top-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    margin: 0;
    color: inherit;
}
.sidebar-top-title {
    font-size: 12.5px !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    color: var(--theme-link-color) !important;
    opacity: 0.85;
}
#sidebar-toggle-btn {
    width: 28px;
    height: 28px;
    border-radius: 8px !important;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    padding: 0;
    flex-shrink: 0;
    border: 1px solid var(--toggle-border, rgba(100, 116, 139, 0.15)) !important;
    background: transparent !important;
    color: inherit !important;
    opacity: 0.65;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
}
#sidebar-toggle-btn:hover {
    opacity: 1;
    background: var(--theme-hover-bg) !important;
    color: var(--theme-hover-text) !important;
    border-color: var(--theme-indicator) !important;
    transform: scale(1.05);
}
</style>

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

$arr_mod = select_module_class($router->controllerName(), $router->methodName());

$is_company = ($user_info['user_type'] === 'company' || $user_info['user_type'] === 'super_user');
$is_staff   = ($user_info['user_type'] === 'staff');

// Cek jika role staff memiliki All Menu Access (role_access == 1)
$is_all_menu_access = false;
if ($is_staff && !empty($user_info['user_role_id'])) {
    $RolesModel_menu = new \App\Models\RolesModel();
    $user_role_row   = $RolesModel_menu->where('role_id', $user_info['user_role_id'])->first();
    if ($user_role_row && (int)($user_role_row['role_access'] ?? 0) === 1) {
        $is_all_menu_access = true;
    }
}

$has_access = function($resource) use ($is_company, $is_all_menu_access) {
    if ($is_company || $is_all_menu_access) {
        return true;
    }
    return in_array($resource, staff_role_resource());
};

$xin_com_system = erp_company_settings();
$setup_modules = unserialize($xin_com_system['setup_modules'] ?? '');
if (!is_array($setup_modules)) $setup_modules = [];
if ($is_company) {
    $setup_modules['inventory'] = 1;
}
?>


<ul class="pc-navbar">
  <li class="pc-item pc-caption" id="sidebar-top-caption">
    <label class="sidebar-top-label">
      <span class="sidebar-top-title"><?= ($is_company && !empty($xin_system['company_name'])) ? esc($xin_system['company_name']) : lang('Main.xin_your_apps'); ?></span>
      <button id="sidebar-toggle-btn" title="Sembunyikan Sidebar">
        <svg id="sidebar-toggle-icon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="15 18 9 12 15 6"></polyline>
        </svg>
      </button>
    </label>
  </li>

  <!-- 1. Dashboard -->
  <li class="pc-item"><a href="<?= site_url('erp/desk'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="home" style="color:#5C6BC0"></i></span><span class="pc-mtext">
        <?= lang('Dashboard.dashboard_title'); ?>
      </span></a></li>

  <!-- Rutin Harian Staf -->
  <li class="pc-item"><a href="<?= site_url('erp/rutin-harian');?>" class="pc-link"><span class="pc-micon"><i data-feather="check-square" style="color:#10b981;"></i></span><span class="pc-mtext">Rutin Harian</span></a></li>

  <!-- 2. Employees -->
  <?php if ($is_company || $has_access('staff2') || $has_access('shift1') || $has_access('staffexit1')) { ?>
    <li class="pc-item"><a href="<?= site_url('erp/staff-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="user-check" style="color:#5C6BC0"></i></span><span class="pc-mtext">
          <?= lang('Dashboard.dashboard_employees'); ?>
        </span></a></li>
  <?php } ?>

  <!-- 3. CoreHR (Department, Designation, Policy, Announcement, OrgChart, Staff DNA, Coins, Cuti / Leave) -->
  <?php if ($is_company || $has_access('news1') || $has_access('department1') || $has_access('designation1') || $has_access('policy1') || $has_access('leave2') || $has_access('hr_leave') || $has_access('leave1') || in_array('leave_policy1', staff_role_resource()) || in_array('leave_policy', staff_role_resource())) { ?>
    <li class="pc-item pc-hasmenu <?php if (!empty($arr_mod['corehr_open']) || (isset($path_url) && in_array($path_url, ['leave', 'leave_policy']))) echo 'pc-trigger active'; ?>"> <a href="#" class="pc-link sidenav-toggle"> <span class="pc-micon"><i data-feather="git-branch" style="color:#EF5350"></i></span>
        <span class="pc-mtext"><?= lang('Dashboard.dashboard_core_hr'); ?></span>
        <span class="pc-arrow"><i data-feather="chevron-right"></i></span> </a>
      <ul class="pc-submenu" <?php if (!empty($arr_mod['core_style_ul'])) echo $arr_mod['core_style_ul']; ?>>
        <?php if ($is_company || $has_access('department1')) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['department_active'])) echo $arr_mod['department_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/departments-list'); ?>"><span class="pc-micon"><i data-feather="grid" style="color:#7E57C2"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.left_department'); ?></span></a> </li>
        <?php } ?>
        <?php if ($is_company || $has_access('designation1')) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['designation_active'])) echo $arr_mod['designation_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/designation-list'); ?>"><span class="pc-micon"><i data-feather="tag" style="color:#FF8A65"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.left_designation'); ?></span></a> </li>
        <?php } ?>
        <?php if ($is_company || $has_access('policy1')) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['policies_active'])) echo $arr_mod['policies_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/policies-list'); ?>"><span class="pc-micon"><i data-feather="file" style="color:#78909C"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.header_policies'); ?></span></a> </li>
        <?php } ?>
        <?php if ($is_company || $has_access('news1')) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['announcements_active'])) echo $arr_mod['announcements_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/news-list'); ?>"><span class="pc-micon"><i data-feather="bell" style="color:#FFCA28"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.left_announcement_make'); ?></span></a> </li>
        <?php } ?>
        <?php if ($is_company || $has_access('org_chart')) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['chart_active'])) echo $arr_mod['chart_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/chart'); ?>"><span class="pc-micon"><i data-feather="share-2" style="color:#26A69A"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.xin_org_chart_title'); ?></span></a> </li>
        <?php } ?>
        <?php if ($is_company || $has_access('vision_mission1')) { ?>
          <li class="pc-item"> <a class="pc-link" href="<?= site_url('erp/company-strategy'); ?>"><span class="pc-micon"><i data-feather="flag" style="color:#EC407A"></i></span><span class="pc-mtext">
                Visi, Misi & Budaya</span></a> </li>
        <?php } ?>
        <!-- Cuti / Leave in CoreHR -->
        <?php if ($is_company || $has_access('leave2') || $has_access('hr_leave') || $has_access('leave1')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'leave') echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/leave-list'); ?>">
              <span class="pc-micon"><i data-feather="calendar" style="color:#00ACC1"></i></span>
              <span class="pc-mtext">Pengajuan & Sisa Cuti</span>
            </a>
          </li>
        <?php } ?>
        <!-- Kebijakan Cuti (leave policy settings) -->
        <?php if ($is_company || in_array('leave_policy1', staff_role_resource()) || in_array('leave_policy', staff_role_resource())) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'leave_policy') echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/leave-policy'); ?>">
              <span class="pc-micon"><i data-feather="sliders" style="color:#00838F"></i></span>
              <span class="pc-mtext">Kebijakan Cuti</span>
            </a>
          </li>
        <?php } ?>
        <!-- Staff DNA in CoreHR -->
        <li class="pc-item">
          <a href="<?= $is_company ? site_url('erp/StaffDna') : site_url('erp/StaffDna/assessment'); ?>" class="pc-link">
            <span class="pc-micon"><i data-feather="activity" style="color:#7c3aed"></i></span>
            <span class="pc-mtext" style="color:#7c3aed;font-weight:500"><?= lang('Dashboard.left_staff_dna'); ?></span>
          </a>
        </li>
        <?php if ($is_company) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['view_all_coins'])) echo $arr_mod['view_all_coins']; ?>"> <a class="pc-link" href="<?= site_url('erp/view_coins'); ?>"><span class="pc-micon"><i data-feather="star" style="color:#FFCA28"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.xin_view_all_coins_title'); ?></span></a> </li>
        <?php } ?>
      </ul>
    </li>
  <?php } ?>

  <!-- 4. Attendance -->
  <?php if ($is_company || $has_access('attendance') || $has_access('timesheet') || $has_access('upattendance1') || $has_access('monthly_time') || $has_access('overtime_req1')) { ?>
    <li class="pc-item pc-hasmenu <?php if (!empty($arr_mod['attendance_open'])) echo $arr_mod['attendance_open']; ?>"> <a href="#" class="pc-link sidenav-toggle"><span class="pc-micon"><i data-feather="activity" style="color:#26C6DA"></i></span><span class="pc-mtext">
          <?= lang('Dashboard.left_attendance'); ?>
        </span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
      <ul class="pc-submenu" <?php if (!empty($arr_mod['attendance_style_ul'])) echo $arr_mod['attendance_style_ul']; ?>>
        <li class="pc-item <?php if (!empty($arr_mod['attnd_active'])) echo $arr_mod['attnd_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/attendance-list'); ?>"><span class="pc-micon"><i data-feather="user-check" style="color:#5C6BC0"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.left_attendance'); ?></span></a> </li>
        <?php if ($is_company || $has_access('upattendance1')) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['upd_attnd_active'])) echo $arr_mod['upd_attnd_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/manual-attendance'); ?>"><span class="pc-micon"><i data-feather="edit-3" style="color:#FFA726"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.left_update_attendance'); ?></span></a> </li>
        <?php } ?>
        <li class="pc-item <?php if (!empty($arr_mod['timesheet_active'])) echo $arr_mod['timesheet_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/monthly-attendance'); ?>"><span class="pc-micon"><i data-feather="calendar" style="color:#26C6DA"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.xin_month_timesheet_title'); ?></span></a> </li>
        <?php if ($is_company || $has_access('overtime_req1')) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['overtime_active'])) echo $arr_mod['overtime_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/overtime-request'); ?>"><span class="pc-micon"><i data-feather="sunrise" style="color:#FFA726"></i></span><span class="pc-mtext">
                <?= lang('Dashboard.xin_overtime_request'); ?></span></a> </li>
        <?php } ?>
      </ul>
    </li>
  <?php } ?>

  <!-- 4b. Kurir — Laporan Pengantaran (di bawah Attendance) -->
  <?php if ($is_company || $has_access('kurir1') || $has_access('hr_kurir')): ?>
  <li class="pc-item <?php if (isset($path_url) && $path_url === 'kurir_list') echo 'active'; ?>">
    <a class="pc-link" href="<?= site_url('erp/kurir'); ?>">
      <span class="pc-micon"><i data-feather="truck" style="color:#FF7043"></i></span>
      <span class="pc-mtext">Laporan Kurir</span>
    </a>
  </li>
  <?php if ($is_company): ?>
  <li class="pc-item <?php if (isset($path_url) && $path_url === 'kurir_tracking') echo 'active'; ?>">
    <a class="pc-link" href="<?= site_url('erp/kurir/tracking'); ?>">
      <span class="pc-micon"><i data-feather="map-pin" style="color:#2563eb"></i></span>
      <span class="pc-mtext">Tracking Kurir</span>
    </a>
  </li>
  <?php endif; ?>
  <?php endif; ?>

  <!-- 5. Laptop Rental (bisnis utama - naik ke atas) -->
  <?php if ($is_company || $has_access('rent_plan') || $has_access('rental1') || $has_access('rental_client') || $has_access('rental_clients') || $has_access('rental_checking') || $has_access('checklist_templates') || $has_access('checklist_inspections') || $has_access('rental_agreement') || $has_access('rental_guarantees') || $has_access('rental_prices') || $has_access('rental_shipping') || $has_access('rental_reviews') || $has_access('rental_sources')): ?>
    <li class="pc-item pc-hasmenu">
      <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="monitor" style="color:#78909C"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_laptop_rental'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
      <ul class="pc-submenu">
        <?php if ($is_company || $has_access('rent_plan') || $has_access('rental1') || $has_access('rental_client')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rentals-list'); ?>"><span class="pc-micon"><i data-feather="list" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_rent_plan'); ?></span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/orders-history'); ?>"><span class="pc-micon"><i data-feather="database" style="color:#29B6F6"></i></span><span class="pc-mtext"><?= lang('Dashboard.xin_all_order_history'); ?></span></a></li>
          <li class="pc-item <?php if (isset($path_url) && in_array($path_url, ['referrals', 'my_referrals'])) echo 'active'; ?>"><a class="pc-link" href="<?= site_url('erp/referrals'); ?>"><span class="pc-micon"><i data-feather="share-2" style="color:#10B981"></i></span><span class="pc-mtext">Referral</span></a></li>
        <?php endif; ?>

        <?php if ($is_company || $has_access('rental_clients')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/clients-list'); ?>"><span class="pc-micon"><i data-feather="users" style="color:#8D6E63"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_manage_clients'); ?></span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('checklist_templates')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/checklist-templates'); ?>"><span class="pc-micon"><i data-feather="check-square" style="color:#10B981"></i></span><span class="pc-mtext">Template Checklist Laptop</span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('checklist_inspections')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/checklist-inspections'); ?>"><span class="pc-micon"><i data-feather="clipboard" style="color:#6366F1"></i></span><span class="pc-mtext">Audit Pemeriksaan Laptop</span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('rental_checking')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/pengecekan-list'); ?>"><span class="pc-micon"><i data-feather="search" style="color:#FFA726"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_checking'); ?></span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('rental_agreement')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/agreement-list'); ?>"><span class="pc-micon"><i data-feather="file-text" style="color:#FF7043"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_rental_agreement'); ?></span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('rental_guarantees')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/guarantees'); ?>"><span class="pc-micon"><i data-feather="shield" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_guarantees'); ?></span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('rental_prices')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/laptop-price'); ?>"><span class="pc-micon"><i data-feather="tag" style="color:#FF8A65"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_rental_prices'); ?></span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('rental_shipping')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/biaya-kirim'); ?>"><span class="pc-micon"><i data-feather="send" style="color:#5C6BC0"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_shipping_cost'); ?></span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('rental_shipping')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rental-billing-settings'); ?>"><span class="pc-micon"><i data-feather="clock" style="color:#26A69A"></i></span><span class="pc-mtext">Pengaturan Tagihan</span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('rent_plan') || $has_access('rental1')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/diskon'); ?>"><span class="pc-micon"><i data-feather="tag" style="color:#FF8A65"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_discount'); ?></span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/accessories'); ?>"><span class="pc-micon"><i data-feather="headphones" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_accessories'); ?></span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rak'); ?>"><span class="pc-micon"><i data-feather="archive" style="color:#78909C"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_rak_dokumen'); ?></span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/inventory/source_graph'); ?>"><span class="pc-micon"><i data-feather="bar-chart-2" style="color:#6366f1"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_ad_graph'); ?></span></a></li>
          <?php if ($is_company || $has_access('rental_sources')): ?>
            <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/inventory/customer_sources'); ?>"><span class="pc-micon"><i data-feather="settings" style="color:#7c3aed"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_customer_sources'); ?></span></a></li>
          <?php endif; ?>
        <?php endif; ?>
        <?php if ($is_company || $has_access('rental_reviews')): ?>
          <li class="pc-item pc-hasmenu <?php if (isset($path_url) && in_array($path_url, ['rental-reviews', 'review_analytics', 'questions_list'])) echo 'pc-trigger active'; ?>">
            <a href="#" class="pc-link sidenav-toggle"><span class="pc-micon"><i data-feather="star" style="color:#FFB800"></i></span><span class="pc-mtext">Reputasi Bisnis</span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rental-reviews'); ?>"><span class="pc-micon"><i data-feather="list" style="color:#FFB800"></i></span><span class="pc-mtext">Dashboard & Ulasan</span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rental-reviews/analytics'); ?>"><span class="pc-micon"><i data-feather="pie-chart" style="color:#10B981"></i></span><span class="pc-mtext">Analisis Kepuasan</span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rental-reviews/questions'); ?>"><span class="pc-micon"><i data-feather="help-circle" style="color:#6366F1"></i></span><span class="pc-mtext">Kelola Kuesioner</span></a></li>
            </ul>
          </li>
        <?php endif; ?>
      </ul>
    </li>
  <?php endif; ?>

  <!-- 6. Inventory Control (Laptop) -->
  <?php if (isset($setup_modules['inventory']) && $setup_modules['inventory'] == 1 && ($is_company || $has_access('warehouse1') || $has_access('product1') || $has_access('out_of_stock') || $has_access('expired_product') || $has_access('product_category1') || $has_access('supplier1') || $has_access('purchases1') || $has_access('purchases2') || $has_access('sales_order1') || $has_access('sales_order2'))): ?>
    <li class="pc-item pc-hasmenu">
      <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="package" style="color:#78909C"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_inventory_control'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
      <ul class="pc-submenu">
        <?php if ($is_company || $has_access('product1') || $has_access('laptop_unit1') || $has_access('out_of_stock') || $has_access('expired_product') || $has_access('product_category1') || $has_access('tax_type1')): ?>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="monitor" style="color:#5C6BC0"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_laptop'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <?php if ($is_company || $has_access('product1')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/product-list'); ?>"><span class="pc-micon"><i data-feather="box" style="color:#FF7043"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_laptops'); ?></span></a></li>
              <?php endif; ?>
              <?php if ($is_company || $has_access('product1') || $has_access('laptop_unit1')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/laptop-units'); ?>"><span class="pc-micon"><i data-feather="cpu" style="color:#FF7043"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_unit_laptop'); ?></span></a></li>
              <?php endif; ?>
              <?php if ($is_company || $has_access('out_of_stock')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/out-of-stock-products'); ?>"><span class="pc-micon"><i data-feather="alert-triangle" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_program_marketplace'); ?></span></a></li>
              <?php endif; ?>
              <?php if ($is_company || $has_access('expired_product')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/expired-products'); ?>"><span class="pc-micon"><i data-feather="clock" style="color:#FFA726"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_expired_products'); ?></span></a></li>
              <?php endif; ?>
              <?php if ($is_company || $has_access('tax_type1')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/tax-type'); ?>"><span class="pc-micon"><i data-feather="percent" style="color:#EC407A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product_tax'); ?></span></a></li>
              <?php endif; ?>
              <?php if ($is_company || $has_access('product_category1')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/products-category'); ?>"><span class="pc-micon"><i data-feather="grid" style="color:#7E57C2"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product_category'); ?></span></a></li>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/ukuran-layar'); ?>"><span class="pc-micon"><i data-feather="maximize" style="color:#42A5F5"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_screen_size'); ?></span></a></li>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/storage'); ?>"><span class="pc-micon"><i data-feather="database" style="color:#78909C"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_storage'); ?></span></a></li>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/processor'); ?>"><span class="pc-micon"><i data-feather="cpu" style="color:#7E57C2"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_processor'); ?></span></a></li>
              <?php endif; ?>
            </ul>
          </li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('purchases1') || $has_access('purchases2')): ?>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="gift" style="color:#FFA726"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_offerrings'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <?php if ($is_company || $has_access('purchases1')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-purchase'); ?>"><span class="pc-micon"><i data-feather="plus-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_new_offerring'); ?></span></a></li>
              <?php endif; ?>
              <?php if ($is_company || $has_access('purchases2')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-purchases'); ?>"><span class="pc-micon"><i data-feather="list" style="color:#26A69A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_offerring_list'); ?></span></a></li>
              <?php endif; ?>
            </ul>
          </li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('sales_order1') || $has_access('sales_order2') || $has_access('paid_orders') || $has_access('unpaid_orders') || $has_access('packed_orders') || $has_access('delivered_orders') || $has_access('cancelled_orders') || $has_access('quote_order1') || $has_access('quote_order2')): ?>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="shopping-cart" style="color:#4CAF50"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_sales_order'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <?php if ($is_company || $has_access('sales_order1')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-orders'); ?>"><span class="pc-micon"><i data-feather="shopping-cart" style="color:#FF7043"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_sales_manage'); ?></span></a></li>
              <?php endif; ?>
              <?php if ($is_company || $has_access('sales_order2')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-offer'); ?>"><span class="pc-micon"><i data-feather="plus-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_new_offer'); ?></span></a></li>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-order'); ?>"><span class="pc-micon"><i data-feather="plus-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_new_order'); ?></span></a></li>
              <?php endif; ?>
              <?php if ($is_company || $has_access('paid_orders')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/paid-orders'); ?>"><span class="pc-micon"><i data-feather="check-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_paid_orders'); ?></span></a></li>
              <?php endif; ?>
              <?php if ($is_company || $has_access('unpaid_orders')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/unpaid-orders'); ?>"><span class="pc-micon"><i data-feather="x-circle" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_unpaid_orders'); ?></span></a></li>
              <?php endif; ?>
              <?php if ($is_company || $has_access('packed_orders')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/packed-orders'); ?>"><span class="pc-micon"><i data-feather="package" style="color:#78909C"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_late'); ?></span></a></li>
              <?php endif; ?>
            </ul>
          </li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('track_calendar')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/pengecekan-list'); ?>"><span class="pc-micon"><i data-feather="search" style="color:#29B6F6"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_pengecekan'); ?></span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/guarantees'); ?>"><span class="pc-micon"><i data-feather="shield" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_guarantees'); ?></span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/laptop-price'); ?>"><span class="pc-micon"><i data-feather="tag" style="color:#FF8A65"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_laptop_prices'); ?></span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/address'); ?>"><span class="pc-micon"><i data-feather="map-pin" style="color:#5C6BC0"></i></span><span class="pc-mtext"><?= lang('Main.xin_address'); ?></span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('supplier1')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/suppliers-list'); ?>"><span class="pc-micon"><i data-feather="truck" style="color:#8D6E63"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_suppliers'); ?></span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('client1')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/clients-list'); ?>"><span class="pc-micon"><i data-feather="users" style="color:#8D6E63"></i></span><span class="pc-mtext"><?= lang('Projects.xin_manage_clients'); ?></span></a></li>
        <?php endif; ?>
      </ul>
    </li>
  <?php endif; ?>

  <!-- 7. Inventory Aja (DISABLED)
  <?php if (false && isset($setup_modules['inventory']) && $setup_modules['inventory'] == 1 && ($is_company || $has_access('inventory'))): ?>
    <li class="pc-item pc-hasmenu">
      <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="package" style="color:#78909C"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_inventory_aja'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
      <ul class="pc-submenu">
        <?php if ($is_company || $has_access('inv_products')): ?>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="box" style="color:#FF7043"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/product-list-aja'); ?>"><span class="pc-micon"><i data-feather="box" style="color:#FF7043"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/out-of-stock-products-aja'); ?>"><span class="pc-micon"><i data-feather="alert-triangle" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_out_of_stock'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/expired-products-aja'); ?>"><span class="pc-micon"><i data-feather="clock" style="color:#FFA726"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_expired_products'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/bundling'); ?>"><span class="pc-micon"><i data-feather="layers" style="color:#7E57C2"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_bundling'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/products-category-aja'); ?>"><span class="pc-micon"><i data-feather="grid" style="color:#7E57C2"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product_category'); ?></span></a></li>
              <?php if ($is_staff && $has_access('inv_products')): ?>
                <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/tax-type-aja'); ?>"><span class="pc-micon"><i data-feather="percent" style="color:#EC407A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product_tax'); ?></span></a></li>
              <?php endif; ?>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/cheapest'); ?>"><span class="pc-micon"><i data-feather="trending-down" style="color:#FFCA28"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_cheapest'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/shop'); ?>"><span class="pc-micon"><i data-feather="shopping-bag" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_shop'); ?></span></a></li>
            </ul>
          </li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('inv_purchases')): ?>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="gift" style="color:#FFA726"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_offerrings'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-purchase'); ?>"><span class="pc-micon"><i data-feather="plus-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_new_offerring'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-purchases'); ?>"><span class="pc-micon"><i data-feather="list" style="color:#26A69A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_offerring_list'); ?></span></a></li>
            </ul>
          </li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('inv_salesorder')): ?>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="shopping-cart" style="color:#4CAF50"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_sales_order'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-orders'); ?>"><span class="pc-micon"><i data-feather="shopping-cart" style="color:#FF7043"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_sales_manage'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-order'); ?>"><span class="pc-micon"><i data-feather="plus-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_new_order'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/packed-orders'); ?>"><span class="pc-micon"><i data-feather="package" style="color:#78909C"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_packed_orders'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/delivered-orders'); ?>"><span class="pc-micon"><i data-feather="truck" style="color:#8D6E63"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_delivered_orders'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/cancelled-orders'); ?>"><span class="pc-micon"><i data-feather="slash" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_cancelled_orders'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/order-quotes'); ?>"><span class="pc-micon"><i data-feather="clipboard" style="color:#AB47BC"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_quote_orders'); ?></span></a></li>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-quote'); ?>"><span class="pc-micon"><i data-feather="edit" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_quote_order'); ?></span></a></li>
            </ul>
          </li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('inv_warehouse')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/warehouse-list-aja'); ?>"><span class="pc-micon"><i data-feather="home" style="color:#5C6BC0"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_competitor'); ?></span></a></li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('inv_suppliers')): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/suppliers-list-aja'); ?>"><span class="pc-micon"><i data-feather="truck" style="color:#8D6E63"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_suppliers'); ?></span></a></li>
        <?php endif; ?>
      </ul>
    </li>
  <?php endif; ?>
  -->

  <!-- 8. Products standalone (for inv_products access only, no full inventory) -->
  <?php if (!isset($setup_modules['inventory']) || $setup_modules['inventory'] != 1): ?>
    <?php if ($is_company || $has_access('inv_products')) { ?>
      <li class="pc-item"><a href="<?= site_url('erp/product-list-aja'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="box" style="color:#FF7043"></i></span><span class="pc-mtext">
            <?= lang('Inventory.xin_product'); ?>
          </span></a></li>
    <?php } ?>
  <?php endif; ?>

  <!-- 9. Projects -->
  <?php if ($is_company || $has_access('project1')) { ?>
    <li class="pc-item"><a href="<?= site_url('erp/projects-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="folder" style="color:#FF7043"></i></span><span class="pc-mtext">
          <?= lang('Dashboard.projects'); ?>
        </span></a></li>
  <?php } ?>

  <!-- 10. Tasks -->
  <?php if ($is_company || $has_access('task1')) { ?>
    <li class="pc-item"> <a href="<?= $is_company ? site_url('erp/tasks-grid') : site_url('erp/tasks-list'); ?>" class="pc-link"><span class="pc-micon"><i data-feather="check-square" style="color:#66BB6A"></i></span><span class="pc-mtext">
          <?= lang('Dashboard.left_tasks'); ?>
        </span> </a> </li>
  <?php } ?>

  <!-- 11. Payroll & THR -->
  <?php
  $db = \Config\Database::connect();
  $show_payroll = false;
  if ($is_company) {
      $show_payroll = true;
  } elseif ($is_staff && in_array('pay_history', staff_role_resource())) {
      $show_payroll = true;
  }

  if ($show_payroll) {
      $ip_restriction_on = 0;
      if ($db->fieldExists('payroll_ip_restriction', 'ci_erp_settings')) {
          $sys_row = $db->table('ci_erp_settings')->where('setting_id', 1)->get()->getRowArray();
          $ip_restriction_on = (int)($sys_row['payroll_ip_restriction'] ?? 0);
      }

      if ($ip_restriction_on) {
          $user_ip = service('request')->getIPAddress();
          $show_payroll = false;
          if ($db->tableExists('ci_public_ips')) {
              $allowed_ips = $db->table('ci_public_ips')->get()->getResultArray();
              foreach ($allowed_ips as $ip) {
                  if (trim($ip['ip_address']) === $user_ip) {
                      $show_payroll = true;
                      break;
                  }
              }
          }
      }
  }
  ?>

  <?php if ($show_payroll): ?>
    <li class="pc-item">
      <a href="<?= $is_company ? site_url('erp/payroll-list') : site_url('erp/payslip-history'); ?>" class="pc-link">
        <span class="pc-micon"><i data-feather="dollar-sign" style="color:#42A5F5"></i></span>
        <span class="pc-mtext"><?= lang('Dashboard.left_payroll'); ?></span>
      </a>
    </li>
  <?php endif; ?>

  <?php if ($is_company || $has_access('thr1') || ($is_staff && $user_info['user_role_id'] == 1)) { ?>
    <li class="pc-item">
      <a href="<?= site_url('erp/thr-list'); ?>" class="pc-link">
        <span class="pc-micon"><i data-feather="gift" style="color:#EC407A"></i></span>
        <span class="pc-mtext"><?= lang('Thr.xin_thr'); ?></span>
      </a>
    </li>
  <?php } ?>

  <!-- 11b. Bonus -->
  <?php if (true || $is_company || $has_access('bonus1') || $has_access('bonus_indicators') || $has_access('bonus_monthly') || $has_access('bonus_yearly') || ($is_staff && $user_info['user_role_id'] == 1)) { ?>
    <li class="pc-item pc-hasmenu">
      <a href="#" class="pc-link sidenav-toggle">
        <span class="pc-micon"><i data-feather="award" style="color:#FFA726"></i></span>
        <span class="pc-mtext"><?= lang('Bonus.xin_bonus'); ?></span>
        <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
      </a>
      <ul class="pc-submenu">
        <?php if (true || $is_company || $has_access('bonus1') || $has_access('bonus_indicators') || ($is_staff && $user_info['user_role_id'] == 1)) { ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/bonus-list'); ?>"><?= lang('Bonus.xin_bonus_indicator'); ?></a></li>
        <?php } ?>
        <?php if (true || $is_company || $has_access('bonus1') || $has_access('bonus_monthly') || ($is_staff && $user_info['user_role_id'] == 1)) { ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/bonus-monthly'); ?>"><?= lang('Bonus.xin_bonus_monthly'); ?></a></li>
        <?php } ?>
        <?php if (true || $is_company || $has_access('bonus1') || $has_access('bonus_yearly') || ($is_staff && $user_info['user_role_id'] == 1)) { ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/bonus-yearly'); ?>"><?= lang('Bonus.xin_bonus_yearly'); ?></a></li>
        <?php } ?>
      </ul>
    </li>
  <?php } ?>


  <!-- 12. Leave (Admin direct list) -->
  <?php if ($is_company) { ?>
    <li class="pc-item"> <a href="<?= site_url('erp/leave-list'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="umbrella" style="color:#AB47BC"></i></span><span class="pc-mtext">
          <?= lang('Leave.left_leave_request'); ?>
        </span> </a> </li>
  <?php } ?>

  <!-- 13. Staff Requests (staff-only dropdown: Leave, Expense, Loan, Travel, Kasbon) -->
  <?php if ($is_staff && ($has_access('leave1') || $has_access('expense1') || $has_access('loan1') || $has_access('travel1') || $has_access('overtime_req1'))): ?>
    <li class="pc-item <?php if (!empty($arr_mod['core_request_active'])) echo $arr_mod['core_request_active']; ?>"> <a href="#" class="pc-link sidenav-toggle"> <span class="pc-micon"><i data-feather="inbox" style="color:#AB47BC"></i></span>
        <span class="pc-mtext"><?= lang('Dashboard.dashboard_requests'); ?></span>
        <span class="pc-arrow"><i data-feather="chevron-right"></i></span> </a>
      <ul class="pc-submenu">
        <?php if ($has_access('leave2')) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['leave_request_active'])) echo $arr_mod['leave_request_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/leave-list'); ?>"><span class="pc-micon"><i data-feather="calendar" style="color:#EC407A"></i></span><span class="pc-mtext"><?= lang('Leave.left_leave_request'); ?></span></a> </li>
        <?php } ?>
        <?php if ($has_access('expense1')) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['expense_active'])) echo $arr_mod['expense_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/expense-list'); ?>"><span class="pc-micon"><i data-feather="credit-card" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Dashboard.dashboard_expense_claim'); ?></span></a> </li>
        <?php } ?>
        <?php if ($has_access('loan1')) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['travel_active'])) echo $arr_mod['travel_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/loan-request'); ?>"><span class="pc-micon"><i data-feather="dollar-sign" style="color:#FFA726"></i></span><span class="pc-mtext"><?= lang('Main.xin_request_loan'); ?></span></a> </li>
        <?php } ?>
        <?php if (isset($setup_modules['travel']) && $setup_modules['travel'] == 1 && $has_access('travel1')) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['travel_active'])) echo $arr_mod['travel_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/business-travel'); ?>"><span class="pc-micon"><i data-feather="compass" style="color:#42A5F5"></i></span><span class="pc-mtext"><?= lang('Dashboard.dashboard_travel_request'); ?></span></a> </li>
        <?php } ?>
        <?php if ($has_access('advance_salary1') || $is_company) { ?>
          <li class="pc-item <?php if (!empty($arr_mod['travel_active'])) echo $arr_mod['travel_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/advance-salary'); ?>"><span class="pc-micon"><i data-feather="pocket" style="color:#26A69A"></i></span><span class="pc-mtext"><?= lang('Main.xin_advance_salary'); ?></span></a> </li>
        <?php } ?>
        <li class="pc-item <?php if (isset($path_url) && $path_url === 'reimbursement') echo 'active'; ?>"> <a class="pc-link" href="<?= site_url('erp/reimbursement-list'); ?>"><span class="pc-micon"><i data-feather="file-text" style="color:#4f46e5"></i></span><span class="pc-mtext">Reimburse</span></a> </li>
      </ul>
    </li>
  <?php endif; ?>

  <!-- SECTION DIVIDER: Company Operations -->
  <?php if ($is_company || $has_access('accounts1') || $has_access('deposit1') || $has_access('expense1') || $has_access('dep_cat1') || $has_access('exp_cat1') || $has_access('indicator1') || $has_access('appraisal1') || $has_access('competency1') || $has_access('tracking1') || $has_access('track_type1') || $has_access('track_calendar') || $has_access('client1') || $has_access('invoice2') || $has_access('disciplinary1') || $has_access('case_type1')) { ?>
    <li class="pc-item pc-caption">
      <label>
        <?= ($is_company && !empty($xin_system['company_name'])) ? esc($xin_system['company_name']) : lang('Dashboard.dashboard_your_company'); ?>
      </label>
    </li>
  <?php } ?>

  <!-- 14. Report & Accounting -->
  <?php if ($is_company || $has_access('profit_loss1') || $has_access('balance_sheet1') || $has_access('cash_flow1') || $has_access('accounts1') || $has_access('deposit1') || $has_access('expense1') || $has_access('autopay1') || $has_access('autopay1_cat')) { ?>
    <li class="pc-item pc-hasmenu <?php if (isset($path_url) && in_array($path_url, ['profit_loss', 'balance_sheet', 'cash_flow', 'accounts', 'worklog_report', 'payroll_report', 'attendance_report', 'auto_payments'])) echo 'pc-trigger active'; ?>">
      <a href="#" class="pc-link sidenav-toggle">
        <span class="pc-micon"><i data-feather="pie-chart" style="color:#6366f1;"></i></span>
        <span class="pc-mtext">Report & Accounting</span>
        <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
      </a>
      <ul class="pc-submenu">
        <?php if ($is_company || $has_access('profit_loss1')) { ?>
        <li class="pc-item <?php if (isset($path_url) && $path_url === 'profit_loss') echo 'active'; ?>">
          <a class="pc-link" href="<?= site_url('erp/profit-loss'); ?>">
            <span class="pc-micon"><i data-feather="trending-up" style="color:#10b981;"></i></span>
            <span class="pc-mtext">Profit & Loss (Laba / Rugi)</span>
          </a>
        </li>
        <?php } ?>
        <?php if ($is_company || $has_access('balance_sheet1')) { ?>
        <li class="pc-item <?php if (isset($path_url) && $path_url === 'balance_sheet') echo 'active'; ?>">
          <a class="pc-link" href="<?= site_url('erp/balance-sheet'); ?>">
            <span class="pc-micon"><i data-feather="briefcase" style="color:#6366f1;"></i></span>
            <span class="pc-mtext">Balance Sheet (Neraca)</span>
          </a>
        </li>
        <?php } ?>
        <?php if ($is_company || $has_access('cash_flow1')) { ?>
        <li class="pc-item <?php if (isset($path_url) && $path_url === 'cash_flow') echo 'active'; ?>">
          <a class="pc-link" href="<?= site_url('erp/cash-flow'); ?>">
            <span class="pc-micon"><i data-feather="dollar-sign" style="color:#10b981;"></i></span>
            <span class="pc-mtext">Cash Flow (Arus Kas)</span>
          </a>
        </li>
        <?php } ?>
        <?php if ($is_company || $has_access('accounts1') || $has_access('deposit1') || $has_access('expense1')) { ?>
          <li class="pc-item <?php if (isset($path_url) && in_array($path_url, ['accounts', 'deposit', 'expense'])) echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/accounts-list'); ?>">
              <span class="pc-micon"><i data-feather="credit-card" style="color:#66BB6A;"></i></span>
              <span class="pc-mtext"><?= lang('Dashboard.xin_hr_finance'); ?></span>
            </a>
          </li>
        <?php } ?>
        <?php if ($is_company || $has_access('autopay1') || $has_access('autopay1_cat') || $has_access('accounts1')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'auto_payments') echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/auto-payments'); ?>">
              <span class="pc-micon"><i data-feather="repeat" style="color:#10b981;"></i></span>
              <span class="pc-mtext">Pembayaran Otomatis</span>
            </a>
          </li>
        <?php } ?>
      </ul>
    </li>
  <?php } ?>

  <!-- 15. Budget & Expenses -->
  <?php if ($is_company || $has_access('bgt_dash') || $has_access('bgt1') || $has_access('exp1') || $has_access('exp_app')) { ?>
    <li class="pc-item pc-hasmenu <?php if (in_array($arr_mod['path_url'] ?? '', ['budget_dashboard','budgets','expenses','expense_approvals'])) echo 'pc-trigger'; ?>">
      <a href="#" class="pc-link sidenav-toggle">
        <span class="pc-micon"><i data-feather="dollar-sign" style="color:#6366f1;"></i></span>
        <span class="pc-mtext"><?= lang('Dashboard.left_budget_expenses'); ?></span>
        <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
      </a>
      <ul class="pc-submenu">
        <?php if ($is_company || $has_access('bgt_dash')) { ?>
          <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'budget_dashboard') echo 'active'; ?>"><a class="pc-link" href="<?= site_url('erp/budget-dashboard'); ?>">
            <span class="pc-micon"><i data-feather="grid" style="color:#6366f1"></i></span>
            <span class="pc-mtext"><?= lang('Dashboard.left_budget_dashboard'); ?></span></a>
          </li>
        <?php } ?>
        <?php if ($is_company || $has_access('bgt1')) { ?>
          <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'budgets') echo 'active'; ?>"><a class="pc-link" href="<?= site_url('erp/budgets'); ?>">
            <span class="pc-micon"><i data-feather="briefcase" style="color:#6366f1"></i></span>
            <span class="pc-mtext"><?= lang('Dashboard.left_budgets'); ?></span></a>
          </li>
        <?php } ?>
        <?php if ($is_company || $has_access('exp1')) { ?>
          <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'expenses') echo 'active'; ?>"><a class="pc-link" href="<?= site_url('erp/expenses'); ?>">
            <span class="pc-micon"><i data-feather="credit-card" style="color:#6366f1"></i></span>
            <span class="pc-mtext"><?= lang('Dashboard.left_expenses_menu'); ?></span></a>
          </li>
        <?php } ?>
        <?php if ($is_company || $has_access('exp_app')) { ?>
          <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'expense_approvals') echo 'active'; ?>"><a class="pc-link" href="<?= site_url('erp/expense-approvals'); ?>">
            <span class="pc-micon"><i data-feather="check-circle" style="color:#6366f1"></i></span>
            <span class="pc-mtext"><?= lang('Dashboard.left_expense_approvals'); ?></span></a>
          </li>
        <?php } ?>
      </ul>
    </li>
  <?php } ?>

  <!-- 17. Hutang & Piutang Perusahaan -->
  <?php if ($is_company || $has_access('hutang1') || $has_access('hr_hutang') || $has_access('piutang1')) { ?>
    <li class="pc-item pc-hasmenu <?php if (isset($path_url) && in_array($path_url, ['hutang', 'piutang'])) echo 'pc-trigger active'; ?>">
      <a href="#" class="pc-link sidenav-toggle">
        <span class="pc-micon"><i data-feather="credit-card" style="color:#EF5350;"></i></span>
        <span class="pc-mtext" style="white-space: nowrap;"><?= lang('Dashboard.left_hutang'); ?></span>
        <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
      </a>
      <ul class="pc-submenu" <?php if (isset($path_url) && in_array($path_url, ['hutang', 'piutang'])) echo 'style="display: block;"'; ?>>
        <?php if ($is_company || $has_access('hutang1') || $has_access('hr_hutang')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'hutang') echo 'active'; ?>">
            <a href="<?= site_url('erp/hutang'); ?>" class="pc-link">
              <span class="pc-micon"><i data-feather="credit-card" style="color:#EF5350;"></i></span>
              <span class="pc-mtext" style="white-space: nowrap;">Hutang</span>
            </a>
          </li>
        <?php } ?>
        <?php if ($is_company || $has_access('piutang1')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'piutang') echo 'active'; ?>">
            <a href="<?= site_url('erp/piutang'); ?>" class="pc-link">
              <span class="pc-micon"><i data-feather="credit-card" style="color:#26A69A;"></i></span>
              <span class="pc-mtext" style="white-space: nowrap;">Piutang</span>
            </a>
          </li>
        <?php } ?>
      </ul>
    </li>
  <?php } ?>

  <!-- 18. Koperasi -->
  <?php if ($is_company || $has_access('koperasi1')): ?>
    <li class="pc-item">
      <a href="<?= site_url('erp/koperasi'); ?>" class="pc-link">
        <span class="pc-micon"><i data-feather="briefcase" style="color:#4CAF50;"></i></span>
        <span class="pc-mtext"><?= lang('Dashboard.left_koperasi'); ?></span>
      </a>
    </li>
  <?php endif; ?>

  <!-- Bagi Hasil Investor -->
  <?php if ($is_company || $has_access('bagihasil1')) { ?>
    <li class="pc-item <?php if (isset($path_url) && $path_url === 'bagi_hasil') echo 'active'; ?>">
      <a href="<?= site_url('erp/bagi-hasil'); ?>" class="pc-link">
        <span class="pc-micon"><i data-feather="trending-up" style="color:#4f46e5;"></i></span>
        <span class="pc-mtext"><?= lang('Dashboard.left_bagi_hasil_investor'); ?></span>
      </a>
    </li>
  <?php } ?>

  <!-- Laptop Rental Invoice (digabung jadi 1 menu, isinya 2 tab Paid/Unpaid) -->
  <?php if ($is_company || $has_access('rental_invoice_paid') || $has_access('rental_invoice_unpaid')): ?>
    <li class="pc-item <?php if (isset($path_url) && $path_url === 'invoice_orders') echo 'active'; ?>">
      <a class="pc-link" href="<?= site_url('erp/invoice-orders'); ?>">
        <span class="pc-micon"><i data-feather="file-text" style="color:#78909C"></i></span>
        <span class="pc-mtext"><?= lang('Dashboard.left_invoice_menu'); ?></span>
      </a>
    </li>
  <?php endif; ?>

  <!-- 19. Personal Invoice (Dropdown) -->
  <?php if ($is_company || $has_access('invoice2')) { ?>
    <li class="pc-item pc-hasmenu <?php if (isset($path_url) && in_array($path_url, ['invoices', 'create_invoice', 'invoice_project_payments', 'invoice_client_payments'])) echo 'pc-trigger active'; ?>">
      <a href="#" class="pc-link sidenav-toggle">
        <span class="pc-micon"><i data-feather="file-text" style="color:#FF7043"></i></span>
        <span class="pc-mtext">Personal Invoice</span>
        <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
      </a>
      <ul class="pc-submenu">
        <li class="pc-item <?php if (isset($path_url) && $path_url === 'invoices') echo 'active'; ?>">
          <!-- URL diubah ke rute manual -->
          <a class="pc-link" href="<?= site_url('erp/manual-invoices-list'); ?>">
            <span class="pc-micon"><i data-feather="list" style="color:#FF7043"></i></span>
            <span class="pc-mtext">Daftar Invoice</span>
          </a>
        </li>
        <li class="pc-item <?php if (isset($path_url) && $path_url === 'create_invoice') echo 'active'; ?>">
          <!-- URL diubah ke rute manual -->
          <a class="pc-link" href="<?= site_url('erp/create-manual-invoice'); ?>">
            <span class="pc-micon"><i data-feather="file-plus" style="color:#10B981"></i></span>
            <span class="pc-mtext">Buat Manual Invoice</span>
          </a>
        </li>
        <?php if ($is_company || $has_access('invoice_payments')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'invoice_project_payments') echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/invoice-payments-list'); ?>">
              <span class="pc-micon"><i data-feather="credit-card" style="color:#3B82F6"></i></span>
              <span class="pc-mtext"><?= lang('Dashboard.xin_acc_invoice_payments'); ?></span>
            </a>
          </li>
        <?php } ?>
      </ul>
    </li>
  <?php } ?>
  <!-- 20. Estimates -->
  <?php if ($is_company || $has_access('estimate2')) { ?>
    <li class="pc-item"><a href="<?= site_url('erp/estimates-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="clipboard" style="color:#AB47BC"></i></span><span class="pc-mtext">
          <?= lang('Dashboard.xin_estimates'); ?>
        </span></a></li>
  <?php } ?>

  <!-- 21. Leads -->
  <?php if ($is_company || $has_access('leads1')) { ?>
    <li class="pc-item"><a href="<?= site_url('erp/leads-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="target" style="color:#EF5350"></i></span><span class="pc-mtext">
          <?= lang('Login.xin_employee_password'); ?>
        </span></a></li>
  <?php } ?>

  <!-- CRM & Penawaran -->
  <?php if ($is_company || $has_access('crm_leads1') || $has_access('crm_chat_templates1') || $has_access('crm_email_templates1') || $has_access('crm_ai_analysis1') || $has_access('crm_customers1') || $has_access('competitor1') || $has_access('offers1') || $has_access('invoice2')) { ?>
    <li class="pc-item pc-hasmenu <?php if (isset($path_url) && in_array($path_url, ['crm_dashboard', 'crm_leads', 'chat_templates', 'email_templates', 'crm_ai_analysis', 'crm_customers', 'crm_competitor_map', 'crm_competitor_list', 'offers'])) echo 'pc-trigger active'; ?>">
      <a href="#" class="pc-link sidenav-toggle">
        <span class="pc-micon"><i data-feather="users" style="color:#4CAF50;"></i></span>
        <span class="pc-mtext"><?= lang('Dashboard.left_crm_offers'); ?></span>
        <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
      </a>
      <ul class="pc-submenu">
        <li class="pc-item <?php if (isset($path_url) && $path_url === 'crm_dashboard') echo 'active'; ?>">
          <a class="pc-link" href="<?= site_url('erp/crm-dashboard'); ?>">
            <span class="pc-micon"><i data-feather="bar-chart-2" style="color:#2563eb"></i></span>
            <span class="pc-mtext">Dashboard CRM Sales</span>
          </a>
        </li>
        <?php if ($is_company || $has_access('crm_leads1')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'crm_leads') echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/crm-leads'); ?>">
              <span class="pc-micon"><i data-feather="user-plus" style="color:#4CAF50"></i></span>
              <span class="pc-mtext"><?= lang('Dashboard.left_crm_lead'); ?></span>
            </a>
          </li>
        <?php } ?>
        <?php if ($is_company || $has_access('crm_chat_templates1')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'chat_templates') echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/crm-leads/chat-templates'); ?>">
              <span class="pc-micon"><i data-feather="message-square" style="color:#0ea5e9"></i></span>
              <span class="pc-mtext">Template Chat WA</span>
            </a>
          </li>
        <?php } ?>
        <?php if ($is_company || $has_access('crm_email_templates1')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'email_templates') echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/crm-leads/email-templates'); ?>">
              <span class="pc-micon"><i data-feather="mail" style="color:#f59e0b"></i></span>
              <span class="pc-mtext">Template Email</span>
            </a>
          </li>
        <?php } ?>
        <?php if ($is_company || $has_access('crm_ai_analysis1')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'crm_ai_analysis') echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/crm-leads/ai-analysis'); ?>">
              <span class="pc-micon"><i data-feather="cpu" style="color:#a855f7"></i></span>
              <span class="pc-mtext">Analisis AI Lead Loss</span>
            </a>
          </li>
        <?php } ?>
        <?php if ($is_company || $has_access('crm_customers1')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'crm_customers') echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/crm-customers'); ?>">
              <span class="pc-micon"><i data-feather="user-check" style="color:#10B981"></i></span>
              <span class="pc-mtext">CRM Customer</span>
            </a>
          </li>
        <?php } ?>
        <?php if ($is_company || $has_access('crm_leads1') || $has_access('crm_customers1') || $has_access('rent_plan')): ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'referrals') echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/referrals'); ?>">
              <span class="pc-micon"><i data-feather="share-2" style="color:#10B981"></i></span>
              <span class="pc-mtext">Referral</span>
            </a>
          </li>
        <?php endif; ?>
        <?php if ($is_company || $has_access('competitor1')) { ?>
          <li class="pc-item <?php if (isset($path_url) && in_array($path_url, ['crm_competitor_map', 'crm_competitor_list'])) echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/competitor-map'); ?>">
              <span class="pc-micon"><i data-feather="map-pin" style="color:#ef4444"></i></span>
              <span class="pc-mtext">Competitor Map</span>
            </a>
          </li>
        <?php } ?>
        <?php if ($is_company || $has_access('offers1') || $has_access('invoice2')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'offers') echo 'active'; ?>">
            <a class="pc-link" href="<?= site_url('erp/offers'); ?>">
              <span class="pc-micon"><i data-feather="file-text" style="color:#6366f1"></i></span>
              <span class="pc-mtext"><?= lang('Dashboard.left_offers_tracking'); ?></span>
            </a>
          </li>
        <?php } ?>
      </ul>
    </li>
  <?php } ?>

  <!-- 22. Helpdesk Tickets -->
  <?php if ($is_company || $has_access('helpdesk1')) { ?>
    <li class="pc-item"><a href="<?= site_url('erp/support-tickets'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="message-circle" style="color:#26A69A"></i></span><span class="pc-mtext">
          <?= lang('Dashboard.dashboard_helpdesk'); ?>
        </span></a></li>
  <?php } ?>

  <!-- 23. Recruitment -->
  <?php if (isset($setup_modules['recruitment']) && $setup_modules['recruitment'] == 1 && ($is_company || $has_access('ats2') || $has_access('candidate') || $has_access('interview') || $has_access('promotion'))): ?>
    <li class="pc-item"> <a href="<?= site_url('erp/jobs-list'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="user-plus" style="color:#29B6F6"></i></span><span class="pc-mtext">
          <?= lang('Recruitment.xin_recruitment_ats'); ?>
        </span> </a> </li>
  <?php endif; ?>

  <!-- 24. Performance / Talent Management -->
  <?php if (isset($setup_modules['performance']) && $setup_modules['performance'] == 1): ?>
    <?php if ($is_company || $has_access('indicator1') || $has_access('appraisal1') || $has_access('competency1') || $has_access('tracking1') || $has_access('track_type1') || $has_access('track_calendar')) { ?>
      <li class="<?php if (!empty($arr_mod['talent_open'])) echo $arr_mod['talent_open']; ?> pc-item"> <a href="#" class="pc-link sidenav-toggle"> <span class="pc-micon"><i data-feather="award" style="color:#FFA726"></i></span>
          <span class="pc-mtext"><?= lang('Dashboard.left_talent_management'); ?></span>
          <span class="pc-arrow"><i data-feather="chevron-right"></i></span> </a>
        <ul class="pc-submenu" <?php if (!empty($arr_mod['talent_style_ul'])) echo $arr_mod['talent_style_ul']; ?>>
          <?php /* 
          <?php if ($is_company || $has_access('indicator1')) { ?>
            <li class="pc-item <?php if (!empty($arr_mod['indicator_active'])) echo $arr_mod['indicator_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/performance-indicator-list'); ?>"><span class="pc-micon"><i data-feather="bar-chart-2" style="color:#42A5F5"></i></span><span class="pc-mtext">
                  <?= lang('Dashboard.left_performance_indicator'); ?></span></a> </li>
          <?php } ?>
          <?php if ($is_company || $has_access('appraisal1')) { ?>
            <li class="pc-item <?php if (!empty($arr_mod['appraisal_active'])) echo $arr_mod['appraisal_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/performance-appraisal-list'); ?>"><span class="pc-micon"><i data-feather="star" style="color:#FFCA28"></i></span><span class="pc-mtext">
                  <?= lang('Dashboard.left_performance_appraisal'); ?></span></a> </li>
          <?php } ?>
          <?php if ($is_company || $has_access('competency1')) { ?>
            <li class="pc-item <?php if (!empty($arr_mod['competencies_active'])) echo $arr_mod['competencies_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/competencies'); ?>"><span class="pc-micon"><i data-feather="zap" style="color:#EF5350"></i></span><span class="pc-mtext">
                  <?= lang('Performance.xin_competencies'); ?></span></a> </li>
          <?php } ?>
          */ ?>
          <?php if ($is_company) { ?>
            <li class="pc-item"> <a class="pc-link" href="<?= site_url('erp/performance-weight'); ?>"><span class="pc-micon"><i data-feather="percent" style="color:#26A69A"></i></span><span class="pc-mtext">
                  Performance Weight</span></a> </li>
          <?php } ?>
          <?php if ($is_company || $has_access('tracking1')) { ?>
            <li class="pc-item"> <a class="pc-link" href="<?= site_url('erp/my-kpi'); ?>"><span class="pc-micon"><i data-feather="target" style="color:#AB47BC"></i></span><span class="pc-mtext">
                  My KPI</span></a> </li>
            <li class="pc-item"> <a class="pc-link" href="<?= site_url('erp/team-kpi'); ?>"><span class="pc-micon"><i data-feather="users" style="color:#5C6BC0"></i></span><span class="pc-mtext">
                  Team KPI</span></a> </li>
          <?php } ?>
            <li class="pc-item"> <a class="pc-link" href="<?= site_url('erp/pms-dashboard'); ?>"><span class="pc-micon"><i data-feather="pie-chart" style="color:#FFA726"></i></span><span class="pc-mtext">
                  PMS Dashboard</span></a> </li>
          <?php if ($is_company || $has_access('tracking1')) { ?>
            <li class="pc-item <?php if (!empty($arr_mod['kpi_templates_active'])) echo $arr_mod['kpi_templates_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/master-kpi-templates'); ?>"><span class="pc-micon"><i data-feather="list" style="color:#26A69A"></i></span><span class="pc-mtext">
                  Master KPI Templates</span></a> </li>
          <?php } ?>
          <?php if ($is_company || $has_access('tracking1')) { ?>
            <li class="pc-item <?php if (!empty($arr_mod['goal_track_active'])) echo $arr_mod['goal_track_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/track-goals'); ?>"><span class="pc-micon"><i data-feather="target" style="color:#AB47BC"></i></span><span class="pc-mtext">
                  KPI Management</span></a> </li>
          <?php } ?>

          <?php if ($is_company || $has_access('track_calendar')) { ?>
            <li class="pc-item <?php if (!empty($arr_mod['goals_calendar_active'])) echo $arr_mod['goals_calendar_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/goals-calendar'); ?>"><span class="pc-micon"><i data-feather="calendar" style="color:#26C6DA"></i></span><span class="pc-mtext">
                  <?= lang('Performance.xin_goals_calendar'); ?></span></a> </li>
          <?php } ?>
        </ul>
      </li>
    <?php } ?>
  <?php endif; ?>

  <!-- 25. Training -->
  <?php if (isset($setup_modules['training']) && $setup_modules['training'] == 1 && ($is_company || $has_access('training1') || $has_access('trainer1') || $has_access('training_skill1') || $has_access('training_calendar'))): ?>
    <li class="pc-item"> <a href="<?= site_url('erp/training-sessions'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="book-open" style="color:#8D6E63"></i></span><span class="pc-mtext">
          <?= lang('Dashboard.left_training'); ?>
        </span> </a> </li>
  <?php endif; ?>

  <!-- 26. Disciplinary -->
  <?php if ($is_company || $has_access('disciplinary1')) { ?>
    <li class="pc-item"> <a href="<?= site_url('erp/disciplinary-cases'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="shield" style="color:#EF5350"></i></span><span class="pc-mtext">
          <?= lang('Dashboard.left_warnings'); ?>
        </span> </a> </li>
  <?php } ?>

  <!-- Software Download -->
  <?php if ($is_company || $has_access('software1')) { ?>
  <li class="pc-item <?php if (!empty($arr_mod['software_active'])) echo 'active'; ?>">
    <a href="<?= site_url('erp/software'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="download" style="color:#6366f1"></i></span>
      <span class="pc-mtext">Software</span>
    </a>
  </li>
  <?php } ?>

  <!-- 27. Notes -->
  <?php if ($is_company || $has_access('notes')) { ?>
    <li class="pc-item"><a href="<?= site_url('erp/notes'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="book" style="color:#8D6E63"></i></span><span class="pc-mtext">
          <?= lang('Notes'); ?>
        </span></a></li>
  <?php } ?>

  <!-- Reminder (Sync MyISN) -->
  <?php if ($is_company || $is_staff) { ?>
    <li class="pc-item <?= ((isset($path_url) && $path_url === 'reminders') || ($arr_mod['path_url'] ?? '') === 'reminders') ? 'active' : '' ?>">
      <a href="<?= site_url('erp/reminders'); ?>" class="pc-link">
        <span class="pc-micon"><i data-feather="clock" style="color:#7E57C2"></i></span>
        <span class="pc-mtext">Pengingat (Reminder)</span>
      </a>
    </li>
  <?php } ?>

  <!-- 28. Mind Map -->
  <?php if ($is_company || $has_access('mindmap')) { ?>
    <li class="pc-item"><a href="<?= site_url('erp/mindmap'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="share-2" style="color:#FFA726"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_mindmap'); ?></span></a></li>
  <?php } ?>

  <!-- 29. AI Bots -->
  <?php if ($is_company || $has_access('ai_bots') || $has_access('ai_assistant') || $has_access('whatsapp_bot') || $has_access('broadcast_wa')) { ?>
    <li class="pc-item pc-hasmenu <?php if (isset($path_url) && in_array($path_url, ['ai_chat', 'ai_chat_isn', 'agent_approval', 'bot_wa', 'broadcast'])) echo 'pc-trigger active'; ?>"> <a href="#" class="pc-link sidenav-toggle"><span class="pc-micon"><i data-feather="zap" style="color:#FFCA28"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_ai_bots'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
      <ul class="pc-submenu">
        <?php if ($is_company || $has_access('ai_assistant') || $has_access('ai_bots')) { ?>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'ai_chat') echo 'active'; ?>"> <a class="pc-link" href="<?= site_url('erp/ai'); ?>"><span class="pc-micon"><i data-feather="cpu" style="color:#6366f1"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_ai_assistant'); ?></span></a></li>
          <li class="pc-item <?php if (isset($path_url) && $path_url === 'ai_chat_isn') echo 'active'; ?>"> <a class="pc-link" href="<?= site_url('erp/ai-chat-isn'); ?>"><span class="pc-micon"><i data-feather="message-circle" style="color:#8b5cf6"></i></span><span class="pc-mtext">Chat AI ISN</span></a></li>
        <?php } ?>
        <?php if ($is_company || $has_access('ai_bots')) { ?>
          <li class="pc-item"> <a class="pc-link" href="<?= site_url('erp/agent-approval/worklog'); ?>"><span class="pc-micon"><i data-feather="trending-up" style="color:#06b6d4"></i></span><span class="pc-mtext">Kinerja Agen AI</span></a></li>
        <?php } ?>
        <?php if ($is_company || $has_access('whatsapp_bot') || $has_access('ai_bots')) { ?>
          <li class="pc-item"> <a class="pc-link" href="<?= site_url('erp/bot-wa'); ?>"><span class="pc-micon"><i data-feather="message-square" style="color:#42A5F5"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_whatsapp_bot'); ?></span></a></li>
        <?php } ?>
        <?php if ($is_company || $has_access('broadcast_wa')) { ?>
          <li class="pc-item"> <a class="pc-link" href="<?= site_url('broadcast'); ?>"><span class="pc-micon"><i data-feather="send" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Dashboard.left_broadcast_wa'); ?></span></a></li>
        <?php } ?>
      </ul>
    </li>
  <?php } ?>

  <!-- 32. Subscription (admin-tool, paling bawah) -->
  <?php if ($is_company || $has_access('subscription1')) { ?>
    <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'subscriptions') echo 'active'; ?>">
      <a href="<?= site_url('erp/subscriptions'); ?>" class="pc-link">
        <span class="pc-micon"><i data-feather="calendar" style="color:#10b981;"></i></span>
        <span class="pc-mtext"><?= lang('Membership.xin_subscription'); ?></span>
      </a>
    </li>
  <?php } ?>

  <!-- 33. Bugs (admin-tool, paling bawah) -->
  <?php if ($is_company || $has_access('bug1')) { ?>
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
  <?php } ?>

  <!-- 34. Telemetri & Log Sistem -->
  <?php if ($is_company || $has_access('web_tracking1') || $has_access('mobile_app1') || $has_access('mobile_app4') || $has_access('bug5')) { ?>
    <li class="pc-item pc-hasmenu <?php if (in_array(($arr_mod['path_url'] ?? ''), ['app_versions', 'app_tracking', 'web_tracking', 'system_logs'])) echo 'pc-trigger active'; ?>">
      <a href="#" class="pc-link sidenav-toggle">
        <span class="pc-micon"><i data-feather="activity" style="color:#6366f1"></i></span>
        <span class="pc-mtext"><?= lang('Dashboard.left_telemetry_logs'); ?></span>
        <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
      </a>
      <ul class="pc-submenu">
        <!-- Web Tracking -->
        <?php if ($is_company || $has_access('web_tracking1')) { ?>
        <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'web_tracking') echo 'active'; ?>">
          <a class="pc-link" href="<?= site_url('erp/web-tracking'); ?>">
            <span class="pc-micon"><i data-feather="monitor" style="font-size:12px; margin-right:5px;"></i></span>
            <span class="pc-mtext"><?= lang('Dashboard.left_web_tracking'); ?></span>
          </a>
        </li>
        <?php } ?>
        
        <!-- Mobile App Tracking -->
        <?php if ($is_company || $has_access('mobile_app4')) { ?>
        <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'app_tracking') echo 'active'; ?>">
          <a class="pc-link" href="<?= site_url('erp/app-tracking'); ?>">
            <span class="pc-micon"><i data-feather="smartphone" style="font-size:12px; margin-right:5px;"></i></span>
            <span class="pc-mtext"><?= lang('Dashboard.left_mobile_tracking'); ?></span>
          </a>
        </li>
        <?php } ?>
        
        <!-- Mobile App Versions -->
        <?php if ($is_company || $has_access('mobile_app1')) { ?>
        <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'app_versions') echo 'active'; ?>">
          <a class="pc-link" href="<?= site_url('erp/app-version'); ?>">
            <span class="pc-micon"><i data-feather="list" style="font-size:12px; margin-right:5px;"></i></span>
            <span class="pc-mtext"><?= lang('Dashboard.left_mobile_versions'); ?></span>
          </a>
        </li>
        <?php } ?>
        
        <!-- System Logs -->
        <?php if ($is_company || $has_access('bug5')) { ?>
        <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'system_logs') echo 'active'; ?>">
          <a class="pc-link" href="<?= site_url('erp/bugs/logs'); ?>">
            <span class="pc-micon"><i data-feather="file-text" style="font-size:12px; margin-right:5px;"></i></span>
            <span class="pc-mtext"><?= lang('Dashboard.left_system_logs'); ?></span>
          </a>
        </li>
        <?php } ?>
      </ul>
    </li>
  <?php } ?>


</ul>


<script>
  $(document).ready(function() {
    // Restore sidebar scroll position
    let scrollPos = localStorage.getItem('sidebar_scroll_position');
    let container = document.querySelector('.navbar-content');
    if (scrollPos && container) {
      container.scrollTop = parseInt(scrollPos, 10);
      // Tunggu sebentar jika template melakukan inisialisasi PerfectScrollbar
      setTimeout(function() {
        container.scrollTop = parseInt(scrollPos, 10);
      }, 100);
    }

    // Simpan posisi scroll saat link menu di-klik
    $(document).on('click', '.pc-sidebar .pc-link', function() {
      if (container) {
        localStorage.setItem('sidebar_scroll_position', container.scrollTop);
      }
    });

    // Perbaiki height sidebar (PerfectScrollbar) setelah submenu di-toggle (expand/collapse)
    $(document).on('click', '.pc-sidebar .sidenav-toggle', function() {
      setTimeout(function() {
        window.dispatchEvent(new Event('resize'));
      }, 350);
    });

    // Simpan juga secara berkala (debounced) saat user melakukan scroll manual
    if (container) {
      let _sbScrollTimer = null;
      container.addEventListener('scroll', function() {
        clearTimeout(_sbScrollTimer);
        _sbScrollTimer = setTimeout(function() {
          localStorage.setItem('sidebar_scroll_position', container.scrollTop);
        }, 150);
      }, { passive: true });
    }
  });
</script>
