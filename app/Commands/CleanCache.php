<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Libraries\CacheCleanerService;

/**
 * Command Spark untuk membersihkan file cache dan temporary di writable/
 * Penggunaan:
 *   php spark cache:cleanup
 *   php spark cache:cleanup --days 3
 */
class CleanCache extends BaseCommand
{
    protected $group       = 'System';
    protected $name        = 'cache:cleanup';
    protected $description = 'Membersihkan file cache & temporary lama di folder writable/ untuk menghemat disk server.';
    protected $usage       = 'cache:cleanup [options]';
    protected $options     = [
        '--days' => 'Usia minimal file cache dalam hari yang akan dibersihkan (default: 7). Gunakan 0 untuk semua.',
    ];

    public function run(array $params)
    {
        $days = (int) ($params['days'] ?? CLI::getOption('days') ?? 7);

        CLI::write("=== Memulai Pembersihan Cache (Usia > {$days} hari) ===", 'yellow');

        try {
            $result = CacheCleanerService::cleanup($days);

            CLI::write("Status         : Berhasil!", 'green');
            CLI::write("File Dihapus   : {$result['files_deleted']} file", 'cyan');
            CLI::write("Ruang Dihemat  : {$result['formatted_freed']}", 'cyan');
        } catch (\Throwable $e) {
            CLI::error('Terjadi error saat membersihkan cache: ' . $e->getMessage());
        }
    }
}
