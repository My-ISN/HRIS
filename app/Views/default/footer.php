<?php

use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ActivityModel;

$UsersModel = new UsersModel();
$SystemModel = new SystemModel();
$ActivityModel = new ActivityModel();
// Pastikan $ci_erp_settings tersedia untuk ringtone audio
if (!isset($ci_erp_settings)) {
    $ci_erp_settings = $SystemModel->where('setting_id', 1)->first();
}

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

if ($usession) {
  $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
  if ($user_info['user_type'] == 'staff') {
    $company_id = $user_info['company_id'];
    $activities = $ActivityModel->where('company_id', $company_id)->where('staff_id', $usession['sup_user_id'])->findAll();
  } else {
    $company_id = $usession['sup_user_id'];
    $activities = $ActivityModel->where('company_id', $company_id)->findAll(1);
  }
} else {
  $user_info = null;
  $activities = [];
}
?>

<div class="modal notification-modal fade" id="notification-modal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <?= lang('Notifications'); ?>
          <br>
          <small class="text-muted">
            <?= lang('Mark all as read'); ?>
          </small>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">×</span> </button>
      </div>
      <div class="modal-body">
        <div class="tab-pane fade show active" id="pc-noti-home" role="tabpanel" aria-labelledby="pc-noti-home-tab">
          <ul class="list-unstyled task-list">
            <?php $bg_color = array('bg-success', 'bg-primary', 'bg-danger', 'bg-warning', 'bg-secondary', 'bg-info', 'bg-dark'); ?>
            <?php /*?><?php foreach($activities as $activity){ ?>
           <?php //$created_at = strtotime($activity['created_at']);?>
            <li> <i class="feather task-icon bg-success"></i>
              <p class="m-b-5"><?= set_date_format($activity['created_at']);?></p>
              <h6 class="text-muted"><span class="text-primary"><a href="#!" class="text-primary">Jeny</a></span> assigned you a task <span class="text-primary"><a href="#!" class="text-primary">Mockup Design.</a></span></h6>
            </li>
			<?php } ?><?php */ ?>
            <?= notification_data(); ?>
          </ul>
          <!--<div class="text-center"> <a href="#!" class="b-b-primary text-primary">View Friend List</a> </div>-->
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light-danger btn-sm" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php // if (site_url(uri_string()) != site_url("erp/chat")): 
?>
<!--<div class="fixed-bottom d-flex w-100" style="pointer-events: none">
  <a href="<?= "" //site_url('erp/chat') 
            ?>" class="btn btn-primary ml-auto mr-3 mb-3 d-grid place-items-center px-3">
    <i data-feather="message-circle"></i> Chat
  </a>
</div>-->
<?php // endif; 
?>

<!-- Floating Chat Button -->
<?php if ($user_info && (in_array('chat', staff_role_resource()) || in_array($user_info['user_type'], ['company', 'super_user']))) { ?>
  <style>
    #chat-toggle-btn {
      position: fixed;
      bottom: 24px;
      right: 24px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border-radius: 50%;
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: grab;
      z-index: 9999;
      box-shadow: 0 4px 20px rgba(102,126,234,0.5), 0 2px 6px rgba(0,0,0,0.2);
      font-size: 15px;
      transition: transform 0.2s cubic-bezier(.34,1.56,.64,1), box-shadow 0.2s ease;
      border: 2.5px solid rgba(255,255,255,0.25);
    }
    #chat-toggle-btn:hover {
      transform: scale(1.12) rotate(-8deg);
      box-shadow: 0 8px 28px rgba(102,126,234,0.65), 0 2px 8px rgba(0,0,0,0.2);
    }
    #chat-toggle-btn:active { transform: scale(0.96); }

    #chat-toggle-btn .badge {
      position: absolute;
      top: -4px;
      right: -4px;
      background: linear-gradient(135deg, #f093fb, #f5576c);
      color: white;
      padding: 2px 6px;
      border-radius: 10px;
      font-size: 10px;
      font-weight: 700;
      border: 2px solid white;
      box-shadow: 0 2px 6px rgba(245,87,108,0.5);
      min-width: 18px;
      text-align: center;
    }
    @keyframes pulse-ring {
      0% { transform: scale(1); opacity: 0.6; }
      100% { transform: scale(1.55); opacity: 0; }
    }
    #chat-toggle-btn.has-unread::before {
      content: "";
      position: absolute;
      inset: 0;
      border-radius: 50%;
      background: rgba(102,126,234,0.4);
      animation: pulse-ring 1.4s ease-out infinite;
    }

    #chat-box {
      position: fixed;
      bottom: 92px;
      right: 24px;
      width: 330px;
      height: 490px;
      background: #ffffff;
      border-radius: 18px;
      box-shadow: 0 20px 60px rgba(102,126,234,0.18), 0 4px 16px rgba(0,0,0,0.12);
      display: none;
      flex-direction: column;
      overflow: hidden;
      z-index: 10000;
      border: 1px solid rgba(102,126,234,0.15);
      animation: chatSlideIn 0.25s cubic-bezier(.34,1.56,.64,1);
    }
    @keyframes chatSlideIn {
      from { opacity:0; transform: translateY(16px) scale(0.96); }
      to   { opacity:1; transform: translateY(0) scale(1); }
    }
    #chat-box .chat-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 13px 16px;
      font-weight: 700;
      font-size: 14px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      letter-spacing: 0.3px;
      flex-shrink: 0;
    }
    #chat-box .chat-header span {
      cursor: pointer;
      font-size: 20px;
      opacity: 0.8;
      line-height: 1;
      transition: opacity 0.15s;
    }
    #chat-box .chat-header span:hover { opacity: 1; }

    #chat-box .chat-footer {
      padding: 10px 12px 8px;
      background: #f8f7ff;
      border-bottom: 1px solid rgba(102,126,234,0.1);
      flex-shrink: 0;
    }
    .chat-filter { padding: 8px 12px 4px; flex-shrink: 0; }
    .chat-users  { padding: 0 8px 8px; }
    #openPublicChatBtn {
      background: linear-gradient(135deg, #667eea, #764ba2) !important;
      border: none !important;
      border-radius: 10px !important;
      font-weight: 600 !important;
      letter-spacing: 0.3px;
      transition: opacity 0.15s, transform 0.15s !important;
    }
    #openPublicChatBtn:hover { opacity:0.9; transform: translateY(-1px); }

    .chat-user-mini {
      display: flex;
      align-items: center;
      margin-bottom: 2px;
      cursor: pointer;
      text-decoration: none;
      color: #333;
      padding: 7px 8px;
      border-radius: 10px;
      transition: background 0.15s;
    }
    .chat-users {
      flex: 1;
      overflow-y: auto;
      max-height: 100%;
    }
    .chat-user-mini:hover {
      background: linear-gradient(90deg, rgba(102,126,234,0.08), rgba(118,75,162,0.05));
    }
    .chat-user-mini img {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      margin-right: 10px;
      border: 2px solid rgba(102,126,234,0.2);
      object-fit: cover;
    }
    .chat-user-mini .unread-count {
      margin-left: auto;
      background: linear-gradient(135deg, #f093fb, #f5576c);
      color: white;
      padding: 2px 7px;
      font-size: 11px;
      font-weight: 700;
      border-radius: 12px;
      display: inline-block;
      min-width: 20px;
      text-align: center;
      box-shadow: 0 2px 6px rgba(245,87,108,0.3);
    }
    #chatFilter {
      border-radius: 10px !important;
      border: 1.5px solid rgba(102,126,234,0.2) !important;
      font-size: 12px !important;
    }
    #chatFilter:focus { border-color: #667eea !important; box-shadow: 0 0 0 3px rgba(102,126,234,0.1) !important; }

    .last-message {
      font-size: 12px;
      color: #888;
      margin-top: 2px;
      max-width: 200px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    /* Panel chat inline (muncul saat klik user) */
    #inline-chat-panel {
      display: none;
      flex-direction: column;
      flex: 1;
      min-height: 0;
      overflow: hidden;
    }
    #inline-chat-panel .inline-chat-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-bottom: none;
      padding: 10px 12px;
      display: flex;
      align-items: center;
      gap: 8px;
      font-weight: 700;
      font-size: 13px;
      color: white;
      flex-shrink: 0;
    }
    #inline-chat-panel .inline-chat-header button {
      background: rgba(255,255,255,0.18);
      border: none;
      cursor: pointer;
      font-size: 15px;
      color: white;
      padding: 3px 7px;
      border-radius: 7px;
      line-height: 1;
      transition: background 0.15s;
    }
    #inline-chat-panel .inline-chat-header button:hover { background: rgba(255,255,255,0.3); }
    #inline-chat-history {
      flex: 1;
      min-height: 0;
      overflow-y: auto;
      padding: 8px;
      display: flex;
      flex-direction: column-reverse;
      gap: 6px;
    }
    .inline-msg-item {
      display: flex;
      gap: 8px;
      align-items: flex-start;
    }
    .inline-msg-item img {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      flex-shrink: 0;
    }
    .inline-msg-bubble {
      background: #f1f1f1;
      border-radius: 8px;
      padding: 5px 8px;
      font-size: 12px;
      max-width: 220px;
      word-wrap: break-word;
    }
    .inline-msg-bubble.mine {
      background: #d1e8ff;
      margin-left: auto;
    }
    .inline-msg-meta {
      font-size: 10px;
      color: #999;
      margin-top: 2px;
    }
    #inline-chat-footer {
      padding: 8px;
      border-top: 1px solid #dee2e6;
      display: flex;
      gap: 6px;
      flex-shrink: 0;
    }
    #inline-chat-input {
      flex: 1;
      font-size: 12px;
      resize: none;
      border: 1.5px solid rgba(102,126,234,0.25);
      border-radius: 10px;
      padding: 7px 10px;
      min-height: 36px;
      max-height: 80px;
      outline: none;
      transition: border-color 0.15s;
    }
    #inline-chat-input:focus { border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
    #inline-chat-send {
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: white;
      border: none;
      border-radius: 10px;
      padding: 7px 12px;
      cursor: pointer;
      font-size: 15px;
      transition: opacity 0.15s, transform 0.15s;
      flex-shrink: 0;
    }
    #inline-chat-send:hover { opacity: 0.9; transform: scale(1.05); }
    #inline-chat-footer { padding: 8px 10px; border-top: 1px solid rgba(102,126,234,0.1); display:flex; gap:6px; flex-shrink:0; background:#fafafe; }
    .inline-msg-bubble { border-radius: 12px 12px 12px 3px; }
    .inline-msg-bubble.mine { border-radius: 12px 12px 3px 12px; background: linear-gradient(135deg, #667eea22, #764ba222); }
    /* list view & inline toggle */
    #chat-list-view { display: flex; flex-direction: column; flex: 1; min-height: 0; overflow: hidden; }
    .chat-users { flex: 1; min-height: 0; overflow-y: auto; }
  </style>

  <!-- ===== THEME PICKER ===== -->
  <style>
    /* ── Floating palette button (kiri bawah) ── */
    #theme-toggle-btn {
      position: fixed;
      bottom: 90px;
      left: 20px;
      width: 46px; height: 46px;
      border-radius: 50%;
      background: #fff;
      border: none;
      cursor: pointer;
      z-index: 9998;
      box-shadow: 0 4px 16px rgba(0,0,0,0.18);
      display: flex; align-items: center; justify-content: center;
      transition: transform .2s, box-shadow .2s;
    }
    #theme-toggle-btn:hover { transform: scale(1.12); box-shadow: 0 6px 22px rgba(0,0,0,0.25); }

    /* ── Panel ── */
    #theme-panel {
      position: fixed;
      bottom: 148px; left: 14px;
      background: #fff;
      border-radius: 18px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.18);
      padding: 16px 14px 14px;
      z-index: 9998;
      width: 248px;
      display: none;
      animation: tpIn .2s cubic-bezier(.4,0,.2,1);
    }
    @keyframes tpIn {
      from { opacity:0; transform:translateY(10px) scale(.97); }
      to   { opacity:1; transform:translateY(0) scale(1); }
    }
    #theme-panel .tp-title {
      font-size:11px; font-weight:700; color:#64748b;
      letter-spacing:.8px; text-transform:uppercase; margin:0 0 8px;
    }
    #theme-panel .tp-sub {
      font-size:10px; font-weight:600; color:#94a3b8; margin:8px 0 5px;
    }
    .theme-grid { display:grid; grid-template-columns:repeat(6,1fr); gap:7px; }
    .ts {
      width:30px; height:30px; border-radius:50%;
      cursor:pointer; border:3px solid transparent;
      box-shadow:0 2px 6px rgba(0,0,0,.18);
      transition:transform .15s, border-color .15s;
      position:relative;
    }
    .ts:hover { transform:scale(1.2); }
    .ts.active::after {
      content:'✓'; position:absolute; inset:0;
      display:flex; align-items:center; justify-content:center;
      font-size:12px; color:#fff; font-weight:800;
      text-shadow:0 1px 3px rgba(0,0,0,.5);
    }
    /* swatch None */
    .ts-none {
      background: conic-gradient(#e2e8f0 0deg 180deg, #94a3b8 180deg 360deg) !important;
      border: 2px solid #cbd5e1 !important;
    }
    .ts-none.active { border-color:#475569 !important; }
    .ts-none::after { color:#1e293b !important; text-shadow:none !important; }
    .tp-sep { border:none; border-top:1px solid #f1f5f9; margin:10px 0; }

    /* ── Dark mode switch ── */
    .dm-row { display:flex; align-items:center; gap:8px; }
    .dm-row span { font-size:11px; color:#64748b; flex:1; }
    .dm-switch { position:relative; width:38px; height:20px; flex-shrink:0; }
    .dm-switch input { opacity:0; width:0; height:0; position:absolute; }
    .dm-track {
      position:absolute; inset:0; background:#cbd5e1;
      border-radius:20px; cursor:pointer; transition:.25s;
    }
    .dm-track::after {
      content:''; position:absolute; left:3px; top:3px;
      width:14px; height:14px; border-radius:50%;
      background:#fff; transition:.25s;
    }
    .dm-switch input:checked ~ .dm-track { background:#6366f1; }
    .dm-switch input:checked ~ .dm-track::after { transform:translateX(18px); }

    /* ══════════════════════════════════════════
       SIDEBAR THEME — override hover/active bg
       ══════════════════════════════════════════ */
    body.xin-themed #pc-sidebar .pc-navbar .pc-item > .pc-link:hover,
    body.xin-themed #pc-sidebar .pc-navbar .pc-item.active > .pc-link,
    body.xin-themed #pc-sidebar .pc-navbar .pc-item.pc-trigger > .pc-link {
      background: var(--xin-hover) !important;
      color: #fff !important;
    }
    body.xin-themed #pc-sidebar .pc-navbar .pc-item > .pc-link:hover .pc-micon,
    body.xin-themed #pc-sidebar .pc-navbar .pc-item > .pc-link:hover .pc-mtext,
    body.xin-themed #pc-sidebar .pc-navbar .pc-item.active > .pc-link .pc-micon,
    body.xin-themed #pc-sidebar .pc-navbar .pc-item.active > .pc-link .pc-mtext,
    body.xin-themed #pc-sidebar .pc-navbar .pc-item > .pc-link:hover i,
    body.xin-themed #pc-sidebar .pc-navbar .pc-item.active > .pc-link i {
      color: #fff !important;
    }
    body.xin-themed #pc-sidebar .pc-navbar .pc-link {
      color: rgba(255,255,255,.85) !important;
    }
    body.xin-themed #pc-sidebar .pc-navbar .pc-link .pc-micon,
    body.xin-themed #pc-sidebar .pc-navbar .pc-link .pc-mtext,
    body.xin-themed #pc-sidebar .pc-navbar .pc-link i,
    body.xin-themed #pc-sidebar .pc-caption,
    body.xin-themed #pc-sidebar .navbar-brand span,
    body.xin-themed #pc-sidebar .navbar-brand h5 {
      color: rgba(255,255,255,.85) !important;
    }
    /* sub-menu area */


    /* ══════════════════════════════════════════
       HEADER THEME
       ══════════════════════════════════════════ */
    body.xin-themed .pc-header {
      background: var(--xin-header) !important;
      border-bottom: none !important;
    }
    body.xin-themed .pc-header .pc-head-link,
    body.xin-themed .pc-header .pc-head-link i,
    body.xin-themed .pc-header .pc-head-link svg,
    body.xin-themed .pc-header h6,
    body.xin-themed .pc-header span,
    body.xin-themed .pc-header a:not(.btn) { color: #fff !important; }
    body.xin-themed .pc-header .pc-head-link:hover,
    body.xin-themed .pc-header .pc-head-link:focus {
      background: var(--xin-hover) !important;
      border-radius: 8px;
    }
    body.xin-themed .pc-header .text-muted { color: rgba(255,255,255,.7) !important; }
    /* hamburger lines */
    body.xin-themed .pc-header .hamburger-inner,
    body.xin-themed .pc-header .hamburger-inner::before,
    body.xin-themed .pc-header .hamburger-inner::after { background: #fff !important; }

    /* ══════════════════════════════════════════
       DARK MODE
       ══════════════════════════════════════════ */
    body.xin-dark { background:#0f172a !important; color:#f1f5f9 !important; }
    body.xin-dark .pc-content,
    body.xin-dark .pcoded-content { background:#0f172a !important; }
    body.xin-dark .card,
    body.xin-dark .card-body,
    body.xin-dark .card-header,
    body.xin-dark .card-footer { background:#1e293b !important; border-color:#334155 !important; }
    /* semua teks putih */
    body.xin-dark h1,body.xin-dark h2,body.xin-dark h3,
    body.xin-dark h4,body.xin-dark h5,body.xin-dark h6,
    body.xin-dark p,body.xin-dark span:not(.badge):not(.custom-control-label),
    body.xin-dark label,body.xin-dark td,body.xin-dark th,
    body.xin-dark li,body.xin-dark a:not(.btn):not(.badge),
    body.xin-dark .text-muted,body.xin-dark .pc-mtext,
    body.xin-dark .breadcrumb-item,body.xin-dark small { color:#f1f5f9 !important; }
    body.xin-dark .table { color:#f1f5f9 !important; background:#1e293b !important; }
    body.xin-dark .table thead th { background:#334155 !important; color:#f1f5f9 !important; border-color:#475569 !important; }
    body.xin-dark .table td,body.xin-dark .table tr { border-color:#2d3748 !important; }
    body.xin-dark .table-striped tbody tr:nth-of-type(odd) { background:#253347 !important; }
    body.xin-dark .form-control,body.xin-dark select,
    body.xin-dark input:not([type=checkbox]):not([type=radio]),
    body.xin-dark textarea {
      background:#334155 !important; border-color:#475569 !important; color:#f1f5f9 !important;
    }
    /* Fix Task #5968: Penyesuaian modal popup agar tombol aksi (Simpan/Tutup) tidak tertutup navbar */
    .modal { z-index: 1070 !important; }
    .modal-backdrop { z-index: 1065 !important; }
    .modal-dialog { margin-top: 3.5rem !important; margin-bottom: 3.5rem !important; }
    .modal-content { max-height: calc(100vh - 7rem); display: flex; flex-direction: column; }
    .modal-body { overflow-y: auto; max-height: calc(100vh - 210px); }
    .modal-footer { position: sticky; bottom: 0; background: inherit; z-index: 10; border-top: 1px solid rgba(0,0,0,0.08); }

    body.xin-dark .modal-content { background:#1e293b !important; color:#f1f5f9 !important; }
    body.xin-dark .modal-header,body.xin-dark .modal-footer { border-color:#334155 !important; }
    body.xin-dark .dropdown-menu { background:#1e293b !important; border-color:#334155 !important; }
    body.xin-dark .dropdown-item { color:#f1f5f9 !important; }
    body.xin-dark .dropdown-item:hover { background:#334155 !important; }
    body.xin-dark .list-group-item { background:#1e293b !important; border-color:#334155 !important; color:#f1f5f9 !important; }
    body.xin-dark #chat-box { background:#1e293b !important; }
    body.xin-dark .chat-user-mini { color:#f1f5f9 !important; }
    body.xin-dark .chat-user-mini:hover { background:#334155 !important; }
    body.xin-dark .last-message { color:#94a3b8 !important; }
    body.xin-dark #theme-panel { background:#1e293b !important; }
    body.xin-dark #theme-panel .tp-title,
    body.xin-dark #theme-panel .tp-sub,
    body.xin-dark .dm-row span { color:#94a3b8 !important; }
    body.xin-dark .tp-sep { border-color:#334155 !important; }
    /* sidebar dark (non-themed) */
    body.xin-dark:not(.xin-themed) #pc-sidebar { background:#1e293b !important; }
    body.xin-dark:not(.xin-themed) #pc-sidebar .pc-link { color:#e2e8f0 !important; }
    body.xin-dark:not(.xin-themed) #pc-sidebar .pc-link:hover,
    body.xin-dark:not(.xin-themed) #pc-sidebar .pc-item.active .pc-link { background:#334155 !important; color:#fff !important; }
    /* header dark (non-themed) */
    body.xin-dark:not(.xin-themed) .pc-header { background:#1e293b !important; border-bottom:1px solid #334155 !important; }
    body.xin-dark:not(.xin-themed) .pc-header .pc-head-link { color:#e2e8f0 !important; }

    /* ── Submenu: hanya warna, JANGAN ganggu position/display/overflow ── */
    /* Background submenu */
    body.xin-themed #pc-sidebar .pc-submenu {
      background-color: var(--xin-sub) !important;
    }
    /* Teks submenu putih */
    body.xin-themed #pc-sidebar .pc-submenu .pc-link,
    body.xin-themed #pc-sidebar .pc-submenu .pc-mtext,
    body.xin-themed #pc-sidebar .pc-submenu .pc-micon,
    body.xin-themed #pc-sidebar .pc-submenu i,
    body.xin-themed #pc-sidebar .pc-submenu span:not(.pc-arrow) {
      color: rgba(255,255,255,.85) !important;
    }
    /* Hover & active di submenu */
    body.xin-themed #pc-sidebar .pc-submenu .pc-item > .pc-link:hover,
    body.xin-themed #pc-sidebar .pc-submenu .pc-item.active > .pc-link {
      background-color: var(--xin-hover) !important;
    }
    body.xin-themed #pc-sidebar .pc-submenu .pc-item > .pc-link:hover *,
    body.xin-themed #pc-sidebar .pc-submenu .pc-item.active > .pc-link * {
      color: #fff !important;
    }
  </style>

  <!-- Palette Button -->
  <button id="theme-toggle-btn" title="Tema Warna" onclick="toggleThemePanel(event)">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
      <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10c.55 0 1-.45 1-1 0-.26-.1-.5-.26-.68-.37-.41-.38-1.02 0-1.45.17-.18.26-.42.26-.67 0-.55-.45-1-1-1H10c-2.76 0-5-2.24-5-5C5 6.93 8.03 3 12 3c4.41 0 8 3.59 8 8 0 1.1-.9 2-2 2-.55 0-1 .45-1 1s.45 1 1 1c2.21 0 4-1.79 4-4 0-5.52-4.48-10-10-10z" fill="#6366f1" opacity=".2"/>
      <circle cx="8.5"  cy="9"  r="2" fill="#ef4444"/>
      <circle cx="15.5" cy="9"  r="2" fill="#f59e0b"/>
      <circle cx="12"   cy="15" r="2" fill="#22c55e"/>
      <circle cx="8.5"  cy="9"  r="1" fill="#fff" opacity=".5"/>
      <circle cx="15.5" cy="9"  r="1" fill="#fff" opacity=".5"/>
      <circle cx="12"   cy="15" r="1" fill="#fff" opacity=".5"/>
    </svg>
  </button>

  <div id="theme-panel">
    <div class="tp-title">🎨 Tema Warna</div>
    <div class="tp-sub">Gelap &amp; Terang</div>
    <div class="theme-grid" id="theme-swatches"></div>
    <hr class="tp-sep">
    <div class="tp-sub">🖥️ Warna Header</div>
    <div class="theme-grid" id="header-color-swatches" style="margin-bottom:8px;"></div>
    <hr class="tp-sep">
    <div class="dm-row">
      <span>🌙 Mode Gelap</span>
      <label class="dm-switch">
        <input type="checkbox" id="dark-mode-toggle">
        <span class="dm-track"></span>
      </label>
    </div>
  </div>

  <script>
  (function() {
    const UID = '<?= $usession["sup_user_id"] ?? "guest" ?>';
    const TK  = 'xin_theme_' + UID;
    const DK  = 'xin_dark_'  + UID;

    const THEMES = [
      { id:'none',      name:'Default',    sidebar:null,      header:null,      hover:null,      sub:null       },
      // ── Gelap ──
      { id:'maroon',    name:'Maroon',     sidebar:'#6d0c1f', header:'#8b1a2e', hover:'#a0293e', sub:'#520914'  },
      { id:'blue',      name:'Navy',       sidebar:'#1e3a8a', header:'#1d4ed8', hover:'#1e40af', sub:'#172e6e'  },
      { id:'indigo',    name:'Indigo',     sidebar:'#312e81', header:'#4f46e5', hover:'#3730a3', sub:'#272462'  },
      { id:'purple',    name:'Ungu',       sidebar:'#4c1d95', header:'#7c3aed', hover:'#5b21b6', sub:'#3b1478'  },
      { id:'green',     name:'Hijau Tua',  sidebar:'#14532d', header:'#16a34a', hover:'#166534', sub:'#0f3d22'  },
      { id:'teal',      name:'Teal',       sidebar:'#134e4a', header:'#0d9488', hover:'#115e59', sub:'#0d3d3a'  },
      { id:'slate',     name:'Slate',      sidebar:'#1e293b', header:'#334155', hover:'#283548', sub:'#1a2535'  },
      { id:'charcoal',  name:'Charcoal',   sidebar:'#1c1c2e', header:'#2d2d44', hover:'#3a3a55', sub:'#14141f'  },
      // ── Cerah ──
      { id:'sky',       name:'Biru Langit',sidebar:'#0369a1', header:'#0ea5e9', hover:'#0284c7', sub:'#025580'  },
      { id:'cyan',      name:'Cyan',       sidebar:'#0e7490', header:'#06b6d4', hover:'#0891b2', sub:'#0a5c73'  },
      { id:'lime',      name:'Hijau Lime', sidebar:'#3d6b00', header:'#65a30d', hover:'#4d7c0f', sub:'#2d5000'  },
      { id:'emerald',   name:'Emerald',    sidebar:'#065f46', header:'#10b981', hover:'#047857', sub:'#044a37'  },
      { id:'amber',     name:'Amber',      sidebar:'#92400e', header:'#f59e0b', hover:'#b45309', sub:'#78330b'  },
      { id:'orange',    name:'Oranye',     sidebar:'#7c2d12', header:'#f97316', hover:'#9a3412', sub:'#6b2710'  },
      { id:'rose',      name:'Rose',       sidebar:'#9f1239', header:'#f43f5e', hover:'#be123c', sub:'#7f0e2d'  },
      { id:'pink',      name:'Pink',       sidebar:'#831843', header:'#ec4899', hover:'#9d174d', sub:'#6b1238'  },
      { id:'violet',    name:'Violet',     sidebar:'#4c1d95', header:'#8b5cf6', hover:'#6d28d9', sub:'#3b1478'  },
    ];

    function applyTheme(t, save) {
      const sidebar = document.getElementById('pc-sidebar');
      const header  = document.querySelector('.pc-header');
      const root    = document.documentElement;

      if (t.id === 'none') {
        // Reset semua
        document.body.classList.remove('xin-themed');
        root.style.removeProperty('--xin-hover');
        root.style.removeProperty('--xin-sub');
        root.style.removeProperty('--xin-header');
        if (sidebar) { sidebar.style.removeProperty('background'); }
        if (header)  { header.style.removeProperty('background'); header.style.removeProperty('border-bottom'); }
      } else {
        document.body.classList.add('xin-themed');
        root.style.setProperty('--xin-hover',  t.hover);
        root.style.setProperty('--xin-sub',    t.sub);
        root.style.setProperty('--xin-header', t.header);
        if (sidebar) sidebar.style.background = `linear-gradient(180deg, ${t.sidebar} 0%, ${t.sidebar} 100%)`;
        if (header)  { header.style.background = t.header; header.style.borderBottom = 'none'; }
      }

      document.querySelectorAll('.ts').forEach(sw => {
        const isActive = sw.dataset.id === t.id;
        sw.classList.toggle('active', isActive);
        sw.style.borderColor = isActive ? '#1e293b' : 'transparent';
        if (sw.classList.contains('ts-none') && isActive) sw.style.borderColor = '#475569';
      });

      if (save) localStorage.setItem(TK, t.id);

      // Dynamic style untuk header & teks
      let dynStyle = document.getElementById('xin-theme-dynamic');
      if (!dynStyle) {
        dynStyle = document.createElement('style');
        dynStyle.id = 'xin-theme-dynamic';
        document.head.appendChild(dynStyle);
      }
      if (t.id === 'none') {
        dynStyle.textContent = '';
        // Matikan observer
        if (window._xinObserver) { window._xinObserver.disconnect(); window._xinObserver = null; }
        // Reset semua inline style sidebar
        document.querySelectorAll('#pc-sidebar, #pc-sidebar *').forEach(el => {
          el.style.removeProperty('background');
          el.style.removeProperty('background-color');
          el.style.removeProperty('color');
        });
      } else {
        // Header & teks via CSS (aman, tidak ada JS framework yg override)
        dynStyle.textContent = `
          /* ── Header bar ── */
          .pc-header { background: ${t.header} !important; border-bottom: none !important; }
          .pc-header .pc-head-link,
          .pc-header .pc-head-link i,
          .pc-header .pc-head-link svg,
          .pc-header .pc-head-link span,
          .pc-header .b-brand h5,
          .pc-header h6,
          .pc-header > .header-wrapper > ul > li > a,
          .pc-header > .header-wrapper span:not(.badge):not(.unread-count) { color: #fff !important; }
          .pc-header .pc-head-link:hover,
          .pc-header .pc-head-link.active:hover { background: ${t.hover} !important; border-radius: 8px; }
          .pc-header .hamburger-inner,
          .pc-header .hamburger-inner::before,
          .pc-header .hamburger-inner::after { background: #fff !important; }
          /* icon feather & svg di header */
          .pc-header [data-feather],
          .pc-header svg { stroke: #fff !important; color: #fff !important; }
          /* Apps dropdown button */
          .pc-header .mr-auto.pc-mob-drp .pc-head-link { color: #fff !important; }
          /* Apps dropdown MENU (yang muncul ke bawah) */
          .pc-header .pc-h-dropdown,
          .pc-header .dropdown-menu.pc-h-dropdown {
            background: ${t.sidebar} !important;
            border: none !important;
            box-shadow: 0 8px 24px rgba(0,0,0,0.25) !important;
          }
          .pc-header .pc-h-dropdown .dropdown-item {
            color: rgba(255,255,255,0.85) !important;
          }
          .pc-header .pc-h-dropdown .dropdown-item i,
          .pc-header .pc-h-dropdown .dropdown-item svg,
          .pc-header .pc-h-dropdown .dropdown-item span { color: rgba(255,255,255,0.85) !important; stroke: rgba(255,255,255,0.85) !important; }
          .pc-header .pc-h-dropdown .dropdown-item:hover {
            background: ${t.hover} !important;
            color: #fff !important;
          }
          .pc-header .pc-h-dropdown .dropdown-item:hover i,
          .pc-header .pc-h-dropdown .dropdown-item:hover span { color: #fff !important; }
          .pc-header .pc-h-dropdown .dropdown-divider { border-color: rgba(255,255,255,0.15) !important; }
          /* Notif / user dropdown juga */
          .pc-header .dropdown-menu:not(.pc-h-dropdown) {
            background: ${t.sidebar} !important;
            border: none !important;
          }
          .pc-header .dropdown-menu:not(.pc-h-dropdown) .dropdown-item { color: rgba(255,255,255,0.85) !important; }
          .pc-header .dropdown-menu:not(.pc-h-dropdown) .dropdown-item:hover { background: ${t.hover} !important; color: #fff !important; }
          .pc-header .dropdown-menu:not(.pc-h-dropdown) p,
          .pc-header .dropdown-menu:not(.pc-h-dropdown) span,
          .pc-header .dropdown-menu:not(.pc-h-dropdown) small { color: rgba(255,255,255,0.75) !important; }
        `;

        // Fungsi paint sidebar — set background langsung ke element
        window._xinTheme = t;
        function paintSidebar() {
          const sidebar = document.getElementById('pc-sidebar');
          if (!sidebar) return;
          // Sidebar wrapper bg
          sidebar.style.setProperty('background', t.sidebar, 'important');

          // Semua pc-link: reset ke transparan, teks putih
          sidebar.querySelectorAll('.pc-link').forEach(link => {
            const li = link.parentElement;
            const isActive = li && li.classList.contains('active');
            const isTrigger = li && li.classList.contains('pc-trigger');
            const isHover = link.matches(':hover');
            link.style.setProperty('color', 'rgba(255,255,255,0.9)', 'important');
            if (isActive || isTrigger) {
              link.style.setProperty('background-color', t.hover, 'important');
            } else {
              link.style.setProperty('background-color', 'transparent', 'important');
            }
            // icons & text putih
            link.querySelectorAll('i, svg, .pc-mtext, .pc-micon, span').forEach(el => {
              el.style.setProperty('color', 'rgba(255,255,255,0.9)', 'important');
            });
          });

          // Submenu bg
          sidebar.querySelectorAll('.pc-submenu').forEach(sub => {
            sub.style.setProperty('background-color', t.sub, 'important');
          });

          // Caption
          sidebar.querySelectorAll('.pc-caption').forEach(el => {
            el.style.setProperty('color', 'rgba(255,255,255,0.5)', 'important');
          });

          // Navbar brand
          sidebar.querySelectorAll('.navbar-brand span, .navbar-brand h5').forEach(el => {
            el.style.setProperty('color', '#fff', 'important');
          });
        }

        // Jalankan paint sekarang
        paintSidebar();

        // MutationObserver: framework pcoded set style inline → langsung override balik
        if (window._xinObserver) window._xinObserver.disconnect();
        window._xinObserver = new MutationObserver(function(mutations) {
          if (!window._xinTheme || window._xinTheme.id === 'none') return;
          let needRepaint = false;
          mutations.forEach(m => {
            if (m.type === 'attributes' && m.attributeName === 'style') {
              const el = m.target;
              // Jika ada background putih/light diset ke elemen sidebar
              const bg = el.style.backgroundColor;
              if (bg && bg !== 'transparent' && bg !== '') {
                const isWhitish = /rgb\(2[4-9]\d|rgb\(25[0-5]|#[ef][cdef]|white/.test(bg);
                if (isWhitish) needRepaint = true;
              }
            }
          });
          if (needRepaint) {
            requestAnimationFrame(paintSidebar);
          }
        });

        const sidebar = document.getElementById('pc-sidebar');
        if (sidebar) {
          window._xinObserver.observe(sidebar, {
            attributes: true,
            attributeFilter: ['style', 'class'],
            subtree: true
          });
        }

        // Juga hover event langsung di sidebar
        if (sidebar && !sidebar._xinBound) {
          sidebar._xinBound = true;
          sidebar.addEventListener('mouseover', function(e) {
            if (!window._xinTheme || window._xinTheme.id === 'none') return;
            const link = e.target.closest('.pc-link');
            if (link) {
              link.style.setProperty('background-color', window._xinTheme.hover, 'important');
              link.querySelectorAll('i,svg,.pc-mtext,.pc-micon,span').forEach(el =>
                el.style.setProperty('color','#fff','important'));
            }
          });
          sidebar.addEventListener('mouseout', function(e) {
            if (!window._xinTheme || window._xinTheme.id === 'none') return;
            const link = e.target.closest('.pc-link');
            if (link) {
              const li = link.parentElement;
              const keep = li && (li.classList.contains('active') || li.classList.contains('pc-trigger'));
              link.style.setProperty('background-color', keep ? window._xinTheme.hover : 'transparent', 'important');
            }
          });
        }
      }
    }

    function applyDark(on, save) {
      document.body.classList.toggle('xin-dark', on);
      const tog = document.getElementById('dark-mode-toggle');
      if (tog) tog.checked = on;
      if (save) localStorage.setItem(DK, on ? '1' : '0');
    }

    window.toggleThemePanel = function(e) {
      e && e.stopPropagation();
      const p = document.getElementById('theme-panel');
      p.style.display = p.style.display === 'block' ? 'none' : 'block';
    };

    document.addEventListener('click', function(e) {
      const p = document.getElementById('theme-panel');
      const b = document.getElementById('theme-toggle-btn');
      if (p && p.style.display === 'block' && b && !p.contains(e.target) && !b.contains(e.target))
        p.style.display = 'none';
    });

    window.addEventListener('DOMContentLoaded', function() {
      const grid = document.getElementById('theme-swatches');
      if (!grid) return;

      THEMES.forEach((t, idx) => {
        // separator setelah Default+Gelap (index 9 = sebelum Sky)
        if (idx === 9) {
          const sep = document.createElement('div');
          sep.style.cssText = 'grid-column:1/-1;border-top:1px solid #f1f5f9;margin:2px 0;font-size:9px;color:#94a3b8;font-weight:600;padding-top:4px;letter-spacing:.5px;';
          sep.textContent = 'WARNA CERAH';
          grid.appendChild(sep);
        }
        const sw = document.createElement('div');
        sw.className  = 'ts' + (t.id === 'none' ? ' ts-none' : '');
        sw.title      = t.name;
        sw.dataset.id = t.id;
        if (t.id !== 'none') sw.style.background = `linear-gradient(135deg, ${t.sidebar} 50%, ${t.header} 50%)`;
        sw.onclick = () => applyTheme(t, true);
        grid.appendChild(sw);
      });

      // Restore tema
      const savedId = localStorage.getItem(TK) || 'none';
      const saved   = THEMES.find(t => t.id === savedId) || THEMES[0];
      applyTheme(saved, false);

      // Restore dark mode
      if (localStorage.getItem(DK) === '1') applyDark(true, false);

      // Dark toggle
      const dmTog = document.getElementById('dark-mode-toggle');
      if (dmTog) dmTog.addEventListener('change', () => applyDark(dmTog.checked, true));

      // ── Header Color Picker ──────────────────────────────────────
      const HEADER_COLORS = [
        { id:'bg-dark',      name:'Hitam',    color:'#1e293b' },
        { id:'bg-primary',   name:'Biru',     color:'#1d4ed8' },
        { id:'bg-success',   name:'Hijau',    color:'#16a34a' },
        { id:'bg-danger',    name:'Merah',    color:'#dc2626' },
        { id:'bg-warning',   name:'Kuning',   color:'#d97706' },
        { id:'bg-info',      name:'Cyan',     color:'#0891b2' },
        { id:'bg-secondary', name:'Abu',      color:'#475569' },
        { id:'bg-purple',    name:'Ungu',     color:'#7c3aed' },
      ];
      const currentHeaderBg = '<?= $xin_com_system["header_background"] ?? "bg-dark" ?>';
      const hGrid = document.getElementById('header-color-swatches');
      if (hGrid) {
        HEADER_COLORS.forEach(hc => {
          const sw = document.createElement('div');
          sw.className = 'ts';
          sw.title = hc.name;
          sw.style.background = hc.color;
          sw.style.borderColor = currentHeaderBg === hc.id ? '#1e293b' : 'transparent';
          sw.style.borderWidth = currentHeaderBg === hc.id ? '3px' : '2px';
          sw.onclick = () => {
            // Update via AJAX ke DB
            fetch('<?= site_url("erp/update-header-color") ?>', {
              method: 'POST',
              headers: {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
              body: JSON.stringify({color: hc.id, '<?= csrf_token() ?>': '<?= csrf_hash() ?>'})
            }).then(r => r.json()).then(d => {
              if (d.success) {
                // Apply langsung tanpa reload
                const header = document.querySelector('.pc-header');
                if (header) {
                  ['bg-dark','bg-primary','bg-success','bg-danger','bg-warning','bg-info','bg-secondary'].forEach(c => header.classList.remove(c));
                  header.classList.add(hc.id);
                }
                hGrid.querySelectorAll('.ts').forEach(s => { s.style.borderColor='transparent'; s.style.borderWidth='2px'; });
                sw.style.borderColor = '#1e293b'; sw.style.borderWidth = '3px';
              }
            });
          };
          hGrid.appendChild(sw);
        });
      }
    });
  })();
  </script>
  <!-- ===== END THEME PICKER ===== -->



  <div id="chat-toggle-btn">
    💬
    <div class="badge" id="floatingTotalUnread">0</div>
  </div>


  <div id="chat-box">
    <div class="chat-header">
      Chat
      <span id="close-chat">&times;</span>
    </div>

    <div class="chat-footer">
      <div class="custom-control custom-switch">
        <input type="checkbox" class="custom-control-input" id="chatMuteToggleMini">
        <label for="chatMuteToggleMini" class="custom-control-label">Mute Chat</label>
      </div>
      <button id="openPublicChatBtn" class="btn btn-sm btn-primary w-100 mt-2">
        <i class="fas fa-comments"></i> Public Chat <span id="publicChatUnreadMini" class="badge badge-light ml-1"></span>
      </button>
    </div>

    <div id="chat-list-view">
    <div class="chat-filter">
      <input type="text" id="chatFilter" class="form-control" placeholder="Filter User...">
    </div>

    <div class="chat-users" id="chat-users">
      <?php
      // 1. Get the current user's role ID
      $current_role_id = $user_info['user_role_id'];

      // 2. Use the new Model method we created to get the filtered list!
      $users = $UsersModel->getAllowedChatUsers($usession["sup_user_id"], $current_role_id);

      // 3. Keep them sorted alphabetically by first name (like your old code did)
      if (!empty($users)) {
        array_multisort(array_column($users, 'first_name'), SORT_ASC, $users);
      }

      foreach ($users as $u) {
        $fullname = $u["first_name"] . ' ' . $u["last_name"];
        $data_name = strtolower(trim($fullname));
      ?>
        <a href="#" class="chat-user-mini" data-name="<?= $data_name ?>" data-userid="<?= $u['user_id'] ?>" data-username="<?= htmlspecialchars($fullname) ?>" id="user-<?= $u['user_id'] ?>">
          <img src="<?= base_url() ?>/uploads/users/thumb/<?= $u["profile_photo"] ?? 'no-photo.png' ?>">
          <div style="flex:1">
            <strong><?= $fullname ?></strong>
            <div class="last-message"></div>
          </div>
          <span class="unread-count"></span>
        </a>
      <?php } ?>
    </div>
    </div><!-- end chat-list-view -->

    <!-- Panel Public Chat inline -->
    <div id="public-chat-panel" style="display:none;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
      <div class="inline-chat-header">
        <button id="back-from-public" title="Kembali">&#8592;</button>
        <span style="flex:1;font-weight:bold;">💬 Public Chat</span>
      </div>
      <div id="public-chat-history" style="flex:1;min-height:0;overflow-y:auto;padding:8px;display:flex;flex-direction:column-reverse;gap:6px;"></div>
      <div id="public-chat-footer" style="padding:8px;border-top:1px solid #dee2e6;display:flex;gap:6px;flex-shrink:0;">
        <textarea id="public-chat-input" placeholder="Ketik pesan..." style="flex:1;font-size:12px;resize:none;border:1px solid #ccc;border-radius:6px;padding:5px 8px;min-height:34px;max-height:80px;"></textarea>
        <button id="public-chat-send" style="background:#007bff;color:white;border:none;border-radius:6px;padding:5px 10px;cursor:pointer;font-size:13px;">&#10148;</button>
      </div>
    </div>

    <!-- Panel inline chat (muncul saat klik nama user) -->
    <div id="inline-chat-panel">
      <div class="inline-chat-header">
        <button id="back-to-list" title="Kembali">&#8592;</button>
        <img id="inline-chat-avatar" src="" style="width:24px;height:24px;border-radius:50%">
        <span id="inline-chat-title">Chat</span>
      </div>
      <div id="inline-chat-history"></div>
      <div id="inline-chat-footer">
        <textarea id="inline-chat-input" placeholder="Ketik pesan..."></textarea>
        <button id="inline-chat-send">&#10148;</button>
      </div>
    </div>

  </div>

  <script>
    window.addEventListener("DOMContentLoaded", () => {
      const chatBtn = document.getElementById('chat-toggle-btn');
      const chatBox = document.getElementById('chat-box');
      const closeChat = document.getElementById('close-chat');
      const chatFilterInput = document.getElementById('chatFilter');
      const chatUserList = document.getElementById('chat-users');
      const muteToggle = document.getElementById('chatMuteToggleMini');
      const floatingTotalUnread = document.getElementById('floatingTotalUnread');
      const publicChatUnreadMini = document.getElementById('publicChatUnreadMini');

      let chatMuted = false;
      let prevUnreadCount = 0;
      const notifiedUsers = {};

      chatBtn.onclick = () => {
        chatBox.style.display = (chatBox.style.display === 'flex') ? 'none' : 'flex';
        chatBox.style.display = 'flex';
      };

      closeChat.onclick = () => chatBox.style.display = 'none';

      chatFilterInput.addEventListener('input', function() {
        const keyword = chatFilterInput.value.toLowerCase();
        const users = chatUserList.querySelectorAll('.chat-user-mini');
        users.forEach(user => {
          const name = user.getAttribute('data-name')?.toLowerCase() || '';
          user.style.display = name.includes(keyword) ? 'flex' : 'none';
        });
      });

      fetch("<?= site_url("erp/chat/get_chat_muted") ?>")
        .then(res => res.text())
        .then(val => {
          chatMuted = val == '1';
          muteToggle.checked = chatMuted;
        });

      muteToggle.onchange = () => {
        chatMuted = muteToggle.checked;
        fetch(`<?= site_url("erp/chat/set_chat_muted") ?>/${chatMuted ? 1 : 0}`);
      };

      // Satu request gabungan (bug read_by di ChatModel sudah diperbaiki, aman dipakai lagi)
      function refreshUnread() {
        const userEls = chatUserList.querySelectorAll('.chat-user-mini[data-userid]');
        if (!userEls.length) return;

        fetch(`<?= site_url() ?>erp/chat/list/all/unread`)
          .then(r => r.json())
          .then(grouped => {
            // grouped = [{ user_id, message, unread }, ...] per pengirim yang punya unread
            const unreadMap = {};
            grouped.forEach(g => { unreadMap[String(g.user_id)] = g; });

            let total = 0;
            const reorderList = [];

            userEls.forEach(el => {
              const userId  = el.getAttribute('data-userid');
              const badge   = el.querySelector('.unread-count');
              const preview = el.querySelector('.last-message');
              const g = unreadMap[String(userId)];
              const unread = g ? (g.unread || 0) : 0;

              if (badge) {
                if (unread > 0) {
                  badge.innerText = unread;
                  badge.style.display = 'inline-block';
                } else {
                  badge.innerText = '';
                  badge.style.display = 'none';
                }
              }

              if (preview && g && g.message) {
                const msg = g.message ?? '';
                preview.innerText = msg.length > 32 ? msg.slice(0,32)+'...' : msg;
              }

              total += unread;
              reorderList.push({ element: el, unread });

              const isViewing = String(activeChatUserId) === String(userId);
              const prev = notifiedUsers[userId] ?? 0;
              if (unread > 0 && unread > prev && !chatMuted && !isViewing) {
                notifiedUsers[userId] = unread;
                playNotifSound();
              }
              if (unread === 0) delete notifiedUsers[userId];
            });

            reorderList.sort((a,b) => b.unread - a.unread);
            reorderList.forEach(item => chatUserList.prepend(item.element));
            floatingTotalUnread.innerText = total > 0 ? total : '';
            const btn = document.getElementById('chat-toggle-btn');
            if (btn) {
              if (total > 0) btn.classList.add('has-unread');
              else btn.classList.remove('has-unread');
            }
          })
          .catch(err => console.error('refreshUnread error:', err));
      }

      refreshUnread();
      setInterval(refreshUnread, 30000); // Diperlambat: 30 detik (hemat server)

      // ── Inline Chat Logic ────────────────────────────────────────
      const listView       = document.getElementById('chat-list-view');
      const inlinePanel    = document.getElementById('inline-chat-panel');
      const inlineTitle    = document.getElementById('inline-chat-title');
      const inlineAvatar   = document.getElementById('inline-chat-avatar');
      const inlineHistory  = document.getElementById('inline-chat-history');
      const inlineInput    = document.getElementById('inline-chat-input');
      const inlineSend     = document.getElementById('inline-chat-send');
      const backBtn        = document.getElementById('back-to-list');
      const chatHeaderEl   = document.querySelector('#chat-box .chat-header');

      let activeChatUserId = null;
      let inlineChatLoop   = null;
      const currentUserId  = "<?= $usession['sup_user_id'] ?>";
      const siteUrl        = "<?= site_url() ?>";
      const thumbUrl       = "<?= base_url() ?>/uploads/users/thumb/";
      const csrfToken      = "<?= csrf_hash() ?>";

      function formatTime(ts) {
        const d = new Date(+ts * 1000);
        return `${d.getHours().toString().padStart(2,'0')}:${d.getMinutes().toString().padStart(2,'0')}`;
      }

      function renderMsg(item) {
        const wrap = document.createElement('div');
        wrap.className = 'inline-msg-item';
        wrap.id = 'imsg-' + item.id;
        const isMine = String(item.user_id) === String(currentUserId);

        const img = document.createElement('img');
        img.src = thumbUrl + (item.pfp || 'no-photo.png');

        const body = document.createElement('div');
        body.style.display = 'flex';
        body.style.flexDirection = 'column';
        body.style.alignItems = isMine ? 'flex-end' : 'flex-start';
        body.style.flex = '1';

        const bubble = document.createElement('div');
        bubble.className = 'inline-msg-bubble' + (isMine ? ' mine' : '');
        bubble.textContent = item.message;

        const meta = document.createElement('div');
        meta.className = 'inline-msg-meta';
        meta.textContent = formatTime(item.created_at);

        body.append(bubble, meta);
        if (isMine) { wrap.style.flexDirection = 'row-reverse'; wrap.append(body, img); }
        else { wrap.append(img, body); }
        return wrap;
      }

      function playNotifSound() {
        if (chatMuted) return;
        try {
          let audio = new Audio("<?= site_url('assets/audio') ?>/<?= !empty($ci_erp_settings['ringtone']) ? $ci_erp_settings['ringtone'] : 'notification.mp3' ?>");
          audio.volume = 1;
          audio.load();
          audio.addEventListener('canplaythrough', () => { audio.play().catch(()=>{}); }, { once: true });
        } catch(e) { console.warn('Audio error:', e); }
      }

      function loadInlineChat(userId) {
        // Langsung reset badge user ini saat chat dibuka
        const _uel = document.getElementById('user-' + userId);
        if (_uel) {
          const _b = _uel.querySelector('.unread-count');
          if (_b) { _b.innerText = ''; _b.style.display = 'none'; }
        }
        delete notifiedUsers[userId];
        // Load semua history, tandai semua sebagai sudah dirender
        inlineHistory.innerHTML = '';
        fetch(`${siteUrl}erp/chat/list/${userId}?mark_as_read_after=true`)
          .then(r => r.json())
          .then(items => {
            items.forEach(item => {
              if (item.yeeted_at != null) return;
              inlineHistory.prepend(renderMsg(item));
            });
          });
      }

      function pollInlineChat(userId) {
        // Pakai /unread?mark_as_read_after=true:
        // - Hanya kembalikan pesan yang belum dibaca user ini
        // - Otomatis mark as read setelah diambil → badge hilang
        // - Jika ada pesan baru dari lawan bicara → bunyi
        fetch(`${siteUrl}erp/chat/list/${userId}/unread?mark_as_read_after=true`)
          .then(r => r.json())
          .then(items => {
            if (!items.length) return;
            items.forEach(item => {
              if (item.yeeted_at != null) {
                const el = document.getElementById('imsg-' + item.id);
                if (el) el.remove();
                return;
              }
              if (!document.getElementById('imsg-' + item.id)) {
                const temps = inlineHistory.querySelectorAll('[id^="temp-"]');
                temps.forEach(t => t.remove());
                inlineHistory.prepend(renderMsg(item));
                // Bunyi untuk pesan dari lawan bicara
                if (String(item.user_id) !== String(currentUserId)) {
                  playNotifSound();
                }
              }
            });
          });
      }

      function openInlineChat(userId, userName, avatarSrc) {
        activeChatUserId = userId;
        inlineTitle.textContent = userName;
        inlineAvatar.src = avatarSrc;
        chatHeaderEl.textContent = '';
        chatHeaderEl.textContent = userName;
        const closeBtn2 = document.createElement('span');
        closeBtn2.id = 'close-chat';
        closeBtn2.innerHTML = '&times;';
        closeBtn2.onclick = () => { chatBox.style.display = 'none'; };
        chatHeaderEl.append(closeBtn2);

        listView.style.display = 'none';
        inlinePanel.style.display = 'flex';

        loadInlineChat(userId);
        if (inlineChatLoop) clearInterval(inlineChatLoop);
        inlineChatLoop = setInterval(() => pollInlineChat(userId), 5000); // Diperlambat: 5 detik
        inlineInput.focus();
      }

      function closeInlineChat() {
        if (inlineChatLoop) clearInterval(inlineChatLoop);
        activeChatUserId = null;
        listView.style.display = 'flex';
        inlinePanel.style.display = 'none';
        chatHeaderEl.innerHTML = 'Chat <span id="close-chat">&times;</span>';
        document.getElementById('close-chat').onclick = () => { chatBox.style.display = 'none'; };
      }

      backBtn.onclick = closeInlineChat;

      // Intercept klik user
      chatUserList.addEventListener('click', function(e) {
        const link = e.target.closest('.chat-user-mini');
        if (!link) return;
        e.preventDefault();
        const userId   = link.getAttribute('data-userid');
        const userName = link.getAttribute('data-username');
        const img      = link.querySelector('img');
        const avatarSrc = img ? img.src : '';
        openInlineChat(userId, userName, avatarSrc);
      });

      // Kirim pesan inline
      function sendInlineMsg() {
        const msg = inlineInput.value.trim();
        if (!msg || !activeChatUserId) return;
        inlineInput.value = '';

        // Tampilkan bubble langsung (optimistic UI)
        const now = Math.floor(Date.now() / 1000);
        const tempId = 'temp-' + now;
        const tempItem = {
          id: tempId,
          message: msg,
          user_id: currentUserId,
          first_name: '',
          last_name: '',
          pfp: 'no-photo.png',
          created_at: now,
          yeeted_at: null
        };
        inlineHistory.prepend(renderMsg(tempItem));

        const fd = new FormData();
        fd.append('message', msg);
        fetch(`${siteUrl}erp/chat/store/${activeChatUserId}`, {
          method: 'post',
          headers: { 'X-CSRF-Token': csrfToken },
          body: fd
        }).then(r => r.ok ? loadInlineChat(activeChatUserId) : null)
          .catch(() => {});
      }

      inlineSend.onclick = sendInlineMsg;
      inlineInput.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendInlineMsg(); }
      });

      // ── PUBLIC CHAT INLINE ───────────────────────────────────────
      const publicPanel      = document.getElementById('public-chat-panel');
      const publicHistory    = document.getElementById('public-chat-history');
      const publicInput      = document.getElementById('public-chat-input');
      const publicSendBtn    = document.getElementById('public-chat-send');
      const backFromPublic   = document.getElementById('back-from-public');
      const openPublicBtn    = document.getElementById('openPublicChatBtn');
      const chatFooterEl     = document.querySelector('#chat-box .chat-footer');
      let publicChatLoop     = null;
      const renderedPublicIds = new Set();

      function renderPublicMsg(item) {
        const wrap = document.createElement('div');
        wrap.className = 'inline-msg-item';
        wrap.id = 'pmsg-' + item.id;
        const isMine = String(item.user_id) === String(currentUserId);
        const img = document.createElement('img');
        img.src = thumbUrl + (item.pfp || 'no-photo.png');
        img.style.cssText = 'width:28px;height:28px;border-radius:50%;flex-shrink:0;';
        const body = document.createElement('div');
        body.style.cssText = 'display:flex;flex-direction:column;align-items:' + (isMine ? 'flex-end' : 'flex-start') + ';flex:1;';
        const bubble = document.createElement('div');
        bubble.className = 'inline-msg-bubble' + (isMine ? ' mine' : '');
        bubble.textContent = item.message;
        const meta = document.createElement('div');
        meta.className = 'inline-msg-meta';
        meta.textContent = (item.first_name || '') + ' ' + (item.last_name || '') + ' · ' + formatTime(item.created_at);
        body.append(bubble, meta);
        if (isMine) { wrap.style.flexDirection = 'row-reverse'; wrap.append(body, img); }
        else { wrap.append(img, body); }
        return wrap;
      }

      function loadPublicChat() {
        publicHistory.innerHTML = '';
        renderedPublicIds.clear();
        fetch(`${siteUrl}erp/chat/list/0?mark_as_read_after=true`)
          .then(r => r.json())
          .then(items => {
            items.forEach(item => {
              if (item.yeeted_at != null) return;
              publicHistory.prepend(renderPublicMsg(item));
              renderedPublicIds.add(item.id);
            });
          });
      }

      function pollPublicChat() {
        fetch(`${siteUrl}erp/chat/list/0/unread?mark_as_read_after=true`)
          .then(r => r.json())
          .then(items => {
            if (!items.length) return;
            items.forEach(item => {
              if (item.yeeted_at != null) {
                const el = document.getElementById('pmsg-' + item.id);
                if (el) el.remove();
                renderedPublicIds.delete(item.id);
                return;
              }
              if (!document.getElementById('pmsg-' + item.id)) {
                publicHistory.prepend(renderPublicMsg(item));
                if (String(item.user_id) !== String(currentUserId)) {
                  playNotifSound();
                }
                renderedPublicIds.add(item.id);
              }
            });
          });
      }

      function sendPublicMsg() {
        const msg = publicInput.value.trim();
        if (!msg) return;
        publicInput.value = '';
        const fd = new FormData();
        fd.append('message', msg);
        fetch(`${siteUrl}erp/chat/store/0`, {
          method: 'post',
          headers: { 'X-CSRF-Token': csrfToken },
          body: fd
        }).then(r => r.ok ? loadPublicChat() : null).catch(() => {});
      }

      function openPublicChat() {
        listView.style.display = 'none';
        inlinePanel.style.display = 'none';
        publicPanel.style.display = 'flex';
        chatHeaderEl.textContent = '💬 Public Chat';
        const closeBtn3 = document.createElement('span');
        closeBtn3.innerHTML = '&times;';
        closeBtn3.style.cursor = 'pointer';
        closeBtn3.onclick = () => chatBox.style.display = 'none';
        chatHeaderEl.append(closeBtn3);
        chatFooterEl.style.display = 'none';
        loadPublicChat();
        if (publicChatLoop) clearInterval(publicChatLoop);
        publicChatLoop = setInterval(pollPublicChat, 5000); // Diperlambat: 5 detik
        publicInput.focus();
      }

      function closePublicChat() {
        if (publicChatLoop) clearInterval(publicChatLoop);
        publicPanel.style.display = 'none';
        listView.style.display = 'flex';
        chatFooterEl.style.display = '';
        chatHeaderEl.innerHTML = 'Chat <span id="close-chat">&times;</span>';
        document.getElementById('close-chat').onclick = () => chatBox.style.display = 'none';
      }

      if (openPublicBtn) openPublicBtn.onclick = openPublicChat;
      if (backFromPublic) backFromPublic.onclick = closePublicChat;

      publicSendBtn.onclick = sendPublicMsg;
      publicInput.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendPublicMsg(); }
      });
    });

  // Draggable
  (function(){
    var btn=document.getElementById('chat-toggle-btn');
    if(!btn)return;
    var drag=false,sx,sy,sr,sb;
    btn.addEventListener('mousedown',function(e){
      if(e.button!==0)return;
      drag=true;
      var r=btn.getBoundingClientRect();
      sx=e.clientX;sy=e.clientY;
      sr=window.innerWidth-r.right;sb=window.innerHeight-r.bottom;
      e.preventDefault();
    });
    document.addEventListener('mousemove',function(e){
      if(!drag)return;
      btn.style.right =Math.max(8,Math.min(window.innerWidth-48, sr-(e.clientX-sx)))+'px';
      btn.style.bottom=Math.max(8,Math.min(window.innerHeight-48,sb+(e.clientY-sy)))+'px';
      localStorage.setItem('_cbr',btn.style.right);
      localStorage.setItem('_cbb',btn.style.bottom);
    });
    document.addEventListener('mouseup',function(){drag=false;});
    var cr=localStorage.getItem('_cbr'),cb=localStorage.getItem('_cbb');
    if(cr)btn.style.right=cr;
    if(cb)btn.style.bottom=cb;
  })();

  </script>
<?php } ?>