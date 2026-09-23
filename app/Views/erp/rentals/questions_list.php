<?php
/**
 * VIEW: erp/rentals/questions_list.php
 * Variabel: $questions (semua, berurutan), $settings (auto_send, reminder_days, alert_phone, alert_threshold, live_since)
 */
$cats  = \App\Libraries\ReviewSetup::CATEGORIES;
$total = count($questions);
$activeRating = 0;
foreach ($questions as $q) {
    if ((int) ($q['is_active'] ?? 1) === 1 && $q['question_type'] === 'rating') { $activeRating++; }
}
?>
<style>
.question-card { background:#fff; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,.06); border:none; margin-bottom:24px; }
.badge-category { display:inline-block; padding:4px 8px; border-radius:20px; font-size:11px; font-weight:700; text-transform:uppercase; background:#F1F5F9; color:#475569; }
.badge-category.kurir   { background:#E6FAF5; color:#00C896; }
.badge-category.laptop  { background:#E3F2FD; color:#1E88E5; }
.badge-category.layanan { background:#F3E8FF; color:#7C3AED; }
.badge-category.proses  { background:#FFF3E0; color:#F57C00; }
.badge-category.saran   { background:#FCE4EC; color:#E91E63; }
.badge-type { display:inline-block; padding:4px 8px; border-radius:20px; font-size:11px; font-weight:700; text-transform:uppercase; }
.badge-type.rating { background:#FFF8E1; color:#FFB800; }
.badge-type.text   { background:#EDE9FF; color:#6C3CE1; }
tr.q-inactive td { opacity:.55; }
.q-order .btn { padding:0 6px; line-height:20px; }
</style>

<div class="row align-items-center mb-3">
  <div class="col-md-8 d-flex flex-wrap" style="gap:8px;">
    <a href="<?= site_url('erp/rental-reviews'); ?>" class="btn btn-sm btn-light"><i class="feather icon-arrow-left"></i> Kembali ke Dashboard</a>
    <a href="<?= site_url('erp/rental-reviews/analytics'); ?>" class="btn btn-sm btn-light"><i class="feather icon-bar-chart-2"></i> Analitik</a>
    <a href="<?= site_url('erp/my-questionnaires'); ?>" class="btn btn-sm btn-light"><i class="feather icon-send"></i> Kirim Kuesioner ke Client</a>
  </div>
  <div class="col-md-4 text-md-right mt-2 mt-md-0">
    <button type="button" class="btn btn-sm btn-outline-primary" id="btn-seed">
      <i class="feather icon-download mr-1"></i> Isi 10 Pertanyaan Bawaan
    </button>
  </div>
</div>

<!-- Pengaturan pengiriman otomatis -->
<div class="card question-card">
  <div class="card-header bg-white py-3" style="border-bottom:1px solid rgba(0,0,0,.06);">
    <h5 class="m-0 font-weight-bold" style="color:#2e3a59;"><i class="feather icon-settings mr-2 text-info"></i>Pengiriman Otomatis &amp; Notifikasi</h5>
  </div>
  <div class="card-body">
    <form id="settings-form">
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="form-group col-md-3">
          <label class="font-weight-bold text-muted small">KIRIM LINK OTOMATIS</label>
          <div class="custom-control custom-switch mt-2">
            <input type="checkbox" class="custom-control-input" id="set-auto" <?= $settings['auto_send'] === '1' ? 'checked' : '' ?>>
            <label class="custom-control-label" for="set-auto">Setelah laptop dikembalikan</label>
          </div>
        </div>
        <div class="form-group col-md-2">
          <label class="font-weight-bold text-muted small">PENGINGAT (HARI)</label>
          <input type="number" min="1" max="30" class="form-control" id="set-days" value="<?= (int) $settings['reminder_days'] ?>">
        </div>
        <div class="form-group col-md-3">
          <label class="font-weight-bold text-muted small">NO. WA ADMIN (NILAI RENDAH)</label>
          <input type="tel" class="form-control" id="set-phone" value="<?= esc($settings['alert_phone']) ?>" placeholder="08123456789 (kosong = nonaktif)">
        </div>
        <div class="form-group col-md-2">
          <label class="font-weight-bold text-muted small">NILAI RENDAH &le;</label>
          <input type="number" min="1" max="4" class="form-control" id="set-limit" value="<?= (int) $settings['alert_threshold'] ?>">
        </div>
        <div class="form-group col-md-2 d-flex align-items-end">
          <button type="button" class="btn btn-primary btn-block" id="btn-save-settings"><i class="feather icon-save mr-1"></i> Simpan</button>
        </div>
      </div>
      <small class="text-muted d-block">
        Link kuesioner dikirim via WhatsApp otomatis oleh cron
        <code><?= site_url('erp/rentalcron/send_review_requests') ?></code> (jadwalkan tiap 15–60 menit).
        Hanya rental yang dikembalikan <strong>setelah cron pertama berjalan</strong> yang dikirimi
        <?php if (!empty($settings['live_since'])): ?>(mulai <?= esc(date('d M Y H:i', strtotime($settings['live_since']))) ?>)<?php endif; ?>.
        Pengingat dikirim sekali bila belum diisi setelah jumlah hari di atas.
      </small>
    </form>
  </div>
</div>

<div class="row">
  <!-- Form tambah -->
  <div class="col-md-4">
    <div class="card question-card">
      <div class="card-header bg-white py-3" style="border-bottom:1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color:#2e3a59;"><i class="feather icon-plus mr-2 text-primary"></i>Tambah Pertanyaan</h5>
      </div>
      <div class="card-body">
        <form id="add-question-form">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="font-weight-bold text-muted small">KATEGORI</label>
            <select name="category" class="form-control" required>
              <?php foreach ($cats as $k => $label): ?>
                <option value="<?= $k ?>"><?= esc($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="font-weight-bold text-muted small">TIPE JAWABAN</label>
            <select name="question_type" id="question_type_select" class="form-control" required>
              <option value="rating">Nilai 1 – 5</option>
              <option value="text">Ulasan (teks panjang)</option>
            </select>
          </div>
          <div class="form-group">
            <label class="font-weight-bold text-muted small">PERTANYAAN</label>
            <input type="text" name="question_text" class="form-control" placeholder="Contoh: Keramahan kurir saat pengantaran" required>
          </div>
          <div id="rating_group">
            <div class="form-row">
              <div class="form-group col-6">
                <label class="font-weight-bold text-muted small">LABEL NILAI 1</label>
                <input type="text" name="label_min" class="form-control" placeholder="Sangat buruk">
              </div>
              <div class="form-group col-6">
                <label class="font-weight-bold text-muted small">LABEL NILAI 5</label>
                <input type="text" name="label_max" class="form-control" placeholder="Sangat baik">
              </div>
            </div>
          </div>
          <div class="form-group" id="placeholder_group" style="display:none;">
            <label class="font-weight-bold text-muted small">PLACEHOLDER ULASAN</label>
            <input type="text" name="placeholder" class="form-control" placeholder="Tulis masukan Anda tentang...">
          </div>
          <div class="form-group">
            <div class="custom-control custom-checkbox">
              <input type="checkbox" class="custom-control-input" id="add-required" checked>
              <label class="custom-control-label" for="add-required">Wajib diisi</label>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-block" id="btn-submit-question">
            <i class="feather icon-save mr-1"></i> Simpan Pertanyaan
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Daftar -->
  <div class="col-md-8">
    <div class="card question-card">
      <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid rgba(0,0,0,.06);">
        <h5 class="m-0 font-weight-bold" style="color:#2e3a59;"><i class="feather icon-list mr-2 text-warning"></i>Daftar Pertanyaan</h5>
        <span class="badge badge-light-primary"><?= $activeRating ?> pertanyaan nilai aktif dari <?= $total ?></span>
      </div>
      <div class="card-body">
        <?php if (empty($questions)): ?>
          <div class="text-center py-5 text-muted">
            <i class="feather icon-help-circle fa-3x mb-3 d-block" style="opacity:.2;"></i>
            <p>Belum ada pertanyaan. Klik <strong>Isi 10 Pertanyaan Bawaan</strong> atau tambahkan sendiri di sebelah kiri.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th style="width:70px;">Urut</th>
                  <th style="width:90px;">Kategori</th>
                  <th>Pertanyaan</th>
                  <th style="width:70px;text-align:center;">Aktif</th>
                  <th style="width:70px;text-align:center;">Wajib</th>
                  <th style="width:90px;text-align:center;">Aksi</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($questions as $i => $q):
                $active = (int) ($q['is_active'] ?? 1) === 1;
                $req    = (int) ($q['is_required'] ?? 1) === 1;
              ?>
                <tr class="<?= $active ? '' : 'q-inactive' ?>">
                  <td class="q-order" style="white-space:nowrap;">
                    <button class="btn btn-sm btn-light btn-move" data-id="<?= (int) $q['id'] ?>" data-dir="up"   <?= $i === 0 ? 'disabled' : '' ?>><i class="feather icon-chevron-up"></i></button>
                    <button class="btn btn-sm btn-light btn-move" data-id="<?= (int) $q['id'] ?>" data-dir="down" <?= $i === $total - 1 ? 'disabled' : '' ?>><i class="feather icon-chevron-down"></i></button>
                  </td>
                  <td><span class="badge-category <?= esc($q['category']) ?>"><?= esc($cats[$q['category']] ?? $q['category']) ?></span></td>
                  <td>
                    <strong><?= esc($q['question_text']) ?></strong>
                    <span class="badge-type <?= esc($q['question_type']) ?> ml-1"><?= $q['question_type'] === 'rating' ? '1–5' : 'teks' ?></span>
                    <?php if ($q['question_type'] === 'rating' && (!empty($q['label_min']) || !empty($q['label_max']))): ?>
                      <div class="text-muted small mt-1">1 = <?= esc($q['label_min'] ?: 'Sangat buruk') ?> &middot; 5 = <?= esc($q['label_max'] ?: 'Sangat baik') ?></div>
                    <?php elseif ($q['question_type'] === 'text' && !empty($q['placeholder'])): ?>
                      <div class="text-muted small mt-1">Placeholder: <em>"<?= esc($q['placeholder']) ?>"</em></div>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <div class="custom-control custom-switch">
                      <input type="checkbox" class="custom-control-input q-toggle" id="act-<?= (int) $q['id'] ?>" data-id="<?= (int) $q['id'] ?>" data-field="is_active" <?= $active ? 'checked' : '' ?>>
                      <label class="custom-control-label" for="act-<?= (int) $q['id'] ?>"></label>
                    </div>
                  </td>
                  <td class="text-center">
                    <div class="custom-control custom-switch">
                      <input type="checkbox" class="custom-control-input q-toggle" id="req-<?= (int) $q['id'] ?>" data-id="<?= (int) $q['id'] ?>" data-field="is_required" <?= $req ? 'checked' : '' ?>>
                      <label class="custom-control-label" for="req-<?= (int) $q['id'] ?>"></label>
                    </div>
                  </td>
                  <td class="text-center" style="white-space:nowrap;">
                    <button type="button" class="btn btn-sm btn-icon btn-light-primary btn-edit"
                            data-id="<?= (int) $q['id'] ?>"
                            data-category="<?= esc($q['category']) ?>"
                            data-type="<?= esc($q['question_type']) ?>"
                            data-text="<?= esc($q['question_text']) ?>"
                            data-min="<?= esc($q['label_min'] ?? '') ?>"
                            data-max="<?= esc($q['label_max'] ?? '') ?>"
                            data-placeholder="<?= esc($q['placeholder'] ?? '') ?>"
                            data-required="<?= $req ? 1 : 0 ?>"><i class="feather icon-edit"></i></button>
                    <button type="button" class="btn btn-sm btn-icon btn-light-danger btn-del" data-id="<?= (int) $q['id'] ?>"><i class="feather icon-trash-2"></i></button>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <small class="text-muted">Tip: <strong>nonaktifkan</strong> pertanyaan (bukan hapus) agar jawaban lama tetap tersimpan di laporan.</small>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Modal edit -->
<div class="modal fade" id="editQuestionModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="feather icon-edit mr-1"></i> Edit Pertanyaan</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="edit-id">
        <div class="form-group">
          <label class="font-weight-bold text-muted small">KATEGORI</label>
          <select id="edit-category" class="form-control">
            <?php foreach ($cats as $k => $label): ?><option value="<?= $k ?>"><?= esc($label) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="font-weight-bold text-muted small">PERTANYAAN</label>
          <input type="text" id="edit-text" class="form-control">
        </div>
        <div id="edit-rating-group">
          <div class="form-row">
            <div class="form-group col-6"><label class="font-weight-bold text-muted small">LABEL NILAI 1</label><input type="text" id="edit-min" class="form-control" placeholder="Sangat buruk"></div>
            <div class="form-group col-6"><label class="font-weight-bold text-muted small">LABEL NILAI 5</label><input type="text" id="edit-max" class="form-control" placeholder="Sangat baik"></div>
          </div>
        </div>
        <div class="form-group" id="edit-placeholder-group" style="display:none;">
          <label class="font-weight-bold text-muted small">PLACEHOLDER ULASAN</label>
          <input type="text" id="edit-placeholder" class="form-control">
        </div>
        <div class="custom-control custom-checkbox">
          <input type="checkbox" class="custom-control-input" id="edit-required">
          <label class="custom-control-label" for="edit-required">Wajib diisi</label>
        </div>
        <small class="text-muted d-block mt-2">Tipe jawaban tidak dapat diubah agar jawaban lama tetap konsisten.</small>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="btn-update-question"><i class="feather icon-save mr-1"></i> Simpan</button>
      </div>
    </div>
  </div>
</div>

<script>
$(function () {
  var csrfName = '<?= csrf_token() ?>', csrfHash = '<?= csrf_hash() ?>';

  function api(path, data, ok, fail) {
    data[csrfName] = csrfHash;
    $.ajax({ url: '<?= site_url('erp/rental-reviews') ?>/' + path, type: 'POST', data: data, dataType: 'json' })
      .done(function (res) {
        if (res && res.csrf_hash) csrfHash = res.csrf_hash;
        if (res && res.success) { ok && ok(res); }
        else { toastr.error((res && (res.msg || res.message)) || 'Gagal memproses.'); fail && fail(res); }
      })
      .fail(function (xhr) { toastr.error('Terjadi kesalahan. Status: ' + xhr.status); fail && fail(); });
  }
  function reload(ms) { setTimeout(function () { window.location.reload(); }, ms || 500); }

  // Tampilkan input sesuai tipe
  $('#question_type_select').on('change', function () {
    var isText = $(this).val() === 'text';
    $('#placeholder_group').toggle(isText);
    $('#rating_group').toggle(!isText);
  });

  // Tambah
  $('#add-question-form').on('submit', function (e) {
    e.preventDefault();
    var f = $(this), btn = $('#btn-submit-question').prop('disabled', true);
    var data = {
      category: f.find('[name=category]').val(), question_type: f.find('[name=question_type]').val(),
      question_text: f.find('[name=question_text]').val(), label_min: f.find('[name=label_min]').val(),
      label_max: f.find('[name=label_max]').val(), placeholder: f.find('[name=placeholder]').val(),
      is_required: $('#add-required').is(':checked') ? 1 : 0
    };
    api('add-question', data, function () { toastr.success('Pertanyaan ditambahkan.'); reload(); }, function () { btn.prop('disabled', false); });
  });

  // Urutan
  $(document).on('click', '.btn-move', function () {
    api('move-question', { id: $(this).data('id'), dir: $(this).data('dir') }, function () { reload(200); });
  });

  // Aktif / Wajib
  $(document).on('change', '.q-toggle', function () {
    var $c = $(this);
    api('toggle-question', { id: $c.data('id'), field: $c.data('field'), value: $c.is(':checked') ? 1 : 0 },
      function () { toastr.success('Tersimpan.'); if ($c.data('field') === 'is_active') { $c.closest('tr').toggleClass('q-inactive', !$c.is(':checked')); } },
      function () { $c.prop('checked', !$c.is(':checked')); });
  });

  // Hapus
  $(document).on('click', '.btn-del', function () {
    if (!confirm('Hapus pertanyaan ini? Jawaban lama untuk pertanyaan ini tidak akan tampil lagi. (Disarankan: nonaktifkan saja.)')) return;
    api('delete-question', { id: $(this).data('id') }, function () { toastr.success('Pertanyaan dihapus.'); reload(); });
  });

  // Edit
  $(document).on('click', '.btn-edit', function () {
    var b = $(this), isText = b.data('type') === 'text';
    $('#edit-id').val(b.data('id')); $('#edit-category').val(b.data('category')); $('#edit-text').val(b.data('text'));
    $('#edit-min').val(b.data('min')); $('#edit-max').val(b.data('max')); $('#edit-placeholder').val(b.data('placeholder'));
    $('#edit-required').prop('checked', parseInt(b.data('required')) === 1);
    $('#edit-rating-group').toggle(!isText); $('#edit-placeholder-group').toggle(isText);
    $('#editQuestionModal').modal('show');
  });
  $('#btn-update-question').on('click', function () {
    var btn = $(this).prop('disabled', true);
    api('update-question', {
      id: $('#edit-id').val(), category: $('#edit-category').val(), question_text: $('#edit-text').val(),
      label_min: $('#edit-min').val(), label_max: $('#edit-max').val(), placeholder: $('#edit-placeholder').val(),
      is_required: $('#edit-required').is(':checked') ? 1 : 0
    }, function () { toastr.success('Pertanyaan diperbarui.'); reload(); }, function () { btn.prop('disabled', false); });
  });

  // 10 pertanyaan bawaan
  $('#btn-seed').on('click', function () {
    if (!confirm('Tambahkan 10 pertanyaan bawaan (skala 1–5)? Pertanyaan yang sudah ada tidak diduplikasi.')) return;
    api('seed-defaults', {}, function (res) { toastr.success(res.msg); reload(800); });
  });

  // Pengaturan
  $('#btn-save-settings').on('click', function () {
    api('save-settings', {
      auto_send: $('#set-auto').is(':checked') ? 1 : 0, reminder_days: $('#set-days').val(),
      alert_phone: $('#set-phone').val(), alert_threshold: $('#set-limit').val()
    }, function (res) { toastr.success(res.msg); });
  });
});
</script>
