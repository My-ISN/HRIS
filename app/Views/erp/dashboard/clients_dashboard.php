<?php
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\InvoicesModel;
use App\Models\RentalModel;
use App\Models\ProductsModel;

$UsersModel    = new UsersModel();
$SystemModel   = new SystemModel();
$InvoicesModel = new InvoicesModel();
$RentalModel   = new RentalModel();
$ProductsModel = new ProductsModel();

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$uid      = $usession['sup_user_id'];

$user_info  = $UsersModel->where('user_id', $uid)->first();
$xin_system = erp_company_settings();

// Rental data milik client ini
$allRentals = $RentalModel->where('renter_id', $uid)->orderBy('rental_id','DESC')->findAll();
$today      = new \DateTime();

// Hitung stats
$activeRentals  = [];
$overdueRentals = [];
$totalUnits     = 0;
$nearDueRentals = [];

foreach ($allRentals as $r) {
    $totalUnits += (int)($r['total_laptop'] ?? 1);
    if (!empty($r['invoice_due_date'])) {
        $due  = new \DateTime($r['invoice_due_date']);
        $diff = $today->diff($due);
        $days = $diff->days * ($due >= $today ? 1 : -1);
        if ($r['status'] !== 'completed' && $r['status'] !== 'cancelled') {
            if ($days < 0) {
                $overdueRentals[] = array_merge($r, ['days_diff' => $days]);
            } elseif ($days <= 3) {
                $nearDueRentals[] = array_merge($r, ['days_diff' => $days]);
            } else {
                $activeRentals[] = array_merge($r, ['days_diff' => $days]);
            }
        }
    }
}

// Invoice stats dari ci_invoices
$db = \Config\Database::connect();
$invPaid   = $db->table('ci_invoices')->where('client_id',$uid)->where('rental_id >',0)->where('status',1)->selectSum('grand_total')->get()->getRow();
$invUnpaid = $db->table('ci_invoices')->where('client_id',$uid)->where('rental_id >',0)->where('status',0)->selectSum('grand_total')->get()->getRow();
$totalPaid   = (int)($invPaid->grand_total   ?? 0);
$totalUnpaid = (int)($invUnpaid->grand_total ?? 0);
$totalInvoices = $db->table('ci_invoices')->where('client_id',$uid)->where('rental_id >',0)->countAllResults();

// Laptop names
$laptopNames = [];
try {
    $laps = $db->table('mas_laptop')->get()->getResultArray();
    foreach ($laps as $l) { $laptopNames[$l['kode_laptop']] = $l['nama_laptop']; }
} catch (\Throwable $e) {}

// Products
$products = $ProductsModel->orderBy('nama_laptop','ASC')->findAll();
?>

<?php if (!empty($overdueRentals)): ?>
<div class="alert alert-danger d-flex align-items-center mb-3" style="border-radius:10px;border-left:4px solid #dc3545;">
  <i class="feather icon-alert-triangle mr-3" style="font-size:20px;"></i>
  <div>
    <strong><?= lang('Dashboard.dashboard_attention'); ?></strong> <?= str_replace('{0}', '<strong>' . count($overdueRentals) . '</strong>', lang('Dashboard.dashboard_overdue_rentals_msg')); ?>
    <?= lang('Dashboard.dashboard_overdue_contact_msg'); ?>
  </div>
</div>
<?php endif; ?>

<?php if (!empty($nearDueRentals)): ?>
<div class="alert alert-warning d-flex align-items-center mb-3" style="border-radius:10px;border-left:4px solid #ffc107;">
  <i class="feather icon-clock mr-3" style="font-size:20px;"></i>
  <div>
    <strong><?= lang('Dashboard.dashboard_soon'); ?></strong> <?= str_replace('{0}', '<strong>' . count($nearDueRentals) . '</strong>', lang('Dashboard.dashboard_near_due_msg')); ?>
  </div>
</div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="row mb-3">
  <div class="col-xl-3 col-sm-6 mb-3">
    <div class="card" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(70,128,255,.12);border-left:4px solid #4680ff;">
      <div class="card-body d-flex align-items-center">
        <div style="width:46px;height:46px;border-radius:10px;background:#eff6ff;display:flex;align-items:center;justify-content:center;margin-right:14px;flex-shrink:0;">
          <i class="feather icon-monitor" style="color:#4680ff;font-size:20px;"></i>
        </div>
        <div>
          <div style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.5px;"><?= lang('Dashboard.dashboard_active_rental'); ?></div>
          <div style="font-size:24px;font-weight:800;color:#1e293b;line-height:1.2;"><?= count($activeRentals) + count($nearDueRentals) ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-sm-6 mb-3">
    <div class="card" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(22,163,74,.12);border-left:4px solid #16a34a;">
      <div class="card-body d-flex align-items-center">
        <div style="width:46px;height:46px;border-radius:10px;background:#f0fdf4;display:flex;align-items:center;justify-content:center;margin-right:14px;flex-shrink:0;">
          <i class="feather icon-check-circle" style="color:#16a34a;font-size:20px;"></i>
        </div>
        <div>
          <div style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.5px;"><?= lang('Dashboard.dashboard_total_paid'); ?></div>
          <div style="font-size:20px;font-weight:800;color:#1e293b;line-height:1.2;">Rp <?= number_format($totalPaid,0,',','.') ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-sm-6 mb-3">
    <div class="card" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(220,38,38,.12);border-left:4px solid #dc2626;">
      <div class="card-body d-flex align-items-center">
        <div style="width:46px;height:46px;border-radius:10px;background:#fef2f2;display:flex;align-items:center;justify-content:center;margin-right:14px;flex-shrink:0;">
          <i class="feather icon-alert-circle" style="color:#dc2626;font-size:20px;"></i>
        </div>
        <div>
          <div style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.5px;"><?= lang('Dashboard.dashboard_unpaid'); ?></div>
          <div style="font-size:20px;font-weight:800;color:#1e293b;line-height:1.2;">Rp <?= number_format($totalUnpaid,0,',','.') ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-sm-6 mb-3">
    <div class="card" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(99,102,241,.12);border-left:4px solid #6366f1;">
      <div class="card-body d-flex align-items-center">
        <div style="width:46px;height:46px;border-radius:10px;background:#f5f3ff;display:flex;align-items:center;justify-content:center;margin-right:14px;flex-shrink:0;">
          <i class="feather icon-file-text" style="color:#6366f1;font-size:20px;"></i>
        </div>
        <div>
          <div style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.5px;"><?= lang('Dashboard.dashboard_total_invoice'); ?></div>
          <div style="font-size:24px;font-weight:800;color:#1e293b;line-height:1.2;"><?= $totalInvoices ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <!-- Kiri: Rental Aktif + History -->
  <div class="col-xl-7 mb-3">

    <!-- Rental Aktif / Near Due -->
    <?php if (!empty($overdueRentals) || !empty($nearDueRentals) || !empty($activeRentals)): ?>
    <div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(0,0,0,.07);">
      <div class="card-header" style="background:#fff;border-radius:12px 12px 0 0;border-bottom:1px solid #f1f5f9;padding:14px 20px;">
        <h6 style="margin:0;font-weight:700;color:#1e293b;font-size:13px;"><i class="feather icon-activity mr-2 text-primary"></i><?= lang('Dashboard.dashboard_active_rental_status'); ?></h6>
      </div>
      <div class="card-body" style="padding:12px 16px;">
        <?php
        $allActive = array_merge($overdueRentals, $nearDueRentals, $activeRentals);
        foreach (array_slice($allActive, 0, 5) as $r):
          $isOverdue  = $r['days_diff'] < 0;
          $isNearDue  = $r['days_diff'] >= 0 && $r['days_diff'] <= 3;
          $isPaid     = ($r['status_pembayaran'] ?? '') === 'sudah';
          $laptopName = $laptopNames[$r['laptop_id']] ?? 'Laptop';
          $absDays    = abs($r['days_diff']);
        ?>
        <div class="d-flex align-items-center justify-content-between py-2" style="border-bottom:1px solid #f8fafc;">
          <div class="d-flex align-items-center">
            <div style="width:38px;height:38px;border-radius:8px;background:<?= $isOverdue ? '#fef2f2' : ($isNearDue ? '#fffbeb' : '#eff6ff') ?>;display:flex;align-items:center;justify-content:center;margin-right:12px;flex-shrink:0;">
              <i class="feather icon-monitor" style="color:<?= $isOverdue ? '#dc2626' : ($isNearDue ? '#d97706' : '#4680ff') ?>;font-size:16px;"></i>
            </div>
            <div>
              <div style="font-size:12.5px;font-weight:700;color:#1e293b;"><?= esc($laptopName) ?></div>
              <div style="font-size:11px;color:#94a3b8;"><?= esc($r['invoice_number']) ?></div>
            </div>
          </div>
          <div class="text-right">
            <?php if ($isOverdue): ?>
              <span class="badge badge-danger"><?= $absDays ?> <?= lang('Dashboard.dashboard_days_overdue'); ?></span>
            <?php elseif ($isNearDue): ?>
              <span class="badge badge-warning"><?= $absDays ?> <?= lang('Dashboard.dashboard_days_left'); ?></span>
            <?php else: ?>
              <span class="badge badge-primary"><?= $absDays ?> <?= lang('Dashboard.dashboard_days_left'); ?></span>
            <?php endif; ?>
            <div style="font-size:10px;color:#94a3b8;margin-top:2px;"><?= $isPaid ? '<span style="color:#16a34a;">● ' . lang('Dashboard.dashboard_paid_status') . '</span>' : '<span style="color:#dc2626;">● ' . lang('Dashboard.dashboard_unpaid_status') . '</span>' ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- History -->
    <div class="card" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(0,0,0,.07);">
      <div class="card-header" style="background:#fff;border-radius:12px 12px 0 0;border-bottom:1px solid #f1f5f9;padding:14px 20px;">
        <h6 style="margin:0;font-weight:700;color:#1e293b;font-size:13px;"><i class="feather icon-clock mr-2 text-primary"></i><?= lang('Dashboard.dashboard_rental_history'); ?></h6>
      </div>
      <div class="card-body p-0">
        <div style="max-height:280px;overflow-y:auto;">
          <table class="table table-hover mb-0" style="font-size:12.5px;">
            <thead style="background:#f8fafc;position:sticky;top:0;">
              <tr>
                <th style="padding:10px 16px;font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;font-weight:700;">Invoice</th>
                <th style="padding:10px 16px;font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;font-weight:700;">Laptop</th>
                <th style="padding:10px 16px;font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;font-weight:700;"><?= lang('Dashboard.dashboard_due'); ?></th>
                <th style="padding:10px 16px;font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;font-weight:700;">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($allRentals)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4"><?= lang('Dashboard.dashboard_no_rental_history'); ?></td></tr>
              <?php else: ?>
              <?php foreach (array_slice($allRentals, 0, 10) as $r):
                $isPaid = ($r['status_pembayaran'] ?? '') === 'sudah';
                $statusMap = ['new'=>'New','pending'=>'Pending','confirmed'=>'Confirmed','completed'=>lang('Dashboard.dashboard_complete'),'masalah'=>'Problem'];
                $sLabel = $statusMap[$r['status']] ?? ucfirst($r['status'] ?? '-');
                $sBadge = match($r['status'] ?? '') {
                  'completed' => 'badge-success',
                  'masalah'   => 'badge-danger',
                  'confirmed' => 'badge-primary',
                  'pending'   => 'badge-warning',
                  default     => 'badge-secondary'
                };
              ?>
              <tr>
                <td style="padding:10px 16px;"><span style="font-size:11px;color:#64748b;"><?= esc(substr($r['invoice_number'] ?? '-', 0, 20)) ?></span></td>
                <td style="padding:10px 16px;font-weight:600;"><?= esc($laptopNames[$r['laptop_id']] ?? '-') ?></td>
                <td style="padding:10px 16px;"><?= !empty($r['invoice_due_date']) ? date('d M Y', strtotime($r['invoice_due_date'])) : '-' ?></td>
                <td style="padding:10px 16px;">
                  <span class="badge <?= $sBadge ?>"><?= $sLabel ?></span>
                  <?= $isPaid ? '<span class="badge badge-light" style="color:#16a34a;">' . lang('Dashboard.dashboard_paid_status') . '</span>' : '<span class="badge badge-light" style="color:#dc2626;">' . lang('Dashboard.dashboard_not_yet') . '</span>' ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>

  <!-- Kanan: Produk + Kontak -->
  <div class="col-xl-5 mb-3">

    <!-- Kontak Admin -->
    <div class="card mb-3" style="border-radius:12px;border:none;background:linear-gradient(135deg,#1e3a5f,#4680ff);box-shadow:0 4px 16px rgba(70,128,255,.25);">
      <div class="card-body" style="padding:18px 20px;">
        <div style="color:rgba(255,255,255,.7);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;"><?= lang('Dashboard.dashboard_need_help'); ?></div>
        <div style="color:#fff;font-size:14px;font-weight:700;margin-bottom:4px;">PT. ISKOM SARANA NUSANTARA</div>
        <div style="color:rgba(255,255,255,.8);font-size:12px;margin-bottom:14px;">Jl. Bukti No 29 B, Kp. Makasar, Jakarta Timur</div>
        <a href="https://wa.me/6281210846420?text=Halo+Admin+ISN,+saya+ingin+bertanya+tentang+rental+laptop"
           target="_blank"
           style="display:inline-flex;align-items:center;gap:8px;background:#25D366;color:#fff;padding:8px 18px;border-radius:8px;font-size:12px;font-weight:700;text-decoration:none;">
          <i class="feather icon-message-circle"></i> <?= lang('Dashboard.dashboard_contact_whatsapp'); ?>
        </a>
      </div>
    </div>

    <!-- Produk Tersedia -->
    <div class="card" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(0,0,0,.07);">
      <div class="card-header" style="background:#fff;border-radius:12px 12px 0 0;border-bottom:1px solid #f1f5f9;padding:14px 20px;">
        <h6 style="margin:0;font-weight:700;color:#1e293b;font-size:13px;"><i class="feather icon-package mr-2 text-primary"></i><?= lang('Dashboard.dashboard_available_products'); ?></h6>
      </div>
      <div class="card-body p-0">
        <div style="max-height:320px;overflow-y:auto;">
          <?php if (empty($products)): ?>
          <div class="text-center text-muted py-4" style="font-size:12px;"><?= lang('Dashboard.dashboard_no_products'); ?></div>
          <?php else: ?>
          <?php foreach ($products as $product): ?>
          <div class="d-flex align-items-center justify-content-between px-3 py-2" style="border-bottom:1px solid #f8fafc;">
            <div class="d-flex align-items-center">
              <?php
                $img_path = FCPATH.'uploads/products/'.($product['gambar'] ?? '');
                $has_img  = !empty($product['gambar']) && file_exists($img_path);
              ?>
              <?php if ($has_img): ?>
              <img src="<?= base_url('uploads/products/'.$product['gambar']) ?>" alt="" style="width:36px;height:36px;object-fit:cover;border-radius:6px;margin-right:10px;">
              <?php else: ?>
              <div style="width:36px;height:36px;border-radius:6px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;margin-right:10px;flex-shrink:0;">
                <i class="feather icon-monitor" style="color:#94a3b8;font-size:16px;"></i>
              </div>
              <?php endif; ?>
              <div>
                <div style="font-size:12px;font-weight:700;color:#1e293b;"><?= esc($product['nama_laptop'] ?? '-') ?></div>
                <?php if (!empty($product['procesor'])): ?>
                <div style="font-size:10.5px;color:#94a3b8;"><?= esc($product['procesor']) ?><?= !empty($product['ram']) ? ' · '.$product['ram'] : '' ?></div>
                <?php endif; ?>
              </div>
            </div>
            <button type="button" class="btn btn-sm btn-light-primary"
              style="font-size:11px;padding:4px 10px;border-radius:6px;"
              data-toggle="modal" data-target="#prodModal<?= $product['id'] ?>">
              <?= lang('Dashboard.dashboard_detail'); ?>
            </button>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- Product Modals -->
<?php foreach ($products as $product): ?>
<div class="modal fade" id="prodModal<?= $product['id'] ?>" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:12px;border:none;">
      <div class="modal-header" style="background:linear-gradient(135deg,#4680ff,#6366f1);border-radius:12px 12px 0 0;">
        <h5 class="modal-title text-white" style="font-size:14px;font-weight:700;"><?= esc($product['nama_laptop'] ?? lang('Dashboard.dashboard_product_detail')) ?></h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <?php
          $img_path = FCPATH.'uploads/products/'.($product['gambar'] ?? '');
          $has_img  = !empty($product['gambar']) && file_exists($img_path);
        ?>
        <?php if ($has_img): ?>
        <img src="<?= base_url('uploads/products/'.$product['gambar']) ?>" alt="" style="width:100%;height:180px;object-fit:cover;border-radius:8px;margin-bottom:14px;">
        <?php endif; ?>
        <table class="table table-sm table-borderless" style="font-size:13px;">
          <?php if (!empty($product['procesor'])): ?><tr><td class="text-muted" style="width:40%">Processor</td><td><strong><?= esc($product['procesor']) ?></strong></td></tr><?php endif; ?>
          <?php if (!empty($product['ram'])): ?><tr><td class="text-muted">RAM</td><td><strong><?= esc($product['ram']) ?></strong></td></tr><?php endif; ?>
          <?php if (!empty($product['hardisk'])): ?><tr><td class="text-muted">Storage</td><td><strong><?= esc($product['hardisk']) ?></strong></td></tr><?php endif; ?>
          <?php if (!empty($product['kondisi'])): ?><tr><td class="text-muted">Kondisi</td><td><strong><?= esc($product['kondisi']) ?></strong></td></tr><?php endif; ?>
          <?php if (!empty($product['stok'])): ?><tr><td class="text-muted">Stok</td><td><strong><?= esc($product['stok']) ?> <?= ($product['stok'] > 1) ? lang('Dashboard.dashboard_units') : lang('Dashboard.dashboard_unit'); ?></strong></td></tr><?php endif; ?>
          <?php if (!empty($product['catatan'])): ?><tr><td class="text-muted">Catatan</td><td><?= esc($product['catatan']) ?></td></tr><?php endif; ?>
        </table>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>
