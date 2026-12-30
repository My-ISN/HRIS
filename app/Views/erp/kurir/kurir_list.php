<?php
/**
 * View: erp/kurir/kurir_list.php
 * Laporan Pengantaran Kurir & Monitoring Ongkos Kirim
 * Design standard: ERP Bugs / Modern Clean Theme
 */
?>
<style>
/* Stat Cards — Mengikuti style bugs_list */
.exp-stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 16px 20px;
    box-shadow: 0 1px 5px rgba(0,0,0,.07);
    border: none;
    transition: all 0.2s ease-in-out;
}
.exp-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,.1);
}
.exp-stat-label {
    font-size: 11px;
    color: #8492a6;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .4px;
}
.exp-stat-value {
    font-size: 22px;
    font-weight: 700;
    margin-top: 4px;
    line-height: 1.2;
}
.exp-stat-sub {
    font-size: 11px;
    color: #8492a6;
    margin-top: 2px;
}

/* Filter Card */
.kurir-filter-card {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 1px 4px rgba(0,0,0,.06);
    border: none;
    margin-bottom: 16px;
}

/* Leaderboard Ranking Item */
.rank-item {
    padding: 12px 14px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #eef2f6;
    margin-bottom: 10px;
    transition: all 0.2s ease;
}
.rank-item:hover {
    background: #f1f5f9;
    border-color: #e2e8f0;
}
.rank-progress {
    height: 6px;
    border-radius: 6px;
    background: #e2e8f0;
    overflow: hidden;
    margin-top: 6px;
}
.rank-progress-bar {
    height: 100%;
    border-radius: 6px;
    background: linear-gradient(90deg, #6366f1, #8b5cf6);
    transition: width 0.5s ease;
}

/* Custom Table Layout Fix to prevent column overlapping */
#tbl-kurir {
    width: 100% !important;
    table-layout: fixed;
    border-collapse: collapse !important;
}
#tbl-kurir th, #tbl-kurir td {
    vertical-align: middle !important;
    font-size: 13px;
    word-break: break-word;
    white-space: normal;
    padding: 12px 10px !important;
}
#tbl-kurir td .alamat-cell {
    font-size: 12px;
    color: #475569;
    line-height: 1.4;
    max-height: 48px;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

/* Badges styling */
.badge-light-primary { background-color: rgba(99, 102, 241, 0.12); color: #6366f1; }
.badge-light-success { background-color: rgba(16, 185, 129, 0.12); color: #10b981; }
.badge-light-warning { background-color: rgba(245, 158, 11, 0.12); color: #f59e0b; }
.badge-light-info    { background-color: rgba(6, 182, 212, 0.12); color: #0891b2; }
.badge-light-danger  { background-color: rgba(239, 68, 68, 0.12); color: #ef4444; }
.badge-light-secondary{ background-color: #f1f5f9; color: #64748b; }
</style>

<!-- Title Header -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        <i class="feather icon-truck mr-2 text-primary"></i>Laporan Pengantaran Kurir
      </h4>
      <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
        <a href="<?= site_url('erp/kurir/driver') ?>" class="btn btn-sm btn-outline-success" style="border-radius:8px;font-weight:600;">
          <i class="feather icon-navigation mr-1"></i>Mode GPS Kurir
        </a>
        <?php if (!empty($is_company)): ?>
        <a href="<?= site_url('erp/kurir/tracking') ?>" class="btn btn-sm btn-primary" style="border-radius:8px;font-weight:600;">
          <i class="feather icon-map-pin mr-1"></i>Live Tracking &amp; Rute
        </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Filter Bar -->
<div class="card kurir-filter-card">
  <div class="card-body py-3">
    <div class="row align-items-end">
      <div class="col-lg-4 col-md-6 col-sm-6 mb-2 mb-md-0">
        <label class="font-weight-bold" style="font-size: 12px; color: #4e5d78; margin-bottom: 4px;">Pilih Bulan</label>
        <select id="filter_bulan" class="form-control" style="border-radius:8px;font-size:13px;height:38px;">
          <option value="all">Semua Bulan</option>
          <?php
          $bulan_indo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
          ];
          $current_ym = date('Y-m');
          for ($i = 0; $i < 12; $i++) {
            $ym = date('Y-m', strtotime("-$i month"));
            $thn = date('Y', strtotime("-$i month"));
            $bln = (int)date('m', strtotime("-$i month"));
            $nama_bln = ($bulan_indo[$bln] ?? '') . ' ' . $thn;
            $sel = ($ym === $current_ym) ? 'selected' : '';
            echo "<option value=\"{$ym}\" {$sel}>{$nama_bln}</option>";
          }
          ?>
        </select>
      </div>
      <div class="col-lg-4 col-md-6 col-sm-6 mb-2 mb-md-0">
        <label class="font-weight-bold" style="font-size: 12px; color: #4e5d78; margin-bottom: 4px;">Pilih Kurir</label>
        <select id="filter_kurir" class="form-control" style="border-radius:8px;font-size:13px;height:38px;">
          <option value="0">Semua Kurir</option>
        </select>
      </div>
      <div class="col-lg-4 col-md-12 col-sm-12">
        <button class="btn btn-primary btn-block" id="btn_filter" style="border-radius:8px;font-weight:600;height:38px;display:inline-flex;align-items:center;justify-content:center;">
          <i class="feather icon-filter mr-1"></i>Terapkan Filter
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Overview Stats Cards -->
<div class="row mb-3">
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Ongkos Kirim</div>
      <div class="exp-stat-value text-primary" id="stat-ongkir">Rp 0</div>
      <div class="exp-stat-sub">Akumulasi ongkir kurir</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Tugas Kurir</div>
      <div class="exp-stat-value" style="color:#6366f1;" id="stat-antar">0</div>
      <div class="exp-stat-sub">Scan pengantaran & jemput</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Selesai / Terjemput</div>
      <div class="exp-stat-value text-success" id="stat-selesai">0</div>
      <div class="exp-stat-sub">Status rental completed</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Kurir Bertugas</div>
      <div class="exp-stat-value text-warning" id="stat-kurir">0</div>
      <div class="exp-stat-sub">Kurir aktif dalam periode</div>
    </div>
  </div>
</div>

<!-- Charts & Leaderboard Row -->
<div class="row mb-3">
  <!-- Tren Chart -->
  <div class="col-lg-7 mb-3">
    <div class="card h-100" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color: #2e3a59; font-size:15px;">
          <i class="feather icon-bar-chart-2 mr-2 text-primary"></i>Tren Ongkos Kirim Harian
        </h5>
      </div>
      <div class="card-body">
        <div style="position: relative; height: 260px;">
          <canvas id="chart-tren"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- Ranking Kurir -->
  <div class="col-lg-5 mb-3">
    <div class="card h-100" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color: #2e3a59; font-size:15px;">
          <i class="feather icon-award mr-2 text-warning"></i>Ranking & Pendapatan Kurir
        </h5>
      </div>
      <div class="card-body p-3" id="kurir-ranking" style="max-height: 290px; overflow-y: auto;">
        <div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary"></div> Memuat ranking...</div>
      </div>
    </div>
  </div>
</div>

<!-- Data Table Card -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
    <h5 class="m-0 font-weight-bold" style="color: #2e3a59; font-size:15px;">
      <i class="feather icon-list mr-2 text-primary"></i>Detail Riwayat Pengantaran & Penjemputan
    </h5>
  </div>
  <div class="card-body p-3">
    <div class="table-responsive">
      <table id="tbl-kurir" class="table table-striped table-hover" style="width:100%">
        <thead>
          <tr style="background:#f8fafc;color:#475569;font-size:12px;text-transform:uppercase;letter-spacing:.3px;">
            <th style="width: 4%;">#</th>
            <th style="width: 18%;">Pelanggan</th>
            <th style="width: 11%;">Tgl Scan</th>
            <th style="width: 15%;">Kurir</th>
            <th style="width: 25%;">Alamat / Tujuan</th>
            <th style="width: 11%; text-align:right;">Ongkir</th>
            <th style="width: 10%; text-align:center;">Aktivitas</th>
            <th style="width: 6%; text-align:center;">Status</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3/dist/chart.min.js"></script>
<script>
$(document).ready(function() {
  var mainUrl = '<?= site_url("erp/") ?>';
  var trenChart = null;

  // ── Load Kurir Dropdown Filter ───────────────────────────────────────────
  $.getJSON(mainUrl + 'kurir/kurir_list', function(rows) {
    var select = $('#filter_kurir');
    rows.forEach(function(r) {
      select.append('<option value="' + r.user_id + '">' + r.nama + '</option>');
    });
  });

  // ── Initialize DataTable with Strict Column Sizing ───────────────────────
  var tbl = $('#tbl-kurir').DataTable({
    processing: true,
    serverSide: true,
    autoWidth: false,
    ajax: {
      url: mainUrl + 'kurir/list',
      data: function(d) {
        d.bulan     = $('#filter_bulan').val();
        d.kurir_id  = $('#filter_kurir').val();
      }
    },
    columns: [
      { data: 0, width: '4%', className: 'text-center' },
      { data: 1, width: '18%' },
      { data: 2, width: '11%', className: 'text-center' },
      { data: 3, width: '15%', className: 'text-center' },
      { data: 4, width: '25%' },
      { data: 5, width: '11%', className: 'text-right' },
      { data: 6, width: '10%', className: 'text-center' },
      { data: 7, width: '6%',  className: 'text-center' },
    ],
    order: [[2, 'desc']],
    pageLength: 25,
    language: {
      processing: '<div class="spinner-border spinner-border-sm text-primary mr-1" role="status"></div> Memuat data...',
      emptyTable: '<div class="text-center py-4 text-muted"><i class="feather icon-truck" style="font-size:32px;display:block;margin-bottom:8px;opacity:.5;"></i>Tidak ada data pengantaran pada periode ini</div>',
      search: 'Cari:',
      lengthMenu: 'Tampilkan _MENU_ data',
      info: 'Menampilkan _START_ s/d _END_ dari _TOTAL_ data',
      infoEmpty: 'Menampilkan 0 data',
      paginate: { previous: '‹', next: '›' }
    },
  });

  // ── Load Stats, Ranking, & Chart ─────────────────────────────────────────
  function loadStats() {
    var params = {
      bulan:    $('#filter_bulan').val(),
      kurir_id: $('#filter_kurir').val(),
    };

    $.getJSON(mainUrl + 'kurir/stats', params, function(d) {
      $('#stat-ongkir').text('Rp ' + parseInt(d.total_ongkir || 0).toLocaleString('id-ID'));
      $('#stat-antar').text(d.total_antar || 0);
      $('#stat-selesai').text(d.total_selesai || 0);
      $('#stat-kurir').text(d.total_kurir || 0);

      // Render Leaderboard Ranking
      var maxOngkir = Math.max(...(d.kurir_stats || []).map(k => parseInt(k.total_ongkir)), 1);
      var rankHtml  = '';
      (d.kurir_stats || []).forEach(function(k, i) {
        var pct   = Math.round((parseInt(k.total_ongkir) / maxOngkir) * 100);
        var medal = ['🥇','🥈','🥉'][i] || ('#' + (i+1));
        var kurirName = k.nama_kurir && k.nama_kurir.trim() ? k.nama_kurir : 'Belum Ditugaskan';

        rankHtml += `
          <div class="rank-item">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <span class="mr-1">${medal}</span>
                <span style="font-weight:700;font-size:13px;color:#1e293b;">${kurirName}</span>
              </div>
              <span class="text-primary font-weight-bold" style="font-size:13px;">Rp ${parseInt(k.total_ongkir).toLocaleString('id-ID')}</span>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-1" style="font-size:11px;color:#64748b;">
              <span>${k.total_antar} kali pengantaran</span>
              <span>${pct}% dari top</span>
            </div>
            <div class="rank-progress">
              <div class="rank-progress-bar" style="width:${pct}%;"></div>
            </div>
          </div>`;
      });
      if (!rankHtml) {
        rankHtml = '<div class="text-center py-4 text-muted"><i class="feather icon-inbox mr-1"></i>Belum ada data pengantaran</div>';
      }
      $('#kurir-ranking').html(rankHtml);

      // Render Bar Chart Tren Harian
      var ctx = document.getElementById('chart-tren').getContext('2d');
      if (trenChart) trenChart.destroy();
      trenChart = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: d.chart_labels || [],
          datasets: [{
            label: 'Total Ongkir',
            data: d.chart_data || [],
            backgroundColor: 'rgba(99, 102, 241, 0.18)',
            borderColor: '#6366f1',
            borderWidth: 2,
            borderRadius: 6,
            hoverBackgroundColor: 'rgba(99, 102, 241, 0.35)',
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: function(context) {
                  return ' Total Ongkir: Rp ' + parseInt(context.raw).toLocaleString('id-ID');
                }
              }
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              grid: { color: 'rgba(0,0,0,0.04)' },
              ticks: {
                callback: function(v) {
                  return 'Rp ' + (v >= 1000000 ? (v/1000000).toFixed(1) + 'M' : (v >= 1000 ? (v/1000).toFixed(0) + 'k' : v));
                },
                font: { size: 11 }
              }
            },
            x: {
              grid: { display: false },
              ticks: { font: { size: 11 } }
            }
          }
        }
      });
    });
  }

  // ── Filter Buttons & Events ──────────────────────────────────────────────
  $('#btn_filter').on('click', function() {
    tbl.ajax.reload();
    loadStats();
  });

  $('#filter_bulan, #filter_kurir').on('change', function() {
    tbl.ajax.reload();
    loadStats();
  });

  // Initial load
  loadStats();
});
</script>
