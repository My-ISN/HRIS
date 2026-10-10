<?php

namespace Tests\Unit;

use App\Libraries\WhatsAppChatStyle;
use PHPUnit\Framework\TestCase;

class WhatsAppChatStyleTest extends TestCase
{
    public function testGreetingAndGenericRentalIntentStayShort(): void
    {
        $this->assertSame('Halo kak 😊 Ada yang bisa dibantu?', WhatsAppChatStyle::greetingReply('Halo'));
        $this->assertNull(WhatsAppChatStyle::greetingReply('Halo, mau sewa dong'));
        $this->assertTrue(WhatsAppChatStyle::isRentalIntent('Mau sewa dong'));
        $this->assertSame('Rencananya buat kapan, kak?', WhatsAppChatStyle::nextDiscoveryQuestion([
            ['role' => 'user', 'content' => 'Mau sewa dong'],
        ]));
    }

    public function testRentalDiscoveryAsksOneMissingQuestionAndDoesNotRepeatKnownDetails(): void
    {
        $history = [
            ['role' => 'user', 'content' => 'Butuh 10 laptop tanggal 20 buat training.'],
        ];

        $this->assertSame(
            'Lokasi pengirimannya di mana, kak?',
            WhatsAppChatStyle::nextDiscoveryQuestion($history)
        );

        $continuedHistory = [
            ['role' => 'user', 'content' => 'Mau sewa dong'],
            ['role' => 'assistant', 'content' => 'Rencananya buat kapan, kak?'],
            ['role' => 'user', 'content' => 'Minggu depan'],
        ];
        $this->assertSame(
            'Siap kak. Sewanya berapa hari?',
            WhatsAppChatStyle::nextDiscoveryQuestion($continuedHistory)
        );

        $continuedHistory[] = ['role' => 'assistant', 'content' => 'Siap kak. Sewanya berapa hari?'];
        $continuedHistory[] = ['role' => 'user', 'content' => '10 hari'];
        $this->assertSame('Oke 😊 Butuh berapa unit?', WhatsAppChatStyle::nextDiscoveryQuestion($continuedHistory));

        $continuedHistory[] = ['role' => 'assistant', 'content' => 'Oke 😊 Butuh berapa unit?'];
        $continuedHistory[] = ['role' => 'user', 'content' => '5 laptop'];
        $this->assertSame('Baik kak, butuh Core i3 atau i5?', WhatsAppChatStyle::nextDiscoveryQuestion($continuedHistory));

        $continuedHistory[] = ['role' => 'assistant', 'content' => 'Baik kak, butuh Core i3 atau i5?'];
        $continuedHistory[] = ['role' => 'user', 'content' => 'i5'];
        $this->assertSame('Untuk keperluan apa, kak?', WhatsAppChatStyle::nextDiscoveryQuestion($continuedHistory));

        $continuedHistory[] = ['role' => 'assistant', 'content' => 'Untuk keperluan apa, kak?'];
        $continuedHistory[] = ['role' => 'user', 'content' => 'training'];
        $this->assertSame('Lokasi pengirimannya di mana, kak?', WhatsAppChatStyle::nextDiscoveryQuestion($continuedHistory));

        $continuedHistory[] = ['role' => 'assistant', 'content' => 'Lokasi pengirimannya di mana, kak?'];
        $continuedHistory[] = ['role' => 'user', 'content' => 'Jl. Merdeka No. 2'];
        $this->assertNull(WhatsAppChatStyle::nextDiscoveryQuestion($continuedHistory));
    }

    public function testCurrentTimeAnswerDoesNotRepeatRentalDateQuestion(): void
    {
        $history = [
            ['role' => 'user', 'content' => 'Mau sewa dong'],
            ['role' => 'assistant', 'content' => 'Rencananya buat kapan, kak?'],
            ['role' => 'user', 'content' => 'sekarang bs?'],
        ];

        $this->assertSame(
            'Untuk sekarang perlu konfirmasi admin dulu ya, kak. Sewanya berapa hari?',
            WhatsAppChatStyle::nextDiscoveryQuestion($history)
        );
    }

    public function testDiscountReplyShowsActiveDiscountNameAndValue(): void
    {
        $reply = WhatsAppChatStyle::formatDiscountReply([
            [
                'name' => 'Promo pelanggan baru',
                'type' => 'nominal',
                'value' => 122222,
                'min_sewa' => 500000,
                'max_diskon' => 0,
                'expired_date' => '2026-10-27',
                'keterangan' => 'Berlaku untuk penyewaan laptop.',
            ],
        ]);

        $this->assertStringContainsString('Promo pelanggan baru', $reply);
        $this->assertStringContainsString('Rp122.222', $reply);
        $this->assertStringContainsString('minimal sewa Rp500.000', $reply);
        $this->assertStringContainsString('berlaku sampai 27 Oct 2026', $reply);
        $this->assertStringNotContainsString('/erp/diskon', $reply);
    }

    public function testDiscountReplyClearlyReportsWhenNoActiveDiscountExists(): void
    {
        $this->assertSame(
            'Saat ini belum ada diskon aktif, kak 😊',
            WhatsAppChatStyle::formatDiscountReply([])
        );
    }

    public function testCatalogRequiresAnExplicitRequest(): void
    {
        $this->assertTrue(WhatsAppChatStyle::isCatalogRequest('Ada katalog?'));
        $this->assertFalse(WhatsAppChatStyle::isCatalogRequest('Mau sewa dong'));
        $this->assertTrue(WhatsAppChatStyle::isPriceRequest('Core i3 seminggu'));
        $this->assertSame('i3', WhatsAppChatStyle::requestedProcessor('Harga Core i3 berapa?'));
        $this->assertFalse(WhatsAppChatStyle::isPriceRequest('Butuh berapa unit laptop?'));
        $this->assertFalse(WhatsAppChatStyle::isPriceRequest('Ongkir berapa?'));
        $this->assertFalse(WhatsAppChatStyle::isPriceRequest('Core i3 tersedia berapa unit?'));
    }

    public function testRequestedPriceIsSelectedByCategoryDurationAndUnit(): void
    {
        $rows = [
            ['nama_group' => 'i3', 'min_qty' => 1, 'max_qty' => 1, 'price_per_unit' => '80000', 'jenis_harga' => 'pribadi', 'satuan' => 'hari'],
            ['nama_group' => 'i3', 'min_qty' => 1, 'max_qty' => 1, 'price_per_unit' => '95000', 'jenis_harga' => 'perusahaan', 'satuan' => 'hari'],
            ['nama_group' => 'i3', 'min_qty' => 1, 'max_qty' => 1, 'price_per_unit' => '700000', 'jenis_harga' => 'perusahaan', 'satuan' => 'bulan'],
        ];

        $this->assertSame(
            ['status' => 'ok', 'price' => 80000],
            WhatsAppChatStyle::resolvePrice($rows, 'i3', 'pribadi', 1, 'hari')
        );
        $this->assertSame(
            ['status' => 'ok', 'price' => 700000],
            WhatsAppChatStyle::resolvePrice($rows, 'i3', 'perusahaan', 1, 'bulan')
        );
    }

    public function testConflictingPriceRowsAreNeverChosenArbitrarily(): void
    {
        $rows = [
            ['nama_group' => 'i3', 'min_qty' => 4, 'max_qty' => 7, 'price_per_unit' => '65000', 'jenis_harga' => 'pribadi', 'satuan' => 'hari'],
            ['nama_group' => 'i3', 'min_qty' => 4, 'max_qty' => 5, 'price_per_unit' => '55000', 'jenis_harga' => 'pribadi', 'satuan' => 'hari'],
        ];

        $this->assertSame(
            ['status' => 'ambiguous'],
            WhatsAppChatStyle::resolvePrice($rows, 'i3', 'pribadi', 4, 'hari')
        );
        $this->assertSame(
            ['status' => 'ok', 'price' => 65000],
            WhatsAppChatStyle::resolvePrice($rows, 'i3', 'pribadi', 6, 'hari')
        );
    }

    public function testNaturalLanguagePricingAndRentalTypeDetection(): void
    {
        $this->assertSame('perusahaan', WhatsAppChatStyle::detectRentalType('sewa untuk kantor'));
        $this->assertNull(WhatsAppChatStyle::detectRentalType('kirim ke kantor saya'));
        $this->assertSame('pribadi', WhatsAppChatStyle::detectRentalType('buat pribadi'));
        $this->assertSame(['amount' => 14, 'unit' => 'hari', 'label' => '2 minggu'], WhatsAppChatStyle::requestedDuration('untuk 2 minggu'));
        $this->assertSame(['amount' => 6, 'unit' => 'bulan', 'label' => '6 bulan'], WhatsAppChatStyle::requestedDuration('sewa 6 bulan'));
    }
}
