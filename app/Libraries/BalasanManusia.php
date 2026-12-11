<?php

namespace App\Libraries;

/**
 * BalasanManusia — satu pintu supaya balasan bot WA ISKOM tidak terbaca sebagai bot.
 *
 * Kenapa ada
 * ----------
 * Permintaan Owner 15 Okt 2026 (kata-katanya): "jangan sampai kejadian orang penyewa
 * curiga klo balasan bukan manusia, tp bot, jadiin bot nya 100% natural seperti manusia".
 * Audit 15 Okt 2026 atas 651 balasan bot 7 hari terakhir menemukan penanda yang bisa
 * membuat pelanggan curiga:
 *   - satu pesan panjang dikirim sekaligus (median 138, p90 229, sampai 1.297 karakter)
 *     tanpa pemecahan gelembung, tanpa jeda tulis, tanpa indikator "sedang menulis";
 *   - 134 balasan memakai simbol markdown (mis. `*Laptop Core I3:*`), 26 memakai daftar
 *     bernomor/bullet panjang;
 *   - 79 balasan memakai kalimat template ("Mohon ditunggu…", "Kami akan segera…");
 *   - balasan identik kata-demi-kata dipakai 45x / 33x untuk pertanyaan berbeda;
 *   - 1 balasan membocorkan penanda internal `[STOP_BOT_EMOSI]` ke pelanggan.
 *
 * Yang TIDAK diubah kelas ini
 * --------------------------
 * Isi fakta (harga, syarat sewa, ongkir, alamat) dan alur pengalihan ke admin TIDAK
 * disentuh: kelas ini hanya merapikan bentuk dan irama pengiriman, serta menyaring
 * penanda yang tidak boleh terlihat pelanggan.
 *
 * Angka (ambang konkret, jangan diubah tanpa bukti baru)
 * -----------------------------------------------------
 *   MAKS_GELEMBUNG   = 3      satu balasan paling banyak 3 gelembung
 *   PANJANG_GELEMBUNG= 240    target maksimum karakter per gelembung
 *   JEDA_MIN_MS      = 1.500  jeda antar-gelembung paling cepat
 *   JEDA_MAKS_MS     = 4.000  jeda antar-gelembung paling lama
 *   JEDA_PER_KARAKTER= 12     ms per karakter (tempo menulis di HP)
 *   JEDA_MAKS_TOTAL  = 12.000 pelanggan tidak menunggu lebih dari ini
 *   JEDA_AWAL        = 900..1800 ms indikator menulis sebelum gelembung pertama
 *                                (hanya kalau balasannya lebih dari satu gelembung)
 *
 * Transport bisa disuntik (uji tanpa jaringan) lewat {@see setTransport()}.
 */
final class BalasanManusia
{
    /** Satu balasan paling banyak jadi 3 gelembung pendek. */
    public const MAKS_GELEMBUNG = 3;

    /** Target panjang satu gelembung (karakter, dihitung multibyte). */
    public const PANJANG_GELEMBUNG = 240;

    /** Jeda antar-gelembung: dasar + tempo per karakter, dijepit min/maks. */
    public const JEDA_DASAR_MS = 700;
    public const JEDA_PER_KARAKTER_MS = 12;
    public const JEDA_MIN_MS = 1500;
    public const JEDA_MAKS_MS = 4000;

    /** Batas total menunggu pelanggan (milidetik) sebelum gelembung berikutnya. */
    public const JEDA_MAKS_TOTAL_MS = 12000;

    /** Indikator "sedang menulis" sebelum gelembung pertama (ms, hanya bila >1 gelembung). */
    public const JEDA_AWAL_MIN_MS = 900;
    public const JEDA_AWAL_MAKS_MS = 1800;

    /**
     * Irama balas manusia (Owner 11 Des 2026).
     *
     * Data 30 hari: rata-rata balasan keluar 5 detik setelah pesan pelanggan dan 65%
     * di antaranya ≤5 detik — itu penanda bot paling jelas, jauh lebih mencolok
     * daripada pilihan kata. Jadi total waktu tunggu sebelum seluruh balasan
     * terkirim diacak 15–60 detik, lalu dibagi ke 1–3 gelembung.
     *
     * Pagar: bila koneksi HTTP tidak bisa ditutup lebih dulu (`tutupKoneksiHttp`),
     * tunggu dijepit ke JEDA_TARGET_MAKS_TANPA_TUTUP_MS supaya webhook tidak timeout.
     * Nomor uji `6200000000xxx` dikecualikan (uji regresi harus tetap cepat).
     */
    public const JEDA_TARGET_MIN_MS = 15000;
    public const JEDA_TARGET_MAKS_MS = 60000;
    public const JEDA_TARGET_MAKS_TANPA_TUTUP_MS = 20000;

    /** Batas emoji dalam satu gelembung (lebih dari ini dipangkas — tulisan manusia jarang penuh emoji). */
    public const MAKS_EMOJI = 3;

    /**
     * Penanda internal yang TIDAK BOLEH pernah terlihat pelanggan.
     * HANYA dibuang dalam bentuk bertanda kurung (`[LOKASI_TIDAK_TERBACA]`), supaya
     * kata biasa seperti "laptop"/"lokasi" tidak pernah ikut terhapus dari balasan.
     */
    public const PENANDA_INTERNAL = [
        'LOKASI_TIDAK_TERBACA', 'STOP_BOT_EMOSI', 'GAMBAR_DIKIRIM', 'KATALOG-GAMBAR',
        'KATALOG_GAMBAR', 'HUMAN_HANDOFF', 'ONGKOS_KIRIM', 'LAPTOP', 'WAKTU_SAAT_INI',
        'JADWAL_ANTAR', 'HARGA_SEWA', 'DAFTAR HARGA', 'Mengirim bukti transfer/foto',
        'Mengirim dokumen/bukti transfer', 'Mencoba menelpon', 'Lokasi',
    ];

    /** @var callable|null fn(string $phone, string $pesan, string $token, string $url): int (HTTP) */
    private static $transport = null;

    /** @var callable|null fn(string $phone, string $url, string $token, bool $on): void — indikator menulis */
    private static $presence = null;

    /** @var callable|null fn(int $ms): void — penidur (uji tanpa tunggu nyata) */
    private static $penidur = null;

    /** @var callable|null fn(string $phone, string $pesan, int $http, string $endpoint): int — antrean kirim ulang */
    private static $pengantre = null;

    /** Transport palsu (uji tanpa jaringan). */
    public static function setTransport(?callable $transport): void
    {
        self::$transport = $transport;
    }

    /** Pengirim indikator "sedang menulis" palsu (uji tanpa jaringan). */
    public static function setPresence(?callable $presence): void
    {
        self::$presence = $presence;
    }

    /** Penidur palsu supaya uji tidak benar-benar menunggu. */
    public static function setPenidur(?callable $penidur): void
    {
        self::$penidur = $penidur;
    }

    /** Pengantre palsu untuk balasan yang gagal. */
    public static function setPengantre(?callable $pengantre): void
    {
        self::$pengantre = $pengantre;
    }

    // ────────────────────────────────────────────────────────────────────────
    // 1. Penyaringan penanda non-manusia
    // ────────────────────────────────────────────────────────────────────────

    /**
     * Buang semua penanda yang membuat balasan terbaca "ini bot": penanda internal
     * ([LOKASI_TIDAK_TERBACA] dan sejenisnya), simbol markdown, nomor daftar, kalimat
     * template, sebutan bot/AI/asisten/sistem, dan jumlah bintang.
     */
    public static function rapikanTeks(string $teks): string
    {
        $t = str_replace(["\r\n", "\r"], "\n", $teks);

        // (a) Penanda internal — HANYA bentuk bertanda kurung yang dibuang.
        foreach (self::PENANDA_INTERNAL as $p) {
            $t = preg_replace('/\[\s*' . preg_quote($p, '/') . '\s*\]/iu', '', $t) ?? $t;
        }
        $t = preg_replace('/\[[A-Z0-9]{2,}[A-Z0-9_\-]*\]/u', '', $t) ?? $t; // [STOP_BOT_EMOSI], [ONGKOS_KIRIM]
        $t = preg_replace('/\[[A-Za-z]+_[A-Za-z_]+\]/u', '', $t) ?? $t;     // [Lokasi_Tidak_Terbaca]

        // (b) Simbol markdown — tidak pernah dipakai orang saat chat WA.
        $t = preg_replace('/\*\*(.+?)\*\*/su', '$1', $t) ?? $t;             // **tebal**
        $t = preg_replace('/___(.+?)___/su', '$1', $t) ?? $t;
        $t = preg_replace('/__(.+?)__/su', '$1', $t) ?? $t;                 // __miring__
        $t = preg_replace('/(?<![A-Za-z0-9])\*([^*\n]+?)\*(?![A-Za-z0-9])/su', '$1', $t) ?? $t; // *tebal*
        $t = preg_replace('/(?<![A-Za-z0-9_])_([^_\n]+?)_(?![A-Za-z0-9_])/su', '$1', $t) ?? $t; // _miring_
        $t = preg_replace('/^[ \t]*#{1,6}[ \t]*/mu', '', $t) ?? $t;         // # Judul
        $t = preg_replace('/`{1,3}/u', '', $t) ?? $t;                       // `kode`

        // (c) Daftar: buang penanda bullet dan nomor, sisakan isinya.
        $t = preg_replace('/^[ \t]*[-\x{2013}\x{2014}\x{2022}\x{25CF}\x{25AA}][ \t]+/mu', '', $t) ?? $t;
        $t = preg_replace('/^[ \t]*\d{1,2}[.)][ \t]+/mu', '', $t) ?? $t;

        // (d) Kalimat template -> kalimat yang lebih wajar diucapkan orang.
        //     Catatan: frasa pengalihan "kami sambungkan ke admin" SENGAJA TIDAK diubah
        //     karena alur handoff di BotWA.php mendeteksi frasa itu.
        $map = [
            '/\badmin kami akan segera\b/iu'        => 'nanti admin',
            '/\bmohon tunggu sebentar\b/iu'         => 'sebentar ya kak',
            '/\bmohon (di)?tunggu\b/iu'             => 'tunggu ya kak',
            '/\bmohon (maaf|di?maafkan)\b/iu'       => 'maaf',
            '/\bpesan (anda|kakak|kamu) telah kami terima\b/iu' => 'pesannya udah masuk ya kak',
            '/\bkami akan segera\b/iu'              => 'nanti kami',
            '/\bdengan senang hati\b/iu'            => 'siap',
            '/\bterima kasih atas pertanyaan( (anda|kakak))?\b/iu' => 'makasih ya',
            '/\bada yang bisa (saya|kami) bantu\b/iu' => 'ada yang mau ditanya lagi',
        ];
        foreach ($map as $pola => $ganti) {
            $t = preg_replace($pola, $ganti, $t) ?? $t;
        }

        // (e) Sebutan robot / sistem internal.
        $map2 = [
            '/\bfoxgeen( laptop rental)?\b/iu' => 'Istana Komputer',
            '/\bdi sistem kami\b/iu'   => 'di catatan kami',
            '/\bsistem kami\b/iu'      => 'layanan kami',
            '/\bsistem ini\b/iu'       => 'ini',
            '/\bbasis data\b/iu'       => 'catatan',
            '/\bdatabase\b/iu'         => 'catatan',
            '/\bcrm\b/iu'              => 'catatan',
            '/\bchatbot\b/iu'          => 'kami',
            '/\basisten virtual\b/iu'  => 'kami',
            '/\basisten ai\b/iu'       => 'kami',
            '/\basisten\b/iu'          => 'kami',
            '/\brobot\b/iu'            => 'kami',
            '/\bbot kami\b/iu'         => 'kami',
            '/\bbot\b/iu'              => 'kami',
            '/\b(AI|A\.I\.)\b/u'       => 'kami',
        ];
        foreach ($map2 as $pola => $ganti) {
            $t = preg_replace($pola, $ganti, $t) ?? $t;
        }
        $t = preg_replace('/\bkami kami\b/iu', 'kami', $t) ?? $t;
        $t = preg_replace('/\bkami akan kami\b/iu', 'kami akan', $t) ?? $t;

        // (f) Jumlah bintang / rating tidak pernah disebut ke pelanggan.
        $t = preg_replace('/\bulasan\s+bintang\s*\d*\b/iu', 'ulasan', $t) ?? $t;
        $t = preg_replace('/\b(bintang|lintang|rating)\s*\d*\b/iu', '', $t) ?? $t;

        // (g) Kerapian umum.
        $t = preg_replace('/[ \t]+/u', ' ', $t) ?? $t;
        $t = preg_replace('/[ \t]+$/mu', '', $t) ?? $t;
        $t = preg_replace('/\n{3,}/u', "\n\n", $t) ?? $t;
        $t = preg_replace('/[ \t]+([,.!?])/u', '$1', $t) ?? $t;
        $t = preg_replace('/([,.])\1{3,}/u', '$1', $t) ?? $t;
        $t = self::pangkasEmoji(trim($t));
        return $t;
    }

    /** Pangkas emoji berlebihan (manusia biasa pakai 0–3, bukan belasan). */
    private static function pangkasEmoji(string $t): string
    {
        $pola = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{2B00}-\x{2BFF}]/u';
        if (preg_match_all($pola, $t) <= self::MAKS_EMOJI) {
            return $t;
        }
        $n = 0;
        return preg_replace_callback($pola, static function ($m) use (&$n) {
            $n++;
            return $n <= self::MAKS_EMOJI ? $m[0] : '';
        }, $t) ?? $t;
    }

    /**
     * Gerbang terakhir: teks apa pun yang akan dikirim ke pelanggan diperiksa di sini.
     * Kembalian [] bila tidak ada yang boleh dikirim.
     */
    public static function bolehDikirim(string $teks): bool
    {
        $t = trim($teks);
        if ($t === '') {
            return false;
        }
        // Balasan yang isinya HANYA penanda internal (mis. "[LOKASI_TIDAK_TERBACA]") tidak dikirim.
        $tanpaPenanda = trim(self::rapikanTeks($t));
        if ($tanpaPenanda === '' && $t !== '') {
            return false;
        }
        return true;
    }

    // ────────────────────────────────────────────────────────────────────────
    // 2. Pemecahan gelembung
    // ────────────────────────────────────────────────────────────────────────

    /** Pecah teks jadi 1..MAKS_GELEMBUNG gelembung pendek pada batas kalimat/baris. */
    public static function pecahGelembung(string $teks, int $maks = self::MAKS_GELEMBUNG): array
    {
        $teks = trim($teks);
        if ($teks === '') {
            return [];
        }
        if (mb_strlen($teks) <= self::PANJANG_GELEMBUNG) {
            return [$teks];
        }

        $unit = self::unitKalimat($teks);
        $jml  = (int) ceil(mb_strlen($teks) / self::PANJANG_GELEMBUNG);
        $jml  = max(2, min($maks, $jml));
        $sasaran = (int) ceil(mb_strlen($teks) / $jml);

        $keluar = [];
        $buf = '';
        foreach ($unit as $u) {
            $u = trim($u);
            if ($u === '') {
                continue;
            }
            $gabung = $buf === '' ? $u : $buf . "\n" . $u;
            if ($buf !== '' && mb_strlen($gabung) > $sasaran && count($keluar) < $jml - 1) {
                $keluar[] = $buf;
                $buf = $u;
            } else {
                $buf = $gabung;
            }
        }
        if (trim($buf) !== '') {
            $keluar[] = trim($buf);
        }
        // Jangan pernah menyisakan gelembung kosong / lebih dari batas.
        $keluar = array_values(array_filter(array_map('trim', $keluar), static fn ($x) => $x !== ''));
        return $keluar === [] ? [$teks] : array_slice($keluar, 0, $maks);
    }

    /** Pecahan atomik: baris -> kalimat -> potongan kata (kalau satu kalimat kepanjangan). */
    private static function unitKalimat(string $teks): array
    {
        $unit = [];
        foreach (preg_split('/\n+/u', $teks) ?: [] as $baris) {
            $baris = trim($baris);
            if ($baris === '') {
                continue;
            }
            // Pisah pada akhir kalimat, tetapi pertahankan "Rp22.000" & "16.30" utuh
            // (titik yang tidak diikuti spasi tidak dianggap akhir kalimat).
            $bagian = preg_split('/(?<=[.!?])\s+/u', $baris) ?: [$baris];
            foreach ($bagian as $b) {
                $b = trim($b);
                if ($b === '') {
                    continue;
                }
                if (mb_strlen($b) <= self::PANJANG_GELEMBUNG * 2) {
                    $unit[] = $b;
                    continue;
                }
                foreach (preg_split('/\s+/u', $b) ?: [] as $kata) {
                    $unit[] = $kata;   // pemecah terakhir: per kata (dipadatkan lagi saat penggabungan)
                }
            }
        }
        return $unit;
    }

    // ────────────────────────────────────────────────────────────────────────
    // 3. Irama menulis manusia
    // ────────────────────────────────────────────────────────────────────────

    /**
     * Jeda (ms) sebelum sebuah gelembung dikirim, sebanding panjangnya.
     * Sedikit acak supaya dua balasan tidak pernah punya irama yang sama persis
     * (irama tetap = sidik jari mesin).
     */
    public static function jedaMs(string $gelembung, ?int $sisaAnggaranMs = null): int
    {
        $dasar = self::JEDA_DASAR_MS + self::JEDA_PER_KARAKTER_MS * mb_strlen($gelembung);
        $dasar = max(self::JEDA_MIN_MS, min(self::JEDA_MAKS_MS, $dasar));
        $jitter = (int) round($dasar * 0.15);
        $ms = $dasar + ($jitter > 0 ? random_int(-$jitter, $jitter) : 0);
        // Jepit SESUDAH jitter: batas 1,5–4 s yang dijanjikan harus benar-benar
        // berlaku (sebelum ini jitter menambah/mengurangi SETELAH penjepitan,
        // sehingga jeda bisa turun ~1,3 s atau naik ~4,6 s — di luar ambang).
        $ms = max(self::JEDA_MIN_MS, min(self::JEDA_MAKS_MS, $ms));
        if ($sisaAnggaranMs !== null) {
            $ms = min($ms, max(0, $sisaAnggaranMs));
        }
        return $ms;
    }

    /** Jeda sebelum gelembung PERTAMA (hanya bila balasan dipecah). */
    public static function jedaAwalMs(): int
    {
        return random_int(self::JEDA_AWAL_MIN_MS, self::JEDA_AWAL_MAKS_MS);
    }

    /** Penanda: koneksi HTTP sudah ditutup lebih dulu (webhook tidak menunggu). */
    private static $koneksiDitutup = false;

    /**
     * Tutup koneksi webhook lebih dulu supaya pelanggan/gateway tidak menunggu
     * selama jeda manusia (15–60 detik). Aman dipanggil berkali-kali; bila host
     * tidak menyediakan fungsinya, keadaan tetap "belum ditutup" dan pemanggil
     * menjepit lama tunggu (lihat {@see jedaTotalMs()}).
     */
    private static function tutupKoneksiHttp(): bool
    {
        if (self::$koneksiDitutup) return true;
        try {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
                self::$koneksiDitutup = true;
                return true;
            }
            if (function_exists('litespeed_finish_request')) {
                litespeed_finish_request();
                self::$koneksiDitutup = true;
                return true;
            }
        } catch (\Throwable $e) {
            // lanjut: tunggu akan dijepit oleh jedaTotalMs()
        }
        return self::$koneksiDitutup;
    }

    /**
     * Total waktu tunggu untuk satu balasan (ms): 15–60 detik, dijepit bila koneksi
     * webhook belum/tidak bisa ditutup. Nomor uji `6200000000xxx` tidak ditunda.
     */
    public static function jedaTotalMs(string $phone = ''): int
    {
        if (strpos($phone, '6200000000') === 0) return 1200;   // nomor uji regresi: tetap cepat
        $ms = random_int(self::JEDA_TARGET_MIN_MS, self::JEDA_TARGET_MAKS_MS);
        if (!self::$koneksiDitutup) {
            $ms = min($ms, self::JEDA_TARGET_MAKS_TANPA_TUTUP_MS);
        }
        return $ms;
    }

    /** Jitter ±15% dengan lantai 800 ms supaya irama tidak pernah persis sama. */
    public static function jedaAcak(int $ms): int
    {
        if ($ms <= 0) return 0;
        $j = (int) round($ms * 0.15);
        return max(800, $ms + random_int(-$j, $j));
    }

    private static function tidur(int $ms): void
    {
        if ($ms <= 0) {
            return;
        }
        if (self::$penidur) {
            (self::$penidur)($ms);
            return;
        }
        usleep($ms * 1000);
    }

    // ────────────────────────────────────────────────────────────────────────
    // 4. Variasi sapaan / penutup
    // ────────────────────────────────────────────────────────────────────────

    /** Beberapa cara menyapa — bukan satu kalimat template yang selalu sama. */
    public static function sapaan(): array
    {
        return ['Halo kak!', 'Hai kak!', 'Halo kak,', 'Siang kak!', 'Malam kak!', 'Halo,', 'Siap kak,'];
    }

    /** Beberapa cara menutup. */
    public static function penutup(): array
    {
        return [
            'Makasih ya kak 🙏',
            'Nanti aku kabari lagi ya kak.',
            'Kalau ada yang mau ditanya lagi, tinggal chat aja ya kak.',
            'Ditunggu kabarnya ya kak.',
            'Semoga cocok ya kak 🙏',
        ];
    }

    /** Pilih satu opsi secara acak (boleh diberi bibit supaya bisa diuji). */
    public static function pilih(array $opsi, ?string $bibit = null): string
    {
        if ($opsi === []) {
            return '';
        }
        $n = count($opsi);
        $i = $bibit === null
            ? random_int(0, $n - 1)
            : (int) (sprintf('%u', crc32($bibit)) % $n);
        return (string) $opsi[$i];
    }

    // ────────────────────────────────────────────────────────────────────────
    // 5. Pengiriman
    // ────────────────────────────────────────────────────────────────────────

    /**
     * Kirim satu balasan ke pelanggan dengan gaya manusia: dirapikan, dipecah jadi
     * 1–3 gelembung pendek, diberi jeda yang masuk akal, dan (bila jalur gateway
     * mendukung) didahului indikator "sedang menulis".
     *
     * Kembalian: ['http' => int, 'gelembung' => [...], 'jeda_ms' => [...], 'presence' => bool]
     * `http` = 200 bila MINIMAL SATU gelembung terkirim; hanya mengembalikan kode gagal
     * bila SEMUA gelembung gagal (supaya pemanggil lama yang membandingkan `=== 200`
     * tidak menganggap balasan hilang padahal pelanggan sudah menerimanya).
     */
    public static function kirim(string $phone, string $pesan, string $token, string $url): array
    {
        $bersih = self::rapikanTeks($pesan);
        if (trim($bersih) === '') {
            $bersih = trim($pesan) !== '' ? trim($pesan) : '';
        }
        if ($bersih === '') {
            return ['http' => 0, 'gelembung' => [], 'jeda_ms' => [], 'presence' => false];
        }

        $gelembung = self::pecahGelembung($bersih);
        if ($gelembung === []) {
            return ['http' => 0, 'gelembung' => [], 'jeda_ms' => [], 'presence' => false];
        }

        $lebihSatu = count($gelembung) > 1;
        // Irama manusia (Owner 11 Des 2026): total tunggu 15–60 detik dibagi ke gelembung.
        // Koneksi webhook ditutup lebih dulu supaya gateway tidak menunggu selama itu;
        // bila host tidak menyediakan fungsinya, jedaTotalMs() otomatis menjepit ≤20 detik.
        self::tutupKoneksiHttp();
        $anggaran  = self::jedaTotalMs($phone);
        $bagi      = intdiv($anggaran, max(1, count($gelembung)));
        $ada200    = false;
        $httpTerakhir = 0;
        $presenceAda = false;
        $jedaPakai = [];

        foreach ($gelembung as $i => $bagian) {
            if ($i === 0) {
                // Indikator "sedang menulis" SELALU dipancarkan — bukan hanya saat
                // balasan dipecah. Pelanggan harus melihat "sedang menulis…" lebih
                // dulu sebelum pesan tiba, termasuk untuk balasan pendek satu
                // gelembung (audit 15 Okt 2026: indikator menulis tidak pernah ada).
                if (self::presence($phone, $url, $token, true)) {
                    $presenceAda = true;
                }
                // Gelembung pertama membawa porsi tunggu paling besar: pelanggan melihat
                // indikator "sedang menulis" lebih dulu sebelum pesan pertama tiba.
                $jeda = self::jedaAcak((int) round($bagi * 1.1));
                $jeda = min($jeda, max(0, $anggaran));
                $anggaran -= $jeda;
                self::tidur($jeda);
                self::presence($phone, $url, $token, false);
                $jedaPakai[] = $jeda;
            } else {
                $jeda = min(self::jedaAcak($bagi), max(0, $anggaran));
                $anggaran -= $jeda;
                if (self::presence($phone, $url, $token, true)) {
                    $presenceAda = true;
                }
                self::tidur($jeda);
                self::presence($phone, $url, $token, false);
                $jedaPakai[] = $jeda;
            }

            $http = self::kirimSatu($phone, $bagian, $token, $url);
            $httpTerakhir = $http;
            if ($http === 200) {
                $ada200 = true;
                continue;
            }
            // Gelembung yang gagal tidak hilang: masuk antrean kirim ulang
            // (ci_wa_outbox) supaya pelanggan tetap menerima bagian itu.
            if (self::$pengantre) {
                (self::$pengantre)($phone, $bagian, $http, '/api/send-message');
            }
        }

        return [
            'http'      => $ada200 ? 200 : $httpTerakhir,
            'gelembung' => $gelembung,
            'jeda_ms'   => $jedaPakai,
            'presence'  => $presenceAda,
        ];
    }

    /** Satu gelembung: satu POST /api/send-message, 2 percobaan, batas 12 detik. */
    private static function kirimSatu(string $phone, string $pesan, string $token, string $url): int
    {
        if (self::$transport) {
            return (int) (self::$transport)($phone, $pesan, $token, $url);
        }
        $payload = http_build_query(['phone' => $phone, 'message' => $pesan]);
        $http = 0;
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $ch = curl_init(rtrim($url, '/') . '/api/send-message');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_HTTPHEADER => [
                    'Authorization: ' . $token,
                    'Content-Type: application/x-www-form-urlencoded',
                ],
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
            ]);
            $raw  = curl_exec($ch);
            $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (function_exists('logIt')) {
                \logIt("SEND MANUSIA gelembung ke $phone HTTP=$http response=" . substr((string) $raw, 0, 200));
            }
            if ($http === 200) {
                break;
            }
            if ($attempt < 2) {
                usleep(1000000);
            }
        }
        return $http;
    }

    /**
     * Indikator "sedang menulis" lewat jembatan (/api/typing). Best-effort:
     * jembatan lama belum punya rute ini (menjawab 404) dan itu BUKAN kegagalan
     * — balasan tetap dikirim tanpa indikator.
     */
    private static function presence(string $phone, string $url, string $token, bool $on): bool
    {
        if (self::$presence) {
            return (bool) (self::$presence)($phone, $url, $token, $on);
        }
        try {
            $ch = curl_init(rtrim($url, '/') . '/api/typing');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_HTTPHEADER => [
                    'Authorization: ' . $token,
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'phone' => $phone,
                    'on'    => $on,
                ]),
                CURLOPT_TIMEOUT => 2,   // jangan pernah memperlambat balasan karena indikator
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
            ]);
            curl_exec($ch);
            $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return $http === 200 || $http === 201;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
