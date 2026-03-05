<?php
use App\Models\SystemModel;
$SystemModel = new SystemModel();
$xin_system = $SystemModel->where('setting_id', 1)->first();
$favicon = base_url().'/uploads/logo/favicon/'.$xin_system['favicon'];
$session = \Config\Services::session();
$request = \Config\Services::request();
$username = $session->get('sup_username');

// [NEW] Load Cookie Helper to check for Remember Me data
helper('cookie');
$rem_username = get_cookie('rem_username') ?? '';
$rem_password = get_cookie('rem_password') ?? '';
?>

<div class="auth-wrapper auth-v3">
  <div class="auth-content">
    <?php if($session->get('err_not_logged_in')){?>
    <div class="alert alert-danger alert-dismissible fade show">
      <button type="button" class="close" data-dismiss="alert">×</button>
      <?= $session->get('err_not_logged_in');?>
    </div>
    <?php } ?>
    <?php if($request->getVar('v')){?>
    <div class="alert alert-success alert-dismissible fade show">
      <button type="button" class="close" data-dismiss="alert">×</button>
      <?= lang('Frontend.xin_your_account_is_verified');?>
    </div>
    <?php } ?>
    <div class="card">
      <div class="row align-items-stretch text-center">
        <div class="col-md-6 img-card-side"> <img src="<?= base_url('assets/images/auth/'.$xin_system['auth_background'].'.jpg');?>" alt="" class="img-fluid"> </div>
        <div class="col-md-6">
            <div class="card-body">
              <div class="text-left">
                <h4 class="mb-3 f-w-600"><span class="text-primary">
                  <?= $xin_system['company_name'];?>
                  </span></h4>
                <p class="text-muted mb-4">
                  <?= lang('Login.xin_welcome_back_please_login');?>
                </p>
              </div>
              <?php $attributes = array('class' => 'form-timehrm', 'name' => 'erp-form', 'id' => 'erp-form', 'autocomplete' => 'off');?>
              <?php $hidden = array('user_id' => 0);?>
              <?= form_open('erp/auth/login', $attributes, $hidden);?>
              <div class="input-group mb-3">
                <div class="input-group-prepend"> <span class="input-group-text"><i data-feather="user"></i></span> </div>
                <input type="text" class="form-control" name="iusername" id="iusername" value="<?= esc($rem_username) ?>" placeholder="<?= lang('Login.xin_login_username');?>">
              </div>
                <div class="input-group mb-2">
                    <div class="input-group-prepend"> 
                        <span class="input-group-text"><i data-feather="lock"></i></span> 
                    </div>
                    <input type="password" class="form-control" id="ipassword" name="password" value="<?= esc($rem_password) ?>" placeholder="<?= lang('Login.xin_login_enter_password');?>">
                    <div class="input-group-append">
                        <button class="btn" type="button" id="togglePassword" style="border: 1px solid #ced4da; border-left: none; background: transparent;">
                            <i data-feather="eye" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>
              
              <div class="form-group text-left mb-4 mt-2">
                <div class="custom-control custom-checkbox d-inline-block">
                    <input type="checkbox" class="custom-control-input" name="remember_me" id="remember_me" <?= !empty($rem_username) ? 'checked' : '' ?>>
                    <label class="custom-control-label" for="remember_me" style="cursor:pointer;">Remember Me</label>
                </div>
                <div class="float-right"> 
                    <a href="<?= site_url('erp/forgot-password');?>" class="text-primary"><span><?= lang('Login.xin_forgot_password_link');?></span></a> 
                </div>
              </div>

              <div class="text-right mt-2">
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <a href="<?= site_url('register'); ?>" class="btn btn-outline-primary">Register</a>
                    <button type="submit" class="btn btn-primary">
                      <i class="fas fa-user-lock d-blockd"></i> <?= lang('Login.xin_login');?>
                    </button>
                </div>
              </div>
              <hr>
              <?= form_close(); ?>

              <!-- Google Login -->
              <div class="d-flex align-items-center my-3">
                <hr class="flex-grow-1 m-0"> <span class="mx-2 text-muted small">atau</span> <hr class="flex-grow-1 m-0">
              </div>
              <a href="<?= site_url('erp/auth/googlelogin'); ?>" class="btn btn-block d-flex align-items-center justify-content-center mb-2" style="gap:10px;background:#fff;color:#444;font-weight:500;border:1px solid #ddd;border-radius:6px;padding:10px;">
                <svg width="20" height="20" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.08 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.18 1.48-4.97 2.31-8.16 2.31-6.26 0-11.57-3.59-13.46-8.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                Masuk dengan Google
              </a>

            </div>
        </div>
      </div>
    </div>
  </div>
</div>