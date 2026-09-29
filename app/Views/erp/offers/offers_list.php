<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

// Get all clients for the filter dropdown
$clients = $UsersModel->where('company_id', $company_id)
                      ->where('user_type', 'customer')
                      ->orderBy('first_name', 'ASC')
                      ->findAll();

$xin_system = erp_company_settings();
$currency = $xin_system['default_currency_symbol'] ?? 'Rp';

// Generate next offer number (same logic as Offers::create)
$OffersModelInline = new \App\Models\OffersModel();
$today = date('Ymd');
$prefix = 'QTN-' . $today . '-';
$last = $OffersModelInline->like('offer_number', $prefix, 'after')
                          ->where('company_id', $company_id)
                          ->orderBy('offer_id', 'DESC')
                          ->first();
if ($last) {
    $last_num = (int) substr($last['offer_number'], -4);
    $next_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
} else {
    $next_num = '0001';
}
$next_offer_number = $prefix . $next_num;
?>

<script>
// Global AJAX error listener to intercept and show the exact failing URL in a red alert box
$(document).ajaxError(function(event, xhr, settings, thrownError) {
    if (xhr.status === 404) {
        var alertHtml = '<div class="alert alert-danger alert-dismissible fade show mb-3" role="alert" style="border-radius:12px; box-shadow:0 4px 12px rgba(239,68,68,0.15);">' +
                        '<strong>[DEBUG] AJAX 404 FAILED!</strong><br>' +
                        'Failing URL: <code>' + settings.url + '</code><br>' +
                        'Please check why this path is missing or incorrect.' +
                        '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
                        '<span aria-hidden="true">&times;</span>' +
                        '</button>' +
                        '</div>';
        $('.pcoded-content').prepend(alertHtml);
    }
});
</script>

<style>
/* Stat Cards Styles */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

/* Search bar */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar input { flex:1; min-width:180px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.budget-searchbar input:focus { border-color:#6366f1; }
.budget-searchbar select, .budget-searchbar button { height: 38px; border-radius: 8px; font-size: 13px; }
</style>

<!-- Title Bar -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Penawaran &amp; Tracking
      </h4>
      <?php if ($user_info['user_type'] == 'company' || in_array('offers2', staff_role_resource())) { ?>
      <a data-toggle="collapse" href="#add_offer_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Buat Penawaran Baru
      </a>
      <?php } ?>
    </div>
  </div>
</div>

<!-- Inline Add Offer Collapsible Form -->
<div id="accordion_offer">
  <div id="add_offer_form" class="collapse" data-parent="#accordion_offer">
    <div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06);">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-file-plus mr-2 text-primary"></i>Buat Penawaran Baru</h5>
        <a data-toggle="collapse" href="#add_offer_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0">
          <i class="feather icon-minus mr-1"></i> Sembunyikan
        </a>
      </div>
      <?php $attr_inline = ['name' => 'add_offer_inline', 'id' => 'add_offer_inline_form', 'autocomplete' => 'off']; ?>
      <?= form_open('erp/offers/store', $attr_inline); ?>
      <input type="hidden" name="offer_number" value="<?= $next_offer_number; ?>">
      <div class="card-body">

        <div class="row">
          <!-- Nama Pelanggan (Manual) -->
          <div class="col-md-3">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Pelanggan <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="customer_name_manual" id="inline_customer_name_manual" placeholder="Ketik nama pelanggan..." required list="inline_clients_datalist">
              <datalist id="inline_clients_datalist">
                <?php foreach($clients as $client): ?>
                  <option value="<?= esc($client['first_name'] . ' ' . $client['last_name']); ?>" data-company="<?= esc($client['company_name'] ?? ''); ?>">
                    <?= !empty($client['company_name']) ? esc($client['company_name']) : 'Pelanggan Terdaftar'; ?>
                  </option>
                <?php endforeach; ?>
              </datalist>
            </div>
          </div>
          <!-- Nama Perusahaan -->
          <div class="col-md-3">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Perusahaan / Instansi</label>
              <input type="text" class="form-control" name="customer_company" id="inline_customer_company" placeholder="Nama perusahaan (opsional)">
            </div>
          </div>
          <!-- Tanggal Penawaran -->
          <div class="col-md-3">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Tanggal Penawaran <span class="text-danger">*</span></label>
              <input class="form-control date-picker-inline" name="invoice_date" type="text" placeholder="YYYY-MM-DD" value="<?= date('Y-m-d'); ?>">
            </div>
          </div>
          <!-- Tanggal Expired -->
          <div class="col-md-3">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Tanggal Expired <span class="text-danger">*</span></label>
              <input class="form-control date-picker-inline" name="invoice_due_date" type="text" placeholder="YYYY-MM-DD" value="<?= date('Y-m-d', strtotime('+7 days')); ?>">
            </div>
          </div>
        </div>

        <hr class="border-light">

        <!-- Items -->
        <h6 class="font-weight-bold mb-2" style="color: #2e3a59;"><i class="feather icon-shopping-cart mr-1 text-primary"></i>Produk / Jasa</h6>
        <div id="inline-item-list-container" class="mb-2"></div>
        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill mb-3 px-3" id="add-inline-offer-item">
          <i class="feather icon-plus mr-1"></i> Tambah Item
        </button>

        <hr class="border-light">

        <!-- Totals -->
        <div class="row">
          <div class="col-md-7">
            <div class="form-group">
              <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Catatan / Keterangan Penawaran</label>
              <textarea class="form-control" name="invoice_note" rows="5" placeholder="Tulis catatan penawaran di sini (misal: syarat pembayaran, ketentuan sewa, dll.)..."></textarea>
            </div>
          </div>
          <div class="col-md-5">
            <table class="table table-bordered table-sm bg-light mb-0">
              <tbody>
                <tr>
                  <td class="px-3 py-2 font-weight-bold">Subtotal</td>
                  <td class="text-right px-3 py-2">
                    <span class="font-weight-bold"><?= $currency; ?> </span>
                    <span class="sub_total font-weight-bold">0</span>
                    <input type="hidden" class="items-sub-total" name="items_sub_total" value="0">
                  </td>
                </tr>
                <tr>
                  <td class="p-2">
                    <div class="row no-gutters">
                      <div class="col-6 pr-1">
                        <select name="discount_type" class="form-control form-control-sm discount_type">
                          <option value="1">Diskon Tetap (Rp)</option>
                          <option value="2">Diskon Persen (%)</option>
                        </select>
                      </div>
                      <div class="col-6 pl-1">
                        <input type="number" step="any" min="0" name="discount_figure" class="form-control form-control-sm text-right discount_figure" value="0">
                      </div>
                    </div>
                  </td>
                  <td class="text-right align-middle px-3">
                    <span><?= $currency; ?> </span>
                    <input type="text" class="form-control form-control-sm text-right d-inline-block discount_amount border-0 bg-transparent font-weight-bold" readonly name="discount_amount" value="0" style="width:80px;">
                  </td>
                </tr>
                <tr>
                  <td class="p-2 align-middle">
                    <div class="d-flex align-items-center">
                      <span class="mr-2">Pajak (PPN)</span>
                      <select name="tax_type" class="form-control form-control-sm tax_type" style="width:150px;">
                        <option value="0">Tanpa PPN (0%)</option>
                        <option value="11">PPN 11%</option>
                        <option value="12">PPN 12%</option>
                      </select>
                    </div>
                  </td>
                  <td class="text-right align-middle px-3">
                    <span><?= $currency; ?> </span>
                    <input type="text" class="form-control form-control-sm text-right d-inline-block tax_rate border-0 bg-transparent font-weight-bold" readonly name="tax_rate" value="0" style="width:80px;">
                  </td>
                </tr>
                <tr class="bg-primary text-white">
                  <td class="px-3 py-2 font-weight-bold" style="font-size:15px;">Grand Total</td>
                  <td class="text-right px-3 py-2 font-weight-bold" style="font-size:15px;">
                    <span><?= $currency; ?> </span>
                    <span class="grand_total">0</span>
                    <input type="hidden" class="fgrand_total" name="fgrand_total" value="0">
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

      </div>
      <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
        <button type="reset" class="btn btn-light mr-1" id="btn-reset-inline-form">Reset</button>
        <button type="button" class="btn btn-primary" id="btn-save-inline-offer">
          <i class="feather icon-file-plus mr-1"></i> Simpan Penawaran
        </button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards -->
<div class="row mb-3">
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Penawaran</div>
            <div class="exp-stat-value text-primary" id="count_all"><?= $count_all; ?></div>
            <div class="exp-stat-sub">Semua dokumen</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Draft</div>
            <div class="exp-stat-value" style="color: #8492a6;" id="badge_draft"><?= $count_draft; ?></div>
            <div class="exp-stat-sub">Belum dikirim</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Negosiasi &amp; Follow Up</div>
            <div class="exp-stat-value" style="color: #ffa940;" id="count_nego_followup"><?= $count_negotiation + $count_followup; ?></div>
            <div class="exp-stat-sub">Sedang proses</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Deal</div>
            <div class="exp-stat-value" style="color: #52c41a;" id="count_deal"><?= $count_deal; ?></div>
            <div class="exp-stat-sub">Telah closing</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Expired</div>
            <div class="exp-stat-value" style="color: #ea3838;" id="count_expired"><?= $count_expired; ?></div>
            <div class="exp-stat-sub">Batas waktu lewat</div>
        </div>
    </div>
</div>

<!-- Detailed Status Summary Bar (hidden, badges kept for JS update compatibility) -->
<span id="badge_sent" class="d-none"><?= $count_sent; ?></span>
<span id="badge_waiting" class="d-none"><?= $count_waiting; ?></span>
<span id="badge_followup" class="d-none"><?= $count_followup; ?></span>
<span id="badge_negotiation" class="d-none"><?= $count_negotiation; ?></span>
<span id="badge_revision" class="d-none"><?= $count_revision; ?></span>
<span id="badge_deal" class="d-none"><?= $count_deal; ?></span>
<span id="badge_nodeal" class="d-none"><?= $count_nodeal; ?></span>
<span id="badge_expired" class="d-none"><?= $count_expired; ?></span>

<!-- Filter Bar -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="budget-searchbar">
      <div style="flex: 1; min-width: 180px;">
        <select id="filter_status" class="form-control select-filter">
          <option value="">Semua Status</option>
          <option value="0">Draft</option>
          <option value="1">Sudah Dikirim</option>
          <option value="2">Menunggu Respon</option>
          <option value="3">Follow Up</option>
          <option value="4">Negosiasi</option>
          <option value="5">Revisi Penawaran</option>
          <option value="6">Deal</option>
          <option value="7">Tidak Deal</option>
          <option value="8">Expired</option>
        </select>
      </div>
      <div style="flex: 2; min-width: 220px;">
        <select id="filter_client" class="form-control select-filter">
          <option value="">Semua Pelanggan</option>
          <?php foreach($clients as $client): ?>
            <option value="<?= $client['user_id']; ?>">
              <?= $client['first_name'] . ' ' . $client['last_name']; ?>
              <?= !empty($client['company_name']) ? ' (' . $client['company_name'] . ')' : ''; ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <button id="reset_filters" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; border-radius: 8px;">
          <i class="feather icon-refresh-cw mr-1"></i> Reset Filter
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Main Table Card -->
<div class="row">
  <div class="col-md-12">
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
      <div class="card-header bg-transparent border-0 pt-4 px-4">
        <h5 class="mb-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-file-text mr-2 text-primary"></i>Daftar Penawaran</h5>
      </div>
      <div class="card-body p-4 pt-0">

        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-hover" id="xin_offers_table" style="width:100%;">
            <thead>
              <tr class="text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                <th>No. Penawaran</th>
                <th>Pelanggan</th>
                <th>Tanggal</th>
                <th>Expired</th>
                <th>Nilai Penawaran</th>
                <th>Status</th>
                <th class="text-center" width="120px">Aksi</th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script type="text/javascript">
var main_url = "<?= site_url('erp/'); ?>";

// DataTables language fallback (in case htmlfooter loads after this script)
if (typeof dt_lengthMenu === 'undefined') var dt_lengthMenu = 'Show _MENU_ entries';
if (typeof dt_zeroRecords === 'undefined') var dt_zeroRecords = 'No records available';
if (typeof dt_info === 'undefined') var dt_info = 'Showing _START_ to _END_ of _TOTAL_ entries';
if (typeof dt_infoEmpty === 'undefined') var dt_infoEmpty = 'Showing 0 to 0 of 0 entries';
if (typeof dt_infoFiltered === 'undefined') var dt_infoFiltered = '(filtered from _MAX_ total entries)';
if (typeof dt_search === 'undefined') var dt_search = 'Search';
if (typeof dt_first === 'undefined') var dt_first = 'First';
if (typeof dt_previous === 'undefined') var dt_previous = 'Previous';
if (typeof dt_next === 'undefined') var dt_next = 'Next';
if (typeof dt_last === 'undefined') var dt_last = 'Last';

$(document).ready(function() {
    // Suppress DataTables alert popups - handle errors silently
    $.fn.dataTable.ext.errMode = 'none';
    
    var xin_offers_table = $('#xin_offers_table').DataTable({
        "destroy": true,
        "ajax": {
            url : main_url + "offers/list",
            type : 'GET',
            dataSrc: 'data',
            data: function(d) {
                d.status = $('#filter_status').val();
                d.client_id = $('#filter_client').val();
            },
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            },
            error: function(xhr, error, code) {
                console.log('[offers] AJAX error:', xhr.status, code, xhr.responseText);
                if (xhr.status === 401) {
                    window.location.href = main_url + 'login';
                }
            }
        },
        "columns": [
            { "data": "offer_number" },
            { "data": "client" },
            { "data": "date" },
            { "data": "due_date" },
            { "data": "grand_total" },
            { "data": "status" },
            { "data": "action", "className": "text-center", "orderable": false }
        ],
        "language": {
            "lengthMenu": dt_lengthMenu,
            "zeroRecords": dt_zeroRecords,
            "info": dt_info,
            "infoEmpty": dt_infoEmpty,
            "infoFiltered": dt_infoFiltered,
            "search": dt_search,
            "paginate": {
                "first": dt_first,
                "previous": dt_previous,
                "next": dt_next,
                "last": dt_last
            }
        },
        "drawCallback": function(settings){
            $('[data-toggle="tooltip"]').tooltip();
        }
    });

    $('.select-filter').on('change', function() {
        xin_offers_table.ajax.reload();
    });

    $('#reset_filters').on('click', function() {
        $('#filter_status').val('');
        $('#filter_client').val('');
        $('#filter_status').trigger('change');
        $('#filter_client').trigger('change');
        xin_offers_table.ajax.reload();
    });

    // ─── Delete Modal Loader ───
    $(document).on('click', '.delete-btn', function(e) {
        e.preventDefault();
        var record_id = $(this).data('record-id');
        $('#delete_record').attr('action', main_url + 'offers/delete');
        $('input[name="token_type"]').val(record_id);
        $('#delete-confirm-modal').modal('show');
    });

    // ─── Confirm Delete Action ───
    var _deleteSubmitting = false;
    $(document).off('click', '#btn-confirm-delete').on('click', '#btn-confirm-delete', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        if (_deleteSubmitting) return;
        _deleteSubmitting = true;

        var form = $('#delete_record');
        $.ajax({
            type: "POST",
            url: form.attr('action'),
            data: form.serialize() + "&field_id=" + $('input[name="token_type"]').val(),
            success: function (res) {
                _deleteSubmitting = false;
                if (res.error) {
                    toastr.error(res.error);
                    if (res.csrf_hash) {
                        $('input[name="csrf_token"]').val(res.csrf_hash);
                    }
                } else {
                    $('#delete-confirm-modal').modal('hide');
                    toastr.success(res.result);
                    xin_offers_table.ajax.reload();
                    
                    // Update stats counters dynamically with micro-animations
                    if (res.counts) {
                        var updateCount = function(selector, newVal) {
                            var el = $(selector);
                            if (el.length && parseInt(el.text()) !== parseInt(newVal)) {
                                el.fadeOut(150, function() {
                                    el.text(newVal).fadeIn(150);
                                });
                            }
                        };
                        updateCount('#count_all', res.counts.all);
                        updateCount('#count_deal', res.counts.deal);
                        updateCount('#count_nego_followup', parseInt(res.counts.negotiation) + parseInt(res.counts.followup));
                        updateCount('#count_expired', res.counts.expired);
                        
                        updateCount('#badge_draft', res.counts.draft);
                        updateCount('#badge_sent', res.counts.sent);
                        updateCount('#badge_waiting', res.counts.waiting);
                        updateCount('#badge_followup', res.counts.followup);
                        updateCount('#badge_negotiation', res.counts.negotiation);
                        updateCount('#badge_revision', res.counts.revision);
                        updateCount('#badge_deal', res.counts.deal);
                        updateCount('#badge_nodeal', res.counts.nodeal);
                        updateCount('#badge_expired', res.counts.expired);
                    }

                    if (res.csrf_hash) {
                        $('input[name="csrf_token"]').val(res.csrf_hash);
                    }
                }
            },
            error: function() {
                _deleteSubmitting = false;
                toastr.error("Terjadi kesalahan pada server.");
            }
        });
    });
});
</script>

<script src="<?= base_url('module_scripts/create_offer.js'); ?>" type="text/javascript"></script>
<script type="text/javascript">
$(document).ready(function() {

    // ─── Init datepicker and select2 when inline form opens ───
    $('#add_offer_form').on('shown.bs.collapse', function() {
        // Initialize select2
        $('#add_offer_form [data-plugin="select_hrm"]').select2({ width: '100%' });

        // Datepicker for inline form
        $('#add_offer_form .date-picker-inline').bootstrapMaterialDatePicker({
            weekStart: 0, time: false, clearButton: false, format: 'YYYY-MM-DD'
        });

        // Load first item row if container is empty
        if ($('#inline-item-list-container .item-row').length === 0) {
            jQuery.get(main_url + "offers/get_items", function(data) {
                $('#inline-item-list-container').append(data).fadeIn(400);
                update_total();
            });
        }
    });

    // Auto-fill perusahaan jika memilih pelanggan dari list
    $('#inline_customer_name_manual').on('input change', function() {
        var val = $(this).val();
        var opt = $('#inline_clients_datalist option').filter(function() {
            return $(this).val() === val;
        });
        if (opt.length && opt.data('company') && !$('#inline_customer_company').val()) {
            $('#inline_customer_company').val(opt.data('company'));
        }
    });

    // ─── Tambah Item Inline ───
    $('#add-inline-offer-item').on('click', function(e) {
        e.preventDefault();
        jQuery.get(main_url + "offers/get_items", function(data) {
            $('#inline-item-list-container').append(data).fadeIn(400);
        });
    });

    // ─── Reset inline form ───
    $('#btn-reset-inline-form').on('click', function() {
        $('#add_offer_inline_form')[0].reset();
        $('#add_offer_inline_form [data-plugin="select_hrm"]').val('').trigger('change');
        $('#inline-item-list-container').empty();
        jQuery.get(main_url + "offers/get_items", function(data) {
            $('#inline-item-list-container').append(data).fadeIn(400);
            update_total();
        });
    });

    // ─── Simpan Penawaran (Inline Form) ───
    var _inlineSubmitting = false;
    $('#btn-save-inline-offer').on('click', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        if (_inlineSubmitting) return;
        _inlineSubmitting = true;

        var form = $('#add_offer_inline_form');
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="feather icon-loader mr-1"></i> Menyimpan...');

        $.ajax({
            type: 'POST',
            url: form.attr('action'),
            data: form.serialize(),
            success: function(res) {
                _inlineSubmitting = false;
                btn.prop('disabled', false).html('<i class="feather icon-file-plus mr-1"></i> Simpan Penawaran');

                if (res.error && res.error !== '') {
                    toastr.error(res.error);
                    if (res.csrf_hash) $('input[name="csrf_token"]').val(res.csrf_hash);
                } else {
                    toastr.success(res.result);
                    if (res.csrf_hash) $('input[name="csrf_token"]').val(res.csrf_hash);

                    // Reload table
                    xin_offers_table.ajax.reload();

                    // Collapse & reset form
                    $('#add_offer_form').collapse('hide');
                    form[0].reset();
                    $('#inline-item-list-container').empty();
                    update_total();
                }
            },
            error: function() {
                _inlineSubmitting = false;
                btn.prop('disabled', false).html('<i class="feather icon-file-plus mr-1"></i> Simpan Penawaran');
                toastr.error('Terjadi kesalahan. Silakan coba lagi.');
            }
        });
    });

});
</script>
