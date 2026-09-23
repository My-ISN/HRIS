<div id="leave-policy-alert"></div>

<div class="card mb-4">
  <div class="card-header bg-light">
    <h5 class="m-0 font-weight-bold text-dark">
      <i class="feather icon-settings text-primary mr-2"></i> Kebijakan Cuti (Masa Kerja & Prorate)
    </h5>
    <small class="text-muted">
      Jenis cuti yang TIDAK diisi di sini otomatis tetap pakai kuota flat lama (kolom "Kuota Lama") — tidak berubah,
      dan tetap MUNCUL di halaman Pengajuan &amp; Sisa Cuti apa adanya. Yang diaktifkan di sini akan pakai aturan masa kerja/prorate.
    </small>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-striped mb-0 text-sm">
        <thead class="bg-light">
          <tr>
            <th>Jenis Cuti</th>
            <th class="text-center">Kuota Lama<br><small class="text-muted">(field_one)</small></th>
            <th class="text-center">Min. Masa Kerja<br><small class="text-muted">(bulan)</small></th>
            <th class="text-center">Kuota/Tahun<br><small class="text-muted">(setelah eligible)</small></th>
            <th class="text-center">Prorate Tahun<br>Pertama?</th>
            <th class="text-center">Reset</th>
            <th class="text-center" style="width:110px;">Aksi</th>
          </tr>
        </thead>
        <tbody id="leave-policy-tbody">
          <?php foreach ($leave_types as $lt): ?>
            <?php $p = $policies[$lt['constants_id']] ?? null; ?>
            <tr id="lp-row-<?= $lt['constants_id'] ?>" data-leave-type-id="<?= $lt['constants_id'] ?>">
              <td class="align-middle"><strong><?= esc($lt['category_name']) ?></strong></td>
              <td class="text-center align-middle"><?= esc($lt['field_one'] ?? '-') ?></td>
              <td class="text-center">
                <input type="number" min="0" class="form-control form-control-sm lp-min-masa-kerja" style="width:80px;margin:auto;"
                       value="<?= $p['min_masa_kerja_bulan'] ?? 0 ?>">
              </td>
              <td class="text-center">
                <input type="number" min="0" class="form-control form-control-sm lp-kuota-tahun" style="width:80px;margin:auto;"
                       value="<?= $p['default_kuota_per_tahun'] ?? $lt['field_one'] ?? 12 ?>">
              </td>
              <td class="text-center align-middle">
                <input type="checkbox" class="lp-prorate" <?= (!empty($p['prorate_tahun_pertama'])) ? 'checked' : '' ?>>
              </td>
              <td class="text-center">
                <select class="form-control form-control-sm lp-reset-method" style="width:110px;margin:auto;">
                  <option value="calendar" <?= (($p['reset_method'] ?? 'calendar') == 'calendar') ? 'selected' : '' ?>>Kalender</option>
                  <option value="anniversary" <?= (($p['reset_method'] ?? '') == 'anniversary') ? 'selected' : '' ?>>Anniversary</option>
                </select>
              </td>
              <td class="text-center align-middle">
                <button type="button" class="btn btn-sm btn-primary lp-save-btn" data-leave-type-id="<?= $lt['constants_id'] ?>">
                  <?= $p ? 'Update' : 'Aktifkan' ?>
                </button>
                <?php if ($p): ?>
                  <br>
                  <button type="button" class="btn btn-sm btn-outline-danger mt-1 lp-delete-btn" data-policy-id="<?= $p['policy_id'] ?>">
                    Nonaktifkan
                  </button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<p class="text-muted small">
  Contoh cara baca: Annual Leave &mdash; Min. Masa Kerja 12 bulan, Kuota/Tahun 10, Prorate dicentang, Reset Kalender
  artinya: karyawan baru berhak cuti tahunan setelah genap 12 bulan kerja; di tahun pertama eligible kuotanya
  diprorata sesuai sisa bulan kalender; mulai tahun berikutnya dapat 10 hari penuh, reset tiap 1 Januari.
  Jenis cuti yang belum ada tombol "Nonaktifkan" berarti masih pakai kuota lama dan tetap tampil normal di
  halaman Pengajuan &amp; Sisa Cuti.
</p>

<script>
(function () {
  var baseUrl = '<?= site_url('') ?>';
  var csrfTokenName = '<?= csrf_token() ?>';
  var csrfHash      = '<?= csrf_hash() ?>';

  function showAlert(type, message) {
    var cls = type === 'ok' ? 'alert-success' : 'alert-danger';
    document.getElementById('leave-policy-alert').innerHTML =
      '<div class="alert ' + cls + '">' + message + '</div>';
  }

  document.getElementById('leave-policy-tbody').addEventListener('click', function (e) {
    var saveBtn = e.target.closest('.lp-save-btn');
    var delBtn  = e.target.closest('.lp-delete-btn');

    if (saveBtn) {
      e.preventDefault();
      e.stopPropagation();

      var row = saveBtn.closest('tr');
      var payload = new URLSearchParams();
      payload.set('leave_type_id', row.dataset.leaveTypeId);
      payload.set('min_masa_kerja_bulan', row.querySelector('.lp-min-masa-kerja').value || 0);
      payload.set('default_kuota_per_tahun', row.querySelector('.lp-kuota-tahun').value || 0);
      payload.set('prorate_tahun_pertama', row.querySelector('.lp-prorate').checked ? '1' : '');
      payload.set('reset_method', row.querySelector('.lp-reset-method').value);
      payload.set(csrfTokenName, csrfHash);

      saveBtn.disabled = true;

      fetch(baseUrl + 'erp/leave-policy/store', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: payload.toString()
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          showAlert(data.status, data.message);
          setTimeout(function () { window.location.reload(); }, 700);
        })
        .catch(function () {
          showAlert('error', 'Gagal menyimpan. Coba lagi.');
          saveBtn.disabled = false;
        });
    }

    if (delBtn) {
      e.preventDefault();
      e.stopPropagation();

      if (!confirm('Yakin? Jenis cuti ini akan kembali pakai kuota flat lama dan tampil lagi di Pengajuan & Sisa Cuti.')) return;

      delBtn.disabled = true;

      fetch(baseUrl + 'erp/leave-policy/delete/' + delBtn.dataset.policyId, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          showAlert(data.status, data.message);
          setTimeout(function () { window.location.reload(); }, 700);
        })
        .catch(function () {
          showAlert('error', 'Gagal menghapus. Coba lagi.');
          delBtn.disabled = false;
        });
    }
  });
})();
</script>
