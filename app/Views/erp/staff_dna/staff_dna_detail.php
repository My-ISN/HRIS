<?php /* Views/erp/staff_dna/detail.php */ ?>
<?php
$staffName = trim(($staffInfo['first_name'] ?? '') . ' ' . ($staffInfo['last_name'] ?? ''));

// Hitung skor per kategori
$catScores = [];
foreach ($questions as $no => $q) {
    $ans = $answeredMap[$no] ?? null;
    $val = $ans ? (int)$ans['slider_value'] : 50;
    $cat = $q['category'];
    if (!isset($catScores[$cat])) $catScores[$cat] = ['total' => 0, 'count' => 0];
    $catScores[$cat]['total'] += $val;
    $catScores[$cat]['count']++;
}
$catAvg = [];
foreach ($catScores as $cat => $v) {
    $catAvg[$cat] = round($v['total'] / $v['count']);
}
arsort($catAvg);
$top5 = array_slice($catAvg, 0, 5, true);

// Parse riwayat chat dari ai_analysis
$chatHistory = json_decode($dna['ai_analysis'] ?? '', true);
if (!is_array($chatHistory)) {
    if (!empty($dna['ai_analysis'])) {
        // Fallback jika berupa text analisis lama
        $chatHistory = [
            ['role' => 'assistant', 'content' => $dna['ai_analysis']]
        ];
    } else {
        $chatHistory = [
            ['role' => 'assistant', 'content' => "Halo! Saya adalah AI HR Analyst. Saya siap membantu Anda menganalisis dan menjawab pertanyaan seputar talenta, kepribadian, serta hasil asesmen dari **" . $staffName . "**. Silakan ajukan pertanyaan Anda."]
        ];
    }
}
?>

<style>
.dna-detail-header { background:linear-gradient(135deg, var(--theme-indicator, #6366f1), var(--theme-hover, #4f46e5)); border-radius:14px; padding:24px; color:#fff; margin-bottom:24px; }
.cat-bar-wrap  { height:10px; background:#e2e8f0; border-radius:5px; overflow:hidden; }
.cat-bar-fill  { height:100%; border-radius:5px; background:linear-gradient(90deg, var(--theme-indicator, #6366f1), var(--theme-hover, #4f46e5)); transition:width .6s ease; }
.talent-pill   { display:inline-block; background:rgba(99, 102, 241, 0.1); color:var(--theme-indicator, #6366f1); border-radius:99px; padding:4px 14px; font-size:12px; font-weight:700; margin:3px; }
.q-row-answered { border-left: 3px solid var(--theme-indicator, #6366f1); }
.q-row-unanswered { border-left: 3px solid #e2e8f0; opacity:.6; }
.mini-slider-bar { height: 5px; background:#e2e8f0; border-radius:3px; }
.mini-slider-fill { height:100%; border-radius:3px; background:linear-gradient(90deg, var(--theme-indicator, #6366f1), var(--theme-hover, #4f46e5)); }

/* Chat styles */
#chatArea {
    height: 380px;
    overflow-y: auto;
    padding: 15px;
    background: #f8f9fa;
    border-bottom: 1px solid #eef2f6;
}
.chat-msg-user, .chat-msg-ai {
    display: flex;
    margin-bottom: 15px;
    align-items: flex-end;
}
.chat-msg-user {
    justify-content: flex-end;
}
.chat-msg-ai {
    justify-content: flex-start;
}
.msg-bubble {
    max-width: 80%;
    padding: 10px 14px;
    border-radius: 14px;
    font-size: 13px;
    line-height: 1.5;
    position: relative;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}
.chat-msg-user .msg-bubble {
    background: linear-gradient(135deg, var(--theme-indicator, #6366f1), var(--theme-hover, #4f46e5));
    color: #ffffff;
    border-bottom-right-radius: 2px;
}
.chat-msg-ai .msg-bubble {
    background: #ffffff;
    color: #2d3748;
    border: 1px solid #e2e8f0;
    border-bottom-left-radius: 2px;
}
.chat-avatar {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    flex-shrink: 0;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}
.chat-avatar-ai {
    background: #ffffff;
    color: var(--theme-indicator, #6366f1);
    border: 1px solid #e2e8f0;
    margin-right: 8px;
}
.chat-avatar-user {
    background: linear-gradient(135deg, var(--theme-indicator, #6366f1), var(--theme-hover, #4f46e5));
    color: #ffffff;
    margin-left: 8px;
}
#chatInput {
    border-radius: 20px;
    padding: 8px 16px;
    border: 1px solid #cbd5e0;
    font-size: 13px;
    transition: all 0.2s ease;
}
#chatInput:focus {
    border-color: var(--theme-indicator, #6366f1);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
    outline: none;
}
#btnSendChat {
    border-radius: 50%;
    width: 34px;
    height: 34px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-left: 8px;
    background: linear-gradient(135deg, var(--theme-indicator, #6366f1), var(--theme-hover, #4f46e5));
    border: none;
    color: #fff;
    transition: transform 0.1s ease;
}
#btnSendChat:active {
    transform: scale(0.95);
}
</style>

<!-- Header Profil -->
<div class="dna-detail-header">
  <div class="d-flex align-items-center">
    <?php 
    $pfp = trim($staffInfo['profile_photo'] ?? '');
    $photo_url = '';
    $fallback_avatar = 'https://ui-avatars.com/api/?name=' . urlencode($staffName) . '&background=random&color=fff&rounded=true&size=52';

    if (!empty($pfp) && $pfp !== 'default.png' && $pfp !== 'default/perbaiki_profilmu2.jpg') {
        $is_customer = (($staffInfo['user_type'] ?? '') === 'customer');
        $folder_thumb = $is_customer ? 'clients/thumb/' : 'users/thumb/';
        $folder_orig  = $is_customer ? 'clients/' : 'users/';

        if (file_exists(FCPATH . 'uploads/' . $folder_thumb . $pfp)) {
            $photo_url = base_url('uploads/' . $folder_thumb . $pfp);
        } else if (file_exists(FCPATH . 'uploads/' . $folder_orig . $pfp)) {
            $photo_url = base_url('uploads/' . $folder_orig . $pfp);
        }
    }
    ?>
    <?php if (!empty($photo_url)): ?>
      <img src="<?= $photo_url ?>" onerror="this.onerror=null; this.src='<?= $fallback_avatar ?>';" class="rounded-circle mr-3" width="52" height="52" style="width:52px;height:52px;object-fit:cover;border: 2px solid #fff;flex-shrink:0;">
    <?php else: ?>
      <div class="rounded-circle bg-white d-flex align-items-center justify-content-center mr-3"
           style="width:52px;height:52px;font-size:22px;font-weight:700;color:var(--theme-indicator, #6366f1);flex-shrink:0;border: 2px solid #fff;">
        <?= strtoupper(substr($staffName, 0, 1)) ?>
      </div>
    <?php endif; ?>
    <div>
      <h5 class="mb-0 font-weight-700"><?= esc($staffName) ?></h5>
      <small class="opacity-75">
        Selesai: <?= $dna['completed_at'] ? date('d M Y H:i', strtotime($dna['completed_at'])) : '-' ?>
        &nbsp;·&nbsp; <?= $dna['total_answered'] ?>/90 terjawab
      </small>
    </div>
    <div class="ml-auto">
      <span class="badge badge-light text-primary px-3 py-2" style="font-size:13px">
        <i class="feather icon-check-circle mr-1"></i>Selesai
      </span>
    </div>
  </div>
</div>

<div class="row">
  <!-- KIRI: Top Talenta + Skor Kategori -->
  <div class="col-md-4">
    <!-- Top 5 Talenta -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="font-weight-700 mb-3"><i class="feather icon-award mr-1 text-primary"></i>Top 5 Talenta</h6>
        <?php foreach ($top5 as $cat => $avg): ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1">
            <span class="font-weight-600" style="font-size:13px"><?= esc($cat) ?></span>
            <span class="text-primary font-weight-700" style="font-size:13px"><?= $avg ?>%</span>
          </div>
          <div class="cat-bar-wrap">
            <div class="cat-bar-fill" style="width:<?= $avg ?>%"></div>
          </div>
        </div>
        <?php endforeach; ?>
        <div class="mt-3">
          <?php foreach (array_keys($top5) as $cat): ?>
            <span class="talent-pill"><?= esc($cat) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Semua Kategori -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="font-weight-700 mb-3"><i class="feather icon-bar-chart-2 mr-1 text-primary"></i>Semua Kategori</h6>
        <?php foreach ($catAvg as $cat => $avg): ?>
        <div class="mb-2">
          <div class="d-flex justify-content-between mb-1">
            <small><?= esc($cat) ?></small>
            <small class="text-muted"><?= $avg ?>%</small>
          </div>
          <div class="cat-bar-wrap" style="height:6px">
            <div class="cat-bar-fill" style="width:<?= $avg ?>%"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- KANAN: Analisa AI + Detail Jawaban -->
  <div class="col-md-8">
    <!-- Chat AI Box -->
    <div class="card border-0 shadow-sm mb-3" style="border-top:3px solid #4f46e5!important">
      <div class="card-body p-0">
        <!-- Header Chat -->
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
          <div>
            <h6 class="font-weight-700 mb-0"><i class="feather icon-message-square mr-2 text-primary"></i>Tanya AI tentang <?= esc($staffInfo['first_name'] ?? '') ?></h6>
            <small class="text-muted">Chat AI berbasis hasil asesmen</small>
          </div>
          <button class="btn btn-sm btn-outline-danger" id="btnResetChat" onclick="resetChat()" title="Reset Chat History">
            <i class="feather icon-rotate-ccw mr-1"></i>Reset Chat
          </button>
        </div>

        <!-- Chat Area -->
        <div id="chatArea">
          <!-- Messages will load here via JS -->
        </div>

        <!-- Typing Indicator -->
        <div id="typingIndicator" style="display:none; padding: 0 15px 15px 15px; background: #f8f9fa;">
          <div class="chat-msg-ai">
            <div class="chat-avatar chat-avatar-ai"><i class="feather icon-cpu"></i></div>
            <div class="msg-bubble" style="background:#fff; border: 1px solid #e2e8f0;">
              <div class="d-flex align-items-center py-1">
                <span class="spinner-grow spinner-grow-sm text-primary mr-1" role="status" style="width: 6px; height: 6px; animation-duration: 0.75s;"></span>
                <span class="spinner-grow spinner-grow-sm text-primary mr-1" role="status" style="width: 6px; height: 6px; animation-duration: 0.75s; animation-delay: 0.2s;"></span>
                <span class="spinner-grow spinner-grow-sm text-primary" role="status" style="width: 6px; height: 6px; animation-duration: 0.75s; animation-delay: 0.4s;"></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Input Area -->
        <div class="p-3 border-top bg-white">
          <div class="d-flex">
            <input type="text" id="chatInput" class="form-control flex-grow-1" placeholder="Tanyakan sesuatu tentang talenta staff ini..." onkeydown="if(event.key === 'Enter') sendChatMessage()">
            <button class="btn btn-primary" id="btnSendChat" onclick="sendChatMessage()">
              <i class="feather icon-send"></i>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Detail Jawaban per Pertanyaan -->
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="font-weight-700 mb-3"><i class="feather icon-list mr-1 text-primary"></i>Detail Jawaban (90 Pertanyaan)</h6>
        <div style="max-height:500px;overflow-y:auto;padding-right:6px">
          <?php foreach ($questions as $no => $q):
              $ans = $answeredMap[$no] ?? null;
              $val = $ans ? (int)$ans['slider_value'] : 50;
              $isAns = $ans && $ans['is_answered'] == 1;
              $label = $val < 20 ? 'Sangat Tidak Setuju' : ($val < 40 ? 'Tidak Setuju' : ($val < 60 ? 'Netral' : ($val < 80 ? 'Setuju' : 'Sangat Setuju')));
              $rowClass = $isAns ? 'q-row-answered' : 'q-row-unanswered';
          ?>
          <div class="<?= $rowClass ?> pl-2 mb-3 py-1">
            <div class="d-flex justify-content-between align-items-start mb-1">
              <div>
                <span class="text-muted" style="font-size:11px">No. <?= $no ?></span>
                <span class="badge badge-light ml-1" style="font-size:10px;color:#4f46e5"><?= esc($q['category']) ?></span>
              </div>
              <span class="font-weight-700 text-primary" style="font-size:12px;white-space:nowrap;margin-left:8px"><?= $val ?>/100</span>
            </div>
            <p class="mb-1" style="font-size:13px;line-height:1.4"><?= esc($q['text']) ?></p>
            <div class="d-flex align-items-center">
              <div class="mini-slider-bar flex-grow-1 mr-2">
                <div class="mini-slider-fill" style="width:<?= $val ?>%"></div>
              </div>
              <small class="text-muted" style="white-space:nowrap"><?= $label ?></small>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let chatHistory = <?= json_encode($chatHistory) ?>;
const chatArea = document.getElementById('chatArea');
const chatInput = document.getElementById('chatInput');
const btnSendChat = document.getElementById('btnSendChat');
const btnResetChat = document.getElementById('btnResetChat');
const typingIndicator = document.getElementById('typingIndicator');

function formatMarkdown(text) {
    if (!text) return '';
    let escaped = text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
    
    escaped = escaped.replace(/\n/g, '<br>');
    escaped = escaped.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    escaped = escaped.replace(/(?:^|<br>)\s*[-*]\s+(.*?)(?=$|<br>)/g, function(match, p1) {
        return '<div class="pl-3 d-flex align-items-start"><span class="mr-2">•</span><span>' + p1 + '</span></div>';
    });
    return escaped;
}

function appendMessageUI(role, content, scroll = true) {
    const isUser = role === 'user';
    const div = document.createElement('div');
    div.className = isUser ? 'chat-msg-user' : 'chat-msg-ai';
    
    const formatted = formatMarkdown(content);
    
    if (isUser) {
        div.innerHTML = `
            <div class="msg-bubble">${formatted}</div>
            <div class="chat-avatar chat-avatar-user"><i class="feather icon-user"></i></div>
        `;
    } else {
        div.innerHTML = `
            <div class="chat-avatar chat-avatar-ai"><i class="feather icon-cpu"></i></div>
            <div class="msg-bubble">${formatted}</div>
        `;
    }
    
    chatArea.appendChild(div);
    if (scroll) {
        chatArea.scrollTop = chatArea.scrollHeight;
    }
}

function renderChat() {
    chatArea.innerHTML = '';
    chatHistory.forEach(msg => {
        appendMessageUI(msg.role, msg.content, false);
    });
    chatArea.scrollTop = chatArea.scrollHeight;
}

function sendChatMessage() {
    const text = chatInput.value.trim();
    if (!text) return;
    
    chatInput.value = '';
    chatInput.disabled = true;
    btnSendChat.disabled = true;
    
    // UI Update immediately
    appendMessageUI('user', text, true);
    
    // Show Typing Indicator
    typingIndicator.style.display = 'block';
    chatArea.scrollTop = chatArea.scrollHeight;
    
    const fd = new FormData();
    fd.append('staff_id', <?= (int)$dna['staff_id'] ?>);
    fd.append('message', text);
    fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
    
    fetch('<?= site_url('erp/StaffDna/send_chat') ?>', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        typingIndicator.style.display = 'none';
        chatInput.disabled = false;
        btnSendChat.disabled = false;
        chatInput.focus();
        
        if (res.status === 'ok') {
            chatHistory = res.history;
            appendMessageUI('assistant', res.response, true);
        } else {
            alert('Gagal: ' + (res.message || 'Coba lagi'));
        }
    })
    .catch(() => {
        typingIndicator.style.display = 'none';
        chatInput.disabled = false;
        btnSendChat.disabled = false;
        alert('Koneksi error, silakan coba lagi.');
    });
}

function resetChat() {
    if (!confirm('Apakah Anda yakin ingin mengatur ulang percakapan ini?')) return;
    
    btnResetChat.disabled = true;
    const fd = new FormData();
    fd.append('staff_id', <?= (int)$dna['staff_id'] ?>);
    fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
    
    fetch('<?= site_url('erp/StaffDna/reset_chat') ?>', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        btnResetChat.disabled = false;
        if (res.status === 'ok') {
            chatHistory = [
                {
                    role: 'assistant',
                    content: "Halo! Saya adalah AI HR Analyst. Saya siap membantu Anda menganalisis dan menjawab pertanyaan seputar talenta, kepribadian, serta hasil asesmen dari **<?= esc(addslashes($staffName)) ?>**. Silakan ajukan pertanyaan Anda."
                }
            ];
            renderChat();
        } else {
            alert('Gagal reset: ' + (res.message || 'Coba lagi'));
        }
    })
    .catch(() => {
        btnResetChat.disabled = false;
        alert('Koneksi error, silakan coba lagi.');
    });
}

// Initial render
document.addEventListener('DOMContentLoaded', () => {
    renderChat();
});
</script>
