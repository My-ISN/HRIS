<style>
.dashboard-card {
    border-radius: 16px;
    border: none;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    transition: transform 0.3s ease;
    background: #fff;
}
.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}
.card-header-vibrant {
    background: linear-gradient(135deg, #fdfbfb 0%, #ebedee 100%);
    border-bottom: none;
    border-radius: 16px 16px 0 0 !important;
    padding: 20px;
}
.metric-box {
    background: linear-gradient(135deg, #ffffff 0%, #f4f7f6 100%);
    border-radius: 12px;
    padding: 15px;
    text-align: center;
    border: 1px solid #eee;
}
.metric-box-title {
    font-size: 12px;
    text-transform: uppercase;
    color: #888;
    font-weight: 700;
    letter-spacing: 0.5px;
    margin-bottom: 5px;
}
.metric-box-value {
    font-size: 20px;
    font-weight: 800;
}
.score-badge {
    padding: 8px 12px;
    border-radius: 8px;
    font-weight: 700;
    font-size: 14px;
}
.gradient-text {
    background: -webkit-linear-gradient(45deg, #4680ff, #26A69A);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
</style>

<div class="row mb-4">
  <div class="col-md-12">
    <div class="card dashboard-card">
      <div class="card-header card-header-vibrant d-flex justify-content-between align-items-center">
        <h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-trending-up text-primary mr-2"></i> Overall KPI Performance Monthly</h5>
      </div>
      <div class="card-body">
        <div id="pms-trend-chart"></div>
      </div>
    </div>
  </div>
</div>

<div class="row mb-4">
  <div class="col-md-6">
    <div class="card dashboard-card h-100">
      <div class="card-header card-header-vibrant"><h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-pie-chart text-warning mr-2"></i> Company KPI (Bulan Ini)</h5></div>
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-12 col-lg-5 text-center mb-3 mb-lg-0">
            <div id="pms-gauge-chart" class="d-flex justify-content-center"></div>
          </div>
          <div class="col-12 col-lg-7">
            <div class="row">
              <div class="col-6 mb-3">
                <div class="metric-box">
                  <div class="metric-box-title">Financial</div>
                  <div class="metric-box-value text-<?= $perspective_scores['Financial'] === null ? 'muted' : ($perspective_scores['Financial'] >= 100 ? 'success' : 'danger') ?>">
                    <?= $perspective_scores['Financial'] !== null ? $perspective_scores['Financial'].'%' : '-' ?>
                  </div>
                </div>
              </div>
              <div class="col-6 mb-3">
                <div class="metric-box">
                  <div class="metric-box-title">Customer</div>
                  <div class="metric-box-value text-<?= $perspective_scores['Customer'] === null ? 'muted' : ($perspective_scores['Customer'] >= 100 ? 'success' : 'danger') ?>">
                    <?= $perspective_scores['Customer'] !== null ? $perspective_scores['Customer'].'%' : '-' ?>
                  </div>
                </div>
              </div>
              <div class="col-6 mb-3">
                <div class="metric-box">
                  <div class="metric-box-title">Internal Process</div>
                  <div class="metric-box-value text-<?= $perspective_scores['Internal Process'] === null ? 'muted' : ($perspective_scores['Internal Process'] >= 100 ? 'success' : 'danger') ?>">
                    <?= $perspective_scores['Internal Process'] !== null ? $perspective_scores['Internal Process'].'%' : '-' ?>
                  </div>
                </div>
              </div>
              <div class="col-6 mb-3">
                <div class="metric-box">
                  <div class="metric-box-title">Learn & Growth</div>
                  <div class="metric-box-value text-<?= $perspective_scores['Learn & Growth'] === null ? 'muted' : ($perspective_scores['Learn & Growth'] >= 100 ? 'success' : 'danger') ?>">
                    <?= $perspective_scores['Learn & Growth'] !== null ? $perspective_scores['Learn & Growth'].'%' : '-' ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card dashboard-card h-100">
      <div class="card-header card-header-vibrant"><h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-bar-chart-2 text-info mr-2"></i> Top KPI Level Achievement</h5></div>
      <div class="card-body d-flex align-items-center">
        <div class="row text-center w-100">
          <div class="col-4">
            <div id="pms-level-corporate" class="d-flex justify-content-center"></div>
            <div class="font-weight-bold mt-2 text-dark">Corporate</div>
          </div>
          <div class="col-4">
            <div id="pms-level-division" class="d-flex justify-content-center"></div>
            <div class="font-weight-bold mt-2 text-dark">Division</div>
          </div>
          <div class="col-4">
            <div id="pms-level-individu" class="d-flex justify-content-center"></div>
            <div class="font-weight-bold mt-2 text-dark">Individu</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row mb-4">
  <div class="col-md-4">
    <div class="card dashboard-card text-center h-100" style="background: linear-gradient(135deg, #e0f2f1 0%, #ffffff 100%); border-left: 5px solid #26A69A;">
      <div class="card-body d-flex flex-column justify-content-center">
        <div class="text-muted small text-uppercase font-weight-bold mb-2">Bobot Performance</div>
        <div style="font-size:36px;font-weight:900;color:#26A69A;"><?= $performance_weight ?>%</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card dashboard-card text-center h-100" style="background: linear-gradient(135deg, #ffebee 0%, #ffffff 100%); border-left: 5px solid #EF5350;">
      <div class="card-body d-flex flex-column justify-content-center">
        <div class="text-muted small text-uppercase font-weight-bold mb-2">Bobot Competency</div>
        <div style="font-size:36px;font-weight:900;color:#EF5350;"><?= $competency_weight ?>%</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card dashboard-card text-center h-100" style="background: linear-gradient(135deg, #e3f2fd 0%, #ffffff 100%); border-left: 5px solid #4680ff;">
      <div class="card-body d-flex flex-column justify-content-center">
        <div class="text-muted small text-uppercase font-weight-bold mb-2">Overall Company Rating</div>
        <div style="font-size:36px;font-weight:900;" class="gradient-text"><?= $company_avg ?>%</div>
      </div>
    </div>
  </div>
</div>

<div class="row mb-4">
  <div class="col-md-6">
    <div class="card dashboard-card h-100">
      <div class="card-header card-header-vibrant"><h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-users text-success mr-2"></i> Top Team Achievement</h5></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="bg-light text-uppercase" style="font-size:12px;"><tr><th>No</th><th>Team</th><th class="text-center">Member</th><th class="text-center">Achievement</th></tr></thead>
            <tbody>
              <?php if (empty($top_teams)): ?><tr><td colspan="4" class="text-center text-muted py-4">Belum ada data.</td></tr><?php endif; ?>
              <?php foreach ($top_teams as $i => $t): ?>
                <tr>
                  <td class="font-weight-bold text-muted"><?= $i+1 ?></td>
                  <td class="font-weight-bold text-dark"><?= esc($t['name']) ?></td>
                  <td class="text-center"><span class="badge badge-light-secondary"><?= $t['member_count'] ?></span></td>
                  <td class="text-center font-weight-bold text-<?= $t['achievement'] >= 100 ? 'success' : 'warning' ?>"><?= $t['achievement'] ?>%</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card dashboard-card h-100">
      <div class="card-header card-header-vibrant"><h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-star text-warning mr-2"></i> Top KPI Achievement</h5></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="bg-light text-uppercase" style="font-size:12px;"><tr><th>No</th><th>KPI Subject</th><th class="text-center">Achievement</th></tr></thead>
            <tbody>
              <?php if (empty($top_kpi)): ?><tr><td colspan="3" class="text-center text-muted py-4">Belum ada data.</td></tr><?php endif; ?>
              <?php foreach ($top_kpi as $i => $k): ?>
                <tr>
                  <td class="font-weight-bold text-muted"><?= $i+1 ?></td>
                  <td class="text-dark font-weight-bold"><?= esc($k['subject']) ?></td>
                  <td class="text-center font-weight-bold text-<?= $k['achievement'] >= 100 ? 'success' : 'primary' ?>"><?= $k['achievement'] ?>%</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card dashboard-card">
  <div class="card-header card-header-vibrant">
    <h4 class="m-0 font-weight-bold text-dark"><i class="feather icon-award text-primary mr-2" style="font-size: 24px;"></i> Leaderboard (Top Performers)</h4>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-borderless mb-0">
        <thead class="bg-light text-uppercase text-muted" style="font-size:13px; letter-spacing: 0.5px;">
          <tr><th style="width:60px;" class="text-center">Rank</th><th>Employee</th><th class="text-center">Performance</th><th class="text-center">Competency</th><th class="text-center">Final Rating</th></tr>
        </thead>
        <tbody>
          <?php if (empty($leaderboard)): ?><tr><td colspan="5" class="text-center text-muted py-5">Belum ada data.</td></tr><?php endif; ?>
          <?php foreach ($leaderboard as $i => $row): ?>
            <tr style="border-bottom: 1px solid #f4f7fa;">
              <td class="text-center align-middle">
                <?php if ($i == 0): ?>
                  <span class="badge badge-warning text-dark p-2" style="font-size:16px;">🥇 1</span>
                <?php elseif ($i == 1): ?>
                  <span class="badge badge-secondary p-2" style="font-size:16px;">🥈 2</span>
                <?php elseif ($i == 2): ?>
                  <span class="badge p-2" style="font-size:16px; background:#cd7f32; color:#fff;">🥉 3</span>
                <?php else: ?>
                  <span class="font-weight-bold text-muted" style="font-size:16px;"><?= $i + 1 ?></span>
                <?php endif; ?>
              </td>
              <td class="align-middle">
                <div class="d-flex align-items-center">
                  <div class="font-weight-bold text-dark" style="font-size: 15px;"><?= esc($row['name']) ?></div>
                </div>
              </td>
              <td class="text-center align-middle font-weight-bold text-info"><?= $row['perf_score'] ?>%</td>
              <td class="text-center align-middle font-weight-bold text-warning"><?= $row['comp_score'] ?>%</td>
              <td class="text-center align-middle">
                <span class="score-badge bg-light-primary text-primary"><?= $row['final_rating'] ?>%</span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
window.addEventListener('load', function () {
  var trendData = <?= json_encode($trend) ?>;
  var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

  if (typeof ApexCharts === 'undefined') {
    console.error('ApexCharts belum ke-load, chart tidak bisa digambar.');
    return;
  }

  new ApexCharts(document.querySelector('#pms-trend-chart'), {
    chart: { type: 'area', height: 320, toolbar: { show: false }, zoom: { enabled: false }, fontFamily: 'Inter, sans-serif' },
    series: [{ name: 'Achievement', data: trendData }],
    xaxis: { categories: months, axisBorder: { show: false }, axisTicks: { show: false } },
    yaxis: { title: { text: 'Percentage (%)' } },
    colors: ['#4680ff'],
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05, stops: [0, 90, 100] } },
    stroke: { curve: 'smooth', width: 3 },
    dataLabels: { enabled: false },
    markers: { size: 5, hover: { size: 7 } },
    grid: { borderColor: '#f1f1f1', strokeDashArray: 4 }
  }).render();

  new ApexCharts(document.querySelector('#pms-gauge-chart'), {
    chart: { type: 'radialBar', height: 260, fontFamily: 'Inter, sans-serif' },
    series: [Math.min(<?= $gauge_value ?>, 100)],
    labels: ['Achievement'],
    plotOptions: {
      radialBar: {
        hollow: { size: '65%' },
        track: { background: '#f4f7fa', strokeWidth: '100%', margin: 0 },
        dataLabels: {
          name: { offsetY: -10, color: '#888', fontSize: '13px' },
          value: { formatter: function () { return '<?= $gauge_value ?>%'; }, color: '#111', fontSize: '30px', fontWeight: 800, show: true }
        }
      }
    },
    fill: { type: 'gradient', gradient: { shade: 'dark', type: 'horizontal', gradientToColors: ['#4680ff'], stops: [0, 100] } },
    colors: ['#26A69A'],
    stroke: { lineCap: 'round' }
  }).render();

  function miniGauge(sel, value, color, gradientColor) {
    new ApexCharts(document.querySelector(sel), {
      chart: { type: 'radialBar', height: 160, fontFamily: 'Inter, sans-serif' },
      series: [Math.min(value || 0, 100)],
      plotOptions: {
        radialBar: {
          hollow: { size: '60%' },
          track: { background: '#f4f7fa' },
          dataLabels: {
            name: { show: false },
            value: { formatter: function () { return (value !== null ? value : 0) + '%'; }, fontSize: '16px', fontWeight: 700, color: '#333', offsetY: 5 }
          }
        }
      },
      fill: { type: 'gradient', gradient: { shade: 'dark', type: 'diagonal1', gradientToColors: [gradientColor], stops: [0, 100] } },
      colors: [color],
      stroke: { lineCap: 'round' }
    }).render();
  }
  
  miniGauge('#pms-level-corporate', <?= json_encode($level_scores['Corporate']) ?>, '#4680ff', '#26A69A');
  miniGauge('#pms-level-division', <?= json_encode($level_scores['Division']) ?>, '#FFA726', '#FF7043');
  miniGauge('#pms-level-individu', <?= json_encode($level_scores['Individu']) ?>, '#AB47BC', '#7E57C2');
});
</script>
