<?php
use App\Models\UsersModel;
$session  = \Config\Services::session();
$usession = $session->get('sup_username');
?>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0">🎧 Aksesoris Rental</h5>
    <button type="button" class="btn btn-primary btn-sm"
      data-toggle="modal" data-target=".add-modal-data">
      <i class="feather icon-plus"></i> Tambah Aksesoris
    </button>
  </div>
  <div class="card-body">
    <table id="acc-table" class="table table-hover table-striped dt-responsive nowrap" style="width:100%">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama</th>
          <th>Harga Sewa</th>
          <th>Deskripsi</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
    </table>
  </div>
</div>

<!-- ── MODAL TAMBAH ────────────────────────────────────────────── -->
<div class="modal fade add-modal-data" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="feather icon-plus-circle mr-1"></i>Tambah Aksesoris</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form id="form-add-acc" autocomplete="off">
        <?= csrf_field() ?>
        <div class="modal-body">
          <div class="form-group">
            <label>Nama Aksesoris <span class="text-danger">*</span></label>
            <input type="text" name="nama" class="form-control" placeholder="Contoh: Mouse, Headset, Numpad..." required>
          </div>
          <div class="form-group">
            <label>Harga Sewa / Hari (Rp) <span class="text-danger">*</span></label>
            <input type="number" name="harga_sewa" class="form-control" placeholder="0" min="0" required>
            <small class="text-muted">Harga tambahan di luar harga sewa laptop</small>
          </div>
          <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="2" placeholder="Opsional..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary" id="btn-add-acc">
            <i class="feather icon-save mr-1"></i>Simpan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ── MODAL EDIT ─────────────────────────────────────────────── -->
<div class="modal fade edit-modal-data" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" id="edit-modal-content">
      <div class="text-center p-4"><i class="feather icon-loader fa-spin"></i> Loading...</div>
    </div>
  </div>
</div>

<!-- ── MODAL DELETE ───────────────────────────────────────────── -->
<div class="modal fade delete-modal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">Hapus Aksesoris</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body text-center">
        <i class="feather icon-trash-2 text-danger" style="font-size:2.5rem"></i>
        <p class="mt-2 mb-0">Yakin ingin menghapus aksesoris ini?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
        <a href="#" id="btn-confirm-delete" class="btn btn-danger">Hapus</a>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function () {

  // ── DataTable ──────────────────────────────────────────────────
  var table = $('#acc-table').DataTable({
    ajax: { url: '<?= site_url('erp/accessories/list') ?>', type: 'GET' },
    columns: [
      { data: 0 }, { data: 1 }, { data: 2 },
      { data: 3 }, { data: 4 }, { data: 5, orderable: false }
    ],
    order: [[0, 'desc']],
    language: { search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data', zeroRecords: 'Tidak ada data' },
    responsive: true
  });

  // ── Tambah ─────────────────────────────────────────────────────
  $('#form-add-acc').on('submit', function (e) {
    e.preventDefault();
    var btn = $('#btn-add-acc').prop('disabled', true).html('<i class="feather icon-loader"></i>');
    $.ajax({
      url:  '<?= site_url('erp/accessories/store') ?>',
      type: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      success: function (res) {
        $('input[name="csrf_token"]').val(res.csrf_hash);
        if (res.error) { toastr.error(res.error); }
        else {
          toastr.success(res.result);
          $('.add-modal-data').modal('hide');
          $('#form-add-acc')[0].reset();
          table.ajax.reload();
        }
      },
      complete: function () { btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i>Simpan'); }
    });
  });

  // ── Buka Edit Modal ────────────────────────────────────────────
  $(document).on('click', '[data-target=".edit-modal-data"]', function () {
    var fieldId = $(this).data('field_id');
    $('#edit-modal-content').html('<div class="text-center p-4"><i class="feather icon-loader"></i> Loading...</div>');
    $.get('<?= site_url('erp/accessories/read') ?>', { field_id: fieldId }, function (html) {
      $('#edit-modal-content').html(html);
    });
  });

  // ── Submit Edit ────────────────────────────────────────────────
  $(document).on('submit', '#form-edit-acc', function (e) {
    e.preventDefault();
    var btn = $(this).find('[type=submit]').prop('disabled', true);
    $.ajax({
      url:  '<?= site_url('erp/accessories/update') ?>',
      type: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      success: function (res) {
        $('input[name="csrf_token"]').val(res.csrf_hash);
        if (res.error) { toastr.error(res.error); }
        else {
          toastr.success(res.result);
          $('.edit-modal-data').modal('hide');
          table.ajax.reload();
        }
      },
      complete: function () { btn.prop('disabled', false); }
    });
  });

  // ── Toggle Publish ─────────────────────────────────────────────
  $(document).on('click', '.btn-toggle-publish', function () {
    var id = $(this).data('id');
    var csrfHash = $('input[name="csrf_token"]').first().val() || '<?= csrf_hash() ?>';
    $.post('<?= site_url('erp/accessories/toggle-publish') ?>', {
      id: id, csrf_token: csrfHash
    }, function (res) {
      $('input[name="csrf_token"]').val(res.csrf_hash);
      if (res.error) { toastr.error(res.error); }
      else { toastr.success(res.result); table.ajax.reload(); }
    }, 'json');
  });

  // ── Delete ─────────────────────────────────────────────────────
  var deleteId = '';
  $(document).on('click', '.delete', function () {
    deleteId = $(this).data('record-id');
  });
  $('#btn-confirm-delete').on('click', function (e) {
    e.preventDefault();
    $.get('<?= site_url('erp/accessories/delete') ?>', { _token: deleteId, type: 'delete_record' }, function (res) {
      if (res.error) { toastr.error(res.error); }
      else {
        toastr.success(res.result);
        $('.delete-modal').modal('hide');
        table.ajax.reload();
      }
    }, 'json');
  });

});
</script>
