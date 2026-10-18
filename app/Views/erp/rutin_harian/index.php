<?php
/**
 * @var array $rutin_data
 * @var string $selected_date
 * @var array $ai_agent_jobs
 * @var array $user_info
 * @var array $xin_system
 * @var array $ci_erp_settings
 */
$rutin_data = $rutin_data ?? [];
$selected_date = $selected_date ?? date('Y-m-d');
$summary = $rutin_data['summary'] ?? [];
$staff_list = $rutin_data['staff'] ?? [];
$pesanan_summary = $summary['pesanan'] ?? ['target' => 0, 'actual' => 0, 'pct' => 0, 'completed_staff' => 0, 'total_staff' => 0];
$ai_agent_jobs = $ai_agent_jobs ?? ($rutin_data['ai_agents'] ?? []);
?>

<style>
/* Stat Cards Styles - Benchmark Views/erp/bugs/bugs_list.php */
.exp-stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 16px 20px;
    box-shadow: 0 1px 5px rgba(0, 0, 0, .07);
    border: none;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.exp-stat-label { font-size: 11px; color: #8492a6; font-weight: 500; }
.exp-stat-value { font-size: 22px; font-weight: 700; margin-top: 4px; }
.exp-stat-sub   { font-size: 11px; color: #8492a6; margin-top: 2px; }

/* Filter Buttons */
.filter-btn {
    border-radius: 8px;
    padding: 6px 13px;
    font-size: 12.5px;
    font-weight: 500;
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #475569;
    cursor: pointer;
    transition: all .15s ease;
    display: inline-flex;
    align-items: center;
}
.filter-btn:hover {
    background: #f8fafc;
    color: #1e293b;
    border-color: #cbd5e1;
}
.filter-btn.active {
    background: #1c232f !important;
    color: #fff !important;
    border-color: #1c232f !important;
    font-weight: 600;
    box-shadow: none !important;
}

/* Staff Cards - Clean ERP Style */
.staff-card {
    background: #fff;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 1px 4px rgba(0,0,0,0.04);
    margin-bottom: 12px;
    overflow: hidden;
    transition: all .15s ease;
}
.staff-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
}
.staff-header-area {
    padding: 14px 18px;
    cursor: pointer;
    background: #ffffff;
    transition: background .15s;
}
.staff-header-area:hover {
    background: #f8fafc;
}

/* Task Item in Staff Accordion */
.task-item {
    padding: 8px 12px;
    border-radius: 6px;
    margin-bottom: 5px;
    font-size: 12.5px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: background .15s;
}
.task-item.done {
    background: #ecfdf5;
    border: 1px solid #d1fae5;
    color: #065f46;
}
.task-item.pending {
    background: #fff;
    border: 1px solid #e2e8f0;
    color: #475569;
}

.spin-anim {
    animation: spin 1s linear infinite;
}
@keyframes spin {
    100% { transform: rotate(360deg); }
}
</style>

<!-- Top Title & Controls Header -->
<div class="row mb-3 align-items-center">
    <div class="col-md-6 mb-2 mb-md-0">
        <h4 class="mb-1" style="font-weight:700; color:#1a202c; display:flex; align-items:center; gap:8px;">
            <i class="feather icon-check-square text-primary"></i> Monitoring Rutin & Pesanan Harian Staf
        </h4>
        <div class="text-muted" style="font-size:12px;">
            Tanggal: <strong class="text-dark"><?= htmlspecialchars($rutin_data['formatted_date']) ?></strong> &bull; Pemantauan Real-time
        </div>
    </div>
    <div class="col-md-6 text-md-right">
        <form method="get" action="<?= site_url('erp/rutin-harian') ?>" class="d-inline-flex align-items-center flex-wrap" style="gap:8px;">
            <input type="date" name="date" id="datePicker" class="form-control form-control-sm" style="width:160px; border-radius:8px; border:1px solid #e2e8f0; font-weight:600;" value="<?= htmlspecialchars($selected_date) ?>" onchange="this.form.submit()">
            <button type="submit" class="btn btn-sm btn-primary" style="border-radius:8px; font-weight:600; padding:6px 14px;">
                <i class="feather icon-calendar mr-1"></i>Pilih
            </button>
            <a href="<?= site_url('erp/rutin-harian?date=' . date('Y-m-d')) ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:8px; font-weight:600; padding:6px 14px;">
                Hari Ini
            </a>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnRefreshPage" onclick="reloadRutinData()" title="Muat ulang data secara realtime" style="border-radius:8px; padding:6px 10px;">
                <i class="feather icon-refresh-cw" id="refreshIcon"></i>
            </button>
        </form>
    </div>
</div>

<!-- Tab Switcher Halaman Utama: Staf Operasional & Pesanan vs Agen AI Terjadwal -->
<div class="d-flex align-items-center mb-3">
    <div style="background:#f1f5f9; padding:4px; border-radius:8px; display:inline-flex; gap:4px; border:1px solid #e2e8f0;">
        <button type="button" class="btn btn-sm page-tab-btn active" id="tabBtnStaff" onclick="switchPageTab('staff')" style="border-radius:6px; font-weight:600; font-size:13px; padding:7px 16px; border:none; transition:all .15s; background:#fff; color:#1c232f; box-shadow:0 1px 3px rgba(0,0,0,0.08); display:inline-flex; align-items:center; gap:6px;">
            <i class="feather icon-user"></i>
            <span>Staf Operasional & Pesanan</span>
            <span class="badge badge-light-primary ml-1" style="font-size:11px; padding:2px 6px;"><?= count($staff_list) ?></span>
        </button>
        <button type="button" class="btn btn-sm page-tab-btn" id="tabBtnAI" onclick="switchPageTab('ai')" style="border-radius:6px; font-weight:600; font-size:13px; padding:7px 16px; border:none; transition:all .15s; background:transparent; color:#64748b; display:inline-flex; align-items:center; gap:6px;">
            <i class="feather icon-cpu"></i>
            <span>Agen AI Terjadwal</span>
            <span class="badge badge-light-secondary ml-1" style="font-size:11px; padding:2px 6px;"><?= count($ai_agent_jobs) ?> Job</span>
        </button>
    </div>
</div>

<!-- ============================================== -->
<!-- TAB 1: SECTION STAF OPERASIONAL & PESANAN      -->
<!-- ============================================== -->
<div id="sectionStaff">
    <!-- KPI Overview Cards (.exp-stat-card) -->
    <div class="row mb-3">
        <div class="col-xl-3 col-md-6 mb-2">
            <div class="exp-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="exp-stat-label">Pesanan & Kurir</div>
                    <span class="badge badge-light-primary" style="font-size:11px; font-weight:700;"><?= $pesanan_summary['percentage'] ?>%</span>
                </div>
                <div class="exp-stat-value text-primary">
                    <?= $pesanan_summary['done_tasks'] ?> / <?= $pesanan_summary['total_tasks'] ?>
                </div>
                <div class="exp-stat-sub">
                    <?= $pesanan_summary['completed_staff'] ?> dari <?= $pesanan_summary['total_staff'] ?> staf selesai 100%
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-2">
            <div class="exp-stat-card">
                <div class="exp-stat-label">Selesai 100%</div>
                <div class="exp-stat-value" style="color: #22c55e;">
                    <?= $summary['staff_completed'] ?> <small style="font-size:14px; font-weight:500; color:#8492a6;">Staf</small>
                </div>
                <div class="exp-stat-sub">Tuntas seluruh tugas rutin</div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-2">
            <div class="exp-stat-card">
                <div class="exp-stat-label">Sedang Berjalan</div>
                <div class="exp-stat-value" style="color: #ffa940;">
                    <?= $summary['staff_in_progress'] ?> <small style="font-size:14px; font-weight:500; color:#8492a6;">Staf</small>
                </div>
                <div class="exp-stat-sub">Sebagian tugas telah disubmit</div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-2">
            <div class="exp-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="exp-stat-label">Total Progress Rutin</div>
                    <span class="badge <?= ($summary['overall_percentage'] == 100) ? 'badge-light-success' : 'badge-light-info' ?>" style="font-size:11px; font-weight:700;">
                        <?= $summary['overall_percentage'] ?>%
                    </span>
                </div>
                <div class="exp-stat-value" style="color: #1a202c;">
                    <?= $summary['done_tasks'] ?> / <?= $summary['total_tasks'] ?>
                </div>
                <div class="exp-stat-sub">Dari seluruh <?= $summary['total_staff'] ?> staf aktif</div>
            </div>
        </div>
    </div>

    <!-- Standard Filter Bar -->
    <div class="card mb-3" style="border-radius:12px; border:none; box-shadow:0 1px 4px rgba(0,0,0,.06);">
        <div class="card-body py-3">
            <div class="row align-items-center">
                <div class="col-lg-5 mb-2 mb-lg-0">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white border-right-0" style="border-radius:8px 0 0 8px; border-color:#e2e8f0; color:#8492a6;">
                                <i class="feather icon-search"></i>
                            </span>
                        </div>
                        <input type="text" id="searchInput" class="form-control border-left-0" placeholder="Cari nama staf atau tugas rutin..." style="border-radius:0 8px 8px 0; border-color:#e2e8f0; font-size:13px;" onkeyup="applyFilter()">
                    </div>
                </div>
                <div class="col-lg-7 text-lg-right">
                    <div class="d-inline-flex flex-wrap" style="gap:6px;">
                        <button type="button" class="filter-btn active" data-filter="all" onclick="setCategoryFilter('all', this)">
                            Semua Staf <span class="badge badge-light-secondary ml-1"><?= count($staff_list) ?></span>
                        </button>
                        <button type="button" class="filter-btn" data-filter="pesanan" onclick="setCategoryFilter('pesanan', this)">
                            <i class="feather icon-truck mr-1"></i>Pesanan & Kurir <span class="badge badge-light-secondary ml-1"><?= $pesanan_summary['total_staff'] ?></span>
                        </button>
                        <button type="button" class="filter-btn" data-filter="admin" onclick="setCategoryFilter('admin', this)">
                            <i class="feather icon-briefcase mr-1"></i>Admin
                        </button>
                        <button type="button" class="filter-btn" data-filter="it" onclick="setCategoryFilter('it', this)">
                            <i class="feather icon-terminal mr-1"></i>IT Budi Luhur
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary ml-2" onclick="toggleAllCards()" id="btnToggleAll" style="border-radius:8px; font-weight:600;">
                            <i class="feather icon-maximize-2 mr-1"></i>Buka Semua
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Staff Cards Container -->
    <div id="staffContainer">
        <?php if (empty($staff_list)): ?>
            <div class="text-center py-5 bg-white" style="border-radius:12px; border:1px solid #e2e8f0;">
                <i class="feather icon-inbox text-muted" style="font-size:38px;"></i>
                <h6 class="mt-2 text-muted">Tidak ada data staf untuk tanggal ini</h6>
            </div>
        <?php else: ?>
            <?php foreach ($staff_list as $st): ?>
                <div class="staff-card <?= $st['status_key'] ?>" 
                     data-user-id="<?= $st['user_id'] ?>" 
                     data-category="<?= $st['category'] ?>" 
                     data-is-pesanan="<?= $st['is_pesanan'] ? '1' : '0' ?>"
                     data-status="<?= $st['status_key'] ?>"
                     data-name="<?= htmlspecialchars(strtolower($st['name'])) ?>"
                     data-tasks="<?= htmlspecialchars(strtolower(implode(' ', array_column($st['tasks'], 'task_name')))) ?>">
                    
                    <div class="staff-header-area" onclick="toggleCard(<?= $st['user_id'] ?>)">
                        <div class="row align-items-center">
                            <div class="col-md-5 mb-2 mb-md-0">
                                <div class="d-flex align-items-center">
                                    <img src="<?= $st['photo_url'] ?>" alt="" class="rounded-circle mr-3" style="width:40px; height:40px; object-fit:cover; border:1px solid #e2e8f0; flex-shrink:0;" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($st['name']) ?>&background=f1f5f9&color=475569&rounded=true';">
                                    <div style="min-width:0;">
                                        <h6 class="font-weight-bold mb-0" style="color:#0f172a; font-size:14px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                            <?= htmlspecialchars($st['name']) ?>
                                        </h6>
                                        <div class="d-flex align-items-center flex-wrap" style="gap:6px; margin-top:2px;">
                                            <span class="badge <?= $st['is_pesanan'] ? 'badge-light-primary' : 'badge-light-secondary' ?>" style="font-size:10.5px; border-radius:4px;">
                                                <?= htmlspecialchars($st['designation_name']) ?>
                                            </span>
                                            <?php if ($st['latest_submitted']): ?>
                                                <small class="text-muted" style="font-size:11px; display:inline-flex; align-items:center;">
                                                    <i class="feather icon-clock mr-1"></i><?= $st['latest_submitted'] ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4 mb-2 mb-md-0">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span style="font-size:11.5px; font-weight:500; color:#64748b;">
                                        Progress: <strong class="text-dark"><?= $st['done_tasks'] ?> / <?= $st['total_tasks'] ?> Selesai</strong>
                                    </span>
                                    <span class="font-weight-bold" style="font-size:12px; color:<?= $st['status_color'] ?>;">
                                        <?= $st['percentage'] ?>%
                                    </span>
                                </div>
                                <div class="progress" style="height:6px; border-radius:3px; background:#f1f5f9;">
                                    <div class="progress-bar" role="progressbar" 
                                         style="width: <?= $st['percentage'] ?>%; background-color: <?= $st['status_color'] ?>;"></div>
                                </div>
                            </div>

                            <div class="col-md-3 text-md-right d-flex align-items-center justify-content-between justify-content-md-end">
                                <span class="badge <?= $st['status_badge_class'] ?> font-weight-bold px-2 py-1 mr-2" style="font-size:11px; border-radius:4px;">
                                    <?= $st['status_label'] ?>
                                </span>
                                <i class="feather icon-chevron-down toggle-icon" id="icon-<?= $st['user_id'] ?>" style="font-size:16px; color:#94a3b8; transition:transform .2s ease;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Detail List Tugas Rutin (Collapsible) -->
                    <div class="card-detail-tasks px-4 py-3" id="tasks-<?= $st['user_id'] ?>" style="display:none; border-top:1px solid #f1f5f9; background:#f8fafc;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span style="font-size:11.5px; font-weight:600; color:#475569; text-transform:uppercase; letter-spacing:.3px;">
                                <i class="feather icon-list mr-1 text-primary"></i> Rincian Tugas Rutin (<?= count($st['tasks']) ?> Item)
                            </span>
                            <small class="text-muted">
                                Per <?= htmlspecialchars($rutin_data['formatted_date']) ?>
                            </small>
                        </div>

                        <div class="row">
                            <?php foreach ($st['tasks'] as $t): ?>
                                <div class="col-lg-6">
                                    <div class="task-item <?= $t['is_done'] ? 'done' : 'pending' ?>">
                                        <div class="d-flex align-items-center" style="flex:1; min-width:0; margin-right:10px;">
                                            <div style="width:18px; height:18px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin-right:8px; flex-shrink:0; font-size:9px; <?= $t['is_done'] ? 'background:#10b981; color:#fff;' : 'background:#f1f5f9; color:#94a3b8; border:1px solid #cbd5e1;' ?>">
                                                <?= $t['is_done'] ? '<i class="feather icon-check" style="font-size:10px; stroke-width:3;"></i>' : '' ?>
                                            </div>
                                            <div style="flex:1; min-width:0;">
                                                <?php if ($t['is_order_item']): ?>
                                                    <span class="badge badge-light-primary mr-1" style="font-size:9px; padding:2px 5px; font-weight:700; border-radius:3px;">PESANAN</span>
                                                <?php endif; ?>
                                                <span style="word-break:break-word; <?= $t['is_done'] ? 'font-weight:600;' : '' ?>">
                                                    <?= htmlspecialchars($t['task_name']) ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-right flex-shrink-0">
                                            <?php if ($t['is_done']): ?>
                                                <span class="badge badge-light-success font-weight-bold" style="font-size:10.5px; border-radius:4px;">
                                                    <?= $t['done_time'] ?: 'Selesai' ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-light-secondary" style="font-size:10.5px; border-radius:4px;">
                                                    Belum
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div><!-- end #sectionStaff -->

<!-- ============================================== -->
<!-- TAB 2: SECTION AGEN AI TERJADWAL               -->
<!-- ============================================== -->
<div id="sectionAI" style="display:none;">
    <!-- KPI Overview Cards AI (.exp-stat-card) -->
    <div class="row mb-3">
        <div class="col-xl-3 col-md-6 mb-2">
            <div class="exp-stat-card">
                <div class="exp-stat-label">Total Agen AI</div>
                <div class="exp-stat-value text-primary">4 Agen</div>
                <div class="exp-stat-sub">Donita, Mas Donal, Hendry, Scraper</div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-2">
            <div class="exp-stat-card">
                <div class="exp-stat-label">Pekerjaan Terjadwal</div>
                <div class="exp-stat-value" style="color: #22c55e;">
                    <?= count($ai_agent_jobs) ?> Job
                </div>
                <div class="exp-stat-sub">100% Berjalan Otomatis</div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-2">
            <div class="exp-stat-card">
                <div class="exp-stat-label">Frekuensi Runner</div>
                <div class="exp-stat-value" style="color: #ffa940;">10 Mnt - Harian</div>
                <div class="exp-stat-sub">WA, BigSeller, Git, Scraper Leads</div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-2">
            <div class="exp-stat-card">
                <div class="exp-stat-label">Status Operasional</div>
                <div class="exp-stat-value" style="color: #22c55e;">100% Aktif</div>
                <div class="exp-stat-sub">Seluruh agen & queue runner siap</div>
            </div>
        </div>
    </div>

    <!-- Controls & Filters for AI -->
    <div class="card mb-3" style="border-radius:12px; border:none; box-shadow:0 1px 4px rgba(0,0,0,.06);">
        <div class="card-body py-3">
            <div class="row align-items-center">
                <div class="col-lg-5 mb-2 mb-lg-0">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white border-right-0" style="border-radius:8px 0 0 8px; border-color:#e2e8f0; color:#8492a6;">
                                <i class="feather icon-search"></i>
                            </span>
                        </div>
                        <input type="text" id="searchAiInput" class="form-control border-left-0" placeholder="Cari nama agen, tugas, atau jadwal..." style="border-radius:0 8px 8px 0; border-color:#e2e8f0; font-size:13px;" onkeyup="applyAiFilter()">
                    </div>
                </div>
                <div class="col-lg-7 text-lg-right">
                    <div class="d-inline-flex flex-wrap" style="gap:6px;">
                        <button type="button" class="ai-filter-btn filter-btn active" data-filter="all" onclick="setAiCategoryFilter('all', this)">
                            <i class="feather icon-layers mr-1"></i>Semua Job (<?= count($ai_agent_jobs) ?>)
                        </button>
                        <button type="button" class="ai-filter-btn filter-btn" data-filter="marketplace" onclick="setAiCategoryFilter('marketplace', this)">
                            <i class="feather icon-shopping-bag mr-1"></i>Donita
                        </button>
                        <button type="button" class="ai-filter-btn filter-btn" data-filter="it_system" onclick="setAiCategoryFilter('it_system', this)">
                            <i class="feather icon-terminal mr-1"></i>Pak Hendry
                        </button>
                        <button type="button" class="ai-filter-btn filter-btn" data-filter="reputation" onclick="setAiCategoryFilter('reputation', this)">
                            <i class="feather icon-star mr-1"></i>Mas Donal
                        </button>
                        <button type="button" class="ai-filter-btn filter-btn" data-filter="marketing" onclick="setAiCategoryFilter('marketing', this)">
                            <i class="feather icon-crosshair mr-1"></i>Scraper Leads
                        </button>
                        <button type="button" class="ai-filter-btn filter-btn" data-filter="queue" onclick="setAiCategoryFilter('queue', this)">
                            <i class="feather icon-zap mr-1"></i>Queue
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Jobs Grid Container -->
    <div class="row" id="aiJobsContainer">
        <?php foreach ($ai_agent_jobs as $job): ?>
            <div class="col-lg-6 col-xl-4 mb-3 ai-job-col" 
                 data-category="<?= $job['category'] ?>"
                 data-agent-code="<?= htmlspecialchars($job['agent_code']) ?>"
                 data-agent-name="<?= htmlspecialchars(strtolower($job['agent_name'])) ?>"
                 data-task-name="<?= htmlspecialchars(strtolower($job['task_name'])) ?>"
                 data-schedule="<?= htmlspecialchars(strtolower($job['schedule'])) ?>">
                <div class="card h-100" style="border-radius:10px; border:1px solid #e2e8f0; box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                    <div class="card-body p-3 d-flex flex-column">
                        <!-- Header: Icon Box + Agent Info + Status Badge -->
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center" style="min-width:0; flex:1; margin-right:8px;">
                                <div style="width:34px; height:34px; border-radius:6px; background:#f1f5f9; border:1px solid #e2e8f0; display:flex; align-items:center; justify-content:center; color:#475569; flex-shrink:0; margin-right:10px;">
                                    <i class="feather icon-<?= $job['icon'] ?? 'cpu' ?>" style="font-size:16px;"></i>
                                </div>
                                <div style="min-width:0;">
                                    <h6 class="font-weight-bold mb-0" style="color:#0f172a; font-size:13.5px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?= htmlspecialchars($job['agent_name']) ?>
                                    </h6>
                                    <span class="badge badge-light border" style="font-size:9.5px; color:#64748b; font-weight:500; border-radius:3px;">
                                        <?= htmlspecialchars($job['agent_code']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="badge badge-light-success font-weight-bold px-2 py-1" style="font-size:10.5px; border-radius:4px;">
                                    <?= htmlspecialchars($job['status_label'] ?? 'Terjadwal') ?>
                                </span>
                            </div>
                        </div>

                        <!-- Role Subtitle -->
                        <div class="text-muted mb-2" style="font-size:11.5px; line-height:1.3;">
                            <i class="feather icon-shield mr-1" style="font-size:11px;"></i><?= htmlspecialchars($job['agent_role']) ?>
                        </div>

                        <!-- Task Name Box -->
                        <div class="mb-3" style="flex:1;">
                            <span class="text-muted text-uppercase d-block" style="font-size:9.5px; font-weight:600; letter-spacing:.5px; margin-bottom:3px;">Tugas Rutin / Job:</span>
                            <div class="font-weight-bold mb-2" style="color:#1e293b; font-size:13.5px; line-height:1.4;">
                                <?= htmlspecialchars($job['task_name']) ?>
                            </div>
                            <span class="badge badge-light-secondary" style="font-size:10px; border-radius:3px;">
                                <?= htmlspecialchars($job['category_label'] ?? $job['category']) ?>
                            </span>
                        </div>

                        <!-- Schedule Strip Footer -->
                        <div style="background:#f8fafc; border-radius:6px; padding:8px 12px; border:1px solid #f1f5f9;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted" style="font-size:10px; font-weight:600; text-transform:uppercase;">WAKTU & FREKUENSI:</span>
                                <span class="badge badge-light-primary" style="font-size:9.5px; font-weight:600; padding:2px 6px; border-radius:3px;">
                                    <?= htmlspecialchars($job['schedule_badge']) ?>
                                </span>
                            </div>
                            <div class="d-flex align-items-center text-dark" style="font-size:11.5px; font-weight:500;">
                                <i class="feather icon-clock mr-1 text-muted" style="font-size:12px;"></i>
                                <span><?= htmlspecialchars($job['schedule']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
let currentCategoryFilter = 'all';
let currentAiCategoryFilter = 'all';
let allCardsOpen = false;

function switchPageTab(tab) {
    const btnStaff = document.getElementById('tabBtnStaff');
    const btnAI = document.getElementById('tabBtnAI');
    const sectionStaff = document.getElementById('sectionStaff');
    const sectionAI = document.getElementById('sectionAI');

    if (tab === 'staff') {
        if (btnStaff) {
            btnStaff.style.background = '#fff';
            btnStaff.style.color = '#1c232f';
            btnStaff.style.boxShadow = '0 1px 3px rgba(0,0,0,0.08)';
            btnStaff.classList.add('active');
        }
        if (btnAI) {
            btnAI.style.background = 'transparent';
            btnAI.style.color = '#64748b';
            btnAI.style.boxShadow = 'none';
            btnAI.classList.remove('active');
        }
        if (sectionStaff) sectionStaff.style.display = 'block';
        if (sectionAI) sectionAI.style.display = 'none';

        const newUrl = new URL(window.location.href);
        newUrl.searchParams.set('tab', 'staff');
        history.replaceState(null, '', newUrl.toString());
    } else {
        if (btnStaff) {
            btnStaff.style.background = 'transparent';
            btnStaff.style.color = '#64748b';
            btnStaff.style.boxShadow = 'none';
            btnStaff.classList.remove('active');
        }
        if (btnAI) {
            btnAI.style.background = '#fff';
            btnAI.style.color = '#1c232f';
            btnAI.style.boxShadow = '0 1px 3px rgba(0,0,0,0.08)';
            btnAI.classList.add('active');
        }
        if (sectionStaff) sectionStaff.style.display = 'none';
        if (sectionAI) sectionAI.style.display = 'block';

        const newUrl = new URL(window.location.href);
        newUrl.searchParams.set('tab', 'ai');
        history.replaceState(null, '', newUrl.toString());
    }
}

function setAiCategoryFilter(cat, btn) {
    currentAiCategoryFilter = cat;
    document.querySelectorAll('.ai-filter-btn').forEach(b => {
        b.classList.remove('active');
        b.style.background = '#fff';
        b.style.color = '#475569';
        b.style.borderColor = '#e2e8f0';
    });
    if (btn) {
        btn.classList.add('active');
        btn.style.background = '#1c232f';
        btn.style.color = '#fff';
        btn.style.borderColor = '#1c232f';
    }
    applyAiFilter();
}

function applyAiFilter() {
    const q = (document.getElementById('searchAiInput')?.value || '').trim().toLowerCase();
    const cols = document.querySelectorAll('.ai-job-col');

    cols.forEach(col => {
        const cat = col.dataset.category;
        const agentName = col.dataset.agentName || '';
        const agentCode = col.dataset.agentCode || '';
        const taskName = col.dataset.taskName || '';
        const schedule = col.dataset.schedule || '';

        let matchCat = true;
        if (currentAiCategoryFilter !== 'all') {
            matchCat = (cat === currentAiCategoryFilter);
        }

        let matchSearch = true;
        if (q !== '') {
            const combined = (agentName + ' ' + agentCode + ' ' + taskName + ' ' + schedule).toLowerCase();
            matchSearch = (combined.indexOf(q) !== -1);
        }

        if (matchCat && matchSearch) {
            col.style.display = '';
        } else {
            col.style.display = 'none';
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('tab') === 'ai' || window.location.hash === '#ai') {
        switchPageTab('ai');
    }
});

function toggleCard(userId) {
    const detailEl = document.getElementById('tasks-' + userId);
    const iconEl = document.getElementById('icon-' + userId);
    if (!detailEl) return;
    if (detailEl.style.display === 'none' || detailEl.style.display === '') {
        detailEl.style.display = 'block';
        if (iconEl) iconEl.style.transform = 'rotate(180deg)';
    } else {
        detailEl.style.display = 'none';
        if (iconEl) iconEl.style.transform = 'rotate(0deg)';
    }
}

function toggleAllCards() {
    allCardsOpen = !allCardsOpen;
    const details = document.querySelectorAll('.card-detail-tasks');
    const icons = document.querySelectorAll('.toggle-icon');
    const btn = document.getElementById('btnToggleAll');

    details.forEach(d => {
        d.style.display = allCardsOpen ? 'block' : 'none';
    });
    icons.forEach(i => {
        i.style.transform = allCardsOpen ? 'rotate(180deg)' : 'rotate(0deg)';
    });

    if (btn) {
        btn.innerHTML = allCardsOpen ? '<i class="feather icon-minimize-2 mr-1"></i>Tutup Semua' : '<i class="feather icon-maximize-2 mr-1"></i>Buka Semua';
    }
}

function setCategoryFilter(category, btnElement) {
    currentCategoryFilter = category;
    document.querySelectorAll('.filter-btn').forEach(b => {
        b.classList.remove('active');
        b.style.background = '#fff';
        b.style.color = '#475569';
        b.style.borderColor = '#e2e8f0';
    });
    if (btnElement) {
        btnElement.classList.add('active');
        btnElement.style.background = '#1c232f';
        btnElement.style.color = '#fff';
        btnElement.style.borderColor = '#1c232f';
    }
    applyFilter();
}

function applyFilter() {
    const q = (document.getElementById('searchInput').value || '').trim().toLowerCase();
    const cards = document.querySelectorAll('.staff-card');

    cards.forEach(card => {
        const cat = card.dataset.category;
        const isPesanan = card.dataset.isPesanan === '1';
        const name = card.dataset.name;
        const tasks = card.dataset.tasks;

        let matchCat = true;
        if (currentCategoryFilter === 'pesanan') {
            matchCat = isPesanan;
        } else if (currentCategoryFilter !== 'all') {
            matchCat = (cat === currentCategoryFilter);
        }

        let matchSearch = true;
        if (q !== '') {
            matchSearch = (name.indexOf(q) !== -1 || tasks.indexOf(q) !== -1);
        }

        if (matchCat && matchSearch) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

function reloadRutinData() {
    const icon = document.getElementById('refreshIcon');
    if (icon) icon.classList.add('spin-anim');
    window.location.reload();
}
</script>
