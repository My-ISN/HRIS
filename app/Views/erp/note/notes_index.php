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

    /* --- TWO-COLUMN LAYOUT --- */
    #keep-app main {
        margin: 0 auto;
        max-width: 1400px;
        display: flex;
        gap: 24px;
        align-items: flex-start;
        padding: 0 16px;
    }

    /* Left: note management area */
    #keep-app .notes-main {
        flex: 1 1 0;
        min-width: 0;
    }

    /* Right: sidebar with Keep icon */
    #keep-app .notes-sidebar {
        width: 220px;
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding-top: 32px;
        position: sticky;
        top: 24px;
    }

    #keep-app .sidebar-logo {
        width: 72px;
        height: 72px;
        opacity: 0.85;
        margin-bottom: 10px;
    }

    #keep-app .sidebar-title {
        color: #5f6368;
        font-size: 1.5rem;
        font-weight: 500;
        margin-bottom: 16px;
    }

    #keep-app .sidebar-tip {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 14px 16px;
        font-size: 12.5px;
        color: #80868b;
        text-align: center;
        line-height: 1.6;
        border: 1px solid #e8eaed;
        width: 100%;
    }

    #keep-app .sidebar-tip strong {
        display: block;
        color: #5f6368;
        font-weight: 600;
        margin-bottom: 4px;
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
    /* ---- COLLAPSED: hanya satu baris "Take a note..." ---- */
    #keep-app #form-container {
        border-radius: 8px;
        border: 1px solid #e0e0e0;
        box-shadow: 0 1px 3px rgba(60,64,67,.15), 0 1px 2px rgba(60,64,67,.1);
        margin: 24px 0 20px 0;
        max-width: 600px;
        background: #fff;
        cursor: text;
        transition: box-shadow .2s ease;
    }
    #keep-app #form-container:hover {
        box-shadow: 0 2px 6px rgba(60,64,67,.2), 0 2px 4px rgba(60,64,67,.12);
    }

    /* Row collapsed: ikon + placeholder teks */
    #keep-app #form-collapsed {
        display: flex;
        align-items: center;
        padding: 14px 16px;
        gap: 12px;
    }
    #keep-app #form-collapsed-text {
        flex: 1;
        color: #80868b;
        font-size: 15px;
        font-weight: 500;
        user-select: none;
    }
    #keep-app #form-collapsed-icons {
        display: flex;
        gap: 4px;
        align-items: center;
    }
    #keep-app #form-collapsed-icons button {
        background: none;
        border: none;
        cursor: pointer;
        padding: 6px;
        border-radius: 50%;
        color: #5f6368;
        display: flex;
        align-items: center;
        transition: background .15s;
    }
    #keep-app #form-collapsed-icons button:hover { background: rgba(0,0,0,.06); }

    /* Form expanded */
    #keep-app #form-expanded {
        display: none;
    }
    #keep-app #form-expanded.open {
        display: block;
    }

    #keep-app #form {
        position: relative;
        border: none;
        margin: 0;
        border-radius: 8px;
    }

    #keep-app .form-open {
        box-shadow: 0 3px 8px rgba(0,0,0,.15);
    }

    #keep-app header { display: none; }

    #keep-app .header-logo { height: 4em; }
    #keep-app .header-title {
        color: #5f6368;
        font-size: 2rem;
        padding-top: 4px;
        padding-left: 4px;
    }

    /* --- MASONRY GRID FOR ALL NOTES --- */
    .notes-grid {
        columns: 3 200px;
        column-gap: 12px;
        width: 100%;
    }

    .notes-grid .note {
        break-inside: avoid;
        display: block;
        width: 100% !important;
        margin: 0 0 12px 0 !important;
    }

    #notes {
        columns: 3 200px;
        column-gap: 12px;
        width: 100%;
    }

    #notes .note {
        break-inside: avoid;
        display: block;
        width: 100% !important;
        margin: 0 0 12px 0 !important;
    }

    /* --- NOTE INPUT --- */
    #keep-app #note-text {
        width: 100%; 
        min-height: 43px;
        margin: 0; 
        padding: 10px 16px 14px;
        font-size: 1rem;
        font-weight: 400;
        line-height: 1.5rem;
        letter-spacing: 0.00625em;
        border: 0;
        overflow: hidden;
        position: relative;
        resize: none;
        outline: none;
    }

    #keep-app #note-title {
        display: none;
        width: 100%; 
        margin: 0; 
        padding: 14px 16px 6px;
        font-size: 1rem;
        font-weight: 600; 
        line-height: 1.5rem;
        border: 0;
        outline: none;
        border-radius: 8px 8px 0 0;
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
    .note-statusbar { display: none !important; }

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
        border-bottom: none;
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
        margin: 0 0 12px 0;
        width: 100%;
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
    #keep-app .note:hover .toolbar { opacity: 1; }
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
        font-size: 24px;
        font-weight: bold;
        color: #888;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
        margin-top: -4px;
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

    /* --- PIN STYLES --- */
    #keep-app .pin-btn {
        background: none;
        border: none;
        cursor: pointer;
        padding: 4px;
        color: rgba(0,0,0,0.4);
        transition: color 0.2s, transform 0.2s;
        line-height: 1;
    }
    #keep-app .pin-btn:hover { color: #f9ab00; transform: rotate(-20deg); }
    #keep-app .pin-btn.pinned { color: #f9ab00; }
    #keep-app .pin-btn svg { width: 16px; height: 16px; }

    #keep-app .note.is-pinned {
        border-top: 3px solid #f9ab00;
    }

    /* --- SECTION LABEL --- */
    #keep-app .section-label {
        width: 100%;
        padding: 6px 10px 2px 10px;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.1em;
        color: #80868b;
        text-transform: uppercase;
    }

    #keep-app .section-divider {
        width: 100%;
        border: none;
        border-top: 1px solid #e0e0e0;
        margin: 12px 10px 8px 10px;
    }

    /* --- EDITED LABEL --- */
    #keep-app .note-edited-label {
        font-size: 11px;
        color: #80868b;
        padding: 2px 16px 8px 16px;
        font-style: italic;
    }

    /* --- COLOR PICKER --- */
    .color-picker-wrap { display: inline-block; position: relative; }

    .cp-palette {
        position: absolute;
        bottom: calc(100% + 8px);
        left: 50%;
        transform: translateX(-50%);
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.18), 0 1px 4px rgba(0,0,0,0.1);
        padding: 10px 10px 8px;
        z-index: 9999;
        width: 172px;
        display: none;
    }
    .cp-palette.open { display: block; animation: cpFadeIn 0.15s ease; }
    @keyframes cpFadeIn { from { opacity:0; transform: translateX(-50%) translateY(6px); } to { opacity:1; transform: translateX(-50%) translateY(0); } }

    .cp-palette-title {
        font-size: 10px;
        color: #80868b;
        font-weight: 600;
        letter-spacing: .08em;
        text-transform: uppercase;
        margin-bottom: 7px;
        text-align: center;
    }
    .cp-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 5px;
        justify-items: center;
    }
    .cp-swatch {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        border: 2px solid transparent;
        cursor: pointer;
        transition: transform 0.15s, border-color 0.15s;
        display: flex; align-items: center; justify-content: center;
        padding: 0;
    }
    .cp-swatch:hover { transform: scale(1.18); }
    .cp-swatch.active { border-color: #202124 !important; }
    .cp-swatch-none {
        background: #fff;
        border-color: #e0e0e0 !important;
    }
    .cp-swatch-none svg { display: block; }

    /* Pin button always visible on hover, not just toolbar */
    #keep-app .note .pin-btn {
        opacity: 0;
        transition: opacity 0.15s, color 0.2s, transform 0.2s;
    }
    #keep-app .note:hover .pin-btn,
    #keep-app .note .pin-btn.pinned { opacity: 1; }

    /* Smooth color transition on note */
    #keep-app .note { transition: background 0.25s ease; }

    /* Modal Header Actions */
    #keep-app .modal-header-actions {
        position: absolute;
        top: 12px;
        right: 15px;
        display: flex;
        align-items: center;
        gap: 15px;
        z-index: 10;
    }
    #keep-app .modal-fullscreen-button {
        color: #888;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: color 0.2s;
        line-height: 1;
    }
    #keep-app .modal-fullscreen-button:hover {
        color: #000;
    }
    #keep-app .modal-fullscreen-button svg {
        width: 18px;
        height: 18px;
    }

    #keep-app .modal-content.fullscreen {
        width: 90vw !important;
        height: 85vh !important;
        max-width: 900px !important;
        max-height: 85vh !important;
        top: 50% !important;
        left: 50% !important;
        transform: translate(-50%, -50%) !important;
        border-radius: 0.75rem !important;
        padding: 1.5rem 2rem !important;
        box-sizing: border-box;
        box-shadow: 0 12px 36px rgba(0, 0, 0, 0.25) !important;
    }
    #keep-app .modal-content.fullscreen .modal-container {
        max-height: none !important;
        height: auto !important;
        flex-grow: 1 !important;
        display: flex !important;
        flex-direction: column !important;
    }
    #keep-app .modal-content.fullscreen #scrollable-inputs {
        max-height: none !important;
        height: auto !important;
        display: flex !important;
        flex-direction: column !important;
        flex-grow: 1 !important;
        overflow-y: visible !important;
    }
    #keep-app .modal-content.fullscreen .note-editor.note-frame {
        display: flex !important;
        flex-direction: column !important;
        flex-grow: 1 !important;
        height: auto !important;
    }
    #keep-app .modal-content.fullscreen .note-editing-area {
        display: flex !important;
        flex-direction: column !important;
        flex-grow: 1 !important;
    }
    #keep-app .modal-content.fullscreen .note-editable {
        flex-grow: 1 !important;
        height: auto !important;
        overflow-y: auto !important;
    }

</style>

<body>
    <div id="keep-app">
        <main>
            <!-- LEFT: Note Management -->
            <div class="notes-main">

            <div class="modals" id="edit-modal" style="z-index: 9999;">
                <div class="modal-content">
                    <div class="modal-header-actions">
                        <span class="modal-fullscreen-button" id="modal-fullscreen" title="Fullscreen">
                            <i data-feather="maximize-2"></i>
                        </span>
                        <span class="modal-close-button" id="modal-close">&times;</span>
                    </div>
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
                <!-- COLLAPSED: tampil saat form belum diklik -->
                <div id="form-collapsed">
                    <span id="form-collapsed-text"><?= lang('note.take_a_note'); ?></span>
                    <div id="form-collapsed-icons">
                        <button type="button" id="btn-new-checkbox" title="New list" onclick="expandForm()">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="5" width="4" height="4" rx="1"/><line x1="10" y1="7" x2="21" y2="7"/>
                                <rect x="3" y="13" width="4" height="4" rx="1"/><line x1="10" y1="15" x2="21" y2="15"/>
                            </svg>
                        </button>
                        <button type="button" id="btn-new-image" title="New note with image" onclick="expandForm()">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/>
                                <polyline points="21 15 16 10 5 21"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- EXPANDED: tampil setelah diklik -->
                <div id="form-expanded">
                    <form id="noteForm" autocomplete="off">
                        <input type="hidden" name="<?= csrf_token() ?>" id="csrf_token" value="<?= csrf_hash() ?>" />
                        <input name="title" id="note-title" placeholder="<?= lang('note.title'); ?>" type="text" />
                        <div id="scrollable-inputs">
                            <textarea name="text" id="note-text" placeholder="<?= lang('note.take_a_note'); ?>" required></textarea>
                        </div>
                        <div id="form-buttons">
                            <button type="submit" id="submit-button"><?= lang('note.submit'); ?></button>
                            <button type="button" id="form-close-button"><?= lang('note.close'); ?></button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (empty($notes)): ?>
                <div id="placeholder">
                    <img id="placeholder-logo" src="https://img.icons8.com/material-outlined/48/000000/light-on.png" alt="<?= lang('note.info_note'); ?>">
                    <p id="placeholder-text"><?= lang('note.info_note'); ?></p>
                </div>
            <?php else: ?>

                <?php if (!empty($pinnedNotes)): ?>
                    <div class="section-label">📌 Pinned</div>
                    <div id="notes-pinned" class="notes-grid">
                        <?php foreach ($pinnedNotes as $note): ?>
                            <?php include __DIR__ . '/note_card.php'; ?>
                        <?php endforeach; ?>
                    </div>
                    <hr class="section-divider">
                    <div class="section-label">Others</div>
                <?php endif; ?>

                <div id="notes" class="notes-grid">
                    <?php foreach ($otherNotes as $note): ?>
                        <?php include __DIR__ . '/note_card.php'; ?>
                    <?php endforeach; ?>
                </div>

            <?php endif; ?>

            </div><!-- end .notes-main -->

            <!-- RIGHT: Sidebar with Keep icon -->
            <div class="notes-sidebar">
                <img class="sidebar-logo" src="https://www.gstatic.com/images/branding/product/1x/keep_48dp.png" alt="Keep">
                <div class="sidebar-title">Keep</div>
                <div class="sidebar-tip">
                    <strong>💡 Tips</strong>
                    Pin catatan penting agar selalu tampil di atas.<br><br>
                    Klik kartu untuk mengedit, atau hover untuk opsi lainnya.
                </div>
            </div>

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
            if (
                e.target.closest('.delete-note') ||
                e.target.closest('.share-note')  ||
                e.target.closest('.pin-btn')      ||
                e.target.closest('.color-picker-wrap')
            ) return;

            const title = this.querySelector('.note-title')?.innerText || '';
            const textHTML = this.querySelector('.note-text')?.innerHTML || ''; 
            const id = this.dataset.id;

            modalTitle.value = title;
            modalId.value = id;
            $s('#modal-text').summernote('code', textHTML);

            modal.classList.add('open-modal');
        });
    });

    // CLOSE MODAL & FULLSCREEN TOGGLE
    const modalContent = modal.querySelector('.modal-content');
    const modalFullscreenBtn = document.getElementById('modal-fullscreen');

    modalFullscreenBtn.addEventListener('click', function() {
        const isFullscreen = modalContent.classList.toggle('fullscreen');
        if (isFullscreen) {
            modalFullscreenBtn.innerHTML = '<i data-feather="minimize-2"></i>';
            modalFullscreenBtn.title = "Exit Fullscreen";
        } else {
            modalFullscreenBtn.innerHTML = '<i data-feather="maximize-2"></i>';
            modalFullscreenBtn.title = "Fullscreen";
        }
        feather.replace();
    });

    modalClose.addEventListener('click', () => { 
        modal.classList.remove('open-modal'); 
        modalContent.classList.remove('fullscreen');
        modalFullscreenBtn.innerHTML = '<i data-feather="maximize-2"></i>';
        modalFullscreenBtn.title = "Fullscreen";
        feather.replace();
    });
    window.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.classList.remove('open-modal');
            modalContent.classList.remove('fullscreen');
            modalFullscreenBtn.innerHTML = '<i data-feather="maximize-2"></i>';
            modalFullscreenBtn.title = "Fullscreen";
            feather.replace();
        }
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
// 🔄 UI TOGGLE (MAIN INPUT) — Google Keep style
// =====================
const formCollapsed = document.getElementById('form-collapsed');
const formExpanded  = document.getElementById('form-expanded');
const formContainer = document.getElementById('form-container');

function expandForm() {
    formCollapsed.style.display = 'none';
    formExpanded.classList.add('open');
    formContainer.classList.add('form-open');
    titleInput.style.display = 'block';
    formButtons.style.display = 'block';
    // Focus pada textarea (summernote)
    setTimeout(() => {
        $s('#note-text').summernote('focus');
    }, 50);
}

function closeForm() {
    formExpanded.classList.remove('open');
    formCollapsed.style.display = 'flex';
    formContainer.classList.remove('form-open');
    titleInput.style.display = 'none';
    formButtons.style.display = 'none';
    titleInput.value = '';
    $s('#note-text').summernote('reset');
}

// Klik collapsed row → expand
formCollapsed.addEventListener('click', expandForm);

// Klik di luar form-container → collapse (jika kosong)
document.addEventListener('click', function(e) {
    if (!formContainer.contains(e.target) && formExpanded.classList.contains('open')) {
        const text = $s('#note-text').summernote('code');
        const isEmpty = $s('#note-text').summernote('isEmpty');
        const titleVal = titleInput.value.trim();
        if (isEmpty && !titleVal) closeForm();
    }
});

formCloseBtn.addEventListener('click', function(e) {
    e.stopPropagation();
    closeForm();
});

titleInput.addEventListener('focus', function() {
    // Sudah expanded, pastikan form-open class ada
    formContainer.classList.add('form-open');
});

// Tambah openForm alias (dipanggil dari summernote callback jika ada)
function openForm() { expandForm(); }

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

// =====================
// 📌 PIN TOGGLE
// =====================
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.pin-btn');
    if (!btn) return;
    e.stopPropagation();

    const noteId = btn.dataset.id;
    const params = new URLSearchParams();
    params.append(csrfName, csrfToken);

    fetch(`${BASE_URL}erp/notes/pin/${noteId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: params.toString()
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'ok') {
            location.reload();
        }
    })
    .catch(err => console.error('Pin error:', err));
});

// =====================
// 🎨 COLOR PICKER
// =====================
const COLORS = [
    { hex: '#ffffff', name: 'Default',   none: true  },
    { hex: '#faafa8', name: 'Flamingo'               },
    { hex: '#f39f76', name: 'Tangerine'              },
    { hex: '#fff8b8', name: 'Banana'                 },
    { hex: '#e2f6d3', name: 'Sage'                   },
    { hex: '#b4ddd3', name: 'Basil'                  },
    { hex: '#d4e4ed', name: 'Peacock'                },
    { hex: '#aeccdc', name: 'Blueberry'              },
    { hex: '#d3bfdb', name: 'Lavender'               },
    { hex: '#f6e2dd', name: 'Grape'                  },
];

// Inject color picker palette ke setiap note (owner only)
function buildColorPickers() {
    document.querySelectorAll('.note').forEach(noteEl => {
        const noteId   = noteEl.dataset.id;
        const curColor = (noteEl.dataset.color || '#ffffff').toLowerCase();
        const toolbar  = noteEl.querySelector('.toolbar');
        if (!toolbar) return;
        if (toolbar.querySelector('.cp-trigger')) return; // sudah ada

        // Trigger button
        const triggerBtn = document.createElement('button');
        triggerBtn.type = 'button';
        triggerBtn.className = 'btn btn-light btn-sm p-1 rounded-circle cp-trigger';
        triggerBtn.title = 'Ubah warna';
        triggerBtn.style.cssText = 'width:28px;height:28px;display:flex;align-items:center;justify-content:center;';
        triggerBtn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/>
            <circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/>
            <circle cx="8.5"  cy="7.5"  r=".5" fill="currentColor"/>
            <circle cx="6.5"  cy="12.5" r=".5" fill="currentColor"/>
            <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>
        </svg>`;

        // Palette popup
        const wrap = document.createElement('div');
        wrap.className = 'color-picker-wrap';

        const palette = document.createElement('div');
        palette.className = 'cp-palette';
        palette.innerHTML = `<div class="cp-palette-title">Warna Latar</div><div class="cp-grid"></div>`;

        const grid = palette.querySelector('.cp-grid');
        COLORS.forEach(c => {
            const sw = document.createElement('button');
            sw.type = 'button';
            sw.className = 'cp-swatch' + (c.none ? ' cp-swatch-none' : '');
            sw.title = c.name;
            sw.dataset.color = c.hex;
            if (!c.none) sw.style.background = c.hex;
            if (c.none) sw.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24"><line x1="3" y1="3" x2="21" y2="21" stroke="#bbb" stroke-width="2.5" stroke-linecap="round"/></svg>`;
            if (c.hex.toLowerCase() === curColor) sw.classList.add('active');

            sw.addEventListener('click', e => {
                e.stopPropagation();
                changeNoteColor(noteEl, noteId, c.hex, palette);
            });
            grid.appendChild(sw);
        });

        wrap.appendChild(triggerBtn);
        wrap.appendChild(palette);
        toolbar.appendChild(wrap);

        // Toggle palette on trigger click
        triggerBtn.addEventListener('click', e => {
            e.stopPropagation();
            const isOpen = palette.classList.contains('open');
            closeAllPalettes();
            if (!isOpen) palette.classList.add('open');
        });
    });
}

function closeAllPalettes() {
    document.querySelectorAll('.cp-palette.open').forEach(p => p.classList.remove('open'));
}

function changeNoteColor(noteEl, noteId, color, palette) {
    const params = new URLSearchParams();
    params.append('color', color);
    params.append(csrfName, csrfToken);

    fetch(`${BASE_URL}erp/notes/color/${noteId}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: params.toString()
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'ok') {
            // Update warna note secara langsung tanpa reload
            noteEl.style.background = color;
            noteEl.dataset.color = color;
            // Update active swatch
            palette.querySelectorAll('.cp-swatch').forEach(sw => {
                sw.classList.toggle('active', sw.dataset.color.toLowerCase() === color.toLowerCase());
            });
            closeAllPalettes();
        }
    })
    .catch(err => console.error('Color error:', err));
}

// Tutup palette kalau klik di luar
document.addEventListener('click', e => {
    if (!e.target.closest('.color-picker-wrap')) closeAllPalettes();
});

// Build saat load
buildColorPickers();
feather.replace(); // refresh feather icons setelah inject

</script>