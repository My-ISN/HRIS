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

$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// --- [FIX] SMART PFP PATH FOR TOP RIGHT HEADER ---
$header_name = trim($user['first_name'] . ' ' . $user['last_name']);
$header_pfp_variable = trim($user['profile_photo'] ?? '');

// Dynamic fallback avatar
$fallback_avatar = 'https://ui-avatars.com/api/?name=' . urlencode($header_name) . '&background=random&color=fff&rounded=true';

if (empty($header_pfp_variable) || $header_pfp_variable === 'default.png' || $header_pfp_variable === 'default/perbaiki_profilmu2.jpg') {
    $header_photo = base_url('uploads/users/default.png');
    $header_photo_original = base_url('uploads/users/default.png');
} else if (stripos($header_pfp_variable, 'http') === 0) {
    $header_photo = $header_pfp_variable;
    $header_photo_original = $header_pfp_variable;
} else {
    // Determine folder type based on user role
    $is_customer = ($user['user_type'] === 'customer');
    $folder_thumb = $is_customer ? 'clients/thumb/' : 'users/thumb/';
    $folder_orig  = $is_customer ? 'clients/' : 'users/';

    // We create TWO paths. The thumb, and the original.
    $header_photo = base_url('uploads/' . $folder_thumb . $header_pfp_variable);
    $header_photo_original = base_url('uploads/' . $folder_orig . $header_pfp_variable);
}
// -------------------------------------------

$language = $LanguageModel->where('is_active', 1)->orderBy('language_id', 'ASC')->findAll();

// Get user ID from session
$userId = $usession["sup_user_id"];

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
    'report1', 'report2', 'report3', 'report4', 'report5', 
    'report6', 'report7', 'report8', 'report9', 'report10'
];
$has_report_access = count(array_intersect($staff_resources, $report_resources)) > 0;

?>

<script>
    const currentLanguage = "<?= $session->get('lang') ?? $xin_system['default_language']; ?>";
    console.log("Current Language:", currentLanguage);
</script>

<?php
$session_lang = $session->lang;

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

// Background color option
if ($user['user_type'] == 'super_user') {
    $bg_option = 'bg-dark';
} else if ($user['user_type'] == 'company' || $user['user_type'] == 'customer') {
    $bg_option = $xin_com_system['header_background'] == '' ? 'bg-dark' : $xin_com_system['header_background'];
} else {
    $bg_option = 'bg-dark';
}

// Setup modules
$setup_modules = unserialize($xin_com_system['setup_modules']);
?>

<header class="pc-header <?= $bg_option; ?>">
    <div class="header-wrapper">
        <?php if ($user['user_type'] == 'super_user' || $user['user_type'] == 'company' || $user['user_type'] == 'customer' || $user['user_type'] == 'staff') { ?>
            <div class="m-header d-flex align-items-center">
                <a href="<?= site_url('erp/desk'); ?>" class="b-brand">
                    <img src="<?= base_url(); ?>/uploads/logo/<?= $ci_erp_settings['logo']; ?>" alt="" class="logo logo-lg" height="40" width="138">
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
                        <div class="dropdown-menu pc-h-dropdown">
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
                                        setTimeout(refreshUndoneCount, 15000);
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
                                <a href="<?= site_url('erp/receivable-list'); ?>" class="dropdown-item">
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
                    <?php if (in_array('system_calendar', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                        <li class="pc-h-item">
                            <a class="pc-head-link active arrow-none mr-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Dashboard.xin_system_calendar'); ?>" href="<?= site_url('erp/system-calendar'); ?>">
                                <i data-feather="calendar"></i>
                            </a>
                        </li>
                    <?php } ?>
                    <?php if ($user['user_type'] == 'company' || $has_report_access): ?>
                        <li class="pc-h-item">
                            <a class="pc-head-link active arrow-none mr-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Dashboard.xin_system_reports'); ?>" href="<?= site_url('erp/system-reports'); ?>">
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

                <?php if (in_array('chat', staff_role_resource()) || in_array($user['user_type'], ['company', 'super_user'])) { ?>
                    <li class="dropdown pc-h-item">
                        <a class="pc-head-link active arrow-none mr-0" href="<?= site_url('erp/ai') ?>" title="AI Assistant">
                            <i data-feather="cpu"></i>
                        </a>
                    </li>
                <?php } ?>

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
                        <ul id="onlineUsers" class="list-unstyled d-flex align-items-center mb-0"></ul>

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
                                            if (item["last_activity_timestamp"] > (Date.now() / 1000) - 60 && item["user_id"] != "<?= $usession['sup_user_id'] ?>") {
                                                const imgContainerEl = document.createElement("li");
                                                const imgEl = document.createElement("img");
                                                const statusEl = document.createElement("span");

                                                imgContainerEl.className = "pc-h-item";
                                                imgContainerEl.style.position = "relative";
                                                imgContainerEl.style.marginRight = "2px"; // lebih mepet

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

                                                statusEl.className = "ranking-badge";

                                                if (item["is_birthday"]) {  
                                                    statusEl.innerHTML = "<span class='birthday-cake-badge'>&#127874;</span>";
                                                } else {
                                                    let ranking = item["activity_ranking"] ?? 5;
                                                    // ranking 1 = terbaik (5 bintang), ranking 5 = terendah (1 bintang)
                                                    let starCount = Math.max(1, 6 - ranking);
                                                    let stars = '';
                                                    for (let s = 0; s < starCount; s++) {
                                                        stars += '<i class="fas fa-star" style="color:#f4c542;font-size:7px;margin:0 0.5px;"></i>';
                                                    }
                                                    statusEl.innerHTML = `<span class="star-row">${stars}</span>`;
                                                }

                                                // THE FIX: Wrap image and badge in a relative container
                                                const avatarWrapEl = document.createElement("div");
                                                avatarWrapEl.className = "avatar-wrapper";
                                                avatarWrapEl.appendChild(statusEl);
                                                avatarWrapEl.appendChild(imgEl);
                                                
                                                imgContainerEl.appendChild(avatarWrapEl);
                                                onlineUsersEl.appendChild(imgContainerEl);
                                            }
                                        })
                                    });

                                setTimeout(onlineUsersList, 5000);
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
                            <a href="<?= site_url('erp/set-language/'); ?><?= $lang['language_code']; ?>" class="dropdown-item">
                                <img src="<?= base_url(); ?>/uploads/languages_flag/<?= $lang['language_flag']; ?>" width="16" height="11" />
                                <span><?= $lang['language_name']; ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </li>

                <?php if (in_array('notif', staff_role_resource())) { ?>
                    <li class="pc-h-item dropdown">
                        <a class="pc-head-link arrow-none mr-0 position-relative dropdown-toggle"
                            href="#"
                            id="ticketDropdown"
                            data-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false"
                            title="<?= lang('Dashboard.dashboard_helpdesk'); ?>">

                            <i data-feather="bell"></i>
                            <span class="badge badge-danger badge-pill unread-badge" id="unreadTickets"></span>
                        </a>

                        <div class="dropdown-menu dropdown-menu-right pc-h-dropdown dropdown-menu-notifications" aria-labelledby="ticketDropdown" style="min-width: 300px; max-width: 100vw; padding-bottom: 0;">
                            <h3 class="dropdown-header text-dark"><?= lang('Dashboard.dashboard_helpdesk'); ?></h3>

                            <div id="ticketList" class="list-group list-group-flush px-2 py-1" style="max-height: 300px; overflow-y: auto;">
                                <div class="px-3 py-2 text-muted small">Loading...</div>
                            </div>

                            <div class="dropdown-footer text-center border-top py-2">
                                <a href="<?= site_url('erp/notifications') ?>" class="text-primary">Lihat Semua</a>
                            </div>
                        </div>

                        <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                const ticketDropdown = document.getElementById("ticketDropdown");

                                ticketDropdown.addEventListener("click", function() {
                                    // Tandai notifikasi sudah dibaca
                                    fetch('<?= site_url("erp/notifications/mark-read") ?>')
                                        .then(res => res.json())
                                        .then(data => {
                                            if (data.status) {
                                                const badge = document.getElementById("unreadTickets");
                                                if (badge) badge.style.display = 'none';
                                            }
                                        })
                                        .catch(err => console.error('Mark read error:', err));

                                    // Load isi dropdown notifikasi
                                    loadTicketDropdown();
                                });

                                // Start polling badge update tiap 10 detik
                                getUnreadTickets();
                            });

                            function getUnreadTickets() {
                                const badge = document.getElementById("unreadTickets");
                                if (!badge) return;

                                fetch("<?= site_url('erp/notifications/count-unread') ?>") // notifikasi unread count
                                    .then(response => response.json())
                                    .then(data => {
                                        const count = data.count ?? 0;
                                        return fetch("<?= site_url('erp/notifications/total-count') ?>") // total notifikasi count
                                            .then(res => res.text())
                                            .then(total => {
                                                const totalCount = parseInt(total.trim()) || 0;

                                                badge.innerText = count;

                                                if (totalCount === 0) {
                                                    badge.style.display = "none";
                                                } else if (count === 0) {
                                                    badge.classList.remove("badge-danger");
                                                    badge.classList.add("badge-primary");
                                                    badge.style.display = "inline-block";
                                                } else {
                                                    badge.classList.remove("badge-primary");
                                                    badge.classList.add("badge-danger");
                                                    badge.style.display = "inline-block";
                                                }
                                            });
                                    })
                                    .catch(err => {
                                        console.error("[NOTIFICATIONS] Fetch error:", err);
                                    });

                                setTimeout(getUnreadTickets, 10000);
                            }

                            function loadTicketDropdown() {
                                fetch("<?= site_url('erp/notifications/fetch') ?>")
                                    .then(response => response.json())
                                    .then(data => {
                                        const list = document.getElementById("ticketList");
                                        list.innerHTML = "";

                                        if (data.length === 0) {
                                            list.innerHTML = '<div class="px-3 py-2 text-muted small">No notifications found.</div>';
                                            return;
                                        }

                                        data.forEach(notification => {
                                            const item = document.createElement("a");
                                            item.href = notification.viewUrl;
                                            item.className = "list-group-item list-group-item-action";
                                            item.innerHTML = `
                                                <div class="d-flex w-100 justify-content-between">
                                                    <h6 class="mb-1">${notification.subject}</h6>
                                                    <small>${notification.date}</small>
                                                </div>
                                                <div class="d-flex w-100 justify-content-between">
                                                    <p class="mb-1 mr-2 max-2-lines" style="max-width: 75%;">${notification.message}</p>
                                                    <span class="flex-shrink-0 ml-2 text-nowrap">${notification.priority}</span>
                                                </div>
                                                <span class="mb-1 text-truncate">#${notification.ticketCode}</span><br>
                                            `;
                                            list.appendChild(item);
                                        });
                                    })
                                    .catch(error => {
                                        console.error("Notification fetch failed:", error);
                                    });
                            }
                        </script>
                    </li>
                <?php } ?>

                <?php if (in_array('coin', staff_role_resource())) { ?>

                    <li class="pc-h-item dropdown">
                        <a class="pc-head-link arrow-none mr-0 position-relative dropdown-toggle"
                            href="#"
                            id="coinsDropdown"
                            data-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false"
                            title="Your Coins">

                            <i class="fas fa-coins"></i>
                        </a>

                        <div class="dropdown-menu dropdown-menu-right pc-h-dropdown" aria-labelledby="coinsDropdown" style="min-width: 130px; max-width: 100vw; padding-bottom: 0;">
                            <h6 class="dropdown-header text-dark">Your Coins</h6>
                            <div class="px-3 text-center">
                                <h5><?= esc($userCoins) ?> Coins</h5>
                            </div>
                        </div>
                    </li>
                <?php } ?>

                <?php if (in_array('complaint1', staff_role_resource()) || $user['user_type'] == 'company') { ?>
                    <li class="pc-h-item">
                        <a class="pc-head-link arrow-none mr-0"
                            href="#"
                            title="Your creative ideas"
                            style="cursor: default;">
                            <i class="fas fa-lightbulb text-warning"></i>
                            <span class="ml-2 font-weight-bold"><?= $approvedIdeasCount; ?></span>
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
    /* RANKING STARS POSITIONING CSS */
    .avatar-wrapper {
        position: relative;
        display: inline-block;
        line-height: 1;
        margin-right: 4px;
    }
    
    .avatar-wrapper img.user-avtar {
        margin: 0 !important;
    }

    .ranking-badge {
        position: absolute;
        top: -10px; 
        left: 50%;
        transform: translateX(-50%);
        z-index: 10;
        pointer-events: none;
        display: flex; 
        justify-content: center;
        align-items: center;
        white-space: nowrap; /* penting: agar 5 bintang tidak wrap */
    }

    .star-row {
        display: inline-flex;
        align-items: center;
        gap: 0.5px;
        line-height: 1;
    }

    .star-row .fas.fa-star {
        font-size: 7px !important;
        color: #f4c542;
        /* drop shadow biar keliatan di background gelap */
        filter: drop-shadow(0 1px 1px rgba(0,0,0,0.5));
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
        filter: drop-shadow(0px 1px 2px rgba(0,0,0,0.6)); 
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
/* icon flip */
#sidebar-toggle-icon {
    transition: transform 0.25s ease;
}
</style>

<script>
window.addEventListener('DOMContentLoaded', function() {
    var btn     = document.getElementById('sidebar-toggle-btn');
    var sidebar = document.getElementById('pc-sidebar');
    var container = document.querySelector('.pc-container');
    var header    = document.querySelector('.pc-header');

    if (!btn || !sidebar) return;

    // Deteksi lebar sidebar dari CSS tema
    var sidebarWidth = sidebar.offsetWidth || 280;

    // Set posisi awal tombol
    btn.style.left = sidebarWidth + 'px';

    function applyCollapsed(collapsed) {
        if (collapsed) {
            sidebar.classList.add('xin-sidebar-hidden');
            btn.style.left = '0px';
            btn.title = 'Tampilkan Sidebar';
            // Rotate icon → kanan
            document.getElementById('sidebar-toggle-icon').style.transform = 'rotate(180deg)';
            // Paksa konten melebar
            if (container) container.style.marginLeft = '0';
            if (header)    header.style.marginLeft    = '0';
        } else {
            sidebar.classList.remove('xin-sidebar-hidden');
            btn.style.left = sidebarWidth + 'px';
            btn.title = 'Sembunyikan Sidebar';
            document.getElementById('sidebar-toggle-icon').style.transform = 'rotate(0deg)';
            if (container) container.style.marginLeft = '';
            if (header)    header.style.marginLeft    = '';
        }
    }

    // Restore state
    var saved = localStorage.getItem('xin_sidebar_hidden') === '1';
    applyCollapsed(saved);

    btn.addEventListener('click', function() {
        var isHidden = !sidebar.classList.contains('xin-sidebar-hidden');
        applyCollapsed(isHidden);
        localStorage.setItem('xin_sidebar_hidden', isHidden ? '1' : '0');
    });

    // Update posisi tombol saat window resize
    window.addEventListener('resize', function() {
        if (!sidebar.classList.contains('xin-sidebar-hidden')) {
            btn.style.left = sidebar.offsetWidth + 'px';
        }
    });
});
</script>
