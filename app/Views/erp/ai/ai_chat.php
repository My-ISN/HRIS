<?php

/** @var array $knowledgeStats @var array $chatStats @var array $knowledgeList @var array $history @var array $kategoriList */ ?>
<style>
  :root {
    --primary: #4f46e5;
    --primary-light: #eef2ff;
    --bubble-ai: #f1f5f9;
    --bubble-user: #4f46e5;
  }

  .sidebar-card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, .08);
  }

  .chat-container {
    height: 380px;
    overflow-y: auto;
    padding: 1.25rem;
    background: #fff;
    border-radius: 16px 16px 0 0;
    border: 1.5px solid #e2e8f0;
    border-bottom: none;
    scroll-behavior: smooth;
  }

  .bubble {
    max-width: 80%;
    padding: .65rem 1rem;
    border-radius: 18px;
    font-size: .92rem;
    line-height: 1.5;
    word-break: break-word;
  }

  .bubble-ai {
    background: var(--bubble-ai);
    color: #1e293b;
    border-bottom-left-radius: 4px;
  }

  .bubble-user {
    background: var(--bubble-user);
    color: #fff;
    border-bottom-right-radius: 4px;
    margin-left: auto;
  }

  .bubble-wrap {
    display: flex;
    align-items: flex-end;
    gap: .5rem;
    margin-bottom: .75rem;
  }

  .bubble-wrap.user {
    flex-direction: row-reverse;
  }

  .avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .8rem;
    flex-shrink: 0;
  }

  .avatar-ai {
    background: var(--primary-light);
    color: var(--primary);
  }

  .avatar-user {
    background: #c7d2fe;
    color: var(--primary);
  }

  .chat-time {
    font-size: .72rem;
    color: #94a3b8;
    margin-top: .2rem;
  }

  .typing-dot {
    width: 8px;
    height: 8px;
    background: #94a3b8;
    border-radius: 50%;
    display: inline-block;
    animation: bounce .9s infinite;
  }

  .typing-dot:nth-child(2) {
    animation-delay: .2s;
  }

  .typing-dot:nth-child(3) {
    animation-delay: .4s;
  }

  @keyframes bounce {

    0%,
    60%,
    100% {
      transform: translateY(0)
    }

    30% {
      transform: translateY(-6px)
    }
  }

  .stat-badge {
    font-size: .78rem;
    padding: .25rem .65rem;
    border-radius: 20px;
  }

  .knowledge-table th {
    font-size: .82rem;
    color: #64748b;
    font-weight: 600;
  }

  .knowledge-table td {
    font-size: .85rem;
    vertical-align: middle;
  }

  .badge-kategori {
    font-size: .72rem;
    padding: .2rem .6rem;
    border-radius: 20px;
  }

  .input-area {
    padding: 1rem;
    background: #fff;
  }
</style>

<div class="row m-b-1 animated fadeInRight" style="margin-left: 0; margin-right: 0;">
  <div class="col-md-12">
    <!-- Tabs -->
    <div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
      <ul class="nav nav-tabs step-anchor mb-4" id="aiTab">
        <li class="nav-item active">
          <a class="nav-link" data-toggle="tab" href="#tab-chat">
            <span class="sw-done-icon feather icon-check-circle"></span>
            <span class="sw-icon fa fa-comments"></span>
            Chat AI
            <div class="text-muted small">Tanya apa saja</div>
          </a>
        </li>
        <li class="nav-item clickable">
          <a class="nav-link" data-toggle="tab" href="#tab-teach">
            <span class="sw-done-icon feather icon-check-circle"></span>
            <span class="sw-icon fa fa-graduation-cap"></span>
            Ngajarin AI
            <div class="text-muted small">Tambah pengetahuan</div>
          </a>
        </li>
        <li class="nav-item clickable">
          <a class="nav-link" data-toggle="tab" href="#tab-knowledge">
            <span class="sw-done-icon feather icon-check-circle"></span>
            <span class="sw-icon fa fa-book"></span>
            Knowledge Base
            <div class="text-muted small">Kelola data AI</div>
          </a>
        </li>
      </ul>
    </div>
    <hr class="border-light m-0 mb-3">

    <div class="tab-content">

      <!-- ======================================================= -->
      <!-- TAB 1: CHAT -->
      <!-- ======================================================= -->
      <!-- ======================================================= -->
      <div class="tab-pane fade show active" id="tab-chat">
        <div class="row">
          <div class="col-lg-12">
            <div class="sidebar-card card">
              <!-- Chat area -->
              <div class="chat-container" id="chatBox">
                <!-- Bubble awal -->
                <div class="bubble-wrap">
                  <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
                  <div>
                    <div class="bubble bubble-ai">
                      Halo! 👋 Saya asisten AI sewa laptop. Tanya apa saja soal harga, spesifikasi, cara sewa, dll!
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
              <div class="input-area card-footer bg-white border-top">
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
                <div class="d-flex" style="gap: 8px;">
                  <input type="text" id="chatInput" class="form-control rounded-pill" placeholder="Tulis pesan..." autocomplete="off">
                  <button class="btn btn-primary rounded-pill px-3" id="sendBtn" type="button">
                    <i class="fas fa-paper-plane"></i>
                  </button>
                  <button class="btn btn-danger rounded-pill px-3" data-toggle="modal" data-target=".delete-modal" data-record-id="chat-history" title="Hapus riwayat chat" type="button">
                    <i class="fas fa-trash-alt"></i>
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
        <div class="row">
          <div class="col-lg-12">
            <div class="sidebar-card card p-4">
              <h5 class="fw-bold mb-1"><i class="fa fa-graduation-cap mr-2 text-primary"></i>Ngajarin AI</h5>
              <p class="text-muted small mb-4">Tambahkan pengetahuan baru. AI langsung tahu di chat berikutnya.</p>

              <div id="teachAlert"></div>

              <div class="mb-3">
                <label class="form-label fw-semibold">Kategori</label>
                <select class="form-control" id="teachKategori">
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
                <i class="fa fa-save mr-1"></i> Simpan & Ajarkan ke AI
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
          <div class="d-flex align-items-center mb-3 justify-content-between">
            <h5 class="fw-bold mb-0"><i class="fa fa-book mr-2 text-primary"></i>Knowledge Base</h5>
            <div>
              <span class="badge bg-primary rounded-pill mr-2 text-white" id="knowledgeCount"><?= count($knowledgeList) ?></span>
              <button class="btn btn-sm btn-outline-primary" id="refreshKnowledgeBtn">
                <i class="fa fa-sync-alt"></i> Refresh
              </button>
            </div>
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
                  <tr data-id="<?= $k['id'] ?>">
                    <td>
                      <span class="badge badge-kategori bg-primary text-white">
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
          </div>
        </div>
      </div>

    </div><!-- /tab-content -->
  </div>
</div>

<script>
  // Pastikan skrip berjalan tanpa konflik dengan footer layout
  document.addEventListener('DOMContentLoaded', function() {
    var checkExist = setInterval(function() {
      // Tunggu sampai jQuery dan DataTable benar-benar termuat di htmlfooter
      if (typeof jQuery !== 'undefined' && $.fn.DataTable) {
        clearInterval(checkExist);

        // -- Init DataTable untuk Knowledge Base (Standard ERP Style) --
        if ($('#xin_table').length > 0) {
          $('#xin_table').DataTable({
            "bDestroy": true,
            "language": {
              "lengthMenu": typeof dt_lengthMenu !== 'undefined' ? dt_lengthMenu : "_MENU_ entries",
              "zeroRecords": typeof dt_zeroRecords !== 'undefined' ? dt_zeroRecords : "No matching records found",
              "info": typeof dt_info !== 'undefined' ? dt_info : "Showing _START_ to _END_ of _TOTAL_ entries",
              "infoEmpty": typeof dt_infoEmpty !== 'undefined' ? dt_infoEmpty : "Showing 0 to 0 of 0 entries",
              "infoFiltered": typeof dt_infoFiltered !== 'undefined' ? dt_infoFiltered : "(filtered from _MAX_ total entries)",
              "search": typeof dt_search !== 'undefined' ? dt_search : "Search:",
              "paginate": {
                "first": typeof dt_first !== 'undefined' ? dt_first : "First",
                "previous": typeof dt_previous !== 'undefined' ? dt_previous : "Previous",
                "next": typeof dt_next !== 'undefined' ? dt_next : "Next",
                "last": typeof dt_last !== 'undefined' ? dt_last : "Last"
              }
            },
            "fnDrawCallback": function(settings) {
              $('[data-toggle="tooltip"]').tooltip();
            }
          });
        }

        // -- Update Breadcrumb & Active Tab saat Pindah Tab --
        $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
          let tabText = $(e.target).contents().filter(function() {
            return this.nodeType === 3; // text nodes
          }).text().trim();

          if (!tabText) {
            const href = $(e.target).attr('href');
            if (href === '#tab-chat') tabText = 'Chat AI';
            if (href === '#tab-teach') tabText = 'Ngajarin AI';
            if (href === '#tab-knowledge') tabText = 'Knowledge Base';
          }

          let breadcrumbItem = $('.page-header .breadcrumb li.breadcrumb-item:last-child');
          if (breadcrumbItem.length > 0) {
            breadcrumbItem.text(tabText);
          }

          $('#smartwizard-2 li.nav-item').removeClass('active');
          $(e.target).closest('li.nav-item').addClass('active');
        });
      }
    }, 100);
  });

  const BASE_URL = '<?= site_url() ?>';
  const chatBox = document.getElementById('chatBox');
  const input = document.getElementById('chatInput');

  // -- Scroll ke bawah ------------------------------------------------------
  function scrollBottom() {
    if (chatBox) {
      chatBox.scrollTop = chatBox.scrollHeight;
    }
  }
  scrollBottom();

  // -- Render bubble --------------------------------------------------------
  function addBubble(role, text, time = null) {
    const isUser = role === 'user';
    const t = time ?? new Date().toLocaleTimeString('id', {
      hour: '2-digit',
      minute: '2-digit'
    });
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
        body: new URLSearchParams({
          message: msg
        }),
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

  if (document.getElementById('sendBtn')) {
    document.getElementById('sendBtn').addEventListener('click', sendMessage);
  }
  if (input) {
    input.addEventListener('keydown', e => {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
      }
    });
  }

  // -- Quick questions -------------------------------------------------------
  document.querySelectorAll('.quick-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      input.value = btn.dataset.q;
      sendMessage();
    });
  });

  // -- Hapus riwayat & Knowledge Base lewat Global Modal --------------------
  // Saat tombol hapus .delete atau tombol header yang mengarah ke .delete-modal ditekan
  $(document).on("click", "[data-target='.delete-modal']", function() {
    // Ambil ID riwayat chat atau knowledge base
    $('input[name=_token]').val($(this).data('record-id'));
  });

  // Ambil alih submit pada global delete modal
  $(document).on("submit", "#delete_record", async function(e) {
    e.preventDefault();
    const tokenVal = $('input[name=_token]').val();

    // Jika token yang dihapus adalah 'chat-history' (Riwayat Chat AI)
    if (tokenVal === 'chat-history') {
      const btnSubmit = $(this).find('button[type="submit"]');
      btnSubmit.prop('disabled', true);

      try {
        await fetch(BASE_URL + 'erp/ai/clear', {
          method: 'POST',
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          }
        });
        $('.delete-modal').modal('hide');
        chatBox.innerHTML = `
          <div class="bubble-wrap">
            <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
            <div>
              <div class="bubble bubble-ai">Halo! 👋 Riwayat chat dihapus. Ada yang bisa saya bantu?</div>
              <div class="chat-time">Asisten</div>
            </div>
          </div>`;
        toastr.success("Riwayat chat berhasil dihapus.");
      } catch (err) {
        toastr.error("Gagal menghapus riwayat chat.");
      } finally {
        btnSubmit.prop('disabled', false);
      }
    }
    // Jika token yang dihapus adalah ID dari tabel Knowledge Base
    else if (tokenVal !== '000' && tokenVal !== '') {
      const btnSubmit = $(this).find('button[type="submit"]');
      btnSubmit.prop('disabled', true);

      try {
        const res = await fetch(BASE_URL + 'erp/ai/knowledge/delete', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: new URLSearchParams({
            id: tokenVal
          }),
        });
        const data = await res.json();
        $('.delete-modal').modal('hide');

        if (data.success) {
          // Hapus baris dari tabel berdasarkan data-id di tr
          const $tr = $('#knowledgeTbody').find(`tr[data-id="${tokenVal}"]`);
          if ($tr.length) $tr.remove();

          updateKnowledgeCount();
          toastr.success(data.message || "Record has been deleted.");
        } else {
          toastr.error(data.message || "Gagal menghapus record.");
        }
      } catch (err) {
        $('.delete-modal').modal('hide');
        toastr.error("Server Error");
      } finally {
        btnSubmit.prop('disabled', false);
        $('input[name=_token]').val('000'); // Reset token global
      }
    }
  });

  // -- Simpan Knowledge -----------------------------------------------------
  const kategoriSel = document.getElementById('teachKategori');
  const kategoriCustom = document.getElementById('teachKategoriCustom');

  if (kategoriSel) {
    kategoriSel.addEventListener('change', () => {
      kategoriCustom.classList.toggle('d-none', kategoriSel.value !== '__custom__');
    });
  }

  if (document.getElementById('saveKnowledgeBtn')) {
    document.getElementById('saveKnowledgeBtn').addEventListener('click', async () => {
      const kategori = kategoriSel.value === '__custom__' ?
        kategoriCustom.value.trim() :
        kategoriSel.value;
      const judul = document.getElementById('teachJudul').value.trim();
      const isi = document.getElementById('teachIsi').value.trim();
      const alert = document.getElementById('teachAlert');

      if (!kategori || !judul || !isi) {
        alert.innerHTML = '<div class="alert alert-warning py-2">Semua field wajib diisi.</div>';
        return;
      }

      const btn = document.getElementById('saveKnowledgeBtn');
      btn.disabled = true;
      btn.innerHTML = '<i class="fa fa-spinner fa-spin mr-1"></i> Menyimpan...';

      try {
        const res = await fetch(BASE_URL + 'erp/ai/knowledge/save', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: new URLSearchParams({
            kategori,
            judul,
            isi
          }),
        });
        const data = await res.json();

        if (data.success) {
          alert.innerHTML = `<div class="alert alert-success py-2"><i class="fa fa-check mr-1"></i>${data.message}</div>`;
          document.getElementById('teachJudul').value = '';
          document.getElementById('teachIsi').value = '';
          refreshKnowledgeTable();
        } else {
          alert.innerHTML = `<div class="alert alert-danger py-2">${data.message}</div>`;
        }
      } catch (e) {
        alert.innerHTML = '<div class="alert alert-danger py-2">Koneksi gagal.</div>';
      } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-save mr-1"></i> Simpan & Ajarkan ke AI';
      }
    });
  }

  // -- Hapus Knowledge -------------------------------------------------------
  // The deletion logic is now handled by the global delete modal's submit event.
  // The button in refreshKnowledgeTable will trigger the modal.

  // -- Refresh tabel knowledge -----------------------------------------------
  async function refreshKnowledgeTable() {
    const res = await fetch(BASE_URL + 'erp/ai/knowledge/list', {
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      },
    });
    const data = await res.json();
    if (!data.success) return;

    const tbody = document.getElementById('knowledgeTbody');
    tbody.innerHTML = data.data.map(k => `
    <tr data-id="${k.id}">
      <td><span class="badge badge-kategori bg-primary text-white">${k.kategori}</span></td>
      <td class="fw-semibold">${k.judul}</td>
      <td class="text-muted" style="max-width:300px;">
        <div style="overflow:hidden;max-height:2.8em;line-height:1.4em;">
          ${k.isi.length > 120 ? k.isi.substring(0,120)+'...' : k.isi}
        </div>
      </td>
      <td><button class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target=".delete-modal" data-record-id="${k.id}"><i class="fa fa-trash-alt"></i></button></td>
    </tr>`).join('');

    document.getElementById('knowledgeCount').textContent = data.data.length;
  }

  function updateKnowledgeCount() {
    const count = document.querySelectorAll('#knowledgeTbody tr').length;
    document.getElementById('knowledgeCount').textContent = count;
  }

  if (document.getElementById('refreshKnowledgeBtn')) {
    document.getElementById('refreshKnowledgeBtn').addEventListener('click', refreshKnowledgeTable);
  }
</script>