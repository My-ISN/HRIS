<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$LanguageModel = new LanguageModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<style>
/* Stat Cards Styles */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

/* Search bar */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar input { flex:1; min-width:180px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.budget-searchbar input:focus { border-color:#6366f1; }
</style>

<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Bugs
      </h4>
      <?php if ($user_info['user_type'] == 'company' || in_array('bug2', staff_role_resource())) { ?>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> <?php echo lang('Bugs.xin_report_bug');?>
      </a>
      <?php } ?>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards -->
<div class="row mb-3">
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Bugs</div>
            <div class="exp-stat-value text-primary" id="total_bugs_count">0</div>
            <div class="exp-stat-sub">All reports</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">New</div>
            <div class="exp-stat-value" style="color: #ff4d4f;" id="new_bugs_count">0</div>
            <div class="exp-stat-sub">Recent / Unassigned</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">In Progress</div>
            <div class="exp-stat-value" style="color: #ffa940;" id="in_progress_bugs_count">0</div>
            <div class="exp-stat-sub">Being resolved</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Testing</div>
            <div class="exp-stat-value" style="color: #1890ff;" id="testing_bugs_count">0</div>
            <div class="exp-stat-sub">Under verification</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Critical Bugs</div>
            <div class="exp-stat-value" style="color: #ea3838;" id="critical_bugs_count">0</div>
            <div class="exp-stat-sub">High urgency</div>
        </div>
    </div>
</div>


<!-- Inline Add Form Collapsible -->
<div id="accordion">
    <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
        <div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06);">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
                <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-alert-circle mr-2 text-primary"></i><?php echo lang('Bugs.xin_report_bug');?></h5>
                <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0">
                    <i class="feather icon-minus mr-1"></i> <?php echo lang('Main.xin_hide');?>
                </a>
            </div>
            <?php $attributes = array('name' => 'add_bug', 'id' => 'add_bug_inline', 'autocomplete' => 'off');?>
            <?php echo form_open('erp/bugs/add_bug', $attributes);?>
            <input type="hidden" name="type" value="add_record">
            <input type="hidden" name="token" value="<?php echo uencode(0);?>">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="project_id" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_project');?> <span class="text-danger">*</span></label>
                            <select name="project_id" id="project_id" class="form-control" data-plugin="select_hrm">
                                <option value=""><?php echo lang('Bugs.xin_choose_project');?></option>
                                <?php foreach($projects as $project):?>
                                    <option value="<?php echo $project['project_id'];?>"><?php echo $project['title'];?></option>
                                <?php endforeach;?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="milestone_id" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_milestone');?></label>
                            <select name="milestone_id" id="milestone_id" class="form-control" data-plugin="select_hrm">
                                <option value="0"><?php echo lang('Bugs.xin_no_milestone');?></option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="bug_title" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_bug_title');?> <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="<?php echo lang('Bugs.xin_bug_title');?>" name="bug_title" type="text" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="priority" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_priority');?> <span class="text-danger">*</span></label>
                            <select name="priority" class="form-control" data-plugin="select_hrm">
                                <option value="1">Low</option>
                                <option value="2" selected>Medium</option>
                                <option value="3">High</option>
                                <option value="4">Critical</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="severity" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_severity');?> <span class="text-danger">*</span></label>
                            <select name="severity" class="form-control" data-plugin="select_hrm">
                                <option value="1">Minor</option>
                                <option value="2" selected>Major</option>
                                <option value="3">Critical</option>
                                <option value="4">Blocker</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="assigned_to" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_assigned_to');?></label>
                            <select multiple name="assigned_to[]" class="form-control" data-plugin="select_hrm" data-placeholder="Assignees">
                                <?php foreach($staff as $s):?>
                                    <option value="<?php echo $s['user_id'];?>"><?php echo $s['first_name'].' '.$s['last_name'];?></option>
                                <?php endforeach;?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="description" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Main.xin_description');?></label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Explain the bug details..."></textarea>
                        </div>
                    </div>
                    <div class="col-md-12">
                         <div class="form-group">
                            <label for="steps_to_reproduce" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_steps_to_reproduce');?></label>
                            <textarea class="form-control" name="steps_to_reproduce" rows="3" placeholder="1. Step one&#10;2. Step two&#10;3. Step three"></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="expected_behavior" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_expected_behavior');?></label>
                            <textarea class="form-control" name="expected_behavior" rows="2" placeholder="What should happen..."></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="actual_behavior" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_actual_behavior');?></label>
                            <textarea class="form-control" name="actual_behavior" rows="2" placeholder="What actually happens..."></textarea>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="environment" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_environment');?></label>
                            <input class="form-control" placeholder="Browser, OS, device details (e.g. Chrome 120, Windows 11)" name="environment" type="text">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
                <button type="reset" class="btn btn-light mr-1" data-toggle="collapse" href="#add_form" aria-expanded="false">
                    <?php echo lang('Main.xin_reset');?>
                </button>
                <button type="submit" class="btn btn-primary">
                    <?php echo lang('Main.xin_save');?>
                </button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="budget-searchbar">
      <input type="text" id="search_bugs" placeholder="Search bugs..." />
      <button class="btn btn-primary btn-sm" id="btn_search_board" style="border-radius:8px;">
        <i data-feather="search" style="width:13px;height:13px;margin-right:4px;"></i>Search
      </button>
      <div style="width:200px;">
        <select id="filter_project" class="form-control" style="border-radius:8px;font-size:13px;">
          <option value="">All Projects</option>
          <?php foreach($projects as $project):?>
              <option value="<?php echo $project['project_id'];?>"><?php echo esc($project['title']);?></option>
          <?php endforeach;?>
        </select>
      </div>
    </div>
  </div>
</div>

<!-- Kanban Board Container -->
<div id="kanban_board_container">
    <div class="text-center py-5">
        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
            <span class="sr-only">Loading...</span>
        </div>
        <p class="text-muted mt-2">Loading Kanban Board...</p>
    </div>
</div>

<script type="text/javascript" src="<?= base_url() . '/module_scripts/bugs.js'; ?>"></script>
