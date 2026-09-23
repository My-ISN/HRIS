<div id="pw-alert"></div>

<div class="card mb-4" style="max-width:560px;">
  <div class="card-header bg-light">
    <h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-sliders text-primary mr-2"></i> Performance Weight <?= $year ?></h5>
    <small class="text-muted">Atur seberapa besar Skor KPI (Performance) vs Skor Kompetensi mempengaruhi Final Rating staff.</small>
  </div>
  <div class="card-body">
    <div class="form-group">
      <label class="font-weight-bold">Performance: <span id="pw-perf-val"><?= $setting['performance_weight'] ?? 50 ?></span>%</label>
      <input type="range" min="0" max="100" id="pw-perf-slider" class="form-control-range" value="<?= $setting['performance_weight'] ?? 50 ?>">
    </div>
    <div class="form-group">
      <label class="font-weight-bold">Competency: <span id="pw-comp-val"><?= $setting['competency_weight'] ?? 50 ?></span>%</label>
      <input type="range" min="0" max="100" id="pw-comp-slider" class="form-control-range" value="<?= $setting['competency_weight'] ?? 50 ?>" disabled>
      <small class="text-muted">Otomatis menyesuaikan (100 - Performance)</small>
    </div>
    <button type="button" id="pw-save-btn" class="btn btn-primary">Save</button>
  </div>
</div>

<p class="text-muted small" style="max-width:560px;">
  Final Rating staff = (Skor KPI &times; <span id="pw-perf-txt"><?= $setting['performance_weight'] ?? 50 ?></span>%) + (Skor Kompetensi &times; <span id="pw-comp-txt"><?= $setting['competency_weight'] ?? 50 ?></span>%)
</p>

<script>
(function () {
  var baseUrl = '<?= site_url('') ?>';
  var csrfTokenName = '<?= csrf_token() ?>';
  var csrfHash      = '<?= csrf_hash() ?>';
  var year          = <?= $year ?>;

  var perfSlider = document.getElementById('pw-perf-slider');
  var compSlider = document.getElementById('pw-comp-slider');
  var perfVal    = document.getElementById('pw-perf-val');
  var compVal    = document.getElementById('pw-comp-val');
  var perfTxt    = document.getElementById('pw-perf-txt');
  var compTxt    = document.getElementById('pw-comp-txt');

  perfSlider.addEventListener('input', function () {
    var p = parseInt(this.value, 10);
    var c = 100 - p;
    compSlider.value = c;
    perfVal.textContent = p;
    compVal.textContent = c;
    perfTxt.textContent = p;
    compTxt.textContent = c;
  });

  function showAlert(type, message) {
    var cls = type === 'ok' ? 'alert-success' : 'alert-danger';
    document.getElementById('pw-alert').innerHTML = '<div class="alert ' + cls + '" style="max-width:560px;">' + message + '</div>';
  }

  document.getElementById('pw-save-btn').addEventListener('click', function () {
    var btn = this;
    var payload = new URLSearchParams();
    payload.set('year', year);
    payload.set('performance_weight', perfSlider.value);
    payload.set('competency_weight', compSlider.value);
    payload.set(csrfTokenName, csrfHash);

    btn.disabled = true;

    fetch(baseUrl + 'erp/performance-weight/store', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: payload.toString()
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        showAlert(data.status, data.message);
        btn.disabled = false;
      })
      .catch(function () {
        showAlert('error', 'Gagal menyimpan. Coba lagi.');
        btn.disabled = false;
      });
  });
})();
</script>
