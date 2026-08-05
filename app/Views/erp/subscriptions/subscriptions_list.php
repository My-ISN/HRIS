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

<style>
/* Stat Cards Styles */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

/* Search bar */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar input { flex:1; min-width:180px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.budget-searchbar input:focus { border-color: var(--theme-indicator, #6366f1); }
</style>

<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Masa Aktif Langganan
      </h4>
      <div class="d-flex align-items-center">
        <a href="<?= site_url('erp/subscriptions/categories'); ?>" class="btn btn-light-secondary mr-2" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
          <i data-feather="settings" style="width:15px;height:15px;margin-right:4px;"></i> Kelola Kategori
        </a>
        <?php if ($can_add): ?>
        <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
          <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Tambah Langganan
        </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards -->
<div class="row mb-3">
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Langganan</div>
            <div class="exp-stat-value text-primary"><?= $total ?></div>
            <div class="exp-stat-sub">Semua paket/iklan</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Aktif</div>
            <div class="exp-stat-value text-success"><?= $active ?></div>
            <div class="exp-stat-sub">Masih berlaku</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Akan Habis (<= 14 Hari)</div>
            <div class="exp-stat-value text-warning"><?= $expiring_soon ?></div>
            <div class="exp-stat-sub">Segera berakhir</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Habis / Expired</div>
            <div class="exp-stat-value text-danger"><?= $expired ?></div>
            <div class="exp-stat-sub">Perlu perpanjangan</div>
        </div>
    </div>
</div>

<!-- Add Subscription Collapsible Form -->
<?php if ($can_add): ?>
<div id="accordion">
    <div id="add_form" class="collapse add-form" data-parent="#accordion" style="">
        <div class="card mb-3" style="border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: none;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
                <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-calendar mr-2 text-primary"></i>Tambah Tracking Masa Aktif</h5>
                <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0">
                    <i class="feather icon-minus mr-1"></i> Tutup Form
                </a>
            </div>
            <?php $attributes = array('name' => 'add_subscription_form', 'id' => 'add_subscription_form', 'autocomplete' => 'off');?>
            <?php echo form_open('erp/subscriptions/add_subscription', $attributes);?>
            <input type="hidden" name="type" value="add_record">
            <input type="hidden" name="token" value="<?php echo uencode(0);?>">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="title" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Langganan / Paket / Iklan <span class="text-danger">*</span></label>
                            <input class="form-control" placeholder="Contoh: Paket HP Bulanan, Iklan Google Ads, Langganan Gemini" name="title" type="text" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="category" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Kategori <span class="text-danger">*</span></label>
                            <select name="category" id="category" class="form-control" data-plugin="select_hrm">
                                <option value="">Pilih Kategori</option>
                                <?php foreach($categories_list as $cat): ?>
                                    <option value="<?= esc($cat['category_name']) ?>"><?= esc($cat['category_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="price" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Biaya / Harga Langganan (Rp)</label>
                            <input class="form-control" placeholder="Contoh: 150000" name="price" type="number" step="0.01">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="start_date" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input class="form-control date" placeholder="Pilih Tanggal Mulai" name="start_date" type="text" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="end_date" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Tanggal Berakhir / Habis <span class="text-danger">*</span></label>
                            <input class="form-control date" placeholder="Pilih Tanggal Berakhir" name="end_date" type="text" required>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="description" class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Keterangan / Detail Tambahan</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Tulis catatan di sini..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
                <button type="reset" class="btn btn-light mr-1" data-toggle="collapse" href="#add_form" aria-expanded="false">
                    Reset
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

<!-- Filter Bar -->
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <form method="GET" action="<?= site_url('erp/subscriptions') ?>">
        <div class="budget-searchbar">
          <input type="text" name="search" id="search_sub" placeholder="Cari langganan..." value="<?= esc($search) ?>" />
          <div style="width:200px;">
            <select name="category" id="filter_category" class="form-control" style="border-radius:8px;font-size:13px;">
              <option value="">Semua Kategori</option>
              <?php foreach($categories_list as $cat): ?>
                  <option value="<?= esc($cat['category_name']) ?>" <?= $category_filter===$cat['category_name']?'selected':'' ?>><?= esc($cat['category_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-sm" style="border-radius:8px;height:38px;">
            <i data-feather="search" style="width:13px;height:13px;margin-right:4px;"></i>Filter
          </button>
          <?php if (!empty($search) || !empty($category_filter)): ?>
            <a href="<?= site_url('erp/subscriptions') ?>" class="btn btn-light-secondary btn-sm" style="border-radius:8px;height:38px;display:inline-flex;align-items:center;">
              Clear
            </a>
          <?php endif; ?>
        </div>
    </form>
  </div>
</div>

<!-- Subscriptions Table -->
<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <table class="table table-hover mb-0" id="subscriptionsTable">
      <thead class="thead-light">
        <tr>
          <th style="width:50px">#</th>
          <th>Nama Langganan</th>
          <th>Kategori</th>
          <th>Biaya</th>
          <th>Tanggal Mulai</th>
          <th>Masa Aktif Habis</th>
          <th>Sisa Waktu</th>
          <th style="width:100px" class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php 
        $today = date('Y-m-d');
        foreach ($subscriptions as $i => $s):
            $days_left = null;
            $status_badge = '';
            
            $end_time = strtotime($s['end_date']);
            $today_time = strtotime($today);
            
            if ($end_time < $today_time) {
                $diff_past = $today_time - $end_time;
                $days_passed = (int)round($diff_past / (60 * 60 * 24));
                if ($days_passed <= 0) $days_passed = 1;
                $status_badge = '<span class="badge badge-light-danger px-2.5 py-1 rounded-pill">Expire / Telah ' . $days_passed . ' Hari</span>';
            } else {
                $diff = $end_time - $today_time;
                $days_left = round($diff / (60 * 60 * 24));
                if ($days_left <= 14) {
                    $status_badge = '<span class="badge badge-light-warning px-2.5 py-1 rounded-pill">Sisa ' . $days_left . ' Hari</span>';
                } else {
                    $status_badge = '<span class="badge badge-light-success px-2.5 py-1 rounded-pill">Sisa ' . $days_left . ' Hari</span>';
                }
            }
        ?>
        <tr>
          <td class="text-muted"><?= $i + 1 ?></td>
          <td>
            <span class="font-weight-bold text-dark"><?= esc($s['title']) ?></span>
            <?php if (!empty($s['description'])): ?>
              <div style="max-width: 320px; white-space: pre-line; word-break: break-word; line-height: 1.4;" class="text-muted small mt-1">
                <?= esc($s['description']) ?>
              </div>
            <?php endif; ?>
          </td>
          <td><span class="badge badge-light-secondary"><?= esc($s['category']) ?></span></td>
          <td class="font-weight-600">Rp <?= number_format($s['price'], 0, ',', '.') ?></td>
          <td><small class="text-muted"><?= date('d M Y', strtotime($s['start_date'])) ?></small></td>
          <td><span class="font-weight-600 text-danger"><?= date('d M Y', strtotime($s['end_date'])) ?></span></td>
          <td><?= $status_badge ?></td>
          <td class="text-right">
            <?php if ($can_edit): ?>
            <span data-toggle="tooltip" data-placement="top" title="Perpanjang">
                <button type="button" class="btn icon-btn btn-sm btn-light-success waves-effect waves-light renew-sub-btn" data-field_id="<?= uencode($s['subscription_id']) ?>">
                    <i class="feather icon-repeat"></i>
                </button>
            </span>
            <span data-toggle="tooltip" data-placement="top" title="Edit">
                <button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light edit-sub-btn" data-field_id="<?= uencode($s['subscription_id']) ?>">
                    <i class="feather icon-edit"></i>
                </button>
            </span>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <span data-toggle="tooltip" data-placement="top" title="Hapus">
                <button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete-sub-btn" data-record-id="<?= uencode($s['subscription_id']) ?>">
                    <i class="feather icon-trash-2"></i>
                </button>
            </span>
            <?php endif; ?>
            <?php if (!$can_edit && !$can_delete): ?>
              <span class="text-muted small">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($subscriptions)): ?>
          <tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada data langganan ditemukan.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Page Ajax Scripts -->
<script type="text/javascript">
$(document).ready(function() {
    // Init Datepicker
    if (typeof $.fn.datepicker !== 'undefined') {
        $('.date').datepicker({
            format: 'yyyy-mm-dd',
            todayHighlight: true,
            autoclose: true
        });
    }

    // Add Subscription AJAX Submission
    $("#add_subscription_form").submit(function(e) {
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
                    $('#add_form').collapse('hide');
                    setTimeout(function(){
                        window.location.reload();
                    }, 1000);
                }
            }
        });
    });

    // Renew Subscription Button Trigger
    $(document).on('click', '.renew-sub-btn', function() {
        var field_id = $(this).data('field_id');
        $.ajax({
            url: "<?= site_url('erp/subscriptions/renew_dialog') ?>",
            type: "GET",
            data: { field_id: field_id },
            success: function(response) {
                if (response && response.length > 0) {
                    $("#ajax_view_modal").html(response);
                    $('.view-modal-data').modal('show');
                } else {
                    toastr.error('Error loading renewal details');
                }
            }
        });
    });

    // Edit Subscription Button Trigger
    $(document).on('click', '.edit-sub-btn', function() {
        var field_id = $(this).data('field_id');
        $.ajax({
            url: "<?= site_url('erp/subscriptions/dialog_subscription') ?>",
            type: "GET",
            data: { field_id: field_id },
            success: function(response) {
                if (response && response.length > 0) {
                    $("#ajax_view_modal").html(response);
                    $('.view-modal-data').modal('show');
                } else {
                    toastr.error('Error loading subscription details');
                }
            }
        });
    });

    // Delete Subscription sweetalert Trigger
    $(document).on('click', '.delete-sub-btn', function() {
        var record_id = $(this).data('record-id');
        Swal.fire({
            title: "Apakah Anda yakin?",
            text: "Data tracking langganan ini akan dihapus permanen!",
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
                    url: "<?= site_url('erp/subscriptions/delete_subscription') ?>",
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
                            Swal.fire("Terhapus!", "Data langganan berhasil dihapus.", "success");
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
