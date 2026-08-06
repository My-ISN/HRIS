<?php
use App\Models\UsersModel;

$db_ci = \Config\Database::connect();
$session = \Config\Services::session();
$usession = $session->get('sup_username');

if (!empty($usession['sup_user_id'])) {
    $UsersModel = new UsersModel();
    $current_user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    $user_type = $current_user['user_type'] ?? '';
    $user_role_id = $current_user['user_role_id'] ?? 0;
    
    // Check Admin Permission: Company OR Super User OR Staff with Role 1 OR permission creative_status
    $is_creative_admin = ($user_type === 'company' || $user_type === 'super_user' || $user_type === 'superadmin' || ($user_type === 'staff' && $user_role_id == 1) || in_array('creative_status', staff_role_resource()));

    if ($is_creative_admin) {
        // Query pending creative ideas from all staff with safe fallback
        $pending_ideas = [];
        try {
            $query = $db_ci->query("
                SELECT c.*, u.first_name, u.last_name, u.profile_photo 
                FROM ci_complaints c 
                LEFT JOIN ci_erp_users u ON c.complaint_from = u.user_id 
                WHERE c.status = 0 
                ORDER BY c.complaint_id DESC
            ");
            if ($query && is_object($query) && method_exists($query, 'getResultArray')) {
                $pending_ideas = $query->getResultArray() ?: [];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error fetching pending creative ideas: ' . $e->getMessage());
            $pending_ideas = [];
        }


        
        $pending_count = count($pending_ideas);
?>
<style>
.creative-pending-scroll {
    max-height: 340px;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 #f1f5f9;
}
.creative-pending-scroll::-webkit-scrollbar {
    width: 6px;
}
.creative-pending-scroll::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}
.creative-pending-scroll::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
.creative-pending-scroll::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
.table-creative-ideas {
    table-layout: fixed;
    width: 100%;
}
.table-creative-ideas thead th {
    position: sticky;
    top: 0;
    background-color: #f8fafc !important;
    z-index: 5;
    border-bottom: 2px solid #e2e8f0 !important;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #64748b;
    font-weight: 700;
    padding: 10px 12px !important;
}
.table-creative-ideas td {
    vertical-align: middle !important;
    padding: 9px 12px !important;
    border-color: #f1f5f9 !important;
}
</style>

<div class="card card-creative-pending border-warning shadow-sm mb-4" style="border-radius: 12px; overflow: hidden;">
  <div class="card-header bg-light-warning d-flex justify-content-between align-items-center py-3" style="background-color: #fff8e1; border-bottom: 1px solid #ffe082;">
    <div class="d-flex align-items-center">
      <div class="avtar avtar-s bg-warning text-white mr-3" style="border-radius: 10px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; font-size: 20px; box-shadow: 0 4px 10px rgba(255,167,38,0.3); flex-shrink: 0;">
        💡
      </div>
      <div>
        <h5 class="mb-0 text-dark font-weight-bold" style="font-size: 16px;">Persetujuan Ide Kreatif (Pending)</h5>
        <small class="text-muted">Daftar ide dari semua staf yang menunggu untuk di-ACC atau Ditolak</small>
      </div>
    </div>
    <div class="d-flex align-items-center">
      <span class="badge badge-warning p-2 mr-2" id="pending_idea_badge_count" style="font-size: 13px; font-weight: 600; border-radius: 6px;">
        <i class="feather icon-clock mr-1"></i> <span id="pending_idea_num"><?= $pending_count ?></span> Belum Diproses
      </span>
      <a href="<?= site_url('erp/creative-ideas') ?>" class="btn btn-sm btn-outline-primary waves-effect" style="border-radius: 6px; white-space: nowrap;">
        Lihat Semua Ide <i class="feather icon-arrow-right ml-1"></i>
      </a>
    </div>
  </div>
  <div class="card-body p-0">
    <div id="creative_idea_empty_state" class="text-center py-4 <?= $pending_count > 0 ? 'd-none' : '' ?>">
      <div class="py-3">
        <i class="feather icon-check-circle text-success mb-2" style="font-size: 42px; display: inline-block;"></i>
        <h6 class="mt-2 text-muted font-weight-normal">Semua ide kreatif staf telah diproses. Tidak ada yang pending!</h6>
      </div>
    </div>

    <div class="table-responsive creative-pending-scroll <?= $pending_count == 0 ? 'd-none' : '' ?>" id="creative_idea_table_wrapper">
      <table class="table table-hover table-striped mb-0 table-creative-ideas">
        <thead>
          <tr>
            <th style="width: 25%;">Pengirim (Staff)</th>
            <th style="width: 25%;">Judul Ide</th>
            <th style="width: 32%;">Deskripsi / Gagasan</th>
            <th style="width: 18%; text-align: center;">Aksi Cepat</th>
          </tr>
        </thead>
        <tbody id="creative_idea_pending_list">
          <?php foreach ($pending_ideas as $idea): ?>
            <?php 
              $staff_name = trim(($idea['first_name'] ?? '') . ' ' . ($idea['last_name'] ?? ''));
              if (empty($staff_name)) $staff_name = 'Staff #' . $idea['complaint_from'];
              $photo = !empty($idea['profile_photo']) ? $idea['profile_photo'] : 'default.jpg';
              $avatar = base_url('uploads/users/thumb/' . $photo);
              $desc_clean = strip_tags($idea['description']);
              $desc_snippet = mb_strimwidth($desc_clean, 0, 80, "...");
              $idea_date = !empty($idea['created_at']) ? date('d M Y, H:i', strtotime($idea['created_at'])) : (!empty($idea['complaint_date']) ? date('d M Y', strtotime($idea['complaint_date'])) : '-');
            ?>
            <tr id="idea_row_<?= $idea['complaint_id'] ?>">
              <td>
                <div class="d-flex align-items-center">
                  <img src="<?= $avatar ?>" class="img-radius mr-2" style="width:34px;height:34px;object-fit:cover;border-radius:50%;border:1px solid #cbd5e1;flex-shrink:0;" onerror="this.src='<?= base_url('uploads/users/thumb/default.jpg') ?>'">
                  <div style="min-width: 0;">
                    <strong class="d-block text-dark text-truncate" style="font-size: 13px; font-weight: 600; line-height: 1.2;" title="<?= htmlspecialchars($staff_name) ?>"><?= htmlspecialchars($staff_name) ?></strong>
                    <small class="text-muted" style="font-size: 10px;"><i class="feather icon-calendar mr-1"></i><?= $idea_date ?></small>
                  </div>
                </div>
              </td>
              <td>
                <strong class="text-primary d-block text-truncate" style="font-size: 13px; font-weight: 600;" title="<?= htmlspecialchars($idea['title']) ?>">
                  <?= htmlspecialchars($idea['title']) ?>
                </strong>
              </td>
              <td>
                <span class="text-secondary small d-block text-truncate" style="font-size: 12px;" title="<?= htmlspecialchars($desc_clean) ?>">
                  <?= htmlspecialchars($desc_snippet) ?>
                </span>
              </td>
              <td class="text-center align-middle">
                <div class="btn-group btn-group-sm" role="group">
                  <button type="button" class="btn btn-success btn-quick-idea-action waves-effect px-2 py-1" data-id="<?= $idea['complaint_id'] ?>" data-status="1" data-title="<?= htmlspecialchars($idea['title']) ?>" title="ACC / Setujui Ide Ini" style="font-size: 11px; font-weight: 600; border-radius: 4px 0 0 4px;">
                    <i class="feather icon-check mr-1"></i> ACC
                  </button>
                  <button type="button" class="btn btn-danger btn-quick-idea-action waves-effect px-2 py-1" data-id="<?= $idea['complaint_id'] ?>" data-status="2" data-title="<?= htmlspecialchars($idea['title']) ?>" title="Tolak Ide Ini" style="font-size: 11px; font-weight: 600; border-radius: 0 4px 4px 0;">
                    <i class="feather icon-x mr-1"></i> Tolak
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  if (window.creativeIdeaQuickHandlerBound) return;
  window.creativeIdeaQuickHandlerBound = true;

  const TARGET_URL = '<?= site_url("erp/creative_ideas/quick_update_status") ?>';

  $(document).on('click', '.btn-quick-idea-action', function(e) {
    e.preventDefault();
    const btn = $(this);
    const ideaId = btn.data('id');
    const statusVal = btn.data('status'); // 1 = ACC, 2 = Tolak
    const ideaTitle = btn.data('title') || 'Ide';
    const actionText = statusVal == 1 ? 'ACC (Menyetujui)' : 'Menolak';

    if (!confirm('Apakah Anda yakin ingin ' + actionText + ' ide: "' + ideaTitle + '"?')) {
      return;
    }

    const row = $('#idea_row_' + ideaId);
    const parentGroup = btn.closest('.btn-group');
    parentGroup.find('button').prop('disabled', true);
    btn.html('<i class="feather icon-loader fa-spin"></i>');

    const formData = new URLSearchParams();
    formData.append('complaint_id', ideaId);
    formData.append('status', statusVal);

    fetch(TARGET_URL, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: formData.toString()
    })
    .then(r => r.text().then(text => {
      try {
        return JSON.parse(text);
      } catch (e) {
        console.error("Invalid JSON response:", text);
        return { error: 'Respons server tidak valid.' };
      }
    }))
    .then(data => {
      if (data.error && data.error !== '') {
        if (typeof toastr !== 'undefined') {
          toastr.error(data.error);
        } else {
          alert('Gagal: ' + data.error);
        }
        parentGroup.find('button').prop('disabled', false);
        btn.html(statusVal == 1 ? '<i class="feather icon-check mr-1"></i> ACC' : '<i class="feather icon-x mr-1"></i> Tolak');
      } else {
        const successMsg = data.result || ('Ide "' + ideaTitle + '" berhasil di-' + (statusVal == 1 ? 'ACC' : 'Tolak'));
        if (typeof toastr !== 'undefined') {
          toastr.success(successMsg);
        } else {
          alert(successMsg);
        }

        // Fade out row
        row.fadeOut(350, function() {
          $(this).remove();
          // Update count
          const remainingRows = $('#creative_idea_pending_list tr').length;
          $('#pending_idea_num').text(remainingRows);

          if (remainingRows === 0) {
            $('#creative_idea_table_wrapper').addClass('d-none');
            $('#creative_idea_empty_state').removeClass('d-none');
            $('#pending_idea_badge_count').removeClass('badge-warning').addClass('badge-success').html('<i class="feather icon-check-circle mr-1"></i> 0 Pending');
          }
        });
      }
    })
    .catch(err => {
      console.error('AJAX Error:', err);
      alert('Terjadi kesalahan koneksi.');
      parentGroup.find('button').prop('disabled', false);
      btn.html(statusVal == 1 ? '<i class="feather icon-check mr-1"></i> ACC' : '<i class="feather icon-x mr-1"></i> Tolak');
    });
  });
});
</script>
<?php
    }
}
?>
