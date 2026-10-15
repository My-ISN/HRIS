<?php

namespace App\Libraries;

use Throwable;

/**
 * WaGateway — satu pintu kirim WhatsApp HRIS lewat jalur yang sehat (jembatan/WAHA kita).
 *
 * Kenapa ada
 * ----------
 * Setelan lama menunjuk penyedia luar (`sby.wablas.com`) yang perangkatnya sudah
 * tidak tersambung, sehingga setiap jalur kirim yang menembak alamat itu menjawab
 * `{"status":false,"message":"device disconnected, need to scan qr code again"}` —
 * sementara jembatan WA milik sendiri (`wa-gateway/bridge.py` + WAHA) sehat dan
 * sudah dipakai balasan bot. Bukti 15 Okt 2026: 4.543 baris `ci_broadcast_log`
 * hari itu semuanya `failed` (4.517 di antaranya `follow_up_sewa`), padahal
 * `/health` jembatan `ok` dan sesi WAHA `WORKING`.
 *
 * Aturan yang dipegang kelas ini
 * ------------------------------
 * 1. Alamat yang dikonfigurasi masih menunjuk penyedia lama -> pakai alamat
 *    jembatan (setelan `ci_agent_settings.wa_gateway_url`, lalu `WA_GATEWAY_URL`,
 *    lalu {@see GATEWAY_DEFAULT}). Alamat yang sudah dipindah manual TIDAK dilawan.
 * 2. Kirim gagal tidak pernah ditandai berhasil: pemanggil menerima `ok = false`
 *    dan pesannya masuk antrean {@see WaOutbox}.
 * 3. Tolak-ulang dibatasi: jeda per (asal, nomor), batas percobaan per pesan, dan
 *    **pemutus arus** — begitu beberapa kirim beruntun gagal, jalan itu berhenti
 *    dan sisanya masuk antrean, bukan ribuan percobaan seperti 15 Okt 2026.
 * 4. Kegagalan beruntun melewati ambang -> peringatan dinaikkan
 *    (`ci_wa_alert_log` + log_message('critical') + DM Owner sekali per jam).
 *
 * Transport bisa disuntik (uji tanpa jaringan) dan PDO bisa dialihkan ke SQLite —
 * lihat `tools/uji_wa_outbox.php`.
 */
final class WaGateway
{
    /** Alamat jembatan kita sendiri (BRIDGE_PUBLIC_BASE) — bukan rahasia. */
    public const GATEWAY_DEFAULT = 'http://103.197.189.173:3003';

    /** Kirim gagal beruntun sebanyak ini -> pemutus arus dibuka + peringatan. */
    public const CONSECUTIVE_FAIL_LIMIT = 3;
    /** Nomor Owner untuk peringatan (kosongkan dengan WA_ALERT_NUMBER=''). */
    public const OWNER_ALERT_NUMBER = '62895384314416';

    /** @var callable|null */
    private static $transport = null;
    private static array $healthCache = ['at' => 0, 'sehat' => null];
    private static int $gagalBeruntun = 0;
    private static bool $pemutusArus = false;

    /** Transport palsu: fn(string $url, string $token, string $phone, string $pesan, int $timeout): array */
    public static function setTransport(?callable $transport): void
    {
        self::$transport = $transport;
    }

    /** Bersihkan keadaan statis (dipakai di antara uji). */
    public static function reset(): void
    {
        self::$healthCache = ['at' => 0, 'sehat' => null];
        self::$gagalBeruntun = 0;
        self::$pemutusArus = false;
    }

    public static function pdo(): ?\PDO
    {
        return WaOutbox::pdo();
    }

    // ───────────────────────── alamat & token ───────────────────────────────

    /**
     * Alamat jembatan yang benar-benar dipakai.
     *
     * Aturan sama dengan `waGatewayBaseUrl()` di BotWA.php supaya jalur balasan
     * bot dan jalur tindak lanjut tidak pernah menunjuk dua tempat berbeda:
     * setelan yang sudah dipindah manual dipakai apa adanya; setelan yang masih
     * menunjuk penyedia lama dialihkan ke jembatan kita.
     */
    public static function gatewayBaseUrl(?string $terkonfigurasi = null): string
    {
        $url = trim((string) $terkonfigurasi);
        if ($url !== '' && stripos($url, 'wablas.com') === false) {
            return self::bersihkanBase($url);   // sudah dipindah manual -> jangan dilawan
        }
        $dariSetelan = self::setelan('wa_gateway_url');
        if ($dariSetelan !== '') {
            return self::bersihkanBase($dariSetelan);
        }
        $dariEnv = WaOutbox::env('WA_GATEWAY_URL');
        if ($dariEnv !== '') {
            return self::bersihkanBase($dariEnv);
        }
        return self::GATEWAY_DEFAULT;
    }

    private static function bersihkanBase(string $url): string
    {
        $url = rtrim(trim($url), '/');
        return (string) preg_replace('#/api/send-message$#i', '', $url);
    }

    /** Token kirim: setelan jembatan, lalu env, lalu token setelan lama (bot_config). */
    public static function token(?string $terkonfigurasi = null): string
    {
        $dariSetelan = self::setelan('wa_gateway_token');
        if ($dariSetelan !== '') {
            return $dariSetelan;
        }
        $dariEnv = WaOutbox::env('WA_GATEWAY_SEND_TOKEN');
        if ($dariEnv !== '') {
            return $dariEnv;
        }
        return trim((string) $terkonfigurasi);
    }

    /** Baca satu baris ci_agent_settings; tabel tak terbaca -> string kosong. */
    private static function setelan(string $kunci): string
    {
        $pdo = WaOutbox::pdo();
        if ($pdo === null) {
            return '';
        }
        try {
            $stmt = $pdo->prepare('SELECT setting_value FROM ci_agent_settings WHERE setting_key = ? LIMIT 1');
            $stmt->execute([$kunci]);
            $nilai = $stmt->fetchColumn();
            return $nilai === false ? '' : trim((string) $nilai);
        } catch (Throwable $e) {
            return '';
        }
    }

    /** Apakah alamat yang dikonfigurasi masih menunjuk penyedia lama? */
    public static function dialihkan(?string $terkonfigurasi): bool
    {
        $url = trim((string) $terkonfigurasi);
        return $url !== '' && stripos($url, 'wablas.com') !== false;
    }

    // ───────────────────────── kesehatan & pemutus arus ─────────────────────

    /**
     * Cek jembatan hidup (GET /health). Di-cache 30 detik supaya satu jalan cron
     * tidak memanggil /health untuk setiap penerima.
     */
    public static function sehat(bool $paksa = false, int $umurCache = 30): bool
    {
        $kini = time();
        if (!$paksa && self::$healthCache['sehat'] !== null && ($kini - (int) self::$healthCache['at']) < $umurCache) {
            return (bool) self::$healthCache['sehat'];
        }
        $hasil = self::cekSehat(self::gatewayBaseUrl());
        self::$healthCache = ['at' => $kini, 'sehat' => $hasil];
        return $hasil;
    }

    private static function cekSehat(string $base): bool
    {
        if (self::$transport !== null) {
            $r = (self::$transport)($base . '/health', '', '', '', 5);   // mode uji
            return (int) ($r['http'] ?? 0) >= 200 && (int) ($r['http'] ?? 0) < 300;
        }
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $base . '/health',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $body = curl_exec($curl);
        $err  = curl_error($curl);
        $http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($err !== '' || $http < 200 || $http >= 300) {
            WaOutbox::log('warning', 'jembatan tidak menjawab sehat (http=' . $http . ' err=' . $err . ')');
            return false;
        }
        $json = json_decode((string) $body, true);
        if (is_array($json) && array_key_exists('ok', $json)) {
            return (bool) $json['ok'];
        }
        return true;
    }

    /** Pemutus arus: true = kegagalan beruntun melewati ambang, hentikan jalan ini. */
    public static function pemutusArus(): bool
    {
        return self::$pemutusArus;
    }

    public static function bukaPemutusArus(): void
    {
        self::$pemutusArus = true;
    }

    public static function gagalBeruntun(): int
    {
        return self::$gagalBeruntun;
    }

    public static function catatBerhasil(): void
    {
        self::$gagalBeruntun = 0;
        self::$healthCache = ['at' => time(), 'sehat' => true];
    }

    /**
     * Catat satu kegagalan kirim.
     *
     * `$sebabJalur` memisahkan dua hal yang berbeda: kegagalan JALUR (jembatan
     * tidak terjangkau, HTTP 0/5xx, setelan kosong) boleh membuka pemutus arus;
     * penolakan untuk SATU penerima (HTTP 4xx, mis. nomor tanpa WhatsApp) tidak
     * boleh menghentikan seluruh jalan — cukup dicatat lalu diantrekan.
     */
    public static function catatGagal(string $sebab, array $konteks = [], bool $sebabJalur = true): void
    {
        if (!$sebabJalur) {
            WaOutbox::log('notice', 'kirim ditolak penyedia untuk satu penerima (bukan kegagalan jalur): '
                . $sebab . ' ' . json_encode($konteks, JSON_UNESCAPED_UNICODE));
            return;
        }
        self::$gagalBeruntun++;
        self::$healthCache = ['at' => time(), 'sehat' => false];
        if (self::$gagalBeruntun >= self::CONSECUTIVE_FAIL_LIMIT) {
            self::$pemutusArus = true;
            self::peringatan(
                'kirim_gagal_beruntun',
                'Kirim WhatsApp gagal ' . self::$gagalBeruntun . ' kali beruntun — jalur dihentikan, sisa pesan masuk antrean.',
                ['sebab' => $sebab] + $konteks
            );
        }
    }

    /** Peringatan: baris DB (sekali/jam) + log critical + DM Owner best-effort. */
    public static function peringatan(string $jenis, string $pesan, array $konteks = []): void
    {
        if (!WaOutbox::catatPeringatan($jenis, $pesan, $konteks)) {
            return;   // sudah diperingatkan pada jam yang sama
        }
        WaOutbox::log('critical', $pesan . ' ' . json_encode($konteks, JSON_UNESCAPED_UNICODE));

        $tujuan = WaOutbox::env('WA_ALERT_NUMBER', self::OWNER_ALERT_NUMBER);
        $token  = self::token();
        if ($tujuan === '' || $token === '') {
            return;
        }
        // Best-effort: tanpa antre dan tanpa rekursi peringatan.
        self::transportKirim(
            self::gatewayBaseUrl() . '/api/send-message',
            $token,
            (string) preg_replace('/\D/', '', $tujuan),
            '[PERINGATAN HRIS] ' . $pesan,
            10
        );
    }

    // ───────────────────────── kirim ────────────────────────────────────────

    /**
     * Kirim satu pesan lewat jalur sehat.
     *
     * $opt: token, url, asal (broadcast_key), nama, timeout, cooldown (bool),
     *       cooldown_detik, antre (bool), cek_sehat (bool).
     *
     * Kembalian: ok (bool), http (int), body, error, url, antre_id, dilewati,
     *            token_ada, dialihkan. `ok=false` = pesan TIDAK terkirim, jadi
     *            pemanggil tidak boleh mencatat sukses.
     */
    public static function kirim(string $phone, string $pesan, array $opt = []): array
    {
        $asal     = (string) ($opt['asal'] ?? '');
        $nama     = (string) ($opt['nama'] ?? '');
        $timeout  = (int) ($opt['timeout'] ?? 15);
        $antre    = (bool) ($opt['antre'] ?? true);
        $cooldown = (bool) ($opt['cooldown'] ?? true);
        $cekSehat = (bool) ($opt['cek_sehat'] ?? true);
        $dikonfig = (string) ($opt['url'] ?? '');
        $base     = self::gatewayBaseUrl($dikonfig);
        $token    = self::token($opt['token'] ?? null);

        $hasil = [
            'ok' => false, 'http' => 0, 'body' => '', 'error' => '', 'url' => $base,
            'antre_id' => null, 'dilewati' => '', 'token_ada' => $token !== '',
            'dialihkan' => self::dialihkan($dikonfig) || $base !== rtrim($dikonfig, '/'),
        ];
        $phone = (string) preg_replace('/\D/', '', $phone);

        if ($phone === '' || trim($pesan) === '') {
            $hasil['error'] = 'nomor atau pesan kosong';
            self::catatGagal($hasil['error'], ['asal' => $asal, 'phone' => $phone], false);
            return $hasil;
        }
        if ($token === '') {
            $hasil['error'] = 'token kirim tidak ada di setelan';
            if ($antre) {
                $hasil['antre_id'] = WaOutbox::simpan($asal, $phone, $nama, $pesan, 0, $hasil['error']);
            }
            self::catatGagal($hasil['error'], ['asal' => $asal, 'phone' => $phone]);
            return $hasil;
        }
        if ($cooldown && !WaOutbox::bolehDicoba($asal, $phone, (int) ($opt['cooldown_detik'] ?? WaOutbox::COOLDOWN_SECONDS))) {
            // Sudah dicoba belum lama ini: JANGAN menghajar jalur kirim lagi.
            $hasil['dilewati'] = 'sudah dicoba belum lama ini';
            $hasil['error'] = 'dibatas-jeda';
            return $hasil;
        }

        // Pemutus arus: jangan menembak jalur yang sedang mati berkali-kali.
        if ($cekSehat && (self::$pemutusArus || !self::sehat())) {
            $hasil['error'] = 'pemutus arus: jalur kirim tidak sehat';
            if ($antre) {
                $hasil['antre_id'] = WaOutbox::simpan($asal, $phone, $nama, $pesan, 0, $hasil['error']);
            }
            self::catatGagal($hasil['error'], ['asal' => $asal, 'phone' => $phone]);
            return $hasil;
        }

        $r = self::transportKirim($base . '/api/send-message', $token, $phone, $pesan, $timeout);
        $hasil['http']  = (int) $r['http'];
        $hasil['body']  = (string) $r['body'];
        $hasil['error'] = (string) $r['err'];

        if (self::jawabanBerhasil($hasil['http'], $hasil['body'], $hasil['error'])) {
            $hasil['ok'] = true;
            self::catatBerhasil();
            return $hasil;
        }

        if ($hasil['error'] === '') {
            $hasil['error'] = 'HTTP ' . $hasil['http'] . ': ' . substr(self::pesanRingkas($hasil['body']), 0, 180);
        }
        if ($antre) {
            $hasil['antre_id'] = WaOutbox::simpan($asal, $phone, $nama, $pesan, $hasil['http'], $hasil['error']);
        }
        // HTTP 0 (tidak terjangkau) atau 5xx = kegagalan jalur; 4xx = penolakan satu penerima.
        $sebabJalur = ($hasil['http'] === 0) || $hasil['http'] >= 500;
        self::catatGagal($hasil['error'], ['asal' => $asal, 'phone' => $phone, 'http' => $hasil['http']], $sebabJalur);
        return $hasil;
    }

    /** Balasan penyedia dianggap berhasil hanya bila HTTP 2xx tanpa status:false. */
    public static function jawabanBerhasil(int $http, string $body, string $err = ''): bool
    {
        if ($err !== '' || $http < 200 || $http >= 300) {
            return false;
        }
        $json = json_decode($body, true);
        if (is_array($json)) {
            if (array_key_exists('status', $json) && $json['status'] === false) {
                return false;
            }
            if (isset($json['error']) && $json['error'] !== '' && $json['error'] !== null) {
                return false;
            }
        }
        return true;
    }

    /** Ambil kalimat penyebab dari balasan penyedia (untuk log/laporan). */
    public static function pesanRingkas(string $body): string
    {
        $json = json_decode($body, true);
        if (is_array($json)) {
            foreach (['message', 'error'] as $k) {
                if (!empty($json[$k]) && is_string($json[$k])) {
                    return $json[$k];
                }
            }
        }
        return trim((string) preg_replace('/\s+/', ' ', $body));
    }

    private static function transportKirim(string $url, string $token, string $phone, string $pesan, int $timeout): array
    {
        if (self::$transport !== null) {
            return (self::$transport)($url, $token, $phone, $pesan, $timeout);
        }
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['phone' => $phone, 'message' => $pesan]),
            CURLOPT_HTTPHEADER     => ['Authorization: ' . $token],
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $body = curl_exec($curl);
        $err  = curl_error($curl);
        $http = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        return ['http' => $http, 'body' => (string) $body, 'err' => $err];
    }
}
