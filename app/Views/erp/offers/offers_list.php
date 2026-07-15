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
.exp-stat-label { font-size:11px; color:#8492a6; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

/* Filter Bar */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar select, .budget-searchbar button { height: 38px; border-radius: 8px; font-size: 13px; }
</style>

<!-- Title Bar -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Penawaran & Tracking
      </h4>
      <a href="<?= site_url('erp/offers/create'); ?>" class="btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Buat Penawaran Baru
      </a>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards -->
<div class="row mb-3">
    <!-- All Offers Card -->
    <div class="col-xl-3 col-md-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Penawaran</div>
            <div class="exp-stat-value text-primary"><?= $count_all; ?></div>
            <div class="exp-stat-sub">Semua dokumen</div>
        </div>
    </div>
    <!-- Deal Card -->
    <div class="col-xl-3 col-md-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Deal</div>
            <div class="exp-stat-value text-success"><?= $count_deal; ?></div>
            <div class="exp-stat-sub">Telah deal / closing</div>
        </div>
    </div>
    <!-- Negosiasi & Follow Up -->
    <div class="col-xl-3 col-md-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Negosiasi & Follow Up</div>
            <div class="exp-stat-value text-warning"><?= $count_negotiation + $count_followup; ?></div>
            <div class="exp-stat-sub">Sedang proses</div>
        </div>
    </div>
    <!-- Expired Card -->
    <div class="col-xl-3 col-md-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Kedaluwarsa (Expired)</div>
            <div class="exp-stat-value text-danger"><?= $count_expired; ?></div>
            <div class="exp-stat-sub">Batas waktu terlewati</div>
        </div>
    </div>
</div>

<!-- Detailed Status Summary Bar -->
<div class="row mb-3">
  <div class="col-12">
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
      <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap justify-content-between text-center align-items-center">
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Draft</span>
            <span class="badge badge-light-secondary font-weight-bold" style="font-size: 13px;"><?= $count_draft; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Sudah Dikirim</span>
            <span class="badge badge-light-primary font-weight-bold" style="font-size: 13px;"><?= $count_sent; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Menunggu Respon</span>
            <span class="badge badge-light-warning font-weight-bold" style="font-size: 13px;"><?= $count_waiting; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Follow Up</span>
            <span class="badge badge-light-info font-weight-bold" style="font-size: 13px;"><?= $count_followup; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Negosiasi</span>
            <span class="badge badge-light-dark font-weight-bold" style="font-size: 13px;"><?= $count_negotiation; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Revisi</span>
            <span class="badge badge-light-warning font-weight-bold" style="font-size: 13px;"><?= $count_revision; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Deal</span>
            <span class="badge badge-light-success font-weight-bold" style="font-size: 13px;"><?= $count_deal; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Tidak Deal</span>
            <span class="badge badge-light-danger font-weight-bold" style="font-size: 13px;"><?= $count_nodeal; ?></span>
          </div>
          <div class="px-2 py-1">
            <span class="text-muted d-block" style="font-size: 11px;">Expired</span>
            <span class="badge badge-light-danger font-weight-bold" style="font-size: 13px;"><?= $count_expired; ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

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
});
</script>
