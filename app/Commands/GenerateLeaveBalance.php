<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\I18n\Time;
use App\Models\LeavePolicyModel;
use App\Models\LeaveBalanceModel;
use App\Models\StaffdetailsModel;
use App\Models\UsersModel;

/**
 * Generate / refresh leave_balance rows for every employee who is eligible
 * under a configured leave_policy.
 *
 * Run this DAILY via cron (not just 1x per year):
 *   php spark leave:generate-balance
 *
 * Running it daily (instead of only on 1 Jan) is what lets a new employee
 * who only *becomes* eligible mid-year (masa kerja hits the policy minimum
 * on some random date) get their prorated balance the day they qualify,
 * without waiting for the next 1 Jan run.
 *
 * The unique key on leave_balance(employee_id, leave_type_id, tahun) makes
 * this safe to re-run every day - an employee who already has a row for
 * the current year is simply skipped.
 *
 * Suggested crontab (once a day, e.g. 01:00):
 *   0 1 * * * php /path-to-app/spark leave:generate-balance >> /path-to-app/writable/logs/leave_cron.log 2>&1
 */
class GenerateLeaveBalance extends BaseCommand
{
    protected $group       = 'Leave';
    protected $name        = 'leave:generate-balance';
    protected $description = 'Generate/refresh annual leave balances for employees based on join date and leave_policy rules.';

    public function run(array $params)
    {
        $policyModel  = new LeavePolicyModel();
        $balanceModel = new LeaveBalanceModel();
        $detailsModel = new StaffdetailsModel();
        $usersModel   = new UsersModel();

        $today        = Time::now();
        $currentYear  = (int) $today->format('Y');

        $policies = $policyModel->findAll();

        if (empty($policies)) {
            CLI::write('Belum ada leave_policy yang dikonfigurasi. Tidak ada yang diproses.', 'yellow');
            return;
        }

        $totalGenerated = 0;

        foreach ($policies as $policy) {
            $employees = $usersModel
                ->where('company_id', $policy['company_id'])
                ->where('user_type', 'staff')
                ->findAll();

            foreach ($employees as $emp) {
                $detail = $detailsModel->where('user_id', $emp['user_id'])->first();

                if (!$detail || empty($detail['date_of_joining'])) {
                    continue; // tidak ada tanggal masuk, skip
                }

                // sudah punya balance tahun ini? -> idempoten, tidak generate ulang
                $exists = $balanceModel
                    ->where('employee_id', $emp['user_id'])
                    ->where('leave_type_id', $policy['leave_type_id'])
                    ->where('tahun', $currentYear)
                    ->first();

                if ($exists) {
                    continue;
                }

                $joinDate     = Time::parse($detail['date_of_joining']);
                $monthsWorked = $this->monthsBetween($joinDate, $today);

                if ($monthsWorked < (int) $policy['min_masa_kerja_bulan']) {
                    continue; // belum genap masa kerja minimum -> belum eligible
                }

                $eligibleDate        = $joinDate->addMonths((int) $policy['min_masa_kerja_bulan']);
                $isFirstEligibleYear = ((int) $eligibleDate->format('Y')) === $currentYear;

                if ($isFirstEligibleYear && (int) $policy['prorate_tahun_pertama'] === 1) {
                    // prorata: sisa bulan kalender sejak bulan eligible s/d Desember
                    $eligibleMonth   = (int) $eligibleDate->format('n');
                    $remainingMonths = 13 - $eligibleMonth; // eligible Maret(3) -> 10 bulan (Mar-Des)
                    $kuota           = (int) round(($remainingMonths / 12) * (int) $policy['default_kuota_per_tahun']);
                } else {
                    $kuota = (int) $policy['default_kuota_per_tahun'];
                }

                $balanceModel->insert([
                    'employee_id'   => $emp['user_id'],
                    'leave_type_id' => $policy['leave_type_id'],
                    'company_id'    => $policy['company_id'],
                    'tahun'         => $currentYear,
                    'kuota'         => $kuota,
                    'generated_at'  => $today->format('Y-m-d H:i:s'),
                ]);

                $totalGenerated++;

                CLI::write(
                    "OK  employee #{$emp['user_id']} | leave_type {$policy['leave_type_id']} | tahun {$currentYear} | kuota {$kuota} hari",
                    'green'
                );
            }
        }

        CLI::write("Selesai. {$totalGenerated} balance baru dibuat.", 'green');
    }

    /**
     * Selisih bulan penuh antara dua tanggal (join date -> today).
     */
    private function monthsBetween(Time $from, Time $to): int
    {
        $years  = (int) $to->format('Y') - (int) $from->format('Y');
        $months = (int) $to->format('n') - (int) $from->format('n');
        $total  = ($years * 12) + $months;

        // kalau tanggal hari-ini belum lewat tanggal join di bulan berjalan, belum genap 1 bulan penuh
        if ((int) $to->format('j') < (int) $from->format('j')) {
            $total--;
        }

        return max(0, $total);
    }
}
