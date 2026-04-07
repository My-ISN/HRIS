<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;

class Intercom extends BaseController
{
    private function _ensureTable()
    {
        $db = \Config\Database::connect();
        $db->query("CREATE TABLE IF NOT EXISTS `intercom_messages` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `company_id` INT(11) NOT NULL,
            `sender_id` INT(11) NOT NULL,
            `message` TEXT NOT NULL,
            `is_played` TINYINT(1) NOT NULL DEFAULT 0,
            `claim_token` VARCHAR(32) DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_company_played` (`company_id`, `is_played`),
            INDEX `idx_claim_token` (`claim_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function _getCompanyId()
    {
        $usession   = session()->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        return ($user_info['user_type'] === 'staff')
            ? $user_info['company_id']
            : $usession['sup_user_id'];
    }

    // ── Halaman Kirim Pesan (masuk di HRIS) ──
    public function index()
    {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data = [
            'title'       => 'Intercom Rumah | ' . $xin_system['application_name'],
            'breadcrumbs' => 'Intercom Rumah',
            'path_url'    => 'intercom',
        ];
        $data['subview'] = view('erp/intercom/send_message', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ── API: Kirim pesan baru ──
    public function send()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }

        $message = trim($this->request->getPost('message', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        if (empty($message)) {
            return $this->response->setJSON(['success' => false, 'error' => 'Pesan tidak boleh kosong']);
        }

        $this->_ensureTable();
        $db = \Config\Database::connect();
        $db->query(
            "INSERT INTO intercom_messages (company_id, sender_id, message) VALUES (?, ?, ?)",
            [$this->_getCompanyId(), $usession['sup_user_id'], $message]
        );

        return $this->response->setJSON(['success' => true, 'message' => 'Pesan berhasil dikirim']);
    }

    // ── API: Ambil pesan yang belum diputar (untuk listener) ──
    public function fetch_unplayed()
    {
        $this->_ensureTable();
        $db = \Config\Database::connect();

        // Ambil company_id dari query param (listener tidak login)
        $company_id = (int) $this->request->getGet('company_id');
        if ($company_id <= 0) {
            return $this->response->setJSON(['messages' => []]);
        }

        // Atomic: UPDATE dulu pakai timestamp unik sebagai klaim,
        // baru SELECT hanya baris yang berhasil diklaim oleh request ini.
        // Ini mencegah race condition jika ada 2 tab listener terbuka bersamaan.
        $claim_token = uniqid('l_', true);

        $db->query(
            "UPDATE intercom_messages 
             SET is_played = 1, claim_token = ?
             WHERE company_id = ? AND is_played = 0
             ORDER BY id ASC LIMIT 10",
            [$claim_token, $company_id]
        );

        $affected = $db->affectedRows();

        if ($affected === 0) {
            return $this->response->setJSON(['messages' => []]);
        }

        $rows = $db->query(
            "SELECT id, message, created_at FROM intercom_messages 
             WHERE claim_token = ?
             ORDER BY id ASC",
            [$claim_token]
        )->getResultArray();

        return $this->response->setJSON(['messages' => $rows]);
    }

    // ── API: Riwayat pesan (untuk halaman pengirim) ──
    public function history()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }

        $this->_ensureTable();
        $db = \Config\Database::connect();

        $rows = $db->query(
            "SELECT im.id, im.message, im.is_played, im.created_at,
                    CONCAT(u.first_name, ' ', IFNULL(u.last_name,'')) AS sender_name
             FROM intercom_messages im
             LEFT JOIN users u ON u.user_id = im.sender_id
             WHERE im.company_id = ?
             ORDER BY im.id DESC LIMIT 30",
            [$this->_getCompanyId()]
        )->getResultArray();

        return $this->response->setJSON(['data' => $rows]);
    }

    // ── Halaman Listener (standalone, tanpa login) ──
    public function listener()
    {
        // Halaman standalone HTML — tidak pakai layout HRIS
        return view('erp/intercom/listener');
    }

    // ── API: Hapus semua riwayat ──
    public function clear_history()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }

        $this->_ensureTable();
        $db = \Config\Database::connect();
        $db->query("DELETE FROM intercom_messages WHERE company_id = ?", [$this->_getCompanyId()]);

        return $this->response->setJSON(['success' => true]);
    }

    // ── Halaman get company_id (helper untuk user ──
    public function get_my_company()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }
        return $this->response->setJSON(['company_id' => $this->_getCompanyId()]);
    }
}
