<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Libraries\BackupService;

class Backup extends BaseCommand
{
    protected $group       = 'System';
    protected $name        = 'backup:run';
    protected $description = 'Menjalankan backup database dan folder uploads ke Google Drive secara otomatis.';

    public function run(array $params)
    {
        CLI::write('=== Memulai Proses Backup CLI ===', 'yellow');
        
        try {
            $backupService = new BackupService();
            $success = $backupService->runBackup('cron');
            
            if ($success) {
                CLI::write('Backup BERHASIL diunggah ke Google Drive!', 'green');
                CLI::write('File backup lokal telah dibersihkan untuk menghemat ruang.', 'green');
            } else {
                CLI::error('Backup GAGAL! Periksa log kesalahan.');
            }
        } catch (\Throwable $e) {
            CLI::error('Terjadi error fatal saat menjalankan backup command: ' . $e->getMessage());
        }
    }
}
