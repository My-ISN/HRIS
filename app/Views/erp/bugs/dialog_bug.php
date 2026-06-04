<?php
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\ProjectsModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$ProjectsModel = new ProjectsModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<style>
    .bug-modal-dialog {
        max-width: 1120px;
    }
    .bug-modal-dialog .modal-content {
        border: 0;
        border-radius: 10px;
        overflow: hidden;
    }
    .bug-modal-dialog .modal-header {
        border-bottom: 0 !important;
        padding: 26px 30px 14px !important;
    }
    .bug-modal-dialog .modal-title {
        color: #111827 !important;
        font-size: 22px;
        font-weight: 700;
    }
    .bug-modal-dialog .modal-body {
        padding: 0 30px 28px !important;
    }
    .bug-modal-tabs {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0;
        padding: 5px;
        margin-bottom: 24px;
        border: 0 !important;
        border-radius: 8px;
        background: #f6f6f6;
    }
    .bug-modal-tabs .nav-item {
        margin: 0;
    }
    .bug-modal-tabs .nav-link {
        width: 100%;
        border: 0 !important;
        border-radius: 6px !important;
        color: #5f6368 !important;
        text-align: center;
        font-weight: 500 !important;
        padding: 9px 12px !important;
        background: transparent;
    }
    .bug-modal-tabs .nav-link.active {
        color: #111827 !important;
        background: #ffffff !important;
        box-shadow: 0 1px 5px rgba(0, 0, 0, .13);
    }
    .bug-comment-panel {
        height: calc(100vh - 300px);
        min-height: 420px;
        max-height: 720px;
        display: flex;
        flex-direction: column;
    }
    .bug-comments-list {
        flex: 1;
        overflow-y: auto;
        padding: 0 6px 18px 6px;
    }
    .bug-comment-item {
        display: flex;
        gap: 14px;
        margin-bottom: 24px;
    }
    .bug-comment-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        flex: 0 0 auto;
    }
    .bug-comment-content {
        flex: 1;
        min-width: 0;
    }
    .bug-comment-meta {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 10px;
    }
    .bug-comment-name {
        color: #111827;
        font-size: 16px;
        font-weight: 600;
    }
    .bug-comment-date {
        color: #64748b;
        font-size: 14px;
    }
    .bug-comment-text {
        color: #172554;
        font-size: 16px;
        line-height: 1.55;
        white-space: pre-line;
    }
    .bug-comment-actions {
        display: flex;
        gap: 16px;
        margin-left: auto;
    }
    .bug-comment-actions a {
        font-size: 18px;
        line-height: 1;
    }
    .bug-comment-composer {
        display: flex;
        align-items: flex-end;
        gap: 10px;
        padding: 0 0 12px;
    }
    .bug-comment-composer textarea {
        min-height: 100px;
        resize: vertical;
        border-radius: 8px;
        padding: 14px 16px;
        font-size: 16px;
    }
    .bug-comment-send {
        width: 44px;
        height: 44px;
        border: 0;
        border-radius: 8px;
        background: #78d9bd;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
    }
</style>

<div class="modal-dialog modal-xl modal-dialog-scrollable bug-modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header bg-white py-3" style="border-bottom: 1px solid rgba(0,0,0,.06);">
    <h5 class="modal-title font-weight-bold" style="color: #2e3a59;">
        <?php if($field_id > 0): ?>
            <?php echo lang('Bugs.xin_edit_bug');?> - <?php echo esc($bug_info['bug_title']); ?>
        <?php else: ?>
            <?php echo lang('Bugs.xin_report_bug');?>
        <?php endif; ?>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true" style="font-size: 24px;">&times;</span>
    </button>
</div>

<div class="modal-body p-0">
    <div class="col-md-12 p-3">
        <!-- Tab Navigation Bar -->
        <ul class="nav nav-tabs bug-modal-tabs" id="bugTabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="details-tab" data-toggle="tab" href="#details" role="tab" aria-controls="details" aria-selected="true">
                    <?php echo lang('Bugs.xin_details');?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($field_id == 0) ? 'disabled' : '';?>" id="comments-tab" data-toggle="tab" href="#comments" role="tab" aria-controls="comments" aria-selected="false">
                    <?php echo lang('Bugs.xin_comments');?> <?php echo ($field_id > 0) ? '('.count($comments).')' : ''; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($field_id == 0) ? 'disabled' : '';?>" id="attachments-tab" data-toggle="tab" href="#attachments" role="tab" aria-controls="attachments" aria-selected="false">
                    <?php echo lang('Bugs.xin_attachments');?> <?php echo ($field_id > 0) ? '('.count($attachments).')' : ''; ?>
                </a>
            </li>
        </ul>

        <div class="tab-content" id="bugTabsContent" style="padding: 5px 0;">
            <!-- Tab 1: Details -->
            <div class="tab-pane fade show active" id="details" role="tabpanel" aria-labelledby="details-tab">
                <?php
                $can_save = false;
                if ($user_info['user_type'] == 'company') {
                    $can_save = true;
                } else {
                    if ($field_id > 0) {
                        $can_save = in_array('bug3', staff_role_resource());
                    } else {
                        $can_save = in_array('bug2', staff_role_resource());
                    }
                }
                ?>
                <?php $attributes = array('name' => 'add_bug', 'id' => 'edit_bug_modal', 'autocomplete' => 'off');?>
                <?php echo form_open('erp/bugs/add_bug', $attributes);?>
                <input type="hidden" name="type" value="add_record">
                <input type="hidden" name="token" value="<?php echo uencode($field_id);?>">
                
                <div class="row">
                    <?php if($field_id > 0): ?>
                    <!-- Workflow Status Dropdown (Editing Only) -->
                    <div class="col-md-12">
                        <div class="form-group bg-light p-3" style="border-radius: 6px; border: 1px solid rgba(0,0,0,.04);">
                            <label for="status" class="font-weight-bold" style="font-size: 90%; color: #2e3a59;">Workflow Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-control" data-plugin="select_hrm">
                                <?php foreach($statuses as $st): ?>
                                    <option value="<?php echo $st['status_id'];?>" <?php if(isset($bug_info) && $bug_info['status']==$st['status_id']) echo 'selected';?>><?php echo $st['status_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="project_id" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_project');?> <span class="text-danger">*</span></label>
                            <select name="project_id" id="modal_project_id" class="form-control" data-plugin="select_hrm">
                                <option value=""><?php echo lang('Bugs.xin_choose_project');?></option>
                                <?php foreach($projects as $project):?>
                                    <option value="<?php echo $project['project_id'];?>" <?php if(isset($bug_info) && $bug_info['project_id']==$project['project_id']) echo 'selected';?>><?php echo $project['title'];?></option>
                                <?php endforeach;?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="milestone_id" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_milestone');?></label>
                            <select name="milestone_id" id="modal_milestone_id" class="form-control" data-plugin="select_hrm">
                                <option value="0"><?php echo lang('Bugs.xin_no_milestone');?></option>
                                <?php if(isset($bug_info) && isset($milestones)):
                                    foreach($milestones as $milestone):?>
                                        <option value="<?php echo $milestone['milestone_id'];?>" <?php if($bug_info['milestone_id']==$milestone['milestone_id']) echo 'selected';?>><?php echo $milestone['milestone_title'];?></option>
                                    <?php endforeach;
                                endif;?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="bug_title" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_bug_title');?> <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="<?php echo lang('Bugs.xin_bug_title');?>" name="bug_title" type="text" value="<?php echo isset($bug_info) ? esc($bug_info['bug_title']) : '';?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="priority" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_priority');?> <span class="text-danger">*</span></label>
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
                            <label for="severity" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_severity');?> <span class="text-danger">*</span></label>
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
                            <label for="assigned_to" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_assigned_to');?></label>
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
                            <label for="description" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Main.xin_description');?></label>
                            <textarea class="form-control" name="description" rows="3"><?php echo isset($bug_info) ? esc($bug_info['description']) : '';?></textarea>
                        </div>
                    </div>
                    <div class="col-md-12">
                         <div class="form-group">
                            <label for="steps_to_reproduce" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_steps_to_reproduce');?></label>
                            <textarea class="form-control" name="steps_to_reproduce" rows="3"><?php echo isset($bug_info) ? esc($bug_info['steps_to_reproduce']) : '';?></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="expected_behavior" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_expected_behavior');?></label>
                            <textarea class="form-control" name="expected_behavior" rows="2"><?php echo isset($bug_info) ? esc($bug_info['expected_behavior']) : '';?></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="actual_behavior" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_actual_behavior');?></label>
                            <textarea class="form-control" name="actual_behavior" rows="2"><?php echo isset($bug_info) ? esc($bug_info['actual_behavior']) : '';?></textarea>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="environment" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;"><?php echo lang('Bugs.xin_environment');?></label>
                            <input class="form-control" placeholder="e.g. Chrome 120, Windows 11" name="environment" type="text" value="<?php echo isset($bug_info) ? esc($bug_info['environment']) : '';?>">
                        </div>
                    </div>
                </div>

                <div class="modal-footer px-0 pb-0 bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
                    <button type="button" class="btn btn-light" data-dismiss="modal"><?php echo lang('Main.xin_close');?></button>
                    <?php if ($can_save) { ?>
                    <button type="submit" class="btn btn-primary"><?php echo lang('Main.xin_save');?></button>
                    <?php } ?>
                </div>
                <?php echo form_close(); ?>
            </div>
            
            <!-- Tab 2: Comments (Real-time Timeline Feed) -->
            <div class="tab-pane fade" id="comments" role="tabpanel" aria-labelledby="comments-tab">
                <?php if($field_id > 0): ?>
                <div class="bug-comment-panel">
                    <div class="bug-comments-list" id="comments_feed_list">
                        <?php if(count($comments) == 0): ?>
                            <div class="text-center py-5 text-muted empty-comments" style="font-size: 95%;">
                                No comments yet.
                            </div>
                        <?php else: ?>
                            <?php foreach($comments as $cmt): 
                                $photo = ($cmt['profile_photo'] != '') ? base_url() . '/uploads/users/thumb/' . $cmt['profile_photo'] : base_url() . '/uploads/users/default_avatar.jpg';
                                $name = $cmt['first_name'] . ' ' . $cmt['last_name'];
                                $formatted_time = date('d/m/Y', strtotime($cmt['created_at']));
                            ?>
                                <div class="bug-comment-item comment-item" id="comment-<?php echo $cmt['comment_id']; ?>">
                                    <img src="<?php echo $photo; ?>" class="bug-comment-avatar" alt="<?php echo esc($name); ?>">
                                    <div class="bug-comment-content">
                                        <div class="bug-comment-meta">
                                            <span class="bug-comment-name"><?php echo esc($name); ?></span>
                                            <span class="bug-comment-date"><?php echo $formatted_time; ?></span>
                                            <?php if($usession['sup_user_id'] == $cmt['user_id'] || $user_info['user_type'] == 'company'): ?>
                                                <span class="bug-comment-actions">
                                                    <a href="#" class="text-warning" onclick="event.preventDefault();" title="Edit"><i class="feather icon-edit-2"></i></a>
                                                    <a href="#" class="text-danger delete-comment-btn" data-comment_id="<?php echo uencode($cmt['comment_id']); ?>" onclick="event.preventDefault(); deleteComment(this);" title="Delete"><i class="feather icon-trash-2"></i></a>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="bug-comment-text"><?php echo esc($cmt['comment']); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php $cmt_attr = array('name' => 'add_comment_form', 'id' => 'add_comment_form', 'autocomplete' => 'off');?>
                    <?php echo form_open('erp/bugs/add_comment', $cmt_attr); ?>
                    <input type="hidden" name="bug_id" value="<?php echo uencode($field_id); ?>">
                    <div class="bug-comment-composer">
                        <textarea class="form-control" name="comment" id="comment_text" rows="3" placeholder="Add a comment..." required></textarea>
                        <button type="submit" class="bug-comment-send" title="Post Comment">
                            <i class="feather icon-send"></i>
                        </button>
                    </div>
                    <?php echo form_close(); ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Tab 3: Attachments -->
            <div class="tab-pane fade" id="attachments" role="tabpanel" aria-labelledby="attachments-tab">
                <?php if($field_id > 0): ?>
                <!-- Upload Attachment Form -->
                <?php $att_attr = array('name' => 'add_attachment_form', 'id' => 'add_attachment_form', 'enctype' => 'multipart/form-data', 'autocomplete' => 'off');?>
                <?php echo form_open('erp/bugs/add_attachment', $att_attr);?>
                <input type="hidden" name="bug_id" value="<?php echo uencode($field_id); ?>">
                <div class="bg-light p-3 mb-4 d-flex flex-column" style="border-radius: 6px; border: 1px solid rgba(0,0,0,.04);">
                    <div class="form-group mb-2">
                        <label class="font-weight-bold" style="font-size: 85%; color: #4e5d78;">Choose File</label>
                        <input type="file" class="form-control-file" name="attachment_file" id="attachment_file" required style="font-size: 85%;">
                    </div>
                    <div class="text-right mt-1">
                        <button type="submit" class="btn btn-sm btn-primary px-3" style="border-radius: 4px;"><i class="feather icon-upload mr-1"></i>Upload Attachment</button>
                    </div>
                </div>
                <?php echo form_close(); ?>

                <!-- Attachments Table -->
                <div class="attachments-container" style="max-height: 380px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-bordered mb-0">
                        <thead>
                            <tr>
                                <th>File Name</th>
                                <th width="100">Size</th>
                                <th width="110" class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="attachments_feed_list">
                            <?php if(count($attachments) == 0): ?>
                                <tr class="empty-attachments text-center">
                                    <td colspan="3" class="text-muted py-4" style="font-size: 90%;">
                                        <i class="feather icon-paperclip mb-2" style="font-size: 26px; display: block;"></i>
                                        No files attached yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($attachments as $att): 
                                    $file_url = base_url() . '/uploads/bug_files/' . $att['attachment_file'];
                                ?>
                                    <tr id="attachment-<?php echo $att['attachment_id']; ?>">
                                        <td>
                                            <a href="<?php echo $file_url; ?>" target="_blank" class="font-weight-bold" style="font-size: 88%; color: #2e3a59;"><i class="feather icon-file mr-2 text-primary" style="font-size: 15px;"></i><?php echo esc($att['file_name']); ?></a>
                                        </td>
                                        <td class="text-muted" style="font-size: 82%;"><?php echo $att['file_size']; ?></td>
                                        <td class="text-right">
                                            <a href="<?php echo $file_url; ?>" download class="btn btn-sm btn-light-primary mr-1" title="Download"><i class="feather icon-download"></i></a>
                                            <?php if($usession['sup_user_id'] == $att['user_id'] || $user_info['user_type'] == 'company'): ?>
                                                <button type="button" class="btn btn-sm btn-light-danger" data-attachment_id="<?php echo uencode($att['attachment_id']); ?>" onclick="deleteAttachment(this);" title="Delete"><i class="feather icon-trash-2"></i></button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</div>
</div>

<script type="text/javascript">
$(document).ready(function(){
    $('[data-plugin="select_hrm"]').select2({ width:'100%' });
    
    // Dynamic Milestone Loading for Modal
    $(document).off('change', '#modal_project_id').on('change', '#modal_project_id', function() {
        var project_id = $(this).val();
        if (project_id != '') {
            $.ajax({
                url: main_url + "bugs/get_milestones",
                type: "GET",
                data: 'project_id=' + project_id,
                success: function(response) {
                    $("#modal_milestone_id").html(response);
                }
            });
        } else {
            $("#modal_milestone_id").html('<option value="0">No Milestone</option>');
        }
    });

    // Details Edit Form Submission via AJAX
    $("#edit_bug_modal").submit(function(e){
        e.preventDefault();
        var obj = $(this);
        $.ajax({
            type: "POST",
            url: e.target.action,
            data: obj.serialize(),
            cache: false,
            success: function (JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                } else {
                    toastr.success(JSON.result);
                    if (JSON.csrf_hash) {
                        $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                    }
                    $('.view-modal-data').modal('hide');
                    load_kanban_board(); // Reload boards instantly!
                }
            }
        });
    });

    // Add Comment AJAX Submission
    $("#add_comment_form").submit(function(e){
        e.preventDefault();
        var obj = $(this);
        $.ajax({
            type: "POST",
            url: e.target.action,
            data: obj.serialize(),
            cache: false,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                } else {
                    toastr.success("Comment posted successfully!");
                    if (JSON.csrf_hash) {
                        $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                    }
                    $("#comment_text").val(''); // Reset comment textarea
                    $(".empty-comments").remove(); // Remove empty state if any
                    $("#comments_feed_list").prepend(JSON.html); // Append comment at the top!
                    if (typeof feather !== 'undefined') {
                        feather.replace();
                    }
                    
                    // Increment comments count badge in active tab
                    var commentsCount = parseInt($("#comments_feed_list .comment-item").length);
                    $("#comments-tab").text("<?php echo lang('Bugs.xin_comments');?> (" + commentsCount + ")");
                    load_kanban_board(); // Reload cards to update the comments badge count!
                }
            }
        });
    });

    // Add Attachment Form Submission via AJAX (with File Upload)
    $("#add_attachment_form").submit(function(e){
        e.preventDefault();
        var formData = new FormData(this);
        $.ajax({
            type: "POST",
            url: e.target.action,
            data: formData,
            contentType: false,
            processData: false,
            cache: false,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                } else {
                    toastr.success("File uploaded successfully!");
                    if (JSON.csrf_hash) {
                        $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                    }
                    $("#attachment_file").val(''); // Reset file input
                    $(".empty-attachments").remove(); // Remove empty state if any
                    $("#attachments_feed_list").prepend(JSON.html); // Append attachment row
                    
                    var attachmentsCount = parseInt($("#attachments_feed_list tr").not(".empty-attachments").length);
                    $("#attachments-tab").text("<?php echo lang('Bugs.xin_attachments');?> (" + attachmentsCount + ")");
                }
            }
        });
    });
});

// Delete Comment via AJAX
function deleteComment(element) {
    var cmt_id = $(element).data('comment_id');
    var comment_row = $(element).closest('.comment-item');
    if (confirm("Are you sure you want to delete this comment?")) {
        $.ajax({
            type: "POST",
            url: main_url + "bugs/delete_comment",
            data: { 
                comment_id: cmt_id,
                <?php echo csrf_token(); ?>: $('input[name="<?php echo csrf_token(); ?>"]').val()
            },
            cache: false,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                } else {
                    toastr.success("Comment deleted.");
                    if (JSON.csrf_hash) {
                        $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                    }
                    comment_row.slideUp(200, function(){
                        comment_row.remove();
                        var commentsCount = parseInt($("#comments_feed_list .comment-item").length);
                        $("#comments-tab").text("<?php echo lang('Bugs.xin_comments');?> (" + commentsCount + ")");
                        if (commentsCount == 0) {
                            $("#comments_feed_list").html('<div class="text-center py-4 text-muted empty-comments" style="font-size: 90%;"><i class="feather icon-message-circle mb-2" style="font-size: 28px; display: block;"></i>No comments posted yet. Be the first to write!</div>');
                        }
                        load_kanban_board();
                    });
                }
            }
        });
    }
}

// Delete Attachment via AJAX
function deleteAttachment(element) {
    var att_id = $(element).data('attachment_id');
    var row = $(element).closest('tr');
    if (confirm("Are you sure you want to delete this attachment?")) {
        $.ajax({
            type: "POST",
            url: main_url + "bugs/delete_attachment",
            data: { 
                attachment_id: att_id,
                <?php echo csrf_token(); ?>: $('input[name="<?php echo csrf_token(); ?>"]').val()
            },
            cache: false,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                } else {
                    toastr.success("Attachment removed.");
                    if (JSON.csrf_hash) {
                        $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                    }
                    row.slideUp(200, function(){
                        row.remove();
                        var attachmentsCount = parseInt($("#attachments_feed_list tr").not(".empty-attachments").length);
                        $("#attachments-tab").text("<?php echo lang('Bugs.xin_attachments');?> (" + attachmentsCount + ")");
                        if (attachmentsCount == 0) {
                            $("#attachments_feed_list").html('<tr class="empty-attachments text-center"><td colspan="3" class="text-muted py-4" style="font-size: 90%;"><i class="feather icon-paperclip mb-2" style="font-size: 26px; display: block;"></i>No files attached yet.</td></tr>');
                        }
                    });
                }
            }
        });
    }
}
</script>
