<?php

namespace App\Libraries;

use PDO;
use Throwable;

/**
 * Antrean "ada pesan yang harus dibalas" untuk PENGANTARAN / jadwal antar.
 *
 * Latar belakang (kejadian nyata 15 Okt 2026): pelanggan 6289654561849 meminta
 * laptopnya diantar jam 08.30 besok, bot menjawab "nanti admin kami yang bantu
 * hubungi", percakapan ditandai handoff di `bot_paused_phones` — tetapi TIDAK
 * ADA satu pun admin yang benar-benar diberi tahu, karena notifikasi WA ke admin
 * sengaja dimatikan (`$KABARI_ADMIN_SAAT_HANDOFF = false`). Pelanggan lalu
 * mengeluh "Adminnya belum telpon saya".
 *
 * Perintah Owner 15 Okt 2026:
 *   1. semua pesan soal pengantaran/jadwal antar/jemput/alamat/jam kedatangan
 *      WAJIB dialihkan ke admin — bot tidak boleh menjanjikan atau mengarang
 *      jadwal;
 *   2. notifikasinya masuk ke APLIKASI staff (antrean yang bisa dibaca & ditandai
 *      sudah dibalas), bukan lagi lewat WA pribadi admin;
 *   3. hanya staff yang punya akses menu **Rent Plan** yang menerimanya.
 *
 * Pustaka ini isinya tiga hal, supaya BotWA.php (webhook) dan endpoint aplikasi
 * memakai aturan yang sama persis:
 *   - pengenalan pesan pengantaran (murni teks, bisa diuji tanpa basis data);
 *   - tabel antrean `bot_handoff_antrean` + operasi catat/daftar/tandai;
 *   - penyaring hak akses menu Rent Plan (dibaca dari `ci_staff_roles`).
 *
 * Petunjuk pemakaian + uji nyata: docs/bot-handoff-antrean.md.
 */
class BotHandoffAntrean
{
    /** Jenis antrean. */
    public const JENIS_PENGANTARAN = 'pengantaran';
    public const JENIS_MINTA_ADMIN = 'minta_admin';

    /** Status antrean. */
    public const STATUS_BELUM = 'belum';
    public const STATUS_SUDAH = 'sudah';

    /**
     * Token hak akses menu "Rent Plan" seperti yang BENAR-BENAR tersimpan di
     * `ci_staff_roles.role_resources` (dipisah koma):
     *   - `rent_plan`               → menu web "Laptop Rental > Rent Plan"
     *                                 (app/Views/erp/staff_roles/categories/staff_apps.php:155)
     *   - `mobile_rent_plan_enable` → menu Rent Plan di APLIKASI staff
     *                                 (android-iskom: lib/dashboard/staff/widgets/menu_registry.dart:60,
     *                                  lib/widgets/side_drawer.dart:231)
     * Keduanya diperlakukan sebagai "punya akses menu Rent Plan", karena satu
     * adalah wujud web dan satu wujud aplikasi dari menu yang sama.
     */
    public const TOKEN_RENT_PLAN = ['rent_plan', 'mobile_rent_plan_enable'];

    /**
     * Pola ucapan pelanggan yang WAJIB dialihkan ke admin.
     * Label dipakai untuk memberi tahu admin apa yang diminta pelanggan.
     */
    private const POLA_PENGANTARAN = [
        // "bisa diantar besok pagi?", "kapan antar?", "minta dijemput ya"
        'antar/jemput' => '/\b(?:antar|diantar|mengantar|antarkan|antarannya|anterin|anter|jemput|dijemput|menjemput|jemputan)\b/u',

        // "kapan dikirim?", "jadwal pengantaran kapan?", "tanggal kirimnya kapan?"
        'jadwal pengantaran' => '/\b(?:kapan|tanggal|tgl|jadwal|hari\s+apa|jam\s+berapa|jam\s+brp|pukul\s+berapa)\b[^.?!\n]{0,40}\b(?:antar|diantar|mengantar|antarkan|anterin|jemput|dijemput|menjemput|kirim|dikirim|pengantaran|pengiriman|sampai|tiba|datang)\b/u',

        // "kirim ke alamat ini ya", "pengantaran ke sekolah", "dikirim ke kantor"
        'tujuan pengantaran' => '/\b(?:pengantaran|pengiriman|kirim|dikirim|antar|diantar)\s+ke\s+(?:rumah|kantor|sekolah|kost|kos|apartemen|gedung|ruko|kampus|klinik|alamat|tempat|lokasi)\b/u',

        // topik pengantaran itu sendiri: "pengantaran bisa sore?", "pengiriman jalur mana?"
        'topik pengantaran' => '/\b(?:pengantaran|pengiriman|antar\s+jemput)\b/u',

        // "paling lambat jam 8 pagi", "harus sudah sampai di kantor"
        'batas waktu kedatangan' => '/\b(?:harus|udah|sudah|paling\s+lambat|paling\s+telat|maksimal|minimal)\b[^.?!\n]{0,30}\b(?:jam|pukul|sekolah|kantor|kost|kos|sampai|tiba|datang|diantar|dikirim|antar)\b/u',

        // "jam 9 pagi harus sudah di sekolah", "anak saya harus sudah di sekolah jam 9"
        'jam kedatangan' => '/\b(?:jam|pukul)\s*\d{1,2}(?:\s*[.:]\s*\d{2})?\b/u',

        // "alamat saya di Jl Melati No. 10", "alamat kirimnya di Bekasi"
        'alamat pelanggan' => '/\balamat\s*(?:saya|aku|ku|kita|kami|rumah|kantor|kost|kos|sekolah|kirim|pengiriman|pengantaran|antar)\b/u',
        'alamat tujuan' => '/\balamat(?:nya|ku|saya)?\s*(?:di|ke)\b/u',
    ];

    /**
     * Pola yang membuat pesan TIDAK dianggap soal pengantaran.
     * Dua kelompok: penanda sistem (lokasi/grup) dan pertanyaan alamat TOKO kita
     * (itu topik alamat/lokasi biasa yang sudah punya jalur sendiri).
     */
    private const POLA_DIKECUALIKAN = [
        '/^\s*\[dari\s/u',                      // pesan grup "[dari <nama>] ..."
        '/^\s*\[lokasi\]/u',                    // penanda share-location
        '/\b(?:share|bagikan|kirim|titik)\s*(?:lokasi|location)\b/u',
        '/\balamat\s*(?:nya\s*)?(?:toko|kantor\s+(?:kita|kami|kalian|istana)|istana\s*komputer|cabang|kalian|kamu|bos)\b/u',
        '/\b(?:toko|kantor)\s+(?:istana\s*komputer|kita|kalian)\s*(?:di|dimana|di\s*mana)/u',
    ];

    /** Nama tabel antrean. */
    public static function tabel(): string
    {
        return 'bot_handoff_antrean';
    }

    /**
     * Buat tabel antrean bila belum ada. Aman dijalankan berkali-kali dan
     * dipanggil dari webhook maupun endpoint aplikasi (hosting sering belum
     * punya tabel baru saat kode naik lebih dulu).
     */
    public static function ensureSchema(PDO $pdo): void
    {
        $sqlite = self::isSqlite($pdo);
        $id     = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
        // Penutup CREATE TABLE: SQLite tidak mengenal ENGINE/CHARSET, dan
        // MySQL/MariaDB tidak punya CREATE INDEX IF NOT EXISTS — jadi indeks
        // statusnya dibuat sekalian di dalam tabel untuk MySQL.
        $penutup = $sqlite
            ? ')'
            : ",\n            KEY idx_handoff_status (status, phone)\n        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        $pdo->exec("CREATE TABLE IF NOT EXISTS " . self::tabel() . " (
            id $id,
            phone VARCHAR(30) NOT NULL,
            nama VARCHAR(180) DEFAULT NULL,
            jenis VARCHAR(40) NOT NULL DEFAULT 'pengantaran',
            kutipan TEXT DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'belum',
            ditangani_oleh INT DEFAULT NULL,
            ditangani_pada DATETIME DEFAULT NULL,
            catatan_penanganan VARCHAR(255) DEFAULT NULL,
            created_at DATETIME DEFAULT NULL,
            updated_at DATETIME DEFAULT NULL
        $penutup");

        if ($sqlite) {
            // MySQL/MariaDB tidak punya CREATE INDEX IF NOT EXISTS, indeksnya
            // sudah dibuat di dalam CREATE TABLE di atas.
            try {
                $pdo->exec("CREATE INDEX IF NOT EXISTS idx_handoff_status ON " . self::tabel() . " (status, phone)");
            } catch (Throwable $e) {
                // indeks sudah ada — bukan alasan menghentikan bot
            }
        }
    }

    /** Samakan bentuk teks sebelum dicocokkan (huruf kecil + jarak rapi). */
    public static function normalisasi(string $text): string
    {
        $t = mb_strtolower(trim($text), 'UTF-8');
        $t = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $t) ?? $t;
        $t = preg_replace('/\s+/u', ' ', $t) ?? $t;

        return trim($t);
    }

    /**
     * Apakah pesan pelanggan menyangkut pengantaran / jadwal antar / alamat
     * kirim / jam kedatangan? Pesan seperti ini TIDAK boleh dijawab bot sendiri
     * — jadwal harus dikonfirmasi manusia (admin).
     */
    public static function pesanSoalPengantaran(string $text): bool
    {
        return self::alasanPengantaran($text) !== null;
    }

    /** Label alasan pertama yang cocok, atau null bila bukan soal pengantaran. */
    public static function alasanPengantaran(string $text): ?string
    {
        $t = self::normalisasi($text);
        if ($t === '') {
            return null;
        }

        // Penawaran/nego harga BUKAN pengantaran (SOP: harga pas/nett, tidak bisa dinego)
        if (self::isNego($t)) {
            return null;
        }

        foreach (self::POLA_DIKECUALIKAN as $pola) {
            if (preg_match($pola, $t)) {
                return null;
            }
        }

        foreach (self::POLA_PENGANTARAN as $label => $pola) {
            if (preg_match($pola, $t)) {
                return $label;
            }
        }

        return null;
    }

    /**
     * Pola NIAT JADWAL — bagian dari POLA_PENGANTARAN yang menanyakan atau
     * menentukan KAPAN unit diantar (bukan sekadar menyebut alamat).
     *
     * Dipakai oleh GERBANG DINI di BotWA.php (lihat alasanJadwalPengantaran()):
     * gerbang dini itu diletakkan SEBELUM blok alamat/geocode, jadi ia harus
     * sempit — kalau terlalu luas, pesan ALAMAT MURNI (tanpa niat jadwal) akan
     * tercuri dari jalur ongkir lama yang sudah benar.
     */
    private const POLA_JADWAL = [
        // "bisa diantar besok pagi?", "kapan antar?", "minta dijemput ya"
        'antar/jemput' => '/\b(?:antar|diantar|mengantar|antarkan|antarannya|anterin|anter|jemput|dijemput|menjemput|jemputan)\b/u',

        // "kapan dikirim?", "jadwal pengantaran kapan?", "tanggal kirimnya kapan?"
        'jadwal pengantaran' => '/\b(?:kapan|tanggal|tgl|jadwal|hari\s+apa|jam\s+berapa|jam\s+brp|pukul\s+berapa)\b[^.?!\n]{0,40}\b(?:antar|diantar|mengantar|antarkan|anterin|jemput|dijemput|menjemput|kirim|dikirim|pengantaran|pengiriman|sampai|tiba|datang)\b/u',

        // "paling lambat jam 8 pagi", "harus sudah sampai di kantor"
        'batas waktu kedatangan' => '/\b(?:harus|udah|sudah|paling\s+lambat|paling\s+telat|maksimal|minimal)\b[^.?!\n]{0,30}\b(?:jam|pukul|sekolah|kantor|kost|kos|sampai|tiba|datang|diantar|dikirim|antar)\b/u',

        // "jam 9 pagi harus sudah di sekolah", "anak saya harus sudah di sekolah jam 9"
        'jam kedatangan' => '/\b(?:jam|pukul)\s*\d{1,2}(?:\s*[.:]\s*\d{2})?\b/u',
    ];

    /**
     * Niat MEMINTA UNIT DIAMBIL / DIJEMPUT SETELAH SEWA SELESAI.
     *
     * Pesan seperti ini sudah punya jalurnya sendiri di BotWA.php
     * ("Handle jika sewa selesai & minta diambil/dijemput", blok RETRIEVAL lama)
     * yang menjawab "kami info ke kurir dulu". Gerbang dini pengantaran TIDAK
     * boleh mencurinya — inilah pengecualiannya.
     */
    private static function niatAmbilSetelahSewa(string $t): bool
    {
        // Sama seperti blok retrieval lama: "ambil sendiri"/"ambil langsung"
        // justru BUKAN permintaan jemput (itu jalan keluar yang kita tawarkan).
        if (strpos($t, 'ambil sendiri') !== false || strpos($t, 'ambil langsung') !== false) {
            return false;
        }

        $adaAmbilUnit = (bool) preg_match('/\b(?:ambil|dambil|diambil|mengambil|jemput|dijemput|menjemput|kembalikan|mengembalikan|pengembalian)\b/u', $t)
            && (bool) preg_match('/\b(?:laptop|unit|barang|sewa|rental)\b/u', $t);

        if ($adaAmbilUnit) {
            return true;
        }

        return (bool) preg_match('/\b(?:selesai\s+sewa|selesai\s+rental|minta\s+diambil|minta\s+dijemput|mau\s+diambil|mau\s+dijemput|tolong\s+diambil|tolong\s+dijemput)\b/u', $t);
    }

    /**
     * NIAT JADWAL PENGANTARAN — versi sempit dari alasanPengantaran().
     *
     * Dipakai GERBANG DINI di BotWA.php yang dipasang SEBELUM blok alamat/geocode.
     * Celah yang ditutup: pesan yang MENGGABUNGKAN alamat lengkap + niat jadwal
     * (mis. "kapan antar ke alamat saya? alamat saya di Jl Melati Raya No. 10")
     * dulu direbut blok geocode ("Kami deteksi lokasi kakak di sekitar…") sehingga
     * baru dialihkan ke admin pada pesan BERIKUTNYA.
     *
     * @return string|null label niat jadwal, atau null bila (a) bukan soal
     *                     pengantaran, (b) alamat/lokasi toko kita, atau
     *                     (c) niat ambil/jemput setelah sewa selesai.
     */
    public static function alasanJadwalPengantaran(string $text): ?string
    {
        $t = self::normalisasi($text);
        if ($t === '') {
            return null;
        }

        // Penawaran/nego harga BUKAN niat jadwal (SOP: harga pas/nett, tidak bisa dinego)
        if (self::isNego($t)) {
            return null;
        }

        foreach (self::POLA_DIKECUALIKAN as $pola) {
            if (preg_match($pola, $t)) {
                return null;
            }
        }

        if (self::niatAmbilSetelahSewa($t)) {
            return null;
        }

        foreach (self::POLA_JADWAL as $label => $pola) {
            if (preg_match($pola, $t)) {
                return $label;
            }
        }

        return null;
    }

    /**
     * Balasan bot untuk pesan pengantaran: singkat, dan TIDAK menyebut jadwal
     * apa pun — jadwal dikonfirmasi admin. Dipakai webhook BotWA sekaligus
     * dipakai uji (tools/uji-antre-pengantaran-nyata.php) supaya kata-katanya
     * satu sumber, tidak ditulis dua kali.
     */
    public static function balasanPengantaran(): string
    {
        return "Baik kak 🙏 Untuk pengantaran & jadwal antar, admin kami yang akan konfirmasi jadwalnya ke kakak ya.\n\n"
             . "Pesan kakak sudah saya teruskan ke admin (beserta nomor kakak) supaya segera dihubungi. "
             . "Terima kasih sudah sabar menunggu 🙏";
    }

    /**
     * Deteksi apakah pesan pelanggan berisi negosiasi harga / tawar-menawar
     * sewa, ongkir, atau paket.
     *
     * SOP Istana Komputer (Owner 24 Okt 2026):
     * Semua tarif sewa, ongkos kirim, dan deposit berstatus NETT/PAS dan
     * TIDAK BISA DITAWAR/DINEGO APAPUN. Pesan nego WAJIB ditolak langsung
     * dengan ramah ("tidak bisa") dan TIDAK boleh dialihkan ke antrean admin
     * pengantaran.
     */
    public static function isNego(string $text): bool
    {
        $t = self::normalisasi($text);
        if ($t === '') {
            return false;
        }

        // 1. Kata kunci tawar-menawar eksplisit
        if (preg_match('/\b(?:nego|tawar|ditawar|menawar)\b/u', $t)) {
            return true;
        }

        // 2. Frasa harga pas / harga nett / minta potongan
        if (preg_match('/\b(?:harga\s+pas(?:nya)?|harga\s+net{1,2}(?:nya)?|net{1,2}nya\s+berapa|harga\s+mentok)\b/u', $t)) {
            return true;
        }
        if (preg_match('/\b(?:bisa|boleh|minta|bisa\s+minta|ada)\s+(?:kurang|potongan(?:\s+harga)?|diskon\s+tambahan|free\s+ongkir|gratis\s+ongkir|gratis\s+antar|free\s+antar)\b/u', $t)) {
            return true;
        }
        if (preg_match('/\b(?:kurang|kurangin|potong|potongin)\s+(?:dikit|sedikit|dong|lagi|bisa)\b/u', $t)) {
            return true;
        }

        // 3. Permintaan gratis/potong ongkir atau antar-jemput
        if (preg_match('/\b(?:ongkir|ongkos\s+kirim|antar\s*jemput)\s*(?:nya)?\s*(?:bisa|boleh)?\s*(?:gratis|free|kurang|nego|ditawar)\b/u', $t)) {
            return true;
        }

        // 4. Tawar nominal harga sewa/paket (misal: "ga bs ka 100rb", "bisa 100rb", "100rb dapet", "100rb boleh")
        if (preg_match('/\b(?:ga\s+b(?:isa|s)|gak\s+b(?:isa|s)|nggak\s+b(?:isa|s)|bisa|boleh)\s+(?:ka|kak|kaka|gan|mas|bang|om|ya)?\s*\d{1,4}\s*(?:rb|ribu|k)\b/u', $t)) {
            return true;
        }
        if (preg_match('/\b\d{1,4}\s*(?:rb|ribu|k)\b[^\n.!?]{0,35}\b(?:dapet|dapat|boleh|bisa|udah|termasuk|include|sama)\b/u', $t)) {
            return true;
        }

        return false;
    }

    /**
     * Balasan standar penolakan nego sesuai SOP resmi: harga pas/nett, tidak bisa dinego.
     */
    public static function balasanTolakNego(): string
    {
        return "Mohon maaf kak, untuk harga sewa dan ongkir di Istana Komputer sudah harga nett/pas dan tidak bisa dinego ya kak 🙏 Semua tarif sudah sesuai dengan ketentuan resmi kami.";
    }

    /**
     * Catat pesan yang butuh dibalas admin.
     *
     * Satu nomor hanya punya SATU baris terbuka (status 'belum') per jenis:
     * pesan pengantaran berikutnya dari nomor yang sama memperbarui baris itu
     * (kutipan + jam), bukan menumpuk notifikasi. Kalau baris sebelumnya sudah
     * ditandai "sudah dibalas", pesan baru membuat baris BARU — supaya
     * notifikasi lama yang sudah selesai tidak tersembunyikan.
     *
     * @return int id baris antrean (0 bila gagal — pemanggil tidak boleh mati).
     */
    public static function catat(
        PDO $pdo,
        string $phone,
        string $kutipan,
        string $jenis = self::JENIS_PENGANTARAN,
        ?string $nama = null
    ): int {
        try {
            self::ensureSchema($pdo);
            $now = date('Y-m-d H:i:s');
            $nama = $nama !== null && trim($nama) !== '' ? trim($nama) : self::namaPercakapan($pdo, $phone);
            $kutipan = mb_substr(trim($kutipan), 0, 1000, 'UTF-8');

            $stmt = $pdo->prepare(
                "SELECT id FROM " . self::tabel() . "
                 WHERE phone = ? AND jenis = ? AND status = " . $pdo->quote(self::STATUS_BELUM) . "
                 ORDER BY id DESC LIMIT 1"
            );
            $stmt->execute([$phone, $jenis]);
            $id = (int) $stmt->fetchColumn();

            if ($id > 0) {
                $pdo->prepare(
                    "UPDATE " . self::tabel() . "
                     SET kutipan = ?, nama = COALESCE(?, nama), updated_at = ?
                     WHERE id = ?"
                )->execute([$kutipan, $nama, $now, $id]);

                return $id;
            }

            $pdo->prepare(
                "INSERT INTO " . self::tabel() . "
                    (phone, nama, jenis, kutipan, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            )->execute([$phone, $nama, $jenis, $kutipan, self::STATUS_BELUM, $now, $now]);

            return (int) $pdo->lastInsertId();
        } catch (Throwable $e) {
            // Antrean adalah CATATAN, bukan jalur uang: kegagalannya tidak boleh
            // membuat pelanggan tidak dibalas. Pemanggil mencatat ke log bot.
            return 0;
        }
    }

    /**
     * Nama/judul percakapan: dari data pesanan (ci_rentals) atau data pengguna
     * (ci_erp_users). Semua pembacaan dibungkus try/catch — kolom yang tidak ada
     * di satu pemasangan tidak boleh mematikan webhook.
     */
    public static function namaPercakapan(PDO $pdo, string $phone): ?string
    {
        $sufiks = substr(preg_replace('/\D/', '', $phone) ?? '', -9);
        if (strlen($sufiks) < 8) {
            return null;
        }

        try {
            $stmt = $pdo->prepare(
                "SELECT nama_pribadi, nama_perusahaan, invoice_number
                 FROM ci_rentals
                 WHERE REPLACE(REPLACE(COALESCE(whatsapp, ''), '+', ''), ' ', '') LIKE ?
                 ORDER BY rental_id DESC LIMIT 1"
            );
            $stmt->execute(['%' . $sufiks]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $nama = trim((string) ($row['nama_pribadi'] ?? ''));
                if ($nama === '') {
                    $nama = trim((string) ($row['nama_perusahaan'] ?? ''));
                }
                if ($nama !== '') {
                    $inv = trim((string) ($row['invoice_number'] ?? ''));

                    return $inv !== '' ? $nama . ' (' . $inv . ')' : $nama;
                }
            }
        } catch (Throwable $e) {
            // lanjut ke sumber berikutnya
        }

        try {
            $stmt = $pdo->prepare(
                "SELECT first_name, last_name, username FROM ci_erp_users
                 WHERE REPLACE(REPLACE(COALESCE(contact_number, ''), '+', ''), ' ', '') LIKE ?
                 LIMIT 1"
            );
            $stmt->execute(['%' . $sufiks]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $nama = trim(((string) ($row['first_name'] ?? '')) . ' ' . ((string) ($row['last_name'] ?? '')));
                if ($nama === '') {
                    $nama = trim((string) ($row['username'] ?? ''));
                }
                if ($nama !== '') {
                    return $nama;
                }
            }
        } catch (Throwable $e) {
            // tidak ada — biarkan pemanggil memakai nama bawaan
        }

        return null;
    }

    /**
     * Isi antrean siap dikirim ke aplikasi staff.
     *
     * @param string $status 'belum' | 'sudah' | 'semua'
     * @param int    $offset dilewati (halaman berikutnya) — dipakai aplikasi
     *                      Android lewat rute alias `bot/handoff-antrean`.
     * @return array<int,array<string,mixed>>
     */
    public static function daftar(PDO $pdo, string $status = self::STATUS_BELUM, int $limit = 50, int $offset = 0): array
    {
        self::ensureSchema($pdo);
        $limit  = max(1, min($limit, 200));
        $offset = max(0, $offset);

        $where = '';
        $param = [];
        if (in_array($status, [self::STATUS_BELUM, self::STATUS_SUDAH], true)) {
            $where = 'WHERE status = ?';
            $param[] = $status;
        }

        $batas = $offset > 0 ? "LIMIT $limit OFFSET $offset" : "LIMIT $limit";

        $stmt = $pdo->prepare(
            "SELECT id, phone, nama, jenis, kutipan, status, ditangani_oleh, ditangani_pada,
                    catatan_penanganan, created_at, updated_at
             FROM " . self::tabel() . "
             $where
             ORDER BY (status = " . $pdo->quote(self::STATUS_BELUM) . ") DESC, updated_at DESC, id DESC
             $batas"
        );
        $stmt->execute($param);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $namaPenangan = self::namaPenangan($pdo, array_column($rows, 'ditangani_oleh'));

        $hasil = [];
        foreach ($rows as $r) {
            $jam = (string) ($r['updated_at'] ?: $r['created_at']);
            $hasil[] = [
                'id'            => (int) $r['id'],
                'phone'         => (string) $r['phone'],
                'nama'          => (string) ($r['nama'] ?? '') !== '' ? (string) $r['nama'] : 'Pelanggan WA ' . $r['phone'],
                'jenis'         => (string) $r['jenis'],
                'kutipan'       => (string) ($r['kutipan'] ?? ''),
                'jam'           => $jam,
                'jam_wib'       => substr($jam, 11, 5),
                'status'        => (string) $r['status'],
                'sudah_dibalas' => ((string) $r['status']) === self::STATUS_SUDAH,
                'ditangani_oleh' => $r['ditangani_oleh'] !== null ? (int) $r['ditangani_oleh'] : null,
                'penangan'      => $namaPenangan[(int) ($r['ditangani_oleh'] ?? 0)] ?? null,
                'ditangani_pada' => $r['ditangani_pada'],
                'catatan'       => $r['catatan_penanganan'],
                'wa'            => 'https://wa.me/' . preg_replace('/\D/', '', (string) $r['phone']),
            ];
        }

        return $hasil;
    }

    /**
     * JUMLAH baris antrean (bukan panjang halaman).
     *
     * Dipisahkan dari daftar() dengan sengaja: aplikasi Android meminta
     * `limit=1` hanya untuk badge, jadi angka yang ditampilkan harus tetap
     * jumlah SELURUH antrean — bukan 1.
     */
    public static function jumlahAntrean(PDO $pdo, string $status = self::STATUS_BELUM): int
    {
        self::ensureSchema($pdo);

        $where = '';
        $param = [];
        if (in_array($status, [self::STATUS_BELUM, self::STATUS_SUDAH], true)) {
            $where = 'WHERE status = ?';
            $param[] = $status;
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM " . self::tabel() . " $where");
        $stmt->execute($param);

        return (int) $stmt->fetchColumn();
    }

    /** Nama staf penangan (user_id => nama), dipakai untuk kolom "penangan". */
    private static function namaPenangan(PDO $pdo, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            return [];
        }

        try {
            $in = implode(',', $ids);
            $rows = $pdo->query(
                "SELECT user_id, first_name, last_name, username FROM ci_erp_users WHERE user_id IN ($in)"
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }

        $map = [];
        foreach ($rows as $r) {
            $nama = trim(((string) ($r['first_name'] ?? '')) . ' ' . ((string) ($r['last_name'] ?? '')));
            $map[(int) $r['user_id']] = $nama !== '' ? $nama : (string) ($r['username'] ?? '');
        }

        return $map;
    }

    /**
     * Tandai satu baris antrean sudah dibalas. Hanya baris yang masih 'belum'
     * yang bisa ditandai, supaya bukti siapa menangani apa tidak tertimpa.
     */
    public static function tandaiSudahDibalas(PDO $pdo, int $id, int $userId, ?string $catatan = null): bool
    {
        self::ensureSchema($pdo);

        $stmt = $pdo->prepare("SELECT status FROM " . self::tabel() . " WHERE id = ?");
        $stmt->execute([$id]);
        $status = $stmt->fetchColumn();
        if ($status === false || (string) $status === self::STATUS_SUDAH) {
            return false;
        }

        $pdo->prepare(
            "UPDATE " . self::tabel() . "
             SET status = ?, ditangani_oleh = ?, ditangani_pada = ?, catatan_penanganan = ?, updated_at = ?
             WHERE id = ? AND status = ?"
        )->execute([
            self::STATUS_SUDAH,
            $userId,
            date('Y-m-d H:i:s'),
            $catatan !== null ? mb_substr(trim($catatan), 0, 255, 'UTF-8') : null,
            date('Y-m-d H:i:s'),
            $id,
            self::STATUS_BELUM,
        ]);

        return true;
    }

    /**
     * Punya akses menu Rent Plan? Aturannya SAMA dengan
     * BaseMobileController::check_mobile_resource(): dibaca dari
     * `ci_staff_roles.role_resources` (dipisah koma), `role_resources = 'all'`,
     * atau `role_access = '1'` (akses semua menu). Pelanggan tidak pernah lolos.
     */
    public static function punyaAksesRentPlan(PDO $pdo, int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $stmt = $pdo->prepare(
            "SELECT u.user_type, u.user_role_id, r.role_access, r.role_resources
             FROM ci_erp_users u
             LEFT JOIN ci_staff_roles r ON r.role_id = u.user_role_id
             WHERE u.user_id = ?"
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }

        return self::lolosFilterBaris($row);
    }

    /**
     * Daftar staff penerima notifikasi + alasan hak aksesnya.
     * Dipakai untuk membuktikan siapa yang boleh melihat antrean.
     */
    public static function staffPenerima(PDO $pdo): array
    {
        $rows = $pdo->query(
            "SELECT u.user_id, u.username, u.first_name, u.last_name, u.user_type,
                    u.user_role_id, r.role_name, r.role_access, r.role_resources
             FROM ci_erp_users u
             LEFT JOIN ci_staff_roles r ON r.role_id = u.user_role_id
             WHERE u.user_type <> 'customer'
             ORDER BY u.user_role_id, u.user_id"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $hasil = [];
        foreach ($rows as $r) {
            $alasan = self::alasanAkses($r);
            if ($alasan === null) {
                continue;
            }
            $nama = trim(((string) ($r['first_name'] ?? '')) . ' ' . ((string) ($r['last_name'] ?? '')));
            $hasil[] = [
                'user_id'   => (int) $r['user_id'],
                'username'  => (string) ($r['username'] ?? ''),
                'nama'      => $nama !== '' ? $nama : (string) ($r['username'] ?? ''),
                'user_type' => (string) ($r['user_type'] ?? ''),
                'role_id'   => (int) ($r['user_role_id'] ?? 0),
                'role_nama' => (string) ($r['role_name'] ?? '(tanpa role)'),
                'alasan'    => $alasan,
            ];
        }

        return $hasil;
    }

    /** Baris pengguna (join role) lolos filter? */
    private static function lolosFilterBaris(array $row): bool
    {
        return self::alasanAkses($row) !== null;
    }

    /** Alasan hak akses, atau null bila tidak berhak. */
    private static function alasanAkses(array $row): ?string
    {
        $tipe = strtolower((string) ($row['user_type'] ?? ''));
        if ($tipe === 'customer') {
            return null;
        }
        if ($tipe === 'super_user') {
            return 'tipe pengguna super_user';
        }

        $resources = (string) ($row['role_resources'] ?? '');
        $access    = trim((string) ($row['role_access'] ?? ''));

        $token = array_map('trim', explode(',', $resources));
        foreach (self::TOKEN_RENT_PLAN as $t) {
            if (in_array($t, $token, true)) {
                return 'role "' . (string) ($row['role_name'] ?? '-') . '" punya menu ' . $t;
            }
        }
        if (trim($resources) === 'all' || $access === '1') {
            return 'role "' . (string) ($row['role_name'] ?? '-') . '" akses semua menu (role_access=1)';
        }

        return null;
    }

    private static function isSqlite(PDO $pdo): bool
    {
        try {
            return strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'sqlite';
        } catch (Throwable $e) {
            return false;
        }
    }
}
