<?php

use App\Models\UsersModel;
use App\Models\RentalAgreementModel;

$UsersModel           = new UsersModel();
$RentalAgreementModel = new RentalAgreementModel();
$session              = \Config\Services::session();
$usession             = $session->get('sup_username');
$user_info            = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

if ($user_info['user_type'] == 'staff') {
    $get_data = $RentalAgreementModel->where('company_id', $user_info['company_id'])->orderBy('agreement_id', 'ASC')->findAll();
} else {
    $get_data = $RentalAgreementModel->where('company_id', $usession['sup_user_id'])->orderBy('agreement_id', 'ASC')->findAll();
}
?>

<style>
.agreement-all-header {
    background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
    border-radius: 14px;
    padding: 28px 32px;
    margin-bottom: 24px;
    color: #fff;
}
.agreement-all-header h4 { font-size: 20px; font-weight: 800; margin: 0 0 4px; }
.agreement-all-header p  { font-size: 13px; color: rgba(255,255,255,.6); margin: 0; }
.agreement-item {
    background: #fff;
    border-radius: 12px;
    border: 1.5px solid #e2e8f0;
    padding: 20px 24px;
    margin-bottom: 14px;
    transition: box-shadow .2s, border-color .2s;
    position: relative;
}
.agreement-item:hover {
    box-shadow: 0 4px 20px rgba(70,128,255,.10);
    border-color: #4680ff;
}
.agreement-item .pasal-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: linear-gradient(135deg, #4680ff, #6366f1);
    color: #fff;
    font-size: 13px;
    font-weight: 800;
    flex-shrink: 0;
    margin-right: 14px;
}
.agreement-item .pasal-body {
    font-size: 13.5px;
    line-height: 1.8;
    color: #334155;
    flex: 1;
}
.agreement-item .pasal-meta {
    font-size: 11px;
    color: #94a3b8;
    margin-top: 8px;
    padding-top: 8px;
    border-top: 1px solid #f1f5f9;
}
.btn-back-agreement {
    background: linear-gradient(135deg, #4680ff, #6366f1);
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 8px 20px;
    font-size: 13px;
    font-weight: 600;
}
.btn-back-agreement:hover { opacity: .88; color: #fff; }
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #94a3b8;
}
.empty-state i { font-size: 48px; margin-bottom: 16px; display: block; opacity: .3; }
.empty-state p { font-size: 14px; }
</style>

<!-- Header -->
<div class="agreement-all-header d-flex justify-content-between align-items-center flex-wrap" style="gap:12px;">
    <div>
        <h4><i class="feather icon-file-text mr-2"></i>Syarat & Ketentuan Perjanjian Sewa</h4>
        <p><?= count($get_data) ?> poin perjanjian terdaftar</p>
    </div>
    <a href="<?= site_url('erp/agreement-list') ?>" class="btn btn-back-agreement">
        <i class="feather icon-settings mr-1"></i> Kelola Perjanjian
    </a>
</div>

<!-- List -->
<div class="row">
    <div class="col-12">

        <?php if (empty($get_data)): ?>
        <div class="card" style="border-radius:12px;border:1.5px dashed #cbd5e1;">
            <div class="empty-state">
                <i class="feather icon-file-text"></i>
                <p>Belum ada poin perjanjian.<br>Tambahkan melalui halaman <a href="<?= site_url('erp/agreement-list') ?>">Kelola Perjanjian</a>.</p>
            </div>
        </div>
        <?php else: ?>

        <?php $i = 1; foreach ($get_data as $r): 
          $jenis = $r['jenis_sewa'] ?? 'semua';
          if ($jenis === 'pribadi') {
              $badge_class = 'badge-light-primary';
              $badge_label = 'Pribadi';
          } elseif ($jenis === 'perusahaan') {
              $badge_class = 'badge-light-success';
              $badge_label = 'Perusahaan';
          } else {
              $badge_class = 'badge-light-secondary';
              $badge_label = 'Semua';
          }
        ?>
        <div class="agreement-item d-flex align-items-start">
            <div class="pasal-num"><?= $i ?></div>
            <div class="pasal-body">
                <div>
                    <span class="badge <?= $badge_class ?> text-uppercase mr-1" style="font-size: 10px;"><?= $badge_label ?></span>
                    <?= nl2br(html_entity_decode(esc($r['description']))) ?>
                </div>
                <div class="pasal-meta d-flex" style="gap:16px;">
                    <span><i class="feather icon-calendar" style="font-size:11px;margin-right:3px;"></i><?= date('d M Y', strtotime($r['created_at'])) ?></span>
                </div>
            </div>
        </div>
        <?php $i++; endforeach; ?>

        <?php endif; ?>

    </div>
</div>
