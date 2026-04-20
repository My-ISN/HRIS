<?php namespace App\Libraries;

class FlipService
{
    private $secretKey;
    private $baseUrl;

    public function __construct()
    {
        $this->secretKey = env('FLIP_SECRET_KEY', 'JDJ5JDEzJHk1UHZLUWw1eXZTM0hFcDVWZ3pOSi53YW1ZZWRnamx5c1c2UU5xTVVtQmU4QmdwdTEwUG9X');
        $this->baseUrl   = 'https://bigflip.id/api/v2'; // Alamat tetap untuk Flip for Business
    }

    public function getBankCode($inputName)
    {
        $input = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $inputName)); 
        $map = [
            'bca' => 'bca', 'mandiri' => 'mandiri', 'bni' => 'bni', 'bri' => 'bri',
            'cimb' => 'cimb', 'niaga' => 'cimb', 'permata' => 'permata', 'danamon' => 'danamon',
            'bsi' => 'bsm', 'syariah' => 'bsm', 'muamalat' => 'muamalat',
            'jago' => 'artos', 'artos' => 'artos', 'jenius' => 'btpn', 'btpn' => 'btpn',
            'neo' => 'bby', 'yudha' => 'bby', 'sea' => 'seabank', 'seabank' => 'seabank',
            'gopay' => 'gopay', 'ovo' => 'ovo', 'shopeepay' => 'shopeepay', 'dana' => 'dana', 'linkaja' => 'linkaja'
        ];

        foreach ($map as $key => $code) {
            if (strpos($input, $key) !== false) return $code;
        }
        return false;
    }

    public function createBill($title, $amount, $sender = [])
    {
        $payload = [
            'title'  => substr($title, 0, 100),
            'amount' => (int) $amount,
            'type'   => 'SINGLE',
            'step'   => 2, // Step 2: Review and Pay (Matches working new_apps)
        ];

        // Add mandatory sender data
        $payload['sender_name']         = !empty($sender['name']) ? $sender['name'] : 'Penyewa';
        $payload['sender_email']        = !empty($sender['email']) ? $sender['email'] : 'admin@istanakomputer.com';
        $payload['sender_phone_number'] = !empty($sender['phone']) ? $sender['phone'] : '';

        log_message('debug', 'FLIP_SERVICE_CREATEBILL_REQUEST: ' . json_encode($payload));

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->request('POST', $this->baseUrl . '/pwf/bill', [
                'auth' => [$this->secretKey, ''],
                'headers' => [
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ],
                'form_params' => $payload,
                'http_errors' => false,
                'verify'      => false // Disable SSL verification to match working new_apps
            ]);

            $body = $response->getBody();
            log_message('error', 'FLIP_SERVICE_CREATEBILL_RAW_RESPONSE: ' . $body);
            
            return json_decode($body);

        } catch (\Exception $e) {
            log_message('error', 'Flip Bill Creation Exception: ' . $e->getMessage());
            $errorObj = new \stdClass();
            $errorObj->errors = [(object)['message' => 'Exception: ' . $e->getMessage()]];
            return $errorObj;
        }
    }

    public function createDisbursement($bankCode, $accountNumber, $amount, $remark)
    {
        $client = \Config\Services::curlrequest();
        $amount = (int) $amount;

        $payload = [
            'bank_code'      => $bankCode,
            'account_number' => $accountNumber,
            'account_number' => $accountNumber,
            'amount'         => $amount,
            'remark'         => substr($remark, 0, 18) 
        ];

        $idempotencyKey = 'pay_' . time() . '_' . rand(1000, 9999);

        try {
            $response = $client->request('POST', $this->baseUrl . '/disbursements', [
                'auth' => [$this->secretKey, ''],
                'headers' => [
                    'Content-Type' => 'application/x-www-form-urlencoded',
                    'idempotency-key' => $idempotencyKey
                ],
                'form_params' => $payload,
                'http_errors' => false 
            ]);

            return json_decode($response->getBody());

        } catch (\Exception $e) {
            log_message('error', 'Flip Connection Error: ' . $e->getMessage());
            $errorObj = new \stdClass();
            $errorObj->errors = [(object)['message' => 'Exception: ' . $e->getMessage()]];
            return $errorObj;
        }
    }
}