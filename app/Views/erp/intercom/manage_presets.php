<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
?>

<!-- Sub Nav Tabs for consistency -->
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item <?= ($path_url === 'intercom') ? 'active' : '' ?>">
      <a href="<?= site_url('erp/intercom'); ?>" class="mb-3 nav-link">
        <span class="sw-icon fas fa-bullhorn"></span> Intercom
        <div class="text-muted small">Kirim Pesan Suara</div>
      </a>
    </li>
    <li class="nav-item <?= ($path_url === 'intercom_manage') ? 'active' : '' ?>">
      <a href="<?= site_url('erp/intercom/manage-presets'); ?>" class="mb-3 nav-link">
        <span class="sw-icon fas fa-cog"></span> Atur Preset
        <div class="text-muted small">Kelola Pesan Cepat</div>
      </a>
    </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<style>
.mgr-wrap { max-width: 900px; margin: 0 auto; }
.mgr-card {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    border: 1px solid rgba(0,0,0,0.03);
    margin-bottom: 24px;
    overflow: hidden;
}
.mgr-card-header {
    background: #fafafa;
    padding: 20px 24px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.mgr-card-header h6 { margin: 0; font-size: 16px; font-weight: 700; color: #1e293b; }

.mgr-form-body { padding: 24px; }
.mgr-form-group { margin-bottom: 20px; }
.mgr-label { font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 8px; display: block; }
.mgr-input {
    width: 100%;
    border: 2px solid #f1f5f9;
    background: #f8fafc;
    border-radius: 12px;
    padding: 12px 16px;
    font-size: 14px;
    transition: all .2s;
    outline: none;
}
.mgr-input:focus { border-color: #4f46e5; background: #fff; box-shadow: 0 0 0 4px rgba(79,70,229,0.1); }

.mgr-btn-add {
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #fff; border: none; border-radius: 12px;
    padding: 12px 24px; font-weight: 700; cursor: pointer;
    transition: all .2s; display: flex; align-items: center; gap: 8px;
}
.mgr-btn-add:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(79,70,229,0.3); }

.preset-list-item {
    padding: 16px 24px;
    border-bottom: 1px solid #f8fafc;
    display: flex; align-items: center; justify-content: space-between;
    transition: background .2s;
}
.preset-list-item:hover { background: #f8fafc; }
.preset-list-item:last-child { border-bottom: none; }
.preset-info { display: flex; align-items: center; gap: 16px; }
.preset-icon-box {
    width: 36px; height: 36px;
    background: #f1f5f9; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px;
}
.preset-msg { font-size: 15px; font-weight: 600; color: #1e293b; }

.btn-del {
    color: #ef4444; background: #fef2f2; border: 1px solid #fee2e2;
    width: 34px; height: 34px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; transition: all .2s;
}
.btn-del:hover { background: #fee2e2; color: #dc2626; }

.mgr-empty { padding: 40px; text-align: center; color: #94a3b8; font-size: 14px; }
</style>

<div class="row animated fadeInRight mgr-wrap">
  <div class="col-md-5">
    <div class="mgr-card">
      <div class="mgr-card-header">
        <h6><i class="fas fa-plus-circle mr-2"></i>Tambah Preset Baru</h6>
      </div>
      <div class="mgr-form-body">
        <div class="mgr-form-group">
          <label class="mgr-label">Ikon (Emoji)</label>
          <input type="text" id="p_icon" class="mgr-input" placeholder="Contoh: 📦" maxlength="10">
        </div>
        <div class="mgr-form-group">
          <label class="mgr-label">Isi Pesan</label>
          <input type="text" id="p_message" class="mgr-input" placeholder="Contoh: Ada paket di depan">
        </div>
        <button class="mgr-btn-add" id="btn_save" onclick="savePreset()">
          <i class="fas fa-save"></i> Simpan Preset
        </button>
      </div>
    </div>
  </div>

  <div class="col-md-7">
    <div class="mgr-card">
      <div class="mgr-card-header">
        <h6><i class="fas fa-th-list mr-2"></i>Daftar Preset Anda</h6>
      </div>
      <div id="list_presets">
        <div class="mgr-empty">Memuat daftar...</div>
      </div>
    </div>
  </div>
</div>

<script>
var IC_BASE = '<?= site_url() ?>';
function getCsrfHash(){
  var el = document.querySelector('meta[name="csrf-token"]') || document.querySelector('input[name="<?= csrf_token() ?>"]');
  return el ? (el.getAttribute('content') || el.value) : '';
}

function loadPresets(){
  fetch(IC_BASE + 'erp/intercom/presets')
  .then(r => r.json())
  .then(function(d){
    var el = document.getElementById('list_presets');
    if(!d.data || d.data.length === 0){
      el.innerHTML = '<div class="mgr-empty">Belum ada preset. Tambahkan yang pertama!</div>';
      return;
    }
    var html = '';
    d.data.forEach(function(p){
      html += '<div class="preset-list-item">'
        + '<div class="preset-info">'
        + '<div class="preset-icon-box">' + (p.icon || '💬') + '</div>'
        + '<div class="preset-msg">' + escHtml(p.message) + '</div>'
        + '</div>'
        + '<button class="btn-del" onclick="deletePreset(' + p.id + ')"><i class="fas fa-trash"></i></button>'
        + '</div>';
    });
    el.innerHTML = html;
  });
}

function savePreset(){
  var icon = document.getElementById('p_icon').value.trim();
  var msg  = document.getElementById('p_message').value.trim();
  if(!msg){ alert('Pesan tidak boleh kosong'); return; }

  var btn = document.getElementById('btn_save');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

  fetch(IC_BASE + 'erp/intercom/add-preset', {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded', 'X-Requested-With':'XMLHttpRequest'},
    body: 'icon=' + encodeURIComponent(icon) + '&message=' + encodeURIComponent(msg) + '&<?= csrf_token() ?>=' + getCsrfHash()
  })
  .then(r => r.json())
  .then(function(d){
    if(d.success){
      document.getElementById('p_icon').value = '';
      document.getElementById('p_message').value = '';
      loadPresets();
    } else {
      alert(d.error || 'Terjadi kesalahan');
    }
  })
  .finally(function(){
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-save"></i> Simpan Preset';
  });
}

function deletePreset(id){
  if(!confirm('Hapus preset ini?')) return;
  fetch(IC_BASE + 'erp/intercom/delete-preset/' + id, {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: '<?= csrf_token() ?>=' + getCsrfHash()
  })
  .then(r => r.json())
  .then(function(d){
    if(d.success) loadPresets();
  });
}

function escHtml(s){ 
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); 
}

loadPresets();
</script>
