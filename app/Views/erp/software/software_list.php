<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$is_company = ($user_info['user_type'] === 'company' || in_array('software2', staff_role_resource()));

// Statistics calculations
$total_software = count($software_list);
$categories_count = [];
foreach ($software_list as $soft) {
    $cat = $soft['category'] ?: 'Umum';
    if (!isset($categories_count[$cat])) {
        $categories_count[$cat] = 0;
    }
    $categories_count[$cat]++;
}
?>

<style>
/* Stat Cards Styles matching app/Views/erp/bugs */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; text-transform: uppercase; letter-spacing: 0.5px; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }

/* Search bar matching app/Views/erp/bugs */
.budget-searchbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.budget-searchbar input { flex:1; min-width:180px; padding:8px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; }
.budget-searchbar input:focus { border-color:#6366f1; }

.software-grid-card {
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid #f1f5f9 !important;
}
.software-grid-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(99, 102, 241, 0.1) !important;
    border-color: rgba(99, 102, 241, 0.3) !important;
}
</style>

<!-- Title block matching app/Views/erp/bugs -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        Software
      </h4>
      <?php if ($is_company): ?>
      <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-primary" style="border-radius:8px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;height:38px;padding:8px 16px;">
        <i data-feather="plus" style="width:15px;height:15px;margin-right:4px;"></i> Tambah Software
      </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Statistics Cards matching app/Views/erp/bugs -->
<div class="row mb-3">
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Software</div>
            <div class="exp-stat-value text-primary"><?= $total_software ?></div>
            <div class="exp-stat-sub">Semua program</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Office Suite</div>
            <div class="exp-stat-value text-success"><?= $categories_count['Office Suite'] ?? ($categories_count['Office'] ?? 0) ?></div>
            <div class="exp-stat-sub">Aplikasi Kantor</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Utility</div>
            <div class="exp-stat-value text-warning"><?= $categories_count['Utility'] ?? 0 ?></div>
            <div class="exp-stat-sub">Perkakas / Driver</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Browser</div>
            <div class="exp-stat-value text-info"><?= $categories_count['Browser'] ?? 0 ?></div>
            <div class="exp-stat-sub">Browser Web</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Lainnya</div>
            <div class="exp-stat-value text-secondary">
                <?php
                $others = 0;
                foreach ($categories_count as $cat => $val) {
                    if (!in_array($cat, ['Office Suite', 'Office', 'Utility', 'Browser'])) {
                        $others += $val;
                    }
                }
                echo $others;
                ?>
            </div>
            <div class="exp-stat-sub">Kategori Lain</div>
        </div>
    </div>
</div>

<!-- Inline Add Form Collapsible matching app/Views/erp/bugs -->
<?php if ($is_company): ?>
<div id="accordion">
    <div id="add_form" class="collapse add-form mb-3" data-parent="#accordion">
        <div class="card mb-3" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06); border: none;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid rgba(0,0,0,.06);">
                <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-plus mr-2 text-primary"></i>Tambah Software Baru</h5>
                <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm btn-light-secondary m-0">
                    <i class="feather icon-minus mr-1"></i> <?php echo lang('Main.xin_hide');?>
                </a>
            </div>
            <form id="add_software_form" autocomplete="off">
                <?= csrf_field() ?>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Nama Software <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" placeholder="Contoh: Microsoft Office 2019 Pro" required style="border-radius: 8px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Kategori</label>
                                <select class="form-control" name="category" style="border-radius: 8px;">
                                    <option value="Office Suite">Office Suite</option>
                                    <option value="Utility">Utility</option>
                                    <option value="Browser">Browser</option>
                                    <option value="Operating System">Operating System</option>
                                    <option value="Developer Tools">Developer Tools</option>
                                    <option value="Security">Security</option>
                                    <option value="Multimedia">Multimedia</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Icon (Feather Icon Name)</label>
                                <select class="form-control" name="icon" style="border-radius: 8px;">
                                    <option value="package">Package / Box</option>
                                    <option value="file-text">Document / Office</option>
                                    <option value="chrome">Chrome / Browser</option>
                                    <option value="globe">Globe / Internet</option>
                                    <option value="terminal">Terminal / Developer</option>
                                    <option value="shield">Shield / Security</option>
                                    <option value="archive">Archive / Zip</option>
                                    <option value="settings">Settings / Utility</option>
                                    <option value="image">Image / Graphic</option>
                                    <option value="video">Video / Multimedia</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Link Download <span class="text-danger">*</span></label>
                                <input type="url" class="form-control" name="download_link" placeholder="https://drive.google.com/uc?id=... atau link resmi" required style="border-radius: 8px;">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label class="font-weight-bold" style="font-size: 90%; color: #4e5d78;">Deskripsi Singkat</label>
                                <textarea class="form-control" name="description" rows="3" placeholder="Tuliskan keterangan singkat, petunjuk aktivasi, atau info penting lainnya..." style="border-radius: 8px;"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-right bg-white" style="border-top: 1px solid rgba(0,0,0,.06);">
                    <button type="button" data-toggle="collapse" href="#add_form" aria-expanded="false" class="btn btn-light mr-1">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Simpan Software
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Filter Bar matching app/Views/erp/bugs -->
<div class="card mb-4 border-0 shadow-sm" style="border-radius:12px; box-shadow:0 1px 4px rgba(0,0,0,.06);">
  <div class="card-body py-3">
    <div class="budget-searchbar">
      <input type="text" id="search_software" placeholder="Search software..." />
      <button class="btn btn-primary btn-sm" style="border-radius:8px; height: 38px;">
        <i data-feather="search" style="width:13px;height:13px;margin-right:4px;"></i>Search
      </button>
      <div style="width:200px;">
        <select id="filter_category" class="form-control" style="border-radius:8px;font-size:13px; height: 38px;">
          <option value="">Semua Kategori</option>
          <?php foreach(array_keys($categories_count) as $cat): ?>
              <option value="<?= esc($cat) ?>"><?= esc($cat) ?></option>
          <?php endforeach;?>
        </select>
      </div>
    </div>
  </div>
</div>

<!-- Software Download Cards Grid -->
<div class="row" id="software_grid_container">
  <?php if (!empty($software_list)): ?>
    <?php foreach ($software_list as $soft): ?>
      <div class="col-xl-4 col-md-6 col-12 mb-4 software-card-item" data-name="<?= esc(strtolower($soft['name'])) ?>" data-category="<?= esc(strtolower($soft['category'])) ?>">
        <div class="card h-100 border-0 shadow-sm software-grid-card" style="border-radius: 12px; overflow: hidden; background: #fff;">
          <div class="card-body p-4 d-flex flex-column h-100">
            <div class="d-flex align-items-start justify-content-between mb-3">
              <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center bg-light-primary text-primary mr-3" style="width: 48px; height: 48px; min-width: 48px; flex-shrink: 0; background: rgba(99, 102, 241, 0.08); color: #6366f1;">
                  <i data-feather="<?= esc($soft['icon'] ?: 'package') ?>" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                  <h6 class="mb-1 font-weight-bold" style="color: #1e293b; font-size: 15px; line-height: 1.3;"><?= esc($soft['name']) ?></h6>
                  <span class="badge" style="background: rgba(148, 163, 184, 0.1); color: #64748b; font-size: 11px; font-weight: 600; padding: 3px 8px; border-radius: 12px;">
                    <?= esc($soft['category'] ?: 'Umum') ?>
                  </span>
                </div>
              </div>
              
              <!-- Inline Action Buttons for Edit/Delete (visible to admins and staff) -->
              <?php if ($is_company): ?>
                <div style="display: flex; gap: 4px;">
                  <button type="button" class="btn btn-sm btn-icon btn-light-primary edit-software-btn" data-id="<?= $soft['id'] ?>" style="width: 28px; height: 28px; padding: 0; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; background: rgba(99, 102, 241, 0.08); border: none; color: #6366f1;">
                    <i data-feather="edit" style="width: 14px; height: 14px;"></i>
                  </button>
                  <button type="button" class="btn btn-sm btn-icon btn-light-danger delete-software-btn" data-id="<?= $soft['id'] ?>" style="width: 28px; height: 28px; padding: 0; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; background: rgba(239, 68, 68, 0.08); border: none; color: #ef4444;">
                    <i data-feather="trash-2" style="width: 14px; height: 14px;"></i>
                  </button>
                </div>
              <?php endif; ?>
            </div>

            <p class="text-secondary small mb-4 flex-grow-1" style="line-height: 1.5; font-size: 12.5px;"><?= esc($soft['description'] ?: 'Tidak ada deskripsi.') ?></p>

            <div class="mt-auto">
              <a href="<?= esc($soft['download_link']) ?>" target="_blank" class="btn btn-outline-primary btn-block btn-sm py-2 font-weight-bold d-flex align-items-center justify-content-center" style="border-radius: 8px; font-size: 13px; border-width: 1.5px; border-color: #6366f1; color: #6366f1; background: transparent; transition: all 0.2s;">
                <i data-feather="download-cloud" class="mr-2" style="width: 16px; height: 16px; stroke-width: 2.2;"></i>
                Download Software
              </a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="col-12 text-center py-5" id="no_software_placeholder">
      <div class="text-muted mb-3" style="font-size: 48px;">📦</div>
      <h5 style="color: #64748b; font-weight:600;">Belum Ada Software Tersedia</h5>
      <p class="text-secondary small">Software yang diunggah oleh admin akan muncul di halaman ini.</p>
    </div>
  <?php endif; ?>
</div>

<?php if ($is_company): ?>
  <!-- Edit Modal matching theme -->
  <div class="modal fade" id="editSoftwareModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
        <div class="modal-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9; padding: 20px;">
          <h5 class="modal-title font-weight-bold" style="color: #1e293b;">Edit Detail Software</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="edit_software_form">
          <?= csrf_field() ?>
          <input type="hidden" name="id" id="edit_software_id">
          <div class="modal-body p-4">
            <div class="row">
              <div class="col-12 mb-3">
                <label class="form-label font-weight-bold small text-secondary">Nama Software <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="name" id="edit_software_name" required style="border-radius: 8px;">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label font-weight-bold small text-secondary">Kategori</label>
                <select class="form-control" name="category" id="edit_software_category" style="border-radius: 8px;">
                    <option value="Office Suite">Office Suite</option>
                    <option value="Utility">Utility</option>
                    <option value="Browser">Browser</option>
                    <option value="Operating System">Operating System</option>
                    <option value="Developer Tools">Developer Tools</option>
                    <option value="Security">Security</option>
                    <option value="Multimedia">Multimedia</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label font-weight-bold small text-secondary">Icon (Feather Icon Name)</label>
                <select class="form-control" name="icon" id="edit_software_icon" style="border-radius: 8px;">
                  <option value="package">Package / Box</option>
                  <option value="file-text">Document / Office</option>
                  <option value="chrome">Chrome / Browser</option>
                  <option value="globe">Globe / Internet</option>
                  <option value="terminal">Terminal / Developer</option>
                  <option value="shield">Shield / Security</option>
                  <option value="archive">Archive / Zip</option>
                  <option value="settings">Settings / Utility</option>
                  <option value="image">Image / Graphic</option>
                  <option value="video">Video / Multimedia</option>
                </select>
              </div>
              <div class="col-12 mb-3">
                <label class="form-label font-weight-bold small text-secondary">Link Download <span class="text-danger">*</span></label>
                <input type="url" class="form-control" name="download_link" id="edit_software_download_link" required style="border-radius: 8px;">
              </div>
              <div class="col-12 mb-3">
                <label class="form-label font-weight-bold small text-secondary">Deskripsi Singkat</label>
                <textarea class="form-control" name="description" id="edit_software_description" rows="3" style="border-radius: 8px;"></textarea>
              </div>
            </div>
          </div>
          <div class="modal-footer bg-white" style="border-top: 1px solid #f1f5f9; padding: 15px 20px;">
            <button type="button" class="btn btn-light" data-dismiss="modal" style="border-radius: 8px; font-weight:600;">Batal</button>
            <button type="submit" class="btn btn-primary" style="border-radius: 8px; font-weight:600;">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
  // Live Search & Category Filter
  function filterSoftware() {
    var query = $('#search_software').val().toLowerCase().trim();
    var category = $('#filter_category').val().toLowerCase().trim();
    var found = 0;
    
    $('.software-card-item').each(function() {
      var name = $(this).data('name') || '';
      var cardCat = $(this).data('category') || '';
      
      var matchSearch = (name.indexOf(query) > -1 || cardCat.indexOf(query) > -1);
      var matchCat = (category === '' || cardCat === category);
      
      if (matchSearch && matchCat) {
        $(this).fadeIn(150);
        found++;
      } else {
        $(this).fadeOut(150);
      }
    });

    if (found === 0) {
      if (!$('#no_results_alert').length) {
        $('#software_grid_container').append(
          '<div class="col-12 text-center py-5" id="no_results_alert">' +
            '<div style="font-size: 36px;">🔍</div>' +
            '<h6 class="text-secondary mt-2">Tidak ada software yang cocok dengan kata kunci.</h6>' +
          '</div>'
        );
      }
      $('#no_software_placeholder').hide();
    } else {
      $('#no_results_alert').remove();
    }
  }

  $('#search_software').on('keyup', filterSoftware);
  $('#filter_category').on('change', filterSoftware);

  <?php if ($is_company): ?>
    // AJAX Add Software
    $('#add_software_form').on('submit', function(e) {
      e.preventDefault();
      var form = $(this);
      var btn = form.find('button[type="submit"]');
      
      btn.prop('disabled', true).text('Menyimpan...');

      $.ajax({
        url: '<?= site_url('erp/software/add') ?>',
        method: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function(res) {
          if (res.success) {
            toastr.success(res.message);
            setTimeout(function() {
              window.location.reload();
            }, 1000);
          } else {
            toastr.error(res.message);
            btn.prop('disabled', false).text('Simpan Software');
          }
        },
        error: function() {
          toastr.error('Terjadi kesalahan jaringan.');
          btn.prop('disabled', false).text('Simpan Software');
        }
      });
    });

    // AJAX Edit Software - Get Data
    $(document).on('click', '.edit-software-btn', function() {
      var id = $(this).data('id');
      $.ajax({
        url: '<?= site_url('erp/software/get_detail') ?>/' + id,
        method: 'GET',
        dataType: 'json',
        success: function(res) {
          if (res.success) {
            $('#edit_software_id').val(res.data.id);
            $('#edit_software_name').val(res.data.name);
            $('#edit_software_category').val(res.data.category);
            $('#edit_software_icon').val(res.data.icon);
            $('#edit_software_download_link').val(res.data.download_link);
            $('#edit_software_description').val(res.data.description);
            $('#editSoftwareModal').modal('show');
          } else {
            toastr.error(res.message || 'Gagal mengambil data.');
          }
        }
      });
    });

    // AJAX Edit Software - Submit Data
    $('#edit_software_form').on('submit', function(e) {
      e.preventDefault();
      var form = $(this);
      var btn = form.find('button[type="submit"]');
      btn.prop('disabled', true).text('Menyimpan...');

      $.ajax({
        url: '<?= site_url('erp/software/update') ?>',
        method: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function(res) {
          if (res.success) {
            toastr.success(res.message);
            setTimeout(function() {
              window.location.reload();
            }, 1000);
          } else {
            toastr.error(res.message);
            btn.prop('disabled', false).text('Simpan Perubahan');
          }
        },
        error: function() {
          toastr.error('Terjadi kesalahan jaringan.');
          btn.prop('disabled', false).text('Simpan Perubahan');
        }
      });
    });

    // AJAX Delete Software
    $(document).on('click', '.delete-software-btn', function() {
      var id = $(this).data('id');
      if (confirm('Apakah Anda yakin ingin menghapus software ini?')) {
        $.ajax({
          url: '<?= site_url('erp/software/delete') ?>',
          method: 'POST',
          data: {
            id: id,
            <?= csrf_token() ?>: '<?= csrf_hash() ?>'
          },
          dataType: 'json',
          success: function(res) {
            if (res.success) {
              toastr.success(res.message);
              setTimeout(function() {
                window.location.reload();
              }, 1000);
            } else {
              toastr.error(res.message);
            }
          }
        });
      }
    });
  <?php endif; ?>
});
</script>
