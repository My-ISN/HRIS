<?php

namespace App\Libraries;

use App\Models\RentalBillingModel;

/**
 * Menerbitkan tagihan bulanan sewa: buat link bayar Flip, kirim WhatsApp, kirim push notif.
 * Dipakai oleh RentalCron::issue_monthly_billings (otomatis tanggal 1)
 * dan RentalController::billing_send (tombol manual di tab "Tagihan Bulanan").
 */
class RentalBillingService
{
    private RentalBillingModel $model;

    public function __construct()
    {
        $this->model = new RentalBillingModel();
    }

    // ─────────────────────────────────────────────────────────────
    // Terbitkan tagihan
    // ─────────────────────────────────────────────────────────────

    /**
     * Ubah tagihan 'scheduled' -> 'issued', buat link bayar, kirim WA + push.
     * Aman dipanggil ulang: tagihan yang sudah 'paid' tidak disentuh.
     *
     * @param array $billing baris ci_rental_billings
     * @param array $rental  minimal: renter_id, invoice_number, whatsapp, nama_pribadi, nama_perusahaan
     * @param bool  $notify  kirim WhatsApp & push notifikasi (default: true)
     * @return array ['ok'=>bool, 'payment_url'=>?string, 'wa_sent'=>bool, 'message'=>string]
     */
    public function issue(array $billing, array $rental, bool $notify = true): array
    {
        if (($billing['status'] ?? '') === 'paid') {
            return ['ok' => false, 'payment_url' => $billing['payment_url'] ?? null, 'wa_sent' => false, 'message' => 'Tagihan sudah lunas.'];
        }

        $billingId = (int) $billing['billing_id'];

        $this->model->update($billingId, [
            'status'    => 'issued',
            'issued_at' => ($billing['issued_at'] ?? null) ?: date('Y-m-d H:i:s'),
        ]);

        $url = $this->ensureLink($billing, $rental);
        $billing = $this->model->find($billingId);

        $waSent = false;
        if ($notify && !empty($rental['whatsapp'])) {
            $waSent = $this->sendWa($rental['whatsapp'], $this->buildMessage($billing, $rental));
            if ($waSent) {
                $this->model->update($billingId, ['wa_sent_at' => date('Y-m-d H:i:s')]);
            }
        }

        if ($notify) {
            $this->push($billing, $rental);
        }

        return [
            'ok'          => true,
            'payment_url' => $url,
            'wa_sent'     => $waSent,
            'message'     => $url ? 'Tagihan terbit.' : 'Tagihan terbit, tetapi link Flip gagal dibuat.',
        ];
    }

    /** Kirim ulang WA untuk tagihan yang sudah terbit (buat link baru bila belum ada / $forceNewLink). */
    public function resend(array $billing, array $rental, bool $forceNewLink = false): array
    {
        if (($billing['status'] ?? '') === 'paid') {
            return ['ok' => false, 'message' => 'Tagihan sudah lunas.'];
        }
        if (($billing['status'] ?? '') === 'scheduled') {
            return $this->issue($billing, $rental);
        }

        $url     = $this->ensureLink($billing, $rental, $forceNewLink);
        $billing = $this->model->find((int) $billing['billing_id']);
        $waSent  = false;
        if (!empty($rental['whatsapp'])) {
            $waSent = $this->sendWa($rental['whatsapp'], $this->buildMessage($billing, $rental));
            if ($waSent) {
                $this->model->update((int) $billing['billing_id'], ['wa_sent_at' => date('Y-m-d H:i:s')]);
            }
        }
        return [
            'ok'          => true,
            'payment_url' => $url,
            'wa_sent'     => $waSent,
            'message'     => $waSent ? 'Tagihan dikirim ulang via WhatsApp.' : ($url ? 'Link dibuat, WhatsApp tidak terkirim.' : 'Link Flip gagal dibuat.'),
        ];
    }

    // ─────────────────────────────────────────────────────────────
    // Link pembayaran Flip
    // ─────────────────────────────────────────────────────────────

    public function ensureLink(array $billing, array $rental, bool $force = false): ?string
    {
        if (!$force && !empty($billing['payment_url'])) {
            return $billing['payment_url'];
        }
        if ((float) $billing['amount'] <= 0) {
            return null;
        }

        try {
            $flip  = new \App\Libraries\FlipService();
            $title = 'Sewa ' . ($rental['invoice_number'] ?? '') . ' Bulan ' . $billing['period_no'] . '/' . $billing['period_total'];
            $bill  = $flip->createBill($title, (float) $billing['amount'], [
                'name'  => $this->clientName($rental),
                'phone' => $rental['whatsapp'] ?? '',
            ]);

            log_message('info', 'RentalBilling FLIP_BILL: ' . json_encode($bill));

            $url    = $bill->link_url ?? $bill->payment_url ?? null;
            $billId = $bill->link_id ?? $bill->id ?? null;
            if (empty($url) || empty($billId)) {
                return null;
            }
            if (!preg_match('~^(?:f|ht)tps?://~i', $url)) {
                $url = 'https://' . $url;
            }

            $this->model->update((int) $billing['billing_id'], [
                'flip_bill_id' => (string) $billId,
                'payment_url'  => $url,
            ]);
            return $url;
        } catch (\Throwable $e) {
            log_message('error', 'RentalBilling ensureLink: ' . $e->getMessage());
            return null;
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Pesan & notifikasi
    // ─────────────────────────────────────────────────────────────

    public function clientName(array $rental): string
    {
        $n = trim($rental['nama_pribadi'] ?? '');
        if ($n === '') {
            $n = trim($rental['nama_perusahaan'] ?? '');
        }
        return $n !== '' ? $n : 'Penyewa';
    }

    public function buildMessage(array $billing, array $rental): string
    {
        $fmt = fn($d) => date('d/m/Y', strtotime($d));

        $msg  = "🧾 *Tagihan Sewa Laptop – Bulan ke {$billing['period_no']} dari {$billing['period_total']}*\n\n";
        $msg .= 'Halo *' . $this->clientName($rental) . "*,\n";
        $msg .= "tagihan sewa laptop Anda sudah terbit:\n\n";
        $msg .= '📋 *Invoice:* ' . ($rental['invoice_number'] ?? '-') . "\n";
        $msg .= '📅 *Periode:* ' . $fmt($billing['period_start']) . ' – ' . $fmt($billing['period_end']) . "\n";
        $msg .= '💰 *Nominal:* Rp ' . number_format((float) $billing['amount'], 0, ',', '.') . "\n";
        $msg .= '⏰ *Jatuh tempo:* ' . $fmt($billing['due_date']) . "\n\n";

        if (!empty($billing['payment_url'])) {
            $msg .= "🔗 *Link Bayar:*\n" . $billing['payment_url'] . "\n\n";
            $msg .= "Silakan klik link di atas untuk menyelesaikan pembayaran. Terima kasih 🙏";
        } else {
            $msg .= "Silakan hubungi kami untuk detail pembayaran. Terima kasih 🙏";
        }
        return $msg;
    }

    private function push(array $billing, array $rental): void
    {
        try {
            if (empty($rental['renter_id'])) {
                return;
            }
            $db     = \Config\Database::connect();
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $rental['renter_id'])->get()->getResultArray();
            if (empty($tokens)) {
                return;
            }
            \App\Controllers\MobileApi::send_push(
                array_column($tokens, 'fcm_token'),
                'Tagihan Sewa Bulan ke ' . $billing['period_no'],
                'Tagihan #' . ($rental['invoice_number'] ?? '') . ' sebesar Rp ' . number_format((float) $billing['amount'], 0, ',', '.')
                    . ' jatuh tempo ' . date('d M Y', strtotime($billing['due_date'])) . '.',
                [
                    'type'           => 'rental_monthly_billing',
                    'rental_id'      => $billing['rental_id'],
                    'billing_id'     => $billing['billing_id'],
                    'click_action'   => 'FLUTTER_NOTIFICATION_CLICK',
                ]
            );
        } catch (\Throwable $e) {
            log_message('error', 'RentalBilling push: ' . $e->getMessage());
        }
    }

    // ─────────────────────────────────────────────────────────────
    // WhatsApp (Wablas) – konfigurasi dari DB ci_bot_wa_config / bot_config.json
    // ─────────────────────────────────────────────────────────────

    public function sendWa(string $phone, string $message): bool
    {
        $phone = preg_replace('/\D/', '', $phone);
        if ($phone === '') {
            return false;
        }
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (!str_starts_with($phone, '62')) {
            $phone = '62' . $phone;
        }

        $cfg = $this->wablasConfig();
        if (empty($cfg['token'])) {
            log_message('error', 'RentalBilling WA: token Wablas tidak ditemukan.');
            return false;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $cfg['url'] . '/api/send-message',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['phone' => $phone, 'message' => $message]),
            CURLOPT_HTTPHEADER     => ['Authorization: ' . $cfg['token']],
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $result = curl_exec($curl);
        $code   = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        log_message('info', "RentalBilling WA: phone=$phone http=$code result=" . (is_string($result) ? substr($result, 0, 200) : ''));
        return $code == 200;
    }

    private function wablasConfig(): array
    {
        try {
            $db  = \Config\Database::connect();
            $row = $db->table('ci_bot_wa_config')->get()->getRowArray();
            if ($row && !empty($row['config_json'])) {
                $cfg = json_decode($row['config_json'], true) ?: [];
                if (!empty($cfg['wablas_token'])) {
                    return ['token' => trim($cfg['wablas_token']), 'url' => rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')];
                }
            }
        } catch (\Throwable $e) {
        }

        foreach ([FCPATH . 'bot/bot_config.json', FCPATH . '../../bot/bot_config.json'] as $path) {
            if (file_exists($path)) {
                $cfg = json_decode(file_get_contents($path), true) ?: [];
                if (!empty($cfg['wablas_token'])) {
                    return ['token' => trim($cfg['wablas_token']), 'url' => rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')];
                }
            }
        }
        return ['token' => '', 'url' => 'https://sby.wablas.com'];
    }
}
