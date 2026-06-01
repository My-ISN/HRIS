<?php defined('BASEPATH') or defined('FCPATH') or exit('No direct script access allowed'); ?>
<style>
/* ── Budget Dashboard Styles ─────────────────────────────────────── */
.bd-stat-card {
  background: #fff;
  border-radius: 12px;
  padding: 20px 22px;
  display: flex;
  align-items: center;
  gap: 16px;
  box-shadow: 0 1px 4px rgba(0,0,0,.07);
  transition: transform .18s, box-shadow .18s;
  height: 100%;
  min-height: 90px;
}
.bd-stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 16px rgba(0,0,0,.10); }
.bd-stat-icon {
  width: 48px; height: 48px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center; flex-shrink: 0;
}
.bd-stat-icon svg { width:22px; height:22px; }
.bd-stat-label { font-size: 12px; color: #8492a6; margin-bottom: 4px; }
.bd-stat-value { font-size: 18px; font-weight: 700; color: #1a202c; }

/* Recent Expenses */
.bd-recent-row { display:flex; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid #f1f5f9; }
.bd-recent-row:last-child { border-bottom:none; }
.bd-exp-icon { width:36px; height:36px; border-radius:9px; background:#e0f2fe; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.bd-exp-title { font-weight:600; font-size:13px; color:#1a202c; }
.bd-exp-meta  { font-size:11px; color:#8492a6; margin-top:2px; }
.bd-exp-right { margin-left:auto; text-align:right; }
.bd-exp-amount { font-weight:700; font-size:13px; color:#1a202c; }
.bd-status-badge { display:inline-block; padding:2px 8px; border-radius:20px; font-size:10px; font-weight:600; margin-top:4px; }
.bd-status-badge.approved  { background:#dcfce7; color:#16a34a; }
.bd-status-badge.pending   { background:#fef9c3; color:#ca8a04; }
.bd-status-badge.rejected  { background:#fee2e2; color:#dc2626; }

/* Top Categories */
.bd-cat-row { padding:10px 0; border-bottom:1px solid #f1f5f9; }
.bd-cat-row:last-child { border-bottom:none; }
.bd-cat-name { font-weight:600; font-size:12px; color:#374151; }
.bd-cat-meta  { font-size:11px; color:#8492a6; }
.bd-cat-bar   { height:6px; border-radius:3px; margin-top:6px; background:#e5e7eb; }
.bd-cat-fill  { height:100%; border-radius:3px; }
</style>

<div class="row">
  <div class="col-12 mb-3">
    <div class="d-flex align-items-center justify-content-between">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Budget Dashboard
      </h4>
      <span style="font-size:12px;color:#8492a6;">Budget & Expenses</span>
    </div>
  </div>
</div>

<!-- Stat Cards -->
<div class="row mb-4" id="bd-stat-cards">
  <div class="col-xl-4 col-md-6 mb-4">
    <div class="bd-stat-card">
      <div class="bd-stat-icon" style="background:#ede9fe;">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#6366f1" stroke-width="2"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
      </div>
      <div>
        <div class="bd-stat-label">Total Budget</div>
        <div class="bd-stat-value text-primary" id="stat-total-budget">—</div>
      </div>
    </div>
  </div>
  <div class="col-xl-4 col-md-6 mb-4">
    <div class="bd-stat-card">
      <div class="bd-stat-icon" style="background:#fff7ed;">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#f97316" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
      </div>
      <div>
        <div class="bd-stat-label">Total Spent</div>
        <div class="bd-stat-value" style="color:#f97316;" id="stat-total-spent">—</div>
      </div>
    </div>
  </div>
  <div class="col-xl-4 col-md-6 mb-4">
    <div class="bd-stat-card">
      <div class="bd-stat-icon" style="background:#ecfdf5;">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#10b981" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      </div>
      <div>
        <div class="bd-stat-label">Remaining</div>
        <div class="bd-stat-value" style="color:#10b981;" id="stat-remaining">—</div>
      </div>
    </div>
  </div>
  <div class="col-xl-4 col-md-6 mb-4">
    <div class="bd-stat-card">
      <div class="bd-stat-icon" style="background:#f0f9ff;">
        <svg xmlns="http://www/w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#0ea5e9" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      </div>
      <div>
        <div class="bd-stat-label">Avg Utilization</div>
        <div class="bd-stat-value" style="color:#0ea5e9;" id="stat-utilization">—</div>
      </div>
    </div>
  </div>
  <div class="col-xl-4 col-md-6 mb-4">
    <div class="bd-stat-card">
      <div class="bd-stat-icon" style="background:#f0fdf4;">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#22c55e" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
      </div>
      <div>
        <div class="bd-stat-label">Active Budgets</div>
        <div class="bd-stat-value" style="color:#22c55e;" id="stat-active">—</div>
      </div>
    </div>
  </div>
  <div class="col-xl-4 col-md-6 mb-4">
    <div class="bd-stat-card">
      <div class="bd-stat-icon" style="background:#fdf4ff;">
        <svg xmlns="http://www/w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#a855f7" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      </div>
      <div>
        <div class="bd-stat-label">Pending Approvals</div>
        <div class="bd-stat-value" style="color:#a855f7;" id="stat-pending">—</div>
      </div>
    </div>
  </div>
</div>

<!-- Main Content Row -->
<div class="row">
  <!-- Recent Expenses -->
  <div class="col-xl-8 col-lg-7 mb-4">
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 1px 6px rgba(0,0,0,.07);">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h6 class="mb-0" style="font-weight:700;">
            <i data-feather="trending-up" style="width:16px;height:16px;color:#6366f1;margin-right:6px;"></i>
            Recent Expenses
          </h6>
          <a href="<?= site_url('erp/expenses') ?>" class="btn btn-sm btn-light-primary" style="font-size:12px;">
            <i data-feather="eye" style="width:13px;height:13px;margin-right:4px;"></i>View All
          </a>
        </div>
        <div id="bd-recent-list">
          <div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm"></div></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Top Categories -->
  <div class="col-xl-4 col-lg-5 mb-4">
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 1px 6px rgba(0,0,0,.07);">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h6 class="mb-0" style="font-weight:700;">
            <i data-feather="tag" style="width:16px;height:16px;color:#f59e0b;margin-right:6px;"></i>
            Top Categories
          </h6>
          <small class="text-muted">By approved spend</small>
        </div>
        <div id="bd-top-categories">
          <div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm"></div></div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function formatRp(val) {
  return 'Rp ' + parseFloat(val).toLocaleString('id-ID', {minimumFractionDigits:0, maximumFractionDigits:0});
}

fetch('<?= site_url('erp/budget/dashboard_stats') ?>')
  .then(r => r.json())
  .then(d => {
    const s = d.stats;
    document.getElementById('stat-total-budget').textContent = formatRp(s.total_budget);
    document.getElementById('stat-total-spent').textContent  = formatRp(s.total_spent);
    document.getElementById('stat-remaining').textContent    = formatRp(s.remaining);
    document.getElementById('stat-utilization').textContent  = s.utilization + '%';
    document.getElementById('stat-active').textContent       = s.active_budgets;
    document.getElementById('stat-pending').textContent      = s.pending_approvals;

    // Recent expenses
    const recList = document.getElementById('bd-recent-list');
    if (!d.recent_expenses || d.recent_expenses.length === 0) {
      recList.innerHTML = '<div class="text-center py-4 text-muted"><i data-feather="inbox" style="width:32px;height:32px;opacity:.3;"></i><p class="mt-2 mb-0">No expenses yet</p></div>';
    } else {
      recList.innerHTML = d.recent_expenses.map(e => `
        <div class="bd-recent-row">
          <div class="bd-exp-icon"><i data-feather="credit-card" style="width:16px;height:16px;color:#0ea5e9;"></i></div>
          <div style="flex:1;min-width:0;">
            <div class="bd-exp-title text-truncate">${e.title}</div>
            <div class="bd-exp-meta">
              <i data-feather="folder" style="width:10px;height:10px;"></i> ${e.project_name || '—'} &nbsp;·&nbsp;
              <i data-feather="user" style="width:10px;height:10px;"></i> ${(e.first_name||'')+' '+(e.last_name||'')} &nbsp;·&nbsp;
              <i data-feather="calendar" style="width:10px;height:10px;"></i> ${e.expense_date||'—'}
            </div>
          </div>
          <div class="bd-exp-right">
            <div class="bd-exp-amount">${formatRp(e.amount)}</div>
            <span class="bd-status-badge ${e.status}">${e.status.charAt(0).toUpperCase()+e.status.slice(1)}</span>
          </div>
        </div>`).join('');
    }

    // Top categories
    const catList = document.getElementById('bd-top-categories');
    if (!d.top_categories || d.top_categories.length === 0) {
      catList.innerHTML = '<div class="text-center py-4 text-muted">No data yet</div>';
    } else {
      const maxSpent = Math.max(...d.top_categories.map(c => parseFloat(c.spent)||0));
      catList.innerHTML = d.top_categories.map(c => {
        const pct = maxSpent > 0 ? Math.round((parseFloat(c.spent)/maxSpent)*100) : 0;
        const budgetPct = c.budget_total > 0 ? Math.round((parseFloat(c.spent)/parseFloat(c.budget_total))*100) : 0;
        return `<div class="bd-cat-row">
          <div class="d-flex justify-content-between">
            <span class="bd-cat-name">${c.name||'Other'}</span>
            <span class="bd-cat-meta">${budgetPct}%</span>
          </div>
          <div class="bd-cat-meta">${formatRp(c.spent)} <span style="color:#cbd5e1;">of ${formatRp(c.budget_total||0)}</span></div>
          <div class="bd-cat-bar"><div class="bd-cat-fill" style="width:${pct}%;background:${c.color||'#6366f1'};"></div></div>
        </div>`;
      }).join('');
    }

    if (typeof feather !== 'undefined') feather.replace();
  })
  .catch(err => console.error('Dashboard stats error:', err));
</script>
