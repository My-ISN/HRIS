<?php

namespace App\Libraries;

/**
 * Helper tarif ongkir (ci_erp_constants, type = 'biaya_kirim') per JENIS PENYEWA.
 *
 * Kolom baru: ci_erp_constants.jenis_penyewa  =>  'semua' (default) | 'pribadi' | 'perusahaan'
 *  - 'semua'      : tarif berlaku untuk semua penyewa (perilaku lama; semua data lama otomatis begini)
 *  - 'pribadi'    : hanya untuk penyewa Pribadi
 *  - 'perusahaan' : hanya untuk penyewa Perusahaan
 *
 * Jika pada rentang jarak yang sama ada tarif khusus (pribadi/perusahaan) DAN tarif 'semua',
 * tarif khusus yang dipakai untuk jenis penyewa tersebut.
 *
 * Filtering dilakukan di PHP (bukan di SQL) supaya kode tetap aman walau kolom belum sempat dibuat.
 */
class ShippingTiers
{
    public const JENIS = ['semua', 'pribadi', 'perusahaan'];

    public static function normalize($value, string $default = 'semua'): string
    {
        $v = strtolower(trim((string) $value));
        return in_array($v, self::JENIS, true) ? $v : $default;
    }

    public static function label(string $jenis): string
    {
        return [
            'pribadi'    => 'Pribadi',
            'perusahaan' => 'Perusahaan',
        ][self::normalize($jenis)] ?? 'Semua';
    }

    /** Tambahkan kolom jenis_penyewa bila belum ada (dipanggil dari halaman admin Biaya Kirim). */
    public static function ensureColumn(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;
        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('jenis_penyewa', 'ci_erp_constants')) {
                $db->query("ALTER TABLE ci_erp_constants ADD COLUMN jenis_penyewa VARCHAR(20) NOT NULL DEFAULT 'semua'");
            }
        } catch (\Throwable $e) {
            log_message('error', 'ShippingTiers::ensureColumn: ' . $e->getMessage());
        }
    }

    /**
     * Ambil tarif yang berlaku untuk $jenis (pribadi / perusahaan).
     * $jenis tidak dikenal => hanya tarif 'semua'.
     *
     * @param array[] $rows baris ci_erp_constants (type biaya_kirim)
     * @return array[]
     */
    public static function forJenis(array $rows, ?string $jenis): array
    {
        $jenis = self::normalize($jenis, '');

        // Rentang jarak yang punya tarif khusus untuk jenis ini
        $specific = [];
        if ($jenis !== '' && $jenis !== 'semua') {
            foreach ($rows as $r) {
                if (self::normalize($r['jenis_penyewa'] ?? 'semua') === $jenis) {
                    $specific[self::rangeKey($r)] = true;
                }
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $rj = self::normalize($r['jenis_penyewa'] ?? 'semua');
            if ($rj === 'semua') {
                if (isset($specific[self::rangeKey($r)])) {
                    continue; // tergantikan tarif khusus
                }
                $out[] = $r;
            } elseif ($rj === $jenis) {
                $out[] = $r;
            }
        }
        return $out;
    }

    private static function rangeKey(array $r): string
    {
        return (float) ($r['min_km'] ?? 0) . '-' . (float) ($r['max_km'] ?? 0);
    }
}
