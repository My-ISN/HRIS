<?php

namespace App\Controllers\Mobile;

use CodeIgniter\API\ResponseTrait;

/**
 * ApprovalController - Mobile API untuk Pusat Persetujuan (Approval Hub) Super Admin.
 *
 * Menghubungkan aplikasi HRIS Android dengan gateway ISKOM AI-OS di VPS:
 * 1. GET  /mobileapi/get_agent_approvals     -> Membaca antrean persetujuan tiket & tugas
 * 2. POST /mobileapi/decide_agent_approval    -> Memutuskan tiket/tugas (APPROVED / REJECTED)
 * 3. GET  /mobileapi/notify_approval_test    -> Uji trigger push notifikasi FCM bersuara ke Super Admin
 * 4. POST /mobileapi/trigger_approval_push   -> Trigger push notifikasi FCM saat agen posting PERLU_ACC
 */
class ApprovalController extends BaseMobileController
{
    use ResponseTrait;

    /** Batas waktu panggilan ke gateway VPS (detik) */
    protected const TIMEOUT_VPS = 20;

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
     * Memeriksa apakah user_id adalah Super Admin / Owner atau berhak atas persetujuan agen AI.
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

            $userType = strtolower(trim((string)($user['user_type'] ?? '')));
            $username = strtolower(trim((string)($user['username'] ?? '')));
            $email    = strtolower(trim((string)($user['email'] ?? '')));
            $roleId   = (int)($user['user_role_id'] ?? 0);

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
                    $roleAccess = (string)($role['role_access'] ?? '');
                    $roleResourcesRaw = (string)($role['role_resources'] ?? '');
                    if ($roleAccess === '1' || strtolower(trim($roleResourcesRaw)) === 'all') {
                        return true;
                    }

                    $roleName = strtolower(trim((string)($role['role_name'] ?? '')));
                    if (strpos($roleName, 'super admin') !== false || strpos($roleName, 'strategic') !== false || strpos($roleName, 'owner') !== false) {
                        return true;
                    }

                    $resources = array_filter(array_map('trim', explode(',', strtolower($roleResourcesRaw))));
                    $allowedResources = ['agent_approvals', 'agent_approval', 'ai_bots', 'ai_assistant', 'approval', 'mobile_agent_approval'];
                    if (!empty(array_intersect($allowedResources, $resources))) {
                        return true;
                    }
                }
            }

            return false;
        } catch (\Throwable $e) {
            log_message('error', '[ApprovalController] isSuperAdmin error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Ambil data user lengkap berdasarkan user_id.
     */
    protected function getUserRow(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        try {
            $db = \Config\Database::connect();
            return $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray() ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Membaca setelan gateway dari tabel ci_agent_settings, dengan fallback
     * ke environment variable sistem dan berkas .env agent-dashboard.
     */
    protected function gatewaySetting(string $key, string $default = ''): string
    {
        try {
            $db = \Config\Database::connect();
            $row = $db->table('ci_agent_settings')
                ->where('setting_key', $key)
                ->get()
                ->getRowArray();

            if (!empty($row['setting_value'])) {
                return trim((string) $row['setting_value']);
            }
        } catch (\Throwable $e) {
            log_message('error', '[ApprovalController] gagal baca setelan ' . $key . ': ' . $e->getMessage());
        }

        $envMap = [
            'api_url'   => ['ISKOM_AGENT_API_URL', 'AI_OS_URL'],
            'api_token' => ['ISKOM_AGENT_API_TOKEN', 'ISKOM_HRIS_TOKEN'],
        ];

        if (isset($envMap[$key])) {
            foreach ($envMap[$key] as $envKey) {
                $val = getenv($envKey);
                if ($val !== false && trim((string)$val) !== '') {
                    return trim((string)$val);
                }
            }
        }

        if ($key === 'api_token') {
            $envPath = '/home/ridwan404/agent-dashboard/.env';
            if (file_exists($envPath)) {
                $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                if ($lines) {
                    foreach ($lines as $line) {
                        $line = trim($line);
                        if (strpos($line, 'ISKOM_HRIS_TOKEN=') === 0) {
                            return trim(substr($line, 17), "\"' \t\n\r\0\x0B");
                        }
                    }
                }
            }
        }

        return $default;
    }

    /**
     * HTTP Client pemanggil gateway VPS AI-OS.
     */
    protected function panggilVps(string $url, ?array $payload = null): array
    {
        $ch = curl_init($url);
        $opsi = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_TIMEOUT        => static::TIMEOUT_VPS,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ];

        if ($payload !== null) {
            $opsi[CURLOPT_POST] = true;
            $opsi[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $opsi[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
        }

        curl_setopt_array($ch, $opsi);
        $body = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($body === false || $body === '') {
            return [
                'status' => 'ERROR',
                'error'  => 'Tidak bisa menghubungi ISKOM AI-OS di VPS. ' . ($err ?: 'tanpa balasan'),
                'http'   => $http,
            ];
        }

        $json = json_decode($body, true);
        if (!is_array($json)) {
            return [
                'status' => 'ERROR',
                'error'  => 'Balasan VPS tidak dikenali.',
                'http'   => $http,
            ];
        }

        $json['http'] = $http;
        return $json;
    }

    /**
     * GET /mobileapi/get_agent_approvals
     *
     * Mengambil daftar tiket dan tugas yang membutuhkan persetujuan Owner.
     */
    public function get_agent_approvals()
    {
        $userId = $this->userIdPermintaan();
        if ($userId <= 0) {
            return $this->respond([
                'status'  => false,
                'message' => 'user_id wajib diisi.',
            ], 400);
        }

        if (!$this->isSuperAdmin($userId)) {
            return $this->respond([
                'status'  => false,
                'message' => 'Hanya Super Admin/Owner yang berhak mengakses Pusat Persetujuan.',
            ], 403);
        }

        $apiUrl   = rtrim($this->gatewaySetting('api_url', 'http://127.0.0.1:8080'), '/');
        $apiToken = $this->gatewaySetting('api_token', '');

        if ($apiUrl === '' || $apiToken === '') {
            return $this->respond([
                'status'  => false,
                'message' => 'Gateway agen AI belum dikonfigurasi (api_url / api_token).',
            ], 500);
        }

        $url = $apiUrl . '/api/hris/approvals?token=' . rawurlencode($apiToken);
        $res = $this->panggilVps($url);

        if (($res['status'] ?? '') === 'ERROR' || !isset($res['status'])) {
            return $this->respond([
                'status'  => false,
                'message' => $res['error'] ?? 'Gagal menghubungi ISKOM AI-OS.',
            ], 502);
        }

        $pendingTickets = is_array($res['pending'] ?? null) ? $res['pending'] : [];
        $tugasPending   = is_array($res['tugas_pending'] ?? null) ? $res['tugas_pending'] : [];
        $selesai        = is_array($res['selesai'] ?? null) ? $res['selesai'] : (is_array($res['recent'] ?? null) ? $res['recent'] : []);

        // Jika opsi ?all=1 atau ?merge_tasks=1 dikirim, gabungkan tugas dan tiket
        $mergeTasks = $this->request->getGet('all') === '1' || $this->request->getGet('merge_tasks') === '1';
        $pending    = $mergeTasks ? array_merge($pendingTickets, $tugasPending) : $pendingTickets;

        return $this->respond([
            'status'              => true,
            'pending_count'       => count($pending),
            'pending'             => $pending,
            'selesai'             => $selesai,
            'tugas_pending'       => $tugasPending,
            'tugas_pending_count' => count($tugasPending),
            'total_pending'       => count($pendingTickets) + count($tugasPending),
        ], 200);
    }

    /**
     * POST /mobileapi/decide_agent_approval
     *
     * Owner memutuskan persetujuan (APPROVED / REJECTED) beserta alasan.
     */
    public function decide_agent_approval()
    {
        $userId = $this->userIdPermintaan();
        if ($userId <= 0) {
            return $this->respond([
                'status'  => false,
                'message' => 'user_id wajib diisi.',
            ], 400);
        }

        if (!$this->isSuperAdmin($userId)) {
            return $this->respond([
                'status'  => false,
                'message' => 'Hanya Super Admin/Owner yang berhak mengakses Pusat Persetujuan.',
            ], 403);
        }

        // Ambil data POST (mendukung form-data, x-www-form-urlencoded, dan raw JSON)
        $approvalId  = trim((string)($this->request->getVar('approval_id') ?? ''));
        $decisionRaw = strtoupper(trim((string)($this->request->getVar('decision') ?? $this->request->getVar('action') ?? '')));
        $reason      = trim((string)($this->request->getVar('reason') ?? $this->request->getVar('notes') ?? ''));

        if ($approvalId === '') {
            $json = $this->request->getJSON(true);
            if (is_array($json)) {
                $approvalId  = trim((string)($json['approval_id'] ?? ''));
                $decisionRaw = strtoupper(trim((string)($json['decision'] ?? $json['action'] ?? '')));
                $reason      = trim((string)($json['reason'] ?? $json['notes'] ?? ''));
            }
        }

        if ($approvalId === '') {
            return $this->respond([
                'status'  => false,
                'message' => 'approval_id wajib diisi.',
            ], 400);
        }

        if (in_array($decisionRaw, ['APPROVED', 'APPROVE', 'ACC', 'SETUJU'], true)) {
            $decision = 'APPROVED';
        } elseif (in_array($decisionRaw, ['REJECTED', 'REJECT', 'TOLAK'], true)) {
            $decision = 'REJECTED';
        } else {
            return $this->respond([
                'status'  => false,
                'message' => 'decision wajib bernilai APPROVED atau REJECTED.',
            ], 400);
        }

        $apiUrl   = rtrim($this->gatewaySetting('api_url', 'http://127.0.0.1:8080'), '/');
        $apiToken = $this->gatewaySetting('api_token', '');

        if ($apiUrl === '' || $apiToken === '') {
            return $this->respond([
                'status'  => false,
                'message' => 'Gateway agen AI belum dikonfigurasi (api_url / api_token).',
            ], 500);
        }

        $userRow   = $this->getUserRow($userId);
        $adminName = trim(($userRow['first_name'] ?? '') . ' ' . ($userRow['last_name'] ?? ''));
        $decidedBy = ($adminName !== '' ? $adminName : 'Super Admin') . ' (Mobile App)';

        $postData = [
            'token'       => $apiToken,
            'approval_id' => $approvalId,
            'decision'    => $decision,
            'action'      => $decision, // kompatibilitas dengan server.py
            'reason'      => $reason,
            'notes'       => $reason,
            'decided_by'  => $decidedBy,
        ];

        $res = $this->panggilVps($apiUrl . '/api/hris/approvals/decide', $postData);

        if (($res['status'] ?? '') === 'SUCCESS') {
            if (function_exists('log_user_action')) {
                try {
                    log_user_action(
                        'Persetujuan Agen AI Mobile',
                        'agent_approvals',
                        0,
                        "Owner {$decision} tiket {$approvalId} via Mobile App" . ($reason !== '' ? " (Catatan: {$reason})" : '')
                    );
                } catch (\Throwable $e) {
                    log_message('error', '[ApprovalController] gagal catat log aksi: ' . $e->getMessage());
                }
            }

            return $this->respond([
                'status'      => true,
                'message'     => "Keputusan {$decision} berhasil diproses.",
                'approval_id' => $approvalId,
                'decision'    => $decision,
                'data'        => $res,
            ], 200);
        }

        $httpCode = (int)($res['http'] ?? 0);
        if ($httpCode < 400 || $httpCode >= 600) {
            $httpCode = 400;
        }

        return $this->respond([
            'status'  => false,
            'message' => $res['error'] ?? 'Gagal memproses persetujuan di VPS.',
            'data'    => $res,
        ], $httpCode);
    }

    /**
     * Mengirim notifikasi push FCM bersuara ke Super Admin / Owner.
     *
     * @param string $approval_id
     * @param string $title
     * @param string $bodyText
     * @return array
     */
    public function send_owner_push_notification($approval_id, $title = '', $bodyText = ''): array
    {
        $title    = $title !== '' ? $title : 'Pusat Persetujuan - Usulan Agen AI';
        $bodyText = $bodyText !== '' ? $bodyText : "Ada usulan persetujuan baru #{$approval_id} yang menunggu keputusan Super Admin.";

        try {
            $db = \Config\Database::connect();

            // 1. Ambil daftar user_id Super Admin
            $adminRows = $db->table('ci_erp_users')
                ->select('user_id')
                ->groupStart()
                    ->whereIn('user_type', ['company', 'super_user', 'superadmin', 'super_admin'])
                    ->orWhere('user_role_id', 1)
                ->groupEnd()
                ->get()
                ->getResultArray();

            $adminIds = array_map('intval', array_column($adminRows, 'user_id'));
            if (!in_array(152, $adminIds, true)) {
                $adminIds[] = 152; // Pastikan user_id 152 (Owner) selalu disertakan
            }
            if (!in_array(2, $adminIds, true)) {
                $adminIds[] = 2; // Pastikan user_id 2 selalu disertakan
            }

            if (empty($adminIds)) {
                return [
                    'status'  => false,
                    'message' => 'Tidak ada Super Admin terdaftar.',
                    'tokens'  => 0,
                ];
            }

            // 2. Ambil token FCM dari ci_user_fcm_tokens untuk Super Admin
            $tokenRows = $db->table('ci_user_fcm_tokens')
                ->select('fcm_token, notification_channel')
                ->whereIn('user_id', $adminIds)
                ->where('fcm_token IS NOT NULL')
                ->where('fcm_token !=', '')
                ->get()
                ->getResultArray();

            $tokens = [];
            foreach ($tokenRows as $row) {
                $t = trim((string)($row['fcm_token'] ?? ''));
                if ($t !== '') {
                    $tokens[] = $t;
                }
            }
            $tokens = array_values(array_unique($tokens));

            if (empty($tokens)) {
                return [
                    'status'  => false,
                    'message' => 'Tidak ada token FCM aktif untuk Super Admin.',
                    'tokens'  => 0,
                ];
            }

            // 3. Panggil send_push dengan data payload type: agent_approval
            $dataPayload = [
                'type'         => 'agent_approval',
                'approval_id'  => (string)$approval_id,
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                'channel_id'   => 'myisn_push_channel_notification_tone_swift_gesture',
            ];

            $pushResults = \App\Controllers\MobileApi::send_push(
                $tokens,
                $title,
                $bodyText,
                $dataPayload
            );

            return [
                'status'  => true,
                'message' => 'Notifikasi push berhasil dikirim.',
                'tokens'  => count($tokens),
                'results' => $pushResults,
            ];
        } catch (\Throwable $e) {
            log_message('error', '[ApprovalController] send_owner_push_notification error: ' . $e->getMessage());
            return [
                'status'  => false,
                'message' => 'Gagal mengirim push notifikasi: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * GET /mobileapi/notify_approval_test
     *
     * Endpoint untuk menguji pengiriman push notifikasi FCM approval bersuara ke Super Admin.
     */
    public function notify_approval_test()
    {
        $userId = $this->userIdPermintaan();
        if ($userId > 0 && !$this->isSuperAdmin($userId)) {
            return $this->respond([
                'status'  => false,
                'message' => 'Hanya Super Admin/Owner yang berhak mengakses Pusat Persetujuan.',
            ], 403);
        }

        $approvalId = (string)($this->request->getVar('approval_id') ?: 'APV-TEST-' . date('His'));
        $title      = (string)($this->request->getVar('title') ?: 'Pusat Persetujuan - Uji Suara Notifikasi');
        $body       = (string)($this->request->getVar('body') ?: 'Ada permintaan persetujuan baru dari Agen AI yang memerlukan persetujuan Owner.');

        $res = $this->send_owner_push_notification($approvalId, $title, $body);

        return $this->respond([
            'status'  => true,
            'message' => 'Uji notifikasi approval selesai diproses.',
            'detail'  => $res,
        ], 200);
    }

    /**
     * POST /mobileapi/trigger_approval_push
     *
     * Trigger pengiriman notifikasi push FCM ke Super Admin / Owner saat ada tugas PERLU_ACC
     * atau tiket persetujuan baru dari agen AI di VPS.
     */
    public function trigger_approval_push()
    {
        $token      = $this->request->getVar('token') ?: $this->request->getHeaderLine('X-ISKOM-TOKEN');
        $approvalId = $this->request->getVar('approval_id');
        $title      = $this->request->getVar('title');
        $body       = $this->request->getVar('body');

        if (empty($token) || empty($approvalId)) {
            $json = $this->request->getJSON(true);
            if (is_array($json)) {
                if (empty($token)) {
                    $token = $json['token'] ?? '';
                }
                if (empty($approvalId)) {
                    $approvalId = $json['approval_id'] ?? null;
                }
                if (empty($title)) {
                    $title = $json['title'] ?? null;
                }
                if (empty($body)) {
                    $body = $json['body'] ?? null;
                }
            }
        }

        $expectedToken = $this->gatewaySetting('api_token', '');
        if (empty($token) || $token !== $expectedToken) {
            return $this->respond(['status' => false, 'message' => 'Token tidak valid.'], 401);
        }

        $approvalId = (string)($approvalId ?: 'APV-' . time());
        $title      = (string)($title ?: 'Pusat Persetujuan - Usulan Agen AI');
        $body       = (string)($body ?: 'Ada tugas atau usulan persetujuan baru dari agen AI yang menunggu keputusan.');

        $res = $this->send_owner_push_notification($approvalId, $title, $body);
        return $this->respond(['status' => true, 'result' => $res], 200);
    }
}
