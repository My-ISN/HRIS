<?php

if (!function_exists('clean_address_text')) {
    /**
     * Membersihkan teks alamat dari prepended kode wilayah murni (cth: "31, 31.74, 31.74.09, 31.74.09.1006, JL. PINDING...")
     */
    function clean_address_text($str) {
        if (empty($str)) return '';
        $parts = explode(',', $str);
        $cleanParts = [];
        foreach ($parts as $p) {
            $pTrim = trim($p);
            // Abaikan bagian yang murni kode angka/titik
            if ($pTrim !== '' && !preg_match('/^[0-9\.]+$|^[0-9\.\s]+$/', $pTrim)) {
                $cleanParts[] = $pTrim;
            }
        }
        return implode(', ', $cleanParts);
    }
}

if (!function_exists('resolve_wilayah_code')) {
    /**
     * Mengubah kode id wilayah (cth: "31", "31.74") menjadi nama wilayah resmi (cth: "DKI JAKARTA", "KOTA JAKARTA BARAT")
     */
    function resolve_wilayah_code($type, $code) {
        static $cache = [];
        if (empty($code)) return '';
        $codeClean = trim((string)$code);
        
        // Jika sudah berupa nama (mengandung huruf), langsung kembalikan
        if (preg_match('/[a-zA-Z]/', $codeClean)) {
            return $codeClean;
        }

        $digits = str_replace('.', '', $codeClean);
        if (empty($digits) || !is_numeric($digits)) {
            return '';
        }

        $key = $type . '_' . $digits;
        if (isset($cache[$key])) return $cache[$key];

        $client = \Config\Services::curlrequest();

        if ($type === 'province') {
            try {
                $res = json_decode($client->get("https://www.emsifa.com/api-wilayah-indonesia/api/province/{$digits}.json", ['verify' => false, 'timeout' => 3])->getBody(), true);
                if (!empty($res['name'])) {
                    return $cache[$key] = $res['name'];
                }
            } catch (\Throwable $e) {}
        }

        if ($type === 'regency') {
            $provId = substr($digits, 0, 2);
            try {
                $res = json_decode($client->get("https://www.emsifa.com/api-wilayah-indonesia/api/regencies/{$provId}.json", ['verify' => false, 'timeout' => 3])->getBody(), true);
                if (is_array($res)) {
                    foreach ($res as $item) {
                        if (str_replace('.', '', $item['id']) == $digits) {
                            return $cache[$key] = $item['name'];
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        if ($type === 'district') {
            $regId = substr($digits, 0, 4);
            try {
                $res = json_decode($client->get("https://www.emsifa.com/api-wilayah-indonesia/api/districts/{$regId}.json", ['verify' => false, 'timeout' => 3])->getBody(), true);
                if (is_array($res)) {
                    foreach ($res as $item) {
                        $itemClean = str_replace('.', '', $item['id']);
                        if ($itemClean == $digits || $itemClean == $digits . '0' || substr($itemClean, 0, 6) == substr($digits, 0, 6)) {
                            return $cache[$key] = $item['name'];
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        if ($type === 'village') {
            $regId = substr($digits, 0, 4);
            try {
                $districts = json_decode($client->get("https://www.emsifa.com/api-wilayah-indonesia/api/districts/{$regId}.json", ['verify' => false, 'timeout' => 3])->getBody(), true);
                if (is_array($districts)) {
                    foreach ($districts as $d) {
                        if (substr(str_replace('.', '', $d['id']), 0, 6) == substr($digits, 0, 6)) {
                            $villages = json_decode($client->get("https://www.emsifa.com/api-wilayah-indonesia/api/villages/{$d['id']}.json", ['verify' => false, 'timeout' => 3])->getBody(), true);
                            if (is_array($villages)) {
                                foreach ($villages as $v) {
                                    $vClean = str_replace('.', '', $v['id']);
                                    if ($vClean == $digits || substr($vClean, -4) == substr($digits, -4)) {
                                        return $cache[$key] = $v['name'];
                                    }
                                }
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        return '';
    }
}

if (!function_exists('format_rental_address_full')) {
    /**
     * Memformat alamat KTP / Domisili secara lengkap & bersih dari kode wilayah
     */
    function format_rental_address_full(array $rental, string $type = 'ktp', $renter = null): string {
        if ($type === 'ktp') {
            $street = clean_address_text($rental['alamat_ktp'] ?? '');
            $des    = resolve_wilayah_code('village', $rental['desa_ktp'] ?? '');
            $kec    = resolve_wilayah_code('district', $rental['kecamatan_ktp'] ?? '');
            $kab    = resolve_wilayah_code('regency', $rental['kabupaten_ktp'] ?? '');
            $prov   = resolve_wilayah_code('province', $rental['provinsi_ktp'] ?? '');

            $parts = array_filter([
                $street,
                (!empty($des) && !is_numeric(str_replace('.', '', $des))) ? 'Desa/Kel. ' . $des : '',
                (!empty($kec) && !is_numeric(str_replace('.', '', $kec))) ? 'Kec. ' . $kec : '',
                (!empty($kab) && !is_numeric(str_replace('.', '', $kab))) ? $kab : '',
                (!empty($prov) && !is_numeric(str_replace('.', '', $prov))) ? $prov : '',
            ]);

            $res = implode(', ', $parts);
            if (empty($res) && !empty($renter['address_1'])) {
                $res = clean_address_text($renter['address_1']);
            }
            return !empty($res) ? $res : '-';
        } else {
            $street = clean_address_text($rental['domisili'] ?? '');
            $des    = resolve_wilayah_code('village', $rental['desa_current'] ?? '');
            $kec    = resolve_wilayah_code('district', $rental['kecamatan_current'] ?? '');
            $kab    = resolve_wilayah_code('regency', $rental['kabupaten_current'] ?? '');
            $prov   = resolve_wilayah_code('province', $rental['provinsi_current'] ?? '');

            $parts = array_filter([
                $street,
                (!empty($des) && !is_numeric(str_replace('.', '', $des))) ? 'Desa/Kel. ' . $des : '',
                (!empty($kec) && !is_numeric(str_replace('.', '', $kec))) ? 'Kec. ' . $kec : '',
                (!empty($kab) && !is_numeric(str_replace('.', '', $kab))) ? $kab : '',
                (!empty($prov) && !is_numeric(str_replace('.', '', $prov))) ? $prov : '',
            ]);

            $res = implode(', ', $parts);
            if (empty($res)) {
                $res = format_rental_address_full($rental, 'ktp', $renter);
            }
            return !empty($res) ? $res : '-';
        }
    }
}
