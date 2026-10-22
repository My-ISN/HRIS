<?php
use App\Models\UsersModel;

$db_ci = \Config\Database::connect();
$session = \Config\Services::session();
$usession = $session->get('sup_username');

if (!empty($usession['sup_user_id'])) {
    $UsersModel = new UsersModel();
    $current_user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    $user_type = $current_user['user_type'] ?? '';
    $user_role_id = $current_user['user_role_id'] ?? 0;
    
    // Check Super Admin / Company permission
    $is_admin = ($user_type === 'company' || $user_type === 'super_user' || $user_type === 'superadmin' || $user_type === 'super_admin' || ($user_type === 'staff' && $user_role_id == 1));

    if ($is_admin) {
        // 1. Query Pending Ide Kreatif (status = 0)
        $pending_ideas = [];
        try {
            $q_idea = $db_ci->query("
                SELECT c.*, u.first_name, u.last_name, u.profile_photo, d.department_name
                FROM ci_complaints c
                LEFT JOIN ci_erp_users u ON c.complaint_from = u.user_id
                LEFT JOIN ci_erp_users_details sd ON u.user_id = sd.user_id
                LEFT JOIN ci_departments d ON sd.department_id = d.department_id
                WHERE c.status = 0
                ORDER BY c.complaint_id DESC LIMIT 30
            ");
            if ($q_idea && is_object($q_idea) && method_exists($q_idea, 'getResultArray')) {
                $pending_ideas = $q_idea->getResultArray() ?: [];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error fetching pending ideas: ' . $e->getMessage());
            $pending_ideas = [];
        }

        // 3. Query Pending Absensi Manual (status = 0 and keterangan IS NOT NULL)
        $pending_attendance = [];
        try {
            $q_att = $db_ci->query("
                SELECT t.*, u.first_name, u.last_name, u.profile_photo, d.department_name
                FROM ci_timesheet t
                LEFT JOIN ci_erp_users u ON t.employee_id = u.user_id
                LEFT JOIN ci_erp_users_details sd ON u.user_id = sd.user_id
                LEFT JOIN ci_departments d ON sd.department_id = d.department_id
                WHERE t.status = 0 AND t.keterangan IS NOT NULL
                ORDER BY t.time_attendance_id DESC LIMIT 30
            ");
            if ($q_att && is_object($q_att) && method_exists($q_att, 'getResultArray')) {
                $pending_attendance = $q_att->getResultArray() ?: [];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error fetching pending attendance: ' . $e->getMessage());
            $pending_attendance = [];
        }

        // 4. Query Pending Peminjaman Barang / Borrowing Goods (status = 0)
        $pending_borrowings = [];
        try {
            $q_bor = $db_ci->query("
                SELECT b.*, u.first_name, u.last_name, u.profile_photo, a.name as asset_name, a.company_asset_code, d.department_name
                FROM ci_erp_asset_borrowing b
                LEFT JOIN ci_erp_users u ON b.employee_id = u.user_id
                LEFT JOIN ci_assets a ON b.asset_id = a.assets_id
                LEFT JOIN ci_erp_users_details sd ON u.user_id = sd.user_id
                LEFT JOIN ci_departments d ON sd.department_id = d.department_id
                WHERE b.status = 0
                ORDER BY b.borrowing_id DESC LIMIT 30
            ");
            if ($q_bor && is_object($q_bor) && method_exists($q_bor, 'getResultArray')) {
                $pending_borrowings = $q_bor->getResultArray() ?: [];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error fetching pending borrowings: ' . $e->getMessage());
            $pending_borrowings = [];
        }

        // 5. Query Pending Cuti / Leave Applications (status = 1)
        $pending_leaves = [];
        try {
            $q_lev = $db_ci->query("
                SELECT l.*, u.first_name, u.last_name, u.profile_photo, ct.category_name as leave_type_name, d.department_name
                FROM ci_leave_applications l
                LEFT JOIN ci_erp_users u ON l.employee_id = u.user_id
                LEFT JOIN ci_erp_constants ct ON l.leave_type_id = ct.constants_id
                LEFT JOIN ci_erp_users_details sd ON u.user_id = sd.user_id
                LEFT JOIN ci_departments d ON sd.department_id = d.department_id
                WHERE l.status = 1
                ORDER BY l.leave_id DESC LIMIT 30
            ");
            if ($q_lev && is_object($q_lev) && method_exists($q_lev, 'getResultArray')) {
                $pending_leaves = $q_lev->getResultArray() ?: [];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error fetching pending leaves: ' . $e->getMessage());
            $pending_leaves = [];
        }

        // 6. Query Pending Reimbursements (status = 0)
        $pending_reimbursements = [];
        try {
            $q_reim = $db_ci->query("
                SELECT r.*, u.first_name, u.last_name, u.profile_photo, d.department_name
                FROM ci_reimbursement_requests r
                LEFT JOIN ci_erp_users u ON r.employee_id = u.user_id
                LEFT JOIN ci_erp_users_details sd ON u.user_id = sd.user_id
                LEFT JOIN ci_departments d ON sd.department_id = d.department_id
                WHERE r.status = 0
                ORDER BY r.reimbursement_id DESC LIMIT 30
            ");
            if ($q_reim && is_object($q_reim) && method_exists($q_reim, 'getResultArray')) {
                $pending_reimbursements = $q_reim->getResultArray() ?: [];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error fetching pending reimbursements: ' . $e->getMessage());
            $pending_reimbursements = [];
        }

        // 7. Query Pending Penarikan Komisi Referral (status = 'pending')
        $pending_payouts = [];
        try {
            $q_payout = $db_ci->query("
                SELECT p.*, u.first_name, u.last_name, u.profile_photo, r.referral_code, r.name as referrer_name
                FROM ci_commission_payouts p
                LEFT JOIN ci_erp_users u ON p.user_id = u.user_id
                LEFT JOIN ci_referrers r ON p.referrer_id = r.id
                WHERE p.status = 'pending'
                ORDER BY p.id DESC LIMIT 30
            ");
            if ($q_payout && is_object($q_payout) && method_exists($q_payout, 'getResultArray')) {
                $pending_payouts = $q_payout->getResultArray() ?: [];
            }
        } catch (\Throwable $e) {
            $pending_payouts = [];
        }

        $cnt_idea   = count($pending_ideas);
        $cnt_att    = count($pending_attendance);
        $cnt_bor    = count($pending_borrowings);
        $cnt_lev    = count($pending_leaves);
        $cnt_reim   = count($pending_reimbursements);
        $cnt_payout = count($pending_payouts);
        $total_pending = $cnt_idea + $cnt_att + $cnt_bor + $cnt_lev + $cnt_reim + $cnt_payout;

        // Tentukan tab aktif pertama: prioritas tab yang memiliki data > 0
        $active_tab = 'idea';
        if ($cnt_idea > 0) {
            $active_tab = 'idea';
        } elseif ($cnt_att > 0) {
            $active_tab = 'att';
        } elseif ($cnt_bor > 0) {
            $active_tab = 'bor';
        } elseif ($cnt_lev > 0) {
            $active_tab = 'lev';
        } elseif ($cnt_reim > 0) {
            $active_tab = 'reim';
        } elseif ($cnt_payout > 0) {
            $active_tab = 'payout';
        }
?>

<!-- ═══════════════════════════════════════════════════════════════════ -->
<!-- UNIFIED APPROVAL HUB: PUSAT PERSETUJUAN SUPER ADMIN DI PALING ATAS -->
<!-- ═══════════════════════════════════════════════════════════════════ -->
<div class="row mb-4" id="unified_approval_hub_wrapper">
  <div class="col-12">
    <div class="card" style="border-radius:16px; border:1.5px solid #e2e8f0; box-shadow:0 4px 20px -3px rgba(0,0,0,0.05); background:#ffffff;">
      
      <!-- Card Header -->
      <div class="card-header bg-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between" style="border-bottom:1px solid #f1f5f9; border-radius:16px 16px 0 0; gap:12px;">
        <div class="d-flex align-items-center">
          <div style="width:36px; height:36px; border-radius:10px; background:#eff6ff; color:#3b82f6; display:flex; align-items:center; justify-content:center; margin-right:12px; font-size:17px;">
            <i class="feather icon-check-square"></i>
          </div>
          <div>
            <h5 class="mb-0" style="font-weight:700; color:#1e293b; font-size:15px; letter-spacing:0.3px;">Pusat Persetujuan Super Admin (Approval Hub)</h5>
            <small class="text-muted">Kelola persetujuan ide kreatif, absensi manual, peminjaman barang, cuti staf, reimbursement, dan agen AI</small>
          </div>
        </div>
        <div>
          <span class="badge <?= $total_pending > 0 ? 'badge-warning' : 'badge-light-success' ?>" id="hub_total_badge" style="font-size:12px; border-radius:20px; font-weight:700; padding:6px 14px;">
            <span id="hub_total_count"><?= $total_pending ?></span> Menunggu Persetujuan
          </span>
        </div>
      </div>

      <!-- Tab Navigation Navigation Header -->
      <div class="px-4 pt-3 pb-0" style="background:#f8fafc; border-bottom:1px solid #edf2f7;">
        <ul class="nav nav-pills" id="approvalTabs" role="tablist" style="gap:8px;">

          <!-- Tab 1: Ide Kreatif -->
          <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'idea' ? 'active' : '' ?>" id="tab-idea-link" data-toggle="pill" href="#tab-idea" role="tab" aria-controls="tab-idea" aria-selected="<?= $active_tab === 'idea' ? 'true' : 'false' ?>" style="border-radius:10px; font-size:13px; font-weight:600; padding:8px 16px; display:flex; align-items:center; gap:8px;">
              <i class="feather icon-zap"></i> Ide Kreatif
              <span class="badge badge-pill <?= $cnt_idea > 0 ? 'badge-warning' : 'badge-light text-muted' ?>" id="badge_count_idea"><?= $cnt_idea ?></span>
            </a>
          </li>

          <!-- Tab 3: Absensi Manual -->
          <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'att' ? 'active' : '' ?>" id="tab-att-link" data-toggle="pill" href="#tab-att" role="tab" aria-controls="tab-att" aria-selected="<?= $active_tab === 'att' ? 'true' : 'false' ?>" style="border-radius:10px; font-size:13px; font-weight:600; padding:8px 16px; display:flex; align-items:center; gap:8px;">
              <i class="feather icon-clock"></i> Absensi Manual
              <span class="badge badge-pill <?= $cnt_att > 0 ? 'badge-info' : 'badge-light text-muted' ?>" id="badge_count_att"><?= $cnt_att ?></span>
            </a>
          </li>

          <!-- Tab 4: Peminjaman Barang -->
          <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'bor' ? 'active' : '' ?>" id="tab-bor-link" data-toggle="pill" href="#tab-bor" role="tab" aria-controls="tab-bor" aria-selected="<?= $active_tab === 'bor' ? 'true' : 'false' ?>" style="border-radius:10px; font-size:13px; font-weight:600; padding:8px 16px; display:flex; align-items:center; gap:8px;">
              <i class="feather icon-package"></i> Peminjaman Barang
              <span class="badge badge-pill <?= $cnt_bor > 0 ? 'badge-success' : 'badge-light text-muted' ?>" id="badge_count_bor"><?= $cnt_bor ?></span>
            </a>
          </li>

          <!-- Tab 5: Pengajuan Cuti -->
          <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'lev' ? 'active' : '' ?>" id="tab-lev-link" data-toggle="pill" href="#tab-lev" role="tab" aria-controls="tab-lev" aria-selected="<?= $active_tab === 'lev' ? 'true' : 'false' ?>" style="border-radius:10px; font-size:13px; font-weight:600; padding:8px 16px; display:flex; align-items:center; gap:8px;">
              <i class="feather icon-calendar"></i> Pengajuan Cuti
              <span class="badge badge-pill <?= $cnt_lev > 0 ? 'badge-secondary' : 'badge-light text-muted' ?>" id="badge_count_lev"><?= $cnt_lev ?></span>
            </a>
          </li>

          <!-- Tab 6: Pengajuan Reimburse -->
          <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'reim' ? 'active' : '' ?>" id="tab-reim-link" data-toggle="pill" href="#tab-reim" role="tab" aria-controls="tab-reim" aria-selected="<?= $active_tab === 'reim' ? 'true' : 'false' ?>" style="border-radius:10px; font-size:13px; font-weight:600; padding:8px 16px; display:flex; align-items:center; gap:8px;">
              <i class="feather icon-credit-card"></i> Reimburse
              <span class="badge badge-pill <?= $cnt_reim > 0 ? 'badge-info' : 'badge-light text-muted' ?>" id="badge_count_reim"><?= $cnt_reim ?></span>
            </a>
          </li>

          <!-- Tab 8: Penarikan Komisi Referral -->
          <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'payout' ? 'active' : '' ?>" id="tab-payout-link" data-toggle="pill" href="#tab-payout" role="tab" aria-controls="tab-payout" aria-selected="<?= $active_tab === 'payout' ? 'true' : 'false' ?>" style="border-radius:10px; font-size:13px; font-weight:600; padding:8px 16px; display:flex; align-items:center; gap:8px;">
              <i class="feather icon-dollar-sign"></i> Penarikan Komisi
              <span class="badge badge-pill <?= $cnt_payout > 0 ? 'badge-warning' : 'badge-light text-muted' ?>" id="badge_count_payout"><?= $cnt_payout ?></span>
            </a>
          </li>

          <!-- Tab 7: Persetujuan Agen AI (ISKOM AI-OS di VPS) -->
          <li class="nav-item" role="presentation">
            <a class="nav-link" id="tab-agent-link" data-toggle="pill" href="#tab-agent" role="tab" aria-controls="tab-agent" aria-selected="false" style="border-radius:10px; font-size:13px; font-weight:600; padding:8px 16px; display:flex; align-items:center; gap:8px;">
              <i class="feather icon-cpu"></i> Persetujuan Agen AI
              <span class="badge badge-pill badge-light text-muted" id="badge_count_agent">…</span>
            </a>
          </li>

        </ul>
      </div>

      <!-- Card Body: Tab Content Panes -->
      <div class="card-body p-0">
        <div class="tab-content" id="approvalTabsContent">

          <!-- ═══════════════════════════════════════════════ -->
          <!-- TAB 1: IDE KREATIF STAF                         -->
          <!-- ═══════════════════════════════════════════════ -->
          <div class="tab-pane fade <?= $active_tab === 'idea' ? 'show active' : '' ?>" id="tab-idea" role="tabpanel" aria-labelledby="tab-idea-link">
            
            <div id="empty_state_idea" class="text-center py-5 text-muted <?= $cnt_idea > 0 ? 'd-none' : '' ?>">
              <i class="feather icon-check-circle text-success" style="font-size:32px; display:block; margin-bottom:8px;"></i>
              <div style="font-weight:600; font-size:14px; color:#334155;">Semua Ide Kreatif Telah Diproses!</div>
              <small class="text-muted">Tidak ada ide kreatif staf yang berstatus pending.</small>
            </div>

            <div class="table-responsive <?= $cnt_idea == 0 ? 'd-none' : '' ?>" id="table_wrapper_idea" style="max-height:360px; overflow-y:auto;">
              <table class="table table-hover align-middle mb-0" style="font-size:13px;">
                <thead class="bg-light" style="position:sticky; top:0; z-index:2; border-bottom:1.5px solid #e2e8f0;">
                  <tr>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:220px;">Staf Pengusul</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Judul & Uraian Ide</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:140px;">Tanggal Usulan</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:170px; text-align:center;">Aksi Persetujuan</th>
                  </tr>
                </thead>
                <tbody id="tbody_idea">
                  <?php foreach ($pending_ideas as $item): 
                    $photo = !empty($item['profile_photo']) ? base_url('uploads/users/thumb/' . $item['profile_photo']) : base_url('assets/images/user/avatar-1.jpg');
                    $name = esc($item['first_name'] . ' ' . $item['last_name']);
                  ?>
                  <tr id="row_idea_<?= $item['complaint_id'] ?>">
                    <td style="padding:12px 18px;">
                      <div class="d-flex align-items-center">
                        <img src="<?= $photo ?>" alt="avatar" class="rounded-circle mr-2" style="width:34px; height:34px; object-fit:cover; border:1px solid #cbd5e1;" onerror="this.src='<?= base_url('assets/images/user/avatar-1.jpg') ?>'">
                        <div>
                          <div style="font-weight:700; color:#1e293b;"><?= $name ?></div>
                          <small class="text-muted"><?= esc($item['department_name'] ?? 'Staff') ?></small>
                        </div>
                      </div>
                    </td>
                    <td style="padding:12px 18px;">
                      <div style="font-weight:700; color:#1e293b; margin-bottom:2px;"><?= esc($item['title']) ?></div>
                      <div style="color:#64748b; font-size:12px; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
                        <?= strip_tags($item['description']) ?>
                      </div>
                    </td>
                    <td style="padding:12px 18px; color:#64748b; font-size:12px;">
                      <?= date('d M Y', strtotime($item['created_at'])) ?>
                    </td>
                    <td style="padding:12px 18px; text-align:center;">
                      <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-success waves-effect btn-acc-idea" data-id="<?= $item['complaint_id'] ?>" data-title="<?= esc($item['title']) ?>" style="border-radius:6px 0 0 6px; font-size:11px; font-weight:700; padding:5px 11px;">
                          <i class="feather icon-check mr-1"></i> ACC
                        </button>
                        <button type="button" class="btn btn-sm btn-danger waves-effect btn-tolak-idea" data-id="<?= $item['complaint_id'] ?>" data-title="<?= esc($item['title']) ?>" style="border-radius:0 6px 6px 0; font-size:11px; font-weight:700; padding:5px 11px;">
                          <i class="feather icon-x mr-1"></i> Tolak
                        </button>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div id="pagination_idea"></div>

          </div>

          <!-- ═══════════════════════════════════════════════ -->
          <!-- TAB 3: ABSENSI MANUAL                           -->
          <!-- ═══════════════════════════════════════════════ -->
          <div class="tab-pane fade <?= $active_tab === 'att' ? 'show active' : '' ?>" id="tab-att" role="tabpanel" aria-labelledby="tab-att-link">
            
            <div id="empty_state_att" class="text-center py-5 text-muted <?= $cnt_att > 0 ? 'd-none' : '' ?>">
              <i class="feather icon-check-circle text-success" style="font-size:32px; display:block; margin-bottom:8px;"></i>
              <div style="font-weight:600; font-size:14px; color:#334155;">Semua Pengajuan Absensi Manual Telah Diproses!</div>
              <small class="text-muted">Tidak ada pengajuan absensi manual staf yang pending.</small>
            </div>

            <div class="table-responsive <?= $cnt_att == 0 ? 'd-none' : '' ?>" id="table_wrapper_att" style="max-height:360px; overflow-y:auto;">
              <table class="table table-hover align-middle mb-0" style="font-size:13px;">
                <thead class="bg-light" style="position:sticky; top:0; z-index:2; border-bottom:1.5px solid #e2e8f0;">
                  <tr>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:220px;">Staf</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:130px;">Tanggal Absen</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:170px;">Jam Kerja</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Keterangan / Alasan</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:170px; text-align:center;">Aksi Persetujuan</th>
                  </tr>
                </thead>
                <tbody id="tbody_att">
                  <?php foreach ($pending_attendance as $item): 
                    $photo = !empty($item['profile_photo']) ? base_url('uploads/users/thumb/' . $item['profile_photo']) : base_url('assets/images/user/avatar-1.jpg');
                    $name = esc($item['first_name'] . ' ' . $item['last_name']);
                    $token_att = uencode($item['time_attendance_id']);
                  ?>
                  <tr id="row_att_<?= $item['time_attendance_id'] ?>">
                    <td style="padding:12px 18px;">
                      <div class="d-flex align-items-center">
                        <img src="<?= $photo ?>" alt="avatar" class="rounded-circle mr-2" style="width:34px; height:34px; object-fit:cover; border:1px solid #cbd5e1;" onerror="this.src='<?= base_url('assets/images/user/avatar-1.jpg') ?>'">
                        <div>
                          <div style="font-weight:700; color:#1e293b;"><?= $name ?></div>
                          <small class="text-muted"><?= esc($item['department_name'] ?? 'Staff') ?></small>
                        </div>
                      </div>
                    </td>
                    <td style="padding:12px 18px; font-weight:600; color:#334155;">
                      <?= date('d M Y', strtotime($item['attendance_date'])) ?>
                    </td>
                    <td style="padding:12px 18px; color:#475569; font-size:12px;">
                      <div><span class="text-success font-weight-bold">In:</span> <?= esc($item['clock_in']) ?></div>
                      <div><span class="text-danger font-weight-bold">Out:</span> <?= !empty($item['clock_out']) ? esc($item['clock_out']) : '-' ?></div>
                    </td>
                    <td style="padding:12px 18px; color:#475569;">
                      <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:6px 10px; font-size:12px;">
                        <?= esc($item['keterangan']) ?>
                      </div>
                    </td>
                    <td style="padding:12px 18px; text-align:center;">
                      <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-success waves-effect btn-acc-att" data-id="<?= $token_att ?>" data-row-id="<?= $item['time_attendance_id'] ?>" style="border-radius:6px 0 0 6px; font-size:11px; font-weight:700; padding:5px 11px;">
                          <i class="feather icon-check mr-1"></i> ACC
                        </button>
                        <button type="button" class="btn btn-sm btn-danger waves-effect btn-tolak-att" data-id="<?= $token_att ?>" data-row-id="<?= $item['time_attendance_id'] ?>" style="border-radius:0 6px 6px 0; font-size:11px; font-weight:700; padding:5px 11px;">
                          <i class="feather icon-x mr-1"></i> Tolak
                        </button>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div id="pagination_att"></div>

          </div>

          <!-- ═══════════════════════════════════════════════ -->
          <!-- TAB 4: PEMINJAMAN BARANG (BORROWING GOODS)      -->
          <!-- ═══════════════════════════════════════════════ -->
          <div class="tab-pane fade <?= $active_tab === 'bor' ? 'show active' : '' ?>" id="tab-bor" role="tabpanel" aria-labelledby="tab-bor-link">
            
            <div id="empty_state_bor" class="text-center py-5 text-muted <?= $cnt_bor > 0 ? 'd-none' : '' ?>">
              <i class="feather icon-check-circle text-success" style="font-size:32px; display:block; margin-bottom:8px;"></i>
              <div style="font-weight:600; font-size:14px; color:#334155;">Semua Peminjaman Barang Telah Diproses!</div>
              <small class="text-muted">Tidak ada pengajuan peminjaman barang aset yang pending saat ini.</small>
            </div>

            <div class="table-responsive <?= $cnt_bor == 0 ? 'd-none' : '' ?>" id="table_wrapper_bor" style="max-height:360px; overflow-y:auto;">
              <table class="table table-hover align-middle mb-0" style="font-size:13px;">
                <thead class="bg-light" style="position:sticky; top:0; z-index:2; border-bottom:1.5px solid #e2e8f0;">
                  <tr>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:220px;">Staf Peminjam</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Barang / Aset</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:180px;">Periode Pinjam</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Keperluan</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:170px; text-align:center;">Aksi Persetujuan</th>
                  </tr>
                </thead>
                <tbody id="tbody_bor">
                  <?php foreach ($pending_borrowings as $item): 
                    $photo = !empty($item['profile_photo']) ? base_url('uploads/users/thumb/' . $item['profile_photo']) : base_url('assets/images/user/avatar-1.jpg');
                    $name = esc($item['first_name'] . ' ' . $item['last_name']);
                  ?>
                  <tr id="row_bor_<?= $item['borrowing_id'] ?>">
                    <td style="padding:12px 18px;">
                      <div class="d-flex align-items-center">
                        <img src="<?= $photo ?>" alt="avatar" class="rounded-circle mr-2" style="width:34px; height:34px; object-fit:cover; border:1px solid #cbd5e1;" onerror="this.src='<?= base_url('assets/images/user/avatar-1.jpg') ?>'">
                        <div>
                          <div style="font-weight:700; color:#1e293b;"><?= $name ?></div>
                          <small class="text-muted"><?= esc($item['department_name'] ?? 'Staff') ?></small>
                        </div>
                      </div>
                    </td>
                    <td style="padding:12px 18px;">
                      <div style="font-weight:700; color:#1e293b;"><?= esc($item['asset_name'] ?? 'Aset') ?></div>
                      <small class="text-muted"><?= esc($item['company_asset_code'] ?? '') ?></small>
                    </td>
                    <td style="padding:12px 18px; font-size:12px; color:#475569;">
                      <div><i class="feather icon-arrow-right text-success mr-1"></i><?= date('d M Y', strtotime($item['start_date'])) ?></div>
                      <div><i class="feather icon-arrow-left text-danger mr-1"></i><?= !empty($item['end_date']) ? date('d M Y', strtotime($item['end_date'])) : '-' ?></div>
                    </td>
                    <td style="padding:12px 18px; color:#475569; font-size:12px;">
                      <?= !empty($item['description']) ? esc($item['description']) : '<em class="text-muted">-</em>' ?>
                    </td>
                    <td style="padding:12px 18px; text-align:center;">
                      <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-success waves-effect btn-acc-bor" data-id="<?= $item['borrowing_id'] ?>" style="border-radius:6px 0 0 6px; font-size:11px; font-weight:700; padding:5px 11px;">
                          <i class="feather icon-check mr-1"></i> ACC
                        </button>
                        <button type="button" class="btn btn-sm btn-danger waves-effect btn-tolak-bor" data-id="<?= $item['borrowing_id'] ?>" style="border-radius:0 6px 6px 0; font-size:11px; font-weight:700; padding:5px 11px;">
                          <i class="feather icon-x mr-1"></i> Tolak
                        </button>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div id="pagination_bor"></div>

          </div>

          <!-- ═══════════════════════════════════════════════ -->
          <!-- TAB 5: PENGAJUAN CUTI (LEAVE APPLICATIONS)      -->
          <!-- ═══════════════════════════════════════════════ -->
          <div class="tab-pane fade <?= $active_tab === 'lev' ? 'show active' : '' ?>" id="tab-lev" role="tabpanel" aria-labelledby="tab-lev-link">
            
            <div id="empty_state_lev" class="text-center py-5 text-muted <?= $cnt_lev > 0 ? 'd-none' : '' ?>">
              <i class="feather icon-check-circle text-success" style="font-size:32px; display:block; margin-bottom:8px;"></i>
              <div style="font-weight:600; font-size:14px; color:#334155;">Semua Permohonan Cuti Telah Diproses!</div>
              <small class="text-muted">Tidak ada pengajuan cuti staf yang berstatus pending.</small>
            </div>

            <div class="table-responsive <?= $cnt_lev == 0 ? 'd-none' : '' ?>" id="table_wrapper_lev" style="max-height:360px; overflow-y:auto;">
              <table class="table table-hover align-middle mb-0" style="font-size:13px;">
                <thead class="bg-light" style="position:sticky; top:0; z-index:2; border-bottom:1.5px solid #e2e8f0;">
                  <tr>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:220px;">Staf</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:150px;">Jenis Cuti</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:180px;">Periode Cuti</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Alasan</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:170px; text-align:center;">Aksi Persetujuan</th>
                  </tr>
                </thead>
                <tbody id="tbody_lev">
                  <?php foreach ($pending_leaves as $item): 
                    $photo = !empty($item['profile_photo']) ? base_url('uploads/users/thumb/' . $item['profile_photo']) : base_url('assets/images/user/avatar-1.jpg');
                    $name = esc($item['first_name'] . ' ' . $item['last_name']);
                  ?>
                  <tr id="row_lev_<?= $item['leave_id'] ?>">
                    <td style="padding:12px 18px;">
                      <div class="d-flex align-items-center">
                        <img src="<?= $photo ?>" alt="avatar" class="rounded-circle mr-2" style="width:34px; height:34px; object-fit:cover; border:1px solid #cbd5e1;" onerror="this.src='<?= base_url('assets/images/user/avatar-1.jpg') ?>'">
                        <div>
                          <div style="font-weight:700; color:#1e293b;"><?= $name ?></div>
                          <small class="text-muted"><?= esc($item['department_name'] ?? 'Staff') ?></small>
                        </div>
                      </div>
                    </td>
                    <td style="padding:12px 18px;">
                      <span class="badge badge-light-primary" style="font-size:12px; padding:4px 8px; border-radius:6px; font-weight:600;">
                        <?= esc($item['leave_type_name'] ?? 'Cuti') ?>
                      </span>
                    </td>
                    <td style="padding:12px 18px; font-size:12px; color:#475569;">
                      <div><i class="feather icon-calendar text-primary mr-1"></i><?= date('d M Y', strtotime($item['from_date'])) ?></div>
                      <div>s/d <?= date('d M Y', strtotime($item['to_date'])) ?></div>
                    </td>
                    <td style="padding:12px 18px; color:#475569; font-size:12px;">
                      <?= !empty($item['reason']) ? esc($item['reason']) : '<em class="text-muted">-</em>' ?>
                    </td>
                    <td style="padding:12px 18px; text-align:center;">
                      <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-success waves-effect btn-acc-lev" data-id="<?= $item['leave_id'] ?>" style="border-radius:6px 0 0 6px; font-size:11px; font-weight:700; padding:5px 11px;">
                          <i class="feather icon-check mr-1"></i> ACC
                        </button>
                        <button type="button" class="btn btn-sm btn-danger waves-effect btn-tolak-lev" data-id="<?= $item['leave_id'] ?>" style="border-radius:0 6px 6px 0; font-size:11px; font-weight:700; padding:5px 11px;">
                          <i class="feather icon-x mr-1"></i> Tolak
                        </button>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div id="pagination_lev"></div>

          </div>

          <!-- ═══════════════════════════════════════════════ -->
          <!-- TAB 6: PENGAJUAN REIMBURSE                      -->
          <!-- ═══════════════════════════════════════════════ -->
          <div class="tab-pane fade <?= $active_tab === 'reim' ? 'show active' : '' ?>" id="tab-reim" role="tabpanel" aria-labelledby="tab-reim-link">
            
            <div id="empty_state_reim" class="text-center py-5 text-muted <?= $cnt_reim > 0 ? 'd-none' : '' ?>">
              <i class="feather icon-check-circle text-success" style="font-size:32px; display:block; margin-bottom:8px;"></i>
              <div style="font-weight:600; font-size:14px; color:#334155;">Semua Pengajuan Reimburse Telah Diverifikasi!</div>
              <small class="text-muted">Tidak ada pengajuan reimburse yang pending saat ini.</small>
            </div>

            <div class="table-responsive <?= $cnt_reim == 0 ? 'd-none' : '' ?>" id="table_wrapper_reim" style="max-height:360px; overflow-y:auto;">
              <table class="table table-hover align-middle mb-0" style="font-size:13px;">
                <thead class="bg-light" style="position:sticky; top:0; z-index:2; border-bottom:1.5px solid #e2e8f0;">
                  <tr>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:220px; min-width:200px;">Staf</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Judul & Nominal</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Opsi Pajak & Tipe</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Bulan</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Keterangan</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:130px; text-align:center;">Aksi</th>
                  </tr>
                </thead>
                <tbody id="tbody_reim">
                  <?php foreach ($pending_reimbursements as $item): 
                    $photo = !empty($item['profile_photo']) ? base_url('uploads/users/thumb/' . $item['profile_photo']) : base_url('assets/images/user/avatar-1.jpg');
                    $name = esc($item['first_name'] . ' ' . $item['last_name']);
                    $dept = esc($item['department_name'] ?? 'Umum');
                    
                    $tax_label = ($item['contract_tax_option'] == 1) ? 'Non Taxable' : (($item['contract_tax_option'] == 2) ? 'Fully Taxable' : 'Partially Taxable');
                    $opt_label = ($item['is_fixed'] == 1) ? 'Fixed' : 'Percentage';
                    
                    $months = [
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    ];
                    $month_label = (!empty($item['month_year']) && isset($months[(int)$item['month_year']])) ? $months[(int)$item['month_year']] : 'Semua Bulan (Rutin)';
                  ?>
                  <tr id="row_reim_<?= $item['reimbursement_id'] ?>">
                    <td style="padding:12px 18px;">
                      <div class="d-flex align-items-center">
                        <img src="<?= $photo ?>" alt="<?= $name ?>" class="rounded-circle mr-2" style="width:36px; height:36px; object-fit:cover; border:1.5px solid #e2e8f0;" onerror="this.src='<?= base_url('assets/images/user/avatar-1.jpg') ?>'">
                        <div>
                          <div style="font-weight:700; color:#1e293b;"><?= $name ?></div>
                          <div style="font-size:11px; color:#64748b;"><?= $dept ?></div>
                        </div>
                      </div>
                    </td>
                    <td style="padding:12px 18px;">
                      <div style="font-weight:700; color:#1e293b;"><?= esc($item['option_title']) ?></div>
                      <div style="font-size:12px; font-weight:700; color:#2563eb;">Rp <?= number_format($item['contract_amount'], 0, ',', '.') ?></div>
                    </td>
                    <td style="padding:12px 18px;">
                      <span class="badge badge-light-primary" style="font-size:11px; padding:3px 7px; border-radius:4px; font-weight:600;"><?= $tax_label ?></span>
                      <span class="badge badge-light-secondary" style="font-size:11px; padding:3px 7px; border-radius:4px; font-weight:600;"><?= $opt_label ?></span>
                    </td>
                    <td style="padding:12px 18px; font-size:12px; color:#475569;">
                      <span class="badge badge-light-info" style="font-size:11px; padding:3px 7px; border-radius:4px;"><?= $month_label ?></span>
                    </td>
                    <td style="padding:12px 18px; color:#475569; font-size:12px; max-width:200px;">
                      <?= !empty($item['reason']) ? esc($item['reason']) : '<em class="text-muted">-</em>' ?>
                    </td>
                    <td style="padding:12px 18px; text-align:center;">
                      <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-success waves-effect btn-acc-reim" data-id="<?= $item['reimbursement_id'] ?>" style="border-radius:6px 0 0 6px; font-size:11px; font-weight:700; padding:5px 11px;">
                          <i class="feather icon-check mr-1"></i> ACC
                        </button>
                        <button type="button" class="btn btn-sm btn-danger waves-effect btn-tolak-reim" data-id="<?= $item['reimbursement_id'] ?>" style="border-radius:0 6px 6px 0; font-size:11px; font-weight:700; padding:5px 11px;">
                          <i class="feather icon-x mr-1"></i> Tolak
                        </button>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div id="pagination_reim"></div>

          </div>

          <!-- ═══════════════════════════════════════════════ -->
          <!-- TAB 8: PENARIKAN KOMISI REFERRAL VIA FLIP      -->
          <!-- ═══════════════════════════════════════════════ -->
          <div class="tab-pane fade <?= $active_tab === 'payout' ? 'show active' : '' ?>" id="tab-payout" role="tabpanel" aria-labelledby="tab-payout-link">

            <div id="empty_state_payout" class="text-center py-5 text-muted <?= $cnt_payout > 0 ? 'd-none' : '' ?>">
              <i class="feather icon-check-circle text-success" style="font-size:32px; display:block; margin-bottom:8px;"></i>
              <div style="font-weight:600; font-size:14px; color:#334155;">Tidak Ada Pengajuan Penarikan Komisi</div>
              <small class="text-muted">Semua pengajuan penarikan dana komisi referral telah diproses.</small>
            </div>

            <div class="table-responsive <?= $cnt_payout == 0 ? 'd-none' : '' ?>" id="table_wrapper_payout" style="max-height:380px; overflow-y:auto;">
              <table class="table table-hover align-middle mb-0" style="font-size:13px;">
                <thead class="bg-light" style="position:sticky; top:0; z-index:2; border-bottom:1.5px solid #e2e8f0;">
                  <tr>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:220px;">Mitra / Klien</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Nominal & Kode</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Rekening Tujuan</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:130px;">Waktu</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:220px; text-align:center;">Aksi Persetujuan</th>
                  </tr>
                </thead>
                <tbody id="tbody_payout">
                  <?php foreach ($pending_payouts as $item): 
                    $photo = !empty($item['profile_photo']) ? base_url('uploads/users/thumb/' . $item['profile_photo']) : base_url('assets/images/user/avatar-1.jpg');
                    $mName = esc($item['referrer_name'] ?: ($item['first_name'] . ' ' . $item['last_name']));
                  ?>
                  <tr id="row_payout_<?= $item['id'] ?>">
                    <td style="padding:12px 18px;">
                      <div class="d-flex align-items-center">
                        <img src="<?= $photo ?>" alt="avatar" class="rounded-circle mr-2" style="width:34px; height:34px; object-fit:cover; border:1px solid #cbd5e1;" onerror="this.src='<?= base_url('assets/images/user/avatar-1.jpg') ?>'">
                        <div>
                          <div style="font-weight:700; color:#1e293b;"><?= $mName ?></div>
                          <small class="text-muted">Kode: <?= esc($item['referral_code'] ?? '-') ?></small>
                        </div>
                      </div>
                    </td>
                    <td style="padding:12px 18px;">
                      <div style="font-weight:800; font-size:15px; color:#22c55e;">
                        Rp <?= number_format($item['amount'], 0, ',', '.') ?>
                      </div>
                      <small class="text-muted" style="font-size:11px;"><?= esc($item['payout_code']) ?></small>
                    </td>
                    <td style="padding:12px 18px;">
                      <div style="font-weight:700; color:#1e293b;">
                        <?= esc($item['bank_name']) ?> - <?= esc($item['account_number']) ?>
                      </div>
                      <small class="text-muted">a.n. <?= esc($item['account_holder_name']) ?></small>
                    </td>
                    <td style="padding:12px 18px; color:#64748b; font-size:12px;">
                      <?= date('d M Y H:i', strtotime($item['requested_at'] ?? $item['created_at'])) ?>
                    </td>
                    <td style="padding:12px 18px; text-align:center;">
                      <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-success waves-effect btn-acc-payout" data-id="<?= $item['id'] ?>" data-amount="<?= number_format($item['amount'], 0, ',', '.') ?>" data-holder="<?= esc($item['account_holder_name']) ?>" data-bank="<?= esc($item['bank_name']) ?>" style="border-radius:6px 0 0 6px; font-size:11px; font-weight:700; padding:6px 12px;">
                          <i class="feather icon-check mr-1"></i> Transfer Flip
                        </button>
                        <button type="button" class="btn btn-sm btn-danger waves-effect btn-tolak-payout" data-id="<?= $item['id'] ?>" data-holder="<?= esc($item['account_holder_name']) ?>" style="border-radius:0 6px 6px 0; font-size:11px; font-weight:700; padding:6px 12px;">
                          <i class="feather icon-x mr-1"></i> Tolak
                        </button>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

          </div>

          <!-- ═══════════════════════════════════════════════ -->
          <!-- TAB 7: PERSETUJUAN AGEN AI (ISKOM AI-OS / VPS)  -->
          <!-- ═══════════════════════════════════════════════ -->
          <div class="tab-pane fade" id="tab-agent" role="tabpanel" aria-labelledby="tab-agent-link">

            <input type="hidden" id="agent_csrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">

            <div class="px-4 pt-3 pb-2 d-flex align-items-center justify-content-between flex-wrap" style="gap:8px; border-bottom:1px solid #f1f5f9;">
              <div>
                <div class="d-flex align-items-center" style="gap:8px;">
                  <span style="font-weight:700; font-size:14px; color:#1e293b;">Pusat Persetujuan Agen AI</span>
                  <span class="badge badge-warning" id="apv_badge_total" style="font-size:11px; border-radius:20px; font-weight:700; padding:4px 10px;">Memuat…</span>
                </div>
                <small class="text-muted" style="font-size:11.5px;">
                  Agen menyusun, Owner yang memutuskan. Setelah ACC, pekerjaan diteruskan ke Divisi IT untuk merge.
                </small>
              </div>
              <div>
                <button type="button" class="btn btn-sm btn-outline-primary" id="agent_refresh" style="border-radius:8px; font-size:11.5px; font-weight:700; padding:5px 12px;">
                  <i class="feather icon-refresh-cw mr-1"></i> Muat ulang
                </button>
              </div>
            </div>

            <div class="px-4 py-2 bg-light d-flex flex-wrap align-items-center" id="apv_ringkasan" style="gap:8px; border-bottom:1px solid #e2e8f0; font-size:12px;">
              <!-- Badge counter per kategori & selector per-halaman -->
            </div>

            <div id="apv_status" class="alert d-none mx-4 mt-3 mb-0 py-2 px-3" style="border-radius:8px; font-size:12px;"></div>

            <div class="p-4" id="apv_muatan" style="max-height:480px; overflow-y:auto;">
              <div class="text-center text-muted py-4" style="font-size:13px;">
                <i class="feather icon-loader fa-spin mr-1"></i> Memuat antrean persetujuan agen…
              </div>
            </div>

          </div>

        </div>
      </div>

    </div>
  </div>
</div>

<!-- Modal Konfirmasi Persetujuan Agen AI ala Android ISKOM -->
<div class="modal fade" id="modal_agent_confirm" tabindex="-1" role="dialog" aria-labelledby="modal_agent_confirm_title" aria-hidden="true" style="z-index: 1060;">
  <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 480px;">
    <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 12px 36px rgba(0,0,0,0.18); overflow: hidden;">
      <div class="modal-body p-4">
        <!-- Header row with icon & title -->
        <div class="d-flex align-items-center mb-3">
          <div id="modal_agent_confirm_icon_box" style="width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-right: 12px; background: rgba(16, 185, 129, 0.15);">
            <i class="feather icon-check-circle" id="modal_agent_confirm_icon" style="font-size: 24px; color: #10b981;"></i>
          </div>
          <div>
            <h5 id="modal_agent_confirm_title" class="mb-0" style="font-size: 17px; font-weight: 700; color: #10b981;">Konfirmasi Setujui (ACC)</h5>
          </div>
        </div>

        <!-- Subtitle question -->
        <p id="modal_agent_confirm_subtitle" class="text-muted mb-3" style="font-size: 13.5px; line-height: 1.45;">
          Apakah Anda yakin ingin menyetujui (ACC) permohonan ini?
        </p>

        <!-- Summary Info Box (Android style) -->
        <div class="p-3 mb-3" style="background-color: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 10px;">
          <div class="d-flex align-items-center mb-2">
            <span id="modal_agent_confirm_id" style="background-color: rgba(249, 115, 22, 0.15); color: #ea580c; font-family: monospace; font-weight: 700; font-size: 11.5px; padding: 2px 8px; border-radius: 6px; letter-spacing: 0.3px;">#ID</span>
            <span id="modal_agent_confirm_agent" class="ml-2 font-weight-bold text-dark" style="font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Agen</span>
          </div>
          <div id="modal_agent_confirm_summary" style="font-size: 12.5px; color: #374151; font-weight: 500; line-height: 1.45; word-break: break-word; max-height: 80px; overflow-y: auto;">
            Deskripsi permohonan...
          </div>
        </div>

        <!-- Textarea Catatan -->
        <div class="form-group mb-0">
          <label id="modal_agent_confirm_reason_label" for="modal_agent_confirm_reason" style="font-size: 12.5px; font-weight: 600; color: #4b5563; margin-bottom: 6px;">Catatan Persetujuan (Opsional)</label>
          <textarea id="modal_agent_confirm_reason" class="form-control" rows="2" style="border-radius: 10px; font-size: 13px; border: 1px solid #d1d5db; resize: none;" placeholder="Contoh: Lanjut merge ke branch main"></textarea>
        </div>
      </div>

      <!-- Footer Buttons -->
      <div class="modal-footer px-4 py-3 bg-light d-flex justify-content-end" style="border-top: 1px solid #f1f5f9; gap: 8px;">
        <button type="button" class="btn btn-secondary px-3" data-dismiss="modal" style="border-radius: 8px; font-size: 12.5px; font-weight: 600;">Batal</button>
        <button type="button" id="modal_agent_confirm_btn_submit" class="btn btn-success px-4" style="border-radius: 8px; font-size: 12.5px; font-weight: 700; background-color: #10b981; border-color: #10b981;">
          ✓ Ya, Setujui
        </button>
      </div>
    </div>
  </div>
</div>

<!-- SCRIPT PENGELOLA PERSETUJUAN (AJAX) -->
<script>
(function() {
  'use strict';

  function updateBadge(tabType) {
    var $badge = $('#badge_count_' + tabType);
    var currentCount = parseInt($badge.text()) || 0;
    var newCount = Math.max(0, currentCount - 1);
    $badge.text(newCount);

    if (newCount === 0) {
      $badge.removeClass('badge-primary badge-warning badge-info badge-success badge-secondary').addClass('badge-light text-muted');
      $('#table_wrapper_' + tabType).addClass('d-none');
      $('#empty_state_' + tabType).removeClass('d-none');
    }

    // Update total counter
    var $totalCount = $('#hub_total_count');
    var total = Math.max(0, (parseInt($totalCount.text()) || 0) - 1);
    $totalCount.text(total);

    if (total === 0) {
      $('#hub_total_badge').removeClass('badge-warning').addClass('badge-light-success').html('<i class="feather icon-check mr-1"></i> Semua Pengajuan Telah Selesai');
    }
  }

  function handleRowRemoval(rowSelector, tabType) {
    $(rowSelector).fadeOut(300, function() {
      $(this).remove();
      updateBadge(tabType);
      renderTabPagination(tabType);
    });
  }

  // ─────────────────────────────────────────────────────────────
  // PAGINATION JAVASCRIPT TAB 1 S/D TAB 5 (10 item/halaman)
  // ─────────────────────────────────────────────────────────────
  var TAB_PAGE_SIZE = 10;
  var tabPages = { idea: 1, att: 1, bor: 1, lev: 1, reim: 1 };

  function renderTabPagination(tab) {
    var $tbody = $('#tbody_' + tab);
    if (!$tbody.length) return;
    var $rows = $tbody.children('tr');
    var total = $rows.length;
    var $bar = $('#pagination_' + tab);
    if (!$bar.length) return;

    if (total === 0) {
      $bar.empty().addClass('d-none');
      return;
    }

    var totalPages = Math.ceil(total / TAB_PAGE_SIZE) || 1;
    var page = tabPages[tab] || 1;
    if (page > totalPages) { page = totalPages; }
    if (page < 1) { page = 1; }
    tabPages[tab] = page;

    var startIdx = (page - 1) * TAB_PAGE_SIZE;
    var endIdx = startIdx + TAB_PAGE_SIZE;

    $rows.each(function(idx) {
      if (idx >= startIdx && idx < endIdx) {
        $(this).show();
      } else {
        $(this).hide();
      }
    });

    var from = startIdx + 1;
    var to = Math.min(endIdx, total);

    // Jika item <= 10, tombol navigasi disembunyikan / minimalis
    if (total <= TAB_PAGE_SIZE) {
      $bar.removeClass('d-none').html(
        '<div class="d-flex align-items-center justify-content-between px-4 py-2 bg-light border-top" style="border-radius:0 0 12px 12px; font-size:12px;">' +
          '<small class="text-muted font-weight-600">Menampilkan ' + from + '–' + to + ' dari ' + total + '</small>' +
        '</div>'
      );
      return;
    }

    // Navigasi lengkap untuk > 10 item
    var html = '<div class="d-flex flex-wrap align-items-center justify-content-between px-4 py-2 bg-light border-top" style="border-radius:0 0 12px 12px; gap:8px;">' +
      '<small class="text-muted font-weight-600" style="font-size:12px;">Menampilkan ' + from + '–' + to + ' dari ' + total + '</small>' +
      '<div class="d-flex align-items-center" style="gap:4px;">' +
        '<button type="button" class="btn btn-sm btn-outline-secondary btn-tab-page" data-tab="' + tab + '" data-action="prev"' + (page <= 1 ? ' disabled' : '') + ' style="border-radius:6px; font-size:11.5px; padding:3px 10px; font-weight:600;">‹ Sebelumnya</button>';

    var startPage = Math.max(1, page - 2);
    var endPage = Math.min(totalPages, startPage + 4);
    startPage = Math.max(1, endPage - 4);

    html += '<ul class="pagination pagination-sm mb-0 mx-1" style="gap:2px;">';
    for (var p = startPage; p <= endPage; p++) {
      html += '<li class="page-item' + (p === page ? ' active' : '') + '">' +
        '<a class="page-link btn-tab-page" href="#" data-tab="' + tab + '" data-page="' + p + '" style="border-radius:6px; font-size:11.5px; padding:3px 9px;">' + p + '</a>' +
      '</li>';
    }
    html += '</ul>';

    html += '<button type="button" class="btn btn-sm btn-outline-secondary btn-tab-page" data-tab="' + tab + '" data-action="next"' + (page >= totalPages ? ' disabled' : '') + ' style="border-radius:6px; font-size:11.5px; padding:3px 10px; font-weight:600;">Berikutnya ›</button>' +
      '</div>' +
    '</div>';

    $bar.removeClass('d-none').html(html);
  }

  $(document).on('click', '.btn-tab-page', function(e) {
    e.preventDefault();
    if ($(this).prop('disabled') || $(this).hasClass('disabled')) return;
    var tab = $(this).data('tab');
    if (!tab || !(tab in tabPages)) return;

    var page = $(this).data('page');
    var action = $(this).data('action');
    var curPage = tabPages[tab] || 1;

    if (page !== undefined && page !== null && page !== '') {
      tabPages[tab] = parseInt(page, 10) || 1;
    } else if (action === 'prev') {
      tabPages[tab] = Math.max(1, curPage - 1);
    } else if (action === 'next') {
      tabPages[tab] = curPage + 1;
    }
    renderTabPagination(tab);
  });

  // Inisialisasi awal pagination Tab 1 s/d 5
  $(function() {
    ['idea', 'att', 'bor', 'lev', 'reim'].forEach(function(t) {
      renderTabPagination(t);
    });
  });

  // 1. IDE KREATIF ACC & TOLAK
  $(document).on('click', '.btn-acc-idea', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var title = $(this).data('title');
    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

    $.ajax({
      url: '<?= site_url("erp/creative-ideas/quick_update_status") ?>',
      type: 'POST',
      dataType: 'json',
      data: {
        complaint_id: id,
        status: 1, // 1 = ACC
        '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
      },
      success: function(res) {
        if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
        if (res.error) {
          toastr.error(res.error);
          $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
        } else {
          toastr.success(res.result || 'Ide kreatif disetujui (ACC)');
          handleRowRemoval('#row_idea_' + id, 'idea');
        }
      },
      error: function() {
        toastr.error('Terjadi kesalahan jaringan.');
        $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
      }
    });
  });

  $(document).on('click', '.btn-tolak-idea', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var $btn = $(this);

    Swal.fire({
title: "Tolak Ide Kreatif?",
      text: "Apakah Anda yakin ingin menolak usulan ide kreatif ini?",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Ya, Tolak!",
      cancelButtonText: "Batal",
      confirmButtonColor: "#dc3545"
    }).then((result) => {
      if (!result.isConfirmed) return;
$btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

      $.ajax({
        url: '<?= site_url("erp/creative-ideas/quick_update_status") ?>',
        type: 'POST',
        dataType: 'json',
        data: {
          complaint_id: id,
          status: 2, // 2 = Tolak
          '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
        },
        success: function(res) {
          if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
          if (res.error) {
            toastr.error(res.error);
            $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
          } else {
            toastr.warning(res.result || 'Ide kreatif ditolak.');
            handleRowRemoval('#row_idea_' + id, 'idea');
          }
        },
        error: function() {
          toastr.error('Terjadi kesalahan jaringan.');
          $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
        }
      });
    });
  });

  // 3. ABSENSI MANUAL ACC & TOLAK
  $(document).on('click', '.btn-acc-att', function(e) {
    e.preventDefault();
    var token = $(this).data('id');
    var rowId = $(this).data('row-id');
    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

    $.ajax({
      url: '<?= site_url("erp/timesheet/approve_attendance") ?>',
      type: 'POST',
      dataType: 'json',
      data: {
        id: token,
        action: 'approve',
        '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
      },
      success: function(res) {
        if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
        if (res.error) {
          toastr.error(res.error);
          $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
        } else {
          toastr.success(res.result || 'Absensi manual disetujui (ACC)');
          handleRowRemoval('#row_att_' + rowId, 'att');
        }
      },
      error: function() {
        toastr.error('Terjadi kesalahan jaringan.');
        $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
      }
    });
  });

  $(document).on('click', '.btn-tolak-att', function(e) {
    e.preventDefault();
    var token = $(this).data('id');
    var rowId = $(this).data('row-id');
    var $btn = $(this);

    Swal.fire({
title: "Tolak Pengajuan Absensi?",
      text: "Absensi manual ini akan ditolak dan tidak dihitung hadir.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Ya, Tolak!",
      cancelButtonText: "Batal",
      confirmButtonColor: "#dc3545"
    }).then((result) => {
      if (!result.isConfirmed) return;
$btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

      $.ajax({
        url: '<?= site_url("erp/timesheet/approve_attendance") ?>',
        type: 'POST',
        dataType: 'json',
        data: {
          id: token,
          action: 'reject',
          '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
        },
        success: function(res) {
          if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
          if (res.error) {
            toastr.error(res.error);
            $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
          } else {
            toastr.warning(res.result || 'Absensi manual telah ditolak.');
            handleRowRemoval('#row_att_' + rowId, 'att');
          }
        },
        error: function() {
          toastr.error('Terjadi kesalahan jaringan.');
          $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
        }
      });
    });
  });

  // 4. PEMINJAMAN BARANG ACC & TOLAK
  $(document).on('click', '.btn-acc-bor', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

    $.ajax({
      url: '<?= site_url("erp/assets/approve_borrowing") ?>',
      type: 'POST',
      dataType: 'json',
      data: {
        borrowing_id: id,
        action: 'approve',
        '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
      },
      success: function(res) {
        if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
        if (res.error) {
          toastr.error(res.error);
          $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
        } else {
          toastr.success(res.result || 'Peminjaman barang disetujui (ACC)');
          handleRowRemoval('#row_bor_' + id, 'bor');
        }
      },
      error: function() {
        toastr.error('Terjadi kesalahan jaringan.');
        $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
      }
    });
  });

  $(document).on('click', '.btn-tolak-bor', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var $btn = $(this);

    Swal.fire({
title: "Tolak Peminjaman Barang?",
      text: "Pengajuan peminjaman barang ini akan ditolak.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Ya, Tolak!",
      cancelButtonText: "Batal",
      confirmButtonColor: "#dc3545"
    }).then((result) => {
      if (!result.isConfirmed) return;
$btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

      $.ajax({
        url: '<?= site_url("erp/assets/approve_borrowing") ?>',
        type: 'POST',
        dataType: 'json',
        data: {
          borrowing_id: id,
          action: 'reject',
          '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
        },
        success: function(res) {
          if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
          if (res.error) {
            toastr.error(res.error);
            $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
          } else {
            toastr.warning(res.result || 'Peminjaman barang telah ditolak.');
            handleRowRemoval('#row_bor_' + id, 'bor');
          }
        },
        error: function() {
          toastr.error('Terjadi kesalahan jaringan.');
          $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
        }
      });
    });
  });

  // 5. PENGAJUAN CUTI ACC & TOLAK
  $(document).on('click', '.btn-acc-lev', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

    $.ajax({
      url: '<?= site_url("erp/leave/quick_approve_leave") ?>',
      type: 'POST',
      dataType: 'json',
      data: {
        leave_id: id,
        action: 'approve',
        '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
      },
      success: function(res) {
        if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
        if (res.error) {
          toastr.error(res.error);
          $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
        } else {
          toastr.success(res.result || 'Permohonan cuti disetujui (ACC)');
          handleRowRemoval('#row_lev_' + id, 'lev');
        }
      },
      error: function() {
        toastr.error('Terjadi kesalahan jaringan.');
        $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
      }
    });
  });

  $(document).on('click', '.btn-tolak-lev', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var $btn = $(this);

    Swal.fire({
title: "Tolak Permohonan Cuti?",
      text: "Permohonan cuti staf ini akan ditolak.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Ya, Tolak!",
      cancelButtonText: "Batal",
      confirmButtonColor: "#dc3545"
    }).then((result) => {
      if (!result.isConfirmed) return;
$btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

      $.ajax({
        url: '<?= site_url("erp/leave/quick_approve_leave") ?>',
        type: 'POST',
        dataType: 'json',
        data: {
          leave_id: id,
          action: 'reject',
          '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
        },
        success: function(res) {
          if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
          if (res.error) {
            toastr.error(res.error);
            $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
          } else {
            toastr.warning(res.result || 'Permohonan cuti telah ditolak.');
            handleRowRemoval('#row_lev_' + id, 'lev');
          }
        },
        error: function() {
          toastr.error('Terjadi kesalahan jaringan.');
          $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
        }
      });
    });
  });

  // ── 6. HANDLER: ACC REIMBURSE ──────────────────────────────
  $(document).on('click', '.btn-acc-reim', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var $btn = $(this);

    Swal.fire({
      title: "Setujui Pengajuan Reimburse?",
      text: "Nominal reimburse akan otomatis masuk ke data profil staf & penggajian (payroll).",
      icon: "question",
      showCancelButton: true,
      confirmButtonText: "Ya, Setujui!",
      cancelButtonText: "Batal",
      confirmButtonColor: "#28a745"
    }).then((result) => {
      if (!result.isConfirmed) return;
      $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

      $.ajax({
        url: '<?= site_url("erp/reimbursement/update_status") ?>',
        type: 'POST',
        dataType: 'json',
        data: {
          reimbursement_id: id,
          status: 1,
          '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
        },
        success: function(res) {
          if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
          if (res.error) {
            toastr.error(res.error);
            $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
          } else {
            toastr.success(res.result || 'Pengajuan reimburse berhasil disetujui & dimasukkan ke payroll!');
            handleRowRemoval('#row_reim_' + id, 'reim');
          }
        },
        error: function() {
          toastr.error('Terjadi kesalahan jaringan.');
          $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
        }
      });
    });
  });

  // ── HANDLER: TOLAK REIMBURSE ───────────────────────────────
  $(document).on('click', '.btn-tolak-reim', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var $btn = $(this);

    Swal.fire({
      title: "Tolak Pengajuan Reimburse?",
      text: "Pengajuan reimburse staf ini akan ditolak.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Ya, Tolak!",
      cancelButtonText: "Batal",
      confirmButtonColor: "#dc3545"
    }).then((result) => {
      if (!result.isConfirmed) return;
      $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

      $.ajax({
        url: '<?= site_url("erp/reimbursement/update_status") ?>',
        type: 'POST',
        dataType: 'json',
        data: {
          reimbursement_id: id,
          status: 2,
          '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
        },
        success: function(res) {
          if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
          if (res.error) {
            toastr.error(res.error);
            $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
          } else {
            toastr.warning(res.result || 'Pengajuan reimburse telah ditolak.');
            handleRowRemoval('#row_reim_' + id, 'reim');
          }
        },
        error: function() {
          toastr.error('Terjadi kesalahan jaringan.');
          $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
        }
      });
    });
  });

  // ── HANDLER: SETUJUI & TRANSFER FLIP KOMISI REFERRAL ──────
  $(document).on('click', '.btn-acc-payout', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var amount = $(this).data('amount');
    var holder = $(this).data('holder');
    var bank = $(this).data('bank');
    var $btn = $(this);

    Swal.fire({
      title: "Setujui & Transfer Flip?",
      html: "Sistem akan langsung mengeksekusi transfer dana sebesar <b>Rp " + amount + "</b> ke rekening <b>" + bank + " a.n. " + holder + "</b> via Flip API Disbursement.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Ya, Transfer Sekarang!",
      cancelButtonText: "Batal",
      confirmButtonColor: "#28a745"
    }).then((result) => {
      if (!result.isConfirmed) return;
      $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i> Mentransfer...');

      $.ajax({
        url: '<?= site_url("erp/referrals/approve_payout") ?>',
        type: 'POST',
        dataType: 'json',
        data: {
          payout_id: id,
          '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
        },
        success: function(res) {
          if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
          if (res.error) {
            toastr.error(res.error);
            $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> Transfer Flip');
          } else {
            toastr.success(res.result || 'Transfer berhasil dieksekusi via Flip!');
            handleRowRemoval('#row_payout_' + id, 'payout');
          }
        },
        error: function() {
          toastr.error('Terjadi kesalahan koneksi.');
          $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> Transfer Flip');
        }
      });
    });
  });

  // ── HANDLER: TOLAK PENARIKAN KOMISI REFERRAL ───────────────
  $(document).on('click', '.btn-tolak-payout', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var holder = $(this).data('holder');
    var $btn = $(this);

    Swal.fire({
      title: "Tolak Pengajuan Penarikan?",
      text: "Pengajuan penarikan dana a.n. " + holder + " akan ditolak dan saldo komisi akan dikembalikan.",
      input: "text",
      inputPlaceholder: "Tuliskan alasan penolakan...",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Tolak Pengajuan",
      cancelButtonText: "Batal",
      confirmButtonColor: "#dc3545"
    }).then((result) => {
      if (!result.isConfirmed) return;
      $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

      $.ajax({
        url: '<?= site_url("erp/referrals/reject_payout") ?>',
        type: 'POST',
        dataType: 'json',
        data: {
          payout_id: id,
          reason: result.value || 'Ditolak oleh admin',
          '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
        },
        success: function(res) {
          if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
          if (res.error) {
            toastr.error(res.error);
            $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
          } else {
            toastr.success(res.result || 'Pengajuan penarikan komisi telah ditolak.');
            handleRowRemoval('#row_payout_' + id, 'payout');
          }
        },
        error: function() {
          toastr.error('Terjadi kesalahan koneksi.');
          $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
        }
      });
    });
  });

})();
  // ══════════════════════════════════════════════════════════════
  // TAB 7: PERSETUJUAN AGEN AI (ISKOM AI-OS di VPS, lewat gateway HRIS)
  // ══════════════════════════════════════════════════════════════
  var AGENT_PENDING_URL = '<?= site_url("erp/agent-approval/pending") ?>';
  var AGENT_DECIDE_URL  = '<?= site_url("erp/agent-approval/decide") ?>';
  var AGENT_CSRF_NAME   = '<?= csrf_token() ?>';

  var APV_HAL = { owner: 1, tiket: 1 };
  var APV_PER = 10;
  var APV_DATA = null;

  function agentCsrf() {
    return $('#agent_csrf').val() || $('input[name="' + AGENT_CSRF_NAME + '"]').val() || '';
  }

  function agentEscape(teks) {
    return String(teks == null ? '' : teks)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function agentPotong(teks, batas) {
    teks = String(teks == null ? '' : teks);
    return (teks.length > batas) ? (teks.slice(0, batas) + '…') : teks;
  }

  function agentPesan(jenis, teks) {
    if (window.toastr) {
      if (jenis === 'sukses') { toastr.success(teks); }
      else if (jenis === 'gagal') { toastr.error(teks); }
      else { toastr.info(teks); }
    }
    var $box = $('#apv_status');
    if ($box.length) {
      $box.removeClass('d-none alert-success alert-danger alert-info')
        .addClass(jenis === 'sukses' ? 'alert-success' : (jenis === 'gagal' ? 'alert-danger' : 'alert-info'))
        .html(agentEscape(teks));
    }
  }

  function agentKartu(item, jenis) {
    var ringkas = item.summary ? item.summary : (item.task || '');
    var judul   = item.agent_name ? item.agent_name : 'Agen';
    var meta    = [];
    if (item.category)    { meta.push(item.category); }
    if (item.approval_id) { meta.push('#' + item.approval_id); }
    if (item.created_at)  { meta.push(item.created_at); }

    return '<div class="border rounded mb-2 px-3 py-3" style="border-color:#e2e8f0 !important; border-radius:10px !important; background:#ffffff;">' +
      '<div class="d-flex flex-wrap justify-content-between align-items-start" style="gap:12px;">' +
        '<div style="flex:1 1 320px; min-width:260px;">' +
          '<div style="font-weight:700; font-size:13px; color:#1e293b;">' + agentEscape(judul) + '</div>' +
          '<div class="text-muted" style="font-size:11px; margin-top:2px;">' + agentEscape(meta.join(' · ')) + '</div>' +
          '<div style="font-size:13px; color:#334155; white-space:pre-wrap; margin-top:7px; word-break:break-word;">' + agentEscape(agentPotong(ringkas, 600)) + '</div>' +
          (item.next_step ? '<div class="text-muted" style="font-size:11.5px; margin-top:7px;"><i class="feather icon-arrow-right mr-1"></i>Langkah berikut: ' + agentEscape(agentPotong(item.next_step, 240)) + '</div>' : '') +
        '</div>' +
        '<div class="d-flex align-items-center" style="gap:6px; white-space:nowrap;">' +
          '<button type="button" class="btn btn-sm btn-success apv-setujui" data-id="' + agentEscape(item.approval_id) + '" data-jenis="' + agentEscape(jenis) + '" data-agent="' + agentEscape(judul) + '" data-title="' + agentEscape(ringkas) + '" style="border-radius:8px; font-size:11.5px; font-weight:700; padding:6px 14px;"><i class="feather icon-check mr-1"></i>Setujui</button>' +
          '<button type="button" class="btn btn-sm btn-danger apv-tolak" data-id="' + agentEscape(item.approval_id) + '" data-jenis="' + agentEscape(jenis) + '" data-agent="' + agentEscape(judul) + '" data-title="' + agentEscape(ringkas) + '" style="border-radius:8px; font-size:11.5px; font-weight:700; padding:6px 14px;"><i class="feather icon-x mr-1"></i>Tolak</button>' +
        '</div>' +
      '</div>' +
    '</div>';
  }

  function agentBilahHalaman(kunci, total, hal, per) {
    if (total <= per) { return ''; }

    var jml    = Math.ceil(total / per) || 1;
    var dari   = (hal - 1) * per + 1;
    var sampai = Math.min(hal * per, total);
    var gaya   = 'border-radius:6px; font-size:11px; padding:3px 9px; font-weight:600;';

    var html = '<div class="d-flex flex-wrap align-items-center justify-content-between mt-2 pt-2" style="gap:8px; border-top:1px solid #e2e8f0;">' +
      '<small class="text-muted" style="font-size:11.5px;">Menampilkan ' + dari + '–' + sampai + ' dari ' + total + '</small>' +
      '<div class="d-flex flex-wrap align-items-center" style="gap:4px;">' +
        '<button type="button" class="btn btn-sm btn-outline-secondary apv-hal" data-kunci="' + agentEscape(kunci) + '" data-arah="prev"' + (hal <= 1 ? ' disabled' : '') + ' style="' + gaya + '">‹ Sebelumnya</button>';

    var dariHal   = Math.max(1, hal - 2);
    var sampaiHal = Math.min(jml, dariHal + 4);
    dariHal       = Math.max(1, sampaiHal - 4);

    html += '<ul class="pagination pagination-sm mb-0 mx-1" style="gap:2px;">';
    for (var h = dariHal; h <= sampaiHal; h++) {
      html += '<li class="page-item' + (h === hal ? ' active' : '') + '">' +
        '<a class="page-link apv-hal" href="#" data-kunci="' + agentEscape(kunci) + '" data-hal="' + h + '" style="border-radius:6px; font-size:11px; padding:3px 8px;">' + h + '</a>' +
        '</li>';
    }
    html += '</ul>';

    html += '<button type="button" class="btn btn-sm btn-outline-secondary apv-hal" data-kunci="' + agentEscape(kunci) + '" data-arah="next"' + (hal >= jml ? ' disabled' : '') + ' style="' + gaya + '">Berikutnya ›</button>' +
      '</div>' +
    '</div>';

    return html;
  }

  function agentKelompok(judul, keterangan, daftar, jenis, kosong, kunci) {
    var total = daftar.length;
    var jml   = Math.ceil(total / APV_PER) || 1;
    var hal   = parseInt(APV_HAL[kunci], 10) || 1;
    if (hal > jml) { hal = jml; }
    if (hal < 1)   { hal = 1; }
    APV_HAL[kunci] = hal;

    var html = '<div class="mb-3 p-3" id="apv_kelompok_' + agentEscape(kunci) + '" style="background:#f8fafc; border-radius:12px; border:1px solid #e2e8f0;">' +
      '<div class="d-flex flex-wrap align-items-center mb-2" style="gap:8px;">' +
        '<div style="font-weight:700; font-size:13px; color:#1e293b;">' + agentEscape(judul) + '</div>' +
        '<span class="badge ' + (total > 0 ? 'badge-primary' : 'badge-light text-muted') + '" style="font-size:11px; border-radius:20px; padding:3px 9px;">' + total + '</span>' +
        (keterangan ? '<small class="text-muted" style="font-size:11px;">' + agentEscape(keterangan) + '</small>' : '') +
      '</div>';

    if (total === 0) {
      html += '<div class="text-muted" style="font-size:12px; padding:6px 0;"><i class="feather icon-check-circle text-success mr-1"></i>' + agentEscape(kosong) + '</div>';
    } else {
      var mulai  = (hal - 1) * APV_PER;
      var irisan = daftar.slice(mulai, mulai + APV_PER);
      for (var i = 0; i < irisan.length; i++) {
        html += agentKartu(irisan[i], jenis);
      }
      html += agentBilahHalaman(kunci, total, hal, APV_PER);
    }
    html += '</div>';
    return html;
  }

  function agentRender(res) {
    var $muatan = $('#apv_muatan');
    var $totalBadge = $('#apv_badge_total');

    if (!res || typeof res !== 'object') {
      $totalBadge.removeClass('badge-warning badge-light-success').addClass('badge-danger').text('Gagal');
      $muatan.html('<div class="text-danger py-3" style="font-size:13px;">Balasan server tidak dikenali.</div>');
      return;
    }

    if (res.status === 'ERROR' || res.error) {
      $totalBadge.removeClass('badge-warning badge-light-success').addClass('badge-danger').text('Gagal memuat');
      $muatan.html('<div class="alert alert-danger mb-0 py-2 px-3" style="border-radius:8px; font-size:12.5px;">' +
        '<i class="feather icon-alert-triangle mr-1"></i>' + agentEscape(res.error || 'Gagal memuat antrean persetujuan.') + '</div>');
      return;
    }

    APV_DATA = res;

    var tiket = Array.isArray(res.pending) ? res.pending : [];
    var tugas = Array.isArray(res.tugas_pending) ? res.tugas_pending : [];

    var punya_owner = tugas;

    var hitung_owner = (typeof res.owner_count === 'number') ? res.owner_count : punya_owner.length;
    var hitung_tiket = (typeof res.pending_count === 'number') ? res.pending_count : tiket.length;
    var hitung_total = punya_owner.length + tiket.length;

    // Header badge
    if (hitung_total > 0) {
      $totalBadge.removeClass('badge-light-success badge-danger').addClass('badge-warning').text(hitung_total + ' Menunggu Keputusan');
    } else {
      $totalBadge.removeClass('badge-warning badge-danger').addClass('badge-light-success').html('<i class="feather icon-check mr-1"></i> Semua Selesai');
    }

    // Tab counter & Hub header total
    var $tabBadge = $('#badge_count_agent');
    var prevCount = parseInt($tabBadge.data('prev-count'));
    if (isNaN(prevCount)) { prevCount = 0; }
    $tabBadge.data('prev-count', hitung_total);
    $tabBadge.text(hitung_total);
    if (hitung_total > 0) {
      $tabBadge.removeClass('badge-light text-muted badge-danger').addClass('badge-primary');
    } else {
      $tabBadge.removeClass('badge-primary badge-danger').addClass('badge-light text-muted');
    }

    var $hubTotal = $('#hub_total_count');
    var curHubTotal = parseInt($hubTotal.text()) || 0;
    var newHubTotal = Math.max(0, curHubTotal - prevCount + hitung_total);
    $hubTotal.text(newHubTotal);
    if (newHubTotal === 0) {
      $('#hub_total_badge').removeClass('badge-warning').addClass('badge-light-success').html('<i class="feather icon-check mr-1"></i> Semua Pengajuan Telah Selesai');
    } else {
      $('#hub_total_badge').removeClass('badge-light-success').addClass('badge-warning').html('<span id="hub_total_count">' + newHubTotal + '</span> Menunggu Persetujuan');
    }

    // Sub-badges & Per halaman
    $('#apv_ringkasan').html(
      '<span class="badge badge-light-primary" style="font-size:11.5px; border-radius:8px; padding:6px 10px; font-weight:600;">Perlu keputusan Bapak: ' + hitung_owner + '</span>' +
      '<span class="badge badge-light-secondary" style="font-size:11.5px; border-radius:8px; padding:6px 10px; font-weight:600;">Tiket agen: ' + hitung_tiket + '</span>' +
      '<span class="d-inline-flex align-items-center ml-auto" style="gap:6px;">' +
        '<small class="text-muted" style="font-size:11.5px;">Per halaman:</small>' +
        '<select id="apv_per" class="form-control form-control-sm" style="border-radius:8px; font-size:11.5px; height:auto; padding:2px 8px; width:auto; display:inline-block;">' +
          '<option value="10"' + (APV_PER === 10 ? ' selected' : '') + '>10</option>' +
          '<option value="25"' + (APV_PER === 25 ? ' selected' : '') + '>25</option>' +
          '<option value="50"' + (APV_PER === 50 ? ' selected' : '') + '>50</option>' +
        '</select>' +
      '</span>'
    );

    var html = '';
    html += agentKelompok('Perlu keputusan Bapak (Owner)', 'Menunggu ACC Owner', punya_owner, 'tugas', 'Tidak ada tugas yang menunggu keputusan Bapak saat ini.', 'owner');
    html += agentKelompok('Tiket (persetujuan agen)', 'Tiket agen AI yang menunggu ACC', tiket, 'tiket', 'Tidak ada tiket yang menunggu ACC saat ini.', 'tiket');

    $muatan.html(html);
  }

  function agentLoad() {
    var $muatan = $('#apv_muatan');
    $muatan.html('<div class="text-center text-muted py-4" style="font-size:13px;"><i class="feather icon-loader fa-spin mr-1"></i> Memuat antrean persetujuan agen…</div>');

    var data = {};
    data[AGENT_CSRF_NAME] = agentCsrf();

    $.ajax({
      url: AGENT_PENDING_URL,
      type: 'POST',
      dataType: 'json',
      data: data,
      headers: { 'X-CSRF-TOKEN': agentCsrf() }
    }).done(function (res) {
      if (res && res.csrf_hash) {
        $('#agent_csrf').val(res.csrf_hash);
        $('input[name="' + AGENT_CSRF_NAME + '"]').val(res.csrf_hash);
      }
      agentRender(res);
    }).fail(function () {
      $('#apv_muatan').html('<div class="text-center text-danger py-4">Gagal menghubungi ISKOM AI-OS di VPS. Cek koneksi gateway.</div>');
      $('#badge_count_agent').text('!').removeClass('badge-primary').addClass('badge-danger');
      $('#apv_badge_total').removeClass('badge-warning badge-light-success').addClass('badge-danger').text('Gagal');
    });
  }

  function agentPutuskan(id, action, $btn, reason) {
    if (!id) return;
    var teksAsal = $btn ? $btn.html() : '';
    if ($btn) { $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>'); }

    var data = {
      approval_id: id,
      action: action,
      reason: reason || '',
      note: reason || '',
      catatan: reason || '',
      decided_by: 'owner_iskom'
    };
    data[AGENT_CSRF_NAME] = agentCsrf();

    $.ajax({
      url: AGENT_DECIDE_URL,
      type: 'POST',
      dataType: 'json',
      data: data,
      headers: { 'X-CSRF-TOKEN': agentCsrf() }
    }).done(function (res) {
      if (res && res.csrf_hash) {
        $('#agent_csrf').val(res.csrf_hash);
        $('input[name="' + AGENT_CSRF_NAME + '"]').val(res.csrf_hash);
      }
      if (res && (res.status === 'SUCCESS' || res.status === 'success' || res.status === 'OK')) {
        var tanda = (action === 'APPROVED') ? 'disetujui (ACC). Diteruskan ke Divisi IT.' : 'ditolak. Agen menghentikan pekerjaannya.';
        if (reason) {
          tanda += ' (Catatan: ' + reason + ')';
        }
        agentPesan('sukses', 'Tiket ' + id + ' ' + tanda);
      } else {
        var err = (res && (res.error || res.message)) || 'Gagal memproses keputusan.';
        agentPesan('gagal', 'Gagal memproses ' + id + ': ' + err);
      }
    }).fail(function () {
      agentPesan('gagal', 'Gagal menghubungi server untuk ' + id + '. Coba lagi.');
    }).always(function () {
      if ($btn) { $btn.prop('disabled', false).html(teksAsal); }
      agentLoad();
    });
  }

  var currentConfirmId = null;
  var currentConfirmAction = null;
  var $currentConfirmBtn = null;

  function agentFindItem(id) {
    if (!APV_DATA) return null;
    var all = (APV_DATA.pending || []).concat(APV_DATA.tugas_pending || []);
    for (var i = 0; i < all.length; i++) {
      if (String(all[i].approval_id) === String(id)) return all[i];
    }
    return null;
  }

  function agentBukaModal(id, action, $btn) {
    currentConfirmId = id;
    currentConfirmAction = action;
    $currentConfirmBtn = $btn;

    var item = agentFindItem(id) || {};
    var isApproved = (action === 'APPROVED');
    var agentName = item.agent_name || ($btn ? $btn.data('agent') : '') || 'Agen';
    var ringkas = item.summary || item.task || ($btn ? $btn.data('title') : '') || 'Tiket Persetujuan';

    var colorTheme = isApproved ? '#10b981' : '#ef4444';
    var titleText = isApproved ? 'Konfirmasi Setujui (ACC)' : 'Konfirmasi Tolak';
    var subText = isApproved
      ? 'Apakah Anda yakin ingin menyetujui (ACC) permohonan ini?'
      : 'Apakah Anda yakin ingin menolak permohonan ini?';
    var iconClass = isApproved ? 'feather icon-check-circle' : 'feather icon-x-circle';

    $('#modal_agent_confirm_icon_box')
      .css('background-color', isApproved ? 'rgba(16, 185, 129, 0.15)' : 'rgba(239, 68, 68, 0.15)');
    $('#modal_agent_confirm_icon')
      .attr('class', iconClass)
      .css('color', colorTheme);
    $('#modal_agent_confirm_title')
      .text(titleText)
      .css('color', colorTheme);
    $('#modal_agent_confirm_subtitle').text(subText);
    $('#modal_agent_confirm_id').text(id ? ('#' + String(id).replace(/^#/, '')) : '-');
    $('#modal_agent_confirm_agent').text(agentName);
    $('#modal_agent_confirm_summary').text(ringkas);

    var reasonLabel = isApproved ? 'Catatan Persetujuan (Opsional)' : 'Alasan Penolakan (Opsional)';
    var reasonPlaceholder = isApproved ? 'Contoh: Lanjut merge ke branch main' : 'Contoh: Revisi kembali format data';
    $('#modal_agent_confirm_reason_label').text(reasonLabel);
    $('#modal_agent_confirm_reason').val('').attr('placeholder', reasonPlaceholder);

    var $btnSubmit = $('#modal_agent_confirm_btn_submit');
    if (isApproved) {
      $btnSubmit.removeClass('btn-danger').addClass('btn-success')
        .css({ 'background-color': '#10b981', 'border-color': '#10b981' })
        .html('<i class="feather icon-check mr-1"></i> Ya, Setujui');
    } else {
      $btnSubmit.removeClass('btn-success').addClass('btn-danger')
        .css({ 'background-color': '#ef4444', 'border-color': '#ef4444' })
        .html('<i class="feather icon-x mr-1"></i> Ya, Tolak');
    }

    $('#modal_agent_confirm').modal('show');
    setTimeout(function () {
      $('#modal_agent_confirm_reason').focus();
    }, 400);
  }

  $(document).on('click', '.apv-setujui', function (e) {
    e.preventDefault();
    agentBukaModal($(this).data('id'), 'APPROVED', $(this));
  });

  $(document).on('click', '.apv-tolak', function (e) {
    e.preventDefault();
    agentBukaModal($(this).data('id'), 'REJECTED', $(this));
  });

  $(document).on('click', '#modal_agent_confirm_btn_submit', function () {
    var reason = $.trim($('#modal_agent_confirm_reason').val());
    var id = currentConfirmId;
    var action = currentConfirmAction;
    var $btn = $currentConfirmBtn;

    $('#modal_agent_confirm').modal('hide');
    if (id && action) {
      agentPutuskan(id, action, $btn, reason);
    }
  });

  $(document).on('click', '.apv-hal', function (ev) {
    ev.preventDefault();
    if ($(this).prop('disabled')) return;
    var kunci = $(this).data('kunci');
    if (!kunci || !(kunci in APV_HAL)) return;

    var nomor = $(this).data('hal');
    var arah  = $(this).data('arah');
    var kini  = parseInt(APV_HAL[kunci], 10) || 1;

    if (nomor !== undefined && nomor !== null && nomor !== '') {
      APV_HAL[kunci] = parseInt(nomor, 10) || 1;
    } else if (arah === 'prev') {
      APV_HAL[kunci] = Math.max(1, kini - 1);
    } else if (arah === 'next') {
      APV_HAL[kunci] = kini + 1;
    }

    if (APV_DATA) {
      agentRender(APV_DATA);
      var elK = document.getElementById('apv_kelompok_' + kunci);
      if (elK && typeof elK.scrollIntoView === 'function') {
        try { elK.scrollIntoView({ block: 'nearest' }); } catch (e) {}
      }
    }
  });

  $(document).on('change', '#apv_per', function () {
    var nilai = parseInt($(this).val(), 10);
    if (!(nilai === 10 || nilai === 25 || nilai === 50)) nilai = 10;
    APV_PER = nilai;
    APV_HAL = { owner: 1, tiket: 1 };
    if (APV_DATA) agentRender(APV_DATA);
  });

  $(document).on('click', '#agent_refresh', function () { agentLoad(); });
  $(document).on('click', '#tab-agent-link', function () { agentLoad(); });
  $(function () { agentLoad(); });

</script>
<?php
    }
}
?>
