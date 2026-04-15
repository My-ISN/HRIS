<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🔊 Intercom Listener</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    background: radial-gradient(circle at top right, #1e1b4b, #0f172a); 
    color: #f8fafc;
    font-family: 'Inter', system-ui, -apple-system, sans-serif;
    min-height: 100vh; display: flex; flex-direction: column;
    align-items: center; justify-content: center; padding: 40px 20px;
    overflow-x: hidden;
  }
  
  /* ── Radar / Status Ring ── */
  .status-ring-container {
    position: relative;
    width: 180px; height: 180px;
    margin-bottom: 40px;
    display: flex; align-items: center; justify-content: center;
  }
  .status-ring {
    width: 120px; height: 120px; border-radius: 50%;
    background: rgba(79, 70, 229, 0.1);
    border: 2px solid rgba(99, 102, 241, 0.3);
    display: flex; align-items: center; justify-content: center;
    position: relative; z-index: 2;
    transition: all .5s cubic-bezier(0.4, 0, 0.2, 1);
  }
  .pulse-layer {
    position: absolute;
    inset: 0; border-radius: 50%;
    border: 2px solid #6366f1;
    opacity: 0; z-index: 1;
  }
  .status-ring-container.active .status-ring {
    border-color: #818cf8;
    box-shadow: 0 0 30px rgba(99, 102, 241, 0.4);
    transform: scale(1.05);
  }
  .status-ring-container.active .pulse-layer {
    animation: radar-pulse 2s infinite;
  }
  .status-ring-container.active .pulse-layer:nth-child(2) { animation-delay: 0.6s; }
  .status-ring-container.active .pulse-layer:nth-child(3) { animation-delay: 1.2s; }

  @keyframes radar-pulse {
    0%   { transform: scale(0.8); opacity: 0.8; }
    100% { transform: scale(2.2); opacity: 0; }
  }

  .status-icon { font-size: 50px; filter: drop-shadow(0 0 10px rgba(255,255,255,0.3)); }
  
  h1 { 
    font-size: 28px; font-weight: 800; color: #f1f5f9; 
    margin-bottom: 12px; text-align: center; 
    letter-spacing: -0.02em;
  }
  .subtitle { 
    font-size: 14px; color: #94a3b8; text-align: center; 
    margin-bottom: 40px; line-height: 1.6; max-width: 320px;
  }

  /* ── Status Bar ── */
  .status-bar {
    display: flex; align-items: center; gap: 12px;
    background: rgba(30, 41, 59, 0.5); 
    backdrop-filter: blur(12px);
    border-radius: 40px;
    padding: 12px 24px; font-size: 14px; color: #cbd5e1;
    margin-bottom: 32px; border: 1px solid rgba(255,255,255,0.08);
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
  }
  .dot { width: 10px; height: 10px; border-radius: 50%; background: #475569; position: relative; }
  .dot.online  { background: #22c55e; box-shadow: 0 0 10px #22c55e; }
  .dot.online::after {
    content: ''; position: absolute; inset: -4px; border-radius: 50%;
    border: 2px solid #22c55e; animation: blink 2s infinite;
  }
  .dot.playing { background: #6366f1; box-shadow: 0 0 10px #6366f1; animation: blink .6s infinite; }
  @keyframes blink { 0%,100%{ opacity:1; transform: scale(1); } 50%{ opacity:0; transform: scale(1.5); } }

  /* ── Glass Boxes ── */
  .glass-card {
    background: rgba(30, 41, 59, 0.4);
    backdrop-filter: blur(16px);
    border: 1px solid rgba(255, 255, 255, 0.05);
    border-radius: 24px;
    padding: 24px; max-width: 480px; width: 100%;
    margin-bottom: 24px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
  }
  .card-label { 
    font-size: 11px; color: #64748b; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.15em; margin-bottom: 16px; 
    display: flex; align-items: center; gap: 8px;
  }
  .last-msg-text  { font-size: 20px; color: #e2e8f0; font-weight: 700; line-height: 1.4; text-align: center; }
  .last-msg-time  { font-size: 12px; color: #475569; margin-top: 10px; text-align: center; }

  .queue-box { display: none; }
  .queue-item {
    font-size: 14px; color: #94a3b8; padding: 12px 0;
    border-top: 1px solid rgba(255,255,255,0.05);
    display: flex; align-items: center; gap: 12px;
  }
  .queue-item:first-child { border-top: none; padding-top: 0; }
  .q-index { color: #6366f1; font-weight: 800; font-size: 12px; width: 20px; }

  .error-bar {
    background: #450a0a; border: 1px solid #991b1b; color: #fecaca;
    border-radius: 12px; padding: 14px 20px; font-size: 14px;
    margin-bottom: 20px; max-width: 440px; width: 100%; text-align: center; display: none;
  }

  /* ── Unlock ── */
  .unlock-overlay {
    position: fixed; inset: 0;
    background: radial-gradient(circle at center, #1e1b4b, #0f172a);
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    z-index: 999;
  }
  .unlock-btn {
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #fff; border: none; border-radius: 20px;
    padding: 24px 60px; font-size: 20px; font-weight: 800;
    cursor: pointer; box-shadow: 0 20px 40px rgba(79, 70, 229, 0.3);
    transition: all .3s;
    text-transform: uppercase; letter-spacing: 0.05em;
  }
  .unlock-btn:hover { transform: translateY(-4px); box-shadow: 0 25px 50px rgba(79, 70, 229, 0.4); }
  .unlock-btn:active { transform: translateY(0); }

  .info-footer { font-size: 12px; color: #475569; text-align: center; margin-top: 20px; }
</style>
</head>
<body>

<!-- Overlay ini tampil saat pertama buka — satu kali klik, selamanya aktif -->
<div class="unlock-overlay" id="unlock_overlay">
  <div style="font-size:80px;margin-bottom:30px;filter:drop-shadow(0 0 20px rgba(99,102,241,0.5))">🔊</div>
  <h2 style="font-size:32px;font-weight:800;margin-bottom:16px;letter-spacing:-0.02em">Intercom Dashboard</h2>
  <p style="font-size:16px;color:#64748b;margin-bottom:40px;text-align:center;line-height:1.6;max-width:300px">Tap below to initialize the audio engine and start receiving messages.</p>
  <button class="unlock-btn" onclick="doUnlock()">Initialize Intercom</button>
</div>

<div class="status-ring-container" id="status_ring_container">
  <div class="pulse-layer"></div>
  <div class="pulse-layer"></div>
  <div class="pulse-layer"></div>
  <div class="status-ring" id="status_ring">
    <span class="status-icon" id="status_icon">📡</span>
  </div>
</div>

<h1>Intercom Listener</h1>
<p class="subtitle">Standing by for incoming voice announcements. Keep this tab active.</p>

<div class="status-bar">
  <span class="dot online" id="status_dot"></span>
  <span id="status_text">System Ready — Monitoring...</span>
</div>

<div class="error-bar" id="error_bar"></div>

<div class="glass-card last-msg-box">
  <div class="card-label"><i class="fas fa-comment-dots" style="color:#6366f1"></i> Live Feedback</div>
  <div class="last-msg-text" id="last_msg_text" style="color:#475569">Waiting for data...</div>
  <div class="last-msg-time" id="last_msg_time"></div>
</div>

<div class="glass-card queue-box" id="queue_box">
  <div class="card-label"><i class="fas fa-list-ul" style="color:#6366f1"></i> Announcement Queue</div>
  <div id="queue_list"></div>
</div>

<div class="info-footer">
  Polling tiap 4 detik &nbsp;·&nbsp; Web Speech API + AudioContext Beep
</div>

<!-- AudioContext dipakai untuk generate beep — tidak kena autoplay block setelah unlock -->
<script>
// ── Config ──────────────────────────────────────────────────────
var BASE_URL = (function(){
  var p = window.location.pathname;
  var idx = p.indexOf('/erp/');
  var prefix = (idx >= 0) ? p.substring(0, idx) : '';
  return window.location.protocol + '//' + window.location.host + prefix + '/';
})();
var POLL_MS     = 4000;
var SPEECH_LANG = 'id-ID';
var SPEECH_RATE = 0.92;
var SPEECH_VOL  = 1.0;

var urlParams  = new URLSearchParams(window.location.search);
var COMPANY_ID = parseInt(urlParams.get('cid') || '0', 10);

// ── State ────────────────────────────────────────────────────────
var audioUnlocked = false;
var isSpeaking    = false;
var speakQueue    = [];
var pollTimer     = null;
var errCount      = 0;
var audioCtx      = null;  // AudioContext untuk beep

// ── DOM ──────────────────────────────────────────────────────────
var elOverlay = document.getElementById('unlock_overlay');
var elDot     = document.getElementById('status_dot');
var elText    = document.getElementById('status_text');
var elRing    = document.getElementById('status_ring_container');
var elIcon    = document.getElementById('status_icon');
var elErr     = document.getElementById('error_bar');
var elMsg     = document.getElementById('last_msg_text');
var elTime    = document.getElementById('last_msg_time');
var elQBox    = document.getElementById('queue_box');
var elQLst    = document.getElementById('queue_list');

// ── Validasi ─────────────────────────────────────────────────────
if (!COMPANY_ID) {
  elOverlay.style.display = 'none';
  showError('company_id tidak ada di URL. Contoh: ?cid=1');
} else {
  startPolling();
}

// ── UNLOCK — dipanggil dari klik user ────────────────────────────
function doUnlock() {
  console.log('[Intercom] doUnlock dipanggil');
  audioCtx = null;
  try {
    audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    console.log('[Intercom] AudioContext state:', audioCtx.state);
  } catch(e) {
    console.warn('[Intercom] AudioContext gagal:', e.message);
  }

  function afterUnlock() {
    audioUnlocked = true;
    elOverlay.style.display = 'none';
    setStatus('online', 'System Ready — Monitoring...');
    console.log('[Intercom] Unlock selesai. Queue:', speakQueue.length, 'isSpeaking:', isSpeaking);
    if (speakQueue.length > 0 && !isSpeaking) {
      isSpeaking = true;
      setTimeout(speakNext, 300);
    }
  }

  if (audioCtx) {
    playBeep(440, 0.2, 0.15, afterUnlock);
  } else {
    afterUnlock();
  }
}

// ── BEEP via AudioContext ────────────────────────────────────────
// Tidak kena autoplay block setelah AudioContext di-resume dari user gesture
function playBeep(freq, vol, duration, onDone) {
  if (!audioCtx) { if (onDone) onDone(); return; }

  try {
    // Resume jika suspended
    var resume = (audioCtx.state === 'suspended') 
      ? audioCtx.resume() 
      : Promise.resolve();

    resume.then(function() {
      var oscillator = audioCtx.createOscillator();
      var gainNode   = audioCtx.createGain();

      oscillator.connect(gainNode);
      gainNode.connect(audioCtx.destination);

      oscillator.type      = 'sine';
      oscillator.frequency.value = freq;
      gainNode.gain.setValueAtTime(vol, audioCtx.currentTime);
      // Fade out
      gainNode.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + duration);

      oscillator.start(audioCtx.currentTime);
      oscillator.stop(audioCtx.currentTime + duration);

      oscillator.onended = function() {
        if (onDone) setTimeout(onDone, 100);
      };
    }).catch(function() {
      if (onDone) onDone();
    });
  } catch(e) {
    if (onDone) onDone();
  }
}

// Beep notifikasi 2 nada (ding-dong)
function playNotifBeep(onDone) {
  playBeep(880, 0.3, 0.15, function() {
    playBeep(660, 0.25, 0.2, function() {
      setTimeout(onDone, 200);
    });
  });
}

// ── POLLING ──────────────────────────────────────────────────────
function startPolling() {
  poll();
}

function poll() {
  if (!COMPANY_ID) return;

  var fetchUrl = BASE_URL + 'erp/intercom/fetch-unplayed?company_id=' + COMPANY_ID + '&_t=' + Date.now();
  console.log('[Intercom] Polling:', fetchUrl);
  fetch(fetchUrl, { cache: 'no-store' })
    .then(function(r) {
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.json();
    })
    .then(function(d) {
      errCount = 0;
      elErr.style.display = 'none';

      console.log('[Intercom] Response:', d.messages ? d.messages.length : 0, 'pesan');
      if (d.messages && d.messages.length > 0) {
        d.messages.forEach(function(m) { speakQueue.push(m); });
        updateQueueUI();
        console.log('[Intercom] audioUnlocked:', audioUnlocked, 'isSpeaking:', isSpeaking);
        if (audioUnlocked && !isSpeaking) {
          isSpeaking = true;
          speakNext();
        }
      }
    })
    .catch(function(e) {
      errCount++;
      if (errCount >= 3) {
        showError('Gagal terhubung ke server (' + errCount + 'x).');
        setStatus('error', 'Koneksi terputus');
      }
    })
    .finally(function() {
      pollTimer = setTimeout(poll, POLL_MS);
    });
}

// ── SPEAK ────────────────────────────────────────────────────────
function speakNext() {
  if (speakQueue.length === 0 || !audioUnlocked) {
    isSpeaking = false;
    setStatus('online', 'System Ready — Monitoring...');
    elRing.classList.remove('active');
    elIcon.textContent = '📡';
    updateQueueUI();
    return;
  }

  var item = speakQueue.shift();
  updateQueueUI();

  // Update UI
  elMsg.textContent = item.message;
  elMsg.style.color = '#c7d2fe';
  try {
    var dt = new Date(item.created_at.replace(' ', 'T'));
    elTime.textContent = dt.toLocaleString('id-ID', { day:'2-digit', month:'short', hour:'2-digit', minute:'2-digit' });
  } catch(e) { elTime.textContent = ''; }

  setStatus('playing', '🎙️ Receiving Announcement...');
  elRing.classList.add('active');
  elIcon.textContent = '📢';

  // Step 1: Putar beep dulu via AudioContext (tidak kena block)
  // Step 2: Setelah beep selesai, baru TTS — browser izinkan karena
  //         AudioContext sudah aktif dari user gesture sebelumnya
  playNotifBeep(function() {
    speakTTS(item.message, function() {
      // Pesan selesai, lanjut antrian
      setTimeout(speakNext, 600);
    });
  });
}

function speakTTS(text, onDone) {
  if (!('speechSynthesis' in window)) {
    if (onDone) onDone();
    return;
  }

  speechSynthesis.cancel();

  var utter = new SpeechSynthesisUtterance(text);
  utter.lang   = SPEECH_LANG;
  utter.rate   = SPEECH_RATE;
  utter.volume = SPEECH_VOL;

  // Chrome freeze fix
  var keepAlive = setInterval(function() {
    if (speechSynthesis.paused) speechSynthesis.resume();
  }, 8000);

  var done = false;
  function finish() {
    if (done) return;
    done = true;
    clearInterval(keepAlive);
    if (onDone) onDone();
  }

  utter.onend   = finish;
  utter.onerror = function(e) { console.warn('TTS error', e); finish(); };

  try {
    speechSynthesis.speak(utter);
    // Fallback: kalau TTS tidak mulai dalam 3 detik, skip
    setTimeout(function() { if (!done) finish(); }, 10000);
  } catch(e) {
    finish();
  }
}

// ── UI ────────────────────────────────────────────────────────────
function setStatus(state, text) {
  elText.textContent = text;
  elDot.className = 'dot';
  if (state === 'online')  elDot.classList.add('online');
  if (state === 'playing') elDot.classList.add('playing');
  if (state === 'waiting') elDot.classList.add('waiting');
}

function showError(msg) {
  elErr.textContent = '⚠️ ' + msg;
  elErr.style.display = 'block';
}

function updateQueueUI() {
  if (!speakQueue.length) { elQBox.style.display = 'none'; return; }
  elQBox.style.display = 'block';
  var html = '';
  speakQueue.slice(0, 5).forEach(function(m, i) {
    html += '<div class="queue-item"><span class="q-index">0' + (i+1) + '</span> <span>' + escHtml(m.message) + '</span></div>';
  });
  elQLst.innerHTML = html;
}

function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// ── Visibility API ────────────────────────────────────────────────
document.addEventListener('visibilitychange', function() {
  if (document.hidden) {
    clearTimeout(pollTimer);
  } else {
    clearTimeout(pollTimer);
    poll();
  }
});
</script>
</body>
</html>
