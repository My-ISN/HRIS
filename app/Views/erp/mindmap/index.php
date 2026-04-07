<?php
use App\Models\UsersModel;
$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$user     = (new UsersModel())->where('user_id', $usession['sup_user_id'])->first();
?>
<style>
.mm-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px}
.mm-title{font-size:22px;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:10px}
.mm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px}
.mm-card{background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,.07);overflow:hidden;transition:transform .2s,box-shadow .2s;cursor:pointer;position:relative}
.mm-card:hover{transform:translateY(-3px);box-shadow:0 8px 28px rgba(0,0,0,.13)}
.mm-card-thumb{height:130px;display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden}
.mm-card-thumb svg{width:100%;height:100%}
.mm-card-body{padding:14px 16px}
.mm-card-title{font-size:15px;font-weight:700;color:#1e293b;margin-bottom:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mm-card-desc{font-size:12px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mm-card-meta{font-size:11px;color:#94a3b8;margin-top:8px}
.mm-card-actions{position:absolute;top:10px;right:10px;display:flex;gap:6px;opacity:0;transition:opacity .2s}
.mm-card:hover .mm-card-actions{opacity:1}
.mm-card-act-btn{width:30px;height:30px;border-radius:8px;border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:13px;transition:all .15s}
.mm-new-card{border:2px dashed #cbd5e1;background:transparent;box-shadow:none;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:220px;gap:8px;color:#94a3b8;transition:all .2s}
.mm-new-card:hover{border-color:#7c3aed;color:#7c3aed;background:#faf5ff;transform:none;box-shadow:none}
.mm-empty{text-align:center;padding:60px 20px;color:#94a3b8}
.mm-empty i{font-size:56px;display:block;margin-bottom:16px;opacity:.3}
.theme-colorful{background:linear-gradient(135deg,#ffecd2 0%,#fcb69f 40%,#a18cd1 100%)}
.theme-ocean{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%)}
.theme-forest{background:linear-gradient(135deg,#56ab2f 0%,#a8e063 100%)}
.theme-sunset{background:linear-gradient(135deg,#f093fb 0%,#f5576c 100%)}
.theme-mono{background:linear-gradient(135deg,#2c3e50 0%,#bdc3c7 100%)}
</style>

<div class="row animated fadeInRight">
  <div class="col-md-12">

    <div class="mm-header">
      <div class="mm-title">
        <span style="width:36px;height:36px;background:linear-gradient(135deg,#7c3aed,#a855f7);border-radius:10px;display:flex;align-items:center;justify-content:center">
          <i class="feather icon-share-2" style="color:#fff;font-size:16px"></i>
        </span>
        Mind Map
      </div>
      <?php if ($canAdd): ?>
      <a href="<?= site_url('erp/mindmap/editor/new') ?>" class="btn btn-primary">
        <i class="feather icon-plus mr-1"></i> Buat Mind Map Baru
      </a>
      <?php endif; ?>
    </div>

    <?php if (empty($maps)): ?>
    <div class="mm-empty">
      <i class="feather icon-share-2"></i>
      <p style="font-size:16px;font-weight:600;color:#475569;margin-bottom:8px">Belum ada Mind Map</p>
      <p style="font-size:13px;margin-bottom:20px">Buat mind map pertamamu untuk mulai memetakan ide</p>
      <?php if ($canAdd): ?>
      <a href="<?= site_url('erp/mindmap/editor/new') ?>" class="btn btn-primary btn-lg">
        <i class="feather icon-plus mr-2"></i>Buat Sekarang
      </a>
      <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="mm-grid">
      <!-- Card baru -->
      <?php if ($canAdd): ?>
      <a href="<?= site_url('erp/mindmap/editor/new') ?>" class="mm-card mm-new-card" style="text-decoration:none">
        <i class="feather icon-plus-circle" style="font-size:36px"></i>
        <span style="font-size:14px;font-weight:600">Buat Mind Map Baru</span>
      </a>
      <?php endif; ?>

      <?php
      $themeMap = ['colorful'=>'theme-colorful','ocean'=>'theme-ocean','forest'=>'theme-forest','sunset'=>'theme-sunset','mono'=>'theme-mono'];
      foreach ($maps as $map):
        $theme = $themeMap[$map['color_theme'] ?? 'colorful'] ?? 'theme-colorful';
        $updAt = !empty($map['updated_at']) ? date('d M Y', strtotime($map['updated_at'])) : date('d M Y', strtotime($map['created_at']));
        // Count nodes
        $mapJson = json_decode($map['map_data'] ?? '{}', true);
        $nodeCount = count($mapJson['nodes'] ?? []);
      ?>
      <div class="mm-card" onclick="window.location='<?= site_url('erp/mindmap/editor/' . $map['map_id']) ?>'">
        <div class="mm-card-thumb <?= $theme ?>">
          <!-- Mini preview SVG -->
          <svg viewBox="-120 -80 240 160" xmlns="http://www.w3.org/2000/svg" style="opacity:.35">
            <ellipse cx="0" cy="0" rx="32" ry="20" fill="rgba(255,255,255,.9)"/>
            <?php
            $angles = [0, 45, 90, 135, 180, 225, 270, 315];
            $r = [70, 85, 75, 90, 80, 72, 88, 78];
            for ($ai = 0; $ai < min($nodeCount - 1, 6); $ai++):
              $rad = deg2rad($angles[$ai]);
              $nx  = cos($rad) * 65;
              $ny  = sin($rad) * 45;
            ?>
            <line x1="28" y1="0" x2="<?= $nx ?>" y2="<?= $ny ?>" stroke="rgba(255,255,255,.6)" stroke-width="1.5"/>
            <ellipse cx="<?= $nx ?>" cy="<?= $ny ?>" rx="18" ry="11" fill="rgba(255,255,255,.6)"/>
            <?php endfor; ?>
          </svg>
          <div class="mm-card-actions">
            <?php $isOwner = ($map['user_id'] == $currentUserId) || $isCompany; ?>
            <?php if ($canEdit && $isOwner): ?>
            <button class="mm-card-act-btn" style="background:rgba(255,255,255,.9);color:#7c3aed"
              onclick="event.stopPropagation();window.location='<?= site_url('erp/mindmap/editor/' . $map['map_id']) ?>'">
              <i class="feather icon-edit" style="font-size:13px"></i>
            </button>
            <?php endif; ?>
            <?php if ($canDelete && $isOwner): ?>
            <button class="mm-card-act-btn" style="background:rgba(255,255,255,.9);color:#ef4444"
              onclick="event.stopPropagation();deleteMap(<?= $map['map_id'] ?>, '<?= esc($map['title']) ?>')">
              <i class="feather icon-trash-2" style="font-size:13px"></i>
            </button>
            <?php endif; ?>
          </div>
        </div>
        <div class="mm-card-body">
          <div class="mm-card-title"><?= esc($map['title']) ?></div>
          <div class="mm-card-desc"><?= esc($map['description'] ?? '') ?: '<span style="color:#cbd5e1">Tidak ada deskripsi</span>' ?></div>
          <div class="mm-card-meta">
            <i class="feather icon-circle" style="font-size:9px"></i> <?= $nodeCount ?> node
            &nbsp;·&nbsp;
            <i class="feather icon-clock" style="font-size:9px"></i> <?= $updAt ?>
            <?php if ($isCompany): ?>
            &nbsp;·&nbsp; <i class="feather icon-user" style="font-size:9px"></i>
            <?php $mapOwnerU = (new App\Models\UsersModel())->select("first_name,last_name")->where("user_id", $map["user_id"])->first(); ?>
            <?= esc(trim(($mapOwnerU["first_name"] ?? "") . " " . ($mapOwnerU["last_name"] ?? ""))) ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  </div>
</div>

<script>
function deleteMap(id, title) {
  if (!confirm('Hapus mind map "' + title + '"?')) return;
  $.post('<?= site_url('erp/mindmap/delete') ?>', {
    map_id: id,
    '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || '<?= csrf_hash() ?>'
  }, function(res) {
    if (res.result) { toastr.success(res.result); setTimeout(() => location.reload(), 800); }
    else toastr.error(res.error);
  }, 'json');
}
</script>
