<?php

/** @var array $knowledgeStats */
/** @var array $chatStats */
/** @var array $knowledgeList */
/** @var array $history */
/** @var array $kategoriList */
/** @var string $title */
?>

<!-- Header / Tabs -->
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item active" id="li-chat">
      <a href="#tab-chat" data-toggle="tab" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-comments"></span>
        Chat AI
        <div class="text-muted small">Tanya apa saja ke asisten</div>
      </a>
    </li>
    <li class="nav-item" id="li-teach">
      <a href="#tab-teach" data-toggle="tab" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-graduation-cap"></span>
        Ngajarin AI
        <div class="text-muted small">Tambah pengetahuan baru</div>
      </a>
    </li>
    <li class="nav-item" id="li-knowledge">
      <a href="#tab-knowledge" data-toggle="tab" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-database"></span>
        Knowledge Base
        <div class="text-muted small">Kelola data AI (<span id="knowledgeCount"><?= count($knowledgeList) ?></span>)</div>
      </a>
    </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<div class="tab-content">
  <!-- TAB 1: CHAT -->
  <div class="tab-pane fade show active" id="tab-chat">
    <div class="row">
      <div class="col-lg-12">
        <div class="card shadow-sm border-0" style="border-radius: 15px;">
          <div class="card-body p-0 d-flex flex-column" style="height: 65vh;">

            <!-- Chat Header -->
            <div class="p-2 border-bottom bg-light d-flex align-items-center justify-content-between" style="border-top-left-radius: 15px; border-top-right-radius: 15px;">
              <div class="d-flex align-items-center">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mr-2" style="width: 35px; height: 35px; font-size: 1rem;">
                  <i class="fa fa-robot"></i>
                </div>
                <div>
                  <h6 class="mb-0 fw-bold" style="font-size: 0.9rem;">AI Assistant</h6>
                  <small class="text-success" style="font-size: 0.75rem;"><i class="fa fa-circle mr-1" style="font-size: 0.5rem;"></i> Online & Siap Membantu</small>
                </div>
              </div>
            </div>

            <!-- Chat Box -->
            <div id="chatBox" class="flex-grow-1 p-3 overflow-auto bg-white" style="scroll-behavior: smooth;">
              <!-- Greeting -->
              <div class="bubble-wrap">
                <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
                <div>
                  <div class="bubble bubble-ai shadow-sm">
                    Halo! Saya asisten cerdas Anda. Ada yang bisa saya bantu terkait penyewaan laptop hari ini?
                  </div>
                  <div class="chat-time">Asisten</div>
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
                      <?= nl2br(esc($h['content'])) ?>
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
            <div class="input-area card-footer bg-white border-top p-2" style="border-bottom-left-radius: 15px; border-bottom-right-radius: 15px;">
              <!-- Quick questions -->
              <div class="d-flex gap-2 flex-wrap mb-2">
                <?php
                $quickQ = ['Berapa harga sewa?', 'Laptop apa saja?', 'Bagaimana cara sewa?', 'Area pengiriman?'];
                foreach ($quickQ as $q): ?>
                  <button class="btn btn-sm btn-outline-secondary rounded-pill quick-btn px-3" style="font-size:.8rem;" data-q="<?= esc($q) ?>">
                    <?= esc($q) ?>
                  </button>
                <?php endforeach; ?>
              </div>

              <div class="d-flex" style="gap: 8px;">
                <input type="text" id="chatInput" class="form-control rounded-pill border-2" style="height: 40px; font-size: 0.9rem;" placeholder="Tulis pertanyaan Anda di sini..." autocomplete="off">
                <button class="btn btn-primary rounded-pill px-4 shadow-sm" id="sendBtn" type="button">
                  <i class="fas fa-paper-plane mr-1"></i> Kirim
                </button>
                <button class="btn btn-danger rounded-pill px-3 shadow-sm" data-toggle="modal" data-target=".delete-modal" data-record-id="chat-history" title="Hapus riwayat chat" type="button">
                  <i class="fas fa-trash-alt"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 2: NGAJARIN AI -->
  <div class="tab-pane fade" id="tab-teach">
    <div class="row">
      <div class="col-lg-12">
        <div class="card shadow-sm border-0 p-4" style="border-radius: 15px;">
          <h5 class="fw-bold mb-1"><i class="fa fa-graduation-cap mr-2 text-primary"></i>Ngajarin AI</h5>
          <p class="text-muted small mb-4">Berikan informasi atau aturan baru agar AI semakin pintar menjawab pertanyaan pelanggan.</p>

          <div id="teachAlert"></div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label fw-semibold">Kategori Informasi</label>
              <select class="form-control select2" id="teachKategori">
                <?php foreach ($kategoriList as $k): ?>
                  <option value="<?= esc($k) ?>"><?= esc($k) ?></option>
                <?php endforeach; ?>
                <option value="__custom__">+ Tambah Kategori Baru...</option>
              </select>
              <input type="text" class="form-control mt-2 d-none" id="teachKategoriCustom" placeholder="Ketik nama kategori baru">
            </div>

            <div class="col-md-6 mb-3">
              <label class="form-label fw-semibold">Judul / Topik</label>
              <input type="text" class="form-control" id="teachJudul" placeholder="cth: Harga Sewa Macbook m1">
            </div>

            <div class="col-12 mb-3">
              <label class="form-label fw-semibold">Isi Pengetahuan (Detail Informasi)</label>
              <textarea class="form-control" id="teachIsi" rows="6" placeholder="Tuliskan informasi lengkap di sini..."></textarea>
              <div class="form-text mt-2 text-info"><i class="fa fa-info-circle mr-1"></i> Info yang Anda simpan akan langsung dipelajari oleh AI untuk menjawab chat selanjutnya.</div>
            </div>
          </div>

          <div class="text-right">
            <button class="btn btn-primary px-5 fw-bold shadow-sm" id="saveKnowledgeBtn">
              <i class="fa fa-save mr-2"></i> Simpan & Ajarkan ke AI
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 3: KNOWLEDGE BASE -->
  <div class="tab-pane fade" id="tab-knowledge">
    <div class="card shadow-sm border-0 p-3" style="border-radius: 15px;">
      <div class="d-flex align-items-center mb-3 justify-content-between px-2">
        <div>
          <h5 class="fw-bold mb-0"><i class="fa fa-database mr-2 text-primary"></i>Knowledge Base</h5>
          <small class="text-muted">Daftar semua informasi yang sudah dipelajari oleh AI</small>
        </div>
        <button class="btn btn-sm btn-outline-primary shadow-sm" id="refreshKnowledgeBtn">
          <i class="fa fa-sync-alt"></i> Refresh Data
        </button>
      </div>

      <div class="table-responsive">
        <table class="table table-striped table-bordered" id="xin_table_knowledge" style="width: 100%;">
          <thead class="bg-light">
            <tr>
              <th width="15%">Kategori</th>
              <th width="25%">Judul / Topik</th>
              <th width="50%">Isi Pengetahuan</th>
              <th width="10%">Aksi</th>
            </tr>
          </thead>
          <tbody id="knowledgeTbody">
            <?php foreach ($knowledgeList as $k): ?>
              <tr data-id="<?= $k['id'] ?>">
                <td><span class="badge badge-primary px-3 py-2"><?= esc($k['kategori']) ?></span></td>
                <td class="fw-bold"><?= esc($k['judul']) ?></td>
                <td class="text-muted">
                  <div style="overflow:hidden; max-height:2.8em; line-height:1.4em;">
                    <?= esc(mb_strimwidth($k['isi'], 0, 150, "...")) ?>
                  </div>
                </td>
                <td class="text-center">
                  <button class="btn btn-sm btn-outline-primary shadow-sm mr-1 btn-edit-knowledge"
                    data-id="<?= $k['id'] ?>"
                    data-kategori="<?= esc($k['kategori']) ?>"
                    data-judul="<?= esc($k['judul']) ?>"
                    data-isi="<?= esc(htmlspecialchars($k['isi'], ENT_QUOTES)) ?>">
                    <i class="fa fa-edit"></i>
                  </button>
                  <button class="btn btn-sm btn-outline-danger shadow-sm btn-delete-knowledge" data-id="<?= $k['id'] ?>">
                    <i class="fa fa-trash-alt"></i>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal Edit Knowledge -->
<div class="modal fade" id="editKnowledgeModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius: 15px;">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold"><i class="fa fa-edit mr-2 text-primary"></i>Edit Knowledge</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-4">
        <input type="hidden" id="edit-knowledge-id">
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label fw-semibold">Kategori</label>
            <input type="text" class="form-control" id="edit-kategori" placeholder="cth: Harga">
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label fw-semibold">Judul / Topik</label>
            <input type="text" class="form-control" id="edit-judul" placeholder="cth: Sewa Macbook">
          </div>
          <div class="col-12 mb-3">
            <label class="form-label fw-semibold">Isi Pengetahuan</label>
            <textarea class="form-control" id="edit-isi" rows="8" placeholder="Detail informasi..."></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-secondary rounded-pill px-4" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm" id="btn-save-edit-knowledge">
          <i class="fa fa-save mr-2"></i> Simpan Perubahan
        </button>
      </div>
    </div>
  </div>
</div>

<style>
  /* Layout Integrasi */
  .chat-time {
    font-size: 0.75rem;
    color: #999;
    margin-top: 4px;
  }

  .avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .avatar-ai {
    background: #e7f3ff;
    color: #007bff;
    margin-right: 12px;
  }

  .avatar-user {
    background: #f0f0f0;
    color: #555;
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
    max-width: 80%;
    padding: 12px 18px;
    border-radius: 18px;
    line-height: 1.5;
    font-size: 0.95rem;
  }

  .bubble-ai {
    background: #f1f0f0;
    border-bottom-left-radius: 4px;
    color: #333;
  }

  .bubble-user {
    background: #007bff;
    color: #fff;
    border-bottom-right-radius: 4px;
  }

  /* Scrollbar Custom */
  #chatBox::-webkit-scrollbar {
    width: 6px;
  }

  #chatBox::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 10px;
  }

  #chatBox::-webkit-scrollbar-track {
    background: transparent;
  }

  /* SmartWizard Sync */
  .step-anchor>li.active a {
    color: #007bff !important;
    border-bottom: none !important;
    text-decoration: none !important;
  }

  .step-anchor>li a {
    transition: all 0.2s;
    border-bottom: none !important;
    text-decoration: none !important;
  }

  .step-anchor>li a:hover {
    color: #007bff !important;
    border-bottom: none !important;
    text-decoration: none !important;
  }
</style>

<script>
  const BASE_URL = '<?= site_url() ?>';

  window.addEventListener('DOMContentLoaded', () => {
    const chatBox = document.getElementById('chatBox');
    const input = document.getElementById('chatInput');
    const sendBtn = document.getElementById('sendBtn');

    // Scroll ke paling bawah saat load
    chatBox.scrollTop = chatBox.scrollHeight;

    // -- Tab Switch Sync Breadcrumb -------------------------------------------
    $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
      const target = $(e.target).text().trim().split('\n')[0];
      $('.breadcrumb-item.active').text(target);

      // Sync AdminLTE active state logic if needed
      $('.step-anchor li').removeClass('active');
      $(e.target).closest('li').addClass('active');

      if ($(e.target).attr('href') === '#tab-knowledge') {
        initKnowledgeTable();
      }
    });

    // -- DataTables Init Knowledge Base ---------------------------------------
    let kbTable = null;

    function initKnowledgeTable() {
      if ($.fn.DataTable.isDataTable('#xin_table_knowledge')) return;

      kbTable = $('#xin_table_knowledge').DataTable({
        "order": [
          [0, "asc"]
        ],
        "language": {
          "lengthMenu": "Tampil _MENU_ data",
          "zeroRecords": "Data tidak ditemukan",
          "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
          "infoEmpty": "Menampilkan 0 sampai 0 dari 0 data",
          "infoFiltered": "(difilter dari _MAX_ total data)",
          "search": "Cari Knowledge:",
          "paginate": {
            "first": "Pertama",
            "last": "Terakhir",
            "next": "Lanjut",
            "previous": "Balik"
          }
        },
        "fnDrawCallback": function(settings) {
          $('[data-toggle="tooltip"]').tooltip();
        }
      });
    }

    // -- Kirim Pesan ----------------------------------------------------------
    async function sendMessage() {
      const msg = input.value.trim();
      if (!msg) return;

      // Disable input
      input.value = '';
      input.disabled = true;
      sendBtn.disabled = true;

      // Tambah bubble user ke UI
      const time = new Date().toLocaleTimeString([], {
        hour: '2-digit',
        minute: '2-digit'
      });
      const userBubble = `
      <div class="bubble-wrap user">
        <div class="avatar avatar-user bg-secondary"><i class="fa fa-user"></i></div>
        <div>
          <div class="bubble bubble-user shadow-sm">${msg}</div>
          <div class="chat-time">${time}</div>
        </div>
      </div>`;
      chatBox.insertAdjacentHTML('beforeend', userBubble);
      chatBox.scrollTop = chatBox.scrollHeight;

      // Tampilkan Loading AI
      const loadingId = 'loading-' + Date.now();
      const aiLoading = `
      <div class="bubble-wrap" id="${loadingId}">
        <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
        <div>
          <div class="bubble bubble-ai shadow-sm"><i class="fas fa-spinner fa-spin mr-1"></i> Sedang berpikir...</div>
          <div class="chat-time">Asisten</div>
        </div>
      </div>`;
      chatBox.insertAdjacentHTML('beforeend', aiLoading);
      chatBox.scrollTop = chatBox.scrollHeight;

      try {
        const res = await fetch(BASE_URL + 'erp/ai/send', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: new URLSearchParams({
            message: msg
          })
        });
        const data = await res.json();

        // Hapus loading
        document.getElementById(loadingId).remove();

        const aiMsg = data.reply || "Maaf, terjadi kesalahan.";
        const aiBubble = `
        <div class="bubble-wrap">
          <div class="avatar avatar-ai"><i class="fa fa-robot"></i></div>
          <div>
            <div class="bubble bubble-ai shadow-sm">${aiMsg.replace(/\n/g, '<br>')}</div>
            <div class="chat-time">Asisten</div>
          </div>
        </div>`;
        chatBox.insertAdjacentHTML('beforeend', aiBubble);
        chatBox.scrollTop = chatBox.scrollHeight;
      } catch (e) {
        document.getElementById(loadingId).remove();
        toastr.error("Gagal terhubung ke AI.");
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

    document.querySelectorAll('.quick-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        input.value = btn.dataset.q;
        sendMessage();
      });
    });

    // -- Notifikasi Dashboard Global Modal Hook -------------------------------
    $(document).on("click", "[data-target='.delete-modal']", function() {
      $('input[name=_token]').val($(this).data('record-id'));
    });

    $(document).on("submit", "#delete_record", async function(e) {
      const tokenVal = $('input[name=_token]').val();

      // Hanya tangkap jika ini terkait AI
      if (tokenVal !== 'chat-history' && !$('#knowledgeTbody tr[data-id="' + tokenVal + '"]').length) {
        return; // Biarkan script global yang handle jika bukan AI
      }

      e.preventDefault();
      e.stopImmediatePropagation(); // Stop other listeners

      const btnSubmit = $(this).find('button[type="submit"]');
      const originalHtml = btnSubmit.html();

      if (tokenVal === 'chat-history') {
        btnSubmit.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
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
                <div class="bubble bubble-ai shadow-sm">Halo! Riwayat chat dihapus. Ada yang bisa saya bantu?</div>
                <div class="chat-time">Asisten</div>
              </div>
            </div>`;
          toastr.success("Riwayat chat dikosongkan.");
        } catch (err) {
          toastr.error("Gagal menghapus riwayat.");
        } finally {
          btnSubmit.prop('disabled', false).html(originalHtml);
        }
      } else if (tokenVal !== '000' && tokenVal !== '') {
        btnSubmit.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        try {
          const res = await fetch(BASE_URL + 'erp/ai/knowledge/delete', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
              'X-Requested-With': 'XMLHttpRequest'
            },
            body: new URLSearchParams({
              id: tokenVal
            }),
          });
          const data = await res.json();
          $('.delete-modal').modal('hide');
          if (data.success) {
            const tr = $('#knowledgeTbody tr[data-id="' + tokenVal + '"]');
            if (tr.length) {
              if (kbTable) kbTable.row(tr).remove().draw();
              else tr.remove();
            }
            updateKnowledgeCount();
            toastr.success("Data dihapus.");
          } else {
            toastr.error(data.message || "Gagal menghapus data.");
          }
        } catch (err) {
          toastr.error("Terjadi kesalahan jaringan.");
        } finally {
          btnSubmit.prop('disabled', false).html(originalHtml);
        }
      }
    });

    // -- Save Knowledge -------------------------------------------------------
    const saveKBtn = document.getElementById('saveKnowledgeBtn');
    if (saveKBtn) {
      saveKBtn.addEventListener('click', async () => {
        const kategori = document.getElementById('teachKategori').value === '__custom__' ?
          document.getElementById('teachKategoriCustom').value :
          document.getElementById('teachKategori').value;
        const judul = document.getElementById('teachJudul').value.trim();
        const isi = document.getElementById('teachIsi').value.trim();

        if (!kategori || !judul || !isi) {
          toastr.warning("Silakan lengkapi semua field.");
          return;
        }

        saveKBtn.disabled = true;
        saveKBtn.innerHTML = '<i class="fa fa-spinner fa-spin mr-2"></i> Menyimpan...';

        try {
          const res = await fetch(BASE_URL + 'erp/ai/knowledge/save', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
              'X-Requested-With': 'XMLHttpRequest'
            },
            body: new URLSearchParams({
              kategori,
              judul,
              isi,
              '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
            })
          });
          const data = await res.json();
          if (data.success) {
            toastr.success(data.message);
            document.getElementById('teachJudul').value = '';
            document.getElementById('teachIsi').value = '';
            refreshKnowledgeTable();
          } else {
            toastr.error(data.message);
          }
        } finally {
          saveKBtn.disabled = false;
          saveKBtn.innerHTML = '<i class="fa fa-save mr-2"></i> Simpan & Ajarkan ke AI';
        }
      });
    }

    document.getElementById('teachKategori').addEventListener('change', function() {
      document.getElementById('teachKategoriCustom').classList.toggle('d-none', this.value !== '__custom__');
    });

    async function refreshKnowledgeTable() {
      const res = await fetch(BASE_URL + 'erp/ai/knowledge/list', {
        headers: {
          'X-Requested-With': 'XMLHttpRequest'
        }
      });
      const json = await res.json();
      if (!json.success) return;

      const tbody = document.getElementById('knowledgeTbody');
      tbody.innerHTML = json.data.map(k => {
        const safeIsi = k.isi.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        return `
        <tr data-id="${k.id}">
          <td><span class="badge badge-primary px-3 py-2">${k.kategori}</span></td>
          <td class="fw-bold">${k.judul}</td>
          <td class="text-muted">
            <div style="overflow:hidden; max-height:2.8em; line-height:1.4em;">${k.isi.substring(0, 150)}...</div>
          </td>
          <td class="text-center">
            <button class="btn btn-sm btn-outline-primary shadow-sm mr-1 btn-edit-knowledge"
              data-id="${k.id}"
              data-kategori="${k.kategori}"
              data-judul="${k.judul}"
              data-isi="${safeIsi}">
              <i class="fa fa-edit"></i>
            </button>
            <button class="btn btn-sm btn-outline-danger shadow-sm btn-delete-knowledge" data-id="${k.id}">
              <i class="fa fa-trash-alt"></i>
            </button>
          </td>
        </tr>`;
      }).join('');

      if (kbTable) {
        kbTable.destroy();
        initKnowledgeTable();
      }
      updateKnowledgeCount();
    }

    function updateKnowledgeCount() {
      const count = document.querySelectorAll('#knowledgeTbody tr').length;
      document.getElementById('knowledgeCount').textContent = count;
    }

    document.getElementById('refreshKnowledgeBtn').addEventListener('click', refreshKnowledgeTable);
  });

  // -- Edit Knowledge ---------------------------------------------------
  $(document).on('click', '.btn-edit-knowledge', function() {
    var id = $(this).data('id');
    var kategori = $(this).data('kategori');
    var judul = $(this).data('judul');
    var isi = $(this).data('isi');

    $('#edit-knowledge-id').val(id);
    $('#edit-kategori').val(kategori);
    $('#edit-judul').val(judul);
    $('#edit-isi').val($('<textarea/>').html(isi).val()); // decode html entities
    $('#editKnowledgeModal').modal('show');
  });

  $('#btn-save-edit-knowledge').on('click', async function() {
    var id = $('#edit-knowledge-id').val();
    var kategori = $('#edit-kategori').val().trim();
    var judul = $('#edit-judul').val().trim();
    var isi = $('#edit-isi').val().trim();

    if (!kategori || !judul || !isi) {
      toastr.warning('Semua field wajib diisi.');
      return;
    }

    var btn = $(this);
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-1"></i> Menyimpan...');

    try {
      const res = await fetch(BASE_URL + 'erp/ai/knowledge/update', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: new URLSearchParams({
          id: id,
          kategori: kategori,
          judul: judul,
          isi: isi,
          '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
        })
      });
      const data = await res.json();
      if (data.success) {
        // Update row in table
        var tr = $('#knowledgeTbody tr[data-id="' + id + '"]');
        tr.find('td:eq(0) span').text(kategori);
        tr.find('td:eq(1)').text(judul);
        tr.find('td:eq(2) div').text(isi.substring(0, 150) + (isi.length > 150 ? '...' : ''));
        // Update data attributes on edit button
        tr.find('.btn-edit-knowledge')
          .data('kategori', kategori)
          .data('judul', judul)
          .data('isi', isi);
        $('#editKnowledgeModal').modal('hide');
        toastr.success('Knowledge berhasil diperbarui!');
      } else {
        toastr.error(data.message || 'Gagal menyimpan.');
      }
    } catch (e) {
      toastr.error('Koneksi gagal.');
    }

    btn.prop('disabled', false).html('<i class="fa fa-save mr-1"></i> Simpan Perubahan');
  });


  // -- Direct Delete Knowledge ------------------------------------------
  $(document).on('click', '.btn-delete-knowledge', async function() {
    var id = $(this).data('id');
    if (!confirm('Hapus knowledge ini? Tidak dapat dibatalkan.')) return;

    var btn = $(this);
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

    try {
      const res = await fetch('<?= site_url('erp/ai/knowledge/delete') ?>', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: new URLSearchParams({
          id: id,
          '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
        })
      });
      const data = await res.json();
      if (data.success) {
        var tr = $('#knowledgeTbody tr[data-id="' + id + '"]');
        if (typeof kbTable !== 'undefined' && kbTable) kbTable.row(tr).remove().draw();
        else tr.remove();
        var countEl = document.getElementById('knowledgeCount');
        if (countEl) countEl.textContent = Math.max(0, parseInt(countEl.textContent || 0) - 1);
        toastr.success('Data dihapus.');
      } else {
        toastr.error(data.message || 'Gagal menghapus.');
        btn.prop('disabled', false).html('<i class="fa fa-trash-alt"></i>');
      }
    } catch (e) {
      toastr.error('Gagal menghapus: ' + e.message);
      btn.prop('disabled', false).html('<i class="fa fa-trash-alt"></i>');
    }
  });
</script>