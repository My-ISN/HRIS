<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= $title ?? 'Review Pengalaman Sewa' ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<!-- Bootstrap CSS from ERP theme -->
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
<!-- FontAwesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
body {
  font-family: 'Plus Jakarta Sans', sans-serif;
  background: #f4f7f6;
  color: #2e3a59;
  min-height: 100vh;
  padding: 40px 15px;
}
.form-container {
  max-width: 850px;
  margin: 0 auto;
}
.brand-title {
  text-align: center;
  font-weight: 800;
  color: #1a202c;
  margin-bottom: 30px;
  font-size: 26px;
}
.brand-title span {
  color: #6C3CE1;
}

/* Card Style matches Bugs */
.review-card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 4px 16px rgba(0,0,0,.06);
  border: none;
  overflow: hidden;
  margin-bottom: 24px;
}
.review-card-header {
  background: #fff;
  padding: 24px 30px;
  border-bottom: 1px solid rgba(0,0,0,.06);
}
.review-card-title {
  font-size: 18px;
  font-weight: 700;
  color: #2e3a59;
  margin: 0;
  display: flex;
  align-items: center;
  gap: 12px;
}

/* Form Controls match Bugs */
.form-group label {
  font-weight: 700;
  font-size: 95%;
  color: #4e5d78;
  margin-bottom: 10px;
}
.form-control {
  border-radius: 8px;
  border: 1.5px solid #e2e8f0;
  font-size: 14px;
  padding: 10px 14px;
  height: auto;
  transition: all .2s;
  background: #fafafa;
}
.form-control:focus {
  border-color: #6C3CE1;
  box-shadow: 0 0 0 3px rgba(108,60,225,.1);
  background: #fff;
}
textarea.form-control {
  min-height: 100px;
}

/* Steps Progress bar */
.steps-progress {
  height: 6px;
  background: #e2e8f0;
  border-radius: 3px;
  margin-bottom: 20px;
  overflow: hidden;
}
.steps-progress-bar {
  height: 100%;
  background: linear-gradient(135deg, #6C3CE1, #9B5FF4);
  width: 25%;
  transition: width 0.4s ease;
}

/* Steps Text Indicator */
.steps-indicator {
  display: flex;
  justify-content: space-between;
  margin-bottom: 24px;
  font-size: 13.5px;
  font-weight: 700;
  color: #8492a6;
}
.step-item {
  transition: color 0.3s;
}
.step-item.active {
  color: #6C3CE1;
}
.step-item.done {
  color: #00C896;
}

/* Rating Stars */
.star-rating-container {
  display: flex;
  gap: 14px;
  margin: 18px 0 10px;
}
.star-btn {
  font-size: 46px;
  cursor: pointer;
  color: #e2e8f0;
  transition: all 0.15s;
  user-select: none;
}
.star-btn.active {
  color: #FFB800;
  transform: scale(1.12);
}
.star-feedback {
  font-size: 15px;
  font-weight: 700;
  color: #8492a6;
  min-height: 24px;
}
.star-feedback.good { color: #00C896; }
.star-feedback.bad { color: #FF5252; }
.star-feedback.mid { color: #FFB800; }

/* Yes/No Buttons */
.recom-btn-group {
  display: flex;
  gap: 12px;
  margin-top: 10px;
}
.recom-btn {
  flex: 1;
  padding: 12px;
  border: 1.5px solid #e2e8f0;
  background: #fafafa;
  border-radius: 8px;
  font-weight: 700;
  font-size: 14px;
  cursor: pointer;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}
.recom-btn:hover {
  background: #f1f5f9;
}
.recom-btn.yes.active {
  border-color: #00C896;
  background: #E6FAF5;
  color: #00C896;
}
.recom-btn.no.active {
  border-color: #FF5252;
  background: #FFF0F0;
  color: #FF5252;
}

/* Nav Buttons matches Bugs style */
.btn-nav-container {
  display: flex;
  gap: 10px;
  margin-top: 20px;
}
.btn-primary-bugs {
  background: #6C3CE1;
  border: none;
  color: #fff;
  border-radius: 8px;
  padding: 14px 32px;
  font-weight: 700;
  font-size: 15.5px;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}
.btn-primary-bugs:hover {
  background: #5b32be;
  color: #fff;
}
.btn-secondary-bugs {
  background: #e2e8f0;
  border: none;
  color: #4e5d78;
  border-radius: 8px;
  padding: 14px 28px;
  font-weight: 700;
  font-size: 15.5px;
  transition: all 0.2s;
}
.btn-secondary-bugs:hover {
  background: #cbd5e1;
}

.step-section {
  display: none;
}
.step-section.active {
  display: block;
}

/* Success View */
.success-view {
  display: none;
  text-align: center;
  padding: 40px 20px;
}
.success-icon-wrap {
  width: 80px;
  height: 80px;
  background: #E6FAF5;
  color: #00C896;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 36px;
  margin: 0 auto 20px;
}
</style>
</head>
<body>

<div class="form-container">
  <div class="brand-title">Istana Komputer <span>Rental</span></div>

  <?php if (!empty($notice)): ?>
  <div class="review-card text-center py-5 px-4" style="background:#fff;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,.08);margin-top:20px;">
    <div style="font-size:48px;margin-bottom:12px;"><?= $notice_icon ?? 'ℹ️' ?></div>
    <h4 class="font-weight-bold" style="color:#2e3a59;"><?= esc($notice) ?></h4>
    <div class="mt-4">
      <a href="<?= site_url('rental-public') ?>" class="btn btn-primary-bugs d-inline-flex" style="text-decoration:none;">
        <i class="fas fa-home mr-2"></i> Form Rental Laptop
      </a>
    </div>
  </div>
</div>
</body>
</html>
<?php return; endif; ?>

  <!-- Steps Progress -->
  <div class="steps-progress">
    <div class="steps-progress-bar" id="progress-bar"></div>
  </div>

  <div class="steps-indicator">
    <span class="step-item active" id="indicator-1">1. DATA DIRI</span>
    <span class="step-item" id="indicator-2">2. KURIR</span>
    <span class="step-item" id="indicator-3">3. LAPTOP</span>
    <span class="step-item" id="indicator-4">4. SARAN</span>
  </div>

  <div id="form-card" class="review-card">
    <div class="review-card-header">
      <h5 class="review-card-title">
        <i class="fas fa-star text-warning" id="header-icon"></i>
        <span id="header-title">Data Diri Pelanggan</span>
      </h5>
    </div>

    <div class="card-body py-4">
      <!-- Step 1: Info Diri -->
      <div class="step-section active" id="step-1">
        <div class="form-group">
          <label for="nama_penyewa">NAMA LENGKAP <span class="text-danger">*</span></label>
          <input type="text" id="nama_penyewa" class="form-control" value="<?= esc($rental['nama_pribadi'] ?? $rental['nama_perusahaan'] ?? '') ?>" placeholder="Tulis nama lengkap Anda...">
        </div>
        <div class="form-group">
          <label for="no_hp">NO. WHATSAPP / TELEPON <span class="text-muted">(opsional)</span></label>
          <input type="tel" id="no_hp" class="form-control" value="<?= esc($rental['whatsapp'] ?? '') ?>" placeholder="Contoh: 08123456789" inputmode="numeric" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '');">
        </div>
        <div class="alert alert-info mt-4 mb-0" style="border-radius:8px; border:none; background: #EDE9FF; color: #6C3CE1; font-size:13px;">
          <strong>🙏 Terima kasih telah menyewa unit kami!</strong> Ulasan Anda sangat penting bagi kami untuk terus meningkatkan kualitas pelayanan kami.
        </div>
      </div>

      <!-- Step 2: Rating Kurir -->
      <div class="step-section" id="step-2">
        <?php 
          $kurir_questions = array_filter($questions, fn($q) => $q['category'] === 'kurir');
          if (empty($kurir_questions)):
        ?>
          <p class="text-muted text-center py-4">Tidak ada pertanyaan untuk kategori ini.</p>
        <?php else: ?>
          <?php foreach ($kurir_questions as $q): ?>
            <?php if ($q['question_type'] === 'rating'): ?>
              <div class="form-group mb-4">
                <label class="d-block"><?= strtoupper(esc($q['question_text'])) ?> <span class="text-danger">*</span></label>
                <div class="star-rating-container" id="stars-<?= $q['id'] ?>">
                  <i class="fas fa-star star-btn" data-val="1" onclick="selectDynamicStar(<?= $q['id'] ?>, 1)"></i>
                  <i class="fas fa-star star-btn" data-val="2" onclick="selectDynamicStar(<?= $q['id'] ?>, 2)"></i>
                  <i class="fas fa-star star-btn" data-val="3" onclick="selectDynamicStar(<?= $q['id'] ?>, 3)"></i>
                  <i class="fas fa-star star-btn" data-val="4" onclick="selectDynamicStar(<?= $q['id'] ?>, 4)"></i>
                  <i class="fas fa-star star-btn" data-val="5" onclick="selectDynamicStar(<?= $q['id'] ?>, 5)"></i>
                </div>
                <input type="hidden" id="answer-<?= $q['id'] ?>" class="rating-input" data-qid="<?= $q['id'] ?>" value="">
                <div class="star-feedback" id="feedback-<?= $q['id'] ?>">Ketuk bintang untuk menilai</div>
              </div>
            <?php else: ?>
              <div class="form-group mb-4">
                <label for="answer-<?= $q['id'] ?>"><?= strtoupper(esc($q['question_text'])) ?> <span class="text-muted">(opsional)</span></label>
                <textarea id="answer-<?= $q['id'] ?>" class="form-control text-input" data-qid="<?= $q['id'] ?>" placeholder="<?= esc($q['placeholder']) ?>"></textarea>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Step 3: Rating Laptop -->
      <div class="step-section" id="step-3">
        <?php 
          $laptop_questions = array_filter($questions, fn($q) => $q['category'] === 'laptop');
          if (empty($laptop_questions)):
        ?>
          <p class="text-muted text-center py-4">Tidak ada pertanyaan untuk kategori ini.</p>
        <?php else: ?>
          <?php foreach ($laptop_questions as $q): ?>
            <?php if ($q['question_type'] === 'rating'): ?>
              <div class="form-group mb-4">
                <label class="d-block"><?= strtoupper(esc($q['question_text'])) ?> <span class="text-danger">*</span></label>
                <div class="star-rating-container" id="stars-<?= $q['id'] ?>">
                  <i class="fas fa-star star-btn" data-val="1" onclick="selectDynamicStar(<?= $q['id'] ?>, 1)"></i>
                  <i class="fas fa-star star-btn" data-val="2" onclick="selectDynamicStar(<?= $q['id'] ?>, 2)"></i>
                  <i class="fas fa-star star-btn" data-val="3" onclick="selectDynamicStar(<?= $q['id'] ?>, 3)"></i>
                  <i class="fas fa-star star-btn" data-val="4" onclick="selectDynamicStar(<?= $q['id'] ?>, 4)"></i>
                  <i class="fas fa-star star-btn" data-val="5" onclick="selectDynamicStar(<?= $q['id'] ?>, 5)"></i>
                </div>
                <input type="hidden" id="answer-<?= $q['id'] ?>" class="rating-input" data-qid="<?= $q['id'] ?>" value="">
                <div class="star-feedback" id="feedback-<?= $q['id'] ?>">Ketuk bintang untuk menilai</div>
              </div>
            <?php else: ?>
              <div class="form-group mb-4">
                <label for="answer-<?= $q['id'] ?>"><?= strtoupper(esc($q['question_text'])) ?> <span class="text-muted">(opsional)</span></label>
                <textarea id="answer-<?= $q['id'] ?>" class="form-control text-input" data-qid="<?= $q['id'] ?>" placeholder="<?= esc($q['placeholder']) ?>"></textarea>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Step 4: Saran & Rekomendasi -->
      <div class="step-section" id="step-4">
        <!-- Respon & Masukan untuk Admin / Bot CS -->
        <div class="form-group mb-4">
          <label class="d-block">APAKAH JAWABAN &amp; PENJELASAN ADMIN / BOT SAAT MENJAWAB PERTANYAAN SUDAH SESUAI? <span class="text-danger">*</span></label>
          <div class="recom-btn-group">
            <button type="button" class="recom-btn yes active" id="admin-sesuai-yes" onclick="setKesesuaianAdminReview('sudah_sesuai')">
              <i class="far fa-smile mr-2"></i> Sudah Sesuai
            </button>
            <button type="button" class="recom-btn no" id="admin-sesuai-no" onclick="setKesesuaianAdminReview('belum_sesuai')">
              <i class="far fa-frown mr-2"></i> Belum Sesuai
            </button>
          </div>
          <input type="hidden" id="kesesuaian_admin" value="sudah_sesuai">
        </div>

        <div class="form-group mb-4">
          <label for="masukan_admin">MASUKAN UNTUK ADMIN / BOT CS <span class="text-muted">(opsional)</span></label>
          <textarea id="masukan_admin" class="form-control" placeholder="Tulis masukan Anda terkait respon admin atau bot saat menjawab pertanyaan..."></textarea>
        </div>

        <div class="form-group mb-4">
          <label for="saran">SARAN PERBAIKAN LAYANAN KAMI <span class="text-muted">(opsional)</span></label>
          <textarea id="saran" class="form-control" placeholder="Tulis ide atau saran agar kami bisa memberikan pelayanan sewa yang lebih baik lagi..."></textarea>
        </div>
        <div class="form-group mb-0">
          <label class="d-block">APAKAH ANDA AKAN MEREKOMENDASIKAN ISTANA KOMPUTER? <span class="text-danger">*</span></label>
          <div class="recom-btn-group">
            <button type="button" class="recom-btn yes" id="recom-yes" onclick="setRecom(1)">
              <i class="far fa-smile mr-2"></i> Ya, Tentu!
            </button>
            <button type="button" class="recom-btn no" id="recom-no" onclick="setRecom(0)">
              <i class="far fa-frown mr-2"></i> Belum Tentu
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Nav buttons -->
    <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3" style="border-top:1px solid rgba(0,0,0,.06)">
      <button type="button" class="btn-secondary-bugs" id="btn-prev" onclick="prevStep()" style="display:none;">Sebelumnya</button>
      <div class="ml-auto">
        <button type="button" class="btn-primary-bugs" id="btn-next" onclick="nextStep()">Lanjut <i class="fas fa-chevron-right ml-1"></i></button>
      </div>
    </div>
  </div>

  <!-- Success View -->
  <div class="review-card success-view" id="success-view">
    <div class="card-body">
      <div class="success-icon-wrap">
        <i class="fas fa-check"></i>
      </div>
      <h4 class="font-weight-bold" style="color:#2e3a59;">Ulasan Terkirim!</h4>
      <p class="text-muted mt-2">Terima kasih atas waktu yang Anda luangkan. Masukan Anda sangat berharga bagi peningkatan mutu sewa Istana Komputer. 🙏</p>
      <div class="mt-4">
        <a href="<?= site_url('rental-public') ?>" class="btn btn-primary-bugs d-inline-flex">
          <i class="fas fa-home mr-2"></i> Form Rental Laptop
        </a>
      </div>
    </div>
  </div>
</div>

<script>
var currentStep = 1;
var totalSteps = 4;
var recommendation = null;

var starText  = ['', 'Sangat Kurang 😞', 'Kurang Memuaskan 😐', 'Cukup Baik 🙂', 'Bagus! 😊', 'Luar Biasa! 🤩'];
var starColor = ['', 'bad', 'bad', 'mid', 'good', 'good'];
var headerTitles = [
  '',
  'Data Diri Pelanggan',
  'Penilaian Kurir Pengiriman',
  'Penilaian Unit Laptop',
  'Saran & Masukan Klien'
];
var headerIcons = [
  '',
  'fa-user text-primary',
  'fa-shipping-fast text-success',
  'fa-laptop text-info',
  'fa-lightbulb text-warning'
];

function selectDynamicStar(qid, val) {
  var container = document.getElementById('stars-' + qid);
  var stars = container.querySelectorAll('.star-btn');
  stars.forEach(function(star, idx) {
    star.classList.toggle('active', (idx + 1) <= val);
  });
  
  // Set value of hidden input
  document.getElementById('answer-' + qid).value = val;
  
  var feedback = document.getElementById('feedback-' + qid);
  feedback.textContent = starText[val];
  feedback.className = 'star-feedback ' + starColor[val];
}

function setRecom(val) {
  recommendation = val;
  document.getElementById('recom-yes').classList.toggle('active', val === 1);
  document.getElementById('recom-no').classList.toggle('active', val === 0);
}

var kesesuaianAdminVal = 'sudah_sesuai';
function setKesesuaianAdminReview(val) {
  kesesuaianAdminVal = val;
  document.getElementById('kesesuaian_admin').value = val;
  document.getElementById('admin-sesuai-yes').classList.toggle('active', val === 'sudah_sesuai');
  document.getElementById('admin-sesuai-no').classList.toggle('active', val === 'belum_sesuai');
}

function updateFormView() {
  // Toggle sections
  for (var i = 1; i <= totalSteps; i++) {
    document.getElementById('step-' + i).classList.toggle('active', i === currentStep);
    var ind = document.getElementById('indicator-' + i);
    ind.className = 'step-item';
    if (i === currentStep) ind.classList.add('active');
    if (i < currentStep) ind.classList.add('done');
  }

  // Progress Bar
  var pct = (currentStep / totalSteps) * 100;
  document.getElementById('progress-bar').style.width = pct + '%';

  // Header Title & Icon
  document.getElementById('header-title').textContent = headerTitles[currentStep];
  var icon = document.getElementById('header-icon');
  icon.className = 'fas ' + headerIcons[currentStep];

  // Nav buttons
  document.getElementById('btn-prev').style.display = currentStep > 1 ? 'block' : 'none';
  
  var nextBtn = document.getElementById('btn-next');
  if (currentStep === totalSteps) {
    nextBtn.innerHTML = 'Kirim Review <i class="fas fa-check ml-1"></i>';
  } else {
    nextBtn.innerHTML = 'Lanjut <i class="fas fa-chevron-right ml-1"></i>';
  }
}

function nextStep() {
  if (currentStep === 1) {
    var name = document.getElementById('nama_penyewa').value.trim();
    if (!name) { shakeField(document.getElementById('nama_penyewa')); return; }
  }
  if (currentStep === 2) {
    var valid = true;
    document.querySelectorAll('#step-2 .rating-input').forEach(function(el) {
      if (!el.value) {
        var qid = el.getAttribute('data-qid');
        shakeStars('stars-' + qid);
        valid = false;
      }
    });
    if (!valid) return;
  }
  if (currentStep === 3) {
    var valid = true;
    document.querySelectorAll('#step-3 .rating-input').forEach(function(el) {
      if (!el.value) {
        var qid = el.getAttribute('data-qid');
        shakeStars('stars-' + qid);
        valid = false;
      }
    });
    if (!valid) return;
  }
  if (currentStep === totalSteps) {
    if (recommendation === null) {
      alert('Silakan pilih rekomendasi terlebih dahulu.');
      return;
    }
    submitReview();
    return;
  }
  currentStep++;
  updateFormView();
}

function prevStep() {
  if (currentStep > 1) {
    currentStep--;
    updateFormView();
  }
}

function shakeField(el) {
  el.style.borderColor = '#FF5252';
  el.focus();
  setTimeout(function() {
    el.style.borderColor = '';
  }, 1200);
}

function shakeStars(id) {
  var el = document.getElementById(id);
  el.style.transform = 'scale(1.1)';
  setTimeout(function() {
    el.style.transform = '';
  }, 300);
}

function submitReview() {
  var btn = document.getElementById('btn-next');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim...';

  var payload = {
    nama_penyewa     : document.getElementById('nama_penyewa').value.trim(),
    no_hp            : document.getElementById('no_hp').value.trim(),
    kesesuaian_admin : kesesuaianAdminVal,
    masukan_admin    : document.getElementById('masukan_admin').value.trim(),
    saran            : document.getElementById('saran').value.trim(),
    rekomendasi      : (recommendation !== null ? recommendation : ''),
  };

  // Append dynamic answers
  document.querySelectorAll('.rating-input, .text-input').forEach(function(el) {
    var qid = el.getAttribute('data-qid');
    var val = el.value.trim();
    payload['answers[' + qid + ']'] = val;
  });

  <?php if (!empty($token)): ?>
  payload['token'] = '<?= esc($token) ?>';
  <?php endif; ?>

  fetch('<?= esc($submitUrl ?? site_url('rental-review/submit')) ?>', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams(payload)
  })
  .then(function(r) { return r.json(); })
  .then(function(res) {
    if (res.success) {
      document.getElementById('form-card').style.display = 'none';
      document.getElementById('progress-bar').parentElement.style.display = 'none';
      document.getElementsByClassName('steps-indicator')[0].style.display = 'none';
      document.getElementById('success-view').style.display = 'block';
    } else {
      btn.disabled = false;
      btn.innerHTML = 'Kirim Review <i class="fas fa-check ml-1"></i>';
      alert(res.msg || 'Gagal menyimpan ulasan.');
    }
  })
  .catch(function() {
    btn.disabled = false;
    btn.innerHTML = 'Kirim Review <i class="fas fa-check ml-1"></i>';
    alert('Terjadi kesalahan koneksi.');
  });
}
</script>
</body>
</html>