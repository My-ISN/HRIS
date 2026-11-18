<?php
/**
 * Manage Template Indicators - Card Grid Selection Layout
 */
$selectedIds = array_column($selectedItems, 'indicator_id');
$totalCount = count($allIndicators);
$selectedCount = count($selectedIds);

// Group indicators by category
$groupedIndicators = [];
foreach ($allIndicators as $ind) {
    $cat = $ind['kategori'] ?: 'Lainnya';
    $groupedIndicators[$cat][] = $ind;
}
?>

<style>
/* Card Item Selection Styles */
.indicator-card-item {
  border: 1.5px solid #e2e8f0;
  border-radius: 10px;
  padding: 12px 14px;
  background-color: #fff;
  cursor: pointer;
  transition: all 0.2s ease-in-out;
  user-select: none;
  position: relative;
}
.indicator-card-item:hover {
  border-color: #cbd5e1;
  box-shadow: 0 3px 10px rgba(0,0,0,.04);
  transform: translateY(-1px);
}
.indicator-card-item.is-selected {
  border-color: #6366f1 !important;
  background-color: #f8f9ff !important;
  box-shadow: 0 2px 8px rgba(99, 102, 241, 0.12);
}

/* Custom Checkbox */
.custom-check-box {
  width: 18px;
  height: 18px;
  min-width: 18px;
  accent-color: #6366f1;
  cursor: pointer;
  margin-top: 2px;
}

/* Category Container Card */
.category-group-card {
  background: #fff;
  border-radius: 14px;
  border: 1px solid #f1f5f9;
  box-shadow: 0 1px 4px rgba(0,0,0,.04);
  margin-bottom: 20px;
}
.category-group-header {
  padding: 12px 18px;
  border-bottom: 1px solid #f1f5f9;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
</style>

<!-- Top Header Row -->
<div class="row mb-3">
  <div class="col-12">
    <div class="card border-0 shadow-sm" style="border-radius: 14px;">
      <div class="card-body py-3 px-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
          <div class="d-flex align-items-center">
            <a href="<?= site_url('erp/checklist-templates') ?>" class="btn btn-sm btn-light border mr-3 font-weight-bold" style="border-radius: 8px;">
              <i class="feather icon-arrow-left mr-1"></i> Kembali
            </a>
            <div>
              <h5 class="mb-0 font-weight-bold text-dark">
                Penyusunan Indikator: <span class="text-primary"><?= esc($template['nama_template']) ?></span>
              </h5>
              <small class="text-muted"><?= esc($template['deskripsi'] ?: 'Pilih indikator-indikator yang wajib dicek saat scan barcode laptop pada proyek ini.') ?></small>
            </div>
          </div>
          <div class="d-flex align-items-center mt-2 mt-sm-0">
            <span class="badge badge-light-primary font-weight-bold px-3 py-2 mr-3" style="font-size: 13px; border-radius: 8px;">
              <i class="feather icon-check-circle mr-1"></i><span id="selectedCountText"><?= $selectedCount ?></span> / <?= $totalCount ?> Indikator Terpilih
            </span>
            <button type="button" class="btn btn-primary font-weight-bold px-4 shadow-sm" style="border-radius: 8px;" onclick="saveTemplateIndicators()">
              <i class="feather icon-save mr-1"></i> Simpan Pilihan
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Quick Action & Info Alert -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex flex-wrap align-items-center justify-content-between bg-white p-3 rounded shadow-sm border" style="border-radius: 12px !important;">
      <div class="small text-muted mb-2 mb-md-0">
        <i class="feather icon-info mr-1 text-primary"></i> Klik pada kotak indikator untuk mengaktifkan/menonaktifkan checklist yang akan muncul di aplikasi mobile Android.
      </div>
      <div class="btn-group btn-group-sm" role="group">
        <button type="button" class="btn btn-outline-primary font-weight-bold" onclick="toggleSelectAll(true)">
          <i class="feather icon-check-square mr-1"></i> Pilih Semua
        </button>
        <button type="button" class="btn btn-outline-secondary font-weight-bold" onclick="toggleSelectAll(false)">
          <i class="feather icon-square mr-1"></i> Kosongkan
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Main Form with Grouped Cards in Responsive Columns -->
<form id="formIndicatorsSelection">
  <?= csrf_field() ?>
  <input type="hidden" name="template_id" value="<?= $template['id'] ?>">

  <div class="row">
    <?php foreach ($groupedIndicators as $category => $items): ?>
      <?php
        $iconCat = 'icon-monitor text-primary';
        $badgeClass = 'badge-light-primary';
        if ($category === 'Hardware') { $iconCat = 'icon-hard-drive text-info'; $badgeClass = 'badge-light-info'; }
        elseif ($category === 'Kelengkapan') { $iconCat = 'icon-package text-warning'; $badgeClass = 'badge-light-warning'; }
        elseif ($category === 'Fisik') { $iconCat = 'icon-shield text-danger'; $badgeClass = 'badge-light-danger'; }
      ?>
      <div class="col-xl-4 col-lg-6 col-md-6 mb-4">
        <div class="category-group-card h-100">
          <div class="category-group-header">
            <div class="font-weight-bold text-dark" style="font-size: 14px;">
              <i class="feather <?= $iconCat ?> mr-2"></i><?= esc($category) ?>
            </div>
            <span class="badge <?= $badgeClass ?> font-weight-bold px-2 py-1" style="font-size: 11px; border-radius: 6px;">
              <?= count($items) ?> Item
            </span>
          </div>
          <div class="p-3">
            <div class="d-flex flex-column gap-2" style="gap: 10px;">
              <?php foreach ($items as $ind): ?>
                <?php $isChecked = in_array($ind['id'], $selectedIds); ?>
                <div class="indicator-card-item <?= $isChecked ? 'is-selected' : '' ?>" onclick="toggleCardItem(this, event)">
                  <div class="d-flex align-items-start">
                    <input type="checkbox" class="custom-check-box indicator-checkbox mr-3" name="indicator_ids[]" value="<?= $ind['id'] ?>" <?= $isChecked ? 'checked' : '' ?> onclick="handleCheckboxClick(event, this)">
                    <div class="flex-grow-1">
                      <div class="font-weight-bold text-dark mb-1" style="font-size: 13px; line-height: 1.3;">
                        <?= esc($ind['nama_indikator']) ?>
                      </div>
                      <?php if (!empty($ind['deskripsi'])): ?>
                        <small class="text-muted d-block" style="font-size: 11px; line-height: 1.3;">
                          <?= esc($ind['deskripsi']) ?>
                        </small>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Bottom Floating Save Bar -->
  <div class="row mt-2 mb-4">
    <div class="col-12 text-right">
      <a href="<?= site_url('erp/checklist-templates') ?>" class="btn btn-light px-4 mr-2" style="border-radius: 8px;">Batal</a>
      <button type="button" class="btn btn-primary font-weight-bold px-5 shadow-sm" style="border-radius: 8px;" onclick="saveTemplateIndicators()">
        <i class="feather icon-save mr-1"></i> Simpan Pilihan Indikator
      </button>
    </div>
  </div>
</form>

<script>
function toggleCardItem(card, event) {
  // If clicked directly on the input element, let handleCheckboxClick take care
  if (event.target.type === 'checkbox') return;

  const chk = card.querySelector('.indicator-checkbox');
  if (chk) {
    chk.checked = !chk.checked;
    updateCardState(card, chk.checked);
    updateSelectedCount();
  }
}

function handleCheckboxClick(event, chk) {
  event.stopPropagation();
  const card = chk.closest('.indicator-card-item');
  if (card) {
    updateCardState(card, chk.checked);
    updateSelectedCount();
  }
}

function updateCardState(card, isChecked) {
  if (isChecked) {
    card.classList.add('is-selected');
  } else {
    card.classList.remove('is-selected');
  }
}

function updateSelectedCount() {
  const allChecked = document.querySelectorAll('.indicator-checkbox:checked');
  const countText = document.getElementById('selectedCountText');
  if (countText) countText.innerText = allChecked.length;
}

function toggleSelectAll(selectAll) {
  const checkboxes = document.querySelectorAll('.indicator-checkbox');
  checkboxes.forEach(chk => {
    chk.checked = selectAll;
    const card = chk.closest('.indicator-card-item');
    if (card) updateCardState(card, selectAll);
  });
  updateSelectedCount();
}

function saveTemplateIndicators() {
  const form = document.getElementById('formIndicatorsSelection');
  const formData = new FormData(form);

  fetch('<?= site_url("erp/checklist-templates/save_template_indicators") ?>', {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(res => {
    if (res.status) {
      toastr.success(res.message);
      setTimeout(() => {
        window.location.href = '<?= site_url("erp/checklist-templates") ?>';
      }, 600);
    } else {
      toastr.error(res.message);
    }
  })
  .catch(() => {
    toastr.error('Terjadi kesalahan saat menyimpan data.');
  });
}
</script>
