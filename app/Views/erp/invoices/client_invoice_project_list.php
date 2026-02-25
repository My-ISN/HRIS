<?php

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\RentalModel;
use App\Models\ConstantsModel;
use App\Models\ProductsssModel;

$session          = \Config\Services::session();
$usession         = $session->get('sup_username');

$UsersModel       = new UsersModel();
$RolesModel       = new RolesModel();
$SystemModel      = new SystemModel();
$RentalModel      = new RentalModel();
$ConstantsModel   = new ConstantsModel();
$ProductsssModel  = new ProductsssModel();

$user_info        = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$xin_system       = erp_company_settings();

// Ambil data invoice
if ($user_info['user_type'] == 'company') {
  // Tampilkan semua data tanpa filter
  $get_invoices   = $RentalModel->orderBy('rental_id', 'DESC')->paginate(8);
  $count_invoices = $RentalModel->countAllResults();
} else {
  // Tampilkan hanya data yang sesuai user dan status confirmed
  $get_invoices   = $RentalModel
    ->where('renter_id', $usession['sup_user_id'])
    ->where('status', 'confirmed')
    ->orderBy('rental_id', 'DESC')
    ->paginate(8);
  $count_invoices = $RentalModel
    ->where('renter_id', $usession['sup_user_id'])
    ->where('status', 'confirmed')
    ->countAllResults();
}

$pager = $RentalModel->pager;

// Hitung persentase status
$total_all = $RentalModel->countAllResults();
$unpaid    = $RentalModel->where('status', 'pending')->countAllResults();
$paid      = $RentalModel->where('status', 'confirmed')->countAllResults();

$unpaid = $total_all > 0 ? number_format(($unpaid / $total_all) * 100, 1, '.', '') : 0;
$paid   = $total_all > 0 ? number_format(($paid / $total_all) * 100, 1, '.', '') : 0;
?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item active">
      <a href="<?= site_url('erp/my-invoices-list'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon feather icon-calendar"></span><?= lang('Invoices.xin_billing_invoices'); ?>
        <div class="text-muted small"><?= lang('Invoices.xin_view_all_invoices'); ?></div>
      </a>
    </li>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/my-invoices-calendar'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-calendar-check"></span><?= lang('Dashboard.xin_invoice_calendar'); ?>
        <div class="text-muted small"><?= lang('Invoices.xin_view_invoice_calendar'); ?></div>
      </a>
    </li>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/my-invoice-payments-list'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon feather icon-credit-card"></span><?= lang('Dashboard.xin_acc_invoice_payments'); ?>
        <div class="text-muted small"><?= lang('Invoices.xin_view_paid_invoices'); ?></div>
      </a>
    </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<div class="card user-profile-list">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-bordered table-striped">
        <thead class="text-primary">
          <tr class="text-uppercase">
            <th><?= lang('Invoices.xin_invoice_no'); ?></th>
            <th><?= lang('Dashboard.dashboard_employee'); ?></th>
            <th><?= lang('Invoices.xin_created'); ?></th>
            <th><?= lang('Invoices.xin_due'); ?></th>
            <th><?= lang('Invoices.xin_amount'); ?></th>
            <th><?= lang('Main.xin_status'); ?></th>
            <th><?= lang('Main.xin_actions'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($get_invoices) < 1): ?>
            <tr>
              <td colspan="7" class="text-center text-muted"><?= lang('Main.xin_no_data_found'); ?></td>
            </tr>
          <?php else: ?>
            <?php foreach ($get_invoices as $r):
              $invoice_date     = set_date_format($r['invoice_date']);
              $invoice_due_date = set_date_format($r['invoice_due_date']);

              // Ambil info produk
              $product = $ProductsssModel->where('product_id', $r['laptop_id'])->first();
              $purchase_price = floatval($product['purchase_price'] ?? 0.0);
              $invoice_total = number_to_currency($purchase_price, $xin_system['default_currency'], null, 2);

              // Ambil info penyewa
              $client_info = $UsersModel->where('user_id', $r['renter_id'])->first();
              $iclient_info = $client_info ? $client_info['first_name'] . ' ' . $client_info['last_name'] : '--';

              // Status badge
              $status_text = $r['status'] == 'confirmed'
                ? '<span class="badge badge-light-primary">' . lang('Invoices.xin_paid') . '</span>'
                : '<span class="badge badge-light-danger">' . lang('Invoices.xin_unpaid') . '</span>';
            ?>
              <tr>
                <td><?= $r['invoice_number']; ?></td>
                <td><?= $iclient_info; ?></td>
                <td><?= $invoice_date; ?></td>
                <td><?= $invoice_due_date; ?></td>
                <td><?= $invoice_total; ?></td>
                <td><?= $status_text; ?></td>
                <td>
                  <div class="d-inline-block">
                    <!-- Tombol View -->
                    <a href="<?= site_url('erp/rental-detail/' . uencode($r['rental_id'])); ?>"
                      class="btn btn-primary btn-sm"
                      data-toggle="tooltip" data-placement="top"
                      title="<?= lang('Main.xin_view'); ?>"><i class="fas fa-eye m-0"></i></a>

                    <!-- Dropdown Aksi Lain -->
                    <div class="btn-group">
                      <button type="button" class="btn btn-primary btn-sm dropdown-toggle"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-bars"></i>
                      </button>
                      <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item"
                          href="<?= site_url('erp/print-order/' . uencode($r['rental_id'])); ?>">
                          <i class="fas fa-download mr-2"></i> <?= lang('Invoices.xin_download_invoice'); ?>
                        </a>
                      </div>
                    </div>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <hr>
    <div class="p-2">
      <?= $pager->links(); ?>
    </div>
  </div>
</div>