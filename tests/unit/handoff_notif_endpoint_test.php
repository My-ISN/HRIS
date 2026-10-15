<?php
/**
 * UJI ENDPOINT — antrean "ada pesan yang harus dibalas" (HandoffNotifController).
 *
 *     php tests/unit/handoff_notif_endpoint_test.php
 * Keluar dengan kode 0 kalau semua lulus, 1 kalau ada yang gagal.
 *
 * Cara ujinya: controller asli dijalankan apa adanya (nilai balik & kode HTTP
 * diperiksa), hanya dua hal yang diganti — (1) kelas dasar CI4 dipakai tiruan
 * karena CLI di mesin ini tidak bisa mem-boot framework, dan (2) sambungan
 * database diganti SQLite lewat celah `pdo()` yang sengaja dibuat protected.
 * Jalur produksinya (kueri hak akses + isi antrean) tetap kode yang sama.
 */

namespace App\Controllers\Mobile {
    class BaseMobileController
    {
        public $request;

        public function __construct($request = null)
        {
            $this->request = $request;
        }

        public function respond($data, $code = 200)
        {
            return ['code' => $code, 'body' => $data];
        }
    }
}

namespace {

    require_once __DIR__ . '/../../app/Libraries/BotHandoffAntrean.php';
    require_once __DIR__ . '/../../app/Controllers/Mobile/HandoffNotifController.php';

    use App\Libraries\BotHandoffAntrean;

    class PermintaanTiruan
    {
        private $get;
        private $var;

        public function __construct(array $get = [], array $var = [])
        {
            $this->get = $get;
            $this->var = $var;
        }

        public function getGet($kunci, $default = null)
        {
            return $this->get[$kunci] ?? $default;
        }

        public function getVar($kunci, $default = null)
        {
            return $this->var[$kunci] ?? $this->get[$kunci] ?? $default;
        }

        public function getHeaderLine($nama)
        {
            return (string) ($this->get['header_user_id'] ?? '');
        }
    }

    class ControllerUji extends App\Controllers\Mobile\HandoffNotifController
    {
        public static $pdoUji;

        protected function pdo(): PDO
        {
            return self::$pdoUji;
        }
    }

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

    $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    BotHandoffAntrean::ensureSchema($pdo);
    $pdo->exec("CREATE TABLE ci_erp_users (user_id INTEGER PRIMARY KEY, username TEXT, first_name TEXT, last_name TEXT,
                                           user_type TEXT, user_role_id INTEGER, contact_number TEXT)");
    $pdo->exec("CREATE TABLE ci_staff_roles (role_id INTEGER PRIMARY KEY, role_name TEXT, role_access TEXT, role_resources TEXT)");

    // Hak akses nyata dari ci_staff_roles produksi (15 Okt 2026).
    foreach ([
        [42, 'STRATEGIC', '2', 'dashboard,rent_plan,mobile_rent_plan_enable,rental1'],
        [25, 'BL PROJECT', '2', 'dashboard,projects,attendance'],
    ] as $r) {
        $pdo->prepare("INSERT INTO ci_staff_roles (role_id, role_name, role_access, role_resources) VALUES (?,?,?,?)")->execute($r);
    }
    foreach ([
        [152, 'RIDWAN', 'RIDWAN', '', 'staff', 42],
        [233, 'ikomang', 'I KOMANG', '', 'staff', 25],
        [900, 'pelanggan', 'Pelanggan', '', 'customer', 21],
    ] as $u) {
        $pdo->prepare("INSERT INTO ci_erp_users (user_id, username, first_name, last_name, user_type, user_role_id) VALUES (?,?,?,?,?,?)")->execute($u);
    }

    // Antrean berisi data nyata pelanggan 6289654561849.
    $idNyata = BotHandoffAntrean::catat($pdo, '6289654561849', 'Berarti jam 08.30 sdh diantar ke rmh saya', BotHandoffAntrean::JENIS_PENGANTARAN);
    ControllerUji::$pdoUji = $pdo;

    $jalankan = function (string $method, array $get = [], array $var = []) {
        $c = new ControllerUji(new PermintaanTiruan($get, $var));

        return [$c->$method(), $c];
    };

    echo "1. GET get_handoff_antrean — penjagaan & isi antrean\n";
    [$h] = $jalankan('get_handoff_antrean');
    cek('tanpa user_id → 400', 400, $h['code']);
    cek('pesan galat jelas', 'user_id wajib diisi.', $h['body']['message']);

    [$h] = $jalankan('get_handoff_antrean', ['user_id' => 233]);
    cek('staff BL PROJECT (tanpa menu Rent Plan) → 403', 403, $h['code']);
    cek('antrean tidak bocor ke yang tak berhak', false, isset($h['body']['data']));

    [$h] = $jalankan('get_handoff_antrean', ['user_id' => 900]);
    cek('pelanggan → 403', 403, $h['code']);

    [$h] = $jalankan('get_handoff_antrean', ['user_id' => 152]);
    cek('staff Rent Plan (RIDWAN) → 200', 200, $h['code']);
    cek('jumlah belum dibalas', 1, $h['body']['data']['jumlah_belum_dibalas']);
    cek('nomor pelanggan nyata tampil', '6289654561849', $h['body']['data']['antrean'][0]['phone']);
    cek('kutipan pesan tersedia', true, strpos($h['body']['data']['antrean'][0]['kutipan'], '08.30') !== false);
    cek('status awal belum dibalas', 'belum', $h['body']['data']['antrean'][0]['status']);
    cek('belum ada penangan', null, $h['body']['data']['antrean'][0]['ditangani_oleh']);
    cek('tautan WA siap dibalas', 'https://wa.me/6289654561849', $h['body']['data']['antrean'][0]['wa']);

    echo "\n2. POST tandai_handoff_dibalas — penjagaan\n";
    [$h] = $jalankan('tandai_handoff_dibalas', [], ['user_id' => 233, 'handoff_id' => $idNyata]);
    cek('staff tanpa hak → 403', 403, $h['code']);
    [$h] = $jalankan('get_handoff_antrean', ['user_id' => 152]);
    cek('antrean tetap belum dibalas setelah 403', 'belum', $h['body']['data']['antrean'][0]['status']);

    [$h] = $jalankan('tandai_handoff_dibalas', [], ['user_id' => 152]);
    cek('tanpa handoff_id → 400', 400, $h['code']);

    [$h] = $jalankan('tandai_handoff_dibalas', [], ['user_id' => 152, 'handoff_id' => 999999]);
    cek('handoff_id tak dikenal → 404', 404, $h['code']);

    echo "\n3. POST tandai_handoff_dibalas — jalur berhasil\n";
    [$h] = $jalankan('tandai_handoff_dibalas', [], ['user_id' => 152, 'handoff_id' => $idNyata, 'catatan' => 'Sudah dihubungi, jadwal 08.30 disepakati']);
    cek('staff berhak → 200', 200, $h['code']);
    cek('balasan sukses', true, $h['body']['status']);

    [$h] = $jalankan('get_handoff_antrean', ['user_id' => 152]);
    cek('antrean belum-dibalas jadi kosong', 0, $h['body']['data']['jumlah_belum_dibalas']);

    [$h] = $jalankan('get_handoff_antrean', ['user_id' => 152, 'status' => 'sudah']);
    $baris = $h['body']['data']['antrean'][0];
    cek('riwayat "sudah" terisi', 'sudah', $baris['status']);
    cek('penanda siapa yang menangani', 152, $baris['ditangani_oleh']);
    cek('nama penangan terbaca', 'RIDWAN', $baris['penangan']);
    cek('catatan penanganan tersimpan', 'Sudah dihubungi, jadwal 08.30 disepakati', $baris['catatan']);

    [$h] = $jalankan('tandai_handoff_dibalas', [], ['user_id' => 152, 'handoff_id' => $idNyata]);
    cek('menandai ulang ditolak → 404 (bukti penanganan tidak tertimpa)', 404, $h['code']);

    echo "\n" . str_repeat('-', 60) . "\n";
    echo "LULUS: {$lulus}" . (empty($gagal) ? '  |  GAGAL: 0' : '  |  GAGAL: ' . count($gagal)) . "\n";
    if (!empty($gagal)) {
        echo 'Yang gagal: ' . implode('; ', $gagal) . "\n";
        exit(1);
    }
    exit(0);
}
