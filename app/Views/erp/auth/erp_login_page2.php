<?php
use App\Models\SystemModel;
use App\Models\CompanysettingsModel;
$SystemModel = new SystemModel();
$CompanysettingsModel = new CompanysettingsModel();
$xin_system = $SystemModel->where('setting_id', 1)->first();
$xin_com_system = $CompanysettingsModel->where('setting_id', 1)->first();
$favicon = base_url().'/uploads/logo/favicon/'.$xin_system['favicon'];
$session = \Config\Services::session();
$request = \Config\Services::request();
$username = $session->get('sup_username');
?>
<!-- [ auth-signin ] start -->

<div class="auth-wrapper align-items-stretch aut-bg-img">
  <div class="flex-grow-1">
    <div class="h-100 d-md-flex align-items-end auth-side-img">
      <div class="col-sm-10 auth-content w-auto"> <img src="<?= base_url();?>/uploads/logo/<?= $xin_system['logo'];?>" alt="" class="img-fluid my-4" height="40" width="138">
        <h4 class="text-white font-weight-normal">
          <?= $xin_com_system['login_page_text'];?>
        </h4>
      </div>
    </div>
    <div class="auth-side-form">
      <div class=" auth-content">
        <div class="text-center">
        	<img src="<?= base_url();?>/uploads/logo/other/<?= $xin_system['other_logo'];?>" alt="" class="img-fluid my-4" height="40" width="138">
          <h4 class="mb-3 f-w-600">
            <?= lang('Login.xin_welcome_to');?>
            <span class="text-primary">
            <?= $xin_system['company_name'];?>
            </span></h4>
          <p class="text-muted">
            <?= lang('Login.xin_welcome_back_please_login');?>
          </p>
        </div>
        <?php $attributes = array('class' => 'form-timehrm', 'name' => 'erp-form', 'id' => 'erp-form', 'autocomplete' => 'off');?>
        <?php $hidden = array('user_id' => 0);?>
        <?= form_open('erp/auth/login', $attributes, $hidden);?>
        <div class="input-group mb-3">
          <div class="input-group-prepend"> <span class="input-group-text"><i data-feather="user"></i></span> </div>
          <input type="text" class="form-control" name="iusername" id="iusername" placeholder="<?= lang('Login.xin_login_username');?>">
        </div>
<div class="input-group mb-4">
  <div class="input-group-prepend"> 
    <span class="input-group-text"><i data-feather="lock"></i></span> 
  </div>
  <input type="password" class="form-control" name="password" id="password" placeholder="<?= lang('Login.xin_login_enter_password');?>">
  
  <div class="input-group-append">
    <button class="btn" type="button" id="togglePassword" style="border: 1px solid #ced4da; border-left: none; background: transparent;">
      <i data-feather="eye" style="width: 16px; height: 16px;"></i>
    </button>
  </div>
</div>
        <button type="submit" class="btn btn-block btn-primary mb-0"><i class="fas fa-user-lock d-blockd"></i>
        <?= lang('Login.xin_login');?>
        </button>
        <?= form_close(); ?>

        <!-- Google Login -->
        <div class="my-3 d-flex align-items-center">
          <hr class="flex-grow-1"> <span class="mx-2 text-muted small">atau</span> <hr class="flex-grow-1">
        </div>
        <a href="<?= site_url('erp/auth/googlelogin'); ?>" class="btn btn-block btn-white border mb-3 d-flex align-items-center justify-content-center" style="gap:10px;background:#fff;color:#444;font-weight:500;">
          <svg width="20" height="20" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.08 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.18 1.48-4.97 2.31-8.16 2.31-6.26 0-11.57-3.59-13.46-8.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/><path fill="none" d="M0 0h48v48H0z"/></svg>
          Masuk dengan Google
        </a>

        <div class="text-center">
          <p class="mb-2 mt-4 text-muted"><a href="<?= site_url('erp/forgot-password');?>" class="f-w-400">
            <?= lang('Login.xin_forgot_password_link');?>
            </a></p>
        </div>
      </div>
    </div>
  </div>
</div>
