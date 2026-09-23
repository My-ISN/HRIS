<div class="row mb-3">
  <div class="col-md-12">
    <div class="card" style="border-radius:12px;">
      <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold">Overall KPI Performance Monthly (Percentage)</h6>
      </div>
      <div class="card-body">
        <div id="pms-trend-chart"></div>
      </div>
    </div>
  </div>
</div>

<div class="row mb-3">
  <div class="col-md-6">
    <div class="card h-100" style="border-radius:12px;">
      <div class="card-header bg-light"><h6 class="m-0 font-weight-bold">KPI Company Bulan Ini (Percentage)</h6></div>
      <div class="card-body text-center">
        <div id="pms-gauge-chart"></div>
        <div class="row mt-3">
          <div class="col-6 col-md-3 mb-2">
            <div class="text-muted small">Financial</div>
            <span class="badge badge-<?= $perspective_scores['Financial'] === null ? 'light text-muted' : ($perspective_scores['Financial'] >= 100 ? 'success' : 'danger') ?>">
              <?= $perspective_scores['Financial'] ?? '-' ?>
            </span>
          </div>
          <div class="col-6 col-md-3 mb-2">
            <div class="text-muted small">Customer</div>
            <span class="badge badge-<?= $perspective_scores['Customer'] === null ? 'light text-muted' : ($perspective_scores['Customer'] >= 100 ? 'success' : 'danger') ?>">
              <?= $perspective_scores['Customer'] ?? '-' ?>
            </span>
          </div>
          <div class="col-6 col-md-3 mb-2">
            <div class="text-muted small">Internal Process</div>
            <span class="badge badge-<?= $perspective_scores['Internal Process'] === null ? 'light text-muted' : ($perspective_scores['Internal Process'] >= 100 ? 'success' : 'danger') ?>">
              <?= $perspective_scores['Internal Process'] ?? '-' ?>
            </span>
          </div>
          <div class="col-6 col-md-3 mb-2">
            <div class="text-muted small">Learn & Growth</div>
            <span class="badge badge-<?= $perspective_scores['Learn & Growth'] === null ? 'light text-muted' : ($perspective_scores['Learn & Growth'] >= 100 ? 'success' : 'danger') ?>">
              <?= $perspective_scores['Learn & Growth'] ?? '-' ?>
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card h-100" style="border-radius:12px;">
      <div class="card-header bg-light"><h6 class="m-0 font-weight-bold">Top KPI Level Achievement</h6></div>
      <div class="card-body">
        <div class="row text-center">
          <div class="col-4">
            <div id="pms-level-corporate"></div>
            <div class="font-weight-bold mt-1">Corporate</div>
          </div>
          <div class="col-4">
            <div id="pms-level-division"></div>
            <div class="font-weight-bold mt-1">Division</div>
          </div>
          <div class="col-4">
            <div id="pms-level-individu"></div>
            <div class="font-weight-bold mt-1">Individu</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row mb-3">
  <div class="col-md-4">
    <div class="card text-center h-100" style="border-radius:12px;">
      <div class="card-body">
        <div class="text-muted small text-uppercase font-weight-bold">Bobot Performance</div>
        <div style="font-size:28px;font-weight:700;color:#26A69A;"><?= $performance_weight ?>%</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center h-100" style="border-radius:12px;">
      <div class="card-body">
        <div class="text-muted small text-uppercase font-weight-bold">Bobot Competency</div>
        <div style="font-size:28px;font-weight:700;color:#EF5350;"><?= $competency_weight ?>%</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center h-100" style="border-radius:12px;">
      <div class="card-body">
        <div class="text-muted small text-uppercase font-weight-bold">Overall Company Rating</div>
        <div style="font-size:28px;font-weight:700;color:#4680ff;"><?= $company_avg ?>%</div>
      </div>
    </div>
  </div>
</div>

<div class="row mb-3">
  <div class="col-md-6">
    <div class="card h-100" style="border-radius:12px;">
      <div class="card-header bg-light"><h6 class="m-0 font-weight-bold">Top Team Achievement</h6></div>
      <div class="card-body p-0">
        <table class="table table-striped mb-0">
          <thead class="bg-light"><tr><th>No</th><th>Team</th><th class="text-center">Member</th><th class="text-center">Achievement</th></tr></thead>
          <tbody>
            <?php if (empty($top_teams)): ?><tr><td colspan="4" class="text-center text-muted py-3">Belum ada data.</td></tr><?php endif; ?>
            <?php foreach ($top_teams as $i => $t): ?>
              <tr>
                <td><?= $i+1 ?></td>
                <td><?= esc($t['name']) ?></td>
                <td class="text-center"><?= $t['member_count'] ?></td>
                <td class="text-center font-weight-bold"><?= $t['achievement'] ?>%</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100" style="border-radius:12px;">
      <div class="card-header bg-light"><h6 class="m-0 font-weight-bold">Top KPI Achievement</h6></div>
      <div class="card-body p-0">
        <table class="table table-striped mb-0">
          <thead class="bg-light"><tr><th>No</th><th>KPI</th><th class="text-center">Achievement</th></tr></thead>
          <tbody>
            <?php if (empty($top_kpi)): ?><tr><td colspan="3" class="text-center text-muted py-3">Belum ada data.</td></tr><?php endif; ?>
            <?php foreach ($top_kpi as $i => $k): ?>
              <tr>
                <td><?= $i+1 ?></td>
                <td><?= esc($k['subject']) ?></td>
                <td class="text-center font-weight-bold"><?= $k['achievement'] ?>%</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header bg-light">
    <h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-award text-primary mr-2"></i> Top Performers</h5>
  </div>
  <div class="card-body p-0">
    <table class="table table-striped mb-0">
      <thead class="bg-light">
        <tr><th style="width:50px;">#</th><th>Employee</th><th class="text-center">Performance Score</th><th class="text-center">Competency Score</th><th class="text-center">Final Rating</th></tr>
      </thead>
      <tbody>
        <?php if (empty($leaderboard)): ?><tr><td colspan="5" class="text-center text-muted py-3">Belum ada data.</td></tr><?php endif; ?>
        <?php foreach ($leaderboard as $i => $row): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= esc($row['name']) ?></td>
            <td class="text-center"><?= $row['perf_score'] ?>%</td>
            <td class="text-center"><?= $row['comp_score'] ?>%</td>
            <td class="text-center font-weight-bold text-primary"><?= $row['final_rating'] ?>%</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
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
    chart: { type: 'bar', height: 280, toolbar: { show: false } },
    series: [{ name: 'Achievement', data: trendData }],
    xaxis: { categories: months },
    yaxis: { title: { text: '%' } },
    colors: ['#4680ff'],
    plotOptions: { bar: { borderRadius: 4, columnWidth: '50%' } },
    dataLabels: { enabled: false }
  }).render();

  new ApexCharts(document.querySelector('#pms-gauge-chart'), {
    chart: { type: 'radialBar', height: 220 },
    series: [Math.min(<?= $gauge_value ?>, 100)],
    labels: ['Achievement'],
    plotOptions: {
      radialBar: {
        hollow: { size: '60%' },
        dataLabels: {
          value: { formatter: function () { return '<?= $gauge_value ?>%'; }, fontSize: '22px' }
        }
      }
    },
    colors: ['#4680ff']
  }).render();

  function miniGauge(sel, value) {
    new ApexCharts(document.querySelector(sel), {
      chart: { type: 'radialBar', height: 140 },
      series: [Math.min(value || 0, 100)],
      plotOptions: {
        radialBar: {
          hollow: { size: '55%' },
          dataLabels: { value: { formatter: function () { return (value !== null ? value : 0) + '%'; }, fontSize: '13px' } }
        }
      },
      colors: ['#26A69A']
    }).render();
  }
  miniGauge('#pms-level-corporate', <?= json_encode($level_scores['Corporate']) ?>);
  miniGauge('#pms-level-division', <?= json_encode($level_scores['Division']) ?>);
  miniGauge('#pms-level-individu', <?= json_encode($level_scores['Individu']) ?>);
});
</script>
