<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;

/**
 * Class AgentApproval
 *
 * Tab "Persetujuan Agen AI" pada Pusat Persetujuan Super Admin (Approval Hub).
 *
 * Tugasnya menjembatani dashboard ERP (Hostinger) dengan ISKOM AI-OS yang
 * berjalan di VPS. Keputusan ACC/Tolak Owner dicatat di sana; setelah ACC,
 * pekerjaan diteruskan ke Divisi IT untuk merge — bukan dijalankan di sini.
 *
 * Kredensial gateway disimpan di tabel ci_agent_settings (fallback: .env),
 * bukan di tampilan, supaya token tidak pernah sampai ke browser.
 */
class AgentApproval extends BaseController
{
    /** Batas waktu panggilan ke VPS (detik) */
    private const TIMEOUT = 20;

    /**
     * Baca setelan gateway: tabel dulu, lalu .env sebagai cadangan.
     */
    private function gateway(string $key, string $envKey): string
    {
        try {
            $db = \Config\Database::connect();
            $row = $db->query(
                "SELECT setting_value FROM ci_agent_settings WHERE setting_key = ? LIMIT 1",
                [$key]
            )->getRowArray();
            if (!empty($row['setting_value'])) {
                return trim((string) $row['setting_value']);
            }
        } catch (\Throwable $e) {
            log_message('error', '[AgentApproval] gagal baca setelan ' . $key . ': ' . $e->getMessage());
        }
        $val = getenv($envKey);
        return $val === false ? '' : trim((string) $val);
    }

    /**
     * Pastikan hanya Super Admin / pemilik yang boleh memproses.
     */
    private function adminTerautentikasi()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession || empty($usession['sup_user_id'])) {
            return [false, null];
        }
        $UsersModel = new UsersModel();
        $user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $user_type = $user['user_type'] ?? '';
        $role_id = (int) ($user['user_role_id'] ?? 0);
        $is_admin = in_array($user_type, ['company', 'super_user', 'superadmin', 'super_admin'], true)
            || ($user_type === 'staff' && $role_id === 1);
        return [$is_admin, $user];
    }

    private function panggilVps(string $url, ?array $payload = null): array
    {
        $ch = curl_init($url);
        $opsi = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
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
            return ['status' => 'ERROR', 'error' => 'Tidak bisa menghubungi ISKOM AI-OS di VPS. ' . ($err ?: 'tanpa balasan'), 'http' => $http];
        }
        $json = json_decode($body, true);
        if (!is_array($json)) {
            return ['status' => 'ERROR', 'error' => 'Balasan VPS tidak dikenali.', 'http' => $http];
        }
        $json['http'] = $http;
        return $json;
    }

    /**
     * GET/POST erp/agent-approval/pending
     * Membaca antrean persetujuan agen AI dari VPS.
     */
    public function pending()
    {
        [$ok, $user] = $this->adminTerautentikasi();
        if (!$ok) {
            return $this->response->setJSON([
                'status' => 'ERROR',
                'error'  => 'Hanya Super Admin yang dapat melihat antrean persetujuan agen AI.',
            ]);
        }

        $base  = rtrim($this->gateway('api_url', 'ISKOM_AGENT_API_URL'), '/');
        $token = $this->gateway('api_token', 'ISKOM_AGENT_API_TOKEN');
        if ($base === '' || $token === '') {
            return $this->response->setJSON([
                'status' => 'ERROR',
                'error'  => 'Gateway agen AI belum dikonfigurasi (api_url / api_token).',
            ]);
        }

        $hasil = $this->panggilVps($base . '/api/hris/approvals?token=' . rawurlencode($token));
        $hasil['fetched_at'] = date('Y-m-d H:i:s');
        return $this->response->setJSON($hasil);
    }

    /**
     * GET/POST erp/agent-approval/worklog
     * Membaca kinerja Agen AI hari ini dari VPS (peringkat agen + tugas selesai).
     * Pola sama dengan pending(): url+token diambil dari setelan gateway, panggilan
     * dilakukan dari sisi server, dan balasan diteruskan apa adanya. Token tidak
     * pernah dikirim ke browser.
     */
    public function worklog()
    {
        [$ok, $user] = $this->adminTerautentikasi();
        if (!$ok) {
            return $this->response->setJSON([
                'status' => 'ERROR',
                'error'  => 'Hanya Super Admin yang dapat melihat kinerja agen AI.',
            ]);
        }

        $base  = rtrim($this->gateway('api_url', 'ISKOM_AGENT_API_URL'), '/');
        $token = $this->gateway('api_token', 'ISKOM_AGENT_API_TOKEN');
        if ($base === '' || $token === '') {
            return $this->response->setJSON([
                'status' => 'ERROR',
                'error'  => 'Gateway agen AI belum dikonfigurasi (api_url / api_token).',
            ]);
        }

        $hasil = $this->panggilVps($base . '/api/hris/worklog?token=' . rawurlencode($token));
        $hasil['fetched_at'] = date('Y-m-d H:i:s');
        return $this->response->setJSON($hasil);
    }

    /**
     * POST erp/agent-approval/decide
     * Owner menekan ACC / Tolak. Setelah ACC, pekerjaan diteruskan ke Divisi IT
     * untuk merge — endpoint ini hanya mencatat keputusan Owner.
     */
    public function decide()
    {
        [$ok, $user] = $this->adminTerautentikasi();
        if (!$ok) {
            return $this->response->setJSON([
                'status' => 'ERROR',
                'error'  => 'Hanya Super Admin yang dapat memproses persetujuan ini.',
            ]);
        }

        $approval_id = trim((string) $this->request->getPost('approval_id'));
        $action      = strtoupper(trim((string) $this->request->getPost('action')));
        $reason      = trim((string) ($this->request->getPost('reason') ?? $this->request->getPost('note') ?? $this->request->getPost('catatan') ?? ''));

        if ($approval_id === '') {
            return $this->response->setJSON(['status' => 'ERROR', 'error' => 'ID tiket persetujuan kosong.']);
        }
        if (!in_array($action, ['APPROVED', 'REJECTED', 'ACC', 'TOLAK'], true)) {
            return $this->response->setJSON(['status' => 'ERROR', 'error' => 'Aksi tidak dikenal.']);
        }

        $base  = rtrim($this->gateway('api_url', 'ISKOM_AGENT_API_URL'), '/');
        $token = $this->gateway('api_token', 'ISKOM_AGENT_API_TOKEN');
        if ($base === '' || $token === '') {
            return $this->response->setJSON([
                'status' => 'ERROR',
                'error'  => 'Gateway agen AI belum dikonfigurasi (api_url / api_token).',
            ]);
        }

        $nama = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        $decision = ($action === 'ACC') ? 'APPROVED' : (($action === 'TOLAK') ? 'REJECTED' : $action);

        $payload = [
            'token'       => $token,
            'approval_id' => $approval_id,
            'action'      => $decision,
            'decision'    => $decision,
            'reason'      => $reason,
            'note'        => $reason,
            'catatan'     => $reason,
            'decided_by'  => ($nama !== '' ? $nama : 'Super Admin') . ' (ERP)',
        ];

        $hasil = $this->panggilVps($base . '/api/hris/approvals/decide', $payload);

        if (($hasil['status'] ?? '') === 'SUCCESS') {
            try {
                $logKet = 'Owner ' . ($hasil['decision'] ?? $decision) . ' tiket ' . $approval_id
                    . ' (' . ($hasil['agent_name'] ?? '') . ')';
                if ($reason !== '') {
                    $logKet .= ' (Catatan: ' . $reason . ')';
                }
                log_user_action(
                    'Persetujuan Agen AI',
                    'agent_approvals',
                    0,
                    $logKet
                );
            } catch (\Throwable $e) {
                log_message('error', '[AgentApproval] gagal catat aksi: ' . $e->getMessage());
            }
        }

        return $this->response->setJSON($hasil);
    }
}
