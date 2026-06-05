<?php defined('BASEPATH') or defined('FCPATH') or exit('No direct script access allowed'); 
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$UsersModel = new \App\Models\UsersModel();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
<style>
/* Expense Grid Styles */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); }
.exp-stat-label { font-size:11px; color:#8492a6; }
.exp-stat-value { font-size:18px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

.exp-card { background:#fff; border-radius:14px; padding:18px; box-shadow:0 1px 5px rgba(0,0,0,.07); height:100%; transition:transform .18s,box-shadow .18s; }
.exp-card:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(0,0,0,.10); }
.exp-card-title { font-weight:700; font-size:14px; color:#1a202c; margin-bottom:6px; }
.exp-card-amount { font-size:22px; font-weight:800; color:#1a202c; }
.exp-card-tags { display:flex; flex-wrap:wrap; gap:5px; margin:8px 0; }
.exp-tag { display:inline-block; padding:2px 8px; border-radius:6px; font-size:10px; font-weight:600; }
.exp-card-desc  { font-size:11px; color:#6b7280; margin:6px 0 10px; line-height:1.5; }
.exp-card-meta  { display:flex; align-items:center; gap:8px; font-size:11px; color:#8492a6; margin-top:8px; }
.exp-card-meta img { width:20px; height:20px; border-radius:50%; object-fit:cover; }
.exp-status { display:inline-block; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.exp-status.approved { background:#dcfce7; color:#16a34a; }
.exp-status.pending  { background:#fef9c3; color:#ca8a04; }
.exp-status.rejected { background:#fee2e2; color:#dc2626; }
.exp-card-actions { display:flex; gap:6px; padding-top:10px; border-top:1px solid #f1f5f9; margin-top:10px; }
/* Search bar */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar input { flex:1; min-width:180px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.budget-searchbar input:focus { border-color:#6366f1; }
</style>

<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Expenses
      </h4>
      <?php if ($user_info['user_type'] === 'company' || in_array('exp2', staff_role_resource())): ?>
      <button class="btn btn-primary" id="btn-add-expense" style="border-radius:8px;font-weight:600;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i>Add Expense
      </button>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Stats Row -->
<div class="row mb-3" id="exp-stats-row">
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Expenses</div>
      <div class="exp-stat-value text-primary" id="es-total">—</div>
      <div class="exp-stat-sub">Total Records</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Pending</div>
      <div class="exp-stat-value" style="color:#ca8a04;" id="es-pending">—</div>
      <div class="exp-stat-sub">Awaiting Approval</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Approved</div>
      <div class="exp-stat-value" style="color:#16a34a;" id="es-approved">—</div>
      <div class="exp-stat-sub">Finalized</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Rejected</div>
      <div class="exp-stat-value" style="color:#dc2626;" id="es-rejected">—</div>
      <div class="exp-stat-sub">Declined</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Amount</div>
      <div class="exp-stat-value" style="color:#7c3aed;" id="es-amount">—</div>
      <div class="exp-stat-sub">Total Cost</div>
    </div>
  </div>
</div>

<!-- Filter Bar -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="budget-searchbar">
      <input type="text" id="exp-search" placeholder="Search expenses..." />
      <button class="btn btn-primary btn-sm" onclick="loadExpenses()" style="border-radius:8px;">
        <i data-feather="search" style="width:13px;height:13px;margin-right:4px;"></i>Search
      </button>
      <select id="exp-status-filter" class="form-control" style="width:140px;border-radius:8px;font-size:13px;" onchange="loadExpenses()">
        <option value="">All Status</option>
        <option value="pending">Pending</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
      </select>
      <select id="exp-project-filter" class="form-control" style="width:200px;border-radius:8px;font-size:13px;" onchange="loadExpenses()">
        <option value="">All Projects</option>
        <?php foreach ($projects as $p): ?>
          <option value="<?= $p['project_id'] ?>"><?= esc($p['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
</div>

<!-- Expense Grid -->
<div class="row" id="expense-grid">
  <div class="col-12 text-center py-5">
    <div class="spinner-border text-primary"></div>
    <p class="mt-2 text-muted">Loading expenses...</p>
  </div>
</div>

<?php echo view('erp/budget/dialog_expense'); ?>

<script>
const EXP_PROJECTS = <?= json_encode($projects) ?>;
const EXP_CATEGORIES = <?= json_encode($categories) ?>;

const CAN_ADD_EXPENSE = <?= ($user_info['user_type'] === 'company' || in_array('exp2', staff_role_resource())) ? 'true' : 'false' ?>;
const CAN_EDIT_EXPENSE = <?= ($user_info['user_type'] === 'company' || in_array('exp3', staff_role_resource())) ? 'true' : 'false' ?>;
const CAN_DELETE_EXPENSE = <?= ($user_info['user_type'] === 'company' || in_array('exp4', staff_role_resource())) ? 'true' : 'false' ?>;

function formatRp(val) {
  return 'Rp ' + parseFloat(val||0).toLocaleString('id-ID', {minimumFractionDigits:0,maximumFractionDigits:0});
}

// Load stats
function loadExpenseStats() {
  fetch('<?= site_url('erp/budget/expense_stats') ?>')
    .then(r => r.json())
    .then(s => {
      document.getElementById('es-total').textContent    = s.total || '0';
      document.getElementById('es-pending').textContent  = s.pending || '0';
      document.getElementById('es-approved').textContent = s.approved || '0';
      document.getElementById('es-rejected').textContent = s.rejected || '0';
      document.getElementById('es-amount').textContent   = s.total_amount_fmt || '—';
    });
}

function loadExpenses() {
  const search  = document.getElementById('exp-search').value;
  const status  = document.getElementById('exp-status-filter').value;
  const proj_id = document.getElementById('exp-project-filter').value;
  const grid    = document.getElementById('expense-grid');
  grid.innerHTML = '<div class="col-12 text-center py-4"><div class="spinner-border text-primary"></div></div>';

  fetch(`<?= site_url('erp/budget/expense_grid_list') ?>?search=${encodeURIComponent(search)}&status=${status}&project_id=${proj_id}`)
    .then(r => r.json())
    .then(data => {
      if (!data.length) {
        const createLink = CAN_ADD_EXPENSE ? '<p class="mt-3 text-muted">No expenses found. <a href="#" onclick="openAddExpense()">Add one!</a></p>' : '<p class="mt-3 text-muted">No expenses found.</p>';
        grid.innerHTML = `<div class="col-12 text-center py-5">
          <i data-feather="inbox" style="width:48px;height:48px;opacity:.2;"></i>
          ${createLink}
        </div>`;
        feather && feather.replace();
        return;
      }

      grid.innerHTML = data.map(e => {
        const statusHtml = `<span class="exp-status ${e.status}">${e.status.charAt(0).toUpperCase()+e.status.slice(1)}</span>`;
        
        let actionsHtml = '';
        if (CAN_EDIT_EXPENSE || CAN_DELETE_EXPENSE) {
          actionsHtml += '<div class="ms-auto d-flex gap-1">';
          if (CAN_EDIT_EXPENSE) {
            actionsHtml += `<button class="btn btn-sm btn-light-primary" onclick="editExpense(${e.expense_id})" title="Edit"><i data-feather="edit-2" style="width:12px;height:12px;"></i></button> `;
          }
          if (CAN_DELETE_EXPENSE) {
            actionsHtml += `<button class="btn btn-sm btn-light-danger" onclick="deleteExpense(${e.expense_id})" title="Delete"><i data-feather="trash-2" style="width:12px;height:12px;"></i></button>`;
          }
          actionsHtml += '</div>';
        }

        return `<div class="col-xl-3 col-lg-4 col-md-6 mb-4">
          <div class="exp-card">
            <div class="exp-card-title text-truncate">${e.title}</div>
            <div class="exp-card-amount">${e.amount_fmt}</div>
            <div class="exp-card-tags">
              ${e.project_name ? `<span class="exp-tag" style="background:#ede9fe;color:#7c3aed;">${e.project_name}</span>` : ''}
              ${e.category_name ? `<span class="exp-tag" style="background:${e.category_color||'#e5e7eb'}22;color:${e.category_color||'#374151'};">${e.category_name}</span>` : ''}
            </div>
            ${e.description ? `<div class="exp-card-desc text-truncate">${e.description}</div>` : ''}
            <div class="exp-card-meta">
              <i data-feather="user" style="width:12px;height:12px;"></i>
              <span>${e.submitter||'—'}</span>
              <span style="margin-left:auto;">
                <i data-feather="calendar" style="width:12px;height:12px;"></i>
                ${e.expense_date||'—'}
              </span>
            </div>
            <div class="exp-card-actions">
              ${statusHtml}
              ${actionsHtml}
            </div>
          </div>
        </div>`;
      }).join('');
      feather && feather.replace();
    });
}

function openAddExpense() {
  if (!CAN_ADD_EXPENSE) return;
  document.getElementById('expense-modal-title').textContent = 'Add Expense';
  document.getElementById('form-add-expense').reset();
  document.getElementById('edit-expense-id').value = '';
  const submitBtn = document.querySelector('#form-add-expense button[type="submit"]');
  if (submitBtn) {
    submitBtn.style.display = 'inline-block';
  }
  document.querySelectorAll('#form-add-expense input, #form-add-expense select, #form-add-expense textarea').forEach(el => {
    el.disabled = false;
  });
  $('#modalExpense').modal('show');
}

function editExpense(id) {
  fetch(`<?= site_url('erp/budget/read_expense') ?>?expense_id=${id}`)
    .then(r => r.json())
    .then(e => {
      document.getElementById('expense-modal-title').textContent = CAN_EDIT_EXPENSE ? 'Edit Expense' : 'View Expense';
      document.getElementById('edit-expense-id').value   = e.expense_id;
      document.getElementById('exp-project').value       = e.project_id;
      document.getElementById('exp-category').value      = e.category_id || '';
      document.getElementById('exp-task').value          = e.task_id || '';
      document.getElementById('exp-title').value         = e.title;
      document.getElementById('exp-amount').value        = parseFloat(e.amount || 0).toLocaleString('id-ID');
      document.getElementById('exp-date').value          = e.expense_date || '';
      document.getElementById('exp-desc').value          = e.description || '';
      // load budgets for project
      loadBudgetsForExpense(e.project_id, e.budget_id);
      loadTasksForExpense(e.project_id, e.task_id);
      
      const submitBtn = document.querySelector('#form-add-expense button[type="submit"]');
      if (submitBtn) {
        submitBtn.style.display = CAN_EDIT_EXPENSE ? 'inline-block' : 'none';
      }
      
      // Disable form fields if cannot edit
      document.querySelectorAll('#form-add-expense input, #form-add-expense select, #form-add-expense textarea').forEach(el => {
        if (el.id !== 'edit-expense-id') {
          el.disabled = !CAN_EDIT_EXPENSE;
        }
      });

      $('#modalExpense').modal('show');
    });
}

function deleteExpense(id) {
  if (!CAN_DELETE_EXPENSE) return;
  if (!confirm('Hapus expense ini?')) return;
  const fd = new FormData();
  fd.append('expense_id', id);
  fetch('<?= site_url('erp/budget/delete_expense') ?>', { method:'POST', body:fd })
    .then(r => r.json())
    .then(d => {
      if (d.status == 1) {
        Swal.fire({ icon:'success', title:'Dihapus!', text:d.message, timer:1500, showConfirmButton:false });
        loadExpenses();
        loadExpenseStats();
      }
    });
}

document.getElementById('form-add-expense').addEventListener('submit', function(e) {
  e.preventDefault();
  const id  = document.getElementById('edit-expense-id').value;
  if (id && !CAN_EDIT_EXPENSE) return;
  if (!id && !CAN_ADD_EXPENSE) return;

  const url = id ? '<?= site_url('erp/budget/update_expense') ?>' : '<?= site_url('erp/budget/add_expense') ?>';
  const fd  = new FormData(this);
  if (id) fd.append('expense_id', id);

  fetch(url, { method:'POST', body:fd })
    .then(r => r.json())
    .then(d => {
      if (d.status == 1) {
        $('#modalExpense').modal('hide');
        Swal.fire({ icon:'success', title:'Berhasil!', text:d.message, timer:1500, showConfirmButton:false });
        loadExpenses();
        loadExpenseStats();
      } else {
        Swal.fire({ icon:'error', title:'Gagal', text:d.message || 'Terjadi kesalahan' });
      }
    });
});

const btnAddExpense = document.getElementById('btn-add-expense');
if (btnAddExpense) btnAddExpense.addEventListener('click', openAddExpense);

document.getElementById('exp-search').addEventListener('keyup', function(e) { if (e.key==='Enter') loadExpenses(); });

// Dynamic budget & task load when project changes
document.getElementById('exp-project').addEventListener('change', function() {
  loadBudgetsForExpense(this.value, null);
  loadTasksForExpense(this.value, null);
});

function loadBudgetsForExpense(projectId, selectedBudgetId) {
  const sel = document.getElementById('exp-budget');
  sel.innerHTML = '<option value="">-- Select Budget Category --</option>';
  if (!projectId) return;
  fetch(`<?= site_url('erp/budget/get_budgets_by_project') ?>?project_id=${projectId}`)
    .then(r => r.json())
    .then(items => {
      items.forEach(b => {
        const opt = document.createElement('option');
        opt.value = b.budget_id;
        opt.textContent = (b.category || 'Budget') + ' (Rp ' + parseFloat(b.total_budget).toLocaleString('id-ID') + ')';
        if (selectedBudgetId && b.budget_id == selectedBudgetId) opt.selected = true;
        sel.appendChild(opt);
      });
    });
}

function loadTasksForExpense(projectId, selectedTaskId) {
  const sel = document.getElementById('exp-task');
  sel.innerHTML = '<option value="">-- Select Task (optional) --</option>';
  if (!projectId) return;
  fetch(`<?= site_url('erp/budget/get_tasks_by_project') ?>?project_id=${projectId}`)
    .then(r => r.json())
    .then(items => {
      items.forEach(t => {
        const opt = document.createElement('option');
        opt.value = t.task_id;
        opt.textContent = t.task_name;
        if (selectedTaskId && t.task_id == selectedTaskId) opt.selected = true;
        sel.appendChild(opt);
      });
    });
}

loadExpenses();
loadExpenseStats();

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
