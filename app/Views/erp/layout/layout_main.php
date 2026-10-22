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
?>

<?php if ($session->has('original_admin_id')): ?>
<?php
$clientDisplayName = trim(($user_info['first_name'] ?? '') . ' ' . ($user_info['last_name'] ?? ''));
if (empty($clientDisplayName)) {
    $clientDisplayName = $user_info['username'] ?? 'Klien';
}
$clientIdentifier = !empty($user_info['email']) ? $user_info['email'] : ($user_info['username'] ?? '-');
?>
<div id="impersonate-client-banner" style="position:fixed;top:0;left:0;right:0;z-index:9999999;background:linear-gradient(90deg,#dc2626,#ea580c);color:#ffffff;padding:0 20px;height:46px;display:flex;align-items:center;justify-content:space-between;box-shadow:0 2px 10px rgba(0,0,0,0.3);font-family:sans-serif;font-size:13px;">
  <div style="display:flex;align-items:center;gap:10px;">
    <span style="font-size:16px;">👁️</span>
    <strong style="text-transform:uppercase;letter-spacing:0.5px;">Mode Intip Akun Klien:</strong>
    <span>Anda sedang melihat sistem sebagai <strong><?= esc($clientDisplayName) ?></strong> (<?= esc($clientIdentifier) ?>)</span>
  </div>
  <div>
    <a href="<?= site_url('erp/leave-impersonate') ?>" style="background:#ffffff;color:#dc2626;font-weight:700;padding:6px 14px;border-radius:4px;text-decoration:none;font-size:12px;display:inline-block;box-shadow:0 1px 3px rgba(0,0,0,0.2);">
      ← Kembali ke Akun Admin
    </a>
  </div>
</div>
<style>
  body.modern-layout { padding-top: 46px !important; }
  .pc-sidebar { top: 46px !important; }
  .pc-header  { top: 46px !important; }
</style>
<?php endif; ?>

<?php echo view('erp/layout/layout_main_company'); ?>

<?php 
$isBirthday = false;

// 1. Double check the date logic
if(isset($user_info['date_of_birth']) && !empty($user_info['date_of_birth'])) {
    $dob = date('m-d', strtotime($user_info['date_of_birth']));
    $today = date('m-d');
    
    if($dob === $today) {
        $isBirthday = true;
    }
}
?>

<?php if($isBirthday): ?>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<style>
  /* The Epic Floating Birthday Button */
  .floating-party-btn {
    position: fixed;
    bottom: 40px;
    right: 40px;
    width: 65px;
    height: 65px;
    background: linear-gradient(135deg, #ff69b4, #ff1493);
    color: white;
    border-radius: 50%;
    font-size: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(255, 105, 180, 0.6);
    cursor: pointer;
    z-index: 999999;
    animation: partyBounce 2s infinite;
    border: 3px solid #fff;
  }

  /* Make it bounce and glow! */
  @keyframes partyBounce {
    0%, 100% { transform: translateY(0) scale(1); filter: drop-shadow(0 0 5px rgba(255,105,180,0.6)); }
    50% { transform: translateY(-15px) scale(1.1); filter: drop-shadow(0 0 20px rgba(255,105,180,1)); }
  }
</style>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Inject the Floating Cake Button into the page directly
    const floaterHTML = '<div id="floating-party-btn" class="floating-party-btn" title="Click for a Party!">🎂</div>';
    document.body.insertAdjacentHTML('beforeend', floaterHTML);

    // 2. The Confetti Cannon Logic
    function fireConfetti() {
        var duration = 4 * 1000;
        var animationEnd = Date.now() + duration;
        var defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 999999 };

        function randomInRange(min, max) {
          return Math.random() * (max - min) + min;
        }

        var interval = setInterval(function() {
          var timeLeft = animationEnd - Date.now();

          if (timeLeft <= 0) {
            return clearInterval(interval);
          }

          var particleCount = 50 * (timeLeft / duration);
          confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } }));
          confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } }));
        }, 250);
    }

    // 3. The SweetAlert Pop-Up
    function showBirthdayAlert() {
        if(typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Happy Birthday, <?= esc($user_info['first_name'] ?? 'Team Member') ?>! 🎂',
                text: 'Wishing you a fantastic day from the whole team!',
                imageUrl: 'https://media.giphy.com/media/l4KibWpBGWchSqCRy/giphy.gif',
                imageWidth: 400,
                imageHeight: 200,
                imageAlt: 'Party',
                confirmButtonText: 'Let\'s Party! 🎉',
                confirmButtonColor: '#ff69b4',
                backdrop: `
                    rgba(0,0,123,0.4)
                    url("https://sweetalert2.github.io/images/nyan-cat.gif")
                    left top
                    no-repeat
                `
            });
        }
    }

    // 4. Automatically trigger 1.5 seconds after they log in
    setTimeout(function() {
        fireConfetti();
        showBirthdayAlert();
    }, 1500);

    // 5. Let them trigger it again by clicking the floating cake!
    document.getElementById('floating-party-btn').addEventListener('click', function(e) {
        fireConfetti();
        showBirthdayAlert();
    });

  });
</script>
<?php endif; ?>