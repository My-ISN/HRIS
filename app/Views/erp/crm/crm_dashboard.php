<?php
/**
 * View Dashboard Utama CRM Sales (WhatsApp Bot Data Intelligence)
 * Task ID: #5812
 *
 * @var string $date_start
 * @var string $date_end
 * @var array $staff_members
 * @var array $initial_kpis
 * @var array $initial_funnel
 * @var array $initial_trend
 * @var array $initial_lost_reasons
 * @var array $initial_potential
 * @var array $initial_recent_chats
 */

$date_start           = $date_start ?? date('Y-m-01');
$date_end             = $date_end ?? date('Y-m-d');
$staff_members        = $staff_members ?? [];
$initial_kpis         = $initial_kpis ?? [];
$initial_funnel       = $initial_funnel ?? ['stages' => [], 'categories' => [], 'values' => [], 'overall_conversion' => 0];
$initial_trend        = $initial_trend ?? ['categories' => [], 'series' => [], 'series_chats' => [], 'series_penawaran' => [], 'series_deal' => []];
$initial_lost_reasons = $initial_lost_reasons ?? ['labels' => [], 'values' => [], 'series' => [], 'colors' => [], 'items' => [], 'total_lost' => 0];
$initial_potential    = $initial_potential ?? ['labels' => [], 'values' => [], 'won_percentage' => 0];
$initial_recent_chats = $initial_recent_chats ?? [];

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
?>

<style>
/* Design Benchmark: Views/erp/bugs & ui-ux-design guidelines */
.crm-dash-container {
    width: 100%;
}

/* Stat Cards */
.exp-stat-card {
    background: #ffffff;
    border-radius: 12px;
    padding: 18px 20px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    border: 1px solid #edf2f7;
    height: 100%;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.exp-stat-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
.exp-stat-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}
.exp-stat-label {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #64748b;
}
.exp-stat-icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    color: #475569;
}
.exp-stat-value {
    font-size: 24px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.2;
    margin-top: 4px;
}
.exp-stat-sub {
    font-size: 12px;
    color: #64748b;
    margin-top: 4px;
    display: flex;
    align-items: center;
    gap: 4px;
}
.exp-stat-sub .badge-accent {
    font-size: 10.5px;
    padding: 2px 6px;
    border-radius: 4px;
    font-weight: 600;
}

/* Filter Bar */
.crm-filter-bar {
    background: #ffffff;
    border-radius: 12px;
    padding: 16px 20px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    border: 1px solid #edf2f7;
    margin-bottom: 24px;
}
.crm-filter-bar label {
    font-size: 11.5px;
    font-weight: 600;
    color: #475569;
    margin-bottom: 4px;
}
.crm-filter-bar .form-control,
.crm-filter-bar .custom-select {
    font-size: 13px;
    height: 38px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
}
.crm-filter-bar .form-control:focus,
.crm-filter-bar .custom-select:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
}

/* Chart Container Cards */
.crm-chart-card {
    background: #ffffff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    border: 1px solid #edf2f7;
    margin-bottom: 24px;
    height: 100%;
}
.crm-chart-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 12px;
    margin-bottom: 16px;
}
.crm-chart-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}
.crm-chart-subtitle {
    font-size: 12px;
    color: #64748b;
    margin-top: 2px;
}

/* Interval Switcher */
.interval-btn-group .btn {
    padding: 4px 10px;
    font-size: 12px;
    border-radius: 6px;
}

/* Recent Leads Table */
.crm-table-card {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    border: 1px solid #edf2f7;
    overflow: hidden;
    margin-bottom: 24px;
}
.crm-table-card .table thead th {
    background: #f8fafc;
    color: #475569;
    font-size: 11.5px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-top: none;
    border-bottom: 1px solid #e2e8f0;
    padding: 12px 16px;
}
.crm-table-card .table tbody td {
    font-size: 13px;
    color: #1e293b;
    padding: 12px 16px;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
}
.crm-table-card .table tbody tr:hover {
    background: #f8fafc;
}

/* Funnel Steps Indicator */
.funnel-stage-badge {
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 12px;
    display: inline-block;
}
.stage-chat { background: #e0f2fe; color: #0369a1; }
.stage-price { background: #fef3c7; color: #b45309; }
.stage-offer { background: #ede9fe; color: #6d28d9; }
.stage-negotiation { background: #fef9c3; color: #854d0e; }
.stage-deal { background: #dcfce7; color: #15803d; }
.stage-lost { background: #fee2e2; color: #b91c1c; }

/* Loading Overlay */
.dash-loading {
    position: relative;
    pointer-events: none;
    opacity: 0.6;
}

/* Clean Unified CRM Navigation Bar */
.crm-top-nav-card {
    background: #ffffff;
    border-radius: 12px;
    padding: 6px 10px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    border: 1px solid #edf2f7;
    margin-top: 8px;
    margin-bottom: 20px;
    display: flex;
    gap: 6px;
    align-items: center;
    overflow-x: auto;
    white-space: nowrap;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
}
.crm-top-nav-card::-webkit-scrollbar {
    height: 4px;
}
.crm-top-nav-card::-webkit-scrollbar-thumb {
    background: #e2e8f0;
    border-radius: 4px;
}
.crm-nav-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 8px;
    text-decoration: none;
    color: #475569;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.15s ease;
    border: 1px solid transparent;
    flex-shrink: 0;
}
.crm-nav-pill:hover {
    color: #2563eb;
    background: #f8fafc;
    border-color: #e2e8f0;
    text-decoration: none;
}
.crm-nav-pill.active {
    background: #eff6ff;
    color: #2563eb;
    border-color: #bfdbfe;
    font-weight: 600;
}
.crm-nav-pill .pill-icon {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    color: #64748b;
    flex-shrink: 0;
}
.crm-nav-pill.active .pill-icon {
    background: #2563eb;
    color: #ffffff;
}
.crm-nav-pill:hover:not(.active) .pill-icon {
    background: #e2e8f0;
    color: #1e293b;
}
</style>

<!-- Top CRM Navigation Bar -->
<div class="crm-top-nav-card">
    <a href="<?= site_url('erp/crm-dashboard'); ?>" class="crm-nav-pill active">
        <span class="pill-icon"><i data-feather="bar-chart-2" style="width:15px; height:15px;"></i></span>
        <span>Dashboard CRM</span>
    </a>
    <a href="<?= site_url('erp/crm-leads'); ?>" class="crm-nav-pill">
        <span class="pill-icon"><i data-feather="users" style="width:15px; height:15px;"></i></span>
        <span>CRM Prospek</span>
    </a>
    <a href="<?= site_url('erp/crm-leads/find-targets'); ?>" class="crm-nav-pill">
        <span class="pill-icon"><i data-feather="map-pin" style="width:15px; height:15px;"></i></span>
        <span>Cari Target Baru</span>
    </a>
    <a href="<?= site_url('erp/crm-customers'); ?>" class="crm-nav-pill">
        <span class="pill-icon"><i data-feather="user-check" style="width:15px; height:15px;"></i></span>
        <span>CRM Customer</span>
    </a>
    <a href="<?= site_url('erp/crm-leads/categories'); ?>" class="crm-nav-pill">
        <span class="pill-icon"><i data-feather="tag" style="width:15px; height:15px;"></i></span>
        <span>Kategori Dinamis</span>
    </a>
    <a href="<?= site_url('erp/crm-leads/sales-deals'); ?>" class="crm-nav-pill">
        <span class="pill-icon"><i data-feather="award" style="width:15px; height:15px;"></i></span>
        <span>Rekap Deal Sales</span>
    </a>
    <a href="<?= site_url('erp/crm-leads/chat-templates'); ?>" class="crm-nav-pill">
        <span class="pill-icon"><i data-feather="message-circle" style="width:15px; height:15px;"></i></span>
        <span>Template Chat WA</span>
    </a>
</div>

<div class="crm-dash-container" id="crmDashboardApp">
    
    <!-- Filter Bar -->
    <div class="crm-filter-bar">
        <form id="crmFilterForm" class="row align-items-end g-2">
            <div class="col-md-2 col-sm-6">
                <label for="filter_preset"><i data-feather="calendar" style="width:13px; height:13px;"></i> Preset Periode</label>
                <select id="filter_preset" class="custom-select">
                    <option value="this_month" selected>Bulan Ini (<?= date('M Y'); ?>)</option>
                    <option value="today">Hari Ini</option>
                    <option value="last_7_days">7 Hari Terakhir</option>
                    <option value="last_30_days">30 Hari Terakhir</option>
                    <option value="last_month">Bulan Lalu</option>
                    <option value="this_year">Tahun Ini</option>
                    <option value="custom">Rentang Khusus...</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label for="filter_date_start">Dari Tanggal</label>
                <input type="date" id="filter_date_start" class="form-control" value="<?= esc($date_start); ?>">
            </div>
            <div class="col-md-2 col-sm-6">
                <label for="filter_date_end">Sampai Tanggal</label>
                <input type="date" id="filter_date_end" class="form-control" value="<?= esc($date_end); ?>">
            </div>
            <div class="col-md-2 col-sm-6">
                <label for="filter_staff"><i data-feather="user" style="width:13px; height:13px;"></i> Sales / Staff</label>
                <select id="filter_staff" class="custom-select">
                    <option value="0">Semua Staff</option>
                    <?php if (!empty($staff_members)): ?>
                        <?php foreach ($staff_members as $sm): ?>
                            <option value="<?= $sm['user_id']; ?>"><?= esc($sm['first_name'] . ' ' . $sm['last_name']); ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label for="filter_source"><i data-feather="share-2" style="width:13px; height:13px;"></i> Sumber Lead</label>
                <select id="filter_source" class="custom-select">
                    <option value="">Semua Sumber</option>
                    <option value="whatsapp_bot">WhatsApp Bot Otomatis</option>
                    <option value="organic_web">Website / Form Rental</option>
                    <option value="manual">Manual Input Sales</option>
                    <option value="google_places">Google Places Search</option>
                    <option value="referral">Mitra Referral</option>
                </select>
            </div>
            <div class="col-md-1 col-sm-6">
                <label for="filter_status"><i data-feather="check-square" style="width:13px; height:13px;"></i> Status</label>
                <select id="filter_status" class="custom-select">
                    <option value="">Semua</option>
                    <option value="chat_masuk">Chat Masuk</option>
                    <option value="minta_harga">Minta Harga</option>
                    <option value="penawaran">Penawaran</option>
                    <option value="negosiasi">Negosiasi</option>
                    <option value="deal">Deal (Won)</option>
                    <option value="lost">Lost</option>
                </select>
            </div>
            <div class="col-md-1 col-sm-12 d-flex gap-1">
                <button type="button" id="btnApplyFilter" class="btn btn-primary btn-block" style="height:38px;" title="Terapkan Filter">
                    <i data-feather="filter" style="width:14px; height:14px;"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- 8 KPI Cards (Grid 4x2) -->
    <div class="row mb-4">
        <!-- 1. Total Chat Masuk -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="exp-stat-card">
                <div class="exp-stat-header">
                    <span class="exp-stat-label">Total Chat Masuk</span>
                    <div class="exp-stat-icon" style="background: #eff6ff; color: #2563eb;">
                        <i data-feather="message-circle" style="width:18px; height:18px;"></i>
                    </div>
                </div>
                <div class="exp-stat-value" id="kpi_total_chats">
                    <?= number_format($initial_kpis['total_chats'] ?? 0); ?>
                </div>
                <div class="exp-stat-sub">
                    <span class="badge badge-light-primary badge-accent" id="kpi_unique_contacts">
                        <?= number_format($initial_kpis['unique_contacts'] ?? 0); ?> kontak unik
                    </span>
                    <span class="text-muted ml-1">dari Bot WA</span>
                </div>
            </div>
        </div>

        <!-- 2. Lead Baru -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="exp-stat-card">
                <div class="exp-stat-header">
                    <span class="exp-stat-label">Lead Baru</span>
                    <div class="exp-stat-icon" style="background: #f0fdf4; color: #16a34a;">
                        <i data-feather="user-plus" style="width:18px; height:18px;"></i>
                    </div>
                </div>
                <div class="exp-stat-value" id="kpi_new_leads">
                    <?= number_format($initial_kpis['new_leads'] ?? 0); ?>
                </div>
                <div class="exp-stat-sub">
                    <span class="badge badge-light-success badge-accent">Kontak Perdana</span>
                    <span class="text-muted ml-1">periode terpilih</span>
                </div>
            </div>
        </div>

        <!-- 3. Lead Minta Harga -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="exp-stat-card">
                <div class="exp-stat-header">
                    <span class="exp-stat-label">Lead Minta Harga</span>
                    <div class="exp-stat-icon" style="background: #fffbeb; color: #d97706;">
                        <i data-feather="tag" style="width:18px; height:18px;"></i>
                    </div>
                </div>
                <div class="exp-stat-value" id="kpi_lead_minta_harga">
                    <?= number_format($initial_kpis['lead_minta_harga'] ?? 0); ?>
                </div>
                <div class="exp-stat-sub">
                    <span class="badge badge-light-warning badge-accent" id="kpi_pct_minta_harga">
                        <?= $initial_kpis['unique_contacts'] > 0 ? round(($initial_kpis['lead_minta_harga'] / $initial_kpis['unique_contacts']) * 100, 1) : 0; ?>%
                    </span>
                    <span class="text-muted ml-1">tanya tarif / sewa</span>
                </div>
            </div>
        </div>

        <!-- 4. Penawaran Terkirim -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="exp-stat-card">
                <div class="exp-stat-header">
                    <span class="exp-stat-label">Penawaran Terkirim</span>
                    <div class="exp-stat-icon" style="background: #f5f3ff; color: #7c3aed;">
                        <i data-feather="send" style="width:18px; height:18px;"></i>
                    </div>
                </div>
                <div class="exp-stat-value" id="kpi_penawaran_terkirim">
                    <?= number_format($initial_kpis['penawaran_terkirim'] ?? 0); ?>
                </div>
                <div class="exp-stat-sub">
                    <span class="badge badge-light-secondary badge-accent">Price Sent</span>
                    <span class="text-muted ml-1">katalog / opsi tarif</span>
                </div>
            </div>
        </div>

        <!-- 5. Deal / Jadi Sewa -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="exp-stat-card">
                <div class="exp-stat-header">
                    <span class="exp-stat-label">Deal / Jadi Sewa</span>
                    <div class="exp-stat-icon" style="background: #ecfdf5; color: #059669;">
                        <i data-feather="check-circle" style="width:18px; height:18px;"></i>
                    </div>
                </div>
                <div class="exp-stat-value text-success" id="kpi_deal_count">
                    <?= number_format($initial_kpis['deal_count'] ?? 0); ?>
                </div>
                <div class="exp-stat-sub">
                    <span class="badge badge-light-success badge-accent" id="kpi_deal_revenue">
                        Rp <?= number_format($initial_kpis['deal_revenue'] ?? 0, 0, ',', '.'); ?>
                    </span>
                    <span class="text-muted ml-1">real deal</span>
                </div>
            </div>
        </div>

        <!-- 6. Lost / Tidak Jadi Sewa -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="exp-stat-card">
                <div class="exp-stat-header">
                    <span class="exp-stat-label">Lost / Tidak Jadi</span>
                    <div class="exp-stat-icon" style="background: #fef2f2; color: #dc2626;">
                        <i data-feather="x-circle" style="width:18px; height:18px;"></i>
                    </div>
                </div>
                <div class="exp-stat-value text-danger" id="kpi_lost_count">
                    <?= number_format($initial_kpis['lost_count'] ?? 0); ?>
                </div>
                <div class="exp-stat-sub">
                    <span class="badge badge-light-danger badge-accent" id="kpi_lost_value">
                        Rp <?= number_format($initial_kpis['lost_potential_value'] ?? 0, 0, ',', '.'); ?>
                    </span>
                    <span class="text-muted ml-1">potensi lepas</span>
                </div>
            </div>
        </div>

        <!-- 7. Conversion Rate -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="exp-stat-card">
                <div class="exp-stat-header">
                    <span class="exp-stat-label">Conversion Rate</span>
                    <div class="exp-stat-icon" style="background: #f0fdfa; color: #0d9488;">
                        <i data-feather="trending-up" style="width:18px; height:18px;"></i>
                    </div>
                </div>
                <div class="exp-stat-value text-primary" id="kpi_conversion_rate">
                    <?= number_format($initial_kpis['conversion_rate'] ?? 0, 2); ?>%
                </div>
                <div class="exp-stat-sub">
                    <span class="badge badge-light-info badge-accent" id="kpi_deal_contacts_ratio">
                        <?= number_format($initial_kpis['deal_contacts'] ?? 0); ?> / <?= number_format($initial_kpis['unique_contacts'] ?? 0); ?>
                    </span>
                    <span class="text-muted ml-1">kontak deal</span>
                </div>
            </div>
        </div>

        <!-- 8. Total Nilai Potensi Sewa -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="exp-stat-card">
                <div class="exp-stat-header">
                    <span class="exp-stat-label">Total Potensi Sewa</span>
                    <div class="exp-stat-icon" style="background: #fefce8; color: #ca8a04;">
                        <i data-feather="credit-card" style="width:18px; height:18px;"></i>
                    </div>
                </div>
                <div class="exp-stat-value" id="kpi_potential_value" style="font-size: 20px;">
                    Rp <?= number_format($initial_kpis['total_potential_value'] ?? 0, 0, ',', '.'); ?>
                </div>
                <div class="exp-stat-sub">
                    <span class="text-muted">Won: <b id="sub_won_val">Rp <?= number_format($initial_kpis['deal_revenue'] ?? 0, 0, ',', '.'); ?></b></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row 1: Sales Funnel & Tren Performa Sales -->
    <div class="row">
        <!-- Grafik 1: Sales Funnel Chat Masuk -> Minta Harga -> Penawaran -> Negosiasi -> Deal -->
        <div class="col-xl-6 col-lg-12 mb-4">
            <div class="crm-chart-card">
                <div class="crm-chart-header">
                    <div>
                        <h6 class="crm-chart-title">
                            <i data-feather="filter" style="width:16px; height:16px; color:#2563eb;"></i>
                            Sales Funnel WhatsApp & Deals
                        </h6>
                        <div class="crm-chart-subtitle">
                            Alur konversi dari Chat Masuk hingga Deal & drop-off di setiap tahapan
                        </div>
                    </div>
                    <span class="badge badge-light-primary" id="funnel_conv_badge">
                        Overall Conv: <?= number_format($initial_funnel['overall_conversion'] ?? 0, 2); ?>%
                    </span>
                </div>
                <div id="chartSalesFunnel" style="min-height: 330px;"></div>
                <div class="d-flex justify-content-between text-muted small mt-2 pt-2 border-top" id="funnelSummaryText">
                    <span>Chat Masuk: <b id="fn_chat"><?= number_format($initial_funnel['stages']['chat_masuk'] ?? 0); ?></b></span>
                    <span>&rarr; Tanya Harga: <b id="fn_price"><?= number_format($initial_funnel['stages']['minta_harga'] ?? 0); ?></b></span>
                    <span>&rarr; Penawaran: <b id="fn_offer"><?= number_format($initial_funnel['stages']['penawaran'] ?? 0); ?></b></span>
                    <span>&rarr; Negosiasi: <b id="fn_nego"><?= number_format($initial_funnel['stages']['negosiasi'] ?? 0); ?></b></span>
                    <span>&rarr; Deal: <b class="text-success" id="fn_deal"><?= number_format($initial_funnel['stages']['deal'] ?? 0); ?></b></span>
                </div>
            </div>
        </div>

        <!-- Grafik 2: Performa Sales Harian / Mingguan / Bulanan -->
        <div class="col-xl-6 col-lg-12 mb-4">
            <div class="crm-chart-card">
                <div class="crm-chart-header">
                    <div>
                        <h6 class="crm-chart-title">
                            <i data-feather="activity" style="width:16px; height:16px; color:#10b981;"></i>
                            Tren Performa Sales
                        </h6>
                        <div class="crm-chart-subtitle">
                            Aktivitas Chat Masuk, Penawaran Terkirim, dan Deal Tercipta
                        </div>
                    </div>
                    <div class="btn-group btn-group-sm interval-btn-group" role="group">
                        <button type="button" class="btn btn-outline-secondary active" data-interval="daily">Harian</button>
                        <button type="button" class="btn btn-outline-secondary" data-interval="weekly">Mingguan</button>
                        <button type="button" class="btn btn-outline-secondary" data-interval="monthly">Bulanan</button>
                    </div>
                </div>
                <div id="chartSalesPerformance" style="min-height: 330px;"></div>
            </div>
        </div>
    </div>

    <!-- Charts Row 2: Alasan Lost & Komparasi Potensi Nilai Sewa -->
    <div class="row">
        <!-- Grafik 3: Breakdown Alasan Lost -->
        <div class="col-xl-6 col-lg-12 mb-4">
            <div class="crm-chart-card">
                <div class="crm-chart-header">
                    <div>
                        <h6 class="crm-chart-title">
                            <i data-feather="pie-chart" style="width:16px; height:16px; color:#ef4444;"></i>
                            Analisis Alasan Calon Pelanggan Lost
                        </h6>
                        <div class="crm-chart-subtitle">
                            Faktor penyebab prospek tidak jadi sewa teridentifikasi dari riwayat percakapan bot
                        </div>
                    </div>
                    <span class="badge badge-light-danger" id="total_lost_badge">
                        Total Lost: <?= number_format($initial_lost_reasons['total_lost'] ?? 0); ?>
                    </span>
                </div>
                <div id="chartLostReasons" style="min-height: 320px;"></div>
            </div>
        </div>

        <!-- Grafik 4: Nilai Potensi Sewa (Potensi vs Won vs Lost) -->
        <div class="col-xl-6 col-lg-12 mb-4">
            <div class="crm-chart-card">
                <div class="crm-chart-header">
                    <div>
                        <h6 class="crm-chart-title">
                            <i data-feather="dollar-sign" style="width:16px; height:16px; color:#f59e0b;"></i>
                            Perbandingan Nilai Potensi Sewa
                        </h6>
                        <div class="crm-chart-subtitle">
                            Perbandingan Total Nilai Potensi, Pendapatan Deal (Won), dan Potensi Lepas (Lost)
                        </div>
                    </div>
                    <span class="badge badge-light-success" id="potential_realized_badge">
                        Realized: <?= number_format($initial_potential['won_percentage'] ?? 0, 1); ?>%
                    </span>
                </div>
                <div id="chartPotentialValue" style="min-height: 320px;"></div>
            </div>
        </div>
    </div>

    <!-- Percakapan WhatsApp & Prospek Terkini -->
    <div class="crm-table-card">
        <div class="d-flex align-items-center justify-content-between p-3 border-bottom">
            <div>
                <h6 class="crm-chart-title">
                    <i data-feather="message-square" style="width:16px; height:16px; color:#2563eb;"></i>
                    Percakapan WhatsApp & Prospek Terkini
                </h6>
                <div class="crm-chart-subtitle">
                    Daftar calon pelanggan terkini dari bot WhatsApp beserta estimasi tahapan funnel
                </div>
            </div>
            <a href="<?= site_url('erp/crm-leads'); ?>" class="btn btn-sm btn-outline-primary">
                Buka Semua Prospek &rarr;
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tableRecentChats">
                <thead>
                    <tr>
                        <th style="width: 160px;">Kontak WhatsApp</th>
                        <th style="width: 140px;">Tahap Funnel</th>
                        <th>Cuplikan Chat Terakhir</th>
                        <th style="width: 140px;">Waktu Terakhir</th>
                        <th style="width: 120px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="recentChatsBody">
                    <?php if (!empty($initial_recent_chats)): ?>
                        <?php foreach ($initial_recent_chats as $chat): ?>
                            <tr>
                                <td>
                                    <div class="font-weight-bold"><?= esc($chat['phone_clean'] ?? $chat['clean_phone'] ?? $chat['phone'] ?? '-'); ?></div>
                                    <small class="text-muted"><?= esc($chat['lead_name'] ?? $chat['name'] ?? 'Calon Pelanggan'); ?></small>
                                </td>
                                <td>
                                    <?php
                                    $stg = strtolower($chat['stage'] ?? 'chat_masuk');
                                    $stageBadgeClass = 'stage-chat';
                                    if ($stg == 'deal') $stageBadgeClass = 'stage-deal';
                                    elseif ($stg == 'penawaran') $stageBadgeClass = 'stage-offer';
                                    elseif ($stg == 'negosiasi') $stageBadgeClass = 'stage-negotiation';
                                    elseif ($stg == 'minta_harga') $stageBadgeClass = 'stage-price';
                                    elseif ($stg == 'lost') $stageBadgeClass = 'stage-lost';
                                    ?>
                                    <span class="funnel-stage-badge <?= $stageBadgeClass; ?>">
                                        <?= esc($chat['stage_label'] ?? $chat['stage'] ?? 'Chat Masuk'); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="text-truncate" style="max-width: 450px;" title="<?= esc($chat['last_message'] ?? ''); ?>">
                                        <small class="text-secondary"><?= ($chat['last_role'] ?? '') == 'assistant' ? '<b>Bot:</b> ' : '<b>User:</b> '; ?></small>
                                        <?= esc($chat['last_message'] ?? '-'); ?>
                                    </div>
                                </td>
                                <td>
                                    <small class="text-muted"><?= esc($chat['time_formatted'] ?? $chat['last_activity'] ?? '-'); ?></small>
                                </td>
                                <td class="text-center">
                                    <a href="<?= esc($chat['wa_link'] ?? '#'); ?>" target="_blank" class="btn btn-xs btn-outline-success" title="Buka Chat WhatsApp">
                                        <i data-feather="message-circle" style="width:13px; height:13px;"></i> Chat WA
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Tidak ada percakapan WhatsApp ditemukan pada periode ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- ApexCharts CDN -->
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof feather !== 'undefined') {
        feather.replace();
    }

    // Initial Data from PHP Controller
    var initialFunnel = <?= json_encode($initial_funnel); ?>;
    var initialTrend = <?= json_encode($initial_trend); ?>;
    var initialLostReasons = <?= json_encode($initial_lost_reasons); ?>;
    var initialPotential = <?= json_encode($initial_potential); ?>;

    var currentTrendInterval = 'daily';

    // -------------------------------------------------------------
    // Chart 1: Sales Funnel (Horizontal Bar)
    // -------------------------------------------------------------
    var funnelOptions = {
        series: [{
            name: 'Jumlah Kontak',
            data: [
                initialFunnel.stages.chat_masuk || 0,
                initialFunnel.stages.minta_harga || 0,
                initialFunnel.stages.penawaran || 0,
                initialFunnel.stages.negosiasi || 0,
                initialFunnel.stages.deal || 0
            ]
        }],
        chart: {
            type: 'bar',
            height: 320,
            toolbar: { show: false }
        },
        plotOptions: {
            bar: {
                borderRadius: 6,
                horizontal: true,
                distributed: true,
                dataLabels: {
                    position: 'bottom'
                }
            }
        },
        colors: ['#0ea5e9', '#f59e0b', '#8b5cf6', '#eab308', '#10b981'],
        dataLabels: {
            enabled: true,
            textAnchor: 'start',
            style: {
                colors: ['#0f172a'],
                fontWeight: 600,
                fontSize: '12px'
            },
            formatter: function (val, opt) {
                return opt.w.globals.labels[opt.dataPointIndex] + ": " + val.toLocaleString('id-ID');
            },
            offsetX: 0,
            dropShadow: { enabled: false }
        },
        xaxis: {
            categories: ['1. Chat Masuk', '2. Minta Harga', '3. Penawaran', '4. Negosiasi', '5. Deal'],
            labels: {
                formatter: function(val) {
                    return val.toLocaleString('id-ID');
                }
            }
        },
        yaxis: {
            labels: { show: false }
        },
        grid: {
            borderColor: '#f1f5f9',
            strokeDashArray: 3
        },
        tooltip: {
            y: {
                formatter: function (val) {
                    return val.toLocaleString('id-ID') + " kontak";
                }
            }
        },
        legend: { show: false }
    };
    var chartFunnel = new ApexCharts(document.querySelector("#chartSalesFunnel"), funnelOptions);
    chartFunnel.render();

    // -------------------------------------------------------------
    // Chart 2: Performa Sales Trend (Area / Line Chart)
    // -------------------------------------------------------------
    var trendOptions = {
        series: [
            { name: 'Chat Masuk', data: initialTrend.series_chats || [] },
            { name: 'Penawaran', data: initialTrend.series_penawaran || [] },
            { name: 'Deal Sewa', data: initialTrend.series_deal || [] }
        ],
        chart: {
            type: 'area',
            height: 320,
            toolbar: { show: false }
        },
        colors: ['#3b82f6', '#8b5cf6', '#10b981'],
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.45,
                opacityTo: 0.05,
                stops: [0, 90, 100]
            }
        },
        dataLabels: { enabled: false },
        stroke: {
            curve: 'smooth',
            width: 2
        },
        xaxis: {
            categories: initialTrend.categories || [],
            labels: {
                rotate: -20,
                rotateAlways: false,
                style: { fontSize: '11px', colors: '#64748b' }
            }
        },
        yaxis: {
            labels: {
                formatter: function(val) { return Math.round(val); }
            }
        },
        grid: {
            borderColor: '#f1f5f9',
            strokeDashArray: 3
        },
        legend: {
            position: 'top',
            horizontalAlign: 'right'
        }
    };
    var chartTrend = new ApexCharts(document.querySelector("#chartSalesPerformance"), trendOptions);
    chartTrend.render();

    // -------------------------------------------------------------
    // Chart 3: Alasan Lost Breakdown (Donut Chart)
    // -------------------------------------------------------------
    var lostOptions = {
        series: initialLostReasons.series || [0],
        labels: initialLostReasons.labels || ['Lainnya'],
        chart: {
            type: 'donut',
            height: 320
        },
        colors: [
            '#ef4444', '#f97316', '#f59e0b', '#eab308',
            '#84cc16', '#06b6d4', '#6366f1', '#a855f7', '#94a3b8'
        ],
        dataLabels: {
            enabled: true,
            formatter: function (val) {
                return Math.round(val) + "%";
            }
        },
        legend: {
            position: 'bottom',
            fontSize: '11px',
            itemMargin: { horizontal: 6, vertical: 3 }
        },
        plotOptions: {
            pie: {
                donut: {
                    size: '62%',
                    labels: {
                        show: true,
                        total: {
                            show: true,
                            label: 'Total Lost',
                            formatter: function (w) {
                                return w.globals.seriesTotals.reduce(function(a, b) { return a + b; }, 0);
                            }
                        }
                    }
                }
            }
        },
        tooltip: {
            y: {
                formatter: function(val) {
                    return val + ' kasus';
                }
            }
        }
    };
    var chartLost = new ApexCharts(document.querySelector("#chartLostReasons"), lostOptions);
    chartLost.render();

    // -------------------------------------------------------------
    // Chart 4: Perbandingan Nilai Potensi Sewa (Bar Chart)
    // -------------------------------------------------------------
    var potentialOptions = {
        series: [{
            name: 'Nominal Rupiah',
            data: initialPotential.values || [0, 0, 0]
        }],
        chart: {
            type: 'bar',
            height: 320,
            toolbar: { show: false }
        },
        plotOptions: {
            bar: {
                borderRadius: 6,
                columnWidth: '45%',
                distributed: true,
                dataLabels: {
                    position: 'top'
                }
            }
        },
        colors: ['#3b82f6', '#10b981', '#ef4444'],
        dataLabels: {
            enabled: true,
            formatter: function (val) {
                if (val >= 1000000) {
                    return (val / 1000000).toFixed(1) + " Jt";
                }
                return val.toLocaleString('id-ID');
            },
            offsetY: -20,
            style: {
                fontSize: '11px',
                colors: ["#304758"]
            }
        },
        xaxis: {
            categories: initialPotential.categories || ['Total Potensi', 'Deal (Won)', 'Lost'],
            labels: {
                style: { fontSize: '12px', fontWeight: 600 }
            }
        },
        yaxis: {
            labels: {
                formatter: function (val) {
                    return "Rp " + (val / 1000000).toFixed(0) + "Jt";
                }
            }
        },
        grid: {
            borderColor: '#f1f5f9',
            strokeDashArray: 3
        },
        legend: { show: false },
        tooltip: {
            y: {
                formatter: function(val) {
                    return "Rp " + Number(val).toLocaleString('id-ID');
                }
            }
        }
    };
    var chartPotential = new ApexCharts(document.querySelector("#chartPotentialValue"), potentialOptions);
    chartPotential.render();

    // -------------------------------------------------------------
    // Filter Presets Handler
    // -------------------------------------------------------------
    var presetSelect = document.getElementById('filter_preset');
    var startDateInput = document.getElementById('filter_date_start');
    var endDateInput = document.getElementById('filter_date_end');

    presetSelect.addEventListener('change', function() {
        var preset = this.value;
        var today = new Date();
        var yyyy = today.getFullYear();
        var mm = String(today.getMonth() + 1).padStart(2, '0');
        var dd = String(today.getDate()).padStart(2, '0');

        function formatDate(d) {
            var y = d.getFullYear();
            var m = String(d.getMonth() + 1).padStart(2, '0');
            var day = String(d.getDate()).padStart(2, '0');
            return y + '-' + m + '-' + day;
        }

        if (preset === 'today') {
            startDateInput.value = yyyy + '-' + mm + '-' + dd;
            endDateInput.value = yyyy + '-' + mm + '-' + dd;
        } else if (preset === 'last_7_days') {
            var past7 = new Date();
            past7.setDate(today.getDate() - 6);
            startDateInput.value = formatDate(past7);
            endDateInput.value = formatDate(today);
        } else if (preset === 'this_month') {
            startDateInput.value = yyyy + '-' + mm + '-01';
            endDateInput.value = formatDate(today);
        } else if (preset === 'last_30_days') {
            var past30 = new Date();
            past30.setDate(today.getDate() - 29);
            startDateInput.value = formatDate(past30);
            endDateInput.value = formatDate(today);
        } else if (preset === 'last_month') {
            var firstDayLastMonth = new Date(today.getFullYear(), today.getMonth() - 1, 1);
            var lastDayLastMonth = new Date(today.getFullYear(), today.getMonth(), 0);
            startDateInput.value = formatDate(firstDayLastMonth);
            endDateInput.value = formatDate(lastDayLastMonth);
        } else if (preset === 'this_year') {
            startDateInput.value = yyyy + '-01-01';
            endDateInput.value = formatDate(today);
        }
        triggerFilterUpdate();
    });

    // -------------------------------------------------------------
    // Interval Switcher (Harian, Mingguan, Bulanan)
    // -------------------------------------------------------------
    document.querySelectorAll('.interval-btn-group .btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.interval-btn-group .btn').forEach(function(b) {
                b.classList.remove('active');
            });
            this.classList.add('active');
            currentTrendInterval = this.getAttribute('data-interval');
            triggerFilterUpdate();
        });
    });

    document.getElementById('btnApplyFilter').addEventListener('click', function() {
        triggerFilterUpdate();
    });

    // -------------------------------------------------------------
    // AJAX Update Handler
    // -------------------------------------------------------------
    function triggerFilterUpdate() {
        var app = document.getElementById('crmDashboardApp');
        app.classList.add('dash-loading');

        var payload = {
            date_start: startDateInput.value,
            date_end: endDateInput.value,
            staff_id: document.getElementById('filter_staff').value,
            source: document.getElementById('filter_source').value,
            status: document.getElementById('filter_status').value,
            trend_interval: currentTrendInterval
        };

        var postUrl = '<?= site_url("erp/crm/get-dashboard-data"); ?>';

        fetch(postUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new URLSearchParams(payload)
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            app.classList.remove('dash-loading');
            if (data.status) {
                updateKpiCards(data.kpis);
                updateFunnel(data.funnel);
                updateTrend(data.trend);
                updateLostReasons(data.lost_reasons);
                updatePotential(data.potential);
                updateRecentChats(data.recent_chats);
            }
        })
        .catch(function(err) {
            app.classList.remove('dash-loading');
            console.error('Failed to update CRM dashboard:', err);
        });
    }

    function updateKpiCards(kpis) {
        document.getElementById('kpi_total_chats').innerText = Number(kpis.total_chats || 0).toLocaleString('id-ID');
        document.getElementById('kpi_unique_contacts').innerText = Number(kpis.unique_contacts || 0).toLocaleString('id-ID') + ' kontak unik';
        document.getElementById('kpi_new_leads').innerText = Number(kpis.new_leads || 0).toLocaleString('id-ID');
        document.getElementById('kpi_lead_minta_harga').innerText = Number(kpis.lead_minta_harga || 0).toLocaleString('id-ID');
        
        var pctMinta = kpis.unique_contacts > 0 ? ((kpis.lead_minta_harga / kpis.unique_contacts) * 100).toFixed(1) : 0;
        document.getElementById('kpi_pct_minta_harga').innerText = pctMinta + '%';

        document.getElementById('kpi_penawaran_terkirim').innerText = Number(kpis.penawaran_terkirim || 0).toLocaleString('id-ID');
        document.getElementById('kpi_deal_count').innerText = Number(kpis.deal_count || 0).toLocaleString('id-ID');
        document.getElementById('kpi_deal_revenue').innerText = 'Rp ' + Number(kpis.deal_revenue || 0).toLocaleString('id-ID');
        document.getElementById('kpi_lost_count').innerText = Number(kpis.lost_count || 0).toLocaleString('id-ID');
        document.getElementById('kpi_lost_value').innerText = 'Rp ' + Number(kpis.lost_potential_value || 0).toLocaleString('id-ID');
        document.getElementById('kpi_conversion_rate').innerText = Number(kpis.conversion_rate || 0).toFixed(2) + '%';
        document.getElementById('kpi_deal_contacts_ratio').innerText = Number(kpis.deal_contacts || 0) + ' / ' + Number(kpis.unique_contacts || 0);
        document.getElementById('kpi_potential_value').innerText = 'Rp ' + Number(kpis.total_potential_value || 0).toLocaleString('id-ID');
        document.getElementById('sub_won_val').innerText = 'Rp ' + Number(kpis.deal_revenue || 0).toLocaleString('id-ID');
    }

    function updateFunnel(funnel) {
        document.getElementById('funnel_conv_badge').innerText = 'Overall Conv: ' + Number(funnel.overall_conversion || 0).toFixed(2) + '%';
        chartFunnel.updateSeries([{
            name: 'Jumlah Kontak',
            data: [
                funnel.stages.chat_masuk || 0,
                funnel.stages.minta_harga || 0,
                funnel.stages.penawaran || 0,
                funnel.stages.negosiasi || 0,
                funnel.stages.deal || 0
            ]
        }]);
        document.getElementById('fn_chat').innerText = Number(funnel.stages.chat_masuk || 0).toLocaleString('id-ID');
        document.getElementById('fn_price').innerText = Number(funnel.stages.minta_harga || 0).toLocaleString('id-ID');
        document.getElementById('fn_offer').innerText = Number(funnel.stages.penawaran || 0).toLocaleString('id-ID');
        document.getElementById('fn_nego').innerText = Number(funnel.stages.negosiasi || 0).toLocaleString('id-ID');
        document.getElementById('fn_deal').innerText = Number(funnel.stages.deal || 0).toLocaleString('id-ID');
    }

    function updateTrend(trend) {
        chartTrend.updateOptions({
            xaxis: { categories: trend.categories || [] }
        });
        chartTrend.updateSeries([
            { name: 'Chat Masuk', data: trend.series_chats || [] },
            { name: 'Penawaran', data: trend.series_penawaran || [] },
            { name: 'Deal Sewa', data: trend.series_deal || [] }
        ]);
    }

    function updateLostReasons(lost) {
        document.getElementById('total_lost_badge').innerText = 'Total Lost: ' + Number(lost.total_lost || 0).toLocaleString('id-ID');
        chartLost.updateOptions({
            labels: lost.labels || ['Lainnya']
        });
        chartLost.updateSeries(lost.series || [0]);
    }

    function updatePotential(pot) {
        document.getElementById('potential_realized_badge').innerText = 'Realized: ' + Number(pot.won_percentage || 0).toFixed(1) + '%';
        chartPotential.updateSeries([{
            name: 'Nominal Rupiah',
            data: pot.values || [0, 0, 0]
        }]);
    }

    function updateRecentChats(chats) {
        var tbody = document.getElementById('recentChatsBody');
        if (!chats || chats.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Tidak ada percakapan WhatsApp ditemukan pada filter ini.</td></tr>';
            return;
        }

        var html = '';
        chats.forEach(function(chat) {
            var badgeClass = 'stage-chat';
            if (chat.stage === 'deal') badgeClass = 'stage-deal';
            else if (chat.stage === 'penawaran') badgeClass = 'stage-offer';
            else if (chat.stage === 'negosiasi') badgeClass = 'stage-negotiation';
            else if (chat.stage === 'minta_harga') badgeClass = 'stage-price';
            else if (chat.stage === 'lost') badgeClass = 'stage-lost';

            var senderLabel = (chat.last_role === 'assistant') ? '<b>Bot:</b> ' : '<b>User:</b> ';

            html += '<tr>' +
                '<td>' +
                    '<div class="font-weight-bold">' + escapeHtml(chat.phone_clean || chat.phone) + '</div>' +
                    '<small class="text-muted">' + escapeHtml(chat.lead_name || 'Calon Pelanggan') + '</small>' +
                '</td>' +
                '<td><span class="funnel-stage-badge ' + badgeClass + '">' + escapeHtml(chat.stage_label) + '</span></td>' +
                '<td><div class="text-truncate" style="max-width:450px;" title="' + escapeHtml(chat.last_message) + '">' +
                    '<small class="text-secondary">' + senderLabel + '</small>' + escapeHtml(chat.last_message) +
                '</div></td>' +
                '<td><small class="text-muted">' + escapeHtml(chat.time_formatted) + '</small></td>' +
                '<td class="text-center">' +
                    '<a href="' + escapeHtml(chat.wa_link) + '" target="_blank" class="btn btn-xs btn-outline-success">' +
                        '<i data-feather="message-circle" style="width:13px; height:13px;"></i> Chat WA' +
                    '</a>' +
                '</td>' +
            '</tr>';
        });
        tbody.innerHTML = html;
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }
});
</script>