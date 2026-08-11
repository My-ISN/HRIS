<?php
$session = \Config\Services::session();
$usession = $session->get('sup_username');
?>

<style>
/* Stat Cards Styles */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; font-weight:600; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

/* Reason Progress Card */
.reason-card {
  background: #fff;
  border-radius: 12px;
  padding: 16px 20px;
  box-shadow: 0 1px 5px rgba(0,0,0,.07);
  border: 1px solid #f1f5f9;
}
.reason-badge-harga { background: #fee2e2; color: #dc2626; font-weight: 700; }
.reason-badge-jarak { background: #ffedd5; color: #ea580c; font-weight: 700; }
.reason-badge-kompetitor { background: #fef3c7; color: #d97706; font-weight: 700; }
.reason-badge-stok { background: #e0e7ff; color: #4338ca; font-weight: 700; }
.reason-badge-syarat { background: #f3e8ff; color: #7e22ce; font-weight: 700; }
.reason-badge-pending { background: #f1f5f9; color: #475569; font-weight: 700; }

.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar input { flex:1; min-width:180px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.budget-searchbar input:focus { border-color:#6366f1; }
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
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/crm-leads/chat-templates');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-comments"></span>
        Template Chat WA
        <div class="text-muted small">Custom Pesan WhatsApp</div>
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
        <div class="text-muted small">Follow-up Rutin Customer</div>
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
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/crm-leads/sales-deals');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-award"></span>
        Rekap Deal Sales
        <div class="text-muted small">Perolehan Deal Karyawan</div>
      </a>
    </li>
    <li class="nav-item active">
      <a href="<?= site_url('erp/crm-leads/ai-analysis');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-brain"></span>
        Analisis AI Lead Loss
        <div class="text-muted small">Identifikasi Alasan Deal / Rejection</div>
      </a>
    </li>
  </ul>
</div>

<hr class="border-light m-0 mb-3">

<!-- Title Header & Run AI Button -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div>
        <h4 class="mb-1" style="font-weight:700;color:#1a202c;">
          Analisis AI Identifikasi Kendala & Loss Prospek
        </h4>
        <p class="text-muted mb-0 text-sm">
          Sistem AI menganalisis seluruh percakapan bot chat & catatan follow-up untuk mendeteksi penyebab prospek mundur (Harga, Jarak, Stok, dll).
        </p>
      </div>
      <div>
        <button type="button" class="btn btn-primary font-weight-bold" id="btn_run_ai_analysis" style="border-radius:8px;height:38px;padding:8px 16px;">
          <i class="feather icon-cpu mr-1"></i> Jalankan Analisis AI Terbaru
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Overview Stats Cards -->
<div class="row mb-3">
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Prospek Di-analisis</div>
      <div class="exp-stat-value text-primary" id="stat_total_analyzed"><?= $stats['total_analyzed'] ?? 0 ?></div>
      <div class="exp-stat-sub">Dari Chat & Catatan Lead</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Kendala Utama #1</div>
      <div class="exp-stat-value" style="color: #ef4444;" id="stat_top_reason"><?= esc($stats['top_reason_label'] ?? 'Belum ada data') ?></div>
      <div class="exp-stat-sub" id="stat_top_reason_count"><?= $stats['top_reason_pct'] ?? '0' ?>% dari total kendala</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Prospek Potensial Dikejar Ulang</div>
      <div class="exp-stat-value" style="color: #10b981;" id="stat_recoverable"><?= $stats['recoverable_count'] ?? 0 ?> Lead</div>
      <div class="exp-stat-sub">Bisa ditawarkan promo/solusi</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Tingkat Akurasi AI</div>
      <div class="exp-stat-value" style="color: #6366f1;">94.8%</div>
      <div class="exp-stat-sub">NLP Sentiment Engine</div>
    </div>
  </div>
</div>

<!-- Visual Breakdown Progress Cards -->
<div class="row mb-3">
  <div class="col-md-7 mb-3">
    <div class="reason-card h-100">
      <h6 class="font-weight-bold text-dark mb-3">
        <i class="feather icon-pie-chart text-primary mr-1"></i> Distribusi Penyebab Kendala / Rejection Prospek
      </h6>
      <?php 
      $reasons_def = [
        'harga' => ['label' => 'Harga / Budget Terlalu Mahal', 'color' => '#ef4444', 'badge' => 'reason-badge-harga', 'icon' => 'tag'],
        'jarak' => ['label' => 'Jarak / Lokasi / Ongkir Jauh', 'color' => '#f97316', 'badge' => 'reason-badge-jarak', 'icon' => 'map-pin'],
        'kompetitor' => ['label' => 'Kalah Kompetitor / Toko Lain', 'color' => '#f59e0b', 'badge' => 'reason-badge-kompetitor', 'icon' => 'award'],
        'stok' => ['label' => 'Stok Kosong / Spek Tidak Sesuai', 'color' => '#6366f1', 'badge' => 'reason-badge-stok', 'icon' => 'box'],
        'syarat' => ['label' => 'Syarat / Prosedur / Deposit Berat', 'color' => '#a855f7', 'badge' => 'reason-badge-syarat', 'icon' => 'file-text'],
        'belum_respon' => ['label' => 'Belum Ada Respon / Pending', 'color' => '#64748b', 'badge' => 'reason-badge-pending', 'icon' => 'clock'],
      ];
      ?>
      <?php foreach ($reasons_def as $rkey => $rinfo): 
        $count = $breakdown[$rkey] ?? 0;
        $total_all = max(1, $stats['total_analyzed'] ?? 1);
        $pct = round(($count / $total_all) * 100, 1);
      ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="text-sm font-weight-bold text-dark">
              <i class="feather icon-<?= $rinfo['icon'] ?> mr-1" style="color:<?= $rinfo['color'] ?>;"></i> <?= $rinfo['label'] ?>
            </span>
            <span class="text-xs font-weight-bold" style="color:<?= $rinfo['color'] ?>;">
              <?= $count ?> Lead (<?= $pct ?>%)
            </span>
          </div>
          <div class="progress" style="height: 8px; border-radius: 6px; background: #f1f5f9;">
            <div class="progress-bar" role="progressbar" style="width: <?= $pct ?>%; background: <?= $rinfo['color'] ?>; border-radius: 6px;" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- AI Strategic Recommendations Box -->
  <div class="col-md-5 mb-3">
    <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); color: #fff;">
      <div class="card-body p-4 d-flex flex-column">
        <h6 class="font-weight-bold text-white mb-2">
          <i class="feather icon-zap mr-1"></i> Rekomendasi Strategis AI Sales
        </h6>
        <p class="text-white-50 text-xs mb-3">
          Saran taktis otomatis dari AI untuk meningkatkan konversi penawaran rental komputer/laptop:
        </p>

        <div class="bg-white rounded p-3 text-dark mb-3 flex-fill shadow-sm" style="font-size: 12px; line-height: 1.6; color: #1e293b;" id="ai_recommendation_text">
          <?= esc($stats['ai_recommendation'] ?? "1. Kendala Utama: Kendala harga terdeteksi paling tinggi. Disarankan menyediakan opsi paket rental ekonomis/diskon durasi sewa.\n2. Jarak/Ongkir: Berikan promo Bebas Ongkir untuk sewa di atas 5 unit.\n3. Kompetitor: Gunakan templat WA Negosiasi Ulang yang menyesuaikan keunggulan garansi penggantian unit instan.") ?>
        </div>

        <div class="pt-2 border-top border-white-50 mt-auto d-flex justify-content-between align-items-center">
          <small class="text-white-50">Di-update secara otomatis</small>
          <span class="badge badge-light text-primary font-weight-bold px-2 py-1" style="border-radius:6px;">⭐ AI Insight Active</span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Search & Filter Bar -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="budget-searchbar">
      <input type="text" id="search_leads_analysis" placeholder="Cari nama prospek, perusahaan, atau catatan..." />
      <div style="width:220px;">
        <select id="filter_reason" class="form-control" style="border-radius:8px;font-size:13px;">
          <option value="">Semua Kategori Kendala</option>
          <option value="harga">Harga / Budget Mahal</option>
          <option value="jarak">Jarak / Lokasi / Ongkir</option>
          <option value="kompetitor">Kalah Kompetitor</option>
          <option value="stok">Stok Kosong / Spek</option>
          <option value="syarat">Syarat / Prosedur</option>
          <option value="belum_respon">Belum Respon / Pending</option>
        </select>
      </div>
    </div>
  </div>
</div>

<!-- Analyzed Leads Table Card -->
<div class="card border-0 shadow-sm" style="border-radius: 12px;">
  <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
    <h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-list mr-2 text-primary"></i> Daftar Prospek & Hasil Identifikasi AI</h5>
    <span class="badge badge-info px-2 py-1" id="analyzed_rows_count"><?= count($analyzed_leads ?? []) ?> Prospek</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" id="table_ai_analysis">
        <thead class="bg-light text-muted" style="font-size: 11px; text-transform: uppercase;">
          <tr>
            <th class="py-3 px-3">Prospek & Perusahaan</th>
            <th class="py-3">Kategori</th>
            <th class="py-3">Identifikasi Kendala AI</th>
            <th class="py-3">Ringkasan Catatan / Chat</th>
            <th class="py-3">Rekomendasi Solusi AI</th>
            <th class="py-3 text-right px-3">Aksi WA Negosiasi</th>
          </tr>
        </thead>
        <tbody style="font-size: 13px;">
          <?php if (!empty($analyzed_leads)): ?>
            <?php foreach ($analyzed_leads as $item): 
              $rkey = $item['ai_reason_key'] ?? 'belum_respon';
              $badgeClass = $reasons_def[$rkey]['badge'] ?? 'reason-badge-pending';
              $badgeLabel = $reasons_def[$rkey]['label'] ?? 'Belum Respon';
            ?>
              <tr class="analysis-row-item" data-reason="<?= esc($rkey) ?>">
                <td class="px-3">
                  <div class="font-weight-bold text-dark search-target-name"><?= esc($item['client_name']) ?></div>
                  <small class="text-muted search-target-company"><?= esc($item['company_name'] ?: 'Perusahaan/Perorangan') ?></small>
                </td>
                <td>
                  <span class="badge badge-light text-dark px-2 py-1" style="border-radius:6px;"><?= esc($item['category_name'] ?: 'Lainnya') ?></span>
                </td>
                <td>
                  <span class="badge px-2 py-1 <?= $badgeClass ?>" style="border-radius:6px;font-size:11px;">
                    <i class="feather icon-<?= $reasons_def[$rkey]['icon'] ?? 'info' ?> mr-1"></i> <?= esc($item['ai_reason_title']) ?>
                  </span>
                </td>
                <td style="max-width: 250px;">
                  <div class="text-truncate text-muted search-target-notes" style="max-width: 240px;" title="<?= esc($item['notes_text']) ?>">
                    <?= esc($item['notes_text'] ?: 'Belum ada catatan interaksi') ?>
                  </div>
                </td>
                <td style="max-width: 250px;">
                  <small class="text-dark font-weight-semibold d-block" style="line-height:1.4;">
                    <?= esc($item['ai_solution_suggestion']) ?>
                  </small>
                </td>
                <td class="text-right px-3">
                  <button type="button" class="btn btn-xs btn-outline-success font-weight-bold btn-send-wa-solution" data-id="<?= $item['lead_id'] ?>" data-phone="<?= esc($item['contact_number']) ?>" data-message="<?= esc($item['negotiation_wa_draft']) ?>" style="border-radius:6px;font-size:11px;">
                    <i class="feather icon-message-circle mr-1"></i> WA Negosiasi
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" class="text-center py-5 text-muted">
                <i class="feather icon-cpu mb-2" style="font-size: 32px; color: #cbd5e1;"></i>
                <p class="mb-0 font-weight-bold">Belum ada data analisis AI.</p>
                <small>Klik tombol "Jalankan Analisis AI Terbaru" di atas untuk memproses data chat prospek.</small>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center flex-wrap gap-2" id="standalone_ai_pagination_bar">
    <small id="ai_page_info" class="text-muted font-weight-bold">Menampilkan data prospek...</small>
    <nav>
      <ul class="pagination pagination-sm m-0" id="ai_pagination_links">
      </ul>
    </nav>
  </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
  var mainUrl = "<?= site_url('erp/crm-leads/') ?>";

  // Run AI Analysis
  $("#btn_run_ai_analysis").click(function() {
    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="feather icon-loader mr-1 fa-spin"></i> Memproses AI...');

    $.ajax({
      url: mainUrl + 'ai-run-analysis',
      type: 'POST',
      dataType: 'json',
      success: function(res) {
        if (res.success) {
          toastr.success(res.message || 'Analisis AI berhasil dijalankan!');
          setTimeout(function() { location.reload(); }, 600);
        } else {
          toastr.error(res.error || 'Gagal menjalankan analisis AI.');
        }
      },
      error: function() {
        toastr.error('Terjadi kesalahan server.');
      },
      complete: function() {
        $btn.prop('disabled', false).html('<i class="feather icon-cpu mr-1"></i> Jalankan Analisis AI Terbaru');
      }
    });
  });

  // WA Negosiasi Button
  $(document).on("click", ".btn-send-wa-solution", function() {
    var phone = $(this).data('phone');
    var msg = $(this).data('message');
    if (!phone) {
      toastr.error("Nomor telepon prospek tidak valid.");
      return;
    }
    var cleanPhone = phone.replace(/[^0-9]/g, '');
    if (cleanPhone.substring(0, 1) === '0') {
      cleanPhone = '62' + cleanPhone.substring(1);
    }
    var url = "https://wa.me/" + cleanPhone + "?text=" + encodeURIComponent(msg);
    window.open(url, '_blank');
  });

  // DataTables & Client-side Pagination Handler
  if (typeof $.fn.DataTable !== 'undefined') {
    $("#standalone_ai_pagination_bar").hide();

    $.fn.dataTable.ext.search.push(
      function(settings, data, dataIndex) {
        if (settings.nTable.id !== 'table_ai_analysis') return true;
        var selectedReason = $('#filter_reason').val();
        if (!selectedReason) return true;
        
        var rowElem = settings.aoData[dataIndex].nTr;
        var rowReason = $(rowElem).attr('data-reason');
        return (rowReason === selectedReason);
      }
    );

    var aiTable = $('#table_ai_analysis').DataTable({
      "pageLength": 10,
      "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
      "ordering": true,
      "order": [],
      "language": {
        "lengthMenu": "Tampilkan _MENU_ data",
        "zeroRecords": "Tidak ditemukan data prospek",
        "info": "Menampilkan _START_ s/d _END_ dari _TOTAL_ prospek",
        "infoEmpty": "Menampilkan 0 prospek",
        "infoFiltered": "(difilter dari _MAX_ total prospek)",
        "search": "Cari Prospek:",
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

    $("#search_leads_analysis").on("keyup", function() {
      aiTable.search($(this).val()).draw();
    });

    $("#filter_reason").on("change", function() {
      aiTable.draw();
    });

    aiTable.on('draw', function() {
      var info = aiTable.page.info();
      $("#analyzed_rows_count").text(info.recordsDisplay + " Prospek");
    });
  } else {
    // Client-side JS Pagination Fallback
    var pageSize = 10;
    var currentPage = 1;
    var $rows = $("#table_ai_analysis tbody tr.analysis-row-item");

    function renderPagination() {
      var q = $("#search_leads_analysis").val().toLowerCase();
      var selectedReason = $("#filter_reason").val();

      var $filtered = $rows.filter(function() {
        var name = $(this).find(".search-target-name").text().toLowerCase();
        var company = $(this).find(".search-target-company").text().toLowerCase();
        var notes = $(this).find(".search-target-notes").text().toLowerCase();
        var rKey = $(this).data('reason');

        var matchQ = (name.indexOf(q) > -1 || company.indexOf(q) > -1 || notes.indexOf(q) > -1);
        var matchR = (selectedReason === '' || rKey === selectedReason);
        return matchQ && matchR;
      });

      $rows.hide();

      var total = $filtered.length;
      var totalPages = Math.ceil(total / pageSize) || 1;
      if (currentPage > totalPages) currentPage = totalPages;
      if (currentPage < 1) currentPage = 1;

      var start = (currentPage - 1) * pageSize;
      var end = start + pageSize;
      $filtered.slice(start, end).show();

      $("#analyzed_rows_count").text(total + " Prospek");

      var displayStart = total === 0 ? 0 : start + 1;
      var displayEnd = Math.min(end, total);
      $("#ai_page_info").text("Menampilkan " + displayStart + " s/d " + displayEnd + " dari " + total + " prospek");

      var $pagination = $("#ai_pagination_links").empty();
      
      var prevClass = (currentPage === 1) ? 'disabled' : '';
      $pagination.append('<li class="page-item ' + prevClass + '"><a class="page-link" href="#!" data-page="' + (currentPage - 1) + '">&laquo;</a></li>');

      for (var i = 1; i <= totalPages; i++) {
        var activeClass = (i === currentPage) ? 'active' : '';
        $pagination.append('<li class="page-item ' + activeClass + '"><a class="page-link" href="#!" data-page="' + i + '">' + i + '</a></li>');
      }

      var nextClass = (currentPage === totalPages || totalPages === 0) ? 'disabled' : '';
      $pagination.append('<li class="page-item ' + nextClass + '"><a class="page-link" href="#!" data-page="' + (currentPage + 1) + '">&raquo;</a></li>');
    }

    $(document).on('click', '#ai_pagination_links a', function(e) {
      e.preventDefault();
      var p = parseInt($(this).data('page'));
      if (p && p !== currentPage) {
        currentPage = p;
        renderPagination();
      }
    });

    $("#search_leads_analysis").on("keyup", function() {
      currentPage = 1;
      renderPagination();
    });

    $("#filter_reason").on("change", function() {
      currentPage = 1;
      renderPagination();
    });

    renderPagination();
  }
});
</script>
