<?php

namespace App\Libraries;

/**
 * Validasi Unit Sewa (#5993)
 *
 * Mencegah unit laptop/PC yang sedang disewa atau berstatus rusak dipilih
 * kembali pada invoice sewa baru. Pengecekan dilakukan terhadap status unit
 * di ci_laptop_units dan seluruh rental aktif di ci_rentals (kolom barcode
 * berisi daftar barcode dipisahkan koma).
 */
class RentalUnitValidator
{
    /** Status rental yang dianggap masih memegang unit. */
    public const ACTIVE_RENTAL_STATUSES = ['new', 'pending', 'confirmed', 'aktif', 'pengembalian'];

    /** Status unit yang tidak boleh disewakan. */
    public const BLOCKED_UNIT_STATUSES = ['rusak', 'perbaikan', 'maintenance'];

    /**
     * Validasi satu barcode unit.
     *
     * @param string   $barcode  Barcode unit yang akan dipasang
     * @param int|null $rentalId ID rental saat ini (agar barcode yang sama tidak
     *                           dianggap bentrok ketika diedit pada rental yang sama)
     * @return array{ok: bool, code: string, message: string, unit?: array}
     */
    public static function validateBarcode(string $barcode, ?int $rentalId = null, $db = null): array
    {
        $db      = $db ?: \Config\Database::connect();
        $barcode = trim($barcode);

        if ($barcode === '') {
            return self::fail('barcode_empty', 'Barcode unit wajib diisi.');
        }

        $unit = $db->table('ci_laptop_units')
            ->where('barcode', $barcode)
            ->get()
            ->getRowArray();

        if (!$unit) {
            return self::fail('unit_not_found', 'Barcode unit tidak terdaftar di sistem.');
        }

        $status = strtolower(trim((string) ($unit['status'] ?? '')));
        if (in_array($status, self::BLOCKED_UNIT_STATUSES, true)) {
            return self::fail(
                'unit_not_available',
                'Unit ' . $barcode . ' sedang berstatus "' . ($unit['status'] ?? '-') . '" dan tidak dapat disewakan.'
            );
        }

        // Cek rental aktif lain yang memegang barcode ini.
        $builder = $db->table('ci_rentals')
            ->select('rental_id, invoice_number, barcode, status')
            ->whereIn('status', self::ACTIVE_RENTAL_STATUSES)
            ->where('barcode IS NOT NULL')
            ->where('barcode !=', '');

        if (!empty($rentalId)) {
            $builder->where('rental_id !=', (int) $rentalId);
        }

        $activeRentals = $builder->get()->getResultArray();

        foreach ($activeRentals as $rental) {
            $barcodes = array_filter(array_map('trim', explode(',', (string) $rental['barcode'])));
            if (in_array($barcode, $barcodes, true)) {
                $invoice = trim((string) ($rental['invoice_number'] ?? ''));

                return self::fail(
                    'unit_already_rented',
                    'Unit ' . $barcode . ' masih terikat pada sewa aktif'
                        . ($invoice !== '' ? ' ' . $invoice : '') . '. Selesaikan sewa tersebut terlebih dahulu.',
                    $unit
                );
            }
        }

        // Status "Disewa" tanpa rental aktif biasanya data basi. Tetap blokir
        // untuk mencegah bentrok, kecuali unit memang milik rental yang diedit.
        if ($status === 'disewa' && empty($rentalId)) {
            return self::fail(
                'unit_already_rented',
                'Unit ' . $barcode . ' sedang berstatus Disewa dan tidak dapat dipilih untuk invoice baru.',
                $unit
            );
        }

        return [
            'ok'      => true,
            'code'    => 'available',
            'message' => 'Unit tersedia.',
            'unit'    => $unit,
        ];
    }

    /**
     * Validasi banyak barcode sekaligus (mis. hasil scan multi-unit).
     *
     * @return array{ok: bool, code: string, message: string, invalid?: array, units?: array}
     */
    public static function validateBarcodes(array $barcodes, ?int $rentalId = null, $db = null): array
    {
        $db       = $db ?: \Config\Database::connect();
        $barcodes = array_values(array_filter(array_map('trim', $barcodes), static fn ($b) => $b !== ''));

        if (empty($barcodes)) {
            return [
                'ok'      => true,
                'code'    => 'empty',
                'message' => 'Tidak ada barcode yang dipilih.',
                'units'   => [],
            ];
        }

        $duplicates = array_diff_assoc($barcodes, array_unique($barcodes));
        if (!empty($duplicates)) {
            return self::fail(
                'duplicate_barcode',
                'Barcode yang sama dipilih lebih dari sekali: ' . implode(', ', array_unique($duplicates))
            );
        }

        $units   = [];
        $invalid = [];

        foreach ($barcodes as $barcode) {
            $result = self::validateBarcode($barcode, $rentalId, $db);
            if (!$result['ok']) {
                $invalid[] = [
                    'barcode' => $barcode,
                    'code'    => $result['code'],
                    'message' => $result['message'],
                ];
                continue;
            }
            $units[] = $result['unit'];
        }

        if (!empty($invalid)) {
            return [
                'ok'      => false,
                'code'    => 'invalid_units',
                'message' => $invalid[0]['message'],
                'invalid' => $invalid,
            ];
        }

        return [
            'ok'      => true,
            'code'    => 'available',
            'message' => 'Semua unit tersedia.',
            'units'   => $units,
        ];
    }

    /**
     * Pecah kolom barcode rental (dipisahkan koma) menjadi array bersih.
     */
    public static function splitBarcodes(?string $barcodeColumn): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $barcodeColumn))));
    }

    private static function fail(string $code, string $message, array $unit = []): array
    {
        $result = [
            'ok'      => false,
            'code'    => $code,
            'message' => $message,
        ];

        if (!empty($unit)) {
            $result['unit'] = $unit;
        }

        return $result;
    }
}
