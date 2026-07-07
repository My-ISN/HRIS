<?php
/** @var array $history */
/** @var array $user_info */
/** @var string $title */
?>

<style>
/* Stat Cards Styles (Matching Bugs page) */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

/* Custom CSS for Chat AI ISN */
.chat-time {
  font-size: 0.75rem;
  color: #999;
  margin-top: 4px;
  padding: 0 4px;
}

.avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.avatar-ai {
  background: #f3ebff;
  color: #6a11cb;
  margin-right: 12px;
}

.avatar-user {
  background: #eef2f3;
  color: #4b6cb7;
  margin-left: 12px;
}

.bubble-wrap {
  display: flex;
  margin-bottom: 20px;
  align-items: flex-start;
}

.bubble-wrap.user {
  flex-direction: row-reverse;
}

.bubble {
  max-width: 85%;
  padding: 14px 20px;
  border-radius: 18px;
  line-height: 1.6;
  font-size: 0.95rem;
  word-break: break-word;
}

.bubble-ai {
  background: #ffffff;
  border-bottom-left-radius: 4px;
  color: #2c3e50;
  border: 1px solid #eaeaea;
}

.bubble-user {
  background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
  color: #ffffff;
  border-bottom-right-radius: 4px;
}

/* HTML Table styles returned inside AI Bubbles */
.bubble-ai table {
  margin-top: 10px;
  margin-bottom: 5px;
  font-size: 0.85rem;
  background-color: #ffffff;
  border-collapse: collapse;
  width: 100%;
}
.bubble-ai th {
  background-color: #f6f8fa !important;
  color: #333;
  font-weight: 600;
}
.bubble-ai td, .bubble-ai th {
  padding: 6px 10px !important;
  border: 1px solid #e1e4e8 !important;
}

/* Code / SQL block style inside AI response */
.bubble-ai blockquote {
  background-color: #f8f9fa;
  border-left: 3px solid #6a11cb;
  padding: 8px 12px;
  margin: 10px 0 0 0;
  font-family: monospace;
  font-size: 0.8rem;
  color: #666;
  border-radius: 0 4px 4px 0;
}

/* Custom Scrollbar for Chat Box */
#chatBox::-webkit-scrollbar {
  width: 6px;
}
#chatBox::-webkit-scrollbar-thumb {
  background: #cbd5e0;
  border-radius: 10px;
}
#chatBox::-webkit-scrollbar-track {
  background: transparent;
}

.quick-query-btn {
  transition: all 0.2s ease-in-out;
}
.quick-query-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 3px 8px rgba(106,17,203,0.2);
  background-color: #6a11cb !important;
  color: #fff !important;
}
</style>

<!-- Page Header (Matching Bugs Page Header) -->
<div class="row mb-3 mt-2">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Chat AI ISN
      </h4>
      <button class="btn btn-primary shadow-sm" id="clearChatBtn" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;background: #6a11cb;border-color:#6a11cb;">
        <i class="fas fa-trash-alt mr-2"></i> Kosongkan Chat
      </button>
    </div>
  </div>
</div>

<!-- Chat Card Container (Matching Bugs Card Container) -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body p-0 d-flex flex-column" style="height: 70vh;">

    <!-- Chat Box -->
    <div id="chatBox" class="flex-grow-1 p-4 overflow-auto" style="scroll-behavior: smooth; background-color: #fafbfc !important; border-top-left-radius: 12px; border-top-right-radius: 12px;">
      <!-- Greeting -->
      <div class="bubble-wrap">
        <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
        <div>
          <div class="bubble bubble-ai shadow-sm">
            Halo, <strong><?= esc($user_info['first_name']) ?></strong>! Saya adalah asisten kecerdasan buatan ISN.<br>
            Saya memiliki akses penuh dan aman ke seluruh database HRIS. Anda bisa menanyakan apa saja, seperti data karyawan, absensi, gaji, work log, hingga status proyek/penyewaan laptop.<br><br>
            <em>Contoh yang bisa Anda tanyakan:</em>
            <ul class="mb-0 pl-3 mt-1">
              <li>"Tampilkan daftar 5 karyawan yang memiliki gaji tertinggi beserta jabatannya"</li>
              <li>"Siapa saja karyawan yang melakukan clock-in kemarin?"</li>
              <li>"Tampilkan total jam kerja (work log) per karyawan bulan ini"</li>
              <li>"Berapa banyak laptop yang saat ini disewa dengan status belum lunas?"</li>
            </ul>
          </div>
          <div class="chat-time">Asisten AI</div>
        </div>
      </div>

      <!-- History -->
      <?php foreach ($history as $h): ?>
        <div class="bubble-wrap <?= $h['role'] === 'user' ? 'user' : '' ?>">
          <?php if ($h['role'] !== 'user'): ?>
            <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
          <?php endif; ?>
          <div>
            <div class="bubble <?= $h['role'] === 'user' ? 'bubble-user shadow-sm' : 'bubble-ai shadow-sm' ?>">
              <?php if ($h['role'] === 'user'): ?>
                <?= nl2br(esc($h['content'])) ?>
              <?php else: ?>
                <?= $h['content'] // Response AI boleh mengandung HTML table/formatting ?>
              <?php endif; ?>
            </div>
            <div class="chat-time"><?= date('H:i', strtotime($h['created_at'])) ?></div>
          </div>
          <?php if ($h['role'] === 'user'): ?>
            <div class="avatar avatar-user bg-secondary"><i class="fa fa-user"></i></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Input area -->
    <div class="input-area card-footer bg-white border-top p-3" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
      <!-- Quick suggestions -->
      <div class="d-flex gap-2 flex-wrap mb-3">
        <?php
        $quickQueries = [
          'Daftar karyawan aktif & departemen',
          'Absensi hari ini',
          'Karyawan ultah bulan ini',
          'Total laptop disewa bulanan'
        ];
        foreach ($quickQueries as $q): ?>
          <button class="btn btn-sm btn-outline-primary rounded-pill quick-query-btn px-3" style="font-size: .8rem; font-weight: 500; border-color: #6a11cb; color: #6a11cb;" data-q="<?= esc($q) ?>">
            <?= esc($q) ?>
          </button>
        <?php endforeach; ?>
      </div>

      <div class="d-flex" style="gap: 10px;">
        <input type="text" id="chatInput" class="form-control rounded-pill border-2 px-4" style="height: 48px; font-size: 0.95rem; border-color: #dee2e6;" placeholder="Ketik pertanyaan database Anda di sini (misal: 'siapa karyawan IT dengan gaji tertinggi?')..." autocomplete="off">
        <button class="btn btn-primary rounded-pill px-4 shadow-sm font-weight-bold d-flex align-items-center justify-content-center" id="sendBtn" type="button" style="background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%); border: none; min-width: 110px; height: 48px;">
          <i class="fas fa-paper-plane mr-2"></i> Kirim
        </button>
      </div>
    </div>

  </div>
</div>

<script>
  const BASE_URL = '<?= site_url() ?>';

  document.addEventListener('DOMContentLoaded', () => {
    const chatBox = document.getElementById('chatBox');
    const input   = document.getElementById('chatInput');
    const sendBtn = document.getElementById('sendBtn');
    const clearBtn = document.getElementById('clearChatBtn');

    // Auto scroll to bottom
    chatBox.scrollTop = chatBox.scrollHeight;

    async function sendMessage() {
      const msg = input.value.trim();
      if (!msg) return;

      input.value = '';
      input.disabled = true;
      sendBtn.disabled = true;

      // Add user message bubble
      const userBubble = `
      <div class="bubble-wrap user">
        <div class="avatar avatar-user bg-secondary"><i class="fa fa-user"></i></div>
        <div>
          <div class="bubble bubble-user shadow-sm">${escapeHtml(msg).replace(/\n/g, '<br>')}</div>
          <div class="chat-time">Anda</div>
        </div>
      </div>`;
      chatBox.insertAdjacentHTML('beforeend', userBubble);
      chatBox.scrollTop = chatBox.scrollHeight;

      // Add thinking/loading bubble
      const loadingId = 'ai-loading-' + Date.now();
      const aiLoading = `
      <div class="bubble-wrap" id="${loadingId}">
        <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
        <div>
          <div class="bubble bubble-ai shadow-sm"><i class="fas fa-spinner fa-spin mr-2"></i> Sedang memproses data...</div>
          <div class="chat-time">Asisten AI</div>
        </div>
      </div>`;
      chatBox.insertAdjacentHTML('beforeend', aiLoading);
      chatBox.scrollTop = chatBox.scrollHeight;

      try {
        const res = await fetch(BASE_URL + 'erp/ai-chat-isn/send', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: new URLSearchParams({
            message: msg,
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
          })
        });
        const data = await res.json();

        // Hapus loading
        const loader = document.getElementById(loadingId);
        if (loader) loader.remove();

        if (data.error) {
          toastr.error(data.error);
          return;
        }

        const aiMsg = data.reply || "Maaf, terjadi kesalahan.";
        const aiBubble = `
        <div class="bubble-wrap">
          <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
          <div>
            <div class="bubble bubble-ai shadow-sm">${aiMsg}</div>
            <div class="chat-time">Asisten AI</div>
          </div>
        </div>`;
        chatBox.insertAdjacentHTML('beforeend', aiBubble);
        chatBox.scrollTop = chatBox.scrollHeight;
      } catch (e) {
        const loader = document.getElementById(loadingId);
        if (loader) loader.remove();
        toastr.error("Gagal terhubung ke AI database.");
      } finally {
        input.disabled = false;
        sendBtn.disabled = false;
        input.focus();
      }
    }

    sendBtn.addEventListener('click', sendMessage);
    input.addEventListener('keydown', e => {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
      }
    });

    document.querySelectorAll('.quick-query-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        input.value = btn.dataset.q;
        sendMessage();
      });
    });

    if (clearBtn) {
      clearBtn.addEventListener('click', async () => {
        if (!confirm("Apakah Anda yakin ingin menghapus semua riwayat percakapan?")) return;
        clearBtn.disabled = true;
        try {
          const res = await fetch(BASE_URL + 'erp/ai-chat-isn/clear', {
            method: 'POST',
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
              '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
            })
          });
          const data = await res.json();
          if (data.success) {
            chatBox.innerHTML = `
            <div class="bubble-wrap">
              <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
              <div>
                <div class="bubble bubble-ai shadow-sm">Riwayat chat telah dibersihkan. Ada informasi database apa lagi yang ingin Anda ketahui?</div>
                <div class="chat-time">Asisten AI</div>
              </div>
            </div>`;
            toastr.success("Riwayat chat berhasil dikosongkan.");
          } else {
            toastr.error("Gagal mengosongkan chat.");
          }
        } catch (e) {
          toastr.error("Gagal menghubungi server.");
        } finally {
          clearBtn.disabled = false;
        }
      });
    }

    function escapeHtml(text) {
      return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
    }
  });
</script>
