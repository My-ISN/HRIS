<?php

namespace App\Libraries;

use InvalidArgumentException;
use PDO;
use RuntimeException;

class WhatsAppConversationState
{
    private const ALLOWED_STATES = ['ACTIVE', 'CAUTION', 'PAUSED_EMOTION', 'STOP_REQUESTED', 'HUMAN_HANDOFF'];
    private static $readyConnections = [];

    public static function ensureSchema($connection): void
    {
        $connectionId = spl_object_hash($connection);
        if (isset(self::$readyConnections[$connectionId])) {
            return;
        }

        if (!($connection instanceof PDO)) {
            $connection->query("CREATE TABLE IF NOT EXISTS bot_conversation_state (
                phone VARCHAR(30) NOT NULL PRIMARY KEY,
                state VARCHAR(24) NOT NULL DEFAULT 'ACTIVE',
                emotion VARCHAR(32) NOT NULL DEFAULT 'NORMAL',
                confidence DECIMAL(4,3) NOT NULL DEFAULT 1.000,
                reason VARCHAR(255) DEFAULT NULL,
                apology_sent TINYINT(1) NOT NULL DEFAULT 0,
                last_message_id VARCHAR(150) DEFAULT NULL,
                last_auto_reply_at DATETIME DEFAULT NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            self::$readyConnections[$connectionId] = true;
            return;
        }

        if ($connection->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $connection->exec("CREATE TABLE IF NOT EXISTS bot_conversation_state (
                phone VARCHAR(30) NOT NULL PRIMARY KEY,
                state VARCHAR(24) NOT NULL DEFAULT 'ACTIVE',
                emotion VARCHAR(32) NOT NULL DEFAULT 'NORMAL',
                confidence DECIMAL(4,3) NOT NULL DEFAULT 1.000,
                reason VARCHAR(255) DEFAULT NULL,
                apology_sent INTEGER NOT NULL DEFAULT 0,
                last_message_id VARCHAR(150) DEFAULT NULL,
                last_auto_reply_at DATETIME DEFAULT NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )");
            self::$readyConnections[$connectionId] = true;
            return;
        }

        $connection->exec("CREATE TABLE IF NOT EXISTS bot_conversation_state (
            phone VARCHAR(30) NOT NULL PRIMARY KEY,
            state VARCHAR(24) NOT NULL DEFAULT 'ACTIVE',
            emotion VARCHAR(32) NOT NULL DEFAULT 'NORMAL',
            confidence DECIMAL(4,3) NOT NULL DEFAULT 1.000,
            reason VARCHAR(255) DEFAULT NULL,
            apology_sent TINYINT(1) NOT NULL DEFAULT 0,
            last_message_id VARCHAR(150) DEFAULT NULL,
            last_auto_reply_at DATETIME DEFAULT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        self::$readyConnections[$connectionId] = true;
    }

    public static function get($connection, string $phone): array
    {
        if ($connection instanceof PDO) {
            $stmt = $connection->prepare('SELECT state, emotion, confidence, reason, apology_sent, updated_at FROM bot_conversation_state WHERE phone = ?');
            $stmt->execute([$phone]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $row = $connection->query(
                'SELECT state, emotion, confidence, reason, apology_sent, updated_at FROM bot_conversation_state WHERE phone = ?',
                [$phone]
            )->getRowArray();
        }

        return $row ?: [
            'state' => 'ACTIVE',
            'emotion' => 'NORMAL',
            'confidence' => 1.0,
            'reason' => null,
            'apology_sent' => 0,
            'updated_at' => null,
        ];
    }

    public static function allowsAutoReply($connection, string $phone): bool
    {
        return in_array(self::get($connection, $phone)['state'], ['ACTIVE', 'CAUTION'], true);
    }

    public static function allowsBroadcast($connection, string $phone): bool
    {
        self::ensureSchema($connection);
        return self::get($connection, $phone)['state'] === 'ACTIVE';
    }

    public static function acquireReplySlot(PDO $pdo, string $phone, int $cooldownSeconds = 3): bool
    {
        self::ensureSchema($pdo);
        $ignore = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
        $pdo->prepare("$ignore INTO bot_conversation_state (phone) VALUES (?)")->execute([$phone]);

        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $stmt = $pdo->prepare("
                UPDATE bot_conversation_state
                SET last_auto_reply_at = CURRENT_TIMESTAMP
                WHERE phone = ?
                  AND state IN ('ACTIVE', 'CAUTION')
                  AND (last_auto_reply_at IS NULL OR last_auto_reply_at <= datetime('now', ?))
            ");
            $stmt->execute([$phone, '-' . max(0, $cooldownSeconds) . ' seconds']);
        } else {
            $stmt = $pdo->prepare("
                UPDATE bot_conversation_state
                SET last_auto_reply_at = NOW()
                WHERE phone = ?
                  AND state IN ('ACTIVE', 'CAUTION')
                  AND (last_auto_reply_at IS NULL OR last_auto_reply_at <= DATE_SUB(NOW(), INTERVAL ? SECOND))
            ");
            $stmt->execute([$phone, max(0, $cooldownSeconds)]);
        }

        return $stmt->rowCount() === 1;
    }

    public static function transition(
        PDO $pdo,
        string $phone,
        string $nextState,
        string $emotion,
        float $confidence,
        string $reason,
        $messageId = null,
        bool $reserveApology = false,
        bool $force = false
    ): array {
        if (!in_array($nextState, self::ALLOWED_STATES, true)) {
            throw new InvalidArgumentException('Unknown WhatsApp conversation state.');
        }
        self::ensureSchema($pdo);

        $startedTransaction = !$pdo->inTransaction();
        if ($startedTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $ignore = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
            $pdo->prepare("$ignore INTO bot_conversation_state (phone) VALUES (?)")->execute([$phone]);
            $lock = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? '' : ' FOR UPDATE';
            $stmt = $pdo->prepare("SELECT state, apology_sent FROM bot_conversation_state WHERE phone = ?$lock");
            $stmt->execute([$phone]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$current) {
                throw new RuntimeException('Conversation state row could not be created.');
            }

            $terminalStates = ['PAUSED_EMOTION', 'STOP_REQUESTED', 'HUMAN_HANDOFF'];
            if (!$force && in_array($current['state'], $terminalStates, true)) {
                if ($startedTransaction) {
                    $pdo->commit();
                }
                return ['state' => $current['state'], 'send_apology' => false, 'blocked' => true];
            }

            if (!$force && $current['state'] === 'CAUTION' && $nextState === 'ACTIVE') {
                $nextState = 'CAUTION';
            }

            $sendApology = $reserveApology && (int)$current['apology_sent'] === 0;
            $safeMessageId = is_scalar($messageId) ? substr((string)$messageId, 0, 150) : null;
            $update = $pdo->prepare("
                UPDATE bot_conversation_state
                SET state = ?, emotion = ?, confidence = ?, reason = ?, last_message_id = ?,
                    apology_sent = CASE WHEN ? = 1 THEN 1 WHEN ? = 1 THEN 0 ELSE apology_sent END,
                    updated_at = CURRENT_TIMESTAMP
                WHERE phone = ?
            ");
            $update->execute([
                $nextState,
                $emotion,
                max(0, min(1, $confidence)),
                mb_substr($reason, 0, 255),
                $safeMessageId,
                $sendApology ? 1 : 0,
                $force && $nextState === 'ACTIVE' ? 1 : 0,
                $phone,
            ]);

            if ($startedTransaction) {
                $pdo->commit();
            }

            return ['state' => $nextState, 'send_apology' => $sendApology, 'blocked' => false];
        } catch (\Throwable $e) {
            if ($startedTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
