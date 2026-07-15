<?php
use App\Models\UsersModel;
$UsersModel  = new UsersModel();
$session     = \Config\Services::session();
$usession    = $session->get('sup_username');
$cur_user    = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$main_url    = site_url('erp/');
$is_company  = ($cur_user['user_type'] == 'company');
$can_write   = $is_company || in_array('bagihasil2', staff_role_resource());
$can_close   = $is_company || in_array('bagihasil3', staff_role_resource());
$can_delete  = $is_company || in_array('bagihasil4', staff_role_resource());
?>
<style>
/* ── Stat Cards (Bugs style) ── */
.bh-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border:none; }
.bh-stat-label { font-size:11px; color:#8492a6; }
.bh-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.bh-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }
/* ── Filter / Searchbar ── */
.bh-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.bh-searchbar input,.bh-searchbar select { flex:1; min-width:160px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.bh-searchbar input:focus,.bh-searchbar select:focus { border-color:#6366f1; }
/* ── Form labels ── */
.fl { font-weight:600; font-size:90%; color:#4e5d78; }
/* ── Tipe-btn toggle ── */
.tipe-btn { cursor:pointer; border-radius:8px; font-size:13px; text-align:center; }
/* ── Confirm modal ── */
#confirmModal .modal-content { border:none; border-radius:14px; }
#confirmModal .modal-icon { font-size:48px; }
</style>

<!-- ── Page header ──────────────────────────────────────────────── -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        <i class="feather icon-trending-up mr-2 text-primary"></i>Bagi Hasil Investor
      </h4>
      <?php if ($can_write): ?>
      <div class="d-flex" style="gap:8px;">
        <a data-toggle="collapse" href="#form_investor" aria-expanded="false" class="collapsed btn btn-outline-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;height:38px;padding:8px 16px;">
          <i data-feather="user-plus" style="width:15px;height:15px;margin-right:4px;"></i> Tambah Investor
        </a>
        <a data-toggle="collapse" href="#form_periode" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;height:38px;padding:8px 16px;">
          <i data-feather="plus-circle" style="width:15px;height:15px;margin-right:4px;"></i> Buat Periode
        </a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ── Stat Cards ────────────────────────────────────────────────── -->
<div class="row mb-3">
  <div class="col-xl col-md-6 col-sm-6 mb-2">
    <div class="bh-stat-card">
      <div class="bh-stat-label">Investor Aktif</div>
      <div class="bh-stat-value text-primary" id="stat_investor">0</div>
      <div class="bh-stat-sub">Total terdaftar</div>
    </div>
  </div>
  <div class="col-xl col-md-6 col-sm-6 mb-2">
    <div class="bh-stat-card">
      <div class="bh-stat-label">Total Modal Terkumpul</div>
      <div class="bh-stat-value text-success" id="stat_modal">Rp 0</div>
      <div class="bh-stat-sub">Semua investor aktif</div>
    </div>
  </div>
  <div class="col-xl col-md-6 col-sm-6 mb-2">
    <div class="bh-stat-card">
      <div class="bh-stat-label">Total Periode</div>
      <div class="bh-stat-value" style="color:#f59e0b;" id="stat_periode">0</div>
      <div class="bh-stat-sub">Draft & Closed</div>
    </div>
  </div>
  <div class="col-xl col-md-6 col-sm-6 mb-2">
    <div class="bh-stat-card">
      <div class="bh-stat-label">Total Sudah Dibagikan</div>
      <div class="bh-stat-value text-danger" id="stat_dibagikan">Rp 0</div>
      <div class="bh-stat-sub">Periode Closed</div>
    </div>
  </div>
</div>

<!-- ── Inline Form: Tambah Investor ────────────────────────────── -->
<?php if ($can_write): ?>
<div id="accordion_investor">
  <div id="form_investor" class="collapse" data-parent="#accordion_investor">
    <div class="card mb-3" style="border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.06);">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom:1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color:#2e3a59;"><i class="feather icon-user-plus mr-2 text-primary"></i><span id="form_investor_title">Tambah Investor</span></h5>
        <a data-toggle="collapse" href="#form_investor" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0"><i class="feather icon-minus mr-1"></i>Tutup</a>
      </div>
      <?= form_open('erp/bagi-hasil/add-investor', ['id' => 'form_add_investor', 'autocomplete' => 'off']); ?>
        <input type="hidden" name="investor_id" id="edit_investor_id">
        <div class="card-body">
          <div class="row">
            <div class="col-md-4">
              <div class="form-group">
                <label class="fl">Nama Investor <span class="text-danger">*</span></label>
                <input class="form-control" name="nama" id="f_nama" type="text" placeholder="Nama lengkap investor" required>
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="fl">No HP</label>
                <input class="form-control" name="no_hp" id="f_no_hp" type="text" placeholder="08xx-xxxx-xxxx">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="fl">Email</label>
                <input class="form-control" name="email" id="f_email" type="email" placeholder="email@contoh.com">
              </div>
            </div>
            <div class="col-md-8">
              <div class="form-group">
                <label class="fl">Alamat</label>
                <textarea class="form-control" name="alamat" id="f_alamat" rows="2" placeholder="Opsional"></textarea>
              </div>
            </div>
            <div class="col-md-4" id="row_status" style="display:none;">
              <div class="form-group">
                <label class="fl">Status</label>
                <select class="form-control" name="status" id="f_status">
                  <option value="aktif">Aktif</option>
                  <option value="nonaktif">Nonaktif</option>
                </select>
              </div>
            </div>
            <div class="col-md-12">
              <div class="form-group">
                <label class="fl">Keterangan</label>
                <textarea class="form-control" name="keterangan" id="f_keterangan" rows="2" placeholder="Catatan tambahan (opsional)"></textarea>
              </div>
            </div>
          </div>
        </div>
        <div class="card-footer text-right bg-white" style="border-top:1px solid rgba(0,0,0,.06);">
          <button type="reset" class="btn btn-light mr-1" onclick="resetInvestorForm('add')">Reset</button>
          <button type="submit" class="btn btn-primary" id="btn_save_investor"><i class="feather icon-save mr-1"></i>Simpan</button>
        </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<!-- ── Inline Form: Buat Periode ───────────────────────────────── -->
<div id="accordion_periode">
  <div id="form_periode" class="collapse" data-parent="#accordion_periode">
    <div class="card mb-3" style="border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.06);">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom:1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color:#2e3a59;"><i class="feather icon-calendar mr-2 text-primary"></i>Buat Periode Bagi Hasil</h5>
        <a data-toggle="collapse" href="#form_periode" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0"><i class="feather icon-minus mr-1"></i>Tutup</a>
      </div>
      <?= form_open('erp/bagi-hasil/create-periode', ['id' => 'form_add_periode', 'autocomplete' => 'off']); ?>
        <div class="card-body">
          <div class="row">
            <div class="col-md-4">
              <div class="form-group">
                <label class="fl">Label Periode <span class="text-danger">*</span></label>
                <input class="form-control" name="periode_label" id="p_label" type="text" placeholder="Contoh: Bagi Hasil Juli 2026" required>
              </div>
            </div>
            <div class="col-md-2">
              <div class="form-group">
                <label class="fl">Tanggal Mulai <span class="text-danger">*</span></label>
                <input class="form-control" name="tanggal_mulai" id="p_mulai" type="date" required>
              </div>
            </div>
            <div class="col-md-2">
              <div class="form-group">
                <label class="fl">Tanggal Selesai <span class="text-danger">*</span></label>
                <input class="form-control" name="tanggal_selesai" id="p_selesai" type="date" required>
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label class="fl">Profit Bersih <span class="text-danger">*</span></label>
                <div class="input-group">
                  <div class="input-group-prepend"><span class="input-group-text" style="background:#f8fafc;">Rp</span></div>
                  <input class="form-control rp-format" name="profit_bersih" id="p_profit" type="text" placeholder="0" required>
                </div>
              </div>
            </div>
            <div class="col-md-12">
              <div class="form-group">
                <label class="fl">Catatan</label>
                <textarea class="form-control" name="catatan" rows="2" placeholder="Opsional"></textarea>
              </div>
            </div>
          </div>
          <div class="alert alert-warning py-2 mb-0" style="font-size:12px;border-radius:8px;">
            <i class="feather icon-info mr-1"></i> Sistem otomatis menghitung <strong>modal tertimbang</strong> (weighted capital) — proporsional sesuai jumlah dan lamanya modal aktif tiap investor.
          </div>
        </div>
        <div class="card-footer text-right bg-white" style="border-top:1px solid rgba(0,0,0,.06);">
          <button type="reset" class="btn btn-light mr-1">Reset</button>
          <button type="submit" class="btn btn-primary" id="btn_save_periode"><i class="feather icon-calculator mr-1"></i>Hitung & Simpan</button>
        </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ── Tabs + Tabel ──────────────────────────────────────────────── -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-header bg-white pb-0" style="border-bottom:none;">
    <ul class="nav nav-tabs" id="bhTabs" role="tablist" style="border-bottom:2px solid #e9ecef;">
      <li class="nav-item">
        <a class="nav-link active" id="tab-investor" data-toggle="tab" href="#panel-investor" role="tab" style="border:none;border-bottom:2px solid transparent;margin-bottom:-2px;font-weight:600;color:#6c757d;padding:12px 20px;">
          <i class="feather icon-users mr-1" style="width:14px;height:14px;"></i> Investor
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" id="tab-periode" data-toggle="tab" href="#panel-periode" role="tab" style="border:none;border-bottom:2px solid transparent;margin-bottom:-2px;font-weight:600;color:#6c757d;padding:12px 20px;">
          <i class="feather icon-bar-chart-2 mr-1" style="width:14px;height:14px;"></i> Periode Bagi Hasil
        </a>
      </li>
    </ul>
  </div>
  <div class="card-body">
    <div class="tab-content">

      <!-- ── Tab Investor ── -->
      <div class="tab-pane fade show active" id="panel-investor" role="tabpanel">
        <!-- Search bar -->
        <div class="card mb-3" style="border-radius:8px;border:none;box-shadow:0 1px 3px rgba(0,0,0,.05);">
          <div class="card-body py-2">
            <div class="bh-searchbar">
              <input type="text" id="search_investor" placeholder="Cari nama, email, no HP investor...">
              <select id="filter_status_investor" style="max-width:180px;">
                <option value="">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
              </select>
            </div>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-striped table-bordered" id="tbl_investor" style="width:100%">
            <thead>
              <tr>
                <th>Nama Investor</th>
                <th>Email</th>
                <th>Modal Aktif</th>
                <th>Transaksi</th>
                <th>Status</th>
                <th style="width:130px;">Aksi</th>
              </tr>
            </thead>
          </table>
        </div>
      </div>

      <!-- ── Tab Periode ── -->
      <div class="tab-pane fade" id="panel-periode" role="tabpanel">
        <!-- Search bar -->
        <div class="card mb-3" style="border-radius:8px;border:none;box-shadow:0 1px 3px rgba(0,0,0,.05);">
          <div class="card-body py-2">
            <div class="bh-searchbar">
              <input type="text" id="search_periode" placeholder="Cari label periode...">
              <select id="filter_status_periode" style="max-width:180px;">
                <option value="">Semua Status</option>
                <option value="draft">Draft</option>
                <option value="closed">Closed</option>
              </select>
            </div>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-striped table-bordered" id="tbl_periode" style="width:100%">
            <thead>
              <tr>
                <th>Periode</th>
                <th>Rentang Tanggal</th>
                <th>Profit Bersih</th>
                <th>Total Modal Tertimbang</th>
                <th>Investor</th>
                <th>Progress Bayar</th>
                <th>Status</th>
                <th style="width:130px;">Aksi</th>
              </tr>
            </thead>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- ════════ MODAL: Transaksi Modal Investor ═══════════════════════ -->
<div class="modal fade" id="modalTrxModal" tabindex="-1">
  <div class="modal-dialog modal-md">
    <div class="modal-content" style="border:none;border-radius:12px;">
      <div class="modal-header" style="background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:12px 12px 0 0;">
        <h5 class="modal-title text-white font-weight-bold"><i class="feather icon-dollar-sign mr-2"></i>Transaksi Modal — <span id="trx_nama"></span></h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>×</span></button>
      </div>
      <?= form_open('erp/bagi-hasil/add-modal-transaction', ['id' => 'form_trx_modal', 'autocomplete' => 'off']); ?>
        <input type="hidden" name="investor_id" id="trx_investor_id">
        <div class="modal-body">
          <div class="form-group">
            <label class="fl">Tipe Transaksi <span class="text-danger">*</span></label>
            <div class="d-flex" style="gap:8px;">
              <label class="btn btn-sm btn-outline-success flex-grow-1 tipe-btn" data-val="setor"><input type="radio" name="tipe" value="setor" style="display:none;"> <i class="feather icon-arrow-down-circle mr-1"></i>Setor Awal</label>
              <label class="btn btn-sm btn-outline-primary flex-grow-1 tipe-btn" data-val="tambah"><input type="radio" name="tipe" value="tambah" style="display:none;"> <i class="feather icon-plus-circle mr-1"></i>Tambah</label>
              <label class="btn btn-sm btn-outline-danger flex-grow-1 tipe-btn" data-val="tarik"><input type="radio" name="tipe" value="tarik" style="display:none;"> <i class="feather icon-minus-circle mr-1"></i>Tarik</label>
            </div>
          </div>
          <div class="form-group">
            <label class="fl">Jumlah <span class="text-danger">*</span></label>
            <div class="input-group">
              <div class="input-group-prepend"><span class="input-group-text" style="background:#f8fafc;">Rp</span></div>
              <input class="form-control rp-format" name="jumlah" id="trx_jumlah" type="text" placeholder="0" required>
            </div>
          </div>
          <div class="form-group">
            <label class="fl">Tanggal Efektif <span class="text-danger">*</span></label>
            <input class="form-control" name="tanggal_efektif" id="trx_tanggal" type="date" required value="<?= date('Y-m-d') ?>">
          </div>
          <div class="form-group">
            <label class="fl">Keterangan</label>
            <textarea class="form-control" name="keterangan" rows="2" placeholder="Opsional"></textarea>
          </div>
          <div class="alert alert-info py-2 mb-0" style="font-size:12px;border-radius:8px;">
            <i class="feather icon-info mr-1"></i> Transaksi tersimpan sebagai histori permanen dan tidak dapat diubah.
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary" id="btn_save_trx"><i class="feather icon-save mr-1"></i>Catat</button>
        </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<!-- ════════ MODAL: Histori Modal Investor ════════════════════════ -->
<div class="modal fade" id="historyModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" style="border:none;border-radius:12px;">
      <div class="modal-header" style="background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:12px 12px 0 0;">
        <h5 class="modal-title text-white font-weight-bold"><i class="feather icon-clock mr-2"></i>Histori Modal — <span id="history_nama"></span></h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>×</span></button>
      </div>
      <div class="modal-body" id="history_body">
        <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
      </div>
    </div>
  </div>
</div>

<!-- ════════ MODAL: Detail Periode ═══════════════════════════════ -->
<div class="modal fade" id="periodeDetailModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content" style="border:none;border-radius:12px;">
      <div class="modal-header" style="background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:12px 12px 0 0;">
        <h5 class="modal-title text-white font-weight-bold"><i class="feather icon-pie-chart mr-2"></i>Detail Bagi Hasil — <span id="detail_periode_label"></span></h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>×</span></button>
      </div>
      <div class="modal-body" id="periode_detail_body">
        <div class="text-center py-5"><div class="spinner-border text-primary"></div></div>
      </div>
    </div>
  </div>
</div>

<!-- ════════ MODAL: Update Pembayaran ═════════════════════════════ -->
<div class="modal fade" id="paymentModal" tabindex="-1">
  <div class="modal-dialog modal-md">
    <div class="modal-content" style="border:none;border-radius:12px;">
      <div class="modal-header" style="background:linear-gradient(135deg,#10b981,#059669);border-radius:12px 12px 0 0;">
        <h5 class="modal-title text-white font-weight-bold"><i class="feather icon-check-circle mr-2"></i>Pembayaran — <span id="pay_investor_nama"></span></h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>×</span></button>
      </div>
      <?= form_open_multipart('erp/bagi-hasil/update-payment-status', ['id' => 'form_payment']); ?>
        <input type="hidden" name="detail_id" id="pay_detail_id">
        <div class="modal-body">
          <div class="alert alert-light border mb-3 p-3 d-flex justify-content-between" style="border-radius:8px;">
            <span class="text-muted" style="font-size:12px;">Nominal Bagi Hasil</span>
            <strong class="text-success" id="pay_nominal" style="font-size:16px;">Rp 0</strong>
          </div>
          <div class="form-group">
            <label class="fl">Status Pembayaran</label>
            <select class="form-control" name="status_bayar" id="pay_status">
              <option value="belum">Belum Dibayar</option>
              <option value="sudah">Sudah Dibayar</option>
            </select>
          </div>
          <div id="row_tanggal_bayar">
            <div class="form-group">
              <label class="fl">Tanggal Bayar</label>
              <input class="form-control" name="tanggal_bayar" id="pay_tanggal" type="date" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
              <label class="fl">Bukti Transfer</label>
              <input class="form-control-file" name="bukti_transfer" type="file" accept="image/*,.pdf">
              <small class="text-muted">JPG, PNG, PDF — maks 5MB</small>
            </div>
          </div>
          <div class="form-group">
            <label class="fl">Keterangan</label>
            <textarea class="form-control" name="keterangan_bayar" id="pay_keterangan" rows="2" placeholder="Opsional"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success" id="btn_save_payment"><i class="feather icon-save mr-1"></i>Simpan</button>
        </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<!-- ════════ MODAL: Konfirmasi Universal (ganti SweetAlert) ═══════ -->
<div class="modal fade" id="confirmModal" tabindex="-1">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content" style="border:none;border-radius:14px;overflow:hidden;">
      <div class="modal-body text-center p-4">
        <div class="modal-icon mb-3" id="conf_icon">⚠️</div>
        <h5 class="font-weight-bold mb-1" id="conf_title">Konfirmasi</h5>
        <p class="text-muted mb-0" style="font-size:13px;" id="conf_text"></p>
      </div>
      <div class="modal-footer justify-content-center border-0 pb-4 pt-0">
        <button type="button" class="btn btn-light px-4" data-dismiss="modal">Batal</button>
        <button type="button" class="btn px-4" id="conf_ok_btn">Ya, Lanjutkan</button>
      </div>
    </div>
  </div>
</div>

<!-- ════════════════════════════════════════════════════════════════ -->
<!-- SCRIPTS -->
<!-- ════════════════════════════════════════════════════════════════ -->
<script>
$(document).ready(function() {
  var main_url = '<?= site_url('erp/') ?>';

  /* ── Utility ── */
  function fmtRp(n) { return 'Rp ' + (parseInt(n)||0).toLocaleString('id-ID'); }
  function updateCSRF(h) { if(h) $('input[name="csrf_token"]').val(h); }
  function toast(msg, type) {
    var t = $('<div class="alert alert-'+(type=='error'?'danger':'success')+' position-fixed" style="top:20px;right:20px;z-index:9999;min-width:280px;border-radius:10px;box-shadow:0 4px 16px rgba(0,0,0,.15);animation:fadeIn .2s;">'+msg+'</div>');
    $('body').append(t); setTimeout(function(){ t.fadeOut(300,function(){ t.remove(); }); },2600);
  }

  /* ── Confirm Modal helper ── */
  var _confirmCallback = null;
  window.showConfirm = function(opts) {
    // opts: { title, text, okLabel, okClass, icon, onOk }
    $('#conf_icon').text(opts.icon || '⚠️');
    $('#conf_title').text(opts.title || 'Konfirmasi');
    $('#conf_text').text(opts.text || '');
    $('#conf_ok_btn').text(opts.okLabel || 'Ya').removeClass().addClass('btn px-4 ' + (opts.okClass || 'btn-primary'));
    _confirmCallback = opts.onOk;
    $('#confirmModal').modal('show');
  };
  $('#conf_ok_btn').on('click', function(){
    $('#confirmModal').modal('hide');
    if(typeof _confirmCallback === 'function') _confirmCallback();
  });

  /* ── Format Rupiah ── */
  $(document).on('input','.rp-format',function(){
    var v = $(this).val().replace(/\D/g,'');
    $(this).val(v.replace(/\B(?=(\d{3})+(?!\d))/g,'.'));
  });

  /* ── Restrict No HP to Numeric only ── */
  $(document).on('input','#f_no_hp',function(){
    $(this).val($(this).val().replace(/\D/g,''));
  });

  /* ── Tab active style ── */
  $('#bhTabs .nav-link').on('shown.bs.tab', function(e){
    $('#bhTabs .nav-link').css({'color':'#6c757d','border-bottom-color':'transparent'});
    $(e.target).css({'color':'#4f46e5','border-bottom-color':'#4f46e5'});
  }).first().css({'color':'#4f46e5','border-bottom-color':'#4f46e5'});

  /* ── Stats ── */
  function loadStats(){
    $.getJSON(main_url+'bagi-hasil/investor-stats', function(d){
      $('#stat_investor').text(d.total_investor);
      $('#stat_modal').text(fmtRp(d.total_modal));
      $('#stat_periode').text(d.total_periode);
      $('#stat_dibagikan').text(fmtRp(d.total_dibagikan));
    });
  }
  loadStats();

  /* ── DataTable: Investor ── */
  var tbl_inv = $('#tbl_investor').DataTable({
    ajax:{ url:main_url+'bagi-hasil/investor-list', type:'GET', dataSrc:'data' },
    columns:[{data:0},{data:1},{data:2},{data:3},{data:4},{data:5,orderable:false}],
    language:{ zeroRecords:'Belum ada investor.', search:'', searchPlaceholder:'Cari...' },
    dom: 'rtip',
    drawCallback:function(){ feather.replace(); $('[data-toggle="tooltip"]').tooltip(); }
  });
  // Link search bar ke DataTable
  $('#search_investor').on('input',function(){ tbl_inv.search(this.value).draw(); });
  $('#filter_status_investor').on('change',function(){
    tbl_inv.column(4).search(this.value).draw();
  });

  /* ── DataTable: Periode ── */
  var tbl_per = $('#tbl_periode').DataTable({
    ajax:{ url:main_url+'bagi-hasil/periode-list', type:'GET', dataSrc:'data' },
    columns:[{data:0},{data:1},{data:2},{data:3},{data:4},{data:5,orderable:false},{data:6},{data:7,orderable:false}],
    language:{ zeroRecords:'Belum ada periode bagi hasil.', search:'', searchPlaceholder:'Cari...' },
    dom: 'rtip',
    drawCallback:function(){ feather.replace(); $('[data-toggle="tooltip"]').tooltip(); }
  });
  $('#search_periode').on('input',function(){ tbl_per.search(this.value).draw(); });
  $('#filter_status_periode').on('change',function(){ tbl_per.search(this.value).draw(); });

  /* ── Auto label periode ── */
  $('#p_mulai').on('change',function(){
    var d = new Date($(this).val());
    if(!isNaN(d) && !$('#p_label').val()){
      var bln = d.toLocaleString('id-ID',{month:'long',year:'numeric'});
      $('#p_label').val('Bagi Hasil ' + bln.charAt(0).toUpperCase()+bln.slice(1));
    }
  });

  /* ── INVESTOR Form ── */
  window.resetInvestorForm = function(mode){
    mode = mode||'add';
    $('#f_nama,#f_no_hp,#f_email,#f_alamat,#f_keterangan').val('');
    $('#edit_investor_id').val('');
    $('#row_status').hide();
    if(mode=='add'){
      $('#form_investor_title').text('Tambah Investor');
      $('#form_add_investor').attr('action', main_url+'bagi-hasil/add-investor');
    } else {
      $('#form_investor_title').text('Edit Investor');
      $('#form_add_investor').attr('action', main_url+'bagi-hasil/update-investor');
      $('#row_status').show();
    }
  };

  window.editInvestor = function(id){
    $.getJSON(main_url+'bagi-hasil/get-investor?investor_id='+id, function(d){
      resetInvestorForm('edit');
      $('#edit_investor_id').val(d.investor_id);
      $('#f_nama').val(d.nama);
      $('#f_no_hp').val(d.no_hp||'');
      $('#f_email').val(d.email||'');
      $('#f_alamat').val(d.alamat||'');
      $('#f_keterangan').val(d.keterangan||'');
      $('#f_status').val(d.status||'aktif');
      // Open form
      $('#tab-investor').tab('show');
      $('#form_investor').collapse('show');
    });
  };

  $('#form_add_investor').on('submit',function(e){
    e.preventDefault();
    var btn = $('#btn_save_investor').prop('disabled',true).text('Menyimpan...');
    $.post($(this).attr('action'), $(this).serialize(), function(r){
      btn.prop('disabled',false).html('<i class="feather icon-save mr-1"></i>Simpan');
      updateCSRF(r.csrf_hash);
      if(r.error){ toast(r.error,'error'); return; }
      toast(r.result);
      $('#form_investor').collapse('hide');
      resetInvestorForm('add');
      tbl_inv.ajax.reload(); loadStats();
    },'json').fail(function(){ btn.prop('disabled',false).text('Simpan'); toast('Gagal.','error'); });
  });

  window.deleteInvestor = function(id){
    showConfirm({
      title:'Hapus Investor?',
      text:'Investor yang punya riwayat modal akan dinonaktifkan, bukan dihapus permanen.',
      okLabel:'Ya, Hapus!', okClass:'btn-danger', icon:'🗑️',
      onOk:function(){
        $.post(main_url+'bagi-hasil/delete-investor',{investor_id:id,csrf_token:$('input[name="csrf_token"]').first().val()},function(r){
          updateCSRF(r.csrf_hash);
          if(r.error){ toast(r.error,'error'); return; }
          toast(r.result); tbl_inv.ajax.reload(); loadStats();
        },'json');
      }
    });
  };

  /* ── TRANSAKSI MODAL ── */
  window.showAddModal = function(investor_id, nama){
    $('#trx_investor_id').val(investor_id);
    $('#trx_nama').text(nama);
    $('#form_trx_modal')[0].reset();
    $('#trx_tanggal').val('<?= date('Y-m-d') ?>');
    $('.tipe-btn').removeClass('active btn-success btn-primary btn-danger').addClass('btn-outline-success btn-outline-primary btn-outline-danger');
    $('#modalTrxModal').modal('show');
  };

  $('.tipe-btn').on('click',function(){
    var val = $(this).data('val');
    $('.tipe-btn').removeClass('active btn-success btn-primary btn-danger').addClass('btn-outline-success btn-outline-primary btn-outline-danger');
    $(this).removeClass('btn-outline-success btn-outline-primary btn-outline-danger').addClass('active '+(val=='setor'?'btn-success':val=='tambah'?'btn-primary':'btn-danger'));
    $(this).find('input[type=radio]').prop('checked',true);
  });

  $('#form_trx_modal').on('submit',function(e){
    e.preventDefault();
    var tipe = $('input[name="tipe"]:checked').val();
    if(!tipe){ toast('Pilih tipe transaksi terlebih dahulu.','error'); return; }
    var raw = $('#trx_jumlah').val().replace(/\./g,'');
    var orig = $('#trx_jumlah').val();
    $('#trx_jumlah').val(raw);
    var btn = $('#btn_save_trx').prop('disabled',true).text('Menyimpan...');
    $.post(main_url+'bagi-hasil/add-modal-transaction', $(this).serialize(), function(r){
      $('#trx_jumlah').val(orig);
      btn.prop('disabled',false).html('<i class="feather icon-save mr-1"></i>Catat');
      updateCSRF(r.csrf_hash);
      if(r.error){ toast(r.error,'error'); return; }
      toast(r.result); $('#modalTrxModal').modal('hide');
      tbl_inv.ajax.reload(); loadStats();
    },'json').fail(function(){ $('#trx_jumlah').val(orig); btn.prop('disabled',false).text('Catat'); toast('Gagal.','error'); });
  });

  /* ── HISTORI MODAL ── */
  window.showModalHistory = function(investor_id, nama){
    $('#history_nama').text(nama);
    $('#history_body').html('<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>');
    $('#historyModal').modal('show');
    $.getJSON(main_url+'bagi-hasil/modal-history?investor_id='+investor_id, function(r){
      if(!r.data||!r.data.length){
        $('#history_body').html('<div class="text-center text-muted py-4"><p>Belum ada riwayat transaksi modal.</p></div>');
        return;
      }
      // Build timeline
      var saldo = 0, html = '<div style="position:relative;padding-left:24px;"><div style="position:absolute;left:7px;top:0;bottom:0;width:2px;background:#e9ecef;"></div>';
      r.data.forEach(function(t){
        saldo = parseInt(t.saldo_setelah);
        var color = t.tipe=='tarik'?'#ef4444':(t.tipe=='setor'?'#10b981':'#3b82f6');
        var badge = t.tipe=='tarik'?'danger':(t.tipe=='setor'?'success':'primary');
        var sign  = t.tipe=='tarik'?'−':'+';
        html += '<div style="position:relative;margin-bottom:18px;">';
        html += '<div style="position:absolute;left:-20px;top:4px;width:14px;height:14px;border-radius:50%;background:'+color+';border:2px solid #fff;box-shadow:0 0 0 2px '+color+';"></div>';
        html += '<div class="d-flex justify-content-between align-items-start">';
        html += '<div><strong>'+t.tanggal_efektif+'</strong> <span class="badge badge-light-'+badge+' ml-1">'+t.tipe.charAt(0).toUpperCase()+t.tipe.slice(1)+'</span></div>';
        html += '<div class="text-right"><div class="font-weight-bold" style="color:'+color+';">'+sign+'Rp '+parseInt(t.jumlah).toLocaleString('id-ID')+'</div>';
        html += '<small class="text-muted">Saldo: Rp '+saldo.toLocaleString('id-ID')+'</small></div></div>';
        if(t.keterangan) html += '<small class="text-muted">'+$('<div>').text(t.keterangan).html()+'</small>';
        html += '</div>';
      });
      html += '</div>';
      html += '<div class="alert alert-light border mt-3 d-flex justify-content-between p-3" style="border-radius:8px;">';
      html += '<span class="font-weight-bold">Modal Aktif Saat Ini</span>';
      html += '<strong class="text-success">Rp '+saldo.toLocaleString('id-ID')+'</strong></div>';
      $('#history_body').html(html);
    }).fail(function(){ $('#history_body').html('<div class="text-center text-danger py-4">Gagal memuat data.</div>'); });
  };

  /* ── PERIODE: Create ── */
  $('#form_add_periode').on('submit',function(e){
    e.preventDefault();
    var raw = $('#p_profit').val().replace(/\./g,'');
    var orig = $('#p_profit').val();
    $('#p_profit').val(raw);
    var btn = $('#btn_save_periode').prop('disabled',true).text('Menghitung...');
    $.post(main_url+'bagi-hasil/create-periode', $(this).serialize(), function(r){
      $('#p_profit').val(orig);
      btn.prop('disabled',false).html('<i class="feather icon-calculator mr-1"></i>Hitung & Simpan');
      updateCSRF(r.csrf_hash);
      if(r.error){ toast(r.error,'error'); return; }
      toast(r.result);
      $('#form_periode').collapse('hide');
      tbl_per.ajax.reload(); loadStats();
    },'json').fail(function(){ $('#p_profit').val(orig); btn.prop('disabled',false).text('Hitung & Simpan'); toast('Gagal.','error'); });
  });

  /* ── PERIODE: Recalculate ── */
  window.recalcPeriode = function(id){
    showConfirm({
      title:'Hitung Ulang?',
      text:'Data bagi hasil akan dihitung ulang berdasarkan data modal terkini.',
      okLabel:'Ya, Hitung Ulang!', okClass:'btn-info', icon:'🔄',
      onOk:function(){
        $.post(main_url+'bagi-hasil/recalculate-periode',{periode_id:id,csrf_token:$('input[name="csrf_token"]').first().val()},function(r){
          updateCSRF(r.csrf_hash);
          if(r.error){ toast(r.error,'error'); return; }
          toast(r.result); tbl_per.ajax.reload();
        },'json');
      }
    });
  };

  /* ── PERIODE: Close ── */
  window.closePeriode = function(id){
    showConfirm({
      title:'Tutup Periode?',
      text:'Setelah ditutup, periode tidak dapat dihitung ulang lagi.',
      okLabel:'Ya, Tutup!', okClass:'btn-success', icon:'🔒',
      onOk:function(){
        $.post(main_url+'bagi-hasil/close-periode',{periode_id:id,csrf_token:$('input[name="csrf_token"]').first().val()},function(r){
          updateCSRF(r.csrf_hash);
          if(r.error){ toast(r.error,'error'); return; }
          toast(r.result); tbl_per.ajax.reload();
        },'json');
      }
    });
  };

  /* ── PERIODE: Delete ── */
  window.deletePeriode = function(id){
    showConfirm({
      title:'Hapus Periode?',
      text:'Periode Draft ini akan dihapus permanen beserta semua data perhitungan. Periode Closed tidak bisa dihapus.',
      okLabel:'Ya, Hapus!', okClass:'btn-danger', icon:'🗑️',
      onOk:function(){
        $.post(main_url+'bagi-hasil/delete-periode',{periode_id:id,csrf_token:$('input[name="csrf_token"]').first().val()},function(r){
          updateCSRF(r.csrf_hash);
          if(r.error){ toast(r.error,'error'); return; }
          toast(r.result); tbl_per.ajax.reload(); loadStats();
        },'json');
      }
    });
  };

  /* ── PERIODE: Detail ── */
  window.showPeriodeDetail = function(id){
    $('#detail_periode_label').text('...');
    $('#periode_detail_body').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>');
    $('#periodeDetailModal').modal('show');
    $.getJSON(main_url+'bagi-hasil/get-periode-detail?periode_id='+id, function(r){
      if(r.error){ $('#periode_detail_body').html('<div class="alert alert-danger">'+r.error+'</div>'); return; }
      var p = r.periode;
      $('#detail_periode_label').text(p.periode_label);
      var statusBadge = p.status=='closed'
        ? '<span class="badge badge-light-success"><i class="feather icon-lock mr-1"></i>Closed</span>'
        : '<span class="badge badge-light-warning"><i class="feather icon-edit-2 mr-1"></i>Draft</span>';
      var html = '';
      // Stat mini cards
      html += '<div class="row mb-3">';
      html += '<div class="col-md-3"><div class="bh-stat-card text-center"><div class="bh-stat-label">Rentang</div><div class="font-weight-bold mt-1" style="font-size:12px;">'+p.tanggal_mulai+'<br>'+p.tanggal_selesai+'</div></div></div>';
      html += '<div class="col-md-3"><div class="bh-stat-card text-center"><div class="bh-stat-label">Profit Bersih</div><div class="bh-stat-value text-success">'+fmtRp(p.profit_bersih)+'</div></div></div>';
      html += '<div class="col-md-3"><div class="bh-stat-card text-center"><div class="bh-stat-label">Modal Tertimbang</div><div class="bh-stat-value text-primary">'+fmtRp(p.total_modal_tertimbang)+'</div></div></div>';
      html += '<div class="col-md-3"><div class="bh-stat-card text-center"><div class="bh-stat-label">Status</div><div class="mt-2">'+statusBadge+'</div></div></div>';
      html += '</div>';
      // Table
      html += '<div class="table-responsive"><table class="table table-bordered table-hover" style="font-size:13px;">';
      html += '<thead class="thead-light"><tr><th>#</th><th>Investor</th><th>Modal Tertimbang</th><th>%</th><th>Nominal Bagi Hasil</th><th>Status Bayar</th><th>Tgl Bayar</th><th>Bukti</th>'+(r.can_pay?'<th>Aksi</th>':'')+'</tr></thead><tbody>';
      r.details.forEach(function(d,idx){
        var sbadge = d.status_bayar=='sudah'?'<span class="badge badge-light-success">✓ Sudah</span>':'<span class="badge badge-light-danger">Belum</span>';
        var bukti = d.bukti_transfer?'<a href="<?= base_url('uploads/bagi_hasil/') ?>'+d.bukti_transfer+'" target="_blank" class="btn btn-xs btn-light-info" style="font-size:11px;padding:2px 8px;">Lihat</a>':'-';
        var aksi = r.can_pay?'<button class="btn btn-sm btn-light-success" style="font-size:11px;padding:3px 10px;" onclick="showPaymentModal('+d.detail_id+',\''+$('<div>').text(d.nama).html()+'\','+d.nominal_bagi_hasil+',\''+(d.status_bayar||'belum')+'\',\''+(d.tanggal_bayar||'')+'\',\''+$('<div>').text(d.keterangan_bayar||'').html()+'\')"><i class="feather icon-edit" style="width:11px;height:11px;"></i> Bayar</button>':'';
        html += '<tr><td>'+(idx+1)+'</td><td><strong>'+$('<div>').text(d.nama).html()+'</strong><br><small class="text-muted">'+$('<div>').text(d.no_hp||'').html()+'</small></td><td>'+fmtRp(d.modal_tertimbang)+'</td><td><strong>'+parseFloat(d.persentase).toFixed(4)+'%</strong></td><td><strong class="text-success">'+fmtRp(d.nominal_bagi_hasil)+'</strong></td><td>'+sbadge+'</td><td>'+(d.tanggal_bayar||'-')+'</td><td>'+bukti+'</td>'+(r.can_pay?'<td>'+aksi+'</td>':'')+'</tr>';
      });
      if(!r.details.length) html += '<tr><td colspan="9" class="text-center text-muted py-3">Belum ada data.</td></tr>';
      html += '</tbody></table></div>';
      if(p.catatan) html += '<div class="alert alert-light border mt-2 p-3" style="border-radius:8px;font-size:12px;"><i class="feather icon-message-square mr-1"></i>'+$('<div>').text(p.catatan).html()+'</div>';
      $('#periode_detail_body').html(html);
      feather.replace();
    }).fail(function(){ $('#periode_detail_body').html('<div class="alert alert-danger">Gagal memuat data.</div>'); });
  };

  /* ── Pembayaran ── */
  window.showPaymentModal = function(detail_id, nama, nominal, status, tgl, ket){
    $('#pay_detail_id').val(detail_id);
    $('#pay_investor_nama').text(nama);
    $('#pay_nominal').text(fmtRp(nominal));
    $('#pay_status').val(status);
    $('#pay_tanggal').val(tgl||'<?= date('Y-m-d') ?>');
    $('#pay_keterangan').val(ket||'');
    toggleTanggalBayar();
    $('#paymentModal').modal('show');
  };
  function toggleTanggalBayar(){ $('#pay_status').val()=='sudah'?$('#row_tanggal_bayar').show():$('#row_tanggal_bayar').hide(); }
  $('#pay_status').on('change', toggleTanggalBayar);
  toggleTanggalBayar();

  $('#form_payment').on('submit',function(e){
    e.preventDefault();
    var btn = $('#btn_save_payment').prop('disabled',true).text('Menyimpan...');
    $.ajax({
      url: main_url+'bagi-hasil/update-payment-status',
      type:'POST', data: new FormData(this),
      processData:false, contentType:false,
      success:function(r){
        btn.prop('disabled',false).html('<i class="feather icon-save mr-1"></i>Simpan');
        updateCSRF(r.csrf_hash);
        if(r.error){ toast(r.error,'error'); return; }
        toast(r.result); $('#paymentModal').modal('hide');
        tbl_per.ajax.reload(); loadStats();
      },
      error:function(){ btn.prop('disabled',false).text('Simpan'); toast('Gagal.','error'); }
    });
  });

});
</script>
