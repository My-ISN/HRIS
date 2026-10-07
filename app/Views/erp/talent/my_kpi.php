<div id="mykpi-alert"></div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0"><i class="feather icon-target text-primary mr-2"></i> My KPI</h4>
  <form method="get" class="form-inline">
    <select name="year" class="form-control form-control-sm" onchange="this.form.submit()">
      <?php for ($y = date('Y') - 1; $y <= date('Y') + 1; $y++): ?>
        <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
      <?php endfor; ?>
    </select>
  </form>
</div>

<?php
// Group goals by perspective
$grouped_goals = [];
foreach ($goals as $g) {
    $persp = !empty($g['perspective']) ? $g['perspective'] : 'Lainnya';
    $grouped_goals[$persp][] = $g;
}
?>

<?php if (empty($goals)): ?>
  <div class="alert alert-light text-center text-muted">Belum ada goal yang di-assign ke kamu di tahun <?= $year ?>.</div>
<?php else: ?>

  <!-- Tabs Navigation -->
  <ul class="nav nav-pills mb-3" id="pills-tab-kpi" role="tablist">
    <?php $i = 0; foreach ($grouped_goals as $persp => $p_goals): ?>
      <li class="nav-item">
        <a class="nav-link <?= $i === 0 ? 'active' : '' ?>" id="pills-<?= md5($persp) ?>-tab" data-toggle="pill" href="#pills-<?= md5($persp) ?>" role="tab" aria-controls="pills-<?= md5($persp) ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>">
          <?= esc(ucwords(str_replace('_', ' ', $persp))) ?>
          <span class="badge badge-light ml-1"><?= count($p_goals) ?></span>
        </a>
      </li>
    <?php $i++; endforeach; ?>
  </ul>

  <!-- Tabs Content -->
  <div class="tab-content" id="pills-tabContent-kpi">
    <?php $i = 0; foreach ($grouped_goals as $persp => $p_goals): ?>
      <div class="tab-pane fade <?= $i === 0 ? 'show active' : '' ?>" id="pills-<?= md5($persp) ?>" role="tabpanel" aria-labelledby="pills-<?= md5($persp) ?>-tab">
        
        <?php foreach ($p_goals as $g): ?>
          <div class="card mb-3" style="border-radius:12px;">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
              <div>
                <strong><?= esc($g['subject']) ?></strong>
                <span class="badge badge-secondary ml-2"><?= esc(ucfirst($g['level'])) ?></span>
                <span class="badge badge-dark ml-1"><?= esc(ucfirst($g['frequency'])) ?></span>
                <?php if (!empty($g['perspective'])): ?>
                  <span class="badge badge-info ml-1"><?= esc(ucwords(str_replace('_',' ',$g['perspective']))) ?></span>
                <?php endif; ?>
              </div>
              <span class="badge badge-<?= $g['total_achievement'] >= 100 ? 'success' : ($g['total_achievement'] >= 70 ? 'warning' : 'danger') ?>" style="font-size:13px;">
                <?= $g['total_achievement'] ?>%
              </span>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-sm mb-0 text-center" style="font-size:12px;">
                  <thead class="bg-light">
                    <tr>
                      <th class="text-left">Bulan</th>
                      <?php foreach ($g['months'] as $m): ?><th><?= $m['label'] ?></th><?php endforeach; ?>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td class="text-left font-weight-bold">Target</td>
                      <?php foreach ($g['months'] as $m): ?><td><?= $m['target'] !== null ? (float)$m['target'] . (!empty($g['unit']) ? ' <small class="text-muted">' . esc($g['unit']) . '</small>' : '') : '-' ?></td><?php endforeach; ?>
                    </tr>
                    <tr>
                      <td class="text-left font-weight-bold">Actual</td>
                      <?php foreach ($g['months'] as $idx => $m): ?>
                        <td>
                          <a href="javascript:void(0);" class="mykpi-edit-btn font-weight-bold"
                                  data-tracking-id="<?= $g['tracking_id'] ?>"
                                  data-frequency="<?= $g['frequency'] ?>"
                                  data-month="<?= $idx ?>"
                                  data-month-label="<?= $m['label'] ?>"
                                  data-target="<?= $m['target'] !== null ? (float)$m['target'] : '' ?>"
                                  data-actual="<?= $m['actual'] !== null ? (float)$m['actual'] : '' ?>">
                            <?= $m['actual'] !== null ? (float)$m['actual'] . (!empty($g['unit']) ? ' <small class="text-muted">' . esc($g['unit']) . '</small>' : '') : '-' ?>
                          </a>
                        </td>
                      <?php endforeach; ?>
                    </tr>
                    <tr class="bg-light">
                      <td class="text-left font-weight-bold">Achievement</td>
                      <?php foreach ($g['months'] as $m): ?>
                        <td class="<?= $m['achievement'] !== null && $m['achievement'] >= 100 ? 'text-success font-weight-bold' : '' ?>">
                          <?= $m['achievement'] !== null ? $m['achievement'] . '%' : '-' ?>
                        </td>
                      <?php endforeach; ?>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
        
      </div>
    <?php $i++; endforeach; ?>
  </div>
<?php endif; ?>

<!-- Modal MONTHLY (frequency selain daily) -->
<div class="modal fade" id="mykpiModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Input Progress <span id="mykpi-month-label"></span></h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label>Target</label>
          <input type="text" id="mykpi-target" class="form-control rupiah-format" readonly style="background-color: #f4f7fa; cursor: not-allowed;">
        </div>
        <div class="form-group">
          <label>Actual</label>
          <input type="text" id="mykpi-actual" class="form-control rupiah-format">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="mykpi-save-btn">Save</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal DAILY -->
<div class="modal fade" id="mykpiDailyModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header" style="background:#4680ff;color:#fff;">
        <h5 class="modal-title" id="mykpi-daily-title"></h5>
        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
        <div id="mykpi-daily-grid-loading" class="text-center py-3">Loading data harian...</div>
        <div id="mykpi-daily-grid-container" style="display:none;"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="mykpi-daily-save-btn">Simpan (Bulk)</button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var baseUrl = '<?= site_url('') ?>';
  var csrfTokenName = '<?= csrf_token() ?>';
  var csrfHash      = '<?= csrf_hash() ?>';
  var year          = <?= $year ?>;

  // ── Format angka ala Rupiah: 10000000 -> "10.000.000" ──
  function formatRupiah(value) {
    var raw = String(value == null ? '' : value).replace(/[^0-9]/g, '');
    if (raw === '') return '';
    return raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }
  function unformatRupiah(value) {
    return String(value).replace(/[^0-9]/g, '');
  }
  document.addEventListener('input', function (e) {
    if (e.target.classList && e.target.classList.contains('rupiah-format')) {
      var cursorFromEnd = e.target.value.length - e.target.selectionStart;
      e.target.value = formatRupiah(e.target.value);
      var pos = e.target.value.length - cursorFromEnd;
      e.target.setSelectionRange(pos, pos);
    }
  });

  var currentTrackingId, currentMonth;
  
  // Langsung pindahkan modal ke body (berlaku walau di-load via AJAX)
  var m1 = document.getElementById('mykpiModal');
  var m2 = document.getElementById('mykpiDailyModal');
  if (m1) document.body.appendChild(m1);
  if (m2) document.body.appendChild(m2);


  function renderDailyGrid(daysData, startStr, endStr, m, selYear, offDays) {
      m = parseInt(m, 10);
      selYear = parseInt(selYear, 10);
      
      var startParts = startStr.split('-');
      var startYear = parseInt(startParts[0], 10);
      var startMonth = parseInt(startParts[1], 10);
      var startDay = parseInt(startParts[2], 10);
      
      var endParts = endStr.split('-');
      var endYear = parseInt(endParts[0], 10);
      var endMonth = parseInt(endParts[1], 10);
      var endDay = parseInt(endParts[2], 10);

      var daysInMonth = new Date(selYear, m, 0).getDate();
      
      var html = '<div class="row">';
      for (var d = 1; d <= daysInMonth; d++) {
           var currentDate = new Date(selYear, m - 1, d);
           var dayOfWeek = currentDate.getDay();
           var isWeekend = offDays.includes(dayOfWeek);
           
           var isBeforeStart = (selYear < startYear) || (selYear === startYear && m < startMonth) || (selYear === startYear && m === startMonth && d < startDay);
           var isAfterEnd = (selYear > endYear) || (selYear === endYear && m > endMonth) || (selYear === endYear && m === endMonth && d > endDay);
           var isDisabled = isBeforeStart || isAfterEnd || isWeekend;
           
           var dayData = daysData[d] || { target: null, actual: null };
           
           var disabledAttr = isDisabled ? 'disabled title="Tidak dapat diisi (Di luar rentang / Hari Libur)"' : '';
           var labelClass = isWeekend ? 'small font-weight-bold text-danger mb-0' : 'small text-dark font-weight-bold mb-0';
           var inputClass = isWeekend ? 'bg-light text-danger' : '';
           var weekendAttr = isWeekend ? 'data-weekend="1"' : 'data-weekend="0"';
           var titleAttr = isWeekend ? (isDisabled ? disabledAttr : 'title="Weekend (Hari Libur)"') : disabledAttr;
           
           var targetText = dayData.target !== null ? formatRupiah(dayData.target) : '-';
           var actualVal = dayData.actual !== null ? dayData.actual : '';
           
           html += '<div class="col-md-2 col-4 mb-3">';
           html += '  <div class="border p-2 text-center '+(isDisabled?'bg-light':'')+'" style="border-radius:5px;">';
           html += '    <label class="' + labelClass + '" ' + titleAttr + ' style="font-size:14px;border-bottom:1px solid #ddd;display:block;padding-bottom:5px;">Tgl ' + d + '</label>';
           html += '    <div class="small text-muted mb-1 mt-1" style="font-size:11px;">Target: <b class="text-primary">' + targetText + '</b></div>';
           html += '    <input type="number" class="form-control form-control-sm stiven-daily-actual p-1 text-center ' + inputClass + '" data-day="'+d+'" ' + weekendAttr + ' ' + disabledAttr + ' value="' + actualVal + '" placeholder="0">';
           html += '  </div>';
           html += '</div>';
      }
      html += '</div>';
      document.getElementById('mykpi-daily-grid-container').innerHTML = html;
  }

  document.querySelectorAll('.mykpi-edit-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      currentTrackingId = this.dataset.trackingId;
      currentMonth = this.dataset.month;

      if (this.dataset.frequency === 'daily') {
        // ── Modal Daily Grid ──
        document.getElementById('mykpi-daily-title').textContent = 'Input Harian - ' + this.dataset.monthLabel + ' ' + year;
        document.getElementById('mykpi-daily-grid-loading').style.display = 'block';
        document.getElementById('mykpi-daily-grid-container').style.display = 'none';
        
        $('#mykpiDailyModal').modal('show');
        
        var fetchUrl = '<?= site_url('erp/trackgoals/get_daily_actuals_by_month') ?>?tracking_id=' + currentTrackingId + '&month=' + currentMonth + '&year=' + year + '&_t=' + Date.now();
        
        fetch(fetchUrl)
          .then(function(res) { 
             if (!res.ok) throw new Error('Network response was not ok');
             return res.json(); 
          })
          .then(function(data) {
             if(data.status === 'ok') {
                renderDailyGrid(data.days, data.start_date, data.end_date, currentMonth, year, data.off_days || [0]);
                document.getElementById('mykpi-daily-grid-loading').style.display = 'none';
                document.getElementById('mykpi-daily-grid-container').style.display = 'block';
             } else {
                alert('Gagal mengambil data harian: ' + (data.message || 'Unknown error'));
                $('#mykpiDailyModal').modal('hide');
             }
          })
          .catch(function(err) {
             console.error('Error fetching daily actuals:', err);
             alert('Terjadi kesalahan saat memuat data. Coba lagi atau cek log.');
             $('#mykpiDailyModal').modal('hide');
          });
      } else {
        // ── Modal Monthly ──
        document.getElementById('mykpi-month-label').textContent = this.dataset.monthLabel + ' ' + year;
        document.getElementById('mykpi-target').value = this.dataset.target !== '' ? formatRupiah(this.dataset.target) : '';
        document.getElementById('mykpi-actual').value = this.dataset.actual !== '' ? formatRupiah(this.dataset.actual) : '';
        $('#mykpiModal').modal('show');
      }
    });
  });

  document.getElementById('mykpi-save-btn').addEventListener('click', function () {
    var payload = new URLSearchParams();
    payload.set('tracking_id', currentTrackingId);
    payload.set('year', year);
    payload.set('month', currentMonth);
    payload.set('target_value', unformatRupiah(document.getElementById('mykpi-target').value));
    payload.set('actual_value', unformatRupiah(document.getElementById('mykpi-actual').value));
    payload.set(csrfTokenName, csrfHash);

    fetch('<?= site_url('erp/trackgoals/save_monthly_actual') ?>', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
      body: payload.toString()
    })
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP status ' + res.status);
        return res.json(); 
      })
      .then(function (data) {
        $('#mykpiModal').modal('hide');
        var cls = data.status === 'ok' ? 'alert-success' : 'alert-danger';
        document.getElementById('mykpi-alert').innerHTML = '<div class="alert ' + cls + '">' + data.message + '</div>';
        setTimeout(function () { window.location.reload(); }, 600);
      })
      .catch(function(err) {
        alert("Gagal menyimpan data! Error: " + err.message + "\nCoba refresh (F5) halaman ini.");
      });
  });

  document.getElementById('mykpi-daily-save-btn').addEventListener('click', function () {
    var payload = new URLSearchParams();
    payload.set('tracking_id', currentTrackingId);
    payload.set('month', currentMonth);
    payload.set('year', year);
    payload.set(csrfTokenName, csrfHash);
    
    document.querySelectorAll('.stiven-daily-actual').forEach(function(inp) {
       if (inp.value !== '' && !inp.hasAttribute('disabled')) {
          payload.set('actuals[' + inp.dataset.day + ']', inp.value);
       }
    });

    fetch('<?= site_url('erp/trackgoals/save_daily_actuals_bulk') ?>', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
      body: payload.toString()
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        $('#mykpiDailyModal').modal('hide');
        var cls = data.status === 'ok' ? 'alert-success' : 'alert-danger';
        document.getElementById('mykpi-alert').innerHTML = '<div class="alert ' + cls + '">' + data.message + '</div>';
        setTimeout(function () { window.location.reload(); }, 600);
      })
      .catch(function(err) {
        alert("Gagal menyimpan data bulk! Error: " + err.message + "\nCoba refresh (F5) halaman ini.");
      });
  });
})();
</script>
