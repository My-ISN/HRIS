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
        // 1. Query Pending To-Do List Staf (is_done = 1 and approval_status = 0 and yeeted_at IS NULL)
        $pending_todos = [];
        try {
            $q_todo = $db_ci->query("
                SELECT t.*, u.first_name, u.last_name, u.profile_photo, d.department_name
                FROM ci_todo_items t
                LEFT JOIN ci_erp_users u ON t.user_id = u.user_id
                LEFT JOIN ci_erp_users_details sd ON u.user_id = sd.user_id
                LEFT JOIN ci_departments d ON sd.department_id = d.department_id
                WHERE t.is_done = 1 AND t.approval_status = 0 AND t.yeeted_at IS NULL
                ORDER BY t.todo_item_id DESC LIMIT 30
            ");
            if ($q_todo && is_object($q_todo) && method_exists($q_todo, 'getResultArray')) {
                $pending_todos = $q_todo->getResultArray() ?: [];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error fetching pending todos: ' . $e->getMessage());
            $pending_todos = [];
        }

        // 2. Query Pending Ide Kreatif (status = 0)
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

        $cnt_todo   = count($pending_todos);
        $cnt_idea   = count($pending_ideas);
        $cnt_att    = count($pending_attendance);
        $cnt_bor    = count($pending_borrowings);
        $cnt_lev    = count($pending_leaves);
        $cnt_reim   = count($pending_reimbursements);
        $total_pending = $cnt_todo + $cnt_idea + $cnt_att + $cnt_bor + $cnt_lev + $cnt_reim;

        // Tentukan tab aktif pertama: prioritas tab yang memiliki data > 0
        $active_tab = 'todo';
        if ($cnt_todo > 0) {
            $active_tab = 'todo';
        } elseif ($cnt_idea > 0) {
            $active_tab = 'idea';
        } elseif ($cnt_att > 0) {
            $active_tab = 'att';
        } elseif ($cnt_bor > 0) {
            $active_tab = 'bor';
        } elseif ($cnt_lev > 0) {
            $active_tab = 'lev';
        } elseif ($cnt_reim > 0) {
            $active_tab = 'reim';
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
            <small class="text-muted">Kelola persetujuan to-do list, ide kreatif, absensi manual, peminjaman barang, dan cuti staf</small>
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
          
          <!-- Tab 1: To-Do List Staf -->
          <li class="nav-item" role="presentation">
            <a class="nav-link <?= $active_tab === 'todo' ? 'active' : '' ?>" id="tab-todo-link" data-toggle="pill" href="#tab-todo" role="tab" aria-controls="tab-todo" aria-selected="<?= $active_tab === 'todo' ? 'true' : 'false' ?>" style="border-radius:10px; font-size:13px; font-weight:600; padding:8px 16px; display:flex; align-items:center; gap:8px;">
              <i class="feather icon-check-circle"></i> To-Do List Staf
              <span class="badge badge-pill <?= $cnt_todo > 0 ? 'badge-primary' : 'badge-light text-muted' ?>" id="badge_count_todo"><?= $cnt_todo ?></span>
            </a>
          </li>

          <!-- Tab 2: Ide Kreatif -->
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
          <!-- TAB 1: TO-DO LIST STAF                          -->
          <!-- ═══════════════════════════════════════════════ -->
          <div class="tab-pane fade <?= $active_tab === 'todo' ? 'show active' : '' ?>" id="tab-todo" role="tabpanel" aria-labelledby="tab-todo-link">
            
            <div id="empty_state_todo" class="text-center py-5 text-muted <?= $cnt_todo > 0 ? 'd-none' : '' ?>">
              <i class="feather icon-check-circle text-success" style="font-size:32px; display:block; margin-bottom:8px;"></i>
              <div style="font-weight:600; font-size:14px; color:#334155;">Semua To-Do List Staf Telah Diverifikasi!</div>
              <small class="text-muted">Tidak ada pengajuan penyelesaian to-do list yang pending saat ini.</small>
            </div>

            <div class="table-responsive <?= $cnt_todo == 0 ? 'd-none' : '' ?>" id="table_wrapper_todo" style="max-height:360px; overflow-y:auto;">
              <table class="table table-hover align-middle mb-0" style="font-size:13px;">
                <thead class="bg-light" style="position:sticky; top:0; z-index:2; border-bottom:1.5px solid #e2e8f0;">
                  <tr>
                    <th style="padding:12px 18px; color:#475569; font-weight:700; width:220px; min-width:200px;">Staf</th>
                    <th style="padding:12px 18px; color:#475569; font-weight:700;">Deskripsi Tugas & Persetujuan</th>
                  </tr>
                </thead>
                <tbody id="tbody_todo">
                  <?php foreach ($pending_todos as $item): 
                    $photo = !empty($item['profile_photo']) ? base_url('uploads/users/thumb/' . $item['profile_photo']) : base_url('assets/images/user/avatar-1.jpg');
                    $name = esc($item['first_name'] . ' ' . $item['last_name']);
                  ?>
                  <tr id="row_todo_<?= $item['todo_item_id'] ?>">
                    <td style="padding:14px 18px; vertical-align:top;">
                      <div class="d-flex align-items-center">
                        <img src="<?= $photo ?>" alt="avatar" class="rounded-circle mr-2" style="width:36px; height:36px; object-fit:cover; border:1px solid #cbd5e1; flex-shrink:0;" onerror="this.src='<?= base_url('assets/images/user/avatar-1.jpg') ?>'">
                        <div>
                          <div style="font-weight:700; color:#1e293b; line-height:1.2;"><?= $name ?></div>
                          <small class="text-muted" style="font-size:11.5px;"><?= esc($item['department_name'] ?? 'Staff') ?></small>
                        </div>
                      </div>
                    </td>
                    <td style="padding:14px 18px; vertical-align:top;">
                      <div style="color:#1e293b; font-size:13px; font-weight:500; line-height:1.6; word-break:break-word; white-space:normal; margin-bottom:8px;">
                        <?= nl2br(esc($item['description'])) ?>
                      </div>
                      <div class="d-flex align-items-center justify-content-between flex-wrap pt-2" style="gap:10px; border-top:1px dashed #e2e8f0;">
                        <div style="color:#64748b; font-size:11.5px; display:inline-flex; align-items:center;">
                          <i class="feather icon-clock mr-1" style="font-size:12.5px; color:#94a3b8;"></i>
                          <span>Selesai: <?= !empty($item['done_at']) ? date('d M Y, H:i', strtotime($item['done_at'])) : date('d M Y, H:i', strtotime($item['created_at'])) ?></span>
                        </div>
                        <div class="btn-group" role="group">
                          <button type="button" class="btn btn-sm btn-success waves-effect btn-acc-todo" data-id="<?= $item['todo_item_id'] ?>" style="border-radius:6px 0 0 6px; font-size:11.5px; font-weight:700; padding:4px 14px; box-shadow:none;">
                            <i class="feather icon-check mr-1"></i> ACC
                          </button>
                          <button type="button" class="btn btn-sm btn-danger waves-effect btn-tolak-todo" data-id="<?= $item['todo_item_id'] ?>" style="border-radius:0 6px 6px 0; font-size:11.5px; font-weight:700; padding:4px 14px; box-shadow:none;">
                            <i class="feather icon-x mr-1"></i> Tolak
                          </button>
                        </div>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

          </div>

          <!-- ═══════════════════════════════════════════════ -->
          <!-- TAB 2: IDE KREATIF STAF                         -->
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

          </div>

          <!-- ═══════════════════════════════════════════════ -->
          <!-- TAB 7: PERSETUJUAN AGEN AI (ISKOM AI-OS / VPS)  -->
          <!-- ═══════════════════════════════════════════════ -->
          <div class="tab-pane fade" id="tab-agent" role="tabpanel" aria-labelledby="tab-agent-link">

            <input type="hidden" id="agent_csrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">

            <div class="px-4 pt-3 pb-2 d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;">
              <div>
                <div style="font-weight:700; font-size:13px; color:#1e293b;">Antrean ACC pekerjaan Agen AI</div>
                <small class="text-muted" style="font-size:11px;">
                  Agen menyusun, Owner yang memutuskan. Setelah ACC, pekerjaan diteruskan ke Divisi IT untuk merge.
                </small>
              </div>
              <button type="button" class="btn btn-sm btn-outline-primary" id="agent_refresh" style="border-radius:8px; font-size:11px; font-weight:700;">
                <i class="feather icon-refresh-cw mr-1"></i> Muat ulang
              </button>
            </div>

            <div class="table-responsive" style="max-height:360px; overflow-y:auto;">
              <table class="table table-hover mb-0" style="font-size:12px;">
                <thead style="background:#f8fafc;">
                  <tr>
                    <th style="font-size:11px; font-weight:700; color:#64748b; border-top:none;">AGEN</th>
                    <th style="font-size:11px; font-weight:700; color:#64748b; border-top:none;">PEKERJAAN YANG MENUNGGU ACC</th>
                    <th style="font-size:11px; font-weight:700; color:#64748b; border-top:none; text-align:right;">KEPUTUSAN</th>
                  </tr>
                </thead>
                <tbody id="agent_table_body">
                  <tr><td colspan="3" class="text-center text-muted py-4">Memuat antrean…</td></tr>
                </tbody>
              </table>
            </div>

          </div>

        </div>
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
    });
  }

  // 1. TO-DO LIST ACC & TOLAK
  $(document).on('click', '.btn-acc-todo', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

    $.ajax({
      url: '<?= site_url("erp/todo/quick_approve_todo") ?>',
      type: 'POST',
      dataType: 'json',
      data: {
        todo_id: id,
        action: 'approve',
        '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
      },
      success: function(res) {
        if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
        if (res.error) {
          toastr.error(res.error);
          $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
        } else {
          toastr.success(res.result || 'To-Do berhasil disetujui (ACC)');
          handleRowRemoval('#row_todo_' + id, 'todo');
        }
      },
      error: function() {
        toastr.error('Terjadi kesalahan jaringan.');
        $btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> ACC');
      }
    });
  });

  $(document).on('click', '.btn-tolak-todo', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var $btn = $(this);

    Swal.fire({
title: "Tolak To-Do List?",
      text: "Tugas ini akan dikembalikan ke status belum selesai agar staf memperbaikinya:",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Ya, Tolak!",
      cancelButtonText: "Batal",
      confirmButtonColor: "#dc3545"
    }).then((result) => {
      if (!result.isConfirmed) return;
$btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin"></i>');

      $.ajax({
        url: '<?= site_url("erp/todo/quick_approve_todo") ?>',
        type: 'POST',
        dataType: 'json',
        data: {
          todo_id: id,
          action: 'reject',
          '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || ''
        },
        success: function(res) {
          if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
          if (res.error) {
            toastr.error(res.error);
            $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
          } else {
            toastr.warning(res.result || 'To-Do telah ditolak.');
            handleRowRemoval('#row_todo_' + id, 'todo');
          }
        },
        error: function() {
          toastr.error('Terjadi kesalahan jaringan.');
          $btn.prop('disabled', false).html('<i class="feather icon-x mr-1"></i> Tolak');
        }
      });
    });
  });

  // 2. IDE KREATIF ACC & TOLAK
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

})();
  // ══════════════════════════════════════════════════════════════
  // TAB 7: PERSETUJUAN AGEN AI  (ISKOM AI-OS di VPS, lewat gateway HRIS)
  // ══════════════════════════════════════════════════════════════
  var AGENT_PENDING_URL = '<?= site_url("erp/agent-approval/pending") ?>';
  var AGENT_DECIDE_URL  = '<?= site_url("erp/agent-approval/decide") ?>';
  var AGENT_CSRF_NAME   = '<?= csrf_token() ?>';

  function agentCsrf() {
    return $('#agent_csrf').val() || $('input[name="' + AGENT_CSRF_NAME + '"]').val() || '';
  }

  function agentEscape(teks) {
    return String(teks == null ? '' : teks)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function agentLoad() {
    var $body = $('#agent_table_body');
    $body.html('<tr><td colspan="3" class="text-center text-muted py-4">Memuat antrean…</td></tr>');

    var data = {};
    data[AGENT_CSRF_NAME] = agentCsrf();

    $.ajax({
      url: AGENT_PENDING_URL,
      type: 'POST',
      dataType: 'json',
      data: data,
      headers: { 'X-CSRF-TOKEN': agentCsrf() }
    }).done(function (res) {
      if (res && res.csrf_hash) { $('#agent_csrf').val(res.csrf_hash); }
      agentRender(res);
    }).fail(function () {
      $('#agent_table_body').html('<tr><td colspan="3" class="text-center text-danger py-4">Gagal menghubungi ISKOM AI-OS di VPS. Cek koneksi gateway.</td></tr>');
      $('#badge_count_agent').text('!').removeClass('badge-primary').addClass('badge-danger');
    });
  }

  function agentRender(res) {
    var list = (res && res.pending) || [];
    var $badge = $('#badge_count_agent');

    // sesuaikan total di header: buang hitungan lama tab ini, pasang yang baru
    var $total = $('#hub_total_count');
    var lama = parseInt($badge.text());
    if (!isNaN(lama)) {
      $total.text(Math.max(0, (parseInt($total.text()) || 0) - lama + list.length));
    }
    $badge.text(list.length);
    if (list.length > 0) {
      $badge.removeClass('badge-light text-muted badge-danger').addClass('badge-primary');
    } else {
      $badge.removeClass('badge-primary badge-danger').addClass('badge-light text-muted');
    }

    if (res && res.status === 'ERROR') {
      $('#agent_table_body').html('<tr><td colspan="3" class="text-center text-danger py-4">' + agentEscape(res.error || 'Gagal memuat antrean.') + '</td></tr>');
      return;
    }
    if (!list.length) {
      $('#agent_table_body').html('<tr><td colspan="3" class="text-center text-muted py-4">Tidak ada pekerjaan agen yang menunggu ACC saat ini.</td></tr>');
      return;
    }

    var html = '';
    list.forEach(function (t) {
      var ringkas = t.summary ? String(t.summary) : (t.task || '');
      if (ringkas.length > 320) { ringkas = ringkas.substring(0, 320) + '…'; }
      html += '<tr>' +
        '<td style="width:200px; vertical-align:top;">' +
          '<div style="font-weight:700; font-size:13px; color:#1e293b;">' + agentEscape(t.agent_name || '-') + '</div>' +
          '<div class="text-muted" style="font-size:11px;">' + agentEscape(t.agent_id || '') + ' · ' + agentEscape(t.category || '') + '</div>' +
        '</td>' +
        '<td style="vertical-align:top;">' +
          '<div style="font-size:13px; color:#334155; white-space:pre-wrap;">' + agentEscape(ringkas) + '</div>' +
          '<div class="text-muted" style="font-size:11px; margin-top:5px;">' +
            '<i class="feather icon-hash"></i> ' + agentEscape(t.approval_id || '') +
            ' · ' + agentEscape(t.created_at || '') +
          '</div>' +
        '</td>' +
        '<td style="width:190px; text-align:right; white-space:nowrap; vertical-align:middle;">' +
          '<div class="btn-group btn-group-sm">' +
            '<button type="button" class="btn btn-success btn-acc-agent" data-id="' + agentEscape(t.approval_id) + '" style="border-radius:6px 0 0 6px; font-size:11px; font-weight:700; padding:5px 12px;">' +
              '<i class="feather icon-check mr-1"></i> ACC</button>' +
            '<button type="button" class="btn btn-danger btn-tolak-agent" data-id="' + agentEscape(t.approval_id) + '" style="border-radius:0 6px 6px 0; font-size:11px; font-weight:700; padding:5px 12px;">' +
              '<i class="feather icon-x mr-1"></i> Tolak</button>' +
          '</div>' +
        '</td>' +
      '</tr>';
    });
    $('#agent_table_body').html(html);
  }

  function agentDecide(id, action, $btn) {
    $btn.prop('disabled', true);
    var data = { approval_id: id, action: action };
    data[AGENT_CSRF_NAME] = agentCsrf();

    $.ajax({
      url: AGENT_DECIDE_URL,
      type: 'POST',
      dataType: 'json',
      data: data,
      headers: { 'X-CSRF-TOKEN': agentCsrf() }
    }).done(function (res) {
      if (res && res.csrf_hash) { $('#agent_csrf').val(res.csrf_hash); }
      if (res && res.status === 'SUCCESS') {
        if (action === 'APPROVED') {
          toastr.success('Tiket ' + id + ' di-ACC. Diteruskan ke Divisi IT untuk merge atas ACC Anda.');
        } else {
          toastr.warning('Tiket ' + id + ' ditolak. Agen menghentikan pekerjaannya.');
        }
        agentLoad();
      } else {
        toastr.error((res && res.error) || 'Gagal memproses keputusan.');
        $btn.prop('disabled', false);
      }
    }).fail(function () {
      toastr.error('Gagal menghubungi server. Coba lagi.');
      $btn.prop('disabled', false);
    });
  }

  $(document).on('click', '.btn-acc-agent', function () {
    agentDecide($(this).data('id'), 'APPROVED', $(this));
  });

  $(document).on('click', '.btn-tolak-agent', function () {
    var id = $(this).data('id');
    var $btn = $(this);
    if (window.confirm('Tolak tiket ' + id + '?\nAgen akan menghentikan pekerjaan ini.')) {
      agentDecide(id, 'REJECTED', $btn);
    }
  });

  $(document).on('click', '#agent_refresh', function () { agentLoad(); });

  // Muat antrean begitu tab dibuka (dan sekali di awal supaya badge terisi)
  $(document).on('click', '#tab-agent-link', function () { agentLoad(); });
  $(function () { if (typeof $().tab !== 'undefined') { /* bootstrap 4 pill */ } agentLoad(); });

</script>
<?php
    }
}
?>
