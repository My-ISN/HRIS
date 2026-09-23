<div id="ap-alert"></div>

<div class="card mb-4">
  <div class="card-header bg-light">
    <h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-check-square text-primary mr-2"></i> Tambah Action Plan</h5>
  </div>
  <div class="card-body">
    <div class="form-row align-items-end">
      <div class="col-md-3">
        <label class="small text-muted mb-1">Goal</label>
        <select id="ap-goal" class="form-control form-control-sm">
          <option value="">-- pilih goal --</option>
          <?php foreach ($goals as $g): ?>
            <option value="<?= $g['tracking_id'] ?>"><?= esc($g['subject']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="small text-muted mb-1">Judul Action</label>
        <input type="text" id="ap-title" class="form-control form-control-sm" placeholder="Judul action plan">
      </div>
      <div class="col-md-3">
        <label class="small text-muted mb-1">Assignee</label>
        <select id="ap-assignee" class="form-control form-control-sm">
          <option value="">-- pilih staff --</option>
          <?php foreach ($staff_list as $s): ?>
            <option value="<?= $s['user_id'] ?>"><?= esc($s['first_name'] . ' ' . $s['last_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="small text-muted mb-1">Due Date</label>
        <input type="date" id="ap-due" class="form-control form-control-sm">
      </div>
      <div class="col-md-1">
        <button type="button" id="ap-save-btn" class="btn btn-sm btn-primary btn-block">Tambah</button>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header bg-light">
    <h6 class="m-0 font-weight-bold">Daftar Action Plan</h6>
  </div>
  <div class="card-body p-0">
    <table class="table table-striped mb-0">
      <thead class="bg-light">
        <tr>
          <th>Action</th>
          <th>Goal</th>
          <th>Assignee</th>
          <th>Due Date</th>
          <th style="width:200px;">Progress</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($action_plans)): ?>
          <tr><td colspan="6" class="text-center text-muted py-3">Belum ada action plan.</td></tr>
        <?php endif; ?>
        <?php foreach ($action_plans as $ap): ?>
          <tr>
            <td><?= esc($ap['title']) ?></td>
            <td><?= esc($ap['goal_title']) ?></td>
            <td><?= esc($ap['assignee_name']) ?></td>
            <td><?= esc($ap['due_date'] ?? '-') ?></td>
            <td>
              <input type="range" min="0" max="100" value="<?= (int) $ap['progress'] ?>"
                     class="ap-progress-slider" data-action-id="<?= $ap['action_id'] ?>" style="width:130px;vertical-align:middle;">
              <span class="ap-progress-label"><?= (int) $ap['progress'] ?>%</span>
            </td>
            <td>
              <span class="badge badge-<?= $ap['status'] == 'done' ? 'success' : ($ap['status'] == 'in_progress' ? 'warning' : 'secondary') ?>">
                <?= $ap['status'] ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
(function () {
  var baseUrl = '<?= site_url('') ?>';
  var csrfTokenName = '<?= csrf_token() ?>';
  var csrfHash      = '<?= csrf_hash() ?>';

  function showAlert(type, message) {
    var cls = type === 'ok' ? 'alert-success' : 'alert-danger';
    document.getElementById('ap-alert').innerHTML = '<div class="alert ' + cls + '">' + message + '</div>';
  }

  document.getElementById('ap-save-btn').addEventListener('click', function () {
    var payload = new URLSearchParams();
    payload.set('goal_id', document.getElementById('ap-goal').value);
    payload.set('title', document.getElementById('ap-title').value);
    payload.set('assignee_id', document.getElementById('ap-assignee').value);
    payload.set('due_date', document.getElementById('ap-due').value);
    payload.set(csrfTokenName, csrfHash);

    fetch(baseUrl + 'erp/action-plan/store', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
      body: payload.toString()
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        showAlert(data.status, data.message);
        if (data.status === 'ok') setTimeout(function () { window.location.reload(); }, 700);
      });
  });

  document.querySelectorAll('.ap-progress-slider').forEach(function (slider) {
    slider.addEventListener('change', function () {
      var label = this.nextElementSibling;
      label.textContent = this.value + '%';

      var payload = new URLSearchParams();
      payload.set('action_id', this.dataset.actionId);
      payload.set('progress', this.value);
      payload.set(csrfTokenName, csrfHash);

      fetch(baseUrl + 'erp/action-plan/update-progress', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: payload.toString()
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          showAlert(data.status, data.message + (data.goal_avg !== undefined ? ' (rata-rata goal: ' + data.goal_avg + '%)' : ''));
        });
    });
  });
})();
</script>
