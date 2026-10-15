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

    /**
     * ALIAS KONTRAK APLIKASI ANDROID (repo `android-iskom`, cabang
     * feat/pesan-perlu-dibalas) — GET {baseUrl}/bot/handoff-antrean.
     *
     * Aplikasi memanggil `AppConstants.baseUrl . '/bot/handoff-antrean'`
     * (baseUrl = https://istanakomputer.com/HRIS/mobileapi), jadi rutenya
     * `mobileapi/bot/handoff-antrean` — lihat app/Config/Routes.php.
     *
     * BENTUK BALASAN berbeda dari get_handoff_antrean() di atas dan itu
     * disengaja: aplikasi membaca `data` sebagai DAFTAR (bukan objek), memakai
     * kunci `nomor`/`pesan`/`waktu`/`belum_dibalas`, dan memutuskan lewat
     * `akses`. Endpoint lama TIDAK diubah supaya pemakai lamanya tetap jalan.
     *
     * `jumlah` = jumlah SELURUH antrean belum dibalas — bukan panjang halaman;
     * aplikasi memanggil dengan `limit=1` hanya untuk badge.
     */
    public function bot_handoff_antrean()
    {
        $userId = $this->userIdPermintaan();
        if ($userId <= 0) {
            return $this->respond([
                'status'  => false,
                'akses'   => false,
                'jumlah'  => 0,
                'data'    => [],
                'message' => 'user_id wajib diisi.',
            ], 400);
        }

        try {
            $pdo = $this->pdo();
        } catch (\Throwable $e) {
            return $this->respond([
                'status'  => false,
                'akses'   => false,
                'jumlah'  => 0,
                'data'    => [],
                'message' => 'Koneksi data antrean gagal.',
            ], 500);
        }

        if (!BotHandoffAntrean::punyaAksesRentPlan($pdo, $userId)) {
            // status:true + akses:false + HTTP 403 — aplikasi membedakan
            // "ditolak server" dari "server tak menjawab" lewat `akses`.
            return $this->respond([
                'status'  => true,
                'akses'   => false,
                'jumlah'  => 0,
                'data'    => [],
                'message' => 'Antrean ini hanya untuk staff dengan akses menu Rent Plan.',
            ], 403);
        }

        $limit  = (int) ($this->request->getVar('limit') ?: 50);
        $offset = (int) ($this->request->getVar('offset') ?: 0);

        try {
            $baris  = BotHandoffAntrean::daftar($pdo, BotHandoffAntrean::STATUS_BELUM, $limit, $offset);
            $jumlah = BotHandoffAntrean::jumlahAntrean($pdo, BotHandoffAntrean::STATUS_BELUM);
        } catch (\Throwable $e) {
            return $this->respond([
                'status'  => false,
                'akses'   => true,
                'jumlah'  => 0,
                'data'    => [],
                'message' => 'Isi antrean belum bisa dibaca.',
            ], 500);
        }

        $data = [];
        foreach ($baris as $r) {
            $data[] = [
                'id'            => (string) $r['id'],
                'nomor'         => preg_replace('/\D/', '', (string) $r['phone']),
                'nama'          => (string) $r['nama'],
                'pesan'         => (string) $r['kutipan'],
                'waktu'         => (string) $r['jam'],
                // Satu baris antrean = satu percakapan yang menunggu dibalas.
                'belum_dibalas' => $r['sudah_dibalas'] ? 0 : 1,
                'jenis'         => (string) $r['jenis'],
            ];
        }

        return $this->respond([
            'status' => true,
            'akses'  => true,
            'jumlah' => $jumlah,
            'data'   => $data,
        ], 200);
    }

    /**
     * ALIAS KONTRAK APLIKASI ANDROID — POST {baseUrl}/bot/handoff-selesai
     * (body: user_id, id, catatan). Sama dengan tandai_handoff_dibalas(), hanya
     * nama parameter & bentuk balasan yang mengikuti aplikasi (`id`, bukan
     * `handoff_id`).
     */
    public function bot_handoff_selesai()
    {
        $userId  = (int) ($this->request->getVar('user_id') ?: $this->request->getHeaderLine('X-User-Id'));
        $id      = (int) ($this->request->getVar('id') ?: $this->request->getVar('handoff_id') ?: 0);
        $catatan = (string) ($this->request->getVar('catatan') ?? '');

        if ($userId <= 0 || $id <= 0) {
            return $this->respond([
                'status'  => false,
                'akses'   => false,
                'message' => 'user_id dan id wajib diisi.',
            ], 400);
        }

        try {
            $pdo = $this->pdo();
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'akses' => false, 'message' => 'Koneksi data antrean gagal.'], 500);
        }

        if (!BotHandoffAntrean::punyaAksesRentPlan($pdo, $userId)) {
            return $this->respond([
                'status'  => true,
                'akses'   => false,
                'message' => 'Hanya staff dengan akses menu Rent Plan yang boleh menandai antrean ini.',
            ], 403);
        }

        try {
            $berhasil = BotHandoffAntrean::tandaiSudahDibalas($pdo, $id, $userId, $catatan !== '' ? $catatan : null);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'akses' => true, 'message' => 'Antrean belum bisa ditandai.'], 500);
        }

        if (!$berhasil) {
            return $this->respond([
                'status'  => false,
                'akses'   => true,
                'message' => 'Antrean tidak ditemukan atau sudah ditandai dibalas sebelumnya.',
            ], 404);
        }

        return $this->respond([
            'status'  => true,
            'akses'   => true,
            'message' => 'Antrean ditandai sudah dibalas.',
            'data'    => ['id' => (string) $id, 'ditangani_oleh' => $userId],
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
