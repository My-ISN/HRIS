<?php

namespace App\Libraries;

use CodeIgniter\I18n\Time;

class FlipService
{
    private $secretKey;
    private $validationToken;
    private $baseUrl;

    public function __construct()
    {
        $this->secretKey       = env('FLIP_SECRET_KEY', '');
        $this->validationToken = env('FLIP_VALIDATION_TOKEN', '');
        $isProduction          = env('FLIP_IS_PRODUCTION', false);
        $this->baseUrl         = $isProduction 
            ? 'https://bigflip.id/api/v2' 
            : 'https://bigflip.id/big_sandbox_api/v2';

        $this->ensureTablesExist();
    }

    /**
     * Memastikan tabel ci_auto_payments dan ci_auto_payment_logs sudah tersedia di database.
     */
    public function ensureTablesExist(): void
    {
        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('ci_auto_payments')) {
                $db->query("CREATE TABLE IF NOT EXISTS ci_auto_payments (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    company_id INT NOT NULL DEFAULT 2,
                    name VARCHAR(191) NOT NULL,
                    category VARCHAR(50) NOT NULL DEFAULT 'Lainnya',
                    amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    execution_day TINYINT NOT NULL DEFAULT 1,
                    bank_code VARCHAR(50) NOT NULL,
                    account_number VARCHAR(100) NOT NULL,
                    recipient_name VARCHAR(191) DEFAULT NULL,
                    notes TEXT DEFAULT NULL,
                    is_active TINYINT(1) NOT NULL DEFAULT 1,
                    last_executed_at DATETIME DEFAULT NULL,
                    last_status VARCHAR(30) DEFAULT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_day_active (execution_day, is_active),
                    INDEX idx_company (company_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }

            if (!$db->tableExists('ci_auto_payment_logs')) {
                $db->query("CREATE TABLE IF NOT EXISTS ci_auto_payment_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    company_id INT NOT NULL DEFAULT 2,
                    auto_payment_id INT NOT NULL,
                    flip_id_disbursement VARCHAR(100) DEFAULT NULL,
                    idempotency_key VARCHAR(100) DEFAULT NULL,
                    amount DECIMAL(15,2) NOT NULL,
                    bank_code VARCHAR(50) NOT NULL,
                    account_number VARCHAR(100) NOT NULL,
                    recipient_name VARCHAR(191) DEFAULT NULL,
                    status VARCHAR(30) NOT NULL DEFAULT 'pending',
                    trigger_type VARCHAR(20) NOT NULL DEFAULT 'auto',
                    error_message TEXT DEFAULT NULL,
                    receipt_url TEXT DEFAULT NULL,
                    response_payload LONGTEXT DEFAULT NULL,
                    executed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_auto_pay (auto_payment_id),
                    INDEX idx_flip_id (flip_id_disbursement),
                    INDEX idx_status (status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }
        } catch (\Throwable $e) {
            log_message('error', '[FlipService] ensureTablesExist exception: ' . $e->getMessage());
        }
    }

    /**
     * Daftar Bank & Dompet Digital yang didukung Flip
     */
    public function getBankList(): array
    {
        return [
            'Bank Konvensional & Syariah' => [
                'bca'                         => 'BCA (Bank Central Asia)',
                'mandiri'                      => 'Bank Mandiri',
                'bri'                          => 'BRI (Bank Rakyat Indonesia)',
                'bni'                          => 'BNI (Bank Negara Indonesia)',
                'bsm'                          => 'BSI (Bank Syariah Indonesia)',
                'cimb'                          => 'CIMB Niaga / CIMB Syariah',
                'permata'                       => 'Permata Bank',
                'danamon'                       => 'Bank Danamon',
                'muamalat'                      => 'Bank Muamalat',
                'btn'                           => 'BTN (Bank Tabungan Negara)',
                'ocbc'                          => 'OCBC NISP',
                'panin'                         => 'Panin Bank',
                'sinarmas'                      => 'Bank Sinarmas',
                'bii'                           => 'Maybank Indonesia',
                'bjb'                           => 'Bank BJB',
            ],
            'Bank Digital' => [
                'tabungan_pensiunan_nasional'   => 'Bank BTPN / Jenius',
                'artos'                         => 'Bank Jago',
                'artos_syr'                     => 'Bank Jago Syariah',
                'seabank'                       => 'SeaBank Indonesia',
                'royal'                         => 'Blu by BCA Digital',
                'yudha_bakti'                   => 'Bank Neo Commerce',
                'saqu'                          => 'Bank Saqu',
                'harda'                         => 'Allo Bank',
                'super_bank'                    => 'Superbank',
            ],
            'E-Wallet / Dompet Digital' => [
                'gopay'      => 'GoPay',
                'ovo'        => 'OVO',
                'dana'       => 'DANA',
                'shopeepay'  => 'ShopeePay',
                'linkaja'    => 'LinkAja',
            ]
        ];
    }

    /**
     * Render HTML <option> & <optgroup> untuk dropdown bank agar selalu sinkron dengan FlipService::getBankList().
     */
    public function renderBankOptions(?string $selectedBank = null, string $emptyLabel = '-- Pilih Bank --'): string
    {
        $rawSelected = trim((string) $selectedBank);
        $selectedCode = $rawSelected !== '' ? $this->getBankCode($rawSelected) : false;

        $html = '<option value=""' . ($rawSelected === '' ? ' selected' : '') . '>' . esc($emptyLabel) . '</option>';
        $matched = ($rawSelected === '');

        foreach ($this->getBankList() as $groupLabel => $banks) {
            $html .= '<optgroup label="' . esc($groupLabel) . '">';
            foreach ($banks as $code => $label) {
                $isSelected = false;
                if (!$matched && ($selectedCode === $code || strcasecmp($rawSelected, $label) === 0 || strcasecmp($rawSelected, $code) === 0)) {
                    $isSelected = true;
                    $matched = true;
                }
                $html .= '<option value="' . esc($label) . '"' . ($isSelected ? ' selected' : '') . '>' . esc($label) . '</option>';
            }
            $html .= '</optgroup>';
        }

        if (!$matched && $rawSelected !== '') {
            $html .= '<option value="' . esc($rawSelected) . '" selected>' . esc($rawSelected) . ' (Kustom)</option>';
        }

        return $html;
    }

    /**
     * Petakan nama/kode bank apa pun ke kode resmi Flip Disbursement.
     * Mengembalikan string kode, atau false bila tidak dikenali.
     */
    public function getBankCode($inputName)
    {
        $input = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $inputName));
        if ($input === '') {
            return false;
        }

        // alias (sudah dinormalisasi) => kode Flip
        $aliases = [
            // Bank konvensional & syariah
            'bca'                        => 'bca',
            'bankcentralasia'            => 'bca',
            'centralasia'                => 'bca',
            'mandiri'                    => 'mandiri',
            'bankmandiri'                => 'mandiri',
            'bri'                        => 'bri',
            'bankrakyatindonesia'        => 'bri',
            'rakyatindonesia'            => 'bri',
            'bni'                        => 'bni',
            'banknegaraindonesia'        => 'bni',
            'negaraindonesia'            => 'bni',
            'bsm'                        => 'bsm',
            'bsi'                        => 'bsm',
            'banksyariahindonesia'       => 'bsm',
            'syariahindonesia'           => 'bsm',
            'cimb'                       => 'cimb',
            'cimbniaga'                  => 'cimb',
            'niaga'                      => 'cimb',
            'permata'                    => 'permata',
            'bankpermata'                => 'permata',
            'permatabank'                => 'permata',
            'danamon'                    => 'danamon',
            'bankdanamon'                => 'danamon',
            'tabunganpensiunannasional'  => 'tabungan_pensiunan_nasional',
            'btpn'                       => 'tabungan_pensiunan_nasional',
            'jenius'                     => 'tabungan_pensiunan_nasional',
            'artossyariahindonesia'      => 'artos_syr',
            'artossyariah'               => 'artos_syr',
            'artossyr'                   => 'artos_syr',
            'banksyariahjago'            => 'artos_syr',
            'jagosyariahindonesia'       => 'artos_syr',
            'jagosyariah'                => 'artos_syr',
            'jago'                       => 'artos',
            'artos'                      => 'artos',
            'bankjago'                   => 'artos',
            'seabankindonesia'           => 'seabank',
            'seabank'                    => 'seabank',
            'bankseabank'                => 'seabank',
            'blubybcadigital'            => 'royal',
            'bcadigital'                 => 'royal',
            'royal'                      => 'royal',
            'blu'                        => 'royal',
            'yudhabakti'                 => 'yudha_bakti',
            'bankyudhabakti'             => 'yudha_bakti',
            'neocommerce'                => 'yudha_bakti',
            'bankneocommerce'            => 'yudha_bakti',
            'neo'                        => 'yudha_bakti',
            'bby'                        => 'yudha_bakti',
            'banksaquindonesia'          => 'saqu',
            'banksaqu'                   => 'saqu',
            'saqu'                       => 'saqu',
            'muamalat'                   => 'muamalat',
            'bankmuamalat'               => 'muamalat',
            'btn'                        => 'btn',
            'btnsyariah'                 => 'btn_syr',
            'banktabungannegara'         => 'btn',
            'tabungannegara'             => 'btn',
            'ocbcnisp'                   => 'ocbc',
            'ocbc'                       => 'ocbc',
            'bankocbc'                   => 'ocbc',
            'nisp'                       => 'ocbc',
            'paninbank'                  => 'panin',
            'panin'                      => 'panin',
            'bankpanin'                  => 'panin',
            'banksinarmas'               => 'sinarmas',
            'sinarmas'                   => 'sinarmas',
            'maybankindonesia'           => 'bii',
            'maybank'                    => 'bii',
            'bankmaybank'                => 'bii',
            'bii'                        => 'bii',
            'bankbjb'                    => 'bjb',
            'bjb'                        => 'bjb',
            'bankjawabarat'              => 'bjb',
            'allobank'                   => 'harda',
            'allo'                       => 'harda',
            'bankhardainternasional'     => 'harda',
            'harda'                      => 'harda',
            'banksuperbank'              => 'super_bank',
            'superbank'                  => 'super_bank',
            'banksuper'                  => 'super_bank',
            // E-Wallet / Dompet Digital
            'gopay'                      => 'gopay',
            'gojek'                      => 'gopay',
            'ovo'                        => 'ovo',
            'dana'                       => 'dana',
            'shopeepay'                  => 'shopeepay',
            'linkaja'                    => 'linkaja',
        ];

        // 1) Cocok persis lebih dulu (mis. "DANA" tidak boleh tertangkap "danamon")
        if (isset($aliases[$input])) {
            return $aliases[$input];
        }

        // 2) Cocok keyword; alias terpanjang didahulukan agar
        //    "Bank Jago Syariah" -> artos_syr, bukan artos.
        $keys = array_keys($aliases);
        usort($keys, function ($a, $b) {
            return strlen($b) - strlen($a);
        });

        foreach ($keys as $key) {
            if ($key !== '' && strpos($input, $key) !== false) {
                return $aliases[$key];
            }
        }

        return false;
    }

    /**
     * Dapatkan Saldo Akun Flip Bisnis
     */
    public function getBalance()
    {
        try {
            $client = \Config\Services::curlrequest();
            $response = $client->request('GET', $this->baseUrl . '/general/balance', [
                'auth'        => [$this->secretKey, ''],
                'http_errors' => false,
                'verify'      => false,
                'timeout'     => 15,
            ]);

            $body = json_decode($response->getBody(), true);
            if (isset($body['balance'])) {
                return (float)$body['balance'];
            }
            if (isset($body['message'])) {
                log_message('error', '[FlipService::getBalance] Flip error: ' . ($body['message'] ?? ''));
            }
            return null;
        } catch (\Throwable $e) {
            log_message('error', '[FlipService::getBalance] Exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Inquiry / Cek Rekening Penerima (Account Holder Verification)
     */
    public function inquireAccount(string $bankCode, string $accountNumber): array
    {
        $cleanAcc = preg_replace('/[^0-9]/', '', $accountNumber);
        $payload = [
            'account_number' => $cleanAcc,
            'bank_code'      => strtolower(trim($bankCode)),
        ];

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->request('POST', $this->baseUrl . '/disbursement/bank-account-inquiry', [
                'auth'        => [$this->secretKey, ''],
                'headers'     => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'form_params' => $payload,
                'http_errors' => false,
                'verify'      => false,
                'timeout'     => 20,
            ]);

            $rawBody = $response->getBody();
            $body = json_decode($rawBody, true);

            log_message('info', '[FlipService::inquireAccount] Response: ' . $rawBody);

            if (isset($body['account_holder']) && !empty($body['account_holder'])) {
                return [
                    'status'         => true,
                    'account_holder' => $body['account_holder'],
                    'bank_code'      => $body['bank_code'] ?? $bankCode,
                    'account_number' => $body['account_number'] ?? $cleanAcc,
                    'raw'            => $body
                ];
            }

            $errMsg = $body['message'] ?? ($body['errors'][0]['message'] ?? 'Rekening tidak ditemukan atau nomor salah.');
            return [
                'status'  => false,
                'message' => $errMsg,
                'raw'     => $body
            ];
        } catch (\Throwable $e) {
            log_message('error', '[FlipService::inquireAccount] Exception: ' . $e->getMessage());
            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan koneksi ke server Flip: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Create Bill (Incoming Invoices) - Existing compatibility
     */
    public function createBill($title, $amount, $sender = [])
    {
        $payload = [
            'title'  => substr($title, 0, 100),
            'amount' => (int) $amount,
            'type'   => 'SINGLE',
            'step'   => 2,
        ];

        $payload['sender_name']         = !empty($sender['name'])  ? $sender['name']  : 'Penyewa';
        $payload['sender_email']        = !empty($sender['email']) ? $sender['email'] : 'admin@istanakomputer.com';
        $payload['sender_phone_number'] = !empty($sender['phone']) ? $sender['phone'] : '';

        log_message('debug', 'FLIP_SERVICE_CREATEBILL_REQUEST: ' . json_encode($payload));

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->request('POST', $this->baseUrl . '/pwf/bill', [
                'auth'        => [$this->secretKey, ''],
                'headers'     => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'form_params' => $payload,
                'http_errors' => false,
                'verify'      => false
            ]);

            $body = $response->getBody();
            log_message('debug', 'FLIP_SERVICE_CREATEBILL_RAW_RESPONSE: ' . $body);
            return json_decode($body);

        } catch (\Exception $e) {
            log_message('error', 'Flip Bill Creation Exception: ' . $e->getMessage());
            $errorObj = new \stdClass();
            $errorObj->errors = [(object)['message' => 'Exception: ' . $e->getMessage()]];
            return $errorObj;
        }
    }

    /**
     * Eksekusi Disbursement / Transfer Dana via Flip
     */
    public function createDisbursement($bankCode, $accountNumber, $amount, $remark, $idempotencyKey = null)
    {
        $client = \Config\Services::curlrequest();
        $amount = (int) $amount;

        $payload = [
            'bank_code'      => strtolower(trim($bankCode)),
            'account_number' => preg_replace('/[^0-9]/', '', (string)$accountNumber),
            'amount'         => $amount,
            'remark'         => substr($remark, 0, 18),
        ];

        $idemKey = !empty($idempotencyKey) ? $idempotencyKey : ('pay_' . time() . '_' . rand(1000, 9999));

        log_message('info', 'FLIP_DISBURSEMENT: url='.$this->baseUrl.'/disbursement bank='.$bankCode.' account='.$accountNumber.' amount='.$amount.' idem='.$idemKey);

        try {
            $response = $client->request('POST', $this->baseUrl . '/disbursement', [
                'auth'        => [$this->secretKey, ''],
                'headers'     => [
                    'Content-Type'    => 'application/x-www-form-urlencoded',
                    'idempotency-key' => $idemKey,
                ],
                'form_params' => $payload,
                'http_errors' => false,
                'verify'      => false,
                'timeout'     => 25
            ]);

            $body = $response->getBody();
            log_message('info', 'FLIP_DISBURSEMENT_RESPONSE: ' . $body);
            return json_decode($body);

        } catch (\Exception $e) {
            log_message('error', 'Flip Connection Error: ' . $e->getMessage());
            $errorObj = new \stdClass();
            $errorObj->errors = [(object)['message' => 'Exception: ' . $e->getMessage()]];
            return $errorObj;
        }
    }

    /**
     * Dapatkan Detail Status Disbursement dari Flip
     */
    public function getDisbursement(string $disbursementId)
    {
        try {
            $client = \Config\Services::curlrequest();
            $response = $client->request('GET', $this->baseUrl . '/disbursement/' . $disbursementId, [
                'auth'        => [$this->secretKey, ''],
                'http_errors' => false,
                'verify'      => false,
                'timeout'     => 15
            ]);

            return json_decode($response->getBody(), true);
        } catch (\Throwable $e) {
            log_message('error', '[FlipService::getDisbursement] Exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Eksekusi 1 Tagihan Pembayaran Otomatis
     */
    public function executeAutoPayment(int $autoPaymentId, string $triggerType = 'auto'): array
    {
        $db = \Config\Database::connect();
        $item = $db->table('ci_auto_payments')->where('id', $autoPaymentId)->get()->getRowArray();

        if (!$item) {
            return ['status' => false, 'message' => "Jadwal pembayaran #{$autoPaymentId} tidak ditemukan."];
        }

        if ($triggerType === 'auto' && (int)$item['is_active'] !== 1) {
            return ['status' => false, 'message' => "Jadwal pembayaran {$item['name']} sedang dinonaktifkan."];
        }

        $idempotencyKey = 'autopay_' . $item['id'] . '_' . date('Ymd_His') . '_' . rand(100, 999);
        $remark         = 'Bayar ' . preg_replace('/[^a-zA-Z0-9 ]/', '', substr($item['name'], 0, 12));

        // 1. Catat log awal (status pending)
        $db->table('ci_auto_payment_logs')->insert([
            'company_id'      => $item['company_id'] ?? 2,
            'auto_payment_id' => $item['id'],
            'idempotency_key' => $idempotencyKey,
            'amount'          => $item['amount'],
            'bank_code'       => $item['bank_code'],
            'account_number'  => $item['account_number'],
            'recipient_name'  => $item['recipient_name'],
            'status'          => 'pending',
            'trigger_type'    => $triggerType,
            'executed_at'     => date('Y-m-d H:i:s'),
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $logId = $db->insertID();

        // 2. Eksekusi Disbursement ke Flip
        $res = $this->createDisbursement(
            $item['bank_code'],
            $item['account_number'],
            $item['amount'],
            $remark,
            $idempotencyKey
        );

        $resArray = json_decode(json_encode($res), true);
        $flipStatus = $resArray['status'] ?? null;
        $flipId     = $resArray['id'] ?? null;
        $receipt    = $resArray['receipt'] ?? null;

        $finalStatus = 'pending';
        $errMsg      = null;

        if ($flipStatus === 'DONE' || $flipStatus === 'SUCCESSFUL') {
            $finalStatus = 'success';
        } elseif ($flipStatus === 'PENDING') {
            $finalStatus = 'pending';
        } elseif (!empty($resArray['errors'])) {
            $finalStatus = 'failed';
            $errMsg = is_array($resArray['errors']) ? ($resArray['errors'][0]['message'] ?? json_encode($resArray['errors'])) : (string)$resArray['errors'];
        } elseif (isset($resArray['message']) && !in_array($flipStatus, ['PENDING', 'DONE'])) {
            $finalStatus = 'failed';
            $errMsg = $resArray['message'];
        }

        // 3. Update Log
        $db->table('ci_auto_payment_logs')->where('id', $logId)->update([
            'flip_id_disbursement' => $flipId ? (string)$flipId : null,
            'status'               => $finalStatus,
            'error_message'        => $errMsg,
            'receipt_url'          => $receipt,
            'response_payload'     => json_encode($resArray),
            'updated_at'           => date('Y-m-d H:i:s'),
        ]);

        // 4. Update data master di ci_auto_payments
        $db->table('ci_auto_payments')->where('id', $autoPaymentId)->update([
            'last_executed_at' => date('Y-m-d H:i:s'),
            'last_status'      => $finalStatus,
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);

        return [
            'status'      => ($finalStatus !== 'failed'),
            'payment_status' => $finalStatus,
            'flip_id'     => $flipId,
            'log_id'      => $logId,
            'receipt_url' => $receipt,
            'message'     => ($finalStatus === 'failed') ? ("Eksekusi gagal: " . ($errMsg ?: 'Flip menolak transaksi.')) : "Pembayaran {$item['name']} berhasil diproses via Flip ({$finalStatus}).",
            'raw'         => $resArray,
        ];
    }

    /**
     * Memproses semua tagihan yang jatuh tempo hari ini (Dipanggil oleh Cron Job / Scheduler)
     */
    public function processDueAutoPayments(int $companyId = 2): array
    {
        $db = \Config\Database::connect();
        $todayDay = (int)date('j'); // Angka 1 s/d 31

        $items = $db->table('ci_auto_payments')
            ->where('company_id', $companyId)
            ->where('is_active', 1)
            ->where('execution_day', $todayDay)
            ->groupStart()
                ->where('last_executed_at IS NULL')
                ->orWhere('DATE(last_executed_at) !=', date('Y-m-d'))
            ->groupEnd()
            ->get()
            ->getResultArray();

        $processed = 0;
        $success   = 0;
        $failed    = 0;
        $results   = [];

        foreach ($items as $item) {
            $res = $this->executeAutoPayment((int)$item['id'], 'auto');
            $processed++;
            if ($res['status']) {
                $success++;
            } else {
                $failed++;
            }
            $results[] = [
                'id'      => $item['id'],
                'name'    => $item['name'],
                'status'  => $res['payment_status'],
                'message' => $res['message'],
            ];
        }

        return [
            'date'      => date('Y-m-d'),
            'day'       => $todayDay,
            'total_due' => count($items),
            'processed' => $processed,
            'success'   => $success,
            'failed'    => $failed,
            'details'   => $results,
            'message'   => "Selesai memproses tagihan otomatis tanggal {$todayDay}: {$success} berhasil, {$failed} gagal."
        ];
    }

    /**
     * Webhook Handler untuk Callback Disbursement dari Flip
     */
    public function handleDisbursementWebhook(array $data, string $token = ''): array
    {
        if (!empty($this->validationToken) && !empty($token) && $token !== $this->validationToken) {
            return ['status' => false, 'code' => 401, 'message' => 'Unauthorized token'];
        }

        $flipId = $data['id'] ?? null;
        if (!$flipId) {
            return ['status' => false, 'code' => 400, 'message' => 'Missing transaction ID'];
        }

        $statusStr = strtoupper($data['status'] ?? '');
        $receipt   = $data['receipt'] ?? null;
        $db        = \Config\Database::connect();

        $mappedStatus = 'pending';
        if ($statusStr === 'DONE' || $statusStr === 'SUCCESSFUL') {
            $mappedStatus = 'success';
        } elseif ($statusStr === 'CANCELLED') {
            $mappedStatus = 'cancelled';
        } elseif ($statusStr === 'FAILED') {
            $mappedStatus = 'failed';
        }

        // Cari log berdasarkan flip_id
        $log = $db->table('ci_auto_payment_logs')
            ->where('flip_id_disbursement', (string)$flipId)
            ->get()
            ->getRowArray();

        if ($log) {
            $db->table('ci_auto_payment_logs')->where('id', $log['id'])->update([
                'status'           => $mappedStatus,
                'receipt_url'      => $receipt ?: $log['receipt_url'],
                'response_payload' => json_encode($data),
                'updated_at'       => date('Y-m-d H:i:s'),
            ]);

            // Update master
            $db->table('ci_auto_payments')->where('id', $log['auto_payment_id'])->update([
                'last_status' => $mappedStatus,
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);

            return ['status' => true, 'code' => 200, 'message' => 'Log updated successfully'];
        }

        return ['status' => true, 'code' => 200, 'message' => 'Transaction not tracked in auto payments'];
    }
}
