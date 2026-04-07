<?php
use App\Models\UsersModel;
$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$UsersModel = new UsersModel();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div class="row">
      <?php if(in_array('product_category2',staff_role_resource()) || $user_info['user_type'] == 'company'): ?>
      <div class="col-md-4">
        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white"><strong><i class="feather icon-cpu mr-1"></i> Tambah Processor</strong></div>
          <div class="card-body">
            <div class="form-group">
              <label>Nama Processor <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="proc-name" placeholder="Contoh: CORE i5">
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="button" class="btn btn-primary btn-sm" id="btn-save-proc">
              <i class="feather icon-save mr-1"></i> Simpan
            </button>
          </div>
        </div>
      </div>
      <?php $col = 'col-md-8'; ?>
      <?php else: ?>
      <?php $col = 'col-md-12'; ?>
      <?php endif ?>
      <div class="<?= $col ?>">
        <div class="card shadow-sm">
          <div class="card-header"><strong><i class="feather icon-list text-primary mr-1"></i> Daftar Processor</strong></div>
          <div class="card-body">
            <div class="box-datatable table-responsive">
              <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                  <tr>
                    <th>Nama Processor</th>
                    <th><?= lang('Main.xin_created_at') ?></th>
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

<script>
$(document).ready(function() {
  var dt = $('#xin_table').DataTable({
    ajax: { url: '<?= site_url("erp/types/processor_list") ?>', type: 'GET' },
    columns: [{ data: 0 }, { data: 1 }, { data: 2, orderable: false }],
    dom: '<"row align-items-center mb-2"<"col-sm-6"l><"col-sm-6 text-right"B>><"row"<"col-sm-12"f>><"row"<"col-sm-12"tr>><"row align-items-center mt-2"<"col-sm-5"i><"col-sm-7"p>>',
    lengthMenu: [[10,25,50,-1],[10,25,50,'Semua']],
    pageLength: 10,
    language: { url: '<?= base_url() ?>/assets/json/en.json' },
    order: [[0,'asc']],
    buttons: [
      { extend:'copy',  text:'<i class="feather icon-copy"></i>' },
      { extend:'csv',   text:'<i class="feather icon-file-text"></i>' },
      { extend:'excel', text:'<i class="feather icon-file"></i>' },
      { extend:'print', text:'<i class="feather icon-printer"></i>' }
    ]
  });

  $('#btn-save-proc').on('click', function() {
    var name = $('#proc-name').val().trim();
    if (!name) { toastr.error('Nama processor wajib diisi'); return; }
    $.post('<?= site_url("erp/types/add_processor") ?>', {
      type: 'add_record', name: name,
      csrf_token: $('input[name="csrf_token"]').first().val() || '<?= csrf_hash() ?>'
    }, function(res) {
      if (res.error && res.error !== '') { toastr.error(res.error); }
      else { toastr.success('Berhasil ditambahkan'); $('#proc-name').val(''); dt.ajax.reload(null, false); }
      $('input[name="csrf_token"]').val(res.csrf_hash);
    }, 'json').fail(function() { toastr.error('Gagal'); });
  });

  $(document).on('click', '.delete', function() {
    var id = $(this).data('record-id');
    $('#delete_record').attr('action', '<?= site_url("erp/types/delete_type") ?>');
    $('#delete_record input[name="_token"]').val(id);
    $('#token_type').val(id);
    if (!$('#delete_record input[name="type"]').length) $('#delete_record').append('<input type="hidden" name="type" value="delete_record">');
    $('#delete_record').off('submit.proc').on('submit.proc', function(e) {
      e.preventDefault();
      $.post($(this).attr('action'), $(this).serialize(), function(res) {
        $('.delete-modal').modal('hide');
        // Update CSRF
        if (res.csrf_hash) $('input[name="csrf_token"]').val(res.csrf_hash);
        if (res.error && res.error !== '') {
          toastr.error(res.error);
        } else {
          toastr.success('Data berhasil dihapus');
          dt.ajax.reload(null, false);
          // Re-bind delete handler setelah reload
          setTimeout(function() {
            $('[data-toggle="tooltip"]').tooltip();
          }, 600);
        }
      }, 'json').fail(function() { document.getElementById('delete_record').submit(); });
    });
  });

  $(document).on('click', '[data-target=".view-modal-data"]', function() {
    var token = $(this).data('field_id');
    $.get('<?= site_url("erp/types/read_processor") ?>', { field_id: token }, function(html) {
      $('#ajax_view_modal').html(html);
    });
  });
});
</script>
