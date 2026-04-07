<style>
    /* Global Reset for this module */
    #keep-app * {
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

    /* --- UPDATED: WIDER CONTAINER TO FIT 4 NOTES --- */
    #keep-app main {
        margin: 0 auto;
        max-width: 1200px; /* Increased from 900px to fit more notes */
    }

    /* ---- Placeholder Styling ---- */
    #keep-app #placeholder {
        margin-top: 15vh;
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
    }

    #keep-app #placeholder-text {
        color: #80868b;
        font-size: 1.2rem;
        font-weight: 400;
        line-height: 1.75rem;
        margin-top: 0.5rem;
        margin-bottom: 2rem;
    }

    /* ---- Form & Note Styling ---- */
    #keep-app #form-container {
        border-radius: 8px;
        border: 0.5px solid #d3d3d3;
        box-shadow: 0 1px 2px 0 rgba(60, 64, 67, 0.302), 0 2px 6px 2px rgba(60, 64, 67, 0.149);
        margin: 32px auto 16px auto;
        max-width: 600px; 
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

    #keep-app .header-logo { height: 4em; }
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
        justify-content: flex-start; /* Aligns notes to the left */
    }

    /* --- NOTE INPUT --- */
    #keep-app #note-text {
        width: 100%; 
        min-height: 43px;
        margin: 0; 
        padding: 10px 15px;
        font-size: 1rem;
        font-weight: 500;
        line-height: 1.5rem;
        letter-spacing: 0.00625em;
        border: 0;
        overflow: hidden;
        position: relative;
        resize: none;
    }

    #keep-app #note-title {
        display: none;
        width: 100%; 
        min-height: 43px;
        margin: 0; 
        padding: 15px 15px 5px 15px; 
        font-size: 1rem;
        font-weight: 600; 
        line-height: 1.5rem;
        border: 0;
    }

    /* ---- Summernote Clean Up ---- */
    .note-editor.note-frame { 
        border: none !important; 
        box-shadow: none !important; 
        width: 100% !important;
    }
    .note-toolbar { 
        border-bottom: 1px solid #e0e0e0 !important; 
        background: #fff !important; 
    }
    .note-editor .note-editable { 
        padding: 15px !important; 
        font-family: "Google Sans", sans-serif !important; 
    }
    
    .note-resizebar { display: none !important; }
    .note-status-output { display: none !important; }

    /* ---- Modal Styling ---- */
    #keep-app .modal-container { max-height: 300px; overflow-y: auto; }
    #keep-app .modal-title {
        width: 100%;
        min-height: 43px;
        margin: 0;
        padding: 10px 15px;
        font-size: 1.1rem;
        font-weight: 500;
        line-height: 1.5rem;
        border: 0;
        border-bottom: 1px solid #f0f0f0;
    }
    #keep-app .modal-text {
        width: 100%;
        margin: 0;
        padding: 10px 15px;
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

    #keep-app #form:focus, #keep-app input:focus { outline: none; }
    #keep-app #form-buttons { display: none; text-align: right; padding: 5px 10px 10px; }

    #keep-app #submit-button, #keep-app #form-close-button {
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

    #keep-app #submit-button { color: #fff; background-color: #007bff; }
    #keep-app #submit-button:hover, #keep-app #form-close-button:hover { filter: brightness(95%); }

    /* --- NOTE CARD --- */
    #keep-app .note {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        margin: 10px; /* Reduced margin to fit more */
        width: 240px; /* Slightly tighter width */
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
        box-shadow: 0 1px 2px 0 rgba(60, 64, 67, 0.302), 0 1px 3px 1px rgba(60, 64, 67, 0.149);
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

    /* --- UPDATED: LONGER TRUNCATION --- */
    #keep-app .note-text {
        font-size: 14.6667px;
        font-weight: 200;
        text-align: left;
        line-height: 1.5rem;
        min-height: 30px;
        padding: 4px 16px 12px 16px;
        box-sizing: border-box;
        font-variant-ligatures: none;
        outline: none;
        word-wrap: break-word;
        letter-spacing: normal;

        /* Truncation Magic */
        display: -webkit-box;
        -webkit-line-clamp: 12; /* UPDATED: Shows ~12 lines now */
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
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
        transition: opacity 0.218s ease-in-out, background-color 0.218s ease-in-out, box-shadow 0.218s ease-in-out;
    }
    #keep-app .toolbar:hover { opacity: 1; }
    #keep-app .toolbar-delete { color: red; }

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
    #keep-app .open-modal {
        opacity: 1;
        visibility: visible;
        transform: scale(1.1);
        transition: visibility 0s linear 0.25s, opacity 0.25s 0s, transform 0.25s;
    }
    #keep-app .modal-content {
        box-shadow: 0 1px 3px 0 rgba(60, 64, 67, 0.302), 0 4px 8px 3px rgba(60, 64, 67, 0.149);
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background-color: white;
        padding: 1.5rem 2rem;
        width: 600px;
        min-height: 300px;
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
    #keep-app .modal-close-button:hover { color: #000; }
    #keep-app .modal.open-modal {
        opacity: 1;
        visibility: visible;
        transform: scale(1);
        transition: visibility 0s linear 0s, opacity 0.25s 0s, transform 0.25s;
    }

    #keep-app .modal-footer {
        padding-top: 15px;
        margin-top: 15px;
        border-top: 1px solid #e0e0e0;
        text-align: right;
        width: 100%;
    }
    #keep-app .btn-save {
        background-color: #007bff;
        color: white;
        border: none;
        padding: 8px 24px;
        border-radius: 4px;
        font-weight: 500;
        cursor: pointer;
    }
    #keep-app .btn-save:hover { background-color: #0056b3; }

    /* --- FIXED SHARING MODAL APPEARANCE --- */
    #collabModal .modal-content {
        border-radius: 12px;
        border: none;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }

    /* Force Select2 Width */
    #collabModal .select2-container {
        width: 100% !important; 
        display: block;
    }
    
    /* Fix Broken Placeholder & Squashed input - COMPACT MODE */
    #collabModal .select2-selection--multiple {
        border: 1px solid #ced4da !important; 
        border-radius: 4px !important;
        padding: 2px 5px !important; 
        min-height: 38px !important; /* Perfect height */
        display: flex !important;
        align-items: center !important;
        flex-wrap: wrap !important;
        resize: none !important;
    }

    /* Ensure input field inside has height */
    #collabModal .select2-search__field {
        width: 100% !important;
        height: 30px !important; 
        margin-top: 0 !important;
        line-height: 30px !important;
        resize: none !important;
    }

    /* Style the selected user chips */
    .select2-selection__choice {
        background-color: #e8f0fe !important; /* Light Google Blue */
        border: none !important;
        border-radius: 20px !important; /* Round pill shape */
        color: #1967d2 !important; /* Blue text */
        padding: 4px 12px !important;
        font-size: 13px !important;
        margin-top: 5px !important;
        margin-right: 5px !important;
        display: inline-flex !important; /* Aligns text and X */
        align-items: center !important;
        flex-direction: row-reverse; /* Puts X on the right if needed, or stick to default */
    }

    .select2-selection__choice__remove {
        border: none !important;
        background-color: transparent !important;
        color: #1967d2 !important; /* Match text color */
        font-weight: bold !important;
        margin-right: 8px !important; /* Space between X and name */
        margin-left: 0 !important;
        padding: 0 !important;
        opacity: 0.7;
        transition: opacity 0.2s;
    }
    .select2-selection__choice__remove:hover {
        background-color: transparent !important;
        opacity: 1;
        color: #d93025 !important;
    }

    /* Fix dropdown z-index */
    .select2-container--open {
        z-index: 9999999 !important;
    }

    .shared-user-box {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 8px 12px;
        margin-bottom: 8px;
        font-size: 14px;
        border: 1px solid #eee !important;
    }
    
    #share-modal { display: none; }
    #share-modal.open-modal { display: block; }
    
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
        padding-right: 10px;
    }
</style>


<body>
    <div id="keep-app">
        <main>
            <header>
                <img class="header-logo" src="https://www.gstatic.com/images/branding/product/1x/keep_48dp.png" alt="<?= lang('note.take_a_note'); ?>">
                <h2 class="header-title">Keep</h2>
            </header>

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
                    <div class="modal-footer">
                        <button type="button" id="save-note-btn" class="btn-save"><?= lang('note.simpan') ?? 'Save'; ?></button>
                    </div>
                </div>
            </div>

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
                    <img id="placeholder-logo" src="https://img.icons8.com/material-outlined/48/000000/light-on.png" alt="<?= lang('note.info_note'); ?>">
                    <p id="placeholder-text"><?= lang('note.info_note'); ?></p>
                </div>
            <?php else: ?>
                <div id="notes">
                    <?php foreach ($notes as $note): ?>
                        <div style="background: <?= esc($note['color'] ?? '#fff') ?>;" class="note position-relative" data-id="<?= esc($note['note_id']) ?>">
                            <?php if (!empty($note['title'])): ?>
                                <div class="note-title"><?= esc($note['title']) ?></div>
                            <?php endif; ?>
                            <div class="note-text text-break"><?= $note['text'] ?></div>

                            <?php if (!empty($note['shared']) && $note['shared'] === true): ?>
                                <span class="badge bg-info position-absolute" style="top: 5px; right: 5px; font-size: 0.7rem; padding: 0.25em 0.4em;">
                                    <?= lang('note.shared_by'); ?> : <?= esc($note['shared_by']) ?>
                                </span>
                            <?php endif; ?>

                            <div class="toolbar-container">
                                <div class="toolbar">
                                    <button type="button" class="btn btn-light btn-sm p-1 toolbar-delete rounded-circle delete-note" data-id="<?= esc($note['note_id']) ?>" title="<?= lang('note.hapus_catatan'); ?>">
                                        <i data-feather="trash"></i>
                                    </button>
                                    <?php if ($note['shared'] === false): ?>
                                        <button type="button" class="btn btn-light btn-sm p-1 toolbar-share rounded-circle share-note" data-id="<?= esc($note['note_id']) ?>" title="<?= lang('note.share_catatan'); ?>">
                                            <i data-feather="share-2"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>


<script src="https://unpkg.com/feather-icons"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // ==========================================
    // 🛡️ CRITICAL FIX: ISOLATE JQUERY
    // ==========================================
    var $s = jQuery.noConflict(); 
</script>

<script>
// =====================
// 🔗 KONSTANTA & DOM ELEMENTS
// =====================
const BASE_URL = "<?= site_url() ?>";

const form = document.getElementById('noteForm');
const titleInput = document.getElementById('note-title');
const formCloseBtn = document.getElementById('form-close-button');
const formButtons = document.getElementById('form-buttons');

// Modal elements
const modal = document.getElementById('edit-modal');
const modalTitle = document.getElementById('modal-title');
const modalClose = document.getElementById('modal-close');
const modalId = document.getElementById('edit-note-id');
const saveNoteBtn = document.getElementById('save-note-btn'); 

// Share elements
const shareModalEl = document.getElementById('collabModal');
const bsShareModal = new bootstrap.Modal(shareModalEl);
const shareNoteIdInput = document.getElementById('note_id');
const collabSelect = document.getElementById('collab-users');

const csrfTokenInput = document.getElementById('csrf_token');
const csrfToken = csrfTokenInput ? csrfTokenInput.value : '';
const csrfName = 'csrf_token';

let originalTitle = '';
let originalText = '';

// =====================
// 📦 INISIALISASI
// =====================
$s(document).ready(function() {
    // Summernote Input Utama
    $s('#note-text').summernote({
        placeholder: '<?= lang('note.take_a_note'); ?>',
        tabsize: 2,
        height: 150, // CHANGED: Bigger input
        disableResizeEditor: true, 
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'underline', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
        ],
        callbacks: {
            onFocus: function(contents) {
                openForm();
            }
        }
    });

    // Summernote Modal Edit
    $s('#modal-text').summernote({
        placeholder: '<?= lang('note.take_a_note'); ?>',
        tabsize: 2,
        height: 200, // Bigger modal
        disableResizeEditor: true, 
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'underline', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
        ]
    });

    // Select2: Init inside Modal (Critical for Width)
    shareModalEl.addEventListener('shown.bs.modal', function () {
        $s('#collab-users').select2({
            placeholder: "Pilih user...",
            width: '100%',
            dropdownParent: $s('#collabModal')
        });
    });
});

// =====================
// 📥 SUBMIT CREATE NOTE
// =====================
form.addEventListener('submit', function(e) {
    e.preventDefault();
    const title = titleInput.value.trim();
    const text = $s('#note-text').summernote('code');
    
    if ($s('#note-text').summernote('isEmpty')) {
        alert("Text catatan wajib diisi!");
        return;
    }

    const params = new URLSearchParams();
    params.append('title', title);
    params.append('text', text);
    params.append(csrfName, csrfToken);

    fetch(`${BASE_URL}erp/notes/store`, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded", "X-Requested-With": "XMLHttpRequest" },
        body: params.toString()
    }).then(res => res.text()).then(data => {
        if (data.trim() === "1") location.reload();
        else alert("Failed to save: " + data);
    });
});

// =====================
// 📦 EVENT LISTENERS (MAIN)
// =====================
document.addEventListener('DOMContentLoaded', () => {
    feather.replace();

    // DELETE
    document.querySelectorAll('.delete-note').forEach(btn => {
        btn.addEventListener('click', function(e) {
            const noteId = this.dataset.id;
            fetch(`${BASE_URL}/erp/notes/delete/${noteId}`, {
                method: 'GET', headers: {'X-Requested-With': 'XMLHttpRequest'}
            }).then(res => res.text()).then(data => {
                if (data.trim() === '1') location.reload();
                else if (data.trim() === '2') location.reload();
            });
            e.stopPropagation();
        });
    });

    // EDIT MODAL OPEN
    document.querySelectorAll('.note').forEach(note => {
        note.addEventListener('click', function(e) {
            if (e.target.closest('.delete-note') || e.target.closest('.share-note')) return;

            const title = this.querySelector('.note-title')?.innerText || '';
            const textHTML = this.querySelector('.note-text')?.innerHTML || ''; 
            const id = this.dataset.id;

            modalTitle.value = title;
            modalId.value = id;
            $s('#modal-text').summernote('code', textHTML);

            modal.classList.add('open-modal');
        });
    });

    // CLOSE MODAL
    modalClose.addEventListener('click', () => { modal.classList.remove('open-modal'); });
    window.addEventListener('click', (e) => {
        if (e.target === modal) modal.classList.remove('open-modal');
    });

    // =====================
    // 👥 SHARE NOTE LOGIC
    // =====================
    document.querySelectorAll('.share-note').forEach(btn => {
        btn.addEventListener('click', function(e) {
            const noteId = this.dataset.id;
            shareNoteIdInput.value = noteId;
            
            // Show loading
            const sharedUserList = document.getElementById('shared-user-list');
            sharedUserList.innerHTML = '<small class="text-muted">Loading collaborators...</small>';

            // Fetch
            fetch(`${BASE_URL}erp/notes/collaborators/${noteId}`, { 
                headers: { 'X-Requested-With': 'XMLHttpRequest' } 
            })
            .then(res => res.json())
            .then(userIds => {
                if (!Array.isArray(userIds)) userIds = [];
                
                // Update Select2
                $s('#collab-users').val(userIds).trigger('change');

                // Render List
                sharedUserList.innerHTML = '';
                userIds.forEach(userId => {
                    const userOption = [...collabSelect.options].find(opt => opt.value == userId);
                    if(userOption) {
                        const div = document.createElement('div');
                        div.className = 'shared-user-box d-flex justify-content-between align-items-center mb-2';
                        div.innerHTML = `
                            <span class="text-truncate">${userOption.text}</span> 
                            <button type="button" class="btn btn-link btn-sm text-danger unshare-btn p-0" data-user-id="${userId}" data-note-id="${noteId}">
                                <i data-feather="x-circle" style="width:16px;"></i>
                            </button>`;
                        sharedUserList.appendChild(div);
                    }
                });
                
                feather.replace(); 
                bsShareModal.show();
            })
            .catch(err => {
                console.error("Error:", err);
                alert("Gagal mengambil data kolaborator.");
            });

            e.stopPropagation();
        });
    });
});

// =====================
// 💾 MANUAL SAVE (UPDATE)
// =====================
if(saveNoteBtn) {
    saveNoteBtn.addEventListener('click', function() {
        const id = modalId.value;
        const title = modalTitle.value.trim();
        const text = $s('#modal-text').summernote('code');

        if (!id) return; 

        saveNoteBtn.innerText = "Saving...";
        saveNoteBtn.disabled = true;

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
            if (data.trim() === '1') {
                location.reload(); 
            } else {
                alert("Gagal update catatan.");
                saveNoteBtn.innerText = "Save";
                saveNoteBtn.disabled = false;
            }
        });
    });
}

// =====================
// 🔄 UI TOGGLE (MAIN INPUT)
// =====================
titleInput.addEventListener('focus', openForm);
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
    $s('#note-text').summernote('reset');
}

// =====================
// 👥 SHARE FORM SUBMIT
// =====================
const collabForm = document.getElementById('collabForm');
collabForm.addEventListener('submit', function(e) {
    e.preventDefault();
    const noteId = shareNoteIdInput.value;
    const selectedUsers = Array.from(collabSelect.selectedOptions).map(opt => opt.value);
    
    if (selectedUsers.length === 0) {
        bsShareModal.hide();
        return;
    }

    const formData = new URLSearchParams();
    formData.append('note_id', noteId);
    selectedUsers.forEach(id => formData.append('user_ids[]', id));
    formData.append(csrfName, csrfToken);

    fetch(`${BASE_URL}erp/notes/share`, {
         method: 'POST', 
         headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
         body: formData.toString()
    }).then(res => res.text()).then(data => { location.reload(); });
});

// =====================
// 👥 UNSHARE LOGIC
// =====================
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
             headers: {'Content-Type': 'application/x-www-form-urlencoded','X-Requested-With': 'XMLHttpRequest'},
             body: formData.toString()
         }).then(res => res.json()).then(res => { location.reload(); });
    }
});
</script>