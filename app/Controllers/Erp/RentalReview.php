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
        $r_kurir     = (int) $this->request->getPost('rating_kurir');
        $u_kurir     = trim($this->request->getPost('ulasan_kurir') ?? '');
        $r_laptop    = (int) $this->request->getPost('rating_laptop');
        $u_laptop    = trim($this->request->getPost('ulasan_laptop') ?? '');
        $saran       = trim($this->request->getPost('saran') ?? '');
        $rekomendasi = $this->request->getPost('rekomendasi');

        if (empty($nama) || $r_kurir < 1 || $r_laptop < 1) {
            return $this->response->setJSON(['success' => false, 'msg' => 'Data tidak lengkap.']);
        }

        $db->table('rental_reviews')->insert([
            'nama_penyewa'  => $nama,
            'no_hp'         => $no_hp,
            'rating_kurir'  => $r_kurir,
            'ulasan_kurir'  => $u_kurir,
            'rating_laptop' => $r_laptop,
            'ulasan_laptop' => $u_laptop,
            'saran'         => $saran,
            'rekomendasi'   => ($rekomendasi !== null) ? (int)$rekomendasi : null,
            'created_at'    => date('Y-m-d H:i:s'),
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

        // Pagination & Pencarian (menyamakan style key_todo.php)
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
}