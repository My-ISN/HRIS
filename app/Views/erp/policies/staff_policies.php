<?php
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\PolicyModel;
use App\Models\PolicyCategoryModel;

$UsersModel          = new UsersModel();
$PolicyModel         = new PolicyModel();
$PolicyCategoryModel = new PolicyCategoryModel();

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = ($user_info['user_type'] === 'company') ? $usession['sup_user_id'] : $user_info['company_id'];

// Ambil kategori dari DB
$db_cats   = $PolicyCategoryModel->getByCompany((int)$company_id);
$cat_count = [];
foreach ($PolicyModel->where('company_id', $company_id)->findAll() as $p) {
    $cid = $p['category_id'] ?? 0;
    $cat_count[$cid] = ($cat_count[$cid] ?? 0) + 1;
}

$badge_colors = ['primary','success','info','warning','danger','secondary','dark'];
?>

<?php if (in_array('news1',staff_role_resource())||in_array('department1',staff_role_resource())||in_array('designation1',staff_role_resource())||in_array('policy1',staff_role_resource())||$user_info['user_type']=='company'): ?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if(in_array('department1',staff_role_resource())||$user_info['user_type']=='company'): ?>
    <li class="nav-item clickable"><a href="<?= site_url('erp/departments-list') ?>" class="mb-3 nav-link">
      <span class="sw-done-icon feather icon-check-circle"></span><span class="sw-icon feather icon-align-justify"></span>
      <?= lang('Dashboard.left_department') ?><div class="text-muted small"><?= lang('Main.xin_set_up') ?> <?= lang('Dashboard.left_departments') ?></div>
    </a></li>
    <?php endif; ?>
    <?php if(in_array('designation1',staff_role_resource())||$user_info['user_type']=='company'): ?>
    <li class="nav-item clickable"><a href="<?= site_url('erp/designation-list') ?>" class="mb-3 nav-link">
      <span class="sw-done-icon feather icon-check-circle"></span><span class="sw-icon feather icon-list"></span>
      <?= lang('Dashboard.left_designation') ?><div class="text-muted small"><?= lang('Main.xin_set_up') ?> <?= lang('Dashboard.left_designations') ?></div>
    </a></li>
    <?php endif; ?>
    <?php if(in_array('news1',staff_role_resource())||$user_info['user_type']=='company'): ?>
    <li class="nav-item clickable"><a href="<?= site_url('erp/news-list') ?>" class="mb-3 nav-link">
      <span class="sw-done-icon feather icon-check-circle"></span><span class="sw-icon feather icon-speaker"></span>
      <?= lang('Dashboard.left_announcements') ?><div class="text-muted small"><?= lang('Main.xin_set_up') ?> <?= lang('Dashboard.left_announcements') ?></div>
    </a></li>
    <?php endif; ?>
    <?php if(in_array('policy1',staff_role_resource())||$user_info['user_type']=='company'): ?>
    <li class="nav-item active"><a href="<?= site_url('erp/policies-list') ?>" class="mb-3 nav-link">
      <span class="sw-done-icon feather icon-check-circle"></span><span class="sw-icon feather icon-pocket"></span>
      <?= lang('Dashboard.header_policies') ?><div class="text-muted small"><?= lang('Main.xin_set_up') ?> <?= lang('Dashboard.header_policies') ?></div>
    </a></li>
    <?php endif; ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<?php endif; ?>

<!-- ══ FILTER KATEGORI ═════════════════════════════════════════════ -->
<div class="d-flex flex-wrap align-items-center mb-3" style="gap:6px;">
  <button class="btn btn-primary btn-sm btn-filter-cat active" data-cat="" style="border-radius:20px;">
    <i class="feather icon-grid mr-1"></i>Semua
  </button>
  <?php foreach ($db_cats as $c): ?>
  <button class="btn btn-light btn-sm btn-filter-cat" data-cat="<?= $c['category_id'] ?>" style="border-radius:20px;">
    <span class="badge badge-<?= esc($c['color']) ?> mr-1"><?= $cat_count[$c['category_id']] ?? 0 ?></span>
    <?= esc($c['name']) ?>
  </button>
  <?php endforeach; ?>
  <?php if ($user_info['user_type'] === 'company' || in_array('policy2', staff_role_resource())): ?>
  <button class="btn btn-outline-secondary btn-sm ml-auto" data-toggle="modal" data-target="#modalKategori" style="border-radius:20px;">
    <i class="feather icon-settings mr-1"></i>Kelola Kategori
  </button>
  <?php endif; ?>
</div>

<div class="row m-b-1">
  <?php if (in_array('policy2',staff_role_resource())||$user_info['user_type']=='company'): ?>
  <!-- ══ FORM TAMBAH POLICY ════════════════════════════════════════ -->
  <div class="col-md-4">
    <div class="card">
      <div class="card-header with-elements">
        <h5><?= lang('Main.xin_add_new') ?> <?= lang('Dashboard.header_policy') ?></h5>
      </div>
      <?= form_open_multipart('erp/policies/add_policy', ['name'=>'add_policy','id'=>'xin-form','autocomplete'=>'off'], ['user_id'=>1,'type'=>'add_record']) ?>
      <div class="card-body">
        <div class="form-group">
          <label>Kategori <span class="text-danger">*</span></label>
          <select class="form-control" name="category_id" id="sel-category" required>
            <option value="">— Pilih Kategori —</option>
            <?php foreach ($db_cats as $c): ?>
            <option value="<?= $c['category_id'] ?>">
              <?= esc($c['name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
          <small>
            <a href="#" data-toggle="modal" data-target="#modalKategori" class="text-primary">
              <i class="feather icon-plus-circle mr-1"></i>Tambah kategori baru
            </a>
          </small>
        </div>
        <div class="form-group">
          <label><?= lang('Dashboard.xin_title') ?> <span class="text-danger">*</span></label>
          <input type="text" class="form-control" name="title" placeholder="<?= lang('Dashboard.xin_title') ?>">
        </div>
        <div class="form-group">
          <label><?= lang('Main.xin_description') ?> <span class="text-danger">*</span></label>
          <textarea class="form-control" name="description" rows="3" placeholder="<?= lang('Main.xin_description') ?>"></textarea>
        </div>
        <div class="form-group">
          <label><?= lang('Main.xin_attachment') ?></label>
          <div class="custom-file">
            <input type="file" class="custom-file-input" id="attachment" name="attachment" accept=".jpg,.jpeg,.png,.gif,.pdf">
            <label class="custom-file-label" for="attachment"><?= lang('Main.xin_choose_file') ?></label>
          </div>
          <small class="text-muted">JPG, PNG, atau PDF — maks. 5MB</small>
          <div id="file-preview" class="mt-2" style="display:none;">
            <div class="d-flex align-items-center p-2 rounded" style="background:#f8f9fa;border:1px solid #e0e0e0;">
              <i id="preview-icon" class="feather mr-2" style="font-size:18px;"></i>
              <span id="preview-name" class="small text-muted"></span>
            </div>
          </div>
        </div>
      </div>
      <div class="card-footer text-right">
        <button type="submit" class="btn btn-primary ladda-button" data-style="zoom-in">
          <span class="ladda-label"><?= lang('Main.xin_save') ?></span>
        </button>
      </div>
      <?= form_close() ?>
    </div>
  </div>
  <?php $colmdval = 'col-md-8'; ?>
  <?php else: $colmdval = 'col-md-12'; ?>
  <?php endif; ?>

  <!-- ══ TABEL ════════════════════════════════════════════════════ -->
  <div class="<?= $colmdval ?>">
    <div class="card user-profile-list">
      <div class="card-header d-flex align-items-center justify-content-between">
        <h5><?= lang('Main.xin_list_all') ?> <?= lang('Dashboard.header_policies') ?></h5>
        <?php if (in_array('policy5',staff_role_resource())||$user_info['user_type']=='company'): ?>
        <div class="card-header-right">
          <a href="<?= site_url('erp/all-policies') ?>" class="btn waves-effect waves-light btn-primary btn-sm m-0">
            <i class="feather icon-eye mr-1"></i><?= lang('Dashboard.xin_view_policies') ?>
          </a>
        </div>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="datatables-demo table table-striped table-bordered" id="xin_table">
            <thead>
              <tr>
                <th><?= lang('Dashboard.xin_title') ?></th>
                <th width="130">Kategori</th>
                <th width="110"><?= lang('Main.xin_created_at') ?></th>
                <th width="130"><?= lang('Main.xin_added_by') ?></th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ══ MODAL KELOLA KATEGORI ═══════════════════════════════════════ -->
<div class="modal fade" id="modalKategori" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-md" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="feather icon-tag mr-2"></i>Kelola Kategori</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <!-- Form tambah -->
        <div class="card border mb-3">
          <div class="card-body py-3">
            <h6 class="mb-3 font-weight-bold">Tambah Kategori Baru</h6>
            <div class="row align-items-end">
              <div class="col-md-5">
                <label class="small text-muted mb-1">Nama Kategori</label>
                <input type="text" class="form-control form-control-sm" id="new-cat-name" placeholder="contoh: SOP Operasional">
              </div>
              <div class="col-md-4">
                <label class="small text-muted mb-1">Warna Badge</label>
                <select class="form-control form-control-sm" id="new-cat-color">
                  <option value="primary">🔵 Biru (primary)</option>
                  <option value="success">🟢 Hijau (success)</option>
                  <option value="info">🩵 Cyan (info)</option>
                  <option value="warning">🟡 Kuning (warning)</option>
                  <option value="danger">🔴 Merah (danger)</option>
                  <option value="secondary">⚫ Abu (secondary)</option>
                  <option value="dark">🖤 Hitam (dark)</option>
                </select>
              </div>
              <div class="col-md-3">
                <button type="button" class="btn btn-primary btn-sm btn-block" id="btn-add-cat">
                  <i class="feather icon-plus mr-1"></i>Tambah
                </button>
              </div>
            </div>
            <!-- Preview badge -->
            <div class="mt-2" id="badge-preview" style="display:none;">
              Preview: <span id="preview-badge" class="badge badge-primary ml-1">nama</span>
            </div>
          </div>
        </div>

        <!-- Tabel kategori existing -->
        <h6 class="font-weight-bold mb-2">Kategori yang Ada</h6>
        <div class="table-responsive">
          <table class="table table-sm table-bordered" id="tbl-categories">
            <thead class="thead-light">
              <tr>
                <th>Nama</th>
                <th width="100">Warna</th>
                <th width="100">Dibuat</th>
                <th width="60">Hapus</th>
              </tr>
            </thead>
            <tbody id="cat-tbody">
              <tr><td colspan="4" class="text-center text-muted">Loading...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- ══ EDIT MODAL ════════════════════════════════════════════════== -->
<div class="modal fade edit-modal-data" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content" id="edit-modal-content">
      <div class="text-center p-4"><i class="feather icon-loader"></i></div>
    </div>
  </div>
</div>

<!-- ══ DELETE MODAL ══════════════════════════════════════════════== -->
<div class="modal fade delete-modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title text-danger"><i class="feather icon-trash-2 mr-2"></i><?= lang('Main.xin_delete') ?></h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <p><?= lang('Main.xin_delete_confirmation') ?></p>
        <input type="hidden" id="delete_record_id">
        <?= csrf_field() ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light btn-sm" data-dismiss="modal"><?= lang('Main.xin_close') ?></button>
        <button type="button" class="btn btn-danger btn-sm" id="btn-confirm-delete">
          <i class="feather icon-trash-2 mr-1"></i><?= lang('Main.xin_delete') ?>
        </button>
      </div>
    </div>
  </div>
</div>

<style>
.btn-filter-cat { transition:all .2s; }
.btn-filter-cat.active { font-weight:600; box-shadow:0 2px 8px rgba(0,0,0,.12); }
</style>

<script>
$(document).ready(function() {

  var currentCat = '';

  // ── DataTable ──────────────────────────────────────────────────
  var xin_table = $('#xin_table').DataTable({
    ajax: {
      url: '<?= site_url("erp/policies/policies_list") ?>',
      type: 'GET',
      data: function(d) { d.category_id = currentCat; }
    },
    columns: [{ data:0 },{ data:1 },{ data:2 },{ data:3 }],
    language: {
      lengthMenu: dt_lengthMenu, zeroRecords: dt_zeroRecords, info: dt_info,
      infoEmpty: dt_infoEmpty, infoFiltered: dt_infoFiltered, search: dt_search,
      paginate: { first: dt_first, previous: dt_previous, next: dt_next, last: dt_last }
    },
    fnDrawCallback: function() { $('[data-toggle="tooltip"]').tooltip(); }
  });

  // ── Filter kategori ────────────────────────────────────────────
  $(document).on('click', '.btn-filter-cat', function() {
    $('.btn-filter-cat').removeClass('active');
    $(this).addClass('active');
    currentCat = $(this).data('cat');
    xin_table.ajax.reload();
  });

  // ── File preview ───────────────────────────────────────────────
  $('#attachment').change(function() {
    var file = this.files[0];
    if (!file) { $('#file-preview').hide(); return; }
    var isPdf = file.type === 'application/pdf';
    $('#preview-icon').attr('class', 'feather mr-2 ' + (isPdf ? 'icon-file-text text-danger' : 'icon-image text-primary'));
    $('#preview-name').text(file.name + ' (' + (file.size/1024).toFixed(1) + ' KB)');
    $('#file-preview').show();
    $(this).next('.custom-file-label').text(file.name);
  });

  // ── Add policy ────────────────────────────────────────────────
  $('#xin-form').submit(function(e) {
    e.preventDefault();
    var fd = new FormData(this);
    fd.append('is_ajax', 1);
    fd.append('type', 'add_record');
    fd.append($('input[name="<?= csrf_token() ?>"]').attr('name'), $('input[name="<?= csrf_token() ?>"]').val());
    $.ajax({
      url: '<?= site_url("erp/policies/add_policy") ?>',
      type:'POST', data:fd, contentType:false, cache:false, processData:false,
      success: function(res) {
        if (res.error) { toastr.error(res.error); }
        else {
          xin_table.ajax.reload(function() { toastr.success(res.result); }, true);
          $('#xin-form')[0].reset();
          $('#file-preview').hide();
          $('.custom-file-label').text('<?= lang("Main.xin_choose_file") ?>');
        }
        $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
        Ladda.stopAll();
      }
    });
  });

  // ── Edit modal ─────────────────────────────────────────────────
  $(document).on('click', '[data-target=".edit-modal-data"]', function() {
    var fid = $(this).data('field_id');
    $('#edit-modal-content').html('<div class="text-center p-4"><i class="feather icon-loader"></i></div>');
    $.get('<?= site_url("erp/policies/read_policy") ?>', { data:'policy', field_id: fid }, function(html) {
      $('#edit-modal-content').html(html);
      $('#edit_policy').off('submit').on('submit', function(e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.append('is_ajax',1); fd.append('type','edit_record');
        fd.append($('input[name="<?= csrf_token() ?>"]').attr('name'), $('input[name="<?= csrf_token() ?>"]').val());
        $.ajax({
          url: '<?= site_url("erp/policies/update_policy") ?>',
          type:'POST', data:fd, contentType:false, cache:false, processData:false,
          success: function(res) {
            if (res.error) { toastr.error(res.error); }
            else { xin_table.ajax.reload(function() { toastr.success(res.result); }, true); $('.edit-modal-data').modal('hide'); }
            $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
            Ladda.stopAll();
          }
        });
      });
    });
  });

  // ── Delete policy ──────────────────────────────────────────────
  $(document).on('click', '.delete', function() { $('#delete_record_id').val($(this).data('record-id')); });
  $('#btn-confirm-delete').click(function() {
    $.post('<?= site_url("erp/policies/delete_policy") ?>', {
      type:'delete_record', _token: $('#delete_record_id').val(),
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
    }, function(res) {
      if (res.error) toastr.error(res.error);
      else { xin_table.ajax.reload(function() { toastr.success(res.result); }, true); $('.delete-modal').modal('hide'); }
      $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
    }, 'json');
  });

  // ══ KELOLA KATEGORI ══════════════════════════════════════════════

  // Load kategori ke modal
  function loadCategories() {
    $.get('<?= site_url("erp/policies/category_list") ?>', function(res) {
      var tbody = $('#cat-tbody').empty();
      if (!res.data || res.data.length === 0) {
        tbody.html('<tr><td colspan="4" class="text-center text-muted">Belum ada kategori.</td></tr>');
        return;
      }
      res.data.forEach(function(row) {
        tbody.append('<tr><td>' + row[0] + '</td><td>' + row[1] + '</td><td>' + row[2] + '</td><td>' + row[3] + '</td></tr>');
      });
    }, 'json');
  }
  $('#modalKategori').on('show.bs.modal', function() { loadCategories(); });

  // Badge preview
  $('#new-cat-name, #new-cat-color').on('input change', function() {
    var name  = $('#new-cat-name').val().trim();
    var color = $('#new-cat-color').val();
    if (name) {
      $('#preview-badge').attr('class', 'badge badge-' + color + ' ml-1').text(name);
      $('#badge-preview').show();
    } else {
      $('#badge-preview').hide();
    }
  });

  // Tambah kategori
  $('#btn-add-cat').click(function() {
    var name  = $('#new-cat-name').val().trim();
    var color = $('#new-cat-color').val();
    if (!name) { toastr.warning('Nama kategori tidak boleh kosong'); return; }
    $(this).prop('disabled', true);
    var self = this;
    $.post('<?= site_url("erp/policies/add_category") ?>', {
      name: name, color: color,
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
    }, function(res) {
      if (res.error) {
        toastr.error(res.error);
      } else {
        toastr.success(res.result);
        $('#new-cat-name').val('');
        $('#badge-preview').hide();
        loadCategories();
        // Tambah ke dropdown form + filter bar
        var opt = '<option value="' + res.category_id + '">' + res.name + '</option>';
        $('#sel-category').append(opt);
        var btn = '<button class="btn btn-light btn-sm btn-filter-cat" data-cat="' + res.category_id + '" style="border-radius:20px;"><span class="badge badge-' + res.color + ' mr-1">0</span>' + res.name + '</button>';
        $('.btn-filter-cat').last().before(btn);
      }
      $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
      $(self).prop('disabled', false);
    }, 'json');
  });

  // Hapus kategori
  $(document).on('click', '.btn-delete-cat', function() {
    var id   = $(this).data('id');
    var name = $(this).data('name');
    if (!confirm('Hapus kategori "' + name + '"?')) return;
    $.post('<?= site_url("erp/policies/delete_category") ?>', {
      type:'delete_record', _token: id,
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val()
    }, function(res) {
      if (res.error) { toastr.error(res.error); }
      else { toastr.success(res.result); loadCategories(); xin_table.ajax.reload(); }
      $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
    }, 'json');
  });

});
</script>
