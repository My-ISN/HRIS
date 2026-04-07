<?php /* ?><!DOCTYPE html>

<html lang="en" class="light-style">
<head>
  <title>404 Not Found - Appwork</title>

  <meta charset="utf-8">
  <meta http-equiv="x-ua-compatible" content="IE=edge,chrome=1">
  <meta name="description" content="">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0">
  <link rel="icon" type="image/x-icon" href="favicon.ico">

  <link href="https://fonts.googleapis.com/css?family=Roboto:300,300i,400,400i,500,500i,700,700i,900" rel="stylesheet">

  <!-- Core stylesheets -->
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/css/rtl/bootstrap.css" class="theme-settings-bootstrap-css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/css/rtl/appwork.css" class="theme-settings-appwork-css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/css/rtl/theme-corporate.css" class="theme-settings-theme-css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/css/rtl/colors.css" class="theme-settings-colors-css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/css/rtl/uikit.css">

  <script src="<?= base_url();?>/module_scripts/assets/vendor/js/material-ripple.js"></script>
  <script src="<?= base_url();?>/module_scripts/assets/vendor/js/layout-helpers.js"></script>

  <!-- Theme settings -->
  <!-- This file MUST be included after core stylesheets and layout-helpers.js in the <head> section -->
  <script src="<?= base_url();?>/module_scripts/assets/vendor/js/theme-settings.js"></script>
  <script>
    window.themeSettings = new ThemeSettings({
      cssPath: '<?= base_url();?>/module_scripts/assets/vendor/css/rtl/',
      themesPath: '<?= base_url();?>/module_scripts/assets/vendor/css/rtl/'
    });
  </script>

  <!-- Core scripts -->
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>

  <!-- Page -->
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/css/error.css">
</head>

<body class="bg-primary">

  <div class="overflow-hidden">
    <div class="container d-flex align-items-stretch ui-mh-100vh p-0">
      <div class="row w-100">
        <div class="d-flex col-md justify-content-center align-items-center order-2 order-md-1 position-relative p-5">
          <div class="error-bg-skew theme-bg-white"></div>

          <div class="text-md-left text-center">
            <h1 class="display-2 font-weight-bolder mb-4">Whoops...</h1>
            <div class="text-xlarge font-weight-light mb-5">We couldn't find the page<br> you are looking for :(</div>
            <button type="button" class="btn btn-primary">←&nbsp; Go Back</button>
          </div>
        </div>

        <div class="d-flex col-md-5 justify-content-center align-items-center order-1 order-md-2 text-center text-white p-5">
          <div>
            <div class="error-code font-weight-bolder mb-2">404</div>
            <div class="error-description font-weight-light">Not Found</div>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Core scripts -->
  <script src="<?= base_url();?>/module_scripts/assets/vendor/libs/popper/popper.js"></script>
  <script src="<?= base_url();?>/module_scripts/assets/vendor/js/bootstrap.js"></script>
</body>
</html>



<?php /*?><!DOCTYPE html>

<html lang="en" class="default-style">

<head>
  <title><?= lang('Dashboard.xin_error_page_not_found_title');?></title>

  <meta charset="utf-8">
  <meta http-equiv="x-ua-compatible" content="IE=edge,chrome=1">
  <meta name="description" content="">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0">
  <link rel="icon" type="image/x-icon" href="favicon.ico">

  <link href="https://fonts.googleapis.com/css?family=Roboto:300,300i,400,400i,500,500i,700,700i,900" rel="stylesheet">

  <!-- Icon fonts -->
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/fonts/fontawesome.css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/fonts/ionicons.css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/fonts/linearicons.css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/fonts/pe-icon-7-stroke.css">

  <!-- Core stylesheets -->
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/css/rtl/bootstrap.css" class="theme-settings-bootstrap-css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/css/rtl/appwork.css" class="theme-settings-appwork-css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/css/rtl/theme-corporate.css" class="theme-settings-theme-css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/css/rtl/colors.css" class="theme-settings-colors-css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/css/rtl/uikit.css">
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/css/demo.css">
  <!-- Libs -->
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css">
  <!-- Page -->
  <link rel="stylesheet" href="<?= base_url();?>/module_scripts/assets/vendor/css/pages/authentication.css">
</head>

<body>
  <div class="page-loader">
    <div class="bg-primary"></div>
  </div>

  <!-- Content -->

  <div class="authentication-wrapper authentication-2 px-4">
    <div class="authentication-inner py-5">

      <!-- Form -->
      <div class="card">
        <div class="p-4 p-sm-5">

          <div class="display-1 lnr lnr-cross-circle text-center text-success mb-4"></div>

          <p class="text-center text-big mb-4">
          <?php if (! empty($message) && $message !== '(null)') : ?>
				<?= esc($message) ?>
			<?php else : ?>
				<?= lang('Dashboard.xin_error_page_text');?>
			<?php endif ?>
            </p>

          <a href="<?= site_url('erp/desk');?>">
          <button type="button" class="btn btn-primary btn-block"><?= lang('Dashboard.xin_error_page_go_to_home_page');?></button></a>

        </div>
      </div>
      <!-- / Form -->

    </div>
  </div>

</body>

</html><?php */?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>404 — Halaman Tidak Ditemukan</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      min-height: 100vh;
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
      display: flex; align-items: center; justify-content: center;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      overflow: hidden;
    }
    body::before {
      content: '';
      position: fixed; inset: 0;
      background-image: radial-gradient(circle, rgba(99,102,241,.12) 1px, transparent 1px);
      background-size: 40px 40px;
      z-index: 0;
    }
    .orb {
      position: fixed; border-radius: 50%;
      filter: blur(90px); opacity: .2; z-index: 0; pointer-events: none;
    }
    .orb-1 { width: 450px; height: 450px; background: #6366f1; top: -120px; right: -120px; }
    .orb-2 { width: 350px; height: 350px; background: #06b6d4; bottom: -100px; left: -100px; }
    .wrap {
      position: relative; z-index: 1;
      text-align: center; padding: 48px 28px; max-width: 520px; width: 100%;
      animation: up .6s ease both;
    }
    @keyframes up { from { opacity:0; transform:translateY(28px); } to { opacity:1; transform:none; } }
    .icon-box {
      width: 76px; height: 76px; margin: 0 auto 24px;
      background: rgba(99,102,241,.15);
      border: 1px solid rgba(99,102,241,.3);
      border-radius: 20px;
      display: flex; align-items: center; justify-content: center;
      font-size: 34px;
    }
    .pill {
      display: inline-block;
      background: rgba(99,102,241,.15);
      border: 1px solid rgba(99,102,241,.35);
      color: #a5b4fc;
      font-size: 11px; font-weight: 700;
      letter-spacing: 2px; text-transform: uppercase;
      padding: 5px 16px; border-radius: 99px; margin-bottom: 20px;
    }
    .num {
      font-size: clamp(96px, 18vw, 152px);
      font-weight: 900; line-height: 1; letter-spacing: -4px;
      background: linear-gradient(135deg, #6366f1, #8b5cf6, #06b6d4);
      -webkit-background-clip: text; -webkit-text-fill-color: transparent;
      background-clip: text;
      filter: drop-shadow(0 0 40px rgba(99,102,241,.35));
      margin-bottom: 6px;
    }
    .line {
      width: 56px; height: 3px; margin: 0 auto 22px;
      background: linear-gradient(90deg, #6366f1, #06b6d4);
      border-radius: 99px;
    }
    h1 { font-size: 22px; font-weight: 700; color: #f1f5f9; margin-bottom: 10px; }
    p  { font-size: 14px; color: #94a3b8; line-height: 1.7; margin-bottom: 32px; }
    .btns { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
    .btn {
      display: inline-flex; align-items: center; gap: 7px;
      padding: 11px 22px; border-radius: 10px;
      font-size: 14px; font-weight: 600; text-decoration: none;
      border: none; cursor: pointer; transition: all .2s;
    }
    .btn-p {
      background: linear-gradient(135deg, #6366f1, #4f46e5);
      color: #fff;
      box-shadow: 0 4px 14px rgba(99,102,241,.35);
    }
    .btn-p:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(99,102,241,.5); color:#fff; }
    .btn-o {
      background: rgba(255,255,255,.06);
      color: #cbd5e1;
      border: 1px solid rgba(255,255,255,.12);
    }
    .btn-o:hover { background: rgba(255,255,255,.1); color: #f1f5f9; transform: translateY(-2px); }
  </style>
</head>
<body>
  <div class="orb orb-1"></div>
  <div class="orb orb-2"></div>
  <div class="wrap">
    <div class="icon-box">🔍</div>
    <div class="pill">Error 404</div>
    <div class="num">404</div>
    <div class="line"></div>
    <h1>Halaman Tidak Ditemukan</h1>
    <p>Halaman yang Anda cari tidak ada, telah dipindahkan,<br>atau URL yang dimasukkan tidak valid.</p>
    <div class="btns">
      <a href="javascript:history.back()" class="btn btn-o">← Kembali</a>
      <a href="<?= site_url('erp/desk'); ?>" class="btn btn-p">🏠 Dashboard</a>
    </div>
  </div>
</body>
</html>