<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Libraries\FlipService;
use App\Models\SystemModel;
use App\Models\UsersModel;

class AutoPayments extends BaseController
{
    protected FlipService $flipService;

    public function __construct()
    {
        $this->flipService = new FlipService();
    }

    /**
     * Helper cek user login
     */
    protected function _getUser()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return null;
        }
        $usession = $session->get('sup_username');
        $usersModel = new UsersModel();
        return $usersModel->where('user_id', $usession['sup_user_id'])->first();
    }

    /**
     * Dapatkan Company ID aktif
     */
    protected function _getCompanyId(): int
    {
        $user = $this->_getUser();
        if (!$user) return 2;
        return (int)($user['company_id'] ?? 2);
    }

    /**
     * Halaman Utama: Dashboard & Manajemen Pembayaran Otomatis
     */
    public function index()
    {
        $user = $this->_getUser();
        if (!$user) {
            return redirect()->to(site_url('erp/login'))->with('err_not_logged_in', 'Silakan login terlebih dahulu.');
        }

        if ($user['user_type'] === 'customer') {
            return redirect()->to(site_url('erp/desk'))->with('unauthorized_module', 'Akses ditolak.');
        }

        $companyId = $this->_getCompanyId();
        $db = \Config\Database::connect();
        $this->flipService->ensureTablesExist();

        // 1. Ambil Data Jadwal Pembayaran
        $payments = $db->table('ci_auto_payments')
            ->where('company_id', $companyId)
            ->orderBy('execution_day', 'ASC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        // 2. Ambil Riwayat Log Eksekusi Terakhir (50 data)
        $logs = $db->table('ci_auto_payment_logs l')
            ->select('l.*, p.name as payment_name, p.category as payment_category')
            ->join('ci_auto_payments p', 'l.auto_payment_id = p.id', 'left')
            ->where('l.company_id', $companyId)
            ->orderBy('l.id', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();

        // 3. Statistik Ringkasan
        $currentMonth = date('Y-m');
        $todayDay     = (int)date('j');

        $activePayments = array_filter($payments, fn($p) => (int)$p['is_active'] === 1);
        $totalEstimatedMonthly = array_sum(array_column($activePayments, 'amount'));

        $successQuery = $db->table('ci_auto_payment_logs')
            ->selectSum('amount')
            ->where('company_id', $companyId)
            ->where('status', 'success')
            ->like('executed_at', $currentMonth, 'after')
            ->get()->getRowArray();
        $totalSuccessMonth = (float)($successQuery['amount'] ?? 0);

        // Hitung berapa tagihan aktif yang belum dieksekusi di bulan berjalan
        $pendingDueCount = 0;
        foreach ($activePayments as $p) {
            $lastEx = $p['last_executed_at'] ? date('Y-m', strtotime($p['last_executed_at'])) : '';
            if ($lastEx !== $currentMonth) {
                $pendingDueCount++;
            }
        }

        // Saldo Flip Bisnis (jika API aktif & whitelisted)
        $flipBalance = $this->flipService->getBalance();

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data = [
            'title'                 => 'Pembayaran Otomatis Flip | ' . ($xin_system['application_name'] ?? 'HRIS'),
            'path_url'              => 'auto_payments',
            'breadcrumbs'           => 'Pembayaran Otomatis',
            'payments'              => $payments,
            'logs'                  => $logs,
            'bank_list'             => $this->flipService->getBankList(),
            'categories'            => ['Air PDAM', 'Internet & WiFi', 'Listrik PLN', 'Sewa Kantor', 'Langganan Software', 'Kebersihan & Keamanan', 'Lainnya'],
            'stats'                 => [
                'flip_balance'      => $flipBalance,
                'total_estimated'   => $totalEstimatedMonthly,
                'total_success'     => $totalSuccessMonth,
                'pending_count'     => $pendingDueCount,
                'total_scheduled'   => count($payments),
                'today_day'         => $todayDay,
            ],
            'user_info'             => $user,
        ];

        $data['subview'] = view('erp/auto_payments/index', $data);
        return view('erp/layout/layout_main', $data);
    }

    /**
     * Simpan / Perbarui Jadwal Pembayaran
     */
    public function save()
    {
        $user = $this->_getUser();
        if (!$user) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $id             = (int)($this->request->getPost('id') ?? 0);
        $companyId      = $this->_getCompanyId();
        $name           = trim((string)$this->request->getPost('name'));
        $category       = trim((string)$this->request->getPost('category') ?: 'Lainnya');
        $rawAmount      = preg_replace('/[^0-9]/', '', (string)$this->request->getPost('amount'));
        $amount         = (float)$rawAmount;
        $executionDay   = (int)$this->request->getPost('execution_day');
        $bankCode       = strtolower(trim((string)$this->request->getPost('bank_code')));
        $accountNumber  = preg_replace('/[^0-9]/', '', (string)$this->request->getPost('account_number'));
        $recipientName  = trim((string)$this->request->getPost('recipient_name'));
        $notes          = trim((string)$this->request->getPost('notes'));
        $isActive       = (int)($this->request->getPost('is_active') ?? 1);

        if (empty($name)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Nama pembayaran wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }
        if ($amount < 10000) {
            return $this->response->setJSON(['status' => false, 'message' => 'Nominal pembayaran minimal Rp 10.000.', 'csrf_hash' => csrf_hash()]);
        }
        if ($executionDay < 1 || $executionDay > 31) {
            return $this->response->setJSON(['status' => false, 'message' => 'Tanggal eksekusi harus antara 1 s/d 31.', 'csrf_hash' => csrf_hash()]);
        }
        if (empty($bankCode) || empty($accountNumber)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Bank tujuan dan nomor rekening wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $db = \Config\Database::connect();
        $this->flipService->ensureTablesExist();

        $saveData = [
            'company_id'      => $companyId,
            'name'            => $name,
            'category'        => $category,
            'amount'          => $amount,
            'execution_day'   => $executionDay,
            'bank_code'       => $bankCode,
            'account_number'  => $accountNumber,
            'recipient_name'  => $recipientName,
            'notes'           => $notes,
            'is_active'       => $isActive,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            $db->table('ci_auto_payments')->where('id', $id)->where('company_id', $companyId)->update($saveData);
            $msg = 'Jadwal pembayaran otomatis berhasil diperbarui.';
        } else {
            $saveData['created_at'] = date('Y-m-d H:i:s');
            $db->table('ci_auto_payments')->insert($saveData);
            $id = $db->insertID();
            $msg = 'Jadwal pembayaran otomatis baru berhasil ditambahkan.';
        }

        return $this->response->setJSON([
            'status'    => true,
            'message'   => $msg,
            'id'        => $id,
            'csrf_hash' => csrf_hash(),
        ]);
    }

    /**
     * Hapus Jadwal Pembayaran
     */
    public function delete($id)
    {
        $user = $this->_getUser();
        if (!$user) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $id        = (int)$id;
        $companyId = $this->_getCompanyId();
        $db        = \Config\Database::connect();

        $db->table('ci_auto_payments')->where('id', $id)->where('company_id', $companyId)->delete();

        return $this->response->setJSON([
            'status'    => true,
            'message'   => 'Jadwal pembayaran otomatis berhasil dihapus.',
            'csrf_hash' => csrf_hash(),
        ]);
    }

    /**
     * Toggle Aktif/Nonaktif
     */
    public function toggle_status($id)
    {
        $user = $this->_getUser();
        if (!$user) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $id        = (int)$id;
        $companyId = $this->_getCompanyId();
        $db        = \Config\Database::connect();

        $item = $db->table('ci_auto_payments')->where('id', $id)->where('company_id', $companyId)->get()->getRowArray();
        if (!$item) {
            return $this->response->setJSON(['status' => false, 'message' => 'Data tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }

        $newStatus = (int)$item['is_active'] === 1 ? 0 : 1;
        $db->table('ci_auto_payments')->where('id', $id)->update([
            'is_active'  => $newStatus,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON([
            'status'     => true,
            'is_active'  => $newStatus,
            'message'    => 'Status pembayaran berhasil diubah menjadi: ' . ($newStatus ? 'Aktif' : 'Nonaktif'),
            'csrf_hash'  => csrf_hash(),
        ]);
    }

    /**
     * API Cek Nomor Rekening / Inquire Account via Flip
     */
    public function inquire_account()
    {
        $user = $this->_getUser();
        if (!$user) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $bankCode      = strtolower(trim((string)$this->request->getPost('bank_code')));
        $accountNumber = preg_replace('/[^0-9]/', '', (string)$this->request->getPost('account_number'));

        if (empty($bankCode) || empty($accountNumber)) {
            return $this->response->setJSON([
                'status'    => false,
                'message'   => 'Pilih bank dan masukkan nomor rekening yang valid.',
                'csrf_hash' => csrf_hash()
            ]);
        }

        $res = $this->flipService->inquireAccount($bankCode, $accountNumber);
        $res['csrf_hash'] = csrf_hash();

        return $this->response->setJSON($res);
    }

    /**
     * Bayar Sekarang (Trigger Manual Eksekusi Pembayaran)
     */
    public function execute_now($id)
    {
        $user = $this->_getUser();
        if (!$user) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $id  = (int)$id;
        $res = $this->flipService->executeAutoPayment($id, 'manual');
        $res['csrf_hash'] = csrf_hash();

        return $this->response->setJSON($res);
    }

    /**
     * Cron Job Processor Endpoint
     * Bisa diakses via URL Scheduler / Cron Server (misal cURL tiap jam 00:05):
     * GET /erp/auto-payments/cron?token=FLIP_VALIDATION_TOKEN
     */
    public function cron_process()
    {
        $reqToken = $this->request->getGet('token') ?: $this->request->getHeaderLine('X-Cron-Token');
        $expected = env('FLIP_VALIDATION_TOKEN', '');

        // Validasi token cron untuk keamanan jika dipanggil dari luar
        if (!empty($expected) && $reqToken !== $expected) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid cron token'])->setStatusCode(403);
        }

        $companyId = (int)($this->request->getGet('company_id') ?: 2);
        $res = $this->flipService->processDueAutoPayments($companyId);

        return $this->response->setJSON($res);
    }

    /**
     * Webhook Callback dari Flip Disbursement
     * POST /erp/auto-payments/webhook
     */
    public function webhook()
    {
        $raw = file_get_contents('php://input');
        log_message('info', '[Flip Disbursement Webhook] Data: ' . $raw);

        $payload = json_decode($raw, true);
        if (!$payload && !empty($this->request->getPost('data'))) {
            $payload = json_decode($this->request->getPost('data'), true);
        }

        if (!$payload || !is_array($payload)) {
            return $this->response->setStatusCode(400)->setBody('Bad Request: Invalid Payload');
        }

        $token = $this->request->getServer('HTTP_X_VALIDATION_TOKEN') ?: ($this->request->getHeaderLine('X-Validation-Token') ?: '');
        $res   = $this->flipService->handleDisbursementWebhook($payload, $token);

        return $this->response->setStatusCode($res['code'])->setBody($res['message']);
    }
}
