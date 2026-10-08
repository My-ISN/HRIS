<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

/**
 * @var array<int, array{date: string, filename: string, exists: bool, size: int}> $logs
 * @var string $selected_date
 * @var string $log_content
 */
$logs = $logs ?? [];
$selected_date = $selected_date ?? date('Y-m-d');
$log_content = $log_content ?? '';

// Helper untuk format ukuran file
if (!function_exists('format_bytes')) {
    /**
     * @param int|float $bytes
     * @param int $precision
     * @return string
     */
    function format_bytes($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
?>

<style>
/* CSS Styling Premium & Clean */
.log-sidebar-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 1px 4px rgba(0,0,0,.06);
    background: #fff;
}
.log-date-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 12px;
    border-radius: 10px;
    margin-bottom: 8px;
    transition: all 0.2s ease-in-out;
    text-decoration: none !important;
    color: #4e5d78;
    border: 1.5px solid #f1f5f9;
    background-color: #fff;
}
.log-date-item:hover {
    background-color: #f8fafc;
    border-color: #e2e8f0;
    transform: translateY(-1px);
}
.log-date-item.active {
    background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
    color: #ffffff;
    border-color: #4f46e5;
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
}
.log-icon-wrapper {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #f1f5f9;
    color: #64748b;
    font-size: 14px;
    margin-right: 10px;
    transition: all 0.2s ease;
}
.log-date-item.active .log-icon-wrapper {
    background-color: rgba(255, 255, 255, 0.18);
    color: #ffffff;
}
.log-date-content {
    display: flex;
    flex-direction: column;
}
.log-date-title {
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    line-height: 1.3;
}
.log-date-item.active .log-date-title {
    color: #ffffff;
}
.log-date-subtitle {
    font-size: 11px;
    color: #64748b;
    margin-top: 2px;
    line-height: 1.2;
}
.log-date-item.active .log-date-subtitle {
    color: rgba(255, 255, 255, 0.75);
}
.badge-size {
    background-color: #f1f5f9;
    color: #475569;
    font-size: 11px;
    font-weight: 600;
    border: 1px solid #e2e8f0;
}
.badge-empty {
    background-color: #f1f5f9;
    color: #94a3b8;
    font-size: 11px;
    font-weight: 600;
    border: 1px solid #e2e8f0;
}
.log-date-item.active .badge-size,
.log-date-item.active .badge-empty {
    background-color: rgba(255, 255, 255, 0.2) !important;
    color: #ffffff !important;
    border-color: transparent !important;
}

/* Log Content Box Styling */
.log-pre-viewer {
    margin: 0;
    font-family: 'Consolas', 'Courier New', Courier, monospace;
    font-size: 13px;
    color: #334155;
    max-height: 550px;
    overflow-y: auto;
    white-space: pre-wrap;
    word-break: break-all;
    line-height: 1.6;
}

/* Scrollbar Custom (Light Slate Theme) */
.log-pre-viewer::-webkit-scrollbar {
    width: 6px;
}
.log-pre-viewer::-webkit-scrollbar-track {
    background: #f8fafc;
}
.log-pre-viewer::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}
.log-pre-viewer::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
</style>

<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        <?= lang('Telemetry.title_system_logs') ?>
      </h4>
    </div>
  </div>
</div>

<div class="row">
    <!-- Sidebar Tanggal Log -->
    <div class="col-lg-3 col-md-4">
        <div class="card log-sidebar-card mb-3">
            <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-calendar mr-2 text-primary"></i><?= lang('Telemetry.list_dates') ?></h5>
            </div>
            <div class="card-body p-3">
                <?php foreach ($logs as $log): ?>
                    <?php 
                    $isActive = ($selected_date === $log['date']) ? 'active' : ''; 
                    $timestamp = strtotime($log['date']);
                    
                    $dayEnglish = date('l', $timestamp);
                    $dayTransKey = 'Telemetry.day_' . strtolower($dayEnglish);
                    $dayLabel = lang($dayTransKey);
                    
                    $monthEnglish = date('M', $timestamp);
                    $monthTransKey = 'Telemetry.month_' . strtolower($monthEnglish);
                    $monthLabel = lang($monthTransKey);
                    
                    $dateTitle = date('d', $timestamp) . ' ' . $monthLabel . ' ' . date('Y', $timestamp);
                    
                    // Relative subtitle
                    if ($log['date'] === date('Y-m-d')) {
                        $dateSubtitle = lang('Telemetry.today');
                    } elseif ($log['date'] === date('Y-m-d', strtotime('-1 day'))) {
                        $dateSubtitle = lang('Telemetry.yesterday');
                    } else {
                        $dateSubtitle = $dayLabel;
                    }
                    ?>
                    <a href="?date=<?= $log['date']; ?>" class="log-date-item <?= $isActive; ?>">
                        <div class="d-flex align-items-center">
                            <div class="log-icon-wrapper">
                                <i class="feather icon-file-text"></i>
                            </div>
                            <div class="log-date-content">
                                <span class="log-date-title"><?= $dateTitle; ?></span>
                                <span class="log-date-subtitle"><?= $dateSubtitle; ?></span>
                            </div>
                        </div>
                        <?php if ($log['exists'] && $log['size'] > 0): ?>
                            <span class="badge badge-size px-2 py-1 rounded-pill">
                                <?= format_bytes($log['size']); ?>
                            </span>
                        <?php else: ?>
                            <span class="badge badge-empty px-2 py-1 rounded-pill"><?= lang('Telemetry.empty') ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Viewer Konten Log -->
    <div class="col-lg-9 col-md-8">
        <!-- Filter & Action Bar Card -->
        <div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
            <div class="card-body py-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 15px;">
                <!-- Search bar style matches bugs_list.php -->
                <div class="d-flex align-items-center" style="flex: 1; min-width: 220px; margin-right: 10px;">
                    <input type="text" id="logSearch" placeholder="<?= lang('Telemetry.search_keyword') ?>" style="padding: 8px 14px; border: 1.5px solid #e2e8f0; border-radius: 8px; font-size: 13px; outline: none; width: 100%;" />
                </div>

                <!-- Controls & Actions -->
                <div class="d-flex align-items-center flex-wrap text-right" style="gap: 10px;">
                    <!-- Live Refresh Checkbox Switch -->
                    <div class="custom-control custom-switch text-left" style="margin-right: 15px; padding-top: 4px;">
                        <input type="checkbox" class="custom-control-input" id="autoRefreshToggle" style="cursor: pointer;">
                        <label class="custom-control-label text-muted" for="autoRefreshToggle" style="font-size: 13px; cursor: pointer; user-select: none;"><?= lang('Telemetry.live_update') ?></label>
                    </div>

                    <!-- Tombol Clear Log -->
                    <button type="button" id="btnClearLog" class="btn btn-outline-danger btn-sm" style="border-radius:8px; font-weight:600; height:34px; padding: 0 12px; display:inline-flex; align-items:center; justify-content:center; margin-right: 5px;">
                        <i class="feather icon-trash-2 mr-1" style="width:14px;height:14px;"></i> <?= lang('Telemetry.clear_log') ?>
                    </button>

                    <!-- Tombol Copy Log -->
                    <button type="button" id="btnCopyLog" class="btn btn-outline-secondary btn-sm" style="border-radius:8px; font-weight:600; height:34px; padding: 0 12px; display:inline-flex; align-items:center; justify-content:center; margin-right: 5px;" title="Copy seluruh isi log ke clipboard">
                        <i class="feather icon-copy mr-1" style="width:14px;height:14px;"></i> Copy
                    </button>

                    <!-- Tombol Unduh File -->
                    <a href="?date=<?= $selected_date; ?>&download=1" class="btn btn-primary btn-sm" style="border-radius:8px; font-weight:600; height:34px; padding: 0 12px; display:inline-flex; align-items:center; justify-content:center;">
                        <i class="feather icon-download mr-1" style="width:14px;height:14px;"></i> <?= lang('Telemetry.download') ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Content Card -->
        <div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid #f1f5f9;">
                <h5 class="m-0 font-weight-bold" style="color: #2e3a59;">
                    <i class="feather icon-file-text mr-2 text-primary"></i>log-<?= $selected_date; ?>.log
                </h5>
                <button type="button" id="btnCopyLogHeader" class="btn btn-sm btn-outline-secondary" style="border-radius:6px; font-weight:500; padding: 4px 10px; display:inline-flex; align-items:center;" title="Copy seluruh isi log">
                    <i class="feather icon-copy mr-1" style="width:13px;height:13px;"></i> Copy Log
                </button>
            </div>
            <div class="card-body p-3">
                <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; overflow: hidden;">
                    <textarea id="rawLogStore" style="display:none;"><?= htmlspecialchars($log_content, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    <pre class="log-pre-viewer" id="logContent"></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('logSearch');
    const logContent = document.getElementById('logContent');
    const autoRefreshToggle = document.getElementById('autoRefreshToggle');
    const btnClearLog = document.getElementById('btnClearLog');
    
    const selectedDate = "<?= $selected_date; ?>";
    let refreshInterval = null;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Helper untuk mewarnai baris log secara premium
    function colorizeLine(line, query = '') {
        const cleanLine = line.trim();
        let escaped = escapeHtml(line);
        
        // Highlight query pencarian
        if (query) {
            const escapedQuery = query.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&');
            const regex = new RegExp(`(${escapedQuery})`, 'gi');
            escaped = escaped.replace(regex, '<mark style="background-color: #facc15; color: #000000; padding: 0 2px; border-radius: 2px;">$1</mark>');
        }

        if (cleanLine.startsWith('CRITICAL') || cleanLine.startsWith('ERROR')) {
            return `<span style="color: #ef4444; font-weight: bold; background-color: #fee2e2; padding: 1px 4px; border-radius: 4px;">${escaped}</span>`;
        } else if (cleanLine.startsWith('WARNING')) {
            return `<span style="color: #d97706; font-weight: bold; background-color: #fef3c7; padding: 1px 4px; border-radius: 4px;">${escaped}</span>`;
        } else if (cleanLine.startsWith('INFO')) {
            return `<span style="color: #2563eb; font-weight: bold; background-color: #dbeafe; padding: 1px 4px; border-radius: 4px;">${escaped}</span>`;
        } else if (cleanLine.startsWith('DEBUG')) {
            return `<span style="color: #16a34a; font-weight: bold; background-color: #dcfce7; padding: 1px 4px; border-radius: 4px;">${escaped}</span>`;
        } else if (cleanLine.startsWith('#')) {
            return `<span style="color: #64748b; font-size: 12.5px;">${escaped}</span>`;
        }
        return escaped;
    }

    // Mengambil konten text asli dari textarea terisolasi aman
    const rawStoreEl = document.getElementById('rawLogStore');
    let rawContent = rawStoreEl ? rawStoreEl.value : '';
    let rawLines = rawContent.split('\n');

    // Fungsi render konten log
    function renderLogs() {
        const query = searchInput.value.toLowerCase().trim();
        const filteredLines = [];

        for (let i = 0; i < rawLines.length; i++) {
            const line = rawLines[i];
            if (!query || line.toLowerCase().includes(query)) {
                filteredLines.push(colorizeLine(line, query));
            }
        }

        if (filteredLines.length === 0) {
            logContent.innerHTML = '<span style="color: #64748b; font-style: italic;"><?= lang('Telemetry.no_matching_logs') ?></span>';
        } else {
            logContent.innerHTML = filteredLines.join('\n');
        }

        // Scroll ke bawah secara otomatis jika sedang tidak melakukan pencarian
        if (!query) {
            logContent.scrollTop = logContent.scrollHeight;
        }
    }

    // Render data awal
    renderLogs();

    // Event filter pencarian
    searchInput.addEventListener('input', renderLogs);

    // Dynamic ajax polling untuk live refresh
    function fetchLogsUpdate() {
        $.ajax({
            url: "<?= site_url('erp/bugs/fetch_log_content'); ?>",
            type: "GET",
            data: { date: selectedDate },
            dataType: "json",
            success: function(response) {
                if (response.content !== undefined) {
                    rawContent = response.content;
                    rawLines = rawContent.split('\n');
                    renderLogs();
 
                    // Update badge di sidebar kiri
                    const activeItemBadge = document.querySelector('.log-date-item.active .badge');
                    if (activeItemBadge) {
                        activeItemBadge.textContent = response.size_formatted;
                        if (response.size === 0) {
                            activeItemBadge.className = 'badge badge-empty px-2 py-1 rounded-pill';
                            activeItemBadge.textContent = '<?= lang('Telemetry.empty') ?>';
                        } else {
                            activeItemBadge.className = 'badge badge-size px-2 py-1 rounded-pill';
                        }
                    }
                }
            }
        });
    }

    // Live update toggle switch
    autoRefreshToggle.addEventListener('change', function() {
        if (this.checked) {
            fetchLogsUpdate();
            refreshInterval = setInterval(fetchLogsUpdate, 3000); // 3 detik sekali
        } else {
            clearInterval(refreshInterval);
        }
    });

    // Clear log via AJAX
    btnClearLog.addEventListener('click', function() {
        if (confirm("<?= lang('Telemetry.confirm_clear_log', ['']) ?>".replace('{0}', selectedDate))) {
            const btn = this;
            btn.disabled = true;
            btn.innerHTML = '<i class="feather icon-loader mr-1"></i> <?= lang('Telemetry.clearing') ?>';

            $.ajax({
                url: "<?= site_url('erp/bugs/clear_log'); ?>",
                type: "POST",
                data: {
                    date: selectedDate,
                    <?= csrf_token(); ?>: '<?= csrf_hash(); ?>'
                },
                dataType: "json",
                success: function(response) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="feather icon-trash-2 mr-1"></i> <?= lang('Telemetry.clear_log') ?>';

                    if (response.success) {
                        toastr.success("<?= lang('Telemetry.clear_success') ?>");
                        rawLines = ['<?= lang('Telemetry.no_log_for_date') ?>'];
                        renderLogs();

                        // update badge di sidebar
                        const activeItemBadge = document.querySelector('.log-date-item.active .badge');
                        if (activeItemBadge) {
                            activeItemBadge.className = 'badge badge-empty px-2 py-1 rounded-pill';
                            activeItemBadge.textContent = '<?= lang('Telemetry.empty') ?>';
                        }
                    } else {
                        toastr.error(response.error || "<?= lang('Telemetry.clear_failed') ?>");
                    }
                },
                error: function() {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="feather icon-trash-2 mr-1"></i> <?= lang('Telemetry.clear_log') ?>';
                    toastr.error("<?= lang('Telemetry.server_error') ?>");
                }
            });
        }
    });

    // Copy Log to Clipboard Feature
    function copyLogToClipboard(btn) {
        const textToCopy = rawContent || '';
        if (!textToCopy.trim()) {
            if (typeof toastr !== 'undefined') toastr.warning("Isi log kosong!");
            return;
        }

        function setCopiedState() {
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="feather icon-check mr-1" style="color:#22c55e;"></i> Copied!';
            btn.classList.remove('btn-outline-secondary');
            btn.classList.add('btn-outline-success');
            if (typeof toastr !== 'undefined') toastr.success("Seluruh isi log berhasil disalin ke clipboard!");
            setTimeout(function() {
                btn.innerHTML = originalHtml;
                btn.classList.remove('btn-outline-success');
                btn.classList.add('btn-outline-secondary');
            }, 2000);
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(textToCopy).then(setCopiedState).catch(function() {
                fallbackCopy(textToCopy, setCopiedState);
            });
        } else {
            fallbackCopy(textToCopy, setCopiedState);
        }
    }

    function fallbackCopy(text, callback) {
        const textArea = document.createElement("textarea");
        textArea.value = text;
        textArea.style.position = "fixed";
        textArea.style.left = "-999999px";
        textArea.style.top = "-999999px";
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            callback();
        } catch (err) {
            if (typeof toastr !== 'undefined') toastr.error("Gagal menyalin log");
        }
        document.body.removeChild(textArea);
    }

    const btnCopyLog = document.getElementById('btnCopyLog');
    if (btnCopyLog) {
        btnCopyLog.addEventListener('click', function() { copyLogToClipboard(this); });
    }
    const btnCopyLogHeader = document.getElementById('btnCopyLogHeader');
    if (btnCopyLogHeader) {
        btnCopyLogHeader.addEventListener('click', function() { copyLogToClipboard(this); });
    }
});
</script>
