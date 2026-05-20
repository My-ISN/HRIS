<?php

use CodeIgniter\I18n\Time;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\TasksModel;
use App\Models\LanguageModel;
use App\Models\ConstantsModel;
use App\Models\ProjectsModel;
use App\Models\ProjectssModel;
use App\Models\TrackgoalsModel;
use App\Models\ProjectnotesModel;
use App\Models\ProjectfilesModel;
use App\Models\ProjectbugsModel;
use App\Models\ProjecttimelogsModel;
use App\Models\ProjectdiscussionModel;
use App\Models\DepartmentModel;
use App\Models\UsersDetailsModel;

$SystemModel          = new SystemModel();
$UsersModel           = new UsersModel();
$TasksModel           = new TasksModel();
$LanguageModel        = new LanguageModel();
$ProjectssModel       = new ProjectssModel();
$TrackgoalsModel      = new TrackgoalsModel();
$ConstantsModel       = new ConstantsModel();
$ProjectnotesModel    = new ProjectnotesModel();
$ProjectbugsModel     = new ProjectbugsModel();
$ProjectfilesModel    = new ProjectfilesModel();
$ProjecttimelogsModel = new ProjecttimelogsModel();
$DepartmentModel      = new DepartmentModel();
$ProjectdiscussionModel = new ProjectdiscussionModel();
$UsersDetailsModel    = new UsersDetailsModel();

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$router     = service('router');
$request    = \Config\Services::request();
$locale     = $request->getLocale();

$segment_id = $request->uri->getSegment(3);
$project_id = udecode($segment_id);

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// Safety Check
$project_data = isset($project_data) ? $project_data : null;
if (!$project_data) {
  echo '<div class="alert alert-danger">Data project tidak ditemukan.</div>';
  return;
}

if ($user_info['user_type'] == 'staff') {
  // Staff: hanya akses departemennya saja
  $user_detail  = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();
  $department_id = $user_detail['department_id'] ?? 0;

  $departments = [];
  if ($department_id != 0) {
    $department = $DepartmentModel->where('department_id', $department_id)->first();
    if ($department) {
      $departments[] = $department;
    }
  }

  // Ambil semua user staff dalam departemen
  $dept_users_details = $UsersDetailsModel->where('department_id', $department_id)->findAll();
  $staff_user_ids = array_column($dept_users_details, 'user_id');

  $staff_info = [];
  if (!empty($staff_user_ids)) {
    $staff_info = $UsersModel->whereIn('user_id', $staff_user_ids)
      ->where('user_type', 'staff')
      ->findAll();
  }

  $all_clients   = $UsersModel->where('company_id', $user_info['company_id'])
    ->where('user_type', 'customer')
    ->findAll();

  $track_goals   = $TrackgoalsModel->where('company_id', $user_info['company_id'])
    ->orderBy('tracking_id', 'ASC')
    ->findAll();

  $projects = array_values(array_filter(
    $ProjectssModel->where('company_id', $user_info['company_id'])->findAll(),
    fn($p) => $department_id == 0 || $p['department_id'] == $department_id
  ));

  $timelog_data  = $ProjecttimelogsModel->where('company_id', $user_info['company_id'])
    ->where('project_id', $project_id)
    ->orderBy('timelogs_id', 'ASC')
    ->findAll();

  $departments   = $DepartmentModel->where('company_id', $user_info['company_id'])->findAll();
} else {
  // User lain (misal admin)
  $staff_info = $UsersModel
    ->where('user_type', 'staff')
    ->findAll();

  $all_clients = $UsersModel->where('company_id', $usession['sup_user_id'])
    ->where('user_type', 'customer')
    ->findAll();

  $track_goals = $TrackgoalsModel->where('company_id', $usession['sup_user_id'])
    ->orderBy('tracking_id', 'ASC')
    ->findAll();

  $projects = $ProjectssModel->where('company_id', $usession['sup_user_id'])->findAll();

  $timelog_data = $ProjecttimelogsModel->where('company_id', $usession['sup_user_id'])
    ->where('project_id', $project_id)
    ->orderBy('timelogs_id', 'ASC')
    ->findAll();

  $departments = $DepartmentModel->where('company_id', $usession['sup_user_id'])->findAll();
}

$get_type    = $request->getVar('type', FILTER_SANITIZE_STRING);
$get_animate = '';

?>

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success alert-dismissible fade show">
    <?= session()->getFlashdata('success') ?>
    <button type="button" class="close" data-dismiss="alert">&times;</button>
  </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger alert-dismissible fade show">
    <?= session()->getFlashdata('error') ?>
    <button type="button" class="close" data-dismiss="alert">&times;</button>
  </div>
<?php endif; ?>
<?php if (session()->getFlashdata('errors')): ?>
  <div class="alert alert-warning alert-dismissible fade show">
    <?php foreach (session()->getFlashdata('errors') as $error): ?>
      <p><?= $error ?></p>
    <?php endforeach; ?>
    <button type="button" class="close" data-dismiss="alert">&times;</button>
  </div>
<?php endif; ?>

<style type="text/css">
@media (max-width: 767px) {
    .nav-pills {
        display: flex !important;
        flex-wrap: nowrap !important;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 10px;
    }
    .nav-pills .nav-item {
        flex: 0 0 auto !important;
        margin-right: 5px;
    }
    .nav-pills .nav-link {
        white-space: nowrap !important;
        padding: 8px 15px !important;
        font-size: 12px !important;
    }
}
/* Horizontal Collapse Styles */
#left-column {
    transition: all 0.3s ease;
    transform-origin: left;
}
#right-column {
    transition: all 0.3s ease;
}
.side-hidden #left-column {
    margin-left: -33.333333%;
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
}
.side-hidden #right-column {
    flex: 0 0 100%;
    max-width: 100%;
}
#btn-show-sidebar {
    display: none;
    position: absolute;
    left: -10px;
    top: 10px;
    z-index: 999;
    padding: 5px 8px;
    border-radius: 0 5px 5px 0;
    box-shadow: 2px 0 5px rgba(0,0,0,0.1);
}
.side-hidden #btn-show-sidebar {
    display: block;
}
/* Force 100% opacity for progress bar slider */
.irs-disabled {
    opacity: 1 !important;
}
.irs-disabled .irs-line, 
.irs-disabled .irs-bar, 
.irs-disabled .irs-bar-edge, 
.irs-disabled .irs-slider, 
.irs-disabled .irs-grid, 
.irs-disabled .irs-grid-text, 
.irs-disabled .irs-grid-pol {
    opacity: 1 !important;
}
</style>
<div class="row" id="project-detail-row">
  <div class="col-lg-4" id="left-column">
    <div class="card hdd-right-inner">
      <div class="card-header">
        <h5><?php echo lang('Projects.xin_project_details'); ?></h5>
        <div class="card-header-right">
          <a href="javascript:void(0);" onclick="toggleProjectSidebar();" class="btn btn-sm waves-effect waves-light btn-primary m-0">
            <i class="feather icon-chevron-left"></i>
          </a>
          <?php if (in_array('project2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
            <a href="<?= site_url('erp/projects-grid'); ?>" class="ml-1">
              <button type="button" class="btn btn-shadow btn-secondary btn-sm"><i class="mr-2 feather icon-edit"></i><?php echo lang('Projects.xin_add_project'); ?></button>
            </a>
          <?php } ?>
        </div>
      </div>
      <input type="hidden" value="<?= $segment_id; ?>" id="project_id" />
      <?php if (in_array('project5', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
        <?php $attributes = array('name' => 'update_project_progress', 'id' => 'update_project_progress', 'autocomplete' => 'off'); ?>
        <?php $hidden = array('token' => $segment_id); ?>
        <?php echo form_open('erp/projects/update_project_progress', $attributes, $hidden); ?>
      <?php } ?>
      <div class="card-body">
        <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <label for="progress">
                <?= lang('Projects.dashboard_xin_progress'); ?>
              </label>
              <input type="hidden" name="type" value="edit_record">
              <input type="hidden" id="progres_val" name="progres_val" value="<?= $project_data['project_progress']; ?>">
              <input type="text" id="range_grid" data-disable="true">
            </div>
          </div>
          <div class="col-md-12 mb-3">
            <div class="form-group project-status">
              <label for="status">
                <?= lang('Main.dashboard_xin_status'); ?> <span class="text-danger">*</span>
              </label>
              <select class="form-control demo-movie" name="status">
                <option value="0" <?php if ($project_data['status'] == '0'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_not_started'); ?>
                </option>
                <option value="1" <?php if ($project_data['status'] == '1'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_in_progress'); ?>
                </option>
                <option value="3" <?php if ($project_data['status'] == '3'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_project_cancelled'); ?>
                </option>
                <option value="4" <?php if ($project_data['status'] == '4'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_project_hold'); ?>
                </option>
                <option value="2" <?php if ($project_data['status'] == '2'): ?> selected <?php endif; ?>>
                  <?= lang('Projects.xin_completed'); ?>
                </option>
              </select>
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label for="status">
                <?= lang('Projects.xin_p_priority'); ?> <span class="text-danger">*</span>
              </label>
              <select name="priority" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_p_priority'); ?>">
                <option value="1" <?php if (1 == $project_data['priority']): ?> selected="selected" <?php endif; ?>><?php echo lang('Projects.xin_highest'); ?></option>
                <option value="2" <?php if (2 == $project_data['priority']): ?> selected="selected" <?php endif; ?>><?php echo lang('Projects.xin_high'); ?></option>
                <option value="3" <?php if (3 == $project_data['priority']): ?> selected="selected" <?php endif; ?>><?php echo lang('Projects.xin_normal'); ?></option>
                <option value="4" <?php if (4 == $project_data['priority']): ?> selected="selected" <?php endif; ?>><?php echo lang('Projects.xin_low'); ?></option>
              </select>
            </div>
          </div>
        </div>
      </div>
        <?php if (in_array('project5', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <div class="card-footer text-right">
            <button type="submit" class="btn btn-primary">
              <?= lang('Main.xin_update_status'); ?>
            </button>
          </div>
      <?= form_close(); ?>
        <?php } ?>
    </div>
    
    <!-- Member Contribution Card -->
    <?php
    $ProjecttodosModel = new \App\Models\ProjecttodosModel();
    $TasksModel = new \App\Models\TasksModel();
    
    // Get all tasks for this project to find related todos
    $project_tasks = $TasksModel->where('project_id', $project_id)->findAll();
    $task_ids = array_column($project_tasks, 'task_id');
    
    $all_project_todos = [];
    if (!empty($task_ids)) {
        $all_project_todos = $ProjecttodosModel->whereIn('task_id', $task_ids)->findAll();
    }
    
    $total_project_todos = count($all_project_todos);
    $assigned_staff_ids = explode(',', $project_data['assigned_to']);
    
    // Group completed todos by staff
    $staff_contributions = [];
    foreach ($all_project_todos as $todo) {
        if ($todo['is_completed'] == 1 && $todo['completed_by'] > 0) {
            if (!isset($staff_contributions[$todo['completed_by']])) {
                $staff_contributions[$todo['completed_by']] = 0;
            }
            $staff_contributions[$todo['completed_by']]++;
        }
    }
    ?>
    <div class="card mt-3" style="border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
      <div class="card-header bg-white border-0 pb-0">
        <h5 style="font-weight: 700; color: #333;">
          <i class="feather icon-pie-chart mr-2 text-primary"></i>Team Contribution
        </h5>
      </div>
      <div class="card-body pt-0">
        <?php 
        // Initialize chart variables with safe defaults so script block below never hits "Undefined variable"
        $completed_total  = 0;
        $remaining_tasks  = 0;
        $chart_labels     = [];
        $chart_series     = [];
        $final_colors     = [];
        ?>
        <?php if ($total_project_todos > 0): ?>
          <?php 
          $chart_colors_list = ['#6c5ce7', '#00b894', '#0984e3', '#fdcb6e', '#e17055', '#d63031', '#e84393'];
          
          $completed_total = 0;
          $color_index = 0;
          foreach ($assigned_staff_ids as $staff_id): 
            $staff_id = trim($staff_id);
            if (empty($staff_id)) continue;
            $staff = $UsersModel->where('user_id', $staff_id)->first();
            if (!$staff) continue;
            
            $count = $staff_contributions[$staff_id] ?? 0;
            if ($count > 0) {
              $chart_labels[] = $staff['first_name'];
              $chart_series[] = $count;
              $final_colors[] = $chart_colors_list[$color_index % count($chart_colors_list)];
              $completed_total += $count;
              $color_index++;
            }
          endforeach;
          
          $remaining_tasks = $total_project_todos - $completed_total;
          ?>

          <div class="position-relative">
            <!-- Central Label Overlay -->
            <div id="chart-center-label" style="position: absolute; top: 45%; left: 50%; transform: translate(-50%, -50%); text-align: center; pointer-events: none; z-index: 10;">
              <div id="center-label-title" style="font-size: 13px; color: #64748b; font-weight: 600; margin-bottom: -2px;">Remaining</div>
              <div id="center-label-value" style="font-size: 24px; color: #334155; font-weight: 700;"><?= $remaining_tasks; ?></div>
            </div>
            
            <div id="team-contribution-chart" style="min-height: 250px;"></div>
          </div>
          
          <div class="mt-2">
            <!-- Data for script -->
          </div>
          
          <?php if ($completed_total == 0): ?>
            <div class="text-center py-5">
              <i class="feather icon-award text-muted f-40"></i>
              <p class="text-muted mt-3">Belum ada kontribusi staff.<br><small>Selesaikan todo list untuk melihat progres.</small></p>
              <div class="mt-2 badge badge-light-secondary">Remaining: <?= $remaining_tasks; ?> Tasks</div>
            </div>
            <script>document.getElementById('chart-center-label').style.display = 'none';</script>
          <?php endif; ?>
        <?php else: ?>
          <div class="text-center py-4">
            <i class="feather icon-clipboard text-muted f-30"></i>
            <p class="text-muted mt-2">No todo items found for this project.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script src="<?= base_url('public/assets/js/plugins/apexcharts.min.js') ?>"></script>
  <script type="text/javascript">
  $(document).ready(function() {
    <?php if ($completed_total > 0): ?>
    var options = {
        chart: {
            height: 320,
            type: 'donut',
            events: {
                dataPointMouseEnter: function(event, chartContext, config) {
                    var val = config.w.config.series[config.dataPointIndex];
                    var label = config.w.config.labels[config.dataPointIndex];
                    $('#center-label-title').text('Completed');
                    $('#center-label-value').text(val);
                },
                dataPointMouseLeave: function(event, chartContext, config) {
                    $('#center-label-title').text('Remaining');
                    $('#center-label-value').text('<?= $remaining_tasks; ?>');
                }
            }
        },
        dataLabels: {
            enabled: true,
            formatter: function (val) {
                return Math.round(val) + "%"
            }
        },
        series: <?= json_encode($chart_series); ?>,
        labels: <?= json_encode($chart_labels); ?>,
        colors: <?= json_encode($final_colors); ?>,
        legend: {
            show: true,
            position: 'bottom',
            fontFamily: 'Public Sans, sans-serif',
            fontWeight: 600,
        },
        plotOptions: {
            pie: {
                expandOnClick: true,
                donut: {
                    size: '55%', // Made even thicker for better impact
                    labels: {
                        show: false // We use our custom HTML overlay
                    }
                }
            }
        },
        stroke: {
            show: false,
            width: 0,
            colors: ['#fff']
        },
        states: {
            hover: {
                filter: {
                    type: 'none' // We rely on expand and custom tooltip
                }
            }
        },
        tooltip: {
            enabled: true,
            theme: 'light',
            y: {
                formatter: function (val) {
                    return val + " Tasks"
                }
            }
        }
    };

    var chart = new ApexCharts(document.querySelector("#team-contribution-chart"), options);
    chart.render();

    // Reset center label when mouse leaves the chart container
    $('#team-contribution-chart').on('mouseleave', function() {
        $('#center-label-title').text('Remaining');
        $('#center-label-value').text('<?= $remaining_tasks; ?>');
    });
    <?php endif; ?>
  });
  </script>
  <div class="col-lg-8" id="right-column">
    <button id="btn-show-sidebar" onclick="toggleProjectSidebar();" class="btn btn-sm btn-primary" title="Show Project Details">
        <i class="feather icon-chevron-right"></i>
    </button>
    <div class="bg-light card mb-2">
      <div class="card-body">
        <ul class="nav nav-pills" id="pills-tab" role="tablist">
          <li class="nav-item"> <a class="nav-link active" id="pills-overview-tab" data-toggle="pill" href="#pills-overview" role="tab" aria-controls="pills-overview" aria-selected="true">
              <?= lang('Main.xin_overview'); ?>
            </a> </li>
          <?php if (in_array('project3', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
            <li class="nav-item"> <a class="nav-link" id="pills-edit-tab" data-toggle="pill" href="#pills-edit" role="tab" aria-controls="pills-edit" aria-selected="false">
                <?= lang('Main.xin_edit'); ?>
              </a> </li>
          <?php } ?>
          <?php if (in_array('project8', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <li class="nav-item"> <a class="nav-link" id="pills-tasks-tab" data-toggle="pill" href="#pills-tasks" role="tab" aria-controls="pills-tasks" aria-selected="false">
            <?= lang('Dashboard.left_tasks'); ?>
            </a> </li>
          <?php } ?>
        </ul>
      </div>
    </div>
    <div class="card">
      <div class="card-header">
        <h5><i class="feather icon-lock mr-1"></i><?php echo lang('Projects.xin_project'); ?> :
          <?= $project_data['title']; ?>
        </h5>
      </div>
      <div class="tab-content" id="pills-tabContent">
        <div class="tab-pane fade <?php if ($get_type == ''): ?>show active<?php endif; ?>" id="pills-overview" role="tabpanel" aria-labelledby="pills-overview-tab">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table m-b-0 f-14 b-solid requid-table">
                <tbody class="text-muted">
                  <tr>
                    <td><?php echo lang('Dashboard.xin_title'); ?></td>
                    <td><?= $project_data['title']; ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_client'); ?></td>
                    <td><?php foreach ($all_clients as $client) { ?>
                        <?php if ($client['user_id'] == $project_data['client_id']): ?>
                          <?= $client['first_name'] . ' ' . $client['last_name'] ?>
                        <?php endif; ?>
                      <?php } ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_estimated_hour'); ?></td>
                    <td><?= $project_data['budget_hours']; ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_p_priority'); ?></td>
                    <td><?php if (1 == $project_data['priority']): ?>
                        <?php echo lang('Projects.xin_highest'); ?>
                      <?php endif; ?>
                      <?php if (2 == $project_data['priority']): ?>
                        <?php echo lang('Projects.xin_high'); ?>
                      <?php endif; ?>
                      <?php if (3 == $project_data['priority']): ?>
                        <?php echo lang('Projects.xin_normal'); ?>
                      <?php endif; ?>
                      <?php if (4 == $project_data['priority']): ?>
                        <?php echo lang('Projects.xin_low'); ?>
                      <?php endif; ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_start_date'); ?></td>
                    <td><i class="far fa-calendar-alt"></i>&nbsp;
                      <?= $project_data['start_date']; ?></td>
                  </tr>
                  <tr>
                    <td><?php echo lang('Projects.xin_end_date'); ?></td>
                    <td><i class="far fa-calendar-alt"></i>&nbsp;
                      <?= $project_data['end_date']; ?></td>
                  </tr>
                  <?php $assigned_to = explode(',', $project_data['assigned_to']); ?>
                  <tr>
                    <td><?php echo lang('Projects.xin_project_users'); ?></td>
                    <td><?= multi_user_profile_photo($assigned_to); ?></td>
                  </tr>
                  <?php
                  $hrs_old_int1 = 0;
                  $Total = '';
                  $Trest = '';
                  $total_time_rs = '';
                  $hrs_old_int_res1 = '';

                  foreach ($timelog_data as $_timelog) {
                    $timee = $_timelog['total_hours'] . ':00';
                    $str_time = $timee;
                    $str_time = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time);

                    sscanf($str_time, "%d:%d:%d", $hours, $minutes, $seconds);

                    $hrs_old_seconds = $hours * 3600 + $minutes * 60 + $seconds;

                    $hrs_old_int1 += $hrs_old_seconds;

                    $Total = gmdate("H:i", $hrs_old_int1);
                  }
                  if ($Total == '') {
                    $total_work = '00:00';
                  } else {
                    $total_work = $Total;
                  }
                  ?>
                  <tr>
                    <td><?php echo lang('Projects.xin_total_hours'); ?></td>
                    <td><?= $total_work; ?></td>
                  </tr>
                </tbody>
              </table>
            </div>
            <?php $associated_goals = explode(',', $project_data['associated_goals']); ?>
            <div class="m-b-20 m-t-20">
              <h6><?php echo lang('Main.xin_associated_goals'); ?></h6>
              <hr>
              <div class="table-responsive">
                <table class="table table-borderless">
                  <tbody class="text-muted">
                    <?php $gi = 1;
                    foreach ($track_goals as $track_goal) { ?>
                      <?php
                      $tracking_type = $ConstantsModel->where('constants_id', $track_goal['tracking_type_id'])->first();
                      if (!$tracking_type) continue; 
                      ?>
                      <?php if (in_array($tracking_type['constants_id'], $associated_goals)): ?>
                        <tr>
                          <td>
                            <a target="_blank" href="<?= site_url('erp/goal-details/') . uencode($track_goal['tracking_id']); ?>">
                              <?= $tracking_type['category_name'] ?>
                            </a>
                          </td>
                        </tr>
                      <?php endif; ?>
                    <?php $gi++;
                    } ?>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="m-b-30 m-t-15">
              <h6><?php echo lang('Main.xin_summary'); ?></h6>
              <hr>
              <?= $project_data['summary']; ?>
            </div>
            <div class="m-b-20">
              <h6><?php echo lang('Main.xin_description'); ?></h6>
              <hr>
              <?= html_entity_decode($project_data['description']); ?>
            </div>
          </div>
        </div>
        
        <?php if (in_array('project3', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <div class="tab-pane fade <?php if ($get_type == 'edit'): ?>show active<?php endif; ?>" id="pills-edit" role="tabpanel" aria-labelledby="pills-overview-tab">
            <?php $attributes = array('name' => 'update_project', 'id' => 'update_project', 'autocomplete' => 'off'); ?>
            <?php $hidden = array('token' => $segment_id); ?>
            <?= form_open('erp/projects/update_project', $attributes, $hidden); ?>
            <div class="card-body">
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <input type="hidden" name="type" value="edit_record">
                    <label for="title"><?php echo lang('Dashboard.xin_title'); ?> <span class="text-danger">*</span></label>
                    <input class="form-control" placeholder="<?php echo lang('Dashboard.xin_title'); ?>" name="title" type="text" value="<?= $project_data['title']; ?>">
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="department_id"><?php echo lang('Dashboard.left_department'); ?> <span class="text-danger">*</span></label>
                    <select name="department_id" id="department_id" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Dashboard.left_department'); ?>">
                      <option value=""></option>
                      <?php foreach ($departments as $dept): ?>
                        <option value="<?= $dept['department_id'] ?>" <?php if ($dept['department_id'] == $project_data['department_id']) echo 'selected'; ?>>
                          <?= $dept['department_name'] ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <input type="hidden" value="0" name="assigned_to[]" />
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="budget_hours"><?php echo lang('Projects.xin_estimated_hour'); ?></label>
                    <div class="input-group">
                      <input class="form-control" placeholder="<?php echo lang('Projects.xin_estimated_hour'); ?>" name="budget_hours" type="text" value="<?= $project_data['budget_hours']; ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="start_date"><?php echo lang('Projects.xin_start_date'); ?> <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <input class="form-control date" placeholder="<?php echo lang('Projects.xin_start_date'); ?>" name="start_date" type="text" value="<?= $project_data['start_date']; ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="end_date"><?php echo lang('Projects.xin_end_date'); ?> <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <input class="form-control date" placeholder="<?php echo lang('Projects.xin_end_date'); ?>" name="end_date" type="text" value="<?= $project_data['end_date']; ?>">
                      <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                    </div>
                  </div>
                </div>
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="summary"><?php echo lang('Main.xin_summary'); ?> <span class="text-danger">*</span></label>
                    <textarea class="form-control" placeholder="<?php echo lang('Main.xin_summary'); ?>" name="summary" cols="30" rows="3">
                    <?= $project_data['summary']; ?>
                  </textarea>
                  </div>
                </div>
                <?php $assigned_to = explode(',', $project_data['assigned_to']); ?>
                <div class="col-md-12">
                  <div class="form-group" id="employee_ajax">
                    <label for="employee"><?php echo lang('Projects.xin_project_users'); ?></label>
                    <select multiple name="assigned_to[]" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_project_users'); ?>">
                      <option value=""></option>
                      <?php foreach ($staff_info as $staff) { ?>
                        <option value="<?= $staff['user_id'] ?>" <?php if (in_array($staff['user_id'], $assigned_to)): ?> selected="selected" <?php endif; ?>>
                          <?= $staff['first_name'] . ' ' . $staff['last_name'] ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
                <input type="hidden" value="0" name="associated_goals[]" />
                <?php $associated_goals = explode(',', $project_data['associated_goals']); ?>
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="employee"><?php echo lang('Main.xin_associated_goals'); ?></label>
                    <select multiple name="associated_goals[]" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Main.xin_associated_goals'); ?>">
                      <option value=""></option>
                      <?php foreach ($track_goals as $track_goal) { ?>
                        <?php
                        $tracking_type = $ConstantsModel->where('constants_id', $track_goal['tracking_type_id'])->first();
                        if (!$tracking_type) continue; // <-- Tambahkan pengecekan ini!
                        ?>
                        <option value="<?= $tracking_type['constants_id'] ?>" <?php if (in_array($tracking_type['constants_id'], $associated_goals)): ?> selected="selected" <?php endif; ?>>
                          <?= $tracking_type['category_name'] ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="description"><?php echo lang('Main.xin_description'); ?></label>
                    <textarea class="form-control editor" placeholder="<?php echo lang('Main.xin_description'); ?>" name="description" cols="30" rows="5">
                    <?= $project_data['description']; ?>
                  </textarea>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="submit" class="btn btn-primary">
                <?= lang('Projects.xin_update_project'); ?>
              </button>
            </div>
            <?= form_close(); ?>
          </div>
        <?php } ?>

        <div class="tab-pane fade" id="pills-tasks" role="tabpanel" aria-labelledby="pills-tasks-tab">
          <div class="row m-b-1 animated fadeInRight">
            <div class="col-md-12">
              <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
              <div id="add_task_form" class="collapse add-form <?= $get_animate; ?>" data-parent="#accordion" style="">
                <div class="card">
                  <div id="accordion">
                    <div class="card-header">
                      <h5>
                        <?= lang('Main.xin_add_new'); ?> <?= lang('Projects.xin_task'); ?>
                      </h5>
                      <div class="card-header-right"> 
                        <a data-toggle="collapse" href="#add_task_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> 
                          <i data-feather="minus"></i> <?= lang('Main.xin_hide'); ?>
                        </a> 
                      </div>
                    </div>
                    <form action="<?php echo site_url('erp/tasks/add_task'); ?>" class="m-b-1" method="post" name="add_task" id="add-task-form" enctype="multipart/form-data">
                    <input type="hidden" name="user_id" value="0">
                    <input type="hidden" name="type" value="add_record">
                    <input type="hidden" name="token" value="<?= $segment_id ?>">
                    <?= csrf_field(); ?>
                    <div class="card-body">
                      <div class="row">
                        <div class="col-md-4">
                          <div class="form-group">
                            <label for="task_name"><?php echo lang('Dashboard.xin_title'); ?> <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="<?php echo lang('Dashboard.xin_title'); ?>" name="task_name" type="text" value="">
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group">
                            <label for="start_date"><?php echo lang('Projects.xin_start_date'); ?> <span class="text-danger">*</span></label>
                            <div class="input-group">
                              <input class="form-control date" placeholder="<?php echo lang('Projects.xin_start_date'); ?>" name="start_date" type="text" value="">
                              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                            </div>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group">
                            <label for="end_date"><?php echo lang('Projects.xin_end_date'); ?> <span class="text-danger">*</span></label>
                            <div class="input-group">
                              <input class="form-control date" placeholder="<?php echo lang('Projects.xin_end_date'); ?>" name="end_date" type="text" value="">
                              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                            </div>
                          </div>
                        </div>
                        <div class="col-md-3">
                          <div class="form-group">
                            <label for="task_hour" class="control-label"><?php echo lang('Projects.xin_estimated_hour'); ?></label>
                            <div class="input-group">
                              <input class="form-control" placeholder="<?php echo lang('Projects.xin_estimated_hour'); ?>" name="task_hour" type="text" value="">
                              <div class="input-group-append"><span class="input-group-text"><i class="fas fa-clock"></i></span></div>
                            </div>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group" id="project_ajax">
                            <label for="project_ajax" class="control-label"><?php echo lang('Projects.xin_project'); ?> <span class="text-danger">*</span></label>
                            <select class="form-control" name="project_id" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_project'); ?>">
                              <option value=""></option>
                              <?php foreach ($projects as $iprojects) { ?>
                              <option value="<?= $iprojects['project_id'] ?>" <?php if ($iprojects['project_id'] == $project_data['project_id']): ?> selected="selected" <?php endif; ?>>
                                <?= $iprojects['title'] ?>
                              </option>
                              <?php } ?>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                              <label for="summary"><?php echo lang('Main.xin_summary'); ?> <span class="text-danger">*</span></label>
                              <textarea class="form-control" placeholder="<?php echo lang('Main.xin_summary'); ?>" name="summary" cols="30" rows="2" id="summary"></textarea>
                            </div>
                          </div>
                        <div class="col-md-12">
                          <div class="form-group" id="task_employee_ajax">
                            <label for="employee"><?php echo lang('Projects.xin_project_users'); ?></label>
                            <div class="mb-2">
                              <button type="button" id="taskSelectAllUsers" class="btn btn-primary btn-sm">Select All</button>
                            </div>
                            <select multiple name="assigned_to[]" id="task_team_select" class="form-control" data-plugin="select_hrm" data-placeholder="<?php echo lang('Projects.xin_project_users'); ?>">
                              <?php foreach ($staff_info as $staff) { ?>
                                <option value="<?= $staff['user_id'] ?>">
                                  <?= $staff['first_name'] . ' ' . $staff['last_name'] ?>
                                </option>
                              <?php } ?>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="employee">Assign <span class="text-danger">*</span></label>
                            <select multiple name="task_assignees[]" id="task_assignees_select" class="form-control" data-plugin="select_hrm" data-placeholder="Assign Member">
                              <?php foreach ($staff_info as $staff) { ?>
                                <option value="<?= $staff['user_id'] ?>">
                                  <?= $staff['first_name'] . ' ' . $staff['last_name'] ?>
                                </option>
                              <?php } ?>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="description"><?php echo lang('Projects.xin_description'); ?></label>
                            <textarea class="form-control editor" placeholder="<?php echo lang('Projects.xin_description'); ?>" name="description" id="description"></textarea>
                          </div>
                        </div>
                      </div>
                    </div>
                    <script type="text/javascript">
                      $(document).ready(function() {
                        var $projectSelect = $('select[name="project_id"]');
                        var $teamSelect = $('#task_team_select');
                        var $assignSelect = $('#task_assignees_select');

                        // Auto-populate team saat project dipilih
                        function populateTeamFromProject(projectId) {
                          if (!projectId) return;
                          $.ajax({
                            url: '<?= site_url("erp/tasks/get_project_members") ?>',
                            type: 'GET',
                            data: { project_id: projectId },
                            success: function(res) {
                              if (res.member_ids && res.member_ids.length > 0) {
                                // Select semua anggota project di team
                                $teamSelect.val(res.member_ids.map(String)).trigger('change');
                                updateAssignOptions();
                              }
                            }
                          });
                        }

                        // Trigger saat project dropdown berubah
                        $projectSelect.on('change', function() {
                          populateTeamFromProject($(this).val());
                        });

                        // Auto-populate saat page load (project sudah terpilih)
                        var initialProject = $projectSelect.val();
                        if (initialProject) {
                          populateTeamFromProject(initialProject);
                        }

                        
                        // Store all original options of assign select
                        var assignOptions = [];
                        // We use a clone to ensure we have all options even if some are removed initially
                        var $originalAssign = $assignSelect.clone();
                        $originalAssign.find('option').each(function() {
                          var val = $(this).val();
                          if (val) {
                            assignOptions.push({
                              value: val.toString(),
                              text: $(this).text()
                            });
                          }
                        });

                        function updateAssignOptions() {
                          var selectedTeam = $teamSelect.val() || [];
                          if (!Array.isArray(selectedTeam)) {
                            selectedTeam = [selectedTeam];
                          }
                          selectedTeam = selectedTeam.map(function(v) { return v.toString(); });
                          
                          var currentAssignValues = $assignSelect.val() || [];
                          if (!Array.isArray(currentAssignValues)) {
                            currentAssignValues = [currentAssignValues];
                          }
                          currentAssignValues = currentAssignValues.map(function(v) { return v.toString(); });
                          
                          // Clear and rebuild
                          $assignSelect.empty();
                          
                          // Add back only those in the selected team
                          var hasOptions = false;
                          $.each(assignOptions, function(i, opt) {
                            if (selectedTeam.indexOf(opt.value) !== -1) {
                              var isSelected = (currentAssignValues.indexOf(opt.value) !== -1);
                              var newOption = new Option(opt.text, opt.value, isSelected, isSelected);
                              $assignSelect.append(newOption);
                              hasOptions = true;
                            }
                          });
                          
                          // If no options, add a placeholder or keep it empty
                          $assignSelect.trigger('change');
                        }

                        // Listen for change on Team select
                        $teamSelect.on('change select2:select select2:unselect', function() {
                          updateAssignOptions();
                        });

                        $(document).off('click', '#taskSelectAllUsers').on('click', '#taskSelectAllUsers', function() {
                          var allValues = [];
                          $teamSelect.find('option').each(function() {
                            if ($(this).val() !== "") {
                              allValues.push($(this).val());
                            }
                          });
                          $teamSelect.val(allValues).trigger('change');
                        });

                        // Initial filter on load - use a slightly longer delay to ensure select2 is ready
                        setTimeout(function() {
                          updateAssignOptions();
                        }, 1000);
                      });
                    </script>
                    <div class="card-footer text-right">
                      <button type="reset" class="btn btn-light" href="#add_task_form" data-toggle="collapse" aria-expanded="false">
                      <?= lang('Main.xin_reset'); ?>
                      </button>
                      &nbsp;
                      <button type="submit" class="btn btn-primary">
                      <?= lang('Main.xin_save'); ?>
                      </button>
                    </div>
                    <?= form_close(); ?>
                  </div>
                </div>
              </div>
              <?php } ?>
              
              <div class="card user-profile-list mt-3">
                <div class="card-header">
                  <h5>
                    <?= lang('Main.xin_list_all'); ?> <?= lang('Projects.xin_tasks'); ?>
                  </h5>
                  <?php if (in_array('task2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                  <div class="card-header-right"> 
                    <a data-toggle="collapse" href="#add_task_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> 
                      <i data-feather="plus"></i> <?= lang('Main.xin_add_new'); ?>
                    </a> 
                  </div>
                  <?php } ?>
                </div>
                <div class="card-body">
                  <div class="box-datatable table-responsive">
                    <table class="datatables-demo table table-striped table-bordered" id="xin_project_tasks_table" style="width:100%;">
                      <thead>
                        <tr>
                          <th><?= lang('Dashboard.xin_title'); ?></th>
                          <th>Assign Member</th>
                          <th><?php echo lang('Projects.xin_project_users'); ?></th>
                          <th><?php echo lang('Projects.xin_start_date'); ?></th>
                          <th>Sisa Hari</th>
                          <th><?php echo lang('Projects.dashboard_xin_progress'); ?></th>
                        </tr>
                      </thead>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        </div>
    </div>
  </div>
</div>
<style>
  /* Limit image sizes in tasks table */
  #xin_project_tasks_table img {
    max-width: 60px;
    height: auto;
    border-radius: 4px;
  }
  #xin_project_tasks_table td {
    vertical-align: middle !important;
  }
  /* Team Avatar Grid styles */
  .team-grid {
    display: inline-flex;
    align-items: center;
    flex-wrap: nowrap;
    gap: 3px;
  }
  .team-grid-avatar {
    width: 30px !important;
    height: 30px !important;
    border-radius: 50%;
    border: 2px solid #fff;
    object-fit: cover;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    flex-shrink: 0;
  }
  .team-hidden { display:none; gap:3px; align-items:center; flex-wrap:nowrap; }
  .team-hidden.open { display:inline-flex; }
  .team-toggle-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #e0e0e0;
    color: #555;
    font-size: 10px;
    font-weight: 600;
    cursor: pointer;
    flex-shrink: 0;
    user-select: none;
    transition: background 0.2s;
  }
  .team-toggle-btn:hover { background: #bdbdbd; }
</style>
<script src="<?= base_url('public/module_scripts/projectss.js') ?>"></script>
<script>
function toggleTeam(id, btn) {
  var el = document.getElementById(id);
  if (!el) return;
  if (el.classList.contains('open')) {
    el.classList.remove('open');
    btn.textContent = btn.dataset.count;
  } else {
    el.classList.add('open');
    btn.textContent = '−';
  }
}
  // Auto close alert setelah 4 detik
  setTimeout(() => {
    $('.alert').alert('close');
  }, 4000);

  function toggleProjectSidebar() {
    $('#project-detail-row').toggleClass('side-hidden');
  }

  // Initialize the Tasks Datatable correctly for this specific project
  $(document).ready(function(){
      var project_id = $('#project_id').val();
      $('#xin_project_tasks_table').DataTable({
          "ajax": {
              url : "<?= site_url('erp/projects/project_tasks_list') ?>",
              type : 'GET',
              data : { project_val: project_id }
          }
      });

      // Handle Add Task Form Submission
      $("#add-task-form").submit(function(e){
          var fd = new FormData(this);
          var obj = $(this), action = obj.attr('name');
          fd.append("is_ajax", 1);
          fd.append("type", 'add_record');
          fd.append("form", action);
          e.preventDefault();		
          $.ajax({
              url: e.target.action,
              type: "POST",
              data:  fd,
              contentType: false,
              cache: false,
              processData:false,
              success: function(JSON)
              {
                  if (JSON.error != '') {
                      toastr.error(JSON.error);
                      $('input[name="csrf_token"]').val(JSON.csrf_hash);
                      Ladda.stopAll();
                  } else {
                      $('#xin_project_tasks_table').DataTable().ajax.reload(function(){ 
                          toastr.success(JSON.result);
                      }, true);
                      $('input[name="csrf_token"]').val(JSON.csrf_hash);
                      $('#add-task-form')[0].reset();
                      // Reset select2 fields
                      $('#add-task-form select[data-plugin="select_hrm"]').val(null).trigger('change');
                      // Collapse form
                      $('#add_task_form').collapse('hide');
                      Ladda.stopAll();
                  }
              },
              error: function() 
              {
                  toastr.error('An error occurred while saving the task.');
                  Ladda.stopAll();
              } 	        
         });
      });

      // Handle Task Deletion
      $(document).on("click", ".delete-task", function() {
          var record_id = $(this).data('record-id');
          $('input[name=_token]').val(record_id);
          $('#delete_record').attr('action', main_url + 'tasks/delete_task');
      });

      // Override default delete record handler to prevent page reload for tasks
      $("#delete_record").off('submit').submit(function(e){
          var obj = $(this), action = obj.attr('action');
          e.preventDefault();
          $.ajax({
              type: "POST",
              url: action,
              data: obj.serialize(),
              cache: false,
              success: function (JSON) {
                  if (JSON.error != '') {
                      toastr.error(JSON.error);
                      $('input[name="csrf_token"]').val(JSON.csrf_hash);
                  } else {
                      $('.delete-modal').modal('toggle');
                      $('input[name="csrf_token"]').val(JSON.csrf_hash);
                      if(action.indexOf('tasks/delete_task') !== -1) {
                          $('#xin_project_tasks_table').DataTable().ajax.reload(function(){ 
                              toastr.success(JSON.result);
                          }, true);
                      } else {
                          toastr.success(JSON.result);
                          window.location.reload();
                      }
                  }
              }
          });
      });
      // Todo List Logic
      // Toggle Todo Status
      $(document).on("change", ".toggle_todo", function() {
          var todo_id = $(this).data('id');
          var csrf_token = $('input[name="csrf_token"]').val();
          var is_completed = $(this).is(':checked') ? 1 : 0;
          var row_id = $(this).closest('tr').attr('id').replace('todo_id_', '');
          
          $.ajax({
              type: "POST",
              url: main_url + "projects/toggle_todo",
              data: {
                  token: todo_id,
                  is_completed: is_completed,
                  type: 'edit_record',
                  csrf_token: csrf_token
              },
              success: function (JSON) {
                  if (JSON.error != '') {
                      toastr.error(JSON.error);
                      $('input[name="csrf_token"]').val(JSON.csrf_hash);
                  } else {
                      $('input[name="csrf_token"]').val(JSON.csrf_hash);
                      if (is_completed) {
                          $('#todo_text_' + row_id).addClass('text-muted strike');
                      } else {
                          $('#todo_text_' + row_id).removeClass('text-muted strike');
                      }
                      toastr.success(JSON.result);
                  }
              }
          });
      });

      // Delete Todo
      $(document).on("click", ".delete_todo", function(e) {
          e.preventDefault();
          var todo_id = $(this).data('id');
          var csrf_token = $('input[name="csrf_token"]').val();
          var row_id = $(this).closest('tr').attr('id').replace('todo_id_', '');
          
          if (confirm("Are you sure you want to delete this todo?")) {
              $.ajax({
                  type: "POST",
                  url: main_url + "projects/delete_todo",
                  data: {
                      token: todo_id,
                      type: 'delete_record',
                      csrf_token: csrf_token
                  },
                  success: function (JSON) {
                      if (JSON.error != '') {
                          toastr.error(JSON.error);
                          $('input[name="csrf_token"]').val(JSON.csrf_hash);
                      } else {
                          $('input[name="csrf_token"]').val(JSON.csrf_hash);
                          $('#todo_id_' + row_id).fadeOut();
                          toastr.success(JSON.result);
                      }
                  }
              });
          }
      });

      // Add Todo
      $(document).on("submit", "#add_todo_form", function(e) {
          e.preventDefault();
          var obj = $(this);
          $.ajax({
              type: "POST",
              url: obj.attr('action'),
              data: obj.serialize() + "&type=add_record",
              cache: false,
              success: function (JSON) {
                  if (JSON.error != '') {
                      toastr.error(JSON.error);
                      $('input[name="csrf_token"]').val(JSON.csrf_hash);
                  } else {
                      toastr.success(JSON.result);
                      $('input[name="csrf_token"]').val(JSON.csrf_hash);
                      window.location.reload(); 
                  }
              }
          });
      });

      // Edit Todo
      $(document).on("click", ".edit_todo", function(e) {
          e.preventDefault();
          var todo_id = $(this).data('id');
          var row_id = $(this).closest('tr').attr('id').replace('todo_id_', '');
          var old_text = $('#todo_text_' + row_id).text();
          var new_text = prompt("Edit todo:", old_text);
          
          if (new_text != null && new_text != "" && new_text != old_text) {
              var csrf_token = $('input[name="csrf_token"]').val();
              $.ajax({
                  type: "POST",
                  url: main_url + "projects/edit_todo",
                  data: {
                      token: todo_id,
                      todo_text: new_text,
                      type: 'edit_record',
                      csrf_token: csrf_token
                  },
                  success: function (JSON) {
                      if (JSON.error != '') {
                          toastr.error(JSON.error);
                          $('input[name="csrf_token"]').val(JSON.csrf_hash);
                      } else {
                          $('input[name="csrf_token"]').val(JSON.csrf_hash);
                          $('#todo_text_' + row_id).text(new_text);
                          toastr.success(JSON.result);
                      }
                  }
              });
          }
      });
  });
</script>