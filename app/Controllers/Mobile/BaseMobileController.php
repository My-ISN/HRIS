<?php

namespace App\Controllers\Mobile;

use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class BaseMobileController extends ResourceController
{
    use ResponseTrait;
    use SemuaIzinTrait;

    protected $helpers = ['main', 'security', 'url', 'text', 'inflector', 'number'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Blokade dicabut untuk menerapkan Role Based Access Control (RBAC)
        parent::initController($request, $response, $logger);

        helper(['main']);

        // CORS Support for Flutter Web & API Clients
        if (!headers_sent()) {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Headers: X-Requested-With, Content-Type, Accept, Origin, Authorization');
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        }

        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            exit(0);
        }
    }

    public function check_mobile_resource($user_id, $resource)
    {
        if (!$user_id) return false;
        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) return false;
        if ($user['user_type'] == 'super_user') return true;
        
        $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRowArray();
        if ($role && isset($role['role_resources'])) {
            $role_resources = explode(',', $role['role_resources']);
            if (in_array($resource, $role_resources) || $role['role_resources'] == 'all' || ($role['role_access'] ?? '') == '1') {
                return true;
            }
        }
        
        if ($user['user_role_id'] == 0 && !$role) return true;
        return false;
    }

    public function has_permission($user_id, $resource_id)
    {
        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) return false;
        if ($user['user_type'] === 'super_user') return true;

        $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRowArray();
        if (!$role) return false;

        $resources = explode(',', $role['role_resources']);
        return in_array((string)$resource_id, $resources, true);
    }

    /**
     * Cek apakah user berhak mengakses fitur khusus Super Admin.
     * Dipakai oleh Mobile\AiController (ai_chat_isn_*) dan Mobile\ProjectsController.
     */
    protected function check_super_admin($user_id)
    {
        if (!$user_id) return false;

        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) return false;

        if (($user['user_type'] ?? '') === 'super_user' || ($user['user_type'] ?? '') === 'company') {
            return true;
        }

        if (($user['user_type'] ?? '') === 'staff') {
            $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'] ?? 0)->get()->getRow();
            if ($role && strtolower(trim($role->role_name ?? '')) === 'super admin') {
                return true;
            }
        }

        return false;
    }

    public function getWablasConfig()
    {
        // 1. Cek dari DB ci_bot_wa_config
        try {
            $db  = \Config\Database::connect();
            $row = $db->table('ci_bot_wa_config')->get()->getRowArray();
            if ($row && !empty($row['config_json'])) {
                $cfg = json_decode($row['config_json'], true);
                if (!empty($cfg['wablas_token'])) {
                    return [
                        'token' => trim($cfg['wablas_token']),
                        'url'   => rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')
                    ];
                }
            }
        } catch (\Throwable $e) {}

        // 2. Cek dari bot_config.json
        $configPaths = [
            FCPATH . 'bot/bot_config.json',
            FCPATH . '../../bot/bot_config.json',
            APPPATH . '../public/bot/bot_config.json'
        ];
        foreach ($configPaths as $cp) {
            if (file_exists($cp)) {
                $content = file_get_contents($cp);
                $cfg = json_decode($content, true);
                if (!empty($cfg['wablas_token'])) {
                    return [
                        'token' => trim($cfg['wablas_token']),
                        'url'   => rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')
                    ];
                }
            }
        }

        // 3. Cek ci_system_settings
        try {
            $db = \Config\Database::connect();
            $setting = $db->table('ci_system_settings')->where('setting_id', 1)->get()->getRowArray();
            if (!empty($setting['wablas_token'])) {
                return [
                    'token' => trim($setting['wablas_token']),
                    'url'   => rtrim($setting['wablas_server'] ?? 'https://sby.wablas.com', '/')
                ];
            }
        } catch (\Throwable $e) {}

        return [
            'token' => 'KE0xdOhEfgx0CqAobkuYex7eRnUFSclI51xWpTcJ9mvZA1LS2nZqaRx',
            'url'   => 'https://sby.wablas.com'
        ];
    }

    public function sendWablasMessage($phone, $message)
    {
        $wablas = $this->getWablasConfig();
        $token  = $wablas['token'];
        $server = $wablas['url'];

        if (empty($token)) {
            return ['status' => false, 'message' => 'Wablas token not configured'];
        }

        // Format phone number
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => rtrim($server, '/') . '/api/send-message',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query([
                'phone' => $phone,
                'message' => $message,
            ]),
            CURLOPT_HTTPHEADER => [
                'Authorization: ' . $token,
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            return ['status' => false, 'message' => $err];
        }
        return json_decode($response, true) ?: ['status' => true, 'response' => $response];
    }

    public function sendWablasImage($phone, $imageUrl, $caption = '')
    {
        $wablas = $this->getWablasConfig();
        $token  = $wablas['token'];
        $server = $wablas['url'];

        if (empty($token) || empty($imageUrl)) {
            return ['status' => false, 'message' => 'Wablas token or image URL missing'];
        }

        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => rtrim($server, '/') . '/api/send-image',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query([
                'phone'   => $phone,
                'image'   => $imageUrl,
                'caption' => $caption,
            ]),
            CURLOPT_HTTPHEADER => [
                'Authorization: ' . $token,
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            return ['status' => false, 'message' => $err];
        }
        return json_decode($response, true) ?: ['status' => true, 'response' => $response];
    }

    public function sendWablasDocument($phone, $documentUrl, $caption = '')
    {
        $wablas = $this->getWablasConfig();
        $token  = $wablas['token'];
        $server = $wablas['url'];

        if (empty($token) || empty($documentUrl)) {
            return ['status' => false, 'message' => 'Wablas token not configured'];
        }

        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => rtrim($server, '/') . '/api/send-document',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query([
                'phone' => $phone,
                'document' => $documentUrl,
                'caption' => $caption,
            ]),
            CURLOPT_HTTPHEADER => [
                'Authorization: ' . $token,
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            return ['status' => false, 'message' => $err];
        }
        return json_decode($response, true) ?: ['status' => true, 'response' => $response];
    }

    public static function send_push($tokens, $title, $body, $data = [])
    {
        $tokens = array_filter(array_unique((array)$tokens));
        if (empty($tokens)) {
            return [];
        }

        $accessToken = self::get_google_access_token();
        if (!$accessToken) return ['status' => false, 'message' => 'Failed to get access token'];

        $project_id = 'my-isn'; // From service account
        $url = "https://fcm.googleapis.com/v1/projects/{$project_id}/messages:send";

        // Batch query channel IDs in one query instead of querying per token inside loop
        $channelMap = [];
        try {
            $db = \Config\Database::connect();
            $channelRows = $db->table('ci_user_fcm_tokens')
                ->select('fcm_token, notification_channel')
                ->whereIn('fcm_token', $tokens)
                ->get()->getResultArray();
            foreach ($channelRows as $crow) {
                if (!empty($crow['notification_channel'])) {
                    $channelMap[$crow['fcm_token']] = $crow['notification_channel'];
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'FCM channel lookup error: ' . $e->getMessage());
        }

        $client = \Config\Services::curlrequest([], null, null, false);
        $client->setBody('');

        $results = [];

        foreach ($tokens as $token) {
            $channel_id = $channelMap[$token] ?? 'myisn_push_channel_notification_tone_swift_gesture';

            $payload = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => array_map('strval', $data),
                    'android' => [
                        'priority' => 'HIGH',
                        'notification' => [
                            'icon' => 'ic_notification',
                            'channel_id' => $channel_id,
                            'notification_priority' => 'PRIORITY_MAX'
                        ]
                    ]
                ]
            ];

            try {
                $response = $client->post($url, [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $accessToken,
                    ],
                    'json' => $payload,
                    'verify' => false,
                    'http_errors' => false,
                    'timeout' => 3,
                    'connect_timeout' => 2
                ]);

                $status = $response->getStatusCode();
                $resBody = json_decode($response->getBody(), true);

                if ($status >= 200 && $status < 300) {
                    $results[] = [
                        'token' => substr($token, 0, 10) . '...',
                        'success' => true,
                        'response' => $resBody
                    ];
                } else {
                    $results[] = [
                        'token' => substr($token, 0, 10) . '...',
                        'success' => false,
                        'error' => "HTTP $status",
                        'error_body' => $resBody
                    ];
                }
            } catch (\Exception $e) {
                $results[] = [
                    'token' => substr($token, 0, 10) . '...',
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }
        return $results;
    }

    public static function send_push_to_topic($topic, $title, $body, $data = [])
    {
        $accessToken = self::get_google_access_token();
        if (!$accessToken) return ['status' => false, 'message' => 'Failed to get access token'];

        $project_id = 'my-isn';
        $url = "https://fcm.googleapis.com/v1/projects/{$project_id}/messages:send";

        $client = \Config\Services::curlrequest([], null, null, false);
        $client->setBody('');

        $payload = [
            'message' => [
                'topic' => $topic,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => array_map('strval', $data),
                'android' => [
                    'priority' => 'HIGH',
                    'notification' => [
                        'icon' => 'ic_notification',
                        'channel_id' => 'myisn_push_channel',
                        'notification_priority' => 'PRIORITY_MAX'
                    ]
                ]
            ]
        ];

        try {
            $response = $client->post($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                ],
                'json' => $payload,
                'verify' => false,
                'http_errors' => false,
                'timeout' => 3,
                'connect_timeout' => 2
            ]);

            $status = $response->getStatusCode();
            $resBody = json_decode($response->getBody(), true);

            if ($status >= 200 && $status < 300) {
                return [
                    'success' => true,
                    'response' => $resBody
                ];
            } else {
                return [
                    'success' => false,
                    'error' => "HTTP $status",
                    'error_body' => $resBody
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public static function get_google_access_token()
    {
        $cacheKey = 'fcm_google_access_token_v1';
        $cachedToken = cache($cacheKey);
        if ($cachedToken) {
            return $cachedToken;
        }

        $file = APPPATH . 'Config/myisn-firebase.json';
        if (!file_exists($file)) {
            log_message('error', "Firebase JSON file not found at: $file");
            return false;
        }

        $key = json_decode(file_get_contents($file), true);
        $now = time();
        $payload = [
            'iss' => $key['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600
        ];

        $header = ['alg' => 'RS256', 'typ' => 'JWT'];

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($header)));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($payload)));
        $signatureInput = $base64UrlHeader . "." . $base64UrlPayload;

        openssl_sign($signatureInput, $signature, $key['private_key'], 'SHA256');
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        $jwt = $signatureInput . "." . $base64UrlSignature;

        $client = \Config\Services::curlrequest([], null, null, false);
        $client->setBody('');
        try {
            $response = $client->post('https://oauth2.googleapis.com/token', [
                'form_params' => [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt
                ],
                'verify' => false,
                'timeout' => 4,
                'connect_timeout' => 2
            ]);
            $resData = json_decode($response->getBody(), true);
            if (isset($resData['access_token'])) {
                log_message('info', 'Google Auth Success.');
                // Cache for 50 minutes (3000 seconds)
                cache()->save($cacheKey, $resData['access_token'], 3000);
                return $resData['access_token'];
            } else {
                log_message('error', 'Google Auth Fail. Response: ' . $response->getBody());
                return false;
            }
        } catch (\Exception $e) {
            log_message('error', 'Google Auth Exception: ' . $e->getMessage());
            return false;
        }
    }
}