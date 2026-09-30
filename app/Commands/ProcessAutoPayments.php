<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Libraries\FlipService;

class ProcessAutoPayments extends BaseCommand
{
    protected $group       = 'Finance';
    protected $name        = 'autopayment:process';
    protected $description = 'Process due automatic payments via Flip Disbursement API for today.';

    public function run(array $params)
    {
        CLI::write('Memulai pemrosesan pembayaran otomatis Flip...', 'yellow');

        $companyId   = !empty($params[0]) ? (int)$params[0] : 2;
        $flipService = new FlipService();
        $result      = $flipService->processDueAutoPayments($companyId);

        CLI::write('Tanggal: ' . $result['date'] . ' (Hari ke-' . $result['day'] . ')', 'white');
        CLI::write('Total Tagihan Hari Ini: ' . $result['total_due'], 'white');
        CLI::write('Diproses: ' . $result['processed'], 'cyan');
        CLI::write('Berhasil: ' . $result['success'], 'green');
        CLI::write('Gagal: ' . $result['failed'], ($result['failed'] > 0 ? 'red' : 'green'));

        if (!empty($result['details'])) {
            foreach ($result['details'] as $item) {
                $color = ($item['status'] === 'success' || $item['status'] === 'pending') ? 'green' : 'red';
                CLI::write(" - [#{$item['id']}] {$item['name']}: {$item['message']}", $color);
            }
        }

        CLI::write('Selesai.', 'yellow');
    }
}
