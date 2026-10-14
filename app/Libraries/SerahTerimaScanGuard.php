<?php

namespace App\Libraries;

/**
 * SerahTerimaScanGuard — pagar "SATU INVOICE, SATU SCAN" untuk serah & terima laptop.
 *
 * Aturan pemilik (14 Okt 2026): satu invoice/rental hanya boleh di-scan SEKALI
 * untuk KIRIM dan SEKALI untuk TERIMA. Scan kedua harus ditolak dengan pesan
 * yang jelas (siapa & kapan), dan percobaan dobel dalam waktu sangat dekat
 * (klik/scan dobel) tidak boleh membuat dua catatan.
 *
 * Sumber bukti "sudah pernah discan" memakai kolom & tabel yang SUDAH ADA
 * (tidak perlu kolom penanda baru):
 *
 *   KIRIM (serah)  : ci_rentals.status = 'confirmed' (hanya endpoint ini yang
 *                    menyetelnya), ci_rentals.foto_kirim / video_kirim terisi,
 *                    atau baris riwayat serah terima ci_kurir_delivery_logs
 *                    dengan tipe_aktivitas = 'pengantaran'.
 *   TERIMA (kembali): ci_rentals.status = 'completed', ci_rentals.foto_pengembalian /
 *                    foto_pengembalian_client / video_pengembalian terisi, atau
 *                    baris ci_kurir_delivery_logs tipe_aktivitas = 'penjemputan'.
 *
 * Kelas ini sengaja PURE (tanpa I/O): pemanggil yang mengambil baris rental &
 * baris riwayat, sehingga keputusannya bisa diuji ulang dengan data nyata.
 */
class SerahTerimaScanGuard
{
    /** Status rental yang berarti tahap KIRIM sudah terlewati. */
    public const STATUS_SUDAH_KIRIM = ['confirmed', 'pengembalian', 'completed'];

    /** Status rental yang berarti tahap TERIMA sudah terlewati. */
    public const STATUS_SUDAH_TERIMA = ['completed'];

    public const LABEL_KIRIM  = 'SERAH TERIMA (kirim)';
    public const LABEL_TERIMA = 'TERIMA (pengembalian)';

    /**
     * Alasan rental ini sudah pernah discan untuk KIRIM.
     *
     * @param array       $rental     baris ci_rentals
     * @param array|null  $logKirim   baris ci_kurir_delivery_logs 'pengantaran' (bila ada)
     * @param string|null $namaKurir  nama petugas/kurir bila bisa dibaca
     *
     * @return array|null null = BOLEH discan; array = sudah pernah + rinciannya
     */
    public static function alasanSudahKirim(array $rental, ?array $logKirim = null, ?string $namaKurir = null): ?array
    {
        $status = (string)($rental['status'] ?? '');
        $adaFoto = !empty($rental['foto_kirim']) || !empty($rental['video_kirim']);
        $adaLog = !empty($logKirim);

        if (!in_array($status, self::STATUS_SUDAH_KIRIM, true) && !$adaFoto && !$adaLog) {
            return null;
        }

        // Ambil petugas & tanggal dari bukti yang paling spesifik lebih dulu.
        $oleh = null;
        $tanggal = null;
        if ($adaLog) {
            $oleh = self::labelPetugas((int)($logKirim['kurir_id'] ?? 0), $namaKurir);
            $tanggal = self::tanggal($logKirim['created_at'] ?? null, $logKirim['tanggal'] ?? null);
        }
        if ($oleh === null) {
            $oleh = self::labelPetugas((int)($rental['kurir_id'] ?? 0), $namaKurir);
        }
        if ($tanggal === null) {
            $tanggal = self::tanggal($rental['updated_at'] ?? null, $rental['tanggal_kirim'] ?? null);
        }

        $bukti = [];
        if (in_array($status, self::STATUS_SUDAH_KIRIM, true)) {
            $bukti[] = 'status rental sudah "' . $status . '"';
        }
        if ($adaFoto) {
            $bukti[] = 'sudah ada foto/video serah terima tersimpan';
        }
        if ($adaLog) {
            $bukti[] = 'sudah ada riwayat pengantaran kurir';
        }

        return [
            'scan'    => 'kirim',
            'kode'    => 'SUDAH_DISCAN_KIRIM',
            'oleh'    => $oleh,
            'tanggal' => $tanggal,
            'bukti'   => implode('; ', $bukti),
            'pesan'   => self::susunPesan(
                self::LABEL_KIRIM,
                (string)($rental['invoice_number'] ?? ('rental #' . ($rental['rental_id'] ?? '-'))),
                $tanggal,
                $oleh,
                implode('; ', $bukti)
            ),
        ];
    }

    /**
     * Alasan rental ini sudah pernah discan untuk TERIMA.
     *
     * @return array|null null = BOLEH discan; array = sudah pernah + rinciannya
     */
    public static function alasanSudahTerima(array $rental, ?array $logTerima = null, ?string $namaKurir = null): ?array
    {
        $status = (string)($rental['status'] ?? '');
        $adaFoto = !empty($rental['foto_pengembalian'])
            || !empty($rental['foto_pengembalian_client'])
            || !empty($rental['video_pengembalian']);
        $adaLog = !empty($logTerima);

        if (!in_array($status, self::STATUS_SUDAH_TERIMA, true) && !$adaFoto && !$adaLog) {
            return null;
        }

        $oleh = null;
        $tanggal = null;
        if ($adaLog) {
            $oleh = self::labelPetugas((int)($logTerima['kurir_id'] ?? 0), $namaKurir);
            $tanggal = self::tanggal($logTerima['created_at'] ?? null, $logTerima['tanggal'] ?? null);
        }
        if ($oleh === null) {
            $oleh = self::labelPetugas((int)($rental['kurir_jemput_id'] ?? 0), $namaKurir);
        }
        if ($tanggal === null) {
            $tanggal = self::tanggal($rental['updated_at'] ?? null, $rental['tanggal_jemput'] ?? null);
        }

        $bukti = [];
        if (in_array($status, self::STATUS_SUDAH_TERIMA, true)) {
            $bukti[] = 'status rental sudah "' . $status . '"';
        }
        if ($adaFoto) {
            $bukti[] = 'sudah ada foto/video pengembalian tersimpan';
        }
        if ($adaLog) {
            $bukti[] = 'sudah ada riwayat penjemputan kurir';
        }

        return [
            'scan'    => 'terima',
            'kode'    => 'SUDAH_DISCAN_TERIMA',
            'oleh'    => $oleh,
            'tanggal' => $tanggal,
            'bukti'   => implode('; ', $bukti),
            'pesan'   => self::susunPesan(
                self::LABEL_TERIMA,
                (string)($rental['invoice_number'] ?? ('rental #' . ($rental['rental_id'] ?? '-'))),
                $tanggal,
                $oleh,
                implode('; ', $bukti)
            ),
        ];
    }

    /**
     * Pesan galat yang menjelaskan sebab, waktu, dan siapa — TANPA tombol override.
     * Jalan keluar salah scan = laporkan ke admin/IT (tidak ada jalur paksa dari aplikasi).
     */
    public static function susunPesan(string $label, string $invoice, ?string $tanggal, ?string $oleh, string $bukti = ''): string
    {
        $pesan = 'Invoice ' . $invoice . ' sudah pernah discan untuk ' . $label;
        if (!empty($tanggal)) {
            $pesan .= ' pada ' . $tanggal;
        }
        if (!empty($oleh)) {
            $pesan .= ' oleh ' . $oleh;
        }
        $pesan .= '. Satu invoice hanya boleh discan sekali untuk kirim dan sekali untuk terima, '
            . 'jadi scan ini TIDAK diproses dan data yang sudah tercatat tidak diubah.';
        if ($bukti !== '') {
            $pesan .= ' Bukti: ' . $bukti . '.';
        }
        $pesan .= ' Bila ini salah scan (mis. invoice/unit bukan milik Anda), laporkan ke admin/IT — '
            . 'pembetulannya dilakukan manual oleh admin, tidak ada tombol paksa di aplikasi.';

        return $pesan;
    }

    /** Label petugas: "kurir #184 (Budi Santoso)" atau netral bila id kosong. */
    private static function labelPetugas(int $userId, ?string $nama): ?string
    {
        if ($userId <= 0) {
            return null;
        }
        $nama = trim((string)$nama);

        return $nama !== '' ? ('petugas #' . $userId . ' (' . $nama . ')') : ('petugas #' . $userId);
    }

    /** Tanggal yang bisa dibaca manusia; utamakan created_at (jam) lalu tanggal (hari). */
    private static function tanggal($createdAt, $tanggal): ?string
    {
        foreach ([$createdAt, $tanggal] as $nilai) {
            $nilai = trim((string)$nilai);
            if ($nilai === '' || $nilai === '0000-00-00' || $nilai === '0000-00-00 00:00:00') {
                continue;
            }
            $ts = strtotime($nilai);
            if ($ts !== false) {
                return date('d/m/Y H:i', $ts);
            }
        }

        return null;
    }
}
