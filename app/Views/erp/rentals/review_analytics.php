<?php
/**
 * VIEW: erp/rentals/review_analytics.php
 * Variabel: $from, $to, $limit, $summary, $per_question, $per_category, $per_kurir, $trend, $low
 */
$cats = \App\Libraries\ReviewSetup::CATEGORIES;
$avgAll = $summary['avg_all'] !== null ? (float) $summary['avg_all'] : null;
$lowPct = ((int) $summary['n']) > 0 ? round(((int) $summary['low_cnt'] / (int) $summary['n']) * 100, 1) : 0;

$color = function ($v) {
    if ($v === null) return '#94a3b8';
    return $v >= 4 ? '#00C896' : ($v >= 3 ? '#FFB800' : '#FF5252');
};
$bar = function ($v) use ($color) {
    $pct = $v === null ? 0 : max(0, min(100, ($v / 5) * 100));
    return '<div style="background:#eef2f7;border-radius:6px;height:10px;width:100%;overflow:hidden;"><div style="width:' . $pct . '%;height:100%;background:' . $color($v) . ';"></div></div>';
};
$fmt = fn($v) => $v === null ? '-' : number_format((float) $v, 2);
?>
<style>
.an-card { background:#fff; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,.06); margin-bottom:22px; border:none; }
.an-stat { padding:16px 20px; }
.an-stat .lbl { font-size:11px; color:#8492a6; font-weight:600; text-transform:uppercase; letter-spacing:.4px; }
.an-stat .val { font-size:26px; font-weight:800; margin-top:4px; }
.an-dist { display:flex; gap:2px; height:14px; border-radius:4px; overflow:hidden; background:#eef2f7; min-width:120px; }
.an-dist span { display:block; height:100%; }
</style>

<div class="row align-items-center mb-3">
  <div class="col-md-6 d-flex flex-wrap" style="gap:8px;">
    <a href="<?= site_url('erp/rental-reviews'); ?>" class="btn btn-sm btn-light"><i class="feather icon-arrow-left"></i> Dashboard Review</a>
    <a href="<?= site_url('erp/rental-reviews/questions'); ?>" class="btn btn-sm btn-light"><i class="feather icon-list"></i> Kelola Pertanyaan</a>
  </div>
  <div class="col-md-6 mt-2 mt-md-0">
    <form method="get" class="form-inline justify-content-md-end" style="gap:6px;">
      <input type="date" name="from" value="<?= esc($from) ?>" class="form-control form-control-sm">
      <span>–</span>
      <input type="date" name="to" value="<?= esc($to) ?>" class="form-control form-control-sm">
      <button class="btn btn-sm btn-primary" type="submit">Terapkan</button>
    </form>
  </div>
</div>

<!-- Ringkasan -->
<div class="row">
  <div class="col-6 col-md-3"><div class="an-card an-stat"><div class="lbl">Responden</div><div class="val"><?= (int) $summary['responses'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="an-card an-stat"><div class="lbl">Rata-rata Nilai</div><div class="val" style="color:<?= $color($avgAll) ?>"><?= $avgAll === null ? '-' : number_format($avgAll, 2) ?> <small style="font-size:13px;color:#94a3b8;">/ 5</small></div></div></div>
  <div class="col-6 col-md-3"><div class="an-card an-stat"><div class="lbl">Jawaban Nilai Rendah (&le; <?= (int) $limit ?>)</div><div class="val" style="color:#FF5252;"><?= (int) ($summary['low_cnt'] ?? 0) ?></div></div></div>
  <div class="col-6 col-md-3"><div class="an-card an-stat"><div class="lbl">% Nilai Rendah</div><div class="val"><?= $lowPct ?>%</div></div></div>
</div>

<div class="row">
  <!-- Per kategori -->
  <div class="col-lg-5">
    <div class="card an-card">
      <div class="card-header bg-white"><strong><i class="feather icon-layers mr-1 text-primary"></i> Rata-rata per Kategori</strong></div>
      <div class="card-body">
        <?php if (empty($per_category)): ?><p class="text-muted mb-0">Belum ada data.</p><?php endif; ?>
        <?php foreach ($per_category as $c): $v = $c['avg_score'] !== null ? (float) $c['avg_score'] : null; ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between"><span><?= esc($cats[$c['category']] ?? $c['category']) ?> <small class="text-muted">(<?= (int) $c['n'] ?> jawaban)</small></span><strong style="color:<?= $color($v) ?>"><?= $fmt($v) ?></strong></div>
            <?= $bar($v) ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card an-card">
      <div class="card-header bg-white"><strong><i class="feather icon-truck mr-1 text-success"></i> Per Kurir</strong> <small class="text-muted">(pertanyaan kategori Kurir)</small></div>
      <div class="card-body">
        <?php if (empty($per_kurir)): ?><p class="text-muted mb-0">Belum ada data (kuesioner harus terhubung ke rental).</p><?php endif; ?>
        <?php foreach ($per_kurir as $k): $v = $k['avg_score'] !== null ? (float) $k['avg_score'] : null; ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between"><span><?= esc(trim($k['kurir_name']) !== '' ? $k['kurir_name'] : 'Belum ada kurir') ?> <small class="text-muted">(<?= (int) $k['reviews'] ?> review)</small></span><strong style="color:<?= $color($v) ?>"><?= $fmt($v) ?></strong></div>
            <?= $bar($v) ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Tren -->
  <div class="col-lg-7">
    <div class="card an-card">
      <div class="card-header bg-white"><strong><i class="feather icon-trending-up mr-1 text-info"></i> Tren Bulanan</strong> <small class="text-muted">(12 bulan terakhir)</small></div>
      <div class="card-body">
        <?php if (empty($trend)): ?><p class="text-muted mb-0">Belum ada data.</p><?php endif; ?>
        <?php foreach ($trend as $t): $v = $t['avg_score'] !== null ? (float) $t['avg_score'] : null; ?>
          <div class="d-flex align-items-center mb-2" style="gap:10px;">
            <div style="width:74px;font-size:12px;color:#64748b;"><?= esc(date('M Y', strtotime($t['ym'] . '-01'))) ?></div>
            <div style="flex:1;"><?= $bar($v) ?></div>
            <div style="width:90px;text-align:right;font-size:12px;"><strong style="color:<?= $color($v) ?>"><?= $fmt($v) ?></strong> <span class="text-muted">(<?= (int) $t['reviews'] ?>)</span></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Per pertanyaan -->
<div class="card an-card">
  <div class="card-header bg-white"><strong><i class="feather icon-help-circle mr-1 text-warning"></i> Rata-rata per Pertanyaan</strong></div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-sm table-hover mb-0">
        <thead><tr><th>Pertanyaan</th><th style="width:110px;">Kategori</th><th style="width:70px;">Jawaban</th><th style="width:170px;">Distribusi 1–5</th><th style="width:90px;text-align:right;">Rata-rata</th></tr></thead>
        <tbody>
        <?php if (empty($per_question)): ?><tr><td colspan="5" class="text-center text-muted">Belum ada data.</td></tr><?php endif; ?>
        <?php foreach ($per_question as $q):
          $v = $q['avg_score'] !== null ? (float) $q['avg_score'] : null;
          $n = max(1, (int) $q['n']);
          $cols = ['#FF5252', '#FF8A65', '#FFB800', '#9CCC65', '#00C896'];
        ?>
          <tr class="<?= (int) $q['is_active'] ? '' : 'text-muted' ?>">
            <td><?= esc($q['question_text']) ?><?php if (!(int) $q['is_active']): ?> <small>(nonaktif)</small><?php endif; ?></td>
            <td><?= esc($cats[$q['category']] ?? $q['category']) ?></td>
            <td><?= (int) $q['n'] ?></td>
            <td>
              <div class="an-dist" title="1:<?= (int) $q['d1'] ?> 2:<?= (int) $q['d2'] ?> 3:<?= (int) $q['d3'] ?> 4:<?= (int) $q['d4'] ?> 5:<?= (int) $q['d5'] ?>">
                <?php for ($i = 1; $i <= 5; $i++): $w = round(((int) $q['d' . $i] / $n) * 100, 1); ?>
                  <span style="width:<?= $w ?>%;background:<?= $cols[$i - 1] ?>;"></span>
                <?php endfor; ?>
              </div>
            </td>
            <td style="text-align:right;"><strong style="color:<?= $color($v) ?>"><?= $fmt($v) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Nilai rendah -->
<div class="card an-card">
  <div class="card-header bg-white"><strong><i class="feather icon-alert-triangle mr-1 text-danger"></i> Nilai Rendah Terbaru</strong> <small class="text-muted">(&le; <?= (int) $limit ?>, maks. 20)</small></div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Tanggal</th><th>Penyewa</th><th>Invoice</th><th>Pertanyaan</th><th style="width:70px;text-align:center;">Nilai</th></tr></thead>
        <tbody>
        <?php if (empty($low)): ?><tr><td colspan="5" class="text-center text-muted">Tidak ada nilai rendah pada periode ini. 🎉</td></tr><?php endif; ?>
        <?php foreach ($low as $l): ?>
          <tr>
            <td><?= esc(date('d M Y H:i', strtotime($l['created_at']))) ?></td>
            <td><?= esc($l['nama_penyewa']) ?></td>
            <td><?= esc($l['invoice_number'] ?? '-') ?></td>
            <td><?= esc($l['question_text']) ?></td>
            <td class="text-center"><span class="badge badge-danger"><?= esc($l['answer_value']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
