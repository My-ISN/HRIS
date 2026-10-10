<?php

namespace Tests\Unit;

use App\Libraries\WhatsAppMessageBatcher;
use PDO;
use PHPUnit\Framework\TestCase;

class WhatsAppMessageBatcherTest extends TestCase
{
    private $databasePath;
    private $pdo;

    protected function setUp(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('PDO SQLite is required for queue tests.');
        }

        $this->databasePath = sys_get_temp_dir() . '/wa-batching-' . bin2hex(random_bytes(8)) . '.sqlite';
        $this->pdo = new PDO('sqlite:' . $this->databasePath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        WhatsAppMessageBatcher::ensureSchema($this->pdo);
    }

    protected function tearDown(): void
    {
        if ($this->pdo) {
            $this->pdo = null;
        }
        if ($this->databasePath && file_exists($this->databasePath)) {
            unlink($this->databasePath);
        }
    }

    public function testBurstMessagesFromOneCustomerAreCombinedIntoOneBatch(): void
    {
        $this->enqueue('628111111111', 'Berapa harga sewa?', 'message-1');
        $this->enqueue('628111111111', 'Lokasinya di mana?', 'message-2');
        $this->enqueue('628111111111', 'Bisa untuk pribadi?', 'message-3');
        $this->ageCustomerMessages('628111111111', 4);

        $batch = WhatsAppMessageBatcher::claimNextBatch($this->pdo, 3);

        $this->assertSame('628111111111', $batch['phone']);
        $this->assertSame(
            "[Pesan 1] Berapa harga sewa?\n[Pesan 2] Lokasinya di mana?\n[Pesan 3] Bisa untuk pribadi?",
            $batch['message']
        );
        $this->assertCount(3, $batch['messages']);
    }

    public function testNewMessageRestartsTheDebounceWindow(): void
    {
        $this->enqueue('628111111111', 'Pesan pertama', 'message-1');
        $this->ageCustomerMessages('628111111111', 2);
        $this->enqueue('628111111111', 'Pesan kedua', 'message-2');

        $this->assertNull(WhatsAppMessageBatcher::claimNextBatch($this->pdo, 3));

        $this->ageCustomerMessages('628111111111', 4);
        $batch = WhatsAppMessageBatcher::claimNextBatch($this->pdo, 3);
        $this->assertSame("[Pesan 1] Pesan pertama\n[Pesan 2] Pesan kedua", $batch['message']);
    }

    public function testCustomersReceiveSeparateBatches(): void
    {
        $this->enqueue('628111111111', 'Pertanyaan pelanggan satu', 'message-1');
        $this->enqueue('628222222222', 'Pertanyaan pelanggan dua', 'message-2');
        $this->ageCustomerMessages('628111111111', 4);
        $this->ageCustomerMessages('628222222222', 4);

        $first = WhatsAppMessageBatcher::claimNextBatch($this->pdo, 3);
        $second = WhatsAppMessageBatcher::claimNextBatch($this->pdo, 3);

        $this->assertNotSame($first['phone'], $second['phone']);
        $this->assertStringNotContainsString($second['messages'][0]['message_text'], $first['message']);
    }

    public function testSingleMessageCanBeClaimedAfterDebounce(): void
    {
        $this->enqueue('628111111111', 'Halo', 'message-1');
        $this->ageCustomerMessages('628111111111', 4);

        $batch = WhatsAppMessageBatcher::claimNextBatch($this->pdo, 3);

        $this->assertSame('[Pesan 1] Halo', $batch['message']);
    }

    public function testDuplicateProviderMessageIdIsEnqueuedOnlyOnce(): void
    {
        $this->assertTrue($this->enqueue('628111111111', 'Pesan sama', 'message-1'));
        $this->assertFalse($this->enqueue('628111111111', 'Pesan sama', 'message-1'));
        $this->assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM bot_wa_message_queue')->fetchColumn());
    }

    public function testMessagesArrivingDuringProcessingWaitForTheNextBatch(): void
    {
        $this->enqueue('628111111111', 'Pesan pertama', 'message-1');
        $this->ageCustomerMessages('628111111111', 4);
        $claimed = WhatsAppMessageBatcher::claimNextBatch($this->pdo, 3);
        $processing = WhatsAppMessageBatcher::beginBatch(
            $this->pdo,
            $claimed['phone'],
            $claimed['batch_id'],
            $claimed['claim_token']
        );
        $this->assertSame($claimed['message'], $processing['message']);

        $this->enqueue('628111111111', 'Pesan saat AI bekerja', 'message-2');
        $this->assertNull(WhatsAppMessageBatcher::claimNextBatch($this->pdo, 3));

        $this->assertTrue(WhatsAppMessageBatcher::completeBatch(
            $this->pdo,
            $claimed['phone'],
            $claimed['batch_id'],
            $claimed['claim_token']
        ));
        $this->ageCustomerMessages('628111111111', 4);
        $next = WhatsAppMessageBatcher::claimNextBatch($this->pdo, 3);

        $this->assertSame('[Pesan 1] Pesan saat AI bekerja', $next['message']);
    }

    public function testQueuedMessagesSurviveDatabaseReconnect(): void
    {
        $this->enqueue('628111111111', 'Tetap tersimpan', 'message-1');
        $this->pdo = null;
        $this->pdo = new PDO('sqlite:' . $this->databasePath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->ageCustomerMessages('628111111111', 4);

        $batch = WhatsAppMessageBatcher::claimNextBatch($this->pdo, 3);
        $this->assertSame('[Pesan 1] Tetap tersimpan', $batch['message']);
    }

    private function enqueue(string $phone, string $text, string $messageId): bool
    {
        return WhatsAppMessageBatcher::enqueue(
            $this->pdo,
            $phone,
            $text,
            'Customer',
            WhatsAppMessageBatcher::createDedupeKey($phone, $text, 'text', $messageId)
        );
    }

    private function ageCustomerMessages(string $phone, int $seconds): void
    {
        $stmt = $this->pdo->prepare("UPDATE bot_wa_message_batch_state SET last_message_at = datetime('now', ?) WHERE phone = ?");
        $stmt->execute(['-' . $seconds . ' seconds', $phone]);
    }
}
