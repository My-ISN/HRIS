<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🔊 Intercom Listener</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    background: #0f0f1a; color: #fff;
    font-family: 'Segoe UI', system-ui, sans-serif;
    min-height: 100vh; display: flex; flex-direction: column;
    align-items: center; justify-content: center; padding: 20px;
  }
  .status-ring {
    width: 140px; height: 140px; border-radius: 50%;
    border: 4px solid #1e1e3a;
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 28px; transition: border-color .3s;
  }
  .status-ring.active {
    border-color: #6366f1;
    animation: pulse-ring 1.2s ease-out infinite;
  }
  @keyframes pulse-ring {
    0%   { box-shadow: 0 0 0 0 rgba(99,102,241,.6); }
    70%  { box-shadow: 0 0 0 30px rgba(99,102,241,0); }
    100% { box-shadow: 0 0 0 0 rgba(99,102,241,0); }
  }
  .status-icon { font-size: 56px; }
  h1 { font-size: 22px; font-weight: 700; color: #e2e8f0; margin-bottom: 8px; text-align: center; }
  .subtitle { font-size: 13px; color: #64748b; text-align: center; margin-bottom: 32px; line-height: 1.6; }
  .status-bar {
    display: flex; align-items: center; gap: 8px;
    background: #1a1a2e; border-radius: 30px;
    padding: 10px 18px; font-size: 13px; color: #94a3b8;
    margin-bottom: 24px; border: 1px solid #1e1e3a;
  }
  .dot { width: 8px; height: 8px; border-radius: 50%; background: #475569; }
  .dot.online  { background: #22c55e; animation: blink 2s infinite; }
  .dot.playing { background: #6366f1; animation: blink .6s infinite; }
  .dot.waiting { background: #f59e0b; }
  @keyframes blink { 0%,100%{ opacity:1 } 50%{ opacity:.3 } }
  .last-msg-box {
    background: #1a1a2e; border: 1px solid #1e1e3a; border-radius: 16px;
    padding: 18px 22px; max-width: 440px; width: 100%;
    text-align: center; margin-bottom: 24px; min-height: 80px;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
  }
  .last-msg-label { font-size: 11px; color: #475569; text-transform: uppercase; letter-spacing: .08em; margin-bottom: 8px; }
  .last-msg-text  { font-size: 18px; color: #c7d2fe; font-weight: 600; line-height: 1.4; }
  .last-msg-time  { font-size: 11px; color: #475569; margin-top: 6px; }
  .queue-box {
    background: #1a1a2e; border: 1px solid #1e1e3a; border-radius: 16px;
    padding: 14px 18px; max-width: 440px; width: 100%; margin-bottom: 24px;
  }
  .queue-label { font-size: 11px; color: #475569; text-transform: uppercase; letter-spacing: .08em; margin-bottom: 10px; }
  .queue-item {
    font-size: 13px; color: #64748b; padding: 6px 0;
    border-bottom: 1px solid #1e1e3a;
  }
  .queue-item:last-child { border-bottom: none; }
  .error-bar {
    background: #450a0a; border: 1px solid #7f1d1d; color: #fca5a5;
    border-radius: 10px; padding: 10px 16px; font-size: 13px;
    margin-bottom: 16px; max-width: 440px; width: 100%; text-align: center; display: none;
  }
  /* Tombol unlock — WAJIB tap sekali saja saat pertama buka */
  .unlock-overlay {
    position: fixed; inset: 0;
    background: rgba(15,15,26,.97);
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    z-index: 999;
  }
  .unlock-overlay h2 { font-size: 24px; font-weight: 700; margin-bottom: 12px; }
  .unlock-overlay p  { font-size: 14px; color: #64748b; margin-bottom: 32px; text-align: center; line-height: 1.6; }
  .unlock-btn {
    background: linear-gradient(135deg,#6366f1,#8b5cf6);
    color: #fff; border: none; border-radius: 16px;
    padding: 20px 48px; font-size: 18px; font-weight: 700;
    cursor: pointer; box-shadow: 0 4px 24px rgba(99,102,241,.5);
  }
  .unlock-btn:active { opacity: .85; transform: scale(.97); }
  .info-footer { font-size: 11px; color: #334155; text-align: center; line-height: 1.7; }
</style>
</head>
<body>

<!-- Overlay ini tampil saat pertama buka — satu kali klik, selamanya aktif -->
<div class="unlock-overlay" id="unlock_overlay">
  <div style="font-size:64px;margin-bottom:20px">🔊</div>
  <h2>Intercom Listener</h2>
  <p>Tap sekali untuk mengaktifkan suara.<br>Setelah ini halaman akan berbunyi otomatis.</p>
  <button class="unlock-btn" onclick="doUnlock()">Aktifkan Suara</button>
</div>

<div class="status-ring" id="status_ring">
  <span class="status-icon" id="status_icon">🔊</span>
</div>

<h1>Intercom Listener</h1>
<p class="subtitle">Halaman ini berbunyi otomatis saat ada pesan masuk<br>Biarkan tab ini tetap terbuka</p>

<div class="status-bar">
  <span class="dot online" id="status_dot"></span>
  <span id="status_text">Menunggu pesan...</span>
</div>

<div class="error-bar" id="error_bar"></div>

<div class="last-msg-box">
  <div class="last-msg-label">Pesan Terakhir</div>
  <div class="last-msg-text" id="last_msg_text" style="color:#475569">Belum ada pesan</div>
  <div class="last-msg-time" id="last_msg_time"></div>
</div>

<div class="queue-box" id="queue_box" style="display:none">
  <div class="queue-label">⏳ Antrian</div>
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
var elRing    = document.getElementById('status_ring');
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
    setStatus('online', 'Siap — menunggu pesan');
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
    setStatus('online', 'Siap — menunggu pesan');
    elRing.classList.remove('active');
    elIcon.textContent = '🔊';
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

  setStatus('playing', '🎙️ Sedang berbunyi...');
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
    html += '<div class="queue-item"><span style="color:#6366f1;font-weight:600">#' + (i+1) + '</span> ' + escHtml(m.message) + '</div>';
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
