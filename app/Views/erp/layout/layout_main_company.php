<?php

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\ConstantsModel;

$SystemModel = new SystemModel();
$UserRolesModel = new RolesModel();
$UsersModel = new UsersModel();
$ConstantsModel = new ConstantsModel();

$xin_system = $SystemModel->where('setting_id', 1)->first();
$role_user = $UserRolesModel->where('role_id', 1)->first();

$session = \Config\Services::session();
$router = service('router');

$username = $session->get('sup_username');
$user_id = $username['sup_user_id'];
$user_info = $UsersModel->where('user_id', $user_id)->first();
$company_types = $ConstantsModel->where('type', 'company_type')->orderBy('constants_id', 'ASC')->findAll();

// --- THE EXACT PATH FIX FOR BREADCRUMB HEADER ---
$name = $user_info['first_name'] . ' ' . $user_info['last_name'];
$pfp_variable = trim($user_info['profile_photo']); 
$fallback_avatar = 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random&color=fff&rounded=true';

if (empty($pfp_variable) || $pfp_variable === 'default.png' || $pfp_variable === 'default/perbaiki_profilmu2.jpg') {
    $header_photo = $fallback_avatar;
} else if (stripos($pfp_variable, 'http') === 0) {
    $header_photo = $pfp_variable;
} else {
    // Dynamically check folder locations (clients vs users) and thumb vs original
    $is_customer = ($user_info['user_type'] === 'customer');
    $folder_thumb = $is_customer ? 'clients/thumb/' : 'users/thumb/';
    $folder_orig  = $is_customer ? 'clients/' : 'users/';

    if (file_exists(FCPATH . 'uploads/' . $folder_thumb . $pfp_variable)) {
        $header_photo = base_url('uploads/' . $folder_thumb . $pfp_variable);
    } else if (file_exists(FCPATH . 'uploads/' . $folder_orig . $pfp_variable)) {
        $header_photo = base_url('uploads/' . $folder_orig . $pfp_variable);
    } else {
        $header_photo = $fallback_avatar;
    }
}
// ------------------------------------------------
?>
<?php if (isset($path_url) && $path_url === 'ai_chat'): ?>
  <script src="<?= base_url('module_scripts/ai_chat.js') ?>"></script>
<?php endif; ?>

<?= view('default/htmlheader'); ?>

<body class="modern-layout ">
<?php
// ── PREVIEW MODE BANNER ─────────────────────────────────────────
// Cek dari session CI4 (set oleh preview_enter)
$_preview = $session->get('preview_mode');

// Jika session preview hilang tapi cookie preview masih ada → restore dari file
if (empty($_preview['active']) && !empty($_COOKIE['ci_preview_id'])) {
    $_prev_id    = preg_replace('/[^a-f0-9]/', '', $_COOKIE['ci_preview_id']);
    $_prev_cache = WRITEPATH . 'cache/preview_sess_' . $_prev_id . '.json';
    if (file_exists($_prev_cache)) {
        $_pdata = json_decode(file_get_contents($_prev_cache), true);
        if (!empty($_pdata['active']) && time() < $_pdata['expires_at']) {
            // Restore session preview
            $session->set('sup_username', [
                'sup_user_id'  => $_pdata['sup_user_id'],
                'sup_username' => $_pdata['sup_username'],
                'sup_email'    => $_pdata['sup_email'],
            ]);
            $session->set('sup_user_id', [
                'sup_user_id'  => $_pdata['sup_user_id'],
                'sup_username' => $_pdata['sup_username'],
                'sup_email'    => $_pdata['sup_email'],
            ]);
            $session->set('preview_mode', [
                'active'           => true,
                'role_name'        => $_pdata['role_name'],
                'role_id'          => $_pdata['role_id'],
                'user_id'          => $_pdata['user_id'],
                'original_role_id' => $_pdata['original_role_id'],
                'preview_id'       => $_prev_id,
            ]);
            $_preview = $session->get('preview_mode');
        }
    }
}

if (!empty($_preview['active'])):
    // Auto-restore jika expired
    if (time() > ($_preview['expires_at'] ?? 0)) {
        $UsersModel->update($_preview['user_id'], ['user_role_id' => $_preview['original_role_id']]);
        $session->remove('preview_mode');
        setcookie('ci_preview_id', '', time() - 3600, '/');
    }
?>
<div id="preview-mode-banner" style="position:fixed;top:0;left:0;right:0;z-index:999999;background:linear-gradient(90deg,#7c3aed,#4f46e5);color:#fff;padding:0;height:44px;display:flex;align-items:center;justify-content:space-between;box-shadow:0 2px 12px rgba(79,70,229,0.5);font-family:sans-serif">
  <div style="display:flex;align-items:center;padding-left:16px;gap:10px">
    <span style="font-size:18px">👁️</span>
    <strong style="font-size:13px">MODE PREVIEW</strong>
    <span style="background:rgba(255,255,255,0.2);border-radius:20px;padding:2px 12px;font-size:12px;font-weight:600">
      Role: <?= htmlspecialchars($_preview['role_name']) ?>
    </span>
    <span style="font-size:11px;opacity:0.8">— Anda melihat tampilan sebagai staff dengan role ini</span>
  </div>
  <div style="padding-right:16px">
    <a href="<?= site_url('erp/roles/preview_exit') ?>"
       style="background:#ef4444;color:#fff;border:none;border-radius:6px;padding:6px 16px;font-size:12px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block"
       onclick="return confirm('Keluar dari mode preview? Tampilan akan kembali normal.')">
      ✕ Keluar Preview
    </a>
  </div>
</div>
<style>
  /* Geser seluruh halaman ke bawah agar tidak tertutup banner */
  body.modern-layout { padding-top: 44px !important; }
  .pc-sidebar { top: 44px !important; }
  .pc-header  { top: 44px !important; }
</style>
<?php endif; ?>
  <div class="loader-bg">
    <div class="loader-track">
      <div class="loader-fill"></div>
    </div>
  </div>
  <div class="pc-mob-header pc-header">
    <div class="pcm-logo"> <img src="<?= base_url(); ?>/uploads/logo/<?= $xin_system['logo']; ?>" alt="" class="logo logo-lg"> </div>
    <div class="pcm-toolbar"> <a href="#!" class="pc-head-link" id="mobile-collapse">
        <div class="hamburger hamburger--arrowturn">
          <div class="hamburger-box">
            <div class="hamburger-inner"></div>
          </div>
        </div>
      </a> <a href="#!" class="pc-head-link" id="headerdrp-collapse"> <i data-feather="align-right"></i> </a> <a href="#!" class="pc-head-link" id="header-collapse"> <i data-feather="more-vertical"></i> </a> </div>
  </div>
  <nav class="pc-sidebar light-sidebar" id="pc-sidebar">
    <div class="navbar-wrapper">
      <div class="navbar-content">
        <?= view('default/left_menu') ?>
      </div>
    </div>
  </nav>

  <!-- Tombol tampilkan sidebar (muncul hanya saat sidebar hidden) -->
  <button id="sidebar-show-btn"
    style="position:fixed;top:160px;left:0;z-index:1000;width:22px;height:48px;border-radius:0 8px 8px 0;background:#e8eaf6;border:1.5px solid #9fa8da;border-left:none;box-shadow:3px 0 10px rgba(0,0,0,0.2);display:none;align-items:center;justify-content:center;cursor:pointer;color:#3949ab;padding:0;"
    onmouseover="this.style.background='#c5cae9'"
    onmouseout="this.style.background='#e8eaf6'"
    title="Tampilkan Sidebar">
    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
      <polyline points="9 18 15 12 9 6"></polyline>
    </svg>
  </button>

  <?= view('default/header') ?>
  <div class="pc-container">
    <div class="pcoded-content">
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-6">
              <ul class="breadcrumb">

                <?php if ($router->controllerName() == '\App\Controllers\Erp\Dashboard') { ?>
                  <li class="breadcrumb-item">
                    <div class="align-middle">
                      <img src="<?= $header_photo; ?>" onerror="this.onerror=null; this.src='<?= $fallback_avatar ?>';" alt="user image" class="img-radius wid-40 align-top m-r-15" style="height:40px; width:40px; object-fit:cover; border-radius:50%;">
                      <div class="d-inline-block">
                        <a href="<?= site_url('erp/my-profile'); ?>">
                          <h6><?= $name; ?>
                            <p class="text-muted m-b-0">@<?= $user_info['username']; ?></p>
                          </h6>
                        </a>
                      </div>
                    </div>
                  </li>
                <?php } else { ?>
                  <li class="breadcrumb-item"><a href="<?= site_url('erp/desk') ?>">
                      <?= lang('Dashboard.dashboard_title'); ?>
                    </a></li>
                  <li class="breadcrumb-item">
                    <?= isset($breadcrumbs) ? $breadcrumbs : ''; ?>
                  </li>
                <?php } ?>
              </ul>
            </div>
            <!-- WIDGETS: EMPLOYEE SEARCH + QUICK ACCESS -->
            <div class="col d-flex align-items-center justify-content-end" style="gap:8px;padding-right:8px;">
              <?= view('default/employee_search', ['user_info' => $user_info]) ?>
              <?= view('default/quick_access', ['user_info' => $user_info]) ?>
            </div>
            <?php 
            $can_profile_completeness = ($user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user' || in_array("profile_completeness", staff_role_resource()));
            if (!$can_profile_completeness && !empty($user_info['user_role_id'])) {
                $RolesModel = new \App\Models\RolesModel();
                $role_row = $RolesModel->where('role_id', $user_info['user_role_id'])->first();
                if ($role_row && ((string)($role_row['role_access'] ?? '') === '1' || stripos($role_row['role_name'] ?? '', 'super admin') !== false || stripos($role_row['role_name'] ?? '', 'superadmin') !== false)) {
                    $can_profile_completeness = true;
                }
            }
            if ($can_profile_completeness) { ?>
              <?php $profile_completeness = dashboard_profile_completeness(); ?>
              <div class="col-md-4 text-md-rdight">
                <div class="row align-items-center">
                  <div class="col-auto dropdown"> <a class="pc-head-link dropdown-toggle arrow-none mr-0" data-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
                      <h6 class="m-b-0 dropdown-toggle">
                        <?= lang('Dashboard.dashboard_profile_complete'); ?>
                      </h6>
                    </a>
                    <div class="dropdown-menu dropdown-menu-center"> <a href="<?= site_url('erp/departments-list') ?>" class="dropdown-item"> <i data-feather="align-justify"></i> <span>
                          <?= lang('Dashboard.left_department'); ?>
                          <i data-feather="check-circle" <?php if ($profile_completeness['departments'] == 1): ?>class="text-success" <?php endif; ?>></i></span> </a> <a href="<?= site_url('erp/designation-list') ?>" class="dropdown-item"> <i data-feather="list"></i> <span>
                          <?= lang('Dashboard.left_designation'); ?>
                          <i data-feather="check-circle" <?php if ($profile_completeness['designations'] == 1): ?>class="text-success" <?php endif; ?>></i></span> </a> <a href="<?= site_url('erp/set-roles') ?>" class="dropdown-item"> <i data-feather="unlock"></i> <span>
                          <?= lang('Dashboard.left_set_roles'); ?>
                          <i data-feather="check-circle" <?php if ($profile_completeness['roles'] == 1): ?>class="text-success" <?php endif; ?>></i></span> </a> <a href="<?= site_url('erp/office-shifts') ?>" class="dropdown-item"> <i data-feather="clock"></i> <span>
                          <?= lang('Employees.xin_employee_office_shifts'); ?>
                          <i data-feather="check-circle" <?php if ($profile_completeness['office_shifts'] == 1): ?>class="text-success" <?php endif; ?>></i></span> </a> <a href="<?= site_url('erp/competencies') ?>" class="dropdown-item"> <i data-feather="list"></i> <span>
                          <?= lang('Performance.xin_competencies'); ?>
                          <i data-feather="check-circle" <?php if ($profile_completeness['competencies'] == 1): ?>class="text-success" <?php endif; ?>></i></span> </a>
                      <div class="dropdown-divider"></div>
                      <a class="dropdown-item" target="_blank" href="https://www.youtube.com/watch?v=L8XbI9aJOXk"><i data-feather="help-circle"></i>
                        <?= lang('Membership.xin_need_more_help'); ?>
                      </a>
                    </div>
                  </div>
                  <div class="col">
                    <div class="progress" style="height:8px">
                      <div class="progress-bar bg-success" style="width:<?= $profile_completeness['percent']; ?>%"></div>
                    </div>
                  </div>
                  <div class="col-auto">
                    <h6 class="m-b-0">
                      <?= $profile_completeness['percent']; ?>
                      %</h6>
                  </div>
                </div>
              </div>
              <?php $colval = '2'; ?>
            <?php } else { ?>
              <?php $colval = '6'; ?>
            <?php } ?>
          </div>
        </div>
      </div>
      <?= isset($subview) ? $subview : ''; ?>
      </div>
  </div>
  </div>
  <?= view('default/footer') ?>
  <?php if (isset($path_url) && $path_url === 'ai_chat'): ?>
    <script src="<?= base_url('module_scripts/ai_chat.js') ?>"></script>
  <?php endif; ?>

  <!-- Modal Container for AJAX Views -->
  <div class="modal fade view-modal-data" id="ajax_view_modal_root" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content" id="ajax_view_modal">
        <!-- Content will be loaded via AJAX -->
      </div>
    </div>
  </div>

  <?= view('default/htmlfooter') ?>
<!-- CHAT BTN OVERRIDE: kecil + draggable -->
<style>
#chat-toggle-btn {
  width: 40px !important;
  height: 40px !important;
  font-size: 15px !important;
  cursor: grab !important;
  min-width: unset !important;
}
#chat-toggle-btn:active { cursor: grabbing !important; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var btn = document.getElementById('chat-toggle-btn');
  if (!btn) return;
  var dragging=false, moved=false, sx, sy, sr, sb;
  btn.addEventListener('mousedown', function(e) {
    if (e.button !== 0) return;
    dragging=true; moved=false;
    var r = btn.getBoundingClientRect();
    sx=e.clientX; sy=e.clientY;
    sr=window.innerWidth-r.right; sb=window.innerHeight-r.bottom;
    e.preventDefault();
  });
  document.addEventListener('mousemove', function(e) {
    if (!dragging) return;
    var dx=e.clientX-sx, dy=e.clientY-sy;
    if (Math.abs(dx)>3||Math.abs(dy)>3) moved=true;
    btn.style.right  = Math.max(8,Math.min(window.innerWidth-48, sr-dx))+'px';
    btn.style.bottom = Math.max(8,Math.min(window.innerHeight-48,sb+dy))+'px';
    localStorage.setItem('cbr', parseFloat(btn.style.right));
    localStorage.setItem('cbb', parseFloat(btn.style.bottom));
  });
  document.addEventListener('mouseup', function() { dragging=false; });
  var cr=localStorage.getItem('cbr'), cb=localStorage.getItem('cbb');
  if (cr) btn.style.right  = cr+'px';
  if (cb) btn.style.bottom = cb+'px';
});
</script>
<!-- END CHAT BTN OVERRIDE -->


<?php 
  $isBirthday = false;
  $birthdayNames = [];
  
  // 1. Force Server Timezone to Indonesia!
  date_default_timezone_set('Asia/Jakarta');
  $today_md = date('m-d'); // This outputs "02-26" today!

  $db = \Config\Database::connect();
  
  // 2. Use your EXACT table name!
  $staffTable = 'ci_erp_users_details';

  // 3. Pure SQL Matching (The most accurate way)
  if ($db->tableExists($staffTable)) {
      // LIKE '%-02-26' will perfectly match "2006-02-26" from your database!
      $sql = "SELECT u.first_name, u.last_name, s.date_of_birth 
              FROM ci_erp_users u 
              JOIN {$staffTable} s ON u.user_id = s.user_id 
              WHERE s.date_of_birth LIKE '%-{$today_md}'";
              
      $results = $db->query($sql)->getResultArray();
      
      foreach($results as $row) {
          $isBirthday = true;
          $birthdayNames[] = trim($row['first_name'] . ' ' . ($row['last_name'] ?? ''));
      }
  }

  $birthdayString = implode(" & ", $birthdayNames);
  ?>

  <script>
    // 🔍 SECRET DIAGNOSTICS: Press F12 -> Console to see this!
    console.log("--- 🎂 BIRTHDAY SCRIPT DIAGNOSTICS ---");
    console.log("Looking for Date ending in: <?= $today_md ?>");
    console.log("Found Staff Table: <?= $staffTable ?>");
    console.log("Is Birthday Today?: <?= $isBirthday ? 'YES!' : 'NO' ?>");
    console.log("Birthday Names: <?= empty($birthdayString) ? 'None' : $birthdayString ?>");
  </script>

  <?php if($isBirthday): ?>
  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

  <style>
    .fa-birthday-cake, img[src*="cake"] {
       animation: partyPulse 1.5s infinite !important;
       filter: drop-shadow(0 0 8px rgba(255,105,180,1));
       transform-origin: center;
       cursor: pointer !important;
    }

    .floating-party-btn {
      position: fixed;
      bottom: 110px; 
      right: 30px;   
      width: 70px;
      height: 70px;
      background: linear-gradient(135deg, #ff69b4, #ff1493);
      color: white;
      border-radius: 50%;
      font-size: 35px;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 15px rgba(255, 105, 180, 0.6);
      cursor: pointer;
      z-index: 9999999;
      animation: partyBounce 2s infinite;
      border: 3px solid #fff;
    }

    @keyframes partyBounce {
      0%, 100% { transform: translateY(0) scale(1) rotate(0deg); filter: drop-shadow(0 0 5px rgba(255,105,180,0.6)); }
      50% { transform: translateY(-15px) scale(1.1) rotate(10deg); filter: drop-shadow(0 0 20px rgba(255,105,180,1)); }
    }
    @keyframes partyPulse {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.4); }
    }
  </style>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const floaterHTML = '<div id="floating-party-btn" class="floating-party-btn" title="Click for a Party!">🎂</div>';
      document.body.insertAdjacentHTML('beforeend', floaterHTML);

      function fireConfetti() {
          if (typeof confetti === 'undefined') return;
          var duration = 4 * 1000;
          var animationEnd = Date.now() + duration;
          var defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 9999999 };

          function randomInRange(min, max) { return Math.random() * (max - min) + min; }

          var interval = setInterval(function() {
            var timeLeft = animationEnd - Date.now();
            if (timeLeft <= 0) return clearInterval(interval);
            var particleCount = 50 * (timeLeft / duration);
            confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } }));
            confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } }));
          }, 250);
      }

      function showBirthdayAlert() {
          if(typeof Swal !== 'undefined') {
              Swal.fire({
                  title: 'Happy Birthday, <?= esc($birthdayString) ?>! 🎂',
                  text: 'Wishing you a fantastic day from the whole team!',
                  imageWidth: 400,
                  imageHeight: 200,
                  imageAlt: 'Party',
                  confirmButtonText: 'Let\'s Party! 🎉',
                  confirmButtonColor: '#ff69b4'
              });
          }
      }

      // Changed the memory key to "v4" so it resets and forces a pop-up on your next refresh!
      if (!sessionStorage.getItem('birthdayPartied_v4')) {
          setTimeout(function() {
              fireConfetti();
              showBirthdayAlert();
              sessionStorage.setItem('birthdayPartied_v4', 'true');
          }, 1000);
      }

      document.getElementById('floating-party-btn').addEventListener('click', function(e) {
          fireConfetti();
          showBirthdayAlert();
      });

      document.querySelectorAll('i.fa-birthday-cake, img[src*="cake"]').forEach(function(icon) {
          icon.addEventListener('click', function(e) {
              e.preventDefault();
              e.stopPropagation();
              fireConfetti();
              showBirthdayAlert();
          });
      });
    });
  </script>
  <?php endif; ?>
  </body>
</html>