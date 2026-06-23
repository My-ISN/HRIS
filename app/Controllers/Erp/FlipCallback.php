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
                $title = $data['title'] ?? '';
                $invoice_number = '';

                // Try to find the rental by flip_bill_id first (most accurate for Flip-initiated rentals)
                $RentalModel = new \App\Models\RentalModel();
                $rental = $RentalModel->where('flip_bill_id', $data['bill_id'])->first();

                if ($rental) {
                    $invoice_number = $rental['invoice_number'];
                } else {
                    // Fallback to regex matching from title
                    if (preg_match('/#([A-Z0-9-]+)/i', $title, $matches)) {
                        $invoice_number = $matches[1];
                    } elseif (preg_match('/\b(INV[A-Z0-9-]+|PUR[A-Z0-9-]+)\b/i', $title, $matches)) {
                        $invoice_number = $matches[1];
                    }
                }

                if ($invoice_number) {
                    // 1. Cek di ci_invoices (invoice biasa)
                    $InvoicesModel = new \App\Models\InvoicesModel();
                    $invoice = $InvoicesModel->where('invoice_number', $invoice_number)->first();
                    if ($invoice && $invoice['status'] == 0) {
                        $InvoicesModel->update($invoice['invoice_id'], [
                            'status' => 1,
                            'payment_method' => 0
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
                        $db = \Config\Database::connect();
                        $db->table('ci_mobile_orders')->where('rental_id', $rental['rental_id'])->update([
                            'order_status' => 'waiting',
                            'updated_at' => date('Y-m-d H:i:s')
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
            else if (isset($data['account_number'])) {
                // Get transaction details
                $account_number = $data['account_number']; // We use this to find the user
                $amount         = $data['amount'];
                $bank_code      = $data['bank_code'];
                
                // Find the Employee based on Account Number
                $StaffdetailsModel = new StaffdetailsModel();
                $UsersModel        = new UsersModel();
                $SystemModel       = new SystemModel();
                
                $xin_system = $SystemModel->where('setting_id', 1)->first();

                // Search for the employee
                $user_detail = $StaffdetailsModel->like('account_number', $account_number)->first();

                if ($user_detail) {
                    // Get Main User Info (for Name and Phone)
                    $main_user = $UsersModel->where('user_id', $user_detail['user_id'])->first();
                    
                    if ($main_user) {
                        $staff_phone = $main_user['contact_number'];
                        $staff_name  = $main_user['first_name'];
                        
                        // Format Amount
                        $formatted_money = number_to_currency($amount, $xin_system['default_currency'], null, 0);

                        // ---------------------------------------------------
                        // PREPARE WHATSAPP MESSAGE
                        // ---------------------------------------------------
                        $wa_message = "Halo *$staff_name*,\n";
                        $wa_message .= "Kami informasikan bahwa pembayaran gaji untuk periode Februari 2026 telah berhasil diproses.\n\n";
                        $wa_message .= "🏦 *Bank tujuan:* $bank_code\n";
                        $wa_message .= "🔢 *No. Referensi:* $account_number\n\n";
                        $wa_message .= "Silakan melakukan pengecekan pada rekening Anda.";
                        $wa_message .= "Terima kasih atas perhatian dan kerja samanya.";

                        // Send the Message
                        $this->sendWablasMessage($staff_phone, $wa_message);
                    }
                }
            }
        }

        // Always reply 200 OK to Flip, or they will keep retrying
        return $this->response->setStatusCode(200)->setBody('OK');
    }

    /**
     * Helper to send WhatsApp via Wablas (Same as your Payroll.php)
     */
    private function sendWablasMessage($phone, $message)
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 2) != '62') {
            $phone = '62' . ltrim($phone, '0');
        }

        $url   = 'https://sby.wablas.com/api/send-message';
        $token = 'Iu1IqPOmzszT4MGrlgrsz4S6UbCkR1R603UD8hxT23Qz5CPe7XmiguS'; // <--- PASTE YOUR TOKEN HERE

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
}