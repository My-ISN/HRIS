<?php

namespace App\Libraries;

use Config\Database;

/**
 * Class OvertimeCalculator
 * Helper kalkulasi otomatis upah lembur karyawan berdasarkan jam overtime yang disetujui (#5983).
 *
 * Mengikuti standar regulasi ketenagakerjaan (Kepmenakertrans No. 102/2004 & PP 35/2021):
 * - Upah per jam = Gaji Pokok / 173
 * - Hari kerja biasa: Jam ke-1 dihitung 1.5x upah per jam, jam ke-2 dst dihitung 2.0x upah per jam.
 * - Hari libur (off day): Jam 1 s.d. 8 dihitung 2.0x upah per jam, jam ke-9 dihitung 3.0x upah per jam.
 */
class OvertimeCalculator
{
    /**
     * Hitung upah per jam dari gaji pokok
     */
    public static function calculateHourlyRate(float $basicSalary): float
    {
        if ($basicSalary <= 0) {
            return 20000.0; // Fallback default rate minimal jika belum diisi
        }
        return round($basicSalary / 173, 2);
    }

    /**
     * Parse string durasi 'HH:MM' ke desimal jam (cth '02:30' -> 2.5)
     */
    public static function parseHoursToDecimal(string $duration): float
    {
        $parts = explode(':', trim($duration));
        if (count($parts) === 2) {
            return (float)$parts[0] + ((float)$parts[1] / 60);
        }
        return (float)$duration;
    }

    /**
     * Hitung total upah lembur berdasarkan jam kerja dan status hari libur
     */
    public static function calculateWage(float $basicSalary, float $hours, bool $isHoliday = false): array
    {
        $hourlyRate = self::calculateHourlyRate($basicSalary);
        $totalWage = 0.0;

        if ($hours <= 0) {
            return [
                'hours'       => 0,
                'hourly_rate' => $hourlyRate,
                'total_wage'  => 0,
                'is_holiday'  => $isHoliday
            ];
        }

        if (!$isHoliday) {
            // Hari kerja biasa
            if ($hours <= 1.0) {
                $totalWage = $hours * 1.5 * $hourlyRate;
            } else {
                $firstHourWage = 1.0 * 1.5 * $hourlyRate;
                $remainingHours = $hours - 1.0;
                $remainingWage = $remainingHours * 2.0 * $hourlyRate;
                $totalWage = $firstHourWage + $remainingWage;
            }
        } else {
            // Hari libur / off day
            if ($hours <= 8.0) {
                $totalWage = $hours * 2.0 * $hourlyRate;
            } else {
                $first8Hours = 8.0 * 2.0 * $hourlyRate;
                $over8Hours = ($hours - 8.0) * 3.0 * $hourlyRate;
                $totalWage = $first8Hours + $over8Hours;
            }
        }

        return [
            'hours'       => round($hours, 2),
            'hourly_rate' => $hourlyRate,
            'total_wage'  => round($totalWage),
            'is_holiday'  => $isHoliday
        ];
    }

    /**
     * Hitung dan otomatis perbarui overtime_amount pada record ci_timesheet_request
     */
    public static function syncTimesheetOvertimeWage(int $timeRequestId): ?float
    {
        $db = Database::connect();
        $record = $db->table('ci_timesheet_request')->where('time_request_id', $timeRequestId)->get()->getRowArray();
        if (!$record) {
            return null;
        }

        $staffDetails = $db->table('ci_staff_details')->where('user_id', $record['staff_id'])->get()->getRowArray();
        if (!$staffDetails) {
            $staffDetails = $db->table('ci_erp_users_details')->where('user_id', $record['staff_id'])->get()->getRowArray();
        }

        $basicSalary = (float)($staffDetails['basic_salary'] ?? 0);
        $hours = self::parseHoursToDecimal($record['total_hours'] ?? '0');
        $isHoliday = strpos(strtolower($record['request_reason'] ?? ''), 'libur') !== false;

        $calc = self::calculateWage($basicSalary, $hours, $isHoliday);
        $amount = $calc['total_wage'];

        $db->table('ci_timesheet_request')
            ->where('time_request_id', $timeRequestId)
            ->update(['overtime_amount' => $amount]);

        return $amount;
    }
}
