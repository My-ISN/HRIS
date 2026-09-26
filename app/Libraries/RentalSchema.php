<?php

namespace App\Libraries;

/**
 * Penyesuaian skema tabel ci_rentals yang dibuat otomatis (tanpa SQL manual).
 *  - jabatan          : jabatan penanggung jawab / penandatangan pada rental perusahaan
 *  - laptop_cadangan  : daftar laptop cadangan (JSON: [{kode_laptop,nama_laptop,qty}]) — tanpa biaya,
 *                       hanya catatan tambahan untuk Surat Perjanjian & Invoice
 */
class RentalSchema
{
    public static function ensureJabatan(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;
        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('jabatan', 'ci_rentals')) {
                $db->query("ALTER TABLE ci_rentals ADD COLUMN jabatan VARCHAR(100) NULL");
            }
        } catch (\Throwable $e) {
            log_message('error', 'RentalSchema::ensureJabatan: ' . $e->getMessage());
        }
    }

    public static function ensureLaptopCadangan(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;
        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('laptop_cadangan', 'ci_rentals')) {
                $db->query("ALTER TABLE ci_rentals ADD COLUMN laptop_cadangan TEXT NULL");
            }
        } catch (\Throwable $e) {
            log_message('error', 'RentalSchema::ensureLaptopCadangan: ' . $e->getMessage());
        }
    }
}
