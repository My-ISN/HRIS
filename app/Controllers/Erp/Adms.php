<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;

/**
 * ADMS Controller — ZKTeco Push Protocol
 * Endpoint untuk menerima data langsung dari mesin fingerprint ZKTeco X100C
 * 
 * Setting di mesin:
 *   Server Address : istanakomputer.com
 *   Server Port    : 80
 *   HTTPS Port     : 443
 *   URL            : /HRIS/iclock/cdata
 */
class Adms extends BaseController
{
    private $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * GET /iclock/debug — Cek apakah controller aktif dan lihat log terakhir
     */
    public function debug()
    {
        $logs = $this->db->table('ci_adms_devices')
            ->orderBy('last_seen', 'DESC')
            ->limit(20)
            ->get()->getResultArray();
        return $this->response->setJSON([
            'status'    => 'ADMS Controller Active',
            'time'      => date('Y-m-d H:i:s'),
            'logs'      => $logs,
        ]);
    }

    private function debugLog($msg)
    {
        try {
            $this->db->table('ci_adms_devices')->where('serial_number', 'DEBUG_LOG')->delete();
            $this->db->table('ci_adms_devices')->insert([
                'serial_number' => 'DEBUG_LOG',
                'ip_address'    => $msg,
                'last_seen'     => date('Y-m-d H:i:s'),
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {}
    }

    /**
     * GET /iclock/cdata — Handshake & registrasi device
     */
    public function cdata_get()
    {
        $sn       = $this->request->getGet('SN') ?? 'UNKNOWN';
        $pushver  = $this->request->getGet('pushver') ?? '';
        $options  = $this->request->getGet('options') ?? '';
        
        $this->debugLog("HANDSHAKE SN=$sn pushver=$pushver options=$options IP=" . $this->request->getIPAddress());

        // Simpan/update device
        try {
            $exist = $this->db->table('ci_adms_devices')
                ->where('serial_number', $sn)->countAllResults();
            if ($exist) {
                $this->db->table('ci_adms_devices')
                    ->where('serial_number', $sn)
                    ->update(['last_seen' => date('Y-m-d H:i:s'), 'ip_address' => $this->request->getIPAddress()]);
            } else {
                $this->db->table('ci_adms_devices')->insert([
                    'serial_number' => $sn,
                    'ip_address'    => $this->request->getIPAddress(),
                    'last_seen'     => date('Y-m-d H:i:s'),
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {}

        // Response format yang benar untuk X100C
        $serverTime = date('Y-m-d H:i:s');
        $body = "GET OPTION FROM: $sn\n";
        $body .= "ATTLOGStamp=9999\n";
        $body .= "OPERLOGStamp=9999\n";
        $body .= "ATTPHOTOStamp=9999\n";
        $body .= "ErrorDelay=30\n";
        $body .= "Delay=10\n";
        $body .= "TransTimes=00:00;14:05\n";
        $body .= "TransInterval=1\n";
        $body .= "TransFlag=TransData AttLog\tOpLog\tAttPhoto\tEnrollUser\tChgUser\tEnrollFP\tChgFP\tFPImz\n";
        $body .= "TimeZone=7\n";
        $body .= "Realtime=1\n";
        $body .= "Encrypt=0\n";
        $body .= "ServerVer=2.4.1 2015-04-14\n";
        $body .= "PushProtVer=2.4.1\n";
        $body .= "PushOptionsFlag=1\n";

        return $this->response
            ->setHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->setHeader('Connection', 'close')
            ->setBody($body);
    }

    /**
     * POST /iclock/cdata — Terima data absensi dari device
     */
    public function cdata_post()
    {
        $sn      = $this->request->getGet('SN') ?? 'UNKNOWN';
        $table   = $this->request->getGet('table') ?? '';
        $cmd     = $this->request->getGet('c') ?? '';
        $rawBody = $this->request->getBody();
        
        $this->debugLog("POST SN=$sn table=$table cmd=$cmd body=" . substr($rawBody, 0, 300));

        // Update last_seen device
        try {
            $this->db->table('ci_adms_devices')
                ->where('serial_number', $sn)
                ->update(['last_seen' => date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {}

        // Handle registry/options
        if ($cmd === 'registry' || strtoupper($table) === 'OPTIONS') {
            return $this->response
                ->setHeader('Content-Type', 'text/plain')
                ->setBody("OK\n");
        }

        // Hanya proses ATTLOG
        if (strtoupper($table) !== 'ATTLOG') {
            return $this->response
                ->setHeader('Content-Type', 'text/plain')
                ->setBody("OK: $table\n");
        }

        // Parse ATTLOG — X100C format: PIN=1001 DateTime=2024-01-15 08:30:00 Verified=1 Status=0
        // atau format lama: PIN\tDateTime\tStatus\tVerify
        $lines    = explode("\n", trim($rawBody));
        $inserted = 0;
        $skipped  = 0;
        $errors   = 0;

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // Coba parse format key=value (X100C baru)
            if (strpos($line, 'PIN=') !== false) {
                preg_match('/PIN=(\S+)/', $line, $mPin);
                preg_match('/DateTime=(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/', $line, $mDt);
                preg_match('/Status=(\d+)/', $line, $mStatus);
                $pin      = $mPin[1] ?? '';
                $datetime = $mDt[1] ?? '';
                $status   = (int)($mStatus[1] ?? 0);
            } else {
                // Format lama: tab atau spasi ganda
                $parts    = preg_split('/\t|\s{2,}/', $line);
                $pin      = trim($parts[0] ?? '');
                $datetime = trim($parts[1] ?? '');
                $status   = (int)trim($parts[2] ?? 0);
            }
            // Status: 0=Check In, 1=Check Out, 2=Break Out, 3=Break In, 4=OT In, 5=OT Out

            if (empty($pin) || empty($datetime)) continue;

            // Parse tanggal dan jam
            $dtParts = explode(' ', $datetime);
            if (count($dtParts) < 2) continue;
            $tanggal = $dtParts[0]; // 2024-01-15
            $jam     = $dtParts[1]; // 08:30:00

            // Validasi format tanggal
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) continue;

            // Cari employee berdasarkan fingerprint PIN
            $user = null;
            try {
                $user = $this->db->query(
                    "SELECT u.user_id, u.company_id 
                     FROM ci_erp_users u 
                     JOIN ci_erp_users_details d ON u.user_id = d.user_id 
                     WHERE (d.employee_id = ? OR u.user_id = ? OR u.username = ?) AND u.is_active = 1 LIMIT 1",
                    [$pin, $pin, $pin]
                )->getRow();
            } catch (\Throwable $e) {
                log_message('error', "[ADMS] User lookup error PIN=$pin: " . $e->getMessage());
            }

            if (!$user) {
                log_message('warning', "[ADMS] PIN=$pin tidak ditemukan");
                $errors++;
                continue;
            }

            $employeeId = $user->user_id;
            $companyId  = $user->company_id ?? 2;

            try {
                // Cek apakah sudah ada record untuk tanggal ini
                $existing = $this->db->query(
                    "SELECT time_attendance_id, clock_in, clock_out, break_out, break_in FROM ci_timesheet 
                     WHERE employee_id = ? AND attendance_date = ? LIMIT 1",
                    [$employeeId, $tanggal]
                )->getRow();

                $isBeforeEleven = ($jam < '11:00:00');

                if (!$existing) {
                    // Record belum ada -> Insert clock_in baru
                    $this->db->table('ci_timesheet')->insert([
                        'employee_id'          => $employeeId,
                        'company_id'           => $companyId,
                        'attendance_date'      => $tanggal,
                        'clock_in'             => $datetime,
                        'clock_in_ip_address'  => 'fingerprint-adms',
                        'clock_out'            => '',
                        'clock_out_ip_address' => '',
                        'clock_in_out'         => 'in',
                        'attendance_status'    => 'present',
                        'created_at'           => date('Y-m-d H:i:s'),
                    ]);
                    $inserted++;
                    log_message('info', "[ADMS] INSERT clock_in PIN=$pin employee=$employeeId tanggal=$tanggal jam=$jam");
                } else {
                    $existingClockIn = $existing->clock_in;

                    // JIKA TAP DI BAWAH JAM 11:00
                    // Walaupun tap 2x / 10x (misal jam 09:00 dan 09:01), tetap dihitung sebagai Absen Masuk
                    // dan TIDAK BOLEH masuk ke clock_out atau break_out (istirahat)
                    if ($isBeforeEleven) {
                        if (empty($existingClockIn) || $existingClockIn == '0000-00-00 00:00:00') {
                            $this->db->table('ci_timesheet')
                                ->where('time_attendance_id', $existing->time_attendance_id)
                                ->update([
                                    'clock_in'            => $datetime,
                                    'clock_in_ip_address' => 'fingerprint-adms',
                                    'clock_in_out'        => 'in',
                                    'updated_at'          => date('Y-m-d H:i:s'),
                                ]);
                            $inserted++;
                            log_message('info', "[ADMS] UPDATE clock_in (sebelum jam 11) PIN=$pin employee=$employeeId tanggal=$tanggal jam=$jam");
                        } else {
                            // Sudah ada clock_in sebelumnya, pertahankan clock_in awal dan abaikan tap duplikat
                            $skipped++;
                            log_message('info', "[ADMS] SKIP tap berulang sebelum jam 11 (tetap absen masuk) PIN=$pin employee=$employeeId tanggal=$tanggal jam=$jam");
                        }
                    } else {
                        // SETELAH JAM 11:00 KE ATAS (jam >= 11:00:00)
                        if (empty($existingClockIn) || $existingClockIn == '0000-00-00 00:00:00') {
                            // Belum ada clock in hari ini, isi sebagai clock in masuk siang
                            $this->db->table('ci_timesheet')
                                ->where('time_attendance_id', $existing->time_attendance_id)
                                ->update([
                                    'clock_in'            => $datetime,
                                    'clock_in_ip_address' => 'fingerprint-adms',
                                    'clock_in_out'        => 'in',
                                    'updated_at'          => date('Y-m-d H:i:s'),
                                ]);
                            $inserted++;
                            log_message('info', "[ADMS] UPDATE clock_in (setelah jam 11) PIN=$pin employee=$employeeId tanggal=$tanggal jam=$jam");
                        } elseif ($datetime > $existingClockIn) {
                            if ($status === 2) {
                                // Status 2 = Break Out (Mulai Istirahat)
                                if (empty($existing->break_out)) {
                                    $this->db->table('ci_timesheet')
                                        ->where('time_attendance_id', $existing->time_attendance_id)
                                        ->update([
                                            'break_out'  => $datetime,
                                            'updated_at' => date('Y-m-d H:i:s'),
                                        ]);
                                    $inserted++;
                                    log_message('info', "[ADMS] UPDATE break_out PIN=$pin employee=$employeeId tanggal=$tanggal jam=$jam");
                                } else {
                                    $skipped++;
                                }
                            } elseif ($status === 3) {
                                // Status 3 = Break In (Selesai Istirahat)
                                if (!empty($existing->break_out) && empty($existing->break_in)) {
                                    $breakOut = $existing->break_out;
                                    $diff = strtotime($datetime) - strtotime($breakOut);
                                    $totalRest = gmdate('H:i', max(0, $diff));

                                    $this->db->table('ci_timesheet')
                                        ->where('time_attendance_id', $existing->time_attendance_id)
                                        ->update([
                                            'break_in'   => $datetime,
                                            'total_rest' => $totalRest,
                                            'updated_at' => date('Y-m-d H:i:s'),
                                        ]);
                                    $inserted++;
                                    log_message('info', "[ADMS] UPDATE break_in PIN=$pin employee=$employeeId tanggal=$tanggal jam=$jam total_rest=$totalRest");
                                } else {
                                    $skipped++;
                                }
                            } else {
                                // Status 0/1 atau tap checkout normal
                                $existingClockOut = $existing->clock_out;
                                if (empty($existingClockOut) || $datetime > $existingClockOut) {
                                    $cin  = date_create($existingClockIn);
                                    $cout = date_create($datetime);
                                    $interval = date_diff($cin, $cout);
                                    $totalWork = $interval->format('%h:%i');

                                    $this->db->table('ci_timesheet')
                                        ->where('time_attendance_id', $existing->time_attendance_id)
                                        ->update([
                                            'clock_out'            => $datetime,
                                            'clock_out_ip_address' => 'fingerprint-adms',
                                            'clock_in_out'         => 'in-out',
                                            'total_work'           => $totalWork,
                                            'updated_at'           => date('Y-m-d H:i:s'),
                                        ]);
                                    auto_check_overtime_from_attendance($employeeId, $tanggal, $existingClockIn, $datetime);
                                    $inserted++;
                                    log_message('info', "[ADMS] UPDATE clock_out PIN=$pin employee=$employeeId tanggal=$tanggal jam=$jam total_work=$totalWork");
                                } else {
                                    $skipped++;
                                }
                            }
                        } else {
                            $skipped++;
                        }
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', "[ADMS] Timesheet save error PIN=$pin: " . $e->getMessage());
                $errors++;
            }
        }

        log_message('info', "[ADMS] ATTLOG selesai SN=$sn inserted=$inserted skipped=$skipped errors=$errors");

        // Response wajib ke device
        return $this->response
            ->setHeader('Content-Type', 'text/plain')
            ->setBody("OK: $inserted\n");
    }

    /**
     * GET /iclock/getrequest — Device ambil command dari server
     * Device poll endpoint ini untuk command (lock/unlock dll)
     */
    public function getrequest()
    {
        $sn = $this->request->getGet('SN') ?? 'UNKNOWN';
        log_message('info', "[ADMS] getrequest dari SN=$sn");

        // Tidak ada command, balas kosong
        return $this->response
            ->setHeader('Content-Type', 'text/plain')
            ->setBody("OK\n");
    }

    /**
     * POST /iclock/devicecmd — Device konfirmasi eksekusi command
     */
    public function devicecmd()
    {
        $sn = $this->request->getGet('SN') ?? 'UNKNOWN';
        log_message('info', "[ADMS] devicecmd dari SN=$sn");
        return $this->response
            ->setHeader('Content-Type', 'text/plain')
            ->setBody("OK\n");
    }
}
