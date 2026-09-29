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
                    commission_rate DECIMAL(10,2) NOT NULL DEFAULT 5.00,
                    points INT NOT NULL DEFAULT 0,
                    status VARCHAR(20) NOT NULL DEFAULT 'active',
                    notes TEXT DEFAULT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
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

    public function index()
    {
        [$usession, $user_info] = $this->_auth();
        if (!$usession) {
            return redirect()->to(site_url('erp/login'));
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

        return view('erp/referrals/index', $data);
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
                'commission_amount'    => round($dealAmount * 0.05, 2),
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
}
