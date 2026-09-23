<?php namespace App\Controllers\Erp;

use CodeIgniter\Controller;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\StaffdetailsModel;

class FlipCallback extends Controller
{
    public function index()
    {
        helper(['number']);

        // 1. Get the data sent by Flip
        $json_data = file_get_contents('php://input');
        $data = json_decode($json_data, true);

        // LOGGING (Optional: Check writable/logs to see what Flip sent)
        log_message('info', 'Flip Callback Received: ' . $json_data);

        // 2. Data Validation
        if (!$data || !isset($data['status'])) {
            return $this->response->setStatusCode(400)->setBody('Invalid Data');
        }

        // -------------------------------------------------------------
        // 3. CHECK FLIP TOKEN (SECURITY)
        // -------------------------------------------------------------
        // Go to Flip Dashboard > Settings > API to find your Validation Token
        $flip_token = $this->request->getServer('HTTP_X_VALIDATION_TOKEN');
        $my_token   = '$2y$13$sQRuLbKcT0nes1YZV38PaOxADE58W1zKk3L7JHUkM/uB4T5UN6UDm'; 

        if ($flip_token !== $my_token) {
            // return $this->response->setStatusCode(401)->setBody('Unauthorized');
            // Note: Uncomment above line once you have set the token in Flip Dashboard
        }

        // -------------------------------------------------------------
        // 4. PROCESS ONLY IF SUCCESSFUL
        // -------------------------------------------------------------
        if ($data['status'] === 'SUCCESSFUL') {
            
            // 4a. Check if it's a Bill (Invoices / Rental payments)
            if (isset($data['bill_id'])) {
                // 4a-0. Tagihan bulanan sewa multi-bulan (ci_rental_billings) dicek lebih dulu.
                //       Jika bill_id cocok, hanya tagihan bulan tsb yang dilunasi (bukan seluruh rental).
                $billingModel   = new \App\Models\RentalBillingModel();
                $monthlyBilling = $billingModel->findByFlipBill((string) $data['bill_id']);
                if ($monthlyBilling) {
                    $settled = $billingModel->settle((int) $monthlyBilling['billing_id'], 'Transfer (Flip)', null);
                    if ($settled) {
                        log_message('info', "FlipCallback: Tagihan bulanan #{$settled['billing_id']} (rental {$settled['rental_id']}) marked as PAID.");
                        $db     = \Config\Database::connect();
                        $rental = $db->table('ci_rentals')->where('rental_id', $settled['rental_id'])->get()->getRowArray();
                        if ($rental && !empty($rental['whatsapp'])) {
                            $namaCustomer = $rental['nama_pribadi'] ?? $rental['nama_perusahaan'] ?? 'Penyewa';
                            $waMsg  = "✅ *Pembayaran Diterima!*\n\n";
                            $waMsg .= "Halo *{$namaCustomer}*, pembayaran sewa laptop bulan ke {$settled['period_no']} dari {$settled['period_total']} sudah kami terima.\n";
                            $waMsg .= "📋 Invoice: " . ($rental['invoice_number'] ?? '-') . "\n";
                            $waMsg .= "💰 Nominal: Rp " . number_format((float) $settled['amount'], 0, ',', '.') . "\n";
                            if (!empty($settled['all_paid'])) {
                                $waMsg .= "\nSeluruh tagihan sewa Anda sudah LUNAS. ";
                            }
                            $waMsg .= "Terima kasih 🙏";
                            $this->sendWablasMessage($rental['whatsapp'], $waMsg);
                        }
                    }
                    return $this->response->setStatusCode(200)->setBody('OK');
                }

                $title = $data['title'] ?? '';
                $invoice_number = '';

                // Try to find the rental by flip_bill_id first (most accurate for Flip-initiated rentals)
                $RentalModel = new \App\Models\RentalModel();
                $rental = $RentalModel->where('flip_bill_id', $data['bill_id'])->first();

                if ($rental) {
                    $invoice_number = $rental['invoice_number'];
                } else {
                    // Fallback 1: regex matching from title
                    if (preg_match('/#([A-Z0-9-]+)/i', $title, $matches)) {
                        $invoice_number = $matches[1];
                    } elseif (preg_match('/\b(INV[A-Z0-9-]+|PUR[A-Z0-9-]+)\b/i', $title, $matches)) {
                        $invoice_number = $matches[1];
                    }
                }

                // Fallback 2: cari di ci_invoices.flip_bill_id (invoice biasa & perusahaan)
                $db = \Config\Database::connect();
                $invoiceByFlipId = null;
                try {
                    $checkCol = $db->query("SHOW COLUMNS FROM ci_invoices LIKE 'flip_bill_id'");
                    if ($checkCol->getRow()) {
                        $row = $db->table('ci_invoices')
                                  ->where('flip_bill_id', (string)$data['bill_id'])
                                  ->get()->getRowArray();
                        if ($row) {
                            $invoiceByFlipId = $row;
                            if (empty($invoice_number)) {
                                $invoice_number = $row['invoice_number'] ?? '';
                            }
                            // Jika ada rental_id di invoice, cari rentalnya
                            if (!$rental && !empty($row['rental_id'])) {
                                $rental = $RentalModel->find($row['rental_id']);
                                log_message('info', "FlipCallback: rental ditemukan via ci_invoices.flip_bill_id (rental_id={$row['rental_id']})");
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'FlipCallback: gagal lookup ci_invoices.flip_bill_id — ' . $e->getMessage());
                }

                // Fallback 3: cari di ci_invoices_manual.flip_bill_id
                if (!$invoiceByFlipId) {
                    try {
                        $checkColM = $db->query("SHOW COLUMNS FROM ci_invoices_manual LIKE 'flip_bill_id'");
                        if ($checkColM->getRow()) {
                            $rowM = $db->table('ci_invoices_manual')
                                       ->where('flip_bill_id', (string)$data['bill_id'])
                                       ->get()->getRowArray();
                            if ($rowM) {
                                if (empty($invoice_number)) {
                                    $invoice_number = $rowM['invoice_number'] ?? '';
                                }
                                if (!$rental && !empty($rowM['rental_id'])) {
                                    $rental = $RentalModel->find($rowM['rental_id']);
                                }
                                // Mark invoice manual as paid
                                $db->table('ci_invoices_manual')
                                   ->where('invoice_id', $rowM['invoice_id'])
                                   ->update(['status' => 1]);
                                log_message('info', "FlipCallback: invoice manual #{$rowM['invoice_number']} ditandai PAID via flip_bill_id.");
                            }
                        }
                    } catch (\Throwable $e) {
                        log_message('error', 'FlipCallback: gagal lookup ci_invoices_manual.flip_bill_id — ' . $e->getMessage());
                    }
                }

                if ($invoice_number) {
                    // 1. Cek di ci_invoices (invoice biasa)
                    $InvoicesModel = new \App\Models\InvoicesModel();
                    $invoice = $InvoicesModel->where('invoice_number', $invoice_number)->first();
                    if (!$invoice && $invoiceByFlipId) {
                        $invoice = $invoiceByFlipId;
                    }
                    if ($invoice && $invoice['status'] == 0) {
                        $InvoicesModel->update($invoice['invoice_id'], [
                            'status'         => 1,
                            'payment_method' => $invoice['payment_method'] ?: 0,
                            'flip_bill_id'   => (string)($data['bill_id'] ?? ''),
                        ]);
                        log_message('info', "FlipCallback: Invoice $invoice_number marked as PAID.");
                    }

                    // 2. Cek di ci_rentals (rental invoice)
                    if (!$rental) {
                        $rental = $RentalModel->where('invoice_number', $invoice_number)
                                              ->orWhere('flip_bill_id', $data['bill_id'] ?? '')
                                              ->first();
                    }
                    if ($rental && ($rental['status_pembayaran'] ?? 'belum') === 'belum') {
                        $RentalModel->update($rental['rental_id'], [
                            'status_pembayaran' => 'sudah',
                            'payment_status'    => 'paid'
                        ]);
                        log_message('info', "FlipCallback: Rental $invoice_number marked as PAID.");
                        
                        // Sync invoice status associated with rental_id
                        $InvoicesModel->where('rental_id', $rental['rental_id'])->set(['status' => 1])->update();
                        
                        // Sync with Tracking System (ci_mobile_orders)
                        $db->table('ci_mobile_orders')->where('rental_id', $rental['rental_id'])->update([
                            'order_status' => 'waiting',
                            'updated_at'   => date('Y-m-d H:i:s')
                        ]);

                        // Kirim notif WA ke penyewa
                        if (!empty($rental['whatsapp'])) {
                            $namaCustomer = $rental['nama_pribadi'] ?? $rental['nama_perusahaan'] ?? 'Penyewa';
                            $waMsg = "✅ *Pembayaran Diterima!*\n\n";
                            $waMsg .= "Halo *{$namaCustomer}*, pembayaran sewa laptop Anda sudah kami terima.\n";
                            $waMsg .= "📋 Invoice: {$invoice_number}\n";
                            $waMsg .= "Terima kasih 🙏";
                            $this->sendWablasMessage($rental['whatsapp'], $waMsg);
                        }
                    }
                }
            } 
            // 4b. Check if it's a Disbursement (Payroll)
            else if (isset($data['account_number']) || isset($data['id'])) {
                // Get transaction details
                $account_number = $data['account_number'] ?? '';
                $amount         = $data['amount'] ?? 0;
                $bank_code      = $data['bank_code'] ?? '';
                $receipt_url    = $data['receipt'] ?? ($data['receipt_url'] ?? '');
                $flip_id        = $data['id'] ?? '';
                
                // Find the Employee based on Account Number
                $StaffdetailsModel = new StaffdetailsModel();
                $UsersModel        = new UsersModel();
                $SystemModel       = new SystemModel();
                $PayrollModel      = new \App\Models\PayrollModel();
                
                $xin_system = $SystemModel->where('setting_id', 1)->first();

                // Search for the employee
                $user_detail = null;
                if (!empty($account_number)) {
                    $user_detail = $StaffdetailsModel->like('account_number', $account_number)->first();
                }

                if ($user_detail) {
                    // Get Main User Info (for Name and Phone)
                    $main_user = $UsersModel->where('user_id', $user_detail['user_id'])->first();
                    
                    if ($main_user) {
                        $staff_phone = $main_user['contact_number'] ?? '';
                        $staff_name  = $main_user['first_name'] ?? 'Karyawan';
                        
                        // Format Amount
                        $formatted_money = number_to_currency($amount, $xin_system['default_currency'], null, 0);

                        // Ambil data slip gaji terkait
                        $latest_payslip = $PayrollModel->where('staff_id', $main_user['user_id'])
                                                       ->orderBy('payslip_id', 'DESC')
                                                       ->first();
                        $salary_period = !empty($latest_payslip['salary_month']) ? $latest_payslip['salary_month'] : date('F Y');

                        // ---------------------------------------------------
                        // PREPARE WHATSAPP MESSAGE
                        // ---------------------------------------------------
                        $wa_message  = "✅ *Bukti Transfer Gaji Telah Berhasil!*\n\n";
                        $wa_message .= "Halo *$staff_name*,\n";
                        $wa_message .= "Pembayaran gaji Anda periode *" . $salary_period . "* telah sukses ditransfer ke rekening:\n\n";
                        $wa_message .= "🏦 *Bank Tujuan:* " . strtoupper($bank_code) . "\n";
                        $wa_message .= "🔢 *No. Rekening:* $account_number\n";
                        $wa_message .= "💵 *Nominal:* $formatted_money\n";
                        if (!empty($flip_id)) {
                            $wa_message .= "📋 *No. Referensi Flip:* $flip_id\n";
                        }
                        $wa_message .= "\nSilakan cek rekening Anda. Bukti transfer terlampir.\n";
                        $wa_message .= "Terima kasih atas kerja samanya 🙏";

                        // 1. Send the Message
                        $this->sendWablasMessage($staff_phone, $wa_message);

                        // 2. Send Bukti Transfer Image dari Flip (jika tersedia)
                        if (!empty($receipt_url)) {
                            $this->sendWablasImage($staff_phone, $receipt_url, "Bukti Transfer Flip - " . $salary_period);
                        }

                        // 3. Send Dokumen Slip Gaji PDF (jika ada)
                        if (!empty($latest_payslip['payslip_id'])) {
                            $documentUrl = base_url('payroll/pdf/' . uencode($latest_payslip['payslip_id']));
                            $this->sendWablasDocument($staff_phone, $documentUrl, "Slip Gaji - " . $salary_period);
                        }
                    }
                }
            }
        }

        // Always reply 200 OK to Flip, or they will keep retrying
        return $this->response->setStatusCode(200)->setBody('OK');
    }

    /**
     * Load dynamic Wablas configuration from DB / JSON
     */
    private function getWablasConfig()
    {
        // 1. Cek dari DB ci_bot_wa_config
        try {
            $db  = \Config\Database::connect();
            $row = $db->table('ci_bot_wa_config')->get()->getRowArray();
            if ($row && !empty($row['config_json'])) {
                $cfg = json_decode($row['config_json'], true);
                if (!empty($cfg['wablas_token'])) {
                    return [
                        'token' => trim($cfg['wablas_token']),
                        'url'   => rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')
                    ];
                }
            }
        } catch (\Throwable $e) {}

        // 2. Cek dari bot_config.json
        $configPaths = [
            FCPATH . 'bot/bot_config.json',
            FCPATH . '../../bot/bot_config.json',
            APPPATH . '../public/bot/bot_config.json'
        ];
        foreach ($configPaths as $cp) {
            if (file_exists($cp)) {
                $content = file_get_contents($cp);
                $cfg = json_decode($content, true);
                if (!empty($cfg['wablas_token'])) {
                    return [
                        'token' => trim($cfg['wablas_token']),
                        'url'   => rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')
                    ];
                }
            }
        }

        return [
            'token' => 'KE0xdOhEfgx0CqAobkuYex7eRnUFSclI51xWpTcJ9mvZA1LS2nZqaRx',
            'url'   => 'https://sby.wablas.com'
        ];
    }

    /**
     * Helper to send WhatsApp text message via Wablas
     */
    private function sendWablasMessage($phone, $message)
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }

        $wablas = $this->getWablasConfig();
        $token  = $wablas['token'];
        $url    = $wablas['url'] . '/api/send-message';

        if (empty($token)) {
            log_message('error', 'FlipCallback Wablas: Token is empty');
            return false;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'phone' => $phone,
                'message' => $message
            ]),
            CURLOPT_HTTPHEADER => ["Authorization: $token"],
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 15
        ]);

        $result = curl_exec($curl);
        curl_close($curl);
        return $result;
    }

    /**
     * Helper to send image/receipt via Wablas
     */
    private function sendWablasImage($phone, $imageUrl, $caption = '')
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }

        $wablas = $this->getWablasConfig();
        $token  = $wablas['token'];
        $url    = $wablas['url'] . '/api/send-image';

        if (empty($token) || empty($imageUrl)) {
            return false;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'phone'   => $phone,
                'image'   => $imageUrl,
                'caption' => $caption
            ]),
            CURLOPT_HTTPHEADER => ["Authorization: $token"],
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 20
        ]);

        $result = curl_exec($curl);
        curl_close($curl);
        return $result;
    }

    /**
     * Helper to send document/PDF via Wablas
     */
    private function sendWablasDocument($phone, $documentUrl, $caption = '')
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }

        $wablas = $this->getWablasConfig();
        $token  = $wablas['token'];
        $url    = $wablas['url'] . '/api/send-document';

        if (empty($token) || empty($documentUrl)) {
            return false;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'phone'    => $phone,
                'document' => $documentUrl,
                'caption'  => $caption
            ]),
            CURLOPT_HTTPHEADER => ["Authorization: $token"],
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 20
        ]);

        $result = curl_exec($curl);
        curl_close($curl);
        return $result;
    }
}