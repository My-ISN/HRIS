<?php

namespace App\Libraries;

class DuitkuService
{
    private string $merchantCode = '';
    private string $apiKey = '';
    private bool $isProduction = false;
    private string $callbackUrl = 'https://istanakomputer.com/HRIS/duitku/callback';
    private string $returnUrl = 'https://istanakomputer.com/HRIS/rental-public';
    private string $baseUrl = 'https://sandbox.duitku.com';

    public function __construct(int $companyId = 2)
    {
        $this->loadConfig($companyId);
        $this->ensureTransactionsTable();
    }

    private function loadConfig(int $companyId): void
    {
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('ci_duitku_settings')) {
                $row = $db->table('ci_duitku_settings')->where('company_id', $companyId)->get()->getRowArray();
                if ($row) {
                    $this->merchantCode = trim((string) ($row['merchant_code'] ?? ''));
                    $this->apiKey       = trim((string) ($row['api_key'] ?? ''));
                    $this->isProduction = !empty($row['is_production']);
                    if (!empty($row['callback_url'])) {
                        $this->callbackUrl = trim((string) $row['callback_url']);
                    }
                    if (!empty($row['return_url'])) {
                        $this->returnUrl = trim((string) $row['return_url']);
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', '[DuitkuService] loadConfig DB error: ' . $e->getMessage());
        }

        $envCode = trim((string) env('DUITKU_MERCHANT_CODE', ''));
        $envKey  = trim((string) env('DUITKU_API_KEY', ''));
        if ($envCode !== '') {
            $this->merchantCode = $envCode;
        }
        if ($envKey !== '') {
            $this->apiKey = $envKey;
        }
        $envProd = env('DUITKU_IS_PRODUCTION', null);
        if ($envProd !== null && $envProd !== '') {
            $this->isProduction = filter_var($envProd, FILTER_VALIDATE_BOOLEAN);
        }

        $this->baseUrl = $this->isProduction
            ? 'https://passport.duitku.com'
            : 'https://sandbox.duitku.com';
    }

    private function ensureTransactionsTable(): void
    {
        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('ci_duitku_transactions')) {
                $db->query("CREATE TABLE IF NOT EXISTS ci_duitku_transactions (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    rental_id INT NOT NULL,
                    merchant_order_id VARCHAR(100) NOT NULL,
                    reference VARCHAR(120) DEFAULT NULL,
                    payment_method VARCHAR(20) NOT NULL,
                    amount DECIMAL(15,2) NOT NULL,
                    payment_url TEXT DEFAULT NULL,
                    va_number VARCHAR(100) DEFAULT NULL,
                    qr_string TEXT DEFAULT NULL,
                    status VARCHAR(30) NOT NULL DEFAULT 'PENDING',
                    raw_response LONGTEXT DEFAULT NULL,
                    callback_payload LONGTEXT DEFAULT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uk_merchant_order (merchant_order_id),
                    INDEX idx_rental (rental_id),
                    INDEX idx_reference (reference)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }
        } catch (\Throwable $e) {
            log_message('error', '[DuitkuService] ensureTransactionsTable error: ' . $e->getMessage());
        }
    }

    public function isConfigured(): bool
    {
        return $this->merchantCode !== '' && $this->apiKey !== '';
    }

    public function isProduction(): bool
    {
        return $this->isProduction;
    }

    public function getPaymentMethods(int $amount): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'Kredensial Duitku belum dikonfigurasi.', 'methods' => []];
        }

        $datetime  = date('Y-m-d H:i:s');
        $signature = hash('sha256', $this->merchantCode . $amount . $datetime . $this->apiKey);
        $payload   = [
            'merchantcode' => $this->merchantCode,
            'amount'       => $amount,
            'datetime'     => $datetime,
            'signature'    => $signature,
        ];

        $res = $this->postJson($this->baseUrl . '/webapi/api/merchant/paymentmethod/getpaymentmethod', $payload);
        if (!$res['ok']) {
            return ['success' => false, 'message' => $res['error'] ?? 'Gagal menghubungi Duitku.', 'methods' => []];
        }

        $data = $res['data'];
        if (($data['responseCode'] ?? '') !== '00') {
            return ['success' => false, 'message' => $data['responseMessage'] ?? 'Duitku menolak permintaan metode pembayaran.', 'methods' => []];
        }

        return ['success' => true, 'methods' => $data['paymentFee'] ?? []];
    }

    public function createInvoice(array $params): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'Kredensial Duitku belum dikonfigurasi.'];
        }

        $paymentAmount   = (int) round((float) ($params['amount'] ?? 0));
        $merchantOrderId = (string) ($params['merchantOrderId'] ?? '');
        $paymentMethod   = (string) ($params['paymentMethod'] ?? 'BC');

        if ($paymentAmount <= 0 || $merchantOrderId === '') {
            return ['success' => false, 'message' => 'Nominal atau Order ID tidak valid.'];
        }

        $signature = md5($this->merchantCode . $merchantOrderId . $paymentAmount . $this->apiKey);

        $payload = [
            'merchantCode'    => $this->merchantCode,
            'paymentAmount'   => $paymentAmount,
            'paymentMethod'   => $paymentMethod,
            'merchantOrderId' => $merchantOrderId,
            'productDetails'  => substr((string) ($params['productDetails'] ?? 'Pembayaran Sewa Laptop Istana Komputer'), 0, 250),
            'customerVaName'  => substr((string) ($params['customerName'] ?? 'Pelanggan'), 0, 20),
            'email'           => (string) ($params['email'] ?? 'customer@istanakomputer.com'),
            'phoneNumber'     => preg_replace('/[^0-9]/', '', (string) ($params['phoneNumber'] ?? '081210846420')),
            'callbackUrl'     => $this->callbackUrl,
            'returnUrl'       => (string) ($params['returnUrl'] ?? $this->returnUrl),
            'signature'       => $signature,
            'expiryPeriod'    => (int) ($params['expiryPeriod'] ?? 1440),
        ];

        $res = $this->postJson($this->baseUrl . '/webapi/api/merchant/v2/inquiry', $payload);
        if (!$res['ok']) {
            return ['success' => false, 'message' => $res['error'] ?? 'Gagal koneksi ke Duitku.'];
        }

        $data = $res['data'];
        if (($data['statusCode'] ?? '') !== '00' || empty($data['paymentUrl'])) {
            return [
                'success' => false,
                'message' => $data['statusMessage'] ?? ($data['Message'] ?? 'Gagal membuat transaksi Duitku.'),
                'raw'     => $data,
            ];
        }

        return [
            'success'         => true,
            'merchantOrderId' => $merchantOrderId,
            'reference'       => $data['reference'] ?? '',
            'paymentUrl'      => $data['paymentUrl'] ?? '',
            'vaNumber'        => $data['vaNumber'] ?? '',
            'qrString'        => $data['qrString'] ?? '',
            'amount'          => $paymentAmount,
            'raw'             => $data,
        ];
    }

    public function verifyCallbackSignature(string $merchantCode, $amount, string $merchantOrderId, string $signature): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }
        $expected = md5($merchantCode . $amount . $merchantOrderId . $this->apiKey);
        return hash_equals(strtolower($expected), strtolower(trim($signature)));
    }

    private function postJson(string $url, array $payload): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'User-Agent: HRIS-ISKOM/1.0',
            ],
        ]);
        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $err !== '') {
            return ['ok' => false, 'error' => 'Curl error: ' . $err];
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'error' => "HTTP {$code}: Respons Duitku tidak valid."];
        }

        return ['ok' => true, 'http_code' => $code, 'data' => $decoded];
    }
}
