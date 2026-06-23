<?php
use App\Models\UsersModel;
use App\Models\ConstantsModel;
use App\Models\EstimatesitemsModel;

// Helper models for display logic only
$UsersModel = new UsersModel();
$ConstantsModel = new ConstantsModel();
$EstimatesitemsModel = new EstimatesitemsModel();
$today_worklogs = $today_worklogs ?? [];
$has_view_dept = $has_view_dept ?? false;
?>

<?php if (in_array('invoice2', staff_role_resource()) || in_array('invoice_calendar', staff_role_resource()) || $user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user') { ?>
  <div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
      <li class="nav-item active">
        <a href="<?= site_url('erp/estimates-list'); ?>" class="mb-3 nav-link">
          <span class="sw-done-icon feather icon-check-circle"></span>
          <span class="sw-icon feather icon-calendar"></span>
          <?= lang('Dashboard.xin_estimates'); ?>
        </a>
      </li>
      <li class="nav-item clickable">
        <a href="<?= site_url('erp/estimates-calendar'); ?>" class="mb-3 nav-link">
          <span class="sw-done-icon feather icon-check-circle"></span>
          <span class="sw-icon fas fa-calendar-plus"></span>
          <?= lang('Dashboard.xin_quote_calendar'); ?>
        </a>
      </li>
    </ul>
  </div>
  <hr class="border-light m-0 mb-3">
<?php } ?>

<div class="card" style="border:1px solid #ccc; padding:20px; border-radius:10px; background:#f9f9f9;">
  <div style="display:flex; align-items:center; justify-content:space-between; cursor:pointer; user-select:none;" id="toggleWorklogHeader">
    <h4 style="margin:0; display:flex; align-items:center; gap:8px;">📊 Worklog Bulan Ini</h4>
    <button class="btn btn-sm btn-link text-secondary p-0" style="font-size:16px; text-decoration:none;" type="button">
      <i class="fas fa-chevron-up" id="toggleWorklogIcon" style="transition: transform 0.2s;"></i>
    </button>
  </div>

  <div id="worklogContent" style="margin-top:15px;">
    <?php if (!empty($staff_worklogs)): ?>
      <!-- Mode admin/super_user: tampilkan per staff -->
      <div class="row mt-2">
        <?php foreach ($staff_worklogs as $sw): ?>
          <?php
            $pct    = $sw['percent'];
            $done   = $sw['done'];
            $target = $sw['target'];
            $color  = $pct >= 100 ? '#28a745' : ($pct >= 60 ? '#fd7e14' : '#dc3545');
            $photo  = $sw['photo'];
            $fallback = 'https://ui-avatars.com/api/?name=' . urlencode($sw['name']) . '&background=random&color=fff&rounded=true';
            if (!$photo || $photo === 'default.png') {
                $imgSrc = $fallback;
            } elseif (str_starts_with($photo, 'http')) {
                $imgSrc = $photo;
            } else {
                $imgSrc = base_url('uploads/users/thumb/' . $photo);
            }
          ?>
          <div class="col-md-4 col-sm-6 mb-3">
            <div style="background:white; border:1px solid <?= $color ?>55; border-radius:10px; padding:12px;">
              <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
                <img src="<?= $imgSrc ?>"
                     onerror="this.onerror=null;this.src='<?= $fallback ?>'"
                     style="width:32px;height:32px;border-radius:50%;object-fit:cover;border:2px solid <?= $color ?>;">
                <div style="flex:1; min-width:0;">
                  <div style="font-weight:600; font-size:13px; color:#1e293b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= esc($sw['name']) ?></div>
                  <div style="font-size:11px; color:#64748b;"><?= $done ?> / <?= $target > 0 ? $target : '∞' ?> worklog</div>
                </div>
                <div style="font-weight:700; font-size:15px; color:<?= $color ?>; flex-shrink:0;"><?= $pct ?>%</div>
              </div>
              <div style="background:#e9ecef; border-radius:99px; height:7px; overflow:hidden;">
                <div style="width:<?= $pct ?>%; background:<?= $color ?>; height:100%; border-radius:99px;"></div>
              </div>
              <div style="margin-top:5px; font-size:11px; color:<?= $color ?>; text-align:right;">
                <?php if ($pct >= 100): ?>✅ Target tercapai
                <?php elseif ($target == 0): ?>⚠️ Belum ada target
                <?php else: ?>🎯 Kurang <?= max(0, $target - $done) ?> lagi
                <?php endif; ?>
              </div>
              <div style="margin-top:8px;">
                <button class="btn btn-sm btn-outline-primary w-100 btn-ai-summary"
                  style="font-size:11px; padding:3px 0; border-radius:6px;"
                  data-userid="<?= esc($sw['user_id']) ?>"
                  data-name="<?= esc($sw['name']) ?>"
                  data-done="<?= $done ?>"
                  data-target="<?= $target ?>"
                  data-pct="<?= $pct ?>">
                  <i class="feather icon-cpu" style="width:12px;height:12px;"></i> AI Summary
                </button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    <?php else: ?>
      <!-- Mode staff: tampilkan worklog diri sendiri -->
      <div style="margin-bottom:8px;">✅ <strong>Dikerjakan:</strong> <?= $completed_worklogs; ?></div>
      <div>🎯 <strong>Target Bulanan:</strong> <?= $target_worklogs; ?></div>
      <div style="margin-top:10px;">
        <progress value="<?= $completed_worklogs; ?>" max="<?= $target_worklogs; ?>" style="width:100%; height:20px;"></progress>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
  $(document).ready(function() {
    let isCollapsed = localStorage.getItem('worklog_collapsed') === 'true';
    if (isCollapsed) {
      $('#worklogContent').hide();
      $('#toggleWorklogIcon').css('transform', 'rotate(180deg)');
    }

    $('#toggleWorklogHeader').on('click', function() {
      $('#worklogContent').slideToggle(200, function() {
        let nowCollapsed = !$(this).is(':visible');
        localStorage.setItem('worklog_collapsed', nowCollapsed);
        if (nowCollapsed) {
          $('#toggleWorklogIcon').css('transform', 'rotate(180deg)');
        } else {
          $('#toggleWorklogIcon').css('transform', 'rotate(0deg)');
        }
      });
    });
  });
</script>

<!-- ═══════════════════════════════════════════════════
     FILTER PANEL — Premium Revamp
════════════════════════════════════════════════════ -->
<style>
.wl-filter-card {
  background: #fff;
  border: 1px solid #e8eaf0;
  border-radius: 14px;
  box-shadow: 0 2px 12px rgba(99,102,241,0.07);
  padding: 14px 20px;
  margin-bottom: 22px;
}
.wl-filter-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
  padding-bottom: 10px;
  border-bottom: 1px solid #f1f3f9;
}
.wl-filter-title {
  font-size: 13px;
  font-weight: 700;
  color: #1e293b;
  letter-spacing: .02em;
  display: flex;
  align-items: center;
  gap: 7px;
}
.wl-filter-title .dot {
  width: 8px; height: 8px;
  background: linear-gradient(135deg,#6366f1,#8b5cf6);
  border-radius: 50%;
  display: inline-block;
}
.wl-filter-body {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
}
/* Filter group: label + control */
.wl-filter-group {
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.wl-filter-label {
  font-size: 10px;
  font-weight: 600;
  color: #94a3b8;
  letter-spacing: .06em;
  text-transform: uppercase;
  padding-left: 2px;
}
.wl-select {
  height: 34px;
  border: 1.5px solid #e2e8f0;
  border-radius: 8px;
  font-size: 12.5px;
  color: #374151;
  padding: 0 28px 0 10px;
  background: #f8fafc;
  appearance: none;
  -webkit-appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' fill='none' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%236366f1' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 9px center;
  cursor: pointer;
  transition: border-color .15s, box-shadow .15s;
  min-width: 145px;
}
.wl-select:focus {
  outline: none;
  border-color: #6366f1;
  box-shadow: 0 0 0 3px rgba(99,102,241,.12);
  background-color: #fff;
}
/* Date range pill */
.wl-date-pill {
  display: flex;
  align-items: center;
  gap: 5px;
  height: 34px;
  background: #f8fafc;
  border: 1.5px solid #e2e8f0;
  border-radius: 8px;
  padding: 0 10px;
  transition: border-color .15s, box-shadow .15s;
}
.wl-date-pill:focus-within {
  border-color: #6366f1;
  box-shadow: 0 0 0 3px rgba(99,102,241,.12);
  background: #fff;
}
.wl-date-pill .cal-icon {
  color: #6366f1;
  font-size: 11px;
  flex-shrink: 0;
}
.wl-date-pill input[type="date"] {
  border: none;
  background: transparent;
  font-size: 12px;
  color: #374151;
  outline: none;
  width: 120px;
  cursor: pointer;
  padding: 0;
}
.wl-date-pill .sep {
  color: #cbd5e1;
  font-size: 12px;
  font-weight: 600;
  flex-shrink: 0;
  padding: 0 2px;
}
.wl-date-pill .clear-btn {
  background: none;
  border: none;
  color: #94a3b8;
  padding: 0;
  cursor: pointer;
  font-size: 12px;
  line-height: 1;
  flex-shrink: 0;
  transition: color .15s;
}
.wl-date-pill .clear-btn:hover { color: #ef4444; }
/* Search box */
.wl-search-wrap {
  display: flex;
  align-items: center;
  height: 34px;
  background: #f8fafc;
  border: 1.5px solid #e2e8f0;
  border-radius: 8px;
  padding: 0 10px;
  gap: 6px;
  transition: border-color .15s, box-shadow .15s;
}
.wl-search-wrap:focus-within {
  border-color: #6366f1;
  box-shadow: 0 0 0 3px rgba(99,102,241,.12);
  background: #fff;
}
.wl-search-wrap input {
  border: none;
  background: transparent;
  font-size: 12.5px;
  color: #374151;
  outline: none;
  width: 165px;
}
.wl-search-wrap input::placeholder { color: #94a3b8; }
.wl-search-wrap .search-icon { color: #94a3b8; font-size: 12px; }
/* Divider */
.wl-vdiv {
  width: 1px;
  height: 26px;
  background: #e8eaf0;
  flex-shrink: 0;
}
/* Create button revamp */
.wl-btn-create {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 34px;
  padding: 0 16px;
  border-radius: 8px;
  background: linear-gradient(135deg, #6366f1, #8b5cf6);
  color: #fff !important;
  font-size: 12.5px;
  font-weight: 600;
  border: none;
  text-decoration: none;
  white-space: nowrap;
  box-shadow: 0 2px 8px rgba(99,102,241,.3);
  transition: box-shadow .2s, transform .15s;
}
.wl-btn-create:hover {
  box-shadow: 0 4px 14px rgba(99,102,241,.45);
  transform: translateY(-1px);
  color: #fff !important;
  text-decoration: none;
}
/* Search submit btn */
.wl-btn-search {
  height: 34px;
  padding: 0 14px;
  border-radius: 8px;
  background: #6366f1;
  color: #fff;
  border: none;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 5px;
  transition: background .15s, box-shadow .15s;
  white-space: nowrap;
}
.wl-btn-search:hover { background: #5558e3; box-shadow: 0 2px 8px rgba(99,102,241,.3); }
.wl-btn-reset {
  height: 34px;
  width: 34px;
  border-radius: 8px;
  border: 1.5px solid #e2e8f0;
  background: #f8fafc;
  color: #94a3b8;
  font-size: 13px;
  display: flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  transition: border-color .15s, color .15s;
}
.wl-btn-reset:hover { border-color: #ef4444; color: #ef4444; }
/* Active filter badge */
.wl-active-filters {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
  margin-top: 8px;
  padding-top: 8px;
  border-top: 1px dashed #e8eaf0;
}
.wl-filter-chip {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  background: #ede9fe;
  color: #6366f1;
  font-size: 11px;
  font-weight: 600;
  border-radius: 99px;
  padding: 2px 10px 2px 8px;
}
</style>

<div class="row">
  <div class="col-12">
    <div class="wl-filter-card">

      <!-- Header -->
      <div class="wl-filter-header">
        <div class="wl-filter-title">
          <span class="dot"></span>
          <i class="fas fa-layer-group" style="color:#6366f1; font-size:13px;"></i>
          List All Work Log
        </div>
        <?php if (in_array('estimate3', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
          <a href="<?= site_url('erp/create-new-estimate') ?>" class="wl-btn-create">
            <i class="fas fa-plus" style="font-size:11px;"></i>
            <?= lang('Main.xin_create_new_estimate') ?>
          </a>
        <?php endif; ?>
      </div>

      <!-- Filter Controls -->
      <div class="wl-filter-body">

        <?php if ($user_info['user_type'] == 'super_user'): ?>
          <div class="wl-filter-group">
            <span class="wl-filter-label"><i class="fas fa-building" style="margin-right:3px;"></i>Company</span>
            <select id="company_select" class="wl-select">
              <option value="">Semua Company</option>
              <?php foreach ($companies as $c): ?>
                <option value="<?= $c['user_id'] ?>" <?= ($c['user_id'] == $selected_company_id) ? 'selected' : '' ?>>
                  <?= esc(trim($c['first_name'] . ' ' . $c['last_name'])) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <?php if ($user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user' || $has_view_dept): ?>

          <div class="wl-filter-group">
            <span class="wl-filter-label"><i class="fas fa-id-badge" style="margin-right:3px;"></i>Role</span>
            <select id="designation_select" class="wl-select">
              <option value="">Semua Role</option>
              <?php foreach ($designations as $des): ?>
                <option value="<?= $des['designation_id'] ?>" <?= ($des['designation_id'] == $selected_designation) ? "selected" : "" ?>>
                  <?= $des['designation_name'] ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="wl-filter-group">
            <span class="wl-filter-label"><i class="fas fa-user" style="margin-right:3px;"></i>Karyawan</span>
            <select id="employee_select" class="wl-select">
              <option value="">Semua Karyawan</option>
              <?php foreach ($employees as $emp): ?>
                <option value="<?= $emp['user_id'] ?>" <?= ($emp['user_id'] == $selected_employee) ? "selected" : "" ?>>
                  <?= esc(trim($emp['first_name'] . ' ' . $emp['last_name'])) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="wl-vdiv"></div>

          <!-- Date Range -->
          <div class="wl-filter-group">
            <span class="wl-filter-label"><i class="fas fa-calendar-alt" style="margin-right:3px;"></i>Rentang Tanggal</span>
            <div class="wl-date-pill">
              <i class="fas fa-calendar cal-icon"></i>
              <input type="date" id="date_from" value="<?= esc($date_from ?? '') ?>">
              <span class="sep">→</span>
              <input type="date" id="date_to" value="<?= esc($date_to ?? '') ?>">
              <button id="btn_clear_date" class="clear-btn" title="Hapus filter tanggal"
                style="<?= (empty($date_from) && empty($date_to)) ? 'display:none;' : '' ?>">
                <i class="fas fa-times-circle"></i>
              </button>
            </div>
          </div>

        <?php endif; ?>

        <div class="wl-vdiv"></div>

        <!-- Search -->
        <div class="wl-filter-group">
          <span class="wl-filter-label"><i class="fas fa-search" style="margin-right:3px;"></i>Cari</span>
          <form method="get" action="<?= site_url('erp/estimates-list') ?>" style="display:flex; align-items:center; gap:6px;">
            <?php if(!empty($selected_designation)): ?><input type="hidden" name="designation_id" value="<?= $selected_designation ?>"><?php endif; ?>
            <?php if(!empty($selected_employee)): ?><input type="hidden" name="employee_id" value="<?= $selected_employee ?>"><?php endif; ?>
            <?php if(!empty($date_from ?? '')): ?><input type="hidden" name="date_from" value="<?= esc($date_from) ?>"><?php endif; ?>
            <?php if(!empty($date_to ?? '')): ?><input type="hidden" name="date_to" value="<?= esc($date_to) ?>"><?php endif; ?>
            <div class="wl-search-wrap">
              <i class="fas fa-search search-icon"></i>
              <input type="text" name="search" value="<?= esc($search) ?>" placeholder="Cari nama, tanggal...">
            </div>
            <button class="wl-btn-search" type="submit">
              <i class="fas fa-search" style="font-size:11px;"></i> Search
            </button>
            <?php if (!empty($search)): ?>
              <a href="<?= site_url('erp/estimates-list') ?>" class="wl-btn-reset" title="Reset pencarian">
                <i class="fas fa-times"></i>
              </a>
            <?php endif; ?>
          </form>
        </div>

      </div><!-- /wl-filter-body -->

      <?php
        $hasActiveFilter = !empty($date_from) || !empty($date_to) || !empty($selected_designation) || !empty($selected_employee) || !empty($search);
      ?>
      <?php if ($hasActiveFilter): ?>
        <div class="wl-active-filters">
          <span style="font-size:11px; color:#94a3b8; font-weight:600;">Filter aktif:</span>
          <?php if (!empty($date_from) || !empty($date_to)): ?>
            <span class="wl-filter-chip">
              <i class="fas fa-calendar-alt"></i>
              <?= esc($date_from ?? '...') ?> → <?= esc($date_to ?? '...') ?>
            </span>
          <?php endif; ?>
          <?php if (!empty($selected_designation)): ?>
            <?php $des_label = ''; foreach($designations as $d) { if($d['designation_id'] == $selected_designation) $des_label = $d['designation_name']; } ?>
            <span class="wl-filter-chip"><i class="fas fa-id-badge"></i> <?= esc($des_label) ?></span>
          <?php endif; ?>
          <?php if (!empty($selected_employee)): ?>
            <?php $emp_label = ''; foreach($employees as $e) { if($e['user_id'] == $selected_employee) $emp_label = trim($e['first_name'].' '.$e['last_name']); } ?>
            <span class="wl-filter-chip"><i class="fas fa-user"></i> <?= esc($emp_label) ?></span>
          <?php endif; ?>
          <?php if (!empty($search)): ?>
            <span class="wl-filter-chip"><i class="fas fa-search"></i> "<?= esc($search) ?>"</span>
          <?php endif; ?>
          <a href="<?= site_url('erp/estimates-list') ?>" style="font-size:11px; color:#ef4444; font-weight:600; text-decoration:none; margin-left:4px;">
            <i class="fas fa-times-circle"></i> Reset semua
          </a>
        </div>
      <?php endif; ?>

    </div><!-- /wl-filter-card -->
  </div>
</div>

<div class="row">

  <div class="container-fluid">
    <div class="row">
      <?php foreach ($get_invoices as $r): ?>
        <?php
        $invoice_date = isset($r['estimate_date']) ? date('d-m-Y', strtotime($r['estimate_date'])) : '--';
        $client_info = $UsersModel->where('user_id', $r['client_id'])->first();
        $client_name = ($client_info) ? trim($client_info['first_name'] . ' ' . $client_info['last_name']) : lang('Main.xin_client_not_found');
        
        // Status Logic
        if ($r['status'] == 1) {
            $status = '<span class="badge badge-light-success">Invoiced</span>';
        } elseif ($r['status'] == 2) {
            $status = '<span class="badge badge-light-danger">Cancelled</span>';
        } else {
            $status = '<span class="badge badge-light-primary">Estimated</span>';
        }
        ?>
        <div class="col-lg-4 col-md-12">
          <div class="card card-border-c-blue">
            <div class="card-body">
              <div class="mb-0">
                <h5 class="d-inline-block m-b-10"><?= htmlspecialchars($client_name); ?></h5>
                <div class="float-right"><?= $status; ?></div>
              </div>
              <div class="m-t-0">
                <div class="task-list-table">
                  <p class="task-due"><strong class="label label-primary" style="font-size: 25px; padding: 2px 6px;"><?= $invoice_date; ?></strong></p>
                </div>
                <!-- Badge worklog hari ini -->
                <?php
                  $totalCount  = $today_worklogs[$r['estimate_id']] ?? 0;
                  $badgeColor  = $totalCount >= 7 ? '#22c55e' : ($totalCount >= 3 ? '#f59e0b' : '#94a3b8');
                  $badgeBg     = $totalCount >= 7 ? '#f0fdf4' : ($totalCount >= 3 ? '#fffbeb' : '#f8fafc');
                  $badgeBorder = $totalCount >= 7 ? '#bbf7d0' : ($totalCount >= 3 ? '#fde68a' : '#e2e8f0');
                ?>
                <div style="display:inline-flex;align-items:center;gap:6px;
                            background:<?= $badgeBg ?>;
                            border:1.5px solid <?= $badgeBorder ?>;
                            border-radius:10px;padding:6px 10px;min-width:72px;"
                     title="Total <?= $totalCount ?> item worklog">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="<?= $badgeColor ?>" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
                  </svg>
                  <div>
                    <div style="font-size:18px;font-weight:800;color:<?= $badgeColor ?>;line-height:1;"><?= $totalCount ?></div>
                    <div style="font-size:9px;color:#94a3b8;font-weight:600;letter-spacing:.03em;white-space:nowrap;">WORKLOG</div>
                  </div>
                </div>

              <div class="task-board m-0 float-right">
                  <a href="<?= site_url('erp/estimate-detail/' . uencode($r['estimate_id'])); ?>" class="btn btn-primary"><i class="fas fa-eye m-0"></i></a>
                  
                  <div class="dropdown-secondary dropdown d-inline">
                    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown"><i class="fas fa-bars"></i></button>
                    <div class="dropdown-menu dropdown-menu-right">
                      
                      <?php if ($r['status'] == 0 && (in_array('estimate4', staff_role_resource()) || $user_info['user_type'] == 'company')): ?>
                        <a class="dropdown-item" href="<?= site_url('erp/edit-estimate/' . uencode($r['estimate_id'])); ?>">
                            <i class="fas fa-edit mr-2"></i> <?= lang('Main.xin_edit_estimate'); ?>
                        </a>
                      <?php endif; ?>

                      <a class="dropdown-item" href="<?= site_url('erp/print-estimate/' . uencode($r['estimate_id'])); ?>">
                          <i class="fas fa-download mr-2"></i> Download
                      </a>
                      
                      <a class="dropdown-item delete" href="#!" data-toggle="modal" data-target=".delete-modal" data-record-id="<?= uencode($r['estimate_id']); ?>">
                          <i class="feather icon-trash-2"></i> Remove
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php if (isset($pager)): ?>
  <div class="d-flex justify-content-center mt-3"><?= $pager->links('default', 'bootstrap_full'); ?></div>
<?php endif; ?>
</div>
<hr>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
  $(document).ready(function() {
    $('#company_select').select2({ placeholder: 'Pilih Company', allowClear: true });
    $('#designation_select').select2({ placeholder: 'Filter by Role', allowClear: true });
    $('#employee_select').select2({ placeholder: 'Filter by Employee', allowClear: true });

    // Super user: pilih company → reload
    $('#company_select').on('change', function() {
      let url = new URL(window.location.href);
      if ($(this).val()) {
        url.searchParams.set('company_id', $(this).val());
      } else {
        url.searchParams.delete('company_id');
      }
      url.searchParams.delete('designation_id');
      url.searchParams.delete('employee_id');
      window.location.href = url.toString();
    });
    
    // Auto-Reload when Role is changed
    $('#designation_select').on('change', function() {
      let url = new URL(window.location.href);
      if ($(this).val()) {
        url.searchParams.set('designation_id', $(this).val());
      } else {
        url.searchParams.delete('designation_id');
      }
      url.searchParams.delete('employee_id');
      window.location.href = url.toString();
    });

    // Auto-Reload when Employee is changed
    $('#employee_select').on('change', function() {
      let url = new URL(window.location.href);
      if ($(this).val()) {
        url.searchParams.set('employee_id', $(this).val());
      } else {
        url.searchParams.delete('employee_id');
      }
      window.location.href = url.toString();
    });

    // Filter by Date Range
    function applyDateFilter() {
      let from = $('#date_from').val();
      let to   = $('#date_to').val();
      let url  = new URL(window.location.href);
      if (from) {
        url.searchParams.set('date_from', from);
      } else {
        url.searchParams.delete('date_from');
      }
      if (to) {
        url.searchParams.set('date_to', to);
      } else {
        url.searchParams.delete('date_to');
      }
      window.location.href = url.toString();
    }

    // Apply on change (both fields)
    $('#date_from').on('change', function() {
      // If date_to is not set, default to same day
      if (!$('#date_to').val() && $(this).val()) {
        $('#date_to').val($(this).val());
      }
      applyDateFilter();
    });

    $('#date_to').on('change', function() {
      applyDateFilter();
    });

    // Clear date filter
    $('#btn_clear_date').on('click', function() {
      $('#date_from').val('');
      $('#date_to').val('');
      applyDateFilter();
    });

    // Show/hide clear button
    if ($('#date_from').val() || $('#date_to').val()) {
      $('#btn_clear_date').show();
    }
  });
</script>

<!-- ══ AI WORKLOG SUMMARY MODAL ══════════════════════════════════ -->
<div class="modal fade" id="aiSummaryModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" style="border-radius:12px; overflow:hidden;">
      <div class="modal-header" style="background:linear-gradient(135deg,#1e293b,#334155); color:white; border:none;">
        <div>
          <h5 class="modal-title mb-0" id="aiSummaryName" style="color:#ffffff; font-weight:700;">AI Worklog Summary</h5>
          <small id="aiSummarySubtitle" style="opacity:0.7;"></small>
        </div>
        <button type="button" class="close" data-dismiss="modal" style="color:white;opacity:0.8;"><span>&times;</span></button>
      </div>
      <div class="modal-body p-0">
        <!-- Loading state -->
        <div id="aiSummaryLoading" class="text-center py-5">
          <div class="spinner-border text-primary mb-3" style="width:2.5rem;height:2.5rem;"></div>
          <p class="text-muted mb-1">Menganalisis data worklog...</p>
          <small class="text-muted">AI sedang membaca tren performa</small>
        </div>
        <!-- Result -->
        <div id="aiSummaryResult" style="display:none;">
          <!-- Chart harian -->
          <div class="p-3 pb-0">
            <canvas id="aiWorklogChart" height="80"></canvas>
          </div>
          <!-- AI Analysis -->
          <div class="p-4 pt-3">
            <div style="background:#f8fafc; border-radius:8px; padding:14px; border-left:4px solid #6366f1;">
              <div style="font-size:12px; color:#6366f1; font-weight:600; margin-bottom:6px;">
                <i class="feather icon-cpu mr-1"></i>ANALISIS AI
              </div>
              <div id="aiSummaryText" style="font-size:13px; line-height:1.7; color:#1e293b; white-space:pre-wrap;"></div>
            </div>
          </div>
          <!-- Stat pills -->
          <div class="px-4 pb-4 d-flex gap-2 flex-wrap" id="aiStatPills"></div>
        </div>
        <!-- Error state -->
        <div id="aiSummaryError" style="display:none;" class="text-center py-4">
          <i class="feather icon-alert-circle text-danger" style="font-size:2rem;"></i>
          <p class="text-danger mt-2 mb-0" id="aiSummaryErrorMsg"></p>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Load Chart.js jika belum ada
if (typeof Chart === 'undefined') {
  var s = document.createElement('script');
  s.src = 'https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js';
  document.head.appendChild(s);
}

var aiChart = null;

$(document).on('click', '.btn-ai-summary', function() {
  var userId  = $(this).data('userid');
  var name    = $(this).data('name');
  var done    = $(this).data('done');
  var target  = $(this).data('target');
  var pct     = $(this).data('pct');

  // Reset modal
  $('#aiSummaryName').text(name);
  $('#aiSummarySubtitle').text('Tren worklog 6 bulan terakhir');
  $('#aiSummaryLoading').show();
  $('#aiSummaryResult').hide();
  $('#aiSummaryError').hide();
  $('#aiSummaryModal').modal('show');

  // Destroy chart lama
  if (aiChart) { aiChart.destroy(); aiChart = null; }

  $.ajax({
    url: '<?= site_url('erp/estimates/worklog_ai_summary') ?>',
    type: 'POST',
    data: {
      user_id: userId,
      csrf_token: '<?= csrf_hash() ?>'
    },
    dataType: 'json',
    success: function(res) {
      $('#aiSummaryLoading').hide();
      if (res.error) {
        $('#aiSummaryErrorMsg').text(res.error);
        $('#aiSummaryError').show();
        return;
      }

      // Render chart
      var daily = res.daily || [];
      if (daily.length > 0) {
        var ctx = document.getElementById('aiWorklogChart').getContext('2d');
        var labels = daily.map(function(d){ return d.date; });
        var vals   = daily.map(function(d){ return d.count; });
        var bgColors = vals.map(function(v,i){
          if (i === 0) return 'rgba(99,102,241,0.7)';
          return v > vals[i-1] ? 'rgba(34,197,94,0.7)' : (v < vals[i-1] ? 'rgba(239,68,68,0.7)' : 'rgba(148,163,184,0.7)');
        });
        aiChart = new Chart(ctx, {
          type: 'bar',
          data: {
            labels: labels,
            datasets: [{
              label: 'Worklog per hari',
              data: vals,
              backgroundColor: bgColors,
              borderRadius: 5,
            }]
          },
          options: {
            plugins: { legend: { display: false } },
            scales: {
              y: { beginAtZero: true, ticks: { stepSize: 1 } },
              x: { ticks: { font: { size: 10 } } }
            }
          }
        });
      }

      // Render stat pills
      var pills = '';
      if (res.stats) {
        var s = res.stats;
        pills += '<span class="badge badge-light-primary mr-1 mb-1" style="font-size:11px;">📈 Tren: ' + (s.trend || '-') + '</span>';
        pills += '<span class="badge badge-light-success mr-1 mb-1" style="font-size:11px;">⬆️ Terbaik: ' + (s.best_month || '-') + ' (' + (s.max_month || 0) + ')</span>';
        pills += '<span class="badge badge-light-danger mr-1 mb-1" style="font-size:11px;">⬇️ Terlemah: ' + (s.worst_month || '-') + ' (' + (s.min_month || 0) + ')</span>';
        pills += '<span class="badge badge-light-secondary mr-1 mb-1" style="font-size:11px;">📊 Rata-rata: ' + (s.avg || 0) + ' / bulan</span>';
        pills += '<span class="badge badge-light-info mr-1 mb-1" style="font-size:11px;">📅 Bulan aktif: ' + (s.active_months || 0) + ' / 6</span>';
      }
      $('#aiStatPills').html(pills);

      // AI text
      var raw = res.analysis || 'Tidak ada analisis.';
      // Render **bold** dan baris baru
      var html = raw
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/\n/g, '<br>');
      $('#aiSummaryText').html(html);
      $('#aiSummaryResult').show();
    },
    error: function() {
      $('#aiSummaryLoading').hide();
      $('#aiSummaryErrorMsg').text('Gagal menghubungi server. Coba lagi.');
      $('#aiSummaryError').show();
    }
  });
});
</script>
