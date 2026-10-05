<style>
.kpi-row-sub { background-color: #fcfcfc; border-bottom: 2px solid #eaeaea; }
.kpi-row-sub th { font-size: 11px; font-weight: bold; color: #6c757d; border-top: none; }
.kpi-row-sub td { font-size: 13px; }
.expand-btn { cursor: pointer; border: none; background: transparent; font-weight: bold; font-size: 20px; color: #777; width: 40px; height: 40px; text-align: center; line-height: 1; border-radius: 4px;}
.expand-btn:focus { outline: none; }
.expand-btn:hover { background: #f1f1f1; }
</style>

<div class="card mb-3" style="border-radius:12px;">
  <div class="card-header bg-light">
    <h5 class="m-0 font-weight-bold text-dark"><i class="feather icon-users text-primary mr-2"></i> Team KPI</h5>
    <small class="text-muted">Rollup pencapaian goal individu per tim/departemen.</small>
  </div>
</div>

<?php if (empty($teams)): ?>
  <div class="alert alert-light text-center text-muted">Belum ada goal individu dengan owner yang di-set.</div>
<?php endif; ?>

<?php $uid = 0; ?>
<?php foreach ($teams as $team_name => $team): ?>
  <div class="card mb-4" style="border-radius:8px; border-left: 5px solid #f44336; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3 border-0">
      <span class="badge badge-light text-primary py-2 px-3 font-weight-bold" style="font-size:14px; border-radius: 4px; background: #e3f2fd;"><?= esc($team_name) ?></span>
    </div>
    
    <div class="card-body p-0">
      <table class="table mb-0" style="border-collapse: separate; border-spacing: 0;">
        <thead>
          <tr style="border-top: 1px solid #f1f1f1; border-bottom: 2px solid #f1f1f1;">
            <th style="width: 60px; border-top:none;"></th>
            <th class="text-muted font-weight-bold" style="font-size: 13px; border-top:none;">Owner</th>
            <th class="text-center text-muted font-weight-bold" style="font-size: 13px; border-top:none;">Role Team</th>
            <th class="text-center text-muted font-weight-bold" style="font-size: 13px; border-top:none;">Achievement</th>
            <th class="text-center text-muted font-weight-bold" style="font-size: 13px; border-top:none;">Total KPI</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($team['members'] as $owner_id => $member): $uid++; ?>
            <?php $m_avg = $member['total_kpi'] > 0 ? round($member['progress_sum'] / $member['total_kpi'], 1) : 0; ?>
            <?php $collapse_id = 'collapse_member_' . $uid; ?>
            <tr style="border-bottom: 1px solid #f1f1f1;">
              <td class="text-center align-middle" style="border-left: 5px solid #e91e63;">
                <button class="expand-btn" data-toggle="collapse" data-target="#<?= $collapse_id ?>">+</button>
              </td>
              <td class="align-middle text-dark" style="font-size:14px; font-weight:500;"><?= esc($member['name']) ?></td>
              <td class="text-center align-middle text-dark" style="font-size:14px;"><?= esc($member['role']) ?></td>
              <td class="text-center align-middle">
                 <span class="badge badge-pill <?= $m_avg >= 100 ? 'text-success border-success' : ($m_avg > 0 ? 'text-warning border-warning' : 'text-danger border-danger') ?> px-3 py-2 border bg-white" style="font-size:12px; font-weight:bold;">
                   <?= $m_avg ?>%
                 </span>
              </td>
              <td class="text-center align-middle font-weight-bold text-dark" style="font-size:15px;"><?= $member['total_kpi'] ?></td>
            </tr>
            
            <tr id="<?= $collapse_id ?>" class="collapse">
              <td colspan="5" class="p-0">
                <div class="px-5 py-4 bg-light" style="border-left: 5px solid #e91e63;">
                  <table class="table table-sm table-borderless kpi-row-sub mb-0 shadow-sm" style="background:#fff; border-radius:8px; overflow:hidden;">
                    <thead style="background:#f8f9fa;">
                      <tr>
                        <th style="width:25%; padding: 12px 15px;">Goals</th>
                        <th style="width:25%; padding: 12px 15px;">KPI</th>
                        <th class="text-center" style="padding: 12px 15px;">Target <i class="feather icon-info text-muted"></i></th>
                        <th class="text-center" style="padding: 12px 15px;">Actual <i class="feather icon-info text-muted"></i></th>
                        <th class="text-center" style="padding: 12px 15px;">Achievement <i class="feather icon-info text-muted"></i></th>
                        <th class="text-center" style="padding: 12px 15px;">Level</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($member['goals'] as $g): ?>
                      <tr style="border-bottom: 1px solid #f1f1f1;">
                        <td class="align-middle text-dark" style="padding: 15px; font-weight:500;"><?= esc($g['subject']) ?></td>
                        <td class="align-middle text-muted" style="padding: 15px;"><?= esc($g['kpi']) ?></td>
                        <td class="text-center align-middle text-dark" style="padding: 15px; font-size:14px;"><?= number_format((float)$g['target']) ?></td>
                        <td class="text-center align-middle text-dark" style="padding: 15px; font-size:14px;"><?= number_format((float)$g['actual']) ?></td>
                        <td class="text-center align-middle" style="padding: 15px;">
                           <span class="badge badge-pill badge-light text-success border border-success" style="width: 45px; height: 45px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; font-size:12px;">
                             <?= round($g['achievement']) ?>%
                           </span>
                        </td>
                        <td class="text-center align-middle" style="padding: 15px;">
                           <span class="badge text-white px-3 py-2" style="background: <?= $g['level'] == 'Individu' ? '#5c6bc0' : '#29b6f6' ?>; border-radius: 4px; font-weight:normal; font-size:13px;">
                             <?= ucfirst(esc($g['level'])) ?>
                           </span>
                        </td>
                      </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endforeach; ?>

<script>
document.querySelectorAll('.expand-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    if (this.textContent === '+') {
      this.textContent = '-';
    } else {
      this.textContent = '+';
    }
  });
});
</script>
