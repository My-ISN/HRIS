<?php

/**
 * Uji pemicu HTTP penguras antrean WA (`erp/rentalcron/outbox`).
 *
 * Yang diuji adalah KODE NYATA `app/Controllers/Erp/RentalCron.php::outbox()` —
 * berkas itu di-`require` apa adanya. Hanya kerangka CodeIgniter yang diganti
 * tiruan (BaseController, Config\OutboxCron, WaOutbox, WaOutboxDrain), jadi tidak
 * ada basis data, tidak ada jaringan, dan TIDAK ADA WhatsApp yang dikirim.
 *
 * Sebab uji ini ada: rute ini MENYEBABKAN kiriman WhatsApp nyata ke pelanggan.
 * Yang paling penting dibuktikan bukan "bisa jalan", tetapi:
 *   - tanpa kunci di server, rute TIDAK menjalankan apa pun (503);
 *   - kunci salah tidak menjalankan apa pun (403);
 *   - perintah `wa:outbox` hanya dijalankan dengan `--limit=<n>` yang benar;
 *   - kunci TIDAK PERNAH muncul di jawaban (tidak bocor ke log cron);
 *   - rutenya benar-benar terdaftar di app/Config/Routes.php dan bawaan kunci di
 *     app/Config/OutboxCron.php memang KOSONG (pintu tertutup sampai diisi).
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
    class WaOutboxDrain
    {
        public static $panggilan = [];
        public function run(array $params)
        {
            self::$panggilan[] = $params;
            // Tiruan keluaran perintah nyata (yang dicetak ke php://output).
            echo "Antrean tindak lanjut (ci_wa_outbox): {\"pending\":2}\n";
            echo "Jalur kirim: http://jembatan-contoh.local (token: ada)\n";
            echo "Selesai: terkirim=0 gagal=0 ditahan=0 gagal_permanen=0\n";
            echo "Sisa antrean: {\"pending\":2}\n";
        }
    }
}

namespace {
    require_once __DIR__ . '/../app/Controllers/Erp/RentalCron.php';

    use App\Commands\WaOutboxDrain;
    use App\Libraries\WaOutbox;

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

    /** Jalankan RentalCron::outbox() dengan kunci server & query tertentu. */
    function panggil(string $kunciServer, array $get, int $limitServer = 10, array $ringkasan = []): array
    {
        $GLOBALS['_uji_kunci']  = $kunciServer;
        $GLOBALS['_uji_limit']  = $limitServer;
        WaOutbox::$ringkasan    = $ringkasan;
        WaOutboxDrain::$panggilan = [];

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
            'kode'     => $res->kode,
            'tipe'     => $res->tipe,
            'isi'      => $res->isi,
            'panggilan' => WaOutboxDrain::$panggilan,
        ];
    }

    $KUNCI = 'kunci-uji-1234567890abcdef';

    echo "== 1. Kunci belum dipasang di server -> pintu TERTUTUP (503), tidak jalan ==\n";
    $h = panggil('', ['cron' => '1', 'k' => $KUNCI]);
    cek('jawaban 503', $h['kode'] === 503, 'kode=' . $h['kode']);
    cek('perintah wa:outbox TIDAK dijalankan', $h['panggilan'] === [], json_encode($h['panggilan']));
    cek('jawaban menjelaskan kunci kosong di server', stripos($h['isi'], 'kunci kosong') !== false, $h['isi']);
    cek('jawaban TIDAK memuat kunci', strpos($h['isi'], $KUNCI) === false);

    echo "\n== 2. Kunci terpasang tapi tidak dikirim / salah -> 403, tidak jalan ==\n";
    $h = panggil($KUNCI, ['cron' => '1']);
    cek('tanpa ?k= -> 403', $h['kode'] === 403, 'kode=' . $h['kode']);
    cek('perintah tidak dijalankan', $h['panggilan'] === []);

    $h = panggil($KUNCI, ['cron' => '1', 'k' => 'kunci-uji-1234567890abcdeX']);
    cek('kunci beda 1 huruf -> 403', $h['kode'] === 403, 'kode=' . $h['kode']);
    cek('perintah tidak dijalankan', $h['panggilan'] === []);

    $h = panggil($KUNCI, ['cron' => '1', 'k' => '']);
    cek('?k= kosong -> 403', $h['kode'] === 403, 'kode=' . $h['kode']);
    cek('jawaban 403 TIDAK memuat kunci', strpos($h['isi'], $KUNCI) === false, $h['isi']);

    $h = panggil($KUNCI, ['cron' => '1', 'k' => substr($KUNCI, 0, 10)]);
    cek('kunci terpotong -> 403 (tidak ada jalan pintas awalan)', $h['kode'] === 403, 'kode=' . $h['kode']);

    echo "\n== 3. Kunci benar -> perintah NYATA dengan --limit=10 (bawaan), ringkasan diteruskan ==\n";
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI], 10, ['pending' => 2]);
    cek('jawaban 200', $h['kode'] === 200, 'kode=' . $h['kode']);
    cek('perintah dijalankan TEPAT SEKALI', count($h['panggilan']) === 1, json_encode($h['panggilan']));
    cek('parameter = --limit=10', $h['panggilan'] === [['--limit=10']], json_encode($h['panggilan']));
    cek('jawaban teks biasa (bukan HTML)', stripos($h['tipe'], 'text/plain') === 0, $h['tipe']);
    cek('ringkasan jumlah dikirim/gagal ada', strpos($h['isi'], 'terkirim=0 gagal=0') !== false, $h['isi']);
    cek('sisa antrean ikut dilaporkan', strpos($h['isi'], 'Sisa antrean') !== false, $h['isi']);
    cek('keadaan antrean SEBELUM dijalankan ikut dilaporkan', strpos($h['isi'], 'Antrean sebelum: {"pending":2}') !== false, $h['isi']);
    cek('jawaban 200 TIDAK memuat kunci', strpos($h['isi'], $KUNCI) === false);

    echo "\n== 4. Mode laporan/dry-run: tidak mengirim apa pun ==\n";
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'kering' => '1']);
    cek('kering=1 -> --dry-run', $h['panggilan'] === [['--limit=10', '--dry-run']], json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'laporan' => '1']);
    cek('laporan=1 -> --laporan', $h['panggilan'] === [['--limit=10', '--laporan']], json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'kering' => '0']);
    cek('kering=0 tidak menambah --dry-run', $h['panggilan'] === [['--limit=10']], json_encode($h['panggilan']));

    echo "\n== 5. Batas limit dipegang (tidak bisa memborong antrean) ==\n";
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'limit' => '7']);
    cek('limit=7 dihormati', $h['panggilan'] === [['--limit=7']], json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'limit' => '9999']);
    cek('limit=9999 dibatasi ke 10 (bawaan)', $h['panggilan'] === [['--limit=10']], json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'limit' => '0']);
    cek('limit=0 jatuh ke bawaan 10', $h['panggilan'] === [['--limit=10']], json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI, 'limit' => '-5']);
    cek('limit negatif jatuh ke bawaan 10', $h['panggilan'] === [['--limit=10']], json_encode($h['panggilan']));
    $h = panggil($KUNCI, ['cron' => '1', 'k' => $KUNCI], 25);
    cek('bawaan setelan server (25) dipakai kalau limit tidak diminta', $h['panggilan'] === [['--limit=25']], json_encode($h['panggilan']));

    echo "\n== 6. Termasuk di deploy: rute terdaftar & bawaan kunci KOSONG ==\n";
    $routes = (string) file_get_contents(__DIR__ . '/../app/Config/Routes.php');
    cek("rute 'erp/rentalcron/outbox' -> RentalCron::outbox terdaftar",
        preg_match("/\\\$routes->get\(\s*'erp\/rentalcron\/outbox',\s*'RentalCron::outbox'/", $routes) === 1);
    cek('rute penguras TIDAK dibuka dengan filter checklogin (cron tidak punya sesi)',
        strpos($routes, "'erp/rentalcron/outbox'") !== false && preg_match("/erp\/rentalcron\/outbox'[^;]*checklogin/", $routes) === 0);

    $cfg = (string) file_get_contents(__DIR__ . '/../app/Config/OutboxCron.php');
    cek("bawaan Config\\OutboxCron->kunci KOSONG (pintu tertutup sampai .env diisi)",
        preg_match('/public\s+\$kunci\s*=\s*\'\'\s*;/', $cfg) === 1);
    cek('tidak ada kunci literal yang panjang di Config/OutboxCron.php (tidak ada rahasia di kode)',
        preg_match("/=\s*'[A-Za-z0-9._-]{20,}'\s*;/", $cfg) === 0);
    $ctrl = (string) file_get_contents(__DIR__ . '/../app/Controllers/Erp/RentalCron.php');
    cek('perbandingan memakai hash_equals (waktu tetap)', strpos($ctrl, 'hash_equals($kunci, $diminta)') !== false);
    cek('kunci tidak pernah ditulis ke keluaran (tidak ada interpolasi $kunci di teks jawaban)',
        preg_match('/teks\([^;]*\$kunci/s', $ctrl) === 0);

    echo "\nRingkasan: $lulus lulus, $gagal gagal\n";
    exit($gagal === 0 ? 0 : 1);
}
