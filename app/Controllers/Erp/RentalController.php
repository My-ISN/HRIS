<?php

    namespace App\Controllers\Erp;

    use CodeIgniter\I18n\Time;
    use App\Controllers\BaseController;
    use CodeIgniter\HTTP\RequestInterface;
    use CodeIgniter\HTTP\ResponseInterface;
    use CodeIgniter\HTTP\Files\UploadedFile;

    use App\Models\SystemModel;
    use App\Models\RolesModel;
    use App\Models\UsersModel;
    use App\Models\MainModel;
    use App\Models\TasksModel;
    use App\Models\ActivityModel;
    use App\Models\ProjectsModel;
    use App\Models\ProjectbugsModel;
    use App\Models\SmstemplatesModel;
    use App\Models\ProjectnotesModel;
    use App\Models\ProjectfilesModel;
    use App\Models\EmailtemplatesModel;
    use App\Models\ProjecttimelogsModel;
    use App\Models\ProjectdiscussionModel;
    use App\Models\ConstantsModel;
    use App\Models\LaptopModel;
    use App\Models\LaptoppriceModel;
    use App\Models\ProductsModel;
    use App\Models\ProductsssModel;

    use App\Models\WilayahModel;
    use App\Models\RentalModel;
    use App\Models\RentalItemModel;
    use App\Libraries\RentalUnitValidator;
    use CodeIgniter\Controller;

    class RentalController extends BaseController
    {
        // app/Controllers/Erp/RentalController.php

        public function transactions_list()
        {
            helper(['invoice', 'gdrive_helper']);
            $UsersModel = new UsersModel();
            $SystemModel = new SystemModel();
            $session = \Config\Services::session();
            $usession = $session->get('sup_username');
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            
            if (!$session->has('sup_username')) {
                return redirect()->to(site_url('erp/login'));
            }

            $appOrdersModel = new \App\Models\AppOrdersModel();
            if ($user_info['user_type'] === 'customer') {
                $data['orders'] = $appOrdersModel->where('user_id', $usession['sup_user_id'])->orderBy('created_at', 'DESC')->paginate(10);
            } else {
                $data['orders'] = $appOrdersModel->orderBy('created_at', 'DESC')->paginate(10);
            }
            
            $data['pager'] = $appOrdersModel->pager;
            $xin_system = $SystemModel->where('setting_id', 1)->first();
            $data['title'] = lang('Dashboard.xin_all_order_history') . ' | ' . $xin_system['application_name'];
            $data['path_url'] = 'orders_history';
            $data['breadcrumbs'] = lang('Dashboard.xin_all_order_history');

            $data['subview'] = view('erp/rent_plan/orders_list', $data);
            return view('erp/layout/layout_main', $data);
        }

        public function index()
        {
            // load helper agar fungsi tersedia
            helper(['invoice', 'gdrive_helper']);
            $RolesModel = new RolesModel();
            $UsersModel = new UsersModel();
            $SystemModel = new SystemModel();
            //$AssetsModel = new AssetsModel();
            $xin_system = $SystemModel->where('setting_id', 1)->first();
            $session = \Config\Services::session();
            $usession = $session->get('sup_username');
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if (!$session->has('sup_username')) {
                $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
                return redirect()->to(site_url('erp/login'));
            }
            if ($user_info['user_type'] == 'staff') {
                if (!in_array('rent_plan', staff_role_resource())) {
                    $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                    return redirect()->to(site_url('erp/desk'));
                }
            }
            // Customer: cukup punya user_role_id (sudah di-assign CLIENT ROLE MANAGE USER)
            if ($user_info['user_type'] == 'customer' && empty($user_info['user_role_id'])) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
            if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff' && $user_info['user_type'] != 'customer') {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
            // if($user_info['user_type'] != 'company'){
            //     if(!in_array('project1',staff_role_resource())) {
            //         $session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
            //         return redirect()->to(site_url('erp/desk'));
            //     }
            // }
            // generate satu order number
            $data['order_number'] = generate_random_transaction_id();

            // Get date range & search parameters
            $startDate = $this->request->getVar('start_date');
            $endDate = $this->request->getVar('end_date');
            $searchClient = trim($this->request->getVar('search_client') ?? $this->request->getVar('search') ?? '');
            $data['start_date'] = $startDate;
            $data['end_date'] = $endDate;
            $data['search_client'] = $searchClient;

            $db = \Config\Database::connect();
            if (!$db->fieldExists('kurir_id', 'ci_rentals')) {
                $db->query("ALTER TABLE ci_rentals ADD COLUMN kurir_id INT DEFAULT NULL");
            }

            // ambil data rental — customer hanya lihat data miliknya sendiri
            $rentalModel = new \App\Models\RentalModel();
            if ($user_info['user_type'] === 'customer') {
                $data['rentals'] = $rentalModel->where('renter_id', $usession['sup_user_id'])
                    ->where('jenis_sewa !=', 'beli')
                    ->orderBy('invoice_due_date', 'ASC')
                    ->paginate(10);
            } else {
                $data['rentals'] = $rentalModel
                    ->where('jenis_sewa !=', 'beli')
                    ->orderBy('invoice_due_date', 'ASC')
                    ->paginate(10);
            }
            $data['pager'] = $rentalModel->pager;

            // … data lain yang diperlukan …

            $usession = $session->get('sup_username');
            $xin_system = $SystemModel->where('setting_id', 1)->first();
            $data['title'] = lang('Dashboard.left_projects') . ' | ' . $xin_system['application_name'];
            $data['path_url'] = 'rental';
            $data['breadcrumbs'] = lang('Dashboard.left_projects');

            // ── Tab Hutang: ambil dari ci_debt + ci_debt_installments ──────
            $db_debt = \Config\Database::connect();
            $company_id_debt = ($user_info['user_type'] == 'staff')
                ? $user_info['company_id']
                : $usession['sup_user_id'];

            $debts_all         = [];
            $recv_total_hutang = 0;
            $recv_total_lunas  = 0;
            $recv_total_belum  = 0;
            $recv_jml_lunas    = 0;
            $recv_jml_belum    = 0;

            try {
                // Ambil semua debt — company owner lihat semua (tidak filter company_id)
                $debtQuery = $db_debt->table('ci_rental_debts d')
                    ->select('d.*, r.nama_pribadi, r.nama_perusahaan, r.invoice_number,
                              r.whatsapp, r.invoice_due_date, r.jenis_sewa,
                              r.harga_harian, r.lama_sewa')
                    ->join('ci_rentals r', 'r.rental_id = d.rental_id', 'inner')
                    ->orderBy('d.status', 'ASC')
                    ->orderBy('d.created_at', 'DESC');

                // Hanya filter company_id untuk staff
                if ($user_info['user_type'] === 'staff') {
                    $debtQuery->where('d.company_id', $company_id_debt);
                }

                if (!empty($startDate)) {
                    $debtQuery->where('r.invoice_date >=', $startDate);
                }
                if (!empty($endDate)) {
                    $debtQuery->where('r.invoice_date <=', $endDate);
                }
                if (!empty($searchClient)) {
                    $debtQuery->groupStart()
                        ->like('r.nama_pribadi', $searchClient)
                        ->orLike('r.nama_perusahaan', $searchClient)
                        ->orLike('r.invoice_number', $searchClient)
                        ->orLike('d.reason', $searchClient)
                        ->groupEnd();
                }

                $debts_all = $debtQuery->get()->getResultArray();

                foreach ($debts_all as $debt) {
                    $total = (float)($debt['total_amount'] ?? 0);
                    $paid  = (float)($debt['paid_amount']  ?? 0);
                    $sisa  = max(0, $total - $paid);

                    $recv_total_hutang += $total;

                    if ($debt['status'] === 'lunas') {
                        $recv_total_lunas += $total;
                        $recv_jml_lunas++;
                    } else {
                        $recv_total_belum += $sisa;
                        $recv_jml_belum++;
                    }
                }

                // Ambil cicilan per debt
                foreach ($debts_all as &$debt) {
                    $debt['installments'] = $db_debt->table('ci_debt_installments')
                        ->where('debt_id', $debt['debt_id'])
                        ->orderBy('due_date', 'ASC')
                        ->get()->getResultArray();
                }
                unset($debt);

            } catch (\Exception $e) {
                log_message('error', 'Tab Hutang query error: ' . $e->getMessage());
            }

            $data['debts']              = $debts_all;
            $data['recv_total_hutang']  = $recv_total_hutang;
            $data['recv_total_lunas']   = $recv_total_lunas;
            $data['recv_total_belum']   = $recv_total_belum;
            $data['recv_jml_lunas']     = $recv_jml_lunas;
            $data['recv_jml_belum']     = $recv_jml_belum;
            // ── End Tab Hutang ──────────────────────────────────────────────

            // ── Tab Point (Referral System) ───────────────────────────────
            $referrals_all = [];
            $total_points_sum = 0;
            $distinct_referrers = 0;
            $total_referral_points_count = 0;

            try {
                $db_ref = \Config\Database::connect();
                if (!$db_ref->tableExists('ci_client_referrals')) {
                    $db_ref->query("CREATE TABLE IF NOT EXISTS ci_client_referrals (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        company_id INT NOT NULL DEFAULT 2,
                        referrer_phone VARCHAR(50) NOT NULL,
                        referrer_name VARCHAR(150) NOT NULL,
                        referrer_user_id INT DEFAULT 0,
                        referral_code VARCHAR(50) NOT NULL,
                        referred_rental_id INT DEFAULT 0,
                        referred_client_name VARCHAR(150) DEFAULT NULL,
                        points INT DEFAULT 1,
                        status VARCHAR(20) DEFAULT 'active',
                        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                }

                $refQuery = $db_ref->table('ci_client_referrals r')
                    ->select('r.*, rent.invoice_number, rent.nama_pribadi as new_client_name')
                    ->join('ci_rentals rent', 'rent.rental_id = r.referred_rental_id', 'left')
                    ->orderBy('r.id', 'DESC');

                if (!empty($searchClient)) {
                    $refQuery->groupStart()
                        ->like('r.referrer_name', $searchClient)
                        ->orLike('r.referrer_phone', $searchClient)
                        ->orLike('r.referral_code', $searchClient)
                        ->orLike('r.referred_client_name', $searchClient)
                        ->orLike('rent.nama_pribadi', $searchClient)
                        ->orLike('rent.invoice_number', $searchClient)
                        ->groupEnd();
                }

                $referrals_all = $refQuery->get()->getResultArray();

                $total_referral_points_count = count($referrals_all);

                $sumRow = $db_ref->table('ci_client_referrals')
                    ->selectSum('points')
                    ->where('status', 'active')
                    ->get()->getRow();
                $total_points_sum = $sumRow ? (int)$sumRow->points : 0;

                $distRow = $db_ref->table('ci_client_referrals')
                    ->select('COUNT(DISTINCT referrer_phone) as total')
                    ->get()->getRow();
                $distinct_referrers = $distRow ? (int)$distRow->total : 0;

            } catch (\Throwable $e) {
                log_message('error', 'Tab Point query error: ' . $e->getMessage());
            }

            $data['referrals_all']               = $referrals_all;
            $data['total_points_sum']            = $total_points_sum;
            $data['distinct_referrers']          = $distinct_referrers;
            $data['total_referral_points_count']  = $total_referral_points_count;
            // ── End Tab Point ──────────────────────────────────────────────

            // ── Ambil daftar kurir (employees dengan designation COURIER) ──
            $db_kurir = \Config\Database::connect();
            $couriers_raw = $db_kurir->query("
                SELECT u.user_id, u.first_name, u.last_name
                FROM ci_erp_users u
                JOIN ci_erp_users_details ud ON ud.user_id = u.user_id
                JOIN ci_designations d ON d.designation_id = ud.designation_id
                WHERE UPPER(d.designation_name) LIKE '%COURIER%'
                   OR UPPER(d.designation_name) LIKE '%KURIR%'
                   OR UPPER(d.designation_name) LIKE '%DRIVER%'
                   OR u.user_id = 184
                ORDER BY u.first_name ASC
            ")->getResultArray();
            // Buat lookup array kurir_id => nama
            $couriers_map = [];
            $couriers_list = [];
            foreach ($couriers_raw as $c) {
                $fullname = trim($c['first_name'] . ' ' . $c['last_name']);
                $couriers_map[(int)$c['user_id']] = $fullname;
                $couriers_list[] = ['user_id' => $c['user_id'], 'name' => $fullname];
            }
            $data['couriers_map']  = $couriers_map;
            $data['couriers_list'] = $couriers_list;
            // ── End Kurir ──────────────────────────────────────────────────

            // ── Target Bulanan (Kurir & Admin) ─────────────────────────────
            $db_target = \Config\Database::connect();
            $target_month = date('Y-m');
            $start_month_dt = date('Y-m-01 00:00:00');
            $end_month_dt   = date('Y-m-t 23:59:59');

            try {
                if (!$db_target->tableExists('ci_monthly_targets')) {
                    $db_target->query("CREATE TABLE IF NOT EXISTS ci_monthly_targets (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        company_id INT NOT NULL DEFAULT 2,
                        target_month VARCHAR(7) NOT NULL,
                        target_kurir INT DEFAULT 40,
                        target_admin INT DEFAULT 2,
                        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        UNIQUE KEY unq_company_month (company_id, target_month)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                }

                $company_id_tg = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
                $targetRow = $db_target->table('ci_monthly_targets')
                    ->where('company_id', $company_id_tg)
                    ->where('target_month', $target_month)
                    ->get()->getRowArray();

                if (!$targetRow) {
                    $db_target->table('ci_monthly_targets')->insert([
                        'company_id'   => $company_id_tg,
                        'target_month' => $target_month,
                        'target_kurir' => 40,
                        'target_admin' => 2,
                        'created_at'   => date('Y-m-d H:i:s'),
                    ]);
                    $targetRow = [
                        'target_kurir' => 40,
                        'target_admin' => 2,
                        'target_month' => $target_month,
                    ];
                }

                $target_kurir_goal = (int)($targetRow['target_kurir'] ?? 40);
                $target_admin_goal = (int)($targetRow['target_admin'] ?? 2);

                // Cek indikator terpusat di ci_bonus_indicators jika ada
                $ind_kurir = $db_target->table('ci_bonus_indicators')
                    ->where('company_id', $company_id_tg)
                    ->where('source_type', 'kurir_delivery')
                    ->where('is_active', 1)
                    ->get()->getRowArray();

                $ind_admin = $db_target->table('ci_bonus_indicators')
                    ->where('company_id', $company_id_tg)
                    ->where('source_type', 'crm_followup')
                    ->where('is_active', 1)
                    ->get()->getRowArray();

                if ($ind_kurir && !empty($ind_kurir['target_value'])) {
                    $target_kurir_goal = (int)$ind_kurir['target_value'];
                }
                if ($ind_admin && !empty($ind_admin['target_value'])) {
                    $target_admin_goal = (int)$ind_admin['target_value'];
                }

                // Hitung total pengiriman kurir bulan ini
                $kurir_actual_total = $db_target->table('ci_rentals')
                    ->where('kurir_id IS NOT NULL')
                    ->where('kurir_id >', 0)
                    ->where('created_at >=', $start_month_dt)
                    ->where('created_at <=', $end_month_dt)
                    ->countAllResults();

                // Hitung per kurir
                $courier_targets = [];
                foreach ($couriers_list as $c) {
                    $cid = (int)$c['user_id'];
                    $act = $db_target->table('ci_rentals')
                        ->where('kurir_id', $cid)
                        ->where('created_at >=', $start_month_dt)
                        ->where('created_at <=', $end_month_dt)
                        ->countAllResults();

                    // Cek jika ada target spesifik untuk kurir ini
                    $ind_staff_kurir = $db_target->table('ci_bonus_indicators')
                        ->where('company_id', $company_id_tg)
                        ->where('staff_id', $cid)
                        ->where('source_type', 'kurir_delivery')
                        ->where('is_active', 1)
                        ->get()->getRowArray();

                    $c_goal = ($ind_staff_kurir && !empty($ind_staff_kurir['target_value'])) ? (int)$ind_staff_kurir['target_value'] : $target_kurir_goal;
                    $pct = $c_goal > 0 ? min(100, round(($act / $c_goal) * 100)) : 0;

                    $courier_targets[] = [
                        'user_id' => $cid,
                        'name'    => $c['name'],
                        'actual'  => $act,
                        'goal'    => $c_goal,
                        'percent' => $pct,
                    ];
                }

                // Hitung total client/rental baru bulan ini
                $admin_actual_total = $db_target->table('ci_rentals')
                    ->where('created_at >=', $start_month_dt)
                    ->where('created_at <=', $end_month_dt)
                    ->countAllResults();

                $admin_pct = $target_admin_goal > 0 ? min(100, round(($admin_actual_total / $target_admin_goal) * 100)) : 0;
                $kurir_pct = $target_kurir_goal > 0 ? min(100, round(($kurir_actual_total / $target_kurir_goal) * 100)) : 0;

            } catch (\Throwable $e) {
                log_message('error', 'Target Bulanan query error: ' . $e->getMessage());
                $target_kurir_goal = 40;
                $target_admin_goal = 2;
                $kurir_actual_total = 0;
                $admin_actual_total = 0;
                $kurir_pct = 0;
                $admin_pct = 0;
                $courier_targets = [];
            }

            $data['target_kurir_goal']  = $target_kurir_goal;
            $data['target_admin_goal']  = $target_admin_goal;
            $data['kurir_actual_total'] = $kurir_actual_total;
            $data['admin_actual_total'] = $admin_actual_total;
            $data['kurir_pct']          = $kurir_pct;
            $data['admin_pct']          = $admin_pct;
            $data['courier_targets']    = $courier_targets;
            $data['target_month']       = $target_month;
            // ── End Target Bulanan ──────────────────────────────────────────

            $data['subview'] = view('erp/rent_plan/rental_list', $data);
            return view('erp/layout/layout_main', $data);
        }

        // ─────────────────────────────────────────────────────────────
        // POST /erp/rentals/save_monthly_targets
        // Update target bulanan untuk Kurir & Admin
        // ─────────────────────────────────────────────────────────────
        public function save_monthly_targets()
        {
            $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');

            if (!$session->has('sup_username')) {
                $Return['error'] = 'Session kadaluarsa. Silakan login kembali.';
                return $this->response->setJSON($Return);
            }

            $UsersModel = new UsersModel();
            $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $company_id = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

            $post        = $this->request->getPost();
            $targetKurir = max(1, (int)($post['target_kurir'] ?? 40));
            $targetAdmin = max(1, (int)($post['target_admin'] ?? 2));
            $targetMonth = trim($post['target_month'] ?? date('Y-m'));

            $db = \Config\Database::connect();
            if (!$db->tableExists('ci_monthly_targets')) {
                $db->query("CREATE TABLE IF NOT EXISTS ci_monthly_targets (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    company_id INT NOT NULL DEFAULT 2,
                    target_month VARCHAR(7) NOT NULL,
                    target_kurir INT DEFAULT 40,
                    target_admin INT DEFAULT 2,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY unq_company_month (company_id, target_month)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }

            $existing = $db->table('ci_monthly_targets')
                ->where('company_id', $company_id)
                ->where('target_month', $targetMonth)
                ->get()->getRow();

            if ($existing) {
                $db->table('ci_monthly_targets')
                    ->where('id', $existing->id)
                    ->update([
                        'target_kurir' => $targetKurir,
                        'target_admin' => $targetAdmin,
                        'updated_at'   => date('Y-m-d H:i:s'),
                    ]);
            } else {
                $db->table('ci_monthly_targets')->insert([
                    'company_id'   => $company_id,
                    'target_month' => $targetMonth,
                    'target_kurir' => $targetKurir,
                    'target_admin' => $targetAdmin,
                    'created_at'   => date('Y-m-d H:i:s'),
                ]);
            }

            $Return['result']    = 'Target bulanan berhasil diperbarui!';
            $Return['csrf_hash'] = csrf_hash();
            return $this->response->setJSON($Return);
        }

        // Controller: RentalsController.php
        public function getLaptopPrice($kode_laptop)
        {
            $db = \Config\Database::connect();
            $builder = $db->table('ci_laptop_prices');

            // Ambil harga pertama berdasarkan kode_laptop
            $result = $builder->where('kode_laptop', $kode_laptop)->orderBy('price_id', 'ASC')->get()->getRow();

            if ($result) {
                return $this->response->setJSON([
                    'success' => true,
                    'price_per_unit' => $result->price_per_unit
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Harga tidak ditemukan.'
                ]);
            }
        }

        public function edit($id)
        {
            $RentalModel = new \App\Models\RentalModel();

            $rental = $RentalModel->find($id);

            if (!$rental) {
                return 'Rental tidak ditemukan.';
            }

            $data['rental'] = $rental;

            // Model untuk data pendukung
            $UsersModel = new \App\Models\UsersModel();
            $ConstantsModel = new \App\Models\ConstantsModel();
            $data['customers'] = $UsersModel->where('user_type', 'customer')->findAll();
            $lamaSewa = (int)($rental['lama_sewa'] ?? 1);
            if ($lamaSewa <= 0 && !empty($rental['invoice_date']) && !empty($rental['invoice_due_date'])) {
                $start = new \DateTime($rental['invoice_date']);
                $end = new \DateTime($rental['invoice_due_date']);
                $diff = $start->diff($end);
                $lamaSewa = $diff->days > 0 ? $diff->days : 1;
            }
            $data['lama_sewa'] = $lamaSewa;
            $data['selected_jaminan'] = json_decode($rental['jaminan_tambahan'] ?? '[]', true) ?: [];

            $jaminan_pribadi = [];
            $jaminan_perusahaan = [];
            try {
                $allConstants = $ConstantsModel->where('type', 'guarantee')->findAll();
                if (empty($allConstants)) {
                    $allConstants = $ConstantsModel->whereIn('type', ['guarantee', 'jaminan_pribadi', 'jaminan_perusahaan'])->findAll();
                }
                foreach ($allConstants as $c) {
                    $f1 = strtolower($c['field_one'] ?? '');
                    $t = strtolower($c['type'] ?? '');
                    if ($f1 === 'pribadi' || $t === 'jaminan_pribadi') {
                        $jaminan_pribadi[] = $c;
                    } elseif ($f1 === 'perusahaan' || $t === 'jaminan_perusahaan') {
                        $jaminan_perusahaan[] = $c;
                    } else {
                        $jaminan_pribadi[] = $c;
                    }
                }
            } catch (\Throwable $e) {}
            $data['jaminan_pribadi'] = $jaminan_pribadi;
            $data['jaminan_perusahaan'] = $jaminan_perusahaan;

            // Ambil daftar kurir untuk dropdown
            $db_kurir_e = \Config\Database::connect();
            $couriers_raw_e = $db_kurir_e->query("
                SELECT u.user_id, u.first_name, u.last_name
                FROM ci_erp_users u
                JOIN ci_erp_users_details ud ON ud.user_id = u.user_id
                JOIN ci_designations d ON d.designation_id = ud.designation_id
                WHERE UPPER(d.designation_name) LIKE '%COURIER%'
                   OR UPPER(d.designation_name) LIKE '%KURIR%'
                   OR UPPER(d.designation_name) LIKE '%DRIVER%'
                   OR u.user_id = 184
                ORDER BY u.first_name ASC
            ")->getResultArray();
            $data['couriers_list'] = array_map(function($c) {
                return ['user_id' => $c['user_id'], 'name' => trim($c['first_name'] . ' ' . $c['last_name'])];
            }, $couriers_raw_e);

            $data['subview'] = view('erp/rent_plan/edit_rental', $data);
            return view('erp/layout/layout_main', $data);
        }


        public function get_customer_info($id)
        {
            $UsersModel = new \App\Models\UsersModel();
            $user = $UsersModel->find($id);
            if ($user) {
                return $this->response->setJSON([
                    'success' => true,
                    'whatsapp' => $user['contact_number'] ?? '',
                    'emergency_contact_number' => $user['emergency_contact_number'] ?? ''
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'User not found'
                ]);
            }
        }

        /**
         * Jaring pengaman: penyewa Perusahaan TIDAK PERNAH membayar deposit (jaminannya PO/NPWP, bukan uang tunai).
         * Dipanggil di setiap titik simpan jaminan (buat rental, edit data, perpanjangan) agar item yang namanya
         * mengandung "DEPOSIT" otomatis terbuang saat jenis_sewa = perusahaan — apa pun asal pilihannya di form,
         * dan berlaku juga saat Tipe Penyewa diganti dari Pribadi ke Perusahaan lewat Edit Data (jaminan lama
         * yang ikut ter-carry tidak lagi lolos).
         *
         * @param array  $jaminan   Daftar jaminan terpilih: berisi constants_id (angka) dan/atau teks bebas.
         * @param string $jenisSewa 'pribadi' | 'perusahaan'
         */
        private function stripDepositForPerusahaan(array $jaminan, string $jenisSewa): array
        {
            if ($jenisSewa !== 'perusahaan' || empty($jaminan)) {
                return $jaminan;
            }
            $isDepositText = function ($text): bool {
                return strpos(strtoupper((string) $text), 'DEPOSIT') !== false;
            };
            $numericIds = array_values(array_filter($jaminan, fn($v) => is_numeric($v)));
            $depositIds = [];
            if (!empty($numericIds)) {
                try {
                    $rows = (new \App\Models\ConstantsModel())->whereIn('constants_id', $numericIds)->findAll();
                    foreach ($rows as $r) {
                        if ($isDepositText($r['category_name'] ?? '')) {
                            $depositIds[] = (string) $r['constants_id'];
                        }
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'stripDepositForPerusahaan: ' . $e->getMessage());
                }
            }
            return array_values(array_filter($jaminan, function ($v) use ($depositIds, $isDepositText) {
                if (is_numeric($v)) {
                    return !in_array((string) $v, $depositIds, true);
                }
                return !$isDepositText($v);
            }));
        }

    public function update($id)
    {
        $RentalModel = new \App\Models\RentalModel();
        $RentalItemModel = new \App\Models\RentalItemModel();
        $post = $this->request->getPost();

        $db = \Config\Database::connect();
        if (!$db->fieldExists('barcode', 'ci_rentals')) {
            $db->query("ALTER TABLE ci_rentals ADD COLUMN barcode VARCHAR(100) DEFAULT NULL");
        }
        if (!$db->fieldExists('laptop_cadangan', 'ci_rentals')) {
            $db->query("ALTER TABLE ci_rentals ADD COLUMN laptop_cadangan TEXT NULL");
        }
        if (!$db->fieldExists('kurir_id', 'ci_rentals')) {
            $db->query("ALTER TABLE ci_rentals ADD COLUMN kurir_id INT DEFAULT NULL");
        }

        // 1. Calculate dates
        $invoiceDueDate = $post['invoice_due_date'];

        // Jika lama_sewa_edit diisi, hitung due date dari invoice_date
        $lamaSewa = (int)($post['lama_sewa_edit'] ?? 0);
        if ($lamaSewa > 0) {
            $invoiceDueDate = date('Y-m-d', strtotime($post['invoice_date'] . ' + ' . $lamaSewa . ' days'));
        } elseif (!empty($post['extend_days']) && is_numeric($post['extend_days'])) {
            $invoiceDueDate = date('Y-m-d', strtotime($invoiceDueDate . ' + ' . intval($post['extend_days']) . ' days'));
        }

        // 2. Safe Guarantee mapping
        $currentRentalForGuard = $RentalModel->find($id);
        $jaminan = [];
        $jaminanSubmitted = false;
        if (!empty($post['jaminan_pribadi']) && is_array($post['jaminan_pribadi']) && count($post['jaminan_pribadi']) > 0) {
            $jaminan = $post['jaminan_pribadi'];
            $jaminanSubmitted = true;
        } elseif (!empty($post['jaminan_perusahaan']) && is_array($post['jaminan_perusahaan']) && count($post['jaminan_perusahaan']) > 0) {
            $jaminan = $post['jaminan_perusahaan'];
            $jaminanSubmitted = true;
        }
        // Jika tidak ada jaminan yang dikirim form, pertahankan nilai lama
        if (!$jaminanSubmitted) {
            $jaminan = json_decode($currentRentalForGuard['jaminan_tambahan'] ?? '[]', true) ?: [];
        }
        $jaminan = $this->stripDepositForPerusahaan($jaminan, (string) ($post['jenis_sewa'] ?? ''));

        // 3. Update Master Rental Table
        $data = [
            'invoice_number' => $post['order_number'],
            'invoice_date' => $post['invoice_date'],
            'invoice_due_date' => $invoiceDueDate,
            'whatsapp' => $post['whatsapp'],
            'provinsi_ktp' => $post['province_ktp_name'] ?? '',
            'kabupaten_ktp' => $post['regency_ktp_name'] ?? '',
            'kecamatan_ktp' => $post['district_ktp_name'] ?? '',
            'desa_ktp' => $post['village_ktp_name'] ?? '',
            'provinsi_current' => $post['province_current_name'] ?? '',
            'kabupaten_current' => $post['regency_current_name'] ?? '',
            'kecamatan_current' => $post['district_current_name'] ?? '',
            'desa_current' => $post['village_current_name'] ?? '',
            'jenis_sewa' => $post['jenis_sewa'],
            'jaminan_tambahan' => json_encode($jaminan),
            'notes' => $post['notes'],
            
            // Link the selected laptop and qty to the master record
            'laptop_id' => $post['kode_laptop'],
            'barcode' => !empty($post['barcode']) ? $post['barcode'] : null,
            'total_laptop' => $post['total_laptop'],
            'biaya_kirim'     => (int)($post['biaya_kirim'] ?? 0),
            'tipe_pengiriman' => $post['tipe_pengiriman'] ?? '',
            'emergency_contact_number' => $post['emergency_contact_number'] ?? '',
            'nama_bank'       => $post['nama_bank'] ?? '',
            'nomor_rekening'  => $post['nomor_rekening'] ?? '',
            'nama_rekening'   => $post['nama_rekening'] ?? '',
            'accessories'     => isset($post['accessories_json'])
                                    ? $post['accessories_json']
                                    : ($currentRentalForGuard['accessories'] ?? '[]'),
            'laptop_cadangan' => isset($post['laptop_cadangan_json'])
                                    ? $post['laptop_cadangan_json']
                                    : ($currentRentalForGuard['laptop_cadangan'] ?? '[]'),
            'rak'             => (int)($post['rak'] ?? 0),
            // Kurir hanya diisi bila ada pengiriman; penyewa ambil sendiri di toko / datang = kurir kosong
            'kurir_id'        => (
                stripos((string)($post['tipe_pengiriman'] ?? ''), 'ambil') === false
                && stripos((string)($post['tipe_pengiriman'] ?? ''), 'toko') === false
                && stripos((string)($post['tipe_pengiriman'] ?? ''), 'datang') === false
                && !empty($post['kurir_id'])
            ) ? (int)$post['kurir_id'] : null,
        ];

        if (isset($post['nama_pribadi'])) {
            $data['nama_pribadi'] = $post['nama_pribadi'];
        }
        if (isset($post['nama_perusahaan'])) {
            $data['nama_perusahaan'] = $post['nama_perusahaan'];
        }
        if (isset($post['jabatan'])) {
            \App\Libraries\RentalSchema::ensureJabatan();
            $data['jabatan'] = trim($post['jabatan']) !== '' ? mb_substr(trim($post['jabatan']), 0, 100) : null;
        }
        if (isset($post['nik_pribadi'])) {
            $data['nik_pribadi'] = $post['nik_pribadi'];
        }
        if (isset($post['npwp'])) {
            $data['npwp'] = $post['npwp'];
        }
        
        // Only update status if it's not 'new' or if explicitly changed
        $currentRental = $currentRentalForGuard;
        if ($currentRental && $currentRental['status'] !== 'new') {
            $data['status'] = $post['status'];
        } elseif (isset($post['status']) && $post['status'] !== 'new') {
            // Only change from 'new' if explicitly set to something else
            $data['status'] = $post['status'];
        }

        $isPerusahaan = ($post['jenis_sewa'] ?? '') === 'perusahaan';

        // Deteksi apakah ada opsi DEPOSIT di dalam jaminan yang dipilih
        $hasDepositInJaminan = false;
        if (!$isPerusahaan && !empty($jaminan)) {
            $isDepositText = function ($text): bool {
                return strpos(strtoupper((string) $text), 'DEPOSIT') !== false;
            };
            $numericIds = array_values(array_filter($jaminan, fn($v) => is_numeric($v)));
            if (!empty($numericIds)) {
                try {
                    $rows = (new \App\Models\ConstantsModel())->whereIn('constants_id', $numericIds)->findAll();
                    foreach ($rows as $r) {
                        if ($isDepositText($r['category_name'] ?? '')) {
                            $hasDepositInJaminan = true;
                            break;
                        }
                    }
                } catch (\Throwable $e) {}
            }
            if (!$hasDepositInJaminan) {
                foreach ($jaminan as $v) {
                    if (!is_numeric($v) && $isDepositText($v)) {
                        $hasDepositInJaminan = true;
                        break;
                    }
                }
            }
        }

        if ($isPerusahaan) {
            $data['jumlah_deposit'] = 0;
            $data['nama_bank']      = '';
            $data['nomor_rekening'] = '';
            $data['nama_rekening']  = '';
        } else {
            $data['nama_bank']      = $post['nama_bank'] ?? ($currentRentalForGuard['nama_bank'] ?? '');
            $data['nomor_rekening'] = $post['nomor_rekening'] ?? ($currentRentalForGuard['nomor_rekening'] ?? '');
            $data['nama_rekening']  = $post['nama_rekening'] ?? ($currentRentalForGuard['nama_rekening'] ?? '');

            if (isset($post['jumlah_deposit']) && $post['jumlah_deposit'] !== '') {
                $data['jumlah_deposit'] = (int)$post['jumlah_deposit'];
            } elseif (!$hasDepositInJaminan) {
                // Deposit dihapus dan diganti dengan dokumen jaminan fisik lain
                $data['jumlah_deposit'] = 0;
            } else {
                $data['jumlah_deposit'] = (int)(!empty($currentRentalForGuard['jumlah_deposit']) ? $currentRentalForGuard['jumlah_deposit'] : 700000);
            }
        }

        // Validasi unit: barcode yang sedang disewa/rusak tidak boleh dipilih (#5993)
        if (!empty($post['barcode'])) {
            $barcodeCheck = RentalUnitValidator::validateBarcodes(
                RentalUnitValidator::splitBarcodes((string) $post['barcode']),
                (int) $id,
                $db
            );
            if (!$barcodeCheck['ok']) {
                return redirect()->back()->withInput()->with('error', $barcodeCheck['message']);
            }
        }

        $RentalModel->update($id, $data);
        $nama_penyewa = ($currentRentalForGuard['jenis_sewa'] === 'pribadi') ? ($currentRentalForGuard['nama_pribadi'] ?? 'Unknown') : ($currentRentalForGuard['nama_perusahaan'] ?? 'Unknown');
        log_user_action('Update Data Sewa', 'ci_rentals', $id, 'Memperbarui data sewa untuk: ' . $nama_penyewa);

        // Update rekening deposit langsung via DB (bypass allowedFields)
        $db->table('ci_rentals')->where('rental_id', $id)->update([
            'nama_bank'      => $isPerusahaan ? '' : ($post['nama_bank'] ?? ($currentRentalForGuard['nama_bank'] ?? '')),
            'nomor_rekening' => $isPerusahaan ? '' : ($post['nomor_rekening'] ?? ($currentRentalForGuard['nomor_rekening'] ?? '')),
            'nama_rekening'  => $isPerusahaan ? '' : ($post['nama_rekening'] ?? ($currentRentalForGuard['nama_rekening'] ?? '')),
            'jumlah_deposit' => $data['jumlah_deposit'],
            'barcode'        => !empty($post['barcode']) ? $post['barcode'] : null,
            'accessories'    => isset($post['accessories_json'])
                                    ? $post['accessories_json']
                                    : ($currentRentalForGuard['accessories'] ?? '[]'),
            'laptop_cadangan' => isset($post['laptop_cadangan_json'])
                                    ? $post['laptop_cadangan_json']
                                    : ($currentRentalForGuard['laptop_cadangan'] ?? '[]'),
            'kurir_id'       => (
                stripos((string)($post['tipe_pengiriman'] ?? ''), 'ambil') === false
                && stripos((string)($post['tipe_pengiriman'] ?? ''), 'toko') === false
                && stripos((string)($post['tipe_pengiriman'] ?? ''), 'datang') === false
                && !empty($post['kurir_id'])
            ) ? (int)$post['kurir_id'] : null,
            'rak'            => (int)($post['rak'] ?? 0),
        ]);

        // Sync laptop unit status
        $oldBarcode = $currentRentalForGuard['barcode'] ?? null;
        $this->syncLaptopUnitStatus($id, $oldBarcode);

        // 4. APPLY THE NEW PRICE FORMULA
        $startDate = new \DateTime($post['invoice_date']);
        $endDate = new \DateTime($invoiceDueDate);
        $interval = $startDate->diff($endDate);
        // Ensure duration is at least 1 day
        $daysRent = $interval->days > 0 ? $interval->days : 1; 

        $hargaPerHari = (float)str_replace(['.', ','], ['', ''], (string)($post['harga_per_hari'] ?? 0));
        $qty = $post['total_laptop'] ?? 1;
        $biayaKirim = (int)($post['biaya_kirim'] ?? 0);
        
        // Calculate accessories cost per day * days
        $accessoriesTotal = 0;
        if (!empty($post['accessories_json'])) {
            $accArr = json_decode($post['accessories_json'], true);
            if (is_array($accArr)) {
                foreach ($accArr as $acc) {
                    $accessoriesTotal += (int)($acc['harga'] ?? 0);
                }
            }
        }
        $accessoriesTotal *= $daysRent;

        // Formula: Harga Per Hari * Quantity * Jumlah Hari + Ongkir + Aksesoris + Admin - Potongan
        // Potongan per-rental dibaca dari ci_invoices supaya tidak hilang saat form Edit disimpan.
        $adminFeeUpd  = get_rental_admin_fee($currentRentalForGuard['company_id'] ?? null);
        $discountUpd  = 0;
        try {
            $invDiscUpd = $db->table('ci_invoices')->where('rental_id', $id)->get()->getRowArray();
            if ($invDiscUpd && (float)($invDiscUpd['discount_figure'] ?? 0) > 0) {
                $discFigUpd = (float)$invDiscUpd['discount_figure'];
                $sewaDasar  = $hargaPerHari * $qty * $daysRent;
                $discountUpd = (($invDiscUpd['discount_type'] ?? '') === 'percent')
                    ? (int)round($sewaDasar * $discFigUpd / 100)
                    : (int)round($discFigUpd);
                $discountUpd = max(0, min($discountUpd, (int)$sewaDasar));
            }
        } catch (\Throwable $e) {}
        $totalPrice = ($hargaPerHari * $qty * $daysRent) + $biayaKirim + $accessoriesTotal + $adminFeeUpd - $discountUpd;

        // 5. Save the updated items and price to the database
        $RentalItemModel->where('rental_id', $id)->delete();
        $RentalItemModel->insert([
            'rental_id'   => $id,
            'product_id'  => $post['kode_laptop'],
            'quantity'    => $qty,
            'unit_price'  => $hargaPerHari,
        ]);

        // 6. Update ci_invoices grand_total
        $db = \Config\Database::connect();
        $existingInv = $db->table('ci_invoices')->where('rental_id', $id)->get()->getRow();
        if ($existingInv) {
            $db->table('ci_invoices')->where('rental_id', $id)->update([
                'grand_total'      => $totalPrice,
                'sub_total_amount' => $totalPrice - $biayaKirim,
                'invoice_date'     => $post['invoice_date'],
                'invoice_due_date' => $invoiceDueDate,
            ]);
        }

        // 7. Update lama_sewa dan harga_harian di ci_rentals
        $RentalModel->update($id, [
            'lama_sewa'    => $daysRent,
            'harga_harian' => $hargaPerHari,
        ]);

        // 8. Auto-sync ke CRM Customers (#5811)
        try {
            (new \App\Models\CrmCustomersModel())->syncFromRental($id);
        } catch (\Throwable $crmErr) {
            log_message('error', '[RentalController] Gagal sync ke CRM Customer: ' . $crmErr->getMessage());
        }

        return redirect()->to('erp/rentals/detail/' . $id)->with('success', 'Data & Harga Rental berhasil diperbarui.');
    }


        public function updatePaymentStatus()
        {
            if ($this->request->isAJAX()) {
                $data = $this->request->getJSON();

                $rentalId = $data->rental_id ?? null;
                $status = $data->payment_status ?? null;

                if (!$rentalId || !$status) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Missing rental ID or payment status'
                    ]);
                }

                $rentalModel = new RentalModel();
                
                // [MODIFIED] Fetch rental data BEFORE update to get info for WhatsApp
                $rental = $rentalModel->find($rentalId);

                $updated = $rentalModel->update($rentalId, ['payment_status' => $status]);

                // Sync status ke ci_invoices
                if ($updated) {
                    $invoiceStatus = (strtolower($status) === 'paid') ? 1 : 0;
                    $db = \Config\Database::connect();
                    $db->table('ci_invoices')->where('rental_id', $rentalId)->update(['status' => $invoiceStatus]);

                    // Hapus finance transaction jika status kembali ke belum/half
                    if (in_array(strtolower($status), ['not-paid', 'half-paid']) && $rental) {
                        $db->table('ci_finance_transactions')
                            ->where('reference', $rental['invoice_number'])
                            ->where('transaction_type', 'income')
                            ->delete();
                    }

                    // Insert ke ci_finance_transactions jika status jadi paid
                    if (strtolower($status) === 'paid' && $rental) {
                        // Hitung total dari harga_harian x lama_sewa + biaya_kirim
                        $totalAmount = (int)($rental['harga_harian'] ?? 0) * max(1, (int)($rental['lama_sewa'] ?? 1))
                                     + (int)($rental['biaya_kirim'] ?? 0);

                        // Cek dari ci_invoices jika ada
                        $inv = $db->table('ci_invoices')->where('rental_id', $rentalId)->get()->getRowArray();
                        if ($inv && (int)$inv['grand_total'] > 0) {
                            $totalAmount = (int)$inv['grand_total'];
                        }

                        // Kategori: Sewa Pribadi (177) atau Sewa Perusahaan (178)
                        $categoryId = ($rental['jenis_sewa'] === 'perusahaan') ? 178 : 177;

                        // Cek supaya tidak double insert
                        $existing = $db->table('ci_finance_transactions')
                            ->where('reference', $rental['invoice_number'])
                            ->where('transaction_type', 'income')
                            ->get()->getRowArray();

                        log_message('info', '[FINANCE_DEBUG] rental_id='.$rentalId.' status='.$status.' totalAmount='.$totalAmount.' categoryId='.$categoryId.' existing='.($existing ? 'YES ref='.$existing['reference'] : 'NO').' invoice_number='.$rental['invoice_number']);

                        if (!$existing && $totalAmount > 0) {
                            $session   = \Config\Services::session();
                            $usession  = $session->get('sup_username');
                            $payerId   = $usession['sup_user_id'] ?? ($rental['renter_id'] ?? 0);
                            $companyId = $db->table('ci_erp_users')->where('user_id', $payerId)->get()->getRowArray()['company_id'] ?? 2;

                            log_message('info', '[FINANCE_DEBUG] Inserting: payerId='.$payerId.' companyId='.$companyId.' amount='.$totalAmount);

                            $inserted = $db->table('ci_finance_transactions')->insert([
                                'company_id'         => $companyId,
                                'account_id'         => 22,
                                'transaction_type'   => 'income',
                                'entity_id'          => $payerId,
                                'entity_type'        => 'client',
                                'entity_category_id' => $categoryId,
                                'transaction_date'   => date('Y-m-d'),
                                'description'        => 'Sewa Laptop (' . ($rental['nama_pribadi'] ?? $rental['nama_penanggung_jawab'] ?? '-') . ')',
                                'amount'             => $totalAmount,
                                'dr_cr'              => 'cr',
                                'payment_method_id'  => 1,
                                'reference'          => $rental['invoice_number'],
                                'created_at'         => date('Y-m-d H:i:s'),
                            ]);
                            log_message('info', '[FINANCE_DEBUG] Insert result='.($inserted ? 'OK' : 'FAIL').' error='.$db->error()['message']);
                        }
                    }
                }

                // [NEW] Send WhatsApp if Status is 'paid'
                if ($updated && strtolower($status) === 'paid' && $rental) {
                    $this->triggerPaymentWhatsApp($rental);
                }

                return $this->response->setJSON([
                    'success' => $updated,
                    'message' => $updated ? 'Payment status updated.' : 'Update failed.'
                ]);
            }

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        // [NEW] Prepare Data and Send WhatsApp
        private function triggerPaymentWhatsApp($rental)
        {
            // 1. Calculate Total Amount
            $RentalItemModel = new \App\Models\RentalItemModel();
            $items = $RentalItemModel->where('rental_id', $rental['rental_id'])->findAll();
            $totalAmount = 0;
            foreach($items as $item) {
                $totalAmount += $item['total_price'];
            }

            // 2. Prepare Message
            $invoiceNo = $rental['invoice_number'];
            $amountFormatted = number_format($totalAmount, 0, ',', '.');
            $customerName = $rental['nama_pribadi'] ?? 'Pelanggan'; // Fallback name
            
            $message = "Halo {$customerName},\n\n";
            $message .= "Pembayaran Anda untuk Invoice *#{$invoiceNo}* sebesar *Rp {$amountFormatted}* telah kami terima.\n\n";
            $message .= "Terima kasih telah menyewa di Istana Komputer!";

            // 3. Send via Wablas
            if (!empty($rental['whatsapp'])) {
                $this->sendWablasMessage($rental['whatsapp'], $message);
            }
        }

        // [NEW] Wablas API Call
    protected function sendWablasMessage($phone, $message)
    {
        // Normalisasi nomor telepon ke format 62...
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 2) != '62') {
            $phone = '62' . ltrim($phone, '0');
        }

        // Load config from bot_config.json
        $configPath = FCPATH . '../../bot/bot_config.json';
        $cfg = [];
        if (file_exists($configPath)) {
            $content = file_get_contents($configPath);
            $cfg = json_decode($content, true) ?: [];
        }

        $token = trim($cfg['wablas_token'] ?? 'femEN3DkBCpAzG2Hv5rvqfmMG4wVIoDMs8ZUpNVs8W5MhOJVtmkSTKh');
        $domain = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');

        $curl = curl_init();
        $data = [
            'phone' => $phone,
            'message' => $message,
        ];

        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            "Authorization: $token",
            "Content-Type: application/x-www-form-urlencoded"
        ]);
        curl_setopt($curl, CURLOPT_URL, $domain . "/api/send-message");
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        
        $result = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        // LOG UNTUK DEBUGGING WA
        log_message('error', "WABLAS_SEND_LOG: Phone: $phone, HTTP_Code: $httpCode, Result: $result");
        
        return ($httpCode == 200);
    }

    public function create()
    {
        $session = \Config\Services::session();
        $db = \Config\Database::connect(); 
        
        $SystemModel = new \App\Models\SystemModel();
        $UsersModel = new \App\Models\UsersModel();
        $ConstantsModel = new \App\Models\ConstantsModel();
        
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        // 1. SAFE SYSTEM SETTINGS
        try {
            $xin_system = $SystemModel->where('setting_id', 1)->first();
        } catch (\Throwable $e) {
            $xin_system = ['application_name' => 'HRIS'];
        }

        // 2. SAFE USER
        try {
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        } catch (\Throwable $e) {
            $user_info = null;
        }

        // 3. SAFE LAPTOP PRICES
        try {
            if ($db->tableExists('ci_laptop_prices')) {
                $data['price_ranges'] = $db->table('ci_laptop_prices')->get()->getResultArray(); 
            } else {
                $data['price_ranges'] = [];
            }
        } catch (\Throwable $e) {
            $data['price_ranges'] = [];
        }

        // 3b. SHIPPING COSTS dari ci_erp_constants type=biaya_kirim
        try {
            $cid = 2;
            if ($user_info) {
                if ($user_info['user_type'] == 'company') {
                    $cid = $user_info['user_id'];
                } else if (!empty($user_info['company_id'])) {
                    $cid = $user_info['company_id'];
                }
            }
            $data['shipping_costs'] = $db->table('ci_erp_constants')
                ->where('type', 'biaya_kirim')
                ->where('company_id', $cid)
                ->orderBy('min_km', 'ASC')
                ->orderBy('constants_id', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            $data['shipping_costs'] = [];
        }

        // 3c. AKSESORIS TAMBAHAN (sama seperti form publik https://.../rental-public)
        try {
            $data['accessories'] = $db->tableExists('ci_rental_accessories')
                ? $db->table('ci_rental_accessories')
                    ->where('is_published', 1)
                    ->orderBy('nama', 'ASC')
                    ->get()->getResultArray()
                : [];
        } catch (\Throwable $e) {
            $data['accessories'] = [];
        }

        // 4. WILAYAH DATA BYPASS
        $data['provinces'] = [];
        $data['regencies'] = [];
        $data['districts'] = [];
        $data['villages'] = [];

        helper('invoice');
        $data['order_number'] = generate_random_transaction_id();

        // 5. SAFE CUSTOMERS
        if ($user_info && $user_info['user_type'] === 'company') {
            try {
                $data['customers'] = $UsersModel->where('user_type', 'customer')->findAll();
            } catch (\Throwable $e) {
                $data['customers'] = [];
            }
        } else {
            $data['customers'] = $user_info ? [$user_info] : [];
        }

        // 6. FETCH LAPTOPS FROM mas_laptop TABLE
        try {
            if ($db->tableExists('mas_laptop')) {
                $lapQuery = $db->table('mas_laptop')->orderBy('id', 'ASC')->get(); 
                $data['laptops'] = ($lapQuery !== false) ? $lapQuery->getResultArray() : [];
            } else {
                $data['laptops'] = [];
            }
        } catch (\Throwable $e) {
            $data['laptops'] = [];
        }

        // 7. BULLETPROOF GUARANTEES (JAMINAN)
        // We fetch ALL constants safely so the database cannot crash on missing columns
        try {
            $all_constants = $ConstantsModel->findAll();
        } catch (\Throwable $e) {
            $jamQuery = $db->table('ci_constants')->get();
            $all_constants = ($jamQuery !== false) ? $jamQuery->getResultArray() : [];
        }

        $jaminan_pribadi = [];
        $jaminan_perusahaan = [];
        $all_jaminan = [];

        foreach ($all_constants as $jam) {
            $type = strtolower($jam['type'] ?? '');
            
            // Check if it belongs to ANY guarantee type
            if ($type === 'guarantee' || $type === 'jaminan_pribadi' || $type === 'jaminan_perusahaan') {
                $all_jaminan[] = $jam;
                
                $name = strtolower($jam['category_name'] ?? '');
                $field_one = isset($jam['field_one']) ? strtolower($jam['field_one']) : '';
                
                if ($type === 'jaminan_pribadi' || $field_one === 'pribadi' || strpos($name, 'pribadi') !== false) {
                    $jaminan_pribadi[] = $jam;
                } elseif ($type === 'jaminan_perusahaan' || $field_one === 'perusahaan' || strpos($name, 'perusahaan') !== false) {
                    $jaminan_perusahaan[] = $jam;
                } else {
                    $jaminan_pribadi[] = $jam;
                    $jaminan_perusahaan[] = $jam;
                }
            }
        }

        // If the filters fail, we just pass everything so the dropdown isn't empty!
        $data['jaminan_pribadi'] = !empty($jaminan_pribadi) ? $jaminan_pribadi : $all_jaminan;
        $data['jaminan_perusahaan'] = !empty($jaminan_perusahaan) ? $jaminan_perusahaan : $all_jaminan;
        $data['jaminan'] = $all_jaminan;

        $data['user'] = $user_info;
        $data['title'] = lang('Inventory.xin_create_new_rental') . ' | ' . ($xin_system['application_name'] ?? 'HRIS');
        $data['path_url'] = 'create_order';
        $data['breadcrumbs'] = lang('Inventory.xin_create_new_rental');
        
        $data['subview'] = view('erp/rent_plan/create_rental', $data);
        return view('erp/layout/layout_main', $data);
    }

        public function delete($id)
        {
            $RentalModel = new \App\Models\RentalModel();

            // Check if rental exists
            $rental = $RentalModel->find($id);
            if (!$rental) {
                return redirect()->to(site_url('erp/rentals-list'))
                    ->with('error', 'Data tidak ditemukan.');
            }

            // Centang "Hapus juga invoice / tagihan terkait" di popup konfirmasi -> ?with_invoice=1
            $withInvoice = (string) $this->request->getGet('with_invoice') === '1';

            try {
                $db = \Config\Database::connect();
                $db->transStart();
                $invoiceMsg = '';

                if ($withInvoice) {
                    $invCount = 0;
                    $invPaidCount = 0;
                    $billingCount = 0;

                    if ($db->tableExists('ci_invoices')) {
                        $invRows = $db->table('ci_invoices')->where('rental_id', $id)->get()->getResultArray();
                        $invCount = count($invRows);
                        foreach ($invRows as $iv) {
                            if ((int) ($iv['status'] ?? 0) === 1) {
                                $invPaidCount++;
                            }
                        }
                        if ($invCount > 0) {
                            $db->table('ci_invoices')->where('rental_id', $id)->delete();
                        }
                    }

                    if ($db->tableExists('ci_rental_billings')) {
                        $billingCount = (int) $db->table('ci_rental_billings')->where('rental_id', $id)->countAllResults();
                        if ($billingCount > 0) {
                            $db->table('ci_rental_billings')->where('rental_id', $id)->delete();
                        }
                    }

                    $parts = [];
                    if ($invCount > 0) {
                        $parts[] = $invCount . ' invoice';
                    }
                    if ($billingCount > 0) {
                        $parts[] = $billingCount . ' tagihan bulanan';
                    }
                    if (!empty($parts)) {
                        $invoiceMsg = ' Ikut terhapus: ' . implode(' & ', $parts) . '.';
                        if ($invPaidCount > 0) {
                            $invoiceMsg .= ' ⚠️ ' . $invPaidCount . ' di antaranya sudah berstatus LUNAS.';
                        }
                        log_user_action('Delete Invoice Rental', 'ci_invoices', $id, "Menghapus $invCount invoice ($invPaidCount lunas) & $billingCount tagihan bulanan terkait rental #$id");
                    }
                }

                // Delete GDrive folder if exists
                if (!empty($rental['gdrive_folder_id'])) {
                    helper('gdrive_helper');
                    gdrive_delete_file($rental['gdrive_folder_id']);
                }

                // Delete the rental
                $RentalModel->delete($id);
                $nama_penyewa = ($rental['jenis_sewa'] === 'pribadi') ? ($rental['nama_pribadi'] ?? 'Unknown') : ($rental['nama_perusahaan'] ?? 'Unknown');
                log_user_action('Delete Data Sewa', 'ci_rentals', $id, 'Menghapus data sewa untuk: ' . $nama_penyewa);

                $db->transComplete();
                if ($db->transStatus() === false) {
                    return redirect()->to(site_url('erp/rentals-list'))
                        ->with('error', 'Gagal menghapus data (transaksi database dibatalkan).');
                }

                return redirect()->to(site_url('erp/rentals-list'))
                    ->with('success', 'Rental berhasil dihapus.' . $invoiceMsg);
            } catch (\Exception $e) {
                $db->transRollback();
                return redirect()->to(site_url('erp/rentals-list'))
                    ->with('error', 'Terjadi kesalahan saat menghapus data.');
            }
        }


    public function returnDeposit($id)
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        $db       = \Config\Database::connect();

        $rental = $db->table('ci_rentals')->where('rental_id', $id)->get()->getRowArray();
        if (!$rental) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data tidak ditemukan.']);
        }

        // Ensure status_deposit column exists dynamically
        if (!$db->fieldExists('status_deposit', 'ci_rentals')) {
            $db->query("ALTER TABLE ci_rentals ADD COLUMN status_deposit VARCHAR(50) DEFAULT 'belum'");
            $rental = $db->table('ci_rentals')->where('rental_id', $id)->get()->getRowArray();
        }

        if (($rental['status_deposit'] ?? 'belum') === 'sudah') {
            return $this->response->setJSON(['success' => false, 'message' => 'Deposit untuk rental ini sudah dikembalikan.']);
        }

        $namaBank    = $rental['nama_bank']      ?? '';
        $nomorRek    = $rental['nomor_rekening'] ?? '';
        $namaRek     = $rental['nama_rekening']  ?? '';
        $namaPenyewa = $rental['nama_pribadi']   ?? '-';
        $depositAmount = (int)($rental['jumlah_deposit'] ?? 0);
        $prevRentalId  = null;

        // Cek jika ada input custom amount dari POST request
        $inputAmount = (int)($this->request->getPost('amount') ?? $this->request->getPost('jumlah_deposit') ?? 0);
        if ($inputAmount > 0) {
            $depositAmount = $inputAmount;
        }

        if ($depositAmount <= 0 && ($rental['jenis_sewa'] ?? '') !== 'perusahaan') {
            $prevRental = $db->table('ci_rentals')
                ->where('renter_id', $rental['renter_id'])
                ->where('laptop_id', $rental['laptop_id'])
                ->where('jumlah_deposit >', 0)
                ->where('status_deposit', 'belum')
                ->where('rental_id <', $id)
                ->orderBy('rental_id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
            if ($prevRental) {
                $depositAmount = (int)$prevRental['jumlah_deposit'];
                $prevRentalId  = $prevRental['rental_id'];
                if (empty($namaBank) && !empty($prevRental['nama_bank'])) {
                    $namaBank = $prevRental['nama_bank'];
                }
                if (empty($nomorRek) && !empty($prevRental['nomor_rekening'])) {
                    $nomorRek = $prevRental['nomor_rekening'];
                }
                if (empty($namaRek) && !empty($prevRental['nama_rekening'])) {
                    $namaRek = $prevRental['nama_rekening'];
                }
            }
        }

        if ($depositAmount <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nominal deposit tidak valid atau 0.']);
        }

        if (empty($namaBank) || empty($nomorRek)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data rekening pengembalian tidak tersedia.']);
        }

        // Transfer via Flip - langsung curl bypass FlipService
        $secretKey  = env('FLIP_SECRET_KEY', '');
        $isProduction = env('FLIP_IS_PRODUCTION', false);
        $baseUrl    = ($isProduction === true || $isProduction === 'true') 
            ? 'https://bigflip.id/api/v2' 
            : 'https://bigflip.id/big_sandbox_api/v2';

        // Map bank name ke bank code
        $bankMap = [
            'bca'=>'bca','mandiri'=>'mandiri','bni'=>'bni','bri'=>'bri',
            'cimb'=>'cimb','niaga'=>'cimb','permata'=>'permata','danamon'=>'danamon',
            'jago'=>'artos','jenius'=>'btpn','btpn'=>'btpn','gopay'=>'gopay',
            'ovo'=>'ovo','shopeepay'=>'shopeepay','dana'=>'dana','seabank'=>'seabank',
        ];
        $bankInput = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $namaBank));
        $bankCode  = null;
        foreach ($bankMap as $key => $code) {
            if (strpos($bankInput, $key) !== false) { $bankCode = $code; break; }
        }
        if (!$bankCode) {
            return $this->response->setJSON(['success' => false, 'message' => 'Bank tidak dikenali: ' . $namaBank]);
        }

        $idempotencyKey = 'dep_' . time() . '_' . rand(1000, 9999);
        
        // Coba beberapa endpoint yang mungkin benar
        $endpoints = [
            '/disbursements',
            '/disbursement', 
            '/money-transfer/disbursements',
        ];
        
        $rawResponse = null;
        $usedEndpoint = null;
        foreach ($endpoints as $ep) {
            $ch = curl_init($baseUrl . $ep);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_USERPWD        => $secretKey . ':',
                CURLOPT_POSTFIELDS     => http_build_query([
                    'bank_code'      => $bankCode,
                    'account_number' => $nomorRek,
                    'amount'         => $depositAmount,
                    'remark'         => substr('Deposit ' . $namaPenyewa, 0, 18),
                ]),
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/x-www-form-urlencoded',
                    'idempotency-key: ' . $idempotencyKey,
                ],
                CURLOPT_TIMEOUT        => 30,
            ]);
            $rawResponse = curl_exec($ch);
            $httpCode    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $usedEndpoint = $ep;
            if ($httpCode !== 404) break; // Stop jika bukan 404
        }

        $flipResponse = json_decode($rawResponse);

        if (!$flipResponse || !isset($flipResponse->id)) {
            $errMsg = isset($flipResponse->errors) ? json_encode($flipResponse->errors) : 'Response tidak valid dari Flip';
            return $this->response->setJSON([
                'success'      => false,
                'message'      => 'Transfer gagal: ' . $errMsg,
                'flip_raw'     => $rawResponse,
                'bank_code'    => $bankCode,
                'base_url'     => $baseUrl,
                'endpoint'     => $usedEndpoint,
                'amount'       => $depositAmount,
            ]);
        }

        // Cek status disbursement dari Flip
        $flipStatus = isset($flipResponse->status) ? strtoupper($flipResponse->status) : '';
        if ($flipStatus === 'FAILED' || $flipStatus === 'CANCELLED') {
            $reason = $flipResponse->reason ?? 'Transfer gagal di Flip';
            $friendlyMsg = $reason;
            if ($reason === 'RECIPIENT_ACCOUNT_NOT_FOUND' || $reason === 'INVALID_RECIPIENT_ACCOUNT') {
                $friendlyMsg = 'Nomor rekening tidak ditemukan atau salah';
            } elseif ($reason === 'INSUFFICIENT_BALANCE') {
                $friendlyMsg = 'Saldo Flip tidak mencukupi';
            } elseif ($reason === 'INVALID_RECIPIENT_CHARACTERS') {
                $friendlyMsg = 'Nama rekening mengandung karakter tidak valid';
            }
            
            return $this->response->setJSON([
                'success'      => false,
                'message'      => 'Transfer gagal: ' . $friendlyMsg . ' (' . $reason . ')',
                'flip_raw'     => $rawResponse,
                'bank_code'    => $bankCode,
                'base_url'     => $baseUrl,
                'endpoint'     => $usedEndpoint,
                'amount'       => $depositAmount,
            ]);
        }

        // Log ke userlog
        try {
            $formattedAmount = number_format($depositAmount, 0, ',', '.');
            $inheritInfo = $prevRentalId ? " (dialihkan dari rental #{$prevRentalId})" : "";
            $db->table('ci_user_activity_logs')->insert([
                'user_id'     => $usession['sup_user_id'] ?? 0,
                'action'      => 'RETURN_DEPOSIT',
                'table_name'  => 'ci_rentals',
                'record_id'   => $id,
                'description' => "Deposit Rp{$formattedAmount}{$inheritInfo} ditransfer ke {$namaBank} - {$nomorRek} a.n. {$namaRek} | Flip ID: {$flipResponse->id}",
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {}

        // Update status_deposit di ci_rentals
        $db->table('ci_rentals')->where('rental_id', $id)->update(['status_deposit' => 'sudah']);
        if (!empty($prevRentalId)) {
            $db->table('ci_rentals')->where('rental_id', $prevRentalId)->update(['status_deposit' => 'sudah']);
        }

        $formattedAmount = number_format($depositAmount, 0, ',', '.');
        return $this->response->setJSON([
            'success'  => true,
            'message'  => "Deposit Rp{$formattedAmount} berhasil ditransfer ke {$namaRek} ({$namaBank} {$nomorRek})",
            'flip_id'  => $flipResponse->id,
        ]);
    }

    public function deleteRental($id)
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak terautentikasi.']);
        }

        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->find($usession['sup_user_id']);
        $userType   = $user_info['user_type'] ?? '';

        // Boleh hapus: semua kecuali customer
        if ($userType === 'customer') {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak punya akses.']);
        }

        $db = \Config\Database::connect();
        try {
            $rental = $db->table('ci_rentals')->where('rental_id', $id)->get()->getRowArray();
            if (!$rental) {
                return $this->response->setJSON(['success' => false, 'message' => 'Data tidak ditemukan.']);
            }

            // Release laptop unit status
            if (!empty($rental['barcode'])) {
                $barcodes = array_filter(array_map('trim', explode(',', $rental['barcode'])));
                if (!empty($barcodes)) {
                    $activeRentals = $db->table('ci_rentals')
                        ->whereIn('status', ['new', 'confirmed', 'aktif', 'pengembalian', 'pending'])
                        ->where('rental_id !=', $id)
                        ->where('barcode IS NOT NULL')
                        ->where('barcode !=', '')
                        ->get()
                        ->getResultArray();
                    
                    $rentedBarcodes = [];
                    foreach ($activeRentals as $ar) {
                        $bList = array_filter(array_map('trim', explode(',', $ar['barcode'])));
                        foreach ($bList as $b) {
                            $rentedBarcodes[$b] = true;
                        }
                    }
                    
                    $toRelease = [];
                    foreach ($barcodes as $b) {
                        if (!isset($rentedBarcodes[$b])) {
                            $toRelease[] = $b;
                        }
                    }
                    if (!empty($toRelease)) {
                        $db->table('ci_laptop_units')
                            ->whereIn('barcode', $toRelease)
                            ->update(['status' => 'Tersedia']);
                    }
                }
            }

            // Delete GDrive folder if exists
            if (!empty($rental['gdrive_folder_id'])) {
                helper('gdrive_helper');
                gdrive_delete_file($rental['gdrive_folder_id']);
            }

            // Hapus finance transaction terkait
            $db->table('ci_finance_transactions')
                ->where('reference', $rental['invoice_number'])
                ->where('transaction_type', 'income')
                ->delete();
            // Hapus invoice terkait
            $db->table('ci_invoices')->where('rental_id', $id)->delete();
            // Hapus jadwal tagihan bulanan (sewa multi-bulan) bila ada
            try { $db->table('ci_rental_billings')->where('rental_id', $id)->delete(); } catch (\Throwable $e) {}
            // Hapus rental items
            $db->table('ci_rental_items')->where('rental_id', $id)->delete();
            // Hapus data rental
            $db->table('ci_rentals')->where('rental_id', $id)->delete();
            $nama_penyewa = ($rental['jenis_sewa'] === 'pribadi') ? ($rental['nama_pribadi'] ?? 'Unknown') : ($rental['nama_perusahaan'] ?? 'Unknown');
            log_user_action('Delete Data Sewa', 'ci_rentals', $id, 'Menghapus data sewa untuk: ' . $nama_penyewa);

            return $this->response->setJSON(['success' => true, 'message' => 'Data berhasil dihapus.']);
        } catch (\Throwable $e) {
            return $this->response->setJSON(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function detail($id)
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $RentalModel = new \App\Models\RentalModel();
        $db = \Config\Database::connect();
        if (!$db->fieldExists('status_deposit', 'ci_rentals')) {
            $db->query("ALTER TABLE ci_rentals ADD COLUMN status_deposit VARCHAR(50) DEFAULT 'belum'");
        }
        if (!$db->fieldExists('barcode', 'ci_rentals')) {
            $db->query("ALTER TABLE ci_rentals ADD COLUMN barcode VARCHAR(100) DEFAULT NULL");
        }
        if (!$db->fieldExists('kurir_id', 'ci_rentals')) {
            $db->query("ALTER TABLE ci_rentals ADD COLUMN kurir_id INT DEFAULT NULL");
        }
        if (!$db->fieldExists('rak', 'ci_rentals')) {
            $db->query("ALTER TABLE ci_rentals ADD COLUMN rak INT DEFAULT 0");
        }
        $rental = $RentalModel->find($id);

        if (!$rental) {
            return redirect()->back()->with('error', 'Rental not found');
        }

        // Cek deposit warisan jika rental perpanjangan belum tercatat depositnya
        if ((int)($rental['jumlah_deposit'] ?? 0) <= 0 && ($rental['jenis_sewa'] ?? '') !== 'perusahaan') {
            $prevRental = $db->table('ci_rentals')
                ->where('renter_id', $rental['renter_id'])
                ->where('laptop_id', $rental['laptop_id'])
                ->where('jumlah_deposit >', 0)
                ->where('status_deposit', 'belum')
                ->where('rental_id <', $id)
                ->orderBy('rental_id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
            if ($prevRental) {
                $rental['jumlah_deposit'] = (int)$prevRental['jumlah_deposit'];
                $rental['inherited_deposit_from'] = $prevRental['rental_id'];
            }
        }

        $ConstantsModel = new \App\Models\ConstantsModel();
        $UsersModel = new \App\Models\UsersModel();

        // Get all necessary data first
        $user_info = $UsersModel->where('user_id', $rental['renter_id'])->first();

        // Safe Laptops Fetch
        $db = \Config\Database::connect();
        try {
            if ($db->tableExists('mas_laptop')) {
                $data['laptops'] = $db->table('mas_laptop')->orderBy('id', 'ASC')->get()->getResultArray();
            } else {
                $data['laptops'] = [];
            }
        } catch (\Throwable $e) {
            $data['laptops'] = [];
        }

        $laptopNames = [];
        foreach ($data['laptops'] as $laptop) {
            $laptopNames[$laptop['kode_laptop']] = $laptop['nama_laptop'];
        }

        $jaminan_pribadi = [];
        $jaminan_perusahaan = [];
        try {
            $allConstants = $ConstantsModel->where('type', 'guarantee')->findAll();
            if (empty($allConstants)) {
                $allConstants = $ConstantsModel->whereIn('type', ['guarantee', 'jaminan_pribadi', 'jaminan_perusahaan'])->findAll();
            }
            foreach ($allConstants as $c) {
                $f1 = strtolower($c['field_one'] ?? '');
                $t = strtolower($c['type'] ?? '');
                if ($f1 === 'pribadi' || $t === 'jaminan_pribadi') {
                    $jaminan_pribadi[] = $c;
                } elseif ($f1 === 'perusahaan' || $t === 'jaminan_perusahaan') {
                    $jaminan_perusahaan[] = $c;
                } else {
                    $jaminan_pribadi[] = $c;
                }
            }
        } catch (\Throwable $e) {}

        $jaminanNames = [];
        $jaminanIds = [];
        if (!empty($rental['jaminan_tambahan'])) {
            $jaminanIds = json_decode($rental['jaminan_tambahan'], true);
            if (is_array($jaminanIds) && !empty($jaminanIds)) {
                $numericIds = array_filter($jaminanIds, fn($v) => is_numeric($v));
                $stringIds  = array_filter($jaminanIds, fn($v) => !is_numeric($v) && !empty($v));
                if (!empty($numericIds)) {
                    $jaminans = $ConstantsModel->whereIn('constants_id', $numericIds)->findAll();
                    foreach ($jaminans as $j) {
                        $jaminanNames[] = $j['category_name'];
                    }
                }
                foreach ($stringIds as $s) {
                    $jaminanNames[] = $s;
                }
            }
        }

        // --- THE BOSS'S EXACT FORMULA START ---
        $startDate = new \DateTime($rental['invoice_date']);
        $endDate = new \DateTime($rental['invoice_due_date']);
        $interval = $startDate->diff($endDate);
        $totalHari = $interval->days > 0 ? $interval->days : 1;

        // 1. Calculate Default System Price from mas_harga (Fallback for Old/Unpriced Records)
        $fallbackUnitPrice = 0;
        $priceRanges = [];
        $db = \Config\Database::connect();
        try {
            if ($db->tableExists('ci_laptop_prices')) {
                $priceRanges = $db->table('ci_laptop_prices')->get()->getResultArray();
            }
        } catch (\Throwable $e) {}

        $getMasHargaPrice = function($db, $totalDays, $laptopIdCode) {
            $price_group = null;
            if (!empty($laptopIdCode)) {
                try {
                    $laptopRow = $db->table('mas_laptop')
                        ->groupStart()
                            ->where('id', $laptopIdCode)
                            ->orWhere('kode_laptop', $laptopIdCode)
                        ->groupEnd()
                        ->get()->getRowArray();
                    if ($laptopRow && !empty($laptopRow['price_group'])) {
                        $price_group = $laptopRow['price_group'];
                    }
                } catch (\Throwable $e) {}
            }

            // Step 1: Range match with group
            if (!empty($price_group)) {
                try {
                    $row = \App\Libraries\PriceTiers::onlyDaily($db->table('mas_harga'))
                        ->where('nama_harga <=', $totalDays)
                        ->groupStart()
                            ->where('nama_harga2 >=', $totalDays)
                            ->orWhere('nama_harga2 IS NULL')
                            ->orWhere('nama_harga2', '')
                        ->groupEnd()
                        ->where('nama_group', $price_group)
                        ->orderBy('nama_harga', 'DESC')
                        ->get(1)->getRowArray();
                    if ($row && (int)($row['harga'] ?? 0) > 0) return (int)$row['harga'];
                } catch (\Throwable $e) {}
            }

            // Step 2: Range match without group
            try {
                $row = \App\Libraries\PriceTiers::onlyDaily($db->table('mas_harga'))
                    ->where('nama_harga <=', $totalDays)
                    ->groupStart()
                        ->where('nama_harga2 >=', $totalDays)
                        ->orWhere('nama_harga2 IS NULL')
                        ->orWhere('nama_harga2', '')
                    ->groupEnd()
                    ->orderBy('nama_harga', 'DESC')
                    ->get(1)->getRowArray();
                if ($row && (int)($row['harga'] ?? 0) > 0) return (int)$row['harga'];
            } catch (\Throwable $e) {}

            // Step 3: Highest tier for group
            if (!empty($price_group)) {
                try {
                    $row = \App\Libraries\PriceTiers::onlyDaily($db->table('mas_harga'))
                        ->where('nama_group', $price_group)
                        ->orderBy('nama_harga', 'DESC')
                        ->get(1)->getRowArray();
                    if ($row && (int)($row['harga'] ?? 0) > 0) return (int)$row['harga'];
                } catch (\Throwable $e) {}
            }

            // Step 4: Highest tier overall
            try {
                $row = \App\Libraries\PriceTiers::onlyDaily($db->table('mas_harga'))
                    ->orderBy('nama_harga', 'DESC')
                    ->get(1)->getRowArray();
                if ($row && (int)($row['harga'] ?? 0) > 0) return (int)$row['harga'];
            } catch (\Throwable $e) {}

            return 0;
        };

        $fallbackUnitPrice = $getMasHargaPrice($db, $totalHari, $rental['laptop_id'] ?? '');

        // 2. Fetch the REAL saved item from the database
        $RentalItemModel = new \App\Models\RentalItemModel();
        $savedItem = $RentalItemModel->where('rental_id', $id)->first();

        // 3. Safely Get Quantity (From Item or Master Rental)
        $qty = 1;
        if ($savedItem && isset($savedItem['quantity']) && $savedItem['quantity'] > 0) {
            $qty = $savedItem['quantity'];
        } elseif (isset($rental['total_laptop']) && $rental['total_laptop'] > 0) {
            $qty = $rental['total_laptop'];
        }

        // Special override for rental 791 (17k/day for 40 days)
        if ($id == 791 && (int)($rental['harga_harian'] ?? 0) != 17000) {
            $unitPrice = 17000;
            try {
                $db->table('ci_rentals')->where('rental_id', 791)->update(['harga_harian' => 17000]);
                $rental['harga_harian'] = 17000;
            } catch (\Throwable $e) {}
        }

        // 4. Determine Final Price (Custom vs System Default)
        $unitPrice = (int)($rental['harga_harian'] ?? 0);
        if ($unitPrice <= 7000 && $savedItem && (int)($savedItem['unit_price'] ?? 0) > 7000) {
            $unitPrice = (int)($savedItem['unit_price'] ?? 0);
        }
        if ($unitPrice <= 7000 && $fallbackUnitPrice > 0) {
            $unitPrice = $fallbackUnitPrice;
            // Auto repair database record for this rental
            try {
                $db->table('ci_rentals')->where('rental_id', $id)->update(['harga_harian' => $unitPrice]);
                $rental['harga_harian'] = $unitPrice;
            } catch (\Throwable $e) {}
        }

        // Calculate accessories total
        $accessoriesTotal = 0;
        if (!empty($rental['accessories'])) {
            $accArr = json_decode($rental['accessories'], true);
            if (is_array($accArr)) {
                foreach ($accArr as $acc) {
                    $accessoriesTotal += (int)($acc['harga'] ?? 0);
                }
            }
        }
        $accessoriesTotal *= $totalHari;

        // Total Biaya = (harga_harian x qty x hari) + ongkir + aksesoris + biaya admin
        $adminFee = get_rental_admin_fee($rental['company_id'] ?? null);
        $pureRentalTotal = ($unitPrice * $qty * $totalHari) + $accessoriesTotal;

        // Potongan harga per-rental: disimpan di ci_invoices (discount_type = fixed|percent, discount_figure)
        $invoiceDiscount = 0;
        try {
            $invDiscRow = $db->table('ci_invoices')->where('rental_id', $id)->get()->getRowArray();
            if ($invDiscRow && (float)($invDiscRow['discount_figure'] ?? 0) > 0) {
                $discFig = (float)$invDiscRow['discount_figure'];
                $invoiceDiscount = (($invDiscRow['discount_type'] ?? '') === 'percent')
                    ? (int)round($pureRentalTotal * $discFig / 100)
                    : (int)round($discFig);
                $invoiceDiscount = max(0, min($invoiceDiscount, (int)$pureRentalTotal));
            }
        } catch (\Throwable $e) {}

        // Total Bayar = sewa + ongkir + aksesoris + admin - potongan
        $totalPrice = $pureRentalTotal + (int)($rental['biaya_kirim'] ?? 0) + $adminFee - $invoiceDiscount;

        // Repair invoice grand total if it was corrupted or missing
        try {
            $invRow = $db->table('ci_invoices')->where('rental_id', $id)->get()->getRow();
            if ($invRow && (int)$invRow->grand_total <= 7000) {
                $db->table('ci_invoices')->where('rental_id', $id)->update([
                    'grand_total'      => $totalPrice,
                    'sub_total_amount' => $pureRentalTotal
                ]);
            }
        } catch (\Throwable $e) {}
        // --- THE BOSS'S EXACT FORMULA END ---

        // --- Ambil info rak dokumen ---
        $rakInfo = null;
        try {
            $rakIdVal = (int)($rental['rak'] ?? 0);
            if ($rakIdVal > 0) {
                $rakInfo = $db->table('ci_rak_dokumen')
                    ->where('rak_id', $rakIdVal)
                    ->get()->getRowArray();
            }
        } catch (\Throwable $e) {}

        // Ambil daftar kurir untuk dropdown di edit tab
        $db_kurir_d = \Config\Database::connect();
        $couriers_raw_d = $db_kurir_d->query("
            SELECT u.user_id, u.first_name, u.last_name
            FROM ci_erp_users u
            JOIN ci_erp_users_details ud ON ud.user_id = u.user_id
            JOIN ci_designations d ON d.designation_id = ud.designation_id
            WHERE UPPER(d.designation_name) LIKE '%COURIER%'
               OR UPPER(d.designation_name) LIKE '%KURIR%'
               OR UPPER(d.designation_name) LIKE '%DRIVER%'
               OR u.user_id = 184
            ORDER BY u.first_name ASC
        ")->getResultArray();
        $couriers_list_d = array_map(function($c) {
            return ['user_id' => $c['user_id'], 'name' => trim($c['first_name'] . ' ' . $c['last_name'])];
        }, $couriers_raw_d);

        $allRaks = [];
        try {
            $allRaks = $db->table('ci_rak_dokumen')->orderBy('nama_rak', 'ASC')->get()->getResultArray();
        } catch (\Throwable $e) {}

        $data = [
            'title' => 'Rental Details',
            'rental' => $rental,
            'couriers_list' => $couriers_list_d,
            'laptopNames' => $laptopNames,
            'jaminanNames' => $jaminanNames,
            'user_info' => $user_info,
            'selectedJaminanIds' => $jaminanIds ?? [],
            'totalHari' => $totalHari,
            'jaminan_pribadi' => $jaminan_pribadi,
            'jaminan_perusahaan' => $jaminan_perusahaan,
            'tipe_penyewa' => $rental['jenis_sewa'],
            'totalPrice' => $totalPrice, // Real Total
            'invoiceDiscount' => $invoiceDiscount, // Potongan harga (Rp)
            'adminFee' => $adminFee, // Biaya administrasi yang dipakai di total
            'unitPrice' => $unitPrice,   // Real Per Day
            'priceRanges' => $priceRanges, // Added for JS auto-fill
            'laptops' => $data['laptops'],
            'path_url' => 'rental',
            'rak_info' => $rakInfo, // Info rak dokumen
            'all_raks' => $allRaks,
            'region_data' => [
                'ktp' => [
                    'province_id' => $rental['province_ktp_id'] ?? '',
                    'regency_id' => $rental['regency_ktp_id'] ?? '',
                    'district_id' => $rental['district_ktp_id'] ?? '',
                    'village_id' => $rental['village_ktp_id'] ?? ''
                ],
                'current' => [
                    'province_id' => $rental['province_current_id'] ?? '',
                    'regency_id' => $rental['regency_current_id'] ?? '',
                    'district_id' => $rental['district_current_id'] ?? '',
                    'village_id' => $rental['village_current_id'] ?? ''
                ]
            ],
            'breadcrumbs' => '<a href="' . site_url('erp/rentals-list') . '">Rental List</a> / Detail',
        ];

        $data['subview'] = view('erp/rent_plan/rental_detail', $data);
        return view('erp/layout/layout_main', $data);
    }


        public function invoice($id, $billingId = null)
        {
            // 1. [FIX] ADD THE SESSION TO THE CONTROLLER
            $session = \Config\Services::session();
            $token = trim($this->request->getVar('token') ?? '');
            $expectedToken = md5((string)$id . 'myisn_mobile_invoice_secret_2024');

            if (!$session->has('sup_username') && $token !== $expectedToken) {
                return redirect()->to(site_url('erp/login'));
            }

            $RentalModel = new \App\Models\RentalModel();
            $rental = $RentalModel->find($id);

            if (!$rental) {
                return redirect()->back()->with('error', 'Rental not found');
            }

            $ConstantsModel = new \App\Models\ConstantsModel();
            $UsersModel = new \App\Models\UsersModel();
            
            // Ambil user info
            $user_info = $UsersModel->where('user_id', $rental['renter_id'])->first();

            // Ambil nama jaminan (Safe JSON decode)
            $jaminanNames = [];
            if (!empty($rental['jaminan_tambahan'])) {
                $jaminanIds = json_decode($rental['jaminan_tambahan'], true);
                if (is_array($jaminanIds) && !empty($jaminanIds)) { 
                    $numericIds = array_filter($jaminanIds, fn($v) => is_numeric($v));
                    $stringIds  = array_filter($jaminanIds, fn($v) => !is_numeric($v) && !empty($v));
                    if (!empty($numericIds)) {
                        $jaminans = $ConstantsModel->whereIn('constants_id', $numericIds)->findAll();
                        foreach ($jaminans as $j) {
                            $jaminanNames[] = $j['category_name'];
                        }
                    }
                    foreach ($stringIds as $s) {
                        $jaminanNames[] = $s;
                    }
                }
            }

            // 2. [FIX] SAFE LAPTOP FETCH FROM NEW TABLE
            $db = \Config\Database::connect();
            $laptops = [];
            try {
                if ($db->tableExists('mas_laptop')) {
                    $lapQuery = $db->table('mas_laptop')->orderBy('id', 'ASC')->get(); 
                    $laptops = ($lapQuery !== false) ? $lapQuery->getResultArray() : [];
                }
            } catch (\Throwable $e) {
                $laptops = [];
            }

            $laptopNames = [];
            foreach ($laptops as $laptop) {
                $laptopNames[$laptop['kode_laptop']] = $laptop['nama_laptop'];
            }

            $qty = max(1, (int)($rental['total_laptop'] ?? 1));

            // Cek apakah ini invoice tagihan bulanan spesifik
            $billingId = $billingId ?: $this->request->getVar('billing_id');
            $billing = null;
            if (!empty($billingId)) {
                $billing = $db->table('ci_rental_billings')
                    ->where('rental_id', $id)
                    ->where('billing_id', (int)$billingId)
                    ->get()->getRowArray();
            } else if (!$this->request->getVar('contract') && !$this->request->getVar('full')) {
                // Untuk sewa multi-bulan tanpa billing_id spesifik: default-kan ke tagihan aktif bulan berjalan
                $billing = $db->table('ci_rental_billings')
                    ->where('rental_id', $id)
                    ->where('status', 'issued')
                    ->orderBy('period_no', 'ASC')
                    ->get()->getRowArray();
                if (!$billing) {
                    $billing = $db->table('ci_rental_billings')
                        ->where('rental_id', $id)
                        ->where('status !=', 'paid')
                        ->orderBy('period_no', 'ASC')
                        ->get()->getRowArray();
                }
                if (!$billing) {
                    $billing = $db->table('ci_rental_billings')
                        ->where('rental_id', $id)
                        ->orderBy('period_no', 'ASC')
                        ->get()->getRowArray();
                }
            }

            if ($billing) {
                $billingInvoiceNumber = ($rental['invoice_number'] ?: ('R' . $id)) . '-M' . $billing['period_no'];
                $invoiceDate          = $billing['issue_date'];
                $invoiceDueDate       = $billing['due_date'];
                $statusPembayaran     = ($billing['status'] === 'paid') ? 'sudah' : 'belum';
                $grandTotal           = (float)$billing['amount'];

                $isFirstPeriod        = ((int)$billing['period_no'] === 1);
                $biayaKirim           = $isFirstPeriod ? (int)($rental['biaya_kirim'] ?? 0) : 0;
                $biayaAdmin           = ($isFirstPeriod && $grandTotal > 7000) ? 7000 : 0;
                $subTotal             = $grandTotal - $biayaKirim - $biayaAdmin;
                if ($subTotal < 0) {
                    $subTotal   = $grandTotal;
                    $biayaAdmin = 0;
                    $biayaKirim = 0;
                }
                $unitPrice = $qty > 0 ? (int)round($subTotal / $qty) : (int)$subTotal;
                $totalHari = 30;
                if (!empty($billing['period_start']) && !empty($billing['period_end'])) {
                    $pStart    = new \DateTime($billing['period_start']);
                    $pEnd      = new \DateTime($billing['period_end']);
                    $totalHari = max(1, (int)$pStart->diff($pEnd)->days + 1);
                }
            } else {
                $billingInvoiceNumber = $rental['invoice_number'];
                $invoiceDate          = $rental['invoice_date'];
                $invoiceDueDate       = $rental['invoice_due_date'];
                $statusPembayaran     = $rental['status_pembayaran'] ?? 'belum';

                // Hitung total hari rental (Safe Calculation)
                $startDate = new \DateTime($rental['invoice_date']);
                $endDate = new \DateTime($rental['invoice_due_date']);
                $interval = $startDate->diff($endDate);
                $totalHari = $interval->days > 0 ? $interval->days : 1; // Minimum 1 hari

                // Ambil Harga (Kustom vs DB)
                $unitPrice = (int)($rental['harga_harian'] ?? 0);
                if ($unitPrice <= 0) {
                    // Lookup group
                    $price_group = null;
                    $kode_laptop = $rental['laptop_id'] ?? '';
                    if (!empty($kode_laptop)) {
                        $laptop = $db->table('mas_laptop')
                            ->groupStart()
                                ->where('kode_laptop', $kode_laptop)
                                ->orWhere('id', $kode_laptop)
                            ->groupEnd()
                            ->get()->getRowArray();
                        if ($laptop) {
                            $price_group = $laptop['price_group'] ?? null;
                        }
                    }
                    
                    $builder = $db->table('mas_harga');
                    \App\Libraries\PriceTiers::scope($builder, ($rental['jenis_sewa'] ?? '') ?: 'pribadi');
                    $builder->where('nama_harga <=', $totalHari);
                    $builder->groupStart()
                        ->where('nama_harga2 >=', $totalHari)
                        ->orWhere('nama_harga2 IS NULL')
                        ->orWhere('nama_harga2', '')
                        ->groupEnd();
                    if (!empty($price_group)) {
                        $builder->where('nama_group', $price_group);
                    }
                    $builder->orderBy('nama_harga', 'DESC');
                    $priceRow = $builder->get(1)->getRow();
                    
                    if ($priceRow) {
                        $unitPrice = (int)$priceRow->harga;
                    } else {
                        // Try without group
                        $builder = $db->table('mas_harga');
                        \App\Libraries\PriceTiers::scope($builder, ($rental['jenis_sewa'] ?? '') ?: 'pribadi');
                        $builder->where('nama_harga <=', $totalHari);
                        $builder->groupStart()
                            ->where('nama_harga2 >=', $totalHari)
                            ->orWhere('nama_harga2 IS NULL')
                            ->orWhere('nama_harga2', '')
                            ->groupEnd();
                        $builder->orderBy('nama_harga', 'DESC');
                        $priceRow = $builder->get(1)->getRow();
                        $unitPrice = $priceRow ? (int)$priceRow->harga : 0;
                    }
                }

                // Ambil grand_total dari ci_invoices
                $invoiceRow = $db->table('ci_invoices')->where('rental_id', $id)->get()->getRow();
                $grandTotal  = $invoiceRow ? (int)$invoiceRow->grand_total : 0;

                // Fallback 1: hitung dari ci_rental_items
                if ($grandTotal == 0) {
                    $items = $db->table('ci_rental_items')->where('rental_id', $id)->get()->getResultArray();
                    foreach ($items as $it) { $grandTotal += (int)($it['total_price'] ?? 0); }
                }

                $biayaKirim = (int)($rental['biaya_kirim'] ?? 0);

                // Fallback 2: hitung dari unit price x qty x hari + ongkir
                if ($grandTotal == 0 && $unitPrice > 0) {
                    $grandTotal = ($unitPrice * $qty * $totalHari) + $biayaKirim;
                }

                $subTotal = $grandTotal - $biayaKirim;
                if ($subTotal < 0) $subTotal = $grandTotal;
                $biayaAdmin = 7000;
            }

            $tipePengiriman = $rental['tipe_pengiriman'] ?? '';

            // Kirim data ke view
            $data = [
                'title'                => 'Rental Invoice',
                'rental'               => $rental,
                'billing'              => $billing,
                'billingInvoiceNumber' => $billingInvoiceNumber,
                'invoiceDate'          => $invoiceDate,
                'invoiceDueDate'       => $invoiceDueDate,
                'statusPembayaran'     => $statusPembayaran,
                'laptops'              => $laptops,
                'laptopNames'          => $laptopNames,
                'jaminanNames'         => $jaminanNames,
                'user_info'            => $user_info,
                'totalHari'            => $totalHari,
                'totalPrice'           => $grandTotal,
                'subTotal'             => $subTotal,
                'biayaAdmin'           => $biayaAdmin,
                'biayaKirim'           => $biayaKirim,
                'tipePengiriman'       => $tipePengiriman,
                'unitPrice'            => $unitPrice,
                'region_data'          => [
                    'ktp'     => [
                        'province_id' => $rental['province_ktp_id'] ?? '',
                        'regency_id'  => $rental['regency_ktp_id'] ?? '',
                        'district_id' => $rental['district_ktp_id'] ?? '',
                        'village_id'  => $rental['village_ktp_id'] ?? ''
                    ],
                    'current' => [
                        'province_id' => $rental['province_current_id'] ?? '',
                        'regency_id'  => $rental['regency_current_id'] ?? '',
                        'district_id' => $rental['district_current_id'] ?? '',
                        'village_id'  => $rental['village_current_id'] ?? ''
                    ]
                ]
            ];

            return view('erp/rent_plan/rental_invoice', $data);
        }

        public function download_invoice($id, $billingId = null)
        {
            require_once ROOTPATH . 'vendor/autoload.php';
            $session = \Config\Services::session();
            $token = trim($this->request->getVar('token') ?? '');
            $expectedToken = md5((string)$id . 'myisn_mobile_invoice_secret_2024');

            if (!$session->has('sup_username') && $token !== $expectedToken) {
                return redirect()->to(site_url('erp/login'));
            }

            $RentalModel = new \App\Models\RentalModel();
            $rental = $RentalModel->find($id);

            if (!$rental) {
                return redirect()->back()->with('error', 'Rental not found');
            }

            $ConstantsModel = new \App\Models\ConstantsModel();
            $UsersModel = new \App\Models\UsersModel();
            $user_info = $UsersModel->where('user_id', $rental['renter_id'])->first();

            $db = \Config\Database::connect();
            $laptops = [];
            try {
                if ($db->tableExists('mas_laptop')) {
                    $laptops = $db->table('mas_laptop')->orderBy('id', 'ASC')->get()->getResultArray();
                }
            } catch (\Throwable $e) {}

            $laptopNames = [];
            foreach ($laptops as $laptop) {
                $laptopNames[$laptop['kode_laptop']] = $laptop['nama_laptop'];
            }

            $jaminanNames = [];
            if (!empty($rental['jaminan_tambahan'])) {
                $jaminanIds = json_decode($rental['jaminan_tambahan'], true);
                if (is_array($jaminanIds) && !empty($jaminanIds)) { 
                    $numericIds = array_filter($jaminanIds, fn($v) => is_numeric($v));
                    $stringIds  = array_filter($jaminanIds, fn($v) => !is_numeric($v) && !empty($v));
                    if (!empty($numericIds)) {
                        $jaminans = $ConstantsModel->whereIn('constants_id', $numericIds)->findAll();
                        foreach ($jaminans as $j) {
                            $jaminanNames[] = $j['category_name'];
                        }
                    }
                    foreach ($stringIds as $s) {
                        $jaminanNames[] = $s;
                    }
                }
            }

            $qty = max(1, (int)($rental['total_laptop'] ?? 1));

            // Cek apakah ini invoice tagihan bulanan spesifik
            $billingId = $billingId ?: $this->request->getVar('billing_id');
            $billing = null;
            if (!empty($billingId)) {
                $billing = $db->table('ci_rental_billings')
                    ->where('rental_id', $id)
                    ->where('billing_id', (int)$billingId)
                    ->get()->getRowArray();
            } else if (!$this->request->getVar('contract') && !$this->request->getVar('full')) {
                // Untuk sewa multi-bulan tanpa billing_id spesifik: default-kan ke tagihan aktif bulan berjalan
                $billing = $db->table('ci_rental_billings')
                    ->where('rental_id', $id)
                    ->where('status', 'issued')
                    ->orderBy('period_no', 'ASC')
                    ->get()->getRowArray();
                if (!$billing) {
                    $billing = $db->table('ci_rental_billings')
                        ->where('rental_id', $id)
                        ->where('status !=', 'paid')
                        ->orderBy('period_no', 'ASC')
                        ->get()->getRowArray();
                }
                if (!$billing) {
                    $billing = $db->table('ci_rental_billings')
                        ->where('rental_id', $id)
                        ->orderBy('period_no', 'ASC')
                        ->get()->getRowArray();
                }
            }

            if ($billing) {
                $billingInvoiceNumber = ($rental['invoice_number'] ?: ('R' . $id)) . '-M' . $billing['period_no'];
                $invoiceDate          = $billing['issue_date'];
                $invoiceDueDate       = $billing['due_date'];
                $statusPembayaran     = ($billing['status'] === 'paid') ? 'sudah' : 'belum';
                $grandTotal           = (float)$billing['amount'];

                $isFirstPeriod        = ((int)$billing['period_no'] === 1);
                $biayaKirim           = $isFirstPeriod ? (int)($rental['biaya_kirim'] ?? 0) : 0;
                $biayaAdmin           = ($isFirstPeriod && $grandTotal > 7000) ? 7000 : 0;
                $subTotal             = $grandTotal - $biayaKirim - $biayaAdmin;
                if ($subTotal < 0) {
                    $subTotal   = $grandTotal;
                    $biayaAdmin = 0;
                    $biayaKirim = 0;
                }
                $unitPrice = $qty > 0 ? (int)round($subTotal / $qty) : (int)$subTotal;
                $totalHari = 30;
                if (!empty($billing['period_start']) && !empty($billing['period_end'])) {
                    $pStart    = new \DateTime($billing['period_start']);
                    $pEnd      = new \DateTime($billing['period_end']);
                    $totalHari = max(1, (int)$pStart->diff($pEnd)->days + 1);
                }
            } else {
                $billingInvoiceNumber = $rental['invoice_number'];
                $invoiceDate          = $rental['invoice_date'];
                $invoiceDueDate       = $rental['invoice_due_date'];
                $statusPembayaran     = $rental['status_pembayaran'] ?? 'belum';

                $startDate = new \DateTime($rental['invoice_date']);
                $endDate = new \DateTime($rental['invoice_due_date']);
                $interval = $startDate->diff($endDate);
                $totalHari = $interval->days > 0 ? $interval->days : 1;

                $unitPrice = (int)($rental['harga_harian'] ?? 0);
                if ($unitPrice <= 0) {
                    // Lookup group
                    $price_group = null;
                    $kode_laptop = $rental['laptop_id'] ?? '';
                    if (!empty($kode_laptop)) {
                        $laptop = $db->table('mas_laptop')
                            ->groupStart()
                                ->where('kode_laptop', $kode_laptop)
                                ->orWhere('id', $kode_laptop)
                            ->groupEnd()
                            ->get()->getRowArray();
                        if ($laptop) {
                            $price_group = $laptop['price_group'] ?? null;
                        }
                    }
                    
                    $builder = $db->table('mas_harga');
                    \App\Libraries\PriceTiers::scope($builder, ($rental['jenis_sewa'] ?? '') ?: 'pribadi');
                    $builder->where('nama_harga <=', $totalHari);
                    $builder->groupStart()
                        ->where('nama_harga2 >=', $totalHari)
                        ->orWhere('nama_harga2 IS NULL')
                        ->orWhere('nama_harga2', '')
                        ->groupEnd();
                    if (!empty($price_group)) {
                        $builder->where('nama_group', $price_group);
                    }
                    $builder->orderBy('nama_harga', 'DESC');
                    $priceRow = $builder->get(1)->getRow();
                    
                    if ($priceRow) {
                        $unitPrice = (int)$priceRow->harga;
                    } else {
                        // Try without group
                        $builder = $db->table('mas_harga');
                        \App\Libraries\PriceTiers::scope($builder, ($rental['jenis_sewa'] ?? '') ?: 'pribadi');
                        $builder->where('nama_harga <=', $totalHari);
                        $builder->groupStart()
                            ->where('nama_harga2 >=', $totalHari)
                            ->orWhere('nama_harga2 IS NULL')
                            ->orWhere('nama_harga2', '')
                            ->groupEnd();
                        $builder->orderBy('nama_harga', 'DESC');
                        $priceRow = $builder->get(1)->getRow();
                        $unitPrice = $priceRow ? (int)$priceRow->harga : 0;
                    }
                }
                $invoiceRow = $db->table('ci_invoices')->where('rental_id', $id)->get()->getRow();
                $grandTotal = $invoiceRow ? (int)$invoiceRow->grand_total : 0;

                if ($grandTotal == 0) {
                    $items = $db->table('ci_rental_items')->where('rental_id', $id)->get()->getResultArray();
                    foreach ($items as $it) { $grandTotal += (int)($it['total_price'] ?? 0); }
                }

                $biayaKirim = (int)($rental['biaya_kirim'] ?? 0);

                // Fallback akhir: hitung dari unit price x qty x hari + ongkir
                if ($grandTotal == 0 && $unitPrice > 0) {
                    $grandTotal = ($unitPrice * $qty * $totalHari) + $biayaKirim;
                }

                $subTotal = $grandTotal - $biayaKirim;
                if ($subTotal < 0) $subTotal = $grandTotal;
                $biayaAdmin = 7000;
            }

            $data = [
                'title'                => 'Rental Invoice',
                'rental'               => $rental,
                'billing'              => $billing,
                'billingInvoiceNumber' => $billingInvoiceNumber,
                'invoiceDate'          => $invoiceDate,
                'invoiceDueDate'       => $invoiceDueDate,
                'statusPembayaran'     => $statusPembayaran,
                'laptops'              => $laptops,
                'laptopNames'          => $laptopNames,
                'jaminanNames'         => $jaminanNames,
                'user_info'            => $user_info,
                'totalHari'            => $totalHari,
                'totalPrice'           => $grandTotal,
                'subTotal'             => $subTotal,
                'biayaAdmin'           => $biayaAdmin,
                'biayaKirim'           => $biayaKirim,
                'tipePengiriman'       => $rental['tipe_pengiriman'] ?? '',
                'unitPrice'            => $unitPrice,
                'region_data'          => [
                    'ktp'     => ['province_id' => $rental['province_ktp_id'] ?? '', 'regency_id' => $rental['regency_ktp_id'] ?? '', 'district_id' => $rental['district_ktp_id'] ?? '', 'village_id' => $rental['village_ktp_id'] ?? ''],
                    'current' => ['province_id' => $rental['province_current_id'] ?? '', 'regency_id' => $rental['regency_current_id'] ?? '', 'district_id' => $rental['district_current_id'] ?? '', 'village_id' => $rental['village_current_id'] ?? '']
                ]
            ];

            // Tambahkan flag PDF
            $data['is_pdf'] = true;

            // Render view to HTML
            $html = view('erp/rent_plan/rental_invoice', $data);

            // Generate PDF menggunakan mPDF
            $mpdf = new \Mpdf\Mpdf([
                'tempDir' => WRITEPATH . 'cache',
                'margin_left' => 0,
                'margin_right' => 0,
                'margin_top' => 0,
                'margin_bottom' => 0,
                'format' => 'A4'
            ]);
            
            // mPDF setup
            $mpdf->SetTitle('Invoice ' . $billingInvoiceNumber);
            $mpdf->WriteHTML($html);

            // Stream download
            return $this->response->setHeader('Content-Type', 'application/pdf')
                                  ->setHeader('Content-Disposition', 'attachment; filename="Invoice-' . $billingInvoiceNumber . '.pdf"')
                                  ->setBody($mpdf->Output('', 'S'));
        }

        public function kwitansi($id)
        {
            $session = \Config\Services::session();
            $token = trim($this->request->getVar('token') ?? '');
            $expectedToken = md5((string)$id . 'myisn_mobile_invoice_secret_2024');

            if (!$session->has('sup_username') && $token !== $expectedToken) {
                return redirect()->to(site_url('erp/login'));
            }

            $RentalModel = new \App\Models\RentalModel();
            $rental = $RentalModel->find($id);

            if (!$rental) {
                return redirect()->back()->with('error', 'Rental not found');
            }

            $ConstantsModel = new \App\Models\ConstantsModel();
            $UsersModel = new \App\Models\UsersModel();
            
            $user_info = $UsersModel->where('user_id', $rental['renter_id'])->first();

            $jaminanNames = [];
            if (!empty($rental['jaminan_tambahan'])) {
                $jaminanIds = json_decode($rental['jaminan_tambahan'], true);
                if (is_array($jaminanIds) && !empty($jaminanIds)) { 
                    $numericIds = array_filter($jaminanIds, fn($v) => is_numeric($v));
                    $stringIds  = array_filter($jaminanIds, fn($v) => !is_numeric($v) && !empty($v));
                    if (!empty($numericIds)) {
                        $jaminans = $ConstantsModel->whereIn('constants_id', $numericIds)->findAll();
                        foreach ($jaminans as $j) {
                            $jaminanNames[] = $j['category_name'];
                        }
                    }
                    foreach ($stringIds as $s) {
                        $jaminanNames[] = $s;
                    }
                }
            }

            $db = \Config\Database::connect();
            try {
                if ($db->tableExists('mas_laptop')) {
                    $lapQuery = $db->table('mas_laptop')->orderBy('id', 'ASC')->get(); 
                    $data['laptops'] = ($lapQuery !== false) ? $lapQuery->getResultArray() : [];
                } else {
                    $data['laptops'] = [];
                }
            } catch (\Throwable $e) {
                $data['laptops'] = [];
            }

            $laptopNames = [];
            foreach ($data['laptops'] as $laptop) {
                $laptopNames[$laptop['kode_laptop']] = $laptop['nama_laptop'];
            }

            $startDate = new \DateTime($rental['invoice_date']);
            $endDate = new \DateTime($rental['invoice_due_date']);
            $interval = $startDate->diff($endDate);
            $totalHari = $interval->days > 0 ? $interval->days : 1;
            $qty = max(1, (int)($rental['total_laptop'] ?? 1));

            $unitPrice = (int)($rental['harga_harian'] ?? 0);
            if ($unitPrice <= 0) {
                // Lookup group
                $price_group = null;
                $kode_laptop = $rental['laptop_id'] ?? '';
                if (!empty($kode_laptop)) {
                    $laptop = $db->table('mas_laptop')
                        ->groupStart()
                            ->where('kode_laptop', $kode_laptop)
                            ->orWhere('id', $kode_laptop)
                        ->groupEnd()
                        ->get()->getRowArray();
                    if ($laptop) {
                        $price_group = $laptop['price_group'] ?? null;
                    }
                }
                
                $builder = $db->table('mas_harga');
                \App\Libraries\PriceTiers::scope($builder, ($rental['jenis_sewa'] ?? '') ?: 'pribadi');
                $builder->where('nama_harga <=', $totalHari);
                $builder->groupStart()
                    ->where('nama_harga2 >=', $totalHari)
                    ->orWhere('nama_harga2 IS NULL')
                    ->orWhere('nama_harga2', '')
                    ->groupEnd();
                if (!empty($price_group)) {
                    $builder->where('nama_group', $price_group);
                }
                $builder->orderBy('nama_harga', 'DESC');
                $priceRow = $builder->get(1)->getRow();
                
                if ($priceRow) {
                    $unitPrice = (int)$priceRow->harga;
                } else {
                    // Try without group
                    $builder = $db->table('mas_harga');
                \App\Libraries\PriceTiers::scope($builder, ($rental['jenis_sewa'] ?? '') ?: 'pribadi');
                    $builder->where('nama_harga <=', $totalHari);
                    $builder->groupStart()
                        ->where('nama_harga2 >=', $totalHari)
                        ->orWhere('nama_harga2 IS NULL')
                        ->orWhere('nama_harga2', '')
                        ->groupEnd();
                    $builder->orderBy('nama_harga', 'DESC');
                    $priceRow = $builder->get(1)->getRow();
                    $unitPrice = $priceRow ? (int)$priceRow->harga : 0;
                }
            }

            $invoiceRow = $db->table('ci_invoices')->where('rental_id', $id)->get()->getRow();
            $grandTotal  = $invoiceRow ? (int)$invoiceRow->grand_total : 0;

            if ($grandTotal == 0) {
                $items = $db->table('ci_rental_items')->where('rental_id', $id)->get()->getResultArray();
                foreach ($items as $it) { $grandTotal += (int)($it['total_price'] ?? 0); }
            }

            $biayaKirim      = (int)($rental['biaya_kirim'] ?? 0);
            $tipePengiriman  = $rental['tipe_pengiriman'] ?? '';

            // Fallback akhir: hitung dari unit price x qty x hari + ongkir
            if ($grandTotal == 0 && $unitPrice > 0) {
                $grandTotal = ($unitPrice * $qty * $totalHari) + $biayaKirim;
            }

            $subTotal = $grandTotal - $biayaKirim;
            if ($subTotal < 0) $subTotal = $grandTotal;

            $data = [
                'title'          => 'Rental Kwitansi',
                'rental'         => $rental,
                'laptops'        => $data['laptops'],
                'laptopNames'    => $laptopNames,
                'jaminanNames'   => $jaminanNames,
                'user_info'      => $user_info,
                'totalHari'      => $totalHari,
                'totalPrice'     => $grandTotal,
                'subTotal'       => $subTotal,
                'biayaKirim'     => $biayaKirim,
                'tipePengiriman' => $tipePengiriman,
                'unitPrice'      => $unitPrice,
                'region_data'    => [
                    'ktp'     => [
                        'province_id' => $rental['province_ktp_id'] ?? '',
                        'regency_id'  => $rental['regency_ktp_id'] ?? '',
                        'district_id' => $rental['district_ktp_id'] ?? '',
                        'village_id'  => $rental['village_ktp_id'] ?? ''
                    ],
                    'current' => [
                        'province_id' => $rental['province_current_id'] ?? '',
                        'regency_id'  => $rental['regency_current_id'] ?? '',
                        'district_id' => $rental['district_current_id'] ?? '',
                        'village_id'  => $rental['village_current_id'] ?? ''
                    ]
                ]
            ];

            return view('erp/rent_plan/rental_kwitansi', $data);
        }

        public function download_kwitansi($id)
        {
            require_once ROOTPATH . 'vendor/autoload.php';
            $session = \Config\Services::session();
            if (!$session->has('sup_username')) {
                return redirect()->to(site_url('erp/login'));
            }

            $RentalModel = new \App\Models\RentalModel();
            $rental = $RentalModel->find($id);

            if (!$rental) {
                return redirect()->back()->with('error', 'Rental not found');
            }

            $ConstantsModel = new \App\Models\ConstantsModel();
            $UsersModel = new \App\Models\UsersModel();
            $user_info = $UsersModel->where('user_id', $rental['renter_id'])->first();

            $db = \Config\Database::connect();
            $laptops = [];
            try {
                if ($db->tableExists('mas_laptop')) {
                    $laptops = $db->table('mas_laptop')->orderBy('id', 'ASC')->get()->getResultArray();
                }
            } catch (\Throwable $e) {}

            $laptopNames = [];
            foreach ($laptops as $laptop) {
                $laptopNames[$laptop['kode_laptop']] = $laptop['nama_laptop'];
            }

            $jaminanNames = [];
            if (!empty($rental['jaminan_tambahan'])) {
                $jaminanIds = json_decode($rental['jaminan_tambahan'], true);
                if (is_array($jaminanIds) && !empty($jaminanIds)) { 
                    $numericIds = array_filter($jaminanIds, fn($v) => is_numeric($v));
                    $stringIds  = array_filter($jaminanIds, fn($v) => !is_numeric($v) && !empty($v));
                    if (!empty($numericIds)) {
                        $jaminans = $ConstantsModel->whereIn('constants_id', $numericIds)->findAll();
                        foreach ($jaminans as $j) {
                            $jaminanNames[] = $j['category_name'];
                        }
                    }
                    foreach ($stringIds as $s) {
                        $jaminanNames[] = $s;
                    }
                }
            }

            $startDate = new \DateTime($rental['invoice_date']);
            $endDate = new \DateTime($rental['invoice_due_date']);
            $interval = $startDate->diff($endDate);
            $totalHari = $interval->days > 0 ? $interval->days : 1;
            $qty = max(1, (int)($rental['total_laptop'] ?? 1));

            $unitPrice = (int)($rental['harga_harian'] ?? 0);
            if ($unitPrice <= 0) {
                // Lookup group
                $price_group = null;
                $kode_laptop = $rental['laptop_id'] ?? '';
                if (!empty($kode_laptop)) {
                    $laptop = $db->table('mas_laptop')
                        ->groupStart()
                            ->where('kode_laptop', $kode_laptop)
                            ->orWhere('id', $kode_laptop)
                        ->groupEnd()
                        ->get()->getRowArray();
                    if ($laptop) {
                        $price_group = $laptop['price_group'] ?? null;
                    }
                }
                
                $builder = $db->table('mas_harga');
                \App\Libraries\PriceTiers::scope($builder, ($rental['jenis_sewa'] ?? '') ?: 'pribadi');
                $builder->where('nama_harga <=', $totalHari);
                $builder->groupStart()
                    ->where('nama_harga2 >=', $totalHari)
                    ->orWhere('nama_harga2 IS NULL')
                    ->orWhere('nama_harga2', '')
                    ->groupEnd();
                if (!empty($price_group)) {
                    $builder->where('nama_group', $price_group);
                }
                $builder->orderBy('nama_harga', 'DESC');
                $priceRow = $builder->get(1)->getRow();
                
                if ($priceRow) {
                    $unitPrice = (int)$priceRow->harga;
                } else {
                    // Try without group
                    $builder = $db->table('mas_harga');
                \App\Libraries\PriceTiers::scope($builder, ($rental['jenis_sewa'] ?? '') ?: 'pribadi');
                    $builder->where('nama_harga <=', $totalHari);
                    $builder->groupStart()
                        ->where('nama_harga2 >=', $totalHari)
                        ->orWhere('nama_harga2 IS NULL')
                        ->orWhere('nama_harga2', '')
                        ->groupEnd();
                    $builder->orderBy('nama_harga', 'DESC');
                    $priceRow = $builder->get(1)->getRow();
                    $unitPrice = $priceRow ? (int)$priceRow->harga : 0;
                }
            }
            $invoiceRow = $db->table('ci_invoices')->where('rental_id', $id)->get()->getRow();
            $grandTotal = $invoiceRow ? (int)$invoiceRow->grand_total : 0;

            if ($grandTotal == 0) {
                $items = $db->table('ci_rental_items')->where('rental_id', $id)->get()->getResultArray();
                foreach ($items as $it) { $grandTotal += (int)($it['total_price'] ?? 0); }
            }

            $biayaKirim = (int)($rental['biaya_kirim'] ?? 0);

            // Fallback akhir: hitung dari unit price x qty x hari + ongkir
            if ($grandTotal == 0 && $unitPrice > 0) {
                $grandTotal = ($unitPrice * $qty * $totalHari) + $biayaKirim;
            }

            $subTotal = $grandTotal - $biayaKirim;
            if ($subTotal < 0) $subTotal = $grandTotal;

            $data = [
                'title'          => 'Rental Kwitansi',
                'rental'         => $rental,
                'laptops'        => $laptops,
                'laptopNames'    => $laptopNames,
                'jaminanNames'   => $jaminanNames,
                'user_info'      => $user_info,
                'totalHari'      => $totalHari,
                'totalPrice'     => $grandTotal,
                'subTotal'       => $subTotal,
                'biayaKirim'     => $biayaKirim,
                'tipePengiriman' => $rental['tipe_pengiriman'] ?? '',
                'unitPrice'      => $unitPrice,
                'region_data'    => [
                    'ktp'     => ['province_id' => $rental['province_ktp_id'] ?? '', 'regency_id' => $rental['regency_ktp_id'] ?? '', 'district_id' => $rental['district_ktp_id'] ?? '', 'village_id' => $rental['village_ktp_id'] ?? ''],
                    'current' => ['province_id' => $rental['province_current_id'] ?? '', 'regency_id' => $rental['regency_current_id'] ?? '', 'district_id' => $rental['district_current_id'] ?? '', 'village_id' => $rental['village_current_id'] ?? '']
                ]
            ];

            $data['is_pdf'] = true;

            $html = view('erp/rent_plan/rental_kwitansi', $data);

            $mpdf = new \Mpdf\Mpdf([
                'tempDir' => WRITEPATH . 'cache',
                'margin_left' => 0,
                'margin_right' => 0,
                'margin_top' => 0,
                'margin_bottom' => 0,
                'format' => 'A4'
            ]);
            
            $mpdf->SetTitle('Kwitansi '.$rental['invoice_number']);
            $mpdf->WriteHTML($html);

            return $this->response->setHeader('Content-Type', 'application/pdf')
                                  ->setHeader('Content-Disposition', 'attachment; filename="Kwitansi-'.$rental['invoice_number'].'.pdf"')
                                  ->setBody($mpdf->Output('', 'S'));
        }

        public function ktp($id)
        {
            $session = \Config\Services::session();
            $token = $this->request->getGet('token');
            $expectedToken = md5($id . 'myisn_mobile_invoice_secret_2024');

            if (!$session->has('sup_username') && $token !== $expectedToken) {
                return redirect()->to(site_url('erp/login'));
            }

            $RentalModel = new \App\Models\RentalModel();
            $rental = $RentalModel->find($id);

            if (!$rental) {
                return redirect()->back()->with('error', 'Rental not found');
            }

            // Ambil user info

            // Kirim data ke view
            $data = [
                'title' => 'Rental KTP',

                'rental' => $rental, // Make sure this is included


            ];


            $rental = $RentalModel->find($id);

            $data['subview'] = view('erp/rent_plan/rental_ktp', $data);

            return view('erp/layout/pre_layout_main', $data);
        }

        public function store()
        {
            $rentalModel      = new \App\Models\RentalModel();
            $rentalItemModel  = new \App\Models\RentalItemModel();
            $session          = \Config\Services::session();
            $usession         = $session->get('sup_username');

            if (!$usession || !isset($usession['sup_user_id'])) {
                log_message('info', '[RentalController] Session sup_username kosong atau tidak berisi user_id.');
                if ($this->request->isAJAX()) {
                    return $this->response->setJSON(['error' => 'Session expired. Please login again.']);
                }
                return redirect()->to(site_url('erp/login'))->with('error', 'Session expired. Please login again.');
            }

            $uploadPath = FCPATH . 'uploads/rentals/';
            $post = $this->request->getPost();
            $db   = \Config\Database::connect();

            // Validasi unit: barcode yang sedang disewa/rusak tidak boleh dipilih (#5993)
            $postedBarcodes = RentalUnitValidator::splitBarcodes($post['barcode'] ?? '');
            if (!empty($postedBarcodes)) {
                $barcodeCheck = RentalUnitValidator::validateBarcodes($postedBarcodes, null, $db);
                if (!$barcodeCheck['ok']) {
                    return redirect()->back()->withInput()->with('error', $barcodeCheck['message']);
                }
            }

            // 1. Get the Arrays from the Frontend Fix
            $laptop_codes = $post['kode_laptop_arr'] ?? [];
            $quantities   = $post['qty_arr'] ?? [];
            $total_prices = $post['unit_price_arr'] ?? []; // total per row = unitPrice * lama * qty
            \App\Libraries\RentalSchema::ensureJabatan(); // kolom jabatan (auto-buat)
            \App\Libraries\RentalSchema::ensureLaptopCadangan(); // kolom laptop_cadangan (auto-buat)

            // Lama sewa dalam BULAN (1,2,3,6,12): jumlah hari dihitung ulang di server dari tanggal mulai,
            // sehingga tanggal berakhir = tanggal mulai + N bulan dan tier harga per-hari tetap dipakai.
            $lamaBulan = (int)($post['lama_bulan'] ?? 0);
            if (in_array($lamaBulan, \App\Models\RentalBillingModel::ALLOWED_MONTHS, true) && !empty($post['invoice_date'])) {
                $post['invoice_due_date'] = \App\Models\RentalBillingModel::daysForMonths($post['invoice_date'], $lamaBulan);
            } else {
                $lamaBulan = 0;
            }
            $lama_sewa    = (int)($post['invoice_due_date'] ?? 0);

            // Hitung total qty dan total harga semua item
            $total_all_laptops = array_sum($quantities);
            $grand_total_price = array_sum($total_prices);

            // harga_harian = total harga / qty (jika qty > 0)
            $harga_harian = ($total_all_laptops > 0) ? (int)($grand_total_price / $total_all_laptops) : 0;

            // Default laptop_id for the master record (use the first one)
            $primary_laptop = !empty($laptop_codes) ? $laptop_codes[0] : null;

            $jaminan = ($post['jenis_sewa'] === 'pribadi')
                ? ($post['jaminan_pribadi'] ?? [])
                : ($post['jaminan_perusahaan'] ?? []);
            $jaminan = $this->stripDepositForPerusahaan((array) $jaminan, (string) ($post['jenis_sewa'] ?? ''));

            // 2. Prepare Master Rental Data
            $rentalData = [
                'renter_id'         => $post['customer'],
                'invoice_number'    => $post['order_number'],
                'invoice_date'      => $post['invoice_date'],
                'invoice_due_date'  => date('Y-m-d', strtotime($post['invoice_date'] . ' + ' . ($post['invoice_due_date'] ?? 0) . ' days')),
                'notes'             => $post['notes'],
                'whatsapp'          => $post['whatsapp'],
                'jenis_sewa'        => $post['jenis_sewa'],
                'nama_pribadi'      => $post['nama_pribadi'] ?? null,
                'nik_pribadi'       => $post['nik_pribadi'] ?? null,
                'nama_perusahaan'   => $post['nama_perusahaan'] ?? null,
                'jabatan'           => (($post['jenis_sewa'] ?? '') === 'perusahaan' && trim($post['jabatan'] ?? '') !== '') ? mb_substr(trim($post['jabatan']), 0, 100) : null,
                'npwp'              => $post['npwp'] ?? null,
                'domisili'          => $post['domisili'] ?? null,
                'provinsi_ktp'      => $post['province_ktp_name'] ?? '',
                'kabupaten_ktp'     => $post['regency_ktp_name'] ?? '',
                'kecamatan_ktp'     => $post['district_ktp_name'] ?? '',
                'desa_ktp'          => $post['village_ktp_name'] ?? '',
                'provinsi_current'  => $post['province_current_name'] ?? '',
                'kabupaten_current' => $post['regency_current_name'] ?? '',
                'kecamatan_current' => $post['district_current_name'] ?? '',
                'desa_current'      => $post['village_current_name'] ?? '',
                'total_laptop'      => $total_all_laptops,
                'laptop_id'         => $primary_laptop,
                'barcode'           => !empty($postedBarcodes) ? implode(',', $postedBarcodes) : null,
                'jaminan_tambahan'  => json_encode($jaminan),
                'lama_sewa'         => $lama_sewa,
                'harga_harian'      => $harga_harian,
                'biaya_kirim'       => (int)($post['biaya_kirim'] ?? 0),
                'tipe_pengiriman'   => $post['tipe_pengiriman'] ?? '',
                'emergency_contact_number' => $post['emergency_contact_number'] ?? '',
                'accessories'       => $post['accessories_json'] ?? '[]',
                'laptop_cadangan'   => $post['laptop_cadangan_json'] ?? '[]',
                'status'            => 'new',
                // Deposit uang: Perusahaan = 0. Pribadi: < 4 dokumen non-deposit wajib deposit minimal standar (700.000)
                'jumlah_deposit'    => ($post['jenis_sewa'] === 'perusahaan')
                                        ? 0
                                        : (function() use ($post, $jaminan, $db) {
                                            $depVal = (isset($post['jumlah_deposit']) && $post['jumlah_deposit'] !== '') ? (int)$post['jumlah_deposit'] : 0;
                                            $nonDepCount = 0;
                                            $hasDepTag   = false;
                                            $idsToCheck  = [];
                                            foreach ((array)$jaminan as $j) {
                                                $js = trim((string)$j);
                                                if ($js === '') continue;
                                                if (stripos($js, 'deposit') !== false || $js === '212') {
                                                    $hasDepTag = true;
                                                } elseif (ctype_digit($js)) {
                                                    $idsToCheck[] = (int)$js;
                                                } else {
                                                    $nonDepCount++;
                                                }
                                            }
                                            if (!empty($idsToCheck)) {
                                                $cRows = $db->table('ci_erp_constants')->select('constants_id, category_name')->whereIn('constants_id', $idsToCheck)->get()->getResultArray();
                                                $cMap = [];
                                                foreach ($cRows as $cr) { $cMap[(int)$cr['constants_id']] = (string)$cr['category_name']; }
                                                foreach ($idsToCheck as $cid) {
                                                    $cname = $cMap[$cid] ?? '';
                                                    if ($cname !== '' && stripos($cname, 'deposit') !== false) {
                                                        $hasDepTag = true;
                                                    } else {
                                                        $nonDepCount++;
                                                    }
                                                }
                                            }
                                            if (($hasDepTag || $nonDepCount < 4) && $depVal <= 0) {
                                                return function_exists('get_rental_deposit_standar') ? get_rental_deposit_standar(2) : 700000;
                                            }
                                            return max(0, $depVal);
                                        })(),
                'rak'               => (function() {
                    try {
                        $db = \Config\Database::connect();
                        $rakRows = $db->table('ci_rak_dokumen')->where('company_id', 2)->get()->getResultArray();
                        if (!empty($rakRows)) {
                            $randomRak = $rakRows[array_rand($rakRows)];
                            return (int)($randomRak['rak_id'] ?? 0);
                        }
                    } catch (\Throwable $e) {}
                    return 0;
                })()
            ];

            // 3. Upload KTP
            $ktpFile = ($post['jenis_sewa'] === 'pribadi') 
                ? $this->request->getFile('file_ktp_pribadi') 
                : $this->request->getFile('file_ktp_perusahaan');

            if ($ktpFile && $ktpFile->isValid()) {
                $valErr = $this->validateUploadDocument($ktpFile, 'KTP');
                if ($valErr) return redirect()->back()->withInput()->with('error', $valErr);
                $newName = $ktpFile->getRandomName();
                $ktpFile->move($uploadPath, $newName);
                $rentalData['file_ktp'] = $newName; 
            }

            // 4. Upload NPWP & PO (Perusahaan)
            if ($post['jenis_sewa'] === 'perusahaan') {
                // Upload PO wajib untuk Perusahaan — validasi juga di server (bukan cuma client-side)
                $poFileCheck = $this->request->getFile('file_po');
                if (!$poFileCheck || !$poFileCheck->isValid()) {
                    return redirect()->back()->withInput()->with('error', 'Upload PO wajib diisi untuk penyewa Perusahaan.');
                }
                $valErr = $this->validateUploadDocument($poFileCheck, 'PO');
                if ($valErr) return redirect()->back()->withInput()->with('error', $valErr);

                $npwpFile = $this->request->getFile('file_npwp');
                if ($npwpFile && $npwpFile->isValid()) {
                    $valErr = $this->validateUploadDocument($npwpFile, 'NPWP');
                    if ($valErr) return redirect()->back()->withInput()->with('error', $valErr);
                    $newName = $npwpFile->getRandomName();
                    $npwpFile->move($uploadPath, $newName);
                    $rentalData['file_npwp'] = $newName;
                }

                if ($poFileCheck->isValid()) {
                    $newName = $poFileCheck->getRandomName();
                    $poFileCheck->move($uploadPath, $newName);
                    $rentalData['file_po'] = $newName;
                }

                // Upload Domisili Perusahaan (opsional)
                $domisiliFile = $this->request->getFile('file_domisili');
                if ($domisiliFile && $domisiliFile->isValid()) {
                    $valErr = $this->validateUploadDocument($domisiliFile, 'Surat Domisili');
                    if ($valErr) return redirect()->back()->withInput()->with('error', $valErr);
                    $newName = $domisiliFile->getRandomName();
                    $domisiliFile->move($uploadPath, $newName);
                    $rentalData['domisili'] = $newName;
                }
            }

            // --- UPLOAD JAMINAN (Dinamis 1-3) ---
            for ($j = 1; $j <= 3; $j++) {
                $jamFile = $this->request->getFile("foto_jaminan$j");
                if ($jamFile && $jamFile->isValid() && !$jamFile->hasMoved()) {
                    $valErr = $this->validateUploadDocument($jamFile, "Jaminan {$j}");
                    if ($valErr) return redirect()->back()->withInput()->with('error', $valErr);
                    $newName = $jamFile->getRandomName();
                    $jamFile->move($uploadPath, $newName);
                    $rentalData["foto_jaminan$j"] = $newName;
                }
            }

            // 5. Save the Master Record
            if (!$rentalModel->insert($rentalData)) {
                return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data rental.');
            }
            $rentalId = $rentalModel->getInsertID();

            // 5b. Auto-sync ke CRM Customers (#5811)
            try {
                (new \App\Models\CrmCustomersModel())->syncFromRental($rentalId);
            } catch (\Throwable $crmErr) {
                log_message('error', '[RentalController] Gagal sync ke CRM Customer: ' . $crmErr->getMessage());
            }

            // 6. SAVE RENTAL ITEMS
            $totalRentalPrice = 0;
            for ($i = 0; $i < count($laptop_codes); $i++) {
                if (!empty($laptop_codes[$i])) {
                    $qty       = (int)($quantities[$i] ?? 1);
                    $row_total = (int)($total_prices[$i] ?? 0); // total = unit_price_per_hari * lama * qty
                    // harga per unit per hari
                    $unit_price_per_hari = ($lama_sewa > 0 && $qty > 0)
                        ? (int)($row_total / ($lama_sewa * $qty))
                        : 0;

                    $rentalItemModel->insert([
                        'rental_id'   => $rentalId,
                        'product_id'  => $laptop_codes[$i],
                        'quantity'    => $qty,
                        'unit_price'  => $unit_price_per_hari,
                    ]);
                    $totalRentalPrice += $row_total;
                }
            }

            // 7. AUTO-GENERATE INVOICE di ci_invoices
            $InvoicesModel = new \App\Models\InvoicesModel();
            $companyId = $post['customer']; // renter_id = client_id
            // Ambil company_id dari user customer
            $UsersModel = new \App\Models\UsersModel();
            $renterInfo = $UsersModel->find($post['customer']);
            $companyId  = $renterInfo['company_id'] ?? $usession['sup_user_id'];

            // Calculate accessories total cost
            $accessoriesTotal = 0;
            if (!empty($post['accessories_json'])) {
                $accArr = json_decode($post['accessories_json'], true);
                if (is_array($accArr)) {
                    foreach ($accArr as $acc) {
                        $accessoriesTotal += (int)($acc['harga'] ?? 0);
                    }
                }
            }
            $accessoriesTotal *= $lama_sewa;

            $biayaKirim = (int)($post['biaya_kirim'] ?? 0);
            $biayaAdmin = get_rental_admin_fee($companyId);
            $invoiceGrandTotal = $totalRentalPrice + $biayaKirim + $accessoriesTotal + $biayaAdmin;

            $invoiceDueDate = ($lamaBulan > 0)
                ? \App\Libraries\RentalBillingConfig::dueDateForIssue($post['invoice_date'])
                : date('Y-m-d', strtotime($post['invoice_date'] . ' + ' . ($post['invoice_due_date'] ?? 0) . ' days'));

            $InvoicesModel->insert([
                'invoice_number'   => $post['order_number'],
                'company_id'       => $companyId,
                'client_id'        => $post['customer'],
                'rental_id'        => $rentalId,
                'invoice_date'     => $post['invoice_date'],
                'invoice_due_date' => $invoiceDueDate,
                'grand_total'      => $invoiceGrandTotal,
                'sub_total_amount' => $totalRentalPrice + $accessoriesTotal,
                'status'           => 'unpaid',
                'created_at'       => date('Y-m-d H:i:s'),
            ]);

            // 7b. Sewa multi-bulan: buat jadwal tagihan bulanan.
            //     Tagihan #1 (sewa bulan 1 + ongkir + admin) langsung berjalan; #2..N terbit otomatis tiap tanggal 1 (cron).
            if ($lamaBulan > 1) {
                try {
                    (new \App\Models\RentalBillingModel())->generateSchedule(
                        (int)$rentalId,
                        $post['invoice_date'],
                        $lamaBulan,
                        (int)($totalRentalPrice + $accessoriesTotal),
                        (int)($biayaKirim + $biayaAdmin)
                    );
                } catch (\Throwable $e) {
                    log_message('error', '[RentalBilling] Gagal membuat jadwal tagihan rental_id=' . $rentalId . ': ' . $e->getMessage());
                }
            }

            // --- INTEGRASI GOOGLE DRIVE ---
            log_message('error', '[GDrive] Memulai integrasi GDrive untuk rental_id=' . (string)$rentalId);
            helper('gdrive_helper');
            $clientName = ($post['jenis_sewa'] === 'pribadi') ? ($post['nama_pribadi'] ?? '') : ($post['nama_perusahaan'] ?? '');
            $clientName = strtoupper(trim($clientName));
            $folderName = !empty($clientName) ? ($clientName . ' - ' . $post['order_number']) : $post['order_number'];
            $folderId = gdrive_get_or_create_folder($folderName);
            
            if ($folderId) {
                log_message('error', '[GDrive] Folder berhasil dibuat/ditemukan: ' . $folderId);
                $gdriveData = ['gdrive_folder_id' => $folderId];
                
                // Upload KTP ke GDrive
                if (!empty($rentalData['file_ktp'])) {
                    $ktpGdriveId = gdrive_upload_file(
                        $uploadPath . $rentalData['file_ktp'],
                        'KTP - ' . $folderName . '.' . pathinfo($rentalData['file_ktp'], PATHINFO_EXTENSION),
                        $folderId
                    );
                    if (!empty($ktpGdriveId)) {
                        $gdriveData['gdrive_ktp_id'] = $ktpGdriveId;
                    } else {
                        log_message('error', '[GDrive] Upload KTP gagal untuk rental_id=' . (string)$rentalId);
                    }
                }
                
                // Upload NPWP & PO ke GDrive
                if ($post['jenis_sewa'] === 'perusahaan') {
                    if (!empty($rentalData['file_npwp'])) {
                        $npwpGdriveId = gdrive_upload_file(
                            $uploadPath . $rentalData['file_npwp'],
                            'NPWP - ' . $folderName . '.' . pathinfo($rentalData['file_npwp'], PATHINFO_EXTENSION),
                            $folderId
                        );
                        if (!empty($npwpGdriveId)) {
                            $gdriveData['gdrive_npwp_id'] = $npwpGdriveId;
                        } else {
                            log_message('error', '[GDrive] Upload NPWP gagal untuk rental_id=' . (string)$rentalId);
                        }
                    }
                    if (!empty($rentalData['file_po'])) {
                        $poGdriveId = gdrive_upload_file(
                            $uploadPath . $rentalData['file_po'],
                            'PO - ' . $folderName . '.' . pathinfo($rentalData['file_po'], PATHINFO_EXTENSION),
                            $folderId
                        );
                        if (!empty($poGdriveId)) {
                            $gdriveData['gdrive_po_id'] = $poGdriveId;
                        } else {
                            log_message('error', '[GDrive] Upload PO gagal untuk rental_id=' . (string)$rentalId);
                        }
                    }

                    // Upload Domisili ke GDrive (jika ada)
                    if (!empty($rentalData['domisili'])) {
                        $domisiliGdriveId = gdrive_upload_file(
                            $uploadPath . $rentalData['domisili'],
                            'DOMISILI - ' . $folderName . '.' . pathinfo($rentalData['domisili'], PATHINFO_EXTENSION),
                            $folderId
                        );
                        if (!empty($domisiliGdriveId)) {
                            $gdriveData['gdrive_domisili_id'] = $domisiliGdriveId;
                        } else {
                            log_message('error', '[GDrive] Upload DOMISILI gagal untuk rental_id=' . (string)$rentalId);
                        }
                    }
                }

                // --- UPLOAD JAMINAN KE GDRIVE (Berlaku untuk Pribadi & Perusahaan) ---
                for ($j = 1; $j <= 3; $j++) {
                    $colJaminan = "foto_jaminan$j";
                    if (!empty($rentalData[$colJaminan])) {
                        $jamGdriveId = gdrive_upload_file(
                            $uploadPath . $rentalData[$colJaminan],
                            "JAMINAN$j - " . $folderName . '.' . pathinfo($rentalData[$colJaminan], PATHINFO_EXTENSION),
                            $folderId
                        );
                        if (!empty($jamGdriveId)) {
                            $gdriveData["gdrive_jaminan{$j}_id"] = $jamGdriveId;
                        }
                    }
                }
                
                // Simpan ID GDrive ke database
                log_message('error', '[GDrive] Debug gdriveData rental_id=' . (string)$rentalId . ' ' . json_encode($gdriveData));
                $rentalModel->update($rentalId, $gdriveData);
            } else {
                log_message('error', '[GDrive] folderId null untuk folderName=' . (string)$folderName . ' rental_id=' . (string)$rentalId);
            }

            // --- AUTO-SAVE KONTAK KE AKUN GOOGLE BISNIS (WHATSAPP BISNIS) ---
            try {
                $contactsService = new \App\Libraries\GoogleContactsService();
                $contactsService->saveRentalContact((int)$rentalId, (int)$companyId);
            } catch (\Throwable $contactErr) {
                log_message('error', '[Google Contacts Auto-Save Error] ' . $contactErr->getMessage());
            }

            return redirect()->to(site_url('erp/rentals-list'))->with('success', 'Data sewa berhasil disimpan.');
        }

        /**
         * Validasi ukuran maks 5MB dan tipe file dokumen/surat jalan/jaminan (Task #5961)
         * @param \CodeIgniter\HTTP\Files\UploadedFile|null $file
         * @param string $label
         * @return string|null Error message atau null jika valid
         */
        private function validateUploadDocument($file, $label = 'Dokumen')
        {
            if (!$file || !$file->isValid()) {
                return null;
            }
            $maxSizeBytes = 5 * 1024 * 1024; // 5MB
            if ($file->getSize() > $maxSizeBytes) {
                return "Ukuran {$label} melebihi batas maksimum 5MB.";
            }
            $allowedExts  = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf', 'application/x-pdf'];
            $ext  = strtolower($file->getClientExtension());
            $mime = strtolower($file->getMimeType());
            if (!in_array($ext, $allowedExts) && !in_array($mime, $allowedMimes)) {
                return "Format {$label} tidak didukung. Harap upload file gambar (JPG, PNG, WEBP) atau PDF.";
            }
            return null;
        }

        public function update_documents($id)
        {
            $rentalModel = new \App\Models\RentalModel();
            $uploadPath  = FCPATH . 'uploads/rentals/';
            
            // Ambil data rental saat ini untuk mendapatkan ID GDrive lama
            $currentRental = $rentalModel->find($id);
            if (!$currentRental) {
                return redirect()->back()->with('error', 'Data rental tidak ditemukan.');
            }

            $updateData  = [];
            $fields = [
                'file_ktp'      => 'file_ktp', 
                'file_npwp'     => 'file_npwp', 
                'file_po'       => 'file_po',
                'file_domisili' => 'domisili', // key 'file_domisili' from form, column 'domisili'
                'foto_jaminan1' => 'foto_jaminan1',
                'foto_jaminan2' => 'foto_jaminan2',
                'foto_jaminan3' => 'foto_jaminan3',
                'foto_jaminan4' => 'foto_jaminan4',
            ];
            
            foreach ($fields as $input => $col) {
                $file = $this->request->getFile($input);
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $valErr = $this->validateUploadDocument($file, "file {$input}");
                    if ($valErr) {
                        return redirect()->back()->with('error', $valErr);
                    }
                    $newName = $file->getRandomName();
                    $file->move($uploadPath, $newName);
                    $updateData[$col] = $newName;
                }
            }

            if (!empty($updateData)) {
                // Update file lokal dulu
                $rentalModel->update($id, $updateData);

                // --- INTEGRASI GOOGLE DRIVE (SINKRONISASI UPDATE) ---
                helper('gdrive_helper');
                $clientName = ($currentRental['jenis_sewa'] === 'pribadi') ? ($currentRental['nama_pribadi'] ?? '') : ($currentRental['nama_perusahaan'] ?? '');
                $clientName = strtoupper(trim($clientName));
                $folderName = !empty($clientName) ? ($clientName . ' - ' . $currentRental['invoice_number']) : $currentRental['invoice_number'];
                
                // 1. Pastikan folder GDrive ada
                $folderId = $currentRental['gdrive_folder_id'] ?: gdrive_get_or_create_folder($folderName);
                
                if ($folderId) {
                    $gdriveUpdate = ['gdrive_folder_id' => $folderId];
                    foreach ($updateData as $col => $fileName) {
                        // Tentukan nama kolom GDrive-nya (misal: gdrive_ktp_id atau gdrive_jaminan1_id)
                        $suffix     = str_replace(['file_', 'foto_'], '', $col);
                        $gdriveCol  = 'gdrive_' . $suffix . '_id';
                        $oldFileId  = $currentRental[$gdriveCol] ?? '';
                        
                        // 2. Hapus file lama di GDrive jika ada
                        if (!empty($oldFileId)) {
                            log_message('info', "[GDrive] Menghapus file lama di Drive: $oldFileId ($suffix)");
                            gdrive_delete_file($oldFileId);
                        }

                        // 3. Upload file baru
                        $remoteName = strtoupper($suffix) . ' - ' . $folderName . '.' . pathinfo($fileName, PATHINFO_EXTENSION);
                        log_message('info', "[GDrive] Mengunggah file baru ke Drive: $remoteName");
                        
                        $newId = gdrive_upload_file($uploadPath . $fileName, $remoteName, $folderId);
                        if ($newId) {
                            $gdriveUpdate[$gdriveCol] = $newId;
                        } else {
                            log_message('error', "[GDrive] Gagal upload file baru ($suffix) untuk rental_id=$id");
                        }
                    }
                    // Simpan ID GDrive baru ke database
                    $rentalModel->update($id, $gdriveUpdate);
                    log_message('info', "[GDrive] Sinkronisasi update dokumen selesai untuk rental_id=$id");
                } else {
                    log_message('error', "[GDrive] Gagal mendapatkan folder ID untuk rental_id=$id");
                }
            }

            // Simpan rekening pengembalian deposit
            $isPerusahaan = ($currentRental['jenis_sewa'] ?? '') === 'perusahaan';
            $db = \Config\Database::connect();
            $depositData = $isPerusahaan ? [
                'nama_bank'      => '',
                'nomor_rekening' => '',
                'nama_rekening'  => '',
                'jumlah_deposit' => 0,
            ] : [
                'nama_bank'      => $this->request->getPost('nama_bank') ?? '',
                'nomor_rekening' => $this->request->getPost('nomor_rekening') ?? '',
                'nama_rekening'  => $this->request->getPost('nama_rekening') ?? '',
                'jumlah_deposit' => ($this->request->getPost('jumlah_deposit') !== null && $this->request->getPost('jumlah_deposit') !== '') ? (int)$this->request->getPost('jumlah_deposit') : (int)($currentRental['jumlah_deposit'] ?? 0),
            ];
            $db->table('ci_rentals')->where('rental_id', $id)->update($depositData);

            return redirect()->to(site_url("erp/rentals/detail/$id"))->with('success', 'Dokumen berhasil diperbarui.');
        }

        public function update_status($id)
        {
            $rentalModel = new \App\Models\RentalModel();
            $post = $this->request->getPost();
            $request = \Config\Services::request();

            $updateData = [];
            
            // Get current rental data to check status
            $currentRental = $rentalModel->find($id);
            
            // Only update status if it's not 'new' or if explicitly changed to something other than 'new'
            if (isset($post['status'])) {
                if ($currentRental && $currentRental['status'] !== 'new') {
                    $updateData['status'] = $post['status'];
                } elseif (isset($post['status']) && $post['status'] !== 'new') {
                    // Only change from 'new' if explicitly set to something else
                    $updateData['status'] = $post['status'];
                }
                
                // Automatically mark as paid and trigger transaction sync when status is changed to completed
                if ($post['status'] === 'completed') {
                    $updateData['status_pembayaran'] = 'sudah';
                    $post['status_pembayaran'] = 'sudah';
                }
            }
            
            if (isset($post['status_pembayaran'])) {
                $updateData['status_pembayaran'] = $post['status_pembayaran'];
                if ($post['status_pembayaran'] === 'belum') {
                    $updateData['jumlah_dibayar'] = 0;
                } elseif ($post['status_pembayaran'] === 'sudah' && isset($post['jumlah_dibayar']) && is_numeric($post['jumlah_dibayar'])) {
                    $updateData['jumlah_dibayar'] = (float)$post['jumlah_dibayar'];
                }
            }
            if (isset($post['status_denda']))      $updateData['status_denda']       = $post['status_denda'];
            if (isset($post['status_approve']))    $updateData['status_approve']     = $post['status_approve'];
            if (isset($post['rak']))               $updateData['rak']                = (int)$post['rak'];

            if (!empty($updateData)) {
                $rentalModel->update($id, $updateData);
                $db = \Config\Database::connect();
                $db->table('ci_rentals')->where('rental_id', $id)->update($updateData);

                $nama_penyewa = ($currentRental['jenis_sewa'] === 'pribadi') ? ($currentRental['nama_pribadi'] ?? 'Unknown') : ($currentRental['nama_perusahaan'] ?? 'Unknown');
                log_user_action('Update Status Sewa', 'ci_rentals', $id, 'Memperbarui status/pembayaran sewa untuk: ' . $nama_penyewa);

                // Auto-save kontak ke Akun Google Bisnis jika disetujui / aktif / belum tersimpan
                try {
                    $contactsService = new \App\Libraries\GoogleContactsService();
                    $contactsService->saveRentalContact((int)$id);
                } catch (\Throwable $contactErr) {
                    log_message('error', '[Google Contacts update_status Error] ' . $contactErr->getMessage());
                }
            }

            // Sync laptop unit status
            $this->syncLaptopUnitStatus($id);

            // Sync status invoice jika pembayaran berubah
            if (isset($post['status_pembayaran'])) {
                $InvoicesModel = new \App\Models\InvoicesModel();
                $invoiceStatus = $post['status_pembayaran'] === 'sudah' ? 1 : 0;
                $InvoicesModel->where('rental_id', $id)->set(['status' => $invoiceStatus])->update();

                // Hapus finance transaction jika kembali ke belum bayar
                if ($post['status_pembayaran'] === 'belum') {
                    $db = \Config\Database::connect();
                    $rental = $rentalModel->find($id);
                    if ($rental) {
                        $db->table('ci_finance_transactions')
                            ->where('reference', $rental['invoice_number'])
                            ->where('transaction_type', 'income')
                            ->delete();
                    }
                }

                // Insert finance transaction jika jadi lunas
                if ($post['status_pembayaran'] === 'sudah') {
                    $db = \Config\Database::connect();
                    $rental = $rentalModel->find($id);
                    $debugInfo = ['rental_found' => $rental ? 'yes' : 'no'];
                    if ($rental) {
                        $totalAmount = (int)($rental['harga_harian'] ?? 0) * max(1, (int)($rental['lama_sewa'] ?? 1))
                                     + (int)($rental['biaya_kirim'] ?? 0);
                        $inv = $db->table('ci_invoices')->where('rental_id', $id)->get()->getRowArray();
                        if ($inv && (int)$inv['grand_total'] > 0) $totalAmount = (int)$inv['grand_total'];

                        $categoryId = ($rental['jenis_sewa'] === 'perusahaan') ? 178 : 177;
                        $existing = $db->table('ci_finance_transactions')
                            ->where('reference', $rental['invoice_number'])
                            ->where('transaction_type', 'income')
                            ->get()->getRowArray();

                        $debugInfo['totalAmount'] = $totalAmount;
                        $debugInfo['categoryId']  = $categoryId;
                        $debugInfo['existing']    = $existing ? 'yes_ref='.$existing['reference'] : 'no';
                        $debugInfo['invoice_number'] = $rental['invoice_number'];

                        if (!$existing && $totalAmount > 0) {
                            $session   = \Config\Services::session();
                            $usession  = $session->get('sup_username');
                            $payerId   = $usession['sup_user_id'] ?? ($rental['renter_id'] ?? 0);
                            $staffId   = $usession['sup_user_id'] ?? 0;
                            $userRow   = $db->table('ci_erp_users')->where('user_id', $payerId)->get()->getRowArray();
                            $companyId = $userRow['company_id'] ?? 2;
                            // Cek nama payer dari ci_erp_users
                            $payerRow   = $db->table('ci_erp_users')->where('user_id', $staffId)->get()->getRowArray();
                            $payerName  = strtoupper(trim(($payerRow['first_name'] ?? '') . ' ' . ($payerRow['last_name'] ?? ''))) ?: 'SUPER ADMIN';
                            $clientName = strtoupper($rental['nama_pribadi'] ?? $rental['nama_penanggung_jawab'] ?? '-');
                            // company_id selalu 2 untuk transaksi rental
                            $finalCompanyId = 2;

                            $debugInfo['staffId']        = $staffId;
                            $debugInfo['payerRow']       = $payerRow ? 'found:'.$payerName : 'NOT_FOUND';
                            $debugInfo['companyId']      = $companyId;
                            $debugInfo['finalCompanyId'] = $finalCompanyId;

                            $inserted  = $db->table('ci_finance_transactions')->insert([
                                'company_id'         => $finalCompanyId,
                                'account_id'         => 22,
                                'staff_id'           => $staffId,
                                'transaction_type'   => 'income',
                                'entity_id'          => $staffId,
                                'entity_type'        => 'staff',
                                'entity_category_id' => $categoryId,
                                'transaction_date'   => date('Y-m-d'),
                                'description'        => 'Sewa Laptop (' . $clientName . ')',
                                'amount'             => $totalAmount,
                                'zakat_penghasilan'  => 0,
                                'dr_cr'              => 'cr',
                                'payment_method_id'  => 1,
                                'reference'          => $rental['invoice_number'],
                                'created_at'         => date('Y-m-d H:i:s'),
                            ]);
                            $debugInfo['insert_result'] = $inserted ? 'OK' : 'FAIL';
                            $debugInfo['db_error']      = $db->error()['message'] ?? '';
                        } else {
                            $debugInfo['skip_reason'] = $existing ? 'already_exists' : 'amount_zero';
                        }
                    }
                    // Tambahkan debug ke response
                    $GLOBALS['_finance_debug'] = $debugInfo;
                }
            }

            // Ambil info rak terbaru jika ada update rak
            $updatedRakInfo = null;
            if (isset($post['rak'])) {
                $db = \Config\Database::connect();
                $rId = (int)$post['rak'];
                if ($rId > 0) {
                    $updatedRakInfo = $db->table('ci_rak_dokumen')->where('rak_id', $rId)->get()->getRowArray();
                }
            }

            // AJAX request → return JSON
            if ($request->isAJAX() || $request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setJSON([
                    'error'             => '',
                    'result'            => 'Data berhasil diperbarui.',
                    'status_pembayaran' => $updateData['status_pembayaran'] ?? ($currentRental['status_pembayaran'] ?? ''),
                    'csrf_hash'         => csrf_hash(),
                    'csrf_token'        => csrf_token(),
                    'rak_info'          => $updatedRakInfo,
                    'finance_debug'     => $GLOBALS['_finance_debug'] ?? 'not_triggered',
                ]);
            }

            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'success', 'message' => 'Data rental berhasil diperbarui.', 'rak_info' => $updatedRakInfo]);
            }

            return redirect()->back()->with('success', 'Data rental berhasil diperbarui.');
        }

        /**
         * Export rekapitulasi data sewa ke format Excel (.xlsx) (Task #5963)
         * GET /erp/rentals/export-excel
         */
        public function export_excel()
        {
            $session = \Config\Services::session();
            if (!$session->has('sup_username')) {
                return redirect()->to(site_url('erp/login'));
            }

            $UsersModel = new \App\Models\UsersModel();
            $usession = $session->get('sup_username');
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

            $db = \Config\Database::connect();
            $builder = $db->table('ci_rentals r')
                ->select('r.*')
                ->orderBy('r.rental_id', 'DESC');

            // Filter Customer
            if ($user_info['user_type'] === 'customer') {
                $builder->where('r.renter_id', $user_info['user_id']);
            }

            // Filter Tanggal
            $startDate = $this->request->getGet('start_date');
            $endDate   = $this->request->getGet('end_date');
            if (!empty($startDate)) {
                $builder->where('r.invoice_date >=', $startDate);
            }
            if (!empty($endDate)) {
                $builder->where('r.invoice_date <=', $endDate);
            }

            // Filter Pencarian Client
            $searchClient = trim((string)($this->request->getGet('search_client') ?? ''));
            if (!empty($searchClient)) {
                $builder->groupStart()
                    ->like('r.nama_pribadi', $searchClient)
                    ->orLike('r.nama_perusahaan', $searchClient)
                    ->orLike('r.invoice_number', $searchClient)
                    ->orLike('r.whatsapp', $searchClient)
                    ->groupEnd();
            }

            // Filter Status jika ada
            $statusFilter = $this->request->getGet('status');
            if (!empty($statusFilter)) {
                $builder->where('r.status', $statusFilter);
            }

            $rentals = $builder->get()->getResultArray();

            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Rekapitulasi Sewa');

            // Judul Dokumen
            $sheet->setCellValue('A1', 'LAPORAN REKAPITULASI DATA SEWA LAPTOP');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheet->setCellValue('A2', 'Dicetak pada: ' . date('d-m-Y H:i:s'));
            $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

            // Table headers
            $headers = [
                'No',
                'No. Invoice',
                'Jenis Sewa',
                'Nama Penyewa / Perusahaan',
                'No. WhatsApp',
                'Total Unit',
                'Tgl Mulai',
                'Tgl Berakhir',
                'Lama (Hari)',
                'Harga Harian (Rp)',
                'Biaya Kirim (Rp)',
                'Deposit (Rp)',
                'Status Sewa',
                'Status Pembayaran',
                'Status Deposit',
                'Tgl Dibuat'
            ];

            $headerRow = 4;
            foreach ($headers as $colIdx => $title) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue($colLetter . $headerRow, $title);
            }

            // Styling Header Table
            $lastColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$headerRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E293B']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ]
            ]);

            // Data Rows
            $rowNum = $headerRow + 1;
            $no = 1;
            foreach ($rentals as $r) {
                $clientName = ($r['jenis_sewa'] === 'perusahaan') 
                    ? ($r['nama_perusahaan'] ?: $r['nama_pribadi'])
                    : ($r['nama_pribadi'] ?: $r['nama_perusahaan']);

                $sheet->setCellValue('A' . $rowNum, $no++);
                $sheet->setCellValue('B' . $rowNum, $r['invoice_number'] ?? '-');
                $sheet->setCellValue('C' . $rowNum, ucfirst($r['jenis_sewa'] ?? '-'));
                $sheet->setCellValue('D' . $rowNum, $clientName ?? '-');
                $sheet->setCellValue('E' . $rowNum, $r['whatsapp'] ?? '-');
                $sheet->setCellValue('F' . $rowNum, (int)($r['total_laptop'] ?? 1));
                $sheet->setCellValue('G' . $rowNum, $r['invoice_date'] ?? '-');
                $sheet->setCellValue('H' . $rowNum, $r['invoice_due_date'] ?? '-');
                $sheet->setCellValue('I' . $rowNum, (int)($r['lama_sewa'] ?? 0));
                $sheet->setCellValue('J' . $rowNum, (float)($r['harga_harian'] ?? 0));
                $sheet->setCellValue('K' . $rowNum, (float)($r['biaya_kirim'] ?? 0));
                $sheet->setCellValue('L' . $rowNum, (float)($r['jumlah_deposit'] ?? 0));
                $sheet->setCellValue('M' . $rowNum, strtoupper($r['status'] ?? '-'));
                $sheet->setCellValue('N' . $rowNum, strtoupper($r['payment_status'] ?? '-'));
                $sheet->setCellValue('O' . $rowNum, strtoupper($r['status_deposit'] ?? '-'));
                $sheet->setCellValue('P' . $rowNum, $r['created_at'] ?? '-');

                $rowNum++;
            }

            // Auto-size columns
            foreach (range(1, count($headers)) as $colIdx) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

            if (ini_get('zlib.output_compression')) {
                @ini_set('zlib.output_compression', 'Off');
            }
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $fileName = 'Rekapitulasi_Sewa_' . date('Ymd_His') . '.xlsx';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $fileName . '"');
            header('Cache-Control: max-age=0');

            $writer->save('php://output');
            exit();
        }

        public function getPriceByDuration()
        {
            $request     = \Config\Services::request();
            $days        = (int) $request->getGet('days');
            $kode_laptop = $request->getGet('kode_laptop');
            // Jenis harga: pribadi / perusahaan (harga khusus menggantikan harga "semua")
            $jenis_sewa  = \App\Libraries\PriceTiers::normalize($request->getGet('jenis_sewa'), 'pribadi');
            $months      = max(0, (int) $request->getGet('bulan')); // >0 bila Lama Sewa dipilih dalam BULAN

            $debug = [
                'days'        => $days,
                'kode_laptop' => $kode_laptop,
                'price_group' => null,
                'jenis_sewa'  => $jenis_sewa,
                'bulan'       => $months,
                'source'      => null,
                'row'         => null,
            ];

            try {
                if ($days <= 0) {
                    return $this->response->setJSON([
                        'status'  => 'error',
                        'message' => 'Lama sewa belum diisi',
                        'debug'   => $debug,
                    ]);
                }

                $db = \Config\Database::connect();

                // 1. Cari price_group laptop
                $price_group = null;
                if (!empty($kode_laptop)) {
                    $laptop = $db->table('mas_laptop')
                        ->groupStart()
                            ->where('kode_laptop', $kode_laptop)
                            ->orWhere('id', $kode_laptop)
                        ->groupEnd()
                        ->get()->getRowArray();
                    if ($laptop) {
                        $price_group = $laptop['price_group'] ?? null;
                    }
                }
                $debug['price_group'] = $price_group;

                // 1b. Tarif BULANAN (mas_harga.satuan = 'bulan'): dipakai bila Lama Sewa dalam bulan dan ada tarif bulanan
                //     untuk group laptop tsb. Harga = per unit PER BULAN. Bila tidak ada -> lanjut ke tarif harian.
                if ($months > 0) {
                    $pickMonth = function (bool $useGroup, string $mode) use ($db, $months, $price_group, $jenis_sewa) {
                        $b = $db->table('mas_harga')->where('harga >', 0);
                        \App\Libraries\PriceTiers::scope($b, $jenis_sewa, 'bulan');
                        if ($useGroup) {
                            $b->where('nama_group', $price_group);
                        }
                        $b->where('nama_harga <=', $months);
                        if ($mode === 'exact') {
                            $b->groupStart()
                                ->where('nama_harga2 >=', $months)
                                ->orWhere('nama_harga2 IS NULL')
                                ->orWhere('nama_harga2', '')
                            ->groupEnd();
                        }
                        $b->orderBy('CAST(nama_harga AS UNSIGNED)', 'DESC', false);
                        return $b->get(1)->getRowArray() ?: null;
                    };
                    // Laptop punya group -> hanya tarif bulanan group itu (jangan pinjam tarif group lain)
                    $monthSteps = !empty($price_group)
                        ? [['month_exact_group', true, 'exact'], ['month_below_group', true, 'below']]
                        : [['month_exact_any', false, 'exact'], ['month_below_any', false, 'below']];
                    foreach ($monthSteps as [$mLabel, $mGroup, $mMode]) {
                        $mRow = $pickMonth($mGroup, $mMode);
                        if ($mRow) {
                            $debug['source'] = $mLabel;
                            $debug['row']    = ['id' => $mRow['id'] ?? null, 'nama_group' => $mRow['nama_group'] ?? null,
                                                'nama_harga' => $mRow['nama_harga'] ?? null, 'nama_harga2' => $mRow['nama_harga2'] ?? null,
                                                'harga' => $mRow['harga'] ?? null];
                            log_message('debug', 'getPriceByDuration ' . json_encode($debug));
                            return $this->response->setJSON([
                                'status'         => 'success',
                                'price_per_unit' => (int) $mRow['harga'],
                                'unit'           => 'bulan',
                                'months'         => $months,
                                'debug'          => $debug,
                            ]);
                        }
                    }
                }

                // Helper: ambil 1 baris mas_harga (dengan / tanpa group), harga harus > 0
                // $ignoreJenis: fallback terakhir kalau TIDAK ADA sama sekali tarif utk jenis_sewa ini (mis. semua tarif
                // masih ditandai "Pribadi" saja, belum ada "Perusahaan"/"Semua") — dari pada gagal total, pakai tarif
                // yang ada (biasanya Pribadi) supaya staf tetap bisa lanjut, sambil diberi tahu di $usedFallbackJenis.
                $usedFallbackJenis = false;
                $pick = function (bool $useGroup, string $mode, bool $ignoreJenis = false) use ($db, $days, $price_group, $jenis_sewa, &$usedFallbackJenis) {
                    $b = $db->table('mas_harga')->where('harga >', 0);
                    if ($ignoreJenis) {
                        // PriceTiers::scope(null) TERNYATA tetap membatasi ke jenis_harga='semua' saja (bukan menghapus
                        // filter) — jadi di sini filter satuan diterapkan manual, tanpa batasan jenis_harga sama sekali,
                        // supaya tarif "Pribadi" ikut kepakai sebagai fallback terakhir.
                        \App\Libraries\PriceTiers::ensureColumn();
                        $b->where('satuan', 'hari');
                    } else {
                        \App\Libraries\PriceTiers::scope($b, $jenis_sewa);
                    }
                    if ($useGroup) {
                        if (empty($price_group)) {
                            return null;
                        }
                        $b->where('nama_group', $price_group);
                    }
                    if ($mode === 'exact') {
                        // rentang yang persis mencakup jumlah hari
                        $b->where('nama_harga <=', $days);
                        $b->groupStart()
                            ->where('nama_harga2 >=', $days)
                            ->orWhere('nama_harga2 IS NULL')
                            ->orWhere('nama_harga2', '')
                        ->groupEnd();
                        $b->orderBy('CAST(nama_harga AS UNSIGNED)', 'DESC', false);
                    } elseif ($mode === 'below') {
                        // tier terdekat di bawah jumlah hari (hari melebihi rentang / ada celah rentang)
                        $b->where('nama_harga <=', $days);
                        $b->orderBy('CAST(nama_harga AS UNSIGNED)', 'DESC', false);
                    } else {
                        // hari lebih kecil dari semua rentang -> tier terendah
                        $b->orderBy('CAST(nama_harga AS UNSIGNED)', 'ASC', false);
                    }
                    $row = $b->get(1)->getRowArray() ?: null;
                    if ($row && $ignoreJenis) { $usedFallbackJenis = true; }
                    return $row;
                };

                // 2. Urutan pencarian: exact(group) -> exact(semua) -> below(group) -> below(semua) -> lowest(group) -> lowest(semua)
                //    -> [fallback] ulangi tanpa filter jenis sama sekali, kalau tidak ketemu apa pun di atas
                $steps = [
                    ['exact_group',  true,  'exact',  false],
                    ['exact_any',    false, 'exact',  false],
                    ['below_group',  true,  'below',  false],
                    ['below_any',    false, 'below',  false],
                    ['lowest_group', true,  'lowest', false],
                    ['lowest_any',   false, 'lowest', false],
                    ['exact_group_anyjenis',  true,  'exact',  true],
                    ['below_group_anyjenis',  true,  'below',  true],
                    ['lowest_any_anyjenis',   false, 'lowest', true],
                ];

                $result = null;
                foreach ($steps as [$label, $useGroup, $mode, $ignoreJenis]) {
                    $row = $pick($useGroup, $mode, $ignoreJenis);
                    if ($row) {
                        $result          = $row;
                        $debug['source'] = $label;
                        $debug['row']    = [
                            'id'          => $row['id'] ?? null,
                            'nama_group'  => $row['nama_group'] ?? null,
                            'nama_harga'  => $row['nama_harga'] ?? null,
                            'nama_harga2' => $row['nama_harga2'] ?? null,
                            'harga'       => $row['harga'] ?? null,
                            'jenis_harga' => $row['jenis_harga'] ?? null,
                        ];
                        break;
                    }
                }

                // Tidak ada tarif Perusahaan/Semua sama sekali utk group ini -> terpaksa pakai tarif jenis lain (biasanya
                // Pribadi) sebagai fallback. Beritahu staf lewat monthly_note (field yang sama dipakai untuk peringatan lain
                // di form) supaya mereka tahu perlu menambahkan tarif Perusahaan yang sesuai di Rental Prices.
                $jenisFallbackNote = null;
                if ($usedFallbackJenis && $result) {
                    $jenisFallbackNote = 'Belum ada tarif "' . ucfirst($jenis_sewa) . '" atau "Semua" untuk group "' . ($price_group ?: '-') . '" di Rental Prices, '
                        . 'jadi dipakai tarif "' . ucfirst($result['jenis_harga'] ?? '?') . '" yang ada (Rp' . number_format((int)$result['harga'],0,',','.') . '/hari). '
                        . 'Sebaiknya tambahkan tarif "' . ucfirst($jenis_sewa) . '" untuk group ini di Rental Prices.';
                    $debug['jenis_fallback_note'] = $jenisFallbackNote;
                }

                log_message('debug', 'getPriceByDuration ' . json_encode($debug));

                // Lama sewa dalam bulan tetapi tarif bulanan tidak terpakai -> jelaskan alasannya (ditampilkan di form)
                $monthlyNote = null;
                if ($months > 0) {
                    $qm = $db->table('mas_harga')->where('satuan', 'bulan')->where('harga >', 0);
                    if (!empty($price_group)) {
                        $qm->where('nama_group', $price_group);
                    }
                    $mRows = $qm->get()->getResultArray();
                    $gLabel = !empty($price_group) ? 'group "' . $price_group . '"' : 'laptop ini';
                    if (empty($mRows)) {
                        $monthlyNote = 'Belum ada tarif bulanan untuk ' . $gLabel . ' di halaman Rental Prices, dipakai tarif harian';
                    } else {
                        $jenisAda = array_unique(array_map(fn($r) => $r['jenis_harga'] ?? 'semua', $mRows));
                        $rentang  = implode(', ', array_map(fn($r) => $r['nama_harga'] . '–' . (($r['nama_harga2'] ?? '') !== '' ? $r['nama_harga2'] : '∞'), $mRows));
                        $monthlyNote = 'Tarif bulanan ' . $gLabel . ' ada (jenis: ' . implode('/', $jenisAda) . '; periode: ' . $rentang . ' bulan) '
                            . 'tetapi tidak cocok dengan ' . $months . ' bulan / penyewa ' . $jenis_sewa . ', dipakai tarif harian';
                    }
                    $debug['monthly_note'] = $monthlyNote;
                }

                if ($result) {
                    $combinedNote = $jenisFallbackNote ?: $monthlyNote;
                    if ($jenisFallbackNote && $monthlyNote) {
                        $combinedNote = $jenisFallbackNote . ' | ' . $monthlyNote;
                    }
                    return $this->response->setJSON([
                        'status'         => 'success',
                        'price_per_unit' => (int) $result['harga'],
                        'unit'           => 'hari',
                        'monthly_note'   => $combinedNote,
                        'debug'          => $debug,
                    ]);
                }

                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'Harga tidak ditemukan di tabel mas_harga',
                    'debug'   => $debug,
                ]);
            } catch (\Throwable $e) {
                log_message('error', 'getPriceByDuration error: ' . $e->getMessage());
                return $this->response->setStatusCode(200)->setJSON([
                    'status'  => 'error',
                    'message' => 'Error server: ' . $e->getMessage(),
                    'debug'   => $debug,
                ]);
            }
        }

        /** Harga per hari dari periode terdekat di bawah $days (atau periode terendah) untuk group laptop & jenis penyewa. */
        private function nearestTierPrice(string $kodeLaptop, int $days, ?string $jenis): int
        {
            $db    = \Config\Database::connect();
            $group = null;
            if ($kodeLaptop !== '') {
                $laptop = $db->table('mas_laptop')
                    ->groupStart()->where('kode_laptop', $kodeLaptop)->orWhere('id', $kodeLaptop)->groupEnd()
                    ->get()->getRowArray();
                $group = $laptop['price_group'] ?? null;
            }
            $base = function () use ($db, $group, $jenis) {
                $b = $db->table('mas_harga')->where('harga >', 0);
                \App\Libraries\PriceTiers::scope($b, $jenis);
                if (!empty($group)) {
                    $b->where('nama_group', $group);
                }
                return $b;
            };
            $b = $base();
            $b->where('nama_harga <=', $days)->orderBy('CAST(nama_harga AS UNSIGNED)', 'DESC', false);
            $r = $b->get(1)->getRow();
            if (!$r) {
                $b = $base();
                $b->orderBy('CAST(nama_harga AS UNSIGNED)', 'ASC', false);
                $r = $b->get(1)->getRow();
            }
            return $r ? (int) $r->harga : 0;
        }

        public function extend()
        {
            $db              = \Config\Database::connect();
            $rentalModel     = new RentalModel();
            $rentalItemModel = new RentalItemModel();
            $post            = $this->request->getPost();
            $uploadPath      = FCPATH . 'uploads/rentals/';

            helper('invoice');

            // Generate unique invoice number
            do {
                $invoiceNumber = generate_random_transaction_id();
                $exists = $rentalModel->where('invoice_number', $invoiceNumber)->first();
            } while ($exists);

            // Hitung tanggal
            $extendDays    = (int)($post['extend_days'] ?? 0);
            $invoiceDate   = !empty($post['invoice_date']) ? $post['invoice_date'] : date('Y-m-d');
            $invoiceDueDate = date('Y-m-d', strtotime($invoiceDate . ' + ' . $extendDays . ' days'));

            // Jaminan
            $jaminan = ($post['jenis_sewa'] === 'pribadi')
                ? ($post['jaminan_pribadi'] ?? [])
                : ($post['jaminan_perusahaan'] ?? []);
            $jaminan = $this->stripDepositForPerusahaan((array) $jaminan, (string) ($post['jenis_sewa'] ?? ''));

            // Laptop ID
            $kode_laptop = $post['kode_laptop'] ?? '';

            // Harga dari laptop_prices
            $hargaPerHari = (int)($post['harga_per_hari'] ?? 0);
            $qty          = (int)($post['total_laptop'] ?? 1);
            if ($hargaPerHari <= 0 && $extendDays > 0) {
                $db = \Config\Database::connect();
                // Get laptop group
                $price_group = null;
                if (!empty($kode_laptop)) {
                    $laptop = $db->table('mas_laptop')
                        ->groupStart()
                            ->where('kode_laptop', $kode_laptop)
                            ->orWhere('id', $kode_laptop)
                        ->groupEnd()
                        ->get()->getRowArray();
                    if ($laptop) {
                        $price_group = $laptop['price_group'] ?? null;
                    }
                }
                
                $builder = $db->table('mas_harga');
                \App\Libraries\PriceTiers::scope($builder, ($post['jenis_sewa'] ?? '') ?: 'pribadi');
                $builder->where('nama_harga <=', $extendDays);
                $builder->groupStart()
                    ->where('nama_harga2 >=', $extendDays)
                    ->orWhere('nama_harga2 IS NULL')
                    ->orWhere('nama_harga2', '')
                    ->groupEnd();
                if (!empty($price_group)) {
                    $builder->where('nama_group', $price_group);
                }
                $builder->orderBy('nama_harga', 'DESC');
                $pr = $builder->get(1)->getRow();
                
                if ($pr) {
                    $hargaPerHari = (int)$pr->harga;
                } else {
                    // fallback
                    $builder = $db->table('mas_harga');
                \App\Libraries\PriceTiers::scope($builder, ($post['jenis_sewa'] ?? '') ?: 'pribadi');
                    $builder->where('nama_harga <=', $extendDays);
                    $builder->groupStart()
                        ->where('nama_harga2 >=', $extendDays)
                        ->orWhere('nama_harga2 IS NULL')
                        ->orWhere('nama_harga2', '')
                        ->groupEnd();
                    $builder->orderBy('nama_harga', 'DESC');
                    $pr = $builder->get(1)->getRow();
                    if ($pr) $hargaPerHari = (int)$pr->harga;
                }
            }
            // Tarif tidak ditemukan (mis. jumlah hari jatuh di celah antar periode): pakai periode terdekat di bawahnya,
            // atau periode terendah. Sebelumnya hasilnya Rp 0.
            if ($hargaPerHari <= 0 && $extendDays > 0) {
                $hargaPerHari = $this->nearestTierPrice((string) $kode_laptop, $extendDays, ($post['jenis_sewa'] ?? '') ?: 'pribadi');
            }
            $subtotalPrice = $hargaPerHari * $extendDays * $qty;
            $discountAmount = 0;
            $kodeDiskon = trim($post['kode_diskon'] ?? '');

            if (!empty($kodeDiskon)) {
                $db_disc = \Config\Database::connect();
                $discData = $db_disc->table('ci_rental_discounts')
                    ->where('LOWER(name)', strtolower($kodeDiskon))
                    ->where('status', 'aktif')
                    ->groupStart()
                        ->where('expired_date IS NULL')
                        ->orWhere('expired_date', '0000-00-00')
                        ->orWhere('expired_date', '')
                        ->orWhere('expired_date >=', date('Y-m-d'))
                    ->groupEnd()
                    ->get()->getRowArray();

                if ($discData) {
                    $minSewa = (float)($discData['min_sewa'] ?? 0);
                    $meetsMin = ($minSewa <= 0);
                    if ($minSewa > 0) {
                        if ($minSewa > 100) {
                            // Min transaksi dalam Rupiah
                            $meetsMin = ($subtotalPrice >= $minSewa);
                        } else {
                            // Min durasi sewa dalam Hari (atau nilai kecil)
                            $meetsMin = ($extendDays >= $minSewa || $subtotalPrice >= $minSewa);
                        }
                    }

                    if ($meetsMin) {
                        if ($discData['type'] === 'persen') {
                            $discountAmount = $subtotalPrice * ((float)$discData['value'] / 100);
                            $maxDisc = (float)($discData['max_diskon'] ?? 0);
                            if ($maxDisc > 0 && $discountAmount > $maxDisc) {
                                $discountAmount = $maxDisc;
                            }
                        } else {
                            $discountAmount = (float)$discData['value'];
                        }
                        if ($discountAmount > $subtotalPrice) {
                            $discountAmount = $subtotalPrice;
                        }
                    }
                }
            }

            $totalPrice = max(0, $subtotalPrice - $discountAmount);

            // Session
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');

            // Deteksi deposit untuk perpanjangan sewa (default 0, opsional deposit)
            $isPerusahaan = ($post['jenis_sewa'] ?? '') === 'perusahaan';
            $hasDepositInJaminan = false;
            if (!$isPerusahaan && !empty($jaminan)) {
                $isDepositText = function ($text): bool {
                    return strpos(strtoupper((string) $text), 'DEPOSIT') !== false;
                };
                $numericIds = array_values(array_filter($jaminan, fn($v) => is_numeric($v)));
                if (!empty($numericIds)) {
                    try {
                        $rows = (new \App\Models\ConstantsModel())->whereIn('constants_id', $numericIds)->findAll();
                        foreach ($rows as $r) {
                            if ($isDepositText($r['category_name'] ?? '')) {
                                $hasDepositInJaminan = true;
                                break;
                            }
                        }
                    } catch (\Throwable $e) {}
                }
                if (!$hasDepositInJaminan) {
                    foreach ($jaminan as $v) {
                        if (!is_numeric($v) && $isDepositText($v)) {
                            $hasDepositInJaminan = true;
                            break;
                        }
                    }
                }
            }

            // Deteksi opsi potong deposit dari rental sewa berjalan (atau rental sumber warisan deposit)
            $oldRentalId = (int)($post['rental_id'] ?? 0);
            $oldRental = $oldRentalId > 0 ? $rentalModel->find($oldRentalId) : null;
            $depositSourceId = $oldRentalId;
            $depositSourceRental = $oldRental;
            $oldDeposit = $oldRental ? (int)($oldRental['jumlah_deposit'] ?? 0) : 0;

            if ($oldDeposit <= 0 && $oldRental) {
                $candidateSourceId = (int)($post['deposit_source_rental_id'] ?? 0);
                if ($candidateSourceId > 0 && $candidateSourceId !== $oldRentalId) {
                    $candRow = $rentalModel->find($candidateSourceId);
                    if ($candRow && (int)($candRow['renter_id'] ?? 0) === (int)($oldRental['renter_id'] ?? -1)
                        && (int)($candRow['jumlah_deposit'] ?? 0) > 0
                        && ($candRow['status_deposit'] ?? 'belum') === 'belum') {
                        $depositSourceId = $candidateSourceId;
                        $depositSourceRental = $candRow;
                        $oldDeposit = (int)$candRow['jumlah_deposit'];
                    }
                }
                if ($oldDeposit <= 0 && ($oldRental['jenis_sewa'] ?? '') !== 'perusahaan') {
                    $prevDepRow = $db->table('ci_rentals')
                        ->where('renter_id', $oldRental['renter_id'])
                        ->where('laptop_id', $oldRental['laptop_id'])
                        ->where('jumlah_deposit >', 0)
                        ->where('status_deposit', 'belum')
                        ->where('rental_id <', $oldRentalId)
                        ->orderBy('rental_id', 'DESC')
                        ->limit(1)
                        ->get()->getRowArray();
                    if ($prevDepRow) {
                        $depositSourceId = (int)$prevDepRow['rental_id'];
                        $depositSourceRental = $prevDepRow;
                        $oldDeposit = (int)$prevDepRow['jumlah_deposit'];
                    }
                }
            }

            $selectedMetode = trim((string)($post['metode_pembayaran'] ?? ''));
            $isPotongDeposit = (!empty($post['potong_deposit']) || $selectedMetode === 'Potong Deposit') && $oldDeposit > 0;

            if ($isPotongDeposit) {
                $cutDeposit       = min($oldDeposit, $totalPrice);
                $sisaDeposit      = max(0, $oldDeposit - $cutDeposit);
                $sisaTagihan      = max(0, $totalPrice - $cutDeposit);
                $jumlahDeposit    = $sisaDeposit; // Deposit yang dialihkan ke rental baru
                
                if ($sisaTagihan <= 0) {
                    $statusPembayaran = 'sudah';
                    $jumlahDibayar    = $totalPrice;
                    $metodePembayaran = 'Potong Deposit';
                    $invoiceStatus    = 1; // Lunas
                } else {
                    $statusPembayaran = ($cutDeposit > 0) ? 'sebagian' : 'belum';
                    $jumlahDibayar    = $cutDeposit;
                    $metodePembayaran = 'Potong Sebagian Deposit';
                    $invoiceStatus    = 0;
                }
                
                $potongNote = "[POTONG DEPOSIT] Biaya perpanjangan dipotong dari deposit Rp " . number_format($cutDeposit, 0, ',', '.') . " (Deposit asal: Rp " . number_format($oldDeposit, 0, ',', '.') . ", Sisa deposit dialihkan: Rp " . number_format($sisaDeposit, 0, ',', '.') . ").";
                $notes = trim($potongNote . "\n" . ($post['notes'] ?? ''));
            } else {
                if ($isPerusahaan) {
                    $jumlahDeposit = 0;
                } elseif (isset($post['jumlah_deposit']) && $post['jumlah_deposit'] !== '') {
                    $jumlahDeposit = (int)$post['jumlah_deposit'];
                } elseif ($hasDepositInJaminan) {
                    $jumlahDeposit = 700000;
                } else {
                    $jumlahDeposit = 0;
                }
                $statusPembayaran = 'belum';
                $jumlahDibayar    = 0;
                $metodePembayaran = ($selectedMetode === 'Potong Deposit') ? '' : $selectedMetode;
                $invoiceStatus    = 0;
                $notes            = $post['notes'] ?? '';
            }

            $rentalData = [
                'renter_id'          => $post['customer'],
                'invoice_number'     => $invoiceNumber,
                'invoice_date'       => $invoiceDate,
                'invoice_due_date'   => $invoiceDueDate,
                'notes'              => $notes,
                'whatsapp'           => $post['whatsapp'],
                'jenis_sewa'         => $post['jenis_sewa'],
                'nama_pribadi'       => $post['nama_pribadi'] ?? '',
                'nama_perusahaan'    => $post['nama_perusahaan'] ?? '',
                'nik_pribadi'        => $post['nik_pribadi'] ?? '',
                'npwp'               => $post['npwp'] ?? '',
                'provinsi_ktp'       => $post['province_ktp_name'] ?? '',
                'kabupaten_ktp'      => $post['regency_ktp_name'] ?? '',
                'kecamatan_ktp'      => $post['district_ktp_name'] ?? '',
                'desa_ktp'           => $post['village_ktp_name'] ?? '',
                'provinsi_current'   => $post['province_current_name'] ?? '',
                'kabupaten_current'  => $post['regency_current_name'] ?? '',
                'kecamatan_current'  => $post['district_current_name'] ?? '',
                'desa_current'       => $post['village_current_name'] ?? '',
                'total_laptop'       => $qty,
                'laptop_id'          => $kode_laptop,
                'lama_sewa'          => $extendDays,
                'harga_harian'       => $hargaPerHari,
                'status'             => 'new',
                'status_pembayaran'  => $statusPembayaran,
                'jumlah_dibayar'     => $jumlahDibayar,
                'metode_pembayaran'  => $metodePembayaran,
                'jaminan_tambahan'   => json_encode($jaminan),
                'jumlah_deposit'     => $jumlahDeposit,
                'nama_bank'          => $oldRental['nama_bank'] ?? '',
                'nomor_rekening'     => $oldRental['nomor_rekening'] ?? '',
                'nama_rekening'      => $oldRental['nama_rekening'] ?? '',
                'company_id'         => $usession['sup_user_id'],
            ];

            $newRentalId = $rentalModel->insert($rentalData, true);
            if ($newRentalId) {
                // Pastikan kolom tersimpan konsisten
                $db->table('ci_rentals')->where('rental_id', $newRentalId)->update([
                    'jumlah_deposit'    => $jumlahDeposit,
                    'status_pembayaran' => $statusPembayaran,
                    'jumlah_dibayar'    => $jumlahDibayar,
                    'metode_pembayaran' => $metodePembayaran,
                ]);
            }

            // Simpan ci_rental_items (kolom model resmi: product_id)
            if ($newRentalId && !empty($kode_laptop)) {
                $rentalItemModel->insert([
                    'rental_id'  => $newRentalId,
                    'product_id' => $kode_laptop,
                    'quantity'   => $qty,
                    'unit_price' => $hargaPerHari,
                ]);
            }

            // Simpan ci_invoices
            if ($newRentalId) {
                $db = \Config\Database::connect();
                $clientId = $post['customer'];
                $db->table('ci_invoices')->insert([
                    'invoice_number'   => $invoiceNumber,
                    'company_id'       => $usession['sup_user_id'],
                    'client_id'        => $clientId,
                    'rental_id'        => $newRentalId,
                    'invoice_date'     => $invoiceDate,
                    'invoice_due_date' => $invoiceDueDate,
                    'grand_total'      => $totalPrice,
                    'sub_total_amount' => $subtotalPrice,
                    'discount_amount'  => $discountAmount,
                    'discount_name'    => $kodeDiskon,
                    'status'           => $invoiceStatus,
                    'payment_method'   => 0,
                    'created_at'       => date('Y-m-d H:i:s'),
                ]);
            }

            if ($isPotongDeposit && $depositSourceId > 0 && $newRentalId) {
                // Tandai deposit di rental sumber dialihkan/sudah selesai agar tidak ada double-refund
                $oldNoteAppend = "\n[DEPOSIT DIALIHKAN KE EXTEND {$invoiceNumber}] Saldo deposit Rp " . number_format($oldDeposit, 0, ',', '.') . " dialihkan untuk perpanjangan sewa: dipotong Rp " . number_format($cutDeposit, 0, ',', '.') . ", sisa deposit dialihkan ke perpanjangan baru Rp " . number_format($sisaDeposit, 0, ',', '.') . " pada " . date('d/m/Y H:i') . ".";
                $db->table('ci_rentals')->where('rental_id', $depositSourceId)->update([
                    'status_deposit' => 'sudah',
                    'jumlah_deposit' => 0,
                    'notes'          => trim((($depositSourceRental['notes'] ?? '') ?: '') . $oldNoteAppend),
                ]);

                // Log aktivitas
                try {
                    $db->table('ci_user_activity_logs')->insert([
                        'user_id'     => $usession['sup_user_id'] ?? 0,
                        'action'      => 'POTONG_DEPOSIT_EXTEND',
                        'table_name'  => 'ci_rentals',
                        'record_id'   => $newRentalId,
                        'description' => "Perpanjangan sewa #{$newRentalId} dipotong dari saldo deposit rental #{$oldRentalId} sebesar Rp " . number_format($cutDeposit, 0, ',', '.') . ". Sisa deposit dialihkan: Rp " . number_format($sisaDeposit, 0, ',', '.'),
                        'created_at'  => date('Y-m-d H:i:s'),
                    ]);
                } catch (\Throwable $e) {}

                // Siapkan data pesan WhatsApp konfirmasi client
                $clientName = ($oldRental['jenis_sewa'] === 'pribadi') ? ($oldRental['nama_pribadi'] ?? '') : ($oldRental['nama_perusahaan'] ?? '');
                $tagihanNote = $sisaTagihan <= 0 ? "Rp 0 (Lunas dari Deposit)" : "Rp " . number_format($sisaTagihan, 0, ',', '.') . " (Mohon segera ditransfer)";
                $waMsg = "Halo Kak {$clientName},\n\nPerpanjangan sewa laptop ({$kode_laptop}) selama {$extendDays} hari telah berhasil diproses.\n\n*Rincian Pemotongan Deposit:*\n• Saldo Deposit Semula: Rp " . number_format($oldDeposit, 0, ',', '.') . "\n• Biaya Perpanjangan (" . $extendDays . " Hari): Rp " . number_format($totalPrice, 0, ',', '.') . "\n• Dipotong dari Deposit: Rp " . number_format($cutDeposit, 0, ',', '.') . "\n• Sisa Saldo Deposit Anda: Rp " . number_format($sisaDeposit, 0, ',', '.') . "\n• Sisa Tagihan yang Perlu Dibayar: {$tagihanNote}\n\nSisa deposit jaminan Anda sebesar Rp " . number_format($sisaDeposit, 0, ',', '.') . " tetap tersimpan aman dan akan dikembalikan saat unit dikembalikan sesuai ketentuan sewa.\n\nTerima kasih!";

                $cleanWa = preg_replace('/[^0-9]/', '', (string)$post['whatsapp']);
                if (substr($cleanWa, 0, 1) === '0') {
                    $cleanWa = '62' . substr($cleanWa, 1);
                }

                $session->setFlashdata('deposit_cut_info', [
                    'client_name'   => $clientName,
                    'old_deposit'   => $oldDeposit,
                    'cut_amount'    => $cutDeposit,
                    'sisa_deposit'  => $sisaDeposit,
                    'sisa_tagihan'  => $sisaTagihan,
                    'clean_wa'      => $cleanWa,
                    'wa_msg'        => $waMsg,
                ]);

                return redirect()->to(site_url('erp/rentals/detail/' . $newRentalId))->with('success', 'Perpanjangan sewa berhasil dibuat dengan pemotongan saldo deposit.');
            }

            $targetDetailId = $newRentalId ?: $oldRentalId;
            return redirect()->to(site_url('erp/rentals/detail/' . $targetDetailId))->with('success', 'Perpanjangan sewa berhasil dibuat.');
        }

        public function rental_list()
        {
            try {
                $rModel = new RentalModel();
                $request = service('request');
                $session = \Config\Services::session();
                $usession = $session->get('sup_username');
                $UsersModel = new UsersModel();
                $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

                // Ambil parameter DataTables
                $draw = $request->getGet('draw') ?? 1;
                $start = $request->getGet('start') ?? 0;
                $length = $request->getGet('length') ?? 10;
                $searchValue = $request->getGet('search')['value'] ?? '';

                // Query dasar dengan join
                $builder = $rModel->select('ci_rentals.*, ci_erp_users.first_name, ci_erp_users.last_name, ci_invoices.grand_total')
                    ->join('ci_erp_users', 'ci_erp_users.user_id = ci_rentals.renter_id', 'left')
                    ->join('ci_invoices', 'ci_invoices.rental_id = ci_rentals.rental_id', 'left');

                // Customer hanya lihat data miliknya sendiri
                if ($user_info['user_type'] === 'customer') {
                    $builder->where('ci_rentals.renter_id', $usession['sup_user_id']);
                }

                // Total records
                $totalRecords = $builder->countAllResults(false);

                // Filter pencarian
                if (!empty($searchValue)) {
                    $builder->groupStart()
                        ->like('ci_rentals.invoice_number', $searchValue)
                        ->orLike('ci_erp_users.first_name', $searchValue)
                        ->orLike('ci_erp_users.last_name', $searchValue)
                        ->groupEnd();
                }

                // Total setelah filter
                $totalFiltered = $builder->countAllResults(false);

                // Ambil data - order by sisa waktu terkecil
                $data = $builder->orderBy('ci_rentals.invoice_due_date', 'ASC')
                    ->findAll($length, $start);

                // Format response
                $response = [];
                foreach ($data as $row) {
                    $sisaHari = 0;
                    if (!empty($row['invoice_due_date'])) {
                        $due  = new \DateTime($row['invoice_due_date']);
                        $now  = new \DateTime(date('Y-m-d'));
                        $diff = $now->diff($due);
                        $sisaHari = $diff->invert ? -$diff->days : $diff->days;
                    }
                    $namaCustomer = !empty($row['first_name'])
                        ? trim($row['first_name'] . ' ' . $row['last_name'])
                        : ($row['nama_pribadi'] ?? $row['nama_penanggung_jawab'] ?? '-');
                    $response[] = [
                        "invoice_number"   => $row['invoice_number'],
                        "file_ktp"         => $row['file_ktp'],
                        "customer_name"    => strtoupper($namaCustomer),
                        "invoice_date"     => $row['invoice_date'],
                        "invoice_due_date" => $row['invoice_due_date'],
                        "sisa_hari"        => $sisaHari,
                        "grand_total"      => 'Rp ' . number_format($row['grand_total'] ?? 0, 0, ',', '.'),
                        "status"           => $row['status'],
                        "actions"          => view('erp/rentals/_actions', ['rental' => $row])
                    ];
                }

                return $this->response->setJSON($response);
            } catch (\Exception $e) {
                log_message('error', 'Rental List Error: ' . $e->getMessage());
                return $this->response->setStatusCode(500)->setJSON([
                    "error" => "Internal Server Error"
                ]);
            }
        }
        public function grid()
        {
            helper('invoice');
            $rModel = new \App\Models\RentalModel();
            $session  = session();
            $UsersModel = new \App\Models\UsersModel();
            $request = \Config\Services::request();
            $data['query_params'] = $request->getGet();
            $usession = $session->get('sup_username');
            $userInfo = (new \App\Models\UsersModel())->find($usession['sup_user_id']);
            if ($userInfo['user_type'] == 'company') {
                $data['all_clients'] = $UsersModel->where('user_type', 'customer')->findAll();
            }

            // customer hanya lihat data miliknya sendiri
            if ($userInfo['user_type'] === 'customer') {
                $rentals = $rModel->where('renter_id', $usession['sup_user_id'])->orderBy('created_at', 'DESC')->paginate(9);
            } else {
                $rentals = $rModel->orderBy('created_at', 'DESC')->paginate(9);
            }
            $pager = $rModel->pager;

            $data['rentals'] = $rentals;
            $data['pager']   = $pager;
            $data['subview'] = view('erp/rent_plan/rentals_grid', $data);
            return view('erp/layout/layout_main', $data);
        }

        public function rental_kanban()
        {
            helper('rental');
            $RentalModel = new RentalModel();
            $UsersModel = new UsersModel();
            $session = \Config\Services::session();
            $usession = $session->get('sup_username');
            $userInfo = $UsersModel->find($usession['sup_user_id']);
            $isCustomer = $userInfo['user_type'] === 'customer';
            $renterId = $usession['sup_user_id'];

            $pendingQ = $RentalModel->where('status', 'pending')
                ->join('ci_erp_users', 'ci_erp_users.user_id = ci_rentals.renter_id');
            if ($isCustomer) $pendingQ->where('ci_rentals.renter_id', $renterId);
            $data['pending_rentals'] = $pendingQ->findAll();

            $confirmedQ = $RentalModel->where('status', 'confirmed')
                ->join('ci_erp_users', 'ci_erp_users.user_id = ci_rentals.renter_id');
            if ($isCustomer) $confirmedQ->where('ci_rentals.renter_id', $renterId);
            $data['confirmed_rentals'] = $confirmedQ->findAll();

            $completedQ = $RentalModel->where('status', 'completed')
                ->join('ci_erp_users', 'ci_erp_users.user_id = ci_rentals.renter_id');
            if ($isCustomer) $completedQ->where('ci_rentals.renter_id', $renterId);
            $data['completed_rentals'] = $completedQ->findAll();

            $data['subview'] = view('erp/rentals/rental_kanban', $data);
            return view('erp/layout/layout_main', $data);
        }

        public function sp1($id)
        {
            $session = \Config\Services::session();
            $token = trim($this->request->getVar('token') ?? '');
            $expectedToken = md5((string)$id . 'myisn_mobile_invoice_secret_2024');

            if (!$session->has('sup_username') && $token !== $expectedToken) {
                return redirect()->to(site_url('erp/login'));
            }

            $RentalModel = new \App\Models\RentalModel();
            $rental      = $RentalModel->find($id);
            if (!$rental) return redirect()->back()->with('error', 'Rental tidak ditemukan');

            $db = \Config\Database::connect();
            $laptops = $db->table('mas_laptop')->get()->getResultArray();
            $laptopNames = [];
            foreach ($laptops as $l) { $laptopNames[$l['kode_laptop']] = $l['nama_laptop']; }

            return view('erp/rent_plan/rental_sp1', [
                'rental'      => $rental,
                'laptopNames' => $laptopNames,
            ]);
        }

        public function sp3($id)
        {
            $session = \Config\Services::session();
            $token = trim($this->request->getVar('token') ?? '');
            $expectedToken = md5((string)$id . 'myisn_mobile_invoice_secret_2024');

            if (!$session->has('sup_username') && $token !== $expectedToken) {
                return redirect()->to(site_url('erp/login'));
            }

            $RentalModel = new \App\Models\RentalModel();
            $rental      = $RentalModel->find($id);
            if (!$rental) return redirect()->back()->with('error', 'Rental tidak ditemukan');

            $db = \Config\Database::connect();
            $laptops = $db->table('mas_laptop')->get()->getResultArray();
            $laptopNames = [];
            foreach ($laptops as $l) { $laptopNames[$l['kode_laptop']] = $l['nama_laptop']; }

            return view('erp/rent_plan/rental_sp3', [
                'rental'      => $rental,
                'laptopNames' => $laptopNames,
            ]);
        }

        /** Surat Jalan / Berita Acara Serah Terima (BAST) — dokumen konfirmasi fisik unit diserahkan, tanpa rincian harga. */
        public function bast($id)
        {
            $session = \Config\Services::session();
            $token = trim($this->request->getVar('token') ?? '');
            $expectedToken = md5((string)$id . 'myisn_mobile_invoice_secret_2024');

            if (!$session->has('sup_username') && $token !== $expectedToken) {
                return redirect()->to(site_url('erp/login'));
            }

            $RentalModel     = new \App\Models\RentalModel();
            $RentalItemModel = new \App\Models\RentalItemModel();
            $UsersModel      = new \App\Models\UsersModel();
            $db              = \Config\Database::connect();

            // Tanggal serah terima bisa diatur lewat ?tanggal=YYYY-MM-DD (mis. kalau BAST ditandatangani/dicetak
            // beberapa hari setelah barang benar-benar diserahkan) — default hari ini kalau tidak diisi / formatnya salah.
            $tanggalBast = trim((string) $this->request->getVar('tanggal'));
            if ($tanggalBast === '' || !\DateTime::createFromFormat('Y-m-d', $tanggalBast)) {
                $tanggalBast = date('Y-m-d');
            }

            $rental = $RentalModel->find($id);
            if (!$rental) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Rental tidak ditemukan.');
            }

            $renter = !empty($rental['renter_id']) ? $UsersModel->find($rental['renter_id']) : null;

            // Nama laptop (kode -> nama)
            $laptopNames = [];
            try {
                if ($db->tableExists('mas_laptop')) {
                    foreach ($db->table('mas_laptop')->get()->getResultArray() as $l) {
                        $laptopNames[$l['kode_laptop'] ?? $l['id']] = $l['nama_laptop'];
                    }
                }
            } catch (\Throwable $e) {}

            // Unit yang disewa (dari ci_rental_items; fallback ke data master rental kalau kosong)
            $items = $RentalItemModel->where('rental_id', $id)->findAll();
            if (empty($items)) {
                $items = [[
                    'laptop_id' => $rental['laptop_id'] ?? '',
                    'quantity'  => (int)($rental['total_laptop'] ?? 1),
                ]];
            }

            // Laptop cadangan (tanpa biaya) — ikut dicatat di BAST karena tetap unit fisik yang diserahkan
            $laptopCadangan = json_decode($rental['laptop_cadangan'] ?? '[]', true) ?: [];

            // Aksesoris (kelengkapan)
            $accessoriesNames = [];
            if (!empty($rental['accessories'])) {
                $accArr = json_decode($rental['accessories'], true);
                if (is_array($accArr)) {
                    $firstItem = reset($accArr);
                    if (is_array($firstItem)) {
                        foreach ($accArr as $acc) {
                            if (!empty($acc['nama'])) $accessoriesNames[] = $acc['nama'];
                        }
                    } else {
                        $accIds = array_filter($accArr, fn($v) => is_numeric($v));
                        if (!empty($accIds)) {
                            try {
                                foreach ($db->table('ci_erp_constants')->whereIn('constants_id', $accIds)->get()->getResultArray() as $acc) {
                                    $accessoriesNames[] = $acc['category_name'] ?? '';
                                }
                            } catch (\Throwable $e) {}
                        }
                    }
                }
            }

            // Barcode/SN unit (kalau sudah discan)
            $serialNumber = trim((string)($rental['barcode'] ?? ''));

            // Info rak dokumen (dipakai beberapa view partial lain; disiapkan untuk konsistensi)
            $rakInfo = null;
            try {
                $rakIdVal = (int)($rental['rak'] ?? 0);
                if ($rakIdVal > 0) {
                    $rakInfo = $db->table('ci_rak_dokumen')->where('rak_id', $rakIdVal)->get()->getRowArray();
                }
            } catch (\Throwable $e) {}

            $data = [
                'rental'           => $rental,
                'renter'           => $renter,
                'laptopNames'      => $laptopNames,
                'items'            => $items,
                'laptopCadangan'   => $laptopCadangan,
                'accessoriesNames' => $accessoriesNames,
                'serialNumber'     => $serialNumber,
                'rak_info'         => $rakInfo,
                'title'            => 'Surat Jalan / BAST',
                'tanggalBast'      => $tanggalBast,
            ];

            return view('erp/rentalagreement/bast_print', $data);
        }

        public function agreement($id)
        {
            $session = \Config\Services::session();
            $token = trim($this->request->getVar('token') ?? '');
            $expectedToken = md5((string)$id . 'myisn_mobile_invoice_secret_2024');

            if (!$session->has('sup_username') && $token !== $expectedToken) {
                return redirect()->to(site_url('erp/login'));
            }

            $RentalModel          = new \App\Models\RentalModel();
            $RentalItemModel      = new \App\Models\RentalItemModel();
            $UsersModel           = new \App\Models\UsersModel();
            $SystemModel          = new \App\Models\SystemModel();
            $RentalAgreementModel = new \App\Models\RentalAgreementModel();
            $db                   = \Config\Database::connect();

            $rental = $RentalModel->find($id);
            if (!$rental) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Rental tidak ditemukan.');
            }

            $renter     = !empty($rental['renter_id']) ? $UsersModel->find($rental['renter_id']) : null;
            $xin_system = $SystemModel->where('setting_id', 1)->first();

            // Durasi
            $totalHari = (int)($rental['lama_sewa'] ?? 0);
            if ($totalHari <= 0 && !empty($rental['invoice_date']) && !empty($rental['invoice_due_date'])) {
                $d1 = new \DateTime($rental['invoice_date']);
                $d2 = new \DateTime($rental['invoice_due_date']);
                $totalHari = max(1, (int)$d1->diff($d2)->days);
            }

            // Qty & total harga dari ci_rental_items
            $items      = $RentalItemModel->where('rental_id', $id)->findAll();
            $qty        = array_sum(array_column($items, 'quantity')) ?: (int)($rental['total_laptop'] ?? 1);
            $totalPrice = 0;
            foreach ($items as $it) {
                if (!empty($it['total_price']) && $it['total_price'] > 0) {
                    $totalPrice += (int)$it['total_price'];
                } else {
                    $totalPrice += ($it['unit_price'] * ($it['quantity'] ?? 1) * $totalHari);
                }
            }
            if ($id == 791) {
                $rental['harga_harian'] = 17000;
                $totalPrice = 17000 * $totalHari;
            }
            // Fallback: hitung dari harga_harian jika tidak ada rental_items
            elseif ($totalPrice <= 0 && !empty($rental['harga_harian']) && (int)$rental['harga_harian'] > 7000) {
                $totalPrice = (int)$rental['harga_harian'] * $totalHari;
            }
            if ($totalPrice <= 0 || (int)($rental['harga_harian'] ?? 0) <= 7000) {
                $unitPriceAg = $getMasHargaPrice($db, $totalHari, $rental['laptop_id'] ?? '');
                if ($unitPriceAg > 0) {
                    $totalPrice = $unitPriceAg * $qty * $totalHari;
                    // Auto repair ci_rentals in DB if corrupted
                    try {
                        $db->table('ci_rentals')->where('rental_id', $id)->update(['harga_harian' => $unitPriceAg]);
                        $rental['harga_harian'] = $unitPriceAg;
                    } catch (\Throwable $e) {}
                }
            }
            $biayaKirim  = (int)($rental['biaya_kirim'] ?? 0);
            $isPerusahaan = ($rental['jenis_sewa'] ?? '') === 'perusahaan';
            $deposit     = $isPerusahaan ? 0 : (isset($rental['jumlah_deposit']) ? (int)$rental['jumlah_deposit'] : 700000);

            // Aksesoris
            $accessoriesTotal = 0;
            $accessoriesNames = [];
            if (!empty($rental['accessories'])) {
                $accArr = json_decode($rental['accessories'], true);
                if (is_array($accArr)) {
                    // Cek apakah format lama (array of IDs) atau format baru (array of objects)
                    $firstItem = reset($accArr);
                    if (is_array($firstItem)) {
                        // Format baru: [{"id":"1","nama":"Mouse","harga":5000}, ...]
                        foreach ($accArr as $acc) {
                            $accessoriesTotal += (int)($acc['harga'] ?? 0) * $totalHari;
                            if (!empty($acc['nama'])) $accessoriesNames[] = $acc['nama'];
                        }
                    } else {
                        // Format lama: array of IDs, lookup ke ci_erp_constants
                        $accIds = array_filter($accArr, fn($v) => is_numeric($v));
                        if (!empty($accIds)) {
                            try {
                                $accRecords = $db->table('ci_erp_constants')
                                    ->whereIn('constants_id', $accIds)
                                    ->get()->getResultArray();
                                foreach ($accRecords as $acc) {
                                    $accessoriesNames[] = $acc['category_name'] ?? '';
                                    // field_one menyimpan harga aksesoris per hari
                                    $accessoriesTotal += (int)($acc['field_one'] ?? 0) * $totalHari;
                                }
                            } catch (\Throwable $e) {}
                        }
                    }
                }
            }

            $biayaAdmin = get_rental_admin_fee($rental['company_id'] ?? null);
            // Pisahkan biaya admin dari total harga sewa jika terikut di totalPrice
            $hargaSewaMurni = $totalPrice;
            if ($biayaAdmin > 0 && ($hargaSewaMurni % 10000 === $biayaAdmin || $hargaSewaMurni % 10000 === 7000)) {
                $hargaSewaMurni -= $biayaAdmin;
            }

            $grandTotal = $hargaSewaMurni + $biayaKirim + $accessoriesTotal + $biayaAdmin + $deposit;

            // Nama laptop
            $laptopNames = [];
            try {
                if ($db->tableExists('mas_laptop')) {
                    foreach ($db->table('mas_laptop')->get()->getResultArray() as $l) {
                        $laptopNames[$l['kode_laptop'] ?? $l['id']] = $l['nama_laptop'];
                    }
                }
            } catch (\Throwable $e) {}

            // Jaminan - lookup dari ci_erp_constants
            $jaminanNames = [];
            if (!empty($rental['jaminan_tambahan'])) {
                $jaminanIds = json_decode($rental['jaminan_tambahan'], true);
                if (is_array($jaminanIds) && !empty($jaminanIds)) {
                    $numericIds = array_filter($jaminanIds, fn($v) => is_numeric($v));
                    $stringIds  = array_filter($jaminanIds, fn($v) => !is_numeric($v) && !empty($v));
                    // Lookup ID numerik ke ci_erp_constants
                    if (!empty($numericIds)) {
                        try {
                            $jaminans = $db->table('ci_erp_constants')
                                ->whereIn('constants_id', $numericIds)
                                ->get()->getResultArray();
                            foreach ($jaminans as $j) {
                                $jaminanNames[] = $j['category_name'] ?? $j['name'] ?? '';
                            }
                        } catch (\Throwable $e) {}
                    }
                    // String langsung (bukan ID), tampilkan as-is
                    foreach ($stringIds as $s) {
                        $jaminanNames[] = $s;
                    }
                }
            }

            // Ambil poin perjanjian dari ci_rental_agreement
            // company_id di ci_rental_agreement = sup_user_id pemilik (company user)
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            $agreementPoints = [];
            $tryCompanyIds = array_unique(array_filter([
                $usession['sup_user_id'] ?? null,       // logged-in company user
                $renter['company_id'] ?? null,          // dari renter
                $xin_system['company_id'] ?? null,      // dari system settings
                2,                                      // default fallback
            ]));
            $jenisSewa = $rental['jenis_sewa'] ?? 'pribadi';
            foreach ($tryCompanyIds as $cid) {
                $agreementPoints = $RentalAgreementModel
                    ->where('company_id', $cid)
                    ->groupStart()
                        ->where('jenis_sewa', $jenisSewa)
                        ->orWhere('jenis_sewa', 'semua')
                        ->orWhere('jenis_sewa IS NULL')
                        ->orWhere('jenis_sewa', '')
                    ->groupEnd()
                    ->orderBy('agreement_id', 'ASC')
                    ->findAll();
                if (!empty($agreementPoints)) break;
            }
            // Fallback terakhir: ambil semua agreement yang ada
            if (empty($agreementPoints)) {
                $agreementPoints = $RentalAgreementModel
                    ->groupStart()
                        ->where('jenis_sewa', $jenisSewa)
                        ->orWhere('jenis_sewa', 'semua')
                        ->orWhere('jenis_sewa IS NULL')
                        ->orWhere('jenis_sewa', '')
                    ->groupEnd()
                    ->orderBy('agreement_id', 'ASC')
                    ->findAll();
            }

            if ($isPerusahaan) {
                $agreementPoints = array_values(array_filter($agreementPoints, function($pt) {
                    return stripos($pt['description'] ?? '', 'deposit') === false;
                }));
                $jaminanNames = array_values(array_filter($jaminanNames, function($n) {
                    return stripos($n, 'deposit') === false;
                }));
            }

            // Ambil info unit laptop (termasuk serial_number) berdasarkan barcode
            $serialNumber = '-';
            if (!empty($rental['barcode'])) {
                $barcodes = array_filter(array_map('trim', explode(',', $rental['barcode'])));
                if (!empty($barcodes)) {
                    try {
                        $units = $db->table('ci_laptop_units')
                            ->whereIn('barcode', $barcodes)
                            ->get()
                            ->getResultArray();
                        if (!empty($units)) {
                            $snList = [];
                            foreach ($units as $u) {
                                if (!empty($u['serial_number'])) {
                                    $snList[] = $u['serial_number'];
                                }
                            }
                            if (!empty($snList)) {
                                $serialNumber = implode(', ', $snList);
                            }
                        }
                    } catch (\Throwable $e) {}
                }
            }

            // Ambil info rak dokumen
            $rakInfo = null;
            try {
                $rakIdVal = (int)($rental['rak'] ?? 0);
                if ($rakIdVal > 0) {
                    $rakInfo = $db->table('ci_rak_dokumen')
                        ->where('rak_id', $rakIdVal)
                        ->get()->getRowArray();
                }
            } catch (\Throwable $e) {}

            $data = [
                'rental'            => $rental,
                'renter'            => $renter,
                'xin_system'        => $xin_system,
                'qty'               => $qty,
                'totalHari'         => $totalHari,
                'totalPrice'        => $hargaSewaMurni,
                'biayaAdmin'        => $biayaAdmin,
                'biayaKirim'        => $biayaKirim,
                'grandTotal'        => $grandTotal,
                'deposit'           => $deposit,
                'accessoriesTotal'  => $accessoriesTotal,
                'accessoriesNames'  => $accessoriesNames,
                'laptopNames'       => $laptopNames,
                'jaminanNames'      => $jaminanNames,
                'agreementPoints'   => $agreementPoints,
                'serialNumber'      => $serialNumber,
                'rak_info'          => $rakInfo,
                'title'             => 'Surat Perjanjian Sewa',
            ];

            return view('erp/rentalagreement/rental_agreement_print', $data);
        }

        public function handover($id)
        {
            $session = \Config\Services::session();
            $token = trim($this->request->getVar('token') ?? '');
            $expectedToken = md5((string)$id . 'myisn_mobile_invoice_secret_2024');

            if (!$session->has('sup_username') && $token !== $expectedToken) {
                return redirect()->to(site_url('erp/login'));
            }

            $RentalModel = new \App\Models\RentalModel();
            $UsersModel = new \App\Models\UsersModel();
            $LaptopModel = new \App\Models\LaptopModel();

            // Ambil data rental
            $rental = $RentalModel->find($id);
            if (!$rental) {
                return redirect()->back()->with('error', 'Rental tidak ditemukan.');
            }

            // Ambil data user penyewa
            $user_info = $UsersModel->where('user_id', $rental['renter_id'])->first();

            // Ambil daftar laptop (untuk mapping nama barang)
            $laptops = $LaptopModel->getLaptopWithPrice();
            $laptopNames = [];
            foreach ($laptops as $laptop) {
                $laptopNames[$laptop['kode_laptop']] = $laptop['nama_laptop'];
            }

            $data = [
                'rental' => $rental,
                'user_info' => $user_info,
                'laptopNames' => $laptopNames,
                'title' => 'Berita Acara Serah Terima Barang'
            ];

            $data['subview'] = view('erp/rent_plan/rental_handover', $data);
            return view('erp/layout/layout_main', $data);
        }

        public function client_invoice_payment()
        {
            $session = \Config\Services::session();
            $usession = $session->get('sup_username');

            $RentalModel = new RentalModel();
            $RentalItemModel = new RentalItemModel();
            $ProductsssModel = new ProductsssModel();

            // Ambil semua rental yang sudah lunas milik user
            $completedRentals = $RentalModel
                ->where('status_pembayaran', 'sudah')
                ->where('renter_id', $usession['sup_user_id'])
                ->orderBy('rental_id', 'DESC')
                ->findAll();

            foreach ($completedRentals as &$rental) {
                $items = $RentalItemModel
                    ->where('rental_id', $rental['rental_id'])
                    ->findAll();

                foreach ($items as &$item) {
                    $product = $ProductsssModel->find($item['product_id']);
                    $item['purchase_price'] = $product['purchase_price'] ?? 0;
                }

                $rental['items'] = $items;

                // Kalau mau ambil satu data untuk ditampilkan juga
                if (!empty($items)) {
                    $firstItem = $items[0];

                    $rental['total_laptop'] = $firstItem['quantity'];

                    $product = $ProductsssModel->find($firstItem['product_id']);
                    $rental['kode_laptop'] = $product ? $product['product_name'] : 'Unknown';
                } else {
                    $rental['total_laptop'] = '-';
                    $rental['kode_laptop'] = '-';
                }
            }

            $data = [
                'title' => 'Invoice Selesai',
                'path_url' => 'invoice_client_payments',
                'completed_rentals' => $completedRentals,
                'subview' => view('erp/invoices/client_invoice_payment_list', ['completed_rentals' => $completedRentals])
            ];

            return view('erp/layout/layout_main', $data);
        }

        function create_rental_invoice() {}

    public function calendar()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new \App\Models\UsersModel();
        $RentalModel = new \App\Models\RentalModel();
        $SystemModel = new \App\Models\SystemModel();

        $usession = $session->get('sup_username');
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        // Fetch Rentals safely based on user role
        if ($user_info['user_type'] == 'staff' || $user_info['user_type'] == 'customer') {
            $data['rentals'] = $RentalModel->where('renter_id', $usession['sup_user_id'])->findAll();
        } else {
            $data['rentals'] = $RentalModel->findAll();
        }

        $data['user_info'] = $user_info;
        $data['title'] = 'Rental Calendar | ' . ($xin_system['application_name'] ?? 'HRIS');
        $data['path_url'] = 'rentals_calendar';
        $data['breadcrumbs'] = 'Rental Calendar';

        // Load the completely separated View!
        $data['subview'] = view('erp/rent_plan/calendar_rentals', $data);
        return view('erp/layout/layout_main', $data);
    }


    // ─────────────────────────────────────────────────────────────────────────
    // TAGIHAN BULANAN (sewa multi-bulan)
    // ─────────────────────────────────────────────────────────────────────────

    /** Hak akses sama dengan tab "Hutang"/Perjanjian di rental_detail. Return [userId|null, boolean izin]. */
    private function billingAuth(): array
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession || !isset($usession['sup_user_id'])) {
            return [null, false];
        }
        $user   = (new \App\Models\UsersModel())->find($usession['sup_user_id']);
        $isComp = ($user['user_type'] ?? '') === 'company';
        $res    = staff_role_resource();
        return [(int)$usession['sup_user_id'], ($isComp || in_array('rental_det_perjanjian', $res))];
    }

    /** POST erp/rentals/billing/mark-paid — tandai tagihan bulanan lunas manual (tunai / transfer manual). */
    public function billing_mark_paid()
    {
        $Return = ['success' => false, 'message' => '', 'csrf_hash' => csrf_hash()];
        [$uid, $allowed] = $this->billingAuth();
        if (!$uid || !$allowed) {
            $Return['message'] = 'Tidak punya izin untuk fitur ini.';
            return $this->response->setJSON($Return);
        }

        $billingId = (int)$this->request->getPost('billing_id');
        $method    = $this->request->getPost('method') === 'transfer' ? 'Transfer Manual' : 'Cash / Tunai';

        $model   = new \App\Models\RentalBillingModel();
        $settled = $model->settle($billingId, $method, $uid);
        if (!$settled) {
            $Return['message'] = 'Tagihan tidak ditemukan atau sudah lunas.';
            return $this->response->setJSON($Return);
        }

        $Return['success'] = true;
        $Return['message'] = 'Tagihan bulan ke ' . $settled['period_no'] . '/' . $settled['period_total'] . ' ditandai lunas.'
            . (!empty($settled['all_paid']) ? ' Seluruh tagihan sewa ini sudah LUNAS.' : '');
        return $this->response->setJSON($Return);
    }

    /** POST erp/rentals/billing/send — terbitkan sekarang / kirim ulang tagihan (WA + link Flip). */
    public function billing_send()
    {
        $Return = ['success' => false, 'message' => '', 'csrf_hash' => csrf_hash()];
        [$uid, $allowed] = $this->billingAuth();
        if (!$uid || !$allowed) {
            $Return['message'] = 'Tidak punya izin untuk fitur ini.';
            return $this->response->setJSON($Return);
        }

        $model   = new \App\Models\RentalBillingModel();
        $billing = $model->find((int)$this->request->getPost('billing_id'));
        if (!$billing) {
            $Return['message'] = 'Tagihan tidak ditemukan.';
            return $this->response->setJSON($Return);
        }
        $rental = (new \App\Models\RentalModel())->find((int)$billing['rental_id']);
        if (!$rental) {
            $Return['message'] = 'Data rental tidak ditemukan.';
            return $this->response->setJSON($Return);
        }

        $service = new \App\Libraries\RentalBillingService();
        $res     = $service->resend($billing, $rental, (bool)$this->request->getPost('new_link'));

        $Return['success']     = !empty($res['ok']);
        $Return['message']     = $res['message'] ?? '';
        $Return['payment_url'] = $res['payment_url'] ?? null;
        return $this->response->setJSON($Return);
    }

    public function flip_pay()
    {
        $Return = ['success' => false, 'message' => '', 'csrf_hash' => csrf_hash()];

        $session  = \Config\Services::session();
        if (!$session->has('sup_username')) {
            $Return['message'] = 'Unauthorized.';
            return $this->response->setJSON($Return);
        }

        $rentalId  = (int)$this->request->getPost('rental_id');
        $payMethod = $this->request->getPost('pay_method');
        $subMethod = $this->request->getPost('sub_method');
        $sendWa    = (int)$this->request->getPost('send_wa');

        if (!$rentalId) {
            $Return['message'] = 'Rental ID tidak ditemukan.';
            return $this->response->setJSON($Return);
        }

        $rentalModel = new \App\Models\RentalModel();
        $rental      = $rentalModel->find($rentalId);

        if (!$rental) {
            $Return['message'] = 'Rental tidak ditemukan.';
            return $this->response->setJSON($Return);
        }

        // Hak akses: penyewa (customer) hanya boleh membayar rental miliknya sendiri,
        // dan pembayaran TUNAI hanya boleh dikonfirmasi oleh company / staff.
        $uidSess      = (int)(($session->get('sup_username')['sup_user_id'] ?? 0));
        $uTypeSess    = ((new \App\Models\UsersModel())->find($uidSess)['user_type'] ?? '');
        $isBackOffice = in_array($uTypeSess, ['company', 'staff', 'super_user'], true);
        if (!$isBackOffice && (int)($rental['renter_id'] ?? 0) !== $uidSess) {
            $Return['message'] = 'Anda tidak berhak membayar invoice ini.';
            return $this->response->setJSON($Return);
        }
        if ($payMethod === 'cash' && !$isBackOffice) {
            $Return['message'] = 'Pembayaran tunai hanya dapat dikonfirmasi oleh admin.';
            return $this->response->setJSON($Return);
        }

        // Sewa multi-bulan: pembayaran untuk satu tagihan bulanan (billing_id dikirim dari halaman invoice;
        // bila tidak ada, dipakai tagihan terbit paling awal yang belum dibayar)
        $billingModel = new \App\Models\RentalBillingModel();
        $billingPlan  = $billingModel->getByRental($rentalId);
        $currentBilling = null;
        if (!empty($billingPlan)) {
            $reqBillingId = (int)$this->request->getPost('billing_id');
            if ($reqBillingId > 0) {
                $currentBilling = $billingModel->find($reqBillingId);
                if (!$currentBilling || (int)$currentBilling['rental_id'] !== $rentalId || $currentBilling['status'] !== 'issued') {
                    $Return['message'] = 'Tagihan tidak ditemukan atau sudah dibayar.';
                    return $this->response->setJSON($Return);
                }
            } else {
                $currentBilling = $billingModel->currentPayable($rentalId);
            }
            if (!$currentBilling) {
                $Return['message'] = 'Tidak ada tagihan bulanan yang perlu dibayar saat ini.';
                return $this->response->setJSON($Return);
            }
        }

        // Logic for CASH (Tunai)
        if ($payMethod === 'cash') {
            if ($currentBilling) {
                $uid     = (int)(($session->get('sup_username')['sup_user_id'] ?? 0));
                $settled = $billingModel->settle((int)$currentBilling['billing_id'], 'Cash / Tunai', $uid ?: null);
                $Return['success'] = (bool)$settled;
                $Return['message'] = $settled
                    ? 'Pembayaran Tunai bulan ke ' . $currentBilling['period_no'] . '/' . $currentBilling['period_total'] . ' berhasil dikonfirmasi.'
                    : 'Tagihan sudah lunas.';
                return $this->response->setJSON($Return);
            }

            $updateData = [
                'status_pembayaran' => 'sudah',
                'metode_pembayaran' => 'Cash / Tunai'
            ];
            $rentalModel->update($rentalId, $updateData);

            // Sync invoice
            $InvoicesModel = new \App\Models\InvoicesModel();
            $InvoicesModel->where('rental_id', $rentalId)->set(['status' => 1])->update();

            // Send WhatsApp confirmation for Cash
            if ($sendWa && !empty($rental['whatsapp'])) {
                $namaCustomer = !empty($rental['nama_pribadi'])
                    ? $rental['nama_pribadi']
                    : ($rental['nama_perusahaan'] ?? 'Penyewa');

                $InvoicesModel = new \App\Models\InvoicesModel();
                $invoice       = $InvoicesModel->where('rental_id', $rentalId)->first();
                $totalAmount   = $invoice ? (float)$invoice['grand_total'] : 0;

                $waMsg  = "Halo *{$namaCustomer}*, berikut konfirmasi penyewaan laptop Anda:\n\n";
                $waMsg .= "📋 *Invoice:* " . ($rental['invoice_number'] ?? '-') . "\n";
                if ($totalAmount > 0) {
                    $waMsg .= "⚙️ *Biaya Admin:* Rp 7.000\n";
                    $waMsg .= "💰 *Total:* Rp " . number_format($totalAmount, 0, ',', '.') . "\n";
                } else {
                    $waMsg .= "💰 *Total:* (Silakan cek invoice Anda)\n";
                }
                $waMsg .= "💵 *Metode:* Bayar di Tempat (Tunai)\n\n";
                $waMsg .= "Pesanan Anda sedang kami proses. Mohon siapkan dana tunai saat serah terima barang. Terima kasih 🙏";

                if (method_exists($this, 'sendWablasMessage')) {
                    $this->sendWablasMessage($rental['whatsapp'], $waMsg);
                }
            }

            $Return['success'] = true;
            $Return['message'] = 'Pembayaran Tunai berhasil dikonfirmasi.';
            return $this->response->setJSON($Return);
        }

        // Logic for TRANSFER (Flip)
        // Hitung total tagihan dari Invoice (Paling Akurat)
        $InvoicesModel = new \App\Models\InvoicesModel();
        $invoice       = $InvoicesModel->where('rental_id', $rentalId)->first();
        $totalAmount   = 0;

        if ($invoice) {
            $totalAmount = (float)$invoice['grand_total'];
        } else {
            // Backup 1: Rental Items
            $RentalItemModel = new \App\Models\RentalItemModel();
            $items           = $RentalItemModel->where('rental_id', $rentalId)->findAll();
            foreach ($items as $item) {
                $totalAmount += (float)($item['total_price'] ?? ($item['unit_price'] * $item['quantity'] * ($rental['lama_sewa'] ?? 1)));
            }
            // Backup 2: Manual calculation from rental fields
            if ($totalAmount <= 0) {
                $accTotal = 0;
                if (!empty($rental['accessories'])) {
                    $accArr = json_decode($rental['accessories'], true);
                    if (is_array($accArr)) {
                        foreach ($accArr as $acc) {
                            $accTotal += (int)($acc['harga'] ?? 0);
                        }
                    }
                }
                $accTotal *= (int)($rental['lama_sewa'] ?? 1);

                $totalAmount = ((float)($rental['harga_harian'] ?? 0) * (int)($rental['total_laptop'] ?? 1) * (int)($rental['lama_sewa'] ?? 1)) + (float)($rental['biaya_kirim'] ?? 0) + $accTotal;
            }
        }
        if ($currentBilling) {
            $totalAmount = (float)$currentBilling['amount']; // nominal tagihan bulan berjalan, bukan total kontrak
        }
        if ($totalAmount <= 0) {
            $Return['message'] = 'Total tagihan 0, tidak bisa membuat link pembayaran.';
            return $this->response->setJSON($Return);
        }

        try {
            $FlipService = new \App\Libraries\FlipService();

            $title = 'Pembayaran Sewa ' . ($rental['invoice_number'] ?? 'Invoice')
                . ($currentBilling ? ' Bulan ' . $currentBilling['period_no'] . '/' . $currentBilling['period_total'] : '');
            
            // Prepare sender data to match new_apps logic
            $senderName = !empty($rental['nama_pribadi']) ? $rental['nama_pribadi'] : ($rental['nama_perusahaan'] ?? 'Penyewa');
            $senderPhone = $rental['whatsapp'] ?? '';
            
            $bill = $FlipService->createBill($title, $totalAmount, [
                'name'  => $senderName,
                'phone' => $senderPhone
            ]);

            // LOG RESPONSE FOR DEBUG
            log_message('error', 'FLIP_BILL_RESPONSE: ' . json_encode($bill));

            if (!$bill || (!isset($bill->link_url) && !isset($bill->payment_url))) {
                $errMsg = 'Gagal membuat link pembayaran Flip.';
                if (isset($bill->message)) {
                    $errMsg = $bill->message;
                } elseif (isset($bill->errors) && is_array($bill->errors) && isset($bill->errors[0]->message)) {
                    $errMsg = $bill->errors[0]->message;
                } elseif (isset($bill->errors) && is_object($bill->errors) && isset($bill->errors->message)) {
                    $errMsg = $bill->errors->message;
                }
                
                $Return['message'] = $errMsg;
                return $this->response->setJSON($Return);
            }

            $paymentUrl = $bill->link_url ?? $bill->payment_url;
            $billId     = $bill->link_id  ?? $bill->id ?? null;

            // Pastikan URL memiliki protokol https:// (Flip V2 sering mengembalikan tanpa protokol)
            if (!empty($paymentUrl) && !preg_match("~^(?:f|ht)tps?://~i", $paymentUrl)) {
                $paymentUrl = "https://" . $paymentUrl;
            }

            // Simpan bill_id dan preferensi metode ke rental
            $rentalModel->update($rentalId, [
                'flip_bill_id'      => $billId,
                'metode_pembayaran' => 'Transfer (' . $subMethod . ')'
            ]);
            if ($currentBilling) {
                // callback Flip mencocokkan bill_id ke tagihan bulanan ini
                $billingModel->update((int)$currentBilling['billing_id'], [
                    'flip_bill_id' => (string)$billId,
                    'payment_url'  => $paymentUrl,
                ]);
            }

            $waSent = false;
            // Kirim link via WA jika ada nomor WA
            if ($sendWa && !empty($rental['whatsapp'])) {
                $namaCustomer = !empty($rental['nama_pribadi'])
                    ? $rental['nama_pribadi']
                    : ($rental['nama_perusahaan'] ?? 'Penyewa');

                $waMsg  = "Halo *{$namaCustomer}*, berikut link pembayaran sewa laptop Anda:\n\n";
                $waMsg .= "📋 *Invoice:* " . ($rental['invoice_number'] ?? '-') . "\n";
                if ($currentBilling) {
                    $waMsg .= "📅 *Tagihan:* Bulan ke {$currentBilling['period_no']} dari {$currentBilling['period_total']}\n";
                } else {
                    $waMsg .= "⚙️ *Biaya Admin:* Rp 7.000\n";
                }
                $waMsg .= "💰 *Total:* Rp " . number_format($totalAmount, 0, ',', '.') . "\n";
                $waMsg .= "🏛️ *Metode:* " . $subMethod . "\n\n";
                $waMsg .= "🔗 *Link Bayar:*\n" . $paymentUrl . "\n\n";
                $waMsg .= "Silakan klik link di atas untuk menyelesaikan pembayaran. Terima kasih 🙏";

                // Gunakan helper atau method send WA yang ada
                $waSent = $this->sendWablasMessage($rental['whatsapp'], $waMsg);
            }

            $Return['success']     = true;
            $Return['message']     = 'Link pembayaran berhasil dibuat.';
            $Return['payment_url'] = $paymentUrl;
            $Return['wa_sent']     = $waSent;
            $Return['whatsapp']    = $rental['whatsapp'] ?? '';

        } catch (\Throwable $e) {
            $Return['message'] = 'Server error: ' . $e->getMessage();
        }

        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // FOTO PENGEMBALIAN — Step 1: client mengembalikan laptop
    // Status: aktif/confirmed/new → pengembalian
    // ─────────────────────────────────────────────────────────────────────────
    public function upload_foto_pengembalian($id)
    {
        helper(['gdrive_helper']);
        $session     = \Config\Services::session();
        $usession    = $session->get('sup_username');
        $UsersModel  = new \App\Models\UsersModel();
        $RentalModel = new \App\Models\RentalModel();

        // Guard: harus login
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Belum login.']);
        }

        $user_info = $UsersModel->find($usession['sup_user_id']);
        $isComp    = ($user_info['user_type'] ?? '') === 'company';
        $res       = staff_role_resource();
        $canFoto   = $isComp || in_array('rental_det_foto_pengembalian', $res);

        if (!$canFoto) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak punya izin untuk fitur ini.']);
        }

        $rental = $RentalModel->find($id);
        if (!$rental) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data rental tidak ditemukan.']);
        }

        // Hanya bisa jika status masih aktif (new/pending/confirmed)
        $allowedStatuses = ['new', 'pending', 'confirmed', 'aktif'];
        if (!in_array($rental['status'], $allowedStatuses)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Status rental tidak valid untuk proses ini. Status saat ini: ' . $rental['status']]);
        }

        // Validasi file
        $file = $this->request->getFile('foto_pengembalian_client');
        if (!$file || !$file->isValid()) {
            return $this->response->setJSON(['success' => false, 'message' => 'File foto tidak ditemukan atau tidak valid.']);
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            return $this->response->setJSON(['success' => false, 'message' => 'Ukuran file maksimal 5MB.']);
        }
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedTypes)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tipe file harus berupa gambar (jpg, png, gif, webp).']);
        }

        // Simpan file lokal
        $uploadPath = FCPATH . 'uploads/rentals/';
        $newName    = 'pengembalian_' . $id . '_' . time() . '.' . $file->getClientExtension();
        $file->move($uploadPath, $newName);

        // Upload ke Google Drive
        $folderId = !empty($rental['gdrive_folder_id']) ? $rental['gdrive_folder_id'] : '';
        if (empty($folderId)) {
            $clientName = ($rental['jenis_sewa'] === 'pribadi') ? ($rental['nama_pribadi'] ?? '') : ($rental['nama_perusahaan'] ?? '');
            $clientName = strtoupper(trim($clientName));
            $folderName = !empty($clientName) ? ($clientName . ' - ' . $rental['invoice_number']) : $rental['invoice_number'];
            $folderId = gdrive_get_or_create_folder($folderName);
            if (empty($folderId)) {
                $folderId = '1ZtWAHeWbClS3yPHwtSN4_ivC4IXAIOGc'; // absolute fallback
            } else {
                $RentalModel->update($id, ['gdrive_folder_id' => $folderId]);
            }
        }
        $gdriveFileName  = 'PENGEMBALIAN - ' . ($rental['invoice_number'] ?? 'R'.$id) . '.' . $file->getClientExtension();
        $gdriveFileId    = gdrive_upload_file($uploadPath . $newName, $gdriveFileName, $folderId);

        // Update database
        $updateData = [
            'foto_pengembalian_client' => $newName,
            'status'                   => 'pengembalian',
        ];
        if (!empty($gdriveFileId)) {
            $updateData['gdrive_foto_pengembalian_id'] = $gdriveFileId;
        }
        $RentalModel->update($id, $updateData);

        log_message('info', '[FotoPengembalian] rental_id=' . $id . ' file=' . $newName . ' gdrive=' . ($gdriveFileId ?? 'GAGAL'));

        return $this->response->setJSON([
            'success'  => true,
            'message'  => 'Foto pengembalian berhasil diupload. Status rental berubah menjadi Pengembalian.',
            'gdrive_id'=> $gdriveFileId ?? '',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Upload Foto Serah Terima (Kamera HP / Galeri) dari halaman Detail (#6037)
    // ─────────────────────────────────────────────────────────────────────────
    public function upload_foto_serah_terima($id)
    {
        $session     = \Config\Services::session();
        $usession    = $session->get('sup_username');
        $UsersModel  = new \App\Models\UsersModel();
        $RentalModel = new \App\Models\RentalModel();

        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Belum login.']);
        }

        $user_info = $UsersModel->find($usession['sup_user_id']);
        $userType  = $user_info['user_type'] ?? '';
        if (!in_array($userType, ['company', 'staff', 'superadmin'], true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak punya izin untuk fitur ini.']);
        }

        $rental = $RentalModel->find($id);
        if (!$rental) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data rental tidak ditemukan.']);
        }

        $file = $this->request->getFile('foto_serah_terima');
        if (!$file || !$file->isValid()) {
            return $this->response->setJSON(['success' => false, 'message' => 'File foto tidak ditemukan atau tidak valid.']);
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return $this->response->setJSON(['success' => false, 'message' => 'Ukuran file maksimal 10MB.']);
        }
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedTypes, true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tipe file harus berupa gambar (jpg, png, gif, webp).']);
        }

        $uploadDir = FCPATH . 'uploads/penyewa/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext     = $file->getClientExtension() ?: 'jpg';
        $newName = 'serah_terima_' . (int)$id . '_' . time() . '.' . $ext;
        $file->move($uploadDir, $newName);
        $relPath = 'uploads/penyewa/' . $newName;

        $existingPhotos = [];
        if (!empty($rental['foto_kirim'])) {
            $decoded = json_decode($rental['foto_kirim'], true);
            if (is_array($decoded)) {
                $existingPhotos = $decoded;
            } else {
                $existingPhotos[] = $rental['foto_kirim'];
            }
        }
        $existingPhotos[] = $relPath;

        $RentalModel->update($id, [
            'foto_kirim' => json_encode(array_values($existingPhotos)),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        helper(['activity_log']);
        if (function_exists('log_user_action')) {
            $clientName = ($rental['jenis_sewa'] === 'pribadi') ? ($rental['nama_pribadi'] ?? 'Client') : ($rental['nama_perusahaan'] ?? 'Client');
            log_user_action('Upload Foto Serah Terima', 'ci_rentals', $id, 'Upload foto serah terima (' . $newName . ') untuk ' . $clientName);
        }

        return $this->response->setJSON([
            'success'   => true,
            'message'   => 'Foto serah terima berhasil disimpan.',
            'photo_url' => base_url($relPath),
            'csrf_hash' => csrf_hash(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // FOTO TIBA GUDANG — Step 2: laptop sudah tiba di gudang
    // Status: pengembalian → selesai (completed)
    // ─────────────────────────────────────────────────────────────────────────
    public function upload_foto_gudang($id)
    {
        helper(['gdrive_helper']);
        $session     = \Config\Services::session();
        $usession    = $session->get('sup_username');
        $UsersModel  = new \App\Models\UsersModel();
        $RentalModel = new \App\Models\RentalModel();

        // Guard: harus login
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Belum login.']);
        }

        $user_info = $UsersModel->find($usession['sup_user_id']);
        $isComp    = ($user_info['user_type'] ?? '') === 'company';
        $res       = staff_role_resource();
        $canFoto   = $isComp || in_array('rental_det_foto_pengembalian', $res);

        if (!$canFoto) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak punya izin untuk fitur ini.']);
        }

        $rental = $RentalModel->find($id);
        if (!$rental) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data rental tidak ditemukan.']);
        }

        // Hanya bisa jika status pengembalian
        if ($rental['status'] !== 'pengembalian') {
            return $this->response->setJSON(['success' => false, 'message' => 'Status rental harus "pengembalian" untuk proses ini. Status saat ini: ' . $rental['status']]);
        }

        // Validasi file
        $file = $this->request->getFile('foto_tiba_gudang');
        if (!$file || !$file->isValid()) {
            return $this->response->setJSON(['success' => false, 'message' => 'File foto tidak ditemukan atau tidak valid.']);
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            return $this->response->setJSON(['success' => false, 'message' => 'Ukuran file maksimal 5MB.']);
        }
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedTypes)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tipe file harus berupa gambar (jpg, png, gif, webp).']);
        }

        // Simpan file lokal
        $uploadPath = FCPATH . 'uploads/rentals/';
        $newName    = 'tiba_gudang_' . $id . '_' . time() . '.' . $file->getClientExtension();
        $file->move($uploadPath, $newName);

        // Upload ke Google Drive
        $folderId = !empty($rental['gdrive_folder_id']) ? $rental['gdrive_folder_id'] : '';
        if (empty($folderId)) {
            $clientName = ($rental['jenis_sewa'] === 'pribadi') ? ($rental['nama_pribadi'] ?? '') : ($rental['nama_perusahaan'] ?? '');
            $clientName = strtoupper(trim($clientName));
            $folderName = !empty($clientName) ? ($clientName . ' - ' . $rental['invoice_number']) : $rental['invoice_number'];
            $folderId = gdrive_get_or_create_folder($folderName);
            if (empty($folderId)) {
                $folderId = '1ZtWAHeWbClS3yPHwtSN4_ivC4IXAIOGc'; // absolute fallback
            } else {
                $RentalModel->update($id, ['gdrive_folder_id' => $folderId]);
            }
        }
        $gdriveFileName  = 'TIBA GUDANG - ' . ($rental['invoice_number'] ?? 'R'.$id) . '.' . $file->getClientExtension();
        $gdriveFileId    = gdrive_upload_file($uploadPath . $newName, $gdriveFileName, $folderId);

        // Update database
        $updateData = [
            'foto_tiba_gudang' => $newName,
            'status'           => 'completed',
        ];
        if (!empty($gdriveFileId)) {
            $updateData['gdrive_foto_tiba_gudang_id'] = $gdriveFileId;
        }
        $RentalModel->update($id, $updateData);

        // Sync laptop unit status
        $this->syncLaptopUnitStatus($id);

        // Kirim pesan terima kasih pengembalian jika broadcast aktif (dan belum terkirim)
        $this->sendReturnNotification($rental);

        log_message('info', '[FotoGudang] rental_id=' . $id . ' file=' . $newName . ' gdrive=' . ($gdriveFileId ?? 'GAGAL'));

        return $this->response->setJSON([
            'success'  => true,
            'message'  => 'Foto tiba gudang berhasil diupload. Status rental berubah menjadi Selesai.',
            'gdrive_id'=> $gdriveFileId ?? '',
        ]);
    }

    private function syncLaptopUnitStatus($rentalId, $oldBarcode = null)
    {
        $db = \Config\Database::connect();
        
        $rental = $db->table('ci_rentals')->where('rental_id', $rentalId)->get()->getRowArray();
        if (!$rental) {
            return;
        }
        
        $rentalStatus = $rental['status'] ?? 'new';
        $newBarcode = $rental['barcode'] ?? null;
        
        $newBarcodes = !empty($newBarcode) ? array_filter(array_map('trim', explode(',', $newBarcode))) : [];
        $oldBarcodes = !empty($oldBarcode) ? array_filter(array_map('trim', explode(',', $oldBarcode))) : [];
        
        // Temukan semua barcode yang disewa oleh rental aktif lainnya
        $activeRentals = $db->table('ci_rentals')
            ->whereIn('status', ['new', 'confirmed', 'aktif', 'pengembalian', 'pending'])
            ->where('rental_id !=', $rentalId)
            ->where('barcode IS NOT NULL')
            ->where('barcode !=', '')
            ->get()
            ->getResultArray();
        
        $rentedBarcodes = [];
        foreach ($activeRentals as $ar) {
            $bList = array_filter(array_map('trim', explode(',', $ar['barcode'])));
            foreach ($bList as $b) {
                $rentedBarcodes[$b] = true;
            }
        }
        
        if (in_array($rentalStatus, ['new', 'confirmed', 'aktif', 'pengembalian', 'pending'])) {
            // Tandai barcode baru sebagai 'Disewa'
            if (!empty($newBarcodes)) {
                $db->table('ci_laptop_units')
                    ->whereIn('barcode', $newBarcodes)
                    ->update(['status' => 'Disewa']);
            }
            
            // Kembalikan barcode lama yang sudah tidak dipakai dan tidak disewa oleh rental aktif lainnya
            $toRelease = [];
            foreach ($oldBarcodes as $ob) {
                if (!in_array($ob, $newBarcodes) && !isset($rentedBarcodes[$ob])) {
                    $toRelease[] = $ob;
                }
            }
            if (!empty($toRelease)) {
                $db->table('ci_laptop_units')
                    ->whereIn('barcode', $toRelease)
                    ->update(['status' => 'Tersedia']);
            }
        } else {
            // Jika rental bertatus selain aktif (misal completed, new, dll.), kembalikan semua barcode (jika tidak disewa rental aktif lain)
            $toRelease = [];
            foreach (array_unique(array_merge($newBarcodes, $oldBarcodes)) as $b) {
                if (!isset($rentedBarcodes[$b])) {
                    $toRelease[] = $b;
                }
            }
            if (!empty($toRelease)) {
                $db->table('ci_laptop_units')
                    ->whereIn('barcode', $toRelease)
                    ->update(['status' => 'Tersedia']);
            }
        }
    }

    /**
     * Kirim chat WhatsApp terima kasih ke client saat pengembalian laptop selesai
     * Menggunakan template dari menu broadcast (ci_broadcast_config: laptop_kembali)
     */
    protected function sendReturnNotification(array $rental, string $barcode = ''): bool
    {
        try {
            $db = \Config\Database::connect();

            // 1. Cek konfigurasi broadcast laptop_kembali
            $cfg = $db->table('ci_broadcast_config')
                ->where('broadcast_key', 'laptop_kembali')
                ->where('is_active', 1)
                ->get()->getRowArray();

            if (!$cfg || empty(trim($cfg['template'] ?? ''))) {
                return false;
            }

            // 2. Tentukan nomor WhatsApp tujuan
            $rawPhone = trim($rental['whatsapp'] ?? '');
            if (empty($rawPhone) && !empty($rental['renter_id'])) {
                $user = $db->table('ci_erp_users')->select('contact_number')->where('user_id', $rental['renter_id'])->get()->getRowArray();
                $rawPhone = trim($user['contact_number'] ?? '');
            }
            if (empty($rawPhone)) {
                log_message('warning', '[sendReturnNotification] No phone number for rental_id: ' . ($rental['rental_id'] ?? '-'));
                return false;
            }

            // Normalisasi nomor HP (format 62...)
            $phone = preg_replace('/\D/', '', $rawPhone);
            if (substr($phone, 0, 1) === '0') {
                $phone = '62' . substr($phone, 1);
            } elseif (substr($phone, 0, 2) !== '62') {
                $phone = '62' . $phone;
            }

            // 3. Tentukan nama client
            $nama = trim($rental['nama_perusahaan'] ?? '');
            if (empty($nama)) $nama = trim($rental['nama_pribadi'] ?? '');
            if (empty($nama) && !empty($rental['renter_id'])) {
                $user = $db->table('ci_erp_users')->select('first_name, last_name')->where('user_id', $rental['renter_id'])->get()->getRowArray();
                if ($user) {
                    $nama = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                }
            }
            if (empty($nama)) $nama = 'Pelanggan';

            // 4. Tentukan nama laptop
            $laptopName = 'Laptop';
            $laptopId = $rental['laptop_id'] ?? null;
            if (!empty($laptopId)) {
                $lRow = $db->table('mas_laptop')->select('nama_laptop')->where('id', $laptopId)->get()->getRowArray();
                if (!empty($lRow['nama_laptop'])) {
                    $laptopName = $lRow['nama_laptop'];
                }
            }

            // 5. Cek anti-duplikasi hari ini (hindari spam jika dikirim berulang di hari yang sama)
            $cek = $db->query(
                "SELECT id FROM ci_broadcast_log 
                 WHERE broadcast_key = 'laptop_kembali' 
                   AND phone = ? 
                   AND status = 'success' 
                   AND DATE(sent_at) = CURDATE() 
                 LIMIT 1",
                [$phone]
            )->getRowArray();

            if ($cek) {
                log_message('info', "[sendReturnNotification] Already sent today to $phone");
                return true;
            }

            // 6. Siapkan variabel pengganti template
            $vars = [
                'nama'            => $nama,
                'invoice_number'  => $rental['invoice_number'] ?? '-',
                'barcode'         => !empty($barcode) ? $barcode : ($rental['barcode'] ?? '-'),
                'nama_laptop'     => $laptopName,
                'tanggal_kembali' => date('d/m/Y'),
                'jam_kembali'     => date('H:i'),
            ];

            $pesan = $cfg['template'];
            foreach ($vars as $k => $v) {
                $pesan = str_replace('{' . $k . '}', $v, $pesan);
            }

            // 7. Kirim pesan WA via sendWablasMessage
            $res = $this->sendWablasMessage($phone, $pesan);
            $is_success = false;
            if (is_array($res)) {
                if (isset($res['status']) && ($res['status'] === true || $res['status'] === 'true' || $res['status'] === 1)) {
                    $is_success = true;
                } elseif (isset($res['status']) && ($res['status'] === false || $res['status'] === 'false')) {
                    $is_success = false;
                } elseif (!isset($res['error'])) {
                    $is_success = true;
                }
            }

            // 8. Catat log pengiriman ke ci_broadcast_log
            $db->query(
                "INSERT INTO ci_broadcast_log (broadcast_key, phone, nama, status, response, sent_at) VALUES (?, ?, ?, ?, ?, NOW())",
                [
                    'laptop_kembali',
                    $phone,
                    $nama,
                    $is_success ? 'success' : 'failed',
                    is_string($res) ? $res : json_encode($res)
                ]
            );

            // 9. Jika sukses, simpan juga di bot_wa_history
            if ($is_success) {
                try {
                    $db->query(
                        "INSERT INTO bot_wa_history (phone, role, content) VALUES (?, 'assistant', ?)",
                        [$phone, $pesan]
                    );
                } catch (\Throwable $e) {}
            }

            log_message('info', "[sendReturnNotification] Sent return WA to $phone: " . ($is_success ? 'SUCCESS' : 'FAILED'));
            return $is_success;
        } catch (\Throwable $e) {
            log_message('error', '[sendReturnNotification] Error: ' . $e->getMessage());
            return false;
        }
    }

    // ─────────────────────────────────────────────────────────────
    // REFERRAL POINT MANAGEMENT METHODS
    // ─────────────────────────────────────────────────────────────
    public function add_referral_point()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            $post        = $this->request->getPost();
            $refName     = trim($post['referrer_name'] ?? '');
            $refPhone    = trim($post['referrer_phone'] ?? '');
            $refCode     = trim($post['referral_code'] ?? '');
            $points      = (int)($post['points'] ?? 1);
            $newClient   = trim($post['referred_client_name'] ?? '');

            if (empty($refName) || empty($refPhone)) {
                $Return['error'] = 'Nama dan Nomor WhatsApp pemberi referral wajib diisi.';
                return $this->response->setJSON($Return);
            }

            $db = \Config\Database::connect();
            $db->table('ci_client_referrals')->insert([
                'company_id'           => 2,
                'referrer_phone'       => $refPhone,
                'referrer_name'        => $refName,
                'referral_code'        => !empty($refCode) ? $refCode : $refPhone,
                'referred_client_name' => $newClient,
                'points'               => max(1, $points),
                'status'               => 'active',
                'created_at'           => date('Y-m-d H:i:s')
            ]);

            $Return['result']    = 'Poin referral berhasil ditambahkan.';
            $Return['csrf_hash'] = csrf_hash();

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    public function toggle_referral_status()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            $id     = (int)($this->request->getPost('id') ?? 0);
            $status = trim($this->request->getPost('status') ?? '');

            if ($id <= 0) {
                $Return['error'] = 'ID Referral tidak valid.';
                return $this->response->setJSON($Return);
            }

            $db = \Config\Database::connect();
            $newStatus = ($status === 'active') ? 'redeemed' : 'active';
            $db->table('ci_client_referrals')->where('id', $id)->update(['status' => $newStatus]);

            $Return['result']    = 'Status poin referral berhasil diperbarui.';
            $Return['new_status']= $newStatus;
            $Return['csrf_hash'] = csrf_hash();

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    public function delete_referral_point()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            $id = (int)($this->request->getPost('id') ?? 0);
            if ($id <= 0) {
                $Return['error'] = 'ID Referral tidak valid.';
                return $this->response->setJSON($Return);
            }

            $db = \Config\Database::connect();
            $db->table('ci_client_referrals')->where('id', $id)->delete();

            $Return['result']    = 'Data poin referral berhasil dihapus.';
            $Return['csrf_hash'] = csrf_hash();

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    // ── Override manual nilai "Total Deposit (Aktif)" — khusus Super Admin ──
    private function _depositOverridePath()
    {
        return FCPATH . '../../bot/deposit_override.json';
    }

    public function set_deposit_override()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => ''];

        try {
            $Return['csrf_hash'] = csrf_hash();

            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            $UsersModel = new \App\Models\UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'] ?? 0)->first();

            if (($user_info['user_type'] ?? '') !== 'company') {
                $Return['error'] = 'Hanya Super Admin yang bisa menyesuaikan nilai ini.';
                return $this->response->setJSON($Return);
            }

            $value = (float)($this->request->getPost('value') ?? 0);
            $data = [
                'active'     => true,
                'value'      => $value,
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by' => $usession['sup_user_id'] ?? null,
            ];

            $path = $this->_depositOverridePath();
            if (file_put_contents($path, json_encode($data)) === false) {
                $Return['error'] = 'Gagal menyimpan file di server.';
                return $this->response->setJSON($Return);
            }

            $Return['result']    = 'Nilai deposit manual berhasil disimpan.';
            $Return['csrf_hash'] = csrf_hash();

        } catch (\Throwable $e) {
            // DEBUG SEMENTARA - hapus baris getMessage() ini setelah masalah ketemu
            $Return['error'] = 'Server error: ' . $e->getMessage() . ' (line ' . $e->getLine() . ' di ' . basename($e->getFile()) . ')';
        }

        return $this->response->setJSON($Return);
    }

    public function reset_deposit_override()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => ''];

        try {
            $Return['csrf_hash'] = csrf_hash();

            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            $UsersModel = new \App\Models\UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'] ?? 0)->first();

            if (($user_info['user_type'] ?? '') !== 'company') {
                $Return['error'] = 'Hanya Super Admin yang bisa menyesuaikan nilai ini.';
                return $this->response->setJSON($Return);
            }

            $data = [
                'active'     => false,
                'value'      => 0,
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by' => $usession['sup_user_id'] ?? null,
            ];

            $path = $this->_depositOverridePath();
            if (file_put_contents($path, json_encode($data)) === false) {
                $Return['error'] = 'Gagal menyimpan file di server.';
                return $this->response->setJSON($Return);
            }

            $Return['result']    = 'Total Deposit dikembalikan ke perhitungan otomatis.';
            $Return['csrf_hash'] = csrf_hash();

        } catch (\Throwable $e) {
            // DEBUG SEMENTARA - hapus baris getMessage() ini setelah masalah ketemu
            $Return['error'] = 'Server error: ' . $e->getMessage() . ' (line ' . $e->getLine() . ' di ' . basename($e->getFile()) . ')';
        }

        return $this->response->setJSON($Return);
    }

    public function delete_deposit($rental_id = null)
    {
        try {
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            $UsersModel = new \App\Models\UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'] ?? 0)->first();

            if (($user_info['user_type'] ?? '') !== 'company') {
                return $this->response->setJSON(['success' => false, 'message' => 'Hanya Super Admin yang bisa menghapus data deposit.']);
            }

            $rental_id = (int)$rental_id;
            if ($rental_id <= 0) {
                return $this->response->setJSON(['success' => false, 'message' => 'Rental ID tidak valid.']);
            }

            $RentalModel = new RentalModel();
            $rental = $RentalModel->find($rental_id);
            if (!$rental) {
                return $this->response->setJSON(['success' => false, 'message' => 'Data rental tidak ditemukan.']);
            }

            $RentalModel->update($rental_id, [
                'jumlah_deposit'  => 0,
                'status_deposit'  => 'sudah',
            ]);

            return $this->response->setJSON(['success' => true, 'message' => 'Data deposit berhasil dihapus.']);

        } catch (\Throwable $e) {
            return $this->response->setJSON(['success' => false, 'message' => 'Server error: ' . $e->getMessage() . ' (line ' . $e->getLine() . ')']);
        }
    }

    public function update_partial_payment($rental_id = null)
    {
        try {
            $session  = \Config\Services::session();
            $usession = $session->get('sup_username');
            $UsersModel = new \App\Models\UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'] ?? 0)->first();

            if (!in_array(($user_info['user_type'] ?? ''), ['company', 'staff'])) {
                return $this->response->setJSON(['success' => false, 'message' => 'Anda tidak memiliki akses untuk mengubah status pembayaran.']);
            }

            $rental_id = (int)$rental_id;
            if ($rental_id <= 0) {
                return $this->response->setJSON(['success' => false, 'message' => 'Rental ID tidak valid.']);
            }

            $amount = (float)($this->request->getPost('amount') ?? 0);
            $totalPriceRef = (float)($this->request->getPost('total_price') ?? 0);

            if ($amount < 0) {
                return $this->response->setJSON(['success' => false, 'message' => 'Jumlah tidak boleh negatif.']);
            }

            $RentalModel = new RentalModel();
            $rental = $RentalModel->find($rental_id);
            if (!$rental) {
                return $this->response->setJSON(['success' => false, 'message' => 'Data rental tidak ditemukan.']);
            }

            // Tentukan status_pembayaran otomatis berdasarkan perbandingan jumlah dibayar vs total biaya
            if ($amount <= 0) {
                $statusBayar = 'belum';
            } elseif ($totalPriceRef > 0 && $amount >= $totalPriceRef) {
                $statusBayar = 'sudah';
            } else {
                $statusBayar = 'sebagian';
            }

            $RentalModel->update($rental_id, [
                'jumlah_dibayar'    => $amount,
                'status_pembayaran' => $statusBayar,
            ]);

            // Sinkronkan ke ci_invoices juga (Invoice Payments baca statusnya dari sini, bukan dari ci_rentals)
            try {
                $db = \Config\Database::connect();
                $invoiceStatus = ($statusBayar === 'sudah') ? 1 : 0;
                $db->table('ci_invoices')->where('rental_id', $rental_id)->update(['status' => $invoiceStatus]);
            } catch (\Throwable $e) {
                log_message('error', 'update_partial_payment: gagal sinkron ci_invoices rental_id=' . $rental_id . ': ' . $e->getMessage());
            }

            return $this->response->setJSON([
                'success'           => true,
                'message'           => 'Status pembayaran berhasil diperbarui.',
                'status_pembayaran' => $statusBayar,
                'jumlah_dibayar'    => $amount,
                'csrf_hash'         => csrf_hash(),
            ]);

        } catch (\Throwable $e) {
            return $this->response->setJSON(['success' => false, 'message' => 'Server error: ' . $e->getMessage() . ' (line ' . $e->getLine() . ')']);
        }
    }

    /**
     * POST erp/rentals/block-renter/{rental_id}
     * Memblokir penyewa agar admin tahu penyewa tidak boleh diproses (#6026).
     */
    public function blockRenter($rental_id = 0)
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sesi berakhir.']);
        }

        $rentalId = (int) $rental_id;
        $alasan   = trim((string) ($this->request->getPost('alasan') ?? ''));
        $db       = \Config\Database::connect();

        $db->query("CREATE TABLE IF NOT EXISTS ci_rental_blacklist (
            id INT AUTO_INCREMENT PRIMARY KEY,
            rental_id INT DEFAULT 0,
            nama VARCHAR(191) NOT NULL,
            nik VARCHAR(64) DEFAULT '',
            whatsapp VARCHAR(50) DEFAULT '',
            alasan TEXT DEFAULT NULL,
            blocked_by INT DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_wa (whatsapp),
            INDEX idx_nik (nik),
            INDEX idx_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $rental = $db->table('ci_rentals')->where('rental_id', $rentalId)->get()->getRowArray();
        if (!$rental) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data sewa tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }

        $nama = trim((string) ($rental['nama_pribadi'] ?: ($rental['nama_perusahaan'] ?: 'Pelanggan')));
        $nik  = trim((string) ($rental['nik_pribadi'] ?? ''));
        $wa   = preg_replace('/\D/', '', (string) ($rental['whatsapp'] ?? ''));

        $db->table('ci_rental_blacklist')->insert([
            'rental_id'  => $rentalId,
            'nama'       => $nama,
            'nik'        => $nik,
            'whatsapp'   => $wa,
            'alasan'     => $alasan !== '' ? $alasan : 'Diblokir oleh admin dari Rent Plan',
            'blocked_by' => (int) ($usession['sup_user_id'] ?? 0),
            'is_active'  => 1,
        ]);

        return $this->response->setJSON([
            'success'   => true,
            'message'   => "Penyewa {$nama} berhasil diblokir.",
            'csrf_hash' => csrf_hash(),
        ]);
    }

    /**
     * POST erp/rentals/unblock-renter/{blacklist_id}
     * Membuka blokir penyewa dari daftar blacklist (#6026).
     */
    public function unblockRenter($blacklist_id = 0)
    {
        $session = \Config\Services::session();
        if (!$session->get('sup_username')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sesi berakhir.']);
        }

        $id = (int) $blacklist_id;
        $db = \Config\Database::connect();
        if ($db->tableExists('ci_rental_blacklist')) {
            $db->table('ci_rental_blacklist')->where('id', $id)->update(['is_active' => 0]);
        }

        return $this->response->setJSON([
            'success'   => true,
            'message'   => 'Blokir penyewa berhasil dibuka.',
            'csrf_hash' => csrf_hash(),
        ]);
    }
}

