<?php namespace App\Libraries;

class FlipService
{
    private $secretKey;
    private $baseUrl;

    public function __construct()
    {
        $this->secretKey = env('FLIP_SECRET_KEY', '');
        $isProduction    = env('FLIP_IS_PRODUCTION', false);
        $this->baseUrl   = $isProduction 
            ? 'https://bigflip.id/api/v2' 
            : 'https://bigflip.id/big_sandbox_api/v2';
    }

    public function getBankCode($inputName)
    {
        $input = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $inputName)); 
        $map = [
            'bca' => 'bca', 'mandiri' => 'mandiri', 'bni' => 'bni', 'bri' => 'bri',
            'cimb' => 'cimb', 'niaga' => 'cimb', 'permata' => 'permata', 'danamon' => 'danamon',
            'bsi' => 'bsm', 'syariah' => 'bsm', 'muamalat' => 'muamalat',
            'jagosyariah' => 'artos_syr', 'artossyariah' => 'artos_syr', 'artossyr' => 'artos_syr',
            'jago' => 'artos', 'artos' => 'artos', 'jenius' => 'btpn', 'btpn' => 'btpn',
            'neo' => 'bby', 'yudha' => 'bby', 'sea' => 'seabank', 'seabank' => 'seabank',
            'gopay' => 'gopay', 'ovo' => 'ovo', 'shopeepay' => 'shopeepay', 'dana' => 'dana', 'linkaja' => 'linkaja'
        ];

        // Sort map keys by length descending to match specific prefixes first (e.g. 'jagosyariah' before 'syariah')
        uksort($map, function($a, $b) {
            return strlen($b) - strlen($a);
        });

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

    public function createDisbursement($bankCode, $accountNumber, $amount, $remark)
    {
        $client = \Config\Services::curlrequest();
        $amount = (int) $amount;

        $payload = [
            'bank_code'      => $bankCode,
            'account_number' => $accountNumber,
            'amount'         => $amount,
            'remark'         => substr($remark, 0, 18),
        ];

        $idempotencyKey = 'pay_' . time() . '_' . rand(1000, 9999);

        log_message('info', 'FLIP_DISBURSEMENT: url='.$this->baseUrl.'/disbursement bank='.$bankCode.' account='.$accountNumber.' amount='.$amount);

        try {
            $response = $client->request('POST', $this->baseUrl . '/disbursement', [
                'auth'        => [$this->secretKey, ''],
                'headers'     => [
                    'Content-Type'    => 'application/x-www-form-urlencoded',
                    'idempotency-key' => $idempotencyKey,
                ],
                'form_params' => $payload,
                'http_errors' => false,
                'verify'      => false,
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
