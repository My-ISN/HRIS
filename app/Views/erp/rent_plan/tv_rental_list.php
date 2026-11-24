<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Monitoring Sewa Unit - Istana Komputer') ?></title>
    <link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/fonts/feather.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/fonts/fontawesome.css') ?>">
    <style>
        /* ── HRIS ERP Design System (Clean Executive TV Display) ── */
        :root {
            --bg-body: #f1f5f9;
            --bg-card: #ffffff;
            --bg-subtle: #f8fafc;
            --border-color: #e2e8f0;
            --border-card: #cbd5e1;
            --text-main: #334155;
            --text-heading: #0f172a;
            --text-muted: #64748b;
            --primary: #2563eb;
            --primary-bg: #eff6ff;
            --danger: #dc2626;
            --danger-bg: #fef2f2;
            --danger-border: #fecaca;
            --warning: #d97706;
            --warning-bg: #fffbeb;
            --warning-border: #fde68a;
            --warning-orange: #ea580c;
            --warning-orange-bg: #fff7ed;
            --warning-orange-border: #fed7aa;
            --success: #16a34a;
            --success-bg: #f0fdf4;
            --success-border: #bbf7d0;
        }

        /* Dark mode support (Executive Command Center) */
        body.dark-theme {
            --bg-body: #0b0f19;
            --bg-card: #111827;
            --bg-subtle: #1a2234;
            --border-color: #1f2937;
            --border-card: #27354f;
            --text-main: #e2e8f0;
            --text-heading: #ffffff;
            --text-muted: #94a3b8;
            --primary-bg: #1e293b;
            --danger-bg: rgba(220, 38, 38, 0.16);
            --danger-border: rgba(220, 38, 38, 0.35);
            --warning-bg: rgba(217, 119, 6, 0.16);
            --warning-border: rgba(217, 119, 6, 0.35);
            --warning-orange-bg: rgba(234, 88, 12, 0.16);
            --warning-orange-border: rgba(234, 88, 12, 0.35);
            --success-bg: rgba(22, 163, 74, 0.16);
            --success-border: rgba(22, 163, 74, 0.35);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            width: 100vw;
            height: 100vh;
            margin: 0;
            padding: 0;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            background-color: var(--bg-body);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: var(--text-main);
            user-select: none;
            -webkit-user-select: none;
        }

        /* Top Progress Bar for 10s Timer */
        .timer-progress-wrap {
            width: 100%;
            height: 4px;
            background: var(--border-color);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
        }

        .timer-progress-bar {
            height: 100%;
            width: 0%;
            background: var(--primary);
            transition: width 0.08s linear;
        }

        /* ── Header Area (Bersih: Hanya Stat Cards & Controls) ── */
        header {
            height: 76px;
            padding: 0 24px;
            background: var(--bg-card);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-shrink: 0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }

        /* Stat Cards: High-Craft Executive Metric Chips */
        .header-stats {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: nowrap;
        }

        .exp-stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 10px;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 140px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            transition: border-color 0.2s ease, transform 0.15s ease;
        }

        .stat-icon-wrap {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .stat-icon-total {
            background: rgba(24, 144, 255, 0.12);
            color: var(--primary);
        }

        .stat-icon-overdue {
            background: rgba(255, 77, 79, 0.14);
            color: var(--danger);
        }

        .stat-icon-today {
            background: rgba(249, 115, 22, 0.14);
            color: var(--warning-orange);
        }

        .stat-icon-urgent {
            background: rgba(255, 169, 64, 0.14);
            color: var(--warning);
        }

        .stat-icon-safe {
            background: rgba(34, 197, 94, 0.14);
            color: var(--success);
        }

        .stat-content-wrap {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .exp-stat-label {
            font-size: 11px;
            color: var(--text-muted);
            font-weight: 600;
            letter-spacing: 0.3px;
            line-height: 1.2;
            white-space: nowrap;
        }

        .stat-value-row {
            display: flex;
            align-items: baseline;
            gap: 4px;
            margin-top: 2px;
        }

        .exp-stat-value {
            font-size: 24px;
            font-weight: 800;
            line-height: 1;
            font-family: 'JetBrains Mono', monospace;
            font-feature-settings: 'tnum' on;
        }

        .stat-unit {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
        }

        /* Clock & Action Controls */
        .header-right {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-shrink: 0;
        }

        .clock-box {
            text-align: right;
        }

        .clock-time {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--text-heading);
            line-height: 1;
        }

        .clock-date {
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 500;
            margin-top: 3px;
        }

        .btn-header {
            background: var(--bg-subtle);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            height: 38px;
            padding: 0 12px;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s ease;
        }

        .btn-header:hover {
            background: var(--border-color);
        }

        /* ── Main Display Viewport & Slide Container ("Kegeser" Animation) ── */
        main {
            flex: 1;
            min-height: 0;
            position: relative;
            padding: 16px 20px;
            overflow: hidden;
        }

        .slide-viewport {
            width: 100%;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .slide-page {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            right: 0;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            grid-template-rows: repeat(2, minmax(0, 1fr));
            gap: 16px;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transform: translateX(100%);
            transition: transform 0.6s cubic-bezier(0.25, 1, 0.5, 1), opacity 0.35s ease;
        }

        .slide-page.active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            transform: translateX(0);
            z-index: 2;
        }

        /* ── 6 Rental Cards Grid (Command Center TV Display) ── */
        .rental-card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 14px;
            box-shadow: 0 4px 14px -2px rgba(15, 23, 42, 0.05), 0 2px 6px -1px rgba(15, 23, 42, 0.03);
            padding: 16px 18px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            height: 100%;
            min-height: 0;
            min-width: 0;
            overflow: hidden;
            transition: border-color 0.2s ease, transform 0.15s ease;
        }

        /* Card Top: Baris 1 - Tag Invoice + Jenis Sewa & Status Badge */
        .card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            min-width: 0;
        }

        .card-tags {
            display: flex;
            align-items: center;
            gap: 6px;
            min-width: 0;
        }

        .invoice-pill {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.74rem;
            color: var(--primary);
            background: var(--primary-bg);
            border: 1px solid rgba(37, 99, 235, 0.25);
            padding: 3px 8px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-weight: 700;
        }

        .jenis-pill {
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--text-muted);
            background: var(--bg-subtle);
            border: 1px solid var(--border-color);
            padding: 3px 8px;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        /* Solid High-Visibility Status Pill */
        .badge-status {
            padding: 5px 12px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
            line-height: 1;
        }

        .badge-status .val {
            font-size: 0.95rem;
            font-weight: 800;
            font-family: 'JetBrains Mono', monospace;
            letter-spacing: -0.02em;
        }

        .badge-status .lbl {
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding-left: 6px;
            border-left: 1px solid currentColor;
        }

        .badge-overdue {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .badge-today {
            background: #fff7ed;
            color: #ea580c;
            border: 1px solid #fed7aa;
        }

        .badge-urgent {
            background: #fffbeb;
            color: #d97706;
            border: 1px solid #fde68a;
        }

        .badge-safe {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        body.dark-theme .badge-overdue {
            background: rgba(220, 38, 38, 0.18);
            color: #f87171;
            border-color: rgba(220, 38, 38, 0.35);
        }

        body.dark-theme .badge-today {
            background: rgba(234, 88, 12, 0.18);
            color: #fb923c;
            border-color: rgba(234, 88, 12, 0.35);
        }

        body.dark-theme .badge-urgent {
            background: rgba(217, 119, 6, 0.18);
            color: #fbbf24;
            border-color: rgba(217, 119, 6, 0.35);
        }

        body.dark-theme .badge-safe {
            background: rgba(22, 163, 74, 0.18);
            color: #4ade80;
            border-color: rgba(22, 163, 74, 0.35);
        }

        /* Card Renter Section */
        .renter-header-block {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }

        .renter-name {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--text-heading);
            line-height: 1.25;
            text-transform: uppercase;
            letter-spacing: -0.015em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .renter-meta-row {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.82rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .renter-meta-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-weight: 500;
        }

        /* ── Card Middle: Alamat Box ── */
        .card-address-box {
            background: var(--bg-subtle);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 10px 14px;
            flex: 1;
            min-height: 64px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 4px;
            min-width: 0;
        }

        .address-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            min-width: 0;
        }

        .address-label {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .city-tag {
            font-size: 0.68rem;
            font-weight: 700;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--primary);
            padding: 2px 8px;
            border-radius: 4px;
            white-space: nowrap;
            flex-shrink: 0;
            letter-spacing: 0.3px;
        }

        .address-text {
            font-size: 0.86rem;
            color: var(--text-main);
            font-weight: 500;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            word-break: break-word;
        }

        /* ── Card Bottom: Operational Meta Strip ── */
        .card-bottom-strip {
            display: grid;
            grid-template-columns: 1fr auto;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            background: var(--bg-subtle);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            font-size: 0.82rem;
            min-width: 0;
        }

        .due-box {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }

        .due-label {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .due-val {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--text-heading);
            font-family: 'JetBrains Mono', monospace;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pay-box {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 2px;
            flex-shrink: 0;
        }

        .pay-label {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
            color: var(--text-muted);
        }

        .payment-pill {
            font-size: 0.72rem;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .payment-pill.paid {
            background: var(--success-bg);
            color: var(--success);
            border: 1px solid var(--success-border);
        }

        .payment-pill.unpaid {
            background: var(--danger-bg);
            color: var(--danger);
            border: 1px solid var(--danger-border);
        }

        .payment-pill.half {
            background: var(--warning-bg);
            color: var(--warning);
            border: 1px solid var(--warning-border);
        }

        /* ── Footer Navigation ── */
        footer {
            height: 50px;
            padding: 0 24px;
            background: var(--bg-card);
            border-top: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .footer-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-ctrl {
            background: var(--bg-subtle);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
        }

        .btn-ctrl:hover {
            background: var(--border-color);
        }

        .dots-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: 8px;
        }

        .dot-nav {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--border-color);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .dot-nav.active {
            width: 24px;
            border-radius: 5px;
            background: var(--primary);
        }

        .footer-center {
            font-size: 0.84rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        .footer-center strong {
            color: var(--text-heading);
        }

        .footer-right {
            font-size: 0.78rem;
            color: var(--text-muted);
        }

        /* Empty state */
        .empty-box {
            grid-column: 1 / -1;
            grid-row: 1 / -1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            text-align: center;
        }

        .empty-box i {
            font-size: 48px;
            margin-bottom: 12px;
            color: var(--border-color);
        }

        /* ── Responsive Tablet Breakpoints ── */
        @media (max-width: 1280px) {
            header {
                height: 70px;
                padding: 0 16px;
            }
            .exp-stat-card {
                padding: 6px 10px;
                min-width: 110px;
                gap: 8px;
            }
            .stat-icon-wrap {
                width: 32px;
                height: 32px;
                font-size: 14px;
            }
            .exp-stat-value {
                font-size: 20px;
            }
            main {
                padding: 12px 16px;
            }
            .slide-page {
                gap: 12px;
            }
            .rental-card {
                padding: 14px 16px;
                gap: 10px;
            }
            .renter-name {
                font-size: 1.15rem;
            }
            .card-bottom-strip {
                padding: 8px 10px;
            }
            .card-address-box {
                padding: 8px 12px;
                min-height: 56px;
            }
            .address-text {
                font-size: 0.8rem;
            }
        }

        @media (max-width: 992px) {
            header {
                height: auto;
                padding: 10px 14px;
                flex-wrap: wrap;
                gap: 8px;
            }
            .header-stats {
                gap: 6px;
                overflow-x: auto;
                width: 100%;
            }
            .exp-stat-card {
                padding: 4px 8px;
                min-width: 90px;
                gap: 6px;
            }
            .stat-icon-wrap {
                width: 28px;
                height: 28px;
                font-size: 12px;
            }
            .exp-stat-value {
                font-size: 16px;
            }
            .clock-time {
                font-size: 1.25rem;
            }
            .slide-page {
                gap: 10px;
            }
            .rental-card {
                padding: 10px 12px;
                gap: 8px;
            }
            .renter-name {
                font-size: 1rem;
            }
            .badge-status {
                padding: 4px 8px;
            }
            .badge-status .val {
                font-size: 0.85rem;
            }
            .card-address-box {
                padding: 6px 10px;
                min-height: 50px;
            }
            .address-text {
                font-size: 0.76rem;
            }
        }
    </style>
</head>
<body>

    <!-- Top 10-Second Progress Line -->
    <div class="timer-progress-wrap">
        <div id="timerBar" class="timer-progress-bar"></div>
    </div>

    <!-- Header (Bersih: Hanya Stat Cards & Clock/Controls) -->
    <header>
        <!-- 5 Standar Stat Cards (High-Craft Executive Metric Chips) -->
        <div class="header-stats">
            <div class="exp-stat-card">
                <div class="stat-icon-wrap stat-icon-total"><i class="feather icon-layers"></i></div>
                <div class="stat-content-wrap">
                    <div class="exp-stat-label">Total Sewa</div>
                    <div class="stat-value-row">
                        <span class="exp-stat-value" style="color: var(--primary);" id="statTotal"><?= esc($stats['total'] ?? 0) ?></span>
                        <span class="stat-unit">unit</span>
                    </div>
                </div>
            </div>
            <div class="exp-stat-card">
                <div class="stat-icon-wrap stat-icon-overdue"><i class="feather icon-alert-circle"></i></div>
                <div class="stat-content-wrap">
                    <div class="exp-stat-label">Telat</div>
                    <div class="stat-value-row">
                        <span class="exp-stat-value" style="color: var(--danger);" id="statOverdue"><?= esc($stats['overdue'] ?? 0) ?></span>
                        <span class="stat-unit">unit</span>
                    </div>
                </div>
            </div>
            <div class="exp-stat-card">
                <div class="stat-icon-wrap stat-icon-today"><i class="feather icon-clock"></i></div>
                <div class="stat-content-wrap">
                    <div class="exp-stat-label">Hari Ini</div>
                    <div class="stat-value-row">
                        <span class="exp-stat-value" style="color: var(--warning-orange);" id="statToday"><?= esc($stats['today'] ?? 0) ?></span>
                        <span class="stat-unit">unit</span>
                    </div>
                </div>
            </div>
            <div class="exp-stat-card">
                <div class="stat-icon-wrap stat-icon-urgent"><i class="feather icon-alert-triangle"></i></div>
                <div class="stat-content-wrap">
                    <div class="exp-stat-label">H-1 s/d H-3</div>
                    <div class="stat-value-row">
                        <span class="exp-stat-value" style="color: var(--warning);" id="statUrgent"><?= esc($stats['urgent'] ?? 0) ?></span>
                        <span class="stat-unit">unit</span>
                    </div>
                </div>
            </div>
            <div class="exp-stat-card">
                <div class="stat-icon-wrap stat-icon-safe"><i class="feather icon-check-circle"></i></div>
                <div class="stat-content-wrap">
                    <div class="exp-stat-label">Aman (>7h)</div>
                    <div class="stat-value-row">
                        <span class="exp-stat-value" style="color: var(--success);" id="statSafe"><?= esc($stats['safe'] ?? 0) ?></span>
                        <span class="stat-unit">unit</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Header Right: Clock & Actions -->
        <div class="header-right">
            <div class="clock-box">
                <div class="clock-time" id="clockTime">--:--:--</div>
                <div class="clock-date" id="clockDate">Memuat tanggal...</div>
            </div>
            <button class="btn-header" id="btnThemeToggle" title="Ganti Tema Tampilan">
                <i class="feather icon-moon" id="themeIcon"></i>
            </button>
            <button class="btn-header" id="btnFullscreen" title="Layar Penuh (F11)">
                <i class="feather icon-maximize"></i>
            </button>
        </div>
    </header>

    <!-- Main Viewport: Exactly 6 Cards per Slide with Slide Animation -->
    <main>
        <div class="slide-viewport" id="slideViewport">
            <?php if (empty($slides)): ?>
                <div class="slide-page active" data-index="0">
                    <div class="empty-box">
                        <i class="feather icon-inbox"></i>
                        <h3 style="color: var(--text-heading); margin-bottom: 4px;">Tidak Ada Data Sewa Aktif</h3>
                        <p>Semua penyewaan saat ini sudah selesai atau belum ada tagihan berjalan.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($slides as $pageIdx => $items): ?>
                    <div class="slide-page <?= $pageIdx === 0 ? 'active' : '' ?>" data-index="<?= $pageIdx ?>" style="<?= $pageIdx === 0 ? 'transform: translateX(0); opacity: 1; visibility: visible;' : 'transform: translateX(100%); opacity: 0; visibility: hidden;' ?>">
                        <?php foreach ($items as $row): ?>
                            <?php 
                                $sisa = (int)$row['sisa_hari'];
                                $badgeClass = 'badge-safe';
                                $badgeVal = $sisa . ' HARI';
                                $badgeLbl = 'SISA SEWA';

                                if ($sisa < 0) {
                                    $badgeClass = 'badge-overdue';
                                    $badgeVal = abs($sisa) . ' HARI';
                                    $badgeLbl = 'TELAT';
                                } elseif ($sisa === 0) {
                                    $badgeClass = 'badge-today';
                                    $badgeVal = 'HARI INI';
                                    $badgeLbl = 'JATUH TEMPO';
                                } elseif ($sisa <= 3) {
                                    $badgeClass = 'badge-urgent';
                                    $badgeVal = 'H-' . $sisa;
                                    $badgeLbl = 'SEGERA HABIS';
                                } elseif ($sisa <= 7) {
                                    $badgeClass = 'badge-urgent';
                                    $badgeVal = $sisa . ' HARI';
                                    $badgeLbl = 'MENDEKATI';
                                }

                                $payStatus = strtolower($row['status_pembayaran'] ?? 'belum');
                                $payClass = 'unpaid';
                                $payText = 'Belum Lunas';
                                if ($payStatus === 'sudah' || $payStatus === 'paid') {
                                    $payClass = 'paid';
                                    $payText = 'Lunas';
                                } elseif ($payStatus === 'sebagian' || $payStatus === 'half-paid') {
                                    $payClass = 'half';
                                    $payText = 'Sebagian';
                                }

                                $namaKapital = strtoupper($row['nama_penyewa'] ?: 'PENYEWA UNIT');
                            ?>
                            <div class="rental-card">
                                <div class="card-top">
                                    <div class="card-tags">
                                        <span class="invoice-pill"><i class="feather icon-file-text"></i><?= esc($row['invoice_number']) ?></span>
                                        <span class="jenis-pill"><?= esc(ucfirst($row['jenis_sewa'] ?? 'Pribadi')) ?></span>
                                    </div>
                                    <div class="badge-status <?= $badgeClass ?>">
                                        <span class="val"><?= $badgeVal ?></span>
                                        <span class="lbl"><?= $badgeLbl ?></span>
                                    </div>
                                </div>

                                <div class="renter-header-block">
                                    <div class="renter-name" title="<?= esc($namaKapital) ?>">
                                        <?= esc($namaKapital) ?>
                                    </div>
                                    <div class="renter-meta-row">
                                        <?php if (!empty($row['whatsapp'])): ?>
                                            <span class="renter-meta-item">
                                                <i class="feather icon-phone text-success"></i><?= esc($row['whatsapp']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($row['total_laptop']) && (int)$row['total_laptop'] > 0): ?>
                                            <span class="renter-meta-item">
                                                <i class="feather icon-cpu text-primary"></i><?= esc($row['total_laptop']) ?> Unit
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Box Alamat Domisili -->
                                <div class="card-address-box">
                                    <div class="address-header-row">
                                        <div class="address-label">
                                            <i class="feather icon-map-pin text-primary"></i>
                                            <span>Alamat Domisili</span>
                                        </div>
                                        <?php if (!empty($row['kota']) && $row['kota'] !== '-'): ?>
                                            <span class="city-tag"><?= esc(strtoupper($row['kota'])) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="address-text" title="<?= esc($row['alamat']) ?>">
                                        <?= esc($row['alamat'] !== '-' ? $row['alamat'] : 'Alamat domisili belum diisi') ?>
                                    </div>
                                </div>

                                <!-- Operational Meta Strip -->
                                <div class="card-bottom-strip">
                                    <div class="due-box">
                                        <span class="due-label"><i class="feather icon-calendar"></i> Jatuh Tempo</span>
                                        <span class="due-val"><?= date('d M Y', strtotime($row['invoice_due_date'])) ?></span>
                                    </div>
                                    <div class="pay-box">
                                        <span class="pay-label">Status Bayar</span>
                                        <span class="payment-pill <?= $payClass ?>"><?= $payText ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer Controls -->
    <footer>
        <div class="footer-left">
            <button class="btn-ctrl" id="btnPrev">
                <i class="feather icon-chevron-left"></i> Prev
            </button>
            <button class="btn-ctrl" id="btnPause">
                <i class="feather icon-pause" id="pauseIcon"></i>
                <span id="pauseText">Pause</span>
            </button>
            <button class="btn-ctrl" id="btnNext">
                Next <i class="feather icon-chevron-right"></i>
            </button>

            <div class="dots-wrap" id="dotsContainer">
                <?php for ($i = 0; $i < count($slides); $i++): ?>
                    <div class="dot-nav <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>"></div>
                <?php endfor; ?>
            </div>
        </div>

        <div class="footer-right" id="lblLastSync">
            Sinkronisasi: <?= date('H:i:s') ?> WIB
        </div>
    </footer>

    <!-- Logic Script: Live Data Update Tiap Slide & Smooth "Kegeser" Transition -->
    <script>
        (function() {
            let currentIndex = 0;
            let slidesData = <?= json_encode($slides) ?>;
            let totalSlides = slidesData.length;
            let isPaused = false;
            let isTransitioning = false;
            const slideDuration = 10000; // 10 Detik
            const tickRate = 50; // Update progress bar tiap 50ms
            let elapsed = 0;

            const timerBar = document.getElementById('timerBar');
            const lblCurrentPage = document.getElementById('lblCurrentPage');
            const lblTotalPage = document.getElementById('lblTotalPage');
            const dotsContainer = document.getElementById('dotsContainer');
            const slideViewport = document.getElementById('slideViewport');
            const btnPause = document.getElementById('btnPause');
            const pauseIcon = document.getElementById('pauseIcon');
            const pauseText = document.getElementById('pauseText');
            const btnPrev = document.getElementById('btnPrev');
            const btnNext = document.getElementById('btnNext');
            const btnFullscreen = document.getElementById('btnFullscreen');
            const btnThemeToggle = document.getElementById('btnThemeToggle');
            const themeIcon = document.getElementById('themeIcon');
            const clockTime = document.getElementById('clockTime');
            const clockDate = document.getElementById('clockDate');
            const lblLastSync = document.getElementById('lblLastSync');

            // 1. Theme Toggle (Stored in localStorage)
            const savedTheme = localStorage.getItem('tv_rental_theme');
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-theme');
                themeIcon.className = 'feather icon-sun';
            }

            btnThemeToggle.addEventListener('click', function() {
                document.body.classList.toggle('dark-theme');
                const isDark = document.body.classList.contains('dark-theme');
                localStorage.setItem('tv_rental_theme', isDark ? 'dark' : 'light');
                themeIcon.className = isDark ? 'feather icon-sun' : 'feather icon-moon';
            });

            // 2. Clock WIB
            function updateClock() {
                const now = new Date();
                const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

                const hh = String(now.getHours()).padStart(2, '0');
                const mm = String(now.getMinutes()).padStart(2, '0');
                const ss = String(now.getSeconds()).padStart(2, '0');

                clockTime.textContent = `${hh}:${mm}:${ss}`;
                clockDate.textContent = `${days[now.getDay()]}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
            }
            setInterval(updateClock, 1000);
            updateClock();

            // 3. Helper: Escape HTML & Date Formatter
            function escapeHtml(text) {
                if (!text) return '';
                return String(text)
                    .replace(/&/g, "&amp;")
                    .replace(/</g, "&lt;")
                    .replace(/>/g, "&gt;")
                    .replace(/"/g, "&quot;")
                    .replace(/'/g, "&#039;");
            }

            function formatDateIndo(dateStr) {
                if (!dateStr) return '-';
                const parts = dateStr.split('-');
                if (parts.length === 3) {
                    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                    const mIdx = parseInt(parts[1], 10) - 1;
                    return `${parseInt(parts[2], 10)} ${months[mIdx] || parts[1]} ${parts[0]}`;
                }
                return dateStr;
            }

            function capitalizeFirst(str) {
                if (!str) return '';
                return str.charAt(0).toUpperCase() + str.slice(1);
            }

            // 4. HTML Generator for a single Rental Card
            function createCardHtml(row) {
                const sisa = parseInt(row.sisa_hari, 10);
                let badgeClass = 'badge-safe';
                let badgeVal = sisa + ' HARI';
                let badgeLbl = 'SISA SEWA';

                if (sisa < 0) {
                    badgeClass = 'badge-overdue';
                    badgeVal = Math.abs(sisa) + ' HARI';
                    badgeLbl = 'TELAT';
                } else if (sisa === 0) {
                    badgeClass = 'badge-today';
                    badgeVal = 'HARI INI';
                    badgeLbl = 'JATUH TEMPO';
                } else if (sisa <= 3) {
                    badgeClass = 'badge-urgent';
                    badgeVal = 'H-' + sisa;
                    badgeLbl = 'SEGERA HABIS';
                } else if (sisa <= 7) {
                    badgeClass = 'badge-urgent';
                    badgeVal = sisa + ' HARI';
                    badgeLbl = 'MENDEKATI';
                }

                const payStatus = (row.status_pembayaran || 'belum').toLowerCase();
                let payClass = 'unpaid';
                let payText = 'Belum Lunas';
                if (payStatus === 'sudah' || payStatus === 'paid') {
                    payClass = 'paid';
                    payText = 'Lunas';
                } else if (payStatus === 'sebagian' || payStatus === 'half-paid') {
                    payClass = 'half';
                    payText = 'Sebagian';
                }

                const namaKapital = (row.nama_penyewa || 'PENYEWA UNIT').toUpperCase();
                const kota = row.kota && row.kota !== '-' ? row.kota.toUpperCase() : '';
                const alamat = row.alamat && row.alamat !== '-' ? row.alamat : 'Alamat domisili belum diisi';
                const wa = row.whatsapp ? `<span class="renter-meta-item"><i class="feather icon-phone text-success"></i>${escapeHtml(row.whatsapp)}</span>` : '';
                const unitCount = row.total_laptop && parseInt(row.total_laptop, 10) > 0 ? `<span class="renter-meta-item"><i class="feather icon-cpu text-primary"></i>${escapeHtml(row.total_laptop)} Unit</span>` : '';
                const jenis = capitalizeFirst(row.jenis_sewa || 'Pribadi');
                const dueDateStr = formatDateIndo(row.invoice_due_date);

                return `
                <div class="rental-card">
                    <div class="card-top">
                        <div class="card-tags">
                            <span class="invoice-pill"><i class="feather icon-file-text"></i>${escapeHtml(row.invoice_number)}</span>
                            <span class="jenis-pill">${escapeHtml(jenis)}</span>
                        </div>
                        <div class="badge-status ${badgeClass}">
                            <span class="val">${badgeVal}</span>
                            <span class="lbl">${badgeLbl}</span>
                        </div>
                    </div>

                    <div class="renter-header-block">
                        <div class="renter-name" title="${escapeHtml(namaKapital)}">
                            ${escapeHtml(namaKapital)}
                        </div>
                        <div class="renter-meta-row">
                            ${wa}
                            ${unitCount}
                        </div>
                    </div>

                    <div class="card-address-box">
                        <div class="address-header-row">
                            <div class="address-label">
                                <i class="feather icon-map-pin text-primary"></i>
                                <span>Alamat Domisili</span>
                            </div>
                            ${kota ? `<span class="city-tag">${escapeHtml(kota)}</span>` : ''}
                        </div>
                        <div class="address-text" title="${escapeHtml(alamat)}">
                            ${escapeHtml(alamat)}
                        </div>
                    </div>

                    <div class="card-bottom-strip">
                        <div class="due-box">
                            <span class="due-label"><i class="feather icon-calendar"></i> Jatuh Tempo</span>
                            <span class="due-val">${dueDateStr}</span>
                        </div>
                        <div class="pay-box">
                            <span class="pay-label">Status Bayar</span>
                            <span class="payment-pill ${payClass}">${payText}</span>
                        </div>
                    </div>
                </div>
                `;
            }

            // 5. Ensure Container & Dots
            function ensureSlideContainers(count) {
                totalSlides = count;
                if (lblTotalPage) lblTotalPage.textContent = Math.max(1, totalSlides);

                // Re-render dots
                let dotsHtml = '';
                for (let i = 0; i < totalSlides; i++) {
                    dotsHtml += `<div class="dot-nav ${i === currentIndex ? 'active' : ''}" data-index="${i}"></div>`;
                }
                dotsContainer.innerHTML = dotsHtml;

                // Bind click events to new dots
                dotsContainer.querySelectorAll('.dot-nav').forEach(d => {
                    d.addEventListener('click', function() {
                        const idx = parseInt(this.getAttribute('data-index'), 10);
                        if (idx !== currentIndex) {
                            goToSlide(idx, idx > currentIndex ? 'next' : 'prev');
                        }
                    });
                });
            }

            function updateDots(activeIdx) {
                const dots = dotsContainer.querySelectorAll('.dot-nav');
                dots.forEach((d, i) => {
                    d.classList.toggle('active', i === activeIdx);
                });
            }

            // 6. Real-time Background Sync (Dipanggil setiap kali halaman kegeser)
            async function fetchFreshData(targetSlideIdx) {
                try {
                    const resp = await fetch('<?= site_url('rental-list/data') ?>?_=' + Date.now());
                    const data = await resp.json();
                    if (data && data.status === 'success') {
                        // Perbarui angka stat cards di header
                        document.getElementById('statTotal').textContent = data.stats.total;
                        document.getElementById('statOverdue').textContent = data.stats.overdue;
                        document.getElementById('statToday').textContent = data.stats.today;
                        document.getElementById('statUrgent').textContent = data.stats.urgent;
                        document.getElementById('statSafe').textContent = data.stats.safe;

                        slidesData = data.slides || [];
                        if (slidesData.length !== totalSlides) {
                            ensureSlideContainers(slidesData.length);
                        }

                        // Update isi kartu untuk slide tujuan agar data yang muncul selalu yang teranyar
                        if (slidesData[targetSlideIdx]) {
                            let targetEl = document.querySelector(`.slide-page[data-index="${targetSlideIdx}"]`);
                            if (!targetEl) {
                                targetEl = document.createElement('div');
                                targetEl.className = 'slide-page';
                                targetEl.setAttribute('data-index', targetSlideIdx);
                                slideViewport.appendChild(targetEl);
                            }
                            let cardsHtml = '';
                            slidesData[targetSlideIdx].forEach(row => {
                                cardsHtml += createCardHtml(row);
                            });
                            targetEl.innerHTML = cardsHtml;
                        }

                        const d = new Date();
                        const hh = String(d.getHours()).padStart(2, '0');
                        const mm = String(d.getMinutes()).padStart(2, '0');
                        const ss = String(d.getSeconds()).padStart(2, '0');
                        lblLastSync.textContent = `Sinkronisasi: ${hh}:${mm}:${ss} WIB`;
                    }
                } catch(err) {
                    console.error('Data sync error:', err);
                }
            }

            // 7. Smooth "Kegeser" Slide Transition
            function goToSlide(targetIdx, direction = 'next') {
                if (isTransitioning || totalSlides <= 0) return;

                if (targetIdx >= totalSlides) targetIdx = 0;
                if (targetIdx < 0) targetIdx = totalSlides - 1;
                if (targetIdx === currentIndex && totalSlides > 1) return;

                isTransitioning = true;
                const fromIdx = currentIndex;

                // Sync data terbaru ke slide tujuan secara realtime sebelum bergeser
                fetchFreshData(targetIdx);

                let oldPage = document.querySelector(`.slide-page[data-index="${fromIdx}"]`);
                let newPage = document.querySelector(`.slide-page[data-index="${targetIdx}"]`);

                if (!newPage) {
                    newPage = document.createElement('div');
                    newPage.className = 'slide-page';
                    newPage.setAttribute('data-index', targetIdx);
                    if (slidesData[targetIdx]) {
                        let cardsHtml = '';
                        slidesData[targetIdx].forEach(row => {
                            cardsHtml += createCardHtml(row);
                        });
                        newPage.innerHTML = cardsHtml;
                    }
                    slideViewport.appendChild(newPage);
                }

                // Posisi awal slide baru sebelum animasi bergeser
                newPage.style.transition = 'none';
                newPage.style.transform = direction === 'next' ? 'translateX(100%)' : 'translateX(-100%)';
                newPage.style.opacity = '1';
                newPage.style.visibility = 'visible';
                newPage.style.zIndex = '2';

                // Force browser reflow
                void newPage.offsetWidth;

                // Animasi bergeser horizontal (Slide Across)
                const animCurve = 'transform 0.6s cubic-bezier(0.25, 1, 0.5, 1), opacity 0.35s ease';
                newPage.style.transition = animCurve;
                if (oldPage) {
                    oldPage.style.transition = animCurve;
                    oldPage.style.zIndex = '1';
                    oldPage.style.transform = direction === 'next' ? 'translateX(-100%)' : 'translateX(100%)';
                    oldPage.style.opacity = '0';
                }

                newPage.style.transform = 'translateX(0)';

                setTimeout(() => {
                    document.querySelectorAll('.slide-page').forEach(p => {
                        const pIdx = parseInt(p.getAttribute('data-index'), 10);
                        if (pIdx === targetIdx) {
                            p.classList.add('active');
                            p.style.transform = 'translateX(0)';
                            p.style.opacity = '1';
                            p.style.visibility = 'visible';
                            p.style.zIndex = '2';
                        } else {
                            p.classList.remove('active');
                            p.style.transform = 'translateX(100%)';
                            p.style.opacity = '0';
                            p.style.visibility = 'hidden';
                            p.style.zIndex = '1';
                        }
                        p.style.transition = '';
                    });

                    currentIndex = targetIdx;
                    if (lblCurrentPage) lblCurrentPage.textContent = currentIndex + 1;
                    updateDots(currentIndex);
                    elapsed = 0;
                    timerBar.style.width = '0%';
                    isTransitioning = false;
                }, 620);
            }

            // 8. Timer 10s Loop (Tiap berganti, data otomatis keupdate dan layar kegeser)
            setInterval(function() {
                if (!isPaused && totalSlides > 1) {
                    elapsed += tickRate;
                    const pct = Math.min(100, (elapsed / slideDuration) * 100);
                    timerBar.style.width = pct + '%';

                    if (elapsed >= slideDuration) {
                        goToSlide(currentIndex + 1, 'next');
                    }
                }
            }, tickRate);

            // Controls
            btnPause.addEventListener('click', function() {
                isPaused = !isPaused;
                if (isPaused) {
                    pauseText.textContent = 'Play';
                    pauseIcon.className = 'feather icon-play';
                } else {
                    pauseText.textContent = 'Pause';
                    pauseIcon.className = 'feather icon-pause';
                }
            });

            btnPrev.addEventListener('click', () => goToSlide(currentIndex - 1, 'prev'));
            btnNext.addEventListener('click', () => goToSlide(currentIndex + 1, 'next'));

            dotsContainer.querySelectorAll('.dot-nav').forEach(d => {
                d.addEventListener('click', function() {
                    const idx = parseInt(this.getAttribute('data-index'), 10);
                    if (idx !== currentIndex) {
                        goToSlide(idx, idx > currentIndex ? 'next' : 'prev');
                    }
                });
            });

            // Keyboard navigation (TV Remote / Arrow Keys)
            document.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowRight' || e.key === ' ' || e.key === 'PageDown') {
                    goToSlide(currentIndex + 1, 'next');
                } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
                    goToSlide(currentIndex - 1, 'prev');
                } else if (e.key === 'f' || e.key === 'F11') {
                    toggleFullscreen();
                }
            });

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

            // Auto reload halaman tiap 30 menit sebagai pengaman memori TV jangka panjang
            setTimeout(function() {
                window.location.reload();
            }, 1800000);

        })();
    </script>
</body>
</html>
