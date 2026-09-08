<?php
$session = \Config\Services::session();
$usession = $session->get('sup_username');
?>

<style>
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }
</style>

<!-- Wizard-like Top Navigation Tabs -->
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/crm-leads');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-users"></span>
        CRM Prospek
        <div class="text-muted small">Manage Prospek / Leads</div>
      </a>
    </li>
    <?php 
    $UsersModel = new \App\Models\UsersModel();
    $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    $is_company = ($user_info && $user_info['user_type'] == 'company');
    if ($is_company || in_array('crm_customers1', staff_role_resource())): 
    ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/crm-customers');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-user-check"></span>
        CRM Customer
        <div class="text-muted small">Follow-up Rutin Customer (3 Bulan)</div>
      </a>
    </li>
    <?php endif; ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/crm-leads/categories');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-tags"></span>
        Kategori Dinamis
        <div class="text-muted small">Manage Lead Categories</div>
      </a>
    </li>
    <li class="nav-item active">
      <a href="<?= site_url('erp/crm-leads/sales-deals');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-award"></span>
        Rekap Deal Sales
        <div class="text-muted small">Perolehan Deal Karyawan</div>
      </a>
    </li>
  </ul>
</div>

<hr class="border-light m-0 mb-3">

<!-- Title Header -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Rekap Perolehan Deal Sales / Karyawan
      </h4>
      <div>
        <a href="<?= site_url('erp/crm-leads'); ?>" class="btn btn-outline-secondary btn-sm font-weight-bold">
          <i class="feather icon-arrow-left mr-1"></i> Kembali ke CRM Prospek
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Overview Stats Cards -->
<div class="row mb-3 align-items-stretch">
  <div class="col-xl-2 col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label"><i class="feather icon-clock mr-1 text-warning"></i>Follow-Up Hari Ini</div>
      <div class="exp-stat-value text-warning"><?= $total_followup_today ?? 0 ?></div>
      <div class="exp-stat-sub"><?= date('d M Y') ?></div>
    </div>
  </div>
  <div class="col-xl-2 col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label"><i class="feather icon-message-circle mr-1 text-info"></i>Follow-Up Bulan Ini</div>
      <div class="exp-stat-value text-info"><?= $total_followup_this_month ?? 0 ?></div>
      <div class="exp-stat-sub"><?= date('M Y') ?></div>
    </div>
  </div>
  <div class="col-xl-2 col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label"><i class="feather icon-calendar mr-1 text-primary"></i>Follow-Up Tahun Ini</div>
      <div class="exp-stat-value text-primary"><?= $total_followup_this_year ?? 0 ?></div>
      <div class="exp-stat-sub">Tahun <?= date('Y') ?></div>
    </div>
  </div>
  <div class="col-xl-2 col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label"><i class="feather icon-list mr-1" style="color:#8b5cf6;"></i>Follow-Up Total</div>
      <div class="exp-stat-value text-purple" style="color:#8b5cf6;"><?= $total_followup_overall ?? 0 ?></div>
      <div class="exp-stat-sub">Semua riwayat</div>
    </div>
  </div>
  <div class="col-xl-2 col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label"><i class="feather icon-check-circle mr-1 text-success"></i>Deal Bulan Ini</div>
      <div class="exp-stat-value text-success"><?= $total_deal_this_month ?? 0 ?></div>
      <div class="exp-stat-sub"><?= date('M Y') ?></div>
    </div>
  </div>
  <div class="col-xl-2 col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card h-100">
      <div class="exp-stat-label"><i class="feather icon-trending-up mr-1" style="color:#059669;"></i>Deal Tahun Ini</div>
      <div class="exp-stat-value" style="color:#059669;"><?= $total_deal_this_year ?? 0 ?></div>
      <div class="exp-stat-sub">Tahun <?= date('Y') ?></div>
    </div>
  </div>
</div>

<!-- Staff Deal Breakdown Card -->
<div class="card mb-4 shadow-sm border-0" style="border-radius: 12px; background: #fff;">
  <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h6 class="m-0 font-weight-bold text-dark">
      <i class="feather icon-award text-warning mr-1" style="font-size: 18px;"></i> Daftar Rekap Deal & Follow-Up Per Karyawan
      <span class="badge badge-light-primary ml-1" style="font-size: 11px;">Urutan Follow-Up Terbanyak</span>
    </h6>
    <div style="width: 250px;">
      <input type="text" id="search_staff_deal" class="form-control form-control-sm" placeholder="Cari nama karyawan...">
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-striped mb-0 text-sm align-middle" id="table_staff_deals">
        <thead class="bg-light">
          <tr>
            <th style="width: 4%; text-align: center;">No</th>
            <th>Nama Karyawan / Sales</th>
            <th style="width: 13%; text-align: center;">Follow-Up (Hari Ini)</th>
            <th style="width: 13%; text-align: center;">Follow-Up (Bulan Ini)</th>
            <th style="width: 13%; text-align: center;">Follow-Up (Tahun Ini)</th>
            <th style="width: 12%; text-align: center;">Follow-Up (Total)</th>
            <th style="width: 11%; text-align: center;">Deal (Bulan Ini)</th>
            <th style="width: 11%; text-align: center;">Deal (Tahun Ini)</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($staff_deal_stats)): ?>
            <?php $no = 1; foreach ($staff_deal_stats as $st): ?>
              <tr class="staff-row">
                <td class="text-center font-weight-bold"><?= $no++ ?></td>
                <td class="staff-name-td">
                  <div class="d-flex align-items-center">
                    <div class="avatar-sm rounded-circle bg-light-primary text-primary font-weight-bold d-flex align-items-center justify-content-center mr-2" style="width:32px; height:32px; font-size:13px;">
                      <?= strtoupper(substr($st['name'], 0, 1)) ?>
                    </div>
                    <div>
                      <strong class="text-dark staff-name"><?= esc($st['name']) ?></strong>
                      <?php if ($st['user_type'] === 'company'): ?>
                        <span class="badge badge-light-secondary ml-1" style="font-size: 10px;">Admin</span>
                      <?php endif; ?>
                    </div>
                  </div>
                </td>
                <td class="text-center">
                  <span class="badge badge-light-warning font-weight-bold px-2 py-1" style="font-size: 12px;">
                    <i class="feather icon-clock mr-1"></i> <?= $st['followups_today'] ?> Follow-Up
                  </span>
                </td>
                <td class="text-center">
                  <span class="badge badge-light-info font-weight-bold px-2 py-1" style="font-size: 12px;">
                    <i class="feather icon-message-circle mr-1"></i> <?= $st['followups_month'] ?> Follow-Up
                  </span>
                </td>
                <td class="text-center">
                  <span class="badge badge-light-primary font-weight-bold px-2 py-1" style="font-size: 12px;">
                    <i class="feather icon-calendar mr-1"></i> <?= $st['followups_year'] ?> Follow-Up
                  </span>
                </td>
                <td class="text-center">
                  <span class="badge badge-light-secondary font-weight-bold px-2 py-1" style="font-size: 12px; color:#6b7280; background:#f3f4f6;">
                    <i class="feather icon-list mr-1"></i> <?= $st['total_followups'] ?> Total
                  </span>
                </td>
                <td class="text-center">
                  <span class="badge badge-light-success font-weight-bold px-2 py-1" style="font-size: 12px;">
                    <i class="feather icon-check-circle mr-1"></i> <?= $st['deals_month'] ?> Deal
                  </span>
                </td>
                <td class="text-center">
                  <span class="badge badge-light-success font-weight-bold px-2 py-1" style="font-size: 12px; border:1px solid #bbf7d0;">
                    <i class="feather icon-trending-up mr-1"></i> <?= $st['deals_year'] ?> Deal
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="8" class="text-center text-muted py-4">Belum ada data karyawan.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center flex-wrap gap-2" id="standalone_pagination_bar">
    <small id="page_info" class="text-muted font-weight-bold">Menampilkan data karyawan...</small>
    <nav>
      <ul class="pagination pagination-sm m-0" id="pagination_links">
      </ul>
    </nav>
  </div>
</div>

<script type="text/javascript">
  $(document).ready(function(){
    if (typeof $.fn.DataTable !== 'undefined') {
      // Hide fallback manual pagination bar if DataTables is active
      $("#standalone_pagination_bar").hide();

      var staffTable = $('#table_staff_deals').DataTable({
        "pageLength": 10,
        "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
        "ordering": true,
        "order": [], // Preserves PHP sorting (ordered by total follow-ups DESC)
        "language": {
          "lengthMenu": "Tampilkan _MENU_ data",
          "zeroRecords": "Tidak ditemukan data karyawan",
          "info": "Menampilkan _START_ s/d _END_ dari _TOTAL_ karyawan",
          "infoEmpty": "Menampilkan 0 karyawan",
          "infoFiltered": "(difilter dari _MAX_ total)",
          "search": "Cari Karyawan:",
          "paginate": {
            "first": "Awal",
            "last": "Akhir",
            "next": "&raquo;",
            "previous": "&laquo;"
          }
        },
        "dom": "<'row p-3 align-items-center'<'col-sm-6'l><'col-sm-6'f>>" +
               "<'row'<'col-sm-12'tr>>" +
               "<'row p-3 align-items-center'<'col-sm-5'i><'col-sm-7'p>>"
      });

      // Synchronize header search box with DataTable
      $("#search_staff_deal").on("keyup", function() {
        staffTable.search($(this).val()).draw();
      });
    } else {
      // Client-side JS Pagination Fallback
      var pageSize = 10;
      var currentPage = 1;
      var $rows = $("#table_staff_deals tbody tr.staff-row");

      function renderPagination() {
        var searchTerm = $("#search_staff_deal").val().toLowerCase();
        var filteredRows = $rows.filter(function() {
          return $(this).find(".staff-name").text().toLowerCase().indexOf(searchTerm) > -1;
        });

        var totalFiltered = filteredRows.length;
        var totalPages = Math.ceil(totalFiltered / pageSize) || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        $rows.hide();
        var start = (currentPage - 1) * pageSize;
        var end = start + pageSize;
        filteredRows.slice(start, end).show();

        $("#page_info").html("Menampilkan <b>" + (totalFiltered > 0 ? start + 1 : 0) + "</b> sampai <b>" + Math.min(end, totalFiltered) + "</b> dari <b>" + totalFiltered + "</b> karyawan");

        var navHtml = "";
        navHtml += '<li class="page-item ' + (currentPage === 1 ? 'disabled' : '') + '"><a class="page-link" href="#" data-page="' + (currentPage - 1) + '">&laquo; Prev</a></li>';
        for (var p = 1; p <= totalPages; p++) {
          if (p === 1 || p === totalPages || (p >= currentPage - 2 && p <= currentPage + 2)) {
            navHtml += '<li class="page-item ' + (p === currentPage ? 'active' : '') + '"><a class="page-link" href="#" data-page="' + p + '">' + p + '</a></li>';
          } else if (p === currentPage - 3 || p === currentPage + 3) {
            navHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
          }
        }
        navHtml += '<li class="page-item ' + (currentPage === totalPages ? 'disabled' : '') + '"><a class="page-link" href="#" data-page="' + (currentPage + 1) + '">Next &raquo;</a></li>';
        $("#pagination_links").html(navHtml);
      }

      $(document).on("click", "#pagination_links a", function(e) {
        e.preventDefault();
        var targetPage = parseInt($(this).data("page"));
        if (targetPage && !$(this).parent().hasClass("disabled")) {
          currentPage = targetPage;
          renderPagination();
        }
      });

      $("#search_staff_deal").on("keyup", function() {
        currentPage = 1;
        renderPagination();
      });

      renderPagination();
    }
  });
</script>
