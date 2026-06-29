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
    $xin_com_system = erp_company_settings();
    $setup_modules = unserialize($xin_com_system['setup_modules'] ?? '');
    if (!is_array($setup_modules)) $setup_modules = [];
    if (($user_info['user_type'] ?? '') === 'superadmin' || ($user_info['user_type'] ?? '') === 'company') {
        $setup_modules['inventory'] = 1;
    }
    ?>
    <ul class="pc-navbar">
      <li class="pc-item pc-caption">
        <label style="display:flex;align-items:center;justify-content:space-between;width:100%;">
          <span><?= lang('Main.xin_your_apps'); ?></span>
          <button id="sidebar-toggle-btn" style="width:22px;height:22px;border-radius:4px;background:#e8eaf6;border:1.5px solid #9fa8da;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#3949ab;padding:0;flex-shrink:0;" onmouseover="this.style.background='#c5cae9'" onmouseout="this.style.background='#e8eaf6'" title="Sembunyikan Sidebar"><svg id="sidebar-toggle-icon" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="15 18 9 12 15 6"></polyline>
            </svg></button>
        </label>
      </li>
      <!-- Dashboard|Home -->
      <li class="pc-item"><a href="<?= site_url('erp/desk'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="home" style="color:#5C6BC0"></i></span><span class="pc-mtext">
            <?= lang('Dashboard.dashboard_title'); ?>
          </span></a></li>
      <?php if (in_array('attendance', staff_role_resource()) || in_array('timesheet', staff_role_resource()) || in_array('upattendance1', staff_role_resource()) || in_array('monthly_time', staff_role_resource()) || in_array('overtime_req1', staff_role_resource())) { ?>
        <!-- Attendance -->
        <li class="pc-item"><a href="<?= site_url('erp/attendance-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="activity" style="color:#26C6DA"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.left_attendance'); ?>
            </span></a></li>
      <?php } ?>
      <!-- Staff DNA Assessment — tampil untuk semua staff -->
      <li class="pc-item"><a href="<?= site_url('erp/StaffDna/assessment'); ?>" class="pc-link"><span class="pc-micon"><i data-feather="activity" style="color:#7c3aed"></i></span><span class="pc-mtext" style="color:#7c3aed;font-weight:600">Staff DNA</span></a></li>
      <?php if (in_array('project1', staff_role_resource())) { ?>
        <!-- Projects -->
        <li class="pc-item"><a href="<?= site_url('erp/projects-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="folder" style="color:#FF7043"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.projects'); ?>
            </span></a></li>
      <?php } ?>
      <?php if (in_array('bug1', staff_role_resource())) { ?>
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
      <?php } ?>
      <!-- Budget & Expenses -->
      <?php if (in_array('bgt_dash', staff_role_resource()) || in_array('bgt1', staff_role_resource()) || in_array('exp1', staff_role_resource()) || in_array('exp_app', staff_role_resource())) { ?>
      <li class="pc-item pc-hasmenu <?php if (in_array($arr_mod['path_url'] ?? '', ['budget_dashboard', 'budgets', 'expenses', 'expense_approvals'])) echo 'pc-trigger'; ?>">
        <a href="#" class="pc-link sidenav-toggle">
          <span class="pc-micon"><i data-feather="dollar-sign" style="color:#6366f1;"></i></span>
          <span class="pc-mtext">Budget & Expenses</span>
          <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
        </a>
        <ul class="pc-submenu">
          <?php if (in_array('bgt_dash', staff_role_resource())) { ?>
          <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'budget_dashboard') echo 'active'; ?>"><a class="pc-link" href="<?= site_url('erp/budget-dashboard'); ?>">
            <span class="pc-micon"><i data-feather="grid"></i></span>
            <span class="pc-mtext">Budget Dashboard</span></a>
          </li>
          <?php } ?>
          <?php if (in_array('bgt1', staff_role_resource())) { ?>
          <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'budgets') echo 'active'; ?>"><a class="pc-link" href="<?= site_url('erp/budgets'); ?>">
            <span class="pc-micon"><i data-feather="briefcase"></i></span>
            <span class="pc-mtext">Budgets</span></a>
          </li>
          <?php } ?>
          <?php if (in_array('exp1', staff_role_resource())) { ?>
          <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'expenses') echo 'active'; ?>"><a class="pc-link" href="<?= site_url('erp/expenses'); ?>">
            <span class="pc-micon"><i data-feather="credit-card"></i></span>
            <span class="pc-mtext">Expenses</span></a>
          </li>
          <?php } ?>
          <?php if (in_array('exp_app', staff_role_resource())) { ?>
          <li class="pc-item <?php if (($arr_mod['path_url'] ?? '') === 'expense_approvals') echo 'active'; ?>"><a class="pc-link" href="<?= site_url('erp/expense-approvals'); ?>">
            <span class="pc-micon"><i data-feather="check-circle"></i></span>
            <span class="pc-mtext">Expense Approvals</span></a>
          </li>
          <?php } ?>
        </ul>
      </li>
      <?php } ?>
      <?php if (in_array('inv_products', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <!-- Products -->
        <li class="pc-item"><a href="<?= site_url('erp/product-list-aja'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="box"></i></span><span class="pc-mtext">
              <?= lang('Inventory.xin_product'); ?>
            </span></a></li>
      <?php } ?>
      <!-- Laptop Rental -->
      <?php if (in_array('rent_plan', staff_role_resource())): ?>
      <li class="pc-item pc-hasmenu">
        <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="monitor"></i></span><span class="pc-mtext">Laptop Rental</span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
        <ul class="pc-submenu">
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/orders-history'); ?>"><span class="pc-micon"><i data-feather="database"></i></span><span class="pc-mtext"><?= lang('Dashboard.xin_all_order_history'); ?></span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rentals-list'); ?>"><span class="pc-micon"><i data-feather="list"></i></span><span class="pc-mtext">Rent Plan</span></a></li>
          <?php if (in_array('rental_clients', staff_role_resource())): ?>

          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/clients-list'); ?>"><span class="pc-micon"><i data-feather="users"></i></span><span class="pc-mtext">Manage Clients</span></a></li>
          <?php endif; ?>
          <?php if (in_array('rental_checking', staff_role_resource())): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/pengecekan-list'); ?>"><span class="pc-micon"><i data-feather="search"></i></span><span class="pc-mtext">Checking</span></a></li>
          <?php endif; ?>
          <?php if (in_array('rental_agreement', staff_role_resource())): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/agreement-list'); ?>"><span class="pc-micon"><i data-feather="file-text"></i></span><span class="pc-mtext">Rental Agreement</span></a></li>
          <?php endif; ?>
          <?php if (in_array('rental_guarantees', staff_role_resource())): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/guarantees'); ?>"><span class="pc-micon"><i data-feather="shield"></i></span><span class="pc-mtext">Guarantees</span></a></li>
          <?php endif; ?>
          <?php if (in_array('rental_prices', staff_role_resource())): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/laptop-price'); ?>"><span class="pc-micon"><i data-feather="tag"></i></span><span class="pc-mtext">Rental Prices</span></a></li>
          <?php endif; ?>
          <?php if (in_array('rental_invoice_paid', staff_role_resource()) || in_array('rental_invoice_unpaid', staff_role_resource()) || in_array('rent_plan', staff_role_resource())): ?>
          <li class="pc-item pc-hasmenu">
            <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="file-text"></i></span><span class="pc-mtext">Invoice</span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
            <ul class="pc-submenu">
              <?php if (in_array('rental_invoice_paid', staff_role_resource()) || in_array('rent_plan', staff_role_resource())): ?>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/paid-orders'); ?>"><span class="pc-micon"><i data-feather="check-circle"></i></span><span class="pc-mtext">Invoice Paid</span></a></li>
              <?php endif; ?>
              <?php if (in_array('rental_invoice_unpaid', staff_role_resource()) || in_array('rent_plan', staff_role_resource())): ?>
              <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/unpaid-orders'); ?>"><span class="pc-micon"><i data-feather="x-circle"></i></span><span class="pc-mtext">Invoice Unpaid</span></a></li>
              <?php endif; ?>
            </ul>
          </li>
          <?php endif; ?>
          <?php if (in_array('rental_shipping', staff_role_resource())): ?>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/biaya-kirim'); ?>"><span class="pc-micon"><i data-feather="send"></i></span><span class="pc-mtext">Shipping Cost</span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/diskon'); ?>"><span class="pc-micon"><i data-feather="tag"></i></span><span class="pc-mtext">Diskon</span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/rak'); ?>"><span class="pc-micon"><i data-feather="archive"></i></span><span class="pc-mtext">Rak Dokumen</span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/accessories'); ?>"><span class="pc-micon"><i data-feather="headphones"></i></span><span class="pc-mtext">Aksesoris</span></a></li>
          <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/inventory/source_graph'); ?>"><span class="pc-micon"><i data-feather="bar-chart-2"></i></span><span class="pc-mtext">Grafik Iklan</span></a></li>
          <?php endif; ?>
        </ul>
      </li>
      <?php endif; ?>
      <!-- Simpanan Koperasi -->
      <?php if (in_array('koperasi1', staff_role_resource())): ?>
      <li class="pc-item"><a href="<?= site_url('erp/koperasi'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="briefcase" style="color:#4CAF50;"></i></span><span class="pc-mtext">Simpanan Koperasi</span></a></li>
      <?php endif; ?>
      <!-- Tasks -->
      <?php if (in_array('task1', staff_role_resource())) { ?>
        <li class="pc-item"><a href="<?= site_url('erp/tasks-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="check-square" style="color:#66BB6A"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.left_tasks'); ?>
            </span></a></li>
      <?php } ?>
      <!-- Payroll -->
      <?php if (in_array('pay_history', staff_role_resource())) {
        $db_pm = \Config\Database::connect();
        $ip_restr = 0;
        if ($db_pm->fieldExists('payroll_ip_restriction', 'ci_erp_settings')) {
          $sys_pm = $db_pm->table('ci_erp_settings')->where('setting_id', 1)->get()->getRowArray();
          $ip_restr = (int)($sys_pm['payroll_ip_restriction'] ?? 0);
        }
        $show_payroll = true;
        if ($ip_restr) {
          $uip = service('request')->getIPAddress();
          $show_payroll = false;
          if ($db_pm->tableExists('ci_public_ips')) {
            foreach ($db_pm->table('ci_public_ips')->get()->getResultArray() as $ipm) {
              if (trim($ipm['ip_address']) === $uip) { $show_payroll = true; break; }
            }
          }
        }
        if ($show_payroll): ?>
        <li class="pc-item"><a href="<?= site_url('erp/payslip-history'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="dollar-sign" style="color:#42A5F5"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.left_payroll'); ?>
            </span></a></li>
      <?php endif; } ?>
      <!-- THR -->
      <?php if (in_array('thr1', staff_role_resource()) || $user_info['user_role_id'] == 1) { ?>
        <li class="pc-item"><a href="<?= site_url('erp/thr-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="gift" style="color:#EC407A"></i></span><span class="pc-mtext">
              <?= lang('Thr.xin_thr'); ?>
            </span></a></li>
      <?php } ?>
      <?php if (in_array('leave1', staff_role_resource()) || in_array('expense1', staff_role_resource()) || in_array('overtime_req1', staff_role_resource()) || in_array('travel1', staff_role_resource())) { ?>
        <!-- Requests -->
        <li class="pc-item <?php if (!empty($arr_mod['core_request_active'])) echo $arr_mod['core_request_active']; ?>"> <a href="#" class="pc-link sidenav-toggle"> <span class="pc-micon"><i data-feather="inbox" style="color:#AB47BC"></i></span>
            <?= lang('Dashboard.dashboard_requests'); ?>
            </span><span class="pc-arrow"><i data-feather="chevron-right"></i></span> </a>
          <ul class="pc-submenu">
            <?php if (in_array('leave2', staff_role_resource())) { ?>
              <li class="pc-item <?php if (!empty($arr_mod['leave_request_active'])) echo $arr_mod['leave_request_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/leave-list'); ?>">
                  <?= lang('Leave.left_leave_request'); ?>
                </a> </li>
            <?php } ?>
            <?php if (in_array('expense1', staff_role_resource())) { ?>
              <li class="pc-item <?php if (!empty($arr_mod['expense_active'])) echo $arr_mod['expense_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/expense-list'); ?>">
                  <?= lang('Dashboard.dashboard_expense_claim'); ?>
                </a> </li>
            <?php } ?>
            <?php if (in_array('loan1', staff_role_resource())) { ?>
              <li class="pc-item <?php if (!empty($arr_mod['travel_active'])) echo $arr_mod['travel_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/loan-request'); ?>">
                  <?= lang('Main.xin_request_loan'); ?>
                </a> </li>
            <?php } ?>
            <?php if (isset($setup_modules['travel'])): if ($setup_modules['travel'] == 1): ?>
                <?php if (in_array('travel1', staff_role_resource())) { ?>
                  <li class="pc-item <?php if (!empty($arr_mod['travel_active'])) echo $arr_mod['travel_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/business-travel'); ?>">
                      <?= lang('Dashboard.dashboard_travel_request'); ?>
                    </a> </li>
                <?php } ?>
            <?php endif;
            endif; ?>
            <?php if (in_array('advance_salary1', staff_role_resource())) { ?>
              <li class="pc-item <?php if (!empty($arr_mod['travel_active'])) echo $arr_mod['travel_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/advance-salary'); ?>">
                  <?= lang('Main.xin_advance_salary'); ?>
                </a> </li>
            <?php } ?>
            <?php if (in_array('overtime_req1', staff_role_resource())) { ?>
              <li class="pc-item <?php if (!empty($arr_mod['overtime_active'])) echo $arr_mod['overtime_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/overtime-request'); ?>"><span class="pc-micon"><i data-feather="sunrise" style="color:#FFA726"></i></span><span class="pc-mtext">
                    <?= lang('Dashboard.xin_overtime_request'); ?></span></a> </li>
            <?php } ?>
          </ul>
        </li>
      <?php } ?>
      <!-- Tickets -->
      <?php if (in_array('helpdesk1', staff_role_resource())) { ?>
        <li class="pc-item"><a href="<?= site_url('erp/support-tickets'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="message-circle" style="color:#26A69A"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.dashboard_helpdesk'); ?>
            </span></a></li>
      <?php } ?>
      <?php if (isset($setup_modules['training'])): if ($setup_modules['training'] == 1): ?>
          <?php if (in_array('training1', staff_role_resource()) || in_array('trainer1', staff_role_resource()) || in_array('training_skill1', staff_role_resource()) || in_array('training_calendar', staff_role_resource())) { ?>
            <!-- Training Session -->
            <li class="pc-item"> <a href="<?= site_url('erp/training-sessions'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="book-open" style="color:#8D6E63"></i></span><span class="pc-mtext">
                  <?= lang('Dashboard.left_training'); ?>
                </span> </a> </li>
          <?php } ?>
      <?php endif;
      endif; ?>
      <?php if (in_array('staff2', staff_role_resource()) || in_array('shift1', staff_role_resource()) || in_array('staffexit1', staff_role_resource()) || in_array('news1', staff_role_resource()) || in_array('department1', staff_role_resource()) || in_array('designation1', staff_role_resource()) || in_array('policy1', staff_role_resource()) || in_array('accounts1', staff_role_resource()) || in_array('deposit1', staff_role_resource()) || in_array('expense1', staff_role_resource()) || in_array('dep_cat1', staff_role_resource()) || in_array('exp_cat1', staff_role_resource()) || in_array('indicator1', staff_role_resource()) || in_array('appraisal1', staff_role_resource()) || in_array('competency1', staff_role_resource()) || in_array('tracking1', staff_role_resource()) || in_array('track_type1', staff_role_resource()) || in_array('track_calendar', staff_role_resource()) || in_array('client1', staff_role_resource()) || in_array('invoice2', staff_role_resource()) || in_array('invoice_payments', staff_role_resource()) || in_array('invoice_calendar', staff_role_resource()) || in_array('tax_type1', staff_role_resource()) || in_array('training1', staff_role_resource()) || in_array('trainer1', staff_role_resource()) || in_array('training_skill1', staff_role_resource()) || in_array('training_calendar', staff_role_resource()) || in_array('disciplinary1', staff_role_resource()) || in_array('case_type1', staff_role_resource())) { ?>
        <li class="pc-item pc-caption">
          <label>
            <?= !empty($xin_system['company_name']) ? esc($xin_system['company_name']) : lang('Dashboard.dashboard_your_company'); ?>
          </label>
        </li>
      <?php } ?>
      <?php if (in_array('staff2', staff_role_resource()) || in_array('shift1', staff_role_resource()) || in_array('staffexit1', staff_role_resource())) { ?>
        <!-- Employees -->
        <li class="pc-item"><a href="<?= site_url('erp/staff-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="user-check" style="color:#5C6BC0"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.dashboard_employees'); ?>
            </span></a></li>
      <?php } ?>
      <?php if (isset($setup_modules['recruitment'])): if ($setup_modules['recruitment'] == 1): ?>
          <?php if (in_array('ats2', staff_role_resource()) || in_array('candidate', staff_role_resource()) || in_array('interview', staff_role_resource()) || in_array('promotion', staff_role_resource())) { ?>
            <!-- Recruitment -->
            <li class="pc-item"> <a href="<?= site_url('erp/jobs-list'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="user-plus" style="color:#29B6F6"></i></span><span class="pc-mtext">
                  <?= lang('Recruitment.xin_recruitment_ats'); ?>
                </span> </a> </li>
          <?php } ?>
      <?php endif;
      endif; ?>
      <?php if (in_array('news1', staff_role_resource()) || in_array('department1', staff_role_resource()) || in_array('designation1', staff_role_resource()) || in_array('policy1', staff_role_resource())) { ?>
        <!-- CoreHR -->
        <li class="pc-item <?php if (!empty($arr_mod['corehr_open'])) echo $arr_mod['corehr_open']; ?>"> <a href="#" class="pc-link sidenav-toggle"> <span class="pc-micon"><i data-feather="git-branch" style="color:#EF5350"></i></span>
            <?= lang('Dashboard.dashboard_core_hr'); ?>
            </span><span class="pc-arrow"><i data-feather="chevron-right"></i></span> </a>
          <ul class="pc-submenu" <?php if (!empty($arr_mod['core_style_ul'])) echo $arr_mod['core_style_ul']; ?>>
            <?php if (in_array('department1', staff_role_resource())) { ?>
              <li class="pc-item <?php if (!empty($arr_mod['department_active'])) echo $arr_mod['department_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/departments-list'); ?>"><span class="pc-micon"><i data-feather="grid" style="color:#7E57C2"></i></span><span class="pc-mtext">
                    <?= lang('Dashboard.left_department'); ?></span></a> </li>
            <?php } ?>
            <?php if (in_array('designation1', staff_role_resource())) { ?>
              <li class="pc-item <?php if (!empty($arr_mod['designation_active'])) echo $arr_mod['designation_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/designation-list'); ?>"><span class="pc-micon"><i data-feather="tag" style="color:#FF8A65"></i></span><span class="pc-mtext">
                    <?= lang('Dashboard.left_designation'); ?></span></a> </li>
            <?php } ?>
            <?php if (in_array('policy1', staff_role_resource())) { ?>
              <li class="pc-item <?php if (!empty($arr_mod['policies_active'])) echo $arr_mod['policies_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/policies-list'); ?>"><span class="pc-micon"><i data-feather="file" style="color:#78909C"></i></span><span class="pc-mtext">
                    <?= lang('Dashboard.header_policies'); ?></span></a> </li>
            <?php } ?>
            <?php if (in_array('news1', staff_role_resource())) { ?>
              <li class="pc-item <?php if (!empty($arr_mod['announcements_active'])) echo $arr_mod['announcements_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/news-list'); ?>"><span class="pc-micon"><i data-feather="bell" style="color:#FFCA28"></i></span><span class="pc-mtext">
                    <?= lang('Dashboard.left_announcement_make'); ?></span></a> </li>
            <?php } ?>
            <?php if (in_array('org_chart', staff_role_resource())) { ?>
              <li class="pc-item <?php if (!empty($arr_mod['chart_active'])) echo $arr_mod['chart_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/chart'); ?>"><span class="pc-micon"><i data-feather="share-2" style="color:#26A69A"></i></span><span class="pc-mtext">
                    <?= lang('Dashboard.xin_org_chart_title'); ?></span></a> </li>
            <?php } ?>
          </ul>
        </li>
      <?php } ?>
      <?php if (in_array('accounts1', staff_role_resource()) || in_array('deposit1', staff_role_resource()) || in_array('expense1', staff_role_resource()) || in_array('dep_cat1', staff_role_resource()) || in_array('exp_cat1', staff_role_resource())) { ?>
        <!-- Finance -->
        <li class="pc-item"> <a href="<?= site_url('erp/accounts-list'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="trending-up" style="color:#66BB6A"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.xin_hr_finance'); ?>
            </span> </a> </li>
      <?php } ?>
      <?php if (in_array('personal_finance1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <!-- Personal Finance -->
      <li class="pc-item">
        <a href="<?= site_url('erp/personal-finance'); ?>" class="pc-link">
          <span class="pc-micon"><i data-feather="user-check" style="color:#AB47BC;"></i></span>
          <span class="pc-mtext">Keuangan Pribadi</span>
        </a>
      </li>
      <?php } ?>

      <?php if (isset($setup_modules['performance'])): if ($setup_modules['performance'] == 1): ?>
          <?php if (in_array('indicator1', staff_role_resource()) || in_array('appraisal1', staff_role_resource()) || in_array('competency1', staff_role_resource()) || in_array('tracking1', staff_role_resource()) || in_array('track_type1', staff_role_resource()) || in_array('track_calendar', staff_role_resource())) { ?>
            <!-- Performance -->
            <li class="<?php if (!empty($arr_mod['talent_open'])) echo $arr_mod['talent_open']; ?> pc-item"> <a href="#" class="pc-link sidenav-toggle"> <span class="pc-micon"><i data-feather="award" style="color:#FFA726"></i></span>
                <?= lang('Dashboard.left_talent_management'); ?>
                </span><span class="pc-arrow"><i data-feather="chevron-right"></i></span> </a>
              <ul class="pc-submenu" <?php if (!empty($arr_mod['talent_style_ul'])) echo $arr_mod['talent_style_ul']; ?>>
                <?php if (in_array('indicator1', staff_role_resource())) { ?>
                  <li class="pc-item <?php if (!empty($arr_mod['indicator_active'])) echo $arr_mod['indicator_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/performance-indicator-list'); ?>"><span class="pc-micon"><i data-feather="bar-chart-2" style="color:#42A5F5"></i></span><span class="pc-mtext">
                        <?= lang('Dashboard.left_performance_indicator'); ?></span></a> </li>
                <?php } ?>
                <?php if (in_array('appraisal1', staff_role_resource())) { ?>
                  <li class="pc-item <?php if (!empty($arr_mod['appraisal_active'])) echo $arr_mod['appraisal_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/performance-appraisal-list'); ?>"><span class="pc-micon"><i data-feather="star" style="color:#FFCA28"></i></span><span class="pc-mtext">
                        <?= lang('Dashboard.left_performance_appraisal'); ?></span></a> </li>
                <?php } ?>
                <?php if (in_array('competency1', staff_role_resource())) { ?>
                  <li class="pc-item <?php if (!empty($arr_mod['competencies_active'])) echo $arr_mod['competencies_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/competencies'); ?>"><span class="pc-micon"><i data-feather="zap" style="color:#EF5350"></i></span><span class="pc-mtext">
                        <?= lang('Performance.xin_competencies'); ?></span></a> </li>
                <?php } ?>
                <?php if (in_array('tracking1', staff_role_resource())) { ?>
                  <li class="pc-item <?php if (!empty($arr_mod['goal_track_active'])) echo $arr_mod['goal_track_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/track-goals'); ?>"><span class="pc-micon"><i data-feather="target" style="color:#AB47BC"></i></span><span class="pc-mtext">
                        <?= lang('Dashboard.xin_hr_goal_tracking'); ?></span></a> </li>
                <?php } ?>
                <?php if (in_array('track_type1', staff_role_resource())) { ?>
                  <li class="pc-item <?php if (!empty($arr_mod['tracking_type_active'])) echo $arr_mod['tracking_type_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/goal-type'); ?>"><span class="pc-micon"><i data-feather="flag" style="color:#FF7043"></i></span><span class="pc-mtext">
                        <?= lang('Dashboard.xin_hr_goal_tracking_type'); ?></span></a> </li>
                <?php } ?>
                <?php if (in_array('track_calendar', staff_role_resource())) { ?>
                  <li class="pc-item <?php if (!empty($arr_mod['goals_calendar_active'])) echo $arr_mod['goals_calendar_active']; ?>"> <a class="pc-link" href="<?= site_url('erp/goals-calendar'); ?>"><span class="pc-micon"><i data-feather="calendar" style="color:#26C6DA"></i></span><span class="pc-mtext">
                        <?= lang('Performance.xin_goals_calendar'); ?></span></a> </li>
                <?php } ?>
              </ul>
            </li>
          <?php } ?>
      <?php endif;
      endif; ?>

      <?php if (isset($setup_modules['inventory'])): if ($setup_modules['inventory'] == 1): ?>
          <?php if (in_array('warehouse1', staff_role_resource()) || in_array('product1', staff_role_resource()) || in_array('out_of_stock', staff_role_resource()) || in_array('expired_product', staff_role_resource()) || in_array('product_category1', staff_role_resource()) || in_array('supplier1', staff_role_resource()) || in_array('purchases1', staff_role_resource()) || in_array('purchases2', staff_role_resource()) || in_array('sales_order1', staff_role_resource()) || in_array('sales_order2', staff_role_resource()) || in_array('quote_order1', staff_role_resource()) || in_array('quote_order2', staff_role_resource()) || in_array('paid_orders', staff_role_resource()) || in_array('unpaid_orders', staff_role_resource()) || in_array('packed_orders', staff_role_resource()) || in_array('delivered_orders', staff_role_resource()) || in_array('tax_type1', staff_role_resource()) || in_array('cancelled_orders', staff_role_resource())) { ?>
            <li class="pc-item pc-hasmenu">
              <a href="#!" class="pc-link"><span class="pc-micon"><i data-feather="package" style="color:#78909C"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_inventory_control'); ?></span><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
              <ul class="pc-submenu">
                <?php if (in_array('track_calendar', staff_role_resource())) { ?>
                  <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/pengecekan-list'); ?>"><span class="pc-micon"><i data-feather="search" style="color:#29B6F6"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_pengecekan'); ?></span></a></li>
                  <!-- <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/warehouse-list'); ?>"><?= lang('Inventory.xin_warehouses'); ?></a></li> -->
                  <!-- <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/price-offers'); ?>"><?= lang('Inventory.xin_price_offer'); ?></a></li> -->
                  <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/guarantees'); ?>"><span class="pc-micon"><i data-feather="shield" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_guarantees'); ?></span></a></li>
                  <!-- <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/penyewa'); ?>"><?= lang('Penyewa'); ?></a></li> -->
                  <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/laptop-price'); ?>"><span class="pc-micon"><i data-feather="tag" style="color:#FF8A65"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_laptop_prices'); ?></span></a></li>
                  <li class="pc-item">
                    <a href="<?= site_url("erp/address") ?>" class="pc-link"><?= lang("Main.xin_address") ?></a>
                  </li>
                <?php } ?>
                <?php if (in_array('product1', staff_role_resource()) || in_array('laptop_unit1', staff_role_resource()) || in_array('out_of_stock', staff_role_resource()) || in_array('expired_product', staff_role_resource()) || in_array('product_category1', staff_role_resource()) || in_array('tax_type1', staff_role_resource())) { ?>
                  <li class="pc-item pc-hasmenu">
                    <a href="#!" class="pc-link"><?= lang('Inventory.xin_laptop'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
                    <ul class="pc-submenu">
                      <?php if (in_array('product1', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/product-list'); ?>"><span class="pc-micon"><i data-feather="box" style="color:#FF7043"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_laptops'); ?></span></a></li>
                      <?php } ?>
                      <?php if (in_array('product1', staff_role_resource()) || in_array('laptop_unit1', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/laptop-units'); ?>"><span class="pc-micon"><i data-feather="cpu" style="color:#FF7043"></i></span><span class="pc-mtext">Unit Laptop</span></a></li>
                      <?php } ?>
                      <?php if (in_array('out_of_stock', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/out-of-stock-products'); ?>"><span class="pc-micon"><i data-feather="alert-triangle" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_program_marketplace'); ?></span></a></li>
                      <?php } ?>
                      <?php if (in_array('expired_product', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/expired-products'); ?>"><span class="pc-micon"><i data-feather="clock" style="color:#FFA726"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_expired_products'); ?></span></a></li>
                      <?php } ?>
                      <?php if (in_array('tax_type1', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/tax-type'); ?>"><span class="pc-micon"><i data-feather="percent" style="color:#EC407A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product_tax'); ?></span></a></li>
                      <?php } ?>
                      <?php if (in_array('product_category1', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/products-category'); ?>"><span class="pc-micon"><i data-feather="grid" style="color:#7E57C2"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product_category'); ?></span></a></li>
                      <?php } ?>
                      <?php if (in_array('product_category1', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/ukuran-layar'); ?>"><span class="pc-micon"><i data-feather="maximize" style="color:#42A5F5"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_screen_size'); ?></span></a></li>
                      <?php } ?>

                      <?php if (in_array('product_category1', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/storage'); ?>"><span class="pc-micon"><i data-feather="database" style="color:#78909C"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_storage'); ?></span></a></li>
                      <?php } ?>
                      <?php if (in_array('product_category1', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/processor'); ?>"><span class="pc-micon"><i data-feather="cpu" style="color:#7E57C2"></i></span><span class="pc-mtext">Processor</span></a></li>
                      <?php } ?>
                    </ul>
                  </li>
                <?php } ?>
                <?php if (in_array('supplier1', staff_role_resource())) { ?>
                  <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/suppliers-list'); ?>"><span class="pc-micon"><i data-feather="truck" style="color:#8D6E63"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_suppliers'); ?></span></a></li>
                <?php } ?>
                <?php if (in_array('purchases1', staff_role_resource()) || in_array('purchases2', staff_role_resource())) { ?>
                  <li class="pc-item pc-hasmenu">
                    <a href="#!" class="pc-link"><?= lang('Inventory.xin_offerrings'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
                    <ul class="pc-submenu">
                      <?php if (in_array('purchases1', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-purchase'); ?>"><span class="pc-micon"><i data-feather="plus-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_new_offerring'); ?></span></a></li>
                      <?php } ?>
                      <?php if (in_array('purchases2', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-purchases'); ?>"><span class="pc-micon"><i data-feather="list" style="color:#26A69A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_offerring_list'); ?></span></a></li>
                      <?php } ?>
                    </ul>
                  </li>
                <?php } ?>

                <?php if (in_array('client1', staff_role_resource())) { ?>
                  <!-- Clients -->
                  <li class="pc-item"><a href="<?= site_url('erp/clients-list'); ?>" class="pc-link "><span class="pc-micon"><span class="pc-mtext">
                          <?= lang('Projects.xin_manage_clients'); ?>
                        </span></a></li>
                <?php } ?>

                <?php if (in_array('sales_order1', staff_role_resource()) || in_array('sales_order2', staff_role_resource()) || in_array('paid_orders', staff_role_resource()) || in_array('unpaid_orders', staff_role_resource()) || in_array('packed_orders', staff_role_resource()) || in_array('delivered_orders', staff_role_resource()) || in_array('cancelled_orders', staff_role_resource()) || in_array('quote_order1', staff_role_resource()) || in_array('quote_order2', staff_role_resource())) { ?>
                  <li class="pc-item pc-hasmenu">
                    <a href="#!" class="pc-link"><?= lang('Inventory.xin_sales_order'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
                    <ul class="pc-submenu">
                      <?php if (in_array('sales_order1', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/stock-orders'); ?>"><span class="pc-micon"><i data-feather="shopping-cart" style="color:#FF7043"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_sales_manage'); ?></span></a></li>
                      <?php } ?>
                      <?php if (in_array('sales_order2', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-offer'); ?>"><?= lang('Inventory.xin_add_new_offer'); ?></a></li>
                      <?php } ?>
                      <?php if (in_array('sales_order2', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-order'); ?>"><span class="pc-micon"><i data-feather="plus-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_new_order'); ?></span></a></li>
                      <?php } ?>
                      <?php if (in_array('paid_orders', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/paid-orders'); ?>"><span class="pc-micon"><i data-feather="check-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_paid_orders'); ?></span></a></li>
                      <?php } ?>
                      <?php if (in_array('unpaid_orders', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/unpaid-orders'); ?>"><span class="pc-micon"><i data-feather="x-circle" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_unpaid_orders'); ?></span></a></li>
                      <?php } ?>
                      <?php if (in_array('packed_orders', staff_role_resource())) { ?>
                        <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/packed-orders'); ?>"><span class="pc-micon"><i data-feather="package" style="color:#78909C"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_late'); ?></span></a></li>
                      <?php } ?>
                      <!-- <?php if (in_array('delivered_orders', staff_role_resource())) { ?>
                    <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/delivered-orders'); ?>"><span class="pc-micon"><i data-feather="truck" style="color:#8D6E63"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_delivered_orders'); ?></span></a></li>
                    <?php } ?>
                    <?php if (in_array('cancelled_orders', staff_role_resource())) { ?>
                    <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/cancelled-orders'); ?>"><span class="pc-micon"><i data-feather="slash" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_cancelled_orders'); ?></span></a></li>
                    <?php } ?>
                    <?php if (in_array('quote_order1', staff_role_resource())) { ?>
                    <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/order-quotes'); ?>"><span class="pc-micon"><i data-feather="clipboard" style="color:#AB47BC"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_quote_orders'); ?></span></a></li>
                    <?php } ?>
                    <?php if (in_array('quote_order2', staff_role_resource())) { ?>
                    <li class="pc-item"><a class="pc-link" href="<?= site_url('erp/create-quote'); ?>"><span class="pc-micon"><i data-feather="edit" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_quote_order'); ?></span></a></li>
                    <?php } ?> -->
                    </ul>
                  </li>
                <?php } ?>
              </ul>
            </li>
          <?php } ?>
      <?php endif;
      endif; ?>

      <?php if (isset($setup_modules['inventory']) && $setup_modules['inventory'] == 1 && in_array('inventory', staff_role_resource())): ?>
        <li class="pc-item pc-hasmenu">
          <a href="#!" class="pc-link">
            <span class="pc-micon"><i data-feather="package" style="color:#78909C"></i></span>
            <span class="pc-mtext"><?= lang('Inventory.xin_inventory_aja'); ?></span>
            <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
          </a>
          <ul class="pc-submenu">
            <?php if (in_array('inv_warehouse', staff_role_resource())): ?>
              <li class="pc-item">
                <a class="pc-link" href="<?= site_url('erp/warehouse-list-aja'); ?>"><span class="pc-micon"><i data-feather="home" style="color:#5C6BC0"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_competitor'); ?></span></a>
              </li>
            <?php endif; ?>

            <?php if (in_array('inv_products', staff_role_resource())): ?>
              <li class="pc-item pc-hasmenu">
                <a href="#!" class="pc-link"><?= lang('Inventory.xin_products'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
                <ul class="pc-submenu">
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/product-list-aja'); ?>"><span class="pc-micon"><i data-feather="box" style="color:#FF7043"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_products'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/out-of-stock-products-aja'); ?>"><span class="pc-micon"><i data-feather="alert-triangle" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_program_marketplace'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/expired-products-aja'); ?>"><span class="pc-micon"><i data-feather="clock" style="color:#FFA726"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_expired_products'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/tax-type-aja'); ?>"><?= lang('Inventory.xin_product_tax'); ?></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/products-category-aja'); ?>"><span class="pc-micon"><i data-feather="grid" style="color:#7E57C2"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_product_category'); ?></span></a>
                  </li>
                </ul>
              </li>
            <?php endif; ?>

            <?php if (in_array('inv_suppliers', staff_role_resource())): ?>
              <li class="pc-item">
                <a class="pc-link" href="<?= site_url('erp/suppliers-list-aja'); ?>"><span class="pc-micon"><i data-feather="truck" style="color:#8D6E63"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_suppliers'); ?></span></a>
              </li>
            <?php endif; ?>

            <?php if (in_array('inv_purchases', staff_role_resource())): ?>
              <li class="pc-item pc-hasmenu">
                <a href="#!" class="pc-link"><?= lang('Inventory.xin_purchases'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
                <ul class="pc-submenu">
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/create-purchase'); ?>"><span class="pc-micon"><i data-feather="plus-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_new_purchase'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/stock-purchases'); ?>"><span class="pc-micon"><i data-feather="list" style="color:#26A69A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_purchase_list'); ?></span></a>
                  </li>
                </ul>
              </li>
            <?php endif; ?>

            <?php if (in_array('inv_salesorder', staff_role_resource())): ?>
              <li class="pc-item pc-hasmenu">
                <a href="#!" class="pc-link"><?= lang('Inventory.xin_sales_order'); ?><span class="pc-arrow"><i data-feather="chevron-right"></i></span></a>
                <ul class="pc-submenu">
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/stock-orders'); ?>"><span class="pc-micon"><i data-feather="shopping-cart" style="color:#FF7043"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_sales_manage'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/create-order'); ?>"><span class="pc-micon"><i data-feather="plus-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_new_order'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/paid-orders'); ?>"><span class="pc-micon"><i data-feather="check-circle" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_paid_orders'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/unpaid-orders'); ?>"><span class="pc-micon"><i data-feather="x-circle" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_unpaid_orders'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/packed-orders'); ?>"><span class="pc-micon"><i data-feather="package" style="color:#78909C"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_packed_orders'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/delivered-orders'); ?>"><span class="pc-micon"><i data-feather="truck" style="color:#8D6E63"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_delivered_orders'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/cancelled-orders'); ?>"><span class="pc-micon"><i data-feather="slash" style="color:#EF5350"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_cancelled_orders'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/order-quotes'); ?>"><span class="pc-micon"><i data-feather="clipboard" style="color:#AB47BC"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_quote_orders'); ?></span></a>
                  </li>
                  <li class="pc-item">
                    <a class="pc-link" href="<?= site_url('erp/create-quote'); ?>"><span class="pc-micon"><i data-feather="edit" style="color:#66BB6A"></i></span><span class="pc-mtext"><?= lang('Inventory.xin_add_quote_order'); ?></span></a>
                  </li>
                </ul>
              </li>
            <?php endif; ?>
          </ul>
        </li>
      <?php endif; ?>

      <?php if (in_array('leads1', staff_role_resource())) { ?>
        <!-- Leads -->
        <li class="pc-item"><a href="<?= site_url('erp/leads-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="target" style="color:#AB47BC"></i></span><span class="pc-mtext">
              <?= lang('Login.xin_employee_password'); ?>
            </span></a></li>
      <?php } ?>

      <?php if (in_array('invoice2', staff_role_resource()) || in_array('invoice_payments', staff_role_resource()) || in_array('invoice_calendar', staff_role_resource()) || in_array('tax_type1', staff_role_resource())) { ?>
        <!-- Invoices -->
        <li class="pc-item"><a href="<?= site_url('erp/invoices-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="file-text" style="color:#78909C"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.xin_invoices_title'); ?>
            </span></a></li>
      <?php } ?>

      <?php if (in_array('estimate2', staff_role_resource())) { ?>
        <!-- Estimates -->
        <li class="pc-item"><a href="<?= site_url('erp/estimates-list'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="clipboard" style="color:#AB47BC"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.xin_estimates'); ?>
            </span></a></li>
      <?php } ?>

      <!-- Notes -->
      <?php if (in_array('notes', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
      <li class="pc-item"><a href="<?= site_url('erp/notes'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="book" style="color:#F06292"></i></span><span class="pc-mtext">
            <?= lang('Notes'); ?>
          </span></a></li>
      <?php endif; ?>
      <!-- Mind Map -->
      <?php if (in_array('mindmap', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
      <li class="pc-item"><a href="<?= site_url('erp/mindmap'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="share-2" style="color:#a855f7"></i></span><span class="pc-mtext">Mind Map</span></a></li>
      <?php endif; ?>
      <!-- QuickSend -->
      <?php if (in_array('quicksend', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
      <li class="pc-item"><a href="<?= site_url('erp/quicksend'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="send" style="color:#f97316"></i></span><span class="pc-mtext">QuickSend</span></a></li>
      <?php endif; ?>
      <!-- Intercom Rumah -->
      <?php if (in_array('intercom_rumah', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
      <li class="pc-item"><a href="<?= site_url('erp/intercom'); ?>" class="pc-link <?= ($path_url == 'intercom') ? 'active' : '' ?>"><span class="pc-micon"><i data-feather="speaker" style="color:#6366f1"></i></span><span class="pc-mtext">Intercom Rumah</span></a></li>
      <?php endif; ?>

      <!-- AI Bots -->
      <?php if (in_array('ai_bots', staff_role_resource()) || in_array('ai_assistant', staff_role_resource()) || in_array('whatsapp_bot', staff_role_resource()) || in_array('broadcast_wa', staff_role_resource())) { ?>
      <li class="pc-item pc-hasmenu">
        <a href="#" class="pc-link sidenav-toggle">
          <span class="pc-micon"><i data-feather="zap" style="color:#AB47BC"></i></span>
          <span class="pc-mtext">AI Bots</span>
          <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
        </a>
        <ul class="pc-submenu">
          <?php if (in_array('ai_assistant', staff_role_resource()) || in_array('ai_bots', staff_role_resource())) { ?>
          <li class="pc-item">
            <a class="pc-link" href="<?= site_url('erp/ai'); ?>">
              <span class="pc-micon"><i data-feather="cpu" style="color:#7E57C2"></i></span>
              <span class="pc-mtext">AI Assistant</span>
            </a>
          </li>
          <?php } ?>
          <?php if (in_array('whatsapp_bot', staff_role_resource()) || in_array('ai_bots', staff_role_resource())) { ?>
          <li class="pc-item">
            <a class="pc-link" href="<?= site_url('erp/bot-wa'); ?>">
              <span class="pc-micon"><i data-feather="message-square" style="color:#26A69A"></i></span>
              <span class="pc-mtext">WhatsApp Bot</span>
            </a>
          </li>
          <?php } ?>
          <?php if (in_array('broadcast_wa', staff_role_resource())) { ?>
          <li class="pc-item">
            <a class="pc-link" href="<?= site_url('broadcast'); ?>">
              <span class="pc-micon"><i data-feather="send" style="color:#26A69A"></i></span>
              <span class="pc-mtext">Broadcast WA</span>
            </a>
          </li>
          <?php } ?>
        </ul>
      </li>
      <?php } ?>

      <!-- laptops -->
      <!-- <li class="pc-item"><a href="<?= site_url('erp/laptops'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="hard-drive" style="color:#5C6BC0"></i></span><span class="pc-mtext">
    <?= lang('Laptops'); ?>
    </span></a></li> -->

      <!-- penyewa -->
      <!-- <li class="pc-item"><a href="<?= site_url('erp/penyewa'); ?>" class="pc-link "><span class="pc-micon"><i data-feather="briefcase" style="color:#5C6BC0"></i></span><span class="pc-mtext">
    <?= lang('Penyewa'); ?>
    </span></a></li> -->

      <?php if (in_array('disciplinary1', staff_role_resource()) || in_array('case_type1', staff_role_resource())) { ?>
        <!-- Disciplinary -->
        <li class="pc-item"> <a href="<?= site_url('erp/disciplinary-cases'); ?>" class="pc-link"> <span class="pc-micon"><i data-feather="shield" style="color:#66BB6A"></i></span><span class="pc-mtext">
              <?= lang('Dashboard.left_warnings'); ?>
            </span> </a> </li>
      <?php } ?>
      <?php if (in_array('mobile_app1', staff_role_resource())) { ?>
        <li class="pc-item">
          <a href="<?= site_url('erp/app-version'); ?>" class="pc-link">
            <span class="pc-micon"><i data-feather="smartphone" style="color:#4DB6AC"></i></span>
            <span class="pc-mtext">Mobile app</span>
          </a>
        </li>
      <?php } ?>
    </ul>