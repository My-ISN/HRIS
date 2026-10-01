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

<?php if (empty($goals)): ?>
  <div class="alert alert-light text-center text-muted">Belum ada goal yang di-assign ke kamu di tahun <?= $year ?>.</div>
<?php endif; ?>

<?php foreach ($goals as $g): ?>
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
              <?php foreach ($g['months'] as $m): ?><td><?= $m['target'] !== null ? number_format((float)$m['target']) . (!empty($g['unit']) ? ' <small class="text-muted">' . esc($g['unit']) . '</small>' : '') : '-' ?></td><?php endforeach; ?>
            </tr>
            <tr>
              <td class="text-left font-weight-bold">Actual</td>
              <?php foreach ($g['months'] as $idx => $m): ?>
                <td>
                  <?= $m['actual'] !== null ? number_format((float)$m['actual']) . (!empty($g['unit']) ? ' <small class="text-muted">' . esc($g['unit']) . '</small>' : '') : '-' ?>
                  <br>
                  <button type="button" class="btn btn-xs btn-link p-0 mykpi-edit-btn"
                          data-tracking-id="<?= $g['tracking_id'] ?>"
                          data-frequency="<?= $g['frequency'] ?>"
                          data-month="<?= $idx ?>"
                          data-month-label="<?= $m['label'] ?>"
                          data-target="<?= $m['target'] !== null ? (float)$m['target'] : '' ?>"
                          data-actual="<?= $m['actual'] !== null ? (float)$m['actual'] : '' ?>"
                          style="font-size:11px;">edit</button>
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
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header" style="background:#4680ff;color:#fff;">
        <h5 class="modal-title" id="mykpi-daily-title"></h5>
        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <label class="font-weight-bold">Pilih Tanggal</label>
        <input type="date" id="mykpi-daily-date" class="form-control mb-3">
        <label id="mykpi-daily-value-label" class="font-weight-bold"></label>
        <input type="text" id="mykpi-daily-value" class="form-control rupiah-format">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="mykpi-daily-save-btn">Save</button>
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


  document.querySelectorAll('.mykpi-edit-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      currentTrackingId = this.dataset.trackingId;
      currentMonth = this.dataset.month;

      if (this.dataset.frequency === 'daily') {
        // ── Modal Daily ──
        document.getElementById('mykpi-daily-title').textContent = 'Input Harian - ' + this.dataset.monthLabel + ' ' + year;
        var monthNum = String(currentMonth).padStart(2, '0');
        var defaultDate = year + '-' + monthNum + '-01';
        document.getElementById('mykpi-daily-date').value = defaultDate;
        document.getElementById('mykpi-daily-date').min = year + '-' + monthNum + '-01';
        var lastDay = new Date(year, parseInt(currentMonth), 0).getDate();
        document.getElementById('mykpi-daily-date').max = year + '-' + monthNum + '-' + String(lastDay).padStart(2, '0');
        document.getElementById('mykpi-daily-value-label').textContent = 'Nilai Hari Ini';
        document.getElementById('mykpi-daily-value').value = '';
        $('#mykpiDailyModal').modal('show');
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
    payload.set('actual_date', document.getElementById('mykpi-daily-date').value);
    payload.set('actual_value', unformatRupiah(document.getElementById('mykpi-daily-value').value));
    payload.set(csrfTokenName, csrfHash);

    fetch('<?= site_url('erp/trackgoals/save_daily_actual') ?>', {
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
      });
  });
})();
</script>
