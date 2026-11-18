<?php

namespace App\Libraries;

use App\Models\RentalModel;

/**
 * Service Helper Kalkulasi Denda Keterlambatan Pengembalian Sewa (Late Fee Calculator).
 * Menghitung selisih hari jatuh tempo, denda harian per unit, serta batas maksimum denda.
 */
class RentalLateFeeCalculator
{
    /** Default tarif denda per hari per unit (Rp 25.000) */
    public const DEFAULT_DAILY_RATE_PER_UNIT = 25000.0;

    /**
     * Hitung denda keterlambatan berdasarkan tanggal jatuh tempo dan tanggal pengembalian.
     *
     * @param string      $dueDate          Format Y-m-d (contoh: 2026-11-15)
     * @param string|null $returnDate       Format Y-m-d (default: hari ini)
     * @param float       $dailyRatePerUnit Tarif denda per hari per laptop
     * @param int         $unitCount        Jumlah unit laptop
     * @param float|null  $maxCap           Batas maksimal denda (opsional)
     * @return array
     */
    public static function calculate(
        string $dueDate,
        ?string $returnDate = null,
        float $dailyRatePerUnit = self::DEFAULT_DAILY_RATE_PER_UNIT,
        int $unitCount = 1,
        ?float $maxCap = null
    ): array {
        $unitCount = max(1, $unitCount);
        $dailyRatePerUnit = max(0.0, $dailyRatePerUnit);

        $returnDate = !empty($returnDate) ? date('Y-m-d', strtotime($returnDate)) : date('Y-m-d');
        $dueDate    = date('Y-m-d', strtotime($dueDate));

        $dueTs    = strtotime($dueDate);
        $returnTs = strtotime($returnDate);

        $diffDays = (int) floor(($returnTs - $dueTs) / 86400);
        $isLate   = $diffDays > 0;
        $daysLate = $isLate ? $diffDays : 0;

        $rawLateFee = (float) ($daysLate * $dailyRatePerUnit * $unitCount);
        $isCapped   = false;
        $finalFee   = $rawLateFee;

        if ($maxCap !== null && $maxCap > 0 && $finalFee > $maxCap) {
            $finalFee = (float) $maxCap;
            $isCapped = true;
        }

        return [
            'is_late'            => $isLate,
            'days_late'          => $daysLate,
            'due_date'           => $dueDate,
            'return_date'        => $returnDate,
            'daily_rate'         => $dailyRatePerUnit,
            'unit_count'         => $unitCount,
            'raw_late_fee'       => $rawLateFee,
            'late_fee'           => $finalFee,
            'is_capped'          => $isCapped,
            'formatted_late_fee' => 'Rp ' . number_format($finalFee, 0, ',', '.'),
        ];
    }

    /**
     * Hitung denda keterlambatan langsung dari ID Sewa di tabel ci_rentals.
     *
     * @param int         $rentalId
     * @param string|null $returnDate
     * @param float|null  $customDailyRate
     * @return array|null Null jika data sewa tidak ditemukan
     */
    public static function calculateForRental(int $rentalId, ?string $returnDate = null, ?float $customDailyRate = null): ?array
    {
        $RentalModel = new RentalModel();
        $rental = $RentalModel->where('rental_id', $rentalId)->first();
        if (!$rental) {
            return null;
        }

        $dueDate = !empty($rental['invoice_due_date']) ? $rental['invoice_due_date'] : ($rental['invoice_date'] ?? date('Y-m-d'));
        $unitCount = isset($rental['total_laptop']) ? (int) $rental['total_laptop'] : 1;
        $dailyRate = $customDailyRate !== null ? $customDailyRate : self::DEFAULT_DAILY_RATE_PER_UNIT;

        // Jika ada jumlah deposit, jadikan batas maksimal denda jika diperlukan
        $depositCap = isset($rental['jumlah_deposit']) && (float) $rental['jumlah_deposit'] > 0
            ? (float) $rental['jumlah_deposit']
            : null;

        $result = self::calculate($dueDate, $returnDate, $dailyRate, $unitCount, $depositCap);
        $result['rental_id']       = (int) $rentalId;
        $result['invoice_number']  = $rental['invoice_number'] ?? '';
        $result['nama_client']     = !empty($rental['nama_pribadi']) ? $rental['nama_pribadi'] : ($rental['nama_perusahaan'] ?? '-');
        $result['status_rental']   = $rental['status'] ?? '';

        return $result;
    }
}
