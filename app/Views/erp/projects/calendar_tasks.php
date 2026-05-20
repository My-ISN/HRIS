<?php
// Filter tasks di view — memastikan staff hanya lihat task yang sesuai
// (independen dari controller, antisipasi controller cache/lama)
use App\Models\UsersModel as CalUsersModel;
use App\Models\UsersDetailsModel as CalUsersDetailsModel;
use App\Models\ProjectssModel as CalProjectssModel;
use App\Models\TasksModel as CalTasksModel;

$_cal_session   = \Config\Services::session();
$_cal_usession  = $_cal_session->get('sup_username');
$_cal_UsersModel = new CalUsersModel();
$_cal_user = $_cal_UsersModel->where('user_id', $_cal_usession['sup_user_id'])->first();

if ($_cal_user['user_type'] == 'staff') {
    $_cal_UDModel  = new CalUsersDetailsModel();
    $_cal_PModel   = new CalProjectssModel();
    $_cal_TModel   = new CalTasksModel();

    $_cal_detail   = $_cal_UDModel->where('user_id', $_cal_user['user_id'])->first();
    $_cal_dept_id  = $_cal_detail['department_id'] ?? 0;
    $_cal_cid      = $_cal_user['company_id'];
    $_cal_has_t9   = in_array('task9', staff_role_resource());

    if ($_cal_has_t9 && $_cal_dept_id != 0) {
        $_cal_dept_uids = array_column(
            $_cal_UDModel->where('department_id', $_cal_dept_id)->findAll(), 'user_id'
        );
    } else {
        $_cal_dept_uids = [$_cal_user['user_id']];
    }

    $_cal_dept_pids = $_cal_dept_id != 0
        ? array_column($_cal_PModel->where('company_id', $_cal_cid)->where('department_id', $_cal_dept_id)->findAll(), 'project_id')
        : [];

    // Fetch semua task company, filter PHP-side
    $_cal_all = $_cal_TModel->where('company_id', $_cal_cid)->findAll();
    $tasks = array_values(array_filter($_cal_all, function($t) use ($_cal_dept_uids, $_cal_dept_pids, $_cal_has_t9, $_cal_dept_id, $_cal_user) {
        $aids = array_map('trim', explode(',', $t['assigned_to'] ?? ''));
        if ($_cal_has_t9 && $_cal_dept_id != 0) {
            return in_array($t['project_id'], $_cal_dept_pids) && !empty(array_intersect($aids, $_cal_dept_uids));
        }
        return in_array((string)$_cal_user['user_id'], $aids);
    }));
}
?>
<!-- DEBUG: tasks_count=<?= count($tasks) ?> user=<?= $_cal_user['user_id'] ?? 'N/A' ?> dept=<?= $_cal_dept_id ?? 'N/A' ?> dept_pids=<?= implode(',', $_cal_dept_pids ?? []) ?> -->
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable"> <a href="<?= site_url('erp/tasks-grid');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-edit"></span>
      <?= lang('Dashboard.left_tasks');?>
      <div class="text-muted small">
        <?= lang('Main.xin_add');?>
        <?= lang('Dashboard.left_tasks');?>
      </div>
      </a> </li>
    <li class="nav-item active"> <a href="<?= site_url('erp/tasks-calendar');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
      <?= lang('Dashboard.xin_acc_calendar');?>
      <div class="text-muted small">
        <?= lang('Dashboard.xin_tasks_calendar');?>
      </div>
      </a> </li>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/tasks-scrum-board');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-tasks"></span>
      <?= lang('Dashboard.xin_projects_scrm_board');?>
      <div class="text-muted small">
        <?= lang('Main.xin_view');?>
        <?= lang('Dashboard.xin_tasks_sboard');?>
      </div>
      </a> </li>
  </ul>
</div>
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


      <!-- Staff Filter (company only) -->
      <?php if ($user_info['user_type'] == 'company' && !empty($staff_info)): ?>
      <div class="d-flex align-items-center">
        <label class="text-muted mb-0 mr-2" style="font-size:13px;">Staff:</label>
        <select id="filter-staff-cal" class="form-control form-control-sm" style="min-width:180px;border-radius:20px;">
          <option value="">Semua Staff</option>
          <?php foreach ($staff_info as $_sf): ?>
            <option value="<?= $_sf['user_id'] ?>" <?= (isset($_GET['staff_filter']) && $_GET['staff_filter'] == $_sf['user_id']) ? 'selected' : '' ?>>
              <?= esc(trim($_sf['first_name'].' '.$_sf['last_name'])) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>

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

<div class="card">
  <div class="card-body">
    <div class="row">
      <div class="col-xl-2 col-md-12">
        <div id="external-events" class="external-events">
          <h4><?= lang('Dashboard.xin_hr_events');?></h4>
          <div class="fc-event" style="background-color:#3ebfea;border-color:#3ebfea;color:#fff"><?= lang('Projects.xin_not_started');?></div>
          <div class="fc-event"><?= lang('Projects.xin_in_progress');?></div>
          <div class="fc-event" style="background-color:#1de9b6;border-color:#1de9b6;color:#fff"><?= lang('Projects.xin_completed');?></div>
          <div class="fc-event" style="background-color:#f44236;border-color:#f44236;color:#fff"><?= lang('Projects.xin_project_cancelled');?></div>
          <div class="fc-event" style="background-color:#f4c22b;border-color:#f4c22b;color:#fff"><?= lang('Projects.xin_project_hold');?></div>
        </div>
      </div>
      <div class="col-xl-10 col-md-12">
        <div id='calendar_hr'></div>
      </div>
    </div>
  </div>
</div>
<script type="text/javascript">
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

    // Staff filter
    $('#filter-staff-cal').on('change', function() {
      var url = new URL(window.location.href);
      var val = $(this).val();
      if (val) url.searchParams.set('staff_filter', val);
      else url.searchParams.delete('staff_filter');
      window.location.href = url.href;
    });

    function apply_filters() {
      var deptId = $('#filter-department').val();
      var projectId = $('#filter-project').val();
      var url = new URL(window.location.href);
      url.searchParams.set('department_filter', deptId);
      url.searchParams.set('project_filter', projectId);
      window.location.href = url.href;
    }

    // Initial filtering for projects
    var initialDeptId = '<?= $dept_filter ?>';
    if (initialDeptId !== "") {
      filter_projects_by_dept(initialDeptId);
    }
  });

  var tasks = <?= json_encode(array_map(function($task) {
      $color = '#3ebfea';
      switch((string)$task['task_status']) {
        case '0': $color = '#3ebfea'; break;
        case '1': $color = '#4680ff'; break;
        case '2': $color = '#1de9b6'; break;
        case '3': $color = '#f44236'; break;
        case '4': $color = '#f4c22b'; break;
      }
      // Ambil nama assignee
      $assignee_names = [];
      if (!empty($task['task_assignees'])) {
        $aids = array_filter(array_map('trim', explode(',', $task['task_assignees'])));
        foreach ($aids as $aid) {
          $au = (new \App\Models\UsersModel())->find($aid);
          if ($au) $assignee_names[] = trim($au['first_name'].' '.$au['last_name']);
        }
      }
      return [
          'title'     => $task['task_name'],
          'start'     => $task['start_date'],
          'end'       => $task['end_date'],
          'color'     => $color,
          'urllink'   => site_url('erp/task-detail/' . uencode($task['task_id'])),
          'progress'  => (int)($task['task_progress'] ?? 0),
          'assignees' => implode(', ', $assignee_names),
          'end_date'  => $task['end_date'] ?? '',
          'task_id'   => $task['task_id'],
      ];
  }, $tasks)) ?>;

  // Override FullCalendar v3 events setelah global employees.js selesai init
  $(window).on('load', function() {
    var cal = $('#calendar_hr');
    if (!cal.length) return;
    cal.fullCalendar('removeEvents');
    cal.fullCalendar('addEventSource', tasks.map(function(t) {
      return {
        title:     t.title,
        start:     t.start,
        end:       t.end,
        color:     t.color,
        urllink:   t.urllink,
        progress:  t.progress,
        assignees: t.assignees,
        end_date:  t.end_date,
      };
    }));

    // Tooltip + progress bar via eventRender
    cal.fullCalendar('option', 'eventRender', function(event, element) {
      element.attr('href', event.urllink || '#');
      element.attr('target', '_blank');

      // Progress bar
      if (event.progress !== undefined) {
        var pct = event.progress;
        element.find('.fc-content').append(
          '<div style="font-size:9px;opacity:.85;line-height:1.2;">' + pct + '%</div>' +
          '<div style="height:3px;background:rgba(255,255,255,.3);border-radius:2px;margin-top:1px;">' +
          '<div style="width:' + pct + '%;height:100%;background:#fff;border-radius:2px;"></div></div>'
        );
      }

      // Tooltip
      var tooltipContent =
        '<strong>' + event.title + '</strong><br>' +
        (event.assignees ? '<i class="feather icon-user"></i> ' + event.assignees + '<br>' : '') +
        '<i class="feather icon-bar-chart-2"></i> Progress: ' + (event.progress || 0) + '%<br>' +
        (event.end_date ? '<i class="feather icon-calendar"></i> Deadline: ' + event.end_date : '');

      element.tooltip({
        title:     tooltipContent,
        html:      true,
        placement: 'top',
        container: 'body',
        trigger:   'hover',
      });
    });

    cal.fullCalendar('rerenderEvents');
  });
</script>
