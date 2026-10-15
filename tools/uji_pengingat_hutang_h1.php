<?php

/**
 * Uji pengingat hutang H-1 (`RentalCron::remind_debt_h1()` +
 * `Debt::broadcastH1RemindersCore()`).
 *
 * Membuktikan:
 *   (1) `RentalCron::remind_debt_h1()` BERJALAN di konteks non-web (objek dibuat
 *       tanpa permintaan/`initController()`), dan benar-benar MENGIRIM lewat
 *       inti yang diperbaiki ke GATEWAY TIRUAN — hitungan penerima & isi pesan
 *       diperiksa. Sebelum perbaikan, jalur ini selalu mati:
 *       "Call to a member function getGet() on null" (60x/jam, 15 Okt 2026).
 *   (2) Inti `Debt::broadcastH1RemindersCore()` bebas permintaan web; mode
 *       kering (dry-run) tidak menyentuh gateway sama sekali.
 *   (3) Aksi HTTP `Debt::broadcastH1Reminders()` tetap benar: sesi dihormati,
 *       `?cron=1` mencetak teks, `?kering=1` tidak mengirim.
 *   (4) Tidak ada REGRESI: metode cron lain di RentalCron tidak memakai
 *       `new <Controller>()`, dan hanya `remind_debt_h1` yang memanggil inti Debt.
 *   (5) `php -l` bersih untuk kedua berkas yang diubah.
 *
 * Yang diuji adalah KODE NYATA: `app/Controllers/Erp/RentalCron.php` dan
 * `app/Controllers/Erp/Debt.php` di-`require` apa adanya. Hanya kerangka
 * CodeIgniter (BaseController, Config\Services, Config\Database), model
 * DebtInstallmentModel, dan gateway WA yang diganti tiruan.
 *
 * TIDAK ada basis data dan TIDAK ada WhatsApp nyata: "gateway tiruan" adalah
 * server HTTP lokal (`php -S 127.0.0.1:<port>`) yang hanya MENCATAT setiap
 * permintaan ke sebuah berkas JSONL.
 *
 * Pakai: php tools/uji_pengingat_hutang_h1.php
 */

// ── Tiruan kerangka CodeIgniter (hanya yang disentuh inti + aksi HTTP) ────────
namespace App\Controllers {
    class BaseController
    {
        public $request;
        public $response;
    }
}

namespace App\Models {
    /**
     * Tiruan DebtInstallmentModel. updateOverdue() & getDueByDateWithRental()
     * ada di sini supaya inti berjalan tanpa basis data; yang diuji adalah jalur
     * pengiriman/pesan, bukan kueri.
     */
    class DebtInstallmentModel
    {
        public static array $installments = [];
        public static int $overdueDipanggil = 0;
        public static array $tanggalDiminta = [];

        public function __construct()
        {
        }

        public function updateOverdue(): void
        {
            self::$overdueDipanggil++;
        }

        public function getDueByDateWithRental(string $date): array
        {
            self::$tanggalDiminta[] = $date;
            return self::$installments;
        }
    }
}

namespace Config {
    /**
     * Tiruan Config\Database: setiap query() mengembalikan hasil kosong sehingga
     * dedup `ci_broadcast_log` menganggap belum pernah kirim (memicu pengiriman),
     * dan INSERT diabaikan. Tidak ada koneksi basis data apa pun.
     */
    class Database
    {
        public static function connect()
        {
            return $GLOBALS['_uji_db'];
        }
    }

    /** Tiruan Config\Services untuk aksi HTTP (request/session). */
    class Services
    {
        public static $request = null;
        public static $session = null;

        public static function request()
        {
            return self::$request;
        }

        public static function session()
        {
            return self::$session;
        }
    }
}

namespace {

    use App\Controllers\Erp\Debt;
    use App\Controllers\Erp\RentalCron;
    use App\Models\DebtInstallmentModel;
    use Config\Services;

    // ── Berkas sementara (router gateway + log), di luar repo ──────────────────
    $BASE = rtrim(sys_get_temp_dir(), '/') . '/uji_debt_h1_' . getmypid();
    @mkdir($BASE . '/HRIS/public', 0777, true);
    @mkdir($BASE . '/bot', 0777, true);

    // FCPATH dipakai _getWaConfig() -> FCPATH . '../../bot/bot_config.json'
    // = $BASE/HRIS/public/../../bot/bot_config.json = $BASE/bot/bot_config.json
    define('FCPATH', $BASE . '/HRIS/public/');

    // ── Pemetaan (TIRUAN, bukan nomor sungguhan) ──────────────────────────────
    $WA_TIRUAN_PATH = '/api/send-message';
    $TOKEN_TIRUAN   = 'token-tiruan-uji-tidak-nyata';

    // ── Cari port bebas + jalankan gateway tiruan ─────────────────────────────
    function port_bebas(): int
    {
        $s = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if (!$s) {
            return 0;
        }
        $nama = stream_socket_get_name($s, false);
        fclose($s);
        return (int) substr($nama, strrpos($nama, ':') + 1);
    }

    $PORT = port_bebas();
    if ($PORT === 0) {
        fwrite(STDERR, "Gagal mencari port bebas untuk gateway tiruan.\n");
        exit(2);
    }

    $ROUTER = $BASE . '/gateway_tiruan.php';
    $LOG    = $BASE . '/gateway.log';
    file_put_contents($LOG, '');

    // Router: catat tiap permintaan, balas JSON sukses (tiruan Wablas).
    $router = <<<'PHPKW'
<?php
$log  = getenv('GATEWAY_LOG') ?: '/tmp/gateway.log';
$body = (string) file_get_contents('php://input');
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
file_put_contents($log, json_encode([
    'uri'    => $_SERVER['REQUEST_URI'] ?? '',
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'auth'   => $auth,
    'body'   => $body,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
header('Content-Type: application/json');
echo json_encode(['status' => true, 'message' => 'ok-tiruan']);
PHPKW;
    file_put_contents($ROUTER, $router);

    $out = [];
    exec(
        'GATEWAY_LOG=' . escapeshellarg($LOG) . ' php -S 127.0.0.1:' . $PORT . ' '
        . escapeshellarg($ROUTER) . ' > ' . escapeshellarg($BASE . '/gateway.out') . ' 2>&1 & echo $!',
        $out
    );
    $GATEWAY_PID = (int) ($out[0] ?? 0);

    // Tunggu gateway siap (maks ~6 detik) — tanpa sleep kosong buta.
    $siap = false;
    for ($i = 0; $i < 60; $i++) {
        $fp = @fsockopen('127.0.0.1', $PORT, $en, $es, 0.2);
        if ($fp) {
            fclose($fp);
            $siap = true;
            break;
        }
        usleep(100000);
    }
    if (!$siap) {
        if ($GATEWAY_PID) {
            @posix_kill($GATEWAY_PID, 15);
        }
        fwrite(STDERR, "Gateway tiruan tidak siap di 127.0.0.1:$PORT.\n");
        exit(2);
    }

    // ── Tulis bot_config.json tiruan → _getWaConfig() menunjuk gateway tiruan ──
    file_put_contents($BASE . '/bot/bot_config.json', json_encode([
        'wa_provider'  => 'wablas',
        'wablas_token' => $TOKEN_TIRUAN,
        'wablas_url'   => 'http://127.0.0.1:' . $PORT,
    ]));

    // ── Basis data tiruan (objek tanpa koneksi) ───────────────────────────────
    $GLOBALS['_uji_db'] = new class {
        public array $queries = [];

        public function query($sql, $params = [])
        {
            $this->queries[] = [$sql, $params];
            return new class {
                public function getRowArray()
                {
                    return null;
                }
            };
        }
    };

    // ── Require KODE NYATA ────────────────────────────────────────────────────
    require_once __DIR__ . '/../app/Controllers/Erp/Debt.php';
    require_once __DIR__ . '/../app/Controllers/Erp/RentalCron.php';

    // ── Kerangka uji ──────────────────────────────────────────────────────────
    $lulus = 0;
    $gagal = 0;

    function cek(string $nama, bool $syarat, string $catatan = ''): void
    {
        global $lulus, $gagal;
        if ($syarat) {
            $lulus++;
            echo "  LULUS  $nama\n";
        } else {
            $gagal++;
            echo "  GAGAL  $nama" . ($catatan !== '' ? " — $catatan" : '') . "\n";
        }
    }

    function log_kosongkan(): void
    {
        global $LOG;
        file_put_contents($LOG, '');
    }

    /** Baca semua permintaan yang dicatat gateway tiruan (segi tiga terurai). */
    function gateway_terima(): array
    {
        global $LOG;
        $isi = (string) file_get_contents($LOG);
        $hasil = [];
        foreach (array_filter(explode("\n", $isi)) as $baris) {
            $rec = json_decode($baris, true);
            if (!is_array($rec)) {
                continue;
            }
            $q = [];
            parse_str((string) ($rec['body'] ?? ''), $q);
            $hasil[] = [
                'uri'     => $rec['uri'] ?? '',
                'phone'   => $q['phone'] ?? '',
                'message' => $q['message'] ?? '',
            ];
        }
        return $hasil;
    }

    class PermintaanPalsu
    {
        private array $get;
        private array $post;

        public function __construct(array $get = [], array $post = [])
        {
            $this->get = $get;
            $this->post = $post;
        }

        public function getGet($nama = null)
        {
            return $nama === null ? $this->get : ($this->get[$nama] ?? null);
        }

        public function getPost($nama = null)
        {
            return $nama === null ? $this->post : ($this->post[$nama] ?? null);
        }
    }

    class SesiPalsu
    {
        public function __construct(private array $isi = [])
        {
        }

        public function has(string $k): bool
        {
            return array_key_exists($k, $this->isi);
        }

        public function get(string $k)
        {
            return $this->isi[$k] ?? null;
        }
    }

    class BalasanPalsu
    {
        public $json = null;

        public function setJSON($data, $kode = 200)
        {
            $this->json = $data;
            return $this;
        }
    }

    // ── Data uji: 2 nomor sah, 1 nomor kosong (harus dilewati) ─────────────────
    $INSTALLMENTS = [
        [
            'installment_id' => 101, 'whatsapp' => '0812-3456-7890', 'nama_pribadi' => 'Budi Uji',
            'nama_perusahaan' => '', 'invoice_number' => 'INV-001', 'installment_no' => 1,
            'amount' => 500000, 'remaining_amount' => 500000, 'debt_total' => 1500000, 'debt_paid' => 500000,
            'due_date' => '2026-10-16',
        ],
        [
            'installment_id' => 102, 'whatsapp' => '812345678901', 'nama_pribadi' => '', 'nama_perusahaan' => 'PT Uji Jaya',
            'invoice_number' => 'INV-002', 'installment_no' => 2, 'amount' => 300000, 'remaining_amount' => 0,
            'debt_total' => 600000, 'debt_paid' => 300000, 'due_date' => '2026-10-16',
        ],
        [
            'installment_id' => 103, 'whatsapp' => '', 'nama_pribadi' => 'Tanpa Nomor', 'nama_perusahaan' => '',
            'invoice_number' => 'INV-003', 'installment_no' => 1, 'amount' => 100000, 'remaining_amount' => 100000,
            'debt_total' => 100000, 'debt_paid' => 0, 'due_date' => '2026-10-16',
        ],
    ];
    DebtInstallmentModel::$installments = $INSTALLMENTS;

    $TARGET = '2026-10-16';
    $PHONE_1 = '6281234567890';
    $PHONE_2 = '62812345678901';

    try {
        // ═════════════════════════════════════════════════════════════════════
        echo "== 1. Jalur CRON non-web: RentalCron::remind_debt_h1() (inti diperbaiki) ==\n";
        // ═════════════════════════════════════════════════════════════════════
        log_kosongkan();
        DebtInstallmentModel::$overdueDipanggil = 0;
        DebtInstallmentModel::$tanggalDiminta = [];

        // Objek dibuat TANPA permintaan/response — persis keadaan cron hosting
        // dulu (`new Debt()` / `new RentalCron()` tanpa initController()).
        $rc = new RentalCron();
        $rp = new ReflectionProperty(RentalCron::class, 'request');
        $rp->setAccessible(true);
        cek('RentalCron->request NULL sebelum dipanggil (menyerupai cron non-web)',
            $rp->getValue($rc) === null);

        ob_start();
        $hasilCron = $rc->remind_debt_h1();
        $teksCron  = ob_get_clean();

        // Inti lama membaca target dari permintaan; inti baru menghitung "besok".
        // Karena itu kali pertama cocokkan dengan tanggal yang benar-benar dipakai inti.
        $tanggalDipakai = DebtInstallmentModel::$tanggalDiminta[0] ?? '';

        $terima = gateway_terima();
        cek('remind_debt_h1() TIDAK meledak (dulu: getGet() on null) — bukan galat', true);
        cek('updateOverdue() tetap dipanggil sekali', DebtInstallmentModel::$overdueDipanggil === 1,
            'dipanggil=' . DebtInstallmentModel::$overdueDipanggil);
        cek('inti memakai tanggal "besok" saat target kosong', $tanggalDipakai === date('Y-m-d', strtotime('+1 day')),
            "dipakai=$tanggalDipakai");
        cek('kembalian array dengan sent_count', is_array($hasilCron) && ($hasilCron['sent_count'] ?? -1) === 2,
            json_encode($hasilCron));
        cek('total_found = 3 debitur', ($hasilCron['total_found'] ?? -1) === 3);
        cek('gateway tiruan menerima TEPAT 2 pesan', count($terima) === 2, 'terima=' . count($terima));
        $nomerTerkirim = array_map(static fn($r) => $r['phone'], $terima);
        sort($nomerTerkirim);
        cek('nomor ternormalisasi benar (0→62, 8→62)',
            $nomerTerkirim === [$PHONE_1, $PHONE_2], json_encode($nomerTerkirim));
        cek('gateway tidak pernah menerima nomor kosong', !in_array('', $nomerTerkirim, true));
        $pesanGabung = implode("\n", array_map(static fn($r) => $r['message'], $terima));
        cek('isi pesan memuat INV-001 & INV-002', str_contains($pesanGabung, 'INV-001') && str_contains($pesanGabung, 'INV-002'));
        cek('isi pesan memuat nama penerima (Budi Uji & PT Uji Jaya)',
            str_contains($pesanGabung, 'Budi Uji') && str_contains($pesanGabung, 'PT Uji Jaya'));
        cek('isi pesan menyebut jatuh tempo (BESOK)', str_contains($pesanGabung, 'BESOK'));
        cek('semua permintaan menuju gateway tiruan (jalur kirim yang diperbaiki)',
            !empty($terima) && strpos($terima[0]['uri'], '/api/send-message') !== false, json_encode($terima[0]['uri'] ?? ''));
        cek('teks cron memuat penanda [CRON]', str_contains($teksCron, '[CRON] Pengingat Hutang H-1'));
        cek('teks cron melaporkan "Berhasil Terkirim: 2"', str_contains($teksCron, 'Berhasil Terkirim: 2'));

        // ═════════════════════════════════════════════════════════════════════
        echo "\n== 2. Mode KERING (dry-run) via inti: hitung & susun, TIDAK kirim ==\n";
        // ═════════════════════════════════════════════════════════════════════
        log_kosongkan();
        $hasilKering = Debt::broadcastH1RemindersCore(true, $TARGET, [], true);
        $terimaKering = gateway_terima();
        cek('sent_count tetap 2 di mode kering', ($hasilKering['sent_count'] ?? -1) === 2, json_encode($hasilKering));
        cek('gateway TIDAK menerima apa pun di mode kering', count($terimaKering) === 0, 'terima=' . count($terimaKering));
        cek('detail bertanda dry_run_would_send',
            str_contains(json_encode($hasilKering['details']), 'dry_run_would_send'));

        // ═════════════════════════════════════════════════════════════════════
        echo "\n== 3. Aksi HTTP Debt::broadcastH1Reminders() tetap benar ==\n";
        // ═════════════════════════════════════════════════════════════════════
        // 3a. bukan cron + belum login -> Unauthorized, tidak mengirim
        log_kosongkan();
        Services::$request = new PermintaanPalsu([]);
        Services::$session = new SesiPalsu([]);
        $d = new Debt();
        $d->response = new BalasanPalsu();
        $d->broadcastH1Reminders();
        cek('tanpa sesi (bukan cron) -> JSON Unauthorized',
            ($d->response->json['success'] ?? null) === false && ($d->response->json['message'] ?? '') === 'Unauthorized',
            json_encode($d->response->json));
        cek('tanpa sesi TIDAK ada kiriman ke gateway', count(gateway_terima()) === 0);

        // 3b. login + target_date + non-cron -> JSON sukses dengan hitungan
        log_kosongkan();
        Services::$request = new PermintaanPalsu(['target_date' => $TARGET]);
        Services::$session = new SesiPalsu(['sup_username' => ['sup_user_id' => 1]]);
        $d2 = new Debt();
        $d2->response = new BalasanPalsu();
        $d2->broadcastH1Reminders();
        cek('login + target_date -> JSON success=true sent_count=2',
            ($d2->response->json['success'] ?? null) === true && ($d2->response->json['sent_count'] ?? -1) === 2,
            json_encode($d2->response->json));
        cek('target_date dari permintaan dipakai', ($d2->response->json['target_date'] ?? '') === $TARGET);
        cek('login + non-cron MENGIRIM 2 pesan', count(gateway_terima()) === 2);

        // 3c. cron=1 via HTTP -> cetak teks, tanpa JSON
        log_kosongkan();
        Services::$request = new PermintaanPalsu(['cron' => '1', 'target_date' => $TARGET]);
        Services::$session = new SesiPalsu([]);
        $d3 = new Debt();
        $d3->response = new BalasanPalsu();
        ob_start();
        $d3->broadcastH1Reminders();
        $teksHttp = ob_get_clean();
        cek('?cron=1 mencetak baris teks cron', str_contains($teksHttp, '[CRON] Pengingat Hutang H-1 Selesai'));
        cek('?cron=1 tidak membalas JSON', $d3->response->json === null);
        cek('?cron=1 mengirim 2 pesan lewat gateway', count(gateway_terima()) === 2);

        // 3d. cron=1 + kering=1 -> tidak mengirim
        log_kosongkan();
        Services::$request = new PermintaanPalsu(['cron' => '1', 'kering' => '1', 'target_date' => $TARGET]);
        ob_start();
        $d3b = new Debt();
        $d3b->response = new BalasanPalsu();
        $d3b->broadcastH1Reminders();
        $teksKering = ob_get_clean();
        cek('?cron=1&kering=1 tidak mengirim apa pun', count(gateway_terima()) === 0);
        cek('?cron=1&kering=1 melaporkan mode kering', str_contains($teksKering, 'mode kering'));

        // ═════════════════════════════════════════════════════════════════════
        echo "\n== 4. Bantu tetap utuh (normalisasi nomor & statis) ==\n";
        // ═════════════════════════════════════════════════════════════════════
        $m = new ReflectionMethod(Debt::class, '_normalizePhone');
        $m->setAccessible(true);
        cek('_normalizePhone statis', $m->isStatic());
        cek('_normalizePhone("0812-3456-7890") = ' . $PHONE_1, $m->invoke(null, '0812-3456-7890') === $PHONE_1);
        cek('_normalizePhone("812345678901") = ' . $PHONE_2, $m->invoke(null, '812345678901') === $PHONE_2);
        cek('_normalizePhone("abc") = ""', $m->invoke(null, 'abc') === '');
        cek('_getWaConfig statis', (new ReflectionMethod(Debt::class, '_getWaConfig'))->isStatic());
        cek('_sendWa statis', (new ReflectionMethod(Debt::class, '_sendWa'))->isStatic());
        $rmWa = new ReflectionMethod(Debt::class, '_getWaConfig');
        $rmWa->setAccessible(true);
        $waCfg = $rmWa->invoke(null);
        cek('_getWaConfig membaca url gateway tiruan', strpos((string) ($waCfg['url'] ?? ''), '/api/send-message') !== false);

        // ═════════════════════════════════════════════════════════════════════
        echo "\n== 5. Penjaga REGRESI (kode, bukan komentar) ==\n";
        // ═════════════════════════════════════════════════════════════════════
        $ctrl      = (string) file_get_contents(__DIR__ . '/../app/Controllers/Erp/RentalCron.php');
        $debtSrc   = (string) file_get_contents(__DIR__ . '/../app/Controllers/Erp/Debt.php');
        $routes    = (string) file_get_contents(__DIR__ . '/../app/Config/Routes.php');

        // Buang komentar & docblock supaya hanya pemakaian di KODE yang diperiksa.
        $tanpaKomentar = static function (string $php): string {
            $keluar = '';
            foreach (token_get_all($php) as $t) {
                if (is_array($t)) {
                    if ($t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT) {
                        continue;
                    }
                    $keluar .= $t[1];
                    continue;
                }
                $keluar .= $t;
            }
            return $keluar;
        };
        $ctrlKode = $tanpaKomentar($ctrl);
        $debtKode = $tanpaKomentar($debtSrc);

        cek('RentalCron TIDAK lagi memakai `new \\App\\Controllers\\Erp\\Debt()`',
            strpos($ctrlKode, 'new \\App\\Controllers\\Erp\\Debt(') === false);
        cek('RentalCron TIDAK memanggil ->broadcastH1Reminders() lewat objek Debt',
            preg_match('/->broadcastH1Reminders\s*\(/', $ctrlKode) === 0);
        cek('RentalCron memanggil inti statis Debt::broadcastH1RemindersCore(',
            strpos($ctrlKode, '\\App\\Controllers\\Erp\\Debt::broadcastH1RemindersCore(') !== false);

        cek('Debt memiliki inti statis publik broadcastH1RemindersCore',
            preg_match('/public static function broadcastH1RemindersCore\(/', $debtKode) === 1);
        // Ambil HANYA baris-baris milik metode inti (dari deklarasinya sampai
        // deklarasi metode berikutnya), lalu pastikan ia tak menyentuh $this->request.
        $debtBaris = explode("\n", $debtKode);
        $iAwal = null;
        $iAkhir = count($debtBaris);
        foreach ($debtBaris as $n => $b) {
            if ($iAwal === null) {
                if (str_contains($b, 'function broadcastH1RemindersCore(')) {
                    $iAwal = $n;
                }
                continue;
            }
            if (preg_match('/^\s{4}(public|private|protected)\s+function\s/', $b)) {
                $iAkhir = $n;
                break;
            }
        }
        $inti = implode("\n", array_slice($debtBaris, $iAwal ?? 0, $iAkhir - ($iAwal ?? 0)));
        cek('inti broadcastH1RemindersCore terpotong benar (memuat jalur kirim)',
            $iAwal !== null && strpos($inti, 'self::_sendWa(') !== false);
        cek('inti broadcastH1RemindersCore TIDAK menyentuh $this->request',
            $inti !== '' && strpos($inti, '$this->request') === false);
        cek('aksi HTTP memakai Services::request() (bukan $this->request) untuk mode cron',
            strpos($debtKode, '\\Config\\Services::request()') !== false);

        // Metode cron lain tidak membuat controller manual.
        cek('metode cron lain tidak memakai `new <X>Controller()`',
            preg_match('/new\s+[A-Za-z_\\\\]*Controller\s*\(/', $ctrlKode) === 0);
        cek('remind_expiry() ada', strpos($ctrlKode, 'function remind_expiry(') !== false);
        cek('issue_monthly_billings() ada', strpos($ctrlKode, 'function issue_monthly_billings(') !== false);
        cek('send_review_requests() ada', strpos($ctrlKode, 'function send_review_requests(') !== false);
        cek('outbox() ada', strpos($ctrlKode, 'function outbox(') !== false);
        cek('outbox() tetap memanggil WaOutboxDrain::kuras()',
            strpos($ctrlKode, '\\App\\Commands\\WaOutboxDrain::kuras(') !== false);

        cek('rute erp/rentalcron/remind_debt_h1 masih terdaftar',
            strpos($routes, "'erp/rentalcron/remind_debt_h1', 'RentalCron::remind_debt_h1'") !== false);

        // ═════════════════════════════════════════════════════════════════════
        echo "\n== 6. php -l kedua berkas yang diubah ==\n";
        // ═════════════════════════════════════════════════════════════════════
        foreach (['RentalCron.php', 'Debt.php'] as $f) {
            $jalur = __DIR__ . '/../app/Controllers/Erp/' . $f;
            $keluaran = [];
            $kodeExit = 0;
            exec('php -l ' . escapeshellarg($jalur) . ' 2>&1', $keluaran, $kodeExit);
            cek("php -l $f bersih", $kodeExit === 0 && stripos(implode(' ', $keluaran), 'No syntax errors') !== false,
                implode(' ', $keluaran));
        }

    } catch (\Throwable $e) {
        $gagal++;
        echo "\n  GAGAL  Ada galat tak terduga: " . get_class($e) . ': ' . $e->getMessage() . "\n";
        echo "         di " . $e->getFile() . ':' . $e->getLine() . "\n";
    }

    // ── Bersihkan: matikan gateway + hapus berkas sementara ───────────────────
    if (!empty($GATEWAY_PID)) {
        @posix_kill($GATEWAY_PID, 15);
        usleep(300000);
    }
    $hapus = static function (string $p) use (&$hapus) {
        if (is_dir($p)) {
            foreach (scandir($p) ?: [] as $x) {
                if ($x !== '.' && $x !== '..') {
                    $hapus($p . '/' . $x);
                }
            }
            @rmdir($p);
            return;
        }
        @unlink($p);
    };
    $hapus($BASE);

    echo "\nRingkasan: $lulus lulus, $gagal gagal\n";
    exit($gagal === 0 ? 0 : 1);
}
