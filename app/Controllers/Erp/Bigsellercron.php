<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;

class Bigsellercron extends BaseController
{
    public function sync_profit()
    {
        // 1. SET TIMEZONE
        date_default_timezone_set('Asia/Jakarta');
        
        // 2. DATE LOGIC (Yesterday)
        $yesterday = date('Y-m-d', strtotime("-1 day"));
        
        // ---------------------------------------------------------
        // 3. PASTE YOUR COOKIE HERE
        // (I have cleaned the one you sent and pasted it for you)
        // ---------------------------------------------------------
        $cookie_string = 'i18n_redirected=in; language=in; org.springframework.web.servlet.i18n.CookieLocaleResolver.LOCALE=in; MYJ_MKTG_yosu7anwoc=JTdCJTIycmVmZXJyZXIlMjIlM0ElMjJodHRwcyUzQSUyRiUyRnd3dy5nb29nbGUuY29tJTJGJTIyJTJDJTIycmVmZXJyaW5nX2RvbWFpbiUyMiUzQSUyMnd3dy5nb29nbGUuY29tJTIyJTdE; fingerPrint=0c20d153344e2beb2d8ad8eb04f5317f6ac151d6f2f78213ec22b156bb9b57cbd21e9e692ff7caf577393875ccdbe542473d04413e57c678b3da182d96e775de5cdbc7f4d2b9893278a77de641b132a352447; muc_login_account_type=EMAIL_ACCOUNT_TYPE; muc_token=eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJzdWIiOiJ1c2VyIiwiZXhwIjoxNzcyMzMxNjMyLCJpYXQiOjE3NzA2MDM2MzIsImluZm8iOiJ7XCJyZXF1ZXN0SWRcIjpcIm11Y18xanZqc2VqMjdwODdzdzhtcmdcIixcImxvZ2luVGltZVwiOjE3NzA1MTcyMzIwNTQsXCJyZWZyZXNoVGltZVwiOjE3NzA2MDM2MzIxNjQsXCJwdWlkXCI6NDMxMzgxLFwicmVxdWVzdElwXCI6XCIxMDMuMTcyLjI1LjE4MFwiLFwicmVxdWVzdENsaWVudFwiOlwiRGV2aWNlOkRlc2t0b3B8U3lzdGVtOldpbjEwLDEwLjB8Q2xpZW50OkVkZ2UsMFwiLFwidWlkXCI6MTM0ODc3NSxcInJhbmRvbVN0clwiOlwiZWRiYjVlOTQtYTA5My00NjJhLTk2MzktYzZhZGI0MDhkZjRmXCIsXCJwaG9uZUFjY291bnRMb2dpblwiOmZhbHNlLFwiZGV2aWNlSWRcIjpcIlwifSJ9.II48D67gkfRIlzxTIPFCVmRortWqaLL7dumYnpqKLlQ; MYJ_yosu7anwoc=JTdCJTIyZGV2aWNlSWQlMjIlM0ElMjJlMDJmZDJiNC01NDZkLTQ0YzAtYmEyZS1hZDA5OWQzYzIwMmYlMjIlMkMlMjJ1c2VySWQlMjIlM0ExMzQ4Nzc1JTJDJTIycGFyZW50SWQlMjIlM0E0MzEzODElMkMlMjJzZXNzaW9uSWQlMjIlM0ExNzcwNjE4MTc1NzU4JTJDJTIyb3B0T3V0JTIyJTNBZmFsc2UlMkMlMjJsYXN0RXZlbnRJZCUyMiUzQTglN0Q=; JSESSIONID=73A509AA1374FAD03765BCE348D09B13
';
        
        $api_url = 'https://www.bigseller.com/web/statis/profit/listStatsData.json'; 

        // 4. FETCH DATA
        $curl = curl_init();
        
        // FIX 1: JSON Payload
        $post_data = [
            'startDate' => $yesterday,
            'endDate'   => date('Y-m-d'), 
            'channel'   => '', 
            'shopId'    => ''
        ];
        $json_payload = json_encode($post_data);

        curl_setopt_array($curl, array(
            CURLOPT_URL => $api_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $json_payload, // Send JSON
            CURLOPT_HTTPHEADER => array(
                'Cookie: ' . $cookie_string,
                'Content-Type: application/json', // FIX 2: Correct Content Type
                'Clienttype: 1',                  // FIX 3: Added Custom Header from screenshot
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36',
                'Origin: https://www.bigseller.com',
                'Referer: https://www.bigseller.com/web/statis/profit.htm',
                'X-Requested-With: XMLHttpRequest'
            ),
        ));

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            echo "cURL Error: " . $err;
            return;
        }
        
        $json_data = json_decode($response, true);

        // --- DEBUG OUTPUT ---
        echo "<h3>Sync Report</h3>";
        echo "<b>Target Date (Yesterday):</b> " . $yesterday . "<br>";
        
        // Check for HTML response (Redirection/Auth Error)
        if (strpos($response, '<html') !== false || strpos($response, 'dashboard.htm') !== false) {
            echo "<h3 style='color:red'>❌ Error: Auth Failed</h3>";
            echo "BigSeller rejected the request. Reason: Cookie is invalid OR Server IP is blocked.";
            return;
        }

        if (!isset($json_data['data'])) {
            echo "❌ 'data' key missing. Raw Response:<br>";
            echo "<textarea style='width:100%; height:100px;'>" . $response . "</textarea>";
            return;
        }

        // 5. FIND PROFIT
        $profit_amount = null;
        $data_list = $json_data['data'] ?? [];

        if (is_array($data_list)) {
            foreach ($data_list as $day_data) {
                if (isset($day_data['statDate']) && $day_data['statDate'] === $yesterday) {
                    $profit_amount = $day_data['profit'];
                    break; 
                }
            }
        }

        if ($profit_amount === null) {
            echo "❌ No profit data found for date: " . $yesterday . "<br>";
            echo "Dates found: ";
            foreach($data_list as $d) { echo ($d['statDate'] ?? '??') . ", "; }
            return;
        }

        // 6. INSERT TO DB
        $db = \Config\Database::connect();
        
        $exists = $db->table('ci_finance_transactions')
                     ->where('transaction_date', $yesterday)
                     ->where('entity_category_id', 164)
                     ->countAllResults();

        if ($exists == 0) {
            $data = [
                'account_id'         => 22,   
                'company_id'         => 2,    
                'staff_id'           => 243,  
                'transaction_date'   => $yesterday,
                'transaction_type'   => 'income',
                'entity_id'          => 243,  
                'entity_type'        => 'payer',
                'entity_category_id' => 164, 
                'description'        => 'Profit/Loss BigSeller tanggal ' . date('d F Y', strtotime($yesterday)),
                'amount'             => $profit_amount,
                'zakat_penghasilan'  => 0.00,
                'dr_cr'              => 'cr',
                'payment_method_id'  => 95,   
                'reference'          => 'Auto-Cron',
                'created_at'         => date('Y-m-d H:i:s')
            ];

            $db->table('ci_finance_transactions')->insert($data);
            echo "✅ <b style='color:green'>Success!</b> Inserted Profit: <b>Rp " . number_format($profit_amount) . "</b> for " . $yesterday;
        } else {
            echo "⚠️ <b style='color:orange'>Skipped.</b> Data for " . $yesterday . " already exists.";
        }
    }
}