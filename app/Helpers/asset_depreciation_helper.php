<?php

/**
 * Helper Depresiasi Aset (#5995)
 *
 * Kalkulasi penyusutan nilai buku aset dengan metode garis lurus (straight-line).
 * Rumus:
 *   Biaya perolehan      = harga satuan x quantity
 *   Nilai residu         = biaya perolehan x salvage_rate
 *   Beban per bulan      = (biaya perolehan - nilai residu) / umur ekonomis (bulan)
 *   Akumulasi penyusutan = beban per bulan x jumlah bulan berjalan
 *   Nilai buku           = biaya perolehan - akumulasi penyusutan
 *
 * Helper ini tidak menulis ke database, sehingga aman dipakai di API maupun view.
 */

if (!function_exists('asset_useful_life_months')) {
    /**
     * Umur ekonomis default aset dalam bulan.
     * Dapat dioverride per pemanggilan bila perusahaan punya kebijakan lain.
     */
    function asset_useful_life_months(?string $categoryName = null): int
    {
        $category = strtolower(trim((string) $categoryName));

        if ($category !== '') {
            if (strpos($category, 'laptop') !== false || strpos($category, 'komputer') !== false || strpos($category, 'pc') !== false) {
                return 48; // 4 tahun untuk perangkat IT operasional
            }
            if (strpos($category, 'printer') !== false || strpos($category, 'proyektor') !== false || strpos($category, 'elektronik') !== false) {
                return 60; // 5 tahun
            }
            if (strpos($category, 'kendaraan') !== false || strpos($category, 'motor') !== false || strpos($category, 'mobil') !== false) {
                return 96; // 8 tahun
            }
        }

        return 60; // default 5 tahun
    }
}

if (!function_exists('asset_monthly_depreciation')) {
    /**
     * Beban penyusutan per bulan (garis lurus).
     *
     * @param float $purchasePrice    Harga satuan aset
     * @param int   $quantity         Jumlah unit
     * @param int   $usefulLifeMonths Umur ekonomis dalam bulan
     * @param float $salvageRate      Persentase nilai residu (0 - 1)
     */
    function asset_monthly_depreciation(
        float $purchasePrice,
        int $quantity = 1,
        int $usefulLifeMonths = 60,
        float $salvageRate = 0.0
    ): float {
        $quantity         = max(1, $quantity);
        $usefulLifeMonths = max(1, $usefulLifeMonths);
        $salvageRate      = max(0.0, min(1.0, $salvageRate));

        $acquisitionCost = max(0.0, $purchasePrice) * $quantity;
        $salvageValue    = $acquisitionCost * $salvageRate;
        $depreciableBase = max(0.0, $acquisitionCost - $salvageValue);

        return round($depreciableBase / $usefulLifeMonths, 2);
    }
}

if (!function_exists('asset_months_elapsed')) {
    /**
     * Jumlah bulan penuh sejak tanggal perolehan sampai tanggal acuan.
     */
    function asset_months_elapsed(string $purchaseDate, ?string $asOfDate = null): int
    {
        if (empty($purchaseDate)) {
            return 0;
        }

        try {
            $purchase = new DateTime(date('Y-m-d', strtotime($purchaseDate)));
            $asOf     = new DateTime(date('Y-m-d', strtotime($asOfDate ?: 'today')));

            if ($asOf < $purchase) {
                return 0;
            }

            $months = ((int) $asOf->format('Y') - (int) $purchase->format('Y')) * 12
                + ((int) $asOf->format('n') - (int) $purchase->format('n'));

            // Bulan berjalan belum penuh bila tanggal acuan lebih kecil dari tanggal perolehan.
            if ((int) $asOf->format('j') < (int) $purchase->format('j')) {
                $months--;
            }

            return max(0, $months);
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('asset_depreciation_snapshot')) {
    /**
     * Ringkasan penyusutan satu aset pada tanggal tertentu.
     *
     * @param array       $asset            Baris tabel ci_assets
     * @param string|null $asOfDate         Tanggal acuan (Y-m-d), default hari ini
     * @param int|null    $usefulLifeMonths Override umur ekonomis
     * @param float       $salvageRate      Persentase nilai residu (0 - 1)
     */
    function asset_depreciation_snapshot(
        array $asset,
        ?string $asOfDate = null,
        ?int $usefulLifeMonths = null,
        float $salvageRate = 0.0
    ): array {
        $purchaseDate = $asset['purchase_date'] ?? '';
        $quantity     = max(1, (int) ($asset['quantity'] ?? 1));
        $unitPrice    = (float) ($asset['price'] ?? 0);
        $categoryName = (string) ($asset['category_name'] ?? $asset['assets_category_name'] ?? '');

        $usefulLifeMonths = $usefulLifeMonths ?: asset_useful_life_months($categoryName);
        $usefulLifeMonths = max(1, (int) $usefulLifeMonths);
        $salvageRate      = max(0.0, min(1.0, $salvageRate));

        $acquisitionCost = round($unitPrice * $quantity, 2);
        $salvageValue    = round($acquisitionCost * $salvageRate, 2);
        $monthly         = asset_monthly_depreciation($unitPrice, $quantity, $usefulLifeMonths, $salvageRate);
        $monthsElapsed   = min(asset_months_elapsed((string) $purchaseDate, $asOfDate), $usefulLifeMonths);

        $accumulated  = round($monthly * $monthsElapsed, 2);
        $bookValue    = round(max($salvageValue, $acquisitionCost - $accumulated), 2);
        $depreciable  = max(0.0, $acquisitionCost - $salvageValue);
        $percentage   = $depreciable > 0
            ? round(min(100, ($accumulated / $depreciable) * 100), 2)
            : ($acquisitionCost > 0 ? 100.0 : 0.0);
        $remainingMonths = max(0, $usefulLifeMonths - $monthsElapsed);

        return [
            'is_eligible'          => $purchaseDate !== '' && $acquisitionCost > 0,
            'as_of_date'           => $asOfDate ?: date('Y-m-d'),
            'purchase_date'        => $purchaseDate,
            'quantity'             => $quantity,
            'unit_price'           => $unitPrice,
            'acquisition_cost'     => $acquisitionCost,
            'salvage_rate'         => $salvageRate,
            'salvage_value'        => $salvageValue,
            'useful_life_months'   => $usefulLifeMonths,
            'monthly_depreciation' => $monthly,
            'months_elapsed'       => $monthsElapsed,
            'remaining_months'     => $remainingMonths,
            'accumulated'          => $accumulated,
            'book_value'           => $bookValue,
            'depreciation_percent' => $percentage,
            'is_fully_depreciated' => $remainingMonths === 0,
            'formatted'            => [
                'acquisition_cost'     => 'Rp ' . number_format($acquisitionCost, 0, ',', '.'),
                'monthly_depreciation' => 'Rp ' . number_format($monthly, 0, ',', '.'),
                'accumulated'          => 'Rp ' . number_format($accumulated, 0, ',', '.'),
                'book_value'           => 'Rp ' . number_format($bookValue, 0, ',', '.'),
            ],
        ];
    }
}

if (!function_exists('asset_current_book_value')) {
    /**
     * Nilai buku aset saat ini (angka saja).
     */
    function asset_current_book_value(
        array $asset,
        ?string $asOfDate = null,
        ?int $usefulLifeMonths = null,
        float $salvageRate = 0.0
    ): float {
        $snapshot = asset_depreciation_snapshot($asset, $asOfDate, $usefulLifeMonths, $salvageRate);

        return (float) $snapshot['book_value'];
    }
}

if (!function_exists('asset_depreciation_schedule')) {
    /**
     * Jadwal penyusutan bulanan sampai aset habis umur ekonomis.
     */
    function asset_depreciation_schedule(
        array $asset,
        ?int $usefulLifeMonths = null,
        float $salvageRate = 0.0
    ): array {
        $purchaseDate = (string) ($asset['purchase_date'] ?? '');
        if ($purchaseDate === '') {
            return [];
        }

        $categoryName     = (string) ($asset['category_name'] ?? $asset['assets_category_name'] ?? '');
        $usefulLifeMonths = max(1, (int) ($usefulLifeMonths ?: asset_useful_life_months($categoryName)));
        $quantity         = max(1, (int) ($asset['quantity'] ?? 1));
        $unitPrice        = (float) ($asset['price'] ?? 0);
        $acquisitionCost  = round($unitPrice * $quantity, 2);
        $salvageValue     = round($acquisitionCost * max(0.0, min(1.0, $salvageRate)), 2);
        $monthly          = asset_monthly_depreciation($unitPrice, $quantity, $usefulLifeMonths, $salvageRate);

        $rows      = [];
        $accumulated = 0.0;

        for ($month = 1; $month <= $usefulLifeMonths; $month++) {
            $accumulated = round($accumulated + $monthly, 2);
            $bookValue   = round(max($salvageValue, $acquisitionCost - $accumulated), 2);
            $periodDate  = date('Y-m', strtotime($purchaseDate . ' +' . $month . ' month'));

            $rows[] = [
                'month'        => $month,
                'period'       => $periodDate,
                'depreciation' => $monthly,
                'accumulated'  => $accumulated,
                'book_value'   => $bookValue,
            ];
        }

        return $rows;
    }
}

if (!function_exists('asset_depreciation_summary')) {
    /**
     * Rekap penyusutan untuk banyak aset sekaligus.
     */
    function asset_depreciation_summary(array $assets, ?string $asOfDate = null): array
    {
        $totalCost      = 0.0;
        $totalBookValue = 0.0;
        $totalMonthly   = 0.0;

        foreach ($assets as $asset) {
            $snapshot = asset_depreciation_snapshot($asset, $asOfDate);
            if (!$snapshot['is_eligible']) {
                continue;
            }
            $totalCost      += $snapshot['acquisition_cost'];
            $totalBookValue += $snapshot['book_value'];
            $totalMonthly   += $snapshot['monthly_depreciation'];
        }

        return [
            'total_acquisition_cost' => round($totalCost, 2),
            'total_book_value'       => round($totalBookValue, 2),
            'total_depreciation'     => round($totalCost - $totalBookValue, 2),
            'monthly_depreciation'   => round($totalMonthly, 2),
            'asset_count'            => count($assets),
        ];
    }
}
