<?php namespace App\Libraries;

class FlipService
{
    private $secretKey;
    private $baseUrl;

    public function __construct()
    {
        // ---------------------------------------------------------
        // LIVE CONFIGURATION
        // ---------------------------------------------------------
        $this->secretKey = 'JDJ5JDEzJHk1UHZLUWw1eXZTM0hFcDVWZ3pOSi53YW1ZZWRnamx5c1c2UU5xTVVtQmU4QmdwdTEwUG9X'; // Ensure this is the Live Key (fdl_...)
        $this->baseUrl   = 'https://bigflip.id/api/v2';   // Ensure this is the Live URL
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

    public function createDisbursement($bankCode, $accountNumber, $amount, $remark)
    {
        $client = \Config\Services::curlrequest();
        $amount = (int) $amount;

        $payload = [
            'bank_code'      => $bankCode,
            'account_number' => $accountNumber,
            'amount'         => $amount,
            'remark'         => substr($remark, 0, 18) 
        ];

        $idempotencyKey = 'pay_' . time() . '_' . rand(1000, 9999);

        try {
            $response = $client->request('POST', $this->baseUrl . '/disbursement', [
                'auth' => [$this->secretKey, ''],
                'headers' => [
                    'Content-Type' => 'application/x-www-form-urlencoded',
                    'idempotency-key' => $idempotencyKey
                ],
                'form_params' => $payload,
                'http_errors' => false // CRITICAL: Don't crash on 400/401/403/500 errors
            ]);

            // Decode response
            $body = json_decode($response->getBody());
            
            // Return the body so the Controller can read the error message
            return $body;

        } catch (\Exception $e) {
            // Log the network error
            log_message('error', 'Flip Connection Error: ' . $e->getMessage());
            
            // Return a fake object so the Controller displays the real error text
            $errorObj = new \stdClass();
            $errorObj->errors = [
                (object)['message' => 'Exception: ' . $e->getMessage()]
            ];
            return $errorObj;
        }
    }
}