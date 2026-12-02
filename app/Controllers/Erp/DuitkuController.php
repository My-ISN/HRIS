<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Libraries\DuitkuService;

class DuitkuController extends BaseController
{
    /**
     * GET erp/duitku/methods?amount=100000
     */
    public function methods()
    {
        $amount = max(10000, (int) ($this->request->getGet('amount') ?? 100000));
        $duitku = new DuitkuService();
        $res    = $duitku->getPaymentMethods($amount);

        return $this->response->setJSON($res);
    }

    /**
     * POST erp/duitku/create-payment/{rentalId}
     */
    public function createPayment($rentalId = 0)
    {
        $rentalId = (int) $rentalId;
        if ($rentalId <= 0) {
            return $this->response->setJSON([
                'success'   => false,
                'message'   => 'ID rental tidak valid.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $db     = \Config\Database::connect();
        $rental = $db->table('ci_rentals')->where('rental_id', $rentalId)->get()->getRowArray();
        if (!$rental) {
            return $this->response->setJSON([
                'success'   => false,
                'message'   => 'Data sewa tidak ditemukan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $amount = (int) ($this->request->getPost('amount') ?? 0);
        if ($amount <= 0) {
            $hari   = max(1, (int) ($rental['lama_sewa'] ?? 1));
            $harian = (float) ($rental['harga_harian'] ?? 0);
            $kirim  = (float) ($rental['biaya_kirim'] ?? 0);
            $dep    = (float) ($rental['jumlah_deposit'] ?? 0);
            $total  = ($hari * $harian) + $kirim + $dep;
            $paid   = (float) ($rental['jumlah_dibayar'] ?? 0);
            $amount = (int) round(max(0, $total - $paid));
            if ($amount <= 0) {
                $amount = (int) round($total);
            }
        }

        if ($amount < 10000) {
            return $this->response->setJSON([
                'success'   => false,
                'message'   => 'Minimal pembayaran Duitku adalah Rp 10.000.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $paymentMethod = trim((string) ($this->request->getPost('payment_method') ?? 'BC'));
        if ($paymentMethod === '') {
            $paymentMethod = 'BC';
        }

        $clientName = trim((string) ($rental['nama_pribadi'] ?? ''));
        if ($clientName === '') {
            $clientName = trim((string) ($rental['nama_perusahaan'] ?? 'Pelanggan'));
        }

        $invBase         = preg_replace('/[^A-Za-z0-9]/', '', (string) ($rental['invoice_number'] ?? ('R' . $rentalId)));
        $merchantOrderId = substr($invBase, 0, 22) . '-' . time();

        $duitku = new DuitkuService();
        $res    = $duitku->createInvoice([
            'amount'          => $amount,
            'merchantOrderId' => $merchantOrderId,
            'paymentMethod'   => $paymentMethod,
            'productDetails'  => 'Sewa Laptop ' . ($rental['invoice_number'] ?? ('#' . $rentalId)) . ' - ' . $clientName,
            'customerName'    => $clientName,
            'email'           => 'customer@istanakomputer.com',
            'phoneNumber'     => (string) ($rental['whatsapp'] ?? '081210846420'),
            'returnUrl'       => site_url('erp/rentals/detail/' . $rentalId),
        ]);

        if (!$res['success']) {
            return $this->response->setJSON([
                'success'   => false,
                'message'   => $res['message'] ?? 'Gagal membuat link pembayaran Duitku.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        try {
            $db->table('ci_duitku_transactions')->insert([
                'rental_id'         => $rentalId,
                'merchant_order_id' => $res['merchantOrderId'],
                'reference'         => $res['reference'],
                'payment_method'    => $paymentMethod,
                'amount'            => $amount,
                'payment_url'       => $res['paymentUrl'],
                'va_number'         => $res['vaNumber'],
                'qr_string'         => $res['qrString'],
                'status'            => 'PENDING',
                'raw_response'      => json_encode($res['raw'] ?? []),
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[DuitkuController] save transaction error: ' . $e->getMessage());
        }

        return $this->response->setJSON([
            'success'         => true,
            'is_production'   => $duitku->isProduction(),
            'merchantOrderId' => $res['merchantOrderId'],
            'reference'       => $res['reference'],
            'paymentUrl'      => $res['paymentUrl'],
            'vaNumber'        => $res['vaNumber'],
            'qrString'        => $res['qrString'],
            'amount'          => $amount,
            'csrf_hash'       => csrf_hash(),
        ]);
    }

    /**
     * POST|GET duitku/callback
     * Webhook callback resmi dari Duitku saat pembayaran berhasil/gagal.
     */
    public function callback()
    {
        $merchantCode    = (string) ($this->request->getPost('merchantCode') ?? $this->request->getGet('merchantCode') ?? '');
        $amount          = (string) ($this->request->getPost('amount') ?? $this->request->getGet('amount') ?? '');
        $merchantOrderId = (string) ($this->request->getPost('merchantOrderId') ?? $this->request->getGet('merchantOrderId') ?? '');
        $resultCode      = (string) ($this->request->getPost('resultCode') ?? $this->request->getGet('resultCode') ?? '');
        $signature       = (string) ($this->request->getPost('signature') ?? $this->request->getGet('signature') ?? '');
        $reference       = (string) ($this->request->getPost('reference') ?? $this->request->getGet('reference') ?? '');

        if ($merchantCode === '' || $amount === '' || $merchantOrderId === '' || $signature === '') {
            return $this->response->setStatusCode(400)->setJSON(['status' => false, 'message' => 'Parameter callback tidak lengkap.']);
        }

        $duitku = new DuitkuService();
        if (!$duitku->verifyCallbackSignature($merchantCode, $amount, $merchantOrderId, $signature)) {
            log_message('warning', '[DuitkuCallback] Invalid signature for order ' . $merchantOrderId);
            return $this->response->setStatusCode(403)->setJSON(['status' => false, 'message' => 'Bad Signature']);
        }

        $db  = \Config\Database::connect();
        $trx = $db->table('ci_duitku_transactions')->where('merchant_order_id', $merchantOrderId)->get()->getRowArray();

        $newStatus = ($resultCode === '00') ? 'PAID' : 'FAILED';
        $payload   = json_encode($this->request->getPost() ?: $this->request->getGet());

        if ($trx) {
            $db->table('ci_duitku_transactions')->where('id', $trx['id'])->update([
                'status'           => $newStatus,
                'reference'        => $reference ?: $trx['reference'],
                'callback_payload' => $payload,
            ]);

            if ($newStatus === 'PAID' && !empty($trx['rental_id'])) {
                $rentalId = (int) $trx['rental_id'];
                $rental   = $db->table('ci_rentals')->where('rental_id', $rentalId)->get()->getRowArray();
                if ($rental) {
                    $paidBefore = (float) ($rental['jumlah_dibayar'] ?? 0);
                    $newPaid    = $paidBefore + (float) $amount;
                    $hari       = max(1, (int) ($rental['lama_sewa'] ?? 1));
                    $totalPrice = ($hari * (float) ($rental['harga_harian'] ?? 0))
                                + (float) ($rental['biaya_kirim'] ?? 0)
                                + (float) ($rental['jumlah_deposit'] ?? 0);

                    $payStatus = ($totalPrice > 0 && $newPaid < $totalPrice) ? 'sebagian' : 'sudah';
                    $db->table('ci_rentals')->where('rental_id', $rentalId)->update([
                        'status_pembayaran' => $payStatus,
                        'jumlah_dibayar'    => $newPaid,
                    ]);
                }
            }
        }

        return $this->response->setJSON(['status' => true, 'resultCode' => $resultCode, 'orderStatus' => $newStatus]);
    }
}
