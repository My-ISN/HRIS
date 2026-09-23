<?php 
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$UsersModel = new UsersModel();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<!-- Info Banner -->
<div class="row mb-3">
  <div class="col-12">
    <div class="card shadow-sm border-0" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); color: #fff; border-radius: 12px;">
      <div class="card-body p-3 d-flex align-items-center justify-content-between flex-wrap">
        <div class="d-flex align-items-center mb-2 mb-md-0" style="gap:15px;">
          <div style="background: rgba(255,255,255,0.2); width:48px; height:48px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:24px;">
            🚚
          </div>
          <div>
            <h5 class="text-white mb-1 font-weight-bold">Pengaturan Tarif Ongkir Rent Plan</h5>
            <p class="mb-0 text-white-50 small">
              Konfigurasi rentang jarak pengiriman (km) beserta tarif <strong>Antar Saja</strong> dan <strong>Antar & Jemput</strong>, dapat dibedakan untuk penyewa <strong>Pribadi</strong> dan <strong>Perusahaan</strong>. Tarif ini dibaca langsung oleh <strong>Bot WhatsApp</strong> dan <strong>Form Rental Publik</strong>.
            </p>
          </div>
        </div>
        <div class="badge badge-light-warning text-dark p-2" style="font-size:12px; border-radius:8px;">
          <i class="feather icon-cpu mr-1"></i> Terintegrasi Otomatis dengan Bot WA
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div class="row">

      <?php if(in_array('product_category2', staff_role_resource()) || in_array('rental_shipping', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <!-- Form Tambah -->
      <div class="col-md-4">
        <div class="card shadow-sm" style="border-radius:12px;">
          <div class="card-header bg-primary text-white d-flex align-items-center" style="gap:8px; border-radius:12px 12px 0 0;">
            <i class="fas fa-route"></i>
            <strong>Tambah Range Ongkir</strong>
          </div>
          <div class="card-body">

            <div class="form-row">
              <div class="form-group col-6">
                <label><i class="feather icon-navigation text-info mr-1"></i> Min (km) <span class="text-danger">*</span></label>
                <div class="input-group">
                  <input type="number" step="0.1" min="0" class="form-control" id="input-min-km" placeholder="1" required>
                  <div class="input-group-append"><span class="input-group-text">km</span></div>
                </div>
              </div>
              <div class="form-group col-6">
                <label><i class="feather icon-navigation text-danger mr-1"></i> Max (km) <span class="text-danger">*</span></label>
                <div class="input-group">
                  <input type="number" step="0.1" min="0" class="form-control" id="input-max-km" placeholder="20" required>
                  <div class="input-group-append"><span class="input-group-text">km</span></div>
                </div>
              </div>
            </div>

            <div class="form-group">
              <label><i class="feather icon-tag text-secondary mr-1"></i> Label / Nama Range</label>
              <input type="text" class="form-control" id="input-name" placeholder="Otomatis terisi jika dikosongkan (contoh: 1 - 20 km)">
              <small class="form-text text-muted">Akan digenerate otomatis berdasarkan jarak Min & Max jika tidak diisi manual.</small>
            </div>

            <div class="form-group">
              <label><i class="feather icon-users text-warning mr-1"></i> Jenis Penyewa <span class="text-danger">*</span></label>
              <select class="form-control" id="input-jenis">
                <option value="semua" selected>Semua (Pribadi &amp; Perusahaan)</option>
                <option value="pribadi">Pribadi</option>
                <option value="perusahaan">Perusahaan</option>
              </select>
              <small class="form-text text-muted">Tarif hanya muncul untuk tipe penyewa yang dipilih. Jika rentang jarak yang sama punya tarif khusus, tarif khusus yang dipakai.</small>
            </div>

            <div class="form-group">
              <label><i class="fas fa-truck text-primary mr-1"></i> Tarif Antar Saja (Rp) <span class="text-danger">*</span></label>
              <div class="input-group">
                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                <input type="text" class="form-control format-cost" id="input-cost-antar" placeholder="25.000" required>
              </div>
              <small class="text-muted">Biaya pengiriman satu arah (antar ke lokasi customer). Isi <strong>0</strong> jika gratis.</small>
            </div>

            <div class="form-group">
              <label><i class="fas fa-sync-alt text-success mr-1"></i> Tarif Antar & Jemput (Rp) <span class="text-danger">*</span></label>
              <div class="input-group">
                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                <input type="text" class="form-control format-cost" id="input-cost-jemput" placeholder="55.000" required>
              </div>
              <small class="text-muted">Biaya antar unit saat sewa mulai + jemput unit saat masa sewa selesai. Isi <strong>0</strong> jika gratis.</small>
            </div>

          </div>
          <div class="card-footer text-right" style="border-radius: 0 0 12px 12px;">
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
        <div class="card shadow-sm" style="border-radius:12px;">
          <div class="card-header d-flex align-items-center justify-content-between" style="border-radius:12px 12px 0 0;">
            <div class="d-flex align-items-center" style="gap:8px;">
              <i class="fas fa-list text-primary"></i>
              <strong>Daftar Range Ongkir</strong>
            </div>
            <span class="badge badge-light-primary"><i class="feather icon-info mr-1"></i>Urut berdasarkan Jarak (km)</span>
          </div>
          <div class="card-body">
            <div class="box-datatable table-responsive">
              <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                  <tr>
                    <th><i class="fas fa-route mr-1"></i> Range Jarak (km)</th>
                    <th><i class="feather icon-users mr-1 text-warning"></i> Jenis Penyewa</th>
                    <th><i class="fas fa-truck mr-1 text-primary"></i> Antar Saja</th>
                    <th><i class="fas fa-sync-alt mr-1 text-success"></i> Antar & Jemput</th>
                    <th style="width: 90px; text-align:center;">Aksi</th>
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

<!-- Edit Modal -->
<div class="modal fade" id="editBiayaModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:12px;">
      <div class="modal-header bg-primary text-white" style="border-radius:12px 12px 0 0;">
        <h5 class="modal-title text-white"><i class="fas fa-edit mr-1"></i> Edit Range Ongkir</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>×</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="edit-token">
        
        <div class="form-row">
          <div class="form-group col-6">
            <label><i class="feather icon-navigation text-info mr-1"></i> Min (km) <span class="text-danger">*</span></label>
            <div class="input-group">
              <input type="number" step="0.1" min="0" class="form-control" id="edit-min-km" required>
              <div class="input-group-append"><span class="input-group-text">km</span></div>
            </div>
          </div>
          <div class="form-group col-6">
            <label><i class="feather icon-navigation text-danger mr-1"></i> Max (km) <span class="text-danger">*</span></label>
            <div class="input-group">
              <input type="number" step="0.1" min="0" class="form-control" id="edit-max-km" required>
              <div class="input-group-append"><span class="input-group-text">km</span></div>
            </div>
          </div>
        </div>

        <div class="form-group">
          <label><i class="feather icon-tag text-secondary mr-1"></i> Label / Nama Range</label>
          <input type="text" class="form-control" id="edit-name">
          <small class="form-text text-muted">Contoh: 1 - 20 km (atau nama wilayah khusus)</small>
        </div>

        <div class="form-group">
          <label><i class="feather icon-users text-warning mr-1"></i> Jenis Penyewa <span class="text-danger">*</span></label>
          <select class="form-control" id="edit-jenis">
            <option value="semua">Semua (Pribadi &amp; Perusahaan)</option>
            <option value="pribadi">Pribadi</option>
            <option value="perusahaan">Perusahaan</option>
          </select>
        </div>

        <div class="form-group">
          <label><i class="fas fa-truck text-primary mr-1"></i> Tarif Antar Saja (Rp) <span class="text-danger">*</span></label>
          <div class="input-group">
            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
            <input type="text" class="form-control format-cost" id="edit-cost-antar" required>
          </div>
        </div>

        <div class="form-group">
          <label><i class="fas fa-sync-alt text-success mr-1"></i> Tarif Antar & Jemput (Rp) <span class="text-danger">*</span></label>
          <div class="input-group">
            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
            <input type="text" class="form-control format-cost" id="edit-cost-jemput" required>
          </div>
        </div>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="btn-update-biaya">
          <i class="fas fa-save mr-1"></i> Simpan Perubahan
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

  // ── Auto-generate label on change ────────────────────────────────────
  $('#input-min-km, #input-max-km').on('input change', function() {
    var min = $('#input-min-km').val();
    var max = $('#input-max-km').val();
    if (min !== '' && max !== '' && !$('#input-name').data('user-edited')) {
      $('#input-name').val(min + ' - ' + max + ' km');
    }
  });

  $('#input-name').on('input', function() {
    $(this).data('user-edited', $(this).val().trim() !== '');
  });

  // ── DataTable ────────────────────────────────────────────────────────
  var dt = $('#xin_table').DataTable({
    ajax: { url: '<?= site_url("erp/types/biaya_kirim_list") ?>', type: 'GET' },
    columns: [
      { data: 0 },
      { data: 1 },
      { data: 2 },
      { data: 3 },
      { data: 4, className: 'text-center' }
    ],
    dom: '<"row align-items-center mb-2"<"col-sm-6"l><"col-sm-6 text-right"B>>' +
         '<"row"<"col-sm-12"f>>' +
         '<"row"<"col-sm-12"tr>>' +
         '<"row align-items-center mt-2"<"col-sm-5"i><"col-sm-7"p>>',
    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
    pageLength: 10,
    language: { url: '<?= base_url() ?>/assets/json/en.json' },
    order: [],
    buttons: [
      { extend: 'copy',  text: '<i class="feather icon-copy"></i>',      titleAttr: 'Copy'  },
      { extend: 'csv',   text: '<i class="feather icon-file-text"></i>', titleAttr: 'CSV'   },
      { extend: 'excel', text: '<i class="feather icon-file"></i>',      titleAttr: 'Excel' },
      { extend: 'print', text: '<i class="feather icon-printer"></i>',   titleAttr: 'Print' }
    ]
  });

  // ── Tambah ───────────────────────────────────────────────────────────
  $('#btn-save-biaya').on('click', function() {
    var minKm = parseFloat($('#input-min-km').val() || 0);
    var maxKm = parseFloat($('#input-max-km').val() || 0);
    var name = $('#input-name').val().trim();
    var costAntar = getRawCost($('#input-cost-antar').val());
    var costJemput = getRawCost($('#input-cost-jemput').val());

    if ($('#input-max-km').val() === '' || maxKm <= 0) {
      toastr.error('Jarak maksimal (km) wajib diisi lebih dari 0.');
      return;
    }
    if (maxKm < minKm) {
      toastr.error('Jarak maksimal tidak boleh lebih kecil dari jarak minimal.');
      return;
    }
    if ($('#input-cost-antar').val().trim() === '') {
      toastr.error('Tarif Antar Saja wajib diisi (isi 0 jika gratis).');
      return;
    }
    if ($('#input-cost-jemput').val().trim() === '') {
      toastr.error('Tarif Antar & Jemput wajib diisi (isi 0 jika gratis).');
      return;
    }
    if (!name) {
      name = minKm + ' - ' + maxKm + ' km';
    }

    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

    $.post('<?= site_url("erp/types/add_biaya_kirim") ?>', {
      type: 'add_record',
      min_km: minKm,
      max_km: maxKm,
      name: name,
      jenis_penyewa: $('#input-jenis').val(),
      field_one: costAntar,
      field_two: costJemput,
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || '<?= csrf_hash() ?>'
    }, function(res) {
      $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan');
      if (res.error && res.error !== '') {
        toastr.error(res.error);
      } else {
        toastr.success('Range ongkir berhasil ditambahkan');
        $('#input-min-km').val('');
        $('#input-max-km').val('');
        $('#input-name').val('').data('user-edited', false);
        $('#input-cost-antar').val('');
        $('#input-cost-jemput').val('');
        $('#input-jenis').val('semua');
        dt.ajax.reload(null, false);
      }
      if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
    }, 'json').fail(function() {
      $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan');
      toastr.error('Gagal menyimpan data.');
    });
  });

  $('#btn-reset-form').on('click', function() {
    $('#input-min-km').val('');
    $('#input-max-km').val('');
    $('#input-name').val('').data('user-edited', false);
    $('#input-cost-antar').val('');
    $('#input-cost-jemput').val('');
    $('#input-jenis').val('semua');
  });

  // ── Delete - pakai modal global dari modal_erp.php ─────────────────
  var biayaKirimDeleteId = null;

  $(document).on('click', '.delete', function() {
    biayaKirimDeleteId = $(this).data('record-id');
    $('#delete_record').attr('action', '<?= site_url("erp/types/delete_type") ?>');
    $('#delete_record input[name="_token"]').val(biayaKirimDeleteId);
    $('#token_type').val(biayaKirimDeleteId);
    if ($('#delete_record input[name="type"]').length === 0) {
      $('#delete_record').append('<input type="hidden" name="type" value="delete_record">');
    } else {
      $('#delete_record input[name="type"]').val('delete_record');
    }
    $('.delete-modal').modal('show');
  });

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
        '<?= csrf_token() ?>' : $('input[name="<?= csrf_token() ?>"]').val() || '<?= csrf_hash() ?>'
      },
      function(res) {
        $('.delete-modal').modal('hide');
        $btn.prop('disabled', false).text('<?= lang("Main.xin_confirm_del") ?>');
        if (res && res.error && res.error !== '') {
          toastr.error(res.error);
        } else {
          toastr.success('Data ongkir berhasil dihapus');
          if (typeof dt !== 'undefined') dt.ajax.reload(null, false);
        }
        if (res && res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
      },
      'json'
    ).fail(function() {
      $('.delete-modal').modal('hide');
      $btn.prop('disabled', false).text('<?= lang("Main.xin_confirm_del") ?>');
      toastr.error('Gagal menghapus, coba lagi.');
    });
  });

  // ── Edit - buka modal ─────────────────────────────────────────────
  $(document).on('click', '.btn-edit-biaya', function() {
    var token = $(this).data('field_id');
    var minKm = $(this).data('min_km');
    var maxKm = $(this).data('max_km');
    var name = $(this).data('name') || '';
    var cost1 = parseInt($(this).data('cost1')) || 0;
    var cost2 = parseInt($(this).data('cost2')) || 0;
    var jenis = $(this).data('jenis') || 'semua';

    $('#edit-token').val(token);
    $('#edit-jenis').val(jenis);
    $('#edit-min-km').val(minKm !== undefined ? minKm : '');
    $('#edit-max-km').val(maxKm !== undefined ? maxKm : '');
    $('#edit-name').val(name);
    $('#edit-cost-antar').val(cost1.toLocaleString('id-ID'));
    $('#edit-cost-jemput').val(cost2.toLocaleString('id-ID'));
    $('#editBiayaModal').modal('show');
  });

  // ── Edit - simpan ─────────────────────────────────────────────────
  $('#btn-update-biaya').on('click', function() {
    var minKm = parseFloat($('#edit-min-km').val() || 0);
    var maxKm = parseFloat($('#edit-max-km').val() || 0);
    var name = $('#edit-name').val().trim();
    var costAntar = getRawCost($('#edit-cost-antar').val());
    var costJemput = getRawCost($('#edit-cost-jemput').val());

    if ($('#edit-max-km').val() === '' || maxKm <= 0) {
      toastr.error('Jarak maksimal (km) wajib diisi.');
      return;
    }
    if (maxKm < minKm) {
      toastr.error('Jarak maksimal tidak boleh lebih kecil dari jarak minimal.');
      return;
    }
    if ($('#edit-cost-antar').val().trim() === '') {
      toastr.error('Tarif Antar Saja wajib diisi (isi 0 jika gratis).');
      return;
    }
    if ($('#edit-cost-jemput').val().trim() === '') {
      toastr.error('Tarif Antar & Jemput wajib diisi (isi 0 jika gratis).');
      return;
    }
    if (!name) {
      name = minKm + ' - ' + maxKm + ' km';
    }

    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

    $.post('<?= site_url("erp/types/update_biaya_kirim") ?>', {
      token: $('#edit-token').val(),
      min_km: minKm,
      max_km: maxKm,
      name: name,
      jenis_penyewa: $('#edit-jenis').val(),
      field_one: costAntar,
      field_two: costJemput,
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || '<?= csrf_hash() ?>'
    }, function(res) {
      $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Perubahan');
      if (res.error && res.error !== '') {
        toastr.error(res.error);
      } else {
        toastr.success('Range ongkir berhasil diperbarui');
        $('#editBiayaModal').modal('hide');
        dt.ajax.reload(null, false);
      }
      if (res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
    }, 'json').fail(function() {
      $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Perubahan');
      toastr.error('Gagal memperbarui data.');
    });
  });

});
</script>
