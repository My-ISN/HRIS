<?php

namespace App\Libraries;

class WhatsAppChatStyle
{
    public static function greetingReply(string $message): ?string
    {
        $normalized = strtolower(trim($message));
        $normalized = preg_replace('/[[:punct:]\s]+/u', ' ', $normalized);
        $normalized = trim($normalized);

        if (preg_match('/^(halo|hai|hi|hello|assalamualaikum|assalamu alaikum|pagi|siang|sore|malam)( kak)?$/u', $normalized)) {
            return 'Halo kak 😊 Ada yang bisa dibantu?';
        }

        return null;
    }

    public static function detectRentalType(string $message): ?string
    {
        if (preg_match('/\b(perusahaan|instansi|corporate)\b|\b(?:kantor|bisnis)\b[.!?]*$|\b(?:sewa|rental|buat|untuk|atas nama)\s+(?:perusahaan|kantor|instansi|corporate|bisnis)\b/i', trim($message))) {
            return 'perusahaan';
        }
        if (preg_match('/\b(pribadi|perorangan|personal)\b|\b(?:sewa|buat|untuk)\s+sendiri\b/i', trim($message))) {
            return 'pribadi';
        }

        return null;
    }

    public static function isRentalIntent(string $message): bool
    {
        return (bool) preg_match('/\b(mau|ingin|pengen|pingin|butuh|minat)\b.{0,25}\b(sewa|menyewa|rental)\b|\b(sewa|menyewa|rental)\s+laptop\b/i', $message);
    }

    public static function isCatalogRequest(string $message): bool
    {
        return (bool) preg_match('/\b(katalog|lihat unit|pilihan laptop|daftar laptop|foto laptop)\b/i', $message);
    }

    public static function isPriceRequest(string $message): bool
    {
        if (preg_match('/\b(ongkir|ongkos kirim|deposit|biaya administrasi|admin fee|stok|tersedia|ready|berapa unit)\b/i', $message)) {
            return false;
        }

        $hasPriceWord = (bool) preg_match('/\b(harga|tarif|biaya|bayar|pricelist|daftar harga)\b/i', $message);
        $hasProcessor = self::requestedProcessor($message) !== null;

        return $hasPriceWord
            || ($hasProcessor && (bool) preg_match('/\bberapa\b/i', $message) && !preg_match('/\b(unit|stok|tersedia|ready)\b/i', $message))
            || ($hasProcessor && self::requestedDuration($message) !== null);
    }

    public static function requestedProcessor(string $message): ?string
    {
        $isI3 = (bool) preg_match('/\b(?:core\s*)?i3\b/i', $message);
        $isI5 = (bool) preg_match('/\b(?:core\s*)?i5\b/i', $message);

        if ($isI3 === $isI5) {
            return null;
        }

        return $isI3 ? 'i3' : 'i5';
    }

    public static function requestedDuration(string $message): ?array
    {
        if (preg_match('/\b(\d+)\s*(hari|minggu|bulan)\b/i', $message, $matches)) {
            $amount = (int) $matches[1];
            $unit = strtolower($matches[2]);
            if ($amount < 1) {
                return null;
            }
            if ($unit === 'minggu') {
                return ['amount' => $amount * 7, 'unit' => 'hari', 'label' => $amount . ' minggu'];
            }

            return ['amount' => $amount, 'unit' => $unit, 'label' => $amount . ' ' . $unit];
        }

        if (preg_match('/\b(sehari|seminggu|sebulan)\b/i', $message, $matches)) {
            $duration = [
                'sehari' => ['amount' => 1, 'unit' => 'hari', 'label' => '1 hari'],
                'seminggu' => ['amount' => 7, 'unit' => 'hari', 'label' => '1 minggu'],
                'sebulan' => ['amount' => 1, 'unit' => 'bulan', 'label' => '1 bulan'],
            ];
            return $duration[strtolower($matches[1])];
        }

        return null;
    }

    public static function formatDiscountReply(array $discounts): string
    {
        if (!$discounts) {
            return 'Saat ini belum ada diskon aktif, kak 😊';
        }

        $lines = ['Diskon aktif saat ini kak 😊'];
        foreach ($discounts as $discount) {
            $name = trim((string) ($discount['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $value = (float) ($discount['value'] ?? 0);
            $formattedValue = ($discount['type'] ?? '') === 'persen'
                ? rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . '%'
                : 'Rp' . number_format($value, 0, ',', '.');
            $line = '- ' . $name . ': potongan ' . $formattedValue;

            if ((float) ($discount['min_sewa'] ?? 0) > 0) {
                $line .= ', minimal sewa Rp' . number_format((float) $discount['min_sewa'], 0, ',', '.');
            }
            if (($discount['type'] ?? '') === 'persen' && (float) ($discount['max_diskon'] ?? 0) > 0) {
                $line .= ', maksimal Rp' . number_format((float) $discount['max_diskon'], 0, ',', '.');
            }
            if (!empty($discount['expired_date'])) {
                $line .= ', berlaku sampai ' . date('d M Y', strtotime((string) $discount['expired_date']));
            }
            if (!empty($discount['keterangan'])) {
                $line .= '. ' . trim((string) $discount['keterangan']);
            }

            $lines[] = $line;
        }

        return count($lines) === 1
            ? 'Saat ini belum ada diskon aktif, kak 😊'
            : implode("\n", $lines);
    }

    public static function isDiscoveryTurn(string $message, array $history): bool
    {
        if (self::isRentalIntent($message)) {
            return true;
        }

        for ($i = count($history) - 1; $i >= 0; $i--) {
            if (($history[$i]['role'] ?? '') !== 'assistant') {
                continue;
            }
            return (bool) preg_match(
                '/Rencananya buat kapan|Sewanya berapa hari|Butuh berapa unit|Butuh Core i3 atau i5|Untuk keperluan apa|Lokasi pengirimannya di mana/i',
                (string) ($history[$i]['content'] ?? '')
            );
        }

        return false;
    }

    public static function nextDiscoveryQuestion(array $history, bool $hasLocation = false): ?string
    {
        $discoveryStart = null;
        foreach ($history as $index => $item) {
            if (($item['role'] ?? '') === 'user' && self::isRentalIntent((string) ($item['content'] ?? ''))) {
                $discoveryStart = $index;
            }
        }
        if ($discoveryStart !== null) {
            $history = array_slice($history, $discoveryStart);
        }

        $userMessages = [];
        foreach ($history as $item) {
            if (($item['role'] ?? '') === 'user') {
                $userMessages[] = (string) ($item['content'] ?? '');
            }
        }
        $context = implode("\n", $userMessages);
        $lastUserMessage = end($userMessages);
        if (preg_match('/\b(sekarang|hari ini)\b/i', (string) $lastUserMessage)
            && preg_match('/\b(bisa|bs|ready|tersedia)\b/i', (string) $lastUserMessage)) {
            return 'Untuk sekarang perlu konfirmasi admin dulu ya, kak. Sewanya berapa hari?';
        }

        $hasDate = (bool) preg_match('/\b(sekarang|hari ini|besok|lusa|minggu depan|bulan depan|tanggal\s*\d{1,2}|\d{1,2}[\/-]\d{1,2})\b/i', $context);
        $hasDuration = self::requestedDuration($context) !== null;
        $hasUnitCount = (bool) preg_match('/\b\d+\s*(unit|laptop|pcs|buah)\b/i', $context);
        $hasProcessor = self::requestedProcessor($context) !== null;
        $hasPurpose = (bool) preg_match('/\b(training|pelatihan|kantor|pribadi|ujian|event|acara|meeting|seminar|kerja|kuliah)\b/i', $context);
        $hasAddress = $hasLocation || (bool) preg_match('/\b(jalan|jl\.?|jln\.?|rt\/rw|kecamatan|kelurahan|maps\.google|maps\.app)\b/i', $context);

        if ($hasDate && $hasUnitCount && $hasPurpose && !$hasAddress) {
            return 'Lokasi pengirimannya di mana, kak?';
        }
        if (!$hasDate) {
            return 'Rencananya buat kapan, kak?';
        }
        if (!$hasDuration) {
            return 'Siap kak. Sewanya berapa hari?';
        }
        if (!$hasUnitCount) {
            return 'Oke 😊 Butuh berapa unit?';
        }
        if (!$hasProcessor) {
            return 'Baik kak, butuh Core i3 atau i5?';
        }
        if (!$hasPurpose) {
            return 'Untuk keperluan apa, kak?';
        }
        if (!$hasAddress) {
            return 'Lokasi pengirimannya di mana, kak?';
        }

        return null;
    }

    public static function resolvePrice(array $rows, string $group, string $rentalType, int $quantity, string $unit = 'hari'): array
    {
        $group = strtolower($group);
        $rentalType = strtolower($rentalType);
        $unit = strtolower($unit);
        if (!in_array($rentalType, ['pribadi', 'perusahaan'], true)) {
            return ['status' => 'missing'];
        }

        $validRows = [];
        $specificRanges = [];
        foreach ($rows as $row) {
            if (strtolower(trim((string) ($row['nama_group'] ?? ''))) !== $group
                || strtolower(trim((string) ($row['satuan'] ?? 'hari'))) !== $unit) {
                continue;
            }
            $type = strtolower(trim((string) ($row['jenis_harga'] ?? 'semua')));
            if ($type !== 'semua' && $type !== $rentalType) {
                continue;
            }
            $rangeKey = (int) ($row['min_qty'] ?? 0) . '|' . (string) ($row['max_qty'] ?? '');
            if ($type === $rentalType) {
                $specificRanges[$rangeKey] = true;
            }
            $validRows[] = $row;
        }

        $matches = [];
        foreach ($validRows as $row) {
            $type = strtolower(trim((string) ($row['jenis_harga'] ?? 'semua')));
            $rangeKey = (int) ($row['min_qty'] ?? 0) . '|' . (string) ($row['max_qty'] ?? '');
            if ($type === 'semua' && isset($specificRanges[$rangeKey])) {
                continue;
            }
            $minimum = (int) ($row['min_qty'] ?? 0);
            $maximum = $row['max_qty'] === null || $row['max_qty'] === '' ? PHP_INT_MAX : (int) $row['max_qty'];
            if ($quantity >= $minimum && $quantity <= $maximum) {
                $matches[] = $row;
            }
        }

        if (!$matches) {
            return ['status' => 'missing'];
        }

        $prices = [];
        foreach ($matches as $row) {
            $price = (int) preg_replace('/\D/', '', (string) ($row['price_per_unit'] ?? ''));
            if ($price < 1) {
                return ['status' => 'missing'];
            }
            $prices[(string) $price] = $row;
        }
        if (count($prices) > 1) {
            return ['status' => 'ambiguous'];
        }

        return ['status' => 'ok', 'price' => (int) array_key_first($prices)];
    }
}
