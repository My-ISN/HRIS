<?php
/**
 * UJI LOGIKA — pengingat masa sewa berakhir H-1 (repo HRIS).
 *
 * Dijalankan tanpa PHPUnit dan TANPA database:
 *     php tests/unit/sewa_habis_h1_test.php
 * Keluar dengan kode 0 kalau semua lulus, 1 kalau ada yang gagal.
 *
 * Yang diuji:
 *   1. sapaan penyusun pesan (pribadi, perusahaan tanpa/ dengan penanggung jawab)
 *   2. normalisasi + validasi nomor WhatsApp (data nyata: banyak nomor kosong/dummy)
 *   3. pemilihan tanggal selesai (tanggal_jemput / invoice_due_date / hitung ulang)
 *   4. render template: semua variabel terisi, tidak ada {…} yang tertinggal
 *   5. aturan lewati (status selesai/batal/masalah, nomor tidak valid)
 *   6. gerbang pengiriman nyata: default MATI, hanya boleh setelah flag dinyalakan
 *   7. pembatas laju kirim + callback pengirim (pengirim palsu, tidak menyentuh WAHA)
 */

require_once __DIR__ . '/../../app/Libraries/SewaHabisH1Reminder.php';

use App\Libraries\SewaHabisH1Reminder;

$lulus = 0;
$gagal = [];

function cek(string $judul, $harapan, $dapat): void
{
    global $lulus, $gagal;
    if ($harapan === $dapat) {
        $lulus++;
        echo "  LULUS  {$judul}\n";
        return;
    }
    $gagal[] = $judul;
    echo "  GAGAL  {$judul}\n         harap: " . var_export($harapan, true) . "\n         dapat: " . var_export($dapat, true) . "\n";
}

$rem = new SewaHabisH1Reminder(null); // tanpa database: hanya logika murni

echo "1. Sapaan nama\n";
cek('pribadi pakai nama_pribadi',
    'Kak *Budi Santoso*',
    SewaHabisH1Reminder::sapaan(['jenis_sewa' => 'pribadi', 'nama_pribadi' => 'Budi Santoso']));
cek('perusahaan tanpa penanggung jawab -> Tim',
    'Tim *PT Contoh Jaya*',
    SewaHabisH1Reminder::sapaan(['jenis_sewa' => 'perusahaan', 'nama_perusahaan' => 'PT Contoh Jaya', 'nama_pribadi' => '']));
cek('perusahaan + penanggung jawab bergelar',
    'Bpk. Ryan dari *PT Contoh Jaya*',
    SewaHabisH1Reminder::sapaan(['jenis_sewa' => 'perusahaan', 'nama_perusahaan' => 'PT Contoh Jaya', 'nama_penanggung_jawab' => 'Bpk. Ryan']));
cek('perusahaan + penanggung jawab tanpa gelar',
    'Bapak/Ibu Nita Noviani dari *PT Contoh Jaya*',
    SewaHabisH1Reminder::sapaan(['jenis_sewa' => 'perusahaan', 'nama_perusahaan' => 'PT Contoh Jaya', 'nama_penanggung_jawab' => 'Nita Noviani']));

echo "\n2. Nomor WhatsApp\n";
cek('08xx dinormalisasi ke 628xx', '628123456789', $rem->normalisasiNomor('0812-3456-789'));
cek('+62xx diterima', '628123456789', $rem->normalisasiNomor('+628123456789'));
cek('nomor seluler valid', true, $rem->nomorValid('+62 812-3456-789'));
cek('nomor kosong tidak valid', false, $rem->nomorValid(''));
cek('nomor dummy "+62" tidak valid', false, $rem->nomorValid('+62'));
cek('nomor dummy 2345xxxx tidak valid', false, $rem->nomorValid('23456789'));
cek('nomor uji 62800000xx tidak valid', false, $rem->nomorValid('6280000000009'));
cek('ekor nomor: 9 digit terakhir setelah non-digit dibuang', '223456889', $rem->ekorNomor('+62 812-23456v889'));
cek('kunci log anti-dobel memuat rental_id', 'sewa_habis_h1:sewa_881', $rem->kunci(['rental_id' => 881]));

echo "\n3. Tanggal selesai\n";
$rowJemput = ['tanggal_jemput' => '2026-10-17', 'invoice_due_date' => '2026-10-15', 'tanggal_kirim' => '2026-10-10', 'lama_sewa' => 7];
$rowDue    = ['tanggal_jemput' => null, 'invoice_due_date' => '2026-10-17', 'tanggal_kirim' => '2026-10-10', 'lama_sewa' => 7];
cek('tanggal_jemput lebih diutamakan', '2026-10-17', $rem->tanggalSelesai($rowJemput));
cek('fallback invoice_due_date', '2026-10-17', $rem->tanggalSelesai($rowDue));
$remHitung = new SewaHabisH1Reminder(null, ['pakai_tanggal_kirim' => true]);
cek('flag pakai_tanggal_kirim: kirim + lama_sewa', '2026-10-17', $remHitung->tanggalSelesai(['tanggal_kirim' => '2026-10-10', 'lama_sewa' => 7, 'invoice_due_date' => '2026-10-15']));

echo "\n4. Render pesan\n";
$pesanPribadi = $rem->renderPesan(
    ['jenis_sewa' => 'pribadi', 'nama_pribadi' => 'Budi', 'total_laptop' => 1, 'invoice_number' => 'INV-1'],
    '2026-10-17'
);
cek('sapaan pribadi masuk', true, str_contains($pesanPribadi, 'Halo Kak *Budi*'));
cek('tanggal Indonesia masuk', true, str_contains($pesanPribadi, 'BESOK (17 Oktober 2026)'));
cek('jumlah unit masuk', true, str_contains($pesanPribadi, 'Masa sewa 1 unit laptop'));
cek('tawaran perpanjang ada', true, str_contains($pesanPribadi, 'perpanjang'));
cek('tawaran penjemputan ada', true, str_contains($pesanPribadi, 'jadwalkan penjemputan unit'));
cek('opsi balas 1 dan 2 ada', true, str_contains($pesanPribadi, '*1*') && str_contains($pesanPribadi, '*2*'));
cek('panggilan pribadi = kak', true, str_contains($pesanPribadi, 'tidak kak?'));
cek('tidak ada variabel tertinggal', false, (bool) preg_match('/\{[a-z_]+\}/', $pesanPribadi));

$pesanPerusahaan = $rem->renderPesan(
    ['jenis_sewa' => 'perusahaan', 'nama_perusahaan' => 'PT Contoh', 'nama_penanggung_jawab' => 'Bpk. Ryan', 'total_laptop' => 10],
    '2027-04-01'
);
cek('sapaan perusahaan + PJ masuk', true, str_contains($pesanPerusahaan, 'Halo Bpk. Ryan dari *PT Contoh*'));
cek('panggilan perusahaan = Bapak/Ibu', false, str_contains($pesanPerusahaan, 'kak?'));
cek('jumlah unit 10 masuk', true, str_contains($pesanPerusahaan, '10 unit laptop'));

echo "\n5. Aturan lewati\n";
$dasar = ['rental_id' => 1, 'jenis_sewa' => 'pribadi', 'nama_pribadi' => 'Budi', 'whatsapp' => '08123456789', 'status' => 'confirmed'];
cek('sewa berjalan boleh diingatkan', true, $rem->saring($dasar)['boleh']);
cek('status completed dilewati', false, $rem->saring(['status' => 'completed'] + $dasar)['boleh']);
cek('status cancelled dilewati', false, $rem->saring(['status' => 'cancelled'] + $dasar)['boleh']);
cek('status masalah dilewati', false, $rem->saring(['status' => 'masalah'] + $dasar)['boleh']);
cek('nomor kosong dilewati', false, $rem->saring(['whatsapp' => ''] + $dasar)['boleh']);
cek('nomor dummy dilewati', false, $rem->saring(['whatsapp' => '+62'] + $dasar)['boleh']);
cek('alasan lewati dijelaskan', true, str_contains($rem->saring(['whatsapp' => ''] + $dasar)['alasan'], 'tidak valid'));
$remKetat = new SewaHabisH1Reminder(null, ['wajib_disetujui' => true]);
cek('flag wajib_disetujui: pending dilewati', false, $remKetat->saring(['status_approve' => 'pending'] + $dasar)['boleh']);
cek('flag wajib_disetujui: disetujui boleh', true, $remKetat->saring(['status_approve' => 'disetujui'] + $dasar)['boleh']);

echo "\n6. Gerbang pengiriman nyata\n";
$setelanMati = ['ada' => true, 'is_active' => 1];
cek('default MATI (enabled=0)', true, str_contains($rem->alasanTidakKirim($setelanMati), 'enabled MATI'));
$remUji = new SewaHabisH1Reminder(null, ['enabled' => true, 'dry_run' => true]);
cek('dry_run NYALA menahan kirim', true, str_contains($remUji->alasanTidakKirim($setelanMati), 'dry_run'));
$remSiap = new SewaHabisH1Reminder(null, ['enabled' => true, 'dry_run' => false, 'jam_mulai' => '00:00', 'jam_selesai' => '23:59']);
cek('is_active=0 menahan kirim', true, str_contains($remSiap->alasanTidakKirim(['ada' => true, 'is_active' => 0]), 'is_active'));
cek('flag nyala + is_active=1 + dalam jam -> boleh', '', $remSiap->alasanTidakKirim($setelanMati));
$remMalam = new SewaHabisH1Reminder(null, ['enabled' => true, 'dry_run' => false, 'jam_mulai' => '23:58', 'jam_selesai' => '23:59']);
cek('di luar jam kirim menahan (hindari tengah malam)', true, $remMalam->alasanTidakKirim($setelanMati) !== '');

echo "\n7. Pembatas laju + pengirim palsu\n";
$terkirim = [];
$pengirim = function (array $p) use (&$terkirim) {
    $terkirim[] = $p['nama'];
    return '{"status":true}';
};
$remKirim = new SewaHabisH1Reminder(null, ['enabled' => true, 'dry_run' => false, 'jam_mulai' => '00:00', 'jam_selesai' => '23:59', 'maks_kirim_per_run' => 2, 'jeda_detik' => 0, 'jeda_jitter_detik' => 0]);
$siap = [
    ['rental_id' => 11, 'nama' => 'A', 'phone' => '628111111111', 'pesan' => 'x'],
    ['rental_id' => 12, 'nama' => 'B', 'phone' => '628222222222', 'pesan' => 'x'],
    ['rental_id' => 13, 'nama' => 'C', 'phone' => '628333333333', 'pesan' => 'x'],
];
$hasil = $remKirim->kirim($siap, $pengirim, $setelanMati, null, false);
cek('2 pesan pertama terkirim', ['A', 'B'], $terkirim);
cek('sisa di luar batas ditunda', 1, $hasil['dilewati']);
cek('hasil terkirim dicatat', 2, $hasil['terkirim']);

$terkirim = [];
$remDitahan = new SewaHabisH1Reminder(null, ['enabled' => false]);
$hasilDitahan = $remDitahan->kirim($siap, $pengirim, $setelanMati, null, true);
cek('flag MATI: pengirim tidak pernah dipanggil', [], $terkirim);
cek('flag MATI: alasan ditahan diisi', true, $hasilDitahan['ditahan'] !== '');

$remPengirimGagal = new SewaHabisH1Reminder(null, ['enabled' => true, 'dry_run' => false, 'jam_mulai' => '00:00', 'jam_selesai' => '23:59', 'jeda_detik' => 0, 'jeda_jitter_detik' => 0]);
$hasilGagal = $remPengirimGagal->kirim([$siap[0]], fn(array $p) => '', $setelanMati, null, false);
cek('respons kosong dihitung gagal', 1, $hasilGagal['gagal']);

echo "\n" . str_repeat('─', 50) . "\n";
if ($gagal) {
    echo 'HASIL: ' . $lulus . ' lulus, ' . count($gagal) . " GAGAL\n";
    foreach ($gagal as $g) echo "  - {$g}\n";
    exit(1);
}
echo "HASIL: semua {$lulus} pemeriksaan LULUS\n";
exit(0);
