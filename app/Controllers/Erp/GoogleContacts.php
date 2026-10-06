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
        return (int)($user['company_id'] ?? 2);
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
}
