<?php

namespace App\Controllers\Mobile;

use CodeIgniter\API\ResponseTrait;

/**
 * IntercomController - Mobile API pengumuman suara (intercom) kantor ISKOM.
 *
 * Meneruskan permintaan Super Admin ke layanan TTS di VPS yang memutar suara
 * pada PC kantor:
 *   GET/POST /mobileapi/intercom_say?user_id=2&preset=malam
 *   GET/POST /mobileapi/intercom_say?user_id=2&teks=Selamat%20pagi%20semua
 *
 * Parameter:
 *   user_id (wajib)  - pemanggil, harus Super Admin / Owner
 *   teks    (opsional, maks 200 karakter)
 *   preset  (opsional, salah satu: malam, pagi, pulang, tamu, kunci, makan, rapat)
 *   suara   (opsional, default "ardi")
 *
 * Kejujuran status: bila layanan VPS tidak menjawab, endpoint membalas 502
 * "PC kantor tidak merespons" -- tidak pernah mengaku sukses palsu.
 */
class IntercomController extends BaseMobileController
{
    use ResponseTrait;

    /** Batas waktu panggilan ke layanan VPS (detik) */
    protected const TIMEOUT_VPS = 30;

    /** Batas waktu membangun koneksi ke VPS (detik) */
    protected const TIMEOUT_KONEKSI = 10;

    /** Panjang maksimum teks bebas */
    protected const MAKS_TEKS = 200;

    /** Jeda minimum antar permintaan per user (detik) */
    protected const JEDA_DETIK = 2;

    /** Kuota permintaan per user per jam */
    protected const BATAS_PER_JAM = 30;

    /** Preset suara yang diizinkan */
    protected const PRESET = ['malam', 'pagi', 'pulang', 'tamu', 'kunci', 'makan', 'rapat'];

    /**
     * Mengambil user_id pemanggil dari query string, form body, JSON payload,
     * atau header X-User-Id.
     */
    protected function userIdPermintaan(): int
    {
        $userId = $this->request->getVar('user_id') ?: $this->request->getHeaderLine('X-User-Id');
        if (!$userId) {
            $json = $this->request->getJSON(true);
            if (is_array($json) && !empty($json['user_id'])) {
                $userId = $json['user_id'];
            }
        }

        return (int) $userId;
    }

    /**
     * Mengambil parameter teks gabungan (query / form / JSON).
     */
    protected function ambilParam(string $nama): string
    {
        $nilai = $this->request->getVar($nama);
        if ($nilai === null || $nilai === '') {
            $json = $this->request->getJSON(true);
            if (is_array($json) && isset($json[$nama]) && is_scalar($json[$nama])) {
                $nilai = (string) $json[$nama];
            }
        }

        return is_scalar($nilai) ? (string) $nilai : '';
    }

    /**
     * Memeriksa apakah user_id adalah Super Admin / Owner atau berhak atas
     * persetujuan agen AI. Logika disalin dari ApprovalController agar
     * perilaku guard konsisten.
     */
    protected function isSuperAdmin(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        try {
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')
                ->where('user_id', $userId)
                ->get()
                ->getRowArray();

            if (!$user) {
                return false;
            }

            $userType = strtolower(trim((string) ($user['user_type'] ?? '')));
            $username = strtolower(trim((string) ($user['username'] ?? '')));
            $email    = strtolower(trim((string) ($user['email'] ?? '')));
            $roleId   = (int) ($user['user_role_id'] ?? 0);

            if (in_array($userType, ['company', 'super_user', 'superadmin', 'super_admin'], true)) {
                return true;
            }

            if ($userId === 152 || $username === 'ridwan' || $email === 'ridwanlabscosde@gmail.com') {
                return true;
            }

            if ($roleId === 1) {
                return true;
            }

            if ($roleId > 0) {
                $role = $db->table('ci_staff_roles')->where('role_id', $roleId)->get()->getRowArray();
                if ($role) {
                    $roleAccess       = (string) ($role['role_access'] ?? '');
                    $roleResourcesRaw = (string) ($role['role_resources'] ?? '');
                    if ($roleAccess === '1' || strtolower(trim($roleResourcesRaw)) === 'all') {
                        return true;
                    }

                    $roleName = strtolower(trim((string) ($role['role_name'] ?? '')));
                    if (strpos($roleName, 'super admin') !== false || strpos($roleName, 'strategic') !== false || strpos($roleName, 'owner') !== false) {
                        return true;
                    }

                    $resources        = array_filter(array_map('trim', explode(',', strtolower($roleResourcesRaw))));
                    $allowedResources = ['agent_approvals', 'agent_approval', 'ai_bots', 'ai_assistant', 'approval', 'mobile_agent_approval'];
                    if (!empty(array_intersect($allowedResources, $resources))) {
                        return true;
                    }
                }
            }

            return false;
        } catch (\Throwable $e) {
            log_message('error', '[IntercomController] isSuperAdmin error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Rate limit berbasis cache file: 1 permintaan / 2 detik dan 30 / jam per user.
     *
     * @return array{0:bool,1:string} [diizinkan, pesan penolakan]
     */
    protected function cekRateLimit(int $userId): array
    {
        try {
            $cache = \Config\Services::cache();
            $now   = time();

            $kunciTerakhir = 'intercom_last_' . $userId;
            $terakhir      = (int) ($cache->get($kunciTerakhir) ?? 0);
            if ($terakhir > 0 && ($now - $terakhir) < self::JEDA_DETIK) {
                return [false, 'Terlalu cepat, tunggu ' . self::JEDA_DETIK . ' detik'];
            }

            $kunciJam = 'intercom_hour_' . $userId . '_' . date('YmdH', $now);
            $jumlah   = (int) ($cache->get($kunciJam) ?? 0);
            if ($jumlah >= self::BATAS_PER_JAM) {
                return [false, 'Batas ' . self::BATAS_PER_JAM . ' permintaan per jam tercapai'];
            }

            $cache->save($kunciTerakhir, $now, 60);
            $cache->save($kunciJam, $jumlah + 1, 3600);

            return [true, ''];
        } catch (\Throwable $e) {
            // Cache bermasalah tidak boleh memblokir fungsi utama.
            log_message('error', '[IntercomController] rate limit error: ' . $e->getMessage());
            return [true, ''];
        }
    }

    /**
     * GET/POST /mobileapi/intercom_say
     */
    public function say()
    {
        $userId = $this->userIdPermintaan();

        if (!$this->isSuperAdmin($userId)) {
            return $this->respond(['status' => false, 'message' => 'Hanya super admin'], 403);
        }

        // Bersihkan teks: buang newline, tab, dan karakter kontrol.
        $teks = (string) $this->ambilParam('teks');
        $teks = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $teks) ?? '';
        $teks = trim(preg_replace('/\s+/u', ' ', $teks) ?? '');

        $preset = strtolower(trim((string) $this->ambilParam('preset')));
        $suara  = strtolower(trim((string) $this->ambilParam('suara')));
        if ($suara === '' || !preg_match('/^[a-z0-9_-]{1,32}$/', $suara)) {
            $suara = 'ardi';
        }

        if ($teks === '' && $preset === '') {
            return $this->respond(['status' => false, 'message' => 'Teks atau preset wajib diisi'], 400);
        }

        if (mb_strlen($teks) > self::MAKS_TEKS) {
            return $this->respond(['status' => false, 'message' => 'Teks maksimal ' . self::MAKS_TEKS . ' karakter'], 400);
        }

        if ($preset !== '' && !in_array($preset, self::PRESET, true)) {
            return $this->respond([
                'status'  => false,
                'message' => 'Preset tidak dikenal. Pilihan: ' . implode(', ', self::PRESET),
            ], 400);
        }

        [$diizinkan, $pesanLimit] = $this->cekRateLimit($userId);
        if (!$diizinkan) {
            return $this->respond(['status' => false, 'message' => $pesanLimit], 429);
        }

        $base  = rtrim((string) env('intercom.base', ''), '/');
        $token = (string) env('intercom.token', '');
        if ($base === '' || $token === '') {
            log_message('error', '[IntercomController] intercom.base / intercom.token belum diisi di .env');
            return $this->respond(['status' => false, 'message' => 'Konfigurasi intercom belum diisi'], 500);
        }

        $url = $base . '/say?' . http_build_query([
            'k' => $token,
            'v' => $suara,
        ] + ($preset !== '' ? ['p' => $preset] : ['m' => $teks]));

        $body = null;
        $kode = 0;
        $galat = '';

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPGET        => true,
                CURLOPT_CONNECTTIMEOUT => self::TIMEOUT_KONEKSI,
                CURLOPT_TIMEOUT        => self::TIMEOUT_VPS,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_USERAGENT      => 'HRIS-Intercom/1.0',
            ]);
            $hasil = curl_exec($ch);
            $kode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($hasil === false) {
                $galat = curl_error($ch) ?: ('errno ' . curl_errno($ch));
            } else {
                $body = (string) $hasil;
            }
            curl_close($ch);
        } else {
            $galat = 'ekstensi curl tidak tersedia';
        }

        $data = $body !== null ? json_decode($body, true) : null;

        if ($body === null || $kode !== 200 || !is_array($data) || empty($data['ok'])) {
            log_message('error', '[IntercomController] VPS gagal: http=' . $kode . ' galat=' . $galat . ' body=' . substr((string) $body, 0, 300));
            return $this->respond(['status' => false, 'message' => 'PC kantor tidak merespons'], 502);
        }

        return $this->respond([
            'status'   => true,
            'ok'       => true,
            'msg'      => (string) ($data['msg'] ?? ($preset !== '' ? $preset : $teks)),
            'play_ms'  => (int) ($data['play_ms'] ?? 0),
            'at'       => (string) ($data['at'] ?? date('c')),
            'voice'    => (string) ($data['voice'] ?? $suara),
            'dur_ms'   => (int) ($data['dur_ms'] ?? 0),
        ], 200);
    }
}
