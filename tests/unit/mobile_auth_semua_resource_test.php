<?php
/**
 * UJI UNIT — daftar izin NYATA Administrator (`SemuaIzinTrait::_semuaResource()`)
 * yang dipakai bersama app/Controllers/Mobile/AuthController.php (login,
 * login_biometric, google_login) dan app/Controllers/Mobile/DashboardController.php.
 *
 *     php tests/unit/mobile_auth_semua_resource_test.php
 * Keluar 0 kalau semua lulus, 1 kalau ada yang gagal.
 *
 * Tanpa PHPUnit, tanpa database, tanpa jaringan. Cara ujinya meniru
 * tests/unit/handoff_notif_endpoint_test.php: kelas dasar CI4 diganti tiruan
 * (CLI di mesin ini tidak bisa mem-boot framework), lalu kode ASLI
 * (`app/Controllers/Mobile/SemuaIzinTrait.php`) dimuat apa adanya dan metodenya
 * dipanggil lewat refleksi dengan `$db` tiruan. Jadi yang diuji benar-benar kode
 * yang tayang, bukan salinannya.
 *
 * KENAPA TIAP KASUS JADI PROSES SENDIRI
 * `_semuaResource()` memakai `static $cache` di dalam metode. Satu proses CLI
 * hanya menyimpan hasil panggilan PERTAMA, jadi beberapa kasus dalam satu proses
 * akan saling mencemari. Karena itu tiap kasus dijalankan sebagai proses `php`
 * terpisah dan hasilnya digabung induk. (Perilaku cache itu sendiri diuji di
 * kasus `cache`.)
 *
 * Kenapa uji ini: Administrator (user_role_id = 0) menerima DAFTAR IZIN NYATA
 * sebagai ganti string `'all'`, karena sebagian pemeriksa izin di aplikasi Android
 * memakai `role_resources.split(',').contains('<nama izin>')` sehingga `'all'`
 * tidak pernah cocok. Ditambah cadangan keselamatan: kalau kueri `ci_staff_roles`
 * gagal / tabelnya kosong / daftar akhirnya kosong atau kehilangan izin inti,
 * kembalikan `'all'` (perilaku lama) + catat ke log, supaya Administrator tidak
 * kehilangan akses sama sekali.
 */

// ── Tiruan kelas dasar + trait ASLI (namespace sama dengan controller) ───────
namespace App\Controllers\Mobile {

    require_once __DIR__ . '/../../app/Controllers/Mobile/SemuaIzinTrait.php';

    /**
     * Tiruan BaseMobileController: hanya membawa trait aslinya, karena kelas
     * sebenarnya mewarisi ResourceController milik CI4 yang tak bisa diboot di CLI.
     */
    class BaseMobileController
    {
        use SemuaIzinTrait;

        public function respond($data, $code = 200)
        {
            return ['code' => $code, 'body' => $data];
        }
    }
}

namespace {

    // `log_message()` milik CI4 tidak ada tanpa bootstrap; tiru supaya cabang
    // cadangan keselamatan bisa diuji.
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

    /** Panggil penentu cadangan keselamatan dengan masukan buatan. */
    function butuhCadangan(bool $gagal, array $nyata, array $akhir): bool
    {
        $ref = new \ReflectionClass(\App\Controllers\Mobile\AuthController::class);
        $obj = $ref->newInstanceWithoutConstructor();
        $met = $ref->getMethod('_butuhCadanganKeselamatan');
        $met->setAccessible(true);
        return (bool) $met->invoke($obj, $gagal, $nyata, $akhir);
    }

    function logTerakhir(int $mundur = 0): string
    {
        $log = $GLOBALS['__log'] ?? [];
        $i = count($log) - 1 - $mundur;
        return isset($log[$i]) ? (string) $log[$i][1] : '';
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
                // CADANGAN KESELAMATAN — tabel jabatan kosong: dulu Administrator
                // dapat daftar izin; sekarang harus jatuh ke 'all' + log.
                $GLOBALS['__log'] = [];
                $hasil = semuaResource([]);
                $gagal += cek('tabel jabatan kosong → fallback "all" (perilaku lama)', 'all', $hasil);
                $gagal += cek('fallback tabel kosong dicatat ke log', 1, count($GLOBALS['__log']));
                $gagal += cek('level log = error', 'error', $GLOBALS['__log'][0][0] ?? '');
                $gagal += cek(
                    'log menyebut fallback + jumlah izin jabatan 0',
                    true,
                    strpos(logTerakhir(), 'fallback perilaku lama "all"') !== false
                        && strpos(logTerakhir(), 'izin jabatan=0') !== false
                );
                break;

            case 'kunciHilang':
                // Baris ada tetapi tak satu pun memuat izin → sama saja kosong.
                $GLOBALS['__log'] = [];
                $gagal += cek(
                    'role_resources null/absen/string kosong → fallback "all"',
                    'all',
                    semuaResource([['x' => 1], ['role_resources' => null], ['role_resources' => '']])
                );
                $gagal += cek('fallback baris tanpa izin dicatat ke log', 1, count($GLOBALS['__log']));
                break;

            case 'galat':
                // CADANGAN KESELAMATAN — kueri gagal.
                $GLOBALS['__log'] = [];
                $gagal += cek('kegagalan kueri → fallback "all" (tidak melempar)', 'all', semuaResource([], true));
                $gagal += cek('kegagalan kueri dicatat ke log (penyebab + fallback)', 2, count($GLOBALS['__log']));
                $gagal += cek('level log = error', 'error', $GLOBALS['__log'][0][0] ?? '');
                $gagal += cek(
                    'pesan log menyebut penyebab',
                    true,
                    strpos((string) ($GLOBALS['__log'][0][1] ?? ''), 'gagal menyusun daftar izin Administrator') !== false
                );
                $gagal += cek(
                    'log kedua menyebut fallback dan kueri gagal',
                    true,
                    strpos(logTerakhir(), 'fallback perilaku lama "all"') !== false
                        && strpos(logTerakhir(), 'kueri gagal=ya') !== false
                );
                break;

            case 'kurangInti':
                // Penentu cadangan: kosong ATAU kehilangan izin inti.
                $inti3 = ['mobile_laptop_unit_enable', 'mobile_laptop_unit_view', 'mobile_laptop_unit_add'];
                $gagal += cek('kueri gagal → butuh cadangan', true, butuhCadangan(true, ['a'], array_merge(['a'], $inti3)));
                $gagal += cek('tanpa izin jabatan → butuh cadangan', true, butuhCadangan(false, [], $inti3));
                $gagal += cek('daftar akhir kosong → butuh cadangan', true, butuhCadangan(false, ['a'], []));
                $gagal += cek(
                    'daftar akhir kehilangan 1 izin inti → butuh cadangan',
                    true,
                    butuhCadangan(false, ['a'], ['a', 'mobile_laptop_unit_enable', 'mobile_laptop_unit_view'])
                );
                $gagal += cek(
                    'izin jabatan lengkap + 3 izin inti → tidak butuh cadangan',
                    false,
                    butuhCadangan(false, array_merge(['a'], $inti3), array_merge(['a'], $inti3))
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

            case 'dash':
                // DashboardController harus memakai daftar izin NYATA yang sama,
                // bukan 'all' (kalau tidak, penyegaran dashboard menghapus izin
                // Administrator yang baru didapat saat login).
                $dash = file_get_contents(__DIR__ . '/../../app/Controllers/Mobile/DashboardController.php');
                $base = file_get_contents(__DIR__ . '/../../app/Controllers/Mobile/BaseMobileController.php');
                $trait = file_get_contents(__DIR__ . '/../../app/Controllers/Mobile/SemuaIzinTrait.php');
                $gagal += cek(
                    'DashboardController memanggil _semuaResource($db)',
                    true,
                    strpos($dash, '$role_resources = $this->_semuaResource($db);') !== false
                );
                $gagal += cek(
                    'DashboardController tidak lagi mengirim \'all\' untuk Administrator',
                    false,
                    strpos($dash, "\$role_resources = 'all';") !== false
                );
                $gagal += cek('BaseMobileController memakai SemuaIzinTrait', true, strpos($base, 'use SemuaIzinTrait;') !== false);
                $gagal += cek('AuthController tidak lagi mendeklarasikan metode sendiri', false, strpos(
                    file_get_contents(__DIR__ . '/../../app/Controllers/Mobile/AuthController.php'),
                    'private function _semuaResource'
                ) !== false);
                $intiLengkap = true;
                foreach (['mobile_laptop_unit_enable', 'mobile_laptop_unit_view', 'mobile_laptop_unit_add'] as $inti) {
                    $intiLengkap = $intiLengkap && strpos($trait, "'{$inti}'") !== false;
                }
                $gagal += cek(
                    'trait memuat 3 izin inti + cadangan keselamatan',
                    true,
                    $intiLengkap && strpos($trait, 'fallback perilaku lama "all"') !== false
                );
                break;

            case 'lint':
                foreach ([
                    'AuthController.php',
                    'DashboardController.php',
                    'BaseMobileController.php',
                    'SemuaIzinTrait.php',
                ] as $berkas) {
                    $keluar = [];
                    $kode = 0;
                    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg(
                        __DIR__ . '/../../app/Controllers/Mobile/' . $berkas
                    ) . ' 2>&1', $keluar, $kode);
                    $gagal += cek("{$berkas} lulus php -l", 0, $kode);
                }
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
    $kasus = ['gabung', 'kosong', 'kunciHilang', 'galat', 'kurangInti', 'nyata', 'cache', 'dash', 'lint'];
    $lulus = 0;
    $gagalDaftar = [];

    echo "UJI daftar izin nyata Administrator — tiap kasus di proses terpisah\n";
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
