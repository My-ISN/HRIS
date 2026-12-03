<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\ReferrersModel;
use App\Models\ClientReferralsModel;

class Referrals extends BaseController
{
    protected $session;
    protected $db;

    public function __construct()
    {
        $this->session = \Config\Services::session();
        $this->db = \Config\Database::connect();
    }

    private function _auth()
    {
        if (!$this->session->has('sup_username')) {
            return [null, null];
        }
        $usession = $this->session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'] ?? 0)->first();
        return [$usession, $user_info];
    }

    private function _canAccess($user_info)
    {
        if (!$user_info) return false;
        if (in_array($user_info['user_type'], ['company', 'super_user', 'superadmin'])) {
            return true;
        }
        $resources = staff_role_resource();
        return in_array('rent_plan', $resources) 
            || in_array('rental1', $resources) 
            || in_array('crm_leads1', $resources) 
            || in_array('crm_customers1', $resources);
    }

    /**
     * Hitung komisi yang BERHAK untuk tiap baris referral milik satu mitra.
     *
     * Sewa perusahaan memakai termin bulanan (ci_rental_billings), sehingga komisi
     * TIDAK boleh dihitung dari total kontrak (deal_amount): kontrak 6 bulan akan
     * langsung membengkakkan fee menjadi jutaan padahal baru 1 termin yang lunas.
     * Komisi tumbuh mengikuti dana yang benar-benar masuk:
     *   rate% x SUM(nilai bersih termin berstatus 'paid')
     *
     * Nilai bersih = nilai sewa, BUKAN kode unik / biaya admin gateway. Baris termin
     * yang sudah dibayar sering tercatat lebih tinggi sedikit (kode unik transfer);
     * selisih kecil (<= 1% dari harga termin normal) dibuang dari dasar komisi.
     *
     * Fallback: bila referral tidak punya baris billing sama sekali (closing manual /
     * fee flat lama), pakai perilaku lama deal_amount x rate agar tidak rusak.
     *
     * @return array{by_id: array, paid_billing: array, total_all: float, total_pending: float, total_paid: float, total_ready: float}
     */
    private function _commissionEntitlements($refId, $refCode, $rate)
    {
        $rate = (float)$rate;
        if ($rate <= 0) {
            $rate = 7.00;
        }

        $result = [
            'by_id'         => [],
            'paid_billing'  => [],
            'total_all'     => 0.0,
            'total_pending' => 0.0,
            'total_paid'    => 0.0,
            'total_ready'   => 0.0,
        ];

        $rows = [];
        try {
            $rows = $this->db->query("
                SELECT cr.id                AS referral_id,
                       cr.deal_amount       AS deal_amount,
                       cr.commission_amount AS stored_commission,
                       cr.commission_status AS commission_status,
                       b.billing_id         AS billing_id,
                       b.amount             AS billing_amount,
                       b.status             AS billing_status
                FROM ci_client_referrals cr
                LEFT JOIN ci_rental_billings b ON b.rental_id = cr.referred_rental_id
                WHERE (cr.referrer_id = ? OR cr.referral_code = ?)
                  AND cr.stage != 'batal'
                ORDER BY cr.id, b.period_no
            ", [(int)$refId, (string)$refCode])->getResultArray();
        } catch (\Throwable $e) {
            $rows = [];
        }

        $grouped = [];
        foreach ($rows as $row) {
            $id = (int)$row['referral_id'];
            if (!isset($grouped[$id])) {
                $grouped[$id] = [
                    'deal_amount'       => (float)$row['deal_amount'],
                    'stored_commission' => (float)$row['stored_commission'],
                    'commission_status' => strtolower((string)($row['commission_status'] ?? 'pending')),
                    'billings'          => [],
                ];
            }
            if (!empty($row['billing_id'])) {
                $grouped[$id]['billings'][] = [
                    'amount' => (float)$row['billing_amount'],
                    'status' => strtolower((string)$row['billing_status']),
                ];
            }
        }

        foreach ($grouped as $id => $info) {
            $paidTotal = 0.0;

            if (!empty($info['billings'])) {
                // Harga termin normal = nilai yang paling sering muncul pada rental ini.
                $freq  = [];
                $modal = 0.0;
                foreach ($info['billings'] as $b) {
                    $k = number_format($b['amount'], 2, '.', '');
                    $freq[$k] = ($freq[$k] ?? 0) + 1;
                    if ($b['amount'] > $modal) {
                        $modal = $b['amount'];
                    }
                }
                $terbanyak = 0;
                foreach ($freq as $k => $n) {
                    if ($n > $terbanyak) {
                        $terbanyak = $n;
                        $modal     = (float)$k;
                    }
                }

                $netTotal = 0.0;
                foreach ($info['billings'] as $b) {
                    if ($b['status'] !== 'paid') {
                        continue;
                    }
                    $paidTotal += $b['amount'];

                    // Buang kode unik / biaya gateway: hanya selisih kecil di atas harga normal.
                    $selisih = $b['amount'] - $modal;
                    $net     = ($modal > 0 && $selisih > 0 && $selisih <= 0.01 * $modal) ? $modal : $b['amount'];
                    $netTotal += $net;
                }

                $amount = round($netTotal * $rate / 100, 2);
            } else {
                // Tanpa billing: pertahankan perilaku lama agar referral lain tidak rusak.
                $amount = round($info['deal_amount'] * $rate / 100, 2);
            }

            // Baris yang sudah dibayar / dibatalkan memakai nilai tersimpan (settled).
            $display = in_array($info['commission_status'], ['paid', 'cancelled'], true)
                ? $info['stored_commission']
                : $amount;

            $result['by_id'][$id]        = $display;
            $result['paid_billing'][$id] = $paidTotal;
            $result['total_all']        += $display;

            if ($info['commission_status'] === 'paid') {
                $result['total_paid'] += $display;
            } elseif ($info['commission_status'] === 'cancelled') {
                // Dibatalkan: tidak menambah kewajiban.
            } else {
                $result['total_pending'] += $display;
                $result['total_ready']   += $display;
            }
        }

        return $result;
    }

    private function _ensureTables()
    {
        try {
            if (!$this->db->tableExists('ci_referrers')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS ci_referrers (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    company_id INT NOT NULL DEFAULT 2,
                    referral_code VARCHAR(50) NOT NULL UNIQUE,
                    name VARCHAR(150) NOT NULL,
                    phone VARCHAR(50) NOT NULL,
                    email VARCHAR(100) DEFAULT NULL,
                    category VARCHAR(50) NOT NULL DEFAULT 'partner',
                    bank_name VARCHAR(50) DEFAULT NULL,
                    bank_account_number VARCHAR(50) DEFAULT NULL,
                    bank_account_holder VARCHAR(150) DEFAULT NULL,
                    commission_type VARCHAR(20) NOT NULL DEFAULT 'percentage',
                    commission_rate DECIMAL(10,2) NOT NULL DEFAULT 7.00,
                    points INT NOT NULL DEFAULT 0,
                    status VARCHAR(20) NOT NULL DEFAULT 'active',
                    notes TEXT DEFAULT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            } else {
                $refFields = $this->db->getFieldNames('ci_referrers');
                if (!in_array('user_id', $refFields)) {
                    $this->db->query("ALTER TABLE ci_referrers ADD COLUMN user_id INT NOT NULL DEFAULT 0 AFTER company_id, ADD INDEX (user_id)");
                }
                // Pastikan komisi default untuk mitra adalah 7%
                $this->db->query("UPDATE ci_referrers SET commission_rate = 7.00 WHERE commission_rate < 7.00 AND commission_type = 'percentage'");
            }

            if (!$this->db->tableExists('ci_client_referrals')) {
                $this->db->query("CREATE TABLE IF NOT EXISTS ci_client_referrals (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    company_id INT NOT NULL DEFAULT 2,
                    referrer_id INT NOT NULL DEFAULT 0,
                    referrer_phone VARCHAR(50) NOT NULL,
                    referrer_name VARCHAR(150) NOT NULL,
                    referrer_user_id INT DEFAULT 0,
                    referral_code VARCHAR(50) NOT NULL,
                    referred_rental_id INT DEFAULT 0,
                    referred_client_name VARCHAR(150) DEFAULT NULL,
                    lead_phone VARCHAR(50) DEFAULT NULL,
                    order_number VARCHAR(50) DEFAULT NULL,
                    deal_amount DECIMAL(15,2) DEFAULT 0.00,
                    commission_amount DECIMAL(15,2) DEFAULT 0.00,
                    commission_status VARCHAR(20) DEFAULT 'pending',
                    stage VARCHAR(30) DEFAULT 'sewa',
                    channel VARCHAR(50) DEFAULT 'link',
                    points INT DEFAULT 1,
                    status VARCHAR(20) DEFAULT 'active',
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            } else {
                $fields = $this->db->getFieldNames('ci_client_referrals');
                if (!in_array('referrer_id', $fields)) {
                    $this->db->query("ALTER TABLE ci_client_referrals ADD COLUMN referrer_id INT NOT NULL DEFAULT 0 AFTER company_id");
                }
                if (!in_array('lead_phone', $fields)) {
                    $this->db->query("ALTER TABLE ci_client_referrals ADD COLUMN lead_phone VARCHAR(50) DEFAULT NULL AFTER referred_client_name");
                }
                if (!in_array('order_number', $fields)) {
                    $this->db->query("ALTER TABLE ci_client_referrals ADD COLUMN order_number VARCHAR(50) DEFAULT NULL AFTER lead_phone");
                }
                if (!in_array('deal_amount', $fields)) {
                    $this->db->query("ALTER TABLE ci_client_referrals ADD COLUMN deal_amount DECIMAL(15,2) DEFAULT 0.00 AFTER order_number");
                }
                if (!in_array('commission_amount', $fields)) {
                    $this->db->query("ALTER TABLE ci_client_referrals ADD COLUMN commission_amount DECIMAL(15,2) DEFAULT 0.00 AFTER deal_amount");
                }
                if (!in_array('commission_status', $fields)) {
                    $this->db->query("ALTER TABLE ci_client_referrals ADD COLUMN commission_status VARCHAR(20) DEFAULT 'pending' AFTER commission_amount");
                }
                if (!in_array('stage', $fields)) {
                    $this->db->query("ALTER TABLE ci_client_referrals ADD COLUMN stage VARCHAR(30) DEFAULT 'sewa' AFTER commission_status");
                }
                if (!in_array('channel', $fields)) {
                    $this->db->query("ALTER TABLE ci_client_referrals ADD COLUMN channel VARCHAR(50) DEFAULT 'link' AFTER stage");
                }
                if (!in_array('updated_at', $fields)) {
                    $this->db->query("ALTER TABLE ci_client_referrals ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
                }
            }
        } catch (\Throwable $e) {
            log_message('error', '[Referrals::_ensureTables] Error: ' . $e->getMessage());
        }
    }

    /**
     * Halaman Publik Program Referral 7% Komisi Fee
     * Diakses dari website utama https://istanakomputer.com/ atau link promosi.
     * Jika sudah login -> langsung redirect ke erp/referrals (dashboard referral mitra).
     * Jika belum login -> tampilkan landing page 7% + tombol 1-klik "Login dengan Gmail".
     */
    public function public_page()
    {
        [$usession, $user_info] = $this->_auth();
        if ($usession) {
            return redirect()->to(site_url('erp/referrals'));
        }

        $this->_ensureTables();
        $SystemModel = new SystemModel();
        try {
            $xin_system = $SystemModel->where('setting_id', 1)->first();
        } catch (\Throwable $e) {
            $xin_system = ['application_name' => 'Istana Komputer'];
        }

        $data = [
            'title'             => 'Program Referral 7% Komisi Fee Sewa Laptop | ' . ($xin_system['application_name'] ?? 'Istana Komputer'),
            'xin_system'        => $xin_system,
            'google_login_url'  => site_url('erp/auth/googlelogin?redirect=referral'),
            'regular_login_url' => site_url('erp/login?redirect=referral'),
        ];

        return view('public/referral_landing', $data);
    }

    public function index()
    {
        [$usession, $user_info] = $this->_auth();
        if (!$usession) {
            return redirect()->to(site_url('referral'));
        }

        // Jika user adalah customer (klien/pelanggan), langsung tampilkan dashboard referral klien
        if (($user_info['user_type'] ?? '') === 'customer') {
            return $this->my_referrals();
        }

        if (!$this->_canAccess($user_info)) {
            return redirect()->to(site_url('erp/desk'))->with('error', 'Akses ke menu Referral CRM ditolak.');
        }

        $this->_ensureTables();

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        // 1. Hitung Ringkasan Statistik
        $totalReferrers = $this->db->table('ci_referrers')
            ->where('status', 'active')
            ->countAllResults();

        $referralQuery = $this->db->table('ci_client_referrals')
            ->where('referral_code !=', '-')
            ->where('referral_code !=', '');

        $totalLeads = $referralQuery->countAllResults(false);

        $closingRow = $this->db->table('ci_client_referrals')
            ->select('COUNT(id) as total_closing, SUM(COALESCE(deal_amount, 0)) as total_omzet, SUM(COALESCE(commission_amount, 0)) as total_commission, SUM(points) as total_points')
            ->where('referral_code !=', '-')
            ->where('referral_code !=', '')
            ->groupStart()
                ->where('referred_rental_id >', 0)
                ->orWhereIn('stage', ['sewa', 'selesai'])
            ->groupEnd()
            ->where('stage !=', 'batal')
            ->get()->getRow();

        $totalClosing    = $closingRow ? (int)$closingRow->total_closing : 0;
        $totalOmzet      = $closingRow ? (float)$closingRow->total_omzet : 0.0;
        $totalCommission = $closingRow ? (float)$closingRow->total_commission : 0.0;
        $totalPoints     = $closingRow ? (int)$closingRow->total_points : 0;

        $conversionRate  = ($totalLeads > 0) ? round(($totalClosing / $totalLeads) * 100, 1) : 0;

        // 2. Data Referrer dengan Agregasi
        $referrers = $this->db->query("
            SELECT 
                ref.*,
                COUNT(cr.id) as leads_count,
                SUM(CASE WHEN cr.referred_rental_id > 0 OR cr.stage IN ('sewa', 'selesai') THEN 1 ELSE 0 END) as closing_count,
                SUM(CASE WHEN cr.stage != 'batal' THEN COALESCE(cr.deal_amount, 0) ELSE 0 END) as omzet_total,
                SUM(COALESCE(cr.commission_amount, 0)) as commission_total
            FROM ci_referrers ref
            LEFT JOIN ci_client_referrals cr ON cr.referrer_id = ref.id AND cr.referral_code != '-'
            GROUP BY ref.id
            ORDER BY omzet_total DESC, closing_count DESC, ref.id DESC
        ")->getResultArray();

        // 3. Data Transaksi & Lead Referral
        $transactions = $this->db->query("
            SELECT 
                cr.*,
                ref.name as ref_master_name,
                ref.phone as ref_master_phone,
                ref.category as ref_category,
                r.invoice_number as rent_invoice,
                r.nama_pribadi as rent_client_name,
                r.whatsapp as rent_client_phone,
                r.laptop_id as rent_laptop,
                r.status as rent_status,
                r.lama_sewa as rent_days
            FROM ci_client_referrals cr
            LEFT JOIN ci_referrers ref ON ref.id = cr.referrer_id
            LEFT JOIN ci_rentals r ON r.rental_id = cr.referred_rental_id
            WHERE cr.referral_code != '-' AND cr.referral_code != ''
            ORDER BY cr.id DESC
            LIMIT 300
        ")->getResultArray();

        // 4. Base URL Referral Public Link
        $publicRentalUrl = site_url('rental-public');

        $data = [
            'title'               => 'CRM Referral | ' . ($xin_system['application_name'] ?? 'HRIS'),
            'breadcrumbs'         => 'CRM Referral',
            'path_url'            => 'referrals',
            'sub_path_url'        => 'referrals',
            'user_info'           => $user_info,
            'xin_system'          => $xin_system,
            'total_referrers'     => $totalReferrers,
            'total_leads'         => $totalLeads,
            'total_closing'       => $totalClosing,
            'conversion_rate'     => $conversionRate,
            'total_omzet'         => $totalOmzet,
            'total_commission'    => $totalCommission,
            'total_points'        => $totalPoints,
            'referrers'           => $referrers,
            'transactions'        => $transactions,
            'public_rental_url'   => $publicRentalUrl,
        ];

        $data['subview'] = view('erp/referrals/index', $data);
        return view('erp/layout/layout_main', $data);
    }

    /**
     * Dashboard Referral & Fee untuk Klien Perusahaan / Mitra
     * Link share profesional tanpa '/public': site_url('sewa?ref=KODE')
     */
    public function my_referrals()
    {
        [$usession, $user_info] = $this->_auth();
        if (!$usession) {
            return redirect()->to(site_url('erp/login'));
        }

        $this->_ensureTables();

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $userId = (int)($user_info['user_id'] ?? 0);
        $userPhone = trim($user_info['contact_number'] ?? '');
        $userEmail = trim($user_info['email'] ?? '');
        $userName = !empty($user_info['company_name']) ? trim($user_info['company_name']) : trim(($user_info['first_name'] ?? '') . ' ' . ($user_info['last_name'] ?? ''));
        if (empty($userName)) {
            $userName = 'Client #' . $userId;
        }

        // Cari atau buat record referrer untuk akun ini
        $ReferrersModel = new ReferrersModel();
        $referrer = null;
        if ($userId > 0) {
            $referrer = $ReferrersModel->where('user_id', $userId)->first();
        }
        if (!$referrer && !empty($userPhone)) {
            $referrer = $ReferrersModel->where('phone', $userPhone)->first();
            if ($referrer && empty($referrer['user_id'])) {
                $ReferrersModel->update($referrer['id'], ['user_id' => $userId]);
            }
        }
        if (!$referrer && !empty($userEmail)) {
            $referrer = $ReferrersModel->where('email', $userEmail)->first();
            if ($referrer && empty($referrer['user_id'])) {
                $ReferrersModel->update($referrer['id'], ['user_id' => $userId]);
            }
        }

        // Jika belum ada, auto-generate kode referral unik & insert
        if (!$referrer) {
            $cleanName = strtoupper(preg_replace('/[^a-zA-Z]/', '', $userName));
            $prefix = (strlen($cleanName) >= 3) ? substr($cleanName, 0, 4) : 'REF';
            $codeCandidate = 'REF-' . $prefix . $userId;
            $existCode = $ReferrersModel->where('referral_code', $codeCandidate)->first();
            if ($existCode) {
                $codeCandidate = 'REF-' . $prefix . mt_rand(100, 999);
            }

            $newRefId = $ReferrersModel->insert([
                'company_id'          => 2,
                'user_id'             => $userId,
                'referral_code'       => $codeCandidate,
                'name'                => $userName,
                'phone'               => $userPhone ?: ($userEmail ?: '08' . mt_rand(10000000, 99999999)),
                'email'               => $userEmail ?: null,
                'category'            => 'client',
                'commission_type'     => 'percentage',
                'commission_rate'     => 7.00,
                'points'              => 0,
                'status'              => 'active',
                'notes'               => 'Auto generated for portal user #' . $userId,
                'created_at'          => date('Y-m-d H:i:s'),
            ]);

            $referrer = $ReferrersModel->find($newRefId);
        }

        $refId   = (int)$referrer['id'];
        $refCode = $referrer['referral_code'];

        // Statistik Performa Referral & Fee
        $summaryRow = $this->db->query("
            SELECT 
                COUNT(cr.id) as total_leads,
                SUM(CASE WHEN cr.referred_rental_id > 0 OR cr.stage IN ('sewa', 'selesai') THEN 1 ELSE 0 END) as total_closing,
                SUM(CASE WHEN cr.stage != 'batal' THEN COALESCE(cr.deal_amount, 0) ELSE 0 END) as total_omzet,
                SUM(cr.points) as total_points
            FROM ci_client_referrals cr
            WHERE (cr.referrer_id = ? OR cr.referral_code = ?)
              AND cr.referral_code != '-' AND cr.referral_code != ''
        ", [$refId, $refCode])->getRow();

        $totalLeads         = $summaryRow ? (int)$summaryRow->total_leads : 0;
        $totalClosing       = $summaryRow ? (int)$summaryRow->total_closing : 0;
        $totalOmzet         = $summaryRow ? (float)$summaryRow->total_omzet : 0.0;
        $totalPoints        = $summaryRow ? (int)$summaryRow->total_points : 0;

        // Komisi berhak dihitung dari TERMIN SEWA YANG SUDAH LUNAS (bukan total kontrak).
        $ent = $this->_commissionEntitlements($refId, $refCode, (float)($referrer['commission_rate'] ?? 7.00));

        $totalCommission    = (float)$ent['total_all'];
        $commissionPending  = (float)$ent['total_pending'];
        $commissionPaid     = (float)$ent['total_paid'];
        $totalReady         = (float)$ent['total_ready'];

        // Riwayat Penarikan Dana Komisi
        $payouts = [];
        $totalWithdrawn = 0.0;
        try {
            $payouts = $this->db->query("
                SELECT * FROM ci_commission_payouts
                WHERE referrer_id = ? OR user_id = ?
                ORDER BY id DESC
            ", [$refId, $userId])->getResultArray() ?: [];

            foreach ($payouts as $p) {
                if (in_array($p['status'], ['pending', 'approved', 'success', 'processing_flip'], true)) {
                    $totalWithdrawn += (float)$p['amount'];
                }
            }
        } catch (\Throwable $e) {
            $payouts = [];
        }

        $availableBalance = max(0, $totalReady - $totalWithdrawn);

        // Data Transaksi Teman / Referral
        $transactions = $this->db->query("
            SELECT 
                cr.*,
                r.invoice_number as rent_invoice,
                r.nama_pribadi as rent_client_name,
                r.whatsapp as rent_client_phone,
                r.laptop_id as rent_laptop,
                r.status as rent_status,
                r.lama_sewa as rent_days,
                r.created_at as rental_date
            FROM ci_client_referrals cr
            LEFT JOIN ci_rentals r ON r.rental_id = cr.referred_rental_id
            WHERE (cr.referrer_id = ? OR cr.referral_code = ?)
              AND cr.referral_code != '-' AND cr.referral_code != ''
            ORDER BY cr.id DESC
        ", [$refId, $refCode])->getResultArray();

        // Tampilkan fee per referral sesuai komisi berhak (termin lunas), bukan nilai tersimpan lama.
        foreach ($transactions as $k => $tr) {
            $tid = (int)($tr['id'] ?? 0);
            if (isset($ent['by_id'][$tid])) {
                $transactions[$k]['commission_amount']  = $ent['by_id'][$tid];
                $transactions[$k]['paid_billing_total'] = $ent['paid_billing'][$tid] ?? 0.0;
            }
        }

        // Link Share Ramah & Elegan (BUKAN /public)
        // Link utama sewa: site_url('sewa?ref=' . $refCode)
        $shareUrl = site_url('sewa') . '?ref=' . urlencode($refCode);
        $shortUrl = site_url('ref/' . urlencode($refCode));
        $qrUrl    = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' . urlencode($shortUrl);

        $data = [
            'title'               => 'Referral & Fee Komisi | ' . ($xin_system['application_name'] ?? 'HRIS'),
            'breadcrumbs'         => 'Referral & Fee Komisi',
            'path_url'            => 'my_referrals',
            'sub_path_url'        => 'my_referrals',
            'user_info'           => $user_info,
            'xin_system'          => $xin_system,
            'referrer'            => $referrer,
            'share_url'           => $shareUrl,
            'short_url'           => $shortUrl,
            'qr_url'              => $qrUrl,
            'total_leads'         => $totalLeads,
            'total_closing'       => $totalClosing,
            'total_omzet'         => $totalOmzet,
            'total_commission'    => $totalCommission,
            'commission_pending'  => $commissionPending,
            'commission_paid'     => $commissionPaid,
            'total_ready'         => $totalReady,
            'available_balance'   => $availableBalance,
            'total_withdrawn'     => $totalWithdrawn,
            'payouts'             => $payouts,
            'total_points'        => $totalPoints,
            'transactions'        => $transactions,
        ];

        $data['subview'] = view('erp/referrals/client_dashboard', $data);
        return view('erp/layout/layout_main', $data);
    }

    /**
     * AJAX Update Rekening Pencairan Fee (Portal Client)
     */
    public function update_my_bank()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();
        if (!$usession) {
            $Return['error'] = 'Sesi telah berakhir, silakan login kembali.';
            return $this->response->setJSON($Return);
        }

        $userId = (int)($user_info['user_id'] ?? 0);
        $bankName   = trim($this->request->getPost('bank_name') ?? '');
        $bankNumber = trim($this->request->getPost('bank_account_number') ?? '');
        $bankHolder = trim($this->request->getPost('bank_account_holder') ?? '');

        if (empty($bankName) || empty($bankNumber) || empty($bankHolder)) {
            $Return['error'] = 'Nama Bank, Nomor Rekening, dan Atas Nama Rekening wajib diisi.';
            return $this->response->setJSON($Return);
        }

        // Pagar: hanya bank/e-wallet yang dikenali Flip yang boleh disimpan.
        // Tanpa ini, nama bank salah ketik membuat pencairan gagal di sisi Flip.
        $flipService = new \App\Libraries\FlipService();
        if (!$flipService->getBankCode($bankName)) {
            $Return['error'] = 'Bank "' . $bankName . '" tidak dikenali. Silakan pilih dari daftar bank/e-wallet Flip.';
            return $this->response->setJSON($Return);
        }

        $ReferrersModel = new ReferrersModel();
        $ref = $ReferrersModel->where('user_id', $userId)->first();
        if (!$ref) {
            $userPhone = trim($user_info['contact_number'] ?? '');
            if (!empty($userPhone)) {
                $ref = $ReferrersModel->where('phone', $userPhone)->first();
            }
        }

        if (!$ref) {
            $Return['error'] = 'Data mitra referral Anda belum ditemukan.';
            return $this->response->setJSON($Return);
        }

        try {
            $ReferrersModel->update($ref['id'], [
                'bank_name'           => $bankName,
                'bank_account_number' => $bankNumber,
                'bank_account_holder' => $bankHolder,
                'user_id'             => $userId
            ]);

            $Return['result']    = 'Informasi rekening pencairan fee berhasil diperbarui.';
            $Return['csrf_hash'] = csrf_hash();
        } catch (\Throwable $e) {
            $Return['error'] = 'Gagal menyimpan: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    /**
     * AJAX Tambah Referrer Baru
     */
    public function create_referrer()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();
        if (!$usession || !$this->_canAccess($user_info)) {
            $Return['error'] = 'Akses ditolak.';
            return $this->response->setJSON($Return);
        }

        $post = $this->request->getPost();
        $name = trim($post['name'] ?? '');
        $phone = trim($post['phone'] ?? '');
        $email = trim($post['email'] ?? '');
        $code = trim($post['referral_code'] ?? '');
        $category = trim($post['category'] ?? 'partner');
        $commRate = (float)($post['commission_rate'] ?? 5.00);
        $commType = in_array($post['commission_type'] ?? '', ['percentage', 'fixed']) ? $post['commission_type'] : 'percentage';
        $bankName = trim($post['bank_name'] ?? '');
        $bankNo   = trim($post['bank_account_number'] ?? '');
        $bankHolder = trim($post['bank_account_holder'] ?? '');
        $notes    = trim($post['notes'] ?? '');

        if (empty($name) || empty($phone)) {
            $Return['error'] = 'Nama dan Nomor WhatsApp mitra referral wajib diisi.';
            return $this->response->setJSON($Return);
        }

        // Generate kode jika kosong
        if (empty($code)) {
            $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $name), 0, 4));
            if (strlen($prefix) < 3) $prefix = 'REF';
            $code = $prefix . mt_rand(100, 999);
        } else {
            $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $code));
        }

        // Cek duplikasi kode
        $ReferrersModel = new ReferrersModel();
        $existing = $ReferrersModel->where('referral_code', $code)->first();
        if ($existing) {
            $Return['error'] = 'Kode referral "' . $code . '" sudah digunakan. Silakan gunakan kode lain.';
            return $this->response->setJSON($Return);
        }

        try {
            $ReferrersModel->insert([
                'company_id'          => 2,
                'referral_code'       => $code,
                'name'                => $name,
                'phone'               => $phone,
                'email'               => $email ?: null,
                'category'            => $category,
                'bank_name'           => $bankName ?: null,
                'bank_account_number' => $bankNo ?: null,
                'bank_account_holder' => $bankHolder ?: null,
                'commission_type'     => $commType,
                'commission_rate'     => $commRate,
                'points'              => 0,
                'status'              => 'active',
                'notes'               => $notes ?: null,
                'created_at'          => date('Y-m-d H:i:s'),
            ]);

            $Return['result']    = 'Mitra Referrer ' . $name . ' berhasil ditambahkan dengan kode: ' . $code;
            $Return['csrf_hash'] = csrf_hash();
        } catch (\Throwable $e) {
            $Return['error'] = 'Gagal menyimpan: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    /**
     * AJAX Get Referrer Detail
     */
    public function get_referrer($id = null)
    {
        [$usession, $user_info] = $this->_auth();
        if (!$usession || !$this->_canAccess($user_info)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
        }

        $ReferrersModel = new ReferrersModel();
        $ref = $ReferrersModel->find((int)$id);
        if (!$ref) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data mitra tidak ditemukan.']);
        }

        $ref['share_url'] = site_url('rental-public') . '?ref=' . urlencode($ref['referral_code']);
        $ref['qr_url']    = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' . urlencode($ref['share_url']);

        return $this->response->setJSON(['success' => true, 'data' => $ref]);
    }

    /**
     * AJAX Update Referrer
     */
    public function update_referrer()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();
        if (!$usession || !$this->_canAccess($user_info)) {
            $Return['error'] = 'Akses ditolak.';
            return $this->response->setJSON($Return);
        }

        $post = $this->request->getPost();
        $id   = (int)($post['id'] ?? 0);
        $name = trim($post['name'] ?? '');
        $phone = trim($post['phone'] ?? '');
        $email = trim($post['email'] ?? '');
        $category = trim($post['category'] ?? 'partner');
        $commRate = (float)($post['commission_rate'] ?? 5.00);
        $commType = in_array($post['commission_type'] ?? '', ['percentage', 'fixed']) ? $post['commission_type'] : 'percentage';
        $bankName = trim($post['bank_name'] ?? '');
        $bankNo   = trim($post['bank_account_number'] ?? '');
        $bankHolder = trim($post['bank_account_holder'] ?? '');
        $status   = in_array($post['status'] ?? '', ['active', 'inactive']) ? $post['status'] : 'active';
        $notes    = trim($post['notes'] ?? '');

        if ($id <= 0 || empty($name) || empty($phone)) {
            $Return['error'] = 'Data tidak lengkap atau ID tidak valid.';
            return $this->response->setJSON($Return);
        }

        $ReferrersModel = new ReferrersModel();
        $current = $ReferrersModel->find($id);
        if (!$current) {
            $Return['error'] = 'Data mitra tidak ditemukan.';
            return $this->response->setJSON($Return);
        }

        try {
            $ReferrersModel->update($id, [
                'name'                => $name,
                'phone'               => $phone,
                'email'               => $email ?: null,
                'category'            => $category,
                'bank_name'           => $bankName ?: null,
                'bank_account_number' => $bankNo ?: null,
                'bank_account_holder' => $bankHolder ?: null,
                'commission_type'     => $commType,
                'commission_rate'     => $commRate,
                'status'              => $status,
                'notes'               => $notes ?: null,
            ]);

            $Return['result']    = 'Data mitra ' . $name . ' berhasil diperbarui.';
            $Return['csrf_hash'] = csrf_hash();
        } catch (\Throwable $e) {
            $Return['error'] = 'Gagal menyimpan: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    /**
     * AJAX Delete Referrer
     */
    public function delete_referrer()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();
        if (!$usession || !$this->_canAccess($user_info)) {
            $Return['error'] = 'Akses ditolak.';
            return $this->response->setJSON($Return);
        }

        $id = (int)($this->request->getPost('id') ?? 0);
        if ($id <= 0) {
            $Return['error'] = 'ID tidak valid.';
            return $this->response->setJSON($Return);
        }

        try {
            $ReferrersModel = new ReferrersModel();
            $ReferrersModel->delete($id);

            $Return['result']    = 'Data mitra referrer berhasil dihapus.';
            $Return['csrf_hash'] = csrf_hash();
        } catch (\Throwable $e) {
            $Return['error'] = 'Gagal menghapus: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    /**
     * AJAX Toggle Point Status
     */
    public function toggle_status()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();
        if (!$usession || !$this->_canAccess($user_info)) {
            $Return['error'] = 'Akses ditolak.';
            return $this->response->setJSON($Return);
        }

        $id = (int)($this->request->getPost('id') ?? 0);
        $status = trim($this->request->getPost('status') ?? '');

        if ($id <= 0) {
            $Return['error'] = 'ID tidak valid.';
            return $this->response->setJSON($Return);
        }

        try {
            $newStatus = ($status === 'active') ? 'redeemed' : 'active';
            $this->db->table('ci_client_referrals')->where('id', $id)->update(['status' => $newStatus]);

            $Return['result']     = 'Status poin referral berhasil diubah menjadi ' . $newStatus . '.';
            $Return['new_status'] = $newStatus;
            $Return['csrf_hash']  = csrf_hash();
        } catch (\Throwable $e) {
            $Return['error'] = 'Gagal update status: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    /**
     * AJAX Update Commission Status / Payout
     */
    public function update_commission()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();
        if (!$usession || !$this->_canAccess($user_info)) {
            $Return['error'] = 'Akses ditolak.';
            return $this->response->setJSON($Return);
        }

        $id = (int)($this->request->getPost('id') ?? 0);
        $amount = (float)($this->request->getPost('commission_amount') ?? 0);
        $status = trim($this->request->getPost('commission_status') ?? 'pending');

        if ($id <= 0) {
            $Return['error'] = 'ID transaksi tidak valid.';
            return $this->response->setJSON($Return);
        }

        try {
            $this->db->table('ci_client_referrals')->where('id', $id)->update([
                'commission_amount' => $amount,
                'commission_status' => $status
            ]);

            $Return['result']    = 'Status komisi berhasil diperbarui.';
            $Return['csrf_hash'] = csrf_hash();
        } catch (\Throwable $e) {
            $Return['error'] = 'Gagal menyimpan komisi: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    /**
     * AJAX Delete Referral Transaction / Point
     */
    public function delete_point()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();
        if (!$usession || !$this->_canAccess($user_info)) {
            $Return['error'] = 'Akses ditolak.';
            return $this->response->setJSON($Return);
        }

        $id = (int)($this->request->getPost('id') ?? 0);
        if ($id <= 0) {
            $Return['error'] = 'ID tidak valid.';
            return $this->response->setJSON($Return);
        }

        try {
            $this->db->table('ci_client_referrals')->where('id', $id)->delete();
            $Return['result']    = 'Data referral berhasil dihapus.';
            $Return['csrf_hash'] = csrf_hash();
        } catch (\Throwable $e) {
            $Return['error'] = 'Gagal menghapus: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    /**
     * Tambah Poin Referral Manual (Backward compatibility)
     */
    public function add_point()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();
        if (!$usession || !$this->_canAccess($user_info)) {
            $Return['error'] = 'Akses ditolak.';
            return $this->response->setJSON($Return);
        }

        $post      = $this->request->getPost();
        $refName   = trim($post['referrer_name'] ?? '');
        $refPhone  = trim($post['referrer_phone'] ?? '');
        $refCode   = trim($post['referral_code'] ?? '');
        $points    = (int)($post['points'] ?? 1);
        $newClient = trim($post['referred_client_name'] ?? '');
        $dealAmount= (float)($post['deal_amount'] ?? 0);

        if (empty($refName) || empty($refPhone)) {
            $Return['error'] = 'Nama dan Nomor WhatsApp pemberi referral wajib diisi.';
            return $this->response->setJSON($Return);
        }

        try {
            $ReferrersModel = new ReferrersModel();
            $cleanCode = !empty($refCode) ? $refCode : $refPhone;
            $refMaster = $ReferrersModel->where('referral_code', $cleanCode)->orWhere('phone', $refPhone)->first();
            if (!$refMaster) {
                $refId = $ReferrersModel->insert([
                    'company_id'    => 2,
                    'referral_code' => $cleanCode,
                    'name'          => $refName,
                    'phone'         => $refPhone,
                    'category'      => 'partner',
                    'points'        => $points,
                    'status'        => 'active',
                    'created_at'    => date('Y-m-d H:i:s')
                ]);
            } else {
                $refId = $refMaster['id'];
                $cleanCode = $refMaster['referral_code'];
                $ReferrersModel->update($refId, ['points' => (int)$refMaster['points'] + $points]);
            }

            $ClientReferralsModel = new ClientReferralsModel();
            $ClientReferralsModel->insert([
                'company_id'           => 2,
                'referrer_id'          => $refId,
                'referrer_phone'       => $refPhone,
                'referrer_name'        => $refName,
                'referrer_user_id'     => 0,
                'referral_code'        => $cleanCode,
                'referred_rental_id'   => 0,
                'referred_client_name' => $newClient,
                'deal_amount'          => $dealAmount,
                'commission_amount'    => round($dealAmount * 0.07, 2),
                'stage'                => 'sewa',
                'channel'              => 'manual_code',
                'points'               => max(1, $points),
                'status'               => 'active',
                'created_at'           => date('Y-m-d H:i:s')
            ]);

            $Return['result']    = 'Poin referral berhasil ditambahkan.';
            $Return['csrf_hash'] = csrf_hash();
        } catch (\Throwable $e) {
            $Return['error'] = 'Gagal menyimpan: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    /**
     * AJAX Ajukan Penarikan Dana Komisi (Portal Klien)
     */
    public function request_payout()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();
        if (!$usession) {
            $Return['error'] = 'Sesi telah berakhir, silakan login kembali.';
            return $this->response->setJSON($Return);
        }

        $userId = (int)($user_info['user_id'] ?? 0);
        $amount = (float)($this->request->getPost('amount') ?? 0);
        $bankName   = trim($this->request->getPost('bank_name') ?? '');
        $bankNumber = trim($this->request->getPost('bank_account_number') ?? '');
        $bankHolder = trim($this->request->getPost('bank_account_holder') ?? '');

        if ($amount < 10000) {
            $Return['error'] = 'Jumlah penarikan minimal Rp 10.000.';
            return $this->response->setJSON($Return);
        }

        $ReferrersModel = new ReferrersModel();
        $ref = $ReferrersModel->where('user_id', $userId)->first();
        if (!$ref) {
            $userPhone = trim($user_info['contact_number'] ?? '');
            if (!empty($userPhone)) {
                $ref = $ReferrersModel->where('phone', $userPhone)->first();
            }
        }

        if (!$ref) {
            $Return['error'] = 'Data mitra referral Anda belum ditemukan.';
            return $this->response->setJSON($Return);
        }

        // Simpan / update rekening jika diisi
        if (!empty($bankName) && !empty($bankNumber) && !empty($bankHolder)) {
            $ReferrersModel->update($ref['id'], [
                'bank_name'           => $bankName,
                'bank_account_number' => $bankNumber,
                'bank_account_holder' => $bankHolder,
            ]);
            $ref['bank_name'] = $bankName;
            $ref['bank_account_number'] = $bankNumber;
            $ref['bank_account_holder'] = $bankHolder;
        }

        $finalBankName   = $ref['bank_name'] ?? '';
        $finalBankNumber = $ref['bank_account_number'] ?? '';
        $finalBankHolder = $ref['bank_account_holder'] ?? '';

        if (empty($finalBankName) || empty($finalBankNumber) || empty($finalBankHolder)) {
            $Return['error'] = 'Informasi rekening bank penerima belum lengkap. Silakan isi rekening terlebih dahulu.';
            return $this->response->setJSON($Return);
        }

        $refId   = (int)$ref['id'];
        $refCode = $ref['referral_code'];

        // Saldo berhak: hanya dari termin sewa yang sudah LUNAS (bukan total kontrak)
        $ent = $this->_commissionEntitlements($refId, $refCode, (float)($ref['commission_rate'] ?? 7.00));
        $totalReady = (float)$ent['total_ready'];

        $payoutsRow = $this->db->query("
            SELECT SUM(CASE WHEN status IN ('pending', 'approved', 'success', 'processing_flip') THEN amount ELSE 0 END) as total_withdrawn
            FROM ci_commission_payouts
            WHERE referrer_id = ? OR user_id = ?
        ", [$refId, $userId])->getRow();
        $totalWithdrawn = $payoutsRow ? (float)$payoutsRow->total_withdrawn : 0.0;

        $availableBalance = max(0, $totalReady - $totalWithdrawn);

        if ($amount > $availableBalance) {
            $Return['error'] = 'Jumlah penarikan (Rp ' . number_format($amount, 0, ',', '.') . ') melebihi saldo komisi yang siap ditarik (Rp ' . number_format($availableBalance, 0, ',', '.') . ').';
            return $this->response->setJSON($Return);
        }

        // Resolusi kode bank Flip lewat satu sumber (FlipService), tanpa fallback diam-diam
        $flipService = new \App\Libraries\FlipService();
        $bankCode    = $flipService->getBankCode($finalBankName);

        if (!$bankCode) {
            $Return['error'] = 'Bank "' . $finalBankName . '" tidak dikenali oleh sistem transfer Flip. Silakan pilih bank/e-wallet dari daftar pada form Ubah Rekening.';
            return $this->response->setJSON($Return);
        }

        $payoutCode = 'WD-KOM-' . date('YmdHis') . '-' . rand(100, 999);

        try {
            $this->db->table('ci_commission_payouts')->insert([
                'user_id'             => $userId,
                'referrer_id'         => $refId,
                'payout_code'         => $payoutCode,
                'amount'              => $amount,
                'bank_name'           => $finalBankName,
                'bank_code'           => $bankCode,
                'account_number'      => $finalBankNumber,
                'account_holder_name' => $finalBankHolder,
                'status'              => 'pending',
                'requested_at'        => date('Y-m-d H:i:s'),
                'notes'               => 'Pengajuan penarikan dana komisi referral via portal klien',
                'created_at'          => date('Y-m-d H:i:s'),
            ]);

            $Return['result'] = 'Pengajuan penarikan dana komisi sebesar Rp ' . number_format($amount, 0, ',', '.') . ' berhasil dikirim. Menunggu persetujuan Owner/Admin.';
            $Return['csrf_hash'] = csrf_hash();
        } catch (\Throwable $e) {
            $Return['error'] = 'Gagal memproses penarikan: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    /**
     * AJAX Approval 1-Klik Penarikan Komisi via Flip (Super Admin / Owner)
     */
    public function approve_payout()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();
        if (!$usession) {
            $Return['error'] = 'Sesi telah berakhir, silakan login kembali.';
            return $this->response->setJSON($Return);
        }

        $roleId   = (int)($user_info['user_role_id'] ?? 0);
        $userType = $user_info['user_type'] ?? '';
        $userId   = (int)($user_info['user_id'] ?? 0);
        $isAdmin  = ($userType === 'company' || $userType === 'super_user' || $userType === 'superadmin' || $userType === 'super_admin' || $roleId === 1 || $userId === 152 || $userId === 2);

        if (!$isAdmin) {
            $Return['error'] = 'Anda tidak memiliki hak akses untuk menyetujui penarikan dana.';
            return $this->response->setJSON($Return);
        }

        $payoutId = (int)($this->request->getPost('payout_id') ?? $this->request->getPost('id') ?? 0);
        if (!$payoutId) {
            $Return['error'] = 'ID penarikan tidak valid.';
            return $this->response->setJSON($Return);
        }

        $payout = $this->db->table('ci_commission_payouts')->where('id', $payoutId)->get()->getRowArray();
        if (!$payout) {
            $Return['error'] = 'Data penarikan dana tidak ditemukan.';
            return $this->response->setJSON($Return);
        }

        if ($payout['status'] !== 'pending') {
            $Return['error'] = 'Pengajuan penarikan ini sudah diproses sebelumnya (Status: ' . $payout['status'] . ').';
            return $this->response->setJSON($Return);
        }

        // Validasi saldo berhak terbaru: komisi hanya dari termin sewa yang sudah lunas.
        $payoutRefId = (int)($payout['referrer_id'] ?? 0);
        $payoutUserId = (int)($payout['user_id'] ?? 0);
        $refRow = $payoutRefId > 0
            ? $this->db->table('ci_referrers')->where('id', $payoutRefId)->get()->getRowArray()
            : null;

        $ent = $this->_commissionEntitlements(
            $payoutRefId,
            (string)($refRow['referral_code'] ?? ''),
            (float)($refRow['commission_rate'] ?? 7.00)
        );

        $otherRow = $this->db->query("
            SELECT SUM(amount) as total_lain
            FROM ci_commission_payouts
            WHERE (referrer_id = ? OR user_id = ?)
              AND id != ?
              AND status IN ('pending', 'approved', 'success', 'processing_flip')
        ", [$payoutRefId, $payoutUserId, $payoutId])->getRow();
        $saldoTersisa = (float)$ent['total_ready'] - (float)($otherRow->total_lain ?? 0);

        if ((float)$payout['amount'] > $saldoTersisa + 0.009) {
            $Return['error'] = 'Penarikan Rp ' . number_format((float)$payout['amount'], 0, ',', '.')
                . ' melebihi saldo komisi berhak (termin sewa lunas) Rp ' . number_format(max(0, $saldoTersisa), 0, ',', '.') . '.';
            return $this->response->setJSON($Return);
        }

        $method = strtolower(trim((string)($this->request->getPost('method') ?? 'flip')));
        if (!in_array($method, ['flip', 'manual'], true)) {
            $method = 'flip';
        }

        // Jika ACC Manual / Cash (tanpa Flip)
        if ($method === 'manual') {
            $affected = $this->db->table('ci_commission_payouts')
                ->where('id', $payoutId)
                ->where('status', 'pending')
                ->update([
                    'status'       => 'success',
                    'processed_at' => date('Y-m-d H:i:s'),
                    'processed_by' => $userId,
                    'notes'        => 'Disetujui & dicairkan manual / cash (tanpa Flip) oleh Admin.',
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
            if (!$affected || $this->db->affectedRows() === 0) {
                $Return['error'] = 'Pengajuan penarikan ini sudah atau sedang diproses oleh permintaan lain.';
                return $this->response->setJSON($Return);
            }

            // Tandai komisi referral terkait sudah lunas agar tidak bisa diajukan penarikan ulang
            $refCodeStr = (string)($refRow['referral_code'] ?? '');
            $updBuilder = $this->db->table('ci_client_referrals')
                ->whereIn('commission_status', ['pending', 'ready']);
            if ($payoutRefId > 0 && $refCodeStr !== '') {
                $updBuilder->groupStart()
                    ->where('referrer_id', $payoutRefId)
                    ->orWhere('referral_code', $refCodeStr)
                    ->groupEnd();
            } else {
                $updBuilder->where('referrer_id', $payoutRefId);
            }
            $updBuilder->update(['commission_status' => 'paid']);

            $Return['result']    = 'Pencairan komisi sebesar Rp ' . number_format((float)$payout['amount'], 0, ',', '.') . ' berhasil disetujui (Manual / Cash).';
            $Return['csrf_hash'] = csrf_hash();
            return $this->response->setJSON($Return);
        }

        // Transisi status atomik untuk mencegah race condition / double transfer
        $affected = $this->db->table('ci_commission_payouts')
            ->where('id', $payoutId)
            ->where('status', 'pending')
            ->update([
                'status'     => 'processing_flip',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        if (!$affected || $this->db->affectedRows() === 0) {
            $Return['error'] = 'Pengajuan penarikan ini sudah atau sedang diproses oleh permintaan lain.';
            return $this->response->setJSON($Return);
        }

        // Eksekusi Flip Disbursement
        $secretKey  = env('FLIP_SECRET_KEY', '');
        if (empty($secretKey)) {
            $comp = $this->db->table('ci_erp_company_settings')->where('company_id', 2)->get()->getRowArray();
            $secretKey = $comp['flip_api_key'] ?? '';
        }

        $isProduction = env('FLIP_IS_PRODUCTION', false);
        $baseUrl = ($isProduction === true || $isProduction === 'true') 
            ? 'https://bigflip.id/api/v2' 
            : 'https://bigflip.id/big_sandbox_api/v2';

        // Idempotency key deterministik berbasis payout code / ID untuk mencegah duplikasi di Flip
        $idempotencyKey = 'payout_' . (!empty($payout['payout_code']) ? $payout['payout_code'] : ('WD-' . $payoutId));
        $endpoints = ['/disbursements', '/disbursement', '/money-transfer/disbursements'];

        $rawResponse = null;
        $usedEndpoint = null;
        $httpCode = 0;

        foreach ($endpoints as $ep) {
            $ch = curl_init($baseUrl . $ep);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_USERPWD        => $secretKey . ':',
                CURLOPT_POSTFIELDS     => http_build_query([
                    'bank_code'      => $payout['bank_code'],
                    'account_number' => $payout['account_number'],
                    'amount'         => (int)$payout['amount'],
                    'remark'         => substr('Komisi ' . $payout['account_holder_name'], 0, 18),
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
            if ($httpCode !== 404) break;
        }

        $flipResponse = json_decode($rawResponse);

        if (!$flipResponse || !isset($flipResponse->id)) {
            $this->db->table('ci_commission_payouts')->where('id', $payoutId)->update([
                'status'     => 'pending',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $errMsg = isset($flipResponse->errors) ? json_encode($flipResponse->errors) : ($rawResponse ?: 'Response tidak valid dari Flip');
            return $this->response->setJSON([
                'error'     => 'Transfer Flip gagal: ' . $errMsg,
                'csrf_hash' => csrf_hash()
            ]);
        }

        $flipStatus = isset($flipResponse->status) ? strtoupper($flipResponse->status) : '';
        if ($flipStatus === 'FAILED' || $flipStatus === 'CANCELLED') {
            $reason = $flipResponse->reason ?? 'Transfer ditolak Flip';
            $this->db->table('ci_commission_payouts')->where('id', $payoutId)->update([
                'status'     => 'rejected',
                'notes'      => ($payout['notes'] ? $payout['notes'] . ' | ' : '') . 'Flip: ' . $reason,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            return $this->response->setJSON([
                'error'     => 'Transfer Flip gagal: ' . $reason,
                'csrf_hash' => csrf_hash()
            ]);
        }

        // Sukses / Pending di Flip
        $finalStatus = ($flipStatus === 'DONE' || $flipStatus === 'SUCCESS') ? 'success' : 'processing_flip';
        $receiptUrl  = $flipResponse->receipt ?? null;

        $this->db->table('ci_commission_payouts')->where('id', $payoutId)->update([
            'status'           => $finalStatus,
            'flip_id'          => $flipResponse->id,
            'flip_status'      => $flipStatus,
            'flip_receipt_url' => $receiptUrl,
            'processed_at'     => date('Y-m-d H:i:s'),
            'processed_by'     => $userId,
            'notes'            => 'Transfer berhasil dieksekusi via Flip. ID: ' . $flipResponse->id
        ]);

        // Tandai referal terkait jadi paid agar tidak bisa diajukan penarikan ulang
        $refCodeStr = (string)($refRow['referral_code'] ?? '');
        $updBuilder = $this->db->table('ci_client_referrals')
            ->whereIn('commission_status', ['pending', 'ready']);
        if ($payoutRefId > 0 && $refCodeStr !== '') {
            $updBuilder->groupStart()
                ->where('referrer_id', $payoutRefId)
                ->orWhere('referral_code', $refCodeStr)
                ->groupEnd();
        } else {
            $updBuilder->where('referrer_id', $payout['referrer_id']);
        }
        $updBuilder->update(['commission_status' => 'paid']);

        $Return['result']    = 'Transfer dana komisi sebesar Rp ' . number_format($payout['amount'], 0, ',', '.') . ' berhasil disetujui dan dieksekusi via Flip!';
        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }

    /**
     * AJAX Tolak Penarikan Dana Komisi (Super Admin / Owner)
     */
    public function reject_payout()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();
        if (!$usession) {
            $Return['error'] = 'Sesi telah berakhir, silakan login kembali.';
            return $this->response->setJSON($Return);
        }

        $roleId   = (int)($user_info['user_role_id'] ?? 0);
        $userType = $user_info['user_type'] ?? '';
        $userId   = (int)($user_info['user_id'] ?? 0);
        $isAdmin  = ($userType === 'company' || $userType === 'super_user' || $userType === 'superadmin' || $userType === 'super_admin' || $roleId === 1 || $userId === 152 || $userId === 2);

        if (!$isAdmin) {
            $Return['error'] = 'Anda tidak memiliki hak akses untuk menolak penarikan dana.';
            return $this->response->setJSON($Return);
        }

        $payoutId = (int)($this->request->getPost('payout_id') ?? $this->request->getPost('id') ?? 0);
        $reason   = trim($this->request->getPost('reason') ?? 'Ditolak oleh admin');

        $payout = $this->db->table('ci_commission_payouts')->where('id', $payoutId)->get()->getRowArray();
        if (!$payout) {
            $Return['error'] = 'Data penarikan dana tidak ditemukan.';
            return $this->response->setJSON($Return);
        }

        if ($payout['status'] !== 'pending') {
            $Return['error'] = 'Pengajuan penarikan ini sudah diproses sebelumnya.';
            return $this->response->setJSON($Return);
        }

        $this->db->table('ci_commission_payouts')->where('id', $payoutId)->update([
            'status'       => 'rejected',
            'processed_at' => date('Y-m-d H:i:s'),
            'processed_by' => $userId,
            'notes'        => $reason
        ]);

        $Return['result']    = 'Pengajuan penarikan dana komisi berhasil ditolak.';
        $Return['csrf_hash'] = csrf_hash();
        return $this->response->setJSON($Return);
    }
}
