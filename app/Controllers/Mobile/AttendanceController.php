<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class AttendanceController extends BaseMobileController
{
    public function get_attendance()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        try {
            $userId = (int)$this->request->getGet('user_id');
            $month = (int)$this->request->getGet('month'); // 1-12
            $year = (int)$this->request->getGet('year'); // e.g., 2026

            if (!$userId || !$month || !$year) {
                return $this->respond(['status' => false, 'message' => 'Parameter tidak lengkap'], 400);
            }

            $db = \Config\Database::connect();

            // Format month for SQL check: '2026-03-%'
            $monthStr = str_pad($month, 2, '0', STR_PAD_LEFT);
            $datePattern = "{$year}-{$monthStr}-%";

            $records = $db->table('ci_timesheet')
                ->where('employee_id', $userId)
                ->like('attendance_date', $datePattern, 'after')
                ->orderBy('attendance_date', 'ASC')
                ->get()
                ->getResultArray();

            $summary = [
                'present' => 0,
                'absent' => 0,
                'late' => 0,
                'leave' => 0,
                'early_leave' => 0,
                'total_days' => cal_days_in_month(CAL_GREGORIAN, $month, $year)
            ];

            $totalRestSeconds = 0;
            $attendanceList = [];
            foreach ($records as $row) {
                $status = $row['attendance_status'];

                if ($status == 'Present') $summary['present']++;
                else if ($status == 'Absent') $summary['absent']++;
                else if ($status == 'Leave') $summary['leave']++;

                $isLate = (!empty($row['time_late']) && $row['time_late'] != '00:00');
                if ($isLate) {
                    $summary['late']++;
                }

                $isEarly = (!empty($row['early_leaving']) && $row['early_leaving'] != '00:00');
                if ($isEarly) {
                    $summary['early_leave']++;
                }

                // Sum total rest
                if (!empty($row['total_rest']) && $row['total_rest'] != '00:00') {
                    $rest_parts = explode(':', $row['total_rest']);
                    if (count($rest_parts) >= 2) {
                        $totalRestSeconds += ($rest_parts[0] * 3600) + ($rest_parts[1] * 60);
                    }
                }

                $attendanceList[] = [
                    'date' => $row['attendance_date'],
                    'clock_in' => ($row['clock_in'] && $row['clock_in'] != '-') ? date('H:i', strtotime($row['clock_in'])) : '-',
                    'clock_out' => ($row['clock_out'] && $row['clock_out'] != '-') ? date('H:i', strtotime($row['clock_out'])) : '-',
                    'attendance_status' => $status,
                    'status' => $status,
                    'is_late' => $isLate,
                    'late_time' => $row['time_late'],
                    'is_early' => (!empty($row['early_leaving']) && $row['early_leaving'] != '00:00'),
                    'early_time' => $row['early_leaving'],
                    'total_work' => $row['total_work'],
                    'total_rest' => $row['total_rest']
                ];
            }
            $h = floor($totalRestSeconds / 3600);
            $m = floor(($totalRestSeconds % 3600) / 60);
            if ($totalRestSeconds == 0) {
                $summary['total_rest'] = "0 jam";
            } else {
                $res = [];
                if ($h > 0) $res[] = "$h jam";
                if ($m > 0) $res[] = "$m menit";
                $summary['total_rest'] = implode(' ', $res);
            }

            // Get Holidays from JSON
            $holidays = [];
            $holiday_path = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'holidays.json';

            if (file_exists($holiday_path)) {
                $holiday_json = file_get_contents($holiday_path);
                $holidays = json_decode($holiday_json, true) ?: [];
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'summary' => $summary,
                    'records' => $attendanceList,
                    'holidays' => $holidays
                ]
            ], 200);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => false,
                'message' => 'Server Error: ' . $e->getMessage()
            ], 500);
        }
    }


    public function clock_in()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        // Clear anything in the buffer
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        try {
            $userId = (int)$this->request->getPost('user_id');
            $companyId = (int)$this->request->getPost('company_id');

            if (!$userId || !$companyId) {
                return $this->respond(['status' => false, 'message' => 'Parameter tidak lengkap'], 400);
            }

            $db = \Config\Database::connect();
            $now = date('Y-m-d H:i:s');
            $today = date('Y-m-d');
            $time = date('H:i');

            // Find staff details and shift
            $staff = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRow();
            if (!$staff) return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);

            // Fetch company_id from staff if not provided from mobile
            if (!$companyId && isset($staff->company_id)) {
                $companyId = $staff->company_id;
            }

            if (!$companyId) {
                return $this->respond(['status' => false, 'message' => 'Gagal mendapatkan data perusahaan. Silakan login kembali.'], 400);
            }

            $staffDetails = $db->table('ci_erp_users_details')->where('user_id', $userId)->get()->getRow();
            $shiftId = $staffDetails ? $staffDetails->office_shift_id : 0;
            $shift = $db->table('ci_office_shifts')->where('office_shift_id', $shiftId)->get()->getRow();

            if (!$shift) return $this->respond(['status' => false, 'message' => 'Shift tidak ditemukan'], 404);

            // Validasi pencegahan double check-in masuk pada tanggal yang sama tanpa checkout (#5984)
            $existingActive = $db->table('ci_timesheet')
                ->where('employee_id', $userId)
                ->where('attendance_date', $today)
                ->where('clock_in_out', '0')
                ->orderBy('time_attendance_id', 'DESC')
                ->get()->getRow();

            if ($existingActive) {
                return $this->respond([
                    'status' => false,
                    'message' => 'Anda sudah melakukan absensi masuk hari ini pada ' . date('H:i', strtotime($existingActive->clock_in)) . '. Silakan lakukan clock out terlebih dahulu jika ingin berganti sesi absensi.'
                ], 400);
            }

            // Calculate lateness
            $lateTime = '00:00';
            $dayName = strtolower(date('l'));
            $field = "{$dayName}_in_time";
            $shiftIn = $shift->$field ?? $shift->monday_in_time;

            if ($time > $shiftIn) {
                $lateSeconds = strtotime($time) - strtotime($shiftIn);
                $lateTime = gmdate('H:i', $lateSeconds);
            }

            $timesheetModel = new \App\Models\TimesheetModel();
            $data = [
                'company_id' => $companyId,
                'employee_id' => $userId,
                'attendance_date' => $today,
                'clock_in' => $now,
                'clock_in_ip_address' => $this->request->getIPAddress(),
                'clock_out' => '',
                'clock_out_ip_address' => '',
                'clock_in_out' => '0',
                'clock_in_latitude' => '1', // Default or from request if available
                'clock_in_longitude' => '1',
                'clock_out_latitude' => '',
                'clock_out_longitude' => '',
                'attendance_status' => 'Present',
                'time_late' => $lateTime,
                'early_leaving' => '00:00',
                'overtime' => '00:00',
                'total_work' => '00:00',
                'total_rest' => '00:00'
            ];

            $timesheetModel->insert($data);

            // SEND PUSH NOTIFICATION
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $userId)->get()->getResultArray();
            if (!empty($tokens)) {
                $fcmTokens = array_column($tokens, 'fcm_token');
                $title = "Absensi Berhasil";
                $body = "Telah masuk pukul $time. Selamat bekerja!";
                self::send_push($fcmTokens, $title, $body, ['type' => 'attendance_in']);
            }

            return $this->respond([
                'status' => true,
                'message' => "Berhasil absen masuk pada pukul $time."
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }


    public function clock_break()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        // Clear anything in the buffer
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        try {
            $userId = (int)$this->request->getPost('user_id');

            if (!$userId) {
                return $this->respond(['status' => false, 'message' => 'Parameter tidak lengkap'], 400);
            }

            $db = \Config\Database::connect();
            $now = date('Y-m-d H:i:s');
            $time = date('H:i');

            // Find active attendance for today
            $today = date('Y-m-d');
            $record = $db->table('ci_timesheet')
                ->where('employee_id', $userId)
                ->where('attendance_date', $today)
                ->orderBy('time_attendance_id', 'DESC')
                ->get()
                ->getRow();

            if (!$record) {
                return $this->respond(['status' => false, 'message' => 'Anda belum melakukan absen masuk hari ini.'], 404);
            }

            if ($record->clock_out != '' && $record->clock_out != NULL) {
                return $this->respond(['status' => false, 'message' => 'Anda sudah melakukan absen pulang.'], 400);
            }

            $timesheetModel = new \App\Models\TimesheetModel();

            // Logic: Start Break if break_out is empty
            if (empty($record->break_out)) {
                $timesheetModel->update($record->time_attendance_id, [
                    'break_out' => $now
                ]);
                return $this->respond([
                    'status' => true,
                    'message' => "Selamat istirahat! Istirahat dimulai pukul $time."
                ], 200);
            }
            // End Break if break_in is empty
            else if (empty($record->break_in)) {
                $breakIn = $now;
                $breakOut = $record->break_out;

                $diff = strtotime($breakIn) - strtotime($breakOut);
                $totalRest = gmdate('H:i', max(0, $diff));

                $timesheetModel->update($record->time_attendance_id, [
                    'break_in' => $breakIn,
                    'total_rest' => $totalRest
                ]);

                return $this->respond([
                    'status' => true,
                    'message' => "Istirahat selesai pukul $time. Total istirahat: $totalRest."
                ], 200);
            } else {
                return $this->respond(['status' => false, 'message' => 'Anda sudah menyelesaikan istirahat hari ini.'], 400);
            }
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }


    public function clock_out()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        // Clear anything in the buffer
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        try {
            $userId = (int)$this->request->getPost('user_id');

            if (!$userId) {
                return $this->respond(['status' => false, 'message' => 'Parameter tidak lengkap'], 400);
            }

            $db = \Config\Database::connect();
            $now = date('Y-m-d H:i:s');
            $time = date('H:i');

            // Find the most recent open record (Empty clock_out) within last 24 hours
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $record = $db->table('ci_timesheet')
                ->where('employee_id', $userId)
                ->where("(clock_out = '' OR clock_out IS NULL)")
                ->where("attendance_date >=", $yesterday)
                ->orderBy('time_attendance_id', 'DESC')
                ->get()
                ->getRow();

            if (!$record) {
                return $this->respond(['status' => false, 'message' => 'Tidak ada rekaman absen masuk yang aktif.'], 404);
            }

            // Calculate total rest time
            $totalRestSeconds = 0;
            $breakOut = $record->break_out;
            $breakIn = $record->break_in;
            $earlyLeaving = '00:00';

            // Get Shift Info to check if it's early leaving
            $staffDetails = $db->table('ci_erp_users_details')->where('user_id', $userId)->get()->getRow();
            if ($staffDetails && $staffDetails->office_shift_id) {
                $shift = $db->table('ci_office_shifts')->where('office_shift_id', $staffDetails->office_shift_id)->get()->getRow();
                if ($shift) {
                    $dayName = strtolower(date('l'));
                    $outField = "{$dayName}_out_time";
                    $shiftOutTime = $shift->$outField ?? $shift->monday_out_time;

                    $currentTimeOnly = date('H:i');
                    if ($currentTimeOnly < $shiftOutTime) {
                        $earlyDiff = strtotime($shiftOutTime) - strtotime($currentTimeOnly);
                        $earlyLeaving = gmdate('H:i', max(0, $earlyDiff));
                    }
                }
            }

            $updateData = [
                'clock_out' => $now,
                'clock_out_ip_address' => $this->request->getIPAddress(),
                'clock_out_latitude' => '1',
                'clock_out_longitude' => '1',
                'early_leaving' => $earlyLeaving
            ];

            if (!empty($breakOut)) {
                if (empty($breakIn)) {
                    // Auto-close break if forgotten
                    $breakIn = $now;
                    $totalRestSeconds = strtotime($breakIn) - strtotime($breakOut);
                    $updateData['break_in'] = $breakIn;
                    $updateData['total_rest'] = gmdate('H:i', max(0, $totalRestSeconds));
                } else {
                    $totalRestSeconds = strtotime($breakIn) - strtotime($breakOut);
                }
            }

            // Calculate net working hours (Total - Rest)
            $clockInTs = strtotime($record->clock_in);
            $clockOutTs = strtotime($now);
            $totalDurationSeconds = $clockOutTs - $clockInTs;
            $netWorkSeconds = max(0, $totalDurationSeconds - $totalRestSeconds);
            $totalWork = gmdate('H:i', $netWorkSeconds);

            $updateData['total_work'] = $totalWork;

            $timesheetModel = new \App\Models\TimesheetModel();
            $timesheetModel->update($record->time_attendance_id, $updateData);

            // Cek & buat pengajuan lembur otomatis jika di luar jam operasional (Perlu ACC Admin)
            auto_check_overtime_from_attendance($userId, $record->attendance_date, $record->clock_in, $now);

            // SEND PUSH NOTIFICATION
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $userId)->get()->getResultArray();
            if (!empty($tokens)) {
                $fcmTokens = array_column($tokens, 'fcm_token');
                $title = "Absensi Berhasil";
                $body = "Telah pulang pukul $time. Total kerja: $totalWork jam.";
                self::send_push($fcmTokens, $title, $body, ['type' => 'attendance_out']);
            }

            return $this->respond([
                'status' => true,
                'message' => "Berhasil absen pulang pada pukul $time. Total kerja: $totalWork jam."
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint API sisa kuota dan hak cuti tahunan karyawan (#5980)
     */
    public function get_leave_quota()
    {
        try {
            $userId = $this->request->getGet('user_id') ?? $this->request->getVar('user_id');
            if (!$userId) {
                return $this->respond(['status' => false, 'message' => 'user_id wajib diisi'], 400);
            }

            helper(['main_helper', 'leave_quota_helper']);
            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRow();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User tidak ditemukan'], 404);
            }

            $companyId = ($user->user_type === 'staff') ? ($user->company_id ?? $userId) : $userId;

            $constantsModel = new \App\Models\ConstantsModel();
            $leaveTypes = $constantsModel->where('type', 'leave_type')->findAll();

            $quotaList = [];
            $totalQuota = 0;
            $totalUsed = 0;
            $totalRemaining = 0;

            foreach ($leaveTypes as $type) {
                $typeId = (int)$type['constants_id'];
                $fallback = (int)($type['field_one'] ?? 12);
                $quota = get_leave_quota((int)$userId, $typeId, $fallback);
                $used = (int)count_employee_leave((int)$userId, $typeId);
                $remaining = max(0, $quota - $used);

                $quotaList[] = [
                    'leave_type_id'   => $typeId,
                    'leave_type_name' => $type['category_name'],
                    'quota'           => $quota,
                    'used'            => $used,
                    'remaining'       => $remaining
                ];

                $totalQuota += $quota;
                $totalUsed += $used;
                $totalRemaining += $remaining;
            }

            return $this->respond([
                'status'  => true,
                'message' => 'Data kuota cuti berhasil diambil',
                'data'    => [
                    'summary' => [
                        'total_quota'     => $totalQuota,
                        'total_used'      => $totalUsed,
                        'total_remaining' => $totalRemaining
                    ],
                    'details' => $quotaList
                ]
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint API rekapitulasi kehadiran bulanan karyawan (#5982)
     */
    public function get_monthly_attendance_summary()
    {
        try {
            $userId = $this->request->getGet('user_id') ?? $this->request->getVar('user_id');
            if (!$userId) {
                return $this->respond(['status' => false, 'message' => 'user_id wajib diisi'], 400);
            }

            $month = $this->request->getGet('month') ?? date('Y-m');
            $db = \Config\Database::connect();

            $records = $db->table('ci_timesheet')
                ->where('employee_id', $userId)
                ->like('attendance_date', $month, 'after')
                ->orderBy('attendance_date', 'ASC')
                ->get()->getResult();

            $presentCount = 0;
            $lateCount = 0;
            $totalLateMinutes = 0;
            $totalWorkSeconds = 0;

            foreach ($records as $r) {
                $presentCount++;
                if (!empty($r->time_late) && $r->time_late !== '00:00') {
                    $lateCount++;
                    $parts = explode(':', $r->time_late);
                    if (count($parts) === 2) {
                        $totalLateMinutes += ((int)$parts[0] * 60) + (int)$parts[1];
                    }
                }
                if (!empty($r->total_work)) {
                    $parts = explode(':', $r->total_work);
                    if (count($parts) === 2) {
                        $totalWorkSeconds += ((int)$parts[0] * 3600) + ((int)$parts[1] * 60);
                    }
                }
            }

            // Total cuti / izin pada bulan tersebut
            $leaves = $db->table('ci_leave_applications')
                ->where('employee_id', $userId)
                ->where('status', 2)
                ->groupStart()
                    ->like('from_date', $month, 'after')
                    ->orLike('to_date', $month, 'after')
                ->groupEnd()
                ->get()->getResult();

            $totalLeaveDays = 0;
            foreach ($leaves as $lv) {
                $diff = (strtotime($lv->to_date) - strtotime($lv->from_date)) / 86400;
                $totalLeaveDays += max(1, (int)round($diff) + 1);
            }

            $totalWorkHours = sprintf('%02d:%02d', floor($totalWorkSeconds / 3600), floor(($totalWorkSeconds % 3600) / 60));

            return $this->respond([
                'status'  => true,
                'message' => 'Rekapitulasi kehadiran bulan ' . $month . ' berhasil diambil',
                'data'    => [
                    'period'             => $month,
                    'total_present_days'=> $presentCount,
                    'total_late_days'   => $lateCount,
                    'total_late_minutes'=> $totalLateMinutes,
                    'total_work_hours'  => $totalWorkHours,
                    'total_leave_days'  => $totalLeaveDays,
                    'history'           => $records
                ]
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}
