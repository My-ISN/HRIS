<?php 
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$UsersModel = new UsersModel();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div class="row">

      <?php if(in_array('product_category2', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <!-- Form Tambah -->
      <div class="col-md-4">
        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white d-flex align-items-center" style="gap:8px;">
            <i class="fas fa-truck-loading"></i>
            <strong>Tambah Biaya Kirim</strong>
          </div>
          <div class="card-body">

            <div class="form-group">
              <label><i class="fas fa-map-marker-alt text-danger mr-1"></i> Nama / Lokasi <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="input-name" placeholder="Contoh: Jakarta Selatan" required>
            </div>

            <div class="form-group">
              <label><i class="fas fa-money-bill-wave text-success mr-1"></i> Harga (Rp) <span class="text-danger">*</span></label>
              <div class="input-group">
                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                <input type="text" class="form-control format-cost" id="input-cost" placeholder="0" required>
              </div>
            </div>

          </div>
          <div class="card-footer text-right">
            <button type="button" class="btn btn-light btn-sm" id="btn-reset-form">Reset</button>
            <button type="button" class="btn btn-primary btn-sm" id="btn-save-biaya">
              <i class="fas fa-save mr-1"></i> Simpan
            </button>
          </div>
        </div>
      </div>
      <?php $colmdval = 'col-md-8'; } else { $colmdval = 'col-md-12'; } ?>

      <!-- Tabel List -->
      <div class="<?= $colmdval ?>">
        <div class="card shadow-sm">
          <div class="card-header d-flex align-items-center" style="gap:8px;">
            <i class="fas fa-list text-primary"></i>
            <strong>Daftar Biaya Kirim</strong>
          </div>
          <div class="card-body">
            <div class="box-datatable table-responsive">
              <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                  <tr>
                    <th><i class="fas fa-map-marker-alt mr-1"></i> Nama / Lokasi</th>
                    <th><i class="fas fa-money-bill-wave mr-1"></i> Harga</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
              </table>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- Delete pakai modal global dari modal_erp.php -->

<!-- Edit Modal -->
<div class="modal fade" id="editBiayaModal" tabindex="-1" role="dialog">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-warning text-white">
        <h5 class="modal-title"><i class="fas fa-edit mr-1"></i> Edit Biaya Kirim</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>×</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="edit-token">
        <div class="form-group">
          <label>Nama / Lokasi <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="edit-name" required>
        </div>
        <div class="form-group">
          <label>Harga (Rp) <span class="text-danger">*</span></label>
          <div class="input-group">
            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
            <input type="text" class="form-control format-cost" id="edit-cost" required>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-warning text-white" id="btn-update-biaya">
          <i class="fas fa-save mr-1"></i> Update
        </button>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {

  // ── Format Rupiah ────────────────────────────────────────────────────
  $(document).on('input', '.format-cost', function() {
    let v = this.value.replace(/\D/g,'');
    this.value = v ? parseInt(v).toLocaleString('id-ID') : '';
  });

  function getRawCost(val) {
    return parseInt((val || '0').replace(/\./g,'').replace(/,/g,'')) || 0;
  }

  // ── DataTable ────────────────────────────────────────────────────────
  var dt = $('#xin_table').DataTable({
    ajax: { url: '<?= site_url("erp/types/biaya_kirim_list") ?>', type: 'GET' },
    columns: [
      { data: 0 },
      { data: 1 },
      { data: 2 }
    ],
    dom: '<"row align-items-center mb-2"<"col-sm-6"l><"col-sm-6 text-right"B>>' +
         '<"row"<"col-sm-12"f>>' +
         '<"row"<"col-sm-12"tr>>' +
         '<"row align-items-center mt-2"<"col-sm-5"i><"col-sm-7"p>>',
    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
    pageLength: 10,
    language: { url: '<?= base_url() ?>/assets/json/en.json' },
    order: [[0,'asc']],
    buttons: [
      { extend: 'copy',  text: '<i class="feather icon-copy"></i>',      titleAttr: 'Copy'  },
      { extend: 'csv',   text: '<i class="feather icon-file-text"></i>', titleAttr: 'CSV'   },
      { extend: 'excel', text: '<i class="feather icon-file"></i>',      titleAttr: 'Excel' },
      { extend: 'print', text: '<i class="feather icon-printer"></i>',   titleAttr: 'Print' }
    ]
  });

  // ── Tambah ───────────────────────────────────────────────────────────
  $('#btn-save-biaya').on('click', function() {
    var name = $('#input-name').val().trim();
    var cost = getRawCost($('#input-cost').val());
    if (!name) { toastr.error('Nama / lokasi wajib diisi'); return; }
    if (!cost)  { toastr.error('Harga wajib diisi'); return; }

    $.post('<?= site_url("erp/types/add_biaya_kirim") ?>', {
      type: 'add_record',
      name: name,
      field_one: cost,
      '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
    }, function(res) {
      if (res.error && res.error !== '') {
        toastr.error(res.error);
      } else {
        toastr.success('Biaya kirim berhasil ditambahkan');
        $('#input-name').val('');
        $('#input-cost').val('');
        dt.ajax.reload(null, false);
      }
      $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
    }, 'json').fail(function() { toastr.error('Gagal menyimpan'); });
  });

  $('#btn-reset-form').on('click', function() {
    $('#input-name').val('');
    $('#input-cost').val('');
  });

  // ── Delete - pakai modal global dari modal_erp.php ─────────────────
  var biayaKirimDeleteId = null;

  $(document).on('click', '.delete', function() {
    biayaKirimDeleteId = $(this).data('record-id');
    // Set action form delete global
    $('#delete_record').attr('action', '<?= site_url("erp/types/delete_type") ?>');
    // Set _token di hidden field
    $('#delete_record input[name="_token"]').val(biayaKirimDeleteId);
    $('#token_type').val(biayaKirimDeleteId);
    // Set type = delete_record
    if ($('#delete_record input[name="type"]').length === 0) {
      $('#delete_record').append('<input type="hidden" name="type" value="delete_record">');
    } else {
      $('#delete_record input[name="type"]').val('delete_record');
    }
    // Tampilkan modal
    $('.delete-modal').modal('show');
  });

  // Intercept tombol konfirmasi di modal SEBELUM submit
  $(document).off('click.biayaConfirm').on('click.biayaConfirm', '.delete-modal .btn-primary', function(e) {
    e.preventDefault();
    e.stopImmediatePropagation();
    var $btn = $(this);
    $btn.prop('disabled', true).text('Menghapus...');

    $.post(
      '<?= site_url("erp/types/delete_type") ?>',
      {
        '_token'        : biayaKirimDeleteId,
        'token_type'    : biayaKirimDeleteId,
        'type'          : 'delete_record',
        '<?= csrf_token() ?>' : '<?= csrf_hash() ?>'
      },
      function(res) {
        $('.delete-modal').modal('hide');
        $btn.prop('disabled', false).text('<?= lang("Main.xin_confirm_del") ?>');
        if (res && res.error && res.error !== '') {
          toastr.error(res.error);
        } else {
          toastr.success('Data berhasil dihapus');
          if (typeof dt !== 'undefined') dt.ajax.reload(null, false);
        }
      },
      'json'
    ).fail(function() {
      $('.delete-modal').modal('hide');
      $btn.prop('disabled', false).text('<?= lang("Main.xin_confirm_del") ?>');
      toastr.error('Gagal menghapus, coba lagi.');
    });
  });

  // ── Edit - buka modal ─────────────────────────────────────────────
  $(document).on('click', '[data-target=".view-modal-data"]', function() {
    var token = $(this).data('field_id');
    // Load data via AJAX
    $.get('<?= site_url("erp/types/read_biaya_kirim") ?>', { data: 'category', field_id: token }, function(html) {
      // Parse nama dan cost dari response HTML
      var $html = $(html);
      var nama  = $html.find('input[name="name"]').val() || '';
      var cost  = $html.find('input[name="field_one"]').val() || '';
      $('#edit-token').val(token);
      $('#edit-name').val(nama);
      var rawCost = parseInt((cost || '0').replace(/\./g, '').replace(/,/g, '')) || 0;
      $('#edit-cost').val(rawCost ? rawCost.toLocaleString('id-ID') : '');
      $('#editBiayaModal').modal('show');
    });
  });

  // ── Edit - simpan ─────────────────────────────────────────────────
  $('#btn-update-biaya').on('click', function() {
    var name = $('#edit-name').val().trim();
    var cost = getRawCost($('#edit-cost').val());
    if (!name) { toastr.error('Nama wajib diisi'); return; }
    if (!cost)  { toastr.error('Harga wajib diisi'); return; }

    $.post('<?= site_url("erp/types/update_constants_type") ?>', {
      _method: 'EDIT',
      token:    $('#edit-token').val(),
      type:     'edit_record',
      form:     'update_constants_type',
      name:     name,
      field_one: cost,
      field_two: '',
      is_ajax:  1,
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
    }, function(res) {
      if (res.error && res.error !== '') {
        toastr.error(res.error);
      } else {
        toastr.success('Data berhasil diperbarui');
        $('#editBiayaModal').modal('hide');
        dt.ajax.reload(null, false);
      }
      $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
    }, 'json').fail(function() { toastr.error('Gagal update'); });
  });

});
</script>
