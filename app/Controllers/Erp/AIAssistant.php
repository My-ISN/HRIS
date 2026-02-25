<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;

class AIAssistant extends BaseController
{
    public function index()
    {
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();

        $session = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$usession || !isset($usession['sup_user_id'])) {
            return redirect()->to(site_url('erp/auth/login'));
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        $data['title'] = 'AI Assistant | ' . $xin_system['application_name'];
        $data['path_url'] = 'ai_chat';
        $data['breadcrumbs'] = 'AI Assistant';

        // Memuat view 'erp/ai/ai_chat'
        $data['subview'] = view('erp/ai/ai_chat', $data);

        return view('erp/layout/layout_main', $data);
    }

    public function send()
    {
        // Hanya izinkan permintaan AJAX POST
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Hanya permintaan AJAX yang diperbolehkan']);
        }

        $request = service('request');
        $json = $request->getJSON(true);

        $prompt = trim($json['prompt'] ?? '');
        $user_id = (int)($json['user_id'] ?? 0);

        if (empty($prompt) || $user_id === 0) {
            return $this->response->setJSON([
                'error' => 'Prompt atau User ID tidak valid'
            ]);
        }

        $apiUrl = 'http://localhost:3000/api/v1/prediction/c8701bff-4523-4c18-bd45-722a054a9a6d'; //diganti jadi server online

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->post($apiUrl, [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'question' => $prompt
                ],
                'timeout' => 30,
            ]);

            $body = $response->getBody();
            log_message('debug', 'Flowise RAW RESPONSE: ' . $body);

            $result = json_decode($body, true);

            return $this->response->setJSON([
                'prompt' => $prompt,
                'response' => $result['text'] ?? '[NO TEXT FIELD]',
                'raw' => $result
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Flowise ERROR: ' . $e->getMessage());

            return $this->response->setJSON([
                'error'  => 'Gagal menghubungi API Flowise.',
                'detail' => $e->getMessage()
            ]);
        }
    }
}
