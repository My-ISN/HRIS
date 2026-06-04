<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\BugstatusModel;
use App\Models\BugsModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$BugstatusModel = new BugstatusModel();
$BugsModel = new BugsModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

// Calculations for header cards
$total_statuses = $BugstatusModel->where('company_id', $company_id)->countAllResults();
$total_bugs = $BugsModel->where('company_id', $company_id)->countAllResults();

$first_status = $BugstatusModel->where('company_id', $company_id)->orderBy('status_id', 'ASC')->first();
$default_status = $first_status ? $first_status['status_name'] : 'None';

$avg_bugs = ($total_statuses > 0) ? round($total_bugs / $total_statuses, 1) : 0;
?>

<style>
/* Stat Cards Styles */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }
</style>

<!-- Statistics Overview Cards -->
<div class="row mb-3">
    <div class="col-xl col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Statuses</div>
            <div class="exp-stat-value text-secondary"><?php echo $total_statuses;?></div>
            <div class="exp-stat-sub">Active columns</div>
        </div>
    </div>
    <div class="col-xl col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Bugs</div>
            <div class="exp-stat-value text-success"><?php echo $total_bugs;?></div>
            <div class="exp-stat-sub">Across all stages</div>
        </div>
    </div>
    <div class="col-xl col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Default Status</div>
            <div class="exp-stat-value text-primary"><?php echo esc($default_status);?></div>
            <div class="exp-stat-sub">Initial queue stage</div>
        </div>
    </div>
    <div class="col-xl col-md-6 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Avg Bugs/Status</div>
            <div class="exp-stat-value text-warning"><?php echo $avg_bugs;?></div>
            <div class="exp-stat-sub">Column distribution</div>
        </div>
    </div>
</div>

<!-- Inline Add/Edit Form Collapsible -->
<div id="accordion">
    <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
        <div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06);">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
                <h5 class="m-0 font-weight-bold" id="form_title" style="color: #2e3a59;"><i class="feather icon-plus mr-2 text-primary"></i>Add Bug Status</h5>
                <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0" onclick="resetStatusForm();">
                    <i class="feather icon-minus mr-1"></i> <?php echo lang('Main.xin_hide');?>
                </a>
            </div>
            <?php $attributes = array('name' => 'add_bug_status', 'id' => 'add_bug_status_form', 'autocomplete' => 'off');?>
            <?php echo form_open('erp/bugs/add_bug_status', $attributes);?>
            <input type="hidden" name="type" value="add_record">
            <input type="hidden" name="token" id="status_token" value="<?php echo uencode(0);?>">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="status_name" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Status Name <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="e.g. New, In Progress, Testing" name="status_name" id="status_name" type="text" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="status_color" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Status Color Dot <span class="text-danger">*</span></label>
                            <div class="d-flex align-items-center">
                                <input type="color" class="form-control mr-3" name="status_color" id="status_color" value="#1890ff" style="width: 60px; height: 38px; padding: 2px; cursor: pointer; border-radius: 4px;">
                                <small class="text-muted">Choose a bright, harmonious color for the Kanban board columns.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
                <button type="button" class="btn btn-light mr-1" data-toggle="collapse" href="#add_form" aria-expanded="false" onclick="resetStatusForm();">
                    <?php echo lang('Main.xin_reset');?>
                </button>
                <button type="submit" class="btn btn-primary" id="form_submit_btn">
                    <?php echo lang('Main.xin_save');?>
                </button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- Workflow List Panel -->
<div class="card" style="border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,.04);">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-settings mr-2 text-primary"></i>Bug Workflow Status</h5>
        <?php if ($user_info['user_type'] == 'company' || in_array('bug2', staff_role_resource())) { ?>
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-success btn-sm m-0" style="border-radius: 6px; background-color: #28a745; border-color: #28a745;">
            <i class="feather icon-plus mr-1"></i> Add Status
        </a>
        <?php } ?>
    </div>
    <div class="card-body">
        <div class="box-datatable table-responsive">
            <table class="datatables-demo table table-striped table-bordered" id="status_table">
                <thead>
                    <tr>
                        <th width="80">Order</th>
                        <th>Status Name</th>
                        <th>Bugs Count</th>
                        <th>Created At</th>
                        <th width="100"><?php echo lang('Main.xin_action');?></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<script type="text/javascript" src="<?= base_url() . '/module_scripts/bugs.js'; ?>"></script>
