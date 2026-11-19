<?php

namespace App\Libraries;

use Config\Database;

/**
 * Class LoanPenaltyCalculator
 * Service kalkulasi otomatis denda cicilan kasbon yang jatuh tempo (#5988).
 *
 * Menghitung denda penalti keterlambatan pembayaran/pelunasan cicilan kasbon & pinjaman:
 * - Toleransi keterlambatan (grace period): 3 hari kerja setelah tanggal gajian / cutoff.
 * - Rate denda default: 0.5% per hari keterlambatan atau flat nominal per hari.
 */
class LoanPenaltyCalculator
{
    const DEFAULT_GRACE_DAYS = 3;
    const DEFAULT_DAILY_RATE = 0.005; // 0.5% per hari
    const MIN_DAILY_PENALTY = 5000.0; // Rp 5.000 / hari

    /**
     * Hitung selisih hari keterlambatan dari tanggal jatuh tempo
     */
    public static function calculateLateDays(string $dueDate, ?string $currentDate = null): int
    {
        $now = $currentDate ? strtotime($currentDate) : time();
        $due = strtotime($dueDate);

        if (!$due || $now <= $due) {
            return 0;
        }

        $diffSeconds = $now - $due;
        $totalDays = (int)floor($diffSeconds / 86400);

        // Kurangi toleransi grace period
        $overdueDays = max(0, $totalDays - self::DEFAULT_GRACE_DAYS);
        return $overdueDays;
    }

    /**
     * Hitung total denda keterlambatan
     */
    public static function calculatePenalty(float $installmentAmount, int $lateDays, float $dailyRate = self::DEFAULT_DAILY_RATE): array
    {
        if ($lateDays <= 0 || $installmentAmount <= 0) {
            return [
                'installment_amount' => $installmentAmount,
                'late_days'          => 0,
                'penalty_rate'       => $dailyRate,
                'penalty_amount'     => 0.0,
                'total_payable'      => $installmentAmount
            ];
        }

        $ratePenalty = $installmentAmount * $dailyRate * $lateDays;
        $minPenalty = self::MIN_DAILY_PENALTY * $lateDays;
        $penaltyAmount = max($ratePenalty, $minPenalty);

        return [
            'installment_amount' => $installmentAmount,
            'late_days'          => $lateDays,
            'penalty_rate'       => $dailyRate,
            'penalty_amount'     => round($penaltyAmount),
            'total_payable'      => round($installmentAmount + $penaltyAmount)
        ];
    }

    /**
     * Cek dan hitung cicilan kasbon yang jatuh tempo untuk seorang karyawan
     */
    public static function checkOverdueAdvances(int $employeeId): array
    {
        $db = Database::connect();
        $advances = $db->table('ci_advance_salary')
            ->where('employee_id', $employeeId)
            ->where('status', 1) // Approved
            ->where('total_paid < advance_amount')
            ->get()->getResultArray();

        $overdueList = [];
        $currentMonth = date('Y-m');

        foreach ($advances as $adv) {
            // Jika bulan pengajuan sudah lewat dari bulan berjalan dan belum lunas
            if ($adv['month_year'] < $currentMonth) {
                $dueDate = date('Y-m-25', strtotime($adv['month_year'] . '-01'));
                $lateDays = self::calculateLateDays($dueDate);
                $remainingAmount = (float)$adv['advance_amount'] - (float)$adv['total_paid'];
                $installment = ((float)$adv['monthly_installment'] > 0) ? (float)$adv['monthly_installment'] : $remainingAmount;

                $penaltyCalc = self::calculatePenalty($installment, $lateDays);

                $overdueList[] = [
                    'advance_salary_id'  => $adv['advance_salary_id'],
                    'salary_type'        => $adv['salary_type'],
                    'month_year'         => $adv['month_year'],
                    'remaining_balance'  => $remainingAmount,
                    'monthly_installment'=> $installment,
                    'late_days'          => $lateDays,
                    'penalty_amount'     => $penaltyCalc['penalty_amount'],
                    'total_payable'      => $penaltyCalc['total_payable']
                ];
            }
        }

        return $overdueList;
    }
}
