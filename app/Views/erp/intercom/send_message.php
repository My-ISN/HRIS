<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$UsersModel = new UsersModel();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
?>

<style>
/* ── Card utama ── */
.ic-wrap { max-width: 720px; margin: 0 auto; }
.ic-card {
    background: #fff;
    border-radius: 18px;
    box-shadow: 0 4px 24px rgba(99,102,241,.10);
    overflow: hidden;
    margin-bottom: 24px;
}
.ic-card-header {
    background: linear-gradient(135deg,#6366f1,#8b5cf6);
    padding: 20px 24px;
    display: flex;
    align-items: center;
    gap: 14px;
}
.ic-card-header .ic-icon {
    width: 48px; height: 48px;
    background: rgba(255,255,255,.18);
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px;
}
.ic-card-header h5 {
    color: #fff;
    font-weight: 700;
    font-size: 17px;
    margin: 0 0 2px;
}
.ic-card-header p { color: rgba(255,255,255,.75); font-size: 12px; margin: 0; }

.ic-body { padding: 24px; }

/* ── Textarea ── */
.ic-textarea {
    width: 100%;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px 16px;
    font-size: 15px;
    resize: vertical;
    min-height: 100px;
    transition: border-color .2s;
    outline: none;
    font-family: inherit;
    color: #1e293b;
}
.ic-textarea:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.12); }

/* ── Preset pesan cepat ── */
.ic-presets { display: flex; flex-wrap: wrap; gap: 8px; margin: 14px 0; }
.ic-preset-btn {
    background: #f1f5f9;
    border: 1.5px solid #e2e8f0;
    border-radius: 20px;
    padding: 5px 14px;
    font-size: 12.5px;
    cursor: pointer;
    color: #475569;
    transition: all .15s;
    white-space: nowrap;
}
.ic-preset-btn:hover {
    background: #ede9fe;
    border-color: #a78bfa;
    color: #6366f1;
}

/* ── Tombol kirim ── */
.ic-send-btn {
    width: 100%;
    padding: 13px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(135deg,#6366f1,#8b5cf6);
    color: #fff;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: opacity .2s, transform .1s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.ic-send-btn:hover { opacity: .9; transform: translateY(-1px); }
.ic-send-btn:active { transform: translateY(0); }
.ic-send-btn:disabled { opacity: .6; cursor: not-allowed; transform: none; }

/* ── Status toast ── */
.ic-toast {
    padding: 12px 16px;
    border-radius: 10px;
    margin-top: 14px;
    font-size: 13.5px;
    font-weight: 500;
    display: none;
    align-items: center;
    gap: 8px;
}
.ic-toast.success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.ic-toast.error   { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }

/* ── Link Listener ── */
.ic-listener-card {
    background: #f8fafc;
    border: 2px dashed #cbd5e1;
    border-radius: 14px;
    padding: 18px 20px;
    margin-bottom: 24px;
}
.ic-listener-card h6 {
    font-size: 13px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: .05em;
    margin: 0 0 10px;
}
.ic-listener-link {
    display: flex;
    align-items: center;
    gap: 8px;
}
.ic-listener-url {
    flex: 1;
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 12px;
    color: #64748b;
    word-break: break-all;
}
.ic-copy-btn {
    background: #6366f1;
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 8px 14px;
    font-size: 12px;
    cursor: pointer;
    white-space: nowrap;
    transition: opacity .2s;
}
.ic-copy-btn:hover { opacity: .85; }

/* ── Riwayat ── */
.ic-history-card { background: #fff; border-radius: 18px; box-shadow: 0 4px 24px rgba(99,102,241,.10); overflow: hidden; }
.ic-history-header {
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.ic-history-header h6 { margin: 0; font-size: 14px; font-weight: 700; color: #1e293b; }
.ic-history-item {
    padding: 12px 20px;
    border-bottom: 1px solid #f8fafc;
    display: flex;
    align-items: flex-start;
    gap: 12px;
}
.ic-history-item:last-child { border-bottom: none; }
.ic-history-icon {
    width: 34px; height: 34px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    font-size: 14px;
}
.ic-history-icon.played   { background: #dcfce7; color: #15803d; }
.ic-history-icon.unplayed { background: #fef3c7; color: #d97706; }
.ic-history-msg   { font-size: 14px; color: #1e293b; margin: 0 0 3px; }
.ic-history-meta  { font-size: 11px; color: #94a3b8; }
.ic-history-empty { padding: 32px; text-align: center; color: #94a3b8; font-size: 13px; }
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
        <div class="ic-presets">
          <span class="ic-preset-btn" onclick="setPreset(this)">📦 Ada paket di depan pintu</span>
          <span class="ic-preset-btn" onclick="setPreset(this)">🔔 Ada tamu</span>
          <span class="ic-preset-btn" onclick="setPreset(this)">🍽️ Makan sudah siap</span>
          <span class="ic-preset-btn" onclick="setPreset(this)">🚗 Mau berangkat, pintu dikunci</span>
          <span class="ic-preset-btn" onclick="setPreset(this)">💡 Tolong matikan lampu dapur</span>
          <span class="ic-preset-btn" onclick="setPreset(this)">📞 Ada telepon penting</span>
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

function setPreset(el){
  document.getElementById('ic_message').value = el.textContent.trim().replace(/^[^\s]+ /, '');
  document.getElementById('ic_message').focus();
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
        + '<div class="ic-history-meta">' + timeStr + ' · ' + escHtml(m.sender_name.trim()) + ' · ' + (played ? '<span style="color:#15803d">Sudah diputar</span>' : '<span style="color:#d97706">Belum diputar</span>') + '</div>'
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

loadHistory();
setInterval(loadHistory, 15000);
</script>
