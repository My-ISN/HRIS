<?php
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\CompetitorsModel; // Anda perlu membuat model ini

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$UsersModel = new UsersModel();            
$CompetitorsModel = new CompetitorsModel(); // Model baru untuk kompetitor
$get_animate = '';

if($request->getGet('data') === 'competitor' && $request->getGet('field_id')){
    $ifield_id = udecode($field_id);
    $result = $CompetitorsModel->where('competitor_id', $ifield_id)->first(); // Asumsi ada kolom competitor_id sebagai primary key
    $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<div class="modal-header">
  <h5 class="modal-title">
    <?= lang('Main.xin_edit_competitor');?>
    <span class="font-weight-light">
    <?= lang('Main.xin_information');?>
    </span> <br>
    <small class="text-muted">
    <?= lang('Main.xin_below_required_info');?>
    </small> </h5>
  <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">×</span> </button>
</div>
<?php $attributes = array('name' => 'edit_competitor', 'id' => 'edit_competitor', 'autocomplete' => 'off', 'class'=>'m-b-1');?>
<?php $hidden = array('_method' => 'EDIT', 'token' => $field_id);?>
<?php echo form_open_multipart('erp/competitor/update_competitor', $attributes, $hidden);?>
<div class="modal-body">
  <div class="row">
      <div class="col-md-6">
        <div class="form-group">
          <label for="nama_kompetitor">
            <?= lang('Inventory.xin_warehouse_name');?>
            <span class="text-danger">*</span> </label>
          <input class="form-control" placeholder="<?= lang('Inventory.xin_warehouse_name');?>" name="nama_kompetitor" type="text" value="<?= $result['nama_kompetitor'];?>">
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label for="link_toko">
            <?= lang('Main.xin_contact_number');?>
            <span class="text-danger">*</span></label>
          <input class="form-control" placeholder="<?= lang('Main.xin_contact_number');?>" name="link_toko" type="text" value="<?= $result['link_toko'];?>">
        </div>
      </div>
      <div class="col-md-12">
        <div class="form-group">
          <label for="keterangan">
            <?= lang('Main.xin_city');?>
          </label>
          <textarea class="form-control" placeholder="<?= lang('Main.xin_city');?>" name="keterangan"><?= $result['keterangan'];?></textarea>
        </div>
      </div>
    </div>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-light" data-dismiss="modal">
  <?= lang('Main.xin_close');?>
  </button>
  <button type="submit" class="btn btn-primary">
  <?= lang('Main.xin_update');?>
  </button>
</div>
<?php echo form_close(); ?> 
<script type="text/javascript">
 $(document).ready(function(){
                                    
    /* Edit data */
    $("#edit_competitor").submit(function(e){
    var fd = new FormData(this);
    var obj = $(this), action = obj.attr('name');
    fd.append("is_ajax", 1);
    fd.append("type", 'edit_record');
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
                // On page load: datatable
                var xin_table = $('#xin_table').dataTable({
                    "bDestroy": true,
                    "ajax": {
                        url : "<?php echo site_url("erp/competitor/competitor_list") ?>",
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
                xin_table.api().ajax.reload(function(){ 
                    toastr.success(JSON.result);
                }, true);
                $('input[name="csrf_token"]').val(JSON.csrf_hash);
                $('.edit-modal-data').modal('toggle');
                Ladda.stopAll();
            }
        },
        error: function() 
        {
            toastr.error(JSON.error);
            $('input[name="csrf_token"]').val(JSON.csrf_hash);
            Ladda.stopAll();
        } 	        
       });
    });
});    
</script>
<?php }
?>