<?php

use CodeIgniter\I18n\Time;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\TasksModel;
use App\Models\LanguageModel;
use App\Models\RentalModel;
use App\Models\ConstantsModel;
use App\Models\ProjectsModel;
use App\Models\TasknotesModel;
use App\Models\TaskfilesModel;
use App\Models\TrackgoalsModel;
use App\Models\TaskdiscussionModel;
use App\Models\ProductsssModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$TasksModel = new TasksModel();
$LanguageModel = new LanguageModel();
$ProjectsModel = new ProjectsModel();
$TasknotesModel = new TasknotesModel();
$ConstantsModel = new ConstantsModel();
$TaskfilesModel = new TaskfilesModel();
$RentalModel = new RentalModel();
$TrackgoalsModel = new TrackgoalsModel();
$TaskdiscussionModel = new TaskdiscussionModel();
$ProductsssModel = new ProductsssModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');
$request = \Config\Services::request();
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$locale = service('request')->getLocale();
$request = \Config\Services::request();

$segment_id = $request->uri->getSegment(3);
$task_id = udecode($segment_id);
$user_info  = $UsersModel->find($usession['sup_user_id']);
if (is_object($user_info)) $user_info = (array)$user_info;

// ── Permission block ──────────────────────────────────────────
$_isComp = ($user_info['user_type'] ?? '') === 'company';
$_isCli  = ($user_info['user_type'] ?? '') === 'customer';
if ($_isCli) {
    $_rm = new \App\Models\RolesModel();
    $_cr = $_rm->where('role_id', $user_info['user_role_id'])->first();
    $_res = !empty($_cr['role_resources']) ? explode(',', $_cr['role_resources']) : [];
} else {
    $_res = staff_role_resource();
}
$_canEdit      = $_isComp || in_array('rental3', $_res);
$_canExtend    = $_isComp || in_array('rental3', $_res);
$_canInvoice   = $_isComp || in_array('rental_det_invoice', $_res);
$_canDokumen   = $_isComp || in_array('rental_det_dokumen', $_res);
$_canHandover  = $_isComp || in_array('rental_det_handover', $_res);
$_canPerjanjian = $_isComp || in_array('rental_det_perjanjian', $_res);
$_canSeeStatus  = $_isComp || in_array('rental_det_status',  $_res);
$_canSeeBayar   = $_isComp || in_array('rental_det_bayar',   $_res);
$_canSeeDenda   = $_isComp || in_array('rental_det_denda',   $_res);
$_canSeeApprove = $_isComp || in_array('rental_det_approve', $_res);
$_canChangeStatus  = !$_isCli && ($_isComp || in_array('rental_det_status',  $_res));
$_canChangeBayar   = !$_isCli && ($_isComp || in_array('rental_det_bayar',   $_res));
$_canChangeDenda   = !$_isCli && ($_isComp || in_array('rental_det_denda',   $_res));
$_canChangeApprove = !$_isCli && ($_isComp || in_array('rental_det_approve', $_res));
$_canFotoPengembalian = !$_isCli && ($_isComp || in_array('rental_det_foto_pengembalian', $_res));
// ── End Permission block ──────────────────────────────────────

// Get rental data
if ($user_info['user_type'] == 'staff') {
    $rentals = $RentalModel->where('renter_id', $usession['sup_user_id'])->paginate(9);
    $total_rentals = $RentalModel->where('renter_id', $usession['sup_user_id'])->countAllResults();
    $pending = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'pending')->countAllResults();
    $confirmed = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'confirmed')->countAllResults();
    $completed = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'completed')->countAllResults();
    $users = $UsersModel->where('company_id', $user_info['company_id'])->where('user_type', 'staff')->findAll();
} else {
    $rentals = $RentalModel->paginate(9);
    $total_rentals = $RentalModel->countAllResults();
    $pending = $RentalModel->where('status', 'pending')->countAllResults();
    $confirmed = $RentalModel->where('status', 'confirmed')->countAllResults();
    $completed = $RentalModel->where('status', 'completed')->countAllResults();
    $users = $UsersModel->where('company_id', $user_info['company_id'])->where('user_type', 'staff')->findAll();
}

$products = $ProductsssModel->orderBy('product_id', 'ASC')->findAll();
// Catatan: jangan timpa $laptops (berisi data mas_laptop dari RentalController::detail()) dengan $products.

// Paths for file_ktp uploads
$thumbPath   = FCPATH . 'uploads/rentals/';
$thumbUrl    = base_url('uploads/rentals/');
$placeholder = base_url('assets/images/placeholder.png');

// dd($rental);
$laptop_id = $rental['laptop_id'] ?? null;
$db = \Config\Database::connect();

$laptop_info = null;

// ── PATCH: Load data hutang ──────────────────────────────────
use App\Models\DebtModel;
use App\Models\DebtInstallmentModel;

$DebtModel_tab        = new DebtModel();
$InstallmentModel_tab = new DebtInstallmentModel();
$InstallmentModel_tab->updateOverdue();
$_debt         = $DebtModel_tab->getByRental((int)$rental['rental_id']);
$_installments = $_debt ? $InstallmentModel_tab->getByDebt($_debt['debt_id']) : [];
$_debtCount    = $_debt ? count(array_filter($_installments, fn($i) => $i['status'] !== 'lunas')) : 0;
// ── END PATCH ────────────────────────────────────────────────
// ── PATCH: Tagihan bulanan (sewa multi-bulan) ────────────────
try {
    $_billingModel = new \App\Models\RentalBillingModel();
    $_billings     = $_billingModel->getByRental((int)$rental['rental_id']);
} catch (\Throwable $e) {
    $_billings = [];
}
// ── END PATCH ────────────────────────────────────────────────
if ($laptop_id) {
    try {
        // Try the new table first
        $laptop_info = $db->table('mas_laptop')
            ->where('kode_laptop', $laptop_id)
            ->orWhere('id', $laptop_id)
            ->get()
            ->getRowArray();
    } catch (\Throwable $e) {
    }
}

// Fallback to the old table for older rent plans
if (!$laptop_info) {
    $laptop_info = $ProductsssModel->where('product_id', $laptop_id)->first();
}

// Create a crash-proof display name
$safe_laptop_name = $laptop_info['nama_laptop'] ?? $laptop_info['product_name'] ?? 'Unknown Laptop / Deleted';

// --- Pastikan info rak dan daftar semua rak dokumen selalu terload ---
$all_raks = [];
try {
    $all_raks = $db->table('ci_rak_dokumen')->orderBy('nama_rak', 'ASC')->get()->getResultArray();
} catch (\Throwable $e) {}

if (empty($rak_info)) {
    $rakIdVal = (int)($rental['rak'] ?? 0);
    if ($rakIdVal > 0) {
        try {
            $rak_info = $db->table('ci_rak_dokumen')->where('rak_id', $rakIdVal)->get()->getRowArray();
        } catch (\Throwable $e) {}
    }
}


// List jaminan - ambil berdasarkan company yang memiliki data
$jaminan_company_id = $user_info['user_type'] === 'staff'
    ? $user_info['company_id']
    : ($user_info['user_type'] === 'customer'
        ? $user_info['company_id']  // customer punya company_id = perusahaan pemilik
        : $usession['sup_user_id']); // company login langsung

$jaminan_pribadi = $ConstantsModel
    ->where('company_id', $jaminan_company_id)
    ->where('type', 'guarantee')
    ->where('field_one', 'pribadi')
    ->orderBy('constants_id', 'ASC')
    ->findAll();
if (empty($jaminan_pribadi)) {
    $jaminan_pribadi = $ConstantsModel
        ->where('type', 'guarantee')
        ->where('field_one', 'Pribadi')
        ->orderBy('constants_id', 'ASC')
        ->findAll();
}

$jaminan_perusahaan = $ConstantsModel
    ->where('company_id', $jaminan_company_id)
    ->where('type', 'guarantee')
    ->where('field_one', 'perusahaan')
    ->orderBy('constants_id', 'ASC')
    ->findAll();
if (empty($jaminan_perusahaan)) {
    $jaminan_perusahaan = $ConstantsModel
        ->where('type', 'guarantee')
        ->where('field_one', 'Perusahaan')
        ->orderBy('constants_id', 'ASC')
        ->findAll();
}

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user_info['user_type'] == 'staff') {
    $projects = $ProjectsModel->where('company_id', $user_info['company_id'])->findAll();
    $task_data = $TasksModel->where('company_id', $user_info['company_id'])->where('task_id', $task_id)->first();
    $staff_info = $UsersModel->where('company_id', $user_info['company_id'])->where('user_type', 'staff')->findAll();
    $track_goals = $TrackgoalsModel->where('company_id', $user_info['company_id'])->orderBy('tracking_id', 'ASC')->findAll();
} else {
    $projects = $ProjectsModel->where('company_id', $usession['sup_user_id'])->findAll();
    $task_data = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_id', $task_id)->first();
    $staff_info = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type', 'staff')->findAll();
    $track_goals = $TrackgoalsModel->where('company_id', $usession['sup_user_id'])->orderBy('tracking_id', 'ASC')->findAll();
}

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

?>

<div class="row">
    <div class="col-lg-4">
        <div class="card hdd-right-inner">
            <div class="card-header">
                <h5>
                    Rental Details
                </h5>
            </div>
            <form action="<?= site_url('erp/rentals/update_status/' . $rental['rental_id']) ?>"
                name="update_rental_status"
                id="update_rental_status"
                autocomplete="off"
                method="post"
                accept-charset="utf-8">

                <?= csrf_field() ?>
                <?php if (session()->getFlashdata('success')): ?>
                    <div class="alert alert-success mt-2 mr-2 ml-2"><?= session()->getFlashdata('success') ?></div>
                <?php endif; ?>
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="alert alert-danger mt-2 mr-2 ml-2"><?= session()->getFlashdata('error') ?></div>
                <?php endif; ?>
                <div class="card-body">
                    <div class="row justify-content-md-center">
                        <div class="col-md-12">
                            <div class="form-group mb-3 pb-3" style="border-bottom:1px solid #f1f5f9;">
                                <label class="d-flex justify-content-between align-items-center mb-1.5" style="font-size:12.5px; font-weight:700; color:#1e293b;">
                                    <span style="display:inline-flex; align-items:center; gap:6px;">
                                        <i class="feather icon-clock" style="font-size:13px; color:#6366f1;"></i> Progress Sewa
                                    </span>
                                    <span class="badge" style="background:#eef2ff; color:#4f46e5; border:1px solid #c7d2fe; font-size:11px; font-weight:600; padding:3px 8px; border-radius:6px;">
                                        Hari ke-<?= $rental['progress_day'] ?> dari <?= $totalHari ?> hari
                                    </span>
                                </label>
                                <?php
                                $pct = $totalHari > 0 ? min(100, round(($rental['progress_day'] / $totalHari) * 100)) : 0;
                                $barColor = $pct >= 100 ? '#16a34a' : ($pct >= 70 ? '#f59e0b' : '#6366f1');
                                ?>
                                <div style="background:#f1f5f9;border:1px solid #e2e8f0;border-radius:99px;height:9px;overflow:hidden;position:relative;margin:8px 0 6px;">
                                    <div style="width:<?= $pct ?>%;background:<?= $barColor ?>;height:100%;border-radius:99px;transition:width .4s ease;"></div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center" style="font-size:11px; color:#64748b;">
                                    <span><?= !empty($rental['invoice_date']) ? date('d M Y', strtotime($rental['invoice_date'])) : 'Hari 1' ?></span>
                                    <span style="color:<?= $barColor ?>;font-weight:700; font-size:11.5px;"><?= $pct ?>%</span>
                                    <span><?= !empty($rental['invoice_due_date']) ? date('d M Y', strtotime($rental['invoice_due_date'])) : 'Hari ' . $totalHari ?></span>
                                </div>
                            </div>
                        </div>
                        <style>
                            .sc-wrap {
                                display: flex;
                                flex-direction: column;
                                gap: 10px;
                                margin-bottom: 4px;
                            }

                            .sc-card {
                                border: 1px solid #edf2f7;
                                border-radius: 10px;
                                padding: 11px 13px;
                                background: #f8fafc;
                                transition: all .2s ease;
                            }

                            .sc-card:hover {
                                border-color: #cbd5e1;
                                background: #ffffff;
                                box-shadow: 0 2px 6px -1px rgba(0, 0, 0, 0.04);
                            }

                            .sc-label {
                                font-size: 10.5px;
                                font-weight: 700;
                                text-transform: uppercase;
                                letter-spacing: .6px;
                                color: #64748b;
                                margin-bottom: 8px;
                                display: flex;
                                align-items: center;
                                gap: 6px;
                            }

                            .sc-label i {
                                font-size: 12px;
                                color: #6366f1;
                            }

                            .sc-options {
                                display: flex;
                                gap: 6px;
                                width: 100%;
                            }

                            .sc-grid-status {
                                display: grid;
                                grid-template-columns: repeat(3, 1fr);
                                gap: 6px;
                                width: 100%;
                            }

                            .sc-btn {
                                flex: 1;
                                min-width: 0;
                                padding: 7px 6px;
                                border-radius: 7px;
                                border: 1.5px solid #e2e8f0;
                                background: #ffffff;
                                font-size: 11.5px;
                                font-weight: 600;
                                color: #64748b;
                                cursor: pointer;
                                transition: all .15s ease;
                                user-select: none;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                gap: 5px;
                                text-align: center;
                                white-space: nowrap;
                            }

                            .sc-btn:hover {
                                border-color: #cbd5e1;
                                background: #f1f5f9;
                                color: #1e293b;
                            }

                            .sc-btn.sc-green {
                                background: #dcfce7 !important;
                                border-color: #16a34a !important;
                                color: #15803d !important;
                                font-weight: 700;
                                box-shadow: 0 1px 3px rgba(22, 163, 74, 0.15);
                            }

                            .sc-btn.sc-red {
                                background: #fee2e2 !important;
                                border-color: #dc2626 !important;
                                color: #b91c1c !important;
                                font-weight: 700;
                                box-shadow: 0 1px 3px rgba(220, 38, 38, 0.15);
                            }

                            .sc-btn.sc-blue {
                                background: #dbeafe !important;
                                border-color: #2563eb !important;
                                color: #1d4ed8 !important;
                                font-weight: 700;
                                box-shadow: 0 1px 3px rgba(37, 99, 235, 0.15);
                            }

                            .sc-btn.sc-yellow {
                                background: #fef3c7 !important;
                                border-color: #d97706 !important;
                                color: #b45309 !important;
                                font-weight: 700;
                                box-shadow: 0 1px 3px rgba(217, 119, 6, 0.15);
                            }

                            .sc-btn.sc-purple {
                                background: #f3e8ff !important;
                                border-color: #9333ea !important;
                                color: #7e22ce !important;
                                font-weight: 700;
                                box-shadow: 0 1px 3px rgba(147, 51, 234, 0.15);
                            }

                            .sc-btn.sc-orange {
                                background: #ffedd5 !important;
                                border-color: #ea580c !important;
                                color: #c2410c !important;
                                font-weight: 700;
                                box-shadow: 0 1px 3px rgba(234, 88, 12, 0.15);
                            }

                            .sc-btn.sc-gray {
                                background: #f1f5f9 !important;
                                border-color: #64748b !important;
                                color: #334155 !important;
                                font-weight: 700;
                                box-shadow: 0 1px 3px rgba(100, 116, 139, 0.15);
                            }

                            .sc-saving {
                                font-size: 10px;
                                color: #94a3b8;
                                margin-top: 6px;
                                min-height: 14px;
                                transition: opacity .3s;
                            }
                        </style>

                        <?php
                        $_bayar   = $rental['status_pembayaran'] ?? 'belum';
                        $_dibayar = (float)($rental['jumlah_dibayar'] ?? 0);
                        $_denda   = $rental['status_denda']      ?? 'no';
                        $_approve = $rental['status_approve']    ?? 'pending';
                        $_sts     = $rental['status']            ?? 'pending';
                        ?>
                        <div class="sc-wrap">

                            <!-- Pembayaran -->
                            <?php if ($_canSeeBayar): ?>
                                <div class="sc-card">
                                    <div class="sc-label"><i class="feather icon-credit-card"></i> Status Pembayaran</div>
                                    <?php if (empty($_billings)): ?>
                                    <!-- Mode manual: rental tanpa tagihan bulanan -->
                                    <div class="sc-options" id="sg-pembayaran" <?= !$_canChangeBayar ? ' style="pointer-events:none;opacity:.6;"' : '' ?>>
                                        <div class="sc-btn <?= $_bayar === 'belum' ? 'sc-yellow' : '' ?>"
                                            onclick="setPembayaranBelum()">
                                            <i class="feather icon-clock"></i> Belum Bayar
                                        </div>
                                        <div class="sc-btn <?= $_bayar === 'sebagian' ? 'sc-orange' : '' ?>"
                                            onclick="togglePartialInput()">
                                            <i class="feather icon-percent"></i> Sebagian
                                        </div>
                                        <div class="sc-btn <?= $_bayar === 'sudah' ? 'sc-green' : '' ?>"
                                            onclick="setPembayaranLunas()">
                                            <i class="feather icon-check-circle"></i> Lunas
                                        </div>
                                    </div>
                                    <div class="sc-saving" id="save-pembayaran"></div>

                                    <!-- Input jumlah dibayar (untuk Sebagian) -->
                                    <div id="partial-input-box" style="display:<?= $_bayar === 'sebagian' ? 'block' : 'none' ?>; margin-top:8px;">
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <input type="text" id="partial-amount-display" class="form-control form-control-sm" inputmode="numeric"
                                                   placeholder="Jumlah sudah dibayar (Rp)" value="<?= $_dibayar > 0 ? number_format($_dibayar, 0, ',', '.') : '' ?>"
                                                   style="font-size:12px;">
                                            <input type="hidden" id="partial-amount-input" value="<?= $_dibayar > 0 ? esc($_dibayar) : 0 ?>">
                                            <button type="button" class="btn btn-sm btn-primary" onclick="savePartialPayment()" style="white-space:nowrap;">
                                                Simpan
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Info sudah dibayar / sisa -->
                                    <?php if ($_bayar === 'sebagian' && $_dibayar > 0): ?>
                                    <div id="partial-info" style="margin-top:8px; font-size:11px; color:#475569;">
                                        Sudah dibayar: <strong>Rp <?= number_format($_dibayar, 0, ',', '.') ?></strong> |
                                        Sisa: <strong style="color:#dc2626;">Rp <?= number_format(max(0, $totalPrice - $_dibayar), 0, ',', '.') ?></strong>
                                    </div>
                                    <?php endif; ?>

                                    <?php else: ?>
                                    <!-- Mode billing bulanan: progres dari $_billings -->
                                    <?php
                                        $paidCount    = 0;
                                        $totalBilling = count($_billings);
                                        foreach ($_billings as $bl) {
                                            if (($bl['status'] ?? '') === 'paid') {
                                                $paidCount++;
                                            }
                                        }
                                        $allPaid = ($paidCount === $totalBilling);
                                    ?>
                                    <div style="margin-top:6px; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <span style="display:inline-flex; align-items:center; gap:4px; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600;
                                            background:<?= $allPaid ? '#dcfce7' : '#fef9c3' ?>;
                                            color:<?= $allPaid ? '#166534' : '#854d0e' ?>;">
                                            <i class="feather <?= $allPaid ? 'icon-check-circle' : 'icon-clock' ?>" style="font-size:13px;"></i>
                                            Termin <?= $paidCount ?>/<?= $totalBilling ?> lunas
                                        </span>
                                        <?php if (!$allPaid): ?>
                                        <span style="font-size:11px; color:#64748b;">— <?= ($totalBilling - $paidCount) ?> termin belum lunas</span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="margin-top:8px;">
                                        <button type="button" class="btn btn-sm btn-outline-primary" style="font-size:12px;"
                                            onclick="document.querySelector('a[href=&quot;#pills-tagihan&quot;]').click(); window.scrollTo({top: document.querySelector('#pills-tagihan').offsetTop - 100, behavior: 'smooth'});">
                                            <i class="feather icon-list"></i> Kelola di Tab Tagihan Bulanan ↓
                                        </button>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Denda -->
                            <?php if ($_canSeeDenda): ?>
                                <div class="sc-card">
                                    <div class="sc-label"><i class="feather icon-alert-triangle"></i> Status Denda</div>
                                    <div class="sc-options" id="sg-denda" <?= !$_canChangeDenda ? ' style="pointer-events:none;opacity:.6;"' : '' ?>>
                                        <div class="sc-btn <?= $_denda === 'no' ? 'sc-green' : '' ?>"
                                            onclick="autoSaveSg('denda','no',this,'sc-green')">
                                            <i class="feather icon-shield"></i> Aman
                                        </div>
                                        <div class="sc-btn <?= $_denda === 'yes' ? 'sc-red' : '' ?>"
                                            onclick="autoSaveSg('denda','yes',this,'sc-red')">
                                            <i class="feather icon-alert-triangle"></i> Kena Denda
                                        </div>
                                    </div>
                                    <div class="sc-saving" id="save-denda"></div>
                                </div>
                            <?php endif; ?>

                            <!-- Approve -->
                            <?php if ($_canSeeApprove): ?>
                                <div class="sc-card">
                                    <div class="sc-label"><i class="feather icon-user-check"></i> Status Approve</div>
                                    <div class="sc-options" id="sg-approve" <?= !$_canChangeApprove ? ' style="pointer-events:none;opacity:.6;"' : '' ?>>
                                        <div class="sc-btn <?= $_approve === 'pending' ? 'sc-gray' : '' ?>"
                                            onclick="autoSaveSg('approve','pending',this,'sc-gray')">
                                            <i class="feather icon-clock"></i> Pending
                                        </div>
                                        <div class="sc-btn <?= $_approve === 'disetujui' ? 'sc-blue' : '' ?>"
                                            onclick="autoSaveSg('approve','disetujui',this,'sc-blue')">
                                            <i class="feather icon-user-check"></i> Disetujui
                                        </div>
                                    </div>
                                    <div class="sc-saving" id="save-approve"></div>
                                </div>
                            <?php endif; ?>

                            <!-- Status Rental -->
                            <?php if ($_canSeeStatus): ?>
                                <div class="sc-card">
                                    <div class="sc-label"><i class="feather icon-tag"></i> Status Rental</div>
                                    <div class="sc-options sc-grid-status" id="sg-status" style="<?= !$_canChangeStatus ? 'pointer-events:none;opacity:.6;' : '' ?>">
                                        <div class="sc-btn <?= $_sts === 'new' ? 'sc-blue' : '' ?>" onclick="autoSaveSg('status','new',this,'sc-blue')">
                                            <i class="feather icon-star"></i> New
                                        </div>
                                        <div class="sc-btn <?= $_sts === 'pending' ? 'sc-yellow' : '' ?>" onclick="autoSaveSg('status','pending',this,'sc-yellow')">
                                            <i class="feather icon-clock"></i> Pending
                                        </div>
                                        <div class="sc-btn <?= $_sts === 'confirmed' ? 'sc-green' : '' ?>" onclick="autoSaveSg('status','confirmed',this,'sc-green')">
                                            <i class="feather icon-check"></i> Aktif
                                        </div>
                                        <div class="sc-btn <?= $_sts === 'masalah' ? 'sc-red' : '' ?>" onclick="autoSaveSg('status','masalah',this,'sc-red')">
                                            <i class="feather icon-alert-circle"></i> Masalah
                                        </div>
                                        <div class="sc-btn <?= $_sts === 'pengembalian' ? 'sc-orange' : '' ?>" onclick="autoSaveSg('status','pengembalian',this,'sc-orange')">
                                            <i class="feather icon-truck"></i> Pengembalian
                                        </div>
                                        <div class="sc-btn <?= $_sts === 'completed' ? 'sc-purple' : '' ?>" onclick="autoSaveSg('status','completed',this,'sc-purple')">
                                            <i class="feather icon-archive"></i> Selesai
                                        </div>
                                    </div>
                                    <div class="sc-saving" id="save-status"></div>
                                </div>
                            <?php endif; ?>

                            <!-- Serah Terima Unit (Foto Kamera HP / Galeri) (#6037) -->
                            <?php if (!$_isCli): ?>
                                <?php
                                    $_stPhotos = [];
                                    if (!empty($rental['foto_kirim'])) {
                                        $_stDec = json_decode($rental['foto_kirim'], true);
                                        if (is_array($_stDec)) {
                                            $_stPhotos = $_stDec;
                                        } else {
                                            $_stPhotos[] = $rental['foto_kirim'];
                                        }
                                    }
                                ?>
                                <div class="sc-card" id="serah-terima-card">
                                    <div class="sc-label"><i class="feather icon-camera"></i> Serah Terima Unit</div>
                                    <?php if (!empty($_stPhotos)): ?>
                                        <div class="d-flex flex-wrap mb-2" style="gap: 6px;">
                                            <?php foreach ($_stPhotos as $_stIdx => $_stPath): ?>
                                                <?php $_stUrl = (strpos($_stPath, 'http') === 0) ? $_stPath : base_url(ltrim($_stPath, '/')); ?>
                                                <a href="<?= esc($_stUrl) ?>" target="_blank" title="Foto Serah Terima #<?= $_stIdx + 1 ?>"
                                                   style="display:inline-block;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;width:54px;height:54px;background:#f8fafc;">
                                                    <img src="<?= esc($_stUrl) ?>" alt="Serah Terima" style="width:100%;height:100%;object-fit:cover;">
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="d-flex flex-wrap" style="gap: 6px;">
                                        <label class="sc-btn mb-0" style="flex:1;justify-content:center;cursor:pointer;background:#eff6ff;color:#2563eb;border-color:#bfdbfe;">
                                            <i class="feather icon-camera"></i> Kamera HP
                                            <input type="file" id="serahTerimaCameraInput" accept="image/*" capture="environment" style="display:none;" onchange="previewSerahTerimaPhoto(this)">
                                        </label>
                                        <label class="sc-btn mb-0" style="flex:1;justify-content:center;cursor:pointer;">
                                            <i class="feather icon-image"></i> Galeri
                                            <input type="file" id="serahTerimaGalleryInput" accept="image/*" style="display:none;" onchange="previewSerahTerimaPhoto(this)">
                                        </label>
                                    </div>
                                    <div id="serahTerimaPreviewWrap" class="mt-2" style="display:none;">
                                        <div style="border:1.5px dashed #3b82f6;border-radius:8px;padding:6px;background:#f8fafc;text-align:center;">
                                            <img id="serahTerimaPreviewImg" src="#" alt="Preview" style="max-width:100%;max-height:140px;border-radius:6px;object-fit:contain;">
                                            <div id="serahTerimaFileName" class="text-muted mt-1" style="font-size:10px;"></div>
                                        </div>
                                        <div class="d-flex mt-2" style="gap:6px;">
                                            <button type="button" class="btn btn-sm btn-primary flex-fill" id="btnSaveSerahTerima" onclick="uploadSerahTerimaPhoto()">
                                                <i class="feather icon-save mr-1"></i> Simpan Foto
                                            </button>
                                            <button type="button" class="btn btn-sm btn-light" onclick="clearSerahTerimaPhoto()">Batal</button>
                                        </div>
                                    </div>
                                </div>
                                <script>
                                var _serahTerimaFile = null;
                                function previewSerahTerimaPhoto(input) {
                                    if (input.files && input.files[0]) {
                                        _serahTerimaFile = input.files[0];
                                        var reader = new FileReader();
                                        reader.onload = function(e) {
                                            document.getElementById('serahTerimaPreviewImg').src = e.target.result;
                                            document.getElementById('serahTerimaFileName').textContent = _serahTerimaFile.name;
                                            document.getElementById('serahTerimaPreviewWrap').style.display = 'block';
                                        };
                                        reader.readAsDataURL(_serahTerimaFile);
                                    }
                                }
                                function clearSerahTerimaPhoto() {
                                    _serahTerimaFile = null;
                                    var c = document.getElementById('serahTerimaCameraInput');
                                    var g = document.getElementById('serahTerimaGalleryInput');
                                    if (c) c.value = '';
                                    if (g) g.value = '';
                                    document.getElementById('serahTerimaPreviewWrap').style.display = 'none';
                                }
                                function uploadSerahTerimaPhoto() {
                                    if (!_serahTerimaFile) {
                                        toastr.error('Ambil atau pilih foto terlebih dahulu.');
                                        return;
                                    }
                                    var btn = document.getElementById('btnSaveSerahTerima');
                                    btn.disabled = true;
                                    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';

                                    var fd = new FormData();
                                    fd.append('foto_serah_terima', _serahTerimaFile);
                                    var csrfName = '<?= csrf_token() ?>';
                                    var csrfInput = document.querySelector('input[name="' + csrfName + '"]');
                                    fd.append(csrfName, csrfInput ? csrfInput.value : '<?= csrf_hash() ?>');

                                    fetch('<?= site_url("erp/rentals/upload-foto-serah-terima/" . $rental["rental_id"]) ?>', {
                                        method: 'POST',
                                        body: fd
                                    })
                                    .then(function(r) { return r.json(); })
                                    .then(function(res) {
                                        if (res && res.csrf_hash && csrfInput) csrfInput.value = res.csrf_hash;
                                        if (res && res.success) {
                                            toastr.success(res.message || 'Foto serah terima tersimpan.');
                                            setTimeout(function() { window.location.reload(); }, 800);
                                        } else {
                                            toastr.error((res && res.message) || 'Gagal menyimpan foto.');
                                            btn.disabled = false;
                                            btn.innerHTML = '<i class="feather icon-save mr-1"></i> Simpan Foto';
                                        }
                                    })
                                    .catch(function() {
                                        toastr.error('Gagal terhubung ke server.');
                                        btn.disabled = false;
                                        btn.innerHTML = '<i class="feather icon-save mr-1"></i> Simpan Foto';
                                    });
                                }
                                </script>
                            <?php endif; ?>

                        </div><!-- end sc-wrap -->

                        <script>
                            var _sgState = {
                                pembayaran: '<?= $_bayar ?>',
                                denda: '<?= $_denda ?>',
                                approve: '<?= $_approve ?>',
                                status: '<?= $_sts ?>'
                            };
                            var _rentalId = '<?= $rental["rental_id"] ?>';
                            var _totalPriceForPayment = <?= (float)$totalPrice ?>;

                            function partialFormatRupiah(num) {
                                num = parseInt(num, 10);
                                if (isNaN(num) || num < 0) { num = 0; }
                                return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                            }
                            function partialUnformatRupiah(str) {
                                if (str === null || str === undefined) { return 0; }
                                var cleaned = String(str).replace(/\./g, '').replace(/[^0-9]/g, '');
                                return cleaned === '' ? 0 : parseInt(cleaned, 10);
                            }
                            $(document).on('input', '#partial-amount-display', function(){
                                var raw = partialUnformatRupiah($(this).val());
                                $(this).val(raw > 0 ? partialFormatRupiah(raw) : '');
                                document.getElementById('partial-amount-input').value = raw;
                            });

                            function togglePartialInput() {
                                var box = document.getElementById('partial-input-box');
                                if (box) {
                                    box.style.display = (box.style.display === 'none' || box.style.display === '') ? 'block' : 'none';
                                }
                            }

                            function setPembayaranBelum() {
                                document.getElementById('partial-input-box').style.display = 'none';
                                savePartialPaymentAmount(0);
                            }

                            function setPembayaranLunas() {
                                document.getElementById('partial-input-box').style.display = 'none';
                                savePartialPaymentAmount(_totalPriceForPayment);
                            }

                            function savePartialPayment() {
                                var val = document.getElementById('partial-amount-input').value;
                                var amount = parseFloat(val);
                                if (isNaN(amount) || amount < 0) {
                                    toastr.error('Masukkan jumlah yang valid.');
                                    return;
                                }
                                savePartialPaymentAmount(amount);
                            }

                            function savePartialPaymentAmount(amount) {
                                var saveEl = document.getElementById('save-pembayaran');
                                saveEl.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';

                                var csrfName = '<?= csrf_token() ?>';
                                var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';
                                var postData = { amount: amount, total_price: _totalPriceForPayment };
                                postData[csrfName] = csrfHash;

                                $.post('<?= site_url("erp/rentals/update-partial-payment/" . $rental["rental_id"]) ?>', postData, function(res) {
                                    if (res.csrf_hash) $('input[name="' + csrfName + '"]').val(res.csrf_hash);
                                    if (res.success) {
                                        saveEl.innerHTML = '<i class="feather icon-check" style="width:11px;height:11px;color:#22c55e;"></i> Tersimpan';
                                        setTimeout(function() { location.reload(); }, 700);
                                    } else {
                                        saveEl.innerHTML = '';
                                        toastr.error(res.message || 'Gagal menyimpan.');
                                    }
                                }, 'json').fail(function() {
                                    saveEl.innerHTML = '';
                                    toastr.error('Gagal menghubungi server.');
                                });
                            }

                            function autoSaveSg(field, val, el, cls) {
                                // Reset all btn - remove active color class
                                var ac = ['sc-green', 'sc-red', 'sc-blue', 'sc-yellow', 'sc-purple', 'sc-gray', 'sc-orange'];
                                el.closest('.sc-options').querySelectorAll('.sc-btn').forEach(function(b) {
                                    ac.forEach(function(a) {
                                        b.classList.remove(a);
                                    });
                                });
                                el.classList.add(cls);
                                _sgState[field] = val;

                                // Show saving
                                var saveEl = document.getElementById('save-' + field);
                                saveEl.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';

                                // AJAX save
                                var data = {
                                    status: _sgState.status,
                                    status_pembayaran: _sgState.pembayaran,
                                    status_denda: _sgState.denda,
                                    status_approve: _sgState.approve
                                };
                                data[$('input[name="<?= csrf_token() ?>"]').attr('name') || 'csrf_token'] =
                                    $('input[name="<?= csrf_token() ?>"]').val() || '<?= csrf_hash() ?>';

                                $.post('<?= site_url("erp/rentals/update_status/" . $rental["rental_id"]) ?>',
                                    data,
                                    function(res) {
                                        if (res.error === '' || !res.error) {
                                            saveEl.innerHTML = '<i class="feather icon-check" style="width:11px;height:11px;color:#22c55e;"></i> Tersimpan';
                                            setTimeout(function() {
                                                saveEl.innerHTML = '';
                                            }, 2000);
                                        } else {
                                            saveEl.innerHTML = '<span style="color:#ef4444;"><i class="feather icon-x" style="width:11px;height:11px;"></i> Gagal</span>';
                                        }
                                        if (res.csrf_hash) {
                                            $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
                                        }
                                    }, 'json'
                                ).fail(function() {
                                    saveEl.innerHTML = '<span style="color:#ef4444;"><i class="feather icon-x" style="width:11px;height:11px;"></i> Error</span>';
                                });
                            }
                        </script>
                    </div>
                </div>

            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <style>
            .rental-header-box {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 14px;
                box-shadow: 0 2px 8px -2px rgba(0, 0, 0, 0.05);
                padding: 12px 16px;
                margin-bottom: 14px;
            }
            .rental-toolbar {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 10px;
                padding-bottom: 10px;
                border-bottom: 1px solid #f1f5f9;
            }
            .rental-toolbar-left {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .rental-toolbar-right {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
            }
            .rental-pills-nav {
                display: flex;
                align-items: center;
                gap: 4px;
                background: #f1f5f9;
                padding: 4px;
                border-radius: 10px;
                border: 1px solid #e2e8f0;
                margin-bottom: 0;
                width: 100%;
            }
            .rental-pills-nav .nav-item {
                flex: 1 1 0;
                min-width: 0;
                display: flex;
                margin: 0;
            }
            .rental-pills-nav .nav-link {
                width: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                padding: 8px 10px;
                font-size: 12.5px;
                font-weight: 600;
                color: #64748b;
                border-radius: 7px;
                transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
                border: none;
                text-decoration: none;
                cursor: pointer;
                white-space: nowrap;
            }
            .rental-pills-nav .nav-link i {
                font-size: 13.5px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            .rental-pills-nav .nav-link:hover {
                color: #1e293b;
                background: #ffffff;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            }
            .rental-pills-nav .nav-link.active {
                color: #ffffff !important;
                background: linear-gradient(135deg, #6366f1, #4f46e5) !important;
                box-shadow: 0 2px 8px rgba(79, 70, 229, 0.25);
            }
            .rental-pills-nav .nav-link.active i {
                color: #ffffff !important;
            }
            .rental-pills-nav .nav-link.active .badge {
                background: #ffffff;
                color: #dc2626;
            }
            @media (max-width: 767.98px) {
                .rental-pills-nav {
                    overflow-x: auto;
                    flex-wrap: nowrap;
                    -webkit-overflow-scrolling: touch;
                }
                .rental-pills-nav .nav-item {
                    flex: 0 0 auto;
                }
                .rental-pills-nav .nav-link {
                    padding: 7px 14px;
                }
            }
        </style>

        <div class="rental-header-box">
            <!-- Top Toolbar: Quick Actions, Document Dropdown & Operations -->
            <div class="rental-toolbar">
                <div class="rental-toolbar-left">
                    <span class="badge" style="background:#eef2ff; color:#4f46e5; border:1px solid #c7d2fe; font-size:11.5px; font-weight:700; padding:4px 9px; border-radius:7px; font-family:monospace;">
                        <i class="feather icon-hash mr-0.5"></i><?= esc($rental['invoice_number'] ?? 'INV') ?>
                    </span>
                </div>

                <div class="rental-toolbar-right">
                    <!-- Foto Pengembalian / Tiba Gudang (Operational Action) -->
                    <?php
                        $_sts_now = $rental['status'] ?? '';
                        if ($_canFotoPengembalian):
                            if (in_array($_sts_now, ['new','pending','confirmed','aktif'])):
                    ?>
                        <button type="button" class="btn btn-sm btn-warning font-weight-bold waves-effect"
                            data-toggle="modal" data-target="#modalFotoPengembalian"
                            style="border-radius:7px; font-size:11.5px; padding:5px 11px; display:inline-flex; align-items:center; gap:5px; box-shadow:0 2px 6px rgba(245, 158, 11, 0.25);">
                            <i class="feather icon-camera"></i> Foto Pengembalian
                        </button>
                    <?php elseif ($_sts_now === 'pengembalian'): ?>
                        <button type="button" class="btn btn-sm btn-info font-weight-bold waves-effect"
                            data-toggle="modal" data-target="#modalFotoGudang"
                            style="border-radius:7px; font-size:11.5px; padding:5px 11px; display:inline-flex; align-items:center; gap:5px; box-shadow:0 2px 6px rgba(14, 165, 233, 0.25);">
                            <i class="feather icon-package"></i> Foto Tiba Gudang
                        </button>
                    <?php
                            endif;
                        endif;
                    ?>

                    <!-- Invoice Button -->
                    <?php if ($_canInvoice): ?>
                        <a href="<?= site_url('erp/rentals/invoice/' . $rental['rental_id']) ?>"
                            class="btn btn-sm btn-light-primary waves-effect"
                            style="border-radius:7px; font-size:11.5px; font-weight:600; padding:5px 11px; display:inline-flex; align-items:center; gap:5px;">
                            <i class="feather icon-file-text"></i> Invoice
                        </a>
                    <?php endif; ?>

                    <!-- Dokumen & Surat Dropdown -->
                    <?php if ($_canPerjanjian || $_canDokumen): ?>
                        <div class="dropdown d-inline-block">
                            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle waves-effect"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                style="border-radius:7px; font-size:11.5px; font-weight:600; padding:5px 11px; display:inline-flex; align-items:center; gap:5px; border-color:#cbd5e1; color:#334155; background:#fff;">
                                <i class="feather icon-printer text-primary"></i> Dokumen & Surat
                            </button>
                            <div class="dropdown-menu dropdown-menu-right shadow-sm border-0" style="border-radius:10px; min-width:210px; padding:6px; box-shadow:0 8px 20px rgba(0,0,0,0.08);">
                                <?php if ($_canPerjanjian): ?>
                                    <h6 class="dropdown-header text-muted font-weight-bold" style="font-size:9.5px; text-transform:uppercase; letter-spacing:0.5px; padding:6px 10px 3px;">Cetak Dokumen Legal</h6>
                                    <a class="dropdown-item py-1.5 px-2.5 rounded d-flex align-items-center" href="<?= site_url('erp/rentals/agreement/' . $rental['rental_id']) ?>" target="_blank" style="font-size:12px; font-weight:500;">
                                        <i class="feather icon-file-text mr-2 text-primary" style="font-size:13px;"></i> Perjanjian Sewa
                                    </a>
                                    <a class="dropdown-item py-1.5 px-2.5 rounded d-flex align-items-center" href="<?= site_url('erp/rentals/bast/' . $rental['rental_id']) ?>" target="_blank" style="font-size:12px; font-weight:500;">
                                        <i class="feather icon-truck mr-2 text-success" style="font-size:13px;"></i> Surat Jalan / BAST
                                    </a>
                                    <a class="dropdown-item py-1.5 px-2.5 rounded d-flex align-items-center" href="<?= site_url('erp/rentals/sp1/' . $rental['rental_id']) ?>" target="_blank" style="font-size:12px; font-weight:500;">
                                        <i class="feather icon-alert-triangle mr-2 text-warning" style="font-size:13px;"></i> Surat SP-1
                                    </a>
                                    <a class="dropdown-item py-1.5 px-2.5 rounded d-flex align-items-center" href="<?= site_url('erp/rentals/sp3/' . $rental['rental_id']) ?>" target="_blank" style="font-size:12px; font-weight:500;">
                                        <i class="feather icon-alert-octagon mr-2 text-danger" style="font-size:13px;"></i> SP-3 / Somasi
                                    </a>
                                <?php endif; ?>
                                <?php if ($_canDokumen): ?>
                                    <div class="dropdown-divider my-1"></div>
                                    <a class="dropdown-item py-1.5 px-2.5 rounded d-flex align-items-center text-secondary" href="javascript:void(0);" data-toggle="modal" data-target="#editDokumenModal" style="font-size:12px; font-weight:500;">
                                        <i class="feather icon-edit mr-2 text-info" style="font-size:13px;"></i> Edit / Upload Dokumen
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Deposit Action -->
                    <?php 
                    $_hasDepositPerm = in_array('deposit_return', staff_role_resource()) || in_array('deposit_return', $_res ?? []) || ($user_info['user_type'] ?? '') === 'superadmin' || ($user_info['user_type'] ?? '') === 'company';
                    if (($rental['jenis_sewa'] ?? '') !== 'perusahaan' && !$_isCli && ($_hasDepositPerm || (int)($rental['jumlah_deposit'] ?? 0) > 0)): 
                    ?>
                        <?php if (($rental['status_deposit'] ?? 'belum') === 'sudah'): ?>
                            <button type="button" class="btn btn-sm btn-light-success disabled" style="border-radius:7px; font-size:11.5px; font-weight:600; padding:5px 9px;" disabled>
                                <i class="feather icon-check-circle mr-1"></i> Deposit Selesai
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-sm btn-outline-success waves-effect"
                                style="border-radius:7px; font-size:11.5px; font-weight:600; padding:5px 9px; display:inline-flex; align-items:center; gap:4px;"
                                onclick="var p=document.getElementById('deposit-panel');if(p){p.style.display=p.style.display==='none'||p.style.display===''?'block':'none';}">
                                <i class="feather icon-dollar-sign mr-1"></i> Kembalikan Deposit
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- Hapus Rental -->
                    <?php if (!$_isCli): ?>
                        <button type="button" class="btn btn-sm btn-outline-danger waves-effect"
                            style="border-radius:7px; font-size:11.5px; font-weight:600; padding:5px 9px; display:inline-flex; align-items:center; gap:4px;"
                            onclick="confirmDeleteRental(<?= $rental['rental_id'] ?>, '<?= esc($rental['invoice_number']) ?>')" title="Hapus Rental">
                            <i class="feather icon-trash-2"></i> Hapus
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Bottom: Clean Segmented Navigation Tabs -->
            <ul class="nav nav-pills rental-pills-nav" role="tablist">
                <li class="nav-item">
                    <a href="#pills-overview" data-toggle="tab" class="nav-link active">
                        <i class="feather icon-info"></i> <span>Overview</span>
                    </a>
                </li>
                <?php if ($_canEdit): ?>
                    <li class="nav-item">
                        <a href="#pills-edit" data-toggle="tab" class="nav-link">
                            <i class="feather icon-edit"></i> <span>Edit Data</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($_canExtend): ?>
                    <li class="nav-item">
                        <a href="#pills-extend" data-toggle="tab" class="nav-link">
                            <i class="feather icon-calendar"></i> <span>Rental Extend</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($_canDokumen): ?>
                    <li class="nav-item">
                        <a href="#pills-dokumen" data-toggle="tab" class="nav-link">
                            <i class="feather icon-folder"></i> <span>Berkas Dokumen</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($_canPerjanjian): ?>
                    <li class="nav-item">
                        <a href="#pills-hutang" data-toggle="tab" class="nav-link <?= $_debt ? 'text-danger' : '' ?>">
                            <i class="feather icon-alert-circle"></i> <span>Hutang</span>
                            <?php if (!empty($_debtCount) && $_debtCount > 0): ?>
                                <span class="badge badge-danger ml-1" style="font-size:10px; border-radius:10px; font-weight:700; padding:2px 6px;"><?= $_debtCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (!empty($_billings)): ?>
                    <li class="nav-item">
                        <a href="#pills-tagihan" data-toggle="tab" class="nav-link">
                            <i class="feather icon-calendar"></i> <span>Tagihan Bulanan</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- Flash Alert Potong Deposit Success -->
        <?php $depInfo = session()->getFlashdata('deposit_cut_info'); ?>
        <?php if (!empty($depInfo)): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" style="border-left: 5px solid #10b981; background: #ecfdf5; color: #065f46; border-radius: 10px;" role="alert">
            <div class="d-flex align-items-start justify-content-between flex-wrap" style="gap: 12px;">
                <div>
                    <h5 class="alert-heading font-weight-bold mb-1" style="color: #065f46; font-size: 15px;">
                        <i class="feather icon-check-circle mr-1"></i> Perpanjangan Berhasil Diproses dengan Pemotongan Deposit!
                    </h5>
                    <p class="mb-2" style="font-size: 13px;">
                        Biaya perpanjangan sewa telah berhasil dipotong dari saldo deposit. Beritahukan rincian saldo kepada client via WhatsApp:
                    </p>
                    <div class="p-2.5 rounded mb-2" style="background: rgba(255,255,255,0.85); border: 1px dashed #6ee7b7; font-size: 12.5px; display: flex; flex-wrap: wrap; gap: 15px;">
                        <span>Deposit Semula: <strong>Rp <?= number_format($depInfo['old_deposit'], 0, ',', '.') ?></strong></span>
                        <span>Dipotong: <strong class="text-danger">Rp <?= number_format($depInfo['cut_amount'], 0, ',', '.') ?></strong></span>
                        <span>Sisa Saldo Deposit: <strong class="text-success">Rp <?= number_format($depInfo['sisa_deposit'], 0, ',', '.') ?></strong></span>
                        <span>Sisa Tagihan: <strong class="text-primary"><?= $depInfo['sisa_tagihan'] <= 0 ? 'Rp 0 (Lunas)' : 'Rp ' . number_format($depInfo['sisa_tagihan'], 0, ',', '.') ?></strong></span>
                    </div>
                </div>
                <div class="d-flex align-items-center mt-2 mt-md-0" style="gap: 8px;">
                    <a href="https://wa.me/<?= $depInfo['clean_wa'] ?>?text=<?= rawurlencode($depInfo['wa_msg']) ?>" target="_blank" class="btn btn-success font-weight-bold shadow-sm" style="font-size: 12.5px; border-radius: 7px; padding: 6px 14px;">
                        <i class="fab fa-whatsapp mr-1"></i> Kirim WA ke Client
                    </a>
                    <button type="button" class="btn btn-outline-secondary" onclick="navigator.clipboard.writeText(`<?= addslashes($depInfo['wa_msg']) ?>`).then(() => toastr.success('Pesan WhatsApp berhasil disalin!'));" style="font-size: 12.5px; border-radius: 7px; padding: 6px 12px;">
                        <i class="feather icon-copy mr-1"></i> Salin Pesan
                    </button>
                </div>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="color: #065f46;">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <?php endif; ?>

        <!-- Deposit Return Panel -->
        <?php
            $namaBank      = $rental['nama_bank']      ?? '';
            $nomorRek      = $rental['nomor_rekening'] ?? '';
            $namaRek       = $rental['nama_rekening']  ?? '';
            $depositAmount = (int)($rental['jumlah_deposit'] ?? 0);
            $inheritedFrom = $rental['inherited_deposit_from'] ?? null;
        ?>
        <?php if (($rental['jenis_sewa'] ?? '') !== 'perusahaan' && !$_isCli): ?>
        <div id="deposit-panel" style="display:none;" class="card border-success mb-3">
            <div class="card-body">
                <h6 class="font-weight-bold text-success mb-3">
                    <i class="feather icon-dollar-sign mr-1"></i> Pengembalian Deposit
                    <?php if ($depositAmount > 0): ?>
                        Rp <?= number_format($depositAmount, 0, ',', '.') ?>
                        <?php if (!empty($inheritedFrom)): ?>
                            <span class="badge badge-info ml-2" style="font-size:11px; font-weight:500;">
                                <i class="feather icon-link mr-1"></i> Dialihkan dari rental #<?= esc($inheritedFrom) ?>
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                </h6>
                <?php if (($rental['status_deposit'] ?? 'belum') === 'sudah'): ?>
                    <div class="alert alert-success mb-3"><i class="feather icon-check-circle mr-1"></i> Deposit sudah berhasil ditransfer untuk rental ini.</div>
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('deposit-panel').style.display='none'">
                        Tutup
                    </button>
                <?php elseif (!empty($nomorRek)): ?>
                    <table class="table table-sm table-borderless mb-3">
                        <tr><td class="text-muted" style="width:140px;">Nama Bank</td><td><strong><?= esc($namaBank) ?></strong></td></tr>
                        <tr><td class="text-muted">No. Rekening</td><td><strong><?= esc($nomorRek) ?></strong></td></tr>
                        <tr><td class="text-muted">Nama Penerima</td><td><strong><?= esc($namaRek) ?></strong></td></tr>
                        <tr>
                            <td class="text-muted">Jumlah</td>
                            <td>
                                <?php if ($depositAmount > 0): ?>
                                    <strong class="text-success">Rp <?= number_format($depositAmount, 0, ',', '.') ?></strong>
                                    <?php if (!empty($inheritedFrom)): ?>
                                        <span class="badge badge-info ml-2" style="font-size:11px; font-weight:500;">
                                            <i class="feather icon-link mr-1"></i> Dari rental #<?= esc($inheritedFrom) ?>
                                        </span>
                                    <?php endif; ?>
                                    <input type="hidden" id="deposit_amount_val" value="<?= $depositAmount ?>">
                                <?php else: ?>
                                    <div class="input-group input-group-sm mb-1" style="max-width:260px;">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text font-weight-bold">Rp</span>
                                        </div>
                                        <input type="number" id="deposit_amount_val" class="form-control font-weight-bold text-success" placeholder="Nominal deposit" value="700000" min="10000" step="10000">
                                    </div>
                                    <small class="text-muted">Deposit tercatat Rp 0 pada rental ini. Masukkan nominal deposit yang ingin dikembalikan.</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                    <button type="button" class="btn btn-success" id="btn-transfer-deposit" onclick="submitDepositReturn(this, <?= (int)$rental['rental_id'] ?>)">
                        <i class="feather icon-send mr-1"></i> Transfer Sekarang
                    </button>
                    <button type="button" class="btn btn-secondary ml-2" onclick="document.getElementById('deposit-panel').style.display='none'">
                        Batal
                    </button>
                    <button type="button" class="btn btn-outline-danger ml-2" onclick="confirmDeleteDeposit(<?= (int)$rental['rental_id'] ?>)">
                        <i class="feather icon-trash-2 mr-1"></i> Hapus Deposit
                    </button>
                <?php else: ?>
                    <div class="alert alert-warning">Data rekening pengembalian deposit tidak tersedia.</div>
                    <button type="button" class="btn btn-outline-danger" onclick="confirmDeleteDeposit(<?= (int)$rental['rental_id'] ?>)">
                        <i class="feather icon-trash-2 mr-1"></i> Hapus Deposit
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <script>
        function submitDepositReturn(btn, rentalId) {
            var amtInput = document.getElementById('deposit_amount_val');
            var amount = amtInput ? amtInput.value : '';
            if (!amount || parseInt(amount) <= 0) {
                toastr.error('Nominal deposit tidak valid.');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="feather icon-loader mr-1"></i> Memproses...';

            var csrfName = '<?= csrf_token() ?>';
            var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';
            var formData = new FormData();
            formData.append('amount', amount);
            formData.append('jumlah_deposit', amount);
            formData.append(csrfName, csrfHash);

            fetch('<?= site_url('erp/rentals/return-deposit/') ?>' + rentalId, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.success) {
                    sessionStorage.setItem('reopen_deposit_panel', '1');
                    toastr.success(d.message);
                    setTimeout(function() { location.reload(); }, 1500);
                } else {
                    toastr.error(d.message);
                    btn.disabled = false;
                    btn.innerHTML = '<i class="feather icon-send mr-1"></i> Transfer Sekarang';
                }
            })
            .catch(function() {
                toastr.error('Gagal memproses transfer deposit, coba lagi.');
                btn.disabled = false;
                btn.innerHTML = '<i class="feather icon-send mr-1"></i> Transfer Sekarang';
            });
        }
        function confirmDeleteDeposit(rentalId) {
            Swal.fire({
                title: 'Hapus Data Deposit?',
                html: 'Deposit untuk rental ini akan dihapus dan dianggap sudah tidak ada yang perlu dikembalikan.<br><strong>Tindakan ini tidak bisa dibatalkan.</strong>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="feather icon-trash-2 mr-1"></i> Ya, Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(function(result) {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Menghapus...',
                        allowOutsideClick: false,
                        didOpen: function() { Swal.showLoading(); }
                    });
                    var csrfName = '<?= csrf_token() ?>';
                    var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';
                    var postData = {};
                    postData[csrfName] = csrfHash;

                    $.post('<?= site_url('erp/rentals/delete-deposit') ?>/' + rentalId, postData, function(res) {
                        if (res.success) {
                            sessionStorage.setItem('reopen_deposit_panel', '1');
                            Swal.fire({
                                title: 'Berhasil!',
                                text: res.message || 'Deposit berhasil dihapus.',
                                icon: 'success',
                                confirmButtonColor: '#10b981'
                            }).then(function() { location.reload(); });
                        } else {
                            Swal.fire('Gagal', res.message || 'Terjadi kesalahan.', 'error');
                        }
                    }, 'json').fail(function() {
                        Swal.fire('Error', 'Gagal menghubungi server.', 'error');
                    });
                }
            });
        }

        // Buka kembali panel Deposit otomatis setelah reload, kalau baru saja proses hapus/transfer deposit
        document.addEventListener('DOMContentLoaded', function() {
            if (sessionStorage.getItem('reopen_deposit_panel') === '1') {
                sessionStorage.removeItem('reopen_deposit_panel');
                var panel = document.getElementById('deposit-panel');
                if (panel) {
                    panel.style.display = 'block';
                    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }
        });
        </script>

        <div class="card">
            <div class="tab-content" id="pills-tabContent">
                <div class="tab-pane fade active show" id="pills-overview" role="tabpanel" aria-labelledby="pills-overview-tab">
                    <div class="card-body" style="padding:20px;">
                        <?php
                        $startDate = new Time($rental['invoice_date']);
                        $endDate   = new Time($rental['invoice_due_date']);
                        $totalHari = abs($startDate->difference($endDate)->getDays());
                        $isPaid    = ($rental['status_pembayaran'] ?? '') === 'sudah';

                        $warnaMap = [
                            'merah'  => ['bg' => '#fef2f2', 'border' => '#fca5a5', 'text' => '#dc2626', 'dot' => '🔴'],
                            'jingga' => ['bg' => '#fff7ed', 'border' => '#fdba74', 'text' => '#ea580c', 'dot' => '🟠'],
                            'kuning' => ['bg' => '#fefce8', 'border' => '#fde047', 'text' => '#ca8a04', 'dot' => '🟡'],
                            'hijau'  => ['bg' => '#f0fdf4', 'border' => '#86efac', 'text' => '#16a34a', 'dot' => '🟢'],
                            'biru'   => ['bg' => '#eff6ff', 'border' => '#93c5fd', 'text' => '#2563eb', 'dot' => '🔵'],
                            'nila'   => ['bg' => '#eef2ff', 'border' => '#818cf8', 'text' => '#4338ca', 'dot' => '🟣'],
                            'ungu'   => ['bg' => '#faf5ff', 'border' => '#c084fc', 'text' => '#9333ea', 'dot' => '🟣'],
                        ];
                        $warna = strtolower($rak_info['warna'] ?? '');
                        $ws = $warnaMap[$warna] ?? ['bg' => '#f8fafc', 'border' => '#e2e8f0', 'text' => '#475569', 'dot' => '📁'];

                        $assigned_kurir_name = null;
                        if (!empty($rental['kurir_id'])) {
                            foreach ($couriers_list ?? [] as $kurir) {
                                if ($kurir['user_id'] == $rental['kurir_id']) {
                                    $assigned_kurir_name = $kurir['name'];
                                    break;
                                }
                            }
                        }

                        $accessoriesNames = [];
                        if (!empty($rental['accessories'])) {
                            $accArr = json_decode($rental['accessories'], true);
                            if (is_array($accArr)) {
                                $firstAcc = reset($accArr);
                                if (is_array($firstAcc)) {
                                    foreach ($accArr as $acc) {
                                        if (!empty($acc['nama'])) {
                                            $accessoriesNames[] = esc($acc['nama']);
                                        }
                                    }
                                } else {
                                    $accIds = array_filter($accArr, fn($v) => is_numeric($v));
                                    if (!empty($accIds)) {
                                        $db_temp = \Config\Database::connect();
                                        try {
                                            $accRecs = $db_temp->table('ci_rental_accessories')->whereIn('id', $accIds)->get()->getResultArray();
                                            foreach ($accRecs as $ar) {
                                                $accessoriesNames[] = esc($ar['nama']);
                                            }
                                        } catch (\Throwable $e) {}
                                    }
                                }
                            }
                        }
                        ?>
                        <style>
                            .ov-card {
                                background: #ffffff;
                                border: 1px solid #e2e8f0;
                                border-radius: 12px;
                                margin-bottom: 20px;
                                box-shadow: 0 1px 3px rgba(0,0,0,0.03);
                                height: 100%;
                                display: flex;
                                flex-direction: column;
                            }
                            .ov-card-header {
                                background: #f8fafc;
                                border-bottom: 1px solid #edf2f7;
                                padding: 12px 18px;
                                display: flex;
                                align-items: center;
                                justify-content: space-between;
                                border-top-left-radius: 11px;
                                border-top-right-radius: 11px;
                            }
                            .ov-card-title {
                                font-size: 12.5px;
                                font-weight: 700;
                                text-transform: uppercase;
                                letter-spacing: 0.5px;
                                color: #334155;
                                margin: 0;
                                display: flex;
                                align-items: center;
                                gap: 8px;
                            }
                            .ov-card-body {
                                padding: 14px 18px;
                                flex: 1;
                            }
                            .ov-card-body.ov-equal-height {
                                display: flex;
                                flex-direction: column;
                                justify-content: space-between;
                            }
                            .ov-row {
                                display: flex;
                                justify-content: space-between;
                                align-items: center;
                                padding: 9px 0;
                                border-bottom: 1px solid #f1f5f9;
                                font-size: 13px;
                            }
                            .ov-row:last-child {
                                border-bottom: none;
                                padding-bottom: 0;
                            }
                            .ov-row:first-child {
                                padding-top: 0;
                            }
                            .ov-label {
                                color: #64748b;
                                font-size: 12.5px;
                                font-weight: 500;
                                flex: 0 0 auto;
                                white-space: nowrap;
                                padding-right: 12px;
                            }
                            .ov-value {
                                color: #1e293b;
                                font-size: 13px;
                                font-weight: 600;
                                flex: 1;
                                text-align: right;
                            }
                            .ov-tag {
                                display: inline-flex;
                                align-items: center;
                                background: #f1f5f9;
                                color: #334155;
                                border: 1px solid #e2e8f0;
                                border-radius: 6px;
                                padding: 2.5px 8px;
                                font-size: 11px;
                                font-weight: 600;
                                line-height: 1.2;
                                white-space: nowrap;
                            }
                        </style>

                        <div class="row">
                            <!-- Kolom Kiri: Informasi Unit & Rental -->
                            <div class="col-lg-6 mb-4 d-flex flex-column">
                                <div class="ov-card mb-0">
                                    <div class="ov-card-header">
                                        <h6 class="ov-card-title">
                                            <i class="feather icon-cpu text-primary"></i> Detail Unit & Sewa
                                        </h6>
                                        <span class="badge badge-light-primary" style="font-size:11px; font-weight:600; border-radius:6px;">
                                            <?= esc($rental['total_laptop']) ?> Unit
                                        </span>
                                    </div>
                                    <div class="ov-card-body ov-equal-height">
                                        <div class="ov-row">
                                            <span class="ov-label">Model Laptop</span>
                                            <span class="ov-value" style="font-size:13.5px; color:#0f172a;"><?= esc($safe_laptop_name) ?></span>
                                        </div>
                                        <div class="ov-row">
                                            <span class="ov-label">Barcode Unit</span>
                                            <span class="ov-value">
                                                <?php if (!empty($rental['barcode'])): ?>
                                                    <span class="badge badge-light-secondary" style="font-family:monospace; font-size:11.5px; font-weight:700;">
                                                        #<?= esc($rental['barcode']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted font-weight-normal">Belum Discan</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="ov-row">
                                            <span class="ov-label">Durasi & Periode</span>
                                            <span class="ov-value">
                                                <span class="font-weight-bold text-dark"><?= $totalHari ?> Hari</span>
                                                <span class="text-muted font-weight-normal d-block" style="font-size:11px;">
                                                    <?= !empty($rental['invoice_date']) ? date('d M Y', strtotime($rental['invoice_date'])) : '-' ?> s/d <?= !empty($rental['invoice_due_date']) ? date('d M Y', strtotime($rental['invoice_due_date'])) : '-' ?>
                                                </span>
                                            </span>
                                        </div>
                                        <div class="ov-row">
                                            <span class="ov-label">Kurir Bertugas</span>
                                            <span class="ov-value">
                                                <?php if (!empty($assigned_kurir_name)): ?>
                                                    <i class="feather icon-truck text-muted mr-1"></i><?= esc($assigned_kurir_name) ?>
                                                <?php else: ?>
                                                    <span class="text-muted font-weight-normal">Belum Ditugaskan</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="ov-row" style="align-items: flex-start; padding-top: 6px; padding-bottom: 6px;">
                                            <span class="ov-label pt-1">Aksesoris</span>
                                            <span class="ov-value d-flex flex-wrap justify-content-end" style="gap: 5px;">
                                                <?php if (!empty($accessoriesNames)): ?>
                                                    <?php foreach ($accessoriesNames as $acc): ?>
                                                        <span class="ov-tag m-0"><?= $acc ?></span>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <span class="text-muted font-weight-normal">Standar</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="ov-row" style="align-items: flex-start; padding-top: 6px; padding-bottom: 6px;">
                                            <span class="ov-label pt-1">Jaminan Fisik</span>
                                            <span class="ov-value d-flex flex-wrap justify-content-end" style="gap: 5px;">
                                                <?php if (!empty($jaminanNames)): ?>
                                                    <?php foreach ($jaminanNames as $jmn): ?>
                                                        <span class="ov-tag m-0" style="background:#fef3c7; color:#92400e; border-color:#fde68a;"><?= strtoupper(esc($jmn)) ?></span>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <span class="text-muted font-weight-normal">-</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <!-- RAK DOKUMEN (READ-ONLY) -->
                                        <div class="ov-row">
                                            <span class="ov-label">Rak Dokumen</span>
                                            <span class="ov-value">
                                                <?php if (!empty($rak_info)): ?>
                                                    <span class="badge px-2.5 py-1" style="font-size: 11.5px; font-weight: 600; border-radius: 6px; background: <?= $ws['bg'] ?>; color: <?= $ws['text'] ?>; border: 1px solid <?= $ws['border'] ?>;">
                                                        <?= $ws['dot'] ?> <?= esc($rak_info['nama_rak']) ?> (<?= esc(ucfirst($rak_info['warna'])) ?>)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted font-weight-normal">Belum Diatur</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Kolom Kanan: Identitas Penyewa -->
                            <div class="col-lg-6 mb-4 d-flex flex-column">
                                <div class="ov-card mb-0">
                                    <div class="ov-card-header">
                                        <h6 class="ov-card-title">
                                            <i class="feather icon-user text-success"></i> Identitas Penyewa
                                            <?php if (!empty($rental['renter_id'])): ?><a href="<?= site_url('erp/impersonate/' . $rental['renter_id']) ?>" target="_blank" class="btn btn-sm btn-info ml-2"><i class="feather icon-eye"></i> Lihat Tampilan Klien</a><?php endif; ?>
                                        </h6>
                                        <span class="badge badge-light-success" style="font-size:11px; font-weight:600; text-transform:capitalize; border-radius:6px;">
                                            <?= esc($rental['jenis_sewa'] ?? 'Pribadi') ?>
                                        </span>
                                    </div>
                                    <div class="ov-card-body ov-equal-height">
                                        <div class="ov-row">
                                            <span class="ov-label"><?= $rental['jenis_sewa'] === 'pribadi' ? 'Nama Pelanggan' : 'Nama Perusahaan' ?></span>
                                            <span class="ov-value" style="font-size:13.5px; color:#0f172a;">
                                                <?= esc($rental['jenis_sewa'] === 'pribadi' ? $rental['nama_pribadi'] : $rental['nama_perusahaan']) ?>
                                            </span>
                                        </div>
                                        <div class="ov-row">
                                            <span class="ov-label"><?= $rental['jenis_sewa'] === 'pribadi' ? 'NIK' : 'NPWP' ?></span>
                                            <span class="ov-value" style="font-family:monospace;">
                                                <?= esc($rental['jenis_sewa'] === 'pribadi' ? ($rental['nik_pribadi'] ?? '-') : ($rental['npwp'] ?? '-')) ?>
                                            </span>
                                        </div>
                                        <div class="ov-row">
                                            <span class="ov-label">WhatsApp</span>
                                            <span class="ov-value">
                                                <?php if (!empty($rental['whatsapp'])): ?>
                                                    <?php
                                                    $clean_wa = preg_replace('/[^0-9]/', '', $rental['whatsapp']);
                                                    if (substr($clean_wa, 0, 1) === '0') $clean_wa = '62' . substr($clean_wa, 1);
                                                    ?>
                                                    <span class="d-inline-flex align-items-center" style="gap:6px; flex-wrap:wrap;">
                                                        <span id="wa-number-rental" onclick="copyWaRental()" title="Klik untuk menyalin nomor"
                                                              style="font-family:monospace; font-size:12.5px; font-weight:700; color:#0f172a; cursor:pointer; user-select:all; padding:2px 8px; border:1px solid #e2e8f0; border-radius:6px; background:#f8fafc;"
                                                              role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();copyWaRental();}"><?= esc($rental['whatsapp']) ?></span>
                                                        <button type="button" id="btn-copy-wa-rental" class="btn btn-xs btn-outline-secondary" onclick="copyWaRental()" title="Salin nomor WhatsApp" style="border-radius:6px; padding:3px 8px;">
                                                            <i class="feather icon-copy" style="font-size:11px;"></i>
                                                        </button>
                                                        <a href="https://wa.me/<?= $clean_wa ?>" target="_blank" class="btn btn-xs btn-success waves-effect" style="border-radius:6px; font-size:11px; font-weight:600; padding:3px 8px;">
                                                            <i class="fab fa-whatsapp mr-1"></i>Chat
                                                        </a>
                                                    </span>
                                                    <script>
                                                    if (typeof window.copyWaRental !== 'function') {
                                                        window.copyWaRental = function () {
                                                            var el = document.getElementById('wa-number-rental');
                                                            if (!el) return;
                                                            var text = el.textContent.trim();
                                                            var done = function () {
                                                                var b = document.getElementById('btn-copy-wa-rental');
                                                                if (!b) return;
                                                                var old = b.innerHTML;
                                                                b.innerHTML = '<i class="feather icon-check" style="font-size:11px;"></i>';
                                                                b.classList.remove('btn-outline-secondary');
                                                                b.classList.add('btn-success');
                                                                b.title = 'Nomor disalin';
                                                                setTimeout(function () {
                                                                    b.innerHTML = old;
                                                                    b.classList.add('btn-outline-secondary');
                                                                    b.classList.remove('btn-success');
                                                                    b.title = 'Salin nomor WhatsApp';
                                                                }, 1500);
                                                            };
                                                            var fallback = function () {
                                                                var r = document.createRange();
                                                                r.selectNodeContents(el);
                                                                var s = window.getSelection();
                                                                s.removeAllRanges();
                                                                s.addRange(r);
                                                                try { document.execCommand('copy'); } catch (e) {}
                                                                s.removeAllRanges();
                                                                done();
                                                            };
                                                            if (navigator.clipboard && window.isSecureContext) {
                                                                navigator.clipboard.writeText(text).then(done, fallback);
                                                            } else {
                                                                fallback();
                                                            }
                                                        };
                                                    }
                                                    </script>
                                                <?php else: ?>
                                                    <span class="text-muted font-weight-normal">-</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="ov-row">
                                            <span class="ov-label">Google Kontak</span>
                                            <span class="ov-value" id="google-contact-status-wrap">
                                                <?php if (!empty($rental['google_contact_saved'])): ?>
                                                    <span class="badge badge-light-success font-weight-bold" style="border-radius:6px; font-size:11px; padding:3px 8px;" title="Tersimpan pada <?= esc($rental['google_contact_saved_at'] ?? '') ?>">
                                                        <i class="fas fa-check-circle mr-1"></i>Tersimpan di Akun Bisnis
                                                    </span>
                                                    <button type="button" class="btn btn-xs btn-outline-secondary ml-1" onclick="saveToGoogleContacts(<?= $rental['rental_id'] ?>)" title="Sinkronkan Ulang Kontak ke Google" style="border-radius:6px; padding:2px 6px;">
                                                        <i class="fas fa-sync-alt"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-xs btn-primary waves-effect" id="btn-save-contact" onclick="saveToGoogleContacts(<?= $rental['rental_id'] ?>)" style="border-radius:6px; font-size:11px; font-weight:600; padding:2px 8px;">
                                                        <i class="fab fa-google mr-1"></i>Simpan ke Akun Bisnis
                                                    </button>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="ov-row">
                                            <span class="ov-label">Kontak Darurat</span>
                                            <span class="ov-value"><?= esc($rental['emergency_contact_number'] ?? '-') ?></span>
                                        </div>
                                        <div class="ov-row" style="align-items: flex-start;">
                                            <span class="ov-label">Alamat KTP</span>
                                            <span class="ov-value" style="font-size:11.5px; font-weight:500;">
                                                <i class="feather icon-map-pin text-muted mr-0.5"></i>
                                                <?= esc($rental['provinsi_ktp'] ?? '') ?><?= !empty($rental['kabupaten_ktp']) ? ', ' . esc($rental['kabupaten_ktp']) : '' ?><?= !empty($rental['kecamatan_ktp']) ? ', ' . esc($rental['kecamatan_ktp']) : '' ?>
                                            </span>
                                        </div>
                                        <div class="ov-row" style="align-items: flex-start;">
                                            <span class="ov-label">Alamat Domisili</span>
                                            <span class="ov-value" style="font-size:11.5px; font-weight:500;">
                                                <i class="feather icon-home text-muted mr-0.5"></i>
                                                <?= esc($rental['provinsi_current'] ?? '') ?><?= !empty($rental['kabupaten_current']) ? ', ' . esc($rental['kabupaten_current']) : '' ?><?= !empty($rental['kecamatan_current']) ? ', ' . esc($rental['kecamatan_current']) : '' ?>
                                            </span>
                                        </div>
                                        <?php if (!empty($rental['kesesuaian_admin']) || !empty($rental['masukan_admin'])): ?>
                                        <div class="ov-row" style="align-items: flex-start; border-top:1px dashed #e2e8f0; padding-top:8px; margin-top:8px;">
                                            <span class="ov-label">Respon Admin / Bot</span>
                                            <div class="ov-value text-right" style="font-size:12px;">
                                                <?php if (($rental['kesesuaian_admin'] ?? '') === 'belum_sesuai'): ?>
                                                    <span class="badge badge-light-danger" style="font-weight:700;">Belum Sesuai 👎</span>
                                                <?php else: ?>
                                                    <span class="badge badge-light-success" style="font-weight:700;">Sudah Sesuai 👍</span>
                                                <?php endif; ?>
                                                <?php if (!empty($rental['masukan_admin'])): ?>
                                                    <div class="text-muted mt-1" style="font-size:11px; font-style:italic; max-width:240px; word-break:break-word;">
                                                        "<?= esc($rental['masukan_admin']) ?>"
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Baris Bawah: Rincian Pembayaran (PANJANG 2 BOX / FULL WIDTH COL-12) -->
                            <div class="col-12">
                                <div class="ov-card mb-0">
                                    <div class="ov-card-header">
                                        <h6 class="ov-card-title">
                                            <i class="feather icon-credit-card text-warning"></i> Rincian Pembayaran
                                        </h6>
                                        <span class="badge" style="background:<?= $isPaid ? '#dcfce7' : ($_bayar === 'sebagian' ? '#fff7ed' : '#fef2f2') ?>; color:<?= $isPaid ? '#16a34a' : ($_bayar === 'sebagian' ? '#ea580c' : '#dc2626') ?>; border-radius:6px; font-size:11px; font-weight:700; padding:4px 10px;">
                                            <?= $isPaid ? 'LUNAS' : ($_bayar === 'sebagian' ? 'SEBAGIAN' : 'BELUM LUNAS') ?>
                                        </span>
                                    </div>
                                    <div class="ov-card-body">
                                        <!-- Highlight Pembayaran -->
                                        <div class="d-flex align-items-center justify-content-between p-3 rounded mb-3" style="background:<?= $isPaid ? '#f0fdf4' : '#fef2f2' ?>; border:1px solid <?= $isPaid ? '#bbf7d0' : '#fecaca' ?>;">
                                            <div class="d-flex align-items-center flex-wrap" style="gap: 28px;">
                                                <div>
                                                    <span style="font-size:10.5px; font-weight:700; text-transform:uppercase; color:<?= $isPaid ? '#16a34a' : '#dc2626' ?>; display:block;">Total Biaya Tagihan</span>
                                                    <strong style="font-size:20px; color:<?= $isPaid ? '#16a34a' : '#dc2626' ?>;">Rp <?= number_format($totalPrice, 0, ',', '.') ?></strong>
                                                </div>
                                                <div style="border-left:1px solid <?= $isPaid ? '#bbf7d0' : '#fecaca' ?>; padding-left:20px;">
                                                    <span style="font-size:10.5px; font-weight:700; text-transform:uppercase; color:#64748b; display:block;">Sudah Dibayar</span>
                                                    <strong style="font-size:17px; color:#16a34a;">Rp <?= number_format($_dibayar, 0, ',', '.') ?></strong>
                                                </div>
                                            </div>
                                            <div class="text-right">
                                                <span style="font-size:10.5px; font-weight:600; color:#64748b; display:block;">Sisa Tagihan</span>
                                                <strong style="font-size:18px; color:<?= max(0, $totalPrice - $_dibayar) > 0 ? '#dc2626' : '#16a34a' ?>;">
                                                    Rp <?= number_format(max(0, $totalPrice - $_dibayar), 0, ',', '.') ?>
                                                </strong>
                                            </div>
                                        </div>

                                        <!-- Detail Rincian Grid 2 Kolom -->
                                        <div class="row">
                                            <div class="col-md-6 pr-md-4">
                                                <div class="ov-row" style="min-height: 40px;">
                                                    <span class="ov-label">Biaya Sewa Harian</span>
                                                    <span class="ov-value">
                                                        Rp <?= number_format((int) ($unitPrice ?? 0), 0, ',', '.') ?>
                                                        <small class="text-muted font-weight-normal">&times; <?= (int) ($totalHari ?? ($rental['lama_sewa'] ?? 0)) ?> hari</small>
                                                    </span>
                                                </div>
                                                <div class="ov-row" style="min-height: 40px;">
                                                    <span class="ov-label">Total Sewa</span>
                                                    <span class="ov-value font-weight-bold">Rp <?= number_format((int) ($unitPrice ?? 0) * (int) ($totalHari ?? ($rental['lama_sewa'] ?? 0)), 0, ',', '.') ?></span>
                                                </div>
                                                <div class="ov-row" style="min-height: 40px;">
                                                    <span class="ov-label">Biaya Ongkos Kirim</span>
                                                    <span class="ov-value">Rp <?= number_format($rental['biaya_kirim'] ?? 0, 0, ',', '.') ?></span>
                                                </div>
                                                <div class="ov-row" style="min-height: 40px;">
                                                    <span class="ov-label">Biaya Administrasi</span>
                                                    <span class="ov-value">Rp <?= number_format((int)($adminFee ?? 7000), 0, ',', '.') ?></span>
                                                </div>
                                                <?php if (!empty($invoiceDiscount)): ?>
                                                <div class="ov-row" style="min-height: 40px;">
                                                    <span class="ov-label">Potongan Harga</span>
                                                    <span class="ov-value text-danger font-weight-bold">- Rp <?= number_format((int)$invoiceDiscount, 0, ',', '.') ?></span>
                                                </div>
                                                <?php endif; ?>
                                                <?php if ((int)($rental['jumlah_deposit'] ?? 0) > 0): ?>
                                                <div class="ov-row" style="min-height: 40px;">
                                                    <span class="ov-label">Uang Deposit (Jaminan)</span>
                                                    <span class="ov-value text-success font-weight-bold">
                                                        Rp <?= number_format((int)$rental['jumlah_deposit'], 0, ',', '.') ?>
                                                        <?php if (($rental['metode_pembayaran'] ?? '') === 'Potong Deposit' || strpos(($rental['notes'] ?? ''), '[POTONG DEPOSIT]') !== false): ?>
                                                            <span class="badge badge-light-info ml-1 font-weight-bold" style="font-size: 10px; vertical-align: middle;">Sisa Setelah Perpanjangan</span>
                                                        <?php endif; ?>
                                                        <small class="text-muted d-block font-weight-normal" style="font-size: 11px;">(Dikembalikan saat masa sewa selesai)</small>
                                                    </span>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-6 pl-md-4" style="border-left: 1px solid #f1f5f9;">
                                                <div class="ov-row" style="min-height: 40px;">
                                                    <span class="ov-label">Status Denda</span>
                                                    <span class="ov-value">
                                                        <?php if (($rental['status_denda'] ?? '') === 'yes'): ?>
                                                            <span class="badge badge-light-danger" style="font-size:11px; font-weight:700;">⚠ Kena Denda</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-light-success" style="font-size:11px; font-weight:700;">✓ Aman</span>
                                                        <?php endif; ?>
                                                    </span>
                                                </div>
                                                <div class="ov-row" style="min-height: 40px;">
                                                    <span class="ov-label">Catatan</span>
                                                    <span class="ov-value <?= empty($rental['notes']) ? 'text-muted font-weight-normal' : '' ?>" style="<?= !empty($rental['notes']) ? 'font-weight:400; font-size:11.5px;' : '' ?>">
                                                        <?= !empty($rental['notes']) ? esc($rental['notes']) : '-' ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div><!-- end pills-overview -->

                <!-- View Dokumen Tab -->
                <div class="tab-pane fade" id="pills-dokumen" role="tabpanel">
                    <div class="card-body p-3">
                        <?php
                        $isPribadi = ($rental['jenis_sewa'] ?? 'pribadi') === 'pribadi';
                        $docFiles2 = [
                            'KTP' => ['file' => $rental['file_ktp'] ?? '', 'gdrive' => $rental['gdrive_ktp_id'] ?? '', 'icon' => 'icon-credit-card', 'color' => '#6366f1'],
                        ];

                        if (!$isPribadi) {
                            $docFiles2['NPWP']     = ['file' => $rental['file_npwp'] ?? '', 'gdrive' => $rental['gdrive_npwp_id'] ?? '', 'icon' => 'icon-file-text', 'color' => '#0891b2'];
                            $docFiles2['PO']       = ['file' => $rental['file_po']   ?? '', 'gdrive' => $rental['gdrive_po_id']   ?? '', 'icon' => 'icon-clipboard', 'color' => '#059669'];
                            $docFiles2['Domisili'] = ['file' => $rental['domisili']  ?? '', 'gdrive' => $rental['gdrive_domisili_id'] ?? '', 'icon' => 'icon-map-pin', 'color' => '#d97706'];
                        }

                        $maxJam = $isPribadi ? 4 : 2;
                        foreach ($jaminanNames as $index => $name) {
                            if ($index >= $maxJam) break;
                            if (stripos($name, 'deposit') !== false) {
                                continue;
                            }
                            $jNum = $index + 1;
                            $colLocal  = "foto_jaminan$jNum";
                            $colGdrive = "gdrive_jaminan{$jNum}_id";
                            $docFiles2[$name] = ['file' => $rental[$colLocal] ?? '', 'gdrive' => $rental[$colGdrive] ?? '', 'icon' => 'icon-shield', 'color' => '#7c3aed'];
                        }
                        $baseRentals2 = base_url('uploads/rentals/');
                        $imgExts2 = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                        ?>

                        <!-- Card: Dokumen Identitas & Jaminan -->
                        <div class="edit-section-card">
                            <div class="edit-section-header">
                                <h6 class="edit-section-title">
                                    <i class="feather icon-folder text-primary"></i> Berkas Dokumen
                                </h6>
                                <span class="badge badge-light-primary font-weight-bold" style="font-size: 11px;"><?= count($docFiles2) ?> Dokumen</span>
                            </div>
                            <div class="edit-section-body">
                                <div class="row">
                                    <?php foreach ($docFiles2 as $label => $doc):
                                        $file      = trim($doc['file'] ?? '');
                                        $gdriveId  = trim($doc['gdrive'] ?? '');
                                        $docIcon   = $doc['icon'] ?? 'icon-file';
                                        $docColor  = $doc['color'] ?? '#64748b';
                                        $hasGdrive = !empty($gdriveId);
                                        $hasLocal  = !empty($file);
                                        $ext2      = $hasLocal ? strtolower(pathinfo($file, PATHINFO_EXTENSION)) : '';

                                        $localUrl  = '';
                                        if ($hasLocal) {
                                            if (strpos($file, 'writable/') === 0 || strpos($file, 'uploads/') === 0) {
                                                $localUrl = base_url($file);
                                            } else {
                                                $localUrl = base_url('uploads/rentals/' . $file);
                                            }
                                        }
                                        $gdrivePreview = $hasGdrive ? 'https://drive.google.com/file/d/' . esc($gdriveId, 'attr') . '/preview' : '';
                                        $gdriveView    = $hasGdrive ? 'https://drive.google.com/file/d/' . esc($gdriveId, 'attr') . '/view' : '';

                                        if ($hasLocal) {
                                            $viewUrl = $localUrl;
                                            $isFrame = ($ext2 === 'pdf');
                                            $downloadUrl = $localUrl;
                                        } elseif ($hasGdrive) {
                                            $viewUrl = $gdrivePreview;
                                            $isFrame = true;
                                            $downloadUrl = $gdriveView;
                                        } else {
                                            $viewUrl = '';
                                            $isFrame = false;
                                            $downloadUrl = '';
                                        }
                                        $hasFile = $hasLocal || $hasGdrive;
                                    ?>
                                    <div class="col-md-4 mb-3">
                                        <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                                            <!-- Doc Card Header -->
                                            <div style="background: #f8fafc; padding: 10px 14px; border-bottom: 1px solid #edf2f7; display: flex; align-items: center; justify-content: space-between;">
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <div style="width: 28px; height: 28px; border-radius: 8px; background: <?= $docColor ?>18; display: flex; align-items: center; justify-content: center;">
                                                        <i class="feather <?= $docIcon ?>" style="font-size: 13px; color: <?= $docColor ?>;"></i>
                                                    </div>
                                                    <span style="font-weight: 700; font-size: 12px; color: #334155; text-transform: uppercase; letter-spacing: 0.4px;"><?= esc($label) ?></span>
                                                </div>
                                                <?php if ($hasFile): ?>
                                                    <span class="badge" style="font-size: 10px; background: #dcfce7; color: #15803d; border-radius: 6px; padding: 3px 8px; font-weight: 600;">
                                                        <i class="feather icon-check" style="font-size: 10px;"></i> Ada
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge" style="font-size: 10px; background: #fef9c3; color: #92400e; border-radius: 6px; padding: 3px 8px; font-weight: 600;">
                                                        <i class="feather icon-clock" style="font-size: 10px;"></i> Belum
                                                    </span>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Doc Preview Area -->
                                            <div style="height: 180px; background: #f8fafc; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative;">
                                                <?php if ($hasLocal && in_array($ext2, $imgExts2)): ?>
                                                    <img src="<?= esc($localUrl, 'attr') ?>"
                                                        style="width:100%;height:100%;object-fit:cover;cursor:pointer;"
                                                        onclick="viewDocument('<?= esc($viewUrl, 'js') ?>', '<?= esc($label, 'js') ?>', <?= $isFrame ? 'true' : 'false' ?>)"
                                                        onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                                    <div style="display:none;text-align:center;color:#94a3b8;flex-direction:column;align-items:center;justify-content:center;">
                                                        <i class="feather icon-alert-circle" style="font-size:2rem;color:#e74c3c;"></i>
                                                        <p style="font-size:11px;margin-top:6px;">File tidak ditemukan</p>
                                                    </div>
                                                <?php elseif ($hasLocal && $ext2 === 'pdf'): ?>
                                                    <div style="text-align:center;cursor:pointer;width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;"
                                                        onclick="viewDocument('<?= esc($viewUrl, 'js') ?>', '<?= esc($label, 'js') ?>', true)">
                                                        <div style="width: 56px; height: 56px; border-radius: 12px; background: #fee2e2; display: flex; align-items: center; justify-content: center; margin-bottom: 8px;">
                                                            <i class="feather icon-file-text" style="font-size:1.8rem;color:#ef4444;"></i>
                                                        </div>
                                                        <p style="font-size:11px;color:#64748b;font-weight:600;margin:0;">File PDF — Klik untuk melihat</p>
                                                    </div>
                                                <?php elseif ($hasGdrive): ?>
                                                    <div style="width:100%;height:100%;position:relative;overflow:hidden;cursor:pointer;"
                                                        onclick="viewDocument('<?= esc($viewUrl, 'js') ?>', '<?= esc($label, 'js') ?>', true)">
                                                        <iframe src="<?= $gdrivePreview ?>"
                                                            style="width:100%;height:320px;border:none;margin-top:-60px;pointer-events:none;"
                                                            scrolling="no">
                                                        </iframe>
                                                        <div style="position:absolute;inset:0;z-index:2;background:transparent;"></div>
                                                    </div>
                                                <?php else: ?>
                                                    <div style="text-align:center;color:#94a3b8;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                                                        <div style="width: 52px; height: 52px; border-radius: 12px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; margin-bottom: 8px;">
                                                            <i class="feather icon-upload" style="font-size:1.5rem;color:#94a3b8;"></i>
                                                        </div>
                                                        <p style="font-size:11px;margin:0;color:#94a3b8;">Belum diupload</p>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Doc Action Footer -->
                                            <div style="padding: 8px 12px; border-top: 1px solid #e2e8f0; display: flex; gap: 6px; justify-content: flex-end; background: #fff;">
                                                <?php if ($hasFile): ?>
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-primary"
                                                        style="font-size:11px; border-radius: 6px; padding: 4px 10px;"
                                                        onclick="viewDocument('<?= esc($viewUrl, 'js') ?>', '<?= esc($label, 'js') ?>', <?= $isFrame ? 'true' : 'false' ?>)">
                                                        <i class="feather icon-eye mr-1"></i> Lihat
                                                    </button>
                                                    <a href="<?= esc($downloadUrl, 'attr') ?>"
                                                        target="_blank"
                                                        <?= $hasLocal ? 'download' : '' ?>
                                                        class="btn btn-sm btn-outline-secondary"
                                                        style="font-size:11px; border-radius: 6px; padding: 4px 10px;">
                                                        <i class="feather icon-download mr-1"></i> Download
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted" style="font-size: 11px; padding: 4px 0;">Tidak ada file tersedia</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>

                                    <?php
                                    // ── Foto Pengembalian Client ───────────────────────────
                                    $fotoPengembalian = $rental['foto_pengembalian_client'] ?? '';
                                    $fotoPengembalianGdrive = $rental['gdrive_foto_pengembalian_id'] ?? '';
                                    $hasFotoPengembalian = !empty($fotoPengembalian) || !empty($fotoPengembalianGdrive);
                                    if ($hasFotoPengembalian):
                                        $fpLocalFileExists = false;
                                        if (!empty($fotoPengembalian)) {
                                            if (file_exists(FCPATH . 'uploads/rentals/' . $fotoPengembalian)) {
                                                $fpLocalFileExists = true;
                                            } elseif (file_exists(FCPATH . 'public/uploads/rentals/' . $fotoPengembalian)) {
                                                $fpLocalFileExists = true;
                                            }
                                        }
                                        $fpHasLocal = $fpLocalFileExists;
                                        $fpLocalUrl = $fpHasLocal ? $baseRentals2 . $fotoPengembalian : '';

                                        if ($fpHasLocal) {
                                            $fpPreview = $fpLocalUrl;
                                            $fpView    = $fpLocalUrl;
                                            $fpIsFrame = false;
                                        } else {
                                            $fpPreview = 'https://drive.google.com/file/d/' . esc($fotoPengembalianGdrive, 'attr') . '/preview';
                                            $fpView    = 'https://drive.google.com/file/d/' . esc($fotoPengembalianGdrive, 'attr') . '/view';
                                            $fpIsFrame = true;
                                        }
                                    ?>
                                    <div class="col-md-4 mb-3">
                                        <div style="border: 1px solid #fed7aa; border-radius: 12px; overflow: hidden; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                                            <div style="background: #fff7ed; padding: 10px 14px; border-bottom: 1px solid #fed7aa; display: flex; align-items: center; justify-content: space-between;">
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <div style="width: 28px; height: 28px; border-radius: 8px; background: #fd7e1420; display: flex; align-items: center; justify-content: center;">
                                                        <i class="feather icon-camera" style="font-size: 13px; color: #fd7e14;"></i>
                                                    </div>
                                                    <span style="font-weight: 700; font-size: 12px; color: #92400e; text-transform: uppercase; letter-spacing: 0.4px;">Foto Pengembalian Client</span>
                                                </div>
                                                <span class="badge" style="font-size: 10px; background: #dcfce7; color: #15803d; border-radius: 6px; padding: 3px 8px; font-weight: 600;">
                                                    <i class="feather icon-check" style="font-size: 10px;"></i> Ada
                                                </span>
                                            </div>
                                            <div style="height: 180px; background: #fff7ed; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative;">
                                                <?php if ($fpHasLocal): ?>
                                                    <img src="<?= esc($fpLocalUrl, 'attr') ?>" style="width:100%;height:100%;object-fit:cover;cursor:pointer;"
                                                        onclick="viewDocument('<?= esc($fpLocalUrl,'js') ?>', 'Foto Pengembalian Client', false)"
                                                        onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                                    <div style="display:none;text-align:center;color:#94a3b8;flex-direction:column;align-items:center;justify-content:center;">
                                                        <i class="feather icon-alert-circle" style="font-size:2rem;color:#e74c3c;"></i>
                                                        <p style="font-size:11px;margin-top:6px;">File tidak ditemukan</p>
                                                    </div>
                                                <?php elseif (!empty($fotoPengembalianGdrive)): ?>
                                                    <div style="width:100%;height:100%;position:relative;overflow:hidden;cursor:pointer;"
                                                        onclick="viewDocument('<?= esc($fpPreview,'js') ?>', 'Foto Pengembalian Client', true)">
                                                        <iframe src="<?= $fpPreview ?>" style="width:100%;height:320px;border:none;margin-top:-60px;pointer-events:none;" scrolling="no"></iframe>
                                                        <div style="position:absolute;inset:0;z-index:2;background:transparent;"></div>
                                                    </div>
                                                <?php else: ?>
                                                    <div style="text-align:center;color:#94a3b8;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                                                        <i class="feather icon-alert-circle" style="font-size:2rem;color:#e74c3c;"></i>
                                                        <p style="font-size:11px;margin-top:6px;">File tidak ditemukan</p>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div style="padding: 8px 12px; border-top: 1px solid #fed7aa; display: flex; gap: 6px; justify-content: flex-end; background: #fff;">
                                                <button type="button" class="btn btn-sm btn-outline-warning" style="font-size:11px; border-radius: 6px; padding: 4px 10px;"
                                                    onclick="viewDocument('<?= esc($fpPreview,'js') ?>', 'Foto Pengembalian Client', <?= $fpIsFrame ? 'true' : 'false' ?>)">
                                                    <i class="feather icon-eye mr-1"></i> Lihat
                                                </button>
                                                <a href="<?= esc($fpView,'attr') ?>" target="_blank" <?= $fpHasLocal ? 'download' : '' ?> class="btn btn-sm btn-outline-secondary" style="font-size:11px; border-radius: 6px; padding: 4px 10px;">
                                                    <i class="feather icon-download mr-1"></i> Download
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <?php
                                    // ── Foto Tiba Gudang ───────────────────────────────────
                                    $fotoGudang = $rental['foto_tiba_gudang'] ?? '';
                                    $fotoGudangGdrive = $rental['gdrive_foto_tiba_gudang_id'] ?? '';
                                    $hasFotoGudang = !empty($fotoGudang) || !empty($fotoGudangGdrive);
                                    if ($hasFotoGudang):
                                        $fgLocalFileExists = false;
                                        if (!empty($fotoGudang)) {
                                            if (file_exists(FCPATH . 'uploads/rentals/' . $fotoGudang)) {
                                                $fgLocalFileExists = true;
                                            } elseif (file_exists(FCPATH . 'public/uploads/rentals/' . $fotoGudang)) {
                                                $fgLocalFileExists = true;
                                            }
                                        }
                                        $fgHasLocal = $fgLocalFileExists;
                                        $fgLocalUrl = $fgHasLocal ? $baseRentals2 . $fotoGudang : '';

                                        if ($fgHasLocal) {
                                            $fgPreview = $fgLocalUrl;
                                            $fgView    = $fgLocalUrl;
                                            $fgIsFrame = false;
                                        } else {
                                            $fgPreview = 'https://drive.google.com/file/d/' . esc($fotoGudangGdrive, 'attr') . '/preview';
                                            $fgView    = 'https://drive.google.com/file/d/' . esc($fotoGudangGdrive, 'attr') . '/view';
                                            $fgIsFrame = true;
                                        }
                                    ?>
                                    <div class="col-md-4 mb-3">
                                        <div style="border: 1px solid #a5f3fc; border-radius: 12px; overflow: hidden; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                                            <div style="background: #ecfeff; padding: 10px 14px; border-bottom: 1px solid #a5f3fc; display: flex; align-items: center; justify-content: space-between;">
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <div style="width: 28px; height: 28px; border-radius: 8px; background: #17a2b820; display: flex; align-items: center; justify-content: center;">
                                                        <i class="feather icon-package" style="font-size: 13px; color: #0891b2;"></i>
                                                    </div>
                                                    <span style="font-weight: 700; font-size: 12px; color: #0e7490; text-transform: uppercase; letter-spacing: 0.4px;">Foto Tiba Gudang</span>
                                                </div>
                                                <span class="badge" style="font-size: 10px; background: #dcfce7; color: #15803d; border-radius: 6px; padding: 3px 8px; font-weight: 600;">
                                                    <i class="feather icon-check" style="font-size: 10px;"></i> Ada
                                                </span>
                                            </div>
                                            <div style="height: 180px; background: #f0fdfe; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative;">
                                                <?php if ($fgHasLocal): ?>
                                                    <img src="<?= esc($fgLocalUrl, 'attr') ?>" style="width:100%;height:100%;object-fit:cover;cursor:pointer;"
                                                        onclick="viewDocument('<?= esc($fgLocalUrl,'js') ?>', 'Foto Tiba Gudang', false)"
                                                        onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                                    <div style="display:none;text-align:center;color:#94a3b8;flex-direction:column;align-items:center;justify-content:center;">
                                                        <i class="feather icon-alert-circle" style="font-size:2rem;color:#e74c3c;"></i>
                                                        <p style="font-size:11px;margin-top:6px;">File tidak ditemukan</p>
                                                    </div>
                                                <?php elseif (!empty($fotoGudangGdrive)): ?>
                                                    <div style="width:100%;height:100%;position:relative;overflow:hidden;cursor:pointer;"
                                                        onclick="viewDocument('<?= esc($fgPreview,'js') ?>', 'Foto Tiba Gudang', true)">
                                                        <iframe src="<?= $fgPreview ?>" style="width:100%;height:320px;border:none;margin-top:-60px;pointer-events:none;" scrolling="no"></iframe>
                                                        <div style="position:absolute;inset:0;z-index:2;background:transparent;"></div>
                                                    </div>
                                                <?php else: ?>
                                                    <div style="text-align:center;color:#94a3b8;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                                                        <i class="feather icon-alert-circle" style="font-size:2rem;color:#e74c3c;"></i>
                                                        <p style="font-size:11px;margin-top:6px;">File tidak ditemukan</p>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div style="padding: 8px 12px; border-top: 1px solid #a5f3fc; display: flex; gap: 6px; justify-content: flex-end; background: #fff;">
                                                <button type="button" class="btn btn-sm btn-outline-info" style="font-size:11px; border-radius: 6px; padding: 4px 10px;"
                                                    onclick="viewDocument('<?= esc($fgPreview,'js') ?>', 'Foto Tiba Gudang', <?= $fgIsFrame ? 'true' : 'false' ?>)">
                                                    <i class="feather icon-eye mr-1"></i> Lihat
                                                </button>
                                                <a href="<?= esc($fgView,'attr') ?>" target="_blank" <?= $fgHasLocal ? 'download' : '' ?> class="btn btn-sm btn-outline-secondary" style="font-size:11px; border-radius: 6px; padding: 4px 10px;">
                                                    <i class="feather icon-download mr-1"></i> Download
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div><!-- end pills-dokumen -->

                    <?php if (session('errors')): ?>
                        <div class="alert alert-danger">
                            <?php foreach (session('errors') as $error): ?>
                                <?= $error ?><br>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>

                    <?php if (session('error')): ?>
                        <div class="alert alert-danger">
                            <?= session('error') ?>
                        </div>
                    <?php endif ?>

                    <div class="tab-pane fade" id="pills-edit" role="tabpanel" aria-labelledby="pills-edit-tab">
                        <form action="<?= site_url('erp/rentals/update/' . $rental['rental_id']) ?>" name="update_rental" id="update_rental_form" method="post" autocomplete="off" accept-charset="utf-8">
                            <input type="hidden" name="csrf_token" value="<?= csrf_hash() ?>">
                            <input type="hidden" name="rental_id" value="<?= esc($rental['rental_id']) ?>">

                            <style>
                                .edit-section-card {
                                    background: #ffffff;
                                    border: 1px solid #e2e8f0;
                                    border-radius: 12px;
                                    margin-bottom: 22px;
                                    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
                                    overflow: hidden;
                                }
                                .edit-section-header {
                                    background: #f8fafc;
                                    border-bottom: 1px solid #edf2f7;
                                    padding: 14px 22px;
                                    display: flex;
                                    align-items: center;
                                    justify-content: space-between;
                                }
                                .edit-section-title {
                                    font-size: 13px;
                                    font-weight: 700;
                                    text-transform: uppercase;
                                    letter-spacing: 0.5px;
                                    color: #334155;
                                    margin: 0;
                                    display: flex;
                                    align-items: center;
                                    gap: 8px;
                                }
                                .edit-section-body {
                                    padding: 22px 24px;
                                }
                                .edit-section-body .form-group {
                                    margin-bottom: 18px;
                                }
                                .edit-section-body .form-group label {
                                    font-size: 12px;
                                    font-weight: 600;
                                    color: #334155;
                                    margin-bottom: 6px;
                                    display: block;
                                }
                                .edit-section-body .form-control {
                                    font-size: 13.5px;
                                    border-radius: 8px;
                                    border-color: #cbd5e1;
                                    height: 40px;
                                    padding: 0.45rem 0.85rem;
                                    color: #1e293b;
                                }
                                .edit-section-body .form-control:focus {
                                    border-color: #3b82f6;
                                    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
                                }
                                .edit-section-body textarea.form-control {
                                    height: auto !important;
                                }
                                .edit-section-body .input-group-text {
                                    font-size: 13px;
                                    padding: 0.45rem 0.85rem;
                                    border-radius: 0 8px 8px 0;
                                    background-color: #f8fafc;
                                    border-color: #cbd5e1;
                                }
                                /* Select Form Control Arrow & Spacing (no collision with text) */
                                #pills-edit select.form-control,
                                #pills-extend select.form-control {
                                    -webkit-appearance: none !important;
                                    -moz-appearance: none !important;
                                    appearance: none !important;
                                    background-color: #ffffff !important;
                                    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
                                    background-repeat: no-repeat !important;
                                    background-position: right 14px center !important;
                                    background-size: 13px 13px !important;
                                    padding-right: 42px !important;
                                    cursor: pointer;
                                    text-overflow: ellipsis;
                                    white-space: nowrap;
                                    overflow: hidden;
                                }
                                #pills-edit select.form-control:focus,
                                #pills-extend select.form-control:focus {
                                    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%233b82f6' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
                                }
                                /* Select2 styling for clean, spacious look */
                                #pills-edit .select2-container .select2-selection--single,
                                #pills-extend .select2-container .select2-selection--single {
                                    height: 40px !important;
                                    border: 1px solid #cbd5e1 !important;
                                    border-radius: 8px !important;
                                    padding: 5px 8px !important;
                                }
                                #pills-edit .select2-container--default .select2-selection--single .select2-selection__rendered,
                                #pills-extend .select2-container--default .select2-selection--single .select2-selection__rendered {
                                    line-height: 28px !important;
                                    font-size: 13px !important;
                                    color: #1e293b !important;
                                    padding-right: 36px !important;
                                    padding-left: 4px !important;
                                }
                                #pills-edit .select2-container--default .select2-selection--single .select2-selection__arrow,
                                #pills-extend .select2-container--default .select2-selection--single .select2-selection__arrow {
                                    height: 38px !important;
                                    right: 12px !important;
                                    width: 16px !important;
                                }
                                #pills-edit .select2-container .select2-selection--multiple,
                                #pills-extend .select2-container .select2-selection--multiple {
                                    min-height: 40px !important;
                                    border: 1px solid #cbd5e1 !important;
                                    border-radius: 8px !important;
                                    padding: 3px 6px !important;
                                }
                                #pills-edit .select2-container--default .select2-selection--multiple .select2-selection__choice,
                                #pills-extend .select2-container--default .select2-selection--multiple .select2-selection__choice {
                                    border-radius: 6px !important;
                                    font-size: 12px !important;
                                    padding: 3px 9px !important;
                                    margin-top: 4px !important;
                                    background-color: #ede9fe !important;
                                    border: 1px solid #ddd6fe !important;
                                    color: #5b21b6 !important;
                                }
                                #pills-edit .select2-container--default .select2-selection--multiple .select2-selection__choice__remove,
                                #pills-extend .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
                                    color: #7c3aed !important;
                                    margin-right: 5px !important;
                                }
                                @media (min-width: 992px) {
                                    .border-right-divider {
                                        border-right: 1px solid #e2e8f0;
                                    }
                                }
                            </style>

                            <input type="hidden" name="extend_days" id="edit_extend_days" value="0">

                            <div class="card-body p-3">
                                <!-- Card 1: Informasi Penyewa & Status Penugasan -->
                                <div class="edit-section-card">
                                    <div class="edit-section-header">
                                        <h6 class="edit-section-title">
                                            <i class="fas fa-user-check text-success"></i> Informasi Penyewa & Status Penugasan
                                        </h6>
                                        <span class="badge badge-light-success font-weight-bold" style="font-size: 11px;">Pelanggan & PIC</span>
                                    </div>
                                    <div class="edit-section-body">
                                        <!-- Baris 1: Invoice, Tipe Penyewa, Status, Kurir -->
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>Invoice Number</label>
                                                    <input class="form-control bg-light font-weight-bold" placeholder="Order Number" name="order_number" type="text" readonly value="<?= esc($rental['invoice_number']) ?>" style="font-family: monospace; letter-spacing: 0.5px;">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>Tipe Penyewa <span class="text-danger">*</span></label>
                                                    <select id="tipe_penyewa_edit" name="jenis_sewa" class="form-control tipe_penyewa_select" required>
                                                        <option value="pribadi" <?= ($rental['jenis_sewa'] == 'pribadi') ? 'selected' : '' ?>>Pribadi</option>
                                                        <option value="perusahaan" <?= ($rental['jenis_sewa'] == 'perusahaan') ? 'selected' : '' ?>>Perusahaan</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>Status <span class="text-danger">*</span></label>
                                                    <select class="form-control" name="status">
                                                        <option value="new" <?= $rental['status'] == 'new' ? 'selected' : '' ?>>New</option>
                                                        <option value="pending" <?= $rental['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                                        <option value="active" <?= $rental['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                                        <option value="completed" <?= $rental['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                                                        <option value="cancelled" <?= $rental['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>Kurir Bertugas</label>
                                                    <select class="form-control" name="kurir_id" id="edit_kurir_id">
                                                        <?php 
                                                        // Kurir TIDAK boleh terpilih otomatis: bila belum ada kurir atau penyewa ambil sendiri di toko / datang, biarkan kosong
                                                        $tipe_kirim_str = (string)($rental['tipe_pengiriman'] ?? '');
                                                        $is_pickup_kurir = (stripos($tipe_kirim_str, 'ambil') !== false || stripos($tipe_kirim_str, 'toko') !== false || stripos($tipe_kirim_str, 'datang') !== false);
                                                        $selected_kurir = (!$is_pickup_kurir && !empty($rental['kurir_id'])) ? (string)$rental['kurir_id'] : '';
                                                        ?>
                                                        <option value="" <?= $selected_kurir === '' ? 'selected' : '' ?>>-- Pilih Kurir --</option>
                                                        <?php foreach ($couriers_list ?? [] as $kurir): ?>
                                                            <option value="<?= $kurir['user_id'] ?>" <?= ($selected_kurir !== '' && $selected_kurir === (string)$kurir['user_id']) ? 'selected' : '' ?>><?= esc($kurir['name']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Baris 2: Nama, NIK/NPWP, Rak Dokumen -->
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label id="lbl_edit_nama">
                                                        <?= $rental['jenis_sewa'] === 'pribadi' ? 'Nama Pelanggan' : 'Nama Perusahaan' ?> <span class="text-danger">*</span>
                                                    </label>
                                                    <input
                                                        class="form-control"
                                                        name="<?= $rental['jenis_sewa'] === 'pribadi' ? 'nama_pribadi' : 'nama_perusahaan' ?>"
                                                        id="edit_nama_input"
                                                        type="text"
                                                        style="text-transform: uppercase;"
                                                        value="<?= esc($rental['jenis_sewa'] === 'pribadi' ? $rental['nama_pribadi'] : $rental['nama_perusahaan']) ?>"
                                                        required>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label id="lbl_edit_identitas">
                                                        <?= $rental['jenis_sewa'] === 'pribadi' ? 'NIK Pelanggan' : 'NPWP Perusahaan' ?> <span class="text-danger">*</span>
                                                    </label>
                                                    <input
                                                        class="form-control"
                                                        name="<?= $rental['jenis_sewa'] === 'pribadi' ? 'nik_pribadi' : 'npwp' ?>"
                                                        id="edit_identitas_input"
                                                        type="text"
                                                        value="<?= esc($rental['jenis_sewa'] === 'pribadi' ? $rental['nik_pribadi'] : $rental['npwp']) ?>"
                                                        <?= $rental['jenis_sewa'] === 'pribadi'
                                                            ? 'maxlength="16" inputmode="numeric" pattern="\\d*" oninput="this.value = this.value.replace(/\\D/g, \'\').slice(0, 16);" placeholder="Masukkan 16 digit NIK"'
                                                            : 'placeholder="Masukkan NPWP perusahaan"' ?>
                                                        required>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>Rak Dokumen</label>
                                                    <select class="form-control" name="rak">
                                                        <option value="0">-- Pilih Rak --</option>
                                                        <?php foreach ($all_raks as $rk): ?>
                                                            <option value="<?= $rk['rak_id'] ?>" <?= ((int)($rental['rak'] ?? 0) === (int)$rk['rak_id']) ? 'selected' : '' ?>>
                                                                <?= esc($rk['nama_rak']) ?> (<?= esc(ucfirst($rk['warna'])) ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Baris 3: WhatsApp, Kontak Darurat, Jaminan, Deposit -->
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="form-group mb-0">
                                                    <label>WhatsApp Number <span class="text-danger">*</span></label>
                                                    <input class="form-control" placeholder="08xxxxxxxxxx" name="whatsapp" id="edit_whatsapp" type="text" value="<?= esc($rental['whatsapp']) ?>" required>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group mb-0">
                                                    <label>Nomor Darurat (Keluarga) <span class="text-danger">*</span></label>
                                                    <input class="form-control" placeholder="08xxxxxxxxxx" name="emergency_contact_number" id="edit_emergency_contact_number" type="text" value="<?= esc($rental['emergency_contact_number'] ?? '') ?>" required>
                                                </div>
                                            </div>
                                            <?php
                                                $_depStandarVal = function_exists('get_rental_deposit_standar') ? (int)get_rental_deposit_standar(2) : 700000;
                                                $_depKtpVal     = function_exists('get_rental_deposit_ktp') ? (int)get_rental_deposit_ktp(2) : 2500000;
                                                $_curEditDep    = (int)($rental['jumlah_deposit'] ?? 0);
                                                $_editSkemaInit = 'custom';
                                                if ($_curEditDep === 0) {
                                                    $_editSkemaInit = 'tanpa_deposit4';
                                                } elseif ($_curEditDep === $_depStandarVal) {
                                                    $_editSkemaInit = 'deposit_2dok';
                                                } elseif ($_curEditDep === $_depKtpVal) {
                                                    $_editSkemaInit = 'ktp_deposit25';
                                                }
                                            ?>
                                            <div class="col-md-3">
                                                <div class="form-group mb-0">
                                                    <label>Jaminan Diserahkan</label>
                                                    <select id="jaminan_edit_select" name="jaminan_pribadi[]" class="form-control select2 jaminan-select" multiple>
                                                    </select>
                                                    <small id="edit_jaminan_hint" class="text-muted" style="font-size: 10.5px;"></small>
                                                </div>
                                            </div>
                                            <div class="col-md-3" id="edit_deposit_col" style="<?= ($rental['jenis_sewa'] ?? '') === 'perusahaan' ? 'display:none;' : '' ?>">
                                                <div class="form-group mb-2">
                                                    <label for="edit_skema_deposit">Opsi Skema Deposit</label>
                                                    <select id="edit_skema_deposit" class="form-control form-control-sm">
                                                        <option value="deposit_2dok" <?= $_editSkemaInit === 'deposit_2dok' ? 'selected' : '' ?>>Deposit Rp <?= number_format($_depStandarVal, 0, ',', '.') ?> + 2 Dokumen</option>
                                                        <option value="tanpa_deposit4" <?= $_editSkemaInit === 'tanpa_deposit4' ? 'selected' : '' ?>>Tanpa Deposit (Rp 0) + 4 Dokumen</option>
                                                        <option value="ktp_deposit25" <?= $_editSkemaInit === 'ktp_deposit25' ? 'selected' : '' ?>>KTP + Deposit Rp <?= number_format($_depKtpVal, 0, ',', '.') ?></option>
                                                        <option value="custom" <?= $_editSkemaInit === 'custom' ? 'selected' : '' ?>>Nominal Custom</option>
                                                    </select>
                                                </div>
                                                <div class="form-group mb-0">
                                                    <label for="edit_jumlah_deposit">Jumlah Deposit (Rp)</label>
                                                    <input class="form-control font-weight-bold" name="jumlah_deposit" id="edit_jumlah_deposit" type="number" min="0" step="50000" value="<?= $_curEditDep ?>" placeholder="0">
                                                    <small id="edit_deposit_hint" class="text-muted" style="font-size: 11px;">Sesuai skema jaminan yang dipilih.</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Card 2: Detail Unit Laptop & Paket Sewa -->
                                <div class="edit-section-card">
                                    <div class="edit-section-header">
                                        <h6 class="edit-section-title">
                                            <i class="fas fa-laptop text-primary"></i> Detail Unit Laptop & Paket Sewa
                                        </h6>
                                        <span class="badge badge-light-primary font-weight-bold" style="font-size: 11px;">Spesifikasi & Durasi</span>
                                    </div>
                                    <div class="edit-section-body">
                                        <!-- Baris 1: Barcode Unit & Pilih Model Laptop -->
                                        <div class="row">
                                            <div class="col-md-5">
                                                <div class="form-group">
                                                    <label>Barcode Laptop <small class="text-muted">(Scan/Pilih Barcode Unit)</small></label>
                                                    <select name="barcode" id="edit_barcode_select" class="form-control select2">
                                                        <option value="">-- Tanpa Barcode --</option>
                                                        <?php
                                                        $db = \Config\Database::connect();
                                                        $units = $db->table('ci_laptop_units u')
                                                            ->select('u.barcode, u.serial_number, p.nama_laptop, p.kode_laptop')
                                                            ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                                                            ->orderBy('u.barcode', 'ASC')
                                                            ->get()->getResultArray();
                                                        foreach ($units as $unit):
                                                            $displayText = $unit['barcode'] . ' - ' . $unit['nama_laptop'] . ' (' . ($unit['serial_number'] ?? '-') . ')';
                                                        ?>
                                                            <option value="<?= esc($unit['barcode']) ?>" 
                                                                    data-laptop-code="<?= esc($unit['kode_laptop']) ?>"
                                                                    <?= ($rental['barcode'] ?? '') === $unit['barcode'] ? 'selected' : '' ?>>
                                                                <?= esc($displayText) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-7">
                                                <div class="form-group">
                                                    <label>Pilih Model Laptop <span class="text-danger">*</span></label>
                                                    <select name="kode_laptop" class="form-control item-select" required>
                                                        <?php
                                                        $edit_laptops = $db->table('mas_laptop')->orderBy('id', 'ASC')->get()->getResultArray();
                                                        foreach ($edit_laptops as $laptop):
                                                        ?>
                                                            <option
                                                                value="<?= esc($laptop['kode_laptop']) ?>"
                                                                data-product-id="<?= esc($laptop['id']) ?>"
                                                                <?= ($rental['laptop_id'] == $laptop['kode_laptop']) ? 'selected' : '' ?>>
                                                                <?= esc($laptop['nama_laptop']) ?>
                                                                (Proc: <?= esc($laptop['procesor'] ?? '-') ?> | RAM: <?= esc($laptop['ram'] ?? '-') ?> | Storage: <?= esc($laptop['hardisk'] ?? '-') ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Baris 2: Qty, Lama Sewa, Mulai Sewa, Selesai Sewa -->
                                        <div class="row">
                                            <div class="col-4 col-md-2">
                                                <div class="form-group">
                                                    <label>Quantity <span class="text-danger">*</span></label>
                                                    <input type="number" name="total_laptop" class="form-control" value="<?= esc($rental['total_laptop']) ?>" min="1" required oninput="calcEditTotal()">
                                                </div>
                                            </div>
                                            <div class="col-8 col-md-4">
                                                <div class="form-group">
                                                    <label>Lama Sewa <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <select id="edit_satuan-sewa" class="form-control" style="flex:0 0 78px;width:78px;max-width:none;padding-left:6px;padding-right:2px;">
                                                                <option value="hari" selected>Hari</option>
                                                                <option value="bulan">Bulan</option>
                                                            </select>
                                                        </div>
                                                        <input type="number" name="lama_sewa_edit" id="lama_sewa_edit" class="form-control font-weight-bold" value="<?= esc($totalHari ?? $rental['lama_sewa'] ?? '') ?>" min="1" required oninput="syncDueDateFromLama()" style="min-width:56px;padding-left:8px;padding-right:2px;text-align:center;">
                                                        <select id="edit_lama-bulan" name="lama_bulan" class="form-control" style="display:none;" disabled>
                                                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                                                <option value="<?= $m ?>"><?= $m ?> bulan</option>
                                                            <?php endfor; ?>
                                                        </select>
                                                    </div>
                                                    <small class="text-muted d-block mt-1" id="edit-lama-sewa-hint"></small>
                                                </div>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <div class="form-group">
                                                    <label>Mulai Sewa <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <input class="form-control date" placeholder="Mulai Sewa" name="invoice_date" type="text" id="edit_invoice_date" value="<?= esc($rental['invoice_date']) ?>" data-dtp="dtp_invoice_date" data-nowbutton="1" data-nowtext="Hari ini" oninput="syncDueDateFromLama()">
                                                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-light-primary mt-1" onclick="pakaiTanggalHariIni('edit_invoice_date')"><i class="feather icon-calendar mr-1"></i>Hari ini</button>
                                                </div>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <div class="form-group">
                                                    <label>Tanggal Selesai <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <input class="form-control date" placeholder="Tanggal Selesai" name="invoice_due_date" type="text" value="<?= esc($rental['invoice_due_date']) ?>" data-dtp="dtp_due_date">
                                                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Baris 3: Harga Per Hari, Biaya Ongkir, Aksesoris Tambahan -->
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label id="edit_harga_label">Harga Sewa / Hari (Rp) <span class="text-danger">*</span></label>
                                                    <input type="text" name="harga_per_hari" id="edit_harga_per_hari" class="form-control" value="<?= number_format((float)($unitPrice ?? 0), 0, ',', '.') ?>" required>
                                                    <small class="text-muted d-block mt-1" id="edit_harga_hint"></small>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>Biaya Ongkir (Rp)</label>
                                                    <?php
                                                    // Ambil seluruh master ongkir biaya_kirim (pribadi, perusahaan, semua)
                                                    $db_ongkir_bld = $db->table('ci_erp_constants')->where('type', 'biaya_kirim');
                                                    if ($db->fieldExists('min_km', 'ci_erp_constants')) {
                                                        $db_ongkir_bld->orderBy('min_km', 'ASC');
                                                    } else {
                                                        $db_ongkir_bld->orderBy('category_name', 'ASC');
                                                    }
                                                    $ongkirListRaw = $db_ongkir_bld->get()->getResultArray();

                                                    $curOngkir     = (int)($rental['biaya_kirim'] ?? 0);
                                                    $curLoc        = trim((string)($rental['tipe_pengiriman'] ?? ''));
                                                    $curJenisSewa  = ($rental['jenis_sewa'] ?? '') === 'perusahaan' ? 'perusahaan' : 'pribadi';
                                                    $isJemputCur   = (stripos($curLoc, 'jemput') !== false);
                                                    $isAntarCur    = (stripos($curLoc, 'antar') !== false || stripos($curLoc, 'kirim') !== false) && !$isJemputCur;

                                                    // Deteksi kecocokan awal
                                                    $selectedMatchedKey = null;

                                                    // Tahap 1: Exact match dengan nama label / data-loc pada jenis sewa yang sesuai
                                                    foreach ($ongkirListRaw as $idx => $ok) {
                                                        $j = \App\Libraries\ShippingTiers::normalize($ok['jenis_penyewa'] ?? 'semua');
                                                        if ($j !== 'semua' && $j !== $curJenisSewa) continue;
                                                        $label = esc($ok['category_name']);
                                                        $loc1  = $label . ' (Antar Saja)';
                                                        $loc2  = $label . ' (Antar & Jemput)';
                                                        if ($curLoc !== '' && $curLoc === $loc2) { $selectedMatchedKey = "opt_{$idx}_jemput"; break; }
                                                        if ($curLoc !== '' && $curLoc === $loc1) { $selectedMatchedKey = "opt_{$idx}_antar"; break; }
                                                    }

                                                    // Tahap 2: Jika belum ketemu exact, cocokkan mode (jemput vs antar) & nominal / label tier
                                                    if ($selectedMatchedKey === null && ($curLoc !== '' || $curOngkir > 0)) {
                                                        foreach ($ongkirListRaw as $idx => $ok) {
                                                            $j = \App\Libraries\ShippingTiers::normalize($ok['jenis_penyewa'] ?? 'semua');
                                                            if ($j !== 'semua' && $j !== $curJenisSewa) continue;
                                                            $label = esc($ok['category_name']);
                                                            $c1    = (int)($ok['field_one'] ?? 0);
                                                            $c2    = (int)($ok['field_two'] ?? 0);

                                                            if ($isJemputCur) {
                                                                if ($curOngkir === $c2 || stripos($curLoc, $label) !== false) {
                                                                    $selectedMatchedKey = "opt_{$idx}_jemput";
                                                                    break;
                                                                }
                                                            } elseif ($isAntarCur) {
                                                                if ($curOngkir === $c1 || stripos($curLoc, $label) !== false) {
                                                                    $selectedMatchedKey = "opt_{$idx}_antar";
                                                                    break;
                                                                }
                                                            } else {
                                                                if ($curOngkir > 0 && $curOngkir === $c2) {
                                                                    $selectedMatchedKey = "opt_{$idx}_jemput";
                                                                    break;
                                                                } elseif ($curOngkir > 0 && $curOngkir === $c1) {
                                                                    $selectedMatchedKey = "opt_{$idx}_antar";
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                    }

                                                    $isTanpaOngkir = ($selectedMatchedKey === null && $curOngkir === 0 && !$isJemputCur && !$isAntarCur);
                                                    ?>
                                                    <select name="biaya_kirim" id="edit_biaya_kirim" class="form-control">
                                                        <option value="0" data-loc="" data-location="" data-jenis="semua" data-mode="" <?= $isTanpaOngkir ? 'selected' : '' ?>>-- Tanpa Ongkir --</option>
                                                        <?php foreach ($ongkirListRaw as $idx => $ok):
                                                            $label = esc($ok['category_name']);
                                                            $c1    = (int)($ok['field_one'] ?? 0);
                                                            $c2    = (int)($ok['field_two'] ?? 0);
                                                            $has1  = isset($ok['field_one']) && trim((string)$ok['field_one']) !== '' && is_numeric($ok['field_one']);
                                                            $has2  = isset($ok['field_two']) && trim((string)$ok['field_two']) !== '' && is_numeric($ok['field_two']);
                                                            $loc1  = $label . ' (Antar Saja)';
                                                            $loc2  = $label . ' (Antar & Jemput)';
                                                            $j     = \App\Libraries\ShippingTiers::normalize($ok['jenis_penyewa'] ?? 'semua');
                                                            $minKm = (float)($ok['min_km'] ?? 0);
                                                            $maxKm = (float)($ok['max_km'] ?? 0);
                                                            $range = "{$minKm}-{$maxKm}";
                                                        ?>
                                                            <?php if ($has1): ?>
                                                            <option value="<?= $c1 ?>" data-loc="<?= esc($loc1) ?>" data-location="<?= esc($loc1) ?>" data-jenis="<?= esc($j) ?>" data-mode="antar" data-range="<?= esc($range) ?>"
                                                                <?= ($selectedMatchedKey === "opt_{$idx}_antar") ? 'selected' : '' ?>>
                                                                <?= $label ?> — Antar Saja: <?= $c1 > 0 ? 'Rp ' . number_format($c1, 0, ',', '.') : 'GRATIS' ?><?= ($j !== 'semua') ? ' (' . ucfirst($j) . ')' : '' ?>
                                                            </option>
                                                            <?php endif; ?>
                                                            <?php if ($has2): ?>
                                                            <option value="<?= $c2 ?>" data-loc="<?= esc($loc2) ?>" data-location="<?= esc($loc2) ?>" data-jenis="<?= esc($j) ?>" data-mode="jemput" data-range="<?= esc($range) ?>"
                                                                <?= ($selectedMatchedKey === "opt_{$idx}_jemput") ? 'selected' : '' ?>>
                                                                <?= $label ?> — Antar & Jemput: <?= $c2 > 0 ? 'Rp ' . number_format($c2, 0, ',', '.') : 'GRATIS' ?><?= ($j !== 'semua') ? ' (' . ucfirst($j) . ')' : '' ?>
                                                            </option>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                        <?php if (!$isTanpaOngkir && $selectedMatchedKey === null && ($curOngkir > 0 || $curLoc !== '')): ?>
                                                            <option value="<?= $curOngkir ?>" data-loc="<?= esc($curLoc ?: ($isJemputCur ? 'Antar dan Jemput' : 'Antar Saja')) ?>" data-location="<?= esc($curLoc ?: ($isJemputCur ? 'Antar dan Jemput' : 'Antar Saja')) ?>" data-jenis="semua" data-mode="<?= $isJemputCur ? 'jemput' : 'antar' ?>" data-fallback="1" selected>
                                                                Tarif Tersimpan (<?= esc($curLoc ?: ($isJemputCur ? 'Antar & Jemput' : 'Antar Saja')) ?>) — <?= $curOngkir > 0 ? 'Rp ' . number_format($curOngkir, 0, ',', '.') : 'GRATIS' ?>
                                                            </option>
                                                        <?php endif; ?>
                                                    </select>
                                                    <input type="hidden" name="tipe_pengiriman" id="edit_tipe_pengiriman" value="<?= esc($curLoc) ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <?php
                                                $accessories_list = [];
                                                try {
                                                    if ($db->tableExists('ci_rental_accessories')) {
                                                        $accessories_list = $db->table('ci_rental_accessories')
                                                            ->where('is_published', 1)
                                                            ->orderBy('nama', 'ASC')
                                                            ->get()->getResultArray();
                                                    }
                                                } catch (\Throwable $e) {}

                                                $selectedAccIds = [];
                                                if (!empty($rental['accessories'])) {
                                                    $selectedAccArr = json_decode($rental['accessories'], true);
                                                    if (is_array($selectedAccArr)) {
                                                        foreach ($selectedAccArr as $accItem) {
                                                            if (is_array($accItem) && isset($accItem['id'])) {
                                                                $selectedAccIds[] = (string)$accItem['id'];
                                                            } elseif (is_scalar($accItem)) {
                                                                $selectedAccIds[] = (string)$accItem;
                                                            }
                                                        }
                                                    }
                                                }
                                                ?>
                                                <div class="form-group">
                                                    <label>Aksesoris Tambahan <small class="text-muted">(Opsional)</small></label>
                                                    <select name="accessories_select[]" id="edit_accessories_select" class="form-control select2" multiple>
                                                        <?php foreach ($accessories_list as $acc): ?>
                                                            <option value="<?= esc($acc['id']) ?>" 
                                                                    data-nama="<?= esc($acc['nama']) ?>" 
                                                                    data-harga="<?= (int)$acc['harga_sewa'] ?>"
                                                                    <?= in_array((string)$acc['id'], $selectedAccIds) ? 'selected' : '' ?>>
                                                                <?= esc($acc['nama']) ?> — <?= ((int)$acc['harga_sewa'] > 0) ? ('Rp ' . number_format((int)$acc['harga_sewa'], 0, ',', '.') . ' /hari') : 'Gratis' ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <input type="hidden" name="accessories_json" id="edit_accessories_json" value="<?= esc($rental['accessories'] ?? '[]') ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Laptop Cadangan (opsional, TIDAK dikenakan biaya) -->
                                        <div class="row mt-2">
                                            <div class="col-12">
                                                <label class="mb-1"><i class="fas fa-laptop-medical mr-1 text-secondary"></i> Laptop Cadangan <small class="text-muted font-weight-normal">(Opsional, tanpa biaya)</small></label>
                                                <div class="table-responsive">
                                                    <table class="table table-bordered table-sm mb-2" id="edit_cadangan_table" style="display:none;">
                                                        <thead>
                                                            <tr><th width="60%">Produk</th><th width="25%">Qty</th><th width="15%">Aksi</th></tr>
                                                        </thead>
                                                        <tbody id="edit_cadangan_table_body"></tbody>
                                                    </table>
                                                </div>
                                                <button type="button" id="edit_add_cadangan" class="btn btn-outline-secondary btn-sm">
                                                    <i class="fa fa-plus"></i> Tambah Laptop Cadangan
                                                </button>
                                                <input type="hidden" name="laptop_cadangan_json" id="edit_laptop_cadangan_json" value="<?= esc($rental['laptop_cadangan'] ?? '[]') ?>">
                                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle"></i> Jumlah diisi manual, tidak memengaruhi harga sewa. Tampil sebagai catatan di Surat Perjanjian &amp; Invoice.</small>
                                            </div>
                                        </div>

                                        <script>
                                        (function () {
                                            const laptopOptionsHtml = document.querySelector('#pills-edit .item-select').innerHTML;
                                            const cTable = document.getElementById('edit_cadangan_table');
                                            const cBody  = document.getElementById('edit_cadangan_table_body');
                                            const cJson  = document.getElementById('edit_laptop_cadangan_json');

                                            function cadanganRow(kode, nama, qty) {
                                                const tr = document.createElement('tr');
                                                tr.innerHTML = `
                                                    <td><select class="form-control form-control-sm cadangan-select">${laptopOptionsHtml}</select></td>
                                                    <td><input type="number" class="form-control form-control-sm cadangan-qty" min="1" value="${qty || 1}"></td>
                                                    <td><button type="button" class="btn btn-secondary btn-sm cadangan-remove"><i class="fa fa-times"></i></button></td>`;
                                                if (kode) { tr.querySelector('.cadangan-select').value = kode; }
                                                return tr;
                                            }

                                            function updateCadanganJson() {
                                                const rows = [];
                                                cBody.querySelectorAll('tr').forEach(function (tr) {
                                                    const sel = tr.querySelector('.cadangan-select');
                                                    const qty = parseInt(tr.querySelector('.cadangan-qty').value) || 0;
                                                    if (sel.value && qty > 0) {
                                                        rows.push({ kode_laptop: sel.value, nama_laptop: sel.selectedOptions[0].textContent.trim(), qty: qty });
                                                    }
                                                });
                                                cJson.value = JSON.stringify(rows);
                                                cTable.style.display = cBody.children.length ? '' : 'none';
                                            }

                                            // Pra-isi dari data yang sudah tersimpan (kalau ada)
                                            try {
                                                const existing = JSON.parse(cJson.value || '[]');
                                                existing.forEach(function (it) {
                                                    cBody.appendChild(cadanganRow(it.kode_laptop, it.nama_laptop, it.qty));
                                                });
                                                cTable.style.display = cBody.children.length ? '' : 'none';
                                            } catch (e) {}

                                            document.getElementById('edit_add_cadangan').addEventListener('click', function () {
                                                cBody.appendChild(cadanganRow());
                                                cTable.style.display = '';
                                                updateCadanganJson();
                                            });
                                            cBody.addEventListener('change', updateCadanganJson);
                                            cBody.addEventListener('input', updateCadanganJson);
                                            cBody.addEventListener('click', function (e) {
                                                const btn = e.target.closest('.cadangan-remove');
                                                if (!btn) return;
                                                btn.closest('tr').remove();
                                                updateCadanganJson();
                                            });
                                        })();
                                        </script>

                                        <!-- Preview Total Box -->
                                        <div id="edit_total_preview" class="p-3 rounded mt-2" style="background:#f0fdf4; border:1px solid #86efac; display:none;">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span style="font-size:13px; color:#15803d; font-weight:600;"><i class="fas fa-coins mr-1"></i> Estimasi Total Pembayaran:</span>
                                                <strong id="edit_total_text" style="color:#16a34a; font-size:18px;"></strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Card 3: Alamat Wilayah & Catatan Sewa -->
                                <div class="edit-section-card">
                                    <div class="edit-section-header">
                                        <h6 class="edit-section-title">
                                            <i class="fas fa-map-marker-alt text-danger"></i> Alamat Wilayah & Catatan Sewa
                                        </h6>
                                        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-3" style="font-size: 11.5px; border-radius: 6px;" onclick="copyKtpToCurrent()" title="Salin wilayah dari KTP ke Domisili">
                                            <i class="fas fa-copy mr-1 text-primary"></i> Samakan Domisili dengan KTP
                                        </button>
                                    </div>
                                    <div class="edit-section-body">
                                        <div class="row">
                                            <!-- Sub-kolom 1: Alamat KTP -->
                                            <div class="col-lg-4 pr-lg-3 border-right-divider">
                                                <div class="d-flex align-items-center mb-3 pb-2 border-bottom" style="min-height: 32px;">
                                                    <span class="badge badge-light-primary mr-2" style="font-size: 10px; font-weight: 700;">KTP</span>
                                                    <span class="font-weight-bold text-nowrap" style="font-size: 13px; color: #1e293b;">Wilayah KTP</span>
                                                </div>
                                                <div class="form-group">
                                                    <label>Provinsi</label>
                                                    <select name="province_ktp_id" id="province_ktp" class="form-control">
                                                        <option value="">Pilih Provinsi</option>
                                                    </select>
                                                    <input type="hidden" name="province_ktp_name" id="province_ktp_name" value="<?= esc($rental['provinsi_ktp'] ?? '') ?>">
                                                </div>
                                                <div class="form-group">
                                                    <label>Kabupaten / Kota</label>
                                                    <select name="regency_ktp_id" id="regency_ktp" class="form-control">
                                                        <option value="">Pilih Kabupaten</option>
                                                    </select>
                                                    <input type="hidden" name="regency_ktp_name" id="regency_ktp_name" value="<?= esc($rental['kabupaten_ktp'] ?? '') ?>">
                                                </div>
                                                <div class="form-group">
                                                    <label>Kecamatan</label>
                                                    <select name="district_ktp_id" id="district_ktp" class="form-control">
                                                        <option value="">Pilih Kecamatan</option>
                                                    </select>
                                                    <input type="hidden" name="district_ktp_name" id="district_ktp_name" value="<?= esc($rental['kecamatan_ktp'] ?? '') ?>">
                                                </div>
                                                <div class="form-group mb-0">
                                                    <label>Desa / Kelurahan</label>
                                                    <select name="village_ktp_id" id="village_ktp" class="form-control">
                                                        <option value="">Pilih Desa</option>
                                                    </select>
                                                    <input type="hidden" name="village_ktp_name" id="village_ktp_name" value="<?= esc($rental['desa_ktp'] ?? '') ?>">
                                                </div>
                                            </div>

                                            <!-- Sub-kolom 2: Alamat Domisili -->
                                            <div class="col-lg-4 px-lg-3 border-right-divider">
                                                <div class="d-flex align-items-center mb-3 pb-2 border-bottom" style="min-height: 32px;">
                                                    <span class="badge badge-light-info mr-2" style="font-size: 10px; font-weight: 700;">DOMISILI</span>
                                                    <span class="font-weight-bold text-nowrap" style="font-size: 13px; color: #1e293b;">Wilayah Domisili</span>
                                                </div>
                                                <div class="form-group">
                                                    <label>Provinsi</label>
                                                    <select name="province_current_id" id="province_current" class="form-control">
                                                        <option value="">Pilih Provinsi</option>
                                                    </select>
                                                    <input type="hidden" name="province_current_name" id="province_current_name" value="<?= esc($rental['provinsi_current'] ?? '') ?>">
                                                </div>
                                                <div class="form-group">
                                                    <label>Kabupaten / Kota</label>
                                                    <select name="regency_current_id" id="regency_current" class="form-control">
                                                        <option value="">Pilih Kabupaten</option>
                                                    </select>
                                                    <input type="hidden" name="regency_current_name" id="regency_current_name" value="<?= esc($rental['kabupaten_current'] ?? '') ?>">
                                                </div>
                                                <div class="form-group">
                                                    <label>Kecamatan</label>
                                                    <select name="district_current_id" id="district_current" class="form-control">
                                                        <option value="">Pilih Kecamatan</option>
                                                    </select>
                                                    <input type="hidden" name="district_current_name" id="district_current_name" value="<?= esc($rental['kecamatan_current'] ?? '') ?>">
                                                </div>
                                                <div class="form-group mb-0">
                                                    <label>Desa / Kelurahan</label>
                                                    <select name="village_current_id" id="village_current" class="form-control">
                                                        <option value="">Pilih Desa</option>
                                                    </select>
                                                    <input type="hidden" name="village_current_name" id="village_current_name" value="<?= esc($rental['desa_current'] ?? '') ?>">
                                                </div>
                                            </div>

                                            <!-- Sub-kolom 3: Catatan Sewa -->
                                            <div class="col-lg-4 pl-lg-3">
                                                <div class="d-flex align-items-center mb-3 pb-2 border-bottom" style="min-height: 32px;">
                                                    <span class="badge badge-light-secondary mr-2" style="font-size: 10px; font-weight: 700;">NOTES</span>
                                                    <span class="font-weight-bold text-nowrap" style="font-size: 13px; color: #1e293b;">Catatan Tambahan</span>
                                                </div>
                                                <div class="form-group mb-0">
                                                    <label>Catatan / Instruksi Khusus</label>
                                                    <textarea class="form-control" placeholder="Tuliskan catatan khusus terkait sewa, kondisi unit, atau instruksi..." name="notes" id="edit_rental_notes" rows="9" style="resize: vertical; line-height: 1.6; font-size: 13px;"><?= esc($rental['notes']) ?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Action Buttons Footer -->
                                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                                    <span class="text-muted small">
                                        <i class="fas fa-info-circle text-primary mr-1"></i> Perubahan data akan langsung diperbarui di sistem setelah disimpan.
                                    </span>
                                    <div>
                                        <a href="<?= site_url('erp/rentals') ?>" class="btn btn-outline-secondary mr-2 px-3" style="font-size: 13px;">
                                            <i class="fas fa-arrow-left mr-1"></i> Kembali
                                        </a>
                                        <button type="submit" class="btn btn-primary px-4 ladda-button" data-style="expand-right" style="font-size: 13px; height: 38px;">
                                            <i class="fas fa-save mr-1"></i>
                                            <span class="ladda-label font-weight-bold">Simpan Perubahan</span>
                                            <span class="ladda-spinner"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Scripts for Edit Tab -->
                            <script>
                                function fetchEditUnitPrice(days, kode_laptop, bulan, callback) {
                                    var jenisSewa = (document.getElementById('tipe_penyewa_edit') || {}).value || 'pribadi';
                                    fetch(`<?= site_url('erp/rentals/getPriceByDuration') ?>?days=${days}&kode_laptop=${encodeURIComponent(kode_laptop)}&jenis_sewa=${encodeURIComponent(jenisSewa)}&bulan=${bulan || 0}`)
                                        .then(r => r.json())
                                        .then(d => callback(d.status === 'success' ? d.price_per_unit : 0, d.unit || 'hari', d.months || 0))
                                        .catch(() => callback(0, 'hari', 0));
                                }

                                function updateEditPrice() {
                                    var days = parseInt(document.getElementById('lama_sewa_edit').value) || 0;
                                    var laptopSelect = document.querySelector('select[name="kode_laptop"]');
                                    var kode_laptop = laptopSelect ? laptopSelect.value : '';
                                    var isBulan = document.getElementById('edit_satuan-sewa').value === 'bulan';
                                    var bulan = isBulan ? parseInt(document.getElementById('edit_lama-bulan').value || '0') : 0;

                                    if (days > 0 && kode_laptop) {
                                        fetchEditUnitPrice(days, kode_laptop, bulan, function(price, unit, months) {
                                            var lbl = document.getElementById('edit_harga_label');
                                            var hint = document.getElementById('edit_harga_hint');
                                            if (price > 0 && unit === 'bulan' && months > 0) {
                                                // Field harga_per_hari (dan kolom harga_harian di database) HARUS tetap berarti
                                                // "per hari" — dipakai di banyak tempat lain (invoice, daftar rental, dsb.) yang
                                                // menghitung total = harga_harian × lama_sewa (hari). Jadi tarif bulanan dikonversi
                                                // dulu jadi EKUIVALEN per hari sebelum disimpan, persis seperti form Buat Rental.
                                                var perDayEquiv = Math.round((price * months) / days);
                                                document.getElementById('edit_harga_per_hari').value = perDayEquiv.toLocaleString('id-ID');
                                                lbl.innerHTML = 'Harga Sewa / Hari (Rp) <span class="text-danger">*</span>';
                                                hint.textContent = 'Tarif bulanan: Rp' + price.toLocaleString('id-ID') + '/bulan × ' + months + ' bulan = Rp' + (price * months).toLocaleString('id-ID') + ' (setara Rp' + perDayEquiv.toLocaleString('id-ID') + '/hari).';
                                            } else if (price > 0) {
                                                document.getElementById('edit_harga_per_hari').value = price.toLocaleString('id-ID');
                                                lbl.innerHTML = 'Harga Sewa / Hari (Rp) <span class="text-danger">*</span>';
                                                hint.textContent = isBulan ? 'Belum ada tarif bulanan untuk laptop ini, dihitung dari tarif harian × ' + days + ' hari.' : '';
                                            }
                                            calcEditTotal();
                                        });
                                    } else {
                                        calcEditTotal();
                                    }
                                }

                                function syncDueDateFromLama() {
                                    var days = parseInt(document.getElementById('lama_sewa_edit').value) || 0;
                                    var startVal = document.querySelector('#pills-edit input[name="invoice_date"]').value;
                                    if (days > 0 && startVal) {
                                        var d = new Date(startVal);
                                        d.setDate(d.getDate() + days);
                                        document.querySelector('#pills-edit input[name="invoice_due_date"]').value = d.toISOString().split('T')[0];
                                    }
                                    updateEditPrice();
                                }

                                // Toggle Hari/Bulan untuk Lama Sewa (sama seperti form Buat Rental). Mode Bulan cuma
                                // menghitung otomatis jumlah HARI-nya (memperhitungkan panjang bulan sebenarnya) lalu
                                // mengisi field lama_sewa_edit yang sudah ada — alur harga/tanggal selanjutnya tetap
                                // lewat syncDueDateFromLama() seperti biasa, tidak perlu diubah.
                                function daysForMonthsEdit(startStr, months) {
                                    var p = (startStr || '').split('-').map(Number);
                                    if (p.length !== 3 || !p[0]) return months * 30;
                                    var y = p[0], m = p[1] - 1, d = p[2];
                                    var t = new Date(Date.UTC(y, m + months, 1));
                                    var last = new Date(Date.UTC(t.getUTCFullYear(), t.getUTCMonth() + 1, 0)).getUTCDate();
                                    var end = Date.UTC(t.getUTCFullYear(), t.getUTCMonth(), Math.min(d, last));
                                    return Math.round((end - Date.UTC(y, m, d)) / 86400000);
                                }
                                function applyLamaSewaModeEdit() {
                                    var satuan = document.getElementById('edit_satuan-sewa').value;
                                    var daysEl = document.getElementById('lama_sewa_edit');
                                    var selEl  = document.getElementById('edit_lama-bulan');
                                    var hint   = document.getElementById('edit-lama-sewa-hint');
                                    var start  = (document.querySelector('#pills-edit input[name="invoice_date"]') || {}).value || '';

                                    if (satuan === 'bulan') {
                                        var months = parseInt(selEl.value || '1');
                                        var n = start ? daysForMonthsEdit(start, months) : months * 30;
                                        daysEl.value = n;
                                        daysEl.readOnly = true;
                                        daysEl.style.display = 'none';
                                        selEl.style.display = '';
                                        selEl.disabled = false;
                                        hint.textContent = start ? (months + ' bulan = ' + n + ' hari (harga per-hari mengikuti tier ' + n + ' hari).') : 'Isi Mulai Sewa dulu agar jumlah hari akurat.';
                                    } else {
                                        daysEl.readOnly = false;
                                        daysEl.style.display = '';
                                        selEl.style.display = 'none';
                                        selEl.disabled = true;
                                        hint.textContent = '';
                                    }
                                    syncDueDateFromLama();
                                }
                                document.getElementById('edit_satuan-sewa').addEventListener('change', applyLamaSewaModeEdit);
                                document.getElementById('edit_lama-bulan').addEventListener('change', applyLamaSewaModeEdit);
                                (function () {
                                    var startInput = document.querySelector('#pills-edit input[name="invoice_date"]');
                                    if (startInput) {
                                        ['change', 'input'].forEach(function (ev) {
                                            startInput.addEventListener(ev, function () {
                                                if (document.getElementById('edit_satuan-sewa').value === 'bulan') applyLamaSewaModeEdit();
                                            });
                                        });
                                    }
                                })();

                                // Saat halaman dibuka: kalau jumlah hari yang tersimpan PERSIS cocok dengan N bulan penuh
                                // dari tanggal mulai (mis. rental ini dulu dibuat lewat pilihan "6 Bulan" di form Buat Rental),
                                // langsung tampilkan sebagai mode Bulan — supaya tidak perlu isi ulang, tinggal lanjut edit.
                                // Kalau bukan kelipatan bulan penuh (hasil edit manual dsb.), tetap default mode Hari seperti biasa.
                                (function () {
                                    var storedDays = parseInt(document.getElementById('lama_sewa_edit').value) || 0;
                                    var start = (document.querySelector('#pills-edit input[name="invoice_date"]') || {}).value || '';
                                    if (storedDays <= 0 || !start) return;
                                    for (var n = 1; n <= 12; n++) {
                                        if (daysForMonthsEdit(start, n) === storedDays) {
                                            document.getElementById('edit_satuan-sewa').value = 'bulan';
                                            document.getElementById('edit_lama-bulan').value = String(n);
                                            applyLamaSewaModeEdit();
                                            break;
                                        }
                                    }
                                })();

                                function calcEditTotal() {
                                    var days = parseInt(document.getElementById('lama_sewa_edit').value) || 0;
                                    // edit_harga_per_hari SELALU disimpan sebagai ekuivalen per HARI (lihat updateEditPrice()) —
                                    // termasuk saat tarif aslinya bulanan — supaya total di sini, dan di seluruh bagian lain
                                    // sistem yang membaca harga_harian × lama_sewa (invoice, rental list, dsb.), tetap benar.
                                    var harga = parseInt(String(document.getElementById('edit_harga_per_hari').value).replace(/\D/g, '')) || 0;
                                    var qty = parseInt(document.querySelector('#pills-edit input[name="total_laptop"]').value) || 1;
                                    var ongkir = parseInt(document.getElementById('edit_biaya_kirim').value) || 0;

                                    // Accessories cost
                                    var accTotal = 0;
                                    var accSelect = document.getElementById('edit_accessories_select');
                                    if (accSelect && days > 0) {
                                        Array.from(accSelect.selectedOptions).forEach(function(opt) {
                                            accTotal += parseInt(opt.getAttribute('data-harga') || '0');
                                        });
                                        accTotal *= days;
                                    }

                                    var total = (harga * days * qty) + ongkir + accTotal;
                                    var prev = document.getElementById('edit_total_preview');
                                    var txt = document.getElementById('edit_total_text');
                                    if (total > 0) {
                                        prev.style.display = 'block';
                                        txt.textContent = 'Rp ' + total.toLocaleString('id-ID');
                                    }
                                }

                                function selectByName(el, name) {
                                    if (!name) return null;
                                    for (var i = 0; i < el.options.length; i++) {
                                        if (el.options[i].text.toUpperCase() === name.toUpperCase()) {
                                            el.selectedIndex = i;
                                            return el.options[i].value;
                                        }
                                    }
                                    for (var i = 0; i < el.options.length; i++) {
                                        if (el.options[i].text.toUpperCase().indexOf(name.toUpperCase()) >= 0 ||
                                            name.toUpperCase().indexOf(el.options[i].text.toUpperCase()) >= 0) {
                                            el.selectedIndex = i;
                                            return el.options[i].value;
                                        }
                                    }
                                    return null;
                                }

                                function setName(el, nameId) {
                                    var ni = document.getElementById(nameId);
                                    if (ni && el && el.selectedIndex >= 0) ni.value = el.options[el.selectedIndex].text;
                                }

                                function loadCascade(pId, rId, dId, vId, savedProv, savedReg, savedDist, savedVil) {
                                    var pEl = document.getElementById(pId);
                                    var rEl = document.getElementById(rId);
                                    var dEl = document.getElementById(dId);
                                    var vEl = document.getElementById(vId);
                                    if (!pEl || !rEl || !dEl || !vEl) return;

                                    fetch('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json')
                                        .then(function(r) { return r.json(); })
                                        .then(function(data) {
                                            pEl.innerHTML = '<option value="">Pilih Provinsi</option>';
                                            data.forEach(function(i) {
                                                pEl.innerHTML += '<option value="' + i.id + '">' + i.name + '</option>';
                                            });
                                            var provId = selectByName(pEl, savedProv);
                                            setName(pEl, pId + '_name');
                                            if (!provId || !savedReg) return;
                                            fetch('https://www.emsifa.com/api-wilayah-indonesia/api/regencies/' + provId + '.json')
                                                .then(function(r) { return r.json(); })
                                                .then(function(data) {
                                                    rEl.innerHTML = '<option value="">Pilih Kabupaten</option>';
                                                    data.forEach(function(i) {
                                                        rEl.innerHTML += '<option value="' + i.id + '">' + i.name + '</option>';
                                                    });
                                                    var regId = selectByName(rEl, savedReg);
                                                    setName(rEl, rId + '_name');
                                                    if (!regId || !savedDist) return;
                                                    fetch('https://www.emsifa.com/api-wilayah-indonesia/api/districts/' + regId + '.json')
                                                        .then(function(r) { return r.json(); })
                                                        .then(function(data) {
                                                            dEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
                                                            data.forEach(function(i) {
                                                                dEl.innerHTML += '<option value="' + i.id + '">' + i.name + '</option>';
                                                            });
                                                            var distId = selectByName(dEl, savedDist);
                                                            setName(dEl, dId + '_name');
                                                            if (!distId || !savedVil) return;
                                                            fetch('https://www.emsifa.com/api-wilayah-indonesia/api/villages/' + distId + '.json')
                                                                .then(function(r) { return r.json(); })
                                                                .then(function(data) {
                                                                    vEl.innerHTML = '<option value="">Pilih Desa</option>';
                                                                    data.forEach(function(i) {
                                                                        vEl.innerHTML += '<option value="' + i.id + '">' + i.name + '</option>';
                                                                    });
                                                                    selectByName(vEl, savedVil);
                                                                    setName(vEl, vId + '_name');
                                                                });
                                                        });
                                                });
                                        });

                                    pEl.addEventListener('change', function() {
                                        setName(this, pId + '_name');
                                        fetch('https://www.emsifa.com/api-wilayah-indonesia/api/regencies/' + this.value + '.json')
                                            .then(function(r) { return r.json(); })
                                            .then(function(data) {
                                                rEl.innerHTML = '<option value="">Pilih Kabupaten</option>';
                                                data.forEach(function(i) {
                                                    rEl.innerHTML += '<option value="' + i.id + '">' + i.name + '</option>';
                                                });
                                                dEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
                                                vEl.innerHTML = '<option value="">Pilih Desa</option>';
                                            });
                                    });
                                    rEl.addEventListener('change', function() {
                                        setName(this, rId + '_name');
                                        fetch('https://www.emsifa.com/api-wilayah-indonesia/api/districts/' + this.value + '.json')
                                            .then(function(r) { return r.json(); })
                                            .then(function(data) {
                                                dEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
                                                data.forEach(function(i) {
                                                    dEl.innerHTML += '<option value="' + i.id + '">' + i.name + '</option>';
                                                });
                                                vEl.innerHTML = '<option value="">Pilih Desa</option>';
                                            });
                                    });
                                    dEl.addEventListener('change', function() {
                                        setName(this, dId + '_name');
                                        fetch('https://www.emsifa.com/api-wilayah-indonesia/api/villages/' + this.value + '.json')
                                            .then(function(r) { return r.json(); })
                                            .then(function(data) {
                                                vEl.innerHTML = '<option value="">Pilih Desa</option>';
                                                data.forEach(function(i) {
                                                    vEl.innerHTML += '<option value="' + i.id + '">' + i.name + '</option>';
                                                });
                                            });
                                    });
                                    vEl.addEventListener('change', function() {
                                        setName(this, vId + '_name');
                                    });
                                }

                                function copyKtpToCurrent() {
                                    var pName = document.getElementById('province_ktp_name') ? document.getElementById('province_ktp_name').value : '';
                                    var rName = document.getElementById('regency_ktp_name') ? document.getElementById('regency_ktp_name').value : '';
                                    var dName = document.getElementById('district_ktp_name') ? document.getElementById('district_ktp_name').value : '';
                                    var vName = document.getElementById('village_ktp_name') ? document.getElementById('village_ktp_name').value : '';

                                    if (!pName) {
                                        alert('Silakan pilih wilayah KTP terlebih dahulu.');
                                        return;
                                    }

                                    loadCascade('province_current', 'regency_current', 'district_current', 'village_current', pName, rName, dName, vName);
                                    if (typeof toastr !== 'undefined') {
                                        toastr.success('Wilayah domisili berhasil disamakan dengan KTP');
                                    }
                                }

                                $(document).ready(function() {
                                    // Laptop model select change
                                    $('select[name="kode_laptop"]').on('change', function() {
                                        updateEditPrice();
                                    });

                                    // Format Rupiah on typing
                                    $('#edit_harga_per_hari').on('input keyup paste', function() {
                                        var raw = String(this.value).replace(/\D/g, '');
                                        if (raw !== '') {
                                            var num = parseInt(raw, 10);
                                            this.value = isNaN(num) ? '' : num.toLocaleString('id-ID');
                                        } else {
                                            this.value = '';
                                        }
                                        calcEditTotal();
                                    });

                                    // Form submit cleanup
                                    $('#update_rental_form').on('submit', function() {
                                        var el = document.getElementById('edit_harga_per_hari');
                                        if (el) {
                                            el.value = String(el.value).replace(/\D/g, '');
                                        }
                                    });

                                    // Barcode Select2
                                    if ($('#edit_barcode_select').length) {
                                        if (!$('#edit_barcode_select').hasClass('select2-hidden-accessible')) {
                                            $('#edit_barcode_select').select2({
                                                placeholder: 'Cari atau Scan Barcode...',
                                                width: '100%',
                                                allowClear: true
                                            });
                                        }
                                        $('#edit_barcode_select').on('change', function() {
                                            var laptopCode = $(this).find(':selected').data('laptop-code');
                                            if (laptopCode) {
                                                var laptopSelect = $('select[name="kode_laptop"]');
                                                if (laptopSelect.length) {
                                                    laptopSelect.val(laptopCode).trigger('change');
                                                }
                                            }
                                        });
                                    }

                                    // Accessories Select2
                                    if ($('#edit_accessories_select').length) {
                                        if (!$('#edit_accessories_select').hasClass('select2-hidden-accessible')) {
                                            $('#edit_accessories_select').select2({
                                                placeholder: 'Pilih aksesoris (bisa pilih lebih dari 1)',
                                                width: '100%',
                                                allowClear: true
                                            });
                                        }

                                        function updateEditAccessoriesJson() {
                                            var selected = [];
                                            $('#edit_accessories_select option:selected').each(function() {
                                                selected.push({
                                                    id:    $(this).val(),
                                                    nama:  $(this).data('nama') || $(this).text().split(' —')[0].trim(),
                                                    harga: parseInt($(this).data('harga') || 0)
                                                });
                                            });
                                            $('#edit_accessories_json').val(JSON.stringify(selected));
                                            calcEditTotal();
                                        }

                                        $('#edit_accessories_select').on('change', updateEditAccessoriesJson);
                                        updateEditAccessoriesJson();
                                    } else {
                                        calcEditTotal();
                                    }

                                    // Jaminan Logic
                                    var jaminanData = {
                                        pribadi: [
                                            <?php foreach ($jaminan_pribadi as $j): ?> {
                                                    id: '<?= $j['constants_id'] ?>',
                                                    text: '<?= addslashes($j['category_name']) ?>'
                                                },
                                            <?php endforeach; ?>
                                        ],
                                        perusahaan: [
                                            <?php foreach ($jaminan_perusahaan as $j): ?> {
                                                    id: '<?= $j['constants_id'] ?>',
                                                    text: '<?= addslashes($j['category_name']) ?>'
                                                },
                                            <?php endforeach; ?>
                                        ]
                                    };
                                    var savedIds = <?= json_encode(array_map('strval', $selectedJaminanIds ?? [])) ?>;
                                    var savedTipe = '<?= $rental['jenis_sewa'] ?>';

                                    function reloadJaminan(tipe, preselect) {
                                        var $sel = $('#jaminan_edit_select');
                                        $sel.empty();
                                        var options = jaminanData[tipe] || [];
                                        var depositId = null;
                                        options.forEach(function(o) {
                                            $sel.append(new Option(o.text, o.id, false, false));
                                            if (o.text.toUpperCase().indexOf('DEPOSIT') !== -1) {
                                                depositId = String(o.id);
                                            }
                                        });
                                        $sel.attr('name', tipe === 'pribadi' ? 'jaminan_pribadi[]' : 'jaminan_perusahaan[]');
                                        if (preselect && preselect.length) {
                                            var mappedPreselect = preselect.map(function(val) {
                                                var matched = options.find(function(opt) {
                                                    return String(opt.id) === String(val) || 
                                                           String(opt.text).trim().toLowerCase() === String(val).trim().toLowerCase();
                                                });
                                                return matched ? String(matched.id) : null;
                                            }).filter(Boolean);
                                            $sel.val(mappedPreselect);
                                        } else {
                                            $sel.val([]);
                                        }
                                        $sel.trigger('change');
                                        // Catatan: Jaminan "Deposit" dulu tidak bisa dihapus di sini (dikunci otomatis untuk penyewa Pribadi).
                                        // Sekarang bisa dihapus seperti jaminan lain — misalnya saat deposit sudah dikembalikan atau tidak diminta.
                                        $sel.off('select2:unselecting');
                                    }

                                    $('#jaminan_edit_select').select2({
                                        placeholder: 'Pilih jaminan',
                                        width: '100%'
                                    });

                                    var EDIT_DEP_STD = <?= (int)(function_exists('get_rental_deposit_standar') ? get_rental_deposit_standar(2) : 700000) ?>;
                                    var EDIT_DEP_KTP = <?= (int)(function_exists('get_rental_deposit_ktp') ? get_rental_deposit_ktp(2) : 2500000) ?>;

                                    function updateEditDepositHint(skema) {
                                        var $jHint = $('#edit_jaminan_hint');
                                        var $dHint = $('#edit_deposit_hint');
                                        if (skema === 'deposit_2dok') {
                                            $jHint.text('Wajib 2 dokumen fisik asli + deposit.');
                                            $dHint.text('Standar Rp ' + EDIT_DEP_STD.toLocaleString('id-ID') + ' (dikembalikan).');
                                        } else if (skema === 'tanpa_deposit4') {
                                            $jHint.text('Tanpa deposit wajib 4 dokumen fisik asli.');
                                            $dHint.text('Bebas deposit (Rp 0).');
                                        } else if (skema === 'ktp_deposit25') {
                                            $jHint.text('Cukup foto KTP (tanpa dokumen tambahan).');
                                            $dHint.text('Deposit KTP Rp ' + EDIT_DEP_KTP.toLocaleString('id-ID') + ' (dikembalikan).');
                                        } else {
                                            $jHint.text('');
                                            $dHint.text('Nominal deposit custom.');
                                        }
                                    }

                                    function syncEditSkemaFromInput() {
                                        var val = parseInt($('#edit_jumlah_deposit').val() || 0, 10);
                                        var skema = 'custom';
                                        if (val === 0) skema = 'tanpa_deposit4';
                                        else if (val === EDIT_DEP_STD) skema = 'deposit_2dok';
                                        else if (val === EDIT_DEP_KTP) skema = 'ktp_deposit25';
                                        $('#edit_skema_deposit').val(skema);
                                        updateEditDepositHint(skema);
                                    }

                                    $('#edit_skema_deposit').on('change', function() {
                                        var skema = $(this).val();
                                        var $depInput = $('#edit_jumlah_deposit');
                                        var $sel = $('#jaminan_edit_select');
                                        var tipe = $('#tipe_penyewa_edit').val() || 'pribadi';
                                        var currentOpts = jaminanData[tipe] || [];
                                        var depOpt = currentOpts.find(function(o) { return o.text.toUpperCase().indexOf('DEPOSIT') !== -1; });
                                        var ktpOpt = currentOpts.find(function(o) { return o.text.toUpperCase().indexOf('KTP') !== -1; });
                                        var vals = ($sel.val() || []).map(String);

                                        if (skema === 'deposit_2dok') {
                                            $depInput.val(EDIT_DEP_STD);
                                            if (depOpt && vals.indexOf(String(depOpt.id)) === -1) {
                                                vals.push(String(depOpt.id));
                                                $sel.val(vals).trigger('change.select2');
                                            }
                                        } else if (skema === 'tanpa_deposit4') {
                                            $depInput.val(0);
                                            if (depOpt) {
                                                vals = vals.filter(function(v) { return v !== String(depOpt.id); });
                                                $sel.val(vals).trigger('change.select2');
                                            }
                                        } else if (skema === 'ktp_deposit25') {
                                            $depInput.val(EDIT_DEP_KTP);
                                            if (ktpOpt && vals.indexOf(String(ktpOpt.id)) === -1) {
                                                vals.push(String(ktpOpt.id));
                                            }
                                            if (depOpt && vals.indexOf(String(depOpt.id)) === -1) {
                                                vals.push(String(depOpt.id));
                                            }
                                            $sel.val(vals).trigger('change.select2');
                                        }
                                        updateEditDepositHint(skema);
                                    });

                                    $('#edit_jumlah_deposit').on('input change', syncEditSkemaFromInput);

                                    $('#jaminan_edit_select').on('change', function() {
                                        var vals = $(this).val() || [];
                                        var tipe = $('#tipe_penyewa_edit').val() || 'pribadi';
                                        var currentOpts = jaminanData[tipe] || [];
                                        var hasDep = false;
                                        vals.forEach(function(v) {
                                            var opt = currentOpts.find(function(o) {
                                                return String(o.id) === String(v) || String(o.text).trim().toLowerCase() === String(v).trim().toLowerCase();
                                            });
                                            if (opt && opt.text.toUpperCase().indexOf('DEPOSIT') !== -1) {
                                                hasDep = true;
                                            }
                                        });
                                        var $depInput = $('#edit_jumlah_deposit');
                                        if ($depInput.length) {
                                            var curVal = parseInt($depInput.val() || 0, 10);
                                            if (hasDep && curVal === 0) {
                                                $depInput.val(EDIT_DEP_STD);
                                            } else if (!hasDep && curVal === EDIT_DEP_STD) {
                                                $depInput.val(0);
                                            }
                                            syncEditSkemaFromInput();
                                        }
                                    });

                                    reloadJaminan(savedTipe, savedIds);
                                    syncEditSkemaFromInput();

                                    // Dynamic switch when Tipe Penyewa changes
                                    $('#tipe_penyewa_edit').on('change', function() {
                                        var tipe = $(this).val();
                                        reloadJaminan(tipe, []);
                                        if (tipe === 'perusahaan') {
                                            $('#edit_jumlah_deposit').val(0);
                                            $('#edit_deposit_col').hide();
                                        } else {
                                            $('#edit_deposit_col').show();
                                            syncEditSkemaFromInput();
                                        }

                                        var namaLbl = $('#lbl_edit_nama');
                                        var namaInp = $('#edit_nama_input');
                                        var idLbl = $('#lbl_edit_identitas');
                                        var idInp = $('#edit_identitas_input');

                                        if (tipe === 'perusahaan') {
                                            namaLbl.html('Nama Perusahaan <span class="text-danger">*</span>');
                                            namaInp.attr('name', 'nama_perusahaan').attr('placeholder', 'Masukkan nama perusahaan');
                                            idLbl.html('NPWP Perusahaan <span class="text-danger">*</span>');
                                            idInp.attr('name', 'npwp').attr('placeholder', 'Masukkan NPWP').removeAttr('maxlength').removeAttr('pattern').off('input.nik');
                                        } else {
                                            namaLbl.html('Nama Pelanggan <span class="text-danger">*</span>');
                                            namaInp.attr('name', 'nama_pribadi').attr('placeholder', 'Masukkan nama pelanggan');
                                            idLbl.html('NIK Pelanggan <span class="text-danger">*</span>');
                                            idInp.attr('name', 'nik_pribadi').attr('placeholder', 'Masukkan 16 digit NIK').attr('maxlength', '16').on('input.nik', function() {
                                                this.value = this.value.replace(/\D/g, '').slice(0, 16);
                                            });
                                        }

                                        // Filter pilihan ongkir sesuai tipe penyewa baru
                                        filterEditOngkirByTipe(true);
                                    });

                                    // Filter Biaya Ongkir Edit berdasarkan Tipe Penyewa (pribadi vs perusahaan)
                                    function filterEditOngkirByTipe(fromUserChange) {
                                        var tipe = ($('#tipe_penyewa_edit').val() || 'pribadi').toLowerCase();
                                        var select = document.getElementById('edit_biaya_kirim');
                                        if (!select) return;

                                        var currentOpt = select.options[select.selectedIndex];
                                        var currentMode = (currentOpt ? currentOpt.getAttribute('data-mode') : '') || window.editOngkirWantMode || 'antar';
                                        if (currentOpt && currentOpt.getAttribute('data-mode')) {
                                            window.editOngkirWantMode = currentOpt.getAttribute('data-mode');
                                        }

                                        var options = select.querySelectorAll('option');
                                        var currentlySelectedVisible = false;

                                        options.forEach(function(opt) {
                                            var optVal = opt.value;
                                            var optJenis = (opt.getAttribute('data-jenis') || 'semua').toLowerCase();
                                            var isFallback = opt.getAttribute('data-fallback') === '1';

                                            if (optVal === '0' || isFallback || optJenis === 'semua' || optJenis === tipe) {
                                                opt.hidden = false;
                                                opt.style.display = '';
                                                opt.disabled = false;
                                                if (opt.selected) currentlySelectedVisible = true;
                                            } else {
                                                opt.hidden = true;
                                                opt.style.display = 'none';
                                                opt.disabled = true;
                                            }
                                        });

                                        // Jika terjadi perubahan tipe oleh user dan opsi yang terpilih sekarang tidak visible,
                                        // pilih opsi baru yang sesuai dengan mode (antar vs jemput)
                                        if (fromUserChange && !currentlySelectedVisible) {
                                            var wantMode = window.editOngkirWantMode || 'antar';
                                            var newPicked = -1;
                                            for (var i = 0; i < select.options.length; i++) {
                                                var opt = select.options[i];
                                                if (opt.disabled || opt.hidden || opt.style.display === 'none') continue;
                                                if (opt.getAttribute('data-mode') === wantMode) {
                                                    newPicked = i;
                                                    break;
                                                }
                                            }
                                            if (newPicked === -1) {
                                                for (var i = 0; i < select.options.length; i++) {
                                                    var opt = select.options[i];
                                                    if (opt.disabled || opt.hidden || opt.style.display === 'none') continue;
                                                    if (opt.value !== '0') {
                                                        newPicked = i;
                                                        break;
                                                    }
                                                }
                                            }
                                            if (newPicked > -1) {
                                                select.selectedIndex = newPicked;
                                            } else {
                                                select.selectedIndex = 0;
                                            }
                                        }

                                        // Pastikan hidden input edit_tipe_pengiriman terupdate
                                        var selectedOpt = select.options[select.selectedIndex];
                                        if (selectedOpt) {
                                            var loc = selectedOpt.getAttribute('data-loc') || selectedOpt.getAttribute('data-location') || '';
                                            document.getElementById('edit_tipe_pengiriman').value = loc;
                                            if (selectedOpt.getAttribute('data-mode')) {
                                                window.editOngkirWantMode = selectedOpt.getAttribute('data-mode');
                                            }
                                        }
                                        calcEditTotal();
                                    }

                                    // Listener change pada #edit_biaya_kirim
                                    $('#edit_biaya_kirim').on('change', function() {
                                        var opt = this.options[this.selectedIndex];
                                        if (opt) {
                                            var loc = opt.getAttribute('data-loc') || opt.getAttribute('data-location') || '';
                                            document.getElementById('edit_tipe_pengiriman').value = loc;
                                            if (opt.getAttribute('data-mode')) {
                                                window.editOngkirWantMode = opt.getAttribute('data-mode');
                                            }
                                        }
                                        calcEditTotal();
                                    });

                                    // Initial filter without altering preset selection
                                    filterEditOngkirByTipe(false);

                                    // Load address cascades
                                    loadCascade(
                                        'province_ktp', 'regency_ktp', 'district_ktp', 'village_ktp',
                                        '<?= addslashes($rental["provinsi_ktp"] ?? "") ?>',
                                        '<?= addslashes($rental["kabupaten_ktp"] ?? "") ?>',
                                        '<?= addslashes($rental["kecamatan_ktp"] ?? "") ?>',
                                        '<?= addslashes($rental["desa_ktp"] ?? "") ?>'
                                    );
                                    loadCascade(
                                        'province_current', 'regency_current', 'district_current', 'village_current',
                                        '<?= addslashes($rental["provinsi_current"] ?? "") ?>',
                                        '<?= addslashes($rental["kabupaten_current"] ?? "") ?>',
                                        '<?= addslashes($rental["kecamatan_current"] ?? "") ?>',
                                        '<?= addslashes($rental["desa_current"] ?? "") ?>'
                                    );
                                });
                            </script>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="pills-extend" role="tabpanel" aria-labelledby="pills-extend-tab">
                        <?= form_open_multipart('erp/rentals/extend', [
                            'id' => 'extend_rental_form',
                            'name' => 'extend_rental',
                            'autocomplete' => 'off',
                            'accept-charset' => 'utf-8',
                            'class' => 'form'
                        ]) ?>

                        <!-- Hidden Fields for Backend Compatibility -->
                        <input type="hidden" name="rental_id" value="<?= esc($rental['rental_id']) ?>">
                        <input type="hidden" name="deposit_source_rental_id" value="<?= (int)($rental['inherited_deposit_from'] ?? $rental['rental_id']) ?>">
                        <input type="hidden" name="customer" value="<?= esc($rental['renter_id']) ?>">
                        <input type="hidden" name="jenis_sewa" value="<?= esc($rental['jenis_sewa']) ?>">
                        <input type="hidden" name="whatsapp" value="<?= esc($rental['whatsapp']) ?>">
                        <input type="hidden" name="total_laptop" value="<?= esc($rental['total_laptop']) ?>">
                        <!-- Pilihan unit laptop dipindah ke kartu "Unit Laptop Perpanjangan" (select name="kode_laptop") -->
                        <input type="hidden" name="nama_pribadi" value="<?= esc($rental['nama_pribadi']) ?>">
                        <input type="hidden" name="nama_perusahaan" value="<?= esc($rental['nama_perusahaan']) ?>">
                        <input type="hidden" name="nik_pribadi" value="<?= esc($rental['nik_pribadi']) ?>">
                        <input type="hidden" name="npwp" value="<?= esc($rental['npwp']) ?>">

                        <!-- Hidden Address Fields -->
                        <input type="hidden" name="province_ktp_name" value="<?= esc($rental['provinsi_ktp']) ?>">
                        <input type="hidden" name="regency_ktp_name" value="<?= esc($rental['kabupaten_ktp']) ?>">
                        <input type="hidden" name="district_ktp_name" value="<?= esc($rental['kecamatan_ktp']) ?>">
                        <input type="hidden" name="village_ktp_name" value="<?= esc($rental['desa_ktp']) ?>">
                        <input type="hidden" name="province_current_name" value="<?= esc($rental['provinsi_current']) ?>">
                        <input type="hidden" name="regency_current_name" value="<?= esc($rental['kabupaten_current']) ?>">
                        <input type="hidden" name="district_current_name" value="<?= esc($rental['kecamatan_current']) ?>">
                        <input type="hidden" name="village_current_name" value="<?= esc($rental['desa_current']) ?>">
                        <!-- harga_per_hari sekarang field visible & bisa diedit (lihat kartu Periode & Durasi Perpanjangan) -->

                        <?php
                        $db_ext = \Config\Database::connect();
                        $laptop_id = $rental['laptop_id'] ?? '';
                        $price_group = null;
                        if (!empty($laptop_id)) {
                            $laptop = $db_ext->table('mas_laptop')
                                ->groupStart()
                                    ->where('kode_laptop', $laptop_id)
                                    ->orWhere('id', $laptop_id)
                                ->groupEnd()
                                ->get()->getRowArray();
                            if ($laptop) {
                                $price_group = $laptop['price_group'] ?? null;
                            }
                        }
                        
                        $builder_ext = $db_ext->table('mas_harga');
                        if (!empty($price_group)) {
                            $builder_ext->where('nama_group', $price_group);
                        }
                        $priceRangesExtRaw = $builder_ext->orderBy('nama_harga', 'ASC')->get()->getResultArray();
                        // Harga sesuai jenis penyewa (Pribadi / Perusahaan); harga khusus menggantikan harga 'semua'
                        $priceRangesExtRaw = \App\Libraries\PriceTiers::forJenis($priceRangesExtRaw, ($rental['jenis_sewa'] ?? '') ?: 'pribadi');
                        
                        $priceRangesExt = [];
                        foreach ($priceRangesExtRaw as $r) {
                            $priceRangesExt[] = [
                                'min_qty' => $r['nama_harga'],
                                'max_qty' => $r['nama_harga2'] !== '' && $r['nama_harga2'] !== null ? $r['nama_harga2'] : null,
                                'price_per_unit' => $r['harga']
                            ];
                        }
                        
                        if (empty($priceRangesExt)) {
                            $priceRangesExtRaw = $db_ext->table('mas_harga')->orderBy('nama_harga', 'ASC')->get()->getResultArray();
                            $priceRangesExtRaw = \App\Libraries\PriceTiers::forJenis($priceRangesExtRaw, ($rental['jenis_sewa'] ?? '') ?: 'pribadi');
                            foreach ($priceRangesExtRaw as $r) {
                                $priceRangesExt[] = [
                                    'min_qty' => $r['nama_harga'],
                                    'max_qty' => $r['nama_harga2'] !== '' && $r['nama_harga2'] !== null ? $r['nama_harga2'] : null,
                                    'price_per_unit' => $r['harga']
                                ];
                            }
                        }
                        ?>
                        <?php
                        $db_diskon_ext = \Config\Database::connect();
                        // Ambil semua diskon dengan status aktif
                        $all_discounts_ext = $db_diskon_ext->table('ci_rental_discounts')
                            ->where('status', 'aktif')
                            ->orderBy('name', 'ASC')
                            ->get()->getResultArray();

                        // Pisahkan yang masih berlaku dan yang sudah expired
                        $today_date = date('Y-m-d');
                        $active_discounts_ext = [];
                        foreach ($all_discounts_ext as $d) {
                            $isExp = (!empty($d['expired_date']) && $d['expired_date'] !== '0000-00-00' && $d['expired_date'] < $today_date);
                            $d['is_expired'] = $isExp;
                            $active_discounts_ext[] = $d;
                        }
                        // Peta laptop untuk form perpanjangan (dipakai select/ketik + JS harga)
                        $laptopSaatIni = (string) ($rental['laptop_id'] ?? '');
                        $labelSaatIni  = $laptopSaatIni;
                        $laptopsList   = !empty($laptops) ? $laptops : [];
                        if (empty($laptopsList)) {
                            try {
                                $laptopsList = $db_ext->table('mas_laptop')->orderBy('id', 'ASC')->get()->getResultArray();
                            } catch (\Throwable $e) {
                                $laptopsList = [];
                            }
                        }
                        $petaLaptop    = [];
                        foreach ($laptopsList as $lap) {
                            $kodeLap = (string) ($lap['kode_laptop'] ?? ($lap['id'] ?? ''));
                            if ($kodeLap === '') continue;
                            $labelLap = $kodeLap . ' — ' . ($lap['nama_laptop'] ?? '') . ' · stok ' . (int) ($lap['stok'] ?? 0);
                            $petaLaptop[] = [
                                'kode'  => $kodeLap,
                                'nama'  => (string) ($lap['nama_laptop'] ?? ''),
                                'stok'  => (int) ($lap['stok'] ?? 0),
                                'label' => $labelLap,
                            ];
                            if ($kodeLap === $laptopSaatIni || (string)($lap['id'] ?? '') === $laptopSaatIni) $labelSaatIni = $labelLap;
                        }
                        if (empty($petaLaptop)) {
                            $petaLaptop[] = ['kode' => $laptopSaatIni, 'nama' => '', 'stok' => 0, 'label' => $laptopSaatIni];
                        }
                        // Unit saat ini di paling atas, sisanya urut tipe laptop
                        usort($petaLaptop, function ($a, $b) use ($laptopSaatIni) {
                            if ($a['kode'] === $laptopSaatIni) return -1;
                            if ($b['kode'] === $laptopSaatIni) return 1;
                            return strcasecmp($a['nama'] ?: $a['kode'], $b['nama'] ?: $b['kode']);
                        });
                        ?>
                        <script>
                            // Tombol pintasan "Hari ini" untuk tanggal mulai sewa (permintaan Owner 13 Nov 2026).
                            // Tidak bergantung pada tombol bawaan datepicker supaya selalu terlihat.
                            function pakaiTanggalHariIni(id) {
                                var el = document.getElementById(id);
                                if (!el) return;
                                var fmt = '<?= js_set_date_format() ?>';
                                el.value = (typeof moment !== 'undefined')
                                    ? moment().format(fmt)
                                    : new Date().toISOString().slice(0, 10);
                                el.dispatchEvent(new Event('input', { bubbles: true }));
                                el.dispatchEvent(new Event('change', { bubbles: true }));
                                if (window.jQuery) jQuery(el).trigger('change');
                                if (id === 'extend_invoice_date' && typeof updateExtendPrice === 'function') updateExtendPrice();
                            }

                            var activeDiscountsMap = {
                                <?php foreach ($active_discounts_ext as $disc): ?>
                                    "<?= addslashes(strtolower(trim($disc['name']))) ?>": {
                                        name: "<?= addslashes($disc['name']) ?>",
                                        type: "<?= esc($disc['type']) ?>",
                                        value: <?= (float)$disc['value'] ?>,
                                        min: <?= (float)$disc['min_sewa'] ?>,
                                        max: <?= (float)$disc['max_diskon'] ?>,
                                        isExpired: <?= $disc['is_expired'] ? 'true' : 'false' ?>,
                                        expiredDate: "<?= esc($disc['expired_date'] ?? '') ?>"
                                    },
                                <?php endforeach; ?>
                            };
                            var extendPriceRanges = <?= json_encode($priceRangesExt) ?>;
                            var extendQty = <?= (int)($rental['total_laptop'] ?? 1) ?>;
                            var extendCurrentLaptop = <?= json_encode((string) ($rental['laptop_id'] ?? '')) ?>;
                            var extendJenisSewa = <?= json_encode((string) ($rental['jenis_sewa'] ?? 'pribadi')) ?>;
                            var extendLaptopPrice = {}; // cache harga: "kode|hari" -> tarif per hari
                            var extendLaptopMap = <?= json_encode($petaLaptop ?? [], JSON_UNESCAPED_UNICODE) ?>;
                            var extendLaptopAktif = extendCurrentLaptop;

                            // Pilih unit: dropdown tipe laptop (bisa dicari), nilai = kode laptop
                            function onExtendLaptopChange() {
                                var sel  = document.getElementById('extend_kode_laptop');
                                var info = document.getElementById('extend_laptop_info');
                                if (!sel) return;

                                var opt  = sel.options[sel.selectedIndex];
                                var kode = sel.value;
                                var stok = opt ? (parseInt(opt.getAttribute('data-stok')) || 0) : 0;
                                var nama = opt ? (opt.getAttribute('data-nama') || opt.textContent.trim()) : kode;

                                extendLaptopAktif = kode;

                                if (info) {
                                    info.innerHTML = (kode === extendCurrentLaptop)
                                        ? 'Unit sama seperti sewa berjalan.'
                                        : 'Unit diganti ke <strong>' + nama + '</strong>. Pastikan unit lama ditarik &amp; stok gudang disesuaikan.'
                                          + (stok <= 0 ? ' <span class="text-danger font-weight-bold">Stok 0!</span>' : '');
                                }

                                extendPriceManuallyEdited = false;
                                var days = parseInt((document.getElementById('extend_extend_days') || {}).value) || 0;
                                if (days > 0 && kode !== extendCurrentLaptop) fetchExtendPrice(kode, days);
                                else updateExtendPrice();
                            }

                            // Aktifkan pencarian pada dropdown (select2) setelah halaman siap
                            (function() {
                                function initExtendSelect2() {
                                    if (typeof jQuery === 'undefined') return;
                                    var $s = jQuery('#extend_kode_laptop');
                                    if (!$s.length) return;
                                    if ($s.data('select2')) { $s.select2('destroy'); }
                                    // dropdownParent wajib: select2 di dalam tab tersembunyi mengukur lebar 0
                                    $s.select2({ placeholder: 'Cari tipe laptop…', width: '100%', allowClear: false, minimumResultsForSearch: 0, dropdownParent: jQuery('#pills-extend') });
                                    $s.off('select2:select.ext change.ext').on('select2:select.ext change.ext', onExtendLaptopChange);
                                    $s.trigger('change.select2');
                                }
                                function bindTabListeners() {
                                    if (typeof jQuery !== 'undefined') {
                                        jQuery(document).on('shown.bs.tab', 'a[href="#pills-extend"]', initExtendSelect2);
                                        jQuery(document).on('shown.bs.tab', 'a[data-target="#pills-extend"]', initExtendSelect2);
                                    }
                                    initExtendSelect2();
                                }
                                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bindTabListeners);
                                else setTimeout(bindTabListeners, 0);
                            })();

                            function fetchExtendPrice(kode, days) {
                                fetch(`<?= site_url('erp/rentals/getPriceByDuration') ?>?days=${days}&kode_laptop=${encodeURIComponent(kode)}&jenis_sewa=${encodeURIComponent(extendJenisSewa)}`)
                                    .then(function(r) { return r.json(); })
                                    .then(function(d) { extendLaptopPrice[kode + '|' + days] = (d.status === 'success') ? (parseInt(d.price_per_unit) || 0) : 0; })
                                    .catch(function() { extendLaptopPrice[kode + '|' + days] = 0; })
                                    .then(function() { updateExtendPrice(); });
                            }

                            function getExtendPrice(days) {
                                // Unit diganti: tarif mengikuti laptop yang dipilih (diambil dari server)
                                var kodeExt = extendLaptopAktif || extendCurrentLaptop;
                                if (kodeExt && kodeExt !== extendCurrentLaptop) {
                                    var keyExt = kodeExt + '|' + days;
                                    if (extendLaptopPrice[keyExt] === undefined) { fetchExtendPrice(kodeExt, days); return 0; }
                                    return extendLaptopPrice[keyExt];
                                }

                                var price = 0, found = false;
                                extendPriceRanges.forEach(function(r) {
                                    var min = parseInt(r.min_qty) || 0;
                                    var max = r.max_qty ? parseInt(r.max_qty) : 99999;
                                    if (days >= min && days <= max) {
                                        price = parseInt(r.price_per_unit) || 0;
                                        found = true;
                                    }
                                });
                                if (found) return price;

                                // Jumlah hari jatuh di celah antar periode (mis. 6 hari padahal ada periode 4-5 dan 7-14):
                                // pakai tarif periode terdekat di bawahnya; bila tidak ada, periode terendah. Sebelumnya hasilnya Rp 0.
                                var below = null, lowest = null;
                                extendPriceRanges.forEach(function(r) {
                                    var min = parseInt(r.min_qty) || 0;
                                    if (min <= days && (below === null || min > (parseInt(below.min_qty) || 0))) below = r;
                                    if (lowest === null || min < (parseInt(lowest.min_qty) || 0)) lowest = r;
                                });
                                var pick = below || lowest;
                                return pick ? (parseInt(pick.price_per_unit) || 0) : 0;
                            }

                            var extendPriceManuallyEdited = false; // true setelah staf mengedit sendiri field Harga Sewa/Hari

                            function onExtendPriceManualInput() {
                                extendPriceManuallyEdited = true;
                                updateExtendPrice();
                            }

                            function resetExtendPriceToAuto() {
                                extendPriceManuallyEdited = false;
                                updateExtendPrice();
                            }

                            function updateExtendPrice() {
                                var daysInput = document.getElementById('extend_extend_days');
                                var days = parseInt(daysInput.value) || 0;
                                var priceInput = document.getElementById('extend_harga_per_hari');
                                var autoPrice = getExtendPrice(days);

                                // Auto-isi harga dari Rental Prices kecuali staf sudah mengedit sendiri field ini
                                if (!extendPriceManuallyEdited) {
                                    priceInput.value = autoPrice;
                                }
                                var price = parseInt(priceInput.value) || 0;
                                var subtotal = price * days * extendQty;

                                var hint = document.getElementById('extend_harga_hint');
                                if (hint) {
                                    hint.innerHTML = extendPriceManuallyEdited
                                        ? 'Harga diubah manual (tarif otomatis: Rp ' + autoPrice.toLocaleString('id-ID') + '). <a href="javascript:void(0)" onclick="resetExtendPriceToAuto()">Pakai tarif otomatis lagi</a>.'
                                        : 'Terisi otomatis dari Rental Prices; bisa diubah manual kalau perlu.';
                                }

                                var prev = document.getElementById('extend_price_preview');
                                if (!prev) return;

                                if (days <= 0) {
                                    prev.innerHTML = '';
                                    return;
                                }

                                var diskonSelect = document.getElementById('extend_kode_diskon');
                                var selectedVal = diskonSelect ? (diskonSelect.value || '').trim() : '';
                                var selectedOpt = (diskonSelect && diskonSelect.selectedIndex >= 0) ? diskonSelect.options[diskonSelect.selectedIndex] : null;

                                var discountAmount = 0;
                                var discountLabel = '';
                                var discountWarn = '';

                                if (selectedVal !== '') {
                                    var dType = selectedOpt ? (selectedOpt.getAttribute('data-type') || '') : '';
                                    var dVal = selectedOpt ? (parseFloat(selectedOpt.getAttribute('data-value')) || 0) : 0;
                                    var dMin = selectedOpt ? (parseFloat(selectedOpt.getAttribute('data-min')) || 0) : 0;
                                    var dMax = selectedOpt ? (parseFloat(selectedOpt.getAttribute('data-max')) || 0) : 0;
                                    var isExpired = selectedOpt ? (selectedOpt.getAttribute('data-expired') === '1') : false;

                                    // Cek apakah ada di activeDiscountsMap (misal user ketik manual / select2 tag)
                                    var mapItem = activeDiscountsMap[selectedVal.toLowerCase()];
                                    if (mapItem) {
                                        dType = mapItem.type;
                                        dVal = mapItem.value;
                                        dMin = mapItem.min;
                                        dMax = mapItem.max;
                                        isExpired = mapItem.isExpired;
                                    }

                                    if (isExpired) {
                                        discountWarn = '<div style="font-size:11.5px;color:#dc2626;margin-top:4px;font-weight:600;"><i class="feather icon-alert-circle mr-1"></i> Diskon "' + (mapItem ? mapItem.name : selectedVal) + '" sudah kedaluwarsa.</div>';
                                        discountAmount = 0;
                                    } else {
                                        var meetsMin = true;
                                        if (dMin > 0) {
                                            if (dMin > 100) {
                                                // Min transaksi dalam Rupiah
                                                if (subtotal < dMin) {
                                                    meetsMin = false;
                                                    discountWarn = '<div style="font-size:11.5px;color:#dc2626;margin-top:4px;font-weight:600;"><i class="feather icon-alert-circle mr-1"></i> Diskon ini membutuhkan minimal transaksi Rp ' + Math.round(dMin).toLocaleString('id-ID') + ' (Subtotal saat ini: Rp ' + Math.round(subtotal).toLocaleString('id-ID') + ')</div>';
                                                }
                                            } else {
                                                // Min durasi sewa dalam Hari
                                                if (days < dMin && subtotal < dMin) {
                                                    meetsMin = false;
                                                    discountWarn = '<div style="font-size:11.5px;color:#dc2626;margin-top:4px;font-weight:600;"><i class="feather icon-alert-circle mr-1"></i> Diskon ini membutuhkan minimal sewa ' + Math.round(dMin) + ' hari (Durasi perpanjangan Anda: ' + days + ' hari)</div>';
                                                }
                                            }
                                        }

                                        if (!meetsMin) {
                                            discountAmount = 0;
                                        } else if (dType && dVal > 0) {
                                            if (dType === 'persen') {
                                                discountAmount = subtotal * (dVal / 100);
                                                if (dMax > 0 && discountAmount > dMax) {
                                                    discountAmount = dMax;
                                                    discountLabel = dVal + '% (Maks. Rp ' + Math.round(dMax).toLocaleString('id-ID') + ')';
                                                } else {
                                                    discountLabel = dVal + '%';
                                                }
                                            } else if (dType === 'nominal') {
                                                discountAmount = dVal;
                                                discountLabel = 'Rp ' + Math.round(dVal).toLocaleString('id-ID');
                                            }
                                            if (discountAmount > subtotal) {
                                                discountAmount = subtotal;
                                            }
                                        } else if (!mapItem && selectedVal !== '') {
                                            discountWarn = '<div style="font-size:11.5px;color:#dc2626;margin-top:4px;font-weight:600;"><i class="feather icon-alert-circle mr-1"></i> Kode voucher "' + selectedVal + '" tidak ditemukan atau tidak aktif.</div>';
                                        }
                                    }
                                }

                                var finalTotal = Math.max(0, subtotal - discountAmount);

                                var html = '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-left:4px solid #10b981;border-radius:10px;padding:16px 20px;margin-top:14px;box-shadow:0 1px 3px rgba(0,0,0,0.03);">' +
                                    '<div class="d-flex align-items-center justify-content-between mb-2 flex-wrap" style="gap:8px;">' +
                                        '<span style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;"><i class="feather icon-credit-card mr-1 text-success"></i> Estimasi Biaya Perpanjangan</span>' +
                                        '<span class="badge badge-light-success font-weight-bold" style="font-size:11px;padding:4px 8px;">' + days + ' Hari × ' + extendQty + ' Unit</span>' +
                                    '</div>' +
                                    '<div class="d-flex align-items-baseline justify-content-between mb-1" style="font-size:13px;color:#475569;">' +
                                        '<span>Tarif Dasar (Rp ' + price.toLocaleString('id-ID') + ' / hari / unit):</span>' +
                                        '<span class="font-weight-bold text-dark">Rp ' + subtotal.toLocaleString('id-ID') + '</span>' +
                                    '</div>';

                                if (price <= 0) {
                                    html += '<div class="mb-2" style="font-size:12px;color:#dc2626;font-weight:600;"><i class="feather icon-alert-circle mr-1"></i> Tarif untuk group laptop ini belum diatur di menu Rental Prices, harga tidak dapat dihitung.</div>';
                                }

                                if (discountAmount > 0) {
                                    html += '<div class="d-flex align-items-baseline justify-content-between mb-1" style="font-size:13px;color:#dc2626;">' +
                                        '<span>Potongan Diskon (' + discountLabel + '):</span>' +
                                        '<span class="font-weight-bold">- Rp ' + Math.round(discountAmount).toLocaleString('id-ID') + '</span>' +
                                    '</div>';
                                }

                                if (discountWarn) {
                                    html += '<div class="mt-1 mb-2">' + discountWarn + '</div>';
                                }

                                var currentDeposit = <?= (int)($rental['jumlah_deposit'] ?? 0) ?>;
                                var potongDepositEl = document.getElementById('potong_deposit');
                                var potongChecked = potongDepositEl && potongDepositEl.checked;
                                var potongDetails = document.getElementById('potong_deposit_details');

                                var cutAmount = 0;
                                var sisaDeposit = currentDeposit;
                                var sisaTagihan = finalTotal;

                                if (potongDetails) {
                                    if (potongChecked) {
                                        potongDetails.style.display = 'block';
                                    } else {
                                        potongDetails.style.display = 'none';
                                    }
                                }

                                if (potongChecked && days > 0) {
                                    cutAmount = Math.min(currentDeposit, finalTotal);
                                    sisaDeposit = Math.max(0, currentDeposit - cutAmount);
                                    sisaTagihan = Math.max(0, finalTotal - cutAmount);

                                    var cutDisp = document.getElementById('deposit_cut_display');
                                    var remDisp = document.getElementById('deposit_remaining_display');
                                    var billDisp = document.getElementById('bill_remaining_display');
                                    if (cutDisp) cutDisp.textContent = 'Rp ' + Math.round(cutAmount).toLocaleString('id-ID');
                                    if (remDisp) remDisp.textContent = 'Rp ' + Math.round(sisaDeposit).toLocaleString('id-ID');
                                    if (billDisp) billDisp.textContent = 'Rp ' + Math.round(sisaTagihan).toLocaleString('id-ID');

                                    // Otomatis update input extend_jumlah_deposit
                                    var depositInput = document.getElementById('extend_jumlah_deposit');
                                    if (depositInput) {
                                        depositInput.value = sisaDeposit;
                                    }

                                    // Update WA Message draft realtime
                                    var clientName = '<?= esc($rental['jenis_sewa'] === 'pribadi' ? $rental['nama_pribadi'] : $rental['nama_perusahaan']) ?>';
                                    var laptopCode = extendLaptopAktif || '<?= esc($rental['laptop_id'] ?? '-') ?>';
                                    var waNumber = '<?= esc($rental['whatsapp'] ?? '') ?>';
                                    var tagihanText = sisaTagihan <= 0 ? 'Rp 0 (Lunas dari Deposit)' : 'Rp ' + Math.round(sisaTagihan).toLocaleString('id-ID') + ' (Mohon segera ditransfer)';

                                    var waMsg = "Halo Kak " + clientName + ",\n\n" +
                                        "Perpanjangan sewa laptop (" + laptopCode + ") selama " + days + " hari telah kami proses.\n\n" +
                                        "*Rincian Pemotongan Deposit:*\n" +
                                        "• Saldo Deposit Semula: Rp " + currentDeposit.toLocaleString('id-ID') + "\n" +
                                        "• Biaya Perpanjangan (" + days + " Hari): Rp " + Math.round(finalTotal).toLocaleString('id-ID') + "\n" +
                                        "• Dipotong dari Deposit: Rp " + Math.round(cutAmount).toLocaleString('id-ID') + "\n" +
                                        "• Sisa Saldo Deposit Anda: Rp " + Math.round(sisaDeposit).toLocaleString('id-ID') + "\n" +
                                        "• Sisa Tagihan yang Perlu Dibayar: " + tagihanText + "\n\n" +
                                        "Sisa deposit jaminan Anda sebesar Rp " + Math.round(sisaDeposit).toLocaleString('id-ID') + " tetap tersimpan aman dan akan dikembalikan saat unit dikembalikan sesuai ketentuan sewa.\n\n" +
                                        "Terima kasih!";

                                    var waTextarea = document.getElementById('extend_wa_text');
                                    if (waTextarea) waTextarea.value = waMsg;

                                    var cleanWa = waNumber.replace(/[^0-9]/g, '');
                                    if (cleanWa.startsWith('0')) cleanWa = '62' + cleanWa.substring(1);
                                    var btnWa = document.getElementById('btn_send_wa_live');
                                    if (btnWa) {
                                        btnWa.href = "https://wa.me/" + cleanWa + "?text=" + encodeURIComponent(waMsg);
                                    }

                                    html += '<div class="d-flex align-items-baseline justify-content-between pt-2 mt-2" style="border-top:1px dashed #cbd5e1;">' +
                                            '<span class="font-weight-bold text-dark" style="font-size:13.5px;">Total Biaya Perpanjangan:</span>' +
                                            '<span style="font-size:18px;font-weight:800;color:#10b981;">Rp ' + Math.round(finalTotal).toLocaleString('id-ID') + '</span>' +
                                        '</div>' +
                                        '<div class="d-flex align-items-baseline justify-content-between pt-1 mt-1" style="font-size:13px;color:#059669;">' +
                                            '<span><i class="feather icon-scissors mr-1"></i> Dipotong dari Saldo Deposit:</span>' +
                                            '<span class="font-weight-bold">- Rp ' + Math.round(cutAmount).toLocaleString('id-ID') + '</span>' +
                                        '</div>' +
                                        '<div class="d-flex align-items-baseline justify-content-between pt-2 mt-1" style="border-top:1px dashed #cbd5e1;">' +
                                            '<span class="font-weight-bold text-dark" style="font-size:13.5px;">Sisa Tagihan yang Harus Dibayar:</span>' +
                                            '<span style="font-size:18px;font-weight:800;color:' + (sisaTagihan <= 0 ? '#10b981' : '#dc2626') + ';">Rp ' + Math.round(sisaTagihan).toLocaleString('id-ID') + (sisaTagihan <= 0 ? ' <small class="badge badge-light-success font-weight-bold" style="font-size:11px;">Lunas dari Deposit</small>' : '') + '</span>' +
                                        '</div>' +
                                        '<div class="d-flex align-items-baseline justify-content-between pt-1 text-muted" style="font-size:12px;">' +
                                            '<span>Sisa Saldo Deposit yang Tersimpan:</span>' +
                                            '<span class="font-weight-bold text-success">Rp ' + Math.round(sisaDeposit).toLocaleString('id-ID') + '</span>' +
                                        '</div>' +
                                        '</div>';
                                } else {
                                    html += '<div class="d-flex align-items-baseline justify-content-between pt-2 mt-2" style="border-top:1px dashed #cbd5e1;">' +
                                            '<span class="font-weight-bold text-dark" style="font-size:13.5px;">Total Biaya Perpanjangan:</span>' +
                                            '<span style="font-size:20px;font-weight:800;color:#10b981;">Rp ' + Math.round(finalTotal).toLocaleString('id-ID') + '</span>' +
                                        '</div>' +
                                        '</div>';
                                }

                                prev.innerHTML = html;
                            }

                            function copyWaExtendText() {
                                var ta = document.getElementById('extend_wa_text');
                                if (!ta || !ta.value) return;
                                navigator.clipboard.writeText(ta.value).then(function() {
                                    if (typeof toastr !== 'undefined') {
                                        toastr.success('Pesan WhatsApp berhasil disalin ke clipboard!');
                                    } else {
                                        alert('Pesan WhatsApp berhasil disalin!');
                                    }
                                }).catch(function() {
                                    ta.select();
                                    document.execCommand('copy');
                                    if (typeof toastr !== 'undefined') {
                                        toastr.success('Pesan WhatsApp disalin!');
                                    }
                                });
                            }
                        </script>

                        <div class="card-body p-3">
                            <!-- Card 1: Data Sewa Saat Ini (Reference Strip) -->
                            <div class="edit-section-card">
                                <div class="edit-section-header">
                                    <h6 class="edit-section-title">
                                        <i class="feather icon-info text-primary"></i> Data Sewa Saat Ini
                                    </h6>
                                    <span class="badge badge-light-primary font-weight-bold" style="font-size: 11px;">Referensi Sewa</span>
                                </div>
                                <div class="edit-section-body py-3">
                                    <div class="row align-items-center">
                                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                                            <div style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Invoice Terkait</div>
                                            <div class="font-weight-bold text-dark" style="font-size:13.5px; font-family:monospace;"><?= esc($rental['invoice_number'] ?? '-') ?></div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                                            <div style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Penyewa</div>
                                            <div class="font-weight-bold text-dark" style="font-size:13px;"><?= esc($rental['jenis_sewa'] === 'pribadi' ? $rental['nama_pribadi'] : $rental['nama_perusahaan']) ?></div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                                            <div style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Unit Laptop</div>
                                            <div class="font-weight-bold text-primary" style="font-size:13px;">
                                                <?php
                                                $namaLaptopSaatIni = $laptopSaatIni;
                                                foreach ($petaLaptop as $pl) { if ($pl['kode'] === $laptopSaatIni) { $namaLaptopSaatIni = ($pl['nama'] !== '' ? $pl['nama'] : $pl['kode']); break; } }
                                                ?>
                                                <i class="feather icon-monitor mr-1"></i><?= esc($namaLaptopSaatIni) ?> <span class="text-muted font-weight-normal">(<?= (int)($rental['total_laptop'] ?? 1) ?> Unit)</span>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6">
                                            <div style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Periode Berjalan</div>
                                            <div class="font-weight-bold text-dark" style="font-size:12.5px;">
                                                <?= date('d M Y', strtotime($rental['invoice_date'])) ?> &rarr; <span class="text-danger"><?= date('d M Y', strtotime($rental['invoice_due_date'])) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card 1b: Pilihan Unit Laptop (bisa ganti/upgrade unit) -->
                            <div class="edit-section-card">
                                <div class="edit-section-header">
                                    <h6 class="edit-section-title">
                                        <i class="feather icon-monitor text-primary"></i> Unit Laptop Perpanjangan
                                    </h6>
                                    <span class="badge badge-light-primary font-weight-bold" style="font-size: 11px;">Bisa ganti unit · build 13/11</span>
                                </div>
                                <div class="edit-section-body">
                                    <div class="row">
                                        <div class="col-md-7">
                                            <div class="form-group mb-2">
                                                <label for="extend_kode_laptop">Laptop yang Dipakai <span class="text-danger">*</span></label>
                                                <select class="form-control select2" name="kode_laptop" id="extend_kode_laptop" onchange="onExtendLaptopChange()" style="width:100%;">
                                                    <?php foreach ($petaLaptop as $pl): ?>
                                                        <option value="<?= esc($pl['kode']) ?>" data-stok="<?= (int) $pl['stok'] ?>" data-nama="<?= esc($pl['nama']) ?>" <?= $pl['kode'] === $laptopSaatIni ? 'selected' : '' ?>>
                                                            <?= esc($pl['nama'] !== '' ? $pl['nama'] : $pl['kode']) ?><?= $pl['kode'] === $laptopSaatIni ? ' (unit saat ini)' : '' ?> · stok <?= (int) $pl['stok'] ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <small class="text-muted" style="font-size: 11px;">Ketik untuk mencari tipe laptop (mis. T460S, T470). Ganti kalau penyewa tukar/upgrade unit — harga per hari menyesuaikan otomatis.</small>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="d-block">&nbsp;</label>
                                            <div id="extend_laptop_info" class="alert alert-light border py-2 px-3 mb-0" style="font-size: 12px;">
                                                Unit sama seperti sewa berjalan.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card 2: Periode & Durasi Perpanjangan -->
                            <div class="edit-section-card">
                                <div class="edit-section-header">
                                    <h6 class="edit-section-title">
                                        <i class="feather icon-calendar text-success"></i> Periode & Durasi Perpanjangan
                                    </h6>
                                    <span class="badge badge-light-success font-weight-bold" style="font-size: 11px;">Jadwal & Biaya</span>
                                </div>
                                <div class="edit-section-body">
                                    <div class="row">
                                        <!-- Tanggal Mulai Sewa -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="extend_invoice_date">Tanggal Mulai Perpanjangan <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <input class="form-control date" placeholder="Tanggal Mulai Sewa" name="invoice_date" type="text" value="<?= esc($rental['invoice_due_date']) ?>" id="extend_invoice_date" data-nowbutton="1" data-nowtext="Hari ini" required>
                                                    <div class="input-group-append"><span class="input-group-text"><i class="feather icon-calendar"></i></span></div>
                                                </div>
                                                <small class="text-muted" style="font-size: 11px;">Default mengikuti tanggal jatuh tempo sewa sebelumnya. Klik "Hari ini" di kalender untuk memakai tanggal hari ini.</small>
                                                <button type="button" class="btn btn-sm btn-light-primary mt-1" onclick="pakaiTanggalHariIni('extend_invoice_date')"><i class="feather icon-calendar mr-1"></i>Hari ini</button>
                                            </div>
                                        </div>

                                        <!-- Lama Sewa -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="extend_extend_days">Durasi Tambahan (Hari) <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <input class="form-control font-weight-bold" placeholder="Contoh: 7" name="extend_days" type="number" min="1" id="extend_extend_days" required oninput="updateExtendPrice()" style="font-size: 14.5px;">
                                                    <div class="input-group-append"><span class="input-group-text font-weight-bold">Hari</span></div>
                                                </div>
                                                <small class="text-muted" style="font-size: 11px;">Ketik jumlah hari untuk melihat estimasi biaya.</small>
                                            </div>
                                        </div>

                                        <!-- Tanggal Selesai Sewa -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="extend_invoice_due_date">Tanggal Selesai Baru</label>
                                                <div class="input-group">
                                                    <input class="form-control bg-light font-weight-bold" placeholder="Due Date" name="invoice_due_date" type="text" value="<?= esc($rental['invoice_due_date']) ?>" readonly id="extend_invoice_due_date" style="color: #1e293b;">
                                                    <div class="input-group-append"><span class="input-group-text"><i class="feather icon-clock"></i></span></div>
                                                </div>
                                                <small class="text-muted" style="font-size: 11px;">Otomatis dihitung: Tanggal Mulai + Durasi Hari.</small>
                                            </div>
                                        </div>

                                        <!-- Harga Harian (bisa diedit manual) -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="extend_harga_per_hari">Harga Sewa / Hari / Unit (Rp) <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                                    <input class="form-control font-weight-bold" name="harga_per_hari" type="number" min="0" step="1" id="extend_harga_per_hari" value="<?= esc($unitPrice) ?>" required oninput="onExtendPriceManualInput()" style="font-size: 14.5px;">
                                                </div>
                                                <small class="text-muted" id="extend_harga_hint" style="font-size: 11px;">Terisi otomatis dari Rental Prices; bisa diubah manual kalau perlu.</small>
                                            </div>
                                        </div>

                                        <!-- Kode Diskon -->
                                        <div class="col-md-12">
                                            <div class="form-group mb-1">
                                                <label for="extend_kode_diskon"><i class="feather icon-tag text-primary mr-1"></i> Kode Diskon / Voucher Perpanjangan</label>
                                                <select class="form-control select2" name="kode_diskon" id="extend_kode_diskon" onchange="updateExtendPrice()">
                                                    <option value="" data-type="" data-value="0" data-min="0" data-max="0">-- Tanpa Diskon / Pilih Voucher --</option>
                                                    <?php foreach ($active_discounts_ext as $disc): ?>
                                                        <?php
                                                            $label_val = ($disc['type'] === 'persen') 
                                                                ? number_format((float)$disc['value'], 0, ',', '.') . '%' 
                                                                : 'Rp ' . number_format((float)$disc['value'], 0, ',', '.');
                                                            $min_info = '';
                                                            if ((float)$disc['min_sewa'] > 100) {
                                                                $min_info = ' (Min. Rp ' . number_format((float)$disc['min_sewa'], 0, ',', '.') . ')';
                                                            } elseif ((float)$disc['min_sewa'] > 0) {
                                                                $min_info = ' (Min. ' . (int)$disc['min_sewa'] . ' Hari)';
                                                            }
                                                            $isExp = !empty($disc['is_expired']);
                                                            $expInfo = $isExp ? ' [Kedaluwarsa: ' . date('d/m/Y', strtotime($disc['expired_date'])) . ']' : '';
                                                        ?>
                                                        <option value="<?= esc($disc['name']) ?>" 
                                                                data-id="<?= $disc['discount_id'] ?>"
                                                                data-type="<?= esc($disc['type']) ?>" 
                                                                data-value="<?= (float)$disc['value'] ?>" 
                                                                data-min="<?= (float)$disc['min_sewa'] ?>" 
                                                                data-max="<?= (float)$disc['max_diskon'] ?>"
                                                                data-expired="<?= $isExp ? '1' : '0' ?>"
                                                                <?= $isExp ? 'disabled class="text-muted"' : '' ?>>
                                                            <?= esc($disc['name']) ?> - <?= $label_val ?><?= $min_info ?><?= $expInfo ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <small class="text-muted" style="font-size: 11px;">Pilih voucher yang tersedia atau ketik kode voucher manual jika ada.</small>
                                            </div>
                                        </div>

                                        <!-- Live Price Preview Box -->
                                        <div class="col-md-12">
                                            <div id="extend_price_preview"></div>
                                        </div>
                                    </div>

                                    <script>
                                        document.addEventListener('DOMContentLoaded', function() {
                                            const extendDaysInput = document.getElementById('extend_extend_days');
                                            const startDateInput = document.getElementById('extend_invoice_date');
                                            const dueDateInput = document.getElementById('extend_invoice_due_date');

                                            function calculateExtendedDueDate() {
                                                const days = parseInt(extendDaysInput.value) || 0;
                                                const startVal = startDateInput.value;
                                                if (startVal && days > 0) {
                                                    const parts = startVal.split('-');
                                                    let startDate;
                                                    if (parts.length === 3) {
                                                        const year = parseInt(parts[0], 10);
                                                        const month = parseInt(parts[1], 10) - 1;
                                                        const day = parseInt(parts[2], 10);
                                                        startDate = new Date(year, month, day);
                                                    } else {
                                                        startDate = new Date(startVal);
                                                    }

                                                    if (!isNaN(startDate.getTime())) {
                                                        startDate.setDate(startDate.getDate() + days);
                                                        const year = startDate.getFullYear();
                                                        const month = String(startDate.getMonth() + 1).padStart(2, '0');
                                                        const day = String(startDate.getDate()).padStart(2, '0');
                                                        dueDateInput.value = `${year}-${month}-${day}`;
                                                        return;
                                                    }
                                                }
                                                dueDateInput.value = startVal || '<?= esc($rental['invoice_due_date']) ?>';
                                            }

                                            extendDaysInput.addEventListener('input', calculateExtendedDueDate);
                                            
                                            if (typeof $ !== 'undefined') {
                                                $(startDateInput).on('change', calculateExtendedDueDate);
                                            } else {
                                                startDateInput.addEventListener('change', calculateExtendedDueDate);
                                            }
                                        });
                                    </script>
                                </div>
                            </div>

                            <!-- Card Metode Pembayaran & Potong Saldo Deposit -->
                            <?php $currentDeposit = (int)($rental['jumlah_deposit'] ?? 0); ?>
                            <div class="edit-section-card" style="border: 1px solid #cbd5e1; background: #ffffff;">
                                <div class="edit-section-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                    <h6 class="edit-section-title font-weight-bold mb-0">
                                        <i class="feather icon-credit-card text-success mr-1"></i> Metode Pembayaran Perpanjangan
                                    </h6>
                                    <span class="badge <?= $currentDeposit > 0 ? 'badge-success' : 'badge-light-secondary' ?> font-weight-bold" style="font-size: 11px;">
                                        Saldo Deposit: Rp <?= number_format($currentDeposit, 0, ',', '.') ?>
                                    </span>
                                </div>
                                <div class="edit-section-body py-3">
                                    <div class="row align-items-center mb-2">
                                        <div class="col-md-6">
                                            <div class="form-group mb-2 mb-md-0">
                                                <label for="extend_metode_pembayaran">Metode Pembayaran</label>
                                                <select class="form-control" name="metode_pembayaran" id="extend_metode_pembayaran" onchange="onExtendMetodePembayaranChange()">
                                                    <option value="">-- Belum Ditentukan / Bayar Nanti --</option>
                                                    <option value="Transfer">Transfer Bank / QRIS</option>
                                                    <option value="Cash / Tunai">Cash / Tunai</option>
                                                    <?php if ($currentDeposit > 0): ?>
                                                        <option value="Potong Deposit">Potong Deposit (Saldo: Rp <?= number_format($currentDeposit, 0, ',', '.') ?>)</option>
                                                    <?php else: ?>
                                                        <option value="Potong Deposit" disabled>Potong Deposit (Saldo Rp 0 - Tidak Tersedia)</option>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <?php if ($currentDeposit > 0): ?>
                                            <div class="custom-control custom-switch mt-2 mt-md-4">
                                                <input type="checkbox" class="custom-control-input" id="potong_deposit" name="potong_deposit" value="1" onchange="onPotongDepositToggle()">
                                                <label class="custom-control-label font-weight-bold text-dark" for="potong_deposit" style="cursor:pointer; font-size:13px;">
                                                    Potong Biaya dari Saldo Deposit (Rp <?= number_format($currentDeposit, 0, ',', '.') ?>)
                                                </label>
                                            </div>
                                            <?php else: ?>
                                            <div class="text-muted small mt-2 mt-md-4">
                                                Rental berjalan tidak memiliki saldo deposit aktif untuk dipotong.
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <?php if ($currentDeposit > 0): ?>
                                    <div id="potong_deposit_details" style="display: none; margin-top: 14px;">
                                        <!-- Real-time calculation strip -->
                                        <div class="row align-items-center mb-3 p-3 rounded" style="background: #f0fdf4; border: 1px dashed #10b981; margin-left: 0; margin-right: 0;">
                                            <div class="col-md-3 col-6 mb-2 mb-md-0 border-right">
                                                <span class="text-muted small d-block" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Deposit Semula</span>
                                                <strong class="text-dark" style="font-size: 14px;">Rp <?= number_format($currentDeposit, 0, ',', '.') ?></strong>
                                            </div>
                                            <div class="col-md-3 col-6 mb-2 mb-md-0 border-right">
                                                <span class="text-muted small d-block" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Dipotong</span>
                                                <strong class="text-danger" style="font-size: 14px;" id="deposit_cut_display">Rp 0</strong>
                                            </div>
                                            <div class="col-md-3 col-6 mb-2 mb-md-0 border-right">
                                                <span class="text-muted small d-block" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Sisa Saldo Deposit</span>
                                                <strong class="text-success" style="font-size: 15px;" id="deposit_remaining_display">Rp <?= number_format($currentDeposit, 0, ',', '.') ?></strong>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <span class="text-muted small d-block" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Sisa Tagihan Client</span>
                                                <strong class="text-primary" style="font-size: 15px;" id="bill_remaining_display">Rp 0</strong>
                                            </div>
                                        </div>

                                        <!-- WhatsApp preview & Action to notify client -->
                                        <div class="p-3 rounded" style="background: #f8fafc; border: 1px solid #cbd5e1;">
                                            <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap" style="gap: 8px;">
                                                <span class="font-weight-bold text-dark" style="font-size: 12.5px;">
                                                    <i class="fab fa-whatsapp text-success mr-1"></i> Preview Pesan Konfirmasi ke Client
                                                </span>
                                                <div class="d-flex align-items-center" style="gap: 6px;">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="copyWaExtendText()" style="font-size: 11.5px;">
                                                        <i class="feather icon-copy mr-1"></i> Salin Pesan
                                                    </button>
                                                    <a href="javascript:void(0)" id="btn_send_wa_live" target="_blank" class="btn btn-sm btn-success" style="font-size: 11.5px;">
                                                        <i class="fab fa-whatsapp mr-1"></i> Buka WhatsApp
                                                    </a>
                                                </div>
                                            </div>
                                            <textarea id="extend_wa_text" class="form-control bg-white" rows="6" readonly style="font-size: 12px; font-family: monospace; color: #1e293b; line-height: 1.5;"></textarea>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <script>
                                function onExtendMetodePembayaranChange() {
                                    var sel = document.getElementById('extend_metode_pembayaran');
                                    var chk = document.getElementById('potong_deposit');
                                    if (!sel) return;
                                    if (chk) {
                                        chk.checked = (sel.value === 'Potong Deposit');
                                    }
                                    if (!chk || !chk.checked) {
                                        var depInput = document.getElementById('extend_jumlah_deposit');
                                        if (depInput && parseInt(depInput.value || 0) === <?= $currentDeposit ?>) {
                                            depInput.value = 0;
                                        }
                                    }
                                    if (typeof updateExtendPrice === 'function') updateExtendPrice();
                                }
                                function onPotongDepositToggle() {
                                    var sel = document.getElementById('extend_metode_pembayaran');
                                    var chk = document.getElementById('potong_deposit');
                                    if (sel && chk) {
                                        sel.value = chk.checked ? 'Potong Deposit' : (sel.value === 'Potong Deposit' ? '' : sel.value);
                                    }
                                    if (chk && !chk.checked) {
                                        var depInput = document.getElementById('extend_jumlah_deposit');
                                        if (depInput) depInput.value = 0;
                                    }
                                    if (typeof updateExtendPrice === 'function') updateExtendPrice();
                                }
                            </script>

                            <!-- Card 3: Jaminan & Catatan Tambahan -->
                            <div class="edit-section-card">
                                <div class="edit-section-header">
                                    <h6 class="edit-section-title">
                                        <i class="feather icon-shield text-info"></i> Jaminan & Catatan Tambahan
                                    </h6>
                                    <span class="badge badge-light-info font-weight-bold" style="font-size: 11px;">Kelengkapan</span>
                                </div>
                                <div class="edit-section-body">
                                    <div class="row">
                                        <!-- Jaminan -->
                                        <div class="col-md-5">
                                            <div class="form-group">
                                                <label>Jaminan Perpanjangan <span class="text-danger">*</span></label>
                                                <!-- Hidden select for tipe_penyewa needed by jaminan script -->
                                                <select id="tipe_penyewa_extend" name="jenis_sewa_display" class="form-control" style="display:none;">
                                                    <option value="pribadi" <?= ($rental['jenis_sewa'] == 'pribadi') ? 'selected' : '' ?>>Pribadi</option>
                                                    <option value="perusahaan" <?= ($rental['jenis_sewa'] == 'perusahaan') ? 'selected' : '' ?>>Perusahaan</option>
                                                </select>
                                                <select name="jaminan_pribadi[]" class="form-control select2 jaminan-select" multiple id="extend_jaminan_select">
                                                    <!-- Dynamically filled by JS -->
                                                </select>
                                                <small class="text-muted" style="font-size: 11px;">Pilih jaminan perpanjangan. Deposit opsional (default Rp 0).</small>
                                            </div>
                                        </div>

                                        <!-- Opsi Skema & Jumlah Deposit (3 Opsi Standar) -->
                                        <?php
                                            $_extDepStandar = function_exists('get_rental_deposit_standar') ? (int)get_rental_deposit_standar(2) : 700000;
                                            $_extDepKtp     = function_exists('get_rental_deposit_ktp') ? (int)get_rental_deposit_ktp(2) : 2500000;
                                        ?>
                                        <div class="col-md-3" id="extend_deposit_col" style="<?= ($rental['jenis_sewa'] ?? '') === 'perusahaan' ? 'display:none;' : '' ?>">
                                            <div class="form-group mb-2">
                                                <label for="extend_skema_deposit">Opsi Skema Deposit</label>
                                                <select id="extend_skema_deposit" class="form-control form-control-sm">
                                                    <option value="tanpa_deposit4" selected>Tanpa Deposit Baru (Rp 0) + 4 Dokumen</option>
                                                    <option value="deposit_2dok">Deposit Rp <?= number_format($_extDepStandar, 0, ',', '.') ?> + 2 Dokumen</option>
                                                    <option value="ktp_deposit25">KTP + Deposit Rp <?= number_format($_extDepKtp, 0, ',', '.') ?></option>
                                                    <option value="custom">Nominal Custom</option>
                                                </select>
                                            </div>
                                            <div class="form-group mb-0">
                                                <label for="extend_jumlah_deposit">Jumlah Deposit (Rp) <small class="text-muted">(Opsional)</small></label>
                                                <input class="form-control font-weight-bold" name="jumlah_deposit" id="extend_jumlah_deposit" type="number" min="0" step="50000" value="0" placeholder="0">
                                                <small id="extend_deposit_hint" class="text-muted" style="font-size: 11px;">Default Rp 0 untuk perpanjangan sewa.</small>
                                            </div>
                                        </div>

                                        <!-- Catatan Tambahan -->
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="extend_notes">Catatan Tambahan</label>
                                                <textarea class="form-control" placeholder="Tulis catatan atau instruksi khusus untuk perpanjangan ini (opsional)..." name="notes" id="extend_notes" rows="2" style="min-height: 40px;"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons Footer -->
                            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                                <span class="text-muted small">
                                    <i class="fas fa-info-circle text-primary mr-1"></i> Data perpanjangan akan otomatis membuat invoice extend baru dan mengupdate jadwal jatuh tempo.
                                </span>
                                <div class="d-flex align-items-center" style="flex-shrink: 0;">
                                    <a href="<?= site_url('erp/rentals') ?>" class="btn btn-outline-secondary mr-2 px-3" style="font-size: 13px; white-space: nowrap;">
                                        <i class="fas fa-arrow-left mr-1"></i> Kembali
                                    </a>
                                    <button type="submit" class="btn btn-primary px-4 ladda-button" data-style="expand-right" style="font-size: 13px; height: 38px; white-space: nowrap;">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        <span class="ladda-label font-weight-bold">Proses Perpanjangan</span>
                                        <span class="ladda-spinner"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        </form>
                    </div>

                    <script>
                        $(document).ready(function() {
                            // 1. Define your options first
                            const jaminanOptions = {
                                pribadi: [
                                    <?php foreach ($jaminan_pribadi as $j): ?> {
                                            id: '<?= $j['constants_id'] ?>',
                                            text: '<?= addslashes($j['category_name']) ?>'
                                        },
                                    <?php endforeach; ?>
                                ],
                                perusahaan: [
                                    <?php foreach ($jaminan_perusahaan as $j): ?> {
                                            id: '<?= $j['constants_id'] ?>',
                                            text: '<?= addslashes($j['category_name']) ?>'
                                        },
                                    <?php endforeach; ?>
                                ]
                            };

                            // 2. Initial selected IDs from server (using string values for select2 matching)
                            const initialSelectedIds = <?= json_encode(array_map('strval', $selectedJaminanIds ?? [])) ?>;

                            function setupJaminanValidation(tipeSelectId, jaminanSelectSelector, formId, isExtend = false) {
                                const $tenantType = $(`#${tipeSelectId}`);
                                const $jaminanSelect = $(jaminanSelectSelector);
                                const $form = $(`#${formId}`);
                                const $submitBtn = $form.find('button[type="submit"]');

                                function initializeSelect2(isInitial = false) {
                                    const tenantType = $tenantType.val();
                                    let options = tenantType === 'pribadi' ? jaminanOptions.pribadi : jaminanOptions.perusahaan;
                                    const minSelection = tenantType === 'pribadi' ? 2 : 1;

                                    // Mode Extend: Deposit tetap tersedia sebagai opsi opsional, tapi TIDAK dipilih default

                                    $jaminanSelect.empty().select2({
                                        placeholder: `Pilih jaminan ${tenantType}`,
                                        data: options,
                                        minimumSelectionLength: minSelection,
                                        width: '100%',
                                        dropdownParent: $form // Ensures dropdown stays within form context
                                    });

                                    // Set dynamic name attribute so matching post parameter is sent
                                    $jaminanSelect.attr('name', tenantType === 'pribadi' ? 'jaminan_pribadi[]' : 'jaminan_perusahaan[]');

                                    // cari ID opsi Deposit (dipakai baik untuk exclude di Extend maupun lock di mode biasa)
                                    let depositId = null;
                                    options.forEach(opt => {
                                        if (opt.text.toUpperCase().indexOf('DEPOSIT') !== -1) {
                                            depositId = String(opt.id);
                                        }
                                    });

                                    if (isInitial) {
                                         let validSelections = initialSelectedIds.map(id => {
                                             const matchedOpt = options.find(opt => 
                                                 String(opt.id) === String(id) || 
                                                 String(opt.text).trim().toLowerCase() === String(id).trim().toLowerCase()
                                             );
                                             return matchedOpt ? String(matchedOpt.id) : null;
                                         }).filter(Boolean);

                                         // Mode Extend: Deposit TIDAK ikut ke-carry dari rental sebelumnya (default kosong)
                                         if (isExtend && depositId) {
                                             validSelections = validSelections.filter(id => id !== depositId);
                                         }

                                         $jaminanSelect.val(validSelections).trigger('change');
                                     }

                                      // Jaminan Deposit bebas dihapus dan diganti dokumen lain (tidak dikunci/dipaksa auto-select)
                                      $jaminanSelect.off('select2:unselecting');

                                      const EXT_DEP_STD = <?= (int)(function_exists('get_rental_deposit_standar') ? get_rental_deposit_standar(2) : 700000) ?>;
                                      const EXT_DEP_KTP = <?= (int)(function_exists('get_rental_deposit_ktp') ? get_rental_deposit_ktp(2) : 2500000) ?>;

                                      function updateExtendDepositHint(skema) {
                                          const $dHint = $('#extend_deposit_hint');
                                          if (!$dHint.length) return;
                                          if (skema === 'deposit_2dok') {
                                              $dHint.text('Standar Rp ' + EXT_DEP_STD.toLocaleString('id-ID') + ' + 2 dokumen asli.');
                                          } else if (skema === 'tanpa_deposit4') {
                                              $dHint.text('Tanpa deposit baru (Rp 0) / 4 dokumen asli.');
                                          } else if (skema === 'ktp_deposit25') {
                                              $dHint.text('Hanya KTP + deposit Rp ' + EXT_DEP_KTP.toLocaleString('id-ID') + '.');
                                          } else {
                                              $dHint.text('Nominal deposit custom.');
                                          }
                                      }

                                      function syncExtendSkemaFromInput() {
                                          const val = parseInt($('#extend_jumlah_deposit').val() || 0, 10);
                                          let skema = 'custom';
                                          if (val === 0) skema = 'tanpa_deposit4';
                                          else if (val === EXT_DEP_STD) skema = 'deposit_2dok';
                                          else if (val === EXT_DEP_KTP) skema = 'ktp_deposit25';
                                          $('#extend_skema_deposit').val(skema);
                                          updateExtendDepositHint(skema);
                                      }

                                      if (isExtend) {
                                          $('#extend_skema_deposit').off('change.skemaExt').on('change.skemaExt', function() {
                                              if ($('#potong_deposit').is(':checked')) return;
                                              const skema = $(this).val();
                                              const $depInput = $('#extend_jumlah_deposit');
                                              const depOpt = options.find(o => o.text.toUpperCase().indexOf('DEPOSIT') !== -1);
                                              const ktpOpt = options.find(o => o.text.toUpperCase().indexOf('KTP') !== -1);
                                              let vals = ($jaminanSelect.val() || []).map(String);

                                              if (skema === 'deposit_2dok') {
                                                  $depInput.val(EXT_DEP_STD);
                                                  if (depOpt && !vals.includes(String(depOpt.id))) {
                                                      vals.push(String(depOpt.id));
                                                      $jaminanSelect.val(vals).trigger('change.select2');
                                                  }
                                              } else if (skema === 'tanpa_deposit4') {
                                                  $depInput.val(0);
                                                  if (depOpt) {
                                                      vals = vals.filter(v => v !== String(depOpt.id));
                                                      $jaminanSelect.val(vals).trigger('change.select2');
                                                  }
                                              } else if (skema === 'ktp_deposit25') {
                                                  $depInput.val(EXT_DEP_KTP);
                                                  if (ktpOpt && !vals.includes(String(ktpOpt.id))) {
                                                      vals.push(String(ktpOpt.id));
                                                  }
                                                  if (depOpt && !vals.includes(String(depOpt.id))) {
                                                      vals.push(String(depOpt.id));
                                                  }
                                                  $jaminanSelect.val(vals).trigger('change.select2');
                                              }
                                              updateExtendDepositHint(skema);
                                              validateSelection();
                                          });

                                          $('#extend_jumlah_deposit').off('input.skemaExt change.skemaExt').on('input.skemaExt change.skemaExt', function() {
                                              if ($('#potong_deposit').is(':checked')) return;
                                              syncExtendSkemaFromInput();
                                              validateSelection();
                                          });

                                          $jaminanSelect.off('change.depSync').on('change.depSync', function() {
                                              if ($('#potong_deposit').is(':checked')) {
                                                  return; // Jangan override jika potong deposit aktif
                                              }
                                              let vals = $(this).val() || [];
                                              let hasDep = false;
                                              vals.forEach(function(v) {
                                                  let opt = options.find(o => String(o.id) === String(v) || String(o.text).trim().toLowerCase() === String(v).trim().toLowerCase());
                                                  if (opt && opt.text.toUpperCase().indexOf('DEPOSIT') !== -1) {
                                                      hasDep = true;
                                                  }
                                              });
                                              let $depInput = $('#extend_jumlah_deposit');
                                              if ($depInput.length) {
                                                  const curVal = parseInt($depInput.val() || 0, 10);
                                                  if (hasDep && curVal === 0) {
                                                      $depInput.val(EXT_DEP_STD);
                                                  } else if (!hasDep && curVal === EXT_DEP_STD) {
                                                      $depInput.val(0);
                                                  }
                                                  syncExtendSkemaFromInput();
                                              }
                                          });
                                      }
                                }

                                function validateSelection() {
                                    const tenantType = $tenantType.val();
                                    const isKtp25 = isExtend && ($('#extend_skema_deposit').val() === 'ktp_deposit25');
                                    const requiredMin = (tenantType === 'pribadi' && !isKtp25) ? 2 : 1;
                                    const selectedCount = $jaminanSelect.val()?.length || 0;
                                    const isValid = selectedCount >= requiredMin;
                                    const formGroup = $jaminanSelect.closest('.form-group');

                                    formGroup.toggleClass('has-error', !isValid);
                                    formGroup.find('.help-block').remove();

                                    if (!isValid) {
                                        const remaining = requiredMin - selectedCount;
                                        formGroup.append(
                                            `<small class="help-block text-danger d-block mt-1">Pilih ${remaining} jaminan lagi</small>`
                                        );
                                    }

                                    return isValid;
                                }

                                $tenantType.on('change', function() {
                                    initializeSelect2();
                                    validateSelection();
                                });

                                $jaminanSelect.on('change', validateSelection);

                                $form.on('submit', function(e) {
                                    if (!validateSelection()) {
                                        e.preventDefault();
                                        alert($tenantType.val() === 'pribadi' ?
                                            'Anda harus memilih minimal 2 jaminan pribadi' :
                                            'Anda harus memilih minimal 1 jaminan perusahaan');
                                    }
                                });

                                // Initial setup for this form
                                initializeSelect2(true);
                                // Jangan validasi saat load — hanya saat submit
                            }

                            // Setup for Extend Form
                            setupJaminanValidation('tipe_penyewa_extend', '#extend_rental_form .jaminan-select', 'extend_rental_form', true);

                            // Setup Select2 for Extend Kode Diskon (searchable + manual typing)
                            if ($.fn.select2) {
                                $('#extend_kode_diskon').select2({
                                    placeholder: '-- Tanpa Diskon / Pilih Voucher --',
                                    allowClear: true,
                                    width: '100%',
                                    tags: true,
                                    dropdownParent: $('#extend_rental_form'),
                                    createTag: function (params) {
                                        var term = $.trim(params.term);
                                        if (term === '') return null;
                                        return {
                                            id: term,
                                            text: term + ' (Ketik Manual)',
                                            newTag: true
                                        };
                                    }
                                }).on('change', function() {
                                    updateExtendPrice();
                                });
                            }
                        });
                    </script>

                    <div class="tab-pane fade" id="pills-discussion" role="tabpanel" aria-labelledby="pills-discussion-tab">
                        <div class="card-body task-comment">
                            <ul class="media-list p-0">
                            </ul>
                            <form action="https://istanakomputer.com/HRIS/erp/tasks/add_discussion" name="add_discussion" id="add_discussion" autocomplete="off" method="post" accept-charset="utf-8">
                                <input type="hidden" name="csrf_token" value="64ae142b91487a756f8dd7b291711640">
                                <input type="hidden" name="token" value="G5GVfJt-UiAVDgGfWiYufzFRwqaMVWiBnAX5a0UWzyM">
                                <div class="input-group mb-3">
                                    <table cellspacing="0" cellpadding="0" class="k-widget k-editor k-editor-widget k-resizable" role="presentation" data-role="resizable">
                                        <tbody>
                                            <tr role="presentation">
                                                <td class="k-editor-toolbar-wrap" role="presentation">
                                                    <ul class="k-toolbar k-editor-toolbar k-toolbar-resizable" role="toolbar" data-role="editortoolbar">
                                                        <li class="k-tool-group" role="presentation"><span class="k-editor-dropdown k-group-start k-group-end"><span title="Format" class="k-widget k-dropdown k-editor-widget" unselectable="on" role="listbox" aria-haspopup="listbox" aria-expanded="false" tabindex="0" aria-owns="f9d77b89-830b-4ea8-9991-ead6c9aeca9a_listbox" aria-controls="f9d77b89-830b-4ea8-9991-ead6c9aeca9a_listbox" aria-label="Format" aria-live="polite" aria-disabled="false" aria-readonly="false" aria-busy="false" style="width: 112px;" aria-activedescendant="d4e4c32f-77b7-46f6-abb4-f680473547a0"><span unselectable="on" class="k-dropdown-wrap k-state-default"><span id="d4e4c32f-77b7-46f6-abb4-f680473547a0" unselectable="on" role="option" aria-selected="true" class="k-input">Format</span><span unselectable="on" class="k-select" aria-label="select"><span class="k-icon k-i-arrow-60-down" unselectable="on"></span></span></span><select title="Format" aria-label="Format" class="k-formatting k-decorated" data-role="selectbox" unselectable="on" style="width: 112px; display: none;">
                                                                        <option value="p">Paragraph</option>
                                                                        <option value="blockquote">Quotation</option>
                                                                        <option value="h1">Heading 1</option>
                                                                        <option value="h2">Heading 2</option>
                                                                        <option value="h3">Heading 3</option>
                                                                        <option value="h4">Heading 4</option>
                                                                        <option value="h5">Heading 5</option>
                                                                        <option value="h6">Heading 6</option>
                                                                    </select></span></span></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start" title="Bold" aria-label="Bold" unselectable="on" aria-pressed="false"><span class="k-icon k-i-bold"></span><span class="k-tool-text k-button-text">Bold</span></button><button tabindex="0" role="button" class="k-button k-tool" title="Italic" aria-label="Italic" unselectable="on" aria-pressed="false"><span class="k-icon k-i-italic"></span><span class="k-tool-text k-button-text">Italic</span></button><button tabindex="0" role="button" class="k-button k-tool k-group-end" title="Underline" aria-label="Underline" unselectable="on" aria-pressed="false"><span class="k-icon k-i-underline"></span><span class="k-tool-text k-button-text">Underline</span></button></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start" title="Align text left" aria-label="Align text left" unselectable="on" aria-pressed="false"><span class="k-icon k-i-align-left"></span><span class="k-tool-text k-button-text">Justify Left</span></button><button tabindex="0" role="button" class="k-button k-tool" title="Center text" aria-label="Center text" unselectable="on" aria-pressed="false"><span class="k-icon k-i-align-center"></span><span class="k-tool-text k-button-text">Justify Center</span></button><button tabindex="0" role="button" class="k-button k-tool k-group-end" title="Align text right" aria-label="Align text right" unselectable="on" aria-pressed="false"><span class="k-icon k-i-align-right"></span><span class="k-tool-text k-button-text">Justify Right</span></button></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start" title="Copy format" aria-label="Copy format" unselectable="on"><span class="k-icon k-i-copy-format"></span><span class="k-tool-text k-button-text">Copy format</span></button><button tabindex="0" role="button" class="k-button k-tool k-group-end" title="Apply format" aria-label="Apply format" unselectable="on"><span class="k-icon k-i-apply-format"></span><span class="k-tool-text k-button-text">Apply format</span></button></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start" title="Insert unordered list" aria-label="Insert unordered list" unselectable="on" aria-pressed="false"><span class="k-icon k-i-list-unordered"></span><span class="k-tool-text k-button-text">Insert unordered list</span></button><button tabindex="0" role="button" class="k-button k-tool" title="Insert ordered list" aria-label="Insert ordered list" unselectable="on" aria-pressed="false"><span class="k-icon k-i-list-ordered"></span><span class="k-tool-text k-button-text">Insert ordered list</span></button><button tabindex="0" role="button" class="k-button k-tool" title="Indent" aria-label="Indent" unselectable="on"><span class="k-icon k-i-indent-increase"></span><span class="k-tool-text k-button-text">Indent</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-end" title="Outdent" aria-label="Outdent" unselectable="on"><span class="k-icon k-i-indent-decrease"></span><span class="k-tool-text k-button-text">Outdent</span></button></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start" title="Insert hyperlink" aria-label="Insert hyperlink" unselectable="on"><span class="k-icon k-i-link-horizontal"></span><span class="k-tool-text k-button-text">Create Link</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Remove hyperlink" aria-label="Remove hyperlink" unselectable="on"><span class="k-icon k-i-unlink-horizontal"></span><span class="k-tool-text k-button-text">Remove Link</span></button><button tabindex="0" role="button" class="k-button k-tool k-group-end" title="Insert image" aria-label="Insert image" unselectable="on"><span class="k-icon k-i-image"></span><span class="k-tool-text k-button-text">Insert Image</span></button></li>
                                                        <li class="k-tool-group k-button-group k-hidden k-state-disabled" role="presentation" style=""><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-start k-group-end" title="Table Wizard" aria-label="Table Wizard" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-properties"></span><span class="k-tool-text k-button-text">Table Wizard</span></button></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start k-group-end" data-popup="" title="Create a table" aria-label="Create a table" unselectable="on"><span class="k-icon k-i-table-insert"></span><span class="k-tool-text k-button-text">Create table</span></button></li>
                                                        <li class="k-tool-group k-button-group k-hidden k-state-disabled" role="presentation" style=""><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-start" title="Add column on the left" aria-label="Add column on the left" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-column-insert-left"></span><span class="k-tool-text k-button-text">Add column on the left</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Add column on the right" aria-label="Add column on the right" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-column-insert-right"></span><span class="k-tool-text k-button-text">Add column on the right</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Add row above" aria-label="Add row above" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-row-insert-above"></span><span class="k-tool-text k-button-text">Add row above</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Add row below" aria-label="Add row below" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-row-insert-below"></span><span class="k-tool-text k-button-text">Add row below</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Delete row" aria-label="Delete row" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-row-delete"></span><span class="k-tool-text k-button-text">Delete row</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-end" title="Delete column" aria-label="Delete column" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-column-delete"></span><span class="k-tool-text k-button-text">Delete column</span></button></li>
                                                        <li class="k-tool-group k-button-group k-hidden k-state-disabled" role="presentation" style=""><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-start" title="Merge cells horizontally" aria-label="Merge cells horizontally" unselectable="on" disabled="disabled"><span class="k-icon k-i-cells-merge-horizontally"></span><span class="k-tool-text k-button-text">Merge Cell Right</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Merge cells vertically" aria-label="Merge cells vertically" unselectable="on" disabled="disabled"><span class="k-icon k-i-cells-merge-vertically"></span><span class="k-tool-text k-button-text">Merge Cell Down</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Split cells horizontally" aria-label="Split cells horizontally" unselectable="on" disabled="disabled"><span class="k-icon k-i-cell-split-horizontally"></span><span class="k-tool-text k-button-text">Split Cell</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-end" title="Split cells vertically" aria-label="Split cells vertically" unselectable="on" disabled="disabled"><span class="k-icon k-i-cell-split-vertically"></span><span class="k-tool-text k-button-text">Split Cell</span></button></li>
                                                        <li class="k-tool-group k-button-group k-hidden k-state-disabled" role="presentation" style=""><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-start" title="Table Align Left" aria-label="Table Align Left" unselectable="on" disabled="disabled" aria-pressed="false"><span class="k-icon k-i-table-position-left"></span><span class="k-tool-text k-button-text">Table Align Left</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Table Align Center" aria-label="Table Align Center" unselectable="on" disabled="disabled" aria-pressed="false"><span class="k-icon k-i-table-position-center"></span><span class="k-tool-text k-button-text">Table Align Center</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-end" title="Table Align Right" aria-label="Table Align Right" unselectable="on" disabled="disabled" aria-pressed="false"><span class="k-icon k-i-table-position-right"></span><span class="k-tool-text k-button-text">Table Align Left</span></button></li>
                                                        <li class="k-overflow-tools" style="visibility: hidden;"><button tabindex="0" role="button" class="k-button k-tool k-overflow-anchor" data-popup="" title="More tools" aria-label="More tools" aria-haspopup="true" aria-expanded="false"><span class="k-icon k-i-more-vertical"></span></button></li>
                                                    </ul>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="k-editable-area"><iframe title="Editable area. Press F10 for toolbar." frameborder="0" class="k-content" tabindex="0" src=""></iframe><textarea class="form-control editor k-content k-raw-content" name="description" data-role="editor" autocomplete="off" style="display: none;">Enter a discussion message...</textarea>
                                                    <div class="k-resize-handle" data-role="draggable"><span class="k-icon k-i-arrow-45-down-right"></span></div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="card-footer text-right">
                                    <button type="submit" class="btn btn-primary ladda-button" data-style="expand-right"><span class="ladda-label">
                                            Add </span><span class="ladda-spinner"></span></button>
                                </div>
                                <div style="display:none"><label>Bot Will Fill This Field</label><input type="text" name="ciapp_check" value=""></div>
                                <?= form_close() ?>

                        </div>
                    </div>
                    <div class="tab-pane fade" id="pills-notes" role="tabpanel" aria-labelledby="pills-notes-tab">
                        <div class="card-body task-comment">
                            <ul class="media-list p-0">
                            </ul>
                            <form action="https://istanakomputer.com/HRIS/erp/tasks/add_note" name="add_note" id="add_note" autocomplete="off" method="post" accept-charset="utf-8">
                                <input type="hidden" name="csrf_token" value="64ae142b91487a756f8dd7b291711640">
                                <input type="hidden" name="token" value="G5GVfJt-UiAVDgGfWiYufzFRwqaMVWiBnAX5a0UWzyM">
                                <div class="input-group mb-3">
                                    <input type="text" name="description" class="form-control" placeholder="Post a Note...">
                                    <div class="input-group-append">
                                        <button class="btn waves-effect waves-light btn-primary btn-icon ladda-button" type="submit" data-style="expand-right"><span class="ladda-label"><i class="fa fa-plus"></i></span><span class="ladda-spinner"></span></button>
                                    </div>
                                </div>
                                <div style="display:none"><label>Bot Will Fill This Field</label><input type="text" name="ciapp_check" value=""></div>
                            </form>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="pills-files" role="tabpanel" aria-labelledby="pills-files-tab">
                        <div class="card-body">
                            <div class="list-group list-group-flush list-pills border-bottom">
                            </div>
                            <form action="https://istanakomputer.com/HRIS/erp/tasks/add_attachment" name="add_attachment" id="add_attachment" autocomplete="off" method="post" accept-charset="utf-8">
                                <input type="hidden" name="csrf_token" value="64ae142b91487a756f8dd7b291711640">
                                <input type="hidden" name="token" value="G5GVfJt-UiAVDgGfWiYufzFRwqaMVWiBnAX5a0UWzyM">
                                <div class="bg-white">
                                    <div class="row mt-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="task_name">Title <span class="text-danger">*</span></label>
                                                <input class="form-control" placeholder="Title" name="file_name" type="text" value="">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <fieldset class="form-group">
                                                    <label for="logo">Attachment <span class="text-danger">*</span></label>
                                                    <input type="file" class="form-control-file" id="attachment_file" name="attachment_file">
                                                    <small>
                                                        Upload files only: gif,png,jpg,jpeg </small>
                                                </fieldset>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-footer text-right">
                            <button type="submit" class="btn btn-primary ladda-button" data-style="expand-right"><span class="ladda-label">
                                    Add File </span><span class="ladda-spinner"></span></button>
                        </div>
                        <div style="display:none"><label>Bot Will Fill This Field</label><input type="text" name="ciapp_check" value=""></div>
                    </div>

                    <!-- ═══ TAB HUTANG ═══════════════════════════════════════ -->
                    <div class="tab-pane fade" id="pills-hutang" role="tabpanel">
                        <div class="card-body p-0">
                            <?php
                            echo view('erp/debt/tab_hutang', [
                                'rental'       => $rental,
                                'debt'         => $_debt,
                                'installments' => $_installments,
                                '_isComp'      => $_isComp,
                                '_userType'    => $user_info['user_type'] ?? '',
                            ]);
                            ?>
                        </div>
                    </div>
                    <!-- ═══ END TAB HUTANG ══════════════════════════════════ -->

                    <!-- ═══ TAB TAGIHAN BULANAN ═════════════════════════════ -->
                    <?php if (!empty($_billings)): ?>
                    <div class="tab-pane fade" id="pills-tagihan" role="tabpanel">
                        <div class="card-body p-0">
                            <?php
                            echo view('erp/rent_plan/tab_tagihan', [
                                'rental'    => $rental,
                                'billings'  => $_billings,
                                'canManage' => !empty($_canPerjanjian),
                            ]);
                            ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <!-- ═══ END TAB TAGIHAN BULANAN ═════════════════════════ -->

                </div>
            </div>
        </div>
    </div>
    <script>
        $(document).ready(function() {

            // Status disimpan otomatis via autoSaveSg()

            // Restore tab hutang jika redirect dari aksi hutang
            var urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('tab') === 'hutang') {
                $('a[href="#pills-hutang"]').tab('show');
                // Bersihkan query string tanpa reload
                history.replaceState(null, null, window.location.pathname);
            }
            if (urlParams.get('tab') === 'tagihan') {
                $('a[href="#pills-tagihan"]').tab('show');
                history.replaceState(null, null, window.location.pathname);
            }

        });
    </script>

    <!-- Modal Foto Pengembalian Client (Step 1) -->
    <?php if ($_canFotoPengembalian): ?>
    <div class="modal fade" id="modalFotoPengembalian" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius:12px;overflow:hidden;">
                <div class="modal-header" style="background:#fd7e14;border:none;padding:14px 20px;">
                    <h5 class="modal-title" style="color:#fff;font-weight:700;">
                        <i class="feather icon-camera mr-2"></i>Foto Pengembalian Client
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8;"><span>&times;</span></button>
                </div>
                <form id="formFotoPengembalian" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="modal-body p-4">
                        <div class="text-center mb-3">
                            <p class="text-muted small">Ambil foto client bersama laptop yang dikembalikan sebagai bukti fisik.</p>
                        </div>
                        
                        <div class="row text-center mb-3">
                            <div class="col-6">
                                <label class="btn btn-outline-warning btn-block py-3" style="cursor:pointer; border-radius:10px;">
                                    <i class="feather icon-camera d-block mb-1" style="font-size: 20px;"></i>
                                    <span>Gunakan Kamera</span>
                                    <input type="file" name="foto_pengembalian_client" id="btnCaptureClient" accept="image/*" capture="environment" style="display:none;" onchange="previewFoto(this, 'previewClientContainer', 'previewClientImg')">
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="btn btn-outline-secondary btn-block py-3" style="cursor:pointer; border-radius:10px;">
                                    <i class="feather icon-image d-block mb-1" style="font-size: 20px;"></i>
                                    <span>Pilih dari Galeri</span>
                                    <input type="file" name="foto_pengembalian_client" id="btnUploadClient" accept="image/*" style="display:none;" onchange="previewFoto(this, 'previewClientContainer', 'previewClientImg')">
                                </label>
                            </div>
                        </div>

                        <div id="previewClientContainer" class="text-center p-2" style="display:none; border:2px dashed #fd7e14; border-radius:10px; background:#fffbf0;">
                            <img id="previewClientImg" src="#" alt="Preview" style="max-width:100%; max-height:220px; object-fit:contain; border-radius:6px; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
                            <div class="mt-2">
                                <small id="clientFileName" class="text-muted d-block"></small>
                                <button type="button" class="btn btn-sm btn-link text-danger mt-1" onclick="clearPreview('btnCaptureClient', 'btnUploadClient', 'previewClientContainer', 'previewClientImg', 'clientFileName')">Hapus Foto</button>
                            </div>
                        </div>

                        <div class="alert alert-info mt-3 mb-0" style="border-left: 4px solid #fd7e14; background: #fff8f0; color: #b45309; border-radius: 6px;">
                            <i class="feather icon-info mr-1"></i> Setelah diupload, status sewa laptop ini akan otomatis berubah menjadi <strong>Pengembalian</strong>.
                        </div>
                    </div>
                    <div class="modal-footer" style="background:#f8fafc; border-top:1px solid #e2e8f0;">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" id="btnSubmitClient" class="btn btn-warning text-white" disabled><i class="feather icon-upload mr-1"></i> Upload & Konfirmasi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal Foto Tiba Gudang (Step 2) -->
    <?php if ($_canFotoPengembalian): ?>
    <div class="modal fade" id="modalFotoGudang" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius:12px;overflow:hidden;">
                <div class="modal-header" style="background:#17a2b8;border:none;padding:14px 20px;">
                    <h5 class="modal-title" style="color:#fff;font-weight:700;">
                        <i class="feather icon-package mr-2"></i>Foto Tiba Gudang
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8;"><span>&times;</span></button>
                </div>
                <form id="formFotoGudang" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="modal-body p-4">
                        <div class="text-center mb-3">
                            <p class="text-muted small">Ambil foto laptop saat sudah sampai dan diterima di gudang sebagai bukti akhir.</p>
                        </div>
                        
                        <div class="row text-center mb-3">
                            <div class="col-6">
                                <label class="btn btn-outline-info btn-block py-3" style="cursor:pointer; border-radius:10px;">
                                    <i class="feather icon-camera d-block mb-1" style="font-size: 20px;"></i>
                                    <span>Gunakan Kamera</span>
                                    <input type="file" name="foto_tiba_gudang" id="btnCaptureGudang" accept="image/*" capture="environment" style="display:none;" onchange="previewFoto(this, 'previewGudangContainer', 'previewGudangImg')">
                                </label>
                            </div>
                            <div class="col-6">
                                <label class="btn btn-outline-secondary btn-block py-3" style="cursor:pointer; border-radius:10px;">
                                    <i class="feather icon-image d-block mb-1" style="font-size: 20px;"></i>
                                    <span>Pilih dari Galeri</span>
                                    <input type="file" name="foto_tiba_gudang" id="btnUploadGudang" accept="image/*" style="display:none;" onchange="previewFoto(this, 'previewGudangContainer', 'previewGudangImg')">
                                </label>
                            </div>
                        </div>

                        <div id="previewGudangContainer" class="text-center p-2" style="display:none; border:2px dashed #17a2b8; border-radius:10px; background:#f0fcfd;">
                            <img id="previewGudangImg" src="#" alt="Preview" style="max-width:100%; max-height:220px; object-fit:contain; border-radius:6px; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
                            <div class="mt-2">
                                <small id="gudangFileName" class="text-muted d-block"></small>
                                <button type="button" class="btn btn-sm btn-link text-danger mt-1" onclick="clearPreview('btnCaptureGudang', 'btnUploadGudang', 'previewGudangContainer', 'previewGudangImg', 'gudangFileName')">Hapus Foto</button>
                            </div>
                        </div>

                        <div class="alert alert-info mt-3 mb-0" style="border-left: 4px solid #17a2b8; background: #f0fafc; color: #0891b2; border-radius: 6px;">
                            <i class="feather icon-info mr-1"></i> Setelah diupload, status sewa laptop ini akan berubah menjadi <strong>Selesai</strong>.
                        </div>
                    </div>
                    <div class="modal-footer" style="background:#f8fafc; border-top:1px solid #e2e8f0;">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" id="btnSubmitGudang" class="btn btn-info" disabled><i class="feather icon-check mr-1"></i> Konfirmasi Selesai</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function previewFoto(input, containerId, imgId) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#' + imgId).attr('src', e.target.result);
                    $('#' + containerId).show();
                    
                    if (containerId === 'previewClientContainer') {
                        $('#btnSubmitClient').prop('disabled', false);
                        if (input.id === 'btnCaptureClient') {
                            document.getElementById('btnUploadClient').value = "";
                            $('#clientFileName').text("Kamera: " + input.files[0].name);
                        } else {
                            document.getElementById('btnCaptureClient').value = "";
                            $('#clientFileName').text("Galeri: " + input.files[0].name);
                        }
                    } else if (containerId === 'previewGudangContainer') {
                        $('#btnSubmitGudang').prop('disabled', false);
                        if (input.id === 'btnCaptureGudang') {
                            document.getElementById('btnUploadGudang').value = "";
                            $('#gudangFileName').text("Kamera: " + input.files[0].name);
                        } else {
                            document.getElementById('btnCaptureGudang').value = "";
                            $('#gudangFileName').text("Galeri: " + input.files[0].name);
                        }
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function clearPreview(captureId, uploadId, containerId, imgId, nameId) {
            document.getElementById(captureId).value = "";
            document.getElementById(uploadId).value = "";
            $('#' + imgId).attr('src', '#');
            $('#' + containerId).hide();
            $('#' + nameId).text("");
            
            if (containerId === 'previewClientContainer') {
                $('#btnSubmitClient').prop('disabled', true);
            } else {
                $('#btnSubmitGudang').prop('disabled', true);
            }
        }

        $(document).ready(function() {
            $('#formFotoPengembalian').on('submit', function(e) {
                e.preventDefault();
                var btn = $('#btnSubmitClient');
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengupload...');
                
                var formData = new FormData(this);
                var fileCapture = document.getElementById('btnCaptureClient').files[0];
                var fileUpload = document.getElementById('btnUploadClient').files[0];
                var fileToSend = fileCapture || fileUpload;
                
                if (!fileToSend) {
                    toastr.error('Silakan pilih atau ambil foto terlebih dahulu.');
                    btn.prop('disabled', false).html('<i class="feather icon-upload mr-1"></i> Upload & Konfirmasi');
                    return;
                }
                
                formData.delete('foto_pengembalian_client');
                formData.append('foto_pengembalian_client', fileToSend);

                $.ajax({
                    url: '<?= site_url("erp/rentals/upload-foto-pengembalian/" . $rental["rental_id"]) ?>',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(res) {
                        if (res.success) {
                            toastr.success(res.message);
                            setTimeout(function() {
                                window.location.reload();
                            }, 1500);
                        } else {
                            toastr.error(res.message || 'Terjadi kesalahan.');
                            btn.prop('disabled', false).html('<i class="feather icon-upload mr-1"></i> Upload & Konfirmasi');
                        }
                    },
                    error: function() {
                        toastr.error('Koneksi server gagal.');
                        btn.prop('disabled', false).html('<i class="feather icon-upload mr-1"></i> Upload & Konfirmasi');
                    }
                });
            });

            $('#formFotoGudang').on('submit', function(e) {
                e.preventDefault();
                var btn = $('#btnSubmitGudang');
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengupload...');
                
                var formData = new FormData(this);
                var fileCapture = document.getElementById('btnCaptureGudang').files[0];
                var fileUpload = document.getElementById('btnUploadGudang').files[0];
                var fileToSend = fileCapture || fileUpload;
                
                if (!fileToSend) {
                    toastr.error('Silakan pilih atau ambil foto terlebih dahulu.');
                    btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> Konfirmasi Selesai');
                    return;
                }
                
                formData.delete('foto_tiba_gudang');
                formData.append('foto_tiba_gudang', fileToSend);

                $.ajax({
                    url: '<?= site_url("erp/rentals/upload-foto-gudang/" . $rental["rental_id"]) ?>',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(res) {
                        if (res.success) {
                            toastr.success(res.message);
                            setTimeout(function() {
                                window.location.reload();
                            }, 1500);
                        } else {
                            toastr.error(res.message || 'Terjadi kesalahan.');
                            btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> Konfirmasi Selesai');
                        }
                    },
                    error: function() {
                        toastr.error('Koneksi server gagal.');
                        btn.prop('disabled', false).html('<i class="feather icon-check mr-1"></i> Konfirmasi Selesai');
                    }
                });
            });
        });
    </script>

    <!-- ── Modal Edit Dokumen ─────────────────────────────────────── -->
    <div class="modal fade" id="editDokumenModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" style="border-radius:12px;overflow:hidden;">
                <div class="modal-header" style="background:#1e293b;border:none;padding:14px 20px;">
                    <h5 class="modal-title" style="color:#fff;font-weight:700;">
                        <i class="feather icon-edit mr-2"></i>Edit Dokumen
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8;"><span>&times;</span></button>
                </div>
                <div class="modal-body p-4">
                    <form action="<?= site_url('erp/rentals/update_documents/' . $rental['rental_id']) ?>" method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label><strong>KTP</strong></label>
                                    <?php if (!empty($rental['file_ktp'])): ?>
                                        <div class="mb-2"><small class="text-muted">File saat ini: <?= esc($rental['file_ktp']) ?></small></div>
                                    <?php endif; ?>
                                    <div class="custom-file">
                                        <input type="file" name="file_ktp" class="custom-file-input" id="editFileKtp" accept="image/*,application/pdf">
                                        <label class="custom-file-label" for="editFileKtp">Pilih file baru...</label>
                                    </div>
                                </div>
                            </div>

                            <?php if (($rental['jenis_sewa'] ?? '') === 'perusahaan'): ?>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label><strong>NPWP</strong></label>
                                        <?php if (!empty($rental['file_npwp'])): ?>
                                            <div class="mb-2"><small class="text-muted">File saat ini: <?= esc($rental['file_npwp']) ?></small></div>
                                        <?php endif; ?>
                                        <div class="custom-file">
                                            <input type="file" name="file_npwp" class="custom-file-input" id="editFileNpwp" accept="image/*,application/pdf">
                                            <label class="custom-file-label" for="editFileNpwp">Pilih file baru...</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label><strong>PO</strong></label>
                                        <?php if (!empty($rental['file_po'])): ?>
                                            <div class="mb-2"><small class="text-muted">File saat ini: <?= esc($rental['file_po']) ?></small></div>
                                        <?php endif; ?>
                                        <div class="custom-file">
                                            <input type="file" name="file_po" class="custom-file-input" id="editFilePo" accept="image/*,application/pdf">
                                            <label class="custom-file-label" for="editFilePo">Pilih file baru...</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label><strong>Domisili</strong></label>
                                        <?php if (!empty($rental['domisili'])): ?>
                                            <div class="mb-2"><small class="text-muted">File saat ini: <?= esc($rental['domisili']) ?></small></div>
                                        <?php endif; ?>
                                        <div class="custom-file">
                                            <input type="file" name="file_domisili" class="custom-file-input" id="editFileDomisili" accept="image/*,application/pdf">
                                            <label class="custom-file-label" for="editFileDomisili">Pilih file baru...</label>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <h6 class="mt-4 mb-3 border-bottom pb-2" style="font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;">
                            <i class="feather icon-camera mr-1"></i> Foto Jaminan
                        </h6>
                        <div class="row">
                            <?php
                            // jaminanNames berisi [Nama Jaminan 1, Nama Jaminan 2, ...]
                            // Kita ambil maksimal 4 untuk slot foto_jaminan1, 2, 3, 4
                            foreach ($jaminanNames as $index => $name):
                                if ($index >= 4) break;
                                if (stripos($name, 'deposit') !== false) {
                                    continue;
                                }
                                $jNum = $index + 1;
                                $colFoto = "foto_jaminan$jNum";
                                $existing = $rental[$colFoto] ?? '';
                            ?>
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="form-group">
                                        <label><strong>Jaminan <?= $jNum ?>: <?= esc($name) ?></strong></label>
                                        <?php if ($existing): ?>
                                            <div class="mb-2"><small class="text-success">Sudah ada (<?= esc($existing) ?>)</small></div>
                                        <?php endif; ?>
                                        <div class="custom-file">
                                            <input type="file" name="<?= $colFoto ?>" class="custom-file-input" id="editJaminan<?= $jNum ?>" accept="image/*">
                                            <label class="custom-file-label" for="editJaminan<?= $jNum ?>"><?= $existing ? 'Ganti file...' : 'Pilih file...' ?></label>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (($rental['jenis_sewa'] ?? '') !== 'perusahaan'): ?>
                        <!-- Rekening Pengembalian Deposit -->
                        <div class="card mt-3" style="border-left:4px solid #6C3CE1;">
                            <div class="card-body py-3">
                                <h6 class="font-weight-bold mb-3">🏦 Rekening Pengembalian Deposit</h6>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Nama Bank</label>
                                            <select name="nama_bank" class="form-control">
                                                <option value="">-- Pilih Bank --</option>
                                                <?php foreach (['BCA','BNI','BRI','Mandiri','CIMB Niaga','Danamon','Permata','BTN','Maybank','OCBC NISP','Bank Jago','Jenius (BTPN)','GoPay','OVO','Dana','ShopeePay'] as $bank): ?>
                                                <option value="<?= $bank ?>" <?= ($rental['nama_bank'] ?? '') === $bank ? 'selected' : '' ?>><?= $bank ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Jumlah Deposit (Rp)</label>
                                            <input type="number" name="jumlah_deposit" class="form-control" value="<?= esc($rental['jumlah_deposit'] ?? 700000) ?>" min="0" step="50000">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Nomor Rekening</label>
                                            <input type="text" name="nomor_rekening" class="form-control" value="<?= esc($rental['nomor_rekening'] ?? '') ?>" placeholder="Nomor rekening">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Nama Pemilik Rekening</label>
                                            <input type="text" name="nama_rekening" class="form-control" value="<?= esc($rental['nama_rekening'] ?? '') ?>" placeholder="Sesuai nama di rekening">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <p class="text-muted small">* Kosongkan field jika tidak ingin mengubah file tersebut.</p>
                        <div class="text-right">
                            <button type="button" class="btn btn-secondary mr-2" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary"><i class="feather icon-save mr-1"></i> Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('#editDokumenModal .custom-file-input').forEach(function(input) {
            input.addEventListener('change', function() {
                var label = this.nextElementSibling;
                if (this.files && this.files[0]) {
                    if (this.files[0].size > 5 * 1024 * 1024) {
                        alert('Ukuran file "' + this.files[0].name + '" melebihi batas maksimum 5MB!');
                        this.value = '';
                        if (label) label.innerText = 'Pilih file baru...';
                        return;
                    }
                    if (label) label.innerText = this.files[0].name;
                } else {
                    if (label) label.innerText = 'Pilih file baru...';
                }
            });
        });
    </script>

    <!-- ── Modal Doc Viewer ────────────────────────────────────────── -->
    <div class="modal fade" id="docViewerModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 100000;">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius:12px;overflow:hidden;background:#1e293b;border:none;">
                <div class="modal-header" style="border:none;padding:12px 20px;">
                    <h5 class="modal-title" id="docViewerTitle" style="color:#fff;font-weight:700;">Lihat Dokumen</h5>
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8;outline:none;">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body p-0" style="background:#f8fafc;min-height:70vh;display:flex;align-items:center;justify-content:center;">
                    <div id="docViewerContent" style="width:100%;height:80vh;">
                        <!-- Content will be injected by JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function viewDocument(src, title, isFrame) {
            var titleEl = document.getElementById('docViewerTitle');
            var contentEl = document.getElementById('docViewerContent');

            titleEl.innerText = 'Lihat Dokumen: ' + title;

            if (isFrame) {
                contentEl.innerHTML = '<iframe src="' + src + '" style="width:100%;height:100%;border:none;" allow="autoplay"></iframe>';
            } else {
                contentEl.innerHTML = '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;padding:20px;overflow:auto;">' +
                    '<img src="' + src + '" style="max-width:100%;max-height:100%;object-fit:contain;box-shadow:0 10px 25px rgba(0,0,0,0.1); border-radius:4px;">' +
                    '</div>';
            }

            $('#docViewerModal').modal('show');
        }

        // Clear content when modal hidden
        $('#docViewerModal').on('hidden.bs.modal', function() {
            document.getElementById('docViewerContent').innerHTML = '';
        });

        function toggleDokumen(btn) {
            var panel = document.getElementById('inline-dokumen');
            if (panel) {
                if (panel.style.display === 'none' || panel.style.display === '') {
                    panel.style.display = 'block';
                    setTimeout(function() {
                        panel.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }, 100);
                    if (btn) {
                        btn.classList.add('active');
                        btn.style.background = '#4680ff';
                        btn.style.color = '#fff';
                    }
                } else {
                    panel.style.display = 'none';
                    if (btn) {
                        btn.classList.remove('active');
                        btn.style.background = '';
                        btn.style.color = '';
                    }
                }
            }
        }

        function openKtpModal() {
            var ktpEl = document.getElementById('ktpModal');
            if (ktpEl) {
                if (typeof $ !== 'undefined' && $.fn.modal) {
                    $(ktpEl).modal('show');
                } else {
                    ktpEl.style.display = 'block';
                    ktpEl.classList.add('show');
                    document.body.classList.add('modal-open');
                }
            }
        }

        function ktpLightbox(src) {
            viewDocument(src, 'Identitas', false);
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                $('#docViewerModal').modal('hide');
            }
        });

        function confirmDeleteRental(rentalId, invoiceNumber) {
            if (!confirm('Hapus data rental ' + invoiceNumber + '?\n\nSemua data akan dihapus permanen. Lanjutkan?')) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '<?= site_url("erp/rentals/delete") ?>/' + rentalId;
            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '<?= csrf_token() ?>';
            csrf.value = '<?= csrf_hash() ?>';
            form.appendChild(csrf);
            document.body.appendChild(form);
            fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form)
            })
            .then(r => r.json())
            .then(data => {
                document.body.removeChild(form);
                if (data.success) {
                    toastr.success('Data rental berhasil dihapus');
                    setTimeout(() => { window.location.href = '<?= site_url("erp/rentals-list") ?>'; }, 1500);
                } else {
                    toastr.error('Gagal: ' + (data.message || 'Terjadi kesalahan'));
                }
            })
            .catch(err => { toastr.error('Gagal: ' + err.message); });
        }

        function showDepositPanel() {
            const panel = document.getElementById('deposit-panel');
            panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
            if (panel.style.display === 'block') {
                panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        function kembalikanDeposit(rentalId, namaPenyewa) {
            fetch('<?= site_url("erp/rentals/return-deposit") ?>/' + rentalId, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    toastr.success('Deposit berhasil dicatat sebagai dikembalikan.');
                    document.getElementById('deposit-panel').style.display = 'none';
                } else {
                    toastr.error('Gagal: ' + (d.message || 'Terjadi kesalahan'));
                }
            })
            .catch(() => toastr.error('Gagal, coba lagi.'));
        }

        function saveToGoogleContacts(rentalId) {
            const btn = document.getElementById('btn-save-contact');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan...';
            }

            fetch('<?= site_url("erp/google-contacts/save-contact") ?>/' + rentalId, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json())
            .then(res => {
                if (res.status) {
                    toastr.success(res.message || 'Kontak berhasil disimpan ke Google Bisnis!');
                    const wrap = document.getElementById('google-contact-status-wrap');
                    if (wrap) {
                        wrap.innerHTML = `
                            <span class="badge badge-light-success font-weight-bold" style="border-radius:6px; font-size:11px; padding:3px 8px;" title="Tersimpan barusan">
                                <i class="fas fa-check-circle mr-1"></i>Tersimpan di Akun Bisnis
                            </span>
                            <button type="button" class="btn btn-xs btn-outline-secondary ml-1" onclick="saveToGoogleContacts(${rentalId})" title="Sinkronkan Ulang Kontak ke Google" style="border-radius:6px; padding:2px 6px;">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        `;
                    }
                } else {
                    toastr.error(res.message || 'Gagal menyimpan kontak ke Google Bisnis');
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = origHtml;
                    }
                }
            })
            .catch(err => {
                toastr.error('Terjadi kesalahan jaringan atau server');
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            });
        }
    </script>