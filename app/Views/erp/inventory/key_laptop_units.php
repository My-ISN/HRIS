<?php
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');

$UsersModel = new UsersModel();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$xin_system = erp_company_settings();
?>

<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <!-- Collapse Add Form -->
    <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
      <div class="card mb-2">
        <div id="accordion">
          <div class="card-header">
          <h5>Tambah Unit Laptop</h5>
          <div class="card-header-right">
            <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-primary m-0">
              <i data-feather="minus"></i> Sembunyikan
            </a>
          </div>
        </div>
        <form name="add_laptop_unit" id="xin-form" action="<?= site_url('erp/laptop-units/store') ?>" autocomplete="off" class="form" method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="type" value="add_record">
          <div class="card-body">
            <div class="row">
              <!-- Pilih Produk -->
              <div class="col-md-4">
                <div class="form-group">
                  <label for="laptop_id" class="font-weight-bold">Pilih Produk <span class="text-danger">*</span></label>
                  <select class="form-control" name="laptop_id" data-plugin="select_hrm" data-placeholder="Pilih tipe laptop">
                    <option value=""></option>
                    <?php foreach($products as $prod): ?>
                      <option value="<?= $prod['id'] ?>"><?= esc($prod['nama_laptop']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <!-- Barcode / QR -->
              <div class="col-md-4">
                <div class="form-group">
                  <label for="barcode" class="font-weight-bold">Barcode / QR <span class="text-danger">*</span></label>
                  <input class="form-control" placeholder="Scan atau ketik barcode..." name="barcode" type="text" required>
                </div>
              </div>

              <!-- Serial Number -->
              <div class="col-md-4">
                <div class="form-group">
                  <label for="serial_number" class="font-weight-bold">Serial Number (SN) <span class="text-danger">*</span></label>
                  <input class="form-control" placeholder="Serial number dari dus..." name="serial_number" type="text" required>
                </div>
              </div>

              <!-- Kondisi -->
              <div class="col-md-4">
                <div class="form-group">
                  <label for="kondisi" class="font-weight-bold">Kondisi <span class="text-danger">*</span></label>
                  <select class="form-control" name="kondisi">
                    <option value="Baru">Baru</option>
                    <option value="Bekas">Bekas</option>
                  </select>
                </div>
              </div>

              <!-- Status -->
              <div class="col-md-4">
                <div class="form-group">
                  <label for="status" class="font-weight-bold">Status <span class="text-danger">*</span></label>
                  <select class="form-control" name="status">
                    <option value="Tersedia" selected>Tersedia</option>
                    <option value="Disewa">Disewa</option>
                    <option value="Rusak">Rusak</option>
                  </select>
                </div>
              </div>

              <!-- Tanggal Masuk -->
              <div class="col-md-4">
                <div class="form-group">
                  <label for="tanggal_masuk" class="font-weight-bold">Tanggal Masuk <span class="text-danger">*</span></label>
                  <input class="form-control" name="tanggal_masuk" type="date" value="<?= date('Y-m-d') ?>" required>
                </div>
              </div>

              <!-- Catatan -->
              <div class="col-md-12">
                <div class="form-group">
                  <label for="catatan" class="font-weight-bold">Catatan</label>
                  <textarea class="form-control" placeholder="Catatan tambahan (opsional)..." name="catatan" rows="3"></textarea>
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="false">
              Reset
            </button>
            &nbsp;
            <button type="submit" class="btn btn-primary">
              Simpan
            </button>
          </div>
        </form>
        </div>
      </div>
    </div>

    <!-- Main List Card -->
    <div class="card user-profile-list">
      <div class="card-header">
        <h5>Daftar Unit Laptop</h5>
        <?php if(in_array('product2', staff_role_resource()) || in_array('laptop_unit2', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
          <div class="card-header-right">
            <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary btn-sm m-0">
              <i data-feather="plus"></i> Tambah Unit Baru
            </a>
          </div>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-striped table-bordered" id="xin_table">
            <thead>
              <tr>
                <th width="250">Model Laptop</th>
                <th>Barcode / QR</th>
                <th>Serial Number (SN)</th>
                <th>Kondisi</th>
                <th>Status</th>
                <th>Tanggal Masuk</th>
                <th>Catatan</th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Edit Unit -->
<div class="modal fade" id="editUnitModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-warning text-white">
        <h5 class="modal-title"><i class="feather icon-edit mr-1"></i> Edit Unit Laptop</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form id="edit-unit-form" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="edit_record">
        <input type="hidden" name="token" id="edit-token">
        <div class="modal-body">
          <div class="row">
            <!-- Pilih Produk -->
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold">Pilih Produk <span class="text-danger">*</span></label>
                <select class="form-control" name="laptop_id" id="edit-laptop_id" required>
                  <option value=""></option>
                  <?php foreach($products as $prod): ?>
                    <option value="<?= $prod['id'] ?>"><?= esc($prod['nama_laptop']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <!-- Barcode / QR -->
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold">Barcode / QR <span class="text-danger">*</span></label>
                <input class="form-control" name="barcode" id="edit-barcode" type="text" required>
              </div>
            </div>

            <!-- Serial Number -->
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold">Serial Number (SN) <span class="text-danger">*</span></label>
                <input class="form-control" name="serial_number" id="edit-serial_number" type="text" required>
              </div>
            </div>

            <!-- Kondisi -->
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold">Kondisi <span class="text-danger">*</span></label>
                <select class="form-control" name="kondisi" id="edit-kondisi" required>
                  <option value="Baru">Baru</option>
                  <option value="Bekas">Bekas</option>
                </select>
              </div>
            </div>

            <!-- Status -->
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold">Status <span class="text-danger">*</span></label>
                <select class="form-control" name="status" id="edit-status" required>
                  <option value="Tersedia">Tersedia</option>
                  <option value="Disewa">Disewa</option>
                  <option value="Rusak">Rusak</option>
                </select>
              </div>
            </div>

            <!-- Tanggal Masuk -->
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold">Tanggal Masuk <span class="text-danger">*</span></label>
                <input class="form-control" name="tanggal_masuk" id="edit-tanggal_masuk" type="date" required>
              </div>
            </div>

            <!-- Catatan -->
            <div class="col-md-12">
              <div class="form-group">
                <label class="font-weight-bold">Catatan</label>
                <textarea class="form-control" name="catatan" id="edit-catatan" rows="3"></textarea>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-warning text-white" id="edit-save-btn">
            <i class="feather icon-save mr-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {
    // ── DataTable Initialization ─────────────────────────────────────
    var xin_table = $('#xin_table').dataTable({
        "bDestroy": true,
        "ajax": {
            url : '<?= site_url("erp/laptop-units/list") ?>',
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

    // ── Barcode Scanner UX Improvements ──────────────────────────────
    // 1. Auto-focus barcode input when the "Tambah Unit" form is opened
    $('#add_form').on('shown.bs.collapse', function() {
        $('input[name="barcode"]').focus();
    });

    // 2. Prevent Enter key from submitting form on barcode input, instead move focus to serial number
    $('input[name="barcode"]').on('keydown', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $('input[name="serial_number"]').focus();
        }
    });

    // 3. Prevent Enter key on edit form barcode input as well
    $('#edit-barcode').on('keydown', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $('#edit-serial_number').focus();
        }
    });

    // ── Add Record AJAX Submit ───────────────────────────────────────
    $("#xin-form").submit(function(e) {
        e.preventDefault();
        var obj = $(this);
        var action = obj.attr('name');
        
        $.ajax({
            url: e.target.action,
            type: "POST",
            data: obj.serialize() + "&is_ajax=1&type=add_record&form=" + action,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                } else {
                    xin_table.api().ajax.reload(function() { 
                        toastr.success(JSON.result);
                    }, true);
                    obj[0].reset(); // Reset form fields
                    $('.add-form').removeClass('show'); // Hide form
                    $('.select2-selection__rendered').html(''); // Reset select2 label if any
                }
                // Update CSRF token
                $('input[name="<?= csrf_token() ?>"]').val(JSON.csrf_hash);
            },
            error: function() {
                toastr.error('Terjadi kesalahan, silakan coba lagi.');
            }
        });
    });

    // ── Open Edit Modal via AJAX ─────────────────────────────────────
    $(document).on('click', '.btn-edit-unit', function() {
        var id = $(this).data('id');
        var token = $(this).data('token');

        // Reset fields & show loading status
        $('#edit-token').val(token);
        $('#edit-save-btn').prop('disabled', true).html('<i class="feather icon-loader mr-1"></i> Memuat...');
        $('#editUnitModal').modal('show');

        $.getJSON('<?= site_url("erp/laptop-units/read") ?>?id=' + id, function(data) {
            if (data.error) {
                toastr.error(data.error);
                $('#editUnitModal').modal('hide');
                return;
            }

            // Populate form fields
            $('#edit-laptop_id').val(data.laptop_id);
            $('#edit-barcode').val(data.barcode);
            $('#edit-serial_number').val(data.serial_number);
            $('#edit-kondisi').val(data.kondisi);
            $('#edit-status').val(data.status);
            $('#edit-tanggal_masuk').val(data.tanggal_masuk);
            $('#edit-catatan').val(data.catatan);

            $('#edit-save-btn').prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan Perubahan');
        }).fail(function() {
            toastr.error('Gagal mengambil data unit.');
            $('#editUnitModal').modal('hide');
        });
    });

    // ── Update Record AJAX Submit ────────────────────────────────────
    $('#edit-unit-form').submit(function(e) {
        e.preventDefault();
        var obj = $(this);
        $('#edit-save-btn').prop('disabled', true).html('<i class="feather icon-loader mr-1"></i> Menyimpan...');

        $.ajax({
            url: '<?= site_url("erp/laptop-units/update") ?>',
            type: 'POST',
            data: obj.serialize() + "&is_ajax=1&type=edit_record",
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                } else {
                    toastr.success(JSON.result);
                    $('#editUnitModal').modal('hide');
                    xin_table.api().ajax.reload(null, false); // Reload without resetting page
                }
                // Update CSRF token
                $('input[name="<?= csrf_token() ?>"]').val(JSON.csrf_hash);
                $('#edit-save-btn').prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan Perubahan');
            },
            error: function() {
                toastr.error('Terjadi kesalahan, silakan coba lagi.');
                $('#edit-save-btn').prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan Perubahan');
            }
        });
    });

    // ── Delete Row Event Handler ─────────────────────────────────────
    $(document).on("click", ".delete", function() {
        $('input[name=_token]').val($(this).data('record-id'));
        $('#delete_record').attr('action', '<?= site_url("erp/laptop-units/delete") ?>');
    });

    // Handle delete modal form submission (shared in layout)
    $("#delete_record").submit(function(e) {
        // Only intercept if the action is for laptop-units delete
        if (e.target.action.indexOf('laptop-units/delete') !== -1) {
            e.preventDefault();
            var obj = $(this);
            $.ajax({
                type: "POST",
                url: e.target.action,
                data: obj.serialize() + "&is_ajax=2&type=delete_record",
                cache: false,
                success: function (JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                    } else {
                        $('.delete-modal').modal('toggle');
                        xin_table.api().ajax.reload(function() { 
                            toastr.success(JSON.result);
                        }, true);
                    }
                    $('input[name="<?= csrf_token() ?>"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                },
                error: function(xhr, status, error) {
                    toastr.error('Terjadi kesalahan (' + xhr.status + '): ' + (xhr.responseJSON ? xhr.responseJSON.error : xhr.statusText));
                    Ladda.stopAll();
                }
            });
        }
    });
});
</script>
