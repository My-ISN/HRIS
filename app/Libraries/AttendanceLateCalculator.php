<?php

namespace App\Libraries;

use App\Models\UsersModel;
use App\Models\StaffdetailsModel;

/**
 * Service Helper Kalkulasi Menit Keterlambatan Check-in Absensi
 * Menghitung selisih jam masuk aktual terhadap jadwal shift kerja (ci_office_shifts).
 */
class AttendanceLateCalculator
{
    /** Default jam masuk jika shift tidak terdaftar (08:00:00) */
    public const DEFAULT_SHIFT_IN = '08:00:00';

    /**
     * Hitung keterlambatan berdasarkan waktu clock-in dan waktu shift in.
     *
     * @param string $clockInTime        Format H:i:s atau H:i (contoh: '08:25:00')
     * @param string $shiftInTime        Format H:i:s atau H:i (contoh: '08:00:00')
     * @param int    $gracePeriodMinutes Toleransi keterlambatan dalam menit (default: 0)
     * @return array
     */
    public static function calculate(string $clockInTime, string $shiftInTime = self::DEFAULT_SHIFT_IN, int $gracePeriodMinutes = 0): array
    {
        $clockInTs = strtotime('1970-01-01 ' . date('H:i:s', strtotime($clockInTime)));
        $shiftInTs = strtotime('1970-01-01 ' . date('H:i:s', strtotime($shiftInTime)));

        $diffSeconds = $clockInTs - $shiftInTs;
        $diffMinutes = (int) floor($diffSeconds / 60);

        // Pertimbangkan grace period (toleransi)
        $effectiveMinutesLate = max(0, $diffMinutes - $gracePeriodMinutes);
        $isLate = $effectiveMinutesLate > 0;

        $hours = (int) floor($effectiveMinutesLate / 60);
        $mins  = $effectiveMinutesLate % 60;

        if ($hours > 0 && $mins > 0) {
            $formatted = "{$hours}j {$mins}m";
        } elseif ($hours > 0) {
            $formatted = "{$hours} jam";
        } elseif ($mins > 0) {
            $formatted = "{$mins} menit";
        } else {
            $formatted = 'Tepat Waktu';
        }

        return [
            'is_late'             => $isLate,
            'minutes_late'        => $effectiveMinutesLate,
            'hours_late'          => round($effectiveMinutesLate / 60, 2),
            'formatted'           => $formatted,
            'clock_in'            => date('H:i:s', strtotime($clockInTime)),
            'shift_in'            => date('H:i:s', strtotime($shiftInTime)),
            'grace_period'        => $gracePeriodMinutes,
        ];
    }

    /**
     * Dapatkan jam masuk shift karyawan dari database berdasarkan tanggal hari kerja.
     *
     * @param int    $employeeId
     * @param string $date       Format Y-m-d
     * @return string Jam masuk H:i:s
     */
    public static function getShiftInForEmployee(int $employeeId, string $date): string
    {
        try {
            $db = \Config\Database::connect();
            $detail = $db->table('ci_erp_users_details')
                ->select('office_shift_id')
                ->where('user_id', $employeeId)
                ->get()->getRowArray();

            $shiftId = (int)($detail['office_shift_id'] ?? 0);
            if ($shiftId <= 0) {
                return self::DEFAULT_SHIFT_IN;
            }

            $shift = $db->table('ci_office_shifts')
                ->where('office_shift_id', $shiftId)
                ->get()->getRowArray();

            if (!$shift) {
                return self::DEFAULT_SHIFT_IN;
            }

            // Dapatkan nama hari dalam bahasa inggris lowercase (monday, tuesday, dst)
            $dayName = strtolower(date('l', strtotime($date)));
            $colName = $dayName . '_in_time';

            $inTime = !empty($shift[$colName]) ? trim($shift[$colName]) : '';
            return !empty($inTime) ? date('H:i:s', strtotime($inTime)) : self::DEFAULT_SHIFT_IN;
        } catch (\Throwable $e) {
            return self::DEFAULT_SHIFT_IN;
        }
    }

    /**
     * Hitung keterlambatan absensi otomatis untuk karyawan pada tanggal tertentu.
     */
    public static function calculateForAttendance(int $employeeId, string $date, string $clockInTime, int $gracePeriodMinutes = 0): array
    {
        $shiftIn = self::getShiftInForEmployee($employeeId, $date);
        $result  = self::calculate($clockInTime, $shiftIn, $gracePeriodMinutes);
        $result['employee_id']     = $employeeId;
        $result['attendance_date'] = $date;
        return $result;
    }
}
