<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class GoogleOAuth extends BaseConfig
{
    /**
     * Google OAuth Client ID
     * Dapatkan dari: https://console.cloud.google.com/
     */
    public string $clientId = '211917341464-0n126m649m7elr0j5o08tse9e984rvc8.apps.googleusercontent.com';

    /**
     * Google OAuth Client Secret
     */
    public string $clientSecret = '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';

    /**
     * Redirect URI — harus sama persis dengan yang didaftarkan di Google Console
     * Daftarkan URL ini di: Google Console → Credentials → Authorized redirect URIs
     */
    public string $redirectUri = 'https://istanakomputer.com/HRIS/erp/auth/googlecallback';
}
