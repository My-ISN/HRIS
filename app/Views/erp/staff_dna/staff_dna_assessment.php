<?php /* Views/erp/staff_dna/assessment.php */ ?>
<style>
/* ── Assessment Layout ─────────────────────────────── */
.dna-wrap          { max-width: 620px; margin: 0 auto; }
.dna-progress-bar  { height: 5px; background: #e9ecef; border-radius: 3px; margin-bottom: 24px; }
.dna-progress-fill { height: 100%; background: linear-gradient(90deg,#4f46e5,#7c3aed); border-radius: 3px; transition: width .4s ease; }
.dna-card          { background: #fff; border-radius: 14px; padding: 22px 24px 18px; margin-bottom: 14px; box-shadow: 0 1px 6px rgba(0,0,0,.07); border: 2px solid transparent; transition: border-color .2s, box-shadow .2s; position: relative; }
.dna-card.answered { border-color: #4f46e5; }
.dna-card.locked   { opacity: .45; pointer-events: none; }
.dna-qno           { font-size: 11px; font-weight: 700; color: #9ca3af; text-transform: uppercase; letter-spacing: .6px; margin-bottom: 6px; }
.dna-qtext         { font-size: 15px; color: #1f2937; font-weight: 500; line-height: 1.5; margin-bottom: 18px; }
.dna-slider-wrap   { position: relative; }
.dna-slider        { -webkit-appearance: none; width: 100%; height: 6px; border-radius: 3px; outline: none; cursor: pointer; background: linear-gradient(to right, #4f46e5 0%, #4f46e5 50%, #e5e7eb 50%, #e5e7eb 100%); transition: background .15s; }
.dna-slider::-webkit-slider-thumb { -webkit-appearance:none; width:22px; height:22px; border-radius:50%; background:#4f46e5; cursor:pointer; box-shadow:0 2px 6px rgba(79,70,229,.4); border:2px solid #fff; transition:transform .15s; }
.dna-slider::-webkit-slider-thumb:hover { transform: scale(1.2); }
.dna-labels        { display:flex; justify-content:space-between; font-size:10px; color:#9ca3af; font-weight:600; margin-top:6px; text-transform:uppercase; letter-spacing:.5px; }
.dna-checkmark     { position:absolute; top:20px; right:20px; width:22px; height:22px; background:#4f46e5; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; font-size:12px; display:none; }
.dna-card.answered .dna-checkmark { display:flex; }
.dna-category-tag  { display:inline-block; font-size:10px; background:#f0f0ff; color:#4f46e5; border-radius:99px; padding:2px 8px; font-weight:600; margin-bottom:10px; }
.dna-completed-banner { background:linear-gradient(135deg,#4f46e5,#7c3aed); color:#fff; border-radius:14px; padding:24px; text-align:center; display:none; }
.dna-completed-banner.show { display:block; }
.sticky-progress { position:sticky; top:64px; z-index:99; background:#fff; padding:10px 0 8px; border-bottom:1px solid #f0f0f0; margin-bottom:20px; }
</style>

<div class="dna-wrap">
  <!-- Sticky Progress Header -->
  <div class="sticky-progress">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <span class="font-weight-600" style="font-size:15px"><i class="feather icon-activity mr-1 text-primary"></i>Staff DNA Assessment</span>
      <span class="text-muted small" id="progressText"><?= $totalAnswered ?>/90 terjawab</span>
    </div>
    <div class="dna-progress-bar">
      <div class="dna-progress-fill" id="progressFill" style="width:<?= round($totalAnswered/90*100) ?>%"></div>
    </div>
  </div>

  <!-- Selesai Banner -->
  <div class="dna-completed-banner <?= $isCompleted ? 'show' : '' ?>" id="completedBanner">
    <div style="font-size:40px;margin-bottom:10px">🎉</div>
    <h5 class="font-weight-700 mb-1">Assessment Selesai!</h5>
    <p class="mb-0 opacity-75">Terima kasih telah menyelesaikan 90 pertanyaan. Admin HR akan segera menganalisa hasil Anda.</p>
  </div>

  <!-- Pertanyaan -->
  <?php
  $questions = $this->getQuestions();
  foreach ($questions as $no => $q):
      $ans        = $answeredMap[$no] ?? null;
      $isAnswered = $ans && $ans['is_answered'] == 1;
      $val        = $ans ? (int)$ans['slider_value'] : 50;
      $isLocked   = !$isCompleted && ($no > 1) && !($answeredMap[$no-1]['is_answered'] ?? 0);
  ?>
  <div class="dna-card <?= $isAnswered ? 'answered' : '' ?> <?= $isLocked ? 'locked' : '' ?>"
       id="card-<?= $no ?>" data-no="<?= $no ?>">
    <div class="dna-checkmark"><i class="feather icon-check"></i></div>
    <div class="dna-qno">Pertanyaan <?= $no ?> dari 90</div>
    <span class="dna-category-tag"><?= esc($q['category']) ?></span>
    <div class="dna-qtext"><?= esc($q['text']) ?></div>
    <div class="dna-slider-wrap">
      <input type="range" min="0" max="100" value="<?= $val ?>"
             class="dna-slider" id="slider-<?= $no ?>"
             data-no="<?= $no ?>" data-dna="<?= $dna_id ?>"
             data-answered="<?= $isAnswered ? '1' : '0' ?>"
             <?= $isCompleted ? 'disabled' : '' ?>>
      <div class="dna-labels">
        <span>Sangat Tidak Setuju</span>
        <span>Netral</span>
        <span>Sangat Setuju</span>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<script>
const BASE_URL = '<?= site_url() ?>';
let totalAnswered = <?= $totalAnswered ?>;
const TOTAL_Q    = 90;
let saving       = false;

function updateSliderBackground(slider) {
    const val = slider.value;
    const pct = val + '%';
    slider.style.background = `linear-gradient(to right, #4f46e5 0%, #4f46e5 ${pct}, #e5e7eb ${pct}, #e5e7eb 100%)`;
}

// Init semua slider
document.querySelectorAll('.dna-slider').forEach(slider => {
    updateSliderBackground(slider);

    slider.addEventListener('input', function () {
        updateSliderBackground(this);
    });

    slider.addEventListener('change', function () {
        const no  = parseInt(this.dataset.no);
        const val = parseInt(this.value);
        if (val === 50) return; // belum digeser dari netral, tidak simpan

        if (saving) return;
        saving = true;
        this.disabled = true;

        const fd = new FormData();
        fd.append('dna_id',      this.dataset.dna);
        fd.append('question_no', no);
        fd.append('value',       val);

        // CSRF token jika ada
        // Tambahkan CSRF token secara langsung
        fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

        // Pastikan penulisan URL mengikuti nama Controller dan Method yang benar
        fetch(BASE_URL + 'erp/StaffDna/save_answer', { method:'POST', body:fd })
        .then(r => r.json())
        .then(res => {
            saving = false;
            this.disabled = false;
            if (res.status === 'ok') {
                if (res.is_answered) {
                    // Tandai card ini selesai
                    const card = document.getElementById('card-' + no);
                    card.classList.add('answered');
                    this.dataset.answered = '1';
                    totalAnswered = res.total_answered;

                    // Update progress bar
                    const pct = Math.round(totalAnswered / TOTAL_Q * 100);
                    document.getElementById('progressFill').style.width = pct + '%';
                    document.getElementById('progressText').textContent = totalAnswered + '/90 terjawab';

                    // Buka kunci pertanyaan berikutnya
                    const nextCard = document.getElementById('card-' + (no + 1));
                    if (nextCard) {
                        nextCard.classList.remove('locked');
                        nextCard.querySelector('.dna-slider').disabled = false;
                        // Scroll halus ke pertanyaan berikutnya
                        setTimeout(() => {
                            nextCard.scrollIntoView({ behavior:'smooth', block:'center' });
                        }, 200);
                    }

                    // Selesai semua
                    if (res.is_completed) {
                        document.getElementById('completedBanner').classList.add('show');
                        document.getElementById('completedBanner').scrollIntoView({ behavior:'smooth', block:'center' });
                    }
                }
            } else {
                alert('Gagal menyimpan: ' + (res.message || 'Coba lagi'));
            }
        })
        .catch(() => {
            saving = false;
            this.disabled = false;
            alert('Koneksi error, coba lagi.');
        });
    });
});
</script>
