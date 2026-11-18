<?php
// v_INLINE_20260320
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\RentalAgreementModel;

$UsersModel           = new UsersModel();
$RentalAgreementModel = new RentalAgreementModel();
$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

$_canAdd  = in_array('policy2', staff_role_resource()) || $user_info['user_type'] == 'company';
$_canEdit = in_array('policy3', staff_role_resource()) || $user_info['user_type'] == 'company';
$_canDel  = in_array('policy4', staff_role_resource()) || $user_info['user_type'] == 'company';

// Ambil semua data
if ($user_info['user_type'] == 'staff') {
    $agreements = $RentalAgreementModel->where('company_id', $user_info['company_id'])->orderBy('agreement_id', 'ASC')->findAll();
} else {
    $agreements = $RentalAgreementModel->where('company_id', $usession['sup_user_id'])->orderBy('agreement_id', 'ASC')->findAll();
}
$current_admin_fee = isset($rental_admin_fee) ? (int)$rental_admin_fee : get_rental_admin_fee();
$current_deposit_ktp = isset($rental_deposit_ktp) ? (int)$rental_deposit_ktp : get_rental_deposit_ktp();
$current_deposit_standar = isset($rental_deposit_standar) ? (int)$rental_deposit_standar : get_rental_deposit_standar();
?>

<style>
.agr-card { border-radius:12px; box-shadow:0 2px 12px rgba(0,0,0,.07); border:none; }
.agr-header { background:linear-gradient(135deg,#4680ff,#6366f1); border-radius:12px 12px 0 0; padding:18px 24px; }
.agr-header h5 { color:#fff; margin:0; font-size:15px; font-weight:700; }
.agr-header p  { color:rgba(255,255,255,.7); margin:4px 0 0; font-size:12px; }
.agr-item { background:#fff; border:1.5px solid #e2e8f0; border-radius:10px; padding:16px 20px; margin-bottom:12px; transition:box-shadow .2s; }
.agr-item:hover { box-shadow:0 3px 14px rgba(70,128,255,.10); border-color:#c7d7fe; }
.agr-item .num { width:28px; height:28px; border-radius:7px; background:linear-gradient(135deg,#4680ff,#6366f1); color:#fff; font-size:12px; font-weight:800; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0; margin-right:12px; }
.agr-item .text-view { font-size:13.5px; line-height:1.8; color:#334155; flex:1; }
.agr-item textarea.text-edit { display:none; font-size:13.5px; line-height:1.8; border-radius:8px; border:1.5px solid #4680ff; padding:10px 12px; width:100%; resize:vertical; min-height:80px; }
.agr-item select.jenis-sewa-edit { display:none; margin-top:8px; width:180px; font-size:13px; border-radius:8px; }
.agr-item.editing .text-view { display:none; }
.agr-item.editing textarea.text-edit { display:block; }
.agr-item.editing select.jenis-sewa-edit { display:block; }
.btn-agr-edit  { background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; border-radius:7px; padding:4px 10px; font-size:12px; }
.btn-agr-save  { background:linear-gradient(135deg,#4680ff,#6366f1); color:#fff; border:none; border-radius:7px; padding:4px 12px; font-size:12px; display:none; }
.btn-agr-cancel{ background:#f1f5f9; color:#64748b; border:1px solid #e2e8f0; border-radius:7px; padding:4px 10px; font-size:12px; display:none; }
.btn-agr-del   { background:#fef2f2; color:#ef4444; border:1px solid #fecaca; border-radius:7px; padding:4px 10px; font-size:12px; }
.agr-item.editing .btn-agr-edit   { display:none; }
.agr-item.editing .btn-agr-save   { display:inline-block; }
.agr-item.editing .btn-agr-cancel { display:inline-block; }
.add-textarea { min-height:120px; font-size:13.5px; line-height:1.8; border-radius:8px; border:1.5px solid #e2e8f0; padding:12px 14px; resize:vertical; transition:border-color .2s; }
.add-textarea:focus { border-color:#4680ff; outline:none; box-shadow:0 0 0 3px rgba(70,128,255,.1); }
.btn-save-agr { background:linear-gradient(135deg,#4680ff,#6366f1); color:#fff; border:none; border-radius:8px; padding:9px 24px; font-size:13px; font-weight:600; }
</style>

<div class="row">
  <!-- Left Column: Pengaturan Biaya Administrasi & Form Tambah Poin -->
  <?php if ($_canAdd || $_canEdit): ?>
  <div class="col-xl-5 col-lg-5 mb-4">
    <!-- Card Pengaturan Biaya Administrasi Sewa -->
    <div class="card agr-card mb-4" style="border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,.05);">
      <div class="card-header d-flex justify-content-between align-items-center" style="background:#f8fafc; border-bottom:1px solid #e9ecef; border-radius: 12px 12px 0 0; padding:16px 20px;">
        <div>
          <h5 style="font-size:14px; font-weight:700; color:#1e293b; margin:0;">
            <i class="feather icon-dollar-sign mr-1 text-primary"></i> Biaya Administrasi Sewa
          </h5>
          <small class="text-muted" style="font-size:11.5px;">Biaya tetap dinamis per transaksi sewa</small>
        </div>
        <span class="badge badge-light-primary" id="badge-admin-fee" style="font-size:12px; font-weight:700;">
          Rp <?= number_format($current_admin_fee, 0, ',', '.') ?>
        </span>
      </div>
      <div class="card-body" style="padding:20px 24px;">
        <form id="form-admin-fee">
          <?= csrf_field() ?>
          <div class="form-group mb-2">
            <label style="font-size:12px; font-weight:600; color:#475569; margin-bottom:6px; display:block;">
              Nominal Biaya Administrasi <span class="text-danger">*</span>
            </label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text font-weight-bold" style="background:#f1f5f9; border-color:#cbd5e1; color:#475569;">Rp</span>
              </div>
              <input type="text" name="rental_admin_fee" id="input-admin-fee" class="form-control" 
                value="<?= number_format($current_admin_fee, 0, ',', '.') ?>" 
                placeholder="Contoh: 7.000" 
                style="font-weight:700; font-size:15px;" 
                <?= !$_canEdit ? 'disabled' : '' ?> required>
            </div>
            <div style="font-size:11.5px; color:#64748b; margin-top:6px; line-height:1.5;">
              <i class="feather icon-info mr-1 text-info"></i>
              Otomatis diterapkan pada <strong>Form Sewa Publik</strong>, <strong>Surat Perjanjian</strong>, <strong>Kwitansi</strong>, dan <strong>Bot WhatsApp</strong>.
            </div>
          </div>
          <?php if ($_canEdit): ?>
          <button type="button" class="btn btn-primary btn-sm btn-block mt-3" id="btn-save-admin-fee" style="border-radius:8px; font-weight:600; padding:8px 16px;">
            <i class="feather icon-check-circle mr-1"></i> Simpan Biaya Administrasi
          </button>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <!-- Card Pengaturan Uang Deposit Sewa -->
    <div class="card agr-card mb-4" style="border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,.05);">
      <div class="card-header d-flex justify-content-between align-items-center" style="background:#f8fafc; border-bottom:1px solid #e9ecef; border-radius: 12px 12px 0 0; padding:16px 20px;">
        <div>
          <h5 style="font-size:14px; font-weight:700; color:#1e293b; margin:0;">
            <i class="feather icon-shield mr-1 text-success"></i> Uang Deposit Sewa (Jaminan)
          </h5>
          <small class="text-muted" style="font-size:11.5px;">Konfigurasi nominal deposit per skema sewa</small>
        </div>
        <span class="badge badge-light-success" id="badge-deposit-ktp" style="font-size:12px; font-weight:700;">
          KTP: Rp <?= number_format($current_deposit_ktp, 0, ',', '.') ?>
        </span>
      </div>
      <div class="card-body" style="padding:20px 24px;">
        <form id="form-deposit-fee">
          <?= csrf_field() ?>
          <!-- Deposit KTP Saja (Praktis) -->
          <div class="form-group mb-3">
            <label style="font-size:12px; font-weight:600; color:#475569; margin-bottom:6px; display:block;">
              Deposit Skema Praktis (Foto KTP Saja) <span class="text-danger">*</span>
            </label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text font-weight-bold" style="background:#f1f5f9; border-color:#cbd5e1; color:#475569;">Rp</span>
              </div>
              <input type="text" name="rental_deposit_ktp" id="input-deposit-ktp" class="form-control" 
                value="<?= number_format($current_deposit_ktp, 0, ',', '.') ?>" 
                placeholder="Contoh: 2.500.000" 
                style="font-weight:700; font-size:15px;" 
                <?= !$_canEdit ? 'disabled' : '' ?> required>
            </div>
            <div style="font-size:11.5px; color:#64748b; margin-top:5px; line-height:1.5;">
              <i class="feather icon-info mr-1 text-info"></i>
              Diterapkan pada <strong>Form Sewa Publik Opsi 2 (KTP Saja)</strong>, kalkulasi invoice, dan AI WhatsApp Bot.
            </div>
          </div>

          <!-- Deposit Standar (2 Dokumen) -->
          <div class="form-group mb-2">
            <label style="font-size:12px; font-weight:600; color:#475569; margin-bottom:6px; display:block;">
              Deposit Skema Standar (Deposit + 2 Dokumen) <span class="text-danger">*</span>
            </label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text font-weight-bold" style="background:#f1f5f9; border-color:#cbd5e1; color:#475569;">Rp</span>
              </div>
              <input type="text" name="rental_deposit_standar" id="input-deposit-standar" class="form-control" 
                value="<?= number_format($current_deposit_standar, 0, ',', '.') ?>" 
                placeholder="Contoh: 700.000" 
                style="font-weight:700; font-size:15px;" 
                <?= !$_canEdit ? 'disabled' : '' ?> required>
            </div>
            <div style="font-size:11.5px; color:#64748b; margin-top:5px; line-height:1.5;">
              <i class="feather icon-info mr-1 text-info"></i>
              Diterapkan pada <strong>Form Sewa Publik Opsi 1 (Deposit Standar)</strong> dan pilihan jaminan DEPOSIT di dashboard.
            </div>
          </div>

          <?php if ($_canEdit): ?>
          <button type="button" class="btn btn-success btn-sm btn-block mt-3" id="btn-save-deposit" style="border-radius:8px; font-weight:600; padding:8px 16px;">
            <i class="feather icon-check-circle mr-1"></i> Simpan Pengaturan Deposit
          </button>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <!-- Form Add Poin Perjanjian -->
    <?php if ($_canAdd): ?>
    <div class="card agr-card">
      <div class="agr-header">
        <h5><i class="feather icon-plus-circle mr-2"></i>Tambah Poin Perjanjian</h5>
        <p>Satu entri = satu poin / pasal</p>
      </div>
      <div class="card-body" style="padding:20px 24px;">
        <form id="form-add-agr">
          <?= csrf_field() ?>
          <input type="hidden" name="type" value="add_record">
          <input type="hidden" name="title" value="Poin Perjanjian">
          <div class="form-group mb-2">
            <label style="font-size:12px;font-weight:600;color:#475569;margin-bottom:6px;display:block;">Jenis Sewa <span class="text-danger">*</span></label>
            <select name="jenis_sewa" id="add-jenis-sewa" class="form-control" required>
              <option value="semua">Semua</option>
              <option value="pribadi">Pribadi (Personal)</option>
              <option value="perusahaan">Perusahaan (Corporate)</option>
            </select>
          </div>
          <div class="form-group mb-2">
            <label style="font-size:12px;font-weight:600;color:#475569;margin-bottom:6px;display:block;">Isi Perjanjian <span class="text-danger">*</span></label>
            <textarea name="description" id="add-description" class="form-control add-textarea"
              placeholder="Contoh: Pihak PENYEWA wajib mengembalikan barang dalam kondisi baik sesuai saat diterima..." required
              oninput="document.getElementById('char-count').textContent=this.value.length"></textarea>
            <div style="font-size:11px;color:#94a3b8;text-align:right;margin-top:3px;"><span id="char-count">0</span> karakter</div>
          </div>
          <button type="submit" class="btn btn-save-agr" id="btn-add-agr">
            <i class="feather icon-save mr-1"></i> Simpan
          </button>
        </form>
      </div>
    </div>
    <!-- Tips -->
    <div class="card mt-3" style="border-radius:10px;border:1.5px dashed #cbd5e1;background:#f8fafc;box-shadow:none;">
      <div class="card-body" style="padding:14px 18px;">
        <div style="font-size:12px;font-weight:700;color:#64748b;margin-bottom:6px;"><i class="feather icon-info mr-1 text-primary"></i>Tips</div>
        <ul style="font-size:12px;color:#64748b;margin:0;padding-left:16px;line-height:1.9;">
          <li>Tulis satu poin per entri</li>
          <li>Klik ✏️ untuk edit langsung</li>
          <li>Klik 🗑️ untuk hapus</li>
        </ul>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- List -->
  <div class="<?= ($_canAdd || $_canEdit) ? 'col-xl-7 col-lg-7' : 'col-12' ?>">
    <div class="card agr-card">
      <div class="card-header d-flex justify-content-between align-items-center" style="background:#f8fafc;border-radius:12px 12px 0 0;border-bottom:1px solid #e9ecef;padding:14px 20px;">
        <h5 style="font-size:14px;font-weight:700;color:#334155;margin:0;"><i class="feather icon-list mr-2 text-primary"></i>Daftar Poin Perjanjian</h5>
        <a href="<?= site_url('erp/all-agreement') ?>" class="btn btn-sm btn-primary" style="border-radius:7px;font-size:12px;">
          <i class="feather icon-eye mr-1"></i> Lihat Semua
        </a>
      </div>
      <div class="card-body" style="padding:16px 20px;" id="agr-list">
        <?php if (empty($agreements)): ?>
        <div class="text-center text-muted py-4">
          <i class="fas fa-inbox fa-2x mb-2 d-block" style="opacity:.3"></i>
          Belum ada poin perjanjian.
        </div>
        <?php else: ?>
        <?php $i = 1; foreach ($agreements as $agr): 
          $jenis = $agr['jenis_sewa'] ?? 'semua';
          if ($jenis === 'pribadi') {
              $badge_class = 'badge-light-primary';
              $badge_label = 'Pribadi';
          } elseif ($jenis === 'perusahaan') {
              $badge_class = 'badge-light-success';
              $badge_label = 'Perusahaan';
          } else {
              $badge_class = 'badge-light-secondary';
              $badge_label = 'Semua';
          }
        ?>
        <div class="agr-item d-flex align-items-start" data-id="<?= uencode($agr['agreement_id']) ?>">
          <div class="num"><?= $i ?></div>
          <div style="flex:1;">
            <div class="text-view">
              <span class="badge <?= $badge_class ?> text-uppercase mr-1" style="font-size: 10px;"><?= $badge_label ?></span>
              <?= nl2br(esc($agr['description'])) ?>
            </div>
            <textarea class="text-edit" data-orig="<?= esc($agr['description']) ?>"><?= esc($agr['description']) ?></textarea>
            <select class="form-control jenis-sewa-edit" data-val="<?= esc($jenis) ?>">
              <option value="semua" <?= $jenis === 'semua' ? 'selected' : '' ?>>Semua</option>
              <option value="pribadi" <?= $jenis === 'pribadi' ? 'selected' : '' ?>>Pribadi</option>
              <option value="perusahaan" <?= $jenis === 'perusahaan' ? 'selected' : '' ?>>Perusahaan</option>
            </select>
            <div class="mt-2 d-flex" style="gap:6px;">
              <?php if ($_canEdit): ?>
              <button class="btn-agr-edit" onclick="startEdit(this)"><i class="feather icon-edit" style="font-size:11px;"></i> Edit</button>
              <button class="btn-agr-save" onclick="saveEdit(this)"><i class="feather icon-save" style="font-size:11px;"></i> Simpan</button>
              <button class="btn-agr-cancel" onclick="cancelEdit(this)">Batal</button>
              <?php endif; ?>
              <?php if ($_canDel): ?>
              <button class="btn-agr-del" onclick="deleteAgr(this)"><i class="feather icon-trash-2" style="font-size:11px;"></i></button>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php $i++; endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
var _csrf_token = '<?= csrf_token() ?>';
var _csrf_hash  = '<?= csrf_hash() ?>';

function csrfData() {
  var d = {};
  d[_csrf_token] = _csrf_hash;
  return d;
}

function updateCsrf(hash) {
  if (hash) {
    _csrf_hash = hash;
    $('input[name="' + _csrf_token + '"]').val(hash);
  }
}

// ── Start edit inline ──
function startEdit(btn) {
  var item = $(btn).closest('.agr-item');
  item.addClass('editing');
  item.find('.text-edit').focus();
}

function cancelEdit(btn) {
  var item = $(btn).closest('.agr-item');
  // Restore original text
  item.find('.text-edit').val(item.find('.text-edit').data('orig'));
  // reset select
  var initialVal = item.find('.jenis-sewa-edit').data('val');
  item.find('.jenis-sewa-edit').val(initialVal);
  item.removeClass('editing');
}

// ── Save edit ──
function saveEdit(btn) {
  var item     = $(btn).closest('.agr-item');
  var field_id = item.data('id');
  var desc     = item.find('.text-edit').val().trim();
  var jenisSewa = item.find('.jenis-sewa-edit').val();
  if (!desc) { toastr.warning('Isi perjanjian tidak boleh kosong.'); return; }

  $(btn).prop('disabled', true).html('<i class="feather icon-loader fa-spin" style="font-size:11px;"></i>');

  var postData = $.extend(csrfData(), {
    type: 'edit_record',
    token: field_id,
    description: desc,
    title: desc.length > 60 ? desc.substring(0, 60) + '...' : desc,
    jenis_sewa: jenisSewa,
    is_ajax: 1
  });

  $.post('<?= site_url("erp/update_agreement") ?>', postData, function(res) {
    updateCsrf(res.csrf_hash);
    if (res.error && res.error !== '') {
      toastr.error(res.error);
    } else {
      // Update tampilan langsung
      var badgeClass = 'badge-light-secondary';
      var badgeLabel = 'Semua';
      if (jenisSewa === 'pribadi') {
        badgeClass = 'badge-light-primary';
        badgeLabel = 'Pribadi';
      } else if (jenisSewa === 'perusahaan') {
        badgeClass = 'badge-light-success';
        badgeLabel = 'Perusahaan';
      }
      var badgeHtml = '<span class="badge ' + badgeClass + ' text-uppercase mr-1" style="font-size: 10px;">' + badgeLabel + '</span>';
      
      item.find('.text-view').html(badgeHtml + desc.replace(/\n/g, '<br>'));
      item.find('.text-edit').data('orig', desc); // update original data store
      item.find('.jenis-sewa-edit').data('val', jenisSewa); // update data-val
      item.removeClass('editing');
      toastr.success(res.result || 'Disimpan.');
    }
    $(btn).prop('disabled', false).html('<i class="feather icon-save" style="font-size:11px;"></i> Simpan');
  }, 'json').fail(function() {
    toastr.error('Gagal menyimpan.');
    $(btn).prop('disabled', false).html('<i class="feather icon-save" style="font-size:11px;"></i> Simpan');
  });
}

// ── Delete ──
function deleteAgr(btn) {
  if (!confirm('Hapus poin ini?')) return;
  var item     = $(btn).closest('.agr-item');
  var field_id = item.data('id');

  var postData = $.extend(csrfData(), {
    type: 'delete_record',
    _token: field_id
  });

  $.post('<?= site_url("erp/delete_agreement") ?>', postData, function(res) {
    updateCsrf(res.csrf_hash);
    if (res.error && res.error !== '') {
      toastr.error(res.error);
    } else {
      item.fadeOut(300, function() {
        $(this).remove();
        // Renumber
        $('#agr-list .agr-item .num').each(function(i) { $(this).text(i+1); });
      });
      toastr.success(res.result || 'Dihapus.');
    }
  }, 'json').fail(function() { toastr.error('Gagal menghapus.'); });
}

// ── Add ──
var _adding = false;
$('#form-add-agr').on('submit', function(e) {
  e.preventDefault();
  if (_adding) return;
  _adding = true;
  var $btn  = $('#btn-add-agr');
  var desc  = $('#add-description').val().trim();
  var jenisSewa = $('#add-jenis-sewa').val();
  if (!desc) { _adding = false; return; }

  $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin mr-1"></i> Menyimpan...');

  var postData = $.extend(csrfData(), {
    type: 'add_record',
    description: desc,
    title: desc.length > 60 ? desc.substring(0, 60) + '...' : desc,
    jenis_sewa: jenisSewa,
    is_ajax: 1
  });

  $.post('<?= site_url("erp/add_agreement") ?>', postData, function(res) {
    updateCsrf(res.csrf_hash);
    _adding = false;
    $btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan');
    if (res.error && res.error !== '') {
      toastr.error(res.error);
    } else {
      toastr.success(res.result || 'Ditambahkan.');
      $('#add-description').val('');
      document.getElementById('char-count').textContent = '0';
      // Reload halaman untuk update list dengan nomor urut benar
      setTimeout(function() { location.reload(); }, 800);
    }
  }, 'json').fail(function() {
    _adding = false;
    $btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan');
    toastr.error('Gagal menyimpan.');
  });
});

// ── Format Rupiah input Admin Fee ──
$('#input-admin-fee').on('keyup input', function() {
  var val = $(this).val().replace(/\D/g, '');
  if (val !== '') {
    $(this).val(parseInt(val, 10).toLocaleString('id-ID'));
  }
});

// ── Save Admin Fee via AJAX ──
$('#btn-save-admin-fee').on('click', function(e) {
  e.preventDefault();
  var $btn = $(this);
  var rawVal = $('#input-admin-fee').val();
  var feeNum = parseInt(rawVal.replace(/\D/g, ''), 10);

  if (isNaN(feeNum) || feeNum < 0) {
    toastr.warning('Masukkan nominal biaya administrasi yang valid.');
    return;
  }

  $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin mr-1"></i> Menyimpan...');

  var postData = $.extend(csrfData(), {
    rental_admin_fee: feeNum
  });

  $.post('<?= site_url("erp/update_admin_fee") ?>', postData, function(res) {
    updateCsrf(res.csrf_hash);
    $btn.prop('disabled', false).html('<i class="feather icon-check-circle mr-1"></i> Simpan Biaya Administrasi');
    if (res.error && res.error !== '') {
      toastr.error(res.error);
    } else {
      toastr.success(res.result || 'Biaya administrasi berhasil disimpan.');
      if (typeof res.fee !== 'undefined') {
        $('#badge-admin-fee').text('Rp ' + parseInt(res.fee, 10).toLocaleString('id-ID'));
      }
    }
  }, 'json').fail(function() {
    $btn.prop('disabled', false).html('<i class="feather icon-check-circle mr-1"></i> Simpan Biaya Administrasi');
    toastr.error('Gagal menyimpan biaya administrasi.');
  });
});

// Format ribuan on input untuk deposit fields
$('#input-deposit-ktp, #input-deposit-standar').on('input', function() {
  var v = $(this).val().replace(/\D/g, '');
  if (v !== '') {
    $(this).val(parseInt(v, 10).toLocaleString('id-ID'));
  }
});

// Simpan Pengaturan Deposit
$('#btn-save-deposit').on('click', function() {
  var $btn = $(this);
  var rawKtp = $('#input-deposit-ktp').val();
  var ktpNum = parseInt(rawKtp.replace(/\D/g, ''), 10);

  var rawStd = $('#input-deposit-standar').val();
  var stdNum = parseInt(rawStd.replace(/\D/g, ''), 10);

  if (isNaN(ktpNum) || ktpNum < 0 || isNaN(stdNum) || stdNum < 0) {
    toastr.warning('Masukkan nominal uang deposit yang valid.');
    return;
  }

  $btn.prop('disabled', true).html('<i class="feather icon-loader fa-spin mr-1"></i> Menyimpan...');

  var postData = $.extend(csrfData(), {
    rental_deposit_ktp: ktpNum,
    rental_deposit_standar: stdNum
  });

  $.post('<?= site_url("erp/update_deposit") ?>', postData, function(res) {
    updateCsrf(res.csrf_hash);
    $btn.prop('disabled', false).html('<i class="feather icon-check-circle mr-1"></i> Simpan Pengaturan Deposit');
    if (res.error && res.error !== '') {
      toastr.error(res.error);
    } else {
      toastr.success(res.result || 'Pengaturan deposit berhasil disimpan.');
      if (typeof res.deposit_ktp !== 'undefined') {
        $('#badge-deposit-ktp').text('KTP: Rp ' + parseInt(res.deposit_ktp, 10).toLocaleString('id-ID'));
      }
    }
  }, 'json').fail(function() {
    $btn.prop('disabled', false).html('<i class="feather icon-check-circle mr-1"></i> Simpan Pengaturan Deposit');
    toastr.error('Gagal menyimpan pengaturan deposit.');
  });
});
</script>
