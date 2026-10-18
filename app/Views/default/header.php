<?php

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\ComplaintsModel;

$SystemModel = new SystemModel();
$UserRolesModel = new RolesModel();
$UsersModel = new UsersModel();
$LanguageModel = new LanguageModel();
$ComplaintsModel = new ComplaintsModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$router = service('router');
$locale = service('request')->getLocale();

if ($usession) {
    $user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
} else if (!isset($user)) {
    $user = [
        'user_id' => 0,
        'first_name' => 'Tamu',
        'last_name' => '',
        'username' => 'guest',
        'profile_photo' => 'default.png',
        'user_type' => 'customer'
    ];
}

// --- [FIX] SMART PFP PATH FOR TOP RIGHT HEADER ---
$header_name = trim($user['first_name'] . ' ' . $user['last_name']);
$header_pfp_variable = trim($user['profile_photo'] ?? '');

// Dynamic fallback avatar
$fallback_avatar = 'https://ui-avatars.com/api/?name=' . urlencode($header_name) . '&background=random&color=fff&rounded=true';

if (empty($header_pfp_variable) || $header_pfp_variable === 'default.png' || $header_pfp_variable === 'default/perbaiki_profilmu2.jpg') {
    $header_photo = $fallback_avatar;
    $header_photo_original = $fallback_avatar;
} else if (stripos($header_pfp_variable, 'http') === 0) {
    $header_photo = $header_pfp_variable;
    $header_photo_original = $header_pfp_variable;
} else {
    // Determine folder type based on user role
    $is_customer = ($user['user_type'] === 'customer');
    $folder_thumb = $is_customer ? 'clients/thumb/' : 'users/thumb/';
    $folder_orig  = $is_customer ? 'clients/' : 'users/';

    if (file_exists(FCPATH . 'uploads/' . $folder_thumb . $header_pfp_variable)) {
        $header_photo = base_url('uploads/' . $folder_thumb . $header_pfp_variable);
    } else {
        $header_photo = base_url('uploads/' . $folder_orig . $header_pfp_variable);
    }
    
    if (file_exists(FCPATH . 'uploads/' . $folder_orig . $header_pfp_variable)) {
        $header_photo_original = base_url('uploads/' . $folder_orig . $header_pfp_variable);
    } else {
        $header_photo_original = base_url('uploads/' . $folder_thumb . $header_pfp_variable);
    }
}
// -------------------------------------------

$language = $LanguageModel->where('is_active', 1)->orderBy('language_id', 'ASC')->findAll();

// Get user ID from session
$userId = $usession["sup_user_id"] ?? 0;

// --- 🎂 NEW: CHECK IF LOGGED IN USER HAS A BIRTHDAY ---
$isMyBirthday = false;
$db = \Config\Database::connect();
date_default_timezone_set('Asia/Jakarta');
$today_md = date('m-d');

if ($db->tableExists('ci_erp_users_details')) {
    $sql = "SELECT date_of_birth FROM ci_erp_users_details WHERE user_id = " . $db->escape($userId) . " AND date_of_birth LIKE '%-{$today_md}'";
    $myBdayCheck = $db->query($sql)->getRowArray();
    if ($myBdayCheck) {
        $isMyBirthday = true;
    }
}
// ------------------------------------------------------

// [MODIFIED] Get Approved Creative Ideas Count
$approvedIdeasCount = 0;
if ($userId) {
    $ComplaintsModel = new ComplaintsModel();
    // 'complaint_from' is the standard column for the user who made the idea in this system
    $approvedIdeasCount = $ComplaintsModel
        ->where('complaint_from', $userId)
        ->where('status', 1) // 1 = Accepted/Approved
        ->countAllResults();
}

// Default value for Coins
$userCoins = 0;
if ($userId) {
    $coinsRecord = $UsersModel->where('user_id', $userId)->first();
    $userCoins = isset($coinsRecord['coins']) ? (int)$coinsRecord['coins'] : 0;
}

// Ambil data sistem
if ($user['user_type'] == 'super_user') {
    $xin_system = $SystemModel->where('setting_id', 1)->first();
} else {
    $xin_system = erp_company_settings();
}
$ci_erp_settings = $SystemModel->where('setting_id', 1)->first();
$xin_com_system = erp_company_settings();

// Ambil resource roles
helper('erp');
$staff_resources = staff_role_resource();
$report_resources = [
    'report1',
    'report2',
    'report3',
    'report4',
    'report5',
    'report6',
    'report7',
    'report8',
    'report9',
    'report10'
];
$has_report_access = count(array_intersect($staff_resources, $report_resources)) > 0;

?>

<script>
    const currentLanguage = "<?= $session->get('lang') ?? ($xin_system['default_language'] ?? 'english'); ?>";
    console.log("Current Language:", currentLanguage);
</script>

<?php
$session_lang = $session->get('lang');

if (!empty($session_lang)) {
    $lang_code = $LanguageModel->where('language_code', $session_lang)->first();
    $flg_icn = '<img src="' . base_url() . '/uploads/languages_flag/' . ($lang_code['language_flag'] ?? 'gb.gif') . '">';
    $lg_code = $session_lang;
} elseif (!empty($xin_system['default_language'])) {
    $lg_code = $xin_system['default_language'];
    $lang_code = $LanguageModel->where('language_code', $xin_system['default_language'])->first();
    $flg_icn = '<img src="' . base_url() . '/uploads/languages_flag/' . ($lang_code['language_flag'] ?? 'gb.gif') . '">';
} else {
    $flg_icn = '<img src="' . base_url() . '/uploads/languages_flag/gb.gif">';
}

// Background color option (konsisten bg-dark untuk semua role)
$bg_option = 'bg-dark';

// Setup modules
$setup_modules = unserialize($xin_com_system['setup_modules']);
?>

<header class="pc-header <?= $bg_option; ?>">
    <div class="header-wrapper">
        <?php if ($user['user_type'] == 'super_user' || $user['user_type'] == 'company' || $user['user_type'] == 'customer' || $user['user_type'] == 'staff') { ?>
            <div class="m-header d-flex align-items-center" style="max-width:160px; overflow:hidden;">
                <a href="<?= site_url('erp/desk'); ?>" class="b-brand" style="display:inline-flex; max-width:138px; flex-shrink:0;">
                    <img src="<?= base_url(); ?>/uploads/logo/<?= $ci_erp_settings['logo']; ?>" alt="" class="logo logo-lg" height="40" width="138" style="width:138px; height:40px; max-width:138px; max-height:40px; object-fit:contain; flex-shrink:0;">
                </a>
            </div>
        <?php } ?>
        <div class="mr-auto pc-mob-drp">
            <ul class="list-unstyled">
                <?php if ($user['user_type'] != 'customer') { ?>
                    <!-- Menu Rutin Harian Staf (Header Kiri) -->
                    <li class="dropdown pc-h-item" id="navRutinHarianLi">
                        <a class="pc-head-link dropdown-toggle arrow-none mr-0 d-inline-flex align-items-center" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false" id="btnDropdownRutinHarian" title="Monitoring Rutin & Pesanan Harian Staf">
                            <i data-feather="check-square" class="header-tasks-icon"></i>
                            <span class="header-tasks-title">Rutin Harian (Tasks)</span>
                            <span id="headerRutinBadge" class="badge ml-1" style="font-size:10.5px; padding:2px 6px; border-radius:6px; background:rgba(59, 130, 246, 0.25); color:#93c5fd; border:1px solid rgba(59, 130, 246, 0.4); font-weight:700; display:none;">0%</span>
                        </a>
                        <div class="dropdown-menu pc-h-dropdown" id="menuDropdownRutinHarian" style="width:540px; max-width:94vw; min-width:320px; padding:0; border-radius:10px; box-shadow:0 12px 35px rgba(0,0,0,0.18); border:1px solid #e2e8f0; overflow:hidden;">
                            <!-- Header Dark Solid -->
                            <div style="background:#1c232f; color:#fff; padding:13px 18px; border-bottom:1px solid rgba(255,255,255,0.08);">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center" style="gap:10px;">
                                        <div style="width:34px; height:34px; border-radius:6px; background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.12); display:flex; align-items:center; justify-content:center; color:#ffffff;">
                                            <i data-feather="check-square" style="width:17px; height:17px;"></i>
                                        </div>
                                        <div>
                                            <div class="font-weight-bold" style="font-size:13.5px; line-height:1.2; letter-spacing:0.1px;">Rutin & Pesanan Harian</div>
                                            <small id="headerRutinSubtitle" style="color:rgba(255,255,255,0.65); font-size:11px;">Memuat data...</small>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center" style="gap:6px;">
                                        <button type="button" class="btn btn-sm btn-icon text-white" id="btnHeaderRutinRefresh" onclick="refreshHeaderRutin(event)" title="Refresh data realtime" style="background:rgba(255,255,255,0.08); border-radius:6px; padding:5px 8px; border:1px solid rgba(255,255,255,0.1);">
                                            <i data-feather="refresh-cw" id="headerRutinRefreshIcon" style="width:13px; height:13px;"></i>
                                        </button>
                                        <a href="<?= site_url('erp/rutin-harian'); ?>" class="btn btn-sm btn-icon text-white" title="Buka Halaman Monitoring Lengkap" style="background:rgba(255,255,255,0.08); border-radius:6px; padding:5px 8px; border:1px solid rgba(255,255,255,0.1);">
                                            <i data-feather="external-link" style="width:13px; height:13px;"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Tab Switcher Segmented Control: Staf Rutin vs Agen AI -->
                            <div style="background:#141a24; padding:6px 12px; border-bottom:1px solid rgba(255,255,255,0.08); display:flex; gap:6px;">
                                <button type="button" class="btn btn-sm flex-fill header-main-nav-tab active" id="btnHdrTabStaff" onclick="switchHeaderMainMode('staff', event)" style="border-radius:6px; font-size:12px; font-weight:600; padding:6px 10px; background:#ffffff; color:#1c232f; border:none; display:flex; align-items:center; justify-content:center; gap:6px; transition:all .15s; box-shadow:0 1px 3px rgba(0,0,0,0.15);">
                                    <i data-feather="user" style="width:13px; height:13px;"></i>
                                    <span>Staf Rutin</span>
                                </button>
                                <button type="button" class="btn btn-sm flex-fill header-main-nav-tab" id="btnHdrTabAI" onclick="switchHeaderMainMode('ai', event)" style="border-radius:6px; font-size:12px; font-weight:600; padding:6px 10px; background:transparent; color:#94a3b8; border:none; display:flex; align-items:center; justify-content:center; gap:6px; transition:all .15s;">
                                    <i data-feather="cpu" style="width:13px; height:13px;"></i>
                                    <span>Agen AI Terjadwal</span>
                                    <span class="badge badge-pill ml-1" style="font-size:9.5px; padding:2px 6px; background:rgba(255,255,255,0.14); color:#cbd5e1;">12 Job</span>
                                </button>
                            </div>

                            <!-- VIEW MODE 1: STAF RUTIN -->
                            <div id="headerRutinStaffView">
                                <!-- Mini KPI Strip -->
                                <div class="d-flex justify-content-around text-center py-2" id="headerRutinKpiStrip" style="background:#f8fafc; border-bottom:1px solid #e2e8f0; font-size:11.5px;">
                                    <div>
                                        <span class="text-muted d-block" style="font-size:10px; font-weight:600; letter-spacing:0.3px;">TOTAL STAF</span>
                                        <strong id="kpiHdrTotalStaff" style="font-size:13px; color:#1e293b;">-</strong>
                                    </div>
                                    <div style="border-left:1px solid #e2e8f0; padding-left:12px;">
                                        <span class="text-muted d-block" style="font-size:10px; font-weight:600; letter-spacing:0.3px;">SELESAI 100%</span>
                                        <strong id="kpiHdrDoneStaff" class="text-success" style="font-size:13px;">-</strong>
                                    </div>
                                    <div style="border-left:1px solid #e2e8f0; padding-left:12px;">
                                        <span class="text-muted d-block" style="font-size:10px; font-weight:600; letter-spacing:0.3px;">PROSES</span>
                                        <strong id="kpiHdrProgressStaff" class="text-warning" style="font-size:13px;">-</strong>
                                    </div>
                                    <div style="border-left:1px solid #e2e8f0; padding-left:12px;">
                                        <span class="text-muted d-block" style="font-size:10px; font-weight:600; letter-spacing:0.3px;">TOTAL TUGAS</span>
                                        <strong id="kpiHdrTasksRatio" style="font-size:13px; color:#0f172a;">-</strong>
                                    </div>
                                </div>

                                <!-- Filter & Search Controls -->
                                <div style="padding:10px 14px; background:#fff; border-bottom:1px solid #f1f5f9;">
                                    <div class="input-group input-group-sm mb-2">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text bg-white border-right-0" style="border-radius:6px 0 0 6px; border-color:#e2e8f0; color:#94a3b8; padding:0 9px;">
                                                <i data-feather="search" style="width:13px; height:13px;"></i>
                                            </span>
                                        </div>
                                        <input type="text" id="headerRutinSearch" class="form-control form-control-sm border-left-0" placeholder="Cari staf atau pekerjaan..." style="border-radius:0 6px 6px 0; border-color:#e2e8f0; font-size:12px;" onkeyup="filterHeaderRutin()">
                                    </div>
                                    <div class="d-flex align-items-center flex-wrap" style="gap:5px;">
                                        <button type="button" class="btn btn-xs header-rutin-tab active" data-tab="pesanan" onclick="setHeaderRutinTab('pesanan', this)">
                                            <i data-feather="truck" style="width:11px; height:11px; margin-right:4px;"></i>Pesanan & Kurir
                                        </button>
                                        <button type="button" class="btn btn-xs header-rutin-tab" data-tab="admin" onclick="setHeaderRutinTab('admin', this)">
                                            <i data-feather="briefcase" style="width:11px; height:11px; margin-right:4px;"></i>Admin
                                        </button>
                                        <button type="button" class="btn btn-xs header-rutin-tab" data-tab="all" onclick="setHeaderRutinTab('all', this)">
                                            <i data-feather="users" style="width:11px; height:11px; margin-right:4px;"></i>Semua Staf
                                        </button>
                                    </div>
                                </div>

                                <!-- Scrollable Staff List -->
                                <div id="headerRutinListContainer" style="max-height:48vh; overflow-y:auto; overflow-x:hidden; padding:10px 14px; background:#f8fafc; scrollbar-width:thin;">
                                    <div class="text-center py-4 text-muted" style="font-size:12px;">
                                        <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                                        <div>Memuat data rutin harian...</div>
                                    </div>
                                </div>
                            </div>

                            <!-- VIEW MODE 2: AGEN AI TERJADWAL -->
                            <div id="headerRutinAiView" style="display:none;">
                                <!-- Mini KPI Strip AI -->
                                <div class="d-flex justify-content-around text-center py-2" id="headerAiKpiStrip" style="background:#f8fafc; border-bottom:1px solid #e2e8f0; font-size:11.5px;">
                                    <div>
                                        <span class="text-muted d-block" style="font-size:10px; font-weight:600; letter-spacing:0.3px;">TOTAL AGEN</span>
                                        <strong style="font-size:13px; color:#1e293b;">4 Agen AI</strong>
                                    </div>
                                    <div style="border-left:1px solid #e2e8f0; padding-left:12px;">
                                        <span class="text-muted d-block" style="font-size:10px; font-weight:600; letter-spacing:0.3px;">JOB TERJADWAL</span>
                                        <strong class="text-primary" style="font-size:13px;">12 Pekerjaan</strong>
                                    </div>
                                    <div style="border-left:1px solid #e2e8f0; padding-left:12px;">
                                        <span class="text-muted d-block" style="font-size:10px; font-weight:600; letter-spacing:0.3px;">STATUS</span>
                                        <span class="badge" style="font-size:10px; padding:2px 7px; background:#ecfdf5; color:#059669; border:1px solid #a7f3d0; border-radius:4px; font-weight:600;">100% Aktif</span>
                                    </div>
                                </div>

                                <!-- Filter & Search Controls AI -->
                                <div style="padding:10px 14px; background:#fff; border-bottom:1px solid #f1f5f9;">
                                    <div class="input-group input-group-sm mb-2">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text bg-white border-right-0" style="border-radius:6px 0 0 6px; border-color:#e2e8f0; color:#94a3b8; padding:0 9px;">
                                                <i data-feather="search" style="width:13px; height:13px;"></i>
                                            </span>
                                        </div>
                                        <input type="text" id="headerAiSearch" class="form-control form-control-sm border-left-0" placeholder="Cari nama agen atau tugas AI..." style="border-radius:0 6px 6px 0; border-color:#e2e8f0; font-size:12px;" onkeyup="filterHeaderAi()">
                                    </div>
                                    <div class="d-flex align-items-center flex-wrap" style="gap:5px;">
                                        <button type="button" class="btn btn-xs header-ai-tab active" data-cat="all" onclick="setHeaderAiTab('all', this)">
                                            <i data-feather="layers" style="width:11px; height:11px; margin-right:4px;"></i>Semua (12)
                                        </button>
                                        <button type="button" class="btn btn-xs header-ai-tab" data-cat="marketplace" onclick="setHeaderAiTab('marketplace', this)">
                                            Donita
                                        </button>
                                        <button type="button" class="btn btn-xs header-ai-tab" data-cat="it_system" onclick="setHeaderAiTab('it_system', this)">
                                            Pak Hendry
                                        </button>
                                        <button type="button" class="btn btn-xs header-ai-tab" data-cat="reputation" onclick="setHeaderAiTab('reputation', this)">
                                            Mas Donal
                                        </button>
                                        <button type="button" class="btn btn-xs header-ai-tab" data-cat="marketing" onclick="setHeaderAiTab('marketing', this)">
                                            Scraper
                                        </button>
                                        <button type="button" class="btn btn-xs header-ai-tab" data-cat="queue" onclick="setHeaderAiTab('queue', this)">
                                            Queue
                                        </button>
                                    </div>
                                </div>

                                <!-- Scrollable AI Job List -->
                                <div id="headerAiListContainer" style="max-height:48vh; overflow-y:auto; overflow-x:hidden; padding:10px 14px; background:#f8fafc; scrollbar-width:thin;">
                                    <div class="text-center py-4 text-muted" style="font-size:12px;">
                                        <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                                        <div>Memuat daftar pekerjaan agen AI...</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer -->
                            <div class="d-flex justify-content-between align-items-center" style="background:#fff; border-top:1px solid #e2e8f0; padding:10px 16px;">
                                <small class="text-muted d-inline-flex align-items-center" style="font-size:10.5px; gap:4px;">
                                    <i data-feather="clock" style="width:11px; height:11px;"></i> Auto-sync tiap 60 detik
                                </small>
                                <a id="btnHeaderRutinFullPageLink" href="<?= site_url('erp/rutin-harian'); ?>" class="btn btn-sm btn-primary d-inline-flex align-items-center" style="border-radius:6px; font-size:11.5px; padding:4px 12px; gap:6px;">
                                    <span>Buka Halaman Penuh</span>
                                    <i data-feather="arrow-right" style="width:13px; height:13px;"></i>
                                </a>
                            </div>
                        </div>
                    </li>

                    <style>
                    @keyframes featherSpin { 100% { transform: rotate(360deg); } }
                    .feather-spin { animation: featherSpin 1s linear infinite; }

                    /* Styling Tombol Header Rutin Harian (Tasks) — diselaraskan dengan tombol Apps & header gelap */
                    #btnDropdownRutinHarian,
                    .pc-header .pc-mob-drp #btnDropdownRutinHarian.pc-head-link {
                        background: rgba(255, 255, 255, 0.08) !important;
                        border: 1px solid rgba(255, 255, 255, 0.14) !important;
                        color: #ffffff !important;
                        border-radius: 8px !important;
                        padding: 6px 13px !important;
                        height: 38px !important;
                        font-weight: 600 !important;
                        display: inline-flex !important;
                        align-items: center !important;
                        gap: 7px !important;
                        box-shadow: none !important;
                        transition: all 0.15s ease-in-out !important;
                    }

                    #btnDropdownRutinHarian:hover,
                    .pc-header .pc-mob-drp #btnDropdownRutinHarian.pc-head-link:hover {
                        background: rgba(255, 255, 255, 0.15) !important;
                        border-color: rgba(255, 255, 255, 0.25) !important;
                        color: #ffffff !important;
                        box-shadow: none !important;
                        transform: none !important;
                    }

                    #btnDropdownRutinHarian .header-tasks-title {
                        color: #ffffff !important;
                        font-weight: 600 !important;
                        font-size: 13px !important;
                        display: inline-block !important;
                        white-space: nowrap !important;
                        letter-spacing: 0.1px !important;
                    }

                    #btnDropdownRutinHarian .header-tasks-icon,
                    #btnDropdownRutinHarian i,
                    #btnDropdownRutinHarian svg {
                        color: rgba(255, 255, 255, 0.9) !important;
                        stroke: currentColor !important;
                        width: 16px !important;
                        height: 16px !important;
                        stroke-width: 2 !important;
                        flex-shrink: 0 !important;
                    }

                    #headerRutinBadge {
                        border-radius: 6px !important;
                        font-size: 10.5px !important;
                        font-weight: 700 !important;
                        padding: 2px 6px !important;
                        line-height: 1.2 !important;
                        margin-left: 4px !important;
                    }

                    .header-rutin-tab, .header-ai-tab {
                        border-radius: 6px !important;
                        font-size: 11px !important;
                        padding: 3px 9px !important;
                        font-weight: 500 !important;
                        background: #f1f5f9 !important;
                        color: #475569 !important;
                        border: 1px solid #e2e8f0 !important;
                        display: inline-flex !important;
                        align-items: center !important;
                        cursor: pointer !important;
                        transition: all 0.15s ease !important;
                    }
                    .header-rutin-tab:hover, .header-ai-tab:hover {
                        background: #e2e8f0 !important;
                        color: #1e293b !important;
                    }
                    .header-rutin-tab.active, .header-ai-tab.active {
                        background: #1c232f !important;
                        color: #ffffff !important;
                        border-color: #1c232f !important;
                        font-weight: 600 !important;
                    }

                    /* Override agar elemen #navRutinHarianLi tetap tampil di baris header saat mobile / tablet <= 1024px */
                    @media (max-width: 1024px) {
                        .pc-header .pc-mob-drp {
                            position: static !important;
                            left: auto !important;
                            top: auto !important;
                            bottom: auto !important;
                            width: auto !important;
                            height: auto !important;
                            background: transparent !important;
                            box-shadow: none !important;
                            padding: 0 !important;
                            display: flex !important;
                            align-items: center !important;
                            margin-right: auto !important;
                            overflow: visible !important;
                            z-index: 1025 !important;
                        }
                        .pc-header .pc-mob-drp > ul {
                            display: flex !important;
                            align-items: center !important;
                            margin-bottom: 0 !important;
                        }
                        .pc-header #navRutinHarianLi {
                            display: inline-flex !important;
                            align-items: center !important;
                            margin: 0 4px !important;
                        }
                        .pc-header .pc-mob-drp #btnDropdownRutinHarian.pc-head-link {
                            padding: 5px 11px !important;
                            height: 34px !important;
                        }
                        #btnDropdownRutinHarian .header-tasks-title {
                            font-size: 12px !important;
                        }
                    }

                    @media (max-width: 576px) {
                        .pc-header .pc-mob-drp #btnDropdownRutinHarian.pc-head-link {
                            padding: 4px 8px !important;
                            height: 32px !important;
                            gap: 5px !important;
                        }
                        #btnDropdownRutinHarian .header-tasks-title {
                            font-size: 11px !important;
                        }
                        #menuDropdownRutinHarian {
                            left: 5px !important;
                            right: 5px !important;
                            width: calc(100vw - 10px) !important;
                            max-width: calc(100vw - 10px) !important;
                            min-width: 280px !important;
                        }
                    }
                    </style>

                    <script>
                    (function() {
                        let headerRutinData = null;
                        let currentMainMode = 'staff';
                        let activeTab = 'pesanan';
                        let aiActiveCat = 'all';
                        let isFetching = false;

                        const defaultAiJobs = [
                            {
                                id: 1,
                                agent_code: 'AGENT-BIG-01',
                                agent_name: 'Donita',
                                agent_role: 'Operations & Marketplace Specialist',
                                icon: 'shopping-bag',
                                task_name: 'Sinkronisasi Produk Gagal BigSeller',
                                schedule: 'Tiap 4 jam - 03:00, 07:00, 19:00, 23:00 WIB',
                                schedule_badge: 'Tiap 4 Jam',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'marketplace'
                            },
                            {
                                id: 2,
                                agent_code: 'AGENT-BIG-01',
                                agent_name: 'Donita',
                                agent_role: 'Operations & Marketplace Specialist',
                                icon: 'package',
                                task_name: 'Auto-Pack Pesanan Kilat RDC Cakung',
                                schedule: '06:00 & 10:00 WIB',
                                schedule_badge: '2x Sehari',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'marketplace'
                            },
                            {
                                id: 3,
                                agent_code: 'AGENT-BIG-02',
                                agent_name: 'Mas Donal',
                                agent_role: 'Reputation & Review Strategist',
                                icon: 'star',
                                task_name: 'Sinkronisasi & Draft Balas Ulasan Google SaaS',
                                schedule: 'Tiap 6 jam',
                                schedule_badge: 'Tiap 6 Jam',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'reputation'
                            },
                            {
                                id: 4,
                                agent_code: 'AGENT-SYS-01',
                                agent_name: 'IT Manager / Pak Hendry',
                                agent_role: 'IT Manager & Lead Systems Orchestrator',
                                icon: 'check-circle',
                                task_name: 'Evaluasi & Rencana Kerja Harian Tim',
                                schedule: 'Tiap hari 07:30 WIB',
                                schedule_badge: 'Harian 07:30',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'it_system'
                            },
                            {
                                id: 5,
                                agent_code: 'AGENT-SYS-01',
                                agent_name: 'IT Manager / Pak Hendry',
                                agent_role: 'IT Manager & Lead Systems Orchestrator',
                                icon: 'activity',
                                task_name: 'Health Check & Monitor Bot WA',
                                schedule: 'Tiap 10 menit',
                                schedule_badge: 'Tiap 10 Menit',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'it_system'
                            },
                            {
                                id: 6,
                                agent_code: 'AGENT-SYS-01',
                                agent_name: 'IT Manager / Pak Hendry',
                                agent_role: 'IT Manager & Lead Systems Orchestrator',
                                icon: 'phone-call',
                                task_name: 'Eskalasi Pelanggan Minta Admin WA',
                                schedule: 'Tiap 15 menit',
                                schedule_badge: 'Tiap 15 Menit',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'it_system'
                            },
                            {
                                id: 7,
                                agent_code: 'AGENT-SYS-01',
                                agent_name: 'IT Manager / Pak Hendry',
                                agent_role: 'IT Manager & Lead Systems Orchestrator',
                                icon: 'message-square',
                                task_name: 'Audit Mutu Percakapan Bot WA',
                                schedule: 'Tiap 60 menit',
                                schedule_badge: 'Tiap 60 Menit',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'it_system'
                            },
                            {
                                id: 8,
                                agent_code: 'AGENT-SYS-01',
                                agent_name: 'IT Manager / Pak Hendry',
                                agent_role: 'IT Manager & Lead Systems Orchestrator',
                                icon: 'git-pull-request',
                                task_name: 'Auto-Merge PR Tim & Staf',
                                schedule: 'Tiap 10 menit',
                                schedule_badge: 'Tiap 10 Menit',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'it_system'
                            },
                            {
                                id: 9,
                                agent_code: 'AGENT-SYS-01',
                                agent_name: 'IT Manager / Pak Hendry',
                                agent_role: 'IT Manager & Lead Systems Orchestrator',
                                icon: 'alert-triangle',
                                task_name: 'Analisa Error 24 Jam & Tiket Persetujuan',
                                schedule: 'Tiap hari 05:15 WIB',
                                schedule_badge: 'Harian 05:15',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'it_system'
                            },
                            {
                                id: 10,
                                agent_code: 'AGENT-MKT-01',
                                agent_name: 'Marketing / Scraper',
                                agent_role: 'Marketing Lead Generation Specialist',
                                icon: 'crosshair',
                                task_name: 'Scrape Leads Google Maps ke HRIS CRM',
                                schedule: 'Tiap hari 01:30 WIB',
                                schedule_badge: 'Harian 01:30',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'marketing'
                            },
                            {
                                id: 11,
                                agent_code: 'AGENT-MKT-01',
                                agent_name: 'Marketing / Scraper',
                                agent_role: 'Marketing & Content Guardian',
                                icon: 'radio',
                                task_name: 'Pengawas Posting Status WhatsApp',
                                schedule: '07:26, 12:26, 19:26 WIB',
                                schedule_badge: '3x Sehari',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'marketing'
                            },
                            {
                                id: 12,
                                agent_code: 'AGENT-QUEUE-01',
                                agent_name: 'Mesin Antrean Papan Tugas',
                                agent_role: 'Asynchronous Task Runner & Dispatcher',
                                icon: 'zap',
                                task_name: 'Eksekusi Antrean Tugas Otomatis',
                                schedule: 'Tiap 30 menit',
                                schedule_badge: 'Tiap 30 Menit',
                                status: 'AKTIF',
                                status_label: 'Terjadwal',
                                category: 'queue'
                            }
                        ];

                        // Cegah dropdown tertutup saat mengklik di dalam container
                        const dropdownMenu = document.getElementById('menuDropdownRutinHarian');
                        if (dropdownMenu) {
                            dropdownMenu.addEventListener('click', function(e) {
                                if (e.target.closest('a') && e.target.closest('a').getAttribute('href') !== '#') {
                                    return; // biarkan link berpindah halaman
                                }
                                e.stopPropagation();
                            });
                        }

                        window.switchHeaderMainMode = function(mode, e) {
                            if (e) e.stopPropagation();
                            currentMainMode = mode;
                            const btnStaff = document.getElementById('btnHdrTabStaff');
                            const btnAI = document.getElementById('btnHdrTabAI');
                            const staffView = document.getElementById('headerRutinStaffView');
                            const aiView = document.getElementById('headerRutinAiView');
                            const fullLink = document.getElementById('btnHeaderRutinFullPageLink');

                            if (mode === 'staff') {
                                if (btnStaff) {
                                    btnStaff.style.background = '#ffffff';
                                    btnStaff.style.color = '#1c232f';
                                    btnStaff.style.boxShadow = '0 1px 3px rgba(0,0,0,0.15)';
                                    btnStaff.classList.add('active');
                                }
                                if (btnAI) {
                                    btnAI.style.background = 'transparent';
                                    btnAI.style.color = '#94a3b8';
                                    btnAI.style.boxShadow = 'none';
                                    btnAI.classList.remove('active');
                                }
                                if (staffView) staffView.style.display = 'block';
                                if (aiView) aiView.style.display = 'none';
                                if (fullLink) fullLink.href = '<?= site_url("erp/rutin-harian"); ?>';
                                renderHeaderRutinList();
                            } else {
                                if (btnStaff) {
                                    btnStaff.style.background = 'transparent';
                                    btnStaff.style.color = '#94a3b8';
                                    btnStaff.style.boxShadow = 'none';
                                    btnStaff.classList.remove('active');
                                }
                                if (btnAI) {
                                    btnAI.style.background = '#ffffff';
                                    btnAI.style.color = '#1c232f';
                                    btnAI.style.boxShadow = '0 1px 3px rgba(0,0,0,0.15)';
                                    btnAI.classList.add('active');
                                }
                                if (staffView) staffView.style.display = 'none';
                                if (aiView) aiView.style.display = 'block';
                                if (fullLink) fullLink.href = '<?= site_url("erp/rutin-harian?tab=ai"); ?>';
                                renderHeaderAiList();
                            }
                        };

                        window.setHeaderRutinTab = function(tab, btn) {
                            activeTab = tab;
                            document.querySelectorAll('.header-rutin-tab').forEach(b => {
                                b.style.background = '#f1f5f9';
                                b.style.color = '#475569';
                                b.style.borderColor = '#e2e8f0';
                                b.classList.remove('active');
                            });
                            if (btn) {
                                btn.style.background = '#1c232f';
                                btn.style.color = '#ffffff';
                                btn.style.borderColor = '#1c232f';
                                btn.classList.add('active');
                            }
                            renderHeaderRutinList();
                        };

                        window.setHeaderAiTab = function(cat, btn) {
                            aiActiveCat = cat;
                            document.querySelectorAll('.header-ai-tab').forEach(b => {
                                b.style.background = '#f1f5f9';
                                b.style.color = '#475569';
                                b.style.borderColor = '#e2e8f0';
                                b.classList.remove('active');
                            });
                            if (btn) {
                                btn.style.background = '#1c232f';
                                btn.style.color = '#ffffff';
                                btn.style.borderColor = '#1c232f';
                                btn.classList.add('active');
                            }
                            renderHeaderAiList();
                        };

                        window.refreshHeaderRutin = function(e) {
                            if (e) e.stopPropagation();
                            fetchHeaderRutinStatus(true);
                        };

                        window.toggleHeaderStaffCard = function(userId, e) {
                            if (e) e.stopPropagation();
                            const detailsEl = document.getElementById('hdr-tasks-' + userId);
                            const iconEl = document.getElementById('hdr-icon-' + userId);
                            if (!detailsEl) return;
                            if (detailsEl.style.display === 'none' || detailsEl.style.display === '') {
                                detailsEl.style.display = 'block';
                                if (iconEl) iconEl.style.transform = 'rotate(180deg)';
                            } else {
                                detailsEl.style.display = 'none';
                                if (iconEl) iconEl.style.transform = 'rotate(0deg)';
                            }
                        };

                        window.filterHeaderRutin = function() {
                            renderHeaderRutinList();
                        };

                        window.filterHeaderAi = function() {
                            renderHeaderAiList();
                        };

                        function fetchHeaderRutinStatus(forceSpin = false) {
                            if (isFetching) return;
                            isFetching = true;
                            const spinIcon = document.getElementById('headerRutinRefreshIcon');
                            if (spinIcon && forceSpin) spinIcon.classList.add('feather-spin');

                            fetch('<?= site_url("erp/rutin-harian/status-hari-ini") ?>', {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                                .then(res => res.json())
                                .then(res => {
                                    isFetching = false;
                                    if (spinIcon) spinIcon.classList.remove('feather-spin');
                                    if (res && res.status && res.data) {
                                        headerRutinData = res.data;
                                        updateHeaderRutinUI();
                                    }
                                })
                                .catch(err => {
                                    isFetching = false;
                                    if (spinIcon) spinIcon.classList.remove('feather-spin');
                                    console.error('Error fetching rutin harian:', err);
                                });
                        }

                        function updateHeaderRutinUI() {
                            if (!headerRutinData) return;
                            const d = headerRutinData;
                            const s = d.summary;

                            // Update Badge di Header Navbar
                            const badge = document.getElementById('headerRutinBadge');
                            if (badge) {
                                badge.style.display = 'inline-block';
                                const pct = (s.pesanan && s.pesanan.total_tasks > 0) ? s.pesanan.percentage : s.overall_percentage;
                                badge.innerText = pct + '%';
                                if (pct === 100) {
                                    badge.style.background = 'rgba(16, 185, 129, 0.25)';
                                    badge.style.color = '#6ee7b7';
                                    badge.style.border = '1px solid rgba(16, 185, 129, 0.4)';
                                } else if (pct > 0) {
                                    badge.style.background = 'rgba(59, 130, 246, 0.25)';
                                    badge.style.color = '#93c5fd';
                                    badge.style.border = '1px solid rgba(59, 130, 246, 0.4)';
                                } else {
                                    badge.style.background = 'rgba(255, 255, 255, 0.12)';
                                    badge.style.color = '#cbd5e1';
                                    badge.style.border = '1px solid rgba(255, 255, 255, 0.18)';
                                }
                            }

                            // Subtitle
                            const sub = document.getElementById('headerRutinSubtitle');
                            if (sub) {
                                const ps = s.pesanan;
                                sub.innerText = d.formatted_date + ' • ' + (ps.completed_staff) + '/' + (ps.total_staff) + ' Pesanan Selesai';
                            }

                            // KPI Strip
                            const elTotalStaff = document.getElementById('kpiHdrTotalStaff');
                            const elDoneStaff = document.getElementById('kpiHdrDoneStaff');
                            const elProgressStaff = document.getElementById('kpiHdrProgressStaff');
                            const elTasksRatio = document.getElementById('kpiHdrTasksRatio');

                            if (elTotalStaff) elTotalStaff.innerText = s.total_staff;
                            if (elDoneStaff) elDoneStaff.innerText = s.staff_completed;
                            if (elProgressStaff) elProgressStaff.innerText = s.staff_in_progress;
                            if (elTasksRatio) elTasksRatio.innerText = s.done_tasks + '/' + s.total_tasks;

                            renderHeaderRutinList();
                            renderHeaderAiList();
                        }

                        function renderHeaderRutinList() {
                            const container = document.getElementById('headerRutinListContainer');
                            if (!container || !headerRutinData) return;

                            const q = (document.getElementById('headerRutinSearch')?.value || '').trim().toLowerCase();
                            const staffList = headerRutinData.staff || [];

                            const filtered = staffList.filter(st => {
                                let matchTab = true;
                                if (activeTab === 'pesanan') matchTab = st.is_pesanan;
                                else if (activeTab === 'admin') matchTab = (st.category === 'admin');

                                let matchQuery = true;
                                if (q !== '') {
                                    const taskText = (st.tasks || []).map(t => t.task_name).join(' ').toLowerCase();
                                    matchQuery = (st.name.toLowerCase().indexOf(q) !== -1 || taskText.indexOf(q) !== -1);
                                }
                                return matchTab && matchQuery;
                            });

                            if (filtered.length === 0) {
                                container.innerHTML = '<div class="text-center py-4 text-muted" style="font-size:12px;">Tidak ada staf ditemukan</div>';
                                return;
                            }

                            let html = '';
                            filtered.forEach(st => {
                                const isDoneAll = st.is_completed;
                                const statusColor = st.status_color || '#64748b';

                                html += `
                                <div style="background:#fff; border-radius:8px; border:1px solid #e2e8f0; margin-bottom:7px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.03);">
                                    <div style="padding:9px 12px; cursor:pointer; display:flex; align-items:center; justify-content:space-between;" onclick="toggleHeaderStaffCard(${st.user_id}, event)">
                                        <div style="display:flex; align-items:center; min-width:0; flex:1; margin-right:8px;">
                                            <img src="${st.photo_url}" style="width:32px; height:32px; border-radius:50%; object-fit:cover; margin-right:10px; flex-shrink:0; border:1px solid #e2e8f0;" onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(st.name)}&background=f1f5f9&color=475569&rounded=true';">
                                            <div style="min-width:0;">
                                                <div style="font-weight:600; font-size:12.5px; color:#1e293b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${escapeHtml(st.name)}</div>
                                                <div style="display:flex; align-items:center; gap:5px; margin-top:1px;">
                                                    <span class="badge ${st.is_pesanan ? 'badge-light-primary' : 'badge-light-secondary'}" style="font-size:9.5px; padding:1px 5px; border-radius:4px;">${escapeHtml(st.designation_name)}</span>
                                                    ${st.latest_submitted ? `<span style="font-size:10px; color:#64748b; display:inline-flex; align-items:center; gap:2px;"><i data-feather="clock" style="width:10px; height:10px;"></i> ${st.latest_submitted}</span>` : ''}
                                                </div>
                                            </div>
                                        </div>
                                        <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                                            <div style="text-align:right;">
                                                <span class="badge ${st.is_completed ? 'badge-light-success' : (st.done_tasks > 0 ? 'badge-light-warning' : 'badge-light-secondary')}" style="font-size:10px; font-weight:600; padding:2px 6px; border-radius:4px;">${st.done_tasks}/${st.total_tasks} (${st.percentage}%)</span>
                                                <div style="width:65px; height:4px; background:#f1f5f9; border-radius:2px; margin-top:3px; overflow:hidden;">
                                                    <div style="width:${st.percentage}%; height:100%; background:${statusColor};"></div>
                                                </div>
                                            </div>
                                            <i data-feather="chevron-down" id="hdr-icon-${st.user_id}" style="width:14px; height:14px; color:#94a3b8; transition:transform .2s ease;"></i>
                                        </div>
                                    </div>
                                    <div id="hdr-tasks-${st.user_id}" style="display:none; padding:8px 12px; background:#f8fafc; border-top:1px solid #f1f5f9;">
                                        <div style="font-size:10px; font-weight:600; color:#64748b; margin-bottom:5px; text-transform:uppercase; letter-spacing:0.3px;">Daftar Tugas Rutin (${st.tasks.length} item):</div>
                                        ${st.tasks.map(t => `
                                            <div style="display:flex; align-items:center; justify-content:space-between; padding:5px 8px; margin-bottom:3px; border-radius:5px; font-size:11px; ${t.is_done ? 'background:#ecfdf5; border:1px solid #d1fae5; color:#065f46;' : 'background:#fff; border:1px solid #e2e8f0; color:#475569;'}">
                                                <div style="display:flex; align-items:center; min-width:0; flex:1; margin-right:6px;">
                                                    <span style="display:inline-flex; align-items:center; justify-content:center; width:15px; height:15px; border-radius:50%; margin-right:6px; flex-shrink:0; font-size:9px; ${t.is_done ? 'background:#10b981; color:#fff;' : 'background:#f1f5f9; color:#94a3b8; border:1px solid #cbd5e1;'}">${t.is_done ? '<i data-feather="check" style="width:9px; height:9px; stroke-width:3;"></i>' : ''}</span>
                                                    <span style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                        ${t.is_order_item ? '<span style="font-size:8.5px; font-weight:600; background:#e0f2fe; color:#0369a1; padding:1px 4px; border-radius:3px; margin-right:4px;">PESANAN</span>' : ''}
                                                        ${escapeHtml(t.task_name)}
                                                    </span>
                                                </div>
                                                <span style="font-size:10px; font-weight:500; flex-shrink:0;">${t.is_done ? (t.done_time || 'Selesai') : '<span style="opacity:.6;">Belum</span>'}</span>
                                            </div>
                                        `).join('')}
                                    </div>
                                </div>
                                `;
                            });

                            container.innerHTML = html;
                            if (window.feather) feather.replace();
                        }

                        function renderHeaderAiList() {
                            const container = document.getElementById('headerAiListContainer');
                            if (!container) return;

                            const q = (document.getElementById('headerAiSearch')?.value || '').trim().toLowerCase();
                            const aiList = (headerRutinData && headerRutinData.ai_agents && headerRutinData.ai_agents.length > 0)
                                ? headerRutinData.ai_agents
                                : defaultAiJobs;

                            const filtered = aiList.filter(job => {
                                let matchCat = true;
                                if (aiActiveCat !== 'all') {
                                    matchCat = (job.category === aiActiveCat);
                                }

                                let matchQuery = true;
                                if (q !== '') {
                                    const combined = ((job.agent_name || '') + ' ' + (job.agent_code || '') + ' ' + (job.task_name || '') + ' ' + (job.schedule || '') + ' ' + (job.category_label || '')).toLowerCase();
                                    matchQuery = combined.indexOf(q) !== -1;
                                }
                                return matchCat && matchQuery;
                            });

                            if (filtered.length === 0) {
                                container.innerHTML = '<div class="text-center py-4 text-muted" style="font-size:12px;">Tidak ada pekerjaan agen AI ditemukan</div>';
                                return;
                            }

                            let html = '';
                            filtered.forEach(job => {
                                html += `
                                <div style="background:#fff; border-radius:8px; border:1px solid #e2e8f0; margin-bottom:7px; padding:10px 12px; box-shadow:0 1px 2px rgba(0,0,0,0.03);">
                                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">
                                        <div style="display:flex; align-items:center; gap:8px; min-width:0; flex:1; margin-right:8px;">
                                            <div style="width:30px; height:30px; border-radius:6px; background:#f1f5f9; border:1px solid #e2e8f0; display:flex; align-items:center; justify-content:center; color:#475569; flex-shrink:0;">
                                                <i data-feather="${job.icon || 'cpu'}" style="width:15px; height:15px;"></i>
                                            </div>
                                            <div style="min-width:0;">
                                                <div style="font-weight:600; font-size:12px; color:#1e293b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                    ${escapeHtml(job.agent_name)}
                                                    <span class="badge badge-light border ml-1" style="font-size:9.5px; color:#64748b; font-weight:500; border-radius:3px;">${escapeHtml(job.agent_code)}</span>
                                                </div>
                                                <div style="font-size:10.5px; color:#64748b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${escapeHtml(job.agent_role || '')}</div>
                                            </div>
                                        </div>
                                        <div style="flex-shrink:0;">
                                            <span class="badge" style="font-size:9.5px; font-weight:600; padding:2px 7px; background:#ecfdf5; color:#059669; border:1px solid #a7f3d0; border-radius:4px;">
                                                ${escapeHtml(job.status_label || 'Terjadwal')}
                                            </span>
                                        </div>
                                    </div>
                                    <div style="font-weight:600; font-size:12px; color:#1e293b; margin-bottom:6px; line-height:1.35;">
                                        ${escapeHtml(job.task_name)}
                                    </div>
                                    <div style="display:flex; align-items:center; justify-content:space-between; font-size:10.5px; color:#64748b; background:#f8fafc; padding:4px 8px; border-radius:5px; border:1px solid #f1f5f9;">
                                        <span style="display:inline-flex; align-items:center; gap:4px; font-size:10px; color:#334155; font-weight:500;">
                                            <i data-feather="clock" style="width:11px; height:11px; color:#64748b;"></i>
                                            ${escapeHtml(job.schedule)}
                                        </span>
                                        <span class="badge" style="font-size:9.5px; padding:2px 6px; background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; border-radius:4px;">
                                            ${escapeHtml(job.schedule_badge || 'Rutin')}
                                        </span>
                                    </div>
                                </div>
                                `;
                            });

                            container.innerHTML = html;
                            if (window.feather) feather.replace();
                        }

                        function escapeHtml(str) {
                            if (!str) return '';
                            return String(str)
                                .replace(/&/g, '&amp;')
                                .replace(/</g, '&lt;')
                                .replace(/>/g, '&gt;')
                                .replace(/"/g, '&quot;')
                                .replace(/'/g, '&#039;');
                        }

                        // Inisialisasi awal & polling berkala
                        document.addEventListener('DOMContentLoaded', function() {
                            renderHeaderAiList();
                            fetchHeaderRutinStatus();
                            setInterval(function() {
                                fetchHeaderRutinStatus();
                            }, 60000);
                        });
                        // Jika DOMContentLoaded sudah lewat
                        if (document.readyState === 'complete' || document.readyState === 'interactive') {
                            renderHeaderAiList();
                            fetchHeaderRutinStatus();
                        }
                    })();
                    </script>
                <?php } ?>
                <?php if ($user['user_type'] != 'customer' && $user['user_type'] != 'super_user') { ?>
                    <li class="dropdown pc-h-item">
                        <a class="pc-head-link active dropdown-toggle arrow-none mr-0" data-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
                            <span data-toggle="tooltip" data-placement="top" title="<?= lang('Dashboard.xin_apps'); ?>"><?= lang('Dashboard.xin_apps'); ?></span>
                        </a>
                        <div class="dropdown-menu pc-h-dropdown" id="apps-dropdown-menu"
                             style="max-height:70vh;overflow-y:auto;overflow-x:hidden;
                                    scrollbar-width:thin;scrollbar-color:rgba(0,0,0,.2) transparent;
                                    min-width:288px;">
                            <?php if (in_array('todo_ist', staff_role_resource()) || $user['user_type'] == 'company' || $user['user_type'] == 'customer' || $user['user_type'] == 'super_user') { ?>
                                <a class="dropdown-item" href="<?= site_url('erp/todo-list'); ?>">
                                    <i data-feather="check-circle"></i>
                                    <span><?= lang("Main.xin_todo_ist") ?></span>
                                    <div class="badge badge-pill badge-primary" id="undoneTodos"></div>
                                </a>
                                <script>
                                    let undoneTodosEl = document.getElementById("undoneTodos");

                                    let prevUndoneCount = -1;

                                    function refreshUndoneCount() {
                                        fetch("<?= site_url("erp/todo/get_undone") ?>")
                                            .then(response => response.json())
                                            .then(json => {
                                                undoneTodosEl.innerText = (json.length != 0) ? json.length : "";

                                                if (json.length > prevUndoneCount && prevUndoneCount != -1) {
                                                    json.forEach((item, idx) => {
                                                        if (idx + 1 <= prevUndoneCount) {
                                                            return;
                                                        }

                                                        toastr.info(item.description, "<?= lang("Main.xin_new_todo") ?>")
                                                    })
                                                }

                                                prevUndoneCount = json.length;
                                            });
                                        setTimeout(refreshUndoneCount, 60000);
                                    }

                                    refreshUndoneCount();
                                </script>
                            <?php } ?>
                            <?php if (isset($setup_modules['travel'])): if ($setup_modules['travel'] == 1): ?>
                                    <?php if ($user['user_type'] == 'company') { ?>
                                        <a href="<?= site_url('erp/business-travel'); ?>" class="dropdown-item">
                                            <i data-feather="globe"></i>
                                            <span><?= lang('Dashboard.left_travels'); ?></span>
                                        </a>
                                    <?php } ?>
                            <?php endif;
                            endif; ?>
                            <?php if (isset($setup_modules['events'])): if ($setup_modules['events'] == 1): ?>
                                    <?php if (in_array('hr_event1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                        <a href="<?= site_url('erp/events-list'); ?>" class="dropdown-item">
                                            <i data-feather="disc"></i>
                                            <span><?= lang('Dashboard.xin_hr_events'); ?></span>
                                        </a>
                                    <?php } ?>
                            <?php endif;
                            endif; ?>
                            <?php if (in_array('holiday1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                <a href="<?= site_url('erp/holidays-list'); ?>" class="dropdown-item">
                                    <i data-feather="sun"></i>
                                    <span><?= lang('Dashboard.left_holidays'); ?></span>
                                </a>
                            <?php } ?>
                            <?php if (in_array('visitor1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                <a href="<?= site_url('erp/visitors-list'); ?>" class="dropdown-item">
                                    <i data-feather="user-plus"></i>
                                    <span><?= lang('Main.xin_visitor_book'); ?></span>
                                </a>
                            <?php } ?>
                            <?php if (isset($setup_modules['events'])): if ($setup_modules['events'] == 1): ?>
                                    <?php if (in_array('conference1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                        <a href="<?= site_url('erp/meeting-list'); ?>" class="dropdown-item">
                                            <i data-feather="calendar"></i>
                                            <span><?= lang('Dashboard.xin_hr_meetings'); ?></span>
                                        </a>
                                    <?php } ?>
                            <?php endif;
                            endif; ?>
                            <?php if (isset($setup_modules['fmanager'])): if ($setup_modules['fmanager'] == 1): ?>
                                    <?php if (in_array('file1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                        <a href="<?= site_url('erp/upload-files'); ?>" class="dropdown-item">
                                            <i data-feather="file-plus"></i>
                                            <span><?= lang('Dashboard.xin_upload_files'); ?></span>
                                        </a>
                                    <?php } ?>
                            <?php endif;
                            endif; ?>
                            <?php if (in_array('asset1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                <div class="dropdown-divider"></div>
                                <a href="<?= site_url('erp/assets-list'); ?>" class="dropdown-item">
                                    <i data-feather="command"></i>
                                    <span><?= lang('Dashboard.xin_assets'); ?></span>
                                </a>
                            <?php } ?>
                            <?php if (in_array('asset1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                <a href="<?= site_url('erp/borrowing-goods'); ?>" class="dropdown-item">
                                    <i data-feather="box"></i>
                                    <span><?= lang('Employees.xin_borrowing_goods'); ?></span>
                                </a>
                            <?php } ?>
                            <?php if (isset($setup_modules['award'])): if ($setup_modules['award'] == 1): ?>
                                    <?php if (in_array('award1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                        <a href="<?= site_url('erp/awards-list'); ?>" class="dropdown-item">
                                            <i data-feather="award"></i>
                                            <span><?= lang('Dashboard.left_awards'); ?></span>
                                        </a>
                                    <?php } ?>
                            <?php endif;
                            endif; ?>
                            <?php if (in_array('transfers1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                <a href="<?= site_url('erp/transfers-list'); ?>" class="dropdown-item">
                                    <i data-feather="minimize-2"></i>
                                    <span><?= lang('Dashboard.left_transfers'); ?></span>
                                </a>
                            <?php } ?>
                            <?php if (in_array('complaint1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                <a href="<?= site_url('erp/creative-ideas'); ?>" class="dropdown-item">
                                    <i data-feather="edit"></i>
                                    <span><?= lang('Dashboard.left_complaints'); ?></span>
                                </a>
                            <?php } ?>
                            <?php if (in_array('resignation1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                <a href="<?= site_url('erp/resignation-list'); ?>" class="dropdown-item">
                                    <i data-feather="user-minus"></i>
                                    <span><?= lang('Dashboard.left_resignations'); ?></span>
                                </a>
                            <?php } ?>
                            <?php if (in_array('custom_fields', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                <a href="<?= site_url('erp/custom-fields'); ?>" class="dropdown-item">
                                    <i data-feather="file-text"></i>
                                    <span><?= lang('Main.xin_custom_fields'); ?></span>
                                </a>
                            <?php } ?>

                            <?php if (in_array('settings5', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                <div class="dropdown-divider"></div>
                                <a href="<?= site_url('erp/system-backup'); ?>" class="dropdown-item">
                                    <i data-feather="download-cloud"></i>
                                    <span><?= lang('Main.header_db_log'); ?></span>
                                </a>
                            <?php } ?>
                            <a href="<?= site_url('erp/userlogs'); ?>" class="dropdown-item">
                                <i data-feather="activity"></i>
                                <span>Log User</span>
                            </a>

                            <?php if (in_array('settings6', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                                <a href="<?= site_url('erp/currency-converter'); ?>" class="dropdown-item">
                                    <i data-feather="pocket"></i>
                                    <span><?= lang('Main.xin_currency_converter'); ?></span>
                                </a>
                            <?php } ?>
                        </div>
                    </li>
                    <?php 
                    $is_super_admin = false;
                    if ($user['user_type'] == 'super_user' || $user['user_type'] == 'company') {
                        $is_super_admin = true;
                    } else if ($user['user_type'] == 'staff') {
                        $db = \Config\Database::connect();
                        $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRow();
                        if ($role && strtolower($role->role_name) === 'super admin') {
                            $is_super_admin = true;
                        }
                    }
                    if ($is_super_admin) { ?>
                        <li class="pc-h-item">
                            <a class="pc-head-link active arrow-none mr-0" data-toggle="tooltip" data-placement="top" title="Chat AI ISN" href="<?= site_url('erp/ai-chat-isn'); ?>">
                                <i data-feather="cpu"></i>
                            </a>
                        </li>
                    <?php } ?>
                    <?php if (in_array('system_calendar', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                        <li class="pc-h-item">
                            <a class="pc-head-link active arrow-none mr-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Dashboard.xin_system_calendar'); ?>" href="<?= site_url('erp/system-calendar'); ?>">
                                <i data-feather="calendar"></i>
                            </a>
                        </li>
                    <?php } ?>
                    <?php if ($user['user_type'] == 'company' || $has_report_access): ?>
                        <li class="pc-h-item">
                            <a class="pc-head-link active arrow-none mr-0" data-toggle="tooltip" data-placement="top" title="Worklog Report" href="<?= site_url('erp/reports/worklog'); ?>">
                                <i data-feather="pie-chart"></i>
                            </a>
                        </li>
                    <?php endif ?>
                    <?php if (in_array('settings1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                        <li class="pc-h-item">
                            <a class="pc-head-link active arrow-none mr-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Main.xin_configuration_wizard'); ?>" href="<?= site_url('erp/system-settings'); ?>">
                                <i data-feather="settings"></i>
                            </a>
                        </li>
                <?php }
                } ?>

                <?php if ($user['user_type'] == 'customer') { ?>
                    <li class="pc-h-item">
                        <a class="pc-head-link active arrow-none mr-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Dashboard.xin_acc_calendar'); ?>" href="<?= site_url('erp/my-invoices-calendar'); ?>">
                            <i data-feather="calendar"></i>
                        </a>
                    </li>
                <?php }
                if ($user['user_type'] == 'super_user') { ?>
                    <li class="pc-h-item">
                        <a class="pc-head-link active arrow-none mr-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Dashboard.xin_my_account'); ?>" href="<?= site_url('erp/my-profile'); ?>">
                            <i data-feather="user"></i>
                        </a>
                    </li>
                    <li class="pc-h-item">
                        <a class="pc-head-link active arrow-none mr-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Main.xin_frontend_landing'); ?>" href="<?= site_url(''); ?>" target="_blank">
                            <i data-feather="layout"></i>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </div>
        <div class="ml-auto">
            <ul class="list-unstyled">
                <?php if (in_array('user_login', staff_role_resource()) || $user['user_role_id'] == '0') { ?>
                    <li class="pc-h-item">
                        <ul id="onlineUsers" class="list-unstyled d-flex align-items-center mb-0" style="padding-right: 12px;"></ul>
                        <style>
                            .avatar-wrapper {
                                position: relative;
                                display: inline-block;
                            }
                            .mobile-online-indicator {
                                position: absolute;
                                bottom: -2px;
                                right: -2px;
                                background: #fff;
                                border-radius: 50%;
                                width: 14px;
                                height: 14px;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                border: 1.5px solid var(--theme-sidebar, #fff);
                                box-shadow: 0 1px 3px rgba(0,0,0,0.15);
                                z-index: 12;
                            }
                            .mobile-online-indicator i {
                                font-size: 8px;
                                color: #2ecc71;
                            }
                            .pc-header .avatar-wrapper.is-mobile-only::after {
                                display: none !important;
                            }
                        </style>

                        <script>
                            const onlineUsersEl = document.getElementById("onlineUsers");

                            function getInitials(firstName, lastName) {
                                const first = (firstName || "").trim();
                                const last = (lastName || "").trim();
                                let initials = "";
                                if (first) initials += first[0].toUpperCase();
                                if (last) initials += last[0].toUpperCase();
                                return initials;
                            }

                            function onlineUsersList() {
                                fetch("<?= site_url("erp/user-status/api") ?>", {
                                        method: "GET"
                                    })
                                    .then(response => response.json())
                                    .then(json => {
                                        onlineUsersEl.innerHTML = "";

                                        json.forEach(item => {
                                            const now = Date.now() / 1000;
                                            const isWebOnline = item["last_activity_timestamp"] > now - 60;
                                            const isMobileOnline = item["last_mobile_activity_timestamp"] > now - 90;

                                            if ((isWebOnline || isMobileOnline) && item["user_id"] != "<?= $usession['sup_user_id'] ?>") {
                                                const imgContainerEl = document.createElement("li");
                                                const imgEl = document.createElement("img");
                                                const statusEl = document.createElement("span");

                                                imgContainerEl.className = "pc-h-item";
                                                imgContainerEl.style.position = "relative";
                                                imgContainerEl.style.marginRight = "4px"; // jarak normal
                                                imgContainerEl.style.zIndex = "1";

                                                const firstName = item["first_name"] || "";
                                                const lastName = item["last_name"] || "";
                                                const pfp = item["profile_photo"] || "";
                                                const fallbackUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(firstName + ' ' + lastName)}&background=random&color=fff&rounded=true`;

                                                if (!pfp || pfp === 'default.png' || pfp === 'default/perbaiki_profilmu2.jpg') {
                                                    imgEl.src = fallbackUrl;
                                                } else if (pfp.startsWith('http')) {
                                                    imgEl.src = pfp;
                                                } else {
                                                    imgEl.src = `<?= base_url() ?>/uploads/users/thumb/${pfp}`;
                                                    imgEl.onerror = function() {
                                                        if (!this.dataset.triedClients) {
                                                            this.dataset.triedClients = '1';
                                                            this.src = `<?= base_url() ?>/uploads/clients/thumb/${pfp}`;
                                                        } else if (!this.dataset.triedClientsOrig) {
                                                            this.dataset.triedClientsOrig = '1';
                                                            this.src = `<?= base_url() ?>/uploads/clients/${pfp}`;
                                                        } else {
                                                            this.onerror = null;
                                                            this.src = fallbackUrl;
                                                        }
                                                    };
                                                }

                                                imgEl.className = "user-avtar";
                                                imgEl.title = getInitials(firstName, lastName);
                                                imgEl.style.width = "35px";
                                                imgEl.style.height = "35px";
                                                imgEl.style.objectFit = "cover";
                                                imgEl.style.borderRadius = "50%";
                                                imgEl.style.border = "2px solid #fff";
                                                imgEl.style.boxShadow = "0 0 0 1px rgba(0,0,0,0.1)";

                                                statusEl.className = "ranking-badge";

                                                if (item["is_birthday"]) {
                                                    statusEl.innerHTML = "<span class='birthday-cake-badge'>&#127874;</span>";
                                                } else {
                                                    let ranking = item["activity_ranking"] ?? 5;
                                                    // ranking 1 = terbaik (5 bintang), ranking 5 = terendah (1 bintang)
                                                    let starCount = Math.max(1, 6 - ranking);
                                                    let stars = '';
                                                    // Arc offsets per jumlah bintang agar selalu simetris
                                                    const arcMap = {
                                                        1: [0],
                                                        2: [1, 1],
                                                        3: [1, 0, 1],
                                                        4: [1, 0, 0, 1],
                                                        5: [2, 1, 0, 1, 2]
                                                    };
                                                    const offsets = arcMap[starCount] || [0];
                                                    for (let s = 0; s < starCount; s++) {
                                                        stars += `<i class="fas fa-star" style="color:#f4c542;font-size:5px;margin:0 0.3px;position:relative;top:${offsets[s]}px;"></i>`;
                                                    }
                                                    statusEl.innerHTML = `<span class="star-row">${stars}</span>`;
                                                }

                                                // THE FIX: Wrap image and badge in a relative container
                                                const avatarWrapEl = document.createElement("div");
                                                avatarWrapEl.className = "avatar-wrapper";
                                                avatarWrapEl.appendChild(statusEl);
                                                avatarWrapEl.appendChild(imgEl);

                                                if (isMobileOnline) {
                                                    avatarWrapEl.classList.add("has-mobile-indicator");
                                                    if (!isWebOnline) {
                                                        avatarWrapEl.classList.add("is-mobile-only");
                                                    }
                                                    const mobileIndicator = document.createElement("div");
                                                    mobileIndicator.className = "mobile-online-indicator";
                                                    mobileIndicator.innerHTML = '<i class="fas fa-mobile-alt"></i>';
                                                    mobileIndicator.title = isWebOnline ? "Online via Web & Mobile" : "Online via Mobile";
                                                    avatarWrapEl.appendChild(mobileIndicator);
                                                }

                                                imgContainerEl.appendChild(avatarWrapEl);
                                                onlineUsersEl.appendChild(imgContainerEl);
                                            }
                                        })
                                    });

                                setTimeout(onlineUsersList, 30000);
                            }

                            onlineUsersList();
                        </script>
                    </li>
                <?php } ?>

                <li class="dropdown pc-h-item">
                    <a class="pc-head-link dropdown-toggle arrow-none mr-0" data-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
                        <?= $flg_icn; ?>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right pc-h-dropdown">
                        <?php foreach ($language as $lang): ?>
                            <a href="<?= site_url('erp/set-language/'); ?><?= $lang['language_code']; ?>" class="dropdown-item <?= ($lg_code == $lang['language_code']) ? 'active' : ''; ?>">
                                <img src="<?= base_url(); ?>/uploads/languages_flag/<?= $lang['language_flag']; ?>" width="16" height="11" />
                                <span><?= $lang['language_name']; ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </li>

                <?php 
                $is_superadmin_notif = false;
                if (isset($user)) {
                    if ($user['user_type'] === 'super_user' || $user['user_type'] === 'company' || $user['user_type'] === 'superadmin') {
                        $is_superadmin_notif = true;
                    } else if ($user['user_type'] === 'staff') {
                        $db = \Config\Database::connect();
                        $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRow();
                        if ($role && (strtolower($role->role_name) === 'super admin' || in_array('notif', staff_role_resource()))) {
                            $is_superadmin_notif = true;
                        }
                    }
                }
                if (in_array('notif', staff_role_resource()) || $is_superadmin_notif || $user['user_type'] === 'company' || $user['user_type'] === 'super_user' || $user['user_type'] === 'superadmin') { ?>
                    <li class="pc-h-item dropdown">
                        <a class="pc-head-link arrow-none mr-0 position-relative dropdown-toggle"
                            href="#"
                            id="ticketDropdown"
                            data-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false"
                            title="<?= lang('Main.xin_notifications'); ?>">

                            <i data-feather="bell"></i>
                            <span class="badge badge-danger badge-pill unread-badge" id="unreadTickets" style="display:none;"></span>
                        </a>

                        <div class="dropdown-menu dropdown-menu-right pc-h-dropdown dropdown-menu-notifications" aria-labelledby="ticketDropdown" style="min-width: 300px; max-width: 100vw; padding-bottom: 0;">
                            <h3 class="dropdown-header text-dark">🔔 Notifikasi</h3>

                            <div id="ticketList" class="list-group list-group-flush px-2 py-1" style="max-height: 300px; overflow-y: auto;">
                                <div class="px-3 py-2 text-muted small">Loading...</div>
                            </div>

                            <div class="dropdown-footer text-center border-top py-2">
                                <a href="<?= site_url('erp/notifications') ?>" class="text-primary">Lihat Semua</a>
                            </div>
                        </div>

                        <script>
                            let prevNotifUnreadCount = -1;
                            let lastNotifOpenTime = 0;
                            let isNotifLoading = false;

                            function playNotifBellSound() {
                                try {
                                    let audio = new Audio("<?= rtrim(base_url(), '/') ?>/assets/audio/vine-boom.mp3");
                                    audio.volume = 1;
                                    audio.play().catch(function(e) { console.log("Audio play blocked, needs user interaction:", e); });
                                } catch(e) { console.warn('Notif audio error:', e); }
                            }

                            function resetNotifBadgeToZero() {
                                const badge = document.getElementById("unreadTickets");
                                if (badge) {
                                    badge.innerText = '';
                                    badge.style.display = "none";
                                }
                                prevNotifUnreadCount = 0;
                            }

                            function markNotificationsRead() {
                                fetch('<?= site_url("erp/notifications/mark-read") ?>')
                                    .then(res => res.json())
                                    .then(data => {
                                        if (data && (data.status === 'success' || data.status === 'ok')) {
                                            resetNotifBadgeToZero();
                                        }
                                    })
                                    .catch(err => console.error('Mark read error:', err));
                            }

                            function onOpenNotifications() {
                                const now = Date.now();
                                if (now - lastNotifOpenTime < 600) return; // Debounce
                                lastNotifOpenTime = now;

                                // 1. Langsung sembunyikan badge seketika saat dropdown diklik / dibuka
                                resetNotifBadgeToZero();

                                // 2. Muat item dropdown
                                loadTicketDropdown();

                                // 3. Simpan status sudah dibaca di server database
                                markNotificationsRead();
                            }

                            function getUnreadTickets() {
                                const badge = document.getElementById("unreadTickets");
                                if (!badge) return;

                                fetch("<?= site_url('erp/notifications/count-unread') ?>") // notifikasi unread count
                                    .then(response => response.json())
                                    .then(data => {
                                        const count = data.count ?? 0;
                                        console.log('[NOTIF BELL] poll count=' + count + ' prev=' + prevNotifUnreadCount);

                                        if (prevNotifUnreadCount !== -1 && count > prevNotifUnreadCount) {
                                            console.log('[NOTIF BELL] naik! main suara...');
                                            playNotifBellSound();
                                        }
                                        prevNotifUnreadCount = count;

                                        if (count > 0) {
                                            badge.innerText = count;
                                            badge.classList.remove("badge-primary");
                                            badge.classList.add("badge-danger");
                                            badge.style.display = "inline-block";
                                        } else {
                                            badge.innerText = '';
                                            badge.style.display = "none";
                                        }
                                    })
                                    .catch(err => {
                                        console.error("[NOTIFICATIONS] Fetch error:", err);
                                    });

                                setTimeout(getUnreadTickets, 60000);
                            }

                            function loadTicketDropdown() {
                                const list = document.getElementById('ticketList');
                                if (!list) return;
                                if (isNotifLoading) return;
                                isNotifLoading = true;

                                list.innerHTML = '<div class="px-3 py-2 text-muted small text-center"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat notifikasi...</div>';

                                fetch("<?= site_url('erp/notifications/fetch') ?>")
                                    .then(r => {
                                        if (!r.ok) throw new Error('HTTP ' + r.status);
                                        return r.json();
                                    })
                                    .then(data => {
                                        isNotifLoading = false;
                                        list.innerHTML = '';
                                        if (!Array.isArray(data) || !data.length) {
                                            list.innerHTML = '<div class="px-3 py-2 text-muted small text-center">Tidak ada notifikasi.</div>';
                                            return;
                                        }
                                        const colorMap = {idea:'warning',todo:'success',jobdesk:'primary',task:'info',note:'secondary',system:'danger',staff_action:'warning'};
                                        data.forEach(n => {
                                            const color = colorMap[n.type] || 'secondary';
                                            const isUnread = n.unread !== false;
                                            const div = document.createElement('a');
                                            div.href = n.url || '#';
                                            div.className = 'list-group-item list-group-item-action px-3 py-2';
                                            div.style.cssText = 'border-left:3px solid var(--' + color + ');' + (isUnread ? 'background:rgba(99,102,241,0.05);' : '');
                                            div.innerHTML = `
                                                <div class="d-flex align-items-start">
                                                    <span style="font-size:18px;width:26px;flex-shrink:0;position:relative;">
                                                        ${n.icon || '🔔'}
                                                        ${isUnread ? '<span style="position:absolute;top:-2px;right:2px;width:7px;height:7px;background:#ef4444;border-radius:50%;border:1.5px solid #fff;"></span>' : ''}
                                                    </span>
                                                    <div style="flex:1;min-width:0;margin-left:6px;">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <strong style="font-size:12px;${isUnread ? '' : 'font-weight:500;color:#94a3b8;'}">${n.title || ''}</strong>
                                                            <small class="text-muted ml-1" style="font-size:10px;white-space:nowrap;">
                                                                ${n.date_label || ''}
                                                                <span style="color:${isUnread ? '#ef4444' : '#94a3b8'};font-weight:600;">· ${isUnread ? 'Baru' : 'Dibaca'}</span>
                                                            </small>
                                                        </div>
                                                        <p class="mb-0 text-muted" style="font-size:11px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:210px;">${n.message || ''}</p>
                                                    </div>
                                                </div>
                                            `;
                                            list.appendChild(div);
                                        });
                                    })
                                    .catch(err => {
                                        isNotifLoading = false;
                                        console.error("[NOTIFICATIONS] Fetch error:", err);
                                        list.innerHTML = '<div class="px-3 py-2 text-muted small text-center">Gagal memuat notifikasi.</div>';
                                    });
                            }

                            document.addEventListener("DOMContentLoaded", function() {
                                const ticketDropdown = document.getElementById("ticketDropdown");

                                if (ticketDropdown) {
                                    ticketDropdown.addEventListener("click", onOpenNotifications);
                                }

                                if (window.jQuery) {
                                    $(document).on("show.bs.dropdown", ".dropdown:has(#ticketDropdown)", onOpenNotifications);
                                }

                                // Start polling badge update
                                getUnreadTickets();
                            });
                        </script>
                    </li>
                <?php } ?>



                <?php if (in_array('coin', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                    <li class="pc-h-item">
                        <a class="pc-head-link arrow-none mr-0"
                            href="<?= site_url('erp/view_coins'); ?>"
                            title="Your Coins">
                            <i class="fas fa-coins text-white"></i>
                            <span class="ml-2 font-weight-bold text-white"><?= esc($userCoins) ?></span>
                        </a>
                    </li>
                <?php } ?>

                <?php if (in_array('complaint1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                    <li class="pc-h-item">
                        <a class="pc-head-link arrow-none mr-0"
                            href="<?= site_url('erp/creative-ideas'); ?>"
                            title="Your creative ideas">
                            <i class="fas fa-lightbulb text-white"></i>
                            <span class="ml-2 font-weight-bold text-white"><?= $approvedIdeasCount; ?></span>
                        </a>
                    </li>
                <?php } ?>



                <li class="dropdown pc-h-item">
                    <a class="pc-head-link dropdown-toggle arrow-none mr-0" data-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">

                        <div class="avatar-wrapper">
                            <img src="<?= $header_photo; ?>"
                                onerror="if(!this.dataset.triedOrig) { this.dataset.triedOrig = '1'; this.src = '<?= $header_photo_original ?>'; } else { this.onerror = null; this.src = '<?= $fallback_avatar ?>'; }"
                                alt="User Avatar" class="user-avtar rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">

                            <span class="ranking-badge">
                                <?php
                                if ($isMyBirthday) {
                                    // Show the cake if it's your birthday!
                                    echo '<span class="birthday-cake-badge">&#127874;</span>';
                                } else {
                                    // Otherwise, show the normal ranking stars
                                    $ranking = $user['activity_ranking'] ?? 5;
                                    // ranking 1 = terbaik (5 bintang), ranking 5 = terendah (1 bintang)
                                    $starCount = max(1, 6 - (int)$ranking);
                                    $stars = str_repeat('<i class="fas fa-star" style="color:#f4c542;font-size:7px;margin:0 0.5px;"></i>', $starCount);
                                    echo '<span class="star-row">' . $stars . '</span>';
                                }
                                ?>
                            </span>
                        </div>

                        <span>
                            <span class="user-name"><?= $user['first_name'] . ' ' . $user['last_name']; ?></span>
                            <span class="user-desc">
                                <?= $user['username'] ?>
                            </span>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right pc-h-dropdown">
                        <div class=" dropdown-header">
                            <h6 class="text-overflow m-0"><?= lang('Dashboard.xin_welcome'); ?></h6>
                        </div>
                        <a href="<?= site_url('erp/my-profile'); ?>" class="dropdown-item">
                            <i data-feather="user"></i>
                            <span><?= lang('Dashboard.xin_my_account'); ?></span>
                        </a>
                        <a href="<?= site_url('erp/system-logout') ?>" class="dropdown-item">
                            <i data-feather="power"></i>
                            <span><?= lang('Main.xin_logout'); ?></span>
                        </a>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</header>
<style>
    :root {
        --nav-btn-bg: rgba(100, 116, 139, 0.06);
        --nav-btn-hover-bg: rgba(100, 116, 139, 0.12);
        --nav-btn-text: #475569;
        --nav-border-color: rgba(100, 116, 139, 0.08);
        --nav-profile-bg: rgba(100, 116, 139, 0.04);
        --nav-profile-border: rgba(100, 116, 139, 0.08);
        --nav-shadow: 0 4px 20px -2px rgba(100, 116, 139, 0.05);

        /* Dropdown variables */
        --nav-dropdown-bg: #ffffff;
        --nav-dropdown-border: rgba(100, 116, 139, 0.08);
        --nav-dropdown-text: #475569;
        --nav-dropdown-hover-bg: rgba(79, 70, 229, 0.06);
        --nav-dropdown-hover-text: var(--theme-hover, #4f46e5);
    }
    
    /* Dark navbar class support */
    .pc-header.bg-dark,
    .pc-header.bg-primary {
        --nav-btn-bg: rgba(255, 255, 255, 0.08);
        --nav-btn-hover-bg: rgba(255, 255, 255, 0.15);
        --nav-btn-text: #ffffff;
        --nav-border-color: rgba(255, 255, 255, 0.08);
        --nav-profile-bg: rgba(255, 255, 255, 0.05);
        --nav-profile-border: rgba(255, 255, 255, 0.08);
        --nav-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.15);
    }

    /* Modern Glassmorphic Header styling */
    .pc-header {
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border-bottom: 1px solid var(--nav-border-color) !important;
        box-shadow: var(--nav-shadow) !important;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
    }

    /* Left Side: Styled Quick Access buttons */
    .pc-header .pc-mob-drp .pc-head-link {
        border-radius: 8px !important;
        background: var(--nav-btn-bg) !important;
        color: var(--nav-btn-text) !important;
        border: 1px solid var(--nav-border-color) !important;
        padding: 8px 14px !important;
        height: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
    }
    
    /* Left Side: Circular for icon-only buttons (Calendar, Settings, Reports) */
    .pc-header .pc-mob-drp .pc-head-link:not(:has(span)) {
        width: 38px !important;
        padding: 0 !important;
        border-radius: 50% !important;
    }

    .pc-header .pc-mob-drp .pc-head-link:hover {
        background: var(--nav-btn-hover-bg) !important;
        transform: translateY(-1.5px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.06);
    }

    /* Active page style for quick access buttons (High Contrast, Clean integration) */
    .pc-header .pc-head-link.active-page {
        background: rgba(100, 116, 139, 0.12) !important;
        color: #334155 !important;
        border-color: rgba(100, 116, 139, 0.22) !important;
        box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.04) !important;
    }
    
    .pc-header .pc-head-link.active-page i,
    .pc-header .pc-head-link.active-page svg,
    .pc-header .pc-head-link.active-page [data-feather] {
        opacity: 1 !important;
        color: #334155 !important;
        stroke: #334155 !important;
    }

    .pc-header.bg-dark .pc-head-link.active-page,
    .pc-header.bg-primary .pc-head-link.active-page {
        background: rgba(255, 255, 255, 0.18) !important;
        color: #ffffff !important;
        border-color: rgba(255, 255, 255, 0.3) !important;
        box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.1) !important;
    }

    .pc-header.bg-dark .pc-head-link.active-page i,
    .pc-header.bg-dark .pc-head-link.active-page svg,
    .pc-header.bg-dark .pc-head-link.active-page [data-feather],
    .pc-header.bg-primary .pc-head-link.active-page i,
    .pc-header.bg-primary .pc-head-link.active-page svg,
    .pc-header.bg-primary .pc-head-link.active-page [data-feather] {
        opacity: 1 !important;
        color: #ffffff !important;
        stroke: #ffffff !important;
    }

    /* Right Side: Clean, borderless items by default */
    .pc-header .ml-auto .pc-head-link {
        background: transparent !important;
        border: none !important;
        color: var(--nav-btn-text) !important;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: none !important;
        border-radius: 8px !important;
        padding: 6px 12px !important;
        height: 38px;
    }

    /* Right Side: Hover background for all links */
    .pc-header .ml-auto .pc-head-link:hover {
        background: var(--nav-btn-hover-bg) !important;
    }

    /* Right Side: Circular styling only for icon-only items (Language, Bell, Coins) */
    .pc-header .ml-auto .pc-h-item:not(:last-child) .pc-head-link:not(:has(span:not(.unread-badge))) {
        width: 38px !important;
        height: 38px !important;
        border-radius: 50% !important;
        padding: 0 !important;
    }

    /* Modern Premium Dropdown Container */
    .pc-header .dropdown-menu {
        background: var(--nav-dropdown-bg) !important;
        border: 1px solid var(--nav-dropdown-border) !important;
        border-radius: 14px !important;
        box-shadow: 0 12px 30px -4px rgba(0, 0, 0, 0.08), 0 4px 12px -2px rgba(0, 0, 0, 0.03) !important;
        overflow: hidden;
        padding: 8px !important;
        margin-top: 8px !important;
        
        /* Premium Scale/Fade entry animation */
        display: block !important;
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
        transform: scale(0.95) translateY(-10px);
        transition: opacity 0.22s cubic-bezier(0.4, 0, 0.2, 1), transform 0.22s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.22s !important;
    }

    .pc-header .dropdown.show .dropdown-menu,
    .pc-header .dropdown-menu.show {
        opacity: 1 !important;
        visibility: visible !important;
        pointer-events: auto !important;
        transform: scale(1) translateY(0) !important;
    }

    /* Dropdown Items styling */
    .pc-header .dropdown-menu .dropdown-item {
        border-radius: 8px !important;
        padding: 10px 14px !important;
        margin: 2px 0 !important;
        color: var(--nav-dropdown-text) !important;
        font-weight: 500 !important;
        font-size: 13.5px !important;
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        background: transparent !important;
        transition: all 0.15s ease-in-out !important;
        border: none !important;
    }

    .pc-header .dropdown-menu .dropdown-item:hover {
        background: var(--nav-dropdown-hover-bg) !important;
        color: var(--nav-dropdown-hover-text) !important;
    }

    /* Icon states inside dropdown items */
    .pc-header .dropdown-menu .dropdown-item i,
    .pc-header .dropdown-menu .dropdown-item svg,
    .pc-header .dropdown-menu .dropdown-item [data-feather] {
        margin-right: 0 !important;
        width: 16px !important;
        height: 16px !important;
        opacity: 0.7;
        color: var(--nav-dropdown-text) !important;
        stroke: var(--nav-dropdown-text) !important;
        transition: all 0.15s ease-in-out !important;
        fill: none !important;
    }

    .pc-header .dropdown-menu .dropdown-item:hover i,
    .pc-header .dropdown-menu .dropdown-item:hover svg,
    .pc-header .dropdown-menu .dropdown-item:hover [data-feather] {
        opacity: 1 !important;
        transform: scale(1.08) translateX(1px);
        color: var(--nav-dropdown-hover-text) !important;
        stroke: var(--nav-dropdown-hover-text) !important;
    }

    /* Dropdown Headers & Dividers styling */
    .pc-header .dropdown-menu .dropdown-header {
        font-size: 10px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.08em !important;
        font-weight: 700 !important;
        color: #94a3b8 !important;
        padding: 8px 14px 4px 14px !important;
        margin-bottom: 2px !important;
        background: transparent !important;
    }

    .pc-header .dropdown-menu .dropdown-divider {
        border-top: 1px solid rgba(100, 116, 139, 0.15) !important;
        margin: 8px 0 !important;
    }

    /* Active State for Dropdown Items (e.g. Current Page match) */
    .pc-header .dropdown-menu .dropdown-item.active {
        background: var(--nav-dropdown-hover-bg) !important;
        color: var(--nav-dropdown-hover-text) !important;
        font-weight: 600 !important;
    }

    .pc-header .dropdown-menu .dropdown-item.active i,
    .pc-header .dropdown-menu .dropdown-item.active svg,
    .pc-header .dropdown-menu .dropdown-item.active [data-feather] {
        opacity: 1 !important;
        color: var(--nav-dropdown-hover-text) !important;
        stroke: var(--nav-dropdown-hover-text) !important;
    }

    /* Profile Card specific layout */
    .pc-header .ml-auto .pc-h-item:last-child .pc-head-link {
        background: transparent !important;
        border: none !important;
        border-radius: 12px !important;
        padding: 6px 12px !important;
        height: 48px !important;
        gap: 10px;
        text-decoration: none;
        display: inline-flex !important;
        align-items: center;
        width: auto !important;
        box-shadow: none !important;
    }

    .pc-header .ml-auto .pc-h-item:last-child .pc-head-link:hover {
        background: var(--nav-btn-hover-bg) !important;
        transform: translateY(-1px);
    }

    .pc-header .ml-auto .pc-h-item:last-child .pc-head-link > span {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        line-height: 1.2;
    }

    .pc-header .ml-auto .pc-h-item:last-child .pc-head-link .user-name {
        font-size: 13.5px;
        font-weight: 600;
        color: var(--nav-btn-text);
        letter-spacing: -0.01em;
    }

    .pc-header .ml-auto .pc-h-item:last-child .pc-head-link .user-desc {
        font-size: 10.5px;
        color: var(--nav-btn-text);
        opacity: 0.65;
        font-weight: 400;
    }

    /* Online indicator badge for user avatar */
    .pc-header .avatar-wrapper {
        position: relative;
    }
    
    .pc-header .avatar-wrapper::after {
        content: "";
        position: absolute;
        bottom: 0;
        right: 0;
        width: 9.5px;
        height: 9.5px;
        background: #2ecc71;
        border: 1.5px solid var(--theme-sidebar, #fff);
        border-radius: 50%;
        box-shadow: 0 0 4px rgba(46, 204, 113, 0.4);
        z-index: 11;
        transition: border-color 0.2s ease;
    }

    /* Smooth transitions for all icons/elements inside header links */
    .pc-header .pc-head-link i,
    .pc-header .pc-head-link svg,
    .pc-header .pc-head-link img,
    .pc-header .pc-head-link [data-feather] {
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
    }

    /* Elegant, Subtle Micro-interactions on Hover (No Bouncing Loops) */
    
    /* 1. Lonceng Notifikasi: Soft tilt */
    .pc-header .pc-head-link:hover i[data-feather="bell"] {
        transform: rotate(15deg);
    }

    /* 2. Koin: Soft lift */
    .pc-header .pc-head-link:hover .fa-coins {
        transform: translateY(-2px);
    }

    /* 3. Ide Kreatif Lightbulb: Soft scale & glow */
    .pc-header .pc-h-item:hover .fa-lightbulb {
        transform: scale(1.1);
        filter: drop-shadow(0 0 4px rgba(255, 193, 7, 0.6));
    }

    /* 4. Settings Gear: Soft 45-degree rotation */
    .pc-header .pc-head-link:hover i[data-feather="settings"] {
        transform: rotate(45deg);
    }
    
    /* 5. Calendar icon: Soft lift */
    .pc-header .pc-head-link:hover i[data-feather="calendar"] {
        transform: translateY(-1.5px);
    }

    /* 6. Reports/Chart icon: Soft scale */
    .pc-header .pc-head-link:hover i[data-feather="pie-chart"] {
        transform: scale(1.1);
    }

    @media (max-width: 991px) {
        .pc-header .ml-auto .pc-h-item:last-child .pc-head-link > span {
            display: none !important;
        }
        .pc-header .ml-auto .pc-h-item:last-child .pc-head-link::after {
            display: none !important;
        }
        .pc-header .ml-auto .pc-h-item:last-child .pc-head-link {
            padding: 0 !important;
            width: 40px !important;
            height: 40px !important;
            border-radius: 50% !important;
            justify-content: center;
        }
    }

    /* RANKING STARS POSITIONING CSS */
    .avatar-wrapper {
        position: relative;
        display: inline-block;
        line-height: 1;
        margin-right: 0px;
    }

    .avatar-wrapper img.user-avtar {
        margin: 0 !important;
    }

    .ranking-badge {
        position: absolute;
        top: -11px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 10;
        pointer-events: none;
        display: flex;
        justify-content: center;
        align-items: flex-end;
        white-space: nowrap;
        width: 38px;
        overflow: visible;
    }

    .star-row {
        display: inline-flex;
        align-items: flex-end;
        gap: 0px;
        line-height: 1;
        position: relative;
        height: 10px;
    }

    .star-row .fas.fa-star {
        font-size: 5px !important;
        color: #f4c542;
        filter: drop-shadow(0 1px 1px rgba(0, 0, 0, 0.5));
        position: relative;
        display: inline-block;
    }

    .medal-icon {
        height: 9.5px;
        width: auto;
        display: block;
    }

    .birthday-cake-badge {
        font-size: 12px;
        line-height: 0;
        position: relative;
        top: 4px;
        display: inline-block;
        filter: drop-shadow(0px 1px 2px rgba(0, 0, 0, 0.6));
    }

    /* DROPDOWN CSS */
    .dropdown-notification {
        max-height: 300px;
        overflow-y: auto;
        overflow-x: hidden;
        white-space: normal;
        word-wrap: break-word;
        width: 350px;
        padding: 10px;
    }

    .notification-text {
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 300px;
        font-size: 14px;
    }

    .max-2-lines {
        display: -webkit-box !important;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: normal !important;
        word-break: break-word;
    }

    .unread-badge {
        position: absolute;
        top: 4px;
        right: 4px;
        font-size: 10px;
        font-weight: bold;
        padding: 2px 5px;
        line-height: 1;
        min-width: 16px;
        text-align: center;
        border-radius: 10px;
    }

    .dropdown-menu-notifications .list-group-item {
        white-space: normal;
        word-break: break-word;
    }

    .dropdown-menu-notifications .text-truncate {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    @media (max-width: 576px) {
        .dropdown-notification {
            max-height: 200px;
            width: 100vw;
            left: 0 !important;
            right: 0 !important;
            border-radius: 0;
        }

        .notification-text {
            white-space: normal;
            max-width: 100%;
        }

        .dropdown-menu-notifications {
            width: 100vw !important;
            left: 0 !important;
            right: 0 !important;
            border-radius: 0 !important;
        }
    }
</style>
<style>
    /* Sidebar hide/show */
    nav.pc-sidebar {
        transition: width 0.25s ease;
    }

    nav.pc-sidebar.xin-sidebar-hidden {
        width: 0 !important;
        min-width: 0 !important;
        overflow: hidden !important;
    }

    /* Konten melebar saat sidebar hide */
    .pc-container {
        transition: margin-left 0.25s ease;
    }

    .pc-header {
        transition: margin-left 0.25s ease;
    }

    /* Dropdown Apps selalu di atas tombol toggle */
    .pc-header .dropdown-menu,
    /* Apps dropdown scroll */
    #apps-dropdown-menu::-webkit-scrollbar { width: 4px; }
    #apps-dropdown-menu::-webkit-scrollbar-track { background: transparent; }
    #apps-dropdown-menu::-webkit-scrollbar-thumb { background: rgba(0,0,0,.18); border-radius: 4px; }
    #apps-dropdown-menu::-webkit-scrollbar-thumb:hover { background: rgba(0,0,0,.35); }
    /* End apps scroll */
    .pc-header .pc-h-dropdown {
        z-index: 1055 !important;
    }

    /* icon flip */
    #sidebar-toggle-icon {
        transition: transform 0.25s ease;
    }
</style>

<script>
    window.addEventListener('DOMContentLoaded', function() {
        var btn = document.getElementById('sidebar-toggle-btn');
        var showBtn = document.getElementById('sidebar-show-btn');
        var sidebar = document.getElementById('pc-sidebar');
        var container = document.querySelector('.pc-container');
        var header = document.querySelector('.pc-header');

        if (!sidebar) return;

        function applyCollapsed(collapsed) {
            if (collapsed) {
                sidebar.classList.add('xin-sidebar-hidden');
                if (showBtn) showBtn.style.display = 'flex';
                if (container) container.style.marginLeft = '0';
                if (header) header.style.marginLeft = '0';
            } else {
                sidebar.classList.remove('xin-sidebar-hidden');
                if (showBtn) showBtn.style.display = 'none';
                if (container) container.style.marginLeft = '';
                if (header) header.style.marginLeft = '';
            }
        }

        var saved = localStorage.getItem('xin_sidebar_hidden') === '1';
        applyCollapsed(saved);

        if (btn) {
            btn.addEventListener('click', function() {
                applyCollapsed(true);
                localStorage.setItem('xin_sidebar_hidden', '1');
            });
        }

        if (showBtn) {
            showBtn.addEventListener('click', function() {
                applyCollapsed(false);
                localStorage.setItem('xin_sidebar_hidden', '0');
            });
        }

        // Dynamic Dropdown & Navigation URL Highlighter
        var currentUrl = window.location.href.split('?')[0].split('#')[0].replace(/\/$/, "");
        
        // Match all dropdown items in the header (Apps, Profile, Language)
        var dropdownItems = document.querySelectorAll('.pc-header .dropdown-menu .dropdown-item');
        dropdownItems.forEach(function(item) {
            var itemUrl = item.href ? item.href.split('?')[0].split('#')[0].replace(/\/$/, "") : "";
            if (itemUrl && itemUrl !== window.location.origin) {
                if (currentUrl === itemUrl || currentUrl.startsWith(itemUrl + '/')) {
                    item.classList.add('active');
                }
            }
        });

        // Match quick-access navigation buttons (Calendar, Reports, Settings)
        var headLinks = document.querySelectorAll('.pc-header .pc-mob-drp .pc-head-link, .pc-header .ml-auto .pc-head-link');
        headLinks.forEach(function(link) {
            var rawHref = link.getAttribute('href');
            if (rawHref && rawHref !== '#' && rawHref !== 'javascript:void(0)' && !link.classList.contains('dropdown-toggle')) {
                var linkUrl = link.href ? link.href.split('?')[0].split('#')[0].replace(/\/$/, "") : "";
                if (linkUrl && linkUrl !== window.location.origin) {
                    if (currentUrl === linkUrl || currentUrl.startsWith(linkUrl + '/')) {
                        link.classList.add('active-page');
                    }
                }
            }
        });
    });
</script>