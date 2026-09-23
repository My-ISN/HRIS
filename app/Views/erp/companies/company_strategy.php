<div id="vmc-alert"></div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Visi, Misi &amp; Budaya</h4>
</div>

<?php
  $blocks = [
    'vision'  => ['icon' => 'flag', 'title' => 'Vision',  'value' => $strategy['vision'] ?? null,  'updated' => $strategy['vision_updated_at'] ?? null],
    'mission' => ['icon' => 'compass', 'title' => 'Mission', 'value' => $strategy['mission'] ?? null, 'updated' => $strategy['mission_updated_at'] ?? null],
    'culture' => ['icon' => 'heart', 'title' => 'Culture', 'value' => $strategy['culture'] ?? null, 'updated' => $strategy['culture_updated_at'] ?? null],
  ];
?>

<?php foreach ($blocks as $key => $b): ?>
  <div class="card mb-3" style="border-radius:12px;">
    <div class="card-body d-flex align-items-start">
      <div class="mr-3" style="width:56px;height:56px;border-radius:10px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;">
        <i data-feather="<?= $b['icon'] ?>" style="color:#4680ff;"></i>
      </div>
      <div class="flex-grow-1">
        <h6 class="font-weight-bold mb-1"><?= $b['title'] ?></h6>
        <p class="mb-1 text-muted"><?= $b['value'] ? esc($b['value']) : '<span class="text-muted font-italic">Belum diisi</span>' ?></p>
        <small class="text-muted">
          <?= $b['updated'] ? 'Last Updated: ' . date('d F, Y', strtotime($b['updated'])) : '' ?>
        </small>
      </div>
      <?php if ($can_edit): ?>
        <button type="button" class="btn btn-sm btn-outline-secondary vmc-edit-btn"
                data-field="<?= $key ?>" data-title="<?= $b['title'] ?>" data-value="<?= esc($b['value'] ?? '') ?>">
          <i data-feather="edit-2" style="width:14px;height:14px;"></i>
        </button>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php if ($can_edit): ?>
<div class="modal fade" id="vmcModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="vmc-modal-title"></h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <textarea id="vmc-content" class="form-control" rows="5"></textarea>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="vmc-save-btn">Save</button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var baseUrl = '<?= site_url('') ?>';
  var csrfTokenName = '<?= csrf_token() ?>';
  var csrfHash      = '<?= csrf_hash() ?>';
  var currentField;

  document.querySelectorAll('.vmc-edit-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      currentField = this.dataset.field;
      document.getElementById('vmc-modal-title').textContent = this.dataset.title;
      document.getElementById('vmc-content').value = this.dataset.value;
      $('#vmcModal').modal('show');
    });
  });

  document.getElementById('vmc-save-btn').addEventListener('click', function () {
    var payload = new URLSearchParams();
    payload.set('field', currentField);
    payload.set('content', document.getElementById('vmc-content').value);
    payload.set(csrfTokenName, csrfHash);

    fetch(baseUrl + 'erp/company-strategy/update', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
      body: payload.toString()
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        $('#vmcModal').modal('hide');
        var cls = data.status === 'ok' ? 'alert-success' : 'alert-danger';
        document.getElementById('vmc-alert').innerHTML = '<div class="alert ' + cls + '">' + data.message + '</div>';
        setTimeout(function () { window.location.reload(); }, 600);
      });
  });
})();
</script>
<?php endif; ?>
