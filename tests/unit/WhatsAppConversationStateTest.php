<?php

namespace Tests\Unit;

use App\Libraries\WhatsAppConversationState;
use PDO;
use PHPUnit\Framework\TestCase;

class WhatsAppConversationStateTest extends TestCase
{
    private $databasePath;
    private $pdo;

    protected function setUp(): void
    {
        $this->databasePath = tempnam(sys_get_temp_dir(), 'wa-state-');
        $this->pdo = new PDO('sqlite:' . $this->databasePath);
        WhatsAppConversationState::ensureSchema($this->pdo);
    }

    protected function tearDown(): void
    {
        $this->pdo = null;
        if (is_file($this->databasePath)) {
            unlink($this->databasePath);
        }
    }

    public function testStopStateSurvivesReconnectAndRequiresExplicitAdminReset(): void
    {
        WhatsAppConversationState::transition($this->pdo, '628123456789', 'STOP_REQUESTED', 'TIDAK INGIN DIGANGGU', 0.99, 'Explicit stop');

        $restartedConnection = new PDO('sqlite:' . $this->databasePath);
        $state = WhatsAppConversationState::get($restartedConnection, '628123456789');

        $this->assertSame('STOP_REQUESTED', $state['state']);
        $this->assertFalse(WhatsAppConversationState::allowsAutoReply($restartedConnection, '628123456789'));
        $blockedReset = WhatsAppConversationState::transition($restartedConnection, '628123456789', 'ACTIVE', 'NORMAL', 1.0, 'Customer sent another message');
        $this->assertTrue($blockedReset['blocked']);
        $this->assertSame('STOP_REQUESTED', WhatsAppConversationState::get($restartedConnection, '628123456789')['state']);

        WhatsAppConversationState::transition($restartedConnection, '628123456789', 'ACTIVE', 'NORMAL', 1.0, 'Admin explicitly re-enabled bot', null, false, true);
        $this->assertTrue(WhatsAppConversationState::allowsAutoReply($restartedConnection, '628123456789'));
    }

    public function testEmotionPauseReservesOnlyOneApology(): void
    {
        $first = WhatsAppConversationState::transition($this->pdo, '628123456789', 'PAUSED_EMOTION', 'MARAH', 0.94, 'Complaint', 'message-1', true);
        $second = WhatsAppConversationState::transition($this->pdo, '628123456789', 'PAUSED_EMOTION', 'MARAH', 0.94, 'Duplicate complaint', 'message-2', true);

        $this->assertTrue($first['send_apology']);
        $this->assertFalse($second['send_apology']);
        $this->assertFalse(WhatsAppConversationState::allowsAutoReply($this->pdo, '628123456789'));
    }

    public function testCautionStateAllowsRepliesAndIsNotSilentlyReset(): void
    {
        WhatsAppConversationState::transition($this->pdo, '628123456789', 'CAUTION', 'RAGU', 0.82, 'Still considering');
        WhatsAppConversationState::transition($this->pdo, '628123456789', 'ACTIVE', 'NORMAL', 0.95, 'New message');

        $this->assertSame('CAUTION', WhatsAppConversationState::get($this->pdo, '628123456789')['state']);
        $this->assertTrue(WhatsAppConversationState::allowsAutoReply($this->pdo, '628123456789'));
    }

    public function testReplySlotSuppressesImmediateBurstReplies(): void
    {
        $this->assertTrue(WhatsAppConversationState::acquireReplySlot($this->pdo, '628123456789'));
        $this->assertFalse(WhatsAppConversationState::acquireReplySlot($this->pdo, '628123456789'));

        $this->pdo->exec("UPDATE bot_conversation_state SET last_auto_reply_at = datetime('now', '-10 seconds') WHERE phone = '628123456789'");
        $this->assertTrue(WhatsAppConversationState::acquireReplySlot($this->pdo, '628123456789'));
    }

    public function testCautionAndStoppedConversationsDoNotReceiveBroadcasts(): void
    {
        $this->assertTrue(WhatsAppConversationState::allowsBroadcast($this->pdo, '628123456789'));
        WhatsAppConversationState::transition($this->pdo, '628123456789', 'CAUTION', 'RAGU', 0.82, 'Still considering');
        $this->assertFalse(WhatsAppConversationState::allowsBroadcast($this->pdo, '628123456789'));
        WhatsAppConversationState::transition($this->pdo, '628123456789', 'STOP_REQUESTED', 'TIDAK INGIN DIGANGGU', 0.99, 'Stop');
        $this->assertFalse(WhatsAppConversationState::allowsBroadcast($this->pdo, '628123456789'));
    }
}
