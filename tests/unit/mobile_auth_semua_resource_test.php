<?php
/**
 * UJI UNIT — `_semuaResource()` pada app/Controllers/Mobile/AuthController.php.
 *
 *     php tests/unit/mobile_auth_semua_resource_test.php
 * Keluar 0 kalau semua lulus, 1 kalau ada yang gagal.
 *
 * Tanpa PHPUnit, tanpa database, tanpa jaringan. Cara ujinya meniru
 * tests/unit/handoff_notif_endpoint_test.php: kelas dasar CI4 diganti tiruan
 * (CLI di mesin ini tidak bisa mem-boot framework), lalu metode asli
 * `_semuaResource()` dipanggil apa adanya lewat refleksi dengan `$db` tiruan.
 * Jalur produksinya (susunan izin) tetap kode yang sama.
 *
 * KENAPA TIAP KASUS JADI PROSES SENDIRI
 * `_semuaResource()` memakai `static $cache` di dalam metode. Satu proses CLI
 * hanya menyimpan hasil panggilan PERTAMA, jadi beberapa kasus dalam satu proses
 * akan saling mencemari. Karena itu tiap kasus dijalankan sebagai proses `php`
 * terpisah dan hasilnya digabung induk. (Perilaku cache itu sendiri diuji di
 * kasus `cache`.)
 *
 * Kenapa uji ini: perubahan ini mengirim DAFTAR IZIN NYATA untuk Administrator
 * (user_role_id = 0) sebagai ganti string `'all'`, karena sebagian pemeriksa izin
 * di aplikasi Android memakai `role_resources.split(',').contains('<nama izin>')`
 * sehingga `'all'` tidak pernah cocok. Lihat riwayat commit + catatan repo.
 */

// ── Tiruan kelas dasar (namespace sama dengan controller) ────────────────────
namespace App\Controllers\Mobile {
    class BaseMobileController
    {
        public function respond($data, $code = 200)
        {
            return ['code' => $code, 'body' => $data];
        }
    }
}

namespace {

    // `log_message()` milik CI4 tidak ada tanpa bootstrap; tiru supaya cabang
    // galat bisa diuji.
    if (!function_exists('log_message')) {
        function log_message($level, $message)
        {
            $GLOBALS['__log'][] = [$level, (string) $message];
        }
    }

    require_once __DIR__ . '/../../app/Controllers/Mobile/AuthController.php';

    /** Pengganti query builder: `table()->select()->get()->getResultArray()`. */
    class DbTiruan
    {
        private $rows;
        private $lempar;

        public function __construct(array $rows = [], bool $lempar = false)
        {
            $this->rows   = $rows;
            $this->lempar = $lempar;
        }

        public function table($nama) { return $this; }
        public function select($kolom) { return $this; }
        public function get() { return $this; }

        public function getResultArray()
        {
            if ($this->lempar) {
                throw new \RuntimeException('koneksi ci_staff_roles gagal');
            }
            return $this->rows;
        }
    }

    /** Panggil metode privat asli dengan `$db` tiruan. */
    function semuaResource(array $rows = [], bool $lempar = false): string
    {
        $ref = new \ReflectionClass(\App\Controllers\Mobile\AuthController::class);
        $obj = $ref->newInstanceWithoutConstructor();
        $met = $ref->getMethod('_semuaResource');
        $met->setAccessible(true);
        return (string) $met->invoke($obj, new DbTiruan($rows, $lempar));
    }

    const INTI = 'mobile_laptop_unit_enable,mobile_laptop_unit_view,mobile_laptop_unit_add';

    function cek(string $judul, $harapan, $dapat): int
    {
        if ($harapan === $dapat) {
            echo "  LULUS  {$judul}\n";
            return 0;
        }
        echo "  GAGAL  {$judul}\n";
        echo "         harap: " . var_export($harapan, true) . "\n";
        echo "         dapat: " . var_export($dapat, true) . "\n";
        return 1;
    }

    function cekMuat(string $judul, string $jarum, string $tumpukan): int
    {
        if (strpos(',' . $tumpukan . ',', ',' . $jarum . ',') !== false) {
            echo "  LULUS  {$judul} ({$jarum})\n";
            return 0;
        }
        echo "  GAGAL  {$judul}: '{$jarum}' tidak ada di '{$tumpukan}'\n";
        return 1;
    }

    /** Satu kasus = daftar pemeriksaan. */
    function jalankanKasus(string $nama): int
    {
        $gagal = 0;

        switch ($nama) {
            case 'gabung':
                // Gabung semua jabatan, rapikan spasi, buang kosong, hilangkan kembar.
                $hasil = semuaResource([
                    ['role_resources' => '0,user_login,rent_plan,mobile_rent_plan_enable'],
                    ['role_resources' => ' mobile_laptop_unit_view , notif,,'],
                    ['role_resources' => 'rent_plan,mobile_rent_plan_enable'],
                ]);
                $gagal += cek(
                    'gabungan semua jabatan, spasi dipangkas, kosong dibuang, kembar dihapus',
                    '0,user_login,rent_plan,mobile_rent_plan_enable,mobile_laptop_unit_view,notif,'
                        . 'mobile_laptop_unit_enable,mobile_laptop_unit_add',
                    $hasil
                );
                break;

            case 'kosong':
                $gagal += cek('tabel jabatan kosong → hanya izin inti', INTI, semuaResource([]));
                break;

            case 'kunciHilang':
                $gagal += cek(
                    'role_resources null/absen/string kosong tidak bikin galat',
                    INTI,
                    semuaResource([['x' => 1], ['role_resources' => null], ['role_resources' => '']])
                );
                break;

            case 'galat':
                $GLOBALS['__log'] = [];
                $gagal += cek(
                    'kegagalan kueri tetap mengembalikan izin inti (tidak melempar)',
                    INTI,
                    semuaResource([], true)
                );
                $gagal += cek('kegagalan kueri dicatat ke log', 1, count($GLOBALS['__log']));
                $gagal += cek('level log = error', 'error', $GLOBALS['__log'][0][0] ?? '');
                $gagal += cek(
                    'pesan log menyebut penyebab',
                    true,
                    strpos((string) ($GLOBALS['__log'][0][1] ?? ''), 'gagal menyusun daftar izin Administrator') !== false
                );
                break;

            case 'nyata':
                // Cuplikan role_resources sungguhan dari ci_staff_roles (halaman Set Roles).
                $hasil = semuaResource([
                    ['role_resources' => '0,notif,coin,user_login,mobile_rent_plan_enable,mobile_laptop_unit_enable,mobile_scan_barcode_enable'],
                    ['role_resources' => '0,notif,mobile_jobdesk_view,mobile_helpdesk_view,mobile_helpdesk_answer'],
                    ['role_resources' => '0,mobile_todo_enable,mobile_worklog_view,mobile_projects_view'],
                ]);
                foreach ([
                    'mobile_laptop_unit_enable',
                    'mobile_laptop_unit_view',
                    'mobile_laptop_unit_add',
                    'mobile_rent_plan_enable',
                    'mobile_scan_barcode_enable',
                    'mobile_jobdesk_view',
                    'mobile_helpdesk_view',
                ] as $kunci) {
                    $gagal += cekMuat('izin yang diperiksa aplikasi tersedia', $kunci, $hasil);
                }
                $gagal += cek('tidak lagi mengirim string "all"', false, $hasil === 'all');
                break;

            case 'cache':
                $satu = semuaResource([['role_resources' => 'rent_plan']]);
                // $db kedua sengaja dibuat melempar: kalau cache bekerja, ia tak disentuh.
                $dua = semuaResource([], true);
                $gagal += cek('panggilan pertama memuat izin jabatan', true, strpos($satu, 'rent_plan') !== false);
                $gagal += cek('panggilan kedua memakai cache (hasil sama)', $satu, $dua);
                break;

            case 'lint':
                exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg(
                    __DIR__ . '/../../app/Controllers/Mobile/AuthController.php'
                ) . ' 2>&1', $keluar, $kode);
                $gagal += cek('AuthController.php lulus php -l', 0, $kode);
                break;

            default:
                echo "  GAGAL  kasus tidak dikenal: {$nama}\n";
                $gagal++;
        }

        return $gagal > 0 ? 1 : 0;
    }

    // ── Mode anak: satu kasus saja, lalu keluar ─────────────────────────────
    $argv = $_SERVER['argv'] ?? [];
    $argumen = '';
    foreach ($argv as $a) {
        if (strpos($a, '--kasus=') === 0) {
            $argumen = substr($a, 8);
        }
    }
    if ($argumen !== '') {
        exit(jalankanKasus($argumen));
    }

    // ── Mode induk: jalankan tiap kasus di proses terpisah, lalu gabung ─────
    $kasus = ['gabung', 'kosong', 'kunciHilang', 'galat', 'nyata', 'cache', 'lint'];
    $lulus = 0;
    $gagalDaftar = [];

    echo "UJI _semuaResource() — tiap kasus di proses terpisah\n";
    foreach ($kasus as $nama) {
        $keluar = [];
        $perintah = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' --kasus=' . escapeshellarg($nama);
        exec($perintah . ' 2>&1', $keluar, $kode);

        if ($kode === 0) {
            $lulus++;
            echo "[LULUS] {$nama}\n";
            continue;
        }
        $gagalDaftar[] = $nama;
        echo "[GAGAL] {$nama}\n" . implode("\n", $keluar) . "\n";
    }

    echo "\n" . str_repeat('-', 60) . "\n";
    echo 'kasus lulus: ' . $lulus . '/' . count($kasus) . "\n";
    if ($gagalDaftar !== []) {
        echo 'kasus gagal: ' . implode(', ', $gagalDaftar) . "\n";
        exit(1);
    }
    echo "SEMUA LULUS\n";
    exit(0);
}
