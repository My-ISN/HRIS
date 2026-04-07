<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;

class AIAssistant extends BaseController
{
    public function handle()
    {
        header('Content-Type: application/json');

        $request = service('request');
        $json = $request->getJSON(true);

        $prompt = $json['prompt'] ?? '';
        $user_id = (int)($json['user_id'] ?? 0);

        if (empty($prompt) || $user_id === 0) {
            echo json_encode(['error' => 'Prompt atau User ID tidak valid']);
            return;
        }

        $apiKey = getenv('OPENROUTER_API_KEY');
        if (!$apiKey) {
            echo json_encode(['error' => 'API Key tidak ditemukan di .env']);
            return;
        }

        try {
            $client = \Config\Services::curlrequest();
            $response = $client->post(
                'https://openrouter.ai/api/v1/chat/completions',
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $apiKey,
                        'Content-Type'  => 'application/json',
                    ],
                    'json' => [
                        'model'    => 'mistralai/mistral-7b-instruct',
                        'messages' => [
                            ['role' => 'user', 'content' => $prompt]
                        ]
                    ],
                    'timeout' => 30,
                ]
            );

            $result = json_decode($response->getBody(), true);

            // Tambahkan debug full response
            echo json_encode([
                'debug' => true,
                'raw_response' => $result,
                'body' => $response->getBody(), // ini mentahan asli, untuk cek kesalahan format
                'prompt' => $prompt
            ]);
            exit;


            $ai_response = $result['choices'][0]['message']['content'] ?? null;

            if (!$ai_response) {
                echo json_encode([
                    'error' => 'AI tidak memberikan jawaban.',
                    'raw_response' => $result
                ]);
                return;
            }

            // Simpan ke database
            $db = \Config\Database::connect();
            $db->table('ci_ai_logs')->insert([
                'user_id'       => $user_id,
                'prompt'        => $prompt,
                'response'      => $ai_response,
                'template_used' => null,
                'worklog_id'    => null,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);

            echo json_encode(['response' => $ai_response]);
        } catch (\Exception $e) {
            echo json_encode([
                'error'  => 'Gagal menghubungi OpenRouter.',
                'detail' => $e->getMessage()
            ]);
        }
    }
}