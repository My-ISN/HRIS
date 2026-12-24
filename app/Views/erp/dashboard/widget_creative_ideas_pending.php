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

<div class="row">
  <div class="col-12">
    <div class="card" style="border-radius:16px; border:1px solid #e2e8f0; box-shadow:0 4px 15px -3px rgba(0,0,0,0.04); margin-bottom:24px;">
      <div class="card-header bg-white d-flex align-items-center justify-content-between py-3" style="border-bottom:1px solid #f1f5f9; border-radius:16px 16px 0 0;">
        <div class="d-flex align-items-center">
          <i class="feather icon-clock text-warning mr-2" style="font-size:16px;"></i>
          <span style="font-weight:700; color:#1e293b; font-size:14px; letter-spacing:0.3px;">Persetujuan Ide Kreatif (Pending)</span>
          <span class="badge badge-warning ml-2" id="pending_idea_badge_count" style="font-size:11px; border-radius:20px; font-weight:600; padding:4px 10px;">
            <span id="pending_idea_num"><?= $pending_count ?></span> Belum Diproses
          </span>
        </div>
        <a href="<?= site_url('erp/creative-ideas') ?>" class="btn btn-sm btn-light-primary waves-effect" style="border-radius:8px; font-size:12px; font-weight:600;">
          Lihat Semua <i class="feather icon-arrow-right ml-1"></i>
        </a>
      </div>
      <div class="card-body p-0">
        <div id="creative_idea_empty_state" class="text-center py-4 text-muted <?= $pending_count > 0 ? 'd-none' : '' ?>" style="font-size:13px;">
          <i class="feather icon-check-circle text-success mr-1" style="font-size:22px; display:block; margin-bottom:8px;"></i>
          Semua ide kreatif staf telah diproses. Tidak ada yang pending!
        </div>

        <div class="table-responsive <?= $pending_count == 0 ? 'd-none' : '' ?>" id="creative_idea_table_wrapper" style="max-height:320px; overflow-y:auto;">
          <table class="table table-hover align-middle mb-0" style="font-size:13px;">
            <thead style="background:#f8fafc; position:sticky; top:0; z-index:1;">
              <tr>
                <th class="pl-4 py-3" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7; white-space:nowrap; width:25%;">PENGIRIM (STAFF)</th>
                <th class="py-3" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7; width:25%;">JUDUL IDE</th>
                <th class="py-3" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7; width:35%;">DESKRIPSI / GAGASAN</th>
                <th class="pr-4 py-3 text-center" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7; white-space:nowrap; width:15%;">AKSI CEPAT</th>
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
                  <td class="pl-4 py-3" style="vertical-align:middle;">
                    <div class="d-flex align-items-center">
                      <img src="<?= $avatar ?>" class="img-radius mr-2" style="width:34px;height:34px;object-fit:cover;border-radius:50%;border:1px solid #cbd5e1;flex-shrink:0;" onerror="this.onerror=null;this.src='<?= base_url('uploads/users/thumb/default.jpg') ?>'">
                      <div style="min-width:0;">
                        <strong class="d-block text-dark text-truncate" style="font-size:13px; font-weight:600; line-height:1.2;" title="<?= htmlspecialchars($staff_name) ?>"><?= htmlspecialchars($staff_name) ?></strong>
                        <small class="text-muted" style="font-size:10px;"><i class="feather icon-calendar mr-1"></i><?= $idea_date ?></small>
                      </div>
                    </div>
                  </td>
                  <td class="py-3" style="vertical-align:middle;">
                    <strong class="text-primary d-block text-truncate" style="font-size:13px; font-weight:600;" title="<?= htmlspecialchars($idea['title']) ?>">
                      <?= htmlspecialchars($idea['title']) ?>
                    </strong>
                  </td>
                  <td class="py-3" style="vertical-align:middle;">
                    <span class="text-secondary small d-block text-truncate" style="font-size:12px;" title="<?= htmlspecialchars($desc_clean) ?>">
                      <?= htmlspecialchars($desc_snippet) ?>
                    </span>
                  </td>
                  <td class="pr-4 py-3 text-center" style="vertical-align:middle; white-space:nowrap;">
                    <button type="button" class="btn btn-sm btn-success waves-effect mr-1 btn-quick-idea-action" data-id="<?= $idea['complaint_id'] ?>" data-status="1" data-title="<?= htmlspecialchars($idea['title']) ?>" title="ACC / Setujui Ide Ini" style="border-radius:7px; font-size:11.5px; padding:4px 12px; font-weight:600;">
                      <i class="feather icon-check mr-1"></i> ACC
                    </button>
                    <button type="button" class="btn btn-sm btn-danger waves-effect btn-quick-idea-action" data-id="<?= $idea['complaint_id'] ?>" data-status="2" data-title="<?= htmlspecialchars($idea['title']) ?>" title="Tolak Ide Ini" style="border-radius:7px; font-size:11.5px; padding:4px 12px; font-weight:600;">
                      <i class="feather icon-x mr-1"></i> Tolak
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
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
    const parentContainer = btn.parent();
    parentContainer.find('button').prop('disabled', true);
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
        parentContainer.find('button').prop('disabled', false);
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
      parentContainer.find('button').prop('disabled', false);
      btn.html(statusVal == 1 ? '<i class="feather icon-check mr-1"></i> ACC' : '<i class="feather icon-x mr-1"></i> Tolak');
    });
  });
});
</script>
<?php
    } else {
        // View for Regular Staff: Show their submitted ideas & company approved ideas
        $user_id = $usession['sup_user_id'];
        $company_id = $current_user['company_id'] ?? $user_id;

        $staff_ideas = [];
        try {
            $query = $db_ci->query("
                SELECT c.*, u.first_name, u.last_name, u.profile_photo 
                FROM ci_complaints c 
                LEFT JOIN ci_erp_users u ON c.complaint_from = u.user_id 
                WHERE c.complaint_from = ? OR (c.company_id = ? AND c.status = 1)
                ORDER BY c.complaint_id DESC
                LIMIT 10
            ", [$user_id, $company_id]);
            if ($query && is_object($query) && method_exists($query, 'getResultArray')) {
                $staff_ideas = $query->getResultArray() ?: [];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error fetching staff creative ideas: ' . $e->getMessage());
            $staff_ideas = [];
        }

        $my_ideas_count = 0;
        $my_approved_count = 0;
        $my_pending_count = 0;
        foreach ($staff_ideas as $si) {
            if (($si['complaint_from'] ?? 0) == $user_id) {
                $my_ideas_count++;
                if (($si['status'] ?? 0) == 1) $my_approved_count++;
                elseif (($si['status'] ?? 0) == 0) $my_pending_count++;
            }
        }
?>

<div class="row">
  <div class="col-12">
    <div class="card" style="border-radius:16px; border:1px solid #e2e8f0; box-shadow:0 4px 15px -3px rgba(0,0,0,0.04); margin-bottom:24px;">
      <div class="card-header bg-white d-flex align-items-center justify-content-between py-3" style="border-bottom:1px solid #f1f5f9; border-radius:16px 16px 0 0;">
        <div class="d-flex align-items-center">
          <i class="feather icon-award text-warning mr-2" style="font-size:16px;"></i>
          <span style="font-weight:700; color:#1e293b; font-size:14px; letter-spacing:0.3px;">Ide Kreatif & Gagasan Staff</span>
          <?php if ($my_ideas_count > 0): ?>
            <span class="badge badge-info ml-2" style="font-size:11px; border-radius:20px; font-weight:600; padding:4px 10px;">
              <i class="feather icon-user mr-1"></i>Ide Saya: <?= $my_ideas_count ?> (<?= $my_approved_count ?> ACC, <?= $my_pending_count ?> Pending)
            </span>
          <?php endif; ?>
        </div>
        <div>
          <a href="<?= site_url('erp/creative-ideas') ?>" class="btn btn-sm btn-primary waves-effect mr-2" style="border-radius:8px; font-size:12px; font-weight:600;">
            <i class="feather icon-plus mr-1"></i> Buat Ide Baru
          </a>
          <a href="<?= site_url('erp/creative-ideas') ?>" class="btn btn-sm btn-light-primary waves-effect" style="border-radius:8px; font-size:12px; font-weight:600;">
            Lihat Semua <i class="feather icon-arrow-right ml-1"></i>
          </a>
        </div>
      </div>
      <div class="card-body p-0">
        <?php if (empty($staff_ideas)): ?>
          <div class="text-center py-4 text-muted" style="font-size:13px;">
            <i class="feather icon-lightbulb text-warning mr-1" style="font-size:24px; display:block; margin-bottom:8px;"></i>
            Belum ada ide kreatif yang diajukan. Punya gagasan menarik untuk memajukan tim?
            <div class="mt-2">
              <a href="<?= site_url('erp/creative-ideas') ?>" class="btn btn-sm btn-primary waves-effect" style="border-radius:8px; font-size:12px; font-weight:600;">
                <i class="feather icon-plus mr-1"></i> Ajukan Ide Pertama
              </a>
            </div>
          </div>
        <?php else: ?>
          <div class="table-responsive" style="max-height:320px; overflow-y:auto;">
            <table class="table table-hover align-middle mb-0" style="font-size:13px;">
              <thead style="background:#f8fafc; position:sticky; top:0; z-index:1;">
                <tr>
                  <th class="pl-4 py-3" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7; white-space:nowrap; width:25%;">PENGIRIM</th>
                  <th class="py-3" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7; width:25%;">JUDUL IDE</th>
                  <th class="py-3" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7; width:35%;">DESKRIPSI / GAGASAN</th>
                  <th class="pr-4 py-3 text-center" style="color:#64748b; font-weight:600; font-size:11px; border-bottom:1px solid #edf2f7; white-space:nowrap; width:15%;">STATUS</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($staff_ideas as $idea): ?>
                  <?php 
                    $is_mine = (($idea['complaint_from'] ?? 0) == $user_id);
                    $staff_name = trim(($idea['first_name'] ?? '') . ' ' . ($idea['last_name'] ?? ''));
                    if (empty($staff_name)) $staff_name = 'Staff #' . $idea['complaint_from'];
                    if ($is_mine) $staff_name .= ' (Saya)';

                    $photo = !empty($idea['profile_photo']) ? $idea['profile_photo'] : 'default.jpg';
                    $avatar = base_url('uploads/users/thumb/' . $photo);
                    $desc_clean = strip_tags($idea['description']);
                    $desc_snippet = mb_strimwidth($desc_clean, 0, 80, "...");
                    $idea_date = !empty($idea['created_at']) ? date('d M Y, H:i', strtotime($idea['created_at'])) : (!empty($idea['complaint_date']) ? date('d M Y', strtotime($idea['complaint_date'])) : '-');

                    $status_val = intval($idea['status']);
                    if ($status_val === 1) {
                      $status_badge = '<span class="badge badge-light-success" style="font-size:11px;font-weight:600;padding:4px 8px;border-radius:6px;"><i class="feather icon-check-circle mr-1"></i>Disetujui</span>';
                    } elseif ($status_val === 2) {
                      $status_badge = '<span class="badge badge-light-danger" style="font-size:11px;font-weight:600;padding:4px 8px;border-radius:6px;"><i class="feather icon-x-circle mr-1"></i>Ditolak</span>';
                    } else {
                      $status_badge = '<span class="badge badge-light-warning" style="font-size:11px;font-weight:600;padding:4px 8px;border-radius:6px;"><i class="feather icon-clock mr-1"></i>Pending</span>';
                    }
                  ?>
                  <tr>
                    <td class="pl-4 py-3" style="vertical-align:middle;">
                      <div class="d-flex align-items-center">
                        <img src="<?= $avatar ?>" class="img-radius mr-2" style="width:34px;height:34px;object-fit:cover;border-radius:50%;border:1px solid #cbd5e1;flex-shrink:0;" onerror="this.onerror=null;this.src='<?= base_url('uploads/users/thumb/default.jpg') ?>'">
                        <div style="min-width:0;">
                          <strong class="d-block text-dark text-truncate <?= $is_mine ? 'text-primary' : '' ?>" style="font-size:13px; font-weight:600; line-height:1.2;" title="<?= htmlspecialchars($staff_name) ?>"><?= htmlspecialchars($staff_name) ?></strong>
                          <small class="text-muted" style="font-size:10px;"><i class="feather icon-calendar mr-1"></i><?= $idea_date ?></small>
                        </div>
                      </div>
                    </td>
                    <td class="py-3" style="vertical-align:middle;">
                      <strong class="text-dark d-block text-truncate" style="font-size:13px; font-weight:600;" title="<?= htmlspecialchars($idea['title']) ?>">
                        <?= htmlspecialchars($idea['title']) ?>
                      </strong>
                    </td>
                    <td class="py-3" style="vertical-align:middle;">
                      <span class="text-secondary small d-block text-truncate" style="font-size:12px;" title="<?= htmlspecialchars($desc_clean) ?>">
                        <?= htmlspecialchars($desc_snippet) ?>
                      </span>
                    </td>
                    <td class="pr-4 py-3 text-center" style="vertical-align:middle; white-space:nowrap;">
                      <?= $status_badge ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php
    }
}
?>
