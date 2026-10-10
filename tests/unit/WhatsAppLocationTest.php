<?php

namespace Tests\Unit;

use App\Libraries\WhatsAppLocation;
use PHPUnit\Framework\TestCase;

class WhatsAppLocationTest extends TestCase
{
    public function testCompleteTypedAddressIsRecognized(): void
    {
        $location = WhatsAppLocation::candidate('Jasmine Residence, Jl. Kemang Raya No. 35, Jatibening Baru, Pondok Gede, Bekasi');

        $this->assertNotNull($location);
        $this->assertFalse($location['conflict']);
        $this->assertStringContainsString('Jasmine Residence', $location['text']);
        $this->assertStringContainsString('Bekasi', $location['text']);
    }

    public function testPartialAreaIsRecognizedWithoutDemandingShareLocation(): void
    {
        $location = WhatsAppLocation::candidate('Lokasi saya di Bekasi');

        $this->assertSame('Bekasi', $location['text']);
        $this->assertTrue($location['broad']);
    }

    public function testMapsLinkAndAddressAreBothRetained(): void
    {
        $message = 'Jasmine Residence, Jatibening Baru https://maps.app.goo.gl/example';
        $this->assertTrue(WhatsAppLocation::hasMapsLink($message));
        $this->assertSame(['https://maps.app.goo.gl/example'], WhatsAppLocation::links($message));
        $this->assertStringContainsString('Jasmine Residence', WhatsAppLocation::candidate($message)['text']);
    }

    public function testMapsPreviewMetadataSuppliesPlaceAndAddress(): void
    {
        $message = WhatsAppLocation::extractText([
            'message' => 'https://maps.app.goo.gl/example',
            'linkPreview' => [
                'title' => 'Jasmine Residence',
                'description' => 'Jatibening Baru, Pondok Gede, Bekasi',
            ],
        ], 'https://maps.app.goo.gl/example');

        $this->assertStringContainsString('Jasmine Residence', $message);
        $this->assertStringContainsString('Bekasi', $message);
        $this->assertStringContainsString('Jasmine Residence', WhatsAppLocation::candidate($message)['text']);
    }

    public function testMapsLinkWithoutPreviewHasNoInventedAddress(): void
    {
        $message = 'https://maps.app.goo.gl/example';
        $this->assertTrue(WhatsAppLocation::hasMapsLink($message));
        $this->assertNull(WhatsAppLocation::candidate($message));
        $this->assertNull(WhatsAppLocation::coordinates($message));
    }

    public function testAddressRemainsUsableWhenMapsLinkCannotBeResolved(): void
    {
        $message = 'Jasmine Residence, Jatibening Baru https://maps.app.goo.gl/unavailable';
        $this->assertNull(WhatsAppLocation::coordinates($message));
        $this->assertSame(
            'Jasmine Residence, Jatibening Baru',
            WhatsAppLocation::candidate($message)['text']
        );
    }

    public function testNativeWhatsAppCoordinatesAreValidatedIncludingZeroValues(): void
    {
        $this->assertSame(
            ['lat' => 0.0, 'lng' => 0.0, 'name' => 'Lokasi'],
            WhatsAppLocation::nativeCoordinates([
                'location' => ['latitude' => 0, 'longitude' => 0, 'name' => 'Lokasi'],
            ])
        );
        $this->assertNull(WhatsAppLocation::nativeCoordinates([
            'location' => ['latitude' => 91, 'longitude' => 0],
        ]));
    }

    public function testSeparateAreaAndNeighborhoodMessagesMergeIntoOneAddress(): void
    {
        $area = WhatsAppLocation::candidate('Lokasi saya di Bekasi');
        $detail = WhatsAppLocation::candidate('Jasmine Residence, Jatibening Baru', true);
        $merged = WhatsAppLocation::merge(['address' => $area['text']], $detail);

        $this->assertFalse($merged['conflict']);
        $this->assertSame('Jasmine Residence, Jatibening Baru, Bekasi', $merged['address']);
    }

    public function testPlaceAndNeighborhoodFragmentsKeepTheirConversationContext(): void
    {
        $place = WhatsAppLocation::candidate('Jasmine Residence');
        $neighborhood = WhatsAppLocation::candidate('Jatibening Baru');
        $merged = WhatsAppLocation::merge(['address' => $place['text']], $neighborhood);

        $this->assertFalse($merged['conflict']);
        $this->assertSame('Jasmine Residence, Jatibening Baru', $merged['address']);
    }

    public function testDebouncedMessagesKeepOnlyAndMergeTheirLocationDetails(): void
    {
        $batch = "[Pesan 1] Berapa harga sewa?\n"
            . "[Pesan 2] Lokasi saya di Bekasi\n"
            . "[Pesan 3] Jasmine Residence, Jatibening Baru";
        $location = WhatsAppLocation::candidate($batch);

        $this->assertFalse($location['conflict']);
        $this->assertSame('Jasmine Residence, Jatibening Baru, Bekasi', $location['text']);
    }

    public function testDistinctSpecificAddressesRequireClarification(): void
    {
        $first = WhatsAppLocation::candidate('Jl. Kemang Raya No. 35, Bekasi');
        $second = WhatsAppLocation::candidate('Jl. Sudirman No. 10, Jakarta');
        $merged = WhatsAppLocation::merge(['address' => $first['text']], $second);

        $this->assertTrue($merged['conflict']);
        $this->assertCount(2, $merged['candidates']);
    }

    public function testConflictChoiceResolvesExplicitNumberOrOrdinal(): void
    {
        $options = [
            ['text' => 'Jl. Kemang Raya No. 35, Bekasi'],
            ['text' => 'Jl. Sudirman No. 10, Jakarta'],
        ];

        $this->assertSame($options[0]['text'], WhatsAppLocation::resolveConflictChoice('1', $options));
        $this->assertSame($options[0]['text'], WhatsAppLocation::resolveConflictChoice('yang pertama', $options));
        $this->assertSame($options[1]['text'], WhatsAppLocation::resolveConflictChoice('2', $options));
        $this->assertSame($options[1]['text'], WhatsAppLocation::resolveConflictChoice('yang kedua', $options));
    }

    public function testIniSelectsMostRecentlyProvidedConflictAddress(): void
    {
        $options = [
            ['text' => 'Alamat pertama, Bekasi'],
            ['text' => 'Alamat kedua, Jakarta'],
        ];

        $this->assertSame($options[1]['text'], WhatsAppLocation::resolveConflictChoice('ini', $options));
        $this->assertSame($options[1]['text'], WhatsAppLocation::resolveConflictChoice('yang ini.', $options));
    }

    public function testFullConflictAddressWithAvailabilityQuestionSelectsMatchingOption(): void
    {
        $options = [
            ['text' => 'saya tinggal di ciledug, no 999 karang tengah tangerang kota'],
            ['text' => 'Jl. Ciledug Raya, RT.10/RW.2, Petukangan Utara, Kec. Pesanggrahan, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12260'],
        ];

        $this->assertSame(
            $options[1]['text'],
            WhatsAppLocation::resolveConflictChoice(
                'Jl. Ciledug Raya, RT.10/RW.2, Petukangan Utara, Kec. Pesanggrahan, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12260 alamat ini bs?',
                $options
            )
        );
    }

    public function testUnclearConflictChoiceDoesNotSelectAnAddress(): void
    {
        $options = [
            ['text' => 'Alamat pertama, Bekasi'],
            ['text' => 'Alamat kedua, Jakarta'],
        ];

        $this->assertNull(WhatsAppLocation::resolveConflictChoice('iya', $options));
        $this->assertNull(WhatsAppLocation::resolveConflictChoice('terserah', $options));
    }

    public function testDifferentCityInFollowUpIsNotAppendedToTheOldAddress(): void
    {
        $first = WhatsAppLocation::candidate('Lokasi saya di Bekasi');
        $second = WhatsAppLocation::candidate('Lokasi saya di Jakarta');
        $merged = WhatsAppLocation::merge(['address' => $first['text']], $second);

        $this->assertTrue($merged['conflict']);
    }

    public function testOrdinaryTextAndInsufficientLocationTextAreNotMisclassified(): void
    {
        $this->assertNull(WhatsAppLocation::candidate('Halo, berapa harga sewanya?'));
        $this->assertNull(WhatsAppLocation::candidate('Alamat lengkap?'));
        $this->assertNull(WhatsAppLocation::candidate('Ongkir berapa?', true));
    }

    public function testShippingQuestionCanUseAnAlreadyStoredLocationContext(): void
    {
        $this->assertTrue(WhatsAppLocation::isShippingQuestion('Ongkir berapa ya?'));
        $this->assertNull(WhatsAppLocation::candidate('Ongkir berapa ya?', true));
        $this->assertSame(
            ['lat' => -6.25, 'lng' => 106.95],
            WhatsAppLocation::coordinates('https://www.google.com/maps?q=-6.25,106.95')
        );
    }

    public function testCoordinateLinkPatternsAndGcoLinkAreRecognized(): void
    {
        $this->assertSame(
            ['lat' => -6.25, 'lng' => 106.95],
            WhatsAppLocation::coordinates('https://www.google.com/maps/@-6.25,106.95,15z')
        );
        $this->assertTrue(WhatsAppLocation::hasMapsLink('https://g.co/kgs/abcd'));
        $this->assertSame(['https://g.co/kgs/abcd'], WhatsAppLocation::links('https://g.co/kgs/abcd'));
    }
}
