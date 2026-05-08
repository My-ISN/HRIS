<?php
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\ProjectsModel;
use App\Models\ProjectmilestonesModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$ProjectsModel = new ProjectsModel();
$ProjectmilestonesModel = new ProjectmilestonesModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

if(isset($_GET['data']) && $_GET['data']=='bug'){
?>

<div class="modal-header">
    <h5 class="modal-title">
        <?php if($field_id > 0): ?>
            <?php echo lang('Bugs.xin_edit_bug');?>
        <?php else: ?>
            <?php echo lang('Bugs.xin_report_bug');?>
        <?php endif; ?>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true">×</span>
    </button>
</div>

<?php $attributes = array('name' => 'add_bug', 'id' => 'edit_bug_modal', 'autocomplete' => 'off');?>
<?php echo form_open('erp/bugs/add_bug', $attributes);?>
<input type="hidden" name="type" value="add_record">
<input type="hidden" name="token" value="<?php echo uencode($field_id);?>">

<div class="modal-body">
    <div class="row">
        <div class="col-md-12">
            <ul class="nav nav-tabs mb-3" id="bugTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="details-tab" data-toggle="tab" href="#details" role="tab" aria-controls="details" aria-selected="true">
                        <i class="feather icon-info mr-1"></i> <?php echo lang('Bugs.xin_details');?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($field_id == 0) ? 'disabled' : '';?>" id="comments-tab" data-toggle="tab" href="#comments" role="tab" aria-controls="comments" aria-selected="false">
                        <i class="feather icon-message-square mr-1"></i> <?php echo lang('Bugs.xin_comments');?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($field_id == 0) ? 'disabled' : '';?>" id="attachments-tab" data-toggle="tab" href="#attachments" role="tab" aria-controls="attachments" aria-selected="false">
                        <i class="feather icon-paperclip mr-1"></i> <?php echo lang('Bugs.xin_attachments');?>
                    </a>
                </li>
            </ul>
            <div class="tab-content" id="bugTabsContent">
                <!-- Tab Details -->
                <div class="tab-pane fade show active" id="details" role="tabpanel" aria-labelledby="details-tab">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="project_id"><?php echo lang('Bugs.xin_project');?> <span class="text-danger">*</span></label>
                                <select name="project_id" id="project_id" class="form-control" data-plugin="select_hrm">
                                    <option value=""><?php echo lang('Bugs.xin_choose_project');?></option>
                                    <?php foreach($projects as $project):?>
                                        <option value="<?php echo $project['project_id'];?>" <?php if(isset($bug_info) && $bug_info['project_id']==$project['project_id']) echo 'selected';?>><?php echo $project['title'];?></option>
                                    <?php endforeach;?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="milestone_id"><?php echo lang('Bugs.xin_milestone');?></label>
                                <select name="milestone_id" id="milestone_id" class="form-control" data-plugin="select_hrm">
                                    <option value="0"><?php echo lang('Bugs.xin_no_milestone');?></option>
                                    <?php if(isset($bug_info)):
                                        $milestones = $ProjectmilestonesModel->where('project_id', $bug_info['project_id'])->findAll();
                                        foreach($milestones as $milestone):?>
                                            <option value="<?php echo $milestone['milestone_id'];?>" <?php if($bug_info['milestone_id']==$milestone['milestone_id']) echo 'selected';?>><?php echo $milestone['milestone_title'];?></option>
                                        <?php endforeach;
                                    endif;?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="bug_title"><?php echo lang('Bugs.xin_bug_title');?> <span class="text-danger">*</span></label>
                                <input class="form-control" placeholder="<?php echo lang('Bugs.xin_bug_title');?>" name="bug_title" type="text" value="<?php echo isset($bug_info) ? $bug_info['bug_title'] : '';?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="priority"><?php echo lang('Bugs.xin_priority');?> <span class="text-danger">*</span></label>
                                <select name="priority" class="form-control" data-plugin="select_hrm">
                                    <option value="1" <?php if(isset($bug_info) && $bug_info['priority']==1) echo 'selected';?>>Low</option>
                                    <option value="2" <?php if(isset($bug_info) && $bug_info['priority']==2) echo 'selected';?>>Medium</option>
                                    <option value="3" <?php if(isset($bug_info) && $bug_info['priority']==3) echo 'selected';?>>High</option>
                                    <option value="4" <?php if(isset($bug_info) && $bug_info['priority']==4) echo 'selected';?>>Critical</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="severity"><?php echo lang('Bugs.xin_severity');?> <span class="text-danger">*</span></label>
                                <select name="severity" class="form-control" data-plugin="select_hrm">
                                    <option value="1" <?php if(isset($bug_info) && $bug_info['severity']==1) echo 'selected';?>>Minor</option>
                                    <option value="2" <?php if(isset($bug_info) && $bug_info['severity']==2) echo 'selected';?>>Major</option>
                                    <option value="3" <?php if(isset($bug_info) && $bug_info['severity']==3) echo 'selected';?>>Critical</option>
                                    <option value="4" <?php if(isset($bug_info) && $bug_info['severity']==4) echo 'selected';?>>Blocker</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="assigned_to"><?php echo lang('Bugs.xin_assigned_to');?></label>
                                <select multiple name="assigned_to[]" class="form-control" data-plugin="select_hrm">
                                    <?php 
                                    $assigned = isset($bug_info) ? explode(',', $bug_info['assigned_to']) : [];
                                    foreach($staff as $s):?>
                                        <option value="<?php echo $s['user_id'];?>" <?php if(in_array($s['user_id'], $assigned)) echo 'selected';?>><?php echo $s['first_name'].' '.$s['last_name'];?></option>
                                    <?php endforeach;?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="description"><?php echo lang('Main.xin_description');?></label>
                                <textarea class="form-control editor" name="description" rows="3"><?php echo isset($bug_info) ? $bug_info['description'] : '';?></textarea>
                            </div>
                        </div>
                        <div class="col-md-12">
                             <div class="form-group">
                                <label for="steps_to_reproduce"><?php echo lang('Bugs.xin_steps_to_reproduce');?></label>
                                <textarea class="form-control" name="steps_to_reproduce" rows="3"><?php echo isset($bug_info) ? $bug_info['steps_to_reproduce'] : '';?></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="expected_behavior"><?php echo lang('Bugs.xin_expected_behavior');?></label>
                                <textarea class="form-control" name="expected_behavior" rows="2"><?php echo isset($bug_info) ? $bug_info['expected_behavior'] : '';?></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="actual_behavior"><?php echo lang('Bugs.xin_actual_behavior');?></label>
                                <textarea class="form-control" name="actual_behavior" rows="2"><?php echo isset($bug_info) ? $bug_info['actual_behavior'] : '';?></textarea>
                            </div>
                        </div>
                         <div class="col-md-12">
                            <div class="form-group">
                                <label for="environment"><?php echo lang('Bugs.xin_environment');?></label>
                                <input class="form-control" placeholder="e.g. Chrome 120, Windows 11" name="environment" type="text" value="<?php echo isset($bug_info) ? $bug_info['environment'] : '';?>">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tab Comments -->
                <div class="tab-pane fade" id="comments" role="tabpanel" aria-labelledby="comments-tab">
                    <div class="text-center p-4">
                        <p class="text-muted">Komentar akan tersedia setelah bug dilaporkan.</p>
                    </div>
                </div>
                
                <!-- Tab Attachments -->
                <div class="tab-pane fade" id="attachments" role="tabpanel" aria-labelledby="attachments-tab">
                    <div class="text-center p-4">
                        <p class="text-muted">Lampiran akan tersedia setelah bug dilaporkan.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal"><?php echo lang('Main.xin_close');?></button>
    <button type="submit" class="btn btn-primary"><?php echo lang('Main.xin_save');?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
$(document).ready(function(){
    $('[data-plugin="select_hrm"]').select2({ width:'100%' });
    
    // Ajax Form Submission
    $("#edit_bug_modal").submit(function(e){
        e.preventDefault();
        var obj = $(this), action = obj.attr('name');
        $.ajax({
            type: "POST",
            url: e.target.action,
            data: obj.serialize(),
            cache: false,
            success: function (JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                    $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                } else {
                    toastr.success(JSON.result);
                    $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                    $('.view-modal-data').modal('hide');
                    xin_table.ajax.reload(function(){ 
                        toastr.success(JSON.result);
                    }, true);
                    Ladda.stopAll();
                }
            }
        });
    });
});
</script>
<?php } ?>
