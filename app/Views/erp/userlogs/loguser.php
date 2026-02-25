<?php

use App\Models\UsersModel;
use App\Models\StaffdetailsModel;

$UsersModel = new UsersModel();
$StaffdetailsModel = new StaffdetailsModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<div class="row">
  <div class="col-md-12">
    <div class="card user-profile-list">
      <div class="card-header">
        <h5><?= lang('Main.xin_user_logs'); ?></h5>
      </div>
      <div class="card-body">
        <div class="card-datatable table-responsive">
          <table class="table table-striped table-bordered" id="xin_table_userlogs">
            <thead>
              <tr>
                <th>ID</th>
                <th>User</th>
                <th>Aksi</th>
                <th>Tabel</th>
                <th>ID Data</th>
                <th>Deskripsi</th>
                <th>Waktu</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($logs as $log): ?>
                <tr>
                  <td><?= esc($log['id']); ?></td>
                  <td><?= esc($log['user_id']); ?></td>
                  <td><?= esc($log['action']); ?></td>
                  <td><?= esc($log['table_name']); ?></td>
                  <td><?= esc($log['record_id']); ?></td>
                  <td><?= esc($log['description']); ?></td>
                  <td><?= esc($log['created_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>