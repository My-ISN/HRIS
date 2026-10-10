<?php

namespace App\Commands;

use App\Libraries\WhatsAppMessageBatcher;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use PDO;

class ProcessWhatsAppMessages extends BaseCommand
{
    protected $group       = 'WhatsApp';
    protected $name        = 'wa:process-messages';
    protected $description = 'Process debounced WhatsApp message batches from the durable queue.';

    public function run(array $params)
    {
        class_exists(\App\Controllers\Erp\BotWA::class);
        $pdo = \App\Controllers\Erp\connectDB();
        WhatsAppMessageBatcher::ensureSchema($pdo);
        $nextCleanupAt = 0;

        $once = in_array('--once', $params, true);
        $baseUrl = null;
        foreach ($params as $param) {
            if (strpos($param, 'http://') === 0 || strpos($param, 'https://') === 0) {
                $baseUrl = $param;
                break;
            }
        }
        $url = $this->resolveEndpoint($baseUrl ?: config('App')->baseURL);
        CLI::write('WhatsApp batching worker started: ' . $url, 'yellow');

        do {
            try {
                if (time() >= $nextCleanupAt) {
                    $deleted = WhatsAppMessageBatcher::cleanupProcessed($pdo, 30);
                    if ($deleted > 0) {
                        CLI::write('Removed ' . $deleted . ' processed WhatsApp queue rows older than 30 days.', 'yellow');
                    }
                    $nextCleanupAt = time() + 3600;
                }

                $batch = WhatsAppMessageBatcher::claimNextBatch($pdo, 3);
                if ($batch) {
                    $this->dispatchBatch($pdo, $url, $batch);
                } elseif (!$once) {
                    usleep(250000);
                }
            } catch (\Throwable $e) {
                CLI::error('WhatsApp batching worker error: ' . $e->getMessage());
                if ($once) {
                    throw $e;
                }
                usleep(1000000);
            }
        } while (!$once);
    }

    private function resolveEndpoint(string $baseUrl): string
    {
        if (substr($baseUrl, -strlen('/webhook-wa/process-batch')) === '/webhook-wa/process-batch') {
            return $baseUrl;
        }

        $appConfig = config('App');
        $baseUrl = rtrim($baseUrl, '/');
        $indexPage = trim($appConfig->indexPage, '/');
        if ($indexPage !== '' && substr($baseUrl, -strlen('/' . $indexPage)) !== '/' . $indexPage) {
            $baseUrl .= '/' . $indexPage;
        }
        return $baseUrl . '/webhook-wa/process-batch';
    }

    private function dispatchBatch(PDO $pdo, string $url, array $batch): void
    {
        $payload = [
            'phone' => $batch['phone'],
            'batch_id' => $batch['batch_id'],
            'claim_token' => $batch['claim_token'],
            'message' => $batch['message'],
        ];
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            WhatsAppMessageBatcher::retryClaimedBatch(
                $pdo,
                $batch['phone'],
                $batch['batch_id'],
                $batch['claim_token']
            );
            throw new \RuntimeException('Could not encode the WhatsApp batch payload.');
        }

        $signature = WhatsAppMessageBatcher::signature(
            $batch['batch_id'],
            $batch['phone'],
            $batch['claim_token'],
            $batch['message']
        );
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-WA-Batch-Signature: ' . $signature,
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 180,
        ]);
        $response = curl_exec($curl);
        $curlError = curl_error($curl);
        $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($response !== false && $statusCode >= 200 && $statusCode < 300) {
            WhatsAppMessageBatcher::completeBatch(
                $pdo,
                $batch['phone'],
                $batch['batch_id'],
                $batch['claim_token']
            );
            CLI::write('Processed WhatsApp batch for ' . $batch['phone'], 'green');
            return;
        }

        $released = WhatsAppMessageBatcher::retryClaimedBatch(
            $pdo,
            $batch['phone'],
            $batch['batch_id'],
            $batch['claim_token']
        );
        $detail = $curlError !== '' ? $curlError : 'HTTP ' . $statusCode;
        CLI::error('WhatsApp batch failed for ' . $batch['phone'] . ': ' . $detail
            . ($released ? ' (safe to retry)' : ' (dispatch outcome uncertain; retained for review)'));
        if ($released) {
            usleep(1000000);
        }
    }
}
