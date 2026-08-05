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
    
    // Check Admin Permission: Company OR Staff with Role 1 OR permission creative_status
    $is_creative_admin = ($user_type === 'company' || ($user_type === 'staff' && $user_role_id == 1) || in_array('creative_status', staff_role_resource()));

    if ($is_creative_admin) {
        // Query pending creative ideas from all staff with safe fallback
        $pending_ideas = [];
        try {
            $query = $db_ci->query("
                SELECT c.*, u.first_name, u.last_name, u.profile_picture 
                FROM ci_complaints c 
                LEFT JOIN ci_users u ON c.complaint_from = u.user_id 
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
<div class="card card-creative-pending border-warning shadow-sm mb-4" style="border-radius: 12px; overflow: hidden;">
  <div class="card-header bg-light-warning d-flex justify-content-between align-items-center py-3" style="background-color: #fff8e1; border-bottom: 1px solid #ffe082;">
    <div class="d-flex align-items-center">
      <div class="avtar avtar-s bg-warning text-white mr-3" style="border-radius: 10px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; font-size: 20px; box-shadow: 0 4px 10px rgba(255,167,38,0.3);">
        💡
      </div>
      <div>
        <h5 class="mb-0 text-dark font-weight-bold" style="font-size: 16px;">Persetujuan Ide Kreatif (Pending)</h5>
        <small class="text-muted">Daftar ide dari semua staf yang menunggu untuk di-ACC atau Ditolak</small>
      </div>
    </div>
    <div>
      <span class="badge badge-warning p-2 mr-2" id="pending_idea_badge_count" style="font-size: 13px; font-weight: 600; border-radius: 6px;">
        <i class="feather icon-clock mr-1"></i> <span id="pending_idea_num"><?= $pending_count ?></span> Belum Diproses
      </span>
      <a href="<?= site_url('erp/creative-ideas') ?>" class="btn btn-sm btn-outline-primary waves-effect" style="border-radius: 6px;">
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

    <div class="table-responsive <?= $pending_count == 0 ? 'd-none' : '' ?>" id="creative_idea_table_wrapper">
      <table class="table table-hover table-striped mb-0 align-middle">
        <thead class="thead-light">
          <tr>
            <th style="width: 25%;">Pengirim (Staff)</th>
            <th style="width: 25%;">Judul Ide</th>
            <th style="width: 30%;">Deskripsi / Gagasan</th>
            <th style="width: 20%;" class="text-center">Aksi Cepat</th>
          </tr>
        </thead>
        <tbody id="creative_idea_pending_list">
          <?php foreach ($pending_ideas as $idea): ?>
            <?php 
              $staff_name = trim(($idea['first_name'] ?? '') . ' ' . ($idea['last_name'] ?? ''));
              if (empty($staff_name)) $staff_name = 'Staff #' . $idea['complaint_from'];
              $avatar = !empty($idea['profile_picture']) ? base_url('uploads/profile/' . $idea['profile_picture']) : base_url('uploads/profile/default.jpg');
              $desc_clean = strip_tags($idea['description']);
              $desc_snippet = mb_strimwidth($desc_clean, 0, 90, "...");
            ?>
            <tr id="idea_row_<?= $idea['complaint_id'] ?>">
              <td>
                <div class="d-flex align-items-center">
                  <img src="<?= $avatar ?>" class="img-radius img-fluid mr-2" style="width:38px;height:38px;object-fit:cover;border-radius:50%;border:1.5px solid #cbd5e1;" onerror="this.src='<?= base_url('uploads/profile/default.jpg') ?>'">
                  <div>
                    <strong class="d-block text-dark" style="font-size: 14px;"><?= htmlspecialchars($staff_name) ?></strong>
                    <small class="text-muted" style="font-size: 11px;"><i class="feather icon-calendar mr-1"></i><?= date('d M Y, H:i', strtotime($idea['created_at'] ?? $idea['complaint_date'])) ?></small>
                  </div>
                </div>
              </td>
              <td>
                <strong class="text-primary" style="font-size: 14px;"><?= htmlspecialchars($idea['title']) ?></strong>
              </td>
              <td>
                <span class="text-dark small d-inline-block" title="<?= htmlspecialchars($desc_clean) ?>" style="line-height: 1.4;">
                  <?= htmlspecialchars($desc_snippet) ?>
                </span>
              </td>
              <td class="text-center align-middle">
                <div class="btn-group btn-group-sm" role="group">
                  <button type="button" class="btn btn-success btn-quick-idea-action waves-effect px-3" data-id="<?= $idea['complaint_id'] ?>" data-status="1" data-title="<?= htmlspecialchars($idea['title']) ?>" title="ACC / Setujui Ide Ini">
                    <i class="feather icon-check mr-1"></i> ACC
                  </button>
                  <button type="button" class="btn btn-danger btn-quick-idea-action waves-effect px-3" data-id="<?= $idea['complaint_id'] ?>" data-status="2" data-title="<?= htmlspecialchars($idea['title']) ?>" title="Tolak Ide Ini">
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

  const BASE_URL = '<?= site_url() ?>';
  const CSRF_TOKEN = '<?= csrf_token() ?>';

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
    btn.html('<i class="feather icon-loader fa-spin"></i> Processing');

    const formData = new URLSearchParams();
    formData.append('complaint_id', ideaId);
    formData.append('status', statusVal);
    formData.append(CSRF_TOKEN, '<?= csrf_hash() ?>');

    fetch(BASE_URL + 'erp/creative_ideas/quick_update_status', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: formData.toString()
    })
    .then(r => r.json())
    .then(data => {
      if (data.error && data.error !== '') {
        if (typeof toastr !== 'undefined') toastr.error(data.error);
        else alert('Error: ' + data.error);
        parentGroup.find('button').prop('disabled', false);
        btn.html(statusVal == 1 ? '<i class="feather icon-check mr-1"></i> ACC' : '<i class="feather icon-x mr-1"></i> Tolak');
      } else {
        const successMsg = data.result || ('Ide "' + ideaTitle + '" berhasil di-' + (statusVal == 1 ? 'ACC' : 'Tolak'));
        if (typeof toastr !== 'undefined') toastr.success(successMsg);
        else alert(successMsg);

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
      console.error(err);
      if (typeof toastr !== 'undefined') toastr.error('Terjadi kesalahan koneksi.');
      else alert('Terjadi kesalahan koneksi.');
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
