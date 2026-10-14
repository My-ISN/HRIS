<?php

namespace App\Libraries;

use Google\Client;
use Google\Service\PeopleService;
use Google\Service\PeopleService\Person;
use Google\Service\PeopleService\Name;
use Google\Service\PeopleService\PhoneNumber;
use Google\Service\PeopleService\Organization;
use Google\Service\PeopleService\Biography;
use Google\Service\Oauth2;
use GuzzleHttp\Client as GuzzleClient;

/**
 * Service Handler untuk Integrasi Google Contacts (Akun Bisnis / WhatsApp Bisnis)
 * Menyimpan data pelanggan yang sudah sewa ke Google Contacts secara otomatis,
 * sehingga tersinkronisasi langsung ke kontak HP WhatsApp Bisnis.
 */
class GoogleContactsService
{
    protected string $clientId;
    protected string $clientSecret;

    public function __construct()
    {
        $this->clientId     = trim((string) env('GOOGLE_OAUTH_CLIENT_ID', ''));
        $this->clientSecret = trim((string) env('GOOGLE_OAUTH_CLIENT_SECRET', ''));
        $this->ensureTableAndColumnsExist();
    }

    /**
     * Memastikan tabel ci_google_business_accounts dan kolom pelacak di ci_rentals sudah ada di database.
     */
    public function ensureTableAndColumnsExist(): void
    {
        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('ci_google_business_accounts')) {
                $db->query("CREATE TABLE IF NOT EXISTS ci_google_business_accounts (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    company_id INT NOT NULL DEFAULT 2,
                    google_email VARCHAR(191) NOT NULL,
                    google_name VARCHAR(191) DEFAULT NULL,
                    google_picture TEXT DEFAULT NULL,
                    access_token TEXT,
                    refresh_token TEXT,
                    token_expires_at INT DEFAULT NULL,
                    auto_save_rentals TINYINT(1) DEFAULT 1,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uq_company (company_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }

            $cols = [
                'google_contact_saved' => "TINYINT(1) DEFAULT 0",
                'google_contact_resource_name' => "VARCHAR(191) DEFAULT NULL",
                'google_contact_saved_at' => "DATETIME DEFAULT NULL"
            ];
            foreach ($cols as $col => $def) {
                if (!$db->fieldExists($col, 'ci_rentals')) {
                    $db->query("ALTER TABLE ci_rentals ADD COLUMN {$col} {$def}");
                }
            }
        } catch (\Throwable $e) {
            log_message('error', '[GoogleContactsService] Schema check error: ' . $e->getMessage());
        }
    }

    /**
     * Pastikan konfigurasi OAuth di .env sudah diset
     */
    public function isConfigured(): bool
    {
        return !empty($this->clientId) && !empty($this->clientSecret);
    }

    /**
     * Dapatkan URL autentikasi Google OAuth 2.0 untuk Google Contacts
     */
    public function getAuthUrl(string $redirectUri, string $state = ''): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('GOOGLE_OAUTH_CLIENT_ID atau GOOGLE_OAUTH_CLIENT_SECRET belum dikonfigurasi di file .env');
        }

        $client = $this->createBaseClient();
        $client->setRedirectUri($redirectUri);
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(true);

        // Scopes untuk People API (Kelola Kontak) & Info Profil Akun Google Bisnis
        $client->addScope('https://www.googleapis.com/auth/contacts');
        $client->addScope('https://www.googleapis.com/auth/userinfo.email');
        $client->addScope('https://www.googleapis.com/auth/userinfo.profile');

        if (!empty($state)) {
            $client->setState($state);
        }

        return $client->createAuthUrl();
    }

    /**
     * Tukar auth code dari Google dengan Access & Refresh Token lalu simpan ke database akun bisnis
     */
    public function authenticateWithCode(string $code, string $redirectUri, int $companyId = 2): array
    {
        $client = $this->createBaseClient();
        $client->setRedirectUri($redirectUri);

        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            return [
                'status'  => false,
                'message' => 'Gagal mendapatkan token: ' . ($token['error_description'] ?? $token['error'])
            ];
        }

        $client->setAccessToken($token);

        // Ambil info profil Google (Email & Nama Akun Bisnis)
        $oauth2 = new Oauth2($client);
        $userInfo = $oauth2->userinfo->get();

        $googleEmail   = $userInfo->getEmail();
        $googleName    = $userInfo->getName();
        $googlePicture = $userInfo->getPicture();

        $accessToken  = json_encode($token);
        $refreshToken = $token['refresh_token'] ?? null;
        $expiresIn    = isset($token['expires_in']) ? (time() + (int)$token['expires_in']) : null;

        $db = \Config\Database::connect();
        $existing = $db->table('ci_google_business_accounts')->where('company_id', $companyId)->get()->getRowArray();

        $saveData = [
            'company_id'        => $companyId,
            'google_email'      => $googleEmail,
            'google_name'       => $googleName,
            'google_picture'    => $googlePicture,
            'access_token'      => $accessToken,
            'token_expires_at'  => $expiresIn,
            'auto_save_rentals' => 1,
            'updated_at'        => date('Y-m-d H:i:s'),
        ];

        if (!empty($refreshToken)) {
            $saveData['refresh_token'] = $refreshToken;
        }

        if ($existing) {
            $db->table('ci_google_business_accounts')->where('company_id', $companyId)->update($saveData);
        } else {
            $saveData['created_at'] = date('Y-m-d H:i:s');
            $db->table('ci_google_business_accounts')->insert($saveData);
        }

        return [
            'status'       => true,
            'google_email' => $googleEmail,
            'google_name'  => $googleName,
            'message'      => "Akun Google Bisnis berhasil terhubung: {$googleEmail}"
        ];
    }

    /**
     * Dapatkan informasi akun bisnis yang sedang terhubung
     */
    public function getAccount(int $companyId = 2): ?array
    {
        $db = \Config\Database::connect();
        $account = $db->table('ci_google_business_accounts')
            ->where('company_id', $companyId)
            ->get()
            ->getRowArray();

        if (!$account) {
            return null;
        }

        $account['is_connected'] = !empty($account['refresh_token']) || !empty($account['access_token']);
        return $account;
    }

    /**
     * Putuskan koneksi akun Google Bisnis
     */
    public function disconnect(int $companyId = 2): bool
    {
        $db = \Config\Database::connect();
        return (bool) $db->table('ci_google_business_accounts')
            ->where('company_id', $companyId)
            ->delete();
    }

    /**
     * Dapatkan Google Client yang valid untuk akun bisnis (auto refresh jika expired)
     */
    public function getClient(int $companyId = 2): ?Client
    {
        $db = \Config\Database::connect();
        $account = $db->table('ci_google_business_accounts')->where('company_id', $companyId)->get()->getRowArray();

        // Kalau baris perusahaan ini tidak ada / tidak punya token, pakai sambungan TERBARU
        // yang tersimpan di perusahaan lain. Kejadian nyata 13-14 Okt 2026: sambungan Google
        // Owner (akun SUPER ADMIN ber-company_id 0) tersimpan di baris company_id=0,
        // sementara sinkron kontak harian membaca company_id=2 -> semua kontak gagal
        // "belum terhubung". Dengan cadangan ini sinkron tetap jalan walau barisnya nyasar.
        if (!$account || empty($account['access_token'])) {
            $cadangan = $db->table('ci_google_business_accounts')
                ->where('access_token IS NOT NULL')
                ->orderBy('updated_at', 'DESC')
                ->get()->getRowArray();
            if (!empty($cadangan['access_token'])) {
                log_message('warning', '[Google Contacts] Token perusahaan ' . $companyId
                    . ' kosong/kadaluwarsa; memakai sambungan terbaru dari perusahaan '
                    . ($cadangan['company_id'] ?? '?'));
                $account = $cadangan;
            }
        }

        if (!$account || empty($account['access_token'])) {
            return null;
        }

        $token = json_decode($account['access_token'], true);
        if (!is_array($token)) {
            return null;
        }

        $client = $this->createBaseClient();
        $client->setAccessType('offline');
        $client->setAccessToken($token);

        // Jika token sudah kedaluwarsa dan memiliki refresh token, refresh secara otomatis
        if ($client->isAccessTokenExpired()) {
            $refreshToken = $account['refresh_token'] ?? ($token['refresh_token'] ?? null);
            if (!empty($refreshToken)) {
                try {
                    $newToken = $client->fetchAccessTokenWithRefreshToken($refreshToken);
                    if (!isset($newToken['error'])) {
                        $client->setAccessToken($newToken);
                        $db->table('ci_google_business_accounts')->where('company_id', $companyId)->update([
                            'access_token'     => json_encode($newToken),
                            'token_expires_at' => time() + (int)($newToken['expires_in'] ?? 3600),
                            'updated_at'       => date('Y-m-d H:i:s'),
                        ]);
                    } else {
                        log_message('error', '[Google Contacts] Gagal refresh token: ' . json_encode($newToken));
                        return null;
                    }
                } catch (\Throwable $e) {
                    log_message('error', '[Google Contacts Refresh Exception] ' . $e->getMessage());
                    return null;
                }
            } else {
                return null;
            }
        }

        return $client;
    }

    /**
     * Simpan / Perbarui kontak pelanggan sewa ke Google Contacts Akun Bisnis
     */
    public function saveRentalContact(int $rentalId, int $companyId = 2): array
    {
        $db = \Config\Database::connect();
        $rental = $db->table('ci_rentals')->where('rental_id', $rentalId)->get()->getRowArray();

        if (!$rental) {
            return ['status' => false, 'message' => "Data sewa #{$rentalId} tidak ditemukan."];
        }

        $client = $this->getClient($companyId);
        if (!$client) {
            return [
                'status'  => false,
                'message' => 'Akun Google Bisnis belum terhubung atau sesi telah kedaluwarsa. Silakan hubungkan akun Google di menu Integrasi.'
            ];
        }

        $peopleService = new PeopleService($client);

        // 1. Tentukan nama pelanggan & nama kontak
        $isPerusahaan = ($rental['jenis_sewa'] ?? '') === 'perusahaan';

        // Nama kontak memakai nama penyewa APA ADANYA.
        // [DIPERBAIKI 13 Okt 2026 - permintaan Owner] Dulu nama ditempeli penanda '[IK] '
        // sehingga di buku telepon Owner muncul "[IK] Budi". Penanda itu TIDAK dipakai untuk
        // mengenali kontak lama: kontak lama dilacak lewat kolom
        // ci_rentals.google_contact_resource_name (plus nomor telepon), bukan lewat nama.
        // Jadi penanda aman dihapus. namaKontakUntukPenyewa() juga menjaring kalau nama
        // penyewa sendiri sudah terlanjur mengandung penanda (mis. data lama).
        $contactDisplayName = self::namaKontakUntukPenyewa($rental, $rentalId);

        // 2. Format Nomor Telepon
        $phoneNumbers = [];
        $rawWa = preg_replace('/\D/', '', (string)($rental['whatsapp'] ?? ''));
        if (!empty($rawWa)) {
            if (substr($rawWa, 0, 1) === '0') {
                $rawWa = '62' . substr($rawWa, 1);
            }
            $formattedWa = '+' . $rawWa;
            
            $phoneObj = new PhoneNumber();
            $phoneObj->setValue($formattedWa);
            $phoneObj->setType('work');
            $phoneNumbers[] = $phoneObj;
        }

        // Kontak darurat jika ada
        $rawEmergency = preg_replace('/\D/', '', (string)($rental['emergency_contact_number'] ?? ''));
        if (!empty($rawEmergency) && $rawEmergency !== $rawWa) {
            if (substr($rawEmergency, 0, 1) === '0') {
                $rawEmergency = '62' . substr($rawEmergency, 1);
            }
            $formattedEmerg = '+' . $rawEmergency;

            $emergObj = new PhoneNumber();
            $emergObj->setValue($formattedEmerg);
            $emergObj->setType('other');
            $phoneNumbers[] = $emergObj;
        }

        if (empty($phoneNumbers)) {
            return ['status' => false, 'message' => 'Nomor WhatsApp atau telepon pelanggan tidak valid.'];
        }

        // 3. Organisasi / Kategori
        $org = new Organization();
        $org->setName('Istana Komputer');
        $org->setTitle($isPerusahaan ? 'Penyewa Perusahaan' : 'Penyewa Laptop Pribadi');

        // 4. Catatan (Biography / Notes)
        $notes = [];
        if (!empty($rental['invoice_number'])) {
            $notes[] = "No. Invoice: " . $rental['invoice_number'];
        }
        if (!empty($rental['lama_sewa'])) {
            $notes[] = "Durasi Sewa: " . $rental['lama_sewa'];
        }
        if (!empty($rental['tanggal_sewa']) || !empty($rental['invoice_date'])) {
            // PENTING: kolom "tanggal_sewa" TIDAK ada di tabel ci_rentals (kolom itu milik tabel
            // data_penyewa_perusahaan). Menulis $rental['tanggal_sewa'] tanpa ?? memicu PHP warning
            // "Undefined array key" yang oleh CI4 diubah menjadi ErrorException, sehingga seluruh
            // proses simpan kontak (auto-save) gagal sebelum memanggil Google API.
            $mulaiSewa = $rental['tanggal_sewa'] ?? $rental['invoice_date'];
            $notes[] = "Mulai Sewa: " . $mulaiSewa;
        }
        if (!empty($rental['alamat_pengiriman'])) {
            $notes[] = "Alamat: " . $rental['alamat_pengiriman'];
        }
        $notes[] = "Disimpan otomatis via HRIS ERP Istana Komputer";

        $bio = new Biography();
        $bio->setValue(implode("\n", $notes));
        $bio->setContentType('TEXT_PLAIN');

        // 5. Susun Objek Person
        $person = new Person();
        
        $nameObj = new Name();
        $nameObj->setDisplayName($contactDisplayName);
        $nameObj->setGivenName($contactDisplayName);
        $person->setNames([$nameObj]);
        $person->setPhoneNumbers($phoneNumbers);
        $person->setOrganizations([$org]);
        $person->setBiographies([$bio]);

        try {
            $existingResource = $rental['google_contact_resource_name'] ?? null;
            $savedPerson = null;

            if (!empty($existingResource)) {
                // Update kontak yang sudah ada
                try {
                    $currentContact = $peopleService->people->get($existingResource, ['personFields' => 'names,phoneNumbers,organizations,biographies']);
                    $person->setEtag($currentContact->getEtag());
                    $savedPerson = $peopleService->people->updateContact($existingResource, $person, [
                        'updatePersonFields' => 'names,phoneNumbers,organizations,biographies'
                    ]);
                } catch (\Throwable $updateErr) {
                    // Jika kontak lama sudah dihapus di Google, buat baru
                    $savedPerson = $peopleService->people->createContact($person);
                }
            } else {
                // Buat kontak baru di Google Contacts
                $savedPerson = $peopleService->people->createContact($person);
            }

            $resourceName = $savedPerson->getResourceName();

            // 6. Update status di ci_rentals
            $db->table('ci_rentals')->where('rental_id', $rentalId)->update([
                'google_contact_saved'         => 1,
                'google_contact_resource_name' => $resourceName,
                'google_contact_saved_at'      => date('Y-m-d H:i:s'),
            ]);

            return [
                'status'        => true,
                'message'       => "Kontak {$contactDisplayName} berhasil disimpan ke akun Google Bisnis!",
                'resource_name' => $resourceName,
                'contact_name'  => $contactDisplayName,
                'phone'         => $formattedWa ?? '',
            ];
        } catch (\Throwable $e) {
            log_message('error', '[Google Contacts Save Error] ' . $e->getMessage());
            return [
                'status'  => false,
                'message' => 'Gagal menyimpan kontak ke Google: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Batch sinkronisasi kontak untuk penyewa yang belum tersimpan
     *
     * [DIPERBAIKI] Sebelumnya dipanggil dengan limit besar (mis. 50) dan diproses synchronous
     * dalam 1 request -> mudah kena max_execution_time / timeout proxy sebelum selesai, yang
     * di frontend muncul sebagai "Koneksi terputus saat sinkronisasi". Sekarang:
     * - limit di-clamp di server (maks 20) berapa pun yang dikirim client, supaya 1 request tetap ringan.
     * - set_time_limit dinaikkan sementara khusus proses ini sebagai jaring pengaman tambahan.
     * - ikut mengembalikan sisa kontak yang masih pending ('remaining'), dipakai frontend untuk
     *   looping batch kecil-kecil otomatis sampai habis, bukan 1 kali panggilan besar.
     */
    public function batchSyncPendingRentals(int $companyId = 2, int $limit = 15): array
    {
        // Jaring pengaman tambahan: proses Google API per-kontak bisa makan waktu,
        // naikkan batas eksekusi khusus untuk aksi ini (kalau hosting mengizinkan override).
        @set_time_limit(120);

        // Jangan percaya begitu saja angka limit dari client - batasi maksimal 20 per batch.
        $limit = max(1, min($limit, 20));

        $db = \Config\Database::connect();

        $pendingQuery = function () use ($db) {
            return $db->table('ci_rentals')
                ->where('google_contact_saved', 0)
                ->where("whatsapp IS NOT NULL AND whatsapp != ''");
        };

        $rentals = $pendingQuery()
            ->select('rental_id, nama_pribadi, nama_perusahaan, whatsapp')
            ->orderBy('rental_id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $successCount = 0;
        $failCount    = 0;
        $details      = [];

        foreach ($rentals as $r) {
            $res = $this->saveRentalContact((int)$r['rental_id'], $companyId);
            if ($res['status']) {
                $successCount++;
                $details[] = "[OK] #{$r['rental_id']} {$res['contact_name']}";
            } else {
                $failCount++;
                $details[] = "[FAIL] #{$r['rental_id']} " . $res['message'];
            }
        }

        // Sisa yang masih pending setelah batch ini (dipakai frontend untuk tahu apakah perlu lanjut batch berikutnya)
        $remaining = (int) $pendingQuery()->countAllResults();

        return [
            'status'        => true,
            'total_queued'  => count($rentals),
            'success_count' => $successCount,
            'fail_count'    => $failCount,
            'remaining'     => $remaining,
            'details'       => $details,
            'message'       => "Batch selesai: {$successCount} berhasil, {$failCount} gagal. Sisa pending: {$remaining}."
        ];
    }

    /**
     * Inisialisasi Google Client dasar dengan SSL verification aman
     */
    protected function createBaseClient(): Client
    {
        $client = new Client();
        $client->setClientId($this->clientId);
        $client->setClientSecret($this->clientSecret);

        // Pastikan SSL verification tidak memblokir di local Windows
        $guzzle = new GuzzleClient([
            'verify'  => false,
            'timeout' => 30,
        ]);
        $client->setHttpClient($guzzle);

        return $client;
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  Penanda lama '[IK]' + sinkron otomatis harian
    //  (permintaan Owner, 13 Okt 2026)
    // ══════════════════════════════════════════════════════════════════════════

    /** Penanda yang dulu ditempel di depan nama kontak Google. */
    public const PENANDA_LAMA = '[IK]';

    /**
     * Buang penanda lama '[IK]' dari nama kontak (dengan/tanpa spasi, apa pun
     * huruf besar-kecilnya) lalu rapikan spasi ganda. Nama tanpa penanda
     * dikembalikan apa adanya.
     *
     * Fungsi murni: tidak menyentuh database maupun Google, sehingga bisa diuji
     * terpisah dan dipakai bersama oleh penyimpanan kontak, CLI pembersih, dan uji.
     */
    public static function tanpaPenandaIK(string $nama): string
    {
        $nama = self::rapikanSpasi($nama);
        $nama = preg_replace('/^\[\s*ik\s*\]\s*/iu', '', $nama);

        return self::rapikanSpasi((string) $nama);
    }

    /** Rapikan spasi ganda / spasi di ujung nama. */
    private static function rapikanSpasi(string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }

    /** Apakah nama ini masih memakai penanda lama? Dipakai CLI pembersih. */
    public static function memakaiPenandaIK(string $nama): bool
    {
        return (bool) preg_match('/^\[\s*ik\s*\]/iu', trim($nama));
    }

    /**
     * Nama kontak untuk satu penyewa: nama penyewa apa adanya, tanpa penanda.
     * Dipakai saveRentalContact() dan uji.
     */
    public static function namaKontakUntukPenyewa(array $rental, int $rentalId): string
    {
        $isPerusahaan = ($rental['jenis_sewa'] ?? '') === 'perusahaan';
        $nama = trim((string) ($isPerusahaan
            ? (($rental['nama_perusahaan'] ?? '') ?: ($rental['nama_pribadi'] ?? ''))
            : ($rental['nama_pribadi'] ?? '')));

        if ($nama === '') {
            $nama = 'Penyewa #' . $rentalId;
        }

        return self::tanpaPenandaIK($nama);
    }

    /**
     * Rencana perbaikan kontak yang SUDAH tersimpan dengan penanda lama.
     * Fungsi murni (tanpa jaringan) supaya bisa diuji: masuk daftar kontak,
     * keluar ringkasan jumlah + daftar perubahan nama.
     *
     * @param array $kontak [['resource_name' => ..., 'nama' => ..., 'etag' => ...], ...]
     */
    public static function rencanaPerbaikanPenanda(array $kontak, int $batasContoh = 20): array
    {
        $perubahan   = [];
        $sudahBersih = 0;
        $tanpaNama   = 0;

        foreach ($kontak as $k) {
            $namaLama = self::rapikanSpasi((string) ($k['nama'] ?? ''));
            if ($namaLama === '') {
                $tanpaNama++;
                continue;
            }
            if (!self::memakaiPenandaIK($namaLama)) {
                $sudahBersih++;
                continue;
            }
            $namaBaru = self::tanpaPenandaIK($namaLama);
            if ($namaBaru === '') {
                $tanpaNama++;
                continue;
            }
            $perubahan[] = [
                'resource_name' => (string) ($k['resource_name'] ?? ''),
                'etag'          => (string) ($k['etag'] ?? ''),
                'nama_lama'     => $namaLama,
                'nama_baru'     => $namaBaru,
            ];
        }

        return [
            'total_diperiksa'    => count($kontak),
            'total_diubah'       => count($perubahan),
            'total_sudah_bersih' => $sudahBersih,
            'total_tanpa_nama'   => $tanpaNama,
            'contoh'             => array_slice($perubahan, 0, max(0, $batasContoh)),
            'perubahan'          => $perubahan,
        ];
    }

    /**
     * Ambil daftar kontak (nama + etag) dari akun Google Bisnis yang terhubung.
     */
    public function ambilDaftarKontak(int $companyId = 2, int $maks = 3000): array
    {
        try {
            $client = $this->getClient($companyId);
        } catch (\Throwable $e) {
            // Database tidak terjangkau / tabel belum siap: beri pesan jelas,
            // jangan sampai cron atau CLI berhenti dengan halaman error.
            return [
                'status'  => false,
                'kontak'  => [],
                'message' => 'Gagal membaca akun Google dari database: ' . $e->getMessage(),
            ];
        }

        if (!$client) {
            return [
                'status'  => false,
                'kontak'  => [],
                'message' => 'Akun Google Bisnis belum terhubung atau sesi Google sudah kedaluwarsa.',
            ];
        }

        $peopleService = new PeopleService($client);
        $kontak        = [];
        $pageToken     = null;

        try {
            do {
                $params = ['personFields' => 'names,phoneNumbers', 'pageSize' => 200];
                if (!empty($pageToken)) {
                    $params['pageToken'] = $pageToken;
                }

                $balasan = $peopleService->people_connections->listPeopleConnections('people/me', $params);

                foreach ((array) $balasan->getConnections() as $p) {
                    $names = (array) $p->getNames();
                    $nama  = '';
                    if (!empty($names)) {
                        $nama = trim((string) ($names[0]->getDisplayName() ?: $names[0]->getGivenName() ?: ''));
                    }
                    $kontak[] = [
                        'resource_name' => (string) $p->getResourceName(),
                        'etag'          => (string) $p->getEtag(),
                        'nama'          => $nama,
                    ];
                    if (count($kontak) >= $maks) {
                        break 2;
                    }
                }

                $pageToken = $balasan->getNextPageToken();
            } while (!empty($pageToken));
        } catch (\Throwable $e) {
            return [
                'status'  => false,
                'kontak'  => $kontak,
                'message' => 'Gagal membaca kontak Google: ' . $e->getMessage(),
            ];
        }

        return [
            'status'  => true,
            'kontak'  => $kontak,
            'message' => count($kontak) . ' kontak terbaca dari akun Google Bisnis.',
        ];
    }

    /**
     * Rapikan kontak yang sudah tersimpan dengan penanda '[IK]'.
     *
     * $dryRun = true (bawaan / mode uji) => hanya menghitung, TIDAK menulis apa pun
     * ke Google. Tulis ke Google hanya kalau $dryRun = false.
     */
    public function perbaikiPenandaKontak(int $companyId = 2, bool $dryRun = true, int $batasContoh = 20, int $maksUbah = 500): array
    {
        $hasilAmbil = $this->ambilDaftarKontak($companyId);
        $rencana    = self::rencanaPerbaikanPenanda($hasilAmbil['kontak'], $batasContoh);

        $laporan = [
            'status'             => $hasilAmbil['status'],
            'dry_run'            => $dryRun,
            'total_diperiksa'    => $rencana['total_diperiksa'],
            'total_diubah'       => $rencana['total_diubah'],
            'total_sudah_bersih' => $rencana['total_sudah_bersih'],
            'total_tanpa_nama'   => $rencana['total_tanpa_nama'],
            'contoh'             => $rencana['contoh'],
            'berhasil'           => 0,
            'gagal'              => 0,
            'pesan_gagal'        => [],
            'message'            => (string) ($hasilAmbil['message'] ?? ''),
        ];

        if (!$hasilAmbil['status']) {
            return $laporan;
        }

        if ($dryRun) {
            $laporan['message'] = 'Mode uji (dry-run): ' . $rencana['total_diubah']
                . ' kontak AKAN dirapikan, tidak ada yang ditulis ke Google.';
            return $laporan;
        }

        $client = $this->getClient($companyId);
        if (!$client) {
            $laporan['status']  = false;
            $laporan['message'] = 'Akun Google Bisnis belum terhubung.';
            return $laporan;
        }

        $peopleService = new PeopleService($client);
        @set_time_limit(600);

        foreach (array_slice($rencana['perubahan'], 0, max(1, $maksUbah)) as $ubah) {
            try {
                $nameObj = new Name();
                $nameObj->setDisplayName($ubah['nama_baru']);
                $nameObj->setGivenName($ubah['nama_baru']);

                $person = new Person();
                if ($ubah['etag'] !== '') {
                    $person->setEtag($ubah['etag']);
                }
                $person->setNames([$nameObj]);

                $peopleService->people->updateContact($ubah['resource_name'], $person, [
                    'updatePersonFields' => 'names',
                ]);
                $laporan['berhasil']++;
            } catch (\Throwable $e) {
                $laporan['gagal']++;
                $laporan['pesan_gagal'][] = $ubah['resource_name'] . ': ' . $e->getMessage();
            }
        }

        $laporan['message'] = 'Pembersihan penanda: ' . $laporan['berhasil'] . ' kontak dirapikan, '
            . $laporan['gagal'] . ' gagal dari ' . $laporan['total_diubah'] . ' yang perlu dirapikan.';

        return $laporan;
    }

    /**
     * Setelan otomatis: sinkronkan SEMUA penyewa yang belum tersimpan, satu kali jalan.
     *
     * Dipakai cron harian 00:00 WIB (jalur CLI maupun endpoint bertoken) supaya
     * penyimpanan kontak tidak lagi bergantung pada tombol manual di layar.
     * Batch kecil (bawaan 20) supaya satu putaran tetap ringan, diulang sampai habis
     * atau sampai batas $maksPerJalan tercapai.
     */
    public function syncSemuaPending(int $companyId = 2, int $maksPerJalan = 200, int $perBatch = 20): array
    {
        @set_time_limit(600);

        $total   = 0;
        $sukses  = 0;
        $gagal   = 0;
        $detail  = [];
        $putaran = 0;

        while ($total < max(1, $maksPerJalan)) {
            $putaran++;
            $kuota = min(max(1, $perBatch), max(1, $maksPerJalan) - $total);
            $hasil = $this->batchSyncPendingRentals($companyId, $kuota);

            $diproses = (int) ($hasil['total_queued'] ?? 0);
            $sukses  += (int) ($hasil['success_count'] ?? 0);
            $gagal   += (int) ($hasil['fail_count'] ?? 0);
            $total   += $diproses;

            foreach ((array) ($hasil['details'] ?? []) as $d) {
                $detail[] = $d;
            }

            if ($diproses === 0 || (int) ($hasil['remaining'] ?? 0) === 0) {
                break;
            }
        }

        return [
            'status'         => true,
            'total_diproses' => $total,
            'success_count'  => $sukses,
            'fail_count'     => $gagal,
            'putaran'        => $putaran,
            'details'        => $detail,
            'message'        => 'Sinkron kontak selesai: ' . $sukses . ' tersimpan, ' . $gagal
                . ' gagal, dari ' . $total . ' penyewa yang diproses (' . $putaran . ' putaran).',
        ];
    }
}
