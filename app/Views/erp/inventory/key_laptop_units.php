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

<style>
/* Stat Cards Styles */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }
</style>

<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Unit Laptop
      </h4>
      <?php if(in_array('product2', staff_role_resource()) || in_array('laptop_unit2', staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Tambah Unit Baru
      </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards -->
<div class="row mb-3">
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Unit</div>
            <div class="exp-stat-value text-primary" id="card-total-units">0</div>
            <div class="exp-stat-sub">All registered units</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Tersedia</div>
            <div class="exp-stat-value" style="color: #2ed8b6;" id="card-tersedia">0</div>
            <div class="exp-stat-sub">Ready to rent</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Disewa</div>
            <div class="exp-stat-value" style="color: #00bcd4;" id="card-disewa">0</div>
            <div class="exp-stat-sub">Active rentals</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Rusak</div>
            <div class="exp-stat-value" style="color: #ff5376;" id="card-rusak">0</div>
            <div class="exp-stat-sub">Out of order</div>
        </div>
    </div>
</div>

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
      </div>
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-striped table-bordered" id="xin_table">
            <thead>
              <tr>
                <th width="50" class="text-center">#</th>
                <th width="250">Model Laptop</th>
                <th class="text-center">Total Unit</th>
                <th class="text-center">Tersedia</th>
                <th class="text-center">Disewa</th>
                <th class="text-center">Rusak</th>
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
    // Helper function to format the detail row (child table)
    function format(d) {
        var subTable = '<div class="p-3 bg-light rounded border shadow-sm" style="margin: 10px 0;">' +
            '<div class="d-flex justify-content-between align-items-center mb-3">' +
                '<h6 class="mb-0 text-primary font-weight-bold"><i class="feather icon-list mr-1"></i> Detail Unit Laptop:</h6>' +
                '<div class="input-group input-group-sm" style="max-width: 250px;">' +
                    '<div class="input-group-prepend">' +
                        '<span class="input-group-text bg-white border-right-0" style="border-top-left-radius: 4px; border-bottom-left-radius: 4px;"><i class="feather icon-search text-muted"></i></span>' +
                    '</div>' +
                    '<input type="text" class="form-control border-left-0 unit-search-input" placeholder="Cari Barcode atau SN..." style="border-top-right-radius: 4px; border-bottom-right-radius: 4px;" />' +
                '</div>' +
            '</div>' +
            '<table class="table table-sm table-striped table-bordered table-hover mb-0 bg-white">' +
                '<thead>' +
                    '<tr style="background-color: #37474f !important; color: #ffffff !important;">' +
                        '<th style="color: #ffffff !important; background-color: #37474f !important;">Barcode / QR</th>' +
                        '<th style="color: #ffffff !important; background-color: #37474f !important;">Serial Number (SN)</th>' +
                        '<th class="text-center" style="color: #ffffff !important; background-color: #37474f !important;">Kondisi</th>' +
                        '<th class="text-center" style="color: #ffffff !important; background-color: #37474f !important;">Status</th>' +
                        '<th class="text-center" style="color: #ffffff !important; background-color: #37474f !important;">Verifikasi</th>' +
                        '<th style="color: #ffffff !important; background-color: #37474f !important;">Tanggal Masuk</th>' +
                        '<th style="color: #ffffff !important; background-color: #37474f !important;">Catatan</th>' +
                        '<th class="text-center" style="color: #ffffff !important; background-color: #37474f !important; width: 100px;">Aksi</th>' +
                    '</tr>' +
                '</thead>' +
                '<tbody>';
        
        if (d.units && d.units.length > 0) {
            $.each(d.units, function(i, unit) {
                subTable += '<tr>' +
                    '<td>' + unit.barcode + '</td>' +
                    '<td>' + unit.serial_number + '</td>' +
                    '<td class="text-center">' + unit.kondisi_badge + '</td>' +
                    '<td class="text-center">' + unit.status_badge + '</td>' +
                    '<td class="text-center">' + (unit.verified_badge || '<span class="badge badge-light-danger"><i class="feather icon-x-circle" style="font-size:11px;"></i> Belum Verifikasi</span>') + '</td>' +
                    '<td>' + unit.tanggal_masuk + '</td>' +
                    '<td>' + unit.catatan + '</td>' +
                    '<td class="text-center">' + unit.actions + '</td>' +
                '</tr>';
            });
        } else {
            subTable += '<tr><td colspan="8" class="text-center text-muted">Tidak ada unit untuk tipe ini.</td></tr>';
        }
        
        subTable += '</tbody></table></div>';
        return subTable;
    }

    // ── DataTable Initialization ─────────────────────────────────────
    var xin_table = $('#xin_table').dataTable({
        "bDestroy": true,
        "ajax": {
            url : '<?= site_url("erp/laptop-units/list") ?>',
            type : 'GET'
        },
        "columns": [
            {
                "className":      'details-control text-center',
                "orderable":      false,
                "data":           null,
                "defaultContent": '<button type="button" class="btn btn-sm btn-light-primary btn-icon waves-effect waves-light"><i class="feather icon-plus"></i></button>'
            },
            { "data": "model_laptop" },
            { "data": "total_units", "className": "text-center font-weight-bold" },
            { "data": "tersedia", "className": "text-center font-weight-bold" },
            { "data": "disewa", "className": "text-center font-weight-bold" },
            { "data": "rusak", "className": "text-center font-weight-bold" }
        ],
        "order": [[1, 'asc']],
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
        },
        "footerCallback": function (row, data, start, end, display) {
            var api = this.api();
 
            var intVal = function (i) {
                if (typeof i === 'string') {
                    var clean = i.replace(/<[^>]*>/g, '').replace(/[^\d]/g, '');
                    return clean ? parseInt(clean, 10) : 0;
                }
                return typeof i === 'number' ? i : 0;
            };
 
            var totalUnits = api
                .column(2, { search: 'applied' })
                .data()
                .reduce(function (a, b) {
                    return intVal(a) + intVal(b);
                }, 0);
 
            var tersedia = api
                .column(3, { search: 'applied' })
                .data()
                .reduce(function (a, b) {
                    return intVal(a) + intVal(b);
                }, 0);
 
            var disewa = api
                .column(4, { search: 'applied' })
                .data()
                .reduce(function (a, b) {
                    return intVal(a) + intVal(b);
                }, 0);
 
            var rusak = api
                .column(5, { search: 'applied' })
                .data()
                .reduce(function (a, b) {
                    return intVal(a) + intVal(b);
                }, 0);
 
            $('#card-total-units').text(totalUnits + ' Unit');
            $('#card-tersedia').text(tersedia + ' Unit');
            $('#card-disewa').text(disewa + ' Unit');
            $('#card-rusak').text(rusak + ' Unit');
        }
    });

    // Add event listener for opening and closing details
    $('#xin_table tbody').on('click', 'td.details-control button', function () {
        var tr = $(this).closest('tr');
        var row = $('#xin_table').DataTable().row(tr);
 
        if (row.child.isShown()) {
            // This row is already open - close it
            row.child.hide();
            tr.removeClass('shown');
            $(this).find('i').removeClass('icon-minus').addClass('icon-plus');
            $(this).removeClass('btn-light-danger').addClass('btn-light-primary');
        } else {
            // Open this row
            row.child(format(row.data())).show();
            tr.addClass('shown');
            $(this).find('i').removeClass('icon-plus').addClass('icon-minus');
            $(this).removeClass('btn-light-primary').addClass('btn-light-danger');
            
            // Auto-filter sub-table if there is a global search query
            var globalSearchVal = $('#xin_table').DataTable().search();
            var childNode = row.child();
            if (globalSearchVal && childNode) {
                childNode.find('.unit-search-input').val(globalSearchVal).trigger('input');
            }
            
            // Re-initialize tooltips in the child row
            $('[data-toggle="tooltip"]').tooltip();
        }
    });

    // ── Auto-Refresh Polling (Near Real-time Sync) ─────────────────────
    setInterval(function() {
        // Skip reload if the "Tambah Unit" form is open or if user is focusing on any input/select field
        if ($('#add_form').hasClass('show') || $('input:focus, select:focus, textarea:focus').length > 0) {
            return;
        }
        
        // 1. Save list of currently expanded laptop models and their sub-table search query
        var openModels = [];
        $('#xin_table tbody tr.shown').each(function() {
            var tr = $(this);
            var modelText = tr.find('td').eq(1).text().trim();
            var searchVal = tr.next().find('.unit-search-input').val();
            if (modelText) {
                openModels.push({
                    text: modelText,
                    search: searchVal
                });
            }
        });

        // 2. Reload the main DataTable data (null, false keeps paging index)
        var table = $('#xin_table').DataTable();
        table.ajax.reload(function(json) {
            // 3. Re-open previously expanded rows
            if (openModels.length > 0) {
                $('#xin_table tbody tr').each(function() {
                    var tr = $(this);
                    var modelText = tr.find('td').eq(1).text().trim();
                    var match = openModels.find(function(m) { return m.text === modelText; });
                    if (match) {
                        var row = table.row(tr);
                        // Open the child row again
                        row.child(format(row.data())).show();
                        tr.addClass('shown');
                        
                        // Update button style to expanded state (minus icon, danger color)
                        var btn = tr.find('td.details-control button');
                        btn.find('i').removeClass('icon-plus').addClass('icon-minus');
                        btn.removeClass('btn-light-primary').addClass('btn-light-danger');
                        
                        // Restore sub-table search query & filter
                        if (match.search) {
                            var childNode = row.child();
                            childNode.find('.unit-search-input').val(match.search).trigger('input');
                        }
                    }
                });
            }
        }, false);
    }, 5000); // Poll every 5 seconds

    // Filter units in the sub-table based on search query
    $(document).on('input', '.unit-search-input', function() {
        var query = $(this).val().toLowerCase();
        var subTableBody = $(this).closest('.p-3').find('table tbody');
        
        subTableBody.find('tr').each(function() {
            var barcode = $(this).find('td:nth-child(1)').text().toLowerCase();
            var sn = $(this).find('td:nth-child(2)').text().toLowerCase();
            
            if (barcode.indexOf(query) !== -1 || sn.indexOf(query) !== -1) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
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
                Ladda.stopAll();
            },
            error: function() {
                toastr.error('Terjadi kesalahan, silakan coba lagi.');
                Ladda.stopAll();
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
