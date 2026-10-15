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
 * Arahan lanjutan Owner (15 Okt 2026): "di tampilkan ke pelanggan dibulatkan saja
 * 20 km" → teks jarak yang DILIHAT pelanggan memakai angka pembulatan yang SAMA
 * dengan pemilihan tier (teksTampil(): 20,6 km → "20 km"), supaya teks ke pelanggan
 * tidak bertentangan dengan tiernya. Presisi 1 desimal tidak dibuang: ia tetap
 * dicatat di log/jejak internal untuk penelusuran.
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
     * Teks jarak yang DITAMPILKAN KE PELANGGAN — bilangan bulat hasil pembulatan KE
     * BAWAH, angka yang sama dengan yang dipakai memilih tier (aturan Owner
     * 15 Okt 2026: "di tampilkan ke pelanggan dibulatkan saja 20 km").
     *  20,6 km -> '20 km' | 20,9 km -> '20 km' | 28,9 km -> '28 km' | 35,9 km -> '35 km'
     *
     * Presisi 1 desimal TIDAK dihapus: ia tetap dipakai untuk LOG/jejak internal
     * (penelusuran), bukan untuk teks yang dibaca pelanggan.
     *
     * Kasus tepi: jarak SAH di bawah 1 km (mis. 0,4 km) tidak boleh berbunyi
     * "0 km" — teks itu selama ini berarti koordinat tidak terbaca. Untuk itu
     * dipakai 1 desimal ("0.4 km"); pemilihan tier tetap tier pertama.
     */
    public static function teksTampil($jarakKm): string
    {
        $bulat = self::jarakTier($jarakKm);
        if ($bulat < 1 && (float) $jarakKm > 0) {
            return number_format((float) $jarakKm, 1, '.', '') . ' km';
        }
        return $bulat . ' km';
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
