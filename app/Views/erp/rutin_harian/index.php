<?php
$summary = $rutin_data['summary'];
$staff_list = $rutin_data['staff'];
$pesanan_summary = $summary['pesanan'];
$ai_agent_jobs = $ai_agent_jobs ?? ($rutin_data['ai_agents'] ?? []);
?>

<style>
.rutin-header-card {
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    color: #fff;
    border-radius: 14px;
    padding: 24px;
    margin-bottom: 24px;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
}
.kpi-card {
    background: #fff;
    border-radius: 12px;
    padding: 18px 20px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    transition: transform .2s ease, box-shadow .2s ease;
    height: 100%;
}
.kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.08);
}
.staff-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 6px rgba(0,0,0,0.04);
    margin-bottom: 18px;
    overflow: hidden;
    transition: all .2s ease;
}
.staff-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 6px 16px rgba(0,0,0,0.07);
}
.staff-card.completed {
    border-left: 5px solid #10b981;
}
.staff-card.in-progress {
    border-left: 5px solid #f59e0b;
}
.staff-card.not-started {
    border-left: 5px solid #94a3b8;
}
.staff-header-area {
    padding: 16px 20px;
    cursor: pointer;
    background: #ffffff;
    transition: background .15s;
}
.staff-header-area:hover {
    background: #f8fafc;
}
.task-item {
    padding: 10px 14px;
    border-radius: 8px;
    margin-bottom: 6px;
    font-size: 13px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: background .15s;
}
.task-item.done {
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #065f46;
}
.task-item.pending {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #475569;
}
.filter-btn {
    border-radius: 20px;
    padding: 6px 14px;
    font-size: 13px;
    font-weight: 500;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #334155;
    cursor: pointer;
    transition: all .15s;
}
.filter-btn:hover {
    background: #f1f5f9;
}
.filter-btn.active {
    background: #2563eb;
    color: #fff;
    border-color: #2563eb;
    box-shadow: 0 2px 8px rgba(37,99,235,0.25);
}
.badge-order-tag {
    font-size: 10px;
    font-weight: 700;
    background: #dbeafe;
    color: #1e40af;
    padding: 2px 6px;
    border-radius: 4px;
    text-transform: uppercase;
    letter-spacing: .3px;
    margin-right: 6px;
}
.spin-anim {
    animation: spin 1s linear infinite;
}
@keyframes spin {
    100% { transform: rotate(360deg); }
}
</style>

<div class="rutin-header-card">
    <div class="row align-items-center">
        <div class="col-lg-7 mb-3 mb-lg-0">
            <div class="d-flex align-items-center">
                <div style="width:48px; height:48px; border-radius:12px; background:rgba(255,255,255,0.12); display:flex; align-items:center; justify-content:center; margin-right:16px; font-size:24px;">
                    📋
                </div>
                <div>
                    <h4 class="text-white font-weight-bold mb-1">Monitoring Rutin & Pesanan Harian Staf</h4>
                    <p class="text-light mb-0" style="opacity:0.85; font-size:13.5px;">
                        Tanggal: <strong><?= htmlspecialchars($rutin_data['formatted_date']) ?></strong> &bull; Update Real-time
                    </p>
                </div>
            </div>
        </div>
        <div class="col-lg-5 text-lg-right">
            <form method="get" action="<?= site_url('erp/rutin-harian') ?>" class="d-inline-flex align-items-center flex-wrap" style="gap:8px;">
                <input type="date" name="date" id="datePicker" class="form-control form-control-sm" style="width:160px; border-radius:8px; font-weight:600;" value="<?= htmlspecialchars($selected_date) ?>" onchange="this.form.submit()">
                <button type="submit" class="btn btn-sm btn-primary" style="border-radius:8px;">
                    <i class="feather icon-calendar mr-1"></i>Pilih
                </button>
                <a href="<?= site_url('erp/rutin-harian?date=' . date('Y-m-d')) ?>" class="btn btn-sm btn-outline-light" style="border-radius:8px;">
                    Hari Ini
                </a>
                <button type="button" class="btn btn-sm btn-light" id="btnRefreshPage" onclick="reloadRutinData()" title="Muat ulang data secara realtime" style="border-radius:8px;">
                    <i class="feather icon-refresh-cw" id="refreshIcon"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Tab Switcher Halaman Utama: 👤 Staf Operasional & Pesanan vs 🤖 Agen AI Terjadwal -->
<div class="d-flex align-items-center mb-4">
    <div style="background:#e2e8f0; padding:4px; border-radius:12px; display:inline-flex; gap:4px; box-shadow:inset 0 1px 3px rgba(0,0,0,0.06);">
        <button type="button" class="btn btn-sm page-tab-btn active" id="tabBtnStaff" onclick="switchPageTab('staff')" style="border-radius:9px; font-weight:700; font-size:13.5px; padding:9px 20px; border:none; transition:all .2s; background:#2563eb; color:#fff; box-shadow:0 2px 8px rgba(37,99,235,0.25); display:inline-flex; align-items:center; gap:8px;">
            <span>👤 Staf Operasional & Pesanan</span>
            <span class="badge badge-pill badge-light" style="font-size:11.5px; color:#1e40af;"><?= count($staff_list) ?></span>
        </button>
        <button type="button" class="btn btn-sm page-tab-btn" id="tabBtnAI" onclick="switchPageTab('ai')" style="border-radius:9px; font-weight:700; font-size:13.5px; padding:9px 20px; border:none; transition:all .2s; background:transparent; color:#475569; display:inline-flex; align-items:center; gap:8px;">
            <span>🤖 Agen AI Terjadwal</span>
            <span class="badge badge-pill badge-success" style="font-size:11.5px;"><?= count($ai_agent_jobs) ?> Job</span>
        </button>
    </div>
</div>

<!-- ============================================== -->
<!-- TAB 1: SECTION STAF OPERASIONAL & PESANAN      -->
<!-- ============================================== -->
<div id="sectionStaff">
<!-- KPI Mini Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="kpi-card" style="border-left: 4px solid #2563eb;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted" style="font-size:12px; font-weight:600; text-transform:uppercase;">📦 Pesanan & Kurir</span>
                    <h3 class="font-weight-bold mb-0 mt-1" style="color:#1e293b;">
                        <?= $pesanan_summary['done_tasks'] ?> / <?= $pesanan_summary['total_tasks'] ?>
                    </h3>
                    <small class="text-muted"><?= $pesanan_summary['completed_staff'] ?> dari <?= $pesanan_summary['total_staff'] ?> staf selesai 100%</small>
                </div>
                <div class="text-right">
                    <span class="badge badge-pill badge-primary" style="font-size:14px; padding:6px 12px;">
                        <?= $pesanan_summary['percentage'] ?>%
                    </span>
                </div>
            </div>
            <div class="progress mt-3" style="height:6px; border-radius:4px;">
                <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $pesanan_summary['percentage'] ?>%;"></div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-3">
        <div class="kpi-card" style="border-left: 4px solid #10b981;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted" style="font-size:12px; font-weight:600; text-transform:uppercase;">✅ Selesai 100%</span>
                    <h3 class="font-weight-bold mb-0 mt-1 text-success">
                        <?= $summary['staff_completed'] ?> <small class="text-muted" style="font-size:14px;">Staf</small>
                    </h3>
                    <small class="text-muted">Tuntas seluruh tugas rutin</small>
                </div>
                <div style="width:42px; height:42px; border-radius:50%; background:#ecfdf5; display:flex; align-items:center; justify-content:center; color:#10b981; font-size:20px;">
                    ✓
                </div>
            </div>
            <div class="progress mt-3" style="height:6px; border-radius:4px;">
                <div class="progress-bar bg-success" role="progressbar" style="width: <?= ($summary['total_staff'] > 0) ? round(($summary['staff_completed'] / $summary['total_staff']) * 100) : 0 ?>%;"></div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-3">
        <div class="kpi-card" style="border-left: 4px solid #f59e0b;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted" style="font-size:12px; font-weight:600; text-transform:uppercase;">⏳ Sedang Berjalan</span>
                    <h3 class="font-weight-bold mb-0 mt-1 text-warning">
                        <?= $summary['staff_in_progress'] ?> <small class="text-muted" style="font-size:14px;">Staf</small>
                    </h3>
                    <small class="text-muted">Sebagian tugas telah disubmit</small>
                </div>
                <div style="width:42px; height:42px; border-radius:50%; background:#fef3c7; display:flex; align-items:center; justify-content:center; color:#f59e0b; font-size:18px;">
                    ⏱
                </div>
            </div>
            <div class="progress mt-3" style="height:6px; border-radius:4px;">
                <div class="progress-bar bg-warning" role="progressbar" style="width: <?= ($summary['total_staff'] > 0) ? round(($summary['staff_in_progress'] / $summary['total_staff']) * 100) : 0 ?>%;"></div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-3">
        <div class="kpi-card" style="border-left: 4px solid #64748b;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted" style="font-size:12px; font-weight:600; text-transform:uppercase;">📊 Total Progress Rutin</span>
                    <h3 class="font-weight-bold mb-0 mt-1" style="color:#0f172a;">
                        <?= $summary['done_tasks'] ?> / <?= $summary['total_tasks'] ?>
                    </h3>
                    <small class="text-muted">Dari seluruh <?= $summary['total_staff'] ?> staf aktif</small>
                </div>
                <div class="text-right">
                    <span class="badge badge-pill <?= ($summary['overall_percentage'] == 100) ? 'badge-success' : 'badge-info' ?>" style="font-size:14px; padding:6px 12px;">
                        <?= $summary['overall_percentage'] ?>%
                    </span>
                </div>
            </div>
            <div class="progress mt-3" style="height:6px; border-radius:4px;">
                <div class="progress-bar bg-info" role="progressbar" style="width: <?= $summary['overall_percentage'] ?>%;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Controls & Filters -->
<div class="card mb-4" style="border-radius:12px; border:1px solid #e2e8f0;">
    <div class="card-body p-3">
        <div class="row align-items-center">
            <div class="col-lg-5 mb-2 mb-lg-0">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white border-right-0" style="border-radius:8px 0 0 8px;"><i class="feather icon-search text-muted"></i></span>
                    </div>
                    <input type="text" id="searchInput" class="form-control border-left-0" placeholder="Cari nama staf atau tugas rutin..." style="border-radius:0 8px 8px 0;" onkeyup="applyFilter()">
                </div>
            </div>
            <div class="col-lg-7 text-lg-right">
                <div class="d-inline-flex flex-wrap" style="gap:6px;">
                    <button type="button" class="filter-btn active" data-filter="all" onclick="setCategoryFilter('all', this)">
                        Semua Staf <span class="badge badge-pill badge-light ml-1"><?= count($staff_list) ?></span>
                    </button>
                    <button type="button" class="filter-btn" data-filter="pesanan" onclick="setCategoryFilter('pesanan', this)">
                        📦 Pesanan & Kurir <span class="badge badge-pill badge-light ml-1"><?= $pesanan_summary['total_staff'] ?></span>
                    </button>
                    <button type="button" class="filter-btn" data-filter="admin" onclick="setCategoryFilter('admin', this)">
                        💻 Admin
                    </button>
                    <button type="button" class="filter-btn" data-filter="it" onclick="setCategoryFilter('it', this)">
                        🔧 IT Budi Luhur
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary ml-2" onclick="toggleAllCards()" id="btnToggleAll" style="border-radius:8px;">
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
            <div style="font-size:42px; opacity:.4;">📭</div>
            <h5 class="mt-2 text-muted">Tidak ada data staf untuk tanggal ini</h5>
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
                                <img src="<?= $st['photo_url'] ?>" alt="" class="rounded-circle mr-3" style="width:44px; height:44px; object-fit:cover; border:2px solid #e2e8f0; flex-shrink:0;" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($st['name']) ?>&background=random&color=fff&rounded=true';">
                                <div>
                                    <h6 class="font-weight-bold mb-1" style="color:#0f172a; font-size:15px;">
                                        <?= htmlspecialchars($st['name']) ?>
                                    </h6>
                                    <div class="d-flex align-items-center flex-wrap" style="gap:6px;">
                                        <span class="badge badge-pill <?= $st['is_pesanan'] ? 'badge-primary' : 'badge-secondary' ?>" style="font-size:11px;">
                                            <?= htmlspecialchars($st['designation_name']) ?>
                                        </span>
                                        <?php if ($st['latest_submitted']): ?>
                                            <small class="text-muted" style="font-size:11.5px;">
                                                <i class="feather icon-clock mr-1"></i><?= $st['latest_submitted'] ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 mb-2 mb-md-0">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span style="font-size:12px; font-weight:600; color:#475569;">
                                    Progress Rutin: <strong><?= $st['done_tasks'] ?> / <?= $st['total_tasks'] ?> Selesai</strong>
                                </span>
                                <span class="font-weight-bold" style="font-size:12.5px; color:<?= $st['status_color'] ?>;">
                                    <?= $st['percentage'] ?>%
                                </span>
                            </div>
                            <div class="progress" style="height:8px; border-radius:4px; background:#e2e8f0;">
                                <div class="progress-bar" role="progressbar" 
                                     style="width: <?= $st['percentage'] ?>%; background-color: <?= $st['status_color'] ?>;"></div>
                            </div>
                        </div>

                        <div class="col-md-3 text-md-right d-flex align-items-center justify-content-between justify-content-md-end">
                            <span class="badge badge-pill <?= $st['status_badge_class'] ?> px-3 py-1 mr-2" style="font-size:12px;">
                                <?= $st['status_label'] ?>
                            </span>
                            <i class="feather icon-chevron-down toggle-icon" id="icon-<?= $st['user_id'] ?>" style="font-size:18px; color:#94a3b8; transition:transform .2s ease;"></i>
                        </div>
                    </div>
                </div>

                <!-- Detail List Tugas Rutin (Collapsible) -->
                <div class="card-detail-tasks px-4 py-3" id="tasks-<?= $st['user_id'] ?>" style="display:none; border-top:1px solid #f1f5f9; background:#fafafa;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span style="font-size:12.5px; font-weight:700; color:#334155; text-transform:uppercase; letter-spacing:.3px;">
                            📋 Rincian Tugas Rutin (<?= count($st['tasks']) ?> Item)
                        </span>
                        <small class="text-muted">
                            Status data per <?= htmlspecialchars($rutin_data['formatted_date']) ?>
                        </small>
                    </div>

                    <div class="row">
                        <?php foreach ($st['tasks'] as $t): ?>
                            <div class="col-lg-6">
                                <div class="task-item <?= $t['is_done'] ? 'done' : 'pending' ?>">
                                    <div class="d-flex align-items-center" style="flex:1; min-width:0; margin-right:10px;">
                                        <div style="width:22px; height:22px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin-right:10px; flex-shrink:0; font-size:12px; font-weight:700; <?= $t['is_done'] ? 'background:#10b981; color:#fff;' : 'background:#e2e8f0; color:#64748b;' ?>">
                                            <?= $t['is_done'] ? '✓' : '•' ?>
                                        </div>
                                        <div style="flex:1; min-width:0;">
                                            <?php if ($t['is_order_item']): ?>
                                                <span class="badge-order-tag">Pesanan</span>
                                            <?php endif; ?>
                                            <span style="word-break:break-word; <?= $t['is_done'] ? 'font-weight:600;' : '' ?>">
                                                <?= htmlspecialchars($t['task_name']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-right flex-shrink-0">
                                        <?php if ($t['is_done']): ?>
                                            <span class="badge badge-success" style="font-size:10.5px; font-weight:600;">
                                                <?= $t['done_time'] ?: 'Selesai' ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary" style="font-size:10.5px; opacity:0.8;">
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
    <!-- KPI Mini Cards for AI -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="kpi-card" style="border-left: 4px solid #2563eb;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted" style="font-size:12px; font-weight:600; text-transform:uppercase;">🤖 Total Agen AI</span>
                        <h3 class="font-weight-bold mb-0 mt-1" style="color:#1e293b;">
                            4 Agen
                        </h3>
                        <small class="text-muted">Donita, Mas Donal, Hendry, Scraper</small>
                    </div>
                    <div style="width:42px; height:42px; border-radius:50%; background:#dbeafe; display:flex; align-items:center; justify-content:center; color:#2563eb; font-size:20px;">
                        🤖
                    </div>
                </div>
                <div class="progress mt-3" style="height:6px; border-radius:4px;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: 100%;"></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="kpi-card" style="border-left: 4px solid #10b981;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted" style="font-size:12px; font-weight:600; text-transform:uppercase;">⚡ Pekerjaan Terjadwal</span>
                        <h3 class="font-weight-bold mb-0 mt-1 text-success">
                            <?= count($ai_agent_jobs) ?> Job
                        </h3>
                        <small class="text-muted">100% Berjalan Otomatis</small>
                    </div>
                    <div style="width:42px; height:42px; border-radius:50%; background:#ecfdf5; display:flex; align-items:center; justify-content:center; color:#10b981; font-size:20px;">
                        ⚡
                    </div>
                </div>
                <div class="progress mt-3" style="height:6px; border-radius:4px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: 100%;"></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="kpi-card" style="border-left: 4px solid #f59e0b;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted" style="font-size:12px; font-weight:600; text-transform:uppercase;">⏱ Frekuensi Runner</span>
                        <h3 class="font-weight-bold mb-0 mt-1 text-warning">
                            10 Mnt - Harian
                        </h3>
                        <small class="text-muted">WA, BigSeller, Git, Scraper Leads</small>
                    </div>
                    <div style="width:42px; height:42px; border-radius:50%; background:#fef3c7; display:flex; align-items:center; justify-content:center; color:#f59e0b; font-size:18px;">
                        ⏱
                    </div>
                </div>
                <div class="progress mt-3" style="height:6px; border-radius:4px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: 100%;"></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="kpi-card" style="border-left: 4px solid #059669;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted" style="font-size:12px; font-weight:600; text-transform:uppercase;">🟢 Status Operasional</span>
                        <h3 class="font-weight-bold mb-0 mt-1" style="color:#059669;">
                            100% AKTIF
                        </h3>
                        <small class="text-muted">Semua Agen & Background Runner Siap</small>
                    </div>
                    <div style="width:42px; height:42px; border-radius:50%; background:#d1fae5; display:flex; align-items:center; justify-content:center; color:#059669; font-size:18px;">
                        ✓
                    </div>
                </div>
                <div class="progress mt-3" style="height:6px; border-radius:4px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: 100%; background:#059669 !important;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Controls & Filters for AI -->
    <div class="card mb-4" style="border-radius:12px; border:1px solid #e2e8f0;">
        <div class="card-body p-3">
            <div class="row align-items-center">
                <div class="col-lg-5 mb-2 mb-lg-0">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white border-right-0" style="border-radius:8px 0 0 8px;"><i class="feather icon-search text-muted"></i></span>
                        </div>
                        <input type="text" id="searchAiInput" class="form-control border-left-0" placeholder="Cari nama agen, tugas, atau jadwal..." style="border-radius:0 8px 8px 0;" onkeyup="applyAiFilter()">
                    </div>
                </div>
                <div class="col-lg-7 text-lg-right">
                    <div class="d-inline-flex flex-wrap" style="gap:6px;">
                        <button type="button" class="ai-filter-btn filter-btn active" data-filter="all" onclick="setAiCategoryFilter('all', this)" style="background:#10b981; color:#fff; border-color:#10b981;">
                            Semua Job (<?= count($ai_agent_jobs) ?>)
                        </button>
                        <button type="button" class="ai-filter-btn filter-btn" data-filter="marketplace" onclick="setAiCategoryFilter('marketplace', this)">
                            👩‍💼 Donita
                        </button>
                        <button type="button" class="ai-filter-btn filter-btn" data-filter="it_system" onclick="setAiCategoryFilter('it_system', this)">
                            👨‍💻 Pak Hendry
                        </button>
                        <button type="button" class="ai-filter-btn filter-btn" data-filter="reputation" onclick="setAiCategoryFilter('reputation', this)">
                            🧔 Mas Donal
                        </button>
                        <button type="button" class="ai-filter-btn filter-btn" data-filter="marketing" onclick="setAiCategoryFilter('marketing', this)">
                            🎯 Scraper Leads
                        </button>
                        <button type="button" class="ai-filter-btn filter-btn" data-filter="queue" onclick="setAiCategoryFilter('queue', this)">
                            ⚡ Queue
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Jobs Grid Container -->
    <div class="row" id="aiJobsContainer">
        <?php foreach ($ai_agent_jobs as $job): ?>
            <div class="col-lg-6 col-xl-4 mb-4 ai-job-col" 
                 data-category="<?= $job['category'] ?>"
                 data-agent-code="<?= htmlspecialchars($job['agent_code']) ?>"
                 data-agent-name="<?= htmlspecialchars(strtolower($job['agent_name'])) ?>"
                 data-task-name="<?= htmlspecialchars(strtolower($job['task_name'])) ?>"
                 data-schedule="<?= htmlspecialchars(strtolower($job['schedule'])) ?>">
                <div class="card h-100 shadow-sm" style="border-radius:14px; border:1px solid #e2e8f0; border-top:4px solid #10b981; transition:transform .2s, box-shadow .2s;">
                    <div class="card-body p-4 d-flex flex-column">
                        <!-- Header: Avatar + Agent Info + Status Badge -->
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center" style="min-width:0; flex:1; margin-right:8px;">
                                <div style="width:44px; height:44px; border-radius:12px; background:#ecfdf5; display:flex; align-items:center; justify-content:center; font-size:22px; flex-shrink:0; margin-right:12px; border:1px solid #a7f3d0;">
                                    <?= $job['avatar'] ?>
                                </div>
                                <div style="min-width:0;">
                                    <h6 class="font-weight-bold mb-0" style="color:#0f172a; font-size:14px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?= htmlspecialchars($job['agent_name']) ?>
                                    </h6>
                                    <span class="badge badge-light border" style="font-size:10px; color:#475569; font-weight:600;">
                                        <?= htmlspecialchars($job['agent_code']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="badge badge-success px-2 py-1 font-weight-bold" style="font-size:10.5px; letter-spacing:.3px;">
                                    ● <?= htmlspecialchars($job['status_label'] ?? 'TERJADWAL') ?>
                                </span>
                            </div>
                        </div>

                        <!-- Role Subtitle -->
                        <div class="text-muted mb-3" style="font-size:12px; line-height:1.3;">
                            <i class="feather icon-shield mr-1" style="font-size:11px;"></i><?= htmlspecialchars($job['agent_role']) ?>
                        </div>

                        <!-- Task Name Box -->
                        <div class="mb-3" style="flex:1;">
                            <span class="text-muted text-uppercase d-block" style="font-size:10px; font-weight:700; letter-spacing:.5px; margin-bottom:4px;">Tugas Rutin / Job Terjadwal:</span>
                            <h5 class="font-weight-bold mb-2" style="color:#1e293b; font-size:14.5px; line-height:1.45;">
                                <?= htmlspecialchars($job['task_name']) ?>
                            </h5>
                            <span class="badge badge-secondary" style="font-size:10.5px; background:#f1f5f9; color:#475569; border:1px solid #e2e8f0;">
                                <?= htmlspecialchars($job['category_label'] ?? $job['category']) ?>
                            </span>
                        </div>

                        <!-- Schedule Strip Footer -->
                        <div style="background:#f8fafc; border-radius:10px; padding:10px 14px; border:1px solid #e2e8f0;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted" style="font-size:10.5px; font-weight:700; text-transform:uppercase;">WAKTU & FREKUENSI:</span>
                                <span class="badge badge-pill badge-primary" style="font-size:10px; font-weight:600; padding:3px 8px;">
                                    <?= htmlspecialchars($job['schedule_badge']) ?>
                                </span>
                            </div>
                            <div class="d-flex align-items-center text-dark" style="font-size:12px; font-weight:600;">
                                <i class="feather icon-clock mr-2 text-success" style="font-size:13px;"></i>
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
            btnStaff.style.background = '#2563eb';
            btnStaff.style.color = '#fff';
            btnStaff.style.boxShadow = '0 2px 8px rgba(37,99,235,0.25)';
            btnStaff.classList.add('active');
        }
        if (btnAI) {
            btnAI.style.background = 'transparent';
            btnAI.style.color = '#475569';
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
            btnStaff.style.color = '#475569';
            btnStaff.style.boxShadow = 'none';
            btnStaff.classList.remove('active');
        }
        if (btnAI) {
            btnAI.style.background = '#10b981';
            btnAI.style.color = '#fff';
            btnAI.style.boxShadow = '0 2px 8px rgba(16,185,129,0.25)';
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
        b.style.color = '#334155';
        b.style.borderColor = '#cbd5e1';
    });
    if (btn) {
        btn.classList.add('active');
        btn.style.background = '#10b981';
        btn.style.color = '#fff';
        btn.style.borderColor = '#10b981';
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
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    if (btnElement) btnElement.classList.add('active');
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
