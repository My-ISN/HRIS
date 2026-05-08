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

<div id="accordion">
    <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
        <div class="card mb-2">
            <div class="card-header">
                <h5><?php echo lang('Bugs.xin_report_bug');?></h5>
                <div class="card-header-right">
                    <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">
                        <i class="feather icon-minus"></i> <?php echo lang('Main.xin_hide');?>
                    </a>
                </div>
            </div>
            <?php $attributes = array('name' => 'add_bug', 'id' => 'add_bug_inline', 'autocomplete' => 'off');?>
            <?php echo form_open('erp/bugs/add_bug', $attributes);?>
            <input type="hidden" name="type" value="add_record">
            <input type="hidden" name="token" value="<?php echo uencode(0);?>">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="project_id"><?php echo lang('Bugs.xin_project');?> <span class="text-danger">*</span></label>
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
                            <label for="milestone_id"><?php echo lang('Bugs.xin_milestone');?></label>
                            <select name="milestone_id" id="milestone_id" class="form-control" data-plugin="select_hrm">
                                <option value="0"><?php echo lang('Bugs.xin_no_milestone');?></option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="bug_title"><?php echo lang('Bugs.xin_bug_title');?> <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="<?php echo lang('Bugs.xin_bug_title');?>" name="bug_title" type="text">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="priority"><?php echo lang('Bugs.xin_priority');?> <span class="text-danger">*</span></label>
                            <select name="priority" class="form-control" data-plugin="select_hrm">
                                <option value="1">Low</option>
                                <option value="2">Medium</option>
                                <option value="3">High</option>
                                <option value="4">Critical</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="severity"><?php echo lang('Bugs.xin_severity');?> <span class="text-danger">*</span></label>
                            <select name="severity" class="form-control" data-plugin="select_hrm">
                                <option value="1">Minor</option>
                                <option value="2">Major</option>
                                <option value="3">Critical</option>
                                <option value="4">Blocker</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="assigned_to"><?php echo lang('Bugs.xin_assigned_to');?></label>
                            <select multiple name="assigned_to[]" class="form-control" data-plugin="select_hrm">
                                <?php foreach($staff as $s):?>
                                    <option value="<?php echo $s['user_id'];?>"><?php echo $s['first_name'].' '.$s['last_name'];?></option>
                                <?php endforeach;?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="description"><?php echo lang('Main.xin_description');?></label>
                            <textarea class="form-control editor" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="col-md-12">
                         <div class="form-group">
                            <label for="steps_to_reproduce"><?php echo lang('Bugs.xin_steps_to_reproduce');?></label>
                            <textarea class="form-control" name="steps_to_reproduce" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="expected_behavior"><?php echo lang('Bugs.xin_expected_behavior');?></label>
                            <textarea class="form-control" name="expected_behavior" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="actual_behavior"><?php echo lang('Bugs.xin_actual_behavior');?></label>
                            <textarea class="form-control" name="actual_behavior" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="environment"><?php echo lang('Bugs.xin_environment');?></label>
                            <input class="form-control" placeholder="e.g. Chrome 120, Windows 11" name="environment" type="text">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right">
                <button type="reset" class="btn btn-light" data-toggle="collapse" href="#add_form" aria-expanded="false">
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

<div class="card user-profile-list">
    <div class="card-header">
        <h5><?php echo lang('Bugs.xin_all_bugs');?></h5>
        <div class="card-header-right">
            <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0">
                <i data-feather="plus"></i> <?php echo lang('Bugs.xin_report_bug');?>
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="box-datatable table-responsive">
            <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                    <tr>
                        <th><?php echo lang('Bugs.xin_bug_title');?></th>
                        <th><?php echo lang('Bugs.xin_project');?></th>
                        <th><?php echo lang('Bugs.xin_priority');?></th>
                        <th><?php echo lang('Bugs.xin_severity');?></th>
                        <th><?php echo lang('Main.dashboard_xin_status');?></th>
                        <th><?php echo lang('Main.xin_created_at');?></th>
                        <th width="100"><?php echo lang('Main.xin_action');?></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
<script type="text/javascript" src="<?= base_url() . '/module_scripts/bugs.js'; ?>"></script>
