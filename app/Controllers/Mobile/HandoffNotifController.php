<?php

namespace App\Controllers\Mobile;

use App\Libraries\BotHandoffAntrean;
use PDO;

/**
 * Antrean "ada pesan yang harus dibalas" untuk APLIKASI staff.
 *
 * Perintah Owner 15 Okt 2026: pelanggan yang menanyakan pengantaran/jadwal antar
 * harus benar-benar dialihkan ke admin, dan notifikasinya masuk ke aplikasi staff
 * — KHUSUS staff yang punya akses menu *Rent Plan*. Notifikasi WA ke nomor admin
 * tetap sesuai setelan yang berlaku (tidak dinyalakan dari sini).
 *
 * Endpoint (lewat MobileApi, sama seperti get_rent_plans):
 *   GET  /mobileapi/get_handoff_antrean       ?user_id=<id>&status=belum&limit=50
 *   POST /mobileapi/tandai_handoff_dibalas    user_id=<id>&handoff_id=<id>&catatan=<teks>
 *
 * Keduanya menolak (403) pengguna yang tidak punya hak akses menu Rent Plan —
 * hak aksesnya dibaca dari `ci_staff_roles`, mekanisme yang sama dengan
 * BaseMobileController::check_mobile_resource() yang dipakai menu aplikasi.
 */
class HandoffNotifController extends BaseMobileController
{
    /** GET: daftar antrean yang boleh dibaca staff ber-menu Rent Plan. */
    public function get_handoff_antrean()
    {
        $userId = $this->userIdPermintaan();
        if ($userId <= 0) {
            return $this->respond(['status' => false, 'message' => 'user_id wajib diisi.'], 400);
        }

        try {
            $pdo = $this->pdo();
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => 'Koneksi data antrean gagal.'], 500);
        }

        if (!BotHandoffAntrean::punyaAksesRentPlan($pdo, $userId)) {
            return $this->respond([
                'status'  => false,
                'message' => 'Antrean ini hanya untuk staff dengan akses menu Rent Plan.',
            ], 403);
        }

        $status = (string) ($this->request->getGet('status') ?: BotHandoffAntrean::STATUS_BELUM);
        $limit  = (int) ($this->request->getGet('limit') ?: 50);

        try {
            $antrean      = BotHandoffAntrean::daftar($pdo, $status, $limit);
            $jumlahBelum  = count(BotHandoffAntrean::daftar($pdo, BotHandoffAntrean::STATUS_BELUM, 200));
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => 'Isi antrean belum bisa dibaca.'], 500);
        }

        return $this->respond([
            'status' => true,
            'data'   => [
                'jumlah_belum_dibalas' => $jumlahBelum,
                'filter_status'        => $status,
                'antrean'              => $antrean,
            ],
        ], 200);
    }

    /** POST: tandai satu antrean sudah dibalas oleh staff ini. */
    public function tandai_handoff_dibalas()
    {
        $userId    = $this->userIdPermintaan();
        $handoffId = (int) ($this->request->getVar('handoff_id') ?: 0);
        $catatan   = (string) ($this->request->getVar('catatan') ?? '');

        if ($userId <= 0 || $handoffId <= 0) {
            return $this->respond(['status' => false, 'message' => 'user_id dan handoff_id wajib diisi.'], 400);
        }

        try {
            $pdo = $this->pdo();
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => 'Koneksi data antrean gagal.'], 500);
        }

        if (!BotHandoffAntrean::punyaAksesRentPlan($pdo, $userId)) {
            return $this->respond([
                'status'  => false,
                'message' => 'Hanya staff dengan akses menu Rent Plan yang boleh menandai antrean ini.',
            ], 403);
        }

        try {
            $berhasil = BotHandoffAntrean::tandaiSudahDibalas($pdo, $handoffId, $userId, $catatan !== '' ? $catatan : null);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => 'Antrean belum bisa ditandai.'], 500);
        }

        if (!$berhasil) {
            return $this->respond([
                'status'  => false,
                'message' => 'Antrean tidak ditemukan atau sudah ditandai dibalas sebelumnya.',
            ], 404);
        }

        return $this->respond([
            'status'  => true,
            'message' => 'Antrean ditandai sudah dibalas.',
            'data'    => ['handoff_id' => $handoffId, 'ditangani_oleh' => $userId],
        ], 200);
    }

    /** user_id dari kueri/body atau header aplikasi (X-User-Id), seperti MobileApi. */
    private function userIdPermintaan(): int
    {
        $userId = $this->request->getVar('user_id') ?: $this->request->getHeaderLine('X-User-Id');

        return (int) $userId;
    }

    /**
     * PDO ke database aplikasi. BotWA.php memakai PDO (bukan query builder),
     * dan pustaka antrean memang bekerja dengan PDO — jadi sambungannya dibuat
     * dari konfigurasi CI4 yang sama.
     *
     * `protected` (bukan private) supaya uji endpoint
     * (tests/unit/handoff_notif_endpoint_test.php) bisa menggantinya dengan
     * basis data uji — jalur produksinya tetap sama persis.
     */
    protected function pdo(): PDO
    {
        $db = \Config\Database::connect();

        return new PDO(
            "mysql:host={$db->hostname};dbname={$db->database};charset=utf8mb4",
            $db->username,
            $db->password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
}
