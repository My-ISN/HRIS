<?php

namespace App\Libraries;

/**
 * Aturan pembulatan jarak untuk MEMILIH tier ongkir — satu sumber kebenaran
 * supaya form publik (RentalPublic::calculateShipping) dan bot WA (BotWA.php)
 * tidak memakai pembulatan yang berbeda.
 *
 * Keputusan Owner (15 Okt 2026): "20,9 masih ke hitung 20 km" → jarak dibulatkan
 * KE BAWAH ke bilangan bulat km SEBELUM dicocokkan ke tier:
 *   20,6 / 20,9 km  → tier '1 - 20 km'  (bukan di luar jangkauan)
 *   21,0 - 21,9 km  → tier '21 - 28 km'
 *   35,9 km         → tier '29 - 35 km'
 *   mulai 36 km     → benar-benar di luar jangkauan
 * Angka jarak yang DITAMPILKAN ke pelanggan tetap 1 desimal (20,9 km) supaya
 * jujur; yang dibulatkan hanya angka untuk mencocokkan tier.
 *
 * NOMINAL tarif (field_one/field_two) tidak pernah dihitung atau diubah di sini —
 * hanya baris DB mana yang cocok untuk satu jarak.
 */
class OngkirTier
{
    /** Jarak untuk memilih tier: dibulatkan ke bawah ke bilangan bulat km. */
    public static function jarakTier($jarakKm): int
    {
        return (int) floor((float) $jarakKm);
    }

    /**
     * Cari baris tier yang cocok untuk satu jarak.
     *
     * @param array[] $tiers baris ci_erp_constants (type='biaya_kirim'), urut min_km ASC
     * @param float   $jarakKm jarak tampil (1 desimal, mis. 20.6)
     * @return array{tier: ?array, out_of_range: bool, jarak_tier: int}
     */
    public static function cocok(array $tiers, $jarakKm): array
    {
        $jarakTier = self::jarakTier($jarakKm);
        $hasil     = ['tier' => null, 'out_of_range' => false, 'jarak_tier' => $jarakTier];

        if (empty($tiers)) {
            return $hasil;
        }

        // Tier pertama juga menampung jarak di bawah min_km-nya (mis. 0,4 km → tier 1-20 km).
        $first = $tiers[0];
        if ($jarakTier <= (float) ($first['max_km'] ?? 0)) {
            $hasil['tier'] = $first;
            return $hasil;
        }

        foreach ($tiers as $t) {
            $min = (float) ($t['min_km'] ?? 0);
            $max = (float) ($t['max_km'] ?? 0);
            if ($jarakTier >= $min && ($max == 0 || $jarakTier <= $max)) {
                $hasil['tier'] = $t;
                return $hasil;
            }
        }

        // Tidak ada tier yang cocok → benar-benar di luar jangkauan; pemanggil yang
        // menentukan tarif cadangan/penolakan (tidak diubah oleh kelas ini).
        $hasil['tier']         = end($tiers);
        $hasil['out_of_range'] = true;

        return $hasil;
    }
}
