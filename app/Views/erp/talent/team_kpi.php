<div class="card mb-3" style="border-radius:12px;">
  <div class="card-header bg-light">
    <h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-users text-primary mr-2"></i> Team KPI</h5>
    <small class="text-muted">Rollup pencapaian goal individu per tim/departemen.</small>
  </div>
</div>

<?php if (empty($teams)): ?>
  <div class="alert alert-light text-center text-muted">Belum ada goal individu dengan owner yang di-set.</div>
<?php endif; ?>

<?php foreach ($teams as $team_name => $team): ?>
  <?php $avg = $team['count'] > 0 ? round($team['total_progress'] / $team['count'], 1) : 0; ?>
  <div class="card mb-3" style="border-radius:12px;">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
      <strong><?= esc($team_name) ?></strong>
      <span class="badge badge-primary" style="font-size:13px;">Rata-rata: <?= $avg ?>%</span>
    </div>
    <div class="card-body p-0">
      <table class="table table-striped mb-0">
        <thead class="bg-light">
          <tr>
            <th>Owner</th>
            <th>Role Team</th>
            <th class="text-center">Total KPI</th>
            <th class="text-center">Rata-rata Progress</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($team['members'] as $member): ?>
            <?php $m_avg = $member['total_kpi'] > 0 ? round($member['progress_sum'] / $member['total_kpi'], 1) : 0; ?>
            <tr>
              <td><?= esc($member['name']) ?></td>
              <td>Member</td>
              <td class="text-center"><?= $member['total_kpi'] ?></td>
              <td class="text-center"><?= $m_avg ?>%</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endforeach; ?>
