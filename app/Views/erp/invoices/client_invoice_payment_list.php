<?php
/*
* All Transactions - Finance View (Tanpa AJAX)
*/
?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
        <li class="nav-item clickable">
            <a href="<?= site_url('erp/my-invoices-list');?>" class="mb-3 nav-link">
                <span class="sw-done-icon feather icon-check-circle"></span>
                <span class="sw-icon feather icon-calendar"></span><?= lang('Invoices.xin_billing_invoices');?>
                <div class="text-muted small"><?= lang('Invoices.xin_view_all_invoices');?></div>
            </a>
        </li>
        <li class="nav-item clickable">
            <a href="<?= site_url('erp/my-invoices-calendar');?>" class="mb-3 nav-link">
                <span class="sw-done-icon feather icon-check-circle"></span>
                <span class="sw-icon fas fa-calendar-check"></span><?= lang('Dashboard.xin_invoice_calendar');?>
                <div class="text-muted small"><?= lang('Invoices.xin_view_invoice_calendar');?></div>
            </a>
        </li>
        <li class="nav-item active">
            <a href="<?= site_url('erp/my-invoice-payments-list');?>" class="mb-3 nav-link">
                <span class="sw-done-icon feather icon-check-circle"></span>
                <span class="sw-icon feather icon-credit-card"></span><?= lang('Dashboard.xin_acc_invoice_payments');?>
                <div class="text-muted small"><?= lang('Invoices.xin_view_paid_invoices');?></div>
            </a>
        </li>
    </ul>
</div>
<hr class="border-light m-0 mb-3">

<div class="card user-profile-list">
  <div class="card-header with-elements">
    <span class="card-header-title mr-2"><strong><?= lang('Main.xin_list_all');?></strong> <?= lang('Invoices.xin_billing_invoices');?></span>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="table table-striped table-bordered">
        <thead>
          <tr>
            <th>#</th>
            <th><?= lang('Inventory.xin_customer'); ?></th>
            <th><?= lang('Invoices.xin_invoice_date'); ?></th>
            <th><?= lang('Invoices.xin_due_date'); ?></th>
            <th><?= lang('Main.xin_contact_number'); ?></th>
            <th><?= lang('Inventory.xin_device'); ?></th>
            <th><?= lang('Inventory.xin_total_unit'); ?></th>
            <th><?= lang('Inventory.xin_days_rent'); ?></th>
            <th><?= lang('Inventory.xin_total_price'); ?></th>
            <th><?= lang('Main.dashboard_xin_status'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php $i = 1; foreach ($completed_rentals as $r): ?>
          <!-- <pre>
            <?php
            // Debugging output for rental data
            var_dump($r);
            ?>
          </pre> -->
          <tr>
            <td><?= $i++; ?></td>
            <td><?= esc($r['nama_pribadi']); ?></td>
            <td><?= esc($r['invoice_date']); ?></td>
            <td><?= esc($r['invoice_due_date']); ?></td>
            <td><?= esc($r['whatsapp']); ?></td>
            <td><?= esc($r['kode_laptop']); ?></td>
            <td><?= esc($r['total_laptop']); ?></td>
            <td>
              <?php
                $start = new DateTime($r['invoice_date']);
                $end = new DateTime($r['invoice_due_date']);
                echo $start->diff($end)->days . ' Hari';
              ?>
            </td>
            <td>
              <?php
                $grandTotal = 0;
                if (isset($r['items'])) {
                    foreach ($r['items'] as $item) {
                        $grandTotal += $item['purchase_price'] * $item['quantity'];
                    }
                }
                echo 'Rp ' . number_format($grandTotal, 0, ',', '.');
              ?>
            </td>
            <td><span class="badge badge-success">Completed</span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>