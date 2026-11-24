<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Monitoring Penyewa Unit - Istana Komputer') ?></title>
    <link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/fonts/feather.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/fonts/fontawesome.css') ?>">
    <style>
        /* ── HRIS ERP Design System (Benchmark: Views/erp/bugs) ── */
        :root {
            --bg-body: #f4f6f9;
            --bg-card: #ffffff;
            --bg-subtle: #f8fafc;
            --border-color: #e2e8f0;
            --border-card: #e2e8f0;
            --text-main: #1a202c;
            --text-heading: #2e3a59;
            --text-muted: #8492a6;
            --primary: #1890ff;
            --primary-bg: #e6f7ff;
            --danger: #ff4d4f;
            --danger-bg: #fff1f0;
            --danger-border: #ffccc7;
            --warning: #ffa940;
            --warning-bg: #fff7e6;
            --warning-border: #ffe7ba;
            --warning-orange: #f97316;
            --warning-orange-bg: #fff2e8;
            --warning-orange-border: #ffd591;
            --success: #22c55e;
            --success-bg: #f6ffed;
            --success-border: #b7eb8f;
        }

        /* Dark mode support (Clean flat slate, strictly NO gradients/glows) */
        body.dark-theme {
            --bg-body: #0b1120;
            --bg-card: #131d33;
            --bg-subtle: #0f172a;
            --border-color: #1e293b;
            --border-card: #1e293b;
            --text-main: #f1f5f9;
            --text-heading: #f8fafc;
            --text-muted: #94a3b8;
            --primary-bg: #1e293b;
            --danger-bg: #451a1a;
            --danger-border: #7f1d1d;
            --warning-bg: #422006;
            --warning-border: #78350f;
            --warning-orange-bg: #431407;
            --warning-orange-border: #7c2d12;
            --success-bg: #052e16;
            --success-border: #14532d;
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
            transition: width 0.1s linear;
        }

        /* ── Header Area ── */
        header {
            height: 84px;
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

        .header-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-logo-wrap {
            display: flex;
            align-items: center;
            height: 48px;
        }

        .brand-logo-img {
            height: 46px;
            max-width: 180px;
            object-fit: contain;
            display: block;
        }

        body.dark-theme .brand-logo-img {
            background: #ffffff;
            padding: 4px 8px;
            border-radius: 8px;
        }

        .brand-divider {
            width: 1px;
            height: 38px;
            background: var(--border-color);
        }

        .brand-title h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text-heading);
            line-height: 1.2;
        }

        .brand-title p {
            font-size: 0.78rem;
            color: var(--text-muted);
            font-weight: 500;
            margin-top: 2px;
        }

        /* Stat Cards: Exact Benchmark from Views/erp/bugs */
        .header-stats {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .exp-stat-card {
            background: var(--bg-subtle);
            border-radius: 10px;
            padding: 8px 16px;
            border: 1px solid var(--border-color);
            min-width: 96px;
            text-align: center;
        }

        .exp-stat-label {
            font-size: 10px;
            color: var(--text-muted);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .exp-stat-value {
            font-size: 20px;
            font-weight: 700;
            line-height: 1.2;
            margin-top: 2px;
            font-family: 'JetBrains Mono', monospace;
        }

        /* Clock & Action Controls */
        .header-right {
            display: flex;
            align-items: center;
            gap: 14px;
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

        /* ── Main Display Viewport ── */
        main {
            flex: 1;
            min-height: 0;
            position: relative;
            padding: 18px 24px;
            overflow: hidden;
        }

        .slide-page {
            position: absolute;
            top: 18px;
            bottom: 18px;
            left: 24px;
            right: 24px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            grid-template-rows: repeat(2, 1fr);
            gap: 18px;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        .slide-page.active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            z-index: 2;
        }

        /* ── 6 Rental Cards Grid (Clean ERP Craft) ── */
        .rental-card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 12px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
            padding: 16px 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            height: 100%;
            min-height: 0;
        }

        /* Card Top: Invoice & Urgency Status */
        .card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 8px;
        }

        .renter-meta-box {
            flex: 1;
            min-width: 0;
        }

        .invoice-pill {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.72rem;
            color: var(--primary);
            background: var(--primary-bg);
            padding: 2px 8px;
            border-radius: 6px;
            display: inline-block;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .renter-name {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-heading);
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .renter-subtitle {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 3px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Solid Flat Badges (Anti-AI: NO gradient, NO pulsing, clean solid borders) */
        .badge-status {
            padding: 8px 14px;
            border-radius: 8px;
            text-align: center;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 105px;
        }

        .badge-status .val {
            font-size: 1.25rem;
            font-weight: 800;
            line-height: 1;
            font-family: 'JetBrains Mono', monospace;
        }

        .badge-status .lbl {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 2px;
        }

        /* Solid Color Scheme for Status */
        .badge-overdue {
            background: var(--danger-bg);
            color: var(--danger);
            border: 1px solid var(--danger-border);
        }

        .badge-today {
            background: var(--warning-orange-bg);
            color: var(--warning-orange);
            border: 1px solid var(--warning-orange-border);
        }

        .badge-urgent {
            background: var(--warning-bg);
            color: var(--warning);
            border: 1px solid var(--warning-border);
        }

        .badge-safe {
            background: var(--success-bg);
            color: var(--success);
            border: 1px solid var(--success-border);
        }

        /* Card Middle: Unit Box */
        .card-unit-box {
            background: var(--bg-subtle);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 14px;
            margin: 8px 0;
        }

        .unit-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .laptop-title {
            font-size: 0.96rem;
            font-weight: 700;
            color: var(--text-heading);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .barcode-tag {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.72rem;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 600;
            flex-shrink: 0;
        }

        .laptop-spec {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Card Bottom: Due Date & Payment */
        .card-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 8px;
            border-top: 1px solid var(--border-color);
            font-size: 0.82rem;
        }

        .due-date-info {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--text-muted);
        }

        .due-date-info strong {
            color: var(--text-heading);
            font-weight: 700;
        }

        .payment-pill {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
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
            height: 52px;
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
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 0.82rem;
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
    </style>
</head>
<body>

    <!-- Top 10-Second Progress Line -->
    <div class="timer-progress-wrap">
        <div id="timerBar" class="timer-progress-bar"></div>
    </div>

    <!-- Header -->
    <header>
        <div class="header-brand">
            <div class="brand-logo-wrap">
                <img src="<?= esc($logo_url ?? base_url('uploads/logo/ChatGPT_Image_Sep_25__2026__08_35_02_AM-removebg-preview.png')) ?>" alt="Istana Komputer" class="brand-logo-img">
            </div>
            <div class="brand-divider"></div>
            <div class="brand-title">
                <h1>Monitoring Sewa Unit</h1>
                <p>Status Masa Sewa & Jadwal Jatuh Tempo • PT Istana Komputer</p>
            </div>
        </div>

        <!-- 5 Standar Stat Cards (Views/erp/bugs Pattern) -->
        <div class="header-stats">
            <div class="exp-stat-card">
                <div class="exp-stat-label">Total Sewa</div>
                <div class="exp-stat-value" style="color: var(--primary);" id="statTotal"><?= esc($stats['total'] ?? 0) ?></div>
            </div>
            <div class="exp-stat-card">
                <div class="exp-stat-label">Telat</div>
                <div class="exp-stat-value" style="color: var(--danger);" id="statOverdue"><?= esc($stats['overdue'] ?? 0) ?></div>
            </div>
            <div class="exp-stat-card">
                <div class="exp-stat-label">Hari Ini</div>
                <div class="exp-stat-value" style="color: var(--warning-orange);" id="statToday"><?= esc($stats['today'] ?? 0) ?></div>
            </div>
            <div class="exp-stat-card">
                <div class="exp-stat-label">H-1 s/d H-3</div>
                <div class="exp-stat-value" style="color: var(--warning);" id="statUrgent"><?= esc($stats['urgent'] ?? 0) ?></div>
            </div>
            <div class="exp-stat-card">
                <div class="exp-stat-label">Aman (>7h)</div>
                <div class="exp-stat-value" style="color: var(--success);" id="statSafe"><?= esc($stats['safe'] ?? 0) ?></div>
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

    <!-- Main Viewport: Exactly 6 Cards per Slide -->
    <main>
        <?php if (empty($slides)): ?>
            <div class="slide-page active">
                <div class="empty-box">
                    <i class="feather icon-inbox"></i>
                    <h3 style="color: var(--text-heading); margin-bottom: 4px;">Tidak Ada Data Sewa Aktif</h3>
                    <p>Semua penyewaan saat ini sudah selesai atau belum ada tagihan berjalan.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($slides as $pageIdx => $items): ?>
                <div class="slide-page <?= $pageIdx === 0 ? 'active' : '' ?>" data-index="<?= $pageIdx ?>">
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

                            $unitCode = ($row['barcode'] !== '-' && !empty($row['barcode'])) ? $row['barcode'] : $row['kode_unit'];
                        ?>
                        <div class="rental-card">
                            <div>
                                <div class="card-top">
                                    <div class="renter-meta-box">
                                        <span class="invoice-pill"><?= esc($row['invoice_number']) ?></span>
                                        <div class="renter-name" title="<?= esc($row['nama_penyewa']) ?>">
                                            <?= esc($row['nama_penyewa'] ?: 'Penyewa Unit') ?>
                                        </div>
                                        <div class="renter-subtitle">
                                            <span><i class="feather icon-user mr-1"></i><?= esc(ucfirst($row['jenis_sewa'] ?? 'Pribadi')) ?></span>
                                            <?php if (!empty($row['whatsapp'])): ?>
                                                <span>•</span>
                                                <span><i class="feather icon-phone mr-1"></i><?= esc($row['whatsapp']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="badge-status <?= $badgeClass ?>">
                                        <span class="val"><?= $badgeVal ?></span>
                                        <span class="lbl"><?= $badgeLbl ?></span>
                                    </div>
                                </div>

                                <div class="card-unit-box">
                                    <div class="unit-header-row">
                                        <div class="laptop-title" title="<?= esc($row['nama_laptop']) ?>">
                                            <i class="feather icon-monitor text-primary"></i>
                                            <?= esc($row['nama_laptop'] ?: 'Unit Laptop') ?>
                                        </div>
                                        <span class="barcode-tag"><?= esc($unitCode) ?></span>
                                    </div>
                                    <?php if (!empty($row['spek_laptop'])): ?>
                                        <div class="laptop-spec"><?= esc($row['spek_laptop']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="card-bottom">
                                <div class="due-date-info">
                                    <i class="feather icon-calendar text-primary"></i>
                                    <span>Jatuh Tempo:</span>
                                    <strong><?= date('d M Y', strtotime($row['invoice_due_date'])) ?></strong>
                                </div>
                                <div>
                                    <span class="payment-pill <?= $payClass ?>"><?= $payText ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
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

        <div class="footer-center">
            Halaman <strong id="lblCurrentPage">1</strong> dari <strong id="lblTotalPage"><?= max(1, count($slides)) ?></strong> 
            • Berganti otomatis tiap 10 detik
        </div>

        <div class="footer-right" id="lblLastSync">
            Sinkronisasi: <?= date('H:i:s') ?> WIB
        </div>
    </footer>

    <!-- Logic Script -->
    <script>
        (function() {
            let currentIndex = 0;
            let totalSlides = <?= count($slides) ?>;
            let isPaused = false;
            const slideDuration = 10000; // 10 Detik sesuai instruksi user
            const tickRate = 50; // Update progress bar tiap 50ms
            let elapsed = 0;

            const timerBar = document.getElementById('timerBar');
            const lblCurrentPage = document.getElementById('lblCurrentPage');
            const dots = document.querySelectorAll('.dot-nav');
            const pages = document.querySelectorAll('.slide-page');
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

            // 3. Slide Switcher
            function setSlide(idx) {
                if (totalSlides <= 0) return;
                if (idx >= totalSlides) idx = 0;
                if (idx < 0) idx = totalSlides - 1;

                currentIndex = idx;

                pages.forEach((p, i) => {
                    p.classList.toggle('active', i === currentIndex);
                });

                dots.forEach((d, i) => {
                    d.classList.toggle('active', i === currentIndex);
                });

                lblCurrentPage.textContent = currentIndex + 1;
                elapsed = 0;
                timerBar.style.width = '0%';
            }

            // 4. Timer 10s
            setInterval(function() {
                if (!isPaused && totalSlides > 1) {
                    elapsed += tickRate;
                    const pct = Math.min(100, (elapsed / slideDuration) * 100);
                    timerBar.style.width = pct + '%';

                    if (elapsed >= slideDuration) {
                        setSlide(currentIndex + 1);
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

            btnPrev.addEventListener('click', () => setSlide(currentIndex - 1));
            btnNext.addEventListener('click', () => setSlide(currentIndex + 1));

            dots.forEach(d => {
                d.addEventListener('click', function() {
                    const idx = parseInt(this.getAttribute('data-index'), 10);
                    setSlide(idx);
                });
            });

            // Keyboard navigation
            document.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowRight' || e.key === ' ' || e.key === 'PageDown') {
                    setSlide(currentIndex + 1);
                } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
                    setSlide(currentIndex - 1);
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

            // 5. Background Poller (tiap 90 detik perbarui angka stats)
            setInterval(function() {
                fetch('<?= site_url('rental-list/data') ?>')
                    .then(r => r.json())
                    .then(res => {
                        if (res && res.status === 'success') {
                            document.getElementById('statTotal').textContent = res.stats.total;
                            document.getElementById('statOverdue').textContent = res.stats.overdue;
                            document.getElementById('statToday').textContent = res.stats.today;
                            document.getElementById('statUrgent').textContent = res.stats.urgent;
                            document.getElementById('statSafe').textContent = res.stats.safe;

                            const d = new Date();
                            const hh = String(d.getHours()).padStart(2, '0');
                            const mm = String(d.getMinutes()).padStart(2, '0');
                            const ss = String(d.getSeconds()).padStart(2, '0');
                            lblLastSync.textContent = `Sinkronisasi: ${hh}:${mm}:${ss} WIB`;
                        }
                    })
                    .catch(() => {});
            }, 90000);

            // Auto reload halaman tiap 15 menit agar memory browser TV tetap bersih
            setTimeout(function() {
                window.location.reload();
            }, 900000);

        })();
    </script>
</body>
</html>
