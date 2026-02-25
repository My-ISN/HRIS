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
$user_id = $username['sup_user_id'];
$user_info = $UsersModel->where('user_id', $user_id)->first();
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
</head>