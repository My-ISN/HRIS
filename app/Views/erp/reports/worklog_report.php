<?php
use App\Models\UsersModel;
use App\Models\SystemModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<style>
/* Stat Cards Styles like Bugs module */
.exp-stat-card {
  background: #fff;
  border-radius: 12px;
  padding: 18px 22px;
  box-shadow: 0 1px 5px rgba(0,0,0,.06);
  border: 1.5px solid transparent;
  height: 100%;
  cursor: pointer;
  transition: all 0.15s ease;
}
.exp-stat-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 14px rgba(0,0,0,.09);
}
.exp-stat-card.active {
  border-color: #2563eb !important;
  background: #f0f7ff !important;
}
.exp-stat-label { font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
.exp-stat-value { font-size: 26px; font-weight: 800; margin-top: 4px; line-height: 1.1; }
.exp-stat-sub   { font-size: 11.5px; color: #64748b; margin-top: 4px; font-weight: 500; }

/* Staff Selector Grid Cards (Spacious 4-Col Layout) */
.staff-select-card {
  background: #ffffff;
  border: 1.5px solid #e2e8f0;
  border-radius: 12px;
  padding: 14px 16px;
  cursor: pointer;
  transition: all 0.15s ease;
  height: 100%;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.staff-select-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
  border-color: #cbd5e1;
}
.staff-select-card.active {
  border-color: #2563eb !important;
  background: #f0f7ff !important;
  box-shadow: 0 4px 14px rgba(37, 99, 235, 0.15);
}
.staff-mini-avatar {
  width: 42px; height: 42px; border-radius: 10px; object-fit: cover;
  background: #eff6ff; color: #2563eb; font-weight: 800; font-size: 14px;
  display: flex; align-items: center; justify-content: center; flex-shrink: 0;
  border: 1px solid #bfdbfe;
}
.progress-mini-bar {
  height: 6px; border-radius: 99px; background: #e2e8f0; overflow: hidden; margin-top: 10px;
}
.progress-mini-fill {
  height: 100%; border-radius: 99px; background: linear-gradient(90deg, #2563eb, #0ea5e9);
}

/* Todolist Feed Rows (Strict Margin Layout) */
.todo-feed-container { display: flex; flex-direction: column; gap: 10px; }
.todo-row-card {
  background: #ffffff;
  border: 1.5px solid #e2e8f0;
  border-radius: 12px;
  padding: 14px 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  transition: all 0.15s ease;
}
.todo-row-card:hover {
  border-color: #cbd5e1;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
  background: #fafcfd;
}
.todo-icon-check {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  background: #f0fdf4;
  border: 1.5px solid #bbf7d0;
  color: #16a34a;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-right: 14px;
  align-self: flex-start;
  margin-top: 2px;
}
.todo-title-text {
  font-size: 13.5px;
  font-weight: 700;
  color: #0f172a;
  line-height: 1.45;
  margin-bottom: 4px;
  word-break: break-word;
}
.todo-meta-text {
  font-size: 11.5px;
  color: #64748b;
  line-height: 1.35;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
}

.search-input-clean {
  padding: 8px 14px 8px 36px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 13px; outline: none; width: 100%;
}
.search-input-clean:focus { border-color: #2563eb; }

/* Custom Badge Styles (Zero Purple) */
.badge-blue-subtle { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; font-weight: 600; padding: 3px 8px; border-radius: 6px; font-size: 11px; }
.badge-green-subtle { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-weight: 700; padding: 2px 7px; border-radius: 6px; font-size: 10px; white-space: nowrap; flex-shrink: 0; }
.badge-slate-subtle { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 11px; display: inline-block; }
</style>

<!-- Header Title -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div>
        <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
          Worklog Report Per Staf
        </h4>
        <small class="text-muted">Pantau pencapaian worklog staf secara instan tanpa perlu submit filter — Bulan <?= $current_month_name ?></small>
      </div>
      <div class="d-flex align-items-center flex-wrap gap-2">
        <!-- Month Picker Widget -->
        <div class="d-flex align-items-center bg-white p-1" style="border-radius:10px; border:1.5px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,.04);">
          <a href="<?= site_url('erp/reports/worklog?month_year=' . $prev_month_year) ?>" class="btn btn-sm btn-light p-1 px-2 text-muted" title="Bulan Sebelumnya" style="border-radius:6px; line-height:1;">
            <i class="feather icon-chevron-left"></i>
          </a>
          <div class="d-flex align-items-center px-2">
            <i class="feather icon-calendar text-primary mr-2" style="font-size:14px;"></i>
            <input type="month" id="worklog_month_picker" value="<?= $selected_month_year ?>" 
                   onchange="changeWorklogMonth(this.value)"
                   class="form-control form-control-sm border-0 font-weight-bold p-0 text-dark bg-transparent" 
                   style="width: 130px; height: auto; cursor: pointer; font-size: 13px; outline: none; box-shadow: none;">
          </div>
          <a href="<?= site_url('erp/reports/worklog?month_year=' . $next_month_year) ?>" class="btn btn-sm btn-light p-1 px-2 text-muted" title="Bulan Berikutnya" style="border-radius:6px; line-height:1;">
            <i class="feather icon-chevron-right"></i>
          </a>
          <?php if (!$is_current_month): ?>
            <a href="<?= site_url('erp/reports/worklog') ?>" class="btn btn-sm btn-light-primary py-1 px-2 ml-1" style="border-radius:6px; font-size:11.5px; font-weight:600;">
              Bulan Ini
            </a>
          <?php endif; ?>
        </div>

        <a href="<?= site_url('erp/estimates-list') ?>" class="btn btn-outline-primary btn-sm" style="border-radius:8px;font-weight:600;padding:6px 12px;">
          <i class="feather icon-plus mr-1"></i> Input Worklog Baru
        </a>
        <button class="btn btn-outline-secondary btn-sm" onclick="window.location.reload();" style="border-radius:8px;font-weight:600;padding:6px 12px;">
          <i class="feather icon-refresh-cw mr-1"></i> Refresh
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Panel Kinerja Agen AI (hari ini) — hanya tampil untuk Super Admin / staff role 1 -->
<?= view('erp/reports/worklog_agen_ai') ?>

<!-- Overview Metric Cards -->
<div class="row mb-3">
  <div class="col-xl-4 col-md-6 mb-2">
    <div class="exp-stat-card active" onclick="filterByStaff(0)" id="card_stat_all">
      <div class="exp-stat-label">Total Worklog Terinput (<?= $is_current_month ? 'Bulan Ini' : $current_month_name ?>)</div>
      <div class="exp-stat-value text-primary"><?= $total_company_done ?> Worklogs</div>
      <div class="exp-stat-sub">Akumulasi seluruh staf</div>
    </div>
  </div>
  <div class="col-xl-4 col-md-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Target Worklog</div>
      <div class="exp-stat-value" style="color: #16a34a;"><?= $total_company_target ?> Worklogs</div>
      <div class="exp-stat-sub">Target bulanan gabungan</div>
    </div>
  </div>
  <div class="col-xl-4 col-md-12 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Pencapaian Rata-Rata</div>
      <?php 
        $company_pct = ($total_company_target > 0) ? min(100, round(($total_company_done / $total_company_target) * 100)) : 0;
      ?>
      <div class="exp-stat-value" style="color: #2563eb;"><?= $company_pct ?>%</div>
      <div class="exp-stat-sub"><?= count($staff_summary) ?> Staf aktif terpantau</div>
    </div>
  </div>
</div>

<!-- Quick Staff Selector Cards (Spacious 4-Col Layout with Search) -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-header bg-white py-3 border-bottom-0">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h6 class="m-0 font-weight-bold" style="color:#1a202c;">
        <i class="feather icon-users text-primary mr-1"></i> Klik Staf Untuk Filter Instan
      </h6>
      <div class="position-relative" style="min-width: 220px;">
        <i class="feather icon-search position-absolute" style="left:10px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:12px;"></i>
        <input type="text" id="search_staff_card" class="form-control form-control-sm" style="padding-left:30px;border-radius:8px;font-size:12px;" placeholder="Cari nama staf..." onkeyup="filterStaffCards()" />
      </div>
    </div>
  </div>
  <div class="card-body pt-0 pb-3" style="max-height: 380px; overflow-y: auto;">
    <div class="row" id="staff_cards_grid">
      <!-- ALL STAFF CARD -->
      <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 mb-3 staff-card-item" data-name="semua staf all">
        <div class="staff-select-card active" onclick="filterByStaff(0)" id="staff_box_0">
          <div class="d-flex align-items-center mb-2">
            <div class="staff-mini-avatar mr-3" style="background:#2563eb;color:#fff;border:none;">ALL</div>
            <div style="min-width: 0; flex: 1;">
              <div style="font-size:13.5px;font-weight:700;color:#0f172a;">Semua Staf</div>
              <div style="font-size:11.5px;color:#64748b;"><?= count($staff_summary) ?> Orang Terdaftar</div>
            </div>
          </div>
          <div class="progress-mini-bar">
            <div class="progress-mini-fill" style="width: 100%;"></div>
          </div>
        </div>
      </div>

      <!-- INDIVIDUAL STAFF CARDS -->
      <?php foreach ($staff_summary as $st): ?>
        <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 mb-3 staff-card-item" data-name="<?= strtolower($st['name']) ?>">
          <div class="staff-select-card" onclick="filterByStaff(<?= $st['user_id'] ?>)" id="staff_box_<?= $st['user_id'] ?>">
            <div class="d-flex align-items-center mb-2">
              <?php 
                $photo_url = !empty($st['photo']) ? base_url('uploads/users/thumb/' . $st['photo']) : '';
                $initials  = strtoupper(substr($st['name'], 0, 1));
              ?>
              <?php if (!empty($st['photo'])): ?>
                <img src="<?= $photo_url ?>" class="staff-mini-avatar mr-3" alt="Avatar" onerror="this.outerHTML='<div class=\'staff-mini-avatar mr-3\'><?= $initials ?></div>'">
              <?php else: ?>
                <div class="staff-mini-avatar mr-3"><?= $initials ?></div>
              <?php endif; ?>

              <div style="min-width: 0; flex: 1;">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:13px;font-weight:700;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px;" title="<?= esc($st['name']) ?>">
                    <?= esc($st['name']) ?>
                  </span>
                  <?php if ($st['done_today'] > 0): ?>
                    <span class="badge-green-subtle">+<?= $st['done_today'] ?> hari ini</span>
                  <?php endif; ?>
                </div>

                <div class="d-flex align-items-center justify-content-between mt-1" style="font-size:11.5px;color:#64748b;">
                  <span><strong style="color:#2563eb;font-weight:700;"><?= $st['done'] ?></strong> / <?= $st['target'] ?> WL</span>
                  <span style="font-weight:700;color:#0f172a;"><?= $st['percent'] ?>%</span>
                </div>
              </div>
            </div>

            <div class="progress-mini-bar">
              <div class="progress-mini-fill" style="width: <?= $st['percent'] ?>%;"></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Todolist Feed Section -->
<div class="card" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-header bg-white py-3">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h6 class="m-0 font-weight-bold d-flex align-items-center" style="color:#1a202c;">
        <span id="feed_header_title">
          <i class="feather icon-check-square text-success mr-1"></i> Feed Worklog (Semua Staf)
        </span>
        <span class="badge badge-light-primary ml-2" id="feed_count_badge" style="font-size:11.5px;font-weight:700;border-radius:6px;">
          <?= count($items_feed) ?> Worklogs
        </span>
      </h6>
      <div class="position-relative" style="min-width: 280px;">
        <i class="feather icon-search position-absolute" style="left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;"></i>
        <input type="text" id="search_worklog" class="search-input-clean" placeholder="Cari isi worklog atau nama staf..." onkeyup="filterWorklogFeed()" />
      </div>
    </div>
  </div>
  <div class="card-body">
    <div class="todo-feed-container" id="worklog_feed_list">
      <?php if (empty($items_feed)): ?>
        <div class="text-center py-4 text-muted">Belum ada data worklog yang terinput pada bulan <?= $current_month_name ?>.</div>
      <?php else: ?>
        <?php foreach ($items_feed as $item): 
          $staff_full_name = trim(($item['first_name'] ?? '') . ' ' . ($item['last_name'] ?? ''));
          if (empty($staff_full_name)) $staff_full_name = 'User #' . ($item['user_id'] ?? '');
          $item_text = $item['item_name'] ?? '-';
          $search_blob = strtolower($staff_full_name . ' ' . $item_text . ' ' . ($item['estimate_number'] ?? '') . ' ' . ($item['estimate_date'] ?? ''));
        ?>
          <div class="todo-row-card feed-row-item" 
               data-staff-id="<?= (int)($item['user_id'] ?? 0) ?>" 
               data-search="<?= esc($search_blob) ?>">
            <div class="d-flex align-items-start" style="min-width: 0; flex: 1;">
              <div class="todo-icon-check">
                <i class="feather icon-check" style="font-size:15px;"></i>
              </div>
              <div style="min-width: 0; flex: 1;">
                <div class="todo-title-text"><?= esc($item_text) ?></div>
                <div class="todo-meta-text">
                  <span>Oleh: <strong style="color:#0f172a; font-weight:700; margin-left:3px;"><?= esc($staff_full_name) ?></strong></span>
                  <span style="color:#cbd5e1; margin:0 6px;">•</span> 
                  <span style="color:#64748b;"><?= esc($item['designation_name'] ?? 'Staf') ?></span>
                  <?php if (!empty($item['item_qty']) && (int)$item['item_qty'] > 0): ?>
                    <span style="color:#cbd5e1; margin:0 6px;">•</span>
                    <span class="badge-blue-subtle"><?= (int)$item['item_qty'] ?> Item</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <div class="text-right flex-shrink-0 ml-3 align-self-start">
              <span class="badge-slate-subtle">
                <?= !empty($item['estimate_date']) ? date('d M Y', strtotime($item['estimate_date'])) : '-' ?>
              </span>
              <div style="font-size:10.5px; color:#94a3b8; margin-top:4px; font-weight:600;">#<?= esc($item['estimate_number'] ?? '') ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  let selectedStaffId = 0;

  function filterByStaff(staffId) {
    selectedStaffId = staffId;

    // Update active highlight on staff selector cards
    document.querySelectorAll('.staff-select-card').forEach(box => box.classList.remove('active'));
    const targetBox = document.getElementById('staff_box_' + staffId);
    if (targetBox) targetBox.classList.add('active');

    // Update header title
    const headerTitle = document.getElementById('feed_header_title');
    if (staffId === 0) {
      headerTitle.innerHTML = '<i class="feather icon-check-square text-success mr-1"></i> Feed Worklog (Semua Staf)';
    } else {
      headerTitle.innerHTML = '<i class="feather icon-filter text-primary mr-1"></i> Filter Worklog Staf';
    }

    filterWorklogFeed();
  }

  function filterStaffCards() {
    const query = document.getElementById('search_staff_card').value.toLowerCase().trim();
    document.querySelectorAll('.staff-card-item').forEach(card => {
      const name = card.getAttribute('data-name') || '';
      if (query === '' || name.includes(query)) {
        card.style.display = 'block';
      } else {
        card.style.display = 'none';
      }
    });
  }

  function filterWorklogFeed() {
    const query = document.getElementById('search_worklog').value.toLowerCase().trim();
    let visibleCount = 0;

    document.querySelectorAll('.feed-row-item').forEach(item => {
      const staffId = parseInt(item.getAttribute('data-staff-id')) || 0;
      const searchText = item.getAttribute('data-search') || '';

      const matchStaff = (selectedStaffId === 0 || staffId === selectedStaffId);
      const matchSearch = (query === '' || searchText.includes(query));

      if (matchStaff && matchSearch) {
        item.style.display = 'flex';
        visibleCount++;
      } else {
        item.style.display = 'none';
      }
    });

    const badge = document.getElementById('feed_count_badge');
    if (badge) {
      badge.textContent = visibleCount + ' Worklogs';
    }
  }

  function changeWorklogMonth(val) {
    if (val) {
      window.location.href = '<?= site_url("erp/reports/worklog") ?>?month_year=' + val;
    }
  }
</script>
