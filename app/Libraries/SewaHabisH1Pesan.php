<?php

namespace App\Libraries;

/**
 * SewaHabisH1Pesan — penyusun pesan pengingat "masa sewa berakhir H-1".
 *
 * Dipisah dari SewaHabisH1Reminder supaya isi pesan bisa diuji tanpa database
 * (lihat tests/unit/sewa_habis_h1_test.php) dan supaya variabel pesan ada di
 * satu tempat saja.
 *
 * Variabel template yang tersedia:
 *   {sapaan} / {nama}  sapaan pelanggan (pribadi: nama_pribadi; perusahaan:
 *                      penanggung jawab + nama_perusahaan, atau "Tim <perusahaan>")
 *   {panggilan}        "kak" (pribadi) atau "Bapak/Ibu" (perusahaan)
 *   {tanggal}          tanggal selesai dalam bahasa Indonesia (17 Oktober 2026)
 *   {hari}             nama hari (Sabtu)
 *   {tanggal_iso}      2026-10-17
 *   {jumlah_unit}      10 unit
 *   {jenis_sewa}       pribadi / korporat
 *   {invoice_number}   nomor invoice sewa
 *   {opsi1} {opsi2}    teks opsi balas cepat
 */
class SewaHabisH1Pesan
{
    /** Template bawaan (dipakai kalau ci_broadcast_config belum punya baris) */
    public const TEMPLATE_BAWAAN = "Halo {sapaan} 👋\n\n"
        . "Masa sewa {jumlah_unit} laptop di *Istana Komputer* akan selesai *BESOK ({tanggal})*.\n"
        . "Apakah mau perpanjang atau tidak {panggilan}?\n\n"
        . "Balas *1* kalau mau *perpanjang sewa*\n"
        . "Balas *2* kalau sudah selesai dan minta kami *jadwalkan penjemputan unit*\n\n"
        . "Kalau perpanjang, tinggal info mau tambah berapa hari ya {panggilan}.\n"
        . "Terima kasih 🙏\n*Istana Komputer* — 0812-1084-6420";

    /**
     * Sapaan pelanggan.
     * pribadi    -> "Kak *Budi Santoso*"
     * perusahaan -> "Bpk. Ryan dari *PT Contoh*" / "Bapak/Ibu Nita dari *PT Contoh*"
     *               atau "Tim *PT Contoh*" kalau penanggung jawab tidak diisi.
     */
    public static function sapaan(array $row): string
    {
        $jenis      = strtolower(trim((string) ($row['jenis_sewa'] ?? '')));
        $pribadi    = trim((string) ($row['nama_pribadi'] ?? ''));
        $perusahaan = trim((string) ($row['nama_perusahaan'] ?? ''));
        $pj         = trim((string) ($row['nama_penanggung_jawab'] ?? ''));

        if ($jenis === 'perusahaan' || ($perusahaan !== '' && $pribadi === '')) {
            if ($perusahaan === '') return 'Kak';
            if ($pj === '') return 'Tim *' . $perusahaan . '*';
            if (preg_match('/^(bpk|pak|bapak|ibu|bu|mr|mrs|ms)\.?\s/i', $pj)) {
                return $pj . ' dari *' . $perusahaan . '*';
            }
            return 'Bapak/Ibu ' . $pj . ' dari *' . $perusahaan . '*';
        }
        if ($pribadi !== '') return 'Kak *' . $pribadi . '*';
        if ($perusahaan !== '') return 'Tim *' . $perusahaan . '*';
        return 'Kak';
    }

    /** Panggilan sopan di kalimat: pribadi "kak", perusahaan "Bapak/Ibu". */
    public static function panggilan(array $row): string
    {
        return strtolower(trim((string) ($row['jenis_sewa'] ?? ''))) === 'perusahaan'
            ? 'Bapak/Ibu' : 'kak';
    }

    /**
     * Render pesan. $unit boleh diberikan pemanggil (hasil hitung dari
     * total_laptop atau jumlah item sewa); kalau null dihitung dari total_laptop.
     */
    public static function render(array $row, string $targetDate, ?string $template = null, ?int $unit = null): string
    {
        $tpl   = $template ?: self::TEMPLATE_BAWAAN;
        $unit  = $unit !== null ? $unit : max(1, (int) ($row['total_laptop'] ?? 1));
        $jenis = strtolower(trim((string) ($row['jenis_sewa'] ?? 'pribadi')));

        $variabel = [
            '{sapaan}'         => self::sapaan($row),
            '{nama}'           => self::sapaan($row),
            '{panggilan}'      => self::panggilan($row),
            '{tanggal}'        => self::tanggalIndo($targetDate),
            '{tanggal_iso}'    => $targetDate,
            '{hari}'           => self::namaHari($targetDate),
            '{jumlah_unit}'    => $unit . ' unit',
            '{jenis_sewa}'     => $jenis === 'perusahaan' ? 'korporat' : 'pribadi',
            '{invoice_number}' => (string) ($row['invoice_number'] ?? '-'),
            '{opsi1}'          => '1 = perpanjang sewa',
            '{opsi2}'          => '2 = jadwalkan penjemputan unit',
        ];

        return str_replace(array_keys($variabel), array_values($variabel), $tpl);
    }

    /** 2026-10-17 -> "17 Oktober 2026" */
    public static function tanggalIndo(string $tanggal): string
    {
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
                  'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $ts = strtotime($tanggal);
        if ($ts === false) return $tanggal;
        return date('d', $ts) . ' ' . ($bulan[(int) date('n', $ts)] ?? date('n', $ts)) . ' ' . date('Y', $ts);
    }

    /** 2026-10-17 -> "Sabtu" */
    public static function namaHari(string $tanggal): string
    {
        $hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
                 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
        $ts = strtotime($tanggal);
        return $ts === false ? '' : ($hari[date('l', $ts)] ?? date('l', $ts));
    }
}
