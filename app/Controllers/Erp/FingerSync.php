<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;

/**
 * FingerSync API Controller
 * Endpoint untuk menerima push data absensi dari sistem fingerprint lokal
 * URL: /erp/finger-sync/push
 */
class FingerSync extends BaseController
{
    // API Key - ganti dengan nilai random yang aman
    private $API_KEY = 'FINGER_SYNC_KEY_2026';

    private function validateKey()
    {
        $key = $this->request->getHeaderLine('X-Sync-Key') 
            ?: $this->request->getGet('api_key');
        return $key === $this->API_KEY;
    }

    /**
     * Push single absensi record
     * POST /erp/finger-sync/push
     * Header: X-Sync-Key: FINGER_SYNC_KEY_2026
     * Body: { nisn, tanggal, jam, status }
     */
    public function push()
    {
        if ($this->request->getMethod() === 'get' && !$this->request->getGet('nisn')) {
            return $this->response->setJSON([
                'status'      => 'active',
                'message'     => 'FingerSync API Endpoint is active',
                'server_time' => date('Y-m-d H:i:s')
            ]);
        }

        if (!$this->validateKey()) {
            return $this->response->setStatusCode(401)
                ->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $db          = \Config\Database::connect();
        $UsersModel  = new UsersModel();

        $nisn   = $this->request->getPost('nisn') ?? $this->request->getJSON()->nisn ?? $this->request->getGet('nisn') ?? null;
        $tanggal = $this->request->getPost('tanggal') ?? $this->request->getJSON()->tanggal ?? $this->request->getGet('tanggal') ?? null;
        $jam    = $this->request->getPost('jam') ?? $this->request->getJSON()->jam ?? $this->request->getGet('jam') ?? null;
        $status = $this->request->getPost('status') ?? $this->request->getJSON()->status ?? $this->request->getGet('status') ?? null;

        if (!$nisn || !$tanggal || !$jam || !$status) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Data tidak lengkap']);
        }

        // NISN = employee_id langsung dari detail user / user_id / username
        $user = null;
        try {
            $user = $db->query(
                "SELECT u.user_id, u.company_id 
                 FROM ci_erp_users u 
                 LEFT JOIN ci_erp_users_details d ON u.user_id = d.user_id 
                 WHERE (d.employee_id = ? OR u.user_id = ? OR u.username = ?) AND u.is_active = 1 LIMIT 1",
                [$nisn, $nisn, $nisn]
            )->getRow();
        } catch (\Throwable $e) {
            log_message('error', "[FingerSync] User query error: " . $e->getMessage());
        }

        if (!$user) {
            // Fallback: gunakan nisn sebagai employee_id tanpa validasi user
            $employee_id = $nisn;
            $company_id  = 1; // default company
        } else {
            $employee_id = $user->user_id;
            $company_id  = $user->company_id;
        }
        $datetime_full = $tanggal . ' ' . $jam;

        $isBeforeEleven = ($jam < '11:00:00');

        if ($status === 'masuk' || $status === 'terlambat' || $isBeforeEleven) {
            $att_status = ($status === 'terlambat') ? 'late' : 'present';

            $existing = $db->query(
                "SELECT time_attendance_id, clock_in FROM ci_timesheet WHERE employee_id = ? AND attendance_date = ? LIMIT 1",
                [$employee_id, $tanggal]
            )->getRow();

            if ($existing) {
                if (empty($existing->clock_in) || $existing->clock_in == '0000-00-00 00:00:00') {
                    $db->table('ci_timesheet')->where('time_attendance_id', $existing->time_attendance_id)->update([
                        'clock_in'          => $datetime_full,
                        'attendance_status' => $att_status,
                    ]);
                    return $this->response->setJSON(['status' => 'updated', 'message' => "clock_in $tanggal $jam berhasil disimpan", 'employee_id' => $employee_id]);
                }
                return $this->response->setJSON(['status' => 'skip', 'message' => "clock_in sudah ada untuk $tanggal (di bawah jam 11 tetap absen masuk)"]);
            }

            $db->table('ci_timesheet')->insert([
                'company_id'           => $company_id,
                'employee_id'          => $employee_id,
                'attendance_date'      => $tanggal,
                'clock_in'             => $datetime_full,
                'clock_in_ip_address'  => 'fingerprint',
                'clock_out'            => '',
                'clock_out_ip_address' => '',
                'clock_in_out'         => 'in',
                'clock_in_latitude'    => '',
                'clock_in_longitude'   => '',
                'clock_out_latitude'   => '',
                'clock_out_longitude'  => '',
                'time_late'            => ($status === 'terlambat') ? $jam : '',
                'early_leaving'        => '',
                'overtime'             => '',
                'total_work'           => '',
                'total_rest'           => '',
                'attendance_status'    => $att_status,
            ]);

            return $this->response->setJSON([
                'status'      => 'inserted',
                'message'     => "clock_in $tanggal $jam berhasil disimpan",
                'employee_id' => $employee_id,
            ]);

        } elseif ($status === 'pulang') {

            $existing = $db->query(
                "SELECT * FROM ci_timesheet WHERE employee_id = ? AND attendance_date = ? LIMIT 1",
                [$employee_id, $tanggal]
            )->getRow();

            if ($existing && empty($existing->clock_out)) {
                // Hitung total_work
                $totalWork = '';
                if (!empty($existing->clock_in)) {
                    $in  = strtotime($existing->clock_in);
                    $out = strtotime($datetime_full);
                    if ($out > $in) {
                        $diff  = $out - $in;
                        $totalWork = floor($diff / 3600) . ':' . sprintf('%02d', floor(($diff % 3600) / 60));
                    }
                }

                $db->table('ci_timesheet')
                    ->where('time_attendance_id', $existing->time_attendance_id)
                    ->update([
                        'clock_out'            => $datetime_full,
                        'clock_out_ip_address' => 'fingerprint',
                        'clock_in_out'         => 'in-out',
                        'total_work'           => $totalWork,
                    ]);
                auto_check_overtime_from_attendance($employee_id, $tanggal, $existing->clock_in, $datetime_full);

                return $this->response->setJSON([
                    'status'     => 'updated',
                    'message'    => "clock_out $tanggal $jam berhasil, total=$totalWork",
                    'total_work' => $totalWork,
                ]);

            } elseif ($existing && !empty($existing->clock_out)) {
                return $this->response->setJSON(['status' => 'skip', 'message' => "clock_out sudah ada"]);
            } else {
                // Insert tanpa clock_in
                $db->table('ci_timesheet')->insert([
                    'company_id'           => $company_id,
                    'employee_id'          => $employee_id,
                    'attendance_date'      => $tanggal,
                    'clock_in'             => '',
                    'clock_in_ip_address'  => '',
                    'clock_out'            => $datetime_full,
                    'clock_out_ip_address' => 'fingerprint',
                    'clock_in_out'         => 'out',
                    'clock_in_latitude'    => '',
                    'clock_in_longitude'   => '',
                    'clock_out_latitude'   => '',
                    'clock_out_longitude'  => '',
                    'time_late'            => '',
                    'early_leaving'        => '',
                    'overtime'             => '',
                    'total_work'           => '',
                    'total_rest'           => '',
                    'attendance_status'    => 'present',
                ]);
                return $this->response->setJSON(['status' => 'inserted', 'message' => "clock_out only $tanggal $jam"]);
            }
        }

        return $this->response->setJSON(['status' => 'error', 'message' => 'Status tidak dikenali: ' . $status]);
    }

    /**
     * Push batch data sekaligus
     * POST /erp/finger-sync/push-batch
     * Body: { records: [{nisn, tanggal, jam, status}, ...] }
     */
    public function push_batch()
    {
        if (!$this->validateKey()) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $json    = $this->request->getJSON(true);
        $records = $json['records'] ?? [];

        if (empty($records)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tidak ada data']);
        }

        $results = [];
        foreach ($records as $rec) {
            $_POST['nisn']    = $rec['nisn']    ?? '';
            $_POST['tanggal'] = $rec['tanggal'] ?? '';
            $_POST['jam']     = $rec['jam']     ?? '';
            $_POST['status']  = $rec['status']  ?? '';
            
            // Proses satu per satu lewat push()
            $resp = $this->push()->getBody();
            $results[] = json_decode($resp, true);
        }

        $inserted = count(array_filter($results, fn($r) => $r['status'] === 'inserted'));
        $updated  = count(array_filter($results, fn($r) => $r['status'] === 'updated'));
        $skipped  = count(array_filter($results, fn($r) => $r['status'] === 'skip'));

        return $this->response->setJSON([
            'status'   => 'success',
            'message'  => "$inserted diinsert, $updated diupdate, $skipped diskip dari " . count($records) . " data",
            'inserted' => $inserted,
            'updated'  => $updated,
            'skipped'  => $skipped,
            'results'  => $results,
        ]);
    }


}
