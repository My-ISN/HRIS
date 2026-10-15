<?php

/**
 * Uji pemicu HTTP penguras antrean WA (`erp/rentalcron/outbox`).
 *
 * Yang diuji adalah KODE NYATA `app/Controllers/Erp/RentalCron.php::outbox()` —
 * berkas itu di-`require` apa adanya. Hanya kerangka CodeIgniter dan inti
 * pengurasnya yang diganti tiruan (BaseController, Config\OutboxCron, WaOutbox,
 * WaOutboxDrain), jadi tidak ada basis data, tidak ada jaringan, dan TIDAK ADA
 * WhatsApp yang dikirim. Inti penguras yang asli diuji terpisah oleh
 * `tools/uji_antrean_balasan_bot.php` (34 pemeriksaan, lewat perintah nyata).
 *
 * Sebab uji ini ada: rute ini MENYEBABKAN kiriman WhatsApp nyata ke pelanggan.
 * Yang paling penting dibuktikan bukan "bisa jalan", tetapi:
 *   - tanpa kunci di server, rute TIDAK menjalankan apa pun (503);
 *   - kunci salah tidak menjalankan apa pun (403);
 *   - penguras hanya dijalankan dengan limit/dry-run/laporan yang benar;
 *   - kegagalan infrastruktur (tanpa basis data) dilaporkan 500 + sebabnya,
 *     tidak berpura-pura sukses dan tidak jadi halaman 500 kosong;
 *   - kunci TIDAK PERNAH muncul di jawaban (tidak bocor ke log cron);
 *   - rutenya benar-benar terdaftar dan bawaan kunci di
 *     app/Config/OutboxCron.php memang KOSONG (pintu tertutup sampai diisi);
 *   - PENJAGA REGRESI: controller TIDAK memakai pendaftar perintah CodeIgniter.
 *     Kejadian nyata 15 Okt 2026: `service('commands')` dari web memanggil
 *     `system/Commands/Server/rewrite.php`, yang di luar CLI menjalankan
 *     `require_once $_SERVER['DOCUMENT_ROOT'].'index.php'` -> WordPress di
 *     dokument root ter-boot -> "Cannot redeclare site_url()" -> HTTP 500.
 *
 * Pakai: php tools/uji_pemicu_penguras_outbox.php
 */

// ── Tiruan kerangka CodeIgniter (hanya yang disentuh outbox()) ───────────────
namespace App\Controllers {
    class BaseController
    {
        public $request;
        public $response;
    }
}

namespace Config {
    /**
     * Tiruan Config\OutboxCron. Di produksi, `kunci` diisi CodeIgniter dari
     * `.env` (outboxcron.kunci=...) lewat BaseConfig; di sini dari variabel global
     * supaya bisa diubah-ubah saat menguji.
     */
    class OutboxCron
    {
        public $kunci = '';
        public $limit = 10;

        public function __construct()
        {
            $this->kunci = (string) ($GLOBALS['_uji_kunci'] ?? '');
            $this->limit = (int) ($GLOBALS['_uji_limit'] ?? 10);
        }
    }
}

namespace App\Libraries {
    class WaOutbox
    {
        public static $ringkasan = [];
        public static function ringkas(): array
        {
            return self::$ringkasan;
        }
    }
}

namespace App\Commands {
    /**
     * Tiruan inti penguras. Bedanya dengan yang asli hanya isi: yang di sini tidak
     * menyentuh basis data/jaringan sama sekali. Bentuk pemanggilannya
     * (kuras(limit, kering, laporan, cetak)) sama dengan `WaOutboxDrain::kuras()`.
     */
    class WaOutboxDrain
    {
        public static $panggilan = [];
        public static $balasan = [
            'terkirim' => 0, 'gagal' => 0, 'ditahan' => 0, 'gagal_permanen' => 0,
            'alasan' => 'antrean kosong', 'ringkas' => ['pending' => 2],
        ];

        public static function kuras(int $limit = 10, bool $kering = false, bool $laporan = false, ?callable $cetak = null): array
        {
            self::$panggilan[] = ['limit' => $limit, 'kering' => $kering, 'laporan' => $laporan];
            if ($cetak !== null) {
                $cetak('Antrean tindak lanjut (ci_wa_outbox): {"pending":2}', 'yellow');
                $cetak('Jalur kirim: http://jembatan-contoh.local (token: ada)', 'yellow');
                if ($laporan) {
                    $cetak('Tertunggak (pending): 2', 'yellow');
                } elseif ($kering) {
                    $cetak('  [dry-run] akan dikirim ke 6280000000011 (asal=bot_balasan, percobaan 1/3)', 'yellow');
                } else {
                    $cetak('Tidak ada baris antrean yang perlu dikirim.', 'green');
                    $cetak('Selesai: terkirim=0 gagal=0 ditahan=0 gagal_permanen=0', 'green');
                }
            }

            return self::$balasan;
        }
    }
}

namespace {
    use App\Commands\WaOutboxDrain;
    use App\Libraries\WaOutbox;

    require_once __DIR__ . '/../app/Controllers/Erp/RentalCron.php';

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

    class PermintaanPalsu
    {
        private $get;
        public function __construct(array $get)
        {
            $this->get = $get;
        }
        public function getGet($nama = null)
        {
            return $this->get[$nama] ?? null;
        }
    }

    class BalasanPalsu
    {
        public $kode = 0;
        public $tipe = '';
        public $isi = '';
        public function setStatusCode(int $k)
        {
            $this->kode = $k;
            return $this;
        }
        public function setContentType(string $t)
        {
            $this->tipe = $t;
            return $this;
        }
        public function setBody(string $b)
        {
            $this->isi = $b;
            return $this;
        }
    }

    /**
     * Jalankan RentalCron::outbox() dengan kunci server & query tertentu.
     *
     * @param array $balasan hasil yang "dikembalikan" inti penguras tiruan
     */
    function panggil(string $kunciServer, array $get, int $limitServer = 10, array $ringkasan = [], array $balasan = []): array
    {
        $GLOBALS['_uji_kunci']   = $kunciServer;
        $GLOBALS['_uji_limit']   = $limitServer;
        WaOutbox::$ringkasan     = $ringkasan;
        WaOutboxDrain::$panggilan = [];
        if ($balasan !== []) {
            WaOutboxDrain::$balasan = $balasan;
        }

        $rc  = new ReflectionClass('App\\Controllers\\Erp\\RentalCron');
        $obj = $rc->newInstanceWithoutConstructor();
        $req = new PermintaanPalsu($get);
        $res = new BalasanPalsu();
        foreach (['request' => $req, 'response' => $res] as $nama => $nilai) {
            $p = $rc->getProperty($nama);
            $p->setAccessible(true);
            $p->setValue($obj, $nilai);
        }
        $obj->outbox();

        return [
            'kode'      => $res->kode,
            'tipe'      => $res->tipe,
            'isi'       => $res->isi,
            'panggilan' => WaOutboxDrain::$panggilan,
        ];
    }

    $KUNCI = 'kunci-uji-1234567890abcdef';

    echo "== 1. Kunci belum dipasang di server -> pintu TERTUTUP (503), tidak jalan ==\n";
    $h = panggil('', ['cron' => '1', 'k' => $KUNCI]);
    cek('jawaban 503', $h['kode'] === 503, 'kode=' . $h['kode']);
    cek('penguras TIDAK dijalankan', $h['panggilan'] === [], json_encode($h['panggilan']));
    cek('jawaban menjelaskan kunci kosong di server', stripos($h['isi'], 'kunci kosong') !== false, $h['isi']);
    cek('jawaban TIDAK memuat kunci', strpos($h['isi'], $KUNCI) === false);

    echo "\n== 2. Kunci terpasang tapi tidak dikirim / salah -> 403, tidak jalan ==\n";
    $h = panggil($KUNCI, ['cron' => '1']);
    cek('tanpa ?k= -> 403', $h['kode'] === 403, 'kode=' . $h['kode']);
    cek('penguras tidak dijalankan', $h['panggilan'] === []);

    $h = panggil($KUNCI, ['cron' => '1', 'k' => 'kunci-uji-1234567890abcdeX']);
    cek('kunci beda 1 huruf -> 403', $h['kode'] === 403, 'kode=' . $h['kode']);
    cek('penguras tidak dijalankan', $h['panggilan'] === []);

    $h = panggil($KUNCI, ['cron' => '1', 'k' => '']);
    cek('?k= kosong -> 403', $h['kode'] === 403, 'kode=' . $h['kode']);
    cek('jawaban 403 TIDAK memuat kunci', strpos($h['isi'], $KUNCI) === false, $h['isi']);

    $h = panggil($KUNCI, ['cron' => '1', 'k' => substr($KUNCI, 0, 10)]);
    cek('kunci terpotong -> 403 (tidak ada jalan pintas awalan)', $h['kode'] === 403, 'kode=' . $h['kode']);

    echo "\n== 3. Kunci benar -> penguras NYATA dengan limit bawaan 10 ==\n";
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI], 10, ['pending' => 2]);
    cek('jawaban 200', $h['kode'] === 200, 'kode=' . $h['kode']);
    cek('penguras dijalankan TEPAT SEKALI', count($h['panggilan']) === 1, json_encode($h['panggilan']));
    cek('dijalankan dengan limit=10, bukan dry-run, bukan laporan',
        $h['panggilan'] === [['limit' => 10, 'kering' => false, 'laporan' => false]], json_encode($h['panggilan']));
    cek('jawaban teks biasa (bukan HTML)', stripos($h['tipe'], 'text/plain') === 0, $h['tipe']);
    cek('ringkasan jumlah dikirim/gagal ada', strpos($h['isi'], 'terkirim=0 gagal=0') !== false, $h['isi']);
    cek('hasil dirangkum dalam satu baris "Hasil:"', strpos($h['isi'], 'Hasil: {') !== false, $h['isi']);
    cek('keadaan antrean SEBELUM dijalankan ikut dilaporkan', strpos($h['isi'], 'Antrean sebelum: {"pending":2}') !== false, $h['isi']);
    cek('alasan ikut dilaporkan (antrean kosong = tidak mengirim apa pun)',
        strpos($h['isi'], '"alasan":"antrean kosong"') !== false, $h['isi']);
    cek('jawaban 200 TIDAK memuat kunci', strpos($h['isi'], $KUNCI) === false);

    echo "\n== 4. Mode laporan/dry-run: tidak mengirim apa pun ==\n";
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'kering' => '1']);
    cek('kering=1 -> kering=true', $h['panggilan'] === [['limit' => 10, 'kering' => true, 'laporan' => false]], json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'laporan' => '1']);
    cek('laporan=1 -> laporan=true', $h['panggilan'] === [['limit' => 10, 'kering' => false, 'laporan' => true]], json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'kering' => '0']);
    cek('kering=0 tidak mengaktifkan dry-run', $h['panggilan'] === [['limit' => 10, 'kering' => false, 'laporan' => false]], json_encode($h['panggilan']));

    echo "\n== 5. Batas limit dipegang (tidak bisa memborong antrean) ==\n";
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'limit' => '7']);
    cek('limit=7 dihormati', $h['panggilan'][0]['limit'] === 7, json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'limit' => '9999']);
    cek('limit=9999 dibatasi ke 10 (bawaan)', $h['panggilan'][0]['limit'] === 10, json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'limit' => '0']);
    cek('limit=0 jatuh ke bawaan 10', $h['panggilan'][0]['limit'] === 10, json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'limit' => '-5']);
    cek('limit negatif jatuh ke bawaan 10', $h['panggilan'][0]['limit'] === 10, json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI], 25);
    cek('bawaan setelan server (25) dipakai kalau limit tidak diminta', $h['panggilan'][0]['limit'] === 25, json_encode($h['panggilan']));

    echo "\n== 6. Tanpa basis data -> 500 + sebabnya, bukan 200 palsu ==\n";
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI], 10, [], [
        'terkirim' => 0, 'gagal' => 0, 'ditahan' => 0, 'gagal_permanen' => 0,
        'alasan' => 'tanpa database', 'ringkas' => [],
    ]);
    cek('kode 500 (cron bisa menandai kegagalan)', $h['kode'] === 500, 'kode=' . $h['kode']);
    cek('jawaban tegas menyebut GAGAL', strpos($h['isi'], 'GAGAL dijalankan') !== false, $h['isi']);
    cek('sebabnya ikut di jawaban', strpos($h['isi'], '"alasan":"tanpa database"') !== false, $h['isi']);
    cek('jawaban 500 TIDAK memuat kunci', strpos($h['isi'], $KUNCI) === false);
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'kering' => '1'], 10, [], [
        'terkirim' => 0, 'gagal' => 0, 'ditahan' => 0, 'gagal_permanen' => 0,
        'alasan' => 'antrean kosong', 'ringkas' => [],
    ]);
    cek('antrean kosong tetap 200 (bukan kegagalan)', $h['kode'] === 200, 'kode=' . $h['kode']);

    echo "\n== 7. Termasuk di deploy: rute, kunci kosong, dan penjaga regresi ==\n";
    $routes = (string) file_get_contents(__DIR__ . '/../app/Config/Routes.php');
    cek("rute 'erp/rentalcron/outbox' -> RentalCron::outbox terdaftar",
        preg_match("/\\\$routes->get\(\s*'erp\/rentalcron\/outbox',\s*'RentalCron::outbox'/", $routes) === 1);
    cek('rute penguras TIDAK dibuka dengan filter checklogin (cron tidak punya sesi)',
        strpos($routes, "'erp/rentalcron/outbox'") !== false && preg_match("/erp\/rentalcron\/outbox'[^;]*checklogin/", $routes) === 0);

    $cfg = (string) file_get_contents(__DIR__ . '/../app/Config/OutboxCron.php');
    cek("bawaan Config\\OutboxCron->kunci KOSONG (pintu tertutup sampai .env diisi)",
        preg_match('/public\s+\$kunci\s*=\s*\'\'\s*;/', $cfg) === 1);
    cek('tidak ada kunci literal panjang di Config/OutboxCron.php',
        preg_match("/=\s*'[A-Za-z0-9._-]{20,}'\s*;/", $cfg) === 0);

    $ctrl = (string) file_get_contents(__DIR__ . '/../app/Controllers/Erp/RentalCron.php');

    // Penjaga regresi diuji terhadap KODE-nya saja (komentar & docblock dibuang).
    // Catatan di controller memang MENYEBUT `service('commands')` untuk
    // memperingatkan supaya tidak dipakai lagi — komentar itu tidak menjalankan
    // apa pun, jadi yang dicari adalah pemakaian di kode, bukan di catatan.
    $ctrlKode = '';
    foreach (token_get_all($ctrl) as $t) {
        if (is_array($t)) {
            if ($t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT) {
                continue;
            }
            $ctrlKode .= $t[1];
            continue;
        }
        $ctrlKode .= $t;
    }

    cek('perbandingan memakai hash_equals (waktu tetap)', strpos($ctrlKode, 'hash_equals($kunci, $diminta)') !== false);
    cek('kunci tidak pernah ditulis ke keluaran (tidak ada $kunci di teks jawaban)',
        preg_match('/teks\([^;]*\$kunci/s', $ctrlKode) === 0);
    cek('REGRESI: controller TIDAK memakai service(\'commands\') (memicu rewrite.php -> WordPress -> 500)',
        strpos($ctrlKode, "service('commands')") === false && strpos($ctrlKode, 'service("commands")') === false);
    cek('REGRESI: controller TIDAK menyentuh CodeIgniter\\CLI (tidak boot mesin CLI dari web)',
        strpos($ctrlKode, 'CodeIgniter\\CLI') === false);
    cek('controller memanggil inti penguras yang sama dengan perintahnya',
        strpos($ctrlKode, '\\App\\Commands\\WaOutboxDrain::kuras(') !== false);

    $perintah = (string) file_get_contents(__DIR__ . '/../app/Commands/WaOutboxDrain.php');
    cek('inti penguras ada sebagai kuras($limit, $kering, $laporan, $cetak) statis publik',
        preg_match('/public static function kuras\(\s*int \$limit\s*=\s*10,\s*bool \$kering\s*=\s*false,\s*bool \$laporan\s*=\s*false,\s*\?callable \$cetak/', $perintah) === 1);
    cek('perintah CLI masih ada dan meneruskan ke inti yang sama',
        strpos($perintah, 'protected $name        = \'wa:outbox\';') !== false && strpos($perintah, 'self::kuras(') !== false);

    echo "\nRingkasan: $lulus lulus, $gagal gagal\n";
    exit($gagal === 0 ? 0 : 1);
}
