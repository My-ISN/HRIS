<?php defined('BASEPATH') or defined('FCPATH') or exit('No direct script access allowed'); ?>
<style>
.appr-stat { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); display:flex; align-items:center; gap:14px; }
.appr-stat-icon { width:42px; height:42px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.appr-stat-label { font-size:11px; color:#8492a6; }
.appr-stat-value { font-size:20px; font-weight:700; color:#1a202c; }
.appr-stat-sub   { font-size:11px; color:#8492a6; }

.appr-card { background:#fff; border-radius:12px; padding:16px 18px; box-shadow:0 1px 5px rgba(0,0,0,.06); margin-bottom:12px; display:flex; align-items:center; gap:14px; }
.appr-card:hover { box-shadow:0 4px 14px rgba(0,0,0,.09); }
.appr-icon  { width:40px; height:40px; border-radius:10px; background:#e0f2fe; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.appr-title { font-weight:700; font-size:13px; color:#1a202c; }
.appr-meta  { font-size:11px; color:#8492a6; }
.appr-amount { font-weight:800; font-size:15px; color:#1a202c; flex-shrink:0; }
.appr-actions { display:flex; gap:6px; flex-shrink:0; }

/* Empty state */
.appr-empty { text-align:center; padding:60px 20px; }
.appr-empty-icon { font-size:48px; opacity:.2; margin-bottom:16px; }
/* Search bar */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar input { flex:1; min-width:180px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.budget-searchbar input:focus { border-color:#6366f1; }
</style>

<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Expense Approvals
      </h4>
      <span style="font-size:12px;color:#8492a6;">Budget & Expenses</span>
    </div>
  </div>
</div>

<!-- Stats -->
<div class="row mb-4" id="appr-stats">
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="appr-stat">
      <div class="appr-stat-icon" style="background:#fef9c3;">
        <i data-feather="clock" style="width:18px;height:18px;color:#ca8a04;"></i>
      </div>
      <div>
        <div class="appr-stat-label">Pending Approval</div>
        <div class="appr-stat-value" style="color:#ca8a04;" id="as-pending">—</div>
        <div class="appr-stat-sub">Awaiting Review</div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="appr-stat">
      <div class="appr-stat-icon" style="background:#e0f2fe;">
        <i data-feather="info" style="width:18px;height:18px;color:#0ea5e9;"></i>
      </div>
      <div>
        <div class="appr-stat-label">Requires Info</div>
        <div class="appr-stat-value" style="color:#0ea5e9;" id="as-requires">—</div>
        <div class="appr-stat-sub">Needs Attention</div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="appr-stat">
      <div class="appr-stat-icon" style="background:#dcfce7;">
        <i data-feather="check" style="width:18px;height:18px;color:#16a34a;"></i>
      </div>
      <div>
        <div class="appr-stat-label">Approved Today</div>
        <div class="appr-stat-value" style="color:#16a34a;" id="as-approved-today">—</div>
        <div class="appr-stat-sub">Processed</div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 mb-2">
    <div class="appr-stat">
      <div class="appr-stat-icon" style="background:#ede9fe;">
        <i data-feather="dollar-sign" style="width:18px;height:18px;color:#7c3aed;"></i>
      </div>
      <div>
        <div class="appr-stat-label">Pending Amount</div>
        <div class="appr-stat-value" style="color:#7c3aed;font-size:15px;" id="as-amount">—</div>
        <div class="appr-stat-sub">Total Value</div>
      </div>
    </div>
  </div>
</div>

<!-- Filter -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="budget-searchbar">
      <input type="text" id="appr-search" placeholder="Search expenses..." />
      <button class="btn btn-primary btn-sm" onclick="loadApprovals()" style="border-radius:8px;">
        <i data-feather="search" style="width:13px;height:13px;margin-right:4px;"></i>Search
      </button>
    </div>
  </div>
</div>

<!-- Approval List -->
<div id="approval-list">
  <div class="text-center py-5">
    <div class="spinner-border text-primary"></div>
    <p class="mt-2 text-muted">Loading...</p>
  </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="modalReject" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:12px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f1f5f9;">
        <h5 class="modal-title" style="font-weight:700;color:#dc2626;">
          <i data-feather="x-circle" style="width:16px;height:16px;margin-right:6px;"></i>Reject Expense
        </h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="reject-expense-id">
        <label class="form-label" style="font-weight:600;font-size:13px;">Rejection Note</label>
        <textarea class="form-control" id="reject-note" rows="4" placeholder="Alasan penolakan..."></textarea>
      </div>
      <div class="modal-footer" style="border-top:1px solid #f1f5f9;">
        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger" onclick="confirmReject()" style="font-weight:600;">
          <i data-feather="x" style="width:14px;height:14px;margin-right:4px;"></i>Reject
        </button>
      </div>
    </div>
  </div>
</div>

<script>
function formatRp(val) {
  return 'Rp ' + parseFloat(val||0).toLocaleString('id-ID', {minimumFractionDigits:0,maximumFractionDigits:0});
}

function loadApprovalStats() {
  fetch('<?= site_url('erp/budget/approval_stats') ?>')
    .then(r => r.json())
    .then(s => {
      document.getElementById('as-pending').textContent       = s.pending_count;
      document.getElementById('as-requires').textContent      = s.requires_info;
      document.getElementById('as-approved-today').textContent = s.approved_today;
      document.getElementById('as-amount').textContent        = s.pending_amount;
    });
}

function loadApprovals() {
  const search = document.getElementById('appr-search').value;
  const list   = document.getElementById('approval-list');
  list.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';

  fetch(`<?= site_url('erp/budget/approval_list') ?>?search=${encodeURIComponent(search)}`)
    .then(r => r.json())
    .then(data => {
      if (!data.length) {
        list.innerHTML = `<div class="card" style="border-radius:14px;border:none;box-shadow:0 1px 5px rgba(0,0,0,.07);">
          <div class="card-body appr-empty">
            <div class="appr-empty-icon">🕐</div>
            <h5 style="font-weight:700;color:#374151;">No pending approvals</h5>
            <p class="text-muted mb-0">All expenses have been processed</p>
          </div>
        </div>`;
        return;
      }

      list.innerHTML = `<div class="card" style="border-radius:14px;border:none;box-shadow:0 1px 5px rgba(0,0,0,.07);">
        <div class="card-body">
          ${data.map(e => `
            <div class="appr-card">
              <div class="appr-icon">
                <i data-feather="credit-card" style="width:18px;height:18px;color:#0ea5e9;"></i>
              </div>
              <div style="flex:1;min-width:0;">
                <div class="appr-title text-truncate">${e.title}</div>
                <div class="appr-meta">
                  <i data-feather="folder" style="width:10px;height:10px;"></i> ${e.project_name||'—'} &nbsp;·&nbsp;
                  <i data-feather="tag" style="width:10px;height:10px;"></i> ${e.category_name||'—'} &nbsp;·&nbsp;
                  <i data-feather="user" style="width:10px;height:10px;"></i> ${e.submitter||'—'} &nbsp;·&nbsp;
                  <i data-feather="calendar" style="width:10px;height:10px;"></i> ${e.expense_date||'—'}
                </div>
                ${e.description ? `<div style="font-size:11px;color:#6b7280;margin-top:4px;" class="text-truncate">${e.description}</div>` : ''}
              </div>
              <div class="appr-amount">${e.amount_fmt}</div>
              <div class="appr-actions">
                <button class="btn btn-sm btn-success" onclick="approveExpense(${e.expense_id})" title="Approve">
                  <i data-feather="check" style="width:13px;height:13px;margin-right:3px;"></i>Approve
                </button>
                <button class="btn btn-sm btn-danger" onclick="openReject(${e.expense_id})" title="Reject">
                  <i data-feather="x" style="width:13px;height:13px;margin-right:3px;"></i>Reject
                </button>
              </div>
            </div>`).join('')}
        </div>
      </div>`;
      feather && feather.replace();
    });
}

function approveExpense(id) {
  if (!confirm('Approve expense ini?')) return;
  const fd = new FormData();
  fd.append('expense_id', id);
  fetch('<?= site_url('erp/budget/approve_expense') ?>', { method:'POST', body:fd })
    .then(r => r.json())
    .then(d => {
      if (d.status == 1) {
        Swal.fire({ icon:'success', title:'Approved!', text:d.message, timer:1500, showConfirmButton:false });
        loadApprovals();
        loadApprovalStats();
      }
    });
}

function openReject(id) {
  document.getElementById('reject-expense-id').value = id;
  document.getElementById('reject-note').value = '';
  $('#modalReject').modal('show');
}

function confirmReject() {
  const id   = document.getElementById('reject-expense-id').value;
  const note = document.getElementById('reject-note').value.trim();
  const fd   = new FormData();
  fd.append('expense_id', id);
  fd.append('rejection_note', note);
  fetch('<?= site_url('erp/budget/reject_expense') ?>', { method:'POST', body:fd })
    .then(r => r.json())
    .then(d => {
      if (d.status == 1) {
        $('#modalReject').modal('hide');
        Swal.fire({ icon:'info', title:'Rejected', text:d.message, timer:1500, showConfirmButton:false });
        loadApprovals();
        loadApprovalStats();
      }
    });
}

document.getElementById('appr-search').addEventListener('keyup', function(e) { if (e.key==='Enter') loadApprovals(); });

loadApprovalStats();
loadApprovals();
</script>
