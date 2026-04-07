<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$UsersModel = new UsersModel();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$isComp     = ($user_info['user_type'] === 'company');
$canAdd     = $isComp || in_array('product_category2', staff_role_resource());
$canEdit    = $isComp || in_array('product_category3', staff_role_resource());
$canDelete  = $isComp || in_array('product_category4', staff_role_resource());
?>

<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div class="row">

      <?php if ($canAdd): ?>
      <!-- ── FORM TAMBAH ─────────────────────────────────────── -->
      <div class="col-md-4">
        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white d-flex align-items-center" style="gap:8px">
            <i class="feather icon-tag"></i>
            <strong>Tambah Diskon</strong>
          </div>
          <div class="card-body">

            <div class="form-group">
              <label><i class="feather icon-type text-primary mr-1"></i> Nama Diskon <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="inp-name" placeholder="cth: Promo Lebaran, Diskon Mahasiswa">
            </div>

            <div class="form-group">
              <label><i class="feather icon-sliders text-info mr-1"></i> Tipe Diskon <span class="text-danger">*</span></label>
              <div class="btn-group btn-group-toggle w-100" data-toggle="buttons" id="typeToggle">
                <label class="btn btn-outline-primary active" id="lbl-persen">
                  <input type="radio" name="disc_type" value="persen" checked> % Persentase
                </label>
                <label class="btn btn-outline-primary" id="lbl-nominal">
                  <input type="radio" name="disc_type" value="nominal"> Rp Nominal
                </label>
              </div>
            </div>

            <div class="form-group">
              <label><i class="feather icon-percent text-success mr-1"></i> Nilai Diskon <span class="text-danger">*</span></label>
              <div class="input-group">
                <div class="input-group-prepend">
                  <span class="input-group-text" id="inp-value-prefix">%</span>
                </div>
                <input type="text" class="form-control" id="inp-value" placeholder="cth: 10">
              </div>
              <small class="text-muted" id="inp-value-hint">Masukkan angka persentase, misal 10 untuk 10%</small>
            </div>

            <div class="row">
              <div class="col-6">
                <div class="form-group">
                  <label><i class="feather icon-shopping-cart text-warning mr-1"></i> Min. Sewa (Rp)</label>
                  <input type="text" class="form-control format-rp" id="inp-min-sewa" placeholder="0 = selalu">
                  <small class="text-muted">0 = tidak ada minimum</small>
                </div>
              </div>
              <div class="col-6">
                <div class="form-group" id="grp-max-diskon">
                  <label><i class="feather icon-shield text-danger mr-1"></i> Maks. Potongan (Rp)</label>
                  <input type="text" class="form-control format-rp" id="inp-max-diskon" placeholder="0 = tak terbatas">
                  <small class="text-muted">0 = tidak ada batas</small>
                </div>
              </div>
            </div>

            <div class="form-group">
              <label><i class="feather icon-calendar text-danger mr-1"></i> Berlaku Sampai</label>
              <input type="date" class="form-control" id="inp-expired" min="<?= date('Y-m-d') ?>">
              <small class="text-muted">Kosongkan jika tidak ada batas waktu</small>
            </div>

            <div class="form-group">
              <label><i class="feather icon-toggle-right text-success mr-1"></i> Status</label>
              <select class="form-control" id="inp-status">
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
              </select>
            </div>

            <div class="form-group">
              <label><i class="feather icon-file-text text-secondary mr-1"></i> Keterangan</label>
              <textarea class="form-control" id="inp-keterangan" rows="2" placeholder="Cth: Khusus sewa > 7 hari, berlaku weekday..."></textarea>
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
              <i class="feather icon-tag text-primary"></i>
              <strong>Daftar Diskon Rental</strong>
            </div>
            <small class="text-muted">
              <i class="feather icon-info" style="font-size:12px"></i>
              Hover nama untuk aksi edit / hapus
            </small>
          </div>
          <div class="card-body">
            <div class="box-datatable table-responsive">
              <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                  <tr>
                    <th><i class="feather icon-tag mr-1"></i> Nama Diskon</th>
                    <th>Tipe</th>
                    <th>Nilai</th>
                    <th><i class="feather icon-calendar mr-1"></i> Berlaku s/d</th>
                    <th>Status</th>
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


<!-- ═══════════════════════════════════════════════════════════
     MODAL EDIT
═══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="editDiskonModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-warning text-white">
        <h5 class="modal-title"><i class="feather icon-edit mr-2"></i>Edit Diskon</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="edit-token">
        <div class="row">
          <div class="col-md-8">
            <div class="form-group">
              <label>Nama Diskon <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="edit-name">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Status</label>
              <select class="form-control" id="edit-status">
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
              </select>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label>Tipe Diskon <span class="text-danger">*</span></label>
              <select class="form-control" id="edit-type" onchange="toggleEditPrefix()">
                <option value="persen">% Persentase</option>
                <option value="nominal">Rp Nominal</option>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Nilai Diskon <span class="text-danger">*</span></label>
              <div class="input-group">
                <div class="input-group-prepend">
                  <span class="input-group-text" id="edit-prefix">%</span>
                </div>
                <input type="text" class="form-control" id="edit-value">
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Berlaku Sampai</label>
              <input type="date" class="form-control" id="edit-expired">
              <small class="text-muted">Kosongkan = tidak ada batas</small>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label>Min. Total Sewa (Rp)</label>
              <input type="text" class="form-control format-rp" id="edit-min-sewa">
              <small class="text-muted">0 = tidak ada minimum</small>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Maks. Potongan (Rp)</label>
              <input type="text" class="form-control format-rp" id="edit-max-diskon">
              <small class="text-muted">0 = tidak ada batas potongan</small>
            </div>
          </div>
        </div>
        <div class="form-group">
          <label>Keterangan</label>
          <textarea class="form-control" id="edit-keterangan" rows="2"></textarea>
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
     JAVASCRIPT
═══════════════════════════════════════════════════════════ -->
<script>
$(document).ready(function () {

  // ── Format Rupiah ──────────────────────────────────────────
  $(document).on('input', '.format-rp', function () {
    var v = this.value.replace(/\D/g, '');
    this.value = v ? parseInt(v).toLocaleString('id-ID') : '';
  });

  function getRaw(val) {
    return parseFloat((val || '0').replace(/\./g, '').replace(/,/g, '.')) || 0;
  }

  // ── Toggle prefix label ────────────────────────────────────
  $('input[name="disc_type"]').on('change', function () {
    var isPersen = ($(this).val() === 'persen');
    $('#inp-value-prefix').text(isPersen ? '%' : 'Rp');
    $('#inp-value-hint').text(isPersen
      ? 'Masukkan angka persentase, misal 10 untuk 10%'
      : 'Masukkan nominal dalam Rupiah, misal 50000');
    if (!isPersen) {
      $('#inp-value').addClass('format-rp');
    } else {
      $('#inp-value').removeClass('format-rp').val($('#inp-value').val().replace(/\./g, ''));
    }
    $('#grp-max-diskon').toggle(isPersen);
  });

  function toggleEditPrefix() {
    var isPersen = ($('#edit-type').val() === 'persen');
    $('#edit-prefix').text(isPersen ? '%' : 'Rp');
  }
  window.toggleEditPrefix = toggleEditPrefix;

  // ── DataTable ──────────────────────────────────────────────
  var dt = $('#xin_table').DataTable({
    ajax: { url: '<?= site_url('erp/diskon/list') ?>', type: 'GET' },
    columns: [
      { data: 0 },
      { data: 1 },
      { data: 2 },
      { data: 3 },
      { data: 4 },
      { data: 5, orderable: false }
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
    var name       = $('#inp-name').val().trim();
    var discType   = $('input[name="disc_type"]:checked').val();
    var value      = getRaw($('#inp-value').val());
    var minSewa    = getRaw($('#inp-min-sewa').val());
    var maxDiskon  = getRaw($('#inp-max-diskon').val());
    var expired    = $('#inp-expired').val();
    var status     = $('#inp-status').val();
    var keterangan = $('#inp-keterangan').val().trim();

    if (!name)    { toastr.error('Nama diskon wajib diisi'); return; }
    if (!value)   { toastr.error('Nilai diskon harus lebih dari 0'); return; }
    if (discType === 'persen' && value > 100) {
      toastr.error('Persentase tidak boleh lebih dari 100%'); return;
    }

    $.post('<?= site_url('erp/diskon/store') ?>', {
      type_action:  'add_record',
      name:         name,
      disc_type:    discType,
      value:        value,
      min_sewa:     minSewa,
      max_diskon:   maxDiskon,
      expired_date: expired,
      status:       status,
      keterangan:   keterangan,
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
    }, function (res) {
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
    $('#inp-name, #inp-value, #inp-min-sewa, #inp-max-diskon, #inp-keterangan').val('');
    $('#inp-expired').val('');
    $('#inp-status').val('aktif');
    $('#inp-value-prefix').text('%');
    $('#inp-value').removeClass('format-rp');
    $('#lbl-persen').addClass('active');
    $('#lbl-nominal').removeClass('active');
    $('input[name="disc_type"][value="persen"]').prop('checked', true);
    $('#grp-max-diskon').show();
  }
  $('#btn-reset').on('click', resetForm);

  // ── EDIT - buka modal ──────────────────────────────────────
  $(document).on('click', '.btn-edit-diskon', function () {
    var $el = $(this);
    $('#edit-token').val($el.data('id'));
    $('#edit-name').val($el.data('name'));
    $('#edit-type').val($el.data('type'));
    toggleEditPrefix();
    $('#edit-value').val($el.data('value'));
    $('#edit-min-sewa').val(parseFloat($el.data('min_sewa')) > 0
      ? parseFloat($el.data('min_sewa')).toLocaleString('id-ID') : '');
    $('#edit-max-diskon').val(parseFloat($el.data('max_diskon')) > 0
      ? parseFloat($el.data('max_diskon')).toLocaleString('id-ID') : '');
    $('#edit-expired').val($el.data('expired') || '');
    $('#edit-status').val($el.data('status'));
    $('#edit-keterangan').val($el.data('keterangan') || '');
    $('#editDiskonModal').modal('show');
  });

  // ── EDIT - simpan ──────────────────────────────────────────
  $('#btn-update').on('click', function () {
    var name = $('#edit-name').val().trim();
    var val  = getRaw($('#edit-value').val());
    if (!name) { toastr.error('Nama wajib diisi'); return; }
    if (!val)  { toastr.error('Nilai diskon harus lebih dari 0'); return; }

    $.post('<?= site_url('erp/diskon/update') ?>', {
      type_action:  'edit_record',
      token:        $('#edit-token').val(),
      name:         name,
      disc_type:    $('#edit-type').val(),
      value:        val,
      min_sewa:     getRaw($('#edit-min-sewa').val()),
      max_diskon:   getRaw($('#edit-max-diskon').val()),
      expired_date: $('#edit-expired').val(),
      status:       $('#edit-status').val(),
      keterangan:   $('#edit-keterangan').val().trim(),
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
    }, function (res) {
      if (res.error) {
        toastr.error(res.error);
      } else {
        toastr.success(res.result);
        $('#editDiskonModal').modal('hide');
        dt.ajax.reload(null, false);
      }
      $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
    }, 'json').fail(function () { toastr.error('Gagal update'); });
  });

  // ── DELETE - pakai modal global ────────────────────────────
  $(document).on('click', '.delete', function () {
    var recordId = $(this).data('record-id');
    $('#delete_record').attr('action', '<?= site_url('erp/diskon/delete') ?>');
    $('#delete_record input[name="_token"]').val(recordId);
    $('#token_type').val(recordId);
    if ($('#delete_record input[name="type"]').length === 0) {
      $('#delete_record').append('<input type="hidden" name="type" value="delete_record">');
    }
    $('#delete_record').off('submit.diskon').on('submit.diskon', function (e) {
      e.preventDefault();
      $.post($(this).attr('action'), $(this).serialize(), function (res) {
        $('.delete-modal').modal('hide');
        if (res.error) {
          toastr.error(res.error);
        } else {
          toastr.success('Diskon berhasil dihapus');
          dt.ajax.reload(null, false);
        }
      }, 'json').fail(function () {
        document.getElementById('delete_record').submit();
      });
    });
  });

});
</script>
