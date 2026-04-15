<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$UsersModel = new UsersModel();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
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
/* ── Card utama ── */
.ic-wrap { max-width: 800px; margin: 0 auto; }
.ic-card {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    border: 1px solid rgba(0,0,0,0.03);
    overflow: hidden;
    margin-bottom: 24px;
    transition: transform .3s ease;
}
.ic-card-header {
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    padding: 24px 28px;
    display: flex;
    align-items: center;
    gap: 16px;
}
.ic-card-header .ic-icon {
    width: 52px; height: 52px;
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(8px);
    border-radius: 16px;
    display: flex; align-items: center; justify-content: center;
    font-size: 24px;
    color: #fff;
}
.ic-card-header h5 {
    color: #fff;
    font-weight: 700;
    font-size: 18px;
    margin: 0 0 4px;
}
.ic-card-header p { color: rgba(255,255,255,0.8); font-size: 13px; margin: 0; }

.ic-body { padding: 28px; }

/* ── Textarea ── */
.ic-textarea {
    width: 100%;
    border: 2px solid #f1f5f9;
    background: #f8fafc;
    border-radius: 16px;
    padding: 16px 20px;
    font-size: 15px;
    resize: none;
    min-height: 110px;
    transition: all .3s ease;
    outline: none;
    font-family: inherit;
    color: #1e293b;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.02);
}
.ic-textarea:focus { 
    border-color: #4f46e5; 
    background: #fff;
    box-shadow: 0 0 0 4px rgba(79,70,229,0.1); 
}

/* ── Preset pesan cepat ── */
.ic-presets { display: flex; flex-wrap: wrap; gap: 10px; margin: 20px 0; }
.ic-preset-btn {
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 30px;
    padding: 8px 18px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    color: #64748b;
    transition: all .2s cubic-bezier(0.4, 0, 0.2, 1);
    white-space: nowrap;
}
.ic-preset-btn:hover {
    background: #f5f3ff;
    border-color: #7c3aed;
    color: #7c3aed;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(124,58,237,0.1);
}

/* ── Tombol kirim ── */
.ic-send-btn {
    width: 100%;
    padding: 15px;
    border: none;
    border-radius: 16px;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #fff;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: all .2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 10px 20px -5px rgba(79,70,229,0.4);
}
.ic-send-btn:hover { 
    transform: translateY(-2px);
    box-shadow: 0 15px 25px -5px rgba(79,70,229,0.5);
    filter: brightness(1.1);
}
.ic-send-btn:active { transform: translateY(0); }
.ic-send-btn:disabled { opacity: .6; cursor: not-allowed; transform: none; box-shadow: none; }

/* ── Status toast ── */
.ic-toast {
    padding: 14px 20px;
    border-radius: 12px;
    margin-top: 18px;
    font-size: 14px;
    font-weight: 600;
    display: none;
    align-items: center;
    gap: 10px;
    animation: slideUp .3s ease-out;
}
@keyframes slideUp { from { transform: translateY(10px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
.ic-toast.success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.ic-toast.error   { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

/* ── Link Listener ── */
.ic-listener-card {
    background: #f8fafc;
    border: 2px dashed #cbd5e1;
    border-radius: 20px;
    padding: 24px;
    margin-bottom: 24px;
    transition: border-color .3s;
}
.ic-listener-card:hover { border-color: #7c3aed; }
.ic-listener-card h6 {
    font-size: 13px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: .1em;
    margin: 0 0 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.ic-listener-link {
    display: flex;
    align-items: center;
    gap: 10px;
}
.ic-listener-url {
    flex: 1;
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    padding: 10px 15px;
    font-size: 13px;
    color: #64748b;
    word-break: break-all;
    font-family: monospace;
}
.ic-copy-btn {
    background: #4f46e5;
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 10px 18px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: all .2s;
}
.ic-copy-btn:hover { background: #4338ca; transform: translateY(-1px); }

/* ── Riwayat ── */
.ic-history-card { background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid rgba(0,0,0,0.03); overflow: hidden; }
.ic-history-header {
    padding: 20px 24px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #fafafa;
}
.ic-history-header h6 { margin: 0; font-size: 15px; font-weight: 700; color: #1e293b; }
.ic-history-item {
    padding: 16px 24px;
    border-bottom: 1px solid #f8fafc;
    display: flex;
    align-items: center;
    gap: 16px;
    transition: background .2s;
}
.ic-history-item:hover { background: #f8fafc; }
.ic-history-item:last-child { border-bottom: none; }
.ic-history-icon {
    width: 42px; height: 42px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    font-size: 18px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
}
.ic-history-icon.played   { background: #f0fdf4; color: #166534; border: 1px solid #dcfce7; }
.ic-history-icon.unplayed { background: #fffbeb; color: #92400e; border: 1px solid #fef3c7; }
.ic-history-msg   { font-size: 15px; color: #1e293b; font-weight: 600; margin: 0 0 4px; }
.ic-history-meta  { font-size: 12px; color: #64748b; display: flex; align-items: center; gap: 8px; }
.ic-badge { padding: 2px 8px; border-radius: 6px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
.ic-badge-success { background: #dcfce7; color: #166534; }
.ic-badge-warning { background: #fef3c7; color: #92400e; }
.ic-history-empty { padding: 48px; text-align: center; color: #94a3b8; font-size: 14px; }
</style>

<div class="row animated fadeInRight">
  <div class="col-md-12 ic-wrap">

    <!-- Header Card -->
    <div class="ic-card">
      <div class="ic-card-header">
        <div class="ic-icon">🔊</div>
        <div>
          <h5>Intercom Rumah</h5>
          <p>Kirim pesan suara ke speaker/browser di rumah</p>
        </div>
      </div>
      <div class="ic-body">

        <!-- Textarea -->
        <textarea id="ic_message" class="ic-textarea" placeholder="Ketik pesan yang akan diucapkan… contoh: Ada paket di depan pintu" rows="3"></textarea>

        <!-- Preset cepat -->
        <div class="ic-presets" id="ic_presets_container">
          <div class="text-muted small">Memuat preset...</div>
        </div>

        <!-- Tombol Kirim -->
        <button class="ic-send-btn" id="ic_send_btn" onclick="sendMessage()">
          <i class="feather icon-send"></i> Kirim ke Speaker Rumah
        </button>

        <!-- Toast -->
        <div class="ic-toast success" id="ic_toast_ok">
          <i class="feather icon-check-circle"></i> <span>Pesan berhasil dikirim! Speaker rumah akan berbunyi.</span>
        </div>
        <div class="ic-toast error" id="ic_toast_err">
          <i class="feather icon-alert-circle"></i> <span id="ic_err_text">Terjadi kesalahan</span>
        </div>
      </div>
    </div>

    <!-- Link Listener -->
    <div class="ic-listener-card">
      <h6>📱 Buka halaman ini di browser rumah (tab harus tetap terbuka)</h6>
      <div class="ic-listener-link">
        <div class="ic-listener-url" id="ic_listener_url">Memuat link...</div>
        <button class="ic-copy-btn" onclick="copyLink()"><i class="feather icon-copy"></i> Salin</button>
        <a id="ic_listener_open" href="#" target="_blank" class="ic-copy-btn" style="background:#10b981;text-decoration:none">
          <i class="feather icon-external-link"></i> Buka
        </a>
      </div>
      <p style="font-size:11px;color:#94a3b8;margin:8px 0 0">
        Halaman listener tidak memerlukan login. Polling otomatis tiap 4 detik. Suara muncul saat ada pesan baru.
      </p>
    </div>

    <!-- Riwayat -->
    <div class="ic-history-card">
      <div class="ic-history-header">
        <h6><i class="feather icon-clock" style="margin-right:6px"></i>Riwayat Pesan (30 terakhir)</h6>
        <button onclick="clearHistory()" class="btn btn-sm btn-light-danger" style="font-size:11px">
          <i class="feather icon-trash-2"></i> Hapus Semua
        </button>
      </div>
      <div id="ic_history_list">
        <div class="ic-history-empty">Memuat riwayat...</div>
      </div>
    </div>

  </div>
</div>

<script>
var IC_COMPANY_ID = <?= $company_id ?>;
var IC_BASE = '<?= site_url() ?>';

// Listener URL
(function(){
  var url = IC_BASE + 'erp/intercom/listener?cid=' + IC_COMPANY_ID;
  document.getElementById('ic_listener_url').textContent = url;
  document.getElementById('ic_listener_open').href = url;
})();

function setPreset(msg){
  document.getElementById('ic_message').value = msg;
  document.getElementById('ic_message').focus();
}

function loadPresets(){
  fetch(IC_BASE + 'erp/intercom/presets')
  .then(r => r.json())
  .then(function(d){
    var el = document.getElementById('ic_presets_container');
    if(!d.data || d.data.length === 0){
      el.innerHTML = '<div class="text-muted small">Belum ada preset</div>';
      return;
    }
    var html = '';
    d.data.forEach(function(p){
      html += '<span class="ic-preset-btn" onclick="setPreset(\'' + p.message.replace(/'/g, "\\'") + '\')">' 
           + (p.icon || '💬') + ' ' + escHtml(p.message) + '</span>';
    });
    el.innerHTML = html;
  });
}

function showToast(type, text){
  document.getElementById('ic_toast_ok').style.display = 'none';
  document.getElementById('ic_toast_err').style.display = 'none';
  if(type === 'ok'){
    document.getElementById('ic_toast_ok').style.display = 'flex';
  } else {
    document.getElementById('ic_err_text').textContent = text || 'Terjadi kesalahan';
    document.getElementById('ic_toast_err').style.display = 'flex';
  }
  setTimeout(function(){ 
    document.getElementById('ic_toast_ok').style.display = 'none';
    document.getElementById('ic_toast_err').style.display = 'none';
  }, 4000);
}

function sendMessage(){
  var msg = document.getElementById('ic_message').value.trim();
  if(!msg){ showToast('err','Pesan tidak boleh kosong'); return; }

  var btn = document.getElementById('ic_send_btn');
  btn.disabled = true;
  btn.innerHTML = '<i class="feather icon-loader"></i> Mengirim...';

  fetch(IC_BASE + 'erp/intercom/send', {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded', 'X-Requested-With':'XMLHttpRequest'},
    body: 'message=' + encodeURIComponent(msg) + '&<?= csrf_token() ?>=' + getCsrfHash()
  })
  .then(r => r.json())
  .then(function(d){
    if(d.success){
      showToast('ok');
      document.getElementById('ic_message').value = '';
      loadHistory();
    } else {
      showToast('err', d.error);
    }
  })
  .catch(function(){ showToast('err','Gagal terhubung ke server'); })
  .finally(function(){
    btn.disabled = false;
    btn.innerHTML = '<i class="feather icon-send"></i> Kirim ke Speaker Rumah';
  });
}

function getCsrfHash(){
  var el = document.querySelector('meta[name="csrf-token"]') || document.querySelector('input[name="<?= csrf_token() ?>"]');
  return el ? (el.getAttribute('content') || el.value) : '';
}

function copyLink(){
  var url = document.getElementById('ic_listener_url').textContent;
  navigator.clipboard.writeText(url).then(function(){
    var btn = event.target.closest('button');
    var old = btn.innerHTML;
    btn.innerHTML = '<i class="feather icon-check"></i> Tersalin!';
    setTimeout(function(){ btn.innerHTML = old; }, 2000);
  });
}

function clearHistory(){
  if(!confirm('Hapus semua riwayat pesan?')) return;
  fetch(IC_BASE + 'erp/intercom/clear-history', {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: '<?= csrf_token() ?>=' + getCsrfHash()
  })
  .then(r => r.json())
  .then(function(){ loadHistory(); });
}

function loadHistory(){
  fetch(IC_BASE + 'erp/intercom/history')
  .then(r => r.json())
  .then(function(d){
    var el = document.getElementById('ic_history_list');
    if(!d.data || d.data.length === 0){
      el.innerHTML = '<div class="ic-history-empty"><i class="feather icon-inbox" style="font-size:28px;display:block;margin-bottom:8px;opacity:.3"></i>Belum ada riwayat pesan</div>';
      return;
    }
    var html = '';
    d.data.forEach(function(m){
      var played = m.is_played == 1;
      var dt = new Date(m.created_at);
      var timeStr = dt.toLocaleString('id-ID', {day:'2-digit',month:'short',hour:'2-digit',minute:'2-digit'});
      html += '<div class="ic-history-item">'
        + '<div class="ic-history-icon ' + (played ? 'played' : 'unplayed') + '">'
        + (played ? '✅' : '⏳') + '</div>'
        + '<div style="flex:1">'
        + '<div class="ic-history-msg">' + escHtml(m.message) + '</div>'
        + '<div class="ic-history-meta">' 
        + '<span><i class="feather icon-clock mr-1"></i>' + timeStr + '</span>'
        + '<span><i class="feather icon-user mr-1 ml-2"></i>' + escHtml(m.sender_name.trim()) + '</span>'
        + (played ? '<span class="ic-badge ic-badge-success ml-2">Selesai</span>' : '<span class="ic-badge ic-badge-warning ml-2">Antri</span>') 
        + '</div>'
        + '</div></div>';
    });
    el.innerHTML = html;
  });
}

function escHtml(s){ 
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); 
}

// Enter key kirim
document.getElementById('ic_message').addEventListener('keydown', function(e){
  if(e.ctrlKey && e.key === 'Enter'){ sendMessage(); }
});

loadPresets();
loadHistory();
setInterval(loadHistory, 15000);
</script>
