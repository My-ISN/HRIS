  <?php 
  use App\Models\SystemModel;
  use App\Models\RolesModel;
  use App\Models\UsersModel;
  use App\Models\AssetsModel;
  use App\Models\ConstantsModel;

  $session = \Config\Services::session();
  $usession = $session->get('sup_username');

  $UsersModel = new UsersModel();
  $RolesModel = new RolesModel();		
  $ConstantsModel = new ConstantsModel();

  $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
  if($user_info['user_type'] == 'staff'){
    $staff_info = $UsersModel->where('company_id', $user_info['company_id'])->where('user_id!=', $usession['sup_user_id'])->where('user_type','staff')->findAll();
  } else {
    $staff_info = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type','staff')->findAll();
  }
  ?>

  <?php if(in_array('complaint2',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
  <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
    <?php $attributes = array('name' => 'add_complaint', 'id' => 'xin-form', 'autocomplete' => 'off');?>
    <?php 
      // [FIX] ADDED 'type' => 'add_record' HERE. 
      // Without this, the controller rejects the form!
      $hidden = array('user_id' => 1, 'type' => 'add_record');
    ?>
    <?php echo form_open('erp/creative_ideas/add_complaint', $attributes, $hidden);?>
    <div class="row">
      <div class="col-md-12">
        <div class="card">
          <div id="accordion">
            <div class="card-header">
              <h5>
                <?= lang('Main.xin_add_new');?> Creative Idea
              </h5>
              <div class="card-header-right"> <a  data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i>
                <?= lang('Main.xin_hide');?>
                </a> </div>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="title">
                      Creative Title <span class="text-danger">*</span>
                    </label>
                    <input class="form-control" placeholder="Creative Title" name="title" type="text">
                  </div>
                </div>
                
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="description">
                      <?= lang('Main.xin_description');?> <span class="text-danger">*</span>
                    </label>
                    <textarea class="form-control textarea" placeholder="<?= lang('Main.xin_description');?>" name="description" cols="30" rows="3"></textarea>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="false">
              <?= lang('Main.xin_reset');?>
              </button>
              &nbsp;
              <button type="submit" class="btn btn-primary">
              <?= lang('Main.xin_save');?>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?= form_close(); ?>
  </div>
  <?php } ?>

  <div class="card user-profile-list">
    <div class="card-header">
      <h5>
        List All Creative Ideas
      </h5>
      <?php if(in_array('complaint2',staff_role_resource()) || $user_info['user_type'] == 'company') {?>
      <div class="card-header-right"> <a  data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
        <?= lang('Main.xin_add_new');?>
        </a> </div>
      <?php } ?>
    </div>
    <div class="card-body">
      <div class="box-datatable table-responsive">
        <table class="datatables-demo table table-striped table-bordered" id="xin_table">
        <thead>
          <tr>
            <th>User</th> <th>Creative Title</th>
            <th><?= lang('Main.dashboard_xin_status');?></th>
          </tr>
        </thead>
        </table>
      </div>
    </div>
  </div>

  <div class="modal fade view-modal-data" id="view-modal-data" tabindex="-1" role="dialog" aria-labelledby="view-modal-data" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
          <div class="modal-content" id="ajax_modal_view"></div>
      </div>
  </div>

  <div class="modal fade delete-modal" id="delete-modal" tabindex="-1" role="dialog" aria-labelledby="delete-modal" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="modal-content">
              <div class="modal-header">
                  <h5 class="modal-title"><?= lang('Main.xin_delete_confirm'); ?></h5>
                  <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
                  </button>
              </div>
              <div class="modal-body">
                  <p><?= lang('Main.xin_delete_confirm_msg'); ?></p>
              </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
                
                <?= form_open('erp/creative_ideas/delete_complaint', array('id' => 'delete_record', 'name' => 'delete_record', 'class' => 'm-b-1')); ?>
                    <input type="hidden" name="_token" value="">
                    <input type="hidden" name="type" value="delete_record"> 
                    
                    <button type="button" class="btn btn-danger" id="confirm_delete_btn">
                        <?= lang('Main.xin_confirm_del'); ?>
                    </button>
                <?= form_close(); ?>
            </div>
          </div>
      </div>
  </div>

 <script type="text/javascript">
 $(document).ready(function(){
    
    // 1. LOAD THE TABLE
    var xin_table = $('#xin_table').dataTable({
        "bDestroy": true,
        "ajax": {
            url : "<?php echo site_url("erp/creative_ideas/complaints_list") ?>",
            type : 'GET'
        },
        "language": {
            "lengthMenu": dt_lengthMenu,
            "zeroRecords": dt_zeroRecords,
            "info": dt_info,
            "infoEmpty": dt_infoEmpty,
            "infoFiltered": dt_infoFiltered,
            "search": dt_search,
            "paginate": {
                "first": dt_first,
                "previous": dt_previous,
                "next": dt_next,
                "last": dt_last
            },
        },
        "fnDrawCallback": function(settings){
            $('[data-toggle="tooltip"]').tooltip();          
        }
    });
    
    // 2. ADD NEW RECORD
    $("#xin-form").submit(function(e){
        e.preventDefault();
        var obj = $(this), action = obj.attr('name');
        $('.save').prop('disabled', true);
        
        $.ajax({
            type: "POST",
            url: e.target.action,
            data: obj.serialize()+"&is_ajax=1&add_type=complaint&form="+action,
            cache: false,
            success: function (JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    $('.save').prop('disabled', false);
                    Ladda.stopAll(); // [FIX] Stop the spinner on error
                } else {
                    xin_table.api().ajax.reload(function(){ 
                        toastr.success(JSON.result);
                    }, true);
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    $('#xin-form')[0].reset(); 
                    $('.add-form').removeClass('show');
                    $('.save').prop('disabled', false);
                    Ladda.stopAll(); // [FIX] Stop the spinner on success
                }
            }
        });
    });

    // 3. EDIT RECORD
    $('.view-modal-data').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        var modal = $(this);
        $.ajax({
            url: "<?php echo site_url('erp/creative_ideas/read_complaints') ?>",
            type: "GET",
            data: 'data=complaint&field_id='+field_id,
            success: function (response) {
                if(response) {
                    $("#ajax_modal_view").html(response);
                }
            }
        });
    });

    // [FIX] PASS ID TO DELETE MODAL
    $('.delete-modal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var record_id = button.data('record-id');
        var modal = $(this);
        $('input[name="_token"]').val(record_id);
    });

    // 4. DELETE RECORD
    // We use "click" on the button instead of "submit" on the form to prevent 404 errors.
    $("#confirm_delete_btn").on("click", function(e){
        e.preventDefault();
        
        var obj = $("#delete_record"); // Get the form by ID
        var action = obj.attr('name');
        
        $.ajax({
            type: "POST",
            url: obj.attr('action'), // Read the URL from the form tag
            data: obj.serialize()+"&is_ajax=1&type=delete_record&form="+action,
            cache: false,
            success: function (JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                } else {
                    // [FIX] Use 'hide' instead of 'toggle' to ensure it closes properly
                    $('.delete-modal').modal('hide'); 
                    
                    xin_table.api().ajax.reload(function(){ 
                        toastr.success(JSON.result);
                    }, true);
                    
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                }
            }
        });
    });
});
</script>