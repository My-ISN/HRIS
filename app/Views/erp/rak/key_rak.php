<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$UsersModel = new UsersModel();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$roleRes    = staff_role_resource();
$isComp     = in_array($user_info['user_type'] ?? '', ['company', 'super_user']);
$canAdd     = $isComp || in_array('rental2', $roleRes) || in_array('rent_plan', $roleRes) || in_array('rental1', $roleRes) || in_array('rak_dokumen2', $roleRes) || ($user_info['user_type'] === 'staff');
$canEdit    = $isComp || in_array('rental3', $roleRes) || in_array('rent_plan', $roleRes) || in_array('rental1', $roleRes) || in_array('rak_dokumen3', $roleRes) || ($user_info['user_type'] === 'staff');
$canDelete  = $isComp || in_array('rental4', $roleRes) || in_array('rent_plan', $roleRes) || in_array('rental1', $roleRes) || in_array('rak_dokumen4', $roleRes) || ($user_info['user_type'] === 'staff');

$warnaOptions = [
    'merah'  => ['label' => 'Merah',  'hex' => '#e74c3c', 'emoji' => '🔴'],
    'jingga' => ['label' => 'Jingga', 'hex' => '#e67e22', 'emoji' => '🟠'],
    'kuning' => ['label' => 'Kuning', 'hex' => '#f1c40f', 'emoji' => '🟡'],
    'hijau'  => ['label' => 'Hijau',  'hex' => '#2ecc71', 'emoji' => '🟢'],
    'biru'   => ['label' => 'Biru',   'hex' => '#3498db', 'emoji' => '🔵'],
    'nila'   => ['label' => 'Nila',   'hex' => '#2c3e8c', 'emoji' => '🔵'],
    'ungu'   => ['label' => 'Ungu',   'hex' => '#9b59b6', 'emoji' => '🟣'],
];
?>

<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div class="row">

      <?php if ($canAdd): ?>
      <!-- ── FORM TAMBAH ─────────────────────────────────────── -->
      <div class="col-md-4">
        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white d-flex align-items-center" style="gap:8px">
            <i class="feather icon-archive"></i>
            <strong>Tambah Rak</strong>
          </div>
          <div class="card-body">

            <div class="form-group">
              <label><i class="feather icon-type text-primary mr-1"></i> Nama Rak <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="inp-nama" placeholder="cth: Rak A1, Rak Lantai 2">
            </div>

            <div class="form-group">
              <label><i class="feather icon-droplet text-info mr-1"></i> Warna Map <span class="text-danger">*</span> <small class="text-muted">(bisa pilih lebih dari 1)</small></label>
              <div class="d-flex flex-wrap" style="gap:10px" id="warna-picker">
                <?php foreach ($warnaOptions as $key => $w): ?>
                <label class="warna-item text-center mb-0" style="cursor:pointer;width:60px">
                  <input type="checkbox" name="warna[]" value="<?= $key ?>" class="warna-chk" style="display:none">
                  <div class="warna-bulat mx-auto"
                       style="width:36px;height:36px;border-radius:50%;background:<?= $w['hex'] ?>;
                              border:3px solid transparent;transition:all .2s;box-shadow:none">
                  </div>
                  <small style="font-size:11px"><?= $w['label'] ?></small>
                </label>
                <?php endforeach; ?>
              </div>
              <small class="text-muted mt-1 d-block" id="warna-hint">Belum ada yang dipilih</small>
            </div>

          </div>
          <div class="card-footer text-right">
            <button type="button" class="btn btn-light btn-sm" id="btn-reset">
              <i class="feather icon-refresh-cw mr-1"></i>Reset
            </button>
            <button type="button" class="btn btn-primary btn-sm" id="btn-save">
              <i class="feather icon-save mr-1"></i> Simpan
            </button>
          </div>
        </div>
      </div>
      <?php $col = 'col-md-8'; else: $col = 'col-md-12'; endif; ?>

      <!-- ── TABEL LIST ──────────────────────────────────────── -->
      <div class="<?= $col ?>">
        <div class="card shadow-sm">
          <div class="card-header d-flex align-items-center justify-content-between" style="gap:8px">
            <div class="d-flex align-items-center" style="gap:8px">
              <i class="feather icon-archive text-primary"></i>
              <strong>Daftar Rak Dokumen</strong>
            </div>

          </div>
          <div class="card-body">
            <div class="box-datatable table-responsive">
              <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                  <tr>
                    <th><i class="feather icon-archive mr-1"></i> Nama Rak</th>
                    <th><i class="feather icon-droplet mr-1"></i> Warna Map</th>
                    <th style="width:90px;text-align:center">Aksi</th>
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


<!-- ═══════════════════════════════════════════════════════════
     MODAL EDIT
═══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="editRakModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header bg-warning text-white">
        <h5 class="modal-title"><i class="feather icon-edit mr-2"></i>Edit Rak</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="edit-token">

        <div class="form-group">
          <label>Nama Rak <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="edit-nama">
        </div>

        <div class="form-group">
          <label><i class="feather icon-droplet text-info mr-1"></i> Warna Map <span class="text-danger">*</span> <small class="text-muted">(bisa pilih lebih dari 1)</small></label>
          <div class="d-flex flex-wrap" style="gap:10px" id="edit-warna-picker">
            <?php foreach ($warnaOptions as $key => $w): ?>
            <label class="edit-warna-item text-center mb-0" style="cursor:pointer;width:60px">
              <input type="checkbox" name="edit_warna[]" value="<?= $key ?>" class="edit-warna-chk" style="display:none">
              <div class="edit-warna-bulat mx-auto"
                   style="width:36px;height:36px;border-radius:50%;background:<?= $w['hex'] ?>;
                          border:3px solid transparent;transition:all .2s;box-shadow:none">
              </div>
              <small style="font-size:11px"><?= $w['label'] ?></small>
            </label>
            <?php endforeach; ?>
          </div>
          <small class="text-muted mt-1 d-block" id="edit-warna-hint">Belum ada yang dipilih</small>
        </div>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-warning text-white" id="btn-update">
          <i class="feather icon-save mr-1"></i> Simpan Perubahan
        </button>
      </div>
    </div>
  </div>
</div>


<!-- ═══════════════════════════════════════════════════════════
     MODAL DELETE
═══════════════════════════════════════════════════════════ -->
<div class="modal fade delete-modal" id="deleteRakModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title"><i class="feather icon-trash-2 mr-2"></i>Hapus Rak</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body text-center">
        <i class="feather icon-alert-triangle text-danger" style="font-size:2.5rem"></i>
        <p class="mt-2 mb-0" style="font-size:14px;">Yakin ingin menghapus rak ini beserta warna mapnya?</p>
      </div>
      <div class="modal-footer justify-content-center">
        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger btn-sm" id="btn-confirm-delete">
          <i class="feather icon-trash-2 mr-1"></i> Ya, Hapus
        </button>
      </div>
    </div>
  </div>
</div>


<!-- ═══════════════════════════════════════════════════════════
     JAVASCRIPT
═══════════════════════════════════════════════════════════ -->
<script>
$(document).ready(function () {

  // ── Warna picker — tambah (multi) ─────────────────────────
  $('#warna-picker').on('change', '.warna-chk', function () {
    var $label = $(this).closest('.warna-item');
    if ($(this).is(':checked')) {
      $label.find('.warna-bulat').css({ 'border-color': '#333', 'box-shadow': '0 0 0 3px rgba(0,0,0,0.15)' });
    } else {
      $label.find('.warna-bulat').css({ 'border-color': 'transparent', 'box-shadow': 'none' });
    }
    var dipilih = $('#warna-picker .warna-chk:checked').map(function(){
      return $(this).closest('.warna-item').find('small').text();
    }).get();
    $('#warna-hint').text(dipilih.length ? 'Dipilih: ' + dipilih.join(', ') : 'Belum ada yang dipilih');
  });

  // ── Warna picker — edit (multi) ────────────────────────────
  $('#edit-warna-picker').on('change', '.edit-warna-chk', function () {
    var $label = $(this).closest('.edit-warna-item');
    if ($(this).is(':checked')) {
      $label.find('.edit-warna-bulat').css({ 'border-color': '#333', 'box-shadow': '0 0 0 3px rgba(0,0,0,0.15)' });
    } else {
      $label.find('.edit-warna-bulat').css({ 'border-color': 'transparent', 'box-shadow': 'none' });
    }
    var dipilih = $('#edit-warna-picker .edit-warna-chk:checked').map(function(){
      return $(this).closest('.edit-warna-item').find('small').text();
    }).get();
    $('#edit-warna-hint').text(dipilih.length ? 'Dipilih: ' + dipilih.join(', ') : 'Belum ada yang dipilih');
  });

  function setEditWarna(warnasStr) {
    var arr = (warnasStr || '').toLowerCase().split(',').map(function(s){ return s.trim(); });
    $('#edit-warna-picker .edit-warna-chk').each(function() {
      var val = $(this).val();
      var checked = arr.indexOf(val) !== -1;
      $(this).prop('checked', checked);
      var $bulat = $(this).closest('.edit-warna-item').find('.edit-warna-bulat');
      if (checked) {
        $bulat.css({ 'border-color': '#333', 'box-shadow': '0 0 0 3px rgba(0,0,0,0.15)' });
      } else {
        $bulat.css({ 'border-color': 'transparent', 'box-shadow': 'none' });
      }
    });
    var dipilih = $('#edit-warna-picker .edit-warna-chk:checked').map(function(){
      return $(this).closest('.edit-warna-item').find('small').text();
    }).get();
    $('#edit-warna-hint').text(dipilih.length ? 'Dipilih: ' + dipilih.join(', ') : 'Belum ada yang dipilih');
  }

  // ── DataTable ──────────────────────────────────────────────
  var dt = $('#xin_table').DataTable({
    ajax: { url: '<?= site_url('erp/rak/list') ?>', type: 'GET' },
    columns: [
      { data: 0 },
      { data: 1 },
      { data: 2, orderable: false, className: 'text-center' },
    ],
    dom: '<"row align-items-center mb-2"<"col-sm-6"l><"col-sm-6 text-right"B>>' +
         '<"row"<"col-sm-12"f>>' +
         '<"row"<"col-sm-12"tr>>' +
         '<"row align-items-center mt-2"<"col-sm-5"i><"col-sm-7"p>>',
    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
    pageLength: 10,
    language: { url: '<?= base_url() ?>/assets/json/en.json' },
    order: [[0, 'asc']],
    buttons: [
      { extend: 'copy',  text: '<i class="feather icon-copy"></i>',      titleAttr: 'Copy'  },
      { extend: 'csv',   text: '<i class="feather icon-file-text"></i>', titleAttr: 'CSV'   },
      { extend: 'excel', text: '<i class="feather icon-file"></i>',      titleAttr: 'Excel' },
      { extend: 'print', text: '<i class="feather icon-printer"></i>',   titleAttr: 'Print' }
    ]
  });

  // ── TAMBAH ─────────────────────────────────────────────────
  $('#btn-save').on('click', function () {
    var nama   = $('#inp-nama').val().trim();
    var warnas = $('#warna-picker .warna-chk:checked').map(function(){ return $(this).val(); }).get();

    if (!nama)          { toastr.error('Nama rak wajib diisi'); return; }
    if (!warnas.length) { toastr.error('Pilih minimal 1 warna'); return; }

    var postData = {
      type_action: 'add_record',
      nama_rak:    nama,
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
    };
    // kirim sebagai warna[]
    $.each(warnas, function(i, v){ postData['warna[' + i + ']'] = v; });

    $.post('<?= site_url('erp/rak/store') ?>', postData, function (res) {
      if (res.error) {
        toastr.error(res.error);
      } else {
        toastr.success(res.result);
        resetForm();
        dt.ajax.reload(null, false);
      }
      $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
    }, 'json').fail(function () { toastr.error('Gagal menyimpan'); });
  });

  function resetForm() {
    $('#inp-nama').val('');
    $('#warna-picker .warna-chk').prop('checked', false);
    $('#warna-picker .warna-bulat').css({ 'border-color': 'transparent', 'box-shadow': 'none' });
    $('#warna-hint').text('Belum ada yang dipilih');
  }
  $('#btn-reset').on('click', resetForm);

  // ── EDIT - buka modal ──────────────────────────────────────
  $(document).on('click', '.btn-edit-rak', function () {
    var $el = $(this);
    $('#edit-token').val($el.data('id'));
    $('#edit-nama').val($el.data('nama'));
    setEditWarna($el.data('warna'));
    $('#editRakModal').modal('show');
  });

  // ── EDIT - simpan ──────────────────────────────────────────
  $('#btn-update').on('click', function () {
    var nama   = $('#edit-nama').val().trim();
    var warnas = $('#edit-warna-picker .edit-warna-chk:checked').map(function(){ return $(this).val(); }).get();
    if (!nama)          { toastr.error('Nama rak wajib diisi'); return; }
    if (!warnas.length) { toastr.error('Pilih minimal 1 warna map'); return; }

    var postData = {
      type_action: 'edit_record',
      token:       $('#edit-token').val(),
      nama_rak:    nama,
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
    };
    $.each(warnas, function(i, v){ postData['warna[' + i + ']'] = v; });

    $.post('<?= site_url('erp/rak/update') ?>', postData, function (res) {
      if (res.error) {
        toastr.error(res.error);
      } else {
        toastr.success(res.result);
        $('#editRakModal').modal('hide');
        dt.ajax.reload(null, false);
      }
      $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
    }, 'json').fail(function () { toastr.error('Gagal update'); });
  });

  // ── DELETE ─────────────────────────────────────────────────
  var deleteRakId = null;

  $(document).on('click', '.delete', function () {
    deleteRakId = $(this).data('record-id');
    $('#deleteRakModal').modal('show');
  });

  $('#btn-confirm-delete').on('click', function () {
    if (!deleteRakId) return;
    var id = deleteRakId;
    deleteRakId = null;
    $.post('<?= site_url('erp/rak/delete') ?>', {
      type:    'delete_record',
      _token:  id,
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
    }, function (res) {
      $('#deleteRakModal').modal('hide');
      if (res.error) {
        toastr.error(res.error);
      } else {
        toastr.success(res.result || 'Rak berhasil dihapus');
        dt.ajax.reload(null, false);
      }
      $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
    }, 'json').fail(function () {
      $('#deleteRakModal').modal('hide');
      toastr.error('Gagal menghapus rak');
    });
  });

});
</script>
