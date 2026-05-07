<?php
$session = \Config\Services::session();
$usession = $session->get('sup_username');
?>

<style>
  .dept-pill {
    background: #f4f7fa;
    color: #6c757d;
    border: 1px solid #dfe5ef;
    transition: all 0.2s ease;
    cursor: pointer;
  }
  .dept-pill:hover {
    background: #e2e7f1;
    color: #333;
  }
  .active-pill {
    background: #4680ff !important;
    color: #fff !important;
    border-color: #4680ff !important;
    box-shadow: 0 2px 6px rgba(70, 128, 255, 0.3);
  }
</style>

<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable"> <a href="<?= site_url('erp/tasks-grid'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-edit"></span>
        <?= lang('Dashboard.left_tasks'); ?>
        <div class="text-muted small">
          <?= lang('Main.xin_add'); ?>
          <?= lang('Dashboard.left_tasks'); ?>
        </div>
      </a> </li>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/tasks-calendar'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
        <?= lang('Dashboard.xin_acc_calendar'); ?>
        <div class="text-muted small">
          <?= lang('Dashboard.xin_tasks_calendar'); ?>
        </div>
      </a> </li>
    <li class="nav-item active"> <a href="<?= site_url('erp/tasks-scrum-board'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-tasks"></span>
        <?= lang('Dashboard.xin_projects_scrm_board'); ?>
        <div class="text-muted small">
          <?= lang('Main.xin_view'); ?>
          <?= lang('Dashboard.xin_tasks_sboard'); ?>
        </div>
      </a> </li>
  </ul>
</div>

<div class="col-xl-12 col-lg-12 filter-bar mb-3">
  <nav class="navbar p-10 d-block card">
    <div class="d-flex align-items-center justify-content-between flex-wrap w-100" style="gap:20px;">
      <!-- Departemen Filter -->
      <ul class="nav align-items-center flex-wrap" style="gap:8px;">
        <li class="nav-item">
          <span class="text-muted mr-1" style="font-size:13px;">Filter:</span>
        </li>

        <?php if ($user_info['user_type'] == 'company'): ?>
          <li class="nav-item">
            <button type="button" class="btn btn-sm dept-pill <?= $dept_filter == '' ? 'btn-primary active-pill' : 'btn-light' ?>" data-dept-id="" style="border-radius:20px; padding:4px 14px; font-size:13px;">
              <i class="feather icon-layers mr-1"></i> Semua
            </button>
          </li>
          <?php foreach (array_slice($departments, 0, 5) as $d): ?>
            <li class="nav-item">
              <button type="button" class="btn btn-sm dept-pill <?= $dept_filter == $d['department_id'] ? 'btn-primary active-pill' : 'btn-light' ?>" data-dept-id="<?= $d['department_id'] ?>" style="border-radius:20px; padding:4px 14px; font-size:13px;">
                <?= $d['department_name'] ?>
              </button>
            </li>
          <?php endforeach; ?>
          <?php if (count($departments) > 5): ?>
            <li class="nav-item ml-1">
              <select id="filter-department-select" class="form-control form-control-sm" style="min-width:160px; border-radius:20px;">
                <option value="">— Lainnya —</option>
                <?php foreach (array_slice($departments, 5) as $d): ?>
                  <option value="<?= $d['department_id'] ?>" <?= $dept_filter == $d['department_id'] ? 'selected' : '' ?>><?= $d['department_name'] ?></option>
                <?php endforeach; ?>
              </select>
            </li>
          <?php endif; ?>
          <input type="hidden" id="filter-department" value="<?= $dept_filter ?>">

        <?php else: ?>
          <?php
          $UsersDetailsModel = new \App\Models\UsersDetailsModel();
          $DepartmentModel = new \App\Models\DepartmentModel();
          $staff_detail_nav = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
          $staff_dept_id    = $staff_detail_nav['department_id'] ?? 0;
          $staff_dept_row   = $DepartmentModel->find($staff_dept_id);
          $staff_dept_name  = $staff_dept_row ? $staff_dept_row['department_name'] : '-';
          ?>
          <li class="nav-item">
            <span class="badge" style="background:#4680ff; color:#fff; border-radius:20px; padding:6px 14px; font-size:13px; font-weight:500;">
              <i class="feather icon-briefcase mr-1"></i> <?= $staff_dept_name ?>
            </span>
          </li>
          <input type="hidden" id="filter-department" value="<?= $staff_dept_id ?>">
        <?php endif; ?>
      </ul>


      <!-- Project Filter -->
      <div class="d-flex align-items-center">
        <label class="text-muted mb-0 mr-2" style="font-size:13px;">Proyek:</label>
        <select id="filter-project" class="form-control select2" style="width:250px;">
          <option value="">Semua Proyek</option>
          <?php foreach ($projects as $p): ?>
            <option value="<?= $p['project_id'] ?>" data-dept="<?= $p['department_id'] ?? '' ?>" <?= $project_filter == $p['project_id'] ? 'selected' : '' ?>>
              <?= $p['title'] ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </nav>
</div>

<hr class="border-light m-0 mb-3">
<div class="form-row">
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="ion ion-md-football text-info"></i> &nbsp;
        <?= lang('Projects.xin_not_started'); ?>
      </h6>
      <div class="kanban-box first-notstarted px-2 pt-2" id="first-notstarted" data-status="0">
        <?php foreach ($not_started_tasks as $hltask) { ?>
          <?php if ($hltask['task_status'] == 0) { ?>
            <?php
            $ol = '';
            $cc = explode(',', $hltask['assigned_to']);
            // Use '??' to check if it exists. If not, use an empty string.
            $cw = $hltask['current_worker'] ?? '';
            $iuser = 0;
            $start_date = set_date_format($hltask['start_date']);
            $end_date = set_date_format($hltask['end_date']);


            //$pedate = $this->Xin_model->set_date_format($hltask->end_date);
            // task progress
            if ($hltask['task_progress'] <= 20) {
              $progress_class = 'bg-danger';
            } else if ($hltask['task_progress'] > 20 && $hltask['task_progress'] <= 50) {
              $progress_class = 'bg-warning';
            } else if ($hltask['task_progress'] > 50 && $hltask['task_progress'] <= 75) {
              $progress_class = 'bg-info';
            } else {
              $progress_class = 'bg-success';
            }
            ?>
            <div class="ui-bordered notstarted_<?php echo $hltask['task_id']; ?> p-2 mb-2" data-id="<?php echo $hltask['task_id']; ?>" data-status="0" id="notstarted"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($hltask['task_id']); ?>"><?php echo $hltask['task_name']; ?></a>
              <div><small class="text-muted">
                  <?= lang('Projects.xin_completed'); ?>
                  <?php echo $hltask['task_progress']; ?>%</small></div>
              <div class="progress" style="height: 10px;">
                <div class="progress-bar progress-bar-striped <?php echo $progress_class; ?>" style="width: <?php echo $hltask['task_progress']; ?>%"></div>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_project_users'); ?>
              </div>
              <div class="d-flex flex-wrap mt-1">
                <?= multi_user_profile_photo($cc); ?>
              </div>

            </div>
          <?php } ?>
        <?php } ?>
      </div>
      <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="card-footer text-center py-2"> <a href="<?= site_url('erp/tasks-grid'); ?>" class="edit-data add-task"><?= lang('Projects.xin_add_task'); ?>
          </a> </div>
      <?php } ?>
    </div>
  </div>
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="ion ion-md-football text-info"></i> &nbsp;
        <?= lang('Projects.xin_in_progress'); ?>
      </h6>
      <div class="kanban-box first-inprogress px-2 pt-2" id="first-inprogress" data-status="1">
        <?php foreach ($inprogress_tasks as $hltask) { ?>
          <?php if ($hltask['task_status'] == 1) { ?>
            <?php
            $ol = '';
            $cc = explode(',', $hltask['assigned_to']);
            // Use '??' to check if it exists. If not, use an empty string.
            $cw = $hltask['current_worker'] ?? '';
            $iuser = 0;
            $start_date = set_date_format($hltask['start_date']);
            $end_date = set_date_format($hltask['end_date']);

            //$pedate = $this->Xin_model->set_date_format($hltask->end_date);
            // task progress
            if ($hltask['task_progress'] <= 20) {
              $progress_class = 'bg-danger';
            } else if ($hltask['task_progress'] > 20 && $hltask['task_progress'] <= 50) {
              $progress_class = 'bg-warning';
            } else if ($hltask['task_progress'] > 50 && $hltask['task_progress'] <= 75) {
              $progress_class = 'bg-info';
            } else {
              $progress_class = 'bg-success';
            }
            ?>
            <div class="ui-bordered in-progress_<?php echo $hltask['task_id']; ?> p-2 mb-2" data-id="<?php echo $hltask['task_id']; ?>" data-status="1" id="in-progress"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($hltask['task_id']); ?>"><?php echo $hltask['task_name']; ?></a>
              <div><small class="text-muted">
                  <?= lang('Projects.xin_completed'); ?>
                  <?php echo $hltask['task_progress']; ?>%</small></div>
              <div class="progress" style="height: 10px;">
                <div class="progress-bar progress-bar-striped <?php echo $progress_class; ?>" style="width: <?php echo $hltask['task_progress']; ?>%"></div>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_project_users'); ?>
              </div>
              <div class="d-flex flex-wrap mt-1">
                <?= multi_user_profile_photo($cc); ?>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_in_progress'); ?>
              </div>
              <div class="d-flex align-items-center mt-1">
                <?= multi_user_profile_photo(is_array($cw) ? $cw : [$cw]); ?>
              </div>
            </div>
          <?php } ?>
        <?php } ?>
      </div>
      <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="card-footer text-center py-2"> <a href="<?= site_url('erp/tasks-grid'); ?>" class="edit-data add-task"><?= lang('Projects.xin_add_task'); ?>
          </a> </div>
      <?php } ?>
    </div>
  </div>
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="ion ion-md-football text-info"></i> &nbsp;
        <?= lang('Projects.xin_completed'); ?>
      </h6>
      <div class="kanban-box first-completed px-2 pt-2" id="first-completed" data-status="2">
        <?php foreach ($completed_tasks as $hltask) { ?>
          <?php if ($hltask['task_status'] == 2) { ?>
            <?php
            $ol = '';
            $cc = explode(',', $hltask['assigned_to']);
            // Use '??' to check if it exists. If not, use an empty string.
            $cw = $hltask['current_worker'] ?? '';
            $iuser = 0;
            $start_date = set_date_format($hltask['start_date']);
            $end_date = set_date_format($hltask['end_date']);

            //$pedate = $this->Xin_model->set_date_format($hltask->end_date);
            // task progress
            if ($hltask['task_progress'] <= 20) {
              $progress_class = 'bg-danger';
            } else if ($hltask['task_progress'] > 20 && $hltask['task_progress'] <= 50) {
              $progress_class = 'bg-warning';
            } else if ($hltask['task_progress'] > 50 && $hltask['task_progress'] <= 75) {
              $progress_class = 'bg-info';
            } else {
              $progress_class = 'bg-success';
            }
            ?>
            <div class="ui-bordered complete_<?php echo $hltask['task_id']; ?> p-2 mb-2" data-id="<?php echo $hltask['task_id']; ?>" data-status="2" id="complete"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($hltask['task_id']); ?>"><?php echo $hltask['task_name']; ?></a>
              <div><small class="text-muted">
                  <?= lang('Projects.xin_completed'); ?>
                  <?php echo $hltask['task_progress']; ?>%</small></div>
              <div class="progress" style="height: 10px;">
                <div class="progress-bar progress-bar-striped <?php echo $progress_class; ?>" style="width: <?php echo $hltask['task_progress']; ?>%"></div>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_project_users'); ?>
              </div>
              <div class="d-flex flex-wrap mt-1">
                <?= multi_user_profile_photo($cc); ?>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_completed'); ?>
              </div>
              <div class="d-flex align-items-center mt-1">
                <?= multi_user_profile_photo(is_array($cw) ? $cw : [$cw]); ?>
              </div>
            </div>
          <?php } ?>
        <?php } ?>
      </div>
      <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="card-footer text-center py-2"> <a href="<?= site_url('erp/tasks-grid'); ?>" class="edit-data add-task"><?= lang('Projects.xin_add_task'); ?>
          </a> </div>
      <?php } ?>
    </div>
  </div>
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="ion ion-md-football text-info"></i> &nbsp;
        <?= lang('Projects.xin_project_cancelled'); ?>
      </h6>
      <div class="kanban-box first-cancelled px-2 pt-2" id="first-cancelled" data-status="3">
        <?php foreach ($cancelled_tasks as $hltask) { ?>
          <?php if ($hltask['task_status'] == 3) { ?>
            <?php
            $ol = '';
            $cc = explode(',', $hltask['assigned_to']);
            // Use '??' to check if it exists. If not, use an empty string.
            $cw = $hltask['current_worker'] ?? '';
            $iuser = 0;
            $start_date = set_date_format($hltask['start_date']);
            $end_date = set_date_format($hltask['end_date']);
            // task progress
            if ($hltask['task_progress'] <= 20) {
              $progress_class = 'bg-danger';
            } else if ($hltask['task_progress'] > 20 && $hltask['task_progress'] <= 50) {
              $progress_class = 'bg-warning';
            } else if ($hltask['task_progress'] > 50 && $hltask['task_progress'] <= 75) {
              $progress_class = 'bg-info';
            } else {
              $progress_class = 'bg-success';
            }
            ?>
            <div class="ui-bordered cancelled_<?php echo $hltask['task_id']; ?> p-2 mb-2" data-id="<?php echo $hltask['task_id']; ?>" data-status="3" id="cancelled"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($hltask['task_id']); ?>"><?php echo $hltask['task_name']; ?></a>
              <div><small class="text-muted">
                  <?= lang('Projects.xin_completed'); ?>
                  <?php echo $hltask['task_progress']; ?>%</small></div>
              <div class="progress" style="height: 10px;">
                <div class="progress-bar progress-bar-striped <?php echo $progress_class; ?>" style="width: <?php echo $hltask['task_progress']; ?>%"></div>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_project_users'); ?>
              </div>
              <div class="d-flex flex-wrap mt-1">
                <?= multi_user_profile_photo($cc); ?>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_project_cancelled'); ?>
              </div>
              <div class="d-flex align-items-center mt-1">
                <?= multi_user_profile_photo(is_array($cw) ? $cw : [$cw]); ?>
              </div>
            </div>
          <?php } ?>
        <?php } ?>
      </div>
      <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="card-footer text-center py-2"> <a href="<?= site_url('erp/tasks-grid'); ?>" class="edit-data add-task"><?= lang('Projects.xin_add_task'); ?>
          </a> </div>
      <?php } ?>
    </div>
  </div>
  <div class="col-md">
    <div class="card mb-3">
      <h6 class="card-header"><i class="ion ion-md-football text-info"></i> &nbsp;
        <?= lang('Projects.xin_project_hold'); ?>
      </h6>
      <div class="kanban-box first-hold px-2 pt-2" id="first-hold" data-status="4">
        <?php foreach ($hold_tasks as $hltask) { ?>
          <?php if ($hltask['task_status'] == 4) { ?>
            <?php
            $ol = '';
            $cc = explode(',', $hltask['assigned_to']);
            // Use '??' to check if it exists. If not, use an empty string.
            $cw = $hltask['current_worker'] ?? '';
            $iuser = 0;
            $start_date = set_date_format($hltask['start_date']);
            $end_date = set_date_format($hltask['end_date']);

            //$pedate = $this->Xin_model->set_date_format($hltask->end_date);
            // task progress
            if ($hltask['task_progress'] <= 20) {
              $progress_class = 'bg-danger';
            } else if ($hltask['task_progress'] > 20 && $hltask['task_progress'] <= 50) {
              $progress_class = 'bg-warning';
            } else if ($hltask['task_progress'] > 50 && $hltask['task_progress'] <= 75) {
              $progress_class = 'bg-info';
            } else {
              $progress_class = 'bg-success';
            }
            ?>
            <div class="ui-bordered hold_<?php echo $hltask['task_id']; ?> p-2 mb-2" data-id="<?php echo $hltask['task_id']; ?>" data-status="4" id="hold"> <a href="<?= site_url('erp/task-detail') . '/' . uencode($hltask['task_id']); ?>"><?php echo $hltask['task_name']; ?></a>
              <div><small class="text-muted">
                  <?= lang('Projects.xin_completed'); ?>
                  <?php echo $hltask['task_progress']; ?>%</small></div>
              <div class="progress" style="height: 10px;">
                <div class="progress-bar progress-bar-striped <?php echo $progress_class; ?>" style="width: <?php echo $hltask['task_progress']; ?>%"></div>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_project_users'); ?>
              </div>
              <div class="d-flex flex-wrap mt-1">
                <?= multi_user_profile_photo($cc); ?>
              </div>
              <div class="text-muted small mb-1 mt-2">
                <?= lang('Projects.xin_project_hold'); ?>
              </div>
              <div class="d-flex align-items-center mt-1">
                <?= multi_user_profile_photo(is_array($cw) ? $cw : [$cw]); ?>
              </div>
            </div>
          <?php } ?>
        <?php } ?>
      </div>
      <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <div class="card-footer text-center py-2"> <a href="<?= site_url('erp/tasks-grid'); ?>" class="edit-data add-task"><?= lang('Projects.xin_add_task'); ?>
          </a> </div>
      <?php } ?>
    </div>
  </div>
</div>

<style>
.kanban-pagination {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 6px;
  padding: 8px 10px;
  border-top: 1px solid #e9ecef;
  background: #f8f9fa;
}
.kanban-pagination button {
  padding: 3px 10px;
  font-size: 12px;
  border: 1px solid #dee2e6;
  background: #fff;
  border-radius: 4px;
  cursor: pointer;
  color: #6c757d;
  transition: all 0.15s;
}
.kanban-pagination button:hover:not(:disabled) {
  background: #5e72e4;
  color: #fff;
  border-color: #5e72e4;
}
.kanban-pagination button.active {
  background: #5e72e4;
  color: #fff;
  border-color: #5e72e4;
  font-weight: 600;
}
.kanban-pagination button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}
.kanban-page-info {
  font-size: 11px;
  color: #8898aa;
  white-space: nowrap;
}
</style>

<script>
(function() {
  const PER_PAGE = 5;

  // Kolom-kolom kanban yang perlu dipaginasi
  const columns = [
    { boxId: 'first-notstarted',  cardClass: '.ui-bordered[data-status="0"]' },
    { boxId: 'first-inprogress',  cardClass: '.ui-bordered[data-status="1"]' },
    { boxId: 'first-completed',   cardClass: '.ui-bordered[data-status="2"]' },
    { boxId: 'first-cancelled',   cardClass: '.ui-bordered[data-status="3"]' },
    { boxId: 'first-hold',        cardClass: '.ui-bordered[data-status="4"]' },
  ];

  columns.forEach(function(col) {
    var box = document.getElementById(col.boxId);
    if (!box) return;

    var cards = Array.from(box.querySelectorAll('.ui-bordered'));
    if (cards.length <= PER_PAGE) return; // tidak perlu pagination

    var currentPage = 1;
    var totalPages = Math.ceil(cards.length / PER_PAGE);

    // Buat container pagination di dalam card (setelah kanban-box)
    var paginationDiv = document.createElement('div');
    paginationDiv.className = 'kanban-pagination';
    paginationDiv.id = 'pagination-' + col.boxId;
    box.parentNode.insertBefore(paginationDiv, box.nextSibling);

    function showPage(page) {
      currentPage = page;
      var start = (page - 1) * PER_PAGE;
      var end   = start + PER_PAGE;
      cards.forEach(function(card, idx) {
        card.style.display = (idx >= start && idx < end) ? '' : 'none';
      });
      renderPagination();
    }

    function renderPagination() {
      paginationDiv.innerHTML = '';

      // Prev button
      var prev = document.createElement('button');
      prev.innerHTML = '&laquo;';
      prev.disabled = (currentPage === 1);
      prev.addEventListener('click', function() { if (currentPage > 1) showPage(currentPage - 1); });
      paginationDiv.appendChild(prev);

      // Page buttons (max 5 shown)
      var startPage = Math.max(1, currentPage - 2);
      var endPage   = Math.min(totalPages, startPage + 4);
      if (endPage - startPage < 4) startPage = Math.max(1, endPage - 4);

      for (var p = startPage; p <= endPage; p++) {
        (function(pg) {
          var btn = document.createElement('button');
          btn.textContent = pg;
          if (pg === currentPage) btn.classList.add('active');
          btn.addEventListener('click', function() { showPage(pg); });
          paginationDiv.appendChild(btn);
        })(p);
      }

      // Next button
      var next = document.createElement('button');
      next.innerHTML = '&raquo;';
      next.disabled = (currentPage === totalPages);
      next.addEventListener('click', function() { if (currentPage < totalPages) showPage(currentPage + 1); });
      paginationDiv.appendChild(next);

      // Info
      var info = document.createElement('span');
      info.className = 'kanban-page-info';
      var start = (currentPage - 1) * PER_PAGE + 1;
      var end   = Math.min(currentPage * PER_PAGE, cards.length);
      info.textContent = start + '–' + end + ' / ' + cards.length;
      paginationDiv.appendChild(info);
    }

    showPage(1);
  });
})();

$(document).ready(function() {
  var main_url = '<?= site_url('erp/') ?>';
  // Cascading Filter Logic
  function filter_projects_by_dept(deptId) {
    $('#filter-project option').each(function() {
      var optDept = $(this).data('dept');
      if (deptId === "" || optDept === undefined || optDept == deptId) {
        $(this).show();
      } else {
        $(this).hide();
      }
    });
    // Reset project if not in list
    var currentProj = $('#filter-project').val();
    if (currentProj !== "") {
      var isVisible = $('#filter-project option[value="' + currentProj + '"]').is(':visible');
      if (!isVisible) {
        $('#filter-project').val('').trigger('change.select2');
      }
    }
  }

  $('.dept-pill').on('click', function() {
    var deptId = $(this).data('dept-id');
    $('.dept-pill').removeClass('btn-primary active-pill').addClass('btn-light');
    $(this).removeClass('btn-light').addClass('btn-primary active-pill');
    $('#filter-department').val(deptId);
    $('#filter-department-select').val('');
    
    filter_projects_by_dept(deptId);
    apply_filters();
  });

  $('#filter-department-select').on('change', function() {
    var deptId = $(this).val();
    $('.dept-pill').removeClass('btn-primary active-pill').addClass('btn-light');
    $('#filter-department').val(deptId);
    
    filter_projects_by_dept(deptId);
    apply_filters();
  });

  $('#filter-project').on('change', function() {
    apply_filters();
  });

  function apply_filters() {
    var deptId = $('#filter-department').val() || "";
    var projectId = $('#filter-project').val() || "";
    var url = new URL(window.location.href);
    
    if (deptId) url.searchParams.set('department_filter', deptId);
    else url.searchParams.delete('department_filter');
    
    if (projectId) url.searchParams.set('project_filter', projectId);
    else url.searchParams.delete('project_filter');
    
    window.location.href = url.href;
  }

  // Initial filtering for projects
  var initialDeptId = '<?= $dept_filter ?>';
  if (initialDeptId !== "") {
    filter_projects_by_dept(initialDeptId);
  }
});
</script>