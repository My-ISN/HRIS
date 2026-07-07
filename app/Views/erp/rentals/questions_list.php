<style>
.question-card {
  background:#fff;
  border-radius:12px;
  box-shadow:0 2px 8px rgba(0,0,0,.06);
  border: none;
  margin-bottom: 24px;
}
.badge-category {
  display: inline-block;
  padding: 4px 8px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
}
.badge-category.kurir      { background: #E6FAF5; color: #00C896; }
.badge-category.laptop     { background: #E3F2FD; color: #1E88E5; }
.badge-category.data_diri  { background: #FFF3E0; color: #F57C00; }
.badge-category.saran      { background: #FCE4EC; color: #E91E63; }

.badge-type {
  display: inline-block;
  padding: 4px 8px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
}
.badge-type.rating { background: #FFF8E1; color: #FFB800; }
.badge-type.text { background: #EDE9FF; color: #6C3CE1; }
</style>

<div class="row align-items-center mb-3">
  <div class="col-md-6">
    <a href="<?= site_url('erp/rental-reviews'); ?>" class="btn btn-sm btn-light">
      <i class="feather icon-arrow-left"></i> Kembali ke Dashboard
    </a>
  </div>
</div>

<div class="row">
  <!-- Left Side: Add Form -->
  <div class="col-md-4">
    <div class="card question-card">
      <div class="card-header bg-white py-3" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-plus mr-2 text-primary"></i>Tambah Pertanyaan</h5>
      </div>
      <div class="card-body">
        <form id="add-question-form">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="font-weight-bold text-muted small">KATEGORI</label>
            <select name="category" class="form-control" required>
              <option value="data_diri">Data Diri (Step 1)</option>
              <option value="kurir">Kurir / Pengiriman (Step 2)</option>
              <option value="laptop">Laptop / Unit (Step 3)</option>
              <option value="saran">Saran (Step 4)</option>
            </select>
          </div>

          <div class="form-group">
            <label class="font-weight-bold text-muted small">TIPE INPUT</label>
            <select name="question_type" id="question_type_select" class="form-control" required>
              <option value="rating">Rating (Bintang 1-5)</option>
              <option value="text">Ulasan (Teks Panjang)</option>
            </select>
          </div>

          <div class="form-group">
            <label class="font-weight-bold text-muted small">PERTANYAAN</label>
            <input type="text" name="question_text" class="form-control" placeholder="Contoh: Apakah kurir mengucapkan terima kasih?" required>
          </div>

          <div class="form-group" id="placeholder_group" style="display:none;">
            <label class="font-weight-bold text-muted small">PLACEHOLDER ULASAN</label>
            <input type="text" name="placeholder" class="form-control" placeholder="Tulis masukan Anda tentang...">
          </div>

          <button type="submit" class="btn btn-primary btn-block" id="btn-submit-question">
            <i class="feather icon-save mr-1"></i> Simpan Pertanyaan
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Right Side: Questions List -->
  <div class="col-md-8">
    <div class="card question-card">
      <div class="card-header bg-white py-3" style="border-bottom: 1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color: #2e3a59;"><i class="feather icon-list mr-2 text-warning"></i>Daftar Pertanyaan Saat Ini</h5>
      </div>
      <div class="card-body">
        <?php if(empty($questions)): ?>
          <div class="text-center py-5 text-muted">
            <i class="feather icon-help-circle fa-3x mb-3 d-block" style="opacity:.2;"></i>
            <p>Belum ada pertanyaan. Silakan tambahkan pertanyaan baru di sebelah kiri.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th style="width: 100px;">Kategori</th>
                  <th style="width: 100px;">Tipe</th>
                  <th>Pertanyaan</th>
                  <th style="width: 80px; text-align: center;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($questions as $q): ?>
                  <tr>
                    <td>
                      <span class="badge-category <?= $q['category'] ?>">
                        <?= $q['category'] ?>
                      </span>
                    </td>
                    <td>
                      <span class="badge-type <?= $q['question_type'] ?>">
                        <?= $q['question_type'] ?>
                      </span>
                    </td>
                    <td>
                      <strong><?= esc($q['question_text']) ?></strong>
                      <?php if($q['question_type'] == 'text' && !empty($q['placeholder'])): ?>
                        <div class="text-muted small mt-1">Placeholder: <em>"<?= esc($q['placeholder']) ?>"</em></div>
                      <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                      <button type="button" class="btn btn-sm btn-icon btn-light-danger delete-question-btn" onclick="deleteQuestion(<?= $q['id'] ?>)">
                        <i class="feather icon-trash-2"></i>
                      </button>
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
  // Toggle placeholder field based on question type
  $('#question_type_select').change(function() {
    if ($(this).val() === 'text') {
      $('#placeholder_group').slideDown();
    } else {
      $('#placeholder_group').slideUp();
    }
  });

  // AJAX submit add question (csrf_field() is included in form so serialize() picks it up)
  $('#add-question-form').on('submit', function(e) {
    e.preventDefault();
    var btn = $('#btn-submit-question');
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

    $.ajax({
      url: '<?= site_url("erp/rental-reviews/add-question") ?>',
      type: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      success: function(response) {
        if (response.success) {
          toastr.success('Pertanyaan berhasil ditambahkan!');
          setTimeout(function() { window.location.reload(); }, 1000);
        } else {
          toastr.error(response.msg || 'Gagal menyimpan pertanyaan.');
          btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan Pertanyaan');
        }
      },
      error: function(xhr) {
        console.log('Status:', xhr.status, 'Response:', xhr.responseText);
        toastr.error('Terjadi kesalahan. Status: ' + xhr.status);
        btn.prop('disabled', false).html('<i class="feather icon-save mr-1"></i> Simpan Pertanyaan');
      }
    });
  });
});

function deleteQuestion(id) {
  if (confirm('Apakah Anda yakin ingin menghapus pertanyaan ini?')) {
    var csrfData = {};
    csrfData['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';
    csrfData['id'] = id;

    $.ajax({
      url: '<?= site_url("erp/rental-reviews/delete-question") ?>',
      type: 'POST',
      data: csrfData,
      dataType: 'json',
      success: function(response) {
        if (response.success) {
          toastr.success('Pertanyaan berhasil dihapus!');
          setTimeout(function() { window.location.reload(); }, 1000);
        } else {
          toastr.error(response.msg || 'Gagal menghapus pertanyaan.');
        }
      },
      error: function(xhr) {
        console.log('Status:', xhr.status, 'Response:', xhr.responseText);
        toastr.error('Gagal menghapus. Status: ' + xhr.status);
      }
    });
  }
}
</script>
