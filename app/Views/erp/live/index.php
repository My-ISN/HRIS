<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Live Monitoring Presensi Staf Payroll — ISKOM HRIS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      background-color: #f8fafc;
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      color: #0f172a;
      padding-bottom: 60px;
    }
    
    .live-wrapper {
      max-width: 1360px;
      margin: 0 auto;
      padding: 24px 20px;
    }

    /* Top Page Header */
    .header-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      padding: 20px 24px;
      margin-bottom: 20px;
      box-shadow: 0 4px 16px -4px rgba(15, 23, 42, 0.04);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 16px;
    }
    .header-title-box h1 {
      font-size: 22px;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.2;
    }
    .header-title-box p {
      font-size: 13px;
      color: #64748b;
      font-weight: 500;
      margin-top: 4px;
    }

    .btn-refresh-custom {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      color: #334155;
      padding: 9px 18px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s ease;
      text-decoration: none;
    }
    .btn-refresh-custom:hover {
      background: #f1f5f9;
      border-color: #94a3b8;
      color: #0f172a;
      transform: translateY(-1px);
    }
    
    /* Stat Cards Row */
    .stat-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 16px;
      margin-bottom: 20px;
    }
    .stat-card-item {
      background: #ffffff;
      border: 1.5px solid #e2e8f0;
      border-radius: 14px;
      padding: 18px 20px;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .stat-card-item:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px -4px rgba(15, 23, 42, 0.08);
      border-color: #cbd5e1;
    }
    .stat-card-item.active {
      border-color: #2563eb !important;
      background: #f0f7ff !important;
    }
    .stat-card-label {
      font-size: 11px;
      font-weight: 700;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.6px;
    }
    .stat-card-num {
      font-size: 28px;
      font-weight: 800;
      margin-top: 4px;
      line-height: 1;
    }
    .stat-card-sub {
      font-size: 11.5px;
      color: #64748b;
      margin-top: 6px;
      font-weight: 500;
    }

    /* Filter Toolbar */
    .toolbar-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      padding: 14px 18px;
      margin-bottom: 24px;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 14px;
    }
    .filter-tabs-group {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }
    .filter-btn {
      border: 1px solid transparent;
      font-size: 12.5px;
      font-weight: 700;
      padding: 8px 16px;
      border-radius: 10px;
      cursor: pointer;
      transition: all 0.15s ease;
      background: #f1f5f9;
      color: #475569;
    }
    .filter-btn:hover {
      background: #e2e8f0;
      color: #0f172a;
    }
    .filter-btn.active {
      background: #2563eb !important;
      color: #ffffff !important;
      border-color: #2563eb !important;
      box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
    }
    .filter-btn.btn-red { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
    .filter-btn.btn-amber { background: #fffbeb; color: #d97706; border-color: #fde68a; }
    .filter-btn.btn-emerald { background: #f0fdf4; color: #16a34a; border-color: #bbf7d0; }
    .filter-btn.btn-blue { background: #eff6ff; color: #2563eb; border-color: #bfdbfe; }

    .search-input-box {
      position: relative;
      min-width: 240px;
    }
    .search-input-box input {
      width: 100%;
      padding: 9px 14px 9px 36px;
      border: 1.5px solid #cbd5e1;
      border-radius: 10px;
      font-size: 13px;
      outline: none;
      font-family: inherit;
      transition: border-color 0.2s ease;
    }
    .search-input-box input:focus {
      border-color: #2563eb;
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }
    .search-input-box svg {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      color: #94a3b8;
      pointer-events: none;
    }

    /* Section Cards & Grid */
    .section-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      margin-bottom: 24px;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
      overflow: hidden;
    }
    .section-card-header {
      background: #ffffff;
      padding: 16px 22px;
      border-bottom: 1px solid #f1f5f9;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .section-card-title {
      font-size: 16px;
      font-weight: 800;
      color: #0f172a;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .section-pill {
      font-size: 11.5px;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: 99px;
      line-height: 1;
      display: inline-flex;
      align-items: center;
      white-space: nowrap;
      flex-shrink: 0;
    }
    .pill-red { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .pill-amber { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
    .pill-emerald { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }
    .pill-blue { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }

    .section-card-body {
      padding: 20px;
    }

    /* Staff Items Grid */
    .staff-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
      gap: 16px;
    }
    .staff-box {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 16px;
      box-shadow: 0 1px 4px rgba(15, 23, 42, 0.02);
      transition: all 0.18s ease;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .staff-box:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 18px -4px rgba(15, 23, 42, 0.08);
      border-color: #cbd5e1;
    }
    .staff-top-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 12px;
      min-height: 24px;
    }
    .staff-clock-badge {
      font-size: 11px;
      font-weight: 600;
      color: #64748b;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      padding: 3px 8px;
      border-radius: 6px;
      white-space: nowrap;
      line-height: 1.2;
      display: inline-flex;
      align-items: center;
      flex-shrink: 0;
    }
    .staff-header-info {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .staff-avatar-box {
      width: 46px;
      height: 46px;
      border-radius: 12px;
      object-fit: cover;
      background: #eff6ff;
      color: #2563eb;
      font-weight: 800;
      font-size: 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      border: 1px solid #dbeafe;
    }
    .staff-meta {
      overflow: hidden;
    }
    .staff-meta-name {
      font-size: 14px;
      font-weight: 700;
      color: #0f172a;
      line-height: 1.3;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .staff-meta-dept {
      font-size: 12px;
      color: #64748b;
      font-weight: 500;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .staff-time-box {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 9px 12px;
      font-size: 12px;
      margin-top: 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .empty-block {
      text-align: center;
      padding: 36px 20px;
      color: #64748b;
      font-size: 13px;
      font-weight: 500;
    }
  </style>
</head>
<body>

  <div class="live-wrapper">
    <!-- Header Card -->
    <div class="header-card">
      <div class="header-title-box">
        <h1>Live Monitoring Presensi Staf</h1>
        <p>Presensi harian khusus Staf Payroll — <?= $today_formatted ?></p>
      </div>
      <div>
        <button class="btn-refresh-custom" onclick="window.location.reload();">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="23 4 23 10 17 10"></polyline>
            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
          </svg>
          Refresh Data
        </button>
      </div>
    </div>

    <!-- Stat Overview Row (Bugs module style) -->
    <div class="stat-row">
      <div class="stat-card-item active" onclick="switchTab('all')" id="card_all">
        <div class="stat-card-label">Total Staf Payroll</div>
        <div class="stat-card-num" style="color: #2563eb;"><?= $payroll_staff_count ?></div>
        <div class="stat-card-sub">Staf aktif payroll</div>
      </div>
      <div class="stat-card-item" onclick="switchTab('belum_absen')" id="card_belum_absen">
        <div class="stat-card-label">Belum Absen</div>
        <div class="stat-card-num" style="color: #dc2626;"><?= count($belum_absen) ?></div>
        <div class="stat-card-sub">Belum clock-in</div>
      </div>
      <div class="stat-card-item" onclick="switchTab('absen_istirahat')" id="card_absen_istirahat">
        <div class="stat-card-label">Absen Istirahat</div>
        <div class="stat-card-num" style="color: #d97706;"><?= count($absen_istirahat) ?></div>
        <div class="stat-card-sub">Sedang istirahat</div>
      </div>
      <div class="stat-card-item" onclick="switchTab('istirahat_masuk')" id="card_istirahat_masuk">
        <div class="stat-card-label">Istirahat Masuk</div>
        <div class="stat-card-num" style="color: #16a34a;"><?= count($istirahat_masuk) ?></div>
        <div class="stat-card-sub">Kembali dari istirahat</div>
      </div>
      <div class="stat-card-item" onclick="switchTab('belum_absen_pulang')" id="card_belum_absen_pulang">
        <div class="stat-card-label">Belum Absen Pulang</div>
        <div class="stat-card-num" style="color: #2563eb;"><?= count($belum_absen_pulang) ?></div>
        <div class="stat-card-sub">Aktif belum clock-out</div>
      </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="toolbar-card">
      <div class="filter-tabs-group">
        <button class="filter-btn active" id="btn_tab_all" onclick="switchTab('all')">Semua Staf (<?= $payroll_staff_count ?>)</button>
        <button class="filter-btn btn-red" id="btn_tab_belum_absen" onclick="switchTab('belum_absen')">Belum Absen (<?= count($belum_absen) ?>)</button>
        <button class="filter-btn btn-amber" id="btn_tab_absen_istirahat" onclick="switchTab('absen_istirahat')">Absen Istirahat (<?= count($absen_istirahat) ?>)</button>
        <button class="filter-btn btn-emerald" id="btn_tab_istirahat_masuk" onclick="switchTab('istirahat_masuk')">Istirahat Masuk (<?= count($istirahat_masuk) ?>)</button>
        <button class="filter-btn btn-blue" id="btn_tab_belum_absen_pulang" onclick="switchTab('belum_absen_pulang')">Belum Absen Pulang (<?= count($belum_absen_pulang) ?>)</button>
      </div>

      <div class="search-input-box">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <input type="text" id="search_staff" placeholder="Search staff or position..." onkeyup="filterStaffCards()" />
      </div>
    </div>

    <!-- Section 1: Belum Absen -->
    <div class="section-card sec-block" id="sec_belum_absen">
      <div class="section-card-header">
        <div class="section-card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
          Staf Belum Absen
        </div>
        <span class="section-pill pill-red"><?= count($belum_absen) ?> Staf</span>
      </div>
      <div class="section-card-body">
        <?php if (empty($belum_absen)): ?>
          <div class="empty-block">Semua staf payroll telah melakukan presensi hari ini.</div>
        <?php else: ?>
          <div class="staff-grid">
            <?php foreach ($belum_absen as $item): ?>
              <div class="staff-box staff-card-item" data-name="<?= strtolower($item['first_name'].' '.$item['last_name'].' '.$item['department_name'].' '.$item['designation_name']) ?>">
                <div>
                  <div class="staff-top-bar">
                    <span class="section-pill pill-red">Belum Clock-In</span>
                    <span class="staff-clock-badge"><?= date('d/m/Y') ?></span>
                  </div>
                  <div class="staff-header-info">
                    <?php 
                      $photo_url = !empty($item['profile_photo']) ? base_url('uploads/users/thumb/' . $item['profile_photo']) : '';
                      $initials = strtoupper(substr($item['first_name'], 0, 1) . substr($item['last_name'] ?? '', 0, 1));
                    ?>
                    <?php if (!empty($item['profile_photo'])): ?>
                      <img src="<?= $photo_url ?>" class="staff-avatar-box" alt="Avatar" onerror="this.outerHTML='<div class=\'staff-avatar-box\'><?= $initials ?></div>'">
                    <?php else: ?>
                      <div class="staff-avatar-box"><?= $initials ?></div>
                    <?php endif; ?>
                    <div class="staff-meta">
                      <div class="staff-meta-name"><?= esc($item['first_name'] . ' ' . $item['last_name']) ?></div>
                      <div class="staff-meta-dept"><?= esc($item['designation_name'] ?? ($item['department_name'] ?? 'Staf')) ?></div>
                    </div>
                  </div>
                </div>
                <div class="staff-time-box">
                  <span style="color:#64748b;font-weight:600;">Status Presensi:</span>
                  <strong style="color:#dc2626;font-weight:700;">Belum Hadir</strong>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Section 2: Absen Istirahat -->
    <div class="section-card sec-block" id="sec_absen_istirahat">
      <div class="section-card-header">
        <div class="section-card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
          Staf Absen Istirahat (Sedang Istirahat)
        </div>
        <span class="section-pill pill-amber"><?= count($absen_istirahat) ?> Staf</span>
      </div>
      <div class="section-card-body">
        <?php if (empty($absen_istirahat)): ?>
          <div class="empty-block">Tidak ada staf yang sedang dalam masa istirahat saat ini.</div>
        <?php else: ?>
          <div class="staff-grid">
            <?php foreach ($absen_istirahat as $item): ?>
              <?php $ts = $item['timesheet']; ?>
              <div class="staff-box staff-card-item" data-name="<?= strtolower($item['first_name'].' '.$item['last_name'].' '.$item['department_name'].' '.$item['designation_name']) ?>">
                <div>
                  <div class="staff-top-bar">
                    <span class="section-pill pill-amber">Sedang Istirahat</span>
                    <?php if (!empty($ts['clock_in'])): ?>
                      <span class="staff-clock-badge">Clock In: <?= date('H:i:s', strtotime($ts['clock_in'])) ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="staff-header-info">
                    <?php 
                      $photo_url = !empty($item['profile_photo']) ? base_url('uploads/users/thumb/' . $item['profile_photo']) : '';
                      $initials = strtoupper(substr($item['first_name'], 0, 1) . substr($item['last_name'] ?? '', 0, 1));
                    ?>
                    <?php if (!empty($item['profile_photo'])): ?>
                      <img src="<?= $photo_url ?>" class="staff-avatar-box" alt="Avatar" onerror="this.outerHTML='<div class=\'staff-avatar-box\'><?= $initials ?></div>'">
                    <?php else: ?>
                      <div class="staff-avatar-box"><?= $initials ?></div>
                    <?php endif; ?>
                    <div class="staff-meta">
                      <div class="staff-meta-name"><?= esc($item['first_name'] . ' ' . $item['last_name']) ?></div>
                      <div class="staff-meta-dept"><?= esc($item['designation_name'] ?? ($item['department_name'] ?? 'Staf')) ?></div>
                    </div>
                  </div>
                </div>
                <div class="staff-time-box">
                  <span style="color:#64748b;font-weight:600;">Mulai Istirahat:</span>
                  <strong style="color:#d97706;font-weight:700;"><?= esc($ts['break_out'] ?? '-') ?></strong>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Section 3: Istirahat Masuk -->
    <div class="section-card sec-block" id="sec_istirahat_masuk">
      <div class="section-card-header">
        <div class="section-card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
          Staf Istirahat Masuk (Kembali Bekerja)
        </div>
        <span class="section-pill pill-emerald"><?= count($istirahat_masuk) ?> Staf</span>
      </div>
      <div class="section-card-body">
        <?php if (empty($istirahat_masuk)): ?>
          <div class="empty-block">Belum ada staf yang tercatat selesai istirahat hari ini.</div>
        <?php else: ?>
          <div class="staff-grid">
            <?php foreach ($istirahat_masuk as $item): ?>
              <?php $ts = $item['timesheet']; ?>
              <div class="staff-box staff-card-item" data-name="<?= strtolower($item['first_name'].' '.$item['last_name'].' '.$item['department_name'].' '.$item['designation_name']) ?>">
                <div>
                  <div class="staff-top-bar">
                    <span class="section-pill pill-emerald">Sudah Kembali</span>
                    <?php if (!empty($ts['clock_in'])): ?>
                      <span class="staff-clock-badge">Clock In: <?= date('H:i:s', strtotime($ts['clock_in'])) ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="staff-header-info">
                    <?php 
                      $photo_url = !empty($item['profile_photo']) ? base_url('uploads/users/thumb/' . $item['profile_photo']) : '';
                      $initials = strtoupper(substr($item['first_name'], 0, 1) . substr($item['last_name'] ?? '', 0, 1));
                    ?>
                    <?php if (!empty($item['profile_photo'])): ?>
                      <img src="<?= $photo_url ?>" class="staff-avatar-box" alt="Avatar" onerror="this.outerHTML='<div class=\'staff-avatar-box\'><?= $initials ?></div>'">
                    <?php else: ?>
                      <div class="staff-avatar-box"><?= $initials ?></div>
                    <?php endif; ?>
                    <div class="staff-meta">
                      <div class="staff-meta-name"><?= esc($item['first_name'] . ' ' . $item['last_name']) ?></div>
                      <div class="staff-meta-dept"><?= esc($item['designation_name'] ?? ($item['department_name'] ?? 'Staf')) ?></div>
                    </div>
                  </div>
                </div>
                <div class="staff-time-box">
                  <span style="color:#64748b;font-weight:600;">Masuk Istirahat:</span>
                  <strong style="color:#16a34a;font-weight:700;"><?= esc($ts['break_in'] ?? '-') ?></strong>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Section 4: Belum Absen Pulang -->
    <div class="section-card sec-block" id="sec_belum_absen_pulang">
      <div class="section-card-header">
        <div class="section-card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
          Staf Belum Absen Pulang
        </div>
        <span class="section-pill pill-blue"><?= count($belum_absen_pulang) ?> Staf</span>
      </div>
      <div class="section-card-body">
        <?php if (empty($belum_absen_pulang)): ?>
          <div class="empty-block">Tidak ada staf yang aktif belum absen pulang saat ini.</div>
        <?php else: ?>
          <div class="staff-grid">
            <?php foreach ($belum_absen_pulang as $item): ?>
              <?php $ts = $item['timesheet']; ?>
              <div class="staff-box staff-card-item" data-name="<?= strtolower($item['first_name'].' '.$item['last_name'].' '.$item['department_name'].' '.$item['designation_name']) ?>">
                <div>
                  <div class="staff-top-bar">
                    <span class="section-pill pill-blue">Aktif Bekerja</span>
                    <?php if (!empty($ts['clock_in'])): ?>
                      <span class="staff-clock-badge">Clock In: <?= date('H:i:s', strtotime($ts['clock_in'])) ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="staff-header-info">
                    <?php 
                      $photo_url = !empty($item['profile_photo']) ? base_url('uploads/users/thumb/' . $item['profile_photo']) : '';
                      $initials = strtoupper(substr($item['first_name'], 0, 1) . substr($item['last_name'] ?? '', 0, 1));
                    ?>
                    <?php if (!empty($item['profile_photo'])): ?>
                      <img src="<?= $photo_url ?>" class="staff-avatar-box" alt="Avatar" onerror="this.outerHTML='<div class=\'staff-avatar-box\'><?= $initials ?></div>'">
                    <?php else: ?>
                      <div class="staff-avatar-box"><?= $initials ?></div>
                    <?php endif; ?>
                    <div class="staff-meta">
                      <div class="staff-meta-name"><?= esc($item['first_name'] . ' ' . $item['last_name']) ?></div>
                      <div class="staff-meta-dept"><?= esc($item['designation_name'] ?? ($item['department_name'] ?? 'Staf')) ?></div>
                    </div>
                  </div>
                </div>
                <div class="staff-time-box">
                  <span style="color:#64748b;font-weight:600;">Status Pulang:</span>
                  <strong style="color:#2563eb;font-weight:700;">Belum Clock-Out</strong>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script>
    let activeTab = 'all';

    function switchTab(tabKey) {
      activeTab = tabKey;
      
      // Update Stat Cards active state
      document.querySelectorAll('.stat-card-item').forEach(card => card.classList.remove('active'));
      const activeCard = document.getElementById('card_' + tabKey);
      if (activeCard) activeCard.classList.add('active');

      // Update Filter Buttons active state
      document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
      const activeBtn = document.getElementById('btn_tab_' + tabKey);
      if (activeBtn) activeBtn.classList.add('active');

      // Show/Hide Sections
      const sections = ['belum_absen', 'absen_istirahat', 'istirahat_masuk', 'belum_absen_pulang'];
      sections.forEach(secKey => {
        const secEl = document.getElementById('sec_' + secKey);
        if (secEl) {
          if (tabKey === 'all' || tabKey === secKey) {
            secEl.style.display = 'block';
          } else {
            secEl.style.display = 'none';
          }
        }
      });

      filterStaffCards();
    }

    function filterStaffCards() {
      const query = document.getElementById('search_staff').value.toLowerCase().trim();
      document.querySelectorAll('.staff-card-item').forEach(card => {
        const nameData = card.getAttribute('data-name') || '';
        if (query === '' || nameData.includes(query)) {
          card.style.display = 'flex';
        } else {
          card.style.display = 'none';
        }
      });
    }

    // Auto refresh setiap 30 detik
    setInterval(() => {
      window.location.reload();
    }, 30000);
  </script>

</body>
</html>
