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
use App\Models\UsersModel;

$UsersModel   = new UsersModel();
$SystemModel  = new SystemModel();
$session      = \Config\Services::session();
$router       = service('router');
$usession     = $session->get('sup_username');
$user_info    = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$xin_system   = $SystemModel->where('setting_id', 1)->first();
$xin_com_system = erp_company_settings();
$setup_modules  = unserialize($xin_com_system['setup_modules']);
$resources    = staff_role_resource();

// Customer tidak bisa pakai staff_role_resource() — baca dari RolesModel
if ($user_info && $user_info['user_type'] === 'customer' && !empty($user_info['user_role_id'])) {
    $RolesModel   = new \App\Models\RolesModel();
    $customerRole = $RolesModel->where('role_id', $user_info['user_role_id'])->first();
    $resources    = !empty($customerRole['role_resources']) ? explode(',', $customerRole['role_resources']) : [];
}

// Customer tidak bisa pakai staff_role_resource() — baca dari RolesModel
if ($user_info && $user_info['user_type'] === 'customer' && !empty($user_info['user_role_id'])) {
    $RolesModel   = new \App\Models\RolesModel();
    $customerRole = $RolesModel->where('role_id', $user_info['user_role_id'])->first();
    $resources    = !empty($customerRole['role_resources']) ? explode(',', $customerRole['role_resources']) : [];
}
$arr_mod      = select_module_class($router->controllerName(), $router->methodName());

// Cek apakah user punya role custom (bukan role standar customer)
$hasCustomRole = !empty($resources) && count($resources) > 0;
?>

<ul class="pc-navbar">
  <li class="pc-item pc-caption" id="sidebar-top-caption">
    <label class="sidebar-top-label">
      <span class="sidebar-top-title"><?= lang('Main.xin_your_apps'); ?></span>
      <button id="sidebar-toggle-btn" title="Sembunyikan Sidebar">
        <svg id="sidebar-toggle-icon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="15 18 9 12 15 6"></polyline>
        </svg>
      </button>
    </label>
  </li>

  <!-- Home -->
  <li class="pc-item">
    <a href="<?= site_url('erp/desk'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="home" style="color:#5C6BC0"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.dashboard_title'); ?></span>
    </a>
  </li>

  <!-- Account Settings - always visible -->
  <li class="pc-item">
    <a href="<?= site_url('erp/my-profile'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="user" style="color:#26A69A"></i></span>
      <span class="pc-mtext"><?= lang('Main.xin_account_settings'); ?></span>
    </a>
  </li>

  <!-- LAPTOP RENTAL - tampil jika punya rent_plan atau rental_client -->
  <?php if (in_array('rent_plan', $resources) || in_array('rental_client', $resources)): ?>
  <li class="pc-item pc-caption">
    <label>Rent Plan</label>
  </li>
  <li class="pc-item">
    <a href="<?= site_url('erp/rentals-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="monitor" style="color:#FF7043"></i></span>
      <span class="pc-mtext">Rent Plan</span>
    </a>
  </li>
  <li class="pc-item">
    <a href="<?= site_url('erp/my-questionnaires'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="star" style="color:#FFB800"></i></span>
      <span class="pc-mtext">Kuesioner</span>
    </a>
  </li>
  <?php endif; ?>

  <!-- Program Referral & Fee Komisi -->
  <li class="pc-item pc-caption">
    <label>Program Kemitraan</label>
  </li>
  <li class="pc-item <?php if (isset($path_url) && in_array($path_url, ['my_referrals', 'referrals'])) echo 'active'; ?>">
    <a href="<?= site_url('erp/my-referrals'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="share-2" style="color:#10B981"></i></span>
      <span class="pc-mtext">Referral & Fee Komisi</span>
    </a>
  </li>

  <?php if (in_array('my_invoices', $resources)): ?>
  <li class="pc-item pc-caption">
    <label><?= 'Invoice Payments'; ?></label>
  </li>
  <li class="pc-item">
    <a href="<?= site_url('erp/my-invoices-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="calendar" style="color:#42A5F5"></i></span>
      <span class="pc-mtext"><?= 'Invoice Payments'; ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if ($hasCustomRole || $user_info['user_type'] == 'client'): ?>
  <!-- ============================================================ -->
  <!-- MENU BERDASARKAN ROLE RESOURCES -->
  <!-- ============================================================ -->

  <?php if (in_array('hr_helpdesk', $resources) || in_array('helpdesk1', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/support-tickets'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="message-circle" style="color:#26A69A"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.dashboard_helpdesk'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('projects_calendar', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/projects-calendar'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="calendar" style="color:#26C6DA"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.xin_acc_calendar'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('projects_sboard', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/projects-scrum-board'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="trello" style="color:#AB47BC"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.xin_projects_scrm_board'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('hr_clients', $resources) || in_array('client1', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/clients-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="users" style="color:#FF7043"></i></span>
      <span class="pc-mtext"><?= lang('Projects.xin_manage_clients'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('hr_staff', $resources) || in_array('staff2', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/staff-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="user-check" style="color:#5C6BC0"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.dashboard_employees'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('attendance', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/attendance-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="activity" style="color:#26C6DA"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.left_attendance'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('hr_payroll', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/payslip-history'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="dollar-sign" style="color:#42A5F5"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.left_payroll'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('hr_finance', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/accounts-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="trending-up" style="color:#66BB6A"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.xin_hr_finance'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('hr_invoices', $resources) || in_array('invoice2', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/invoices-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="file-text" style="color:#78909C"></i></span>
      <span class="pc-mtext"><?= 'Invoice Payments'; ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('hr_leads', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/leads-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="target" style="color:#AB47BC"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.xin_leads'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('hr_assets', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/assets-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="package" style="color:#78909C"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.xin_assets'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('hr_awards', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/awards-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="award" style="color:#FFA726"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.left_awards'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('system_calendar', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/system-calendar'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="calendar" style="color:#26C6DA"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.xin_system_calendar'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('hr_events', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/events-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="star" style="color:#FFCA28"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.xin_hr_events'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('hr_conference', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/meetings-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="video" style="color:#5C6BC0"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.xin_hr_meetings'); ?></span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('notes', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/notes'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="book" style="color:#F06292"></i></span>
      <span class="pc-mtext">Notes</span>
    </a>
  </li>
  <?php endif; ?>

  <?php if (in_array('chat', $resources)): ?>
  <li class="pc-item">
    <a href="<?= site_url('erp/chat'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="message-square" style="color:#26A69A"></i></span>
      <span class="pc-mtext"><?= lang('Chat'); ?></span>
    </a>
  </li>
  <?php endif; ?>


  <?php if (in_array('ai_bots', $resources) || in_array('ai_assistant', $resources) || in_array('whatsapp_bot', $resources)): ?>
  <li class="pc-item pc-hasmenu">
    <a href="#" class="pc-link sidenav-toggle">
      <span class="pc-micon"><i data-feather="zap" style="color:#AB47BC"></i></span>
      <span class="pc-mtext">AI Bots</span>
      <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
    </a>
    <ul class="pc-submenu">
      <?php if (in_array('ai_assistant', $resources) || in_array('ai_bots', $resources)): ?>
      <li class="pc-item">
        <a class="pc-link" href="<?= site_url('erp/ai'); ?>">
          <span class="pc-micon"><i data-feather="cpu" style="color:#7E57C2"></i></span>
          <span class="pc-mtext">AI Assistant</span>
        </a>
      </li>
      <?php endif; ?>
      <?php if (in_array('whatsapp_bot', $resources) || in_array('ai_bots', $resources)): ?>
      <li class="pc-item">
        <a class="pc-link" href="<?= site_url('erp/bot-wa'); ?>">
          <span class="pc-micon"><i data-feather="message-square" style="color:#26A69A"></i></span>
          <span class="pc-mtext">WhatsApp Bot</span>
        </a>
      </li>
      <?php endif; ?>
    </ul>
  </li>
  <?php endif; ?>

  <?php else: ?>
  <!-- ============================================================ -->
  <!-- DEFAULT MENU UNTUK CUSTOMER TANPA CUSTOM ROLE -->
  <!-- ============================================================ -->
  <li class="pc-item pc-caption">
    <label>Program Kemitraan</label>
  </li>
  <li class="pc-item <?php if (isset($path_url) && in_array($path_url, ['my_referrals', 'referrals'])) echo 'active'; ?>">
    <a href="<?= site_url('erp/my-referrals'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="share-2" style="color:#10B981"></i></span>
      <span class="pc-mtext">Referral & Fee Komisi</span>
    </a>
  </li>
  <li class="pc-item pc-caption">
    <label><?= 'Invoice Payments'; ?></label>
    <span><?= lang('Invoices.xin_invoice_billing_summary'); ?></span>
  </li>
  <li class="pc-item <?php if (!empty($arr_mod['invoice_details_active'])) echo $arr_mod['invoice_details_active']; ?>">
    <a href="<?= site_url('erp/my-invoices-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="calendar" style="color:#42A5F5"></i></span>
      <span class="pc-mtext"><?= 'Invoice Payments'; ?></span>
    </a>
  </li>
  <?php endif; ?>

  <li class="pc-item pc-caption">
    <label><?= lang('Main.xin_system_logout'); ?></label>
  </li>
  <li class="pc-item">
    <a href="<?= site_url('erp/system-logout'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="power" style="color:#EF5350"></i></span>
      <span class="pc-mtext"><?= lang('Main.xin_logout'); ?></span>
    </a>
  </li>
</ul>
