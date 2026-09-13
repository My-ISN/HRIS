<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;
use App\Models\RentalModel;
use App\Libraries\FlipService;

class MobilePaymentApi extends BaseController
{
    use ResponseTrait;

    public function process_payment()
    {
        $rentalId  = (int)$this->request->getPost('rental_id');
        $method    = $this->request->getPost('method'); // 'cash' or 'transfer'
        $subMethod = $this->request->getPost('sub_method'); // e.g., 'BCA', 'QRIS'
        $userId    = $this->request->getPost('user_id');
        $retry     = $this->request->getPost('retry') ?? false; // Retry flag

        if (!$rentalId || !$method) {
            return $this->respond(['status' => false, 'message' => 'Rental ID and Method are required.'], 400);
        }

        $rentalModel = new RentalModel();
        $rental = $rentalModel->find($rentalId);

        if (!$rental) {
            return $this->respond(['status' => false, 'message' => 'Rental not found.'], 404);
        }

        // Check if payment is already processed
        if ($rental['status_pembayaran'] === 'sudah' && !$retry) {
            return $this->respond(['status' => false, 'message' => 'Payment already processed.'], 400);
        }

        // Ambil total tagihan dari Invoice (paling akurat)
        $db = \Config\Database::connect();
        $invoice = $db->table('ci_invoices')->where('rental_id', $rentalId)->get()->getRowArray();
        
        $totalAmount = 0;
        $biayaKirim = (float)($rental['biaya_kirim'] ?? 0);
        if ($invoice && (float)$invoice['grand_total'] > 0) {
            $invGrand = (float)$invoice['grand_total'];
            if ($biayaKirim > 0 && ($invGrand % 10000 === 7000 || $invGrand % 1000 === 700)) {
                $totalAmount = $invGrand + $biayaKirim;
            } else {
                $totalAmount = $invGrand;
            }
        } else {
            // Fallback: hitung manual jika invoice belum ada
            $adminFee = get_rental_admin_fee($rental['company_id'] ?? null);
            $totalAmount = ((float)($rental['harga_harian'] ?? 0) * (int)($rental['total_laptop'] ?? 1) * (int)($rental['lama_sewa'] ?? 1)) + $biayaKirim + $adminFee;
        }

        if ($method === 'cash') {
            return $this->_handleCashPayment($rental, $totalAmount);
        } else {
            return $this->_handleTransferPayment($rental, $totalAmount, $subMethod);
        }
    }

    private function _handleCashPayment($rental, $totalAmount)
    {
        $rentalModel = new RentalModel();
        $rentalId = $rental['rental_id'];

        $updateData = [
            'status_pembayaran' => 'sudah',
            'payment_status'    => 'paid',
            'metode_pembayaran' => 'Cash / Tunai'
        ];
        $rentalModel->update($rentalId, $updateData);

        $db = \Config\Database::connect();
        $db->table('ci_invoices')->where('rental_id', $rentalId)->update(['status' => 1]);

        // Sync with Tracking System
        $db->table('ci_mobile_orders')->where('rental_id', $rentalId)->update([
            'order_status' => 'waiting',
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        // Send WhatsApp
        if (!empty($rental['whatsapp'])) {
            $namaCustomer = !empty($rental['nama_pribadi']) ? $rental['nama_pribadi'] : ($rental['nama_perusahaan'] ?? 'Penyewa');
            $waMsg  = "Halo *{$namaCustomer}*,\n\n";
            $waMsg .= "Konfirmasi pembayaran Tunai (Cash) untuk Invoice *#" . ($rental['invoice_number'] ?? '-') . "* sebesar *Rp " . number_format($totalAmount, 0, ',', '.') . "* telah kami terima.\n\n";
            $waMsg .= "Pesanan Anda sedang kami proses. Terima kasih 🙏";
            
            $this->_sendWablasMessage($rental['whatsapp'], $waMsg);
        }

        return $this->respond([
            'status' => true,
            'message' => 'Pembayaran Tunai berhasil dikonfirmasi.',
            'data' => ['payment_type' => 'cash']
        ]);
    }

    private function _handleTransferPayment($rental, $totalAmount, $subMethod)
    {
        if ($totalAmount < 10000) {
            return $this->respond(['status' => false, 'message' => 'Minimal pembayaran via Flip adalah Rp 10.000'], 400);
        }

        try {
            $FlipService = new FlipService();
            $title = 'Pembayaran Sewa ' . ($rental['invoice_number'] ?? 'Invoice');
            
            $senderName = !empty($rental['nama_pribadi']) ? $rental['nama_pribadi'] : ($rental['nama_perusahaan'] ?? 'Penyewa');
            $senderPhone = $rental['whatsapp'] ?? '';

            $bill = $FlipService->createBill($title, $totalAmount, [
                'name'  => $senderName,
                'phone' => $senderPhone
            ]);

            // Log response untuk debug
            log_message('debug', 'MOBILE_FLIP_BILL_RESPONSE: ' . json_encode($bill));

            if (!$bill || (!isset($bill->link_url) && !isset($bill->payment_url))) {
                $errMsg = 'Gagal membuat link pembayaran Flip. Silakan coba lagi.';
                if (isset($bill->message)) {
                    $errMsg = 'Flip API Error: ' . $bill->message;
                } elseif (isset($bill->errors) && is_array($bill->errors) && isset($bill->errors[0]->message)) {
                    $errMsg = 'Flip API Error: ' . $bill->errors[0]->message;
                } elseif (isset($bill->errors) && is_object($bill->errors) && isset($bill->errors->message)) {
                    $errMsg = 'Flip API Error: ' . $bill->errors->message;
                }
                
                return $this->respond([
                    'status' => false, 
                    'message' => $errMsg,
                    'can_retry' => true // Indicate that retry is possible
                ], 500);
            }

        $paymentUrl = $bill->link_url ?? $bill->payment_url;
        $billId     = $bill->link_id  ?? $bill->id ?? null;

        // Pastikan URL memiliki protokol https:// (Flip V2 sering mengembalikan tanpa protokol)
        if (!empty($paymentUrl) && !preg_match("~^(?:f|ht)tps?://~i", $paymentUrl)) {
            $paymentUrl = "https://" . $paymentUrl;
        }

        // Simpan info pembayaran (sebagai pending/pilihan)
            $rentalModel = new RentalModel();
            $rentalModel->update($rental['rental_id'], [
                'flip_bill_id'      => $billId,
                'metode_pembayaran' => 'Transfer (' . ($subMethod ?? 'Flip') . ')'
            ]);

            return $this->respond([
                'status' => true,
                'message' => 'Link pembayaran berhasil dibuat.',
                'data' => [
                    'payment_type' => 'transfer',
                    'payment_url'  => $paymentUrl,
                    'bill_id'      => $billId
                ]
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'FLIP_PAYMENT_ERROR: ' . $e->getMessage());
            return $this->respond([
                'status' => false, 
                'message' => 'Terjadi kesalahan saat membuat link pembayaran. Silakan coba lagi.',
                'can_retry' => true,
                'debug_info' => $e->getMessage()
            ], 500);
        }
    }

    private function _sendWablasMessage($phone, $message)
    {
        // Load config from bot_config.json
        $configPath = FCPATH . '../../bot/bot_config.json';
        $cfg = [];
        if (file_exists($configPath)) {
            $content = file_get_contents($configPath);
            $cfg = json_decode($content, true) ?: [];
        }

        $token = trim($cfg['wablas_token'] ?? 'Iu1IqPOmzszT4MGrlgrsz4S6UbCkR1R603UD8hxT23Qz5CPe7XmiguS');
        $domain = rtrim($cfg['wablas_url'] ?? 'https://solo.wablas.com', '/');

        $curl = curl_init();
        $data = [
            'phone' => $phone,
            'message' => $message,
        ];

        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            "Authorization: $token",
            "Content-Type: application/x-www-form-urlencoded"
        ]);
        curl_setopt($curl, CURLOPT_URL, $domain . "/api/send-message");
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        
        $result = curl_exec($curl);
        curl_close($curl);
        
        return $result;
    }
}
