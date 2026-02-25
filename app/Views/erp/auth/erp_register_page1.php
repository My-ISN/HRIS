<?php

use Config\Services;

$session = Services::session();

$xin_system = isset($xin_system) ? $xin_system : [
  'auth_background' => 'default',
  'company_name'    => 'Integrated Apps',
  'favicon'         => '387902_650.jpg'
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>Daftar Akun Baru | <?= $xin_system['company_name']; ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <link rel="icon" type="image/x-icon" href="<?= base_url('uploads/logo/favicon/' . $xin_system['favicon']); ?>">
  <link rel="stylesheet" href="<?= base_url('assets/fonts/font-awsome-pro/css/pro.min.css'); ?>">
  <link rel="stylesheet" href="<?= base_url('assets/fonts/feather.css'); ?>">
  <link rel="stylesheet" href="<?= base_url('assets/fonts/fontawesome.css'); ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/style.css'); ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/customizer.css'); ?>">
  <style>
    input[name="first_name"],
    input[name="last_name"] {
      text-transform: uppercase;
    }

    #profilePreview {
      width: 100px;
      height: 100px;
      border-radius: 50%;
      object-fit: cover;
      margin-bottom: 10px;
    }
  </style>
</head>

<body>
  <div class="auth-wrapper auth-v3">
    <div class="auth-content container">
      <?php if ($session->getFlashdata('error_msg')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <?= $session->getFlashdata('error_msg'); ?>
        </div>
      <?php endif; ?>
      <?php if ($session->getFlashdata('success_msg')): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <?= $session->getFlashdata('success_msg'); ?>
        </div>
      <?php endif; ?>
      <?php if (isset($validation)): ?>
        <div class="alert alert-danger">
          <?= $validation->listErrors(); ?>
        </div>
      <?php endif; ?>

      <div class="row justify-content-center">
        <div class="col-sm-8 col-md-6 col-lg-10">
          <div class="card">
            <div class="card-body">
              <h4 class="mb-3 f-w-600">Daftar Akun Baru</h4>
              <p class="text-muted mb-4">Silakan isi form di bawah untuk mendaftar sebagai customer.</p>

              <?= form_open_multipart('register'); ?>

              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group mb-4">
                    <label for="first_name">First Name</label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i data-feather="user"></i></span>
                      </div>
                      <input type="text" name="first_name" class="form-control" placeholder="First Name" value="<?= strtoupper(set_value('first_name')); ?>" required>
                    </div>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group mb-4">
                    <label for="last_name">Last Name</label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i data-feather="user"></i></span>
                      </div>
                      <input type="text" name="last_name" class="form-control" placeholder="Last Name" value="<?= strtoupper(set_value('last_name')); ?>" required>
                    </div>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group mb-4">
                    <label for="password">Password</label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i data-feather="lock"></i></span>
                      </div>
                      <input type="password" name="password" class="form-control" placeholder="Password" required>
                    </div>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group mb-4">
                    <label for="username">Username</label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i data-feather="user"></i></span>
                      </div>
                      <input type="text" name="username" class="form-control" placeholder="Username" value="<?= strtoupper(set_value('username')); ?>" required>
                    </div>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group mb-4">
                    <label for="contact_number">Contact Number</label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i data-feather="phone"></i></span>
                      </div>
                      <input type="number" name="contact_number" class="form-control" placeholder="Nomor Telepon" value="<?= set_value('contact_number'); ?>" required>
                    </div>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group mb-4">
                    <label for="gender">Gender</label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i data-feather="user-check"></i></span>
                      </div>
                      <select name="gender" class="form-control" required>
                        <option value="1" <?= set_select('gender', '1'); ?>>Male</option>
                        <option value="2" <?= set_select('gender', '2'); ?>>Female</option>
                      </select>
                    </div>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-sm-12">
                  <div class="form-group mb-3">
                    <label>Profile Picture Preview</label><br>
                    <img id="profilePreview" src="<?= base_url('uploads/clients/default/default_formal.png'); ?>" alt="Profile Preview">
                  </div>
                  <div>
                    <div>
                      <div class="form-group mb-4">
                        <label for="file">Profile Picture</label>
                        <div class="custom-file">
                          <input type="file" name="file" class="custom-file-input" id="file">
                          <label class="custom-file-label" for="file">Choose file</label>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="d-flex justify-content-between align-items-center mt-3">
                    <button type="submit" class="btn btn-primary">Register</button>
                    <div class="mt-3 text-center">
                      <p class="mb-0">Sudah punya akun? <a href="<?= site_url('erp/login'); ?>" class="text-primary">Login</a></p>
                    </div>
                  </div>

                  <?= form_close(); ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <script src="<?= base_url('assets/js/vendor-all.min.js'); ?>"></script>
      <script src="<?= base_url('assets/js/plugins/bootstrap.min.js'); ?>"></script>
      <script src="<?= base_url('assets/js/plugins/feather.min.js'); ?>"></script>
      <script src="<?= base_url('assets/js/pcoded.min.js'); ?>"></script>
      <script>
        document.addEventListener("DOMContentLoaded", function() {
          if (typeof feather !== 'undefined') {
            feather.replace();
          }
          const fileInput = document.getElementById('file');
          fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
              const reader = new FileReader();
              reader.onload = function(event) {
                document.getElementById('profilePreview').src = event.target.result;
              };
              reader.readAsDataURL(file);
              e.target.nextElementSibling.innerText = file.name;
            }
          });
        });
      </script>
</body>

</html>