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
  <li class="pc-item pc-caption">
    <label><?= lang('Main.xin_your_apps'); ?></label>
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
    <label><?= lang('Dashboard.xin_all_order_history'); ?></label>
  </li>
  <li class="pc-item">
    <a href="<?= site_url('erp/orders-history'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="database" style="color:#26A69A"></i></span>
      <span class="pc-mtext"><?= lang('Dashboard.xin_all_order_history'); ?></span>
    </a>
  </li>
  <li class="pc-item pc-caption">
    <label>Rent Plan</label>
  </li>
  <li class="pc-item">
    <a href="<?= site_url('erp/rentals-list'); ?>" class="pc-link">
      <span class="pc-micon"><i data-feather="monitor" style="color:#FF7043"></i></span>
      <span class="pc-mtext">Rent Plan</span>
    </a>
  </li>
  <?php endif; ?>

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
