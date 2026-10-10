<?php

namespace App\Libraries;

class WhatsAppLocation
{
    private const BROAD_AREAS = [
        'bekasi', 'jakarta', 'depok', 'tangerang', 'bogor', 'bandung',
        'jawa barat', 'dki jakarta', 'banten',
    ];

    public static function extractText(array $data, string $message): string
    {
        $parts = [$message];
        foreach (['location', 'context', 'metadata', 'messageContext', 'quotedMessage', 'preview', 'linkPreview'] as $key) {
            if (!isset($data[$key]) || !is_array($data[$key])) {
                continue;
            }
            $metadataParts = [];
            self::collectMetadataText($data[$key], $metadataParts, 0);
            if ($metadataParts) {
                $parts[] = implode(', ', array_unique($metadataParts));
            }
        }
        foreach (['title', 'description', 'matchedText', 'preview', 'linkPreview', 'url'] as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $parts[] = $data[$key];
            }
        }
        return trim(implode("\n", array_unique(array_filter($parts))));
    }

    private static function collectMetadataText(array $value, array &$parts, int $depth): void
    {
        if ($depth > 3) {
            return;
        }
        $textFields = ['name', 'address', 'title', 'description', 'text', 'url', 'link', 'caption'];
        foreach ($value as $key => $item) {
            if (is_string($item) && in_array((string) $key, $textFields, true)) {
                $parts[] = $item;
            } elseif (is_array($item)) {
                self::collectMetadataText($item, $parts, $depth + 1);
            }
        }
    }

    public static function hasMapsLink(string $text): bool
    {
        return preg_match('~(?:https?://)?(?:www\.)?(?:maps\.app\.goo\.gl/|goo\.gl/maps/|g\.co/kgs/|maps\.google\.(?:com|co\.id)/|google\.(?:com|co\.id)/maps(?:/|\?))~i', $text) === 1;
    }

    public static function links(string $text): array
    {
        preg_match_all('~https?://[^\s<>"\']+|(?:maps\.app\.goo\.gl|goo\.gl/maps|g\.co/kgs)/[^\s<>"\']+~i', $text, $matches);
        $links = [];
        foreach ($matches[0] as $link) {
            $link = rtrim($link, '.,;!?)\]}');
            if (strpos($link, '://') !== false) {
                $host = strtolower((string) parse_url($link, PHP_URL_HOST));
                if ($host === '' || !self::isMapsHost($host)) {
                    continue;
                }
            } else {
                $link = 'https://' . $link;
            }
            $links[] = $link;
        }
        return array_values(array_unique($links));
    }

    public static function coordinates(string $text): ?array
    {
        $patterns = [
            '~[?&](?:q|ll)=(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)~i',
            '~/@(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)~',
            '~!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)~i',
            '~(?:^|[#,\s])(-?\d{1,2}\.\d{4,})\s*[,|]\s*(-?\d{1,3}\.\d{4,})(?:$|[#,\s])~',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $lat = (float) $matches[1];
                $lng = (float) $matches[2];
                if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
                    return ['lat' => $lat, 'lng' => $lng];
                }
            }
        }
        return null;
    }

    public static function nativeCoordinates(array $data): ?array
    {
        $location = isset($data['location']) && is_array($data['location']) ? $data['location'] : [];
        $lat = $location['latitude'] ?? $location['lat'] ?? $data['latitude'] ?? $data['lat'] ?? null;
        $lng = $location['longitude'] ?? $location['lng'] ?? $data['longitude'] ?? $data['lng'] ?? null;
        if (!is_numeric($lat) || !is_numeric($lng)
            || (float) $lat < -90 || (float) $lat > 90
            || (float) $lng < -180 || (float) $lng > 180) {
            return null;
        }

        return [
            'lat' => (float) $lat,
            'lng' => (float) $lng,
            'name' => $location['name'] ?? $location['address'] ?? $data['locationName'] ?? $data['address'] ?? '',
        ];
    }

    public static function isShippingQuestion(string $text): bool
    {
        return preg_match('/\b(?:ongkir|ongkos\s*kirim|biaya\s*kirim|tarif\s*kirim)\b/iu', $text) === 1;
    }

    public static function resolveConflictChoice(string $message, array $candidates): ?string
    {
        $addresses = array_values(array_filter(array_map(static function ($candidate) {
            return trim((string) ($candidate['text'] ?? ''));
        }, $candidates)));
        if (count($addresses) < 2) {
            return null;
        }

        $normalize = static function (string $text): string {
            $text = mb_strtolower($text, 'UTF-8');
            $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);
            return trim(preg_replace('/\s+/u', ' ', $text));
        };
        $normalizedMessage = $normalize($message);
        $matchedAddress = null;
        $matchedLength = 0;
        foreach ($addresses as $address) {
            $normalizedAddress = $normalize($address);
            if ($normalizedAddress === '' || strpos($normalizedMessage, $normalizedAddress) !== 0) {
                continue;
            }

            $suffix = trim(substr($normalizedMessage, strlen($normalizedAddress)));
            if ($suffix !== '' && !preg_match('/^(?:alamat\s+)?(?:ini\s+)?(?:bisa|bs|benar|betul|bener|ya)(?:\s+kak)?$/u', $suffix)) {
                continue;
            }
            if (strlen($normalizedAddress) > $matchedLength) {
                $matchedAddress = $address;
                $matchedLength = strlen($normalizedAddress);
            }
        }
        if ($matchedAddress !== null) {
            return $matchedAddress;
        }

        $answer = mb_strtolower(trim($message), 'UTF-8');
        $answer = trim(preg_replace('/[.!?]+$/u', '', $answer));
        if (preg_match('/^(?:1|pertama|yang pertama|alamat pertama|pilihan pertama)$/u', $answer)) {
            return $addresses[0];
        }
        if (preg_match('/^(?:2|kedua|yang kedua|alamat kedua|pilihan kedua)$/u', $answer)) {
            return $addresses[1];
        }
        if (preg_match('/^(?:ini|yang ini|alamat ini|yang tadi|alamat tadi|yg ini|yg tadi)$/u', $answer)) {
            return $addresses[count($addresses) - 1];
        }

        return null;
    }

    public static function candidate(string $text, bool $hasPriorContext = false): ?array
    {
        $lines = preg_split('/[\r\n]+/u', $text);
        $candidates = [];
        foreach ($lines as $line) {
            $line = preg_replace('/^\s*\[Pesan\s+\d+\]\s*/iu', '', trim($line));
            $line = preg_replace('~https?://[^\s<>"\']+|(?:maps\.app\.goo\.gl|goo\.gl/maps|g\.co/kgs)/[^\s<>"\']+~iu', ' ', $line);
            $line = trim(preg_replace('/\s+/u', ' ', $line), " \t\n\r\0\x0B,.;:-");
            if ($line === '') {
                continue;
            }

            $explicit = preg_match('/\b(?:alamat|lokasi|posisi|tujuan|antar ke|kirim ke|saya di|ada di|berada di)\b/iu', $line) === 1;
            if (preg_match('/\b(?:alamat|lokasi|posisi|tujuan)\s*(?:saya|aku|pengiriman|pengantaran)?\s*(?:di|:)?\s*/iu', $line, $match, PREG_OFFSET_CAPTURE)) {
                $line = trim(substr($line, $match[0][1] + strlen($match[0][0])), " \t\n\r\0\x0B,.;:-");
            } elseif (preg_match('/\b(?:antar ke|kirim ke|saya di|ada di|berada di)\s*/iu', $line, $match, PREG_OFFSET_CAPTURE)) {
                $line = trim(substr($line, $match[0][1] + strlen($match[0][0])), " \t\n\r\0\x0B,.;:-");
            }

            if (preg_match('/[,;.!?]\s*(?:berapa|harga|ongkir|ongkos\s*kirim|biaya\s*kirim|bisa|mau|butuh|sewa)\b/iu', $line, $match, PREG_OFFSET_CAPTURE)) {
                $line = trim(substr($line, 0, $match[0][1]), " \t\n\r\0\x0B,.;:-");
            }

            $lower = mb_strtolower($line, 'UTF-8');
            if (preg_match('/^(?:lengkap|pengiriman|pengantaran|saya|aku|dong|kak|ya|nggak|tidak)[.!? ]*$/iu', $line)) {
                continue;
            }
            $hasAddressMarker = preg_match('/\b(?:jalan|jl\.?|gang|gg\.?|rt\/?rw|rt\.?|rw\.?|kecamatan|kec\.?|kelurahan|kel\.?|kabupaten|kota|perumahan|perum\.?|komplek|kompleks|residence|apartemen|apartment|ruko|tower|blok|no\.?|mall|mal|gedung|menara|hotel|kampus|universitas|stasiun|terminal|bandara)\b/iu', $line) === 1;
            $hasBroadArea = self::isBroadArea($lower);
            $hasConversationOnlyTerms = preg_match('/\b(?:berapa|harga|ongkir|ongkos\s*kirim|biaya\s*kirim|sewa|bisa|mau|butuh|halo|tolong|terima kasih|kak)\b/iu', $line) === 1;
            if ($hasConversationOnlyTerms && !$explicit && !$hasAddressMarker && !$hasBroadArea) {
                continue;
            }
            $hasMultipleLocationParts = strpos($line, ',') !== false && preg_match_all('/[\p{L}\p{N}]+/u', $line) >= 3;

            $hasLocalitySuffix = preg_match('/\b(?:baru|lama|utara|selatan|timur|barat|tengah)\b/iu', $line) === 1
                && preg_match_all('/[\p{L}\p{N}]+/u', $line) >= 2;
            $hasContextualDetail = $hasPriorContext
                && preg_match('/\b(?:jalan|jl\.?|gang|gg\.?|rt\/?rw|rt\.?|rw\.?|kecamatan|kec\.?|kelurahan|kel\.?|kabupaten|kota|perumahan|perum\.?|komplek|kompleks|residence|apartemen|apartment|ruko|tower|blok|no\.?)\b/iu', $line) === 1;
            if ($explicit || $hasAddressMarker || $hasBroadArea || $hasMultipleLocationParts || $hasLocalitySuffix || $hasContextualDetail) {
                $candidates[] = [
                    'text' => $line,
                    'explicit' => $explicit,
                    'broad' => $hasBroadArea && !$hasAddressMarker && !$hasMultipleLocationParts && !$hasLocalitySuffix,
                ];
            }
        }

        if (!$candidates) {
            return null;
        }
        $unique = [];
        foreach ($candidates as $candidate) {
            $key = mb_strtolower($candidate['text'], 'UTF-8');
            $unique[$key] = $candidate;
        }
        $merged = null;
        foreach ($unique as $candidate) {
            $result = self::merge($merged, $candidate);
            if (!empty($result['conflict'])) {
                return ['conflict' => true, 'candidates' => $result['candidates']];
            }
            $merged = [
                'address' => $result['address'],
                'broad' => !empty($candidate['broad']) && empty($merged),
            ];
        }
        return ['conflict' => false, 'text' => $merged['address'], 'explicit' => false, 'broad' => !empty($merged['broad'])];
    }

    public static function merge(?array $previous, array $current): array
    {
        if (!empty($current['conflict'])) {
            return ['conflict' => true, 'candidates' => $current['candidates']];
        }
        if (!$previous || empty($previous['address'])) {
            return ['conflict' => false, 'address' => $current['text']];
        }

        $old = trim((string) $previous['address']);
        $new = trim((string) $current['text']);
        if (mb_strtolower($old, 'UTF-8') === mb_strtolower($new, 'UTF-8')) {
            return ['conflict' => false, 'address' => $old];
        }

        $oldArea = self::knownCity(mb_strtolower($old, 'UTF-8'));
        $newArea = self::knownCity(mb_strtolower($new, 'UTF-8'));
        if ($oldArea !== null && $newArea !== null && $oldArea !== $newArea) {
            return [
                'conflict' => true,
                'candidates' => [
                    ['text' => $old],
                    ['text' => $new],
                ],
            ];
        }

        $oldTokens = self::tokens($old);
        $newTokens = self::tokens($new);
        if (array_intersect($oldTokens, $newTokens)) {
            return ['conflict' => false, 'address' => self::mergeText($old, $new)];
        }

        $oldIsBroad = self::isBroadArea(mb_strtolower($old, 'UTF-8'));
        if ($oldIsBroad && empty($current['broad'])) {
            return ['conflict' => false, 'address' => $new . ', ' . $old];
        }

        if (!empty($current['broad']) && !$oldIsBroad) {
            return ['conflict' => false, 'address' => $old . ', ' . $new];
        }

        if (self::hasStrongAddressAnchor($old) && self::hasStrongAddressAnchor($new)) {
            return [
                'conflict' => true,
                'candidates' => [
                    ['text' => $old],
                    ['text' => $new],
                ],
            ];
        }

        return [
            'conflict' => false,
            'address' => self::mergeText($old, $new),
        ];
    }

    private static function mergeText(string $first, string $second): string
    {
        $first = trim($first, " \t\n\r\0\x0B,");
        $second = trim($second, " \t\n\r\0\x0B,");
        if (stripos($first, $second) !== false) {
            return $first;
        }
        if (stripos($second, $first) !== false) {
            return $second;
        }
        return $first . ', ' . $second;
    }

    private static function isBroadArea(string $text): bool
    {
        $text = trim(mb_strtolower($text, 'UTF-8'));
        foreach (self::BROAD_AREAS as $area) {
            if ($text === $area) {
                return true;
            }
        }
        return false;
    }

    private static function knownCity(string $text): ?string
    {
        foreach (['bekasi', 'jakarta', 'depok', 'tangerang', 'bogor', 'bandung'] as $city) {
            if (preg_match('/\b' . preg_quote($city, '/') . '\b/u', $text)) {
                return $city;
            }
        }
        return null;
    }

    private static function hasStrongAddressAnchor(string $text): bool
    {
        return preg_match('/\b(?:jalan|jl\.?|gang|gg\.?|residence|apartemen|apartment|perumahan|komplek|kompleks|mall|mal|gedung|menara|hotel|kampus|universitas|stasiun|terminal|bandara|ruko|tower)\b/iu', $text) === 1;
    }

    private static function isMapsHost(string $host): bool
    {
        return in_array($host, ['maps.app.goo.gl', 'goo.gl', 'g.co'], true)
            || preg_match('/(?:^|\.)google\.(?:com|co\.id)$/', $host) === 1;
    }

    private static function tokens(string $text): array
    {
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_diff($tokens ?: [], ['jl', 'jalan', 'kota', 'kabupaten', 'kecamatan', 'di', 'no']));
    }
}
