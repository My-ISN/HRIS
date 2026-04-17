<?php

use App\Models\UsersModel;
use App\Models\InvoicesModel;

$session       = \Config\Services::session();
$usession      = $session->get('sup_username');
$UsersModel    = new UsersModel();
$InvoicesModel = new InvoicesModel();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

$q = $InvoicesModel->where('rental_id >', 0)->orderBy('invoice_id', 'DESC');

if ($user_info['user_type'] == 'company') {
    $q->where('company_id', $usession['sup_user_id']);
} elseif ($user_info['user_type'] == 'staff') {
    $q->where('company_id', $user_info['company_id']);
} else {
    // customer
    $q->where('client_id', $usession['sup_user_id']);
}

$get_invoices = $q->paginate(15);
$pager        = $InvoicesModel->pager;
?>

<div class="card user-profile-list">
  <div class="card-header">
    <h5><i class="feather icon-credit-card mr-2"></i> Invoice Payments</h5>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-bordered table-striped">
        <thead class="text-primary">
          <tr class="text-uppercase">
            <th>Invoice #</th>
            <th>Nama</th>
            <th>Tgl Invoice</th>
            <th>Jatuh Tempo</th>
            <th>Total</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($get_invoices)): ?>
          <tr><td colspan="7" class="text-center text-muted">Tidak ada data</td></tr>
          <?php else: ?>
          <?php foreach ($get_invoices as $inv):
            $client  = !empty($inv['client_id']) ? $UsersModel->find($inv['client_id']) : null;
            $nama    = $client ? trim($client['first_name'].' '.$client['last_name']) : '-';
            $isPaid  = ($inv['status'] == 1);
            $badge   = $isPaid
              ? '<span class="badge badge-success">Paid</span>'
              : '<span class="badge badge-danger">Un Paid</span>';
          ?>
          <tr class="<?= $isPaid ? 'table-success' : '' ?>">
            <td><?= esc($inv['invoice_number']) ?></td>
            <td><?= esc($nama) ?></td>
            <td><?= !empty($inv['invoice_date'])     ? date('d M Y', strtotime($inv['invoice_date']))     : '-' ?></td>
            <td><?= !empty($inv['invoice_due_date']) ? date('d M Y', strtotime($inv['invoice_due_date'])) : '-' ?></td>
            <td><strong>Rp <?= number_format($inv['grand_total'] ?? 0, 0, ',', '.') ?></strong></td>
            <td><?= $badge ?></td>
            <td>
              <?php if (!empty($inv['rental_id'])): ?>
              <div class="btn-group" role="group">
                <a href="<?= site_url('erp/rentals/invoice/'.$inv['rental_id']) ?>"
                   class="btn btn-info btn-sm"
                   title="View Invoice">
                  <i class="fas fa-eye m-0"></i>
                </a>
                <a href="<?= site_url('erp/rentals/download-invoice/'.$inv['rental_id']) ?>"
                   class="btn btn-<?= $isPaid ? 'success' : 'secondary' ?> btn-sm"
                   title="Download Invoice">
                  <i class="fas fa-download m-0"></i>
                </a>
              </div>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <hr>
    <div class="p-2"><?= $pager->links() ?></div>
  </div>
</div>
