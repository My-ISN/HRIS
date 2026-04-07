<?php /** @var array $knowledgeStats @var array $chatStats @var array $knowledgeList @var array $history @var array $kategoriList */ ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($title) ?> � HRIS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root {
  --primary: #4f46e5;
  --primary-light: #eef2ff;
  --bubble-ai: #f1f5f9;
  --bubble-user: #4f46e5;
}
body { background: #f8fafc; font-family: 'Segoe UI', sans-serif; }
.sidebar-card { border: none; border-radius: 16px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
.chat-container { height: 480px; overflow-y: auto; padding: 1.25rem; background: #fff;
  border-radius: 16px; border: 1.5px solid #e2e8f0; scroll-behavior: smooth; }
.bubble { max-width: 80%; padding: .65rem 1rem; border-radius: 18px; font-size: .92rem; line-height: 1.5; word-break: break-word; }
.bubble-ai   { background: var(--bubble-ai); color: #1e293b; border-bottom-left-radius: 4px; }
.bubble-user { background: var(--bubble-user); color: #fff; border-bottom-right-radius: 4px; margin-left: auto; }
.bubble-wrap { display: flex; align-items: flex-end; gap: .5rem; margin-bottom: .75rem; }
.bubble-wrap.user { flex-direction: row-reverse; }
.avatar { width: 32px; height: 32px; border-radius: 50%; display:flex; align-items:center;
  justify-content:center; font-size: .8rem; flex-shrink: 0; }
.avatar-ai   { background: var(--primary-light); color: var(--primary); }
.avatar-user { background: #c7d2fe; color: var(--primary); }
.chat-time   { font-size: .72rem; color: #94a3b8; margin-top: .2rem; }
.typing-dot  { width: 8px; height: 8px; background: #94a3b8; border-radius: 50%; display:inline-block;
  animation: bounce .9s infinite; }
.typing-dot:nth-child(2) { animation-delay: .2s; }
.typing-dot:nth-child(3) { animation-delay: .4s; }
@keyframes bounce { 0%,60%,100%{transform:translateY(0)} 30%{transform:translateY(-6px)} }
.stat-badge  { font-size: .78rem; padding: .25rem .65rem; border-radius: 20px; }
.knowledge-table th { font-size: .82rem; color: #64748b; font-weight: 600; }
.knowledge-table td { font-size: .85rem; vertical-align: middle; }
.badge-kategori { font-size: .72rem; padding: .2rem .6rem; border-radius: 20px; }
.input-area { border-top: 1.5px solid #e2e8f0; padding: 1rem; background: #fff; border-radius: 0 0 16px 16px; }
</style>
</head>
<body>

<div class="container-fluid py-4 px-4">
<div class="d-flex align-items-center mb-4 gap-3">
  <div style="width:46px;height:46px;background:var(--primary);border-radius:14px;display:flex;align-items:center;justify-content:center;">
    <i class="fa fa-robot text-white fs-5"></i>
  </div>
  <div>
    <h4 class="mb-0 fw-bold">AI Assistant</h4>
    <small class="text-muted">Powered by Gemini 1.5 Flash</small>
  </div>
  <div class="ms-auto d-flex gap-2">
    <span class="stat-badge bg-indigo-50 text-indigo-700 border" style="background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe;">
      <i class="fa fa-database me-1"></i> <?= $knowledgeStats['aktif'] ?> Knowledge
    </span>
    <span class="stat-badge" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;">
      <i class="fa fa-comments me-1"></i> <?= $chatStats['web_sessions_today'] ?> Chat hari ini
    </span>
    <span class="stat-badge" style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;">
      <i class="fab fa-whatsapp me-1"></i> <?= $chatStats['wa_sessions_today'] ?> WA hari ini
    </span>
  </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="aiTab">
  <li class="nav-item">
    <a class="nav-link active" data-bs-toggle="tab" href="#tab-chat">
      <i class="fa fa-comments me-1"></i> Chat AI
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#tab-teach">
      <i class="fa fa-graduation-cap me-1"></i> Ngajarin AI
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#tab-knowledge">
      <i class="fa fa-book me-1"></i> Knowledge Base
    </a>
  </li>
</ul>

<div class="tab-content">

  <!-- ======================================================= -->
  <!-- TAB 1: CHAT -->
  <!-- ======================================================= -->
  <div class="tab-pane fade show active" id="tab-chat">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="sidebar-card card">
          <!-- Chat area -->
          <div class="chat-container" id="chatBox">
            <!-- Bubble awal -->
            <div class="bubble-wrap">
              <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
              <div>
                <div class="bubble bubble-ai">
                  Halo! ?? Saya asisten AI sewa laptop. Tanya apa saja soal harga, spesifikasi, cara sewa, dll!
                </div>
                <div class="chat-time">Asisten</div>
              </div>
            </div>

            <?php foreach ($history as $h): ?>
            <div class="bubble-wrap <?= $h['role'] === 'user' ? 'user' : '' ?>">
              <?php if ($h['role'] !== 'user'): ?>
              <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
              <?php endif; ?>
              <div>
                <div class="bubble <?= $h['role'] === 'user' ? 'bubble-user' : 'bubble-ai' ?>">
                  <?= nl2br(esc($h['content'])) ?>
                </div>
                <div class="chat-time"><?= date('H:i', strtotime($h['created_at'])) ?></div>
              </div>
              <?php if ($h['role'] === 'user'): ?>
              <div class="avatar avatar-user"><i class="fa fa-user"></i></div>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>

          <!-- Input area -->
          <div class="input-area">
            <!-- Quick questions -->
            <div class="d-flex gap-2 flex-wrap mb-2">
              <?php
              $quickQ = ['Berapa harga sewa?', 'Laptop apa saja?', 'Bagaimana cara sewa?', 'Area pengiriman?'];
              foreach ($quickQ as $q): ?>
              <button class="btn btn-sm btn-outline-secondary rounded-pill quick-btn" style="font-size:.8rem;" data-q="<?= esc($q) ?>">
                <?= esc($q) ?>
              </button>
              <?php endforeach; ?>
            </div>
            <div class="d-flex gap-2">
              <input type="text" id="chatInput" class="form-control rounded-pill"
                placeholder="Tulis pesan..." style="border-color:#c7d2fe;" autocomplete="off">
              <button class="btn btn-primary rounded-pill px-3" id="sendBtn" style="background:var(--primary);border-color:var(--primary);">
                <i class="fa fa-paper-plane"></i>
              </button>
              <button class="btn btn-outline-secondary rounded-pill px-2" id="clearBtn" title="Hapus riwayat chat">
                <i class="fa fa-trash-alt"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ======================================================= -->
  <!-- TAB 2: NGAJARIN AI -->
  <!-- ======================================================= -->
  <div class="tab-pane fade" id="tab-teach">
    <div class="row justify-content-center">
      <div class="col-lg-6">
        <div class="sidebar-card card p-4">
          <h5 class="fw-bold mb-1"><i class="fa fa-graduation-cap me-2 text-primary"></i>Ngajarin AI</h5>
          <p class="text-muted small mb-4">Tambahkan pengetahuan baru. AI langsung tahu di chat berikutnya.</p>

          <div id="teachAlert"></div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Kategori</label>
            <select class="form-select" id="teachKategori">
              <?php foreach ($kategoriList as $k): ?>
              <option value="<?= esc($k) ?>"><?= esc($k) ?></option>
              <?php endforeach; ?>
              <option value="__custom__">+ Kategori baru...</option>
            </select>
            <input type="text" class="form-control mt-2 d-none" id="teachKategoriCustom" placeholder="Nama kategori baru">
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Judul / Topik</label>
            <input type="text" class="form-control" id="teachJudul"
              placeholder="cth: Tarif Sewa Mingguan">
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Isi Pengetahuan</label>
            <textarea class="form-control" id="teachIsi" rows="5"
              placeholder="Tulis detail informasinya di sini...&#10;cth: Sewa mingguan (7 hari) Rp 400.000. Hemat dibanding harian."></textarea>
            <div class="form-text">Tulis sejelas dan selengkap mungkin agar AI bisa jawab dengan akurat.</div>
          </div>

          <button class="btn btn-primary w-100 fw-semibold" id="saveKnowledgeBtn">
            <i class="fa fa-floppy-disk me-1"></i> Simpan & Ajarkan ke AI
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- ======================================================= -->
  <!-- TAB 3: KNOWLEDGE BASE -->
  <!-- ======================================================= -->
  <div class="tab-pane fade" id="tab-knowledge">
    <div class="card sidebar-card p-3">
      <div class="d-flex align-items-center mb-3 gap-2">
        <h5 class="fw-bold mb-0"><i class="fa fa-book me-2 text-primary"></i>Knowledge Base</h5>
        <span class="badge bg-primary rounded-pill ms-auto" id="knowledgeCount"><?= count($knowledgeList) ?></span>
        <button class="btn btn-sm btn-outline-primary" id="refreshKnowledgeBtn">
          <i class="fa fa-refresh"></i> Refresh
        </button>
      </div>
      <div class="table-responsive">
        <table class="table knowledge-table align-middle">
          <thead class="table-light">
            <tr>
              <th width="110">Kategori</th>
              <th>Judul</th>
              <th>Isi (ringkas)</th>
              <th width="90">Aksi</th>
            </tr>
          </thead>
          <tbody id="knowledgeTbody">
            <?php foreach ($knowledgeList as $k): ?>
            <tr data-id="<?= $k['id'] ?>" data-kategori="<?= esc($k['kategori']) ?>" data-judul="<?= esc($k['judul']) ?>" data-isi="<?= esc($k['isi']) ?>">
              <td>
                <span class="badge badge-kategori bg-primary-subtle text-primary-emphasis">
                  <?= esc($k['kategori']) ?>
                </span>
              </td>
              <td class="fw-semibold"><?= esc($k['judul']) ?></td>
              <td class="text-muted" style="max-width:300px;">
                <div style="overflow:hidden;max-height:2.8em;line-height:1.4em;">
                  <?= esc(substr($k['isi'], 0, 120)) . (strlen($k['isi']) > 120 ? '...' : '') ?>
                </div>
              </td>
              <td>
                <button class="btn btn-sm btn-outline-primary edit-knowledge-btn me-1" data-id="<?= $k['id'] ?>" title="Edit">
                  <i class="fa fa-pen"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger delete-knowledge-btn" data-id="<?= $k['id'] ?>" title="Hapus">
                  <i class="fa fa-trash-alt"></i>
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php if (empty($knowledgeList)): ?>
        <div class="text-center text-muted py-4">
          <i class="fa fa-book-open fa-2x mb-2 d-block"></i>
          Belum ada knowledge. Tambahkan di tab "Ngajarin AI".
        </div>
        <?php endif; ?>
        <!-- Pagination -->
        <div class="d-flex align-items-center justify-content-between mt-3 px-1" id="knowledgePaginationWrap">
          <small class="text-muted" id="knowledgePagInfo"></small>
          <nav><ul class="pagination pagination-sm mb-0" id="knowledgePagination"></ul></nav>
        </div>
      </div>
    </div>
  </div>

</div><!-- /tab-content -->
</div><!-- /container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const BASE_URL  = '<?= rtrim(base_url(), '/') . '/' ?>';
const CSRF_NAME = '<?= csrf_token() ?>';
const CSRF_HASH = '<?= csrf_hash() ?>';
const chatBox   = document.getElementById('chatBox');
const input     = document.getElementById('chatInput');

function postBody(params) {
  params[CSRF_NAME] = CSRF_HASH;
  return new URLSearchParams(params);
}

function escHtml(str) {
  return String(str).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// -- Scroll ke bawah ------------------------------------------------------
function scrollBottom() {
  chatBox.scrollTop = chatBox.scrollHeight;
}
scrollBottom();

// -- Render bubble --------------------------------------------------------
function addBubble(role, text, time = null) {
  const isUser = role === 'user';
  const t = time ?? new Date().toLocaleTimeString('id', {hour:'2-digit',minute:'2-digit'});
  const html = `
    <div class="bubble-wrap ${isUser ? 'user' : ''}">
      ${!isUser ? '<div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>' : ''}
      <div>
        <div class="bubble ${isUser ? 'bubble-user' : 'bubble-ai'}">${text.replace(/\n/g,'<br>')}</div>
        <div class="chat-time">${t}</div>
      </div>
      ${isUser ? '<div class="avatar avatar-user"><i class="fa fa-user"></i></div>' : ''}
    </div>`;
  chatBox.insertAdjacentHTML('beforeend', html);
  scrollBottom();
}

// -- Typing indicator -----------------------------------------------------
function showTyping() {
  chatBox.insertAdjacentHTML('beforeend', `
    <div class="bubble-wrap" id="typingIndicator">
      <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
      <div class="bubble bubble-ai" style="padding:.5rem .9rem;">
        <span class="typing-dot"></span>
        <span class="typing-dot"></span>
        <span class="typing-dot"></span>
      </div>
    </div>`);
  scrollBottom();
}
function hideTyping() {
  document.getElementById('typingIndicator')?.remove();
}

// -- Kirim pesan ----------------------------------------------------------
async function sendMessage() {
  const msg = input.value.trim();
  if (!msg) return;
  input.value = '';
  document.getElementById('sendBtn').disabled = true;

  addBubble('user', msg);
  showTyping();

  try {
    const res = await fetch(BASE_URL + 'erp/ai/send', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: postBody({ message: msg }),
    });
    const data = await res.json();
    hideTyping();
    addBubble('ai', data.reply || 'Maaf, tidak ada respons.');
  } catch (e) {
    hideTyping();
    addBubble('ai', 'Koneksi gagal. Coba lagi.');
  } finally {
    document.getElementById('sendBtn').disabled = false;
    input.focus();
  }
}

document.getElementById('sendBtn').addEventListener('click', sendMessage);
input.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); } });

// -- Quick questions -------------------------------------------------------
document.querySelectorAll('.quick-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    input.value = btn.dataset.q;
    sendMessage();
  });
});

// -- Hapus riwayat --------------------------------------------------------
document.getElementById('clearBtn').addEventListener('click', async () => {
  if (!confirm('Hapus riwayat chat?')) return;
  await fetch(BASE_URL + 'erp/ai/clear', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: postBody({}),
  });
  // Kosongkan chatBox kecuali greeting pertama
  chatBox.innerHTML = `
    <div class="bubble-wrap">
      <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
      <div>
        <div class="bubble bubble-ai">Halo! ?? Riwayat chat dihapus. Ada yang bisa saya bantu?</div>
        <div class="chat-time">Asisten</div>
      </div>
    </div>`;
});

// -- Simpan Knowledge -----------------------------------------------------
const kategoriSel    = document.getElementById('teachKategori');
const kategoriCustom = document.getElementById('teachKategoriCustom');

kategoriSel.addEventListener('change', () => {
  kategoriCustom.classList.toggle('d-none', kategoriSel.value !== '__custom__');
});

document.getElementById('saveKnowledgeBtn').addEventListener('click', async () => {
  const kategori = kategoriSel.value === '__custom__'
    ? kategoriCustom.value.trim()
    : kategoriSel.value;
  const judul = document.getElementById('teachJudul').value.trim();
  const isi   = document.getElementById('teachIsi').value.trim();
  const alert = document.getElementById('teachAlert');

  if (!kategori || !judul || !isi) {
    alert.innerHTML = '<div class="alert alert-warning py-2">Semua field wajib diisi.</div>';
    return;
  }

  const btn = document.getElementById('saveKnowledgeBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Menyimpan...';

  try {
    const res  = await fetch(BASE_URL + 'erp/ai/knowledge/save', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: postBody({ kategori, judul, isi }),
    });
    const data = await res.json();

    if (data.success) {
      alert.innerHTML = `<div class="alert alert-success py-2"><i class="fa fa-check me-1"></i>${data.message}</div>`;
      document.getElementById('teachJudul').value = '';
      document.getElementById('teachIsi').value   = '';
      await refreshKnowledgeTable();
    } else {
      alert.innerHTML = `<div class="alert alert-danger py-2">${data.message}</div>`;
    }
  } catch (e) {
    alert.innerHTML = '<div class="alert alert-danger py-2">Koneksi gagal.</div>';
  } finally {
    btn.disabled = false;
    btn.innerHTML = '<i class="fa fa-floppy-disk me-1"></i> Simpan & Ajarkan ke AI';
  }
});

// -- Edit & Hapus Knowledge ------------------------------------------------
document.getElementById('knowledgeTbody').addEventListener('click', async e => {

  // HAPUS
  const delBtn = e.target.closest('.delete-knowledge-btn');
  if (delBtn) {
    if (!confirm('Hapus knowledge ini?')) return;
    const id  = delBtn.dataset.id;
    const res = await fetch(BASE_URL + 'erp/ai/knowledge/delete', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
      body: postBody({ id }),
    });
    const data = await res.json();
    if (data.success) {
      delBtn.closest('tr').remove();
      updateKnowledgeCount();
    } else {
      alert(data.message || 'Gagal menghapus.');
    }
    return;
  }

  // EDIT — isi form dengan data baris yang diklik
  const editBtn = e.target.closest('.edit-knowledge-btn');
  if (editBtn) {
    const tr       = editBtn.closest('tr');
    const kategori = tr.dataset.kategori;
    const judul    = tr.dataset.judul;
    const isi      = tr.dataset.isi;

    const sel         = document.getElementById('teachKategori');
    const customInput = document.getElementById('teachKategoriCustom');
    const optExists   = [...sel.options].some(o => o.value === kategori);
    if (optExists) {
      sel.value = kategori;
      customInput.classList.add('d-none');
    } else {
      sel.value = '__custom__';
      customInput.value = kategori;
      customInput.classList.remove('d-none');
    }
    document.getElementById('teachJudul').value = judul;
    document.getElementById('teachIsi').value   = isi;

    document.getElementById('teachKategori').scrollIntoView({ behavior: 'smooth', block: 'center' });
    document.getElementById('teachJudul').focus();
    document.getElementById('teachAlert').innerHTML =
      '<div class="alert alert-info py-2"><i class="fa fa-pen me-1"></i>Mode edit — ubah isi lalu klik <strong>Simpan & Ajarkan ke AI</strong>.</div>';
  }
});

// -- Refresh tabel knowledge -----------------------------------------------
window.refreshKnowledgeTable = async function refreshKnowledgeTable() {
  const res  = await fetch(BASE_URL + 'erp/ai/knowledge/list', {
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
  });
  const data = await res.json();
  if (!data.success) return;

  const tbody = document.getElementById('knowledgeTbody');
  tbody.innerHTML = data.data.map(k => `
    <tr data-id="${k.id}" data-kategori="${escHtml(k.kategori)}" data-judul="${escHtml(k.judul)}" data-isi="${escHtml(k.isi)}">
      <td><span class="badge badge-kategori bg-primary-subtle text-primary-emphasis">${k.kategori}</span></td>
      <td class="fw-semibold">${k.judul}</td>
      <td class="text-muted" style="max-width:300px;">
        <div style="overflow:hidden;max-height:2.8em;line-height:1.4em;">
          ${k.isi.length > 120 ? k.isi.substring(0,120)+'...' : k.isi}
        </div>
      </td>
      <td>
        <button class="btn btn-sm btn-outline-primary edit-knowledge-btn me-1" data-id="${k.id}" title="Edit"><i class="fa fa-pen"></i></button>
        <button class="btn btn-sm btn-outline-danger delete-knowledge-btn" data-id="${k.id}" title="Hapus"><i class="fa fa-trash-alt"></i></button>
      </td>
    </tr>`).join('');

  document.getElementById('knowledgeCount').textContent = data.data.length;
}

function updateKnowledgeCount() {
  const count = document.querySelectorAll('#knowledgeTbody tr').length;
  document.getElementById('knowledgeCount').textContent = count;
}

document.getElementById('refreshKnowledgeBtn').addEventListener('click', refreshKnowledgeTable);

// -- Pagination Knowledge Base ---------------------------------------------
const KB_PER_PAGE = 10;
let kbCurrentPage = 1;
let kbAllRows = [];

function kbInitPagination() {
  kbAllRows = Array.from(document.querySelectorAll('#knowledgeTbody tr'));
  kbCurrentPage = 1;
  kbRenderPage();
}

function kbRenderPage() {
  const total     = kbAllRows.length;
  const totalPage = Math.ceil(total / KB_PER_PAGE);
  const start     = (kbCurrentPage - 1) * KB_PER_PAGE;
  const end       = Math.min(start + KB_PER_PAGE, total);

  // Show/hide rows
  kbAllRows.forEach((tr, i) => {
    tr.style.display = (i >= start && i < end) ? '' : 'none';
  });

  // Info
  const infoEl = document.getElementById('knowledgePagInfo');
  const wrapEl = document.getElementById('knowledgePaginationWrap');
  if (total === 0) { wrapEl.style.display = 'none'; return; }
  wrapEl.style.display = '';
  infoEl.textContent = `Menampilkan ${start + 1}–${end} dari ${total} knowledge`;

  // Pagination buttons
  const ul = document.getElementById('knowledgePagination');
  ul.innerHTML = '';
  if (totalPage <= 1) return;

  const mkLi = (label, page, disabled, active) => {
    const li = document.createElement('li');
    li.className = 'page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : '');
    li.innerHTML = `<a class="page-link" href="#">${label}</a>`;
    if (!disabled && !active) {
      li.querySelector('a').addEventListener('click', e => {
        e.preventDefault(); kbCurrentPage = page; kbRenderPage();
      });
    }
    return li;
  };

  ul.appendChild(mkLi('«', kbCurrentPage - 1, kbCurrentPage === 1, false));

  // Show max 5 page numbers
  let startP = Math.max(1, kbCurrentPage - 2);
  let endP   = Math.min(totalPage, startP + 4);
  if (endP - startP < 4) startP = Math.max(1, endP - 4);
  for (let p = startP; p <= endP; p++) {
    ul.appendChild(mkLi(p, p, false, p === kbCurrentPage));
  }

  ul.appendChild(mkLi('»', kbCurrentPage + 1, kbCurrentPage === totalPage, false));
}

// Init on page load
document.addEventListener('DOMContentLoaded', kbInitPagination);
// Re-init after refresh
const _origRefresh = window.refreshKnowledgeTable;
window.refreshKnowledgeTable = async function() {
  await _origRefresh?.();
  kbAllRows = Array.from(document.querySelectorAll('#knowledgeTbody tr'));
  kbCurrentPage = 1;
  kbRenderPage();
};
</script>
</body>
</html>