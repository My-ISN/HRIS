<style>
    /* Bungkus semua style dengan #keep-app agar tidak mengganggu bagian lain */
    #keep-app * {
        /* margin: 0;
        padding: 0; */
        font-family: "Google Sans", sans-serif;
        box-sizing: border-box;
    }

    #keep-app {
        background-color: #fff;
        color: #202124;
        font-size: 15px;
        min-width: 360px;
        overflow-x: hidden;
        overflow-y: auto;
        padding: 0;
    }

    #keep-app main {
        margin: 0 auto;
        max-width: 900px;
    }

    /* ---- Placeholder Styling ---- */
    #keep-app #placeholder {
        margin-top: 15vh;
        /* menempatkan placeholder agak ke tengah layar */
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }

    #keep-app #placeholder-logo {
        width: 80px;
        height: 80px;
        margin: 20px;
        opacity: 0.2;
        /* atur sesuai selera */
    }

    #keep-app #placeholder-text {
        color: #80868b;
        font-size: 1.2rem;
        font-weight: 400;
        line-height: 1.75rem;
        margin-top: 0.5rem;
        margin-bottom: 2rem;
    }

    /* ---- End of Placeholder Styling ---- */

    #keep-app #form-container {
        border-radius: 8px;
        border: 0.5px solid #d3d3d3;
        box-shadow: 0 1px 2px 0 rgba(60, 64, 67, 0.302),
            0 2px 6px 2px rgba(60, 64, 67, 0.149);
        margin: 32px auto 16px auto;
        max-width: 496px;
        transition-duration: 0.218s;
        transition-property: background, border, opacity, box-shadow, transform;
        transition-timing-function: ease-in;
        max-height: 300px;
    }

    #keep-app #form {
        position: relative;
        border: none;
        margin: 1px;
        border-radius: 8px;
        transition-duration: 0.218s;
        transition-property: background, border, opacity, box-shadow, transform;
        transition-timing-function: ease-in;
    }

    #keep-app .form-open {
        box-shadow: 0 3px 5px rgba(0, 0, 0, 0.2);
    }

    #keep-app header {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-top: 2em;
    }

    #keep-app .header-logo {
        height: 4em;
    }

    #keep-app .header-title {
        color: #5f6368;
        font-size: 2rem;
        padding-top: 4px;
        padding-left: 4px;
    }

    #notes {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
    }

    #keep-app #note-text {
        width: calc(100% - 10px);
        min-height: 43px;
        margin: 0 5px;
        padding: 10px 10px;
        font-size: 1rem;
        font-weight: 500;
        line-height: 1.5rem;
        letter-spacing: 0.00625em;
        border: 0;
        overflow: hidden;
        position: relative;
        resize: none;
    }

    #keep-app .modal-container {
        max-height: 300px;
        overflow-y: auto;
    }

    #keep-app .modal-title {
        width: calc(100% - 10px);
        min-height: 43px;
        margin: 0 5px;
        font-size: 1rem;
        font-weight: 500;
        line-height: 1.5rem;
        border: 0;
    }

    #keep-app .modal-text {
        width: calc(100% - 10px);
        margin: 0 5px;
        padding: 4px 12px 12px 0px;
        font-size: 14px;
        font-weight: 500;
        line-height: 1.5;
        letter-spacing: 0.00625em;
        border: none;
        resize: none;
        color: #202124;
        font-family: inherit;
        box-sizing: border-box;
        height: auto;
        min-height: 100px;
        overflow-y: hidden;
    }

    #keep-app #note-title {
        display: none;
        width: calc(100% - 10px);
        min-height: 43px;
        margin: 0 5px;
        padding: 10px 10px;
        font-size: 1rem;
        font-weight: 500;
        line-height: 1.5rem;
        border: 0;
    }

    #keep-app #form:focus,
    #keep-app input:focus {
        outline: none;
    }

    #keep-app #form-buttons {
        display: none;
        text-align: right;
    }

    #keep-app #submit-button,
    #keep-app #form-close-button {
        margin: 0.2em 0;
        box-sizing: border-box;
        color: rgba(0, 0, 0, 0.87);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        letter-spacing: 0.01785714em;
        font-size: 0.875rem;
        font-weight: 500;
        line-height: 1.25rem;
        height: 36px;
        padding: 8px 24px;
        border-radius: 4px;
        border-color: transparent !important;
        background-color: rgb(251, 251, 251);
    }

    #keep-app #submit-button {
        color: #fff;
        background-color: #007bff;
    }

    #keep-app #submit-button:hover,
    #keep-app #form-close-button:hover {
        filter: brightness(95%);
    }

    #keep-app .note {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        margin: 16px;
        width: 250px;
        background-color: #fff;
        border-color: #e0e0e0;
        border: 1px solid #d3d3d3;
        box-sizing: border-box;
        overflow: hidden;
        position: relative;
        border-radius: 8px;
        transition-duration: 0.218s;
        transition-property: background, border, opacity, box-shadow, transform;
        transition-timing-function: ease-in;
    }

    #keep-app .note:hover {
        box-shadow: 0 1px 2px 0 rgba(60, 64, 67, 0.302),
            0 1px 3px 1px rgba(60, 64, 67, 0.149);
    }

    #keep-app .note-title {
        padding-top: 12px;
        letter-spacing: 0.00625em;
        font-size: 20px;
        font-weight: 0.46rem;
        text-align: left;
        line-height: 1.5rem;
        min-height: 38px;
        padding: 16px 16px 0 16px;
        transition: background-color 0.218s ease-in;
        box-sizing: border-box;
        font-variant-ligatures: none;
        outline: none;
        white-space: pre-wrap;
        word-wrap: break-word;
        padding-bottom: 5px;
    }

    #keep-app .note-text {
        font-size: 14.6667px;
        font-weight: 200;
        text-align: left;
        text-justify: inter-word;
        line-height: 1.5rem;
        min-height: 30px;
        padding: 4px 16px 12px 16px;
        box-sizing: border-box;
        font-variant-ligatures: none;
        outline: none;
        white-space: pre-wrap;
        word-wrap: break-word;
        letter-spacing: normal;
    }

    #keep-app .toolbar {
        opacity: 0;
        flex-direction: row-reverse;
        align-items: center;
        color: rgba(0, 0, 0, 0.54);
        display: flex;
        font-size: 12px;
        line-height: 26px;
        margin: 4px 0;
        position: relative;
        transition: opacity 0.218s ease-in-out, background-color 0.218s ease-in-out,
            box-shadow 0.218s ease-in-out;
    }

    #keep-app .toolbar:hover {
        opacity: 1;
    }

    #keep-app .toolbar-delete {
        color: red;
    }

    #keep-app #color-tooltip {
        border-bottom: 2px solid #fff;
        position: absolute;
        top: -40;
        background: #fff;
        border: 1px solid black;
        left: 0;
        z-index: 20;
        border-radius: 5px;
        display: none;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.2);
        padding: 5px 7px 3px;
        width: 136px;
        height: 40px;
        justify-content: space-between;
    }

    #keep-app .color-option {
        width: 25px;
        height: 25px;
        border-radius: 50%;
        border: 1px solid #dedede;
    }

    #keep-app .color-option:hover {
        border: 1px solid black;
    }

    #keep-app .modals {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 200;
        width: 100%;
        height: 100%;
        background-color: rgba(229, 229, 229, 0.5);
        display: flex;
        justify-content: center;
        align-items: center;
        opacity: 0;
        visibility: hidden;
        transform: scale(1.1);
        transition: visibility 0s linear 0.25s, opacity 0.25s 0s, transform 0.25s;
    }

    #keep-app .close-modal {
        opacity: 0;
        visibility: hidden;
        transform: scale(1.1);
        transition: visibility 0s linear 0.25s, opacity 0.25s 0s, transform 0.25s;
    }

    #keep-app .open-modal {
        opacity: 1;
        visibility: visible;
        transform: scale(1.1);
        transition: visibility 0s linear 0.25s, opacity 0.25s 0s, transform 0.25s;
    }

    #keep-app .modal-content {
        box-shadow: 0 1px 3px 0 rgba(60, 64, 67, 0.302),
            0 4px 8px 3px rgba(60, 64, 67, 0.149);
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background-color: white;
        padding: 1.5rem 2rem;
        width: 600px;
        /* Lebih lebar */
        min-height: 300px;
        /* Lebih tinggi */
        border-radius: 0.5rem;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
    }

    #keep-app .modal-close-button {
        position: absolute;
        top: 10px;
        right: 15px;
        font-size: 24px;
        font-weight: bold;
        color: #888;
        cursor: pointer;
    }

    #keep-app .modal-close-button:hover {
        color: #000;
    }

    #keep-app .modal.open-modal {
        opacity: 1;
        visibility: visible;
        transform: scale(1);
        transition: visibility 0s linear 0s, opacity 0.25s 0s, transform 0.25s;
    }

    #keep-app #white {
        background: white;
    }

    #keep-app #purple {
        background: #d7aefb;
    }

    #keep-app #orange {
        background: #fbbc04;
    }

    #keep-app #teal {
        background: #a7ffeb;
    }

    textarea {
        min-height: 60px;
        font-family: inherit;
        font-size: 1rem;
        padding: 10px;
        border-radius: 4px;
        border: 1px solid #ccc;
    }

    #keep-app #scrollable-inputs {
        overflow-y: auto;
        max-height: 250px;
        /* Atur sesuai kebutuhan */
        padding-right: 10px;
    }


    #share-modal {
        display: none;
        /* styling lain */
    }

    #share-modal.open-modal {
        display: block;
    }
</style>


<body>
    <div id="keep-app">
        <main>
            <header>
                <img class="header-logo" src="https://www.gstatic.com/images/branding/product/1x/keep_48dp.png" alt="<?= lang('note.take_a_note'); ?>">
                <h2 class="header-title">Keep</h2>
            </header>

            <!-- Modal untuk edit notes -->
            <div class="modals" id="edit-modal" style="z-index: 9999;">
                <div class="modal-content">
                    <span class="modal-close-button" id="modal-close">&times;</span>
                    <div class="modal-container">
                        <div id="scrollable-inputs">
                            <input type="hidden" name="<?= csrf_token() ?>" id="csrf_token" value="<?= csrf_hash() ?>" />
                            <input type="hidden" id="edit-note-id">
                            <input class="modal-title" id="modal-title" placeholder="<?= lang('note.title'); ?>" type="text">
                            <textarea class="modal-text" id="modal-text" placeholder="<?= lang('note.take_a_note'); ?>"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Share Note -->
            <div class="modal fade" id="collabModal" tabindex="-1" aria-labelledby="collabModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form id="collabForm">
                            <div class="modal-header">
                                <h5 class="modal-title"><?= lang('note.bagikan_catatan'); ?></h5>
                                <button type="button" class="btn btn-light px-2 py-1" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.5rem;">&times;</button>
                            </div>
                            <div class="modal-body">
                                <div id="shared-user-list" style="max-height: 120px; overflow-y: auto; border-radius: 5px;">
                                    <!-- Diisi via JS -->
                                </div>
                                <input type="hidden" id="note_id" name="note_id">
                                <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>" />
                                <label for="collab-users"><?= lang('note.pilih_user'); ?>:</label>
                                <select name="user_ids[]" id="collab-users" class="form-control select2" multiple>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?= $user['user_id'] ?>"><?= esc($user['first_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" class="btn btn-primary"><?= lang('note.simpan'); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div id="form-container">
                <form id="noteForm" autocomplete="off">
                    <div id="scrollable-inputs">
                        <input type="hidden" name="<?= csrf_token() ?>" id="csrf_token" value="<?= csrf_hash() ?>" />
                        <input name="title" id="note-title" placeholder="<?= lang('note.title'); ?>" type="text" />
                        <textarea name="text" id="note-text" placeholder="<?= lang('note.take_a_note'); ?>" required></textarea>
                    </div>
                    <div id="form-buttons">
                        <button type="submit" id="submit-button"><?= lang('note.submit'); ?></button>
                        <button type="button" id="form-close-button"><?= lang('note.close'); ?></button>
                    </div>
                </form>
            </div>

            <?php if (empty($notes)): ?>
                <div id="placeholder">
                    <img
                        id="placeholder-logo"
                        src="https://img.icons8.com/material-outlined/48/000000/light-on.png"
                        alt="<?= lang('note.info_note'); ?>">
                    <p id="placeholder-text"><?= lang('note.info_note'); ?></p>
                </div>
            <?php else: ?>
                <div id="notes">
                    <?php foreach ($notes as $note): ?>
                        <div style="background: <?= esc($note['color'] ?? '#fff') ?>;" class="note position-relative" data-id="<?= esc($note['note_id']) ?>">
                            <?php if (!empty($note['title'])): ?>
                                <div class="note-title"><?= esc($note['title']) ?></div>
                            <?php endif; ?>
                            <div class="note-text text-break"><?= esc($note['text']) ?></div>

                            <?php if (!empty($note['shared']) && $note['shared'] === true): ?>
                                <span class="badge bg-info position-absolute" style="top: 5px; right: 5px; font-size: 0.7rem; padding: 0.25em 0.4em;">
                                    <?= lang('note.shared_by'); ?> : <?= esc($note['shared_by']) ?>
                                </span>
                            <?php endif; ?>

                            <div class="toolbar-container">
                                <div class="toolbar">
                                    <button type="button"
                                        class="btn btn-light btn-sm p-1 toolbar-delete rounded-circle delete-note"
                                        data-id="<?= esc($note['note_id']) ?>"
                                        title="<?= lang('note.hapus_catatan'); ?>">
                                        <i data-feather="trash"></i>
                                    </button>
                                    <?php if ($note['shared'] === false): ?>
                                        <button type="button"
                                            class="btn btn-light btn-sm p-1 toolbar-share rounded-circle share-note"
                                            data-id="<?= esc($note['note_id']) ?>"
                                            title="<?= lang('note.share_catatan'); ?>">
                                            <i data-feather="share-2"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Tooltip untuk pilihan warna -->
            <div id="color-tooltip">
                <div class="color-option" data-color="#fff" id="white"></div>
                <div class="color-option" data-color="#d7aefb" id="purple"></div>
                <div class="color-option" data-color="#fbbc04" id="orange"></div>
                <div class="color-option" data-color="#a7ffeb" id="teal"></div>
            </div>
        </main>
    </div>
</body>


<script src="https://unpkg.com/feather-icons"></script>
<!-- jQuery dulu -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<!-- Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // =====================
    // 🔗 KONSTANTA & ELEMENT DOM GLOBAL
    // =====================
    const BASE_URL = "<?= site_url() ?>";

    // Form input utama buat buat note baru
    const form = document.getElementById('noteForm');
    const titleInput = document.getElementById('note-title');
    const textInput = document.getElementById('note-text');
    const formCloseBtn = document.getElementById('form-close-button');
    const formButtons = document.getElementById('form-buttons');

    // Modal edit note
    const modal = document.getElementById('edit-modal');
    const modalTitle = document.getElementById('modal-title');
    const modalText = document.getElementById('modal-text');
    const modalClose = document.getElementById('modal-close');
    const modalId = document.getElementById('edit-note-id');

    // Modal share note (Bootstrap modal)
    const shareModalEl = document.getElementById('collabModal');
    const bsShareModal = new bootstrap.Modal(shareModalEl);
    const shareNoteIdInput = document.getElementById('note_id'); // input hidden di modal share
    const collabSelect = document.getElementById('collab-users');

    // CSRF token, ambil satu kali aja
    const csrfTokenInput = document.getElementById('csrf_token');
    const csrfToken = csrfTokenInput ? csrfTokenInput.value : '';
    const csrfName = 'csrf_token';

    // Variabel untuk simpan data awal edit modal, buat cek perubahan
    let originalTitle = '';
    let originalText = '';

    // =====================
    // 📥 SUBMIT FORM NOTE (CREATE)
    // =====================
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const title = titleInput.value.trim();
        const text = textInput.value.trim();

        if (!text) {
            alert("Text catatan wajib diisi, jir!");
            return;
        }

        // Prepare data untuk dikirim POST
        const params = new URLSearchParams();
        params.append('title', title);
        params.append('text', text);
        params.append(csrfName, csrfToken);

        fetch(`${BASE_URL}erp/notes/store`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: params.toString()
            })
            .then(res => res.text())
            .then(data => {
                if (data.trim() === "1") {
                    location.reload(); // reload biar update data muncul
                } else {
                    alert("Failed to save note: " + data);
                }
            })
            .catch(err => {
                console.error("[NOTES] Error during fetch:", err);
                alert("Gagal menyimpan catatan.");
            });
    });

    // =====================
    // 📦 INISIALISASI SETELAH DOM LOADED
    // =====================
    document.addEventListener('DOMContentLoaded', () => {
        feather.replace(); // untuk ikon feather

        // 🗑 DELETE NOTE
        document.querySelectorAll('.delete-note').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const noteId = this.dataset.id;

                fetch(`${BASE_URL}/erp/notes/delete/${noteId}`, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.text())
                    .then(data => {
                        if (data.trim() === '1') {
                            alert('Note berhasil dihapus (owner).');
                            location.reload();
                        } else if (data.trim() === '2') {
                            alert('Kamu berhasil keluar dari share note ini (unshare).');
                            location.reload();
                        } else {
                            alert('Gagal menghapus catatan.');
                        }
                    })
                    .catch(err => {
                        console.error('Error:', err);
                        alert('Terjadi kesalahan saat menghapus.');
                    });

                e.stopPropagation();
            });
        });


        // ✏️ BUKA EDIT MODAL
        document.querySelectorAll('.note').forEach(note => {
            note.addEventListener('click', function(e) {
                if (e.target.closest('.delete-note')) return; // kalau klik tombol hapus, jangan buka modal

                // Ambil data dari card note
                const title = this.querySelector('.note-title')?.innerText || '';
                const text = this.querySelector('.note-text')?.innerText || '';
                const id = this.dataset.id;

                // Isi modal edit
                modalTitle.value = title;
                modalText.value = text;
                modalId.value = id;

                autoResizeTextarea(modalText);

                // Simpan data awal untuk cek perubahan
                originalTitle = title;
                originalText = text;

                modal.classList.add('open-modal'); // buka modal edit
            });
        });

        // ❌ CLOSE EDIT MODAL
        modalClose.addEventListener('click', () => {
            updateNoteIfChanged(); // update note jika ada perubahan
            modal.classList.remove('open-modal');
        });

        // Tutup modal kalau klik di luar modal
        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                updateNoteIfChanged();
                modal.classList.remove('open-modal');
            }
        });
    });

    // =====================
    // ✅ UPDATE IF EDITED (UPDATE NOTE)
    // =====================
    function updateNoteIfChanged() {
        const id = modalId.value;
        const title = modalTitle.value.trim();
        const text = modalText.value.trim();

        if (!id || (title === originalTitle && text === originalText)) return; // gak usah update kalau gak berubah

        const params = new URLSearchParams();
        params.append('title', title);
        params.append('text', text);
        params.append(csrfName, csrfToken);

        fetch(`${BASE_URL}erp/notes/update/${id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: params.toString()
            })
            .then(res => res.text())
            .then(data => {
                if (data.trim() === '1') location.reload();
                else alert('Gagal update catatan.');
            });
    }

    // =====================
    // 🔄 FORM TOGGLE UI
    // =====================
    titleInput.addEventListener('focus', openForm);
    textInput.addEventListener('focus', openForm);
    formCloseBtn.addEventListener('click', closeForm);

    function openForm() {
        form.classList.add("form-open");
        titleInput.style.display = "block";
        formButtons.style.display = "block";
    }

    function closeForm() {
        form.classList.remove("form-open");
        titleInput.style.display = "none";
        formButtons.style.display = "none";
        titleInput.value = "";
        textInput.value = "";
        autoResizeTextarea(textInput);
    }

    function autoResizeTextarea(el) {
        el.style.height = "auto";
        el.style.height = (el.scrollHeight) + "px";
    }

    // Auto-resize on input
    textInput.addEventListener('input', () => autoResizeTextarea(textInput));
    modalText.addEventListener('input', () => autoResizeTextarea(modalText));

    // =====================
    // 👥 MODAL SHARE NOTE
    // =====================

    // Buka modal share
    document.querySelectorAll('.share-note').forEach(btn => {
        btn.addEventListener('click', function(e) {
            const noteId = this.dataset.id;
            shareNoteIdInput.value = noteId;

            fetch(`${BASE_URL}erp/notes/collaborators/${noteId}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.json())
                .then(userIds => {
                    if (!Array.isArray(userIds)) userIds = [];

                    // Reset pilihan di select2
                    for (let opt of collabSelect.options) {
                        opt.selected = false;
                    }
                    userIds.forEach(userId => {
                        const opt = [...collabSelect.options].find(o => o.value === userId);
                        if (opt) opt.selected = true;
                    });

                    // Tampilkan list user yg sudah di-share dengan tombol unshare
                    const sharedUserList = document.getElementById('shared-user-list');
                    sharedUserList.innerHTML = '';

                    userIds.forEach(userId => {
                        const userOption = [...collabSelect.options].find(opt => opt.value === userId);
                        if (userOption) {
                            const div = document.createElement('div');
                            div.className = 'shared-user-box d-flex justify-content-between align-items-center border rounded px-3 py-2 mb-2';
                            div.innerHTML = `
              <span class="text-truncate">${userOption.text}</span>
              <button type="button" class="btn btn-sm btn-outline-danger unshare-btn" data-user-id="${userId}" data-note-id="${noteId}" title="Hapus akses">
                <i data-feather="x-circle"></i>
              </button>
            `;
                            sharedUserList.appendChild(div);
                            feather.replace();
                        }
                    });

                    bsShareModal.show();
                })
                .catch(err => {
                    console.error('Gagal mengambil data kolaborator:', err);
                    alert('Gagal mengambil data kolaborator.');
                });

            e.stopPropagation();
        });
    });

    // Submit form share (bisa pilih banyak user sekaligus)
    collabForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const noteId = shareNoteIdInput.value;

        const selectedUsers = Array.from(collabSelect.selectedOptions).map(opt => opt.value);
        if (selectedUsers.length === 0) {
            console.log("Tidak ada user dipilih, tidak melakukan request.");
            return; // stop kalau gak ada user yg dipilih
        }

        const formData = new URLSearchParams();
        formData.append('note_id', noteId);
        selectedUsers.forEach(id => formData.append('user_ids[]', id));
        formData.append(csrfName, csrfToken);

        fetch(`${BASE_URL}erp/notes/share`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData.toString()
            })
            .then(res => res.text())
            .then(data => {
                if (data.trim() === '1') {
                    bsShareModal.hide();
                    location.reload(); // reload supaya data share update
                } else {
                    alert("Gagal membagikan catatan.");
                    location.reload();
                }
            });
    });

    // Hapus share user satu per satu (unshare)
    document.addEventListener('click', function(e) {
        if (e.target.closest('.unshare-btn')) {
            const btn = e.target.closest('.unshare-btn');
            const userId = btn.dataset.userId;
            const noteId = btn.dataset.noteId;

            const formData = new URLSearchParams();
            formData.append('note_id', noteId);
            formData.append('user_id', userId);
            formData.append(csrfName, csrfToken);

            fetch(`${BASE_URL}erp/notes/unshare`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData.toString()
                })
                .then(res => res.json())
                .then(res => {
                    if (res.status === 'success') {
                        location.reload();
                        bsShareModal.hide();
                    } else {
                        alert("Gagal menghapus akses user.");
                    }
                });
        }
    });

    // 🔄 Inisialisasi Select2 (biar select user bisa cari & multiple select)
    $(document).ready(function() {
        $('#collab-users').select2({
            placeholder: "Pilih user...",
            width: '100%',
            dropdownParent: $('#collabModal')
        });
    });
</script>