<?php
use App\Models\UsersModel;
$UsersModel = new UsersModel();
$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$cur_user   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$main_url   = site_url('erp/hutang/');

$init_stats        = $initial_stats ?? ['total_hutang' => 0, 'total_bayar' => 0, 'sisa_hutang' => 0, 'total_count' => 0, 'lunas_count' => 0, 'pct_bayar' => 0];
$init_total_hutang = $init_stats['total_hutang'] ?? 0;
$init_total_bayar  = $init_stats['total_bayar'] ?? 0;
$init_sisa_hutang  = $init_stats['sisa_hutang'] ?? 0;
$init_total_count  = $init_stats['total_count'] ?? 0;
$init_lunas_count  = $init_stats['lunas_count'] ?? 0;
$init_pct          = $init_stats['pct_bayar'] ?? ($init_total_hutang > 0 ? min(round(($init_total_bayar / $init_total_hutang) * 100), 100) : 0);
?>
<style>
/* Stat Cards Styles - Sesuai Benchmark Views/erp/bugs */
.exp-stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 16px 20px;
    box-shadow: 0 1px 5px rgba(0, 0, 0, .07);
    border: none;
    transition: transform .15s ease-in-out;
}
.exp-stat-card:hover {
    transform: translateY(-2px);
}
.exp-stat-label {
    font-size: 11px;
    color: #8492a6;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .5px;
}
.exp-stat-value {
    font-size: 22px;
    font-weight: 700;
    margin-top: 4px;
}
.exp-stat-sub {
    font-size: 11px;
    color: #8492a6;
    margin-top: 2px;
}
.form-label-sm {
    font-size: 12px;
    font-weight: 600;
    color: #4e5d78;
}
.rp-format {
    font-weight: 600;
}
.table-hutang th {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #475569;
    background: #f8fafc;
    border-top: none;
}
.table-hutang td {
    vertical-align: middle;
    font-size: 13px;
}
</style>

<!-- Header & Toolbar -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:12px;">
      <div>
        <h4 class="mb-1 font-weight-bold" style="color:#1a202c;">
          <i class="feather icon-credit-card mr-2 text-danger"></i>Piutang & Hutang Perusahaan
        </h4>
        <p class="text-muted mb-0" style="font-size:13px;">
          Pencatatan kewajiban & hutang perusahaan — pantau total hutang, riwayat pembayaran cicilan, dan sisa hutang
        </p>
      </div>
      <?php if (!empty($can_add)): ?>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;height:38px;padding:0 18px;">
        <i class="feather icon-plus mr-1"></i> Tambah Hutang Baru
      </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Stats Strip (4 Kolom Sesuai Benchmark ui-ux-design) -->
<div class="row mb-3" id="stats_row">
  <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Total Hutang</div>
      <div class="exp-stat-value text-danger" id="stat_total_hutang">Rp <?= number_format($init_total_hutang, 0, ',', '.') ?></div>
      <div class="exp-stat-sub" id="stat_count"><?= $init_total_count ?> catatan hutang aktif</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Sudah Dibayar</div>
      <div class="exp-stat-value text-success" id="stat_total_bayar">Rp <?= number_format($init_total_bayar, 0, ',', '.') ?></div>
      <div class="exp-stat-sub" id="stat_lunas"><?= $init_lunas_count ?> dari <?= $init_total_count ?> telah lunas</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Sisa Hutang</div>
      <div class="exp-stat-value" style="color:#f59e0b;" id="stat_sisa_hutang">Rp <?= number_format($init_sisa_hutang, 0, ',', '.') ?></div>
      <div class="exp-stat-sub">Kewajiban belum terlunasi</div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6 col-sm-6 mb-2">
    <div class="exp-stat-card">
      <div class="exp-stat-label">Tingkat Pelunasan</div>
      <div class="exp-stat-value text-primary" id="stat_pct"><?= $init_pct ?>%</div>
      <div class="exp-stat-sub" id="stat_pct_sub">Rasio pembayaran selesai</div>
    </div>
  </div>
</div>

<!-- Collapsible Form Tambah Hutang -->
<?php if (!empty($can_add)): ?>
<div id="accordion">
  <div id="add_form" class="collapse" data-parent="#accordion">
    <div class="card mb-3" style="border-radius:12px;box-shadow:0 1px 5px rgba(0,0,0,.07);border:none;">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom:1px solid rgba(0,0,0,.06);border-radius:12px 12px 0 0;">
        <h6 class="m-0 font-weight-bold" style="color:#2e3a59;">
          <i class="feather icon-plus-circle mr-2 text-primary"></i>Tambah Catatan Hutang Baru
        </h6>
        <a data-toggle="collapse" href="#add_form" class="collapsed btn btn-sm btn-light-secondary"><i class="feather icon-minus mr-1"></i>Tutup</a>
      </div>
      <div class="card-body">
        <?php $attributes = ['id' => 'form_add_hutang', 'autocomplete' => 'off']; ?>
        <?= form_open('erp/hutang/add', $attributes); ?>
          <div class="row">
            <div class="col-md-4">
              <div class="form-group">
                <label class="form-label-sm">Nama Kreditor / Pemberi Pinjaman <span class="text-danger">*</span></label>
                <input class="form-control form-control-sm" name="judul_hutang" placeholder="Contoh: Bank Mandiri / PT Vendor / Bpk Ahmad" type="text" required style="border-radius:8px;height:38px;">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="form-label-sm">Jumlah Hutang <span class="text-danger">*</span></label>
                <div class="input-group input-group-sm">
                  <div class="input-group-prepend"><span class="input-group-text font-weight-bold" style="border-radius:8px 0 0 8px;">Rp</span></div>
                  <input class="form-control rp-format" name="jumlah_hutang" placeholder="200.000.000" type="text" required style="border-radius:0 8px 8px 0;height:38px;font-size:14px;">
                </div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="form-label-sm">Tanggal Pinjaman / Hutang <span class="text-danger">*</span></label>
                <input class="form-control form-control-sm" name="tanggal_hutang" type="date" required value="<?= date('Y-m-d') ?>" style="border-radius:8px;height:38px;">
              </div>
            </div>
            <div class="col-md-12">
              <div class="form-group">
                <label class="form-label-sm">Keterangan / Keperluan Pinjaman</label>
                <textarea class="form-control form-control-sm" name="keterangan" rows="2" placeholder="Catatan tambahan (keperluan modal kerja, pembelian unit laptop, dll)..." style="border-radius:8px;"></textarea>
              </div>
            </div>
          </div>
          <div class="text-right">
            <button type="reset" class="btn btn-sm btn-light mr-2" data-toggle="collapse" href="#add_form" style="border-radius:8px;padding:8px 16px;">Batal</button>
            <button type="submit" class="btn btn-sm btn-primary" id="btn_save_hutang" style="border-radius:8px;padding:8px 20px;font-weight:600;"><i class="feather icon-save mr-1"></i>Simpan Data</button>
          </div>
        <?= form_close(); ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Search & Filter Bar (Benchmark Views/erp/bugs) -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="d-flex align-items-center gap-2 flex-wrap" style="gap:10px;">
      <div style="flex:1;min-width:200px;position:relative;">
        <input type="text" id="filter_search" class="form-control form-control-sm" placeholder="Cari kreditor atau keterangan..." style="border-radius:8px;padding:8px 14px 8px 36px;border:1.5px solid #e2e8f0;font-size:13px;height:38px;" />
        <i class="feather icon-search text-muted" style="position:absolute;left:12px;top:11px;font-size:14px;"></i>
      </div>
      <div style="width:190px;">
        <select id="filter_status" class="form-control form-control-sm" style="border-radius:8px;font-size:13px;height:38px;border:1.5px solid #e2e8f0;">
          <option value="">Semua Status</option>
          <option value="Belum Lunas">Belum Lunas</option>
          <option value="Lunas">Lunas</option>
        </select>
      </div>
      <button type="button" id="btn_reset_filter" class="btn btn-light-secondary btn-sm" style="border-radius:8px;height:38px;padding:0 14px;font-weight:600;">
        <i class="feather icon-refresh-cw mr-1"></i>Reset
      </button>
    </div>
  </div>
</div>

<!-- Datatable List -->
<div class="card" style="border-radius:12px;box-shadow:0 1px 5px rgba(0,0,0,.07);border:none;">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-striped table-hutang mb-0" id="tbl_hutang" style="width:100%">
        <thead>
          <tr>
            <th>Kreditor / Judul</th>
            <th class="text-right">Total Hutang</th>
            <th class="text-right">Sudah Bayar</th>
            <th class="text-right">Sisa Hutang</th>
            <th style="min-width:140px;">Progress</th>
            <th class="text-center">Status</th>
            <th>Tanggal</th>
            <th class="text-center" style="width:110px;">Aksi</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Detail & Riwayat Pembayaran -->
<div class="modal fade" id="modal_detail" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 10px 25px rgba(0,0,0,.15);">
      <div class="modal-header bg-white py-3" style="border-bottom:1px solid #e2e8f0;border-radius:14px 14px 0 0;">
        <h5 class="modal-title font-weight-bold text-dark" id="modal_detail_title">
          <i class="feather icon-credit-card mr-2 text-primary"></i>Detail Hutang & Pembayaran
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-4" id="modal_detail_body">
        <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Edit Hutang -->
<div class="modal fade" id="modal_edit" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-md" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 10px 25px rgba(0,0,0,.15);">
      <div class="modal-header bg-white py-3" style="border-bottom:1px solid #e2e8f0;border-radius:14px 14px 0 0;">
        <h5 class="modal-title font-weight-bold text-dark">
          <i class="feather icon-edit mr-2 text-warning"></i>Edit Catatan Hutang
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <?php $attributes = ['id' => 'form_edit_hutang']; ?>
      <?= form_open('erp/hutang/update', $attributes); ?>
        <input type="hidden" name="hutang_id" id="edit_hutang_id">
        <div class="modal-body p-4">
          <div class="form-group">
            <label class="form-label-sm">Nama Kreditor / Judul Pinjaman <span class="text-danger">*</span></label>
            <input class="form-control" name="judul_hutang" id="edit_judul" type="text" required style="border-radius:8px;">
          </div>
          <div class="form-group">
            <label class="form-label-sm">Jumlah Hutang Awal <span class="text-danger">*</span></label>
            <div class="input-group">
              <div class="input-group-prepend"><span class="input-group-text font-weight-bold" style="border-radius:8px 0 0 8px;">Rp</span></div>
              <input class="form-control rp-format" name="jumlah_hutang" id="edit_jumlah" type="text" required style="border-radius:0 8px 8px 0;">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label-sm">Tanggal Pinjaman <span class="text-danger">*</span></label>
            <input class="form-control" name="tanggal_hutang" id="edit_tanggal" type="date" required style="border-radius:8px;">
          </div>
          <div class="form-group">
            <label class="form-label-sm">Keterangan</label>
            <textarea class="form-control" name="keterangan" id="edit_keterangan" rows="2" style="border-radius:8px;"></textarea>
          </div>
        </div>
        <div class="modal-footer bg-light" style="border-top:1px solid #e2e8f0;border-radius:0 0 14px 14px;">
          <button type="button" class="btn btn-sm btn-light" data-dismiss="modal" style="border-radius:8px;">Batal</button>
          <button type="submit" class="btn btn-sm btn-warning font-weight-bold text-white" style="border-radius:8px;padding:7px 18px;"><i class="feather icon-save mr-1"></i>Perbarui</button>
        </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {
    var main_url = '<?= site_url('erp/hutang/') ?>';

    function fmtRp(n) {
        n = parseInt(n) || 0;
        return 'Rp ' + n.toLocaleString('id-ID');
    }

    function updateCSRF(hash) {
        if (hash) {
            $('input[name="csrf_token"]').val(hash);
        }
    }

    // Format input ribuan live
    $(document).on('input', '.rp-format', function() {
        var val = $(this).val().replace(/\D/g, '');
        $(this).val(val.replace(/\B(?=(\d{3})+(?!\d))/g, '.'));
    });

    function applyStats(stats) {
        if (!stats) return;
        $('#stat_total_hutang').text(fmtRp(stats.total_hutang));
        $('#stat_total_bayar').text(fmtRp(stats.total_bayar));
        $('#stat_sisa_hutang').text(fmtRp(stats.sisa_hutang));
        $('#stat_count').text((stats.total_count || 0) + ' catatan hutang aktif');
        $('#stat_lunas').text((stats.lunas_count || 0) + ' dari ' + (stats.total_count || 0) + ' telah lunas');
        
        var pct = stats.pct_bayar !== undefined ? stats.pct_bayar : (stats.total_hutang > 0 ? Math.min(Math.round(stats.total_bayar / stats.total_hutang * 100), 100) : 0);
        $('#stat_pct').text(pct + '%');
    }

    // Manual stats loader for explicit refresh
    window.loadStats = function() {
        $.getJSON(main_url + 'stats', function(d) {
            applyStats(d);
        });
    };

    // Init datatable
    var tbl = $('#tbl_hutang').DataTable({
        bDestroy: true,
        responsive: true,
        dom: '<"top">rt<"bottom d-flex justify-content-between align-items-center p-3"ip><"clear">',
        ajax: {
            url: main_url + 'list',
            type: 'GET',
            dataSrc: function(json) {
                if (json.csrf_hash) {
                    updateCSRF(json.csrf_hash);
                }
                if (json.stats) {
                    applyStats(json.stats);
                }
                return json.data || [];
            }
        },
        columns: [
            {data: 0},
            {data: 1, className: 'text-right'},
            {data: 2, className: 'text-right'},
            {data: 3, className: 'text-right'},
            {data: 4},
            {data: 5, className: 'text-center'},
            {data: 6},
            {data: 7, orderable: false, className: 'text-center'}
        ],
        language: {
            zeroRecords: '<div class="text-center py-4 text-muted"><i class="feather icon-info mr-1"></i>Belum ada catatan hutang perusahaan.</div>',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            paginate: {
                previous: '<i class="feather icon-chevron-left"></i>',
                next: '<i class="feather icon-chevron-right"></i>'
            }
        },
        drawCallback: function() {
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
            if ($.fn.tooltip) {
                $('[data-toggle="tooltip"]').tooltip();
            }
        }
    });

    // Custom Search Filter
    $('#filter_search').on('keyup', function() {
        tbl.search(this.value).draw();
    });

    $('#filter_status').on('change', function() {
        tbl.column(5).search(this.value).draw();
    });

    $('#btn_reset_filter').on('click', function() {
        $('#filter_search').val('');
        $('#filter_status').val('');
        tbl.search('').column(5).search('').draw();
    });

    // Add Hutang
    $('#form_add_hutang').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var rawInput = form.find('input[name="jumlah_hutang"]');
        var originalVal = rawInput.val();
        
        var rawVal = originalVal.replace(/\./g, '');
        rawInput.val(rawVal);
        
        var btn = $('#btn_save_hutang').prop('disabled', true).text('Menyimpan...');
        $.ajax({
            url: main_url + 'add',
            type: 'POST',
            data: form.serialize() + '&type=add_record',
            dataType: 'json',
            success: function(r) {
                updateCSRF(r.csrf_hash);
                if (r.error) { 
                    toastr.error(r.error); 
                    rawInput.val(originalVal);
                } else { 
                    toastr.success(r.result); 
                    $('#add_form').collapse('hide'); 
                    tbl.ajax.reload(); 
                    loadStats(); 
                    form[0].reset(); 
                }
                btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i>Simpan Data');
            },
            error: function() {
                toastr.error('Terjadi kesalahan koneksi.');
                rawInput.val(originalVal);
                btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i>Simpan Data');
            }
        });
    });

    // Edit Hutang
    window.editHutang = function(id, judul, jumlah, tanggal, ket) {
        $('#edit_hutang_id').val(id);
        $('#edit_judul').val(judul);
        $('#edit_jumlah').val(parseInt(jumlah).toLocaleString('id-ID').replace(/,/g, '.'));
        $('#edit_tanggal').val(tanggal);
        $('#edit_keterangan').val(ket);
        $('#modal_edit').modal('show');
    };
    
    $('#form_edit_hutang').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var rawInput = $('#edit_jumlah');
        var originalVal = rawInput.val();
        
        var rawVal = originalVal.replace(/\./g, '');
        rawInput.val(rawVal);
        
        $.ajax({
            url: main_url + 'update',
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

    // Delete Hutang
    window.deleteHutang = function(id) {
        if (!confirm('Yakin hapus hutang ini beserta seluruh riwayat pembayarannya?')) return;
        $.ajax({
            url: main_url + 'delete',
            type: 'POST',
            data: { hutang_id: id, 'csrf_token': $('input[name="csrf_token"]').first().val() },
            dataType: 'json',
            success: function(r) {
                updateCSRF(r.csrf_hash);
                if (r.error) {
                    toastr.error(r.error);
                } else {
                    toastr.success(r.result);
                    tbl.ajax.reload();
                    loadStats();
                }
            }
        });
    };

    // Show Detail & Riwayat Pembayaran
    window.showDetail = function(id) {
        $('#modal_detail_body').html('<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>');
        $('#modal_detail').modal('show');
        $.getJSON(main_url + 'detail?id=' + id, function(d) {
            updateCSRF(d.csrf_hash);
            if (d.error) {
                $('#modal_detail_body').html('<div class="alert alert-danger">' + d.error + '</div>');
                return;
            }
            var h = d.hutang;
            var totalHutangAkhir = d.total_hutang_akhir || parseInt(h.jumlah_hutang);
            var pct = totalHutangAkhir > 0 ? Math.min(Math.round(d.total_bayar / totalHutangAkhir * 100), 100) : 0;
            var bc = d.sisa <= 0 ? 'success' : (pct >= 50 ? 'warning' : 'danger');
            $('#modal_detail_title').html('<i class="feather icon-credit-card mr-2 text-primary"></i>' + $('<div>').text(h.judul_hutang).html());

            var rows = '';
            $.each(d.bayars, function(i, b) {
                var tipe = b.tipe || 'bayar';
                var badge = tipe === 'tambah' 
                    ? '<span class="badge badge-light-danger" style="font-weight:600;">Hutang Tambahan</span>' 
                    : '<span class="badge badge-light-success" style="font-weight:600;">Pembayaran Cicilan</span>';
                var amountSign = tipe === 'tambah' ? '+' : '-';
                var amountColor = tipe === 'tambah' ? 'text-danger' : 'text-success';

                var deleteBtn = d.can_delete ? '<button class="btn btn-xs btn-light-danger" onclick="deleteBayar(' + b.bayar_id + ',' + id + ')" title="Hapus"><i class="feather icon-x"></i></button>' : '-';

                rows += '<tr>' +
                    '<td class="text-center">' + (i+1) + '</td>' +
                    '<td>' + b.tanggal_bayar + '</td>' +
                    '<td>' + badge + '</td>' +
                    '<td class="' + amountColor + ' font-weight-bold text-right">' + amountSign + ' Rp ' + parseInt(b.jumlah).toLocaleString('id-ID') + '</td>' +
                    '<td>' + (b.catatan ? $('<div>').text(b.catatan).html() : '<span class="text-muted">-</span>') + '</td>' +
                    '<td class="text-center">' + deleteBtn + '</td>' +
                    '</tr>';
            });

            var actionFormsHtml = '';
            if (d.can_add) {
                actionFormsHtml = `
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card h-100" style="border-radius:10px;border:1px solid #22c55e;background:#f9fdfa;">
                            <div class="card-body py-3">
                                <h6 class="font-weight-bold mb-3 text-success"><i class="feather icon-check-circle mr-1"></i>Catat Pembayaran Cicilan</h6>
                                <form id="form_bayar_${id}">
                                    <input type="hidden" name="hutang_id" value="${id}">
                                    <div class="form-group mb-2">
                                        <label class="form-label-sm">Jumlah Pembayaran <span class="text-danger">*</span></label>
                                        <div class="input-group input-group-sm">
                                            <div class="input-group-prepend"><span class="input-group-text font-weight-bold">Rp</span></div>
                                            <input class="form-control rp-format" name="jumlah_bayar" placeholder="Contoh: 10.000.000" type="text" required style="border-radius:0 8px 8px 0;height:36px;font-weight:600;">
                                        </div>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="form-label-sm">Tanggal Bayar <span class="text-danger">*</span></label>
                                        <input class="form-control form-control-sm" name="tanggal_bayar" type="date" required value="${new Date().toISOString().split('T')[0]}" style="border-radius:8px;height:36px;">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="form-label-sm">Catatan / No. Bukti Transfer</label>
                                        <input class="form-control form-control-sm" name="catatan_bayar" type="text" placeholder="Cicilan ke-1 / Trf BCA" style="border-radius:8px;height:36px;">
                                    </div>
                                    <div class="text-right">
                                        <button type="submit" class="btn btn-sm btn-success" style="border-radius:8px;font-weight:600;padding:7px 18px;"><i class="feather icon-check mr-1"></i>Simpan Pembayaran</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card h-100" style="border-radius:10px;border:1px solid #ea3838;background:#fdf9f9;">
                            <div class="card-body py-3">
                                <h6 class="font-weight-bold mb-3 text-danger"><i class="feather icon-plus-circle mr-1"></i>Catat Penambahan Hutang</h6>
                                <form id="form_tambah_${id}">
                                    <input type="hidden" name="hutang_id" value="${id}">
                                    <div class="form-group mb-2">
                                        <label class="form-label-sm">Jumlah Hutang Tambahan <span class="text-danger">*</span></label>
                                        <div class="input-group input-group-sm">
                                            <div class="input-group-prepend"><span class="input-group-text font-weight-bold">Rp</span></div>
                                            <input class="form-control rp-format" name="jumlah_tambah" placeholder="Contoh: 5.000.000" type="text" required style="border-radius:0 8px 8px 0;height:36px;font-weight:600;">
                                        </div>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="form-label-sm">Tanggal Tambah <span class="text-danger">*</span></label>
                                        <input class="form-control form-control-sm" name="tanggal_tambah" type="date" required value="${new Date().toISOString().split('T')[0]}" style="border-radius:8px;height:36px;">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="form-label-sm">Catatan / Alasan Penambahan</label>
                                        <input class="form-control form-control-sm" name="catatan_tambah" type="text" placeholder="Tambahan pinjaman operasional" style="border-radius:8px;height:36px;">
                                    </div>
                                    <div class="text-right">
                                        <button type="submit" class="btn btn-sm btn-danger" style="border-radius:8px;font-weight:600;padding:7px 18px;"><i class="feather icon-plus mr-1"></i>Simpan Penambahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                `;
            }

            $('#modal_detail_body').html(`
                <div class="row mb-3">
                    <div class="col-md-4 mb-2">
                        <div class="exp-stat-card text-center" style="box-shadow:none;border:1px solid #e2e8f0;">
                            <div class="exp-stat-label">Total Hutang</div>
                            <div class="exp-stat-value text-danger">Rp ${totalHutangAkhir.toLocaleString('id-ID')}</div>
                            <div class="exp-stat-sub">Pinjaman awal + tambahan</div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-2">
                        <div class="exp-stat-card text-center" style="box-shadow:none;border:1px solid #e2e8f0;">
                            <div class="exp-stat-label">Sudah Dibayar</div>
                            <div class="exp-stat-value text-success">Rp ${d.total_bayar.toLocaleString('id-ID')}</div>
                            <div class="exp-stat-sub">Total akumulasi cicilan</div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-2">
                        <div class="exp-stat-card text-center" style="box-shadow:none;border:1px solid #e2e8f0;">
                            <div class="exp-stat-label">Sisa Hutang</div>
                            <div class="exp-stat-value" style="color:#f59e0b;">Rp ${d.sisa.toLocaleString('id-ID')}</div>
                            <div class="exp-stat-sub">${d.sisa <= 0 ? 'Telah Lunas Sempurna' : 'Sisa wajib dilunasi'}</div>
                        </div>
                    </div>
                </div>
                <div class="card p-3 mb-3" style="border-radius:10px;border:1px solid #e2e8f0;background:#f8fafc;">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="font-weight-bold" style="font-size:12px;color:#475569;">Progress Pelunasan</span>
                        <span class="font-weight-bold text-${bc}" style="font-size:13px;">${pct}%</span>
                    </div>
                    <div class="progress" style="height:10px;border-radius:6px;background:#e2e8f0;">
                        <div class="progress-bar bg-${bc}" style="width:${pct}%;"></div>
                    </div>
                </div>
                <h6 class="font-weight-bold mb-2 text-dark"><i class="feather icon-list mr-1 text-primary"></i>Riwayat Transaksi & Pembayaran</h6>
                <div class="table-responsive mb-3" style="border-radius:8px;border:1px solid #e2e8f0;">
                    <table class="table table-sm table-striped mb-0" id="tbl_bayar_${id}">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center" style="width:40px;">#</th>
                                <th>Tanggal</th>
                                <th>Jenis Transaksi</th>
                                <th class="text-right">Nominal</th>
                                <th>Catatan</th>
                                <th class="text-center" style="width:50px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>${rows || '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada riwayat transaksi pembayaran.</td></tr>'}</tbody>
                    </table>
                </div>
                ${actionFormsHtml}
            `);
            if (typeof feather !== 'undefined') {
                feather.replace();
            }

            $('#form_bayar_' + id).on('submit', function(e) {
                e.preventDefault();
                var form = $(this);
                var rawInput = form.find('input[name="jumlah_bayar"]');
                var originalVal = rawInput.val();
                
                var rawVal = originalVal.replace(/\./g, '');
                rawInput.val(rawVal);
                
                $.ajax({
                    url: main_url + 'add_bayar',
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
                
                var rawVal = originalVal.replace(/\./g, '');
                rawInput.val(rawVal);
                
                $.ajax({
                    url: main_url + 'add_tambah',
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

    window.deleteBayar = function(bayar_id, hutang_id) {
        if (!confirm('Hapus transaksi ini? Data sisa hutang akan otomatis diperhitungkan ulang.')) return;
        $.ajax({
            url: main_url + 'delete_bayar',
            type: 'POST',
            data: { bayar_id: bayar_id, 'csrf_token': $('input[name="csrf_token"]').first().val() },
            dataType: 'json',
            success: function(r) {
                updateCSRF(r.csrf_hash);
                if (r.error) {
                    toastr.error(r.error);
                } else {
                    toastr.success(r.result);
                    showDetail(hutang_id);
                    tbl.ajax.reload();
                    loadStats();
                }
            }
        });
    };
});
</script>
