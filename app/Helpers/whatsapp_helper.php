<?php

/**
 * WhatsApp Phone Sanitizer & Standardizer Helper
 * Mengubah input nomor HP / WA yang bervariasi ke format standar internasional Indonesia: 628xxxxxxxxxx
 */

if (!function_exists('format_whatsapp_number')) {
    /**
     * Standardisasi nomor WhatsApp ke format 628xxxxxxxxxx
     *
     * @param string|int|null $rawPhone
     * @return string Nomor dalam format 628xxx atau string kosong jika tidak valid
     */
    function format_whatsapp_number($rawPhone): string
    {
        if (empty($rawPhone)) {
            return '';
        }

        $str = trim((string)$rawPhone);

        // 1. Tangani scientific notation dari Excel (contoh: 6.28123E+11)
        if (stripos($str, 'E+') !== false || stripos($str, 'E-') !== false) {
            $floatVal = (float)$str;
            $str = number_format($floatVal, 0, '', '');
        }

        // 2. Bersihkan sufiks desimal .0 dari float (contoh: 628123456789.0)
        $str = preg_replace('/\.0+$/', '', $str);

        // 3. Jika ada pemisah nomor majemuk (/, ;, ,, atau), ambil nomor pertama
        $parts = preg_split('/[\/,\r\n;|]|\batau\b/i', $str);
        $candidate = trim($parts[0] ?? '');

        // 4. Hapus semua karakter non-angka
        $digits = preg_replace('/\D+/', '', $candidate);
        if (empty($digits)) {
            return '';
        }

        // 5. Standardisasi awalan ke 628
        // Kasus: 6208xxx -> 628xxx
        if (str_starts_with($digits, '6208')) {
            $digits = '628' . substr($digits, 4);
        }
        // Kasus: 08xxx -> 628xxx
        elseif (str_starts_with($digits, '08')) {
            $digits = '628' . substr($digits, 2);
        }
        // Kasus: 8xxx -> 628xxx
        elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        // 6. Validasi panjang nomor Indonesia (normal 10 - 15 digit angka, berawalan 628)
        if (str_starts_with($digits, '628') && strlen($digits) >= 10 && strlen($digits) <= 16) {
            return $digits;
        }

        return $digits;
    }
}

if (!function_exists('is_valid_whatsapp_number')) {
    /**
     * Cek apakah nomor WhatsApp valid (nomor seluler Indonesia berawalan 628, panjang 10-15 digit)
     *
     * @param string|int|null $rawPhone
     * @return bool
     */
    function is_valid_whatsapp_number($rawPhone): bool
    {
        $clean = format_whatsapp_number($rawPhone);
        return (bool) preg_match('/^628[1-9][0-9]{7,12}$/', $clean);
    }
}

if (!function_exists('whatsapp_click_to_chat_url')) {
    /**
     * Buat URL langsung kirim pesan WhatsApp (https://wa.me/628xxx?text=...)
     *
     * @param string|int|null $rawPhone
     * @param string          $message
     * @return string
     */
    function whatsapp_click_to_chat_url($rawPhone, string $message = ''): string
    {
        $clean = format_whatsapp_number($rawPhone);
        if (empty($clean)) {
            return '#';
        }

        $url = 'https://wa.me/' . $clean;
        if (!empty($message)) {
            $url .= '?text=' . rawurlencode($message);
        }

        return $url;
    }
}
