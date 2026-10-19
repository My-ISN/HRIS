<?php

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;

$SystemModel = new SystemModel();
$UserRolesModel = new RolesModel();
$UsersModel = new UsersModel();

$xin_system = $SystemModel->where('setting_id', 1)->first();
$router = service('router');
$favicon = base_url() . '/uploads/logo/favicon/' . $xin_system['favicon'];

$session = \Config\Services::session();
$router = service('router');

$username = $session->get('sup_username');
if ($username) {
    $user_id = $username['sup_user_id'];
    $user_info = $UsersModel->where('user_id', $user_id)->first();
} else if (!isset($user_info)) {
    $user_info = null;
}
$xin_com_system = erp_company_settings();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title><?= isset($title) ? $title : 'Default Title' ?></title>
    <!-- HTML5 Shim and Respond.js IE11 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 11]>
    	<script src="https://oss.maxcdn.com/libs/html5shiv/3.7.0/html5shiv.js"></script>
    	<script src="https://oss.maxcdn.com/libs/respond.js/1.4.2/respond.min.js"></script>
    	<![endif]-->
    <!-- Meta -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="description" content="" />
    <meta name="keywords" content="">
    <meta name="author" content="erp" />

    <!-- Favicon icon -->
    <link rel="icon" href="<?= base_url(); ?>/uploads/logo/favicon/<?= $xin_system['favicon']; ?>" type="image/x-icon">

    <!-- font css -->
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/fonts/font-awsome-pro/css/pro.min.css">
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/fonts/feather.css">
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/fonts/fontawesome.css">


    <!-- vendor css -->
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/customizer.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/layout-modern.css">
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/plugins/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/plugins/select2.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/toastr/toastr.css'); ?>">
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/plugins/jquery-ui/jquery-ui.css">
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/plugins/bootstrap-material-datetimepicker/bootstrap-material-datetimepicker.css">
    <!--<link rel="stylesheet" href="<?= base_url(); ?>/assets/css/plugins/bootstrap-datepicker3.min.css">
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/plugins/bootstrap-timepicker.min.css">-->
    <?php //if($router->controllerName() =='\App\Controllers\Erp\Roles') { 
    ?>
    <?php /*?><link rel="stylesheet" href="<?= base_url();?>/assets/plugins/kendo/kendo.common.min.css">
        <link rel="stylesheet" href="<?= base_url();?>/assets/plugins/kendo/kendo.default.min.css"><?php */ ?>
    <link rel="stylesheet" href="https://kendo.cdn.telerik.com/2021.1.330/styles/kendo.bootstrap-v4.min.css">
    <link rel="stylesheet" href="https://kendo.cdn.telerik.com/2021.1.330/styles/kendo.rtl.min.css">
    <?php //} 
    ?>
    <?php if ($router->methodName() == 'goal_details' || $router->methodName() == 'task_details' || $router->methodName() == 'project_details') { ?>
        <link rel="stylesheet" href="<?= base_url(); ?>/assets/plugins/ion.rangeSlider/css/ion.rangeSlider.css">
        <link rel="stylesheet" href="<?= base_url(); ?>/assets/plugins/ion.rangeSlider/css/ion.rangeSlider.skinFlat.css">
    <?php } ?>
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/plugins/bars-movie.css">
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/plugins/css-stars.css">
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/plugins/bars-1to10.css">
    <!-- rangeslider css -->
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/plugins/bootstrap-slider.min.css">
    <?php if ($user_info['user_type'] == 'customer') { ?>
        <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/layout-advance.css">
    <?php } ?>
    <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/plugins/fullcalendar.min.css">
    <?php if ($router->methodName() == 'tasks_scrum_board' || $router->methodName() == 'projects_scrum_board') { ?>
        <link rel="stylesheet" href="<?php echo base_url(); ?>/assets/plugins/dragula/dragula.css">
    <?php } ?>
    <?php if ($router->controllerName() == '\App\Controllers\Erp\Settings' && $router->methodName() == 'index') { ?>
        <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/plugins/ekko-lightbox.css">
        <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/plugins/lightbox.min.css">
    <?php } ?>

    <?php
    $request = \Config\Services::request();

    $troll1ChanceDenominator = 500; // 0.2%
    $troll2ChanceDenominator = 42069; // 0.0023%
    $troll3ChanceDenominator = 1337; // 0.074%
    $troll4ChanceDenominator = 2000; // 0.05%                             

    $trollMode = $request->getGet("trollololo_mode");

    if (rand(1, $troll1ChanceDenominator) == 1 || $trollMode == "1") {
        if ($trollMode != "1") {
            log_message("debug", $user_info["username"] . " got trolled (troll mode: 1) hehehehehehehehehe");
        }
    ?>
        <style>
            * {
                font-family: 'Comic Sans MS', sans-serif;
            }

            :root {
                filter: saturate(200%) contrast(105%);
            }
        </style>
    <?php
    }

    if (rand(1, $troll2ChanceDenominator) == 1 || $trollMode == "2") {
        if ($trollMode != "2") {
            log_message("debug", $user_info["username"] . " got trolled (troll mode: 2) hehehehehehehehehe");
        }
    ?>
        <style>
            * {
                font-family: 'Wingdings', sans-serif;
            }

            :root {
                filter: invert(100%);
                transform: scale(-1);
                min-height: 100vh;
            }
        </style>
    <?php
    }

    if (rand(1, $troll3ChanceDenominator) == 1 || $trollMode == "3") {
        if ($trollMode != "3") {
            log_message("debug", $user_info["username"] . " got trolled (troll mode: 3) hehehehehehehehehe");
        }
    ?>
        <style>
            @keyframes gay {
                0% {
                    filter: hue-rotate(0deg);
                }

                50% {
                    filter: hue-rotate(180deg);
                }

                100% {
                    filter: hue-rotate(360deg);
                }
            }

            :root {
                animation: gay <?= $request->getGet("loop_time") ?? 6 ?>s linear infinite;
            }

            * {
                color: red !important;
            }
        </style>
    <?php
    }

    if (rand(1, $troll4ChanceDenominator) == 1 || $trollMode == "4") {
        if ($trollMode != "4") {
            log_message("debug", $user_info["username"] . " got trolled (troll mode: 4) hehehehehehehehehe");
        }
    ?>
        <style>
            body {
                width: 100vw;
                height: 100vh;
                background-image: url('https://external-content.duckduckgo.com/iu/?u=http%3A%2F%2Fwww.pngmart.com%2Ffiles%2F11%2FTrollface-Meme-PNG-Picture.png&f=1&nofb=1&ipt=a97d1521ae0e2a421d96b6c0d6482a0d85992422964745c1a1301cf76342016f');
                background-position: center;
                background-size: 128px;
            }
        </style>
    <?php
    }
    ?>

  <?php if (isset($user_id)): ?>
  <!-- Anti-FOUC: apply tema SEBELUM render, langsung dari localStorage -->
  <script>
  (function() {
    var uid  = '<?= (int)$user_id ?>';
    var tid  = localStorage.getItem('xin_theme_' + uid);
    var dark = localStorage.getItem('xin_dark_'  + uid);

    var THEMES = {
      maroon:  { sidebar:'#6d0c1f', header:'#8b1a2e', hover:'#a0293e', sub:'#520914'  },
      blue:    { sidebar:'#1e3a8a', header:'#1d4ed8', hover:'#1e40af', sub:'#172e6e'  },
      indigo:  { sidebar:'#312e81', header:'#4f46e5', hover:'#3730a3', sub:'#272462'  },
      purple:  { sidebar:'#4c1d95', header:'#7c3aed', hover:'#5b21b6', sub:'#3b1478'  },
      green:   { sidebar:'#14532d', header:'#16a34a', hover:'#166534', sub:'#0f3d22'  },
      teal:    { sidebar:'#134e4a', header:'#0d9488', hover:'#115e59', sub:'#0d3d3a'  },
      slate:   { sidebar:'#1e293b', header:'#334155', hover:'#283548', sub:'#1a2535'  },
      charcoal:{ sidebar:'#1c1c2e', header:'#2d2d44', hover:'#3a3a55', sub:'#14141f'  },
      sky:     { sidebar:'#0369a1', header:'#0ea5e9', hover:'#0284c7', sub:'#025580'  },
      cyan:    { sidebar:'#0e7490', header:'#06b6d4', hover:'#0891b2', sub:'#0a5c73'  },
      lime:    { sidebar:'#3d6b00', header:'#65a30d', hover:'#4d7c0f', sub:'#2d5000'  },
      emerald: { sidebar:'#065f46', header:'#10b981', hover:'#047857', sub:'#044a37'  },
      amber:   { sidebar:'#92400e', header:'#f59e0b', hover:'#b45309', sub:'#78330b'  },
      orange:  { sidebar:'#7c2d12', header:'#f97316', hover:'#9a3412', sub:'#6b2710'  },
      rose:    { sidebar:'#9f1239', header:'#f43f5e', hover:'#be123c', sub:'#7f0e2d'  },
      pink:    { sidebar:'#831843', header:'#ec4899', hover:'#9d174d', sub:'#6b1238'  },
      violet:  { sidebar:'#4c1d95', header:'#8b5cf6', hover:'#6d28d9', sub:'#3b1478'  },
    };

    var css = '';

    if (tid && tid !== 'none' && THEMES[tid]) {
      var t = THEMES[tid];
      css += ':root {';
      css += '  --theme-sidebar: ' + t.sidebar + ' !important;';
      css += '  --theme-header: ' + t.header + ' !important;';
      css += '  --theme-hover: ' + t.hover + ' !important;';
      css += '  --theme-sub: ' + t.sub + ' !important;';
      css += '  --theme-active-bg: ' + t.hover + ' !important;';
      css += '  --theme-active-text: #ffffff !important;';
      css += '  --theme-hover-bg: rgba(255, 255, 255, 0.08) !important;';
      css += '  --theme-hover-text: #ffffff !important;';
      css += '  --theme-indicator: #ffffff !important;';
      css += '  --theme-sub-active-text: #ffffff !important;';
      css += '  --theme-link-color: rgba(255,255,255,0.85) !important;';
      css += '  --nav-btn-bg: rgba(255, 255, 255, 0.08) !important;';
      css += '  --nav-btn-hover-bg: rgba(255, 255, 255, 0.15) !important;';
      css += '  --nav-btn-text: #ffffff !important;';
      css += '  --nav-border-color: rgba(255, 255, 255, 0.08) !important;';
      css += '  --nav-profile-bg: rgba(255, 255, 255, 0.05) !important;';
      css += '  --nav-profile-border: rgba(255, 255, 255, 0.08) !important;';
      css += '  --toggle-border: rgba(255, 255, 255, 0.2) !important;';
      css += '  --nav-dropdown-bg: #ffffff !important;';
      css += '  --nav-dropdown-border: rgba(100, 116, 139, 0.12) !important;';
      css += '  --nav-dropdown-text: #334155 !important;';
      css += '  --nav-dropdown-hover-bg: ' + t.hover + ' !important;';
      css += '  --nav-dropdown-hover-text: #ffffff !important;';
      css += '}';
      css += '#pc-sidebar{background:' + t.sidebar + '!important}';
      css += '.pc-header{background:' + t.header + '!important;border-bottom:none!important}';
      css += '#pc-sidebar .pc-submenu{background-color:' + t.sub + '!important}';
      css += '#pc-sidebar .pc-link,#pc-sidebar .pc-mtext,#pc-sidebar .pc-micon,#pc-sidebar i,#pc-sidebar .pc-caption,#pc-sidebar .navbar-brand span{color:rgba(255,255,255,0.9)!important}';
      css += '#pc-sidebar .pc-micon svg,#pc-sidebar .pc-micon i{color:rgba(255,255,255,0.6)!important;stroke:rgba(255,255,255,0.6)!important}';
      css += '.pc-header .pc-head-link,.pc-header .pc-head-link i,.pc-header h6,.pc-header span:not(.badge){color:#fff!important}';
      css += '.pc-header [data-feather],.pc-header svg{stroke:#fff!important;color:#fff!important}';
      css += '.pc-header .pc-h-dropdown,.pc-header .dropdown-menu.pc-h-dropdown{background:' + t.sidebar + '!important}';
      css += '.pc-header .pc-h-dropdown .dropdown-item,.pc-header .pc-h-dropdown .dropdown-item span,.pc-header .pc-h-dropdown .dropdown-item i{color:rgba(255,255,255,0.85)!important}';
    }

    if (dark === '1') {
      css += 'body{background:#0f172a!important;color:#f1f5f9!important}';
      css += '.pc-content,.pcoded-content{background:#0f172a!important}';
      css += '.card,.card-body,.card-header,.card-footer{background:#1e293b!important;border-color:#334155!important}';
      if (!tid || tid === 'none') {
        css += '#pc-sidebar{background:#1e293b!important}';
        css += '.pc-header{background:#1e293b!important;border-bottom:1px solid #334155!important}';
      }
    }

    if (css) {
      var s = document.createElement('style');
      s.id  = 'xin-theme-early';
      s.textContent = css;
      document.head.appendChild(s);
    }
  })();
  </script>
  <?php endif; ?>
  <link rel="stylesheet" href="<?= base_url(); ?>/assets/css/hris-responsive-mobile.css?v=<?= time(); ?>">
</head>