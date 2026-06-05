<?php defined('BASEPATH') or defined('FCPATH') or exit('No direct script access allowed'); 
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$UsersModel = new \App\Models\UsersModel();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
<style>
.bg-card { background:#fff; border-radius:14px; border:none; box-shadow:0 1px 6px rgba(0,0,0,.07); padding:20px; transition:transform .18s,box-shadow .18s; }
.bg-card:hover { transform:translateY(-3px); box-shadow:0 6px 20px rgba(0,0,0,.10); }
.bg-project-title { font-weight:700; font-size:15px; color:#1a202c; }
.bg-badge { display:inline-block; padding:2px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.bg-badge.active    { background:#dcfce7; color:#16a34a; }
.bg-badge.inactive  { background:#f3f4f6; color:#6b7280; }
.bg-badge.completed { background:#dbeafe; color:#2563eb; }
.bg-nums { display:flex; gap:16px; margin:14px 0 10px; }
.bg-nums-item label { font-size:10px; color:#8492a6; display:block; margin-bottom:2px; }
.bg-nums-item span  { font-weight:700; font-size:14px; }
.bg-util-label { display:flex; justify-content:space-between; font-size:11px; color:#8492a6; margin-bottom:4px; }
.bg-progress   { height:7px; border-radius:4px; background:#f1f5f9; }
.bg-progress-fill { height:100%; border-radius:4px; transition:width .6s; }
.bg-actions    { display:flex; gap:8px; margin-top:14px; padding-top:12px; border-top:1px solid #f1f5f9; }
.bg-date       { font-size:11px; color:#8492a6; }
.bg-category-tag { display:inline-block; padding:2px 8px; border-radius:6px; font-size:11px; font-weight:500; background:#ede9fe; color:#7c3aed; margin-bottom:8px; }

/* Search bar */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar input { flex:1; min-width:180px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.budget-searchbar input:focus { border-color:#6366f1; }

/* Stat Cards Styles */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); }
.exp-stat-label { font-size:11px; color:#8492a6; }
.exp-stat-value { font-size:18px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }
</style>

<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Budget
      </h4>
      <?php if ($user_info['user_type'] === 'company' || in_array('bgt2', staff_role_resource())): ?>
      <button class="btn btn-primary" id="btn-create-budget" style="border-radius:8px;font-weight:600;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Create Budget
      </button>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Stats Row -->
<div class="row mb-3" id="budget-stats-row">
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Budget</div>
      <div class="exp-stat-value text-primary" id="bs-total">—</div>
      <div class="exp-stat-sub">Allocated</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Spent</div>
      <div class="exp-stat-value" style="color:#f97316;" id="bs-spent">—</div>
      <div class="exp-stat-sub">Spent (Approved)</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Remaining</div>
      <div class="exp-stat-value" style="color:#10b981;" id="bs-remaining">—</div>
      <div class="exp-stat-sub">Available</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Avg Utilization</div>
      <div class="exp-stat-value" style="color:#0ea5e9;" id="bs-utilization">—</div>
      <div class="exp-stat-sub">Use Percentage</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Active Budgets</div>
      <div class="exp-stat-value" style="color:#22c55e;" id="bs-active">—</div>
      <div class="exp-stat-sub">Running Budgets</div>
    </div>
  </div>
</div>

<!-- Filter Bar -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="budget-searchbar">
      <input type="text" id="budget-search" placeholder="Search budgets..." />
      <button class="btn btn-primary btn-sm" onclick="loadBudgets()" style="border-radius:8px;">
        <i data-feather="search" style="width:13px;height:13px;margin-right:4px;"></i>Search
      </button>
      <select id="budget-project-filter" class="form-control" style="width:200px;border-radius:8px;font-size:13px;" onchange="loadBudgets()">
        <option value="">All Projects</option>
        <?php foreach ($projects as $p): ?>
          <option value="<?= $p['project_id'] ?>"><?= esc($p['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
</div>

<!-- Grid -->
<div class="row" id="budget-grid">
  <div class="col-12 text-center py-5">
    <div class="spinner-border text-primary"></div>
    <p class="mt-2 text-muted">Loading budgets...</p>
  </div>
</div>

<?php echo view('erp/budget/dialog_budget'); ?>

<script>
const PROJECTS_DATA = <?= json_encode($projects) ?>;
const CATEGORIES_DATA = <?= json_encode($categories) ?>;

const CAN_ADD_BUDGET = <?= ($user_info['user_type'] === 'company' || in_array('bgt2', staff_role_resource())) ? 'true' : 'false' ?>;
const CAN_EDIT_BUDGET = <?= ($user_info['user_type'] === 'company' || in_array('bgt3', staff_role_resource())) ? 'true' : 'false' ?>;
const CAN_DELETE_BUDGET = <?= ($user_info['user_type'] === 'company' || in_array('bgt4', staff_role_resource())) ? 'true' : 'false' ?>;

function formatRp(val) {
  return 'Rp ' + parseFloat(val).toLocaleString('id-ID', {minimumFractionDigits:0, maximumFractionDigits:0});
}

function loadBudgetStats() {
  fetch('<?= site_url('erp/budget/budget_stats') ?>')
    .then(r => r.json())
    .then(s => {
      document.getElementById('bs-total').textContent       = s.total_budget_fmt || '—';
      document.getElementById('bs-spent').textContent       = s.total_spent_fmt || '—';
      document.getElementById('bs-remaining').textContent   = s.remaining_fmt || '—';
      document.getElementById('bs-utilization').textContent = (s.utilization || 0) + '%';
      document.getElementById('bs-active').textContent      = s.active_budgets || '0';
    });
}

function loadBudgets() {
  const search  = document.getElementById('budget-search').value;
  const proj_id = document.getElementById('budget-project-filter').value;
  const grid    = document.getElementById('budget-grid');
  grid.innerHTML = '<div class="col-12 text-center py-4"><div class="spinner-border text-primary"></div></div>';

  fetch(`<?= site_url('erp/budget/budget_grid_list') ?>?search=${encodeURIComponent(search)}&project_id=${proj_id}`)
    .then(r => r.json())
    .then(data => {
      if (!data.length) {
        const createLink = CAN_ADD_BUDGET ? '<p class="mt-3 text-muted">No budgets found. <a href="#" onclick="openAddBudget()">Create one!</a></p>' : '<p class="mt-3 text-muted">No budgets found.</p>';
        grid.innerHTML = `<div class="col-12 text-center py-5">
          <i data-feather="briefcase" style="width:48px;height:48px;opacity:.2;"></i>
          ${createLink}
        </div>`;
        if (typeof feather !== 'undefined') feather.replace();
        return;
      }

      grid.innerHTML = data.map(b => {
        const statusBadge = b.status == 1 ? '<span class="bg-badge active">Active</span>'
          : b.status == 2 ? '<span class="bg-badge completed">Completed</span>'
          : '<span class="bg-badge inactive">Inactive</span>';

        const utilColor = b.utilization >= 90 ? '#ef4444' : b.utilization >= 60 ? '#f59e0b' : '#10b981';

        let actionsHtml = '';
        if (CAN_EDIT_BUDGET || CAN_DELETE_BUDGET) {
          actionsHtml += '<div class="bg-actions">';
          if (CAN_EDIT_BUDGET) {
            actionsHtml += `<button class="btn btn-sm btn-light-primary" onclick="editBudget(${b.budget_id})" title="Edit"><i data-feather="edit-2" style="width:13px;height:13px;"></i></button> `;
          }
          if (CAN_DELETE_BUDGET) {
            actionsHtml += `<button class="btn btn-sm btn-light-danger" onclick="deleteBudget(${b.budget_id})" title="Delete"><i data-feather="trash-2" style="width:13px;height:13px;"></i></button>`;
          }
          actionsHtml += '</div>';
        }

        return `<div class="col-xl-3 col-lg-4 col-md-6 mb-4">
          <div class="bg-card">
            <div class="d-flex align-items-start justify-content-between">
              <div class="bg-project-title text-truncate" style="max-width:160px;" title="${b.project_name||'—'}">${b.project_name||'—'}</div>
              ${statusBadge}
            </div>
            <div class="text-muted" style="font-size:11px;margin-top:2px;">Project Budget</div>
            ${b.category ? `<div class="bg-category-tag mt-2">${b.category}</div>` : ''}
            <div class="bg-nums">
              <div class="bg-nums-item">
                <label>Total</label>
                <span class="text-primary">${b.total_budget_fmt}</span>
              </div>
              <div class="bg-nums-item">
                <label>Spent</label>
                <span style="color:#f97316;">${b.spent_fmt}</span>
              </div>
              <div class="bg-nums-item">
                <label>Left</label>
                <span style="color:#10b981;">${b.left_fmt}</span>
              </div>
            </div>
            <div class="bg-util-label">
              <span>Utilization</span>
              <span>${b.utilization}%</span>
            </div>
            <div class="bg-progress">
              <div class="bg-progress-fill" style="width:${Math.min(b.utilization,100)}%;background:${utilColor};"></div>
            </div>
            <div class="d-flex align-items-center gap-1 mt-2">
              ${b.start_date ? `<span class="bg-date">${b.start_date}</span>` : ''}
            </div>
            ${actionsHtml}
          </div>
        </div>`;
      }).join('');

      if (typeof feather !== 'undefined') feather.replace();
    })
    .catch(e => {
      grid.innerHTML = '<div class="col-12 text-center py-4 text-danger">Gagal memuat data budget.</div>';
    });
}

// Open add modal
function openAddBudget() {
  if (!CAN_ADD_BUDGET) return;
  document.getElementById('budget-modal-title').textContent = 'Add Budget';
  document.getElementById('form-add-budget').reset();
  document.getElementById('edit-budget-id').value = '';
  const submitBtn = document.querySelector('#form-add-budget button[type="submit"]');
  if (submitBtn) {
    submitBtn.style.display = 'inline-block';
  }
  document.querySelectorAll('#form-add-budget input, #form-add-budget select, #form-add-budget textarea').forEach(el => {
    el.disabled = false;
  });
  $('#modalBudget').modal('show');
}

// Edit/View budget
function editBudget(id) {
  fetch(`<?= site_url('erp/budget/read_budget') ?>?budget_id=${id}`)
    .then(r => r.json())
    .then(b => {
      document.getElementById('budget-modal-title').textContent = CAN_EDIT_BUDGET ? 'Edit Budget' : 'View Budget';
      document.getElementById('edit-budget-id').value     = b.budget_id;
      document.getElementById('bgt-project').value        = b.project_id;
      document.getElementById('bgt-total').value          = parseFloat(b.total_budget || 0).toLocaleString('id-ID');
      document.getElementById('bgt-period').value         = b.period_type;
      document.getElementById('bgt-start').value          = b.start_date || '';
      document.getElementById('bgt-end').value            = b.end_date || '';
      document.getElementById('bgt-desc').value           = b.description || '';
      document.getElementById('bgt-category').value       = b.category || '';
      
      const submitBtn = document.querySelector('#form-add-budget button[type="submit"]');
      if (submitBtn) {
        submitBtn.style.display = CAN_EDIT_BUDGET ? 'inline-block' : 'none';
      }
      
      // Disable form fields if cannot edit
      document.querySelectorAll('#form-add-budget input, #form-add-budget select, #form-add-budget textarea').forEach(el => {
        if (el.id !== 'edit-budget-id') {
          el.disabled = !CAN_EDIT_BUDGET;
        }
      });

      $('#modalBudget').modal('show');
    });
}

// Delete budget
function deleteBudget(id) {
  if (!CAN_DELETE_BUDGET) return;
  if (!confirm('Hapus budget ini? Data tidak dapat dikembalikan.')) return;
  const fd = new FormData();
  fd.append('budget_id', id);
  fetch('<?= site_url('erp/budget/delete_budget') ?>', { method:'POST', body:fd })
    .then(r => r.json())
    .then(d => {
      if (d.status == 1) {
        Swal.fire({ icon:'success', title:'Dihapus!', text:d.message, timer:1500, showConfirmButton:false });
        loadBudgets();
        loadBudgetStats();
      }
    });
}

// Form submit
document.getElementById('form-add-budget').addEventListener('submit', function(e) {
  e.preventDefault();
  const id  = document.getElementById('edit-budget-id').value;
  if (id && !CAN_EDIT_BUDGET) return;
  if (!id && !CAN_ADD_BUDGET) return;

  const url = id
    ? '<?= site_url('erp/budget/update_budget') ?>'
    : '<?= site_url('erp/budget/add_budget') ?>';
  const fd  = new FormData(this);
  if (id) fd.append('budget_id', id);

  fetch(url, { method:'POST', body:fd })
    .then(r => r.json())
    .then(d => {
      if (d.status == 1) {
        $('#modalBudget').modal('hide');
        Swal.fire({ icon:'success', title:'Berhasil!', text:d.message, timer:1500, showConfirmButton:false });
        loadBudgets();
        loadBudgetStats();
      } else {
        Swal.fire({ icon:'error', title:'Gagal', text:d.message || 'Terjadi kesalahan' });
      }
    });
});

const btnCreate = document.getElementById('btn-create-budget');
if (btnCreate) btnCreate.addEventListener('click', openAddBudget);

document.getElementById('budget-search').addEventListener('keyup', function(e) {
  if (e.key === 'Enter') loadBudgets();
});

loadBudgets();
loadBudgetStats();

// Auto format thousands with dots for Rupiah input
document.querySelectorAll('.rupiah-input').forEach(input => {
  input.addEventListener('input', function(e) {
    let value = this.value.replace(/[^0-9]/g, '');
    if (value) {
      this.value = parseInt(value, 10).toLocaleString('id-ID');
    } else {
      this.value = '';
    }
  });
});
</script>
