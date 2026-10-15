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

    echo "\n4. ALIAS kontrak aplikasi Android — GET bot_handoff_antrean\n";
    // Dua pesan pengantaran baru supaya jumlah > 1 (aplikasi memanggil limit=1
    // hanya untuk badge; angka `jumlah` harus tetap jumlah seluruh antrean).
    $idAlias1 = BotHandoffAntrean::catat($pdo, '6281111111111', 'kapan antar ke alamat saya? alamat saya di Jl Melati Raya No. 10', BotHandoffAntrean::JENIS_PENGANTARAN);
    $idAlias2 = BotHandoffAntrean::catat($pdo, '6282222222222', 'bisa diantar besok jam 8 pagi?', BotHandoffAntrean::JENIS_PENGANTARAN);

    [$h] = $jalankan('bot_handoff_antrean');
    cek('tanpa user_id → 400', 400, $h['code']);
    cek('400 menyebut kunci kontrak app (akses/jumlah/data)', true,
        array_key_exists('akses', $h['body']) && array_key_exists('jumlah', $h['body']) && array_key_exists('data', $h['body']));

    [$h] = $jalankan('bot_handoff_antrean', ['user_id' => 233]);
    cek('BL PROJECT (tanpa menu Rent Plan) → 403', 403, $h['code']);
    cek('akses:false untuk yang tak berhak', false, $h['body']['akses']);
    cek('jumlah:0 & data kosong untuk yang tak berhak', true, $h['body']['jumlah'] === 0 && $h['body']['data'] === []);

    [$h] = $jalankan('bot_handoff_antrean', ['user_id' => 900]);
    cek('pelanggan → 403', 403, $h['code']);

    [$h] = $jalankan('bot_handoff_antrean', ['user_id' => 152, 'limit' => 1, 'offset' => 0]);
    cek('staff Rent Plan + limit=1 → 200', 200, $h['code']);
    cek('status true', true, $h['body']['status']);
    cek('akses true', true, $h['body']['akses']);
    cek('jumlah = SELURUH antrean walau limit=1', 2, $h['body']['jumlah']);
    cek('halaman ini hanya 1 baris (limit dihormati)', 1, count($h['body']['data']));
    $barisApp = $h['body']['data'][0];
    cek('kunci kontrak app ada semua', true,
        array_keys($barisApp) === ['id', 'nomor', 'nama', 'pesan', 'waktu', 'belum_dibalas', 'jenis']);
    cek('nomor berbentuk digit (kontrak app)', true, (bool) preg_match('/^\d+$/', $barisApp['nomor']));
    cek('waktu berformat aplikasi (YYYY-MM-DD HH:MM:SS)', true,
        (bool) preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $barisApp['waktu']));
    cek('belum_dibalas = 1 untuk antrean terbuka', 1, $barisApp['belum_dibalas']);
    cek('data berupa DAFTAR (JSON array), bukan objek', '[', substr(json_encode($h['body']['data']), 0, 1));

    [$h] = $jalankan('bot_handoff_antrean', ['user_id' => 152, 'limit' => 1, 'offset' => 1]);
    cek('offset=1 → 200 dan 1 baris lain', true, $h['code'] === 200 && count($h['body']['data']) === 1);
    cek('jumlah tetap 2 (tidak terpengaruh offset)', 2, $h['body']['jumlah']);
    cek('baris offset berbeda dari baris pertama', true, $h['body']['data'][0]['id'] !== $barisApp['id']);

    [$h] = $jalankan('bot_handoff_antrean', ['user_id' => 152, 'limit' => 50]);
    cek('tanpa limit kecil → kedua baris terlihat', 2, count($h['body']['data']));

    echo "\n5. ALIAS kontrak aplikasi Android — POST bot_handoff_selesai\n";
    [$h] = $jalankan('bot_handoff_selesai', [], ['user_id' => 233, 'id' => $idAlias1]);
    cek('tanpa hak → 403', 403, $h['code']);
    cek('akses:false pada 403', false, $h['body']['akses']);

    [$h] = $jalankan('bot_handoff_selesai', [], ['user_id' => 152]);
    cek('tanpa id → 400', 400, $h['code']);

    [$h] = $jalankan('bot_handoff_selesai', [], ['user_id' => 152, 'id' => 987654]);
    cek('id tak dikenal → 404', 404, $h['code']);

    [$h] = $jalankan('bot_handoff_selesai', [], ['user_id' => 152, 'id' => $idAlias1, 'catatan' => 'Sudah dihubungi, jadwal disepakati']);
    cek('staff berhak → 200', 200, $h['code']);
    cek('status true', true, $h['body']['status']);
    cek('id dikembalikan sebagai teks (kontrak app)', (string) $idAlias1, $h['body']['data']['id']);

    [$h] = $jalankan('bot_handoff_antrean', ['user_id' => 152, 'limit' => 1]);
    cek('jumlah turun jadi 1 setelah ditandai', 1, $h['body']['jumlah']);

    [$h] = $jalankan('bot_handoff_selesai', [], ['user_id' => 152, 'id' => $idAlias1]);
    cek('menandai ulang → 404 (bukti penanganan tidak tertimpa)', 404, $h['code']);

    echo "\n6. Endpoint LAMA tetap jalan (tidak dihapus, tidak berubah bentuk)\n";
    [$h] = $jalankan('get_handoff_antrean', ['user_id' => 152]);
    cek('get_handoff_antrean → 200', 200, $h['code']);
    cek('bentuk lama tetap: data.antrean', true, isset($h['body']['data']['antrean'][0]['phone']));
    cek('bentuk lama tetap: jumlah_belum_dibalas', 1, $h['body']['data']['jumlah_belum_dibalas']);

    echo "\n" . str_repeat('-', 60) . "\n";
    echo "LULUS: {$lulus}" . (empty($gagal) ? '  |  GAGAL: 0' : '  |  GAGAL: ' . count($gagal)) . "\n";
    if (!empty($gagal)) {
        echo 'Yang gagal: ' . implode('; ', $gagal) . "\n";
        exit(1);
    }
    exit(0);
}
