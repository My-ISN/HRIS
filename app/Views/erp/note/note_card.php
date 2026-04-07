<div style="background:<?= esc($note['color'] ?? '#ffffff') ?>;"
     class="note position-relative <?= !empty($note['is_pinned']) ? 'is-pinned' : '' ?>"
     data-id="<?= esc($note['note_id']) ?>"
     data-color="<?= esc($note['color'] ?? '#ffffff') ?>">

    <?php /* PIN BUTTON — top right, owner only */ ?>
    <?php if (empty($note['shared']) || $note['shared'] === false): ?>
        <button type="button"
                class="pin-btn position-absolute <?= !empty($note['is_pinned']) ? 'pinned' : '' ?>"
                style="top:6px;right:6px;z-index:2;"
                data-id="<?= esc($note['note_id']) ?>"
                title="<?= !empty($note['is_pinned']) ? 'Unpin' : 'Pin note' ?>">
            <svg viewBox="0 0 24 24"
                 fill="<?= !empty($note['is_pinned']) ? '#f9ab00' : 'none' ?>"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="17" x2="12" y2="22"></line>
                <path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"></path>
            </svg>
        </button>
    <?php endif; ?>

    <?php /* SHARED BADGE */ ?>
    <?php if (!empty($note['shared']) && $note['shared'] === true): ?>
        <span class="badge bg-info position-absolute" style="top:6px;right:6px;font-size:0.7rem;padding:0.25em 0.5em;">
            <?= lang('note.shared_by') ?> <?= esc($note['shared_by']) ?>
        </span>
    <?php endif; ?>

    <?php /* TITLE */ ?>
    <?php if (!empty($note['title'])): ?>
        <div class="note-title" style="padding-right:28px;"><?= esc($note['title']) ?></div>
    <?php endif; ?>

    <?php /* BODY */ ?>
    <div class="note-text text-break"><?= $note['text'] ?></div>

    <?php /* EDITED FOOTER */ ?>
    <?php if (!empty($note['updated_at']) && $note['updated_at'] !== $note['created_at']): ?>
        <div class="note-edited-label">
            <?php
                $editorName = !empty($note['updated_by_name']) ? $note['updated_by_name'] : 'Someone';
                echo 'Edited by ' . esc($editorName) . ' · ' . date('d M Y', strtotime($note['updated_at']));
            ?>
        </div>
    <?php endif; ?>

    <?php /* TOOLBAR */ ?>
    <div class="toolbar-container">
        <div class="toolbar">

            <!-- Delete -->
            <button type="button"
                    class="btn btn-light btn-sm p-1 toolbar-delete rounded-circle delete-note"
                    data-id="<?= esc($note['note_id']) ?>"
                    title="<?= lang('note.hapus_catatan') ?>">
                <i data-feather="trash"></i>
            </button>

            <?php if (empty($note['shared']) || $note['shared'] === false): ?>
            <!-- Share -->
            <button type="button"
                    class="btn btn-light btn-sm p-1 rounded-circle share-note"
                    data-id="<?= esc($note['note_id']) ?>"
                    title="<?= lang('note.share_catatan') ?>">
                <i data-feather="share-2"></i>
            </button>
            <?php endif; ?>

            <?php /* COLOR PICKER — JS akan inject di sini via buildColorPickers() */ ?>

        </div>
    </div>
</div>
