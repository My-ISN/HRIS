<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SyncBigSeller extends BaseCommand
{
    protected $group       = 'Sync';
    protected $name        = 'sync:bigseller';
    protected $description = 'Sinkronisasi profit BigSeller Versi Final Broad-Scan.';

    public function run(array $params)
    {
        $dryRun = array_key_exists('dry-run', $params) || CLI::getOption('dry-run');
        CLI::write('=== Memulai Sinkronisasi Otomatis BigSeller ===', 'yellow');
        
        $amount = $this->scrapeBigSeller();

        if ($amount === false) return;

        CLI::write("\nTOTAL PROFIT BERHASIL DIHITUNG: Rp " . number_format($amount, 0, ',', '.'), 'green');

        if ($dryRun) {
            CLI::write('Dry-run selesai.', 'yellow');
            return;
        }

        if ($amount <= 0) return;

        $db = \Config\Database::connect();
        $account = $db->table('ci_finance_accounts')->like('account_name', 'BANK BNI')->get()->getRow();
        $payer = $db->table('ci_erp_users')->like('first_name', 'FABIAN')->get()->getRow();
        if (!$account || !$payer) return;

        $data = [
            'company_id'         => $payer->company_id,
            'staff_id'           => $payer->user_id,
            'account_id'         => $account->account_id,
            'transaction_date'   => date('Y-m-d'),
            'transaction_type'   => 'income',
            'entity_id'          => $payer->user_id,
            'entity_type'        => 'payer',
            'description'        => 'Auto-Sync BigSeller ' . date('d-m-Y H:i'),
            'amount'             => $amount,
            'created_at'         => date('Y-m-d H:i:s'),
        ];

        if ($db->table('ci_finance_transactions')->insert($data)) {
            $db->table('ci_finance_accounts')->where('account_id', $account->account_id)->set('account_balance', "account_balance + $amount", false)->update();
            CLI::write('Sinkronisasi BERHASIL!', 'cyan');
        }
    }

    private function scrapeBigSeller()
    {
        $cookie = env('BIGSELLER_COOKIE'); 
        $day = date('j');  // Misal "28"
        $year = date('Y'); // Misal "2026"
        
        $todayDate = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime('-30 days'));
        
        $url = "https://www.bigseller.com/api/v1/statis/profit/pageList.json";

        $payload = json_encode([
            "dateType" => "day",
            "pageNo" => 1,
            "pageSize" => 100,
            "searchType" => "order",
            "platformTemplate" => "common",
            "startTime" => $startDate,
            "endTime" => $todayDate,
            "timeType" => "adjustmentUpdateTime",
            "settleStatus" => 1,
            "currency" => "IDR"
        ]);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Cookie: $cookie",
            "content-type: application/json",
            "clienttype: 1",
            "user-agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36",
            "x-requested-with: XMLHttpRequest"
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);
        
        if (isset($data['code']) && $data['code'] == 0 && isset($data['data'])) {
             $rows = $data['data']['itemPageVo']['rows'] ?? [];
             $manualTotal = 0;
             $count = 0;

             CLI::write("Scanning " . count($rows) . " transaksi terakhir...", 'cyan');

             foreach ($rows as $row) {
                 $adjTime = $row['adjustmentUpdateTimeMulti'] ?? '';
                 
                 // Cari angka hari (28) dan tahun (2026) di dalam teks tanggal
                 if (preg_match("/(^|\D)$day\s+\w+\s+$year(\D|$)/", $adjTime) || strpos($adjTime, "$day Feb $year") !== false) {
                     $manualTotal += (float) $row['profit'];
                     $count++;
                     CLI::write("Found Today: {$row['platformOrderId']} | Profit: {$row['profit']} | Time: $adjTime", 'green');
                 }
             }

             if ($count == 0 && !empty($rows)) {
                 CLI::write("Info: Tidak ada order adjustment hari ini di 100 baris terakhir.", 'yellow');
             }

             return (int) round($manualTotal);
        }

        CLI::write("DEBUG GAGAL: " . $response, 'red');
        return false;
    }
}
