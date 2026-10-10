<?php

namespace App\Libraries;

use PDO;
use RuntimeException;

class WhatsAppMessageBatcher
{
    public static function internalSecret(): string
    {
        return getenv('BOT_WA_WEBHOOK_SECRET') ?: 'hris2024bot';
    }

    public static function ensureSchema(PDO $pdo): void
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS bot_wa_message_batch_state (
                phone VARCHAR(30) NOT NULL PRIMARY KEY,
                last_message_at DATETIME DEFAULT NULL,
                claim_token VARCHAR(32) DEFAULT NULL,
                batch_id VARCHAR(32) DEFAULT NULL,
                claim_status VARCHAR(16) DEFAULT NULL
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS bot_wa_message_queue (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                dedupe_key VARCHAR(191) NOT NULL UNIQUE,
                phone VARCHAR(30) NOT NULL,
                message_text TEXT NOT NULL,
                push_name VARCHAR(150) DEFAULT NULL,
                received_at DATETIME NOT NULL,
                status VARCHAR(16) NOT NULL DEFAULT 'pending',
                batch_id VARCHAR(32) DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )");
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_wa_message_queue_phone_status ON bot_wa_message_queue (phone, status, id)');
            return;
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS bot_wa_message_batch_state (
            phone VARCHAR(30) NOT NULL PRIMARY KEY,
            last_message_at DATETIME(6) DEFAULT NULL,
            claim_token VARCHAR(32) DEFAULT NULL,
            batch_id VARCHAR(32) DEFAULT NULL,
            claim_status VARCHAR(16) DEFAULT NULL,
            KEY idx_wa_batch_ready (claim_token, last_message_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS bot_wa_message_queue (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            dedupe_key VARCHAR(191) NOT NULL UNIQUE,
            phone VARCHAR(30) NOT NULL,
            message_text TEXT NOT NULL,
            push_name VARCHAR(150) DEFAULT NULL,
            received_at DATETIME(6) NOT NULL,
            status VARCHAR(16) NOT NULL DEFAULT 'pending',
            batch_id VARCHAR(32) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_wa_message_queue_phone_status (phone, status, id),
            KEY idx_wa_message_queue_batch (batch_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public static function createDedupeKey(string $phone, string $text, string $type, $messageId = null, $timestamp = null): string
    {
        if (is_scalar($messageId) && (string) $messageId !== '') {
            return 'provider:' . substr((string) $messageId, 0, 180);
        }

        $eventTime = is_scalar($timestamp) && (string) $timestamp !== ''
            ? (string) $timestamp
            : (string) floor(microtime(true) / 2);

        return 'fallback:' . hash('sha256', $phone . "\0" . $type . "\0" . $text . "\0" . $eventTime);
    }

    public static function enqueue(PDO $pdo, string $phone, string $text, ?string $pushName, string $dedupeKey): bool
    {
        self::ensureSchema($pdo);
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $startedTransaction = !$pdo->inTransaction();
        if ($startedTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $ignore = $driver === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
            $pdo->prepare("$ignore INTO bot_wa_message_batch_state (phone) VALUES (?)")->execute([$phone]);
            $lock = $driver === 'sqlite' ? '' : ' FOR UPDATE';
            $state = $pdo->prepare("SELECT phone FROM bot_wa_message_batch_state WHERE phone = ?$lock");
            $state->execute([$phone]);
            if (!$state->fetch(PDO::FETCH_ASSOC)) {
                throw new RuntimeException('Could not create the customer message batch state.');
            }

            $now = $driver === 'sqlite' ? 'CURRENT_TIMESTAMP' : 'NOW(6)';
            $insert = $pdo->prepare("$ignore INTO bot_wa_message_queue (dedupe_key, phone, message_text, push_name, received_at) VALUES (?, ?, ?, ?, $now)");
            $insert->execute([$dedupeKey, $phone, $text, $pushName]);
            $inserted = $insert->rowCount() === 1;
            if ($inserted) {
                $pdo->prepare("UPDATE bot_wa_message_batch_state SET last_message_at = $now WHERE phone = ?")
                    ->execute([$phone]);
            }

            if ($startedTransaction) {
                $pdo->commit();
            }
            return $inserted;
        } catch (\Throwable $e) {
            if ($startedTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function claimNextBatch(PDO $pdo, int $debounceSeconds = 3, int $limit = 50): ?array
    {
        self::ensureSchema($pdo);
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $debounceSeconds = max(1, min(10, $debounceSeconds));
        $limit = max(1, min(100, $limit));

        if ($driver === 'sqlite') {
            $candidateQuery = $pdo->prepare("
                SELECT s.phone
                FROM bot_wa_message_batch_state s
                WHERE s.claim_token IS NULL
                  AND s.last_message_at <= datetime('now', ?)
                  AND EXISTS (SELECT 1 FROM bot_wa_message_queue q WHERE q.phone = s.phone AND q.status = 'pending')
                ORDER BY s.last_message_at ASC
                LIMIT 20
            ");
            $candidateQuery->execute(['-' . $debounceSeconds . ' seconds']);
        } else {
            $candidateQuery = $pdo->query("
                SELECT s.phone
                FROM bot_wa_message_batch_state s
                WHERE s.claim_token IS NULL
                  AND s.last_message_at <= DATE_SUB(NOW(6), INTERVAL {$debounceSeconds} SECOND)
                  AND EXISTS (SELECT 1 FROM bot_wa_message_queue q WHERE q.phone = s.phone AND q.status = 'pending')
                ORDER BY s.last_message_at ASC
                LIMIT 20
            ");
        }

        foreach ($candidateQuery->fetchAll(PDO::FETCH_COLUMN) as $phone) {
            $startedTransaction = !$pdo->inTransaction();
            if ($startedTransaction) {
                $pdo->beginTransaction();
            }

            try {
                $lock = $driver === 'sqlite' ? '' : ' FOR UPDATE';
                $stateQuery = $pdo->prepare("SELECT phone, claim_token, last_message_at FROM bot_wa_message_batch_state WHERE phone = ?$lock");
                $stateQuery->execute([$phone]);
                $state = $stateQuery->fetch(PDO::FETCH_ASSOC);
                if (!$state || $state['claim_token'] !== null || !self::isDebounceElapsed($pdo, $state['last_message_at'], $debounceSeconds)) {
                    if ($startedTransaction) {
                        $pdo->commit();
                    }
                    continue;
                }

                $queueLock = $driver === 'sqlite' ? '' : ' FOR UPDATE';
                $messagesQuery = $pdo->prepare("SELECT id, message_text, push_name, received_at FROM bot_wa_message_queue WHERE phone = ? AND status = 'pending' ORDER BY id ASC LIMIT $limit$queueLock");
                $messagesQuery->execute([$phone]);
                $messages = $messagesQuery->fetchAll(PDO::FETCH_ASSOC);
                if (!$messages) {
                    if ($startedTransaction) {
                        $pdo->commit();
                    }
                    continue;
                }

                $claimToken = bin2hex(random_bytes(16));
                $batchId = bin2hex(random_bytes(16));
                $ids = array_map('intval', array_column($messages, 'id'));
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $claim = $pdo->prepare("UPDATE bot_wa_message_queue SET status = 'claimed', batch_id = ? WHERE status = 'pending' AND id IN ($placeholders)");
                $claim->execute(array_merge([$batchId], $ids));
                if ($claim->rowCount() !== count($ids)) {
                    throw new RuntimeException('Some customer messages changed while claiming a batch.');
                }

                $pdo->prepare("UPDATE bot_wa_message_batch_state SET claim_token = ?, batch_id = ?, claim_status = 'claimed' WHERE phone = ?")
                    ->execute([$claimToken, $batchId, $phone]);

                if ($startedTransaction) {
                    $pdo->commit();
                }

                return [
                    'phone' => $phone,
                    'batch_id' => $batchId,
                    'claim_token' => $claimToken,
                    'messages' => $messages,
                    'message' => self::formatMessages($messages),
                    'push_name' => end($messages)['push_name'] ?? null,
                ];
            } catch (\Throwable $e) {
                if ($startedTransaction && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }

        return null;
    }

    public static function beginBatch(PDO $pdo, string $phone, string $batchId, string $claimToken): ?array
    {
        self::ensureSchema($pdo);
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $startedTransaction = !$pdo->inTransaction();
        if ($startedTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $lock = $driver === 'sqlite' ? '' : ' FOR UPDATE';
            $stateQuery = $pdo->prepare("SELECT claim_status FROM bot_wa_message_batch_state WHERE phone = ? AND batch_id = ? AND claim_token = ?$lock");
            $stateQuery->execute([$phone, $batchId, $claimToken]);
            $state = $stateQuery->fetch(PDO::FETCH_ASSOC);
            if (!$state || $state['claim_status'] !== 'claimed') {
                if ($startedTransaction) {
                    $pdo->commit();
                }
                return null;
            }

            $messagesQuery = $pdo->prepare("SELECT id, message_text, push_name, received_at FROM bot_wa_message_queue WHERE phone = ? AND batch_id = ? AND status = 'claimed' ORDER BY id ASC");
            $messagesQuery->execute([$phone, $batchId]);
            $messages = $messagesQuery->fetchAll(PDO::FETCH_ASSOC);
            if (!$messages) {
                throw new RuntimeException('Claimed message batch has no messages.');
            }

            $pdo->prepare("UPDATE bot_wa_message_batch_state SET claim_status = 'processing' WHERE phone = ? AND batch_id = ? AND claim_token = ? AND claim_status = 'claimed'")
                ->execute([$phone, $batchId, $claimToken]);
            if ($startedTransaction) {
                $pdo->commit();
            }

            return [
                'phone' => $phone,
                'batch_id' => $batchId,
                'claim_token' => $claimToken,
                'messages' => $messages,
                'message' => self::formatMessages($messages),
                'push_name' => end($messages)['push_name'] ?? null,
            ];
        } catch (\Throwable $e) {
            if ($startedTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function completeBatch(PDO $pdo, string $phone, string $batchId, string $claimToken): bool
    {
        self::ensureSchema($pdo);
        $startedTransaction = !$pdo->inTransaction();
        if ($startedTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $done = $pdo->prepare("UPDATE bot_wa_message_queue SET status = 'processed' WHERE phone = ? AND batch_id = ? AND status = 'claimed'");
            $done->execute([$phone, $batchId]);
            $release = $pdo->prepare("UPDATE bot_wa_message_batch_state SET claim_token = NULL, batch_id = NULL, claim_status = NULL WHERE phone = ? AND batch_id = ? AND claim_token = ? AND claim_status = 'processing'");
            $release->execute([$phone, $batchId, $claimToken]);
            if ($release->rowCount() !== 1) {
                $alreadyCompleted = self::isBatchCompleted($pdo, $phone, $batchId);
                if ($startedTransaction) {
                    $pdo->commit();
                }
                if ($alreadyCompleted) {
                    return true;
                }
                throw new RuntimeException('Message batch completion did not own the conversation claim.');
            }
            if ($startedTransaction) {
                $pdo->commit();
            }
            return $done->rowCount() > 0;
        } catch (\Throwable $e) {
            if ($startedTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function isBatchCompleted(PDO $pdo, string $phone, string $batchId): bool
    {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bot_wa_message_queue WHERE phone = ? AND batch_id = ? AND status = 'processed'");
        $stmt->execute([$phone, $batchId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function cleanupProcessed(PDO $pdo, int $retentionDays = 30): int
    {
        self::ensureSchema($pdo);
        $retentionDays = max(2, min(365, $retentionDays));
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $stmt = $pdo->prepare("DELETE FROM bot_wa_message_queue WHERE status = 'processed' AND created_at < datetime('now', ?)");
            $stmt->execute(['-' . $retentionDays . ' days']);
            return $stmt->rowCount();
        } else {
            return (int) $pdo->exec("DELETE FROM bot_wa_message_queue WHERE status = 'processed' AND created_at < DATE_SUB(NOW(), INTERVAL {$retentionDays} DAY)");
        }
    }

    public static function retryClaimedBatch(PDO $pdo, string $phone, string $batchId, string $claimToken): bool
    {
        self::ensureSchema($pdo);
        $startedTransaction = !$pdo->inTransaction();
        if ($startedTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $release = $pdo->prepare("UPDATE bot_wa_message_batch_state SET claim_token = NULL, batch_id = NULL, claim_status = NULL WHERE phone = ? AND batch_id = ? AND claim_token = ? AND claim_status = 'claimed'");
            $release->execute([$phone, $batchId, $claimToken]);
            if ($release->rowCount() !== 1) {
                if ($startedTransaction) {
                    $pdo->commit();
                }
                return false;
            }
            $pdo->prepare("UPDATE bot_wa_message_queue SET status = 'pending', batch_id = NULL WHERE phone = ? AND batch_id = ? AND status = 'claimed'")
                ->execute([$phone, $batchId]);
            if ($startedTransaction) {
                $pdo->commit();
            }
            return true;
        } catch (\Throwable $e) {
            if ($startedTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function signature(string $batchId, string $phone, string $claimToken, string $message): string
    {
        $payload = implode("\0", [$batchId, $phone, $claimToken, $message]);
        return hash_hmac('sha256', $payload, self::internalSecret());
    }

    private static function formatMessages(array $messages): string
    {
        $parts = [];
        foreach ($messages as $index => $message) {
            $parts[] = '[Pesan ' . ($index + 1) . '] ' . trim((string) $message['message_text']);
        }
        return implode("\n", $parts);
    }

    private static function isDebounceElapsed(PDO $pdo, string $lastMessageAt, int $seconds): bool
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $query = $pdo->prepare("SELECT datetime(?) <= datetime('now', ?)");
            $query->execute([$lastMessageAt, '-' . $seconds . ' seconds']);
            return (bool) $query->fetchColumn();
        }

        $query = $pdo->prepare("SELECT ? <= DATE_SUB(NOW(6), INTERVAL {$seconds} SECOND)");
        $query->execute([$lastMessageAt]);
        return (bool) $query->fetchColumn();
    }
}
