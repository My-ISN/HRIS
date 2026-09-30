<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\RentalModel;
use App\Models\RentalReviewsModel;
use App\Libraries\ReviewSetup;
use App\Libraries\ReviewRequestService;

/**
 * Kuesioner / Review Pelanggan.
 *  - Publik      : rental-review (form umum), rental-review/t/{token} (link WhatsApp per rental)
 *  - Client      : erp/my-questionnaires (daftar & isi kuesioner rental yang sudah dikembalikan)
 *  - Admin       : erp/rental-reviews (dashboard), /questions (kelola pertanyaan), /analytics
 */
class RentalReview extends BaseController
{
    // ─────────────────────────────────────────────────────────────
    // Helper
    // ─────────────────────────────────────────────────────────────
    private function sessionUser(): ?array
    {
        $us = \Config\Services::session()->get('sup_username');
        if (!$us || empty($us['sup_user_id'])) {
            return null;
        }
        return (new UsersModel())->where('user_id', $us['sup_user_id'])->first() ?: null;
    }

    /** company / super_user, atau staff dengan hak "rental_reviews" */
    private function isAdmin(?array $u): bool
    {
        if (!$u) {
            return false;
        }
        if (in_array($u['user_type'] ?? '', ['company', 'super_user'], true)) {
            return true;
        }
        return ($u['user_type'] ?? '') === 'staff' && in_array('rental_reviews', staff_role_resource());
    }

    private function isBackOffice(?array $u): bool
    {
        return $u && in_array($u['user_type'] ?? '', ['company', 'super_user', 'staff'], true);
    }

    private function json(array $data)
    {
        $data['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($data);
    }

    private function companyIdOf(array $u): int
    {
        return (($u['user_type'] ?? '') === 'staff') ? (int) $u['company_id'] : (int) $u['user_id'];
    }

    /**
     * Validasi & simpan satu kuesioner (dipakai form umum, link token, dan halaman client).
     * $meta: nama, no_hp, rental_id|null, renter_id|null, invoice|null
     * @return array ['ok'=>bool, 'msg'=>string, 'review_id'=>int]
     */
    private function persistReview(array $meta, $answers, string $saran, $rekomendasi, ?string $kesesuaianAdmin = null, ?string $masukanAdmin = null): array
    {
        ReviewSetup::ensure();
        $db        = \Config\Database::connect();
        $questions = ReviewSetup::activeQuestions();
        $answers   = is_array($answers) ? $answers : [];

        // 1. Validasi jawaban terhadap pertanyaan AKTIF
        $clean = [];
        foreach ($questions as $q) {
            $qid = (int) $q['id'];
            $val = trim((string) ($answers[$qid] ?? ''));
            $req = (int) ($q['is_required'] ?? 1) === 1;

            if ($val === '') {
                if ($req) {
                    return ['ok' => false, 'msg' => 'Mohon lengkapi semua pertanyaan yang wajib diisi.', 'review_id' => 0];
                }
                continue;
            }
            if ($q['question_type'] === 'rating') {
                $n = (int) $val;
                if ($n < 1 || $n > 5) {
                    return ['ok' => false, 'msg' => 'Nilai harus antara 1 sampai 5.', 'review_id' => 0];
                }
                $val = (string) $n;
            } else {
                $val = mb_substr($val, 0, 2000);
            }
            $clean[$qid] = $val;
        }

        if ($rekomendasi === null || $rekomendasi === '' || !in_array((string) $rekomendasi, ['0', '1'], true)) {
            return ['ok' => false, 'msg' => 'Silakan pilih rekomendasi terlebih dahulu.', 'review_id' => 0];
        }

        // 2. Satu kuesioner per rental
        $rentalId = !empty($meta['rental_id']) ? (int) $meta['rental_id'] : null;
        if ($rentalId && $db->table('rental_reviews')->where('rental_id', $rentalId)->countAllResults() > 0) {
            return ['ok' => false, 'msg' => 'Kuesioner untuk rental ini sudah pernah diisi. Terima kasih!', 'review_id' => 0];
        }

        // 3. Ringkasan untuk kolom lama (rating_kurir / rating_laptop)
        $q_map = [];
        foreach ($questions as $q) { $q_map[(int) $q['id']] = $q; }
        $sum = ['kurir' => [0, 0], 'laptop' => [0, 0]];
        $txt = ['kurir' => [], 'laptop' => []];
        foreach ($clean as $qid => $val) {
            $q = $q_map[$qid];
            if (!isset($sum[$q['category']])) { continue; }
            if ($q['question_type'] === 'rating') {
                $sum[$q['category']][0] += (int) $val;
                $sum[$q['category']][1]++;
            } else {
                $txt[$q['category']][] = $val;
            }
        }
        $avg = fn($c) => $sum[$c][1] > 0 ? (int) round($sum[$c][0] / $sum[$c][1]) : 0;

        $row = [
            'nama_penyewa'     => mb_substr((string) ($meta['nama'] ?? ''), 0, 150),
            'no_hp'            => mb_substr((string) ($meta['no_hp'] ?? ''), 0, 30),
            'saran'            => mb_substr($saran, 0, 2000),
            'kesesuaian_admin' => $kesesuaianAdmin ?: 'sudah_sesuai',
            'masukan_admin'    => $masukanAdmin ?: null,
            'rekomendasi'      => (int) $rekomendasi,
            'rating_kurir'     => $avg('kurir'),
            'ulasan_kurir'     => implode(' | ', $txt['kurir']),
            'rating_laptop'    => $avg('laptop'),
            'ulasan_laptop'    => implode(' | ', $txt['laptop']),
            'created_at'       => date('Y-m-d H:i:s'),
        ];
        if ($rentalId) {
            $row['rental_id'] = $rentalId;
            $row['renter_id'] = !empty($meta['renter_id']) ? (int) $meta['renter_id'] : null;
        }

        // 4. Simpan
        $db->transStart();
        $db->table('rental_reviews')->insert($row);
        $reviewId = (int) $db->insertID();

        $ins = [];
        foreach ($clean as $qid => $val) {
            $ins[] = ['review_id' => $reviewId, 'question_id' => $qid, 'answer_value' => $val, 'created_at' => date('Y-m-d H:i:s')];
        }
        if ($ins) {
            $db->table('rental_review_answers')->insertBatch($ins);
        }
        if ($rentalId) {
            $db->table('ci_rental_review_requests')->where('rental_id', $rentalId)->update(['review_id' => $reviewId]);
        }
        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['ok' => false, 'msg' => 'Gagal menyimpan kuesioner. Silakan coba lagi.', 'review_id' => 0];
        }

        // 5. Notifikasi nilai rendah ke admin (opsional)
        try { $this->alertLowScores($reviewId, $meta, $clean, $q_map); } catch (\Throwable $e) { log_message('error', 'review alert: ' . $e->getMessage()); }

        return ['ok' => true, 'msg' => '', 'review_id' => $reviewId];
    }

    private function alertLowScores(int $reviewId, array $meta, array $clean, array $q_map): void
    {
        $phone = preg_replace('/\D/', '', ReviewSetup::get('alert_phone'));
        if ($phone === '') {
            return;
        }
        $limit = max(1, min(4, (int) ReviewSetup::get('alert_threshold', '2')));
        $low   = [];
        foreach ($clean as $qid => $val) {
            if ($q_map[$qid]['question_type'] === 'rating' && (int) $val <= $limit) {
                $low[] = '• ' . $q_map[$qid]['question_text'] . ': *' . $val . '*';
            }
        }
        if (!$low) {
            return;
        }
        $msg  = "⚠️ *Nilai kuesioner rendah*\n\n";
        $msg .= 'Penyewa: ' . ($meta['nama'] ?? '-') . (!empty($meta['invoice']) ? ' (Invoice ' . $meta['invoice'] . ')' : '') . "\n\n";
        $msg .= implode("\n", $low) . "\n\n";
        $msg .= 'Detail: ' . site_url('erp/rental-reviews');
        (new \App\Libraries\RentalBillingService())->sendWa($phone, $msg);
    }

    // ─────────────────────────────────────────────────────────────
    // PUBLIK: form umum (tanpa rental) & link token dari WhatsApp
    // ─────────────────────────────────────────────────────────────
    public function form()
    {
        ReviewSetup::ensure();
        try { $xin_system = (new SystemModel())->where('setting_id', 1)->first(); }
        catch (\Throwable $e) { $xin_system = ['application_name' => 'HRIS']; }

        return view('public/rental_review_form', [
            'title'     => 'Kuesioner Pengalaman Sewa | ' . ($xin_system['application_name'] ?? 'Istana Komputer'),
            'questions' => ReviewSetup::activeQuestions(),
            'mode'      => 'public',
            'submitUrl' => site_url('rental-review/submit'),
            'rental'    => null,
            'token'     => null,
        ]);
    }

    public function submit()
    {
        $nama = trim($this->request->getPost('nama_penyewa') ?? '');
        if ($nama === '') {
            return $this->json(['success' => false, 'msg' => 'Nama lengkap wajib diisi.']);
        }
        $kesesuaian = trim($this->request->getPost('kesesuaian_admin') ?? 'sudah_sesuai');
        $masukan    = trim($this->request->getPost('masukan_admin') ?? '');
        $res = $this->persistReview(
            ['nama' => $nama, 'no_hp' => trim($this->request->getPost('no_hp') ?? '')],
            $this->request->getPost('answers'),
            trim($this->request->getPost('saran') ?? ''),
            $this->request->getPost('rekomendasi'),
            $kesesuaian,
            $masukan
        );
        return $this->json(['success' => $res['ok'], 'msg' => $res['msg']]);
    }

    public function token_form($token = '')
    {
        ReviewSetup::ensure();
        $svc  = new ReviewRequestService();
        $base = ['title' => 'Kuesioner Pelanggan | Istana Komputer', 'questions' => ReviewSetup::activeQuestions(), 'mode' => 'token', 'submitUrl' => site_url('rental-review/t-submit'), 'rental' => null, 'token' => null];

        $req = $svc->findByToken((string) $token);
        if (!$req) {
            return view('public/rental_review_form', $base + ['notice' => 'Link kuesioner tidak valid atau sudah tidak berlaku.', 'notice_icon' => '⚠️']);
        }
        $done = !empty($req['review_id']) || \Config\Database::connect()->table('rental_reviews')->where('rental_id', $req['rental_id'])->countAllResults() > 0;
        if ($done) {
            return view('public/rental_review_form', $base + ['notice' => 'Kuesioner untuk rental ini sudah diisi. Terima kasih atas masukan Anda! 🙏', 'notice_icon' => '✅']);
        }

        return view('public/rental_review_form', [
            'title'     => $base['title'],
            'questions' => ReviewSetup::activeQuestions(),
            'mode'      => 'token',
            'submitUrl' => site_url('rental-review/t-submit'),
            'rental'    => (new RentalModel())->find($req['rental_id']),
            'token'     => (string) $token,
        ]);
    }

    public function token_submit()
    {
        $svc = new ReviewRequestService();
        $req = $svc->findByToken((string) $this->request->getPost('token'));
        if (!$req) {
            return $this->json(['success' => false, 'msg' => 'Link kuesioner tidak valid.']);
        }
        $rental = (new RentalModel())->find($req['rental_id']);
        if (!$rental) {
            return $this->json(['success' => false, 'msg' => 'Data rental tidak ditemukan.']);
        }
        $kesesuaian = trim($this->request->getPost('kesesuaian_admin') ?? '');
        $masukan    = trim($this->request->getPost('masukan_admin') ?? '');
        $res = $this->persistReview(
            ['nama' => $svc->clientName($rental), 'no_hp' => $rental['whatsapp'] ?? '', 'rental_id' => $rental['rental_id'],
             'renter_id' => $rental['renter_id'] ?? null, 'invoice' => $rental['invoice_number'] ?? null],
            $this->request->getPost('answers'),
            trim($this->request->getPost('saran') ?? ''),
            $this->request->getPost('rekomendasi'),
            $kesesuaian ?: null,
            $masukan ?: null
        );
        return $this->json(['success' => $res['ok'], 'msg' => $res['msg']]);
    }

    // ─────────────────────────────────────────────────────────────
    // CLIENT: menu "Kuesioner" (erp/my-questionnaires)
    // ─────────────────────────────────────────────────────────────
    public function my_list()
    {
        $u = $this->sessionUser();
        if (!$u) {
            return redirect()->to(site_url('erp/login'));
        }
        ReviewSetup::ensure();

        $db = \Config\Database::connect();
        $b  = $db->table('ci_rentals r')
            ->select("r.rental_id, r.invoice_number, r.invoice_date, r.total_laptop, r.status, r.nama_pribadi, r.nama_perusahaan, r.whatsapp, r.renter_id,
                      rv.id AS review_id, rv.created_at AS reviewed_at,
                      (SELECT AVG(CAST(a.answer_value AS DECIMAL(4,2))) FROM rental_review_answers a
                         JOIN rental_review_questions qq ON qq.id = a.question_id AND qq.question_type = 'rating'
                        WHERE a.review_id = rv.id) AS avg_score,
                      rq.token, rq.sent_at", false)
            ->join('rental_reviews rv', 'rv.rental_id = r.rental_id', 'left')
            ->join('ci_rental_review_requests rq', 'rq.rental_id = r.rental_id', 'left')
            ->whereIn('r.status', ReviewSetup::RETURNED_STATUSES);

        $backOffice = $this->isBackOffice($u);
        if ($backOffice) {
            $b->join('ci_invoices i', 'i.rental_id = r.rental_id', 'inner')->where('i.company_id', $this->companyIdOf($u));
        } else {
            $b->where('r.renter_id', $u['user_id']);
        }
        $rows = $b->orderBy('r.rental_id', 'DESC')->limit(300)->get()->getResultArray();

        try { $xin_system = (new SystemModel())->where('setting_id', 1)->first(); }
        catch (\Throwable $e) { $xin_system = ['application_name' => 'HRIS']; }

        $data = [
            'title'       => 'Kuesioner | ' . ($xin_system['application_name'] ?? 'HRIS'),
            'breadcrumbs' => 'Kuesioner',
            'path_url'    => 'my_questionnaires',
            'rows'        => $rows,
            'backOffice'  => $backOffice,
            'svc'         => new ReviewRequestService(),
        ];
        $data['subview'] = view('erp/rentals/my_questionnaires', $data);
        return view('erp/layout/layout_main', $data);
    }

    /** Ambil rental yang boleh diakses user ini; null bila tidak boleh. */
    private function accessibleRental(int $rentalId, array $u): ?array
    {
        $rental = (new RentalModel())->find($rentalId);
        if (!$rental) {
            return null;
        }
        if ($this->isBackOffice($u) || (int) $rental['renter_id'] === (int) $u['user_id']) {
            return $rental;
        }
        return null;
    }

    public function my_fill($rentalId = 0)
    {
        $u = $this->sessionUser();
        if (!$u) {
            return redirect()->to(site_url('erp/login'));
        }
        ReviewSetup::ensure();

        $card = fn(string $html) => '<div class="card"><div class="card-body text-center py-5">' . $html
              . '<div class="mt-4"><a href="' . site_url('erp/my-questionnaires') . '" class="btn btn-primary btn-sm">Kembali ke daftar</a></div></div></div>';

        $rental = $this->accessibleRental((int) $rentalId, $u);
        $body   = null;
        if (!$rental) {
            $body = $card('<h5>Rental tidak ditemukan</h5><p class="text-muted mb-0">Anda tidak memiliki akses ke rental ini.</p>');
        } elseif (!in_array($rental['status'], ReviewSetup::RETURNED_STATUSES, true)) {
            $body = $card('<h5>Belum bisa diisi</h5><p class="text-muted mb-0">Kuesioner tersedia setelah laptop dikembalikan.</p>');
        } elseif (\Config\Database::connect()->table('rental_reviews')->where('rental_id', $rental['rental_id'])->countAllResults() > 0) {
            $body = $card('<h5>Sudah diisi</h5><p class="text-muted mb-0">Kuesioner untuk rental ini sudah pernah diisi. Terima kasih! 🙏</p>');
        }

        if ($body === null) {
            $body = view('erp/rentals/questionnaire_form', [
                'questions' => ReviewSetup::activeQuestions(),
                'mode'      => 'client',
                'submitUrl' => site_url('erp/my-questionnaires/submit'),
                'rental'    => $rental,
                'token'     => null,
                'rentalId'  => (int) $rental['rental_id'],
            ]);
        }

        try { $xin_system = (new SystemModel())->where('setting_id', 1)->first(); }
        catch (\Throwable $e) { $xin_system = ['application_name' => 'HRIS']; }

        $data = [
            'title'       => 'Kuesioner | ' . ($xin_system['application_name'] ?? 'HRIS'),
            'breadcrumbs' => 'Kuesioner',
            'path_url'    => 'my_questionnaires',
            'subview'     => $body,
        ];
        return view('erp/layout/layout_main', $data);
    }

    public function my_submit()
    {
        $u = $this->sessionUser();
        if (!$u) {
            return $this->json(['success' => false, 'msg' => 'Sesi habis, silakan login ulang.']);
        }
        $rental = $this->accessibleRental((int) $this->request->getPost('rental_id'), $u);
        if (!$rental) {
            return $this->json(['success' => false, 'msg' => 'Rental tidak ditemukan.']);
        }
        if (!in_array($rental['status'], ReviewSetup::RETURNED_STATUSES, true)) {
            return $this->json(['success' => false, 'msg' => 'Kuesioner tersedia setelah laptop dikembalikan.']);
        }

        $kesesuaian = trim($this->request->getPost('kesesuaian_admin') ?? '');
        $masukan    = trim($this->request->getPost('masukan_admin') ?? '');
        $svc = new ReviewRequestService();
        $res = $this->persistReview(
            ['nama' => $svc->clientName($rental), 'no_hp' => $rental['whatsapp'] ?? '', 'rental_id' => $rental['rental_id'],
             'renter_id' => $rental['renter_id'] ?? null, 'invoice' => $rental['invoice_number'] ?? null],
            $this->request->getPost('answers'),
            trim($this->request->getPost('saran') ?? ''),
            $this->request->getPost('rekomendasi'),
            $kesesuaian ?: null,
            $masukan ?: null
        );
        return $this->json(['success' => $res['ok'], 'msg' => $res['msg']]);
    }

    /** POST erp/my-questionnaires/send-link — admin: kirim link kuesioner / pengingat via WhatsApp */
    public function send_link()
    {
        $u = $this->sessionUser();
        if (!$this->isBackOffice($u)) {
            return $this->json(['success' => false, 'message' => 'Tidak punya izin.']);
        }
        $rental = (new RentalModel())->find((int) $this->request->getPost('rental_id'));
        if (!$rental) {
            return $this->json(['success' => false, 'message' => 'Rental tidak ditemukan.']);
        }
        $svc = new ReviewRequestService();
        $req = $svc->ensureRequest((int) $rental['rental_id']);
        if (!empty($req['review_id'])) {
            return $this->json(['success' => false, 'message' => 'Kuesioner rental ini sudah diisi.']);
        }
        // only_link=1 : hanya buat / ambil link (untuk tombol Salin Link), tanpa kirim WhatsApp
        if ($this->request->getPost('only_link') === '1') {
            return $this->json(['success' => true, 'message' => 'Link siap disalin.', 'link' => $svc->link($req['token'])]);
        }
        $ok = $svc->send($req, $rental, !empty($req['sent_at']));
        return $this->json([
            'success' => $ok,
            'message' => $ok ? 'Link kuesioner dikirim via WhatsApp.' : 'Gagal mengirim WhatsApp (nomor kosong / gateway bermasalah). Gunakan tombol Salin Link.',
            'link'    => $svc->link($req['token']),
        ]);
    }

    // ===========================
    // ADMIN: Dashboard Hasil Review
    // ===========================
    public function dashboard()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        // Security Check
        $UsersModel = new UsersModel();
        $usession = $session->get('sup_username');
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company') {
            if (!in_array('rental_reviews', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $RentalReviewsModel = new RentalReviewsModel();
        $SystemModel        = new SystemModel();

        try { $xin_system = $SystemModel->where('setting_id', 1)->first(); }
        catch (\Throwable $e) { $xin_system = ['application_name' => 'HRIS']; }

        $data['title']       = 'Review Pelanggan | ' . ($xin_system['application_name'] ?? 'HRIS');
        $data['breadcrumbs'] = 'Review Pelanggan';
        $data['path_url']    = 'rental-reviews';

        // Semua review terbaru (untuk statistik keseluruhan)
        $allReviews = $RentalReviewsModel->orderBy('created_at', 'DESC')->findAll();

        // Statistik
        $data['total']       = count($allReviews);
        $data['avg_kurir']   = $data['total'] > 0
            ? round(array_sum(array_column($allReviews, 'rating_kurir')) / $data['total'], 1)
            : 0;
        $data['avg_laptop']  = $data['total'] > 0
            ? round(array_sum(array_column($allReviews, 'rating_laptop')) / $data['total'], 1)
            : 0;
        $data['avg_overall'] = $data['total'] > 0
            ? round(($data['avg_kurir'] + $data['avg_laptop']) / 2, 1)
            : 0;

        // Hitung yang rekomendasikan
        $data['rekomen_ya']   = count(array_filter($allReviews, fn($r) => $r['rekomendasi'] == 1));
        $data['rekomen_tidak']= count(array_filter($allReviews, fn($r) => $r['rekomendasi'] == 0));

        // Pagination & Pencarian
        $perPage = $this->request->getGet('perPage') ?? 10;
        $perPage = is_numeric($perPage) && $perPage > 0 ? (int)$perPage : 10;
        $search  = $this->request->getGet('search', FILTER_SANITIZE_STRING);

        $reviewsBuilder = $RentalReviewsModel->orderBy('created_at', 'DESC');
        if ($search) {
            $reviewsBuilder->groupStart()
                ->like('nama_penyewa', $search)
                ->orLike('no_hp', $search)
                ->orLike('ulasan_kurir', $search)
                ->orLike('ulasan_laptop', $search)
                ->orLike('saran', $search)
            ->groupEnd();
        }

        $data['reviews'] = $reviewsBuilder->paginate($perPage, 'default');
        $data['pager']   = $RentalReviewsModel->pager;
        $data['perPage'] = $perPage;
        $data['search']  = $search;

        // Feedback / Evaluasi Admin & Bot CS dari formulir sewa awal (ci_rentals)
        ReviewSetup::ensure();
        $db = \Config\Database::connect();
        $checkoutFeedback = [];
        try {
            $checkoutFeedback = $db->table('ci_rentals')
                ->select('rental_id, nama_pribadi, nama_perusahaan, whatsapp, kesesuaian_admin, masukan_admin, created_at, invoice_number')
                ->groupStart()
                    ->where('kesesuaian_admin IS NOT NULL')
                    ->where('kesesuaian_admin !=', '')
                ->groupEnd()
                ->orGroupStart()
                    ->where('masukan_admin IS NOT NULL')
                    ->where('masukan_admin !=', '')
                ->groupEnd()
                ->orderBy('rental_id', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'RentalReview::dashboard checkoutFeedback: ' . $e->getMessage());
        }
        $data['checkout_feedback'] = $checkoutFeedback;

        $data['subview'] = view('erp/rentals/review_dashboard', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ===========================
    // ADMIN: Kelola Pertanyaan
    // ===========================
    public function questions_index()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $u = $this->sessionUser();
        if (!$this->isAdmin($u)) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        ReviewSetup::ensure();
        $SystemModel = new SystemModel();
        try { $xin_system = $SystemModel->where('setting_id', 1)->first(); }
        catch (\Throwable $e) { $xin_system = ['application_name' => 'HRIS']; }

        $data['title']       = 'Kelola Pertanyaan | ' . ($xin_system['application_name'] ?? 'HRIS');
        $data['breadcrumbs'] = 'Review Pelanggan';
        $data['path_url']    = 'rental-reviews';

        $db = \Config\Database::connect();
        $data['questions'] = $db->table('rental_review_questions')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $data['settings']  = [
            'auto_send'       => ReviewSetup::get('auto_send'),
            'reminder_days'   => ReviewSetup::get('reminder_days'),
            'alert_phone'     => ReviewSetup::get('alert_phone'),
            'alert_threshold' => ReviewSetup::get('alert_threshold'),
            'live_since'      => ReviewSetup::get('live_since'),
        ];

        $data['subview'] = view('erp/rentals/questions_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    /** Ambil & validasi field pertanyaan dari POST. @return array|string  array data, atau string pesan error */
    private function questionPayload(bool $withType)
    {
        $text = trim($this->request->getPost('question_text') ?? '');
        if ($text === '') {
            return 'Teks pertanyaan wajib diisi.';
        }
        $cat = (string) $this->request->getPost('category');
        if (!array_key_exists($cat, ReviewSetup::CATEGORIES)) {
            $cat = 'laptop';
        }
        $out = [
            'category'      => $cat,
            'question_text' => mb_substr($text, 0, 255),
            'label_min'     => mb_substr(trim($this->request->getPost('label_min') ?? ''), 0, 60) ?: null,
            'label_max'     => mb_substr(trim($this->request->getPost('label_max') ?? ''), 0, 60) ?: null,
            'is_required'   => $this->request->getPost('is_required') === '0' ? 0 : 1,
        ];
        if ($withType) {
            $type = (string) $this->request->getPost('question_type');
            $out['question_type'] = in_array($type, ['rating', 'text'], true) ? $type : 'rating';
        }
        $out['placeholder'] = trim($this->request->getPost('placeholder') ?? '') ?: null;
        return $out;
    }

    public function add_question()
    {
        if (!$this->isAdmin($this->sessionUser())) {
            return $this->json(['success' => false, 'msg' => 'Unauthorized']);
        }
        ReviewSetup::ensure();

        $p = $this->questionPayload(true);
        if (is_string($p)) {
            return $this->json(['success' => false, 'msg' => $p]);
        }
        if ($p['question_type'] !== 'text') {
            $p['placeholder'] = null;
        }

        $db  = \Config\Database::connect();
        $max = (int) ($db->query('SELECT COALESCE(MAX(sort_order),0) AS m FROM rental_review_questions')->getRowArray()['m'] ?? 0);
        $p['sort_order'] = $max + 1;
        $p['is_active']  = 1;
        $p['created_at'] = date('Y-m-d H:i:s');
        $db->table('rental_review_questions')->insert($p);

        return $this->json(['success' => true]);
    }

    public function update_question()
    {
        if (!$this->isAdmin($this->sessionUser())) {
            return $this->json(['success' => false, 'msg' => 'Unauthorized']);
        }
        $id = (int) $this->request->getPost('id');
        $p  = $this->questionPayload(false);   // tipe tidak boleh diubah (jawaban lama bisa rusak)
        if ($id <= 0) {
            return $this->json(['success' => false, 'msg' => 'ID tidak valid.']);
        }
        if (is_string($p)) {
            return $this->json(['success' => false, 'msg' => $p]);
        }
        $db = \Config\Database::connect();
        $q  = $db->table('rental_review_questions')->where('id', $id)->get()->getRowArray();
        if (!$q) {
            return $this->json(['success' => false, 'msg' => 'Pertanyaan tidak ditemukan.']);
        }
        if ($q['question_type'] !== 'text') {
            $p['placeholder'] = null;
        }
        $db->table('rental_review_questions')->where('id', $id)->update($p);
        return $this->json(['success' => true]);
    }

    public function toggle_question()
    {
        if (!$this->isAdmin($this->sessionUser())) {
            return $this->json(['success' => false, 'msg' => 'Unauthorized']);
        }
        $id    = (int) $this->request->getPost('id');
        $field = (string) $this->request->getPost('field');
        $value = $this->request->getPost('value') === '1' ? 1 : 0;
        if ($id <= 0 || !in_array($field, ['is_active', 'is_required'], true)) {
            return $this->json(['success' => false, 'msg' => 'Permintaan tidak valid.']);
        }
        \Config\Database::connect()->table('rental_review_questions')->where('id', $id)->update([$field => $value]);
        return $this->json(['success' => true]);
    }

    public function move_question()
    {
        if (!$this->isAdmin($this->sessionUser())) {
            return $this->json(['success' => false, 'msg' => 'Unauthorized']);
        }
        $id  = (int) $this->request->getPost('id');
        $dir = $this->request->getPost('dir') === 'up' ? -1 : 1;

        $db  = \Config\Database::connect();
        $ids = array_map('intval', array_column(
            $db->table('rental_review_questions')->select('id')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray(), 'id'
        ));
        $pos = array_search($id, $ids, true);
        if ($pos === false) {
            return $this->json(['success' => false, 'msg' => 'Pertanyaan tidak ditemukan.']);
        }
        $to = $pos + $dir;
        if ($to >= 0 && $to < count($ids)) {
            [$ids[$pos], $ids[$to]] = [$ids[$to], $ids[$pos]];
        }
        // renumber 1..n
        foreach ($ids as $i => $qid) {
            $db->table('rental_review_questions')->where('id', $qid)->update(['sort_order' => $i + 1]);
        }
        return $this->json(['success' => true]);
    }

    public function delete_question()
    {
        if (!$this->isAdmin($this->sessionUser())) {
            return $this->json(['success' => false, 'msg' => 'Unauthorized']);
        }
        $id = (int) $this->request->getPost('id');
        if ($id > 0) {
            \Config\Database::connect()->table('rental_review_questions')->where('id', $id)->delete();
            return $this->json(['success' => true]);
        }
        return $this->json(['success' => false, 'msg' => 'ID tidak valid.']);
    }

    public function seed_defaults()
    {
        if (!$this->isAdmin($this->sessionUser())) {
            return $this->json(['success' => false, 'msg' => 'Unauthorized']);
        }
        $n = ReviewSetup::seedDefaults();
        return $this->json(['success' => true, 'added' => $n,
            'msg' => $n > 0 ? "$n pertanyaan bawaan ditambahkan." : 'Semua pertanyaan bawaan sudah ada.']);
    }

    public function save_settings()
    {
        if (!$this->isAdmin($this->sessionUser())) {
            return $this->json(['success' => false, 'msg' => 'Unauthorized']);
        }
        ReviewSetup::ensure();

        $days  = (int) $this->request->getPost('reminder_days');
        $limit = (int) $this->request->getPost('alert_threshold');
        $phone = preg_replace('/\D/', '', (string) $this->request->getPost('alert_phone'));
        if ($days < 1 || $days > 30) {
            return $this->json(['success' => false, 'msg' => 'Pengingat harus antara 1 dan 30 hari.']);
        }
        if ($limit < 1 || $limit > 4) {
            return $this->json(['success' => false, 'msg' => 'Batas nilai rendah harus antara 1 dan 4.']);
        }

        ReviewSetup::set('auto_send', $this->request->getPost('auto_send') === '1' ? '1' : '0');
        ReviewSetup::set('reminder_days', (string) $days);
        ReviewSetup::set('alert_threshold', (string) $limit);
        ReviewSetup::set('alert_phone', $phone);
        return $this->json(['success' => true, 'msg' => 'Pengaturan disimpan.']);
    }

    // ===========================
    // ADMIN: Analitik
    // ===========================
    public function analytics()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        if (!$this->isAdmin($this->sessionUser())) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        ReviewSetup::ensure();

        $to   = $this->request->getGet('to')   ?: date('Y-m-d');
        $from = $this->request->getGet('from') ?: date('Y-m-d', strtotime('-90 days'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $from = date('Y-m-d', strtotime('-90 days')); }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   { $to   = date('Y-m-d'); }
        $lo    = $from . ' 00:00:00';
        $hi    = $to . ' 23:59:59';
        $limit = max(1, min(4, (int) ReviewSetup::get('alert_threshold', '2')));

        $db  = \Config\Database::connect();
        $num = 'CAST(a.answer_value AS DECIMAL(4,2))';
        $rating = "JOIN rental_review_questions q ON q.id = a.question_id AND q.question_type = 'rating'";

        $data = ['from' => $from, 'to' => $to, 'limit' => $limit];

        $data['summary'] = $db->query("SELECT COUNT(DISTINCT rv.id) AS responses, COUNT(a.id) AS n, AVG($num) AS avg_all,
                SUM($num <= ?) AS low_cnt
            FROM rental_reviews rv
            JOIN rental_review_answers a ON a.review_id = rv.id
            $rating
            WHERE rv.created_at BETWEEN ? AND ?", [$limit, $lo, $hi])->getRowArray();

        $data['per_question'] = $db->query("SELECT q.id, q.question_text, q.category, q.is_active,
                COUNT(a.id) AS n, AVG($num) AS avg_score,
                SUM(a.answer_value = '1') AS d1, SUM(a.answer_value = '2') AS d2, SUM(a.answer_value = '3') AS d3,
                SUM(a.answer_value = '4') AS d4, SUM(a.answer_value = '5') AS d5
            FROM rental_review_questions q
            JOIN rental_review_answers a ON a.question_id = q.id
            JOIN rental_reviews rv ON rv.id = a.review_id
            WHERE q.question_type = 'rating' AND rv.created_at BETWEEN ? AND ?
            GROUP BY q.id ORDER BY q.sort_order, q.id", [$lo, $hi])->getResultArray();

        $data['per_category'] = $db->query("SELECT q.category, COUNT(a.id) AS n, AVG($num) AS avg_score
            FROM rental_review_answers a
            $rating
            JOIN rental_reviews rv ON rv.id = a.review_id
            WHERE rv.created_at BETWEEN ? AND ?
            GROUP BY q.category ORDER BY avg_score DESC", [$lo, $hi])->getResultArray();

        $data['per_kurir'] = $db->query("SELECT r.kurir_id, MAX(TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')))) AS kurir_name,
                COUNT(DISTINCT rv.id) AS reviews, COUNT(a.id) AS n, AVG($num) AS avg_score
            FROM rental_review_answers a
            JOIN rental_review_questions q ON q.id = a.question_id AND q.question_type = 'rating' AND q.category = 'kurir'
            JOIN rental_reviews rv ON rv.id = a.review_id
            JOIN ci_rentals r ON r.rental_id = rv.rental_id
            LEFT JOIN ci_erp_users u ON u.user_id = r.kurir_id
            WHERE rv.created_at BETWEEN ? AND ?
            GROUP BY r.kurir_id ORDER BY avg_score DESC", [$lo, $hi])->getResultArray();

        $data['trend'] = $db->query("SELECT DATE_FORMAT(rv.created_at, '%Y-%m') AS ym, COUNT(DISTINCT rv.id) AS reviews, AVG($num) AS avg_score
            FROM rental_reviews rv
            JOIN rental_review_answers a ON a.review_id = rv.id
            $rating
            WHERE rv.created_at >= DATE_SUB(?, INTERVAL 11 MONTH) AND rv.created_at <= ?
            GROUP BY ym ORDER BY ym", [date('Y-m-01', strtotime($to)) . ' 00:00:00', $hi])->getResultArray();

        $data['low'] = $db->query("SELECT rv.id AS review_id, rv.nama_penyewa, rv.created_at, r.invoice_number, q.question_text, a.answer_value
            FROM rental_review_answers a
            $rating
            JOIN rental_reviews rv ON rv.id = a.review_id
            LEFT JOIN ci_rentals r ON r.rental_id = rv.rental_id
            WHERE $num <= ? AND rv.created_at BETWEEN ? AND ?
            ORDER BY rv.created_at DESC LIMIT 20", [$limit, $lo, $hi])->getResultArray();

        try { $xin_system = (new SystemModel())->where('setting_id', 1)->first(); }
        catch (\Throwable $e) { $xin_system = ['application_name' => 'HRIS']; }

        $data['title']       = 'Analitik Kuesioner | ' . ($xin_system['application_name'] ?? 'HRIS');
        $data['breadcrumbs'] = 'Analitik Kuesioner';
        $data['path_url']    = 'rental-reviews';
        $data['subview']     = view('erp/rentals/review_analytics', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function get_details($review_id)
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        
        $review = $db->table('rental_reviews')->where('id', $review_id)->get()->getRowArray();
        if (!$review) {
            return $this->response->setJSON(['error' => 'Review tidak ditemukan.']);
        }

        $answers = $db->table('rental_review_answers')
                      ->select('rental_review_answers.answer_value, rental_review_questions.question_text, rental_review_questions.category, rental_review_questions.question_type')
                      ->join('rental_review_questions', 'rental_review_questions.id = rental_review_answers.question_id')
                      ->where('rental_review_answers.review_id', $review_id)
                      ->get()->getResultArray();

        if (empty($answers)) {
            $answers = [
                [
                    'category' => 'kurir',
                    'question_type' => 'rating',
                    'question_text' => 'Bagaimana pelayanan kurir pengiriman? (Legacy)',
                    'answer_value' => $review['rating_kurir']
                ],
                [
                    'category' => 'kurir',
                    'question_type' => 'text',
                    'question_text' => 'Ulasan / komentar untuk kurir (Legacy)',
                    'answer_value' => $review['ulasan_kurir']
                ],
                [
                    'category' => 'laptop',
                    'question_type' => 'rating',
                    'question_text' => 'Bagaimana kondisi & performa unit laptop? (Legacy)',
                    'answer_value' => $review['rating_laptop']
                ],
                [
                    'category' => 'laptop',
                    'question_type' => 'text',
                    'question_text' => 'Ulasan / komentar unit laptop (Legacy)',
                    'answer_value' => $review['ulasan_laptop']
                ]
            ];
        }

        return $this->response->setJSON([
            'review' => $review,
            'answers' => $answers
        ]);
    }
}