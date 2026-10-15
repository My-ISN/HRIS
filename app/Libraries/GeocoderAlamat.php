<?php

namespace App\Libraries;

/**
 * Geocoder alamat + pemilihan kandidat BERBASIS WILAYAH LAYANAN.
 *
 * Kenapa ada: endpoint publik `rental-public/calculate-shipping` pernah memilih
 * kandidat yang salah saat kueri hanya menyebut NAMA TEMPAT tanpa wilayah —
 * bukti produksi 15 Okt 2026 (IT Manager):
 *     address=Cikarang          -> 121,5 km (seharusnya ~35-40 km dari Kp. Makasar)
 *     address=Cibubur, Jaktim   ->  12,2 km (benar)
 * Penyebabnya geocoder mengambil nama tempat yang SAMA di lokasi jauh, dan yang
 * dipilih adalah kandidat berskor tertinggi / kandidat pertama — bukan yang masuk
 * akal dari sisi jarak.
 *
 * Algoritma penilaian di kelas ini SENGAJA sama dengan helper yang sudah dipakai
 * bot WA (app/Controllers/Erp/BotWA.php, commit 36ad565): ekstraksi kata kunci,
 * bobot per tingkat wilayah, akurasi 'alamat' saat skor >= 8, dan penolakan
 * kecocokan lemah (skor < 4). Bedanya cuma satu lapisan: kandidat disaring dulu
 * ke kotak wilayah layanan Jabodetabek, dan bila seri skor dipilih yang TERDEKAT.
 * Jadi tidak ada logika geocoding ketiga yang berbeda.
 *
 * Aturan yang berlaku:
 *   1. Kueri tanpa nama wilayah lain -> pencarian dibias ke kotak Jabodetabek
 *      (Nominatim viewbox + bounded=0) dan hasil di luar kotak DITOLAK.
 *   2. Kueri yang menyebut wilayah lain secara eksplisit (mis. "Bandung",
 *      "Jawa Timur", "Medan") -> tanpa bias kotak, hasil asli dipakai apa adanya.
 *   3. Bila tidak ada kandidat wajar -> geocode() melaporkan GAGAL dengan alasan,
 *      supaya pemanggil tidak memakai angka jauh sebagai tier ongkir.
 */
class GeocoderAlamat
{
    /** Titik asal: Kantor Iskom, Kp. Makasar, Jakarta Timur (satu sumber). */
    public const TOKO_LAT = -6.2664338;
    public const TOKO_LNG = 106.8758517;

    /**
     * Kotak wilayah layanan (Jabodetabek): DKI Jakarta + Bekasi/Kab. Bekasi +
     * Bogor/Kab. Bogor + Depok + Tangerang/Tangsel. Batas timur 107,30 mencakup
     * Kab. Bekasi (Cikarang ~107,16) tanpa menjangkau Bandung (~107,61).
     */
    public const AREA_MIN_LAT = -6.9500;
    public const AREA_MAX_LAT = -6.0000;
    public const AREA_MIN_LNG = 106.3000;
    public const AREA_MAX_LNG = 107.3000;

    /** Kandidat wajib mencapai skor ini (batas penolakan yang sama dengan BotWA). */
    public const AMBANG_SKOR = 4;

    /** Kandidat di dalam kotak tapi terlalu jauh untuk kueri tanpa nama wilayah. */
    public const AMBANG_KM_TANPA_WILAYAH = 100.0;

    /**
     * Selisih skor yang masih dianggap "sama wajar". Di antara kandidat dengan
     * skor tertinggi s.d. (tertinggi - nilai ini), dipilih yang TERDEKAT.
     */
    public const TOLERANSI_SKOR = 2;

    /** Panjang minimum kueri kandidat (nama tempat pendek: "Depok", "Bekasi"). */
    private const MIN_PANJANG_KUERI = 4;

    /** Maksimum bentuk kueri yang dicoba per alamat (hemat panggilan jaringan). */
    private const MAKS_KUERI = 3;

    /**
     * Nama wilayah di LUAR Jabodetabek. Bila alamat menyebut salah satunya,
     * kandidat jauh tetap diterima — pelanggan memang minta wilayah lain.
     * Dicocokkan sebagai kata utuh supaya "bandung" tidak cocok di "kabandungan".
     */
    private const WILAYAH_LAIN = [
        // provinsi / pulau (Jawa Barat & Banten TIDAK termasuk: Bekasi, Bogor,
        // Depok, Tangerang berada di dua provinsi itu tapi masuk wilayah layanan)
        'jawa tengah', 'jawa timur', 'diy', 'yogyakarta', 'jogja',
        'sumatera', 'sumatra', 'aceh', 'riau', 'jambi', 'bengkulu', 'lampung', 'bangka', 'belitung',
        'kalimantan', 'sulawesi', 'bali', 'ntb', 'ntt', 'nusa tenggara', 'maluku', 'papua',
        'gorontalo',
        // kota/kabupaten di luar Jabodetabek yang sering diminta
        'bandung', 'cimahi', 'sumedang', 'garut', 'tasikmalaya', 'cianjur', 'sukabumi',
        'purwakarta', 'karawang', 'subang', 'indramayu', 'majalengka', 'kuningan', 'cirebon',
        'serang', 'cilegon', 'pandeglang', 'lebak', 'rangkasbitung', 'semarang', 'solo',
        'surakarta', 'magelang', 'tegal', 'pekalongan', 'purwokerto', 'surabaya',
        'malang', 'kediri', 'jember', 'sidoarjo', 'mojokerto', 'medan', 'palembang', 'padang',
        'pekanbaru', 'batam', 'denpasar', 'mataram', 'kupang', 'banjarmasin', 'balikpapan',
        'samarinda', 'pontianak', 'manado', 'makassar', 'kendari', 'palu', 'ambon',
        'jayapura', 'sorong', 'ternate',
    ];

    // ─────────────────────────────────────────────────────────────────────────
    // Pemeriksaan wilayah
    // ─────────────────────────────────────────────────────────────────────────

    /** Apakah koordinat masuk kotak wilayah layanan Jabodetabek? */
    public static function dalamWilayahLayanan($lat, $lng): bool
    {
        $lat = (float) $lat;
        $lng = (float) $lng;
        return $lat >= self::AREA_MIN_LAT && $lat <= self::AREA_MAX_LAT
            && $lng >= self::AREA_MIN_LNG && $lng <= self::AREA_MAX_LNG;
    }

    /** Apakah alamat menyebut wilayah lain secara eksplisit (di luar Jabodetabek)? */
    public static function menyebutWilayahLuar(string $teks): bool
    {
        $t = ' ' . preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($teks, 'UTF-8')) . ' ';
        foreach (self::WILAYAH_LAIN as $wilayah) {
            if (mb_strpos($t, ' ' . $wilayah . ' ') !== false) {
                return true;
            }
        }
        return false;
    }

    /** Jarak garis lurus ke kantor (km) — dipakai HANYA untuk memilih kandidat. */
    public static function jarakKeToko($lat, $lng): float
    {
        $R    = 6371.0;
        $dLat = deg2rad((float) $lat - self::TOKO_LAT);
        $dLng = deg2rad((float) $lng - self::TOKO_LNG);
        $a    = sin($dLat / 2) * sin($dLat / 2)
              + cos(deg2rad(self::TOKO_LAT)) * cos(deg2rad((float) $lat))
              * sin($dLng / 2) * sin($dLng / 2);
        return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Kata kunci & bentuk kueri (sama dengan BotWA::geocodeKataKunci/geocodeCandidates)
    // ─────────────────────────────────────────────────────────────────────────

    /** Kata bermakna dari alamat pelanggan (tanpa kata administratif/patokan). */
    public static function kataKunci(string $alamat): array
    {
        $t = mb_strtolower($alamat, 'UTF-8');
        $t = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $t);
        $buang = ['jalan', 'jl', 'jln', 'no', 'nomor', 'kota', 'kabupaten', 'kab',
                  'provinsi', 'prov', 'kecamatan', 'kec', 'kelurahan', 'kel', 'desa',
                  'indonesia', 'rt', 'rw', 'blok', 'dari', 'ini', 'saya', 'lokasi',
                  'alamat', 'posisi', 'share', 'kirim', 'sini', 'disini',
                  'belakang', 'blkg', 'samping', 'depan', 'seberang', 'dekat', 'lantai'];
        $keluar = [];
        foreach (preg_split('/\s+/u', trim($t)) as $w) {
            if (mb_strlen($w) < 3 || in_array($w, $buang, true)) continue;
            if (!in_array($w, $keluar, true)) $keluar[] = $w;
        }
        return $keluar;
    }

    /** Bentuk-bentuk kueri alamat, dari yang paling lengkap ke paling sederhana. */
    public static function kandidatKueri(string $alamat): array
    {
        $t = mb_strtolower(trim($alamat), 'UTF-8');
        $t = preg_replace('/\b(?:ini\s+)?(?:lokasi|alamat|posisi|share|kirim|ini)\s*(?:saya\s*)?(?:di\s*)?(?:sini|disini)?\b/u', ' ', $t);
        $t = preg_replace('/^\s*\d+\s*[,.\-]\s*/u', ' ', $t);
        $t = preg_replace('/[^\p{L}\p{N}\s,.\-\/]/u', ' ', $t);
        $t = trim(preg_replace('/\s+/u', ' ', $t), ' ,.;-');

        $keluar = [];
        $tambah = function ($q) use (&$keluar) {
            $q = trim(preg_replace('/\s+/u', ' ', (string) $q), ' ,.;-');
            $q = trim(preg_replace('/\s*,\s*/u', ', ', $q));
            if (mb_strlen($q) >= self::MIN_PANJANG_KUERI && !in_array($q, $keluar, true)) {
                $keluar[] = $q;
            }
        };

        $tambah($t);
        $tanpaNo = preg_replace('/\bno(?:mor)?\.?\s*\d+[a-z]?\b/u', ' ', $t);
        $tambah($tanpaNo);
        $sederhana = preg_replace('/\b\d{5}\b/u', ' ', $tanpaNo);
        $sederhana = preg_replace('/\b(?:kota|kabupaten|kab|provinsi|prov|kecamatan|kec|kelurahan|kel)\b\.?/u', ' ', $sederhana);
        $tambah($sederhana);

        $bagian = array_values(array_filter(array_map('trim', explode(',', $sederhana))));
        if (count($bagian) > 3) $tambah(implode(', ', array_slice($bagian, -3)));
        if (count($bagian) > 2) $tambah(implode(', ', array_slice($bagian, -2)));

        return $keluar;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Penilaian & pemilihan kandidat
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Skor kecocokan satu kandidat: +2 per kata alamat yang muncul di teks, plus
     * bobot tingkat wilayah HANYA bila kata alamat benar-benar cocok di kolom itu.
     * (Bukan bobot administratif tanpa syarat — itu yang dulu meloloskan kandidat
     * asing hanya karena bentuknya "kelurahan".)
     */
    public static function skorKandidat(array $kandidat, array $kata): int
    {
        $alamat = is_array($kandidat['address'] ?? null) ? $kandidat['address'] : [];
        $teks = mb_strtolower((string) ($kandidat['display_name'] ?? '') . ' ' . implode(' ', array_map('strval', $alamat)), 'UTF-8');

        $bobot = [
            'house_number' => 8, 'road' => 8, 'neighbourhood' => 7, 'suburb' => 6,
            'village' => 6, 'city_district' => 6, 'postcode' => 4, 'county' => 4,
            'city' => 2, 'town' => 2, 'municipality' => 2, 'state' => 1,
        ];

        $skor = 0;
        foreach ($kata as $w) {
            if ($w !== '' && mb_strpos($teks, $w) !== false) $skor += 2;
        }
        foreach ($bobot as $kol => $b) {
            $nilai = mb_strtolower((string) ($alamat[$kol] ?? ''), 'UTF-8');
            if ($nilai === '') continue;
            foreach ($kata as $w) {
                if (mb_strpos($nilai, $w) !== false) { $skor += $b; break; }
            }
        }
        return $skor;
    }

    /**
     * Pilih kandidat yang masuk akal: skor >= AMBANG_SKOR, lalu (a) kandidat di
     * dalam wilayah layanan diutamakan; (b) kandidat di luar wilayah hanya
     * diterima bila alamat menyebut wilayah lain eksplisit; (c) seri skor ->
     * yang TERDEKAT ke kantor. Tidak pernah mengembalikan kandidat pertama saja.
     */
    public static function pilih(array $daftar, string $alamatAsli): ?array
    {
        if (empty($daftar)) return null;

        $kata         = self::kataKunci($alamatAsli);
        $bolehLuar    = self::menyebutWilayahLuar($alamatAsli);
        $dalam        = [];
        $luar         = [];

        foreach ($daftar as $k) {
            if (!isset($k['lat'], $k['lng'])) continue;
            $skor = self::skorKandidat($k, $kata);
            if ($skor < self::AMBANG_SKOR) continue;            // kecocokan lemah ditolak

            $jarak = self::jarakKeToko($k['lat'], $k['lng']);
            $k['skor']      = $skor;
            $k['jarak_km']  = round($jarak, 1);
            $k['akurasi']   = $skor >= 8 ? 'alamat' : 'perkiraan';
            $k['wilayah_ok'] = self::dalamWilayahLayanan($k['lat'], $k['lng']);

            if ($k['wilayah_ok']) {
                if ($jarak <= self::AMBANG_KM_TANPA_WILAYAH) $dalam[] = $k;
                continue;                                        // di kotak tapi terlalu jauh -> buang
            }
            if ($bolehLuar) $luar[] = $k;                        // wilayah lain disebut eksplisit
        }

        $kumpulan = !empty($dalam) ? $dalam : $luar;
        if (empty($kumpulan)) return null;

        // Terdekat dulu, lalu skor tertinggi sebagai pemecah seri.
        usort($kumpulan, function (array $a, array $b): int {
            if ($a['jarak_km'] !== $b['jarak_km']) return $a['jarak_km'] <=> $b['jarak_km'];
            return $b['skor'] <=> $a['skor'];
        });

        // Hanya kandidat yang skornya "sepadan" (selisih <= TOLERANSI) yang
        // dianggap sama-sama wajar; di antara mereka dipilih yang TERDEKAT.
        // Bukti kenapa perlu: kueri "Bekasi" — poligon "Kab Bekasi" berbobot
        // county (skor 6) menang atas kota "Bekasi" (skor 4) padahal titik kota
        // hanya 13,6 km (pusat kota) sementara poligon kabupaten jatuh 32,7 km;
        // "Bandung" pun begitu (Kab. Bandung 121,8 km vs Kota Bandung 108,8 km).
        $skorTertinggi = $kumpulan[0]['skor'];
        foreach ($kumpulan as $k) {
            if ($k['skor'] > $skorTertinggi) $skorTertinggi = $k['skor'];
        }
        $pilihan = null;
        foreach ($kumpulan as $k) {
            if ($k['skor'] < $skorTertinggi - self::TOLERANSI_SKOR) continue;
            if ($pilihan === null || $k['jarak_km'] < $pilihan['jarak_km']
                || ($k['jarak_km'] === $pilihan['jarak_km'] && $k['skor'] > $pilihan['skor'])) {
                $pilihan = $k;
            }
        }
        if ($pilihan === null) $pilihan = $kumpulan[0];

        $pilihan['luar_wilayah'] = !$pilihan['wilayah_ok'];
        return $pilihan;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Penyedia geocode
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Kandidat mentah dari Nominatim. $biasWilayah=true membatasi preferensi ke
     * kotak Jabodetabek (viewbox + bounded=0); kueri wilayah lain tidak dibatasi.
     */
    public static function nominatimKueri(string $kueri, bool $biasWilayah = true): array
    {
        $param = [
            'q'              => $kueri,
            'format'         => 'json',
            'limit'          => 5,
            'countrycodes'   => 'id',
            'addressdetails' => 1,
        ];
        if ($biasWilayah) {
            $param['viewbox'] = self::AREA_MIN_LNG . ',' . self::AREA_MAX_LAT . ','
                              . self::AREA_MAX_LNG . ',' . self::AREA_MIN_LAT;
            $param['bounded'] = 0;
        }

        $raw = self::httpGet('https://nominatim.openstreetmap.org/search?' . http_build_query($param));
        if ($raw === null) return [];

        $data = json_decode($raw, true);
        if (!is_array($data)) return [];

        $keluar = [];
        foreach ($data as $d) {
            if (!isset($d['lat'], $d['lon'])) continue;
            $keluar[] = [
                'lat'          => (float) $d['lat'],
                'lng'          => (float) $d['lon'],
                'display_name' => $d['display_name'] ?? $kueri,
                'sumber'       => 'nominatim',
                'kueri'        => $kueri,
                'address'      => $d['address'] ?? [],
                'importance'   => $d['importance'] ?? 0,
            ];
        }
        return $keluar;
    }

    /** Kandidat mentah dari Photon (cadangan yang lebih permisif untuk alamat Indonesia). */
    public static function photonKueri(string $kueri): array
    {
        $param = ['q' => $kueri, 'limit' => 5, 'lat' => self::TOKO_LAT, 'lon' => self::TOKO_LNG];
        $raw = self::httpGet('https://photon.komoot.io/api?' . http_build_query($param));
        if ($raw === null) return [];

        $data = json_decode($raw, true);
        $fitur = $data['features'] ?? [];
        if (!is_array($fitur)) return [];

        $keluar = [];
        foreach ($fitur as $f) {
            $c = $f['geometry']['coordinates'] ?? null;
            if (!$c) continue;
            $p = $f['properties'] ?? [];
            $nama = $p['name'] ?? ($p['street'] ?? $kueri);
            if (!empty($p['housenumber'])) $nama .= ' No. ' . $p['housenumber'];
            if (!empty($p['city'])) $nama .= ', ' . $p['city'];
            $keluar[] = [
                'lat'          => (float) $c[1],
                'lng'          => (float) $c[0],
                'display_name' => $nama,
                'sumber'       => 'photon',
                'kueri'        => $kueri,
                'address'      => [
                    'road'          => $p['street'] ?? '',
                    'house_number'  => $p['housenumber'] ?? '',
                    'neighbourhood' => $p['locality'] ?? '',
                    'suburb'        => $p['district'] ?? '',
                    'village'       => $p['village'] ?? '',
                    'city_district' => $p['district'] ?? '',
                    'city'          => $p['city'] ?? '',
                    'county'        => $p['county'] ?? '',
                    'state'         => $p['state'] ?? '',
                    'postcode'      => $p['postcode'] ?? '',
                ],
            ];
        }
        return $keluar;
    }

    /** Satu kandidat terbaik dari Nominatim untuk satu kueri (bentuk seperti BotWA). */
    public static function nominatim(string $kueri, string $alamatAsli = ''): ?array
    {
        $asal = $alamatAsli !== '' ? $alamatAsli : $kueri;
        return self::pilih(self::nominatimKueri($kueri, !self::menyebutWilayahLuar($asal)), $asal);
    }

    /** Satu kandidat terbaik dari Photon untuk satu kueri (bentuk seperti BotWA). */
    public static function photon(string $kueri, string $alamatAsli = ''): ?array
    {
        $asal = $alamatAsli !== '' ? $alamatAsli : $kueri;
        return self::pilih(self::photonKueri($kueri), $asal);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Jalur lengkap: alamat -> koordinat (atau kegagalan yang jelas)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Geocode alamat menjadi koordinat wilayah.
     *
     * @return array{ok:bool, alasan?:string, pesan?:string, lat?:float, lng?:float,
     *               skor?:int, akurasi?:string, sumber?:string, kueri?:string,
     *               luar_wilayah?:bool, jarak_km?:float}
     */
    public static function geocode(string $alamat): array
    {
        $bersih = trim(preg_replace('/\s+/u', ' ', (string) $alamat));
        if (mb_strlen($bersih) < 3) {
            return ['ok' => false, 'alasan' => 'alamat_kosong',
                    'pesan' => 'Alamat kosong atau terlalu pendek.'];
        }

        $bolehLuar = self::menyebutWilayahLuar($bersih);
        $kueri     = self::kandidatKueri($bersih);
        $mentah    = [];
        $dicoba    = 0;

        foreach ($kueri as $q) {
            if ($dicoba >= self::MAKS_KUERI) break;
            $dicoba++;
            foreach (self::nominatimKueri($q, !$bolehLuar) as $c) $mentah[] = $c;
        }

        $pilih = self::pilih($mentah, $bersih);

        // Nominatim belum memberi kandidat wajar -> coba Photon (lebih permisif).
        if ($pilih === null) {
            foreach ($kueri as $q) {
                foreach (self::photonKueri($q) as $c) $mentah[] = $c;
            }
            $pilih = self::pilih($mentah, $bersih);
        }

        if ($pilih === null) {
            $adaKandidat = !empty($mentah);
            $adaSkor    = self::adaKandidatBerskor($mentah, $bersih);
            $alasan     = !$adaKandidat ? 'tidak_ditemukan'
                        : ($adaSkor ? 'luar_wilayah_layanan' : 'tidak_cocok');
            return [
                'ok'     => false,
                'alasan' => $alasan,
                'pesan'  => [
                    'tidak_ditemukan'      => 'Alamat tidak ditemukan pada peta.',
                    'tidak_cocok'          => 'Alamat belum bisa dikenali dengan pasti.',
                    'luar_wilayah_layanan' => 'Alamat yang paling cocok berada di luar wilayah layanan (Jabodetabek).',
                ][$alasan],
            ];
        }

        return [
            'ok'           => true,
            'lat'          => (float) $pilih['lat'],
            'lng'          => (float) $pilih['lng'],
            'skor'         => (int) $pilih['skor'],
            'akurasi'      => (string) $pilih['akurasi'],
            'sumber'       => (string) $pilih['sumber'],
            'kueri'        => (string) ($pilih['kueri'] ?? ''),
            'nama'         => (string) ($pilih['display_name'] ?? ''),
            'luar_wilayah' => (bool) $pilih['luar_wilayah'],
            'jarak_km'     => (float) $pilih['jarak_km'],
        ];
    }

    /** Apakah ada kandidat yang lolos ambang skor (untuk menyebut alasan gagal yang tepat)? */
    private static function adaKandidatBerskor(array $mentah, string $alamatAsli): bool
    {
        $kata = self::kataKunci($alamatAsli);
        foreach ($mentah as $k) {
            if (self::skorKandidat($k, $kata) >= self::AMBANG_SKOR) return true;
        }
        return false;
    }

    // ─────────────────────────────────────────────────────────────────────────

    /** GET sederhana dengan batas waktu; null bila gagal (jangan pernah melempar). */
    private static function httpGet(string $url): ?string
    {
        try {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 6,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_HTTPHEADER     => ['User-Agent: IskomShippingCalc/1.0 (info@istanakomputer.com)'],
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code !== 200 || !is_string($body) || $body === '') return null;
            return $body;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
