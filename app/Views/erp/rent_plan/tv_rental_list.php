<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Monitoring Penyewa Unit - Istana Komputer') ?></title>
    <link rel="icon" type="image/png" href="<?= base_url('favicon.ico') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-main: #070b14;
            --bg-card: #0f172a;
            --bg-card-hover: #16223d;
            --border-card: #1e293b;
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --accent-blue: #3b82f6;
            --accent-cyan: #06b6d4;
            --danger-red: #ef4444;
            --warning-amber: #f59e0b;
            --warning-orange: #f97316;
            --success-green: #10b981;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-main);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            user-select: none;
            -webkit-user-select: none;
        }

        /* Top Progress Bar for 10s Timer */
        .timer-progress-wrap {
            width: 100%;
            height: 5px;
            background: rgba(255, 255, 255, 0.08);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
        }

        .timer-progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #3b82f6, #06b6d4, #10b981);
            box-shadow: 0 0 12px rgba(6, 182, 212, 0.8);
            transition: width 0.1s linear;
        }

        /* TV Header */
        header {
            padding: 14px 24px 10px 24px;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-shrink: 0;
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-badge {
            background: linear-gradient(135deg, #1e3a8a, #0284c7);
            color: #ffffff;
            font-weight: 800;
            font-size: 1.1rem;
            padding: 8px 14px;
            border-radius: 10px;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.35);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .brand-badge svg {
            width: 20px;
            height: 20px;
            fill: currentColor;
        }

        .brand-text h1 {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.3px;
            color: #ffffff;
            line-height: 1.2;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .brand-text p {
            font-size: 0.82rem;
            color: var(--text-secondary);
            font-weight: 500;
        }

        /* Stat Counter Strips */
        .header-stats {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stat-pill {
            background: rgba(30, 41, 59, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 6px 14px;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-width: 86px;
        }

        .stat-pill .num {
            font-size: 1.35rem;
            font-weight: 800;
            line-height: 1;
            font-family: 'JetBrains Mono', monospace;
        }

        .stat-pill .label {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin-top: 3px;
            color: var(--text-secondary);
        }

        .stat-pill.pill-total .num { color: #38bdf8; }
        .stat-pill.pill-overdue {
            border-color: rgba(239, 68, 68, 0.4);
            background: rgba(239, 68, 68, 0.12);
        }
        .stat-pill.pill-overdue .num { color: #f87171; }
        .stat-pill.pill-today {
            border-color: rgba(249, 115, 22, 0.4);
            background: rgba(249, 115, 22, 0.12);
        }
        .stat-pill.pill-today .num { color: #fb923c; }
        .stat-pill.pill-urgent {
            border-color: rgba(234, 179, 8, 0.4);
            background: rgba(234, 179, 8, 0.12);
        }
        .stat-pill.pill-urgent .num { color: #facc15; }
        .stat-pill.pill-safe .num { color: #34d399; }

        /* Clock & Action Controls */
        .header-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .clock-widget {
            text-align: right;
        }

        .clock-time {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.6rem;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: 1px;
            line-height: 1;
        }

        .clock-date {
            font-size: 0.8rem;
            color: var(--text-secondary);
            font-weight: 500;
            margin-top: 2px;
        }

        .btn-icon-tv {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #ffffff;
            width: 42px;
            height: 42px;
            border-radius: 10px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .btn-icon-tv:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: scale(1.05);
        }

        .btn-icon-tv svg {
            width: 20px;
            height: 20px;
            fill: currentColor;
        }

        /* Main Display Screen */
        main {
            flex: 1;
            padding: 16px 24px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        /* Slide Viewport */
        .slider-viewport {
            width: 100%;
            height: 100%;
            position: relative;
        }

        .slide-page {
            position: absolute;
            inset: 0;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            grid-template-rows: repeat(2, 1fr);
            gap: 16px;
            opacity: 0;
            visibility: hidden;
            transform: scale(0.97) translateY(12px);
            transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .slide-page.active {
            opacity: 1;
            visibility: visible;
            transform: scale(1) translateY(0);
        }

        /* 6 Rental Cards Grid */
        .rental-card {
            background: var(--bg-card);
            border: 1.5px solid var(--border-card);
            border-radius: 16px;
            padding: 16px 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4);
            transition: transform 0.25s ease, border-color 0.25s ease;
        }

        /* Accent glows based on urgency */
        .rental-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 6px;
            height: 100%;
            border-radius: 16px 0 0 16px;
        }

        .card-overdue {
            border-color: rgba(239, 68, 68, 0.5);
            background: linear-gradient(145deg, #190e15, #0f172a);
        }
        .card-overdue::before {
            background: #ef4444;
            box-shadow: 0 0 12px #ef4444;
        }

        .card-today {
            border-color: rgba(249, 115, 22, 0.5);
            background: linear-gradient(145deg, #1c140d, #0f172a);
        }
        .card-today::before {
            background: #f97316;
            box-shadow: 0 0 12px #f97316;
        }

        .card-urgent {
            border-color: rgba(234, 179, 8, 0.45);
            background: linear-gradient(145deg, #1a180d, #0f172a);
        }
        .card-urgent::before {
            background: #eab308;
            box-shadow: 0 0 12px #eab308;
        }

        .card-safe {
            border-color: rgba(16, 185, 129, 0.35);
            background: linear-gradient(145deg, #091717, #0f172a);
        }
        .card-safe::before {
            background: #10b981;
        }

        /* Card Header */
        .card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 10px;
        }

        .card-renter-info {
            flex: 1;
            min-width: 0;
        }

        .invoice-tag {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.76rem;
            color: #38bdf8;
            font-weight: 700;
            background: rgba(56, 189, 248, 0.12);
            padding: 3px 8px;
            border-radius: 6px;
            display: inline-block;
            margin-bottom: 4px;
        }

        .renter-name {
            font-size: 1.25rem;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .renter-meta {
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin-top: 2px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Urgency Badge */
        .badge-countdown {
            padding: 8px 14px;
            border-radius: 12px;
            text-align: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 105px;
        }

        .badge-countdown .days-val {
            font-size: 1.35rem;
            font-weight: 900;
            line-height: 1;
            font-family: 'JetBrains Mono', monospace;
        }

        .badge-countdown .days-lbl {
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-top: 2px;
        }

        .badge-overdue {
            background: linear-gradient(135deg, #dc2626, #991b1b);
            color: #ffffff;
            animation: pulse-danger 2s infinite ease-in-out;
        }

        .badge-today {
            background: linear-gradient(135deg, #ea580c, #c2410c);
            color: #ffffff;
            animation: pulse-warning 1.8s infinite ease-in-out;
        }

        .badge-urgent {
            background: linear-gradient(135deg, #ca8a04, #a16207);
            color: #ffffff;
        }

        .badge-warning {
            background: linear-gradient(135deg, #0284c7, #0369a1);
            color: #ffffff;
        }

        .badge-safe {
            background: linear-gradient(135deg, #059669, #047857);
            color: #ffffff;
        }

        @keyframes pulse-danger {
            0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
            50% { box-shadow: 0 0 20px 4px rgba(239, 68, 68, 0.45); }
        }

        @keyframes pulse-warning {
            0%, 100% { box-shadow: 0 0 0 0 rgba(249, 115, 22, 0.7); }
            50% { box-shadow: 0 0 18px 4px rgba(249, 115, 22, 0.4); }
        }

        /* Card Middle: Unit Details */
        .card-unit-box {
            background: rgba(0, 0, 0, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 10px 14px;
            margin: 8px 0;
        }

        .laptop-name-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .laptop-name {
            font-size: 0.98rem;
            font-weight: 700;
            color: #e2e8f0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .laptop-spec {
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin-top: 3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .barcode-pill {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.76rem;
            background: rgba(255, 255, 255, 0.08);
            color: #cbd5e1;
            padding: 2px 7px;
            border-radius: 4px;
            flex-shrink: 0;
        }

        /* Card Bottom: Dates & Payment Status */
        .card-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 6px;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            font-size: 0.82rem;
        }

        .date-range {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--text-secondary);
        }

        .date-range strong {
            color: #f1f5f9;
        }

        .status-pill-wrap {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .pill-pay {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            padding: 3px 8px;
            border-radius: 6px;
        }

        .pill-pay.paid {
            background: rgba(16, 185, 129, 0.2);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .pill-pay.unpaid {
            background: rgba(239, 68, 68, 0.2);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .pill-pay.half {
            background: rgba(234, 179, 8, 0.2);
            color: #facc15;
            border: 1px solid rgba(234, 179, 8, 0.3);
        }

        /* Footer TV Navigation */
        footer {
            padding: 10px 24px 14px 24px;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(16px);
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .slider-controls {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-dots {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .dot.active {
            width: 32px;
            border-radius: 8px;
            background: linear-gradient(90deg, #3b82f6, #06b6d4);
            box-shadow: 0 0 10px rgba(6, 182, 212, 0.6);
        }

        .slider-info {
            font-size: 0.92rem;
            color: var(--text-secondary);
            font-weight: 600;
        }

        .slider-info span {
            color: #ffffff;
            font-weight: 800;
        }

        .footer-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-ctrl {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #ffffff;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }

        .btn-ctrl:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .btn-ctrl svg {
            width: 16px;
            height: 16px;
            fill: currentColor;
        }

        /* Empty state */
        .empty-state {
            grid-column: 1 / -1;
            grid-row: 1 / -1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            text-align: center;
        }

        .empty-state svg {
            width: 64px;
            height: 64px;
            margin-bottom: 12px;
            opacity: 0.4;
        }
    </style>
</head>
<body>

    <!-- Progress bar for 10s slide cycle -->
    <div class="timer-progress-wrap">
        <div id="timerProgressBar" class="timer-progress-bar"></div>
    </div>

    <!-- Header -->
    <header>
        <div class="header-brand">
            <div class="brand-badge">
                <svg viewBox="0 0 24 24"><path d="M20 18c1.1 0 1.99-.9 1.99-2L22 6c0-1.1-.9-2-2-2H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2H0v2h24v-2h-4zM4 6h16v10H4V6z"/></svg>
                ISKOM
            </div>
            <div class="brand-text">
                <h1>MONITORING SEWA UNIT TV</h1>
                <p>Status Masa Sewa & Jadwal Jatuh Tempo • PT Istana Komputer</p>
            </div>
        </div>

        <div class="header-stats">
            <div class="stat-pill pill-total">
                <div class="num" id="statTotal"><?= esc($stats['total'] ?? 0) ?></div>
                <div class="label">Total Sewa</div>
            </div>
            <div class="stat-pill pill-overdue">
                <div class="num" id="statOverdue"><?= esc($stats['overdue'] ?? 0) ?></div>
                <div class="label">Telat</div>
            </div>
            <div class="stat-pill pill-today">
                <div class="num" id="statToday"><?= esc($stats['today'] ?? 0) ?></div>
                <div class="label">Hari Ini</div>
            </div>
            <div class="stat-pill pill-urgent">
                <div class="num" id="statUrgent"><?= esc($stats['urgent'] ?? 0) ?></div>
                <div class="label">H-1 s/d H-3</div>
            </div>
            <div class="stat-pill pill-safe">
                <div class="num" id="statSafe"><?= esc($stats['safe'] ?? 0) ?></div>
                <div class="label">Aman (>7h)</div>
            </div>
        </div>

        <div class="header-right">
            <div class="clock-widget">
                <div class="clock-time" id="liveClock">--:--:--</div>
                <div class="clock-date" id="liveDate">Memuat waktu...</div>
            </div>
            <button class="btn-icon-tv" id="btnFullscreen" title="Toggle Fullscreen (F11)">
                <svg viewBox="0 0 24 24"><path d="M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z"/></svg>
            </button>
        </div>
    </header>

    <!-- Main TV Viewport -->
    <main>
        <div class="slider-viewport" id="sliderViewport">
            <?php if (empty($slides)): ?>
                <div class="slide-page active">
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14zM7 10h2v7H7zm4-3h2v10h-2zm4 6h2v4h-2z"/></svg>
                        <h2 style="font-size: 1.4rem; color: #cbd5e1; margin-bottom: 6px;">Tidak Ada Data Sewa Berjalan</h2>
                        <p>Semua unit sewa saat ini dalam status selesai atau belum ada tagihan aktif.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($slides as $pageIdx => $pageItems): ?>
                    <div class="slide-page <?= $pageIdx === 0 ? 'active' : '' ?>" data-index="<?= $pageIdx ?>">
                        <?php foreach ($pageItems as $item): ?>
                            <?php 
                                $sisa = (int)$item['sisa_hari'];
                                $cardClass = 'card-safe';
                                $badgeClass = 'badge-safe';
                                $badgeDaysText = $sisa . ' HARI';
                                $badgeLabelText = 'SISA SEWA';

                                if ($sisa < 0) {
                                    $cardClass = 'card-overdue';
                                    $badgeClass = 'badge-overdue';
                                    $badgeDaysText = abs($sisa) . ' HARI';
                                    $badgeLabelText = 'TELAT';
                                } elseif ($sisa === 0) {
                                    $cardClass = 'card-today';
                                    $badgeClass = 'badge-today';
                                    $badgeDaysText = 'HARI INI';
                                    $badgeLabelText = 'JATUH TEMPO';
                                } elseif ($sisa <= 3) {
                                    $cardClass = 'card-urgent';
                                    $badgeClass = 'badge-urgent';
                                    $badgeDaysText = 'H-' . $sisa;
                                    $badgeLabelText = 'SEGERA HABIS';
                                } elseif ($sisa <= 7) {
                                    $cardClass = 'card-urgent';
                                    $badgeClass = 'badge-warning';
                                    $badgeDaysText = $sisa . ' HARI';
                                    $badgeLabelText = 'MENDEKATI';
                                }

                                $payStatus = strtolower($item['status_pembayaran'] ?? 'belum');
                                $payClass = 'unpaid';
                                $payText = 'Belum Lunas';
                                if ($payStatus === 'sudah' || $payStatus === 'paid') {
                                    $payClass = 'paid';
                                    $payText = 'Lunas';
                                } elseif ($payStatus === 'sebagian' || $payStatus === 'half-paid') {
                                    $payClass = 'half';
                                    $payText = 'Sebagian';
                                }
                            ?>
                            <div class="rental-card <?= $cardClass ?>">
                                <div>
                                    <div class="card-top">
                                        <div class="card-renter-info">
                                            <span class="invoice-tag"><?= esc($item['invoice_number']) ?></span>
                                            <h2 class="renter-name" title="<?= esc($item['nama_penyewa']) ?>">
                                                <?= esc($item['nama_penyewa'] ?: 'Penyewa Unit') ?>
                                            </h2>
                                            <div class="renter-meta">
                                                <span><?= esc(ucfirst($item['jenis_sewa'] ?? 'Pribadi')) ?></span>
                                                <?php if (!empty($item['whatsapp'])): ?>
                                                    <span>•</span>
                                                    <span><?= esc($item['whatsapp']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="badge-countdown <?= $badgeClass ?>">
                                            <span class="days-val"><?= $badgeDaysText ?></span>
                                            <span class="days-lbl"><?= $badgeLabelText ?></span>
                                        </div>
                                    </div>

                                    <div class="card-unit-box">
                                        <div class="laptop-name-row">
                                            <div class="laptop-name" title="<?= esc($item['nama_laptop']) ?>">
                                                <?= esc($item['nama_laptop'] ?: 'Unit Laptop') ?>
                                            </div>
                                            <span class="barcode-pill">
                                                <?= esc($item['barcode'] !== '-' ? $item['barcode'] : $item['kode_unit']) ?>
                                            </span>
                                        </div>
                                        <?php if (!empty($item['spek_laptop'])): ?>
                                            <div class="laptop-spec"><?= esc($item['spek_laptop']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="card-bottom">
                                    <div class="date-range">
                                        <span>Tempo:</span>
                                        <strong><?= date('d M Y', strtotime($item['invoice_due_date'])) ?></strong>
                                    </div>
                                    <div class="status-pill-wrap">
                                        <span class="pill-pay <?= $payClass ?>"><?= $payText ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer TV Navigation -->
    <footer>
        <div class="slider-controls">
            <button class="btn-ctrl" id="btnPrev">
                <svg viewBox="0 0 24 24"><path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
                Prev
            </button>
            <button class="btn-ctrl" id="btnPause">
                <svg id="pauseIcon" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                <span id="pauseText">Pause</span>
            </button>
            <button class="btn-ctrl" id="btnNext">
                Next
                <svg viewBox="0 0 24 24"><path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
            </button>

            <div class="page-dots" id="pageDots">
                <?php for ($i = 0; $i < count($slides); $i++): ?>
                    <div class="dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>"></div>
                <?php endfor; ?>
            </div>
        </div>

        <div class="slider-info">
            Halaman <span id="currentSlideNumber">1</span> dari <span id="totalSlideNumber"><?= max(1, count($slides)) ?></span> 
            • Berganti otomatis tiap 10 detik
        </div>

        <div class="footer-actions">
            <span style="font-size: 0.78rem; color: var(--text-muted);" id="lastSyncText">
                Update: <?= date('H:i:s') ?> WIB
            </span>
        </div>
    </footer>

    <!-- TV Display Logic: 10s Auto-Slider, Clock, Fullscreen & Background Poller -->
    <script>
        (function() {
            let currentIndex = 0;
            let totalSlides = <?= count($slides) ?>;
            let isPaused = false;
            let slideDuration = 10000; // 10 detik sesuai instruksi user
            let progressInterval = 50; // update bar tiap 50ms
            let elapsedInSlide = 0;
            let timerHandle = null;

            const progressBar = document.getElementById('timerProgressBar');
            const currentSlideEl = document.getElementById('currentSlideNumber');
            const totalSlideEl = document.getElementById('totalSlideNumber');
            const dotsContainer = document.getElementById('pageDots');
            const btnPause = document.getElementById('btnPause');
            const pauseIcon = document.getElementById('pauseIcon');
            const pauseText = document.getElementById('pauseText');
            const btnPrev = document.getElementById('btnPrev');
            const btnNext = document.getElementById('btnNext');
            const btnFullscreen = document.getElementById('btnFullscreen');
            const liveClock = document.getElementById('liveClock');
            const liveDate = document.getElementById('liveDate');
            const lastSyncText = document.getElementById('lastSyncText');

            // 1. Digital Clock (WIB)
            function updateClock() {
                const now = new Date();
                const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

                const dayName = days[now.getDay()];
                const dateNum = now.getDate();
                const monthName = months[now.getMonth()];
                const year = now.getFullYear();

                const hh = String(now.getHours()).padStart(2, '0');
                const mm = String(now.getMinutes()).padStart(2, '0');
                const ss = String(now.getSeconds()).padStart(2, '0');

                liveClock.textContent = `${hh}:${mm}:${ss}`;
                liveDate.textContent = `${dayName}, ${dateNum} ${monthName} ${year}`;
            }
            setInterval(updateClock, 1000);
            updateClock();

            // 2. Slide Navigation
            function showSlide(index) {
                if (totalSlides <= 0) return;
                const pages = document.querySelectorAll('.slide-page');
                const dots = document.querySelectorAll('.dot');

                if (index >= totalSlides) index = 0;
                if (index < 0) index = totalSlides - 1;

                currentIndex = index;

                pages.forEach((page, i) => {
                    if (i === currentIndex) {
                        page.classList.add('active');
                    } else {
                        page.classList.remove('active');
                    }
                });

                dots.forEach((dot, i) => {
                    if (i === currentIndex) {
                        dot.classList.add('active');
                    } else {
                        dot.classList.remove('active');
                    }
                });

                currentSlideEl.textContent = currentIndex + 1;
                elapsedInSlide = 0;
                progressBar.style.width = '0%';
            }

            // 3. 10-Second Looping Timer
            function tickProgress() {
                if (!isPaused && totalSlides > 1) {
                    elapsedInSlide += progressInterval;
                    const pct = Math.min(100, (elapsedInSlide / slideDuration) * 100);
                    progressBar.style.width = pct + '%';

                    if (elapsedInSlide >= slideDuration) {
                        showSlide(currentIndex + 1);
                    }
                }
            }

            timerHandle = setInterval(tickProgress, progressInterval);

            // Controls
            btnPause.addEventListener('click', function() {
                isPaused = !isPaused;
                if (isPaused) {
                    pauseText.textContent = 'Play';
                    pauseIcon.innerHTML = '<path d="M8 5v14l11-7z"/>';
                } else {
                    pauseText.textContent = 'Pause';
                    pauseIcon.innerHTML = '<path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/>';
                }
            });

            btnPrev.addEventListener('click', function() {
                showSlide(currentIndex - 1);
            });

            btnNext.addEventListener('click', function() {
                showSlide(currentIndex + 1);
            });

            dotsContainer.addEventListener('click', function(e) {
                const target = e.target.closest('.dot');
                if (target) {
                    const idx = parseInt(target.getAttribute('data-index'), 10);
                    showSlide(idx);
                }
            });

            // Keyboard navigation for TV remote or presenter
            document.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowRight' || e.key === 'PageDown' || e.key === ' ') {
                    showSlide(currentIndex + 1);
                } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
                    showSlide(currentIndex - 1);
                } else if (e.key === 'f' || e.key === 'F11') {
                    toggleFullscreen();
                }
            });

            // Fullscreen Toggle
            function toggleFullscreen() {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen().catch(() => {});
                } else {
                    if (document.exitFullscreen) {
                        document.exitFullscreen().catch(() => {});
                    }
                }
            }
            btnFullscreen.addEventListener('click', toggleFullscreen);

            // 4. Background Data Poller (Every 90s)
            function pollFreshData() {
                fetch('<?= site_url('rental-list/data') ?>')
                    .then(r => r.json())
                    .then(res => {
                        if (res && res.status === 'success') {
                            // Update statistics pills
                            document.getElementById('statTotal').textContent = res.stats.total;
                            document.getElementById('statOverdue').textContent = res.stats.overdue;
                            document.getElementById('statToday').textContent = res.stats.today;
                            document.getElementById('statUrgent').textContent = res.stats.urgent;
                            document.getElementById('statSafe').textContent = res.stats.safe;

                            const d = new Date();
                            const hh = String(d.getHours()).padStart(2, '0');
                            const mm = String(d.getMinutes()).padStart(2, '0');
                            const ss = String(d.getSeconds()).padStart(2, '0');
                            lastSyncText.textContent = `Update: ${hh}:${mm}:${ss} WIB`;
                        }
                    })
                    .catch(() => {});
            }
            setInterval(pollFreshData, 90000);

            // Re-sync full page reload every 15 minutes to guarantee fresh DOM & prevent memory leak on 24/7 TV
            setTimeout(function() {
                window.location.reload();
            }, 900000);

        })();
    </script>
</body>
</html>
