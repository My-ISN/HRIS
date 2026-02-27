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
            </div>
        </div>
      </div>
    </div>
  </div>
</div>