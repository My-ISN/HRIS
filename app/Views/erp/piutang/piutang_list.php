<?php
use App\Models\UsersModel;
$UsersModel  = new UsersModel();
$session     = \Config\Services::session();
$usession    = $session->get('sup_username');
$cur_user    = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$main_url    = site_url('erp/');
?>
<style>
.exp-stat-card { background:#fff; border-radius:14px; padding:18px 22px; box-shadow:0 2px 8px rgba(0,0,0,.07); border:none; transition:transform .15s; }
.exp-stat-card:hover { transform:translateY(-2px); }
.exp-stat-label { font-size:11px; color:#8492a6; font-weight:600; text-transform:uppercase; letter-spacing:.5px; }
.exp-stat-value { font-size:24px; font-weight:800; margin-top:6px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:3px; }
.piutang-add-card { border-radius:14px; border:2px dashed #e2e8f0; background:#fafbff; }
.piutang-add-card:hover { border-color:#6366f1; }
.form-label-sm { font-size:13px; font-weight:600; color:#4e5d78; }
.rp-input { max-width:100%; }
.gap-1 { gap:4px; }
</style>

<!-- Header -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;">
      <div>
        <h4 class="mb-0" style="font-weight:800;color:#1a202c;">
          <i class="feather icon-credit-card mr-2 text-success"></i>Catatan Piutang
        </h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola & pantau semua piutang (tagihan ke pihak lain) Anda</p>
      </div>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:9px;font-weight:600;display:inline-flex;align-items:center;height:38px;padding:0 18px;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:5px;"></i> Tambah Piutang
      </a>
    </div>
  </div>
</div>

<?php
$init_stats         = $initial_stats ?? ['total_piutang' => 0, 'total_terima' => 0, 'sisa_piutang' => 0, 'total_count' => 0, 'lunas_count' => 0];
$init_total_piutang = $init_stats['total_piutang'] ?? 0;
$init_total_terima  = $init_stats['total_terima'] ?? 0;
$init_sisa_piutang  = $init_stats['sisa_piutang'] ?? 0;
$init_total_count   = $init_stats['total_count'] ?? 0;
$init_lunas_count   = $init_stats['lunas_count'] ?? 0;
?>

<!-- Stats Cards -->
<div class="row mb-3" id="stats_row">
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Piutang</div>
      <div class="exp-stat-value text-success" id="stat_total_piutang">Rp <?= number_format($init_total_piutang, 0, ',', '.') ?></div>
      <div class="exp-stat-sub" id="stat_count"><?= $init_total_count ?> catatan</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Sudah Diterima</div>
      <div class="exp-stat-value text-primary" id="stat_total_terima">Rp <?= number_format($init_total_terima, 0, ',', '.') ?></div>
      <div class="exp-stat-sub" id="stat_lunas"><?= $init_lunas_count ?> lunas</div>
    </div>
  </div>
  <div class="col-xl col-md-4 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Sisa Piutang</div>
      <div class="exp-stat-value text-warning" id="stat_sisa_piutang">Rp <?= number_format($init_sisa_piutang, 0, ',', '.') ?></div>
      <div class="exp-stat-sub">Yang belum diterima</div>
    </div>
  </div>
</div>

<!-- Add Form Collapsible -->
<div id="accordion">
  <div id="add_form" class="collapse" data-parent="#accordion">
    <div class="card mb-3" style="border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,.07);border:none;">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom:1px solid rgba(0,0,0,.06);border-radius:14px 14px 0 0;">
        <h5 class="m-0 font-weight-bold" style="color:#2e3a59;"><i class="feather icon-plus-circle mr-2 text-primary"></i>Tambah Catatan Piutang</h5>
        <a data-toggle="collapse" href="#add_form" class="collapsed btn btn-sm btn-light-secondary"><i class="feather icon-minus mr-1"></i>Tutup</a>
      </div>
      <div class="card-body">
        <?php $attributes = array('id' => 'form_add_piutang', 'autocomplete' => 'off'); ?>
        <?php echo form_open('erp/piutang/add', $attributes); ?>
          <div class="row">
            <div class="col-md-4">
              <div class="form-group">
                <label class="form-label-sm">Judul Piutang <span class="text-danger">*</span></label>
                <input class="form-control" name="judul_piutang" placeholder="Contoh: Piutang dari Pak Budi" type="text" required>
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="form-label-sm">Jumlah Piutang <span class="text-danger">*</span></label>
                <div class="input-group">
                  <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                  <input class="form-control rp-format" name="jumlah_piutang" placeholder="0" type="text" required>
                </div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="form-label-sm">Tanggal Piutang <span class="text-danger">*</span></label>
                <input class="form-control" name="tanggal_piutang" type="date" required value="<?= date('Y-m-d') ?>">
              </div>
            </div>
            <div class="col-md-12">
              <div class="form-group">
                <label class="form-label-sm">Keterangan</label>
                <textarea class="form-control" name="keterangan" rows="2" placeholder="Opsional — catatan tambahan..."></textarea>
              </div>
            </div>
          </div>
          <div class="text-right">
            <button type="reset" class="btn btn-light mr-2" data-toggle="collapse" href="#add_form">Batal</button>
            <button type="submit" class="btn btn-primary" id="btn_save_piutang"><i class="feather icon-save mr-1"></i>Simpan</button>
          </div>
        <?php echo form_close(); ?>
      </div>
    </div>
  </div>
</div>

<!-- Datatable -->
<div class="card" style="border-radius:14px;box-shadow:0 2px 8px rgba(0,0,0,.06);border:none;">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped table-bordered" id="tbl_piutang" style="width:100%">
        <thead>
          <tr>
            <th>Judul Piutang</th>
            <th>Total Piutang</th>
            <th>Sudah Diterima</th>
            <th>Sisa Piutang</th>
            <th>Progress</th>
            <th>Status</th>
            <th>Tanggal</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Detail & Terima -->
<div class="modal fade" id="modal_detail" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="background:linear-gradient(135deg,#11998e,#38ef7d);border-radius:14px 14px 0 0;">
        <h5 class="modal-title text-white font-weight-bold" id="modal_detail_title"><i class="feather icon-credit-card mr-2"></i>Detail Piutang</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>×</span></button>
      </div>
      <div class="modal-body" id="modal_detail_body">
        <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Edit Piutang -->
<div class="modal fade" id="modal_edit" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-md" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header bg-white" style="border-radius:14px 14px 0 0;">
        <h5 class="modal-title font-weight-bold"><i class="feather icon-edit mr-2 text-warning"></i>Edit Piutang</h5>
        <button type="button" class="close" data-dismiss="modal"><span>×</span></button>
      </div>
      <?php $attributes = array('id' => 'form_edit_piutang'); ?>
      <?php echo form_open('erp/piutang/update', $attributes); ?>
        <input type="hidden" name="piutang_id" id="edit_piutang_id">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label-sm">Judul Piutang <span class="text-danger">*</span></label>
            <input class="form-control" name="judul_piutang" id="edit_judul" type="text" required>
          </div>
          <div class="form-group">
            <label class="form-label-sm">Jumlah Piutang <span class="text-danger">*</span></label>
            <div class="input-group">
              <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
              <input class="form-control rp-format" name="jumlah_piutang" id="edit_jumlah" type="text" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label-sm">Tanggal Piutang <span class="text-danger">*</span></label>
            <input class="form-control" name="tanggal_piutang" id="edit_tanggal" type="date" required>
          </div>
          <div class="form-group">
            <label class="form-label-sm">Keterangan</label>
            <textarea class="form-control" name="keterangan" id="edit_keterangan" rows="2"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-warning text-white"><i class="feather icon-save mr-1"></i>Perbarui</button>
        </div>
      <?php echo form_close(); ?>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {
    var main_url = '<?= site_url('erp/') ?>';

    function fmtRp(n) {
        n = parseInt(n) || 0;
        return 'Rp ' + n.toLocaleString('id-ID');
    }

    function updateCSRF(hash) {
        if (hash) {
            $('input[name="csrf_token"]').val(hash);
        }
    }

    // Format input ribuan
    $(document).on('input', '.rp-format', function() {
        var val = $(this).val().replace(/\D/g,'');
        $(this).val(val.replace(/\B(?=(\d{3})+(?!\d))/g,'.'));
    });

    function applyStats(stats) {
        if (!stats) return;
        $('#stat_total_piutang').text(fmtRp(stats.total_piutang));
        $('#stat_total_terima').text(fmtRp(stats.total_terima));
        $('#stat_sisa_piutang').text(fmtRp(stats.sisa_piutang));
        $('#stat_count').text((stats.total_count || 0) + ' catatan');
        $('#stat_lunas').text((stats.lunas_count || 0) + ' lunas');
    }

    // Manual stats loader for explicit refresh
    window.loadStats = function() {
        $.getJSON(main_url + 'piutang/stats', function(d) {
            applyStats(d);
        });
    };

    // Init datatable
    var tbl = $('#tbl_piutang').DataTable({
        bDestroy: true,
        responsive: true,
        ajax: {
            url: main_url + 'piutang/list',
            type: 'GET',
            dataSrc: function(json) {
                if (json.csrf_hash) {
                    updateCSRF(json.csrf_hash);
                }
                if (json.stats) {
                    applyStats(json.stats);
                }
                if (json.error) {
                    toastr.error(json.error);
                }
                return json.data || [];
            },
            error: function(xhr, error, thrown) {
                console.warn('[Piutang DT AJAX Error]', error, thrown);
                // In case of transient MySQL connection blip on page load, retry once after 1.5s
                setTimeout(function() {
                    if (tbl && $.fn.DataTable.isDataTable('#tbl_piutang')) {
                        tbl.ajax.reload(null, false);
                    }
                }, 1500);
            }
        },
        columns: [
            {data: 0}, {data: 1}, {data: 2}, {data: 3}, {data: 4},
            {data: 5}, {data: 6}, {data: 7, orderable: false}
        ],
        language: { zeroRecords: 'Belum ada catatan piutang.', search: 'Cari:' },
        drawCallback: function() {
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
            if ($.fn.tooltip) {
                $('[data-toggle="tooltip"]').tooltip();
            }
        }
    });

    // Add Piutang
    $('#form_add_piutang').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var rawInput = form.find('input[name="jumlah_piutang"]');
        var originalVal = rawInput.val();

        // Strip dots temporarily for submit
        var rawVal = originalVal.replace(/\./g,'');
        rawInput.val(rawVal);

        var btn = $('#btn_save_piutang').prop('disabled', true).text('Menyimpan...');
        $.ajax({
            url: main_url + 'piutang/add',
            type: 'POST',
            data: form.serialize() + '&type=add_record',
            dataType: 'json',
            success: function(r) {
                updateCSRF(r.csrf_hash);
                if (r.error) {
                    toastr.error(r.error);
                    rawInput.val(originalVal); // restore formatted value on error
                } else {
                    toastr.success(r.result);
                    $('#add_form').collapse('hide');
                    tbl.ajax.reload();
                    loadStats();
                    form[0].reset();
                }
                btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i>Simpan');
            },
            error: function() {
                toastr.error('Terjadi kesalahan koneksi.');
                rawInput.val(originalVal);
                btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i>Simpan');
            }
        });
    });

    // Edit Piutang
    window.editPiutang = function(id, judul, jumlah, tanggal, ket) {
        $('#edit_piutang_id').val(id);
        $('#edit_judul').val(judul);
        $('#edit_jumlah').val(parseInt(jumlah).toLocaleString('id-ID').replace(/,/g,'.'));
        $('#edit_tanggal').val(tanggal);
        $('#edit_keterangan').val(ket);
        $('#modal_edit').modal('show');
    };

    $('#form_edit_piutang').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var rawInput = $('#edit_jumlah');
        var originalVal = rawInput.val();

        var rawVal = originalVal.replace(/\./g,'');
        rawInput.val(rawVal);

        $.ajax({
            url: main_url + 'piutang/update',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(r) {
                updateCSRF(r.csrf_hash);
                if (r.error) {
                    toastr.error(r.error);
                    rawInput.val(originalVal);
                } else {
                    toastr.success(r.result);
                    $('#modal_edit').modal('hide');
                    tbl.ajax.reload();
                    loadStats();
                }
            },
            error: function() {
                toastr.error('Terjadi kesalahan koneksi.');
                rawInput.val(originalVal);
            }
        });
    });

    // Delete Piutang
    window.deletePiutang = function(id) {
        if (!confirm('Yakin hapus piutang ini beserta semua data penerimaannya?')) return;
        $.ajax({
            url: main_url + 'piutang/delete',
            type: 'POST',
            data: { piutang_id: id, 'csrf_token': $('input[name="csrf_token"]').first().val() },
            dataType: 'json',
            success: function(r) {
                updateCSRF(r.csrf_hash);
                if (r.error) { toastr.error(r.error); }
                else { toastr.success(r.result); tbl.ajax.reload(); loadStats(); }
            }
        });
    };

    // Show Detail
    window.showDetail = function(id) {
        $('#modal_detail_body').html('<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>');
        $('#modal_detail').modal('show');
        $.getJSON(main_url + 'piutang/detail?id=' + id, function(d) {
            updateCSRF(d.csrf_hash);
            if (d.error) { $('#modal_detail_body').html('<div class="alert alert-danger">' + d.error + '</div>'); return; }
            var p = d.piutang;
            var totalPiutangAkhir = d.total_piutang_akhir || parseInt(p.jumlah_piutang);
            var pct = totalPiutangAkhir > 0 ? Math.min(Math.round(d.total_terima / totalPiutangAkhir * 100), 100) : 0;
            var bc = d.sisa <= 0 ? 'success' : (pct >= 50 ? 'warning' : 'danger');
            $('#modal_detail_title').html('<i class="feather icon-credit-card mr-2"></i>' + p.judul_piutang);

            var rows = '';
            $.each(d.terimas, function(i, t) {
                var tipe = t.tipe || 'terima';
                var badge = tipe === 'tambah'
                    ? '<span class="badge badge-light-danger">Piutang Tambahan</span>'
                    : '<span class="badge badge-light-success">Penerimaan</span>';
                var amountSign = tipe === 'tambah' ? '+' : '-';
                var amountColor = tipe === 'tambah' ? 'text-danger' : 'text-success';

                rows += '<tr>' +
                    '<td>' + (i+1) + '</td>' +
                    '<td>' + t.tanggal_terima + '</td>' +
                    '<td>' + badge + '</td>' +
                    '<td class="' + amountColor + ' font-weight-bold">' + amountSign + ' Rp ' + parseInt(t.jumlah).toLocaleString('id-ID') + '</td>' +
                    '<td>' + (t.catatan || '-') + '</td>' +
                    '<td><button class="btn btn-xs btn-light-danger" onclick="deleteTerima(' + t.terima_id + ',' + id + ')"><i class="feather icon-x"></i></button></td>' +
                    '</tr>';
            });

            $('#modal_detail_body').html(`
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="exp-stat-card text-center">
                            <div class="exp-stat-label">Total Piutang</div>
                            <div class="exp-stat-value text-success">Rp ${totalPiutangAkhir.toLocaleString('id-ID')}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="exp-stat-card text-center">
                            <div class="exp-stat-label">Sudah Diterima</div>
                            <div class="exp-stat-value text-primary">Rp ${d.total_terima.toLocaleString('id-ID')}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="exp-stat-card text-center">
                            <div class="exp-stat-label">Sisa Piutang</div>
                            <div class="exp-stat-value text-${bc}">Rp ${d.sisa.toLocaleString('id-ID')}</div>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <small class="font-weight-bold">Progress Penagihan</small>
                        <small class="font-weight-bold text-${bc}">${pct}%</small>
                    </div>
                    <div class="progress" style="height:10px;border-radius:6px;">
                        <div class="progress-bar bg-${bc}" style="width:${pct}%"></div>
                    </div>
                </div>
                <hr>
                <h6 class="font-weight-bold mb-3"><i class="feather icon-list mr-1"></i>Riwayat Transaksi</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered" id="tbl_terima_${id}">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Tanggal</th>
                                <th>Tipe</th>
                                <th>Jumlah</th>
                                <th>Catatan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>${rows || '<tr><td colspan="6" class="text-center text-muted">Belum ada riwayat transaksi</td></tr>'}</tbody>
                    </table>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card h-100" style="border-radius:10px;border:2px dashed #28a745;background:#fcfdfc;">
                            <div class="card-body py-3">
                                <h6 class="font-weight-bold mb-3 text-success"><i class="feather icon-minus-circle mr-1"></i>Catat Penerimaan Baru</h6>
                                <form id="form_terima_${id}">
                                    <input type="hidden" name="piutang_id" value="${id}">
                                    <div class="form-group mb-2">
                                        <label class="form-label-sm">Jumlah Diterima <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <input class="form-control rp-format" name="jumlah_terima" placeholder="0" type="text" required>
                                        </div>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="form-label-sm">Tanggal <span class="text-danger">*</span></label>
                                        <input class="form-control" name="tanggal_terima" type="date" required value="${new Date().toISOString().split('T')[0]}">
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="form-label-sm">Catatan</label>
                                        <input class="form-control" name="catatan_terima" type="text" placeholder="Opsional">
                                    </div>
                                    <div class="text-right">
                                        <button type="submit" class="btn btn-sm btn-success"><i class="feather icon-save mr-1"></i>Catat Terima</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card h-100" style="border-radius:10px;border:2px dashed #dc3545;background:#fdfcfc;">
                            <div class="card-body py-3">
                                <h6 class="font-weight-bold mb-3 text-danger"><i class="feather icon-plus-circle mr-1"></i>Catat Piutang Tambahan</h6>
                                <form id="form_tambah_${id}">
                                    <input type="hidden" name="piutang_id" value="${id}">
                                    <div class="form-group mb-2">
                                        <label class="form-label-sm">Jumlah Piutang <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <input class="form-control rp-format" name="jumlah_tambah" placeholder="0" type="text" required>
                                        </div>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="form-label-sm">Tanggal <span class="text-danger">*</span></label>
                                        <input class="form-control" name="tanggal_tambah" type="date" required value="${new Date().toISOString().split('T')[0]}">
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="form-label-sm">Catatan</label>
                                        <input class="form-control" name="catatan_tambah" type="text" placeholder="Opsional">
                                    </div>
                                    <div class="text-right">
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="feather icon-save mr-1"></i>Catat Piutang</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            `);
            feather.replace();

            $('#form_terima_' + id).on('submit', function(e) {
                e.preventDefault();
                var form = $(this);
                var rawInput = form.find('input[name="jumlah_terima"]');
                var originalVal = rawInput.val();

                var rawVal = originalVal.replace(/\./g,'');
                rawInput.val(rawVal);

                $.ajax({
                    url: main_url + 'piutang/add_terima',
                    type: 'POST',
                    data: form.serialize() + '&csrf_token=' + $('input[name="csrf_token"]').first().val(),
                    dataType: 'json',
                    success: function(r) {
                        updateCSRF(r.csrf_hash);
                        if (r.error) {
                            toastr.error(r.error);
                            rawInput.val(originalVal);
                        } else {
                            toastr.success(r.result);
                            showDetail(id);
                            tbl.ajax.reload();
                            loadStats();
                        }
                    },
                    error: function() {
                        toastr.error('Terjadi kesalahan koneksi.');
                        rawInput.val(originalVal);
                    }
                });
            });

            $('#form_tambah_' + id).on('submit', function(e) {
                e.preventDefault();
                var form = $(this);
                var rawInput = form.find('input[name="jumlah_tambah"]');
                var originalVal = rawInput.val();

                var rawVal = originalVal.replace(/\./g,'');
                rawInput.val(rawVal);

                $.ajax({
                    url: main_url + 'piutang/add_tambah',
                    type: 'POST',
                    data: form.serialize() + '&csrf_token=' + $('input[name="csrf_token"]').first().val(),
                    dataType: 'json',
                    success: function(r) {
                        updateCSRF(r.csrf_hash);
                        if (r.error) {
                            toastr.error(r.error);
                            rawInput.val(originalVal);
                        } else {
                            toastr.success(r.result);
                            showDetail(id);
                            tbl.ajax.reload();
                            loadStats();
                        }
                    },
                    error: function() {
                        toastr.error('Terjadi kesalahan koneksi.');
                        rawInput.val(originalVal);
                    }
                });
            });
        });
    };

    window.deleteTerima = function(terima_id, piutang_id) {
        if (!confirm('Hapus data penerimaan ini?')) return;
        $.ajax({
            url: main_url + 'piutang/delete_terima',
            type: 'POST',
            data: { terima_id: terima_id, 'csrf_token': $('input[name="csrf_token"]').first().val() },
            dataType: 'json',
            success: function(r) {
                updateCSRF(r.csrf_hash);
                if (r.error) { toastr.error(r.error); }
                else { toastr.success(r.result); showDetail(piutang_id); tbl.ajax.reload(); loadStats(); }
            }
        });
    };
});
</script>
