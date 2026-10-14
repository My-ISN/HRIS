<?php

namespace App\Libraries;

/**
 * AppVersi — util bersama halaman admin & endpoint versi aplikasi Android.
 *
 * Kelas ini SENGAJA tidak bergantung pada kelas CodeIgniter apa pun, supaya
 * logika "baris tabel -> payload JSON" bisa diuji langsung tanpa bootstrap:
 *
 *   php tests/manual/app_versi_json_test.php
 *
 * Dipakai oleh App\Controllers\Erp\App_version (halaman + endpoint erp/app-version).
 */
class AppVersi
{
    /** Nama tabel sumber data versi aplikasi (tabel baru, tidak mengubah tabel lama). */
    public const TABLE = 'app_versi';

    /** Nilai bawaan yang aman bila tabel masih kosong / belum dibuat. */
    public const VERSI_BAWAAN = '1.3.1';
    public const BUILD_BAWAAN = 26;

    /** Urutan kunci payload JSON yang dibaca aplikasi Android — jangan diubah. */
    public const KEYS = ['versi', 'build', 'wajib', 'catatan', 'tautan'];

    /**
     * DDL tabel app_versi. Dipakai oleh tombol "Buat tabel" di halaman admin
     * dan menjadi acuan DDL di laporan agar induk bisa menjalankannya manual.
     */
    public static function ddl(): string
    {
        return "CREATE TABLE IF NOT EXISTS `app_versi` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `versi` VARCHAR(20) NOT NULL,
  `build` INT(11) NOT NULL DEFAULT 0,
  `wajib` TINYINT(1) NOT NULL DEFAULT 0,
  `catatan` TEXT NULL,
  `tautan` VARCHAR(255) NULL,
  `diubah` DATETIME NULL,
  `oleh` VARCHAR(80) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_versi` (`versi`),
  KEY `idx_build` (`build`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    }

    /**
     * Apakah permintaan datang dari mesin (aplikasi Android), bukan dari browser halaman?
     * Aturan: query ?format=json ATAU header Accept memuat application/json.
     */
    public static function isMachineRequest(?array $query = null, ?string $accept = null): bool
    {
        $query = is_array($query) ? $query : [];

        if (isset($query['format']) && strtolower(trim((string) $query['format'])) === 'json') {
            return true;
        }

        $accept = strtolower(trim((string) $accept));
        if ($accept !== '' && strpos($accept, 'application/json') !== false) {
            return true;
        }

        return false;
    }

    /**
     * Ubah baris tabel (atau null bila tabel kosong / belum ada) menjadi payload JSON.
     * Nilai yang kosong/tidak masuk akal jatuh ke bawaan yang aman.
     */
    public static function payload(?array $row): array
    {
        $row = is_array($row) ? $row : [];

        $versi = isset($row['versi']) ? trim((string) $row['versi']) : '';
        if ($versi === '') {
            $versi = self::VERSI_BAWAAN;
        }

        $build = isset($row['build']) ? (int) $row['build'] : 0;
        if ($build <= 0) {
            $build = self::BUILD_BAWAAN;
        }

        return [
            'versi'   => $versi,
            'build'   => $build,
            'wajib'   => self::asBool($row['wajib'] ?? 0),
            'catatan' => isset($row['catatan']) ? (string) $row['catatan'] : '',
            'tautan'  => isset($row['tautan']) ? trim((string) $row['tautan']) : '',
        ];
    }

    /** Payload JSON siap kirim, urutan kunci tetap seperti AppVersi::KEYS. */
    public static function toJson(?array $row): string
    {
        $json = json_encode(
            self::payload($row),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($json === false) {
            // Sangat tidak mungkin terjadi, tetapi endpoint aplikasi tidak boleh kosong.
            $json = '{"versi":"' . self::VERSI_BAWAAN . '","build":' . self::BUILD_BAWAAN
                . ',"wajib":false,"catatan":"","tautan":""}';
        }

        return $json;
    }

    /** Normalisasi kolom TINYINT(1)/string ("1", "true", "ya") menjadi bool JSON. */
    public static function asBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'ya', 'yes', 'on', 'y'], true);
        }

        return ((int) $value) > 0;
    }
}
