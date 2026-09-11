<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$user_photo = ($user_info && !empty($user_info['profile_photo'])) 
    ? base_url() . '/uploads/users/thumb/' . $user_info['profile_photo'] 
    : base_url() . '/uploads/users/default_avatar.jpg';
$user_full_name = ($user_info) ? $user_info['first_name'] . ' ' . $user_info['last_name'] : 'Saya';
?>

<style>
/* Stat Cards Styles (Persis seperti views/erp/bugs/bugs_list.php) */
.exp-stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 16px 20px;
    box-shadow: 0 1px 5px rgba(0,0,0,.07);
    border: none;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.exp-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,.1);
}
.exp-stat-label { font-size: 11px; color: #8492a6; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; }
.exp-stat-value { font-size: 24px; font-weight: 700; margin-top: 4px; line-height: 1.2; }
.exp-stat-sub   { font-size: 11px; color: #8492a6; margin-top: 2px; }

/* Search bar (Persis seperti views/erp/bugs/bugs_list.php) */
.budget-searchbar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
.budget-searchbar input { flex: 1; min-width: 180px; padding: 8px 14px; border: 1.5px solid #e2e8f0; border-radius: 8px; font-size: 13px; outline: none; transition: border-color 0.15s ease; }
.budget-searchbar input:focus { border-color: #6366f1; }

/* Kanban Board Styles (Persis seperti views/erp/bugs) */
.kanban-cards-container {
    min-height: 480px;
    background: #f8f9fa;
    border-bottom-left-radius: 8px;
    border-bottom-right-radius: 8px;
}
.reminder-kanban-card {
    border: 1px solid rgba(0,0,0,.08) !important;
    border-radius: 6px;
    box-shadow: 0 1px 3px rgba(0,0,0,.02);
    background: #ffffff;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.reminder-kanban-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0,0,0,.08) !important;
}

/* Quick Date Chips */
.date-chip-btn {
    border: 1px dashed #cbd5e1;
    background: #f8fafc;
    color: #475569;
    font-size: 12px;
    padding: 4px 12px;
    border-radius: 16px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.date-chip-btn:hover {
    background: #ede9fe;
    color: #6366f1;
    border-color: #6366f1;
}

.rem-checkbox {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: #6366f1;
    flex-shrink: 0;
}
.rem-title-done {
    text-decoration: line-through;
    color: #94a3b8 !important;
}

.voice-btn-pulse {
    animation: pulse-red 1.5s infinite;
}
@keyframes pulse-red {
    0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.6); }
    70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
    100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}
</style>

<!-- Top Title Bar (Persis seperti views/erp/bugs) -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Pengingat (Reminders)
      </h4>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;" onclick="resetReminderForm();">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Tambah Pengingat
      </a>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards (Persis seperti views/erp/bugs) -->
<div class="row mb-3">
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Pengingat</div>
            <div class="exp-stat-value text-primary" id="stat-total">0</div>
            <div class="exp-stat-sub">Semua jadwal tersimpan</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Hari Ini</div>
            <div class="exp-stat-value" style="color: #ffa940;" id="stat-today">0</div>
            <div class="exp-stat-sub">Jadwal hari ini</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Mendatang</div>
            <div class="exp-stat-value" style="color: #1890ff;" id="stat-upcoming">0</div>
            <div class="exp-stat-sub">Jadwal ke depan</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Terlewat</div>
            <div class="exp-stat-value" style="color: #ea3838;" id="stat-overdue">0</div>
            <div class="exp-stat-sub">Melewati tanggal</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Selesai</div>
            <div class="exp-stat-value" style="color: #52c41a;" id="stat-completed">0</div>
            <div class="exp-stat-sub">Telah dikerjakan</div>
        </div>
    </div>
</div>

<!-- Inline Add/Edit Form Collapsible (Persis seperti views/erp/bugs) -->
<div id="accordion">
    <div id="add_form" class="collapse add-form" data-parent="#accordion">
        <div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06);">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
                <h5 class="m-0 font-weight-bold" id="form_header_title" style="color: #2e3a59;">
                    <i class="feather icon-clock mr-2 text-primary"></i><span id="form_title_text">Tambah Pengingat Baru</span>
                </h5>
                <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0" onclick="resetReminderForm();">
                    <i class="feather icon-minus mr-1"></i> <?php echo lang('Main.xin_hide');?>
                </a>
            </div>

            <form id="reminder_form" onsubmit="saveReminderForm(event)">
                <input type="hidden" name="reminder_id" id="form_reminder_id" value="">
                
                <div class="card-body">
                    <div class="row">
                        <!-- Nama Pengingat -->
                        <div class="col-md-6 mb-3">
                            <div class="form-group mb-0">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label for="form_title" class="font-weight-bold mb-0" style="font-size: 90%; color: #4e5d78;">
                                        Nama Pengingat <span class="text-danger">*</span>
                                    </label>
                                    <button type="button" id="voiceMicBtn" class="btn btn-sm btn-outline-danger px-2 py-0" style="border-radius: 14px; font-size: 11px; height: 24px;" onclick="toggleVoiceInput()">
                                        <i class="feather icon-mic"></i> <span id="voiceMicLabel">Dikte Suara</span>
                                    </button>
                                </div>
                                <input class="form-control" placeholder="Contoh: Hubungi klien jam 2 siang..." name="title" id="form_title" type="text" required style="border-radius: 8px;">
                                <small id="voiceListeningHint" class="text-danger font-weight-bold mt-1" style="display: none; font-size: 11px;">
                                    🔴 Mendengarkan suara Anda... Silakan berbicara.
                                </small>
                            </div>
                        </div>

                        <!-- Tanggal Pengingat -->
                        <div class="col-md-3 mb-3">
                            <div class="form-group mb-0">
                                <label for="form_reminder_date" class="font-weight-bold mb-1" style="font-size: 90%; color: #4e5d78;">
                                    Tanggal Pengingat <span class="text-danger">*</span>
                                </label>
                                <input class="form-control" name="reminder_date" id="form_reminder_date" type="date" required style="border-radius: 8px;">
                            </div>
                        </div>

                        <!-- Jam Pengingat -->
                        <div class="col-md-3 mb-3">
                            <div class="form-group mb-0">
                                <label for="form_reminder_time" class="font-weight-bold mb-1" style="font-size: 90%; color: #4e5d78;">
                                    Jam (WIB)
                                </label>
                                <input class="form-control" name="reminder_time" id="form_reminder_time" type="time" style="border-radius: 8px;">
                            </div>
                        </div>

                        <!-- URL / Link Zoom atau Meeting -->
                        <div class="col-md-12 mb-3">
                            <div class="form-group mb-0">
                                <label for="form_zoom_url" class="font-weight-bold mb-1" style="font-size: 90%; color: #4e5d78;">
                                    <i class="feather icon-video mr-1 text-primary"></i> Link Zoom / Meeting URL <small class="text-muted font-weight-normal">(Opsional: Zoom, Google Meet, Microsoft Teams, link web, dll)</small>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-white" style="border-radius: 8px 0 0 8px; border-right: none; color: #6366f1;">
                                            <i class="feather icon-link"></i>
                                        </span>
                                    </div>
                                    <input class="form-control" placeholder="https://zoom.us/j/... atau https://meet.google.com/..." name="zoom_url" id="form_zoom_url" type="url" style="border-radius: 0 8px 8px 0; border-left: none;">
                                </div>
                            </div>
                        </div>

                        <!-- Pilihan Cepat Tanggal -->
                        <div class="col-12">
                            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                <span class="text-muted small mr-1 font-weight-bold">Pilihan cepat:</span>
                                <button type="button" class="date-chip-btn" onclick="setQuickDate(0)">Hari Ini</button>
                                <button type="button" class="date-chip-btn" onclick="setQuickDate(1)">Besok</button>
                                <button type="button" class="date-chip-btn" onclick="setQuickDate(2)">Lusa</button>
                                <button type="button" class="date-chip-btn" onclick="setQuickDate(7)">Minggu Depan</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
                    <button type="button" class="btn btn-light mr-1" data-toggle="collapse" href="#add_form" aria-expanded="false" onclick="resetReminderForm();">
                        <?php echo lang('Main.xin_reset');?>
                    </button>
                    <button type="submit" class="btn btn-primary" id="form_submit_btn">
                        <i class="feather icon-check mr-1"></i> <span id="form_submit_text"><?php echo lang('Main.xin_save');?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Filter & Search Bar (Persis seperti views/erp/bugs) -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div class="budget-searchbar flex-grow-1">
        <input type="text" id="search_reminders" placeholder="Cari pengingat..." onkeyup="if(event.which===13) fetchReminders();" />
        <button class="btn btn-primary btn-sm" id="btn_search_board" style="border-radius:8px;" onclick="fetchReminders()">
          <i data-feather="search" style="width:13px;height:13px;margin-right:4px;"></i>Search
        </button>
        <button class="btn btn-light-secondary btn-sm" id="btn_clear_search" style="border-radius:8px;" onclick="resetSearch()">
          <i data-feather="rotate-ccw" style="width:13px;height:13px;margin-right:4px;"></i>Reset
        </button>
        <div style="width:180px;">
          <select id="filter_status" class="form-control" style="border-radius:8px;font-size:13px;" onchange="fetchReminders()">
            <option value="all">Semua Status</option>
            <option value="today">Hari Ini</option>
            <option value="upcoming">Mendatang</option>
            <option value="overdue">Terlewat</option>
            <option value="completed">Selesai</option>
          </select>
        </div>
      </div>
      <div class="btn-group ml-auto" role="group">
        <button type="button" class="btn btn-sm btn-outline-primary active" id="btn_view_kanban" onclick="switchViewMode('kanban')" style="border-radius: 6px 0 0 6px; font-weight: 500;">
          <i class="feather icon-grid mr-1"></i> Kanban
        </button>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btn_view_table" onclick="switchViewMode('table')" style="border-radius: 0 6px 6px 0; font-weight: 500;">
          <i class="feather icon-list mr-1"></i> Tabel
        </button>
      </div>
    </div>
  </div>
</div>

<!-- KANBAN BOARD CONTAINER (Tampilan Utama Persis views/erp/bugs) -->
<div id="kanban_board_container">
    <div class="text-center py-5">
        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
            <span class="sr-only">Loading...</span>
        </div>
        <p class="text-muted mt-2">Memuat Kanban Pengingat...</p>
    </div>
</div>

<!-- TABLE CONTAINER (Tampilan Tabel Alternatif Persis bug_status_list.php) -->
<div id="table_view_container" style="display:none;">
    <div class="card" style="border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,.04); border:none;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
            <h5 class="m-0 font-weight-bold" style="color: #2e3a59;">
                <i class="feather icon-calendar mr-2 text-primary"></i>Daftar Pengingat Saya
            </h5>
            <span class="badge badge-light-primary px-2 py-1 font-weight-bold" id="badge_table_count" style="font-size: 11px;">
                0 Pengingat
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover rem-table mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th width="48" class="text-center">Status</th>
                            <th>Nama Pengingat</th>
                            <th width="200">Tanggal Pengingat</th>
                            <th width="120">Waktu (WIB)</th>
                            <th width="130">Kategori</th>
                            <th width="110" class="text-center"><?php echo lang('Main.xin_action');?></th>
                        </tr>
                    </thead>
                    <tbody id="reminders_tbody">
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="fas fa-spinner fa-spin mr-1"></i> Memuat data pengingat...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    let allReminders = [];
    let currentViewMode = 'kanban';
    let currentLoggedUser = {
        name: <?= json_encode($user_full_name) ?>,
        photo: <?= json_encode($user_photo) ?>
    };
    let speechRecognizer = null;
    let isListening = false;

    document.addEventListener("DOMContentLoaded", function() {
        initVoiceInput();
        document.getElementById('form_reminder_date').value = getFormattedDate(0);
        fetchReminders();
    });

    function getFormattedDate(offsetDays = 0) {
        const d = new Date();
        if (offsetDays !== 0) d.setDate(d.getDate() + offsetDays);
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }

    function setQuickDate(offsetDays) {
        document.getElementById('form_reminder_date').value = getFormattedDate(offsetDays);
    }

    function switchViewMode(mode) {
        currentViewMode = mode;
        const kanbanContainer = document.getElementById('kanban_board_container');
        const tableContainer = document.getElementById('table_view_container');
        const btnKanban = document.getElementById('btn_view_kanban');
        const btnTable = document.getElementById('btn_view_table');

        if (mode === 'kanban') {
            kanbanContainer.style.display = 'block';
            tableContainer.style.display = 'none';
            btnKanban.classList.add('active');
            btnTable.classList.remove('active');
            renderKanban(allReminders);
        } else {
            kanbanContainer.style.display = 'none';
            tableContainer.style.display = 'block';
            btnKanban.classList.remove('active');
            btnTable.classList.add('active');
            renderTable(allReminders);
        }
        if (window.feather) feather.replace();
    }

    function fetchReminders() {
        const filter = document.getElementById('filter_status').value;
        const search = document.getElementById('search_reminders').value.trim();
        const url = `<?= site_url('erp/reminders/get_reminders') ?>?filter=${filter}&search=${encodeURIComponent(search)}`;

        fetch(url)
            .then(r => r.json())
            .then(res => {
                if (!res.status) {
                    toastr.error(res.message || 'Gagal memuat pengingat');
                    return;
                }

                allReminders = res.data || [];
                updateStats(res.stats || {});

                if (currentViewMode === 'kanban') {
                    renderKanban(allReminders);
                } else {
                    renderTable(allReminders);
                }

                if (window.feather) feather.replace();
            })
            .catch(err => {
                console.error(err);
                document.getElementById('kanban_board_container').innerHTML = `
                    <div class="text-center py-5 text-danger">
                        <i class="feather icon-alert-circle" style="font-size:32px;"></i>
                        <p class="mt-2">Gagal terhubung ke server. Silakan muat ulang halaman.</p>
                    </div>
                `;
            });
    }

    function updateStats(stats) {
        document.getElementById('stat-total').innerText     = stats.total || 0;
        document.getElementById('stat-today').innerText     = stats.today || 0;
        document.getElementById('stat-upcoming').innerText  = stats.upcoming || 0;
        document.getElementById('stat-overdue').innerText   = stats.overdue || 0;
        document.getElementById('stat-completed').innerText = stats.completed || 0;
        document.getElementById('badge_table_count').innerText = `${allReminders.length} Pengingat`;
    }

    function resetSearch() {
        document.getElementById('search_reminders').value = '';
        document.getElementById('filter_status').value = 'all';
        fetchReminders();
    }

    /* RENDER KANBAN BOARD (Identik dengan get_kanban_board di Bugs.php) */
    function renderKanban(items) {
        const container = document.getElementById('kanban_board_container');

        // Group into 4 columns: Hari Ini, Mendatang, Terlewat, Selesai
        const columns = [
            {
                id: 'today',
                name: 'Hari Ini',
                color: '#ffa940',
                items: items.filter(i => i.status_type === 'today')
            },
            {
                id: 'upcoming',
                name: 'Mendatang',
                color: '#1890ff',
                items: items.filter(i => i.status_type === 'upcoming')
            },
            {
                id: 'overdue',
                name: 'Terlewat',
                color: '#ea3838',
                items: items.filter(i => i.status_type === 'overdue')
            },
            {
                id: 'completed',
                name: 'Selesai',
                color: '#52c41a',
                items: items.filter(i => i.status_type === 'completed')
            }
        ];

        let html = '<div class="row kanban-board-wrapper mx-0" style="padding-bottom: 15px; min-height: 550px;">';

        columns.forEach(col => {
            const count = col.items.length;
            html += `
                <div class="col-xl-3 col-lg-6 col-md-6 px-2 mb-3 kanban-column" style="min-width: 0;">
                    <div class="card h-100" style="border-top: 3px solid ${col.color}; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,.04);">
                        <div class="card-header d-flex justify-content-between align-items-center py-2 px-3 bg-white" style="border-bottom: 1px solid rgba(0,0,0,.08); border-top-left-radius: 8px; border-top-right-radius: 8px;">
                            <h6 class="m-0 font-weight-bold" style="display: flex; align-items: center; font-size: 88%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <span class="badge badge-dot mr-2" style="background-color: ${col.color}; width: 10px; height: 10px; border-radius: 50%; display: inline-block; flex-shrink: 0;"></span>
                                ${col.name}
                            </h6>
                            <span class="badge badge-secondary badge-pill" style="font-size: 80%; padding: 3px 8px;">${count}</span>
                        </div>
                        <div class="card-body p-2 kanban-cards-container">
            `;

            if (count === 0) {
                html += `<div class="text-center py-4 text-muted" style="font-size: 85%;">Tidak ada pengingat di tahap ini</div>`;
            } else {
                col.items.forEach(item => {
                    const isDone = parseInt(item.is_done) === 1;
                    const checkedAttr = isDone ? 'checked' : '';
                    const titleClass = isDone ? 'rem-title-done' : '';
                    const timeStr = item.time_formatted ? `${item.time_formatted} WIB` : 'Sepanjang hari';

                    html += `
                        <div class="card mb-2 reminder-kanban-card waves-effect" id="kanban-card-${item.reminder_id}">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="text-muted" style="font-size: 78%; font-weight: 500;">
                                        <i class="feather icon-calendar mr-1"></i>${item.date_formatted}
                                    </span>
                                    <div class="card-actions ml-2" style="z-index: 10;">
                                        <a href="javascript:void(0)" class="text-muted mr-1" onclick="editReminder(${item.reminder_id})" title="Edit">
                                            <i class="feather icon-edit" style="font-size: 12px;"></i>
                                        </a>
                                        <a href="javascript:void(0)" class="text-danger" onclick="deleteReminder(${item.reminder_id})" title="Hapus">
                                            <i class="feather icon-trash-2" style="font-size: 12px;"></i>
                                        </a>
                                    </div>
                                </div>
                                <div class="d-flex align-items-start mb-2">
                                    <input type="checkbox" class="rem-checkbox mr-2 mt-1" ${checkedAttr} onchange="toggleReminder(${item.reminder_id})" title="${isDone ? 'Tandai belum selesai' : 'Tandai selesai'}">
                                    <h6 class="card-title font-weight-bold mb-0 ${titleClass}" style="font-size: 88%; color: #2e3a59; line-height: 1.4; word-break: break-word;">
                                        ${escapeHtml(item.title)}
                                    </h6>
                                </div>
                                <div class="mb-2 d-flex flex-wrap align-items-center" style="gap: 5px;">
                                    <span class="badge badge-light-primary" style="font-size: 70%; padding: 2px 6px;">
                                        <i class="feather icon-clock mr-1"></i>${timeStr}
                                    </span>
                                    <span class="badge badge-light-secondary" style="font-size: 70%; padding: 2px 6px;">
                                        ${item.status_label}
                                    </span>
                                    ${item.zoom_url ? `
                                        <a href="${escapeHtml(item.zoom_url)}" target="_blank" rel="noopener noreferrer" class="badge badge-light-danger" style="font-size: 70%; padding: 2px 7px; text-decoration: none; display: inline-flex; align-items: center;" title="Buka Meeting: ${escapeHtml(item.zoom_url)}" onclick="event.stopPropagation();">
                                            <i class="feather icon-video mr-1"></i> Join Zoom / Link
                                        </a>
                                    ` : ''}
                                </div>
                                <hr class="my-2" style="border-top: 1px solid rgba(0,0,0,.05);">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        <img src="${item.profile_photo ? '<?= base_url() ?>/uploads/users/thumb/' + item.profile_photo : currentLoggedUser.photo}" class="img-radius border mr-2" style="width: 22px; height: 22px; border-radius: 50%;" title="${escapeHtml(item.first_name || currentLoggedUser.name)}">
                                        <span class="text-muted" style="font-size: 76%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 120px;">
                                            ${escapeHtml(item.first_name || currentLoggedUser.name)}
                                        </span>
                                    </div>
                                    <span class="badge ${item.status_badge}" style="font-size: 75%;">
                                        ${item.status_label}
                                    </span>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }

            html += `
                        </div>
                    </div>
                </div>
            `;
        });

        html += '</div>';
        container.innerHTML = html;
    }

    /* RENDER TABLE (Alternatif Tampilan Tabel) */
    function renderTable(items) {
        const tbody = document.getElementById('reminders_tbody');

        if (!items || items.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <div style="font-size: 32px; opacity: 0.5; margin-bottom: 8px;">⏰</div>
                        <div class="font-weight-bold" style="font-size: 14px;">Tidak ada pengingat</div>
                        <small>Belum ada jadwal yang cocok dengan filter saat ini.</small>
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';
        items.forEach(item => {
            const isDone = parseInt(item.is_done) === 1;
            const checkedAttr = isDone ? 'checked' : '';
            const titleClass = isDone ? 'rem-title-done' : 'font-weight-bold text-dark';
            const timeStr = item.time_formatted ? `${item.time_formatted} WIB` : '<span class="text-muted">-</span>';

            html += `
                <tr id="rem-row-${item.reminder_id}" style="${isDone ? 'background: #fbfbfc;' : ''}">
                    <td class="text-center">
                        <input type="checkbox" class="rem-checkbox" ${checkedAttr} onchange="toggleReminder(${item.reminder_id})" title="${isDone ? 'Tandai belum selesai' : 'Tandai selesai'}">
                    </td>
                    <td>
                        <div class="${titleClass}" style="font-size: 13.5px; word-break: break-word;">
                            ${escapeHtml(item.title)}
                            ${item.zoom_url ? `
                                <a href="${escapeHtml(item.zoom_url)}" target="_blank" rel="noopener noreferrer" class="badge badge-light-danger ml-1" style="font-size: 11px; padding: 2px 6px; text-decoration: none;" title="${escapeHtml(item.zoom_url)}">
                                    <i class="feather icon-video mr-1"></i>Zoom / Link
                                </a>
                            ` : ''}
                        </div>
                    </td>
                    <td>
                        <span class="text-secondary" style="font-size: 13px;">
                            <i class="feather icon-calendar mr-1 text-muted" style="width:13px;height:13px;"></i>${item.date_formatted}
                        </span>
                    </td>
                    <td>
                        <span style="font-size: 13px;">
                            ${timeStr}
                        </span>
                    </td>
                    <td>
                        <span class="badge ${item.status_badge} px-2 py-1" style="font-size: 11px; border-radius: 4px;">
                            ${item.status_label}
                        </span>
                    </td>
                    <td class="text-center">
                        <div class="btn-group" role="group">
                            ${item.zoom_url ? `
                                <a href="${escapeHtml(item.zoom_url)}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light-info p-1 px-2" title="Buka Link Zoom / Meeting">
                                    <i class="feather icon-video" style="width:14px;height:14px;"></i>
                                </a>
                            ` : ''}
                            <button type="button" class="btn btn-sm btn-light-primary p-1 px-2" title="Edit" onclick="editReminder(${item.reminder_id})">
                                <i class="feather icon-edit" style="width:14px;height:14px;"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-light-danger p-1 px-2 ml-1" title="Hapus" onclick="deleteReminder(${item.reminder_id})">
                                <i class="feather icon-trash-2" style="width:14px;height:14px;"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
    }

    /* SAVE FORM (ADD / UPDATE) */
    function saveReminderForm(e) {
        e.preventDefault();
        const reminderId = document.getElementById('form_reminder_id').value;
        const title = document.getElementById('form_title').value.trim();
        const reminderDate = document.getElementById('form_reminder_date').value;
        const reminderTime = document.getElementById('form_reminder_time').value;

        if (!title || !reminderDate) {
            toastr.error('Nama pengingat dan tanggal wajib diisi.');
            return;
        }

        const isUpdate = reminderId && parseInt(reminderId) > 0;
        const submitBtn = document.getElementById('form_submit_btn');
        submitBtn.disabled = true;

        const formData = new FormData();
        formData.append('title', title);
        formData.append('reminder_date', reminderDate);
        formData.append('reminder_time', reminderTime);
        formData.append('zoom_url', document.getElementById('form_zoom_url').value.trim());
        if (isUpdate) formData.append('reminder_id', reminderId);

        const url = isUpdate 
            ? `<?= site_url('erp/reminders/update_reminder') ?>/${reminderId}` 
            : `<?= site_url('erp/reminders/add_reminder') ?>`;

        fetch(url, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            submitBtn.disabled = false;
            if (res.status) {
                toastr.success(res.message || 'Berhasil disimpan');
                $('#add_form').collapse('hide');
                resetReminderForm();
                fetchReminders();
            } else {
                toastr.error(res.message || 'Gagal menyimpan pengingat');
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            toastr.error('Terjadi kesalahan jaringan.');
        });
    }

    function editReminder(id) {
        const item = allReminders.find(r => parseInt(r.reminder_id) === parseInt(id));
        if (!item) return;

        document.getElementById('form_reminder_id').value = item.reminder_id;
        document.getElementById('form_title').value = item.title;
        document.getElementById('form_reminder_date').value = item.reminder_date;
        document.getElementById('form_reminder_time').value = item.reminder_time ? item.reminder_time.substring(0, 5) : '';
        document.getElementById('form_zoom_url').value = item.zoom_url || '';

        document.getElementById('form_title_text').innerText = 'Edit Pengingat';
        document.getElementById('form_submit_text').innerText = 'Perbarui Pengingat';

        $('#add_form').collapse('show');
        $('html, body').animate({ scrollTop: $('#add_form').offset().top - 80 }, 300);
        document.getElementById('form_title').focus();
    }

    function resetReminderForm() {
        document.getElementById('form_reminder_id').value = '';
        document.getElementById('form_title').value = '';
        document.getElementById('form_reminder_date').value = getFormattedDate(0);
        document.getElementById('form_reminder_time').value = '';
        document.getElementById('form_zoom_url').value = '';
        document.getElementById('form_title_text').innerText = 'Tambah Pengingat Baru';
        document.getElementById('form_submit_text').innerText = '<?= lang('Main.xin_save') ?>';
    }

    /* TOGGLE STATUS SELESAI */
    function toggleReminder(id) {
        fetch(`<?= site_url('erp/reminders/toggle_reminder') ?>/${id}`, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            if (res.status) {
                toastr.info(res.message || 'Status diperbarui');
                fetchReminders();
            } else {
                toastr.error(res.message || 'Gagal memperbarui status');
            }
        })
        .catch(() => toastr.error('Gagal memperbarui status'));
    }

    /* DELETE RECORD WITH SWEETALERT (Persis seperti bugs.js) */
    function deleteReminder(id) {
        const doDelete = function() {
            fetch(`<?= site_url('erp/reminders/delete_reminder') ?>/${id}`, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(res => {
                if (res.status) {
                    toastr.success(res.message || 'Pengingat dihapus');
                    if (typeof swal !== 'undefined') {
                        swal("Terhapus!", "Pengingat berhasil dihapus.", "success");
                    }
                    fetchReminders();
                } else {
                    toastr.error(res.message || 'Gagal menghapus pengingat');
                }
            })
            .catch(() => toastr.error('Gagal menghapus'));
        };

        if (typeof swal !== 'undefined') {
            swal({
                title: "Apakah Anda yakin?",
                text: "Pengingat ini akan dihapus permanen!",
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#DD6B55",
                confirmButtonText: "Ya, hapus!",
                closeOnConfirm: false
            }, function(isConfirm) {
                if (isConfirm) doDelete();
            });
        } else {
            if (confirm("Apakah Anda yakin ingin menghapus pengingat ini?")) {
                doDelete();
            }
        }
    }

    /* VOICE DICTATION FEATURE (Web Speech API) */
    function initVoiceInput() {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            const btn = document.getElementById('voiceMicBtn');
            if (btn) btn.style.display = 'none';
            return;
        }

        speechRecognizer = new SpeechRecognition();
        speechRecognizer.lang = 'id-ID';
        speechRecognizer.continuous = false;
        speechRecognizer.interimResults = false;

        speechRecognizer.onresult = function(event) {
            const transcript = event.results[0][0].transcript;
            const inputField = document.getElementById('form_title');
            if (inputField.value.trim() !== '') {
                inputField.value += ' ' + transcript;
            } else {
                inputField.value = transcript;
            }
            toastr.success('Suara terdeteksi: "' + transcript + '"');
            stopVoiceListening();
        };

        speechRecognizer.onerror = function(event) {
            stopVoiceListening();
            if (event.error !== 'no-speech') {
                toastr.warning('Pengenalan suara gagal: ' + event.error);
            }
        };

        speechRecognizer.onend = function() {
            stopVoiceListening();
        };
    }

    function toggleVoiceInput() {
        if (!speechRecognizer) {
            toastr.warning('Browser tidak mendukung Speech Recognition.');
            return;
        }

        if (isListening) {
            speechRecognizer.stop();
            stopVoiceListening();
        } else {
            try {
                speechRecognizer.start();
                isListening = true;
                const micBtn = document.getElementById('voiceMicBtn');
                micBtn.classList.add('voice-btn-pulse', 'btn-danger');
                micBtn.classList.remove('btn-outline-danger');
                document.getElementById('voiceMicLabel').innerText = 'Mendengarkan...';
                document.getElementById('voiceListeningHint').style.display = 'block';
            } catch (err) {
                console.error(err);
            }
        }
    }

    function stopVoiceListening() {
        isListening = false;
        const micBtn = document.getElementById('voiceMicBtn');
        if (micBtn) {
            micBtn.classList.remove('voice-btn-pulse', 'btn-danger');
            micBtn.classList.add('btn-outline-danger');
            document.getElementById('voiceMicLabel').innerText = 'Dikte Suara';
        }
        const hint = document.getElementById('voiceListeningHint');
        if (hint) hint.style.display = 'none';
    }

    function escapeHtml(string) {
        if (!string) return '';
        const entityMap = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
            '/': '&#x2F;'
        };
        return String(string).replace(/[&<>"'\/]/g, function (s) {
            return entityMap[s];
        });
    }
</script>
