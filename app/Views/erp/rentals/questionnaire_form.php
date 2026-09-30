<?php
/**
 * PARTIAL: erp/rentals/questionnaire_form.php
 * Form kuesioner dinamis — dipakai halaman client (dalam layout ERP), link WA (token), dan form publik.
 *
 * Variabel:
 *   $questions  array  pertanyaan aktif (sudah berurutan)
 *   $mode       string 'client' | 'token' | 'public'
 *   $submitUrl  string endpoint POST
 *   $rental     array|null  (invoice_number, invoice_date, total_laptop)
 *   $token      string|null (mode token)
 *   $rentalId   int|null    (mode client)
 */
$cats    = \App\Libraries\ReviewSetup::CATEGORIES;
$grouped = [];
foreach ($questions as $q) {
    $grouped[$q['category']][] = $q;   // urutan kategori = urutan kemunculan pertama
}
$catIcon = [
    'data_diri' => 'fa-user',
    'kurir'     => 'fa-shipping-fast',
    'laptop'    => 'fa-laptop',
    'layanan'   => 'fa-headset',
    'proses'    => 'fa-credit-card',
    'saran'     => 'fa-lightbulb',
];
?>
<style>
.qf-wrap { max-width: 760px; margin: 0 auto; font-family: inherit; }
.qf-card { background:#fff; border-radius:14px; box-shadow:0 2px 10px rgba(0,0,0,.07); padding:20px 22px; margin-bottom:18px; }
.qf-head h4 { margin:0 0 4px; font-weight:800; color:#1a202c; }
.qf-meta { font-size:13px; color:#64748b; }
.qf-cat { font-size:13px; font-weight:800; letter-spacing:.5px; text-transform:uppercase; color:#6C3CE1; margin-bottom:14px; display:flex; align-items:center; gap:8px; }
.qf-q { margin-bottom:22px; padding-bottom:18px; border-bottom:1px dashed #e5e7eb; }
.qf-q:last-child { margin-bottom:0; padding-bottom:0; border-bottom:none; }
.qf-q label.qf-label { font-weight:700; color:#2e3a59; font-size:14px; display:block; margin-bottom:10px; }
.qf-q.qf-missing { background:#FFF5F5; border-radius:10px; padding:10px; margin-left:-10px; margin-right:-10px; }
.qf-rate { display:flex; gap:8px; }
.qf-rate button { flex:1; height:46px; border:1.5px solid #e2e8f0; background:#fff; border-radius:10px; font-size:16px; font-weight:800; color:#64748b; cursor:pointer; transition:all .15s; }
.qf-rate button:hover { border-color:#6C3CE1; color:#6C3CE1; }
.qf-rate button.active { background:#6C3CE1; border-color:#6C3CE1; color:#fff; box-shadow:0 3px 8px rgba(108,60,225,.3); }
.qf-scale { display:flex; justify-content:space-between; font-size:11px; color:#94a3b8; margin-top:6px; }
.qf-wrap textarea, .qf-wrap input[type=text], .qf-wrap input[type=tel] { width:100%; border:1.5px solid #e2e8f0; border-radius:10px; padding:10px 12px; font-size:14px; }
.qf-recom { display:flex; gap:10px; }
.qf-recom button { flex:1; height:46px; border:1.5px solid #e2e8f0; background:#fff; border-radius:10px; font-weight:700; cursor:pointer; }
.qf-recom button.active.yes { background:#E6FAF5; border-color:#00C896; color:#00997a; }
.qf-recom button.active.no  { background:#FFF0F0; border-color:#FF5252; color:#d63838; }
.qf-submit { width:100%; height:50px; border:none; border-radius:12px; background:linear-gradient(135deg,#6C3CE1,#9B5FF4); color:#fff; font-weight:800; font-size:15px; cursor:pointer; }
.qf-submit:disabled { opacity:.6; cursor:not-allowed; }
.qf-thanks { display:none; text-align:center; padding:40px 20px; }
.qf-thanks .qf-ok { width:76px; height:76px; border-radius:50%; background:#E6FAF5; color:#00C896; display:flex; align-items:center; justify-content:center; font-size:34px; margin:0 auto 16px; }
.qf-error { display:none; background:#FFF0F0; color:#d63838; border-radius:10px; padding:10px 14px; font-size:13px; margin-bottom:14px; }
</style>

<div class="qf-wrap" id="qf-wrap">

  <div class="qf-card qf-head">
    <h4><i class="fas fa-star text-warning mr-1"></i> Kuesioner Kepuasan Pelanggan</h4>
    <?php if (!empty($rental)): ?>
      <div class="qf-meta">
        Invoice <strong><?= esc($rental['invoice_number'] ?? '-') ?></strong>
        <?php if (!empty($rental['invoice_date'])): ?> &middot; sewa mulai <?= esc(date('d M Y', strtotime($rental['invoice_date']))) ?><?php endif; ?>
        <?php if (!empty($rental['total_laptop'])): ?> &middot; <?= (int) $rental['total_laptop'] ?> unit<?php endif; ?>
      </div>
    <?php endif; ?>
    <div class="qf-meta mt-2">Berikan nilai <strong>1 (sangat buruk)</strong> sampai <strong>5 (sangat baik)</strong>. Terima kasih atas waktu Anda 🙏</div>
  </div>

  <form id="qf-form" onsubmit="return false;" novalidate>
    <div class="qf-error" id="qf-error"></div>

    <?php if ($mode === 'public'): ?>
      <div class="qf-card">
        <div class="qf-cat"><i class="fas fa-user"></i> Data Diri</div>
        <div class="qf-q">
          <label class="qf-label" for="qf-nama">Nama lengkap <span class="text-danger">*</span></label>
          <input type="text" id="qf-nama" placeholder="Tulis nama lengkap Anda...">
        </div>
        <div class="qf-q">
          <label class="qf-label" for="qf-hp">No. WhatsApp / telepon <span class="text-muted" style="font-weight:400">(opsional)</span></label>
          <input type="tel" id="qf-hp" inputmode="numeric" placeholder="Contoh: 08123456789" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
        </div>
      </div>
    <?php endif; ?>

    <?php if (empty($grouped)): ?>
      <div class="qf-card text-center text-muted">Belum ada pertanyaan yang aktif.</div>
    <?php endif; ?>

    <?php foreach ($grouped as $cat => $items): ?>
      <div class="qf-card">
        <div class="qf-cat"><i class="fas <?= esc($catIcon[$cat] ?? 'fa-question-circle') ?>"></i> <?= esc($cats[$cat] ?? ucfirst($cat)) ?></div>
        <?php foreach ($items as $q):
          $req = (int) ($q['is_required'] ?? 1) === 1;
          $min = trim($q['label_min'] ?? '') !== '' ? $q['label_min'] : 'Sangat buruk';
          $max = trim($q['label_max'] ?? '') !== '' ? $q['label_max'] : 'Sangat baik';
        ?>
          <div class="qf-q" id="qf-q-<?= (int) $q['id'] ?>">
            <label class="qf-label">
              <?= esc($q['question_text']) ?>
              <?php if ($req): ?><span class="text-danger">*</span><?php else: ?><span class="text-muted" style="font-weight:400">(opsional)</span><?php endif; ?>
            </label>

            <?php if ($q['question_type'] === 'rating'): ?>
              <div class="qf-rate" data-qid="<?= (int) $q['id'] ?>">
                <?php for ($i = 1; $i <= 5; $i++): ?><button type="button" data-val="<?= $i ?>"><?= $i ?></button><?php endfor; ?>
              </div>
              <div class="qf-scale"><span>1 = <?= esc($min) ?></span><span>5 = <?= esc($max) ?></span></div>
              <input type="hidden" class="qf-answer" data-qid="<?= (int) $q['id'] ?>" data-req="<?= $req ? 1 : 0 ?>" data-type="rating" value="">
            <?php else: ?>
              <textarea class="qf-answer" rows="3" data-qid="<?= (int) $q['id'] ?>" data-req="<?= $req ? 1 : 0 ?>" data-type="text"
                        placeholder="<?= esc($q['placeholder'] ?? '') ?>"></textarea>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

    <div class="qf-card">
      <div class="qf-cat"><i class="fas fa-headset"></i> Respon &amp; Penjelasan Admin / Bot CS</div>
      <div class="qf-q" id="qf-q-admin">
        <label class="qf-label">Apakah jawaban &amp; penjelasan admin / bot saat menjawab pertanyaan Anda sudah sesuai? <span class="text-danger">*</span></label>
        <div class="qf-recom qf-admin-recom">
          <button type="button" class="yes active" data-val="sudah_sesuai"><i class="far fa-smile mr-1"></i> Sudah Sesuai</button>
          <button type="button" class="no" data-val="belum_sesuai"><i class="far fa-frown mr-1"></i> Belum Sesuai</button>
        </div>
      </div>
      <div class="qf-q">
        <label class="qf-label" for="qf-masukan-admin">Masukan untuk Admin / Bot CS <span class="text-muted" style="font-weight:400">(opsional)</span></label>
        <textarea id="qf-masukan-admin" rows="2" placeholder="Tulis masukan Anda terkait respon admin atau bot..."></textarea>
      </div>
    </div>

    <div class="qf-card">
      <div class="qf-cat"><i class="fas fa-lightbulb"></i> Saran &amp; Rekomendasi Layanan</div>
      <div class="qf-q">
        <label class="qf-label" for="qf-saran">Saran agar layanan kami lebih baik <span class="text-muted" style="font-weight:400">(opsional)</span></label>
        <textarea id="qf-saran" rows="3" placeholder="Tulis ide atau masukan Anda..."></textarea>
      </div>
      <div class="qf-q" id="qf-q-recom">
        <label class="qf-label">Apakah Anda akan merekomendasikan Istana Komputer? <span class="text-danger">*</span></label>
        <div class="qf-recom">
          <button type="button" class="yes" data-val="1"><i class="far fa-smile mr-1"></i> Ya, tentu!</button>
          <button type="button" class="no"  data-val="0"><i class="far fa-frown mr-1"></i> Belum tentu</button>
        </div>
      </div>
    </div>

    <button type="button" class="qf-submit" id="qf-submit"><i class="fas fa-paper-plane mr-1"></i> Kirim Kuesioner</button>
  </form>

  <div class="qf-card qf-thanks" id="qf-thanks">
    <div class="qf-ok"><i class="fas fa-check"></i></div>
    <h4 style="font-weight:800;color:#2e3a59;">Terima kasih!</h4>
    <p class="text-muted mb-0">Penilaian Anda sudah kami terima dan sangat berarti bagi peningkatan layanan Istana Komputer. 🙏</p>
    <?php if ($mode === 'client'): ?>
      <a href="<?= site_url('erp/my-questionnaires') ?>" class="btn btn-primary mt-4">Kembali ke daftar</a>
    <?php endif; ?>
  </div>
</div>

<script>
(function () {
  var recom = null;

  // Pilih nilai 1-5
  document.querySelectorAll('.qf-rate').forEach(function (box) {
    box.addEventListener('click', function (e) {
      var btn = e.target.closest('button'); if (!btn) return;
      var qid = box.getAttribute('data-qid');
      box.querySelectorAll('button').forEach(function (b) { b.classList.toggle('active', b === btn); });
      document.querySelector('.qf-answer[data-qid="' + qid + '"]').value = btn.getAttribute('data-val');
      document.getElementById('qf-q-' + qid).classList.remove('qf-missing');
    });
  });

  // Rekomendasi
  document.querySelectorAll('.qf-recom:not(.qf-admin-recom) button').forEach(function (btn) {
    btn.addEventListener('click', function () {
      recom = parseInt(btn.getAttribute('data-val'), 10);
      document.querySelectorAll('.qf-recom:not(.qf-admin-recom) button').forEach(function (b) { b.classList.toggle('active', b === btn); });
      document.getElementById('qf-q-recom').classList.remove('qf-missing');
    });
  });

  // Evaluasi Admin / Bot CS
  var kesesuaianAdmin = 'sudah_sesuai';
  document.querySelectorAll('.qf-admin-recom button').forEach(function (btn) {
    btn.addEventListener('click', function () {
      kesesuaianAdmin = btn.getAttribute('data-val');
      document.querySelectorAll('.qf-admin-recom button').forEach(function (b) { b.classList.toggle('active', b === btn); });
    });
  });

  function showError(msg) {
    var el = document.getElementById('qf-error');
    el.textContent = msg; el.style.display = 'block';
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  document.getElementById('qf-submit').addEventListener('click', function () {
    var btn = this, firstMissing = null;
    document.getElementById('qf-error').style.display = 'none';

    <?php if ($mode === 'public'): ?>
    var nama = document.getElementById('qf-nama').value.trim();
    if (!nama) { showError('Nama lengkap wajib diisi.'); document.getElementById('qf-nama').focus(); return; }
    <?php endif; ?>

    var payload = new URLSearchParams();
    document.querySelectorAll('.qf-answer').forEach(function (el) {
      var val = (el.value || '').trim();
      var qid = el.getAttribute('data-qid');
      var box = document.getElementById('qf-q-' + qid);
      if (el.getAttribute('data-req') === '1' && val === '') {
        box.classList.add('qf-missing');
        if (!firstMissing) firstMissing = box;
      }
      payload.append('answers[' + qid + ']', val);
    });
    if (recom === null) {
      var rb = document.getElementById('qf-q-recom'); rb.classList.add('qf-missing');
      if (!firstMissing) firstMissing = rb;
    }
    if (firstMissing) {
      showError('Mohon lengkapi pertanyaan yang ditandai.');
      firstMissing.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }

    payload.append('kesesuaian_admin', kesesuaianAdmin);
    payload.append('masukan_admin', (document.getElementById('qf-masukan-admin') ? document.getElementById('qf-masukan-admin').value : '').trim());
    payload.append('saran', document.getElementById('qf-saran').value.trim());
    payload.append('rekomendasi', String(recom));
    <?php if ($mode === 'public'): ?>
    payload.append('nama_penyewa', nama);
    payload.append('no_hp', document.getElementById('qf-hp').value.trim());
    <?php elseif ($mode === 'token'): ?>
    payload.append('token', '<?= esc($token ?? '') ?>');
    <?php else: ?>
    payload.append('rental_id', '<?= (int) ($rentalId ?? 0) ?>');
    <?php endif; ?>
    payload.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim...';

    fetch('<?= esc($submitUrl, 'js') ?>', { method: 'POST', body: payload, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.success) {
          document.getElementById('qf-form').style.display = 'none';
          document.getElementById('qf-thanks').style.display = 'block';
          window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> Kirim Kuesioner';
          showError(res.msg || 'Gagal menyimpan kuesioner.');
        }
      })
      .catch(function () {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> Kirim Kuesioner';
        showError('Terjadi kesalahan koneksi. Silakan coba lagi.');
      });
  });
})();
</script>
