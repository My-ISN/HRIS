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
    const currentLanguage = "<?= $session->get('lang') ?? $xin_system['default_language']; ?>";
    console.log("Current Language:", currentLanguage);
</script>

<?php
$session_lang = $session->get('lang');

if (!empty($session_lang)) {
    $lang_code = $LanguageModel->where('language_code', $session_lang)->first();
    $flg_icn = '<img src="' . base_url() . '/uploads/languages_flag/' . $lang_code['language_flag'] . '">';
    $lg_code = $session_lang;
} elseif ($xin_system['default_language'] != '') {
    $lg_code = $xin_system['default_language'];
    $lang_code = $LanguageModel->where('language_code', $xin_system['default_language'])->first();
    $flg_icn = '<img src="' . base_url() . '/uploads/languages_flag/' . $lang_code['language_flag'] . '">';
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
            <div class="m-header d-flex align-items-center mr-3">
                <a href="<?= site_url('erp/desk'); ?>" class="b-brand d-inline-flex align-items-center">
                    <img src="<?= base_url(); ?>/uploads/logo/<?= $ci_erp_settings['logo']; ?>" alt="ISN Connect" class="logo logo-lg header-brand-logo">
                </a>
            </div>
        <?php } ?>
        <div class="mr-auto pc-mob-drp">
            <ul class="list-unstyled">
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

                            <div class="dropdown-footer d-flex justify-content-between align-items-center border-top px-3 py-2" style="background: #f8fafc;">
                                <a href="javascript:void(0);" onclick="markAllNotificationsAsRead(event);" class="text-secondary small font-weight-bold" style="text-decoration:none;" title="Tandai semua notifikasi sudah dibaca">
                                    <i class="feather icon-check-circle mr-1 text-success"></i>Baca Semua
                                </a>
                                <a href="<?= site_url('erp/notifications') ?>" class="text-primary small font-weight-bold" style="text-decoration:none;">
                                    Lihat Semua <i class="feather icon-arrow-right ml-1"></i>
                                </a>
                            </div>
                        </div>

                        <script>
                            let prevNotifUnreadCount = -1;
                            let lastNotifOpenTime = 0;
                            let isNotifLoading = false;
                            let notifPollTimer = null;
                            let isFetchingNotifCount = false;
                            const NOTIF_ACTIVE_INTERVAL = 5000;  // 5 detik saat tab aktif (realtime)
                            const NOTIF_IDLE_INTERVAL   = 15000; // 15 detik saat tab di background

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

                            function scheduleNextNotifPoll(customDelay) {
                                clearTimeout(notifPollTimer);
                                const delay = customDelay || (document.hidden ? NOTIF_IDLE_INTERVAL : NOTIF_ACTIVE_INTERVAL);
                                notifPollTimer = setTimeout(getUnreadTickets, delay);
                            }

                            function markAllNotificationsAsRead(e) {
                                if (e) {
                                    e.preventDefault();
                                    e.stopPropagation();
                                }
                                const btn = e ? e.currentTarget : null;
                                if (btn) {
                                    btn.style.pointerEvents = 'none';
                                    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1 text-primary"></i>Menandai...';
                                }

                                fetch('<?= site_url("erp/notifications/mark-read") ?>')
                                    .then(res => res.json())
                                    .then(data => {
                                        resetNotifBadgeToZero();

                                        const list = document.getElementById('ticketList');
                                        if (list) {
                                            list.querySelectorAll('.list-group-item').forEach(el => {
                                                el.style.background = '';
                                                const dot = el.querySelector('span[style*="background:#ef4444"]');
                                                if (dot) dot.remove();
                                                const statusSpan = el.querySelector('span[style*="font-weight:600"]');
                                                if (statusSpan) {
                                                    statusSpan.style.color = '#94a3b8';
                                                    statusSpan.textContent = '· Dibaca';
                                                }
                                                const titleEl = el.querySelector('strong');
                                                if (titleEl) {
                                                    titleEl.style.fontWeight = '500';
                                                    titleEl.style.color = '#94a3b8';
                                                }
                                            });
                                        }

                                        if (typeof toastr !== 'undefined') {
                                            toastr.success('Semua notifikasi ditandai sudah dibaca');
                                        }
                                    })
                                    .catch(err => {
                                        console.error('Mark all read error:', err);
                                        if (typeof toastr !== 'undefined') {
                                            toastr.error('Gagal menandai notifikasi');
                                        }
                                    })
                                    .finally(() => {
                                        if (btn) {
                                            btn.style.pointerEvents = 'auto';
                                            btn.innerHTML = '<i class="feather icon-check-circle mr-1 text-success"></i>Baca Semua';
                                        }
                                    });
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

                                // Muat item dropdown (badge tetap dipertahankan sampai user klik Baca Semua atau klik item)
                                loadTicketDropdown();
                            }

                            function markSingleNotif(hash, url) {
                                if (hash) {
                                    if (navigator.sendBeacon) {
                                        navigator.sendBeacon("<?= site_url('erp/notifications/mark_single_read') ?>?hash=" + encodeURIComponent(hash));
                                    } else {
                                        fetch("<?= site_url('erp/notifications/mark_single_read') ?>?hash=" + encodeURIComponent(hash));
                                    }
                                }
                                if (url && url !== '#') {
                                    window.location.href = url;
                                }
                            }

                            function getUnreadTickets() {
                                const badge = document.getElementById("unreadTickets");
                                if (!badge) return;
                                if (isFetchingNotifCount) return;
                                isFetchingNotifCount = true;

                                fetch("<?= site_url('erp/notifications/count-unread') ?>?_=" + Date.now())
                                    .then(response => {
                                        if (!response.ok) throw new Error('HTTP ' + response.status);
                                        return response.json();
                                    })
                                    .then(data => {
                                        const count = data.count ?? 0;

                                        if (prevNotifUnreadCount !== -1 && count > prevNotifUnreadCount) {
                                            playNotifBellSound();
                                            badge.classList.remove("badge-pulse");
                                            void badge.offsetWidth;
                                            badge.classList.add("badge-pulse");
                                        }
                                        prevNotifUnreadCount = count;

                                        if (count > 0) {
                                            badge.innerText = count > 99 ? '99+' : count;
                                            badge.classList.remove("badge-primary");
                                            badge.classList.add("badge-danger");
                                            badge.style.display = "inline-block";
                                        } else {
                                            badge.innerText = '';
                                            badge.style.display = "none";
                                        }
                                    })
                                    .catch(err => {
                                        // Network error silently caught
                                    })
                                    .finally(() => {
                                        isFetchingNotifCount = false;
                                        scheduleNextNotifPoll();
                                    });
                            }

                            function loadTicketDropdown() {
                                const list = document.getElementById('ticketList');
                                if (!list) return;
                                if (isNotifLoading) return;
                                isNotifLoading = true;

                                list.innerHTML = '<div class="px-3 py-2 text-muted small text-center"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat notifikasi...</div>';

                                fetch("<?= site_url('erp/notifications/fetch') ?>?_=" + Date.now())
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
                                            div.onclick = function(e) {
                                                if (isUnread && n.hash) {
                                                    markSingleNotif(n.hash, null);
                                                }
                                            };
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

                            function initNotifSystem() {
                                const ticketDropdown = document.getElementById("ticketDropdown");

                                if (ticketDropdown) {
                                    ticketDropdown.addEventListener("click", onOpenNotifications);
                                }

                                if (window.jQuery) {
                                    $(document).on("show.bs.dropdown", ".dropdown:has(#ticketDropdown)", onOpenNotifications);

                                    // Auto-refresh badge setelah request AJAX selesai di aplikasi (misal setelah aksi/submit)
                                    $(document).ajaxComplete(function(event, xhr, settings) {
                                        if (settings && settings.url && !settings.url.includes('erp/notifications/')) {
                                            setTimeout(getUnreadTickets, 800);
                                        }
                                    });
                                }

                                // Auto-refresh seketika saat user kembali fokus / melihat tab HRIS tanpa perlu refresh
                                document.addEventListener("visibilitychange", function() {
                                    if (!document.hidden) {
                                        getUnreadTickets();
                                    }
                                });
                                window.addEventListener("focus", function() {
                                    getUnreadTickets();
                                });

                                // Jalankan polling langsung
                                getUnreadTickets();
                            }

                            // Helper global agar bisa dipanggil langsung dari modul lain jika ada event baru
                            window.refreshNotificationBadge = getUnreadTickets;

                            if (document.readyState === "loading") {
                                document.addEventListener("DOMContentLoaded", initNotifSystem);
                            } else {
                                initNotifSystem();
                            }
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

    /* BRAND LOGO ISN CONNECT DI HEADER */
    .pc-header .m-header {
        height: 70px;
        display: flex;
        align-items: center;
        margin-right: 18px;
    }
    .pc-header .m-header .b-brand {
        display: inline-flex;
        align-items: center;
        text-decoration: none;
    }
    .pc-header .m-header .b-brand .logo-lg,
    .pc-header .header-brand-logo {
        height: 50px !important;
        max-height: 50px !important;
        width: auto !important;
        max-width: 220px !important;
        object-fit: contain;
        display: block;
        transition: transform 0.2s ease;
    }
    .pc-header .m-header .b-brand:hover .logo-lg,
    .pc-header .m-header .b-brand:hover .header-brand-logo {
        transform: scale(1.03);
    }
    @media (max-width: 991px) {
        .pc-header .m-header .b-brand .logo-lg,
        .pc-header .header-brand-logo {
            height: 38px !important;
            max-height: 38px !important;
            max-width: 150px !important;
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
        transition: transform 0.2s ease, background-color 0.2s ease;
    }

    .unread-badge.badge-pulse {
        animation: notifBadgePulse 1.2s ease-in-out infinite;
    }

    @keyframes notifBadgePulse {
        0% {
            transform: scale(1);
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
        }
        50% {
            transform: scale(1.18);
            box-shadow: 0 0 0 6px rgba(239, 68, 68, 0);
        }
        100% {
            transform: scale(1);
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
        }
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