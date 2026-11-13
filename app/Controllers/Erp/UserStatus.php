<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\UserStatusModel;
use App\Models\StaffdetailsModel;

class UserStatus extends BaseController
{
    protected $userStatusModel;

    public function __construct()
    {
        $this->userStatusModel = new UserStatusModel();
    }

    public function index()
    {
        $data['users'] = $this->userStatusModel->getUsersWithStatus();
        return view('erp/user_activity/user_status', $data);
    }

    // public function getStatusBadge($status)
    // {
    //     $badges = [
    //         'online' => '<span class="badge bg-success">Online</span>',
    //         'away' => '<span class="badge bg-warning">Away</span>',
    //         'offline' => '<span class="badge bg-secondary">Offline</span>'
    //     ];
    //     return $badges[$status] ?? '';
    // }
    public function api()
    {
        $user_details_model = new StaffdetailsModel();
        $users_model = new UsersModel();

        $users = $this->userStatusModel->getUsersWithStatus();

        foreach ($users as $index => $user) {
            $user_detail = $user_details_model->where("user_id", $user["user_id"])->first();

            if ($user_detail == null) {
                $users[$index]["is_birthday"] = false;
                continue;
            }

            $users[$index]["is_birthday"] = (preg_replace("/^(.*?).-/", "", $user_detail["date_of_birth"]) == date("m-d"));

            // Fetch real activity ranking from users table
            $user_info = $users_model->find($user["user_id"]);
            $users[$index]["activity_ranking"] = $user_info['activity_ranking'] ?? null;
        }

        // Agen AI yang sedang duduk di meja kerja (bekerja) ikut tampil di header
        // bersama staff yang online. Avatar = kaos berwarna sesuai divisi.
        $sekarang = time();
        foreach ($this->agenAiDiMeja() as $agen) {
            $users[] = [
                'user_id'                        => 'ai:' . $agen['id'],
                'first_name'                     => $agen['short'],
                'last_name'                      => '',
                'profile_photo'                  => 'agent',
                'is_agent'                       => true,
                'agent_id'                       => $agen['id'],
                'agent_role'                     => $agen['role'],
                'agent_div'                      => $agen['div'],
                'agent_color'                    => $agen['color'],
                'agent_task'                     => $agen['task'],
                'last_activity_timestamp'        => $sekarang,
                'last_mobile_activity_timestamp' => 0,
                'is_birthday'                    => false,
                'activity_ranking'               => null,
            ];
        }

        return $this->response->setJSON($users);
    }

    /** Cek cepat (cron): apakah HRIS bisa membaca daftar agen AI dari ISKOM AI-OS. */
    public function api_agen_cek()
    {
        if ((string) ($this->request->getGet('cron') ?? '') !== '1') {
            return $this->response->setStatusCode(403)->setBody('403');
        }
        $daftar = $this->agenAiDiMeja();
        $baris  = [];
        $baris[] = 'Agen di meja kerja: ' . count($daftar);
        foreach ($daftar as $a) {
            $baris[] = '- ' . $a['short'] . ' [' . $a['status'] . '] ' . $a['div'];
        }
        return $this->response->setHeader('Content-Type', 'text/plain; charset=utf-8')
            ->setBody(implode("\n", $baris) . "\n");
    }

    /**
     * Ambil daftar agen AI yang statusnya WORKING dari ISKOM AI-OS
     * (https://ai.istanakomputer.com/api/internal/agents) memakai token jembatan.
     * Gagal/kosong tidak boleh mengganggu header — selalu kembalikan array.
     */
    private function agenAiDiMeja(): array
    {
        $token = '';
        foreach (['ISKOM_AGENT_API_TOKEN', 'ISKOM_HRIS_TOKEN'] as $kunci) {
            $nilai = env($kunci);
            if (!empty($nilai)) { $token = trim((string) $nilai); break; }
        }
        if ($token === '') {
            foreach ([ROOTPATH . '.env', dirname(ROOTPATH) . '/.env', FCPATH . '../.env'] as $berkas) {
                if (!is_readable($berkas)) continue;
                foreach (file($berkas, FILE_IGNORE_NEW_LINES) as $baris) {
                    if (strpos($baris, 'ISKOM_HRIS_TOKEN=') === 0 || strpos($baris, 'ISKOM_AGENT_API_TOKEN=') === 0) {
                        $token = trim(explode('=', $baris, 2)[1], " \"'");
                        break 2;
                    }
                }
            }
        }
        if ($token === '') return [];

        $basis = rtrim((string) (env('ISKOM_AIOS_URL') ?: 'https://ai.istanakomputer.com'), '/');
        $url   = $basis . '/api/internal/agents?token=' . rawurlencode($token);

        try {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 4,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $jawab = curl_exec($ch);
            curl_close($ch);
            $json = json_decode((string) $jawab, true);
            $hasil = [];
            foreach (($json['agents'] ?? []) as $a) {
                $status = (string) ($a['status'] ?? '');
                if (empty($a['powered']) || $status === 'OFFLINE') continue;   // agen nonaktif tidak ditampilkan
                $since  = (float) ($a['since'] ?? 0);
                $baru   = $since > 0 && (time() - $since) <= 600;   // aktif 10 menit terakhir
                // "duduk di meja kerja": sedang bekerja, baru saja bekerja,
                // atau sedang menunggu ACC / butuh Owner.
                if (empty($a['working']) && !$baru && !in_array($status, ['WAITING_APPROVAL', 'HUMAN_NEEDED'], true)) {
                    continue;
                }
                $hasil[] = [
                    'id'     => (string) ($a['id'] ?? ''),
                    'short'  => (string) ($a['short'] ?: ($a['name'] ?? 'Agen')),
                    'role'   => (string) ($a['role'] ?? 'Agen AI'),
                    'div'    => (string) ($a['div'] ?? ''),
                    'task'   => (string) ($a['task'] ?? ''),
                    'status' => $status,
                    'color'  => (string) ($a['color'] ?? '#6C3CE1'),
                    'since'  => $since,
                ];
            }
            // Yang paling baru aktif di depan, batasi 8 agar strip header tidak sesak
            usort($hasil, static fn($x, $y) => ($y['since'] ?? 0) <=> ($x['since'] ?? 0));
            return array_slice($hasil, 0, 8);
        } catch (\Throwable $e) {
            log_message('error', '[user-status] gagal ambil agen AI: ' . $e->getMessage());
            return [];
        }
    }
}
