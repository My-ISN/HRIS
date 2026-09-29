<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

$xin_system = erp_company_settings();
$currency = $xin_system['default_currency_symbol'] ?? 'Rp';

$status_badge_classes = [
    0 => 'badge-light-secondary',
    1 => 'badge-light-primary',
    2 => 'badge-light-warning',
    3 => 'badge-light-info',
    4 => 'badge-light-dark',
    5 => 'badge-light-warning',
    6 => 'badge-light-success',
    7 => 'badge-light-danger',
    8 => 'badge-light-danger',
];

$status_labels = [
    0 => 'Draft',
    1 => 'Sudah Dikirim',
    2 => 'Menunggu Respon',
    3 => 'Follow Up',
    4 => 'Negosiasi',
    5 => 'Revisi Penawaran',
    6 => 'Deal',
    7 => 'Tidak Deal',
    8 => 'Expired',
];

$client_name = !empty($offer['customer_name_manual']) ? $offer['customer_name_manual'] : ($client ? $client['first_name'] . ' ' . $client['last_name'] : 'Pelanggan');
$client_company = !empty($offer['customer_company']) ? $offer['customer_company'] : ($client ? $client['company_name'] : '');
$client_phone = $client ? $client['contact_number'] : '';
$client_email = $client ? $client['email'] : '';

// Format Phone for WhatsApp (remove non-digits, replace leading 0 with 62)
$wa_phone = preg_replace('/\D/', '', $client_phone);
if (strpos($wa_phone, '0') === 0) {
    $wa_phone = '62' . substr($wa_phone, 1);
}

// WhatsApp Prefilled Text
$pdf_url = site_url('erp/offers/generate_pdf/' . $offer['offer_id']);
$wa_text = "Halo *" . $client_name . "*,\n\nBerikut kami kirimkan dokumen penawaran resmi dari *Istana Komputer*:\n\n* *Nomor Penawaran*: " . $offer['offer_number'] . "\n* *Tanggal*: " . date('d M Y', strtotime($offer['invoice_date'])) . "\n* *Nilai Penawaran*: Rp " . number_format($offer['grand_total'], 0, ',', '.') . "\n\nAnda dapat mengunduh dokumen PDF penawaran melalui tautan berikut:\n" . $pdf_url . "\n\nTerima kasih atas perhatian Anda. Silakan hubungi kami kembali jika ada pertanyaan.";
$wa_share_url = "https://api.whatsapp.com/send?phone=" . $wa_phone . "&text=" . urlencode($wa_text);

// Email Mailto link
$email_subject = "Penawaran Resmi Istana Komputer #" . $offer['offer_number'];
$email_body = "Halo " . $client_name . ",\n\nBerikut kami lampirkan tautan untuk mengunduh penawaran resmi dengan nomor " . $offer['offer_number'] . " senilai Rp " . number_format($offer['grand_total'], 0, ',', '.') . ".\n\nLink Unduh Penawaran PDF:\n" . $pdf_url . "\n\nTerima kasih.\nIstana Komputer";
$email_share_url = "mailto:" . $client_email . "?subject=" . urlencode($email_subject) . "&body=" . urlencode($email_body);
?>

<div class="row">
  <!-- Left Side: Offer Details and Items -->
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
      <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
        <div>
          <span class="text-muted text-uppercase d-block" style="font-size: 10px; letter-spacing: 1px;">Dokumen Penawaran</span>
          <h4 class="mb-0 font-weight-bold">#<?= $offer['offer_number']; ?></h4>
        </div>
        <div>
          <span class="badge <?= $status_badge_classes[$offer['status']] ?? 'badge-light-secondary'; ?> font-weight-bold px-3 py-2" style="font-size: 13px;">
            <?= $status_labels[$offer['status']] ?? 'Unknown'; ?>
          </span>
        </div>
      </div>
      
      <div class="card-body p-4">
        <!-- Client Details & Marketing Info -->
        <div class="row mb-4 bg-light p-3 mx-0 rounded-lg">
          <div class="col-md-6 mb-3 mb-md-0">
            <span class="text-muted d-block" style="font-size: 11px; font-weight: 600;">PELANGGAN:</span>
            <h6 class="font-weight-bold mb-1"><?= esc($client_name); ?></h6>
            <?php if(!empty($client_company)): ?><p class="text-muted mb-1" style="font-size: 13px;"><i class="feather icon-briefcase mr-1"></i><?= esc($client_company); ?></p><?php endif; ?>
            <?php if(!empty($client_phone)): ?><p class="text-muted mb-1" style="font-size: 13px;"><i class="feather icon-phone mr-1"></i><?= esc($client_phone); ?></p><?php endif; ?>
            <?php if(!empty($client_email)): ?><p class="text-muted mb-0" style="font-size: 13px;"><i class="feather icon-mail mr-1"></i><?= esc($client_email); ?></p><?php endif; ?>
          </div>
          <div class="col-md-6 text-md-right">
            <span class="text-muted d-block" style="font-size: 11px; font-weight: 600;">INFO PENAWARAN:</span>
            <p class="mb-1" style="font-size: 13px;"><strong>Tanggal:</strong> <?= date('d F Y', strtotime($offer['invoice_date'])); ?></p>
            <p class="mb-1 text-danger" style="font-size: 13px;"><strong>Kedaluwarsa (Expired):</strong> <?= date('d F Y', strtotime($offer['invoice_due_date'])); ?></p>
            <p class="mb-0 text-muted" style="font-size: 12px;">Dibuat Oleh: <?= esc($marketing ? $marketing['first_name'] . ' ' . $marketing['last_name'] : 'System'); ?></p>
          </div>
        </div>

        <!-- Items Table -->
        <h5 class="font-weight-bold mb-3">Item Produk & Jasa</h5>
        <div class="table-responsive mb-4">
          <table class="table table-bordered table-striped">
            <thead class="bg-light">
              <tr style="font-size: 11px; text-transform: uppercase; font-weight: bold;">
                <th>Nama Produk / Jasa</th>
                <th class="text-center" width="80px">Qty</th>
                <th class="text-right" width="180px">Harga Satuan</th>
                <th class="text-right" width="200px">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($items as $item): ?>
                <tr>
                  <td class="align-middle"><?= esc($item['item_name']); ?></td>
                  <td class="text-center align-middle"><?= $item['item_qty']; ?></td>
                  <td class="text-right align-middle">Rp <?= number_format($item['item_unit_price'], 0, ',', '.'); ?></td>
                  <td class="text-right align-middle font-weight-bold">Rp <?= number_format($item['item_sub_total'], 0, ',', '.'); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3" class="text-right font-weight-bold">Subtotal</td>
                <td class="text-right font-weight-bold">Rp <?= number_format($offer['sub_total_amount'], 0, ',', '.'); ?></td>
              </tr>
              <?php if($offer['total_discount'] > 0): ?>
                <tr>
                  <td colspan="3" class="text-right text-success font-weight-bold">
                    Diskon <?= $offer['discount_type'] == '2' ? '(' . floatval($offer['discount_figure']) . '%)' : ''; ?>
                  </td>
                  <td class="text-right text-success font-weight-bold">- Rp <?= number_format($offer['total_discount'], 0, ',', '.'); ?></td>
                </tr>
              <?php endif; ?>
              <?php if($offer['total_tax'] > 0): ?>
                <tr>
                  <td colspan="3" class="text-right text-danger font-weight-bold">
                    Pajak PPN (<?= floatval($offer['tax_type']); ?>%)
                  </td>
                  <td class="text-right text-danger font-weight-bold">Rp <?= number_format($offer['total_tax'], 0, ',', '.'); ?></td>
                </tr>
              <?php endif; ?>
              <tr class="bg-primary text-white" style="font-size: 15px;">
                <td colspan="3" class="text-right font-weight-bold">Grand Total</td>
                <td class="text-right font-weight-bold">Rp <?= number_format($offer['grand_total'], 0, ',', '.'); ?></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- Quotation Note -->
        <?php if(!empty($offer['invoice_note'])): ?>
          <div class="bg-light p-3 rounded-lg">
            <span class="text-muted d-block mb-1" style="font-size: 11px; font-weight: 600;">CATATAN PENAWARAN:</span>
            <p class="mb-0" style="font-size: 13px; white-space: pre-line;"><?= esc($offer['invoice_note']); ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Right Side: Tracking & Actions -->
  <div class="col-lg-4">
    <!-- Action Cards -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
      <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
        <h5 class="font-weight-bold mb-0">Aksi Penawaran</h5>
      </div>
      <div class="card-body p-4">
        <!-- PDF & Send Actions -->
        <a href="<?= site_url('erp/offers/generate_pdf/' . $offer['offer_id']); ?>" target="_blank" class="btn btn-danger btn-block mb-3 rounded-pill shadow-sm">
          <i class="feather icon-file-text mr-1"></i> Generate / Buka PDF
        </a>
        
        <div class="row mb-3 no-gutters">
          <div class="col-6 pr-1">
            <a href="<?= $wa_share_url; ?>" target="_blank" class="btn btn-success btn-block rounded-pill btn-sm">
              <i class="fab fa-whatsapp mr-1"></i> Kirim WA
            </a>
          </div>
          <div class="col-6 pl-1">
            <a href="<?= $email_share_url; ?>" class="btn btn-info btn-block rounded-pill btn-sm">
              <i class="feather icon-mail mr-1"></i> Kirim Email
            </a>
          </div>
        </div>

        <hr class="border-light my-3">

        <!-- Duplicate & Revise Actions -->
        <div class="row no-gutters">
          <div class="col-6 pr-1">
            <a href="<?= site_url('erp/offers/revise/' . $offer['offer_id']); ?>" class="btn btn-outline-warning btn-block btn-sm rounded-pill">
              <i class="feather icon-shuffle mr-1"></i> Revisi
            </a>
          </div>
          <div class="col-6 pl-1">
            <a href="<?= site_url('erp/offers/duplicate/' . $offer['offer_id']); ?>" class="btn btn-outline-success btn-block btn-sm rounded-pill">
              <i class="feather icon-copy mr-1"></i> Duplikasi
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Status Tracking Panel -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
      <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
        <h5 class="font-weight-bold mb-0">Update Status Penawaran</h5>
      </div>
      <div class="card-body p-4">
        <?php $attributes = array('name' => 'update_status_form', 'id' => 'update_status_form', 'autocomplete' => 'off'); ?>
        <?php echo form_open('erp/offers/update_status', $attributes); ?>
        <input type="hidden" name="offer_id" value="<?= $offer['offer_id']; ?>">
        
        <div class="form-group">
          <label class="form-label" style="font-weight: 500;">Pilih Status Baru</label>
          <select name="status" class="form-control form-control-sm">
            <?php foreach($status_labels as $s_val => $s_label): ?>
              <option value="<?= $s_val; ?>" <?= $offer['status'] == $s_val ? 'selected' : ''; ?>><?= $s_label; ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" style="font-weight: 500;">Catatan / Keterangan Perubahan</label>
          <textarea name="notes" class="form-control form-control-sm" rows="3" placeholder="Masukkan catatan update status..."></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-sm btn-block rounded-pill mt-3 update-status-btn">
          Update Status & Catat Riwayat
        </button>
        <?= form_close(); ?>
      </div>
    </div>

    <!-- Log Timeline -->
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
      <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
        <h5 class="font-weight-bold mb-0">Riwayat Perubahan Status</h5>
      </div>
      <div class="card-body p-4 pt-3" style="max-height: 400px; overflow-y: auto;">
        <ul class="list-unstyled position-relative pl-3" style="border-left: 2px solid #e2e8f0; margin-left: 10px;">
          <?php foreach($history as $h): ?>
            <li class="mb-3 position-relative">
              <!-- Timeline Bullet dot -->
              <span class="position-absolute bg-primary rounded-circle" style="left: -20px; top: 4px; width: 10px; height: 10px; border: 2px solid #fff;"></span>
              
              <div class="mb-1 d-flex justify-content-between align-items-center">
                <span class="badge <?= $status_badge_classes[$h['new_status']] ?? 'badge-light-secondary'; ?> font-weight-bold" style="font-size: 11px;">
                  <?= $status_labels[$h['new_status']] ?? 'Unknown'; ?>
                </span>
                <small class="text-muted" style="font-size: 10px;"><?= date('d/m/Y H:i', strtotime($h['created_at'])); ?></small>
              </div>
              <p class="mb-0 text-dark" style="font-size: 12px; font-weight: 500;"><?= esc($h['notes']); ?></p>
              <small class="text-muted" style="font-size: 10px;">Oleh: <?= esc($h['changer_name']); ?></small>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
  // AJAX submission for updating status
  $("#update_status_form").submit(function(e) {
    e.preventDefault();
    var obj = $(this);
    $('.update-status-btn').prop('disabled', true);
    
    $.ajax({
      type: "POST",
      url: e.target.action,
      data: obj.serialize(),
      cache: false,
      success: function (JSON) {
        if (JSON.error != '') {
          toastr.error(JSON.error);
          $('input[name="csrf_token"]').val(JSON.csrf_hash);
          $('.update-status-btn').prop('disabled', false);
        } else {
          toastr.success(JSON.result);
          $('input[name="csrf_token"]').val(JSON.csrf_hash);
          setTimeout(function() {
            window.location.reload();
          }, 1000);
        }
      }
    });
  });
});
</script>
