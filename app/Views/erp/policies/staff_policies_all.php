<?php
use App\Models\UsersModel;
use App\Models\PolicyModel;
use App\Models\PolicyCategoryModel;

$UsersModel          = new UsersModel();
$PolicyModel         = new PolicyModel();
$PolicyCategoryModel = new PolicyCategoryModel();

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

$get_data = $PolicyModel->where('company_id', $company_id)->orderBy('policy_id','ASC')->findAll();
$db_cats  = $PolicyCategoryModel->getByCompany((int)$company_id);

// Buat map category_id => kategori
$cat_map = [];
foreach ($db_cats as $c) $cat_map[$c['category_id']] = $c;

// Group policies by category_id
$grouped = [];
foreach ($get_data as $r) {
    $cid = $r['category_id'] ?? 0;
    $grouped[$cid][] = $r;
}
?>

<!-- ══ HEADER ══════════════════════════════════════════════════════ -->
<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h4 class="mb-0 font-weight-bold">
      <i class="feather icon-pocket mr-2 text-primary"></i><?= lang('Dashboard.xin_view_policies') ?>
    </h4>
    <small class="text-muted"><?= count($get_data) ?> peraturan tersimpan</small>
  </div>
  <?php if (in_array('policy2', staff_role_resource()) || $user_info['user_type'] === 'company'): ?>
  <a href="<?= site_url('erp/policies-list') ?>" class="btn btn-primary btn-sm">
    <i class="feather icon-plus mr-1"></i><?= lang('Main.xin_add_new') ?> <?= lang('Dashboard.header_policy') ?>
  </a>
  <?php endif; ?>
</div>

<?php if (empty($get_data)): ?>
<div class="card">
  <div class="card-body text-center py-5">
    <i class="feather icon-pocket text-muted" style="font-size:48px;opacity:.3;"></i>
    <p class="text-muted mt-3">Belum ada peraturan yang ditambahkan.</p>
    <?php if (in_array('policy2', staff_role_resource()) || $user_info['user_type'] === 'company'): ?>
    <a href="<?= site_url('erp/policies-list') ?>" class="btn btn-primary btn-sm">
      <i class="feather icon-plus mr-1"></i>Tambah Peraturan
    </a>
    <?php endif; ?>
  </div>
</div>
<?php else: ?>

<!-- ══ FILTER KATEGORI ═════════════════════════════════════════════ -->
<div class="d-flex flex-wrap mb-3" style="gap:8px;">
  <button class="btn btn-primary btn-sm btn-cat-filter active" data-cat="all" style="border-radius:20px;">
    <i class="feather icon-grid mr-1"></i>Semua
    <span class="badge badge-light text-primary ml-1"><?= count($get_data) ?></span>
  </button>
  <?php foreach ($db_cats as $c):
    if (!isset($grouped[$c['category_id']])) continue; ?>
  <button class="btn btn-light btn-sm btn-cat-filter" data-cat="<?= $c['category_id'] ?>" style="border-radius:20px;">
    <span class="badge badge-<?= esc($c['color']) ?> mr-1"><?= count($grouped[$c['category_id']]) ?></span>
    <?= esc($c['name']) ?>
  </button>
  <?php endforeach; ?>
  <!-- Policy tanpa kategori -->
  <?php if (!empty($grouped[0])): ?>
  <button class="btn btn-light btn-sm btn-cat-filter" data-cat="0" style="border-radius:20px;">
    <span class="badge badge-secondary mr-1"><?= count($grouped[0]) ?></span>Tanpa Kategori
  </button>
  <?php endif; ?>
</div>

<!-- ══ SECTION PER KATEGORI ════════════════════════════════════════ -->
<?php
// Render kategori dari DB dulu
$rendered_cids = [];
foreach ($db_cats as $c):
    $cid = $c['category_id'];
    if (!isset($grouped[$cid])) continue;
    $rendered_cids[] = $cid;
    $policies = $grouped[$cid];
    $color    = $c['color'];
?>
<div class="cat-section mb-4" data-cat="<?= $cid ?>">
  <div class="d-flex align-items-center mb-2">
    <span class="badge badge-<?= esc($color) ?> mr-2" style="font-size:13px;padding:6px 12px;border-radius:12px;">
      <?= esc($c['name']) ?>
    </span>
    <small class="text-muted"><?= count($policies) ?> peraturan</small>
    <hr class="flex-grow-1 ml-3 my-0" style="border-color:#e0e0e0;">
  </div>

  <div class="card">
    <div class="row no-gutters">
      <!-- Sidebar -->
      <div class="col-md-4 border-right">
        <ul class="nav flex-column nav-tabs px-0 py-2" role="tablist">
          <?php foreach ($policies as $i => $r):
            $pid = 'p' . $r['policy_id']; ?>
          <li class="nav-item">
            <a class="nav-link d-flex align-items-center px-3 py-2 <?= $i===0?'active':'' ?>"
               data-toggle="tab" href="#content-<?= $pid ?>" role="tab">
              <span class="badge badge-<?= esc($color) ?> mr-2"
                    style="min-width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;">
                <?= $i+1 ?>
              </span>
              <span style="font-size:13px;line-height:1.3;"><?= esc($r['title']) ?></span>
              <?php if (!empty($r['attachment'])): ?>
              <i class="feather <?= ($r['attachment_type']==='pdf')?'icon-file-text text-danger':'icon-image text-info' ?> ml-auto" style="font-size:12px;"></i>
              <?php endif; ?>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <!-- Konten -->
      <div class="col-md-8">
        <div class="tab-content p-0">
          <?php foreach ($policies as $i => $r):
            $pid     = 'p' . $r['policy_id'];
            $att_url = !empty($r['attachment']) ? base_url('uploads/policy/'.$r['attachment']) : '';
            $att_type= $r['attachment_type'] ?? '';
            $added_by_user = $UsersModel->where('user_id',$r['added_by'])->first();
            $added_name    = $added_by_user ? esc($added_by_user['first_name'].' '.($added_by_user['last_name']??'')) : '—';
          ?>
          <div class="tab-pane fade <?= $i===0?'show active':'' ?>" id="content-<?= $pid ?>" role="tabpanel">
            <div class="p-4">
              <div class="d-flex align-items-start justify-content-between mb-3">
                <div>
                  <h5 class="font-weight-bold mb-1"><?= esc($r['title']) ?></h5>
                  <span class="badge badge-light-<?= esc($color) ?>"><?= esc($c['name']) ?></span>
                  <small class="text-muted ml-2"><i class="feather icon-calendar mr-1"></i><?= set_date_format($r['created_at']) ?></small>
                </div>
                <?php if ($att_url): ?>
                  <?php if ($att_type==='pdf'): ?>
                  <a href="<?= $att_url ?>" target="_blank" class="btn btn-sm btn-light-danger flex-shrink-0">
                    <i class="feather icon-file-text mr-1"></i>Buka PDF
                  </a>
                  <?php else: ?>
                  <a href="<?= $att_url ?>" target="_blank" class="flex-shrink-0">
                    <img src="<?= $att_url ?>" style="width:56px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #e0e0e0;">
                  </a>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
              <hr class="mt-0 mb-3">
              <div class="policy-body" style="font-size:14px;line-height:1.8;color:#444;">
                <?= nl2br(html_entity_decode(esc($r['description']))) ?>
              </div>
              <div class="mt-4 pt-3 border-top d-flex align-items-center" style="font-size:12px;color:#aaa;">
                <i class="feather icon-user mr-1"></i>
                Ditambahkan oleh <strong class="ml-1 mr-2"><?= $added_name ?></strong>
                <i class="feather icon-clock mr-1"></i><?= set_date_format($r['created_at']) ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>

<!-- Policy tanpa kategori (category_id = 0 atau null) -->
<?php if (!empty($grouped[0])): $policies = $grouped[0]; ?>
<div class="cat-section mb-4" data-cat="0">
  <div class="d-flex align-items-center mb-2">
    <span class="badge badge-secondary mr-2" style="font-size:13px;padding:6px 12px;border-radius:12px;">Tanpa Kategori</span>
    <small class="text-muted"><?= count($policies) ?> peraturan</small>
    <hr class="flex-grow-1 ml-3 my-0" style="border-color:#e0e0e0;">
  </div>
  <div class="card">
    <div class="row no-gutters">
      <div class="col-md-4 border-right">
        <ul class="nav flex-column nav-tabs px-0 py-2" role="tablist">
          <?php foreach ($policies as $i => $r):
            $pid = 'p'.$r['policy_id']; ?>
          <li class="nav-item">
            <a class="nav-link d-flex align-items-center px-3 py-2 <?= $i===0?'active':'' ?>"
               data-toggle="tab" href="#content-<?= $pid ?>" role="tab">
              <span class="badge badge-secondary mr-2" style="min-width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;"><?= $i+1 ?></span>
              <span style="font-size:13px;"><?= esc($r['title']) ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="col-md-8">
        <div class="tab-content p-0">
          <?php foreach ($policies as $i => $r):
            $pid = 'p'.$r['policy_id'];
            $added_by_user = $UsersModel->where('user_id',$r['added_by'])->first();
            $added_name    = $added_by_user ? esc($added_by_user['first_name'].' '.($added_by_user['last_name']??'')) : '—';
          ?>
          <div class="tab-pane fade <?= $i===0?'show active':'' ?>" id="content-<?= $pid ?>" role="tabpanel">
            <div class="p-4">
              <h5 class="font-weight-bold mb-1"><?= esc($r['title']) ?></h5>
              <hr class="mt-2 mb-3">
              <div class="policy-body" style="font-size:14px;line-height:1.8;color:#444;">
                <?= nl2br(html_entity_decode(esc($r['description']))) ?>
              </div>
              <div class="mt-4 pt-3 border-top d-flex align-items-center" style="font-size:12px;color:#aaa;">
                <i class="feather icon-user mr-1"></i>
                Ditambahkan oleh <strong class="ml-1 mr-2"><?= $added_name ?></strong>
                <i class="feather icon-clock mr-1"></i><?= set_date_format($r['created_at']) ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>

<style>
.nav-tabs .nav-link { border:none; border-radius:0; color:#555; transition:background .15s,color .15s; }
.nav-tabs .nav-link:hover { background:#f5f6fa; color:#333; }
.nav-tabs .nav-link.active { background:#f0f4ff; color:#4680ff; border-left:3px solid #4680ff; font-weight:600; }
.cat-section { display:block; }
.cat-section.hidden { display:none; }
.btn-cat-filter { transition:all .2s; }
.btn-cat-filter.active { font-weight:600; box-shadow:0 2px 8px rgba(0,0,0,.12); }
</style>

<script>
$(document).ready(function() {
  $('.btn-cat-filter').click(function() {
    $('.btn-cat-filter').removeClass('active');
    $(this).addClass('active');
    var cat = $(this).data('cat');
    if (cat === 'all') {
      $('.cat-section').removeClass('hidden');
    } else {
      $('.cat-section').addClass('hidden');
      $('.cat-section[data-cat="' + cat + '"]').removeClass('hidden');
    }
  });
});
</script>
