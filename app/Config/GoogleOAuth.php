<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class GoogleOAuth extends BaseConfig
{
    /**
     * Google OAuth Client ID
     * Dapatkan dari: https://console.cloud.google.com/
     */
    /**
     * Google OAuth Client ID (diambil dari .env atau ci_erp_company_settings)
     */
    public string $clientId = '';

    /**
     * Google OAuth Client Secret (diambil dari .env atau ci_erp_company_settings)
     */
    public string $clientSecret = '';

    public function __construct()
    {
        parent::__construct();
        try {
            $db = \Config\Database::connect();
            $row = $db->table('ci_erp_company_settings')
                ->select('google_oauth_client_id, google_oauth_client_secret')
                ->where('setting_id', 1)
                ->get()
                ->getRowArray();
            if ($row && !empty($row['google_oauth_client_id']) && !empty($row['google_oauth_client_secret'])) {
                $this->clientId = trim((string) $row['google_oauth_client_id']);
                $this->clientSecret = trim((string) $row['google_oauth_client_secret']);
                return;
            }
        } catch (\Throwable $e) {
            log_message('error', 'GoogleOAuth config load failed: ' . $e->getMessage());
        }

        $envId = getenv('GOOGLE_OAUTH_CLIENT_ID') ?: ($_ENV['GOOGLE_OAUTH_CLIENT_ID'] ?? '');
        $envSecret = getenv('GOOGLE_OAUTH_CLIENT_SECRET') ?: ($_ENV['GOOGLE_OAUTH_CLIENT_SECRET'] ?? '');
        if ($envId !== '' && $envSecret !== '') {
            $this->clientId = (string) $envId;
            $this->clientSecret = (string) $envSecret;
        }
    }

    /**
     * Redirect URI — harus sama persis dengan yang didaftarkan di Google Console
     * Daftarkan URL ini di: Google Console → Credentials → Authorized redirect URIs
     */
    public string $redirectUri = 'https://istanakomputer.com/HRIS/erp/auth/googlecallback';
}
