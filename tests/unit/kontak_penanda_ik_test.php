<?php
/**
 * UJI LOGIKA — penanda '[IK]' pada nama kontak Google (repo HRIS).
 *
 * Dijalankan tanpa PHPUnit (vendor/ tidak tersedia di mesin ini):
 *     php tests/unit/kontak_penanda_ik_test.php
 * Keluar dengan kode 0 kalau semua lulus, 1 kalau ada yang gagal.
 *
 * Yang diuji:
 *   1. tanpaPenandaIK()   : buang penanda, rapikan spasi, jangan sentuh nama bersih
 *   2. memakaiPenandaIK() : pemilah kontak lama
 *   3. namaKontakUntukPenyewa() : nama kontak = nama penyewa apa adanya
 *   4. rencanaPerbaikanPenanda() : ringkasan "berapa kontak akan diubah" (mode dry-run)
 *   5. pemeriksaan berkas: penanda '[IK]' hanya hidup di SATU tempat (konstantanya)
 */

require_once __DIR__ . '/../../app/Libraries/GoogleContactsService.php';

use App\Libraries\GoogleContactsService;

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
    echo "  GAGAL  {$judul}: harap=" . var_export($harapan, true) . " dapat=" . var_export($dapat, true) . "\n";
}

echo "== 1. tanpaPenandaIK() ==\n";
cek("'[IK] Budi Santoso' -> tanpa penanda", 'Budi Santoso', GoogleContactsService::tanpaPenandaIK('[IK] Budi Santoso'));
cek("'[IK]Budi' (tanpa spasi)", 'Budi', GoogleContactsService::tanpaPenandaIK('[IK]Budi'));
cek("huruf kecil '[ik] budi'", 'budi', GoogleContactsService::tanpaPenandaIK('[ik] budi'));
cek("spasi dalam kurung '[ IK ]  Budi'", 'Budi', GoogleContactsService::tanpaPenandaIK('[ IK ]  Budi'));
cek("spasi ganda '  Budi   Santoso  '", 'Budi Santoso', GoogleContactsService::tanpaPenandaIK('  Budi   Santoso  '));
cek("nama bersih tidak diubah", 'PT Maju Jaya', GoogleContactsService::tanpaPenandaIK('PT Maju Jaya'));
cek("penanda di TENGAH nama tidak diutak-atik", 'Toko [IK] Jaya', GoogleContactsService::tanpaPenandaIK('Toko [IK] Jaya'));
cek("string kosong", '', GoogleContactsService::tanpaPenandaIK('   '));
cek("idempoten (dibersihkan 2x sama)", 'Budi Santoso', GoogleContactsService::tanpaPenandaIK(GoogleContactsService::tanpaPenandaIK('[IK] Budi Santoso')));

echo "== 2. memakaiPenandaIK() ==\n";
cek("'[IK] Budi' -> true", true, GoogleContactsService::memakaiPenandaIK('[IK] Budi'));
cek("'[ik]Budi' -> true", true, GoogleContactsService::memakaiPenandaIK('[ik]Budi'));
cek("'Budi' -> false", false, GoogleContactsService::memakaiPenandaIK('Budi'));
cek("'Budi [IK]' -> false (bukan awalan)", false, GoogleContactsService::memakaiPenandaIK('Budi [IK]'));

echo "== 3. namaKontakUntukPenyewa() ==\n";
cek('penyewa pribadi', 'Budi Santoso', GoogleContactsService::namaKontakUntukPenyewa(['jenis_sewa' => 'pribadi', 'nama_pribadi' => 'Budi Santoso'], 11));
cek('penyewa perusahaan pakai nama_perusahaan', 'PT Maju Jaya', GoogleContactsService::namaKontakUntukPenyewa(['jenis_sewa' => 'perusahaan', 'nama_perusahaan' => 'PT Maju Jaya', 'nama_pribadi' => 'Budi'], 12));
cek('perusahaan tanpa nama_perusahaan -> jatuh ke nama_pribadi', 'Budi', GoogleContactsService::namaKontakUntukPenyewa(['jenis_sewa' => 'perusahaan', 'nama_perusahaan' => '', 'nama_pribadi' => 'Budi'], 13));
cek('nama kosong -> Penyewa #ID', 'Penyewa #14', GoogleContactsService::namaKontakUntukPenyewa(['jenis_sewa' => 'pribadi', 'nama_pribadi' => '  '], 14));
cek('data lama yang sudah ber-penanda ikut dibersihkan', 'Budi', GoogleContactsService::namaKontakUntukPenyewa(['jenis_sewa' => 'pribadi', 'nama_pribadi' => '[IK] Budi'], 15));
cek('TIDAK ada awalan baru pada hasil', false, str_starts_with(GoogleContactsService::namaKontakUntukPenyewa(['nama_pribadi' => 'Ani'], 16), '[IK]'));

echo "== 4. rencanaPerbaikanPenanda() (inti mode --dry-run) ==\n";
$kontak = [
    ['resource_name' => 'people/c1', 'etag' => 'e1', 'nama' => '[IK] Budi Santoso'],
    ['resource_name' => 'people/c2', 'etag' => 'e2', 'nama' => '[IK] PT Maju Jaya'],
    ['resource_name' => 'people/c3', 'etag' => 'e3', 'nama' => 'Ani Lestari'],
    ['resource_name' => 'people/c4', 'etag' => 'e4', 'nama' => '[IK]Ani'],
    ['resource_name' => 'people/c5', 'etag' => 'e5', 'nama' => ''],
];
$rencana = GoogleContactsService::rencanaPerbaikanPenanda($kontak, 2);
cek('total diperiksa', 5, $rencana['total_diperiksa']);
cek('total akan diubah', 3, $rencana['total_diubah']);
cek('sudah bersih', 1, $rencana['total_sudah_bersih']);
cek('tanpa nama', 1, $rencana['total_tanpa_nama']);
cek('contoh dibatasi batasContoh', 2, count($rencana['contoh']));
cek('nama baru contoh ke-1', 'Budi Santoso', $rencana['contoh'][0]['nama_baru']);
cek('etag ikut dibawa (dibutuhkan Google saat menulis)', 'e1', $rencana['contoh'][0]['etag']);
cek('contoh ke-2', 'PT Maju Jaya', $rencana['contoh'][1]['nama_baru']);

$rencana2 = GoogleContactsService::rencanaPerbaikanPenanda([
    ['resource_name' => 'people/c1', 'nama' => $rencana['perubahan'][0]['nama_baru']],
    ['resource_name' => 'people/c2', 'nama' => $rencana['perubahan'][1]['nama_baru']],
    ['resource_name' => 'people/c3', 'nama' => $rencana['perubahan'][2]['nama_baru']],
]);
cek('idempoten: sesudah dirapikan, tidak ada lagi yang diubah', 0, $rencana2['total_diubah']);
cek('idempoten: semuanya dihitung bersih', 3, $rencana2['total_sudah_bersih']);

echo "== 5. pemeriksaan berkas ==\n";
$isi = file_get_contents(__DIR__ . '/../../app/Libraries/GoogleContactsService.php');
// Penanda boleh muncul di komentar (penjelasan), tapi di KODE hanya boleh ada SATU
// literal: konstantanya sendiri. Tidak boleh ada penggabungan awalan lagi.
$literalPenanda = 0;
$literalAwalan  = 0;
foreach (token_get_all($isi) as $t) {
    if (!is_array($t) || $t[0] !== T_CONSTANT_ENCAPSED_STRING) {
        continue;
    }
    if (trim($t[1], "'\"") === '[IK]') {
        $literalPenanda++;
    }
    if ($t[1] === "'[IK] '" || $t[1] === '"[IK] "') {
        $literalAwalan++;
    }
}
cek("literal '[IK]' di kode hanya 1 (konstanta)", 1, $literalPenanda);
cek("tidak ada saja literal awalan '[IK] ' (penggabungan lama)", 0, $literalAwalan);
cek("tidak ada lagi penggabungan nama dengan penanda (concat literal)", 0, substr_count($isi, "'[IK] ' ."));
foreach (['tanpaPenandaIK', 'memakaiPenandaIK', 'namaKontakUntukPenyewa', 'rencanaPerbaikanPenanda', 'syncSemuaPending', 'perbaikiPenandaKontak', 'ambilDaftarKontak'] as $metode) {
    cek("metode {$metode} tersedia", true, method_exists(GoogleContactsService::class, $metode));
}

echo "== 6. konsistensi rute <-> controller ==\n";
// Rute cron baru harus benar-benar menunjuk method yang ada (kalau tidak, situs
// yang sudah di-deploy akan 500 saat cron memanggilnya).
$berkasRute = __DIR__ . '/../../app/Config/Routes.php';
$isiRute    = file_get_contents($berkasRute);
cek("rute cron-sync terdaftar di Routes.php", 1, preg_match("/erp\\/google-contacts\\/cron-sync/", $isiRute));
preg_match("/google-contacts\\/cron-sync'\\s*,\\s*'GoogleContacts::(\\w+)'/", $isiRute, $m);
cek("nama method dibaca dari rute", 'cron_sync', $m[1] ?? '(tidak ketemu)');
$isiController = file_get_contents(__DIR__ . '/../../app/Controllers/Erp/GoogleContacts.php');
cek("method cron_sync ada di controller", 1, preg_match('/function cron_sync\s*\(/', $isiController));
cek("rute cron TIDAK memakai filter checklogin", 0, (int) preg_match("/cron-sync'.*checklogin/", $isiRute));
cek("penjaga token fail-closed (503 kalau token server kosong)", 1, (int) preg_match('/expected === .{0,3}.{0,3}\)\s*\{/', $isiController));
cek("perbandingan token pakai hash_equals", 1, (int) str_contains($isiController, 'hash_equals'));

echo "== 7. simulasi alur sinkron & pembersihan (tanpa database/Google) ==\n";
// Subclass uji: batch tiruan supaya alur pengulangan & ringkasan bisa diuji tanpa jaringan.
class PenyewaUji extends GoogleContactsService
{
    public array $batchUji = [];
    public int $dipanggil = 0;
    public array $kuotaDiminta = [];

    public function __construct() {} // jangan sentuh database

    public function batchSyncPendingRentals(int $companyId = 2, int $limit = 15): array
    {
        $this->kuotaDiminta[] = $limit;
        $data = $this->batchUji[$this->dipanggil] ?? ['total_queued' => 0, 'success_count' => 0, 'fail_count' => 0, 'remaining' => 0, 'details' => []];
        $this->dipanggil++;

        return $data;
    }
}

$svc = new PenyewaUji();
$svc->batchUji = [
    ['total_queued' => 20, 'success_count' => 18, 'fail_count' => 2, 'remaining' => 25, 'details' => ['batch 1']],
    ['total_queued' => 20, 'success_count' => 20, 'fail_count' => 0, 'remaining' => 5, 'details' => ['batch 2']],
    ['total_queued' => 5,  'success_count' => 5,  'fail_count' => 0, 'remaining' => 0, 'details' => ['batch 3']],
];
$hasil = $svc->syncSemuaPending(2, 200, 20);
cek('putaran berhenti saat remaining=0', 3, $hasil['putaran']);
cek('total diproses dijumlahkan', 45, $hasil['total_diproses']);
cek('sukses dijumlahkan', 43, $hasil['success_count']);
cek('gagal dijumlahkan', 2, $hasil['fail_count']);
cek('detail tiap batch dibawa', 3, count($hasil['details']));
cek('kuota per batch dibatasi 20', [20, 20, 20], $svc->kuotaDiminta);

$svc2 = new PenyewaUji();
$svc2->batchUji = array_fill(0, 5, ['total_queued' => 20, 'success_count' => 20, 'fail_count' => 0, 'remaining' => 99, 'details' => []]);
$hasil2 = $svc2->syncSemuaPending(2, 5, 20);
cek('batas maksPerJalan(5) dipatuhi: kuota pertama=5', 5, $svc2->kuotaDiminta[0]);
cek('batas maksPerJalan(5) dipatuhi: 1 putaran saja', 1, $hasil2['putaran']);

$svc3 = new PenyewaUji();
$hasil3 = $svc3->syncSemuaPending(2, 200, 20);
cek('tidak ada penyewa pending -> 1 putaran, 0 diproses', [1, 0], [$hasil3['putaran'], $hasil3['total_diproses']]);

class KontakUji extends GoogleContactsService
{
    public array $daftar = [];
    public function __construct() {}
    public function ambilDaftarKontak(int $companyId = 2, int $maks = 3000): array
    {
        return ['status' => true, 'kontak' => $this->daftar, 'message' => 'uji'];
    }
}

$k = new KontakUji();
$k->daftar = [
    ['resource_name' => 'people/1', 'etag' => 'x1', 'nama' => '[IK] Budi'],
    ['resource_name' => 'people/2', 'etag' => 'x2', 'nama' => 'Ani'],
];
$lap = $k->perbaikiPenandaKontak(2, true, 20);
cek('dry-run: ditandai dry_run', true, $lap['dry_run']);
cek('dry-run: 1 kontak akan dirapikan', 1, $lap['total_diubah']);
cek('dry-run: TIDAK menulis ke Google', 0, $lap['berhasil'] + $lap['gagal']);
cek('dry-run: pesan menyebut mode uji', true, str_contains($lap['message'], 'dry-run'));

echo "\nHASIL: {$lulus} lulus, " . count($gagal) . " gagal\n";
if (!empty($gagal)) {
    echo "gagal: " . implode(' | ', $gagal) . "\n";
    exit(1);
}
exit(0);
