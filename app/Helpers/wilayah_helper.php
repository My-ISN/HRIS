<?php

use CodeIgniter\HTTP\Exceptions\HTTPException;

if (!function_exists('getWilayahNameOnline')) {
    /**
     * Mengambil nama wilayah (provinsi, kabupaten, kecamatan, desa) dari API berdasarkan ID.
     *
     * @param string $type Jenis wilayah: province, regency, district, village
     * @param int $id ID wilayah dari database
     * @return string Nama wilayah atau pesan error
     */
    function getWilayahNameOnline(string $type, int $id): string
    {
        $validTypes = ['province', 'regency', 'district', 'village'];
        if (!in_array($type, $validTypes)) {
            return "[Tipe wilayah tidak valid]";
        }

        $client = \Config\Services::curlrequest();
        $url = "https://www.emsifa.com/api-wilayah-indonesia/api/{$type}/{$id}.json";

        try {
            $response = $client->get($url, ['verify' => false]);
            $data = json_decode($response->getBody(), true);

            if (isset($data['name'])) {
                return $data['name'];
            } else {
                return "[{$type} ID {$id} tidak ditemukan]";
            }
        } catch (\Throwable $e) {
            return "[Gagal ambil {$type}: {$e->getMessage()}]";
        }
    }
}
