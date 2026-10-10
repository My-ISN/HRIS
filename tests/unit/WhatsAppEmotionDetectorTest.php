<?php

namespace Tests\Unit;

use App\Libraries\WhatsAppEmotionDetector;
use PHPUnit\Framework\TestCase;

class WhatsAppEmotionDetectorTest extends TestCase
{
    public function testNormalQuestionRemainsActive(): void
    {
        $result = WhatsAppEmotionDetector::analyze('Berapa harga sewa laptop i5?');

        $this->assertSame('NORMAL', $result['emotion']);
        $this->assertSame('ACTIVE', $result['state']);
        $this->assertSame('respond', $result['action']);
    }

    public function testRepeatedQuestionIsHandledWithCaution(): void
    {
        $history = [
            ['role' => 'user', 'content' => 'Berapa harga sewa laptop i5?'],
            ['role' => 'assistant', 'content' => 'Silakan cek katalog kami.'],
        ];

        $result = WhatsAppEmotionDetector::analyze('Berapa harga sewa laptop i5?', $history);

        $this->assertSame('BINGUNG', $result['emotion']);
        $this->assertSame('CAUTION', $result['state']);
        $this->assertSame('clarify', $result['action']);
    }

    public function testExplicitComplaintPausesAutomation(): void
    {
        $result = WhatsAppEmotionDetector::analyze('Kamu dari tadi jawabnya salah terus.');

        $this->assertSame('MARAH', $result['emotion']);
        $this->assertSame('PAUSED_EMOTION', $result['state']);
        $this->assertSame('pause', $result['action']);
    }

    public function testStopRequestIsPermanentStopState(): void
    {
        $result = WhatsAppEmotionDetector::analyze('Saya sudah bilang jangan kirim pesan lagi.');

        $this->assertSame('TIDAK INGIN DIGANGGU', $result['emotion']);
        $this->assertSame('STOP_REQUESTED', $result['state']);
        $this->assertSame('stop', $result['action']);
    }

    public function testCustomerCanRequestHumanHandoff(): void
    {
        $result = WhatsAppEmotionDetector::analyze('Saya mau bicara dengan admin.');

        $this->assertSame('MEMINTA MANUSIA', $result['emotion']);
        $this->assertSame('HUMAN_HANDOFF', $result['state']);
        $this->assertSame('handoff', $result['action']);
    }

    public function testJokingAboutAngerDoesNotTriggerPause(): void
    {
        $result = WhatsAppEmotionDetector::analyze('Aku pura-pura marah nih, bercanda kok haha.');

        $this->assertSame('NORMAL', $result['emotion']);
        $this->assertSame('ACTIVE', $result['state']);
    }

    public function testUnrelatedUseOfAngryWordDoesNotTriggerPause(): void
    {
        $result = WhatsAppEmotionDetector::analyze('Film itu tentang orang yang sedang marah.');

        $this->assertSame('NORMAL', $result['emotion']);
        $this->assertSame('ACTIVE', $result['state']);
    }

    public function testCustomerFatigueWithBotPausesAutomation(): void
    {
        $result = WhatsAppEmotionDetector::analyze('Saya capek sama bot ini.');

        $this->assertSame('MULAI KESAL', $result['emotion']);
        $this->assertSame('PAUSED_EMOTION', $result['state']);
    }

    public function testRequestNotToSendProductDoesNotMeanStopContact(): void
    {
        $result = WhatsAppEmotionDetector::analyze('Jangan kirim laptopnya sebelum saya konfirmasi.');

        $this->assertSame('NORMAL', $result['emotion']);
        $this->assertSame('ACTIVE', $result['state']);
    }

    public function testHesitationDoesNotTriggerPersuasionOrStop(): void
    {
        $result = WhatsAppEmotionDetector::analyze('Saya masih pikir-pikir dulu.');

        $this->assertSame('RAGU', $result['emotion']);
        $this->assertSame('CAUTION', $result['state']);
        $this->assertSame('respond_cautiously', $result['action']);
    }
}
