<?php

namespace App\Libraries;

class WhatsAppEmotionDetector
{
    public static function analyze(string $message, array $history = []): array
    {
        $text = mb_strtolower(trim($message), 'UTF-8');
        $result = [
            'emotion' => 'NORMAL',
            'state' => 'ACTIVE',
            'confidence' => 0.95,
            'reason' => 'Pesan normal',
            'action' => 'respond',
        ];

        if ($text === '') {
            return $result;
        }

        if (preg_match('/\b(?:bercanda|becanda|cuma bercanda|wkwk|haha)\b/u', $text)
            && preg_match('/\b(?:marah|emosi|kesal|jengkel)\b/u', $text)) {
            return $result;
        }

        if (preg_match('/\b(?:stop|berhenti|sudah cukup|udah cukup|cukup dulu|no more messages?)\b/u', $text)
            || preg_match('/\b(?:jangan|ga usah|gak usah|nggak usah|tidak usah|tak usah)\b.{0,50}\b(?:chat|pesan|hubungi|hubungin|kontak|balas|wa|telepon|ganggu|menghubungi)\b/u', $text)
            || preg_match('/\b(?:jangan|ga usah|gak usah|nggak usah|tidak usah|tak usah)\s+kirim\s+(?:pesan|chat|wa)\b/u', $text)
            || preg_match('/\b(?:tidak usah|ga usah|gak usah|nggak usah)\s+(?:dibalas|balas|dihubungi|hubungi|dikirimi|kirim)\b/u', $text)
            || preg_match('/\b(?:tidak|nggak|enggak|ga|gak)\s+(?:ingin|mau)\s+(?:menerima\s+)?(?:pesan|chat|wa|dihubungi|dikirimi|dibalas|diganggu)\b/u', $text)) {
            return [
                'emotion' => 'TIDAK INGIN DIGANGGU',
                'state' => 'STOP_REQUESTED',
                'confidence' => 0.99,
                'reason' => 'Permintaan eksplisit untuk menghentikan pesan atau kontak',
                'action' => 'stop',
            ];
        }

        if (preg_match('/\b(?:saya|aku|sy)?\s*(?:mau|ingin|pengen|minta|tolong|boleh|bisa)\s*(?:bicara|berbicara|ngomong|chat)?\s*(?:dengan|sama|ke)?\s*(?:admin|manusia|orang asli|staf|sales|cs)\b/u', $text)
            || preg_match('/\b(?:mau|ingin|pengen|minta|tolong|boleh|bisa)\s+(?:bicara|berbicara|ngomong|chat)\s+(?:dengan|sama|ke)\s+customer service\b/u', $text)
            || preg_match('/\b(?:sambungkan|hubungkan|alihk(?:an)?)\s+(?:saya\s+)?(?:ke|dengan)\s+(?:admin|manusia|orang|staf|sales|cs)\b/u', $text)
            || preg_match('/\b(?:minta|panggil)\s+(?:admin|cs|sales|staf)\b/u', $text)
            || preg_match('/\b(?:sambungkan|hubungkan)\s+admin\b/u', $text)
            // "ada admin" saja TIDAK cukup. Pertanyaan wajar soal Biaya Admin
            // ("Koq ada admin juga 7rb ?", 12 Okt 2026 10:31 WIB, nomor
            // 6285777243870) pernah dinyatakan MEMINTA MANUSIA; sesudahnya seluruh
            // pesan pelanggan itu dibiarkan tanpa balasan. Yang dianggap meminta
            // manusia hanya bentuk AJAKAN: "mana admin", "ada admin yang bisa...",
            // "ada admin online/gak?" — bukan kemunculan kata "ada admin".
            || preg_match('/\b(?:mana|dimana|di\s*mana)\s+(?:admin|cs)(?:nya)?\b/u', $text)
            || preg_match('/\bada\s+(?:admin|cs)(?:nya)?\s+(?:yang|yg)\s+(?:bisa|bsa|dapat|mau|siap)\b/u', $text)
            || preg_match('/\bada\s+(?:admin|cs)(?:nya)?\s*(?:online|aktif|jaga|bertugas|standby)\b/u', $text)
            || preg_match('/\bada\s+(?:admin|cs)(?:nya)?\s*(?:gak|ga|gk|nggak|ngga|tidak|tdk|g|ya|dong)?\s*\?/u', $text)
            || preg_match('/^\s*ada\s+(?:admin|cs)(?:nya)?\s*[.!]*$/u', $text)
            || preg_match('/\b(?:hubungi|telepon|chat)\s+(?:admin|cs|sales)\b/u', $text)
            || preg_match('/^(?:admin|cs|customer service|operator|sales)[.!?]*$/u', $text)) {
            return [
                'emotion' => 'MEMINTA MANUSIA',
                'state' => 'HUMAN_HANDOFF',
                'confidence' => 0.98,
                'reason' => 'Pelanggan meminta ditangani staf manusia',
                'action' => 'handoff',
            ];
        }

        $isRepeatedQuestion = self::isRepeatedQuestion($text, $history);
        if ($isRepeatedQuestion) {
            return [
                'emotion' => 'BINGUNG',
                'state' => 'CAUTION',
                'confidence' => 0.82,
                'reason' => 'Pertanyaan yang sama diulang setelah respons sebelumnya',
                'action' => 'clarify',
            ];
        }

        if (preg_match('/\b(?:jawab|jawabnya|balas|respon|respons)\b.{0,55}\b(?:salah terus|salah lagi|ngaco|tidak nyambung|ga nyambung|gak nyambung|muter(?:-muter)? terus)\b/u', $text)
            || preg_match('/\b(?:jawaban|jawabannya|respon|respons|layanan|pelayanan)\b.{0,40}\b(?:tidak jelas|gak jelas|ga jelas|nggak jelas|muter-muter|berulang terus)\b/u', $text)
            || preg_match('/\b(?:dari tadi|sudah saya bilang|udah saya bilang|sudah ditanya|udah ditanya)\b.{0,70}\b(?:jawab|balas|respon|respons|tanya|salah|berulang|ulang)\b/u', $text)
            || preg_match('/\b(?:jawab yang benar|jawab yg bener|tolong baca dulu|kok tidak paham|kok ga paham|kok gak paham)\b/u', $text)
            || preg_match('/\b(?:bikin|membuat)\s+(?:saya|aku)\s+(?:jadi\s+)?(?:kesal|jengkel|marah|kecewa|muak|frustrasi)\b/u', $text)
            || (preg_match('/(?:!{2,}|\?{2,})/u', $text) && preg_match('/\b(?:kok|dari tadi|jawab|balas|respon|salah|lama|muter)\b/u', $text))
            || preg_match('/\b(?:anjing|anjir|anying|asu|bangsat|bajingan|kontol|kntl|memek|pantek|tai|taek|bego|goblok|tolol|gblk|idiot|brengsek|kampret)\b/u', $text)
            || preg_match('/\b(?:saya|aku|sy)\s+(?:lagi\s+)?(?:kesal|jengkel|marah|kecewa|muak|dongkol|geram|frustrasi)\b/u', $text)) {
            return [
                'emotion' => 'MARAH',
                'state' => 'PAUSED_EMOTION',
                'confidence' => 0.94,
                'reason' => 'Keluhan langsung, bahasa kasar, atau ketidakpuasan yang jelas',
                'action' => 'pause',
            ];
        }

        if (preg_match('/\b(?:bingung|kurang paham|belum paham|belum ngerti|tidak paham|nggak paham|ga ngerti|gak ngerti|maksudnya gimana|gimana maksudnya)\b/u', $text)) {
            return [
                'emotion' => 'BINGUNG',
                'state' => 'CAUTION',
                'confidence' => 0.86,
                'reason' => 'Pelanggan menyatakan belum memahami jawaban',
                'action' => 'clarify',
            ];
        }

        if (preg_match('/\b(?:masih ragu|belum yakin|pikir-pikir dulu|dipikir dulu|pertimbangkan dulu|bandingkan dulu|bandingin dulu|nanti dulu|terlalu mahal|mahal juga)\b/u', $text)) {
            return [
                'emotion' => 'RAGU',
                'state' => 'CAUTION',
                'confidence' => 0.82,
                'reason' => 'Pelanggan menyatakan masih mempertimbangkan pilihan',
                'action' => 'respond_cautiously',
            ];
        }

        if ((preg_match('/\b(?:capek|cape|kesal|jengkel|kecewa|muak|dongkol|geram|frustrasi)\b.{0,40}\b(?:bot|jawab|balas|respon|respons|layanan|pelayanan|ngulang|ulang|tanya)\b/u', $text)
                || preg_match('/\b(?:bot|jawab|balas|respon|respons|layanan|pelayanan|ngulang|ulang|tanya)\b.{0,40}\b(?:capek|cape|kesal|jengkel|kecewa|muak|dongkol|geram|frustrasi)\b/u', $text))
            && !preg_match('/\b(?:tidak|nggak|enggak|ga|gak|bukan)\s+(?:sedang\s+)?(?:capek|cape|kesal|jengkel|kecewa|muak|dongkol|geram|frustrasi)\b/u', $text)) {
            return [
                'emotion' => 'MULAI KESAL',
                'state' => 'PAUSED_EMOTION',
                'confidence' => 0.78,
                'reason' => 'Ada indikasi langsung ketidaknyamanan pelanggan',
                'action' => 'pause',
            ];
        }

        return $result;
    }

    private static function isRepeatedQuestion(string $text, array $history): bool
    {
        $history = array_slice($history, -6);
        $normalized = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);
        $normalized = trim(preg_replace('/\s+/u', ' ', $normalized));
        // Pesan pendek wajar diulang pelanggan (sapaan, "mau sewa", "halo") dan itu
        // BUKAN tanda kebingungan. Hanya pertanyaan panjang yang diulang setelah
        // dijawab yang layak diklarifikasi.
        if (mb_strlen($normalized, 'UTF-8') < 20) {
            return false;
        }

        // Sapaan atau niat sewa yang diulang juga bukan kebingungan.
        if (preg_match('/^(?:halo|hallo|hai|hi|hello|permisi|assalamualaikum|selamat (?:pagi|siang|sore|malam)|mau sewa|mau rental|mau nyewa|sewa|info|min|kak)\b/u', $normalized)) {
            return false;
        }

        $seenMatchingUser = false;
        $seenAssistantAfterMatch = false;
        foreach ($history as $entry) {
            if (($entry['role'] ?? '') === 'user') {
                $previous = mb_strtolower(trim((string)($entry['content'] ?? '')), 'UTF-8');
                $previous = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $previous);
                $previous = trim(preg_replace('/\s+/u', ' ', $previous));
                if ($previous === $normalized) {
                    $seenMatchingUser = true;
                    $seenAssistantAfterMatch = false;
                }
            } elseif (($entry['role'] ?? '') === 'assistant' && $seenMatchingUser) {
                $seenAssistantAfterMatch = true;
            }
        }

        return $seenMatchingUser && $seenAssistantAfterMatch;
    }
}
