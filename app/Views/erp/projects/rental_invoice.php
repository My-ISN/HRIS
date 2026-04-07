<?php
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$UsersModel = new \App\Models\UsersModel();
$logged_in_user = $usession ? $UsersModel->where('user_id', $usession['sup_user_id'])->first() : null;
?>
<html lang="en" class="k-webkit k-webkit137">

<head>
    <title>Transaction Details | Integrated Apps</title>
    <!-- HTML5 Shim and Respond.js IE11 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 11]>
    	<script src="https://oss.maxcdn.com/libs/html5shiv/3.7.0/html5shiv.js"></script>
    	<script src="https://oss.maxcdn.com/libs/respond.js/1.4.2/respond.min.js"></script>
    	<![endif]-->
    <!-- Meta -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="">
    <meta name="keywords" content="">
    <meta name="author" content="erp">

    <!-- Favicon icon -->
    <link rel="icon" href="https://istanakomputer.com/HRIS/uploads/logo/favicon/387902_650.jpg" type="image/x-icon">

    <!-- font css -->
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/fonts/font-awsome-pro/css/pro.min.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/fonts/feather.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/fonts/fontawesome.css">


    <!-- vendor css -->
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/style.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/customizer.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/layout-modern.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/plugins/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/plugins/select2.min.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/plugins/toastr/toastr.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/plugins/jquery-ui/jquery-ui.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/plugins/bootstrap-material-datetimepicker/bootstrap-material-datetimepicker.css">
    <!--<link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/plugins/bootstrap-datepicker3.min.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/plugins/bootstrap-timepicker.min.css">-->
    <link rel="stylesheet" href="https://kendo.cdn.telerik.com/2021.1.330/styles/kendo.bootstrap-v4.min.css">
    <link rel="stylesheet" href="https://kendo.cdn.telerik.com/2021.1.330/styles/kendo.rtl.min.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/plugins/bars-movie.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/plugins/css-stars.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/plugins/bars-1to10.css">
    <!-- rangeslider css -->
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/plugins/bootstrap-slider.min.css">
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/css/plugins/fullcalendar.min.css">

    <style>
        .swal2-popup.swal2-toast {
            flex-direction: row;
            align-items: center;
            width: auto;
            padding: .625em;
            overflow-y: hidden;
            background: #fff;
            box-shadow: 0 0 .625em #d9d9d9
        }

        .swal2-popup.swal2-toast .swal2-header {
            flex-direction: row;
            padding: 0
        }

        .swal2-popup.swal2-toast .swal2-title {
            flex-grow: 1;
            justify-content: flex-start;
            margin: 0 .6em;
            font-size: 1em
        }

        .swal2-popup.swal2-toast .swal2-footer {
            margin: .5em 0 0;
            padding: .5em 0 0;
            font-size: .8em
        }

        .swal2-popup.swal2-toast .swal2-close {
            position: static;
            width: .8em;
            height: .8em;
            line-height: .8
        }

        .swal2-popup.swal2-toast .swal2-content {
            justify-content: flex-start;
            padding: 0;
            font-size: 1em
        }

        .swal2-popup.swal2-toast .swal2-icon {
            width: 2em;
            min-width: 2em;
            height: 2em;
            margin: 0
        }

        .swal2-popup.swal2-toast .swal2-icon .swal2-icon-content {
            display: flex;
            align-items: center;
            font-size: 1.8em;
            font-weight: 700
        }

        @media all and (-ms-high-contrast:none),
        (-ms-high-contrast:active) {
            .swal2-popup.swal2-toast .swal2-icon .swal2-icon-content {
                font-size: .25em
            }
        }

        .swal2-popup.swal2-toast .swal2-icon.swal2-success .swal2-success-ring {
            width: 2em;
            height: 2em
        }

        .swal2-popup.swal2-toast .swal2-icon.swal2-error [class^=swal2-x-mark-line] {
            top: .875em;
            width: 1.375em
        }

        .swal2-popup.swal2-toast .swal2-icon.swal2-error [class^=swal2-x-mark-line][class$=left] {
            left: .3125em
        }

        .swal2-popup.swal2-toast .swal2-icon.swal2-error [class^=swal2-x-mark-line][class$=right] {
            right: .3125em
        }

        .swal2-popup.swal2-toast .swal2-actions {
            flex-basis: auto !important;
            width: auto;
            height: auto;
            margin: 0 .3125em;
            padding: 0
        }

        .swal2-popup.swal2-toast .swal2-styled {
            margin: .125em .3125em;
            padding: .3125em .625em;
            font-size: 1em
        }

        .swal2-popup.swal2-toast .swal2-styled:focus {
            box-shadow: 0 0 0 1px #fff, 0 0 0 3px rgba(100, 150, 200, .5)
        }

        .swal2-popup.swal2-toast .swal2-success {
            border-color: #a5dc86
        }

        .swal2-popup.swal2-toast .swal2-success [class^=swal2-success-circular-line] {
            position: absolute;
            width: 1.6em;
            height: 3em;
            transform: rotate(45deg);
            border-radius: 50%
        }

        .swal2-popup.swal2-toast .swal2-success [class^=swal2-success-circular-line][class$=left] {
            top: -.8em;
            left: -.5em;
            transform: rotate(-45deg);
            transform-origin: 2em 2em;
            border-radius: 4em 0 0 4em
        }

        .swal2-popup.swal2-toast .swal2-success [class^=swal2-success-circular-line][class$=right] {
            top: -.25em;
            left: .9375em;
            transform-origin: 0 1.5em;
            border-radius: 0 4em 4em 0
        }

        .swal2-popup.swal2-toast .swal2-success .swal2-success-ring {
            width: 2em;
            height: 2em
        }

        .swal2-popup.swal2-toast .swal2-success .swal2-success-fix {
            top: 0;
            left: .4375em;
            width: .4375em;
            height: 2.6875em
        }

        .swal2-popup.swal2-toast .swal2-success [class^=swal2-success-line] {
            height: .3125em
        }

        .swal2-popup.swal2-toast .swal2-success [class^=swal2-success-line][class$=tip] {
            top: 1.125em;
            left: .1875em;
            width: .75em
        }

        .swal2-popup.swal2-toast .swal2-success [class^=swal2-success-line][class$=long] {
            top: .9375em;
            right: .1875em;
            width: 1.375em
        }

        .swal2-popup.swal2-toast .swal2-success.swal2-icon-show .swal2-success-line-tip {
            -webkit-animation: swal2-toast-animate-success-line-tip .75s;
            animation: swal2-toast-animate-success-line-tip .75s
        }

        .swal2-popup.swal2-toast .swal2-success.swal2-icon-show .swal2-success-line-long {
            -webkit-animation: swal2-toast-animate-success-line-long .75s;
            animation: swal2-toast-animate-success-line-long .75s
        }

        .swal2-popup.swal2-toast.swal2-show {
            -webkit-animation: swal2-toast-show .5s;
            animation: swal2-toast-show .5s
        }

        .swal2-popup.swal2-toast.swal2-hide {
            -webkit-animation: swal2-toast-hide .1s forwards;
            animation: swal2-toast-hide .1s forwards
        }

        .swal2-container {
            display: flex;
            position: fixed;
            z-index: 1060;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            padding: .625em;
            overflow-x: hidden;
            transition: background-color .1s;
            -webkit-overflow-scrolling: touch
        }

        .swal2-container.swal2-backdrop-show,
        .swal2-container.swal2-noanimation {
            background: rgba(0, 0, 0, .4)
        }

        .swal2-container.swal2-backdrop-hide {
            background: 0 0 !important
        }

        .swal2-container.swal2-top {
            align-items: flex-start
        }

        .swal2-container.swal2-top-left,
        .swal2-container.swal2-top-start {
            align-items: flex-start;
            justify-content: flex-start
        }

        .swal2-container.swal2-top-end,
        .swal2-container.swal2-top-right {
            align-items: flex-start;
            justify-content: flex-end
        }

        .swal2-container.swal2-center {
            align-items: center
        }

        .swal2-container.swal2-center-left,
        .swal2-container.swal2-center-start {
            align-items: center;
            justify-content: flex-start
        }

        .swal2-container.swal2-center-end,
        .swal2-container.swal2-center-right {
            align-items: center;
            justify-content: flex-end
        }

        .swal2-container.swal2-bottom {
            align-items: flex-end
        }

        .swal2-container.swal2-bottom-left,
        .swal2-container.swal2-bottom-start {
            align-items: flex-end;
            justify-content: flex-start
        }

        .swal2-container.swal2-bottom-end,
        .swal2-container.swal2-bottom-right {
            align-items: flex-end;
            justify-content: flex-end
        }

        .swal2-container.swal2-bottom-end>:first-child,
        .swal2-container.swal2-bottom-left>:first-child,
        .swal2-container.swal2-bottom-right>:first-child,
        .swal2-container.swal2-bottom-start>:first-child,
        .swal2-container.swal2-bottom>:first-child {
            margin-top: auto
        }

        .swal2-container.swal2-grow-fullscreen>.swal2-modal {
            display: flex !important;
            flex: 1;
            align-self: stretch;
            justify-content: center
        }

        .swal2-container.swal2-grow-row>.swal2-modal {
            display: flex !important;
            flex: 1;
            align-content: center;
            justify-content: center
        }

        .swal2-container.swal2-grow-column {
            flex: 1;
            flex-direction: column
        }

        .swal2-container.swal2-grow-column.swal2-bottom,
        .swal2-container.swal2-grow-column.swal2-center,
        .swal2-container.swal2-grow-column.swal2-top {
            align-items: center
        }

        .swal2-container.swal2-grow-column.swal2-bottom-left,
        .swal2-container.swal2-grow-column.swal2-bottom-start,
        .swal2-container.swal2-grow-column.swal2-center-left,
        .swal2-container.swal2-grow-column.swal2-center-start,
        .swal2-container.swal2-grow-column.swal2-top-left,
        .swal2-container.swal2-grow-column.swal2-top-start {
            align-items: flex-start
        }

        .swal2-container.swal2-grow-column.swal2-bottom-end,
        .swal2-container.swal2-grow-column.swal2-bottom-right,
        .swal2-container.swal2-grow-column.swal2-center-end,
        .swal2-container.swal2-grow-column.swal2-center-right,
        .swal2-container.swal2-grow-column.swal2-top-end,
        .swal2-container.swal2-grow-column.swal2-top-right {
            align-items: flex-end
        }

        .swal2-container.swal2-grow-column>.swal2-modal {
            display: flex !important;
            flex: 1;
            align-content: center;
            justify-content: center
        }

        .swal2-container.swal2-no-transition {
            transition: none !important
        }

        .swal2-container:not(.swal2-top):not(.swal2-top-start):not(.swal2-top-end):not(.swal2-top-left):not(.swal2-top-right):not(.swal2-center-start):not(.swal2-center-end):not(.swal2-center-left):not(.swal2-center-right):not(.swal2-bottom):not(.swal2-bottom-start):not(.swal2-bottom-end):not(.swal2-bottom-left):not(.swal2-bottom-right):not(.swal2-grow-fullscreen)>.swal2-modal {
            margin: auto
        }

        @media all and (-ms-high-contrast:none),
        (-ms-high-contrast:active) {
            .swal2-container .swal2-modal {
                margin: 0 !important
            }
        }

        .swal2-popup {
            display: none;
            position: relative;
            box-sizing: border-box;
            flex-direction: column;
            justify-content: center;
            width: 32em;
            max-width: 100%;
            padding: 1.25em;
            border: none;
            border-radius: 5px;
            background: #fff;
            font-family: inherit;
            font-size: 1rem
        }

        .swal2-popup:focus {
            outline: 0
        }

        .swal2-popup.swal2-loading {
            overflow-y: hidden
        }

        .swal2-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0 1.8em
        }

        .swal2-title {
            position: relative;
            max-width: 100%;
            margin: 0 0 .4em;
            padding: 0;
            color: #595959;
            font-size: 1.875em;
            font-weight: 600;
            text-align: center;
            text-transform: none;
            word-wrap: break-word
        }

        .swal2-actions {
            display: flex;
            z-index: 1;
            box-sizing: border-box;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            width: 100%;
            margin: 1.25em auto 0;
            padding: 0 1.6em
        }

        .swal2-actions:not(.swal2-loading) .swal2-styled[disabled] {
            opacity: .4
        }

        .swal2-actions:not(.swal2-loading) .swal2-styled:hover {
            background-image: linear-gradient(rgba(0, 0, 0, .1), rgba(0, 0, 0, .1))
        }

        .swal2-actions:not(.swal2-loading) .swal2-styled:active {
            background-image: linear-gradient(rgba(0, 0, 0, .2), rgba(0, 0, 0, .2))
        }

        .swal2-loader {
            display: none;
            align-items: center;
            justify-content: center;
            width: 2.2em;
            height: 2.2em;
            margin: 0 1.875em;
            -webkit-animation: swal2-rotate-loading 1.5s linear 0s infinite normal;
            animation: swal2-rotate-loading 1.5s linear 0s infinite normal;
            border-width: .25em;
            border-style: solid;
            border-radius: 100%;
            border-color: #2778c4 transparent #2778c4 transparent
        }

        .swal2-styled {
            margin: .3125em;
            padding: .625em 1.1em;
            box-shadow: none;
            font-weight: 500
        }

        .swal2-styled:not([disabled]) {
            cursor: pointer
        }

        .swal2-styled.swal2-confirm {
            border: 0;
            border-radius: .25em;
            background: initial;
            background-color: #2778c4;
            color: #fff;
            font-size: 1.0625em
        }

        .swal2-styled.swal2-deny {
            border: 0;
            border-radius: .25em;
            background: initial;
            background-color: #d14529;
            color: #fff;
            font-size: 1.0625em
        }

        .swal2-styled.swal2-cancel {
            border: 0;
            border-radius: .25em;
            background: initial;
            background-color: #757575;
            color: #fff;
            font-size: 1.0625em
        }

        .swal2-styled:focus {
            outline: 0;
            box-shadow: 0 0 0 3px rgba(100, 150, 200, .5)
        }

        .swal2-styled::-moz-focus-inner {
            border: 0
        }

        .swal2-footer {
            justify-content: center;
            margin: 1.25em 0 0;
            padding: 1em 0 0;
            border-top: 1px solid #eee;
            color: #545454;
            font-size: 1em
        }

        .swal2-timer-progress-bar-container {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;
            height: .25em;
            overflow: hidden;
            border-bottom-right-radius: 5px;
            border-bottom-left-radius: 5px
        }

        .swal2-timer-progress-bar {
            width: 100%;
            height: .25em;
            background: rgba(0, 0, 0, .2)
        }

        .swal2-image {
            max-width: 100%;
            margin: 1.25em auto
        }

        .swal2-close {
            position: absolute;
            z-index: 2;
            top: 0;
            right: 0;
            align-items: center;
            justify-content: center;
            width: 1.2em;
            height: 1.2em;
            padding: 0;
            overflow: hidden;
            transition: color .1s ease-out;
            border: none;
            border-radius: 5px;
            background: 0 0;
            color: #ccc;
            font-family: serif;
            font-size: 2.5em;
            line-height: 1.2;
            cursor: pointer
        }

        .swal2-close:hover {
            transform: none;
            background: 0 0;
            color: #f27474
        }

        .swal2-close:focus {
            outline: 0;
            box-shadow: inset 0 0 0 3px rgba(100, 150, 200, .5)
        }

        .swal2-close::-moz-focus-inner {
            border: 0
        }

        .swal2-content {
            z-index: 1;
            justify-content: center;
            margin: 0;
            padding: 0 1.6em;
            color: #545454;
            font-size: 1.125em;
            font-weight: 400;
            line-height: normal;
            text-align: center;
            word-wrap: break-word
        }

        .swal2-checkbox,
        .swal2-file,
        .swal2-input,
        .swal2-radio,
        .swal2-select,
        .swal2-textarea {
            margin: 1em auto
        }

        .swal2-file,
        .swal2-input,
        .swal2-textarea {
            box-sizing: border-box;
            width: 100%;
            transition: border-color .3s, box-shadow .3s;
            border: 1px solid #d9d9d9;
            border-radius: .1875em;
            background: inherit;
            box-shadow: inset 0 1px 1px rgba(0, 0, 0, .06);
            color: inherit;
            font-size: 1.125em
        }

        .swal2-file.swal2-inputerror,
        .swal2-input.swal2-inputerror,
        .swal2-textarea.swal2-inputerror {
            border-color: #f27474 !important;
            box-shadow: 0 0 2px #f27474 !important
        }

        .swal2-file:focus,
        .swal2-input:focus,
        .swal2-textarea:focus {
            border: 1px solid #b4dbed;
            outline: 0;
            box-shadow: 0 0 0 3px rgba(100, 150, 200, .5)
        }

        .swal2-file::-moz-placeholder,
        .swal2-input::-moz-placeholder,
        .swal2-textarea::-moz-placeholder {
            color: #ccc
        }

        .swal2-file:-ms-input-placeholder,
        .swal2-input:-ms-input-placeholder,
        .swal2-textarea:-ms-input-placeholder {
            color: #ccc
        }

        .swal2-file::placeholder,
        .swal2-input::placeholder,
        .swal2-textarea::placeholder {
            color: #ccc
        }

        .swal2-range {
            margin: 1em auto;
            background: #fff
        }

        .swal2-range input {
            width: 80%
        }

        .swal2-range output {
            width: 20%;
            color: inherit;
            font-weight: 600;
            text-align: center
        }

        .swal2-range input,
        .swal2-range output {
            height: 2.625em;
            padding: 0;
            font-size: 1.125em;
            line-height: 2.625em
        }

        .swal2-input {
            height: 2.625em;
            padding: 0 .75em
        }

        .swal2-input[type=number] {
            max-width: 10em
        }

        .swal2-file {
            background: inherit;
            font-size: 1.125em
        }

        .swal2-textarea {
            height: 6.75em;
            padding: .75em
        }

        .swal2-select {
            min-width: 50%;
            max-width: 100%;
            padding: .375em .625em;
            background: inherit;
            color: inherit;
            font-size: 1.125em
        }

        .swal2-checkbox,
        .swal2-radio {
            align-items: center;
            justify-content: center;
            background: #fff;
            color: inherit
        }

        .swal2-checkbox label,
        .swal2-radio label {
            margin: 0 .6em;
            font-size: 1.125em
        }

        .swal2-checkbox input,
        .swal2-radio input {
            margin: 0 .4em
        }

        .swal2-input-label {
            display: flex;
            justify-content: center;
            margin: 1em auto
        }

        .swal2-validation-message {
            display: none;
            align-items: center;
            justify-content: center;
            margin: 0 -2.7em;
            padding: .625em;
            overflow: hidden;
            background: #f0f0f0;
            color: #666;
            font-size: 1em;
            font-weight: 300
        }

        .swal2-validation-message::before {
            content: "!";
            display: inline-block;
            width: 1.5em;
            min-width: 1.5em;
            height: 1.5em;
            margin: 0 .625em;
            border-radius: 50%;
            background-color: #f27474;
            color: #fff;
            font-weight: 600;
            line-height: 1.5em;
            text-align: center
        }

        .swal2-icon {
            position: relative;
            box-sizing: content-box;
            justify-content: center;
            width: 5em;
            height: 5em;
            margin: 1.25em auto 1.875em;
            border: .25em solid transparent;
            border-radius: 50%;
            font-family: inherit;
            line-height: 5em;
            cursor: default;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none
        }

        .swal2-icon .swal2-icon-content {
            display: flex;
            align-items: center;
            font-size: 3.75em
        }

        .swal2-icon.swal2-error {
            border-color: #f27474;
            color: #f27474
        }

        .swal2-icon.swal2-error .swal2-x-mark {
            position: relative;
            flex-grow: 1
        }

        .swal2-icon.swal2-error [class^=swal2-x-mark-line] {
            display: block;
            position: absolute;
            top: 2.3125em;
            width: 2.9375em;
            height: .3125em;
            border-radius: .125em;
            background-color: #f27474
        }

        .swal2-icon.swal2-error [class^=swal2-x-mark-line][class$=left] {
            left: 1.0625em;
            transform: rotate(45deg)
        }

        .swal2-icon.swal2-error [class^=swal2-x-mark-line][class$=right] {
            right: 1em;
            transform: rotate(-45deg)
        }

        .swal2-icon.swal2-error.swal2-icon-show {
            -webkit-animation: swal2-animate-error-icon .5s;
            animation: swal2-animate-error-icon .5s
        }

        .swal2-icon.swal2-error.swal2-icon-show .swal2-x-mark {
            -webkit-animation: swal2-animate-error-x-mark .5s;
            animation: swal2-animate-error-x-mark .5s
        }

        .swal2-icon.swal2-warning {
            border-color: #facea8;
            color: #f8bb86
        }

        .swal2-icon.swal2-info {
            border-color: #9de0f6;
            color: #3fc3ee
        }

        .swal2-icon.swal2-question {
            border-color: #c9dae1;
            color: #87adbd
        }

        .swal2-icon.swal2-success {
            border-color: #a5dc86;
            color: #a5dc86
        }

        .swal2-icon.swal2-success [class^=swal2-success-circular-line] {
            position: absolute;
            width: 3.75em;
            height: 7.5em;
            transform: rotate(45deg);
            border-radius: 50%
        }

        .swal2-icon.swal2-success [class^=swal2-success-circular-line][class$=left] {
            top: -.4375em;
            left: -2.0635em;
            transform: rotate(-45deg);
            transform-origin: 3.75em 3.75em;
            border-radius: 7.5em 0 0 7.5em
        }

        .swal2-icon.swal2-success [class^=swal2-success-circular-line][class$=right] {
            top: -.6875em;
            left: 1.875em;
            transform: rotate(-45deg);
            transform-origin: 0 3.75em;
            border-radius: 0 7.5em 7.5em 0
        }

        .swal2-icon.swal2-success .swal2-success-ring {
            position: absolute;
            z-index: 2;
            top: -.25em;
            left: -.25em;
            box-sizing: content-box;
            width: 100%;
            height: 100%;
            border: .25em solid rgba(165, 220, 134, .3);
            border-radius: 50%
        }

        .swal2-icon.swal2-success .swal2-success-fix {
            position: absolute;
            z-index: 1;
            top: .5em;
            left: 1.625em;
            width: .4375em;
            height: 5.625em;
            transform: rotate(-45deg)
        }

        .swal2-icon.swal2-success [class^=swal2-success-line] {
            display: block;
            position: absolute;
            z-index: 2;
            height: .3125em;
            border-radius: .125em;
            background-color: #a5dc86
        }

        .swal2-icon.swal2-success [class^=swal2-success-line][class$=tip] {
            top: 2.875em;
            left: .8125em;
            width: 1.5625em;
            transform: rotate(45deg)
        }

        .swal2-icon.swal2-success [class^=swal2-success-line][class$=long] {
            top: 2.375em;
            right: .5em;
            width: 2.9375em;
            transform: rotate(-45deg)
        }

        .swal2-icon.swal2-success.swal2-icon-show .swal2-success-line-tip {
            -webkit-animation: swal2-animate-success-line-tip .75s;
            animation: swal2-animate-success-line-tip .75s
        }

        .swal2-icon.swal2-success.swal2-icon-show .swal2-success-line-long {
            -webkit-animation: swal2-animate-success-line-long .75s;
            animation: swal2-animate-success-line-long .75s
        }

        .swal2-icon.swal2-success.swal2-icon-show .swal2-success-circular-line-right {
            -webkit-animation: swal2-rotate-success-circular-line 4.25s ease-in;
            animation: swal2-rotate-success-circular-line 4.25s ease-in
        }

        .swal2-progress-steps {
            flex-wrap: wrap;
            align-items: center;
            max-width: 100%;
            margin: 0 0 1.25em;
            padding: 0;
            background: inherit;
            font-weight: 600
        }

        .swal2-progress-steps li {
            display: inline-block;
            position: relative
        }

        .swal2-progress-steps .swal2-progress-step {
            z-index: 20;
            flex-shrink: 0;
            width: 2em;
            height: 2em;
            border-radius: 2em;
            background: #2778c4;
            color: #fff;
            line-height: 2em;
            text-align: center
        }

        .swal2-progress-steps .swal2-progress-step.swal2-active-progress-step {
            background: #2778c4
        }

        .swal2-progress-steps .swal2-progress-step.swal2-active-progress-step~.swal2-progress-step {
            background: #add8e6;
            color: #fff
        }

        .swal2-progress-steps .swal2-progress-step.swal2-active-progress-step~.swal2-progress-step-line {
            background: #add8e6
        }

        .swal2-progress-steps .swal2-progress-step-line {
            z-index: 10;
            flex-shrink: 0;
            width: 2.5em;
            height: .4em;
            margin: 0 -1px;
            background: #2778c4
        }

        [class^=swal2] {
            -webkit-tap-highlight-color: transparent
        }

        .swal2-show {
            -webkit-animation: swal2-show .3s;
            animation: swal2-show .3s
        }

        .swal2-hide {
            -webkit-animation: swal2-hide .15s forwards;
            animation: swal2-hide .15s forwards
        }

        .swal2-noanimation {
            transition: none
        }

        .swal2-scrollbar-measure {
            position: absolute;
            top: -9999px;
            width: 50px;
            height: 50px;
            overflow: scroll
        }

        .swal2-rtl .swal2-close {
            right: auto;
            left: 0
        }

        .swal2-rtl .swal2-timer-progress-bar {
            right: 0;
            left: auto
        }

        @supports (-ms-accelerator:true) {
            .swal2-range input {
                width: 100% !important
            }

            .swal2-range output {
                display: none
            }
        }

        @media all and (-ms-high-contrast:none),
        (-ms-high-contrast:active) {
            .swal2-range input {
                width: 100% !important
            }

            .swal2-range output {
                display: none
            }
        }

        @-webkit-keyframes swal2-toast-show {
            0% {
                transform: translateY(-.625em) rotateZ(2deg)
            }

            33% {
                transform: translateY(0) rotateZ(-2deg)
            }

            66% {
                transform: translateY(.3125em) rotateZ(2deg)
            }

            100% {
                transform: translateY(0) rotateZ(0)
            }
        }

        @keyframes swal2-toast-show {
            0% {
                transform: translateY(-.625em) rotateZ(2deg)
            }

            33% {
                transform: translateY(0) rotateZ(-2deg)
            }

            66% {
                transform: translateY(.3125em) rotateZ(2deg)
            }

            100% {
                transform: translateY(0) rotateZ(0)
            }
        }

        @-webkit-keyframes swal2-toast-hide {
            100% {
                transform: rotateZ(1deg);
                opacity: 0
            }
        }

        @keyframes swal2-toast-hide {
            100% {
                transform: rotateZ(1deg);
                opacity: 0
            }
        }

        @-webkit-keyframes swal2-toast-animate-success-line-tip {
            0% {
                top: .5625em;
                left: .0625em;
                width: 0
            }

            54% {
                top: .125em;
                left: .125em;
                width: 0
            }

            70% {
                top: .625em;
                left: -.25em;
                width: 1.625em
            }

            84% {
                top: 1.0625em;
                left: .75em;
                width: .5em
            }

            100% {
                top: 1.125em;
                left: .1875em;
                width: .75em
            }
        }

        @keyframes swal2-toast-animate-success-line-tip {
            0% {
                top: .5625em;
                left: .0625em;
                width: 0
            }

            54% {
                top: .125em;
                left: .125em;
                width: 0
            }

            70% {
                top: .625em;
                left: -.25em;
                width: 1.625em
            }

            84% {
                top: 1.0625em;
                left: .75em;
                width: .5em
            }

            100% {
                top: 1.125em;
                left: .1875em;
                width: .75em
            }
        }

        @-webkit-keyframes swal2-toast-animate-success-line-long {
            0% {
                top: 1.625em;
                right: 1.375em;
                width: 0
            }

            65% {
                top: 1.25em;
                right: .9375em;
                width: 0
            }

            84% {
                top: .9375em;
                right: 0;
                width: 1.125em
            }

            100% {
                top: .9375em;
                right: .1875em;
                width: 1.375em
            }
        }

        @keyframes swal2-toast-animate-success-line-long {
            0% {
                top: 1.625em;
                right: 1.375em;
                width: 0
            }

            65% {
                top: 1.25em;
                right: .9375em;
                width: 0
            }

            84% {
                top: .9375em;
                right: 0;
                width: 1.125em
            }

            100% {
                top: .9375em;
                right: .1875em;
                width: 1.375em
            }
        }

        @-webkit-keyframes swal2-show {
            0% {
                transform: scale(.7)
            }

            45% {
                transform: scale(1.05)
            }

            80% {
                transform: scale(.95)
            }

            100% {
                transform: scale(1)
            }
        }

        @keyframes swal2-show {
            0% {
                transform: scale(.7)
            }

            45% {
                transform: scale(1.05)
            }

            80% {
                transform: scale(.95)
            }

            100% {
                transform: scale(1)
            }
        }

        @-webkit-keyframes swal2-hide {
            0% {
                transform: scale(1);
                opacity: 1
            }

            100% {
                transform: scale(.5);
                opacity: 0
            }
        }

        @keyframes swal2-hide {
            0% {
                transform: scale(1);
                opacity: 1
            }

            100% {
                transform: scale(.5);
                opacity: 0
            }
        }

        @-webkit-keyframes swal2-animate-success-line-tip {
            0% {
                top: 1.1875em;
                left: .0625em;
                width: 0
            }

            54% {
                top: 1.0625em;
                left: .125em;
                width: 0
            }

            70% {
                top: 2.1875em;
                left: -.375em;
                width: 3.125em
            }

            84% {
                top: 3em;
                left: 1.3125em;
                width: 1.0625em
            }

            100% {
                top: 2.8125em;
                left: .8125em;
                width: 1.5625em
            }
        }

        @keyframes swal2-animate-success-line-tip {
            0% {
                top: 1.1875em;
                left: .0625em;
                width: 0
            }

            54% {
                top: 1.0625em;
                left: .125em;
                width: 0
            }

            70% {
                top: 2.1875em;
                left: -.375em;
                width: 3.125em
            }

            84% {
                top: 3em;
                left: 1.3125em;
                width: 1.0625em
            }

            100% {
                top: 2.8125em;
                left: .8125em;
                width: 1.5625em
            }
        }

        @-webkit-keyframes swal2-animate-success-line-long {
            0% {
                top: 3.375em;
                right: 2.875em;
                width: 0
            }

            65% {
                top: 3.375em;
                right: 2.875em;
                width: 0
            }

            84% {
                top: 2.1875em;
                right: 0;
                width: 3.4375em
            }

            100% {
                top: 2.375em;
                right: .5em;
                width: 2.9375em
            }
        }

        @keyframes swal2-animate-success-line-long {
            0% {
                top: 3.375em;
                right: 2.875em;
                width: 0
            }

            65% {
                top: 3.375em;
                right: 2.875em;
                width: 0
            }

            84% {
                top: 2.1875em;
                right: 0;
                width: 3.4375em
            }

            100% {
                top: 2.375em;
                right: .5em;
                width: 2.9375em
            }
        }

        @-webkit-keyframes swal2-rotate-success-circular-line {
            0% {
                transform: rotate(-45deg)
            }

            5% {
                transform: rotate(-45deg)
            }

            12% {
                transform: rotate(-405deg)
            }

            100% {
                transform: rotate(-405deg)
            }
        }

        @keyframes swal2-rotate-success-circular-line {
            0% {
                transform: rotate(-45deg)
            }

            5% {
                transform: rotate(-45deg)
            }

            12% {
                transform: rotate(-405deg)
            }

            100% {
                transform: rotate(-405deg)
            }
        }

        @-webkit-keyframes swal2-animate-error-x-mark {
            0% {
                margin-top: 1.625em;
                transform: scale(.4);
                opacity: 0
            }

            50% {
                margin-top: 1.625em;
                transform: scale(.4);
                opacity: 0
            }

            80% {
                margin-top: -.375em;
                transform: scale(1.15)
            }

            100% {
                margin-top: 0;
                transform: scale(1);
                opacity: 1
            }
        }

        @keyframes swal2-animate-error-x-mark {
            0% {
                margin-top: 1.625em;
                transform: scale(.4);
                opacity: 0
            }

            50% {
                margin-top: 1.625em;
                transform: scale(.4);
                opacity: 0
            }

            80% {
                margin-top: -.375em;
                transform: scale(1.15)
            }

            100% {
                margin-top: 0;
                transform: scale(1);
                opacity: 1
            }
        }

        @-webkit-keyframes swal2-animate-error-icon {
            0% {
                transform: rotateX(100deg);
                opacity: 0
            }

            100% {
                transform: rotateX(0);
                opacity: 1
            }
        }

        @keyframes swal2-animate-error-icon {
            0% {
                transform: rotateX(100deg);
                opacity: 0
            }

            100% {
                transform: rotateX(0);
                opacity: 1
            }
        }

        @-webkit-keyframes swal2-rotate-loading {
            0% {
                transform: rotate(0)
            }

            100% {
                transform: rotate(360deg)
            }
        }

        @keyframes swal2-rotate-loading {
            0% {
                transform: rotate(0)
            }

            100% {
                transform: rotate(360deg)
            }
        }

        body.swal2-shown:not(.swal2-no-backdrop):not(.swal2-toast-shown) {
            overflow: hidden
        }

        body.swal2-height-auto {
            height: auto !important
        }

        body.swal2-no-backdrop .swal2-container {
            top: auto;
            right: auto;
            bottom: auto;
            left: auto;
            max-width: calc(100% - .625em * 2);
            background-color: transparent !important
        }

        body.swal2-no-backdrop .swal2-container>.swal2-modal {
            box-shadow: 0 0 10px rgba(0, 0, 0, .4)
        }

        body.swal2-no-backdrop .swal2-container.swal2-top {
            top: 0;
            left: 50%;
            transform: translateX(-50%)
        }

        body.swal2-no-backdrop .swal2-container.swal2-top-left,
        body.swal2-no-backdrop .swal2-container.swal2-top-start {
            top: 0;
            left: 0
        }

        body.swal2-no-backdrop .swal2-container.swal2-top-end,
        body.swal2-no-backdrop .swal2-container.swal2-top-right {
            top: 0;
            right: 0
        }

        body.swal2-no-backdrop .swal2-container.swal2-center {
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%)
        }

        body.swal2-no-backdrop .swal2-container.swal2-center-left,
        body.swal2-no-backdrop .swal2-container.swal2-center-start {
            top: 50%;
            left: 0;
            transform: translateY(-50%)
        }

        body.swal2-no-backdrop .swal2-container.swal2-center-end,
        body.swal2-no-backdrop .swal2-container.swal2-center-right {
            top: 50%;
            right: 0;
            transform: translateY(-50%)
        }

        body.swal2-no-backdrop .swal2-container.swal2-bottom {
            bottom: 0;
            left: 50%;
            transform: translateX(-50%)
        }

        body.swal2-no-backdrop .swal2-container.swal2-bottom-left,
        body.swal2-no-backdrop .swal2-container.swal2-bottom-start {
            bottom: 0;
            left: 0
        }

        body.swal2-no-backdrop .swal2-container.swal2-bottom-end,
        body.swal2-no-backdrop .swal2-container.swal2-bottom-right {
            right: 0;
            bottom: 0
        }

        @media print {
            body.swal2-shown:not(.swal2-no-backdrop):not(.swal2-toast-shown) {
                overflow-y: scroll !important
            }

            body.swal2-shown:not(.swal2-no-backdrop):not(.swal2-toast-shown)>[aria-hidden=true] {
                display: none
            }

            body.swal2-shown:not(.swal2-no-backdrop):not(.swal2-toast-shown) .swal2-container {
                position: static !important
            }
        }

        body.swal2-toast-shown .swal2-container {
            background-color: transparent
        }

        body.swal2-toast-shown .swal2-container.swal2-top {
            top: 0;
            right: auto;
            bottom: auto;
            left: 50%;
            transform: translateX(-50%)
        }

        body.swal2-toast-shown .swal2-container.swal2-top-end,
        body.swal2-toast-shown .swal2-container.swal2-top-right {
            top: 0;
            right: 0;
            bottom: auto;
            left: auto
        }

        body.swal2-toast-shown .swal2-container.swal2-top-left,
        body.swal2-toast-shown .swal2-container.swal2-top-start {
            top: 0;
            right: auto;
            bottom: auto;
            left: 0
        }

        body.swal2-toast-shown .swal2-container.swal2-center-left,
        body.swal2-toast-shown .swal2-container.swal2-center-start {
            top: 50%;
            right: auto;
            bottom: auto;
            left: 0;
            transform: translateY(-50%)
        }

        body.swal2-toast-shown .swal2-container.swal2-center {
            top: 50%;
            right: auto;
            bottom: auto;
            left: 50%;
            transform: translate(-50%, -50%)
        }

        body.swal2-toast-shown .swal2-container.swal2-center-end,
        body.swal2-toast-shown .swal2-container.swal2-center-right {
            top: 50%;
            right: 0;
            bottom: auto;
            left: auto;
            transform: translateY(-50%)
        }

        body.swal2-toast-shown .swal2-container.swal2-bottom-left,
        body.swal2-toast-shown .swal2-container.swal2-bottom-start {
            top: auto;
            right: auto;
            bottom: 0;
            left: 0
        }

        body.swal2-toast-shown .swal2-container.swal2-bottom {
            top: auto;
            right: auto;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%)
        }

        body.swal2-toast-shown .swal2-container.swal2-bottom-end,
        body.swal2-toast-shown .swal2-container.swal2-bottom-right {
            top: auto;
            right: 0;
            bottom: 0;
            left: auto
        }

        body.swal2-toast-column .swal2-toast {
            flex-direction: column;
            align-items: stretch
        }

        body.swal2-toast-column .swal2-toast .swal2-actions {
            flex: 1;
            align-self: stretch;
            height: 2.2em;
            margin-top: .3125em
        }

        body.swal2-toast-column .swal2-toast .swal2-loading {
            justify-content: center
        }

        body.swal2-toast-column .swal2-toast .swal2-input {
            height: 2em;
            margin: .3125em auto;
            font-size: 1em
        }

        body.swal2-toast-column .swal2-toast .swal2-validation-message {
            font-size: 1em
        }
    </style>
    <?php

    use CodeIgniter\I18n\Time;
    use App\Models\SystemModel;
    use App\Models\UsersModel;
    use App\Models\TasksModel;
    use App\Models\LanguageModel;
    use App\Models\RentalModel;
    use App\Models\ConstantsModel;
    use App\Models\ProjectsModel;
    use App\Models\TasknotesModel;
    use App\Models\TaskfilesModel;
    use App\Models\TrackgoalsModel;
    use App\Models\TaskdiscussionModel;

    $SystemModel = new SystemModel();
    $UsersModel = new UsersModel();
    $TasksModel = new TasksModel();
    $LanguageModel = new LanguageModel();
    $ProjectsModel = new ProjectsModel();
    $TasknotesModel = new TasknotesModel();
    $ConstantsModel = new ConstantsModel();
    $TaskfilesModel = new TaskfilesModel();
    $RentalModel = new RentalModel();
    $TrackgoalsModel = new TrackgoalsModel();
    $TaskdiscussionModel = new TaskdiscussionModel();






    $startDate = new \DateTime($rental['invoice_date']);
    $endDate   = new \DateTime($rental['invoice_due_date']);
    $diff      = $startDate->diff($endDate);
    $totalDays = $diff->days;
    ?>
</head>

<body>
    <div class="row">
        <!-- [ basic-alert ] start -->
        <div class="col-md-12">
            <!-- [ Invoice ] start -->
            <div class="container">
                <div>
                    <div class="card" id="printTable">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12 invoice-contact">
                                    <div class="invoice-box row">
                                        <div class="col-md-12">
                                            <table class="table table-responsive invoice-table table-borderless">
                                                <tbody>
                                                    <tr>
                                                        <td>
                                                            <a href="#!">
                                                                <img class="img-fluid" width="171" height="30" src="https://istanakomputer.com/HRIS/uploads/logo/other/387902_650.jpg" alt="">
                                                            </a>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-12"></div>
                            </div>
                            <div class="row invoive-info d-print-inline-flex">
                                <div class="col-md-6 invoice-client-info">
                                    <h6>Rental Information :</h6>
                                    <h6 class="m-0" style="font-weight:bold"><?= esc($rental['invoice_number']) ?></h6>
                                    <p class="m-0 m-t-10">WhatsApp : <?= esc($rental['whatsapp']) ?></p>
                                    <p class="m-0"> <?= esc($rental['provinsi_current']) ?> , <?= esc($rental['kabupaten_current']) ?><br>
                                        <?= esc($rental['kecamatan_current']) ?>, <?= esc($rental['desa_current']) ?></p>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-responsive invoice-table invoice-order table-borderless">
                                        <tbody>
                                            <tr>

                                                <th>Nama Pelanggan :</th>
                                                <td>&nbsp;<strong><?= esc($rental['nama_pribadi']) ?></strong></td>
                                            </tr>
                                            <tr>
                                                <th>Invoice Date :</th>
                                                <td><?= Time::parse($rental['invoice_date'])->toLocalizedString('d MMMM yyyy') ?></td>
                                            </tr>
                                            <tr>
                                                <th>Due Date :</th>
                                                <td><?= Time::parse($rental['invoice_due_date'])->toLocalizedString('d MMMM yyyy') ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="table-responsive">
                                        <table class="table invoice-detail-table">
                                            <thead>
                                                <tr class="thead-default">
                                                    <th>Laptop</th>
                                                    <th>QTY</th>
                                                    <th>Jaminan</th>
                                                    <th>Total Hari</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>


                                                    <!-- In your table -->
                                                    <td>
                                                        <?= esc($laptopNames[$rental['laptop_id']] ?? 'Tidak Diketahui') ?>
                                                    </td>
                                                    <td><?= esc($rental['total_laptop']) ?> unit</td>
                                                    <td><?= esc(implode(', ', $jaminanNames)) ?></td>
                                                    <td><?= $totalDays ?> hari</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <table class="table table-responsive invoice-table invoice-total">
                                        <tbody>
                                            <tr>
                                                <th>Total :</th>
                                                <td>&nbsp;IDR&nbsp;Rp <?= number_format($totalPrice, 0, ',', '.') ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <h6>Notes</h6>
                                    <p><?= esc($rental['notes']) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row text-center d-print-none">
                        <div class="col-sm-12 invoice-btn-group text-center">
                            <button type="button" class="btn btn-print-invoice waves-effect waves-light btn-primary m-b-10">Print</button>
                        </div>
                    </div>
                </div>
            </div>
            <!-- [ Invoice ] end -->
        </div>
        <!-- [ basic-alert ] end -->
    </div>
    <style type="text/css">
        #ui-datepicker-div {
            z-index: 1100 !important;
        }

        .modal-backdrop {
            z-index: 1091 !important;
        }

        .modal {
            z-index: 1100 !important;
        }

        .popover {
            z-index: 1100 !important;
        }
    </style>
    <div class="modal fade show delete-modal" role="dialog" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        Are you sure you want to delete this record? </h5>
                    <button type="button" class="close" data-dismiss="modal"> <span aria-hidden="true">×</span> </button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger"> <strong>
                            You won't be able to revert this! </strong> </div>
                </div>
                <form action="https://istanakomputer.com/HRIS/erp/transaction-details/s9mGKwrhdx1DPv90e8EzrJn7SRvs-zV0GHdadxqmvDE" name="delete_record" id="delete_record" autocomplete="off" role="form" method="post" accept-charset="utf-8">
                    <input type="hidden" name="csrf_token" value="36fb2b0117e40c0c1da701204b1eedc5">
                    <input type="hidden" name="_method" value="DELETE">

                    <input type="hidden" name="_token" value="000">
                    <div class="modal-footer">
                        <input type="hidden" name="token_type" value="0" id="token_type">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary ladda-button" data-style="expand-right"><span class="ladda-label">Confirm</span><span class="ladda-spinner"></span></button>
                        <div style="display:none"><label>Bot Will Fill This Field</label><input type="text" name="ciapp_check" value=""></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal view-modal-data fade" id="notification-modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content" id="ajax_view_modal"></div>
        </div>
    </div>
    <div class="modal fade show edit-modal-data" role="dialog" aria-labelledby="edit-modal-data" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" id="ajax_modal"></div>
        </div>
    </div>
    <div class="modal fade show payroll-modal-data" role="dialog" aria-labelledby="edit-modal-data" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content" id="ajax_payroll_modal"></div>
        </div>
    </div>
    <script type="text/javascript">
        var xin_system = {
            "setting_id": "1",
            "application_name": "Integrated Apps",
            "company_name": "Super Apps",
            "trading_name": "LG-859636",
            "registration_no": "RG-741526333",
            "government_tax": "Tx-8593214014",
            "company_type_id": "3",
            "email": "info@timehrm.com",
            "contact_number": "+21258-9636",
            "country": "119",
            "address_1": "9856 Mandani Road",
            "address_2": "Columbia YH POL",
            "city": "Missouri",
            "zipcode": "45896",
            "state": "Missouri",
            "default_currency": "IDR",
            "is_ssl_available": "0",
            "currency_converter": "a:163:{s:3:\"IDR\";s:4:\"1000\";s:3:\"AED\";s:8:\"0.000218\";s:3:\"AFN\";s:7:\"0.00421\";s:3:\"ALL\";s:7:\"0.00513\";s:3:\"AMD\";s:6:\"0.0229\";s:3:\"ANG\";s:8:\"0.000106\";s:3:\"AOA\";s:6:\"0.0541\";s:3:\"ARS\";s:6:\"0.0698\";s:3:\"AUD\";s:6:\"9.3E-5\";s:3:\"AWG\";s:8:\"0.000106\";s:3:\"AZN\";s:6:\"0.0001\";s:3:\"BAM\";s:8:\"0.000102\";s:3:\"BBD\";s:8:\"0.000119\";s:3:\"BDT\";s:7:\"0.00722\";s:3:\"BGN\";s:8:\"0.000102\";s:3:\"BHD\";s:6:\"2.2E-5\";s:3:\"BIF\";s:5:\"0.175\";s:3:\"BMD\";s:6:\"5.9E-5\";s:3:\"BND\";s:6:\"7.8E-5\";s:3:\"BOB\";s:8:\"0.000409\";s:3:\"BRL\";s:8:\"0.000337\";s:3:\"BSD\";s:6:\"5.9E-5\";s:3:\"BTN\";s:7:\"0.00506\";s:3:\"BWP\";s:8:\"0.000808\";s:3:\"BYN\";s:8:\"0.000194\";s:3:\"BZD\";s:8:\"0.000119\";s:3:\"CAD\";s:6:\"8.2E-5\";s:3:\"CDF\";s:4:\"0.17\";s:3:\"CHF\";s:6:\"4.9E-5\";s:3:\"CLP\";s:6:\"0.0557\";s:3:\"CNY\";s:8:\"0.000432\";s:3:\"COP\";s:5:\"0.254\";s:3:\"CRC\";s:6:\"0.0298\";s:3:\"CUP\";s:7:\"0.00142\";s:3:\"CVE\";s:7:\"0.00574\";s:3:\"CZK\";s:6:\"0.0013\";s:3:\"DJF\";s:6:\"0.0105\";s:3:\"DKK\";s:8:\"0.000389\";s:3:\"DOP\";s:7:\"0.00351\";s:3:\"DZD\";s:7:\"0.00781\";s:3:\"EGP\";s:7:\"0.00302\";s:3:\"ERN\";s:7:\"0.00089\";s:3:\"ETB\";s:7:\"0.00783\";s:3:\"EUR\";s:6:\"5.2E-5\";s:3:\"FJD\";s:8:\"0.000133\";s:3:\"FKP\";s:6:\"4.4E-5\";s:3:\"FOK\";s:8:\"0.000389\";s:3:\"GBP\";s:6:\"4.4E-5\";s:3:\"GEL\";s:8:\"0.000161\";s:3:\"GGP\";s:6:\"4.4E-5\";s:3:\"GHS\";s:8:\"0.000898\";s:3:\"GIP\";s:6:\"4.4E-5\";s:3:\"GMD\";s:7:\"0.00427\";s:3:\"GNF\";s:5:\"0.514\";s:3:\"GTQ\";s:8:\"0.000455\";s:3:\"GYD\";s:6:\"0.0123\";s:3:\"HKD\";s:7:\"0.00046\";s:3:\"HNL\";s:7:\"0.00153\";s:3:\"HRK\";s:8:\"0.000392\";s:3:\"HTG\";s:7:\"0.00767\";s:3:\"HUF\";s:6:\"0.0212\";s:3:\"ILS\";s:8:\"0.000216\";s:3:\"IMP\";s:6:\"4.4E-5\";s:3:\"INR\";s:7:\"0.00506\";s:3:\"IQD\";s:6:\"0.0769\";s:3:\"IRR\";s:4:\"2.57\";s:3:\"ISK\";s:7:\"0.00754\";s:3:\"JEP\";s:6:\"4.4E-5\";s:3:\"JMD\";s:7:\"0.00935\";s:3:\"JOD\";s:6:\"4.2E-5\";s:3:\"JPY\";s:7:\"0.00845\";s:3:\"KES\";s:7:\"0.00764\";s:3:\"KGS\";s:6:\"0.0051\";s:3:\"KHR\";s:5:\"0.234\";s:3:\"KID\";s:6:\"9.3E-5\";s:3:\"KMF\";s:6:\"0.0256\";s:3:\"KRW\";s:6:\"0.0849\";s:3:\"KWD\";s:6:\"1.8E-5\";s:3:\"KYD\";s:6:\"4.9E-5\";s:3:\"KZT\";s:6:\"0.0306\";s:3:\"LAK\";s:4:\"1.29\";s:3:\"LBP\";s:4:\"5.31\";s:3:\"LKR\";s:6:\"0.0178\";s:3:\"LRD\";s:6:\"0.0118\";s:3:\"LSL\";s:7:\"0.00111\";s:3:\"LYD\";s:8:\"0.000321\";s:3:\"MAD\";s:8:\"0.000548\";s:3:\"MDL\";s:7:\"0.00101\";s:3:\"MGA\";s:5:\"0.269\";s:3:\"MKD\";s:6:\"0.0032\";s:3:\"MMK\";s:5:\"0.171\";s:3:\"MNT\";s:5:\"0.212\";s:3:\"MOP\";s:8:\"0.000473\";s:3:\"MRU\";s:7:\"0.00234\";s:3:\"MUR\";s:7:\"0.00267\";s:3:\"MVR\";s:8:\"0.000912\";s:3:\"MWK\";s:5:\"0.102\";s:3:\"MXN\";s:7:\"0.00116\";s:3:\"MYR\";s:8:\"0.000259\";s:3:\"MZN\";s:7:\"0.00375\";s:3:\"NAD\";s:7:\"0.00111\";s:3:\"NGN\";s:6:\"0.0952\";s:3:\"NIO\";s:7:\"0.00217\";s:3:\"NOK\";s:8:\"0.000616\";s:3:\"NPR\";s:6:\"0.0081\";s:3:\"NZD\";s:6:\"9.9E-5\";s:3:\"OMR\";s:6:\"2.3E-5\";s:3:\"PAB\";s:6:\"5.9E-5\";s:3:\"PEN\";s:8:\"0.000218\";s:3:\"PGK\";s:8:\"0.000242\";s:3:\"PHP\";s:7:\"0.00335\";s:3:\"PKR\";s:6:\"0.0167\";s:3:\"PLN\";s:8:\"0.000223\";s:3:\"PYG\";s:5:\"0.474\";s:3:\"QAR\";s:8:\"0.000216\";s:3:\"RON\";s:8:\"0.000259\";s:3:\"RSD\";s:7:\"0.00609\";s:3:\"RUB\";s:7:\"0.00492\";s:3:\"RWF\";s:6:\"0.0829\";s:3:\"SAR\";s:8:\"0.000222\";s:3:\"SBD\";s:8:\"0.000494\";s:3:\"SCR\";s:7:\"0.00086\";s:3:\"SDG\";s:6:\"0.0262\";s:3:\"SEK\";s:8:\"0.000569\";s:3:\"SGD\";s:6:\"7.8E-5\";s:3:\"SHP\";s:6:\"4.4E-5\";s:3:\"SLE\";s:7:\"0.00135\";s:3:\"SLL\";s:4:\"1.35\";s:3:\"SOS\";s:6:\"0.0336\";s:3:\"SRD\";s:7:\"0.00215\";s:3:\"SSP\";s:5:\"0.269\";s:3:\"STN\";s:7:\"0.00128\";s:3:\"SYP\";s:4:\"0.76\";s:3:\"SZL\";s:7:\"0.00111\";s:3:\"THB\";s:7:\"0.00198\";s:3:\"TJS\";s:8:\"0.000637\";s:3:\"TMT\";s:8:\"0.000207\";s:3:\"TND\";s:8:\"0.000176\";s:3:\"TOP\";s:8:\"0.000142\";s:3:\"TRY\";s:7:\"0.00227\";s:3:\"TTD\";s:8:\"0.000403\";s:3:\"TVD\";s:6:\"9.3E-5\";s:3:\"TWD\";s:7:\"0.00192\";s:3:\"TZS\";s:5:\"0.158\";s:3:\"UAH\";s:7:\"0.00247\";s:3:\"UGX\";s:5:\"0.214\";s:3:\"USD\";s:6:\"5.9E-5\";s:3:\"UYU\";s:7:\"0.00249\";s:3:\"UZS\";s:4:\"0.75\";s:3:\"VES\";s:7:\"0.00501\";s:3:\"VND\";s:4:\"1.54\";s:3:\"VUV\";s:6:\"0.0072\";s:3:\"WST\";s:8:\"0.000164\";s:3:\"XAF\";s:6:\"0.0342\";s:3:\"XCD\";s:7:\"0.00016\";s:3:\"XCG\";s:8:\"0.000106\";s:3:\"XDR\";s:6:\"4.4E-5\";s:3:\"XOF\";s:6:\"0.0342\";s:3:\"XPF\";s:7:\"0.00621\";s:3:\"YER\";s:6:\"0.0145\";s:3:\"ZAR\";s:7:\"0.00111\";s:3:\"ZMW\";s:7:\"0.00166\";s:3:\"ZWL\";s:7:\"0.00159\";}",
            "notification_position": "toast-bottom-left",
            "notification_close_btn": "true",
            "notification_bar": "true",
            "date_format_xi": "Y-m-d",
            "enable_email_notification": "1",
            "email_type": "codeigniter",
            "logo": "Serverhub_logo.png",
            "favicon": "387902_650.jpg",
            "frontend_logo": "logo.png",
            "other_logo": "387902_650.jpg",
            "animation_effect": "fadeInDown",
            "animation_effect_modal": "tada",
            "animation_effect_topmenu": "tada",
            "default_language": "en",
            "system_timezone": "Asia\/Bishkek",
            "paypal_email": "your.paypal.email@domain.com",
            "paypal_sandbox": "yes",
            "paypal_active": "no",
            "stripe_secret_key": "sk_test_51IrqtWJck1huBCXGjafHHFZzzK28jEJq7dsRRzegUH9uQ5X7nYMhPwcSueFUlixy1M86E4o3LhZU1jsSYgCAclNW00BXVEUbwX",
            "stripe_publishable_key": "pk_test_51IrqtWJck1huBCXGe7b6UalwItsUyRcMaqRgiWINpavr859Rcd3XYLnlm3pI9rVV3cVkaLKSIQMgTxupa6774r3b00PkCajPhD",
            "stripe_active": "yes",
            "online_payment_account": "2",
            "invoice_terms_condition": "lorem ipsum dolor sit",
            "enable_sms_notification": "0",
            "sms_from": "",
            "sms_service_plan_id": null,
            "sms_bearer_token": null,
            "auth_background": "4910284",
            "hr_version": "1.0.0",
            "hr_release_date": "2021-05-09",
            "ringtone": "taco-bell-bong-sfx.mp3",
            "default_user_role": "21",
            "updated_at": "09-05-2021 06:36:23"
        };
    </script>
    <!-- Core scripts -->

    <!-- Required Js -->
    <script src="https://istanakomputer.com/HRIS/assets/js/vendor-all.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/plugins/jquery-ui/jquery-ui.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/js/plugins/bootstrap.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/js/plugins/feather.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/js/pcoded.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/js/plugins/clipboard.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/js/uikit.min.js"></script>
    <div class="pc-example-modal"><a href="javascript:void(0)" class="md-pc-example-modal-copy"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-clipboard">
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
            </svg></a><a href="javascript:void(0)" class="pc-example-modal-close"><svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" class="css-i6dzq1">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg></a>
        <div class="scroll-div">
            <div class="pc-example-modal-content"></div>
        </div>
    </div>
    <script src="https://istanakomputer.com/HRIS/assets/js/plugins/jquery.dataTables.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/js/plugins/dataTables.bootstrap4.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/js/plugins/select2.full.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/plugins/toastr/toastr.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/plugins/sweetalert2/sweetalert2@10.js"></script>
    <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/plugins/ladda/ladda.css">
    <script src="https://istanakomputer.com/HRIS/assets/plugins/spin/spin.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/plugins/ladda/ladda.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/plugins/moment/moment.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/plugins/bootstrap-material-datetimepicker/bootstrap-material-datetimepicker.js"></script>

    <script src="https://istanakomputer.com/HRIS/assets/plugins/colorpicker/bootstrap-colorpicker.js"></script>
    <link href="https://istanakomputer.com/HRIS/assets/plugins/colorpicker/bootstrap-colorpicker.css" rel="stylesheet">
    <script src="https://istanakomputer.com/HRIS/assets/js/plugins/jquery.bootstrap.wizard.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/js/plugins/jquery.barrating.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/js/plugins/isotope.pkgd.min.js"></script>

    <!-- <script src="https://istanakomputer.com/HRIS/assets/js/plugins/jquery.barrating.min.js"></script> -->
    <script>
        $('.date').bootstrapMaterialDatePicker({
            weekStart: 0,
            time: false,
            clearButton: false,
            format: 'YYYY-MM-DD',
            lang: 'en'
        });
        $('.timepicker').bootstrapMaterialDatePicker({
            date: false,
            shortTime: true,
            format: 'HH:mm',
            lang: 'en'
        });
        $('.hr_month_year').datepicker({
            changeMonth: true,
            changeYear: true,
            showButtonPanel: true,
            dateFormat: 'yy-mm',
            yearRange: '1950:' + (new Date().getFullYear() + 15),
            beforeShow: function(input) {
                $(input).datepicker("widget").addClass('hide-calendar');
            },
            onClose: function(dateText, inst) {
                var month = $("#ui-datepicker-div .ui-datepicker-month :selected").val();
                var year = $("#ui-datepicker-div .ui-datepicker-year :selected").val();
                $(this).datepicker('setDate', new Date(year, month, 1));
                $(this).datepicker('widget').removeClass('hide-calendar');
                $(this).datepicker('widget').hide();
            }

        });
    </script>
    <script>
        $(function() {
            $('#ex20a').on('click', function(e) {
                $('#ex20a')
                    .parent()
                    .find(' >.well')
                    .toggle()
                    .find('input')
                    .slider('relayout');
                e.preventDefault();
            });
        });
        // [ rating-fontawesome ]
        $('.star-rating').barrating({
            theme: 'fontawesome-stars',
            showSelectedRating: false
        });
        $('.bar-rating').barrating('show', {
            theme: 'bars-1to10',
        });
        var currentRating = $('#demo-fontawesome-o').data('current-rating');
        $('#demo-fontawesome-o').barrating({
            theme: 'fontawesome-stars-o',
            showSelectedRating: false,
            initialRating: $('#demo-fontawesome-o').data('current-rating'),
            hoverState: false,
            readonly: false,
            clickState: false,
        });
        // init Isotope
        var $grid = $('.grid').isotope({
            itemSelector: '.element-item',
            layoutMode: 'fitRows',
            getSortData: {
                name: '.name',
                symbol: '.symbol',
                number: '.number parseInt',
                category: '[data-category]',
            }
        });

        // bind filter button click
        $('#filters').on('click', 'button', function() {
            var filterValue = $(this).attr('data-filter');
            $grid.isotope({
                filter: filterValue
            });
        });
        $('#filters-side').on('click', 'button', function() {
            var filterValue = $(this).attr('data-filter');
            $grid.isotope({
                filter: filterValue
            });
        });
        // change active class on buttons
        $('.button-group').each(function(i, buttonGroup) {
            var $buttonGroup = $(buttonGroup);
            $buttonGroup.on('click', 'button', function() {
                $buttonGroup.find('.active').removeClass('active');
                $(this).addClass('active');
            });
        });
    </script>
    <script>
        $('.chk-indeterminate').prop('indeterminate', true);
    </script>
    <script type="application/javascript">
        $(document).ready(function() {
            $('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
            $('[data-plugin="select_hrm"]').select2({
                width: '100%'
            });
            $('.demo-movie').barrating('show', {
                theme: 'bars-movie'
            });
            $('.hr_color').colorpicker({
                format: 'auto'
            });
            //Ladda.bind('button[type=submit]');
            toastr.options.closeButton = true;
            toastr.options.progressBar = true;
            toastr.options.timeOut = 3000;
            toastr.options.preventDuplicates = true;
            toastr.options.positionClass = "toast-bottom-left";
        });
    </script>
    <script type="application/javascript">
        $(document).ready(function() {
            Ladda.bind('button[type=submit]');
        });
    </script>

    <script type="text/javascript">
        var desk_url = 'https://istanakomputer.com/HRIS/erp/desk';
        var processing_request = 'You are redirecting to dashboard..';
    </script>
    <script type="text/javascript">
        var dt_lengthMenu = 'Show _MENU_ entries';
    </script>
    <script type="text/javascript">
        var dt_zeroRecords = 'No records available';
    </script>
    <script type="text/javascript">
        var dt_info = 'Showing _START_ to _END_ of _TOTAL_ records';
    </script>
    <script type="text/javascript">
        var dt_infoEmpty = 'No records available';
    </script>
    <script type="text/javascript">
        var dt_infoFiltered = '(filtered from _MAX_ total records)';
    </script>
    <script type="text/javascript">
        var dt_search = 'Search';
    </script>
    <script type="text/javascript">
        var dt_first = 'First';
    </script>
    <script type="text/javascript">
        var dt_previous = 'Previous';
    </script>
    <script type="text/javascript">
        var dt_next = 'Next';
    </script>
    <script type="text/javascript">
        var dt_last = 'Last';
    </script>
    <script type="text/javascript">
        var main_url = 'https://istanakomputer.com/HRIS/erp/';
    </script>
    <script type="text/javascript">
        var processing_request = 'You are redirecting to dashboard..';
    </script>
    <script type="text/javascript">
        var request_submitted = 'Request Submitted.';
    </script>

    <script type="text/javascript" src="https://istanakomputer.com/HRIS/assets/plugins/kendo/kendo.all.min.js"></script>
    <script src="https://istanakomputer.com/HRIS/assets/plugins/kendo/kendo.timezones.min.js"></script>
    <script type="application/javascript" src="https://istanakomputer.com/HRIS/module_scripts/finance_deposit.js"></script>

    <script>
        $(".editor").kendoEditor({
            resizable: {
                content: true,
                toolbar: true
            }
        });
    </script>
    <script>
        $('.btn-print-invoice').on('click', function() {
            var link2 = document.createElement('link');
            link2.innerHTML =
                '<style>@media print{*,::after,::before{text-shadow:none!important;box-shadow:none!important}a:not(.btn){text-decoration:underline}abbr[title]::after{content:" ("attr(title) ")"}pre{white-space:pre-wrap!important}blockquote,pre{border:1px solid #adb5bd;page-break-inside:avoid}thead{display:table-header-group}img,tr{page-break-inside:avoid}h2,h3,p{orphans:3;widows:3}h2,h3{page-break-after:avoid}@page{size:a3}body{min-width:992px!important}.container{min-width:992px!important}.navbar{display:none}.badge{border:1px solid #000}.table{border-collapse:collapse!important}.table td,.table th{background-color:#fff!important}.table-bordered td,.table-bordered th{border:1px solid #dee2e6!important}.table-dark{color:inherit}.table-dark tbody+tbody,.table-dark td,.table-dark th,.table-dark thead th{border-color:#dee2e6}.table .thead-dark th{color:inherit;border-color:#dee2e6}}.page-header{display:none;}</style>';

            document.getElementsByTagName('head')[0].appendChild(link2);
            window.print();
        });
    </script>
    <script type="text/javascript">
        // Counter untuk penomoran item baru
        var newItemCounter = 1;
        $(document).ready(function() {
            // Handler untuk tombol Add Item (untuk menambahkan item baru)
            $('#add-invoice-item').on('click', function(e) {
                e.preventDefault();
                var newRow = '' +
                    '<div class="row item-row">' +
                    // Kolom nomor untuk item baru
                    '<div class="col-md-1 d-flex align-items-center justify-content-center">' +
                    '<label class="mb-0">New ' + newItemCounter + '</label>' +
                    '</div>' +
                    // Kolom input item baru
                    '<div class="col-md-9">' +
                    '<div class="form-group mb-1">' +
                    '<input type="text" class="form-control item_name" name="item_name[]" placeholder="Item Name">' +
                    '</div>' +
                    '</div>' +
                    // Kolom tombol hapus untuk item baru
                    '<div class="col-md-2 d-flex align-items-center mt-2">' +
                    '<button type="button" class="btn icon-btn btn-sm btn-outline-danger remove-invoice-item-new">' +
                    '<span class="fa fa-trash"></span>' +
                    '</button>' +
                    '</div>' +
                    '</div>';
                $('#item-list-new').append(newRow).fadeIn(500);
                newItemCounter++;
            });

            // Handler untuk menghapus baris item baru (delegasi karena ditambahkan dinamis)
            $(document).on('click', '.remove-invoice-item-new', function(e) {
                e.preventDefault();
                newItemCounter--;
                $(this).closest('.item-row').fadeOut(300, function() {
                    $(this).remove();
                });
            });
        });
    </script>

    <!-- Bubble Chat Scripts -->
    <script>

    </script>
</body>

</html>