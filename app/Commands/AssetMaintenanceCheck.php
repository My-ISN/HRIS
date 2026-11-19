<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Libraries\AssetMaintenanceScheduler;

/**
 * Command pengecekan berkala jadwal servis aset (#5991).
 *
 * Penggunaan:
 *   php spark asset:maintenance-check
 *   php spark asset:maintenance-check --company 2 --notify
 */
class AssetMaintenanceCheck extends BaseCommand
{
    protected $group       = 'Asset';
    protected $name        = 'asset:maintenance-check';
    protected $description = 'Cek jadwal servis aset dan kirim pengingat ke pemegang aset.';
    protected $usage       = 'asset:maintenance-check [options]';
    protected $options     = [
        '--company' => 'ID perusahaan yang dicek (default: semua).',
        '--notify'  => 'Kirim notifikasi internal ke pemegang aset.',
    ];

    public function run(array $params)
    {
        $companyId = (int) ($params['company'] ?? CLI::getOption('company') ?? 0);
        $notify    = (bool) ($params['notify'] ?? CLI::getOption('notify') ?? false);

        CLI::write('=== Pengecekan Jadwal Servis Aset ===', 'yellow');

        try {
            if ($notify) {
                $result = AssetMaintenanceScheduler::sendDueReminders($companyId);
                CLI::write('Notifikasi terkirim : ' . $result['sent'], 'green');
                CLI::write('Dilewati            : ' . $result['skipped'], 'cyan');
            } else {
                $result = AssetMaintenanceScheduler::runDailyCheck($companyId);
                CLI::write('Total aset          : ' . ($result['summary']['total_assets'] ?? 0), 'cyan');
                CLI::write('Terlambat servis    : ' . ($result['summary']['overdue'] ?? 0), 'red');
                CLI::write('Segera servis       : ' . ($result['summary']['due_soon'] ?? 0), 'yellow');
            }

            if (!empty($result['reminders'])) {
                CLI::write('--- Daftar Pengingat ---', 'yellow');
                foreach ($result['reminders'] as $reminder) {
                    CLI::write('- ' . $reminder['message'], 'white');
                }
            } else {
                CLI::write('Tidak ada aset yang perlu diservis saat ini.', 'green');
            }
        } catch (\Throwable $e) {
            CLI::error('Gagal mengecek jadwal servis: ' . $e->getMessage());
        }
    }
}
