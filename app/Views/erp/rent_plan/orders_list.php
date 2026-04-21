<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$xin_system = $SystemModel->where('setting_id', 1)->first();

$session = \Config\Services::session();
$usession = $session->get('sup_username');

$user_info_raw = $UsersModel->find($usession['sup_user_id']);
$user_info = is_object($user_info_raw) ? (array)$user_info_raw : $user_info_raw;

?>
<div class="row">
  <div class="col-sm-12">
    <div class="card">
      <div class="card-header">
        <h5><?= lang('Dashboard.xin_all_order_history'); ?> / Riwayat Pesanan</h5>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-striped table-bordered text-center align-middle">
            <thead class="bg-primary text-white">
              <tr>
                <th>Order Number</th>
                <?php if($user_info['user_type'] != 'customer'): ?>
                <th>Customer</th>
                <?php endif; ?>
                <th>Tipe</th>
                <th>Status Pembayaran</th>
                <th>Status Order</th>
                <th>Total</th>
                <th>Metode</th>
                <th>Tanggal Order</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($orders) && is_array($orders)): ?>
                <?php foreach ($orders as $o): ?>
                  <?php
                    $customerData = $UsersModel->find($o['user_id']);
                    $customerName = is_array($customerData) ? $customerData['first_name'] . ' ' . $customerData['last_name'] : ($customerData->first_name ?? 'Unknown');
                    
                    $typeBadge = ($o['order_type'] == 'purchase') ? '<span class="badge bg-success">Pembelian</span>' : '<span class="badge bg-info">Sewa</span>';
                    
                    $payBadge = 'bg-secondary';
                    if($o['payment_status'] == 'paid') $payBadge = 'bg-success';
                    if($o['payment_status'] == 'unpaid') $payBadge = 'bg-warning text-dark';
                    
                    $ordBadge = 'bg-secondary';
                    if($o['order_status'] == 'completed') $ordBadge = 'bg-success';
                    if($o['order_status'] == 'pending') $ordBadge = 'bg-warning text-dark';
                    if($o['order_status'] == 'processed') $ordBadge = 'bg-info';
                    if($o['order_status'] == 'shipping') $ordBadge = 'bg-primary';
                  ?>
                  <tr>
                    <td><strong><?= $o['order_number'] ?></strong></td>
                    <?php if($user_info['user_type'] != 'customer'): ?>
                    <td><?= $customerName ?></td>
                    <?php endif; ?>
                    <td><?= $typeBadge ?></td>
                    <td><span class="badge <?= $payBadge ?>"><?= ucfirst($o['payment_status']) ?></span></td>
                    <td><span class="badge <?= $ordBadge ?>"><?= ucfirst($o['order_status']) ?></span></td>
                    <td>Rp <?= number_format($o['grand_total'], 0, ',', '.') ?></td>
                    <td><?= $o['payment_method'] == 'cash' ? 'COD' : ucfirst($o['payment_method']) ?></td>
                    <td><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
                    <td>
                      <?php if($o['order_type'] == 'rental' && !empty($o['rental_id'])): ?>
                          <a href="<?= site_url('erp/rentals/detail/'.$o['rental_id']) ?>" class="btn btn-sm btn-light-primary" title="View Detail"><i class="feather icon-eye"></i></a>
                      <?php else: ?>
                          <a href="<?= site_url('erp/app-orders/detail/'.$o['id']) ?>" class="btn btn-sm btn-light-primary" title="View Detail"><i class="feather icon-eye"></i></a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="<?= ($user_info['user_type'] != 'customer') ? 9 : 8 ?>" class="text-center">Belum ada riwayat pesanan (Empty).</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <!-- Pagination -->
        <div class="mt-3">
          <?= $pager->links() ?>
        </div>
      </div>
    </div>
  </div>
</div>
