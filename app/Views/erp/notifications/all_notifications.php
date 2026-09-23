<?php
$typeLabels = [
    'idea'         => ['label' => 'Ide Kreatif',      'bg' => 'badge-light-warning',   'border' => '#f59e0b'],
    'todo'         => ['label' => 'Todolist',          'bg' => 'badge-light-success',   'border' => '#16a34a'],
    'jobdesk'      => ['label' => 'Job Desk',          'bg' => 'badge-light-primary',   'border' => '#3b82f6'],
    'task'         => ['label' => 'Task',              'bg' => 'badge-light-info',      'border' => '#0ea5e9'],
    'note'         => ['label' => 'Catatan Dibagikan', 'bg' => 'badge-light-secondary', 'border' => '#6b7280'],
    'system'       => ['label' => 'Sistem',            'bg' => 'badge-light-danger',    'border' => '#ef4444'],
    'staff_action' => ['label' => 'Aktivitas Staff',   'bg' => 'badge-light-warning',   'border' => '#f59e0b'],
];
$activeFilter = $_GET['type'] ?? 'all';
?>

<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;">
    <div class="d-flex align-items-center flex-wrap" style="gap:10px;">
      <h5 class="mb-0"><i class="feather icon-bell mr-2"></i>Semua Notifikasi</h5>
      <button type="button" class="btn btn-sm btn-outline-success" onclick="markAllNotificationsPage(this)" title="Tandai semua notifikasi sudah dibaca">
        <i class="feather icon-check-circle mr-1"></i>Baca Semua
      </button>
    </div>
    <div class="d-flex flex-wrap" style="gap:6px;">
      <a href="?type=all"
         class="btn btn-sm <?= $activeFilter==='all' ? 'btn-primary' : 'btn-outline-secondary' ?>">
        🔔 Semua <span class="badge badge-pill <?= $activeFilter==='all' ? 'badge-light' : 'badge-light-secondary' ?>"><?= count($notifications) ?></span>
      </a>
      <?php
      $counts = array_count_values(array_column($notifications, 'type'));
      foreach ($typeLabels as $key => $lbl):
          if (!isset($counts[$key])) continue;
      ?>
      <a href="?type=<?= $key ?>"
         class="btn btn-sm <?= $activeFilter===$key ? 'btn-primary' : 'btn-outline-secondary' ?>">
        <?= $lbl['label'] ?>
        <span class="badge badge-pill <?= $activeFilter===$key ? 'badge-light' : 'badge-light-secondary' ?>"><?= $counts[$key] ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card-body p-0">
    <?php
    $filtered = $activeFilter === 'all'
        ? $notifications
        : array_values(array_filter($notifications, fn($n) => $n['type'] === $activeFilter));
    ?>

    <?php if (empty($filtered)): ?>
      <div class="text-center py-5 text-muted">
        <i class="feather icon-bell-off" style="font-size:48px;opacity:.3;"></i>
        <p class="mt-3">Tidak ada notifikasi</p>
      </div>
    <?php else: ?>
    <ul class="list-group list-group-flush">
      <?php foreach ($filtered as $n):
          $meta = $typeLabels[$n['type']] ?? ['label'=>$n['type'],'bg'=>'badge-light-secondary','border'=>'#ccc'];
      ?>
      <li class="list-group-item px-4 py-3"
          style="border-left:4px solid <?= $meta['border'] ?>; transition:background .15s;"
          onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
        <div class="d-flex align-items-start">
          <div style="font-size:22px;width:36px;flex-shrink:0;margin-top:2px;"><?= $n['icon'] ?></div>
          <div style="flex:1;min-width:0;">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:4px;">
              <div>
                <span class="badge <?= $meta['bg'] ?> mr-2" style="font-size:10px;"><?= $meta['label'] ?></span>
                <strong style="font-size:13px;"><?= esc($n['title']) ?></strong>
              </div>
              <small class="text-muted" style="font-size:11px;white-space:nowrap;"><?= $n['date_label'] ?></small>
            </div>
            <p class="mb-0 mt-1 text-muted" style="font-size:13px;line-height:1.4;"><?= esc($n['message']) ?></p>
          </div>
          <?php if ($n['url'] !== '#'): ?>
          <a href="<?= $n['url'] ?>" class="btn btn-sm btn-outline-primary ml-3" style="flex-shrink:0;align-self:center;font-size:11px;">
            Lihat
          </a>
          <?php endif; ?>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</div>

<script>
function markAllNotificationsPage(btn) {
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Memproses...';
  }
  fetch('<?= site_url("erp/notifications/mark-read") ?>')
    .then(r => r.json())
    .then(data => {
      if (typeof toastr !== 'undefined') toastr.success('Semua notifikasi ditandai sudah dibaca');
      setTimeout(() => location.reload(), 600);
    })
    .catch(() => {
      if (typeof toastr !== 'undefined') toastr.error('Gagal memproses');
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="feather icon-check-circle mr-1"></i>Baca Semua';
      }
    });
}
</script>
