<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$LanguageModel = new LanguageModel();
$xin_system = $SystemModel->where('setting_id', 1)->first();
$session = \Config\Services::session();
$router = service('router');
$usession = $session->get('sup_username');
$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

if (!isset($all_functions)) {
  $all_functions = [
    'Customer',
    'Financial',
    'HRD',
    'Innovation',
    'Internal Process',
    'Learning & Growth',
    'Marketing & Selling',
    'Operasional',
    'Supply Chain',
  ];
}
?>

<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div class="card mb-2">
      <div class="card-header">
        <h5>
          Tambah KPI Template
        </h5>
      </div>
      <div class="card-body">
        <form id="add_template_form" name="add_template_form">
          <div class="row">
            <div class="col-md-3">                                                                                        
              <div class="form-group">
                <label for="function_name">Perspective / Function Name <span class="text-danger">*</span></label>
                <select class="form-control" name="function_name" id="add_function_name" required>
                  <option value="">-- Pilih Perspective / Function --</option>
                  <?php foreach ($all_functions as $func): ?>
                    <option value="<?= esc($func) ?>"><?= esc($func) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label for="kpi_name">KPI Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="kpi_name" placeholder="Misal: Net Profit">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label for="suggested_direction">Direction</label>
                <select class="form-control" name="suggested_direction">
                  <option value="high">High is better</option>
                  <option value="low">Low is better</option>
                  <option value="same">Same is better</option>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label for="suggested_unit">Unit</label>
                <input type="text" class="form-control" name="suggested_unit" placeholder="Misal: %, Rp, Jam">
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-md-12 text-right">
              <button type="submit" class="btn btn-primary">
                Simpan
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="card user-profile-list">
  <div class="card-header">
    <h5>Daftar Master KPI Templates</h5>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table_kpi_templates">
        <thead>
          <tr>
            <th width="100">Aksi</th>
            <th>Perspective / Function Name</th>
            <th>KPI Name</th>
            <th>Direction</th>
            <th>Unit</th>
          </tr>
        </thead>
        <tbody>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel">Edit KPI Template</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <form id="edit_template_form" name="edit_template_form">
        <div class="modal-body">
          <input type="hidden" name="id" id="edit_id">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="edit_function_name">Perspective / Function Name <span class="text-danger">*</span></label>
                <select class="form-control" name="function_name" id="edit_function_name" required>
                  <option value="">-- Pilih Perspective / Function --</option>
                  <?php foreach ($all_functions as $func): ?>
                    <option value="<?= esc($func) ?>"><?= esc($func) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>KPI Name</label>
                <input type="text" class="form-control" name="kpi_name" id="edit_kpi_name">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>Direction</label>
                <select class="form-control" name="suggested_direction" id="edit_suggested_direction">
                  <option value="high">High is better</option>
                  <option value="low">Low is better</option>
                  <option value="same">Same is better</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>Unit</label>
                <input type="text" class="form-control" name="suggested_unit" id="edit_suggested_unit">
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
          <button type="submit" class="btn btn-primary">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {
    var xin_table = $('#xin_table_kpi_templates').DataTable({
        "bDestroy": true,
        "ajax": {
            url : "<?= site_url("erp/master-kpi-templates/list") ?>",
            type : 'GET'
        }
    });

    // Add Form Submit
    $("#add_template_form").submit(function(e){
        e.preventDefault();
        var obj = $(this), action = "<?= site_url('erp/master-kpi-templates/add') ?>";
        $.ajax({
            type: "POST",
            url: action,
            data: obj.serialize(),
            cache: false,
            success: function (data) {
                if (data.error) {
                    toastr.error(data.error_msg);
                } else {
                    toastr.success(data.message);
                    xin_table.api().ajax.reload(function(){}, true);
                    obj[0].reset();
                }
            }
        });
    });

    // Edit Button Click
    $('#xin_table_kpi_templates').on('click', '.edit-data', function() {
        var id = $(this).data('id');
        $.ajax({
            url : "<?= site_url("erp/master-kpi-templates/read") ?>",
            type: "GET",
            data: { id: id },
            success: function(data) {
                $('#edit_id').val(data.id);
                if (data.function_name && $('#edit_function_name option[value="' + data.function_name + '"]').length === 0) {
                    $('#edit_function_name').append(new Option(data.function_name, data.function_name, true, true));
                }
                $('#edit_function_name').val(data.function_name);
                $('#edit_kpi_name').val(data.kpi_name);
                $('#edit_suggested_direction').val(data.suggested_direction);
                $('#edit_suggested_unit').val(data.suggested_unit);
            }
        });
    });

    // Edit Form Submit
    $("#edit_template_form").submit(function(e){
        e.preventDefault();
        var obj = $(this), action = "<?= site_url('erp/master-kpi-templates/update') ?>";
        $.ajax({
            type: "POST",
            url: action,
            data: obj.serialize(),
            cache: false,
            success: function (data) {
                if (data.error) {
                    toastr.error(data.error_msg);
                } else {
                    toastr.success(data.message);
                    xin_table.api().ajax.reload(function(){}, true);
                    $('#editModal').modal('hide');
                }
            }
        });
    });

    // Delete Button Click
    $('#xin_table_kpi_templates').on('click', '.delete', function() {
        var record_id = $(this).data('record-id');
        if(confirm('Are you sure you want to delete this template?')) {
            $.ajax({
                url : "<?= site_url("erp/master-kpi-templates/delete") ?>",
                type: "POST",
                data: { record_id: record_id },
                success: function(data) {
                    if (data.error) {
                        toastr.error(data.error_msg);
                    } else {
                        toastr.success(data.message);
                        xin_table.api().ajax.reload(function(){}, true);
                    }
                }
            });
        }
    });
});
</script>
