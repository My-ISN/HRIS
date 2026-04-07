<?php

namespace App\Controllers\Erp;

use App\Models\UsersModel;
use App\Models\SystemModel;

class BotWA extends \App\Controllers\BaseController
{
    private string $configPath;

    public function __construct()
    {
        $this->configPath = FCPATH . '../../bot/bot_config.json';
    }

    private function loadConfig(): array
    {
        if (!file_exists($this->configPath)) {
            return $this->defaultConfig();
        }
        $cfg = json_decode(file_get_contents($this->configPath), true);
        return $cfg ?? $this->defaultConfig();
    }

    private function defaultConfig(): array
    {
        return [
            'bot_active' => false,
            'provider'   => 'groq',
            'providers'  => [
                'groq'     => ['api_key' => '', 'model' => 'llama-3.1-8b-instant', 'endpoint' => 'https://api.groq.com/openai/v1/chat/completions'],
                'openai'   => ['api_key' => '', 'model' => 'gpt-4o-mini',           'endpoint' => 'https://api.openai.com/v1/chat/completions'],
                'gemini'   => ['api_key' => '', 'model' => 'gemini-1.5-flash',      'endpoint' => 'https://generativelanguage.googleapis.com/v1/openai/chat/completions'],
                'deepseek' => ['api_key' => '', 'model' => 'deepseek-chat',         'endpoint' => 'https://api.deepseek.com/v1/chat/completions'],
            ],
            'wablas_token' => '',
            'wablas_url'   => 'https://sby.wablas.com',
            'wa_provider'  => 'wablas',
            'fonnte_token' => '',
            'wa_cloud_token'      => '',
            'wa_phone_number_id'  => '',
            'wa_verify_token'     => 'hris2024bot',
            'updated_at'   => '',
        ];
    }

    private function saveConfig(array $cfg): bool
    {
        $cfg['updated_at'] = date('Y-m-d H:i:s');
        $dir = dirname($this->configPath);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        return (bool) file_put_contents($this->configPath, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function index()
    {
        $session   = \Config\Services::session();
        $usession  = $session->get('sup_username');
        $UsersModel  = new UsersModel();
        $SystemModel = new SystemModel();

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] !== 'company') {
            $session->setFlashdata('unauthorized_module', 'Akses ditolak.');
            return redirect()->to(site_url('erp/desk'));
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title']       = 'WhatsApp Bot | ' . $xin_system['application_name'];
        $data['path_url']    = 'bot_wa';
        $data['breadcrumbs'] = 'WhatsApp Bot';
        $data['config']      = $this->loadConfig();
        $data['debug_path']  = $this->configPath . ' | exists:' . (file_exists($this->configPath) ? 'YES' : 'NO') . ' | writable:' . (is_writable($this->configPath) ? 'YES' : 'NO');
        $data['config_writable'] = is_writable(dirname($this->configPath)) || is_writable($this->configPath);

        $data['subview'] = view('erp/bot/bot_wa', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function save()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();

        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] !== 'company') {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $request = \Config\Services::request();
        $cfg     = $this->loadConfig();

        // -- Trial only save --
        if ($request->getPost('trial_only') === '1') {
            $cfg['trial_mode'] = $request->getPost('trial_mode') === '1';
            $numbersJson = $request->getPost('trial_numbers_json');
            if ($numbersJson !== null) {
                $numbers = json_decode($numbersJson, true);
                $cfg['trial_numbers'] = is_array($numbers)
                    ? array_values(array_filter(array_map('trim', $numbers)))
                    : [];
            }
            if ($this->saveConfig($cfg)) {
                return $this->response->setJSON(['success' => true, 'message' => 'Trial config disimpan.']);
            }
            return $this->response->setJSON(['error' => 'Gagal menyimpan.']);
        }

        // -- Blacklist only save --
        if ($request->getPost('blacklist_only') === '1') {
            $numbersJson = $request->getPost('blacklist_numbers_json');
            if ($numbersJson !== null) {
                $numbers = json_decode($numbersJson, true);
                $cfg['blacklist_numbers'] = is_array($numbers)
                    ? array_values(array_filter(array_map('trim', $numbers)))
                    : [];
            }
            if ($this->saveConfig($cfg)) {
                return $this->response->setJSON(['success' => true, 'message' => 'Blacklist disimpan.']);
            }
            return $this->response->setJSON(['error' => 'Gagal menyimpan.']);
        }

        // -- Prompt only save --
        if ($request->getPost('prompt_only') === '1') {
            $prompt = $request->getPost('system_prompt');
            if ($prompt !== null) $cfg['system_prompt'] = trim($prompt);
            if ($this->saveConfig($cfg)) {
                return $this->response->setJSON(['success' => true, 'message' => 'System prompt disimpan.']);
            }
            return $this->response->setJSON(['error' => 'Gagal menyimpan.']);
        }

        // -- Full config save --
        $cfg['bot_active'] = $request->getPost('bot_active') === '1';
        $cfg['provider']   = $request->getPost('provider') ?? $cfg['provider'];

        // FIX: tambah deepseek
        foreach (['groq', 'openai', 'gemini', 'deepseek'] as $prov) {
            $key      = $request->getPost("api_key_{$prov}");
            $model    = $request->getPost("model_{$prov}");
            $endpoint = $request->getPost("endpoint_{$prov}");
            if ($key      !== null) $cfg['providers'][$prov]['api_key']  = trim($key);
            if ($model    !== null) $cfg['providers'][$prov]['model']    = trim($model);
            if ($endpoint !== null) $cfg['providers'][$prov]['endpoint'] = trim($endpoint);
        }

        $wToken = $request->getPost('wablas_token');
        $wUrl   = $request->getPost('wablas_url');
        if ($wToken !== null) $cfg['wablas_token'] = trim($wToken);
        if ($wUrl   !== null) $cfg['wablas_url']   = trim($wUrl);

        // WA provider selector + additional providers
        $waProvider = $request->getPost('wa_provider');
        if ($waProvider !== null) $cfg['wa_provider'] = trim($waProvider);

        $fonnteToken = $request->getPost('fonnte_token');
        if ($fonnteToken !== null) $cfg['fonnte_token'] = trim($fonnteToken);

        $waCloudToken = $request->getPost('wa_cloud_token');
        if ($waCloudToken !== null) $cfg['wa_cloud_token'] = trim($waCloudToken);

        $waPhoneId = $request->getPost('wa_phone_number_id');
        if ($waPhoneId !== null) $cfg['wa_phone_number_id'] = trim($waPhoneId);

        $waVerifyToken = $request->getPost('wa_verify_token');
        if ($waVerifyToken !== null) $cfg['wa_verify_token'] = trim($waVerifyToken);

        $prompt = $request->getPost('system_prompt');
        if ($prompt !== null) $cfg['system_prompt'] = trim($prompt);

        if ($this->saveConfig($cfg)) {
            return $this->response->setJSON(['success' => true, 'message' => 'Konfigurasi disimpan.']);
        } else {
            return $this->response->setJSON(['error' => 'Gagal menyimpan. Cek permission file bot_config.json.']);
        }
    }

    public function savetrial()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();

        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] !== 'company') {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $request = \Config\Services::request();
        $cfg = $this->loadConfig();

        $cfg['trial_mode'] = $request->getPost('trial_mode') === '1';

        $numbersJson = $request->getPost('trial_numbers_json');
        if ($numbersJson !== null) {
            $numbers = json_decode($numbersJson, true);
            $cfg['trial_numbers'] = is_array($numbers)
                ? array_values(array_filter(array_map('trim', $numbers)))
                : [];
        }

        if ($this->saveConfig($cfg)) {
            return $this->response->setJSON(['success' => true, 'message' => 'Trial config disimpan.']);
        }
        return $this->response->setJSON(['error' => 'Gagal menyimpan.']);
    }

    public function toggle()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();

        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] !== 'company') {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $cfg = $this->loadConfig();
        $cfg['bot_active'] = !$cfg['bot_active'];

        if ($this->saveConfig($cfg)) {
            return $this->response->setJSON([
                'success'    => true,
                'bot_active' => $cfg['bot_active'],
                'message'    => $cfg['bot_active'] ? 'Bot dinyalakan ✅' : 'Bot dimatikan ❌',
            ]);
        }
        return $this->response->setJSON(['error' => 'Gagal toggle.']);
    }
}
