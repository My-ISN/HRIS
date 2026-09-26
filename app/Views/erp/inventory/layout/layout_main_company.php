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
            <!-- EMPLOYEE SEARCH -->
            <div class="col-auto" style="padding:0 4px 0 0;display:flex;align-items:center;">
              <?= view('default/employee_search', ['user_info' => $user_info]) ?>
            </div>
            <!-- QUICK ACCESS -->
            <div class="col-auto" style="padding:0 4px 0 0;display:flex;align-items:center;">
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

  <?= view('default/htmlfooter') ?>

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