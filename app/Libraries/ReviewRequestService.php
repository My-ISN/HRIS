<?php

namespace App\Libraries;

/**
 * Permintaan kuesioner per rental: buat token, kirim link via WhatsApp, kirim pengingat.
 * Dipakai oleh RentalCron::send_review_requests dan RentalReview::send_link (tombol manual).
 */
class ReviewRequestService
{
    /** Ambil / buat permintaan (1 rental = 1 baris, 1 token). */
    public function ensureRequest(int $rentalId): array
    {
        ReviewSetup::ensure();
        $db  = \Config\Database::connect();
        $row = $db->table('ci_rental_review_requests')->where('rental_id', $rentalId)->get()->getRowArray();
        if ($row) {
            return $row;
        }

        $db->table('ci_rental_review_requests')->insert([
            'rental_id'  => $rentalId,
            'token'      => bin2hex(random_bytes(16)),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return $db->table('ci_rental_review_requests')->where('rental_id', $rentalId)->get()->getRowArray();
    }

    public function link(string $token): string
    {
        return site_url('rental-review/t/' . $token);
    }

    public function findByToken(string $token): ?array
    {
        ReviewSetup::ensure();
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        return \Config\Database::connect()->table('ci_rental_review_requests')->where('token', $token)->get()->getRowArray() ?: null;
    }

    public function clientName(array $rental): string
    {
        $n = trim($rental['nama_pribadi'] ?? '');
        if ($n === '') {
            $n = trim($rental['nama_perusahaan'] ?? '');
        }
        return $n !== '' ? $n : 'Pelanggan';
    }

    public function message(array $rental, array $request, bool $reminder = false): string
    {
        $count = count(array_filter(ReviewSetup::activeQuestions(), fn($q) => $q['question_type'] === 'rating'));
        $inv   = $rental['invoice_number'] ?? '-';

        if ($reminder) {
            $m  = "⭐ *Pengingat Kuesioner Sewa*\n\n";
            $m .= 'Halo *' . $this->clientName($rental) . "*, kami belum menerima penilaian Anda untuk sewa laptop (Invoice {$inv}).\n";
            $m .= "Mohon luangkan 1 menit untuk mengisi kuesioner singkat ya:\n\n";
        } else {
            $m  = "⭐ *Bagaimana pengalaman sewa Anda?*\n\n";
            $m .= 'Halo *' . $this->clientName($rental) . "*, terima kasih telah menyewa laptop di Istana Komputer (Invoice {$inv}).\n";
            $m .= 'Mohon luangkan 1 menit untuk mengisi kuesioner singkat' . ($count > 0 ? " ({$count} pertanyaan, nilai 1–5)" : '') . ":\n\n";
        }
        $m .= '🔗 ' . $this->link($request['token']) . "\n\n";
        $m .= 'Masukan Anda sangat berarti bagi kami 🙏';
        return $m;
    }

    /** Kirim link (atau pengingat) via WhatsApp dan catat waktunya. */
    public function send(array $request, array $rental, bool $reminder = false): bool
    {
        if (empty($rental['whatsapp'])) {
            return false;
        }
        $ok = (new RentalBillingService())->sendWa($rental['whatsapp'], $this->message($rental, $request, $reminder));
        if ($ok) {
            \Config\Database::connect()->table('ci_rental_review_requests')
                ->where('request_id', $request['request_id'])
                ->update($reminder ? ['reminder_at' => date('Y-m-d H:i:s')] : ['sent_at' => date('Y-m-d H:i:s')]);
        }
        return $ok;
    }
}
