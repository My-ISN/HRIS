<?php

use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ActivityModel;

$UsersModel = new UsersModel();
$SystemModel = new SystemModel();
$ActivityModel = new ActivityModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user_info['user_type'] == 'staff') {
  $company_id = $user_info['company_id'];
  $activities = $ActivityModel->where('company_id', $company_id)->where('staff_id', $usession['sup_user_id'])->findAll();
} else {
  $company_id = $usession['sup_user_id'];
  $activities = $ActivityModel->where('company_id', $company_id)->findAll(1);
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
<?php if (in_array('chat', staff_role_resource()) || in_array($user_info['user_type'], ['company', 'super_user'])) { ?>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" />
  <style>
    #chat-toggle-btn {
      position: fixed;
      bottom: 20px;
      right: 20px;
      background-color: #007bff;
      color: white;
      border-radius: 50%;
      width: 60px;
      height: 60px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      z-index: 9999;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
      font-size: 24px;
    }

    #chat-toggle-btn .badge {
      position: absolute;
      top: 5px;
      right: 5px;
      background: red;
      color: white;
      padding: 3px 6px;
      border-radius: 10px;
      font-size: 12px;
    }

    #chat-box {
      position: fixed;
      bottom: 90px;
      right: 20px;
      width: 320px;
      height: 460px;
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
      display: none;
      flex-direction: column;
      overflow: hidden;
      z-index: 10000;
    }

    #chat-box .chat-header {
      background-color: #007bff;
      color: white;
      padding: 10px 15px;
      font-weight: bold;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    #chat-box .chat-header span {
      cursor: pointer;
    }

    #chat-box .chat-footer,
    .chat-filter,
    .chat-users {
      padding: 10px;
    }

    .chat-user-mini {
      display: flex;
      align-items: center;
      margin-bottom: 10px;
      cursor: pointer;
      text-decoration: none;
      color: #333;
    }

    .chat-users {
      flex: 1;
      overflow-y: auto;
      max-height: 100%;
    }

    .chat-user-mini:hover {
      background-color: #f1f1f1;
      border-radius: 6px;
      padding: 6px;
    }

    .chat-user-mini img {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      margin-right: 10px;
    }

    .chat-user-mini .unread-count {
      margin-left: auto;
      background: #007bff;
      color: white;
      padding: 2px 6px;
      font-size: 12px;
      border-radius: 12px;
      display: inline-block;
      min-width: 18px;
      text-align: center;
    }

    .last-message {
      font-size: 12px;
      color: #888;
      margin-top: 2px;
      max-width: 200px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
  </style>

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
      <a href="<?= site_url("erp/chat") ?>" class="btn btn-sm btn-primary w-100 mt-2">
        <i class="fas fa-comments"></i> Public Chat <span id="publicChatUnreadMini" class="badge badge-light ml-1"></span>
      </a>
    </div>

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
      if(!empty($users)) {
          array_multisort(array_column($users, 'first_name'), SORT_ASC, $users);
      }

      foreach ($users as $u) {
        $fullname = $u["first_name"] . ' ' . $u["last_name"];
        $data_name = strtolower(trim($fullname));
      ?>
        <a href="<?= site_url("erp/chat/") . $u["user_id"] ?>" class="chat-user-mini" data-name="<?= $data_name ?>" id="user-<?= $u['user_id'] ?>">
          <img src="<?= base_url() ?>/uploads/users/thumb/<?= $u["profile_photo"] ?? 'no-photo.png' ?>">
          <div style="flex:1">
            <strong><?= $fullname ?></strong>
            <div class="last-message"></div>
          </div>
          <span class="unread-count"></span>
        </a>
      <?php } ?>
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
      const notifiedUsers = {}; // track last notified unread count per user_id
      let userHasInteracted = false;
      let audioUnlocked = false;
      let silentAudio = null;

      // Unlock audio on first user interaction anywhere on page
      function unlockAudio() {
        if (audioUnlocked) return;
        silentAudio = new Audio("<?= site_url('assets/audio') ?>/<?= $ci_erp_settings['ringtone'] ?? 'notification.mp3' ?>");
        silentAudio.volume = 0;
        silentAudio.play().then(() => {
          silentAudio.pause();
          silentAudio.currentTime = 0;
          audioUnlocked = true;
        }).catch(() => {});
        userHasInteracted = true;
      }
      document.addEventListener('click', unlockAudio, { once: false });
      document.addEventListener('keydown', unlockAudio, { once: false });
      document.addEventListener('scroll', unlockAudio, { once: false });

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

      function refreshUnread() {
        fetch("<?= site_url("erp/chat/list/all/unread") ?>?exclude_deleted_accounts=true&truncate_message_after=32&exclude_deleted_messages=true")
          .then(res => res.json())
          .then(data => {
            let total = 0;
            publicChatUnreadMini.innerText = '';
            const chatUserItems = chatUserList.querySelectorAll('.chat-user-mini');

            chatUserItems.forEach(user => {
              const badge = user.querySelector('.unread-count');
              const preview = user.querySelector('.last-message');
              if (badge) {
                badge.innerText = '';
                badge.style.display = 'none';
              }
              if (preview) {
                preview.innerText = '';
              }
            });

            const reorderList = [];

            data.forEach(item => {
              const userId = item.user_id;
              if (userId == "<?= $usession["sup_user_id"] ?>") return;

              const el = document.getElementById("user-" + userId);
              if (el) {
                const badge = el.querySelector('.unread-count');
                const preview = el.querySelector('.last-message');

                if (badge) {
                  if (item.unread && item.unread > 0) {
                    badge.innerText = item.unread;
                    badge.style.display = 'inline-block';
                    badge.classList.add("animate__animated", "animate__bounceIn");
                    setTimeout(() => badge.classList.remove("animate__animated", "animate__bounceIn"), 1000);
                  } else {
                    badge.innerText = '';
                    badge.style.display = 'none';
                  }
                }

                if (preview) {
                  const msg = item.message ?? '';
                  preview.innerText = msg.length > 32 ? msg.slice(0, 32) + '...' : msg;
                }

                reorderList.push({
                  element: el,
                  unread: item.unread ?? 0
                });

                total += (item.unread ?? 0);

                // Cek apakah user sedang membuka chat dengan pengirim ini
                const currentUrl = window.location.href;
                const isViewingThisChat = currentUrl.includes("<?= site_url('erp/chat/') ?>" + userId);

                // Jika sedang buka chat ini, tandai sebagai sudah dinotif (jangan bunyi)
                if (isViewingThisChat) {
                  notifiedUsers[userId] = item.unread;
                }

                // Bunyi hanya jika: ada unread baru, tidak muted, tidak sedang buka chat ini, dan belum dinotif sebelumnya
                const prevNotified = notifiedUsers[userId] ?? 0;
                if (item.unread > 0 && item.unread > prevNotified && !chatMuted && !isViewingThisChat) {
                  notifiedUsers[userId] = item.unread;
                  const messageText = item.message || '(Pesan masuk)';
                  const fullName = `${item.first_name ?? 'User'} ${item.last_name ?? ''}`.trim();
                  toastr.info(messageText, '💬 ' + fullName);
                  // Play audio - use unlocked audio context if available
                  try {
                    const audio = new Audio("<?= site_url('assets/audio') ?>/<?= $ci_erp_settings["ringtone"] ?? 'notification.mp3' ?>");
                    const playPromise = audio.play();
                    if (playPromise !== undefined) {
                      playPromise.catch(() => {
                        // Autoplay blocked - try after next interaction
                        document.addEventListener('click', () => {
                          const a2 = new Audio("<?= site_url('assets/audio') ?>/<?= $ci_erp_settings["ringtone"] ?? 'notification.mp3' ?>");
                          a2.play().catch(() => {});
                        }, { once: true });
                      });
                    }
                  } catch(e) {}
                }

                // Reset notif tracker kalau unread sudah 0 (sudah dibaca)
                if (item.unread === 0 && notifiedUsers[userId]) {
                  delete notifiedUsers[userId];
                }
              }
            });

            reorderList.sort((a, b) => b.unread - a.unread);
            reorderList.forEach(item => chatUserList.prepend(item.element));

            floatingTotalUnread.innerText = total > 0 ? total : '';
            prevUnreadCount = total;
          })
          .catch(err => console.error("Chat Fetch Error:", err));
      }

      refreshUnread();
      setInterval(refreshUnread, 5000);
    });
  </script>
<?php } ?>