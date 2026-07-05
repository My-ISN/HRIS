<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\StaffdetailsModel;

class StaffDna extends BaseController
{
    public function __construct()
    {
        $db = \Config\Database::connect();
        // Buat tabel ci_staff_dna jika belum ada
        $db->query("CREATE TABLE IF NOT EXISTS `ci_staff_dna` (
          `dna_id` int(11) NOT NULL AUTO_INCREMENT,
          `company_id` int(11) NOT NULL,
          `staff_id` int(11) NOT NULL,
          `status` varchar(20) DEFAULT 'pending',
          `total_answered` int(11) DEFAULT 0,
          `started_at` datetime DEFAULT NULL,
          `completed_at` datetime DEFAULT NULL,
          `analyzed_at` datetime DEFAULT NULL,
          `ai_analysis` text DEFAULT NULL,
          PRIMARY KEY (`dna_id`),
          KEY `staff_id` (`staff_id`),
          KEY `company_id` (`company_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Buat tabel ci_staff_dna_answers jika belum ada
        $db->query("CREATE TABLE IF NOT EXISTS `ci_staff_dna_answers` (
          `answer_id` int(11) NOT NULL AUTO_INCREMENT,
          `dna_id` int(11) NOT NULL,
          `question_no` int(11) NOT NULL,
          `slider_value` int(11) NOT NULL DEFAULT 50,
          `is_answered` tinyint(1) NOT NULL DEFAULT 0,
          `answered_at` datetime DEFAULT NULL,
          PRIMARY KEY (`answer_id`),
          KEY `dna_id` (`dna_id`),
          UNIQUE KEY `dna_q` (`dna_id`, `question_no`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function getSession()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return null;
        }
        return $usession;
    }

    private function getUserInfo($usession)
    {
        $UsersModel = new UsersModel();
        return $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    }

    private function getCompanyId($user_info, $usession)
    {
        return ($user_info['user_type'] == 'staff')
            ? $user_info['company_id']
            : $usession['sup_user_id'];
    }

    private function isAdmin($user_info)
    {
        return $user_info['user_type'] === 'company';
    }

    // ── DeepSeek API ────────────────────────────────────────────────────
    private function callDeepSeekChat(array $messages, int $company_id): string
    {
        $db  = \Config\Database::connect();
        $cfg = $db->table('ci_bot_wa_config')
            ->where('company_id', $company_id)
            ->get()->getRowArray();

        $config  = $cfg ? json_decode($cfg['config_json'], true) : [];
        $api_key = $config['providers']['deepseek']['api_key'] ?? '';

        if (empty($api_key)) {
            return 'ERROR: DeepSeek API key belum dikonfigurasi. Silakan set di menu Bot WA → DeepSeek.';
        }

        $payload = json_encode([
            'model'    => 'deepseek-chat',
            'messages' => $messages,
            'max_tokens'  => 2000,
            'temperature' => 0.7,
        ]);

        $ch = curl_init('https://api.deepseek.com/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $api_key,
            ],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200) {
            return 'ERROR: DeepSeek API gagal (HTTP ' . $code . '). Cek API key atau coba lagi.';
        }

        $resp = json_decode($raw, true);
        return $resp['choices'][0]['message']['content'] ?? 'Tidak ada respons dari AI.';
    }

    private function callDeepSeek(string $prompt, int $company_id): string
    {
        $messages = [
            ['role' => 'system', 'content' => 'Kamu adalah HR Analyst ahli yang menganalisis kepribadian dan talenta karyawan berdasarkan hasil asesmen psikologi. Berikan analisis yang mendalam, profesional, dan actionable dalam Bahasa Indonesia.'],
            ['role' => 'user',   'content' => $prompt]
        ];
        return $this->callDeepSeekChat($messages, $company_id);
    }

    // ── HALAMAN ADMIN: List semua staff + status DNA ────────────────────
    public function index()
    {
        $usession = $this->getSession();
        if (!$usession) return redirect()->to(site_url('erp/login'));

        $user_info  = $this->getUserInfo($usession);
        if (!$this->isAdmin($user_info)) {
            return redirect()->to(site_url('erp/dashboard'));
        }

        $company_id = $this->getCompanyId($user_info, $usession);
        $db = \Config\Database::connect();

        $query = $db->query("
            SELECT u.user_id, u.first_name, u.last_name, u.profile_photo,
                   sd.designation_id, sd.department_id,
                   dna.dna_id, dna.status, dna.total_answered,
                   dna.completed_at, dna.analyzed_at,
                   dep.department_name, des.designation_name
            FROM ci_erp_users u
            LEFT JOIN ci_erp_users_details sd ON sd.user_id = u.user_id
            LEFT JOIN ci_staff_dna dna ON dna.staff_id = u.user_id AND dna.company_id = ?
            LEFT JOIN ci_departments dep ON dep.department_id = sd.department_id
            LEFT JOIN ci_designations des ON des.designation_id = sd.designation_id
            WHERE u.company_id = ? AND u.user_type = 'staff' AND u.is_active = 1
            ORDER BY u.first_name ASC
        ", [$company_id, $company_id]);
        
        $staffList = $query ? $query->getResultArray() : [];

        $data = [
            'title'      => 'Staff DNA',
            'breadcrumbs'=> 'Staff DNA',
            'path_url'   => 'staff-dna',
            'staffList'  => $staffList,
            'company_id' => $company_id,
        ];
        $data['subview'] = view('erp/staff_dna/staff_dna_index', $data);
        return view('erp/layout/layout_main', $data);
    }

    private function renderIndexView(array $staffList): string
    {
        $total      = count($staffList);
        $completed  = count(array_filter($staffList, fn($s) => ($s['status'] ?? '') === 'completed'));
        $inProgress = count(array_filter($staffList, fn($s) => ($s['status'] ?? '') === 'in_progress'));
        $pending    = $total - $completed - $inProgress;

        ob_start(); ?>
<style>
.dna-badge-pending{background:#e9ecef;color:#6c757d}
.dna-badge-in_progress{background:#fff3cd;color:#856404}
.dna-badge-completed{background:#d1e7dd;color:#0f5132}
.progress-dna{height:6px;border-radius:3px}
</style>
<div class="row mb-3">
  <div class="col-12 d-flex align-items-center justify-content-between">
    <div>
      <h5 class="mb-0"><i class="feather icon-activity mr-2 text-primary"></i>Staff DNA Assessment</h5>
      <small class="text-muted">Monitor kepribadian dan talenta seluruh staff berdasarkan asesmen psikologi</small>
    </div>
    <div class="badge badge-pill badge-primary px-3 py-2"><?= $total ?> Staff</div>
  </div>
</div>
<div class="row mb-4">
  <div class="col-3"><div class="card border-0 shadow-sm text-center py-3"><h3 class="mb-0 text-dark"><?= $total ?></h3><small class="text-muted">Total Staff</small></div></div>
  <div class="col-3"><div class="card border-0 shadow-sm text-center py-3"><h3 class="mb-0 text-success"><?= $completed ?></h3><small class="text-muted">Selesai</small></div></div>
  <div class="col-3"><div class="card border-0 shadow-sm text-center py-3"><h3 class="mb-0 text-warning"><?= $inProgress ?></h3><small class="text-muted">Sedang Isi</small></div></div>
  <div class="col-3"><div class="card border-0 shadow-sm text-center py-3"><h3 class="mb-0 text-secondary"><?= $pending ?></h3><small class="text-muted">Belum Mulai</small></div></div>
</div>
<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead class="thead-light">
        <tr><th>#</th><th>Nama Staff</th><th>Jabatan</th><th>Departemen</th><th>Progres</th><th>Status</th><th>Selesai</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($staffList as $i => $s):
            $status      = $s['status'] ?? 'pending';
            $answered    = (int)($s['total_answered'] ?? 0);
            $pct         = round($answered / 90 * 100);
            $nama        = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''));
            $badgeClass  = 'dna-badge-' . $status;
            $statusLabel = ['pending'=>'Belum Mulai','in_progress'=>'Sedang Isi','completed'=>'Selesai'][$status] ?? '-';
            $barColor    = $status==='completed'?'bg-success':($status==='in_progress'?'bg-warning':'bg-secondary');
        ?>
        <tr>
          <td class="text-muted"><?= $i+1 ?></td>
          <td>
            <div class="d-flex align-items-center">
              <?php if (!empty($s['profile_photo'])): ?>
                <img src="<?= base_url('uploads/'.$s['profile_photo']) ?>" class="rounded-circle mr-2" width="32" height="32" style="object-fit:cover">
              <?php else: ?>
                <div class="rounded-circle mr-2 bg-primary d-flex align-items-center justify-content-center text-white" style="width:32px;height:32px;font-size:13px;font-weight:600"><?= strtoupper(substr($nama,0,1)) ?></div>
              <?php endif; ?>
              <span class="font-weight-500"><?= esc($nama) ?></span>
            </div>
          </td>
          <td><small><?= esc($s['designation_name']??'-') ?></small></td>
          <td><small><?= esc($s['department_name']??'-') ?></small></td>
          <td style="min-width:120px">
            <div class="d-flex align-items-center">
              <div class="progress progress-dna flex-grow-1 mr-2">
                <div class="progress-bar <?= $barColor ?>" style="width:<?= $pct ?>%"></div>
              </div>
              <small class="text-muted"><?= $answered ?>/90</small>
            </div>
          </td>
          <td><span class="badge <?= $badgeClass ?> px-2 py-1 rounded-pill" style="font-size:11px"><?= $statusLabel ?></span></td>
          <td><small class="text-muted"><?= $s['completed_at'] ? date('d M Y', strtotime($s['completed_at'])) : '-' ?></small></td>
          <td>
            <?php if ($status==='completed'): ?>
              <a href="<?= site_url('erp/StaffDna/detail/'.$s['user_id']) ?>" class="btn btn-sm btn-primary px-3">
                <i class="feather icon-eye mr-1"></i>Lihat Hasil
              </a>
            <?php else: ?>
              <span class="text-muted small">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($staffList)): ?><tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada staff ditemukan.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
        return ob_get_clean();
    }

    // ── HALAMAN STAFF: Isi Assessment ────────────────────────────────────
    public function assessment()
    {
        $usession = $this->getSession();
        if (!$usession) return redirect()->to(site_url('erp/login'));

        $user_info  = $this->getUserInfo($usession);
        $company_id = $this->getCompanyId($user_info, $usession);
        $staff_id   = $usession['sup_user_id'];
        $db = \Config\Database::connect();

        // Buat record dna jika belum ada
        $dna = $db->table('ci_staff_dna')
            ->where('staff_id', $staff_id)
            ->where('company_id', $company_id)
            ->get()->getRowArray();

        if (!$dna) {
            $db->table('ci_staff_dna')->insert([
                'company_id'  => $company_id,
                'staff_id'    => $staff_id,
                'status'      => 'in_progress',
                'started_at'  => date('Y-m-d H:i:s'),
            ]);
            $dna_id = $db->insertID();
        } else {
            $dna_id = $dna['dna_id'];
            if ($dna['status'] === 'pending') {
                $db->table('ci_staff_dna')->where('dna_id', $dna_id)
                    ->update(['status' => 'in_progress', 'started_at' => date('Y-m-d H:i:s')]);
            }
        }

        // Ambil semua jawaban yang sudah ada
        $answers = $db->table('ci_staff_dna_answers')
            ->where('dna_id', $dna_id)
            ->orderBy('question_no')
            ->get()->getResultArray();

        $answeredMap = [];
        foreach ($answers as $a) {
            $answeredMap[$a['question_no']] = $a;
        }

        $totalAnswered = count(array_filter($answeredMap, fn($a) => $a['is_answered'] == 1));
        $isCompleted   = ($dna['status'] ?? '') === 'completed';

        $data = [
            'title'        => 'Staff DNA Assessment',
            'breadcrumbs'  => 'Staff DNA',
            'path_url'     => 'staff-dna-assessment',
            'dna_id'       => $dna_id,
            'answeredMap'  => $answeredMap,
            'totalAnswered'=> $totalAnswered,
            'isCompleted'  => $isCompleted,
            'user_info'    => $user_info,
            'questions'    => $this->getQuestions(),
        ];
        $data['subview'] = view('erp/staff_dna/staff_dna_assessment', $data);
        return view('erp/layout/layout_main', $data);
    }

    private function renderAssessmentView(array $d): string
    {
        $questions    = $d['questions'];
        $answeredMap  = $d['answeredMap'];
        $totalAnswered= $d['totalAnswered'];
        $isCompleted  = $d['isCompleted'];
        $dna_id       = $d['dna_id'];
        ob_start(); ?>
<style>
.dna-wrap{max-width:620px;margin:0 auto}
.dna-progress-bar{height:5px;background:#e9ecef;border-radius:3px;margin-bottom:24px}
.dna-progress-fill{height:100%;background:linear-gradient(90deg,#4f46e5,#7c3aed);border-radius:3px;transition:width .4s ease}
.dna-card{background:#fff;border-radius:14px;padding:22px 24px 18px;margin-bottom:14px;box-shadow:0 1px 6px rgba(0,0,0,.07);border:2px solid transparent;transition:border-color .2s;position:relative}
.dna-card.answered{border-color:#4f46e5}
.dna-card.locked{opacity:.45;pointer-events:none}
.dna-qno{font-size:11px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px}
.dna-qtext{font-size:15px;color:#1f2937;font-weight:500;line-height:1.5;margin-bottom:18px}
.dna-slider{-webkit-appearance:none;width:100%;height:6px;border-radius:3px;outline:none;cursor:pointer}
.dna-slider::-webkit-slider-thumb{-webkit-appearance:none;width:22px;height:22px;border-radius:50%;background:#4f46e5;cursor:pointer;box-shadow:0 2px 6px rgba(79,70,229,.4);border:2px solid #fff}
.dna-labels{display:flex;justify-content:space-between;font-size:10px;color:#9ca3af;font-weight:600;margin-top:6px;text-transform:uppercase}
.dna-checkmark{position:absolute;top:20px;right:20px;width:22px;height:22px;background:#4f46e5;border-radius:50%;display:none;align-items:center;justify-content:center;color:#fff;font-size:12px}
.dna-card.answered .dna-checkmark{display:flex}
.dna-category-tag{display:inline-block;font-size:10px;background:#f0f0ff;color:#4f46e5;border-radius:99px;padding:2px 8px;font-weight:600;margin-bottom:10px}
.dna-completed-banner{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;border-radius:14px;padding:24px;text-align:center;display:none}
.dna-completed-banner.show{display:block}
.sticky-progress{position:sticky;top:64px;z-index:99;background:#fff;padding:10px 0 8px;border-bottom:1px solid #f0f0f0;margin-bottom:20px}
</style>
<div class="dna-wrap">
  <div class="sticky-progress">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <span class="font-weight-600" style="font-size:15px"><i class="feather icon-activity mr-1 text-primary"></i>Staff DNA Assessment</span>
      <span class="text-muted small" id="progressText"><?= $totalAnswered ?>/90 terjawab</span>
    </div>
    <div class="dna-progress-bar"><div class="dna-progress-fill" id="progressFill" style="width:<?= round($totalAnswered/90*100) ?>%"></div></div>
  </div>
  <div class="dna-completed-banner <?= $isCompleted?'show':'' ?>" id="completedBanner">
    <div style="font-size:40px;margin-bottom:10px">🎉</div>
    <h5 class="font-weight-700 mb-1">Assessment Selesai!</h5>
    <p class="mb-0 opacity-75">Terima kasih telah menyelesaikan 90 pertanyaan. Admin HR akan segera menganalisa hasil Anda.</p>
  </div>
  <?php foreach ($questions as $no => $q):
      $ans       = $answeredMap[$no] ?? null;
      $isAns     = $ans && $ans['is_answered']==1;
      $val       = $ans ? (int)$ans['slider_value'] : 50;
      $isLocked  = !$isCompleted && ($no>1) && !($answeredMap[$no-1]['is_answered']??0);
  ?>
  <div class="dna-card <?= $isAns?'answered':'' ?> <?= $isLocked?'locked':'' ?>" id="card-<?= $no ?>" data-no="<?= $no ?>">
    <div class="dna-checkmark"><i class="feather icon-check"></i></div>
    <div class="dna-qno">Pertanyaan <?= $no ?> dari 90</div>
    <span class="dna-category-tag"><?= esc($q['category']) ?></span>
    <div class="dna-qtext"><?= esc($q['text']) ?></div>
    <input type="range" min="0" max="100" value="<?= $val ?>"
           class="dna-slider" id="slider-<?= $no ?>"
           data-no="<?= $no ?>" data-dna="<?= $dna_id ?>"
           <?= $isCompleted?'disabled':'' ?>>
    <div class="dna-labels"><span>Sangat Tidak Setuju</span><span>Netral</span><span>Sangat Setuju</span></div>
  </div>
  <?php endforeach; ?>
</div>
<script>
const BASE_URL='<?= site_url() ?>';
let totalAnswered=<?= $totalAnswered ?>,saving=false;
function updateBg(s){const p=s.value+'%';s.style.background=`linear-gradient(to right,#4f46e5 0%,#4f46e5 ${p},#e5e7eb ${p},#e5e7eb 100%)`}
document.querySelectorAll('.dna-slider').forEach(s=>{
  updateBg(s);
  s.addEventListener('input',function(){updateBg(this)});
  s.addEventListener('change',function(){
    const no=parseInt(this.dataset.no),val=parseInt(this.value);
    if(val===50||saving)return;
    saving=true;this.disabled=true;
    const fd=new FormData();
    fd.append('dna_id',this.dataset.dna);fd.append('question_no',no);fd.append('value',val);
    fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>'); // Penambahan CSRF Token
    fetch(BASE_URL+'erp/StaffDna/save_answer',{method:'POST',body:fd})
    .then(r=>r.json()).then(res=>{
      saving=false;this.disabled=false;
      if(res.status==='ok'&&res.is_answered){
        document.getElementById('card-'+no).classList.add('answered');
        totalAnswered=res.total_answered;
        document.getElementById('progressFill').style.width=Math.round(totalAnswered/90*100)+'%';
        document.getElementById('progressText').textContent=totalAnswered+'/90 terjawab';
        const nx=document.getElementById('card-'+(no+1));
        if(nx){nx.classList.remove('locked');nx.querySelector('.dna-slider').disabled=false;setTimeout(()=>nx.scrollIntoView({behavior:'smooth',block:'center'}),200)}
        if(res.is_completed){document.getElementById('completedBanner').classList.add('show');document.getElementById('completedBanner').scrollIntoView({behavior:'smooth',block:'center'})}
      }else if(res.status!=='ok'){alert('Gagal: '+(res.message||'Coba lagi'))}
    }).catch(()=>{saving=false;this.disabled=false;alert('Koneksi error')});
  });
});
</script>
<?php
        return ob_get_clean();
    }

    // ── AJAX: Simpan satu jawaban (validasi urutan) ───────────────────────
    public function save_answer()
    {
        $usession = $this->getSession();
        if (!$usession) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Not logged in']);
        }

        $dna_id      = (int)$this->request->getPost('dna_id');
        $question_no = (int)$this->request->getPost('question_no');
        $value       = (int)$this->request->getPost('value');

        // Validasi nilai slider
        if ($value < 0 || $value > 100) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Nilai tidak valid']);
        }

        $db = \Config\Database::connect();

        // Pastikan dna_id milik user yang login
        $staff_id = $usession['sup_user_id'];
        $dna = $db->table('ci_staff_dna')
            ->where('dna_id', $dna_id)
            ->where('staff_id', $staff_id)
            ->get()->getRowArray();

        if (!$dna) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'DNA record tidak ditemukan']);
        }

        if ($dna['status'] === 'completed') {
            return $this->response->setJSON(['status' => 'skip', 'message' => 'Assessment sudah selesai']);
        }

        // Validasi urutan: pertanyaan N hanya bisa disimpan jika N-1 sudah dijawab
        if ($question_no > 1) {
            $prevAnswer = $db->table('ci_staff_dna_answers')
                ->where('dna_id', $dna_id)
                ->where('question_no', $question_no - 1)
                ->where('is_answered', 1)
                ->get()->getRowArray();

            if (!$prevAnswer) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'Pertanyaan no. ' . ($question_no - 1) . ' belum dijawab',
                ]);
            }
        }

        // Upsert jawaban
        $existing = $db->table('ci_staff_dna_answers')
            ->where('dna_id', $dna_id)
            ->where('question_no', $question_no)
            ->get()->getRowArray();

        $isAnswered = ($value != 50) ? 1 : 0; // belum digeser jika masih di 50 (netral)

        if ($existing) {
            $db->table('ci_staff_dna_answers')
                ->where('answer_id', $existing['answer_id'])
                ->update([
                    'slider_value' => $value,
                    'is_answered'  => $isAnswered,
                    'answered_at'  => date('Y-m-d H:i:s'),
                ]);
        } else {
            $db->table('ci_staff_dna_answers')->insert([
                'dna_id'       => $dna_id,
                'question_no'  => $question_no,
                'slider_value' => $value,
                'is_answered'  => $isAnswered,
                'answered_at'  => date('Y-m-d H:i:s'),
            ]);
        }

        // Hitung total terjawab & cek apakah selesai
        $totalAnswered = $db->table('ci_staff_dna_answers')
            ->where('dna_id', $dna_id)
            ->where('is_answered', 1)
            ->countAllResults();

        $questions   = $this->getQuestions();
        $totalQ      = count($questions);
        $isCompleted = ($totalAnswered >= $totalQ);

        $update = ['total_answered' => $totalAnswered];
        if ($isCompleted) {
            $update['status']       = 'completed';
            $update['completed_at'] = date('Y-m-d H:i:s');
        }
        $db->table('ci_staff_dna')->where('dna_id', $dna_id)->update($update);

        return $this->response->setJSON([
            'status'        => 'ok',
            'is_answered'   => $isAnswered,
            'total_answered'=> $totalAnswered,
            'total_questions'=> $totalQ,
            'is_completed'  => $isCompleted,
        ]);
    }

    // ── HALAMAN ADMIN: Detail hasil staff ──────────────────────────────
    public function detail($staff_id)
    {
        $usession = $this->getSession();
        if (!$usession) return redirect()->to(site_url('erp/login'));

        $user_info = $this->getUserInfo($usession);
        if (!$this->isAdmin($user_info)) return redirect()->to(site_url('erp/dashboard'));

        $company_id = $this->getCompanyId($user_info, $usession);
        $db = \Config\Database::connect();

        $dna = $db->table('ci_staff_dna')
            ->where('staff_id', $staff_id)
            ->where('company_id', $company_id)
            ->get()->getRowArray();

        if (!$dna) {
            return redirect()->to(site_url('erp/StaffDna'))->with('error', 'Data tidak ditemukan');
        }

        $answers = $db->table('ci_staff_dna_answers')
            ->where('dna_id', $dna['dna_id'])
            ->orderBy('question_no')
            ->get()->getResultArray();

        $answeredMap = [];
        foreach ($answers as $a) {
            $answeredMap[$a['question_no']] = $a;
        }

        $UsersModel = new UsersModel();
        $staffInfo  = $UsersModel->where('user_id', $staff_id)->first();
        $staffName  = trim(($staffInfo['first_name'] ?? '') . ' ' . ($staffInfo['last_name'] ?? ''));

        // Parse riwayat chat dari ai_analysis
        $chatHistory = json_decode($dna['ai_analysis'] ?? '', true);
        if (!is_array($chatHistory)) {
            if (!empty($dna['ai_analysis'])) {
                // Fallback jika berupa text analisis lama
                $chatHistory = [
                    ['role' => 'assistant', 'content' => $dna['ai_analysis']]
                ];
            } else {
                $chatHistory = [
                    ['role' => 'assistant', 'content' => "Halo! Saya adalah AI HR Analyst. Saya siap membantu Anda menganalisis dan menjawab pertanyaan seputar talenta, kepribadian, serta hasil asesmen dari **" . $staffName . "**. Silakan ajukan pertanyaan Anda."]
                ];
            }
        }

        $data = [
            'title'       => 'Staff DNA — ' . ($staffInfo['first_name'] ?? ''),
            'breadcrumbs' => 'Staff DNA',
            'path_url'    => 'staff-dna',
            'dna'         => $dna,
            'answeredMap' => $answeredMap,
            'staffInfo'   => $staffInfo,
            'questions'   => $this->getQuestions(),
            'chatHistory' => $chatHistory,
        ];
        $data['subview'] = view('erp/staff_dna/staff_dna_detail', $data);
        return view('erp/layout/layout_main', $data);
    }

    private function renderDetailView(array $d): string
    {
        $questions   = $d['questions'];
        $answeredMap = $d['answeredMap'];
        $dna         = $d['dna'];
        $staffInfo   = $d['staffInfo'];
        $staffName   = trim(($staffInfo['first_name']??'').' '.($staffInfo['last_name']??''));
        $chatHistory = $d['chatHistory'] ?? [];

        $catScores = [];
        foreach ($questions as $no => $q) {
            $val = isset($answeredMap[$no]) ? (int)$answeredMap[$no]['slider_value'] : 50;
            $cat = $q['category'];
            if (!isset($catScores[$cat])) $catScores[$cat] = ['total'=>0,'count'=>0];
            $catScores[$cat]['total'] += $val;
            $catScores[$cat]['count']++;
        }
        $catAvg = [];
        foreach ($catScores as $cat => $v) $catAvg[$cat] = round($v['total']/$v['count']);
        arsort($catAvg);
        $top5 = array_slice($catAvg, 0, 5, true);

        ob_start(); ?>
<style>
.dna-detail-header{background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:14px;padding:24px;color:#fff;margin-bottom:24px}
.cat-bar-wrap{height:10px;background:#f0f0f0;border-radius:5px;overflow:hidden}
.cat-bar-fill{height:100%;border-radius:5px;background:linear-gradient(90deg,#4f46e5,#7c3aed)}
.talent-pill{display:inline-block;background:#f0f0ff;color:#4f46e5;border-radius:99px;padding:4px 14px;font-size:12px;font-weight:700;margin:3px}
.mini-slider-bar{height:5px;background:#e9ecef;border-radius:3px}
.mini-slider-fill{height:100%;border-radius:3px;background:linear-gradient(90deg,#4f46e5,#7c3aed)}
.q-row-answered{border-left:3px solid #4f46e5}
.q-row-unanswered{border-left:3px solid #e9ecef;opacity:.6}

/* Chat styles */
#chatArea {
    height: 380px;
    overflow-y: auto;
    padding: 15px;
    background: #f8f9fa;
    border-bottom: 1px solid #eef2f6;
}
.chat-msg-user, .chat-msg-ai {
    display: flex;
    margin-bottom: 15px;
    align-items: flex-end;
}
.chat-msg-user {
    justify-content: flex-end;
}
.chat-msg-ai {
    justify-content: flex-start;
}
.msg-bubble {
    max-width: 80%;
    padding: 10px 14px;
    border-radius: 14px;
    font-size: 13px;
    line-height: 1.5;
    position: relative;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}
.chat-msg-user .msg-bubble {
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #ffffff;
    border-bottom-right-radius: 2px;
}
.chat-msg-ai .msg-bubble {
    background: #ffffff;
    color: #2d3748;
    border: 1px solid #e2e8f0;
    border-bottom-left-radius: 2px;
}
.chat-avatar {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    flex-shrink: 0;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}
.chat-avatar-ai {
    background: #ffffff;
    color: #4f46e5;
    border: 1px solid #e2e8f0;
    margin-right: 8px;
}
.chat-avatar-user {
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #ffffff;
    margin-left: 8px;
}
#chatInput {
    border-radius: 20px;
    padding: 8px 16px;
    border: 1px solid #cbd5e0;
    font-size: 13px;
    transition: all 0.2s ease;
}
#chatInput:focus {
    border-color: #4f46e5;
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
    outline: none;
}
#btnSendChat {
    border-radius: 50%;
    width: 34px;
    height: 34px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-left: 8px;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    border: none;
    color: #fff;
    transition: transform 0.1s ease;
}
#btnSendChat:active {
    transform: scale(0.95);
}
</style>
<div class="dna-detail-header">
  <div class="d-flex align-items-center">
    <div class="rounded-circle bg-white d-flex align-items-center justify-content-center mr-3" style="width:52px;height:52px;font-size:22px;font-weight:700;color:#4f46e5;flex-shrink:0"><?= strtoupper(substr($staffName,0,1)) ?></div>
    <div>
      <h5 class="mb-0 font-weight-700"><?= esc($staffName) ?></h5>
      <small class="opacity-75">Selesai: <?= $dna['completed_at']?date('d M Y H:i',strtotime($dna['completed_at'])):'-' ?> &nbsp;·&nbsp; <?= $dna['total_answered'] ?>/90 terjawab</small>
    </div>
    <div class="ml-auto"><span class="badge badge-light text-primary px-3 py-2"><i class="feather icon-check-circle mr-1"></i>Selesai</span></div>
  </div>
</div>
<div class="row">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="font-weight-700 mb-3"><i class="feather icon-award mr-1 text-primary"></i>Top 5 Talenta</h6>
        <?php foreach ($top5 as $cat => $avg): ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1"><span class="font-weight-600" style="font-size:13px"><?= esc($cat) ?></span><span class="text-primary font-weight-700" style="font-size:13px"><?= $avg ?>%</span></div>
          <div class="cat-bar-wrap"><div class="cat-bar-fill" style="width:<?= $avg ?>%"></div></div>
        </div>
        <?php endforeach; ?>
        <div class="mt-3"><?php foreach(array_keys($top5) as $c): ?><span class="talent-pill"><?= esc($c) ?></span><?php endforeach; ?></div>
      </div>
    </div>
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="font-weight-700 mb-3"><i class="feather icon-bar-chart-2 mr-1 text-primary"></i>Semua Kategori</h6>
        <?php foreach ($catAvg as $cat => $avg): ?>
        <div class="mb-2">
          <div class="d-flex justify-content-between mb-1"><small><?= esc($cat) ?></small><small class="text-muted"><?= $avg ?>%</small></div>
          <div class="cat-bar-wrap" style="height:6px"><div class="cat-bar-fill" style="width:<?= $avg ?>%"></div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <!-- Chat AI Box -->
    <div class="card border-0 shadow-sm mb-3" style="border-top:3px solid #4f46e5!important">
      <div class="card-body p-0">
        <!-- Header Chat -->
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
          <div>
            <h6 class="font-weight-700 mb-0"><i class="feather icon-message-square mr-2 text-primary"></i>Tanya AI tentang <?= esc($staffInfo['first_name'] ?? '') ?></h6>
            <small class="text-muted">Chat AI berbasis hasil asesmen</small>
          </div>
          <button class="btn btn-sm btn-outline-danger" id="btnResetChat" onclick="resetChat()" title="Reset Chat History">
            <i class="feather icon-rotate-ccw mr-1"></i>Reset Chat
          </button>
        </div>

        <!-- Chat Area -->
        <div id="chatArea">
          <!-- Messages will load here via JS -->
        </div>

        <!-- Typing Indicator -->
        <div id="typingIndicator" style="display:none; padding: 0 15px 15px 15px; background: #f8f9fa;">
          <div class="chat-msg-ai">
            <div class="chat-avatar chat-avatar-ai"><i class="feather icon-cpu"></i></div>
            <div class="msg-bubble" style="background:#fff; border: 1px solid #e2e8f0;">
              <div class="d-flex align-items-center py-1">
                <span class="spinner-grow spinner-grow-sm text-primary mr-1" role="status" style="width: 6px; height: 6px; animation-duration: 0.75s;"></span>
                <span class="spinner-grow spinner-grow-sm text-primary mr-1" role="status" style="width: 6px; height: 6px; animation-duration: 0.75s; animation-delay: 0.2s;"></span>
                <span class="spinner-grow spinner-grow-sm text-primary" role="status" style="width: 6px; height: 6px; animation-duration: 0.75s; animation-delay: 0.4s;"></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Input Area -->
        <div class="p-3 border-top bg-white">
          <div class="d-flex">
            <input type="text" id="chatInput" class="form-control flex-grow-1" placeholder="Tanyakan sesuatu tentang talenta staff ini..." onkeydown="if(event.key === 'Enter') sendChatMessage()">
            <button class="btn btn-primary" id="btnSendChat" onclick="sendChatMessage()">
              <i class="feather icon-send"></i>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Detail Jawaban -->
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="font-weight-700 mb-3"><i class="feather icon-list mr-1 text-primary"></i>Detail Jawaban (90 Pertanyaan)</h6>
        <div style="max-height:500px;overflow-y:auto;padding-right:6px">
          <?php foreach ($questions as $no => $q):
              $ans   = $answeredMap[$no] ?? null;
              $val   = $ans ? (int)$ans['slider_value'] : 50;
              $isAns = $ans && $ans['is_answered']==1;
              $label = $val<20?'Sangat Tidak Setuju':($val<40?'Tidak Setuju':($val<60?'Netral':($val<80?'Setuju':'Sangat Setuju')));
          ?>
          <div class="<?= $isAns?'q-row-answered':'q-row-unanswered' ?> pl-2 mb-3 py-1">
            <div class="d-flex justify-content-between align-items-start mb-1">
              <div><span class="text-muted" style="font-size:11px">No. <?= $no ?></span><span class="badge badge-light ml-1" style="font-size:10px;color:#4f46e5"><?= esc($q['category']) ?></span></div>
              <span class="font-weight-700 text-primary" style="font-size:12px;white-space:nowrap;margin-left:8px"><?= $val ?>/100</span>
            </div>
            <p class="mb-1" style="font-size:13px;line-height:1.4"><?= esc($q['text']) ?></p>
            <div class="d-flex align-items-center">
              <div class="mini-slider-bar flex-grow-1 mr-2"><div class="mini-slider-fill" style="width:<?= $val ?>%"></div></div>
              <small class="text-muted" style="white-space:nowrap"><?= $label ?></small>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let chatHistory = <?= json_encode($chatHistory) ?>;
const chatArea = document.getElementById('chatArea');
const chatInput = document.getElementById('chatInput');
const btnSendChat = document.getElementById('btnSendChat');
const btnResetChat = document.getElementById('btnResetChat');
const typingIndicator = document.getElementById('typingIndicator');

function formatMarkdown(text) {
    if (!text) return '';
    let escaped = text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
    
    escaped = escaped.replace(/\n/g, '<br>');
    escaped = escaped.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    escaped = escaped.replace(/(?:^|<br>)\s*[-*]\s+(.*?)(?=$|<br>)/g, function(match, p1) {
        return '<div class="pl-3 d-flex align-items-start"><span class="mr-2">•</span><span>' + p1 + '</span></div>';
    });
    return escaped;
}

function appendMessageUI(role, content, scroll = true) {
    const isUser = role === 'user';
    const div = document.createElement('div');
    div.className = isUser ? 'chat-msg-user' : 'chat-msg-ai';
    
    const formatted = formatMarkdown(content);
    
    if (isUser) {
        div.innerHTML = `
            <div class="msg-bubble">${formatted}</div>
            <div class="chat-avatar chat-avatar-user"><i class="feather icon-user"></i></div>
        `;
    } else {
        div.innerHTML = `
            <div class="chat-avatar chat-avatar-ai"><i class="feather icon-cpu"></i></div>
            <div class="msg-bubble">${formatted}</div>
        `;
    }
    
    chatArea.appendChild(div);
    if (scroll) {
        chatArea.scrollTop = chatArea.scrollHeight;
    }
}

function renderChat() {
    chatArea.innerHTML = '';
    chatHistory.forEach(msg => {
        appendMessageUI(msg.role, msg.content, false);
    });
    chatArea.scrollTop = chatArea.scrollHeight;
}

function sendChatMessage() {
    const text = chatInput.value.trim();
    if (!text) return;
    
    chatInput.value = '';
    chatInput.disabled = true;
    btnSendChat.disabled = true;
    
    // UI Update immediately
    appendMessageUI('user', text, true);
    
    // Show Typing Indicator
    typingIndicator.style.display = 'block';
    chatArea.scrollTop = chatArea.scrollHeight;
    
    const fd = new FormData();
    fd.append('staff_id', <?= (int)$dna['staff_id'] ?>);
    fd.append('message', text);
    fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
    
    fetch('<?= site_url('erp/StaffDna/send_chat') ?>', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        typingIndicator.style.display = 'none';
        chatInput.disabled = false;
        btnSendChat.disabled = false;
        chatInput.focus();
        
        if (res.status === 'ok') {
            chatHistory = res.history;
            appendMessageUI('assistant', res.response, true);
        } else {
            alert('Gagal: ' + (res.message || 'Coba lagi'));
        }
    })
    .catch(() => {
        typingIndicator.style.display = 'none';
        chatInput.disabled = false;
        btnSendChat.disabled = false;
        alert('Koneksi error, silakan coba lagi.');
    });
}

function resetChat() {
    if (!confirm('Apakah Anda yakin ingin mengatur ulang percakapan ini?')) return;
    
    btnResetChat.disabled = true;
    const fd = new FormData();
    fd.append('staff_id', <?= (int)$dna['staff_id'] ?>);
    fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
    
    fetch('<?= site_url('erp/StaffDna/reset_chat') ?>', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        btnResetChat.disabled = false;
        if (res.status === 'ok') {
            chatHistory = [
                {
                    role: 'assistant',
                    content: "Halo! Saya adalah AI HR Analyst. Saya siap membantu Anda menganalisis dan menjawab pertanyaan seputar talenta, kepribadian, serta hasil asesmen dari **<?= esc(addslashes($staffName)) ?>**. Silakan ajukan pertanyaan Anda."
                }
            ];
            renderChat();
        } else {
            alert('Gagal reset: ' + (res.message || 'Coba lagi'));
        }
    })
    .catch(() => {
        btnResetChat.disabled = false;
        alert('Koneksi error, silakan coba lagi.');
    });
}

// Initial render
document.addEventListener('DOMContentLoaded', () => {
    renderChat();
});
</script>
<?php
        return ob_get_clean();
    }

    // ── AJAX: Kirim Pesan Chat ──────────────────────────────────────────
    public function send_chat()
    {
        $usession = $this->getSession();
        if (!$usession) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Not logged in']);
        }

        $user_info = $this->getUserInfo($usession);
        if (!$this->isAdmin($user_info)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Akses ditolak']);
        }

        $company_id = $this->getCompanyId($user_info, $usession);
        $staff_id   = (int)$this->request->getPost('staff_id');
        $message    = trim($this->request->getPost('message') ?? '');

        if (empty($message)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Pesan tidak boleh kosong']);
        }

        $db  = \Config\Database::connect();
        $dna = $db->table('ci_staff_dna')
            ->where('staff_id', $staff_id)
            ->where('company_id', $company_id)
            ->get()->getRowArray();

        if (!$dna || $dna['status'] !== 'completed') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Assessment belum selesai']);
        }

        $answers = $db->table('ci_staff_dna_answers')
            ->where('dna_id', $dna['dna_id'])
            ->where('is_answered', 1)
            ->orderBy('question_no')
            ->get()->getResultArray();

        $UsersModel = new UsersModel();
        $staffInfo  = $UsersModel->where('user_id', $staff_id)->first();
        $staffName  = ($staffInfo['first_name'] ?? '') . ' ' . ($staffInfo['last_name'] ?? '');

        $questions = $this->getQuestions();
        $answeredMap = [];
        foreach ($answers as $a) {
            $answeredMap[$a['question_no']] = $a['slider_value'];
        }

        // Bangun context jawaban asesmen
        $context = "Nama Staff: {$staffName}\n";
        $context .= "Skala jawaban: 0 = Sangat Tidak Setuju, 50 = Netral, 100 = Sangat Setuju.\n\n";
        $context .= "JAWABAN ASESMEN:\n";
        foreach ($questions as $no => $q) {
            $val = $answeredMap[$no] ?? 50;
            $label = $val < 30 ? 'Tidak Setuju' : ($val < 45 ? 'Agak Tidak Setuju' : ($val > 70 ? 'Sangat Setuju' : ($val > 55 ? 'Setuju' : 'Netral')));
            $context .= "{$no}. [{$q['category']}] {$q['text']} → {$val}/100 ({$label})\n";
        }

        // Ambil riwayat chat lama
        $chatHistory = json_decode($dna['ai_analysis'] ?? '', true);
        if (!is_array($chatHistory)) {
            if (!empty($dna['ai_analysis'])) {
                $chatHistory = [
                    ['role' => 'assistant', 'content' => $dna['ai_analysis']]
                ];
            } else {
                $chatHistory = [
                    ['role' => 'assistant', 'content' => "Halo! Saya adalah AI HR Analyst. Saya siap membantu Anda menganalisis dan menjawab pertanyaan seputar talenta, kepribadian, serta hasil asesmen dari **" . $staffName . "**. Silakan ajukan pertanyaan Anda."]
                ];
            }
        }

        // Tambah pesan user ke riwayat
        $chatHistory[] = ['role' => 'user', 'content' => $message];

        // Bangun payload messages untuk API
        $apiMessages = [
            [
                'role' => 'system',
                'content' => "Kamu adalah HR Analyst ahli yang menganalisis kepribadian dan talenta karyawan bernama {$staffName} berdasarkan hasil asesmen psikologinya.\n\nBerikut adalah data hasil asesmen kepribadian karyawan tersebut:\n" . $context . "\n\nTugasmu adalah menjawab pertanyaan Super Admin seputar kepribadian, potensi, kekuatan, area pengembangan, dan kecocokan peran staff tersebut berdasarkan data asesmen di atas. Jawablah secara santun, solutif, profesional, terstruktur (gunakan bullet points jika perlu), dan langsung pada intinya dalam Bahasa Indonesia."
            ]
        ];

        // Masukkan riwayat percakapan sebelumnya
        foreach ($chatHistory as $msg) {
            $apiMessages[] = [
                'role' => $msg['role'],
                'content' => $msg['content']
            ];
        }

        // Panggil API
        $aiResponse = $this->callDeepSeekChat($apiMessages, $company_id);

        if (strpos($aiResponse, 'ERROR:') === 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => $aiResponse]);
        }

        // Tambah respons AI ke riwayat
        $chatHistory[] = ['role' => 'assistant', 'content' => $aiResponse];

        // Simpan ke db
        $db->table('ci_staff_dna')
            ->where('dna_id', $dna['dna_id'])
            ->update([
                'ai_analysis' => json_encode($chatHistory),
                'analyzed_at' => date('Y-m-d H:i:s'),
            ]);

        return $this->response->setJSON([
            'status'   => 'ok',
            'response' => $aiResponse,
            'history'  => $chatHistory,
        ]);
    }

    // ── AJAX: Reset Chat ────────────────────────────────────────────────
    public function reset_chat()
    {
        $usession = $this->getSession();
        if (!$usession) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Not logged in']);
        }

        $user_info = $this->getUserInfo($usession);
        if (!$this->isAdmin($user_info)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Akses ditolak']);
        }

        $company_id = $this->getCompanyId($user_info, $usession);
        $staff_id   = (int)$this->request->getPost('staff_id');

        $db  = \Config\Database::connect();
        $dna = $db->table('ci_staff_dna')
            ->where('staff_id', $staff_id)
            ->where('company_id', $company_id)
            ->get()->getRowArray();

        if (!$dna) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Data tidak ditemukan']);
        }

        $db->table('ci_staff_dna')
            ->where('dna_id', $dna['dna_id'])
            ->update([
                'ai_analysis' => null,
                'analyzed_at' => null,
            ]);

        return $this->response->setJSON(['status' => 'ok']);
    }

    // ── 90 Pertanyaan TalentDNA (dari PDF) ─────────────────────────────
    public function getQuestions(): array
    {
        return [
            1  => ['text' => 'Menurut saya, perubahan akan selalu terjadi dan tidak dapat dihindari.', 'category' => 'Adaptif'],
            2  => ['text' => 'Saya siap menyesuaikan diri dengan perubahan yang terjadi.', 'category' => 'Adaptif'],
            3  => ['text' => 'Saya spontan membantu orang lain yang sedang kesulitan.', 'category' => 'Caring'],
            4  => ['text' => 'Saya tertarik untuk mengembangkan ide-ide baru.', 'category' => 'Inovatif'],
            5  => ['text' => 'Saya berupaya mencari titik temu untuk menghindari konflik.', 'category' => 'Harmonis'],
            6  => ['text' => 'Saya selalu berfikir tentang dampak apa yang saya bisa berikan untuk orang lain.', 'category' => 'Caring'],
            7  => ['text' => 'Saya konsisten menjalankan kesepakatan dan ketetapan.', 'category' => 'Konsisten'],
            8  => ['text' => 'Saya mampu mengidentifikasi akar masalah dengan mudah.', 'category' => 'Analitis'],
            9  => ['text' => 'Saya terbuka untuk memaafkan kesalahan orang lain.', 'category' => 'Empati'],
            10 => ['text' => 'Saya mengendalikan dan memonitor setiap aktivitas agar mendapat hasil yang baik.', 'category' => 'Kontrol'],
            11 => ['text' => 'Saya berupaya menyempurnakan apa pun yang sedang dilakukan.', 'category' => 'Perfeksionis'],
            12 => ['text' => 'Saya mampu meyakinkan orang lain dengan mudah.', 'category' => 'Convincing'],
            13 => ['text' => 'Saya tergerak untuk mencari kejelasan mengenai situasi yang terjadi.', 'category' => 'Analitis'],
            14 => ['text' => 'Saya berani menolak permintaan atau tindakan yang dirasa tidak sesuai.', 'category' => 'Asertif'],
            15 => ['text' => 'Saya memiliki kepercayaan diri saat berhadapan dengan orang lain.', 'category' => 'Percaya Diri'],
            16 => ['text' => 'Menyendiri dan mengobservasi adalah cara saya menemukan solusi.', 'category' => 'Kontemplasi'],
            17 => ['text' => 'Saya menikmati proses mempelajari hal baru.', 'category' => 'Learner'],
            18 => ['text' => 'Saya termotivasi oleh masa depan dibandingkan masa lalu.', 'category' => 'Visioner'],
            19 => ['text' => 'Saya merasa puas jika seluruh daftar tugas (to-do list) saya selesai.', 'category' => 'Achiever'],
            20 => ['text' => 'Saya tergerak untuk memberikan masukan agar orang dapat memperbaiki kesalahan yang telah dilakukannya.', 'category' => 'Developer'],
            21 => ['text' => 'Saya tidak ingin menjadi orang yang biasa-biasa saja.', 'category' => 'Excellence'],
            22 => ['text' => 'Saya mampu menularkan semangat kepada orang lain.', 'category' => 'Energizer'],
            23 => ['text' => 'Saya bisa memanage banyak pekerjaan dengan banyak energi.', 'category' => 'Energizer'],
            24 => ['text' => 'Saya akan menegur siapapun yang tidak mengikuti arahan.', 'category' => 'Disiplin'],
            25 => ['text' => 'Saya mampu menasihati orang lain untuk fokus pada hal yang paling prioritas.', 'category' => 'Fokus'],
            26 => ['text' => 'Saya senantiasa memegang teguh prinsip.', 'category' => 'Prinsip'],
            27 => ['text' => 'Saya mempertimbangkan beberapa langkah alternatif sebelum memutuskan.', 'category' => 'Strategis'],
            28 => ['text' => 'Saya memastikan setiap pekerjaan dituntaskan.', 'category' => 'Achiever'],
            29 => ['text' => 'Saya dapat meyakinkan kelompok bahwa selalu ada hal baik di setiap situasi.', 'category' => 'Optimis'],
            30 => ['text' => 'Saya mengajak anggota tim untuk berpartisipasi aktif.', 'category' => 'Kolaborasi'],
            31 => ['text' => 'Saya menyadarkan orang lain dengan menunjukkan konsekuensi yang sepadan.', 'category' => 'Developer'],
            32 => ['text' => 'Saya menghargai perbedaan setiap orang.', 'category' => 'Inklusif'],
            33 => ['text' => 'Saya bekerja sesuai prosedur.', 'category' => 'Konsisten'],
            34 => ['text' => 'Saya antusias mendiskusikan ide.', 'category' => 'Inovatif'],
            35 => ['text' => 'Mencari kesepakatan bersama lebih berguna dibandingkan memaksakan kehendak.', 'category' => 'Harmonis'],
            36 => ['text' => 'Saat bergaul, saya menyesuaikan diri dengan keunikan setiap orang.', 'category' => 'Adaptif'],
            37 => ['text' => 'Saya selalu ingin meraih prestasi yang lebih baik.', 'category' => 'Excellence'],
            38 => ['text' => 'Saat diperlukan, saya mampu menyiapkan berbagai alternatif solusi.', 'category' => 'Strategis'],
            39 => ['text' => 'Saya mengembangkan anggota tim sesuai dengan kekuatan dan kelemahannya.', 'category' => 'Developer'],
            40 => ['text' => 'Saya mampu mendisiplinkan orang lain untuk mengikuti aturan.', 'category' => 'Disiplin'],
            41 => ['text' => 'Saya memiliki jaringan pertemanan yang luas.', 'category' => 'Connector'],
            42 => ['text' => 'Saya selalu meminta masukan terhadap ide dan pemikiran yang saya sampaikan.', 'category' => 'Learner'],
            43 => ['text' => 'Saya tidak ragu untuk mengambil alih kontrol untuk mengendalikan situasi.', 'category' => 'Commanding'],
            44 => ['text' => 'Bagi saya segala sesuatu harus diletakkan pada tempatnya.', 'category' => 'Kontrol'],
            45 => ['text' => 'Saya senang bekerja dalam kelompok.', 'category' => 'Kolaborasi'],
            46 => ['text' => 'Saya mampu menemukan cara yang lebih efektif untuk menyelesaikan masalah dengan cepat.', 'category' => 'Inovatif'],
            47 => ['text' => 'Saya berinisiatif memulai percakapan dengan orang yang baru saya kenal.', 'category' => 'Connector'],
            48 => ['text' => 'Diskusi informal adalah cara saya memahami kondisi orang lain.', 'category' => 'Empati'],
            49 => ['text' => 'Saya semangat jika pencapaian saya lebih baik dari orang lain.', 'category' => 'Kompetitif'],
            50 => ['text' => 'Pengalaman orang lain adalah informasi yang berharga bagi saya.', 'category' => 'Learner'],
            51 => ['text' => 'Saya selalu ingin tahu perkembangan informasi terkini.', 'category' => 'Learner'],
            52 => ['text' => 'Saya terbuka untuk menampung keluh kesah orang lain.', 'category' => 'Empati'],
            53 => ['text' => 'Menurut saya perkataan dan pemikiran saja tidak cukup, jika tidak ada aksi nyata.', 'category' => 'Aktivator'],
            54 => ['text' => 'Saya memperhitungkan setiap resiko untuk menghindari masalah.', 'category' => 'Analitis'],
            55 => ['text' => 'Saya mengetahui batas waktu dan hasil dari setiap penugasan.', 'category' => 'Fokus'],
            56 => ['text' => 'Saya bisa bekerja dalam situasi penuh tekanan.', 'category' => 'Resiliensi'],
            57 => ['text' => 'Saya pandai menjelaskan ide kepada orang lain.', 'category' => 'Komunikatif'],
            58 => ['text' => 'Saya mampu mendengarkan orang lain dengan seksama dan memberikan respon yang sesuai.', 'category' => 'Empati'],
            59 => ['text' => 'Saya mendapat pencerahan ketika saya menjelaskan apa yang saya pikirkan.', 'category' => 'Komunikatif'],
            60 => ['text' => 'Saya mampu merancang aktivitas dengan langkah yang jelas dan detil.', 'category' => 'Terorganisir'],
            61 => ['text' => 'Saya proaktif menawarkan bantuan kepada orang lain.', 'category' => 'Caring'],
            62 => ['text' => 'Saya peka terhadap perasaan orang lain.', 'category' => 'Empati'],
            63 => ['text' => 'Saat terjadi kekacauan, saya dapat memberikan arahan yang jelas cara mengatasinya.', 'category' => 'Commanding'],
            64 => ['text' => 'Saya suka bekerja dengan ukuran yang jelas.', 'category' => 'Fokus'],
            65 => ['text' => 'Saya terdorong untuk membantu orang lain untuk mendapatkan haknya.', 'category' => 'Inklusif'],
            66 => ['text' => 'Saya mempelajari apa yang sudah terjadi sebagai referensi dalam merespon situasi saat ini.', 'category' => 'Kontemplasi'],
            67 => ['text' => 'Saya selalu dapat diandalkan.', 'category' => 'Konsisten'],
            68 => ['text' => 'Saya bersemangat jika ada hal yang bisa saya perbaiki.', 'category' => 'Perfeksionis'],
            69 => ['text' => 'Menurut saya, gegabah hanya akan membawa malapetaka.', 'category' => 'Analitis'],
            70 => ['text' => 'Saya memberikan umpan balik pada waktu yang tepat terhadap kinerja anggota tim.', 'category' => 'Developer'],
            71 => ['text' => 'Persahabatan adalah sesuatu yang penting bagi saya.', 'category' => 'Connector'],
            72 => ['text' => 'Saya percaya semua sebab ada akibatnya.', 'category' => 'Prinsip'],
            73 => ['text' => 'Saya fokus pada apa yang menjadi kekuatan diri untuk mengatasi kelemahan.', 'category' => 'Excellence'],
            74 => ['text' => 'Saya percaya dengan kemampuan diri sendiri.', 'category' => 'Percaya Diri'],
            75 => ['text' => 'Saya memastikan segala rencana bukan hanya angan-angan.', 'category' => 'Aktivator'],
            76 => ['text' => 'Saya memerlukan waktu untuk memahami sebuah situasi.', 'category' => 'Kontemplasi'],
            77 => ['text' => 'Saya berani mengambil keputusan saat orang lain ragu.', 'category' => 'Commanding'],
            78 => ['text' => 'Saya membagi tugas dengan baik agar semua selesai sesuai rencana.', 'category' => 'Terorganisir'],
            79 => ['text' => 'Saya percaya kita adalah bagian dari sesuatu yang lebih besar dan terkoneksi satu sama lainnya.', 'category' => 'Prinsip'],
            80 => ['text' => 'Saya memutuskan berdasarkan fakta dan data.', 'category' => 'Analitis'],
            81 => ['text' => 'Tindakan saya selalu selaras dengan nilai-nilai yang saya yakini.', 'category' => 'Prinsip'],
            82 => ['text' => 'Bertanya dan berdiskusi adalah cara saya memahami situasi.', 'category' => 'Learner'],
            83 => ['text' => 'Saya mampu menggerakkan orang lain untuk memulai sebuah projek.', 'category' => 'Aktivator'],
            84 => ['text' => 'Saya memastikan setiap orang mendapatkan haknya dengan adil.', 'category' => 'Inklusif'],
            85 => ['text' => 'Saya yakin ada banyak cara untuk menyelesaikan tugas atau masalah.', 'category' => 'Inovatif'],
            86 => ['text' => 'Saya fokus pada kesempatan di masa mendatang dan apa yang akan terjadi.', 'category' => 'Visioner'],
            87 => ['text' => 'Saya berani menyampaikan perasaan, pendapat, atau pilihan terhadap sesuatu yang dirasa benar, secara terbuka.', 'category' => 'Asertif'],
            88 => ['text' => 'Saya menyusun prioritas berdasarkan tujuan yang ditetapkan.', 'category' => 'Fokus'],
            89 => ['text' => 'Saya menyukai segala sesuatu yang tersusun rapi dan terorganisir.', 'category' => 'Terorganisir'],
            90 => ['text' => 'Saya ingin keberadaan saya memberikan dampak positif bagi orang lain dan lingkungan.', 'category' => 'Caring'],
        ];
    }
}
