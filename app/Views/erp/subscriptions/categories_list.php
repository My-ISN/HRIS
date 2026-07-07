<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$UsersModel = new UsersModel();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$can_add = ($user_info['user_type'] === 'company' || in_array('subscription2', staff_role_resource()));
$can_edit = ($user_info['user_type'] === 'company' || in_array('subscription3', staff_role_resource()));
$can_delete = ($user_info['user_type'] === 'company' || in_array('subscription4', staff_role_resource()));
?>

<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Kategori Langganan
      </h4>
      <div class="d-flex align-items-center">
        <a href="<?= site_url('erp/subscriptions'); ?>" class="btn btn-light-secondary mr-2" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
          <i data-feather="arrow-left" style="width:15px;height:15px;margin-right:4px;"></i> Kembali ke Masa Aktif
        </a>
        <?php if ($can_add): ?>
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
          <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Tambah Kategori
        </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Add Category Collapsible Form -->
<?php if ($can_add): ?>
<div id="accordion" class="mb-3">
    <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
        <div class="card mb-3" style="border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: none;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
                <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-plus mr-2 text-primary"></i>Tambah Kategori Baru</h5>
                <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0">
                    <i class="feather icon-minus mr-1"></i> Tutup Form
                </a>
            </div>
            <?php $attributes = array('name' => 'add_category_form', 'id' => 'add_category_form', 'autocomplete' => 'off');?>
            <?php echo form_open('erp/subscriptions/add_category', $attributes);?>
            <input type="hidden" name="type" value="add_record">
            <input type="hidden" name="token" value="<?php echo uencode(0);?>">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="category_name" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Kategori <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="Contoh: Paket HP / Internet, Iklan Google, SaaS / AI" name="category_name" type="text" required>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
                <button type="button" class="btn btn-light mr-1" data-toggle="collapse" href="#add_form" aria-expanded="false">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary">
                    Simpan
                </button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Categories List Table -->
<div class="card" style="border-radius: 12px; border: none; box-shadow: 0 2px 12px rgba(0,0,0,.05); overflow: hidden;">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-items-center mb-0" style="font-size: 13px;">
        <thead class="bg-light text-muted" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">
          <tr>
            <th width="80" style="padding: 16px 24px;">#</th>
            <th style="padding: 16px 24px;">Nama Kategori</th>
            <th style="padding: 16px 24px;">Tanggal Dibuat</th>
            <th width="120" class="text-right" style="padding: 16px 24px;">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <?php if (count($categories) > 0): ?>
            <?php foreach ($categories as $i => $cat): ?>
              <tr>
                <td class="text-muted" style="padding: 16px 24px;"><?= $i + 1 ?></td>
                <td style="padding: 16px 24px;">
                  <strong class="text-dark" style="font-size: 105%;"><?= esc($cat['category_name']) ?></strong>
                </td>
                <td style="padding: 16px 24px;">
                  <span class="text-muted"><?= $cat['created_at'] ? date('d M Y H:i', strtotime($cat['created_at'])) : '-' ?></span>
                </td>
                <td class="text-right" style="padding: 16px 24px;">
                  <?php if ($can_edit): ?>
                  <span data-toggle="tooltip" data-placement="top" title="Edit">
                      <button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light edit-cat-btn" data-field_id="<?= uencode($cat['category_id']) ?>">
                          <i class="feather icon-edit"></i>
                      </button>
                  </span>
                  <?php endif; ?>
                  <?php if ($can_delete): ?>
                  <span data-toggle="tooltip" data-placement="top" title="Hapus">
                      <button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete-cat-btn" data-record-id="<?= uencode($cat['category_id']) ?>">
                          <i class="feather icon-trash-2"></i>
                      </button>
                  </span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="4" class="text-center py-5 text-muted">
                <i class="feather icon-folder" style="font-size: 32px; display: block; margin-bottom: 8px; opacity: 0.5;"></i>
                Belum ada kategori terdaftar.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    // Submit Add Category AJAX
    $("#add_category_form").submit(function(e) {
        e.preventDefault();
        var obj = $(this);
        $.ajax({
            type: "POST",
            url: e.target.action,
            data: obj.serialize(),
            cache: false,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                } else {
                    toastr.success(JSON.result);
                    setTimeout(function(){
                        window.location.reload();
                    }, 1000);
                }
            }
        });
    });

    // Open Edit Dialog Modal
    $(document).on('click', '.edit-cat-btn', function() {
        var field_id = $(this).data('field_id');
        $.ajax({
            url: "<?= site_url('erp/subscriptions/dialog_category') ?>",
            type: "GET",
            data: { field_id: field_id },
            success: function(response) {
                if (response && response.length > 0) {
                    $("#ajax_view_modal").html(response);
                    $('.view-modal-data').modal('show');
                } else {
                    toastr.error('Error loading category details');
                }
            }
        });
    });

    // Delete Category sweetalert Trigger
    $(document).on('click', '.delete-cat-btn', function() {
        var record_id = $(this).data('record-id');
        Swal.fire({
            title: "Apakah Anda yakin?",
            text: "Kategori ini akan dihapus permanen!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Ya, Hapus!",
            cancelButtonText: "Batal"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    type: "POST",
                    url: "<?= site_url('erp/subscriptions/delete_category') ?>",
                    data: {
                        _token: record_id,
                        type: 'delete_record',
                        '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
                    },
                    cache: false,
                    success: function(JSON) {
                        if (JSON.error != '') {
                            toastr.error(JSON.error);
                            Swal.fire("Error", JSON.error, "error");
                        } else {
                            toastr.success(JSON.result);
                            Swal.fire("Terhapus!", "Kategori berhasil dihapus.", "success");
                            setTimeout(function(){
                                window.location.reload();
                            }, 1000);
                        }
                    }
                });
            }
        });
    });
});
</script>
