<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\RentalReviewsModel;

class RentalReview extends BaseController
{
    // ===========================
    // PUBLIC: Tampilkan Form Review
    // ===========================
    public function form()
    {
        $SystemModel = new SystemModel();
        try { $xin_system = $SystemModel->where('setting_id', 1)->first(); }
        catch (\Throwable $e) { $xin_system = ['application_name' => 'HRIS']; }

        $data['title'] = 'Review Pengalaman Sewa | ' . ($xin_system['application_name'] ?? 'Istana Komputer');
        
        $db = \Config\Database::connect();
        $data['questions'] = $db->table('rental_review_questions')->orderBy('id', 'ASC')->get()->getResultArray();
        
        return view('public/rental_review_form', $data);
    }

    // ===========================
    // PUBLIC: Simpan Review
    // ===========================
    public function submit()
    {
        $db = \Config\Database::connect();

        $nama        = trim($this->request->getPost('nama_penyewa') ?? '');
        $no_hp       = trim($this->request->getPost('no_hp') ?? '');
        $saran       = trim($this->request->getPost('saran') ?? '');
        $rekomendasi = $this->request->getPost('rekomendasi');
        $answers     = $this->request->getPost('answers'); // array of question_id => value

        if (empty($nama)) {
            return $this->response->setJSON(['success' => false, 'msg' => 'Nama lengkap wajib diisi.']);
        }

        // Validate mandatory rating questions are filled
        $questions = $db->table('rental_review_questions')->get()->getResultArray();
        $q_map = [];
        foreach ($questions as $q) {
            $q_map[$q['id']] = $q;
        }

        if (!empty($answers) && is_array($answers)) {
            foreach ($answers as $q_id => $val) {
                if (isset($q_map[$q_id])) {
                    $q = $q_map[$q_id];
                    if ($q['question_type'] == 'rating' && empty($val)) {
                        return $this->response->setJSON(['success' => false, 'msg' => 'Semua penilaian bintang wajib diisi.']);
                    }
                }
            }
        }

        // Insert main review
        $db->table('rental_reviews')->insert([
            'nama_penyewa'  => $nama,
            'no_hp'         => $no_hp,
            'saran'         => $saran,
            'rekomendasi'   => ($rekomendasi !== '' && $rekomendasi !== null) ? (int)$rekomendasi : null,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        $review_id = $db->insertID();

        // Save dynamic answers and calculate summary values
        $r_kurir = 0; $r_kurir_count = 0;
        $r_laptop = 0; $r_laptop_count = 0;
        $u_kurir_arr = [];
        $u_laptop_arr = [];

        if (!empty($answers) && is_array($answers)) {
            $insert_answers = [];
            foreach ($answers as $q_id => $val) {
                $val = trim($val);
                if (isset($q_map[$q_id])) {
                    $q = $q_map[$q_id];
                    
                    // Insert to answers table
                    $insert_answers[] = [
                        'review_id'   => $review_id,
                        'question_id' => $q_id,
                        'answer_value'=> $val,
                        'created_at'  => date('Y-m-d H:i:s')
                    ];

                    // Aggregation logic for main table compatibility
                    if ($q['category'] == 'kurir') {
                        if ($q['question_type'] == 'rating') {
                            $r_kurir += (int)$val;
                            $r_kurir_count++;
                        } else {
                            if ($val !== '') $u_kurir_arr[] = $val;
                        }
                    } elseif ($q['category'] == 'laptop') {
                        if ($q['question_type'] == 'rating') {
                            $r_laptop += (int)$val;
                            $r_laptop_count++;
                        } else {
                            if ($val !== '') $u_laptop_arr[] = $val;
                        }
                    }
                }
            }

            if (count($insert_answers) > 0) {
                $db->table('rental_review_answers')->insertBatch($insert_answers);
            }
        }

        // Update the main table with aggregated average ratings & concatenated comments for compatibility
        $avg_kurir = $r_kurir_count > 0 ? (int)round($r_kurir / $r_kurir_count) : 0;
        $avg_laptop = $r_laptop_count > 0 ? (int)round($r_laptop / $r_laptop_count) : 0;
        $combined_u_kurir = implode(' | ', $u_kurir_arr);
        $combined_u_laptop = implode(' | ', $u_laptop_arr);

        $db->table('rental_reviews')->where('id', $review_id)->update([
            'rating_kurir'  => $avg_kurir,
            'ulasan_kurir'  => $combined_u_kurir,
            'rating_laptop' => $avg_laptop,
            'ulasan_laptop' => $combined_u_laptop,
        ]);

        return $this->response->setJSON(['success' => true]);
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

        $UsersModel = new UsersModel();
        $usession = $session->get('sup_username');
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company') {
            if (!in_array('rental_reviews', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $SystemModel = new SystemModel();
        try { $xin_system = $SystemModel->where('setting_id', 1)->first(); }
        catch (\Throwable $e) { $xin_system = ['application_name' => 'HRIS']; }

        $data['title']       = 'Kelola Pertanyaan | ' . ($xin_system['application_name'] ?? 'HRIS');
        $data['breadcrumbs'] = 'Review Pelanggan';
        $data['path_url']    = 'rental-reviews';

        $db = \Config\Database::connect();
        $data['questions'] = $db->table('rental_review_questions')->orderBy('id', 'ASC')->get()->getResultArray();

        $data['subview'] = view('erp/rentals/questions_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function add_question()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['success' => false, 'msg' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        $category      = $this->request->getPost('category');
        $question_type = $this->request->getPost('question_type');
        $question_text = trim($this->request->getPost('question_text') ?? '');
        $placeholder   = trim($this->request->getPost('placeholder') ?? '');

        if (empty($question_text)) {
            return $this->response->setJSON(['success' => false, 'msg' => 'Teks pertanyaan wajib diisi.']);
        }

        $db->table('rental_review_questions')->insert([
            'category'      => $category,
            'question_type' => $question_type,
            'question_text' => $question_text,
            'placeholder'   => ($question_type == 'text') ? $placeholder : null,
            'created_at'    => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON(['success' => true]);
    }

    public function delete_question()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['success' => false, 'msg' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        $id = (int) $this->request->getPost('id');

        if ($id > 0) {
            $db->table('rental_review_questions')->where('id', $id)->delete();
            return $this->response->setJSON(['success' => true]);
        }

        return $this->response->setJSON(['success' => false, 'msg' => 'ID tidak valid.']);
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