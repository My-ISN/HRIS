<?php
/**
 * PARTIAL: erp/invoices/flip_pay_modal.php
 * Modal "Buat Link Pembayaran Flip" untuk halaman Invoice (erp/my-invoices-list).
 * Dipakai lewat tombol:  onclick="openFlipModal(this)"
 *   data-rental-id, data-billing-id (0 = invoice biasa), data-invoice, data-nama, data-total, data-whatsapp
 *
 * Variabel: $allowCash (bool) — opsi Tunai hanya untuk company/staff.
 */
$allowCash = !empty($allowCash);
?>
<style>
#flipPayModal .modal-header {
  background: linear-gradient(135deg, #00b4d8, #0077b6);
  color: #fff; border: none; padding: 16px 20px;
}
#flipPayModal .modal-title { color: #fff; }
#flipPayModal .modal-content { border-radius: 14px; overflow: hidden; border: none; }
#flipPayModal .close { color: #fff; opacity: .85; }

.flip-summary-box {
  background: #f0f9ff; border: 1px solid #bae6fd;
  border-radius: 10px; padding: 14px 16px; margin-bottom: 16px;
}
.flip-summary-row { display: flex; justify-content: space-between; gap: 12px; font-size: 13px; margin-bottom: 4px; }
.flip-summary-row:last-child { margin-bottom: 0; }
.flip-summary-label { color: #64748b; }
.flip-summary-value { font-weight: 700; color: #0f172a; text-align: right; }
.flip-summary-value.amount { color: #0077b6; font-size: 15px; }

#flipResultBox { border-radius: 10px; padding: 12px 16px; margin-top: 12px; display: none; }
#flipResultBox.success { background: #dcfce7; border: 1px solid #86efac; color: #166534; }
#flipResultBox.error   { background: #fef2f2; border: 1px solid #fca5a5; color: #7f1d1d; }

@keyframes spin { to { transform: rotate(360deg); } }

.payment-method-selector { display: flex; gap: 12px; margin-bottom: 18px; }
.pay-method-item {
  flex: 1; position: relative; border: 1px solid #e5e7eb; border-radius: 12px;
  padding: 12px; cursor: pointer; transition: all .24s ease; background: #fff;
}
.pay-method-item:hover { border-color: #d1d5db; background: #f9fafb; }
.pay-method-item.active { border-color: #4f46e5; background: #f5f3ff; box-shadow: 0 0 0 1px #4f46e5; }
.pay-method-radio { position: absolute; top: 12px; left: 12px; margin: 0; width: 14px; height: 14px; cursor: pointer; }
.pay-method-content { margin-left: 20px; }
.pay-method-title { font-size: 13px; font-weight: 700; color: #1f2937; display: flex; align-items: center; gap: 6px; margin-bottom: 2px; }
.pay-method-desc { font-size: 10px; color: #6b7280; line-height: 1.3; }
</style>

<!-- Modal Pembayaran Flip -->
<div class="modal fade" id="flipPayModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="feather icon-credit-card mr-2"></i>Pembayaran Invoice via Flip
        </h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body p-4">

        <div class="flip-summary-box">
          <div class="flip-summary-row"><span class="flip-summary-label">Invoice</span><span class="flip-summary-value" id="flip-invoice">—</span></div>
          <div class="flip-summary-row"><span class="flip-summary-label">Nama</span><span class="flip-summary-value" id="flip-nama">—</span></div>
          <div class="flip-summary-row"><span class="flip-summary-label">Total</span><span class="flip-summary-value amount" id="flip-total">—</span></div>
        </div>

        <div id="flipMainView">
          <div class="mb-4">
            <label style="font-size:13px;font-weight:600">Metode Pembayaran</label>
            <div class="payment-method-selector mt-2">
              <div class="pay-method-item active" onclick="selectMajorMethod('transfer')">
                <input type="radio" name="pay_method" id="method-transfer" class="pay-method-radio" checked>
                <div class="pay-method-content">
                  <div class="pay-method-title">
                    <i class="feather icon-credit-card text-primary"></i> <span style="margin-left:4px">Transfer / QRIS</span>
                  </div>
                  <div class="pay-method-desc">Virtual Account (BCA, Mandiri, dll)</div>
                </div>
              </div>
              <?php if ($allowCash): ?>
              <div class="pay-method-item" onclick="selectMajorMethod('cash')">
                <input type="radio" name="pay_method" id="method-cash" class="pay-method-radio">
                <div class="pay-method-content">
                  <div class="pay-method-title">
                    <i class="fas fa-money-bill-wave text-success"></i> <span style="margin-left:4px">Tunai (Cash)</span>
                  </div>
                  <div class="pay-method-desc">Titip ke Kurir saat laptop sampai</div>
                </div>
              </div>
              <?php endif; ?>
            </div>
            <small class="text-muted d-block mt-2">
              <i class="feather icon-info mr-1"></i>
              Kalau pilih <strong>Virtual Account BSI</strong> dan bayar lewat menu <em>Transfer &rarr; Virtual Account</em>
              (bukan menu Pembayaran/Institusi), tambahkan kode <strong>6059</strong> di depan nomor VA yang tertera di
              halaman Flip. Contoh: VA <code>000004574153</code> &rarr; masukkan <code>6059000004574153</code>.
            </small>
          </div>

          <div class="form-group mb-0" id="wa-section">
            <div class="d-flex align-items-center" style="gap:10px;margin-top:6px;">
              <span id="flip-wa-number" style="font-size:13px;color:#475569;font-weight:600;">—</span>
              <span class="badge badge-light-success text-success border-success" style="font-size:11px;padding:4px 8px;border-radius:6px;">
                <i class="feather icon-check-circle mr-1"></i> WhatsApp Aktif
              </span>
              <input type="hidden" id="flipSendWa" value="1">
            </div>
          </div>
        </div>

        <div id="flipResultBox"></div>

        <div class="d-flex align-items-center" style="gap:8px;margin-top:14px;">
          <i class="feather icon-shield" style="color:#0077b6;font-size:14px"></i>
          <small class="text-muted">Link dibuat via <strong>Flip for Business</strong> — aman &amp; realtime</small>
        </div>

      </div>
      <div class="modal-footer" style="border-top:1px solid #f0f0f0;padding:12px 20px;">
        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-sm text-white" id="flipSubmitBtn"
                style="background:linear-gradient(135deg,#00b4d8,#0077b6);border:none;min-width:170px;"
                onclick="submitFlipPayment()">
          <i class="feather icon-link mr-1"></i> Buat &amp; Kirim Link Bayar
        </button>
      </div>
    </div>
  </div>
</div>

<script>
var _flipRentalId  = null;
var _flipBillingId = 0;
var _flipCsrfName  = '<?= csrf_token() ?>';
var _flipCsrfHash  = '<?= csrf_hash() ?>';

function selectMajorMethod(method) {
  $('.pay-method-item').removeClass('active');
  if (method === 'transfer') {
    $('.pay-method-item:has(#method-transfer)').addClass('active');
    $('#method-transfer').prop('checked', true);
    $('#wa-section').fadeIn();
    $('#flipSubmitBtn').html('<i class="feather icon-link mr-1"></i> Buat & Kirim Link Bayar');
  } else {
    $('.pay-method-item:has(#method-cash)').addClass('active');
    $('#method-cash').prop('checked', true);
    $('#wa-section').fadeOut();
    $('#flipSubmitBtn').html('<i class="feather icon-check mr-1"></i> Konfirmasi Bayar Tunai');
  }
}

function openFlipModal(btn) {
  var $btn = $(btn);
  _flipRentalId  = $btn.data('rental-id');
  _flipBillingId = parseInt($btn.data('billing-id')) || 0;

  var invoice = $btn.data('invoice')  || '—';
  var nama    = $btn.data('nama')     || '—';
  var total   = parseFloat($btn.data('total')) || 0;
  var wa      = $btn.data('whatsapp') || '';

  $('.pay-method-item').removeClass('active');
  $('#method-transfer').prop('checked', true);
  $('.pay-method-item:has(#method-transfer)').addClass('active');
  $('#wa-section').show();

  $('#flip-invoice').text(invoice);
  $('#flip-nama').text(nama);
  $('#flip-total').text('Rp ' + total.toLocaleString('id-ID'));
  $('#flip-wa-number').text(wa ? '📱 ' + wa : 'Tidak ada nomor WA');
  $('#flipResultBox').hide().removeClass('success error').html('');
  $('#flipSubmitBtn').prop('disabled', false)
    .html('<i class="feather icon-link mr-1"></i> Buat & Kirim Link Bayar');

  $('#flipPayModal').modal('show');
}

// Link Flip -> langsung ke pilihan metode pembayaran (…?step=payment-method#pay-…)
function flipPaymentUrl(u) {
  try {
    var url = new URL(u);
    if (!url.searchParams.has('step')) url.searchParams.set('step', 'payment-method');
    return url.toString();
  } catch (e) {
    return u;
  }
}

function submitFlipPayment() {
  if (!_flipRentalId) { toastr.error('Rental ID tidak ditemukan.'); return; }

  var payMethod = $('input[name="pay_method"]:checked').attr('id') === 'method-cash' ? 'cash' : 'transfer';
  var $btn      = $('#flipSubmitBtn');

  $btn.prop('disabled', true)
      .html('<i class="feather icon-loader mr-1" style="animation:spin 1s linear infinite"></i> Memproses...');
  $('#flipResultBox').hide();

  var payload = {
    rental_id:  _flipRentalId,
    billing_id: _flipBillingId,
    pay_method: payMethod,
    sub_method: '',
    send_wa:    $('#flipSendWa').val()
  };
  payload[_flipCsrfName] = _flipCsrfHash;

  $.post('<?= site_url("erp/rentals/flip-pay") ?>', payload, function(res) {
    if (res.csrf_hash) _flipCsrfHash = res.csrf_hash;

    if (res.success) {
      var linkUrl = res.payment_url || res.link_url || '';

      // Transfer: langsung arahkan ke halaman pembayaran Flip
      if (payMethod === 'transfer' && linkUrl) {
        $('#flipResultBox').removeClass('error').addClass('success')
          .html('<i class="feather icon-external-link mr-1"></i><strong>Mengalihkan ke halaman pembayaran Flip…</strong>').show();
        $btn.html('<i class="feather icon-loader mr-1" style="animation:spin 1s linear infinite"></i> Mengalihkan...');
        toastr.success('Link pembayaran dibuat. Mengalihkan ke Flip…');
        window.location.href = flipPaymentUrl(linkUrl);
        return;
      }

      // Tunai (atau tanpa link): tampilkan hasil lalu muat ulang daftar invoice
      $('#flipResultBox').removeClass('error').addClass('success')
        .html('<i class="feather icon-check-circle mr-1"></i><strong>' + res.message + '</strong>').show();
      $btn.html('<i class="feather icon-check mr-1"></i> Selesai');
      toastr.success(res.message);
      setTimeout(function() { location.reload(); }, 1500);
    } else {
      $('#flipResultBox').removeClass('success').addClass('error')
        .html('<i class="feather icon-alert-circle mr-1"></i><strong>Gagal:</strong> ' + (res.message || 'Terjadi kesalahan.'))
        .show();
      $btn.prop('disabled', false).html(payMethod === 'cash'
        ? '<i class="feather icon-check mr-1"></i> Konfirmasi Bayar Tunai'
        : '<i class="feather icon-link mr-1"></i> Buat & Kirim Link Bayar');
      toastr.error(res.message || 'Gagal memproses pembayaran.');
    }
  }, 'json').fail(function(xhr) {
    var msg = 'Terjadi kesalahan server.';
    try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
    $('#flipResultBox').removeClass('success').addClass('error')
      .html('<i class="feather icon-alert-circle mr-1"></i>' + msg).show();
    $btn.prop('disabled', false).html('<i class="feather icon-link mr-1"></i> Buat & Kirim Link Bayar');
    toastr.error(msg);
  });
}
</script>
