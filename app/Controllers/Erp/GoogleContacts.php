<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Libraries\GoogleContactsService;
use App\Models\UsersModel;

class GoogleContacts extends BaseController
{
    protected GoogleContactsService $contactsService;

    public function __construct()
    {
        $this->contactsService = new GoogleContactsService();
    }

    /**
     * Helper cek user login
     */
    protected function _getUser()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return null;
        }
        $usession = $session->get('sup_username');
        $usersModel = new UsersModel();
        return $usersModel->where('user_id', $usession['sup_user_id'])->first();
    }

    /**
     * Dapatkan Company ID aktif
     */
    protected function _getCompanyId(): int
    {
        $user = $this->_getUser();
        if (!$user) return 2;
        // Owner (akun SUPER ADMIN, user_id 2) punya company_id = 0. Dulu nilai 0 dipakai
        // apa adanya, sehingga sambungan Google tersimpan di baris company_id=0 sementara
        // sinkron kontak harian membaca company_id=2 -> kontak tidak pernah tersimpan
        // (kejadian 13-14 Okt 2026). Sekarang 0/kosong selalu dibulatkan ke perusahaan utama.
        $companyId = (int)($user['company_id'] ?? 0);
        return $companyId > 0 ? $companyId : 2;
    }

    /**
     * Status koneksi Google Contacts & statistik sinkronisasi
     */
    public function status()
    {
        $user = $this->_getUser();
        if (!$user) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $companyId = $this->_getCompanyId();
        $account   = $this->contactsService->getAccount($companyId);

        $db = \Config\Database::connect();
        $totalRentals = $db->table('ci_rentals')->where("whatsapp IS NOT NULL AND whatsapp != ''")->countAllResults();
        $savedRentals = $db->table('ci_rentals')->where('google_contact_saved', 1)->countAllResults();
        $pendingRentals = max(0, $totalRentals - $savedRentals);

        return $this->response->setJSON([
            'status'          => true,
            'is_configured'   => $this->contactsService->isConfigured(),
            'is_connected'    => !empty($account['is_connected']),
            'google_email'    => $account['google_email'] ?? null,
            'google_name'     => $account['google_name'] ?? null,
            'google_picture'  => $account['google_picture'] ?? null,
            'auto_save'       => !empty($account['auto_save_rentals']),
            'stats'           => [
                'total'   => $totalRentals,
                'saved'   => $savedRentals,
                'pending' => $pendingRentals,
            ]
        ]);
    }

    /**
     * Redirect ke halaman Google OAuth Consent
     */
    public function connect()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        if (!$this->contactsService->isConfigured()) {
            return redirect()->back()->with('error', 'GOOGLE_OAUTH_CLIENT_ID atau SECRET belum dikonfigurasi di file .env.');
        }

        $redirectUri = site_url('erp/google-contacts/callback');
        $state = bin2hex(random_bytes(16));
        $session->set('google_contacts_oauth_state', $state);

        $authUrl = $this->contactsService->getAuthUrl($redirectUri, $state);
        return redirect()->to($authUrl);
    }

    /**
     * Callback dari Google OAuth
     */
    public function callback()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $code  = $this->request->getGet('code');
        $error = $this->request->getGet('error');

        if (!empty($error)) {
            return redirect()->to(site_url('erp/rentals-list'))->with('error', 'Otorisasi Google dibatalkan: ' . esc($error));
        }

        if (empty($code)) {
            return redirect()->to(site_url('erp/rentals-list'))->with('error', 'Kode otorisasi Google tidak ditemukan.');
        }

        $redirectUri = site_url('erp/google-contacts/callback');
        $companyId   = $this->_getCompanyId();
        $res         = $this->contactsService->authenticateWithCode($code, $redirectUri, $companyId);

        if (!$res['status']) {
            return redirect()->to(site_url('erp/rentals-list'))->with('error', $res['message']);
        }

        return redirect()->to(site_url('erp/rentals-list'))->with('message', 'Akun Google Bisnis (' . esc($res['google_email']) . ') berhasil dihubungkan! Nomor sewa otomatis tersimpan ke buku telepon / WhatsApp Bisnis.');
    }

    /**
     * Putuskan sambungan akun Google Bisnis
     */
    public function disconnect()
    {
        $user = $this->_getUser();
        if (!$user) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $companyId = $this->_getCompanyId();
        $this->contactsService->disconnect($companyId);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Akun Google Bisnis berhasil diputuskan.'
        ]);
    }

    /**
     * Simpan 1 kontak sewa spesifik ke Google Contacts
     */
    public function save_contact($rentalId)
    {
        $user = $this->_getUser();
        if (!$user) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $companyId = $this->_getCompanyId();
        $res = $this->contactsService->saveRentalContact((int)$rentalId, $companyId);

        return $this->response->setJSON($res);
    }

    /**
     * Sinkronisasi massal seluruh penyewa yang belum tersimpan
     */
    public function sync_all()
    {
        $user = $this->_getUser();
        if (!$user) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $companyId = $this->_getCompanyId();
        // [DIPERBAIKI] Default & batas atas diturunkan (dari 50) supaya 1 request tidak memproses
        // terlalu banyak kontak sekaligus dan kena timeout server. Nilai aktual tetap di-clamp lagi
        // di GoogleContactsService::batchSyncPendingRentals() agar aman walau client kirim angka besar.
        $limit     = (int)($this->request->getPost('limit') ?? 15);
        $res       = $this->contactsService->batchSyncPendingRentals($companyId, $limit);

        return $this->response->setJSON($res);
    }

    /**
     * Sinkronisasi kontak otomatis dari cron (TANPA sesi login) — dipakai cron
     * sistem VPS tiap 00:00 WIB supaya tidak lagi bergantung pada tombol manual.
     *
     * URL   : /erp/google-contacts/cron-sync?max=200
     * Token : parameter ?token=... atau header X-Cron-Token. Nilainya diambil dari
     *         setelan gateway ci_agent_settings.api_token (sama dengan token yang
     *         dipakai jembatan dashboard), cadangan dari .env server
     *         (ISKOM_AGENT_API_TOKEN / ISKOM_HRIS_TOKEN). Token tidak pernah
     *         ditampilkan ke layar.
     * Kalau token belum dikonfigurasi, permintaan ditolak (fail-closed) —
     * endpoint ini tidak pernah berjalan tanpa kunci.
     *
     * Parameter tambahan (opsional):
     *   max=200        batas jumlah penyewa diproses sekali jalan (maks 1000)
     *   mode=sync      (bawaan) simpan kontak penyewa yang belum tersimpan
     *   mode=bersihkan rapikan kontak lama yang masih ber-penanda [IK];
     *                  tambahkan apply=1 untuk benar-benar menulis ke Google
     *                  (tanpa apply=1 selalu mode uji / dry-run)
     */
    public function cron_sync()
    {
        $token    = trim((string)($this->request->getGet('token') ?: $this->request->getHeaderLine('X-Cron-Token')));
        $expected = $this->_tokenCron();

        if ($expected === '') {
            log_message('error', '[GoogleContacts] cron-sync dipanggil, tetapi token cron belum dikonfigurasi di server.');
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Token cron belum dikonfigurasi di server; permintaan ditolak.',
            ])->setStatusCode(503);
        }

        if ($token === '' || !hash_equals($expected, $token)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Token cron tidak valid.',
            ])->setStatusCode(403);
        }

        $companyId = (int)($this->request->getGet('company_id') ?: 2);
        $maks      = max(1, min((int)($this->request->getGet('max') ?: 200), 1000));
        $mode      = strtolower(trim((string)($this->request->getGet('mode') ?: 'sync')));

        if ($mode === 'bersihkan') {
            $dryRun  = ((string)$this->request->getGet('apply') !== '1');
            $laporan = $this->contactsService->perbaikiPenandaKontak($companyId, $dryRun);
            log_message('info', '[GoogleContacts] cron-sync bersihkan: ' . ($laporan['message'] ?? ''));
            return $this->response->setJSON($laporan);
        }

        try {
            $hasil = $this->contactsService->syncSemuaPending($companyId, $maks);
        } catch (\Throwable $e) {
            // Database/Google bermasalah: laporkan sebagai JSON yang terbaca di log cron,
            // bukan halaman error 500 yang tidak berguna untuk cron.
            log_message('error', '[GoogleContacts] cron-sync gagal: ' . $e->getMessage());
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Sinkron kontak gagal: ' . $e->getMessage(),
            ]);
        }

        log_message('info', '[GoogleContacts] cron-sync: ' . ($hasil['message'] ?? ''));
        return $this->response->setJSON($hasil);
    }

    /**
     * Token rahasia untuk cron sinkron kontak.
     * Sumber pertama: setelan ci_agent_settings.api_token (dipakai juga oleh
     * jembatan dashboard), cadangan: .env server. Tidak pernah dicetak ke tampilan.
     */
    protected function _tokenCron(): string
    {
        try {
            $db  = \Config\Database::connect();
            $row = $db->query("SELECT setting_value FROM ci_agent_settings WHERE setting_key = 'api_token' LIMIT 1")->getRowArray();
            if (!empty($row['setting_value'])) {
                return trim((string)$row['setting_value']);
            }
        } catch (\Throwable $e) {
            log_message('error', '[GoogleContacts] gagal membaca token cron: ' . $e->getMessage());
        }

        foreach (['GOOGLE_CONTACTS_CRON_TOKEN', 'ISKOM_AGENT_API_TOKEN', 'ISKOM_HRIS_TOKEN'] as $kunci) {
            // env() membaca $_ENV/$_SERVER (nilai .env CI4) dan getenv() sebagai cadangan.
            $nilai = trim((string) (env($kunci) ?? (getenv($kunci) ?: '')));
            if ($nilai !== '') {
                return $nilai;
            }
        }

        return '';
    }
}
