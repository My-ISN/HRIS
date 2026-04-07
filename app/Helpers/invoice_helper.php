<?php

/**
 * Generate random invoice/transaction ID.
 *
 * @param string $prefix Prefix text, default 'INV'
 * @param int    $length Total length of random part, default 8
 * @return string
 */
function generate_random_transaction_id(string $prefix = 'INV', int $length = 8): string
{
    // Buat string acak dari huruf dan angka
    $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $str   = '';
    for ($i = 0; $i < $length; $i++) {
        $str .= $chars[random_int(0, strlen($chars) - 1)];
    }
    // Gabungkan prefix + timestamp pendek + acak
    return $prefix . date('ymdHis') . $str;
}
