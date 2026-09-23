<?php

use App\Models\UsersModel;
use App\Models\InvoicesModel;
use App\Models\RentalModel;
use App\Models\RentalBillingModel;

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$UsersModel = new UsersModel();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

$userType   = $user_info['user_type'] ?? '';
$isBackOff  = in_array($userType, ['company', 'staff', 'super_user'], true);
$today      = date('Y-m-d');

// ── Cakupan data: company / staff = seluruh invoice perusahaan, customer = invoice miliknya ──
if ($userType == 'company') {
    $scope = 'company'; $scopeId = (int) $usession['sup_user_id'];
} elseif ($userType == 'staff') {
    $scope = 'company'; $scopeId = (int) $user_info['company_id'];
} else {
    $scope = 'client';  $scopeId = (int) $usession['sup_user_id'];
}

// ── 1. Invoice sewa biasa (ci_invoices). Rental dengan jadwal tagihan bulanan TIDAK ditampilkan sebagai
//       satu invoice kontrak; sebagai gantinya tiap tagihan bulanannya tampil sebagai invoice sendiri. ──
$BillingModel = new RentalBillingModel();
$BillingModel->ensureTable();

$InvoicesModel = new InvoicesModel();
$q = $InvoicesModel->where('rental_id >', 0)
                   ->where('rental_id NOT IN (SELECT rental_id FROM ci_rental_billings)', null, false);
if ($scope === 'company') {
    $q->where('company_id', $scopeId);
} else {
    $q->where('client_id', $scopeId);
}
$regular = $q->findAll();

// Nomor WhatsApp penyewa (untuk kirim link bayar)
$waByRental = [];
if (!empty($regular)) {
    $rIds = array_values(array_unique(array_column($regular, 'rental_id')));
    foreach ((new RentalModel())->select('rental_id, whatsapp')->whereIn('rental_id', $rIds)->findAll() as $rr) {
        $waByRental[$rr['rental_id']] = $rr['whatsapp'] ?? '';
    }
}

$rows = [];
foreach ($regular as $inv) {
    $ts = strtotime($inv['created_at'] ?? '') ?: (strtotime($inv['invoice_date'] ?? '') ?: 0);
    $rows[] = [
        'number'     => $inv['invoice_number'],
        'sub'        => '',
        'client_id'  => $inv['client_id'] ?? 0,
        'date'       => $inv['invoice_date'] ?? '',
        'due'        => $inv['invoice_due_date'] ?? '',
        'total'      => (float) ($inv['grand_total'] ?? 0),
        'paid'       => ($inv['status'] == 1),
        'rental_id'  => (int) $inv['rental_id'],
        'billing_id' => 0,
        'whatsapp'   => $waByRental[$inv['rental_id']] ?? '',
        'sort1'      => $ts,
        'sort2'      => (int) $inv['invoice_id'],
    ];
}

// ── 2. Tagihan bulanan (sewa multi-bulan) yang sudah terbit — tampil sebagai invoice baru tiap tanggal 1 ──
foreach ($BillingModel->getInvoiceRows($scope, $scopeId) as $b) {
    $ts  = strtotime($b['issued_at'] ?? '') ?: (strtotime($b['issue_date'] ?? '') ?: 0);
    $per = date('d M', strtotime($b['period_start'])) . ' – ' . date('d M Y', strtotime($b['period_end']));
    $rows[] = [
        'number'     => ($b['rental_invoice_number'] ?? ('R' . $b['rental_id'])) . '-M' . $b['period_no'],
        'sub'        => 'Sewa bulan ke ' . $b['period_no'] . '/' . $b['period_total'] . ' · ' . $per,
        'client_id'  => $b['client_id'] ?: ($b['renter_id'] ?? 0),
        'date'       => $b['issue_date'],
        'due'        => $b['due_date'],
        'total'      => (float) $b['amount'],
        'paid'       => ($b['status'] === 'paid'),
        'rental_id'  => (int) $b['rental_id'],
        'billing_id' => (int) $b['billing_id'],
        'whatsapp'   => $b['whatsapp'] ?? '',
        'sort1'      => $ts,
        'sort2'      => (int) $b['period_no'],
    ];
}

// ── 3. Urutkan: invoice TERBARU di paling atas ──
usort($rows, function ($a, $b) {
    return [$b['sort1'], $b['sort2']] <=> [$a['sort1'], $a['sort2']];
});

// ── 4. Paginasi manual (15 per halaman) ──
$perPage = 15;
$total   = count($rows);
$page    = max(1, (int) (\Config\Services::request()->getGet('page') ?? 1));
$maxPage = max(1, (int) ceil($total / $perPage));
if ($page > $maxPage) { $page = $maxPage; }
$pageRows = array_slice($rows, ($page - 1) * $perPage, $perPage);
$pagerHtml = ($total > $perPage) ? \Config\Services::pager()->makeLinks($page, $perPage, $total) : '';

$nameCache = [];
$clientName = function ($id) use (&$nameCache, $UsersModel) {
    if (empty($id)) { return '-'; }
    if (!isset($nameCache[$id])) {
        $c = $UsersModel->find($id);
        $nameCache[$id] = $c ? trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')) : '-';
    }
    return $nameCache[$id];
};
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
          <?php if (empty($pageRows)): ?>
          <tr><td colspan="7" class="text-center text-muted">Tidak ada data</td></tr>
          <?php else: ?>
          <?php foreach ($pageRows as $inv):
            $nama   = $clientName($inv['client_id']);
            $isPaid = $inv['paid'];
            $late   = !$isPaid && !empty($inv['due']) && $inv['due'] < $today;
          ?>
          <tr class="<?= $isPaid ? 'table-success' : '' ?>">
            <td>
              <?= esc($inv['number']) ?>
              <?php if (!empty($inv['sub'])): ?>
                <br><small class="text-muted"><?= esc($inv['sub']) ?></small>
              <?php endif; ?>
            </td>
            <td><?= esc($nama) ?></td>
            <td><?= !empty($inv['date']) ? date('d M Y', strtotime($inv['date'])) : '-' ?></td>
            <td><?= !empty($inv['due'])  ? date('d M Y', strtotime($inv['due']))  : '-' ?></td>
            <td><strong>Rp <?= number_format($inv['total'], 0, ',', '.') ?></strong></td>
            <td style="white-space:nowrap;">
              <?php if ($isPaid): ?>
                <span class="badge badge-success">Paid</span>
              <?php else: ?>
                <span class="badge badge-danger">Un Paid</span>
                <?php if ($late): ?><span class="badge badge-warning">Terlambat</span><?php endif; ?>
                <button type="button" class="btn btn-primary btn-sm ml-1"
                        title="Bayar via Flip (transfer / QRIS)"
                        data-rental-id="<?= (int) $inv['rental_id'] ?>"
                        data-billing-id="<?= (int) $inv['billing_id'] ?>"
                        data-invoice="<?= esc($inv['number']) ?>"
                        data-nama="<?= esc($nama) ?>"
                        data-total="<?= (float) $inv['total'] ?>"
                        data-whatsapp="<?= esc($inv['whatsapp']) ?>"
                        onclick="openFlipModal(this)">
                  <i class="feather icon-credit-card"></i> Bayar via Flip
                </button>
              <?php endif; ?>
            </td>
            <td>
              <?php if (!empty($inv['rental_id'])): ?>
              <div class="btn-group" role="group">
                <a href="<?= site_url('erp/rentals/invoice/' . $inv['rental_id']) ?>"
                   class="btn btn-info btn-sm"
                   title="View Invoice">
                  <i class="fas fa-eye m-0"></i>
                </a>
                <a href="<?= site_url('erp/rentals/download-invoice/' . $inv['rental_id']) ?>"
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
    <div class="p-2"><?= $pagerHtml ?></div>
  </div>
</div>

<?= view('erp/invoices/flip_pay_modal', ['allowCash' => $isBackOff]) ?>
